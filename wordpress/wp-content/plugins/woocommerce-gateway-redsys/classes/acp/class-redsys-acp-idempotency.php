<?php
/**
 * Redsys ACP Idempotency utilities.
 *
 * Stores and validates Idempotency-Key usage to make POST requests safe to retry.
 * - First request with a new key: stores body hash and allows processing.
 * - Subsequent request with same key:
 *   - If body hash matches, allow (optionally return cached response if stored).
 *   - If body hash differs, return 409 Conflict.
 *
 * Also provides simple helpers to cache a response associated to a key.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Redsys_ACP_Idempotency' ) ) :

	/**
	 * Class Redsys_ACP_Idempotency
	 */
	final class Redsys_ACP_Idempotency {

		/**
		 * Transient prefixes.
		 *
		 * @var string
		 */
		const TRANSIENT_PREFIX      = 'redsys_acp_idem_';
		const TRANSIENT_RESP_PREFIX = 'redsys_acp_idem_resp_';

		/**
		 * Default TTL for idempotency records (24h).
		 *
		 * @var int
		 */
		const TTL = DAY_IN_SECONDS;

		/**
		 * Check and remember an idempotency key against the provided body hash.
		 *
		 * @param string $key       Idempotency-Key header value.
		 * @param string $body_hash Hex digest of the canonical request body (e.g., HMAC or sha256).
		 * @return true|\WP_Error   True if allowed; WP_Error(409) on conflict; WP_Error(400) on invalid key.
		 */
		public static function check_and_remember( string $key, string $body_hash ) {
			$k = self::normalize_key( $key );
			if ( '' === $k ) {
				return new \WP_Error( 'redsys_acp_idem_bad_key', __( 'Invalid Idempotency-Key.', 'woocommerce-redsys' ), array( 'status' => 400 ) );
			}

			$stored = WCRed()->get_redsys_transient( self::TRANSIENT_PREFIX . $k );
			if ( false === $stored ) {
				// First use: store and allow.
				WCRed()->set_redsys_transient( self::TRANSIENT_PREFIX . $k, (string) $body_hash, (int) apply_filters( 'redsys_acp_idem_ttl', self::TTL, $k ) );
				return true;
			}

			// Reuse: must match exactly.
			if ( hash_equals( (string) $stored, (string) $body_hash ) ) {
				return true;
			}

			return new \WP_Error( 'redsys_acp_idem_conflict', __( 'Idempotency conflict for this key.', 'woocommerce-redsys' ), array( 'status' => 409 ) );
		}

		/**
		 * Optionally remember a response payload for this key.
		 *
		 * @param string $key      Idempotency-Key.
		 * @param mixed  $response Any serializable payload (array/object/string).
		 * @return void
		 */
		public static function remember_response( string $key, $response ): void {
			$k = self::normalize_key( $key );
			if ( '' === $k ) {
				return;
			}
			$payload = maybe_serialize( $response );
			WCRed()->set_redsys_transient( self::TRANSIENT_RESP_PREFIX . $k, $payload, (int) apply_filters( 'redsys_acp_idem_ttl', self::TTL, $k ) );
		}

		/**
		 * Retrieve a cached response for this key, if any.
		 *
		 * @param string $key Idempotency-Key.
		 * @return mixed|null  The cached payload (unserialized) or null if none.
		 */
		public static function get_cached_response( string $key ) {
			$k = self::normalize_key( $key );
			if ( '' === $k ) {
				return null;
			}
			$payload = WCRed()->get_redsys_transient( self::TRANSIENT_RESP_PREFIX . $k );
			if ( false === $payload ) {
				return null;
			}
			return maybe_unserialize( $payload );
		}

		/**
		 * Normalize/sanitize an idempotency key to a safe token.
		 *
		 * Allows alnum plus . _ : - characters and truncates to 128 chars.
		 *
		 * @param string $key Raw key.
		 * @return string
		 */
		private static function normalize_key( string $key ): string {
			$k = (string) $key;
			$k = preg_replace( '/[^A-Za-z0-9._:-]/', '', $k );
			if ( null === $k ) {
				return '';
			}
			if ( strlen( $k ) > 128 ) {
				$k = substr( $k, 0, 128 );
			}
			return $k;
		}
	}

endif;
