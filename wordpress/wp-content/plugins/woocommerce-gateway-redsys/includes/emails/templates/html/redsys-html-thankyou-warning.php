<?php
/**
 * Redsys thankyou warning email (HTML).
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
	<p><?php esc_html_e( 'A customer reached the thank you page, but the order is not marked as paid.', 'woocommerce-redsys' ); ?></p>
	<p>
		<strong><?php esc_html_e( 'Order', 'woocommerce-redsys' ); ?>:</strong> <?php echo esc_html( $order->get_order_number() ); ?><br />
		<strong><?php esc_html_e( 'Customer', 'woocommerce-redsys' ); ?>:</strong> <?php echo esc_html( $order->get_formatted_billing_full_name() ); ?>
	</p>
	<p><a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>"><?php esc_html_e( 'Open order', 'woocommerce-redsys' ); ?></a></p>
<?php endif; ?>

<?php if ( $additional_content = $email->get_additional_content() ) : ?>
	<?php echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) ); ?>
<?php endif; ?>

<?php
do_action( 'woocommerce_email_footer', $email );
