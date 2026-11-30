<?php
/**
 * Merchant-configured limits for the A2A surface.
 *
 * Two distinct ceilings guard every money-moving skill:
 *
 *   1. A hard `max_amount` per operation. A request above it is
 *      rejected outright — the skill fails the task with a
 *      `limit_exceeded` artifact and the audit log records a security
 *      event. The operation never touches Redsys.
 *   2. A softer `sensitive_threshold` per operation. A request above
 *      it is not rejected but is escalated to `input-required`, parking
 *      the task until a human confirms it (the admin confirmation UI
 *      lands in Phase 8). Below the threshold the skill executes
 *      directly.
 *
 * The class also tracks, per A2A client, which card tokens have already
 * been used so `recurrent_charge` can treat the first charge against a
 * never-seen token as sensitive (cardholder-not-present risk) while
 * letting subsequent charges run directly.
 *
 * All limits live in a single `redsys_a2a_limits` option (NOT a WP
 * transient — see project rules) and are filterable so a site can wire
 * dynamic caps without editing this file. Amounts are integer cents;
 * `0` means "no cap" for `max_amount` and "never sensitive on amount"
 * for `sensitive_threshold`.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Limits' ) ) :

	/**
	 * Class Redsys_A2A_Limits
	 */
	final class Redsys_A2A_Limits {

		/**
		 * Option that stores the merchant's limit configuration.
		 */
		const OPTION = 'redsys_a2a_limits';

		/**
		 * Option that stores the per-client approved-token registry, so a
		 * token's first cardholder-not-present charge can be flagged
		 * sensitive while later charges run directly.
		 */
		const APPROVED_TOKENS_OPTION = 'redsys_a2a_approved_tokens';

		/**
		 * Default limit envelope. Everything defaults to "no cap" /
		 * "never sensitive" so enabling A2A never silently blocks an
		 * operation the merchant did not configure — caps are opt-in.
		 *
		 * @return array<string,mixed>
		 */
		public static function defaults(): array {
			return array(
				'max_amount'          => array(
					'create_payment'   => 0,
					'capture_payment'  => 0,
					'refund_payment'   => 0,
					'recurrent_charge' => 0,
					'tokenize_card'    => 0,
				),
				'sensitive_threshold' => array(
					'refund_payment'   => 0,
					'recurrent_charge' => 0,
				),
				'frequency'           => array(
					'payments_per_hour' => 0,
					'refunds_per_day'   => 0,
				),
				'aggregate_24h_cents' => 0,
				'max_body_bytes'      => 1048576,
			);
		}

		/**
		 * Resolve the effective configuration: stored option merged over
		 * the defaults, then run through a filter for dynamic overrides.
		 *
		 * @return array<string,mixed>
		 */
		public static function config(): array {
			$stored = get_option( self::OPTION, array() );
			$stored = is_array( $stored ) ? $stored : array();
			$config = self::merge_defaults( self::defaults(), $stored );

			/**
			 * Filter the resolved A2A limit configuration.
			 *
			 * @param array<string,mixed> $config Effective limits.
			 */
			$config = (array) apply_filters( 'redsys_a2a_limits_config', $config );
			return self::merge_defaults( self::defaults(), $config );
		}

		/**
		 * Hard ceiling, in cents, for an operation. `0` means no cap.
		 *
		 * @param string $operation Skill id.
		 * @return int
		 */
		public static function max_amount( string $operation ): int {
			$config = self::config();
			$map    = isset( $config['max_amount'] ) && is_array( $config['max_amount'] ) ? $config['max_amount'] : array();
			return isset( $map[ $operation ] ) ? max( 0, (int) $map[ $operation ] ) : 0;
		}

		/**
		 * Sensitive threshold, in cents, above which an operation must be
		 * escalated to input-required. `0` means never sensitive on
		 * amount.
		 *
		 * @param string $operation Skill id.
		 * @return int
		 */
		public static function sensitive_threshold( string $operation ): int {
			$config = self::config();
			$map    = isset( $config['sensitive_threshold'] ) && is_array( $config['sensitive_threshold'] ) ? $config['sensitive_threshold'] : array();
			return isset( $map[ $operation ] ) ? max( 0, (int) $map[ $operation ] ) : 0;
		}

		/**
		 * Whether an amount is within the hard ceiling for an operation.
		 * Always true when the operation has no cap.
		 *
		 * @param string $operation    Skill id.
		 * @param int    $amount_cents Amount in cents.
		 * @return bool
		 */
		public static function within_max( string $operation, int $amount_cents ): bool {
			$max = self::max_amount( $operation );
			if ( 0 === $max ) {
				return true;
			}
			return $amount_cents <= $max;
		}

		/**
		 * Whether an amount crosses the sensitive threshold for an
		 * operation. Always false when no threshold is configured.
		 *
		 * @param string $operation    Skill id.
		 * @param int    $amount_cents Amount in cents.
		 * @return bool
		 */
		public static function is_sensitive_amount( string $operation, int $amount_cents ): bool {
			$threshold = self::sensitive_threshold( $operation );
			if ( 0 === $threshold ) {
				return false;
			}
			return $amount_cents > $threshold;
		}

		/**
		 * Maximum accepted request body size, in bytes.
		 *
		 * @return int
		 */
		public static function max_body_bytes(): int {
			$config = self::config();
			$bytes  = isset( $config['max_body_bytes'] ) ? (int) $config['max_body_bytes'] : 0;
			return $bytes > 0 ? $bytes : (int) self::defaults()['max_body_bytes'];
		}

		/**
		 * Whether a given client has already used a given card token for a
		 * cardholder-not-present charge on this site. The first use is
		 * treated as sensitive; later uses run directly.
		 *
		 * @param int    $client_id A2A client internal id.
		 * @param string $token     Card token identifier.
		 * @return bool
		 */
		public static function token_approved_for_client( int $client_id, string $token ): bool {
			$registry = self::approved_tokens();
			$key      = self::token_key( $client_id, $token );
			return isset( $registry[ $key ] );
		}

		/**
		 * Record that a client may charge a token directly from now on.
		 * Called after a token's first sensitive charge is confirmed, or
		 * after a non-sensitive charge succeeds.
		 *
		 * @param int    $client_id A2A client internal id.
		 * @param string $token     Card token identifier.
		 * @return void
		 */
		public static function approve_token_for_client( int $client_id, string $token ): void {
			$registry = self::approved_tokens();
			$key      = self::token_key( $client_id, $token );
			if ( isset( $registry[ $key ] ) ) {
				return;
			}
			$registry[ $key ] = gmdate( 'Y-m-d H:i:s' );
			update_option( self::APPROVED_TOKENS_OPTION, $registry, false );
		}

		/**
		 * Stable, non-reversible key for a (client, token) pair so the
		 * registry never stores a raw token reference.
		 *
		 * @param int    $client_id Client id.
		 * @param string $token     Token identifier.
		 * @return string
		 */
		private static function token_key( int $client_id, string $token ): string {
			return $client_id . ':' . hash( 'sha256', $token );
		}

		/**
		 * The approved-token registry as an associative array.
		 *
		 * @return array<string,string>
		 */
		private static function approved_tokens(): array {
			$registry = get_option( self::APPROVED_TOKENS_OPTION, array() );
			return is_array( $registry ) ? $registry : array();
		}

		/**
		 * Recursively merge a stored config over the defaults so missing
		 * keys always fall back to a sane value and a partial option can
		 * never produce undefined-index access downstream.
		 *
		 * @param array<string,mixed> $defaults Default tree.
		 * @param array<string,mixed> $stored   Stored overrides.
		 * @return array<string,mixed>
		 */
		private static function merge_defaults( array $defaults, array $stored ): array {
			$out = $defaults;
			foreach ( $stored as $key => $value ) {
				if ( isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) && is_array( $value ) ) {
					$out[ $key ] = self::merge_defaults( $defaults[ $key ], $value );
				} else {
					$out[ $key ] = $value;
				}
			}
			return $out;
		}
	}

endif;
