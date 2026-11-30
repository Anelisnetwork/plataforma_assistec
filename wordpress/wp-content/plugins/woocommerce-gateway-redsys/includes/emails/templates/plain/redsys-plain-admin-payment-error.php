<?php
/**
 * Redsys admin payment error email (plain).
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
	echo esc_html__( 'A customer had payment errors with Redsys.', 'woocommerce-redsys' ) . "\n\n";
	echo sprintf( esc_html__( 'Order: %s', 'woocommerce-redsys' ), esc_html( $order->get_order_number() ) ) . "\n";
	echo sprintf( esc_html__( 'Customer: %s', 'woocommerce-redsys' ), esc_html( $order->get_formatted_billing_full_name() ) ) . "\n";
	echo sprintf( wp_kses_post( __( 'Total: %s', 'woocommerce-redsys' ) ), wp_kses_post( $order->get_formatted_order_total() ) ) . "\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
	echo sprintf( esc_html__( 'Status: %s', 'woocommerce-redsys' ), esc_html( wc_get_order_status_name( $order->get_status() ) ) ) . "\n\n";

	if ( ! empty( $errors['response'] ) ) {
		echo sprintf( esc_html__( 'Response: %s', 'woocommerce-redsys' ), esc_html( $errors['response'] ) ) . "\n";
	}
	if ( ! empty( $errors['error'] ) ) {
		echo sprintf( esc_html__( 'Error: %s', 'woocommerce-redsys' ), esc_html( $errors['error'] ) ) . "\n";
	}
	echo "\n";
	echo sprintf( esc_html__( 'Open order: %s', 'woocommerce-redsys' ), esc_url( $order->get_edit_order_url() ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
}

if ( $additional_content = $email->get_additional_content() ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
	echo wp_kses_post( wptexturize( $additional_content ) ) . "\n\n";
}

echo apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
