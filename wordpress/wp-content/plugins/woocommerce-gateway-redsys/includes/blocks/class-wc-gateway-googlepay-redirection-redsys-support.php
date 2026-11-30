<?php
/**
 * Class WC_Gateway_GooglePay_Redirection_Redsys_Support
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Payments Method Blocks integration
 *
 * @since 1.0.3
 */
final class WC_Gateway_GooglePay_Redirection_Redsys_Support extends AbstractPaymentMethodType {

	/**
	 * The gateway instance.
	 *
	 * @var WC_Gateway_GooglePay_Redirection_Redsys
	 */
	private $gateway;

	/**
	 * Payment method name/id/slug.
	 *
	 * @var string
	 */
	protected $name = 'googlepayredirecredsys';

	/**
	 * Initializes the payment method type.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_googlepayredirecredsys_settings', array() );
	}

	/**
	 * Returns if this payment method should be active. If false, the scripts will not be enqueued.
	 *
	 * @return boolean
	 */
	public function is_active() {
		return WCRed()->is_gateway_enabled( 'googlepayredirecredsys' );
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
			'wc-googlepayredirecredsys-payments-blocks',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-googlepayredirecredsys-payments-blocks', 'woocommerce-redsys', REDSYS_PLUGIN_PATH_P . 'languages/' );
		}

		return array( 'wc-googlepayredirecredsys-payments-blocks' );
	}

	/**
	 * Returns an array of key=>value pairs of data made available to the payment methods script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'googlepayredirecredsys' ) ) ) {
			$logo_url = WCRed()->get_redsys_option( 'logo', 'googlepayredirecredsys' );
			$icon     = apply_filters( 'woocommerce_googlepayredirecredsys_icon', $logo_url );
		} else {
			$icon = apply_filters( 'woocommerce_googlepayredirecredsys_icon', REDSYS_PLUGIN_URL_P . 'assets/images/GPay.svg' );
		}
		if ( '' === $icon ) {
			$icon = false;
		}
		return array(
			'enabled'           => $this->is_active(),
			'title'             => WCRed()->get_redsys_option( 'title', 'googlepayredirecredsys' ),
			'description'       => WCRed()->get_redsys_option( 'description', 'googlepayredirecredsys' ),
			'logodisplayoption' => get_option( 'redsys_logo_display_option', 'right' ), // left", right, afterText, iconOnly.
			'icon'              => $icon,
			'supports'          => array(
				'products',
				'refunds',
				'subscriptions',
				'multiple_subscriptions',
				'subscription_cancellation',
				'subscription_suspension',
				'subscription_reactivation',
				'subscription_amount_changes',
				'subscription_date_changes',
				'yith_subscriptions',
				'yith_subscriptions_scheduling',
				'yith_subscriptions_pause',
				'yith_subscriptions_multiple',
				'yith_subscriptions_payment_date',
				'yith_subscriptions_recurring_amount',
				'redsys_token_r',
			),
		);
	}
}
