<?php
/**
 * Redsys App API client (api.joseconti.com).
 *
 * Firma y envía peticiones HMAC hacia api.joseconti.com.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @since 28.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redsys_App_Api_Client.
 */
class Redsys_App_Api_Client {
	/**
	 * Default API base.
	 *
	 * @var string
	 */
	const DEFAULT_API_BASE = 'https://api.joseconti.com';

	/**
	 * Request timeout.
	 *
	 * @var int
	 */
	protected $timeout = 30;

	/**
	 * Log source.
	 *
	 * @var string
	 */
	protected $log_source = 'redsys-app-api';

	/**
	 * Debug flag.
	 *
	 * @var bool
	 */
	protected $debug = false;

	/**
	 * Redsys_App_Api_Client constructor.
	 *
	 * @param array $args Args.
	 */
	public function __construct( $args = array() ) {
		$args             = wp_parse_args(
			$args,
			array(
				'timeout'    => $this->timeout,
				'log_source' => $this->log_source,
				'debug'      => ( defined( 'WP_DEBUG' ) && WP_DEBUG ),
			)
		);
		$this->timeout    = (int) $args['timeout'];
		$this->log_source = $args['log_source'];
		$this->debug      = (bool) $args['debug'];
	}

	/**
	 * Checks whether the App proxy is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return 'yes' === get_option( 'redsys_app_push_enabled', 'no' );
	}

	/**
	 * Returns the license key used for HMAC signing.
	 *
	 * @return string
	 */
	public function get_license_key() {
		$app_license = get_option( 'redsys_app_license_key', '' );
		$app_license = is_string( $app_license ) ? trim( $app_license ) : '';

		if ( '' !== $app_license ) {
			return sanitize_text_field( $app_license );
		}

		$legacy_license = get_option( REDSYS_PREFIX . '_license_key', '' );
		return sanitize_text_field( (string) $legacy_license );
	}

	/**
	 * Returns the configured API base URL.
	 *
	 * @return string
	 */
	public function get_api_base() {
		$api_base = get_option( 'redsys_app_api_base', self::DEFAULT_API_BASE );
		$api_base = is_string( $api_base ) ? trim( $api_base ) : self::DEFAULT_API_BASE;

		if ( '' === $api_base ) {
			$api_base = self::DEFAULT_API_BASE;
		}

		$api_base = untrailingslashit( esc_url_raw( $api_base ) );
		if ( 0 !== strpos( $api_base, 'https://' ) ) {
			$api_base = set_url_scheme( $api_base, 'https' );
		}

		return $api_base;
	}

	/**
	 * Returns the site domain used in payloads.
	 *
	 * @return string|WP_Error
	 */
	public function get_site_domain() {
		$site_domain = esc_url_raw( home_url( '/' ) );
		if ( empty( $site_domain ) ) {
			return new WP_Error( 'redsys_app_missing_domain', __( 'Site domain is not available.', 'woocommerce-redsys' ) );
		}

		if ( 0 !== strpos( $site_domain, 'https://' ) ) {
			$site_domain = set_url_scheme( $site_domain, 'https' );
		}

		return untrailingslashit( $site_domain );
	}

	/**
	 * Returns APNs environment (production|sandbox).
	 *
	 * @return string
	 */
	public function get_apns_environment() {
		$env = get_option( 'redsys_app_apns_env', 'production' );
		return in_array( $env, array( 'production', 'sandbox' ), true ) ? $env : 'production';
	}

	/**
	 * Sends a signed POST request to the given path.
	 *
	 * @param string $path        API path (e.g., /v1/auth).
	 * @param array  $payload     Data to send (license_key and site_domain are injected if missing).
	 * @param array  $args        Extra args for wp_remote_post. Accepted: headers, timeout, mask_fields.
	 * @return array|WP_Error
	 */
	public function send_signed_post( $path, array $payload, array $args = array() ) {
		$license_key = $this->get_license_key();
		if ( '' === $license_key ) {
			return new WP_Error( 'redsys_app_missing_license', __( 'License key is required to sign the request.', 'woocommerce-redsys' ) );
		}

		$site_domain = $this->get_site_domain();
		if ( is_wp_error( $site_domain ) ) {
			return $site_domain;
		}

		if ( empty( $payload['license_key'] ) ) {
			$payload['license_key'] = $license_key;
		}

		if ( empty( $payload['site_domain'] ) ) {
			$payload['site_domain'] = $site_domain;
		}

		$body = wp_json_encode( $payload );
		if ( false === $body ) {
			return new WP_Error( 'redsys_app_json_encoding_error', __( 'Unable to encode request body.', 'woocommerce-redsys' ) );
		}

		$signature = hash_hmac( 'sha256', $body, $license_key );
		$endpoint  = trailingslashit( $this->get_api_base() ) . ltrim( $path, '/' );

		if ( ! wp_http_validate_url( $endpoint ) ) {
			return new WP_Error( 'redsys_app_invalid_endpoint', __( 'Invalid API endpoint URL.', 'woocommerce-redsys' ) );
		}

		$headers = array(
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
			'X-Signature'  => $signature,
			'User-Agent'   => 'WooCommerce-Redsys-App/' . REDSYS_VERSION,
		);

		if ( isset( $args['headers'] ) && is_array( $args['headers'] ) ) {
			$headers = array_merge( $headers, $args['headers'] );
		}

		$request_args = wp_parse_args(
			$args,
			array(
				'method'    => 'POST',
				'headers'   => $headers,
				'body'      => $body,
				'timeout'   => $this->timeout,
				'sslverify' => true,
			)
		);

		unset( $request_args['mask_fields'] ); // Internal use only.

		$this->log_debug(
			sprintf(
				'POST %1$s | headers: %2$s | payload: %3$s',
				$endpoint,
				wp_json_encode( array_keys( $headers ) ),
				wp_json_encode( $this->mask_payload_for_log( $payload, isset( $args['mask_fields'] ) ? (array) $args['mask_fields'] : array() ) )
			)
		);

		$response = wp_remote_post( $endpoint, $request_args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );
		$decoded     = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			return new WP_Error(
				'redsys_app_api_error',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'Unexpected response from api.joseconti.com (HTTP %d).', 'woocommerce-redsys' ),
					$status_code
				),
				array(
					'status' => $status_code,
					'body'   => $raw_body,
				)
			);
		}

		return array(
			'status' => $status_code,
			'body'   => $raw_body,
			'json'   => is_array( $decoded ) ? $decoded : array(),
		);
	}

	/**
	 * Sends a push event to the central API.
	 *
	 * @param array $payload Push payload.
	 * @return array|WP_Error
	 */
	public function send_push( array $payload ) {
		return $this->send_signed_post(
			'/v1/push/send',
			$payload,
			array(
				'mask_fields' => array(),
			)
		);
	}

	/**
	 * Masks sensitive fields before logging.
	 *
	 * @param array $payload     Payload.
	 * @param array $mask_fields Fields to mask.
	 * @return array
	 */
	protected function mask_payload_for_log( array $payload, array $mask_fields ) {
		if ( empty( $mask_fields ) ) {
			return $payload;
		}

		foreach ( $mask_fields as $field ) {
			if ( isset( $payload[ $field ] ) ) {
				$payload[ $field ] = '***';
			}
		}

		return $payload;
	}

	/**
	 * Debug log helper.
	 *
	 * @param string $message Message.
	 */
	protected function log_debug( $message ) {
		if ( $this->debug && function_exists( 'WCRed' ) ) {
			WCRed()->log( $this->log_source, $message );
		}
	}
}
