<?php
/**
 * Template Name: Redsys Add Card
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 10.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

/*
* Copyright: (C) 2013 - 2025 José Conti
*/
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Change the order received text
 *
 * @param string $text The text.
 * @param object $order The order.
 */
function redsys_change_order_received_text( $text, $order ) {

	if ( ! empty( $order ) ) {
		$order_id = $order->get_id();

		if ( ! WCRed()->is_paid( $order_id ) && ( 'redsys-pre' !== $order->get_status() ) && WCRed()->is_redsys_order( $order_id, 'redsys' ) && 'yes' === WCRed()->get_redsys_option( 'sendemailthankyou', 'redsys' ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				WCRed()->log( 'redsys-thankyou-page', 'is redsys & is not paid' );
			}
			$sendemailthankyoutxt = WCRed()->get_redsys_option( 'sendemailthankyoutxt', 'redsys' );
			if ( $sendemailthankyoutxt ) {
					$sendemailthankyoutxt = $sendemailthankyoutxt;
			} else {
				$sendemailthankyoutxt = '<p><b>' . __( 'ATTENTION 1:</b> You have used Redsys for the payment. We have detected that there may have been a problem with your payment and it has not been marked as paid. Do not worry, we have detected it and we have received an email with the notice, so we let\'s check it to make sure it has.', 'woocommerce-redsys' ) . '</b></p>';
			}
			redsys_send_warning_email_thankyou_page( $order_id );
			return $text . ' ' . $sendemailthankyoutxt;
		} elseif ( ! WCRed()->is_paid( $order_id ) && WCRed()->is_redsys_order( $order_id, 'redsysbank' ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				WCRed()->log( 'redsys-thankyou-page', 'is redsysbank & is waiting transfer' );
			}
			$codigoswift  = WCRed()->get_redsys_option( 'codigoswift', 'redsysbank' );
			$iban         = WCRed()->get_redsys_option( 'iban', 'redsysbank' );
			$beneficiario = WCRed()->get_redsys_option( 'beneficiario', 'redsysbank' );
			$text         = $text;
			$text        .= '<p>' . __( 'You must make the bank transfer to the following account:', 'woocommerce-redsys' ) . '</p>';
			$text        .= '<p><b>' . __( 'SWIFT:', 'woocommerce-redsys' ) . '</b> ' . $codigoswift . '</p>';
			$text        .= '<p><b>' . __( 'IBAN:', 'woocommerce-redsys' ) . '</b> ' . $iban . '</p>';
			$text        .= '<p><b>' . __( 'beneficiary:', 'woocommerce-redsys' ) . '</b> ' . $beneficiario . '</p>';
			return $text;
		} elseif ( ! WCRed()->is_paid( $order_id ) && ( 'redsys-pre' !== $order->get_status() ) && WCRed()->is_redsys_order( $order_id, 'redsys' ) && 'yes' === WCRed()->get_redsys_option( 'sendemailthankyou', 'redsys' ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				WCRed()->log( 'redsys-thankyou-page', 'is preauthorizationsredsys & is not paid' );
			}
			$sendemailthankyoutxt = WCRed()->get_redsys_option( 'sendemailthankyoutxt', 'preauthorizationsredsys' );
			if ( $sendemailthankyoutxt ) {
					$sendemailthankyoutxt = $sendemailthankyoutxt;
			} else {
				$sendemailthankyoutxt = '<p>' . __( '<b>ATTENTION 2:</b> You have used Redsys for the payment. We have detected that there may have been a problem with your payment and it has not been marked as paid. Do not worry, we have detected it and we have received an email with the notice, so we let\'s check it to make sure it has.', 'woocommerce-redsys' ) . '</p>';
			}
			redsys_send_warning_email_thankyou_page( $order_id );
			return $text . ' ' . $sendemailthankyoutxt;
		} elseif ( ! WCRed()->is_paid( $order_id ) && WCRed()->is_redsys_order( $order_id, 'paygold' ) ) {
			$text .= '<p>' . __( 'We have sent you a payment link. Please follow the instructions in the email/SMS we sent you to complete the payment.', 'woocommerce-redsys' ) . '</p>';
			return $text;
		}
		return $text;
	} else {
		return $text;
	}
}
add_filter( 'woocommerce_thankyou_order_received_text', 'redsys_change_order_received_text', 30, 2 );

/**
 * Send email to admin if order is not marked as paid
 *
 * @param int $order_id Order ID.
 */
function redsys_send_warning_email_thankyou_page( $order_id ) {

	$admin_url    = admin_url();
	$url_to_order = WCRed()->get_order_edit_url( $order_id );
	$emails       = WC()->mailer()->get_emails();
	if ( isset( $emails['Redsys_Thankyou_Warning_Email'] ) ) {
		$emails['Redsys_Thankyou_Warning_Email']->trigger( $order_id );
	}
	$message = __( '⚠️ We have detected that a user has reached the thank you page from Redsys, but the order is not marked as paid.', 'woocommerce-redsys' ) . ' URL: ' . $url_to_order . ' Order: ' . esc_html( $order_id );
	WCRed()->push( $message );
	return true;
}
