<?php
/**
 * `recurrent_charge` skill.
 *
 * Charges a stored card token (Redsys reference) without the cardholder
 * present — a merchant-initiated transaction. The skill provisions a
 * pending order for the amount and delegates the actual charge to the
 * gateway's own `pay_with_token_r()` through the bridge; it never
 * rebuilds the signed payload.
 *
 * Because a cardholder-not-present charge carries more risk, two gates
 * apply before the money moves:
 *   - The first charge against a token this client has never used, and
 *     any charge above the merchant's `sensitive_threshold`, is escalated
 *     to `input-required`. The task parks until a store administrator
 *     confirms it (Phase 8). Nothing is charged until then.
 *   - Above `max_amount` the charge is rejected outright (the task fails
 *     with `limit_exceeded` and a security event is logged).
 *
 * Once a token has been used (or admin-approved), later in-threshold
 * charges run directly.
 *
 * Required scope: a2a:payments:tokenize.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_Recurrent_Charge' ) ) :

	/**
	 * Class Redsys_A2A_Skill_Recurrent_Charge
	 *
	 * Not declared `final`: provisioning, token resolution, the charge
	 * call and the first-use check are `protected` seams so tests can
	 * subclass without WooCommerce or a real token vault.
	 */
	class Redsys_A2A_Skill_Recurrent_Charge extends Redsys_A2A_Skill {

		const SKILL_ID = 'recurrent_charge';

		/**
		 * Canonical id.
		 *
		 * @return string
		 */
		public function id(): string {
			return self::SKILL_ID;
		}

		/**
		 * Human-friendly name.
		 *
		 * @return string
		 */
		public function name(): string {
			return 'Recurrent Charge';
		}

		/**
		 * Description for the Agent Card.
		 *
		 * @return string
		 */
		public function description(): string {
			return 'Charge a stored card token without the cardholder present. The first charge against a new token, and charges above the sensitive threshold, require human confirmation (input-required).';
		}

		/**
		 * Tags.
		 *
		 * @return array<int,string>
		 */
		public function tags(): array {
			return array( 'payment', 'tokenize', 'recurrent', 'mit' );
		}

		/**
		 * Schema path.
		 *
		 * @return string
		 */
		public function input_schema_path(): string {
			$base = defined( 'REDSYS_PLUGIN_PATH' ) ? REDSYS_PLUGIN_PATH : dirname( __DIR__, 3 ) . '/';
			return $base . 'includes/a2a/schemas/skill-recurrent-charge.schema.json';
		}

		/**
		 * Required scope.
		 *
		 * @return string
		 */
		public function required_scope(): string {
			return Redsys_A2A_Scopes::PAYMENTS_TOKENIZE;
		}

		/**
		 * Examples.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function examples(): array {
			return array(
				array(
					'card_token'      => 'tok_8842',
					'amount'          => 1999,
					'currency'        => 'EUR',
					'order_reference' => 'SUB-2026-03',
				),
			);
		}

		/**
		 * Enforce ceilings and first-use sensitivity, then charge.
		 *
		 * @param object              $task    Task row.
		 * @param array<string,mixed> $input   Validated input.
		 * @param array<string,mixed> $context Caller context.
		 * @return array<string,mixed>
		 */
		public function execute( object $task, array $input, array $context ): array {
			$client_id    = (int) ( $context['client']->id ?? 0 );
			$token        = (string) ( $input['card_token'] ?? '' );
			$amount_cents = (int) ( $input['amount'] ?? 0 );
			$currency     = isset( $input['currency'] ) ? strtoupper( (string) $input['currency'] ) : '';

			if ( '' === $token || $amount_cents <= 0 ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => 'invalid_request',
						'message' => 'A card_token and a positive amount are required.',
					),
				);
			}

			if ( ! $this->within_max( $amount_cents ) ) {
				$this->log_security_event( $context, $task, 'limit_exceeded' );
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'      => 'limit_exceeded',
						'message'    => 'Charge amount exceeds the configured maximum.',
						'amount'     => $amount_cents,
						'max_amount' => Redsys_A2A_Limits::max_amount( self::SKILL_ID ),
					),
				);
			}

			$first_use = ! $this->token_approved( $client_id, $token );
			if ( $first_use || $this->is_sensitive_amount( $amount_cents ) ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::INPUT_REQUIRED,
					'artifacts' => array(
						'confirmation_required' => array(
							'reason'    => $first_use ? 'first_use_of_token' : 'amount_over_threshold',
							'message'   => 'This cardholder-not-present charge must be confirmed by a store administrator before it runs.',
							'amount'    => $amount_cents,
							'currency'  => $currency,
							'threshold' => Redsys_A2A_Limits::sensitive_threshold( self::SKILL_ID ),
						),
					),
				);
			}

			$order = $this->provision_order( $input, $client_id, (string) $task->task_id );
			if ( is_wp_error( $order ) ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => $order->get_error_code(),
						'message' => $order->get_error_message(),
					),
				);
			}

			$wc_order_id = (int) $order->get_id();
			$token_id    = $this->resolve_token_id( $token );
			$result      = $this->charge( $wc_order_id, $token_id );

			if ( is_wp_error( $result ) ) {
				return array(
					'state'       => Redsys_A2A_Task_State_Machine::FAILED,
					'wc_order_id' => $wc_order_id,
					'artifacts'   => array(
						'error'   => $result->get_error_code(),
						'message' => $result->get_error_message(),
					),
				);
			}

			if ( true !== $result ) {
				return array(
					'state'       => Redsys_A2A_Task_State_Machine::FAILED,
					'wc_order_id' => $wc_order_id,
					'artifacts'   => array(
						'error'   => 'charge_declined',
						'message' => 'The gateway declined the token charge.',
					),
				);
			}

			$this->approve_token( $client_id, $token );

			return array(
				'state'       => Redsys_A2A_Task_State_Machine::COMPLETED,
				'wc_order_id' => $wc_order_id,
				'artifacts'   => array(
					'charge' => array(
						'wc_order_id' => $wc_order_id,
						'amount'      => $amount_cents,
						'currency'    => $currency,
						'charged'     => true,
					),
				),
			);
		}

		/**
		 * Seam: whether the amount is within the configured ceiling.
		 *
		 * @param int $amount_cents Amount in cents.
		 * @return bool
		 */
		protected function within_max( int $amount_cents ): bool {
			return Redsys_A2A_Limits::within_max( self::SKILL_ID, $amount_cents );
		}

		/**
		 * Seam: whether the amount crosses the sensitive threshold.
		 *
		 * @param int $amount_cents Amount in cents.
		 * @return bool
		 */
		protected function is_sensitive_amount( int $amount_cents ): bool {
			return Redsys_A2A_Limits::is_sensitive_amount( self::SKILL_ID, $amount_cents );
		}

		/**
		 * Seam: whether this client has previously used this token.
		 *
		 * @param int    $client_id Client id.
		 * @param string $token     Card token.
		 * @return bool
		 */
		protected function token_approved( int $client_id, string $token ): bool {
			return Redsys_A2A_Limits::token_approved_for_client( $client_id, $token );
		}

		/**
		 * Seam: mark a token approved for direct future charges.
		 *
		 * @param int    $client_id Client id.
		 * @param string $token     Card token.
		 * @return void
		 */
		protected function approve_token( int $client_id, string $token ): void {
			Redsys_A2A_Limits::approve_token_for_client( $client_id, $token );
		}

		/**
		 * Seam: provision the pending order to charge.
		 *
		 * @param array<string,mixed> $input     Skill input.
		 * @param int                 $client_id Client id.
		 * @param string              $task_id   Task uuid.
		 * @return WC_Order|WP_Error
		 */
		protected function provision_order( array $input, int $client_id, string $task_id ) {
			return Redsys_A2A_Redsys_Bridge::provision_order( $input, 'redirect', $client_id, $task_id );
		}

		/**
		 * Seam: resolve the A2A card_token to a WooCommerce payment token
		 * id. Defaults to treating a numeric token as the id directly.
		 *
		 * @param string $token Card token identifier.
		 * @return int
		 */
		protected function resolve_token_id( string $token ): int {
			return ctype_digit( $token ) ? (int) $token : 0;
		}

		/**
		 * Seam: perform the merchant-initiated charge through the bridge.
		 *
		 * @param int $order_id WC order id.
		 * @param int $token_id WC payment token id.
		 * @return bool|WP_Error
		 */
		protected function charge( int $order_id, int $token_id ) {
			return Redsys_A2A_Redsys_Bridge::recurrent_charge( $order_id, $token_id );
		}

		/**
		 * Seam: record a security event when a limit is breached.
		 *
		 * @param array<string,mixed> $context Caller context.
		 * @param object              $task    Task row.
		 * @param string              $reason  Event reason.
		 * @return void
		 */
		protected function log_security_event( array $context, object $task, string $reason ): void {
			if ( ! class_exists( 'Redsys_A2A_Audit_Log' ) ) {
				return;
			}
			Redsys_A2A_Audit_Log::record(
				array(
					'client_id'      => isset( $context['client']->id ) ? (int) $context['client']->id : null,
					'task_id'        => (string) ( $task->task_id ?? '' ),
					'skill_id'       => self::SKILL_ID,
					'ip'             => $context['ip'] ?? null,
					'security_event' => true,
					'event_type'     => $reason,
				)
			);
		}
	}

endif;
