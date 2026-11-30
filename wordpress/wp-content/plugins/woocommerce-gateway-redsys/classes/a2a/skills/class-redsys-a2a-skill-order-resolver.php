<?php
/**
 * Shared order resolution for A2A skills that act on an existing
 * payment.
 *
 * `capture_payment`, `refund_payment` and the read skills all accept the
 * same two identifiers — an A2A task UUID (`payment_id`) or a
 * WooCommerce order id (`wc_order_id`) — and need to turn one of them
 * into a `WC_Order`. Centralising that here keeps the lookup identical
 * across skills and gives tests a single seam to stub.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_Order_Resolver' ) ) :

	/**
	 * Class Redsys_A2A_Skill_Order_Resolver
	 */
	final class Redsys_A2A_Skill_Order_Resolver {

		/**
		 * Resolve the WC_Order referenced by a skill input, or null when
		 * nothing matches. A direct `wc_order_id` wins over `payment_id`.
		 *
		 * @param array<string,mixed> $input Validated skill input.
		 * @return WC_Order|null
		 */
		public static function resolve( array $input ) {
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
	}

endif;
