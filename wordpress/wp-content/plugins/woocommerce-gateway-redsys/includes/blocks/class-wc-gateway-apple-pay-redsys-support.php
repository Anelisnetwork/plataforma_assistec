<?php
/**
 * Apple Pay support for WooCommerce Blocks.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Apple Pay Redsys Support Blocks integration
 *
 * @since 1.0.3
 */
final class WC_Gateway_Apple_Pay_Redsys_Support extends AbstractPaymentMethodType {

	/**
	 * Redsys Apple Pay specific options.
	 */
	/**
	 * Google Merchant ID for Apple Pay Redsys.
	 *
	 * @var string
	 */
	private $g_merchant_id;

	/**
	 * XPay type for Apple Pay Redsys.
	 *
	 * @var string
	 */
	private $ds_xpay_type;

	/**
	 * XPay origin for Apple Pay Redsys.
	 *
	 * @var string
	 */
	private $ds_xpay_origen;

	/**
	 * Merchant terminal for Apple Pay Redsys.
	 *
	 * @var string
	 */
	private $dsmerchantterminal;
	/**
	 * Terminal type (mixed/secure).
	 *
	 * @var string
	 */
	private $terminaltype;
	/**
	 * Debug mode for Apple Pay Redsys.
	 *
	 * @var string
	 */
	private $debug;

	/**
	 * The gateway instance.
	 *
	 * @var WC_Gateway_Apple_Pay_Checkout
	 */
	private $gateway;

	/**
	 * Payment method name/id/slug.
	 *
	 * @var string
	 */
	protected $name = 'applepayredsys';

	/**
	 * Liveurl for Redsys.
	 *
	 * @var string
	 */
	private $liveurl;

	/**
	 * Testurl for Redsys.
	 *
	 * @var string
	 */
	private $testurl;

	/**
	 * Customer for Redsys.
	 *
	 * @var string
	 */
	private $customer;


	/**
	 * Contruct the payment method type.
	 */
	public function __construct() {
		$this->settings = get_option( 'woocommerce_applepayredsys_settings', array() );
		// Register AJAX for getting available shipping methods (Apple Pay specific).
		add_action( 'wp_ajax_redsys_applepay_get_shipping_methods', array( __CLASS__, 'get_available_shipping_methods' ) );
		add_action( 'wp_ajax_nopriv_redsys_applepay_get_shipping_methods', array( __CLASS__, 'get_available_shipping_methods' ) );
		// Register AJAX for saving selected shipping method in order.
		add_action( 'wp_ajax_redsys_save_shipping_method_applepay', array( __CLASS__, 'redsys_save_shipping_method_applepay' ) );
		add_action( 'wp_ajax_nopriv_redsys_save_shipping_method_applepay', array( __CLASS__, 'redsys_save_shipping_method_applepay' ) );
		// Register AJAX for processing Apple Pay payment with Redsys.
		add_action( 'wp_ajax_process_payment_applepay_redsys', array( $this, 'process_payment_applepay_redsys' ) );
		add_action( 'wp_ajax_nopriv_process_payment_applepay_redsys', array( $this, 'process_payment_applepay_redsys' ) );

		// Load Redsys Apple Pay options.
		$this->g_merchant_id      = WCRed()->get_redsys_option( 'g_merchant_id', 'applepayredsys' );
		$this->ds_xpay_type       = 'Apple';
		$this->ds_xpay_origen     = 'WEB';
		$this->customer           = WCRed()->get_redsys_option( 'customer', 'applepayredsys' );
		$this->dsmerchantterminal = WCRed()->get_redsys_option( 'terminal', 'applepayredsys' );
		$this->terminaltype       = WCRed()->get_redsys_option( 'terminaltype', 'applepayredsys' );
		$this->debug              = WCRed()->get_redsys_option( 'debug', 'applepayredsys' );
		$this->liveurl            = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->testurl            = 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';
	}
	/**
	 * Initialize the payment method type.
	 */
	public function initialize() {
		// empty.
	}

	/**
	 * Returns if this payment method should be active. If false, the scripts will not be enqueued.
	 *
	 * @return boolean
	 */
	public function is_active() {
		return WCRed()->is_gateway_enabled( 'applepayredsys' );
	}

	/**
	 * Whether the current terminal is configured as secure.
	 *
	 * @return bool
	 */
	private function is_secure_terminal() {
		$terminal_type = empty( $this->terminaltype ) ? 'mixed' : strtolower( $this->terminaltype );

		return 'secure' === $terminal_type;
	}

	/**
	 * Get a stable signature for the current cart contents.
	 *
	 * This signature must NOT change when totals/taxes change (shipping address/method),
	 * otherwise the Apple Pay (Blocks) Cart flow may create multiple draft orders and
	 * user data (billing/shipping) can end up saved on a different order than the one paid.
	 *
	 * @return string
	 */
	private static function get_cart_contents_signature() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return '';
		}

		$signature_data = array();

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$variation = array();
			if ( isset( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) {
				$variation = $cart_item['variation'];
				ksort( $variation );
			}

			$signature_data[ (string) $cart_item_key ] = array(
				'product_id'   => isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0,
				'variation_id' => isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0,
				'quantity'     => isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 0,
				'variation'    => $variation,
			);
		}

		ksort( $signature_data );

		if ( empty( $signature_data ) ) {
			return '';
		}

		return md5( wp_json_encode( $signature_data ) );
	}

	/**
	 * Ensure a customer exists for subscription orders.
	 *
	 * Subscriptions require a user account to store the recurring Redsys token (R).
	 *
	 * @param WC_Order $order Order.
	 *
	 * @return int User ID (0 on failure).
	 */
	private function maybe_ensure_subscription_customer( $order ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return 0;
		}

		$order_id = $order->get_id();
		if ( ! WCRed()->order_contains_subscription( $order_id ) ) {
			return (int) $order->get_customer_id();
		}

		$current_customer_id = (int) $order->get_customer_id();
		if ( $current_customer_id > 0 ) {
			return $current_customer_id;
		}

		if ( ! $this->is_account_creation_allowed() ) {
			return 0;
		}

		$billing_email = $order->get_billing_email();
		if ( empty( $billing_email ) ) {
			$billing_email = (string) $order->get_meta( '_billing_email', true );
		}
		$billing_email = sanitize_email( $billing_email );

		if ( empty( $billing_email ) ) {
			return 0;
		}

		$user = get_user_by( 'email', $billing_email );
		if ( $user && ! empty( $user->ID ) ) {
			$order->set_customer_id( (int) $user->ID );
			$order->update_meta_data( '_customer_user', (int) $user->ID );
			$order->save();
			return (int) $user->ID;
		}

		$username_base = sanitize_user( current( explode( '@', $billing_email ) ) );
		$username      = $username_base;
		$i             = 1;
		while ( username_exists( $username ) ) {
			$username = $username_base . $i;
			++$i;
		}

		$password = wp_generate_password( 12, false );
		$user_id  = wp_create_user( $username, $password, $billing_email );
		if ( is_wp_error( $user_id ) ) {
			return 0;
		}

		$user_id = (int) $user_id;

		$order->set_customer_id( $user_id );
		$order->update_meta_data( '_customer_user', $user_id );
		$order->save();

		update_user_meta( $user_id, 'first_name', $order->get_billing_first_name() );
		update_user_meta( $user_id, 'last_name', $order->get_billing_last_name() );
		update_user_meta( $user_id, 'billing_first_name', $order->get_billing_first_name() );
		update_user_meta( $user_id, 'billing_last_name', $order->get_billing_last_name() );
		update_user_meta( $user_id, 'billing_email', $billing_email );
		update_user_meta( $user_id, 'billing_phone', $order->get_billing_phone() );
		update_user_meta( $user_id, 'billing_address_1', $order->get_billing_address_1() );
		update_user_meta( $user_id, 'billing_address_2', $order->get_billing_address_2() );
		update_user_meta( $user_id, 'billing_city', $order->get_billing_city() );
		update_user_meta( $user_id, 'billing_postcode', $order->get_billing_postcode() );
		update_user_meta( $user_id, 'billing_country', $order->get_billing_country() );
		update_user_meta( $user_id, 'billing_state', $order->get_billing_state() );
		update_user_meta( $user_id, 'shipping_first_name', $order->get_shipping_first_name() );
		update_user_meta( $user_id, 'shipping_last_name', $order->get_shipping_last_name() );
		update_user_meta( $user_id, 'shipping_phone', is_callable( array( $order, 'get_shipping_phone' ) ) ? $order->get_shipping_phone() : '' );
		update_user_meta( $user_id, 'shipping_address_1', $order->get_shipping_address_1() );
		update_user_meta( $user_id, 'shipping_address_2', $order->get_shipping_address_2() );
		update_user_meta( $user_id, 'shipping_city', $order->get_shipping_city() );
		update_user_meta( $user_id, 'shipping_postcode', $order->get_shipping_postcode() );
		update_user_meta( $user_id, 'shipping_country', $order->get_shipping_country() );
		update_user_meta( $user_id, 'shipping_state', $order->get_shipping_state() );

		return $user_id;
	}

	/**
	 * Check whether customer registration is enabled for checkout flows.
	 *
	 * @return bool
	 */
	private function is_account_creation_allowed() {
		$registration_enabled = 'yes' === get_option( 'woocommerce_enable_signup_and_login_from_checkout', 'no' );

		if ( function_exists( 'wc_registration_enabled' ) ) {
			$registration_enabled = $registration_enabled && wc_registration_enabled();
		}

		if ( function_exists( 'wc' ) && wc()->checkout() && is_callable( array( wc()->checkout(), 'is_registration_enabled' ) ) ) {
			$registration_enabled = $registration_enabled && wc()->checkout()->is_registration_enabled();
		}

		return (bool) apply_filters( 'wc_gateway_apple_pay_redsys_blocks_allow_account_creation', $registration_enabled );
	}

	/**
	 * Ensure subscription plugins can process the order in Blocks/Store API flows.
	 *
	 * Express flows can create/pay an order without going through the Store API checkout endpoint, so the hook
	 * `woocommerce_store_api_checkout_order_processed` may never run and subscription plugins may not create
	 * their subscription data.
	 *
	 * @param WC_Order $order Order.
	 *
	 * @return void
	 * @throws Exception When subscription creation fails (WooCommerce Subscriptions only).
	 */
	private function maybe_process_subscriptions_checkout( $order ) {
		static $processing = false;

		if ( $processing ) {
			return;
		}

		if ( ! ( $order instanceof WC_Order ) ) {
			return;
		}

		$order_id = $order->get_id();
		if ( ! WCRed()->order_contains_subscription( $order_id ) ) {
			return;
		}

		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->calculate_totals();
		}

		try {
			$processing = true;
			do_action( 'woocommerce_store_api_checkout_order_processed', $order );
		} catch ( Exception $e ) {
			$processing = false;
			throw $e;
		}

		$processing = false;

		// If WooCommerce Subscriptions is active, it should have created subscriptions at this point.
		if ( class_exists( 'WC_Subscriptions_Cart' ) && is_callable( array( 'WC_Subscriptions_Cart', 'cart_contains_subscription' ) ) && WC_Subscriptions_Cart::cart_contains_subscription() ) {
			$created = null;
			if ( function_exists( 'wcs_get_subscriptions_for_order' ) ) {
				$created = wcs_get_subscriptions_for_order( $order_id, array( 'order_type' => 'parent' ) );
			} elseif ( function_exists( 'wcs_order_contains_subscription' ) ) {
				$created = wcs_order_contains_subscription( $order_id );
			}

			if ( empty( $created ) ) {
				throw new Exception( 'WooCommerce Subscriptions did not create any subscriptions for the order.' );
			}
		}
	}

	/**
	 * Save Redsys recurring token (R) returned by Apple Pay / Redsys.
	 *
	 * @param WC_Order $order  Order.
	 * @param array    $params Redsys response params (decoded merchant parameters).
	 *
	 * @return void
	 */
	private function maybe_save_subscription_token_from_params( $order, $params ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return;
		}

		if ( ! WCRed()->order_contains_subscription( $order->get_id() ) ) {
			return;
		}

		if ( 'yes' === WCRed()->get_redsys_option( 'subsusetokensdisable', 'redsys' ) ) {
			return;
		}

		$user_id = $this->maybe_ensure_subscription_customer( $order );
		if ( $user_id <= 0 ) {
			return;
		}

		$identifier = $params['Ds_Merchant_Identifier'] ?? $params['DS_Merchant_Identifier'] ?? '';
		$identifier = is_string( $identifier ) ? trim( $identifier ) : '';
		if ( '' === $identifier || 'REQUIRED' === strtoupper( $identifier ) ) {
			return;
		}

		$expiry_date = (string) ( $params['Ds_ExpiryDate'] ?? $params['DS_ExpiryDate'] ?? '' );
		$card_brand  = (string) ( $params['Ds_Card_Brand'] ?? $params['DS_Card_Brand'] ?? '' );
		$number      = (string) ( $params['Ds_Card_Number'] ?? $params['DS_Card_Number'] ?? '' );
		$number2     = (string) ( $params['Ds_CardNumber'] ?? $params['DS_CardNumber'] ?? '' );
		$txnid       = (string) ( $params['Ds_Merchant_Cof_Txnid'] ?? $params['DS_Merchant_Cof_Txnid'] ?? '' );

		$card_brand   = WCRed()->get_card_brand( $card_brand );
		$last4        = WCRed()->get_last_four( $number, $number2 );
		$expiry_year  = '20' . substr( $expiry_date, 0, 2 );
		$expiry_month = substr( $expiry_date, -2 );

		if ( empty( $expiry_year ) || '20' === $expiry_year || '2020' === $expiry_year ) {
			$expiry_year  = '2099';
			$expiry_month = '12';
		}

		$token = new WC_Payment_Token_CC();
		$token->set_token( $identifier );
		$token->set_gateway_id( 'redsys' );
		$token->set_user_id( $user_id );
		$token->set_card_type( $card_brand );
		$token->set_last4( $last4 );
		$token->set_expiry_month( $expiry_month );
		$token->set_expiry_year( $expiry_year );
		$token->set_default( true );
		$token->save();

		$token_id = $token->get_id();
		if ( ! empty( $txnid ) && $token_id ) {
			WCRed()->set_txnid( $token_id, $txnid );
		}
		if ( $token_id ) {
			WCRed()->set_token_type( $token_id, 'R' );
		}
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
				'version'      => '1.2.0',
			);
		$script_url        = REDSYS_PLUGIN_URL_P . $script_path;

		// Apple Pay JS SDK (needed for ApplePaySession on the frontend; harmless if already loaded).
		if ( ! wp_script_is( 'redsys-external-applepay-js', 'registered' ) ) {
			wp_register_script(
				'redsys-external-applepay-js',
				'https://applepay.cdn-apple.com/jsapi/1.latest/apple-pay-sdk.js',
				array(),
				REDSYS_VERSION,
				true
			);
		}

		// Apple Pay Blocks helper script (defines onApplePayClicked used by the Blocks UI).
		if ( ! wp_script_is( 'redsys-applepayredsys-block', 'registered' ) ) {
			wp_register_script(
				'redsys-applepayredsys-block',
				esc_url( REDSYS_PLUGIN_URL_P ) . 'assets/js/applepay-redsys-block.min.js',
				array( 'jquery', 'redsys-external-applepay-js' ),
				REDSYS_VERSION,
				true
			);
		}

		$store_country = 'ES';
		if ( function_exists( 'wc_get_base_location' ) ) {
			$base_location = wc_get_base_location();
			if ( isset( $base_location['country'] ) && '' !== $base_location['country'] ) {
				$store_country = $base_location['country'];
			}
		}

		$cart_total = '0.00';
		if ( function_exists( 'WC' ) && WC()->cart ) {
			$total      = WC()->cart->get_total( 'edit' );
			$cart_total = number_format( (float) $total, 2, '.', '' );
		}

		wp_localize_script(
			'redsys-applepayredsys-block',
			'apple_redsys',
			array(
				'merchantId'      => (string) $this->g_merchant_id,
				'merchantName'    => (string) WCRed()->clean_data( WCRed()->get_redsys_option( 'commercename', 'applepayredsys' ) ),
				'url_site'        => get_site_url(),
				'countryCode'     => (string) $store_country,
				'currencyCode'    => get_woocommerce_currency(),
				'ajax_url'        => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'applepay_redsys_nonce' ),
				'cart_total'      => $cart_total,
				'virtual_product' => WCRed()->all_virtual_products() ? 'true' : 'false',
			)
		);

		wp_register_script(
			'wc-applepayredsys-payments-blocks',
			$script_url,
			array_merge( $script_asset['dependencies'], array( 'redsys-applepayredsys-block' ) ),
			$script_asset['version'],
			true
		);

		wp_localize_script(
			'wc-applepayredsys-payments-blocks',
			'applePayRedsysParams',
			array(
				'productosVirtuales' => WCRed()->all_virtual_products(),
				'nonce'              => wp_create_nonce( 'applepay_redsys_nonce' ),
				'terms_url'          => wc_get_page_permalink( 'terms' ),
				'acceptLabel'        => __( 'Accept', 'woocommerce-redsys' ),
				'cancelLabel'        => __( 'Cancel', 'woocommerce-redsys' ),
				'messageBeforePay'   => __( 'You must accept the terms and conditions before proceeding with Apple Pay.', 'woocommerce-redsys' ),
				'linkText'           => __( 'View Terms and Conditions', 'woocommerce-redsys' ),
			)
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-applepayredsys-payments-blocks', 'woocommerce-redsys', REDSYS_PLUGIN_PATH_P . 'languages/' );
		}

		return array( 'wc-applepayredsys-payments-blocks' );
	}

	/**
	 * Returns an array of key=>value pairs of data made available to the payment methods script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'applepayredsys' ) ) ) {
			$logo_url = WCRed()->get_redsys_option( 'logo', 'applepayredsys' );
			$icon     = apply_filters( 'woocommerce_applepayredsys_icon', $logo_url );
		} else {
			$icon = apply_filters( 'woocommerce_applepayredsys_icon', REDSYS_PLUGIN_URL_P . 'assets/images/apple-pay.svg' );
		}
		if ( '' === $icon ) {
			$icon = false;
		}
		$block_payment_type = WCRed()->get_redsys_option( 'blockpaymenttype', 'applepayredsys' );
		$is_subscription    = $this->cart_contains_subscription();
		$button_type        = $is_subscription ? 'subscribe' : 'buy';
		$locale             = str_replace( '_', '-', get_locale() );

		return array(
			'enabled'          => $this->is_active(),
			'title'            => WCRed()->get_redsys_option( 'title', 'applepayredsys' ),
			'description'      => WCRed()->get_redsys_option( 'description', 'applepayredsys' ),
			'icon'             => $icon,
			'blockPaymentType' => $block_payment_type ? $block_payment_type : 'express',
			'isSubscription'   => $is_subscription,
			'buttonType'       => $button_type,
			'locale'           => $locale,
			'supports'         => array(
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

	/**
	 * Check if the cart contains a subscription product.
	 *
	 * @return bool
	 */
	private function cart_contains_subscription() {
		if ( ! WC()->cart ) {
			return false;
		}

		// WooCommerce Subscriptions.
		if ( class_exists( 'WC_Subscriptions_Cart' ) && WC_Subscriptions_Cart::cart_contains_subscription() ) {
			return true;
		}

		// YITH Subscriptions.
		if ( function_exists( 'YITH_WC_Subscription' ) ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				$product = wc_get_product( $cart_item['product_id'] );
				if ( $product && 'yes' === $product->get_meta( '_ywsbs_subscription' ) ) {
					return true;
				}
			}
		}

		// SUMO Subscriptions.
		if ( function_exists( 'sumo_is_subscription_product' ) ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( sumo_is_subscription_product( $cart_item['product_id'] ) ) {
					return true;
				}
			}
		}

		// Subscriptions for WooCommerce (WP Swings).
		if ( function_exists( 'wps_sfw_check_product_is_subscription' ) ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( wps_sfw_check_product_is_subscription( $cart_item['product_id'] ) ) {
					return true;
				}
			}
		}

		// Advanced Subscriptions for WooCommerce.
		if ( function_exists( 'aswc_cart_has_subscription_product' ) && aswc_cart_has_subscription_product() ) {
			return true;
		}

		return false;
	}
	/**
	 * Get available shipping methods for a given address.
	 *
	 * @return void
	 */
	public static function get_available_shipping_methods() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

		$nonce_valid = ! empty( $nonce ) && wp_verify_nonce( $nonce, 'applepay_redsys_nonce' );
		if ( ! $nonce_valid ) {
			WCRed()->log( 'applepayredsys', '== Error de nonce en get_available_shipping_methods (se continúa para no romper el checkout). POST: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		// Ensure WooCommerce cart is loaded in AJAX context.
		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		// Guard: WooCommerce must be ready.
		if ( ! function_exists( 'WC' ) || ! WC()->customer || ! WC()->cart ) {
			WCRed()->log( 'applepayredsys', '== Error: WooCommerce not ready in get_available_shipping_methods ==' );
			wp_send_json_error( 'WooCommerce not ready.' );
			wp_die();
		}

		// Log inicial para depuración.
		WCRed()->log( 'applepayredsys', '== Iniciando cálculo de métodos de envío ==' );
		WCRed()->log( 'applepayredsys', 'POST completo: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$country   = isset( $_POST['country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country'] ) ) ) : '';
		$state_raw = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
		$states    = WC()->countries->get_states( $country );
		$state     = is_array( $states ) ? array_search( $state_raw, $states, true ) : false;
		if ( false === $state ) {
			$state = $state_raw; // fallback si no se encuentra el código.
		}
		$city     = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
		$postcode = isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '';

		// Log de dirección recibida.
		WCRed()->log( 'applepayredsys', "Dirección recibida: Country: {$country}, State: {$state}, City: {$city}, Postcode: {$postcode}" );

		// Establecer la localización del cliente y calcular métodos de envío disponibles.
		WC()->customer->set_location( $country, $state, $postcode, $city );
		WC()->customer->set_shipping_location( $country, $state, $postcode, $city );
		WC()->customer->set_calculated_shipping( true );
		WC()->customer->save();

		WC()->cart->calculate_shipping();
		WC()->cart->calculate_totals();

		$shipping_packages = WC()->shipping()->get_packages();
		$available_methods = array();

		if ( ! empty( $shipping_packages ) && ! empty( $shipping_packages[0]['rates'] ) ) {
			WCRed()->log( 'applepayredsys', 'Paquetes de envío: ' . print_r( $shipping_packages, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			foreach ( $shipping_packages[0]['rates'] as $rate_id => $rate ) {
				$available_methods[] = array(
					'id'     => $rate_id,
					'label'  => $rate->get_label(),
					'cost'   => wc_format_decimal( $rate->get_cost(), 2 ),
					'detail' => wp_strip_all_tags( $rate->get_label() ),
				);
				WCRed()->log( 'applepayredsys', "Método de envío agregado: {$rate_id} - {$rate->get_label()}" );
			}
		}

		// Log de métodos de envío disponibles.
		WCRed()->log( 'applepayredsys', 'Métodos de envío disponibles: ' . print_r( $available_methods, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$total = wc_format_decimal( WC()->cart->get_total( 'edit' ), 2 );

		if ( ! empty( $available_methods ) ) {
			wp_send_json_success(
				array(
					'shipping_methods' => $available_methods,
					'total'            => $total,
					'shipping_options' => array_map(
						function ( $method ) {
							return array(
								'label'      => $method['label'],
								'amount'     => number_format( (float) $method['cost'], 2, '.', '' ),
								'identifier' => 'shipping_method_' . $method['id'],
							);
						},
						$available_methods
					),
				)
			);
		} else {
			WCRed()->log( 'applepayredsys', '== No se encontraron métodos de envío disponibles para esta dirección ==' );
			WCRed()->log( 'applepayredsys', 'Paquetes de envío obtenidos: ' . print_r( $shipping_packages, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			wp_send_json_error( 'No se encontraron métodos de envío disponibles para esta dirección.' );
		}

		wp_die();
	}
	/**
	 * Save the selected shipping method for Apple Pay and update the order.
	 *
	 * @return void
	 */
	public static function redsys_save_shipping_method_applepay() {

		// Verificar el nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'applepay_redsys_nonce' ) ) {
			WCRed()->log( 'applepayredsys', '== Error: Nonce no verificado o no existe ==' );
			wp_send_json_error( 'Nonce verification failed.' );
			wp_die();
		}

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		WCRed()->log( 'applepayredsys', '== Iniciando redsys_save_shipping_method_applepay() ==' );
		WCRed()->log( 'applepayredsys', 'Datos recibidos: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Obtener y sanitizar los datos del método de envío.
		$order_id           = isset( $_POST['order_id'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) ) : 0;
		$shipping_method_id = isset( $_POST['shipping_method_id'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method_id'] ) ) : '';
		$shipping_label     = isset( $_POST['shipping_label'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_label'] ) ) : '';
		$shipping_cost      = isset( $_POST['shipping_cost'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['shipping_cost'] ) ) ) : 0;

		WCRed()->log( 'applepayredsys', "Order ID: $order_id, Shipping Method ID: $shipping_method_id, Label: $shipping_label, Cost: $shipping_cost" );

		$order_id_request = (int) $order_id;

		// Cart (Blocks) context: the JS may not know the draft order id yet (order_id=0),
		// but WooCommerce may already have created a Store API draft order in session.
		// If so, update that draft order too so Redsys amount matches Apple Pay authorization.
		if ( 0 === $order_id_request && function_exists( 'WC' ) && WC()->session ) {
			$store_api_draft_order_id = absint( WC()->session->get( 'store_api_draft_order', 0 ) );
			if ( $store_api_draft_order_id > 0 ) {
				$maybe_order = wc_get_order( $store_api_draft_order_id );
				if (
					$maybe_order instanceof WC_Order &&
					! $maybe_order->is_paid() &&
					( $maybe_order->has_status( 'checkout-draft' ) || $maybe_order->needs_payment() )
				) {
					$order_id = $store_api_draft_order_id;
					WCRed()->log( 'applepayredsys', 'Order ID resolved from Store API draft order session: ' . $order_id );
				}
			}

			// Fallback to our own session key used by Apple Pay express flows.
			if ( 0 === (int) $order_id ) {
				$session_key = 'redsys_applepay_express_order';
				$stored      = WC()->session->get( $session_key );
				$stored_id   = 0;
				if ( is_array( $stored ) ) {
					$stored_id = isset( $stored['order_id'] ) ? absint( $stored['order_id'] ) : 0;
				} elseif ( is_numeric( $stored ) ) {
					$stored_id = absint( $stored );
				}

				if ( $stored_id > 0 ) {
					$maybe_order = wc_get_order( $stored_id );
					if (
						$maybe_order instanceof WC_Order &&
						! $maybe_order->is_paid() &&
						( $maybe_order->has_status( 'checkout-draft' ) || $maybe_order->needs_payment() )
					) {
						$order_id = $stored_id;
						WCRed()->log( 'applepayredsys', 'Order ID resolved from session: ' . $order_id );
					}
				}
			}
		}

		// Always persist the chosen shipping method in session and recalculate cart totals.
		if ( function_exists( 'WC' ) && WC()->session ) {
			if ( ! empty( $shipping_method_id ) && false !== strpos( $shipping_method_id, ':' ) ) {
				WC()->session->set( 'chosen_shipping_methods', array( $shipping_method_id ) );
			}
		}

		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->calculate_shipping();
			WC()->cart->calculate_totals();
		}

		// Cart (Blocks) context without a draft order: return updated cart total only.
		if ( 0 === $order_id_request && 0 === (int) $order_id ) {
			$total = function_exists( 'WC' ) && WC()->cart ? wc_format_decimal( WC()->cart->get_total( 'edit' ), 2 ) : wc_format_decimal( 0, 2 );

			wp_send_json_success(
				array(
					'message' => 'Shipping method updated successfully.',
					'total'   => $total,
				)
			);
			wp_die();
		}

		// Obtener el objeto del pedido.
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			WCRed()->log( 'applepayredsys', '== Error: Pedido no encontrado para ID: ' . $order_id );
			wp_send_json_error( 'Invalid Order.' );
			wp_die();
		}
		WCRed()->log( 'applepayredsys', 'Pedido encontrado: ' . $order_id );

		// Verificar que el método de envío tiene el formato correcto.
		if ( strpos( $shipping_method_id, ':' ) === false ) {
			WCRed()->log( 'applepayredsys', '== Error: Formato de método de envío incorrecto ==' );
			wp_send_json_error( 'Invalid Shipping Method format.' );
			wp_die();
		}

		// Eliminar métodos de envío existentes para evitar duplicados.
		foreach ( $order->get_items( 'shipping' ) as $item_id => $existing_item ) {
			$order->remove_item( $item_id );
		}

		list( $method, $instance_id ) = explode( ':', $shipping_method_id, 2 );
		$instance_id                  = absint( $instance_id );

		$rate = null;
		if ( function_exists( 'WC' ) && WC()->cart && WC()->shipping() ) {
			WC()->cart->calculate_shipping();
			$shipping_packages = WC()->shipping()->get_packages();
			foreach ( $shipping_packages as $package ) {
				if ( isset( $package['rates'][ $shipping_method_id ] ) ) {
					$rate = $package['rates'][ $shipping_method_id ];
					break;
				}
			}
		}

		// Crear el objeto del método de envío en el pedido (preferentemente usando el rate real de WooCommerce).
		$item = new WC_Order_Item_Shipping();
		if ( $rate instanceof WC_Shipping_Rate ) {
			$item->set_shipping_rate( $rate );
		} else {
			$item->set_method_title( $shipping_label );
			$item->set_method_id( $method );
			$item->set_instance_id( $instance_id );
			$item->set_total( $shipping_cost );
		}

		$order->add_item( $item );
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'chosen_shipping_methods', array( $shipping_method_id ) );
		}
		$order->calculate_totals();
		$order->save();

		WCRed()->log( 'applepayredsys', 'Método de envío guardado correctamente en el pedido.' );

		wp_send_json_success(
			array(
				'message' => 'Shipping method updated successfully.',
				'total'   => wc_format_decimal( $order->get_total(), 2 ),
			)
		);
		wp_die();
	}
	/**
	 * Process Apple Pay payment for Redsys.
	 *
	 * @return void
	 */
	/**
	 * Process Apple Pay payment for Redsys via AJAX.
	 *
	 * @return void
	 */
	public function process_payment_applepay_redsys() {
		WCRed()->log( 'applepayredsys', '== Iniciando process_payment_applepay_redsys() ==' );
		// Debug incoming POST (keep in dev only).
		WCRed()->log( 'applepayredsys', 'Datos recibidos: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Verify nonce (AJAX request).
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'applepay_redsys_nonce' ) ) {
			WCRed()->log( 'applepayredsys', '== Error: Nonce no verificado o no existe ==' );
			wp_send_json_error( 'Nonce verification failed.' );
		}

		// Ensure the WooCommerce session reflects Apple Pay as the chosen method (Blocks/Express flows).
		if ( function_exists( 'WC' ) && isset( WC()->session ) && method_exists( WC()->session, 'set' ) ) {
			WC()->session->set( 'chosen_payment_method', 'applepayredsys' );
		}

		// Sanitize and validate order id.
		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;

		// Cart (Blocks) context: there is no draft order yet. Reuse/create one from the current cart and store it in session.
		$session_key = 'redsys_applepay_express_order';
		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		// Prefer the Store API draft order (Blocks) if it exists in session.
		if ( 0 === $order_id && function_exists( 'WC' ) && WC()->session ) {
			$store_api_draft_order_id = absint( WC()->session->get( 'store_api_draft_order', 0 ) );
			if ( $store_api_draft_order_id > 0 ) {
				$maybe_order = wc_get_order( $store_api_draft_order_id );
				if (
					$maybe_order instanceof WC_Order &&
					! $maybe_order->is_paid() &&
					( $maybe_order->has_status( 'checkout-draft' ) || $maybe_order->needs_payment() )
				) {
					$order_id = $store_api_draft_order_id;
					WCRed()->log( 'applepayredsys', 'Order ID loaded from Store API draft order session: ' . $order_id );
				}
			}
		}

		if ( 0 === $order_id && function_exists( 'WC' ) && WC()->session ) {
			$current_signature = self::get_cart_contents_signature();
			$current_hash      = function_exists( 'WC' ) && WC()->cart && is_callable( array( WC()->cart, 'get_cart_hash' ) ) ? (string) WC()->cart->get_cart_hash() : '';

			$stored = WC()->session->get( $session_key );
			if ( is_array( $stored ) ) {
				$stored_order_id = isset( $stored['order_id'] ) ? absint( $stored['order_id'] ) : 0;
				$stored_hash     = isset( $stored['cart_hash'] ) ? (string) $stored['cart_hash'] : '';
				$stored_sig      = isset( $stored['cart_signature'] ) ? (string) $stored['cart_signature'] : '';

				$signature_matches = '' !== $stored_sig && '' !== $current_signature && hash_equals( $stored_sig, $current_signature );
				$hash_matches      = '' !== $stored_hash && '' !== $current_hash && hash_equals( $stored_hash, $current_hash );

				if ( $stored_order_id > 0 && ( $signature_matches || $hash_matches ) ) {
					$maybe_order = wc_get_order( $stored_order_id );
					if ( $maybe_order instanceof WC_Order && ! $maybe_order->is_paid() ) {
						$order_id = $stored_order_id;
						WCRed()->log( 'applepayredsys', 'Order ID loaded from session: ' . $order_id );
					}
				}
			} elseif ( is_numeric( $stored ) ) {
				$stored_order_id = absint( $stored );
				if ( $stored_order_id > 0 ) {
					$maybe_order = wc_get_order( $stored_order_id );
					if ( $maybe_order instanceof WC_Order && ! $maybe_order->is_paid() ) {
						$order_id = $stored_order_id;
						WCRed()->log( 'applepayredsys', 'Order ID loaded from session (legacy): ' . $order_id );
					}
				}
			}
		}

		if ( 0 === $order_id ) {
			if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
				WCRed()->log( 'applepayredsys', '== Error: No order_id provided and cart is empty ==' );
				wp_send_json_error( 'Empty cart.' );
			}

			try {
				$checkout = WC()->checkout();
				if ( $checkout && is_callable( array( $checkout, 'create_order' ) ) ) {
					$maybe_order_id = $checkout->create_order( array() );
					if ( is_wp_error( $maybe_order_id ) ) {
						WCRed()->log( 'applepayredsys', 'Error creating order from cart: ' . $maybe_order_id->get_error_message() );
						wp_send_json_error( 'Could not create order.' );
					}
					$order_id = absint( $maybe_order_id );
				}
			} catch ( Exception $e ) {
				WCRed()->log( 'applepayredsys', 'Exception creating order from cart: ' . $e->getMessage() );
				wp_send_json_error( 'Could not create order.' );
			}

			if ( $order_id && function_exists( 'WC' ) && WC()->session && WC()->cart && is_callable( array( WC()->cart, 'get_cart_hash' ) ) ) {
				$cart_signature = self::get_cart_contents_signature();

				WC()->session->set( 'store_api_draft_order', $order_id );
				WC()->session->set(
					$session_key,
					array(
						'order_id'       => $order_id,
						'cart_hash'      => (string) WC()->cart->get_cart_hash(),
						'cart_signature' => $cart_signature,
						'created_at'     => time(),
					)
				);
				WCRed()->log( 'applepayredsys', 'Order ID stored in session: ' . $order_id );
			}
		}

		if ( 0 === $order_id ) {
			WCRed()->log( 'applepayredsys', '== Error: ID del pedido no válido ==' );
			wp_send_json_error( 'Invalid Order ID.' );
		}

		// Load order.
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			WCRed()->log( 'applepayredsys', '== Error: Pedido no encontrado para ID: ' . $order_id );
			wp_send_json_error( 'Invalid Order.' );
		}

		// Ensure the order status can be paid via the standard pay page when using redirect flows.
		if ( $order->has_status( 'checkout-draft' ) ) {
			$order->set_status( 'pending' );
			$order->save();
			WCRed()->log( 'applepayredsys', 'Order status updated from checkout-draft to pending for payment.' );
		}

		// Read and sanitize inputs.
		$reference_redsys_raw = isset( $_POST['apple-referencia-redsys'] ) ? sanitize_text_field( wp_unslash( $_POST['apple-referencia-redsys'] ) ) : '';
		$reference_redsys     = is_scalar( $reference_redsys_raw ) ? $reference_redsys_raw : '';
		$token_redsys_raw     = isset( $_POST['apple-token-redsys'] ) ? wc_clean( wp_unslash( $_POST['apple-token-redsys'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		/**
		 * Sanitize token (array or string) safely.
		 *
		 * - Apple Pay token arrives as an array with keys: data, signature, header, version.
		 * - We recursively sanitize with wc_clean() (handles arrays/strings).
		 * - Then store as JSON string for consistency.
		 */
		if ( is_array( $token_redsys_raw ) ) {
			$token_redsys = wp_json_encode( $token_redsys_raw );
		} elseif ( is_string( $token_redsys_raw ) && '' !== $token_redsys_raw ) {
			// Some implementations might send a JSON string already.
			// Try to decode -> sanitize -> re-encode to ensure consistency.
			$decoded = json_decode( $token_redsys_raw, true );
			if ( is_array( $decoded ) ) {
				$token_redsys = wp_json_encode( wc_clean( $decoded ) );
			} else {
				// Fallback: sanitize as text (least ideal, but prevents empty token on malformed payload).
				$token_redsys = sanitize_text_field( $token_redsys_raw );
			}
		} else {
			$token_redsys = '';
		}

		// Log token presence for debugging (do not log full token in production).
		WCRed()->log( 'applepayredsys', '$token_redsys length: ' . (string) strlen( (string) $token_redsys ) );
		WCRed()->log( 'applepayredsys', '$reference_redsys: ' . $reference_redsys );

		// Basic validation: require token + reference.
		if ( '' === $token_redsys ) {
			WCRed()->log( 'applepayredsys', '== Error: Apple Pay token vacío o inválido ==' );
			wp_send_json_error( 'Empty or invalid Apple Pay token.' );
		}

		// Persist payment method and meta using HPOS-safe APIs.
		$gateway_title = __( 'Apple Pay', 'woocommerce-redsys' );
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			$gateways = WC()->payment_gateways()->payment_gateways();
			if ( isset( $gateways['applepayredsys'] ) ) {
				$order->set_payment_method( $gateways['applepayredsys'] );
				if ( is_callable( array( $gateways['applepayredsys'], 'get_title' ) ) ) {
					$gateway_title = (string) $gateways['applepayredsys']->get_title();
				}
			} else {
				$order->set_payment_method( 'applepayredsys' );
			}
		} else {
			$order->set_payment_method( 'applepayredsys' );
		}

		if ( is_callable( array( $order, 'set_payment_method_title' ) ) ) {
			$order->set_payment_method_title( $gateway_title );
		}

		$order->update_meta_data( '_apple_token_redsys', $token_redsys );
		$order->update_meta_data( '_apple_referencia_redsys', $reference_redsys );
		$order->save();

		// Save Express custom fields (DNI, user type, etc.) BEFORE calculating totals
		// so Autonomos can apply IRPF based on the user type.
		if ( function_exists( 'redsys_express_custom_fields' ) ) {
			redsys_express_custom_fields()->save_express_fields_to_order( $order, 'applepayredsys' );
		}

		// In the Blocks/express flow the shipping method is chosen before the order
		// exists, so it may only live in the cart session and never reach the order.
		// Re-apply it here; otherwise calculate_totals() below would drop the shipping
		// cost and Redsys would be charged just for the products (amount mismatch with
		// what the customer authorized in the Apple Pay sheet).
		self::ensure_order_has_shipping( $order );

		// IRPF debug: log order state before calculate_totals.
		WCRed()->log( 'applepayredsys', 'IRPF DEBUG: billing_country=' . $order->get_billing_country() );
		WCRed()->log( 'applepayredsys', 'IRPF DEBUG: _billing_user_type=' . $order->get_meta( '_billing_user_type', true ) );
		WCRed()->log( 'applepayredsys', 'IRPF DEBUG: _wc_billing/autonomos/billing_user_type=' . $order->get_meta( '_wc_billing/autonomos/billing_user_type', true ) );
		WCRed()->log( 'applepayredsys', 'IRPF DEBUG: order total BEFORE calculate_totals=' . $order->get_total() );

		// Recalculate totals now that user type is in order meta (IRPF will be applied if needed).
		$order->calculate_totals();
		$order->save();

		// IRPF debug: log order state after calculate_totals.
		WCRed()->log( 'applepayredsys', 'IRPF DEBUG: order total AFTER calculate_totals=' . $order->get_total() );
		WCRed()->log( 'applepayredsys', 'IRPF DEBUG: _billing_order_irpf=' . $order->get_meta( '_billing_order_irpf', true ) );

		// Safety net: never send Redsys an amount that lost the shipping cost.
		// We compare only the shipping component so legitimate IRPF retention
		// (which lowers the grand total) does not trigger a false positive.
		if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->needs_shipping() ) {
			$cart_shipping_total  = (float) WC()->cart->get_shipping_total();
			$order_shipping_total = (float) $order->get_shipping_total();
			if ( $cart_shipping_total > 0 && $order_shipping_total <= 0 ) {
				WCRed()->log(
					'applepayredsys',
					'== Error: el envío se perdió al recalcular el pedido (carrito=' . $cart_shipping_total . ', pedido=' . $order_shipping_total . '). Pago abortado para no cobrar un importe incorrecto. =='
				);
				wp_send_json_error( __( 'There was a problem calculating the shipping cost. Please try again.', 'woocommerce-redsys' ) );
			}
		}

		WCRed()->log( 'applepayredsys', 'Token y referencia guardados correctamente en el pedido.' );

		// WooCommerce Subscriptions: create the subscription before payment is completed/authorized.
		if ( WCRed()->order_contains_subscription( $order_id ) ) {
			$this->maybe_ensure_subscription_customer( $order );

			try {
				$this->maybe_process_subscriptions_checkout( $order );
			} catch ( Exception $e ) {
				WCRed()->log( 'applepayredsys', 'WooCommerce Subscriptions checkout processing failed: ' . $e->getMessage() );
				wp_send_json_error( __( 'Subscription could not be created. Please try again.', 'woocommerce-redsys' ) );
				wp_die();
			}
		}

		// Extra logs: billing email & phone before payment processing.
		WCRed()->log( 'applepayredsys', 'Correo electrónico de facturación guardado en el pedido: ' . $order->get_billing_email() );
		WCRed()->log( 'applepayredsys', 'Teléfono de facturación guardado en el pedido: ' . $order->get_billing_phone() );

		// Process payment via Redsys core logic.
		$result = $this->process_payment( $order_id );

		if ( is_wp_error( $result ) ) {
			WCRed()->log( 'applepayredsys', 'Error al procesar el pago en Redsys: ' . $result->get_error_message() );
			wp_send_json_error( 'Payment processing failed.' );
		}

		// Log Redsys response (keep concise in production).
		WCRed()->log( 'applepayredsys', '== Pago procesado correctamente en Redsys ==' );
		WCRed()->log( 'applepayredsys', 'Resultado del pago en Redsys: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Return proper JSON response expected by your JS.
		if ( isset( $result['result'] ) && 'success' === $result['result'] ) {
			wp_send_json_success(
				array(
					'message'      => 'Payment processed successfully.',
					'redirect_url' => isset( $result['redirect'] ) ? esc_url_raw( $result['redirect'] ) : '',
				)
			);
		}

		wp_send_json_error( 'Payment failed in Redsys.' );
	}
	/**
	 * Ensure the order carries the shipping line chosen in the Apple Pay sheet.
	 *
	 * In the Blocks/express flow the shipping method can be selected before the
	 * order exists, so it is stored only in the cart session (chosen_shipping_methods)
	 * and never added to the order as a WC_Order_Item_Shipping. If we then run
	 * WC_Abstract_Order::calculate_totals() the shipping cost is lost, because that
	 * method sums the order's own line items and ignores the cart. The order total
	 * collapses to the products only and Redsys is charged the wrong (lower) amount.
	 *
	 * This re-applies the chosen shipping rate to the order from the freshly
	 * calculated cart packages (falling back to the cart shipping totals) whenever
	 * the order has no shipping line yet. Safe to call on every payment: it returns
	 * early for virtual carts and for orders that already carry shipping.
	 *
	 * @param WC_Order $order Order to complete with the chosen shipping method.
	 * @return void
	 */
	private static function ensure_order_has_shipping( $order ) {

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		// If the order already has a shipping line with cost, there is nothing to fix.
		foreach ( $order->get_items( 'shipping' ) as $shipping_item ) {
			if ( (float) $shipping_item->get_total() > 0 ) {
				WCRed()->log( 'applepayredsys', 'ensure_order_has_shipping(): el pedido ya tiene línea de envío con coste; no se modifica.' );
				return;
			}
		}

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			WCRed()->log( 'applepayredsys', 'ensure_order_has_shipping(): no hay carrito disponible; se omite.' );
			return;
		}

		// Make sure shipping is up to date for the current cart/session.
		WC()->cart->calculate_shipping();
		WC()->cart->calculate_totals();

		// Virtual/downloadable carts do not need a shipping line.
		if ( ! WC()->cart->needs_shipping() ) {
			WCRed()->log( 'applepayredsys', 'ensure_order_has_shipping(): el carrito no requiere envío; se omite.' );
			return;
		}

		// Resolve the shipping method chosen in the Apple Pay sheet.
		$chosen_methods = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
		$chosen_method  = '';
		foreach ( $chosen_methods as $method ) {
			if ( ! empty( $method ) ) {
				$chosen_method = (string) $method;
				break;
			}
		}

		// Find the matching rate among the calculated packages.
		$rate = null;
		if ( WC()->shipping() ) {
			$packages = WC()->shipping()->get_packages();
			foreach ( $packages as $package ) {
				if ( '' !== $chosen_method && isset( $package['rates'][ $chosen_method ] ) ) {
					$rate = $package['rates'][ $chosen_method ];
					break;
				}
			}
			// Fallback: first available rate if the chosen id is no longer present.
			if ( null === $rate ) {
				foreach ( $packages as $package ) {
					if ( ! empty( $package['rates'] ) ) {
						$rate = reset( $package['rates'] );
						break;
					}
				}
			}
		}

		// Drop any placeholder/zero-cost shipping lines to avoid duplicates.
		foreach ( $order->get_items( 'shipping' ) as $item_id => $shipping_item ) {
			$order->remove_item( $item_id );
		}

		if ( $rate instanceof WC_Shipping_Rate ) {
			$item = new WC_Order_Item_Shipping();
			$item->set_shipping_rate( $rate );
			$order->add_item( $item );
			WCRed()->log( 'applepayredsys', 'ensure_order_has_shipping(): línea de envío reaplicada desde el rate del carrito (' . $rate->get_id() . ', ' . wc_format_decimal( $rate->get_cost(), 2 ) . ').' );
		} else {
			// Last-resort fallback: rebuild the shipping line from cart totals.
			$cart_shipping_total = (float) WC()->cart->get_shipping_total();
			if ( $cart_shipping_total > 0 ) {
				$item = new WC_Order_Item_Shipping();
				$item->set_method_title( __( 'Shipping', 'woocommerce-redsys' ) );
				$item->set_total( $cart_shipping_total );
				$shipping_taxes = WC()->cart->get_shipping_taxes();
				if ( ! empty( $shipping_taxes ) ) {
					$item->set_taxes( array( 'total' => $shipping_taxes ) );
				}
				$order->add_item( $item );
				WCRed()->log( 'applepayredsys', 'ensure_order_has_shipping(): línea de envío reaplicada desde los totales del carrito (' . wc_format_decimal( $cart_shipping_total, 2 ) . ').' );
			} else {
				WCRed()->log( 'applepayredsys', 'ensure_order_has_shipping(): no se encontró rate ni coste de envío en el carrito; no se añade línea.' );
			}
		}

		$order->save();
	}
	/**
	 * Process the payment and return the result
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return array
	 * @throws Exception Exception.
	 */
	public function process_payment( $order_id ) {

		WCRed()->log( 'applepayredsys', 'process_payment() aqpple pay redys support' );

		$order            = WCRed()->get_order( $order_id );
		$currency_codes   = WCRed()->get_currencies();
		$transaction_id2  = WCRed()->prepare_order_number( $order_id );
		$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		$transaction_type = '0';
		$gateway          = new WC_Gateway_Apple_Pay_Checkout();
		$user_id          = $order->get_customer_id();

		// Subscriptions require a user account to store the recurring Redsys token.
		if ( WCRed()->order_contains_subscription( $order_id ) ) {
			$user_id = $this->maybe_ensure_subscription_customer( $order );
		}

		$secretsha256        = $gateway->get_redsys_sha256( $user_id ? $user_id : false );
		$customer            = $this->customer;
		$url_ok              = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $gateway->get_return_url( $order ) ) );
		$product_description = WCRed()->product_description( $order, $this->id );
		$merchant_name       = $gateway->commercename;
		$currency            = $currency_codes[ get_woocommerce_currency() ];
		$name                = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$lastname            = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );
		// Logging requested: After capturing billing meta data.
		WCRed()->log( 'applepayredsys', 'Correo electrónico de facturación (meta): ' . WCRed()->get_order_meta( $order_id, '_billing_email', true ) );
		WCRed()->log( 'applepayredsys', 'Teléfono de facturación (meta): ' . WCRed()->get_order_meta( $order_id, '_billing_phone', true ) );
		// Capturar referencia y token de los metadatos del pedido.
		$apple_referencia_redsys = WCRed()->get_order_meta( $order_id, '_apple_referencia_redsys', true );
		$ds_xpay_data            = WCRed()->get_order_meta( $order_id, '_apple_token_redsys', true );

		if ( empty( $apple_referencia_redsys ) ) {
			WCRed()->log( 'applepayredsys', '== Error: Apple Referencia Redsys no encontrada en los metadatos del pedido ==' );
		}

		if ( empty( $ds_xpay_data ) ) {
			WCRed()->log( 'applepayredsys', '== Error: Token Apple Pay Redsys no encontrado en los metadatos del pedido ==' );
		}
		// Use class properties for Redsys options.
		$g_merchant_id                = $this->g_merchant_id;
		$ds_xpay_type                 = $this->ds_xpay_type;
		$ds_xpay_origen               = $this->ds_xpay_origen;
		$dsmerchantterminal           = $this->dsmerchantterminal;
		$ds_xpay_data_meta            = WCRed()->get_order_meta( $order_id, '_apple_token_redsys', true );
		$apple_referencia_redsys_meta = WCRed()->get_order_meta( $order_id, '_apple_referencia_redsys', true );
		// Capturamos el token crudo (hex ya preparado en JS, igual que el shortcode).
		$ds_xpay_data            = $ds_xpay_data_meta;
		$apple_referencia_redsys = $apple_referencia_redsys_meta ? $apple_referencia_redsys_meta : '';

		// Log para verificar el contenido del token recuperado (decodificado si es hex) y referencia.
		$decoded_for_log = '';
		if ( ! empty( $ds_xpay_data_meta ) && ctype_xdigit( $ds_xpay_data_meta ) ) {
			$decoded_for_log = json_decode( hex2bin( $ds_xpay_data_meta ), true );
		}
		WCRed()->log( 'applepayredsys', '$ds_xpay_data (Decoded): ' . print_r( $decoded_for_log, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		WCRed()->log( 'applepayredsys', '$apple_referencia_redsys: ' . $apple_referencia_redsys );

		// Alinear con shortcode: enviamos el token tal cual (hex generado en JS).
		$ds_xpay_data_to_send = $ds_xpay_data;

		$payment_args = array(
			'order_total_sign'        => $order_total_sign,
			'transaction_id2'         => $transaction_id2,
			'transaction_type'        => $transaction_type,
			'customer'                => $customer,
			'currency'                => $currency,
			'product_description'     => $product_description,
			'merchant_name'           => $merchant_name,
			'name'                    => $name,
			'lastname'                => $lastname,
			'terminal'                => $dsmerchantterminal,
			'secretsha256'            => $secretsha256,
			'ds_xpay_data'            => $ds_xpay_data_to_send,
			'notify_url'              => ( 'yes' === $gateway->not_use_https ) ? $gateway->notify_url_not_https : $gateway->notify_url,
			'apple_referencia_redsys' => $apple_referencia_redsys,
		);

		if ( $gateway->is_secure_terminal() || $this->is_secure_terminal() ) {
			// En seguro: redirigir al checkout para que realice el POST a realizarPago.
			return array(
				'result'   => 'success',
				'redirect' => $order->get_checkout_payment_url( true ),
			);
		}

		WCRed()->set_redsys_transient( $apple_referencia_redsys, $order_id, 3600 );

		// Obtener la URL de Redsys dependiendo del modo (pruebas o producción).
		if ( 'yes' === WCRed()->get_redsys_option( 'testmode', 'applepayredsys' ) ) {
			$redsys_adr = $this->testurl;
		} else {
			$redsys_adr = $this->liveurl;
		}

		$miobj = new WooRedsysAPI();
		$miobj->set_parameter( 'DS_MERCHANT_AMOUNT', $order_total_sign );
		$miobj->set_parameter( 'DS_MERCHANT_ORDER', $transaction_id2 );
		$miobj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $customer );
		$miobj->set_parameter( 'DS_MERCHANT_CURRENCY', $currency );
		$miobj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $transaction_type );
		$miobj->set_parameter( 'DS_MERCHANT_TERMINAL', $dsmerchantterminal );
		$miobj->set_parameter( 'DS_MERCHANT_TITULAR', WCRed()->clean_data( $name ) . ' ' . WCRed()->clean_data( $lastname ) );
		$miobj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', WCRed()->clean_data( $product_description ) );
		$miobj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $merchant_name );
		if ( ! empty( $g_merchant_id ) ) {
			$miobj->set_parameter( 'DS_MERCHANT_MERCHANTIDENTIFIER', $g_merchant_id );
		}
		$miobj->set_parameter( 'DS_MERCHANT_PAYMETHODS', 'xpay' );
		// Alineado con shortcode: URLs y token XPAY.
		$miobj->set_parameter( 'DS_MERCHANT_URLOK', WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $gateway->get_return_url( $order ) ) ) );
		$miobj->set_parameter( 'DS_MERCHANT_URLKO', WCRed()->check_url( $order->get_cancel_order_url() ) );
		$miobj->set_parameter( 'DS_MERCHANT_MERCHANTURL', $gateway->notify_url );
		$miobj->set_parameter( 'DS_XPAYDATA', $payment_args['ds_xpay_data'] );
		$miobj->set_parameter( 'DS_XPAYTYPE', $ds_xpay_type );
		$miobj->set_parameter( 'DS_XPAYORIGEN', $ds_xpay_origen );

		// Request Redsys subscription token (R) for subscription checkouts.
		if ( WCRed()->order_contains_subscription( $order_id ) && 'yes' !== WCRed()->get_redsys_option( 'subsusetokensdisable', 'redsys' ) ) {
			$miobj->set_parameter( 'DS_MERCHANT_MERCHANTDATA', '0' );
			$miobj->set_parameter( 'DS_MERCHANT_IDENTIFIER', 'REQUIRED' );
			$miobj->set_parameter( 'DS_MERCHANT_COF_INI', 'S' );
			$miobj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'R' );

			$merchant_group = WCRed()->get_redsys_option( 'merchantgroup', 'redsys' );
			if ( ! empty( $merchant_group ) ) {
				$miobj->set_parameter( 'DS_MERCHANT_GROUP', $merchant_group );
			}
		}

			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '$apple_referencia_redsys: ' . $apple_referencia_redsys );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_AMOUNT: ' . $order_total_sign );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_CURRENCY: ' . $currency );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTCODE: ' . $customer );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_ORDER: ' . $transaction_id2 );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TERMINAL: ' . $dsmerchantterminal );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $transaction_type );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_URLOK: ' . WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $gateway->get_return_url( $order ) ) ) );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_URLKO: ' . WCRed()->check_url( $order->get_cancel_order_url() ) );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTURL: ' . $gateway->notify_url );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTNAME: ' . $merchant_name );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $product_description ) );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_PAYMETHODS: xpay' );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTIDENTIFIER: ' . $g_merchant_id );
			WCRed()->log( 'applepayredsys', 'DS_XPAYDATA length: ' . strlen( $payment_args['ds_xpay_data'] ) );
			WCRed()->log( 'applepayredsys', 'DS_XPAYDATA raw length (pre-hex): ' . strlen( (string) $ds_xpay_data ) );
			WCRed()->log( 'applepayredsys', 'DS_XPAYTYPE: ' . $ds_xpay_type );
			WCRed()->log( 'applepayredsys', 'DS_XPAYORIGEN: ' . $ds_xpay_origen );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TITULAR: ' . WCRed()->clean_data( $name ) . ' ' . WCRed()->clean_data( $lastname ) );
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '$redsys_adr: ' . $redsys_adr );

		$version = 'HMAC_SHA256_V1';
		// Se generan los parámetros de la petición.
		$request       = '';
		$params        = $miobj->create_merchant_parameters();
		$signature     = $miobj->create_merchant_signature( $secretsha256 );
		$version       = 'HMAC_SHA256_V1';
		$response      = wp_remote_post(
			$redsys_adr,
			array(
				'method'      => 'POST',
				'timeout'     => 45,
				'httpversion' => '1.0',
				'user-agent'  => 'WooCommerce_Redsys_Gateway',
				'body'        => array(
					'Ds_SignatureVersion'   => $version,
					'Ds_MerchantParameters' => $params,
					'Ds_Signature'          => $signature,
				),
			)
		);
		$response_body = wp_remote_retrieve_body( $response );
		$result        = json_decode( $response_body, true );

		WCRed()->log( 'applepayredsys', ' ' );
		WCRed()->log( 'applepayredsys', 'Response from Redsys: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		WCRed()->log( 'applepayredsys', ' ' );

		if ( $result['Ds_MerchantParameters'] ) {
			$version     = $result['Ds_SignatureVersion']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$data        = $result['Ds_MerchantParameters']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$remote_sign = $result['Ds_Signature']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$decodec     = $miobj->decode_merchant_parameters( $data );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', ' ' );
				WCRed()->log( 'applepayredsys', '$decodec: ' . $decodec );
				WCRed()->log( 'applepayredsys', ' ' );
			}
			$decocec_json = json_decode( $decodec, true );
			if ( '0000' === $decocec_json['Ds_Response'] ) {
				$ds_authorisation_code = $decocec_json['Ds_AuthorisationCode'];
			} else {
				$ds_authorisation_code = false;
			}
			if ( $ds_authorisation_code ) {
				$data = array();

				// WooCommerce does not complete payments for checkout drafts. Normalize status first.
				if ( is_callable( array( $order, 'has_status' ) ) && $order->has_status( 'checkout-draft' ) ) {
					if ( is_callable( array( $order, 'set_status' ) ) ) {
						$order->set_status( 'pending' );
					}
					if ( is_callable( array( $order, 'save' ) ) ) {
						$order->save();
					}
				}

				// Ensure the order is flagged as Apple Pay before marking it paid.
				if ( is_callable( array( $order, 'set_payment_method' ) ) && is_callable( array( $order, 'get_payment_method' ) ) ) {
					$gateway_title = __( 'Apple Pay', 'woocommerce-redsys' );
					if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
						$gateways = WC()->payment_gateways()->payment_gateways();
						if ( isset( $gateways['applepayredsys'] ) ) {
							$order->set_payment_method( $gateways['applepayredsys'] );
							if ( is_callable( array( $gateways['applepayredsys'], 'get_title' ) ) ) {
								$gateway_title = (string) $gateways['applepayredsys']->get_title();
							}
						} else {
							$order->set_payment_method( 'applepayredsys' );
						}
					} else {
						$order->set_payment_method( 'applepayredsys' );
					}

					if ( is_callable( array( $order, 'set_payment_method_title' ) ) ) {
						$order->set_payment_method_title( $gateway_title );
					}

					if ( is_callable( array( $order, 'save' ) ) ) {
						$order->save();
					}
				}

				// Make sure transactional emails are initialized (AJAX/payment callbacks).
				if ( function_exists( 'WC' ) && is_callable( array( WC(), 'mailer' ) ) ) {
					WC()->mailer();
				}

				$this->maybe_save_subscription_token_from_params( $order, is_array( $decocec_json ) ? $decocec_json : array() );

				$order->payment_complete();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', 'payment_complete 1' );
				}
				if ( ! empty( $transaction_id2 ) ) {
					$data['_payment_order_number_redsys'] = $transaction_id2;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', '_payment_order_number_redsys saved: ' . $transaction_id2 );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '_payment_order_number_redsys NOT SAVED!!!' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				if ( ! empty( $dsmerchantterminal ) ) {
					$data['_payment_terminal_redsys'] = $dsmerchantterminal;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', '_payment_terminal_redsys saved: ' . $dsmerchantterminal );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '_payment_terminal_redsys NOT SAVED!!!' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				if ( ! empty( $ds_authorisation_code ) ) {
					$data['_authorisation_code_redsys'] = $ds_authorisation_code;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', '_authorisation_code_redsys saved: ' . $ds_authorisation_code );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '_authorisation_code_redsys NOT SAVED!!!' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				if ( ! empty( $currency ) ) {
					$data['_corruncy_code_redsys'] = $currency;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', '_corruncy_code_redsys saved: ' . $currency );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '_corruncy_code_redsys NOT SAVED!!!' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				if ( ! empty( $secretsha256 ) ) {
					$data['_redsys_secretsha256'] = $secretsha256;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '_redsys_secretsha256 NOT SAVED!!!' );
					WCRed()->log( 'applepayredsys', ' ' );
				}

				WCRed()->update_order_meta( $order->get_id(), $data );

				$customer_id = $order->get_customer_id();
				if ( $customer_id && ! is_user_logged_in() ) {
					wc_set_customer_auth_cookie( $customer_id );
				}

				// Empty the cart after successful express payment and authentication.
				if ( function_exists( 'WC' ) && isset( WC()->cart ) ) {
					WC()->cart->empty_cart();
				}
				do_action( $this->id . '_post_payment_complete', $order->get_id() );
				return array(
					'result'   => 'success',
					'redirect' => $url_ok,
				);
			}
		}
		if ( isset( $result['errorCode'] ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', ' ' );
				WCRed()->log( 'applepayredsys', 'Error: ' . $result['errorCode'] );
				WCRed()->log( 'applepayredsys', ' ' );
			}
			$error = WCRed()->get_error( $result['errorCode'] );
			do_action( $this->id . '_post_payment_error', $order->get_id(), $error );
			$order->add_order_note( __( 'Error en el pago: ', 'woocommerce-redsys' ) . $error );

			// Manejar el error para el bloque de checkout.
			wc_add_notice( $error, 'error' );
			wp_send_json_error(
				array(
					'message'   => $error,
					'result'    => 'failure',
					'errorCode' => $result['errorCode'],
				)
			);
			return array(
				'result'   => 'failure',
				'messages' => $error,
			);
		}
	}
}
