<?php
/**
 * `query_payment_status` skill.
 *
 * Read-only lookup. Accepts either an A2A task UUID (a previously
 * created payment session) or a WooCommerce order id. Returns a
 * normalised payment status, the amount, the currency and the linked
 * WC order id. Does NOT expose any PII beyond what already lives on
 * the WC order record.
 *
 * Required scope: a2a:payments:read.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_Query_Payment_Status' ) ) :

	/**
	 * Class Redsys_A2A_Skill_Query_Payment_Status
	 *
	 * Not declared `final`: order resolution is a `protected` seam so
	 * tests can subclass and inject fixtures, and so a site can extend
	 * the lookup (e.g. multi-store) without forking the file.
	 */
	class Redsys_A2A_Skill_Query_Payment_Status extends Redsys_A2A_Skill {

		const SKILL_ID = 'query_payment_status';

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
			return 'Query Payment Status';
		}

		/**
		 * Description for the Agent Card.
		 *
		 * @return string
		 */
		public function description(): string {
			return 'Look up the current state of a payment by A2A task id or WooCommerce order id. Returns a normalised status (pending|authorized|captured|refunded|failed|canceled), amount and currency.';
		}

		/**
		 * Tags for clients to filter the Agent Card.
		 *
		 * @return array<int,string>
		 */
		public function tags(): array {
			return array( 'payment', 'read' );
		}

		/**
		 * Path of the JSON schema describing the input shape.
		 *
		 * @return string
		 */
		public function input_schema_path(): string {
			$base = defined( 'REDSYS_PLUGIN_PATH' ) ? REDSYS_PLUGIN_PATH : dirname( __DIR__, 3 ) . '/';
			return $base . 'includes/a2a/schemas/skill-query-payment-status.schema.json';
		}

		/**
		 * Required scope.
		 *
		 * @return string
		 */
		public function required_scope(): string {
			return Redsys_A2A_Scopes::PAYMENTS_READ;
		}

		/**
		 * Example invocations.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function examples(): array {
			return array(
				array( 'wc_order_id' => 1234 ),
				array( 'payment_id' => 'b9b3f9a4-6e8c-4f9a-8b6e-2d0c2c3a8b27' ),
			);
		}

		/**
		 * Resolve the order, normalise the status, build the artifact
		 * and return it. The skill is non-mutating; even on a "not
		 * found" branch we leave WooCommerce untouched.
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

			$wc_status = (string) $order->get_status();
			$artifact  = array(
				'wc_order_id' => (int) $order->get_id(),
				'status'      => $this->normalise_status( $wc_status, $order ),
				'wc_status'   => $wc_status,
				'amount'      => $this->order_total_in_cents( $order ),
				'currency'    => (string) $order->get_currency(),
				'history'     => $this->build_history( $order ),
			);

			return array(
				'state'     => Redsys_A2A_Task_State_Machine::COMPLETED,
				'artifacts' => $artifact,
			);
		}

		/**
		 * Resolve the WC_Order referenced by the input. Returns null
		 * when nothing matches.
		 *
		 * @param array<string,mixed> $input Validated input.
		 * @return WC_Order|null
		 */
		protected function resolve_order( array $input ) {
			if ( isset( $input['wc_order_id'] ) && function_exists( 'wc_get_order' ) ) {
				$order = wc_get_order( (int) $input['wc_order_id'] );
				if ( $order instanceof WC_Order ) {
					return $order;
				}
			}
			if ( isset( $input['payment_id'] ) && class_exists( 'Redsys_A2A_Task_Store' ) ) {
				$linked = Redsys_A2A_Task_Store::find_by_uuid( (string) $input['payment_id'] );
				if ( $linked && ! empty( $linked->wc_order_id ) && function_exists( 'wc_get_order' ) ) {
					$order = wc_get_order( (int) $linked->wc_order_id );
					if ( $order instanceof WC_Order ) {
						return $order;
					}
				}
			}
			return null;
		}

		/**
		 * Map the WooCommerce order status to the canonical A2A label.
		 *
		 * @param string   $wc_status WC status (without `wc-` prefix).
		 * @param WC_Order $order     Order object.
		 * @return string
		 */
		private function normalise_status( string $wc_status, $order ): string {
			$refunded_total = method_exists( $order, 'get_total_refunded' ) ? (float) $order->get_total_refunded() : 0.0;
			$total          = (float) $order->get_total();
			if ( $refunded_total > 0 && $refunded_total >= $total ) {
				return 'refunded';
			}
			switch ( $wc_status ) {
				case 'pending':
				case 'on-hold':
					return 'pending';
				case 'processing':
				case 'authorized':
					return 'authorized';
				case 'completed':
				case 'captured':
					return 'captured';
				case 'refunded':
					return 'refunded';
				case 'failed':
					return 'failed';
				case 'cancelled':
				case 'canceled':
					return 'canceled';
				default:
					return 'pending';
			}
		}

		/**
		 * Order total expressed in cents. Skills always return amounts
		 * in cents so a client never has to think about decimals.
		 *
		 * @param WC_Order $order Order object.
		 * @return int
		 */
		private function order_total_in_cents( $order ): int {
			$total = (float) $order->get_total();
			return (int) round( $total * 100 );
		}

		/**
		 * Build a light-weight history block from the order notes the
		 * gateway already stamps on payment events. We deliberately
		 * exclude private notes and any free-form merchant comments so
		 * we never accidentally leak PII a customer service rep wrote.
		 *
		 * @param WC_Order $order Order.
		 * @return array<int,array<string,mixed>>
		 */
		private function build_history( $order ): array {
			if ( ! method_exists( $order, 'get_customer_order_notes' ) ) {
				return array();
			}
			$notes = (array) $order->get_customer_order_notes();
			$out   = array();
			foreach ( $notes as $note ) {
				$out[] = array(
					'date'    => isset( $note->comment_date_gmt ) ? (string) $note->comment_date_gmt : '',
					'message' => isset( $note->comment_content ) ? (string) $note->comment_content : '',
				);
			}
			return $out;
		}
	}

endif;
