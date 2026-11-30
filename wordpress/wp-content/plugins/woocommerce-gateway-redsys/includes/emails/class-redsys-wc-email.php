<?php
/**
 * Class Custom_WC_Email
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

/**
 * Class Redsys_WC_Email
 */
class Redsys_WC_Email {
	/**
	 * Custom_WC_Email constructor.
	 */
	public function __construct() {
		// Filtering the emails and adding our own email.
		add_action( 'woocommerce_email_classes', array( $this, 'register_email' ), 90, 1 );
	}
	/**
	 * Register email
	 *
	 * @param array $emails Emails.
	 */
	public function register_email( $emails ) {
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-customer-email-order.php';
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-inespay-review-email.php';
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-expiring-card-email.php';
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-expired-card-removed-email.php';
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-admin-payment-error-email.php';
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-missing-token-fields-email.php';
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-thankyou-warning-email.php';
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-token-request-email.php';
		require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/templates/class-redsys-inespay-periodic-failure-email.php';
		$emails['Redsys_Customer_Email_Order'] = new Redsys_Customer_Email_Order();
		$emails['Redsys_Inespay_Review_Email']  = new Redsys_Inespay_Review_Email();
		$emails['Redsys_Expiring_Card_Email']   = new Redsys_Expiring_Card_Email();
		$emails['Redsys_Expired_Card_Removed_Email'] = new Redsys_Expired_Card_Removed_Email();
		$emails['Redsys_Admin_Payment_Error_Email']  = new Redsys_Admin_Payment_Error_Email();
		$emails['Redsys_Missing_Token_Fields_Email'] = new Redsys_Missing_Token_Fields_Email();
		$emails['Redsys_Thankyou_Warning_Email']     = new Redsys_Thankyou_Warning_Email();
		$emails['Redsys_Token_Request_Email']        = new Redsys_Token_Request_Email();
		$emails['Redsys_Inespay_Periodic_Failure_Email'] = new Redsys_Inespay_Periodic_Failure_Email();
		return $emails;
	}
}
new Redsys_WC_Email();
