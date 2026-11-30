<?php
/**
 * Redsys response data.
 * This file contains functions to handle the response data from Redsys.
 * It is used to process the response data from Redsys and update the order status accordingly.
 * It also contains functions to handle the response data from the Redsys Webservice.
 * The functions in this file are used by the Redsys Gateway.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since   25.4.0
 */

/**
 * Returns an array mapping Redsys transaction type codes (numeric or textual)
 * to their meanings in English.
 *
 * @return array<string, string> Array of transaction types: code => description.
 */
function redsys_get_transaction_types() {
	return array(
		// Authorization / Autorización.
		'0'                                  => __( 'Authorization', 'woocommerce-redsys' ),
		'Autorización'                       => __( 'Authorization', 'woocommerce-redsys' ),
		// Preauthorization / Preautorización.
		'1'                                  => __( 'Preauthorization', 'woocommerce-redsys' ),
		'Preautorización'                    => __( 'Preauthorization', 'woocommerce-redsys' ),
		// Replacement Preauthorization / Preatorización de reemplazo.
		'11'                                 => __( 'Replacement Preauthorization', 'woocommerce-redsys' ),
		'Preatorización de reemplazo'        => __( 'Replacement Preauthorization', 'woocommerce-redsys' ),
		// Confirmation / Confirmación.
		'2'                                  => __( 'Confirmation', 'woocommerce-redsys' ),
		'Confirmación'                       => __( 'Confirmation', 'woocommerce-redsys' ),
		// Refund / Devolución.
		'3'                                  => __( 'Refund', 'woocommerce-redsys' ),
		'Devolución'                         => __( 'Refund', 'woocommerce-redsys' ),
		// Separate Preauthorization / Preautorización Separada.
		'7'                                  => __( 'Separate Preauthorization', 'woocommerce-redsys' ),
		'Preautorización Separada'           => __( 'Separate Preauthorization', 'woocommerce-redsys' ),
		// Separate Confirmation / Confirmación Separada.
		'8'                                  => __( 'Separate Confirmation', 'woocommerce-redsys' ),
		'Confirmación Separada'              => __( 'Separate Confirmation', 'woocommerce-redsys' ),
		// Cancellation / Anulación.
		'9'                                  => __( 'Cancellation', 'woocommerce-redsys' ),
		'Anulación'                          => __( 'Cancellation', 'woocommerce-redsys' ),
		// PayGold Payment Request / Paygold, solicitud de pago.
		'15'                                 => __( 'PayGold Payment Request', 'woocommerce-redsys' ),
		'Paygold, solicitud de pago'         => __( 'PayGold Payment Request', 'woocommerce-redsys' ),
		// PayGold Authorization / Paygold. Autorización.
		'38'                                 => __( 'PayGold Authorization', 'woocommerce-redsys' ),
		'Paygold. Autorización'              => __( 'PayGold Authorization', 'woocommerce-redsys' ),
		// Puce Authentication / Autenticación Puce.
		'17'                                 => __( 'Puce Authentication', 'woocommerce-redsys' ),
		'Autenticación Puce'                 => __( 'Puce Authentication', 'woocommerce-redsys' ),
		// Refund Without Original / Devolución sin original.
		'34'                                 => __( 'Refund Without Original', 'woocommerce-redsys' ),
		'Devolución sin original'            => __( 'Refund Without Original', 'woocommerce-redsys' ),
		// Betting Prize / Premio de apuestas.
		'37'                                 => __( 'Betting Prize', 'woocommerce-redsys' ),
		'Premio de apuestas'                 => __( 'Betting Prize', 'woocommerce-redsys' ),
		// Payment Cancellation / Anulación de pago.
		'45'                                 => __( 'Payment Cancellation', 'woocommerce-redsys' ),
		'Anulación de pago'                  => __( 'Payment Cancellation', 'woocommerce-redsys' ),
		// Refund Cancellation / Anulación de devolución.
		'46'                                 => __( 'Refund Cancellation', 'woocommerce-redsys' ),
		'Anulación de devolución'            => __( 'Refund Cancellation', 'woocommerce-redsys' ),
		// Separate Confirmation Cancellation / Anulación de confirmación separada.
		'47'                                 => __( 'Separate Confirmation Cancellation', 'woocommerce-redsys' ),
		'Anulación de confirmación separada' => __( 'Separate Confirmation Cancellation', 'woocommerce-redsys' ),
	);
}
