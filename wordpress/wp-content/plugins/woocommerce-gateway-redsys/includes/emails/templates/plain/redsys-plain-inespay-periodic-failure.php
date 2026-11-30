<?php
/**
 * Redsys Inespay periodic failure email (plain).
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
	echo esc_html__( 'The recurring mandate could not be created for this Inespay payment.', 'woocommerce-redsys' ) . "\n\n";
	echo sprintf( esc_html__( 'Order: %s', 'woocommerce-redsys' ), esc_html( $order->get_order_number() ) ) . "\n";
	if ( ! empty( $error_message ) ) {
		echo sprintf( esc_html__( 'Error: %s', 'woocommerce-redsys' ), esc_html( $error_message ) ) . "\n";
	}
	echo sprintf( esc_html__( 'Open order: %s', 'woocommerce-redsys' ), esc_url( $order->get_edit_order_url() ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
}

if ( $additional_content = $email->get_additional_content() ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
	echo wp_kses_post( wptexturize( $additional_content ) ) . "\n\n";
}

echo apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
