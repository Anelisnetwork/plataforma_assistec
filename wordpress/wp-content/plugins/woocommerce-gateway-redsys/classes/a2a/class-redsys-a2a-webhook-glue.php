<?php
/**
 * Glue between the gateway's payment lifecycle hooks and A2A tasks.
 *
 * Listens to the public `redsys_post_*` actions and, when the affected
 * WooCommerce order belongs to an A2A task, mirrors the state change
 * onto that task (and, from Phase 7, fires the push dispatcher / SSE
 * event). Orders that are not A2A-owned are ignored with an early
 * return, so the glue is a no-op for ordinary checkout traffic.
 *
 * The inbound Redsys notification signature is validated by the
 * gateway BEFORE these hooks fire (see successful_request ->
 * verify_signature_notif), so a task can only be moved by a
 * notification the gateway already trusted. A forged notification
 * never reaches this glue.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Webhook_Glue' ) ) :

	/**
	 * Class Redsys_A2A_Webhook_Glue
	 */
	final class Redsys_A2A_Webhook_Glue {

		/**
		 * Idempotent registration flag.
		 *
		 * @var bool
		 */
		private static $registered = false;

		/**
		 * Hook into the gateway lifecycle actions.
		 *
		 * @return void
		 */
		public static function register(): void {
			if ( self::$registered ) {
				return;
			}
			self::$registered = true;

			add_action( 'redsys_post_payment_complete', array( __CLASS__, 'on_payment_complete' ), 20, 1 );
			add_action( 'redsys_post_payment_error', array( __CLASS__, 'on_payment_error' ), 20, 2 );
			add_action( 'redsys_post_refund', array( __CLASS__, 'on_refund' ), 20, 3 );
		}

		/**
		 * Resolve the A2A task that owns a WooCommerce order, or null.
		 *
		 * @param int $order_id WC order id.
		 * @return object|null
		 */
		private static function task_for_order( int $order_id ): ?object {
			if ( ! class_exists( 'Redsys_A2A_Task_Store' ) || $order_id <= 0 ) {
				return null;
			}
			return Redsys_A2A_Task_Store::find_by_wc_order_id( $order_id );
		}

		/**
		 * Move a task to a target state, recording the gateway event in
		 * its artifacts. Skips work when the task is already terminal or
		 * the transition is illegal.
		 *
		 * @param object              $task         Task row.
		 * @param string              $target_state Destination state.
		 * @param array<string,mixed> $event        Event artifact to merge.
		 * @return void
		 */
		private static function move_task( object $task, string $target_state, array $event ): void {
			if ( Redsys_A2A_Task_State_Machine::is_terminal( (string) $task->state ) ) {
				return;
			}
			if ( ! Redsys_A2A_Task_State_Machine::can_transition( (string) $task->state, $target_state ) ) {
				return;
			}

			$artifacts           = Redsys_A2A_Task_Store::artifacts_of( $task );
			$artifacts['result'] = $event;

			Redsys_A2A_Task_Store::transition( (string) $task->task_id, $target_state, array( 'artifacts' => $artifacts ) );

			/**
			 * Fires after an A2A task has been advanced by a gateway
			 * event. Phase 7 push/SSE dispatch hooks in here.
			 *
			 * @param string $task_id      A2A task uuid.
			 * @param string $target_state New state.
			 * @param array  $event        Event payload.
			 */
			do_action( 'redsys_a2a_task_advanced', (string) $task->task_id, $target_state, $event );
		}

		/**
		 * Handle a completed payment notification.
		 *
		 * @param int $order_id WC order id.
		 * @return void
		 */
		public static function on_payment_complete( $order_id ): void {
			$task = self::task_for_order( (int) $order_id );
			if ( ! $task ) {
				return;
			}
			$event = array(
				'event'       => 'payment_complete',
				'wc_order_id' => (int) $order_id,
			);
			if ( function_exists( 'wc_get_order' ) ) {
				$order = wc_get_order( (int) $order_id );
				if ( $order && method_exists( $order, 'get_transaction_id' ) ) {
					$txn = (string) $order->get_transaction_id();
					if ( '' !== $txn ) {
						$event['transaction_id'] = $txn;
					}
				}
			}
			self::move_task( $task, Redsys_A2A_Task_State_Machine::COMPLETED, $event );
		}

		/**
		 * Handle a failed/errored payment notification.
		 *
		 * @param int    $order_id WC order id.
		 * @param string $error    Error message.
		 * @return void
		 */
		public static function on_payment_error( $order_id, $error = '' ): void {
			$task = self::task_for_order( (int) $order_id );
			if ( ! $task ) {
				return;
			}
			self::move_task(
				$task,
				Redsys_A2A_Task_State_Machine::FAILED,
				array(
					'event'       => 'payment_error',
					'wc_order_id' => (int) $order_id,
					'message'     => is_scalar( $error ) ? (string) $error : '',
				)
			);
		}

		/**
		 * Handle a refund. The original payment task is already terminal
		 * (completed), so we do not transition it; instead we stamp a
		 * refund marker onto its artifacts for traceability and let the
		 * dedicated refund_payment task (Phase 6) own its own lifecycle.
		 *
		 * @param int        $order_id WC order id.
		 * @param float|null $amount   Amount refunded.
		 * @param string     $reason   Reason.
		 * @return void
		 */
		public static function on_refund( $order_id, $amount = null, $reason = '' ): void {
			$task = self::task_for_order( (int) $order_id );
			if ( ! $task ) {
				return;
			}
			$artifacts              = Redsys_A2A_Task_Store::artifacts_of( $task );
			$artifacts['refunds']   = isset( $artifacts['refunds'] ) && is_array( $artifacts['refunds'] ) ? $artifacts['refunds'] : array();
			$artifacts['refunds'][] = array(
				'amount_cents' => null === $amount ? null : (int) round( (float) $amount * 100 ),
				'reason'       => is_scalar( $reason ) ? (string) $reason : '',
				'at'           => gmdate( 'Y-m-d H:i:s' ),
			);
			Redsys_A2A_Task_Store::update_fields( (string) $task->task_id, array( 'artifacts' => $artifacts ) );

			/**
			 * Fires after a refund has been recorded against an A2A task.
			 *
			 * @param string     $task_id  A2A task uuid.
			 * @param int        $order_id WC order id.
			 * @param float|null $amount   Amount refunded.
			 */
			do_action( 'redsys_a2a_task_refunded', (string) $task->task_id, (int) $order_id, $amount );
		}
	}

endif;
