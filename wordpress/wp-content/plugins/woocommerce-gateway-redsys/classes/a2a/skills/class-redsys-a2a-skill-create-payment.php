<?php
/**
 * `create_payment` skill.
 *
 * Provisions a pending WooCommerce order through the bridge and hands
 * the client the gateway's "pay for order" URL as an `input-required`
 * artifact. The shopper completes payment (including SCA/3DS) on that
 * page exactly as a normal customer would; the standard Redsys IPN
 * settles the order and the A2A webhook glue mirrors the final state
 * onto this task.
 *
 * The skill never settles money itself and never sees card data — it
 * only creates the order and points at the existing checkout. This is
 * why it is not marked sensitive: the human-present SCA step on the
 * gateway page IS the confirmation. The merchant can still force every
 * order to start as `draft`/manual via the order status, and can cap
 * amounts via the A2A limits (Phase 6/8).
 *
 * Required scope: a2a:payments:create.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_Create_Payment' ) ) :

	/**
	 * Class Redsys_A2A_Skill_Create_Payment
	 */
	class Redsys_A2A_Skill_Create_Payment extends Redsys_A2A_Skill {

		const SKILL_ID = 'create_payment';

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
			return 'Create Payment';
		}

		/**
		 * Description for the Agent Card.
		 *
		 * @return string
		 */
		public function description(): string {
			return 'Create a payment session for a given amount and currency. Returns an input-required task carrying the redirect URL where the shopper completes the payment (including SCA/3DS) on the merchant gateway.';
		}

		/**
		 * Tags.
		 *
		 * @return array<int,string>
		 */
		public function tags(): array {
			return array( 'payment', 'psd2', 'sca' );
		}

		/**
		 * Output modes: JSON plus SSE for clients that want to follow the
		 * task to completion after the shopper finishes SCA.
		 *
		 * @return array<int,string>
		 */
		public function output_modes(): array {
			return array( 'application/json', 'text/event-stream' );
		}

		/**
		 * Schema path.
		 *
		 * @return string
		 */
		public function input_schema_path(): string {
			$base = defined( 'REDSYS_PLUGIN_PATH' ) ? REDSYS_PLUGIN_PATH : dirname( __DIR__, 3 ) . '/';
			return $base . 'includes/a2a/schemas/skill-create-payment.schema.json';
		}

		/**
		 * Required scope.
		 *
		 * @return string
		 */
		public function required_scope(): string {
			return Redsys_A2A_Scopes::PAYMENTS_CREATE;
		}

		/**
		 * Examples.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function examples(): array {
			return array(
				array(
					'amount'          => 1250,
					'currency'        => 'EUR',
					'order_reference' => 'ORDER-2026-001',
					'mode'            => 'redirect',
				),
			);
		}

		/**
		 * Provision the order and return an input-required artifact with
		 * the redirect URL.
		 *
		 * @param object              $task    Task row.
		 * @param array<string,mixed> $input   Validated input.
		 * @param array<string,mixed> $context Caller context.
		 * @return array<string,mixed>
		 */
		public function execute( object $task, array $input, array $context ): array {
			$mode = isset( $input['mode'] ) ? sanitize_key( (string) $input['mode'] ) : 'redirect';

			if ( ! $this->mode_enabled( $mode ) ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => 'mode_not_enabled',
						'message' => sprintf( 'Payment mode "%s" is not enabled for A2A.', $mode ),
						'enabled' => $this->enabled_modes(),
					),
				);
			}

			$client_id = (int) ( $context['client']->id ?? 0 );
			$order     = $this->provision_order( $input, $mode, $client_id, (string) $task->task_id );

			if ( is_wp_error( $order ) ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => $order->get_error_code(),
						'message' => $order->get_error_message(),
					),
				);
			}

			$pay_url = $this->payment_url( $order );
			if ( '' === $pay_url ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => 'payment_url_unavailable',
						'message' => 'Could not build the payment URL for the order.',
					),
				);
			}

			$wc_order_id = (int) $order->get_id();

			return array(
				'state'            => Redsys_A2A_Task_State_Machine::INPUT_REQUIRED,
				'wc_order_id'      => $wc_order_id,
				'sca_redirect_url' => $pay_url,
				'artifacts'        => array(
					'payment_session' => array(
						'redirect_url' => $pay_url,
						'wc_order_id'  => $wc_order_id,
						'mode'         => $mode,
						'amount'       => (int) ( $input['amount'] ?? 0 ),
						'currency'     => isset( $input['currency'] ) ? strtoupper( (string) $input['currency'] ) : '',
						'expires_at'   => (string) $task->expires_at,
					),
					'instructions'    => 'Redirect the shopper to redirect_url to complete the payment. The task will move to completed once the gateway confirms.',
				),
			);
		}

		/**
		 * Seam: whether a mode is enabled. Overridable in tests.
		 *
		 * @param string $mode Payment mode.
		 * @return bool
		 */
		protected function mode_enabled( string $mode ): bool {
			return Redsys_A2A_Redsys_Bridge::is_mode_enabled( $mode );
		}

		/**
		 * Seam: list of enabled modes. Overridable in tests.
		 *
		 * @return array<int,string>
		 */
		protected function enabled_modes(): array {
			return Redsys_A2A_Redsys_Bridge::enabled_modes();
		}

		/**
		 * Seam: provision the order. Overridable in tests.
		 *
		 * @param array<string,mixed> $input     Skill input.
		 * @param string              $mode      Payment mode.
		 * @param int                 $client_id Client id.
		 * @param string              $task_id   Task uuid.
		 * @return WC_Order|WP_Error
		 */
		protected function provision_order( array $input, string $mode, int $client_id, string $task_id ) {
			return Redsys_A2A_Redsys_Bridge::provision_order( $input, $mode, $client_id, $task_id );
		}

		/**
		 * Seam: build the payment URL. Overridable in tests.
		 *
		 * @param object $order Provisioned order.
		 * @return string
		 */
		protected function payment_url( $order ): string {
			return Redsys_A2A_Redsys_Bridge::payment_url( $order );
		}
	}

endif;
