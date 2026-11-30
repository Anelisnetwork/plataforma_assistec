<?php
/**
 * Bridge between the A2A scope vocabulary and the UCP OAuth server.
 *
 * Wires three filters added in Phase 0.5:
 *
 *   - `redsys_oauth_supported_scopes`     merges the A2A scopes into
 *     the UCP allowlist so a client may request `a2a:payments:*` and
 *     have it survive `sanitize_scopes()`.
 *   - `redsys_oauth_scope_alias_map`      contributes any future A2A
 *     synonym pairs (none today; the hook is in place so we never
 *     have to touch this file again to add them).
 *   - `redsys_oauth_client_id_prefix`     decides the id prefix for a
 *     given `client_type`. Phase 0.5 already accepts the filter; here
 *     we make sure `client_type=a2a` yields the `a2a_` prefix and we
 *     leave UCP and any future type untouched.
 *
 * The bridge is intentionally thin — every concrete scope name lives
 * in `Redsys_A2A_Scopes`. If a new scope is added there, the bridge
 * picks it up automatically.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_OAuth_Bridge' ) ) :

	/**
	 * Class Redsys_A2A_OAuth_Bridge
	 */
	final class Redsys_A2A_OAuth_Bridge {

		/**
		 * Idempotent flag so multiple bootstrap calls do not duplicate filters.
		 *
		 * @var bool
		 */
		private static $registered = false;

		/**
		 * Register the bridge filters into the UCP OAuth server.
		 *
		 * @return void
		 */
		public static function register(): void {
			if ( self::$registered ) {
				return;
			}
			self::$registered = true;

			add_filter( 'redsys_oauth_supported_scopes', array( __CLASS__, 'extend_supported_scopes' ) );
			add_filter( 'redsys_oauth_scope_alias_map', array( __CLASS__, 'extend_scope_alias_map' ) );
			add_filter( 'redsys_oauth_client_id_prefix', array( __CLASS__, 'client_id_prefix' ), 10, 2 );
		}

		/**
		 * Merge the A2A scope list into the UCP allowlist.
		 *
		 * @param mixed $scopes UCP default scopes.
		 * @return array<int,string>
		 */
		public static function extend_supported_scopes( $scopes ): array {
			$scopes = is_array( $scopes ) ? $scopes : array();
			if ( class_exists( 'Redsys_A2A_Scopes' ) ) {
				$scopes = array_merge( $scopes, Redsys_A2A_Scopes::all() );
			}
			return array_values( array_unique( $scopes ) );
		}

		/**
		 * Merge any A2A alias mappings into the UCP map. Currently empty
		 * but keeps the hook visible for future synonyms.
		 *
		 * @param mixed $map UCP default alias map.
		 * @return array<string,string>
		 */
		public static function extend_scope_alias_map( $map ): array {
			$map = is_array( $map ) ? $map : array();
			if ( class_exists( 'Redsys_A2A_Scopes' ) ) {
				$map = array_merge( $map, Redsys_A2A_Scopes::alias_map() );
			}
			return $map;
		}

		/**
		 * Lock in the `a2a_` prefix for A2A clients regardless of how
		 * the upstream filter chain mutated the default.
		 *
		 * @param string $prefix      Current prefix proposal.
		 * @param string $client_type Client type bucket.
		 * @return string
		 */
		public static function client_id_prefix( $prefix, string $client_type ): string {
			if ( 'a2a' === $client_type ) {
				return 'a2a_';
			}
			return (string) $prefix;
		}
	}

endif;
