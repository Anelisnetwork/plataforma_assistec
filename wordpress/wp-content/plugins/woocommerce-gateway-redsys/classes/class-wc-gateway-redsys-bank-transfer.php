<?php
/**
 * Redsys Bank Transfer Gateway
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
 * WooCommerce Redsys Bank Transfer Gateway Class
 */
class WC_Gateway_Redsys_Bank_Transfer extends WC_Payment_Gateway {

	/**
	 * Gateway ID.
	 *
	 * @var string $id
	 */
	public $id;

	/**
	 * Gateway icon URL.
	 *
	 * @var string $icon
	 */
	public $icon;

	/**
	 * Whether the gateway has fields.
	 *
	 * @var bool $has_fields
	 */
	public $has_fields;

	/**
	 * Live URL for payment.
	 *
	 * @var string $liveurl
	 */
	public $liveurl;

	/**
	 * Title of the payment method.
	 *
	 * @var string $method_title
	 */
	public $method_title;

	/**
	 * Description of the payment method.
	 *
	 * @var string $method_description
	 */
	public $method_description;

	/**
	 * Whether to use HTTPS.
	 *
	 * @var bool $not_use_https
	 */
	public $not_use_https;

	/**
	 * Notification URL.
	 *
	 * @var string $notify_url
	 */
	public $notify_url;

	/**
	 * Notification URL without HTTPS.
	 *
	 * @var string $notify_url_not_https
	 */
	public $notify_url_not_https;

	/**
	 * Title of the gateway.
	 *
	 * @var string $title
	 */
	public $title;

	/**
	 * Description of the gateway.
	 *
	 * @var string $description
	 */
	public $description;

	/**
	 * Gateway logo.
	 *
	 * @var string $logo
	 */
	public $logo;

	/**
	 * Customer ID.
	 *
	 * @var string $customer
	 */
	public $customer;

	/**
	 * Commerce name.
	 *
	 * @var string $commercename
	 */
	public $commercename;

	/**
	 * Terminal ID.
	 *
	 * @var string $terminal
	 */
	public $terminal;

	/**
	 * Secret key.
	 *
	 * @var string $secret
	 */
	public $secret;

	/**
	 * Secret SHA-256 key.
	 *
	 * @var string $secretsha256
	 */
	public $secretsha256;

	/**
	 * Whether debugging is enabled.
	 *
	 * @var bool $debug
	 */
	public $debug;

	/**
	 * Hash type used for security.
	 *
	 * @var string $hashtype
	 */
	public $hashtype;

	/**
	 * Language for Redsys.
	 *
	 * @var string $redsyslanguage
	 */
	public $redsyslanguage;

	/**
	 * SWIFT/BIC code for international transactions.
	 *
	 * @var string $codigoswift
	 */
	public $codigoswift;

	/**
	 * IBAN number for transactions.
	 *
	 * @var string $iban
	 */
	public $iban;

	/**
	 * Beneficiary of the transaction.
	 *
	 * @var string $beneficiario
	 */
	public $beneficiario;

	/**
	 * Button text at checkout.
	 *
	 * @var string $buttoncheckout
	 */
	public $buttoncheckout;

	/**
	 * Button background color.
	 *
	 * @var string $butonbgcolor
	 */
	public $butonbgcolor;

	/**
	 * Button text color.
	 *
	 * @var string $butontextcolor
	 */
	public $butontextcolor;

	/**
	 * Description for Redsys.
	 *
	 * @var string $descripredsys
	 */
	public $descripredsys;

	/**
	 * User IDs to show gateway in test mode.
	 *
	 * @var array $testshowgateway
	 */
	public $testshowgateway;

	/**
	 * Whether the gateway is in test mode.
	 *
	 * @var bool $testmode
	 */
	public $testmode;

	/**
	 * Logger instance.
	 *
	 * @var WC_Logger $log
	 */
	public $log;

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
	 * Constructor for the gateway.
	 *
	 * @return void
	 */
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public function __construct() {
		global $woocommerce, $checkfor254;
		$this->id = 'redsysbank';
		$logo_url = WCRed()->get_redsys_option( 'logo', 'redsysbank' );
		if ( ! empty( $logo_url ) ) {
			$logo_url   = WCRed()->get_redsys_option( 'logo', 'redsysbank' );
			$this->icon = apply_filters( 'woocommerce_bank_redsys_icon', $logo_url );
		} else {
			$this->icon = apply_filters( 'woocommerce_bank_redsys_icon', REDSYS_PLUGIN_URL_P . 'assets/images/redsys-icon.svg' );
		}
		$this->has_fields           = false;
		$this->liveurl              = 'https://sis.redsys.es/sis/realizarPago';
		$this->liveurlrest          = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->testurlrest          = 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';
		$this->method_title         = __( 'Redsys Direct Bank Transfer Premium (by José Conti)', 'woocommerce-redsys' );
		$this->method_description   = __( 'Redys bank transfer works by showing in Redsys the bank account where to make the transfer. Some banks offer to make it in the moment, so the order is marked as paid in WooCommerce.', 'woocommerce-redsys' );
		$this->not_use_https        = WCRed()->get_redsys_option( 'not_use_https', 'redsysbank' );
		$this->notify_url           = add_query_arg( 'wc-api', 'WC_Gateway_bankredsys', WCRed()->get_notify_home_url() );
		$this->notify_url_not_https = str_replace( 'https:', 'http:', add_query_arg( 'wc-api', 'WC_Gateway_redsysbank', WCRed()->get_notify_home_url() ) );
		// Load the settings.
		$this->init_form_fields();
		$this->init_settings();
		// Define user set variables.
		$this->title           = WCRed()->get_redsys_option( 'title', 'redsysbank' );
		$this->description     = WCRed()->get_redsys_option( 'description', 'redsysbank' );
		$this->logo            = WCRed()->get_redsys_option( 'logo', 'redsysbank' );
		$this->customer        = WCRed()->get_redsys_option( 'customer', 'redsysbank' );
		$this->commercename    = WCRed()->get_redsys_option( 'commercename', 'redsysbank' );
		$this->terminal        = WCRed()->get_redsys_option( 'terminal', 'redsysbank' );
		$this->secret          = WCRed()->get_redsys_option( 'secret', 'redsysbank' );
		$this->secretsha256    = WCRed()->get_redsys_option( 'secretsha256', 'redsysbank' );
		$this->debug           = WCRed()->get_redsys_option( 'debug', 'redsysbank' );
		$this->hashtype        = WCRed()->get_redsys_option( 'hashtype', 'redsysbank' );
		$this->redsyslanguage  = WCRed()->get_redsys_option( 'redsyslanguage', 'redsysbank' );
		$this->codigoswift     = WCRed()->get_redsys_option( 'codigoswift', 'redsysbank' );
		$this->iban            = WCRed()->get_redsys_option( 'iban', 'redsysbank' );
		$this->beneficiario    = WCRed()->get_redsys_option( 'beneficiario', 'redsysbank' );
		$this->buttoncheckout  = WCRed()->get_redsys_option( 'buttoncheckout', 'redsysbank' );
		$this->butonbgcolor    = WCRed()->get_redsys_option( 'butonbgcolor', 'redsysbank' );
		$this->butontextcolor  = WCRed()->get_redsys_option( 'butontextcolor', 'redsysbank' );
		$this->descripredsys   = WCRed()->get_redsys_option( 'descripredsys', 'redsysbank' );
		$this->testshowgateway = WCRed()->get_redsys_option( 'testshowgateway', 'redsysbank' );
		$this->testmode        = 'no';
		// Actions.
		add_action( 'valid_redsysbank_standard_ipn_request', array( $this, 'successful_request' ) );
		add_action( 'woocommerce_receipt_redsysbank', array( $this, 'receipt_page' ) );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'show_payment_method' ) );
		// Payment listener/API hook.
		add_action( 'woocommerce_api_redsysbank', array( $this, 'check_ipn_response' ) );
		if ( ! $this->is_valid_for_use() ) {
			$this->enabled = false;
		}
	}

	/**
	 * Check if this gateway is enabled and available in the user's country
	 */
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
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
			<?php esc_html_e( 'Redsys Bank Transfer (by José Conti)', 'woocommerce-redsys' ); ?>
		</h3>
		<p><?php esc_html_e( 'Redys bank transfer works by showing in Redsys the bank account where to make the transfer. Some banks offer to make it in the moment, so the order is marked as paid in WooCommerce.', 'woocommerce-redsys' ); ?></p>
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
			</p>
	</div>
			<?php
			endif;
	}
	/**
	 * Initialise Gateway Settings Form Fields
	 */
	public function init_form_fields() {

		$this->form_fields = array(
			'enabled'        => array(
				'title'   => __( 'Enable/Disable', 'woocommerce-redsys' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable Redsys Bank Transfer', 'woocommerce-redsys' ),
				'default' => 'no',
			),
			'title'          => array(
				'title'       => __( 'Title', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This controls the title which the user sees during checkout.', 'woocommerce-redsys' ),
				'default'     => __( 'Example: If you use CaixaBank, you can use this Bank Transfer, you will be redirected to Redys and from there you will be able to log in to CaixaBank and make the bank transfer automatically.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'description'    => array(
				'title'       => __( 'Description', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'description' => __( 'This controls the description which the user sees during checkout.', 'woocommerce-redsys' ),
				'default'     => __( 'Pay via RedSys Bank Transfer', 'woocommerce-redsys' ),
			),
			'logo'           => array(
				'title'       => __( 'Logo', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add link to image logo.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'buttoncheckout' => array(
				'title'       => __( 'Button Checkout Text', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add the button text at the checkout.', 'woocommerce-redsys' ),
			),
			'butonbgcolor'   => array(
				'title'       => __( 'Button Color Background', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This if button Color Background Place Order at Checkout', 'woocommerce-redsys' ),
				'class'       => 'colorpick',
			),
			'butontextcolor' => array(
				'title'       => __( 'Color text Button', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This if button text color Place Order at Checkout', 'woocommerce-redsys' ),
				'class'       => 'colorpick',
			),
			'customer'       => array(
				'title'       => __( 'Commerce number (FUC)', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Commerce number (FUC) provided by your bank.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'commercename'   => array(
				'title'       => __( 'Commerce Name', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Commerce Name', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'terminal'       => array(
				'title'       => __( 'Terminal number', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Terminal number provided by your bank.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'descripredsys'  => array(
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
			'not_use_https'  => array(
				'title'       => __( 'HTTPS SNI Compatibility', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Activate SNI Compatibility.', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => sprintf( __( 'If you are using HTTPS and Redsys don\'t support your certificate, example Lets Encrypt, you can deactivate HTTPS notifications. WARNING: If you are forcing redirection to HTTPS with htaccess, you need to add an exception for notification URL', 'woocommerce-redsys' ) ),
			),
			'secretsha256'   => array(
				'title'       => __( 'Encryption secret passphrase SHA-256', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Encryption secret passphrase SHA-256 provided by your bank.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'redsyslanguage' => array(
				'title'       => __( 'Language Gateway', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Choose the language for the Gateway. Not all Banks accept all languages', 'woocommerce-redsys' ),
				'default'     => '001',
				'options'     => array(),
			),
			'codigoswift'    => array(
				'title'       => __( 'SWIFT Code', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add SWIFT Code', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'iban'           => array(
				'title'       => __( 'IBAN', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add IBAN Code', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'beneficiario'   => array(
				'title'       => __( 'Transferee', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Transferee', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'debug'          => array(
				'title'       => __( 'Debug Log', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable logging', 'woocommerce-redsys' ),
				'default'     => 'yes',
				'description' => __( 'Log Servired/RedSys events, such as notifications requests, inside <code>WooCommerce > Status > Logs</code> (search for logs named "redsysbanktransfer").', 'woocommerce-redsys' ),
			),
		);

		$redsyslanguages = WCRed()->get_redsys_languages();

		foreach ( $redsyslanguages as $redsyslanguage => $valor ) {
			$this->form_fields['redsyslanguage']['options'][ $redsyslanguage ] = $valor;
		}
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
	 * Get Redsys Arguments for passing to PP
	 *
	 * @param  WC_Order $order Order object.
	 */
	public function get_redsys_args( $order ) {
		global $woocommerce;
		$order_id       = $order->get_id();
		$currency_codes = WCRed()->get_currencies();
		$order->update_status( 'redsys-pbankt', __( 'Pending Redsys Bank Transfer', 'woocommerce-redsys' ) );
		$transaction_id2  = WCRed()->prepare_order_number( $order_id );
		$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		$transaction_type = '0';
		$secretsha256     = mb_convert_encoding( $this->secretsha256, 'ISO-8859-1', 'UTF-8' );
		if ( class_exists( 'SitePress' ) ) {
			$gatewaylanguage = WCRed()->get_lang_code( ICL_LANGUAGE_CODE );
		} elseif ( $this->redsyslanguage ) {
				$gatewaylanguage = $this->redsyslanguage;
		} else {
				$gatewaylanguage = '001';
		}
		$returnfromredsys   = WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $this->get_return_url( $order ) ) );
		$dsmerchantterminal = $this->terminal;
		if ( 'yes' === $this->not_use_https ) {
				$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}
		$banktransfer_data_send = array(
			'order_total_sign'    => $order_total_sign,
			'transaction_id2'     => $transaction_id2,
			'transaction_type'    => $transaction_type,
			'DSMerchantTerminal'  => $dsmerchantterminal,
			'final_notify_url'    => $final_notify_url,
			'returnfromredsys'    => $returnfromredsys,
			'gatewaylanguage'     => $gatewaylanguage,
			'currency'            => $currency_codes[ get_woocommerce_currency() ],
			'secretsha256'        => $secretsha256,
			'customer'            => $this->customer,
			'url_ok'              => add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ),
			'product_description' => WCRed()->clean_data( WCRed()->product_description( $order, $this->id ) ),
			'merchant_name'       => $this->commercename,
			'testmode'            => $this->testmode,
		);

		$banktransfer_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'banktransfer_modify_data_to_send', $banktransfer_data_send, $order_id, 'redsysbanktransfer', 'yes' === $this->debug );

		$secretsha256 = $banktransfer_data_send['secretsha256'];

		// redsys Args.
		$miobj = new WooRedsysAPI();
		$miobj->set_parameter( 'DS_MERCHANT_AMOUNT', $banktransfer_data_send['order_total_sign'] );
		$miobj->set_parameter( 'DS_MERCHANT_ORDER', $banktransfer_data_send['transaction_id2'] );
		$miobj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $banktransfer_data_send['customer'] );
		$miobj->set_parameter( 'DS_MERCHANT_CURRENCY', $banktransfer_data_send['currency'] );
		$miobj->set_parameter( 'DS_MERCHANT_PAYMETHODS', $payment_option );
		$miobj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $banktransfer_data_send['transaction_type'] );
		$miobj->set_parameter( 'DS_MERCHANT_TERMINAL', $banktransfer_data_send['DSMerchantTerminal'] );
		$miobj->set_parameter( 'DS_MERCHANT_MERCHANTURL', $banktransfer_data_send['final_notify_url'] );
		$miobj->set_parameter( 'DS_MERCHANT_URLOK', $banktransfer_data_send['url_ok'] );
		$miobj->set_parameter( 'DS_MERCHANT_URLKO', $banktransfer_data_send['returnfromredsys'] );
		$miobj->set_parameter( 'DS_MERCHANT_CONSUMERLANGUAGE', $banktransfer_data_send['gatewaylanguage'] );
		$miobj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', $banktransfer_data_send['product_description'] );
		$miobj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $banktransfer_data_send['merchant_name'] );
		$miobj->set_parameter( 'DS_MERCHANT_PAYMETHODS', 'R' );
		$version = 'HMAC_SHA256_V1';
		// Se generan los parámetros de la petición.
		$request     = '';
		$params      = $miobj->create_merchant_parameters();
		$signature   = $miobj->create_merchant_signature( $secretsha256 );
		$redsys_args = array(
			'Ds_SignatureVersion'   => $version,
			'Ds_MerchantParameters' => $params,
			'Ds_Signature'          => $signature,
		);
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsysbanktransfer', 'Generating payment form for order ' . $order->get_order_number() . '. Sent data: ' . print_r( $redsys_args, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'redsysbanktransfer', 'Helping to understand the encrypted code: ' );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_AMOUNT: ' . $order_total_sign );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_ORDER: ' . $transaction_id2 );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_MERCHANTCODE: ' . $this->customer );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_CURRENCY' . $currency_codes[ get_woocommerce_currency() ] );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_TRANSACTIONTYPE: ' . $transaction_type );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_TERMINAL: ' . $dsmerchantterminal );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_MERCHANTURL: ' . $final_notify_url );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_URLOK: ' . add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ) );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_URLKO: ' . $returnfromredsys );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_CONSUMERLANGUAGE: ' . $gatewaylanguage );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_PRODUCTDESCRIPTION: ' . WCRed()->clean_data( WCRed()->product_description( $order, $this->id ) ) );
			WCRed()->log( 'redsysbanktransfer', 'DS_MERCHANT_PAYMETHODS: R' );
		}
		$redsys_args = apply_filters( 'woocommerce_redsys_args', $redsys_args );
		return $redsys_args;
	}
	/**
	 * Generate the redsys form
	 *
	 * @param string $order_id Order ID.
	 * @return string
	 */
	public function generate_redsys_form( $order_id ) {
		global $woocommerce;

		$usesecretsha256 = $this->secretsha256;
		if ( ! $usesecretsha256 ) {
			$order       = new WC_Order( $order_id );
			$redsys_adr  = $this->liveurl . '?';
			$redsys_args = $this->get_redsys_args( $order );
			$form_inputs = '';
			foreach ( $redsys_args as $key => $value ) {
				$form_inputs .= '<input type="hidden" name="' . $key . '" value="' . esc_attr( $value ) . '" />';
			}
			wc_enqueue_js(
				'
			$("body").block({
				message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to Servired/RedSys to make the payment.', 'woocommerce-redsys' ) . '",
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
			' . $form_inputs . '
			<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="' . __( 'Pay with Credit Card via Servired/RedSys', 'woocommerce-redsys' ) . '" /> <a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . __( 'Cancel order &amp; restore cart', 'woocommerce-redsys' ) . '</a>
		</form>';
		} else {
			$order       = new WC_Order( $order_id );
			$redsys_adr  = $this->liveurl . '?';
			$redsys_args = $this->get_redsys_args( $order );
			$form_inputs = array();
			foreach ( $redsys_args as $key => $value ) {
				$form_inputs[] .= '<input type="hidden" name="' . $key . '" value="' . esc_attr( $value ) . '" />';
			}
			wc_enqueue_js(
				'
			$("body").block({
				message: "<img src=\"' . esc_url( apply_filters( 'woocommerce_ajax_loader_url', $woocommerce->plugin_url() . '/assets/images/select2-spinner.gif' ) ) . '\" alt=\"Redirecting&hellip;\" style=\"float:left; margin-right: 10px;\" />' . __( 'Thank you for your order. We are now redirecting you to Servired/RedSys to make the payment.', 'woocommerce-redsys' ) . '",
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
			<input type="submit" class="button-alt" id="submit_redsys_payment_form" value="' . __( 'Pay with Credit Card via Servired/RedSys', 'woocommerce-redsys' ) . '" /> <a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . __( 'Cancel order &amp; restore cart', 'woocommerce-redsys' ) . '</a>
		</form>';
		}
	}
	/**
	 * Process the payment and return the result
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = new WC_Order( $order_id );
		return array(
			'result'   => 'success',
			'redirect' => $order->get_checkout_payment_url( true ),
		);
	}
	/**
	 * Output for the order receipt page.
	 *
	 * @param object $order Order object.
	 */
	public function receipt_page( $order ) {
		echo '<p>' . esc_html__( 'Thank you for your order, please click the button below to pay by Bank Transfer.', 'woocommerce-redsys' ) . '</p>';
		echo $this->generate_redsys_form( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
		global $woocommerce;

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'redsysbanktransfer', 'HTTP Notification received 1: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}
		$usesecretsha256 = $this->secretsha256;
		if ( $usesecretsha256 ) {
			$version     = sanitize_text_field( $_POST['Ds_SignatureVersion'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.NonceVerification.Missing
			$data        = sanitize_text_field( $_POST['Ds_MerchantParameters'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.NonceVerification.Missing
			$remote_sign = sanitize_text_field( $_POST['Ds_Signature'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.NonceVerification.Missing
			$miobj       = new WooRedsysAPI();
			$localsecret = $miobj->create_merchant_signature_notif( $usesecretsha256, $data );

			if ( $miobj->verify_signature_notif( $data, $remote_sign, $usesecretsha256 ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsysbanktransfer', 'Received valid notification from Servired/RedSys' );
					WCRed()->log( 'redsysbanktransfer', $data );
				}
				return true;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsysbanktransfer', 'Received INVALID notification from Servired/RedSys' );
				}
				return false;
			}
		} else {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsysbanktransfer', 'HTTP Notification received 2: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			// SECURITY: no SHA-256 secret configured -> the notification cannot be
			// cryptographically verified, so fail closed instead of trusting an
			// unsigned request.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsysbanktransfer', 'check_ipn_request_is_valid: rejected, no SHA-256 secret configured.' );
			}
			return false;
		}
	}
	/**
	 * Check for Servired/RedSys HTTP Notification
	 *
	 * @return void
	 */
	public function check_ipn_response() {
		@ob_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		if ( ! isset( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_die( esc_html( 'There is nothing to see here, do not access this page directly (Redsys Bank Transfer)' ), '', array( 'response' => 400 ) );
		}

		$_POST = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $this->check_ipn_request_is_valid() ) {
			header( 'HTTP/1.1 200 OK' );
			do_action( 'valid_redsysbank_standard_ipn_request', $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} else {
			wp_die( 'There is nothing to see here, do not access this page directly (Bank Transfer)' );
		}
	}
	/**
	 * Successful Payment!
	 *
	 * @param array $params Post data after processing.
	 * @return void
	 */
	public function successful_request( $params = null ) {
		global $woocommerce;

		if ( is_null( $params ) ) {
			$params = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$version     = sanitize_text_field( wp_unslash( $params['Ds_SignatureVersion'] ?? '' ) );
		$data        = sanitize_text_field( wp_unslash( $params['Ds_MerchantParameters'] ?? '' ) );
		$remote_sign = sanitize_text_field( wp_unslash( $params['Ds_Signature'] ?? '' ) );

		$miobj             = new WooRedsysAPI();
		$usesecretsha256   = $this->secretsha256;
		$decodedata        = $miobj->decode_merchant_parameters( $data );
		$localsecret       = $miobj->create_merchant_signature_notif( $usesecretsha256, $data );

		// Verify cryptographic signature to prevent payment forgery.
		if ( ! $miobj->verify_signature_notif( $data, $remote_sign, $usesecretsha256 ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsysbanktransfer', 'Signature verification failed in successful_request. Local: ' . $localsecret . ' Remote: ' . $remote_sign );
			}
			return;
		}

		$total             = $miobj->get_parameter( 'Ds_Amount' );
		$ordermi           = $miobj->get_parameter( 'Ds_Order' );
		$dscode            = $miobj->get_parameter( 'Ds_MerchantCode' );
		$currency_code     = $miobj->get_parameter( 'Ds_Currency' );
		$response          = $miobj->get_parameter( 'Ds_Response' );
		$id_trans          = $miobj->get_parameter( 'Ds_AuthorisationCode' );
		$dsdate            = $miobj->get_parameter( 'Ds_Date' );
		$dshour            = $miobj->get_parameter( 'Ds_Hour' );
		$dstermnal         = $miobj->get_parameter( 'Ds_Terminal' );
		$dsmerchandata     = $miobj->get_parameter( 'Ds_MerchantData' );
		$dssucurepayment   = $miobj->get_parameter( 'Ds_SecurePayment' );
		$dscardcountry     = $miobj->get_parameter( 'Ds_Card_Country' );
		$dsconsumercountry = $miobj->get_parameter( 'Ds_ConsumerLanguage' );
		$dscargtype        = $miobj->get_parameter( 'Ds_Card_Type' );
		$order1            = $ordermi;
		$order2            = WCRed()->clean_order_number( $order1 );
		$order             = $this->get_redsys_order( (int) $order2 );

		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			WCRed()->log( 'redsysbanktransfer', 'successful_request: order not found. Ds_Order=' . ( isset( $ordermi ) ? $ordermi : '(empty)' ) . ', resolved_id=' . ( isset( $order2 ) ? $order2 : '(empty)' ) . ', remote_ip=' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '(unknown)' ) );
			header( 'HTTP/1.1 200 OK' );
			return;
		}

		if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsysbanktransfer', 'Ds_Amount: ' . $total . ', Ds_Order: ' . $order1 . ',	Ds_MerchantCode: ' . $dscode . ', Ds_Currency: ' . $currency_code . ', Ds_Response: ' . $response . ', Ds_AuthorisationCode: ' . $id_trans . ', $order2: ' . $order2 );
		}
		$response = intval( $response );
		if ( $response <= 99 ) {
			// authorized.
			$order_total_compare_0 = number_format( $order->get_total(), 2, '', '' );
			// remove 0 from bigining.
			$order_total_compare = ltrim( $order_total_compare_0, '0' );
			if ( $order_total_compare !== $total ) {
				// amount does not match.
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'redsysbanktransfer', 'Payment error: Amounts do not match (order: ' . $order_total_compare . ' - received: ' . $total . ')' );
				}
				// Put this order on-hold for manual checking.
				/* translators: order an received are the amount */
				$order->update_status( 'on-hold', sprintf( __( 'Validation error: Order vs. Notification amounts do not match (order: %1$s - received: %2$s).', 'woocommerce-redsys' ), $order_total_compare, $total ) );
				exit;
			}
			$authorisation_code = $id_trans;
			$data               = array();
			if ( ! empty( $order1 ) ) {
				$data['_payment_order_number_redsys'] = $order1;
			}
			if ( ! empty( $dsdate ) ) {
				$data['_payment_date_redsys'] = $dsdate;
			}
			if ( ! empty( $dshour ) ) {
				$data['_payment_hour_redsys'] = $dshour;
			}
			if ( ! empty( $id_trans ) ) {
				$data['_authorisation_code_redsys'] = $authorisation_code;
			}
			if ( ! empty( $dscardcountry ) ) {
				$data['_card_country_redsys'] = $dscardcountry;
			}
			if ( ! empty( $dstermnal ) ) {
				$data['_payment_terminal_redsys'] = $dstermnal;
			}
			if ( ! empty( $currency_code ) ) {
				$data['_corruncy_code_redsys'] = $currency_code;
			}
			if ( ! empty( $usesecretsha256 ) ) {
				$data['_redsys_secretsha256'] = $usesecretsha256;
			}
			if ( ! empty( $dscode ) ) {
				$data['_order_fuc_redsys'] = $dscode;
			}
			WCRed()->update_order_meta( $order->get_id(), $data );
			// Payment completed.
			$order->add_order_note( __( 'HTTP Notification received - payment completed', 'woocommerce-redsys' ) );
			$order->add_order_note( __( 'Authorization code: ', 'woocommerce-redsys' ) . $authorisation_code );
			$order->payment_complete();

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsysbanktransfer', 'Payment complete.' );
			}
			do_action( 'redsysbanktransfer_post_payment_complete', $order->get_id() );
		} elseif ( 101 === $response ) {
			// Tarjeta caducada.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsysbanktransfer', 'Order cancelled by Redsys: Expired credit card' );
			}
			// Order cancelled.
			$order->update_status( 'cancelled', __( 'Cancelled by Redsys', 'woocommerce-redsys' ) );
			$order->add_order_note( __( 'Order cancelled by Redsys: Expired credit card', 'woocommerce-redsys' ) );
			WC()->cart->empty_cart();
		} elseif ( '0930' === $response ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'redsysbanktransfer', 'Hay respuesta aparentemente' );
			}
		}
	}
	/**
	 * Get_redsys_order function.
	 *
	 * @param mixed $order_id Order ID.
	 */
	public function get_redsys_order( $order_id ) {
		$order = new WC_Order( $order_id );
		return $order;
	}
	/**
	 * Check show test or live payment method
	 *
	 * @param int $userid User ID.
	 */
	public function check_user_show_payment_method( $userid = false ) {

		$test_mode  = $this->testmode;
		$selections = (array) WCRed()->get_redsys_option( 'testshowgateway', 'redsysbank' );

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
	 * Show or hide payment method.
	 *
	 * @param array $available_gateways Available gateways.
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
		return array( 'bank_transfer' );
	}
}
/**
 * Add the gateway to woocommerce.
 *
 * @param array $methods Payment methods.
 */
function woocommerce_add_gateway_bank_transfer_gateway( $methods ) { // phpcs:ignore Universal.Files.SeparateFunctionsFromOO.Mixed
	$methods[] = 'WC_Gateway_Redsys_Bank_Transfer';
	return $methods;
}
add_filter( 'woocommerce_payment_gateways', 'woocommerce_add_gateway_bank_transfer_gateway' );
