<?php
/**
 * Google Pay Gateway
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 22.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

/**
 * WC_Gateway_Googlepay_Checkout class.
 *
 * @extends WC_Payment_Gateway
 */
class WC_Gateway_Googlepay_Checkout extends WC_Payment_Gateway {

	/**
	 * Constructor
	 *
	 * @var string
	 */
	public $id;

	/**
	 *
	 * The icon of the gateway
	 *
	 * @var string
	 */
	public $icon;

	/**
	 * $has_fields Whether or not the gateway has fields.
	 *
	 * @var bool
	 */
	public $has_fields;

	/**
	 * $liveurl The live URL for the gateway.
	 *
	 * @var string
	 */
	public $liveurl;

	/**
	 * $testurl The test URL for the gateway.
	 *
	 * @var string The test URL for the gateway.
	 */
	public $testurl;

	/**
	 * Test SHA256 for the gateway.
	 *
	 * @var string The test SHA256 for the gateway.
	 */
	public $testsha256;

	/**
	 * Test mode for the gateway.
	 *
	 * @var bool Whether the gateway is in test mode or not.
	 */
	public $testmode;

	/**
	 * The test environment URL for the gateway.
	 *
	 * @var string
	 */
	public $testurlenv;

	/**
	 * Title for the gateway.
	 *
	 * @var string The title of the payment method.
	 */
	public $method_title;

	/**
	 * Description for the gateway.
	 *
	 * @var string The description of the payment method.
	 */
	public $method_description;

	/**
	 * HTTPS for the gateway.
	 *
	 * @var bool Whether to use HTTPS or not.
	 */
	public $not_use_https;

	/**
	 * Notify URL for the gateway.
	 *
	 * @var string The notify URL for the gateway.
	 */
	public $notify_url;

	/**
	 * Notify URL without HTTPS for the gateway.
	 *
	 * @var string The notify URL without HTTPS for the gateway.
	 */
	public $notify_url_not_https;

	/**
	 * Merchant ID for the gateway.
	 *
	 * @var string The merchant ID for the gateway.
	 */
	public $g_merchant_id;

	/**
	 * XPay type for the gateway.
	 *
	 * @var string The XPay type for the gateway.
	 */
	public $xpay_type;

	/**
	 * XPay origin for the gateway.
	 *
	 * @var string The XPay origin for the gateway.
	 */
	public $xpay_origen;

	/**
	 * Title for the gateway.
	 *
	 * @var string The title of the gateway.
	 */
	public $title;

	/**
	 * Description for the gateway.
	 *
	 * @var string The description for the gateway.
	 */
	public $description;

	/**
	 * Customer for the gateway.
	 *
	 * @var string The customer for the gateway.
	 */
	public $customer;

	/**
	 * Commerce name for the gateway.
	 *
	 * @var string The commerce name for the gateway.
	 */
	public $commercename;

	/**
	 * Terminal for the gateway.
	 *
	 * @var string The terminal for the gateway.
	 */
	public $terminal;
	/**
	 * Terminal type (mixed/secure).
	 *
	 * @var string
	 */
	public $terminaltype;

	/**
	 * Secret SHA256 for the gateway.
	 *
	 * @var string The secret SHA256 for the gateway.
	 */
	public $secretsha256;

	/**
	 * Custom test SHA256 for the gateway.
	 *
	 * @var string The custom test SHA256 for the gateway.
	 */
	public $customtestsha256;

	/**
	 * Redsys language for the gateway.
	 *
	 * @var string The Redsys language for the gateway.
	 */
	public $redsyslanguage;

	/**
	 * Debug for the gateway.
	 *
	 * @var bool Whether the gateway is in debug mode or not.
	 */
	public $debug;

	/**
	 * Time to load the button for the gateway.
	 *
	 * @var string The time to load the button for the gateway.
	 */
	public $time_load_button;

	/**
	 * Test for user for the gateway.
	 *
	 * @var string The test for user for the gateway.
	 */
	public $testforuser;

	/**
	 * Test for user ID for the gateway.
	 *
	 * @var string The test for user ID for the gateway.
	 */
	public $testforuserid;

	/**
	 * Button checkout for the gateway.
	 *
	 * @var string The button checkout for the gateway.
	 */
	public $buttoncheckout;

	/**
	 * Button background color for the gateway.
	 *
	 * @var string The button background color for the gateway.
	 */
	public $butonbgcolor;

	/**
	 * Button text color for the gateway.
	 *
	 * @var string The button text color for the gateway.
	 */
	public $butontextcolor;

	/**
	 * Description for the Redsys gateway.
	 *
	 * @var string The description for the Redsys gateway.
	 */
	public $descripredsys;

	/**
	 * Test show gateway for the gateway.
	 *
	 * @var string The test show gateway for the gateway.
	 */
	public $testshowgateway;

	/**
	 * Button color for the gateway.
	 *
	 * @var string The button color for the gateway.
	 */
	public $button_color;

	/**
	 * Button type for the gateway.
	 *
	 * @var string The button type for the gateway.
	 */
	public $button_type;

	/**
	 * Button locale for the gateway.
	 *
	 * @var string The button locale for the gateway.
	 */
	public $button_locale;

	/**
	 * Log for the gateway.
	 *
	 * @var mixed The log for the gateway.
	 */
	public $log;

	/**
	 * Supports for the gateway.
	 *
	 * @var array The supported features for the gateway.
	 */
	public $supports;

	/**
	 * Enabled for the gateway.
	 *
	 * @var bool Whether the gateway is enabled or not.
	 */
	public $enabled;

	/**
	 * The live URL for the gateway.
	 *
	 * @var string
	 */
	public $liveurlrest;

	/**
	 * The test URL for the gateway.
	 *
	 * @var string
	 */
	public $testurlrest;
	/**
	 * Live URL for redirect flow.
	 *
	 * @var string
	 */
	public $liveurlredirect;
	/**
	 * Test URL for redirect flow.
	 *
	 * @var string
	 */
	public $testurlredirect;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->id = 'googlepayredsys';
		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'googlepayredsys' ) ) ) {
			$logo_url   = WCRed()->get_redsys_option( 'logo', 'googlepayredsys' );
			$this->icon = apply_filters( 'woocommerce_' . $this->id . '_iconn', $logo_url );
		} else {
			$this->icon = apply_filters( 'woocommerce_' . $this->id . '_icon', REDSYS_PLUGIN_URL_P . 'assets/images/GPay.svg' );
		}
		$this->has_fields           = true;
		$this->liveurl              = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->liveurlrest          = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->liveurlredirect      = 'https://sis.redsys.es/sis/realizarPago';
		$this->testsha256           = 'sq7HjrUOBfKmC576ILgskD5srU870gJ7';
		$this->testmode             = WCRed()->get_redsys_option( 'testmode', 'googlepayredsys' );
		$this->testurlenv           = WCRed()->get_redsys_option( 'testurlenv', 'googlepayredsys' );

		// Set test URLs based on selected environment (default: sis-t).
		$test_base_url         = 'sis-i' === $this->testurlenv ? 'https://sis-i.redsys.es:25443' : 'https://sis-t.redsys.es:25443';
		$this->testurl         = $test_base_url . '/sis/rest/trataPeticionREST';
		$this->testurlrest     = $test_base_url . '/sis/rest/trataPeticionREST';
		$this->testurlredirect = $test_base_url . '/sis/realizarPago';
		$this->method_title         = __( 'Google Pay Checkout Premium (by José Conti)', 'woocommerce-redsys' );
		$this->method_description   = __( 'Google Pay Checkout adding the Gpay Button in the checkout.', 'woocommerce-redsys' );
		$this->not_use_https        = WCRed()->get_redsys_option( 'not_use_https', 'googlepayredsys' );
		$this->notify_url           = add_query_arg( 'wc-api', 'WC_Gateway_' . $this->id, WCRed()->get_notify_home_url( true ) );
		$this->notify_url_not_https = str_replace( 'https:', 'http:', add_query_arg( 'wc-api', 'WC_Gateway_' . $this->id, WCRed()->get_notify_home_url( true ) ) );
		// Load the settings.
		$this->init_form_fields();
		$this->init_settings();
		// Define user set variables.
		$this->g_merchant_id    = WCRed()->get_redsys_option( 'g_merchant_id', 'googlepayredsys' );
		$this->xpay_type        = 'Google';
		$this->xpay_origen      = 'WEB';
		$this->title            = WCRed()->get_redsys_option( 'title', 'googlepayredsys' );
		$this->description      = WCRed()->get_redsys_option( 'description', 'googlepayredsys' );
		$this->customer         = WCRed()->get_redsys_option( 'customer', 'googlepayredsys' );
		$this->commercename     = WCRed()->get_redsys_option( 'commercename', 'googlepayredsys' );
		$this->terminal         = WCRed()->get_redsys_option( 'terminal', 'googlepayredsys' );
		$this->terminaltype     = WCRed()->get_redsys_option( 'terminaltype', 'googlepayredsys' );
		$this->secretsha256     = WCRed()->get_redsys_option( 'secretsha256', 'googlepayredsys' );
		$this->customtestsha256 = WCRed()->get_redsys_option( 'customtestsha256', 'googlepayredsys' );
		$this->redsyslanguage   = WCRed()->get_redsys_option( 'redsyslanguage', 'googlepayredsys' );
		$this->debug            = WCRed()->get_redsys_option( 'debug', 'googlepayredsys' );
		$this->time_load_button = WCRed()->get_redsys_option( 'time_load_button', 'googlepayredsys' );
		$this->testforuser      = WCRed()->get_redsys_option( 'testforuser', 'googlepayredsys' );
		$this->testforuserid    = WCRed()->get_redsys_option( 'testforuserid', 'googlepayredsys' );
		$this->buttoncheckout   = WCRed()->get_redsys_option( 'buttoncheckout', 'googlepayredsys' );
		$this->butonbgcolor     = WCRed()->get_redsys_option( 'butonbgcolor', 'googlepayredsys' );
		$this->butontextcolor   = WCRed()->get_redsys_option( 'butontextcolor', 'googlepayredsys' );
		$this->descripredsys    = WCRed()->get_redsys_option( 'descripredsys', 'googlepayredsys' );
		$this->testshowgateway  = WCRed()->get_redsys_option( 'testshowgateway', 'googlepayredsys' );
		$this->button_color     = WCRed()->get_redsys_option( 'button_color', 'googlepayredsys' );
		$this->button_type      = WCRed()->get_redsys_option( 'button_type', 'googlepayredsys' );
		$this->button_locale    = WCRed()->get_redsys_option( 'button_locale', 'googlepayredsys' );
		$this->supports         = array(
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
			'redsys_preauth',
			'redsys_token_r',
			'aswc_subscriptions',
			'wbte_wc_subscriptions',
			'wpsubscription_subscriptions',
			'cart_checkout_blocks',
		);
		add_action( 'valid_' . $this->id . '_standard_ipn_request', array( $this, 'successful_request' ) );

		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );

		// Payment listener/API hook.
		add_action( 'woocommerce_api_wc_gateway_' . $this->id, array( $this, 'check_ipn_response' ) );

		// Google Pay JS.
		add_action( 'wp_enqueue_scripts', array( $this, 'load_google_pay_js' ) );

		// Save checkout data form Google Pay.
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_field_update_order_meta' ) );

		// WooCommerce Subscriptions (WCS) renewals: delegate renewals to the Redsys tokenized flow.
		if ( class_exists( 'WC_Subscriptions_Order' ) ) {
			add_action( 'woocommerce_scheduled_subscription_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );
		}

		// Advanced Subscriptions for WooCommerce.
		add_action( 'advanced_scheduled_subscription_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );
		add_filter( 'aswc_jc_process_renewal_payment_' . $this->id, array( $this, 'aswc_process_renewal_payment' ), 10, 5 );

		// WBTE WC Subscriptions.
		add_action( 'wbte_subscription_scheduled_renewal_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );
		add_filter( 'wbte_subscription_payment_meta', array( $this, 'wbte_add_subscription_payment_meta' ), 10, 2 );
		add_action( 'wbte_subscription_activated_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
		add_action( 'wbte_subscription_on-hold_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
		add_action( 'wbte_subscription_cancelled_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
		add_action( 'wbte_subscription_expired_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );

		// YITH WooCommerce Subscription renewals.
		add_action( 'ywsbs_pay_renew_order_with_' . $this->id, array( $this, 'renew_yith_subscription' ), 10, 2 );

		// SUMO Subscriptions.
		add_filter( 'sumosubscriptions_available_payment_gateways', __CLASS__ . '::add_subscription_supports' );

		// WPSubscription (ConversWP) subscriptions.
		add_action( 'subscrpt_after_create_renew_order', array( $this, 'wpsubscription_process_renewal_payment' ), 10, 4 );
		add_filter( 'subscrpt_before_saving_renewal_order', array( $this, 'wpsubscription_copy_redsys_meta' ), 10, 3 );

		if ( ! $this->is_valid_for_use() ) {
			$this->enabled = false;
		}
	}

	/**
	 * Process scheduled subscription payments (renewals).
	 *
	 * Google Pay subscriptions store a Redsys subscription token (R) during the initial payment.
	 * Renewals are charged using the Redsys gateway tokenized flow.
	 *
	 * @param float    $amount_to_charge Amount to charge.
	 * @param WC_Order $renewal_order Renewal order.
	 *
	 * @return void
	 */
	public function doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order ) {
		if ( ! ( $renewal_order instanceof WC_Order ) ) {
			$renewal_order = wc_get_order( $renewal_order );
		}

		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( isset( $gateways['redsys'] ) && is_callable( array( $gateways['redsys'], 'doing_scheduled_subscription_payment' ) ) ) {
			$gateways['redsys']->doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order );
			return;
		}

		if ( $renewal_order instanceof WC_Order ) {
			$renewal_order->update_status(
				'failed',
				__( 'Redsys gateway is required to process subscription renewals for Google Pay.', 'woocommerce-redsys' )
			);
		}
	}
	/**
	 * Renew YITH Subscription.
	 *
	 * Handles the ywsbs_pay_renew_order_with_{gateway_id} action from YITH WooCommerce Subscription.
	 * Delegates to the Redsys gateway tokenized flow.
	 *
	 * @param WC_Order $renewal_order   Renewal order.
	 * @param bool     $is_manual_renew Whether this is a manual renewal.
	 * @return bool
	 */
	public function renew_yith_subscription( $renewal_order = null, $is_manual_renew = null ) {
		if ( ! ( $renewal_order instanceof WC_Order ) ) {
			$renewal_order = wc_get_order( $renewal_order );
		}

		if ( ! $renewal_order ) {
			return false;
		}

		$order_id    = $renewal_order->get_id();
		$redsys_done = WCRed()->get_order_meta( $order_id, '_redsys_done', true );

		if ( 'yes' === $redsys_done ) {
			return true;
		}

		$amount_to_charge = $renewal_order->get_total();

		// Delegate to Redsys gateway.
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			if ( function_exists( 'ywsbs_register_failed_payment' ) ) {
				ywsbs_register_failed_payment( $renewal_order, 'Error: WooCommerce not available' );
			}
			return false;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( isset( $gateways['redsys'] ) && is_callable( array( $gateways['redsys'], 'doing_scheduled_subscription_payment' ) ) ) {
			$result = $gateways['redsys']->doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order );
			if ( ( false === $result || is_wp_error( $result ) ) && function_exists( 'ywsbs_register_failed_payment' ) ) {
				if ( is_wp_error( $result ) ) {
					$error_data = $result->get_error_data();
					$error_code = is_array( $error_data ) && ! empty( $error_data['errorCode'] ) ? $error_data['errorCode'] : '';
					$error_desc = ! empty( $error_code ) ? WCRed()->get_error( $error_code ) : '';
					$error_msg  = $result->get_error_message() . ( $error_desc ? ' (' . $error_desc . ')' : '' );
				} else {
					$error_msg = 'Error: YITH Google Pay renewal failed';
				}
				ywsbs_register_failed_payment( $renewal_order, $error_msg );
			}
			return false === $result || is_wp_error( $result ) ? false : $result;
		}

		// Redsys gateway not available.
		if ( function_exists( 'ywsbs_register_failed_payment' ) ) {
			ywsbs_register_failed_payment( $renewal_order, 'Error: Redsys gateway required for Google Pay renewals' );
		}
		return false;
	}
	/**
	 * Process ASWC (Advanced Subscriptions for WooCommerce) renewal payment.
	 *
	 * Delegates to the Redsys gateway tokenized flow.
	 *
	 * @param bool     $status          Current status.
	 * @param int      $order_id        Order ID.
	 * @param float    $amount          Amount to charge.
	 * @param int      $subscription_id Subscription ID.
	 * @param WC_Order $order           Order object.
	 *
	 * @return bool True if payment was successful, false otherwise.
	 */
	public function aswc_process_renewal_payment( $status, $order_id, $amount, $subscription_id, $order ) {

		if ( ! ( $order instanceof WC_Order ) ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order ) {
			return false;
		}

		$redsys_done = WCRed()->get_order_meta( $order_id, '_redsys_done', true );

		if ( 'yes' === $redsys_done ) {
			return true;
		}

		// Delegate to Redsys gateway.
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return false;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( isset( $gateways['redsys'] ) && is_callable( array( $gateways['redsys'], 'doing_scheduled_subscription_payment' ) ) ) {
			$result = $gateways['redsys']->doing_scheduled_subscription_payment( $amount, $order );
			return false === $result || is_wp_error( $result ) ? false : $result;
		}

		return false;
	}
	/**
	 * Add Redsys payment meta to WBTE subscription admin display.
	 *
	 * @param array  $payment_meta Current payment meta.
	 * @param object $subscription WBTE Subscription object.
	 * @return array
	 */
	public function wbte_add_subscription_payment_meta( $payment_meta, $subscription ) {

		if ( $this->id !== $subscription->get_payment_method() ) {
			return $payment_meta;
		}

		$payment_meta[ $this->id ] = array(
			'post_meta' => array(
				'_payment_order_number_redsys' => array(
					'value' => $subscription->get_meta( '_payment_order_number_redsys', true ),
					'label' => __( 'Redsys Order Number', 'woocommerce-redsys' ),
				),
				'_payment_terminal_redsys'     => array(
					'value' => $subscription->get_meta( '_payment_terminal_redsys', true ),
					'label' => __( 'Redsys Terminal', 'woocommerce-redsys' ),
				),
				'_authorisation_code_redsys'   => array(
					'value' => $subscription->get_meta( '_authorisation_code_redsys', true ),
					'label' => __( 'Redsys Authorisation Code', 'woocommerce-redsys' ),
				),
			),
		);

		return $payment_meta;
	}
	/**
	 * Log WBTE subscription status changes for Google Pay gateway.
	 *
	 * @param object $subscription WBTE Subscription object.
	 */
	public function wbte_log_subscription_status_change( $subscription ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'WBTE Subscription #' . $subscription->get_id() . ' status changed to: ' . $subscription->get_status() );
		}
	}
	/**
	 * Add gateway to SUMO Subscriptions available gateways.
	 *
	 * @param array $subscription_gateways Subscription gateways.
	 * @return array
	 */
	public static function add_subscription_supports( $subscription_gateways ) {
		$subscription_gateways[] = 'googlepayredsys';
		return $subscription_gateways;
	}
	/**
	 * Renew SUMO Subscription.
	 *
	 * Handles SUMO Subscriptions renewals by delegating to the Redsys gateway tokenized flow.
	 *
	 * @param bool     $bool            Whether payment was successful.
	 * @param int      $subscription_id Subscription ID.
	 * @param WC_Order $renewal_order   Renewal order.
	 * @param bool     $retry           Whether this is a retry.
	 * @return bool
	 */
	public function renew_sumo_subscription( $bool, $subscription_id, $renewal_order, $retry = false ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.boolFound
		if ( ! ( $renewal_order instanceof WC_Order ) ) {
			$renewal_order = wc_get_order( $renewal_order );
		}

		if ( ! $renewal_order ) {
			return false;
		}

		$order_id         = $renewal_order->get_id();
		$amount_to_charge = $renewal_order->get_total();
		$redsys_done      = WCRed()->get_order_meta( $order_id, '_redsys_done', true );
		$user_id          = function_exists( 'sumo_get_subscription_payment' ) ? sumo_get_subscription_payment( $subscription_id, 'payment_key' ) : 0;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', '/****************************/' );
			WCRed()->log( 'googlepayredsys', '       Once upon a time       ' );
			WCRed()->log( 'googlepayredsys', '/****************************/' );
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', '/********************************************/' );
			WCRed()->log( 'googlepayredsys', '  Doing SUMO scheduled_subscription_payment   ' );
			WCRed()->log( 'googlepayredsys', '/********************************************/' );
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', '$order_id: ' . $order_id );
			WCRed()->log( 'googlepayredsys', '$user_id: ' . $user_id );
		}

		if ( 'yes' === $redsys_done ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'Payment is complete EXIT' );
				WCRed()->log( 'googlepayredsys', '/******************************************/' );
				WCRed()->log( 'googlepayredsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'googlepayredsys', '/******************************************/' );
			}
			return true;
		}

		if ( ! $user_id ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'SUMO subscription without user id, aborting' );
			}
			return false;
		}

		// Delegate to Redsys gateway.
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return false;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( isset( $gateways['redsys'] ) && is_callable( array( $gateways['redsys'], 'doing_scheduled_subscription_payment' ) ) ) {
			$result = $gateways['redsys']->doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order );
			if ( ( false === $result || is_wp_error( $result ) ) && function_exists( 'ywsbs_register_failed_payment' ) ) {
				if ( is_wp_error( $result ) ) {
					$error_data = $result->get_error_data();
					$error_code = is_array( $error_data ) && ! empty( $error_data['errorCode'] ) ? $error_data['errorCode'] : '';
					$error_desc = ! empty( $error_code ) ? WCRed()->get_error( $error_code ) : '';
					$error_msg  = $result->get_error_message() . ( $error_desc ? ' (' . $error_desc . ')' : '' );
				} else {
					$error_msg = 'Error: SUMO Google Pay renewal failed';
				}
				ywsbs_register_failed_payment( $renewal_order, $error_msg );
			}
			return false === $result || is_wp_error( $result ) ? false : $result;
		}

		return false;
	}
	/**
	 * Copy Redsys payment metadata from original order to WPSubscription renewal order.
	 *
	 * Hooked to: subscrpt_before_saving_renewal_order (filter).
	 *
	 * @param WC_Order $new_order       New renewal order.
	 * @param WC_Order $old_order       Original/parent order.
	 * @param int      $subscription_id WPSubscription subscription ID.
	 * @return WC_Order Modified new order.
	 */
	public function wpsubscription_copy_redsys_meta( $new_order, $old_order, $subscription_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed

		if ( ! $old_order instanceof WC_Order || $this->id !== $old_order->get_payment_method() ) {
			return $new_order;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', '/***********************************************/' );
			WCRed()->log( 'googlepayredsys', '  WPSubscription: Copying Redsys meta            ' );
			WCRed()->log( 'googlepayredsys', '  From order #' . $old_order->get_id() . ' to renewal #' . $new_order->get_id() );
			WCRed()->log( 'googlepayredsys', '/***********************************************/' );
		}

		$meta_keys = array(
			'_payment_order_number_redsys',
			'_payment_terminal_redsys',
			'_authorisation_code_redsys',
			'_corruncy_code_redsys',
			'_redsys_secretsha256',
			'_order_fuc_redsys',
		);

		foreach ( $meta_keys as $meta_key ) {
			$value = WCRed()->get_order_meta( $old_order->get_id(), $meta_key, true );
			if ( ! empty( $value ) ) {
				$new_order->update_meta_data( $meta_key, $value );
			}
		}

		$new_order->set_payment_method( $this->id );
		$new_order->set_payment_method_title( $old_order->get_payment_method_title() );

		return $new_order;
	}
	/**
	 * Process WPSubscription renewal payment via Redsys tokenized charge.
	 *
	 * Hooked to: subscrpt_after_create_renew_order (action).
	 *
	 * @param WC_Order $new_order       Renewal order object.
	 * @param WC_Order $old_order       Original/parent order object.
	 * @param int      $subscription_id WPSubscription subscription post ID.
	 * @param bool     $is_early_renewal Whether this is an early renewal.
	 */
	public function wpsubscription_process_renewal_payment( $new_order, $old_order, $subscription_id, $is_early_renewal = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed

		if ( ! $new_order instanceof WC_Order ) {
			return;
		}

		if ( $this->id !== $new_order->get_payment_method() ) {
			return;
		}

		$order_id    = $new_order->get_id();
		$redsys_done = WCRed()->get_order_meta( $order_id, '_redsys_done', true );

		if ( 'yes' === $redsys_done ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'WPSubscription: Renewal #' . $order_id . ' already paid (_redsys_done), skipping.' );
			}
			return;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', '/***********************************************/' );
			WCRed()->log( 'googlepayredsys', '  WPSubscription: Processing renewal payment     ' );
			WCRed()->log( 'googlepayredsys', '/***********************************************/' );
			WCRed()->log( 'googlepayredsys', 'Renewal Order #' . $order_id );
			WCRed()->log( 'googlepayredsys', 'Subscription #' . $subscription_id );
			WCRed()->log( 'googlepayredsys', 'Amount: ' . $new_order->get_total() );
		}

		$this->doing_scheduled_subscription_payment( $new_order->get_total(), $new_order );
	}
	/**
	 * Check if this gateway is enabled and available with the current currency.
	 *
	 * @return bool
	 */
	public function is_valid_for_use() {
		if ( ! in_array( get_woocommerce_currency(), WCRed()->allowed_currencies(), true ) ) {
			return false;
		} else {
			return true;
		}
	}

	/**
	 * Admin Panel Options
	 *
	 * @since 6.0.0
	 */
	public function admin_options() {
		$back_url = admin_url( 'admin.php?page=wc-settings&tab=checkout' );
		?>
		<h3>
			<a href="<?php echo esc_url( $back_url ); ?>" style="text-decoration: none; color: inherit; margin-right: 6px;">&lt;</a>
			<?php esc_html_e( 'Google Pay (by José Conti)', 'woocommerce-redsys' ); ?>
		</h3>
		<p><?php esc_html_e( 'Google Pay works by Showing a Google Pay buttom at Checkout', 'woocommerce-redsys' ); ?></p>
		<?php
		WCRed()->return_help_notice();
		if ( class_exists( 'SitePress' ) ) {
			?>
			<div class="updated fade"><h4><?php esc_html_e( 'Attention! WPML detected.', 'woocommerce-redsys' ); ?></h4>
				<p><?php esc_html_e( 'The Gateway will be shown in the customer language. The option "Language Gateway" is not taken into consideration', 'woocommerce-redsys' ); ?></p>
			</div>
		<?php } ?>
		<?php if ( $this->is_valid_for_use() ) : ?>
			<table class="form-table">
				<?php
				// Generate the HTML For the settings form.
				$this->generate_settings_html();
				?>
			</table><!--/.form-table-->
			<?php
			else :
				$currencies          = WCRed()->allowed_currencies();
				$formated_currencies = '';

				foreach ( $currencies as $currency ) {
					$formated_currencies .= $currency . ', ';
				}
				?>
				<div class="inline error"><p><strong><?php esc_html_e( 'Gateway Disabled', 'woocommerce-redsys' ); ?></strong>: 
				<?php
				esc_html_e( 'Servired/RedSys only support ', 'woocommerce-redsys' );
				echo esc_html( $formated_currencies );
				?>
		</p></div>
				<?php
			endif;
	}
	/**
	 * Initialise Gateway Settings Form Fields
	 *
	 * @return void
	 */
	public function init_form_fields() {

		$options    = array();
		$selections = (array) WCRed()->get_redsys_option( 'testforuserid', 'googlepayredsys' );

		if ( count( $selections ) !== 0 ) {
			foreach ( $selections as $user_id ) {
				if ( ! empty( $user_id ) ) {
					$user_data  = get_userdata( $user_id );
					$user_email = $user_data->user_email;
					if ( ! empty( esc_html( $user_email ) ) ) {
						$options[ esc_html( $user_id ) ] = esc_html( $user_email );
					}
				}
			}
		}

		$options_show    = array();
		$selections_show = (array) WCRed()->get_redsys_option( 'testshowgateway', 'googlepayredsys' );
		if ( count( $selections_show ) !== 0 ) {
			foreach ( $selections_show as $user_id ) {
				if ( ! empty( $user_id ) ) {
					$user_data  = get_userdata( $user_id );
					$user_email = $user_data->user_email;
					if ( ! empty( esc_html( $user_email ) ) ) {
						$options_show[ esc_html( $user_id ) ] = esc_html( $user_email );
					}
				}
			}
		}

		$this->form_fields = array(
			'enabled'          => array(
				'title'   => __( 'Enable/Disable', 'woocommerce-redsys' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable Google Pay', 'woocommerce-redsys' ),
				'default' => 'no',
			),
			'title'            => array(
				'title'       => __( 'Title', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This controls the title which the user sees during checkout.', 'woocommerce-redsys' ),
				'default'     => __( 'Google Pay', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'description'      => array(
				'title'       => __( 'Description', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'description' => __( 'This controls the description which the user sees during checkout.', 'woocommerce-redsys' ),
				'default'     => __( 'Pay via Gpay With your Google Account.', 'woocommerce-redsys' ),
			),
			'expressonproduct' => array(
				'title'       => __( 'Express Checkout on Product Pages', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable Google Pay Express button on product pages', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => __( 'Display Google Pay button on individual product pages for quick checkout.', 'woocommerce-redsys' ),
			),
			'blockpaymenttype' => array(
				'title'       => __( 'Payment type in blocks checkout', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Choose how Google Pay appears in the WooCommerce blocks checkout.', 'woocommerce-redsys' ),
				'default'     => 'express',
				'desc_tip'    => true,
				'options'     => array(
					'express'  => __( 'Express Mode (button at the top of checkout)', 'woocommerce-redsys' ),
					'standard' => __( 'Standard Mode (in the payment methods list)', 'woocommerce-redsys' ),
				),
			),
			'logo'             => array(
				'title'       => __( 'Gateway logo at checkout', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add link to image logo for Gateway at checkout.', 'woocommerce-redsys' ),
			),
			'g_merchant_id'    => array(
				'title'       => __( 'Google Merchant ID', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Google Merchant ID', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'time_load_button' => array(
				'title'       => __( 'Time to load the button', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Time to load the button in milliseconds', 'woocommerce-redsys' ),
				'default'     => '2500',
				'desc_tip'    => true,
			),
			'customer'         => array(
				'title'       => __( 'Commerce number (FUC)', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Commerce number (FUC) provided by your bank.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'commercename'     => array(
				'title'       => __( 'Commerce Name', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Commerce Name', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'terminal'         => array(
				'title'       => __( 'Terminal number', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Terminal number provided by your bank.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'terminaltype'     => array(
				'title'       => __( 'Terminal type', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Choose whether the terminal is Mixed or Secure.', 'woocommerce-redsys' ),
				'default'     => 'secure',
				'options'     => array(
					'mixed'  => __( 'Mixed', 'woocommerce-redsys' ),
					'secure' => __( 'Secure', 'woocommerce-redsys' ),
				),
			),
			'descripredsys'    => array(
				'title'       => __( 'Redsys description', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Chose what to show in Redsys as description.', 'woocommerce-redsys' ),
				'default'     => 'order',
				'options'     => array(
					'order' => __( 'Order ID', 'woocommerce-redsys' ),
					'id'    => __( 'List of products ID', 'woocommerce-redsys' ),
					'name'  => __( 'List of products name', 'woocommerce-redsys' ),
					'sku'   => __( 'List of products SKU', 'woocommerce-redsys' ),
				),
			),
			'not_use_https'    => array(
				'title'       => __( 'HTTPS SNI Compatibility', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Activate SNI Compatibility.', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => sprintf( __( 'If you are using HTTPS and Redsys don\'t support your certificate, example Lets Encrypt, you can deactivate HTTPS notifications. WARNING: If you are forcing redirection to HTTPS with htaccess, you need to add an exception for notification URL', 'woocommerce-redsys' ) ),
			),
			'secretsha256'     => array(
				'title'       => __( 'Encryption secret passphrase SHA-256', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Encryption secret passphrase SHA-256 provided by your bank.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'customtestsha256' => array(
				'title'       => __( 'TEST MODE: Encryption secret passphrase SHA-256', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Encryption secret passphrase SHA-256 provided by your bank for test mode.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'button_color'     => array(
				'title'       => __( 'Google Pay Button Color', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Chose GPay button color.', 'woocommerce-redsys' ),
				'default'     => 'black',
				'options'     => array(
					'black' => __( 'Black', 'woocommerce-redsys' ),
					'white' => __( 'White', 'woocommerce-redsys' ),
				),
			),
			'button_type'      => array(
				'title'       => __( 'Google Pay Button Type', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Chose Button Type.', 'woocommerce-redsys' ),
				'default'     => 'buy',
				'options'     => array(
					'buy'       => __( 'buy', 'woocommerce-redsys' ),
					'book'      => __( 'book', 'woocommerce-redsys' ),
					'checkout'  => __( 'checkout', 'woocommerce-redsys' ),
					'donate'    => __( 'donate', 'woocommerce-redsys' ),
					'order'     => __( 'order', 'woocommerce-redsys' ),
					'pay'       => __( 'pay', 'woocommerce-redsys' ),
					'plain'     => __( 'plain', 'woocommerce-redsys' ),
					'subscribe' => __( 'subscribe', 'woocommerce-redsys' ),
				),
			),
			'button_locale'    => array(
				'title'       => __( 'Google Pay Button Language', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Chose Button Language.', 'woocommerce-redsys' ),
				'default'     => 'es',
				'options'     => array(
					'es' => __( 'Spanish', 'woocommerce-redsys' ),
					'ar' => __( 'Arabic', 'woocommerce-redsys' ),
					'bg' => __( 'Bulgarian', 'woocommerce-redsys' ),
					'ca' => __( 'Catalan', 'woocommerce-redsys' ),
					'zh' => __( 'Chinese', 'woocommerce-redsys' ),
					'hr' => __( 'Croatian', 'woocommerce-redsys' ),
					'cs' => __( 'Czech', 'woocommerce-redsys' ),
					'da' => __( 'Danish', 'woocommerce-redsys' ),
					'nl' => __( 'Dutch', 'woocommerce-redsys' ),
					'en' => __( 'English', 'woocommerce-redsys' ),
					'et' => __( 'Estonian', 'woocommerce-redsys' ),
					'fi' => __( 'Finnish', 'woocommerce-redsys' ),
					'fr' => __( 'French', 'woocommerce-redsys' ),
					'de' => __( 'German', 'woocommerce-redsys' ),
					'el' => __( 'Greek', 'woocommerce-redsys' ),
					'id' => __( 'Indonesian', 'woocommerce-redsys' ),
					'it' => __( 'Italian', 'woocommerce-redsys' ),
					'ja' => __( 'Japanese', 'woocommerce-redsys' ),
					'ko' => __( 'Korean', 'woocommerce-redsys' ),
					'ms' => __( 'Malay', 'woocommerce-redsys' ),
					'no' => __( 'Norwegian', 'woocommerce-redsys' ),
					'pl' => __( 'Polish', 'woocommerce-redsys' ),
					'pt' => __( 'Portuguese', 'woocommerce-redsys' ),
					'ru' => __( 'Russian', 'woocommerce-redsys' ),
					'sr' => __( 'Serbian', 'woocommerce-redsys' ),
					'sk' => __( 'Slovak', 'woocommerce-redsys' ),
					'sl' => __( 'Slovenian', 'woocommerce-redsys' ),
					'sv' => __( 'Swedish', 'woocommerce-redsys' ),
					'th' => __( 'Thai', 'woocommerce-redsys' ),
					'tr' => __( 'Turkish', 'woocommerce-redsys' ),
					'uk' => __( 'Ukrainian', 'woocommerce-redsys' ),
				),
			),
			'testmode'         => array(
				'title'       => __( 'Running in test mode', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Running in test mode', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => sprintf( __( 'Select this option for the initial testing required by your bank, deselect this option once you pass the required test phase and your production environment is active.', 'woocommerce-redsys' ) ),
			),
			'testurlenv'       => array(
				'title'       => __( 'Test Environment URL', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Select the Redsys test environment URL. SIS-T is the default test environment. SIS-I is an alternative test environment provided by some banks.', 'woocommerce-redsys' ),
				'default'     => 'sis-t',
				'options'     => array(
					'sis-t' => 'https://sis-t.redsys.es:25443 (SIS-T)',
					'sis-i' => 'https://sis-i.redsys.es:25443 (SIS-I)',
				),
			),
			'testshowgateway'  => array(
				'title'       => __( 'Show to this users', 'woocommerce-redsys' ),
				'type'        => 'multiselect',
				'label'       => __( 'Show the gateway in the chcekout when it is in test mode', 'woocommerce-redsys' ),
				'class'       => 'js-woo-show-gateway-test-settings',
				'id'          => 'woocommerce_redsys_showtestforuserid',
				'options'     => $options_show,
				'default'     => '',
				'description' => sprintf( __( 'Select users that will see the gateway when it is in test mode. If no users are selected, will be shown to all users', 'woocommerce-redsys' ) ),
			),
			'testforuser'      => array(
				'title'       => __( 'Running in test mode for a user', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Running in test mode for a user', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => sprintf( __( 'The user selected below will use the terminal in test mode. Other users will continue to use live mode unless you have the "Running in test mode" option checked.', 'woocommerce-redsys' ) ),
			),
			'testforuserid'    => array(
				'title'       => __( 'Users', 'woocommerce-redsys' ),
				'type'        => 'multiselect',
				'label'       => __( 'Users running in test mode', 'woocommerce-redsys' ),
				'class'       => 'js-woo-allowed-users-settings',
				'id'          => 'woocommerce_redsys_testforuserid',
				'options'     => $options,
				'default'     => '',
				'description' => sprintf( __( 'Select users running in test mode', 'woocommerce-redsys' ) ),
			),
			'express_custom_fields'   => array(
				'title'       => __( 'Custom Fields Modal for Express', 'woocommerce-redsys' ) . ' <span style="background: #f0ad4e; color: #fff; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">BETA</span>',
				'type'        => 'checkbox',
				'label'       => __( 'Show modal to capture custom checkout fields before Express payment', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => __( 'When enabled, a modal will appear before Google Pay to collect required custom checkout fields that would otherwise be skipped in the Express flow.', 'woocommerce-redsys' ),
			),
			'express_excluded_fields' => array(
				'title'       => __( 'Excluded Fields from Modal', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'description' => __( 'Comma-separated list of field keys to exclude from the modal. Example: billing_vat_number, custom_field_1', 'woocommerce-redsys' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'debug'            => array(
				'title'       => __( 'Debug Log', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable logging', 'woocommerce-redsys' ),
				'default'     => 'yes',
				'description' => __( 'Log Gpay events, such as notifications requests, inside <code>WooCommerce > Status > Logs</code> (search for logs named "googlepayredsys").', 'woocommerce-redsys' ),
			),
		);
	}
	/**
	 * Get Redsys URL Gateway
	 *
	 * @return string
	 */
	public function get_redsys_url_gateway_rest() {

		if ( 'yes' === $this->testmode ) {
			return $this->testurlrest;
		} else {
			return $this->liveurlrest;
		}
	}
	/**
	 * Get Redsys URL for redirect flow (realizarPago).
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public function get_redsys_url_gateway_redirect( $user_id ) {
		if ( 'yes' === $this->testmode ) {
			return $this->testurlredirect;
		}

		$user_test = $this->check_user_test_mode( $user_id );
		if ( $user_test ) {
			return $this->testurlredirect;
		}

		return $this->liveurlredirect;
	}
	/**
	 * Check if this gateway is enabled in test mode for a user
	 *
	 * @param int $userid User ID.
	 *
	 * @return bool
	 */
	public function check_user_test_mode( $userid ) {

		$usertest_active = $this->testforuser;
		$selections      = (array) WCRed()->get_redsys_option( 'testforuserid', 'googlepayredsys' );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', '/****************************/' );
			WCRed()->log( 'googlepayredsys', '     Checking user test       ' );
			WCRed()->log( 'googlepayredsys', '/****************************/' );
			WCRed()->log( 'googlepayredsys', ' ' );
		}

		if ( 'yes' === $usertest_active ) {

			if ( ! empty( $selections ) ) {
				foreach ( $selections as $user_id ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', ' ' );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', '   Checking user ' . $userid );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', ' ' );
						WCRed()->log( 'googlepayredsys', ' ' );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', '  User in forach ' . $user_id );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', ' ' );
					}
					if ( (string) $user_id === (string) $userid ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'googlepayredsys', ' ' );
							WCRed()->log( 'googlepayredsys', '/****************************/' );
							WCRed()->log( 'googlepayredsys', '   Checking user test TRUE    ' );
							WCRed()->log( 'googlepayredsys', '/****************************/' );
							WCRed()->log( 'googlepayredsys', ' ' );
							WCRed()->log( 'googlepayredsys', ' ' );
							WCRed()->log( 'googlepayredsys', '/********************************************/' );
							WCRed()->log( 'googlepayredsys', '  User ' . $userid . ' is equal to ' . $user_id );
							WCRed()->log( 'googlepayredsys', '/********************************************/' );
							WCRed()->log( 'googlepayredsys', ' ' );
						}
						return true;
					}
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', ' ' );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', '  Checking user test continue ' );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', ' ' );
					}
					continue;
				}
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', '  Checking user test FALSE    ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				return false;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', '  Checking user test FALSE    ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				return false;
			}
		} else {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', ' ' );
				WCRed()->log( 'googlepayredsys', '/****************************/' );
				WCRed()->log( 'googlepayredsys', '     User test Disabled.      ' );
				WCRed()->log( 'googlepayredsys', '/****************************/' );
				WCRed()->log( 'googlepayredsys', ' ' );
			}
			return false;
		}
	}
	/**
	 * Get redsys URL
	 *
	 * @param int  $user_id User ID.
	 * @param bool $type Type.
	 *
	 * @return string
	 */
	public function get_redsys_url_gateway( $user_id, $type = 'rd' ) {

		if ( 'yes' === $this->testmode ) {
			if ( 'rd' === $type ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', '          URL Test RD         ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				$url = $this->testurl;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', '          URL Test WS         ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				$url = $this->testurlws;
			}
		} else {
			$user_test = $this->check_user_test_mode( $user_id );
			if ( $user_test ) {
				if ( 'rd' === $type ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', ' ' );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', '          URL Test RD         ' );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', ' ' );
					}
					$url = $this->testurl;
				} else {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'googlepayredsys', ' ' );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', '          URL Test WS         ' );
						WCRed()->log( 'googlepayredsys', '/****************************/' );
						WCRed()->log( 'googlepayredsys', ' ' );
					}
					$url = $this->testurlws;
				}
			} elseif ( 'rd' === $type ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', '          URL Live RD         ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
					$url = $this->liveurl;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', '          URL Live WS         ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				$url = $this->liveurlws;
			}
		}
		return $url;
	}
	/**
	 * Get redsys SHA256
	 *
	 * @param int $user_id User ID.
	 *
	 * @return string
	 */
	public function get_redsys_sha256( $user_id ) {

		if ( 'yes' === $this->testmode ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', ' ' );
				WCRed()->log( 'googlepayredsys', '/****************************/' );
				WCRed()->log( 'googlepayredsys', '         SHA256 Test.         ' );
				WCRed()->log( 'googlepayredsys', '/****************************/' );
				WCRed()->log( 'googlepayredsys', ' ' );
			}
			$customtestsha256 = mb_convert_encoding( $this->customtestsha256, 'ISO-8859-1', 'UTF-8' );
			if ( ! empty( $customtestsha256 ) ) {
				$sha256 = $customtestsha256;
			} else {
				$sha256 = mb_convert_encoding( $this->testsha256, 'ISO-8859-1', 'UTF-8' );
			}
		} else {
			$user_test = $this->check_user_test_mode( $user_id );
			if ( $user_test ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', '      USER SHA256 Test.       ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				$customtestsha256 = mb_convert_encoding( $this->customtestsha256, 'ISO-8859-1', 'UTF-8' );
				if ( ! empty( $customtestsha256 ) ) {
					$sha256 = $customtestsha256;
				} else {
					$sha256 = mb_convert_encoding( $this->testsha256, 'ISO-8859-1', 'UTF-8' );
				}
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', '     USER SHA256 NOT Test.    ' );
					WCRed()->log( 'googlepayredsys', '/****************************/' );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				$sha256 = mb_convert_encoding( $this->secretsha256, 'ISO-8859-1', 'UTF-8' );
			}
		}
		return $sha256;
	}

	/**
	 * Return configured terminal type (mixed by default).
	 *
	 * @return string
	 */
	protected function get_terminal_type() {
		$terminal_type = empty( $this->terminaltype ) ? 'secure' : strtolower( $this->terminaltype );

		return in_array( $terminal_type, array( 'mixed', 'secure' ), true ) ? $terminal_type : 'secure';
	}

	/**
	 * Whether the current terminal is configured as secure.
	 *
	 * @return bool
	 */
	public function is_secure_terminal() {
		return 'secure' === $this->get_terminal_type();
	}

	/**
	 * Prepare XPAY data for Redsys (convert JSON/string to hex if needed).
	 *
	 * @param string $xpay_data Raw XPAY data.
	 * @return string
	 */
	protected function prepare_xpay_data( $xpay_data ) {
		if ( empty( $xpay_data ) ) {
			return '';
		}

		$xpay_data_trimmed = trim( (string) $xpay_data );

		// If it already looks like hex (even length, only 0-9a-f), keep it.
		if ( ctype_xdigit( $xpay_data_trimmed ) && 0 === strlen( $xpay_data_trimmed ) % 2 ) {
			return $xpay_data_trimmed;
		}

		// Otherwise convert to hex (Redsys expects DS_XPAYDATA codified).
		return bin2hex( $xpay_data_trimmed );
	}

	/**
	 * Get redsys Args for passing to PP
	 *
	 * @param WC_Order $order Order object.
	 *
	 * @return array
	 */
	public function get_redsys_args( $order ) {

		$order_id = $order->get_id();
		$this->maybe_ensure_subscription_customer( $order );
		$currency_codes      = WCRed()->get_currencies();
		$transaction_id2     = WCRed()->prepare_order_number( $order_id );
		$order_total_sign    = WCRed()->redsys_amount_format( $order->get_total() );
		$transaction_type    = WCRed()->order_needs_preauth( $order_id ) ? '1' : '0';
		$user_id             = $order->get_customer_id();
		$secretsha256        = $this->get_redsys_sha256( $user_id );
		$customer            = $this->customer;
		$url_ok              = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
		$product_description = WCRed()->product_description( $order, $this->id );
		$merchant_name       = $this->commercename;
		$currency            = $currency_codes[ get_woocommerce_currency() ];
		$name                = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$lastname            = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );
		$ds_xpay_data        = WCRed()->get_order_meta( $order_id, '_gpay_token_redsys', true );

		if ( class_exists( 'SitePress' ) ) {
			$gatewaylanguage = WCRed()->get_lang_code( ICL_LANGUAGE_CODE );
		} elseif ( $this->redsyslanguage ) {
			$gatewaylanguage = $this->redsyslanguage;
		} else {
			$gatewaylanguage = '001';
		}
		$returnfromredsys   = $order->get_cancel_order_url();
		$dsmerchantterminal = $this->terminal;
		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}

		$gpay_data_send = array(
			'order_total_sign'    => $order_total_sign,
			'transaction_id2'     => $transaction_id2,
			'transaction_type'    => $transaction_type,
			'DSMerchantTerminal'  => $dsmerchantterminal,
			'final_notify_url'    => $final_notify_url,
			'returnfromredsys'    => $returnfromredsys,
			'gatewaylanguage'     => $gatewaylanguage,
			'currency'            => $currency,
			'secretsha256'        => $secretsha256,
			'customer'            => $customer,
			'url_ok'              => $url_ok,
			'product_description' => $product_description,
			'merchant_name'       => $merchant_name,
			'name'                => $name,
			'lastname'            => $lastname,
			'testmode'            => $redsys->testmode,
		);

		$gpay_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'gpaycheckout_modify_data_to_send', $gpay_data_send, $order_id, 'googlepayredsys', 'yes' === $redsys->debug );

		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', 'Data sent to Gpay, $gpay_data_send: ' . print_r( $gpay_data_send, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'googlepayredsys', ' ' );
		}

		// redsys Args.
		$miobj = new WooRedsysAPI();
		$miobj->set_parameter( 'DS_MERCHANT_AMOUNT', $gpay_data_send['order_total_sign'] );
		$miobj->set_parameter( 'DS_MERCHANT_ORDER', $gpay_data_send['transaction_id2'] );
		$miobj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $gpay_data_send['customer'] );
		$miobj->set_parameter( 'DS_MERCHANT_CURRENCY', $gpay_data_send['currency'] );
		$miobj->set_parameter( 'DS_MERCHANT_TITULAR', WCRed()->clean_data( $gpay_data_send['name'] ) . ' ' . WCRed()->clean_data( $gpay_data_send['lastname'] ) );
		$miobj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $gpay_data_send['transaction_type'] );
		$miobj->set_parameter( 'DS_MERCHANT_TERMINAL', $gpay_data_send['DSMerchantTerminal'] );
		$miobj->set_parameter( 'DS_MERCHANT_MERCHANTURL', $gpay_data_send['final_notify_url'] );
		$miobj->set_parameter( 'DS_MERCHANT_URLOK', $gpay_data_send['url_ok'] );
		$miobj->set_parameter( 'DS_MERCHANT_URLKO', $gpay_data_send['returnfromredsys'] );
		$miobj->set_parameter( 'DS_MERCHANT_CONSUMERLANGUAGE', $gpay_data_send['gatewaylanguage'] );
			$miobj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', WCRed()->clean_data( $gpay_data_send['product_description'] ) );
			$miobj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $gpay_data_send['merchant_name'] );
				$miobj->set_parameter( 'DS_MERCHANT_PAYMETHODS', 'xpay' );
		if ( ! empty( $ds_xpay_data ) ) {
			$miobj->set_parameter( 'DS_XPAYDATA', $ds_xpay_data );
			$miobj->set_parameter( 'DS_XPAYTYPE', $this->xpay_type );
			$miobj->set_parameter( 'DS_XPAYORIGEN', $this->xpay_origen );
		}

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

		$version = 'HMAC_SHA256_V1';
		// Se generan los parámetros de la petición.
		$request      = '';
		$params       = $miobj->create_merchant_parameters();
		$signature    = $miobj->create_merchant_signature( $gpay_data_send['secretsha256'] );
		$order_id_set = $gpay_data_send['transaction_id2'];
		WCRed()->set_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id_set ), $gpay_data_send['secretsha256'], 3600 );
		$redsys_args = array(
			'Ds_SignatureVersion'   => $version,
			'Ds_MerchantParameters' => $params,
			'Ds_Signature'          => $signature,
		);
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'Generating payment form for order ' . $order->get_order_number() . '. Sent data: ' . print_r( $redsys_args, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'googlepayredsys', 'Helping to understand the encrypted code: ' );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_AMOUNT: ' . $gpay_data_send['order_total_sign'] );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_ORDER: ' . $gpay_data_send['transaction_id2'] );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TITULAR: ' . WCRed()->clean_data( $gpay_data_send['name'] ) . ' ' . WCRed()->clean_data( $gpay_data_send['lastname'] ) );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_MERCHANTCODE: ' . $gpay_data_send['customer'] );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_CURRENCY' . $gpay_data_send['currency'] );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $gpay_data_send['transaction_type'] );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TERMINAL: ' . $gpay_data_send['DSMerchantTerminal'] );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_MERCHANTURL: ' . $gpay_data_send['final_notify_url'] );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_URLOK: ' . $gpay_data_send['url_ok'] );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_URLKO: ' . $gpay_data_send['returnfromredsys'] );
				WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_CONSUMERLANGUAGE: ' . $gpay_data_send['gatewaylanguage'] );
					WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $gpay_data_send['product_description'] ) );
					WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_PAYMETHODS: xpay' );
		}
		/**
		 * Filter hook to allow 3rd parties to add more fields to the form
		 *
		 * @since 1.0.0
		 * @param array $redsys_args The arguments sent to Redsys.
		 */
		$redsys_args = apply_filters( 'woocommerce_' . $this->id . '_args', $redsys_args );
		return $redsys_args;
	}

	/**
	 * Generate the redsys form
	 *
	 * @param mixed $order_id Order ID.
	 */
	public function generate_redsys_form( $order_id ) {
		global $woocommerce;

		$order       = WCRed()->get_order( $order_id );
		$redsys_adr  = $this->get_redsys_url_gateway_redirect( $order->get_customer_id() );
		$redsys_args = $this->get_redsys_args( $order );
		$form_inputs = array();

		foreach ( $redsys_args as $key => $value ) {
			$form_inputs[] = '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
		}

		wc_enqueue_js(
			'
		$("body").block({
			message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to Redsys to make the payment.', 'woocommerce-redsys' ) . '",
			overlayCSS:
			{
				background: "#fff",
				opacity: 0.6
			},
			css: {
				padding:		20,
				textAlign:		"center",
				color:			"#555",
				border:			"3px solid #aaa",
				backgroundColor:"#fff",
				cursor:			"wait",
				lineHeight:		"32px"
			}
		});
	jQuery("#submit_redsys_payment_form").click();
	'
		);

		return '<form action="' . esc_url( $redsys_adr ) . '" method="post" id="redsys_payment_form" target="_top">
		' . implode( '', $form_inputs ) . '
		<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="' . esc_attr__( 'Pay with Google Pay', 'woocommerce-redsys' ) . '" /> <a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . __( 'Cancel order &amp; restore cart', 'woocommerce-redsys' ) . '</a>
	</form>';
	}

	/**
	 * Secure (InSite-like) flow for Google Pay.
	 *
	 * @param WC_Order $order        Order instance.
	 * @param array    $payment_args Common payment arguments.
	 *
	 * @return array|\WP_Error
	 */
	public function process_secure_payment( $order, $payment_args ) {
		$rest_client = new Redsys_REST_Client(
			array(
				'debug'      => ( 'yes' === $this->debug ),
				'log_source' => 'googlepayredsys',
			)
		);

		// Subscriptions require a user account to store the recurring Redsys token.
		if ( $order instanceof WC_Order && WCRed()->order_contains_subscription( $order->get_id() ) ) {
			$this->maybe_ensure_subscription_customer( $order );
		}

		$test_mode = ( 'yes' === $this->testmode ) || $this->check_user_test_mode( $order->get_customer_id() );

		WCRed()->set_redsys_transient( $payment_args['google_referencia_redsys'], $order->get_id(), 3600 );

		$merchant_params_init = array(
			'DS_MERCHANT_AMOUNT'             => $payment_args['order_total_sign'],
			'DS_MERCHANT_ORDER'              => $payment_args['transaction_id2'],
			'DS_MERCHANT_MERCHANTCODE'       => $payment_args['customer'],
			'DS_MERCHANT_CURRENCY'           => $payment_args['currency'],
			'DS_MERCHANT_TRANSACTIONTYPE'    => $payment_args['transaction_type'],
			'DS_MERCHANT_TERMINAL'           => $payment_args['terminal'],
			'DS_MERCHANT_TITULAR'            => WCRed()->clean_data( $payment_args['name'] ) . ' ' . WCRed()->clean_data( $payment_args['lastname'] ),
			'DS_MERCHANT_PRODUCTDESCRIPTION' => WCRed()->clean_data( $payment_args['product_description'] ),
			'DS_MERCHANT_MERCHANTNAME'       => $payment_args['merchant_name'],
			'DS_MERCHANT_PAYMETHODS'         => 'xpay',
			'DS_MERCHANT_EMV3DS'             => '{"threeDSInfo":"CardData"}',
			'DS_MERCHANT_MERCHANTURL'        => $payment_args['notify_url'],
			'DS_XPAYDATA'                    => $payment_args['ds_xpay_data'],
			'DS_XPAYTYPE'                    => $this->xpay_type,
			'DS_XPAYORIGEN'                  => $this->xpay_origen,
		);

		// Request Redsys subscription token (R) for subscription checkouts.
		if ( $order instanceof WC_Order && WCRed()->order_contains_subscription( $order->get_id() ) && 'yes' !== WCRed()->get_redsys_option( 'subsusetokensdisable', 'redsys' ) ) {
			$merchant_params_init['DS_MERCHANT_MERCHANTDATA'] = '0';
			$merchant_params_init['DS_MERCHANT_IDENTIFIER']   = 'REQUIRED';
			$merchant_params_init['DS_MERCHANT_COF_INI']      = 'S';
			$merchant_params_init['DS_MERCHANT_COF_TYPE']     = 'R';

			$merchant_group = WCRed()->get_redsys_option( 'merchantgroup', 'redsys' );
			if ( ! empty( $merchant_group ) ) {
				$merchant_params_init['DS_MERCHANT_GROUP'] = $merchant_group;
			}
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'Starting secure Google Pay flow (iniciaPeticion).' );
			WCRed()->log( 'googlepayredsys', 'Init params: ' . print_r( $merchant_params_init, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		$payload_init  = $rest_client->build_signed_payload( $merchant_params_init, $payment_args['secretsha256'] );
		$response_init = $rest_client->send_request(
			$payload_init,
			$test_mode,
			array(
				'endpoint' => $rest_client->get_init_endpoint( $test_mode ),
			)
		);

		if ( is_wp_error( $response_init ) ) {
			return $response_init;
		}

		$validated_init = $rest_client->decode_and_validate_response( $response_init['decoded_body'], $payment_args['secretsha256'] );
		if ( is_wp_error( $validated_init ) ) {
			return $validated_init;
		}

		if ( isset( $validated_init['error'] ) && true === $validated_init['error'] ) {
			$error_msg = WCRed()->get_error( $validated_init['errorCode'] );
			return $this->add_payment_error( $order, $error_msg, $validated_init['errorCode'] );
		}

		$ds_emv3ds = $validated_init['params']['Ds_EMV3DS'] ?? $validated_init['params']['DS_EMV3DS'] ?? '';

		$merchant_params_auth = array(
			'DS_MERCHANT_AMOUNT'             => $payment_args['order_total_sign'],
			'DS_MERCHANT_ORDER'              => $payment_args['transaction_id2'],
			'DS_MERCHANT_MERCHANTCODE'       => $payment_args['customer'],
			'DS_MERCHANT_TERMINAL'           => $payment_args['terminal'],
			'DS_MERCHANT_TRANSACTIONTYPE'    => $payment_args['transaction_type'],
			'DS_MERCHANT_CURRENCY'           => $payment_args['currency'],
			'DS_MERCHANT_TITULAR'            => WCRed()->clean_data( $payment_args['name'] ) . ' ' . WCRed()->clean_data( $payment_args['lastname'] ),
			'DS_MERCHANT_PRODUCTDESCRIPTION' => WCRed()->clean_data( $payment_args['product_description'] ),
			'DS_MERCHANT_MERCHANTNAME'       => $payment_args['merchant_name'],
			'DS_MERCHANT_PAYMETHODS'         => 'xpay',
			'DS_MERCHANT_MERCHANTURL'        => $payment_args['notify_url'],
			'DS_XPAYDATA'                    => $payment_args['ds_xpay_data'],
			'DS_XPAYTYPE'                    => $this->xpay_type,
			'DS_XPAYORIGEN'                  => $this->xpay_origen,
		);

		// Request Redsys subscription token (R) for subscription checkouts.
		if ( $order instanceof WC_Order && WCRed()->order_contains_subscription( $order->get_id() ) && 'yes' !== WCRed()->get_redsys_option( 'subsusetokensdisable', 'redsys' ) ) {
			$merchant_params_auth['DS_MERCHANT_MERCHANTDATA'] = '0';
			$merchant_params_auth['DS_MERCHANT_IDENTIFIER']   = 'REQUIRED';
			$merchant_params_auth['DS_MERCHANT_COF_INI']      = 'S';
			$merchant_params_auth['DS_MERCHANT_COF_TYPE']     = 'R';

			$merchant_group = WCRed()->get_redsys_option( 'merchantgroup', 'redsys' );
			if ( ! empty( $merchant_group ) ) {
				$merchant_params_auth['DS_MERCHANT_GROUP'] = $merchant_group;
			}
		}

		if ( ! empty( $ds_emv3ds ) ) {
			$merchant_params_auth['DS_MERCHANT_EMV3DS'] = is_string( $ds_emv3ds ) ? $ds_emv3ds : wp_json_encode( $ds_emv3ds );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'Calling trataPeticion REST for secure Google Pay.' );
			WCRed()->log( 'googlepayredsys', 'Auth params: ' . print_r( $merchant_params_auth, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		$payload_auth  = $rest_client->build_signed_payload( $merchant_params_auth, $payment_args['secretsha256'] );
		$response_auth = $rest_client->send_request( $payload_auth, $test_mode );

		if ( is_wp_error( $response_auth ) ) {
			return $response_auth;
		}

		$validated_auth = $rest_client->decode_and_validate_response( $response_auth['decoded_body'], $payment_args['secretsha256'] );
		if ( is_wp_error( $validated_auth ) ) {
			return $validated_auth;
		}

		if ( isset( $validated_auth['error'] ) && true === $validated_auth['error'] ) {
			$error_msg = WCRed()->get_error( $validated_auth['errorCode'] );
			return $this->add_payment_error( $order, $error_msg, $validated_auth['errorCode'] );
		}

		$auth_params           = $validated_auth['params'];
		$response_code         = $auth_params['Ds_Response'] ?? $auth_params['DS_Response'] ?? '';
		$ds_authorisation_code = ( '0000' === $response_code ) ? ( $auth_params['Ds_AuthorisationCode'] ?? $auth_params['DS_AuthorisationCode'] ?? false ) : false;
		$redsys_order          = $auth_params['Ds_Order'] ?? $auth_params['DS_Order'] ?? $payment_args['transaction_id2'];
		$terminal              = $auth_params['Ds_Terminal'] ?? $auth_params['DS_Terminal'] ?? $payment_args['terminal'];
		$currency_code         = $auth_params['Ds_Currency'] ?? $auth_params['DS_Currency'] ?? $payment_args['currency'];

		if ( $ds_authorisation_code ) {
			return $this->finalize_wallet_payment(
				$order,
				$redsys_order,
				$terminal,
				$ds_authorisation_code,
				$currency_code,
				$payment_args['secretsha256'],
				is_array( $auth_params ) ? $auth_params : array()
			);
		}

		$error_msg = WCRed()->get_error( $response_code );
		return $this->add_payment_error( $order, $error_msg, $response_code );
	}

	/**
	 * Save payment meta and return success response.
	 *
	 * @param WC_Order $order              Order object.
	 * @param string   $transaction_id     Redsys order/transaction id.
	 * @param string   $terminal           Terminal used.
	 * @param string   $authorisation_code Redsys authorisation code.
	 * @param string   $currency_code      Currency code.
	 * @param string   $secretsha256       Secret used for signing.
	 *
	 * @return array
	 */
	protected function finalize_wallet_payment( $order, $transaction_id, $terminal, $authorisation_code, $currency_code, $secretsha256, $redsys_params = array() ) {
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

		// Ensure the order is flagged as Google Pay before marking it paid.
		if ( $this->id !== $order->get_payment_method() ) {
			$order->set_payment_method( $this );
		}
		if ( is_callable( array( $order, 'set_payment_method_title' ) ) && is_callable( array( $this, 'get_title' ) ) ) {
			$order->set_payment_method_title( (string) $this->get_title() );
		}

		// Ensure we have a customer account for subscription orders (needed to store tokens).
		$this->maybe_ensure_subscription_customer( $order );

		// Persist the Redsys subscription token (R) when returned by the wallet payment.
		$this->maybe_save_subscription_token_from_params( $order, is_array( $redsys_params ) ? $redsys_params : array() );

		// Ensure transactional emails are initialized (AJAX/payment callbacks).
		if ( function_exists( 'WC' ) && is_callable( array( WC(), 'mailer' ) ) ) {
			WC()->mailer();
		}

		$order->payment_complete();

		if ( WCRed()->order_needs_preauth( $order->get_id() ) ) {
			$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
		}

		if ( ! empty( $transaction_id ) ) {
			$data['_payment_order_number_redsys'] = $transaction_id;
		}
		if ( ! empty( $terminal ) ) {
			$data['_payment_terminal_redsys'] = $terminal;
		}
		if ( ! empty( $authorisation_code ) ) {
			$data['_authorisation_code_redsys'] = $authorisation_code;
		}
		if ( ! empty( $currency_code ) ) {
			$data['_corruncy_code_redsys'] = $currency_code;
		}
		if ( ! empty( $secretsha256 ) ) {
			$data['_redsys_secretsha256'] = $secretsha256;
		}
		if ( ! empty( $this->customer ) ) {
			$data['_order_fuc_redsys'] = $this->customer;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'finalize_wallet_payment data: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( ! empty( $data ) ) {
			WCRed()->update_order_meta( $order->get_id(), $data );
		}

		// Add success note to related subscriptions.
		if ( WCRed()->order_contains_subscription( $order->get_id() ) ) {
			$subscription_message = __( 'Google Pay initial subscription payment completed successfully. Token saved for future renewals.', 'woocommerce-redsys' );
			WCRed()->add_subscription_note( $subscription_message, $order->get_id() );
		}

		do_action( $this->id . '_post_payment_complete', $order->get_id() );
		sleep( 5 );

		// Forzar recarga del pedido desde la BD para evitar doble notificación
		// si algún hook cargó el pedido antes del sleep y quedó cacheado.
		// Compatibilidad con CPT (wp_posts) y HPOS (custom tables).
		clean_post_cache( $order->get_id() );
		wp_cache_delete( $order->get_id(), 'posts' );
		wp_cache_delete( $order->get_id(), 'post_meta' );
		wp_cache_delete( $order->get_id(), 'orders' );
		wp_cache_delete( $order->get_id(), 'order_meta' );
		if ( class_exists( 'Automattic\WooCommerce\Caches\OrderCache' ) ) {
			$order_cache = wc_get_container()->get( \Automattic\WooCommerce\Caches\OrderCache::class );
			$order_cache->remove( $order->get_id() );
		}

		return array(
			'result'   => 'success',
			'redirect' => WCRed()->check_url( $this->get_return_url( $order ) ),
		);
	}

	/**
	 * Ensure a customer exists for subscription orders.
	 *
	 * Subscriptions require a user account to store the recurring Redsys token (R).
	 * For non-subscription orders, this behaves like the legacy email-based association.
	 *
	 * @param WC_Order $order Order object.
	 *
	 * @return int User ID (0 on failure).
	 */
        protected function maybe_ensure_subscription_customer( $order ) {
                if ( ! ( $order instanceof WC_Order ) ) {
                        return 0;
                }

                $order_id = $order->get_id();

                if ( ! WCRed()->order_contains_subscription( $order_id ) ) {
                        $this->maybe_associate_order_to_existing_user_by_email( $order );
                        return (int) $order->get_customer_id();
                }

                $current_customer_id = (int) $order->get_customer_id();
                if ( $current_customer_id > 0 ) {
                        return $current_customer_id;
                }

                if ( ! $this->is_account_creation_allowed() ) {
                        if ( 'yes' === $this->debug ) {
                                WCRed()->log( 'googlepayredsys', 'Skipped user creation because customer registration is disabled.' );
                        }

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
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'Failed to create user for subscription order: ' . $user_id->get_error_message() );
			}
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
	 * Save Redsys recurring token (R) returned by Google Pay / Redsys.
	 *
	 * @param WC_Order $order  Order.
	 * @param array    $params Redsys response params (decoded merchant parameters).
	 *
	 * @return void
	 */
	protected function maybe_save_subscription_token_from_params( $order, $params ) {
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

		// Save SUMO Subscriptions payment info for automatic renewals.
		// Uses 'redsys' as payment method because renewals are delegated to the Redsys gateway.
		if ( function_exists( 'sumo_save_subscription_payment_info' ) ) {
			sumo_save_subscription_payment_info(
				$order,
				array(
					'payment_type'   => 'auto',
					'payment_method' => 'redsys',
					'payment_key'    => (string) $user_id,
				)
			);
		}
        }

        /**
         * Check whether customer registration is enabled for checkout flows.
         *
         * @return bool
         */
        protected function is_account_creation_allowed() {
                $registration_enabled = 'yes' === get_option( 'woocommerce_enable_signup_and_login_from_checkout', 'no' );

                if ( function_exists( 'wc_registration_enabled' ) ) {
                        $registration_enabled = $registration_enabled && wc_registration_enabled();
                }

                if ( function_exists( 'wc' ) && wc()->checkout() && is_callable( array( wc()->checkout(), 'is_registration_enabled' ) ) ) {
                        $registration_enabled = $registration_enabled && wc()->checkout()->is_registration_enabled();
                }

                return (bool) apply_filters( 'wc_gateway_googlepay_redsys_allow_account_creation', $registration_enabled );
        }

        /**
         * Associates an existing user to a guest order based on the billing email.
         *
         * @param WC_Order $order Order object.
         *
         * @return void
	 */
	protected function maybe_associate_order_to_existing_user_by_email( $order ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return;
		}

		$order_id                = $order->get_id();
			$current_customer_id = (int) $order->get_customer_id();
			$billing_email       = $order->get_billing_email();
		if ( empty( $billing_email ) ) {
			$billing_email = (string) $order->get_meta( '_billing_email', true );
		}
		if ( empty( $billing_email ) ) {
			$billing_email = (string) $order->get_meta( '_gpay_billing_email_redsys', true );
		}
			$billing_email = sanitize_email( $billing_email );
		if ( 'yes' === $this->debug ) {
			WCRed()->log(
				'googlepayredsys',
				sprintf(
					'Order-user association check. order_id=%1$s customer_id=%2$s billing_email=%3$s',
					(string) $order_id,
					(string) $current_customer_id,
					$billing_email ? $billing_email : '[empty]'
				)
			);
		}

		if ( 0 !== $current_customer_id ) {
			return;
		}

		if ( empty( $billing_email ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'Order-user association skipped: missing billing email.' );
			}
			return;
		}

		$user = get_user_by( 'email', $billing_email );
		if ( ! $user || empty( $user->ID ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'No existing user found for billing email: ' . $billing_email );
			}
			return;
		}

		$order->set_customer_id( (int) $user->ID );
		$order->update_meta_data( '_customer_user', (int) $user->ID );
		$order->save();

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'Order associated with existing user ID: ' . (int) $user->ID );
		}
	}

	/**
	 * Handle payment errors consistently.
	 *
	 * @param WC_Order $order   Order instance.
	 * @param string   $message Error message.
	 * @param string   $code    Error code (optional).
	 *
	 * @return array
	 */
	protected function add_payment_error( $order, $message, $code = '' ) {
		$order->add_order_note( __( 'Error en el pago: ', 'woocommerce-redsys' ) . $message );
		wc_add_notice( $message, 'error' );

		// Add note to related subscriptions.
		if ( WCRed()->order_contains_subscription( $order->get_id() ) ) {
			$subscription_message = __( 'Google Pay payment error: ', 'woocommerce-redsys' ) . $message;
			WCRed()->add_subscription_note( $subscription_message, $order->get_id() );
		}

		return array(
			'result'    => 'failure',
			'messages'  => $message,
			'errorCode' => $code,
		);
	}

	/**
	 * Process the payment and return the result
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function process_payment( $order_id ) {

		$order               = WCRed()->get_order( $order_id );
		$currency_codes      = WCRed()->get_currencies();
		$transaction_id2     = WCRed()->prepare_order_number( $order_id );
		$order_total_sign    = WCRed()->redsys_amount_format( $order->get_total() );
		$transaction_type    = WCRed()->order_needs_preauth( $order_id ) ? '1' : '0';
		$user_id             = $order->get_customer_id();

		// Subscriptions require a user account to store the recurring Redsys token.
		if ( WCRed()->order_contains_subscription( $order_id ) ) {
			$user_id = $this->maybe_ensure_subscription_customer( $order );
		}

		$secretsha256        = $this->get_redsys_sha256( $user_id );
		$customer            = $this->customer;
		$url_ok              = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
		$product_description = WCRed()->product_description( $order, $this->id );
		$merchant_name       = $this->commercename;
		$currency            = $currency_codes[ get_woocommerce_currency() ];
		$name                = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$lastname            = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );
		$ds_xpay_data        = WCRed()->get_order_meta( $order_id, '_gpay_token_redsys', true );
		$g_merchant_id       = $this->g_merchant_id;
		$ds_xpay_type        = $this->xpay_type;
		$ds_xpay_origen      = $this->xpay_origen;
		$dsmerchantterminal  = $this->terminal;

		$data = array();
		if ( ! empty( $ds_xpay_data ) ) {
			$data['_gpay_token_redsys'] = $ds_xpay_data;
		}

		if ( ! empty( $data ) ) {
			WCRed()->update_order_meta( $order_id, $data );
		}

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
			'ds_xpay_data'             => $ds_xpay_data,
			'notify_url'               => ( 'yes' === $this->not_use_https ) ? $this->notify_url_not_https : $this->notify_url,
			'google_referencia_redsys' => $order_id . '-googlepay',
		);

		if ( $this->is_secure_terminal() ) {
			return array(
				'result'   => 'success',
				'redirect' => $order->get_checkout_payment_url( true ),
			);
		}

		// Apply filter and save credentials to order meta (non-secure terminal flow).
		$gpay_data_send = array(
			'order_total_sign'    => $order_total_sign,
			'transaction_id2'     => $transaction_id2,
			'transaction_type'    => $transaction_type,
			'DSMerchantTerminal'  => $dsmerchantterminal,
			'final_notify_url'    => ( 'yes' === $this->not_use_https ) ? $this->notify_url_not_https : $this->notify_url,
			'returnfromredsys'    => '',
			'gatewaylanguage'     => '',
			'currency'            => $currency,
			'secretsha256'        => $secretsha256,
			'customer'            => $customer,
			'url_ok'              => '',
			'product_description' => $product_description,
			'merchant_name'       => $merchant_name,
			'testmode'            => $this->testmode,
		);
		$gpay_data_send     = WCRed()->apply_gateway_filter_and_save_meta( 'gpaycheckout_modify_data_to_send', $gpay_data_send, $order_id, 'googlepayredsys', 'yes' === $this->debug );
		$customer           = $gpay_data_send['customer'];
		$dsmerchantterminal = $gpay_data_send['DSMerchantTerminal'];
		$currency           = $gpay_data_send['currency'];
		$secretsha256       = $gpay_data_send['secretsha256'];

		if ( 'yes' === $this->testmode ) {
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
		$miobj->set_parameter( 'DS_XPAYDATA', $ds_xpay_data );
		$miobj->set_parameter( 'DS_XPAYTYPE', $ds_xpay_type );
		$miobj->set_parameter( 'DS_XPAYORIGEN', $ds_xpay_origen );
		$miobj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', 'true' );

		// Build DS_MERCHANT_EMV3DS with browser data for 3DS authentication (PAN_ONLY cards).
		// Browser data may come from order meta (checkout page) or server-side fallbacks (express: product/cart).
		$final_notify_url = ( 'yes' === $this->not_use_https ) ? $this->notify_url_not_https : $this->notify_url;

		$browser_accept_header = WCRed()->get_order_meta( $order_id, '_accept_headers', true );
		if ( empty( $browser_accept_header ) && isset( $_SERVER['HTTP_ACCEPT'] ) ) {
			$browser_accept_header = wp_unslash( $_SERVER['HTTP_ACCEPT'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		if ( empty( $browser_accept_header ) ) {
			$browser_accept_header = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
		}
		if ( 0 === strpos( $browser_accept_header, 'application/json' ) ) {
			$browser_accept_header = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
		}

		$browser_user_agent = WCPSD2()->get_agente_navegador( $order_id );
		if ( empty( $browser_user_agent ) && isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			$browser_user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		}

		$browser_language = WCPSD2()->get_idioma_navegador( $order_id );
		if ( empty( $browser_language ) && isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
			$browser_language = substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ), 0, 8 );
		}
		if ( empty( $browser_language ) ) {
			$browser_language = substr( get_locale(), 0, 2 );
		}

		$browser_color_depth   = WCPSD2()->get_profundidad_color( $order_id );
		$browser_screen_height = WCPSD2()->get_altura_pantalla( $order_id );
		$browser_screen_width  = WCPSD2()->get_anchura_pantalla( $order_id );
		$browser_tz            = WCPSD2()->get_tz_horaria( $order_id );
		$java_enabled          = WCPSD2()->get_browserjavaenabled( $order_id );

		// Server-side defaults for express payments (product page, cart) where JS data is not available.
		if ( empty( $browser_color_depth ) ) {
			$browser_color_depth = '24';
		}
		if ( empty( $browser_screen_height ) ) {
			$browser_screen_height = '1080';
		}
		if ( empty( $browser_screen_width ) ) {
			$browser_screen_width = '1920';
		}
		if ( '' === $browser_tz ) {
			$browser_tz = '0';
		}

		$datos_usuario = array(
			'threeDSInfo'              => 'CardData',
			'browserAcceptHeader'      => WCRed()->clean_data( $browser_accept_header ),
			'browserColorDepth'        => $browser_color_depth,
			'browserIP'                => (string) WCRed()->get_the_ip(),
			'browserJavaEnabled'       => $java_enabled,
			'browserJavascriptEnabled' => $java_enabled,
			'browserLanguage'          => $browser_language,
			'browserScreenHeight'      => $browser_screen_height,
			'browserScreenWidth'       => $browser_screen_width,
			'browserTZ'                => $browser_tz,
			'browserUserAgent'         => $browser_user_agent,
			'notificationURL'          => (string) $final_notify_url,
			'threeDSCompInd'           => 'Y',
		);

		$acctinfo = WCPSD2()->get_acctinfo( $order, $datos_usuario, $user_id );

		if ( ! empty( $acctinfo ) ) {
			$miobj->set_parameter( 'DS_MERCHANT_EMV3DS', $acctinfo );
		} else {
			$miobj->set_parameter( 'DS_MERCHANT_EMV3DS', wp_json_encode( $datos_usuario ) );
		}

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

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_AMOUNT: ' . $order_total_sign );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_ORDER: ' . $transaction_id2 );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_MERCHANTCODE: ' . $customer );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_CURRENCY: ' . $currency );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $transaction_type );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TERMINAL: ' . $dsmerchantterminal );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_TITULAR: ' . WCRed()->clean_data( $name ) . ' ' . WCRed()->clean_data( $lastname ) );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $product_description ) );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_MERCHANTNAME: ' . $merchant_name );
			WCRed()->log( 'googlepayredsys', 'DS_XPAYDATA: ' . $ds_xpay_data );
			WCRed()->log( 'googlepayredsys', 'DS_XPAYTYPE: ' . $ds_xpay_type );
			WCRed()->log( 'googlepayredsys', 'DS_XPAYORIGEN: ' . $ds_xpay_origen );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_DIRECTPAYMENT: true' );
			WCRed()->log( 'googlepayredsys', 'DS_MERCHANT_EMV3DS: ' . ( ! empty( $acctinfo ) ? $acctinfo : wp_json_encode( $datos_usuario ) ) );
			WCRed()->log( 'googlepayredsys', ' ' );
		}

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

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', 'Response from Redsys: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'googlepayredsys', ' ' );
		}
		if ( $result['Ds_MerchantParameters'] ) {
			$version     = $result['Ds_SignatureVersion']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$data        = $result['Ds_MerchantParameters']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$remote_sign = $result['Ds_Signature']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$decodec     = $miobj->decode_merchant_parameters( $data );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', ' ' );
				WCRed()->log( 'googlepayredsys', '$decodec: ' . $decodec );
				WCRed()->log( 'googlepayredsys', ' ' );
			}
			$decocec_json = json_decode( $decodec, true );
			if ( '0000' === $decocec_json['Ds_Response'] ) {
				$ds_authorisation_code = $decocec_json['Ds_AuthorisationCode'];
			} else {
				$ds_authorisation_code = false;
			}
			if ( $ds_authorisation_code ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'payment_complete 1' );
				}

				return $this->finalize_wallet_payment(
					$order,
					$transaction_id2,
					$dsmerchantterminal,
					$ds_authorisation_code,
					$currency,
					$secretsha256,
					is_array( $decocec_json ) ? $decocec_json : array()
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
			$order->add_order_note( __( 'There was an Errro: ', 'woocommerce-redsys' ) . $error );
			wc_add_notice( $error, 'error' );
		}
	}
	/**
	 * Output for the order received page.
	 *
	 * @param obj $order Order object.
	 */
	public function receipt_page( $order ) {
		if ( $this->is_secure_terminal() ) {
			echo $this->generate_redsys_form( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}
		// NOT USED otherwise.
	}

	/**
	 * Check redsys IPN validity
	 */
	public function check_ipn_request_is_valid() {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'HTTP Notification received 1: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}
		$usesecretsha256 = $this->secretsha256;
		if ( ! isset( $_POST['Ds_SignatureVersion'] ) || ! isset( $_POST['Ds_MerchantParameters'] ) || ! isset( $_POST['Ds_Signature'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return false;
		}
		if ( $usesecretsha256 ) {
			$version           = sanitize_text_field( wp_unslash( $_POST['Ds_SignatureVersion'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$data              = sanitize_text_field( wp_unslash( $_POST['Ds_MerchantParameters'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$remote_sign       = sanitize_text_field( wp_unslash( $_POST['Ds_Signature'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$mi_obj            = new WooRedsysAPI();
			$decodec           = $mi_obj->decode_merchant_parameters( $data );
			$order_id          = $mi_obj->get_parameter( 'Ds_Order' );
			$ds_merchant_code  = $mi_obj->get_parameter( 'Ds_MerchantCode' );
			$secretsha256      = WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id ) );
			$order1            = $order_id;
			$order2            = WCRed()->clean_order_number( $order1 );
			$secretsha256_meta = WCRed()->get_order_meta( $order2, '_redsys_secretsha256', true );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', ' ' );
				WCRed()->log( 'googlepayredsys', 'Signature from Redsys: ' . $remote_sign );
				WCRed()->log( 'googlepayredsys', 'Name transient remote: redsys_signature_' . sanitize_title( $order_id ) );
				WCRed()->log( 'googlepayredsys', 'Secret SHA256 transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
				WCRed()->log( 'googlepayredsys', ' ' );
			}

			if ( 'yes' === $this->debug ) {
				$order_id = $mi_obj->get_parameter( 'Ds_Order' );
				WCRed()->log( 'googlepayredsys', 'Order ID: ' . $order_id );
			}
			$order           = WCRed()->get_order( $order2 );
			$user_id         = $order->get_customer_id();
			$usesecretsha256 = $this->get_redsys_sha256( $user_id );
			if ( empty( $secretsha256 ) && ! $secretsha256_meta ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', 'Using $usesecretsha256 Settings' );
					WCRed()->log( 'googlepayredsys', 'Secret SHA256 Settings: ' . WCRed()->mask_secret( $usesecretsha256 ) );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				$usesecretsha256 = $usesecretsha256;
			} elseif ( $secretsha256_meta ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', 'Using $secretsha256_meta Meta' );
					WCRed()->log( 'googlepayredsys', 'Secret SHA256 Meta: ' . WCRed()->mask_secret( $secretsha256_meta ) );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				$usesecretsha256 = $secretsha256_meta;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', ' ' );
					WCRed()->log( 'googlepayredsys', 'Using $secretsha256 Transcient' );
					WCRed()->log( 'googlepayredsys', 'Secret SHA256 Transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
					WCRed()->log( 'googlepayredsys', ' ' );
				}
				$usesecretsha256 = $secretsha256;
			}
			$localsecret = $mi_obj->create_merchant_signature_notif( $usesecretsha256, $data );
			if ( $mi_obj->verify_signature_notif( $data, $remote_sign, $usesecretsha256 ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'Received valid notification from Servired/RedSys' );
					WCRed()->log( 'googlepayredsys', $data );
				}
				return true;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'Received INVALID notification from Servired/RedSys' );
				}
				WCRed()->delete_redsys_transient( 'redsys_signature_' . sanitize_title( $order_id ) );
				return false;
			}
		} else {
			$version           = sanitize_text_field( wp_unslash( $_POST['Ds_SignatureVersion'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$data              = sanitize_text_field( wp_unslash( $_POST['Ds_MerchantParameters'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$remote_sign       = sanitize_text_field( wp_unslash( $_POST['Ds_Signature'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$mi_obj            = new WooRedsysAPI();
			$decodec           = $mi_obj->decode_merchant_parameters( $data );
			$order_id          = $mi_obj->get_parameter( 'Ds_Order' );
			$ds_merchant_code  = $mi_obj->get_parameter( 'Ds_MerchantCode' );
			$secretsha256      = WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id ) );
			$order1            = $order_id;
			$order2            = WCRed()->clean_order_number( $order1 );
			$secretsha256_meta = WCRed()->get_order_meta( $order2, '_redsys_secretsha256', true );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'HTTP Notification received 2: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			// SECURITY (signature bypass fix): without a configured SHA-256 secret the
			// notification HMAC cannot be verified. The previous code trusted the public
			// Ds_MerchantCode (FUC) alone, letting an anonymous request forge a paid
			// notification. Fail closed instead.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'check_ipn_request_is_valid: rejected, no SHA-256 secret configured (merchant-code-only trust removed).' );
			}
			return false;
		}
	}

	/**
	 * Check for GPay HTTP Notification
	 */
	public function check_ipn_response() {

		@ob_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		if ( ! isset( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_die( esc_html( 'There is nothing to see here, do not access this page directly (Redsys Google Pay)' ), '', array( 'response' => 400 ) );
		}

		if ( isset( $_GET['checkout-price'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			WC()->frontend_includes();
			if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
				wc_load_cart();
			}

			// Bridge Autonomos user type from express custom fields for IRPF calculation.
			if ( isset( WC()->session ) && function_exists( 'autonomos_save_user_type_to_session' ) ) {
				$express_fields = WC()->session->get( 'redsys_express_custom_fields', array() );
				if ( is_array( $express_fields ) && isset( $express_fields['billing_user_type'] ) ) {
					autonomos_save_user_type_to_session( $express_fields['billing_user_type'] );
				}
			}

			$total_value = 0;
			if ( function_exists( 'WC' ) && WC()->cart ) {
				WC()->cart->calculate_shipping();
				WC()->cart->calculate_totals();
				$total_value = WC()->cart->total;
			}
			$total = wc_format_decimal( $total_value, 2 );

			echo wp_json_encode( array( 'total' => $total ) );
			exit;
		}
		$_POST = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $this->check_ipn_request_is_valid() ) {
			header( 'HTTP/1.1 200 OK' );
			do_action( 'valid_' . $this->id . '_standard_ipn_request', $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} else {
			wp_die( 'There is nothing to see here, do not access this page directly (Google Pay redirection)' );
		}
	}
	/**
	 * Successful Payment.
	 *
	 * @param array $params Post data after notify.
	 */
	public function successful_request( $params = null ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', '/****************************/' );
			WCRed()->log( 'googlepayredsys', '      successful_request      ' );
			WCRed()->log( 'googlepayredsys', '/****************************/' );
			WCRed()->log( 'googlepayredsys', ' ' );
		}

		if ( is_null( $params ) ) {
			$params = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$version     = sanitize_text_field( wp_unslash( $params['Ds_SignatureVersion'] ?? '' ) );
		$data        = sanitize_text_field( wp_unslash( $params['Ds_MerchantParameters'] ?? '' ) );
		$remote_sign = sanitize_text_field( wp_unslash( $params['Ds_Signature'] ?? '' ) );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', ' ' );
			WCRed()->log( 'googlepayredsys', '$version: ' . $version );
			WCRed()->log( 'googlepayredsys', '$data: ' . $data );
			WCRed()->log( 'googlepayredsys', '$remote_sign: ' . $remote_sign );
			WCRed()->log( 'googlepayredsys', ' ' );
		}

		$mi_obj            = new WooRedsysAPI();
		$usesecretsha256   = $this->secretsha256;
		$dscardnumbercompl = '';
		$dsexpiration      = '';
		$dsmerchantidenti  = '';
		$dscardnumber4     = '';
		$dsexpiryyear      = '';
		$dsexpirymonth     = '';
		$decodedata        = $mi_obj->decode_merchant_parameters( $data );
		$localsecret       = $mi_obj->create_merchant_signature_notif( $usesecretsha256, $data );

		// Verify cryptographic signature to prevent payment forgery.
		if ( ! $mi_obj->verify_signature_notif( $data, $remote_sign, $usesecretsha256 ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'Signature verification failed in successful_request. Local: ' . $localsecret . ' Remote: ' . $remote_sign );
			}
			return;
		}

		$total             = $mi_obj->get_parameter( 'Ds_Amount' );
		$ordermi           = $mi_obj->get_parameter( 'Ds_Order' );
		$dscode            = $mi_obj->get_parameter( 'Ds_MerchantCode' );
		$currency_code     = $mi_obj->get_parameter( 'Ds_Currency' );
		$response          = $mi_obj->get_parameter( 'Ds_Response' );
		$id_trans          = $mi_obj->get_parameter( 'Ds_AuthorisationCode' );
		$dsdate            = htmlspecialchars_decode( $mi_obj->get_parameter( 'Ds_Date' ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
		$dshour            = htmlspecialchars_decode( $mi_obj->get_parameter( 'Ds_Hour' ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
		$dstermnal         = $mi_obj->get_parameter( 'Ds_Terminal' );
		$dsmerchandata     = $mi_obj->get_parameter( 'Ds_MerchantData' );
		$dssucurepayment   = $mi_obj->get_parameter( 'Ds_SecurePayment' );
		$dscardcountry     = $mi_obj->get_parameter( 'Ds_Card_Country' );
		$dsconsumercountry = $mi_obj->get_parameter( 'Ds_ConsumerLanguage' );
		$dstransactiontype = $mi_obj->get_parameter( 'Ds_TransactionType' );
		$dsmerchantidenti  = $mi_obj->get_parameter( 'Ds_Merchant_Identifier' );
		$dscardbrand       = $mi_obj->get_parameter( 'Ds_Card_Brand' );
		$dsmechandata      = $mi_obj->get_parameter( 'Ds_MerchantData' );
		$dscargtype        = $mi_obj->get_parameter( 'Ds_Card_Type' );
		$dserrorcode       = $mi_obj->get_parameter( 'Ds_ErrorCode' );
		$dpaymethod        = $mi_obj->get_parameter( 'Ds_PayMethod' ); // D o R, D: Domiciliacion, R: Transferencia. Si se paga por Iupay o TC, no se utiliza.
		$response          = intval( $response );
		$secretsha256      = WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_text_field( $ordermi ) );
			$order1        = $ordermi;
			$order2        = WCRed()->clean_order_number( $order1 );
			$order         = WCRed()->get_order( (int) $order2 );
		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			WCRed()->log( 'googlepayredsys', 'successful_request: order not found. Ds_Order=' . ( isset( $ordermi ) ? $ordermi : '(empty)' ) . ', resolved_id=' . ( isset( $order2 ) ? $order2 : '(empty)' ) . ', remote_ip=' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '(unknown)' ) );
			header( 'HTTP/1.1 200 OK' );
			return;
		}
		if ( $order instanceof WC_Order ) {
			$restored = false;

			$stored_billing = $order->get_meta( '_gpay_billing_address_redsys', true );
			if ( is_array( $stored_billing ) ) {
				$current_billing = $order->get_address( 'billing' );
				$merged_billing  = $current_billing;
				foreach ( $stored_billing as $field => $value ) {
					if ( '' === (string) ( $merged_billing[ $field ] ?? '' ) && '' !== (string) $value ) {
						$merged_billing[ $field ] = $value;
						$restored                 = true;
					}
				}
				if ( $restored ) {
					$order->set_address( $merged_billing, 'billing' );
				}
			}

			$stored_shipping = $order->get_meta( '_gpay_shipping_address_redsys', true );
			if ( is_array( $stored_shipping ) ) {
				$current_shipping = $order->get_address( 'shipping' );
				$merged_shipping  = $current_shipping;
				foreach ( $stored_shipping as $field => $value ) {
					if ( '' === (string) ( $merged_shipping[ $field ] ?? '' ) && '' !== (string) $value ) {
						$merged_shipping[ $field ] = $value;
						$restored                  = true;
					}
				}
				if ( $restored ) {
					$order->set_address( $merged_shipping, 'shipping' );
				}
			}

			$billing_email_fallback = '';
			if ( '' === (string) $order->get_billing_email() ) {
				$billing_email_fallback = sanitize_email( (string) $order->get_meta( '_gpay_billing_email_redsys', true ) );
				if ( '' !== $billing_email_fallback ) {
					$order->set_billing_email( $billing_email_fallback );
					$restored = true;
				}
			}

			if ( is_callable( array( $order, 'get_billing_phone' ) ) && '' === (string) $order->get_billing_phone() ) {
				$billing_phone_fallback = (string) $order->get_meta( '_gpay_billing_phone_redsys', true );
				$billing_phone_fallback = sanitize_text_field( $billing_phone_fallback );
				if ( '' !== $billing_phone_fallback ) {
					$order->set_billing_phone( $billing_phone_fallback );
					$restored = true;
				}
			}

			if ( $this->id !== $order->get_payment_method() ) {
				$order->set_payment_method( $this );
				$restored = true;
			}

			if ( $restored ) {
				$order->save();
			}
		}
		if ( 'yes' === $this->debug && $order instanceof WC_Order ) {
			WCRed()->log(
				'googlepayredsys',
				sprintf(
					'IPN order state before payment_complete. order_id=%1$s method_id=%2$s method_title=%3$s customer_id=%4$s',
					(string) $order->get_id(),
					(string) $order->get_payment_method(),
					(string) $order->get_payment_method_title(),
					(string) $order->get_customer_id()
				)
			);
			WCRed()->log( 'googlepayredsys', 'IPN order billing address: ' . print_r( $order->get_address( 'billing' ), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'googlepayredsys', 'IPN order shipping address: ' . print_r( $order->get_address( 'shipping' ), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}
		$secret_used = $usesecretsha256;
		if ( ! empty( $secretsha256 ) ) {
			$secret_used = $secretsha256;
		}
		$secretsha256_meta = WCRed()->get_order_meta( $order2, '_redsys_secretsha256', true );
		if ( ! empty( $secretsha256_meta ) ) {
			$secret_used = $secretsha256_meta;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', 'SHA256 Settings: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'googlepayredsys', 'SHA256 Transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'googlepayredsys', 'decode_merchant_parameters: ' . $decodedata );
			WCRed()->log( 'googlepayredsys', 'create_merchant_signature_notif: ' . $localsecret );
			WCRed()->log( 'googlepayredsys', 'Ds_Amount: ' . $total );
			WCRed()->log( 'googlepayredsys', 'Ds_Order: ' . $ordermi );
			WCRed()->log( 'googlepayredsys', 'Ds_MerchantCode: ' . $dscode );
			WCRed()->log( 'googlepayredsys', 'Ds_Currency: ' . $currency_code );
			WCRed()->log( 'googlepayredsys', 'Ds_Response: ' . $response );
			WCRed()->log( 'googlepayredsys', 'Ds_AuthorisationCode: ' . $id_trans );
			WCRed()->log( 'googlepayredsys', 'Ds_Date: ' . $dsdate );
			WCRed()->log( 'googlepayredsys', 'Ds_Hour: ' . $dshour );
			WCRed()->log( 'googlepayredsys', 'Ds_Terminal: ' . $dstermnal );
			WCRed()->log( 'googlepayredsys', 'Ds_MerchantData: ' . $dsmerchandata );
			WCRed()->log( 'googlepayredsys', 'Ds_SecurePayment: ' . $dssucurepayment );
			WCRed()->log( 'googlepayredsys', 'Ds_Card_Country: ' . $dscardcountry );
			WCRed()->log( 'googlepayredsys', 'Ds_ConsumerLanguage: ' . $dsconsumercountry );
			WCRed()->log( 'googlepayredsys', 'Ds_Card_Type: ' . $dscargtype );
			WCRed()->log( 'googlepayredsys', 'Ds_TransactionType: ' . $dstransactiontype );
			WCRed()->log( 'googlepayredsys', 'Ds_Merchant_Identifiers_Amount: ' . $response );
			WCRed()->log( 'googlepayredsys', 'Ds_Card_Brand: ' . $dscardbrand );
			WCRed()->log( 'googlepayredsys', 'Ds_MerchantData: ' . $dsmechandata );
			WCRed()->log( 'googlepayredsys', 'Ds_ErrorCode: ' . $dserrorcode );
			WCRed()->log( 'googlepayredsys', 'Ds_PayMethod: ' . $dpaymethod );
		}

			// Successful payment.
		if ( $response >= 0 && $response < 100 ) {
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

			// Ensure the order is flagged as Google Pay before marking it paid.
			if ( is_callable( array( $order, 'set_payment_method' ) ) ) {
				$order->set_payment_method( $this->id );
				if ( is_callable( array( $order, 'set_payment_method_title' ) ) ) {
					$gateway_title = is_callable( array( $this, 'get_title' ) ) ? (string) $this->get_title() : __( 'Google Pay', 'woocommerce-redsys' );
					$order->set_payment_method_title( $gateway_title );
				}
				if ( is_callable( array( $order, 'save' ) ) ) {
					$order->save();
				}
			}

			$this->maybe_ensure_subscription_customer( $order );
			$decoded_params = json_decode( $decodedata, true );
			if ( is_array( $decoded_params ) ) {
				$this->maybe_save_subscription_token_from_params( $order, $decoded_params );
			}

			// Ensure transactional emails are initialized (payment callbacks).
			if ( function_exists( 'WC' ) && is_callable( array( WC(), 'mailer' ) ) ) {
				WC()->mailer();
			}

			$order->payment_complete();

			if ( WCRed()->order_needs_preauth( $order->get_id() ) ) {
				$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
			}

			if ( ! empty( $ordermi ) ) {
				$data['_payment_order_number_redsys'] = $ordermi;
			}
			if ( ! empty( $dstermnal ) ) {
				$data['_payment_terminal_redsys'] = $dstermnal;
			}
			if ( ! empty( $id_trans ) ) {
				$data['_authorisation_code_redsys'] = $id_trans;
			}
			if ( ! empty( $currency_code ) ) {
				$data['_corruncy_code_redsys'] = $currency_code;
			}
			if ( ! empty( $secret_used ) ) {
				$data['_redsys_secretsha256'] = $secret_used;
			}
			if ( ! empty( $dscode ) ) {
				$data['_order_fuc_redsys'] = $dscode;
			}

			if ( ! empty( $data ) ) {
				WCRed()->update_order_meta( $order->get_id(), $data );
			}

			do_action( $this->id . '_post_payment_complete', $order->get_id() );
			return;
		}

		// refund.
		if ( '3' === $dstransactiontype ) {
			if ( 900 === $response ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'Response 900 (refund)' );
				}
				WCRed()->set_redsys_transient( $order->get_id() . '_redsys_refund', 'yes' );

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'WCRed()->update_order_meta to "refund yes"' );
				}
				$status = $order->get_status();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'New Status in request: ' . $status );
				}
				$order->add_order_note( __( 'Order Payment refunded by Redsys', 'woocommerce-redsys' ) );
				return;
			}
			$order->add_order_note( __( 'There was an error refunding', 'woocommerce-redsys' ) );
			exit;
		}
	}
	/**
	 * Process a refund if supported.
	 *
	 * @param  int    $order_id Order ID.
	 * @param  float  $amount Refund amount.
	 * @param  string $reason Refund reason.
	 * @return bool True or false based on success, or a WP_Error object.
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		// Do your refund here. Refund $amount for the order with ID $order_id _transaction_id.
		set_time_limit( 0 );
		$order = wc_get_order( $order_id );

		$transaction_id = WCRed()->get_redsys_order_number( $order_id );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'googlepayredsys', __( '$order_id#: ', 'woocommerce-redsys' ) . $transaction_id );
		}
		if ( ! $amount ) {
			$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		} else {
			$order_total_sign = number_format( $amount, 2, '', '' );
		}

		if ( ! empty( $transaction_id ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', __( 'check_redsys_refund Asking for order #: ', 'woocommerce-redsys' ) . $order_id );
			}

			$refund_asked = WCRed()->ask_for_refund( $order_id, $transaction_id, $order_total_sign, $this->id );

			if ( is_wp_error( $refund_asked ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', __( 'Refund Failed: ', 'woocommerce-redsys' ) . $refund_asked->get_error_message() );
				}
				return new WP_Error( 'error', $refund_asked->get_error_message() );
			}
			if ( $refund_asked ) {
				WCRed()->delete_redsys_transient( $order->get_id() . '_redsys_refund' );
				return true;
			}
		} else {
			if ( 'yes' === $this->debug && $result ) {
				WCRed()->log( 'googlepayredsys', __( 'Refund Failed: No transaction ID', 'woocommerce-redsys' ) );
			}
			return new WP_Error( 'error', __( 'Refund Failed: No transaction ID', 'woocommerce-redsys' ) );
		}
	}
	/**
	 * Payment_fields function.
	 */
	public function payment_fields() {

		if ( is_checkout() && WCRed()->is_gateway_enabled( 'googlepayredsys' ) ) {

			echo '<style>
					#redsys-gpay-button {
						width: 300px;
						height: 50px;
						text-align: center;
						margin: 0 auto;
						margin-top: 15px;
					}
					@media only screen and (min-width: 768px) {
						#redsys-gpay-button {
							width: 400px;
							height: 50px;
						}
					}
				</style>';
			$allowed_html = array(
				'br'     => array(),
				'p'      => array(
					'style' => array(),
					'class' => array(),
					'id'    => array(),
				),
				'span'   => array(
					'style' => array(),
					'class' => array(),
					'id'    => array(),
				),
				'strong' => array(),
				'a'      => array(
					'href'   => array(),
					'title'  => array(),
					'class'  => array(),
					'id'     => array(),
					'target' => array(),
				),
			);
			/**
			 * Filter to add more tags to the allowed html.
			 *
			 * @since 22.0.0
			 */
			$allowed_html_filter = apply_filters( 'redsys_kses_descripcion', $allowed_html );
			echo '<p>' . wp_kses( $this->description, $allowed_html_filter ) . '</p>';
			echo '<div id="redsys-gpay-button"></div>';
			echo '<input type="hidden" id="gpay-token-redsys" name="gpay-token-redsys" value="" />';
			$price                              = WC()->cart->get_cart_total();
			$_SESSION['redsys_gpay_cart_total'] = $price;
		}
	}

	/**
	 * Check if the cart contains a subscription product.
	 *
	 * @return bool
	 */
	protected function cart_contains_subscription() {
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
	 * Load Google Pay JS
	 *
	 * @param int $price Price.
	 */
	public function load_google_pay_js( $price = false ) {
		// Do not enqueue legacy shortcode scripts when using the block-based checkout to avoid sandboxed iframes.
		if ( function_exists( 'WCRed' ) && WCRed()->checkout_use_block() ) {
			return;
		}
		if ( is_checkout() && WCRed()->is_gateway_enabled( 'googlepayredsys' ) ) {
			if ( ! $price ) {
				$order_total = WC()->cart->total;
			} else {
				$order_total = $price;
			}
			if ( 'yes' === $this->testmode ) {
				$environment = 'TEST';
			} else {
				$environment = 'PRODUCTION';
			}
			$store_country = wc_get_base_location()['country'];
			$time          = time();

			// Use 'subscribe' button type for subscriptions.
			$button_type = $this->cart_contains_subscription() ? 'subscribe' : $this->button_type;

			wp_deregister_script( 'gpay-redsys' );
			wp_register_script( 'redsys-external-pay-js', 'https://pay.google.com/gp/p/js/pay.js', array(), $time, true );
			wp_register_script( 'gpay-redsys', esc_url( REDSYS_PLUGIN_URL_P ) . 'assets/js/gpay-redsys.min.js', array( 'jquery', 'redsys-external-pay-js' ), $time, true );
			$script_data_array = array(
				'gatewayMerchantId' => $this->customer,
				'merchantId'        => $this->g_merchant_id,
				'merchantName'      => WCRed()->clean_data( $this->commercename ),
				'merchantOrigin'    => get_site_url(),
				'environment'       => $environment,
				'countryCode'       => $store_country,
				'currencyCode'      => get_woocommerce_currency(),
				'totalPriceStatus'  => 'FINAL',
				'totalPrice'        => $order_total,
				'timeLoadButton'    => $this->time_load_button,
				'url_site'          => get_site_url(),
				'buttonColor'       => $this->button_color,
				'buttonType'        => $button_type,
				'buttonLocale'      => $this->button_locale,
				'isSubscription'    => $this->cart_contains_subscription() ? 'yes' : 'no',
			);
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', '$script_data_array: ' . print_r( $script_data_array, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			wp_localize_script( 'gpay-redsys', 'gpay_redsys', $script_data_array );
			wp_enqueue_script( 'redsys-external-pay-js' );
			wp_enqueue_script( 'gpay-redsys' );
			wp_add_inline_script( 'gpay-redsys', 'onGooglePayLoaded()' );
		}
	}
	/**
	 * Process the payment and return the result.
	 *
	 * @param int $order_id Order ID.
	 */
	public function save_field_update_order_meta( $order_id ) {

		if ( isset( $_POST['payment_method'] ) && 'googlepayredsys' === sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'googlepayredsys', 'HTTP $_POST checkout received: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			$data = array(); // Inicializar array $data para almacenar los datos de la orden.

			// nosemgrep audit.php.lang.misc.filter-input-no-filter.
			$gpay_token_raw = filter_input( INPUT_POST, 'gpay-token-redsys', FILTER_UNSAFE_RAW );
			if ( ! empty( $gpay_token_raw ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$gpay_token = sanitize_text_field( $gpay_token_raw );

				$data['_gpay_token_redsys'] = $gpay_token;

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'googlepayredsys', 'Google Pay token received (base64): ' . $gpay_token_raw );
					$decoded_token = base64_decode( $gpay_token_raw ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
					if ( false !== $decoded_token ) {
						WCRed()->log( 'googlepayredsys', 'Google Pay token decoded payload: ' . $decoded_token );
					} else {
						WCRed()->log( 'googlepayredsys', 'Google Pay token could not be base64 decoded.' );
					}
				}
			}

			// Asegurarse de que $data no esté vacío antes de actualizar el meta de la orden.
			if ( ! empty( $data ) ) {
				WCRed()->update_order_meta( $order_id, $data );
			}
		}
	}

	/**
	 * Declare payment gateway features.
	 *
	 * @return array
	 */
	public function get_payment_gateway_features() {
		return array();
	}
}
/**
 * Add the gateway to WooCommerce
 *
 * @param array $methods WooCommerce payment methods.
 */
function woocommerce_add_gateway_googlepay_redsys( $methods ) { // phpcs:ignore Universal.Files.SeparateFunctionsFromOO.Mixed
	$methods[] = 'WC_Gateway_Googlepay_Checkout';
	return $methods;
}
add_filter( 'woocommerce_payment_gateways', 'woocommerce_add_gateway_googlepay_redsys' );

/**
 * Check if customer can pay for SUMO Subscriptions with Google Pay.
 *
 * @param bool     $can_charge      Whether the customer can be charged.
 * @param int      $subscription_id Subscription ID.
 * @param WC_Order $renewal_order   Renewal order.
 * @return bool
 */
function googlepay_can_charge_customer( $can_charge, $subscription_id, $renewal_order ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return true;
}
add_filter( 'sumosubscriptions_is_googlepayredsys_preapproval_status_valid', 'googlepay_can_charge_customer', 10, 3 );

/**
 * Renew SUMO Subscriptions with Google Pay.
 *
 * @param bool     $is_successful   Whether payment was successful.
 * @param int      $subscription_id Subscription ID.
 * @param WC_Order $renewal_order   Renewal order.
 * @param bool     $retry           Whether this is a retry.
 */
function googlepay_renew_sumo_subscription( $is_successful, $subscription_id, $renewal_order, $retry = false ) {
	$gateway = new WC_Gateway_Googlepay_Checkout();
	return $gateway->renew_sumo_subscription( $is_successful, $subscription_id, $renewal_order, $retry );
}
add_filter( 'sumosubscriptions_is_googlepayredsys_preapproved_payment_transaction_success', 'googlepay_renew_sumo_subscription', 10, 4 );
