<?php
/**
 * Bridge WooCommerce order state changes back into the UCP session store
 * so the agent sees a coherent status when it polls or listens to webhooks.
 *
 * Hooks into `woocommerce_order_status_changed` and updates the UCP session
 * row, then fires `redsys_ucp_session_status_changed` so the dispatcher emits
 * the corresponding outbound webhook event.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Order_Sync' ) ) :

	/**
	 * Class Redsys_UCP_Order_Sync
	 */
	final class Redsys_UCP_Order_Sync {

		/**
		 * Wire the listener.
		 *
		 * @return void
		 */
		public static function init(): void {
			add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_order_status_changed' ), 20, 4 );
			add_action( 'woocommerce_order_refunded', array( __CLASS__, 'on_order_refunded' ), 20, 2 );
		}

		/**
		 * Listener for woocommerce_order_status_changed.
		 *
		 * @param int      $order_id  Order id.
		 * @param string   $old       Old WC status.
		 * @param string   $new_status New WC status.
		 * @param WC_Order $order     Order object.
		 * @return void
		 */
		public static function on_order_status_changed( $order_id, $old, $new_status, $order ): void {
			$row = Redsys_UCP_Session_Store::get_by_order_id( (int) $order_id );
			if ( ! $row ) {
				return;
			}
			$session_id = (string) $row->session_id;

			$ucp_status = self::map_status( $new_status );
			Redsys_UCP_Session_Store::update_status( $session_id, $ucp_status );

			do_action( 'redsys_ucp_session_status_changed', $session_id, $ucp_status, $order, (string) $old );
		}

		/**
		 * Listener for woocommerce_order_refunded.
		 *
		 * @param int $order_id  Order id.
		 * @param int $refund_id Refund id.
		 * @return void
		 */
		public static function on_order_refunded( $order_id, $refund_id ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			$row = Redsys_UCP_Session_Store::get_by_order_id( (int) $order_id );
			if ( ! $row ) {
				return;
			}
			$order = wc_get_order( (int) $order_id );
			do_action( 'redsys_ucp_session_status_changed', (string) $row->session_id, 'refunded', $order, (string) ( $order ? $order->get_status() : '' ) );
		}

		/**
		 * Translate a WooCommerce status into a UCP session status.
		 *
		 * @param string $wc_status WC status.
		 * @return string
		 */
		private static function map_status( string $wc_status ): string {
			switch ( $wc_status ) {
				case 'completed':
				case 'processing':
					return 'completed';
				case 'cancelled':
					return 'canceled';
				case 'failed':
					return 'failed';
				default:
					return 'incomplete';
			}
		}
	}

endif;
