<?php
/**
 * Mirror WooCommerce order state into the custom ACP sessions table.
 *
 * The sessions table is the primary source of truth for ACP session lookups
 * (see Redsys_ACP_Session_Store). When Redsys' IPN flips a draft order to
 * `processing` / `completed`, or when the merchant manually cancels a draft,
 * we want the table to reflect that without waiting for the hourly cleanup.
 *
 * It also emits `redsys_acp_session_status_changed` so the outbound webhook
 * dispatcher (Fase 3) can subscribe to a single, coalesced signal instead of
 * having to read every WooCommerce hook on its own.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Order_Sync' ) ) :

	/**
	 * Class Redsys_ACP_Order_Sync
	 */
	final class Redsys_ACP_Order_Sync {

		/**
		 * Map a WooCommerce order status to its ACP session counterpart, or
		 * null if the change should not propagate (e.g. drafts moving between
		 * intermediate states).
		 *
		 * @param string $wc_status Raw WooCommerce status (without `wc-` prefix).
		 * @return string|null
		 */
		public static function map_status( string $wc_status ): ?string {
			switch ( $wc_status ) {
				case 'processing':
				case 'completed':
				case 'on-hold':
					return 'completed';
				case 'cancelled':
					return 'canceled';
				case 'failed':
					return 'failed';
				case 'refunded':
					return 'refunded';
				case 'pending':
					return 'pending';
				default:
					return null;
			}
		}

		/**
		 * Hook the relevant WooCommerce events.
		 */
		public static function init(): void {
			add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 10, 4 );
			add_action( 'woocommerce_payment_complete', array( __CLASS__, 'on_payment_complete' ), 10, 1 );
			add_action( 'woocommerce_order_refunded', array( __CLASS__, 'on_refund_created' ), 10, 2 );
		}

		/**
		 * Bridge `woocommerce_order_status_changed` to the sessions table.
		 *
		 * @param int      $order_id Order id.
		 * @param string   $old      Previous status (without `wc-` prefix).
		 * @param string   $new      New status.
		 * @param WC_Order $order    Order object.
		 * @return void
		 */
		public static function on_status_changed( $order_id, $old, $new, $order ): void {
			$checkout_id = self::checkout_id_for( $order_id, $order );
			if ( '' === $checkout_id ) {
				return;
			}
			$acp_status = self::map_status( (string) $new );
			if ( null === $acp_status ) {
				return;
			}
			self::apply( $checkout_id, $acp_status, is_object( $order ) ? $order : null, (string) $old );
		}

		/**
		 * Bridge `woocommerce_payment_complete` to the sessions table. Some
		 * gateways skip the regular status_changed flow and call
		 * `payment_complete()` directly, so we listen here too.
		 *
		 * @param int $order_id Order id.
		 * @return void
		 */
		public static function on_payment_complete( $order_id ): void {
			$order       = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
			$checkout_id = self::checkout_id_for( (int) $order_id, $order );
			if ( '' === $checkout_id ) {
				return;
			}
			self::apply( $checkout_id, 'completed', is_object( $order ) ? $order : null, '' );
		}

		/**
		 * Mark the session as `refunded` whenever a refund is created.
		 *
		 * @param int $order_id  Order id.
		 * @param int $refund_id Refund id (unused).
		 * @return void
		 */
		public static function on_refund_created( $order_id, $refund_id ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			$order       = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
			$checkout_id = self::checkout_id_for( (int) $order_id, $order );
			if ( '' === $checkout_id ) {
				return;
			}
			self::apply( $checkout_id, 'refunded', is_object( $order ) ? $order : null, '' );
		}

		/**
		 * Resolve the ACP checkout id from either the live order object or the
		 * sessions table.
		 *
		 * @param int           $order_id Order id.
		 * @param WC_Order|null $order    Optional order instance.
		 * @return string Checkout id, or empty string.
		 */
		private static function checkout_id_for( int $order_id, $order ): string {
			if ( is_object( $order ) && method_exists( $order, 'get_meta' ) ) {
				$meta = (string) $order->get_meta( '_acp_checkout_id', true );
				if ( '' !== $meta ) {
					return $meta;
				}
			}
			if ( class_exists( 'Redsys_ACP_Session_Store' ) ) {
				$row = Redsys_ACP_Session_Store::get_by_order_id( $order_id );
				if ( $row && isset( $row->checkout_id ) ) {
					return (string) $row->checkout_id;
				}
			}
			return '';
		}

		/**
		 * Update the sessions table and broadcast a single
		 * `redsys_acp_session_status_changed` action that downstream listeners
		 * (e.g. webhook dispatcher) can subscribe to.
		 *
		 * @param string        $checkout_id    ACP checkout id.
		 * @param string        $new_acp_status New ACP status.
		 * @param WC_Order|null $order          Optional order instance.
		 * @param string        $old_wc_status  Previous WooCommerce status.
		 * @return void
		 */
		private static function apply( string $checkout_id, string $new_acp_status, $order, string $old_wc_status ): void {
			if ( class_exists( 'Redsys_ACP_Session_Store' ) ) {
				Redsys_ACP_Session_Store::update_status( $checkout_id, $new_acp_status );
			}
			do_action( 'redsys_acp_session_status_changed', $checkout_id, $new_acp_status, $order, $old_wc_status );
		}
	}

endif;
