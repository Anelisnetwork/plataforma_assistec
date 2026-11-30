<?php
/**
 * Redsys missing token fields email (HTML).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 28.1.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<?php if ( $order instanceof WC_Order ) : ?>
	<p><?php esc_html_e( 'Redsys is not sending the required fields for tokenization (Pay with one Click & Subscriptions).', 'woocommerce-redsys' ); ?></p>
	<p><?php esc_html_e( 'Ask Redsys/your bank to send the following fields:', 'woocommerce-redsys' ); ?></p>
	<ul>
		<li>Ds_Card_Brand</li>
		<li>Ds_ExpiryDate</li>
		<li>Ds_Card_Number</li>
	</ul>
	<p><a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>"><?php esc_html_e( 'Open order', 'woocommerce-redsys' ); ?></a></p>
<?php endif; ?>

<?php if ( $additional_content = $email->get_additional_content() ) : ?>
	<?php echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) ); ?>
<?php endif; ?>

<?php
do_action( 'woocommerce_email_footer', $email );
