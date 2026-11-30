<?php
/**
 * Redsys token request email (HTML).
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

<p>
	<?php
	printf(
		/* translators: %s: customer first name. */
		esc_html__( 'Hello %s,', 'woocommerce-redsys' ),
		esc_html( trim( $first_name . ' ' . $last_name ) )
	);
	?>
</p>
<p><?php esc_html_e( 'We need you to add a payment method to continue processing your orders/subscriptions.', 'woocommerce-redsys' ); ?></p>
<p><a href="<?php echo esc_url( $request_link ); ?>"><?php esc_html_e( 'Add payment method', 'woocommerce-redsys' ); ?></a></p>

<?php if ( $additional_content = $email->get_additional_content() ) : ?>
	<?php echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) ); ?>
<?php endif; ?>

<?php
do_action( 'woocommerce_email_footer', $email );
