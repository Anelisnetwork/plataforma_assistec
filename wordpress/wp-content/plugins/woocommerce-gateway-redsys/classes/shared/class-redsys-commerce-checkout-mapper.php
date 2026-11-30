<?php
/**
 * Protocol-agnostic mapper from a normalized payload onto a WC_Order.
 *
 * Used by both ACP and UCP adapters. Each protocol normalizes its own request
 * schema into the internal array shape expected by these helpers and then asks
 * the mapper to apply the changes to a WooCommerce order.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Commerce_Checkout_Mapper' ) ) :

	/**
	 * Class Redsys_Commerce_Checkout_Mapper
	 *
	 * Internal normalized array structure (all keys optional):
	 *   array(
	 *     'items'    => array(
	 *       array( 'product_id' => int, 'variant_id' => int, 'quantity' => int ),
	 *       ...
	 *     ),
	 *     'billing'  => array(
	 *       'first_name','last_name','company','address_1','address_2',
	 *       'city','state','postcode','country','email','phone',
	 *     ),
	 *     'shipping' => array( same address fields without email/phone ),
	 *   )
	 */
	final class Redsys_Commerce_Checkout_Mapper {

		/**
		 * Create a draft order, optionally pre-populated with line items and
		 * billing/shipping addresses. The order is saved before returning.
		 *
		 * @param array $normalized Normalized payload.
		 * @return WC_Order
		 */
		public static function create_draft_order( array $normalized ): WC_Order {
			$order = wc_create_order( array( 'status' => 'pending' ) );

			if ( ! empty( $normalized['items'] ) && is_array( $normalized['items'] ) ) {
				self::apply_line_items( $order, $normalized['items'] );
			}

			if ( ! empty( $normalized['billing'] ) && is_array( $normalized['billing'] ) ) {
				self::apply_billing( $order, $normalized['billing'] );

				if ( empty( $order->get_customer_id() ) && ! empty( $normalized['billing']['email'] ) ) {
					$user = get_user_by( 'email', sanitize_email( (string) $normalized['billing']['email'] ) );
					if ( $user && isset( $user->ID ) ) {
						$order->set_customer_id( (int) $user->ID );
					}
				}
			}

			if ( ! empty( $normalized['shipping'] ) && is_array( $normalized['shipping'] ) ) {
				self::apply_shipping( $order, $normalized['shipping'] );
			} elseif ( ! empty( $normalized['billing'] ) && is_array( $normalized['billing'] ) ) {
				// When the agent only sends billing, mirror it into shipping
				// so shipping zones / quotes evaluate against a real address.
				self::apply_shipping( $order, $normalized['billing'] );
			}

			$order->save();
			return $order;
		}

		/**
		 * Apply normalized billing fields onto an order.
		 *
		 * @param WC_Order $order   Target order.
		 * @param array    $billing Normalized billing fields.
		 * @return void
		 */
		public static function apply_billing( WC_Order $order, array $billing ): void {
			$setters = array(
				'first_name' => 'set_billing_first_name',
				'last_name'  => 'set_billing_last_name',
				'company'    => 'set_billing_company',
				'address_1'  => 'set_billing_address_1',
				'address_2'  => 'set_billing_address_2',
				'city'       => 'set_billing_city',
				'state'      => 'set_billing_state',
				'postcode'   => 'set_billing_postcode',
				'country'    => 'set_billing_country',
				'email'      => 'set_billing_email',
				'phone'      => 'set_billing_phone',
			);
			foreach ( $setters as $key => $method ) {
				if ( isset( $billing[ $key ] ) && method_exists( $order, $method ) ) {
					$order->{$method}( (string) $billing[ $key ] );
				}
			}
		}

		/**
		 * Apply normalized shipping fields onto an order.
		 *
		 * @param WC_Order $order    Target order.
		 * @param array    $shipping Normalized shipping fields.
		 * @return void
		 */
		public static function apply_shipping( WC_Order $order, array $shipping ): void {
			$setters = array(
				'first_name' => 'set_shipping_first_name',
				'last_name'  => 'set_shipping_last_name',
				'company'    => 'set_shipping_company',
				'address_1'  => 'set_shipping_address_1',
				'address_2'  => 'set_shipping_address_2',
				'city'       => 'set_shipping_city',
				'state'      => 'set_shipping_state',
				'postcode'   => 'set_shipping_postcode',
				'country'    => 'set_shipping_country',
			);
			foreach ( $setters as $key => $method ) {
				if ( isset( $shipping[ $key ] ) && method_exists( $order, $method ) ) {
					$order->{$method}( (string) $shipping[ $key ] );
				}
			}
		}

		/**
		 * Replace the order's line items with the supplied array.
		 *
		 * Each entry must contain at least `product_id` and `quantity`.
		 *
		 * @param WC_Order $order Target order.
		 * @param array    $items List of line items.
		 * @return void
		 */
		public static function apply_line_items( WC_Order $order, array $items ): void {
			foreach ( $items as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
				if ( ! $product_id && isset( $item['id'] ) ) {
					$product_id = absint( $item['id'] );
				}
				$variant_id = isset( $item['variant_id'] ) ? absint( $item['variant_id'] ) : 0;
				$qty        = max( 1, isset( $item['quantity'] ) ? absint( $item['quantity'] ) : 1 );

				$lookup_id = $variant_id > 0 ? $variant_id : $product_id;
				if ( $lookup_id <= 0 ) {
					continue;
				}

				$product = wc_get_product( $lookup_id );
				if ( ! $product ) {
					continue;
				}
				$order->add_product( $product, $qty );
			}
		}

		/**
		 * Apply a shipping rate identifier (`method_id:instance_id`) to an
		 * existing order, replacing any previously selected shipping line.
		 *
		 * @param WC_Order $order   Target order.
		 * @param string   $rate_id Rate identifier as returned by
		 *                          WC_Shipping_Rate::get_id().
		 * @return void
		 */
		public static function apply_shipping_rate( WC_Order $order, string $rate_id ): void {
			if ( '' === $rate_id ) {
				return;
			}

			foreach ( $order->get_items( 'shipping' ) as $item_id => $ship_item ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
				$order->remove_item( $item_id );
			}

			$quotes = Redsys_Commerce_Shipping_Quoter::quote( $order );
			$match  = null;
			foreach ( $quotes as $quote ) {
				if ( isset( $quote['id'] ) && (string) $quote['id'] === $rate_id ) {
					$match = $quote;
					break;
				}
			}
			if ( null === $match ) {
				return;
			}

			$line = new WC_Order_Item_Shipping();
			$line->set_method_title( (string) $match['label'] );
			$line->set_method_id( (string) $match['method_id'] );
			if ( isset( $match['instance_id'] ) && null !== $match['instance_id'] && method_exists( $line, 'set_instance_id' ) ) {
				$line->set_instance_id( (int) $match['instance_id'] );
			}
			$line->set_total( (float) $match['cost'] );
			$line->set_taxes( array( 'total' => isset( $match['taxes'] ) && is_array( $match['taxes'] ) ? $match['taxes'] : array() ) );

			$order->add_item( $line );
		}

		/**
		 * Determine whether an order requires shipping (any item that needs it).
		 *
		 * @param WC_Order $order Order to evaluate.
		 * @return bool
		 */
		public static function order_requires_shipping( WC_Order $order ): bool {
			foreach ( $order->get_items() as $item ) {
				$product = method_exists( $item, 'get_product' ) ? $item->get_product() : null;
				if ( $product && method_exists( $product, 'needs_shipping' ) && $product->needs_shipping() ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Resolve the currently selected shipping rate id from an order, or
		 * null when no shipping line has been attached yet.
		 *
		 * @param WC_Order $order Order to inspect.
		 * @return string|null
		 */
		public static function selected_shipping_rate_id( WC_Order $order ): ?string {
			$methods = $order->get_items( 'shipping' );
			if ( empty( $methods ) ) {
				return null;
			}
			$first       = reset( $methods );
			$method_id   = method_exists( $first, 'get_method_id' ) ? (string) $first->get_method_id() : '';
			$instance_id = method_exists( $first, 'get_instance_id' ) ? $first->get_instance_id() : null;
			if ( '' === $method_id ) {
				return null;
			}
			if ( null === $instance_id ) {
				return $method_id;
			}
			return $method_id . ':' . (string) $instance_id;
		}
	}

endif;
