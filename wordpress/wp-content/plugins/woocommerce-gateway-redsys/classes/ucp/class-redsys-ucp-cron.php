<?php
/**
 * Hourly cleanup cron for expired UCP sessions.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Cron' ) ) :

	/**
	 * Class Redsys_UCP_Cron
	 */
	final class Redsys_UCP_Cron {

		const HOOK = 'redsys_ucp_cleanup_expired';

		/**
		 * Wire up the cleanup cron.
		 *
		 * @return void
		 */
		public static function init(): void {
			add_action( self::HOOK, array( __CLASS__, 'cleanup' ) );

			if ( function_exists( 'as_next_scheduled_action' ) && function_exists( 'as_schedule_recurring_action' ) ) {
				if ( false === as_next_scheduled_action( self::HOOK, array(), 'redsys-ucp' ) ) {
					as_schedule_recurring_action( time() + HOUR_IN_SECONDS, HOUR_IN_SECONDS, self::HOOK, array(), 'redsys-ucp' );
				}
				return;
			}
			if ( ! wp_next_scheduled( self::HOOK ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::HOOK );
			}
		}

		/**
		 * Mark expired sessions as canceled and delete expired carts.
		 *
		 * Carts are stored separately from checkout sessions (carts are
		 * exploratory and may never reach checkout), so we walk both tables
		 * each tick. Capped at 100 rows per tick / 50 carts per tick to
		 * avoid blocking the cron worker on a large backlog.
		 *
		 * @return void
		 */
		public static function cleanup(): void {
			$rows = Redsys_UCP_Session_Store::get_expired( 100 );
			foreach ( $rows as $row ) {
				$session_id = isset( $row->session_id ) ? (string) $row->session_id : '';
				if ( '' === $session_id ) {
					continue;
				}
				Redsys_UCP_Session_Store::update_status( $session_id, 'canceled' );
				do_action( 'redsys_ucp_session_status_changed', $session_id, 'canceled', null, '' );
			}

			if ( class_exists( 'Redsys_UCP_Cart_Store' ) ) {
				$expired_carts = Redsys_UCP_Cart_Store::get_expired( 50 );
				foreach ( $expired_carts as $cart_row ) {
					$cart_id = isset( $cart_row['cart_id'] ) ? (string) $cart_row['cart_id'] : '';
					if ( '' === $cart_id ) {
						continue;
					}
					Redsys_UCP_Cart_Store::delete( $cart_id );
					do_action( 'redsys_ucp_cart_expired', $cart_id, $cart_row );
				}
			}
		}
	}

endif;
