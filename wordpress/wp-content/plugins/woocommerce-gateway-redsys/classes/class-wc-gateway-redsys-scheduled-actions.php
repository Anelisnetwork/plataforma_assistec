<?php
/**
 * Class WC_Gateway_Redsys_Scheduled_Actions
 * Add extra profile fields for users in admin
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 13.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

/**
 * WC_Gateway_Redsys_Scheduled_Actions Class.
 */
class WC_Gateway_Redsys_Scheduled_Actions {

	/**
	 * Constructor
	 */
	public function __construct() {

		add_action( 'init', array( $this, 'redsys_schedule_actions' ) );
		add_action( 'resdys_clean_transients', array( $this, 'redsys_clean_transients_action' ) );
		add_action( 'resdys_clean_tokens', array( $this, 'redsys_clean_tokens_action' ) );
		add_action( 'resdys_send_expired_cards', array( $this, 'send_expired_credit_card_email_action' ) );
		add_action( 'redsys_remove_expired_card', array( $this, 'remove_expired_card_action' ) );
		add_action( 'woocommerce_order_status_checkout-draft_to_pending', array( $this, 'redsys_cancel_expired_orders_event' ) );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'redsys_cancel_expired_orders_event' ) );
		add_action( 'redsys_cancel_expired_orders', array( $this, 'cancel_expired_orders' ) );
		add_action( 'redsys_cancel_expired_paygold_order', array( $this, 'cancel_expired_paygold_order' ) );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'paygold_order_cancelled' ) );
		add_action( 'redsys_clean_insite_options', array( $this, 'redsys_clean_insite_options_action' ) );
		if ( class_exists( 'Redsys_Imap_Connection' ) ) {
			add_action( 'redsys_check_emails_cron', array( 'Redsys_Imap_Connection', 'cron_check_emails' ) );
		}
	}
	/**
	 * Debug
	 *
	 * @param string $message Log.
	 */
	public function debug( $message ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$debug = wc_get_logger();
			$level = 'info';
			$debug->log( $level, $message, array( 'source' => 'redsys-scheduled-actions' ) );
		}
	}
	/**
	 * Schedule actions
	 */
	public function redsys_schedule_actions() {
		// Add conditional using settings. Active or not active.
		if ( ! $this->has_scheduled_action( 'resdys_clean_transients' ) ) {
			as_schedule_recurring_action( strtotime( 'tomorrow midnight' ), DAY_IN_SECONDS, 'resdys_clean_transients', array(), 'redsys' );
		}
		// Add recurring para eliminar datos asociados a tokens que ya no existen.
		if ( ! $this->has_scheduled_action( 'resdys_clean_tokens' ) ) {
			as_schedule_recurring_action( strtotime( 'tomorrow midnight' ) + HOUR_IN_SECONDS, DAY_IN_SECONDS, 'resdys_clean_tokens', array(), 'redsys' );
		}
		if ( ! $this->has_scheduled_action( 'resdys_send_expired_cards' ) ) {
			as_schedule_recurring_action( strtotime( 'tomorrow midnight' ) + 2 * HOUR_IN_SECONDS, DAY_IN_SECONDS * 7, 'resdys_send_expired_cards', array(), 'redsys' );
		}
		$timestamp = strtotime( '2nd of next month' );
		if ( ! $this->has_scheduled_action( 'redsys_remove_expired_card' ) ) {
			as_schedule_recurring_action( $timestamp, MONTH_IN_SECONDS, 'redsys_remove_expired_card', array(), 'redsys' );
		}
		if ( class_exists( 'Redsys_Imap_Connection' ) && ! $this->has_scheduled_action( 'redsys_check_emails_cron' ) ) {
			as_schedule_recurring_action( time() + 300, 300, 'redsys_check_emails_cron', array(), 'redsys' ); // 300 segundos = 5 minutos.
		}
		if ( ! $this->has_scheduled_action( 'redsys_clean_insite_options' ) ) {
			as_schedule_recurring_action( strtotime( 'tomorrow midnight' ) + 3 * HOUR_IN_SECONDS, DAY_IN_SECONDS, 'redsys_clean_insite_options', array(), 'redsys' );
		}
	}

	/**
	 * Check if an action is already scheduled (pending or running).
	 * Uses as_get_scheduled_actions for a more robust check that includes
	 * pending and in-progress actions to prevent duplicates.
	 *
	 * @param string $hook The hook name to check.
	 * @return bool True if an action is scheduled, false otherwise.
	 */
	private function has_scheduled_action( $hook ) {
		if ( function_exists( 'as_get_scheduled_actions' ) ) {
			$actions = as_get_scheduled_actions(
				array(
					'hook'     => $hook,
					'status'   => array(
						\ActionScheduler_Store::STATUS_PENDING,
						\ActionScheduler_Store::STATUS_RUNNING,
					),
					'per_page' => 1,
				),
				'ids'
			);
			return ! empty( $actions );
		}
		// Fallback for older versions.
		if ( function_exists( 'as_has_scheduled_action' ) ) {
			return as_has_scheduled_action( $hook );
		}
		return false !== as_next_scheduled_action( $hook );
	}
	/**
	 * Cancel failed pending order event
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	public function redsys_cancel_expired_orders_event( $order_id ) {
		// Check if cancellation is enabled.
		if ( 'yes' === get_option( 'redsys_cancel_enabled' ) ) {
			$order_id = absint( $order_id );
			// Get the order object.
			$order = wc_get_order( $order_id );

			// Ensure the order is in pending status before scheduling the event.
			if ( $order && 'pending' === $order->get_status() ) {
				// Check if the event is already scheduled.
				if ( ! wp_next_scheduled( 'redsys_cancel_expired_orders', array( $order_id ) ) ) {
					// Get the cancellation time from settings.
					$cancel_time = absint( get_option( 'redsys_cancel_time', 1200 ) ); // Default to 1200 seconds (20 minutes)
					// Schedule the event with the specified cancellation time.
					wp_schedule_single_event( time() + $cancel_time, 'redsys_cancel_expired_orders', array( $order_id ) );
				}
			}
		}
	}
	/**
	 * Clean expired transient-equivalent rows. Sweeps both:
	 *   1) Any leftover native WP transients (delete_transient honors them).
	 *   2) The wp_options-backed Redsys transients that replaced WP transients
	 *      in v31.0.0 to bypass object cache eviction (cleanup_orphaned_redsys_transients).
	 */
	public function redsys_clean_transients_action() {
		global $wpdb;

		// 1) Native WP transients still alive in the DB.
		$expired = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout%' AND option_value < UNIX_TIMESTAMP()" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( $expired as $transient ) {
			$key = str_replace( '_transient_timeout_', '', $transient );
			delete_transient( $key );
			$this->debug( 'WP transient deleted: ' . $key );
		}
		// 2) Redsys wp_options transients (drop-in replacement).
		$deleted = WCRed()->cleanup_orphaned_redsys_transients( 500 );
		$this->debug( 'Cleaned ' . $deleted . ' expired Redsys options.' );
	}
	/**
	 * Clean orphaned InSite options older than 24 hours.
	 */
	public function redsys_clean_insite_options_action() {
		$deleted = WCRed()->cleanup_orphaned_insite_options( DAY_IN_SECONDS );
		$this->debug( 'Cleaned ' . $deleted . ' orphaned InSite options.' );
	}
	/**
	 * Clean tokens
	 */
	public function redsys_clean_tokens_action() {
		global $wpdb;

		$texids = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '%txnid_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( $texids as $texid ) {
			$key = str_replace( 'txnid_', '', $texid );
			$this->debug( 'Texid_id: ' . $key );
			$this->debug( 'Checking if Token exist' );
			$token = WC_Payment_Tokens::get( $key );
			if ( ! $token ) {
				$this->debug( 'Token not exist' );
				$this->debug( 'Deleting information related to token ID: ' . $key );
				delete_option( 'token_type_' . $key );
				delete_option( 'txnid_' . $key );
				$this->debug( 'Deleted: token_type_' . $key );
				$this->debug( 'Deleted: txnid_' . $key );
			} else {
				$this->debug( 'Token exist' );
			}
		}
	}
	/**
	 * Send email to users with expired cards
	 */
	public function send_expired_credit_card_email_action() {
		global $wpdb;

		$this->debug( 'Function send_expired_credit_card_email_action' );

		if ( 'yes' !== get_option( 'send_emails_to_customer_expired_card' ) ) {
			return;
		}
		$this->debug( 'Send Email is active' );

		$tokens_table    = $wpdb->prefix . 'woocommerce_payment_tokens';
		$tokenmeta_table = $wpdb->prefix . 'woocommerce_payment_tokenmeta';
		$current_year    = gmdate( 'Y' );
		$current_month   = gmdate( 'm' );

		$results = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT token.user_id
			FROM %s AS token
			INNER JOIN %s AS expiry_year ON token.token_id = expiry_year.payment_token_id
			INNER JOIN %s AS expiry_month ON token.token_id = expiry_month.payment_token_id
			WHERE expiry_year.meta_key = 'expiry_year' AND expiry_year.meta_value = %d
			AND expiry_month.meta_key = 'expiry_month' AND expiry_month.meta_value = %d",
				$tokens_table,
				$tokenmeta_table,
				$tokenmeta_table,
				$current_year,
				$current_month
			)
		);

		$this->debug( 'print_r $results: ' . print_r( $results, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		// Si hay tarjetas caducadas, envía un correo a cada usuario.
		if ( ! empty( $results ) ) {
			$payment_methods_url = wc_get_endpoint_url( 'payment-methods', '', wc_get_page_permalink( 'myaccount' ) );
			$this->debug( 'Your credit card expires this month' );
			$this->debug( 'print_r $results: ' . print_r( $results, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			$this->debug( 'Your credit card expires this month' );
			$this->debug( '$payment_methods_url: ' . $payment_methods_url );
			$emails = WC()->mailer()->get_emails();
			foreach ( $results as $result ) {
				$user_id    = $result->user_id;
				$user_email = get_user_meta( $user_id, 'billing_email', true );
				$nombre     = get_user_meta( $user_id, 'billing_first_name', true );
				$apellido   = get_user_meta( $user_id, 'billing_last_name', true );
				$this->debug( 'User ID: ' . $user_id );
				$this->debug( 'User Email: ' . $user_email );

				$subject  = esc_html__( 'Your credit card expires this month at ', 'woocommerce-redsys' ) . get_bloginfo( 'name' );
				$message  = '<html><body>';
				$message .= esc_html__( 'Dear ', 'woocommerce-redsys' ) . $nombre . ' ' . $apellido . ',<br />';
				$message .= esc_html__( 'Your payment credit card expires this month. Please update your payment information to continue enjoying our services.', 'woocommerce-redsys' ) . '<br />';
				$message .= '<a href="' . esc_url( $payment_methods_url ) . '">' . esc_html__( 'Update your payment information', 'woocommerce-redsys' ) . '</a>';
				$message .= '</body></html>';
				$data     = array(
					'user_id'    => $user_id,
					'user_email' => $user_email,
					'subject'    => $subject,
					'message'    => $message,
				);

				/**
				 * Filter the email message sent to the user when the credit card expires.
				 *
				 * @since 22.1.0
				 */
				$data_filter = apply_filters( 'redsys_send_expired_credit_card_email', $data );

				$user_email = $data_filter['user_email'];
				$subject    = $data_filter['subject'];
				$message    = $data_filter['message'];

				if ( isset( $emails['Redsys_Expiring_Card_Email'] ) ) {
					$emails['Redsys_Expiring_Card_Email']->trigger(
						$user_id,
						$user_email,
						$payment_methods_url,
						array(
							'first_name' => $nombre,
							'last_name'  => $apellido,
						)
					);
					$this->debug( 'Email send via WC mailer' );
				}
			}
		}
	}
	/**
	 * Clean tokens
	 */
	public function remove_expired_card_action() {
		global $wpdb;

		$this->debug( 'Function remove_expired_card_action' );

		if ( 'yes' !== get_option( 'remove_expired_card' ) ) {
			return;
		}
		$this->debug( 'Remove Credit Cards is active' );

		$tokens_table    = $wpdb->prefix . 'woocommerce_payment_tokens';
		$tokenmeta_table = $wpdb->prefix . 'woocommerce_payment_tokenmeta';
		$current_year    = gmdate( 'Y' );
		$current_month   = gmdate( 'm' );

		$results = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT token.token_id, token.user_id
				FROM %s AS token
				INNER JOIN %s AS expiry_year ON token.token_id = expiry_year.payment_token_id
				INNER JOIN %s AS expiry_month ON token.token_id = expiry_month.payment_token_id
				WHERE expiry_year.meta_key = 'expiry_year' AND expiry_year.meta_value <= %d
				AND expiry_month.meta_key = 'expiry_month' AND expiry_month.meta_value < %d",
				$tokens_table,
				$tokenmeta_table,
				$tokenmeta_table,
				$current_year,
				$current_month
			)
		);

		$this->debug( 'print_r $results: ' . print_r( $results, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		// Si hay tarjetas caducadas, envía un correo a cada usuario.
		if ( ! empty( $results ) ) {
			$payment_methods_url = wc_get_endpoint_url( 'payment-methods', '', wc_get_page_permalink( 'myaccount' ) );
			$this->debug( 'Expired credit card found' );
			$this->debug( 'print_r $results: ' . print_r( $results, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			$this->debug( '$payment_methods_url: ' . $payment_methods_url );
			$emails = WC()->mailer()->get_emails();
			foreach ( $results as $result ) {
				$user_id    = $result->user_id;
				$user_email = get_user_meta( $user_id, 'billing_email', true );
				$nombre     = get_user_meta( $user_id, 'billing_first_name', true );
				$apellido   = get_user_meta( $user_id, 'billing_last_name', true );
				$token_id   = $result->token_id;

				$this->debug( 'User ID: ' . $user_id );
				$this->debug( 'User Email: ' . $user_email );

				$subject  = esc_html__( 'Your credit card has expired at ', 'woocommerce-redsys' ) . get_bloginfo( 'name' );
				$message  = '<html><body>';
				$message .= esc_html__( 'Dear user, You credit card has expired and has been deleted. Please update your payment information to continue enjoying our services.', 'woocommerce-redsys' ) . '<br />';
				$message .= '<a href="' . esc_url( $payment_methods_url ) . '">' . esc_html__( 'Update your payment information', 'woocommerce-redsys' ) . '</a>';
				$message .= '</body></html>';

				/**
				 * Filter the email message sent to the user when the credit card expires.
				 *
				 * @since 22.1.0
				 */
				$message_filter = apply_filters( 'redsys_send_deleted_credit_card_email', $message, $user_id );

				if ( isset( $emails['Redsys_Expired_Card_Removed_Email'] ) ) {
					$emails['Redsys_Expired_Card_Removed_Email']->trigger(
						$user_id,
						$user_email,
						$payment_methods_url,
						array(
							'first_name' => $nombre,
							'last_name'  => $apellido,
						)
					);
					$this->debug( 'Email sent via WC mailer' );
				}

				// Remove the expired token using WooCommerce tokenization API.
				$token = WC_Payment_Tokens::get( $token_id );
				if ( $token ) {
					$token->delete();
					$this->debug( 'Token removed' );
				}
			}
		}
	}
	/**
	 * Cancel expired orders
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	public function cancel_expired_orders( $order_id ) {
		$order_id = absint( $order_id );
		wp_clear_scheduled_hook( 'redsys_cancel_expired_orders', array( $order_id ) );
		$order = wc_get_order( $order_id );
		if ( $order && 'pending' === $order->get_status() ) {
			$order->update_status( 'cancelled', __( 'Pending order cancelled after the specified time', 'woocommerce-redsys' ) );
		}
	}
	/**
	 * Cancel expired PayGold order after the link expiration time.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	public function cancel_expired_paygold_order( $order_id ) {
		$order_id = absint( $order_id );
		wp_clear_scheduled_hook( 'redsys_cancel_expired_paygold_order', array( $order_id ) );
		$order = wc_get_order( $order_id );
		if ( $order && 'on-hold' === $order->get_status() && 'paygold' === $order->get_payment_method() ) {
			$order->update_status( 'cancelled', __( 'PayGold payment link has expired. Order cancelled automatically.', 'woocommerce-redsys' ) );
			$order->delete_meta_data( '_paygold_link_redsys' );
			$order->save();
		}
	}
	/**
	 * Clean up when a PayGold order is cancelled (manually or automatically).
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	public function paygold_order_cancelled( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order || 'paygold' !== $order->get_payment_method() ) {
			return;
		}
		// Remove the scheduled auto-cancel event if it exists.
		wp_clear_scheduled_hook( 'redsys_cancel_expired_paygold_order', array( absint( $order_id ) ) );
		// Remove stored PayGold link.
		$order->delete_meta_data( '_paygold_link_redsys' );
		$order->save();
		$order->add_order_note( __( 'PayGold link removed. Note: the link may still be active on Redsys until it expires. If the customer pays after cancellation, a manual refund may be required.', 'woocommerce-redsys' ) );
	}
}
return new WC_Gateway_Redsys_Scheduled_Actions();
