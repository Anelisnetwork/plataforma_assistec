<?php
/**
 * Redsys missing token fields email (plain).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 28.1.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '= ' . esc_html( $email_heading ) . " =\n\n"; // phpcs:ignore Squiz.Strings.DoubleQuoteUsage.NotRequired

if ( $order instanceof WC_Order ) {
	echo esc_html__( 'Redsys is not sending the required fields for tokenization (Pay with one Click & Subscriptions).', 'woocommerce-redsys' ) . "\n\n";
	echo esc_html__( 'Ask Redsys/your bank to send the following fields:', 'woocommerce-redsys' ) . "\n";
	echo " - Ds_Card_Brand\n";
	echo " - Ds_ExpiryDate\n";
	echo " - Ds_Card_Number\n\n";
	echo sprintf( esc_html__( 'Open order: %s', 'woocommerce-redsys' ), esc_url( $order->get_edit_order_url() ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
}

if ( $additional_content = $email->get_additional_content() ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
	echo wp_kses_post( wptexturize( $additional_content ) ) . "\n\n";
}

echo apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
