<?php
/**
 * Provider registry helpers.
 *
 * Reads the WooCommerce Core Agentic registry (option set by
 * `Automattic\WooCommerce\Internal\Admin\Agentic\AgenticSettingsPage`) to
 * resolve a plaintext bearer token to a provider identifier and to list every
 * provider configured on the site.
 *
 * The lookup mirrors the cache policy of `Redsys_ACP_Auth::validate_bearer_token`
 * (5 minutes for hits, 1 minute for misses) so a freshly issued token starts
 * working immediately and a revoked token stops working within five minutes.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Provider_Registry' ) ) :

	/**
	 * Class Redsys_ACP_Provider_Registry
	 */
	final class Redsys_ACP_Provider_Registry {

		const CACHE_PREFIX     = 'redsys_acp_provider_';
		const CACHE_VALID_TTL  = 5 * MINUTE_IN_SECONDS;
		const CACHE_MISSING_TTL = MINUTE_IN_SECONDS;

		/**
		 * Resolve a plaintext bearer token to its provider id.
		 *
		 * Returns null when the token is not present in the Woo Agentic
		 * registry. Empty string is a valid provider id (means the entry is
		 * registered but has no explicit provider_id field), and we treat it
		 * as null too so callers can fall back uniformly.
		 *
		 * @param string $token Plaintext bearer token.
		 * @return string|null
		 */
		public static function provider_id_for_token( string $token ): ?string {
			if ( '' === $token ) {
				return null;
			}

			$cache_key = self::CACHE_PREFIX . hash( 'sha256', $token );
			$cached    = WCRed()->get_redsys_transient( $cache_key );
			if ( false !== $cached ) {
				if ( '__missing__' === $cached || '' === $cached ) {
					return null;
				}
				return (string) $cached;
			}

			$provider_id = self::lookup_provider_id( $token );

			if ( null === $provider_id || '' === $provider_id ) {
				WCRed()->set_redsys_transient( $cache_key, '__missing__', self::CACHE_MISSING_TTL );
				return null;
			}

			WCRed()->set_redsys_transient( $cache_key, $provider_id, self::CACHE_VALID_TTL );
			return $provider_id;
		}

		/**
		 * List every provider currently registered as `[provider_id => display_name]`.
		 *
		 * Intended for the admin UI dropdowns and for the dispatcher to know
		 * which providers exist when fanning out webhooks.
		 *
		 * @return array
		 */
		public static function list_providers(): array {
			$registry = self::registry();
			$out      = array();
			if ( ! is_array( $registry ) ) {
				return $out;
			}
			foreach ( $registry as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}
				$pid = isset( $entry['provider_id'] ) ? (string) $entry['provider_id'] : '';
				if ( '' === $pid ) {
					continue;
				}
				$name        = isset( $entry['display_name'] ) ? (string) $entry['display_name'] : $pid;
				$out[ $pid ] = $name;
			}
			return $out;
		}

		/**
		 * Forget every cached token <-> provider mapping. Called when the
		 * admin revokes a token from the UI.
		 *
		 * @return int Number of cache entries removed.
		 */
		public static function flush_cache(): int {
			global $wpdb;
			$prefix = '_transient_' . self::CACHE_PREFIX;
			$rows   = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$wpdb->esc_like( $prefix ) . '%'
				)
			);
			$count = 0;
			if ( is_array( $rows ) ) {
				foreach ( $rows as $option_name ) {
					$key = substr( (string) $option_name, strlen( '_transient_' ) );
					if ( '' !== $key && WCRed()->delete_redsys_transient( $key ) ) {
						++$count;
					}
				}
			}
			return $count;
		}

		/**
		 * Internal lookup: walk every entry of the Woo Agentic registry and
		 * return the provider id of the first one whose hashed bearer matches
		 * the given plaintext token.
		 *
		 * @param string $token Plaintext bearer token.
		 * @return string|null
		 */
		private static function lookup_provider_id( string $token ): ?string {
			$registry = self::registry();
			if ( ! is_array( $registry ) ) {
				return null;
			}
			foreach ( $registry as $entry ) {
				if ( ! is_array( $entry ) || empty( $entry['bearer_token'] ) ) {
					continue;
				}
				if ( ! function_exists( 'wp_check_password' ) ) {
					continue;
				}
				if ( wp_check_password( $token, (string) $entry['bearer_token'] ) ) {
					return isset( $entry['provider_id'] ) ? (string) $entry['provider_id'] : '';
				}
			}
			return null;
		}

		/**
		 * Return the raw Woo Agentic registry option, or empty array when the
		 * Woo Agentic class is not loaded.
		 *
		 * @return array
		 */
		private static function registry(): array {
			$option_name = self::registry_option_name();
			if ( '' === $option_name ) {
				return array();
			}
			$value = get_option( $option_name, array() );
			return is_array( $value ) ? $value : array();
		}

		/**
		 * Resolve the option name where Woo Core stores the Agentic registry.
		 * Returns empty string when Woo Agentic is not available.
		 *
		 * @return string
		 */
		private static function registry_option_name(): string {
			if ( class_exists( '\\Automattic\\WooCommerce\\Internal\\Admin\\Agentic\\AgenticSettingsPage' ) ) {
				return (string) \Automattic\WooCommerce\Internal\Admin\Agentic\AgenticSettingsPage::REGISTRY_OPTION;
			}
			// Fall back to the documented option name so test environments and
			// older Woo builds still work (matches the constant value Woo Core
			// sets at the time of writing).
			return 'woocommerce_agentic_providers';
		}
	}

endif;
