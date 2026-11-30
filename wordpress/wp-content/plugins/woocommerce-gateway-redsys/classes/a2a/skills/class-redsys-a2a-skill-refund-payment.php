<?php
/**
 * `refund_payment` skill.
 *
 * Refunds a captured payment in full or in part. The skill never
 * rebuilds the Redsys payload: it resolves the order and delegates to
 * WooCommerce's own refund pipeline through the bridge, so the refund is
 * recorded on the order and the gateway's `process_refund()` asks Redsys
 * for the money back.
 *
 * Two ceilings guard the operation:
 *   - Above `max_amount` the refund is rejected outright (the task fails
 *     with `limit_exceeded` and a security event is logged). The money
 *     is never moved.
 *   - Above `sensitive_threshold` the refund is escalated to
 *     `input-required`: the task parks and waits for a human to confirm
 *     it from the admin panel (Phase 8). The refund is NOT executed
 *     until then.
 *
 * Required scope: a2a:payments:refund.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_Refund_Payment' ) ) :

	/**
	 * Class Redsys_A2A_Skill_Refund_Payment
	 *
	 * Not declared `final`: order resolution, the limit checks and the
	 * refund call are `protected` seams so tests can subclass without
	 * touching WooCommerce.
	 */
	class Redsys_A2A_Skill_Refund_Payment extends Redsys_A2A_Skill {

		const SKILL_ID = 'refund_payment';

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
			return 'Refund Payment';
		}

		/**
		 * Description for the Agent Card.
		 *
		 * @return string
		 */
		public function description(): string {
			return 'Refund a captured payment in full or in part. Refunds above the merchant sensitive threshold require human confirmation (input-required).';
		}

		/**
		 * Tags.
		 *
		 * @return array<int,string>
		 */
		public function tags(): array {
			return array( 'payment', 'refund' );
		}

		/**
		 * Schema path.
		 *
		 * @return string
		 */
		public function input_schema_path(): string {
			$base = defined( 'REDSYS_PLUGIN_PATH' ) ? REDSYS_PLUGIN_PATH : dirname( __DIR__, 3 ) . '/';
			return $base . 'includes/a2a/schemas/skill-refund-payment.schema.json';
		}

		/**
		 * Required scope.
		 *
		 * @return string
		 */
		public function required_scope(): string {
			return Redsys_A2A_Scopes::PAYMENTS_REFUND;
		}

		/**
		 * Whether this invocation is sensitive (amount over threshold).
		 * Informational for the Agent Card; enforcement lives in execute().
		 *
		 * @param array<string,mixed> $input Validated input.
		 * @return bool
		 */
		public function is_sensitive( array $input ): bool {
			if ( ! isset( $input['amount'] ) ) {
				return Redsys_A2A_Limits::sensitive_threshold( self::SKILL_ID ) > 0;
			}
			return Redsys_A2A_Limits::is_sensitive_amount( self::SKILL_ID, (int) $input['amount'] );
		}

		/**
		 * Examples.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function examples(): array {
			return array(
				array( 'payment_id' => 'b9b3f9a4-6e8c-4f9a-8b6e-2d0c2c3a8b27' ),
				array(
					'wc_order_id' => 1234,
					'amount'      => 500,
					'reason'      => 'Customer request',
				),
			);
		}

		/**
		 * Resolve the order, enforce both ceilings, then refund.
		 *
		 * @param object              $task    Task row.
		 * @param array<string,mixed> $input   Validated input.
		 * @param array<string,mixed> $context Caller context.
		 * @return array<string,mixed>
		 */
		public function execute( object $task, array $input, array $context ): array {
			$order = $this->resolve_order( $input );
			if ( null === $order ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => 'payment_not_found',
						'message' => 'No payment matched the supplied identifier.',
					),
				);
			}

			$amount_cents = isset( $input['amount'] ) ? (int) $input['amount'] : $this->order_total_in_cents( $order );
			$reason       = isset( $input['reason'] ) ? sanitize_text_field( (string) $input['reason'] ) : '';
			$wc_order_id  = (int) $order->get_id();

			if ( ! $this->within_max( $amount_cents ) ) {
				$this->log_security_event( $context, $task, 'limit_exceeded' );
				return array(
					'state'       => Redsys_A2A_Task_State_Machine::FAILED,
					'wc_order_id' => $wc_order_id,
					'artifacts'   => array(
						'error'      => 'limit_exceeded',
						'message'    => 'Refund amount exceeds the configured maximum.',
						'amount'     => $amount_cents,
						'max_amount' => Redsys_A2A_Limits::max_amount( self::SKILL_ID ),
					),
				);
			}

			if ( $this->is_sensitive_amount( $amount_cents ) ) {
				return array(
					'state'       => Redsys_A2A_Task_State_Machine::INPUT_REQUIRED,
					'wc_order_id' => $wc_order_id,
					'artifacts'   => array(
						'confirmation_required' => array(
							'reason'      => 'amount_over_threshold',
							'message'     => 'This refund exceeds the sensitive threshold and must be confirmed by a store administrator before it runs.',
							'wc_order_id' => $wc_order_id,
							'amount'      => $amount_cents,
							'currency'    => (string) $order->get_currency(),
							'threshold'   => Redsys_A2A_Limits::sensitive_threshold( self::SKILL_ID ),
						),
					),
				);
			}

			$result = $this->refund( $wc_order_id, isset( $input['amount'] ) ? $amount_cents : null, $reason );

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

			return array(
				'state'       => Redsys_A2A_Task_State_Machine::COMPLETED,
				'wc_order_id' => $wc_order_id,
				'artifacts'   => array(
					'refund' => array(
						'wc_order_id' => $wc_order_id,
						'amount'      => $amount_cents,
						'currency'    => (string) $order->get_currency(),
						'reason'      => $reason,
						'refunded'    => true,
					),
				),
			);
		}

		/**
		 * Seam: resolve the WC_Order referenced by the input.
		 *
		 * @param array<string,mixed> $input Validated input.
		 * @return WC_Order|null
		 */
		protected function resolve_order( array $input ) {
			return Redsys_A2A_Skill_Order_Resolver::resolve( $input );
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
		 * Seam: perform the refund through the bridge.
		 *
		 * @param int      $order_id     WC order id.
		 * @param int|null $amount_cents Amount in cents, or null for full.
		 * @param string   $reason       Refund reason.
		 * @return mixed WC_Order_Refund|WP_Error
		 */
		protected function refund( int $order_id, ?int $amount_cents, string $reason ) {
			return Redsys_A2A_Redsys_Bridge::refund( $order_id, $amount_cents, $reason );
		}

		/**
		 * Seam: order total expressed in cents.
		 *
		 * @param WC_Order $order Order.
		 * @return int
		 */
		protected function order_total_in_cents( $order ): int {
			return (int) round( (float) $order->get_total() * 100 );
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
