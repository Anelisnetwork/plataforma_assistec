<?php
/**
 * Profile-gated serializers for the redsys-manager/v1 API.
 *
 * One canonical wire shape per entity, with the financial block of an
 * order included ONLY when the requesting profile holds the
 * view_order_financial app capability (permissions matrix, spec section 4).
 * The picking shape never includes financial data at all.
 *
 * Approach mirrors the UCP capability serializers but the shape is the
 * app's own (no minor units, no UCP state machine) — recorded as a reuse
 * decision in the Sprint 1 audit.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_Serializer' ) ) :

	/**
	 * Class Redsys_Manager_Serializer
	 */
	final class Redsys_Manager_Serializer {

		/**
		 * Format a WC_DateTime pair: ISO 8601 UTC string + unix timestamp.
		 *
		 * @param WC_DateTime|null $date Date or null.
		 *
		 * @return array { iso: string, ts: int } Empty string / 0 when null.
		 */
		public static function date_pair( $date ) {
			if ( ! is_object( $date ) || ! method_exists( $date, 'getTimestamp' ) ) {
				return array(
					'iso' => '',
					'ts'  => 0,
				);
			}

			$ts = (int) $date->getTimestamp();

			return array(
				'iso' => gmdate( 'Y-m-d\TH:i:s\Z', $ts ),
				'ts'  => $ts,
			);
		}

		/**
		 * Address sub-array of an order.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $type  'shipping' or 'billing'.
		 *
		 * @return array
		 */
		public static function order_address( $order, $type ) {
			$getter  = 'billing' === $type ? 'get_billing_' : 'get_shipping_';
			$address = array(
				'first_name' => (string) call_user_func( array( $order, $getter . 'first_name' ) ),
				'last_name'  => (string) call_user_func( array( $order, $getter . 'last_name' ) ),
				'company'    => (string) call_user_func( array( $order, $getter . 'company' ) ),
				'address_1'  => (string) call_user_func( array( $order, $getter . 'address_1' ) ),
				'address_2'  => (string) call_user_func( array( $order, $getter . 'address_2' ) ),
				'city'       => (string) call_user_func( array( $order, $getter . 'city' ) ),
				'state'      => (string) call_user_func( array( $order, $getter . 'state' ) ),
				'postcode'   => (string) call_user_func( array( $order, $getter . 'postcode' ) ),
				'country'    => (string) call_user_func( array( $order, $getter . 'country' ) ),
				'phone'      => (string) call_user_func( array( $order, $getter . 'phone' ) ),
			);

			if ( 'billing' === $type ) {
				$address['email'] = (string) $order->get_billing_email();
			}

			return $address;
		}

		/**
		 * Line items of an order, without any financial field.
		 *
		 * @param WC_Order $order Order.
		 *
		 * @return array[]
		 */
		public static function line_items_basic( $order ) {
			$items = array();

			foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
				$product = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : null;

				$items[] = array(
					'id'           => (int) $item_id,
					'product_id'   => (int) $item->get_product_id(),
					'variation_id' => (int) $item->get_variation_id(),
					'name'         => (string) $item->get_name(),
					'sku'          => ( is_object( $product ) && is_callable( array( $product, 'get_sku' ) ) ) ? (string) $product->get_sku() : '',
					'quantity'     => (int) $item->get_quantity(),
				);
			}

			return $items;
		}

		/**
		 * Picking shape of an order (F3): NO financial data of any kind.
		 *
		 * @param WC_Order $order Order.
		 *
		 * @return array
		 */
		public static function order_picking( $order ) {
			$created  = self::date_pair( $order->get_date_created() );
			$modified = self::date_pair( $order->get_date_modified() );

			$data = array(
				'id'               => (int) $order->get_id(),
				'number'           => (string) $order->get_order_number(),
				'status'           => (string) $order->get_status(),
				// "Listo para cobrar" (Slice G): el almacén terminó de
				// preparar este preautorizado; señal para Facturación.
				'ready'            => ( 'yes' === (string) $order->get_meta( '_redsys_manager_ready' ) ),
				'created'          => $created['iso'],
				'created_ts'       => $created['ts'],
				'modified'         => $modified['iso'],
				'modified_ts'      => $modified['ts'],
				'customer_note'    => (string) $order->get_customer_note(),
				'shipping_address' => self::order_address( $order, 'shipping' ),
				'line_items'       => self::line_items_basic( $order ),
			);

			/**
			 * Filter the picking serialization of an order.
			 *
			 * @since 31.1.0
			 *
			 * @param array    $data  Serialized order (picking shape).
			 * @param WC_Order $order Order.
			 */
			return (array) apply_filters( 'redsys_manager_serialize_order_picking', $data, $order );
		}

		/**
		 * Full order shape, with the financial block gated by profile.
		 *
		 * @param WC_Order $order        Order.
		 * @param string   $profile      Requesting profile key.
		 * @param bool     $with_notes   Include the order notes array (detail view).
		 *
		 * @return array
		 */
		public static function order( $order, $profile, $with_notes = false ) {
			$data                    = self::order_picking( $order );
			$data['billing_address'] = self::order_address( $order, 'billing' );

			if ( Redsys_Manager::profile_can( $profile, 'view_order_financial' ) ) {
				// Importe por línea (S9/S14: "importe mono alineado derecha").
				// Solo con financiero: el shape picking nunca lo lleva.
				$items_by_id = array();
				foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
					$items_by_id[ (int) $item_id ] = $item;
				}
				foreach ( $data['line_items'] as $index => $line ) {
					if ( isset( $line['id'], $items_by_id[ (int) $line['id'] ] ) ) {
						$data['line_items'][ $index ]['total'] = (string) $items_by_id[ (int) $line['id'] ]->get_total();
						// Units already refunded (S15 "Por productos": the
						// stepper max is quantity - quantity_refunded).
						// get_qty_refunded_for_item() is negative.
						$data['line_items'][ $index ]['quantity_refunded'] = abs( (int) $order->get_qty_refunded_for_item( (int) $line['id'] ) );
					}
				}

				// Shipping lines (S15: shipping is refundable as a whole
				// line). Only in the financial shape, like line totals.
				$shipping_lines = array();
				foreach ( $order->get_items( 'shipping' ) as $item_id => $item ) {
					$shipping_lines[] = array(
						'id'             => (int) $item_id,
						'name'           => (string) $item->get_name(),
						'total'          => (string) $item->get_total(),
						'total_tax'      => (string) $item->get_total_tax(),
						'refunded_total' => (string) $order->get_total_refunded_for_item( (int) $item_id, 'shipping' ),
					);
				}

				$refunds = array();
				foreach ( $order->get_refunds() as $refund ) {
					$refund_date = self::date_pair( $refund->get_date_created() );
					$refunds[]   = array(
						'id'     => (int) $refund->get_id(),
						'amount' => (string) $refund->get_amount(),
						'reason' => (string) $refund->get_reason(),
						'date'   => $refund_date['iso'],
					);
				}

				$paid = self::date_pair( $order->get_date_paid() );

				// Amount authorized by a Redsys preauthorization (F13):
				// snapshot meta when available, else the current total of a
				// still-preauthorized order (legacy fallback, no edits yet).
				$authorized = (string) $order->get_meta( '_redsys_manager_authorized_total' );
				if ( '' === $authorized && 'redsys-pre' === $order->get_status() ) {
					$authorized = (string) $order->get_total();
				}

				$data['financial'] = array(
					'currency'             => (string) $order->get_currency(),
					'total'                => (string) $order->get_total(),
					'subtotal'             => (string) $order->get_subtotal(),
					'shipping_total'       => (string) $order->get_shipping_total(),
					'discount_total'       => (string) $order->get_discount_total(),
					'total_tax'            => (string) $order->get_total_tax(),
					'total_refunded'       => (string) $order->get_total_refunded(),
					'remaining_refund'     => (string) $order->get_remaining_refund_amount(),
					'payment_method'       => (string) $order->get_payment_method(),
					'payment_method_title' => (string) $order->get_payment_method_title(),
					'date_paid'            => $paid['iso'],
					'refunds'              => $refunds,
					'shipping_lines'       => $shipping_lines,
				);

				if ( '' !== $authorized ) {
					$data['financial']['authorized_total'] = $authorized;
				}

				// Redsys authorisation code ({ref} in S9/S14/S28; decision
				// 2026-06-11). Present only when the gateway recorded one.
				$authorization_code = (string) $order->get_meta( '_authorisation_code_redsys' );
				if ( '' !== $authorization_code ) {
					$data['financial']['authorization_code'] = $authorization_code;
				}
			}

			if ( $with_notes ) {
				$data['notes'] = self::order_notes( $order->get_id() );
			}

			/**
			 * Filter the full serialization of an order.
			 *
			 * @since 31.1.0
			 *
			 * @param array    $data    Serialized order.
			 * @param WC_Order $order   Order.
			 * @param string   $profile Requesting profile key.
			 */
			return (array) apply_filters( 'redsys_manager_serialize_order', $data, $order, $profile );
		}

		/**
		 * Notes of an order, with their origin (system vs employee).
		 *
		 * @param int $order_id Order ID.
		 *
		 * @return array[]
		 */
		public static function order_notes( $order_id ) {
			if ( ! function_exists( 'wc_get_order_notes' ) ) {
				return array();
			}

			$notes = array();

			foreach ( wc_get_order_notes( array( 'order_id' => (int) $order_id ) ) as $note ) {
				$date    = self::date_pair( $note->date_created );
				$notes[] = array(
					'id'               => (int) $note->id,
					'author'           => (string) $note->added_by,
					'origin'           => ( 'system' === $note->added_by ) ? 'system' : 'employee',
					'content'          => (string) $note->content,
					'is_customer_note' => (bool) $note->customer_note,
					'date'             => $date['iso'],
					'date_ts'          => $date['ts'],
				);
			}

			/**
			 * Filter the serialized notes of an order.
			 *
			 * @since 31.1.0
			 *
			 * @param array $notes    Serialized notes.
			 * @param int   $order_id Order ID.
			 */
			return (array) apply_filters( 'redsys_manager_serialize_order_notes', $notes, (int) $order_id );
		}

		/**
		 * Customer shape (only reachable by atencion/administrador).
		 *
		 * @param WC_Customer $customer       Customer.
		 * @param bool        $with_summary   Include orders_count/total_spent (detail view).
		 *
		 * @return array
		 */
		public static function customer( $customer, $with_summary = false ) {
			$modified = self::date_pair( $customer->get_date_modified() );
			$created  = self::date_pair( $customer->get_date_created() );

			$data = array(
				'id'           => (int) $customer->get_id(),
				'created'      => $created['iso'],
				'created_ts'   => $created['ts'],
				'first_name'   => (string) $customer->get_first_name(),
				'last_name'    => (string) $customer->get_last_name(),
				'email'        => (string) $customer->get_email(),
				'phone'        => (string) $customer->get_billing_phone(),
				'modified'     => $modified['iso'],
				'modified_ts'  => $modified['ts'],
				'billing'      => $customer->get_billing(),
				'shipping'     => $customer->get_shipping(),
				// Siempre presente desde el Sprint 5: la fila de resultados
				// de S11 muestra "{email} · {n} pedidos".
				'orders_count' => (int) $customer->get_order_count(),
			);

			if ( $with_summary ) {
				$data['total_spent'] = (string) $customer->get_total_spent();
			}

			/**
			 * Filter the serialization of a customer.
			 *
			 * @since 31.1.0
			 *
			 * @param array       $data     Serialized customer.
			 * @param WC_Customer $customer Customer.
			 */
			return (array) apply_filters( 'redsys_manager_serialize_customer', $data, $customer );
		}

		/**
		 * Product shape (admin: editable name/price/stock, rest read-only, S19).
		 *
		 * @param WC_Product $product Product.
		 *
		 * @return array
		 */
		public static function product( $product ) {
			$modified = self::date_pair( $product->get_date_modified() );

			$data = array(
				'id'             => (int) $product->get_id(),
				'name'           => (string) $product->get_name(),
				'sku'            => (string) $product->get_sku(),
				'type'           => (string) $product->get_type(),
				'status'         => (string) $product->get_status(),
				'price'          => (string) $product->get_price(),
				'regular_price'  => (string) $product->get_regular_price(),
				'sale_price'     => (string) $product->get_sale_price(),
				'manage_stock'   => (bool) $product->get_manage_stock(),
				'stock_status'   => (string) $product->get_stock_status(),
				'stock_quantity' => is_null( $product->get_stock_quantity() ) ? null : (int) $product->get_stock_quantity(),
				'modified'       => $modified['iso'],
				'modified_ts'    => $modified['ts'],
			);

			/**
			 * Filter the serialization of a product.
			 *
			 * @since 31.1.0
			 *
			 * @param array      $data    Serialized product.
			 * @param WC_Product $product Product.
			 */
			return (array) apply_filters( 'redsys_manager_serialize_product', $data, $product );
		}
	}

endif;
