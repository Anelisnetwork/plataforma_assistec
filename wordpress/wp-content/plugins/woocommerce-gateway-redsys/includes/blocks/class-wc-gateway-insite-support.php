<?php
/**
 * Clase WC_Gateway_InSite_Support
 * Clase de soporte para el método de pago InSite de WooCommerce, con integración.
 *
 * @package WooCommerce Redsys Gateway
 * @since 25.2.0
 * @version 25.2.0
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Clase WC_Gateway_InSite_Support
 *
 * Clase de soporte para el método de pago InSite de WooCommerce, con integración
 * en bloques de pago y funcionalidad extendida.
 */
final class WC_Gateway_InSite_Support extends AbstractPaymentMethodType {

	/**
	 * Nombre interno del método de pago.
	 *
	 * @var string
	 */
	protected $name = 'insite';

	/**
	 * Inicializa el método de pago.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_insite_settings', array() );
	}

	/**
	 * Constructor de la clase.
	 *
	 * Registra filtros y hooks necesarios.
	 */
	public function __construct() {

		// Filtrar tokens de pago guardados específicos de InSite.
		add_filter( 'woocommerce_saved_payment_methods_list', array( $this, 'filter_tokens' ), 10, 2 );

		// Registrar el endpoint REST.
		add_action( 'rest_api_init', array( $this, 'register_prepare_order_number_endpoint' ) );
		add_action( 'rest_api_init', array( $this, 'register_save_order_data_endpoint' ) ); // Aquí se registra el nuevo endpoint.

		// En el checkout de Bloques (Store API) el pedido no existe hasta que el cliente lo realiza,
		// así que el token InSite capturado durante la entrada de la tarjeta se guarda en la sesión de
		// WooCommerce y se traslada al pedido real mientras se crea desde la petición de checkout.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'attach_insite_data_to_order' ), 10, 2 );
	}

	/**
	 * Verifica si el método de pago InSite está activo.
	 *
	 * @return bool True si está activo, de lo contrario False.
	 */
	public function is_active() {
		return WCRed()->is_gateway_enabled( 'insite' );
	}

	/**
	 * Obtiene el identificador de los scripts del método de pago.
	 *
	 * @return array Lista de handles de scripts para el método de pago.
	 */
	public function get_payment_method_script_handles() {
		$script_path       = 'assets/js/frontend/blocks.js';
		$script_asset_path = REDSYS_PLUGIN_PATH_P . 'assets/js/frontend/blocks.asset.php';
		$script_asset      = file_exists( $script_asset_path ) ? require $script_asset_path : array(
			'dependencies' => array(),
			'version'      => REDSYS_VERSION,
		);

		wp_register_script(
			'wc-insite-payments-blocks',
			REDSYS_PLUGIN_URL_P . $script_path,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-insite-payments-blocks', 'woocommerce-redsys', REDSYS_PLUGIN_PATH_P . 'languages/' );
		}

		wp_localize_script(
			'wc-insite-payments-blocks',
			'insite_params',
			array(
				'name'        => $this->name,
				'title'       => WCRed()->get_redsys_option( 'title', 'insite' ),
				'description' => esc_html( WCRed()->get_redsys_option( 'description', 'insite' ) ),
				'icon'        => apply_filters( 'woocommerce_insite_icon', REDSYS_PLUGIN_URL_P . 'assets/images/visa-mastercard.svg' ),
				'terminal'    => WCRed()->get_redsys_option( 'terminal', 'insite' ),
				'fuc'         => WCRed()->get_redsys_option( 'customer', 'insite' ),
			)
		);

		return array( 'wc-insite-payments-blocks' );
	}

	/**
	 * Registra el endpoint REST para obtener el número de pedido preparado.
	 */
	public function register_prepare_order_number_endpoint() {
		register_rest_route(
			'woocommerce-redsys/v1',
			'/prepare_order_number/(?P<order_id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'handle_prepare_order_number' ),
				'permission_callback' => array( $this, 'check_internal_request_prepare_order' ),
			)
		);
	}

	/**
	 * Callback para manejar el endpoint REST de preparación del número de pedido.
	 *
	 * @param WP_REST_Request $request La solicitud REST, que contiene el ID del pedido.
	 * @return WP_REST_Response Respuesta REST con el número de pedido preparado o un mensaje de error.
	 */
	public function handle_prepare_order_number( $request ) {

		// El parámetro order_id de la ruta se ignora a propósito: la tokenización InSite usa su
		// propio contador (create_checkout_insite_number) y el pedido real se vincula después en
		// attach_insite_data_to_order(). Ver la nota en el cuerpo del método.

		// Verifica si la función WCRed está disponible.
		if ( function_exists( 'WCRed' ) ) {
			// La tokenización de InSite SIEMPRE debe usar el mismo número que el checkout InSite por
			// shortcode: create_checkout_insite_number() (prefijo "1" + contador dedicado
			// number_insite_checkout). Ese contador está reservado para tokenizaciones InSite, es
			// globalmente único y nunca colisiona con un número de pedido de pago real.
			//
			// NO usar prepare_order_number( $order_id, false ): ese es el generador de números de un
			// PAGO de tarjeta normal (p.ej. 652000012071, prefijo wp_rand). Redsys rechaza ese número
			// en la tokenización InSite con "msg18" (InSite no permitido / validación de comercio),
			// dejando el token vacío. El shortcode no falla precisamente porque usa el contador propio.
			//
			// El número es solo un handle temporal: attach_insite_data_to_order() lo re-vincula al ID
			// de pedido real (transient redys_order_temp_* + meta _payment_order_number_redsys), por lo
			// que da igual que el pedido borrador ya exista (getOrderId() > 0) o no.
			$prepared_order_number = WCRed()->create_checkout_insite_number();
			return new WP_REST_Response( $prepared_order_number, 200 );
		}

		return new WP_REST_Response( 'WCRed function not available', 500 );
	}

	/**
	 * Verifica que la solicitud provenga del mismo dominio para prepare_order_number.
	 *
	 * @param WP_REST_Request $request La solicitud REST.
	 *
	 * @return bool|WP_Error True si la solicitud es válida, WP_Error si no lo es.
	 */
	public function check_internal_request_prepare_order( $request ) {
		$referer  = $request->get_header( 'referer' );
		$site_url = get_site_url();

		if ( empty( $referer ) || strpos( $referer, $site_url ) !== 0 ) {
			return new WP_Error( 'rest_forbidden', 'Unauthorized access', array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Filtra la lista de métodos de pago guardados para incluir solo los tokens específicos de InSite.
	 *
	 * @param array $list_v Lista de métodos de pago guardados.
	 * @param int   $customer_id ID del cliente.
	 * @return array Lista filtrada de métodos de pago guardados.
	 */
	public function filter_tokens( $list_v, $customer_id ) {
		if ( is_checkout() ) {
			foreach ( $list_v as $payment_method_type => &$tokens ) {
				foreach ( $tokens as $key => $token ) {
					if ( 'redsys' === $token['method']['gateway'] ) {
						$token_type = WCRed()->get_token_type( $token['tokenId'] );
						if ( $this->is_subscription() ) {
							if ( 'R' !== $token_type ) {
								unset( $tokens[ $key ] );
							}
						} elseif ( 'R' === $token_type ) {
							unset( $tokens[ $key ] );
						}
					}
				}
				$tokens = array_values( $tokens );
			}
			return $list_v;
		}
		return $list_v;
	}

	/**
	 * Comprueba si el carrito actual contiene un producto de suscripción.
	 *
	 * @return bool True si hay una suscripción, de lo contrario False.
	 */
	public function is_subscription() {
		if ( ( ! is_checkout() && ! is_cart() ) || ! is_object( WC()->cart ) || WC()->cart->is_empty() || is_admin() ) {
			return false;
		}
		$the_card = WC()->cart->get_cart();
		return 'R' === WCRed()->check_card_for_subscription( $the_card );
	}

	/**
	 * Verifica si el método de pago actual es una preautorización.
	 *
	 * @return bool True si es preautorización, de lo contrario False.
	 */
	public function is_preauth() {
		if ( ( ! is_checkout() && ! is_cart() ) || ! is_object( WC()->cart ) || WC()->cart->is_empty() || is_admin() ) {
			return false;
		}
		$the_card = WC()->cart->get_cart();
		return WCRed()->check_card_preauth( $the_card );
	}

	/**
	 * Registra el endpoint REST para guardar los datos del pedido.
	 */
	public function register_save_order_data_endpoint() {
		register_rest_route(
			'woocommerce-redsys/v1',
			'/save_order_data',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_insite_data' ),
				'permission_callback' => array( $this, 'check_internal_request' ),
			)
		);
	}

	/**
	 * Mueve el token InSite y el número de pedido Redsys desde la sesión al pedido real.
	 *
	 * En el checkout de Bloques (Store API) no existe pedido cuando el cliente tokeniza la
	 * tarjeta (getOrderId() devuelve 0 hasta "Realizar pedido"), así que el token (idOper) y
	 * el número de pedido preparado se guardan en la sesión vía AJAX (handle_redsys_save_insite_data).
	 * Este hook se ejecuta mientras WooCommerce crea el pedido a partir de la petición de checkout,
	 * cuando ya hay un ID de pedido real y antes de process_payment(), de modo que
	 * process_payment_block() encuentre los metadatos. Además re-mapea el transient del número de
	 * pedido (que prepare_order_number() había asociado al pedido 0) al ID de pedido real para que
	 * la notificación (IPN) resuelva correctamente el pedido.
	 *
	 * @param WC_Order        $order   Pedido que se está creando desde la petición de checkout.
	 * @param WP_REST_Request $request Petición de la Store API.
	 */
	public function attach_insite_data_to_order( $order, $request ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		// Solo InSite. El método de pago puede no estar todavía en el pedido, así que lo leemos
		// también de la petición.
		$payment_method = '';
		if ( $request instanceof WP_REST_Request ) {
			$payment_method = (string) $request->get_param( 'payment_method' );
		}
		if ( 'insite' !== $payment_method && 'insite' !== $order->get_payment_method() ) {
			return;
		}

		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		$pending = WC()->session->get( 'redsys_insite_pending' );
		if ( empty( $pending ) || ! is_array( $pending ) || empty( $pending['token'] ) || empty( $pending['number'] ) ) {
			return;
		}

		$token  = sanitize_text_field( $pending['token'] );
		$number = sanitize_text_field( $pending['number'] );

		$order->update_meta_data( '_insite_token', $token );
		$order->update_meta_data( '_payment_order_number_redsys', $number );

		// 3DS browser fingerprint (userAgent, language, screen size, color depth, timezone).
		// Required by the EMV3DS authentication; without it Redsys returns SIS0574. On Blocks the
		// legacy fingerprint hook (woocommerce_checkout_create_order) does not fire, so we attach it here.
		if ( ! empty( $pending['browser'] ) && is_array( $pending['browser'] ) ) {
			foreach ( $pending['browser'] as $meta_key => $meta_value ) {
				if ( '' !== $meta_value && null !== $meta_value ) {
					$order->update_meta_data( $meta_key, sanitize_text_field( $meta_value ) );
				}
			}
		}

		$order->save();

		if ( function_exists( 'WCRed' ) ) {
			// Re-mapea el número de pedido al ID real (prepare_order_number lo había asociado al pedido 0).
			WCRed()->set_redsys_transient( 'redys_order_temp_' . $number, $order->get_id(), 86400 );
			WCRed()->log( 'insite', 'attach_insite_data_to_order: order ' . $order->get_id() . ' number ' . $number );
		}

		WC()->session->__unset( 'redsys_insite_pending' );
	}

	/**
	 * Verifica si la solicitud es interna del sitio y contiene un identificador válido.
	 *
	 * @param WP_REST_Request $request La solicitud REST.
	 *
	 * @return bool|WP_Error True si la solicitud es válida, WP_Error si no lo es.
	 */
	public function check_internal_request( $request ) {
		$referer  = $request->get_header( 'referer' );
		$site_url = get_site_url();

		// Registrar logs de referencia y URL para diagnóstico.
		WCRed()->log( 'insite', 'Checking internal request - Referer: ' . $referer );
		WCRed()->log( 'insite', 'Site URL: ' . $site_url );

		// Verificar que la solicitud provenga del mismo sitio.
		if ( empty( $referer ) || strpos( $referer, $site_url ) !== 0 ) {
			WCRed()->log( 'insite', 'Referer validation failed' );
			return new WP_Error( 'rest_forbidden', 'Unauthorized access', array( 'status' => 403 ) );
		}
		// phpcs:ignore Squiz.Commenting.BlockComment.NoEmptyLineBefore
		/* // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
		$identifier = $request->get_param( 'session_token' );
		if ( empty( $identifier ) ) {
			WCRed()->log( 'insite', 'Token validation failed: identifier missing' );
			return new WP_Error( 'rest_forbidden', 'Token missing or invalid', array( 'status' => 403 ) );
		}
		*/

		WCRed()->log( 'insite', 'Internal request validation succeeded' );
		return true;
	}

	/**
	 * Guarda los datos del pedido en la base de datos.
	 *
	 * @param WP_REST_Request $request La solicitud REST, que contiene los datos del pedido.
	 * @return WP_REST_Response Respuesta REST con el resultado de la operación.
	 */
	public function save_insite_data( $request ) {
		WCRed()->log( 'insite', 'save_insite_data' );

		// Extraer y sanitizar datos de JSON en el cuerpo de la solicitud.
		$json_params           = $request->get_json_params();
		$order_id              = isset( $json_params['order_id'] ) ? absint( $json_params['order_id'] ) : null;
		$modified_order_number = isset( $json_params['modified_order_number'] ) ? sanitize_text_field( $json_params['modified_order_number'] ) : '';
		$token                 = isset( $json_params['token'] ) ? sanitize_text_field( $json_params['token'] ) : '';

		WCRed()->log( 'insite', 'order_id: ' . $order_id );
		WCRed()->log( 'insite', 'modified_order_number: ' . $modified_order_number );
		WCRed()->log( 'insite', 'token: ' . $token );

		// Verificar si el pedido existe.
		if ( ! wc_get_order( $order_id ) ) {
			return new WP_Error( 'no_order', 'Invalid order', array( 'status' => 404 ) );
		}

		// Preparar los datos a guardar.
		$data['_payment_order_number_redsys'] = $modified_order_number;
		$data['_insite_token']                = $token;

		// Guardar los datos en el pedido utilizando WCRed.
		WCRed()->update_order_meta( $order_id, $data );

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * Devuelve datos clave del método de pago que estarán disponibles en el script.
	 *
	 * @return array Datos clave del método de pago.
	 */
	public function get_payment_method_data() {
		$tokens      = 'yes' === WCRed()->get_redsys_option( 'pay1clic', 'insite' );
		$descripcion = esc_html( WCRed()->get_redsys_option( 'description', 'insite' ) );

		if ( $this->is_subscription() ) {
			$text              = __( 'We need to store your credit card for future payments. It will be stored by our bank, so it is totally safe.', 'woocommerce-redsys' );
			$descripcion_final = $descripcion . ' ' . apply_filters( 'redsys_text_get_token', $text );
			$tokens            = false;
		} elseif ( $this->is_preauth() ) {
			$text              = __( 'We will preauthorize the Order and will charge later when we know the final cost.', 'woocommerce-redsys' );
			$descripcion_final = $descripcion . ' ' . apply_filters( 'redsys_text_preauth', $text );
		} else {
			$descripcion_final = $descripcion;
		}

		$icon = ! empty( WCRed()->get_redsys_option( 'logo', 'insite' ) )
			? apply_filters( 'woocommerce_insite_icon', WCRed()->get_redsys_option( 'logo', 'insite' ) )
			: apply_filters( 'woocommerce_insite_icon', REDSYS_PLUGIN_URL_P . 'assets/images/visa-mastercard.svg' );

		// Determinar si el usuario está en modo de prueba basándonos en el ID de usuario si está identificado.
		$user_id          = is_user_logged_in() ? get_current_user_id() : false;
		$gateway_instance = new WC_Gateway_InSite_Redsys();

		// Verificar si el modo de prueba general está activado.
		$is_general_test_mode = 'yes' === WCRed()->get_redsys_option( 'testmode', 'insite' );

		// Determinar si estamos en modo de prueba basado en el modo general o específico para el usuario.
		if ( $is_general_test_mode ) {
			$is_test_mode = true;
		} else {
			$is_test_mode = $gateway_instance->check_user_test_mode( $user_id );
		}

		// Configurar la URL del script de Redsys en función del modo de prueba.
		if ( $is_test_mode ) {
			$script_url = 'https://sis-t.redsys.es:25443/sis/NC/sandbox/redsysV3.js';
		} else {
			$script_url = 'https://sis.redsys.es/sis/NC/redsysV3.js';
		}

		return array(
			'enabled'           => $this->is_active(),
			'title'             => WCRed()->get_redsys_option( 'title', 'insite' ),
			'description'       => $descripcion_final,
			'logodisplayoption' => get_option( 'redsys_logo_display_option', 'right' ), // left", right, afterText, iconOnly.
			'tokens'            => $tokens,
			'terminal'          => WCRed()->get_redsys_option( 'terminal', 'insite' ),
			'fuc'               => WCRed()->get_redsys_option( 'customer', 'insite' ),
			'name'              => $this->name,
			'icon'              => $icon,
			'ajaxurl'           => admin_url( 'admin-ajax.php' ),
			'save_data_nonce'   => wp_create_nonce( 'redsys_insite_save_nonce' ),
			'debug'             => 'yes' === WCRed()->get_redsys_option( 'debug', 'insite' ),
			'script_url'        => $script_url,
			'alturaiframe'      => '300px',
			'insitetipo'        => 'inline', // 'twoRows'
			'buttonvalue'       => __( 'Pay', 'woocommerce-redsys' ),
			'error_messages'    => self::get_insite_error_messages(),
			'i18n'              => array(
				'payment_error'  => __( 'A payment error occurred. Please try again.', 'woocommerce-redsys' ),
				'fill_card_data' => __( 'Error: We could not process the payment. Please check that all the checkout fields (name, surname, address, etc.) and your card details are filled in correctly, then try again.', 'woocommerce-redsys' ),
				'refreshing'     => __( 'Refreshing payment form...', 'woocommerce-redsys' ),
			),
			'supports'          => array(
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
			),
		);
	}

	/**
	 * Load and return InSite error messages.
	 *
	 * @return array
	 */
	private static function get_insite_error_messages() {
		if ( ! function_exists( 'redsys_return_insiteerrors' ) ) {
			$file = defined( 'REDSYS_PLUGIN_DATA_PATH_P' ) ? REDSYS_PLUGIN_DATA_PATH_P . 'insiteerrors.php' : '';
			if ( $file && file_exists( $file ) ) {
				include_once $file;
			}
		}
		return function_exists( 'redsys_return_insiteerrors' ) ? redsys_return_insiteerrors() : array();
	}
}
