<?php
/**
 * UCP state machine.
 *
 * Derives the UCP session status from a WooCommerce order. Implements the
 * states defined in the UCP spec:
 *
 *   incomplete -> requires_escalation -> ready_for_complete -> completed
 *                                                          -> failed / canceled
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_State_Machine' ) ) :

	/**
	 * Class Redsys_UCP_State_Machine
	 */
	final class Redsys_UCP_State_Machine {

		/**
		 * All valid statuses, ordered roughly chronologically.
		 *
		 * @return array<int,string>
		 */
		public static function statuses(): array {
			return array(
				'incomplete',
				'requires_escalation',
				'ready_for_complete',
				'completed',
				'canceled',
				'failed',
			);
		}

		/**
		 * Derive the UCP status from an order.
		 *
		 * @param WC_Order $order WooCommerce order.
		 * @return string
		 */
		public static function derive_status( WC_Order $order ): string {
			$wc_status = $order->get_status();

			if ( method_exists( $order, 'is_paid' ) && $order->is_paid() ) {
				return 'completed';
			}
			if ( in_array( $wc_status, array( 'completed', 'processing' ), true ) ) {
				return 'completed';
			}
			if ( 'cancelled' === $wc_status ) {
				return 'canceled';
			}
			if ( 'failed' === $wc_status ) {
				return 'failed';
			}

			$has_items = count( $order->get_items() ) > 0;
			$country   = (string) $order->get_billing_country();
			if ( '' === $country ) {
				$country = (string) $order->get_shipping_country();
			}
			$has_address = '' !== $country;

			$needs_shipping      = self::order_requires_shipping( $order );
			$has_shipping_method = ! empty( $order->get_items( 'shipping' ) );

			if ( ! $has_items || ! $has_address || ( $needs_shipping && ! $has_shipping_method ) ) {
				return 'incomplete';
			}

			$awaiting = (string) $order->get_meta( '_ucp_awaiting_external_payment', true );
			if ( '' !== $awaiting && '0' !== $awaiting ) {
				return 'requires_escalation';
			}

			return 'ready_for_complete';
		}

		/**
		 * Whether the order has at least one item that requires shipping.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		private static function order_requires_shipping( WC_Order $order ): bool {
			foreach ( $order->get_items() as $item ) {
				$product = method_exists( $item, 'get_product' ) ? $item->get_product() : null;
				if ( $product && method_exists( $product, 'needs_shipping' ) && $product->needs_shipping() ) {
					return true;
				}
			}
			return false;
		}
	}

endif;
