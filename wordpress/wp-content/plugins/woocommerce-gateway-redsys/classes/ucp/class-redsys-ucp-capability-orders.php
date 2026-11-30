<?php
/**
 * UCP Capability: Orders.
 *
 * Two REST surfaces, identical handlers:
 *
 * Canonical UCP paths (`redsys-ucp/v1`):
 *   GET    /orders
 *   GET    /orders/{id}
 *   POST   /orders/{id}/cancel
 *   POST   /orders/{id}/refund      (gated by ALLOW_REFUNDS_OPTION)
 *
 * Legacy plugin paths (`redsys-ucp/orders/v1`, kept for back-compat).
 *
 * Refunds via API are gated behind the `redsys_ucp_allow_refunds_via_api`
 * option (default OFF) per the explicit decision recorded in the UCP plan.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Capability_Orders' ) ) :

	/**
	 * Class Redsys_UCP_Capability_Orders
	 */
	final class Redsys_UCP_Capability_Orders {

		const NAMESPACE           = 'redsys-ucp/orders/v1';
		const CANONICAL_NAMESPACE = 'redsys-ucp/v1';

		/**
		 * Register REST routes (canonical + legacy).
		 *
		 * @return void
		 */
		public function register_routes(): void {
			$read_scope  = Redsys_UCP_OAuth_Server::require_scope( 'commerce:orders:read' );
			$write_scope = Redsys_UCP_OAuth_Server::require_scope( 'commerce:orders:write' );

			// Canonical UCP routes.
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/orders',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_orders' ),
					'permission_callback' => $read_scope,
				)
			);
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/orders/(?P<id>\\d+)',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_order' ),
					'permission_callback' => $read_scope,
				)
			);
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/orders/(?P<id>\\d+)/cancel',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'cancel_order' ),
					'permission_callback' => $write_scope,
				)
			);
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/orders/(?P<id>\\d+)/refund',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'refund_order' ),
					'permission_callback' => $write_scope,
				)
			);

			// Legacy routes (back-compat).
			register_rest_route(
				self::NAMESPACE,
				'/orders',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_orders' ),
					'permission_callback' => $read_scope,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/orders/(?P<id>\\d+)',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_order' ),
					'permission_callback' => $read_scope,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/orders/(?P<id>\\d+)/cancel',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'cancel_order' ),
					'permission_callback' => $write_scope,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/orders/(?P<id>\\d+)/refund',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'refund_order' ),
					'permission_callback' => $write_scope,
				)
			);
		}

		/**
		 * GET /orders.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function list_orders( WP_REST_Request $request ) {
			if ( ! self::capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Orders capability is disabled.', array( 'status' => 503 ) );
			}
			$user_id = (int) $request->get_param( '_oauth_user_id' );
			if ( $user_id <= 0 ) {
				return new WP_Error( 'forbidden', 'Token has no user_id.', array( 'status' => 403 ) );
			}

			$page     = max( 1, (int) $request->get_param( 'page' ) );
			$per_page = (int) $request->get_param( 'per_page' );
			$per_page = max( 1, min( 100, $per_page > 0 ? $per_page : 20 ) );
			$status   = sanitize_text_field( (string) $request->get_param( 'status' ) );
			$since    = sanitize_text_field( (string) $request->get_param( 'since' ) );

			$args = array(
				'customer_id' => $user_id,
				'limit'       => $per_page,
				'page'        => $page,
				'paginate'    => true,
			);
			if ( '' !== $status ) {
				$args['status'] = $status;
			}
			if ( '' !== $since ) {
				$args['date_created'] = '>=' . $since;
			}
			$result = function_exists( 'wc_get_orders' ) ? wc_get_orders( $args ) : null;
			$orders = is_object( $result ) && isset( $result->orders ) ? $result->orders : array();
			$total  = is_object( $result ) && isset( $result->total ) ? (int) $result->total : count( $orders );

			$out = array();
			foreach ( $orders as $order ) {
				$out[] = self::format_order( $order );
			}
			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap(
					array(
						'orders'   => $out,
						'page'     => $page,
						'per_page' => $per_page,
						'total'    => $total,
					),
					'list_orders',
					$request
				),
				200
			);
		}

		/**
		 * GET /orders/{id}.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_order( WP_REST_Request $request ) {
			if ( ! self::capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Orders capability is disabled.', array( 'status' => 503 ) );
			}
			$id    = (int) $request['id'];
			$order = function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
			if ( ! $order ) {
				return new WP_Error( 'not_found', 'Order not found.', array( 'status' => 404 ) );
			}
			$user_id = (int) $request->get_param( '_oauth_user_id' );
			if ( $user_id > 0 && (int) $order->get_customer_id() !== $user_id ) {
				return new WP_Error( 'forbidden', 'Order belongs to a different user.', array( 'status' => 403 ) );
			}
			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( self::format_order( $order ), 'get_order', $request ),
				200
			);
		}

		/**
		 * POST /orders/{id}/cancel.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function cancel_order( WP_REST_Request $request ) {
			if ( ! self::capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Orders capability is disabled.', array( 'status' => 503 ) );
			}
			$id    = (int) $request['id'];
			$order = function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
			if ( ! $order ) {
				return new WP_Error( 'not_found', 'Order not found.', array( 'status' => 404 ) );
			}
			$user_id = (int) $request->get_param( '_oauth_user_id' );
			if ( $user_id > 0 && (int) $order->get_customer_id() !== $user_id ) {
				return new WP_Error( 'forbidden', 'Order belongs to a different user.', array( 'status' => 403 ) );
			}
			if ( ! in_array( $order->get_status(), array( 'pending', 'processing', 'on-hold' ), true ) ) {
				return new WP_Error( 'invalid_state', 'Order cannot be canceled in its current state.', array( 'status' => 409 ) );
			}
			$order->update_status( 'cancelled', 'Cancelled via UCP Orders API.' );
			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( self::format_order( $order ), 'cancel_order', $request ),
				200
			);
		}

		/**
		 * POST /orders/{id}/refund (gated behind merchant toggle).
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function refund_order( WP_REST_Request $request ) {
			if ( ! self::capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Orders capability is disabled.', array( 'status' => 503 ) );
			}
			if ( ! Redsys_UCP_Installer::are_refunds_via_api_allowed() ) {
				return new WP_Error( 'refunds_via_api_disabled', 'Refunds via API are disabled by the merchant.', array( 'status' => 403 ) );
			}

			$id    = (int) $request['id'];
			$order = function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
			if ( ! $order ) {
				return new WP_Error( 'not_found', 'Order not found.', array( 'status' => 404 ) );
			}
			$user_id = (int) $request->get_param( '_oauth_user_id' );
			if ( $user_id > 0 && (int) $order->get_customer_id() !== $user_id ) {
				return new WP_Error( 'forbidden', 'Order belongs to a different user.', array( 'status' => 403 ) );
			}
			$body   = $request->get_json_params();
			$amount = isset( $body['amount'] ) ? (float) $body['amount'] : (float) $order->get_total();
			$reason = isset( $body['reason'] ) ? sanitize_text_field( (string) $body['reason'] ) : '';

			if ( ! function_exists( 'wc_create_refund' ) ) {
				return new WP_Error( 'wc_unavailable', 'WooCommerce refund API is not available.', array( 'status' => 500 ) );
			}

			$refund = wc_create_refund(
				array(
					'order_id'       => $id,
					'amount'         => $amount,
					'reason'         => $reason,
					'refund_payment' => true,
				)
			);
			if ( is_wp_error( $refund ) ) {
				return $refund;
			}
			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( self::format_order( wc_get_order( $id ) ), 'refund_order', $request ),
				200
			);
		}

		/**
		 * Format a WC_Order as a UCP Order object.
		 *
		 * @param mixed $order WC_Order instance.
		 * @return array
		 */
		public static function format_order( $order ): array {
			if ( ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
				return array();
			}
			$currency = (string) $order->get_currency();

			$line_items = array();
			foreach ( $order->get_items() as $item_id => $item ) {
				/**
				 * Iterate items.
				 *
				 * @var WC_Order_Item_Product $item
				 */
				$product = method_exists( $item, 'get_product' ) ? $item->get_product() : null;
				$qty     = (int) $item->get_quantity();
				$total   = (float) $item->get_total() + (float) $item->get_total_tax();
				$unit    = $qty > 0 ? $total / max( 1, $qty ) : $total;

				$line_items[] = array(
					'id'           => 'li_' . (string) $item_id,
					'product_id'   => $product ? (string) $product->get_id() : (string) $item_id,
					'quantity'     => $qty,
					'unit_amount'  => self::amount( $unit, $currency ),
					'total_amount' => self::amount( $total, $currency ),
				);
			}

			$refunds = array();
			if ( method_exists( $order, 'get_refunds' ) ) {
				foreach ( (array) $order->get_refunds() as $refund ) {
					$refunds[] = array(
						'id'         => (string) $refund->get_id(),
						'amount'     => self::amount( (float) $refund->get_amount(), $currency ),
						'reason'     => method_exists( $refund, 'get_reason' ) ? (string) $refund->get_reason() : '',
						'created_at' => method_exists( $refund, 'get_date_created' ) && $refund->get_date_created()
							? gmdate( 'Y-m-d\TH:i:s\Z', (int) $refund->get_date_created()->getTimestamp() )
							: '',
					);
				}
			}

			return array(
				'id'          => (string) $order->get_id(),
				'status'      => Redsys_UCP_State_Machine::derive_status( $order ),
				'wc_status'   => (string) $order->get_status(),
				'totals'      => array(
					'subtotal' => self::amount( (float) $order->get_subtotal(), $currency ),
					'shipping' => self::amount( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), $currency ),
					'tax'      => self::amount( (float) $order->get_total_tax(), $currency ),
					'discount' => self::amount( (float) $order->get_discount_total(), $currency ),
					'total'    => self::amount( (float) $order->get_total(), $currency ),
				),
				'line_items'  => $line_items,
				'payment'     => array(
					'method'          => (string) $order->get_payment_method(),
					'transaction_id'  => (string) $order->get_transaction_id(),
					'captured_amount' => self::amount( (float) $order->get_total(), $currency ),
				),
				'fulfillment' => array(
					'status'   => 'pending',
					'tracking' => array(),
				),
				'refunds'     => $refunds,
				'created_at'  => method_exists( $order, 'get_date_created' ) && $order->get_date_created()
					? gmdate( 'Y-m-d\TH:i:s\Z', (int) $order->get_date_created()->getTimestamp() )
					: '',
			);
		}

		/**
		 * Convert a major-units amount into the UCP amount object.
		 *
		 * @param float  $amount   Amount.
		 * @param string $currency 3-letter ISO 4217 code.
		 * @return array
		 */
		private static function amount( float $amount, string $currency ): array {
			$value = 0;
			if ( class_exists( 'Redsys_ACP_Currency' ) && method_exists( 'Redsys_ACP_Currency', 'to_minor_units' ) ) {
				$value = (int) Redsys_ACP_Currency::to_minor_units( $amount, $currency );
			} else {
				$decimals = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
				$factor   = (int) pow( 10, max( 0, $decimals ) );
				$value    = (int) round( $amount * $factor );
			}
			return array(
				'value'    => $value,
				'currency' => strtoupper( $currency ),
			);
		}

		/**
		 * Whether the orders capability is enabled.
		 *
		 * @return bool
		 */
		private static function capability_enabled(): bool {
			if ( ! Redsys_UCP_Installer::is_ucp_enabled() ) {
				return false;
			}
			return 'yes' === get_option( Redsys_UCP_Installer::CAP_ORDERS_OPTION, 'yes' );
		}
	}

endif;
