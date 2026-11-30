<?php
/**
 * Closed scope vocabulary for the A2A surface.
 *
 * Every A2A scope lives in the `a2a:` namespace to keep them clearly
 * separated from UCP `commerce:*` / `dev.ucp.shopping.*` scopes inside
 * the shared `redsys_ucp_oauth_clients` table. A token issued for one
 * surface never accidentally satisfies a scope check on the other.
 *
 * The list is intentionally short — payments only. Skills opt into
 * single scopes; broader scopes do NOT imply narrower ones (a token
 * with `a2a:payments:refund` does not get `a2a:payments:read` for free).
 * Phase 3 enforces this explicitness; the UCP synonym resolver only
 * kicks in for the `commerce:* <-> dev.ucp.shopping.*` pairs.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Scopes' ) ) :

	/**
	 * Class Redsys_A2A_Scopes
	 */
	final class Redsys_A2A_Scopes {

		const PAYMENTS_READ     = 'a2a:payments:read';
		const PAYMENTS_CREATE   = 'a2a:payments:create';
		const PAYMENTS_CAPTURE  = 'a2a:payments:capture';
		const PAYMENTS_REFUND   = 'a2a:payments:refund';
		const PAYMENTS_TOKENIZE = 'a2a:payments:tokenize';

		/**
		 * Full closed list of A2A scopes. Order matters for admin UI
		 * presentation (least to most powerful).
		 *
		 * @return array<int,string>
		 */
		public static function all(): array {
			return array(
				self::PAYMENTS_READ,
				self::PAYMENTS_CREATE,
				self::PAYMENTS_CAPTURE,
				self::PAYMENTS_REFUND,
				self::PAYMENTS_TOKENIZE,
			);
		}

		/**
		 * Scope -> human description map. Used in admin UI consent
		 * screen and in the Agent Card scope vocabulary.
		 *
		 * @return array<string,string>
		 */
		public static function descriptions(): array {
			return array(
				self::PAYMENTS_READ     => 'Read payment status, list payments, query history.',
				self::PAYMENTS_CREATE   => 'Create new payment sessions (redirect, InSite, Bizum).',
				self::PAYMENTS_CAPTURE  => 'Capture pre-authorized payments.',
				self::PAYMENTS_REFUND   => 'Refund captured payments in full or in part.',
				self::PAYMENTS_TOKENIZE => 'Tokenize cards and execute recurrent charges against stored tokens.',
			);
		}

		/**
		 * A2A scopes share no canonical/alias mapping today; every name
		 * is canonical. We expose the helper so the UCP server can merge
		 * an empty array without special-casing.
		 *
		 * @return array<string,string>
		 */
		public static function alias_map(): array {
			return array();
		}

		/**
		 * Map skill id -> required scope. Used by the JSON-RPC dispatcher
		 * and by the admin UI when toggling skills.
		 *
		 * @return array<string,string>
		 */
		public static function skill_requirements(): array {
			return array(
				'query_payment_status' => self::PAYMENTS_READ,
				'list_payments'        => self::PAYMENTS_READ,
				'create_payment'       => self::PAYMENTS_CREATE,
				'capture_payment'      => self::PAYMENTS_CAPTURE,
				'refund_payment'       => self::PAYMENTS_REFUND,
				'tokenize_card'        => self::PAYMENTS_TOKENIZE,
				'recurrent_charge'     => self::PAYMENTS_TOKENIZE,
			);
		}

		/**
		 * Whether a granted scope set satisfies a required A2A scope.
		 * No implication chain — exact match only.
		 *
		 * @param string $required Required scope.
		 * @param array  $granted  Scopes attached to the token.
		 * @return bool
		 */
		public static function is_granted( string $required, array $granted ): bool {
			return in_array( $required, $granted, true );
		}

		/**
		 * Whether the supplied string is one of the A2A scopes.
		 *
		 * @param string $scope Scope candidate.
		 * @return bool
		 */
		public static function is_a2a_scope( string $scope ): bool {
			return in_array( $scope, self::all(), true );
		}
	}

endif;
