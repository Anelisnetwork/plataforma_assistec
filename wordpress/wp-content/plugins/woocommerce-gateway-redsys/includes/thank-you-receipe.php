<?php
/**
 * Thankyou receipe.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
/**
 * Show receipe in thank you page.
 *
 * @param string $text Text.
 * @param object $order Order.
 */
function redsys_show_recipe_auth( $text, $order ) {

	WCRed()->log( 'redsys', 'Function redsys_show_recipe_auth()' );

	if ( ! empty( $order ) ) {

		WCRed()->log( 'redsys', '$order NOT Empty' );

		$order_id        = $order->get_id();
		$is_redsys_order = WCRed()->is_redsys_order( $order->get_id() );
		$is_paid         = WCRed()->is_paid( $order->get_id() );

		if ( WCRed()->is_paid( $order_id ) && WCRed()->is_redsys_order( $order_id ) ) {
			$numero_autorizacion = WCRed()->get_order_auth( $order_id );
			$website             = get_site_url();
			$date                = WCRed()->get_order_date( $order_id );
			$hour                = WCRed()->get_order_hour( $order_id );
			$fuc                 = WCRed()->get_redsys_option( 'customer', 'redsys' );
			$commerce_name       = WCRed()->get_redsys_option( 'commercename', 'redsys' );

			$textthabks  = __( 'Website: ', 'woocommerce-redsys' ) . $website . '<br />';
			$textthabks .= __( 'FUC: ', 'woocommerce-redsys' ) . $fuc . '<br />';
			$textthabks .= __( 'Authorization Number: ', 'woocommerce-redsys' ) . $numero_autorizacion . '<br />';
			$textthabks .= __( 'Commerce Name: ', 'woocommerce-redsys' ) . $commerce_name . '<br />';
			$textthabks .= __( 'Date: ', 'woocommerce-redsys' ) . $date . '<br />';
			$textthabks .= __( 'Hour: ', 'woocommerce-redsys' ) . $hour . '<br />';

			// Añadir filtro para que los usuarios puedan modificar el texto.
			$textthabks = apply_filters( 'redsys_thankyou_page_text', $textthabks, $order_id );

			return $text . '<br />' . $textthabks;
		} else {
			return $text;
		}
	} else {
		return $text;
	}
}
if ( 'yes' === get_option( 'redsys_url_parametres_enabled', 'no' ) ) {
	add_filter( 'woocommerce_thankyou_order_received_text', 'redsys_show_recipe_auth', 20, 2 );
}

/**
 * Mark order as paid.
 *
 * @param int $order_id Order ID.
 */
function redsys_mark_order_as_paid( $order_id ) {

	// Este sleep es para evitar que se ejecute el código antes de que se haya procesado el pago en el caso en que llegue la notificación IPN.
	sleep( 5 );

	WCRed()->log( 'redsys', 'Ejecutnado la función redsys_mark_order_as_paid()' );
	WCRed()->log( 'redsys', 'order_id: ' . $order_id );

	$is_redsys_order = WCRed()->is_redsys_order( $order_id );
	$is_paid         = WCRed()->is_paid( $order_id );
	$order           = wc_get_order( $order_id );

	WCRed()->log( 'redsys', '$order_id: ' . $order_id );
	WCRed()->log( 'redsys', '$is_redsys_order: ' . $is_redsys_order );
	WCRed()->log( 'redsys', '$is_paid: ' . $is_paid );

	if ( ( $order && $is_redsys_order && ! $is_paid ) || WCRed()->is_payment_method_change_order( $order_id ) ) {
		WCRed()->log( 'redsys', 'No se ha realizado el pago o es una suscripción' );
		// Check the Redsys URL.
		if ( isset( $_GET['Ds_MerchantParameters'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$params = array(
				'Ds_MerchantParameters' => sanitize_text_field( wp_unslash( $_GET['Ds_MerchantParameters'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'Ds_Signature'          => isset( $_GET['Ds_Signature'] ) ? sanitize_text_field( wp_unslash( $_GET['Ds_Signature'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			);
			WCRed()->log( 'redsys', '$parametros: ' . print_r( $params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			$payment_method  = $order->get_payment_method();
			$payment_gateway = WC_Payment_Gateways::instance()->payment_gateways()[ $payment_method ];
			if ( $payment_gateway && method_exists( $payment_gateway, 'successful_request' ) ) {
				WCRed()->log( 'redsys', 'Se ha encontrado el método de pago' );
				$payment_gateway->successful_request( $params );
			}
		}
	} else {
		WCRed()->log( 'redsys', 'Ya se ha realizado el pago y no es una suscripción' );
	}
}

/**
 * Ejecuta redsys_mark_order_as_paid desde wp_head si estamos en la página de "order received"
 * y hay una key válida en la URL.
 */
add_action( 'wp_head', 'redsys_force_mark_order_as_paid_on_thankyou_page' );

/**
 * Force mark order as paid on thank you page.
 *
 * @return void
 */
function redsys_force_mark_order_as_paid_on_thankyou_page() {

	if ( isset( $_GET['key'], $_GET['Ds_MerchantParameters'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		WCRed()->log( 'redsys', 'Se ha encontrado la key en la URL' );
		$order_key = sanitize_text_field( wp_unslash( $_GET['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		WCRed()->log( 'redsys', 'key: ' . $order_key );
		WCRed()->log( 'redsys', 'Ds_MerchantParameters: ' . sanitize_text_field( wp_unslash( $_GET['Ds_MerchantParameters'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		WCRed()->log(
			'redsys',
			'Ds_Signature: ' . ( isset( $_GET['Ds_Signature'] ) ? sanitize_text_field( wp_unslash( $_GET['Ds_Signature'] ) ) : '' ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order_key = sanitize_text_field( wp_unslash( $_GET['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order_id  = wc_get_order_id_by_order_key( $order_key );

		if ( $order_id && is_numeric( $order_id ) ) {
			redsys_mark_order_as_paid( $order_id );
		}
	}
}
