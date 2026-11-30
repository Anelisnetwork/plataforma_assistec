<?php
/**
 * Redsys Types
 *
 * List of Redsys types.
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
 * Get Redsys types.
 *
 * @return array
 */
function redsys_return_types() {

	return array(
		'redsys',
		'masterpass',
		'redsysbank',
		'bizumredsys',
		'iupay',
		'insite',
		'preauthorizationsredsys',
		'directdebitredsys',
		'webserviceredsys',
		'paygold',
		'bizumcheckout',
		'googlepayredirecredsys',
		'googlepayredsys',
		'applepayredsys',
		'inespayredsys',
	);
}
