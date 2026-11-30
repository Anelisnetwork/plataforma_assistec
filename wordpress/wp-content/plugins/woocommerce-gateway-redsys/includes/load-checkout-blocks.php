<?php
/**
 * Add support for WooCommerce Blocks / Payments.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 21.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 * @internal This file is only used when WooCommerce Blocks is active.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix script translation file lookup for compiled JS.
 *
 * The JSON translation files are generated with the MD5 hash of the source
 * path (resources/js/frontend/index.js) but WordPress looks for the hash
 * of the compiled path (assets/js/frontend/blocks.js). This filter maps
 * between the two hashes so that translations load correctly in the
 * Checkout Blocks.
 */
add_filter(
	'load_script_translation_file',
	function ( $file, $handle, $domain ) {
		if ( 'woocommerce-redsys' !== $domain ) {
			return $file;
		}
		if ( ! empty( $file ) && ! is_readable( $file ) ) {
			$compiled_hash = md5( 'assets/js/frontend/blocks.js' );
			$source_hash   = md5( 'resources/js/frontend/index.js' );
			$alt_file      = str_replace( $compiled_hash, $source_hash, $file );
			if ( is_readable( $alt_file ) ) {
				return $alt_file;
			}
		}
		return $file;
	},
	10,
	3
);

/**
 * Add support for WooCommerce Blocks / Payments.
 */
function woocommerce_gateway_redsys_block_support() {
	if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {

		if ( WCRed()->is_gateway_enabled( 'bizumredsys' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-bizum-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Bizum_Support() );
				}
			);
		}
		if ( WCRed()->is_gateway_enabled( 'paygold' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-paygold-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Paygold_Support() );
				}
			);
		}
		if ( WCRed()->is_gateway_enabled( 'masterpass' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-masterpass-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Masterpass_Support() );
				}
			);
		}
		if ( WCRed()->is_gateway_enabled( 'redsysbank' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-redsysbank-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Redsysbank_Support() );
				}
			);
		}
		if ( WCRed()->is_gateway_enabled( 'directdebitredsys' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-directdebitredsys-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Directdebitredsys_Support() );
				}
			);
		}
		if ( WCRed()->is_gateway_enabled( 'redsys' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-redsys-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Redsys_Support() );
				}
			);
		}
		if ( WCRed()->is_gateway_enabled( 'googlepayredirecredsys' ) ) {
				require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-googlepay-redirection-redsys-support.php';
				add_action(
					'woocommerce_blocks_payment_method_type_registration',
					function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
							$payment_method_registry->register( new WC_Gateway_GooglePay_Redirection_Redsys_Support() );
					}
				);
		}
		if ( WCRed()->is_gateway_enabled( 'googlepayredsys' ) ) {
				require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-googlepay-redsys-support.php';
				add_action(
					'woocommerce_blocks_payment_method_type_registration',
					function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
							$payment_method_registry->register( new WC_Gateway_GooglePay_Redsys_Support() );
					}
				);
		}
		if ( WCRed()->is_gateway_enabled( 'applepayredsys' ) ) {
				require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-apple-pay-redsys-support.php';
				add_action(
					'woocommerce_blocks_payment_method_type_registration',
					function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
								$payment_method_registry->register( new WC_Gateway_Apple_Pay_Redsys_Support() );
					}
				);
		}
		if ( WCRed()->is_gateway_enabled( 'insite' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-insite-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_InSite_Support() );
				}
			);
		}
		if ( WCRed()->is_gateway_enabled( 'bizumcheckout' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-bizumcheckout-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Bizumcheckout_Support() );
				}
			);
		}
		if ( WCRed()->is_gateway_enabled( 'inespayredsys' ) ) {
			require_once REDSYS_PLUGIN_PATH_P . 'includes/blocks/class-wc-gateway-inespay-support.php';
			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_Gateway_Inespayredsys_Support() );
				}
			);
		}
	}
}
add_action( 'woocommerce_blocks_loaded', 'woocommerce_gateway_redsys_block_support' );
