<?php
/**
 * Redsys token request email (plain).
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
echo esc_html__( 'We need you to add a payment method to continue processing your orders/subscriptions.', 'woocommerce-redsys' ) . "\n\n";
echo sprintf( esc_html__( 'Add payment method: %s', 'woocommerce-redsys' ), esc_url( $request_link ) ) . "\n\n"; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment

if ( $additional_content = $email->get_additional_content() ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
	echo wp_kses_post( wptexturize( $additional_content ) ) . "\n\n";
}

echo apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
