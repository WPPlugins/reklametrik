<?php
/**
 * Client for the GDO Medya audit service API.
 *
 * Every request in this class is triggered by an action of the site administrator on the plugin
 * screen. Nothing is sent before the administrator submits the application form and agrees to
 * the data being sent to the service.
 *
 * @package Go_Ads_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Talks to the service over HTTPS with the WordPress HTTP API.
 */
class Go_Ads_Audit_Api {

	/**
	 * Base address of the service API.
	 *
	 * @return string
	 */
	private function base() {
		/**
		 * Filters the API base address (useful for local testing).
		 *
		 * @param string $base API base address without a trailing slash.
		 */
		$base = apply_filters( 'goadsaudit_api_base', GOADSAUDIT_SERVICE_URL . '/api/eklenti/v1' );
		return untrailingslashit( (string) $base );
	}

	/**
	 * Sends a request and decodes the JSON answer.
	 *
	 * @param string     $method HTTP method.
	 * @param string     $path   Path under the API base, starting with a slash.
	 * @param array|null $body    Data sent as JSON, or null.
	 * @param int        $timeout Seconds to wait for the service.
	 * @return array|WP_Error Decoded answer, or an error when the service cannot be reached.
	 */
	private function request( $method, $path, $body = null, $timeout = 20 ) {
		$args = array(
			'method'  => $method,
			'timeout' => $timeout,
			'headers' => array(
				'Accept'       => 'application/json',
				'Content-Type' => 'application/json; charset=utf-8',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		$response = wp_remote_request( $this->base() . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'goadsaudit_bad_response', __( 'The service returned an unexpected answer.', 'reklametrik' ) );
		}
		$data['http_status'] = (int) wp_remote_retrieve_response_code( $response );
		return $data;
	}

	/**
	 * Submits the free preview application.
	 *
	 * @param array $fields Sanitized form fields.
	 * @return array|WP_Error
	 */
	public function apply( array $fields ) {
		return $this->request( 'POST', '/basvuru', $fields );
	}

	/**
	 * Reads the current state of an application.
	 *
	 * This runs while the plugin screen is rendered, so it waits less than the form actions do:
	 * a slow service must not hold the dashboard for long.
	 *
	 * @param string $token Application key returned by the service.
	 * @return array|WP_Error
	 */
	public function state( $token ) {
		return $this->request( 'GET', '/basvuru/' . rawurlencode( $token ), null, 8 );
	}

	/**
	 * Asks the service to send the verification e-mail again.
	 *
	 * @param string $token Application key.
	 * @return array|WP_Error
	 */
	public function resend( $token ) {
		return $this->request( 'POST', '/basvuru/' . rawurlencode( $token ) . '/eposta' );
	}

	/**
	 * Asks the service to check whether account access has been granted.
	 *
	 * @param string $token Application key.
	 * @return array|WP_Error
	 */
	public function check_access( $token ) {
		return $this->request( 'POST', '/basvuru/' . rawurlencode( $token ) . '/erisim' );
	}
}
