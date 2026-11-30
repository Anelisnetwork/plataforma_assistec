<?php
/**
 * Cancelled Order sent to Customer.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 1.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_email_header', $email_heading, $email );

if ( ! ( $order instanceof WC_Order ) ) {
	echo '<p>' . esc_html__( 'Order details are not available because the order could not be loaded.', 'woocommerce-redsys' ) . '</p>';
	do_action( 'woocommerce_email_footer', $email );
	return;
}

$ds_error    = WCRed()->get_order_meta( $order->get_id(), '_redsys_error_payment_ds_error_value', true );
$ds_response = WCRed()->get_order_meta( $order->get_id(), '_redsys_error_payment_ds_response_value', true );
?>
<p><?php printf( esc_html__( 'The order #%s has been cancelled. Order Details:', 'woocommerce-redsys' ), esc_html( $order->get_order_number() ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment ?></p>

<?php
if ( $ds_error ) {
	?>
	<p><?php printf( esc_html__( 'The error was: #%d, Order Details: ', 'woocommerce-redsys' ), esc_html( $ds_error ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment ?></p>
	<?php
}
if ( $ds_response ) {
	?>
	<p><?php printf( esc_html__( 'The error was: #%d, Order Details: ', 'woocommerce-redsys' ), esc_html( $ds_response ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment ?></p>
	<?php
}

$date_created = is_callable( array( $order, 'get_date_created' ) ) ? $order->get_date_created() : null;
if ( $date_created ) {
	do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
}

do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

do_action( 'woocommerce_email_footer', $email );
