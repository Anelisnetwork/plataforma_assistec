<?php
/**
 * Class WC_Gateway_Paygold_Redsys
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
 * Copyright: (C) 2013 - 2025 José Conti
 */
class WC_Gateway_Paygold_Redsys extends WC_Payment_Gateway {

	/**
	 * Identificador del gateway.
	 *
	 * @var string $id
	 */
	public $id;

	/**
	 * Icono del gateway.
	 *
	 * @var string $icon
	 */
	public $icon;

	/**
	 * URL del servicio web en producción.
	 *
	 * @var string $liveurlws
	 */
	public $liveurlws;

	/**
	 * Título del método de pago.
	 *
	 * @var string $method_title
	 */
	public $method_title;

	/**
	 * Descripción del método de pago.
	 *
	 * @var string $method_description
	 */
	public $method_description;

	/**
	 * Indica si no se debe usar HTTPS.
	 *
	 * @var bool $not_use_https
	 */
	public $not_use_https;

	/**
	 * URL de notificación.
	 *
	 * @var string $notify_url
	 */
	public $notify_url;

	/**
	 * URL de notificación sin HTTPS.
	 *
	 * @var string $notify_url_not_https
	 */
	public $notify_url_not_https;

	/**
	 * Título del método de pago mostrado al cliente.
	 *
	 * @var string $title
	 */
	public $title;

	/**
	 * Descripción del método de pago mostrado al cliente.
	 *
	 * @var string $description
	 */
	public $description;

	/**
	 * Información del cliente.
	 *
	 * @var string $customer
	 */
	public $customer;

	/**
	 * Grupo de comerciantes.
	 *
	 * @var string $merchantgroup
	 */
	public $merchantgroup;

	/**
	 * Límite de transacción.
	 *
	 * @var float $transactionlimit
	 */
	public $transactionlimit;

	/**
	 * Nombre del comercio.
	 *
	 * @var string $commercename
	 */
	public $commercename;

	/**
	 * Terminal del comercio.
	 *
	 * @var string $terminal
	 */
	public $terminal;

	/**
	 * Clave secreta SHA-256.
	 *
	 * @var string $secretsha256
	 */
	public $secretsha256;

	/**
	 * Clave secreta de prueba SHA-256.
	 *
	 * @var string $customtestsha256
	 */
	public $customtestsha256;

	/**
	 * Idioma de Redsys.
	 *
	 * @var string $redsyslanguage
	 */
	public $redsyslanguage;

	/**
	 * Modo de depuración.
	 *
	 * @var bool $debug
	 */
	public $debug;

	/**
	 * Prueba para el usuario.
	 *
	 * @var bool $testforuser
	 */
	public $testforuser;

	/**
	 * ID de usuario para pruebas.
	 *
	 * @var int $testforuserid
	 */
	public $testforuserid;

	/**
	 * Botón de checkout.
	 *
	 * @var string $buttoncheckout
	 */
	public $buttoncheckout;

	/**
	 * Color de fondo del botón.
	 *
	 * @var string $butonbgcolor
	 */
	public $butonbgcolor;

	/**
	 * Color del texto del botón.
	 *
	 * @var string $butontextcolor
	 */
	public $butontextcolor;

	/**
	 * Descripción de Redsys.
	 *
	 * @var string $descripredsys
	 */
	public $descripredsys;

	/**
	 * Mostrar gateway en modo de prueba.
	 *
	 * @var bool $testshowgateway
	 */
	public $testshowgateway;

	/**
	 * Mostrar en checkout.
	 *
	 * @var bool $showcheckout
	 */
	public $showcheckout;

	/**
	 * Asunto del mensaje.
	 *
	 * @var string $subject
	 */
	public $subject;

	/**
	 * Expiración.
	 *
	 * @var string $expiration
	 */
	public $expiration;

	/**
	 * Mensaje SMS.
	 *
	 * @var string $sms
	 */
	public $sms;

	/**
	 * Acciones en bloque.
	 *
	 * @var array $bulkactions
	 */
	public $bulkactions;

	/**
	 * Modo de prueba.
	 *
	 * @var bool $testmode
	 */
	public $testmode;

	/**
	 * Registro de logs.
	 *
	 * @var bool $log
	 */
	public $log;

	/**
	 * Funcionalidades soportadas.
	 *
	 * @var array $supports
	 */
	public $supports;

	/**
	 * Indica si el método de pago está habilitado.
	 *
	 * @var bool $enabled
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

		$this->id = 'paygold';
		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'paygold' ) ) ) {
			$logo_url   = WCRed()->get_redsys_option( 'logo', 'paygold' );
			$this->icon = apply_filters( 'woocommerce_paygold_icon', $logo_url );
		} else {
			$this->icon = apply_filters( 'woocommerce_paygold_icon', REDSYS_PLUGIN_URL_P . 'assets/images/redsys-icon.svg' );
		}
		$this->has_fields           = false;
		$this->liveurlws            = 'https://sis.redsys.es:443/sis/services/SerClsWSEntrada?wsdl';
		$this->liveurlrest          = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->testurlrest          = 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';
		$this->method_title         = __( 'PayGold Premium (by José Conti)', 'woocommerce-redsys' );
		$this->method_description   = __( 'PayGold works sending an email or SMS with a payment link.', 'woocommerce-redsys' );
		$this->not_use_https        = WCRed()->get_redsys_option( 'not_use_https', 'paygold' );
		$this->notify_url           = add_query_arg( 'wc-api', 'WC_Gateway_' . $this->id, WCRed()->get_notify_home_url() );
		$this->notify_url_not_https = str_replace( 'https:', 'http:', add_query_arg( 'wc-api', 'WC_Gateway_' . $this->id, WCRed()->get_notify_home_url() ) );
		// Load the settings.
		$this->init_form_fields();
		$this->init_settings();
		// Define user set variables.
		$this->title            = WCRed()->get_redsys_option( 'title', 'paygold' );
		$this->description      = WCRed()->get_redsys_option( 'description', 'paygold' );
		$this->customer         = WCRed()->get_redsys_option( 'customer', 'paygold' );
		$this->merchantgroup    = WCRed()->get_redsys_option( 'merchantgroup', 'paygold' );
		$this->transactionlimit = WCRed()->get_redsys_option( 'transactionlimit', 'paygold' );
		$this->commercename     = WCRed()->get_redsys_option( 'commercename', 'paygold' );
		$this->terminal         = WCRed()->get_redsys_option( 'terminal', 'paygold' );
		$this->secretsha256     = WCRed()->get_redsys_option( 'secretsha256', 'paygold' );
		$this->customtestsha256 = WCRed()->get_redsys_option( 'customtestsha256', 'paygold' );
		$this->redsyslanguage   = WCRed()->get_redsys_option( 'redsyslanguage', 'paygold' );
		$this->debug            = WCRed()->get_redsys_option( 'debug', 'paygold' );
		$this->testforuser      = WCRed()->get_redsys_option( 'testforuser', 'paygold' );
		$this->testforuserid    = WCRed()->get_redsys_option( 'testforuserid', 'paygold' );
		$this->buttoncheckout   = WCRed()->get_redsys_option( 'buttoncheckout', 'paygold' );
		$this->butonbgcolor     = WCRed()->get_redsys_option( 'butonbgcolor', 'paygold' );
		$this->butontextcolor   = WCRed()->get_redsys_option( 'butontextcolor', 'paygold' );
		$this->descripredsys    = WCRed()->get_redsys_option( 'descripredsys', 'paygold' );
		$this->testshowgateway  = WCRed()->get_redsys_option( 'testshowgateway', 'paygold' );
		$this->showcheckout     = WCRed()->get_redsys_option( 'showcheckout', 'paygold' );
		$this->subject          = WCRed()->get_redsys_option( 'subject', 'paygold' );
		$this->expiration       = WCRed()->get_redsys_option( 'expiration', 'paygold' );
		$this->sms              = WCRed()->get_redsys_option( 'sms', 'paygold' );
		$this->bulkactions      = WCRed()->get_redsys_option( 'bulkactions', 'paygold' );
		$this->testmode         = 'no';
		$this->supports         = array(
			'products',
			// 'refunds',
			'cart_checkout_blocks',
		);
		// Actions.
		add_action( 'valid_' . $this->id . '_standard_ipn_request', array( $this, 'successful_request' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'disable_paygold' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'show_payment_method_add_method' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'show_payment_method' ) );
		// Payment listener/API hook.
		add_action( 'woocommerce_api_wc_gateway_' . $this->id, array( $this, 'check_ipn_response' ) );

		if ( ! $this->is_valid_for_use() ) {
			$this->enabled = false;
		}
	}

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
	 * @since 6.0.0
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
			<?php esc_html_e( 'PayGold (by José Conti)', 'woocommerce-redsys' ); ?>
		</h3>
		<p><?php esc_html_e( 'PayGold works sending an email or SMS with a payment link.', 'woocommerce-redsys' ); ?></p>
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
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	public function init_form_fields() {

		$options    = array();
		$selections = (array) WCRed()->get_redsys_option( 'testforuserid', 'paygold' );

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
		$selections_show = (array) WCRed()->get_redsys_option( 'testshowgateway', 'paygold' );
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
				'label'   => __( 'Enable PayGold', 'woocommerce-redsys' ),
				'default' => 'no',
			),
			'showcheckout'     => array(
				'title'   => __( 'Show PayGold', 'woocommerce-redsys' ),
				'type'    => 'checkbox',
				'label'   => __( 'Show PayGold in the checkout. By default, PayGold is not shown in the checkout page.', 'woocommerce-redsys' ),
				'default' => 'no',
			),
			'title'            => array(
				'title'       => __( 'Title', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This controls the title which the user sees during checkout.', 'woocommerce-redsys' ),
				'default'     => __( 'Bizum', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'description'      => array(
				'title'       => __( 'Description', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'description' => __( 'This controls the description which the user sees during checkout.', 'woocommerce-redsys' ),
				'default'     => __( 'Pay via Bizum you can pay with your Bizum account.', 'woocommerce-redsys' ),
			),
			'logo'             => array(
				'title'       => __( 'Gateway logo at checkout', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add link to image logo for Gateway at checkout.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'subject'          => array(
				'title'       => __( 'Subject', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( ' This is the subject email when the link is send, Default: "Follow the link below to complete your purchase".', 'woocommerce-redsys' ),
				'default'     => __( 'Follow the link below to complete your purchase', 'woocommerce-redsys' ),
			),
			'sms'              => array(
				'title'       => __( 'SMS Text', 'woocommerce-redsys' ),
				'type'        => 'textarea',
				'description' => __( 'This is the txt send by the SMS. You must use @COMERCIO@, @IMPORTE@, @MONEDA@ and @URL@. Max 160 caracters.', 'woocommerce-redsys' ),
				'default'     => __( 'Thank\'s for shopping at @COMERCIO@. You must pay @IMPORTE@ @MONEDA@ at the following url: @URL@', 'woocommerce-redsys' ),
			),
			'expiration'       => array(
				'title'       => __( 'Expiration', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This is the expiration of the link that is sent in minutes. For example, if you want the link to be valid for one hour, you should put "60", or if you want it to be valid for 2 days, you should put "2280". Defaut 1440 (1 day)', 'woocommerce-redsys' ),
				'default'     => __( '1440', 'woocommerce-redsys' ),
			),
			'buttoncheckout'   => array(
				'title'       => __( 'Button Checkout Text', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Add the button text at the checkout.', 'woocommerce-redsys' ),
			),
			'butonbgcolor'     => array(
				'title'       => __( 'Button Color Background', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This if button Color Background Place Order at Checkout', 'woocommerce-redsys' ),
				'class'       => 'colorpick',
			),
			'butontextcolor'   => array(
				'title'       => __( 'Color text Button', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'This if button text color Place Order at Checkout', 'woocommerce-redsys' ),
				'class'       => 'colorpick',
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
			'merchantgroup'    => array(
				'title'       => __( 'Merchant Group Number', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'It is an identifier for sharing tokens between websites of the same company', 'woocommerce-redsys' ),
				'desc_tip'    => true,
			),
			'transactionlimit' => array(
				'title'       => __( 'Transaction Limit', 'woocommerce-redsys' ),
				'type'        => 'text',
				'description' => __( 'Maximum transaction price for the cart.', 'woocommerce-redsys' ),
				'desc_tip'    => true,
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
			'redsyslanguage'   => array(
				'title'       => __( 'Language Gateway', 'woocommerce-redsys' ),
				'type'        => 'select',
				'description' => __( 'Choose the language for the Gateway. Not all Banks accept all languages', 'woocommerce-redsys' ),
				'default'     => '001',
				'options'     => array(),
			),
			'bulkactions'      => array(
				'title'       => __( 'Enable Bulk actions', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable bulk actions in Users list', 'woocommerce-redsys' ),
				'default'     => 'no',
				'description' => __( 'With this option you will be able to send a Paygold link to all your users so that they can add their credit cards easily.', 'woocommerce-redsys' ),
			),
			'debug'            => array(
				'title'       => __( 'Debug Log', 'woocommerce-redsys' ),
				'type'        => 'checkbox',
				'label'       => __( 'Running in test mode', 'woocommerce-redsys' ),
				'default'     => 'yes',
				'description' => __( 'Log Pay Gold events, such as notifications requests, inside <code>WooCommerce > Status > Logs</code> (search for logs named "paygold").', 'woocommerce-redsys' ),
			),
		);
		$redsyslanguages   = WCRed()->get_redsys_languages();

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
	 * Send Link Paygold
	 *
	 * @param int $order_id Order ID.
	 */
	public function send_link_paygold( $order_id ) {
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', '/*************************/' );
			WCRed()->log( 'paygold', '  Asking for PayGold Link ' );
			WCRed()->log( 'paygold', '/*************************/' );
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', '$order_id: ' . $order_id );
		}

		WCRed()->update_order_meta( $order, '_paygold_link', $link );
		return true;
	}
	/**
	 * Disable paygold if the cart total is greater than the limit
	 *
	 * @param array $available_gateways Available gateways.
	 */
	public function disable_paygold( $available_gateways ) {

		if ( ! is_admin() && WCRed()->is_gateway_enabled( 'paygold' ) && is_checkout() ) {
			if ( WC()->cart && ! is_null( WC()->cart ) ) {
				$total = (int) WC()->cart->total;
				$limit = (int) $this->transactionlimit;
				if ( ! empty( $limit ) && $limit > 0 ) {
					$result = $limit - $total;
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'paygold', ' ' );
						WCRed()->log( 'paygold', '$total: ' . $total );
						WCRed()->log( 'paygold', '$limit: ' . $limit );
						WCRed()->log( 'paygold', '$result: ' . $result );
						WCRed()->log( 'paygold', ' ' );
					}
					if ( $result > 0 ) {
						return $available_gateways;
					} else {
						unset( $available_gateways['paygold'] );
					}
				}
			}
		}
		return $available_gateways;
	}
	/**
	 * Unset Paygold in checkout
	 *
	 * @param array $available_gateways Available gateways.
	 */
	public function show_payment_method_add_method( $available_gateways ) {

		if ( ! is_admin() && 'yes' !== $this->showcheckout ) {
			unset( $available_gateways['paygold'] );
		}
		return $available_gateways;
	}
	/**
	 * Get Paygold URL
	 *
	 * @param int    $user_id User ID.
	 * @param string $type Type.
	 */
	public function get_redsys_url_gateway( $user_id, $type = 'rd' ) {

		if ( 'yes' === $this->testmode ) {
			if ( 'rd' === $type ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', '          URL Test RD         ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', ' ' );
				}
				$url = $this->testurl;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', '          URL Test WS         ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', ' ' );
				}
				$url = $this->testurlws;
			}
		} else {
			$user_test = false;
			if ( $user_test ) {
				if ( 'rd' === $type ) {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'paygold', ' ' );
						WCRed()->log( 'paygold', '/****************************/' );
						WCRed()->log( 'paygold', '          URL Test RD         ' );
						WCRed()->log( 'paygold', '/****************************/' );
						WCRed()->log( 'paygold', ' ' );
					}
					$url = $this->testurl;
				} else {
					if ( 'yes' === $this->debug ) {
						WCRed()->log( 'paygold', ' ' );
						WCRed()->log( 'paygold', '/****************************/' );
						WCRed()->log( 'paygold', '          URL Test WS         ' );
						WCRed()->log( 'paygold', '/****************************/' );
						WCRed()->log( 'paygold', ' ' );
					}
					$url = $this->testurlws;
				}
			} elseif ( 'rd' === $type ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', '          URL Live RD         ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', ' ' );
				}
				$url = $this->liveurl;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', '          URL Live WS         ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', ' ' );
				}
				$url = $this->liveurlws;
			}
		}
		return $url;
	}
	/**
	 * Get Paygold SHA256
	 *
	 * @param int $user_id User ID.
	 */
	public function get_redsys_sha256( $user_id ) {

		if ( 'yes' === $this->testmode ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '/****************************/' );
				WCRed()->log( 'paygold', '         SHA256 Test.         ' );
				WCRed()->log( 'paygold', '/****************************/' );
				WCRed()->log( 'paygold', ' ' );
			}
			$customtestsha256 = mb_convert_encoding( $this->customtestsha256, 'ISO-8859-1', 'UTF-8' );
			if ( ! empty( $customtestsha256 ) ) {
				$sha256 = $customtestsha256;
			} else {
				$sha256 = mb_convert_encoding( $this->testsha256, 'ISO-8859-1', 'UTF-8' );
			}
		} else {
			$user_test = false;
			if ( $user_test ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', '      USER SHA256 Test.       ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', ' ' );
				}
				$customtestsha256 = mb_convert_encoding( $this->customtestsha256, 'ISO-8859-1', 'UTF-8' );
				if ( ! empty( $customtestsha256 ) ) {
					$sha256 = $customtestsha256;
				} else {
					$sha256 = mb_convert_encoding( $this->testsha256, 'ISO-8859-1', 'UTF-8' );
				}
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', '     USER SHA256 NOT Test.    ' );
					WCRed()->log( 'paygold', '/****************************/' );
					WCRed()->log( 'paygold', ' ' );
				}
				$sha256 = mb_convert_encoding( $this->secretsha256, 'ISO-8859-1', 'UTF-8' );
			}
		}
		return $sha256;
	}
	/**
	 * Get REST client instance configured for PayGold.
	 *
	 * @return Redsys_REST_Client
	 */
	protected function get_rest_client() {
		if ( ! isset( $this->rest_client ) ) {
			$this->rest_client = new Redsys_REST_Client(
				array(
					'live_endpoint' => $this->liveurlrest,
					'test_endpoint' => $this->testurlrest,
					'debug'         => ( 'yes' === $this->debug ),
					'log_source'    => 'paygold',
				)
			);
		}

		return $this->rest_client;
	}

	/**
	 * Process the payment and return the result
	 *
	 * @param int $order_id Order ID.
	 */
	public function process_payment( $order_id ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', '/****************************/' );
			WCRed()->log( 'paygold', '         Process Payment       ' );
			WCRed()->log( 'paygold', '/****************************/' );
			WCRed()->log( 'paygold', ' ' );
		}

		$order                           = WCRed()->get_order( $order_id );
		$user_id                         = $order->get_customer_id();
		$order_total_sign                = WCRed()->redsys_amount_format( $order->get_total() );
		$orderid2                        = WCRed()->prepare_order_number( $order_id );
		// Persist the order number so the notification can recover the real order ID
		// even if the PayGold link is paid days later (after the 1h order-number
		// transient has expired). Avoids the lossy fallback for large order IDs.
		WCRed()->update_order_meta( $order_id, '_redsys_transaction_id2', $orderid2 );
		$customer                        = $this->customer;
		$transaction_type                = 'F';
		$currency_codes                  = WCRed()->get_currencies();
		$currency                        = $currency_codes[ get_woocommerce_currency() ];
		$secretsha256                    = $this->secretsha256;
		$url_ok                          = esc_attr( add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $this->get_return_url( $order ) ) ) );
		$product_description             = WCRed()->product_description( $order, 'paygold' );
		$merchant_name                   = $this->commercename;
		$ds_merchant_terminal            = $this->terminal;
		$name                            = remove_accents( $order->get_billing_first_name() );
		$last_name                       = remove_accents( $order->get_billing_last_name() );
		$adress_ship_ship_addr_line1     = remove_accents( $order->get_billing_address_1() );
		$adress_ship_ship_addr_line2     = remove_accents( $order->get_billing_address_2() );
		$adress_ship_ship_addr_city      = remove_accents( $order->get_billing_city() );
		$adress_ship_ship_addr_state     = remove_accents( strtolower( $order->get_billing_state() ) );
		$adress_ship_ship_addr_post_code = remove_accents( $order->get_billing_postcode() );
		$adress_ship_ship_addr_country   = remove_accents( strtolower( $order->get_billing_country() ) );
		$text_libre1                     = '';
		$customermail                    = $order->get_billing_email();
		$customerphone                   = $order->get_billing_phone();
		$ds_signature                    = '';
		$expiration                      = $this->expiration;
		$subject                         = remove_accents( $this->subject );
		$description                     = WCRed()->product_description( $order, 'paygold' );
		$p2f_xmldata                     = '&lt;![CDATA[&lt;nombreComprador&gt;' . $name . ' ' . $last_name . '&lt;&#47;nombreComprador&gt;&lt;direccionComprador&gt;' . $adress_ship_ship_addr_line1 . ' ' . $adress_ship_ship_addr_line2 . ', ' . $adress_ship_ship_addr_city . ', ' . $adress_ship_ship_addr_state . ', ' . $adress_ship_ship_addr_post_code . ', ' . $adress_ship_ship_addr_country . '&lt;&#47;direccionComprador&gt;&lt;textoLibre1&gt;' . $subject . '&lt;&#47;textoLibre1&gt;&lt;subjectMailCliente&gt;' . $subject . '&lt;&#47;subjectMailCliente&gt;]]&gt;';

		if ( ! $expiration ) {
			$expiration = '1440';
		}
		if ( 'yes' === $this->not_use_https ) {
				$final_notify_url = $this->notify_url_not_https;
		} else {
			$final_notify_url = $this->notify_url;
		}
		if ( ! empty( $this->merchantgroup ) ) {
			$ds_merchant_group = '<DS_MERCHANT_GROUP>' . $this->merchantgroup . '</DS_MERCHANT_GROUP>';
		} else {
			$ds_merchant_group = '';
		}
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', '$order_id: ' . $order_id );
			WCRed()->log( 'paygold', '$user_id: ' . $user_id );
			WCRed()->log( 'paygold', '$url_ok: ' . $url_ok );
			WCRed()->log( 'paygold', '$order_total_sign: ' . $order_total_sign );
			WCRed()->log( 'paygold', '$orderid2: ' . $orderid2 );
			WCRed()->log( 'paygold', '$customer: ' . $customer );
			WCRed()->log( 'paygold', '$transaction_type: ' . $transaction_type );
			WCRed()->log( 'paygold', '$currency: ' . $currency );
			WCRed()->log( 'paygold', '$secretsha256: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'paygold', '$product_description: ' . $product_description );
			WCRed()->log( 'paygold', '$merchant_name: ' . $merchant_name );
			WCRed()->log( 'paygold', '$redsys_adr: ' . $redsys_adr );
			WCRed()->log( 'paygold', '$ds_merchant_terminal: ' . $ds_merchant_terminal );
			WCRed()->log( 'paygold', '$ds_merchant_group: ' . $ds_merchant_group );
			WCRed()->log( 'paygold', '$customermail: ' . $customermail );
			WCRed()->log( 'paygold', '$p2f_xmldata: ' . $p2f_xmldata );
			WCRed()->log( 'paygold', '$final_notify_url: ' . $final_notify_url );
			WCRed()->log( 'paygold', '$expiration: ' . $expiration );
			WCRed()->log( 'paygold', ' ' );
		}

		// Desde el checkout, Paygold SIEMPRE se envía por email, nunca por SMS.
		// La lógica de SMS es solo para admin/bulk actions.
		$paygold_data_send = array(
			'order_total_sign'    => $order_total_sign,
			'transaction_id2'     => $orderid2,
			'transaction_type'    => $transaction_type,
			'DSMerchantTerminal'  => $ds_merchant_terminal,
			'final_notify_url'    => $final_notify_url,
			'currency'            => $currency,
			'secretsha256'        => $secretsha256,
			'customer'            => $customer,
			'url_ok'              => $url_ok,
			'product_description' => $description,
			'merchant_name'       => $merchant_name,
			'testmode'            => $this->testmode,
		);

		$paygold_data_send = WCRed()->apply_gateway_filter_and_save_meta( 'paygold_modify_data_to_send', $paygold_data_send, $order_id, 'paygold', 'yes' === $this->debug );

		$customer             = $paygold_data_send['customer'];
		$ds_merchant_terminal = $paygold_data_send['DSMerchantTerminal'];
		$secretsha256         = $paygold_data_send['secretsha256'];
		$currency             = $paygold_data_send['currency'];

		$merchant_params = array(
			'DS_MERCHANT_AMOUNT'             => $paygold_data_send['order_total_sign'],
			'DS_MERCHANT_ORDER'              => $paygold_data_send['transaction_id2'],
			'DS_MERCHANT_MERCHANTCODE'       => $customer,
			'DS_MERCHANT_CURRENCY'           => $currency,
			'DS_MERCHANT_MERCHANTURL'        => $paygold_data_send['final_notify_url'],
			'DS_MERCHANT_TERMINAL'           => $ds_merchant_terminal,
			'DS_MERCHANT_PRODUCTDESCRIPTION' => WCRed()->clean_data( $paygold_data_send['product_description'] ),
			'DS_MERCHANT_TRANSACTIONTYPE'    => $paygold_data_send['transaction_type'],
			'DS_MERCHANT_P2F_EXPIRYDATE'     => $expiration,
			'DS_MERCHANT_P2F_XMLDATA'        => $p2f_xmldata,
			'DS_MERCHANT_URLOK'              => $paygold_data_send['url_ok'],
		);

		// Desde el checkout siempre se usa email. Fallback a SMS solo si no hay email (caso edge).
		if ( ! empty( $customermail ) ) {
			$merchant_params['DS_MERCHANT_CUSTOMER_MAIL'] = $customermail;
		} elseif ( ! empty( $customerphone ) ) {
			$merchant_params['DS_MERCHANT_CUSTOMER_SMS'] = $customerphone;
		}

		if ( ! empty( $this->merchantgroup ) ) {
			$merchant_params['DS_MERCHANT_GROUP'] = $this->merchantgroup;
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', '/****************************/' );
			WCRed()->log( 'paygold', '          REST payload PayGold          ' );
			WCRed()->log( 'paygold', '/****************************/' );
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', print_r( $merchant_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'paygold', ' ' );
		}
		$test_mode    = false;
		$rest_client  = $this->get_rest_client();
		$payload      = $rest_client->build_signed_payload( $merchant_params, $secretsha256 );
		$rest_request = $rest_client->send_request(
			$payload,
			$test_mode
		);

		if ( is_wp_error( $rest_request ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', 'REST error PayGold: ' . $rest_request->get_error_message() );
			}
			wc_add_notice( __( 'Could not generate the PayGold link. Please try again.', 'woocommerce-redsys' ), 'error' );
			return array(
				'result'   => 'failure',
				'redirect' => '',
			);
		}

		$validated = $rest_client->decode_and_validate_response( $rest_request['decoded_body'], $secretsha256 );
		if ( is_wp_error( $validated ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', 'REST validation error: ' . $validated->get_error_message() );
			}
			wc_add_notice( __( 'Could not generate the PayGold link. Please try again.', 'woocommerce-redsys' ), 'error' );
			return array(
				'result'   => 'failure',
				'redirect' => '',
			);
		}

		$rest_params   = isset( $validated['params'] ) ? $validated['params'] : array();
		$codigo        = isset( $rest_params['Ds_Response'] ) ? (int) $rest_params['Ds_Response'] : null;
		$redsys_order  = isset( $rest_params['Ds_Order'] ) ? $rest_params['Ds_Order'] : '';
		$terminal      = isset( $rest_params['Ds_Terminal'] ) ? $rest_params['Ds_Terminal'] : '';
		$currency_code = isset( $rest_params['Ds_Currency'] ) ? $rest_params['Ds_Currency'] : '';
		$response      = $codigo;
		$urlpago2fases = isset( $rest_params['Ds_UrlPago2Fases'] ) ? $rest_params['Ds_UrlPago2Fases'] : '';

		if ( ! empty( $urlpago2fases ) ) {
			WCRed()->set_order_paygold_link( $order_id, $urlpago2fases );
		}

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', 'REST Response params: ' . print_r( $rest_params, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'paygold', '$codigo: ' . $codigo );
			WCRed()->log( 'paygold', '$redsys_order: ' . $redsys_order );
			WCRed()->log( 'paygold', '$terminal: ' . $terminal );
			WCRed()->log( 'paygold', '$response: ' . $response );
			WCRed()->log( 'paygold', '$urlpago2fases: ' . $urlpago2fases );
		}

		// Código 9998 = "Operación en proceso de solicitud de datos de tarjeta" (enlace generado correctamente)
		if ( 9998 === (int) $response && ! empty( $urlpago2fases ) ) {
			// Set order to on-hold (like BACS) so Pay/Cancel buttons are not shown.
			$order->update_status( 'on-hold', __( 'Awaiting PayGold payment. Payment link sent.', 'woocommerce-redsys' ) );
			// Reduce stock levels immediately to prevent double-selling.
			wc_reduce_stock_levels( $order_id );
			// Schedule auto-cancellation when the PayGold link expires.
			$cancel_minutes = absint( $expiration );
			if ( $cancel_minutes > 0 ) {
				wp_schedule_single_event( time() + ( $cancel_minutes * 60 ), 'redsys_cancel_expired_paygold_order', array( $order_id ) );
			}
			return array(
				'result'   => 'success',
				'redirect' => $url_ok,
			);
		} else {
			$error = WCRed()->get_error_by_code( $codigo );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', 'There was an error, and the error is: ' . $error );
			}
			wc_add_notice( 'We are having trouble sending the link, please try again. The error was: ' . $error, 'error' );
			return array(
				'result'   => 'failure',
				'redirect' => '',
			);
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
			WCRed()->log( 'paygold', 'HTTP Notification received 1: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}
		$usesecretsha256 = $this->secretsha256;
		if ( $usesecretsha256 ) {
			$version          = sanitize_text_field( wp_unslash( $_POST['Ds_SignatureVersion'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$data             = sanitize_text_field( wp_unslash( $_POST['Ds_MerchantParameters'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$remote_sign      = sanitize_text_field( wp_unslash( $_POST['Ds_Signature'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$mi_obj           = new WooRedsysAPI();
			$decodec          = $mi_obj->decode_merchant_parameters( $data );
			$order_id         = $mi_obj->get_parameter( 'Ds_Order' );
			$ds_merchant_code = $mi_obj->get_parameter( 'Ds_MerchantCode' );
			$ds_merchant_iden = $mi_obj->get_parameter( 'Ds_Merchant_Identifier' );
			if ( $ds_merchant_iden ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', 'Is add Method' );
				}
				return true;
			}
			$secretsha256      = WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_title( $order_id ) );
			$order1            = $order_id;
			$order2            = WCRed()->clean_order_number( $order1 );
			$secretsha256_meta = WCRed()->get_order_meta( $order2, '_redsys_secretsha256', true );

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', 'Signature from Redsys: ' . $remote_sign );
				WCRed()->log( 'paygold', 'Name transient remote: redsys_signature_' . sanitize_title( $order_id ) );
				WCRed()->log( 'paygold', 'Secret SHA256 transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
				WCRed()->log( 'paygold', ' ' );
			}

			if ( 'yes' === $this->debug ) {
				$order_id = $mi_obj->get_parameter( 'Ds_Order' );
				WCRed()->log( 'paygold', 'Order ID: ' . $order_id );
			}
			$order           = WCRed()->get_order( $order2 );
			$user_id         = $order->get_customer_id();
			$usesecretsha256 = $this->get_redsys_sha256( $user_id );
			if ( empty( $secretsha256 ) && ! $secretsha256_meta ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', 'Using $usesecretsha256 Settings' );
					WCRed()->log( 'paygold', 'Secret SHA256 Settings: ' . WCRed()->mask_secret( $usesecretsha256 ) );
					WCRed()->log( 'paygold', ' ' );
				}
				$usesecretsha256 = $usesecretsha256;
			} elseif ( $secretsha256_meta ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', 'Using $secretsha256_meta Meta' );
					WCRed()->log( 'paygold', 'Secret SHA256 Meta: ' . WCRed()->mask_secret( $secretsha256_meta ) );
					WCRed()->log( 'paygold', ' ' );
				}
				$usesecretsha256 = $secretsha256_meta;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', 'Using $secretsha256 Transcient' );
					WCRed()->log( 'paygold', 'Secret SHA256 Transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
					WCRed()->log( 'paygold', ' ' );
				}
				$usesecretsha256 = $secretsha256;
			}
			$localsecret = $mi_obj->create_merchant_signature_notif( $usesecretsha256, $data );
			if ( $mi_obj->verify_signature_notif( $data, $remote_sign, $usesecretsha256 ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', 'Received valid notification from Servired/RedSys' );
					WCRed()->log( 'paygold', $data );
				}
				return true;
			} else {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', 'Received INVALID notification from Servired/RedSys' );
				}
				WCRed()->delete_redsys_transient( 'redsys_signature_' . sanitize_title( $order_id ) );
				return false;
			}
		} else {
			$version           = sanitize_text_field( wp_unslash( $_POST['Ds_SignatureVersion'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$data              = sanitize_text_field( wp_unslash( $_POST['Ds_MerchantParameters'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$remote_sign       = sanitize_text_field( wp_unslash( $_POST['Ds_Signature'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$mi_obj            = new WooRedsysAPI();
			$decodec           = $mi_obj->decode_merchant_parameters( $data );
			$order_id          = $mi_obj->get_parameter( 'Ds_Order' );
			$ds_merchant_code  = $mi_obj->get_parameter( 'Ds_MerchantCode' );
			$secretsha256      = WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_title( $order_id ) );
			$order1            = $order_id;
			$order2            = WCRed()->clean_order_number( $order1 );
			$secretsha256_meta = WCRed()->get_order_meta( $order2, '_redsys_secretsha256', true );
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', 'HTTP Notification received 2: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			// SECURITY (signature bypass fix): without a configured SHA-256 secret the
			// notification HMAC cannot be verified. The previous code trusted the public
			// Ds_MerchantCode (FUC) alone, letting an anonymous request forge a paid
			// notification. Fail closed instead.
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', 'check_ipn_request_is_valid: rejected, no SHA-256 secret configured (merchant-code-only trust removed).' );
			}
			return false;
		}
	}

	/**
	 * Check for Paygold HTTP Notification
	 *
	 * @return void
	 */
	public function check_ipn_response() {
		@ob_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		if ( ! isset( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_die( esc_html( 'There is nothing to see here, do not access this page directly (Paygold)' ), '', array( 'response' => 400 ) );
		}

		$_POST = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $this->check_ipn_request_is_valid() ) {
			header( 'HTTP/1.1 200 OK' );
			do_action( 'valid_' . $this->id . '_standard_ipn_request', $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} else {
			wp_die( 'There is nothing to see here, do not access this page directly (PayGold)' );
		}
	}
	/**
	 * Package: WooCommerce Redsys Gateway
	 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
	 * Copyright: (C) 2013 - 2025 José Conti
	 */
	/**
	 * Successful Payment!
	 *
	 * @param array $params wp_post.
	 */
	public function successful_request( $params = null ) {

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', '/****************************/' );
			WCRed()->log( 'paygold', '      successful_request      ' );
			WCRed()->log( 'paygold', '/****************************/' );
			WCRed()->log( 'paygold', ' ' );
		}

		if ( is_null( $params ) ) {
			$params = stripslashes_deep( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$version     = sanitize_text_field( wp_unslash( $params['Ds_SignatureVersion'] ?? '' ) );
		$data        = sanitize_text_field( wp_unslash( $params['Ds_MerchantParameters'] ?? '' ) );
		$remote_sign = sanitize_text_field( wp_unslash( $params['Ds_Signature'] ?? '' ) );

		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', '$version: ' . $version );
			WCRed()->log( 'paygold', '$data: ' . $data );
			WCRed()->log( 'paygold', '$remote_sign: ' . $remote_sign );
			WCRed()->log( 'paygold', ' ' );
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
				WCRed()->log( 'paygold', 'Signature verification failed in successful_request. Local: ' . $localsecret . ' Remote: ' . $remote_sign );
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
		$card_txnid        = $mi_obj->get_parameter( 'Ds_Merchant_Cof_Txnid' );
		$dscargtype        = $mi_obj->get_parameter( 'Ds_Card_Type' );
		$expiry_date       = $mi_obj->get_parameter( 'Ds_ExpiryDate' );
		$dserrorcode       = $mi_obj->get_parameter( 'Ds_ErrorCode' );
		$dpaymethod        = $mi_obj->get_parameter( 'Ds_PayMethod' ); // D o R, D: Domiciliacion, R: Transferencia. Si se paga por Iupay o TC, no se utiliza.
		$response          = intval( $response );
		$secretsha256      = WCRed()->get_redsys_transient( 'redsys_signature_' . sanitize_title( $ordermi ) );
		$order1            = $ordermi;
		if ( ! $dsmerchantidenti ) {
			$order2 = WCRed()->clean_order_number( $order1 );
			$order  = WCRed()->get_order( (int) $order2 );
			if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
				WCRed()->log( 'paygold', 'successful_request: order not found. Ds_Order=' . ( isset( $ordermi ) ? $ordermi : '(empty)' ) . ', resolved_id=' . ( isset( $order2 ) ? $order2 : '(empty)' ) . ', remote_ip=' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '(unknown)' ) );
				header( 'HTTP/1.1 200 OK' );
				return;
			}
		}
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', 'SHA256 Settings: ' . WCRed()->mask_secret( $usesecretsha256 ) );
			WCRed()->log( 'paygold', 'SHA256 Transcient: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( 'paygold', 'decode_merchant_parameters: ' . $decodedata );
			WCRed()->log( 'paygold', 'create_merchant_signature_notif: ' . $localsecret );
			WCRed()->log( 'paygold', 'Ds_Amount: ' . $total );
			WCRed()->log( 'paygold', 'Ds_Order: ' . $ordermi );
			WCRed()->log( 'paygold', 'Ds_MerchantCode: ' . $dscode );
			WCRed()->log( 'paygold', 'Ds_Currency: ' . $currency_code );
			WCRed()->log( 'paygold', 'Ds_Response: ' . $response );
			WCRed()->log( 'paygold', 'Ds_AuthorisationCode: ' . $id_trans );
			WCRed()->log( 'paygold', 'Ds_Date: ' . $dsdate );
			WCRed()->log( 'paygold', 'Ds_Hour: ' . $dshour );
			WCRed()->log( 'paygold', 'Ds_Terminal: ' . $dstermnal );
			WCRed()->log( 'paygold', 'Ds_MerchantData: ' . $dsmerchandata );
			WCRed()->log( 'paygold', 'Ds_SecurePayment: ' . $dssucurepayment );
			WCRed()->log( 'paygold', 'Ds_Card_Country: ' . $dscardcountry );
			WCRed()->log( 'paygold', 'Ds_ConsumerLanguage: ' . $dsconsumercountry );
			WCRed()->log( 'paygold', 'Ds_Card_Type: ' . $dscargtype );
			WCRed()->log( 'paygold', 'Ds_TransactionType: ' . $dstransactiontype );
			WCRed()->log( 'paygold', 'Ds_Merchant_Identifiers_Amount: ' . $response );
			WCRed()->log( 'paygold', 'Ds_Merchant_Identifier: ' . $dsmerchantidenti );
			WCRed()->log( 'paygold', 'Ds_Card_Brand: ' . $dscardbrand );
			WCRed()->log( 'paygold', 'Ds_MerchantData: ' . $dsmechandata );
			WCRed()->log( 'paygold', 'Ds_Merchant_Cof_Txnid: ' . $card_txnid );
			WCRed()->log( 'paygold', 'Ds_ErrorCode: ' . $dserrorcode );
			WCRed()->log( 'paygold', 'Ds_PayMethod: ' . $dpaymethod );
		}

		if ( $dsmerchantidenti ) {
			$token_type = WCRed()->get_redsys_transient( $ordermi . '_add_method_type_subcription' );
			$user_id    = WCRed()->get_redsys_transient( $ordermi . '_user_id_token' );
			$dscargtype = $mi_obj->get_parameter( 'Ds_Card_Type' );
			if ( ! empty( $expiry_date ) ) {
				$dsexpiryyear  = '20' . substr( $expiry_date, 0, 2 );
				$dsexpirymonth = substr( $expiry_date, -2 );
			} else {
				$dsexpiryyear  = '99';
				$dsexpirymonth = '12';
			}

			if ( ! empty( $dscardnumber4 ) ) {
				$dscardnumber4 = WCRed()->get_last_four( $dscardnumber4 );
			} else {
				$dscardnumber4 = '0000';
			}

			$token = new WC_Payment_Token_CC();
			$token->set_token( $dsmerchantidenti );
			$token->set_gateway_id( 'redsys' );
			$token->set_user_id( $user_id );
			$token->set_card_type( WCRed()->get_card_brand( $dscardbrand ) );
			$token->set_last4( $dscardnumber4 );
			$token->set_expiry_month( $dsexpirymonth );
			$token->set_expiry_year( $dsexpiryyear );
			$token->set_default( true );
			$token->save();
			$token_id = $token->get_id();
			WCRed()->set_txnid( $token_id, $card_txnid );
			WCRed()->set_token_type( $token_id, $token_type );
			exit();
		}

		// refund.

		if ( '3' === $dstransactiontype ) {
			if ( 900 === $response ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', 'Response 900 (refund)' );
				}
				WCRed()->set_redsys_transient( $order->get_id() . '_redsys_refund', 'yes' );

				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', 'WCRed()->update_order_meta to "refund yes"' );
				}
				$status = $order->get_status();
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', 'New Status in request: ' . $status );
				}
				$order->add_order_note( __( 'Order Payment refunded by Redsys', 'woocommerce-redsys' ) );
				return;
			}
			$order->add_order_note( __( 'There was an error refunding', 'woocommerce-redsys' ) );
			exit;
		}

		$response = intval( $response );

		// Reject payment if the order was already cancelled (e.g. admin cancelled it or link expired).
		if ( $order && 'cancelled' === $order->get_status() ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', 'Order #' . $order->get_id() . ' is already cancelled. Payment notification ignored.' );
			}
			$order->add_order_note( __( 'PayGold payment notification received, but the order was already cancelled. If the customer was charged, a manual refund may be required.', 'woocommerce-redsys' ) );
			exit;
		}

		if ( $response <= 99 ) {
			// authorized.
			$order_total_compare = number_format( $order->get_total(), 2, '', '' );
			// remove 0 from bigining.
			$order_total_compare = ltrim( $order_total_compare, '0' );
			$total               = ltrim( $total, '0' );
			if ( $order_total_compare !== $total ) {
				// amount does not match.
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', 'Payment error: Amounts do not match (order: ' . $order_total_compare . ' - received: ' . $total . ')' );
				}
				// Put this order on-hold for manual checking.
				/* translators: order an received are the amount */
				$order->update_status( 'on-hold', sprintf( __( 'Validation error: Order vs. Notification amounts do not match (order: %1$s - received: %2&s).', 'woocommerce-redsys' ), $order_total_compare, $total ) );
				exit;
			}
			$authorisation_code = $id_trans;
			$data               = array();

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '/****************************/' );
				WCRed()->log( 'paygold', '      Saving Order Meta       ' );
				WCRed()->log( 'paygold', '/****************************/' );
				WCRed()->log( 'paygold', ' ' );
			}
			if ( ! empty( $order1 ) ) {
				$data['_payment_order_number_redsys'] = $order1;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_payment_order_number_redsys saved: ' . $order1 );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '_payment_order_number_redsys NOT SAVED!!!' );
				WCRed()->log( 'paygold', ' ' );
			}
			if ( ! empty( $dsdate ) ) {
				$data['_payment_date_redsys'] = $dsdate;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_payment_date_redsys saved: ' . $dsdate );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '_payment_date_redsys NOT SAVED!!!' );
				WCRed()->log( 'paygold', ' ' );
			}
			if ( ! empty( $dsdate ) ) {
				$data['_payment_terminal_redsys'] = $dstermnal;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_payment_terminal_redsys saved: ' . $dstermnal );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '_payment_terminal_redsys NOT SAVED!!!' );
				WCRed()->log( 'paygold', ' ' );
			}
			if ( ! empty( $dshour ) ) {
				$data['_payment_hour_redsys'] = $dshour;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_payment_hour_redsys saved: ' . $dshour );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '_payment_hour_redsys NOT SAVED!!!' );
				WCRed()->log( 'paygold', ' ' );
			}
			if ( ! empty( $id_trans ) ) {
				$data['_authorisation_code_redsys'] = $authorisation_code;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_authorisation_code_redsys saved: ' . $authorisation_code );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '_authorisation_code_redsys NOT SAVED!!!' );
				WCRed()->log( 'paygold', ' ' );
			}
			if ( ! empty( $currency_code ) ) {
				$data['_corruncy_code_redsys'] = $currency_code;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_corruncy_code_redsys saved: ' . $currency_code );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '_corruncy_code_redsys NOT SAVED!!!' );
				WCRed()->log( 'paygold', ' ' );
			}
			if ( ! empty( $dscardcountry ) ) {
				$data['_card_country_redsys'] = $dscardcountry;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_card_country_redsys saved: ' . $dscardcountry );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '_card_country_redsys NOT SAVED!!!' );
				WCRed()->log( 'paygold', ' ' );
			}
			// This meta is essential for later use.
			if ( ! empty( $secretsha256 ) ) {
				$data['_redsys_secretsha256'] = $secretsha256;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_redsys_secretsha256 saved: ' . WCRed()->mask_secret( $secretsha256 ) );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '_redsys_secretsha256 NOT SAVED!!!' );
				WCRed()->log( 'paygold', ' ' );
			}
			if ( ! empty( $dscode ) ) {
				$data['_order_fuc_redsys'] = $dscode;
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', '_order_fuc_redsys saved: ' . $dscode );
				}
			} elseif ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', '_order_fuc_redsys NOT SAVED!!!' );
			}
			WCRed()->update_order_meta( $order->get_id(), $data );
			// Payment completed.
			$order->add_order_note( __( 'HTTP Notification received - payment completed', 'woocommerce-redsys' ) );
			$order->add_order_note( __( 'Authorization code: ', 'woocommerce-redsys' ) . $authorisation_code );
			$order->payment_complete();

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', 'Payment complete.' );
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '/******************************************/' );
				WCRed()->log( 'paygold', '  The final has come, this story has ended  ' );
				WCRed()->log( 'paygold', '/******************************************/' );
				WCRed()->log( 'paygold', ' ' );
			}
			do_action( 'paygold_post_payment_complete', $order->get_id() );
		} else {
			$ds_response_value = WCRed()->get_error( $response );
			$ds_error_value    = WCRed()->get_error( $dserrorcode );

			if ( $ds_response_value ) {
				$order->add_order_note( __( 'Order cancelled by Redsys: ', 'woocommerce-redsys' ) . $ds_response_value );
				WCRed()->update_order_meta( $order->get_id(), '_redsys_error_payment_ds_response_value', $ds_response_value );
			}

			if ( $ds_error_value ) {
				$order->add_order_note( __( 'Order cancelled by Redsys: ', 'woocommerce-redsys' ) . $ds_error_value );
				WCRed()->update_order_meta( $order->get_id(), '_redsys_error_payment_ds_response_value', $ds_error_value );
			}
			if ( 'yes' === $this->debug ) {
				if ( $ds_response_value ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', $ds_response_value );
				}
				if ( $ds_error_value ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', $ds_error_value );
				}
				WCRed()->log( 'paygold', ' ' );
				WCRed()->log( 'paygold', '/******************************************/' );
				WCRed()->log( 'paygold', '  The final has come, this story has ended  ' );
				WCRed()->log( 'paygold', '/******************************************/' );
				WCRed()->log( 'paygold', ' ' );
			}
			// Order cancelled.
			$order->update_status( 'cancelled', __( 'Order cancelled by Redsys PayGold', 'woocommerce-redsys' ) );
			$order->add_order_note( __( 'Order cancelled by Redsys PayGold', 'woocommerce-redsys' ) );
			WC()->cart->empty_cart();
			if ( ! $ds_response_value ) {
				$ds_response_value = '';
			}
			if ( ! $ds_error_value ) {
				$ds_error_value = '';
			}
			$error = $ds_response_value . ' ' . $ds_error_value;
			do_action( 'paygold_post_payment_error', $order->get_id(), $error );
		}
	}
	/**
	 * Process a refund if supported
	 *
	 * @param int    $order_id Order ID.
	 * @param float  $amount Refund amount.
	 * @param string $reason Refund reason.
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		// Do your refund here. Refund $amount for the order with ID $order_id _transaction_id.
		set_time_limit( 0 );
		$order = wc_get_order( $order_id );

		$transaction_id = WCRed()->get_redsys_order_number( $order_id );
		if ( 'yes' === $this->debug ) {
			WCRed()->log( 'paygold', __( '$order_id#: ', 'woocommerce-redsys' ) . $transaction_id );
		}
		if ( ! $amount ) {
			$order_total_sign = WCRed()->redsys_amount_format( $order->get_total() );
		} else {
			$order_total_sign = number_format( $amount, 2, '', '' );
		}

		if ( ! empty( $transaction_id ) ) {
			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'paygold', __( 'check_redsys_refund Asking for order #: ', 'woocommerce-redsys' ) . $order_id );
			}

			$refund_asked = WCRed()->ask_for_refund( $order_id, $transaction_id, $order_total_sign, $this->id );

			if ( is_wp_error( $refund_asked ) ) {
				if ( 'yes' === $this->debug ) {
					WCRed()->log( 'paygold', __( 'Refund Failed: ', 'woocommerce-redsys' ) . $refund_asked->get_error_message() );
				}
				return new WP_Error( 'error', $refund_asked->get_error_message() );
			}
			if ( $refund_asked ) {
				WCRed()->delete_redsys_transient( $order->get_id() . '_redsys_refund' );
				return true;
			}
		} else {
			if ( 'yes' === $this->debug && $result ) {
				WCRed()->log( 'paygold', __( 'Refund Failed: No transaction ID', 'woocommerce-redsys' ) );
			}
			return new WP_Error( 'error', __( 'Refund Failed: No transaction ID', 'woocommerce-redsys' ) );
		}
	}
	/**
	 * Add Bulk Actions
	 *
	 * @param array $bulk_actions Array of actions.
	 */
	public static function add_bulk_actions( $bulk_actions ) {

		if ( WCRed()->is_gateway_enabled( 'paygold' ) && 'yes' === WCRed()->get_redsys_option( 'bulkactions', 'paygold' ) ) {
			$bulk_actions['paygold_send_paygold_email_subscription_token'] = __( 'Subscription Token Send Pay Gold email', 'woocommerce-redsys' );
			$bulk_actions['paygold_send_paygold_email_oneclic_token']      = __( '1clic Token Send Pay Gold email', 'woocommerce-redsys' );
		}
		return $bulk_actions;
	}
	/**
	 * Bulk Actions Handler
	 *
	 * @param string $redirect_to Redirect URL.
	 * @param string $doaction Action.
	 * @param array  $user_ids Array of user IDs.
	 */
	public static function paygold_bulk_actions_handler( $redirect_to, $doaction, $user_ids ) {

		$class_redsys = new WC_Gateway_Paygold_Redsys();

		if ( 'yes' === $class_redsys->debug ) {
			WCRed()->log( 'paygold', ' ' );
			WCRed()->log( 'paygold', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
			WCRed()->log( 'paygold', '     paygold_bulk_actions_handler   ' );
			WCRed()->log( 'paygold', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
			WCRed()->log( 'paygold', '$redirect_to = ' . $redirect_to );
			WCRed()->log( 'paygold', '$doaction = ' . $doaction );
			WCRed()->log( 'paygold', '$user_ids = ' . print_r( $user_ids, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			WCRed()->log( 'paygold', '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!' );
		}

		if ( 'paygold_send_paygold_email_subscription_token' === $doaction ) {
			// Enviar enlace Paygol para conseguir Token Suscripción.
			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'paygold', __( 'Doing Bulk Actions: paygold_send_paygold_email_subscription_token', 'woocommerce-redsys' ) );
			}
			foreach ( $user_ids as $user_id ) {
				$user_info   = get_userdata( $user_id );
				$user_email  = $user_info->user_email;
				$description = '';
				$data        = array(
					'user_id'     => $user_id,
					'token_type'  => 'R',
					'send_type'   => 'email',
					'send_to'     => $user_email,
					'description' => $description,
				);
				$result      = WCRed()->send_paygold_link( false, $data );
				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', '/******************************************/' );
					WCRed()->log( 'paygold', '  Result for user ID ' . $user_id . ' > ' . $result );
					WCRed()->log( 'paygold', '/******************************************/' );
					WCRed()->log( 'paygold', ' ' );
				}
			}
			$redirect_to = add_query_arg( 'paygold_send_paygold_email_subscription_token', count( $user_ids ), $redirect_to );
			return $redirect_to;
		}

		if ( 'paygold_send_paygold_email_oneclic_token' === $doaction ) {
			// Enviar enlace Paygol para conseguir Token 1clic.
			if ( 'yes' === $class_redsys->debug ) {
				WCRed()->log( 'paygold', __( 'Doing Bulk Actions: paygold_send_paygold_email_oneclic_token', 'woocommerce-redsys' ) );
			}
			foreach ( $user_ids as $user_id ) {
				$user_info   = get_userdata( $user_id );
				$user_email  = $user_info->user_email;
				$description = '';
				$data        = array(
					'user_id'     => $user_id,
					'token_type'  => 'C',
					'send_type'   => 'email',
					'send_to'     => $user_email,
					'description' => $description,
				);
				$result      = WCRed()->send_paygold_link( false, $data );
				if ( 'yes' === $class_redsys->debug ) {
					WCRed()->log( 'paygold', ' ' );
					WCRed()->log( 'paygold', '/******************************************/' );
					WCRed()->log( 'paygold', '  Result for user ID ' . $user_id . ' > ' . $result );
					WCRed()->log( 'paygold', '/******************************************/' );
					WCRed()->log( 'paygold', ' ' );
				}
			}
			$redirect_to = add_query_arg( 'paygold_send_paygold_email_oneclic_token', count( $user_ids ), $redirect_to );
			return $redirect_to;
		}
	}
	/**
	 * Check if user can show payment method.
	 *
	 * @param  int $userid User ID.
	 * @return bool
	 */
	public function check_user_show_payment_method( $userid = false ) {

		$test_mode  = $this->testmode;
		$selections = (array) WCRed()->get_redsys_option( 'testshowgateway', 'paygold' );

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
	 * Show payment method.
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
		return array();
	}
}
/**
 * Add the gateway to woocommerce.
 *
 * @param array $methods Payment methods.
 */
function woocommerce_add_gateway_paygold_redsys( $methods ) { // phpcs:ignore Universal.Files.SeparateFunctionsFromOO.Mixed
		$methods[] = 'WC_Gateway_Paygold_Redsys';
		return $methods;
}
add_filter( 'woocommerce_payment_gateways', 'woocommerce_add_gateway_paygold_redsys' );
