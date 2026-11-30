<?php
/**
 * Inespay renewal review email (plain).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 28.1.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '= ' . esc_html( $email_heading ) . " =\n\n"; // phpcs:ignore Squiz.Strings.DoubleQuoteUsage.NotRequired
echo esc_html__( 'A subscription renewal paid with Inespay needs manual verification.', 'woocommerce-redsys' ) . "\n\n";

if ( ! empty( $transfer_subject ) ) {
	echo sprintf( esc_html__( 'Search in your bank for: %s', 'woocommerce-redsys' ), esc_html( $transfer_subject ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
	echo sprintf( esc_html__( 'Transfer description: %s', 'woocommerce-redsys' ), esc_html( $transfer_subject ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
}

if ( $order instanceof WC_Order ) {
	echo sprintf( esc_html__( 'Order: %s', 'woocommerce-redsys' ), esc_html( $order->get_order_number() ) ) . "\n";
	echo sprintf( esc_html__( 'Customer: %s', 'woocommerce-redsys' ), esc_html( $order->get_formatted_billing_full_name() ) ) . "\n";
	echo sprintf( wp_kses_post( __( 'Total: %s', 'woocommerce-redsys' ) ), wp_kses_post( $order->get_formatted_order_total() ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
}

echo esc_html__( 'Please confirm the bank transfer has been received and update the subscription accordingly.', 'woocommerce-redsys' ) . "\n\n";

echo sprintf( esc_html__( 'Review transfers: %s', 'woocommerce-redsys' ), esc_url( $review_url ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment

if ( $additional_content = $email->get_additional_content() ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
	echo wp_kses_post( wptexturize( $additional_content ) ) . "\n\n";
}

echo apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
