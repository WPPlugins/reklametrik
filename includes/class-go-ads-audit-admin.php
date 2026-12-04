<?php
/**
 * Admin screen: application form, progress of the audit and the free preview.
 *
 * @package Go_Ads_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the admin page and handles its form actions.
 */
class Go_Ads_Audit_Admin {

	const SLUG       = 'reklametrik';
	const CAPABILITY = 'manage_options';

	/**
	 * Service client.
	 *
	 * @var Go_Ads_Audit_Api
	 */
	private $api;

	/**
	 * Constructor.
	 *
	 * @param Go_Ads_Audit_Api $api Service client.
	 */
	public function __construct( Go_Ads_Audit_Api $api ) {
		$this->api = $api;
	}

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_goadsaudit_apply', array( $this, 'handle_apply' ) );
		add_action( 'admin_post_goadsaudit_resend', array( $this, 'handle_resend' ) );
		add_action( 'admin_post_goadsaudit_check', array( $this, 'handle_check' ) );
		add_action( 'admin_post_goadsaudit_reset', array( $this, 'handle_reset' ) );
		add_action( 'wp_ajax_goadsaudit_state', array( $this, 'ajax_state' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GOADSAUDIT_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds the menu entry.
	 */
	public function menu() {
		add_menu_page(
			__( 'Reklametrik', 'reklametrik' ),
			__( 'Reklametrik', 'reklametrik' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-chart-bar',
			81
		);
	}

	/**
	 * Adds a link to the plugin screen on the Plugins page.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( $this->page_url() ) . '">' . esc_html__( 'Open', 'reklametrik' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Loads the stylesheet and script on the plugin screen only. Both files are local.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'goadsaudit-admin', GOADSAUDIT_URL . 'assets/css/admin.css', array(), GOADSAUDIT_VERSION );
		wp_enqueue_script( 'goadsaudit-admin', GOADSAUDIT_URL . 'assets/js/admin.js', array(), GOADSAUDIT_VERSION, true );
		wp_localize_script(
			'goadsaudit-admin',
			'goAdsAudit',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'goadsaudit_state' ),
			)
		);
	}

	/**
	 * Address of the plugin screen.
	 *
	 * @param array $args Extra query arguments.
	 * @return string
	 */
	private function page_url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * The stored application: key returned by the service and what was submitted.
	 *
	 * @return array|null
	 */
	private function application() {
		$stored = get_option( GOADSAUDIT_OPTION );
		if ( ! is_array( $stored ) || ( empty( $stored['token'] ) && empty( $stored['pending_email'] ) ) ) {
			return null;
		}
		return $stored;
	}

	/**
	 * Stores a message to show once on the next page load.
	 *
	 * @param string $type    Notice type: success, error, warning or info.
	 * @param string $message Message text.
	 * @param array  $form    Submitted form values to show again.
	 */
	private function flash( $type, $message, array $form = array() ) {
		set_transient(
			'goadsaudit_flash_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
				'form'    => $form,
			),
			120
		);
	}

	/**
	 * Verifies capability and nonce for a form action.
	 *
	 * @param string $action Nonce action.
	 */
	private function guard( $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'reklametrik' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Redirects back to the plugin screen and stops.
	 */
	private function back() {
		wp_safe_redirect( $this->page_url() );
		exit;
	}

	/**
	 * Reads a text field from the submitted form.
	 *
	 * The nonce is verified in guard() before this is called.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private function field( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard().
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Language the service should answer in: Turkish for a Turkish dashboard, English otherwise.
	 *
	 * @return string
	 */
	public static function language() {
		return 'tr' === substr( determine_locale(), 0, 2 ) ? 'tr' : 'en';
	}

	/**
	 * Target countries accepted by the service: ISO code => name in the dashboard language.
	 *
	 * @return array<string,string>
	 */
	public static function countries() {
		$index = 'tr' === self::language() ? 1 : 0;
		$names = array();
		foreach ( require GOADSAUDIT_DIR . 'includes/countries.php' as $code => $pair ) {
			$names[ $code ] = $pair[ $index ];
		}
		// A plain asort() compares bytes and puts Çad, İsveç or Şili after Zimbabve.
		if ( class_exists( 'Collator' ) ) {
			$collator = new Collator( 'tr' === self::language() ? 'tr_TR' : 'en_US' );
			$collator->asort( $names );
		} else {
			uasort(
				$names,
				static function ( $first, $second ) {
					return strcasecmp( remove_accents( $first ), remove_accents( $second ) );
				}
			);
		}
		return $names;
	}

	/**
	 * Country preselected in the form: the region of the dashboard locale, when it is known.
	 *
	 * @return string ISO code or an empty string.
	 */
	public static function default_country() {
		$locale = determine_locale();
		$region = strtoupper( substr( $locale, 3, 2 ) );
		if ( '' === $region && 'tr' === substr( $locale, 0, 2 ) ) {
			$region = 'TR';
		}
		return array_key_exists( $region, self::countries() ) ? $region : '';
	}

	/**
	 * Messages for the validation codes returned by the service.
	 *
	 * @return array<string,string>
	 */
	private function error_messages() {
		return array(
			'name_required'       => __( 'Please enter your name.', 'reklametrik' ),
			'email_invalid'       => __( 'Please enter a valid e-mail address.', 'reklametrik' ),
			'customer_id_invalid' => __( 'The Google Ads customer ID must have 10 digits (123-456-7890).', 'reklametrik' ),
			'sector_required'     => __( 'Please describe your business or what you sell.', 'reklametrik' ),
			'applicant_required'  => __( 'Please choose whether you apply for a business or as an individual.', 'reklametrik' ),
			'consent_required'    => __( 'Please confirm that the data may be sent to the service.', 'reklametrik' ),
			'country_required'    => __( 'Please choose the country your ads target.', 'reklametrik' ),
			'invalid'             => __( 'One of the fields is not valid.', 'reklametrik' ),
		);
	}

	/**
	 * Turns a failed answer of the service into a message for the administrator.
	 *
	 * @param array|WP_Error $answer Answer of the service.
	 * @return string
	 */
	private function failure_message( $answer ) {
		if ( is_wp_error( $answer ) ) {
			return sprintf(
				/* translators: %s: technical error message. */
				__( 'The service could not be reached. Please try again in a few minutes. (%s)', 'reklametrik' ),
				$answer->get_error_message()
			);
		}
		$code = isset( $answer['code'] ) ? (string) $answer['code'] : '';
		if ( 'invalid' === $code && ! empty( $answer['errors'] ) && is_array( $answer['errors'] ) ) {
			$known = $this->error_messages();
			$lines = array();
			foreach ( $answer['errors'] as $field_code ) {
				$lines[] = isset( $known[ $field_code ] ) ? $known[ $field_code ] : $known['invalid'];
			}
			return implode( ' ', array_unique( $lines ) );
		}
		$messages = array(
			'preview_unavailable' => __( 'The free preview is not available at the moment. Please try again later.', 'reklametrik' ),
			'too_many_requests'   => __( 'Too many applications were sent from this server in the last hour. Please try again later.', 'reklametrik' ),
			'account_taken'       => __( 'A preview already exists for this Google Ads account. If the account is yours, sign in on the service website with the e-mail address used for it.', 'reklametrik' ),
			'limit_reached'       => __( 'The free preview limit has been reached for now. Please try again tomorrow.', 'reklametrik' ),
			'not_found'           => __( 'This application no longer exists on the service.', 'reklametrik' ),
		);
		return isset( $messages[ $code ] ) ? $messages[ $code ] : __( 'The service could not process the request.', 'reklametrik' );
	}

	/**
	 * Text value of a field of the service answer; anything that is not a scalar becomes ''.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function text( $value ) {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Keeps the rows of a list that are arrays and gives each the text fields the screen reads.
	 *
	 * @param mixed    $rows   Raw list.
	 * @param string[] $fields Text fields every row must have.
	 * @return array[]
	 */
	private static function rows( $rows, array $fields ) {
		$clean = array();
		if ( ! is_array( $rows ) ) {
			return $clean;
		}
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			foreach ( $fields as $field ) {
				$row[ $field ] = self::text( isset( $row[ $field ] ) ? $row[ $field ] : '' );
			}
			$clean[] = $row;
		}
		return $clean;
	}

	/**
	 * Gives the state answer of the service every field the screen reads, so that a field the
	 * service leaves out shows as empty instead of raising a PHP warning.
	 *
	 * @param array $state Decoded answer of the service.
	 * @return array
	 */
	public static function normalize_state( array $state ) {
		foreach ( array( 'state', 'hash', 'hold', 'email', 'reference', 'customer_id', 'tracking_url' ) as $field ) {
			$state[ $field ] = self::text( isset( $state[ $field ] ) ? $state[ $field ] : '' );
		}

		$invitation          = isset( $state['invitation'] ) && is_array( $state['invitation'] ) ? $state['invitation'] : array();
		$state['invitation'] = array(
			'sent'       => ! empty( $invitation['sent'] ),
			'failed'     => ! empty( $invitation['failed'] ),
			'manager_id' => self::text( isset( $invitation['manager_id'] ) ? $invitation['manager_id'] : '' ),
		);

		$state['progress'] = isset( $state['progress']['percent'] ) && is_array( $state['progress'] ) && is_numeric( $state['progress']['percent'] )
			? array(
				'percent'   => max( 0, min( 100, (int) $state['progress']['percent'] ) ),
				// What the audit is doing and how long is left, written by the service in the application's language.
				'label'     => self::text( isset( $state['progress']['label'] ) ? $state['progress']['label'] : '' ),
				'remaining' => self::text( isset( $state['progress']['remaining'] ) ? $state['progress']['remaining'] : '' ),
			)
			: null;

		if ( empty( $state['preview'] ) || ! is_array( $state['preview'] ) ) {
			$state['preview'] = null;
			return $state;
		}
		$preview = $state['preview'];
		foreach ( array( 'checked', 'findings_total', 'high' ) as $field ) {
			$preview[ $field ] = isset( $preview[ $field ] ) && is_numeric( $preview[ $field ] ) ? (int) $preview[ $field ] : 0;
		}
		$preview['score']      = isset( $preview['score'] ) && is_numeric( $preview['score'] ) ? max( 0, min( 100, (float) $preview['score'] ) ) : null;
		$preview['period']     = self::text( isset( $preview['period'] ) ? $preview['period'] : '' );
		$preview['teasers']    = self::rows( isset( $preview['teasers'] ) ? $preview['teasers'] : null, array( 'value', 'label' ) );
		$preview['titles']     = self::rows( isset( $preview['titles'] ) ? $preview['titles'] : null, array( 'severity', 'severity_label', 'title', 'category' ) );
		$preview['categories'] = self::rows( isset( $preview['categories'] ) ? $preview['categories'] : null, array( 'label' ) );
		foreach ( $preview['categories'] as $index => $category ) {
			$preview['categories'][ $index ]['score'] = isset( $category['score'] ) && is_numeric( $category['score'] ) ? max( 0, min( 100, (float) $category['score'] ) ) : 0;
		}
		$state['preview'] = $preview;
		return $state;
	}

	/**
	 * Handles the application form.
	 */
	public function handle_apply() {
		$this->guard( 'goadsaudit_apply' );
		$form = array(
			'contact_name'   => $this->field( 'contact_name' ),
			'email'          => sanitize_email( $this->field( 'email' ) ),
			'customer_id'    => preg_replace( '/[^0-9\-]/', '', $this->field( 'customer_id' ) ),
			'sector'         => $this->field( 'sector' ),
			'business_model' => $this->field( 'business_model' ),
			'applicant'      => $this->field( 'applicant' ),
			'brand_terms'    => $this->field( 'brand_terms' ),
			'target_country' => strtoupper( $this->field( 'target_country' ) ),
		);
		if ( ! in_array( $form['business_model'], array( '', 'ecommerce', 'leadgen', 'local', 'hybrid' ), true ) ) {
			$form['business_model'] = '';
		}
		if ( ! in_array( $form['applicant'], array( 'isletme', 'bireysel' ), true ) ) {
			$form['applicant'] = '';
		}
		// Nothing is sent to the service unless the administrator ticked the consent box.
		if ( '1' !== $this->field( 'consent' ) ) {
			$known = $this->error_messages();
			$this->flash( 'error', $known['consent_required'], $form );
			$this->back();
		}
		// The target country decides which market the audit measures against; never guessed.
		if ( ! array_key_exists( $form['target_country'], self::countries() ) ) {
			$known = $this->error_messages();
			$this->flash( 'error', $known['country_required'], $form );
			$this->back();
		}
		$answer = $this->api->apply(
			array_merge(
				$form,
				array(
					'language'       => self::language(),
					'consent'        => true,
					'site_url'       => home_url(),
					'plugin_version' => GOADSAUDIT_VERSION,
				)
			)
		);
		if ( is_wp_error( $answer ) || empty( $answer['ok'] ) ) {
			$this->flash( 'error', $this->failure_message( $answer ), $form );
			$this->back();
		}
		$stored = array(
			'token'         => isset( $answer['token'] ) ? sanitize_text_field( (string) $answer['token'] ) : '',
			'pending_email' => $form['email'],
			'customer_id'   => $form['customer_id'],
			'created'       => time(),
		);
		update_option( GOADSAUDIT_OPTION, $stored, false );
		if ( '' === $stored['token'] ) {
			$this->flash( 'info', __( 'A preview already exists for this account and e-mail address. We sent a sign-in link to that address; open it to see your preview on the service website.', 'reklametrik' ) );
		} else {
			$this->flash( 'success', __( 'Application received. Check your inbox and confirm your e-mail address to start the audit.', 'reklametrik' ) );
		}
		$this->back();
	}

	/**
	 * Sends the verification e-mail again.
	 */
	public function handle_resend() {
		$this->guard( 'goadsaudit_resend' );
		$application = $this->application();
		if ( $application && ! empty( $application['token'] ) ) {
			$answer = $this->api->resend( $application['token'] );
			if ( is_wp_error( $answer ) || empty( $answer['ok'] ) ) {
				$this->flash( 'error', $this->failure_message( $answer ) );
			} elseif ( ! empty( $answer['sent'] ) ) {
				$this->flash( 'success', __( 'The verification e-mail was sent again.', 'reklametrik' ) );
			} else {
				$this->flash( 'warning', __( 'The e-mail could not be sent right now. Please wait a few minutes before trying again.', 'reklametrik' ) );
			}
		}
		$this->back();
	}

	/**
	 * Asks the service to check account access now.
	 */
	public function handle_check() {
		$this->guard( 'goadsaudit_check' );
		$application = $this->application();
		if ( $application && ! empty( $application['token'] ) ) {
			$answer = $this->api->check_access( $application['token'] );
			if ( is_wp_error( $answer ) || empty( $answer['ok'] ) ) {
				$this->flash( 'error', $this->failure_message( $answer ) );
			} else {
				$result   = isset( $answer['check'] ) ? (string) $answer['check'] : '';
				$messages = array(
					'found'   => array( 'success', __( 'Access confirmed. The audit is starting.', 'reklametrik' ) ),
					'missing' => array( 'warning', __( 'The invitation does not appear to be accepted yet. It can take a minute to show up after you accept it.', 'reklametrik' ) ),
					'wait'    => array( 'info', __( 'Access was checked a moment ago. Please wait two minutes before checking again.', 'reklametrik' ) ),
					'error'   => array( 'error', __( 'Access could not be checked right now. Please try again in a few minutes.', 'reklametrik' ) ),
				);
				if ( isset( $messages[ $result ] ) ) {
					$this->flash( $messages[ $result ][0], $messages[ $result ][1] );
				}
			}
		}
		$this->back();
	}

	/**
	 * Forgets the application stored on this site. Nothing is deleted on the service.
	 */
	public function handle_reset() {
		$this->guard( 'goadsaudit_reset' );
		delete_option( GOADSAUDIT_OPTION );
		$this->flash( 'info', __( 'The application was removed from this site. Your preview stays available on the service website.', 'reklametrik' ) );
		$this->back();
	}

	/**
	 * Tells the script whether the state changed, so the screen can refresh itself.
	 */
	public function ajax_state() {
		check_ajax_referer( 'goadsaudit_state', 'nonce' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}
		$application = $this->application();
		if ( ! $application || empty( $application['token'] ) ) {
			wp_send_json_error( null, 404 );
		}
		$state = $this->api->state( $application['token'] );
		if ( is_wp_error( $state ) || empty( $state['ok'] ) ) {
			wp_send_json_error( null, 502 );
		}
		$state = self::normalize_state( $state );
		wp_send_json_success(
			array(
				'hash'     => $state['hash'],
				'progress' => $state['progress'] ? $state['progress']['percent'] : null,
				'note'     => $state['progress'] ? trim( $state['progress']['label'] . ' · ' . $state['progress']['remaining'], ' ·' ) : '',
			)
		);
	}

	/**
	 * Renders the plugin screen.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$flash = get_transient( 'goadsaudit_flash_' . get_current_user_id() );
		if ( $flash ) {
			delete_transient( 'goadsaudit_flash_' . get_current_user_id() );
		}
		$application = $this->application();
		$state       = null;
		$failure     = '';
		// The service is contacted only after an application was submitted with consent.
		if ( $application && ! empty( $application['token'] ) ) {
			$state = $this->api->state( $application['token'] );
			if ( is_wp_error( $state ) || empty( $state['ok'] ) ) {
				$failure = $this->failure_message( $state );
				$state   = null;
			} else {
				$state = self::normalize_state( $state );
			}
		}
		$view = array(
			'flash'       => is_array( $flash ) ? $flash : null,
			'form'        => is_array( $flash ) && ! empty( $flash['form'] ) ? $flash['form'] : array(),
			'application' => $application,
			'state'       => $state,
			'failure'     => $failure,
			'service'     => GOADSAUDIT_SERVICE_URL,
			'user'        => wp_get_current_user(),
		);
		include GOADSAUDIT_DIR . 'views/page.php';
	}
}
