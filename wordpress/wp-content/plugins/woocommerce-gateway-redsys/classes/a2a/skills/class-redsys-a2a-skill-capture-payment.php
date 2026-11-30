<?php
/**
 * `capture_payment` skill.
 *
 * Confirms (captures) a payment that was previously pre-authorized.
 * The skill never rebuilds the Redsys payload: it resolves the order
 * referenced by the caller and delegates to the gateway's own
 * `ask_for_confirm_preauthorization()` through the bridge. A capture is
 * synchronous — the task resolves to `completed` on a confirmed capture
 * or `failed` when the gateway declines.
 *
 * The amount is optional integer cents for a partial capture; omitting
 * it captures the full pre-authorized total. Captures above the
 * merchant's `max_amount` ceiling are rejected outright and logged as a
 * security event.
 *
 * Required scope: a2a:payments:capture.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_Capture_Payment' ) ) :

	/**
	 * Class Redsys_A2A_Skill_Capture_Payment
	 *
	 * Not declared `final`: order resolution, the limit check and the
	 * capture call are `protected` seams so tests can subclass and inject
	 * fixtures without spinning up WooCommerce.
	 */
	class Redsys_A2A_Skill_Capture_Payment extends Redsys_A2A_Skill {

		const SKILL_ID = 'capture_payment';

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
			return 'Capture Payment';
		}

		/**
		 * Description for the Agent Card.
		 *
		 * @return string
		 */
		public function description(): string {
			return 'Capture (confirm) a previously pre-authorized payment, in full or in part. Identify the payment by A2A task id or WooCommerce order id.';
		}

		/**
		 * Tags.
		 *
		 * @return array<int,string>
		 */
		public function tags(): array {
			return array( 'payment', 'capture' );
		}

		/**
		 * Schema path.
		 *
		 * @return string
		 */
		public function input_schema_path(): string {
			$base = defined( 'REDSYS_PLUGIN_PATH' ) ? REDSYS_PLUGIN_PATH : dirname( __DIR__, 3 ) . '/';
			return $base . 'includes/a2a/schemas/skill-capture-payment.schema.json';
		}

		/**
		 * Required scope.
		 *
		 * @return string
		 */
		public function required_scope(): string {
			return Redsys_A2A_Scopes::PAYMENTS_CAPTURE;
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
				),
			);
		}

		/**
		 * Resolve the order, enforce the amount ceiling, then capture.
		 *
		 * @param object              $task    Task row.
		 * @param array<string,mixed> $input   Validated input.
		 * @param array<string,mixed> $context Caller context.
		 * @return array<string,mixed>
		 */
		public function execute( object $task, array $input, array $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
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

			if ( ! $this->within_max( $amount_cents ) ) {
				$this->log_security_event( $context, $task, 'limit_exceeded' );
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'      => 'limit_exceeded',
						'message'    => 'Capture amount exceeds the configured maximum.',
						'amount'     => $amount_cents,
						'max_amount' => Redsys_A2A_Limits::max_amount( self::SKILL_ID ),
					),
				);
			}

			$wc_order_id = (int) $order->get_id();
			$result      = $this->capture( $wc_order_id, isset( $input['amount'] ) ? $amount_cents : null );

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
						'error'   => 'capture_declined',
						'message' => 'The gateway did not confirm the capture.',
					),
				);
			}

			return array(
				'state'       => Redsys_A2A_Task_State_Machine::COMPLETED,
				'wc_order_id' => $wc_order_id,
				'artifacts'   => array(
					'capture' => array(
						'wc_order_id' => $wc_order_id,
						'amount'      => $amount_cents,
						'currency'    => (string) $order->get_currency(),
						'captured'    => true,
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
		 * Seam: perform the capture through the bridge.
		 *
		 * @param int      $order_id     WC order id.
		 * @param int|null $amount_cents Amount in cents, or null for full.
		 * @return bool|WP_Error
		 */
		protected function capture( int $order_id, ?int $amount_cents ) {
			return Redsys_A2A_Redsys_Bridge::capture( $order_id, $amount_cents );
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
