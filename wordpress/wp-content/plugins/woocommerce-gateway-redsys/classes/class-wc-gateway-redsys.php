<?php
/**
 * Class WC_Gateway_Redsys
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 13.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Package: WooCommerce Redsys Gateway
 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * Copyright: (C) 2013 - 2025 José Conti
 */
class WC_Gateway_Redsys extends WC_Payment_Gateway {

	/**
	 * Whether or not the gateway has fields.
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
	 * The live URL for the gateway.
	 *
	 * @var string
	 */
	public $liveurlws;

	/**
	 * The test URL for the gateway.
	 *
	 * @var string
	 */
	public $testurlws;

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
	 * Shared Redsys REST client instance.
	 *
	 * @var Redsys_REST_Client|null
	 */
	protected $rest_client = null;

	/**
	 * The test sha256 for the gateway.
	 *
	 * @var string
	 */
	public $testsha256;

	/**
	 * The test mode for the gateway.
	 *
	 * @var string
	 */
	public $testmode;

	/**
	 * The test environment URL for the gateway.
	 *
	 * @var string
	 */
	public $testurlenv;

	/**
	 * The method title for the gateway.
	 *
	 * @var string
	 */
	public $method_title;

	/**
	 * The method description for the gateway.
	 *
	 * @var string
	 */
	public $method_description;

	/**
	 * Whether or not to use HTTPS.
	 *
	 * @var string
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
	 * The PSD2 for the gateway.
	 *
	 * @var string
	 */
	public $psd2;

	/**
	 * The delete token for the gateway.
	 *
	 * @var string
	 */
	public $deletetoken;

	/**
	 * The title for the gateway.
	 *
	 * @var string
	 */
	public $title;

	/**
	 * The description for the gateway.
	 *
	 * @var string
	 */
	public $description;

	/**
	 * The logo for the gateway.
	 *
	 * @var string
	 */
	public $logo;

	/**
	 * The customer for the gateway.
	 *
	 * @var string
	 */
	public $customer;

	/**
	 * The merchant group for the gateway.
	 *
	 * @var string
	 */
	public $merchantgroup;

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
	 * The secret sha256 for the gateway.
	 *
	 * @var string
	 */
	public $secretsha256;

	/**
	 * The custom test sha256 for the gateway.
	 *
	 * @var string
	 */
	public $customtestsha256;

	/**
	 * The debug mode for the gateway.
	 *
	 * @var string
	 */
	public $debug;

	/**
	 * The hash type for the gateway.
	 *
	 * @var string
	 */
	public $hashtype;

	/**
	 * The Redsys language for the gateway.
	 *
	 * @var string
	 */
	public $redsyslanguage;

	/**
	 * The Redsys order type for the gateway.
	 *
	 * @var string
	 */
	public $redsysordertype;

	/**
	 * The subfix for the gateway.
	 *
	 * @var string
	 */
	public $subfix;

	/**
	 * The WooRedsys URL KO for the gateway.
	 *
	 * @var string
	 */
	public $wooredsysurlko;

	/**
	 * The terminal 2 for the gateway.
	 *
	 * @var string
	 */
	public $terminal2;

	/**
	 * Whether or not to use terminal 2.
	 *
	 * @var string
	 */
	public $useterminal2;

	/**
	 * The to amount for the gateway.
	 *
	 * @var string
	 */
	public $toamount;

	/**
	 * Whether or not to use tokens.
	 *
	 * @var string
	 */
	public $usetokens;

	/**
	 * Whether or not to disable tokens for subscriptions.
	 *
	 * @var string
	 */
	public $subsusetokensdisable;

	/**
	 * Whether or not to use tokens directly.
	 *
	 * @var string
	 */
		public $usetokensdirect;

		/**
		 * Whether or not to enable direct payment.
		 *
		 * @var string
		 */
		public $directpayment;

		/**
		 * Whether or not to enable bulk charge.
		 *
		 * @var string
		 */
	public $bulkcharge;

	/**
	 * Whether or not to enable bulk refund.
	 *
	 * @var string
	 */
	public $bulkrefund;

	/**
	 * Whether or not to send emails.
	 *
	 * @var string
	 */
	public $sendemails;

	/**
	 * Whether or not to redirect to checkout.
	 *
	 * @var string
	 */
	public $checkoutredirect;

	/**
	 * Whether or not to use browser receipt.
	 *
	 * @var string
	 */
	public $usebrowserreceipt;

	/**
	 * Whether or not LWV is active.
	 *
	 * @var string
	 */
	public $lwvactive;

	/**
	 * Whether or not TRA is active.
	 *
	 * @var string
	 */
	public $traactive;

	/**
	 * The TRA amount for the gateway.
	 *
	 * @var string
	 */
	public $traamount;

	/**
	 * The notification email for the gateway.
	 *
	 * @var string
	 */
	public $notiemail;

	/**
	 * Whether or not to hide gateway on checkout.
	 *
	 * @var string
	 */
	public $hidegatewaychckout;

	/**
	 * Whether or not to enable Redsys direct debit.
	 *
	 * @var string
	 */
	public $redsysdirectdeb;

	/**
	 * Whether or not to enable private product.
	 *
	 * @var string
	 */
	public $privateproduct;

	/**
	 * Whether or not to send emails to customers.
	 *
	 * @var string
	 */
	public $sentemailscustomers;

	/**
	 * Whether or not to send thank you email.
	 *
	 * @var string
	 */
	public $sendemailthankyou;

	/**
	 * The thank you email text for the gateway.
	 *
	 * @var string
	 */
	public $sendemailthankyoutxt;

	/**
	 * The test for user for the gateway.
	 *
	 * @var string
	 */
	public $testforuser;

	/**
	 * The test for user ID for the gateway.
	 *
	 * @var string
	 */
	public $testforuserid;

	/**
	 * The redirection time for the gateway.
	 *
	 * @var string
	 */
	public $redirectiontime;

	/**
	 * Whether or not to send emails to DS cardholders.
	 *
	 * @var string
	 */
	public $sendemailsdscard;

	/**
	 * The button text for the checkout page.
	 *
	 * @var string
	 */
	public $buttoncheckout;

	/**
	 * The background color of the button.
	 *
	 * @var string
	 */
	public $butonbgcolor;

	/**
	 * The text color of the button.
	 *
	 * @var string
	 */
	public $butontextcolor;

	/**
	 * The description of the Redsys gateway.
	 *
	 * @var string
	 */
	public $descripredsys;

	/**
	 * The test show gateway status.
	 *
	 * @var string
	 */
	public $testshowgateway;

	/**
	 * The disable subscribe paid status.
	 *
	 * @var string
	 */
	public $disablesubscrippaid;

	/**
	 * The supported features.
	 *
	 * @var array
	 */
	public $supports;

	/**
	 * The enabled status.
	 *
	 * @var bool
	 */
	public $enabled;

	/**
	 * The URL checkout redirect.
	 *
	 * @var string
	 */
	public $notify_url_checkout;

	/**
	 * The URL checkout redirect without HTTPS.
	 *
	 * @var string
	 */
	public $notify_url_not_https_checkout;

	/**
	 * Paymemnt method
	 *
	 * @var string
	 */
	public $payment_method;

	/**
	 * Constructor for the gateway.
	 */
	public function __construct() {
		global $checkfor254;

		$this->id = 'redsys';

		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'redsys' ) ) ) {
			$logo_url   = WCRed()->get_redsys_option( 'logo', 'redsys' );
			$this->icon = apply_filters( 'woocommerce_redsys_icon', $logo_url );
		} else {
			$this->icon = apply_filters( 'woocommerce_redsys_icon', REDSYS_PLUGIN_URL_P . 'assets/images/redsys-icon.svg' );
		}
		$this->has_fields                    = true;
		$this->liveurl                       = 'https://sis.redsys.es/sis/realizarPago';
		$this->liveurlws                     = 'https://sis.redsys.es:443/sis/services/SerClsWSEntradaV2?wsdl';
		$this->liveurlrest                   = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->testsha256                    = 'sq7HjrUOBfKmC576ILgskD5srU870gJ7';
		$this->testmode                      = WCRed()->get_redsys_option( 'testmode', 'redsys' );
		$this->testurlenv                    = WCRed()->get_redsys_option( 'testurlenv', 'redsys' );

		// Set test URLs based on selected environment (default: sis-t).
		$test_base_url     = 'sis-i' === $this->testurlenv ? 'https://sis-i.redsys.es:25443' : 'https://sis-t.redsys.es:25443';
		$this->testurl     = $test_base_url . '/sis/realizarPago';
		$this->testurlws   = $test_base_url . '/sis/services/SerClsWSEntradaV2?wsdl';
		$this->testurlrest = $test_base_url . '/sis/rest/trataPeticionREST';
		$this->method_title                  = __( 'Redsys Redirection Premium (by José Conti)', 'woocommerce-redsys' );
		$this->method_description            = __( 'This payment form works redirecting customers to Redsys or paying directly without leaving the website if you have active payment with 1 click and the user has a token saved.', 'woocommerce-redsys' );
		$this->not_use_https                 = WCRed()->get_redsys_option( 'not_use_https', 'redsys' );
		$this->notify_url                    = add_query_arg( 'wc-api', 'WC_Gateway_redsys', WCRed()->get_notify_home_url() );
		$this->notify_url_not_https          = str_replace( 'https:', 'http:', add_query_arg( 'wc-api', 'WC_Gateway_redsys', WCRed()->get_notify_home_url() ) );
		$this->notify_url_checkout           = add_query_arg( 'wc-api', 'WC_Gateway_redsys', WCRed()->get_notify_home_url( true ) );
		$this->notify_url_not_https_checkout = str_replace( 'https:', 'http:', add_query_arg( 'wc-api', 'WC_Gateway_redsys', WCRed()->get_notify_home_url( true ) ) );

		// Load the settings.
		$this->init_form_fields();
		$this->init_settings();
		// Define user set variables.
		$this->psd2                 = 'yes';
		$this->deletetoken          = WCRed()->get_redsys_option( 'deletetoken', 'redsys' );
		$this->title                = WCRed()->get_redsys_option( 'title', 'redsys' );
		$this->description          = WCRed()->get_redsys_option( 'description', 'redsys' );
		$this->logo                 = WCRed()->get_redsys_option( 'logo', 'redsys' );
		$this->customer             = WCRed()->get_redsys_option( 'customer', 'redsys' );
		$this->merchantgroup        = WCRed()->get_redsys_option( 'merchantgroup', 'redsys' );
		$this->commercename         = WCRed()->get_redsys_option( 'commercename', 'redsys' );
		$this->terminal             = WCRed()->get_redsys_option( 'terminal', 'redsys' );
		$this->secretsha256         = WCRed()->get_redsys_option( 'secretsha256', 'redsys' );
		$this->customtestsha256     = WCRed()->get_redsys_option( 'customtestsha256', 'redsys' );
		$this->debug                = WCRed()->get_redsys_option( 'debug', 'redsys' );
		$this->hashtype             = WCRed()->get_redsys_option( 'hashtype', 'redsys' );
		$this->redsyslanguage       = WCRed()->get_redsys_option( 'redsyslanguage', 'redsys' );
		$this->redsysordertype      = WCRed()->get_redsys_option( 'redsysordertype', 'redsys' );
		$this->subfix               = WCRed()->get_redsys_option( 'subfix', 'redsys' );
		$this->wooredsysurlko       = WCRed()->get_redsys_option( 'wooredsysurlko', 'redsys' );
		$this->terminal2            = WCRed()->get_redsys_option( 'terminal2', 'redsys' );
		$this->useterminal2         = WCRed()->get_redsys_option( 'useterminal2', 'redsys' );
		$this->toamount             = WCRed()->get_redsys_option( 'toamount', 'redsys' );
		$this->usetokens            = WCRed()->get_redsys_option( 'usetokens', 'redsys' );
		$this->subsusetokensdisable = WCRed()->get_redsys_option( 'subsusetokensdisable', 'redsys' );
		$this->usetokensdirect      = WCRed()->get_redsys_option( 'usetokensdirect', 'redsys' );
		$this->directpayment        = WCRed()->get_redsys_option( 'directpayment', 'redsys' );
		$this->bulkcharge           = WCRed()->get_redsys_option( 'bulkcharge', 'redsys' );
		$this->bulkrefund           = WCRed()->get_redsys_option( 'bulkrefund', 'redsys' );
		$this->sendemails           = WCRed()->get_redsys_option( 'sendemails', 'redsys' );
		$this->checkoutredirect     = WCRed()->get_redsys_option( 'checkoutredirect', 'redsys' );
		$this->usebrowserreceipt    = WCRed()->get_redsys_option( 'usebrowserreceipt', 'redsys' );
		$this->lwvactive            = WCRed()->get_redsys_option( 'lwvactive', 'redsys' );
		$this->traactive            = WCRed()->get_redsys_option( 'traactive', 'redsys' );
		$this->traamount            = WCRed()->get_redsys_option( 'traamount', 'redsys' );
		$this->notiemail            = WCRed()->get_redsys_option( 'notiemail', 'redsys' );
		$this->hidegatewaychckout   = WCRed()->get_redsys_option( 'hidegatewaychckout', 'redsys' );
		$this->redsysdirectdeb      = 'T';
		$this->payment_method       = WCRed()->get_redsys_option( 'payment_method', 'redsys' );
		$this->privateproduct       = WCRed()->get_redsys_option( 'privateproduct', 'redsys' );
		$this->sentemailscustomers  = WCRed()->get_redsys_option( 'sentemailscustomers', 'redsys' );
		$this->sendemailthankyou    = WCRed()->get_redsys_option( 'sendemailthankyou', 'redsys' );
		$this->sendemailthankyoutxt = WCRed()->get_redsys_option( 'sendemailthankyoutxt', 'redsys' );
		$this->testforuser          = WCRed()->get_redsys_option( 'testforuser', 'redsys' );
		$this->testforuserid        = WCRed()->get_redsys_option( 'testforuserid', 'redsys' );
		$this->redirectiontime      = WCRed()->get_redsys_option( 'redirectiontime', 'redsys' );
		$this->sendemailsdscard     = WCRed()->get_redsys_option( 'sendemailsdscard', 'redsys' );
		$this->buttoncheckout       = WCRed()->get_redsys_option( 'buttoncheckout', 'redsys' );
		$this->butonbgcolor         = WCRed()->get_redsys_option( 'butonbgcolor', 'redsys' );
		$this->butontextcolor       = WCRed()->get_redsys_option( 'butontextcolor', 'redsys' );
		$this->descripredsys        = WCRed()->get_redsys_option( 'descripredsys', 'redsys' );
		$this->testshowgateway      = WCRed()->get_redsys_option( 'testshowgateway', 'redsys' );
		$this->disablesubscrippaid  = WCRed()->get_redsys_option( 'disablesubscrippaid', 'redsys' );
		$this->supports             = array(
			'products',
			'tokenization',
			'add_payment_method',
			'refunds',
			'pre-orders',
			'subscriptions',
			'subscription_cancellation',
			'subscription_suspension',
			'subscription_reactivation',
			'subscription_amount_changes',
			'subscription_date_changes',
			'subscription_payment_method_change',
			'subscription_payment_method_change_customer',
			'subscription_payment_method_change_admin',
			'multiple_subscriptions',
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
		// Actions WooCommerce.
		add_action( 'valid-redsys-standard-ipn-request', array( $this, 'successful_request' ) );
		add_action( 'woocommerce_receipt_redsys', array( $this, 'receipt_page' ) );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		// phpcs:ignore Squiz.Commenting.InlineComment.InvalidEndChar,Squiz.PHP.CommentedOutCode.Found
		// add_action( 'before_woocommerce_pay', array( $this, 'redirect_to_checkout' ) );

		// Payment listener/API hook.
		add_action( 'woocommerce_api_wc_gateway_' . $this->id, array( $this, 'check_ipn_response' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'warning_checkout_test_mode' ) );
		add_action( 'ywsbs_pay_renew_order_with_' . $this->id, array( $this, 'renew_yith_subscription' ), 10, 1 );
		add_filter( 'ywsbs_max_failed_attempts_list', array( $this, 'yith_add_redsys_max_failed_attempts' ) );
		add_filter( 'ywsbs_get_num_of_days_between_attemps', array( $this, 'yith_add_redsys_days_between_attempts' ) );
		// phpcs:ignore Squiz.Commenting.InlineComment.InvalidEndChar,Squiz.PHP.CommentedOutCode.Found
		// add_action( 'woocommerce_after_checkout_form', array( $this, 'custom_jquery_checkout' ) );
		add_action( 'wp_footer', array( $this, 'custom_jquery_checkout' ) );

		// WooCommerce Subscriptions.
		add_action( 'woocommerce_scheduled_subscription_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );

		// Advanced Subscription for WooCommerce.
				add_action( 'advanced_scheduled_subscription_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );
		add_filter( 'aswc_jc_process_renewal_payment_' . $this->id, array( $this, 'aswc_process_renewal_payment' ), 10, 5 );

		// WBTE WC Subscriptions.
		add_action( 'wbte_subscription_scheduled_renewal_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );
		add_filter( 'wbte_subscription_payment_meta', array( $this, 'wbte_add_subscription_payment_meta' ), 10, 2 );
		add_action( 'wbte_subscription_activated_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
		add_action( 'wbte_subscription_on-hold_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
		add_action( 'wbte_subscription_cancelled_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
		add_action( 'wbte_subscription_expired_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
		add_action( 'redsys_post_payment_complete', array( $this, 'maybe_copy_meta_to_wbte_subscriptions' ) );

		add_action( 'wps_sfw_other_payment_gateway_renewal', array( $this, 'wps_sfw_process_subscription_payment' ), 10, 3 );
		add_filter( 'wps_sfw_supported_payment_gateway_for_woocommerce', array( $this, 'wps_sfw_supported_payment_gateway' ), 10, 2 );

		// WPSubscription (ConversWP) subscriptions.
		add_action( 'subscrpt_after_create_renew_order', array( $this, 'wpsubscription_process_renewal_payment' ), 10, 4 );
		add_filter( 'subscrpt_before_saving_renewal_order', array( $this, 'wpsubscription_copy_redsys_meta' ), 10, 3 );

				add_action( 'wp_footer', array( $this, 'add_js_footer_checkout' ), 100 );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'override_checkout_fields' ) );
		add_filter( 'woocommerce_checkout_fields', array( $this, 'checkout_priority_fields' ) );

		// Hooks para actualizar metas.
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_field_update_order_meta' ) ); // Hook para checkout clásico.

		add_action( 'wp_head', array( $this, 'add_ajax_url_header' ) );
		// phpcs:ignore Squiz.Commenting.InlineComment.InvalidEndChar,Squiz.PHP.CommentedOutCode.Found
		// add_action( 'woocommerce_thankyou', array( $this, 'thankyou_redirect' ), 10, 1 );
		add_filter( 'woocommerce_account_payment_methods_columns', array( $this, 'anadir_column' ) );
		add_action( 'woocommerce_account_payment_methods_column_redsys', array( $this, 'anadir_column_content' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'hide_payment_method_add_method' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'show_payment_method' ) );

		// Sumo subscriptions.

		add_filter( 'sumosubscriptions_available_payment_gateways', __CLASS__ . '::add_subscription_supports' );

		// Add creadir card by URL in My account.
		// add_action( 'woocommerce_before_account_payment_methods', array( $this, 'get_data_credit_cards' ) );.
		add_action( 'wp_head', array( $this, 'get_data_credit_cards' ) );

		if ( ! $this->is_valid_for_use() ) {
			$this->enabled = false;
		}
	}
		/**
		 * Check if this gateway is enabled and available in the user's country
		 */
	public function is_valid_for_use() {

		if ( ! in_array( get_woocommerce_currency(), WCRed()->allowed_currencies(), true ) ) {
				return false;
		} else {
					return true;
		}
	}

	/**
	 * Get DS_MERCHANT_DIRECTPAYMENT value based on settings.
	 *
	 * @param bool $uppercase Whether to return uppercase TRUE/FALSE.
	 * @return string
	 */
	public function get_directpayment_value( $uppercase = false ) {
		$value = ( 'yes' === $this->directpayment ) ? 'true' : 'false';

		if ( $uppercase ) {
			return strtoupper( $value );
		}

		return $value;
	}
	/**
	 * Admin Panel Options
	 *
	 * @since 1.0.0
	 */
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public function admin_options() {
		$back_url = admin_url( 'admin.php?page=wc-settings&tab=checkout' );
		?>
			<h3>
				<a href="<?php echo esc_url( $back_url ); ?>" style="text-decoration: none; color: inherit; margin-right: 6px;">&lt;</a>
				<?php esc_html_e( 'Redsys redirection (by José Conti)', 'woocommerce-redsys' ); ?>
			</h3>
			<p><?php esc_html_e( 'Servired/RedSys works by sending the user to your bank TPV to enter their payment information.', 'woocommerce-redsys' ); ?></p>
		<?php
		$screen = get_current_screen();
		WCRed()->return_help_notice();

		if ( isset( $_GET['quijote'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
				<div class="quijote">
			<?php include_once REDSYS_PLUGIN_DATA_PATH_P . 'data.php'; ?>
				</div>
				<?php
		}
		?>
		<?php if ( class_exists( 'SitePress' ) ) { ?>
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
			</p>
		</div>
			<?php
		endif;
	}
	/**
	 * Initialise Gateway Settings Form Fields
	 *
	 * @return void
	 */
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public function init_form_fields() {

		$options    = array();
		$selections = (array) WCRed()->get_redsys_option( 'testforuserid', 'redsys' );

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
		$selections_show = (array) WCRed()->get_redsys_option( 'testshowgateway', 'redsys' );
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
			'esencial'              => array( // Customizations.
				'title'       => __( 'Essential', 'woocommerce-redsys' ),
				'type'        => 'title',
				'description' => __( 'This is the essential configuration, everything must be filled in. If something is not filled in or is filled in incorrectly, the payment will fail.', 'woocommerce-redsys' ),
			),
			'enabled'               => array(
				'title'       => __( 'Enable/Disable', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable Servired/RedSys', 'woocommerce-redsys' ),
				'description' => __( 'Enable this payment method in checkout.', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'title'                 => array(
				'title'       => __( 'Title', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Here add the title which the user sees during checkout. Ex: "Pay with Credit Card', 'woocommerce-redsys' ),
				'default'     => __( 'Redsys', 'woocommerce-redsys' ),
			),
			'description'           => array(
				'title'       => __( 'Description', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'description' => __( 'Add here a text or explanation of what this payment method is. It will be displayed at Checkout when the customer selects this payment method.', 'woocommerce-redsys' ),
				'default'     => __( 'Pay via RedSys; you can pay with your credit card.', 'woocommerce-redsys' ),
			),
			'customer'              => array(
				'title'       => __( 'Commerce number (FUC)', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Commerce number (FUC) provided by your bank.', 'woocommerce-redsys' ),
			),
			'commercename'          => array(
				'title'       => __( 'Commerce Name', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add here the name of your store. This name is what your customers will normally see when they come to Redsys.', 'woocommerce-redsys' ),
			),
			'terminal'              => array(
				'title'       => __( 'Terminal number', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add here the Terminal Number provided by your bank. If, for example, the number you have been given is "001", enter "1".', 'woocommerce-redsys' ),
			),
			'secretsha256'          => array(
				'title'       => __( 'Encryption secret passphrase SHA-256', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Encryption secret passphrase SHA-256 provided by your bank for production.', 'woocommerce-redsys' ),
			),
			'customtestsha256'      => array(
				'title'       => __( 'TEST MODE: Encryption secret passphrase SHA-256', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Encryption secret passphrase SHA-256 provided by your bank for testing.', 'woocommerce-redsys' ),
			),
			'payment_method'        => array(
				'title'       => __( 'Payment Method', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Warning: Never select All Methods if you have subscriptions, this could cause serious issues.', 'woocommerce-redsys' ),
				'default'     => 'cart',
				'options'     => array(
					'cart' => __( 'Only Credit Card', 'woocommerce-redsys' ),
					'all'  => __( 'All Methods', 'woocommerce-redsys' ),
				),
			),
			// *******************************************/
			'esencial_extra'        => array( // Customizations.
				'title'       => __( 'Essential Extra', 'woocommerce-redsys' ),
				'type'        => 'title',
				'description' => __( 'In some cases, these fields may also be essential, depending on your needs, but if you do not touch them, the gateway will work perfectly.', 'woocommerce-redsys' ),
			),
			'merchantgroup'         => array(
				'title'       => __( 'Merchant Group Number', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'It is an identifier for sharing tokens between websites of the same company. You will not usually have this number, so unless you have expressly requested it from your bank, you should never fill it in.', 'woocommerce-redsys' ),
			),
			'descripredsys'         => array(
				'title'       => __( 'Redsys description', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Select what will be displayed in Redsys as the order description. You have, by default, different possibilities, but you can customize them by using a filter. If you are interested in the filter, open a ticket.', 'woocommerce-redsys' ),
				'default'     => 'order',
				'options'     => array(
					'order' => __( 'Order ID', 'woocommerce-redsys' ),
					'id'    => __( 'List of products ID', 'woocommerce-redsys' ),
					'name'  => __( 'List of products name', 'woocommerce-redsys' ),
					'sku'   => __( 'List of products SKU', 'woocommerce-redsys' ),
				),
			),
			// *******************************************/
			'customization_details' => array( // Customizations.
				'title'       => __( 'Customization', 'woocommerce-redsys' ),
				'type'        => 'title',
				'description' => __( 'Here you can customize how the payment method is displayed at checkout..', 'woocommerce-redsys' ),
			),
			'logo'                  => array(
				'title'       => __( 'Gateway logo at checkout', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add link to image logo for Gateway at checkout.', 'woocommerce-redsys' ),
			),
			'usebrowserreceipt'     => array(
				'title'       => __( 'How to show Redsys', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Select how do you want to show Redsys payment page.', 'woocommerce-redsys' ),
				'default'     => 'redirection',
				'options'     => array(
					'redirection' => __( 'Redirect to Redsys for payment', 'woocommerce-redsys' ),
					'iframe'      => __( 'Modal in the checkout.', 'woocommerce-redsys' ),
				),
			),
			'buttoncheckout'        => array(
				'title'       => __( 'Button Checkout Text', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add the button text at the checkout.', 'woocommerce-redsys' ),
			),
			'butonbgcolor'          => array(
				'title'       => __( 'Button Color Background', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This if button Color Background Place Order at Checkout', 'woocommerce-redsys' ),
				'class'       => 'colorpick',
			),
			'butontextcolor'        => array(
				'title'       => __( 'Color text Button', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This if button text color Place Order at Checkout', 'woocommerce-redsys' ),
				'class'       => 'colorpick',
			),
			// *******************************************/

			'buls_actions'          => array( // Bulk Actions.
				'title'       => __( 'Bulk Actions', 'woocommerce-redsys' ),
				'type'        => 'title',
				'description' => __( 'Configure Bulk Actions. By default, they are disabled for security, but you can enable the ones you need. Be aware that they can be dangerous if you use them unintentionally.', 'woocommerce-redsys' ),
			),
			'bulkcharge'            => array(
				'title'       => __( 'Add Bulk Action Immediate Charge', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'ATTENTION: Pay with one Click has to be active before mark this option and terminal has to be NOT SECURE. With this option, you can charge many orders using users cart tokens', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Bulk Action Immediate Charge', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'preauthorization'      => array(
				'title'       => __( 'Add Bulk Action Approve Pre-authorization', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'This option adds the bulk action to confirm preauthorized orders. For security reasons, do not activate it if not needed', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Bulk Action Approve Pre-authorization', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'bulkrefund'            => array(
				'title'       => __( 'Add Bulk Action Refunds', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'This option adds the bulk action Refunds. For security reasons, do not activate it if not needed', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Bulk Action Refunds', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			// *******************************************/

			'subscriptions_details' => array( // Subscriptions Settings.
				'title'       => __( 'Subscriptions Settings', 'woocommerce-redsys' ),
				'type'        => 'title',
				'description' => __( 'Configure certain functionalities for subscriptions. You must read well what each one is for. Even if you use subscriptions, you may never need to touch any of the following features.', 'woocommerce-redsys' ),
			),
			'subsusetokensdisable'  => array(
				'title'       => __( 'Disable Subscription token', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'Tokenization is enabled by default (Enable Pay with One Click is not needed). Here you can disable tokenization for WooCommerce Subscriptions. This is a unique feature that triggers a subscription token NOT to be captured. This means that the customer must always make payments manually. Payments can NOT be made automatically if this option is enabled.', 'woocommerce-redsys' ),
				'label'       => __( 'Disable Subscription token, it is enabled by default', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'disablesubscrippaid'   => array(
				'title'       => __( 'Disable mark as paid Subscriptions by plugin', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'In some installations, Subscriptions mark orders as paid, while in others, it does not. This causes that in some installations the orders are marked as paid twice, once by the Subscriptions plugin and once by the Redsys plugin. If, in your installation, the orders are marked as paid twice, activate this option so that the Redsys plugin does not mark it as paid.', 'woocommerce-redsys' ),
				'label'       => __( 'Disable mark Subscription as paid by Redsys plugin', 'woocommerce-redsys' ),
				'default'     => 'no',
			),

			'advenced_details'      => array( // Advenced Settings.
				'title'       => __( 'Advanced', 'woocommerce-redsys' ),
				'type'        => 'title',
				'description' => __( 'Enter your PayPal API credentials to process refunds via PayPal. Learn how to access your.', 'woocommerce-redsys' ),
			),
			// *******************************************/

			'csa_details'           => array( // SCs Settings.
				'title'       => __( 'SCAs', 'woocommerce-redsys' ),
				'type'        => 'title',
				'description' => __( 'SCAs are options that require less customer authentication at the time of payment. You must ask Redsys to activate them before using them, never activate them if they are not active in the terminal or you may be penalized for it.', 'woocommerce-redsys' ),
			),
			'lwvactive'             => array(
				'title'       => __( 'Enable LWV', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable SCA LWV.', 'woocommerce-redsys' ),
				'description' => __( 'Enable SCA LWV. WARNING, your bank has to enable it before you use it.', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'traactive'             => array(
				'title'       => __( 'Enable TRA', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable SCA TRA.', 'woocommerce-redsys' ),
				'description' => __( 'Enable SCA TRA. WARNING, your bank has to enable it before you use it.', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'traamount'             => array(
				'title'       => __( 'Limit import for TRA', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'TRA will be sent when the amount is inferior to what you specify here. Write the amount without the currency sign, i.e. if it is 250€, ONLY write 250', 'woocommerce-redsys' ),
			),
			// *******************************************/

			'hidegatewaychckout'    => array(
				'title'   => __( 'Hide in Checkout', 'woocommerce-redsys' ),
				'type'    => 'checkbox',
				'label'   => __( 'Checking this option, the payment method will be shown only in the user account "Add method"', 'woocommerce-redsys' ),
				'default' => 'no',
			),
			'redirectiontime'       => array(
				'title'       => __( 'Redirection time', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'If you want users to be immediately redirected to the payment gateway when they press the pay button, don\'t add anything. If you want to give them time to think about it, add the seconds in milliseconds, for example, 5 seconds are 5000 milliseconds.', 'woocommerce-redsys' ),
			),
			'usetokens'             => array(
				'title'       => __( 'Pay with One Click', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'With Pay with one Click, users who have bought before in your store should not fill the credit card number in Redsys again. Make sure you have activated in Redsys that he send to your store the credit card number.', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Pay with One Click', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'deletetoken'           => array(
				'title'   => __( 'Delete expired tokens', 'woocommerce-redsys' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable automatically delete tokens if the asociated credit card has expired. WARNING: If your bank is not sending you the expiration dates, and fake dates are being saved, you can delete valid tokens.', 'woocommerce-redsys' ),
				'default' => 'no',
			),
			'notiemail'             => array(
				'title'       => __( 'Notification email', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Email errors will arrive to this email', 'woocommerce-redsys' ),
			),
			'usetokensdirect'       => array(
				'title'       => __( 'One Click in page?', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'ATTENTION: Pay with one Click has to be active before mark this option. With this option, users to whom you have already collected Tokens for previous purchases, they do not leave the page after pressing the payment button. Your terminal must be unsafe, or it will not work. ', 'woocommerce-redsys' ),
				'label'       => __( 'Enable One Click in page', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'directpayment'         => array(
				'title'       => __( 'Direct payment', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'Send DS_MERCHANT_DIRECTPAYMENT parameter. Enable only if your bank allows it.', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Direct payment', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'checkoutredirect'      => array(
				'title'       => __( 'One Click to Checkout', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'ATTENTION: This option can break your website under some circunstances, check your website and checkout before and after enable this option. With this option, the customer is redirected to checkout after add a product to the card. Only activate this option if your customers ONLY buy ONE product every time.', 'woocommerce-redsys' ),
				'label'       => __( 'Enable One Click to Checkout', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'sendemails'            => array(
				'title'       => __( 'Send emails', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'Every time that a users fails to pay in Redsys, and email will be send to you with the problem, amount and link to the order details.', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Send emails when payment fails', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'sendemailsdscard'      => array(
				'title'       => __( 'Send emails Ds_Card_Number problem', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'If tokenization is used, the filed Ds_Card_number can be a very interesting information. If Redsys isn\'t sending this field and this options is active, and email will be sent to the website administrator.', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Send emails Ds_Card_number problem', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'sentemailscustomers'   => array(
				'title'       => __( 'Send emails to customers', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'Every time that a users fails to pay in Redsys, and email will be send to the customer with the problem, This can increase cart recovery.', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Send emails to customers when payment fails', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'sendemailthankyou'     => array(
				'title'       => __( 'Notice Thank you problem', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'Every time that a users arrive to Thank you page from Redsys, and the order is not marked as paid, and email will be send to adminsitrator for to warn the administrator to check Redsys to see if payment has been made and a notice will be shown to customer at Thank you Page.', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Send email Thank you problem for be noticed', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'sendemailthankyoutxt'  => array(
				'title'       => __( 'Text on the thank you page', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'description' => __( 'This controls the text that will be show to customers that arrive to the Thank You page if their order is not marked as paid.', 'woocommerce-redsys' ),
				'default'     => __( '<p><b>ATTENTION:</b> You have used Redsys for the payment. We have detected that there may have been a problem with your payment and it has not been marked as paid.  Do not worry, we have detected it and we have received an email with the notice, so we let\'s check it to make sure it has.</p>', 'woocommerce-redsys' ), // phpcs:ignore WordPress.WP.I18n.NoHtmlWrappedStrings
			),
			'redsyspreauthall'      => array(
				'title'       => __( 'Preauthorization for all payments', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'This option will make all payments as preauthorization. You can capture the payment later in the order details.', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Preauthorization for all payments', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			'useterminal2'          => array(
				'title'       => __( 'Activate Second Terminal', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Activate Second Terminal.', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => sprintf( __( 'If you use a second terminal, you need to add it in the field above and activate it here. You will need to set when use the Second Terminal in the field below.', 'woocommerce-redsys' ) ),
			),
			'terminal2'             => array(
				'title'       => __( 'Second Terminal', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'If you use a second Terminal number, you need to add here the second terminal provided by your bank', 'woocommerce-redsys' ),
			),
			'toamount'              => array(
				'title'       => __( 'Use the Second Terminal from 0 to (Don\'t use Currency Symbol)', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'When will the Second Terminal used? from 0 to...? Add the amount. Ex. Add 100 and the Second Terminal will be used when the amount be from 0 to 100', 'woocommerce-redsys' ),
			),
			'not_use_https'         => array(
				'title'       => __( 'HTTPS SNI Compatibility', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Activate SNI Compatibility (only activate it if José Conti indicate you).', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => sprintf( __( 'Only use it if José Conti indicate you. WARNING: If you are forcing redirection to HTTPS with htaccess, you need to add an exception for notification URL', 'woocommerce-redsys' ) ),
			),
			'redsysordertype'       => array(
				'title'       => __( 'Order Number Format', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Choose the Order Number Format send to Redsys', 'woocommerce-redsys' ),
				'default'     => 'threepluszeros',
				'options'     => array(),
			),
			'subfix'                => array(
				'title'       => __( 'Add a Sufix', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'If you want to add a subfix to your Order number, add it here.', 'woocommerce-redsys' ),
			),
			'redsyslanguage'        => array(
				'title'       => __( 'Language Gateway', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Choose the language for the Gateway. Not all Banks accept all languages', 'woocommerce-redsys' ),
				'default'     => '001',
				'options'     => array(),
			),
			'wooredsysurlko'        => array(
				'title'       => __( 'Return URL (Redsys Error button)', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'When the user press the return button at Redsys Gateway (Ex: The user type an incorrect credit card), you can redirect the user to My Cart page canceling the order, or you can redirect the user to Checkput page without cancel the order.', 'woocommerce-redsys' ),
				'default'     => 'returncancel',
				'options'     => array(
					'returncancel'   => __( 'Cancel the order and return to My Cart page', 'woocommerce-redsys' ),
					'returnnocancel' => __( 'Don\'t cancel the order and return to Checkout page', 'woocommerce-redsys' ),
				),
			),
			'privateproduct'        => array(
				'title'       => __( 'Private Products', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'description' => __( 'Activate Private Products if you need to create products visible per customer', 'woocommerce-redsys' ),
				'label'       => __( 'Enable Private Products', 'woocommerce-redsys' ),
				'default'     => 'no',
			),
			// *******************************************/
			'test_details'          => array( // Test Settings.
				'title'       => __( 'Test & Debug', 'woocommerce-redsys' ),
				'type'        => 'title',
				'description' => __( 'When you need to perform tests and debug, you can configure everything here. Read what each option is for to configure everything as you need.', 'woocommerce-redsys' ),
			),
			'testmode'              => array(
				'title'       => __( 'Running in test mode', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Running in test mode', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => __( 'Select this option for the initial testing required by your bank, deselect this option once you pass the required test phase and your production environment is active.', 'woocommerce-redsys' ),
			),
			'testurlenv'            => array(
				'title'       => __( 'Test Environment URL', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Select the Redsys test environment URL. SIS-T is the default test environment. SIS-I is an alternative test environment provided by some banks.', 'woocommerce-redsys' ),
				'default'     => 'sis-t',
				'options'     => array(
					'sis-t' => 'https://sis-t.redsys.es:25443 (SIS-T)',
					'sis-i' => 'https://sis-i.redsys.es:25443 (SIS-I)',
				),
			),
			'testshowgateway'       => array(
				'title'       => __( 'Show to this users', 'woocommerce-redsys' ),
				'type'        => 'multiselect',
				'label'       => __( 'Show the gateway in the chcekout when it is in test mode', 'woocommerce-redsys' ),
				'class'       => 'js-woo-show-gateway-test-settings',
				'id'          => 'woocommerce_redsys_showtestforuserid',
				'options'     => $options_show,
				'default'     => '',
				'description' => sprintf( __( 'Select users that will see the gateway when it is in test mode. If no users are selected, will be shown to all users', 'woocommerce-redsys' ) ),
			),
			'testforuser'           => array(
				'title'       => __( 'Running in test mode for a user', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Running in test mode for a user', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => sprintf( __( 'The user selected below will use the terminal in test mode. Other users will continue to use live mode unless you have the "Running in test mode" option checked.', 'woocommerce-redsys' ) ),
			),
			'testforuserid'         => array(
				'title'       => __( 'Users', 'woocommerce-redsys' ),
				'type'        => 'multiselect',
				'label'       => __( 'Users running in test mode', 'woocommerce-redsys' ),
				'class'       => 'js-woo-allowed-users-settings',
				'id'          => 'woocommerce_redsys_testforuserid',
				'options'     => $options,
				'default'     => '',
				'description' => sprintf( __( 'Select users running in test mode', 'woocommerce-redsys' ) ),
			),
			'debug'                 => array(
				'title'       => __( 'Debug Log', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable logging', 'woocommerce-redsys' ),
				'default'     => 'yes',
				'description' => __( 'Log Servired/RedSys events, such as notifications requests, inside <code>WooCommerce > Status > Logs</code> (search for logs named "redsys").', 'woocommerce-redsys' ),
			),
		);

		$redsyslanguages = WCRed()->get_redsys_languages();
		foreach ( $redsyslanguages as $redsyslanguage => $valor ) {
			$this->form_fields['redsyslanguage']['options'][ $redsyslanguage ] = $valor;
		}

		$redsyordertypes = WCRed()->get_orders_number_type();
		foreach ( $redsyordertypes as $redsyordertype => $valor ) {
			$this->form_fields['redsysordertype']['options'][ $redsyordertype ] = $valor;
		}
	}

	/**
	 * Declare payment gateway features.
	 *
	 * @return array
	 */
	public function get_payment_gateway_features() {
		return function_exists( 'redsys_get_agentic_features' ) ? redsys_get_agentic_features() : array();
	}

	/**
	 * Agentic provider identifier.
	 *
	 * @return string
	 */
	public function get_agentic_commerce_provider() {
		return 'redsys';
	}

	/**
	 * Agentic supported payment methods.
	 *
	 * @return array
	 */
	public function get_agentic_commerce_payment_methods() {
		return array( 'card' );
	}

	/**
	 * Add colum
	 *
	 * @param array $columns Colums.
	 */
	public function anadir_column( $columns ) {
		$new_columns           = array();
		$new_columns['redsys'] = __( 'Type', 'woocommerce-redsys' );
		foreach ( $columns as $column => $valor ) {
			$new_columns[ $column ] = $valor;
		}
		return $new_columns;
	}
	/**
	 * Add colum to methods.
	 *
	 * @param array $method Method.
	 */
	public function anadir_column_content( $method ) {

		$url      = $method['actions']['delete']['url'];
		$clean    = wp_parse_url( $url, PHP_URL_PATH );
		$token_id = basename( $clean );
		$token    = WC_Payment_Tokens::get( $token_id );
		if ( $token ) {
			$tonen_num  = $token->get_token();
			$token_type = WCRed()->get_token_type( $token->get_id() );

			if ( 'C' === $token_type ) {
				$token_type_name = __( 'Pay with 1click', 'woocommerce-redsys' );
			} elseif ( 'R' === $token_type ) {
				$token_type_name = __( 'Subscription', 'woocommerce-redsys' );
			} else {
				$token_type_name = '-';
			}
		}
		echo esc_html( $token_type_name );
	}
	/**
	 * Check ayment_method.
	 */
	public function check_payment_method() {

		$payment_method = $this->payment_method;
		if ( 'cart' === $payment_method || ! $payment_method ) {
			$payment_method = 'T';
		} else {
			$payment_method = '';
		}
		return esc_html( $payment_method );
	}
	/**
	 * Redirect to thankyou page.
	 *
	 * @param int $order_id Order ID.
	 */
	public function thankyou_redirect( $order_id ) {

		$transient = WCRed()->get_redsys_transient( $order_id . '_iframe' );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '  $transient = WCRed()->get_redsys_transient( $order_id . "_iframe" );' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '$transient: ' . $transient );
		}
		if ( 'yes' === $transient ) {
			WCRed()->delete_redsys_transient( $order_id . '_iframe' );
			$order      = WCRed()->get_order( $order_id );
			$return_url = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '  URL a redirigir por iFrame  ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '$actual_link: ' . $return_url );
			}
			echo '<script>window.top.location.href = "' . esc_url( $return_url ) . '"</script>';
			exit();
		}
	}
	/**
	 * Check if user is in test mode.
	 *
	 * @param int $userid User ID.
	 */
	public function check_user_test_mode( $userid ) {

		$usertest_active = $this->testforuser;
		$selections      = (array) WCRed()->get_redsys_option( 'testforuserid', 'redsys' );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '     Checking user test       ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( 'yes' === $usertest_active ) {
			if ( ! empty( $selections ) ) {
				foreach ( $selections as $user_id ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '   Checking user ' . $userid );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '  User in forach ' . $user_id );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( (string) $user_id === (string) $userid ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '/****************************/' );
							WCRed()->log( 'redsys', '   Checking user test TRUE    ' );
							WCRed()->log( 'redsys', '/****************************/' );
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '/********************************************/' );
							WCRed()->log( 'redsys', '  User ' . $userid . ' is equal to ' . $user_id );
							WCRed()->log( 'redsys', '/********************************************/' );
							WCRed()->log( 'redsys', ' ' );
						}
						return true;
					}
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '  Checking user test continue ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}
					continue;
				}
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '  Checking user test FALSE    ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				return false;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '  Checking user test FALSE    ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				return false;
			}
		} else {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '     User test Disabled.      ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			return false;
		}
	}

		/**
		 * Determine if current flow should use test mode for a given user.
		 *
		 * @param int|false $user_id User ID.
		 * @return bool
		 */
	protected function is_test_mode_for_user( $user_id = false ) {
		if ( 'yes' === $this->testmode ) {
			return true;
		}
		return (bool) $this->check_user_test_mode( $user_id );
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
	 * Return Redsys REST client ready to use.
	 *
	 * @return Redsys_REST_Client
	 */
	protected function get_rest_client_instance() {
		if ( null !== $this->rest_client ) {
			return $this->rest_client;
		}

		$this->rest_client = new Redsys_REST_Client(
			array(
				'debug'      => ( 'yes' === $this->debug ),
				'log_source' => 'redsys',
			)
		);

		return $this->rest_client;
	}

	/**
	 * Helper para enviar trataPeticionREST y devolver datos decodificados.
	 *
	 * @param array  $merchant_params Parámetros DS_MERCHANT*.
	 * @param string $secretsha256    Clave sha256.
	 * @param bool   $test_mode       Modo test.
	 * @param string $endpoint        Endpoint opcional (por defecto trataPeticionREST).
	 * @param string $label           Etiqueta para logs de depuración.
	 *
	 * @return array|\WP_Error
	 */
	protected function send_rest_authorization( $merchant_params, $secretsha256, $test_mode, $endpoint = '', $label = '' ) {
		$rest_client = $this->get_rest_client_instance();

		// Remove empty optional fields to avoid signing empty values.
		foreach ( $merchant_params as $key => $value ) {
			if ( '' === $value || null === $value ) {
				unset( $merchant_params[ $key ] );
			}
		}

		if ( empty( $endpoint ) ) {
			$endpoint = $rest_client->get_endpoint( $test_mode );
		}

		if ( 'yes' === $this->debug ) {
			$this->log_step( $label ? $label : 'REST trataPeticion' );
			WCRed()->log( 'redsys', 'REST payload: ' . print_r( $merchant_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		$payload  = $rest_client->build_signed_payload( $merchant_params, $secretsha256 );
		$response = $rest_client->send_request(
			$payload,
			$test_mode,
			array(
				'endpoint' => $endpoint,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$validated = $rest_client->decode_and_validate_response( $response['decoded_body'], $secretsha256 );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		// Redsys REST error responses contain errorCode but empty params.
		if ( ! empty( $validated['error'] ) && ! empty( $validated['errorCode'] ) ) {
			return new \WP_Error(
				'redsys_error_code',
				/* translators: %s: Redsys error code */
				sprintf( __( 'Redsys REST error code: %s', 'woocommerce-redsys' ), $validated['errorCode'] ),
				array(
					'errorCode' => $validated['errorCode'],
				)
			);
		}

		if ( ! empty( $validated['params'] ) ) {
			return $validated['params'];
		}

		return new \WP_Error( 'redsys_payment_failed', __( 'Invalid response from Redsys REST.', 'woocommerce-redsys' ) );
	}

	/**
	 * Log helper to mark steps in debug.
	 *
	 * @param string $title Title to log.
	 */
	protected function log_step( $title ) {
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' . $title . ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}
	}

	/**
	 * Get Redsys URL Gateway
	 *
	 * @param  string $user_id User ID.
	 * @param  string $type    Type.
	 * @return string
	 */
	public function get_redsys_url_gateway( $user_id, $type = 'rd' ) {

		if ( 'yes' === $this->testmode ) {
			if ( 'rd' === $type ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '          URL Test RD         ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$url = $this->testurl;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '          URL Test WS         ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$url = $this->testurlws;
			}
		} else {
			$user_test = $this->check_user_test_mode( $user_id );
			if ( $user_test ) {
				if ( 'rd' === $type ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '          URL Test RD         ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}
					$url = $this->testurl;
				} else {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '          URL Test WS         ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}
					$url = $this->testurlws;
				}
			} elseif ( 'rd' === $type ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '          URL Live RD         ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
					$url = $this->liveurl;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '          URL Live WS         ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$url = $this->liveurlws;
			}
		}
		return $url;
	}
	/**
	 * Get Redsys URL Gateway (static wrapper).
	 *
	 * Static method for use when no instance is available.
	 * Delegates to the instance method get_redsys_url_gateway().
	 *
	 * @param  string $user_id User ID.
	 * @param  string $type    Type ('rd' for redirect, 'ws' for webservice).
	 * @return string
	 */
	public static function get_redsys_url_gateway_p( $user_id, $type = 'rd' ) {
		$redsys = new WC_Gateway_Redsys();
		return $redsys->get_redsys_url_gateway( $user_id, $type );
	}
	/**
	 * Get Redsys SHA256
	 *
	 * @param  string $user_id User ID.
	 * @return string
	 */
	public function get_redsys_sha256( $user_id ) {

		if ( 'yes' === $this->testmode ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '         SHA256 Test.         ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			$customtestsha256 = $this->customtestsha256;
			if ( ! empty( $customtestsha256 ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '      SHA256 Test Custom.     ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$sha256 = $customtestsha256;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '     SHA256 Test Standard.    ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$sha256 = $this->testsha256;
			}
		} else {
			$user_test = $this->check_user_test_mode( $user_id );
			if ( $user_test ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '      USER SHA256 Test.       ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$customtestsha256 = mb_convert_encoding( $this->customtestsha256, 'ISO-8859-1', 'UTF-8' );
				if ( ! empty( $customtestsha256 ) ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '      SHA256 Test Custom.     ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}
					$sha256 = $customtestsha256;
				} else {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '     SHA256 Test Standard.    ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}
					$sha256 = mb_convert_encoding( $this->testsha256, 'ISO-8859-1', 'UTF-8' );
				}
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '     USER SHA256 NOT Test.    ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$sha256 = mb_convert_encoding( $this->secretsha256, 'ISO-8859-1', 'UTF-8' );
			}
		}
		return $sha256;
	}
	/**
	 * Get redsys Args for passing to PP
	 *
	 * @param  WC_Order $order Order object.
	 * @return array
	 */
	public function get_redsys_args( $order ) {

		$customer_token      = '';
		$customer_token_c    = WCRed()->get_redsys_users_token( 'C' );
		$customer_token_r    = WCRed()->get_redsys_users_token( 'R' );
		$customer_token_c_id = WCRed()->get_redsys_users_token( 'C', 'id' );
		$customer_token_r_id = WCRed()->get_redsys_users_token( 'R', 'id' );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '     Making redsys_args       ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}
		$order_id         = $order->get_id();
		$currency_codes   = WCRed()->get_currencies();
		$transaction_id2  = WCRed()->prepare_order_number( $order_id, 'redsys' );
		$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$transaction_id2: ' . $transaction_id2 );
			WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
			WCRed()->log( 'redsys', ' ' );
		}
		if ( WCRed()->order_needs_preauth( $order_id ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'IS Preauthorization' );
			}
			$transaction_type = '1';
		} else {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'IS NOT Preauthorization' );
			}
			$transaction_type = '0';
		}

		if ( class_exists( 'SitePress' ) ) {
			$gatewaylanguage = WCRed()->get_lang_code( ICL_LANGUAGE_CODE );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'Using WPML' );
				WCRed()->log( 'redsys', 'The ICL_LANGUAGE_CODE is: ' . ICL_LANGUAGE_CODE );
				WCRed()->log( 'redsys', ' ' );
			}
		} elseif ( $this->redsyslanguage ) {
			$gatewaylanguage = $this->redsyslanguage;
		} else {
			$gatewaylanguage = '001';
		}
		if ( $this->wooredsysurlko ) {
			if ( 'returncancel' === $this->wooredsysurlko ) {
				$returnfromredsys = $order->get_cancel_order_url();
			} else {
				$returnfromredsys = wc_get_checkout_url();
			}
		} else {
			$returnfromredsys = $order->get_cancel_order_url();
		}
		if ( 'yes' === $this->useterminal2 ) {
			$toamount  = number_format( $this->toamount, 2, '', '' );
			$terminal  = $this->terminal;
			$terminal2 = $this->terminal2;
			if ( $order_total_sign <= $toamount ) {
				$ds_merchant_terminal = $terminal2;
			} else {
				$ds_merchant_terminal = $terminal;
			}
		} else {
			$ds_merchant_terminal = $this->terminal;
		}

		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}

		$psd2 = WCPSD2()->get_acctinfo( $order );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$psd2: ' . $psd2 );
		}
		$customer_token_r    = WCRed()->get_redsys_users_token( 'R' );
		$customer_token_c    = WCRed()->get_redsys_users_token( 'C' );
		$customer_token_r_id = WCRed()->get_redsys_users_token( 'R', 'id' );
		$customer_token_c_id = WCRed()->get_redsys_users_token( 'C', 'id' );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$customer_token: ' . $customer_token );
			WCRed()->log( 'redsys', '$customer_token_r: ' . $customer_token_r );
			WCRed()->log( 'redsys', '$customer_token_c: ' . $customer_token_c );
		}
		$customer_token = WCRed()->get_redsys_users_token();

		$redsys_data_send = array();

		$currency            = $currency_codes[ get_woocommerce_currency() ];
		$user_id             = $order->get_customer_id();
		$secretsha256        = $this->get_redsys_sha256( $user_id );
		$customer            = $this->customer;
		$url_ok              = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
		$product_description = WCRed()->product_description( $order, 'redsys' );
		$merchant_name       = $this->commercename;

		$redsys_data_send = array(
			'order_total_sign'    => $order_total_sign,
			'transaction_id2'     => (string) $transaction_id2,
			'transaction_type'    => $transaction_type,
			'DSMerchantTerminal'  => $ds_merchant_terminal,
			'final_notify_url'    => $final_notify_url,
			'returnfromredsys'    => $returnfromredsys,
			'gatewaylanguage'     => $gatewaylanguage,
			'currency'            => $currency,
			'secretsha256'        => $secretsha256,
			'customer'            => $customer,
			'url_ok'              => $url_ok,
			'product_description' => $product_description,
			'merchant_name'       => $merchant_name,
			'testmode'            => ( 'yes' === $this->testmode || $this->check_user_test_mode( $user_id ) ) ? 'yes' : 'no',
		);

		$redsys_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'redsys_modify_data_to_send', $redsys_data_send, $order_id, 'redsys', 'yes' === $this->debug );

		$secretsha256     = $redsys_data_send['secretsha256'];
		$merchan_name     = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$merchant_lastnme = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );
		$billing_email    = $order->get_billing_email();

		// redsys Args.
		$ds_merchant_direct_payment = '';
		$mi_obj                     = new WooRedsysAPI();
		$mi_obj->set_parameter( 'DS_MERCHANT_AMOUNT', $redsys_data_send['order_total_sign'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_ORDER', $redsys_data_send['transaction_id2'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $redsys_data_send['customer'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_CURRENCY', $redsys_data_send['currency'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $redsys_data_send['transaction_type'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_TERMINAL', $redsys_data_send['DSMerchantTerminal'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTURL', WCRed()->check_url( $redsys_data_send['final_notify_url'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLOK', WCRed()->check_url( $redsys_data_send['url_ok'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLKO', WCRed()->check_url( $redsys_data_send['returnfromredsys'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_CONSUMERLANGUAGE', $redsys_data_send['gatewaylanguage'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', WCRed()->clean_data( $redsys_data_send['product_description'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $redsys_data_send['merchant_name'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_TITULAR', WCRed()->clean_data( $merchan_name ) . ' ' . WCRed()->clean_data( $merchant_lastnme ) );
		if ( ! empty( $billing_email ) && 'yes' === get_option( 'redsys_send_email_titular', 'no' ) ) {
			$mi_obj->set_parameter( 'DS_MERCHANT_EMAIL_TITULAR', $billing_email );
		}

		// [T = Pago con Tarjeta + iupay , R = Pago por Transferencia, D = Domiciliacion, C = Sólo Tarjeta (mostrará sólo el formulario para datos de tarjeta)] por defecto es T
		if ( 'T' === $this->redsysdirectdeb || empty( $this->redsysdirectdeb ) ) { // No se puede ofrecer domiciliación y tarjeta con pago por referencia a la vez.
			if ( WCRed()->order_contains_subscription( $order_id ) ) {
				if ( WCRed()->order_contains_subscription( $order_id ) && 'yes' !== $this->subsusetokensdisable ) {
					if ( ! $customer_token_r ) {
						$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '0' );
						$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', 'REQUIRED' );
						if ( ! empty( $this->merchantgroup ) ) {
							$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $this->merchantgroup );
						}
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'S' );
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'R' );
						$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
						WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'S' );
						$ds_merchant_data = 'no';
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: 0' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: REQUIRED' );
							if ( ! empty( $this->merchantgroup ) ) {
								WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: ' . $this->merchantgroup );
							} else {
								WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: There is no DS_MERCHANT_GROUP defined' );
							}
							WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
							WCRed()->log( 'redsys', '/***************************************************************/' );
							WCRed()->log( 'redsys', ' PSD2 Activado. Enviamos todo lo necesario según nueva normativa ' );
							WCRed()->log( 'redsys', '/***************************************************************/' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: S' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: R' );
							WCRed()->log( 'redsys', 'Ds_Merchant_EMV3DS: ' . $psd2 );
						}
					} else {
						$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '1' );
						$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', $customer_token_r );
						$txnid = WCRed()->get_txnid( $customer_token_r_id );
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'N' );
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'R' );
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_TXNID', $txnid );
						WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'N' );
						if ( ! empty( $this->merchantgroup ) ) {
							$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $this->merchantgroup );
						}
						$mi_obj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', $this->get_directpayment_value() );
						$ds_merchant_data           = 'yes';
						$ds_merchant_direct_payment = $this->get_directpayment_value();
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: ' . $customer_token_r );
							WCRed()->log( 'redsys', 'DS_MERCHANT_DIRECTPAYMENT: ' . $ds_merchant_direct_payment );
							WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: N' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: R' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TXNID: ' . $txnid );
						}
					}
				}
			} elseif ( 'yes' === $this->usetokens ) {
				// Pago con 1 clic activo.
				if ( ! $customer_token_c ) {
					$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '0' );
					$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', 'REQUIRED' );
					if ( ! empty( $this->merchantgroup ) ) {
						$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $this->merchantgroup );
					}
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'N' );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'C' );
					$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
					WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'N' );
					$ds_merchant_data = 'no';
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: 0' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: REQUIRED' );
						if ( ! empty( $this->merchantgroup ) ) {
							WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: ' . $this->merchantgroup );
						} else {
							WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: There is no DS_MERCHANT_GROUP defined' );
						}
						WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
						WCRed()->log( 'redsys', '/***************************************************************/' );
						WCRed()->log( 'redsys', ' PSD2 Activado. Enviamos todo lo necesario según nueva normativa ' );
						WCRed()->log( 'redsys', '/***************************************************************/' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: N' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: C' );
						WCRed()->log( 'redsys', 'Ds_Merchant_EMV3DS: ' . $psd2 );
					}
				} else {
					$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '1' );
					$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', $customer_token_c );
					$txnid = WCRed()->get_txnid( $customer_token_c_id );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'N' );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'C' );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_TXNID', $txnid );
					WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'N' );
					if ( ! empty( $this->merchantgroup ) ) {
						$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $this->merchantgroup );
					}
										$mi_obj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', $this->get_directpayment_value() );
										$ds_merchant_data           = 'yes';
										$ds_merchant_direct_payment = $this->get_directpayment_value();
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: ' . $customer_token_c );
						WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: N' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: C' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TXNID: ' . $txnid );
					}
				}
				if ( ! empty( $this->merchantgroup ) ) {
					$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $this->merchantgroup );
				}
								$mi_obj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', $this->get_directpayment_value() );
								$ds_merchant_data           = 'yes';
								$ds_merchant_direct_payment = $this->get_directpayment_value();
			}
		} elseif ( 'TD' === $this->redsysdirectdeb ) {
			if ( 'T' === $this->check_payment_method() ) {
				$mi_obj->set_parameter( 'DS_MERCHANT_PAYMETHODS', 'T' );
			}
			$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
		} else {
			if ( 'T' === $this->check_payment_method() ) {
				$mi_obj->set_parameter( 'DS_MERCHANT_PAYMETHODS', 'T' );
			}
			$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
		}

		$version = 'HMAC_SHA256_V1';
		// Se generan los parámetros de la petición.
		$request      = '';
		$params       = $mi_obj->create_merchant_parameters();
		$signature    = $mi_obj->create_merchant_signature( $secretsha256 );
		$order_id_set = $redsys_data_send['transaction_id2'];
		WCRed()->set_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id_set ), $secretsha256, 3600 );
		$redsys_args = array(
			'Ds_SignatureVersion'   => $version,
			'Ds_MerchantParameters' => $params,
			'Ds_Signature'          => $signature,
		);
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', 'Generating payment form for order ' . $order->get_order_number() . '. Sent data: ' . print_r( $redsys_args, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', 'Helping to understand the encrypted code: ' );
			WCRed()->log( 'redsys', 'set_transient: ' . WCRed()->mask_secret( WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id_set ) ) ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_AMOUNT: ' . $redsys_data_send['order_total_sign'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_ORDER: ' . $redsys_data_send['transaction_id2'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTCODE: ' . $redsys_data_send['customer'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_CURRENCY: ' . $redsys_data_send['currency'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $redsys_data_send['transaction_type'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_TERMINAL: ' . $redsys_data_send['DSMerchantTerminal'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTURL: ' . WCRed()->check_url( $redsys_data_send['final_notify_url'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_URLOK: ' . WCRed()->check_url( $redsys_data_send['url_ok'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_URLKO: ' . WCRed()->check_url( $redsys_data_send['returnfromredsys'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_CONSUMERLANGUAGE: ' . $redsys_data_send['gatewaylanguage'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $redsys_data_send['product_description'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTNAME: ' . $redsys_data_send['merchant_name'] );
			WCRed()->log( 'redsys', 'SECRETSHA256: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_TITULAR: ' . WCRed()->clean_data( $merchan_name ) . ' ' . WCRed()->clean_data( $merchant_lastnme ) );
			if ( ! empty( $billing_email ) ) {
				WCRed()->log( 'redsys', 'DS_MERCHANT_EMAIL_TITULAR: ' . $billing_email );
			}
			WCRed()->log( 'redsys', 'Ds_Merchant_EMV3DS: ' . $psd2 );
			if ( ! empty( $customer_token ) && ( 'yes' === $this->usetokens ) ) {
				WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: ' . $customer_token );
				WCRed()->log( 'redsys', 'DS_MERCHANT_DIRECTPAYMENT: ' . $ds_merchant_direct_payment );
				WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
			} elseif ( empty( $customer_token ) && ( 'yes' === $this->usetokens ) ) {
				WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: REQUIRED (Se está pidiendo el token en esta transacción)' );
				if ( ! empty( $this->merchantgroup ) ) {
					WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: ' . $this->merchantgroup );
				} else {
					WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: There is no DS_MERCHANT_GROUP defined' );
				}
				WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
			}
			if ( 'T' !== $this->redsysdirectdeb ) {
				WCRed()->log( 'redsys', 'DS_MERCHANT_PAYMETHODS: ' . $this->check_payment_method() . ' ( T = Pago con Tarjeta, D = Domiciliación, TD = Tarjeta + Domiciliación )' );
			}
			WCRed()->log( 'redsys', ' ' );
		}
		return $redsys_args;
	}
	/**
	 * Get Redsys Args for passing to TPV
	 *
	 * @param  WC_Order $order Order object.
	 *
	 * @return array
	 */
	public function get_redsys_args_p( $order ) {

		$redsys   = new WC_Gateway_Redsys();
		$order_id = $order->get_id();

		if ( isset( $_SERVER['HTTP_REFERER'] ) ) {
			$referer  = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST );
			$site_url = wp_parse_url( get_site_url(), PHP_URL_HOST );

			if ( $referer !== $site_url ) {
				if ( 'yes' === $redsys->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '      Wrong referer         ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '   Redirecting to Checkout    ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$checkout_url = wc_get_checkout_url();
				wp_safe_redirect( $checkout_url, 301 );
				exit();
			}
			if ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '      Correct referer         ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
		}
		$customer_token   = '';
		$customer_token_c = '';
		$customer_token_r = '';

		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '     Making redsys_args_p      ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( WCRed()->is_payment_method_change_order( $order_id ) ) {
			if ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  Is Updating Subscription Payment Method ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			$subscription     = true;
			$order_total_sign = WCRed()->redsys_amount_format( 0 );
		} else {
			$subscription     = false;
			$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		}
		$currency_codes  = WCRed()->get_currencies();
		$transaction_id2 = WCRed()->prepare_order_number( $order_id, 'redsys' );
		$save_token      = WCRed()->get_redsys_transient( $order_id . '_redsys_save_token' );
		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$transaction_id2: ' . $transaction_id2 );
			WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
			WCRed()->log( 'redsys', '$save_token: ' . $save_token );
			WCRed()->log( 'redsys', ' ' );
		}
		if ( WCRed()->order_needs_preauth( $order_id ) ) {
			if ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', 'IS Preauthorization' );
			}
			$transaction_type = '1';
		} else {
			if ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', 'IS NOT Preauthorization' );

			}
			$transaction_type = '0';
		}

		if ( class_exists( 'SitePress' ) ) {
			$gatewaylanguage = WCRed()->get_lang_code( ICL_LANGUAGE_CODE );
			if ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'Using WPML' );
				WCRed()->log( 'redsys', 'The ICL_LANGUAGE_CODE is: ' . ICL_LANGUAGE_CODE );
				WCRed()->log( 'redsys', ' ' );
			}
		} elseif ( $redsys->redsyslanguage ) {
			$gatewaylanguage = $redsys->redsyslanguage;
		} else {
			$gatewaylanguage = '001';
		}

		if ( 'yes' === $redsys->not_use_https ) {
			$final_notify_url = $redsys->notify_url_not_https;
		} else {
			$final_notify_url = $redsys->notify_url;
		}

		if ( $redsys->wooredsysurlko ) {
			if ( 'returncancel' === $redsys->wooredsysurlko ) {
				if ( 'iframe' === $redsys->usebrowserreceipt ) {
					$returnfromredsys = $final_notify_url . '&order_id=' . $order->get_id() . '&redsys-step=cancel';
				} else {
					if ( ! $order && $order_id ) {
						$order = wc_get_order( $order_id );
					}
					$returnfromredsys = $order->get_cancel_order_url();
				}
			} elseif ( 'iframe' === $redsys->usebrowserreceipt ) {
					$returnfromredsys = $final_notify_url . '&order_id=' . $order->get_id() . '&redsys-step=cancel';
			} else {
				$returnfromredsys = wc_get_checkout_url();
			}
		} elseif ( 'iframe' === $redsys->usebrowserreceipt ) {
				$returnfromredsys = $final_notify_url . '&order_id=' . $order->get_id() . '&redsys-step=cancel';
		} else {
			$returnfromredsys = $order->get_cancel_order_url();
		}
		if ( 'yes' === $redsys->useterminal2 ) {
			$toamount  = number_format( $redsys->toamount, 2, '', '' );
			$terminal  = $redsys->terminal;
			$terminal2 = $redsys->terminal2;
			if ( $order_total_sign <= $toamount ) {
				$ds_merchant_terminal = $terminal2;
			} else {
				$ds_merchant_terminal = $terminal;
			}
		} else {
			$ds_merchant_terminal = $redsys->terminal;
		}
		// Esta.
		if ( function_exists( 'wcs_is_subscription' ) ) {
			if ( wcs_is_subscription( $order_id ) ) {
				$subscription_id = $order_id;
				$psd2            = WCPSD2()->get_acctinfo_subscription( $subscription_id );
				$subscription    = wcs_get_subscription( $subscription_id );
			} else {
				$psd2 = WCPSD2()->get_acctinfo( $order );
			}
		} else {
			$psd2 = WCPSD2()->get_acctinfo( $order );
		}
		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', '$psd2: ' . $psd2 );
		}
		$customer_token_r    = '';
		$customer_token_c    = '';
		$customer_token_r_id = '';
		$customer_token_c_id = '';
		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', '$customer_token: ' . $customer_token );
			WCRed()->log( 'redsys', '$customer_token_r: ' . $customer_token_r );
			WCRed()->log( 'redsys', '$customer_token_c: ' . $customer_token_c );
		}

		$customer_token = WCRed()->get_redsys_transient( $order_id . '_redsys_use_token' );
		$token_type     = WCRed()->get_redsys_transient( $order_id . '_redsys_token_type' );

		// Resolve the selected token (id -> identifier) when coming from shortcode/checkout.
		if ( 'no' !== $customer_token && ! empty( $token_type ) ) {
			if ( function_exists( 'wc_get_payment_token' ) ) {
				$token_obj = wc_get_payment_token( $customer_token );
			} else {
				$token_obj = WC_Payment_Tokens::get( $customer_token );
			}
			if ( $token_obj && 'redsys' === $token_obj->get_gateway_id() ) {
				if ( 'R' === $token_type ) {
					$customer_token_r    = $token_obj->get_token();
					$customer_token_r_id = $token_obj->get_id();
				} elseif ( 'C' === $token_type ) {
					$customer_token_c    = $token_obj->get_token();
					$customer_token_c_id = $token_obj->get_id();
				}
			}
		}

		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', '$customer_token (transient): ' . $customer_token );
			WCRed()->log( 'redsys', '$token_type: ' . $token_type );
			WCRed()->log( 'redsys', '$customer_token_r: ' . ( $customer_token_r ? $customer_token_r : 'FALSE' ) );
			WCRed()->log( 'redsys', '$customer_token_r_id: ' . ( $customer_token_r_id ? $customer_token_r_id : 'FALSE' ) );
			WCRed()->log( 'redsys', '$customer_token_c: ' . ( $customer_token_c ? $customer_token_c : 'FALSE' ) );
			WCRed()->log( 'redsys', '$customer_token_c_id: ' . ( $customer_token_c_id ? $customer_token_c_id : 'FALSE' ) );
		}

		$redsys_data_send = array();
		$currency         = $currency_codes[ get_woocommerce_currency() ];
		$user_id          = $order->get_customer_id();
		$secretsha256     = $redsys->get_redsys_sha256( $user_id );
		$customer         = $redsys->customer;
		if ( 'iframe' === $redsys->usebrowserreceipt ) {
			$url_ok = add_query_arg(
				array(
					'redsys-iframe'  => 'yes',
					'order_id'       => $order->get_id(),
					'utm_nooverride' => '1',
				),
				$final_notify_url
			);
		} else {
			$url_ok = add_query_arg( 'utm_nooverride', '1', $redsys->get_return_url( $order ) );
		}
		$url_ok_transient = add_query_arg( 'utm_nooverride', '1', $redsys->get_return_url( $order ) );
		WCRed()->set_redsys_transient( $order_id . '_redsys_url_ok', $url_ok_transient, 300 * MINUTE_IN_SECONDS );
		$product_description = WCRed()->product_description( $order, 'redsys' );
		$merchant_name       = $redsys->commercename;

		$redsys_data_send = array(
			'order_total_sign'    => $order_total_sign,
			'transaction_id2'     => (string) $transaction_id2,
			'transaction_type'    => $transaction_type,
			'DSMerchantTerminal'  => $ds_merchant_terminal,
			'final_notify_url'    => $final_notify_url,
			'returnfromredsys'    => $returnfromredsys,
			'gatewaylanguage'     => $gatewaylanguage,
			'currency'            => $currency,
			'secretsha256'        => $secretsha256,
			'customer'            => $customer,
			'url_ok'              => $url_ok,
			'product_description' => $product_description,
			'merchant_name'       => $merchant_name,
			'testmode'            => ( 'yes' === $redsys->testmode || $redsys->check_user_test_mode( $user_id ) ) ? 'yes' : 'no',
		);

		$redsys_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'redsys_modify_data_to_send', $redsys_data_send, $order_id, 'redsys', 'yes' === $redsys->debug );

		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', '$redsys_data_send: ' . print_r( $redsys_data_send, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		$secretsha256     = $redsys_data_send['secretsha256'];
		$merchan_name     = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$merchant_lastnme = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );
		$order_total_sign = $redsys_data_send['order_total_sign'];

		// redsys Args.
		$mi_obj = new WooRedsysAPI();
		$mi_obj->set_parameter( 'DS_MERCHANT_AMOUNT', $redsys_data_send['order_total_sign'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_ORDER', $redsys_data_send['transaction_id2'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $redsys_data_send['customer'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_CURRENCY', $redsys_data_send['currency'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $redsys_data_send['transaction_type'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_TERMINAL', $redsys_data_send['DSMerchantTerminal'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTURL', WCRed()->check_url( $redsys_data_send['final_notify_url'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLOK', WCRed()->check_url( $redsys_data_send['url_ok'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLKO', WCRed()->check_url( $redsys_data_send['returnfromredsys'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_CONSUMERLANGUAGE', $redsys_data_send['gatewaylanguage'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', WCRed()->clean_data( $redsys_data_send['product_description'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $redsys_data_send['merchant_name'] );
		if ( 'T' === $redsys->check_payment_method() ) {
			$mi_obj->set_parameter( 'DS_MERCHANT_PAYMETHODS', 'T' );
		}
		$order_id = WCRed()->clean_order_number( $redsys_data_send['transaction_id2'] );
		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', 'get_redsys_args_p: fase 1' );
			WCRed()->log( 'redsys', 'DS_MERCHANT_AMOUNT: ' . $redsys_data_send['order_total_sign'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_ORDER: ' . $redsys_data_send['transaction_id2'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTCODE: ' . $redsys_data_send['customer'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_CURRENCY: ' . $redsys_data_send['currency'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $redsys_data_send['transaction_type'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_TERMINAL: ' . $redsys_data_send['DSMerchantTerminal'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTURL: ' . WCRed()->check_url( $redsys_data_send['final_notify_url'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_URLOK: ' . WCRed()->check_url( $redsys_data_send['url_ok'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_URLKO: ' . WCRed()->check_url( $redsys_data_send['returnfromredsys'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_CONSUMERLANGUAGE: ' . $redsys_data_send['gatewaylanguage'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $redsys_data_send['product_description'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTNAME: ' . $redsys_data_send['merchant_name'] );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( 'yes' === $redsys->traactive && $order_total_sign > 3000 && $order_total_sign <= ( 100 * (int) $redsys->traamount ) ) {
			if ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'Using TRA' );
				WCRed()->log( 'redsys', ' ' );
			}
			$mi_obj->set_parameter( 'DS_MERCHANT_EXCEP_SCA', 'TRA' );
		} elseif ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'NOT Using TRA' );
				WCRed()->log( 'redsys', ' ' );
		}
		if ( $order_total_sign <= 3000 && 'yes' === $redsys->lwvactive ) {
			if ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'Using LWV' );
				WCRed()->log( 'redsys', ' ' );
			}
			$mi_obj->set_parameter( 'DS_MERCHANT_EXCEP_SCA', 'LWV' );
		} elseif ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'NOT Using LWV' );
				WCRed()->log( 'redsys', ' ' );
		}
		$mi_obj->set_parameter( 'DS_MERCHANT_TITULAR', WCRed()->clean_data( $merchan_name ) . ' ' . WCRed()->clean_data( $merchant_lastnme ) );
		$billing_email = WCRed()->get_order_meta( $order_id, '_billing_email', true );
		if ( ! empty( $billing_email ) && 'yes' === get_option( 'redsys_send_email_titular', 'no' ) ) {
			$mi_obj->set_parameter( 'DS_MERCHANT_EMAIL_TITULAR', $billing_email );
		}

		// [T = Pago con Tarjeta + iupay , R = Pago por Transferencia, D = Domiciliacion, C = Sólo Tarjeta (mostrará sólo el formulario para datos de tarjeta)] por defecto es T
		$ds_merchant_direct_payment = '';
		if ( 'T' === $redsys->redsysdirectdeb || empty( $redsys->redsysdirectdeb ) ) { // No se puede ofrecer domiciliación y tarjeta con pago por referencia a la vez.
			$order_id = $order->get_id();
			if ( function_exists( 'wcs_is_subscription' ) ) {
				if ( WCRed()->is_payment_method_change_order( $order_id ) ) {
					$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '0' );
					$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', 'REQUIRED' );
					if ( ! empty( $redsys->merchantgroup ) ) {
						$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $redsys->merchantgroup );
					}
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'S' );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'R' );
					$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
					WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'S' );
					$ds_merchant_data = 'no';
					if ( 'yes' === $redsys->debug ) {
						WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: 0' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: REQUIRED' );
						if ( ! empty( $redsys->merchantgroup ) ) {
							WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: ' . $redsys->merchantgroup );
						} else {
							WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: There is no DS_MERCHANT_GROUP defined' );
						}
						WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
						WCRed()->log( 'redsys', '/***************************************************************/' );
						WCRed()->log( 'redsys', ' PSD2 Activado. Enviamos todo lo necesario según nueva normativa ' );
						WCRed()->log( 'redsys', '/***************************************************************/' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: S' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: R' );
						WCRed()->log( 'redsys', 'Ds_Merchant_EMV3DS: ' . $psd2 );
					}
				}
			}
			if ( WCRed()->order_contains_subscription( $order_id ) ) {
				if ( WCRed()->order_contains_subscription( $order_id ) && 'yes' !== $redsys->subsusetokensdisable ) {
					if ( ! $customer_token_r ) {
						$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '0' );
						$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', 'REQUIRED' );
						if ( ! empty( $redsys->merchantgroup ) ) {
							$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $redsys->merchantgroup );
						}
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'S' );
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'R' );
						$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
						WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'S' );
						$ds_merchant_data = 'no';
						if ( 'yes' === $redsys->debug ) {
							WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: 0' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: REQUIRED' );
							if ( ! empty( $redsys->merchantgroup ) ) {
								WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: ' . $redsys->merchantgroup );
							} else {
								WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: There is no DS_MERCHANT_GROUP defined' );
							}
							WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
							WCRed()->log( 'redsys', '/***************************************************************/' );
							WCRed()->log( 'redsys', ' PSD2 Activado. Enviamos todo lo necesario según nueva normativa ' );
							WCRed()->log( 'redsys', '/***************************************************************/' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: S' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: R' );
							WCRed()->log( 'redsys', 'Ds_Merchant_EMV3DS: ' . $psd2 );
						}
					} else {
						$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '1' );
						$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', $customer_token_r );
						$txnid = WCRed()->get_txnid( $customer_token_r_id );
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'N' );
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'R' );
						$mi_obj->set_parameter( 'DS_MERCHANT_COF_TXNID', $txnid );
						WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'N' );
						if ( ! empty( $redsys->merchantgroup ) ) {
							$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $redsys->merchantgroup );
						}
												$mi_obj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', $this->get_directpayment_value() );
												$ds_merchant_data           = 'yes';
												$ds_merchant_direct_payment = $this->get_directpayment_value();
						if ( 'yes' === $redsys->debug ) {
							WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: ' . $customer_token_r );
							WCRed()->log( 'redsys', 'DS_MERCHANT_DIRECTPAYMENT: ' . $ds_merchant_direct_payment );
							WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: N' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: R' );
							WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TXNID: ' . $txnid );
						}
					}
				}
			} elseif ( 'yes' === $redsys->usetokens ) {
				// Pago con 1 clic activo.
				// PSD2 activo.
				if ( ! $customer_token_c && 'yes' === $save_token ) {
					$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '0' );
					$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', 'REQUIRED' );
					if ( ! empty( $redsys->merchantgroup ) ) {
						$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $redsys->merchantgroup );
					}
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'N' );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'C' );
					WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'N' );
					$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
					$ds_merchant_data = 'no';
					if ( 'yes' === $redsys->debug ) {
						WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: 0' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: REQUIRED' );
						if ( ! empty( $redsys->merchantgroup ) ) {
							WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: ' . $redsys->merchantgroup );
						} else {
							WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: There is no DS_MERCHANT_GROUP defined' );
						}
						WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
						WCRed()->log( 'redsys', '/***************************************************************/' );
						WCRed()->log( 'redsys', ' PSD2 Activado. Enviamos todo lo necesario según nueva normativa ' );
						WCRed()->log( 'redsys', '/***************************************************************/' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: N' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: C' );
						WCRed()->log( 'redsys', 'Ds_Merchant_EMV3DS: ' . $psd2 );
					}
				} elseif ( $customer_token_c ) {
					$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '1' );
					$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', $customer_token_c );
					$txnid = WCRed()->get_txnid( $customer_token_c_id );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'N' );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'C' );
					$mi_obj->set_parameter( 'DS_MERCHANT_COF_TXNID', $txnid );
					WCRed()->update_order_meta( $order_id, '_redsys_cof_ini', 'N' );
					if ( ! empty( $redsys->merchantgroup ) ) {
						$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $redsys->merchantgroup );
					}
										$mi_obj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', $this->get_directpayment_value() );
										$ds_merchant_data           = 'yes';
										$ds_merchant_direct_payment = $this->get_directpayment_value();
					if ( 'yes' === $redsys->debug ) {
						WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: ' . $customer_token_c );
						WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_INI: N' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TYPE: C' );
						WCRed()->log( 'redsys', 'DS_MERCHANT_COF_TXNID: ' . $txnid );
					}
				}
				if ( ! empty( $redsys->merchantgroup ) ) {
					$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $redsys->merchantgroup );
				}
				$mi_obj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', $this->get_directpayment_value() );
				$ds_merchant_data           = 'yes';
				$ds_merchant_direct_payment = $this->get_directpayment_value();
			}
		} elseif ( 'TD' === $redsys->redsysdirectdeb ) {
			$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
		} else {
			$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', $psd2 );
		}

		$version = 'HMAC_SHA256_V1';
		// Se generan los parámetros de la petición.
		$request      = '';
		$params       = $mi_obj->create_merchant_parameters();
		$signature    = $mi_obj->create_merchant_signature( $secretsha256 );
		$order_id_set = $redsys_data_send['transaction_id2'];
		WCRed()->set_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id_set ), $secretsha256, 3600 );
		$redsys_args = array(
			'Ds_SignatureVersion'   => $version,
			'Ds_MerchantParameters' => $params,
			'Ds_Signature'          => $signature,
		);
		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', 'Generating payment form for order ' . $order->get_order_number() . '. Sent data: ' . print_r( $redsys_args, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', 'Helping to understand the encrypted code: ' );
			WCRed()->log( 'redsys', 'set_transient: ' . WCRed()->mask_secret( WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id_set ) ) ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_AMOUNT: ' . $redsys_data_send['order_total_sign'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_ORDER: ' . $redsys_data_send['transaction_id2'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTCODE: ' . $redsys_data_send['customer'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_CURRENCY: ' . $redsys_data_send['currency'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $redsys_data_send['transaction_type'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_TERMINAL: ' . $redsys_data_send['DSMerchantTerminal'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTURL: ' . WCRed()->check_url( $redsys_data_send['final_notify_url'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_URLOK: ' . WCRed()->check_url( $redsys_data_send['url_ok'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_URLKO: ' . WCRed()->check_url( $redsys_data_send['returnfromredsys'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_CONSUMERLANGUAGE: ' . $redsys_data_send['gatewaylanguage'] );
			WCRed()->log( 'redsys', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( $redsys_data_send['product_description'] ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_MERCHANTNAME: ' . $redsys_data_send['merchant_name'] );
			WCRed()->log( 'redsys', 'SECRETSHA256: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'redsys', 'DS_MERCHANT_TITULAR: ' . WCRed()->clean_data( $merchan_name ) . ' ' . WCRed()->clean_data( $merchant_lastnme ) );
			if ( ! empty( $billing_email ) ) {
				WCRed()->log( 'redsys', 'DS_MERCHANT_EMAIL_TITULAR: ' . $billing_email );
			}
			WCRed()->log( 'redsys', 'Ds_Merchant_EMV3DS: ' . $psd2 );
			if ( ! empty( $customer_token ) && ( 'yes' === $redsys->usetokens ) ) {
				WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: ' . $customer_token );
				WCRed()->log( 'redsys', 'DS_MERCHANT_DIRECTPAYMENT: ' . $ds_merchant_direct_payment );
				WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
			} elseif ( empty( $customer_token ) && ( 'yes' === $redsys->usetokens ) ) {
				WCRed()->log( 'redsys', 'DS_MERCHANT_IDENTIFIER: REQUIRED (Se está pidiendo el token en esta transacción)' );
				if ( ! empty( $redsys->merchantgroup ) ) {
					WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: ' . $redsys->merchantgroup );
				} else {
					WCRed()->log( 'redsys', 'DS_MERCHANT_GROUP: There is no DS_MERCHANT_GROUP defined' );
				}
				WCRed()->log( 'redsys', 'Ds_Merchant_MerchantData: ' . $ds_merchant_data );
			}
			if ( 'T' !== $redsys->redsysdirectdeb ) {
				if ( 'T' === $this->check_payment_method() ) {
					WCRed()->log( 'redsys', 'DS_MERCHANT_PAYMETHODS: ' . $redsys->check_payment_method() . ' ( T = Pago con Tarjeta, D = Domiciliación, TD = Tarjeta + Domiciliación )' );
				}
			}
			WCRed()->log( 'redsys', ' ' );
		}
		return $redsys_args;
	}
	/**
	 * Get redsys Args for passing Add Method.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function get_redsys_args_add_method( $order_id ) {

		$customer_token   = '';
		$customer_token_c = '';
		$customer_token_r = '';
		$redsys           = new WC_Gateway_Redsys();

		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '     Making redsys_args       ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}
		$currency_codes   = WCRed()->get_currencies();
		$transaction_id2  = $order_id;
		$order_total_sign = '0';
		$token_type       = WCRed()->get_redsys_transient( $order_id . '_token_type' );
		if ( 'yes' === $redsys->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$transaction_id2: ' . $transaction_id2 );
			WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
			WCRed()->log( 'redsys', ' ' );
		}
		$transaction_type = '0';

		if ( class_exists( 'SitePress' ) ) {
			$gatewaylanguage = WCRed()->get_lang_code( ICL_LANGUAGE_CODE );
			if ( 'yes' === $redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'Using WPML' );
				WCRed()->log( 'redsys', 'The ICL_LANGUAGE_CODE is: ' . ICL_LANGUAGE_CODE );
				WCRed()->log( 'redsys', ' ' );
			}
		} elseif ( $redsys->redsyslanguage ) {
			$gatewaylanguage = $redsys->redsyslanguage;
		} else {
			$gatewaylanguage = '001';
		}

		$returnfromredsys     = wc_get_endpoint_url( 'add-payment-method' );
		$ds_merchant_terminal = $redsys->terminal;

		if ( 'yes' === $redsys->not_use_https ) {
			$final_notify_url = $redsys->notify_url_not_https;
		} else {
			$final_notify_url = $redsys->notify_url;
		}
		$redsys_data_send    = array();
		$currency            = $currency_codes[ get_woocommerce_currency() ];
		$user_id             = WCRed()->get_redsys_transient( $order_id );
		$secretsha256        = $redsys->get_redsys_sha256( $user_id );
		$customer            = $redsys->customer;
		$url_ok              = WCRed()->check_url( wc_get_endpoint_url( 'payment-methods', '', get_permalink( get_option( 'woocommerce_myaccount_page_id' ) ) ) );
		$product_description = __( 'Adding Payment Method', 'woocommerce-redsys' );
		$merchant_name       = $redsys->commercename;

		$redsys_data_send = array(
			'order_total_sign'    => $order_total_sign,
			'transaction_id2'     => $transaction_id2,
			'transaction_type'    => $transaction_type,
			'DSMerchantTerminal'  => $ds_merchant_terminal,
			'final_notify_url'    => $final_notify_url,
			'returnfromredsys'    => $returnfromredsys,
			'gatewaylanguage'     => $gatewaylanguage,
			'currency'            => $currency,
			'secretsha256'        => $secretsha256,
			'customer'            => $customer,
			'url_ok'              => $url_ok,
			'product_description' => $product_description,
			'merchant_name'       => $merchant_name,
			'testmode'            => ( 'yes' === $redsys->testmode || $redsys->check_user_test_mode( $user_id ) ) ? 'yes' : 'no',
			'context'             => 'add_payment_method',
			'user_id'             => $user_id,
		);

		$redsys_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'redsys_modify_data_to_send', $redsys_data_send, $order_id, 'redsys', 'yes' === $redsys->debug );

		$secretsha256 = $redsys_data_send['secretsha256'];

		/*
		 * Card tokenization (add payment method) is a zero-amount operation with
		 * no order behind it, so the customer's session currency is irrelevant.
		 * If no filter or conditional rule has routed the request (terminal and
		 * currency unchanged after the filter), force the store base currency so
		 * DS_MERCHANT_CURRENCY always matches the default terminal configuration.
		 * Otherwise a multicurrency session (e.g. ARS=32) would be sent to a
		 * terminal configured for EUR (978) and Redsys would reject the request.
		 */
		if ( $redsys_data_send['DSMerchantTerminal'] === $ds_merchant_terminal && $redsys_data_send['currency'] === $currency ) {
			$base_wc_currency = get_option( 'woocommerce_currency' );
			if ( isset( $currency_codes[ $base_wc_currency ] ) && $currency_codes[ $base_wc_currency ] !== $redsys_data_send['currency'] ) {
				if ( 'yes' === $redsys->debug ) {
					WCRed()->log( 'redsys', 'Add Payment Method: no filter/rule routed the request. Falling back from session currency ' . $redsys_data_send['currency'] . ' to store base currency ' . $currency_codes[ $base_wc_currency ] . ' to match the default terminal.' );
				}
				$redsys_data_send['currency'] = $currency_codes[ $base_wc_currency ];
			}
		}

		// redsys Args.
		$mi_obj = new WooRedsysAPI();
		$mi_obj->set_parameter( 'DS_MERCHANT_AMOUNT', $redsys_data_send['order_total_sign'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_ORDER', $redsys_data_send['transaction_id2'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $redsys_data_send['customer'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_CURRENCY', $redsys_data_send['currency'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $redsys_data_send['transaction_type'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_TERMINAL', $redsys_data_send['DSMerchantTerminal'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTURL', WCRed()->check_url( $redsys_data_send['final_notify_url'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLOK', WCRed()->check_url( $redsys_data_send['url_ok'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLKO', WCRed()->check_url( $redsys_data_send['url_ok'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_CONSUMERLANGUAGE', $redsys_data_send['gatewaylanguage'] );
		$mi_obj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', WCRed()->clean_data( $redsys_data_send['product_description'] ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $redsys_data_send['merchant_name'] );
		 // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
		// $mi_obj->set_parameter( 'DS_MERCHANT_TITULAR', WCRed()->clean_data( $merchant_name . ' ' . WCRed()->clean_data( $merchant_lastnme ) );
		$mi_obj->set_parameter( 'Ds_Merchant_MerchantData', '0' );
		$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', 'REQUIRED' );

		if ( 'tokenr' === $token_type ) {
			$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'S' );
			$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'R' );
		} else {
			$mi_obj->set_parameter( 'DS_MERCHANT_COF_INI', 'S' );
			$mi_obj->set_parameter( 'DS_MERCHANT_COF_TYPE', 'C' );
		}
		$mi_obj->set_parameter( 'Ds_Merchant_EMV3DS', '{}' );
		$version = 'HMAC_SHA256_V1';
		// Se generan los parámetros de la petición.
		$request      = '';
		$params       = $mi_obj->create_merchant_parameters();
		$signature    = $mi_obj->create_merchant_signature( $secretsha256 );
		$order_id_set = $redsys_data_send['transaction_id2'];
		WCRed()->set_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id_set ), $secretsha256, 3600 );
		$redsys_args = array(
			'Ds_SignatureVersion'   => $version,
			'Ds_MerchantParameters' => $params,
			'Ds_Signature'          => $signature,
		);
		return $redsys_args;
	}
	/**
	 * Generate the redsys form
	 *
	 * @param   int $order_id Order ID.
	 * @return  string        Form fields
	 */
	public function generate_redsys_form_browser( $order_id ) {
		global $woocommerce;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/************************************/' );
			WCRed()->log( 'redsys', '   Generating Redsys Form Browser     ' );
			WCRed()->log( 'redsys', '/*************************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		$order           = WCRed()->get_order( $order_id );
		$user_id         = $order->get_customer_id();
		$usesecretsha256 = $this->get_redsys_sha256( $user_id );
		$redsys_args     = $this->get_redsys_args( $order );
		// Determine URL after filter so conditional rules testmode is respected.
		$filtered_testmode = WCRed()->get_order_meta( $order_id, '_redsys_test_mode', true );
		if ( 'yes' === $filtered_testmode ) {
			$redsys_adr = $this->testurl;
		} elseif ( 'no' === $filtered_testmode ) {
			$redsys_adr = $this->liveurl;
		} else {
			$redsys_adr = $this->get_redsys_url_gateway( $user_id );
		}
		$form_inputs     = array();
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', 'function generate_redsys_form_browser()' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$user_id: ' . $user_id );
			WCRed()->log( 'redsys', '$usesecretsha256: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}
		foreach ( $redsys_args as $key => $value ) {
			$form_inputs[] .= '<input type="hidden" name="' . $key . '" value="' . esc_attr( $value ) . '" />';
		}
		wc_enqueue_js( 'jQuery("#submit_redsys_payment_form").click();' );
		return '
			<style>
			.browser {
				font-size: 18px;
				padding: 2.1em 0 0 0;
				border-radius: 0.25em;
				background: #ddd;
				display: inline-block;
				position: relative;
				overflow: hidden;
				box-shadow: 0 0.25em 0.9em -0.1em rgba(0,0,0,.3);
			}
			.browser .browser-navigation-bar {
				display: block;
				box-sizing: border-box;
				height: 2.1em;
				position: absolute;
				top: 0;
				padding: 0.3em;
				width: 100%;
				background: linear-gradient(to bottom, #edeaed 0%, #dddfdd 100%);
				border-bottom: 2px solid #cbcbcb;
			}
			.browser i {
				display: inline-block;
				height: 0.7em;
				width: 0.7em;
				border-radius: 0.45em;
				background-color: #eee;
				margin: 0.4em 0.15em;
			}
			.browser i:nth-child(1) {background-color: rgb(255, 86, 79)}
			.browser i:nth-child(1):hover {background-color: rgb(255, 20, 25)}
			.browser i:nth-child(2) {background-color: rgb(255, 183, 42)}
			.browser i:nth-child(2):hover {background-color: rgb(230, 175, 42)}
			.browser i:nth-child(3) {background-color: rgb(37, 198, 58)}
			.browser i:nth-child(3):hover {background-color: rgb(10, 225, 10)}
			.browser input {
				font-size: 0.75em;
				vertical-align: top;
				display: inline-block;
				height: 1.6em;
				color: #aaa;
				width: calc(100% - 6em);
				border: 0.1em solid #E1E1E1;
				border-radius: 0.25em;
				background-color: #eee;
				margin: 0.1em;
				padding: 0 0.4em;
			}
			.browser-container {
				height: 100%;
				width: 100%;
				overflow-x: hidden;
				overflow-y: auto;
				text-align: center;
			}
			.button-redsys {
				display:none;
				visibility: hidden;
			}
			</style>
		<form action="' . esc_url( $redsys_adr ) . '" method="post" id="redsys_payment_form" target="redsys">
		' . implode( '', $form_inputs ) . '
		<input type="submit" class="button-redsys" id="submit_redsys_payment_form" value="" />
		</form>
		<div class="browser">
				<div class="browser-navigation-bar">
					<i></i><i></i><i></i>
					<!-- Place your URL into <input> below -->
					<input value="' . esc_url( $redsys_adr ) . '" disabled />
				</div>
				<div class="browser-container">
					<!-- Place your content of any type here -->
					<iframe name="redsys" src="" class="iframe_3DS_Challenge" width="800" height="1000" frameBorder="0"></iframe>
				</div>
			</div>';
	}
	/**
	 * Generate the redsys form
	 *
	 * @param mixed $order_id Order ID.
	 * @return string
	 */
	public function generate_redsys_form( $order_id ) {
		global $woocommerce;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '   Generating Redsys Form     ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		$order           = WCRed()->get_order( $order_id );
		$user_id         = $order->get_customer_id();
		$usesecretsha256 = $this->get_redsys_sha256( $user_id );
		$redsys_args     = $this->get_redsys_args( $order );
		// Determine URL after filter so conditional rules testmode is respected.
		$filtered_testmode = WCRed()->get_order_meta( $order_id, '_redsys_test_mode', true );
		if ( 'yes' === $filtered_testmode ) {
			$redsys_adr = $this->testurl;
		} elseif ( 'no' === $filtered_testmode ) {
			$redsys_adr = $this->liveurl;
		} else {
			$redsys_adr = $this->get_redsys_url_gateway( $user_id );
		}
		$form_inputs     = array();
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', 'function generate_redsys_form()' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$user_id: ' . $user_id );
			WCRed()->log( 'redsys', '$usesecretsha256: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}
		foreach ( $redsys_args as $key => $value ) {
			$form_inputs[] .= '<input type="hidden" name="' . $key . '" value="' . esc_attr( $value ) . '" />';
		}
		$time = '';
		$time = $this->redirectiontime;
		if ( empty( $time ) ) {
			wc_enqueue_js(
				' $("body").block({
				message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to Servired/RedSys to make the payment.', 'woocommerce-redsys' ) . '",
				overlayCSS:
				{
					background: "#fff",
					opacity: 0.6
				},
				css: {
					padding:         20,
					textAlign:       "center",
					color:           "#555",
					border:          "3px solid #aaa",
					backgroundColor: "#fff",
					cursor:          "wait",
					lineHeight:      "32px"
				}
			});
			jQuery("#submit_redsys_payment_form").click();
			'
			);
		} else {
			wc_enqueue_js(
				'
				setTimeout(function ()
					{
					$("body").block({
					message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to Servired/RedSys to make the payment.', 'woocommerce-redsys' ) . '",
					overlayCSS:
					{
						background: "#fff",
						opacity: 0.6
					},
					css: {
						padding:         20,
						textAlign:       "center",
						color:           "#555",
						border:          "3px solid #aaa",
						backgroundColor: "#fff",
						cursor:          "wait",
						lineHeight:      "32px"
					}
				});
				jQuery("#submit_redsys_payment_form").click();
					}, ' . esc_html( $time ) . ');
				'
			);
		}
		return '<form action="' . esc_url( $redsys_adr ) . '" method="post" id="redsys_payment_form" target="_top">
		' . implode( '', $form_inputs ) . '
		<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="' . __( 'Pay with Credit Card via Servired/RedSys', 'woocommerce-redsys' ) . '" />
		<a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . __( 'Cancel order &amp; restore cart', 'woocommerce-redsys' ) . '</a>
		</form>';
	}

	/**
	 * Generate the redsys Subscription form
	 *
	 * @param mixed $order_id Order ID.
	 * @return string
	 */
	public function generate_redsys_subscription_form_browser( $order_id ) {
		global $woocommerce;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/***********************************************/' );
			WCRed()->log( 'redsys', '   Generating Redsys Subscription Form Browser   ' );
			WCRed()->log( 'redsys', '/***********************************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		$order           = WCRed()->get_order( $order_id );
		$user_id         = $order->get_customer_id();
		$usesecretsha256 = $this->get_redsys_sha256( $user_id );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', 'function generate_redsys_subscription_form()' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$user_id: ' . $user_id );
			WCRed()->log( 'redsys', '$usesecretsha256: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$usesecretsha256: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', ' ' );
		}

		$redsys_args = $this->get_redsys_args( $order );
		// Determine URL after filter so conditional rules testmode is respected.
		$filtered_testmode = WCRed()->get_order_meta( $order_id, '_redsys_test_mode', true );
		if ( 'yes' === $filtered_testmode ) {
			$redsys_adr = $this->testurl;
		} elseif ( 'no' === $filtered_testmode ) {
			$redsys_adr = $this->liveurl;
		} else {
			$redsys_adr = $this->get_redsys_url_gateway( $user_id );
		}
		$form_inputs = array();
		foreach ( $redsys_args as $key => $value ) {
			$form_inputs[] .= '<input type="hidden" name="' . $key . '" value="' . esc_attr( $value ) . '" />';
		}
		wc_enqueue_js( 'jQuery("#submit_redsys_payment_form").click();' );
		return '
			<style>
			.browser {
				font-size: 18px;
				padding: 2.1em 0 0 0;
				border-radius: 0.25em;
				background: #ddd;
				display: inline-block;
				position: relative;
				overflow: hidden;
				box-shadow: 0 0.25em 0.9em -0.1em rgba(0,0,0,.3);
			}
			.browser .browser-navigation-bar {
				display: block;
				box-sizing: border-box;
				height: 2.1em;
				position: absolute;
				top: 0;
				padding: 0.3em;
				width: 100%;
				background: linear-gradient(to bottom, #edeaed 0%, #dddfdd 100%);
				border-bottom: 2px solid #cbcbcb;
			}
			.browser i {
				display: inline-block;
				height: 0.7em;
				width: 0.7em;
				border-radius: 0.45em;
				background-color: #eee;
				margin: 0.4em 0.15em;
			}
			.browser i:nth-child(1) {background-color: rgb(255, 86, 79)}
			.browser i:nth-child(1):hover {background-color: rgb(255, 20, 25)}
			.browser i:nth-child(2) {background-color: rgb(255, 183, 42)}
			.browser i:nth-child(2):hover {background-color: rgb(230, 175, 42)}
			.browser i:nth-child(3) {background-color: rgb(37, 198, 58)}
			.browser i:nth-child(3):hover {background-color: rgb(10, 225, 10)}
			.browser input {
				font-size: 0.75em;
				vertical-align: top;
				display: inline-block;
				height: 1.6em;
				color: #aaa;
				width: calc(100% - 6em);
				border: 0.1em solid #E1E1E1;
				border-radius: 0.25em;
				background-color: #eee;
				margin: 0.1em;
				padding: 0 0.4em;
			}
			.browser-container {
				height: 100%;
				width: 100%;
				overflow-x: hidden;
				overflow-y: auto;
				text-align: center;
			}
			</style>
		<form action="' . esc_url( $redsys_adr ) . '" method="post" id="redsys_payment_form" target="redsys">
		' . implode( '', $form_inputs ) . '
		<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="" />
		</form>
		<div class="browser">
				<div class="browser-navigation-bar">
					<i></i><i></i><i></i>
					<!-- Place your URL into <input> below -->
					<input value="' . esc_url( $redsys_adr ) . '" disabled />
				</div>
				<div class="browser-container">
					<!-- Place your content of any type here -->
					<iframe name="redsys" src="" class="iframe_3DS_Challenge" width="800" height="1000" frameBorder="0"></iframe>
				</div>
			</div>';
	}
	/**
	 * Generate Subscriptions Form.
	 *
	 * @param  int $order_id Order ID.
	 * @return string
	 */
	public function generate_redsys_subscription_form( $order_id ) {
		global $woocommerce;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/***************************************/' );
			WCRed()->log( 'redsys', '   Generating Redsys Subscription Form   ' );
			WCRed()->log( 'redsys', '/***************************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		$order           = WCRed()->get_order( $order_id );
		$user_id         = $order->get_customer_id();
		$usesecretsha256 = $this->get_redsys_sha256( $user_id );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', 'function generate_redsys_subscription_form()' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$user_id: ' . $user_id );
			WCRed()->log( 'redsys', '$usesecretsha256: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$usesecretsha256: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', ' ' );
		}

		$redsys_args = $this->get_redsys_args( $order );
		// Determine URL after filter so conditional rules testmode is respected.
		$filtered_testmode = WCRed()->get_order_meta( $order_id, '_redsys_test_mode', true );
		if ( 'yes' === $filtered_testmode ) {
			$redsys_adr = $this->testurl;
		} elseif ( 'no' === $filtered_testmode ) {
			$redsys_adr = $this->liveurl;
		} else {
			$redsys_adr = $this->get_redsys_url_gateway( $user_id );
		}
		$form_inputs = array();
		foreach ( $redsys_args as $key => $value ) {
			$form_inputs[] .= '<input type="hidden" name="' . $key . '" value="' . esc_attr( $value ) . '" />';
		}
		wc_enqueue_js(
			'$("body").block({
				message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to Servired/RedSys to make the payment.', 'woocommerce-redsys' ) . '",
				overlayCSS:
				{
					background: "#fff",
					opacity: 0.6
				},
				css: {
					padding:         20,
					textAlign:       "center",
					color:           "#555",
					border:          "3px solid #aaa",
					backgroundColor: "#fff",
					cursor:          "wait",
					lineHeight:      "32px"
				}
			});
			jQuery("#submit_redsys_payment_form").click();
			'
		);
		return '<form action="' . esc_url( $redsys_adr ) . '" method="post" id="redsys_payment_form" target="_top">
		' . implode( '', $form_inputs ) . '
		<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="' . __( 'Pay with Credit Card via Servired/RedSys', 'woocommerce-redsys' ) . '" />
		<a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . __( 'Cancel order &amp; restore cart', 'woocommerce-redsys' ) . '</a>
		</form>';
	}
	/**
	 * Add gateway to support subscriptions.
	 *
	 * @param array $subscription_gateways List of subscription gateways.
	 * @return array
	 */
	public static function add_subscription_supports( $subscription_gateways ) {
		$subscription_gateways[] = 'redsys';
		return $subscription_gateways;
	}
	/**
	 * Process the Subscription payment and return the result.
	 *
	 * @param  int $amount_to_charge Amount to charge.
	 * @param  int $renewal_order    Renewal ID.
	 */
	/**
	 * Charge a WooCommerce subscription.
	 *
	 * @param float    $amount_to_charge Amount to charge.
	 * @param WC_Order $renewal_order Order.
	 */
	public function doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order ) {

		$order_id    = $renewal_order->get_id();
		$redsys_done = WCRed()->get_order_meta( $order_id, '_redsys_done', true );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '       Once upon a time       ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/***************************************/' );
			WCRed()->log( 'redsys', '  Doing scheduled_subscription_payment   ' );
			WCRed()->log( 'redsys', '/***************************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/***************************************/' );
			WCRed()->log( 'redsys', '      $order_id = ' . $order_id . '      ' );
			WCRed()->log( 'redsys', '/***************************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( 'yes' === $redsys_done ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/***************************************/' );
				WCRed()->log( 'redsys', '       Payment is complete EXIT          ' );
				WCRed()->log( 'redsys', '/***************************************/' );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'redsys', '/******************************************/' );
			}
			return;
		}

		// Prevenir procesamiento duplicado. El lock vive en wp_options (autoload=false)
		// para esquivar el object cache, que en algunos hostings devolvía false al
		// get_transient aunque la fila ya existía en BD, dejando pasar dos workers
		// en paralelo y provocando SIS0502 al cruzarse los Id Oper en Redsys.
		if ( ! WCRed()->acquire_renewal_lock( $order_id, 120 ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Renovación duplicada detectada para pedido ' . $order_id . '. Ignorando solicitud duplicada.' );
			}
			return;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Lock de renovación establecido para pedido ' . $order_id );
		}

		$order  = $renewal_order;
		$amount = $amount_to_charge;

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/**********************************************/' );
				WCRed()->log( 'redsys', '  Function  doing_scheduled_subscription_payment' );
				WCRed()->log( 'redsys', '/**********************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/***************************************/' );
				WCRed()->log( 'redsys', '   scheduled charge Amount: ' . $amount );
				WCRed()->log( 'redsys', '/***************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}

			$order_total_sign     = '';
			$transaction_id2      = '';
			$transaction_type     = '';
			$ds_merchant_terminal = '';
			$final_notify_url     = '';
			$returnfromredsys     = '';
			$gatewaylanguage      = '';
			$currency             = '';
			$secretsha256         = '';
			$customer             = '';
			$url_ok               = '';
			$product_description  = '';
			$merchant_name        = '';

			$order_id = $order->get_id();
			$user_id  = $order->get_customer_id();

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '  Generating Tokenized call   ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$order_id: ' . $order_id );
				WCRed()->log( 'redsys', '$user_id: ' . $user_id );
				WCRed()->log( 'redsys', ' ' );
			}

			$type       = 'ws';
			$order      = WCRed()->get_order( $order_id );
			$redsys_adr = $this->get_redsys_url_gateway_ws( $user_id );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Using WS URL: ' . $redsys_adr );
				WCRed()->log( 'redsys', ' ' );
			}

			$currency_codes = WCRed()->get_currencies();

			// Cada intento de renovación envía SIEMPRE un número de pedido NUEVO:
			// nunca se relee un número guardado. Redsys registra para siempre cada
			// número que procesa (autorizado o denegado) y contesta SIS0051 en
			// cuanto se repite, dejando la renovación en bucle sin salida. El par
			// iniciaPeticion/trataPeticion de ESTE intento comparte esta variable
			// local (no cruza Id Opers, SIS0502) y a los workers duplicados los
			// frena acquire_renewal_lock() antes de llegar aquí. Se pasa 'redsys'
			// para respetar el tipo de número configurado (redsysordertype/subfix);
			// el número se persiste solo para que IPN/devoluciones resuelvan el pedido.
			$transaction_id2  = WCRed()->create_new_transaction_id( $order_id, 'redsys' );
			$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
				WCRed()->log( 'redsys', ' ' );
			}

			// Subscription renewals must also honor preauthorization (global
			// setting or per-product flag): e.g. goods sold by weight where
			// each renewal is adjusted before being captured (fix 2026-06-11).
			$transaction_type = WCRed()->order_needs_preauth( $order_id ) ? '1' : '0';

			$gatewaylanguage = $this->redsyslanguage;

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$gatewaylanguage: ' . $order_total_sign );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$transaction_type: ' . $transaction_type );
			}

			if ( $this->wooredsysurlko ) {
				if ( 'returncancel' === $this->wooredsysurlko ) {
					$returnfromredsys = $order->get_cancel_order_url();
				} else {
					$returnfromredsys = wc_get_checkout_url();
				}
			} else {
				$returnfromredsys = $order->get_cancel_order_url();
			}
			// Get renewal credentials from parent order/subscription with fallback to settings.
			$renewal_creds = WCRed()->get_renewal_payment_credentials( $renewal_order, $this, $user_id, 'redsys', 'yes' === $this->debug );

			$ds_merchant_terminal = $renewal_creds['terminal'];

			if ( 'yes' === $this->not_use_https ) {
				$final_notify_url = $this->notify_url_not_https;
			} else {
				$final_notify_url = $this->notify_url;
			}
			$final_notify_url = add_query_arg(
				array(
					'order'    => $order_id,
					'order_id' => $order_id,
				),
				$final_notify_url
			);
			$customer_token    = WCRed()->get_users_token_bulk( $user_id, 'R' );
			$customer_token_id = WCRed()->get_users_token_bulk( $user_id, 'R', 'id' );
			$txnid             = WCRed()->get_txnid( $customer_token_id );
			if ( ! $customer_token || empty( $customer_token ) || '' === trim( $customer_token ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '$customer_token: NO Token or expired Credit Card' );
					WCRed()->log( 'redsys', ' ' );
				}
				$url = 'URL: ' . WCRed()->get_order_edit_url( $order_id );
				$order->add_order_note( esc_html__( 'No credit card or expired', 'woocommerce-redsys' ) );
				$message = __( '⚠️ No credit card or expired', 'woocommerce-redsys' );
				WCRed()->add_subscription_note( $message, $order_id );
				WCRed()->push( $message . ' ' . $url );
				$renewal_order->update_status( 'failed' );
				WCRed()->release_renewal_lock( $order_id );
				return false;
			}

			$use_token = WCRed()->maybe_use_token( $customer_token_id );

			if ( ! $use_token ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Waiting 72h' );
				}
				$url   = 'URL: ' . WCRed()->get_order_edit_url( $order_id );
				$error = esc_html__( '⚠️ Subscription Payment failed. Credit card blocked for 72h', 'woocommerce-redsys' );
				$order->add_order_note( __( 'Customer Credit Card Blocked for 72h', 'woocommerce-redsys' ) );
				$message = __( '⚠️ Subscription Payment failed. Credit card blocked for 72h. ', 'woocommerce-redsys' ) . 'URL: ' . WCRed()->get_order_edit_url( $order_id );
				WCRed()->add_subscription_note( $message, $order_id );
				WCRed()->push( $message . ' ' . $url );
				$renewal_order->update_status( 'failed' );
				do_action( 'redsys_post_payment_error', $order->get_id(), $error );
				WCRed()->release_renewal_lock( $order_id );
				return false;
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$customer_token: ' . $customer_token );
				WCRed()->log( 'redsys', ' ' );
			}

			$redsys_data_send = array();

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'Order Currency: ' . get_woocommerce_currency() );
				WCRed()->log( 'redsys', ' ' );
			}
			$currency            = $renewal_creds['currency'];
			$secretsha256        = $renewal_creds['secretsha256'];
			$customer            = $renewal_creds['customer'];
			$url_ok              = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
			$product_description = WCRed()->product_description( $order, 'redsys' );
			$merchant_name       = $this->commercename;
			$redsys_data_send    = array(
				'order_total_sign'    => $order_total_sign,
				'transaction_id2'     => $transaction_id2,
				'transaction_type'    => $transaction_type,
				'DSMerchantTerminal'  => $ds_merchant_terminal,
				'final_notify_url'    => $final_notify_url,
				'returnfromredsys'    => $returnfromredsys,
				'gatewaylanguage'     => $gatewaylanguage,
				'currency'            => $currency,
				'secretsha256'        => $secretsha256,
				'customer'            => $customer,
				'url_ok'              => $url_ok,
				'product_description' => $product_description,
				'merchant_name'       => $merchant_name,
				'testmode'            => ( 'yes' === $this->testmode || $this->check_user_test_mode( $user_id ) ) ? 'yes' : 'no',
			);
			$redsys_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'redsys_modify_data_to_send', $redsys_data_send, $order_id, 'redsys', 'yes' === $this->debug );
			$secretsha256     = $redsys_data_send['secretsha256'];
			$order_total_sign = $redsys_data_send['order_total_sign'];
			$orderid2         = $redsys_data_send['transaction_id2'];
			$customer         = $redsys_data_send['customer'];
			$currency         = $redsys_data_send['currency'];
			$transaction_type = $redsys_data_send['transaction_type'];
			$terminal         = $redsys_data_send['DSMerchantTerminal'];
			$final_notify_url = WCRed()->check_url( $redsys_data_send['final_notify_url'] );
			$url_ok           = WCRed()->check_url( $redsys_data_send['url_ok'] );
			$gatewaylanguage  = $redsys_data_send['gatewaylanguage'];
			$merchant_name    = $redsys_data_send['merchant_name'];
			$merchan_name2    = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
			$merchant_lastnme = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
				WCRed()->log( 'redsys', '$order: ' . $orderid2 );
				WCRed()->log( 'redsys', '$customer: ' . $customer );
				WCRed()->log( 'redsys', '$currency: ' . $currency );
				WCRed()->log( 'redsys', '$transaction_type: ' . $transaction_type );
				WCRed()->log( 'redsys', '$terminal: ' . $terminal );
				WCRed()->log( 'redsys', '$url_ok: ' . $url_ok );
				WCRed()->log( 'redsys', '$gatewaylanguage: ' . $gatewaylanguage );
				WCRed()->log( 'redsys', '$final_notify_url: ' . $final_notify_url );
				WCRed()->log( 'redsys', ' ' );
			}

				$rest_client = $this->get_rest_client_instance();
				$test_mode   = $this->is_test_mode_for_user( $user_id );

			$merchant_params = array(
				'DS_MERCHANT_AMOUNT'          => $order_total_sign,
				'DS_MERCHANT_ORDER'           => $orderid2,
				'DS_MERCHANT_MERCHANTCODE'    => $customer,
				'DS_MERCHANT_TERMINAL'        => $terminal,
				'DS_MERCHANT_TRANSACTIONTYPE' => $transaction_type,
				'DS_MERCHANT_CURRENCY'        => $currency,
				'DS_MERCHANT_IDENTIFIER'      => $customer_token,
				'DS_MERCHANT_COF_INI'         => 'N',
				'DS_MERCHANT_COF_TYPE'        => 'R',
				'DS_MERCHANT_COF_TXNID'       => $txnid,
				'DS_MERCHANT_EXCEP_SCA'       => 'MIT',
				'DS_MERCHANT_DIRECTPAYMENT'   => 'true',
				'DS_MERCHANT_TITULAR'         => WCRed()->clean_data( $merchan_name2 ) . ' ' . WCRed()->clean_data( $merchant_lastnme ),
				'DS_MERCHANT_EMV3DS'          => '{"threeDSInfo":"CardData"}',
			);

			if ( ! empty( $this->merchantgroup ) ) {
				$merchant_params['DS_MERCHANT_GROUP'] = $this->merchantgroup;
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '          The call 1 (REST)          ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', print_r( $merchant_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', ' ' );
			}

			$payload       = $rest_client->build_signed_payload( $merchant_params, $secretsha256 );
			$response_rest = $rest_client->send_request(
				$payload,
				$test_mode,
				array(
					'endpoint' => $rest_client->get_init_endpoint( $test_mode ),
				)
			);

			if ( is_wp_error( $response_rest ) ) {
				$error_msg  = $response_rest->get_error_message();
				$error_data = $response_rest->get_error_data();
				$error_code = is_array( $error_data ) && ! empty( $error_data['errorCode'] ) ? $error_data['errorCode'] : '';
				$error_desc = ! empty( $error_code ) ? WCRed()->get_error( $error_code ) : '';
				$full_error = $error_msg . ( $error_desc ? ' (' . $error_desc . ')' : '' );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'REST iniciaPeticion WP_Error: ' . $full_error );
				}
				$url     = 'URL: ' . WCRed()->get_order_edit_url( $order_id );
				$message = __( '⚠️ Subscription Payment failed. Error: ', 'woocommerce-redsys' ) . $full_error . '. ' . $url;
				$order->add_order_note( __( 'Redsys REST error: ', 'woocommerce-redsys' ) . $full_error );
				WCRed()->add_subscription_note( $message, $order_id );
				WCRed()->push( $message );
				$renewal_order->update_status( 'failed' );
				do_action( 'redsys_post_payment_error', $order->get_id(), $full_error );
				WCRed()->release_renewal_lock( $order_id );
				return false;
			}

			$validated_response = $rest_client->decode_and_validate_response( $response_rest['decoded_body'], $secretsha256 );
			if ( is_wp_error( $validated_response ) ) {
				$error_msg  = $validated_response->get_error_message();
				$error_data = $validated_response->get_error_data();
				$error_code = is_array( $error_data ) && ! empty( $error_data['errorCode'] ) ? $error_data['errorCode'] : '';
				$error_desc = ! empty( $error_code ) ? WCRed()->get_error( $error_code ) : '';
				$full_error = $error_msg . ( $error_desc ? ' (' . $error_desc . ')' : '' );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'REST decode_and_validate WP_Error: ' . $full_error );
				}
				$url     = 'URL: ' . WCRed()->get_order_edit_url( $order_id );
				$message = __( '⚠️ Subscription Payment failed. Error: ', 'woocommerce-redsys' ) . $full_error . '. ' . $url;
				$order->add_order_note( __( 'Redsys REST error: ', 'woocommerce-redsys' ) . $full_error );
				WCRed()->add_subscription_note( $message, $order_id );
				WCRed()->push( $message );
				$renewal_order->update_status( 'failed' );
				do_action( 'redsys_post_payment_error', $order->get_id(), $full_error );
				WCRed()->release_renewal_lock( $order_id );
				return false;
			}

			$rest_params = $validated_response['params'];
			$ds_emv3ds   = $rest_params['Ds_EMV3DS'] ?? $rest_params['DS_EMV3DS'] ?? '';
			$xml_retorno = array(
				'INFOTARJETA' => array(
					'Ds_EMV3DS'    => $ds_emv3ds,
					'Ds_Card_PSD2' => $rest_params['Ds_Card_PSD2'] ?? $rest_params['DS_Card_PSD2'] ?? '',
				),
			);
			if ( is_array( $ds_emv3ds ) || is_object( $ds_emv3ds ) ) {
				$ds_emv3ds_json_for_decode = wp_json_encode( $ds_emv3ds );
			} else {
				$ds_emv3ds_json_for_decode = (string) $ds_emv3ds;
			}
			$respuesta = ! empty( $ds_emv3ds_json_for_decode ) ? json_decode( $ds_emv3ds_json_for_decode ) : null;

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$xml_retorno 1 IniciaPeticion (REST decoded): ' . print_r( $xml_retorno, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			if ( is_array( $ds_emv3ds ) || is_object( $ds_emv3ds ) ) {
				$ds_emv3ds_json = wp_json_encode( $ds_emv3ds );
			} else {
				$ds_emv3ds_json = (string) $ds_emv3ds;
			}
			$ds_emv3ds              = ! empty( $ds_emv3ds_json ) ? json_decode( $ds_emv3ds_json ) : null;
			$protocol_version       = $ds_emv3ds->protocolVersion; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$three_dsserver_transid = $ds_emv3ds->threeDSServerTransID; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$three_ds_info          = $ds_emv3ds->threeDSInfo; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$ds_emv3ds_json: ' . $ds_emv3ds_json );
				WCRed()->log( 'redsys', '$ds_emv3ds: ' . print_r( $ds_emv3ds, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', '$three_dsserver_transid: ' . $three_dsserver_transid );
				WCRed()->log( 'redsys', '$three_ds_info: ' . $three_ds_info );
			}

			if ( '2.1.0' === $protocol_version || '2.2.0' === $protocol_version ) {

				$merchant_params_auth = array(
					'DS_MERCHANT_AMOUNT'          => $order_total_sign,
					'DS_MERCHANT_ORDER'           => $orderid2,
					'DS_MERCHANT_MERCHANTCODE'    => $customer,
					'DS_MERCHANT_TERMINAL'        => $terminal,
					'DS_MERCHANT_TRANSACTIONTYPE' => $transaction_type,
					'DS_MERCHANT_CURRENCY'        => $currency,
					'DS_MERCHANT_TITULAR'         => WCRed()->clean_data( $merchan_name2 ) . ' ' . WCRed()->clean_data( $merchant_lastnme ),
					'DS_MERCHANT_IDENTIFIER'      => $customer_token,
					'DS_MERCHANT_COF_INI'         => 'N',
					'DS_MERCHANT_COF_TYPE'        => 'R',
					'DS_MERCHANT_COF_TXNID'       => $txnid,
					'DS_MERCHANT_EXCEP_SCA'       => 'MIT',
					'DS_MERCHANT_DIRECTPAYMENT'   => 'true',
				);
				$rest_auth_params     = $this->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'trataPeticion REST 1' );
				if ( is_wp_error( $rest_auth_params ) ) {
					$error_msg  = $rest_auth_params->get_error_message();
					$error_data = $rest_auth_params->get_error_data();
					$error_code = is_array( $error_data ) && ! empty( $error_data['errorCode'] ) ? $error_data['errorCode'] : '';
					$error_desc = ! empty( $error_code ) ? WCRed()->get_error( $error_code ) : '';
					$full_error = $error_msg . ( $error_desc ? ' (' . $error_desc . ')' : '' );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'REST 1 trataPeticion WP_Error: ' . $full_error );
					}
					$url     = 'URL: ' . WCRed()->get_order_edit_url( $order_id );
					$message = __( '⚠️ Subscription Payment failed. Error: ', 'woocommerce-redsys' ) . $full_error . '. ' . $url;
					$order->add_order_note( __( 'Redsys REST error: ', 'woocommerce-redsys' ) . $full_error );
					WCRed()->add_subscription_note( $message, $order_id );
					WCRed()->push( $message );
					$renewal_order->update_status( 'failed' );
					do_action( 'redsys_post_payment_error', $order->get_id(), $error_msg );
					WCRed()->release_renewal_lock( $order_id );
					return false;
				}

				$authorisationcode = $rest_auth_params['Ds_AuthorisationCode'] ?? $rest_auth_params['DS_AuthorisationCode'] ?? null;
				$codigo            = $rest_auth_params['errorCode'] ?? $rest_auth_params['Ds_ErrorCode'] ?? $rest_auth_params['CODIGO'] ?? null;
				$redsys_order      = $rest_auth_params['Ds_Order'] ?? $rest_auth_params['DS_Order'] ?? null;
				$terminal          = $rest_auth_params['Ds_Terminal'] ?? $rest_auth_params['DS_Terminal'] ?? null;
				$currency_code     = $rest_auth_params['Ds_Currency'] ?? $rest_auth_params['DS_Currency'] ?? null;
				$response          = $rest_auth_params['Ds_Response'] ?? $rest_auth_params['DS_Response'] ?? null;

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'REST trataPeticion 1 decoded: ' . print_r( $rest_auth_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
					WCRed()->log( 'redsys', 'Ds_AuthorisationCode: ' . $authorisationcode );
				}
				if ( $authorisationcode ) {
					$data                 = array();
					$data['_redsys_done'] = 'yes';
					$dsdate               = date( 'd/m/Y', current_time( 'timestamp', 0 ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested,WordPress.DateTime.RestrictedFunctions.date_date
					$dshour               = date( 'H:i', current_time( 'timestamp', 0 ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested,WordPress.DateTime.RestrictedFunctions.date_date
					if ( WCRed()->check_order_has_sumo_subscriptions( $order->get_id() ) ) {
						if ( function_exists( 'sumo_save_subscription_payment_info' ) ) {
							sumo_save_subscription_payment_info(
								$order->get_id(),
								array(
									'payment_type'         => 'auto',
									'payment_method'       => 'redsys',
									'payment_key'          => $order->get_customer_id(), // Optional. Default it is empty for Manual Payments. Required for Automatic payments(In order to capture the future payments).
									'payment_start_date'   => '', // Optional. Default empty. Use only if it is needed by Payment Gateway.
									'payment_end_date'     => '', // Optional. Default empty. Use only if it is needed by Payment Gateway.
									'payment_order_amount' => $order->get_total(),
								)
							);
						}
					}
					if ( 'yes' !== $this->disablesubscrippaid ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Calling payment_complete() 1 for order #' . $order->get_id() . '. Status before: ' . $order->get_status() );
						}
						$order->payment_complete();
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'payment_complete() 1 called successfully. Status after: ' . $order->get_status() );
						}
					} else {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'payment_complete() 1 SKIPPED: disablesubscrippaid is enabled. The subscription plugin is expected to mark order #' . $order->get_id() . ' as paid.' );
						}
					}
					// The status must reflect the EXECUTED transaction: a type 1
					// renewal leaves a preauthorization pending capture (e.g.
					// goods by weight adjusted before charging — fix 2026-06-11).
					if ( '1' === $transaction_type ) {
						$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Renewal preauthorized (type 1): order #' . $order->get_id() . ' set to redsys-pre, pending capture.' );
						}
					}
					// Guardar _redsys_done inmediatamente para evitar procesamiento duplicado por IPN.
					WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_redsys_done guardado inmediatamente después de payment_complete() 1' );
					}
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '      Saving Order Meta       ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}

					if ( ! empty( $redsys_order ) ) {
						$data['_payment_order_number_redsys'] = $redsys_order;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_payment_order_number_redsys saved: ' . $redsys_order );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_payment_order_number_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $terminal ) ) {
						$data['_payment_terminal_redsys'] = $terminal;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_payment_terminal_redsys saved: ' . $terminal );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_payment_terminal_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $authorisationcode ) ) {
						$data['_authorisation_code_redsys'] = $authorisationcode;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_authorisation_code_redsys saved: ' . $authorisationcode );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_authorisation_code_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $currency_code ) ) {
						$data['_corruncy_code_redsys'] = $currency_code;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_corruncy_code_redsys saved: ' . $currency_code );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_corruncy_code_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $secretsha256 ) ) {
						$data['_redsys_secretsha256'] = $secretsha256;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_redsys_secretsha256 NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
						WCRed()->log( 'redsys', '/******************************************/' );
					}
					WCRed()->update_order_meta( $order->get_id(), $data );
					do_action( 'redsys_post_payment_complete', $order->get_id() );
					WCRed()->release_renewal_lock( $order_id );
					return true;
				} elseif ( ! WCRed()->is_paid( $order->get_id() ) ) {
					$url         = 'URL: ' . WCRed()->get_order_edit_url( $order_id );
					$error       = WCRed()->get_error( $response );
					$result_error = WCRed()->check_token_error( $order, $customer_token_id, $response );
					$order->add_order_note( __( 'There wasn\'t respond from Redsys', 'woocommerce-redsys' ) );
					if ( 'delete_token' === $result_error ) {
						$order->add_order_note( __( 'Customer Token Removed, error ', 'woocommerce-redsys' ) . $response );
					} else {
						$order->add_order_note( __( 'There was and error. The error was: ', 'woocommerce-redsys' ) . $error );
					}
					$message = __( '⚠️ Subscription Payment failed. Error: ', 'woocommerce-redsys' ) . $error . '. URL: ' . WCRed()->get_order_edit_url( $order_id );
					WCRed()->add_subscription_note( $message, $order_id );
					WCRed()->push( $message . ' ' . $url );
					$renewal_order->update_status( 'failed' );
					do_action( 'redsys_post_payment_error', $order->get_id(), $error );
					WCRed()->release_renewal_lock( $order_id );
					return false;
				}
			} else {
				$protocol_version = '1.0.2';
				$need             = wp_json_encode( $data );
				$acctinfo         = WCPSD2()->get_acctinfo( $order, $datos_usuario );

				$merchant_params_auth = array(
					'DS_MERCHANT_AMOUNT'          => $order_total_sign,
					'DS_MERCHANT_ORDER'           => $orderid2,
					'DS_MERCHANT_MERCHANTCODE'    => $customer,
					'DS_MERCHANT_TERMINAL'        => $terminal,
					'DS_MERCHANT_TRANSACTIONTYPE' => '0',
					'DS_MERCHANT_CURRENCY'        => $currency,
					'DS_MERCHANT_COF_INI'         => 'N',
					'DS_MERCHANT_COF_TYPE'        => 'R',
					'DS_MERCHANT_IDENTIFIER'      => $customer_token,
					'DS_MERCHANT_COF_TXNID'       => $txnid,
					'DS_MERCHANT_EXCEP_SCA'       => 'MIT',
					'DS_MERCHANT_DIRECTPAYMENT'   => 'true',
					'DS_MERCHANT_TITULAR'         => WCRed()->clean_data( $merchan_name2 ) . ' ' . WCRed()->clean_data( $merchant_lastnme ),
				);

				if ( ! empty( $this->merchantgroup ) ) {
					$merchant_params_auth['DS_MERCHANT_GROUP'] = $this->merchantgroup;
				}

				$rest_auth_params = $this->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'trataPeticion REST 2' );
				if ( is_wp_error( $rest_auth_params ) ) {
					$error_msg  = $rest_auth_params->get_error_message();
					$error_data = $rest_auth_params->get_error_data();
					$error_code = is_array( $error_data ) && ! empty( $error_data['errorCode'] ) ? $error_data['errorCode'] : '';
					$error_desc = ! empty( $error_code ) ? WCRed()->get_error( $error_code ) : '';
					$full_error = $error_msg . ( $error_desc ? ' (' . $error_desc . ')' : '' );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'REST 2 trataPeticion WP_Error: ' . $full_error );
					}
					$url     = 'URL: ' . WCRed()->get_order_edit_url( $order_id );
					$message = __( '⚠️ Subscription Payment failed. Error: ', 'woocommerce-redsys' ) . $full_error . '. ' . $url;
					$order->add_order_note( __( 'Redsys REST error: ', 'woocommerce-redsys' ) . $full_error );
					WCRed()->add_subscription_note( $message, $order_id );
					WCRed()->push( $message );
					$renewal_order->update_status( 'failed' );
					do_action( 'redsys_post_payment_error', $order->get_id(), $full_error );
					WCRed()->release_renewal_lock( $order_id );
					return false;
				}

				$authorisationcode = $rest_auth_params['Ds_AuthorisationCode'] ?? $rest_auth_params['DS_AuthorisationCode'] ?? null;
				$codigo            = $rest_auth_params['errorCode'] ?? $rest_auth_params['Ds_ErrorCode'] ?? $rest_auth_params['CODIGO'] ?? null;
				$redsys_order      = $rest_auth_params['Ds_Order'] ?? $rest_auth_params['DS_Order'] ?? null;
				$terminal          = $rest_auth_params['Ds_Terminal'] ?? $rest_auth_params['DS_Terminal'] ?? null;
				$currency_code     = $rest_auth_params['Ds_Currency'] ?? $rest_auth_params['DS_Currency'] ?? null;
				$response          = $rest_auth_params['Ds_Response'] ?? $rest_auth_params['DS_Response'] ?? null;

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'REST trataPeticion 2 decoded: ' . print_r( $rest_auth_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				}

				if ( $authorisationcode ) {
					$data                 = array();
					$data['_redsys_done'] = 'yes';
					$dsdate               = date( 'd/m/Y', current_time( 'timestamp', 0 ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested,WordPress.DateTime.RestrictedFunctions.date_date
					$dshour               = date( 'H:i', current_time( 'timestamp', 0 ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested,WordPress.DateTime.RestrictedFunctions.date_date
					if ( WCRed()->check_order_has_sumo_subscriptions( $order->get_id() ) ) {
						if ( function_exists( 'sumo_save_subscription_payment_info' ) ) {
							sumo_save_subscription_payment_info(
								$order->get_id(),
								array(
									'payment_type'         => 'auto',
									'payment_method'       => 'redsys',
									'payment_key'          => $order->get_customer_id(), // Optional. Default it is empty for Manual Payments. Required for Automatic payments(In order to capture the future payments).
									'payment_start_date'   => '', // Optional. Default empty. Use only if it is needed by Payment Gateway.
									'payment_end_date'     => '', // Optional. Default empty. Use only if it is needed by Payment Gateway.
									'payment_order_amount' => $order->get_total(),
								)
							);
						}
					}
					if ( 'yes' !== $this->disablesubscrippaid ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Calling payment_complete() 2 for order #' . $order->get_id() . '. Status before: ' . $order->get_status() );
						}
						$order->payment_complete();
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'payment_complete() 2 called successfully. Status after: ' . $order->get_status() );
						}
					} else {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'payment_complete() 2 SKIPPED: disablesubscrippaid is enabled. The subscription plugin is expected to mark order #' . $order->get_id() . ' as paid.' );
						}
					}
					// Guardar _redsys_done inmediatamente para evitar procesamiento duplicado por IPN.
					WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_redsys_done guardado inmediatamente después de payment_complete() 2' );
					}
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '      Saving Order Meta       ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $redsys_order ) ) {
						$data['_payment_order_number_redsys'] = $redsys_order;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_payment_order_number_redsys saved: ' . $redsys_order );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_payment_order_number_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $terminal ) ) {
						$data['_payment_terminal_redsys'] = $terminal;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_payment_terminal_redsys saved: ' . $terminal );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_payment_terminal_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $authorisationcode ) ) {
						$data['_authorisation_code_redsys'] = $authorisationcode;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_authorisation_code_redsys saved: ' . $authorisationcode );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_authorisation_code_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $currency_code ) ) {
						$data['_corruncy_code_redsys'] = $currency_code;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_corruncy_code_redsys saved: ' . $currency_code );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_corruncy_code_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $secretsha256 ) ) {
						$data['_redsys_secretsha256'] = $secretsha256;
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
						}
					} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_redsys_secretsha256 NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
					}
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
						WCRed()->log( 'redsys', '/******************************************/' );
					}
					WCRed()->update_order_meta( $order->get_id(), $data );
					do_action( 'redsys_post_payment_complete', $order->get_id() );
					WCRed()->release_renewal_lock( $order_id );
					return true;
				} elseif ( ! WCRed()->is_paid( $order->get_id() ) ) {
					// TO-DO: Enviar un correo con el problema al administrador.
					$url         = 'URL: ' . WCRed()->get_order_edit_url( $order_id );
					$error       = WCRed()->get_error( $response );
					$result_error = WCRed()->check_token_error( $order, $customer_token_id, $response );
					if ( 'delete_token' === $result_error ) {
						$order->add_order_note( __( 'Customer Token Removed, error ', 'woocommerce-redsys' ) . $response );
					} else {
						$order->add_order_note( __( 'There was and error. The error was: ', 'woocommerce-redsys' ) . $error );
					}
					$message = __( '⚠️ Subscription Payment failed. Error: ', 'woocommerce-redsys' ) . $error . '. URL: ' . WCRed()->get_order_edit_url( $order_id );
					WCRed()->add_subscription_note( $message, $order_id );
					WCRed()->push( $message . ' ' . $url );
					$renewal_order->update_status( 'failed' );
					do_action( 'redsys_post_payment_error', $order->get_id(), $error );
					WCRed()->release_renewal_lock( $order_id );
					return false;
				}
			}
		WCRed()->release_renewal_lock( $order_id );
		return false;
	}
	/**
	 * Get Redsys URL Gateway by User ID
	 *
	 * @param int $user_id User ID.
	 */
	public function get_redsys_url_gateway_ws( $user_id = false ) {

		if ( 'yes' === $this->testmode ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '          URL Test        ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			$url = $this->testurlws;
		} else {
			$user_test = $this->check_user_test_mode( $user_id );
			if ( $user_test ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '          URL Test RD         ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$url = $this->testurlws;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '          URL Live RD         ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$url = $this->liveurlws;
			}
		}
		return $url;
	}
	/**
	 * Renew SUMO Subscriptions
	 *
	 * @param bool $bool True or false.
	 * @param int  $subscription_id Subscription ID.
	 * @param obj  $renewal_order Renewal Order.
	 * @param bool $retry True or false.
	 *
	 * @return bool
	 */
	public function renew_sumo_subscription( $bool, $subscription_id, $renewal_order, $retry = false ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.boolFound
		$order_id         = $renewal_order->get_id();
		$amount_to_charge = $renewal_order->get_total();
		$redsys_done      = WCRed()->get_order_meta( $order_id, '_redsys_done', true );
		$user_id          = sumo_get_subscription_payment( $subscription_id, 'payment_key' );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '       Once upon a time       ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/*******************************************/' );
			WCRed()->log( 'redsys', '  Doing SUMO scheduled_subscription_payment   ' );
			WCRed()->log( 'redsys', '/*******************************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$user_id: ' . $user_id );
		}

		if ( 'yes' === $redsys_done ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Payment is complete EXIT' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'redsys', '/******************************************/' );
			}
			return true;
		}

		if ( ! $user_id ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'SUMO subscription without user id, aborting' );
			}
			return false;
		}

		$result = $this->doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order );

		if ( ( false === $result || is_wp_error( $result ) ) && function_exists( 'ywsbs_register_failed_payment' ) ) {
			if ( is_wp_error( $result ) ) {
				$error_data = $result->get_error_data();
				$error_code = is_array( $error_data ) && ! empty( $error_data['errorCode'] ) ? $error_data['errorCode'] : '';
				$error_desc = ! empty( $error_code ) ? WCRed()->get_error( $error_code ) : '';
				$error_msg  = $result->get_error_message() . ( $error_desc ? ' (' . $error_desc . ')' : '' );
			} else {
				$error_msg = 'Error: SUMO renewal failed';
			}
			ywsbs_register_failed_payment( $renewal_order, $error_msg );
		}

		return false === $result || is_wp_error( $result ) ? false : $result;
	}
	/**
	 * Register Redsys in YITH Subscription max failed attempts list.
	 *
	 * @param array $list Current list of gateways with max attempts.
	 * @return array
	 */
	public function yith_add_redsys_max_failed_attempts( $list ) {
		$list[ $this->id ] = 3;
		return $list;
	}
	/**
	 * Register Redsys in YITH Subscription days between attempts list.
	 *
	 * @param array $list Current list of gateways with days between attempts.
	 * @return array
	 */
	public function yith_add_redsys_days_between_attempts( $list ) {
		$list[ $this->id ] = 5;
		return $list;
	}
	/**
	 * Change Yith Subscription.
	 *
	 * @param int $renewal_order Renewal Order.
	 * @param int $is_manual_renew Is Manual Renew.
	 */
	public function renew_yith_subscription( $renewal_order = null, $is_manual_renew = null ) {

		$order_id         = $renewal_order->get_id();
		$amount_to_charge = $renewal_order->get_total();
		$redsys_done      = WCRed()->get_order_meta( $order_id, '_redsys_done', true );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '       Once upon a time       ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/***************************************/' );
			WCRed()->log( 'redsys', '  Doing scheduled_subscription_payment   ' );
			WCRed()->log( 'redsys', '/***************************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		if ( 'yes' === $redsys_done ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Payment is complete EXIT' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'redsys', '/******************************************/' );
			}
			return true;
		}

		$result = $this->doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order );

		if ( ( false === $result || is_wp_error( $result ) ) && function_exists( 'ywsbs_register_failed_payment' ) ) {
			if ( is_wp_error( $result ) ) {
				$error_data = $result->get_error_data();
				$error_code = is_array( $error_data ) && ! empty( $error_data['errorCode'] ) ? $error_data['errorCode'] : '';
				$error_desc = ! empty( $error_code ) ? WCRed()->get_error( $error_code ) : '';
				$error_msg  = $result->get_error_message() . ( $error_desc ? ' (' . $error_desc . ')' : '' );
			} else {
				$error_msg = 'Error: YITH renewal failed';
			}
			ywsbs_register_failed_payment( $renewal_order, $error_msg );
		}

		return false === $result || is_wp_error( $result ) ? false : $result;
	}
	/**
	 * Process ASWC (Advanced Subscriptions for WooCommerce) renewal payment.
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

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '       Once upon a time       ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/***********************************************/' );
			WCRed()->log( 'redsys', '  Doing ASWC aswc_jc_process_renewal_payment     ' );
			WCRed()->log( 'redsys', '/***********************************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$subscription_id: ' . $subscription_id );
			WCRed()->log( 'redsys', '$amount: ' . $amount );
		}

		$redsys_done = WCRed()->get_order_meta( $order_id, '_redsys_done', true );

		if ( 'yes' === $redsys_done ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Payment is complete EXIT' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'redsys', '/******************************************/' );
			}
			return true;
		}

		$result = $this->doing_scheduled_subscription_payment( $amount, $order );

		if ( 'yes' === $this->debug ) {
			$log_result = is_wp_error( $result ) ? 'WP_Error: ' . $result->get_error_message() : ( $result ? 'true' : 'false' );
			WCRed()->log( 'redsys', 'ASWC renewal result: ' . $log_result );
		}

		return false === $result || is_wp_error( $result ) ? false : $result;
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
	 * Log WBTE subscription status changes for Redsys gateway.
	 *
	 * @param object $subscription WBTE Subscription object.
	 */
	public function wbte_log_subscription_status_change( $subscription ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'WBTE Subscription #' . $subscription->get_id() . ' status changed to: ' . $subscription->get_status() );
		}
	}
	/**
	 * Copy Redsys payment meta to WBTE subscriptions after successful payment.
	 *
	 * @param int $order_id Order ID.
	 */
	public function maybe_copy_meta_to_wbte_subscriptions( $order_id ) {

		WCRed()->copy_redsys_meta_to_wbte_subscriptions( $order_id );
	}
	/**
	 * Process the payment and return the result
	 *
	 * @param int $order_id Order ID.
	 * @param int $token_id Token ID.
	 */
	public function pay_with_token_r( $order_id, $token_id ) {

		// Preauthorization also applies to saved-card (token R) payments:
		// honor the global setting and the per-product flag by sending a
		// type 1 operation that gets confirmed (captured) later. Fix
		// 2026-06-11: this flow always charged type 0 but still stamped
		// the order as redsys-pre, producing SIS0059 on capture.
		$order               = WCRed()->get_order( $order_id );
		$customer_token      = WCRed()->get_token_by_id( $token_id );
		$cof_txnid           = WCRed()->get_txnid( $token_id );
		$order_total_sign    = WCRed()->redsys_amount_format( $order->get_total() );
		$orderid2            = WCRed()->prepare_order_number( $order_id );
		$user_id             = $order->get_customer_id();
		$customer            = $this->customer;
		$transaction_type    = WCRed()->order_needs_preauth( $order_id ) ? '1' : '0';
		$currency_codes      = WCRed()->get_currencies();
		$currency            = $currency_codes[ get_woocommerce_currency() ];
		$cof_ini             = 'N';
		$cof_type            = 'R';
		$secretsha256        = $this->get_redsys_sha256( $user_id );
		$product_description = WCRed()->product_description( $order, 'redsys' );
		$merchant_name       = $this->commercename;
		$merchan_name        = WCRed()->clean_data( WCRed()->get_order_meta( $order_id, '_billing_first_name', true ) );
		$merchant_lastnme    = WCRed()->clean_data( WCRed()->get_order_meta( $order_id, '_billing_last_name', true ) );
		$ds_merchant_group   = '';

		if ( ! empty( $this->merchantgroup ) ) {
			$ds_merchant_group = $this->merchantgroup;
		}

		$ds_merchant_terminal = $this->terminal;

		$use_token = WCRed()->maybe_use_token( $token_id );
		if ( ! $use_token ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Waiting 72h' );
			}

			$order->add_order_note( __( 'There was and error. Credit card blocked for 72h', 'woocommerce-redsys' ) );

			$blocked_message = esc_html__( 'There was and error. Credit card blocked for 72h', 'woocommerce-redsys' );

			do_action( 'redsys_post_payment_error', $order->get_id(), $error );
			wc_add_notice( $blocked_message, 'error' );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Returning failure due to 72h block (token R, checkout).' );
			}

			/*
			* Important: when using WooCommerce Blocks, process_payment()
			* MUST always return an array. Returning null would cause a fatal
			* in Automattic\WooCommerce\StoreApi\Legacy::process_legacy_payment().
			*/
			return array(
				'result'  => 'failure',
				'message' => $blocked_message,
			);
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
			WCRed()->log( 'redsys', '$orderid2: ' . $orderid2 );
			WCRed()->log( 'redsys', '$user_id: ' . $user_id );
			WCRed()->log( 'redsys', '$transaction_type: ' . $transaction_type );
			WCRed()->log( 'redsys', '$currency: ' . $currency );
			WCRed()->log( 'redsys', '$cof_ini: ' . $cof_ini );
			WCRed()->log( 'redsys', '$cof_type: ' . $cof_type );
			WCRed()->log( 'redsys', '$cof_txnid: ' . $cof_txnid );
			WCRed()->log( 'redsys', '$product_description: ' . $product_description );
			WCRed()->log( 'redsys', '$secretsha256: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'redsys', '$merchant_name: ' . $merchant_name );
			WCRed()->log( 'redsys', '$ds_merchant_terminal: ' . $ds_merchant_terminal );
			WCRed()->log( 'redsys', '$ds_merchant_group: ' . $ds_merchant_group );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( '000' === $order_total_sign || '0' === $order_total_sign || 0 === $order_total_sign ) {
			return true;
		}

		// Final notify url (persist order id).
		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}

		$final_notify_url_with_order = add_query_arg(
			array(
				'order'    => $order_id,
				'order_id' => $order_id,
			),
			$final_notify_url
		);

		// En este flujo MIT con token R no necesitamos meter notificationURL en EMV3DS,
		// pero sí guardamos la URL con order para challenge_ctx por si Redsys lo usara.
		$final_notify_url = $final_notify_url_with_order;

		$rest_client = $this->get_rest_client_instance();
		$test_mode   = $this->is_test_mode_for_user( $user_id );

		$merchant_params_init = array(
			'DS_MERCHANT_AMOUNT'          => $order_total_sign,
			'DS_MERCHANT_ORDER'           => $orderid2,
			'DS_MERCHANT_MERCHANTCODE'    => $customer,
			'DS_MERCHANT_TERMINAL'        => $ds_merchant_terminal,
			'DS_MERCHANT_TRANSACTIONTYPE' => $transaction_type,
			'DS_MERCHANT_CURRENCY'        => $currency,
			'DS_MERCHANT_IDENTIFIER'      => $customer_token,
			'DS_MERCHANT_COF_INI'         => $cof_ini,
			'DS_MERCHANT_COF_TYPE'        => $cof_type,
			'DS_MERCHANT_COF_TXNID'       => $cof_txnid,
			'DS_MERCHANT_EXCEP_SCA'       => 'MIT',
			'DS_MERCHANT_EMV3DS'          => '{"threeDSInfo":"CardData"}',
			'DS_MERCHANT_DIRECTPAYMENT'   => 'true',
		);

		if ( ! empty( $ds_merchant_group ) ) {
			$merchant_params_init['DS_MERCHANT_GROUP'] = $ds_merchant_group;
		}

		$this->log_step( 'IniciaPeticion REST 5 (token R)' );
		WCRed()->log( 'redsys', 'REST payload (iniciaPeticion): ' . print_r( $merchant_params_init, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$payload_init  = $rest_client->build_signed_payload( $merchant_params_init, $secretsha256 );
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

		WCRed()->log( 'redsys', 'REST response (iniciaPeticion raw): ' . print_r( $response_init, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$validated_init = $rest_client->decode_and_validate_response( $response_init['decoded_body'], $secretsha256 );
		if ( is_wp_error( $validated_init ) ) {
			return $validated_init;
		}

		// iniciaPeticion returned an error (e.g. SIS0034 duplicate order). Abort before trataPeticion.
		if ( ! empty( $validated_init['error'] ) && ! empty( $validated_init['errorCode'] ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'iniciaPeticion error in pay_with_token_r: ' . $validated_init['errorCode'] );
			}
			return false;
		}

		WCRed()->log( 'redsys', 'REST response (iniciaPeticion decoded): ' . print_r( $validated_init, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$rest_init_params = $validated_init['params'];
		$ds_emv3ds_json   = $rest_init_params['Ds_EMV3DS'] ?? $rest_init_params['DS_EMV3DS'] ?? '';

		if ( is_array( $ds_emv3ds_json ) || is_object( $ds_emv3ds_json ) ) {
			$ds_emv3ds_json = wp_json_encode( $ds_emv3ds_json );
		}

		$respuesta              = ( ! empty( $ds_emv3ds_json ) && is_string( $ds_emv3ds_json ) ) ? json_decode( $ds_emv3ds_json ) : null;
		$protocol_version       = '';
		$three_dsserver_transid = '';

		if ( isset( $respuesta->protocolVersion ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$protocol_version = (string) $respuesta->protocolVersion; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}

		if ( isset( $respuesta->threeDSServerTransID ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$three_dsserver_transid = trim( $respuesta->threeDSServerTransID ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}

		if ( ! empty( $three_dsserver_transid ) ) {
			WCRed()->set_redsys_transient( 'threeDSServerTransID_' . $order_id, $three_dsserver_transid, 300 );
			WCRed()->set_redsys_transient( $three_dsserver_transid, $order_id, 300 );
			WCRed()->update_order_meta( $order_id, '_redsys_three_dsserver_transid', $three_dsserver_transid );

			// Persist minimal context keyed by transID for CRes fallback (block checkout).
			$challenge_ctx = array(
				'order_id'         => $order_id,
				'amount'           => $order_total_sign,
				'order'            => $orderid2,
				'merchantcode'     => $customer,
				'terminal'         => $ds_merchant_terminal,
				'transaction_type' => $transaction_type,
				'currency'         => $currency,
				'cof_ini'          => $cof_ini,
				'cof_type'         => $cof_type,
				'cof_txnid'        => $cof_txnid,
				'identifier'       => $customer_token,
				'secretsha256'     => $secretsha256,
				'final_notify_url' => $final_notify_url_with_order,
				'protocol_version' => $protocol_version,
				'excep_sca'        => 'MIT',
				'directpayment'    => 'true',
			);

			WCRed()->set_redsys_transient( 'redsys_challenge_ctx_' . $three_dsserver_transid, $challenge_ctx, 900 );

			// Persist also in order meta as a last-resort fallback for CRes.
			WCRed()->update_order_meta( $order_id, '_redsys_challenge_ctx', $challenge_ctx );

			$ctx_map                            = get_option( 'redsys_challenge_ctx_map', array() );
			$ctx_map[ $three_dsserver_transid ] = $challenge_ctx;
			update_option( 'redsys_challenge_ctx_map', $ctx_map, false );
		}

		if ( ! empty( $protocol_version ) ) {
			WCRed()->set_redsys_transient( 'protocolVersion_' . $order_id, $protocol_version, 300 );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$rest_init_params: ' . print_r( $rest_init_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', '$respuesta init: ' . print_r( $respuesta, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', '$protocol_version: ' . $protocol_version );
			WCRed()->log( 'redsys', '$three_dsserver_transid: ' . $three_dsserver_transid );
		}

		// Segunda llamada: trataPeticion REST 5 (token R).
		// Aquí NO montamos datos de navegador, solo usamos EMV3DS mínimo/apropiado para MIT.

		$merchant_params_auth = array(
			'DS_MERCHANT_AMOUNT'             => $order_total_sign,
			'DS_MERCHANT_ORDER'              => $orderid2,
			'DS_MERCHANT_MERCHANTCODE'       => $customer,
			'DS_MERCHANT_TERMINAL'           => $ds_merchant_terminal,
			'DS_MERCHANT_TRANSACTIONTYPE'    => $transaction_type,
			'DS_MERCHANT_CURRENCY'           => $currency,
			'DS_MERCHANT_IDENTIFIER'         => $customer_token,
			'DS_MERCHANT_COF_INI'            => $cof_ini,
			'DS_MERCHANT_COF_TYPE'           => $cof_type,
			'DS_MERCHANT_COF_TXNID'          => $cof_txnid,
			'DS_MERCHANT_EXCEP_SCA'          => 'MIT',
			'DS_MERCHANT_TITULAR'            => $merchan_name . ' ' . $merchant_lastnme,
			'DS_MERCHANT_PRODUCTDESCRIPTION' => WCRed()->clean_data( $product_description ),
			'DS_MERCHANT_DIRECTPAYMENT'      => 'true',
		);

		if ( ! empty( $ds_merchant_group ) ) {
			$merchant_params_auth['DS_MERCHANT_GROUP'] = $ds_merchant_group;
		}

		// EMV3DS para MIT R:
		// - Si Redsys devuelve Ds_EMV3DS en la init, lo reutilizamos tal cual.
		// - Si no, usamos un EMV3DS mínimo según tengamos o no protocolVersion/threeDSServerTransID.
		if ( ! empty( $ds_emv3ds_json ) && is_string( $ds_emv3ds_json ) ) {
			$merchant_params_auth['DS_MERCHANT_EMV3DS'] = $ds_emv3ds_json;
		} elseif ( ! empty( $protocol_version ) && ! empty( $three_dsserver_transid ) ) {
			$merchant_params_auth['DS_MERCHANT_EMV3DS'] = wp_json_encode(
				array(
					'threeDSInfo'          => 'AuthenticationData',
					'protocolVersion'      => $protocol_version,
					'threeDSServerTransID' => $three_dsserver_transid,
				)
			);
		} else {
			$merchant_params_auth['DS_MERCHANT_EMV3DS'] = '{"threeDSInfo":"CardData"}';
		}

		$this->log_step( 'trataPeticion REST 5 (token R)' );
		WCRed()->log( 'redsys', 'REST payload trataPeticion: ' . print_r( $merchant_params_auth, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$payload_auth  = $rest_client->build_signed_payload( $merchant_params_auth, $secretsha256 );
		$response_auth = $rest_client->send_request( $payload_auth, $test_mode );

		if ( is_wp_error( $response_auth ) ) {
			return $response_auth;
		}

		$validated_auth = $rest_client->decode_and_validate_response( $response_auth['decoded_body'], $secretsha256 );
		if ( is_wp_error( $validated_auth ) ) {
			return $validated_auth;
		}

		$params_auth = $validated_auth['params'];

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$params_auth: ' . print_r( $params_auth, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		$authorisationcode = $params_auth['Ds_AuthorisationCode'] ?? $params_auth['DS_AuthorisationCode'] ?? '';
		$redsys_order      = $params_auth['Ds_Order'] ?? $params_auth['DS_Order'] ?? '';
		$terminal          = $params_auth['Ds_Terminal'] ?? $params_auth['DS_Terminal'] ?? '';
		$currency_code     = $params_auth['Ds_Currency'] ?? $params_auth['DS_Currency'] ?? '';

		if ( $authorisationcode ) {
			WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );

			if ( WCRed()->check_order_has_sumo_subscriptions( $order->get_id() ) ) {
				if ( function_exists( 'sumo_save_subscription_payment_info' ) ) {
					sumo_save_subscription_payment_info(
						$order->get_id(),
						array(
							'payment_type'         => 'auto',
							'payment_method'       => 'redsys',
							'payment_key'          => $order->get_customer_id(),
							'payment_start_date'   => '',
							'payment_end_date'     => '',
							'payment_order_amount' => $order->get_total(),
						)
					);
				}
			}

			$order->payment_complete();

			// The status must reflect the EXECUTED transaction, not just the
			// setting: only a type 1 operation leaves a preauthorization to
			// confirm (fix 2026-06-11; before, a type 0 charge could be
			// stamped redsys-pre and the later capture failed with SIS0059).
			if ( '1' === $transaction_type ) {
				$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
			}

			if ( ! empty( $redsys_order ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_order_number_redsys', $redsys_order );
			}

			if ( ! empty( $terminal ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_terminal_redsys', $terminal );
			}

			if ( ! empty( $authorisationcode ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_redsys', $authorisationcode );
			}

			if ( ! empty( $currency_code ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_corruncy_code_redsys', $currency_code );
			}

			if ( ! empty( $secretsha256 ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_redsys_secretsha256', $secretsha256 );
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'payment_complete() token R' );
				WCRed()->log(
					'redsys',
					'Meta saved: _payment_order_number_redsys=' . $redsys_order . ' | _payment_terminal_redsys=' . $terminal . ' | _authorisation_code_redsys=' . $authorisationcode . ' | _corruncy_code_redsys=' . $currency_code . ' | _redsys_secretsha256=' . $secretsha256
				);
				WCRed()->log( 'redsys', 'Order status: ' . $order->get_status() );
				WCRed()->log( 'redsys', 'Returning success (token R)' );
			}

			do_action( 'redsys_post_payment_complete', $order->get_id() );
			return true;
		}

		$error        = WCRed()->get_error( $params_auth );
		$result_error = WCRed()->check_token_error( $order, $token_id, $params_auth );

		if ( 'delete_token' === $result_error ) {
			$order->add_order_note( __( 'Customer Token Removed, error ', 'woocommerce-redsys' ) . $error );
		} else {
			$order->add_order_note( __( 'There was and error. The error was: ', 'woocommerce-redsys' ) . $error );
		}

		do_action( 'redsys_post_payment_error', $order->get_id(), $error );
		return false;
	}

	/**
	 * Function pay_with_token_c
	 *
	 * @param  int    $order_id Order ID.
	 * @param  string $token_id Token ID.
	 * @return bool
	 */
	public function pay_with_token_c( $order_id, $token_id ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', 'Function pay_with_token_c( $order_id, $token_id )' );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$token_id: ' . $token_id );
			WCRed()->log( 'redsys', ' ' );
		}

		$customer_token_c = WCRed()->get_token_by_id( $token_id );
		$order            = WCRed()->get_order( $order_id );
		$currency_codes   = WCRed()->get_currencies();

		// Just in case, avoid fatal errors if order is not found.
		if ( ! $order ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Order not found in pay_with_token_c(). Aborting.' );
			}
			return false;
		}

		// Pay with 1 clic & token exist.
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$customer_token_c exist' );
			WCRed()->log( 'redsys', '$customer_token_c: ' . $customer_token_c );
			WCRed()->log( 'redsys', ' ' );
		}

		$order_total_sign  = WCRed()->redsys_amount_format( $order->get_total() );
		$orderid2          = WCRed()->prepare_order_number( $order_id );
		$user_id           = $order->get_customer_id();
		$customer          = $this->customer;
		$transaction_type  = WCRed()->order_needs_preauth( $order_id ) ? '1' : '0';
		$currency          = $currency_codes[ get_woocommerce_currency() ];
		$cof_ini           = 'N';
		$cof_type          = 'C';
		$cof_txnid         = WCRed()->get_txnid( $token_id );
		$secretsha256      = $this->get_redsys_sha256( $user_id );
		$ds_merchant_group = '';
		if ( ! empty( $this->merchantgroup ) ) {
			$ds_merchant_group = $this->merchantgroup;
		}
		$ds_merchant_terminal = $this->terminal;
		$description          = WCRed()->product_description( $order, $order_id );
		$merchan_name2        = WCRed()->clean_data( WCRed()->get_order_meta( $order_id, '_billing_first_name', true ) );
		$merchant_lastnme     = WCRed()->clean_data( WCRed()->get_order_meta( $order_id, '_billing_last_name', true ) );

		$use_token = WCRed()->maybe_use_token( $token_id );
		if ( ! $use_token ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Waiting 72h' );
			}
			$order->add_order_note( __( 'There was and error. Credit card blocked for 72h', 'woocommerce-redsys' ) );

			$blocked_message = esc_html__( 'There was and error. Credit card blocked for 72h', 'woocommerce-redsys' );

			do_action( 'redsys_post_payment_error', $order->get_id(), $error );
			wc_add_notice( $blocked_message, 'error' );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Returning failure due to 72h block (token R, checkout).' );
			}

			/*
			* Important: when using WooCommerce Blocks, process_payment()
			* MUST always return an array. Returning null would cause a fatal
			* in Automattic\WooCommerce\StoreApi\Legacy::process_legacy_payment().
			*/
			return array(
				'result'  => 'failure',
				'message' => $blocked_message,
			);
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
			WCRed()->log( 'redsys', '$orderid2: ' . $orderid2 );
			WCRed()->log( 'redsys', '$user_id: ' . $user_id );
			WCRed()->log( 'redsys', '$transaction_type: ' . $transaction_type );
			WCRed()->log( 'redsys', '$currency: ' . $currency );
			WCRed()->log( 'redsys', '$cof_ini: ' . $cof_ini );
			WCRed()->log( 'redsys', '$cof_type: ' . $cof_type );
			WCRed()->log( 'redsys', '$cof_txnid: ' . $cof_txnid );
			WCRed()->log( 'redsys', '$secretsha256: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'redsys', '$ds_merchant_terminal: ' . $ds_merchant_terminal );
			WCRed()->log( 'redsys', '$ds_merchant_group: ' . $ds_merchant_group );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( '000' === $order_total_sign || '0' === $order_total_sign || 0 === $order_total_sign ) {
			return true;
		}

		$excep_sca = '';
		if ( $order_total_sign <= 3000 && 'yes' === $this->lwvactive ) {
			$excep_sca = 'LWV';
			WCRed()->set_redsys_transient( $order_id . '_ds_merchant_excep_sca', 'LWV', 3600 );
		} elseif ( 'yes' === $this->traactive && $order_total_sign > 3000 && $order_total_sign <= ( 100 * (int) $this->traamount ) ) {
			$excep_sca = 'TRA';
			WCRed()->set_redsys_transient( $order_id . '_ds_merchant_excep_sca', 'TRA', 3600 );
		}

		WCRed()->set_redsys_transient( $order_id . '_ds_merchant_cof_ini', $cof_ini, 3600 );
		WCRed()->set_redsys_transient( $order_id . '_ds_merchant_cof_type', $cof_type, 3600 );
		WCRed()->set_redsys_transient( $order_id . '_insite_token_redsys', $customer_token_c, 3600 );
		WCRed()->set_redsys_transient( $order_id . '_insite_token_txnid', $cof_txnid, 3600 );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_cof_ini', $cof_ini );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_cof_type', $cof_type );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_token', $customer_token_c );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_txnid', $cof_txnid );

		WCRed()->set_redsys_transient( $order_id . '_insite_merchant_amount', $order_total_sign, 3600 );
		WCRed()->set_redsys_transient( $order_id . '_insite_merchant_order', $orderid2, 3600 );
		WCRed()->set_redsys_transient( $order_id . '_insite_merchantcode', $customer, 3600 );
		WCRed()->set_redsys_transient( $order_id . '_insite_terminal', $ds_merchant_terminal, 3600 );
		WCRed()->set_redsys_transient( $order_id . '_insite_transaction_type', $transaction_type, 3600 );
		WCRed()->set_redsys_transient( $order_id . '_insite_currency', $currency, 3600 );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_amount', $order_total_sign );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_order', $orderid2 );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_customer', $customer );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_terminal', $ds_merchant_terminal );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_transaction_type', $transaction_type );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_currency', $currency );
		WCRed()->update_order_meta( $order_id, '_redsys_cres_secret', $secretsha256 );

		$rest_client = $this->get_rest_client_instance();
		$test_mode   = $this->is_test_mode_for_user( $user_id );

		$merchant_params_init = array(
			'DS_MERCHANT_AMOUNT'             => $order_total_sign,
			'DS_MERCHANT_ORDER'              => $orderid2,
			'DS_MERCHANT_MERCHANTCODE'       => $customer,
			'DS_MERCHANT_TERMINAL'           => $ds_merchant_terminal,
			'DS_MERCHANT_TRANSACTIONTYPE'    => $transaction_type,
			'DS_MERCHANT_CURRENCY'           => $currency,
			'DS_MERCHANT_IDENTIFIER'         => $customer_token_c,
			'DS_MERCHANT_COF_INI'            => $cof_ini,
			'DS_MERCHANT_COF_TYPE'           => $cof_type,
			'DS_MERCHANT_COF_TXNID'          => $cof_txnid,
			'DS_MERCHANT_EMV3DS'             => '{"threeDSInfo":"CardData"}',
			'DS_MERCHANT_TITULAR'            => $merchan_name2 . ' ' . $merchant_lastnme,
			'DS_MERCHANT_PRODUCTDESCRIPTION' => WCRed()->clean_data( $description ),
		);

		if ( ! empty( $excep_sca ) ) {
			$merchant_params_init['DS_MERCHANT_EXCEP_SCA'] = $excep_sca;
		}
		if ( ! empty( $ds_merchant_group ) ) {
			$merchant_params_init['DS_MERCHANT_GROUP'] = $ds_merchant_group;
		}

		$this->log_step( 'IniciaPeticion REST 4 (token C)' );
		WCRed()->log( 'redsys', '$datos_entrada 1 (REST payload): ' . print_r( $merchant_params_init, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$payload_init  = $rest_client->build_signed_payload( $merchant_params_init, $secretsha256 );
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

		$validated_init = $rest_client->decode_and_validate_response( $response_init['decoded_body'], $secretsha256 );
		if ( is_wp_error( $validated_init ) ) {
			return $validated_init;
		}

		// iniciaPeticion returned an error (e.g. SIS0034 duplicate order). Abort before trataPeticion.
		if ( ! empty( $validated_init['error'] ) && ! empty( $validated_init['errorCode'] ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'iniciaPeticion error in pay_with_token_c: ' . $validated_init['errorCode'] );
			}
			return new \WP_Error(
				'redsys_error_code',
				/* translators: %s: Redsys error code */
				sprintf( __( 'Redsys REST error code: %s', 'woocommerce-redsys' ), $validated_init['errorCode'] ),
				array( 'errorCode' => $validated_init['errorCode'] )
			);
		}

		$rest_init_params = $validated_init['params'];
		$ds_emv3ds_json   = $rest_init_params['Ds_EMV3DS'] ?? $rest_init_params['DS_EMV3DS'] ?? '';
		if ( is_array( $ds_emv3ds_json ) || is_object( $ds_emv3ds_json ) ) {
			$ds_emv3ds_json = wp_json_encode( $ds_emv3ds_json );
		}

		$respuesta              = ( ! empty( $ds_emv3ds_json ) && is_string( $ds_emv3ds_json ) ) ? json_decode( $ds_emv3ds_json ) : null;
		$protocol_version       = '';
		$three_dsserver_transid = '';

		if ( isset( $respuesta->protocolVersion ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$protocol_version = (string) $respuesta->protocolVersion; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		if ( isset( $respuesta->threeDSServerTransID ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$three_dsserver_transid = trim( $respuesta->threeDSServerTransID ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$xml_retorno 10: ' . print_r( $rest_init_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', '$respuesta: ' . print_r( $respuesta, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', 'protocolVersion: ' . $protocol_version );
			WCRed()->log( 'redsys', 'threeDSServerTransID: ' . $three_dsserver_transid );
		}

		// Map threeDSServerTransID to order_id from init.
		if ( ! empty( $three_dsserver_transid ) ) {
			WCRed()->set_redsys_transient( 'threeDSServerTransID_' . $order_id, $three_dsserver_transid, 900 );
			WCRed()->set_redsys_transient( $three_dsserver_transid, $order_id, 900 );
			WCRed()->set_redsys_transient( 'protocolVersion_' . $order_id, $protocol_version, 900 );
			WCRed()->update_order_meta( $order_id, '_redsys_three_dsserver_transid', $three_dsserver_transid );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Mapped threeDSServerTransID to order: ' . $three_dsserver_transid . ' => ' . $order_id );
			}
		}

				// Final notify URL for 3DS2 Authentication (required notificationURL).
		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}

		$final_notify_url = add_query_arg(
			array(
				'order'    => $order_id,
				'order_id' => $order_id,
			),
			$final_notify_url
		);

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$final_notify_url (token C auth): ' . $final_notify_url );
		}

		// Save notify URL as before.
		WCRed()->set_redsys_transient( 'final_notify_url_' . $order_id, $final_notify_url, 300 );

		// Save notify URL as before.
		WCRed()->set_redsys_transient( 'final_notify_url_' . $order_id, $final_notify_url, 300 );

		// Browser Accept header.
		$browser_accept_header = WCRed()->get_order_meta( $order_id, '_accept_headers', true );

		if ( empty( $browser_accept_header ) && isset( $_SERVER['HTTP_ACCEPT'] ) ) {
			// Fallback to current request header (Blocks will usually be application/json here).
			$browser_accept_header = wp_unslash( $_SERVER['HTTP_ACCEPT'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		if ( empty( $browser_accept_header ) ) {
			// Safe default for browser Accept header.
			$browser_accept_header = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
		}

		/*
		* WooCommerce Blocks runs the checkout inside a JSON REST request, so
		* $_SERVER['HTTP_ACCEPT']
		* Redsys does not accept that value as a valid browserAcceptHeader and
		* returns SIS0584 for token C payments. If we detect that kind of value,
		* fallback to a standard browser Accept header.
		*/
		if ( 0 === strpos( $browser_accept_header, 'application/json' ) ) {
			$browser_accept_header = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
		}

		$browser_color_depth   = WCPSD2()->get_profundidad_color( $order_id );
		$browser_language      = WCPSD2()->get_idioma_navegador( $order_id );
		$browser_screen_height = WCPSD2()->get_altura_pantalla( $order_id );
		$browser_screen_width  = WCPSD2()->get_anchura_pantalla( $order_id );
		$browser_tz            = WCPSD2()->get_tz_horaria( $order_id );
		$browser_user_agent    = WCPSD2()->get_agente_navegador( $order_id );
		$java_enabled          = WCPSD2()->get_browserjavaenabled( $order_id );
		$user_ip               = WCRed()->get_the_ip();

		$datos_usuario = array(
			'threeDSInfo'              => 'AuthenticationData',
			'protocolVersion'          => $protocol_version,
			'browserAcceptHeader'      => WCRed()->clean_data( $browser_accept_header ),
			'browserColorDepth'        => $browser_color_depth,
			'browserIP'                => (string) $user_ip,
			'browserJavaEnabled'       => $java_enabled,
			'browserJavascriptEnabled' => $java_enabled,
			'browserLanguage'          => $browser_language,
			'browserScreenHeight'      => $browser_screen_height,
			'browserScreenWidth'       => $browser_screen_width,
			'browserTZ'                => $browser_tz,
			'browserUserAgent'         => $browser_user_agent,
			'threeDSServerTransID'     => (string) $three_dsserver_transid,
			'notificationURL'          => (string) $final_notify_url,
			'threeDSCompInd'           => 'N', // Always N: 3DS Method browser redirect skipped (Safari/ITP blank screen).
		);

		$acctinfo = WCPSD2()->get_acctinfo( $order, $datos_usuario, $user_id );

		// Ensure notificationURL is present for 3DS flows (block checkout).
		if ( ! empty( $final_notify_url ) && ! empty( $acctinfo ) ) {
			if ( is_string( $acctinfo ) ) {
				$acctinfo_arr = json_decode( $acctinfo, true );
			} else {
				$acctinfo_arr = $acctinfo;
			}
			if ( is_array( $acctinfo_arr ) && ( empty( $acctinfo_arr['notificationURL'] ) || '' === (string) $acctinfo_arr['notificationURL'] ) ) {
				$acctinfo_arr['notificationURL'] = (string) $final_notify_url;
				$acctinfo                        = wp_json_encode( $acctinfo_arr );
			}
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$browser_accept_header: ' . WCRed()->clean_data( $browser_accept_header ) );
			WCRed()->log( 'redsys', '$browser_user_agent: ' . $browser_user_agent );
			WCRed()->log( 'redsys', '$browser_color_depth: ' . $browser_color_depth );
			WCRed()->log( 'redsys', '$browser_language: ' . $browser_language );
			WCRed()->log( 'redsys', '$browser_screen_height: ' . $browser_screen_height );
			WCRed()->log( 'redsys', '$browser_screen_width: ' . $browser_screen_width );
			WCRed()->log( 'redsys', '$browser_tz: ' . $browser_tz );
			WCRed()->log( 'redsys', '$java_enabled: ' . $java_enabled );
			WCRed()->log( 'redsys', '$user_ip: ' . $user_ip );
			WCRed()->log( 'redsys', '$acctinfo: ' . $acctinfo );
		}

		$merchant_params_auth = array(
			'DS_MERCHANT_AMOUNT'             => $order_total_sign,
			'DS_MERCHANT_ORDER'              => $orderid2,
			'DS_MERCHANT_MERCHANTCODE'       => $customer,
			'DS_MERCHANT_TERMINAL'           => $ds_merchant_terminal,
			'DS_MERCHANT_TRANSACTIONTYPE'    => $transaction_type,
			'DS_MERCHANT_CURRENCY'           => $currency,
			'DS_MERCHANT_IDENTIFIER'         => $customer_token_c,
			'DS_MERCHANT_COF_INI'            => $cof_ini,
			'DS_MERCHANT_COF_TYPE'           => $cof_type,
			'DS_MERCHANT_COF_TXNID'          => $cof_txnid,
			'DS_MERCHANT_TITULAR'            => $merchan_name2 . ' ' . $merchant_lastnme,
			'DS_MERCHANT_PRODUCTDESCRIPTION' => WCRed()->clean_data( $description ),
		);

		if ( ! empty( $excep_sca ) ) {
			$merchant_params_auth['DS_MERCHANT_EXCEP_SCA'] = $excep_sca;
		}
		if ( ! empty( $ds_merchant_group ) ) {
			$merchant_params_auth['DS_MERCHANT_GROUP'] = $ds_merchant_group;
		}

		if ( ! empty( $acctinfo ) ) {
			$merchant_params_auth['DS_MERCHANT_EMV3DS'] = $acctinfo;
		} elseif ( ! empty( $protocol_version ) && ! empty( $three_dsserver_transid ) ) {
			$merchant_params_auth['DS_MERCHANT_EMV3DS'] = wp_json_encode(
				array(
					'threeDSInfo'          => 'AuthenticationData',
					'protocolVersion'      => $protocol_version,
					'threeDSServerTransID' => $three_dsserver_transid,
				)
			);
		} else {
			$merchant_params_auth['DS_MERCHANT_EMV3DS'] = '{"threeDSInfo":"CardData"}';
		}

		$this->log_step( 'REST trataPeticion token C' );
		WCRed()->log( 'redsys', 'REST payload: ' . print_r( $merchant_params_auth, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$validated_auth = $this->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode );
		if ( is_wp_error( $validated_auth ) ) {
			return $validated_auth;
		}

		$params_auth         = $validated_auth;
		$emv3ds_raw          = $params_auth['Ds_EMV3DS'] ?? $params_auth['DS_EMV3DS'] ?? '';
		$three_ds_info       = '';
		$acs_url             = '';
		$creq                = '';
		$three_ds_method_url = '';
		$md                  = ''; // Avoid undefined variable notices.

		if ( ! empty( $emv3ds_raw ) ) {
			if ( is_string( $emv3ds_raw ) ) {
				$decoded_emv3ds = json_decode( $emv3ds_raw, true );
			} else {
				$decoded_emv3ds = $emv3ds_raw;
			}

			if ( is_array( $decoded_emv3ds ) ) {
				$three_ds_info       = $decoded_emv3ds['threeDSInfo'] ?? '';
				$acs_url             = $decoded_emv3ds['acsURL'] ?? '';
				$creq                = $decoded_emv3ds['creq'] ?? '';
				$three_ds_method_url = $decoded_emv3ds['threeDSMethodURL'] ?? '';

				// If Redsys sends again the 3DS Server Trans ID and protocol version, update them.
				if ( ! empty( $decoded_emv3ds['threeDSServerTransID'] ) ) {
					$three_dsserver_transid = sanitize_text_field( $decoded_emv3ds['threeDSServerTransID'] );
				}
				if ( ! empty( $decoded_emv3ds['protocolVersion'] ) ) {
					$protocol_version = sanitize_text_field( $decoded_emv3ds['protocolVersion'] );
				}

				// Always keep mapping and protocol transients in sync.
				if ( ! empty( $three_dsserver_transid ) ) {
					WCRed()->set_redsys_transient( 'threeDSServerTransID_' . $order_id, $three_dsserver_transid, 900 );
					WCRed()->set_redsys_transient( $three_dsserver_transid, $order_id, 900 );
					WCRed()->set_redsys_transient( 'protocolVersion_' . $order_id, $protocol_version, 900 );
					WCRed()->update_order_meta( $order_id, '_redsys_three_dsserver_transid', $three_dsserver_transid );

					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Updated 3DS mapping from auth EMV3DS: ' . $three_dsserver_transid . ' => ' . $order_id );
					}
				}
			}
		}

		$authorisationcode = $params_auth['Ds_AuthorisationCode'] ?? $params_auth['DS_AuthorisationCode'] ?? '';
		$redsys_order      = $params_auth['Ds_Order'] ?? $params_auth['DS_Order'] ?? '';
		$terminal          = $params_auth['Ds_Terminal'] ?? $params_auth['DS_Terminal'] ?? '';
		$currency_code     = $params_auth['Ds_Currency'] ?? $params_auth['DS_Currency'] ?? '';

		if ( $authorisationcode ) {

			WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );

			if ( WCRed()->check_order_has_sumo_subscriptions( $order->get_id() ) ) {
				if ( function_exists( 'sumo_save_subscription_payment_info' ) ) {
					sumo_save_subscription_payment_info(
						$order->get_id(),
						array(
							'payment_type'         => 'auto',
							'payment_method'       => 'redsys',
							'payment_key'          => $order->get_customer_id(),
							'payment_start_date'   => '',
							'payment_end_date'     => '',
							'payment_order_amount' => $order->get_total(),
						)
					);
				}
			}

			$order->payment_complete();

			$needs_preauth = WCRed()->order_needs_preauth( $order->get_id() );
			if ( $needs_preauth ) {
				$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
			}

			if ( ! empty( $redsys_order ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_order_number_redsys', $redsys_order );
			}
			if ( ! empty( $terminal ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_terminal_redsys', $terminal );
			}
			if ( ! empty( $authorisationcode ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_redsys', $authorisationcode );
			}
			if ( ! empty( $currency_code ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_corruncy_code_redsys', $currency_code );
			}
			if ( ! empty( $secretsha256 ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_redsys_secretsha256', $secretsha256 );
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'payment_complete() token C' );
				WCRed()->log(
					'redsys',
					'Meta saved: _payment_order_number_redsys=' . $redsys_order .
					' | _payment_terminal_redsys=' . $terminal .
					' | _authorisation_code_redsys=' . $authorisationcode .
					' | _corruncy_code_redsys=' . $currency_code .
					' | _redsys_secretsha256=' . $secretsha256
				);
				WCRed()->log( 'redsys', 'Order status: ' . $order->get_status() );
				WCRed()->log( 'redsys', 'Returning success (token C)' );
			}

			do_action( 'redsys_post_payment_complete', $order->get_id() );

			return 'success';

		} elseif ( 'ChallengeRequest' === $three_ds_info ) {

			WCRed()->set_redsys_transient( 'threeDSInfo_' . $order_id, $three_ds_info, 900 );

			if ( ! empty( $acs_url ) ) {
				WCRed()->set_redsys_transient( 'acsURL_' . $order_id, $acs_url, 900 );
			}
			if ( ! empty( $creq ) ) {
				WCRed()->set_redsys_transient( 'creq_' . $order_id, $creq, 900 );
			}

			// Keep compatibility with old logic, but base retrieval on threeDSServerTransID + order_id.
			WCRed()->set_redsys_transient( 'amount_' . $order_id, $order_total_sign, 900 );
			WCRed()->set_redsys_transient( 'order_' . $order_id, $orderid2, 900 );
			WCRed()->set_redsys_transient( 'merchantcode_' . $order_id, $customer, 900 );
			WCRed()->set_redsys_transient( 'terminal_' . $order_id, $ds_merchant_terminal, 900 );
			WCRed()->set_redsys_transient( 'currency_' . $order_id, $currency, 900 );
			WCRed()->set_redsys_transient( 'identifier_' . $order_id, $customer_token_c, 900 );
			WCRed()->set_redsys_transient( 'cof_ini_' . $order_id, $cof_ini, 900 );
			WCRed()->set_redsys_transient( 'cof_type_' . $order_id, $cof_type, 900 );
			WCRed()->set_redsys_transient( 'cof_txnid_' . $order_id, $cof_txnid, 900 );
			WCRed()->set_redsys_transient( 'final_notify_url_' . $order_id, $final_notify_url, 900 );

			// Reinforce: ensure threeDSServerTransID still points to this order.
			if ( ! empty( $three_dsserver_transid ) ) {
				WCRed()->set_redsys_transient( 'threeDSServerTransID_' . $order_id, $three_dsserver_transid, 900 );
				WCRed()->set_redsys_transient( $three_dsserver_transid, $order_id, 900 );
			}

			return 'ChallengeRequest';

		}
		// 3DS Method (browser) intentionally skipped: never redirect the browser to
		// threeDSMethodURL (Safari/ITP blank screen). We always send threeDSCompInd='N'
		// above; if the bank still asks for the method we fall through to error handling.

		$error        = WCRed()->get_error( $params_auth );
		$result_error = WCRed()->check_token_error( $order, $token_id, $params_auth );

		if ( 'delete_token' === $result_error ) {
			$order->add_order_note( __( 'Customer Token Removed, error ', 'woocommerce-redsys' ) . $error );
		} else {
			$order->add_order_note( __( 'There was and error. The error was: ', 'woocommerce-redsys' ) . $error );
		}

		do_action( 'redsys_post_payment_error', $order->get_id(), $error );

		return false;
	}


	/**
	 * Process the payment and return the result
	 *
	 * @param int $order_id Order ID.
	 */
	public function process_payment( $order_id ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '  Function process_payment()  ' );
			WCRed()->log( 'redsys', '/****************************/' );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '  $_POST: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', '/****************************/' );
		}

		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}

		$order                = WCRed()->get_order( $order_id );
		$user_id              = $order->get_customer_id();
		$usetokensdirect      = $this->usetokensdirect;
		$terminal2            = $this->terminal2;
		$terminal             = $this->terminal;
		$use_token            = WCRed()->get_redsys_transient( $order_id . '_redsys_use_token' );
		$token_type           = WCRed()->get_redsys_transient( $order_id . '_redsys_token_type' );
		$url_ok               = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
		$rneeds_payment       = WCRed()->get_redsys_transient( $order_id . '_redsys_needs_payment' );
		$tokennum             = WCRed()->get_redsys_transient( $order_id . '_redsys_use_token' );
		$save_token           = WCRed()->get_redsys_transient( $order_id . '_redsys_save_token' );
		$contais_subscription = WCRed()->order_contains_subscription( $order->get_id() );
		$product_description  = WCRed()->product_description( $order, 'redsys' );
		$merchan_name         = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$merchant_lastnme     = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );

		if ( isset( $_POST['wc-redsys-new-payment-method'] ) && 1 === (int) $_POST['wc-redsys-new-payment-method'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$need_token     = true;
			$is_subcription = WCRed()->order_contains_subscription( $order_id );
			if ( $is_subcription ) {
				$_POST['token']              = 'add';
				$_POST['_redsys_token_type'] = 'R';
				$_POST['_redsys_save_token'] = 'yes';
				$token_type                  = 'R';
				$save_token                  = 'yes';
			} else {
				$_POST['token']              = 'add';
				$_POST['_redsys_token_type'] = 'C';
				$_POST['_redsys_save_token'] = 'yes';
				$token_type                  = 'C';
				$save_token                  = 'yes';
			}
		} else {
			$need_token = false;
		}

		if ( isset( $_POST['wc-redsys-payment-token'] ) && ! empty( $_POST['wc-redsys-payment-token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$token_id                    = wc_clean( wp_unslash( $_POST['wc-redsys-payment-token'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
			$_POST['token']              = wc_clean( wp_unslash( $_POST['wc-redsys-payment-token'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
			$_POST['_redsys_token_type'] = WCRed()->get_token_type( $token_id );
			$use_token                   = wc_clean( wp_unslash( $_POST['wc-redsys-payment-token'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		}

		if ( isset( $_POST['token'] ) && isset( $_POST['_redsys_token_type'] ) && 'add' !== $_POST['token'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$token_type = sanitize_text_field( wp_unslash( $_POST['_redsys_token_type'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Missing
			$tokennum   = sanitize_text_field( wp_unslash( $_POST['token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$use_token  = sanitize_text_field( wp_unslash( $_POST['token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			WCRed()->set_redsys_transient( $order_id . '$token_type', $token_type, 36000 );
		}

		if ( isset( $_POST['token'] ) && isset( $_POST['_redsys_save_token'] ) && 'add' === $_POST['token'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$token_type = sanitize_text_field( wp_unslash( $_POST['_redsys_token_type'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Missing
			$tokennum   = 'no';
			$use_token  = 'no';
			$save_token = sanitize_text_field( wp_unslash( $_POST['_redsys_save_token'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Missing
			WCRed()->set_redsys_transient( $order_id . '_redsys_use_token', $use_token, 36000 );
			WCRed()->set_redsys_transient( $order_id . '_insite_use_token', sanitize_text_field( wp_unslash( $_POST['token'] ) ), 36000 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			WCRed()->set_redsys_transient( $order_id . '_redsys_token_type', $token_type, 36000 );
			WCRed()->set_redsys_transient( $order_id . '_redsys_save_token', $save_token, 36000 );
		}

		if ( isset( $_POST['_redsys_save_token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$save_token = sanitize_text_field( wp_unslash( $_POST['_redsys_save_token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			WCRed()->set_redsys_transient( $order_id . '_redsys_save_token', $save_token, 3600 );
		}

		if ( empty( $token_type ) && empty( $tokennum ) && $contais_subscription ) {
			$save_token = 'yes';
			$token_type = 'R';
			$tokennum   = 'no';
			$use_token  = 'no';
		}

		// Es un cambio de método de pago en la suscripción.
		if ( function_exists( 'wcs_is_subscription' ) ) {
			if ( wcs_is_subscription( $order_id ) ) {
				$save_token = 'yes';
				$token_type = 'R';
				$tokennum   = 'no';
				$use_token  = 'no';
				WCRed()->set_redsys_transient( $order_id . '_redsys_use_token', $use_token, 36000 );
				WCRed()->set_redsys_transient( $order_id . '_insite_use_token', sanitize_text_field( wp_unslash( $_POST['token'] ) ), 36000 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				WCRed()->set_redsys_transient( $order_id . '_redsys_token_type', $token_type, 36000 );
				WCRed()->set_redsys_transient( $order_id . '_redsys_save_token', $save_token, 36000 );
			}
		}

		$selected_token = '';
		if ( isset( $_POST['token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$selected_token = sanitize_text_field( wp_unslash( $_POST['token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( isset( $_POST['_redsys_token_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$token_type = sanitize_text_field( wp_unslash( $_POST['_redsys_token_type'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Missing
			WCRed()->set_redsys_transient( $order_id . '_redsys_token_type', $token_type, 3600 );
		}
		$token_choice_add = ( 'add' === $selected_token );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$user_id: ' . $user_id );
			WCRed()->log( 'redsys', '$usetokensdirect: ' . $usetokensdirect );
			WCRed()->log( 'redsys', '$terminal2: ' . $terminal2 );
			WCRed()->log( 'redsys', '$terminal: ' . $terminal );
			WCRed()->log( 'redsys', '$use_token: ' . $use_token );
			WCRed()->log( 'redsys', '$token_type: ' . $token_type );
			WCRed()->log( 'redsys', '$url_ok: ' . $url_ok );
			WCRed()->log( 'redsys', '$tokennum: ' . $tokennum );
			WCRed()->log( 'redsys', '$save_token: ' . $save_token );
		}

		if ( isset( $_SERVER['HTTP_ACCEPT'] ) ) {
			$http_accept = wp_unslash( $_SERVER['HTTP_ACCEPT'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			WCRed()->update_order_meta( $order_id, '_accept_headers', $http_accept );
			update_user_meta( $user_id, '_accept_headers', $http_accept );
		} else {
			$http_accept = 'null';
			WCRed()->update_order_meta( $order_id, '_accept_headers', $http_accept );
			update_user_meta( $user_id, '_accept_headers', $http_accept );
		}

		if ( empty( $tokennum ) ) {
			$tokennum = 'no';
		}

		// === FLUJO TOKEN DIRECTO (C o R) ===.
		if ( 'no' !== $tokennum ) { // Using Token.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Using Token' );
			}
			if ( $order->get_total() > 0 ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Order bigger 0' );
				}
				$token_type = WCRed()->get_redsys_transient( $order_id . '_redsys_token_type' );
				if ( 'R' === $token_type ) {
					$use_token = WCRed()->maybe_use_token( $tokennum );
					if ( ! $use_token ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Waiting 72h' );
						}
						$order->add_order_note( esc_html__( 'There was and error. Credit card blocked for 72h', 'woocommerce-redsys' ) );
						do_action( 'redsys_post_payment_error', $order->get_id(), __( 'There was and error. Credit card blocked for 72h', 'woocommerce-redsys' ) );
						return array(
							'result'  => 'failure',
							'message' => __( 'There was and error. Credit card blocked for 72h', 'woocommerce-redsys' ),
						);
					}
					$result = $this->pay_with_token_r( $order_id, $tokennum );
					if ( $result ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Pago mediante token CORRECTO' );
							WCRed()->log( 'redsys', 'return 1' );
						}
						return array(
							'result'   => 'success',
							'redirect' => add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ),
						);
					} else {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Pago mediante token FALLIDO' );
						}
						$error = __( 'We are having trouble charging the card, please try another one.', 'woocommerce-redsys' );
						do_action( 'redsys_post_payment_error', $order->get_id(), $error );
						return array(
							'result'  => 'failure',
							'message' => $error,
						);
					}
				} else {
					$result = $this->pay_with_token_c( $order_id, $tokennum );
					if ( 'success' === $result ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '$result: success' );
							WCRed()->log( 'redsys', 'return 2' );
						}
						return array(
							'result'   => 'success',
							'redirect' => add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ),
						);
					} elseif ( 'ChallengeRequest' === $result ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '$result: ChallengeRequest' );
							WCRed()->log( 'redsys', 'return 3' );
						}
						return array(
							'result'   => 'success',
							'redirect' => $order->get_checkout_payment_url( true ) . '#3DSform',
						);
					} else {
						// Token C payment failed (e.g. SIS0572). Do not fall through to redirect.
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'pay_with_token_c() failed. $result: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
						}
						$error_msg = is_wp_error( $result ) ? $result->get_error_message() : __( 'We are having trouble charging the card, please try another one.', 'woocommerce-redsys' );
						do_action( 'redsys_post_payment_error', $order->get_id(), $error_msg );
						// Do NOT use wc_add_notice() here: in Blocks checkout, stale notices
						// from a failed attempt get converted to exceptions by
						// NoticeHandler::convert_notices_to_exceptions() on the NEXT attempt,
						// blocking process_payment() from running. The 'message' key in the
						// return array is enough — Legacy::process_legacy_payment() throws a
						// RouteException with it (line 64).
						return array(
							'result'  => 'failure',
							'message' => $error_msg,
						);
					}
				}
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Token dont Needed, 0 card' );
					WCRed()->log( 'redsys', 'payment_complete() 9' );
					WCRed()->log( 'redsys', 'return 5' );
				}
				$order->payment_complete();
				do_action( 'redsys_post_payment_complete', $order->get_id() );
				return array(
					'result'   => 'success',
					'redirect' => add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ),
				);
			}
		}

		// === FLUJOS SIN TOKEN DIRECTO (REDIRECCIÓN / SUSCRIPCIONES) ===.
		$customer_token_r    = WCRed()->get_redsys_users_token( 'R' );
		$customer_token_c    = WCRed()->get_redsys_users_token( 'C' );
		$customer_token_r_id = WCRed()->get_redsys_users_token( 'R', 'id' );
		$customer_token_c_id = WCRed()->get_redsys_users_token( 'C', 'id' );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$psd2: YES' );
			WCRed()->log( 'redsys', '$usetokensdirect: YES' );
			WCRed()->log( 'redsys', '$customer_token_r: ' . $customer_token_r );
			WCRed()->log( 'redsys', '$customer_token_c: ' . $customer_token_c );
			WCRed()->log( 'redsys', ' ' );
		}

		$is_subscription_order = (
			( $contais_subscription && 'yes' !== $this->subsusetokensdisable ) ||
			( function_exists( 'wcs_is_subscription' ) && wcs_is_subscription( $order_id ) )
		);

		$is_new_subscription_r_token = (
			$is_subscription_order
			&& 'R' === $token_type
			&& 'yes' === $save_token
			&& ( empty( $tokennum ) || 'no' === $tokennum )
			&& ( empty( $use_token ) || 'no' === $use_token )
		);

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$is_subscription_order: ' . ( $is_subscription_order ? 'yes' : 'no' ) );
			WCRed()->log( 'redsys', '$is_new_subscription_r_token: ' . ( $is_new_subscription_r_token ? 'yes' : 'no' ) );
		}

		if ( $is_subscription_order ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'order contains subscription & token is not disabled' );
			}

			// RENOVACIÓN / USO DE TOKEN R EXISTENTE (MIT), NO PRIMERA SUSCRIPCIÓN CON TARJETA NUEVA.
			if ( ! $is_new_subscription_r_token && ! $token_choice_add && $customer_token_r && 'no' !== $tokennum && function_exists( 'wcs_is_subscription' ) && ! wcs_is_subscription( $order_id ) ) {
				$token_to_use = $customer_token_r_id ? $customer_token_r_id : $tokennum;
				$result       = $this->pay_with_token_r( $order_id, $token_to_use );
				if ( true === $result ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Pago mediante token R CORRECTO (checkout subscripción)' );
					}
					return array(
						'result'   => 'success',
						'redirect' => add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ),
					);
				}
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Pago mediante token R FALLIDO (checkout subscripción)' );
				}
				$error = __( 'We are having trouble charging the card, please try another one.', 'woocommerce-redsys' );
				do_action( 'redsys_post_payment_error', $order->get_id(), $error );
				wc_add_notice( $error, 'error' );
				return;
			}

			// Cualquier otro caso de suscripción (incluida primera suscripción con tarjeta nueva / Token R nuevo):
			// redirección a Redsys para flujo CIT + creación de Token R.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '/*************************************************************/' );
				WCRed()->log( 'redsys', '  Subscription flow without usable R token, redirecting to Redsys  ' );
				if ( $is_new_subscription_r_token ) {
					WCRed()->log( 'redsys', '  Detected FIRST subscription with new R token (save_token=yes, token_type=R, tokennum=no)  ' );
				}
				WCRed()->log( 'redsys', '/*************************************************************/' );
			}

			// Forzamos que se guarde Token R en el callback de Redsys.
			WCRed()->set_redsys_transient( $order->get_id() . '_redsys_save_token', 'yes', 36000 );
			WCRed()->set_redsys_transient( $order->get_id() . '_redsys_token_type', 'R', 36000 );

			$redirect = WCRed()->get_url_redsys_payment( $order_id, $final_notify_url );
			if ( 'iframe' === $this->usebrowserreceipt ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Utilizando Modal para pago (subscription)' );
					WCRed()->log( 'redsys', 'return subscription redirect iframe' );
				}
				return array(
					'result'   => 'success',
					'redirect' => '?order_id=' . $order_id . '&method=redsys#open-popup',
					'order_id' => $order_id,
					'url'      => $redirect,
				);
			}
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Subscription fallback redirect to Redsys: ' . $redirect );
				WCRed()->log( 'redsys', 'return subscription redirect' );
			}
			return array(
				'result'   => 'success',
				'redirect' => $redirect,
			);

		} else {
			// Pedido normal (no suscripción): redirección clásica a Redsys.
			$redirect = WCRed()->get_url_redsys_payment( $order_id, $final_notify_url );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Checkout redirect to Redsys: ' . $redirect );
			}
			if ( 'iframe' === $this->usebrowserreceipt ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'return checkout redirect iframe' );
				}
				return array(
					'result'   => 'success',
					'redirect' => '?order_id=' . $order_id . '&method=redsys#open-popup',
					'order_id' => $order_id,
					'url'      => $redirect,
				);
			}
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'return checkout redirect' );
			}
			return array(
				'result'   => 'success',
				'redirect' => $redirect,
			);
		}
	}
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public function add_ajax_url_header() {
		if ( is_wc_endpoint_url( 'order-pay' ) ) {
			echo '<script type="text/javascript">var ajaxurl = "' . esc_url( admin_url( 'admin-ajax.php' ) ) . '";</script>';
		}
	}
	/**
	 * Validate frontend fields.
	 *
	 * @return bool
	 */
	public function validate_fields() {
		return true;
	}

	/**
	 * Payment_fields function.
	 */
	public function payment_fields() {

		if ( is_checkout() ) {
			$allowed_html        = array(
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
			);
			$allowed_html_filter = apply_filters( 'redsys_kses_descripcion', $allowed_html );
			echo '
				<style>
					.payment_method_redsys .input-wrap {
						height: 60px !important;
						margin-left: -8px;
						margin-bottom: 15px;
					}
					#payment .payment_methods li .payment_box fieldset.card-saved {
						padding-top: 0;
						padding-bottom: 15px;
						font-size: .875em;
						line-height: 1.4em;
					}
					#payment .payment_methods li .payment_box fieldset input[type="radio"] + label,
					#payment .payment_methods li .payment_box fieldset input[type="checkbox"] + label {
						margin-left: 6px;
					}
					.payment_box fieldset.card-saved div {
						padding-bottom: 5px;
					}
					.token-wrap {
						margin: 15px 0 15px;
					}
				</style>
	
				<div class="payment_method_redsys">
					<fieldset class="card-saved">
						<p>
							' . wp_kses( $this->description, $allowed_html_filter ) . '
						</p>';
			$the_card = WC()->cart->get_cart();
			if ( ( 'yes' === $this->usetokens && is_user_logged_in() ) || 'R' === WCRed()->check_card_for_subscription( $the_card ) ) {
				$user_id           = get_current_user_id();
				$token_type_needed = WCRed()->check_card_for_subscription( $the_card );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '$token_type_needed: ' . $token_type_needed );
				}
				if ( WCRed()->check_tokens_exist( $user_id, $token_type_needed ) ) {
					$there_are_tokens = true;
					if ( 'R' === $token_type_needed ) {
						$need_token = 'yes';
					} else {
						$need_token = 'no';
					}
				} else {
					$there_are_tokens = false;
					if ( 'R' === $token_type_needed ) {
						$need_token = 'yes';
					} else {
						$need_token = 'no';
					}
				}
				echo '<div>';
				if ( $there_are_tokens ) {
					echo '<ul>';
					WCRed()->get_all_tokens_checkout( $user_id, $token_type_needed );
					echo '<input class="input-radio" type="radio" id="new" name="token" value="add" checked>';
					echo '<label for="new">' . esc_html__( 'Use a new payment method', 'woocommerce-redsys' ) . '</label>';
					echo '<input type="hidden" id="_redsys_token_type" name="_redsys_token_type" value="' . esc_html( $token_type_needed ) . '"></>';
					echo '</ul>';
				}

				if ( 'no' === $need_token ) {
					echo '<div id="redsys_save_token">';
					echo '<p><label><input type="checkbox" id="_redsys_save_token" name="_redsys_save_token" value="yes"> ' . esc_html__( 'Save payment information to my account for future purchases.', 'woocommerce-redsys' ) . '</label></p>';
					echo '</div>';
				} else {
					$text        = __( 'We need to store your credit card for future payments. It will be stored by our bank, so it is totally safe.', 'woocommerce-redsys' );
					$text_filter = apply_filters( 'redsys_text_get_token', $text );
					echo esc_html( $text_filter ) . '<input type="hidden" id="_redsys_save_token" name="_redsys_save_token" value="yes">';
				}
				echo '</div>';
			}
			do_action( 'redsys_payment_fields' );

			// Preauthotization.
			if ( WCRed()->check_card_preauth( $the_card ) ) {
				$text        = __( 'We will preauthorize the Order and will be charge later when we know the final cost.', 'woocommerce-redsys' );
				$text_filter = apply_filters( 'redsys_text_preauth', $text );
				echo '
					<div id="redsys_preauth_message">
						<p><br />
						' . esc_html( $text_filter ) . '
						</p>
					</div>';
			}
		}

		if ( ! is_checkout() ) {
			$text             = array(
				'title'        => esc_html__( 'Select how you will use your credit card.', 'woocommerce-redsys' ),
				'subscription' => esc_html__( 'Add a credit card for Subscriptions', 'woocommerce-redsys' ),
				'oneclick'     => esc_html__( 'Add a credit card for Pay with 1click', 'woocommerce-redsys' ),
			);
			$the_text         = apply_filters( 'text_add_card_my_account', $text );
			$title            = $the_text['title'];
			$add_subscription = $the_text['subscription'];
			$add_oneclick     = $the_text['oneclick'];
			if ( is_wc_endpoint_url( 'add-payment-method' ) ) {
				echo '<div class="payment_method_redsys">
					<fieldset class="card-saved">';
				if ( WCRed()->subscription_plugin_exist() && 'yes' === $this->usetokens ) {
					echo '<h4>' . esc_html( $title ) . '</h4><br />
					<input type="radio" id="tokens" name="tokentype" value="tokens" checked><label for="tokens">' . ' ' . esc_html( $add_oneclick ) . '</label><br />
					<input type="radio" id="tokenr" name="tokentype" value="tokenr"><label for="tokenr">' . ' ' . esc_html( $add_subscription ) . '</label>
					';
				} elseif ( WCRed()->subscription_plugin_exist() ) {
					echo '<p>' . esc_html( $add_subscription ) . '</p><br />';
					echo '<input type="hidden" id="tokenr" name="tokentype" value="tokenr" />';
				} elseif ( 'yes' === $this->usetokens ) {
					echo '<p>' . esc_html( $add_oneclick ) . '</p><br />';
					echo '<input type="hidden" id="tokens" name="tokentype" value="tokens" />';
				}
			}
		}
		echo '</fieldset>';
		echo '</div>';
	}
	/**
	 * Process the payment and return the result.
	 *
	 * @param bool $has_methods If the user has methods.
	 */
	public function get_data_credit_cards( $has_methods = false ) {
		if ( is_account_page() && isset( $_GET['Ds_MerchantParameters'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			WCRed()->log( 'redsys', 'Adding credit card to My Account' );
			// Check the Redsys URL.
			$params          = array(
				'Ds_MerchantParameters' => sanitize_text_field( wp_unslash( $_GET['Ds_MerchantParameters'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'Ds_Signature'          => isset( $_GET['Ds_Signature'] ) ? sanitize_text_field( wp_unslash( $_GET['Ds_Signature'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			);
			$payment_gateway = WC_Payment_Gateways::instance()->payment_gateways()['redsys'];
			if ( $payment_gateway && method_exists( $payment_gateway, 'successful_request' ) ) {
				$payment_gateway->successful_request( $params );
			}
		}
	}
	/**
	 * Redirecto to checkout.
	 */
	public function redirect_to_checkout() {
		global $wp;

		if ( isset( $_GET['pay_for_order'] ) && isset( $_GET['key'] ) && isset( $wp->query_vars['order-pay'] ) && ! isset( $_GET['subscription_switch'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			$order_key = sanitize_text_field( wp_unslash( $_GET['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_id  = ( isset( $wp->query_vars['order-pay'] ) ) ? $wp->query_vars['order-pay'] : absint( $_GET['order_id'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Recommended
			$order     = wc_get_order( $wp->query_vars['order-pay'] );

			$is_redsys = WCRed()->is_redsys_order( $order_id, 'redsys' );

			if ( $is_redsys ) {

				if ( 'yes' === $this->not_use_https ) {
					$final_notify_url = $this->notify_url_not_https_checkout;
				} else {
					$final_notify_url = $this->notify_url_checkout;
				}
				$url = WCRed()->get_url_redsys_payment( $order_id, $final_notify_url );
				wp_safe_redirect( $url );
				exit;
			}
		}
	}
	/**
	 * Output for the order received page.
	 *
	 * @param int $order Order ID.
	 */
	public function receipt_page( $order ) {
		global $woocommerce;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '       Once upon a time       ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '  Generating receipt_page     ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( isset( $_GET['threeDSServerTransID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$_GET["threeDSServerTransID"] receipt page' );
			}

			$ordermum             = sanitize_text_field( wp_unslash( $_GET['order'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Recommended
			$order                = WCRed()->get_order( $ordermum );
			$threeddservertransid = sanitize_text_field( wp_unslash( $_GET['threeDSServerTransID'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$ordermum: ' . $ordermum );
				WCRed()->log( 'redsys', '$threeddservertransid: ' . $threeddservertransid );
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'HTTP Notification received 1: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			if ( 'yes' === $this->not_use_https ) {
				$final_notify_url = $this->notify_url_not_https;
			} else {
				$final_notify_url = $this->notify_url;
			}

			if ( isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
				$browser_user_agent = wp_unslash( $_SERVER['HTTP_USER_AGENT'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			} else {
				$browser_user_agent = false;
			}

			$user_id               = get_current_user_id();
			$browser_accept_header = WCRed()->get_order_meta( $ordermum, '_accept_headers', true );
			$browser_color_depth   = WCRed()->get_order_meta( $ordermum, '_billing_profundidad_color_field', true );
			$browser_language      = WCRed()->get_order_meta( $ordermum, '_billing_idioma_navegador_field', true );
			$browser_screen_height = WCRed()->get_order_meta( $ordermum, '_billing_altura_pantalla_field', true );
			$browser_screen_width  = WCRed()->get_order_meta( $ordermum, '_billing_anchura_pantalla_field', true );
			$browser_tz            = WCPSD2()->get_tz_horaria( $ordermum );
			$java_enabled          = WCPSD2()->get_browserjavaenabled( $ordermum );
			$protocol_version      = WCRed()->get_redsys_transient( 'protocolVersion_' . $ordermum );
			$merchant_cof          = WCRed()->get_redsys_transient( $ordermum . '_ds_merchant_cof_ini' );
			$merchant_type         = WCRed()->get_redsys_transient( $ordermum . '_ds_merchant_cof_type' );
			$excep_sca             = WCRed()->get_redsys_transient( $ordermum . '_ds_merchant_excep_sca' );
			$token_ioper           = WCRed()->get_redsys_transient( $ordermum . '_insite_token' );
			$merchant_identifier   = WCRed()->get_redsys_transient( $ordermum . '_insite_token_redsys' );
			$merchant_txnid        = WCRed()->get_redsys_transient( $ordermum . '_insite_token_txnid' );
			$redsys_adr            = $this->get_redsys_url_gateway_ws();
			$mi_obj                = new WooRedsysAPIWS();
			$secretsha256          = $this->get_redsys_sha256( $user_id );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$merchant_cof: ' . $merchant_cof );
				WCRed()->log( 'redsys', '$merchant_type: ' . $merchant_type );
				WCRed()->log( 'redsys', '$excep_sca: ' . $excep_sca );
				WCRed()->log( 'redsys', '$token_ioper: ' . $token_ioper );
				WCRed()->log( 'redsys', '$merchant_identifier: ' . $merchant_identifier );
				WCRed()->log( 'redsys', '$merchant_txnid: ' . $merchant_txnid );

				WCRed()->log( 'redsys', '$user_id: ' . $user_id );
				WCRed()->log( 'redsys', '$browser_accept_header: ' . WCRed()->clean_data( $browser_accept_header ) );
				WCRed()->log( 'redsys', '$browser_color_depth: ' . $browser_color_depth );
				WCRed()->log( 'redsys', '$browser_language: ' . WCRed()->clean_data( $browser_language ) );
				WCRed()->log( 'redsys', '$browser_screen_height: ' . WCRed()->clean_data( $browser_screen_height ) );
				WCRed()->log( 'redsys', '$browser_screen_width: ' . WCRed()->clean_data( $browser_screen_width ) );
				WCRed()->log( 'redsys', '$browser_tz: ' . $browser_tz );
				WCRed()->log( 'redsys', '$java_enabled: ' . WCRed()->clean_data( $java_enabled ) );
				WCRed()->log( 'redsys', '$protocol_version: ' . $protocol_version );
				WCRed()->log( 'redsys', '$merchant_cof: ' . $merchant_cof );
				WCRed()->log( 'redsys', '$merchant_type: ' . $merchant_type );
				WCRed()->log( 'redsys', '$excep_sca: ' . $excep_sca );
				WCRed()->log( 'redsys', '$token_ioper: ' . $token_ioper );
				WCRed()->log( 'redsys', '$merchant_identifier: ' . $merchant_identifier );
				WCRed()->log( 'redsys', '$merchant_txnid: ' . $merchant_txnid );
				WCRed()->log( 'redsys', '$redsys_adr: ' . $redsys_adr );
				WCRed()->log( 'redsys', '$secretsha256: ' . WCRed()->mask_secret( $secretsha256 ) );
				WCRed()->log( 'redsys', '/****************************/' );
			}

			$order_total_sign = WCRed()->get_redsys_transient( $ordermum . '_insite_merchant_amount' );

			if ( $order_total_sign ) {
				$orderid2         = WCRed()->get_redsys_transient( $ordermum . '_insite_merchant_order' );
				$customer         = WCRed()->get_redsys_transient( $ordermum . '_insite_merchantcode' );
				$terminal         = WCRed()->get_redsys_transient( $ordermum . '_insite_terminal' );
				$transaction_type = WCRed()->get_redsys_transient( $ordermum . '_insite_transaction_type' );
				$currency         = WCRed()->get_redsys_transient( $ordermum . '_insite_currency' );
			} else {
				$orderid2                    = WCRed()->get_order_meta( $ordermum, '_temp_redsys_order_number', true );
				$customer                    = WCRed()->get_redsys_transient( $orderid2 . '_insite_customer' );
				$terminal                    = WCRed()->get_redsys_transient( $orderid2 . '_insite_terminal' );
				$currency                    = WCRed()->get_redsys_transient( $orderid2 . '_insite_currency' );
				$transaction_type            = WCRed()->get_redsys_transient( $orderid2 . '_insite_transaction_type' );
				$insite_ds_merchant_cof_ini  = WCRed()->get_redsys_transient( $orderid2 . '_insite_DS_MERCHANT_COF_INI' );
				$insite_ds_merchant_cof_type = WCRed()->get_redsys_transient( $orderid2 . '_insite_DS_MERCHANT_COF_TYPE' );
				$order_total_sign            = WCRed()->get_redsys_transient( $orderid2 . '_insite_redsys_amount' );

			}
			if ( 'yes' === $this->debug ) {
				if ( isset( $orderid2 ) ) {
					WCRed()->log( 'redsys', '$orderid2: ' . $orderid2 );
				} else {
					WCRed()->log( 'redsys', '$orderid2: NULL' );
				}
				if ( isset( $customer ) ) {
					WCRed()->log( 'redsys', '$customer: ' . $customer );
				} else {
					WCRed()->log( 'redsys', '$customer: NULL' );
				}
				if ( isset( $terminal ) ) {
					WCRed()->log( 'redsys', '$terminal: ' . $terminal );
				} else {
					WCRed()->log( 'redsys', '$terminal: NULL' );
				}
				if ( isset( $transaction_type ) ) {
					WCRed()->log( 'redsys', '$transaction_type: ' . $transaction_type );
				} else {
					WCRed()->log( 'redsys', '$transaction_type: NULL' );
				}
				if ( isset( $currency ) ) {
					WCRed()->log( 'redsys', '$currency: ' . $currency );
				} else {
					WCRed()->log( 'redsys', '$currency: NULL' );
				}
				if ( isset( $insite_ds_merchant_cof_ini ) ) {
					WCRed()->log( 'redsys', '$insite_ds_merchant_cof_ini: ' . $insite_ds_merchant_cof_ini );
				} else {
					WCRed()->log( 'redsys', '$insite_ds_merchant_cof_ini: NULL' );
				}
				if ( isset( $insite_ds_merchant_cof_type ) ) {
					WCRed()->log( 'redsys', '$insite_ds_merchant_cof_type: ' . $insite_ds_merchant_cof_type );
				} else {
					WCRed()->log( 'redsys', '$insite_ds_merchant_cof_type: NULL' );
				}
				if ( isset( $order_total_sign ) ) {
					WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
				} else {
					WCRed()->log( 'redsys', '$order_total_sign: NULL' );
				}
				if ( isset( $merchant_cof ) ) {
					WCRed()->log( 'redsys', '$merchant_cof: ' . $merchant_cof );
				} else {
					WCRed()->log( 'redsys', '$merchant_cof: NULL' );
				}
				if ( isset( $merchant_type ) ) {
					WCRed()->log( 'redsys', '$merchant_type: ' . $merchant_type );
				} else {
					WCRed()->log( 'redsys', '$merchant_type: NULL' );
				}
			}

			if ( ( 'no' === $merchant_identifier || empty( $merchant_identifier ) ) && ! empty( $merchant_cof ) ) {
				$merchant_identifier = 'REQUIRED';
			}
			if ( 'no' !== $merchant_identifier && ! empty( $merchant_identifier ) ) {
				$merchant_identifier_d = '<DS_MERCHANT_IDENTIFIER>' . $merchant_identifier . '</DS_MERCHANT_IDENTIFIER>';
			} else {
				$merchant_identifier_d = '';
			}
			if ( $merchant_cof ) {
				$merchant_cof = '<DS_MERCHANT_COF_INI>' . $merchant_cof . '</DS_MERCHANT_COF_INI>';
			} else {
				$merchant_cof = '';
			}
			if ( $merchant_type ) {
				$merchant_type = '<DS_MERCHANT_COF_TYPE>' . $merchant_type . '</DS_MERCHANT_COF_TYPE>';
			} else {
				$merchant_type = '';
			}
			if ( $merchant_txnid ) {
				$merchant_txnid = '<DS_MERCHANT_COF_TXNID>' . $merchant_txnid . '</DS_MERCHANT_COF_TXNID>';
			} else {
				$merchant_txnid = '';
			}

			if ( 'yes' === $this->not_use_https ) {
				$final_notify_url = $this->notify_url_not_https;
			} else {
				$final_notify_url = $this->notify_url;
			}

			$datos_usuario = array(
				'threeDSInfo'              => 'AuthenticationData',
				'protocolVersion'          => $protocol_version,
				'browserAcceptHeader'      => WCRed()->clean_data( $browser_accept_header ),
				'browserColorDepth'        => WCPSD2()->get_profundidad_color( $ordermum ),
				'browserIP'                => (string) WCRed()->get_the_ip(),
				'browserJavaEnabled'       => WCPSD2()->get_browserjavaenabled( $ordermum ),
				'browserJavascriptEnabled' => 'enabled',
				'browserLanguage'          => WCPSD2()->get_idioma_navegador( $ordermum ),
				'browserScreenHeight'      => WCPSD2()->get_altura_pantalla( $ordermum ),
				'browserScreenWidth'       => WCPSD2()->get_anchura_pantalla( $ordermum ),
				'browserTZ'                => WCPSD2()->get_tz_horaria( $ordermum ),
				'threeDSServerTransID'     => (string) $threeddservertransid,
				'browserUserAgent'         => WCPSD2()->get_agente_navegador( $ordermum ),
				'notificationURL'          => (string) $final_notify_url,
				'threeDSCompInd'           => (string) 'N', // Always N: 3DS Method browser redirect skipped (Safari/ITP blank screen).
			);

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$ordermum: ' . $ordermum );
				WCRed()->log( 'redsys', '$datos_usuario: ' . print_r( $datos_usuario, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			$acctinfo = WCPSD2()->get_acctinfo( $order, $datos_usuario );

			$merchant_params_auth = array(
				'DS_MERCHANT_AMOUNT'          => $order_total_sign,
				'DS_MERCHANT_ORDER'           => $orderid2,
				'DS_MERCHANT_MERCHANTCODE'    => $customer,
				'DS_MERCHANT_TERMINAL'        => $terminal,
				'DS_MERCHANT_TRANSACTIONTYPE' => $transaction_type,
				'DS_MERCHANT_CURRENCY'        => $currency,
				'DS_MERCHANT_EMV3DS'          => $acctinfo,
			);

			// Opcionales.
			if ( ! empty( $this->merchant_group ) && 'yes' === $this->group ) {
				$merchant_params_auth['DS_MERCHANT_GROUP'] = $this->merchant_group;
			}
			if ( ! empty( $merchant_identifier_d ) ) {
				$merchant_params_auth['DS_MERCHANT_IDENTIFIER'] = wp_strip_all_tags( $merchant_identifier_d );
			}
			if ( ! empty( $merchant_cof ) ) {
				$merchant_params_auth['DS_MERCHANT_COF_INI'] = wp_strip_all_tags( $merchant_cof );
			}
			if ( ! empty( $merchant_type ) ) {
				$merchant_params_auth['DS_MERCHANT_COF_TYPE'] = wp_strip_all_tags( $merchant_type );
			}
			if ( ! empty( $merchant_txnid ) ) {
				$merchant_params_auth['DS_MERCHANT_COF_TXNID'] = wp_strip_all_tags( $merchant_txnid );
			}

			$test_mode = $this->check_user_test_mode( $user_id );
			$rest_auth = $this->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'trataPeticion REST 11' );

			if ( is_wp_error( $rest_auth ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'REST error trataPeticion: ' . $rest_auth->get_error_message() );
				}
				$error = $rest_auth->get_error_message();
				do_action( 'redsys_post_payment_error', $order->get_id(), $error );
				wc_add_notice( esc_html__( 'We are having trouble charging the card, please try another one.', 'woocommerce-redsys' ), 'error' );
				return;
			}

			if ( ! empty( $rest_auth['error'] ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Respuesta de error REST: ' . $rest_auth['errorCode'] );
				}
				$error = 'errorCode ' . $rest_auth['errorCode'];
				do_action( 'redsys_post_payment_error', $order->get_id(), $error );
				wc_add_notice( esc_html__( 'We are having trouble charging the card, please try another one.', 'woocommerce-redsys' ), 'error' );
				return;
			}

			$rest_params  = isset( $rest_auth['params'] ) ? $rest_auth['params'] : array();
			$respuestaeds = array();
			if ( isset( $rest_params['Ds_EMV3DS'] ) ) {
				$respuestaeds = json_decode( $rest_params['Ds_EMV3DS'] );
			}
			$three_ds_info     = isset( $respuestaeds->threeDSInfo ) ? trim( $respuestaeds->threeDSInfo ) : false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$protocol_version  = isset( $respuestaeds->protocolVersion ) ? trim( $respuestaeds->protocolVersion ) : false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$acs_url           = isset( $respuestaeds->acsURL ) ? trim( $respuestaeds->acsURL ) : false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$par_eq            = isset( $respuestaeds->PAReq ) ? trim( $respuestaeds->{'PAReq'} ) : false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$md                = isset( $respuestaeds->MD ) ? trim( $respuestaeds->MD ) : false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$creq              = isset( $respuestaeds->creq ) ? trim( $respuestaeds->{'creq'} ) : false;
			$authorisationcode = isset( $rest_params['Ds_AuthorisationCode'] ) ? trim( $rest_params['Ds_AuthorisationCode'] ) : false;
			$ordermi           = isset( $rest_params['Ds_Order'] ) ? trim( $rest_params['Ds_Order'] ) : false;
			$dstermnal         = isset( $rest_params['Ds_Terminal'] ) ? trim( $rest_params['Ds_Terminal'] ) : false;
			$dscardcountry     = isset( $rest_params['Ds_Card_Country'] ) ? trim( $rest_params['Ds_Card_Country'] ) : false;
			$operacion         = isset( $rest_params['Ds_Response'] ) ? trim( $rest_params['Ds_Response'] ) : false;

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$xml_retorno 15 REST: ' . print_r( $rest_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', 'Ds_EMV3DS: ' . ( $rest_params['Ds_EMV3DS'] ?? '' ) );
				WCRed()->log( 'redsys', 'threeDSInfo: ' . $three_ds_info );
				WCRed()->log( 'redsys', '$protocol_version: ' . $protocol_version );
				WCRed()->log( 'redsys', '$acs_url: ' . $acs_url );
				WCRed()->log( 'redsys', '$par_eq: ' . $par_eq );
				WCRed()->log( 'redsys', '$md: ' . $md );
				WCRed()->log( 'redsys', '$creq: ' . $creq );
				WCRed()->log( 'redsys', '$authorisationcode: ' . $authorisationcode );
				WCRed()->log( 'redsys', '$operacion: ' . $operacion );
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$xml_retorno 15: ' . print_r( $xml_retorno, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', 'Ds_EMV3DS: ' . $xml_retorno->OPERACION->Ds_EMV3DS ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				WCRed()->log( 'redsys', 'threeDSInfo: ' . $three_ds_info );
				WCRed()->log( 'redsys', '$protocol_version: ' . $protocol_version );
				WCRed()->log( 'redsys', '$acs_url: ' . $acs_url );
				WCRed()->log( 'redsys', '$par_eq: ' . $par_eq );
				WCRed()->log( 'redsys', '$md: ' . $md );
				WCRed()->log( 'redsys', '$creq: ' . $creq );
				WCRed()->log( 'redsys', '$authorisationcode: ' . $authorisationcode );
				WCRed()->log( 'redsys', '$operacion: ' . $operacion );
			}
			if ( 'ChallengeRequest' === $three_ds_info ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', 'Challenge' );
				}
				if ( $par_eq ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '$par_eq' );
						if ( isset( $acs_url ) ) {
							WCRed()->log( 'redsys', '$acsUR: ' . esc_url( $acs_url ) );
						} else {
							WCRed()->log( 'redsys', '$acsUR: NULL' );
						}
					}
					?>
						<form method="POST" action="<?php echo esc_url( $acs_url ); ?>"  enctype = "application/x-www-form-urlencoded">
							<input type="hidden" name="PaReq" value="<?php echo esc_attr( $par_eq ); ?>" />
							<input type="hidden" name="MD" value="<?php echo esc_attr( $md ); ?>" />
							<input type="hidden" name="TermUrl" value="<?php echo esc_attr( $final_notify_url ); ?>" />
							<input type="hidden" name="threeDSSessionData" value="<?php echo esc_attr( $order->get_id() ); ?>" />
							<input name="submit_3ds" type="submit" class="button-alt" id="submit_pareq" value="<?php esc_html__( 'Press here if you are not redirected', 'woocommerce-redsys' ); ?>" />
						</form>
						<script type="text/javascript">
							document.getElementById('submit_pareq').click();
						</script>
					<?php
					exit();
				}
				if ( $creq ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '$creq' );
						WCRed()->log( 'redsys', '$acsUR: ' . esc_url( $acs_url ) );
						WCRed()->log( 'redsys', '$creq: ' . esc_html( $creq ) );
					}

					// Ensure we have the order ID and object.
					if ( $order instanceof WC_Order ) {
						$order_id  = $order->get_id();
						$order_obj = $order;
					} else {
						$order_id  = absint( $order );
						$order_obj = wc_get_order( $order_id );
					}

					$three_ds_session_data = base64_encode( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
						wp_json_encode(
							array(
								'order_id'  => $order_id,
								'order_key' => $order_obj ? $order_obj->get_order_key() : '',
							)
						)
					);
					?>
					<form method="POST" action="<?php echo esc_url( $acs_url ); ?>" enctype="application/x-www-form-urlencoded">
						<input type="hidden" name="creq" value="<?php echo esc_attr( $creq ); ?>" />
						<input type="hidden" name="threeDSSessionData" value="<?php echo esc_attr( $three_ds_session_data ); ?>" />
						<input name="submit_3ds" type="submit" class="button-alt" id="submit_creq" value="<?php echo esc_attr__( 'Press here if you are not redirected', 'woocommerce-redsys' ); ?>" />
					</form>
					<script type="text/javascript">
						document.getElementById('submit_creq').click();
					</script>
					<?php
					exit();
				}
			}
			if ( ! empty( $authorisationcode ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'La operción ha sido aceptado y el número de autorización es: ' . esc_html( $authorisationcode ) );
					WCRed()->log( 'redsys', '$ordermi: ' . $ordermi );
				}
				$order_id = WCRed()->clean_order_number( $ordermi );
				$order    = WCRed()->get_order( $order_id );
				$url_ok   = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
				$url_ko   = $order->get_cancel_order_url();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '$url_ok: ' . $url_ok );
					WCRed()->log( 'redsys', '$url_ko: ' . $url_ko );
				}
				if ( ! empty( $ordermi ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_payment_order_number_redsys', $ordermi );
				}
				if ( ! empty( $dsdate ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_payment_date_redsys', $dsdate );
				}
				if ( ! empty( $dshour ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_payment_hour_redsys', $dshour );
				}
				if ( ! empty( $authorisationcode ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_redsys', $authorisationcode );
				}
				if ( ! empty( $dscardcountry ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_card_country_insite', $dscardcountry );
				}
				if ( ! empty( $dscargtype ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_card_type_insite', 'C' === $dscargtype ? 'Credit' : 'Debit' );
				}
				if ( ! empty( $dstermnal ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_payment_terminal_redsys', $dstermnal );
				}
				// Payment completed.
				$order->add_order_note( __( 'HTTP Notification received - payment completed', 'woocommerce-redsys' ) );
				$order->add_order_note( __( 'Authorisation code: ', 'woocommerce-redsys' ) . $authorisationcode );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'payment_complete() 13' );
				}
				$order->payment_complete();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Payment complete.' );
				}
				$needs_preauth = WCRed()->order_needs_preauth( $order->get_id() );
				if ( $needs_preauth ) {
					$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
				}
				do_action( 'redsys_post_payment_complete', $order->get_id() );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'redirectiong to $url_ok: ' . $url_ok );
				}
				wp_safe_redirect( $url_ok );
				exit;
			}
			$error = WCRed()->get_error( $operacion );
			wc_add_notice( $error, 'error' );
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}

		$three_ds_info    = WCRed()->get_redsys_transient( 'threeDSInfo_' . $order );
		$protocol_version = WCRed()->get_redsys_transient( 'protocolVersion_' . $order );

		if ( '2.1.0' === $protocol_version ) {

			$three_ds_server_trans_id = WCRed()->get_redsys_transient( 'threeDSServerTransID_' . $order );
			$final_notify_url         = WCRed()->get_redsys_transient( 'final_notify_url_' . $order );
			$three_ds_method_url      = WCRed()->get_redsys_transient( 'threeDSMethodURL_' . $order );
			$acsurl                   = WCRed()->get_redsys_transient( $order . '_insite_acsurl' );
			$data                     = array();
			$data                     = array(
				'threeDSServerTransID'         => $three_ds_server_trans_id,
				'threeDSMethodNotificationURL' => $final_notify_url,
			);
			$json                     = base64_encode( wp_json_encode( $data ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			$creq                     = trim( WCRed()->get_redsys_transient( 'creq_' . $order ) );
			$acsurl2                  = WCRed()->get_redsys_transient( 'acsURL_' . $order );
			$json                     = base64_encode( wp_json_encode( $data ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			if ( $creq ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Doing Creq Form POST ' );
					WCRed()->log( 'redsys', '$acsurl2: ' . $acsurl2 );
					WCRed()->log( 'redsys', '$creq: ' . $creq );
				}

				// Ensure we have the order ID and object.
				if ( $order instanceof WC_Order ) {
					$order_id  = $order->get_id();
					$order_obj = $order;
				} else {
					$order_id  = absint( $order );
					$order_obj = wc_get_order( $order_id );
				}

				$three_ds_session_data = base64_encode( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					wp_json_encode(
						array(
							'order_id'  => $order_id,
							'order_key' => $order_obj ? $order_obj->get_order_key() : '',
						)
					)
				);
				?>
				<form method="POST" action="<?php echo esc_url( $acsurl2 ); ?>" enctype="application/x-www-form-urlencoded">
					<input type="hidden" name="creq" value="<?php echo esc_attr( $creq ); ?>" />
					<input type="hidden" name="threeDSSessionData" value="<?php echo esc_attr( $three_ds_session_data ); ?>" />
					<input name="submit_3ds" type="submit" class="button-alt" id="submit_creq" value="<?php echo esc_attr__( 'Press here if you are not redirected', 'woocommerce-redsys' ); ?>" />
				</form>
				<script type="text/javascript">
					document.getElementById('submit_creq').click();
				</script>
				<?php
				exit();
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'NO Hay Creq Form POST ' );
				}
				wc_enqueue_js(
					'$("body").block({
					message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to 3DSecure Form.', 'woocommerce-redsys' ) . '",
					overlayCSS:
					{
						background: "#fff",
						opacity: 0.6
					},
					css: {
						padding:         20,
						textAlign:       "center",
						color:           "#555",
						border:          "3px solid #aaa",
						backgroundColor: "#fff",
						cursor:          "wait",
						lineHeight:      "32px"
					}
				});
				jQuery("#submit_redsys_payment_form_3").click();
				'
				);
				echo '<form id="3DSform" method="POST" action="' . esc_url( $three_ds_method_url ) . '" target="_top">
				<input type="hidden" name="threeDSMethodData" value="' . esc_html( $json ) . '" />
				<input type="submit" class="button-alt" id="submit_redsys_payment_form_3" value="' . esc_html__( 'Press here if you are not redirected', 'woocommerce-redsys' ) . '" />
				</form>';
			}
		} elseif ( 'ChallengeRequest' === $three_ds_info ) {
			if ( '2.2.0' === $protocol_version ) {
				$creq    = WCRed()->get_redsys_transient( 'creq_' . $order );
				$acsurl2 = WCRed()->get_redsys_transient( 'acsURL_' . $order );

				if ( $creq ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Doing Creq Form POST 2.2.0 ' );
						WCRed()->log( 'redsys', '$acsurl2: ' . $acsurl2 );
						WCRed()->log( 'redsys', '$creq: ' . $creq );
					}

					// Aseguramos tener el ID y el objeto de pedido.
					if ( $order instanceof WC_Order ) {
						$order_id  = $order->get_id();
						$order_obj = $order;
					} else {
						$order_id  = absint( $order );
						$order_obj = wc_get_order( $order_id );
					}

					$three_ds_session_data = base64_encode( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
						wp_json_encode(
							array(
								'order_id'  => $order_id,
								'order_key' => $order_obj ? $order_obj->get_order_key() : '',
							)
						)
					);
					?>
					<form method="POST" action="<?php echo esc_url( $acsurl2 ); ?>" enctype="application/x-www-form-urlencoded">
						<input type="hidden" name="creq" value="<?php echo esc_attr( $creq ); ?>" />
						<input type="hidden" name="threeDSSessionData" value="<?php echo esc_attr( $three_ds_session_data ); ?>" />
						<input name="submit_3ds" type="submit" class="button-alt" id="submit_creq" value="<?php echo esc_attr__( 'Press here if you are not redirected', 'woocommerce-redsys' ); ?>" />
					</form>
					<script type="text/javascript">
						document.getElementById('submit_creq').click();
					</script>
					<?php
					exit();
				}
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '         Hay Challenge        ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				// Hay challenge.
				$acs_url = trim( WCRed()->get_redsys_transient( 'acsURL_' . $order ) );
				$par_eq  = trim( WCRed()->get_redsys_transient( 'PAReq_' . $order ) );
				$md      = trim( WCRed()->get_redsys_transient( 'MD_' . $order ) );
				if ( 'yes' === $this->not_use_https ) {
					$final_notify_url = $this->notify_url_not_https;
				} else {
					$final_notify_url = $this->notify_url;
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
		jQuery("#submit_redsys_payment_form_2").click();
		'
				);
				echo '<form action="' . esc_url( $acs_url ) . '" method="post" id="redsys_payment_form" target="_top">
			<input type="hidden" name="PaReq" value="' . esc_attr( $par_eq ) . '" />
			<input type="hidden" name="MD" value="' . esc_attr( $md ) . '" />
			<input type="hidden" name="TermUrl" value="' . esc_attr( $final_notify_url ) . '" />
			<input type="submit" class="button-alt" id="submit_redsys_payment_form_2" value="' . esc_html__( 'Pay with Redsys', 'woocommerce-redsys' ) . '" />
		</form>';
			}
		} else {

			WCRed()->update_order_meta( $order, '_order_number_redsys_woocommerce', $temp_order_number );
			WCRed()->set_redsys_transient( $temp_order_number . '_woocommrce_order_number_redsys', $order );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$temp_order_number: ' . $temp_order_number );
				WCRed()->log( 'redsys', '$do_challenge: ' . $do_challenge );
				WCRed()->log( 'redsys', '$_POST: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			if ( isset( $_GET['returnfronredsys'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended

				if ( isset( $_POST['MD'] ) && isset( $_POST['PaRes'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Missing

					$fuc            = $this->customer;
					$currency_codes = WCRed()->get_currencies();
					$terminal       = $this->terminal;
					$currency       = $currency_codes[ get_woocommerce_currency() ];
					if ( WCRed()->order_needs_preauth( $order ) ) {
						$transaction_type = '1';
					} else {
						$transaction_type = '0';
					}

					$order_id          = $order;
					$merchan_name      = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
					$merchant_lastnme  = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );
					$temp_order_number = WCRed()->get_order_meta( $order, '_temp_redsys_order_number', true );
					$redsys_order_id   = WCRed()->get_redsys_order_number( $order_id );
					$order             = WCRed()->get_order( $order_id );
					$amount            = $order->get_total();
					$redsys_amount     = WCRed()->redsys_amount_format( $amount );
					$merchant_module   = 'WooCommerce_Redsys_Gateway_' . REDSYS_VERSION . '_WooCommerce.com';
					$user_id           = $order->get_customer_id();
					$secretsha256      = $this->get_redsys_sha256( $user_id );
					$redsys_adr        = $this->get_redsys_url_gateway( $user_id );

					$temp_order_number = WCRed()->get_order_meta( $order_id, '_temp_redsys_order_number', true );
					WCRed()->delete_redsys_transient( $temp_order_number . '_do_redsys_challenge' );
					$token = WCRed()->get_redsys_transient( $order_id . '_insite_token' );

					$md     = sanitize_text_field( wp_unslash( $_POST['MD'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$pares  = sanitize_text_field( wp_unslash( $_POST['PaRes'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$emv3ds = '{"threeDSInfo":"ChallengeResponse","protocolVersion":"1.0.2","PARes":"' . $pares . '","MD":"' . $md . '"}';

					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '$fuc: ' . $fuc );
						WCRed()->log( 'redsys', '$terminal: ' . $terminal );
						WCRed()->log( 'redsys', '$currency: ' . $currency );
						WCRed()->log( 'redsys', '$transaction_type: ' . $transaction_type );
						WCRed()->log( 'redsys', '$order_id: ' . $order_id );
						WCRed()->log( 'redsys', '$merchan_name: ' . $merchan_name );
						WCRed()->log( 'redsys', '$redsys_order_id: ' . $redsys_order_id );
						WCRed()->log( 'redsys', '$temp_order_number: ' . $temp_order_number );
						WCRed()->log( 'redsys', '$amount: ' . $amount );
						WCRed()->log( 'redsys', '$redsys_amount: ' . $redsys_amount );
						WCRed()->log( 'redsys', '$secretsha256: ' . WCRed()->mask_secret( $secretsha256 ) );
						WCRed()->log( 'redsys', '$redsys_adr: ' . $redsys_adr );
						WCRed()->log( 'redsys', '$md: ' . $md );
						WCRed()->log( 'redsys', '$pares: ' . $pares );
						WCRed()->log( 'redsys', '$emv3ds: ' . $emv3ds );
						WCRed()->log( 'redsys', '$token: ' . $token );
					}
					if ( class_exists( 'ISAuthenticationMessage' ) ) {
						$request = new ISAuthenticationMessage();
					} elseif ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'ISAuthenticationMessage: NOT DEFINED' );
					}
					if ( 'yes' === $this->debug ) {
						$set_order            = method_exists( $request, 'set_order' );
						$set_amount           = method_exists( $request, 'set_amount' );
						$set_currency         = method_exists( $request, 'set_currency' );
						$set_merchant         = method_exists( $request, 'set_merchant' );
						$set_terminal         = method_exists( $request, 'set_terminal' );
						$set_transaction_type = method_exists( $request, 'set_transaction_type' );
						$add_emv_parameters   = method_exists( $request, 'add_emv_parameters' );
						$add_emv_parameter    = method_exists( $request, 'add_emv_parameter' );

						if ( $set_order ) {
							WCRed()->log( 'redsys', 'METHOD $set_order: EXIST' );
						} else {
							WCRed()->log( 'redsys', 'METHOD $set_order: NOT EXIST' );
						}

						if ( $set_amount ) {
							WCRed()->log( 'redsys', 'METHOD $set_amount: EXIST' );
						} else {
							WCRed()->log( 'redsys', 'METHOD $set_amount: NOT EXIST' );
						}

						if ( $set_currency ) {
							WCRed()->log( 'redsys', 'METHOD $set_currency: EXIST' );
						} else {
							WCRed()->log( 'redsys', 'METHOD $set_currency: NOT EXIST' );
						}

						if ( $set_merchant ) {
							WCRed()->log( 'redsys', 'METHOD $set_merchant: EXIST' );
						} else {
							WCRed()->log( 'redsys', 'METHOD $set_merchant: NOT EXIST' );
						}

						if ( $set_terminal ) {
							WCRed()->log( 'redsys', 'METHOD $set_terminal: EXIST' );
						} else {
							WCRed()->log( 'redsys', 'METHOD $set_terminal: NOT EXIST' );
						}

						if ( $set_transaction_type ) {
							WCRed()->log( 'redsys', 'METHOD $set_transaction_type: EXIST' );
						} else {
							WCRed()->log( 'redsys', 'METHOD $set_transaction_type: NOT EXIST' );
						}

						if ( $add_emv_parameters ) {
							WCRed()->log( 'redsys', 'METHOD $add_emv_parameters: EXIST' );
						} else {
							WCRed()->log( 'redsys', 'METHOD $add_emv_parameters: NOT EXIST' );
						}

						if ( $add_emv_parameter ) {
							WCRed()->log( 'redsys', 'METHOD $add_emv_parameter: EXIST' );
						} else {
							WCRed()->log( 'redsys', 'METHOD $add_emv_parameter: NOT EXIST' );
						}
					}

					$request->set_order( $temp_order_number );
					$request->set_amount( $redsys_amount );
					$request->set_currency( $currency );
					$request->set_merchant( $fuc );
					$request->set_terminal( $terminal );
					$request->set_transaction_type( $transaction_type );
					$request->add_emv_parameters(
						array(
							'threeDSInfo'     => 'ChallengeResponse',
							'protocolVersion' => '1.0.2',
							'PARes'           => $pares,
							'MD'              => $md,
						)
					);

					if ( 'yes' === $this->testmode ) {
						$entorno = '0';
					} else {
						$entorno = '1';
					}

					$service = new ISAuthenticationService( $secretsha256, $entorno );
					$result  = $service->sendOperation( $request );

					$resultado = $result->getResult();

					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '$resultado: ' . $resultado );
					}

					if ( 'OK' === $resultado ) {
						$location = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
						wp_safe_redirect( esc_url( $location ) );
						exit;
					} else {
						echo esc_html__( 'There was a problem:', 'woocommerce-redsys' ) . ' ' . esc_html( $resultado );
					}
				} else {
					echo 'Error';
				}
			}

			if ( isset( $_GET['challenge'] ) || 'yes' === $do_challenge ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( isset( $_GET['challenge'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$challenge = sanitize_text_field( wp_unslash( $_GET['challenge'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '$_GET["challenge"]: is SET' );
					}
				} else {
					$challenge = 'no';
				}
				if ( 'yes' === $challenge || 'yes' === $do_challenge ) {
					$temp_order_number = WCRed()->get_order_meta( $order, '_temp_redsys_order_number', true );
					$order2            = WCRed()->get_order( $order );
					$redirectok        = $order2->get_checkout_payment_url( true ) . '&returnfronredsys=yes';
					$acsurl            = WCRed()->get_redsys_transient( $order . '_insite_acsurl' );
					$pareq             = WCRed()->get_redsys_transient( $order . '_insite_pareq' );
					$md                = WCRed()->get_redsys_transient( $order . '_insite_md' );

					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '$temp_order_number: ' . $temp_order_number );
						WCRed()->log( 'redsys', '$order2: ' . $order2 );
						WCRed()->log( 'redsys', '$redirectok: ' . $redirectok );
						WCRed()->log( 'redsys', '$acsurl: ' . $acsurl );
						WCRed()->log( 'redsys', '$pareq: ' . $pareq );
						WCRed()->log( 'redsys', '$md: ' . $md );
					}

					wc_enqueue_js(
						'$("body").block({
					message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to 3DSecure Form.', 'woocommerce-redsys' ) . '",
					overlayCSS:
					{
						background: "#fff",
						opacity: 0.6
					},
					css: {
						padding:         20,
						textAlign:       "center",
						color:           "#555",
						border:          "3px solid #aaa",
						backgroundColor: "#fff",
						cursor:          "wait",
						lineHeight:      "32px"
					}
				});
				jQuery("#submit_redsys_payment_form").click();
				'
					);
					echo '<form action="' . esc_url( $acsurl ) . '" method="post" id="redsys_payment_form" target="_top">
			<input type="hidden" name="PaReq" value="' . esc_attr( $pareq ) . '" />
			<input type="hidden" name="TermUrl" value="' . esc_url( $redirectok ) . '">
			<input type="hidden" name="MD" value="' . esc_attr( $md ) . '" />
			<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="' . esc_html__( 'Press here if you are not redirected', 'woocommerce-redsys' ) . '" />
			</form>';
				}
			}
		}
	}
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public function add_payment_method() {

		$user_id    = get_current_user_id();
		$token_type = sanitize_text_field( wp_unslash( $_POST['tokentype'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Missing
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/******************************/' );
			WCRed()->log( 'redsys', ' $_POST: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', ' $user_id: ' . $user_id );
			WCRed()->log( 'redsys', ' $token_type: ' . $token_type );
			WCRed()->log( 'redsys', '/******************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', 'return 13' );
		}
		return array(
			'result'   => '',
			'redirect' => WCRed()->get_url_add_payment_method( $this->id, $user_id, $token_type ),
		);
	}
	/**
	 * Redsys hadler.
	 *
	 * @param Array $wp Array.
	 */
	public static function redsys_handle_requests( $wp ) {
		global $woocommerce;
		if ( isset( $_GET['redsys-payment-method'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$redsys_payment_method = sanitize_text_field( wp_unslash( $_GET['redsys-payment-method'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$redsys_gateway        = sanitize_text_field( wp_unslash( $_GET['redsys-gateway'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$redsys_token          = sanitize_text_field( wp_unslash( $_GET['redsys-token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		}
		if ( isset( $redsys_payment_method ) ) {
			$user_id = WCRed()->get_redsys_transient( $redsys_payment_method );
			wc_nocache_headers();
			// Clean the API request.
			$api_request = strtolower( wc_clean( $redsys_payment_method ) );
			$gateway     = strtolower( wc_clean( $redsys_gateway ) );
			$user_id     = WCRed()->get_redsys_transient( $redsys_payment_method );
			$redsys_adr  = self::get_redsys_url_gateway_p( $user_id );
			$redsys_args = self::get_redsys_args_add_method( $redsys_payment_method );
			$form_inputs = array();
			foreach ( $redsys_args as $key => $value ) {
				$form_inputs[] .= '<input type="hidden" name="' . $key . '" value="' . esc_attr( $value ) . '" />';
			}
			wc_enqueue_js(
				' $("body").block({
				message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to Servired/RedSys to make the payment.', 'woocommerce-redsys' ) . '",
				overlayCSS:
				{
					background: "#fff",
					opacity: 0.6
				},
				css: {
					padding:         20,
					textAlign:       "center",
					color:           "#555",
					border:          "3px solid #aaa",
					backgroundColor: "#fff",
					cursor:          "wait",
					lineHeight:      "32px"
				}
			});
			jQuery("#submit_redsys_payment_form").click();
			'
			);
				echo '<form action="' . esc_url( $redsys_adr ) . '" method="post" id="redsys_payment_form" target="_top">
			' . implode( '', $form_inputs ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				. '
			<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="' . esc_html__( 'Pay with Credit Card via Servired/RedSys', 'woocommerce-redsys' ) . '" />
			<a class="button cancel" href="' . esc_url( wc_get_endpoint_url( 'add-payment-method' ) ) . '">' . esc_html__( 'Cancel order &amp; restore cart', 'woocommerce-redsys' ) . '</a>
			</form>';
		}
	}
	/**
	 * Check redsys IPN validity
	 **/
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public function check_ipn_request_is_valid() {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/*************************************/' );
			WCRed()->log( 'redsys', ' function check_ipn_request_is_valid()      ' );
			WCRed()->log( 'redsys', '/*************************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( isset( $_GET['redsys-step'] ) && 'cancel' === $_GET['redsys-step'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/*************************************/' );
				WCRed()->log( 'redsys', ' isset( $_GET["redsys-step"] ) && "cancel" === $_GET["redsys-step"]      ' );
				WCRed()->log( 'redsys', '/*************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			$order_id  = sanitize_text_field( wp_unslash( $_GET['order_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$order     = wc_get_order( $order_id );
			$transient = WCRed()->get_redsys_transient( $order_id . '_iframe' );
			if ( 'returncancel' === $this->wooredsysurlko ) {
				$redirect = $order->get_cancel_order_url();
			} else {
				$redirect = wc_get_checkout_url();
			}
			if ( 'yes' === $transient ) {
				WCRed()->delete_redsys_transient( $order_id . '_iframe' );
				echo '<script>window.top.location.href = "' . esc_url( $redirect ) . '"</script>';
				exit();
			}
		} else {
			$order_id = false;
		}

		if ( isset( $_GET['redsys-iframe'] ) && 'yes' === $_GET['redsys-iframe'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/*************************************/' );
				WCRed()->log( 'redsys', ' isset( $_GET["redsys-iframe"] ) && "yes" === $_GET["redsys-iframe"]      ' );
				WCRed()->log( 'redsys', '/*************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			if ( isset( $_GET['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$order_id      = sanitize_text_field( wp_unslash( $_GET['order_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$order         = wc_get_order( $order_id );
				$transient     = WCRed()->get_redsys_transient( $order_id . '_iframe' );
				$order         = WCRed()->get_order( $order_id );
				$redirect_args = array(
					'utm_nooverride' => '1',
				);

				if ( isset( $_GET['Ds_MerchantParameters'], $_GET['Ds_Signature'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					sleep( 3 );

					$is_redsys_order = WCRed()->is_redsys_order( $order_id );
					$is_paid         = WCRed()->is_paid( $order_id );

					WCRed()->log( 'redsys', '$order_id: ' . $order_id );
					WCRed()->log( 'redsys', '$is_redsys_order: ' . $is_redsys_order );
					WCRed()->log( 'redsys', '$is_paid: ' . $is_paid );

					if ( ( $order && $is_redsys_order && ! $is_paid ) || WCRed()->is_payment_method_change_order( $order_id ) ) {
						WCRed()->log( 'redsys', 'No se ha realizado el pago o es una suscripción' );
						// Check the Redsys URL.
						if ( isset( $_GET['Ds_MerchantParameters'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
							$params = array(
								'Ds_MerchantParameters' => sanitize_text_field( wp_unslash( $_GET['Ds_MerchantParameters'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
								'Ds_Signature'          => sanitize_text_field( wp_unslash( $_GET['Ds_Signature'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
							);
							$this->successful_request( $params );
						}
					} else {
						WCRed()->log( 'redsys', 'Ya se ha realizado el pago y no es una suscripción' );
					}
				}

				// Construye la URL de redirección final con los parámetros adecuados.
				$redirect = add_query_arg( $redirect_args, WCRed()->check_url( $this->get_return_url( $order ) ) );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '$redirect to Thankyopu Page: ' . $redirect );
				}
				if ( 'yes' === $transient ) {
					WCRed()->delete_redsys_transient( $order_id . '_iframe' );
					echo '<script>window.top.location.href = "' . esc_url( $redirect ) . '"</script>';
					exit();
				}
			} else {
				$order_id = false;
			}
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '  Starting check IPN Request  ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', 'HTTP Notification received 2: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', ' ' );
		}
		if ( WCRed()->get_order_id_from_subscription( $order_id ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Is Subscription ID, reurning TRUE' );
			}
			return true;
		}
		if ( isset( $_GET['threeDSMethodURL'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'check_ipn_request_is_valid > $_GET["threeDSMethodURL"]' );
			}
			$order_id = sanitize_text_field( wp_unslash( $_GET['order'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			WCRed()->print_overlay_image();
			WCRed()->do_make_3dmethod( $order_id );
			?>
								<script type="text/javascript">
										document.getElementById('submit_redsys_3ds_method').click();
								</script>
			<?php
			exit;
		}

		if ( isset( $_POST['threeDSMethodData'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '/****************************/' );
							WCRed()->log( 'redsys', '   Es IPN threeDSMethodData   ' );
							WCRed()->log( 'redsys', '/****************************/' );
							WCRed()->log( 'redsys', ' ' );
			}
			return true;
		}

		if ( isset( $_POST['PaRes'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '         Es IPN PaRes         ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			return true;
		}

		$usesecretsha256  = $this->secretsha256;
		$customtestsha256 = $this->customtestsha256;
		$testsha256       = $this->testsha256;

		if ( $usesecretsha256 || $customtestsha256 || $testsha256 ) {
			if ( ! isset( $_POST['Ds_SignatureVersion'] ) || ! isset( $_POST['Ds_MerchantParameters'] ) || ! isset( $_POST['Ds_Signature'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Received INVALID notification from Servired/RedSys' );
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				WCRed()->delete_redsys_transient( 'redsys_signature_' . sanitize_title( $order_id ) );
				return false;
			}
			$version           = sanitize_text_field( wp_unslash( $_POST['Ds_SignatureVersion'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$data              = sanitize_text_field( wp_unslash( $_POST['Ds_MerchantParameters'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$remote_sign       = sanitize_text_field( wp_unslash( $_POST['Ds_Signature'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$mi_obj            = new WooRedsysAPI();
			$decodec           = $mi_obj->decode_merchant_parameters( $data );
			$order_id          = $mi_obj->get_parameter( 'Ds_Order' );
			$secretsha256      = WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_text_field( $order_id ) );
			$is_get_method     = WCRed()->get_redsys_transient( $order_id . '_get_method' );
			$order1            = $order_id;
			$order2            = WCRed()->clean_order_number( $order1 );
			$secretsha256_meta = WCRed()->get_order_meta( $order2, '_redsys_secretsha256', true );

			if ( 'yes' === $is_get_method ) {
				return true;
			}
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'Signature from Redsys: ' . $remote_sign );
				WCRed()->log( 'redsys', 'Name transient remote: redsys_signature_' . sanitize_title( $order_id ) );
				WCRed()->log( 'redsys', 'Secret SHA256 transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
				WCRed()->log( 'redsys', ' ' );
			}

			if ( 'yes' === $this->debug ) {
				$order_id = $mi_obj->get_parameter( 'Ds_Order' );
				WCRed()->log( 'redsys', 'Order ID: ' . $order_id );
			}
			$order           = WCRed()->get_order( $order2 );
			if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
				WCRed()->log( 'redsys', 'check_ipn_request_is_valid: order not found. ds_order=' . ( isset( $order_id ) ? $order_id : '(empty)' ) . ', resolved_id=' . ( isset( $order2 ) ? $order2 : '(empty)' ) . ', remote_ip=' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '(unknown)' ) );
				return false;
			}
			$user_id         = $order->get_customer_id();
			$usesecretsha256 = $this->get_redsys_sha256( $user_id );
			if ( empty( $secretsha256 ) && ! $secretsha256_meta ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', 'Using $usesecretsha256 Settings' );
					WCRed()->log( 'redsys', 'Secret SHA256 Settings: ' . WCRed()->mask_secret( $usesecretsha256 ) );
					WCRed()->log( 'redsys', ' ' );
				}
				$usesecretsha256 = $usesecretsha256;
			} elseif ( $secretsha256_meta ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', 'Using $secretsha256_meta Meta' );
					WCRed()->log( 'redsys', 'Secret SHA256 Meta: ' . WCRed()->mask_secret( $secretsha256_meta ) );
					WCRed()->log( 'redsys', ' ' );
				}
				$usesecretsha256 = $secretsha256_meta;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', 'Using $secretsha256 Transcient' );
					WCRed()->log( 'redsys', 'Secret SHA256 Transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
					WCRed()->log( 'redsys', ' ' );
				}
				$usesecretsha256 = $secretsha256;
			}
			$localsecret = $mi_obj->create_merchant_signature_notif( $usesecretsha256, $data );
			if ( $mi_obj->verify_signature_notif( $data, $remote_sign, $usesecretsha256 ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Received valid notification from Servired/RedSys' );
					WCRed()->log( 'redsys', $data );
				}
				return true;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Received INVALID notification from Servired/RedSys' );
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				WCRed()->delete_redsys_transient( 'redsys_signature_' . sanitize_title( $order_id ) );
				return false;
			}
		} else {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'HTTP Notification received 3: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			// SECURITY (signature bypass fix): without a configured SHA-256 secret the
			// notification HMAC cannot be verified. The previous code trusted the public
			// Ds_MerchantCode (FUC) alone, letting an anonymous request forge a paid
			// notification. Fail closed instead.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'check_ipn_request_is_valid: rejected, no SHA-256 secret configured (merchant-code-only trust removed).' );
			}
			WCRed()->delete_redsys_transient( 'redsys_signature_' . sanitize_title( $order_id ) );
			return false;
		}
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '== End check IPN Request ==' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/******************************************/' );
			WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
			WCRed()->log( 'redsys', '/******************************************/' );
			WCRed()->log( 'redsys', ' ' );
		}
	}
	/**
	 * Check for CRES
	 *
	 * @param  array $post Post data.
	 */
	public function check_confirm_cres( $post ) {
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '           Is CRES            ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		$cres                  = isset( $_POST['cres'] ) ? sanitize_text_field( wp_unslash( $_POST['cres'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$three_ds_session_data = isset( $_POST['threeDSSessionData'] ) ? sanitize_text_field( wp_unslash( $_POST['threeDSSessionData'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$decoded   = (string) rtrim( strtr( base64_decode( $cres ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$json_data = stripslashes( html_entity_decode( $decoded, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) );
		$deco_json = json_decode( $json_data );

		$three_ds_server_trans_id = (string) $deco_json->threeDSServerTransID; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$acs_trans_id             = (string) $deco_json->acsTransID; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$message_type             = (string) $deco_json->messageType; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$message_version          = (string) $deco_json->messageVersion; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$trans_status             = (string) $deco_json->transStatus; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		$order_id = WCRed()->get_redsys_transient( $three_ds_server_trans_id );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$cres: ' . $cres );
			WCRed()->log( 'redsys', '$decoded: ' . $decoded );
			WCRed()->log( 'redsys', '$json_data: ' . $json_data );
			WCRed()->log( 'redsys', '$deco_json: ' . print_r( $deco_json, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', '$three_ds_server_trans_id: ' . $three_ds_server_trans_id );
			WCRed()->log( 'redsys', '$acs_trans_id: ' . $acs_trans_id );
			WCRed()->log( 'redsys', '$message_type: ' . $message_type );
			WCRed()->log( 'redsys', '$message_version: ' . $message_version );
			WCRed()->log( 'redsys', '$trans_status: ' . $trans_status );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		if ( empty( $order_id ) && isset( $_REQUEST['order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_id = (int) sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		if ( empty( $order_id ) && isset( $_REQUEST['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_id = (int) sanitize_text_field( wp_unslash( $_REQUEST['order_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		// Try to get challenge context from transient or order meta.
		$challenge_ctx       = WCRed()->get_redsys_transient( 'redsys_challenge_ctx_' . $three_ds_server_trans_id );
		$final_notify_url    = '';
		$order_total_sign    = '';
		$orderid2            = '';
		$customer            = '';
		$terminal            = '';
		$transaction_type    = '';
		$currency            = '';
		$merchant_cof        = '';
		$merchant_type       = '';
		$excep_sca           = '';
		$token_ioper         = '';
		$merchant_identifier = '';
		$merchant_txnid      = '';
		$secretsha256        = '';

		if ( empty( $challenge_ctx ) && ! empty( $order_id ) ) {
			$challenge_ctx = WCRed()->get_order_meta( $order_id, '_redsys_challenge_ctx', true );
		}

		if ( empty( $challenge_ctx ) ) {
			$ctx_map = get_option( 'redsys_challenge_ctx_map', array() );
			if ( isset( $ctx_map[ $three_ds_server_trans_id ] ) ) {
				$challenge_ctx = $ctx_map[ $three_ds_server_trans_id ];
				if ( empty( $order_id ) && ! empty( $challenge_ctx['order_id'] ) ) {
					$order_id = (int) $challenge_ctx['order_id'];
				}
			}
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		if ( empty( $order_id ) && ! empty( $challenge_ctx['order_id'] ) ) {
			$order_id = (int) $challenge_ctx['order_id'];
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		if ( empty( $order_id ) && ! empty( $deco_json->threeDSSessionData ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$order_id = (int) $deco_json->threeDSSessionData; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		if ( empty( $order_id ) && ! empty( $three_ds_session_data ) ) {
			$order_id = (int) $three_ds_session_data;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		if ( empty( $order_id ) ) {
			$orders_found = wc_get_orders(
				array(
					'limit'    => 1,
					'meta_key' => '_redsys_three_dsserver_transid', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'   => $three_ds_server_trans_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'return'       => 'ids',
				'status'       => array_keys( wc_get_order_statuses() ),
				)
			);
			if ( ! empty( $orders_found[0] ) ) {
				$order_id      = (int) $orders_found[0];
				$challenge_ctx = WCRed()->get_order_meta( $order_id, '_redsys_challenge_ctx', true );
			}
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$cress: ' . $cres );
			WCRed()->log( 'redsys', '$decoded: ' . $decoded );
			WCRed()->log( 'redsys', '$json_data: ' . $json_data );
			WCRed()->log( 'redsys', '$deco_json: ' . print_r( $deco_json, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', '$three_ds_server_trans_id: ' . $three_ds_server_trans_id );
			WCRed()->log( 'redsys', '$acs_trans_id: ' . $acs_trans_id );
			WCRed()->log( 'redsys', '$message_type: ' . $message_type );
			WCRed()->log( 'redsys', '$message_version: ' . $message_version );
			WCRed()->log( 'redsys', '$trans_status: ' . $trans_status );
			WCRed()->log( 'redsys', ' ' );
		}

		$user_id             = get_current_user_id();
		$protocol_version    = WCRed()->get_redsys_transient( 'protocolVersion_' . $order_id );
		$merchant_cof        = WCRed()->get_redsys_transient( $order_id . '_ds_merchant_cof_ini' );
		$merchant_type       = WCRed()->get_redsys_transient( $order_id . '_ds_merchant_cof_type' );
		$excep_sca           = WCRed()->get_redsys_transient( $order_id . '_ds_merchant_excep_sca' );
		$token_ioper         = WCRed()->get_redsys_transient( $order_id . '_insite_token' );
		$merchant_identifier = WCRed()->get_redsys_transient( $order_id . '_insite_token_redsys' );
		$merchant_txnid      = WCRed()->get_redsys_transient( $order_id . '_insite_token_txnid' );
		$redsys_adr          = $this->get_redsys_url_gateway_ws();
		$mi_obj              = new WooRedsysAPIWS();
		$secretsha256        = $this->get_redsys_sha256( $user_id );

		// If the order exists, rebuild required fields deterministically (no empties in REST payload).
		$order = WCRed()->get_order( $order_id );
		if ( ! $order ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Order not found for ChallengeResponse. Aborting.' );
			}
			return false;
		}

		$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		$orderid2         = WCRed()->prepare_order_number( $order_id );
		$customer         = $this->customer;
		$terminal         = $this->terminal;
		$transaction_type = WCRed()->order_needs_preauth( $order_id ) ? '1' : '0';
		$currency_codes   = WCRed()->get_currencies();
		$currency         = $currency_codes[ get_woocommerce_currency() ];

		// Use stored identifiers (transient/meta/context) for COF.
		if ( empty( $merchant_identifier ) && ! empty( $challenge_ctx['identifier'] ) ) {
			$merchant_identifier = $challenge_ctx['identifier'];
		}
		if ( empty( $merchant_cof ) && ! empty( $challenge_ctx['cof_ini'] ) ) {
			$merchant_cof = $challenge_ctx['cof_ini'];
		}
		if ( empty( $merchant_type ) && ! empty( $challenge_ctx['cof_type'] ) ) {
			$merchant_type = $challenge_ctx['cof_type'];
		}
		if ( empty( $merchant_txnid ) && ! empty( $challenge_ctx['cof_txnid'] ) ) {
			$merchant_txnid = $challenge_ctx['cof_txnid'];
		}
		if ( empty( $protocol_version ) && ! empty( $challenge_ctx['protocol_version'] ) ) {
			$protocol_version = $challenge_ctx['protocol_version'];
		}
		if ( empty( $secretsha256 ) && ! empty( $challenge_ctx['secretsha256'] ) ) {
			$secretsha256 = $challenge_ctx['secretsha256'];
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '           Is CRES            ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$protocol_version: ' . $protocol_version );
			WCRed()->log( 'redsys', '$merchant_cof: ' . $merchant_cof );
			WCRed()->log( 'redsys', '$merchant_type: ' . $merchant_type );
			WCRed()->log( 'redsys', '$excep_sca: ' . $excep_sca );
			WCRed()->log( 'redsys', '$token_ioper: ' . $token_ioper );
			WCRed()->log( 'redsys', '$merchant_identifier: ' . $merchant_identifier );
			WCRed()->log( 'redsys', '$merchant_txnid: ' . $merchant_txnid );
			WCRed()->log( 'redsys', '$redsys_adr: ' . $redsys_adr );
			WCRed()->log( 'redsys', '$secretsha256: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'redsys', '/****************************/' );
		}

		if ( $token_ioper ) {
			$token_ioper = '<DS_MERCHANT_IDOPER>' . $merchant_identifier . '</DS_MERCHANT_IDOPER>';
		} else {
			$token_ioper = '';
		}

		if ( 'no' !== $merchant_identifier && ! empty( $merchant_identifier ) ) {
			$merchant_identifier_d = '<DS_MERCHANT_IDENTIFIER>' . $merchant_identifier . '</DS_MERCHANT_IDENTIFIER>';
		} else {
			$merchant_identifier_d = '';
		}

		if ( $merchant_cof ) {
			$merchant_cof_d = '<DS_MERCHANT_COF_INI>' . $merchant_cof . '</DS_MERCHANT_COF_INI>';
		} else {
			$merchant_cof_d = '';
		}

		if ( $merchant_type ) {
			$merchant_type_d = '<DS_MERCHANT_COF_TYPE>' . $merchant_type . '</DS_MERCHANT_COF_TYPE>';
		} else {
			$merchant_type_d = '';
		}

		if ( $merchant_txnid ) {
			$merchant_txnid_d = '<DS_MERCHANT_COF_TXNID>' . $merchant_txnid . '</DS_MERCHANT_COF_TXNID>';
		} else {
			$merchant_txnid_d = '';
		}

		// Override from stored transients used in token C flow.
		$order_total_sign = WCRed()->get_redsys_transient( $order_id . '_insite_merchant_amount' );
		$orderid2         = WCRed()->get_redsys_transient( $order_id . '_insite_merchant_order' );
		$customer         = WCRed()->get_redsys_transient( $order_id . '_insite_merchantcode' );
		$terminal         = WCRed()->get_redsys_transient( $order_id . '_insite_terminal' );
		$transaction_type = WCRed()->get_redsys_transient( $order_id . '_insite_transaction_type' );
		$currency         = WCRed()->get_redsys_transient( $order_id . '_insite_currency' );

		if ( empty( $order_total_sign ) && ! empty( $challenge_ctx['amount'] ) ) {
			$order_total_sign = $challenge_ctx['amount'];
		}
		if ( empty( $orderid2 ) && ! empty( $challenge_ctx['order'] ) ) {
			$orderid2 = $challenge_ctx['order'];
		}
		if ( empty( $customer ) && ! empty( $challenge_ctx['merchantcode'] ) ) {
			$customer = $challenge_ctx['merchantcode'];
		}
		if ( empty( $terminal ) && ! empty( $challenge_ctx['terminal'] ) ) {
			$terminal = $challenge_ctx['terminal'];
		}
		if ( empty( $transaction_type ) && ! empty( $challenge_ctx['transaction_type'] ) ) {
			$transaction_type = $challenge_ctx['transaction_type'];
		}
		if ( empty( $currency ) && ! empty( $challenge_ctx['currency'] ) ) {
			$currency = $challenge_ctx['currency'];
		}
		if ( empty( $final_notify_url ) && ! empty( $challenge_ctx['final_notify_url'] ) ) {
			$final_notify_url = $challenge_ctx['final_notify_url'];
		}

		// Read from order meta if still missing.
		if ( $order_id && ( '' === (string) $order_total_sign || '' === (string) $orderid2 || '' === (string) $customer || '' === (string) $terminal || '' === (string) $transaction_type || '' === (string) $currency || '' === (string) $merchant_identifier || '' === (string) $merchant_txnid || '' === (string) $merchant_cof || '' === (string) $merchant_type ) ) {
			$order_meta_amount   = WCRed()->get_order_meta( $order_id, '_redsys_cres_amount', true );
			$order_meta_order    = WCRed()->get_order_meta( $order_id, '_redsys_cres_order', true );
			$order_meta_customer = WCRed()->get_order_meta( $order_id, '_redsys_cres_customer', true );
			$order_meta_terminal = WCRed()->get_order_meta( $order_id, '_redsys_cres_terminal', true );
			$order_meta_txntype  = WCRed()->get_order_meta( $order_id, '_redsys_cres_transaction_type', true );
			$order_meta_currency = WCRed()->get_order_meta( $order_id, '_redsys_cres_currency', true );
			$order_meta_token    = WCRed()->get_order_meta( $order_id, '_redsys_cres_token', true );
			$order_meta_txnid    = WCRed()->get_order_meta( $order_id, '_redsys_cres_txnid', true );
			$order_meta_cof_ini  = WCRed()->get_order_meta( $order_id, '_redsys_cres_cof_ini', true );
			$order_meta_cof_type = WCRed()->get_order_meta( $order_id, '_redsys_cres_cof_type', true );
			$order_meta_secret   = WCRed()->get_order_meta( $order_id, '_redsys_cres_secret', true );

			if ( '' === (string) $order_total_sign && '' !== (string) $order_meta_amount ) {
				$order_total_sign = $order_meta_amount;
			}
			if ( '' === (string) $orderid2 && '' !== (string) $order_meta_order ) {
				$orderid2 = $order_meta_order;
			}
			if ( '' === (string) $customer && '' !== (string) $order_meta_customer ) {
				$customer = $order_meta_customer;
			}
			if ( '' === (string) $terminal && '' !== (string) $order_meta_terminal ) {
				$terminal = $order_meta_terminal;
			}
			if ( '' === (string) $transaction_type && '' !== (string) $order_meta_txntype ) {
				$transaction_type = $order_meta_txntype;
			}
			if ( '' === (string) $currency && '' !== (string) $order_meta_currency ) {
				$currency = $order_meta_currency;
			}
			if ( '' === (string) $merchant_identifier && '' !== (string) $order_meta_token ) {
				$merchant_identifier = $order_meta_token;
			}
			if ( '' === (string) $merchant_txnid && '' !== (string) $order_meta_txnid ) {
				$merchant_txnid = $order_meta_txnid;
			}
			if ( '' === (string) $merchant_cof && '' !== (string) $order_meta_cof_ini ) {
				$merchant_cof = $order_meta_cof_ini;
			}
			if ( '' === (string) $merchant_type && '' !== (string) $order_meta_cof_type ) {
				$merchant_type = $order_meta_cof_type;
			}
			if ( '' === (string) $secretsha256 && '' !== (string) $order_meta_secret ) {
				$secretsha256 = $order_meta_secret;
			}
		}

		// Clean used ctx map to avoid growth.
		$ctx_map = get_option( 'redsys_challenge_ctx_map', array() );
		if ( isset( $ctx_map[ $three_ds_server_trans_id ] ) ) {
			unset( $ctx_map[ $three_ds_server_trans_id ] );
			update_option( 'redsys_challenge_ctx_map', $ctx_map, false );
		}

		// Fallback: if we have the order, recompute merchant params to avoid empty FUC (SIS0432).
		if ( $order_id && ( '' === (string) $customer || '' === (string) $terminal || '' === (string) $order_total_sign || '' === (string) $orderid2 || '' === (string) $currency ) ) {
			$order = WCRed()->get_order( $order_id );
			if ( $order ) {
				if ( '' === (string) $customer ) {
					$customer = $this->customer;
				}
				if ( '' === (string) $terminal ) {
					$terminal = $this->terminal;
				}
				if ( '' === (string) $order_total_sign ) {
					$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
				}
				if ( '' === (string) $orderid2 ) {
					$orderid2 = WCRed()->prepare_order_number( $order_id );
				}
				if ( '' === (string) $transaction_type ) {
					$transaction_type = WCRed()->order_needs_preauth( $order_id ) ? '1' : '0';
				}
				if ( '' === (string) $currency ) {
					$currency_codes = WCRed()->get_currencies();
					$currency       = $currency_codes[ get_woocommerce_currency() ];
				}
			}
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '           Is CRES            ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
			WCRed()->log( 'redsys', '$orderid2: ' . $orderid2 );
			WCRed()->log( 'redsys', '$customer: ' . $customer );
			WCRed()->log( 'redsys', '$terminal: ' . $terminal );
			WCRed()->log( 'redsys', '$transaction_type: ' . $transaction_type );
			WCRed()->log( 'redsys', '$currency: ' . $currency );
		}

		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}

		$response3ds = array(
			'threeDSInfo'     => 'ChallengeResponse',
			'protocolVersion' => $message_version,
			'cres'            => $cres,
		);

		$response3ds_json = wp_json_encode( $response3ds );

		// Ensure required fields are present before calling REST.
		$required_fields = array(
			'amount'           => $order_total_sign,
			'order'            => $orderid2,
			'merchantcode'     => $customer,
			'terminal'         => $terminal,
			'transaction_type' => $transaction_type,
			'currency'         => $currency,
		);

		$missing_fields = array();

		foreach ( $required_fields as $label => $value ) {
			if ( '' === (string) $value ) {
				$missing_fields[] = $label;
			}
		}

		if ( ! empty( $missing_fields ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log(
					'redsys',
					'Missing required fields for ChallengeResponse REST: ' . implode( ', ', $missing_fields )
				);
			}
			return false;
		}

		$merchant_params_auth = array(
			'DS_MERCHANT_AMOUNT'          => $order_total_sign,
			'DS_MERCHANT_ORDER'           => $orderid2,
			'DS_MERCHANT_MERCHANTCODE'    => $customer,
			'DS_MERCHANT_TERMINAL'        => $terminal,
			'DS_MERCHANT_TRANSACTIONTYPE' => $transaction_type,
			'DS_MERCHANT_CURRENCY'        => $currency,
			'DS_MERCHANT_EMV3DS'          => $response3ds_json,
		);

		// Include COF and token data when available.
		if ( ! empty( $merchant_identifier ) ) {
			$merchant_params_auth['DS_MERCHANT_IDENTIFIER'] = $merchant_identifier;
		}
		if ( ! empty( $merchant_cof ) ) {
			$merchant_params_auth['DS_MERCHANT_COF_INI'] = $merchant_cof;
		}
		if ( ! empty( $merchant_type ) ) {
			$merchant_params_auth['DS_MERCHANT_COF_TYPE'] = $merchant_type;
		}
		if ( ! empty( $merchant_txnid ) ) {
			$merchant_params_auth['DS_MERCHANT_COF_TXNID'] = $merchant_txnid;
		}
		if ( ! empty( $excep_sca ) ) {
			$merchant_params_auth['DS_MERCHANT_EXCEP_SCA'] = $excep_sca;
		}
		// DirectPayment only applies to recurring (token R).
		if ( 'R' === $merchant_type ) {
			$merchant_params_auth['DS_MERCHANT_DIRECTPAYMENT'] = 'true';
		}

		if ( $merchant_identifier && $merchant_txnid ) {
			$merchant_params_auth['DS_MERCHANT_IDENTIFIER'] = $merchant_identifier;
			$merchant_params_auth['DS_MERCHANT_COF_INI']    = $merchant_cof;
			$merchant_params_auth['DS_MERCHANT_COF_TYPE']   = $merchant_type;
			$merchant_params_auth['DS_MERCHANT_COF_TXNID']  = $merchant_txnid;
		}

		if ( ! empty( $this->merchant_group ) && 'yes' === $this->group ) {
			$merchant_params_auth['DS_MERCHANT_GROUP'] = $this->merchant_group;
		}

		// Decide effective test mode for this CRES call: global plugin setting + per-user test mode.
		$order   = WCRed()->get_order( $order_id );
		$user_id = $order ? $order->get_customer_id() : 0;

		$global_test_mode = ( 'yes' === $this->testmode );
		$user_test_mode   = $this->check_user_test_mode( $user_id );
		$test_mode        = ( $global_test_mode || $user_test_mode );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '          The call 8/9 (REST)     ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', 'REST payload trataPeticion 8/9: ' . print_r( $merchant_params_auth, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', '$global_test_mode: ' . ( $global_test_mode ? 'yes' : 'no' ) );
			WCRed()->log( 'redsys', '$user_test_mode: ' . ( $user_test_mode ? 'yes' : 'no' ) );
			WCRed()->log( 'redsys', '$test_mode (effective): ' . ( $test_mode ? 'yes' : 'no' ) );
			WCRed()->log( 'redsys', '$secretsha256 (final): ' . WCRed()->mask_secret( $secretsha256 ) );
		}

		$rest_auth = $this->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'trataPeticion REST 17' );

		if ( is_wp_error( $rest_auth ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'REST error trataPeticion: ' . $rest_auth->get_error_message() );
			}
			$error = $rest_auth->get_error_message();
			do_action( 'redsys_post_payment_error', $order_id, $error );
			wc_add_notice( esc_html__( 'We are having trouble charging the card, please try another one.', 'woocommerce-redsys' ), 'error' );
			return;
		}

		if ( ! empty( $rest_auth['error'] ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Respuesta de error REST: ' . $rest_auth['errorCode'] );
			}
			$error = 'errorCode ' . $rest_auth['errorCode'];
			do_action( 'redsys_post_payment_error', $order_id, $error );
			wc_add_notice( esc_html__( 'We are having trouble charging the card, please try another one.', 'woocommerce-redsys' ), 'error' );
			return;
		}

		$respuestaeds      = array();
		$codigo            = false;
		$ordermi           = false;
		$dstermnal         = false;
		$three_ds_info     = false;
		$protocol_version  = false;
		$acs_url           = false;
		$par_eq            = false;
		$creq              = false;
		$md                = false;
		$authorisationcode = false;
		$dsdate            = date( get_option( 'date_format' ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
		$dshour            = date( 'H:i:s', current_time( 'timestamp', 0 ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested,WordPress.DateTime.RestrictedFunctions.date_date
		$rest_params       = is_array( $rest_auth ) ? $rest_auth : array();

		if ( isset( $rest_params['Ds_EMV3DS'] ) ) {
			$respuestaeds = json_decode( $rest_params['Ds_EMV3DS'] );
		}
		if ( isset( $rest_params['Ds_Response'] ) ) {
			$codigo = (string) $rest_params['Ds_Response'];
		}
		if ( isset( $rest_params['Ds_Order'] ) ) {
			$ordermi = (string) $rest_params['Ds_Order'];
		}
		if ( isset( $rest_params['Ds_Terminal'] ) ) {
			$dstermnal = (string) $rest_params['Ds_Terminal'];
		}
		if ( isset( $respuestaeds->threeDSInfo ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$three_ds_info = trim( $respuestaeds->threeDSInfo ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		if ( isset( $respuestaeds->protocolVersion ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$protocol_version = trim( $respuestaeds->protocolVersion ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		if ( isset( $respuestaeds->acsURL ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$acs_url = trim( $respuestaeds->acsURL ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		if ( isset( $respuestaeds->{'PAReq'} ) ) {
			$par_eq = trim( $respuestaeds->{'PAReq'} );
		}
		if ( isset( $respuestaeds->MD ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$md = trim( $respuestaeds->MD ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		if ( isset( $respuestaeds->{'creq'} ) ) {
			$creq = trim( $respuestaeds->{'creq'} );
		}
		if ( isset( $rest_params['Ds_AuthorisationCode'] ) ) {
			$authorisationcode = trim( $rest_params['Ds_AuthorisationCode'] );
		}

		if ( isset( $rest_params['Ds_Merchant_Identifier'] ) ) {
			$xpiration_date = isset( $rest_params['Ds_ExpiryDate'] ) ? (string) $rest_params['Ds_ExpiryDate'] : '';
			$identifier     = (string) $rest_params['Ds_Merchant_Identifier'];
			$dscardbrand    = isset( $rest_params['Ds_Card_Brand'] ) ? (string) $rest_params['Ds_Card_Brand'] : '';
			$number         = isset( $rest_params['Ds_Card_Number'] ) ? (string) $rest_params['Ds_Card_Number'] : '';
			$number2        = isset( $rest_params['Ds_CardNumber'] ) ? (string) $rest_params['Ds_CardNumber'] : '';
		} else {
			$identifier = false;
		}

		if ( isset( $rest_params['threeDSSessionData'] ) && empty( $order_id ) ) {
			$order_id = (int) $rest_params['threeDSSessionData'];
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', 'Params trataPeticion 16 REST: ' . print_r( $rest_params ?? array(), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', 'Ds_EMV3DS: ' . ( isset( $rest_params['Ds_EMV3DS'] ) ? $rest_params['Ds_EMV3DS'] : '' ) );
			WCRed()->log( 'redsys', '$codigo: ' . $codigo );
			WCRed()->log( 'redsys', 'threeDSInfo: ' . $three_ds_info );
			WCRed()->log( 'redsys', '$protocol_version: ' . $protocol_version );
			WCRed()->log( 'redsys', '$acs_url: ' . $acs_url );
			WCRed()->log( 'redsys', '$par_eq: ' . $par_eq );
			WCRed()->log( 'redsys', '$md: ' . $md );
			WCRed()->log( 'redsys', '$creq: ' . $creq );
			WCRed()->log( 'redsys', '$authorisationcode: ' . $authorisationcode );
		}

		if ( $authorisationcode ) {
			$order  = WCRed()->get_order( $order_id );
			$url_ok = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
			$url_ko = $order->get_cancel_order_url();

			if ( ! empty( $ordermi ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_order_number_redsys', $ordermi );
			}
			if ( ! empty( $dsdate ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_date_redsys', $dsdate );
			}
			if ( ! empty( $dshour ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_hour_redsys', $dshour );
			}
			if ( ! empty( $authorisationcode ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_redsys', $authorisationcode );
			}
			if ( ! empty( $dstermnal ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_terminal_redsys', $dstermnal );
			}

			// Payment completed.
			$order->add_order_note( __( 'HTTP Notification received - payment completed', 'woocommerce-redsys' ) );
			$order->add_order_note( __( 'Authorisation code: ', 'woocommerce-redsys' ) . $authorisationcode );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'payment_complete() 15' );
			}

			$order->payment_complete();
			do_action( 'redsys_post_payment_complete', $order->get_id() );

			$needs_preauth = WCRed()->order_needs_preauth( $order->get_id() );
			if ( $needs_preauth ) {
				$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Payment complete.' );
			}

			$url_ok = add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) );

			wp_safe_redirect( $url_ok );
			exit;
		}
	}

	/**
	 * Check for PaRes
	 *
	 * @param array $post $_POST data.
	 */
	public function check_confirm_pares( $post ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '           Is PaRes           ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}
		$pares                = sanitize_text_field( wp_unslash( $_POST['PaRes'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Missing
		$md                   = sanitize_text_field( wp_unslash( $_POST['MD'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Missing
		$order_id             = WCRed()->get_redsys_transient( $md );
		$order                = WCRed()->get_order( $order_id );
		$user_id              = $order->get_customer_id();
		$type                 = 'ws';
		$redsys_adr           = $this->get_redsys_url_gateway( $user_id, $type );
		$order_total_sign     = WCRed()->get_redsys_transient( 'amount_' . $md );
		$orderid2             = WCRed()->get_redsys_transient( 'order_' . $md );
		$customer             = WCRed()->get_redsys_transient( 'merchantcode_' . $md );
		$ds_merchant_terminal = WCRed()->get_redsys_transient( 'terminal_' . $md );
		$currency             = WCRed()->get_redsys_transient( 'currency_' . $md );
		$customer_token_c     = WCRed()->get_redsys_transient( 'identifier_' . $md );
		$cof_ini              = WCRed()->get_redsys_transient( 'cof_ini_' . $md );
		$cof_type             = WCRed()->get_redsys_transient( 'cof_type_' . $md );
		$cof_txnid            = WCRed()->get_redsys_transient( 'cof_txnid_' . $md );
		$secretsha256         = $this->get_redsys_sha256( $user_id );
		$url_ok               = add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) );
		$needed               = wp_json_encode(
			array(
				'threeDSInfo'     => 'ChallengeResponse',
				'MD'              => $md,
				'protocolVersion' => '1.0.2',
				'PARes'           => $pares,
			)
		);

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '$pares: ' . $pares );
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		$needs_preauth     = WCRed()->order_needs_preauth( $order->get_id() );
		$dstransactiontype = $needs_preauth ? '1' : '0';

		$merchant_params_auth = array(
			'DS_MERCHANT_AMOUNT'          => $order_total_sign,
			'DS_MERCHANT_ORDER'           => $orderid2,
			'DS_MERCHANT_MERCHANTCODE'    => $customer,
			'DS_MERCHANT_TERMINAL'        => $ds_merchant_terminal,
			'DS_MERCHANT_CURRENCY'        => $currency,
			'DS_MERCHANT_TRANSACTIONTYPE' => $dstransactiontype,
			'DS_MERCHANT_EMV3DS'          => $needed,
		);

		if ( ! empty( $customer_token_c ) ) {
			$merchant_params_auth['DS_MERCHANT_IDENTIFIER'] = wp_strip_all_tags( $customer_token_c );
		}
		if ( ! empty( $cof_ini ) ) {
			$merchant_params_auth['DS_MERCHANT_COF_INI'] = wp_strip_all_tags( $cof_ini );
		}
		if ( ! empty( $cof_type ) ) {
			$merchant_params_auth['DS_MERCHANT_COF_TYPE'] = wp_strip_all_tags( $cof_type );
		}
		if ( ! empty( $cof_txnid ) ) {
			$merchant_params_auth['DS_MERCHANT_COF_TXNID'] = wp_strip_all_tags( $cof_txnid );
		}
		if ( ! empty( $this->merchant_group ) && 'yes' === $this->group ) {
			$merchant_params_auth['DS_MERCHANT_GROUP'] = wp_strip_all_tags( $this->merchant_group );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', 'REST payload trataPeticion 3: ' . print_r( $merchant_params_auth, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		$test_mode = $this->check_user_test_mode( $user_id );
		$rest_auth = $this->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'trataPeticion REST 3' );

		if ( is_wp_error( $rest_auth ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'REST error trataPeticion 3: ' . $rest_auth->get_error_message() );
			}
			return false;
		}

		if ( ! empty( $rest_auth['error'] ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Respuesta de error REST: ' . $rest_auth['errorCode'] );
			}
			return false;
		}

		$rest_params      = isset( $rest_auth['params'] ) ? $rest_auth['params'] : array();
		$codigo           = isset( $rest_params['Ds_Response'] ) ? (int) $rest_params['Ds_Response'] : null;
		$auth_code        = isset( $rest_params['Ds_AuthorisationCode'] ) ? (string) $rest_params['Ds_AuthorisationCode'] : '';
		$ds_order         = isset( $rest_params['Ds_Order'] ) ? trim( $rest_params['Ds_Order'] ) : '';
		$ds_merchant_code = isset( $rest_params['Ds_MerchantCode'] ) ? trim( $rest_params['Ds_MerchantCode'] ) : '';
		$ds_terminal      = isset( $rest_params['Ds_Terminal'] ) ? trim( $rest_params['Ds_Terminal'] ) : '';
		$dshour           = isset( $rest_params['Ds_Hour'] ) ? trim( $rest_params['Ds_Hour'] ) : '';
		$dsdate           = isset( $rest_params['Ds_Date'] ) ? trim( $rest_params['Ds_Date'] ) : '';
		$dscardcountry    = isset( $rest_params['Ds_Card_Country'] ) ? trim( $rest_params['Ds_Card_Country'] ) : '';
		$dscargtype       = isset( $rest_params['Ds_Card_Type'] ) ? trim( $rest_params['Ds_Card_Type'] ) : '';

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$rest_params trataPeticion 3 REST: ' . print_r( $rest_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( ( $codigo >= 0 ) && ( $codigo <= 99 ) ) {
					$order->add_order_note( __( 'HTTP Notification received - Payment completed', 'woocommerce-redsys' ) );
					$order->add_order_note( __( 'Authorization code: ', 'woocommerce-redsys' ) . $auth_code );
					WCRed()->update_order_meta( $order_id, '_authorisation_code_redsys', $auth_code );
					WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );
					$order->payment_complete();
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'payment_complete 16' );
			}
			if ( '1' === $dstransactiontype ) {
				$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
			}
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '      Saving Order Meta       ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}

			if ( ! empty( $ds_order ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_order_number_redsys', $ds_order );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '_payment_order_number_redsys saved: ' . $ds_order );
				}
			} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '_payment_order_number_redsys NOT SAVED!!!' );
					WCRed()->log( 'redsys', ' ' );
			}
			if ( ! empty( $dsdate ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_date_redsys', $dsdate );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '_payment_date_redsys saved: ' . $dsdate );
				}
			} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '_payment_date_redsys NOT SAVED!!!' );
					WCRed()->log( 'redsys', ' ' );
			}
			if ( ! empty( $ds_terminal ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_terminal_redsys', $ds_terminal );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '_payment_terminal_redsys saved: ' . $ds_terminal );
				}
			} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '_payment_terminal_redsys NOT SAVED!!!' );
					WCRed()->log( 'redsys', ' ' );
			}
			if ( ! empty( $dshour ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_payment_hour_redsys', $dshour );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '_payment_hour_redsys saved: ' . $dshour );
				}
			} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '_payment_hour_redsys NOT SAVED!!!' );
					WCRed()->log( 'redsys', ' ' );
			}
			if ( ! empty( $auth_code ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_redsys', $auth_code );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '_authorisation_code_redsys saved: ' . $auth_code );
				}
			} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '_authorisation_code_redsys NOT SAVED!!!' );
					WCRed()->log( 'redsys', ' ' );
			}
			if ( ! empty( $currency ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_corruncy_code_redsys', $currency );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '_corruncy_code_redsys saved: ' . $currency );
				}
			} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '_corruncy_code_redsys NOT SAVED!!!' );
					WCRed()->log( 'redsys', ' ' );
			}
					// This meta is essential for later use.
			if ( ! empty( $secretsha256 ) ) {
				WCRed()->update_order_meta( $order->get_id(), '_redsys_secretsha256', $secretsha256 );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '_redsys_secretsha256 NOT SAVED!!!' );
				WCRed()->log( 'redsys', ' ' );
			}
			do_action( 'redsys_post_payment_complete', $order->get_id() );
			return true;
		}
		return false;
	}

	/**
	 * Check for Servired/RedSys HTTP Notification
	 *
	 * @return void
	 */
	public function check_ipn_response() {

		@ob_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		if ( ! isset( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_die( esc_html( 'There is nothing to see here, do not access this page directly (Redsys redirection)' ), '', array( 'response' => 400 ) );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '      check_ipn_response      ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		$post = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST['cres'] ) && ! empty( $_POST['cres'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '           Is CRES            ' );
				WCRed()->log( 'redsys', '/****************************/' );
			}

			$this->check_confirm_cres( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

			return;
		}
		if ( isset( $_GET['redsys-order-id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_id    = sanitize_text_field( wp_unslash( $_GET['redsys-order-id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order       = WCRed()->get_order( $order_id );
			$user_id     = $order->get_customer_id();
			$redsys_args = self::get_redsys_args_p( $order );
			// Determine URL after filter so conditional rules testmode is respected.
			$filtered_testmode = WCRed()->get_order_meta( $order_id, '_redsys_test_mode', true );
			$redsys_gw         = new WC_Gateway_Redsys();
			if ( 'yes' === $filtered_testmode ) {
				$redsys_adr = $redsys_gw->testurl;
			} elseif ( 'no' === $filtered_testmode ) {
				$redsys_adr = $redsys_gw->liveurl;
			} else {
				$redsys_adr = $redsys_gw->get_redsys_url_gateway( $user_id );
			}

			$form_inputs = array();

			foreach ( $redsys_args as $key => $value ) {
				$form_inputs[] .= '<input type="hidden" name="' . $key . '" value="' . esc_attr( $value ) . '" />';
			}

			if ( ! isset( $_GET['redsys-iframe'] ) || 'yes' !== $_GET['redsys-iframe'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				echo '<form action="' . esc_url( $redsys_adr ) . '" method="post" id="redsys_payment_form" target="_top">
				' . implode( '', $form_inputs ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				. '
				<input type="hidden" class="button-alt" id="submit_redsys_payment_form" value="' . esc_html__( 'Pay with Credit Card via Servired/RedSys', 'woocommerce-redsys' ) . '" />
				</form>';
				echo '<script>document.getElementById("redsys_payment_form").submit();</script>';
				exit();
			} else {
				echo '
				<style type="text/css">
					body {
						margin:0;
					}
					.redsys-iframe-container {
						width:100vw;
						height:1000px;
						margin:0 !important;
						padding:0 !important;
						text-align:center !important;
					}
					iframe {
						position: absolute;
						left: 0px;
						display: block;       /* iframes are inline by default */
						border: none;         /* Reset default border */
						width:100vw !important;
						height:1000px;
						margin:0 !important;
						padding:0 !important;
						text-align:center !important;
						margin-left: 0px !important;
						max-width: 100vw !important;
						z-index: 999999999;
					}
				</style>
				
				<form action="' . esc_url( $redsys_adr ) . '" method="post" id="redsys_payment_form" target="redsysiframe">
				' . implode( '', $form_inputs ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				. '
				</form>
					<iframe name="redsysiframe" src="" class="iframe_3DS_Challenge" allowfullscreen></iframe>';
				echo '<script>document.getElementById("redsys_payment_form").submit();</script>';
				exit();
			}
		}

		if ( isset( $_POST['threeDSMethodData'] ) || isset( $_GET['threeDSMethodURL'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'check_ipn_request_is_valid > $_POST["threeDSMethodData"]' );
			}

			$order_id = isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( $order_id ) {
				$three_ds_server_trans_id = WCRed()->get_redsys_transient( 'threeDSServerTransID_' . $order_id );
				$order                    = WCRed()->get_order( $order_id );
				$url                      = $order->get_checkout_payment_url( true ) . '&threeDSServerTransID=' . $three_ds_server_trans_id . '&order=' . $order_id; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			} else {
				$json_datos_3d_secure = (string) sanitize_text_field( wp_unslash( $_POST['threeDSMethodData'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$decoded              = (string) rtrim( strtr( base64_decode( $json_datos_3d_secure ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
				$json_data            = stripslashes( html_entity_decode( $decoded, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) );
				$deco_json            = json_decode( $json_data );
				$order_id             = WCRed()->get_redsys_transient( $deco_json->threeDSServerTransID ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$order                = WCRed()->get_order( $order_id );
				$url                  = $order->get_checkout_payment_url( true ) . '&threeDSServerTransID=' . $deco_json->threeDSServerTransID . '&order=' . $order_id; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			}
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$deco_json: ' . print_r( $deco_json, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', '$order_id: ' . $order_id );
				WCRed()->log( 'redsys', '$url: ' . $url );
			}
			wp_safe_redirect( $url );
			exit;
		}
		if ( isset( $_POST['PaRes'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$result = $this->check_confirm_pares( $post );

			if ( $result ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '      Pares confirmado        ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$md       = sanitize_text_field( wp_unslash( $_POST['MD'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
				$order_id = WCRed()->get_redsys_transient( $md );
				$order    = WCRed()->get_order( $order_id );
				$url_ok   = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
				echo '<script>window.top.location.href = "' . esc_url( $url_ok ) . '"</script>';
				exit();
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '     Pares NO confirmado      ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				echo 'Something was wrong';
				exit();
			}
		} else {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' check_ipn_request_is_valid()      ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			if ( $this->check_ipn_request_is_valid() ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/*********************************/' );
					WCRed()->log( 'redsys', ' YES check_ipn_request_is_valid()      ' );
					WCRed()->log( 'redsys', '/*********************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				header( 'HTTP/1.1 200 OK' );
				do_action( 'valid-redsys-standard-ipn-request', $post ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
			} else {
				wp_die( 'There is nothing to see here, do not access this page directly (Redsys redirection)' );
			}
		}
	}
	/**
	 * Successful Payment.
	 *
	 * @param array $params Post data after notify.
	 */
	public function successful_request( $params = null ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', '      successful_request      ' );
			WCRed()->log( 'redsys', '/****************************/' );
			WCRed()->log( 'redsys', ' ' );
		}

		if ( is_null( $params ) ) {
			$params = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$version     = sanitize_text_field( wp_unslash( $params['Ds_SignatureVersion'] ?? '' ) );
		$data        = sanitize_text_field( wp_unslash( $params['Ds_MerchantParameters'] ?? '' ) );
		$remote_sign = sanitize_text_field( wp_unslash( $params['Ds_Signature'] ?? '' ) );

		if ( isset( $_POST['threeDSMethodData'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$three_ds_method_data = sanitize_text_field( wp_unslash( $_POST['threeDSMethodData'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		} else {
			$three_ds_method_data = '';
		}
		$mi_obj            = new WooRedsysAPI();
		$usesecretsha256   = $this->secretsha256;
		$dscardnumbercompl = '';
		$dsexpiration      = '';
		$dsmerchantidenti  = '';
		$dscardnumber4     = '';
		$dsexpiryyear      = '';
		$dsexpirymonth     = '';
		$user_id           = '';
		$decodedata        = $mi_obj->decode_merchant_parameters( $data );
		$localsecret       = $mi_obj->create_merchant_signature_notif( $usesecretsha256, $data );
		$total             = $mi_obj->get_parameter( 'Ds_Amount' );
		$ordermi           = $mi_obj->get_parameter( 'Ds_Order' );

		// Prevenir procesamiento duplicado con transient de bloqueo.
		$lock_key = 'redsys_processing_' . sanitize_key( $ordermi );
		if ( WCRed()->get_redsys_transient( $lock_key ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'IPN duplicado detectado para pedido ' . $ordermi . '. Ignorando solicitud duplicada.' );
			}
			return;
		}
		WCRed()->set_redsys_transient( $lock_key, 'processing', 60 ); // Lock de 60 segundos.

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
		$response          = (int) $response;
		$secretsha256      = WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_text_field( $ordermi ) );
		$is_add_method     = WCRed()->get_redsys_transient( $ordermi . '_get_method' );
		$order1            = $ordermi;
		$subscription_id   = $order1;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$version: ' . $version );
			WCRed()->log( 'redsys', '$data: ' . $data );
			WCRed()->log( 'redsys', '$remote_sign: ' . $remote_sign );
			WCRed()->log( 'redsys', '$us$threeDSMethodDataer_id: ' . $three_ds_method_data );
			WCRed()->log( 'redsys', '$usesecretsha256: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'redsys', '$total: ' . $total );
			WCRed()->log( 'redsys', '$ordermi: ' . $ordermi );
			WCRed()->log( 'redsys', '$dscode: ' . $dscode );
			WCRed()->log( 'redsys', '$currency_code: ' . $currency_code );
			WCRed()->log( 'redsys', '$response: ' . $response );
			WCRed()->log( 'redsys', '$id_trans: ' . $id_trans );
			WCRed()->log( 'redsys', '$dsdate: ' . $dsdate );
			WCRed()->log( 'redsys', '$dshour: ' . $dshour );
			WCRed()->log( 'redsys', '$dstermnal: ' . $dstermnal );
			WCRed()->log( 'redsys', '$dsmerchandata: ' . $dsmerchandata );
			WCRed()->log( 'redsys', '$dssucurepayment: ' . $dssucurepayment );
			WCRed()->log( 'redsys', '$dscardcountry: ' . $dscardcountry );
			WCRed()->log( 'redsys', '$dsconsumercountry: ' . $dsconsumercountry );
			WCRed()->log( 'redsys', '$dstransactiontype: ' . $dstransactiontype );
			WCRed()->log( 'redsys', '$dsmerchantidenti: ' . $dsmerchantidenti );
			WCRed()->log( 'redsys', '$dscardbrand: ' . $dscardbrand );
			WCRed()->log( 'redsys', '$dsmechandata: ' . $dsmechandata );
			WCRed()->log( 'redsys', '$dscargtype: ' . $dscargtype );
			WCRed()->log( 'redsys', '$dserrorcode: ' . $dserrorcode );
			WCRed()->log( 'redsys', '$dpaymethod: ' . $dpaymethod );
			WCRed()->log( 'redsys', '$response: ' . $response );
			WCRed()->log( 'redsys', '$secretsha256: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'redsys', '$is_add_method: ' . $is_add_method );
			WCRed()->log( 'redsys', '$order1: ' . $order1 );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '$ordermi: ' . $ordermi );
			WCRed()->log( 'redsys', '$is_add_method: ' . $is_add_method );
		}
		$order2 = '';
		if ( 'yes' !== $is_add_method ) {
			$order2 = WCRed()->clean_order_number( $order1 );
			if ( WCRed()->get_order_id_from_subscription( $order2 ) ) {
							$order_id_from_sub = (int) WCRed()->get_order_id_from_subscription( $order2 );
							$order             = WCRed()->get_order( $order_id_from_sub );
				if ( ! $order ) {
					if ( 'yes' === $this->debug ) {
										WCRed()->log( 'redsys', 'Order not found for subscription: ' . $order_id_from_sub );
					}
					return;
				}
							$user_id       = $order->get_customer_id();
							$is_paid       = false;
							$is_add_method = 'yes';
			} else {
				$order = WCRed()->get_order( (int) $order2 );
				if ( ! $order ) {
					if ( 'yes' === $this->debug ) {
											WCRed()->log( 'redsys', 'Order not found: ' . $order2 );
					}
					return;
				}
				$user_id = $order->get_customer_id();
				sleep( 3 );
				$is_paid = WCRed()->is_paid( $order->get_id() );
			}
			if ( 'yes' === $this->debug ) {
								WCRed()->log( 'redsys', ' ' );
								WCRed()->log( 'redsys', '$order2: ' . $order2 );
								WCRed()->log( 'redsys', '$user_id: ' . $user_id );
			}
		}

		if ( $user_id && (int) $user_id > 0 ) {
			$usesecretsha256 = $this->get_redsys_sha256( $user_id );
		}

		// Prefer the per-order key actually used to sign this transaction:
		// first the transient saved at form generation, then the order meta
		// saved by apply_gateway_filter_and_save_meta(), and only as a last
		// resort the gateway settings key (already in $usesecretsha256).
		// Sites using the redsys_modify_data_to_send filter (multi-currency /
		// dual terminal) sign with a different key per order, so verifying
		// with the settings key would always fail and return a 400 to Redsys.
		if ( ! empty( $secretsha256 ) ) {
			$usesecretsha256 = trim( $secretsha256 );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'successful_request: using per-order key (transient) for signature check: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			}
		} elseif ( isset( $order ) && $order ) {
			$secretsha256_meta = WCRed()->get_order_meta( $order->get_id(), '_redsys_secretsha256', true );
			if ( $secretsha256_meta ) {
				$usesecretsha256 = trim( $secretsha256_meta );
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'successful_request: using per-order key (order meta) for signature check: ' . WCRed()->mask_secret( $usesecretsha256 ) );
				}
			}
		}

		// Verify cryptographic signature to prevent payment forgery.
		// $localsecret is kept for the debug log below; the actual
		// verification is delegated to WooRedsysAPI::verify_signature_notif()
		// so the A2A webhook glue can reuse the exact same check.
		$localsecret = $mi_obj->create_merchant_signature_notif( $usesecretsha256, $data );
		if ( ! $mi_obj->verify_signature_notif( $data, $remote_sign, $usesecretsha256 ) ) {
			WCRed()->log( 'redsys', 'successful_request: signature mismatch. ds_order=' . $ordermi . ', resolved_id=' . ( isset( $order2 ) ? $order2 : '(empty)' ) . ', remote_ip=' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '(unknown)' ) );
			header( 'HTTP/1.1 400 Bad Request' );
			return;
		}

		if ( 'yes' === $is_add_method ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/*****************************/' );
				WCRed()->log( 'redsys', ' User is Adding a Credit Card  ' );
				WCRed()->log( 'redsys', '/*****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}

			// Check if the transient already exists to prevent double processing.
			if ( isset( $ordermi ) ) {
				$transient_key = 'redsys_processing_add_method_' . $ordermi;

				// If the transient exists, stop execution.
				if ( false !== WCRed()->get_redsys_transient( $transient_key ) ) {
					return; // Or use wp_die() if this is a critical error.
				}

				// Set the transient to prevent further processing for 5 minutes.
				WCRed()->set_redsys_transient( $transient_key, 'yes', 5 * MINUTE_IN_SECONDS );
			}

			$dscardbrand      = WCRed()->get_card_brand( $dscardbrand );
			$dsexpiration     = $mi_obj->get_parameter( 'Ds_ExpiryDate' );
			$dsmerchantidenti = $mi_obj->get_parameter( 'Ds_Merchant_Identifier' );
			$number           = $mi_obj->get_parameter( 'Ds_Card_Number' );
			$number2          = $mi_obj->get_parameter( 'Ds_CardNumber' );
			$dscardnumber4    = WCRed()->get_last_four( $number, $number2 );
			$dsexpiryyear     = '20' . substr( $dsexpiration, 0, 2 );
			$dsexpirymonth    = substr( $dsexpiration, -2 );
			$redsys_txnid     = $mi_obj->get_parameter( 'Ds_Merchant_Cof_Txnid' );
			$token_type       = WCRed()->get_redsys_transient( $ordermi . '_token_type' );
			if ( WCRed()->get_order_id_from_subscription( $order2 ) ) {
				$user_id = $user_id;
			} else {
				$user_id = WCRed()->get_redsys_transient( $ordermi );
			}
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$dsexpiryyear: ' . $dsexpiryyear );
				WCRed()->log( 'redsys', '$dsexpirymonth: ' . $dsexpirymonth );
				WCRed()->log( 'redsys', ' ' );
			}
			if ( empty( $dsexpiryyear ) || '20' === $dsexpiryyear || '2020' === $dsexpiryyear ) {
				$dsexpiryyear  = '2099';
				$dsexpirymonth = '12';
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$token->set_token( $dsmerchantidenti ): ' . $dsmerchantidenti );
				WCRed()->log( 'redsys', '$token->set_gateway_id( "redsys" ): redsys' );
				WCRed()->log( 'redsys', '$token->set_user_id( $user_id ): ' . $user_id );
				WCRed()->log( 'redsys', '$token->set_card_type( $dscardbrand ): ' . $dscardbrand );
				WCRed()->log( 'redsys', '$token->set_last4( $dscardnumber4 ): ' . $dscardnumber4 );
				WCRed()->log( 'redsys', '$token->set_expiry_month( $dsexpirymonth ): ' . $dsexpirymonth );
				WCRed()->log( 'redsys', '$token->set_expiry_year( $dsexpiryyear ): ' . $dsexpiryyear );
				WCRed()->log( 'redsys', '/*****************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			if ( 'tokenr' === $token_type || WCRed()->get_order_id_from_subscription( $order2 ) ) {
				$token_type = 'R';
			} else {
				$token_type = 'C';
			}
			// Si COF_INI fue N, el token ya existe, no guardamos.
			$cof_ini_sent = WCRed()->get_order_meta( $order2, '_redsys_cof_ini', true );
			if ( 'N' === $cof_ini_sent ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'COF_INI=N: Token already exists, skipping save' );
				}
				return;
			}
			$token = new WC_Payment_Token_CC();
			$token->set_token( $dsmerchantidenti );
			$token->set_gateway_id( 'redsys' );
			$token->set_user_id( $user_id );
			$token->set_card_type( $dscardbrand );
			$token->set_last4( $dscardnumber4 );
			$token->set_expiry_month( $dsexpirymonth );
			$token->set_expiry_year( $dsexpiryyear );
			$token->set_default( true );
			$token->save();
			$token_id = $token->get_id();
			WCRed()->set_txnid( $token_id, $redsys_txnid );
			WCRed()->set_token_type( $token_id, $token_type );
			return;
		}

		if ( ! empty( $three_ds_method_data ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', ' Is successful_request IF $three_ds_method_data' );
				WCRed()->log( 'redsys', '/******************************************/' );
			}
			$decoded_post_json        = base64_decode( $three_ds_method_data ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$decoded_post             = json_decode( $decoded_post_json );
			$three_ds_server_trans_id = $decoded_post->threeDSServerTransID; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$order2                   = WCRed()->get_redsys_transient( $three_ds_server_trans_id );
			$order                    = WCRed()->get_order( (int) $order2 );
			if ( ! $order ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Order not found: ' . $order2 );
				}
				return;
			}
						$user_id = $order->get_customer_id();
			$protocol_version    = WCRed()->get_redsys_transient( 'protocolVersion_' . $order2 );
			$agente_navegador    = WCPSD2()->get_agente_navegador( $order2 );
			$idioma_navegador    = WCPSD2()->get_idioma_navegador( $order2 );
			$altura_pantalla     = WCPSD2()->get_altura_pantalla( $order2 );
			$anchura_pantalla    = WCPSD2()->get_anchura_pantalla( $order2 );
			$profundidad_color   = WCPSD2()->get_profundidad_color( $order2 );
			$diferencia_horaria  = WCPSD2()->get_tz_horaria( $order2 );
			$accept_headers      = WCPSD2()->get_accept_headers( $order2 );
			$javaenabled         = WCPSD2()->get_browserjavaenabled( $order2 );
			$type                = 'ws';
			$redsys_adr          = $this->get_redsys_url_gateway( $user_id, $type );
			if ( 'yes' === $this->not_use_https ) {
				$final_notify_url = $this->notify_url_not_https;
			} else {
				$final_notify_url = $this->notify_url;
			}

			$user_ip       = WCRed()->get_the_ip();
			$datos_usuario = array(
				'threeDSInfo'          => 'AuthenticationData',
				'protocolVersion'      => $protocol_version,
				'browserAcceptHeader'  => $accept_headers,
				'browserColorDepth'    => $profundidad_color,
				'browserIP'            => $user_ip,
				'browserJavaEnabled'   => $javaenabled,
				'browserLanguage'      => $idioma_navegador,
				'browserScreenHeight'  => $altura_pantalla,
				'browserScreenWidth'   => $anchura_pantalla,
				'browserTZ'            => $diferencia_horaria,
				'browserUserAgent'     => $agente_navegador,
				'threeDSServerTransID' => $three_ds_server_trans_id,
				'notificationURL'      => $final_notify_url,
				'threeDSCompInd'       => 'N', // Always N: 3DS Method browser redirect skipped (Safari/ITP blank screen).
			);
			$acctinfo      = WCPSD2()->get_acctinfo( $order, $datos_usuario, $user_id );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$user_id: ' . $user_id );
				WCRed()->log( 'redsys', '$order_id: ' . $order2 );
				WCRed()->log( 'redsys', 'threeDSInfo: AuthenticationData' );
				WCRed()->log( 'redsys', 'protocolVersion: ' . $protocol_version );
				WCRed()->log( 'redsys', 'browserIP: ' . $user_ip );
				WCRed()->log( 'redsys', 'browserJavaEnabled: ' . $javaenabled );
				WCRed()->log( 'redsys', 'browserLanguage: ' . $idioma_navegador );
				WCRed()->log( 'redsys', 'browserScreenHeight: ' . $altura_pantalla );
				WCRed()->log( 'redsys', 'browserScreenWidth: ' . $anchura_pantalla );
				WCRed()->log( 'redsys', 'browserTZ: ' . $agente_navegador );
				WCRed()->log( 'redsys', 'browserUserAgent: ' . $agente_navegador );
				WCRed()->log( 'redsys', 'threeDSServerTransID: ' . $three_ds_server_trans_id );
				WCRed()->log( 'redsys', 'notificationURL: ' . $final_notify_url );
				WCRed()->log( 'redsys', 'threeDSCompInd: : Y' );
				WCRed()->log( 'redsys', 'acctInfo: : ' . $acctinfo );
			}
			$order_total_sign     = WCRed()->get_redsys_transient( 'amount_' . $order2 );
			$orderid2             = WCRed()->get_redsys_transient( 'order_' . $order2 );
			$customer             = $this->customer;
			$ds_merchant_terminal = WCRed()->get_redsys_transient( 'terminal_' . $order2 );
			$currency             = WCRed()->get_redsys_transient( 'currency_' . $order2 );
			$customer_token_c     = WCRed()->get_redsys_transient( 'identifier_' . $order2 );
			$cof_ini              = WCRed()->get_redsys_transient( 'cof_ini_' . $order2 );
			$cof_type             = WCRed()->get_redsys_transient( 'cof_type_' . $order2 );
			$cof_txnid            = WCRed()->get_redsys_transient( 'cof_txnid_' . $order2 );

			$secretsha256 = $this->get_redsys_sha256( $user_id );

			$merchant_params_auth = array(
				'DS_MERCHANT_AMOUNT'          => $order_total_sign,
				'DS_MERCHANT_ORDER'           => $orderid2,
				'DS_MERCHANT_MERCHANTCODE'    => $customer,
				'DS_MERCHANT_TERMINAL'        => $ds_merchant_terminal,
				'DS_MERCHANT_TRANSACTIONTYPE' => '0',
				'DS_MERCHANT_CURRENCY'        => $currency,
				'DS_MERCHANT_EMV3DS'          => $acctinfo,
			);

			if ( ! empty( $this->merchantgroup ) ) {
				$merchant_params_auth['DS_MERCHANT_GROUP'] = wp_strip_all_tags( $this->merchantgroup );
			}
			if ( ! empty( $customer_token_c ) ) {
				$merchant_params_auth['DS_MERCHANT_IDENTIFIER'] = wp_strip_all_tags( $customer_token_c );
			}
			if ( ! empty( $cof_ini ) ) {
				$merchant_params_auth['DS_MERCHANT_COF_INI'] = wp_strip_all_tags( $cof_ini );
			}
			if ( ! empty( $cof_type ) ) {
				$merchant_params_auth['DS_MERCHANT_COF_TYPE'] = wp_strip_all_tags( $cof_type );
			}
			if ( ! empty( $cof_txnid ) ) {
				$merchant_params_auth['DS_MERCHANT_COF_TXNID'] = wp_strip_all_tags( $cof_txnid );
			}

			$test_mode = $this->check_user_test_mode( $user_id );
			$rest_auth = $this->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'trataPeticion REST 12L' );

			if ( is_wp_error( $rest_auth ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'REST error trataPeticion 12L: ' . $rest_auth->get_error_message() );
				}
				return;
			}

			if ( ! empty( $rest_auth['error'] ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Respuesta de error REST: ' . $rest_auth['errorCode'] );
				}
				return;
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$rest_params trataPeticion 12L REST: ' . print_r( $rest_auth['params'] ?? array(), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', ' ' );
			}
		}
		if ( WCRed()->order_contains_subscription( $order->get_id() ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' This is a subscription order ' );
				WCRed()->log( 'redsys', '/****************************/' );
			}
		} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '/********************************/' );
				WCRed()->log( 'redsys', ' This is NOT a subscription order ' );
				WCRed()->log( 'redsys', '/********************************/' );
		}

		// refund.

		if ( '3' === $dstransactiontype ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Is refund' );
			}
			if ( 900 === $response ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Response 900 (refund)' );
				}
				WCRed()->set_redsys_transient( $order->get_id() . '_redsys_refund', 'yes' );

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'WCRed()->update_order_meta to "refund yes"' );
				}
				$status = $order->get_status();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'New Status in request: ' . $status );
				}
				$order->add_order_note( __( 'Order Payment refunded by Redsys', 'woocommerce-redsys' ) );
				WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_refund_redsys', $id_trans );
				return;
			}
			$order->add_order_note( __( 'There was an error refunding', 'woocommerce-redsys' ) );
			exit;
		}

		if ( $is_paid ) {
			exit();
		}

		// Confirm Preauthorization.
		if ( '2' === $dstransactiontype ) {
			if ( 900 === $response ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Response 900 (confirmed preauthorization)' );
				}
				WCRed()->set_redsys_transient( $order->get_id() . '_redsys_preauth', 'yes' );
				$order->add_order_note( __( 'Confirmed Order Preauthorization', 'woocommerce-redsys' ) );
				$status = WCRed()->get_preauth_confirmed_status();
				$order->update_status( $status, __( 'Order ', 'woocommerce-redsys' ) . $status );

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'WCRed()->update_order_meta to "Complete"' );
				}
				$status = $order->get_status();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'New Status in request: ' . $status );
				}
				exit;
			}
			$order->add_order_note( __( 'Redsys return an error confirming preauthorization', 'woocommerce-redsys' ) );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			exit;
		}

		$is_order_paid = WCRed()->get_order_meta( $order->get_id(), '_redsys_done', true );

		if ( 'yes' === $is_order_paid ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Pedido ' . $order->get_id() . ' ya fue procesado anteriormente (_redsys_done = yes). Ignorando IPN duplicado.' );
			}
			WCRed()->delete_redsys_transient( 'redsys_processing_' . sanitize_key( $ordermi ) );
			return;
		}

		$save_token = WCRed()->get_redsys_transient( $order->get_id() . '_redsys_save_token' );
		if ( WCRed()->get_order_id_from_subscription( $subscription_id ) ) {
			$save_token = 'yes';
		}
		// Force save_token for ALL subscription plugins (ASWC, YITH, WBTE, SUMO, etc.),
		// not just WCS. The transient may have expired or not been set.
		if ( 'yes' !== $save_token && WCRed()->order_contains_subscription( $order->get_id() ) && 'yes' !== $this->subsusetokensdisable ) {
			$save_token = 'yes';
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Forced save_token=yes for subscription order (non-WCS plugin detected)' );
			}
		}

		if ( ( WCRed()->order_contains_subscription( $order->get_id() ) && 'yes' !== $this->subsusetokensdisable && (int) $response <= 99 ) || ( ( 'yes' === $this->usetokens ) && ( ! empty( $dsmerchantidenti ) ) && ( '3' !== $dstransactiontype ) && ( '2' !== $dstransactiontype ) && ( 'yes' !== $this->redsysdirectdeb ) && $response <= 99 ) ) {
			if ( WCRed()->check_order_has_sumo_subscriptions( $order->get_id() ) ) {
				if ( function_exists( 'sumo_save_subscription_payment_info' ) ) {
					sumo_save_subscription_payment_info(
						$order->get_id(),
						array(
							'payment_type'       => 'auto',
							'payment_method'     => 'redsys',
							'payment_key'        => $user_id, // Optional. Default it is empty for Manual Payments. Required for Automatic payments(In order to capture the future payments).
							'payment_start_date' => '', // Optional. Default empty. Use only if it is needed by Payment Gateway.
							'payment_end_date'   => '', // Optional. Default empty. Use only if it is needed by Payment Gateway.
						)
					);
				}
			}
			$number           = $mi_obj->get_parameter( 'Ds_Card_Number' );
			$number2          = $mi_obj->get_parameter( 'Ds_CardNumber' );
			$dscardnumber4    = WCRed()->get_last_four( $number, $number2 );
			$dscardbrand      = WCRed()->get_card_brand( $dscardbrand );
			$dsexpiration     = $mi_obj->get_parameter( 'Ds_ExpiryDate' );
			$dsmerchantidenti = $mi_obj->get_parameter( 'Ds_Merchant_Identifier' );

			if ( ( empty( $dsexpiration ) || empty( $dscardbrand2 ) || ( empty( $number ) && empty( $number2 ) ) ) && $this->notiemail ) {
				if ( 'yes' === $this->sendemailsdscard ) {
					$emails = WC()->mailer()->get_emails();
					if ( isset( $emails['Redsys_Missing_Token_Fields_Email'] ) ) {
						$emails['Redsys_Missing_Token_Fields_Email']->trigger( $order, $this->notiemail );
					}
				}
			}
			$dsexpiryyear  = '20' . substr( $dsexpiration, 0, 2 );
			$dsexpirymonth = substr( $dsexpiration, -2 );
			$redsys_txnid  = $mi_obj->get_parameter( 'Ds_Merchant_Cof_Txnid' );
			$token_type    = 'R';
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'SHA256 Settings: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'redsys', 'SHA256 Transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'redsys', 'decode_merchant_parameters: ' . $decodedata );
			WCRed()->log( 'redsys', 'create_merchant_signature_notif: ' . $localsecret );
			WCRed()->log( 'redsys', 'Ds_Amount: ' . $total );
			WCRed()->log( 'redsys', 'Ds_Order: ' . $ordermi );
			WCRed()->log( 'redsys', 'Ds_MerchantCode: ' . $dscode );
			WCRed()->log( 'redsys', 'Ds_Currency: ' . $currency_code );
			WCRed()->log( 'redsys', 'Ds_Response: ' . $response );
			WCRed()->log( 'redsys', 'Ds_AuthorisationCode: ' . $id_trans );
			WCRed()->log( 'redsys', 'Ds_Date: ' . $dsdate );
			WCRed()->log( 'redsys', 'Ds_Hour: ' . $dshour );
			WCRed()->log( 'redsys', 'Ds_Terminal: ' . $dstermnal );
			WCRed()->log( 'redsys', 'Ds_MerchantData: ' . $dsmerchandata );
			WCRed()->log( 'redsys', 'Ds_SecurePayment: ' . $dssucurepayment );
			WCRed()->log( 'redsys', 'Ds_Card_Country: ' . $dscardcountry );
			WCRed()->log( 'redsys', 'Ds_ConsumerLanguage: ' . $dsconsumercountry );
			WCRed()->log( 'redsys', 'Ds_Card_Type: ' . $dscargtype );
			WCRed()->log( 'redsys', 'Ds_TransactionType: ' . $dstransactiontype );
			WCRed()->log( 'redsys', 'Ds_Merchant_Identifiers_Amount: ' . $response );
			WCRed()->log( 'redsys', 'Ds_Card_Brand: ' . $dscardbrand );
			WCRed()->log( 'redsys', 'Ds_MerchantData: ' . $dsmechandata );
			WCRed()->log( 'redsys', 'Ds_ErrorCode: ' . $dserrorcode );
			WCRed()->log( 'redsys', 'Ds_PayMethod: ' . $dpaymethod );
			if ( ! empty( $redsys_txnid ) ) {
				WCRed()->log( 'redsys', 'Ds_Merchant_Cof_Txnid: ' . $redsys_txnid );
			}
			WCRed()->log( 'redsys', '$token_type: R' );
		}

		if ( '0' !== (string) $dstransactiontype && '1' !== (string) $dstransactiontype ) {
			return;
		}

		if ( ! empty( $dscardnumbercomp ) ) {
			$dscardnumbercomp = $dscardnumbercomp;
		} else {
			$dscardnumbercomp = 'unknown';
		}

		if ( ! empty( $dsexpiryyear ) && '2020' !== $dsexpiryyear && '20' !== $dsexpiryyear ) {
			$dsexpiryyear = $dsexpiryyear;
		} else {
			$dsexpiryyear = '2099';
		}

		if ( ! empty( $dsexpirymonth ) ) {
			$dsexpirymonth = $dsexpirymonth;
		} else {
			$dsexpirymonth = '12';
		}

		if ( ! empty( $dscardnumber4 ) ) {
			$dscardnumber4 = $dscardnumber4;
		} else {
			$dscardnumber4 = '0000';
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Ds_Amount: ' . $total );
			WCRed()->log( 'redsys', 'Ds_Order: ' . $order1 );
			WCRed()->log( 'redsys', 'Ds_MerchantCode: ' . $dscode );
			WCRed()->log( 'redsys', 'Ds_Currency: ' . $currency_code );
			WCRed()->log( 'redsys', 'Ds_Response: ' . $response );
			WCRed()->log( 'redsys', 'Ds_AuthorisationCode: ' . $id_trans );
			WCRed()->log( 'redsys', '$order2: ' . $order2 );
			WCRed()->log( 'redsys', 'Ds_TransactionType: ' . $dstransactiontype );
			WCRed()->log( 'redsys', 'Ds_Card_Number: ' . $dscardnumbercomp );
			WCRed()->log( 'redsys', 'Ds_ExpiryDate: ' . $dsexpiration );
			WCRed()->log( 'redsys', 'Ds_Merchant_Identifier: ' . $dsmerchantidenti );
			WCRed()->log( 'redsys', '$dscardnumber4: ' . $dscardnumber4 );
			WCRed()->log( 'redsys', '$dsexpiryyear: ' . $dsexpiryyear );
			WCRed()->log( 'redsys', '$dsexpirymonth: ' . $dsexpirymonth );
			WCRed()->log( 'redsys', 'all data: ' . $decodedata );
			WCRed()->log( 'redsys', 'Response: ' . $response );
		}

		if ( (int) $response <= 99 ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', '$response: <= 99' );
			}
			// authorized.
			$order_total_compare = number_format( $order->get_total(), 2, '', '' );
			$order_total_compare = ltrim( $order_total_compare, '0' );
			$total               = ltrim( $total, '0' );
			if ( 'partial-payment' !== $order->get_status() ) {
				if ( $order_total_compare !== $total ) {
					// amount does not match.
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Payment error: Amounts do not match (order: ' . $order_total_compare . ' - received: ' . $total . ')' );
					}
					// Put this order on-hold for manual checking.
					$order->update_status( 'on-hold', sprintf( __( 'Validation error: Order vs. Notification amounts do not match (order: %1$s - received: %2$s).', 'woocommerce-redsys' ), $order_total_compare, $total ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
					exit;
				}
			} else {
				WCRed()->set_redsys_transient( $order->get_id() . '_redsys_collect', 'yes' );
			}
			$contais_subscription = WCRed()->order_contains_subscription( $order->get_id() );

			if ( $contais_subscription ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Order has subscription' );
				}
			} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Order has not subscription' );
			}
			if ( ( ( WCRed()->order_contains_subscription( $order->get_id() ) && 'yes' !== $this->subsusetokensdisable ) ) || ( ( 'yes' === $this->usetokens ) && ( ! empty( $dsmerchantidenti ) ) && ( '0' === $dsmechandata || '1' === $dsmechandata ) ) ) {
				if ( WCRed()->order_contains_subscription( $order->get_id() ) && 'yes' !== $this->subsusetokensdisable ) {
					$user_id = $order->get_customer_id();
					$tokens  = WC_Payment_Tokens::get_customer_tokens( $user_id, 'redsys' );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Is a Subscription' );
					}
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Is a PSD2 Subscription' );
					}

					$cof_ini_sent = WCRed()->get_order_meta( $order->get_id(), '_redsys_cof_ini', true );
					if ( 'yes' === $save_token && 'N' !== $cof_ini_sent ) {
						$token = new WC_Payment_Token_CC();
						$token->set_token( $dsmerchantidenti );
						$token->set_gateway_id( 'redsys' );
						$token->set_user_id( $order->get_customer_id() );
						$token->set_card_type( $dscardbrand );
						$token->set_last4( $dscardnumber4 );
						$token->set_expiry_month( $dsexpirymonth );
						$token->set_expiry_year( $dsexpiryyear );
						$token->set_default( true );
						$token->save();
						$token_id = $token->get_id();
						WCRed()->set_txnid( $token_id, $redsys_txnid );
						WCRed()->set_token_type( $token_id, 'R' );
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '$redsys_txnid: ' . $redsys_txnid );
							WCRed()->log( 'redsys', '$token_type: R' );
						}
					} elseif ( 'N' === $cof_ini_sent ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'COF_INI=N: Token already exists, skipping save' );
						}
					} elseif ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Dont Save Token' );
					}
				} else {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Token 1 clic' );
					}
					$user_id = $order->get_customer_id();
					$tokens  = WC_Payment_Tokens::get_customer_tokens( $user_id, 'redsys' );
					$cof_ini_sent = WCRed()->get_order_meta( $order->get_id(), '_redsys_cof_ini', true );
					if ( 'yes' === $save_token && 'N' !== $cof_ini_sent ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'NO existe Token C' );
							WCRed()->log( 'redsys', 'Vamos a guardarlo' );
						}
						$token = new WC_Payment_Token_CC();
						$token->set_token( $dsmerchantidenti );
						$token->set_gateway_id( 'redsys' );
						$token->set_user_id( $order->get_customer_id() );
						$token->set_card_type( $dscardbrand );
						$token->set_last4( $dscardnumber4 );
						$token->set_expiry_month( $dsexpirymonth );
						$token->set_expiry_year( $dsexpiryyear );
						$token->set_default( true );
						$token->save();
						$token_id = $token->get_id();
						WCRed()->set_txnid( $token_id, $redsys_txnid );
						WCRed()->set_token_type( $token_id, 'C' );
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', '$redsys_txnid: ' . $redsys_txnid );
							WCRed()->log( 'redsys', '$token_type: C' );
						}
					} elseif ( 'N' === $cof_ini_sent ) {
						if ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'COF_INI=N: Token already exists, skipping save' );
						}
					} elseif ( 'yes' === $this->debug ) {
							WCRed()->log( 'redsys', 'Dont Save Token' );
					}
				}
			}

			$authorisation_code = $id_trans;

			if ( ! WCRed()->get_order_id_from_subscription( $order->get_id() ) ) {

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '      Saving Order Meta       ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $order1 ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_payment_order_number_redsys', $order1 );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_payment_order_number_redsys saved: ' . $order1 );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_payment_order_number_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $dsdate ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_payment_date_redsys', $dsdate );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_payment_date_redsys saved: ' . $dsdate );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_payment_date_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $dsdate ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_payment_terminal_redsys', $dstermnal );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_payment_terminal_redsys saved: ' . $dstermnal );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_payment_terminal_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $dshour ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_payment_hour_redsys', $dshour );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_payment_hour_redsys saved: ' . $dshour );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_payment_hour_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $id_trans ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_redsys', $authorisation_code );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_authorisation_code_redsys saved: ' . $authorisation_code );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_authorisation_code_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $currency_code ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_corruncy_code_redsys', $currency_code );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_corruncy_code_redsys saved: ' . $currency_code );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_corruncy_code_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $dscardcountry ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_card_country_redsys', $dscardcountry );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_card_country_redsys saved: ' . $dscardcountry );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_card_country_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $dscode ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_order_fuc_redsys', $dscode );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_order_fuc_redsys: ' . $dscode );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_order_fuc_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $dscargtype ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_card_type_redsys', 'C' === $dscargtype ? 'Credit' : 'Debit' );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_card_type_redsys saved: ' . $dscargtype );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_card_type_redsys NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				// This meta is essential for later use.
				if ( ! empty( $secretsha256 ) ) {
					WCRed()->update_order_meta( $order->get_id(), '_redsys_secretsha256', $secretsha256 );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
					}
				} elseif ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '_redsys_secretsha256 NOT SAVED!!!' );
						WCRed()->log( 'redsys', ' ' );
				}
				if ( ! empty( $dpaymethod ) ) {
					$order->update_meta_data( '_redsys_dpaymethod', $dpaymethod );
				}
				// Payment completed.
				if ( '1' === $dstransactiontype && 'D' !== $dpaymethod && 'R' !== $dpaymethod ) {
					$order->add_order_note( __( 'HTTP Notification received - Transaction Preauthorized', 'woocommerce-redsys' ) );
				} elseif ( 'D' === $dpaymethod ) {
					$order->add_order_note( __( 'HTTP Notification received - Resident payment', 'woocommerce-redsys' ) );
				} else {
					$order->add_order_note( __( 'HTTP Notification received - Payment completed', 'woocommerce-redsys' ) );
				}
				$order->add_order_note( __( 'Authorization code: ', 'woocommerce-redsys' ) . $authorisation_code );

				if ( '1' === $dstransactiontype && 'D' !== $dpaymethod && 'R' !== $dpaymethod ) {
					WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );
					$order->payment_complete( $order->get_id() );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'payment_complete 17' );
					}
					$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
				} elseif ( ! empty( $dpaymethod ) && 'D' === $dpaymethod ) {
					WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );
					$order->payment_complete( $order->get_id() );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'payment_complete 18' );
					}
					$order->update_status( 'redsys-residentp', __( 'Resident Payment', 'woocommerce-redsys' ) );
				} else {
					WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );
					$order->payment_complete();
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'payment_complete 19' );
					}
				}
				do_action( 'redsys_post_payment_complete', $order->get_id() );

				// Limpiar transient de bloqueo después del procesamiento exitoso.
				WCRed()->delete_redsys_transient( 'redsys_processing_' . sanitize_key( $ordermi ) );

				if ( 'yes' === $this->debug && '1' === $dstransactiontype ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/********************************/' );
					WCRed()->log( 'redsys', '  Order Preauthorized by Redsys   ' );
					WCRed()->log( 'redsys', '/********************************/' );
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', ' ' );
				} elseif ( 'yes' === $this->debug && 'D' === $dpaymethod ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '      Resident Payment        ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', ' ' );
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', '     Payment Complete         ' );
					WCRed()->log( 'redsys', '/****************************/' );
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
			}
		} else {

			$order_id          = $order->get_id();
			$admin_url         = admin_url();
			$url_to_order      = WCRed()->get_order_edit_url( $order_id );
			$ds_response_value = WCRed()->get_error( $response );
			$ds_error_value    = WCRed()->get_error( $dserrorcode );

			if ( $ds_response_value ) {
				$order->add_order_note( __( 'Order cancelled by Redsys: ', 'woocommerce-redsys' ) . $ds_response_value );
				WCRed()->update_order_meta( $order_id, '_redsys_error_payment_ds_response_value', $ds_response_value );
			}

			if ( $ds_error_value ) {
				$order->add_order_note( __( 'Order cancelled by Redsys: ', 'woocommerce-redsys' ) . $ds_error_value );
				WCRed()->update_order_meta( $order_id, '_redsys_error_payment_ds_response_value', $ds_error_value );
			}

			if ( 'yes' === $this->debug ) {
				if ( $ds_response_value ) {
					WCRed()->log( 'redsys', $ds_response_value );
				}
				if ( $ds_error_value ) {
					WCRed()->log( 'redsys', $ds_error_value );
				}
			}

			if ( 'yes' === $this->sendemails && $this->notiemail ) {
				$emails = WC()->mailer()->get_emails();
				if ( isset( $emails['Redsys_Admin_Payment_Error_Email'] ) ) {
					$emails['Redsys_Admin_Payment_Error_Email']->trigger( $order, $ds_response_value, $ds_error_value, $this->notiemail );
				}
				$message = __( '⚠️ A customer has had payment errors: ', 'woocommerce-redsys' ) . $ds_response_value . '. Check order for detais: ' . $url_to_order . ' Check the email for more datails.';
				WCRed()->push( $message );
			}

			if ( 'yes' === $this->sentemailscustomers ) {
				$emails = WC()->mailer()->get_emails();
				if ( isset( $emails['Redsys_Customer_Email_Order'] ) ) {
					$emails['Redsys_Customer_Email_Order']->trigger( $order_id );
				}
			}

			if ( $this->wooredsysurlko ) {
				if ( 'returncancel' === $this->wooredsysurlko ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/********************************/' );
						WCRed()->log( 'redsys', '          Order Cancelled         ' );
						WCRed()->log( 'redsys', '/********************************/' );
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', ' ' );
					}
					$order->update_status( 'cancelled', __( 'Cancelled by Redsys', 'woocommerce-redsys' ) );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/********************************/' );
				WCRed()->log( 'redsys', '          Order Cancelled         ' );
				WCRed()->log( 'redsys', '/********************************/' );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/********************************/' );
				WCRed()->log( 'redsys', '          Order Cancelled         ' );
				WCRed()->log( 'redsys', '/********************************/' );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			if ( $ds_response_value ) {
				wc_add_notice( $ds_response_value, 'error' );
			}
			if ( $ds_error_value ) {
				wc_add_notice( $ds_error_value, 'error' );
			}
			// Limpiar transient de bloqueo en caso de error.
			WCRed()->delete_redsys_transient( 'redsys_processing_' . sanitize_key( $ordermi ) );
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}
	}
	/**
	 * Ask for preauthorization confirmation
	 *
	 * By default it keeps its historical contract (true on a confirmed
	 * capture, false on ANY failure). When `$return_wp_error` is true,
	 * failures return a WP_Error whose message carries the Redsys
	 * code/text (SISxxxx or Ds_Response) so API consumers (e.g. the
	 * redsys-manager/v1 capture endpoint) can surface the gateway
	 * message. Existing callers are unaffected.
	 *
	 * @param  int  $order_id Order ID.
	 * @param  int  $transaction_id Transaction ID.
	 * @param  int  $amount Amount.
	 * @param  bool $return_wp_error Return WP_Error (with gateway detail) instead of false on failure. Default false.
	 *
	 * @return bool|WP_Error True on confirmed capture; false (or WP_Error when $return_wp_error) on failure.
	 */
	public function ask_for_confirm_preauthorization( $order_id, $transaction_id, $amount, $return_wp_error = false ) {

		// post code to REDSYS.
		$order          = WCRed()->get_order( $order_id );
		$terminal       = WCRed()->get_order_meta( $order_id, '_payment_terminal_redsys', true );
		$currency_codes = WCRed()->get_currencies();
		$user_id        = $order->get_customer_id();
		$secretsha256   = $this->get_redsys_sha256( $user_id );
		$commerce_fuc   = WCRed()->get_order_meta( $order_id, '_order_fuc_redsys', true );

		if ( ! $commerce_fuc ) {
			$commerce_fuc = $this->customer;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'Terminal : ', 'woocommerce-redsys' ) . $terminal );
		}

		$transaction_type  = '2';
		$secretsha256_meta = WCRed()->get_order_meta( $order_id, '_redsys_secretsha256', true );
		if ( $secretsha256_meta ) {
			$secretsha256 = $secretsha256_meta;
		} else {
			$secretsha256 = $secretsha256;
		}
		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}

		$redsys_adr        = $this->get_redsys_url_gateway_rest();
		$autorization_code = WCRed()->get_order_meta( $order_id, '_authorisation_code_redsys', true );
		$autorization_date = WCRed()->get_order_meta( $order_id, '_payment_date_redsys', true );
		$currencycode      = WCRed()->get_order_meta( $order_id, '_corruncy_code_redsys', true );
		$merchan_name      = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$merchant_lastnme  = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );

		if ( ! empty( $currencycode ) ) {
			$currency = $currencycode;
		} elseif ( ! empty( $currency_codes ) ) {
				$currency = $currency_codes[ get_woocommerce_currency() ];
		}

		$mi_obj = new WooRedsysAPI();
		$mi_obj->set_parameter( 'DS_MERCHANT_AMOUNT', $amount );
		$mi_obj->set_parameter( 'DS_MERCHANT_ORDER', $transaction_id );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $commerce_fuc );
		$mi_obj->set_parameter( 'DS_MERCHANT_CURRENCY', $currency );
		$mi_obj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $transaction_type );
		$mi_obj->set_parameter( 'DS_MERCHANT_TERMINAL', $terminal );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTURL', $final_notify_url );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLOK', add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLKO', $order->get_cancel_order_url() );
		$mi_obj->set_parameter( 'DS_MERCHANT_CONSUMERLANGUAGE', '001' );
		$mi_obj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', WCRed()->clean_data( WCRed()->product_description( $order, $this->id ) ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $this->commercename );
		$mi_obj->set_parameter( 'DS_MERCHANT_TITULAR', WCRed()->clean_data( $merchan_name ) . ' ' . WCRed()->clean_data( $merchant_lastnme ) );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'URL to Redsys : ', 'woocommerce-redsys' ) . $redsys_adr );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_AMOUNT : ', 'woocommerce-redsys' ) . $amount );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_ORDER : ', 'woocommerce-redsys' ) . $transaction_id );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_MERCHANTCODE : ', 'woocommerce-redsys' ) . $commerce_fuc );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_CURRENCY : ', 'woocommerce-redsys' ) . $currency );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_TRANSACTIONTYPE : ', 'woocommerce-redsys' ) . $transaction_type );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_TERMINAL : ', 'woocommerce-redsys' ) . $terminal );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_MERCHANTURL : ', 'woocommerce-redsys' ) . $final_notify_url );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_URLOK : ', 'woocommerce-redsys' ) . add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ) );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_URLKO : ', 'woocommerce-redsys' ) . $order->get_cancel_order_url() );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_CONSUMERLANGUAGE : 001', 'woocommerce-redsys' ) );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_PRODUCTDESCRIPTION : ', 'woocommerce-redsys' ) . WCRed()->clean_data( WCRed()->product_description( $order, $this->id ) ) );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_MERCHANTNAME : ', 'woocommerce-redsys' ) . $this->commercename );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_AUTHORISATIONCODE : ', 'woocommerce-redsys' ) . $autorization_code );
			WCRed()->log( 'redsys', __( 'Ds_Merchant_TransactionDate : ', 'woocommerce-redsys' ) . $autorization_date );
			WCRed()->log( 'redsys', __( 'ask_for_confirm_preauthorization Asking for order #: ', 'woocommerce-redsys' ) . $order_id );
		}

		$version   = 'HMAC_SHA256_V1';
		$params    = $mi_obj->create_merchant_parameters();
		$signature = $mi_obj->create_merchant_signature( $secretsha256 );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'Next Step, Call', 'woocommerce-redsys' ) );
		}

		$post_arg = wp_remote_post(
			$redsys_adr,
			array(
				'method'      => 'POST',
				'timeout'     => 45,
				'httpversion' => '1.0',
				'user-agent'  => 'WooCommerce',
				'body'        => array(
					'Ds_SignatureVersion'   => $version,
					'Ds_MerchantParameters' => $params,
					'Ds_Signature'          => $signature,
				),
			)
		);

		if ( is_wp_error( $post_arg ) ) {
			if ( $return_wp_error ) {
				return new WP_Error( 'redsys_capture_http', $post_arg->get_error_message() );
			}
			return false;
		}

		// Verificar el código de estado HTTP.
		$http_code = wp_remote_retrieve_response_code( $post_arg );
		if ( 200 !== $http_code ) {
			if ( $return_wp_error ) {
				return new WP_Error(
					'redsys_capture_http',
					sprintf(
						/* translators: %s: HTTP status code returned by Redsys. */
						__( 'Redsys returned HTTP %s.', 'woocommerce-redsys' ),
						(string) $http_code
					)
				);
			}
			return false;
		}

		// Obtener y decodificar el cuerpo de la respuesta.
		$response_body = wp_remote_retrieve_body( $post_arg );
		$response_data = json_decode( $response_body, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Error al decodificar JSON: ' . json_last_error_msg() );
			}
			if ( $return_wp_error ) {
				return new WP_Error( 'redsys_capture_response', __( 'Invalid response from Redsys.', 'woocommerce-redsys' ) );
			}
			return false;
		}

		// Verificar que existan los campos requeridos.
		if ( ! isset( $response_data['Ds_SignatureVersion'], $response_data['Ds_MerchantParameters'], $response_data['Ds_Signature'] ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Campos requeridos faltantes en la respuesta.' );
			}
			if ( $return_wp_error ) {
				// Redsys error responses come as { "errorCode": "SISxxxx" } without merchant parameters.
				if ( isset( $response_data['errorCode'] ) ) {
					$sis_code = (string) $response_data['errorCode'];
					$sis_text = WCRed()->get_error( $sis_code );
					return new WP_Error(
						'redsys_capture_declined',
						$sis_text ? $sis_code . ' - ' . $sis_text : $sis_code,
						array( 'gateway_code' => $sis_code )
					);
				}
				return new WP_Error( 'redsys_capture_response', __( 'Invalid response from Redsys.', 'woocommerce-redsys' ) );
			}
			return false;
		}

		// Decodificar Ds_MerchantParameters.
		$decoded_parameters = $mi_obj->decode_merchant_parameters( $response_data['Ds_MerchantParameters'] );
		if ( ! $decoded_parameters ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Error al decodificar Ds_MerchantParameters.' );
			}
			if ( $return_wp_error ) {
				return new WP_Error( 'redsys_capture_response', __( 'Invalid response from Redsys.', 'woocommerce-redsys' ) );
			}
			return false;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Ds_SignatureVersion Decodificados: ' . $response_data['Ds_SignatureVersion'] );
			WCRed()->log( 'redsys', 'Ds_MerchantParameters Decodificados: ' . $decoded_parameters );
		}

		// Verificar la firma: calcularla localmente y compararla con la recibida.
		$local_signature = $mi_obj->create_merchant_signature_notif( $secretsha256, $response_data['Ds_MerchantParameters'] );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Firma Local Calculada: ' . $local_signature );
			WCRed()->log( 'redsys', 'Firma Recibida: ' . $response_data['Ds_Signature'] );
		}
		if ( ! $mi_obj->verify_signature_notif( $response_data['Ds_MerchantParameters'], $response_data['Ds_Signature'], $secretsha256 ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'La firma de la respuesta NO es válida.' );
			}
			if ( $return_wp_error ) {
				return new WP_Error( 'redsys_capture_signature', __( 'The Redsys response signature is not valid.', 'woocommerce-redsys' ) );
			}
			return false;
		} elseif ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'La firma de la respuesta es válida.' );
		}

		// Parsear los parámetros decodificados (se asume que son JSON).
		$parameters = json_decode( $decoded_parameters, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Error al parsear los parámetros decodificados: ' . json_last_error_msg() );
				WCRed()->log( 'redsys', 'Parámetros Decodificados: ' . $decoded_parameters );
			}
			if ( $return_wp_error ) {
				return new WP_Error( 'redsys_capture_response', __( 'Invalid response from Redsys.', 'woocommerce-redsys' ) );
			}
			return false;
		}

		// Capturar únicamente Ds_Response y Ds_AuthorisationCode.
		$response_code      = isset( $parameters['Ds_Response'] ) ? $parameters['Ds_Response'] : null;
		$authorisation_code = isset( $parameters['Ds_AuthorisationCode'] ) ? $parameters['Ds_AuthorisationCode'] : null;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', "Código de Respuesta: $response_code, Authorisation Code: $authorisation_code" );
		}

		if ( '0900' === $response_code ) {
			$order_obj = wc_get_order( $order_id );
			if ( $order_obj ) {
				$order_obj->update_meta_data( '_authorisationcode_confirm_pre', $authorisation_code );
				$order_obj->save();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', "Authorisation Code guardado en el meta de confirmación preautorización para el pedido #$order_id." );
				}
				$order_obj->update_status( 'completed', __( 'Order Completed', 'woocommerce-redsys' ) );

				$status = $order->get_status();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'New Status in request: ' . $status );
				}
				/**
				 * Fires after a Redsys pre-authorization has been confirmed
				 * (captured) by the gateway.
				 *
				 * Public extension point introduced for the A2A surface so a
				 * capture triggered through any path (admin, API, A2A) can be
				 * observed without polling. Fires only on a confirmed capture.
				 *
				 * @param int    $order_id Order whose pre-authorization was captured.
				 * @param string $amount   Captured amount in Redsys integer format (minor units).
				 */
				do_action( 'redsys_post_authorization', $order_id, $amount );
				return true;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', "No se encontró la orden con ID $order_id para guardar el Authorisation Code de confirmación preautorización." );
				}
				if ( $return_wp_error ) {
					return new WP_Error( 'redsys_capture_order_missing', __( 'Order not found after the capture was confirmed.', 'woocommerce-redsys' ) );
				}
				return false;
			}
		}
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', "Código de Respuesta no manejado específicamente: $response_code." );
		}
		if ( $return_wp_error ) {
			$gateway_code = is_null( $response_code ) ? '' : (string) $response_code;
			$gateway_text = '' !== $gateway_code ? WCRed()->get_error( $gateway_code ) : false;
			return new WP_Error(
				'redsys_capture_declined',
				$gateway_text ? $gateway_code . ' - ' . $gateway_text : trim( __( 'The gateway did not confirm the capture.', 'woocommerce-redsys' ) . ' ' . $gateway_code ),
				array( 'gateway_code' => $gateway_code )
			);
		}
		return false;
	}
	/**
	 * Ask for Cancel preauthorization
	 *
	 * @param  int $order_id Order ID.
	 * @param  int $transaction_id Transaction ID.
	 * @param  int $amount Amount.
	 */
	public function ask_for_cancel_preauthorization( $order_id, $transaction_id, $amount ) {

		// Configurar los parámetros de la solicitud desde los metas del pedido.
		$order          = WCRed()->get_order( $order_id );
		$terminal       = WCRed()->get_order_meta( $order_id, '_payment_terminal_redsys', true );
		$currency_codes = WCRed()->get_currencies();
		$user_id        = $order->get_customer_id();
		$secretsha256   = $this->get_redsys_sha256( $user_id );
		$commerce_fuc   = WCRed()->get_order_meta( $order_id, '_order_fuc_redsys', true );

		if ( ! $commerce_fuc ) {
			$commerce_fuc = $this->customer;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'Terminal : ', 'woocommerce-redsys' ) . $terminal );
		}

		$transaction_type  = '9';
		$secretsha256_meta = WCRed()->get_order_meta( $order_id, '_redsys_secretsha256', true );
		if ( $secretsha256_meta ) {
			$secretsha256 = trim( $secretsha256_meta );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'ask_for_cancel_preauthorization: Using SHA256 from order meta' );
				WCRed()->log( 'redsys', 'ask_for_cancel_preauthorization: SHA256 meta (first6/last4): ' . substr( $secretsha256, 0, 6 ) . '...' . substr( $secretsha256, -4 ) . ' (len=' . strlen( $secretsha256 ) . ')' );
			}
		} else {
			// Si no hay SHA256 en el meta, intentar obtenerlo del gateway original del pedido.
			$payment_method = $order->get_payment_method();
			if ( 'redsys' !== $payment_method ) {
				$all_gateways = WC()->payment_gateways()->payment_gateways();
				if ( isset( $all_gateways[ $payment_method ] ) && method_exists( $all_gateways[ $payment_method ], 'get_redsys_sha256' ) ) {
					$secretsha256 = $all_gateways[ $payment_method ]->get_redsys_sha256( $user_id );
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'ask_for_cancel_preauthorization: SHA256 not in order meta, using ' . $payment_method . ' gateway settings' );
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'ask_for_cancel_preauthorization: WARNING - SHA256 not in order meta, gateway ' . $payment_method . ' not available, using redsys settings' );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'ask_for_cancel_preauthorization: SHA256 not in order meta, using redsys gateway settings' );
			}
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'ask_for_cancel_preauthorization: SHA256 used (first6/last4): ' . substr( $secretsha256, 0, 6 ) . '...' . substr( $secretsha256, -4 ) . ' (len=' . strlen( $secretsha256 ) . ')' );
			WCRed()->log( 'redsys', 'ask_for_cancel_preauthorization: SHA256 from gateway config (first6/last4): ' . substr( $this->get_redsys_sha256( $user_id ), 0, 6 ) . '...' . substr( $this->get_redsys_sha256( $user_id ), -4 ) );
		}

		// Obtener la moneda del meta del pedido, con fallback a la moneda de la tienda.
		$currencycode = WCRed()->get_order_meta( $order_id, '_corruncy_code_redsys', true );
		if ( ! empty( $currencycode ) ) {
			$currency = (int) $currencycode;
		} elseif ( ! empty( $currency_codes ) ) {
			$currency = $currency_codes[ get_woocommerce_currency() ];
		}

		$redsys_adr = $this->get_redsys_url_gateway_rest();

		// Configurar los parámetros para la solicitud.
		$mi_obj = new WooRedsysAPI();
		$mi_obj->set_parameter( 'DS_MERCHANT_AMOUNT', $amount );
		$mi_obj->set_parameter( 'DS_MERCHANT_CURRENCY', $currency );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $commerce_fuc );
		$mi_obj->set_parameter( 'DS_MERCHANT_ORDER', $transaction_id );
		$mi_obj->set_parameter( 'DS_MERCHANT_TERMINAL', $terminal );
		$mi_obj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $transaction_type );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'URL to Redsys : ', 'woocommerce-redsys' ) . $redsys_adr );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_AMOUNT : ', 'woocommerce-redsys' ) . $amount );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_CURRENCY : ', 'woocommerce-redsys' ) . $currency );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_MERCHANTCODE : ', 'woocommerce-redsys' ) . $commerce_fuc );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_ORDER : ', 'woocommerce-redsys' ) . $transaction_id );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_TERMINAL : ', 'woocommerce-redsys' ) . $terminal );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_TRANSACTIONTYPE : ', 'woocommerce-redsys' ) . $transaction_type );
			WCRed()->log( 'redsys', __( 'ask_for_cancel_preauthorization Asking for order #: ', 'woocommerce-redsys' ) . $order_id );
		}

		$version   = 'HMAC_SHA256_V1';
		$params    = $mi_obj->create_merchant_parameters();
		$signature = $mi_obj->create_merchant_signature( $secretsha256 );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'Preparing to send request to Redsys.', 'woocommerce-redsys' ) );
			WCRed()->log( 'redsys', 'Params: ' . $params );
			WCRed()->log( 'redsys', 'Signature: ' . $signature );
		}

		$post_arg = wp_remote_post(
			$redsys_adr,
			array(
				'method'      => 'POST',
				'timeout'     => 45,
				'httpversion' => '1.0',
				'user-agent'  => 'WooCommerce',
				'body'        => array(
					'Ds_SignatureVersion'   => $version,
					'Ds_MerchantParameters' => $params,
					'Ds_Signature'          => $signature,
				),
			)
		);

		// Verificar si hubo un error en la solicitud.
		if ( is_wp_error( $post_arg ) ) {
			$error_message = $post_arg->get_error_message();
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Error en wp_remote_post: ' . $error_message );
			}
			// Manejar el error según corresponda.
			return false;
		}

		// Obtener el código de estado HTTP.
		$http_code = wp_remote_retrieve_response_code( $post_arg );

		// Obtener el cuerpo de la respuesta.
		$response_body = wp_remote_retrieve_body( $post_arg );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Código de Estado HTTP: ' . $http_code );
			WCRed()->log( 'redsys', 'Cuerpo de la Respuesta: ' . $response_body );
		}

		// Verificar el código de estado HTTP.
		if ( 200 !== $http_code ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Respuesta HTTP no exitosa: ' . $http_code );
			}
			// Manejar el código de estado no exitoso.
			return false;
		}

		// Decodificar la respuesta JSON.
		$response_data = json_decode( $response_body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Error al decodificar JSON: ' . json_last_error_msg() );
				WCRed()->log( 'redsys', 'Cuerpo de la Respuesta: ' . $response_body );
			}
			// Manejar el error de decodificación.
			return false;
		}

		// Verificar que los campos necesarios existen.
		if ( ! isset( $response_data['Ds_SignatureVersion'], $response_data['Ds_MerchantParameters'], $response_data['Ds_Signature'] ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Campos requeridos faltantes en la respuesta.' );
				WCRed()->log( 'redsys', 'Respuesta Completa: ' . print_r( $response_data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			// Manejar la falta de campos requeridos.
			return false;
		}

		// Decodificar los parámetros.
		$decoded_parameters = $mi_obj->decode_merchant_parameters( $response_data['Ds_MerchantParameters'] );

		if ( ! $decoded_parameters ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Error al decodificar Ds_MerchantParameters desde Base64.' );
				WCRed()->log( 'redsys', 'Ds_MerchantParameters: ' . $response_data['Ds_MerchantParameters'] );
			}
			return false;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Ds_SignatureVersion Decodificados: ' . $response_data['Ds_SignatureVersion'] );
			WCRed()->log( 'redsys', 'Ds_MerchantParameters Decodificados: ' . $decoded_parameters );
		}

		// Verificar la firma.
		$local_signature = $mi_obj->create_merchant_signature_notif( $secretsha256, $response_data['Ds_MerchantParameters'] );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Firma Local Calculada: ' . $local_signature );
			WCRed()->log( 'redsys', 'Firma Recibida: ' . $response_data['Ds_Signature'] );
		}

		if ( ! $mi_obj->verify_signature_notif( $response_data['Ds_MerchantParameters'], $response_data['Ds_Signature'], $secretsha256 ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'La firma de la respuesta NO es válida.' );
			}
			return false;
		} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'La firma de la respuesta es válida.' );
		}

		// Parsear los parámetros decodificados (asumiendo que son JSON).
		$parameters = json_decode( $decoded_parameters, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Error al parsear los parámetros decodificados: ' . json_last_error_msg() );
				WCRed()->log( 'redsys', 'Parámetros Decodificados: ' . $decoded_parameters );
			}
			return false;
		}

		// Loguear los parámetros decodificados.
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Parámetros Decodificados (Array): ' . print_r( $parameters, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		// **Capturar únicamente Ds_Response y Ds_AuthorisationCode**
		$response_code      = isset( $parameters['Ds_Response'] ) ? $parameters['Ds_Response'] : null;
		$authorisation_code = isset( $parameters['Ds_AuthorisationCode'] ) ? $parameters['Ds_AuthorisationCode'] : null;

		// Loguear información relevante de solo los dos campos.
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', "Código de Respuesta: $response_code, Authorisation Code: $authorisation_code" );
		}

		// **Nueva Lógica: Manejar solo Ds_Response y Ds_AuthorisationCode**
		if ( '0400' === $response_code ) {
			// Obtener el objeto de la orden.
			$order_obj = wc_get_order( $order_id );
			if ( $order_obj ) {
				// Guardar Ds_AuthorisationCode en el meta del pedido.
				$order_obj->update_meta_data( '_authorisationcode_cancel_auth', $authorisation_code );
				$order_obj->save();

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', "Authorisation Code guardado en el meta del pedido #$order_id." );
				}

				// Devolver true según la especificación.
				return true;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', "No se encontró la orden con ID $order_id para guardar el Authorisation Code." );
				}
				// Manejar el error según corresponda.
				return false;
			}
		}

		// Manejar otros códigos de respuesta si es necesario.
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', "Código de Respuesta no manejado específicamente: $response_code." );
		}

		// Puedes añadir lógica adicional para diferentes códigos de respuesta si lo deseas.

		return true;
	}
	/**
	 * Ask for collect remainder
	 *
	 * @param  int    $order_id Order ID.
	 * @param  string $amount Amount.
	 * @return bool
	 */
	public function ask_for_collect_remainder( $order_id, $amount ) {

		// post code to REDSYS.
		$order            = WCRed()->get_order( $order_id );
		$transaction_id2  = WCRed()->prepare_order_number( $order_id, 'redsys' );
		$terminal         = WCRed()->get_order_meta( $order_id, '_payment_terminal_redsys', true );
		$currency_codes   = WCRed()->get_currencies();
		$user_id          = $order->get_customer_id();
		$secretsha256     = $this->get_redsys_sha256( $user_id );
		$customer_token   = WCRed()->get_users_token_bulk( $user_id );
		$order_total_sign = $amount;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'Terminal : ', 'woocommerce-redsys' ) . $terminal );
		}

		$transaction_type  = '0';
		$secretsha256_meta = WCRed()->get_order_meta( $order_id, '_redsys_secretsha256', true );
		if ( $secretsha256_meta ) {
			$secretsha256 = $secretsha256_meta;
		} else {
			$secretsha256 = $secretsha256;
		}
		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}

		$redsys_adr        = $this->get_redsys_url_gateway( $user_id );
		$autorization_code = WCRed()->get_order_meta( $order_id, '_authorisation_code_redsys', true );
		$autorization_date = WCRed()->get_order_meta( $order_id, '_payment_date_redsys', true );
		$currencycode      = WCRed()->get_order_meta( $order_id, '_corruncy_code_redsys', true );
		$merchan_name      = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$merchant_lastnme  = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );

		if ( ! empty( $currencycode ) ) {
			$currency = $currencycode;
		} elseif ( ! empty( $currency_codes ) ) {
				$currency = $currency_codes[ get_woocommerce_currency() ];
		}

		$mi_obj = new WooRedsysAPI();
		$mi_obj->set_parameter( 'DS_MERCHANT_AMOUNT', $order_total_sign );
		$mi_obj->set_parameter( 'DS_MERCHANT_ORDER', $transaction_id2 );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $this->customer );
		$mi_obj->set_parameter( 'DS_MERCHANT_CURRENCY', $currency );
		$mi_obj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $transaction_type );
		$mi_obj->set_parameter( 'DS_MERCHANT_TERMINAL', $terminal );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTURL', $final_notify_url );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLOK', add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLKO', $order->get_cancel_order_url() );
		$mi_obj->set_parameter( 'DS_MERCHANT_CONSUMERLANGUAGE', '001' );
		$mi_obj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', WCRed()->clean_data( WCRed()->product_description( $order, $this->id ) ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_TITULAR', WCRed()->clean_data( $merchan_name ) . ' ' . WCRed()->clean_data( $merchant_lastnme ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $this->commercename );
		if ( ! empty( $this->merchantgroup ) ) {
			$mi_obj->set_parameter( 'DS_MERCHANT_GROUP', $this->merchantgroup );
		}
		$mi_obj->set_parameter( 'DS_MERCHANT_IDENTIFIER', $customer_token );
				$mi_obj->set_parameter( 'DS_MERCHANT_DIRECTPAYMENT', $this->get_directpayment_value() );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'URL to Redsys : ', 'woocommerce-redsys' ) . $redsys_adr );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_AMOUNT : ', 'woocommerce-redsys' ) . $order_total_sign );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_ORDER : ', 'woocommerce-redsys' ) . $transaction_id );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_MERCHANTCODE : ', 'woocommerce-redsys' ) . $this->customer );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_CURRENCY : ', 'woocommerce-redsys' ) . $currency );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_TRANSACTIONTYPE : ', 'woocommerce-redsys' ) . $transaction_type );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_TERMINAL : ', 'woocommerce-redsys' ) . $terminal );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_MERCHANTURL : ', 'woocommerce-redsys' ) . $final_notify_url );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_URLOK : ', 'woocommerce-redsys' ) . add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ) );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_URLKO : ', 'woocommerce-redsys' ) . $order->get_cancel_order_url() );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_CONSUMERLANGUAGE : 001', 'woocommerce-redsys' ) );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_PRODUCTDESCRIPTION : ', 'woocommerce-redsys' ) . WCRed()->clean_data( WCRed()->product_description( $order, $this->id ) ) );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_MERCHANTNAME : ', 'woocommerce-redsys' ) . $this->commercename );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_AUTHORISATIONCODE : ', 'woocommerce-redsys' ) . $autorization_code );
			WCRed()->log( 'redsys', __( 'Ds_Merchant_TransactionDate : ', 'woocommerce-redsys' ) . $autorization_date );
			WCRed()->log( 'redsys', __( 'DS_MERCHANT_IDENTIFIER: ', 'woocommerce-redsys' ) . $customer_token );
			WCRed()->log( 'redsys', __( 'ask_for_collect_remainder Asking for order #: ', 'woocommerce-redsys' ) . $order_id );
		}

		$version   = 'HMAC_SHA256_V1';
		$request   = '';
		$params    = $mi_obj->create_merchant_parameters();
		$signature = $mi_obj->create_merchant_signature( $secretsha256 );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'Next Step, Call', 'woocommerce-redsys' ) );
		}
		$post_arg = wp_remote_post(
			$redsys_adr,
			array(
				'method'      => 'POST',
				'timeout'     => 45,
				'httpversion' => '1.0',
				'user-agent'  => 'WooCommerce',
				'body'        => array(
					'Ds_SignatureVersion'   => $version,
					'Ds_MerchantParameters' => $params,
					'Ds_Signature'          => $signature,
				),
			)
		);
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'The call is already made and this is the response: ', 'woocommerce-redsys' ) . print_r( $post_arg, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}
		if ( is_wp_error( $post_arg ) ) {
			return false;
		}
		return true;
	}
	/**
	 * Check if order is preauthorized
	 *
	 * @param  int $order_id Order ID.
	 * @return bool
	 */
	public function check_confirm_preauth( $order_id ) {

		$order         = WCRed()->get_order( (int) $order_id );
		$order_preauth = WCRed()->get_redsys_transient( $order->get_id() . '_redsys_preauth' );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'Check order status #: ', 'woocommerce-redsys' ) . $order->get_id() );
			WCRed()->log( 'redsys', __( 'Check order status with get_transient: ', 'woocommerce-redsys' ) . $order_preauth );
		}
		if ( 'yes' === $order_preauth ) {
			return true;
		} else {
			return false;
		}
	}
	/**
	 * Check if order is preauthorized
	 *
	 * @param  int $order_id Order ID.
	 */
	public function check_collect_remainder( $order_id ) {

		$order         = WCRed()->get_order( (int) $order_id );
		$order_collect = WCRed()->get_redsys_transient( $order->get_id() . '_redsys_collect' );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', __( 'Check order status #: ', 'woocommerce-redsys' ) . $order->get_id() );
			WCRed()->log( 'redsys', __( 'Check order status with get_transient: ', 'woocommerce-redsys' ) . $order_collect );
		}
		if ( 'yes' === $order_collect ) {
			return true;
		} else {
			return false;
		}
	}

	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public static function redsys_preauthorized_js_callback() {
		global $wpdb;

		if ( ! is_admin() ) {
			return;
		}

		if ( ! isset( $_POST['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}

		set_time_limit( 0 );
		$order_id       = intval( $_POST['order_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$order          = WCRed()->get_order( $order_id );
		$transaction_id = WCRed()->get_redsys_order_number( $order_id );
		WCRed()->set_redsys_transient( 'redys_order_temp_' . $transaction_id, $order_id, 3600 );
		$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		$redsys_class     = new WC_Gateway_Redsys();

		if ( 'yes' === $redsys_class->debug ) {
			WCRed()->log( 'redsys', __( 'Firs step for confirm Preauthorization for order #: ', 'woocommerce-redsys' ) . $order_id );
			WCRed()->log( 'redsys', __( '$transaction_id: ', 'woocommerce-redsys' ) . $transaction_id );
			WCRed()->log( 'redsys', __( '$order_total_sign: ', 'woocommerce-redsys' ) . $order_total_sign );
		}

		if ( ! empty( $transaction_id ) ) {
			if ( 'yes' === $redsys_class->debug ) {
				WCRed()->log( 'redsys', __( 'Checking for Confirm Preauthorization for order #: ', 'woocommerce-redsys' ) . $order_id );
			}
			$confirm_preauthorization = $redsys_class->ask_for_confirm_preauthorization( $order_id, $transaction_id, $order_total_sign );
			if ( ! $confirm_preauthorization ) {

				if ( 'yes' === $redsys_class->debug ) {
					WCRed()->log( 'redsys', __( 'Error confirming Preauthorization', 'woocommerce-redsys' ) );
				}
				$confirm_result = __( 'There was an error confirming Preauthorization', 'woocommerce-redsys' );
			} else {
				@ob_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				if ( 'yes' === $redsys_class->debug && $result ) {
					WCRed()->log( 'redsys', __( 'Confirming Preauthorization = true ', 'woocommerce-redsys' ) );
				}
				WCRed()->delete_redsys_transient( $order_id . '_redsys_preauth' );
				$confirm_result = __( 'Successfully Confirming Preauthorization', 'woocommerce-redsys' );
				WCRed()->log( 'redsys', __( 'Deleted transcient _redsys_preauth', 'woocommerce-redsys' ) );
			}
		} else {
			if ( 'yes' === $redsys_class->debug ) {
				WCRed()->log( 'redsys', __( 'Failed Confirming Preauthorization: No transaction ID', 'woocommerce-redsys' ) );
			}
			$confirm_result = __( 'Confirm Preauthorization Failed: No transaction ID', 'woocommerce-redsys' );
		}

		echo esc_html( $confirm_result );
		wp_die();
	}

	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public static function redsys_cancel_preauthorized_js_callback() {
		global $wpdb;

		if ( ! is_admin() ) {
			return;
		}

		if ( ! isset( $_POST['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}

		set_time_limit( 0 );
		$order_id       = intval( $_POST['order_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$order          = WCRed()->get_order( $order_id );
		$transaction_id = WCRed()->get_redsys_order_number( $order_id );
		WCRed()->set_redsys_transient( 'redys_order_temp_' . $transaction_id, $order_id, 3600 );
		$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		$redsys_class     = new WC_Gateway_Redsys();

		if ( 'yes' === $redsys_class->debug ) {
			WCRed()->log( 'redsys', __( 'Firs step for Cancel Preauthorization for order #: ', 'woocommerce-redsys' ) . $order_id );
			WCRed()->log( 'redsys', __( '$transaction_id: ', 'woocommerce-redsys' ) . $transaction_id );
			WCRed()->log( 'redsys', __( '$order_total_sign: ', 'woocommerce-redsys' ) . $order_total_sign );
			WCRed()->log( 'redsys', 'Payment method: ' . $order->get_payment_method() );
		}

		if ( ! empty( $transaction_id ) ) {
			if ( 'yes' === $redsys_class->debug ) {
				WCRed()->log( 'redsys', __( 'Checking for Cancel Preauthorization for order #: ', 'woocommerce-redsys' ) . $order_id );
			}
			$cancel_preauthorization = $redsys_class->ask_for_cancel_preauthorization( $order_id, $transaction_id, $order_total_sign );
			if ( ! $cancel_preauthorization ) {

				if ( 'yes' === $redsys_class->debug ) {
					WCRed()->log( 'redsys', __( 'Error Canceling Preauthorization', 'woocommerce-redsys' ) );
				}
				$confirm_result = __( 'There was an error cenceling Preauthorization', 'woocommerce-redsys' );
			} else {
				// Cambiar el estado del pedido a 'cancelled' y añadir una nota opcional.
				$order->update_status( 'cancelled', 'Cancelación de preautorización a través de Redsys.' );
				$confirm_result = __( 'Successfully Calceled Preauthorization', 'woocommerce-redsys' );
				WCRed()->log( 'redsys', __( 'Deleted transcient _redsys_preauth', 'woocommerce-redsys' ) );
			}
		} else {
			if ( 'yes' === $redsys_class->debug ) {
				WCRed()->log( 'redsys', __( 'Failed Calceling Preauthorization', 'woocommerce-redsys' ) );
			}
			$confirm_result = __( 'Cancel Preauthorization Failed', 'woocommerce-redsys' );
		}
		echo esc_html( $confirm_result );
		wp_die();
	}

	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public static function redsys_charge_depo_js_callback() {
		global $wpdb;

		if ( ! is_admin() ) {
			return;
		}
		$redsys_depo = new WC_Gateway_redsys();
		set_time_limit( 0 );
		$order_id = intval( $_POST['order_id'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.NonceVerification.Missing
		$order    = WCRed()->get_order( $order_id );
		$total    = $order->get_total();
		foreach ( $order->get_items() as $item ) {
			if ( ! empty( $item['is_deposit'] ) ) {
				$deposit_full_amount_ex_vat = '';
				$deposit_full_amount        = '';
				$deposit_full_amount_ex_vat = (float) $item['_deposit_full_amount_ex_tax'];
				$deposit_full_amount        = (float) $item['_deposit_full_amount'];

				if ( ! empty( $deposit_full_amount ) ) {
					$amount = $deposit_full_amount + $amount;
				} else {
					$amount = $deposit_full_amount_ex_vat + $amount;
				}
			}
		}
		$charge           = $amount - $total;
		$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		$transaction_id   = WCRed()->get_redsys_order_number( $order_id );

		if ( 'yes' === $redsys_depo->debug ) {
			WCRed()->log( 'redsys', __( 'First step for collect remainder for order #: ', 'woocommerce-redsys' ) . $order_id );
		}

		if ( ! empty( $transaction_id ) ) {
			if ( 'yes' === $redsys_depo->debug ) {
				WCRed()->log( 'redsys', __( 'Checking for collect remainder for for order #: ', 'woocommerce-redsys' ) . $order_id );
			}
			$confirm_collect_remainder = $redsys_depo->ask_for_collect_remainder( $order_id, $order_total_sign );
			if ( ! $confirm_collect_remainder ) {

				if ( 'yes' === $redsys_depo->debug ) {
					WCRed()->log( 'redsys', __( 'Error Collecting Remainder', 'woocommerce-redsys' ) );
				}
				$confirm_result = __( 'There was an error collecting remainder', 'woocommerce-redsys' );
			} else {
				$x = 0;
				do {
					sleep( 5 );
					$result = $redsys_depo->check_collect_remainder( $order_id );
					++$x;
				} while ( $x <= 20 && false === $result );

				// Forzar recarga del pedido desde la BD para evitar doble notificación
				// si algún hook cargó el pedido antes del sleep y quedó cacheado.
				// Compatibilidad con CPT (wp_posts) y HPOS (custom tables).
				clean_post_cache( $order_id );
				wp_cache_delete( $order_id, 'posts' );
				wp_cache_delete( $order_id, 'post_meta' );
				wp_cache_delete( $order_id, 'orders' );
				wp_cache_delete( $order_id, 'order_meta' );
				if ( class_exists( 'Automattic\WooCommerce\Caches\OrderCache' ) ) {
					$order_cache = wc_get_container()->get( \Automattic\WooCommerce\Caches\OrderCache::class );
					$order_cache->remove( $order_id );
				}

				@ob_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

				if ( 'yes' === $redsys_depo->debug && $result ) {
					WCRed()->log( 'redsys', __( 'Confirming Collecting Remainder = true ', 'woocommerce-redsys' ) );
				}

				if ( 'yes' === $redsys_depo->debug && ! $result ) {
					WCRed()->log( 'redsys', __( 'Confirming Collecting Remainder = false ', 'woocommerce-redsys' ) );
				}

				if ( $result ) {
					WCRed()->delete_redsys_transient( $order_id . '_redsys_collect' );
					$confirm_result = __( 'Successfully Collected Remainder', 'woocommerce-redsys' );
					WCRed()->log( 'redsys', __( 'Deleted transcient _redsys_collect', 'woocommerce-redsys' ) );

					foreach ( $order->get_items() as $order_item_id => $order_item ) {

						if ( 'yes' === $redsys_depo->debug && $order_item_id ) {
							WCRed()->log( 'redsys', 'Item ID: ' . $order_item_id );
						} else {
							WCRed()->log( 'redsys', 'No Item ID?' );
						}
						wc_add_order_item_meta( $order_item_id, '_remaining_balance_paid', 1 );
					}
					WCRed()->update_order_meta( $order_id, '_order_total', $amount );
					$order->update_status( 'completed', __( 'Order Completed', 'woocommerce-redsys' ) );

				} else {
					if ( 'yes' === $redsys_depo->debug && $result ) {
						WCRed()->log( 'redsys', __( 'Failed Collecting Remainder, please try again', 'woocommerce-redsys' ) );
					}
					$confirm_result = __( 'Failed Collecting Remainder, please try again', 'woocommerce-redsys' );
				}
			}
		} else {
			if ( 'yes' === $redsys_depo->debug ) {
				WCRed()->log( 'redsys', __( 'Failed Collecting Remainder: No transaction ID', 'woocommerce-redsys' ) );
			}
			$confirm_result = __( 'Confirm Collecting Remainder: No transaction ID', 'woocommerce-redsys' );
		}

		echo esc_html( $confirm_result );
		wp_die();
	}
	/**
	 * Process a refund if supported.
	 *
	 * @param int    $order_id Order ID.
	 * @param float  $amount Refund amount.
	 * @param string $reason Refund reason.
	 * @return bool|WP_Error True or false based on success, or a WP_Error object.
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		// Do your refund here. Refund $amount for the order with ID $order_id _transaction_id.
		set_time_limit( 0 );
		$order = wc_get_order( $order_id );

		$transaction_id = WCRed()->get_redsys_order_number( $order_id );
		if ( ! $amount ) {
			$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		} else {
			$order_total_sign = WCRed()->redsys_amount_format( $amount );
		}

		if ( ! empty( $transaction_id ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '       Once upon a time       ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', __( 'check_redsys_refund Asking por order #: ', 'woocommerce-redsys' ) . $order_id );
			}

			$refund_asked = WCRed()->ask_for_refund( $order_id, $transaction_id, $order_total_sign, $this->id );

			if ( is_wp_error( $refund_asked ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', __( 'Refund Failed: ', 'woocommerce-redsys' ) . $refund_asked->get_error_message() );
				}
				return new WP_Error( 'error', $refund_asked->get_error_message() );
			}
			if ( $refund_asked ) {
				WCRed()->delete_redsys_transient( $order->get_id() . '_redsys_refund' );
				/**
				 * Fires after a Redsys refund has been accepted by the gateway.
				 *
				 * Public extension point introduced for the A2A surface so a
				 * refund triggered through any path (admin, API, A2A) can be
				 * observed without polling. Fires only on a confirmed refund.
				 *
				 * @param int        $order_id Order that was refunded.
				 * @param float|null $amount   Amount refunded; null means full total.
				 * @param string     $reason   Optional refund reason.
				 */
				do_action( 'redsys_post_refund', $order_id, $amount, $reason );
				return true;
			}
		} else {
			if ( 'yes' === $this->debug && $result ) {
				WCRed()->log( 'redsys', __( 'Refund Failed: No transaction ID', 'woocommerce-redsys' ) );
			}
			return new WP_Error( 'error', __( 'Refund Failed: No transaction ID', 'woocommerce-redsys' ) );
		}
	}
	/**
	 * Add Bulk Actions
	 *
	 * @param array $bulk_actions All bulk actions.
	 */
	public static function redsys_add_bulk_actions( $bulk_actions ) {

		if ( 'yes' === WCRed()->get_redsys_option( 'bulkcharge', 'redsys' ) ) {
			$bulk_actions['redsys_charge_invoice_token'] = __( 'Immediate Redsys Charge', 'woocommerce-redsys' );
		}
		if ( 'yes' === WCRed()->get_redsys_option( 'preauthorization', 'redsys' ) ) {
			$bulk_actions['redsys_aprobe_preauthorizations'] = __( 'Approve Pre-authorization', 'woocommerce-redsys' );
		}
		if ( 'yes' === WCRed()->get_redsys_option( 'bulkrefund', 'redsys' ) ) {
			$bulk_actions['redsys_bulk_refund'] = __( 'Bulk Refund Redsys (Warning)', 'woocommerce-redsys' );
		}
		return $bulk_actions;
	}
	/**
	 * Process Bulk Actions
	 *
	 * @param Object $order Redirect to.
	 */
	public static function charge_invoive_by_order( $order ) {
		$class_redsys = new WC_Gateway_Redsys();
		$user_id      = $order->get_customer_id();
		$status       = $order->get_status();
		$order_id     = $order->get_id();

		if ( 'pending' === $status ) {

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/**********************************************/' );
				WCRed()->log( 'redsys', '                Global function                 ' );
				WCRed()->log( 'redsys', '/**********************************************/' );
				WCRed()->log( 'redsys', '$user_id: ' . $user_id );
				WCRed()->log( 'redsys', '$status: ' . $status );
				WCRed()->log( 'redsys', '$order_id: ' . $order_id );
				WCRed()->log( 'redsys', ' ' );
			}

			$order_total_sign     = '';
			$transaction_id2      = '';
			$transaction_type     = '';
			$ds_merchant_terminal = '';
			$final_notify_url     = '';
			$returnfromredsys     = '';
			$gatewaylanguage      = '';
			$currency             = '';
			$secretsha256         = '';
			$customer             = '';
			$url_ok               = '';
			$product_description  = '';
			$merchant_name        = '';

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '  Generating Tokenized call   ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$order_id: ' . $order_id );
				WCRed()->log( 'redsys', '$user_id: ' . $user_id );
				WCRed()->log( 'redsys', ' ' );
			}

			$type       = 'ws';
			$order      = WCRed()->get_order( $order_id );
			$redsys_adr = $class_redsys->get_redsys_url_gateway( $user_id, $type );

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', 'Using WS URL: ' . $redsys_adr );
				WCRed()->log( 'redsys', ' ' );
			}
			$currency_codes = WCRed()->get_currencies();

			$transaction_id2  = WCRed()->prepare_order_number( $order_id, 'redsys' );
			$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
				WCRed()->log( 'redsys', ' ' );
			}

			$transaction_type = '0';

			$gatewaylanguage = $class_redsys->redsyslanguage;

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$gatewaylanguage: ' . $order_total_sign );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$transaction_type: ' . $transaction_type );
			}

			if ( $class_redsys->wooredsysurlko ) {
				if ( 'returncancel' === $class_redsys->wooredsysurlko ) {
					$returnfromredsys = $order->get_cancel_order_url();
				} else {
					$returnfromredsys = wc_get_checkout_url();
				}
			} else {
				$returnfromredsys = $order->get_cancel_order_url();
			}
			if ( 'yes' === $class_redsys->useterminal2 ) {
				$toamount  = number_format( $class_redsys->toamount, 2, '', '' );
				$terminal  = $class_redsys->terminal;
				$terminal2 = $class_redsys->terminal2;
				if ( $order_total_sign <= $toamount ) {
					$ds_merchant_terminal = $terminal2;
				} else {
					$ds_merchant_terminal = $terminal;
				}
			} else {
				$ds_merchant_terminal = $class_redsys->terminal;
			}

			if ( 'yes' === $class_redsys->not_use_https ) {
				$final_notify_url = $class_redsys->notify_url_not_https;
			} else {
				$final_notify_url = $class_redsys->notify_url;
			}
			$customer_token    = WCRed()->get_users_token_bulk( $user_id, 'R' );
			$customer_token_id = WCRed()->get_users_token_bulk( $user_id, 'R', 'id' );
			$txnid             = WCRed()->get_txnid( $customer_token_id );

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$customer_token: ' . $customer_token );
				WCRed()->log( 'redsys', ' ' );
			}

			$redsys_data_send = array();

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'Order Currency: ' . get_woocommerce_currency() );
				WCRed()->log( 'redsys', ' ' );
			}

			$currency            = $currency_codes[ get_woocommerce_currency() ];
			$secretsha256        = $class_redsys->get_redsys_sha256( $user_id );
			$customer            = $class_redsys->customer;
			$url_ok              = add_query_arg( 'utm_nooverride', '1', $class_redsys->get_return_url( $order ) );
			$product_description = WCRed()->product_description( $order, 'redsys' );
			$merchant_name       = $class_redsys->commercename;

			$redsys_data_send = array(
				'order_total_sign'    => $order_total_sign,
				'transaction_id2'     => $transaction_id2,
				'transaction_type'    => $transaction_type,
				'DSMerchantTerminal'  => $ds_merchant_terminal,
				'final_notify_url'    => $final_notify_url,
				'returnfromredsys'    => $returnfromredsys,
				'gatewaylanguage'     => $gatewaylanguage,
				'currency'            => $currency,
				'secretsha256'        => $secretsha256,
				'customer'            => $customer,
				'url_ok'              => $url_ok,
				'product_description' => $product_description,
				'merchant_name'       => $merchant_name,
				'testmode'            => ( 'yes' === $class_redsys->testmode || $class_redsys->check_user_test_mode( $user_id ) ) ? 'yes' : 'no',
			);

			$redsys_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'redsys_modify_data_to_send', $redsys_data_send, $order_id, 'redsys', 'yes' === $class_redsys->debug );

			$secretsha256     = $redsys_data_send['secretsha256'];
			$order_total_sign = $redsys_data_send['order_total_sign'];
			$orderid2         = $redsys_data_send['transaction_id2'];
			$customer         = $redsys_data_send['customer'];
			$currency         = $redsys_data_send['currency'];
			$transaction_type = $redsys_data_send['transaction_type'];
			$terminal         = $redsys_data_send['DSMerchantTerminal'];
			$final_notify_url = WCRed()->check_url( $redsys_data_send['final_notify_url'] );
			$url_ok           = WCRed()->check_url( $redsys_data_send['url_ok'] );
			$gatewaylanguage  = $redsys_data_send['gatewaylanguage'];
			$merchant_name    = $redsys_data_send['merchant_name'];
			$merchan_name     = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
			$merchant_lastnme = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$order_total_sign: ' . $order_total_sign );
				WCRed()->log( 'redsys', '$order: ' . $orderid2 );
				WCRed()->log( 'redsys', '$customer: ' . $customer );
				WCRed()->log( 'redsys', '$currency: ' . $currency );
				WCRed()->log( 'redsys', '$transaction_type: 0' );
				WCRed()->log( 'redsys', '$terminal: ' . $terminal );
				WCRed()->log( 'redsys', '$url_ok: ' . $url_ok );
				WCRed()->log( 'redsys', '$gatewaylanguage: ' . $gatewaylanguage );
				WCRed()->log( 'redsys', '$final_notify_url: ' . $final_notify_url );
				WCRed()->log( 'redsys', ' ' );
			}

			$merchant_params_auth = array(
				'DS_MERCHANT_AMOUNT'          => $order_total_sign,
				'DS_MERCHANT_ORDER'           => $orderid2,
				'DS_MERCHANT_MERCHANTCODE'    => $customer,
				'DS_MERCHANT_TERMINAL'        => $terminal,
				'DS_MERCHANT_TRANSACTIONTYPE' => $transaction_type,
				'DS_MERCHANT_CURRENCY'        => $currency,
				'DS_MERCHANT_IDENTIFIER'      => $customer_token,
				'DS_MERCHANT_COF_INI'         => 'N',
				'DS_MERCHANT_COF_TYPE'        => 'R',
				'DS_MERCHANT_COF_TXNID'       => $txnid,
				'DS_MERCHANT_EXCEP_SCA'       => 'MIT',
				'DS_MERCHANT_DIRECTPAYMENT'   => $class_redsys->get_directpayment_value( true ),
				'DS_MERCHANT_EMV3DS'          => '{"threeDSInfo":"CardData"}',
			);

			if ( ! empty( $class_redsys->merchantgroup ) ) {
				$merchant_params_auth['DS_MERCHANT_GROUP'] = wp_strip_all_tags( $class_redsys->merchantgroup );
			}

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', '          The call 10 (REST)          ' );
				WCRed()->log( 'redsys', '/****************************/' );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', 'REST payload: ' . print_r( $merchant_params_auth, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', ' ' );
			}

			$test_mode     = $class_redsys->check_user_test_mode( $user_id );
			$rest_auth     = $class_redsys->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'iniciaPeticion REST 6' );
			$rest_params_1 = isset( $rest_auth['params'] ) ? $rest_auth['params'] : array();

			if ( is_wp_error( $rest_auth ) ) {
				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'redsys', 'REST error iniciaPeticion 6: ' . $rest_auth->get_error_message() );
				}
				return;
			}

			if ( ! empty( $rest_auth['error'] ) ) {
				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'redsys', 'Respuesta de error REST: ' . $rest_auth['errorCode'] );
				}
				return;
			}

			$ds_emv3ds_json           = $rest_params_1['Ds_EMV3DS'] ?? '';
			$ds_emv3ds                = ! empty( $ds_emv3ds_json ) ? json_decode( $ds_emv3ds_json ) : new stdClass();
			$protocol_version         = isset( $ds_emv3ds->protocolVersion ) ? $ds_emv3ds->protocolVersion : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$three_ds_server_trans_id = isset( $ds_emv3ds->threeDSServerTransID ) ? $ds_emv3ds->threeDSServerTransID : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$three_ds_info            = isset( $ds_emv3ds->threeDSInfo ) ? $ds_emv3ds->threeDSInfo : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '$ds_emv3ds_json: ' . $ds_emv3ds_json );
				WCRed()->log( 'redsys', '$ds_emv3ds: ' . print_r( $ds_emv3ds, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', '$three_ds_server_trans_id: ' . $three_ds_server_trans_id );
				WCRed()->log( 'redsys', '$three_ds_info: ' . $three_ds_info );
			}

			if ( '2.1.0' === $protocol_version || '2.2.0' === $protocol_version ) {

				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', 'threeDSInfo: AuthenticationData' );
					WCRed()->log( 'redsys', 'protocolVersion: ' . $protocol_version );
				}
				$merchant_params_auth = array(
					'DS_MERCHANT_AMOUNT'          => $order_total_sign,
					'DS_MERCHANT_ORDER'           => $orderid2,
					'DS_MERCHANT_MERCHANTCODE'    => $customer,
					'DS_MERCHANT_TERMINAL'        => $terminal,
					'DS_MERCHANT_TRANSACTIONTYPE' => $transaction_type,
					'DS_MERCHANT_CURRENCY'        => $currency,
					'DS_MERCHANT_IDENTIFIER'      => $customer_token,
					'DS_MERCHANT_COF_INI'         => 'N',
					'DS_MERCHANT_COF_TYPE'        => 'R',
					'DS_MERCHANT_COF_TXNID'       => $txnid,
					'DS_MERCHANT_EXCEP_SCA'       => 'MIT',
					'DS_MERCHANT_DIRECTPAYMENT'   => $class_redsys->get_directpayment_value( true ),
				);

				if ( ! empty( $class_redsys->merchantgroup ) ) {
					$merchant_params_auth['DS_MERCHANT_GROUP'] = wp_strip_all_tags( $class_redsys->merchantgroup );
				}

				$rest_auth = $class_redsys->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'trataPeticion REST 14' );

				if ( is_wp_error( $rest_auth ) ) {
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'REST error trataPeticion 14: ' . $rest_auth->get_error_message() );
					}
					return;
				}

				if ( ! empty( $rest_auth['error'] ) ) {
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'Respuesta de error REST: ' . $rest_auth['errorCode'] );
					}
					return;
				}

				$rest_params       = isset( $rest_auth['params'] ) ? $rest_auth['params'] : array();
				$authorisationcode = isset( $rest_params['Ds_AuthorisationCode'] ) ? (string) $rest_params['Ds_AuthorisationCode'] : '';
				$codigo            = isset( $rest_params['Ds_Response'] ) ? (string) $rest_params['Ds_Response'] : '';
				$redsys_order      = isset( $rest_params['Ds_Order'] ) ? (string) $rest_params['Ds_Order'] : '';
				$terminal          = isset( $rest_params['Ds_Terminal'] ) ? (string) $rest_params['Ds_Terminal'] : $terminal;
				$currency_code     = isset( $rest_params['Ds_Currency'] ) ? (string) $rest_params['Ds_Currency'] : '';

				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '$rest_params trataPeticion 14 REST: ' . print_r( $rest_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
					WCRed()->log( 'redsys', 'Ds_AuthorisationCode: ' . $authorisationcode );
				}
				if ( $authorisationcode ) {
					WCRed()->update_order_meta( $order->get_id(), '_redsys_done', 'yes' );
					$order->payment_complete();
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'payment_complete 20' );
					}
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '      Saving Order Meta       ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}

					if ( ! empty( $redsys_order ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_payment_order_number_redsys', $redsys_order );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_payment_order_number_redsys saved: ' . $redsys_order );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_payment_order_number_redsys NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $terminal ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_payment_terminal_redsys', $terminal );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_payment_terminal_redsys saved: ' . $terminal );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_payment_terminal_redsys NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $authorisationcode ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_redsys', $authorisationcode );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_authorisation_code_redsys saved: ' . $authorisationcode );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_authorisation_code_redsys NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $currency_code ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_corruncy_code_redsys', $currency_code );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_corruncy_code_redsys saved: ' . $currency_code );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_corruncy_code_redsys NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $secretsha256 ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_redsys_secretsha256', $secretsha256 );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_redsys_secretsha256 NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
						WCRed()->log( 'redsys', '/******************************************/' );
					}
					do_action( 'redsys_post_payment_complete', $order->get_id() );
					return true;
				} else {
					// TO-DO: Enviar un correo con el problema al administrador.
					$order->add_order_note( __( 'There wasn\'t respond from Redsys', 'woocommerce-redsys' ) );
					$error = __( 'There wasn\'t respond from Redsys', 'woocommerce-redsys' );
					do_action( 'redsys_post_payment_error', $order->get_id(), $error );
					return false;
				}
			} else {
				$protocol_version     = '1.0.2';
				$data                 = array(
					'threeDSInfo'     => 'AuthenticationData',
					'protocolVersion' => '1.0.2',
				);
				$need                 = wp_json_encode( $data );
				$merchant_params_auth = array(
					'DS_MERCHANT_AMOUNT'          => $order_total_sign,
					'DS_MERCHANT_ORDER'           => $orderid2,
					'DS_MERCHANT_MERCHANTCODE'    => $customer,
					'DS_MERCHANT_TERMINAL'        => $terminal,
					'DS_MERCHANT_TRANSACTIONTYPE' => '0',
					'DS_MERCHANT_CURRENCY'        => $currency,
					'DS_MERCHANT_COF_INI'         => 'N',
					'DS_MERCHANT_COF_TYPE'        => 'R',
					'DS_MERCHANT_IDENTIFIER'      => $customer_token,
					'DS_MERCHANT_COF_TXNID'       => $txnid,
					'DS_MERCHANT_EXCEP_SCA'       => 'MIT',
					'DS_MERCHANT_DIRECTPAYMENT'   => $class_redsys->get_directpayment_value( true ),
				);

				if ( ! empty( $class_redsys->merchantgroup ) ) {
					$merchant_params_auth['DS_MERCHANT_GROUP'] = wp_strip_all_tags( $class_redsys->merchantgroup );
				}

				$rest_auth = $class_redsys->send_rest_authorization( $merchant_params_auth, $secretsha256, $test_mode, '', 'trataPeticion REST 15' );

				if ( is_wp_error( $rest_auth ) ) {
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'REST error trataPeticion 15: ' . $rest_auth->get_error_message() );
					}
					return;
				}

				if ( ! empty( $rest_auth['error'] ) ) {
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'Respuesta de error REST: ' . $rest_auth['errorCode'] );
					}
					return;
				}

				$rest_params       = isset( $rest_auth['params'] ) ? $rest_auth['params'] : array();
				$authorisationcode = isset( $rest_params['Ds_AuthorisationCode'] ) ? (string) $rest_params['Ds_AuthorisationCode'] : '';
				$codigo            = isset( $rest_params['Ds_Response'] ) ? (string) $rest_params['Ds_Response'] : '';
				$redsys_order      = isset( $rest_params['Ds_Order'] ) ? (string) $rest_params['Ds_Order'] : '';
				$terminal          = isset( $rest_params['Ds_Terminal'] ) ? (string) $rest_params['Ds_Terminal'] : $terminal;
				$currency_code     = isset( $rest_params['Ds_Currency'] ) ? (string) $rest_params['Ds_Currency'] : '';

				if ( $authorisationcode ) {
					WCRed()->update_order_meta( $order_id, '_redsys_done', 'yes' );
					$order->payment_complete();
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'payment_complete 21' );
					}
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', '      Saving Order Meta       ' );
						WCRed()->log( 'redsys', '/****************************/' );
						WCRed()->log( 'redsys', ' ' );
					}

					if ( ! empty( $redsys_order ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_payment_order_number_redsys', $redsys_order );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_payment_order_number_redsys saved: ' . $redsys_order );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_payment_order_number_redsys NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $terminal ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_payment_terminal_redsys', $terminal );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_payment_terminal_redsys saved: ' . $terminal );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_payment_terminal_redsys NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $authorisationcode ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_redsys', $authorisationcode );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_authorisation_code_redsys saved: ' . $authorisationcode );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_authorisation_code_redsys NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $currency_code ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_corruncy_code_redsys', $currency_code );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_corruncy_code_redsys saved: ' . $currency_code );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_corruncy_code_redsys NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( ! empty( $secretsha256 ) ) {
						WCRed()->update_order_meta( $order->get_id(), '_redsys_secretsha256', $secretsha256 );
						if ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
						}
					} elseif ( 'yes' === $class_redsys->debug ) {
							WCRed()->log( 'redsys', ' ' );
							WCRed()->log( 'redsys', '_redsys_secretsha256 NOT SAVED!!!' );
							WCRed()->log( 'redsys', ' ' );
					}
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
						WCRed()->log( 'redsys', '/******************************************/' );
					}
					do_action( 'redsys_post_payment_complete', $order->get_id() );
					return true;
				} else {
					// TO-DO: Enviar un correo con el problema al administrador.
					$order->add_order_note( __( 'There wasn\'t respond from Redsys', 'woocommerce-redsys' ) );
					$error = __( 'There wasn\'t respond from Redsys', 'woocommerce-redsys' );
					do_action( 'redsys_post_payment_error', $order->get_id(), $error );
					return false;
				}
			}
		} else {
			return false;
		}
	}
	/**
	 * Bulk Actions Handler
	 *
	 * @param  string $redirect_to Where redirect to.
	 * @param  string $doaction    Action.
	 * @param  array  $post_ids    Post ids.
	 *
	 * @throws Exception Exception.
	 */
	public static function redsys_bulk_actions_handler( $redirect_to, $doaction, $post_ids ) {

		if ( 'redsys_charge_invoice_token' !== $doaction && 'redsys_bulk_refund' !== $doaction && 'redsys_aprobe_preauthorizations' !== $doaction ) {
			return $redirect_to;
		}

		$class_redsys = new WC_Gateway_Redsys();

		if ( 'yes' === $class_redsys->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
			WCRed()->log( 'redsys', '     redsys_bulk_actions_handler   ' );
			WCRed()->log( 'redsys', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
			WCRed()->log( 'redsys', '$redirect_to = ' . $redirect_to );
			WCRed()->log( 'redsys', '$doaction = ' . $doaction );
			WCRed()->log( 'redsys', '$post_ids = ' . print_r( $post_ids, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsys', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
		}

		// Si es la acción primera, realizará estas accion.
		if ( 'redsys_charge_invoice_token' === $doaction ) {
			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', __( 'Doing Bulk Actions', 'woocommerce-redsys' ) );
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/*********************************/' );
				WCRed()->log( 'redsys', '     Before foreach $post_ids      ' );
				WCRed()->log( 'redsys', '/*********************************/' );
			}

			foreach ( $post_ids as $post_id ) {
				$order = wc_get_order( $post_id );

				if ( ! $order ) {
					continue;
				}

				// Solo procesamos pedidos pendientes.
				if ( 'pending' !== $order->get_status() ) {
					continue;
				}

				$user_id = $order->get_customer_id();

				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/**********************************************/' );
					WCRed()->log( 'redsys', '  Function redsys_bulk_actions_handler' );
					WCRed()->log( 'redsys', '/**********************************************/' );
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '$order_id: ' . $post_id );
					WCRed()->log( 'redsys', '$user_id: ' . $user_id );
					WCRed()->log( 'redsys', ' ' );
				}

				// Obtenemos el token R del usuario para este pedido (id del token).
				$customer_token_id = WCRed()->get_users_token_bulk( $user_id, 'R', 'id' );

				if ( empty( $customer_token_id ) ) {
					$order->add_order_note(
						__( 'Redsys bulk charge: no token found for this customer.', 'woocommerce-redsys' )
					);
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'No token R found for user_id: ' . $user_id );
					}
					continue;
				}

				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'redsys', 'Using token_id (R): ' . $customer_token_id );
				}

				// Reutilizamos el flujo que ya funciona.
				$result = $class_redsys->pay_with_token_r( $order->get_id(), $customer_token_id );

				if ( is_wp_error( $result ) ) {
					$error_message = $result->get_error_message();
					$order->add_order_note(
						sprintf(
						/* translators: %s: error message */
							__( 'Redsys bulk token charge failed: %s', 'woocommerce-redsys' ),
							$error_message
						)
					);
					do_action( 'redsys_post_payment_error', $order->get_id(), $error_message );

					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'Bulk token payment WP_Error: ' . $error_message );
					}
					continue;
				}

				if ( true === $result ) {
					// pay_with_token_r() ya llama payment_complete(),
					// guarda la meta y lanza el hook redsys_post_payment_complete.
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', 'Bulk token payment OK for order: ' . $order->get_id() );
					}
					continue;
				}

				// Si devuelve false, pay_with_token_r() ya habrá añadido nota con el error.
				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'redsys', 'Bulk token payment returned false for order: ' . $order->get_id() );
				}
			}

			$redirect_to = add_query_arg( 'redsys_charge_invoice_token', count( $post_ids ), $redirect_to );
			return $redirect_to;
		}

		if ( 'redsys_bulk_refund' === $doaction ) {
			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', __( 'Doing Bulk Actions', 'woocommerce-redsys' ) );
			}
			foreach ( $post_ids as $post_id ) {
				$order                  = wc_get_order( $post_id );
				$status                 = $order->get_status();
				$transaction_id         = WCRed()->get_redsys_order_number( $post_id );
				$refund_amount          = $order->get_total();
				$refund_amount_format   = wc_format_decimal( $order->get_total() );
				$refunded_amount        = 0;
				$refund_reason          = __( 'Bulk refund', 'woocommerce-redsys' );
				$line_item_qtys         = array();
				$line_item_totals       = array();
				$line_item_tax_totals   = array();
				$api_refund             = 'true';
				$restock_refunded_items = 'true';
				$refund                 = false;
				$response               = array();
				$order_id               = $post_id;

				if ( 'pending' !== $status && 'refunded' !== $status ) {
					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', '  Refund order ID:   ' . $post_id );
						WCRed()->log( 'redsys', '  $status:   ' . $status );
						WCRed()->log( 'redsys', '  $transaction_id:   ' . $transaction_id );
						WCRed()->log( 'redsys', '  $refund_amount:   ' . $refund_amount );
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', ' ' );
					}

					$get_total_refunded = $order->get_total_refunded();
					$max_refund         = wc_format_decimal( $order->get_total() - $order->get_total_refunded(), wc_get_price_decimals() );

					if ( 'yes' === $class_redsys->debug ) {
						WCRed()->log( 'redsys', ' ' );
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', '  $refund_amount:   ' . $refund_amount );
						WCRed()->log( 'redsys', '  $refund_amount_format:   ' . $refund_amount_format );
						WCRed()->log( 'redsys', '  $get_total_refunded:   ' . $get_total_refunded );
						WCRed()->log( 'redsys', '  $max_refund:   ' . $max_refund );
						WCRed()->log( 'redsys', '/******************************************/' );
						WCRed()->log( 'redsys', ' ' );
					}

					try {
						$max_refund = wc_format_decimal( $order->get_total() - $order->get_total_refunded(), wc_get_price_decimals() );

						if ( ! $max_refund || 0 > $refund_amount ) {
							if ( 'yes' === $class_redsys->debug && $response ) {
								WCRed()->log( 'redsys', __( 'Invalid refund amount', 'woocommerce-redsys' ) );
							}
								throw new Exception( __( 'Invalid refund amount', 'woocommerce-redsys' ) );
						}

						// Prepare line items which we are refunding.
						$line_items = array();
						$item_ids   = array_unique( array_merge( array_keys( $line_item_qtys ), array_keys( $line_item_totals ) ) );

						foreach ( $item_ids as $item_id ) {
							$line_items[ $item_id ] = array(
								'qty'          => 0,
								'refund_total' => 0,
								'refund_tax'   => array(),
							);
						}
						foreach ( $line_item_qtys as $item_id => $qty ) {
							$line_items[ $item_id ]['qty'] = max( $qty, 0 );
						}
						foreach ( $line_item_totals as $item_id => $total ) {
							$line_items[ $item_id ]['refund_total'] = wc_format_decimal( $total );
						}
						foreach ( $line_item_tax_totals as $item_id => $tax_totals ) {
							$line_items[ $item_id ]['refund_tax'] = array_filter( array_map( 'wc_format_decimal', $tax_totals ) );
						}

						$array = array(
							'amount'         => $max_refund,
							'reason'         => $refund_reason,
							'order_id'       => $order_id,
							'line_items'     => $line_items,
							'refund_payment' => $api_refund,
							'restock_items'  => $restock_refunded_items,
						);

						$array_filter = apply_filters( 'redsys_refund_filter', $array );

						// Create the refund object.
						$refund = wc_create_refund( $array_filter );

						if ( is_wp_error( $refund ) ) {
							throw new Exception( $refund->get_error_message() );
						}

						if ( did_action( 'woocommerce_order_fully_refunded' ) ) {
							$response = 'fully_refunded';
						}
						if ( did_action( 'woocommerce_order_partially_refunded' ) ) {
							$response = 'partially_refunded';
						}
					} catch ( Exception $e ) {
						$response = 'error ' . $e->getMessage();
					}

					if ( 'fully_refunded' === $response ) {
						continue;
					} elseif ( 'partially_refunded' === $response ) {
						continue;
					} else {
						if ( 'yes' === $class_redsys->debug && $response ) {
							WCRed()->log( 'redsys', __( 'Failed refund order : ', 'woocommerce-redsys' ) . $response );
						}
						continue;
					}
				} else {
					if ( 'yes' === $class_redsys->debug && $response ) {
						WCRed()->log( 'redsys', __( 'The order is pending payment, or has already been refunded.', 'woocommerce-redsys' ) );
					}
					continue;
				}
			}
			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
				WCRed()->log( 'redsys', '/******************************************/' );
				WCRed()->log( 'redsys', ' ' );
			}
			$redirect_to = add_query_arg( 'redsys_bulk_refund', count( $post_ids ), $redirect_to );
			return $redirect_to;
		}
		if ( 'redsys_aprobe_preauthorizations' === $doaction ) {
			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', ' ' );
				WCRed()->log( 'redsys', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
				WCRed()->log( 'redsys', '     redsys_bulk_actions_handler   ' );
				WCRed()->log( 'redsys', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
				WCRed()->log( 'redsys', '$doaction = ' . $doaction );
				WCRed()->log( 'redsys', '$post_ids = ' . print_r( $post_ids, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				WCRed()->log( 'redsys', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
			}
			// Solo continúa si son las acciones que hemos creado nosotros.

			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'redsys', __( 'Doing Bulk Actions', 'woocommerce-redsys' ) );
			}
			// Si es la acción primera, realizará estas accion.

			if ( 'redsys_aprobe_preauthorizations' === $doaction ) {

				foreach ( $post_ids as $id ) {

					$order            = wc_get_order( $id );
					$status           = $order->get_status();
					$transaction_id   = WCRed()->get_redsys_order_number( $id );
					$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
					if ( 'redsys-pre' === $status ) {
						$confirm_preauthorization = $class_redsys->ask_for_confirm_preauthorization( $id, $transaction_id, $order_total_sign );
						if ( true !== $confirm_preauthorization ) {
							if ( 'yes' === $class_redsys->debug ) {
								WCRed()->log( 'redsys', __( 'Error confirming Preauthorization', 'woocommerce-redsys' ) );
							}
							continue;
						} else {
							$x = 0;
							do {
								sleep( 5 );
								$result = $class_redsys->check_confirm_preauth( $id );
								++$x;
							} while ( $x <= 20 && false === $result );

						// Forzar recarga del pedido desde la BD para evitar doble notificación
						// si algún hook cargó el pedido antes del sleep y quedó cacheado.
						// Compatibilidad con CPT (wp_posts) y HPOS (custom tables).
						clean_post_cache( $id );
						wp_cache_delete( $id, 'posts' );
						wp_cache_delete( $id, 'post_meta' );
						wp_cache_delete( $id, 'orders' );
						wp_cache_delete( $id, 'order_meta' );
						if ( class_exists( 'Automattic\WooCommerce\Caches\OrderCache' ) ) {
							$order_cache = wc_get_container()->get( \Automattic\WooCommerce\Caches\OrderCache::class );
							$order_cache->remove( $id );
						}
							@ob_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
							if ( 'yes' === $class_redsys->debug && $result ) {
								WCRed()->log( 'redsys', __( 'Confirming Preauthorization = true ', 'woocommerce-redsys' ) );
							}
							if ( 'yes' === $class_redsys->debug && ! $result ) {
								WCRed()->log( 'redsys', __( 'Confirming Preauthorization = false ', 'woocommerce-redsys' ) );
							}
							if ( $result ) {
								WCRed()->delete_redsys_transient( $id . '_redsys_preauth' );
								if ( 'yes' === $class_redsys->debug ) {
									WCRed()->log( 'redsys', __( 'Deleted transcient _redsys_preauth', 'woocommerce-redsys' ) );
								}
								continue;
							} else {
								if ( 'yes' === $class_redsys->debug && $result ) {
									WCRed()->log( 'redsys', __( 'Failed Confirming Preauthorization, please try again', 'woocommerce-redsys' ) );
								}
								continue;
							}
						}
					} else {
						continue;
					}
				}
				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'redsys', ' ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', '  The final has come, this story has ended  ' );
					WCRed()->log( 'redsys', '/******************************************/' );
					WCRed()->log( 'redsys', ' ' );
				}
				$redirect_to = add_query_arg( 'redsys_aprobe_preauthorizations', count( $post_ids ), $redirect_to );
				return $redirect_to;
			}
		}
	}
	/**
	 * Hide payment method Add Method
	 *
	 * @param array $available_gateways All available gateways.
	 */
	public function hide_payment_method_add_method( $available_gateways ) {
		if ( ! is_admin() && is_checkout() && 'yes' === $this->hidegatewaychckout ) {
			if ( WCRed()->checkout_use_block() ) {
				add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_hide_redsys_js' ) );
			} else {
				unset( $available_gateways[ $this->id ] );
			}
		}
		return $available_gateways;
	}
	/**
	 * Enqueue JavaScript to hide Redsys redirection in checkout block.
	 */
	public function enqueue_hide_redsys_js() {
		wp_enqueue_script(
			'hide-redsys-redirection',
			REDSYS_PLUGIN_URL_P . 'assets/js/hide-redsys-redirection.min.js',
			array(),
			'1.0',
			true
		);
	}
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public function warning_checkout_test_mode() {
		if ( 'yes' === $this->testmode && WCRed()->is_gateway_enabled( $this->id ) ) {
			echo '<div class="checkout-message" style="
			background-color: #f39c12;
			padding: 1em 1.618em;
			margin-bottom: 2.617924em;
			margin-left: 0;
			border-radius: 2px;
			color: #fff;
			clear: both;
			border-left: 0.6180469716em solid rgb(228, 120, 51);
			">';
			echo esc_html__( 'Warning: WooCommerce Redsys Gateway is in test mode. Remember to uncheck it when you go live', 'woocommerce-redsys' );
			echo '</div>';
		}
		echo '<noscript>' . esc_html__( 'Due to the European PSD2 regulation, we need to capture some screen configuration data that can only be done using JavaScript. You have JS disabled, and this increases the chances that the gateway reject your payment.', 'woocommerce-redsys' ) . '</noscript>';
	}
	/**
	 * Add JS to footer filling the fields for PSD2.
	 */
	public function add_js_footer_checkout() {
		/**
		 * Package: WooCommerce Redsys Gateway
		 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
		 * Copyright: (C) 2013 - 2025 José Conti
		 */

		if ( is_checkout() && ! is_wc_endpoint_url( 'order-pay' ) ) {
			?>
			<script type="text/javascript">
			// Script necesario para capturar los datos a enviar a Redsys por la PSD2
			var RedsysDate = new Date();
			if (document.getElementById('billing_agente_navegador')) {
				document.getElementById('billing_agente_navegador').value = btoa(navigator.userAgent);
			}
			if (document.getElementById('billing_idioma_navegador')) {
				document.getElementById('billing_idioma_navegador').value = navigator.language;
			}
			if (document.getElementById('billing_js_enabled_navegador')) {
				document.getElementById('billing_js_enabled_navegador').value = navigator.javaEnabled();
			}
			if (document.getElementById('billing_altura_pantalla')) {
				document.getElementById('billing_altura_pantalla').value = screen.height;
			}
			if (document.getElementById('billing_anchura_pantalla')) {
				document.getElementById('billing_anchura_pantalla').value = screen.width;
			}
			if (document.getElementById('billing_profundidad_color')) {
				document.getElementById('billing_profundidad_color').value = screen.colorDepth;
			}
			if (document.getElementById('billing_diferencia_horaria')) {
				document.getElementById('billing_diferencia_horaria').value = RedsysDate.getTimezoneOffset();
			}
			if (document.getElementById('billing_tz_horaria')) {
				document.getElementById('billing_tz_horaria').value = RedsysDate.getTimezoneOffset();
			}
			<?php
			if ( isset( $_SERVER['HTTP_ACCEPT'] ) ) {
				?>
				if ( document.getElementById( 'billing_http_accept_headers') ) {
					document.getElementById( 'billing_http_accept_headers').value = btoa( <?php echo '"' . esc_html( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) . '"'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized ?> );
				}
				<?php
			} else {
				?>
				if ( document.getElementById( 'billing_http_accept_headers') ) {
					document.getElementById( 'billing_http_accept_headers').value = btoa( "text\/html,application\/xhtml+xml,application\/xml;q=0.9,*\/*;q=0.8" );
				}
				<?php
			}
			?>

			</script>
			<style>
			/* CSS necesario para esconder de forma correcta los campos de captura de datos para Redsys por la PSD2 */
			.hidden.form-row-wide.redsys {
				display: none;
				visibility:hidden;
			}
			</style>
			<?php
		}
	}
	/**
	 * Add fields to checkout (Redsys needed fields).
	 *
	 * @param array $show_fields Fields to Add.
	 */
	public function override_checkout_fields( $show_fields ) {
		/**
		 * Package: WooCommerce Redsys Gateway
		 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
		 * Copyright: (C) 2013 - 2025 José Conti
		 */
		$show_fields['billing']['billing_agente_navegador']     = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		$show_fields['billing']['billing_idioma_navegador']     = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		$show_fields['billing']['billing_altura_pantalla']      = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		$show_fields['billing']['billing_anchura_pantalla']     = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		$show_fields['billing']['billing_profundidad_color']    = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		$show_fields['billing']['billing_diferencia_horaria']   = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		$show_fields['billing']['billing_http_accept_headers']  = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		$show_fields['billing']['billing_tz_horaria']           = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		$show_fields['billing']['billing_js_enabled_navegador'] = array(
			'label'       => '',
			'placeholder' => '',
			'required'    => false,
			'clear'       => false,
			'type'        => 'hidden',
			'class'       => array( 'hidden form-row-wide redsys' ),
		);
		return $show_fields;
	}
	/**
	 * Priority fields to checkout (Redsys needed fields).
	 *
	 * @param array $fields Fields to Add.
	 */
	public function checkout_priority_fields( $fields ) {
		/**
		 * Package: WooCommerce Redsys Gateway
		 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
		 * Copyright: (C) 2013 - 2025 José Conti
		 */
		$fields['billing']['billing_agente_navegador']['priority']     = 120;
		$fields['billing']['billing_idioma_navegador']['priority']     = 120;
		$fields['billing']['billing_altura_pantalla']['priority']      = 120;
		$fields['billing']['billing_anchura_pantalla']['priority']     = 120;
		$fields['billing']['billing_profundidad_color']['priority']    = 120;
		$fields['billing']['billing_diferencia_horaria']['priority']   = 120;
		$fields['billing']['billing_http_accept_headers']['priority']  = 120;
		$fields['billing']['billing_tz_horaria']['priority']           = 120;
		$fields['billing']['billing_js_enabled_navegador']['priority'] = 120;
		return $fields;
	}
	/**
	 * Save fields to checkout (Redsys needed fields).
	 *
	 * @param string $order_data_json Order Data JSON.
	 */
	public function save_field_update_order_meta_block( $order_data_json ) {

		// Convertir JSON a array PHP.
		$order_data = json_decode( $order_data_json, true );

		// Obtener el ID del pedido.
		$order_id = isset( $order_data['id'] ) ? $order_data['id'] : null;
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'save_field_update_order_meta_block $order_id: ' . $order_id );
		}
		if ( ! $order_id ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'ID del pedido no encontrado en los datos del pedido.' );
			}
			return;
		}

		$data = array();

		if ( ! empty( $order_data['meta_data'] ) ) {

			foreach ( $order_data['meta_data'] as $meta ) {

				if ( isset( $meta['key'] ) && isset( $meta['value'] ) ) {
					$key   = $meta['key'];
					$value = $meta['value'];

					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', '$key: ' . $key );
						WCRed()->log( 'redsys', '$value: ' . $value );
					}

					switch ( $key ) {
						case '_billing_agente_navegador_field':
							$data[ $key ] = sanitize_text_field( wp_unslash( $value ) );
							break;
						case 'billing_http_accept_headers':
							$data[ $key ] = base64_decode( sanitize_text_field( wp_unslash( $value ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
							break;
						case '_billing_idioma_navegador_field':
						case '_billing_altura_pantalla_field':
						case '_billing_anchura_pantalla_field':
						case '_billing_profundidad_color_field':
						case '_billing_diferencia_horaria_field':
						case '_billing_tz_horaria_field':
						case '_billing_js_enabled_navegador_field':
							$data[ $key ] = sanitize_text_field( wp_unslash( $value ) );
							break;
					}
				} elseif ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'Either key or value is not set for some metadata.' );
				}
			}
		} else {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'No metadata found in order_data.' );
			}
			return;
		}

		// Guardar los datos en los metadatos del pedido usando tu método personalizado.
		if ( empty( $data ) ) {
			return;
		}
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', '$order_id: ' . $order_id );
			WCRed()->log( 'redsys', '$data: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}
		WCRed()->update_order_meta( $order_id, $data );
		do_action( 'save_field_update_order_meta', $data );

		// Log para propósitos de depuración.
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', 'Datos del pedido actualizados: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( ! empty( $_POST['token'] ) && 'add' !== $_POST['token'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			WCRed()->set_redsys_transient( $order_id . '_redsys_use_token', sanitize_text_field( wp_unslash( $_POST['token'] ) ), 36000 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} else {
			WCRed()->set_redsys_transient( $order_id . '_redsys_use_token', 'no', 36000 );
		}
		if ( ! empty( $_POST['_redsys_token_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			WCRed()->set_redsys_transient( $order_id . '_redsys_token_type', sanitize_text_field( wp_unslash( $_POST['_redsys_token_type'] ) ), 36000 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} else {
			WCRed()->set_redsys_transient( $order_id . '_redsys_token_type', 'no', 36000 );
		}
		if ( ! empty( $_POST['_redsys_save_token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsys', 'Saving YES in WCRed()->set_redsys_transient( $order_id . "_redsys_save_token": ' );
			}
			WCRed()->set_redsys_transient( $order_id . '_redsys_save_token', sanitize_text_field( wp_unslash( $_POST['_redsys_save_token'] ) ), 36000 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} else {
			WCRed()->set_redsys_transient( $order_id . '_redsys_save_token', 'no', 36000 );
		}
		do_action( 'save_field_update_order_meta', $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
	/**
	 * Save fields to checkout (Redsys needed fields).
	 *
	 * @param int $order_id Order ID.
	 */
	public function save_field_update_order_meta( $order_id ) {

		if ( ! WCRed()->checkout_use_block() ) {

			if ( isset( $_POST['payment_method'] ) && 'redsys' === sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Missing
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsys', 'HTTP $_POST checkout received: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
				}

				if ( ! empty( $_POST['billing_http_accept_headers'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$headers                 = base64_decode( sanitize_text_field( wp_unslash( $_POST['billing_http_accept_headers'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
					$data['_accept_headers'] = sanitize_text_field( $headers );
				}
				if ( ! empty( $_POST['billing_agente_navegador'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$agente                                  = base64_decode( sanitize_text_field( wp_unslash( $_POST['billing_agente_navegador'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
					$data['_billing_agente_navegador_field'] = sanitize_text_field( $agente );
				}
				if ( ! empty( $_POST['billing_idioma_navegador'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$data['_billing_idioma_navegador_field'] = sanitize_text_field( wp_unslash( $_POST['billing_idioma_navegador'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				}
				if ( ! empty( $_POST['billing_altura_pantalla'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$data['_billing_altura_pantalla_field'] = sanitize_text_field( wp_unslash( $_POST['billing_altura_pantalla'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				}
				if ( ! empty( $_POST['billing_anchura_pantalla'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$data['_billing_anchura_pantalla_field'] = sanitize_text_field( wp_unslash( $_POST['billing_anchura_pantalla'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				}
				if ( ! empty( $_POST['billing_profundidad_color'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$data['_billing_profundidad_color_field'] = sanitize_text_field( wp_unslash( $_POST['billing_profundidad_color'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				}
				if ( isset( $_POST['billing_diferencia_horaria'] ) && '' !== $_POST['billing_diferencia_horaria'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$data['_billing_diferencia_horaria_field'] = sanitize_text_field( wp_unslash( $_POST['billing_diferencia_horaria'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				}
				if ( isset( $_POST['billing_tz_horaria'] ) && '' !== $_POST['billing_tz_horaria'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$data['_billing_tz_horaria_field'] = sanitize_text_field( wp_unslash( $_POST['billing_tz_horaria'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				}
				if ( ! empty( $_POST['billing_js_enabled_navegador'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$data['_billing_js_enabled_navegador_field'] = sanitize_text_field( wp_unslash( $_POST['billing_js_enabled_navegador'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				}
				if ( ! empty( $_POST['token'] ) && 'add' !== $_POST['token'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					WCRed()->set_redsys_transient( $order_id . '_redsys_use_token', sanitize_text_field( wp_unslash( $_POST['token'] ) ), 36000 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				} else {
					WCRed()->set_redsys_transient( $order_id . '_redsys_use_token', 'no', 36000 );
				}
				if ( ! empty( $_POST['_redsys_token_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					WCRed()->set_redsys_transient( $order_id . '_redsys_token_type', sanitize_text_field( wp_unslash( $_POST['_redsys_token_type'] ) ), 36000 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				} else {
					WCRed()->set_redsys_transient( $order_id . '_redsys_token_type', 'no', 36000 );
				}
				if ( ! empty( $_POST['_redsys_save_token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'redsys', 'Saving YES in WCRed()->set_redsys_transient( $order_id . "_redsys_save_token": ' );
					}
					WCRed()->set_redsys_transient( $order_id . '_redsys_save_token', sanitize_text_field( wp_unslash( $_POST['_redsys_save_token'] ) ), 36000 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				} else {
					WCRed()->set_redsys_transient( $order_id . '_redsys_save_token', 'no', 36000 );
				}
				WCRed()->update_order_meta( $order_id, $data );
				do_action( 'save_field_update_order_meta', $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}
		}
	}

		/**
		 * Ensure Redsys is supported by Subscriptions for WooCommerce.
		 *
		 * @param array  $supported_payment_method Supported payment methods.
		 * @param string $payment_method Payment method slug.
		 *
		 * @return array
		 */
	public function wps_sfw_supported_payment_gateway( $supported_payment_method, $payment_method ) {

		if ( $this->id === $payment_method && ! in_array( $payment_method, $supported_payment_method, true ) ) {
			$supported_payment_method[] = $payment_method;
		}

		return $supported_payment_method;
	}
	/**
	 * Handle Subscriptions for WooCommerce renewal orders.
	 *
	 * @param WC_Order $renewal_order   Renewal order.
	 * @param int      $subscription_id Subscription ID.
	 * @param string   $payment_method  Payment method slug.
	 */
	public function wps_sfw_process_subscription_payment( $renewal_order, $subscription_id, $payment_method ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed

		if ( ! $renewal_order instanceof WC_Order ) {
			return;
		}

		if ( $this->id !== $payment_method ) {
			return;
		}

		$order_id       = $renewal_order->get_id();
		$is_wps_renewal = false;

		if ( function_exists( 'wps_sfw_get_meta_data' ) ) {
			$is_wps_renewal = 'yes' === wps_sfw_get_meta_data( $order_id, 'wps_sfw_renewal_order', true );
		}

		if ( ! $is_wps_renewal ) {
			$order_meta     = $renewal_order->get_meta( 'wps_sfw_renewal_order' );
			$is_wps_renewal = 'yes' === $order_meta;
		}

		if ( ! $is_wps_renewal ) {
			$post_meta      = get_post_meta( $order_id, 'wps_sfw_renewal_order', true );
			$is_wps_renewal = 'yes' === $post_meta;
		}

		if ( ! $is_wps_renewal ) {
			return;
		}

		$this->doing_scheduled_subscription_payment( $renewal_order->get_total(), $renewal_order );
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
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/***********************************************/' );
			WCRed()->log( 'redsys', '  WPSubscription: Copying Redsys meta            ' );
			WCRed()->log( 'redsys', '  From order #' . $old_order->get_id() . ' to renewal #' . $new_order->get_id() );
			WCRed()->log( 'redsys', '/***********************************************/' );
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
				WCRed()->log( 'redsys', 'WPSubscription: Renewal #' . $order_id . ' already paid (_redsys_done), skipping.' );
			}
			return;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsys', ' ' );
			WCRed()->log( 'redsys', '/***********************************************/' );
			WCRed()->log( 'redsys', '  WPSubscription: Processing renewal payment     ' );
			WCRed()->log( 'redsys', '/***********************************************/' );
			WCRed()->log( 'redsys', 'Renewal Order #' . $order_id );
			WCRed()->log( 'redsys', 'Subscription #' . $subscription_id );
			WCRed()->log( 'redsys', 'Amount: ' . $new_order->get_total() );
		}

		$this->doing_scheduled_subscription_payment( $new_order->get_total(), $new_order );
	}
	/**
	 * Check if user can see payment method.
	 *
	 * @param int|false $userid User ID.
	 * @return bool
	 */
	public function check_user_show_payment_method( $userid = false ) {

		$test_mode  = $this->testmode;
		$selections = (array) WCRed()->get_redsys_option( 'testshowgateway', 'redsys' );

		if ( 'yes' !== $test_mode ) {
				return true;
		}
		if ( '' !== $selections[0] || empty( $selections ) ) {
			if ( ! $userid ) {
				return false;
			}
			foreach ( $selections as $user_id ) {
				if ( (int) $user_id === (int) $userid ) {
						return true;
				}
				continue;
			}
				return false;
		} else {
			return true;
		}
	}

		/**
		 * Check if user can see payment method
		 *
		 * @param  array $available_gateways Available gateways.
		 * @return array
		 */
	public function show_payment_method( $available_gateways ) {

		if ( ! is_admin() ) {
			if ( is_user_logged_in() ) {
				$user_id = get_current_user_id();
				$show    = $this->check_user_show_payment_method( $user_id );
				if ( ! $show ) {
						unset( $available_gateways[ $this->id ] );
				}
			} else {
				$show = $this->check_user_show_payment_method();
				if ( ! $show ) {
								unset( $available_gateways[ $this->id ] );
				}
			}
		}
		return $available_gateways;
	}

	/**
	 * Check if user can see payment method.
	 */
	public function custom_jquery_checkout() {

		if ( ! is_checkout() ) {
			return;
		}

		if ( 'yes' === $this->not_use_https ) {
			$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}
		if ( isset( $_GET['order_id'] ) && ! empty( $_GET['order_id'] && 'redsys' === $_GET['method'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_id     = sanitize_text_field( wp_unslash( $_GET['order_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$url          = $final_notify_url;
			$current_page = get_permalink( wc_get_page_id( 'checkout' ) );
			?>
			<style>
				#open-popup {
					display: none;
					position: fixed;
					top: 0;
					bottom: 0;
					left: 0;
					right: 0;
					background-color: rgba(0, 0, 0, 0.5);
					z-index: 9999;
				}
				.popup-content {
					position: absolute;
					top: 50%;
					left: 50%;
					transform: translate(-50%, -50%);
					height: 550px;
					background-color: #fff;
				}
				#redsys-iframe {
					width: 100%;
					height: 100%;
				}
				#close-popup {
					background-color: #2C3E50;
					color: #fff;
				}
				@media only screen and (min-width: 280px) {
					.popup-content {
						width: 270px;
					}
				}
				@media only screen and (min-width: 320px) {
					.popup-content {
						width: 300px;
					}
				}
				@media only screen and (min-width: 400px) {
					.popup-content {
						width: 380px;
					}
				}
				@media only screen and (min-width: 480px) {
					.popup-content {
						width: 470px;
					}
				}
				@media only screen and (min-width: 768px) {
					.popup-content {
						width: 760px;
					}
				}
				@media only screen and (min-width: 992px) {
					.popup-content {
						width: 900px;
					}
				}
				@media only screen and (min-width: 1200px) {
					.popup-content {
						width: 900px;
					}
				}
			</style>
			<div id="open-popup">
				<div class="popup-content">
					<iframe id="redsys-iframe" src="" frameborder="0"></iframe>
					<button id="close-popup"><?php esc_html_e( 'Close', 'woocommerce-redsys' ); ?></button>
				</div>
			</div>
			<script type="text/javascript">
				jQuery(document).ready(function($) {
					$.urlParam = function(name) {
						var results = new RegExp('[\?&]' + name + '=([^&#]*)').exec(window.location.href);
						if (results == null) {
							return null;
						} else {
							console.log('order_id = ' + results[1] || 0 + '');
							return results[1] || 0;
						}
					};
					var order_id = $.urlParam('order_id');
					if (order_id != null) {
						var domain = '<?php echo esc_url( $final_notify_url ); ?>';
						var url = domain + '&redsys-order-id=' + order_id + '&redsys-iframe=yes';
						console.log('order_id = ' + order_id);
						$('#redsys-iframe').attr('src', url);
						$('#open-popup').fadeIn();
					}

					$('body').on('click', '#close-popup', function() {
						var url = '<?php echo esc_url( $current_page ); ?>';
						$('#open-popup').fadeOut();
						window.location.href = url;
					});
				});
			</script>
			<?php
		}
	}
}

/**
 * Check sutomer can pay for SUMO Subscriptions
 *
 * @param bool $bool True or false.
 * @param int  $subscription_id Subscription ID.
 * @param obj  $renewal_order Renewal Order.
 * @return bool
 */
function redsys_can_charge_customer( $bool, $subscription_id, $renewal_order ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.boolFound,Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed,Universal.Files.SeparateFunctionsFromOO.Mixed
	return true;
}
add_filter( 'sumosubscriptions_is_redsys_preapproval_status_valid', 'redsys_can_charge_customer', 10, 3 );
/**
 * Renew SUMO Subscriptions
 *
 * @param bool $bool True or false.
 * @param int  $subscription_id Subscription ID.
 * @param obj  $renewal_order Renewal Order.
 * @param bool $retry True or false.
 */
function redsys_renew_sumo_subscription( $bool, $subscription_id, $renewal_order, $retry = false ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.boolFound
	$redsys = new WC_Gateway_Redsys();
	return $redsys->renew_sumo_subscription( $bool, $subscription_id, $renewal_order, $retry );
}
add_filter( 'sumosubscriptions_is_redsys_preapproved_payment_transaction_success', 'redsys_renew_sumo_subscription', 10, 4 );
