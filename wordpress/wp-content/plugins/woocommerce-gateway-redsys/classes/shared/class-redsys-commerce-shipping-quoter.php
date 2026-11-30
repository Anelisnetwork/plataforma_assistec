<?php
/**
 * Protocol-agnostic shipping quoter.
 *
 * Builds a synthetic WC shipping package from a draft order and returns the
 * available shipping rates in a normalized array shape consumed by both ACP
 * and UCP adapters.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Commerce_Shipping_Quoter' ) ) :

	/**
	 * Class Redsys_Commerce_Shipping_Quoter
	 */
	final class Redsys_Commerce_Shipping_Quoter {

		/**
		 * Compute available shipping rates for the given order.
		 *
		 * Output rate shape:
		 *   array(
		 *     'id'          => 'method_id:instance_id',
		 *     'label'       => 'Standard',
		 *     'method_id'   => 'flat_rate',
		 *     'instance_id' => 1,
		 *     'cost'        => 5.0,
		 *     'tax'         => 1.05,
		 *     'taxes'       => array(...),
		 *     'total'       => 6.05,
		 *   )
		 *
		 * @param WC_Order $order Draft order.
		 * @return array<int,array>
		 */
		public static function quote( WC_Order $order ): array {
			if ( ! Redsys_Commerce_Checkout_Mapper::order_requires_shipping( $order ) ) {
				return array();
			}

			$package = self::build_package( $order );

			if ( ! class_exists( 'WC_Shipping' ) ) {
				return array();
			}

			$shipping = new WC_Shipping();
			$shipping->calculate_shipping( array( $package ) );
			$packages = $shipping->get_packages();

			$rates = array();
			if ( ! empty( $packages ) && ! empty( $packages[0]['rates'] ) ) {
				/**
				 * Iterate over WC_Shipping_Rate instances.
				 *
				 * @var WC_Shipping_Rate $rate
				 */
				foreach ( $packages[0]['rates'] as $rate ) {
					$cost    = (float) $rate->get_cost();
					$taxes   = array_map( 'floatval', (array) $rate->get_taxes() );
					$taxsum  = array_sum( $taxes );
					$rates[] = array(
						'id'          => $rate->get_id(),
						'label'       => $rate->get_label(),
						'method_id'   => $rate->get_method_id(),
						'instance_id' => method_exists( $rate, 'get_instance_id' ) ? (int) $rate->get_instance_id() : null,
						'cost'        => $cost,
						'tax'         => $taxsum,
						'taxes'       => $taxes,
						'total'       => $cost + $taxsum,
					);
				}
			}

			return $rates;
		}

		/**
		 * Build a synthetic WC shipping package from the order's items and
		 * shipping/billing destination, suitable for WC_Shipping::calculate_shipping().
		 *
		 * @param WC_Order $order Draft order.
		 * @return array
		 */
		public static function build_package( WC_Order $order ): array {
			$contents      = array();
			$contents_cost = 0.0;

			foreach ( $order->get_items() as $item_id => $item ) {
				/**
				 * Iterate through order items.
				 *
				 * @var WC_Order_Item_Product $item
				 */
				$product   = method_exists( $item, 'get_product' ) ? $item->get_product() : null;
				$qty       = (int) $item->get_quantity();
				$line_subt = (float) $item->get_subtotal();

				$contents_cost += $line_subt;

				$contents[ $item_id ] = array(
					'data'       => $product,
					'quantity'   => $qty,
					'line_total' => $line_subt,
					'line_tax'   => (float) $item->get_subtotal_tax(),
				);
			}

			$destination = array(
				'country'   => $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country(),
				'state'     => $order->get_shipping_state() ? $order->get_shipping_state() : $order->get_billing_state(),
				'postcode'  => $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode(),
				'city'      => $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city(),
				'address'   => $order->get_shipping_address_1() ? $order->get_shipping_address_1() : $order->get_billing_address_1(),
				'address_2' => $order->get_shipping_address_2() ? $order->get_shipping_address_2() : $order->get_billing_address_2(),
			);

			return array(
				'contents'        => $contents,
				'contents_cost'   => $contents_cost,
				'applied_coupons' => array(),
				'user'            => array( 'ID' => (int) $order->get_customer_id() ),
				'destination'     => $destination,
			);
		}
	}

endif;
