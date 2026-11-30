<?php
/**
 * Hourly cron that expires stale ACP sessions and cancels their pending orders.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Cron' ) ) :

	/**
	 * Class Redsys_ACP_Cron
	 */
	final class Redsys_ACP_Cron {

		const HOOK = 'redsys_acp_cleanup_expired';

		/**
		 * Wire up the hook and ensure the schedule is registered.
		 */
		public static function init(): void {
			add_action( self::HOOK, array( __CLASS__, 'run_cleanup' ) );

			if ( ! wp_next_scheduled( self::HOOK ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::HOOK );
			}
		}

		/**
		 * Cron callback. Expires sessions whose expires_at is in the past and
		 * cancels the underlying WooCommerce order if it is still pending/failed.
		 */
		public static function run_cleanup(): void {
			if ( ! class_exists( 'Redsys_ACP_Session_Store' ) ) {
				return;
			}

			$batch    = (int) apply_filters( 'redsys_acp_cleanup_batch_size', 50 );
			$expired  = Redsys_ACP_Session_Store::get_expired( $batch );
			$cleaned  = 0;
			$debug_on = self::debug_logging_enabled();

			foreach ( $expired as $session ) {
				if ( ! isset( $session->checkout_id, $session->order_id ) ) {
					continue;
				}

				$order = wc_get_order( (int) $session->order_id );
				if ( $order && in_array( $order->get_status(), array( 'pending', 'failed' ), true ) ) {
					$order->update_status(
						'cancelled',
						/* translators: ACP session expired note added to cancelled order. */
						__( 'ACP session expired before payment was received.', 'woocommerce-redsys' )
					);
				}

				Redsys_ACP_Session_Store::update_status( (string) $session->checkout_id, 'expired' );
				++$cleaned;
			}

			if ( $debug_on && $cleaned > 0 && function_exists( 'WCRed' ) ) {
				WCRed()->log(
					'redsys-acp',
					sprintf(
						'cleanup_expired processed %d session(s)',
						$cleaned
					)
				);
			}
		}

		/**
		 * Whether the optional verbose log is enabled.
		 *
		 * @return bool
		 */
		private static function debug_logging_enabled(): bool {
			return 'yes' === get_option( 'redsys_acp_debug_log', 'no' );
		}
	}

endif;
