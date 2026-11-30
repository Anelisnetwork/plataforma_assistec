<?php
/**
 * Insite Errors
 *
 * List of insite errors.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 2.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Get insite errors.
 *
 * @return array
 */
function redsys_return_insiteerrors() {
	return array(
		'msg1'  => __( 'You have to fill in the data of the card', 'woocommerce-redsys' ),
		'msg2'  => __( 'The credit card is required', 'woocommerce-redsys' ),
		'msg3'  => __( 'The credit card must be numerical', 'woocommerce-redsys' ),
		'msg4'  => __( 'The credit card cannot be negative', 'woocommerce-redsys' ),
		'msg5'  => __( 'The expiration month of the card is required.', 'woocommerce-redsys' ),
		'msg6'  => __( 'The expiration month of the credit card must be numerical', 'woocommerce-redsys' ),
		'msg7'  => __( 'The credit card\'s expiration month is incorrect', 'woocommerce-redsys' ),
		'msg8'  => __( 'The year of expiry of the card is mandatory.', 'woocommerce-redsys' ),
		'msg9'  => __( 'The year of expiry of the card must be numerical', 'woocommerce-redsys' ),
		'msg10' => __( 'The year of expiry of the card cannot be negative', 'woocommerce-redsys' ),
		'msg11' => __( 'The security code on the card is not the correct length', 'woocommerce-redsys' ),
		'msg12' => __( 'The security code on the credit card must be numerical', 'woocommerce-redsys' ),
		'msg13' => __( 'The security code on the credit card cannot be negative', 'woocommerce-redsys' ),
		'msg14' => __( 'The security code is not required for your card', 'woocommerce-redsys' ),
		'msg15' => __( 'The length of the credit card is not correct', 'woocommerce-redsys' ),
		'msg16' => __( 'You must enter a valid credit card number (without spaces or dashes).', 'woocommerce-redsys' ),
		'msg17' => __( 'Incorrect validation by the commerce', 'woocommerce-redsys' ),
	);
}
