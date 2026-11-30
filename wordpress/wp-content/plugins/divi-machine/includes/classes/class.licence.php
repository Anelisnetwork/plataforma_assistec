<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'DE_DMACH_LICENCE' ) ) {

	class DE_DMACH_LICENCE {

		/** @var array<string,mixed>|null Cached licence check result for this request */
		private static ?array $request_cache = null;

		public function __construct() {
			$this->licence_deactivation_check();
		}

		public function __destruct() {}

		public static function get_licence_data() {
			return get_option( 'divi_machine_license' );
		}

		public static function update_licence_data( $license_data ) {
			self::flush_license_cache();
			update_option( 'divi_machine_license', $license_data );
		}

		public static function flush_license_cache(): void {
			delete_transient( 'de_dmach_license_ok' );
			delete_option( 'de_dmach_license_last_ok' );
			self::$request_cache = null;
		}

		/**
		 * Main licence check, with memoization + transient caching.
		 *
		 * @return bool True if licence is valid.
		 */
		public function licence_key_verify(): bool {

			// Always read current licence data first
			$license_data = self::get_licence_data();
			$current_key  = (string) ( $license_data['key'] ?? '' );

			// Request-level memo
			if ( self::$request_cache !== null && self::$request_cache['key'] === $current_key ) {
				return (bool) self::$request_cache['result']; // no log on hit
			}

			// Empty key: set memo, return false (no log needed)
			if ( $current_key === '' ) {
				delete_transient( 'de_dmach_license_ok' );
				update_option( 'de_dmach_license_last_ok', false );
				self::$request_cache = [ 'key' => $current_key, 'result' => false ];
				return false;
			}

			// Transient fast-path
			$cache_key = 'de_dmach_license_ok';
			$cached    = get_transient( $cache_key );
			if ( $cached !== false ) {
				self::$request_cache = [ 'key' => $current_key, 'result' => (bool) $cached ];
				return (bool) $cached; // no log on hit
			}

			// Build request
			$args = [
				'woo_sl_action'     => 'status-check',
				'licence_key'       => $current_key,
				'product_unique_id' => DE_DMACH_PRODUCT_ID,
				'domain'            => DE_DMACH_INSTANCE,
			];
			$request_uri = DE_DMACH_APP_API_URL . '?' . http_build_query( $args, '', '&' );

			$response = wp_remote_get( $request_uri, [ 'timeout' => 15 ] );

			if ( is_wp_error( $response ) ) {
				// Soft fail – use last known good if available.
				$last_ok = (bool) get_option( 'de_dmach_license_last_ok', false );
				set_transient( $cache_key, $last_ok, 15 * MINUTE_IN_SECONDS );
				self::$request_cache = [ 'key' => $current_key, 'result' => $last_ok ];
				return $last_ok;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( $code === 429 || $code >= 500 ) {
				// Soft fail (rate limit / server error).
				$last_ok = (bool) get_option( 'de_dmach_license_last_ok', false );
				set_transient( $cache_key, $last_ok, 15 * MINUTE_IN_SECONDS );
				self::$request_cache = [ 'key' => $current_key, 'result' => $last_ok ];
				return $last_ok;
			}

			if ( $code !== 200 ) {
				// Hard fail.
				update_option( 'de_dmach_license_last_ok', false );
				set_transient( $cache_key, false, HOUR_IN_SECONDS );
				self::$request_cache = [ 'key' => $current_key, 'result' => false ];
				return false;
			}

			// Parse response
			$body    = wp_remote_retrieve_body( $response );
			$decoded = json_decode( $body );
			$last    = is_array( $decoded ) ? end( $decoded ) : $decoded;

			if ( ! empty( $last->status ) && $last->status === 'success' ) {
				update_option( 'de_dmach_license_last_ok', true );
				set_transient( $cache_key, true, DAY_IN_SECONDS );
				self::$request_cache = [ 'key' => $current_key, 'result' => true ];
				return true;
			}

			// Explicit error from server = hard fail.
			update_option( 'de_dmach_license_last_ok', false );
			set_transient( $cache_key, false, HOUR_IN_SECONDS );
			self::$request_cache = [ 'key' => $current_key, 'result' => false ];
			return false;
		}

		public function is_local_instance(): bool {
			$instance = trailingslashit( DE_DMACH_INSTANCE );
			return (
				strpos( $instance, base64_decode( 'bG9jYWxob3N0Lw==' ) ) !== false
				|| strpos( $instance, base64_decode( 'MTI3LjAuMC4xLw==' ) ) !== false
				|| strpos( $instance, base64_decode( 'ZGl2aWVuZ2luZS5sb2M=' ) ) !== false // diviengine.loc
				|| strpos( $instance, base64_decode( 'c3RhZ2luZy53cGVuZ2luZS5jb20=' ) ) !== false
			);
		}

		/**
		 * Daily deactivation check (runs in constructor).
		 */
		public function licence_deactivation_check(): void {
			if ( ! $this->licence_key_verify() || $this->is_local_instance() ) {
				return;
			}

			$license_data = self::get_licence_data();
			if ( isset( $license_data['last_check'] ) && time() < ( $license_data['last_check'] + DAY_IN_SECONDS ) ) {
				return; // Already checked in last 24h.
			}

			$args = array(
				'woo_sl_action'     => 'status-check',
				'licence_key'       => $license_data['key'] ?? '',
				'product_unique_id' => DE_DMACH_PRODUCT_ID,
				'domain'            => DE_DMACH_INSTANCE,
			);
			$request_uri = DE_DMACH_APP_API_URL . '?' . http_build_query( $args, '', '&' );
			$response    = wp_remote_get( $request_uri, [ 'timeout' => 15 ] );

			if ( is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) !== 200 ) {
				return;
			}

			$decoded = json_decode( wp_remote_retrieve_body( $response ) );
			if ( empty( $decoded ) ) {
				return;
			}
			$last = end( $decoded );

			if ( isset( $last->status ) ) {
				if ( $last->status === 'success' ) {
					if ( in_array( $last->status_code, [ 's203', 's204' ], true ) ) {
						$license_data['key'] = '';
					}
				}
				if ( $last->status === 'error' ) {
					$license_data['key'] = '';
				}
			}

			$license_data['last_check'] = time();
			self::update_licence_data( $license_data );
		}
	}
}