<?php
/**
 * Sandbox-only Bearer provider for the A2A surface.
 *
 * Authorises a request when the caller sends a token issued by the
 * admin UI and stored as `auth_type='bearer'` in `a2a_clients`. The
 * mode is **only** active when both flags hold:
 *
 *   - `redsys_a2a_sandbox_mode` option === 'yes'
 *   - `WP_DEBUG` constant === true
 *
 * Without either, the provider rejects every request unconditionally —
 * an admin who flips `WP_DEBUG` off must not suddenly expose a weaker
 * authentication path. Bearer mode exists for `curl` smoke tests during
 * sandbox integration; it is not a production fallback.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Bearer_Provider' ) ) :

	/**
	 * Class Redsys_A2A_Bearer_Provider
	 */
	final class Redsys_A2A_Bearer_Provider {

		const SANDBOX_OPTION = 'redsys_a2a_sandbox_mode';

		/**
		 * Whether the provider is currently active.
		 *
		 * @return bool
		 */
		public static function is_enabled(): bool {
			if ( ! defined( 'WP_DEBUG' ) || true !== WP_DEBUG ) {
				return false;
			}
			return 'yes' === get_option( self::SANDBOX_OPTION, 'no' );
		}

		/**
		 * Resolve a plaintext bearer token to its A2A client row.
		 *
		 * @param string $bearer Plaintext token.
		 * @return object|null
		 */
		public static function resolve( string $bearer ): ?object {
			if ( '' === $bearer ) {
				return null;
			}
			if ( ! self::is_enabled() ) {
				return null;
			}
			if ( ! class_exists( 'Redsys_A2A_Clients_Store' ) ) {
				return null;
			}
			$client = Redsys_A2A_Clients_Store::find_by_bearer( $bearer );
			if ( ! $client || ! Redsys_A2A_Clients_Store::is_active( $client ) ) {
				return null;
			}
			return $client;
		}
	}

endif;
