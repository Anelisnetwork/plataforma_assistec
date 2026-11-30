<?php
/**
 * Bizum Payments Blocks integration
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use Automattic\WooCommerce\StoreApi\StoreApi;
use Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;

/**
 * Payments Method Blocks integration
 *
 * @since 1.0.3
 */
final class WC_Gateway_Bizumcheckout_Support extends AbstractPaymentMethodType {

	/**
	 * Checkout extensions namespace.
	 *
	 * @var string
	 */
	const EXTENSION_NAMESPACE = 'woocommerce-gateway-redsys';

	/**
	 * Bizum phone key used in the checkout extension.
	 *
	 * @var string
	 */
	const EXTENSION_FIELD_KEY = 'bizum_phone';

	/**
	 * Phone prefix key.
	 *
	 * @var string
	 */
	const EXTENSION_FIELD_PREFIX = 'bizum_phone_prefix';

	/**
	 * Phone number key.
	 *
	 * @var string
	 */
	const EXTENSION_FIELD_NUMBER = 'bizum_phone_number';

	/**
	 * One click opt-in key.
	 *
	 * @var string
	 */
	const ONE_CLICK_OPT_IN_FIELD = 'bizum_one_click_opt_in';

	/**
	 * Meta key where we store the phone number.
	 *
	 * @var string
	 */
	const META_KEY = '_bizum_phone';

	/**
	 * The gateway instance.
	 *
	 * @var WC_Gateway_Bizumcheckout_Redsys
	 */
	private $gateway;

	/**
	 * Whether one-click Bizum is enabled.
	 *
	 * @var bool
	 */
	private $one_click_enabled = false;

	/**
	 * Cached phone prefixes list.
	 *
	 * @var array|null
	 */
	private $phone_prefixes = null;

	/**
	 * Payment method name/id/slug.
	 *
	 * @var string
	 */
	protected $name = 'bizumcheckout';

	/**
	 * Initializes the payment method type.
	 */
	public function initialize() {
		$this->settings          = get_option( 'woocommerce_bizumcheckout_settings', array() );
		$this->one_click_enabled = 'yes' === WCRed()->get_redsys_option( 'enable_bizum_one_click', 'bizumcheckout' );
		$this->register_store_api_schema();
		add_filter( 'woocommerce_blocks_checkout_registration', array( $this, 'register_checkout_extension_namespace' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'sync_bizum_phone_during_checkout' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'sync_bizum_phone_after_checkout' ), 10, 3 );
	}

	/**
	 * Returns if this payment method should be active. If false, the scripts will not be enqueued.
	 *
	 * @return boolean
	 */
	public function is_active() {
		return WCRed()->is_gateway_enabled( 'bizumcheckout' );
	}

	/**
	 * Register plugin namespace so the Checkout Block allows our extension data.
	 *
	 * @param array $extensions Registered namespaces.
	 *
	 * @return array
	 */
	public function register_checkout_extension_namespace( $extensions ) {
		if ( ! in_array( self::EXTENSION_NAMESPACE, $extensions, true ) ) {
			$extensions[] = self::EXTENSION_NAMESPACE;
		}

		return $extensions;
	}

	/**
	 * Register schema for the checkout extension namespace so data is exposed through Store API.
	 */
	private function register_store_api_schema() {
		if ( ! class_exists( StoreApi::class ) ) {
			return;
		}

		$extend_schema = StoreApi::container()->get( ExtendSchema::class );
		if ( ! $extend_schema ) {
			return;
		}

		$extend_schema->register_endpoint_data(
			array(
				'endpoint'        => CheckoutSchema::IDENTIFIER,
				'namespace'       => self::EXTENSION_NAMESPACE,
				'schema_callback' => array( $this, 'get_extension_schema' ),
			)
		);
	}

	/**
	 * Schema definition for the namespace exposed to the Store API.
	 *
	 * @return array
	 */
	public function get_extension_schema() {
		return array(
			self::EXTENSION_FIELD_KEY    => array(
				'type'        => array( 'string', 'null' ),
				'description' => __( 'Bizum phone number provided during checkout.', 'woocommerce-redsys' ),
				'arg_options' => array(),
				'context'     => array(),
			),
			self::EXTENSION_FIELD_PREFIX => array(
				'type'        => array( 'string', 'null' ),
				'description' => __( 'Selected phone prefix during checkout.', 'woocommerce-redsys' ),
				'arg_options' => array(),
				'context'     => array(),
			),
			self::EXTENSION_FIELD_NUMBER => array(
				'type'        => array( 'string', 'null' ),
				'description' => __( 'Phone number digits provided during checkout.', 'woocommerce-redsys' ),
				'arg_options' => array(),
				'context'     => array(),
			),
			self::ONE_CLICK_OPT_IN_FIELD => array(
				'type'        => array( 'boolean', 'null' ),
				'description' => __( 'Customer preference for saving the Bizum phone for one-click payments.', 'woocommerce-redsys' ),
				'arg_options' => array(),
				'context'     => array(),
			),
		);
	}

	/**
	 * Persist the Bizum phone while the draft order is being updated.
	 *
	 * @param WC_Order        $order   Draft order instance.
	 * @param WP_REST_Request $request The current Store API request.
	 */
	public function sync_bizum_phone_during_checkout( $order, $request ) {
		$this->maybe_store_bizum_phone( $order, $request, true );
	}

	/**
	 * Ensure the Bizum phone meta exists once the checkout is processed.
	 *
	 * @param WC_Order             $order   Order instance.
	 * @param WP_REST_Request|null $request Request containing extension data.
	 * @param bool|null            $creating Whether the order was newly created.
	 */
	public function sync_bizum_phone_after_checkout( $order, $request = null, $creating = null ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.UnusedVariable
		$this->maybe_store_bizum_phone( $order, $request, true );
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
			'wc-bizumcheckout-payments-blocks',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-bizumcheckout-payments-blocks', 'woocommerce-redsys', REDSYS_PLUGIN_PATH_P . 'languages/' );
		}

		return array( 'wc-bizumcheckout-payments-blocks' );
	}

	/**
	 * Returns an array of key=>value pairs of data made available to the payment methods script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		if ( ! empty( WCRed()->get_redsys_option( 'logo', 'bizumcheckout' ) ) ) {
			$logo_url = WCRed()->get_redsys_option( 'logo', 'bizumcheckout' );
			$icon     = apply_filters( 'woocommerce_bizumcheckout_icon', $logo_url );
		} else {
			$icon = apply_filters( 'woocommerce_bizumcheckout_icon', REDSYS_PLUGIN_URL_P . 'assets/images/bizumblock.svg' );
		}
		if ( '' === $icon ) {
			$icon = false;
		}
		$user_id          = get_current_user_id();
		$allow_one_click  = $user_id && $this->one_click_enabled && is_user_logged_in();
		$user_phone_parts = $this->get_user_phone_parts();
		$phone_prefixes   = array_values( $this->get_phone_prefixes() );
		$default_prefix   = $this->get_default_phone_prefix();
		$saved_prefix     = $allow_one_click ? $user_phone_parts['prefix'] : $default_prefix;
		$saved_number     = $allow_one_click ? $user_phone_parts['number'] : '';
		return array(
			'enabled'             => $this->is_active(),
			'title'               => WCRed()->get_redsys_option( 'title', 'bizumcheckout' ),
			'description'         => WCRed()->get_redsys_option( 'description', 'bizumcheckout' ),
			'logodisplayoption'   => get_option( 'redsys_logo_display_option', 'right' ),
			'icon'                => $icon,
			'supports'            => array(
				'products',
				'refunds',
			),
			'savedPhone'          => ( $allow_one_click && $saved_number ) ? $saved_prefix . $saved_number : '',
			'savedPhonePrefix'    => $saved_prefix,
			'savedPhoneNumber'    => $saved_number,
			'phonePrefixes'       => $phone_prefixes,
			'defaultPrefix'       => $default_prefix,
			'allowOneClick'       => $allow_one_click,
			'payment_method_data' => array(), // 👈 Añadir esta línea para evitar errores
		);
	}

	/**
	 * Store the Bizum phone meta when present in the current request.
	 *
	 * @param WC_Order             $order        The order being updated.
	 * @param WP_REST_Request|null $request      Store API request.
	 * @param bool                 $should_save  Whether the order should be saved immediately.
	 */
	private function maybe_store_bizum_phone( $order, $request, $should_save = false ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$phone = $this->get_bizum_phone_from_request( $request );
		if ( empty( $phone['number'] ) ) {
			return;
		}

		$order->update_meta_data( self::META_KEY, $phone['full'] );
		if ( class_exists( 'WC_Gateway_Bizum_Checkout_Redsys' ) ) {
			$order->update_meta_data( WC_Gateway_Bizum_Checkout_Redsys::PHONE_PREFIX_META, $phone['prefix'] );
			$order->update_meta_data( WC_Gateway_Bizum_Checkout_Redsys::PHONE_NUMBER_META, $phone['number'] );
		}

		if ( class_exists( 'WC_Gateway_Bizum_Checkout_Redsys' ) && $this->should_save_bizum_phone_for_user( $order, $request ) ) {
			$user_id = $order->get_customer_id();
			if ( $user_id ) {
				update_user_meta(
					$user_id,
					WC_Gateway_Bizum_Checkout_Redsys::ONE_CLICK_USER_META,
					array(
						'prefix' => $phone['prefix'],
						'number' => $phone['number'],
					)
				);
			}
		}

		if ( $should_save ) {
			$order->save();
		}
	}

	/**
	 * Extract the Bizum phone value from the Store API request.
	 *
	 * @param WP_REST_Request|array|null $request Store API request or request data.
	 *
	 * @return string
	 */
	private function get_bizum_phone_from_request( $request ) {
		if ( $request instanceof WP_REST_Request ) {
			$extensions = $request->get_param( 'extensions' );
		} elseif ( is_array( $request ) ) {
			$extensions = isset( $request['extensions'] ) ? $request['extensions'] : array();
		} else {
			return '';
		}

		$prefix = isset( $extensions[ self::EXTENSION_NAMESPACE ][ self::EXTENSION_FIELD_PREFIX ] ) ? $extensions[ self::EXTENSION_NAMESPACE ][ self::EXTENSION_FIELD_PREFIX ] : '';
		$number = isset( $extensions[ self::EXTENSION_NAMESPACE ][ self::EXTENSION_FIELD_NUMBER ] ) ? $extensions[ self::EXTENSION_NAMESPACE ][ self::EXTENSION_FIELD_NUMBER ] : '';

		$prefix = $this->sanitize_phone_prefix( $prefix );
		$number = $this->sanitize_phone_number_input( $number );

		if ( '' === $number ) {
			return array(
				'prefix' => '',
				'number' => '',
				'full'   => '',
			);
		}

		return array(
			'prefix' => $prefix,
			'number' => $number,
			'full'   => $prefix . $number,
		);
	}

	/**
	 * Determine whether the customer opted to save the Bizum phone.
	 *
	 * @param WP_REST_Request|array|null $request Store API request.
	 *
	 * @return bool
	 */
	private function get_bizum_one_click_opt_in_from_request( $request ) {
		if ( $request instanceof WP_REST_Request ) {
			$extensions = $request->get_param( 'extensions' );
		} elseif ( is_array( $request ) ) {
			$extensions = isset( $request['extensions'] ) ? $request['extensions'] : array();
		} else {
			return false;
		}

		if ( ! isset( $extensions[ self::EXTENSION_NAMESPACE ][ self::ONE_CLICK_OPT_IN_FIELD ] ) ) {
			return false;
		}

		$raw_value = $extensions[ self::EXTENSION_NAMESPACE ][ self::ONE_CLICK_OPT_IN_FIELD ];

		if ( is_bool( $raw_value ) ) {
			return $raw_value;
		}

		return wc_string_to_bool( (string) $raw_value );
	}

	/**
	 * Should we persist the Bizum phone for the current customer?
	 *
	 * @param WC_Order             $order   Order instance.
	 * @param WP_REST_Request|null $request Store API request.
	 *
	 * @return bool
	 */
	private function should_save_bizum_phone_for_user( $order, $request ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		if ( ! $this->is_one_click_feature_enabled() ) {
			return false;
		}

		if ( ! $order->get_customer_id() ) {
			return false;
		}

		return $this->get_bizum_one_click_opt_in_from_request( $request );
	}

	/**
	 * Whether Bizum one-click is enabled in settings.
	 *
	 * @return bool
	 */
	private function is_one_click_feature_enabled() {
		return (bool) $this->one_click_enabled;
	}

	/**
	 * Retrieve phone prefixes list.
	 *
	 * @return array
	 */
	private function get_phone_prefixes() {
		if ( null !== $this->phone_prefixes ) {
			return $this->phone_prefixes;
		}

		$file = trailingslashit( REDSYS_PLUGIN_PATH_P ) . 'includes/data/phone-prefixes.php';
		if ( file_exists( $file ) ) {
			$prefixes = include $file;
			if ( is_array( $prefixes ) ) {
				$this->phone_prefixes = $prefixes;
				return $this->phone_prefixes;
			}
		}

		$this->phone_prefixes = array(
			'ES' => array(
				'country' => 'Spain',
				'code'    => '+34',
			),
		);

		return $this->phone_prefixes;
	}

	/**
	 * Default prefix.
	 *
	 * @return string
	 */
	private function get_default_phone_prefix() {
		return '+34';
	}

	/**
	 * Sanitize prefix.
	 *
	 * @param string $prefix Prefix.
	 *
	 * @return string
	 */
	private function sanitize_phone_prefix( $prefix ) {
		$prefixes = $this->get_phone_prefixes();
		$prefix   = preg_replace( '/[^0-9\+]/', '', (string) $prefix );

		foreach ( $prefixes as $data ) {
			if ( isset( $data['code'] ) && $data['code'] === $prefix ) {
				return $data['code'];
			}
		}

		return $this->get_default_phone_prefix();
	}

	/**
	 * Sanitize number.
	 *
	 * @param string $number Number.
	 *
	 * @return string
	 */
	private function sanitize_phone_number_input( $number ) {
		$number = preg_replace( '/[^0-9]/', '', (string) $number );
		return substr( $number, 0, 20 );
	}

	/**
	 * Get saved user phone parts.
	 *
	 * @return array
	 */
	private function get_user_phone_parts() {
		$user_id = get_current_user_id();
		$data    = array(
			'prefix' => $this->get_default_phone_prefix(),
			'number' => '',
		);

		if ( ! $user_id || ! class_exists( 'WC_Gateway_Bizum_Checkout_Redsys' ) ) {
			return $data;
		}

		$stored = get_user_meta( $user_id, WC_Gateway_Bizum_Checkout_Redsys::ONE_CLICK_USER_META, true );

		if ( is_array( $stored ) ) {
			$data['prefix'] = $this->sanitize_phone_prefix( isset( $stored['prefix'] ) ? $stored['prefix'] : $data['prefix'] );
			$data['number'] = $this->sanitize_phone_number_input( isset( $stored['number'] ) ? $stored['number'] : '' );
		}

		return $data;
	}
}
