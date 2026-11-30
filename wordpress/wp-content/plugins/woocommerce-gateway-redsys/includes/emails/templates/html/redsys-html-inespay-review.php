<?php
/**
 * Inespay renewal review email (HTML).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 28.1.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p><?php esc_html_e( 'A subscription renewal paid with Inespay needs manual verification.', 'woocommerce-redsys' ); ?></p>

<?php if ( ! empty( $transfer_subject ) ) : ?>
	<p><?php printf( esc_html__( 'Search in your bank for: %s', 'woocommerce-redsys' ), esc_html( $transfer_subject ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment ?></p>
	<p><strong><?php esc_html_e( 'Transfer description:', 'woocommerce-redsys' ); ?></strong> <?php echo esc_html( $transfer_subject ); ?></p>
<?php endif; ?>

<?php if ( $order instanceof WC_Order ) : ?>
	<p>
		<strong><?php esc_html_e( 'Order', 'woocommerce-redsys' ); ?>:</strong> <?php echo esc_html( $order->get_order_number() ); ?><br />
		<strong><?php esc_html_e( 'Customer', 'woocommerce-redsys' ); ?>:</strong> <?php echo esc_html( $order->get_formatted_billing_full_name() ); ?><br />
		<strong><?php esc_html_e( 'Total', 'woocommerce-redsys' ); ?>:</strong> <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?>
	</p>
<?php endif; ?>

<p><?php esc_html_e( 'Please confirm the bank transfer has been received and update the subscription accordingly.', 'woocommerce-redsys' ); ?></p>

<p>
	<a href="<?php echo esc_url( $review_url ); ?>"><?php esc_html_e( 'Open transfer review screen', 'woocommerce-redsys' ); ?></a>
</p>

<?php if ( $additional_content = $email->get_additional_content() ) : ?>
	<?php echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) ); ?>
<?php endif; ?>

<?php
do_action( 'woocommerce_email_footer', $email );
