<?php
/**
 * Google Pay support for WooCommerce Blocks.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Google Pay Redsys Support Blocks integration
 *
 * @since 1.0.3
 */
final class WC_Gateway_GooglePay_Redsys_Support extends AbstractPaymentMethodType {

	/**
	 * Google Merchant ID for Google Pay Redsys.
	 *
	 * @var string
	 */
	private $g_merchant_id;

	/**
	 * XPay type for Google Pay Redsys.
	 *
	 * @var string
	 */
	private $ds_xpay_type;

	/**
	 * XPay origin for Google Pay Redsys.
	 *
	 * @var string
	 */
	private $ds_xpay_origen;

	/**
	 * Merchant terminal for Google Pay Redsys.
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
	 * Debug mode for Google Pay Redsys.
	 *
	 * @var string
	 */
	private $debug;

	/**
	 * The gateway instance.
	 *
	 * @var WC_Gateway_GooglePay_Checkout
	 */
	private $gateway;

	/**
	 * Payment method name/id/slug.
	 *
	 * @var string
	 */
	protected $name = 'googlepayredsys';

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
		$this->settings = get_option( 'woocommerce_googlepayredsys_settings', array() );

		// Register AJAX for getting available shipping methods.
		add_action( 'wp_ajax_redsys_get_available_shipping_methods', array( __CLASS__, 'get_available_shipping_methods' ) );
		add_action( 'wp_ajax_nopriv_redsys_get_available_shipping_methods', array( __CLASS__, 'get_available_shipping_methods' ) );

		// Register AJAX for saving selected shipping method in order.
		add_action( 'wp_ajax_redsys_save_shipping_method_googlepay', array( __CLASS__, 'redsys_save_shipping_method_googlepay' ) );
		add_action( 'wp_ajax_nopriv_redsys_save_shipping_method_googlepay', array( __CLASS__, 'redsys_save_shipping_method_googlepay' ) );

		// Register AJAX for processing Google Pay payment with Redsys.
		add_action( 'wp_ajax_process_payment_googlepay_redsys', array( $this, 'process_payment_googlepay_redsys' ) );
		add_action( 'wp_ajax_nopriv_process_payment_googlepay_redsys', array( $this, 'process_payment_googlepay_redsys' ) );

		// Load Redsys Google Pay options.
		$this->g_merchant_id      = WCRed()->get_redsys_option( 'g_merchant_id', 'googlepayredsys' );
		$this->ds_xpay_type       = 'Google';
		$this->ds_xpay_origen     = 'WEB';
		$this->customer           = WCRed()->get_redsys_option( 'customer', 'googlepayredsys' );
		$this->dsmerchantterminal = WCRed()->get_redsys_option( 'terminal', 'googlepayredsys' );
		$this->terminaltype       = WCRed()->get_redsys_option( 'terminaltype', 'googlepayredsys' );
		$this->debug              = WCRed()->get_redsys_option( 'debug', 'googlepayredsys' );

		$this->liveurl = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->testurl = 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';
	}

	/**
	 * Split a full name into first/last name.
	 *
	 * @param string $full_name Full name.
	 * @return array Array with first name and last name.
	 */
	private static function split_full_name( $full_name ) {
		$full_name = trim( (string) $full_name );
		if ( '' === $full_name ) {
			return array( '', '' );
		}

		$parts = preg_split( '/\s+/', $full_name );
		if ( ! is_array( $parts ) || empty( $parts ) ) {
			return array( $full_name, '' );
		}

		$first_name = (string) array_shift( $parts );
		$last_name  = trim( implode( ' ', $parts ) );

		return array( $first_name, (string) $last_name );
	}

	/**
	 * Prepare XPAY data for Redsys (convert JSON/string to hex if needed).
	 *
	 * @param string $xpay_data Raw XPAY data.
	 * @return string
	 */
	private function prepare_xpay_data( $xpay_data ) {
		$xpay_data_trimmed = trim( (string) $xpay_data );
		if ( '' === $xpay_data_trimmed ) {
			return '';
		}

		// If it already looks like hex (even length, only 0-9a-f), keep it.
		if ( ctype_xdigit( $xpay_data_trimmed ) && 0 === strlen( $xpay_data_trimmed ) % 2 ) {
			return $xpay_data_trimmed;
		}

		// Otherwise convert to hex (Redsys expects DS_XPAYDATA codified).
		return bin2hex( $xpay_data_trimmed );
	}

	/**
	 * Normalize XPAY data coming from checkout/meta before sending to Redsys.
	 *
	 * Google Pay token is usually stored as base64 of the JSON payload. Redsys expects the JSON token codified.
	 *
	 * @param string $xpay_data_raw Raw XPAY data.
	 * @return string
	 */
	private function normalize_xpay_data_for_redsys( $xpay_data_raw ) {
		$xpay_data_raw = trim( (string) $xpay_data_raw );
		if ( '' === $xpay_data_raw ) {
			return '';
		}

		$maybe_decoded = base64_decode( $xpay_data_raw, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false !== $maybe_decoded ) {
			$decoded_trimmed = ltrim( $maybe_decoded );
			if ( '' !== $decoded_trimmed && in_array( $decoded_trimmed[0], array( '{', '[' ), true ) ) {
				$xpay_data_raw = $maybe_decoded;
			}
		}

		return $this->prepare_xpay_data( $xpay_data_raw );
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
		if ( empty( $billing_email ) ) {
			$billing_email = (string) $order->get_meta( '_gpay_billing_email_redsys', true );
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

			return (bool) apply_filters( 'wc_gateway_googlepay_redsys_blocks_allow_account_creation', $registration_enabled );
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
	 * Save Redsys recurring token (R) returned by Google Pay / Redsys.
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
		return WCRed()->is_gateway_enabled( 'googlepayredsys' );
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

		// Google Pay API (needed on the frontend checkout; harmless if already loaded).
			wp_register_script(
				'redsys-google-pay-js',
				'https://pay.google.com/gp/p/js/pay.js',
				array(),
				REDSYS_VERSION,
				true
			);

		wp_register_script(
			'wc-googlepayredsys-payments-blocks',
			$script_url,
			array_merge( $script_asset['dependencies'], array( 'redsys-google-pay-js' ) ),
			$script_asset['version'],
			true
		);

		wp_localize_script(
			'wc-googlepayredsys-payments-blocks',
			'googlePayRedsysParams',
			array(
				'productosVirtuales' => WCRed()->all_virtual_products(),
				'nonce'              => wp_create_nonce( 'googlepay_redsys_nonce' ),
				'terms_url'          => wc_get_page_permalink( 'terms' ),
				'acceptLabel'        => __( 'Accept', 'woocommerce-redsys' ),
				'cancelLabel'        => __( 'Cancel', 'woocommerce-redsys' ),
				'messageBeforePay'   => __( 'You must accept the terms and conditions before proceeding with Google Pay.', 'woocommerce-redsys' ),
				'linkText'           => __( 'View Terms and Conditions', 'woocommerce-redsys' ),
			)
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-googlepayredsys-payments-blocks', 'woocommerce-redsys', REDSYS_PLUGIN_PATH_P . 'languages/' );
		}

		return array( 'wc-googlepayredsys-payments-blocks' );
	}

	/**
	 * Returns an array of key=>value pairs of data made available to the payment methods script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		$testmode           = WCRed()->get_redsys_option( 'testmode', 'googlepayredsys' );
		$total              = 0;
		$cart_base_subtotal = 0;
		$cart_base_tax      = 0;
		$cart_base_total    = 0;

		if ( function_exists( 'WC' ) && WC()->cart ) {
			$totals = WC()->cart->get_totals();
			$total  = isset( $totals['total'] ) ? (float) $totals['total'] : 0;

			$cart_contents_total = isset( $totals['cart_contents_total'] ) ? (float) $totals['cart_contents_total'] : 0;
			$fee_total           = isset( $totals['fee_total'] ) ? (float) $totals['fee_total'] : 0;
			$cart_base_subtotal  = $cart_contents_total + $fee_total;

			$total_tax     = isset( $totals['total_tax'] ) ? (float) $totals['total_tax'] : 0;
			$shipping_tax  = isset( $totals['shipping_tax'] ) ? (float) $totals['shipping_tax'] : 0;
			$cart_base_tax = max( 0, $total_tax - $shipping_tax );

			$cart_base_total = $cart_base_subtotal + $cart_base_tax;
		}

		$base_location = wc_get_base_location();

		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'googlepayredsys' ) ) ) {
			$logo_url = WCRed()->get_redsys_option( 'logo', 'googlepayredsys' );
			$icon     = apply_filters( 'woocommerce_googlepayredsys_icon', $logo_url );
		} else {
			$icon = apply_filters( 'woocommerce_googlepayredsys_icon', REDSYS_PLUGIN_URL_P . 'assets/images/GPay.svg' );
		}

		if ( '' === $icon ) {
			$icon = false;
		}

		// IMPORTANT: Google expects merchantOrigin as pure origin (no path, no trailing slash).
		$merchant_origin = '';
		if ( function_exists( 'home_url' ) ) {
			$merchant_origin = untrailingslashit( home_url() );
		}

			return array(
				'enabled'             => $this->is_active(),
				'title'               => WCRed()->get_redsys_option( 'title', 'googlepayredsys' ),
				'description'         => WCRed()->get_redsys_option( 'description', 'googlepayredsys' ),
				'logodisplayoption'   => get_option( 'redsys_logo_display_option', 'right' ),
				'icon'                => $icon,
				'blockPaymentType'    => WCRed()->get_redsys_option( 'blockpaymenttype', 'googlepayredsys' ) ? WCRed()->get_redsys_option( 'blockpaymenttype', 'googlepayredsys' ) : 'express',
				'supports'            => array(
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
				'environment'         => 'yes' === $testmode ? 'TEST' : 'PRODUCTION',
				'gatewayMerchantId'   => (string) $this->customer,
				'merchantId'          => (string) $this->g_merchant_id,
				'customer'            => (string) $this->customer,
				'merchantName'        => (string) WCRed()->get_redsys_option( 'commercename', 'googlepayredsys' ),
				'merchantOrigin'      => (string) $merchant_origin,
				'currencyCode'        => get_woocommerce_currency(),
				'countryCode'         => isset( $base_location['country'] ) ? $base_location['country'] : 'ES',
				'totalPriceStatus'    => 'FINAL',
				'totalPrice'          => wc_format_decimal( $total, 2 ),
				'cartBaseSubtotal'    => wc_format_decimal( $cart_base_subtotal, 2 ),
				'cartBaseTax'         => wc_format_decimal( $cart_base_tax, 2 ),
				'cartBaseTotal'       => wc_format_decimal( $cart_base_total, 2 ),
				'allowedCardNetworks' => array( 'AMEX', 'DISCOVER', 'JCB', 'MASTERCARD', 'VISA' ),
				'button'              => array(
					'color'  => WCRed()->get_redsys_option( 'button_color', 'googlepayredsys' ),
					'type'   => $this->cart_contains_subscription() ? 'subscribe' : WCRed()->get_redsys_option( 'button_type', 'googlepayredsys' ),
					'locale' => WCRed()->get_redsys_option( 'button_locale', 'googlepayredsys' ),
					'delay'  => WCRed()->get_redsys_option( 'time_load_button', 'googlepayredsys' ),
				),
				'isSubscription'      => $this->cart_contains_subscription(),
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
		$nonce_raw   = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		$nonce_apple = isset( $_POST['apple_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['apple_nonce'] ) ) : '';

		$nonce_valid = false;
		if ( ! empty( $nonce_raw ) && wp_verify_nonce( $nonce_raw, 'googlepay_redsys_nonce' ) ) {
			$nonce_valid = true;
		}
		if ( ! $nonce_valid && ! empty( $nonce_raw ) && wp_verify_nonce( $nonce_raw, 'applepay_redsys_nonce' ) ) {
			$nonce_valid = true;
		}
		if ( ! $nonce_valid && ! empty( $nonce_apple ) && wp_verify_nonce( $nonce_apple, 'applepay_redsys_nonce' ) ) {
			$nonce_valid = true;
		}

		if ( ! $nonce_valid ) {
			WCRed()->log( 'googlepayredsys', '== Error de nonce en get_available_shipping_methods. POST: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			wp_send_json_error( 'Nonce verification failed.' );
			wp_die();
		}

		// Ensure WooCommerce cart is loaded in AJAX context.
		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		if ( ! function_exists( 'WC' ) || ! WC()->customer || ! WC()->cart ) {
			wp_send_json_error( 'WooCommerce not ready.' );
			wp_die();
		}

		// Log inicial para depuración.
		WCRed()->log( 'googlepayredsys', '== Iniciando cálculo de métodos de envío ==' );
		WCRed()->log( 'googlepayredsys', 'POST completo: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;

		$country   = isset( $_POST['country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country'] ) ) ) : '';
		$state_raw = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
		$address_1 = isset( $_POST['address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['address_1'] ) ) : '';
		$address_2 = isset( $_POST['address_2'] ) ? sanitize_text_field( wp_unslash( $_POST['address_2'] ) ) : '';
		$name      = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$phone     = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$city      = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
		$postcode  = isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '';

		$raw_shipping_address = isset( $_POST['shipping_address'] ) ? wp_unslash( $_POST['shipping_address'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! empty( $raw_shipping_address ) ) {
			$decoded_shipping_address = json_decode( $raw_shipping_address, true );
			if ( is_array( $decoded_shipping_address ) ) {
				$decoded_shipping_address = wc_clean( $decoded_shipping_address );

				$country   = isset( $decoded_shipping_address['countryCode'] ) ? strtoupper( (string) $decoded_shipping_address['countryCode'] ) : $country;
				$state_raw = isset( $decoded_shipping_address['administrativeArea'] ) ? (string) $decoded_shipping_address['administrativeArea'] : $state_raw;
				$city      = isset( $decoded_shipping_address['locality'] ) ? (string) $decoded_shipping_address['locality'] : $city;
				$postcode  = isset( $decoded_shipping_address['postalCode'] ) ? (string) $decoded_shipping_address['postalCode'] : $postcode;

				$address_1 = isset( $decoded_shipping_address['address1'] ) ? (string) $decoded_shipping_address['address1'] : $address_1;
				$address_2 = isset( $decoded_shipping_address['address2'] ) ? (string) $decoded_shipping_address['address2'] : $address_2;
				$name      = isset( $decoded_shipping_address['name'] ) ? (string) $decoded_shipping_address['name'] : $name;
				$phone     = isset( $decoded_shipping_address['phoneNumber'] ) ? (string) $decoded_shipping_address['phoneNumber'] : $phone;
			}
		}

		$states = WC()->countries->get_states( $country );
		$state  = is_array( $states ) ? array_search( $state_raw, $states, true ) : false;
		if ( false === $state ) {
			$state = $state_raw; // fallback si no se encuentra el código.
		}

		// Log de dirección recibida.
		WCRed()->log( 'googlepayredsys', "Dirección recibida: Country: {$country}, State: {$state}, City: {$city}, Postcode: {$postcode}" );

		// Establecer la localización del cliente y calcular métodos de envío disponibles.
		WC()->customer->set_location( $country, $state, $postcode, $city );
		WC()->customer->set_shipping_location( $country, $state, $postcode, $city );
		if ( '' !== $country ) {
			WC()->customer->set_shipping_country( $country );
		}
		if ( '' !== $state ) {
			WC()->customer->set_shipping_state( $state );
		}
		if ( '' !== $postcode ) {
			WC()->customer->set_shipping_postcode( $postcode );
		}
		if ( '' !== $city ) {
			WC()->customer->set_shipping_city( $city );
		}
		if ( '' !== $address_1 ) {
			WC()->customer->set_shipping_address_1( $address_1 );
		}
		if ( '' !== $address_2 ) {
			WC()->customer->set_shipping_address_2( $address_2 );
		}
		if ( '' !== $name ) {
			WC()->customer->set_shipping_first_name( $name );
		}
		if ( '' !== $phone ) {
			WC()->customer->set_shipping_phone( $phone );
		}
		WC()->customer->set_calculated_shipping( true );
		WC()->customer->save();

		if ( $order_id > 0 ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				if ( '' !== $country ) {
					$order->set_shipping_country( $country );
				}
				if ( '' !== $state ) {
					$order->set_shipping_state( $state );
				}
				if ( '' !== $postcode ) {
					$order->set_shipping_postcode( $postcode );
				}
				if ( '' !== $city ) {
					$order->set_shipping_city( $city );
				}
				if ( '' !== $address_1 ) {
					$order->set_shipping_address_1( $address_1 );
				}
				if ( '' !== $address_2 ) {
					$order->set_shipping_address_2( $address_2 );
				}
				if ( '' !== $name ) {
					$order->set_shipping_first_name( $name );
				}
				if ( '' !== $phone && is_callable( array( $order, 'set_shipping_phone' ) ) ) {
					$order->set_shipping_phone( $phone );
				}
				$order->save();
			}
		}

		// Bridge Autonomos user type from express custom fields for IRPF calculation.
		if ( isset( WC()->session ) && function_exists( 'autonomos_save_user_type_to_session' ) ) {
			$express_fields = WC()->session->get( 'redsys_express_custom_fields', array() );
			if ( is_array( $express_fields ) && isset( $express_fields['billing_user_type'] ) ) {
				autonomos_save_user_type_to_session( $express_fields['billing_user_type'] );
			}
		}

		WC()->cart->calculate_shipping();
		WC()->cart->calculate_totals();

		$totals = WC()->cart->get_totals();

		$cart_contents_total = isset( $totals['cart_contents_total'] ) ? (float) $totals['cart_contents_total'] : 0;
		$fee_total           = isset( $totals['fee_total'] ) ? (float) $totals['fee_total'] : 0;
		$cart_base_subtotal  = $cart_contents_total + $fee_total;

		$total_tax     = isset( $totals['total_tax'] ) ? (float) $totals['total_tax'] : 0;
		$shipping_tax  = isset( $totals['shipping_tax'] ) ? (float) $totals['shipping_tax'] : 0;
		$cart_base_tax = max( 0, $total_tax - $shipping_tax );

		$cart_base_total = $cart_base_subtotal + $cart_base_tax;

		$shipping_packages = WC()->shipping()->get_packages();
		$available_methods = array();

		if ( ! empty( $shipping_packages ) && ! empty( $shipping_packages[0]['rates'] ) ) {
			WCRed()->log( 'googlepayredsys', 'Paquetes de envío: ' . print_r( $shipping_packages, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			foreach ( $shipping_packages[0]['rates'] as $rate_id => $rate ) {
				$tax_total = 0;
				$taxes     = $rate->get_taxes();
				if ( is_array( $taxes ) ) {
					foreach ( $taxes as $tax_amount ) {
						$tax_total += (float) $tax_amount;
					}
				}

				$available_methods[] = array(
					'id'     => $rate_id,
					'label'  => $rate->get_label(),
					'cost'   => wc_format_decimal( $rate->get_cost(), 2 ),
					'tax'    => wc_format_decimal( $tax_total, 2 ),
					'detail' => wp_strip_all_tags( $rate->get_label() ),
				);
				WCRed()->log( 'googlepayredsys', "Método de envío agregado: {$rate_id} - {$rate->get_label()}" );
			}
		}

		// Log de métodos de envío disponibles.
		WCRed()->log( 'googlepayredsys', 'Métodos de envío disponibles: ' . print_r( $available_methods, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		if ( ! empty( $available_methods ) ) {
			wp_send_json_success(
				array(
					'shipping_methods' => $available_methods,
					'cart_base'        => array(
						'subtotal' => wc_format_decimal( $cart_base_subtotal, 2 ),
						'tax'      => wc_format_decimal( $cart_base_tax, 2 ),
						'total'    => wc_format_decimal( $cart_base_total, 2 ),
					),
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
			WCRed()->log( 'googlepayredsys', '== No se encontraron métodos de envío disponibles para esta dirección ==' );
			WCRed()->log( 'googlepayredsys', 'Paquetes de envío obtenidos: ' . print_r( $shipping_packages, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			wp_send_json_error( 'No se encontraron métodos de envío disponibles para esta dirección.' );
		}

		wp_die();
	}

	/**
	 * Save the selected shipping method for Google Pay and update the order.
	 *
	 * @return void
	 */
	public static function redsys_save_shipping_method_googlepay() {

		// Verificar el nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'googlepay_redsys_nonce' ) ) {
			WCRed()->log( 'googlepayredsys', '== Error: Nonce no verificado o no existe ==' );
			wp_send_json_error( 'Nonce verification failed.' );
			wp_die();
		}
		WCRed()->log( 'googlepayredsys', '== Iniciando redsys_save_shipping_method_googlepay() ==' );
		WCRed()->log( 'googlepayredsys', 'Datos recibidos: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Obtener y sanitizar los datos del método de envío.
		$order_id           = isset( $_POST['order_id'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) ) : 0;
		$shipping_method_id = isset( $_POST['shipping_method_id'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method_id'] ) ) : '';
		$shipping_label     = isset( $_POST['shipping_label'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_label'] ) ) : '';
		$shipping_cost      = isset( $_POST['shipping_cost'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['shipping_cost'] ) ) ) : 0;

		WCRed()->log( 'googlepayredsys', "Order ID: $order_id, Shipping Method ID: $shipping_method_id, Label: $shipping_label, Cost: $shipping_cost" );

		// Verificar que el ID del pedido sea válido.
		if ( ! $order_id ) {
			WCRed()->log( 'googlepayredsys', '== Error: ID del pedido no válido ==' );
			wp_send_json_error( 'Invalid Order ID.' );
			wp_die();
		}

		// Obtener el objeto del pedido.
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			WCRed()->log( 'googlepayredsys', '== Error: Pedido no encontrado para ID: ' . $order_id );
			wp_send_json_error( 'Invalid Order.' );
			wp_die();
		}
		WCRed()->log( 'googlepayredsys', 'Pedido encontrado: ' . $order_id );

		// Verificar que el método de envío tiene el formato correcto.
		if ( false === strpos( $shipping_method_id, ':' ) ) {
			WCRed()->log( 'googlepayredsys', '== Error: Formato de método de envío incorrecto ==' );
			wp_send_json_error( 'Invalid Shipping Method format.' );
			wp_die();
		}

		list( $method, $instance_id ) = explode( ':', $shipping_method_id );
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

		// Crear el objeto del método de envío en el pedido.
		$item = new WC_Order_Item_Shipping();
		if ( $rate instanceof WC_Shipping_Rate ) {
			$item->set_shipping_rate( $rate );
		} else {
			$item->set_method_title( $shipping_label );
			$item->set_method_id( $method );
			$item->set_instance_id( $instance_id );
			$item->set_total( $shipping_cost );
		}

		// Eliminar métodos de envío existentes para evitar duplicados.
		foreach ( $order->get_items( 'shipping' ) as $item_id => $existing_item ) {
			$order->remove_item( $item_id );
		}

		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'chosen_shipping_methods', array( $shipping_method_id ) );
		}

		$order->add_item( $item );
		$order->calculate_totals();
		$order->save();

		WCRed()->log( 'googlepayredsys', 'Método de envío guardado correctamente en el pedido.' );

		wp_send_json_success(
			array(
				'message' => 'Shipping method updated successfully.',
				'total'   => wc_format_decimal( $order->get_total(), 2 ),
			)
		);
		wp_die();
	}

	/**
	 * Process Google Pay payment for Redsys.
	 *
	 * @return void
	 */
	public function process_payment_googlepay_redsys() {
		WCRed()->log( 'googlepayredsys', '== Iniciando process_payment_googlepay_redsys() ==' );
		WCRed()->log( 'googlepayredsys', 'Datos recibidos: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Verificar el nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'googlepay_redsys_nonce' ) ) {
			WCRed()->log( 'googlepayredsys', '== Error: Nonce no verificado o no existe ==' );
			wp_send_json_error( 'Nonce verification failed.' );
			wp_die();
		}

		// Obtener y sanitizar los datos del pedido.
		$order_id              = isset( $_POST['order_id'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) ) : 0;
		$token_redsys          = isset( $_POST['gpay-token-redsys'] ) ? sanitize_text_field( wp_unslash( $_POST['gpay-token-redsys'] ) ) : '';
		$reference_redsys      = isset( $_POST['gpay-referencia-redsys'] ) ? sanitize_text_field( wp_unslash( $_POST['gpay-referencia-redsys'] ) ) : '';
		$billing_email_request = isset( $_POST['billing_email'] ) ? sanitize_email( wp_unslash( $_POST['billing_email'] ) ) : '';

		// Cart (Blocks) context: there is no draft order yet. Create one on-demand from the current cart.
		if ( ! $order_id ) {
			WCRed()->log( 'googlepayredsys', 'No order_id provided. Creating order from cart (Cart/Express flow).' );

			if ( function_exists( 'wc_load_cart' ) ) {
				wc_load_cart();
			}

			if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
				WCRed()->log( 'googlepayredsys', '== Error: Cart is empty or WooCommerce cart not available ==' );
				wp_send_json_error( 'Empty cart.' );
				wp_die();
			}

			try {
				$checkout = WC()->checkout();
				if ( $checkout && is_callable( array( $checkout, 'create_order' ) ) ) {
					$maybe_order_id = $checkout->create_order( array() );
					$order_id       = is_numeric( $maybe_order_id ) ? (int) $maybe_order_id : 0;
				}
			} catch ( Exception $e ) {
				WCRed()->log( 'googlepayredsys', 'Error creating order from cart: ' . $e->getMessage() );
				wp_send_json_error( 'Could not create order.' );
				wp_die();
			}

			if ( ! $order_id ) {
				WCRed()->log( 'googlepayredsys', '== Error: Could not create order from cart ==' );
				wp_send_json_error( 'Invalid Order ID.' );
				wp_die();
			}
		}

		// Obtener el objeto del pedido.
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			WCRed()->log( 'googlepayredsys', '== Error: Pedido no encontrado para ID: ' . $order_id );
			wp_send_json_error( 'Invalid Order.' );
			wp_die();
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'Google Pay token received (base64): ' . $token_redsys );
			$decoded_token = base64_decode( $token_redsys, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			if ( false !== $decoded_token ) {
				WCRed()->log( 'googlepayredsys', 'Google Pay token decoded payload: ' . $decoded_token );
			} else {
				WCRed()->log( 'googlepayredsys', 'Google Pay token could not be base64 decoded.' );
			}
		}

		WCRed()->log( 'googlepayredsys', '$reference_redsys: ' . $reference_redsys );

		$gateway_title = __( 'Google Pay', 'woocommerce-redsys' );

		if ( '' !== $billing_email_request ) {
			$order->update_meta_data( '_gpay_billing_email_redsys', $billing_email_request );
			if ( is_callable( array( $order, 'set_billing_email' ) ) && '' === (string) $order->get_billing_email() ) {
				$order->set_billing_email( $billing_email_request );
			}
		}

		// Guardar el token y referencia en el pedido.
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			$gateways = WC()->payment_gateways()->payment_gateways();
			if ( isset( $gateways['googlepayredsys'] ) ) {
				$order->set_payment_method( $gateways['googlepayredsys'] );
				if ( is_callable( array( $gateways['googlepayredsys'], 'get_title' ) ) ) {
					$gateway_title = (string) $gateways['googlepayredsys']->get_title();
				}
			} else {
				$order->set_payment_method( 'googlepayredsys' );
			}
		} else {
			$order->set_payment_method( 'googlepayredsys' );
		}

		if ( is_callable( array( $order, 'set_payment_method_title' ) ) ) {
			$order->set_payment_method_title( $gateway_title );
		}

		$order->update_meta_data( '_gpay_token_redsys', $token_redsys );
		$order->update_meta_data( '_gpay_referencia_redsys', $reference_redsys );
		$order->save();

		WCRed()->log( 'googlepayredsys', 'Token y referencia guardados correctamente en el pedido.' );
		if ( 'yes' === $this->debug ) {
			$reloaded_payment_order = wc_get_order( $order_id );
			if ( $reloaded_payment_order ) {
				WCRed()->log(
					'googlepayredsys',
					sprintf(
						'Order payment method after save: method_id=%1$s method_title=%2$s',
						(string) $reloaded_payment_order->get_payment_method(),
						(string) $reloaded_payment_order->get_payment_method_title()
					)
				);
			}
		}

		// Captura y guarda dirección de envío si llega desde el front.
		$raw_shipping_address = isset( $_POST['shipping_address'] ) ? wp_unslash( $_POST['shipping_address'] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$decoded              = null;

		if ( is_array( $raw_shipping_address ) ) {
			$decoded = $raw_shipping_address;
		} elseif ( is_string( $raw_shipping_address ) ) {
			$raw_shipping_address = trim( $raw_shipping_address );
			if ( '' !== $raw_shipping_address ) {
				$decoded = json_decode( $raw_shipping_address, true );

				if ( is_null( $decoded ) && JSON_ERROR_NONE !== json_last_error() && 'yes' === $this->debug ) {
					WCRed()->log(
						'googlepayredsys',
						'Shipping address JSON could not be decoded: ' . json_last_error_msg()
					);
				}
			}
		}

		WCRed()->log( 'googlepayredsys', 'Shipping address JSON recibido: ' . print_r( $decoded, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		if ( is_array( $decoded ) ) {
			$decoded = wc_clean( $decoded );

			$full_name                      = isset( $decoded['name'] ) ? (string) $decoded['name'] : '';
			list( $first_name, $last_name ) = self::split_full_name( $full_name );
			if ( 'yes' === $this->debug ) {
				WCRed()->log(
					'googlepayredsys',
					sprintf(
						'Google Pay name parsed. full_name="%1$s" first_name="%2$s" last_name="%3$s"',
						$full_name,
						$first_name,
						$last_name
					)
				);
			}

			$country  = isset( $decoded['countryCode'] ) ? strtoupper( (string) $decoded['countryCode'] ) : '';
			$state    = isset( $decoded['administrativeArea'] ) ? (string) $decoded['administrativeArea'] : '';
			$city     = isset( $decoded['locality'] ) ? (string) $decoded['locality'] : '';
			$postcode = isset( $decoded['postalCode'] ) ? (string) $decoded['postalCode'] : '';

			if ( '' !== $country && '' !== $state && function_exists( 'WC' ) && WC()->countries ) {
				$states = WC()->countries->get_states( $country );
				if ( is_array( $states ) ) {
					$state_key = array_search( $state, $states, true );
					if ( false !== $state_key ) {
						$state = (string) $state_key;
					}
				}
			}

			$address_1 = isset( $decoded['address1'] ) ? (string) $decoded['address1'] : '';
			$address_2 = '';
			if ( isset( $decoded['address2'] ) ) {
				$address_2 = (string) $decoded['address2'];
			}
			if ( isset( $decoded['address3'] ) && '' !== (string) $decoded['address3'] ) {
				$address_2 = trim( $address_2 . ' ' . (string) $decoded['address3'] );
			}

			$phone = isset( $decoded['phoneNumber'] ) ? (string) $decoded['phoneNumber'] : '';

			$shipping_update = array();
			if ( '' !== $first_name ) {
				$shipping_update['first_name'] = $first_name;
			}
			if ( '' !== $last_name ) {
				$shipping_update['last_name'] = $last_name;
			}
			if ( '' !== $address_1 ) {
				$shipping_update['address_1'] = $address_1;
			}
			if ( '' !== $address_2 ) {
				$shipping_update['address_2'] = $address_2;
			}
			if ( '' !== $city ) {
				$shipping_update['city'] = $city;
			}
			if ( '' !== $state ) {
				$shipping_update['state'] = $state;
			}
			if ( '' !== $postcode ) {
				$shipping_update['postcode'] = $postcode;
			}
			if ( '' !== $country ) {
				$shipping_update['country'] = $country;
			}

				$billing_update = $shipping_update;
			if ( '' !== $billing_email_request ) {
				$billing_update['email'] = $billing_email_request;
			}
			if ( '' !== $phone ) {
				$billing_update['phone'] = $phone;
			}

			if ( ! empty( $shipping_update ) ) {
				$order->update_meta_data( '_gpay_shipping_address_redsys', $shipping_update );
			}
			if ( ! empty( $billing_update ) ) {
				$order->update_meta_data( '_gpay_billing_address_redsys', $billing_update );
			}
			if ( '' !== $billing_email_request ) {
				$order->update_meta_data( '_gpay_billing_email_redsys', $billing_email_request );
				if ( is_callable( array( $order, 'set_billing_email' ) ) ) {
					$order->set_billing_email( $billing_email_request );
				}
			}
			if ( '' !== $phone ) {
				$order->update_meta_data( '_gpay_billing_phone_redsys', $phone );
			}

			if ( ! empty( $shipping_update ) ) {
				$order->set_address( $shipping_update, 'shipping' );
			}
			if ( ! empty( $billing_update ) ) {
				$order->set_address( $billing_update, 'billing' );
			}

			if ( '' !== $phone ) {
				if ( is_callable( array( $order, 'set_shipping_phone' ) ) && is_callable( array( $order, 'get_shipping_phone' ) ) && '' === (string) $order->get_shipping_phone() ) {
					$order->set_shipping_phone( $phone );
				}
				if ( is_callable( array( $order, 'set_billing_phone' ) ) && '' === (string) $order->get_billing_phone() ) {
					$order->set_billing_phone( $phone );
				}
			}

			$order->save();
			WCRed()->log( 'googlepayredsys', 'Shipping/billing address updated in order.' );

			if ( 'yes' === $this->debug ) {
				$reloaded_order = wc_get_order( $order_id );
				if ( $reloaded_order ) {
					WCRed()->log( 'googlepayredsys', 'Order shipping address after save: ' . print_r( $reloaded_order->get_address( 'shipping' ), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
					WCRed()->log( 'googlepayredsys', 'Order billing address after save: ' . print_r( $reloaded_order->get_address( 'billing' ), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				} else {
					WCRed()->log( 'googlepayredsys', 'Could not reload order to verify addresses after save.' );
				}
			}
		}

		// Fallback: If shipping is set but billing is empty, copy shipping fields into billing (Express Checkout).
		$shipping_first_name = (string) $order->get_shipping_first_name();
		$shipping_last_name  = (string) $order->get_shipping_last_name();
		if ( '' !== $shipping_first_name && '' === $shipping_last_name && false !== strpos( $shipping_first_name, ' ' ) ) {
			list( $parsed_first_name, $parsed_last_name ) = self::split_full_name( $shipping_first_name );
			if ( '' !== $parsed_last_name ) {
				$order->set_shipping_first_name( $parsed_first_name );
				$order->set_shipping_last_name( $parsed_last_name );
				$shipping_first_name = $parsed_first_name;
				$shipping_last_name  = $parsed_last_name;
			}
		}

		$billing_updated_from_shipping = false;
		$billing_fallback              = array(
			'first_name' => $shipping_first_name,
			'last_name'  => $shipping_last_name,
			'address_1'  => (string) $order->get_shipping_address_1(),
			'address_2'  => (string) $order->get_shipping_address_2(),
			'city'       => (string) $order->get_shipping_city(),
			'state'      => (string) $order->get_shipping_state(),
			'postcode'   => (string) $order->get_shipping_postcode(),
			'country'    => (string) $order->get_shipping_country(),
		);

		foreach ( $billing_fallback as $key => $value ) {
			$billing_getter = "get_billing_{$key}";
			$billing_setter = "set_billing_{$key}";

			if ( ! is_callable( array( $order, $billing_getter ) ) || ! is_callable( array( $order, $billing_setter ) ) ) {
				continue;
			}

			if ( '' === (string) $order->{$billing_getter}() && '' !== (string) $value ) {
				$order->{$billing_setter}( $value );
				$billing_updated_from_shipping = true;
			}
		}

		if ( is_callable( array( $order, 'get_shipping_phone' ) ) && '' === (string) $order->get_billing_phone() ) {
			$shipping_phone = (string) $order->get_shipping_phone();
			if ( '' !== $shipping_phone ) {
				$order->set_billing_phone( $shipping_phone );
				$billing_updated_from_shipping = true;
			}
		}

		if ( $billing_updated_from_shipping ) {
			$order->save();
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'Billing address filled from shipping address (fallback).' );
			}
		}

		// Store billing email coming from Google Pay.
		if ( empty( $order->get_billing_email() ) && ! empty( $billing_email_request ) ) {
			$order->set_billing_email( $billing_email_request );
			$order->save();
		}

		// If a user exists for the email, associate the order to that user.
		$billing_email = $order->get_billing_email();
		if ( empty( $billing_email ) ) {
			$billing_email = (string) WCRed()->get_order_meta( $order_id, '_billing_email', true );
		}
		if ( empty( $billing_email ) && ! empty( $billing_email_request ) ) {
			$billing_email = $billing_email_request;
		}
		$billing_email = sanitize_email( $billing_email );
		if ( empty( $order->get_billing_email() ) && ! empty( $billing_email ) ) {
			$order->set_billing_email( $billing_email );
			$order->save();
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log(
				'googlepayredsys',
				sprintf(
					'Order-user association check. order_id=%1$s customer_id=%2$s billing_email=%3$s',
					(string) $order_id,
					(string) $order->get_customer_id(),
					$billing_email ? $billing_email : '[empty]'
				)
			);
		}

		if ( 0 === (int) $order->get_customer_id() ) {
			if ( is_user_logged_in() ) {
				$current_user_id = (int) get_current_user_id();
				if ( $current_user_id > 0 ) {
					$order->set_customer_id( $current_user_id );
					$order->update_meta_data( '_customer_user', $current_user_id );
					$order->save();
					WCRed()->log( 'googlepayredsys', 'Order associated with logged-in user ID: ' . $current_user_id );
				}
			} elseif ( ! empty( $billing_email ) ) {
				$user_id_by_email = email_exists( $billing_email );
				if ( $user_id_by_email ) {
					$order->set_customer_id( (int) $user_id_by_email );
					$order->update_meta_data( '_customer_user', (int) $user_id_by_email );
					$order->save();
					WCRed()->log( 'googlepayredsys', 'Order associated with existing user ID: ' . (int) $user_id_by_email );
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'No existing user found for billing email: ' . $billing_email );
				}
			}
		}

		// Subscriptions require a user account to store the recurring Redsys token.
		$this->maybe_ensure_subscription_customer( $order );

		// Si llega método de envío, aplícalo al pedido.
		$shipping_method_id = isset( $_POST['shipping_method_id'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method_id'] ) ) : '';
		$shipping_label     = isset( $_POST['shipping_method_label'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method_label'] ) ) : '';
		$shipping_cost_raw  = isset( $_POST['shipping_method_cost'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method_cost'] ) ) : '';
		$shipping_cost      = is_numeric( $shipping_cost_raw ) ? (float) $shipping_cost_raw : 0;

		WCRed()->log( 'googlepayredsys', "Shipping data recibida en process_payment: id=$shipping_method_id, label=$shipping_label, cost=$shipping_cost" );

		if ( ! empty( $shipping_method_id ) && false !== strpos( $shipping_method_id, ':' ) ) {
			list( $method, $instance_id ) = explode( ':', $shipping_method_id, 2 );
			$instance_id                  = absint( $instance_id );

			foreach ( $order->get_items( 'shipping' ) as $item_id => $existing_item ) {
				$order->remove_item( $item_id );
			}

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

			$item = new WC_Order_Item_Shipping();
			if ( $rate instanceof WC_Shipping_Rate ) {
				$item->set_shipping_rate( $rate );
			} else {
				$item->set_method_title( $shipping_label );
				$item->set_method_id( $method );
				$item->set_instance_id( $instance_id );
				$item->set_total( $shipping_cost );
			}

			if ( function_exists( 'WC' ) && WC()->session ) {
				WC()->session->set( 'chosen_shipping_methods', array( $shipping_method_id ) );
			}

			$order->add_item( $item );
			$order->calculate_totals();
			$order->save();

			WCRed()->log( 'googlepayredsys', 'Método de envío aplicado dentro de process_payment_googlepay_redsys.' );
		}

		// Save Express custom fields (DNI, user type, etc.) BEFORE calculating totals
		// so Autonomos can apply IRPF based on the user type.
		if ( function_exists( 'redsys_express_custom_fields' ) ) {
			redsys_express_custom_fields()->save_express_fields_to_order( $order, 'googlepayredsys' );
		}

		// IRPF debug: log order state before calculate_totals.
		WCRed()->log( 'googlepayredsys', 'IRPF DEBUG: billing_country=' . $order->get_billing_country() );
		WCRed()->log( 'googlepayredsys', 'IRPF DEBUG: _billing_user_type=' . $order->get_meta( '_billing_user_type', true ) );
		WCRed()->log( 'googlepayredsys', 'IRPF DEBUG: _wc_billing/autonomos/billing_user_type=' . $order->get_meta( '_wc_billing/autonomos/billing_user_type', true ) );
		WCRed()->log( 'googlepayredsys', 'IRPF DEBUG: order total BEFORE calculate_totals=' . $order->get_total() );

		// Recalculate totals now that user type is in order meta (IRPF will be applied if needed).
		$order->calculate_totals();
		$order->save();

		// IRPF debug: log order state after calculate_totals.
		WCRed()->log( 'googlepayredsys', 'IRPF DEBUG: order total AFTER calculate_totals=' . $order->get_total() );
		WCRed()->log( 'googlepayredsys', 'IRPF DEBUG: _billing_order_irpf=' . $order->get_meta( '_billing_order_irpf', true ) );

		// WooCommerce Subscriptions: create the subscription before payment is completed/authorized.
		if ( WCRed()->order_contains_subscription( $order_id ) ) {
			try {
				$this->maybe_process_subscriptions_checkout( $order );
			} catch ( Exception $e ) {
				WCRed()->log( 'googlepayredsys', 'WooCommerce Subscriptions checkout processing failed: ' . $e->getMessage() );
				wp_send_json_error( __( 'Subscription could not be created. Please try again.', 'woocommerce-redsys' ) );
				wp_die();
			}
		}

		// Logging requested: Before processing payment, log billing email and phone saved in order.
		WCRed()->log( 'googlepayredsys', 'Correo electrónico de facturación guardado en el pedido: ' . $order->get_billing_email() );
		WCRed()->log( 'googlepayredsys', 'Teléfono de facturación guardado en el pedido: ' . $order->get_billing_phone() );

		// Process payment using Blocks support logic (do NOT delegate to the classic gateway).
		$result = $this->process_payment( $order_id );

		if ( is_wp_error( $result ) ) {
			WCRed()->log( 'googlepayredsys', 'Error al procesar el pago en Redsys: ' . $result->get_error_message() );
			wp_send_json_error( 'Payment processing failed.' );
			wp_die();
		}

		// Log support response.
		WCRed()->log( 'googlepayredsys', '== Google Pay Blocks support process_payment response ==' );
		WCRed()->log( 'googlepayredsys', 'Result: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// If payment is already completed, empty the cart (Express Checkout flow).
		if ( isset( $result['result'] ) && 'success' === $result['result'] ) {
			$maybe_paid_order = wc_get_order( $order_id );
			if ( $maybe_paid_order instanceof WC_Order && $maybe_paid_order->is_paid() ) {
				if ( function_exists( 'WC' ) && isset( WC()->cart ) ) {
					WC()->cart->empty_cart();
				}
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'Cart emptied after successful Google Pay payment.' );
				}
			}
		}

		// Redirigir a la página de agradecimiento si el pago fue exitoso.
		if ( isset( $result['result'] ) && 'success' === $result['result'] ) {
			wp_send_json_success(
				array(
					'message'      => 'Payment processed successfully.',
					'redirect_url' => $result['redirect'],
				)
			);
		} else {
			wp_send_json_error( 'Payment failed in Redsys.' );
		}

		wp_die();
	}

	/**
	 * Process the payment and return the result
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return array|WP_Error
	 * @throws Exception Exception.
	 */
	public function process_payment( $order_id ) {
		WCRed()->log( 'googlepayredsys', 'process_payment() google pay redsys support' );

			$order = WCRed()->get_order( $order_id );
		if ( 'yes' === $this->debug && $order instanceof WC_Order ) {
			WCRed()->log( 'googlepayredsys', 'Order customer_id before payment: ' . (string) $order->get_customer_id() );
			WCRed()->log( 'googlepayredsys', 'Order billing address before payment: ' . print_r( $order->get_address( 'billing' ), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'googlepayredsys', 'Order shipping address before payment: ' . print_r( $order->get_address( 'shipping' ), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}
		$currency_codes      = WCRed()->get_currencies();
		$transaction_id2     = WCRed()->prepare_order_number( $order_id );
		$order_total_sign    = WCRed()->redsys_amount_format( $order->get_total() );
		$transaction_type    = '0';
		$user_id             = $order->get_customer_id();
		$gateway             = new WC_Gateway_GooglePay_Checkout();
		$secretsha256        = $gateway->get_redsys_sha256( $user_id ? $user_id : false );
		$customer            = $this->customer;
		$url_ok              = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $gateway->get_return_url( $order ) ) );
		$product_description = WCRed()->product_description( $order, $this->id );
		$merchant_name       = $gateway->commercename;
		$currency            = $currency_codes[ get_woocommerce_currency() ];
		$name                = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$lastname            = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );

		// Logging requested: After capturing billing meta data.
		WCRed()->log( 'googlepayredsys', 'Correo electrónico de facturación (meta): ' . WCRed()->get_order_meta( $order_id, '_billing_email', true ) );
		WCRed()->log( 'googlepayredsys', 'Teléfono de facturación (meta): ' . WCRed()->get_order_meta( $order_id, '_billing_phone', true ) );

		// Capturar referencia y token de los metadatos del pedido.
		$gpay_referencia_redsys = WCRed()->get_order_meta( $order_id, '_gpay_referencia_redsys', true );
		$ds_xpay_data_meta      = WCRed()->get_order_meta( $order_id, '_gpay_token_redsys', true );

		if ( empty( $gpay_referencia_redsys ) ) {
			WCRed()->log( 'googlepayredsys', '== Error: Google Pay referencia Redsys no encontrada en los metadatos del pedido ==' );
		}

		if ( empty( $ds_xpay_data_meta ) ) {
			WCRed()->log( 'googlepayredsys', '== Error: Token Google Pay Redsys no encontrado en los metadatos del pedido ==' );
		}

			// Use class properties for Redsys options.
			$ds_xpay_type       = $this->ds_xpay_type;
			$ds_xpay_origen     = $this->ds_xpay_origen;
			$dsmerchantterminal = $this->dsmerchantterminal;

			// Google Pay token is stored as base64 (btoa) to travel safely through POST/AJAX.
			$decoded_payload = '';
		if ( '' !== (string) $ds_xpay_data_meta ) {
			$decoded_payload = base64_decode( (string) $ds_xpay_data_meta, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			if ( false === $decoded_payload ) {
				$decoded_payload = '';
			}
		}

			$ds_xpay_data_to_send = (string) $ds_xpay_data_meta;

			// Log para verificar el contenido del token recuperado (raw/base64 y decoded).
			WCRed()->log( 'googlepayredsys', '$ds_xpay_data_meta (base64/raw): ' . (string) $ds_xpay_data_meta );
		if ( 'yes' === $this->debug && '' !== $decoded_payload ) {
			WCRed()->log( 'googlepayredsys', '$decoded_payload: ' . $decoded_payload );
		}
			WCRed()->log( 'googlepayredsys', '$ds_xpay_data_to_send length: ' . (string) strlen( $ds_xpay_data_to_send ) );
			WCRed()->log( 'googlepayredsys', '$gpay_referencia_redsys: ' . $gpay_referencia_redsys );

		$payment_args = array(
			'order_total_sign'         => $order_total_sign,
			'transaction_id2'          => $transaction_id2,
			'transaction_type'         => $transaction_type,
			'customer'                 => $customer,
			'currency'                 => $currency,
			'product_description'      => $product_description,
			'merchant_name'            => $merchant_name,
			'name'                     => $name,
			'lastname'                 => $lastname,
			'terminal'                 => $dsmerchantterminal,
			'secretsha256'             => $secretsha256,
			'ds_xpay_data'             => $ds_xpay_data_to_send,
			'notify_url'               => ( 'yes' === $gateway->not_use_https ) ? $gateway->notify_url_not_https : $gateway->notify_url,
			'google_referencia_redsys' => $gpay_referencia_redsys,
		);

		if ( $gateway->is_secure_terminal() || $this->is_secure_terminal() ) {
			return array(
				'result'   => 'success',
				'redirect' => $order->get_checkout_payment_url( true ),
			);
		}

		WCRed()->set_redsys_transient( $gpay_referencia_redsys, $order_id, 3600 );

		// Obtener la URL de Redsys dependiendo del modo (pruebas o producción).
		if ( 'yes' === WCRed()->get_redsys_option( 'testmode', 'googlepayredsys' ) ) {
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
		$miobj->set_parameter( 'DS_XPAYDATA', $ds_xpay_data_to_send );
		$miobj->set_parameter( 'DS_XPAYTYPE', $ds_xpay_type );
			$miobj->set_parameter( 'DS_XPAYORIGEN', $ds_xpay_origen );
			$miobj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', 'true' );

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

		WCRed()->log( 'googlepayredsys', ' ' );
		WCRed()->log( 'googlepayredsys', '$gpay_referencia_redsys: ' . $gpay_referencia_redsys );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_AMOUNT: ' . $order_total_sign );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_CURRENCY: ' . $currency );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_MERCHANTCODE: ' . $customer );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_ORDER: ' . $transaction_id2 );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TERMINAL: ' . $dsmerchantterminal );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $transaction_type );
		WCRed()->log( 'googlepayredsys', 'DS_XPAYDATA: ' . $ds_xpay_data_to_send );
		WCRed()->log( 'googlepayredsys', 'DS_XPAYTYPE: ' . $ds_xpay_type );
		WCRed()->log( 'googlepayredsys', 'DS_XPAYORIGEN: ' . $ds_xpay_origen );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_DIRECTPAYMENT: true' );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TITULAR: ' . WCRed()->clean_data( $name ) . ' ' . WCRed()->clean_data( $lastname ) );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $product_description ) );
		WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_MERCHANTNAME: ' . $merchant_name );
		WCRed()->log( 'googlepayredsys', ' ' );
		WCRed()->log( 'googlepayredsys', '$redsys_adr: ' . $redsys_adr );

		$version = 'HMAC_SHA256_V1';

		// Se generan los parámetros de la petición.
		$params    = $miobj->create_merchant_parameters();
		$signature = $miobj->create_merchant_signature( $secretsha256 );

		$response = wp_remote_post(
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

		WCRed()->log( 'googlepayredsys', ' ' );
		WCRed()->log( 'googlepayredsys', 'Response from Redsys: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		WCRed()->log( 'googlepayredsys', ' ' );

		if ( isset( $result['Ds_MerchantParameters'] ) && $result['Ds_MerchantParameters'] ) {
			$version     = $result['Ds_SignatureVersion']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$data        = $result['Ds_MerchantParameters']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$remote_sign = $result['Ds_Signature']; // phpcs:ignore WordPress.Security.NonceVerification.Missing

			$decodec = $miobj->decode_merchant_parameters( $data );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', ' ' );
				WCRed()->log( 'googlepayredsys', '$decodec: ' . $decodec );
				WCRed()->log( 'googlepayredsys', ' ' );
			}

			$decocec_json = json_decode( $decodec, true );

			if ( isset( $decocec_json['Ds_Response'] ) && '0000' === $decocec_json['Ds_Response'] ) {
				$ds_authorisation_code = isset( $decocec_json['Ds_AuthorisationCode'] ) ? $decocec_json['Ds_AuthorisationCode'] : false;
			} else {
				$ds_authorisation_code = false;
			}

			if ( $ds_authorisation_code ) {
				$data = array();
				$this->maybe_save_subscription_token_from_params( $order, is_array( $decocec_json ) ? $decocec_json : array() );
				$order->payment_complete();

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'payment_complete 1' );
				}

				if ( ! empty( $transaction_id2 ) ) {
					$data['_payment_order_number_redsys'] = $transaction_id2;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', '_payment_order_number_redsys saved: ' . $transaction_id2 );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '_payment_order_number_redsys NOT SAVED!!!' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}

				if ( ! empty( $dsmerchantterminal ) ) {
					$data['_payment_terminal_redsys'] = $dsmerchantterminal;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', '_payment_terminal_redsys saved: ' . $dsmerchantterminal );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '_payment_terminal_redsys NOT SAVED!!!' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}

				if ( ! empty( $ds_authorisation_code ) ) {
					$data['_authorisation_code_redsys'] = $ds_authorisation_code;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', '_authorisation_code_redsys saved: ' . $ds_authorisation_code );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '_authorisation_code_redsys NOT SAVED!!!' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}

				if ( ! empty( $currency ) ) {
					$data['_corruncy_code_redsys'] = $currency;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', '_corruncy_code_redsys saved: ' . $currency );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '_corruncy_code_redsys NOT SAVED!!!' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}

				if ( ! empty( $secretsha256 ) ) {
					$data['_redsys_secretsha256'] = $secretsha256;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '_redsys_secretsha256 NOT SAVED!!!' );
					WCRed()->log( 'googlepayredsys', ' ' );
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
				WCRed()->log( 'googlepayredsys', ' ' );
				WCRed()->log( 'googlepayredsys', 'Error: ' . $result['errorCode'] );
				WCRed()->log( 'googlepayredsys', ' ' );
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

		return array(
			'result'   => 'failure',
			'messages' => __( 'Unknown error.', 'woocommerce-redsys' ),
		);
	}
}
