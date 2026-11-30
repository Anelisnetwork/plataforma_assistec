<?php
/**
 * WC_Gateway_Inespayredsys_Support class file.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Payments Method Blocks integration for Inespay.
 *
 * @since 27.1.x
 */
final class WC_Gateway_Inespayredsys_Support extends AbstractPaymentMethodType {

	/**
	 * Payment method name/id/slug.
	 *
	 * @var string
	 */
	protected $name = 'inespayredsys';

	/**
	 * Initializes the payment method type.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_inespayredsys_settings', array() );
	}

	/**
	 * Returns if this payment method should be active. If false, the scripts will not be enqueued.
	 *
	 * @return boolean
	 */
	public function is_active() {
		if ( ! WCRed()->is_gateway_enabled( 'inespayredsys' ) ) {
			return false;
		}

		$allowed  = array( 'ES', 'PT', 'IT' );
		$customer = WC()->customer;
		$billing  = $customer ? $customer->get_billing_country() : '';
		$shipping = $customer ? $customer->get_shipping_country() : '';
		$country  = $shipping ? $shipping : $billing;

		if ( empty( $country ) ) {
			$base    = wc_get_base_location();
			$country = isset( $base['country'] ) ? $base['country'] : '';
		}

		return in_array( strtoupper( $country ), $allowed, true );
	}

	/**
	 * Returns an array of scripts/handles to be registered for this payment method.
	 *
	 * @return array
	 */
	public function get_payment_method_script_handles() {
		$script_path       = 'assets/js/frontend/blocks.js';
		$script_asset_path = REDSYS_PLUGIN_PATH_P . 'assets/js/frontend/blocks.asset.php';
		$script_asset      = file_exists( $script_asset_path )
			? require $script_asset_path
			: array(
				'dependencies' => array(),
				'version'      => REDSYS_VERSION,
			);
		$script_url        = REDSYS_PLUGIN_URL_P . $script_path;

		wp_register_script(
			'wc-inespayredsys-payments-blocks',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-inespayredsys-payments-blocks', 'woocommerce-redsys', REDSYS_PLUGIN_PATH_P . 'languages/' );
		}

		return array( 'wc-inespayredsys-payments-blocks' );
	}

	/**
	 * Returns an array of key=>value pairs of data made available to the payment methods script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'inespayredsys' ) ) ) {
			$logo_url = WCRed()->get_redsys_option( 'logo', 'inespayredsys' );
			$icon     = apply_filters( 'woocommerce_inespayredsys_icon', $logo_url );
		} else {
			$icon = apply_filters( 'woocommerce_inespayredsys_icon', REDSYS_PLUGIN_URL_P . 'assets/images/inespay.svg' );
		}

		if ( '' === $icon ) {
			$icon = false;
		}

		return array(
			'enabled'           => $this->is_active(),
			'title'             => WCRed()->get_redsys_option( 'title', 'inespayredsys' ),
			'description'       => WCRed()->get_redsys_option( 'description', 'inespayredsys' ),
			'logodisplayoption' => get_option( 'redsys_logo_display_option', 'right' ),
			'icon'              => $icon,
			'supports'          => array(
				'products',
				'refunds',
				'subscriptions',
				'multiple_subscriptions',
				'yith_subscriptions',
				'yith_subscriptions_multiple',
				'yith_subscriptions_scheduling',
				'yith_subscriptions_payment_date',
				'yith_subscriptions_recurring_amount',
			),
		);
	}
}
