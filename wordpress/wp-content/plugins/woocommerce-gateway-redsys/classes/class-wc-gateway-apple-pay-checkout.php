<?php
/**
 * Apple Pay Gateway
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 23.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

/**
 * WC_Gateway_Google_Pay_Checkout class.
 *
 * @extends WC_Payment_Gateway
 */
class WC_Gateway_Apple_Pay_Checkout extends WC_Payment_Gateway {

	/**
	 * The ID of the gateway.
	 *
	 * @var string
	 */
	public $id;

	/**
	 * The icon of the gateway.
	 *
	 * @var string
	 */
	public $icon;

	/**
	 * Indicates if the gateway has fields.
	 *
	 * @var bool
	 */
	public $has_fields;

	/**
	 * The live URL for the gateway.
	 *
	 * @var string
	 */
	public $liveurl;

	/**
	 * The test URL for the gateway.
	 *
	 * @var string
	 */
	public $testurl;

	/**
	 * The test SHA256 for the gateway.
	 *
	 * @var string
	 */
	public $testsha256;

	/**
	 * Indicates if the gateway is in test mode.
	 *
	 * @var bool
	 */
	public $testmode;

	/**
	 * The test environment URL for the gateway.
	 *
	 * @var string
	 */
	public $testurlenv;

	/**
	 * The title of the gateway.
	 *
	 * @var string
	 */
	public $method_title;

	/**
	 * The description of the gateway.
	 *
	 * @var string
	 */
	public $method_description;

	/**
	 * Indicates if the gateway does not use HTTPS.
	 *
	 * @var bool
	 */
	public $not_use_https;

	/**
	 * The notify URL for the gateway.
	 *
	 * @var string
	 */
	public $notify_url;

	/**
	 * The notify URL without HTTPS for the gateway.
	 *
	 * @var string
	 */
	public $notify_url_not_https;

	/**
	 * The merchant ID for the gateway.
	 *
	 * @var string
	 */
	public $g_merchant_id;

	/**
	 * The XPay type for the gateway.
	 *
	 * @var string
	 */
	public $xpay_type;

	/**
	 * The XPay origin for the gateway.
	 *
	 * @var string
	 */
	public $xpay_origen;

	/**
	 * The title of the gateway.
	 *
	 * @var string
	 */
	public $title;

	/**
	 * The description of the gateway.
	 *
	 * @var string
	 */
	public $description;

	/**
	 * The customer for the gateway.
	 *
	 * @var string
	 */
	public $customer;

	/**
	 * The commerce name for the gateway.
	 *
	 * @var string
	 */
	public $commercename;

	/**
	 * The terminal for the gateway.
	 *
	 * @var string
	 */
	public $terminal;
	/**
	 * Terminal type (mixed/secure).
	 *
	 * @var string
	 */
	public $terminaltype;

	/**
	 * The secret SHA256 for the gateway.
	 *
	 * @var string
	 */
	public $secretsha256;

	/**
	 * The custom test SHA256 for the gateway.
	 *
	 * @var string
	 */
	public $customtestsha256;

	/**
	 * The Redsys language for the gateway.
	 *
	 * @var string
	 */
	public $redsyslanguage;

	/**
	 * Indicates if the gateway is in debug mode.
	 *
	 * @var bool
	 */
	public $debug;

	/**
	 * Indicates if the gateway is for testing purposes.
	 *
	 * @var bool
	 */
	public $testforuser;

	/**
	 * The user ID for testing purposes.
	 *
	 * @var int
	 */
	public $testforuserid;

	/**
	 * The checkout button text for the gateway.
	 *
	 * @var string
	 */
	public $buttoncheckout;

	/**
	 * The button background color for the gateway.
	 *
	 * @var string
	 */
	public $butonbgcolor;

	/**
	 * The button text color for the gateway.
	 *
	 * @var string
	 */
	public $butontextcolor;

	/**
	 * The description of the gateway for Redsys.
	 *
	 * @var string
	 */
	public $descripredsys;

	/**
	 * Indicates if the gateway should be shown for testing purposes.
	 *
	 * @var bool
	 */
	public $testshowgateway;

	/**
	 * The merchant ID PEM for the gateway.
	 *
	 * @var string
	 */
	public $merchant_id_pem;

	/**
	 * The merchant ID key for the gateway.
	 *
	 * @var string
	 */
	public $merchant_id_key;

	/**
	 * The log for the gateway.
	 *
	 * @var string
	 */
	public $log;

	/**
	 * The supported features for the gateway.
	 *
	 * @var array
	 */
	public $supports;

	/**
	 * Indicates if the gateway is enabled.
	 *
	 * @var bool
	 */
	public $enabled;

	/**
	 * The live URL for the gateway.
	 *
	 * @var string
	 */
	public $liveurlrest;
	/**
	 * Live URL for redirect flow.
	 *
	 * @var string
	 */
	public $liveurlredirect;

	/**
	 * The test URL for the gateway.
	 *
	 * @var string
	 */
	public $testurlrest;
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
		$this->id = 'applepayredsys';
		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'applepayredsys' ) ) ) {
			$logo_url   = WCRed()->get_redsys_option( 'logo', 'applepayredsys' );
			$this->icon = apply_filters( 'woocommerce_' . $this->id . '_iconn', $logo_url );
		} else {
			$this->icon = apply_filters( 'woocommerce_' . $this->id . '_icon', REDSYS_PLUGIN_URL_P . 'assets/images/apple-pay.svg' );
		}
		$this->has_fields           = true;
		$this->liveurl              = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->liveurlrest          = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->liveurlredirect      = 'https://sis.redsys.es/sis/realizarPago';
		$this->testsha256           = 'sq7HjrUOBfKmC576ILgskD5srU870gJ7';
		$this->testmode             = WCRed()->get_redsys_option( 'testmode', 'applepayredsys' );
		$this->testurlenv           = WCRed()->get_redsys_option( 'testurlenv', 'applepayredsys' );
		$test_base_url              = 'sis-i' === $this->testurlenv ? 'https://sis-i.redsys.es:25443' : 'https://sis-t.redsys.es:25443';
		$this->testurl              = $test_base_url . '/sis/rest/trataPeticionREST';
		$this->testurlrest          = $test_base_url . '/sis/rest/trataPeticionREST';
		$this->testurlredirect      = $test_base_url . '/sis/realizarPago';
		$this->method_title         = __( 'Apple Pay Checkout Premium (by José Conti)', 'woocommerce-redsys' );
		$this->method_description   = __( 'Apple Pay Checkout adding the Apple Pay Button in the checkout.', 'woocommerce-redsys' );
		$this->not_use_https        = WCRed()->get_redsys_option( 'not_use_https', 'applepayredsys' );
		$this->notify_url           = add_query_arg( 'wc-api', 'WC_Gateway_' . $this->id, WCRed()->get_notify_home_url( true ) );
		$this->notify_url_not_https = str_replace( 'https:', 'http:', add_query_arg( 'wc-api', 'WC_Gateway_' . $this->id, WCRed()->get_notify_home_url( true ) ) );
		// Load the settings.
		$this->init_form_fields();
		$this->init_settings();
		// Define user set variables.
		$this->g_merchant_id    = WCRed()->get_redsys_option( 'g_merchant_id', 'applepayredsys' );
		$this->xpay_type        = 'Apple';
		$this->xpay_origen      = 'WEB';
		$this->title            = WCRed()->get_redsys_option( 'title', 'applepayredsys' );
		$this->description      = WCRed()->get_redsys_option( 'description', 'applepayredsys' );
		$this->customer         = WCRed()->get_redsys_option( 'customer', 'applepayredsys' );
		$this->commercename     = WCRed()->get_redsys_option( 'commercename', 'applepayredsys' );
		$this->terminal         = WCRed()->get_redsys_option( 'terminal', 'applepayredsys' );
		$this->terminaltype     = WCRed()->get_redsys_option( 'terminaltype', 'applepayredsys' );
		$this->secretsha256     = WCRed()->get_redsys_option( 'secretsha256', 'applepayredsys' );
		$this->customtestsha256 = WCRed()->get_redsys_option( 'customtestsha256', 'applepayredsys' );
		$this->redsyslanguage   = WCRed()->get_redsys_option( 'redsyslanguage', 'applepayredsys' );
		$this->debug            = WCRed()->get_redsys_option( 'debug', 'applepayredsys' );
		$this->testforuser      = WCRed()->get_redsys_option( 'testforuser', 'applepayredsys' );
		$this->testforuserid    = WCRed()->get_redsys_option( 'testforuserid', 'applepayredsys' );
		$this->buttoncheckout   = WCRed()->get_redsys_option( 'buttoncheckout', 'applepayredsys' );
		$this->butonbgcolor     = WCRed()->get_redsys_option( 'butonbgcolor', 'applepayredsys' );
		$this->butontextcolor   = WCRed()->get_redsys_option( 'butontextcolor', 'applepayredsys' );
		$this->descripredsys    = WCRed()->get_redsys_option( 'descripredsys', 'applepayredsys' );
		$this->testshowgateway  = WCRed()->get_redsys_option( 'testshowgateway', 'applepayredsys' );
		$this->merchant_id_pem  = WCRed()->get_redsys_option( 'merchant_id_pem', 'applepayredsys' );
		$this->merchant_id_key  = WCRed()->get_redsys_option( 'merchant_id_key', 'applepayredsys' );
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

		// Apple Pay JS.
		add_action( 'wp_enqueue_scripts', array( $this, 'load_apple_pay_js' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'load_apple_pay_js' ) );

		// Save checkout data form Apple Pay.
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
	 * Apple Pay subscriptions store a Redsys subscription token (R) during the initial payment.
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
				__( 'Redsys gateway is required to process subscription renewals for Apple Pay.', 'woocommerce-redsys' )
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
					$error_msg = 'Error: YITH Apple Pay renewal failed';
				}
				ywsbs_register_failed_payment( $renewal_order, $error_msg );
			}
			return false === $result || is_wp_error( $result ) ? false : $result;
		}

		// Redsys gateway not available.
		if ( function_exists( 'ywsbs_register_failed_payment' ) ) {
			ywsbs_register_failed_payment( $renewal_order, 'Error: Redsys gateway required for Apple Pay renewals' );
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
	 * Log WBTE subscription status changes for Apple Pay gateway.
	 *
	 * @param object $subscription WBTE Subscription object.
	 */
	public function wbte_log_subscription_status_change( $subscription ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'applepayredsys', 'WBTE Subscription #' . $subscription->get_id() . ' status changed to: ' . $subscription->get_status() );
		}
	}
	/**
	 * Add gateway to SUMO Subscriptions available gateways.
	 *
	 * @param array $subscription_gateways Subscription gateways.
	 * @return array
	 */
	public static function add_subscription_supports( $subscription_gateways ) {
		$subscription_gateways[] = 'applepayredsys';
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
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '/****************************/' );
			WCRed()->log( 'applepayredsys', '       Once upon a time       ' );
			WCRed()->log( 'applepayredsys', '/****************************/' );
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '/********************************************/' );
			WCRed()->log( 'applepayredsys', '  Doing SUMO scheduled_subscription_payment   ' );
			WCRed()->log( 'applepayredsys', '/********************************************/' );
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '$order_id: ' . $order_id );
			WCRed()->log( 'applepayredsys', '$user_id: ' . $user_id );
		}

		if ( 'yes' === $redsys_done ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', 'Payment is complete EXIT' );
				WCRed()->log( 'applepayredsys', '/******************************************/' );
				WCRed()->log( 'applepayredsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'applepayredsys', '/******************************************/' );
			}
			return true;
		}

		if ( ! $user_id ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', 'SUMO subscription without user id, aborting' );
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
					$error_msg = 'Error: SUMO Apple Pay renewal failed';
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
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '/***********************************************/' );
			WCRed()->log( 'applepayredsys', '  WPSubscription: Copying Redsys meta            ' );
			WCRed()->log( 'applepayredsys', '  From order #' . $old_order->get_id() . ' to renewal #' . $new_order->get_id() );
			WCRed()->log( 'applepayredsys', '/***********************************************/' );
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
				WCRed()->log( 'applepayredsys', 'WPSubscription: Renewal #' . $order_id . ' already paid (_redsys_done), skipping.' );
			}
			return;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '/***********************************************/' );
			WCRed()->log( 'applepayredsys', '  WPSubscription: Processing renewal payment     ' );
			WCRed()->log( 'applepayredsys', '/***********************************************/' );
			WCRed()->log( 'applepayredsys', 'Renewal Order #' . $order_id );
			WCRed()->log( 'applepayredsys', 'Subscription #' . $subscription_id );
			WCRed()->log( 'applepayredsys', 'Amount: ' . $new_order->get_total() );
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
			<?php esc_html_e( 'Apple Pay (by José Conti)', 'woocommerce-redsys' ); ?>
		</h3>
		<p><?php esc_html_e( 'Apple Pay works by Showing an Apple Pay buttom at Checkout', 'woocommerce-redsys' ); ?></p>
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
		$selections = (array) WCRed()->get_redsys_option( 'testforuserid', 'applepayredsys' );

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
		$selections_show = (array) WCRed()->get_redsys_option( 'testshowgateway', 'applepayredsys' );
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
				'label'   => __( 'Enable Apple Pay', 'woocommerce-redsys' ),
				'default' => 'no',
			),
			'title'            => array(
				'title'       => __( 'Title', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This controls the title which the user sees during checkout.', 'woocommerce-redsys' ),
				'default'     => __( 'Apple Pay', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'description'      => array(
				'title'       => __( 'Description', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'description' => __( 'This controls the description which the user sees during checkout.', 'woocommerce-redsys' ),
				'default'     => __( 'Pay via Apple Pay With your Apple ID.', 'woocommerce-redsys' ),
			),
			'expressonproduct' => array(
				'title'       => __( 'Express Checkout on Product Pages', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable Apple Pay Express button on product pages', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => __( 'Display Apple Pay button on individual product pages for quick checkout.', 'woocommerce-redsys' ),
			),
			'blockpaymenttype' => array(
				'title'       => __( 'Payment type in blocks checkout', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Choose how Apple Pay appears in the WooCommerce blocks checkout.', 'woocommerce-redsys' ),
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
				'title'       => __( 'Apple MerchantID Identifier', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Ex: merchant.com.tusitio.wwww', 'woocommerce-redsys' ),
			),
			'merchant_id_pem'  => array(
				'title'       => __( 'FULL Path to merchant_id.pem', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Ex: /home/account/public_html/wp-content/random-name-434934/merchant_id.pem', 'woocommerce-redsys' ),
			),
			'merchant_id_key'  => array(
				'title'       => __( 'FULL Path to merchant_id.key', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Ex: /home/account/public_html/wp-content/random-name-434934/merchant_id.key', 'woocommerce-redsys' ),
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
				'description' => __( 'WARNING: This field es mandatory with Apple Pay', 'woocommerce-redsys' ),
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
			'testmode'         => array(
				'title'       => __( 'Running in test mode', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Running in test mode', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => sprintf( __( 'This is here for Apple Pay testing proupouse, but Apple Pay dont work with Redsys Test Terminal .', 'woocommerce-redsys' ) ),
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
				'description' => __( 'When enabled, a modal will appear before Apple Pay to collect required custom checkout fields that would otherwise be skipped in the Express flow.', 'woocommerce-redsys' ),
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
				'description' => __( 'Log Apple Pay events, such as notifications requests, inside <code>WooCommerce > Status > Logs</code> (search for logs named "applepayredsys").', 'woocommerce-redsys' ),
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
		$selections      = (array) WCRed()->get_redsys_option( 'testforuserid', 'applepayredsys' );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '/****************************/' );
			WCRed()->log( 'applepayredsys', '     Checking user test       ' );
			WCRed()->log( 'applepayredsys', '/****************************/' );
			WCRed()->log( 'applepayredsys', ' ' );
		}

		if ( 'yes' === $usertest_active ) {

			if ( ! empty( $selections ) ) {
				foreach ( $selections as $user_id ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', ' ' );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', '   Checking user ' . $userid );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', ' ' );
						WCRed()->log( 'applepayredsys', ' ' );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', '  User in forach ' . $user_id );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', ' ' );
					}
					if ( (string) $user_id === (string) $userid ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'applepayredsys', ' ' );
							WCRed()->log( 'applepayredsys', '/****************************/' );
							WCRed()->log( 'applepayredsys', '   Checking user test TRUE    ' );
							WCRed()->log( 'applepayredsys', '/****************************/' );
							WCRed()->log( 'applepayredsys', ' ' );
							WCRed()->log( 'applepayredsys', ' ' );
							WCRed()->log( 'applepayredsys', '/********************************************/' );
							WCRed()->log( 'applepayredsys', '  User ' . $userid . ' is equal to ' . $user_id );
							WCRed()->log( 'applepayredsys', '/********************************************/' );
							WCRed()->log( 'applepayredsys', ' ' );
						}
						return true;
					}
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', ' ' );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', '  Checking user test continue ' );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', ' ' );
					}
					continue;
				}
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', '  Checking user test FALSE    ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				return false;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', '  Checking user test FALSE    ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				return false;
			}
		} else {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', ' ' );
				WCRed()->log( 'applepayredsys', '/****************************/' );
				WCRed()->log( 'applepayredsys', '     User test Disabled.      ' );
				WCRed()->log( 'applepayredsys', '/****************************/' );
				WCRed()->log( 'applepayredsys', ' ' );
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
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', '          URL Test RD         ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				$url = $this->testurl;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', '          URL Test WS         ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				$url = $this->testurlws;
			}
		} else {
			$user_test = $this->check_user_test_mode( $user_id );
			if ( $user_test ) {
				if ( 'rd' === $type ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', ' ' );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', '          URL Test RD         ' );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', ' ' );
					}
					$url = $this->testurl;
				} else {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'applepayredsys', ' ' );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', '          URL Test WS         ' );
						WCRed()->log( 'applepayredsys', '/****************************/' );
						WCRed()->log( 'applepayredsys', ' ' );
					}
					$url = $this->testurlws;
				}
			} elseif ( 'rd' === $type ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', '          URL Live RD         ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				$url = $this->liveurl;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', '          URL Live WS         ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				$url = $this->liveurlws;
			}
		}
		return $url;
	}
	/**
	 * Get the SHA256 key based on the user and test mode.
	 *
	 * @param int $user_id User ID.
	 * @return string The SHA256 key.
	 */
	public function get_redsys_sha256( $user_id ) {
		if ( 'yes' === $this->testmode ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', ' ' );
				WCRed()->log( 'applepayredsys', '/****************************/' );
				WCRed()->log( 'applepayredsys', '         SHA256 Test.         ' );
				WCRed()->log( 'applepayredsys', '/****************************/' );
				WCRed()->log( 'applepayredsys', ' ' );
			}

			$customtestsha256 = $this->customtestsha256 ? mb_convert_encoding( $this->customtestsha256, 'ISO-8859-1', 'UTF-8' ) : '';
			if ( ! empty( $customtestsha256 ) ) {
				$sha256 = $customtestsha256;
			} else {
				$sha256 = mb_convert_encoding( $this->testsha256, 'ISO-8859-1', 'UTF-8' );
			}
		} else {
			$user_test = $this->check_user_test_mode( $user_id );
			if ( $user_test ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', '      USER SHA256 Test.       ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', ' ' );
				}

				$customtestsha256 = $this->customtestsha256 ? mb_convert_encoding( $this->customtestsha256, 'ISO-8859-1', 'UTF-8' ) : '';
				if ( ! empty( $customtestsha256 ) ) {
					$sha256 = $customtestsha256;
				} else {
					$sha256 = mb_convert_encoding( $this->testsha256, 'ISO-8859-1', 'UTF-8' );
				}
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', '     USER SHA256 NOT Test.    ' );
					WCRed()->log( 'applepayredsys', '/****************************/' );
					WCRed()->log( 'applepayredsys', ' ' );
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
	 * Get a stable signature for the current cart contents.
	 *
	 * This signature must NOT change when totals/taxes change (shipping address/method),
	 * otherwise the Apple Pay (Blocks) Cart flow may create multiple draft orders and
	 * user data (billing/shipping) can end up saved on a different order than the one paid.
	 *
	 * @return string
	 */
	protected static function get_cart_contents_signature() {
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
	 * Get redsys Args for passing to PP
	 *
	 * @param WC_Order $order Order object.
	 *
	 * @return array
	 */
	public function get_redsys_args( $order ) {

		$order_id = $order->get_id();

		// Subscriptions require a user account to store the recurring Redsys token.
		if ( WCRed()->order_contains_subscription( $order_id ) ) {
			$this->maybe_ensure_subscription_customer( $order );
		}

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
		$ds_xpay_data        = WCRed()->get_order_meta( $order_id, '_apple_token_redsys', true );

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

		$gpay_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'apple_modify_data_to_send', $gpay_data_send, $order_id, 'applepayredsys', 'yes' === $redsys->debug );

		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', 'Data sent to Apple Pay, $gpay_data_send: ' . print_r( $gpay_data_send, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'applepayredsys', ' ' );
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
		if ( ! empty( $this->g_merchant_id ) ) {
			$miobj->set_parameter( 'DS_MERCHANT_MERCHANTIDENTIFIER', $this->g_merchant_id );
		}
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
			WCRed()->log( 'applepayredsys', 'Generating payment form for order ' . $order->get_order_number() . '. Sent data: ' . print_r( $redsys_args, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'applepayredsys', 'Helping to understand the encrypted code: ' );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_AMOUNT: ' . $gpay_data_send['order_total_sign'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_ORDER: ' . $gpay_data_send['transaction_id2'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TITULAR: ' . WCRed()->clean_data( $gpay_data_send['name'] ) . ' ' . WCRed()->clean_data( $gpay_data_send['lastname'] ) );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTCODE: ' . $gpay_data_send['customer'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_CURRENCY' . $gpay_data_send['currency'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $gpay_data_send['transaction_type'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TERMINAL: ' . $gpay_data_send['DSMerchantTerminal'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTURL: ' . $gpay_data_send['final_notify_url'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_URLOK: ' . $gpay_data_send['url_ok'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_URLKO: ' . $gpay_data_send['returnfromredsys'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_CONSUMERLANGUAGE: ' . $gpay_data_send['gatewaylanguage'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $gpay_data_send['product_description'] ) );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_PAYMETHODS: xpay' );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTIDENTIFIER: ' . $this->g_merchant_id );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_URLOK: ' . $gpay_data_send['url_ok'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_URLKO: ' . $gpay_data_send['returnfromredsys'] );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTURL: ' . $gpay_data_send['final_notify_url'] );
			if ( ! empty( $ds_xpay_data ) ) {
				WCRed()->log( 'applepayredsys', 'DS_XPAYDATA length: ' . strlen( $ds_xpay_data ) );
				WCRed()->log( 'applepayredsys', 'DS_XPAYTYPE: ' . $this->xpay_type );
				WCRed()->log( 'applepayredsys', 'DS_XPAYORIGEN: ' . $this->xpay_origen );
			} else {
				WCRed()->log( 'applepayredsys', 'DS_XPAYDATA EMPTY' );
			}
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
		<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="' . esc_attr__( 'Pay with Apple Pay', 'woocommerce-redsys' ) . '" /> <a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . __( 'Cancel order &amp; restore cart', 'woocommerce-redsys' ) . '</a>
	</form>';
	}

	/**
	 * Secure (InSite-like) flow for Apple Pay.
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
				'log_source' => 'applepayredsys',
			)
		);

		// Subscriptions require a user account to store the recurring Redsys token.
		if ( $order instanceof WC_Order && WCRed()->order_contains_subscription( $order->get_id() ) ) {
			$this->maybe_ensure_subscription_customer( $order );
		}

		$test_mode = ( 'yes' === $this->testmode ) || $this->check_user_test_mode( $order->get_customer_id() );

		WCRed()->set_redsys_transient( $payment_args['apple_referencia_redsys'], $order->get_id(), 3600 );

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
			WCRed()->log( 'applepayredsys', 'Starting secure Apple Pay flow (iniciaPeticion).' );
			WCRed()->log( 'applepayredsys', 'Init params: ' . print_r( $merchant_params_init, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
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
			WCRed()->log( 'applepayredsys', 'Calling trataPeticion REST for secure Apple Pay.' );
			WCRed()->log( 'applepayredsys', 'Auth params: ' . print_r( $merchant_params_auth, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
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
	 * @param WC_Order $order               Order object.
	 * @param string   $transaction_id      Redsys order/transaction id.
	 * @param string   $terminal            Terminal used.
	 * @param string   $authorisation_code  Redsys authorisation code.
	 * @param string   $currency_code       Currency code.
	 * @param string   $secretsha256        Secret used for signing.
	 * @param array    $redsys_params       Redsys response parameters.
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

		// Ensure the order is flagged as Apple Pay before marking it paid.
		if ( $this->id !== $order->get_payment_method() ) {
			$order->set_payment_method( $this );
		}
		if ( is_callable( array( $order, 'set_payment_method_title' ) ) && is_callable( array( $this, 'get_title' ) ) ) {
			$order->set_payment_method_title( (string) $this->get_title() );
		}

		// Ensure we have a customer account for subscription orders (needed to store tokens).
		$this->maybe_ensure_subscription_customer( $order );

		// Persist the Redsys subscription token (R) when returned by the wallet payment.
		if ( is_array( $redsys_params ) && ! empty( $redsys_params ) ) {
			$this->maybe_save_subscription_token_from_params( $order, $redsys_params );
		}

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
			WCRed()->log( 'applepayredsys', 'finalize_wallet_payment data: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( ! empty( $data ) ) {
			WCRed()->update_order_meta( $order->get_id(), $data );
		}

		// Add success note to related subscriptions.
		if ( WCRed()->order_contains_subscription( $order->get_id() ) ) {
			$subscription_message = __( 'Apple Pay initial subscription payment completed successfully. Token saved for future renewals.', 'woocommerce-redsys' );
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
	 * Ensure subscription orders are associated with a user account.
	 *
	 * Subscriptions require a customer account so the Redsys recurring token can be stored
	 * and used for renewals.
	 *
	 * @param WC_Order $order Order object.
	 * @return int User ID (0 on failure).
	 */
	protected function maybe_ensure_subscription_customer( $order ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return 0;
		}

		if ( ! WCRed()->order_contains_subscription( $order->get_id() ) ) {
			return (int) $order->get_customer_id();
		}

                $current_customer_id = (int) $order->get_customer_id();
                if ( $current_customer_id > 0 ) {
                        return $current_customer_id;
                }

                if ( ! $this->is_account_creation_allowed() ) {
                        return 0;
                }

                $billing_email = (string) $order->get_billing_email();
                if ( '' === $billing_email ) {
                        $billing_email = (string) $order->get_meta( '_billing_email', true );
                }
		$billing_email = sanitize_email( $billing_email );
		if ( '' === $billing_email ) {
			return 0;
		}

		$existing_user_id = (int) email_exists( $billing_email );
		if ( $existing_user_id > 0 ) {
			$order->set_customer_id( $existing_user_id );
			$order->update_meta_data( '_customer_user', $existing_user_id );
			$order->save();
			return $existing_user_id;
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

		// Persist basic address data for the new user.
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
        protected function is_account_creation_allowed() {
                $registration_enabled = 'yes' === get_option( 'woocommerce_enable_signup_and_login_from_checkout', 'no' );

                if ( function_exists( 'wc_registration_enabled' ) ) {
                        $registration_enabled = $registration_enabled && wc_registration_enabled();
                }

                if ( function_exists( 'wc' ) && wc()->checkout() && is_callable( array( wc()->checkout(), 'is_registration_enabled' ) ) ) {
                        $registration_enabled = $registration_enabled && wc()->checkout()->is_registration_enabled();
                }

                return (bool) apply_filters( 'wc_gateway_apple_pay_redsys_allow_account_creation', $registration_enabled );
        }

        /**
         * Save Redsys recurring token (R) returned by Apple Pay / Redsys.
         *
         * @param WC_Order $order Order.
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
	 * Handle payment errors consistently.
	 *
	 * @param WC_Order $order Order instance.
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
			$subscription_message = __( 'Apple Pay payment error: ', 'woocommerce-redsys' ) . $message;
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
	 *
	 * @return array
	 * @throws Exception Exception.
	 */
	public function process_payment( $order_id ) {

		$order            = WCRed()->get_order( $order_id );
		$currency_codes   = WCRed()->get_currencies();
		$transaction_id2  = WCRed()->prepare_order_number( $order_id );
		$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		$transaction_type = WCRed()->order_needs_preauth( $order_id ) ? '1' : '0';
		$user_id          = $order->get_customer_id();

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
		if ( isset( $_POST['apple-referencia-redsys'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$apple_referencia_redsys = sanitize_text_field( wp_unslash( $_POST['apple-referencia-redsys'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} else {
			$apple_referencia_redsys = '';
		}
		if ( isset( $_POST['apple-token-redsys'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$ds_xpay_data = sanitize_text_field( wp_unslash( $_POST['apple-token-redsys'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} else {
			$ds_xpay_data = '';
		}
		$g_merchant_id                = $this->g_merchant_id;
		$ds_xpay_type                 = $this->xpay_type;
		$ds_xpay_origen               = $this->xpay_origen;
		$dsmerchantterminal           = $this->terminal;
		$ds_xpay_data_meta            = WCRed()->get_order_meta( $order_id, '_apple_token_redsys', true );
		$apple_referencia_redsys_meta = WCRed()->get_order_meta( $order_id, '_apple_referencia_redsys', true );

		if ( $ds_xpay_data_meta ) {
			$ds_xpay_data = $ds_xpay_data_meta;
		}
		if ( $apple_referencia_redsys_meta ) {
			$apple_referencia_redsys = $apple_referencia_redsys_meta;
		}

		$data = array();
		if ( ! empty( $ds_xpay_data ) ) {
			$data['_apple_token_redsys'] = $ds_xpay_data;
		}
		if ( ! empty( $apple_referencia_redsys ) ) {
			$data['_apple_referencia_redsys'] = $apple_referencia_redsys;
		}

		if ( ! empty( $data ) ) {
			WCRed()->update_order_meta( $order_id, $data );
		}
		WCRed()->set_redsys_transient( $apple_referencia_redsys, $order_id, 3600 );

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
			'ds_xpay_data'            => $ds_xpay_data,
			'notify_url'              => ( 'yes' === $this->not_use_https ) ? $this->notify_url_not_https : $this->notify_url,
			'apple_referencia_redsys' => $apple_referencia_redsys,
		);

		if ( $this->is_secure_terminal() ) {
			return array(
				'result'   => 'success',
				'redirect' => $order->get_checkout_payment_url( true ),
			);
		}

		// Apply filter and save credentials to order meta (non-secure terminal flow).
		$apple_data_send = array(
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
		$apple_data_send    = WCRed()->apply_gateway_filter_and_save_meta( 'apple_modify_data_to_send', $apple_data_send, $order_id, 'applepayredsys', 'yes' === $this->debug );
		$customer           = $apple_data_send['customer'];
		$dsmerchantterminal = $apple_data_send['DSMerchantTerminal'];
		$currency           = $apple_data_send['currency'];
		$secretsha256       = $apple_data_send['secretsha256'];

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
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '$apple_referencia_redsys: ' . $apple_referencia_redsys );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_AMOUNT: ' . $order_total_sign );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_CURRENCY: ' . $currency );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTCODE: ' . $customer );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_ORDER: ' . $transaction_id2 );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TERMINAL: ' . $dsmerchantterminal );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $transaction_type );
			WCRed()->log( 'applepayredsys', 'DS_XPAYDATA: ' . $ds_xpay_data );
			WCRed()->log( 'applepayredsys', 'DS_XPAYTYPE: ' . $ds_xpay_type );
			WCRed()->log( 'applepayredsys', 'DS_XPAYORIGEN: ' . $ds_xpay_origen );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_DIRECTPAYMENT: true' );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_EMV3DS: ' . ( ! empty( $acctinfo ) ? $acctinfo : wp_json_encode( $datos_usuario ) ) );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_TITULAR: ' . WCRed()->clean_data( $name ) . ' ' . WCRed()->clean_data( $lastname ) );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $product_description ) );
			WCRed()->log( 'applepayredsys', 'DS_MERCHANT_MERCHANTNAME: ' . $merchant_name );
			WCRed()->log( 'applepayredsys', ' ' );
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
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', 'Response from Redsys: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'applepayredsys', ' ' );
		}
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
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', 'payment_complete 1' );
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
			WCRed()->log( 'applepayredsys', 'HTTP Notification received 1: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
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
				WCRed()->log( 'applepayredsys', ' ' );
				WCRed()->log( 'applepayredsys', 'Signature from Redsys: ' . $remote_sign );
				WCRed()->log( 'applepayredsys', 'Name transient remote: redsys_signature_' . sanitize_title( $order_id ) );
				WCRed()->log( 'applepayredsys', 'Secret SHA256 transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
				WCRed()->log( 'applepayredsys', ' ' );
			}

			if ( 'yes' === $this->debug ) {
				$order_id = $mi_obj->get_parameter( 'Ds_Order' );
				WCRed()->log( 'applepayredsys', 'Order ID: ' . $order_id );
			}
			$order           = WCRed()->get_order( $order2 );
			$user_id         = $order->get_customer_id();
			$usesecretsha256 = $this->get_redsys_sha256( $user_id );
			if ( empty( $secretsha256 ) && ! $secretsha256_meta ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', 'Using $usesecretsha256 Settings' );
					WCRed()->log( 'applepayredsys', 'Secret SHA256 Settings: ' . WCRed()->mask_secret( $usesecretsha256 ) );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				$usesecretsha256 = $usesecretsha256;
			} elseif ( $secretsha256_meta ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', 'Using $secretsha256_meta Meta' );
					WCRed()->log( 'applepayredsys', 'Secret SHA256 Meta: ' . WCRed()->mask_secret( $secretsha256_meta ) );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				$usesecretsha256 = $secretsha256_meta;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', ' ' );
					WCRed()->log( 'applepayredsys', 'Using $secretsha256 Transcient' );
					WCRed()->log( 'applepayredsys', 'Secret SHA256 Transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
					WCRed()->log( 'applepayredsys', ' ' );
				}
				$usesecretsha256 = $secretsha256;
			}
			$localsecret = $mi_obj->create_merchant_signature_notif( $usesecretsha256, $data );
			if ( $mi_obj->verify_signature_notif( $data, $remote_sign, $usesecretsha256 ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', 'Received valid notification from Servired/RedSys' );
					WCRed()->log( 'applepayredsys', $data );
				}
				return true;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', 'Received INVALID notification from Servired/RedSys' );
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
				WCRed()->log( 'applepayredsys', 'HTTP Notification received 2: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			// SECURITY (signature bypass fix): without a configured SHA-256 secret the
			// notification HMAC cannot be verified. The previous code trusted the public
			// Ds_MerchantCode (FUC) alone, letting an anonymous request forge a paid
			// notification. Fail closed instead.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', 'check_ipn_request_is_valid: rejected, no SHA-256 secret configured (merchant-code-only trust removed).' );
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
			wp_die( esc_html( 'There is nothing to see here, do not access this page directly (Apple Pay)' ), '', array( 'response' => 400 ) );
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
			wp_die( 'There is nothing to see here, do not access this page directly (Apple Pay checkout)' );
		}
	}
	/**
	 * Successful Payment.
	 *
	 * @param array $params Post data after notify.
	 */
	public function successful_request( $params = null ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '/****************************/' );
			WCRed()->log( 'applepayredsys', '      successful_request      ' );
			WCRed()->log( 'applepayredsys', '/****************************/' );
			WCRed()->log( 'applepayredsys', ' ' );
		}

		if ( is_null( $params ) ) {
			$params = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$version     = sanitize_text_field( wp_unslash( $params['Ds_SignatureVersion'] ?? '' ) );
		$data        = sanitize_text_field( wp_unslash( $params['Ds_MerchantParameters'] ?? '' ) );
		$remote_sign = sanitize_text_field( wp_unslash( $params['Ds_Signature'] ?? '' ) );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'applepayredsys', ' ' );
			WCRed()->log( 'applepayredsys', '$version: ' . $version );
			WCRed()->log( 'applepayredsys', '$data: ' . $data );
			WCRed()->log( 'applepayredsys', '$remote_sign: ' . $remote_sign );
			WCRed()->log( 'applepayredsys', ' ' );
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
				WCRed()->log( 'applepayredsys', 'Signature verification failed in successful_request. Local: ' . $localsecret . ' Remote: ' . $remote_sign );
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
		$order1            = $ordermi;
		$order2            = WCRed()->clean_order_number( $order1 );
		$order             = WCRed()->get_order( (int) $order2 );

		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			WCRed()->log( 'applepayredsys', 'successful_request: order not found. Ds_Order=' . ( isset( $ordermi ) ? $ordermi : '(empty)' ) . ', resolved_id=' . ( isset( $order2 ) ? $order2 : '(empty)' ) . ', remote_ip=' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '(unknown)' ) );
			header( 'HTTP/1.1 200 OK' );
			return;
		}

		$secret_used       = $usesecretsha256;
		if ( ! empty( $secretsha256 ) ) {
			$secret_used = $secretsha256;
		}
		$secretsha256_meta = WCRed()->get_order_meta( $order2, '_redsys_secretsha256', true );
		if ( ! empty( $secretsha256_meta ) ) {
			$secret_used = $secretsha256_meta;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'applepayredsys', 'SHA256 Settings: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'applepayredsys', 'SHA256 Transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'applepayredsys', 'decode_merchant_parameters: ' . $decodedata );
			WCRed()->log( 'applepayredsys', 'create_merchant_signature_notif: ' . $localsecret );
			WCRed()->log( 'applepayredsys', 'Ds_Amount: ' . $total );
			WCRed()->log( 'applepayredsys', 'Ds_Order: ' . $ordermi );
			WCRed()->log( 'applepayredsys', 'Ds_MerchantCode: ' . $dscode );
			WCRed()->log( 'applepayredsys', 'Ds_Currency: ' . $currency_code );
			WCRed()->log( 'applepayredsys', 'Ds_Response: ' . $response );
			WCRed()->log( 'applepayredsys', 'Ds_AuthorisationCode: ' . $id_trans );
			WCRed()->log( 'applepayredsys', 'Ds_Date: ' . $dsdate );
			WCRed()->log( 'applepayredsys', 'Ds_Hour: ' . $dshour );
			WCRed()->log( 'applepayredsys', 'Ds_Terminal: ' . $dstermnal );
			WCRed()->log( 'applepayredsys', 'Ds_MerchantData: ' . $dsmerchandata );
			WCRed()->log( 'applepayredsys', 'Ds_SecurePayment: ' . $dssucurepayment );
			WCRed()->log( 'applepayredsys', 'Ds_Card_Country: ' . $dscardcountry );
			WCRed()->log( 'applepayredsys', 'Ds_ConsumerLanguage: ' . $dsconsumercountry );
			WCRed()->log( 'applepayredsys', 'Ds_Card_Type: ' . $dscargtype );
			WCRed()->log( 'applepayredsys', 'Ds_TransactionType: ' . $dstransactiontype );
			WCRed()->log( 'applepayredsys', 'Ds_Merchant_Identifiers_Amount: ' . $response );
			WCRed()->log( 'applepayredsys', 'Ds_Card_Brand: ' . $dscardbrand );
			WCRed()->log( 'applepayredsys', 'Ds_MerchantData: ' . $dsmechandata );
			WCRed()->log( 'applepayredsys', 'Ds_ErrorCode: ' . $dserrorcode );
			WCRed()->log( 'applepayredsys', 'Ds_PayMethod: ' . $dpaymethod );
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

			// Ensure the order is flagged as Apple Pay before marking it paid.
			if ( is_callable( array( $order, 'set_payment_method' ) ) ) {
				$order->set_payment_method( $this->id );
				if ( is_callable( array( $order, 'set_payment_method_title' ) ) ) {
					$gateway_title = is_callable( array( $this, 'get_title' ) ) ? (string) $this->get_title() : __( 'Apple Pay', 'woocommerce-redsys' );
					$order->set_payment_method_title( $gateway_title );
				}
				if ( is_callable( array( $order, 'save' ) ) ) {
					$order->save();
				}
			}

			// Ensure transactional emails are initialized (payment callbacks).
			if ( function_exists( 'WC' ) && is_callable( array( WC(), 'mailer' ) ) ) {
				WC()->mailer();
			}

			// Subscriptions require a user account to store the recurring Redsys token.
			$this->maybe_ensure_subscription_customer( $order );

			// Save subscription token (R) when Redsys returns it in the notification.
			$this->maybe_save_subscription_token_from_params(
				$order,
				array(
					'Ds_Merchant_Identifier' => $dsmerchantidenti,
					'Ds_ExpiryDate'          => $mi_obj->get_parameter( 'Ds_ExpiryDate' ),
					'Ds_Card_Brand'          => $dscardbrand,
					'Ds_Card_Number'         => $mi_obj->get_parameter( 'Ds_Card_Number' ),
					'Ds_CardNumber'          => $mi_obj->get_parameter( 'Ds_CardNumber' ),
					'Ds_Merchant_Cof_Txnid'  => $mi_obj->get_parameter( 'Ds_Merchant_Cof_Txnid' ),
				)
			);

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
					WCRed()->log( 'applepayredsys', 'Response 900 (refund)' );
				}
				WCRed()->set_redsys_transient( $order->get_id() . '_redsys_refund', 'yes' );

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', 'WCRed()->update_order_meta to "refund yes"' );
				}
				$status = $order->get_status();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', 'New Status in request: ' . $status );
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
			WCRed()->log( 'applepayredsys', __( '$order_id#: ', 'woocommerce-redsys' ) . $transaction_id );
		}
		if ( ! $amount ) {
			$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		} else {
			$order_total_sign = number_format( $amount, 2, '', '' );
		}

		if ( ! empty( $transaction_id ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', __( 'check_redsys_refund Asking for order #: ', 'woocommerce-redsys' ) . $order_id );
			}

			$refund_asked = WCRed()->ask_for_refund( $order_id, $transaction_id, $order_total_sign, $this->id );

			if ( is_wp_error( $refund_asked ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'applepayredsys', __( 'Refund Failed: ', 'woocommerce-redsys' ) . $refund_asked->get_error_message() );
				}
				return new WP_Error( 'error', $refund_asked->get_error_message() );
			}
			if ( $refund_asked ) {
				WCRed()->delete_redsys_transient( $order->get_id() . '_redsys_refund' );
				return true;
			}
		} else {
			if ( 'yes' === $this->debug && $result ) {
				WCRed()->log( 'applepayredsys', __( 'Refund Failed: No transaction ID', 'woocommerce-redsys' ) );
			}
			return new WP_Error( 'error', __( 'Refund Failed: No transaction ID', 'woocommerce-redsys' ) );
		}
	}
	/**
	 * Payment_fields function.
	 */
	public function payment_fields() {

		if ( is_checkout() && WCRed()->is_gateway_enabled( 'applepayredsys' ) ) {

			echo '<style>
					.payment_method_applepayredsys img {
						height: 25px;
					}
					apple-pay-button {
						--apple-pay-button-width: 300px;
						--apple-pay-button-height: 50px;
						--apple-pay-button-border-radius: 5px;
						--apple-pay-button-padding: 5px 0px;
						margin: 50px auto 0 auto;
						display: block;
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
			$button_type = $this->cart_contains_subscription() ? 'subscribe' : 'buy';
			$locale      = str_replace( '_', '-', get_locale() );
			echo '<div id="apple"><apple-pay-button buttonstyle="black" type="' . esc_attr( $button_type ) . '" locale="' . esc_attr( $locale ) . '"  onclick="onApplePayClicked()"></apple-pay-button> </div>';
			echo '<input type="hidden" id="apple-token-redsys" name="apple-token-redsys" value="" />';
			echo '<input type="hidden" id="apple-referencia-redsys" name="apple-referencia-redsys" value="" />';
			?>
			<script>
			jQuery(document).ready(function($) {
				if (window.ApplePaySession) {
					var promise = ApplePaySession.canMakePaymentsWithActiveCard(VarmerchantId);
					promise.then(function(canMakePayments) {
						$('li.payment_method_applepayredsys').css('display', 'list-item');
					}, function(rejection) {
						$('li.payment_method_applepayredsys').css('display', 'none');
					});
				} else {
					$('li.payment_method_applepayredsys').css('display', 'none');
				}
			});
			</script>
			<?php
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
	 * Check if a product is a subscription.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	protected function is_subscription_product( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return false;
		}

		// WooCommerce Subscriptions.
		if ( class_exists( 'WC_Subscriptions_Product' ) && WC_Subscriptions_Product::is_subscription( $product ) ) {
			return true;
		}

		// YITH Subscriptions.
		if ( function_exists( 'YITH_WC_Subscription' ) && 'yes' === $product->get_meta( '_ywsbs_subscription' ) ) {
			return true;
		}

		// SUMO Subscriptions.
		if ( function_exists( 'sumo_is_subscription_product' ) && sumo_is_subscription_product( $product_id ) ) {
			return true;
		}

		// Subscriptions for WooCommerce (WP Swings).
		if ( function_exists( 'wps_sfw_check_product_is_subscription' ) && wps_sfw_check_product_is_subscription( $product_id ) ) {
			return true;
		}

		// Advanced Subscriptions for WooCommerce.
		if ( function_exists( 'aswc_check_product_is_subscription' ) && aswc_check_product_is_subscription( $product ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Load Apple Pay JS
	 *
	 * @param int $price Price.
	 */
	public function load_apple_pay_js( $price = false ) {
		$time = time();
		if ( ! is_admin() && WCRed()->is_gateway_enabled( 'applepayredsys' ) ) {
			$store_country        = wc_get_base_location()['country'];
			$using_checkout_block = WCRed()->checkout_use_block(); // Verifica si se usa el bloque de checkout.
			$using_cart_block     = WCRed()->cart_use_block(); // Verifica si se usa el bloque de carrito.

			// Only enqueue on Checkout, and on Cart when the Cart block is used.
			if ( ! is_checkout() && ( ! is_cart() || ! $using_cart_block ) ) {
				return;
			}

			// Desregistrar el script existente si es necesario.
			wp_deregister_script( 'applepay-redsys' );

			// Select the correct script depending on the current page context.
			$is_block_context_on_page = ( is_cart() && $using_cart_block ) || ( is_checkout() && $using_checkout_block );
			$applepay_script_filename = $is_block_context_on_page ? 'applepay-redsys-block.min.js' : 'applepay-redsys.min.js';

			// Registrar los scripts necesarios.
			wp_register_script( 'redsys-external-applepay-js', 'https://applepay.cdn-apple.com/jsapi/1.latest/apple-pay-sdk.js', array(), $time, false );
			wp_register_script( 'applepay-redsys', esc_url( REDSYS_PLUGIN_URL_P ) . 'assets/js/' . $applepay_script_filename, array( 'jquery', 'redsys-external-applepay-js' ), $time, false );

			// Crear un nonce para la seguridad en las solicitudes AJAX.
			$nonce           = wp_create_nonce( 'applepay_redsys_nonce' );
			$is_virtual_cart = WCRed()->all_virtual_products() ? 'true' : 'false';

			// Obtener el total del carrito.
			$total           = WC()->cart->get_total( 'edit' ); // Retorna el total sin formatear.
			$formatted_total = number_format( floatval( $total ), 2, '.', '' );

			// Detect if cart contains subscription.
			$is_subscription = $this->cart_contains_subscription();
			$button_type     = $is_subscription ? 'subscribe' : 'buy';
			$locale          = str_replace( '_', '-', get_locale() );

			// Datos a pasar al script JavaScript.
			$script_data_array = array(
				'merchantId'      => $this->g_merchant_id,
				'merchantName'    => WCRed()->clean_data( $this->commercename ),
				'url_site'        => get_site_url(),
				'countryCode'     => $store_country,
				'currencyCode'    => get_woocommerce_currency(),
				'ajax_url'        => admin_url( 'admin-ajax.php' ),
				'nonce'           => $nonce,
				'cart_total'      => $formatted_total, // Incluye el monto del carrito.
				'virtual_product' => $is_virtual_cart,
				'isSubscription'  => $is_subscription ? 'yes' : 'no',
				'buttonType'      => $button_type,
				'locale'          => $locale,
			);

			// Logs para depuración.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', '$script_data_array: ' . print_r( $script_data_array, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			// Localizar el script con los datos necesarios.
			wp_localize_script( 'applepay-redsys', 'apple_redsys', $script_data_array );

			// Encolar los scripts.
			wp_enqueue_script( 'redsys-external-applepay-js' );
			wp_enqueue_script( 'applepay-redsys' );
		}

		$is_editing_checkout_page = is_admin() && WCRed()->checkout_use_block() && isset( $_GET['post'] ) && absint( $_GET['post'] ) === wc_get_page_id( 'checkout' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Carga el script solo si estamos en la página de checkout o editándola, y si Apple Pay está habilitado.
		if ( $is_editing_checkout_page ) {
			if ( WCRed()->is_gateway_enabled( 'applepayredsys' ) ) {
				wp_register_script( 'redsys-external-applepay-js', 'https://applepay.cdn-apple.com/jsapi/1.latest/apple-pay-sdk.js', array(), $time, false );
				// Encola el script de Apple Pay.
				wp_enqueue_script(
					'applepayredsys',
					esc_url( REDSYS_PLUGIN_URL_P ) . 'assets/js/applepay-redsys-block.min.js',
					array( 'jquery', 'redsys-external-applepay-js' ),
					'1.0.0',
					true
				);

				// Si estamos editando la página de checkout, proporcionamos datos simulados.
				if ( $is_editing_checkout_page ) {
					$fake_data = array(
						'total'    => '0.00',
						'currency' => get_woocommerce_currency(),
						'country'  => 'ES',
						'email'    => 'demo@example.com',
						'name'     => 'Demo User',
						'products' => array(
							array(
								'label'  => 'Producto de prueba',
								'amount' => '0.00',
							),
						),
					);

					// Localiza los datos simulados para el script.
					wp_localize_script( 'applepayredsys', 'apple_redsys', $fake_data );
				}
			}
		}
	}

	/**
	 * Save fields to checkout (Gpay).
	 *
	 * @param int $order_id Order ID.
	 */
	public function save_field_update_order_meta( $order_id ) {

		if ( isset( $_POST['woocommerce-process-checkout-nonce'] ) &&
			wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-process-checkout-nonce'] ) ), 'woocommerce-process_checkout' ) &&
			isset( $_POST['payment_method'] ) &&
			'applepayredsys' === sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) ) {

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'applepayredsys', 'HTTP $_POST checkout received: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			$data = array(); // Inicializa el array antes de llenarlo con los valores.

			if ( ! empty( $_POST['apple-token-redsys'] ) ) {
				$apple_token                 = sanitize_text_field( wp_unslash( $_POST['apple-token-redsys'] ) );
				$data['_apple_token_redsys'] = sanitize_text_field( $apple_token );
			}
			if ( ! empty( $_POST['apple-referencia-redsys'] ) ) {
				$referencia_apple                 = sanitize_text_field( wp_unslash( $_POST['apple-referencia-redsys'] ) );
				$data['_apple_referencia_redsys'] = sanitize_text_field( $referencia_apple );
			}

			// Asegurarse de que $data no esté vacío antes de llamar a update_order_meta.
			if ( ! empty( $data ) ) {
				WCRed()->update_order_meta( $order_id, $data );
			}
		}
	}
	/**
	 * Handle_ajax_request_applepay function.
	 */
	public static function handle_ajax_request_applepay() {

		// Verify nonce for security.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'applepay_redsys_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Nonce verification failed.' ) );
			wp_die();
		}

		// Sanitiza la URL de validación.
		$validation_url = isset( $_POST['validationURL'] ) ? esc_url_raw( wp_unslash( $_POST['validationURL'] ) ) : '';
		if ( empty( $validation_url ) ) {
			wp_send_json_error( array( 'error' => 'Validation URL is missing or invalid' ) );
			wp_die();
		}

		// Ensure the WooCommerce session reflects Apple Pay as the chosen method (Blocks/Express flows).
		if ( function_exists( 'WC' ) && isset( WC()->session ) && method_exists( WC()->session, 'set' ) ) {
			WC()->session->set( 'chosen_payment_method', 'applepayredsys' );
		}

		WCRed()->log( 'applepayredsys', 'validationURL: ' . $validation_url );

		// SSRF prevention: Only allow Apple Pay valid hosts over HTTPS.
		$parsed_url = wp_parse_url( $validation_url );
		$allowed    = array(
			'cn-apple-pay-gateway.apple.com',
			'apple-pay-gateway.apple.com',
			'apple-pay-gateway-nc-ppe.apple.com',
		);
		if (
			! isset( $parsed_url['host'] ) ||
			empty( $parsed_url['scheme'] ) ||
			'https' !== $parsed_url['scheme'] ||
			! in_array( $parsed_url['host'], $allowed, true ) ||
			false === wp_http_validate_url( $validation_url )
		) {
			wp_send_json_error( array( 'error' => 'Invalid validation URL host.' ) );
			wp_die();
		}

		$apple  = new WC_Gateway_Apple_Pay_Checkout();
		$domain = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		WCRed()->log( 'applepayredsys', 'domain: ' . $domain );

		$data = array(
			'merchantIdentifier' => $apple->g_merchant_id,
			'displayName'        => $apple->commercename,
			'initiative'         => 'web',
			'initiativeContext'  => $domain,
		);

		$custom_curl_options = function ( $handle, $r, $url ) {
			$apple = new WC_Gateway_Apple_Pay_Checkout();
			$pem   = $apple->merchant_id_pem;
			$key   = $apple->merchant_id_key;
			WCRed()->log( 'applepayredsys', 'pem: ' . $pem );
			WCRed()->log( 'applepayredsys', 'key: ' . $key );

			// Utiliza los parámetros $r y $url de alguna manera para evitar la advertencia.
			if ( is_array( $r ) && ! empty( $url ) ) {
				// Puedes registrar $r y $url en el log para usarlos.
				WCRed()->log( 'applepayredsys', 'Request data: ' . print_r( $r, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'applepayredsys', 'Request URL: ' . $url );

				curl_setopt( $handle, CURLOPT_SSLCERT, $pem ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
				curl_setopt( $handle, CURLOPT_SSLKEY, $key );  // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
			}

			return $handle;
		};

		add_filter( 'http_api_curl', $custom_curl_options, 10, 3 );
		// SSRF prevention: Only allow Apple Pay valid hosts over HTTPS.
		$parsed_url = wp_parse_url( $validation_url );
		$allowed    = array(
			'cn-apple-pay-gateway.apple.com',
			'apple-pay-gateway.apple.com',
			'apple-pay-gateway-nc-ppe.apple.com',
		);
		if (
			! isset( $parsed_url['host'] ) ||
			empty( $parsed_url['scheme'] ) ||
			'https' !== $parsed_url['scheme'] ||
			! in_array( $parsed_url['host'], $allowed, true ) ||
			false === wp_http_validate_url( $validation_url )
		) {
			wp_send_json_error( array( 'error' => 'Invalid validation URL host.' ) );
			wp_die();
		}

		$response = wp_remote_post(
			// nosemgrep scanner.php.wp.security.ssrf.
			$validation_url, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			array(
				'method'  => 'POST',
				'headers' => array(
					'Content-Type' => 'application/json',
					'Expect'       => '',
				),
				'body'    => wp_json_encode( $data ),
			)
		);

		remove_filter( 'http_api_curl', $custom_curl_options, 10, 3 );

		WCRed()->log( 'applepayredsys', 'Response Code: ' . wp_remote_retrieve_response_code( $response ) );
		WCRed()->log( 'applepayredsys', 'Response Message: ' . wp_remote_retrieve_response_message( $response ) );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'error' => $response->get_error_message() ) );
		} else {
			wp_send_json_success( json_decode( $response['body'], true ) );
		}

		wp_die();
	}
	/**
	 * Handle_ajax_request_applepay function.
	 */
	public static function handle_update_checkout_address() {

		$apple = new WC_Gateway_Apple_Pay_Checkout();

		// Log the start of the function.
		WCRed()->log( 'applepayredsys', 'función handle_update_checkout_address() - INICIO' );

		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'applepay_redsys_nonce' ) ) {
			WCRed()->log( 'applepayredsys', 'Nonce verification failed' );
			wp_send_json_error( array( 'message' => 'Nonce verification failed.' ) );
		}

		WCRed()->log( 'applepayredsys', 'Datos de $_POST: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		// In Cart Blocks context, JS may not know the draft order id yet (order_id=0). If a Store API draft order
		// exists in session, update it as well so totals/shipping stay in sync for Apple Pay authorization.
		$order_id_request = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		$order_id         = 0;
		$order            = false;

		if ( $order_id_request > 0 ) {
			$order_id = $order_id_request;
			$order    = wc_get_order( $order_id );
		} elseif ( function_exists( 'WC' ) && WC()->session ) {
			$store_api_draft_order_id = absint( WC()->session->get( 'store_api_draft_order', 0 ) );
			if ( $store_api_draft_order_id > 0 ) {
				$maybe_order = wc_get_order( $store_api_draft_order_id );
				if (
					$maybe_order instanceof WC_Order &&
					! $maybe_order->is_paid() &&
					( $maybe_order->has_status( 'checkout-draft' ) || $maybe_order->needs_payment() )
				) {
					$order_id = $store_api_draft_order_id;
					$order    = $maybe_order;
					WCRed()->log( 'applepayredsys', 'Order ID resolved from Store API draft order session: ' . $order_id );
				}
			}

			if ( ! $order ) {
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
						$order    = $maybe_order;
						WCRed()->log( 'applepayredsys', 'Order ID resolved from session: ' . $order_id );
					}
				}
			}
		}

		WCRed()->log( 'applepayredsys', 'Order ID: ' . $order_id );

		WCRed()->log( 'applepayredsys', 'Nonce Verificado' );

		$shipping_address = array();
		$billing_address  = array();

		// Process each field and log each update.
		if ( isset( $_POST['first_name'] ) ) {
			$first_name = sanitize_text_field( wp_unslash( $_POST['first_name'] ) );
			WCRed()->log( 'applepayredsys', 'First Name: ' . $first_name );
			if ( '' !== $first_name ) {
				WC()->customer->set_billing_first_name( $first_name );
				WC()->customer->set_shipping_first_name( $first_name );
				$shipping_address['first_name'] = $first_name;
				$billing_address['first_name']  = $first_name;
			}
		}

		if ( isset( $_POST['last_name'] ) ) {
			$last_name = sanitize_text_field( wp_unslash( $_POST['last_name'] ) );
			WCRed()->log( 'applepayredsys', 'Last Name: ' . $last_name );
			if ( '' !== $last_name ) {
				WC()->customer->set_billing_last_name( $last_name );
				WC()->customer->set_shipping_last_name( $last_name );
				$shipping_address['last_name'] = $last_name;
				$billing_address['last_name']  = $last_name;
			}
		}

		if ( isset( $_POST['email'] ) ) {
			$email = sanitize_email( wp_unslash( $_POST['email'] ) );
			WCRed()->log( 'applepayredsys', 'Email: ' . $email );
			if ( '' !== $email ) {
				WC()->customer->set_billing_email( $email );
				$shipping_address['email'] = $email;
				$billing_address['email']  = $email;
			}
		}

		if ( isset( $_POST['phone'] ) ) {
			$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ) );
			WCRed()->log( 'applepayredsys', 'Phone: ' . $phone );
			if ( '' !== $phone ) {
				WC()->customer->set_billing_phone( $phone );
				$shipping_address['phone'] = $phone;
				$billing_address['phone']  = $phone;
			}
		}

		if ( isset( $_POST['address_1'] ) ) {
			$address_1 = sanitize_text_field( wp_unslash( $_POST['address_1'] ) );
			WCRed()->log( 'applepayredsys', 'Address 1: ' . $address_1 );
			if ( '' !== $address_1 ) {
				WC()->customer->set_billing_address_1( $address_1 );
				WC()->customer->set_shipping_address_1( $address_1 );
				$shipping_address['address_1'] = $address_1;
				$billing_address['address_1']  = $address_1;
			}
		}

		if ( isset( $_POST['address_2'] ) ) {
			$address_2 = sanitize_text_field( wp_unslash( $_POST['address_2'] ) );
			WCRed()->log( 'applepayredsys', 'Address 2: ' . $address_2 );
			if ( '' !== $address_2 ) {
				WC()->customer->set_billing_address_2( $address_2 );
				WC()->customer->set_shipping_address_2( $address_2 );
				$shipping_address['address_2'] = $address_2;
				$billing_address['address_2']  = $address_2;
			}
		}

		if ( isset( $_POST['city'] ) ) {
			$city = sanitize_text_field( wp_unslash( $_POST['city'] ) );
			WCRed()->log( 'applepayredsys', 'City: ' . $city );
			WC()->customer->set_billing_city( $city );
			WC()->customer->set_shipping_city( $city );
			$shipping_address['city'] = $city;
			$billing_address['city']  = $city;
		}

		if ( isset( $_POST['postcode'] ) ) {
			$postcode = sanitize_text_field( wp_unslash( $_POST['postcode'] ) );
			WCRed()->log( 'applepayredsys', 'Postcode: ' . $postcode );
			WC()->customer->set_billing_postcode( $postcode );
			WC()->customer->set_shipping_postcode( $postcode );
			$shipping_address['postcode'] = $postcode;
			$billing_address['postcode']  = $postcode;
		}

		if ( isset( $_POST['state'] ) ) {
			$state = sanitize_text_field( wp_unslash( $_POST['state'] ) );
			WCRed()->log( 'applepayredsys', 'State: ' . $state );
			WC()->customer->set_billing_state( $state );
			WC()->customer->set_shipping_state( $state );
			$shipping_address['state'] = $state;
			$billing_address['state']  = $state;
		}

		if ( isset( $_POST['country'] ) ) {
			$country = strtoupper( sanitize_text_field( wp_unslash( $_POST['country'] ) ) );
			WCRed()->log( 'applepayredsys', 'Country: ' . $country );
			WC()->customer->set_billing_country( $country );
			WC()->customer->set_shipping_country( $country );
			$shipping_address['country'] = $country;
			$billing_address['country']  = $country;
		}

		// Save customer data.
		WC()->customer->save();

		// Recalculate cart totals for Apple Pay sheet updates.
		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->calculate_shipping();
			WC()->cart->calculate_totals();
		}

		if ( $order instanceof WC_Order ) {
			$order->set_address( $billing_address, 'billing' );
			$order->set_address( $shipping_address, 'shipping' );
			$order->calculate_totals();
			$order->save();
		}

		// Log the final addresses.
		WCRed()->log( 'applepayredsys', 'Billing Address: ' . print_r( $billing_address, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		WCRed()->log( 'applepayredsys', 'Shipping Address: ' . print_r( $shipping_address, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$needs_shipping = WC()->cart->needs_shipping();
		$total_value    = $order instanceof WC_Order ? $order->get_total() : ( function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_total( 'edit' ) : 0 );
		$total          = wc_format_decimal( $total_value, 2 );
		WCRed()->log( 'applepayredsys', 'Total: ' . $total );

		wp_send_json_success(
			array(
				'success'        => true,
				'order_id'       => $order_id,
				'total'          => $total,
				'needs_shipping' => $needs_shipping,
			)
		);
	}

	/**
	 * Save all order data from Apple Pay.
	 *
	 * @since 25.1.0
	 */
	public static function save_all_order_data_applepay() {

		WCRed()->log( 'applepayredsys', 'Iniciando save_all_order_data_applepay()' );

		// Verificar nonce para seguridad.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'applepay_redsys_nonce' ) ) {
			WCRed()->log( 'applepayredsys', 'Fallo en la verificación del nonce' );
			wp_send_json_error( 'Nonce verification failed.' );
			wp_die();
		}

		// Ensure the WooCommerce session reflects Apple Pay as the chosen method (Blocks/Express flows).
		if ( function_exists( 'WC' ) && isset( WC()->session ) && method_exists( WC()->session, 'set' ) ) {
			WC()->session->set( 'chosen_payment_method', 'applepayredsys' );
		}

		// Log $_POST completo para revisar los datos.
		WCRed()->log( 'applepayredsys', 'Datos de $_POST: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Obtener y sanitizar 'order_id'.
		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;

		WCRed()->log( 'applepayredsys', 'Order ID recibido: ' . $order_id );

		if ( ! $order_id ) {
			if ( function_exists( 'wc_load_cart' ) ) {
				wc_load_cart();
			}

			// Cart (Blocks) context: reuse Store API draft order if present, otherwise fallback to our session/cart order.
			if ( function_exists( 'WC' ) && WC()->session ) {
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

			$session_key = 'redsys_applepay_express_order';
			if ( ! $order_id && function_exists( 'WC' ) && WC()->session ) {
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

			if ( ! $order_id ) {
				if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
					WCRed()->log( 'applepayredsys', 'ID de pedido no proporcionado y carrito vacío.' );
					wp_send_json_error( 'Empty cart.' );
					wp_die();
				}

				try {
					$checkout = WC()->checkout();
					if ( $checkout && is_callable( array( $checkout, 'create_order' ) ) ) {
						$maybe_order_id = $checkout->create_order( array() );
						if ( is_wp_error( $maybe_order_id ) ) {
							WCRed()->log( 'applepayredsys', 'Error creating order from cart: ' . $maybe_order_id->get_error_message() );
							wp_send_json_error( 'Could not create order.' );
							wp_die();
						}
						$order_id = absint( $maybe_order_id );
					}
				} catch ( Exception $e ) {
					WCRed()->log( 'applepayredsys', 'Exception creating order from cart: ' . $e->getMessage() );
					wp_send_json_error( 'Could not create order.' );
					wp_die();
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

			if ( ! $order_id ) {
				WCRed()->log( 'applepayredsys', 'ID de pedido no proporcionado.' );
				wp_send_json_error( 'ID de pedido no proporcionado.' );
				wp_die();
			}
		}

		// Obtener el objeto del pedido.
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			WCRed()->log( 'applepayredsys', 'Pedido no válido. ID de pedido: ' . $order_id );
			wp_send_json_error( 'Pedido no válido.' );
			wp_die();
		}

		WCRed()->log( 'applepayredsys', 'Pedido encontrado: ' . $order->get_id() );

		// Obtener y sanitizar datos de Apple Pay.
		// Permitir recibir tanto apple_referencia_redsys/apple_token_redsys como apple_referencia_redsys/apple_token_redsys o los datos nuevos.
		$apple_referencia_redsys = isset( $_POST['apple_referencia_redsys'] ) ? sanitize_text_field( wp_unslash( $_POST['apple_referencia_redsys'] ) ) : '';
		if ( empty( $apple_referencia_redsys ) && isset( $_POST['apple-referencia-redsys'] ) ) {
			$apple_referencia_redsys = sanitize_text_field( wp_unslash( $_POST['apple-referencia-redsys'] ) );
		}
		if ( empty( $apple_referencia_redsys ) && isset( $_POST['appleReferenciaRedsys'] ) ) {
			$apple_referencia_redsys = sanitize_text_field( wp_unslash( $_POST['appleReferenciaRedsys'] ) );
		}

		$apple_token_redsys_raw = isset( $_POST['apple_token_redsys'] ) ? wc_clean( wp_unslash( $_POST['apple_token_redsys'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( empty( $apple_token_redsys_raw ) && isset( $_POST['apple-token-redsys'] ) ) {
			$apple_token_redsys_raw = wc_clean( wp_unslash( $_POST['apple-token-redsys'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		if ( empty( $apple_token_redsys_raw ) && isset( $_POST['applePayToken'] ) ) {
			$apple_token_redsys_raw = wc_clean( wp_unslash( $_POST['applePayToken'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		if ( is_array( $apple_token_redsys_raw ) ) {
			$apple_token_redsys = wp_json_encode( wc_clean( $apple_token_redsys_raw ) );
		} else {
			$apple_token_redsys = sanitize_text_field( (string) $apple_token_redsys_raw );
		}
		WCRed()->log( 'applepayredsys', 'Apple Referencia Redsys: ' . $apple_referencia_redsys );
		WCRed()->log( 'applepayredsys', 'Apple Token Redsys: ' . $apple_token_redsys );

		// Guardar los metadatos de Apple Pay en la orden si existen.
		if ( ! empty( $apple_referencia_redsys ) ) {
			$order->update_meta_data( '_apple_referencia_redsys', $apple_referencia_redsys );
		}
		if ( ! empty( $apple_token_redsys ) ) {
			$order->update_meta_data( '_apple_token_redsys', $apple_token_redsys );
		}

		WCRed()->log( 'applepayredsys', 'Metadatos de Apple Pay guardados.' );

		// Procesar los datos de facturación y envío desde los arrays `shippingData` y `billingData`.
		$shipping_data = isset( $_POST['shippingData'] ) && is_array( $_POST['shippingData'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['shippingData'] ) ) : array();
		$billing_data  = isset( $_POST['billingData'] ) && is_array( $_POST['billingData'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['billingData'] ) ) : array();

		// Verificar que todos los datos de dirección están presentes y loguear todo.
		WCRed()->log( 'applepayredsys', 'Datos completos recibidos para dirección de envío y facturación.' );
		WCRed()->log( 'applepayredsys', 'Datos de envío: ' . print_r( $shipping_data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		WCRed()->log( 'applepayredsys', 'Datos de facturación: ' . print_r( $billing_data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Procesar dirección de envío.
		$shipping_address = array(
			'first_name' => isset( $shipping_data['first_name'] ) ? $shipping_data['first_name'] : '',
			'last_name'  => isset( $shipping_data['last_name'] ) ? $shipping_data['last_name'] : '',
			'email'      => isset( $shipping_data['email'] ) ? $shipping_data['email'] : '',
			'phone'      => isset( $shipping_data['phone'] ) ? $shipping_data['phone'] : '',
			'address_1'  => isset( $shipping_data['address_1'] ) ? $shipping_data['address_1'] : ( isset( $shipping_data['address_line_1'] ) ? $shipping_data['address_line_1'] : '' ),
			'address_2'  => isset( $shipping_data['address_2'] ) ? $shipping_data['address_2'] : ( isset( $shipping_data['address_line_2'] ) ? $shipping_data['address_line_2'] : '' ),
			'city'       => isset( $shipping_data['city'] ) ? $shipping_data['city'] : ( isset( $shipping_data['locality'] ) ? $shipping_data['locality'] : '' ),
			'state'      => isset( $shipping_data['state'] ) ? $shipping_data['state'] : ( isset( $shipping_data['administrative_area'] ) ? $shipping_data['administrative_area'] : '' ),
			'postcode'   => isset( $shipping_data['postcode'] ) ? $shipping_data['postcode'] : ( isset( $shipping_data['postal_code'] ) ? $shipping_data['postal_code'] : '' ),
			'country'    => isset( $shipping_data['country'] ) ? $shipping_data['country'] : ( isset( $shipping_data['country_code'] ) ? $shipping_data['country_code'] : '' ),
		);

		// Procesar dirección de facturación.
		$billing_address = array(
			'first_name' => isset( $billing_data['first_name'] ) ? $billing_data['first_name'] : '',
			'last_name'  => isset( $billing_data['last_name'] ) ? $billing_data['last_name'] : '',
			'email'      => isset( $billing_data['email'] ) ? $billing_data['email'] : '',
			'phone'      => isset( $billing_data['phone'] ) ? $billing_data['phone'] : '',
			'address_1'  => isset( $billing_data['address_1'] ) ? $billing_data['address_1'] : ( isset( $billing_data['address_line_1'] ) ? $billing_data['address_line_1'] : '' ),
			'address_2'  => isset( $billing_data['address_2'] ) ? $billing_data['address_2'] : ( isset( $billing_data['address_line_2'] ) ? $billing_data['address_line_2'] : '' ),
			'city'       => isset( $billing_data['city'] ) ? $billing_data['city'] : ( isset( $billing_data['locality'] ) ? $billing_data['locality'] : '' ),
			'state'      => isset( $billing_data['state'] ) ? $billing_data['state'] : ( isset( $billing_data['administrative_area'] ) ? $billing_data['administrative_area'] : '' ),
			'postcode'   => isset( $billing_data['postcode'] ) ? $billing_data['postcode'] : ( isset( $billing_data['postal_code'] ) ? $billing_data['postal_code'] : '' ),
			'country'    => isset( $billing_data['country'] ) ? $billing_data['country'] : ( isset( $billing_data['country_code'] ) ? $billing_data['country_code'] : '' ),
		);

		// Si faltan datos de facturación, copiar los de envío y viceversa.
		foreach ( $shipping_address as $key => $value ) {
			if ( empty( $billing_address[ $key ] ) ) {
				$billing_address[ $key ] = $value;
			}
		}
		foreach ( $billing_address as $key => $value ) {
			if ( empty( $shipping_address[ $key ] ) ) {
				$shipping_address[ $key ] = $value;
			}
		}

		WCRed()->log( 'applepayredsys', 'Dirección de envío procesada: ' . print_r( $shipping_address, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		WCRed()->log( 'applepayredsys', 'Dirección de facturación procesada: ' . print_r( $billing_address, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Guardar las direcciones en el pedido de forma precisa y segura.

		// Guardar dirección de facturación.
		if ( ! empty( $billing_address ) ) {
			$order->set_address( $billing_address, 'billing' );
			WCRed()->log( 'applepayredsys', 'Dirección de facturación guardada.' );
		}

		// Guardar dirección de envío.
		if ( ! empty( $shipping_address ) ) {
			$order->set_address( $shipping_address, 'shipping' );
			WCRed()->log( 'applepayredsys', 'Dirección de envío guardada.' );
		}

		// Asociar el pedido a un usuario existente o al usuario autenticado.
		if ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
			$order->set_customer_id( $user_id );
			WCRed()->log( 'applepayredsys', 'Asignado al usuario autenticado con ID: ' . $user_id );
		} else {
			$email_billing  = $billing_address['email'] ?? '';
			$email_shipping = $shipping_address['email'] ?? '';

                        if ( ! empty( $email_billing ) && email_exists( $email_billing ) ) {
                                $user_id = email_exists( $email_billing );
                                $order->set_customer_id( $user_id );
                                WCRed()->log( 'applepayredsys', 'Asignado al usuario con correo de facturación: ' . $email_billing );
                        } elseif ( ! empty( $email_shipping ) && email_exists( $email_shipping ) ) {
                                $user_id = email_exists( $email_shipping );
                                $order->set_customer_id( $user_id );
                                WCRed()->log( 'applepayredsys', 'Asignado al usuario con correo de envío: ' . $email_shipping );
                        } else {
                                // Check if account creation is enabled (inline check for static context).
                                $registration_enabled = 'yes' === get_option( 'woocommerce_enable_signup_and_login_from_checkout', 'no' );
                                if ( function_exists( 'wc_registration_enabled' ) ) {
                                        $registration_enabled = $registration_enabled && wc_registration_enabled();
                                }
                                if ( function_exists( 'wc' ) && wc()->checkout() && is_callable( array( wc()->checkout(), 'is_registration_enabled' ) ) ) {
                                        $registration_enabled = $registration_enabled && wc()->checkout()->is_registration_enabled();
                                }
                                $account_creation_enabled = (bool) apply_filters( 'wc_gateway_apple_pay_redsys_allow_account_creation', $registration_enabled );

                                if ( $account_creation_enabled && ! empty( $email_billing ) ) {
                                        $username_base = sanitize_user( current( explode( '@', $email_billing ) ) );
                                        $username      = $username_base;
                                        $i             = 1;

					while ( username_exists( $username ) ) {
						$username = $username_base . $i;
						++$i;
					}
					$random_password = wp_generate_password( 12, false );
					$user_id         = wp_create_user( $username, $random_password, $email_billing );

					if ( ! is_wp_error( $user_id ) ) {
						$order->set_customer_id( $user_id );
						WCRed()->log( 'applepayredsys', 'Nuevo usuario creado con ID: ' . $user_id );

						// Guardar los datos de facturación y envío en el perfil del usuario.
						update_user_meta( $user_id, 'billing_first_name', $billing_address['first_name'] );
						update_user_meta( $user_id, 'billing_last_name', $billing_address['last_name'] );
						update_user_meta( $user_id, 'billing_address_1', $billing_address['address_1'] );
						update_user_meta( $user_id, 'billing_address_2', $billing_address['address_2'] );
						update_user_meta( $user_id, 'billing_city', $billing_address['city'] );
						update_user_meta( $user_id, 'billing_postcode', $billing_address['postcode'] );
						update_user_meta( $user_id, 'billing_country', $billing_address['country'] );
						update_user_meta( $user_id, 'billing_state', $billing_address['state'] );
						update_user_meta( $user_id, 'billing_email', $billing_address['email'] );
						update_user_meta( $user_id, 'billing_phone', $billing_address['phone'] );

						update_user_meta( $user_id, 'shipping_first_name', $shipping_address['first_name'] );
						update_user_meta( $user_id, 'shipping_last_name', $shipping_address['last_name'] );
						update_user_meta( $user_id, 'shipping_address_1', $shipping_address['address_1'] );
						update_user_meta( $user_id, 'shipping_address_2', $shipping_address['address_2'] );
						update_user_meta( $user_id, 'shipping_city', $shipping_address['city'] );
						update_user_meta( $user_id, 'shipping_postcode', $shipping_address['postcode'] );
						update_user_meta( $user_id, 'shipping_country', $shipping_address['country'] );
						update_user_meta( $user_id, 'shipping_state', $shipping_address['state'] );
						update_user_meta( $user_id, 'shipping_phone', $shipping_address['phone'] );

						WCRed()->log( 'applepayredsys', 'Datos de facturación y envío guardados en el perfil del usuario.' );

						// Iniciar sesión automáticamente si se creó una cuenta.
						$creds = array(
							'user_login'    => $username,
							'user_password' => $random_password,
						);

						$user = wp_signon( $creds );

						if ( is_wp_error( $user ) ) {
							WCRed()->log( 'applepayredsys', 'Error iniciando sesión automáticamente: ' . $user->get_error_message() );
						} else {
							WCRed()->log( 'applepayredsys', 'Usuario autenticado automáticamente: ' . $user->ID );
						}
					} else {
						WCRed()->log( 'applepayredsys', 'Error al crear el usuario: ' . print_r( $user_id->get_error_message(), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
					}
				}
			}
		}

		$order->set_payment_method( 'applepayredsys' );
		$order->set_payment_method_title( 'Apple Pay' );
		WCRed()->log( 'applepayredsys', 'Método de pago asignado: Apple Pay' );

		// Guardar el método de envío seleccionado en el pedido.
		if ( isset( $_POST['shipping_method'] ) ) {
			$shipping_method = sanitize_text_field( wp_unslash( $_POST['shipping_method'] ) );
			if ( method_exists( $order, 'set_shipping_method' ) ) {
				$order->set_shipping_method( $shipping_method );
			} else {
				// Alternativamente, guardar como meta si el método no existe.
				$order->update_meta_data( '_shipping_method', $shipping_method );
			}
			WCRed()->log( 'applepayredsys', 'Método de envío guardado: ' . $shipping_method );
		}

		// Guardar el total del pedido actualizado.
		if ( isset( $_POST['order_total'] ) ) {
			$order_total = sanitize_text_field( wp_unslash( $_POST['order_total'] ) );
			$order->set_total( $order_total );
			WCRed()->log( 'applepayredsys', 'Total del pedido actualizado: ' . $order_total );
		}

		// Guardar campos personalizados del modal Express (DNI, etc.).
		// Guarda en formato clásico (_billing_user_type) y Blocks (_wc_billing/autonomos/billing_user_type).
		if ( function_exists( 'redsys_express_custom_fields' ) ) {
			redsys_express_custom_fields()->save_express_fields_to_order( $order, 'applepayredsys' );
		}

		// Guardar el pedido y los cambios.
		$order->save();
		WCRed()->log( 'applepayredsys', 'Pedido guardado correctamente con todos los datos.' );
		wp_send_json_success( 'Pedido actualizado correctamente.' );
		wp_die();
	}



	/**
	 * Check payment status.
	 *
	 * @since 23.0.0
	 *
	 * @return void
	 */
	public static function check_payment_status() {
		// Verify nonce for security.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'applepay_redsys_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Nonce verification failed.' ) );
			wp_die();
		}

		$apple_referencia_redsys = isset( $_POST['apple_referencia_redsys'] ) ? sanitize_text_field( wp_unslash( $_POST['apple_referencia_redsys'] ) ) : '';

		if ( empty( $apple_referencia_redsys ) ) {
			wp_send_json( null );
			wp_die();
		}

		// Recuperar el ID del pedido usando la referencia.
		$order_id = WCRed()->get_redsys_transient( $apple_referencia_redsys );

		if ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$order_status = $order->get_status();
				wp_send_json( array( 'status' => $order_status ) );
			} else {
				wp_send_json( null );
			}
		} else {
			wp_send_json( null );
		}
		wp_die();
	}
	/**
	 * Check payment status.
	 *
	 * @since 23.0.0
	 *
	 * @return void
	 */
	public static function pay_order_applepay() {
		// Verificar nonce para seguridad.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'applepay_redsys_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Nonce verification failed.' ) );
			wp_die();
		}

		// Sanitizar y obtener los datos del POST.
		$apple_referencia_redsys = isset( $_POST['apple_referencia_redsys'] ) ? sanitize_text_field( wp_unslash( $_POST['apple_referencia_redsys'] ) ) : '';
		$order_id                = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';

		// Instanciar la clase del gateway de Apple Pay.
		$apple_pay = new WC_Gateway_Apple_Pay_Checkout();

		// Procesar el pago.
		$result = $apple_pay->process_payment( $order_id );

		// Registrar logs para depuración.
		WCRed()->log( 'applepayredsys', '$apple_referencia_redsys: ' . $apple_referencia_redsys );
		WCRed()->log( 'applepayredsys', '$order_id: ' . $order_id );
		WCRed()->log( 'applepayredsys', '$result: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Comprobar el resultado y responder adecuadamente.
		if ( isset( $result['result'] ) && 'success' === $result['result'] ) {
			// Pago exitoso, enviar respuesta con redirect para redireccionar al frontend.
			wp_send_json_success(
				array(
					'message'  => 'Pago realizado correctamente.',
					'redirect' => $result['redirect'],
				)
			);
		} else {
			// Manejar el error en el pago.
			wp_send_json_error(
				array(
					'message' => 'Error procesando el pago.',
					'details' => isset( $result['errorCode'] ) ? WCRed()->get_error( $result['errorCode'] ) : 'Error desconocido.',
				)
			);
		}

		wp_die(); // Finalizar la ejecución del script.
	}


	/**
	 * Check order status.
	 *
	 * @since 23.0.0
	 *
	 * @return void
	 */
	public static function check_order_status_applepay() {
		// Verify nonce for security.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'applepay_redsys_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Nonce verification failed.' ) );
			wp_die();
		}

		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		$order    = wc_get_order( $order_id );

		if ( ! $order ) {
			wp_send_json_error( array( 'message' => 'Invalid order.' ) );
			wp_die();
		}

		// Verify the requester owns this order (by customer ID or session order key).
		$current_user_id = get_current_user_id();
		$order_key       = isset( $_POST['order_key'] ) ? sanitize_text_field( wp_unslash( $_POST['order_key'] ) ) : '';
		if ( $current_user_id > 0 && $order->get_customer_id() === $current_user_id ) {
			// Owner by user ID — OK.
		} elseif ( ! empty( $order_key ) && hash_equals( $order->get_order_key(), $order_key ) ) {
			// Owner by order key (guest checkout) — OK.
		} else {
			wp_send_json_error( array( 'message' => 'Unauthorized.' ) );
			wp_die();
		}

		$status = $order->get_status();
		wp_send_json_success( $status );
		wp_die();
	}
	/**
	 * Check order status.
	 *
	 * @since 25.1.0
	 *
	 * @return void
	 */
	public function validate_merchant() {
		// Verificar nonce si lo usas.
		check_ajax_referer( 'applepay_redsys_nonce', 'nonce' );

		$validation_url = isset( $_POST['validationURL'] ) ? esc_url_raw( wp_unslash( $_POST['validationURL'] ) ) : '';

		if ( empty( $validation_url ) ) {
			wp_send_json_error( 'URL de validación no proporcionada.' );
		}

		// SSRF prevention: Only allow Apple Pay valid hosts over HTTPS.
		$parsed_url = wp_parse_url( $validation_url );
		$allowed    = array(
			'cn-apple-pay-gateway.apple.com',
			'apple-pay-gateway.apple.com',
			'apple-pay-gateway-nc-ppe.apple.com',
		);
		if (
			! isset( $parsed_url['host'] ) ||
			empty( $parsed_url['scheme'] ) ||
			'https' !== $parsed_url['scheme'] ||
			! in_array( $parsed_url['host'], $allowed, true ) ||
			false === wp_http_validate_url( $validation_url )
		) {
			wp_send_json_error( 'Host de URL de validación no válido.' );
			wp_die();
		}

		$response = wp_remote_post(
			// nosemgrep scanner.php.wp.security.ssrf.
			$validation_url, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			array(
				'body'    => wp_json_encode(
					array(
						'merchantIdentifier' => $this->g_merchant_id,
						'displayName'        => $this->commercename,
						'initiative'         => 'web',
						'initiativeContext'  => get_site_url(),
					)
				),
				'headers' => array(
					'Content-Type' => 'application/json',
					'Expect'       => '',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( 'Error al validar el comerciante: ' . $response->get_error_message() );
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( 'OK' === $data['status'] && isset( $data['status'] ) ) {
			wp_send_json_success( array( 'data' => $data ) );
		} else {
			wp_send_json_error( 'Validación del comerciante fallida: ' . $body );
		}

		wp_die();
	}
	/**
	 * Get the checkout price.
	 *
	 * @since 25.1.0
	 *
	 * @return void
	 */
	public function get_checkout_price() {
		// Verificar nonce si lo usas.
		check_ajax_referer( 'applepay_redsys_nonce', 'nonce' );

		// Obtener el total del carrito.
		$total = WC()->cart->get_total( 'edit' ); // Retorna el total sin formatear.

		// Quitar cualquier símbolo de moneda y formatear a 'XX.XX'.
		$formatted_total = number_format( floatval( $total ), 2, '.', '' );

		if ( $formatted_total ) {
			wp_send_json_success( array( 'total' => $formatted_total ) );
		} else {
			wp_send_json_error( 'No se pudo obtener el total del carrito.' );
		}

		wp_die();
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
function woocommerce_add_gateway_applepay_redsys( $methods ) { // phpcs:ignore Universal.Files.SeparateFunctionsFromOO.Mixed
	$methods[] = 'WC_Gateway_Apple_Pay_Checkout';
	return $methods;
}
add_filter( 'woocommerce_payment_gateways', 'woocommerce_add_gateway_applepay_redsys' );

/**
 * Check if customer can pay for SUMO Subscriptions with Apple Pay.
 *
 * @param bool     $can_charge      Whether the customer can be charged.
 * @param int      $subscription_id Subscription ID.
 * @param WC_Order $renewal_order   Renewal order.
 * @return bool
 */
function applepay_can_charge_customer( $can_charge, $subscription_id, $renewal_order ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return true;
}
add_filter( 'sumosubscriptions_is_applepayredsys_preapproval_status_valid', 'applepay_can_charge_customer', 10, 3 );

/**
 * Renew SUMO Subscriptions with Apple Pay.
 *
 * @param bool     $is_successful   Whether payment was successful.
 * @param int      $subscription_id Subscription ID.
 * @param WC_Order $renewal_order   Renewal order.
 * @param bool     $retry           Whether this is a retry.
 */
function applepay_renew_sumo_subscription( $is_successful, $subscription_id, $renewal_order, $retry = false ) {
	$gateway = new WC_Gateway_Apple_Pay_Checkout();
	return $gateway->renew_sumo_subscription( $is_successful, $subscription_id, $renewal_order, $retry );
}
add_filter( 'sumosubscriptions_is_applepayredsys_preapproved_payment_transaction_success', 'applepay_renew_sumo_subscription', 10, 4 );
