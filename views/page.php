<?php
/**
 * Plugin screen.
 *
 * @package Go_Ads_Audit
 *
 * @var array $view Data prepared by Go_Ads_Audit_Admin::render().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$goadsaudit_state   = $view['state'];
$goadsaudit_app     = $view['application'];
$goadsaudit_form    = $view['form'];
$goadsaudit_step    = $goadsaudit_state ? (string) $goadsaudit_state['state'] : '';
// The state was normalized in Go_Ads_Audit_Admin::normalize_state(): every field read below exists.
$goadsaudit_preview = $goadsaudit_state && ! empty( $goadsaudit_state['preview'] ) && is_array( $goadsaudit_state['preview'] ) ? $goadsaudit_state['preview'] : null;
// With no spend to audit the state does not change by itself, so the screen stops asking the service.
$goadsaudit_live    = $goadsaudit_state && in_array( $goadsaudit_step, array( 'received', 'access', 'audit' ), true ) && 'no_spend' !== $goadsaudit_state['hold'];
$goadsaudit_track   = $goadsaudit_state && ! empty( $goadsaudit_state['tracking_url'] ) ? (string) $goadsaudit_state['tracking_url'] : '';
$goadsaudit_steps   = array(
	'received' => __( 'Application', 'reklametrik' ),
	'access'   => __( 'Access', 'reklametrik' ),
	'audit'    => __( 'Audit', 'reklametrik' ),
	'preview'  => __( 'Preview', 'reklametrik' ),
);
$goadsaudit_order   = array_keys( $goadsaudit_steps );
$goadsaudit_index   = array_search( 'delivered' === $goadsaudit_step ? 'preview' : $goadsaudit_step, $goadsaudit_order, true );

/**
 * Prints a small form with one button that posts to an admin action.
 *
 * @param string $action Admin action name, also used as the nonce action.
 * @param string $label  Button label.
 * @param string $css    Button classes.
 */
$goadsaudit_button = static function ( $action, $label, $css = 'button' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="goadsaudit-inline">';
	echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	wp_nonce_field( $action );
	echo '<button type="submit" class="' . esc_attr( $css ) . '">' . esc_html( $label ) . '</button>';
	echo '</form>';
};
?>
<?php if ( $goadsaudit_live ) : ?>
<div class="wrap goadsaudit" data-live="1" data-hash="<?php echo esc_attr( (string) $goadsaudit_state['hash'] ); ?>">
<?php else : ?>
<div class="wrap goadsaudit">
<?php endif; ?>
	<h1><?php esc_html_e( 'Reklametrik', 'reklametrik' ); ?></h1>
	<p class="goadsaudit-lead"><?php esc_html_e( 'A free preview audit of your Google Ads account: account score, category scores and the list of findings. Your account is only read; nothing in it is changed.', 'reklametrik' ); ?></p>

	<?php if ( $view['flash'] ) : ?>
		<div class="notice notice-<?php echo esc_attr( $view['flash']['type'] ); ?> inline"><p><?php echo esc_html( $view['flash']['message'] ); ?></p></div>
	<?php endif; ?>
	<?php if ( $view['failure'] ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $view['failure'] ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $goadsaudit_app ) : ?>

		<div class="goadsaudit-grid">
			<div class="goadsaudit-card">
				<h2><?php esc_html_e( 'Start your free preview', 'reklametrik' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="goadsaudit_apply">
					<?php wp_nonce_field( 'goadsaudit_apply' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="goadsaudit-name"><?php esc_html_e( 'Your name', 'reklametrik' ); ?></label></th>
							<td><input type="text" class="regular-text" id="goadsaudit-name" name="contact_name" required value="<?php echo esc_attr( isset( $goadsaudit_form['contact_name'] ) ? $goadsaudit_form['contact_name'] : $view['user']->display_name ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="goadsaudit-email"><?php esc_html_e( 'E-mail address', 'reklametrik' ); ?></label></th>
							<td><input type="email" class="regular-text" id="goadsaudit-email" name="email" required value="<?php echo esc_attr( isset( $goadsaudit_form['email'] ) ? $goadsaudit_form['email'] : $view['user']->user_email ); ?>">
							<p class="description"><?php esc_html_e( 'A verification link is sent to this address; the audit starts after you open it.', 'reklametrik' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="goadsaudit-cid"><?php esc_html_e( 'Google Ads customer ID', 'reklametrik' ); ?></label></th>
							<td><input type="text" class="regular-text" id="goadsaudit-cid" name="customer_id" required inputmode="numeric" placeholder="123-456-7890" value="<?php echo esc_attr( isset( $goadsaudit_form['customer_id'] ) ? $goadsaudit_form['customer_id'] : '' ); ?>">
							<p class="description"><?php esc_html_e( 'The 10-digit number shown at the top right of your Google Ads account.', 'reklametrik' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="goadsaudit-sector"><?php esc_html_e( 'What do you sell?', 'reklametrik' ); ?></label></th>
							<td><input type="text" class="regular-text" id="goadsaudit-sector" name="sector" required value="<?php echo esc_attr( isset( $goadsaudit_form['sector'] ) ? $goadsaudit_form['sector'] : '' ); ?>">
							<p class="description"><?php esc_html_e( 'Your sector, product or service in a few words.', 'reklametrik' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><label for="goadsaudit-model"><?php esc_html_e( 'Business model', 'reklametrik' ); ?></label></th>
							<td>
								<?php
								$goadsaudit_model  = isset( $goadsaudit_form['business_model'] ) ? $goadsaudit_form['business_model'] : '';
								$goadsaudit_models = array(
									''          => __( 'Detect from the account', 'reklametrik' ),
									'ecommerce' => __( 'Online store', 'reklametrik' ),
									'leadgen'   => __( 'Lead generation (forms, calls, messages)', 'reklametrik' ),
									'local'     => __( 'Local business', 'reklametrik' ),
									'hybrid'    => __( 'Both sales and leads', 'reklametrik' ),
								);
								?>
								<select id="goadsaudit-model" name="business_model">
									<?php foreach ( $goadsaudit_models as $goadsaudit_value => $goadsaudit_label ) : ?>
										<option value="<?php echo esc_attr( $goadsaudit_value ); ?>"<?php selected( $goadsaudit_model, $goadsaudit_value ); ?>><?php echo esc_html( $goadsaudit_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="goadsaudit-country"><?php esc_html_e( 'Target country', 'reklametrik' ); ?></label></th>
							<td>
								<?php $goadsaudit_country = ! empty( $goadsaudit_form['target_country'] ) ? $goadsaudit_form['target_country'] : Go_Ads_Audit_Admin::default_country(); ?>
								<select id="goadsaudit-country" name="target_country" required>
									<option value=""><?php esc_html_e( 'Choose a country', 'reklametrik' ); ?></option>
									<?php foreach ( Go_Ads_Audit_Admin::countries() as $goadsaudit_value => $goadsaudit_label ) : ?>
										<option value="<?php echo esc_attr( $goadsaudit_value ); ?>"<?php selected( $goadsaudit_country, $goadsaudit_value ); ?>><?php echo esc_html( $goadsaudit_label ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'The main country your ads target. Search volumes and market data in the audit are read for this country.', 'reklametrik' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="goadsaudit-brand"><?php esc_html_e( 'Brand terms (optional)', 'reklametrik' ); ?></label></th>
							<td><input type="text" class="regular-text" id="goadsaudit-brand" name="brand_terms" value="<?php echo esc_attr( isset( $goadsaudit_form['brand_terms'] ) ? $goadsaudit_form['brand_terms'] : '' ); ?>">
							<p class="description"><?php esc_html_e( 'How people write your brand name, separated by commas. Lets the audit tell brand searches from generic ones.', 'reklametrik' ); ?></p></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Applying as', 'reklametrik' ); ?></th>
							<td>
								<?php $goadsaudit_applicant = isset( $goadsaudit_form['applicant'] ) ? $goadsaudit_form['applicant'] : 'isletme'; ?>
								<fieldset>
									<label><input type="radio" name="applicant" value="isletme"<?php checked( $goadsaudit_applicant, 'isletme' ); ?>> <?php esc_html_e( 'A business', 'reklametrik' ); ?></label><br>
									<label><input type="radio" name="applicant" value="bireysel"<?php checked( $goadsaudit_applicant, 'bireysel' ); ?>> <?php esc_html_e( 'An individual', 'reklametrik' ); ?></label>
								</fieldset>
							</td>
						</tr>
					</table>
					<p class="goadsaudit-consent">
						<label>
							<input type="checkbox" name="consent" value="1" required>
							<?php
							printf(
								/* translators: 1: service website address, 2: opening link tag to the privacy policy, 3: closing link tag. */
								esc_html__( 'I agree that the information in this form and the address of this site are sent to %1$s to prepare the audit, and I have read the %2$sprivacy policy%3$s.', 'reklametrik' ),
								'<strong>googleadskurulum.com</strong>',
								'<a href="' . esc_url( $view['service'] . '/gizlilik-politikasi' ) . '" target="_blank" rel="noopener noreferrer">',
								'</a>'
							);
							?>
						</label>
					</p>
					<p><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Start the free preview', 'reklametrik' ); ?></button></p>
					<p class="description"><?php esc_html_e( 'No payment or card details are requested for the preview.', 'reklametrik' ); ?></p>
				</form>
			</div>

			<div class="goadsaudit-card goadsaudit-side">
				<h2><?php esc_html_e( 'How it works', 'reklametrik' ); ?></h2>
				<ol class="goadsaudit-how">
					<li><strong><?php esc_html_e( 'Apply and confirm your e-mail.', 'reklametrik' ); ?></strong> <?php esc_html_e( 'Nothing starts until you open the verification link.', 'reklametrik' ); ?></li>
					<li><strong><?php esc_html_e( 'Accept the link invitation.', 'reklametrik' ); ?></strong> <?php esc_html_e( 'An invitation is sent to your Google Ads account; accepting it takes a minute and can be removed at any time.', 'reklametrik' ); ?></li>
					<li><strong><?php esc_html_e( 'The audit runs.', 'reklametrik' ); ?></strong> <?php esc_html_e( 'The account and its landing pages are checked. It takes about half an hour.', 'reklametrik' ); ?></li>
					<li><strong><?php esc_html_e( 'See your preview here.', 'reklametrik' ); ?></strong> <?php esc_html_e( 'Account score, category scores and the titles of all findings appear on this screen.', 'reklametrik' ); ?></li>
				</ol>
				<h3><?php esc_html_e( 'What is free and what is not', 'reklametrik' ); ?></h3>
				<p><?php esc_html_e( 'Everything this plugin does is free: the application, the audit and the preview shown here. The full report (evidence for every finding, step-by-step fixes, ready-made lists and the PDF) is a separate paid service delivered on the service website; this plugin does not sell or unlock it.', 'reklametrik' ); ?></p>
				<p><a href="<?php echo esc_url( $view['service'] . '/rapor' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See what the full report contains', 'reklametrik' ); ?></a></p>
			</div>
		</div>

	<?php elseif ( empty( $goadsaudit_app['token'] ) ) : ?>

		<div class="goadsaudit-card">
			<h2><?php esc_html_e( 'Check your inbox', 'reklametrik' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: e-mail address. */
					esc_html__( 'A preview already exists for this Google Ads account and %s. For your security its address is only sent by e-mail: open the sign-in link we sent to see the preview on the service website.', 'reklametrik' ),
					'<strong>' . esc_html( (string) $goadsaudit_app['pending_email'] ) . '</strong>'
				);
				?>
			</p>
			<?php $goadsaudit_button( 'goadsaudit_reset', __( 'Start a new application', 'reklametrik' ) ); ?>
		</div>

	<?php elseif ( ! $goadsaudit_state ) : ?>

		<div class="goadsaudit-card">
			<h2><?php esc_html_e( 'The status could not be loaded', 'reklametrik' ); ?></h2>
			<p><?php esc_html_e( 'Your application is stored on this site. Reload this page in a few minutes to try again.', 'reklametrik' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'reklametrik' ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Try again', 'reklametrik' ); ?></a></p>
			<?php $goadsaudit_button( 'goadsaudit_reset', __( 'Remove the application from this site', 'reklametrik' ), 'button-link' ); ?>
		</div>

	<?php else : ?>

		<?php if ( 'cancelled' !== $goadsaudit_step ) : ?>
			<ol class="goadsaudit-steps">
				<?php foreach ( $goadsaudit_order as $goadsaudit_position => $goadsaudit_key ) : ?>
					<?php
					$goadsaudit_class = 'todo';
					if ( false !== $goadsaudit_index && $goadsaudit_position < $goadsaudit_index ) {
						$goadsaudit_class = 'done';
					} elseif ( $goadsaudit_position === $goadsaudit_index ) {
						$goadsaudit_class = $goadsaudit_preview ? 'done' : 'now';
					}
					?>
					<li class="<?php echo esc_attr( $goadsaudit_class ); ?>"><span><?php echo esc_html( (string) ( $goadsaudit_position + 1 ) ); ?></span><?php echo esc_html( $goadsaudit_steps[ $goadsaudit_key ] ); ?></li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>

		<?php if ( 'cancelled' === $goadsaudit_step ) : ?>

			<div class="goadsaudit-card">
				<h2><?php esc_html_e( 'This application was cancelled', 'reklametrik' ); ?></h2>
				<p><?php esc_html_e( 'You can start a new application at any time.', 'reklametrik' ); ?></p>
				<?php $goadsaudit_button( 'goadsaudit_reset', __( 'Start a new application', 'reklametrik' ), 'button button-primary' ); ?>
			</div>

		<?php elseif ( 'received' === $goadsaudit_step ) : ?>

			<div class="goadsaudit-card">
				<h2><?php esc_html_e( 'Confirm your e-mail address', 'reklametrik' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: e-mail address. */
						esc_html__( 'We sent a verification link to %s. Open it to start the audit. If you cannot find it, check the spam folder.', 'reklametrik' ),
						'<strong>' . esc_html( (string) $goadsaudit_state['email'] ) . '</strong>'
					);
					?>
				</p>
				<p class="description"><?php esc_html_e( 'The link is required so that nobody can request an audit of an account that is not theirs.', 'reklametrik' ); ?></p>
				<?php $goadsaudit_button( 'goadsaudit_resend', __( 'Send the e-mail again', 'reklametrik' ) ); ?>
			</div>

		<?php elseif ( 'access' === $goadsaudit_step ) : ?>

			<div class="goadsaudit-card">
				<h2><?php esc_html_e( 'Accept the link invitation in Google Ads', 'reklametrik' ); ?></h2>
				<?php if ( $goadsaudit_state['hold'] ) : ?>
					<?php // The service put the application on hold for a manual check (for example the ownership of the account). ?>
					<p class="goadsaudit-warn"><strong><?php esc_html_e( 'Your application is being reviewed', 'reklametrik' ); ?>.</strong> <?php esc_html_e( 'Our team needs to check a detail before the audit continues. We will contact you by e-mail.', 'reklametrik' ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $goadsaudit_state['invitation']['failed'] ) ) : ?>
					<p class="goadsaudit-warn"><?php esc_html_e( 'The invitation could not be sent automatically. Our team has been notified and will send it shortly; you do not need to do anything.', 'reklametrik' ); ?></p>
				<?php elseif ( empty( $goadsaudit_state['invitation']['sent'] ) ) : ?>
					<p><?php esc_html_e( 'The invitation is being sent to your account. This page updates by itself.', 'reklametrik' ); ?></p>
				<?php else : ?>
					<p>
						<?php
						printf(
							/* translators: 1: Google Ads customer ID of the applicant, 2: customer ID of the service manager account. */
							esc_html__( 'A link invitation was sent to your Google Ads account %1$s from the manager account %2$s.', 'reklametrik' ),
							'<strong>' . esc_html( (string) $goadsaudit_state['customer_id'] ) . '</strong>',
							'<strong>' . esc_html( (string) $goadsaudit_state['invitation']['manager_id'] ) . '</strong>'
						);
						?>
					</p>
					<ol>
						<li><?php esc_html_e( 'Open Google Ads and go to Admin > Access and security.', 'reklametrik' ); ?></li>
						<li><?php esc_html_e( 'Open the Managers tab.', 'reklametrik' ); ?></li>
						<li><?php esc_html_e( 'Find the invitation and choose Accept.', 'reklametrik' ); ?></li>
					</ol>
					<p class="description"><?php esc_html_e( 'The audit only reads your account. You can remove the link in the same screen at any time.', 'reklametrik' ); ?></p>
					<?php
					if ( ! empty( $goadsaudit_state['can_check'] ) ) {
						$goadsaudit_button( 'goadsaudit_check', __( 'I accepted it, check now', 'reklametrik' ), 'button button-primary' );
					}
					?>
				<?php endif; ?>
			</div>

		<?php elseif ( 'audit' === $goadsaudit_step ) : ?>

			<div class="goadsaudit-card">
				<?php if ( 'no_spend' === $goadsaudit_state['hold'] ) : ?>
					<h2><?php esc_html_e( 'There is not enough data to audit yet', 'reklametrik' ); ?></h2>
					<p><?php esc_html_e( 'The account had no spend in the last 90 days, so a preview could not be prepared. You can try again from the service website once your ads have been running.', 'reklametrik' ); ?></p>
				<?php elseif ( $goadsaudit_state['hold'] ) : ?>
					<h2><?php esc_html_e( 'Your application is being reviewed', 'reklametrik' ); ?></h2>
					<p><?php esc_html_e( 'Our team needs to check a detail before the audit continues. We will contact you by e-mail.', 'reklametrik' ); ?></p>
				<?php else : ?>
					<h2><?php esc_html_e( 'Your account is being audited', 'reklametrik' ); ?></h2>
					<?php $goadsaudit_percent = ! empty( $goadsaudit_state['progress'] ) ? (int) $goadsaudit_state['progress']['percent'] : 3; ?>
					<div class="goadsaudit-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $goadsaudit_percent ); ?>"><i style="width:<?php echo esc_attr( (string) $goadsaudit_percent ); ?>%"></i></div>
					<?php $goadsaudit_note = ! empty( $goadsaudit_state['progress'] ) ? trim( $goadsaudit_state['progress']['label'] . ' · ' . $goadsaudit_state['progress']['remaining'], ' ·' ) : ''; ?>
					<p class="goadsaudit-progress-note" aria-live="polite"><strong><?php echo esc_html( $goadsaudit_note ); ?></strong></p>
					<p><?php esc_html_e( 'The account data is read, the landing pages are visited and the checks are run. It takes about half an hour; you will also get an e-mail when it is ready.', 'reklametrik' ); ?></p>
					<p class="description"><?php esc_html_e( 'You can close this page. It updates by itself while it is open.', 'reklametrik' ); ?></p>
				<?php endif; ?>
			</div>

		<?php elseif ( $goadsaudit_preview ) : ?>

			<?php
			$goadsaudit_score = isset( $goadsaudit_preview['score'] ) && is_numeric( $goadsaudit_preview['score'] ) ? (float) $goadsaudit_preview['score'] : null;
			$goadsaudit_tone  = 'high';
			if ( null !== $goadsaudit_score && $goadsaudit_score < 50 ) {
				$goadsaudit_tone = 'low';
			} elseif ( null !== $goadsaudit_score && $goadsaudit_score < 75 ) {
				$goadsaudit_tone = 'mid';
			}
			$goadsaudit_ring   = 326.73;
			$goadsaudit_titles = ! empty( $goadsaudit_preview['titles'] ) && is_array( $goadsaudit_preview['titles'] ) ? $goadsaudit_preview['titles'] : array();
			?>

			<div class="goadsaudit-hero goadsaudit-<?php echo esc_attr( $goadsaudit_tone ); ?>">
				<div class="goadsaudit-gauge">
					<svg viewBox="0 0 120 120" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: account score. */ __( 'Account score: %s out of 100', 'reklametrik' ), null === $goadsaudit_score ? '-' : number_format_i18n( $goadsaudit_score ) ) ); ?>">
						<circle class="track" cx="60" cy="60" r="52"></circle>
						<?php if ( null !== $goadsaudit_score ) : ?>
							<circle class="value" cx="60" cy="60" r="52" stroke-dasharray="<?php echo esc_attr( (string) $goadsaudit_ring ); ?>" stroke-dashoffset="<?php echo esc_attr( (string) round( $goadsaudit_ring * ( 1 - $goadsaudit_score / 100 ), 2 ) ); ?>"></circle>
						<?php endif; ?>
					</svg>
					<div class="goadsaudit-num"><strong><?php echo esc_html( null === $goadsaudit_score ? '-' : number_format_i18n( $goadsaudit_score ) ); ?></strong><span>/ 100</span></div>
				</div>
				<div>
					<p class="goadsaudit-kicker">
						<?php
						echo esc_html__( 'Account score', 'reklametrik' );
						if ( ! empty( $goadsaudit_preview['period'] ) ) {
							echo ' · ' . esc_html( (string) $goadsaudit_preview['period'] );
						}
						?>
					</p>
					<h2>
						<?php
						if ( 'low' === $goadsaudit_tone ) {
							esc_html_e( 'Your account needs urgent attention', 'reklametrik' );
						} elseif ( 'mid' === $goadsaudit_tone ) {
							esc_html_e( 'Your account works, but money is left on the table', 'reklametrik' );
						} else {
							esc_html_e( 'Your account is in good shape; time for fine tuning', 'reklametrik' );
						}
						?>
					</h2>
					<ul class="goadsaudit-stats">
						<li><strong><?php echo esc_html( number_format_i18n( (int) $goadsaudit_preview['checked'] ) ); ?></strong><span><?php esc_html_e( 'checks run', 'reklametrik' ); ?></span></li>
						<li><strong><?php echo esc_html( number_format_i18n( (int) $goadsaudit_preview['findings_total'] ) ); ?></strong><span><?php esc_html_e( 'findings', 'reklametrik' ); ?></span></li>
						<?php if ( ! empty( $goadsaudit_preview['high'] ) ) : ?>
							<li class="hot"><strong><?php echo esc_html( number_format_i18n( (int) $goadsaudit_preview['high'] ) ); ?></strong><span><?php esc_html_e( 'high priority', 'reklametrik' ); ?></span></li>
						<?php endif; ?>
					</ul>
				</div>
			</div>

			<?php if ( ! empty( $goadsaudit_preview['teasers'] ) && is_array( $goadsaudit_preview['teasers'] ) ) : ?>
				<h2><?php esc_html_e( 'What stands out at first glance', 'reklametrik' ); ?></h2>
				<ul class="goadsaudit-teasers">
					<?php foreach ( $goadsaudit_preview['teasers'] as $goadsaudit_item ) : ?>
						<li><strong><?php echo esc_html( (string) $goadsaudit_item['value'] ); ?></strong><span><?php echo esc_html( (string) $goadsaudit_item['label'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<div class="goadsaudit-grid">
				<?php if ( ! empty( $goadsaudit_preview['categories'] ) && is_array( $goadsaudit_preview['categories'] ) ) : ?>
					<div class="goadsaudit-card">
						<h2><?php esc_html_e( 'Category scores', 'reklametrik' ); ?></h2>
						<ul class="goadsaudit-cats">
							<?php foreach ( $goadsaudit_preview['categories'] as $goadsaudit_item ) : ?>
								<?php $goadsaudit_value = is_numeric( $goadsaudit_item['score'] ) ? (float) $goadsaudit_item['score'] : 0; ?>
								<li>
									<span><?php echo esc_html( (string) $goadsaudit_item['label'] ); ?></span>
									<div class="goadsaudit-bar"><i style="width:<?php echo esc_attr( (string) round( $goadsaudit_value ) ); ?>%"></i></div>
									<b><?php echo esc_html( number_format_i18n( $goadsaudit_value ) ); ?></b>
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="description"><?php esc_html_e( 'The score weighs passed and failed checks by their importance.', 'reklametrik' ); ?></p>
					</div>
				<?php endif; ?>

				<div class="goadsaudit-card">
					<h2>
						<?php
						printf(
							/* translators: %s: number of findings. */
							esc_html__( 'The %s findings in your account', 'reklametrik' ),
							esc_html( number_format_i18n( count( $goadsaudit_titles ) ) )
						);
						?>
					</h2>
					<?php if ( $goadsaudit_titles ) : ?>
						<ol class="goadsaudit-titles">
							<?php foreach ( $goadsaudit_titles as $goadsaudit_item ) : ?>
								<li>
									<span class="goadsaudit-sev goadsaudit-sev-<?php echo esc_attr( sanitize_html_class( strtolower( (string) $goadsaudit_item['severity'] ) ) ); ?>"><?php echo esc_html( (string) $goadsaudit_item['severity_label'] ); ?></span>
									<?php echo esc_html( (string) $goadsaudit_item['title'] ); ?>
									<?php if ( ! empty( $goadsaudit_item['category'] ) ) : ?>
										<em><?php echo esc_html( (string) $goadsaudit_item['category'] ); ?></em>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					<?php else : ?>
						<p><?php esc_html_e( 'No problems were found in the checks that could be run.', 'reklametrik' ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="goadsaudit-card goadsaudit-next">
				<h2><?php esc_html_e( 'The full report', 'reklametrik' ); ?></h2>
				<p><?php esc_html_e( 'This preview is complete and stays free. The full report is a separate paid service on the service website: for every finding it adds the evidence from your account, why it matters, step-by-step fixes, ready-made keyword lists and a PDF.', 'reklametrik' ); ?></p>
				<?php
				// The service says whether the full report exists in the language of this application.
				$goadsaudit_full = ! isset( $goadsaudit_state['full_report_available'] ) || ! empty( $goadsaudit_state['full_report_available'] );
				?>
				<?php if ( ! $goadsaudit_full ) : ?>
					<p><?php esc_html_e( 'The full report is currently produced in Turkish only; the English edition is in preparation.', 'reklametrik' ); ?></p>
				<?php endif; ?>
				<?php if ( $goadsaudit_track && ! empty( $goadsaudit_state['full_report'] ) ) : ?>
					<p><a class="button button-primary" href="<?php echo esc_url( $goadsaudit_track ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open your full report', 'reklametrik' ); ?></a></p>
				<?php elseif ( $goadsaudit_track && $goadsaudit_full ) : ?>
					<p><a class="button button-primary" href="<?php echo esc_url( $goadsaudit_track ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View the full report options on googleadskurulum.com', 'reklametrik' ); ?></a></p>
				<?php elseif ( $goadsaudit_track ) : ?>
					<p><a class="button" href="<?php echo esc_url( $goadsaudit_track ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open your application page on googleadskurulum.com', 'reklametrik' ); ?></a></p>
				<?php endif; ?>
			</div>

		<?php else : ?>

			<div class="goadsaudit-card">
				<h2><?php esc_html_e( 'Your preview is being prepared', 'reklametrik' ); ?></h2>
				<p><?php esc_html_e( 'The audit has finished and the preview will appear here shortly. Reload this page in a minute.', 'reklametrik' ); ?></p>
			</div>

		<?php endif; ?>

		<div class="goadsaudit-foot">
			<?php
			printf(
				/* translators: %s: application reference. */
				esc_html__( 'Application %s.', 'reklametrik' ),
				'<code>' . esc_html( (string) $goadsaudit_state['reference'] ) . '</code>'
			);
			?>
			<?php if ( $goadsaudit_track ) : ?>
				<a href="<?php echo esc_url( $goadsaudit_track ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open on the service website', 'reklametrik' ); ?></a> ·
			<?php endif; ?>
			<?php $goadsaudit_button( 'goadsaudit_reset', __( 'Remove from this site', 'reklametrik' ), 'button-link' ); ?>
		</div>

	<?php endif; ?>
</div>
