<?php
/**
 * Redsys expired card removed email (plain).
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
echo sprintf( esc_html__( 'Hello %s,', 'woocommerce-redsys' ), esc_html( trim( $first_name . ' ' . $last_name ) ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
echo esc_html__( 'Your saved card has expired and was removed from your account.', 'woocommerce-redsys' ) . "\n";
echo esc_html__( 'Please add a new payment method to keep your subscriptions active.', 'woocommerce-redsys' ) . "\n\n";
echo sprintf( esc_html__( 'Add a new payment method: %s', 'woocommerce-redsys' ), esc_url( $payment_methods_url ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment

if ( $additional_content = $email->get_additional_content() ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
	echo wp_kses_post( wptexturize( $additional_content ) ) . "\n\n";
}

echo apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
