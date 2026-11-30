<?php
/**
 * Clase para gestionar la conexión IMAP vía Google OAuth, registrar el CPT y procesar correos.
 *
 * Esta clase se encarga de:
 * - Inicializar la API de Google (Gmail) y probar la conexión OAuth.
 * - Registrar el Custom Post Type "Redsys Emails" (visible solo en admin) y la taxonomía "redsys_email_status".
 * - Ejecutar, mediante un cron programado, la consulta de correos (últimos 10 minutos) y guardar los nuevos correos
 *   que provengan de "TPVVirtual@redsys.es" en el CPT, asignándoles la categoría "No autorizado" por defecto.
 *
 * Se utiliza el logger de WooCommerce para registrar los pasos de ejecución.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Evita el acceso directo.
}
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	return;
}

if ( ! class_exists( 'Redsys_Imap_Connection' ) ) :

	/**
	 * Clase para gestionar la conexión IMAP vía Google OAuth, registrar el CPT y procesar correos.
	 */
	class Redsys_Imap_Connection {

		/**
		 * Método de depuración usando el logger de WooCommerce.
		 *
		 * @param string $message Mensaje a registrar.
		 */
		public static function debug_log( $message ) {
			if ( function_exists( 'wc_get_logger' ) && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				$logger = wc_get_logger();
				$logger->debug( $message, array( 'source' => 'redsys-imap' ) );
			}
		}

		/**
		 * Constructor.
		 *
		 * Registra los hooks necesarios (CPT y orden).
		 */
		public function __construct() {
			// No cargar la clase si la versión de PHP es menor a 8.1.
			if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
				return;
			}

			// Registrar el CPT en init.
			add_action( 'init', array( 'Redsys_Imap_Connection', 'register_cpt' ) );
			add_action( 'woocommerce_admin_order_data_after_payment_info', array( 'Redsys_Imap_Connection', 'show_redsys_email_in_order' ) );
		}

		/**
		 * Carga el autoloader de Google API de forma segura, evitando conflictos con otros plugins.
		 *
		 * @return bool True si Google\Client está disponible, false en caso contrario.
		 */
		private static function load_google_api() {
			if ( class_exists( 'Google\\Client' ) ) {
				return true;
			}
			require_once REDSYS_PLUGIN_PATH_P . 'includes/gmail/vendor/autoload.php';
			if ( ! class_exists( 'Google\\Client' ) ) {
				self::debug_log( 'Error: Google\\Client class not available. Possible conflict with another plugin.' );
				return false;
			}
			return true;
		}

		/**
		 * Registra el Custom Post Type "Redsys Emails" y las taxonomías "redsys_email_status" y "redsys_email_transaction_type".
		 */
		public static function register_cpt() {

			// Registro del CPT Redsys Emails.
			$labels = array(
				'name'               => _x( 'Redsys Emails', 'post type general name', 'woocommerce-redsys' ),
				'singular_name'      => _x( 'Redsys Email', 'post type singular name', 'woocommerce-redsys' ),
				'menu_name'          => _x( 'Redsys Emails', 'admin menu', 'woocommerce-redsys' ),
				'name_admin_bar'     => _x( 'Redsys Email', 'add new on admin bar', 'woocommerce-redsys' ),
				'add_new'            => _x( 'Añadir nuevo', 'redsys email', 'woocommerce-redsys' ),
				'add_new_item'       => __( 'Añadir nuevo Redsys Email', 'woocommerce-redsys' ),
				'new_item'           => __( 'Nuevo Redsys Email', 'woocommerce-redsys' ),
				'edit_item'          => __( 'Editar Redsys Email', 'woocommerce-redsys' ),
				'view_item'          => __( 'Ver Redsys Email', 'woocommerce-redsys' ),
				'all_items'          => __( 'Redsys Emails', 'woocommerce-redsys' ),
				'search_items'       => __( 'Buscar Redsys Emails', 'woocommerce-redsys' ),
				'not_found'          => __( 'No se encontraron Redsys Emails.', 'woocommerce-redsys' ),
				'not_found_in_trash' => __( 'No se encontraron Redsys Emails en la papelera.', 'woocommerce-redsys' ),
			);
			$args   = array(
				'labels'             => $labels,
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_in_menu'       => 'woocommerce',
				'query_var'          => true,
				'rewrite'            => array( 'slug' => 'redsys_email' ),
				'capability_type'    => 'post',
				'has_archive'        => false,
				'hierarchical'       => false,
				'supports'           => array( 'title', 'custom-fields' ),
				'taxonomies'         => array( 'redsys_email_status', 'redsys_email_transaction_type' ),
			);
			register_post_type( 'redsys_emails', $args );

			// Registrar taxonomía para estado.
			$tax_labels = array(
				'name'              => _x( 'Estado de Email', 'taxonomy general name', 'woocommerce-redsys' ),
				'singular_name'     => _x( 'Estado', 'taxonomy singular name', 'woocommerce-redsys' ),
				'search_items'      => __( 'Buscar estados', 'woocommerce-redsys' ),
				'all_items'         => __( 'Todos los estados', 'woocommerce-redsys' ),
				'parent_item'       => __( 'Estado padre', 'woocommerce-redsys' ),
				'parent_item_colon' => __( 'Estado padre:', 'woocommerce-redsys' ),
				'edit_item'         => __( 'Editar estado', 'woocommerce-redsys' ),
				'update_item'       => __( 'Actualizar estado', 'woocommerce-redsys' ),
				'add_new_item'      => __( 'Añadir nuevo estado', 'woocommerce-redsys' ),
				'new_item_name'     => __( 'Nuevo estado', 'woocommerce-redsys' ),
				'menu_name'         => __( 'Estado de Email', 'woocommerce-redsys' ),
			);
			$tax_args   = array(
				'hierarchical'      => true,
				'labels'            => $tax_labels,
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => 'redsys-email-status' ),
			);
			register_taxonomy( 'redsys_email_status', array( 'redsys_emails' ), $tax_args );
			register_taxonomy_for_object_type( 'redsys_email_status', 'redsys_emails' );

			// Registrar taxonomía para Transaction Type.
			$txn_labels = array(
				'name'          => _x( 'Transaction Types', 'taxonomy general name', 'woocommerce-redsys' ),
				'singular_name' => _x( 'Transaction Type', 'taxonomy singular name', 'woocommerce-redsys' ),
				'search_items'  => __( 'Search Transaction Types', 'woocommerce-redsys' ),
				'all_items'     => __( 'All Transaction Types', 'woocommerce-redsys' ),
				'edit_item'     => __( 'Edit Transaction Type', 'woocommerce-redsys' ),
				'update_item'   => __( 'Update Transaction Type', 'woocommerce-redsys' ),
				'add_new_item'  => __( 'Add New Transaction Type', 'woocommerce-redsys' ),
				'new_item_name' => __( 'New Transaction Type', 'woocommerce-redsys' ),
				'menu_name'     => __( 'Transaction Type', 'woocommerce-redsys' ),
			);
			$txn_args   = array(
				'hierarchical'      => true,
				'labels'            => $txn_labels,
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => 'redsys-email-txn-type' ),
			);
			register_taxonomy( 'redsys_email_transaction_type', array( 'redsys_emails' ), $txn_args );
			register_taxonomy_for_object_type( 'redsys_email_transaction_type', 'redsys_emails' );
		}

		/**
		 * Prueba la conexión OAuth de Google.
		 *
		 * Si no hay refresh token, redirige al flujo OAuth; de lo contrario, refresca el access token.
		 *
		 * @param string $client_id Client ID de Google.
		 * @param string $client_secret Client Secret de Google.
		 * @param string $refresh_token Refresh token almacenado.
		 * @return bool
		 */
		public static function test_google_oauth_connection( $client_id, $client_secret, $refresh_token = '' ) {
			self::debug_log( 'Iniciando test_google_oauth_connection().' );

			// Verifica y limpia los valores.
			$client_id     = trim( $client_id );
			$client_secret = trim( $client_secret );

			if ( empty( $client_id ) || empty( $client_secret ) ) {
				self::debug_log( 'Client ID o Client Secret vacíos.' );
				return false;
			}

			self::debug_log( 'Client ID obtenido: ' . var_export( $client_id, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			self::debug_log( 'Client Secret obtenido (masked): ****' . substr( $client_secret, -4 ) );

			if ( ! self::load_google_api() ) {
				self::debug_log( 'Error: No se pudo cargar la API de Google.' );
				return false;
			}

			try {
				$client = new Google\Client();
				$client->setApplicationName( 'WooCommerce Redsys Gateway' );
				$client->setClientId( $client_id );
				$client->setClientSecret( $client_secret );
				$client->setAccessType( 'offline' );
				$client->setScopes( array( 'https://mail.google.com/' ) );
				$client->setPrompt( 'consent' );
				$redirect_uri = home_url( '/wp-admin/admin-ajax.php?action=redsys_google_oauth_callback' );
				$client->setRedirectUri( $redirect_uri );

				if ( empty( $refresh_token ) ) {
					self::debug_log( 'Refresh token vacío, redirigiendo al flujo OAuth.' );
					// Generar y guardar un state parameter para protección CSRF.
					$state = wp_generate_password( 32, false );
					WCRed()->set_redsys_transient( 'redsys_google_oauth_state', $state, 600 );
					$client->setState( $state );
					$auth_url = $client->createAuthUrl();
					wp_redirect( $auth_url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
					exit;
				} else {
					self::debug_log( 'Refresh token existente, intentando refrescar token.' );
					$client->refreshToken( $refresh_token );
					$token = $client->getAccessToken();
					self::debug_log( 'Token obtenido: ' . ( is_array( $token ) ? 'access_token present=' . ( isset( $token['access_token'] ) ? 'yes' : 'no' ) : 'null' ) );
					if ( is_array( $token ) && isset( $token['access_token'] ) ) {
						if ( isset( $token['refresh_token'] ) && ! empty( $token['refresh_token'] ) && $token['refresh_token'] !== $refresh_token ) {
							update_option( 'redsys_imap_google_refresh_token', $token['refresh_token'] );
							self::debug_log( 'Refresh token actualizado.' );
						}
						return true;
					}
				}
			} catch ( \Exception $e ) {
				self::debug_log( 'Error en test_google_oauth_connection: ' . $e->getMessage() );
				return false;
			}
			return false;
		}

		/**
		 * Callback para el flujo OAuth de Google.
		 *
		 * Intercambia el código por tokens y almacena el refresh token.
		 */
		public static function redsys_google_oauth_callback() {
			self::debug_log( 'Iniciando redsys_google_oauth_callback().' );

			// Verificar que es un administrador.
			if ( ! current_user_can( 'manage_options' ) ) {
				self::debug_log( 'OAuth callback: usuario sin permisos.' );
				wp_die( esc_html__( 'You do not have permission to perform this action.', 'woocommerce-redsys' ) );
			}

			// Verificar el state parameter (CSRF protection).
			if ( isset( $_GET['state'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$state       = sanitize_text_field( wp_unslash( $_GET['state'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$saved_state = WCRed()->get_redsys_transient( 'redsys_google_oauth_state' );
				if ( empty( $saved_state ) || ! hash_equals( $saved_state, $state ) ) {
					self::debug_log( 'OAuth callback: state parameter inválido.' );
					wp_die( esc_html__( 'Invalid OAuth state parameter. Please try again.', 'woocommerce-redsys' ) );
				}
				WCRed()->delete_redsys_transient( 'redsys_google_oauth_state' );
			}

			$client_id     = get_option( 'redsys_imap_google_client_id' );
			$client_secret = get_option( 'redsys_imap_google_client_secret' );
			self::debug_log( 'Client ID: ' . $client_id );
			if ( ! self::load_google_api() ) {
				return;
			}

			try {
				$client = new Google\Client();
				$client->setApplicationName( 'WooCommerce Redsys Gateway' );
				$client->setClientId( $client_id );
				$client->setClientSecret( $client_secret );
				$client->setRedirectUri( home_url( '/wp-admin/admin-ajax.php?action=redsys_google_oauth_callback' ) );
				$client->setAccessType( 'offline' );
				$client->setScopes( array( 'https://mail.google.com/' ) );
				$client->setPrompt( 'consent' );
				if ( isset( $_GET['code'] ) && ! empty( $_GET['code'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$code = sanitize_text_field( wp_unslash( $_GET['code'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					self::debug_log( 'Código recibido.' );
					$token = $client->fetchAccessTokenWithAuthCode( $code );
					self::debug_log( 'Respuesta token: access_token present=' . ( isset( $token['access_token'] ) ? 'yes' : 'no' ) );
					if ( isset( $token['error'] ) ) {
						self::debug_log( 'Error al obtener token: ' . $token['error'] );
						wp_die( 'Error al obtener el token: ' . esc_html( $token['error'] ) );
					}
					if ( isset( $token['refresh_token'] ) && ! empty( $token['refresh_token'] ) ) {
						update_option( 'redsys_imap_google_refresh_token', $token['refresh_token'] );
						update_option( 'redsys_imap_google_connected', 'yes' );
						self::debug_log( 'Refresh token almacenado correctamente.' );
					} else {
						self::debug_log( 'No se recibió refresh token.' );
					}
					wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=redsys_advanced&section=imap&google_oauth=success' ) );
					exit;
				} else {
					self::debug_log( 'No se proporcionó código de autorización.' );
					wp_die( esc_html__( 'No authorization code was provided.', 'woocommerce-redsys' ) );
				}
			} catch ( \Exception $e ) {
				self::debug_log( 'Error en OAuth callback: ' . $e->getMessage() );
				wp_die( 'Error: ' . esc_html( $e->getMessage() ) );
			}
		}

		/**
		 * Save token for a given post.
		 *
		 * @param int $post_id Post ID.
		 * @return string Token ID if saved, or empty string on error.
		 */
		public static function save_token_imap( $post_id ) {
			self::debug_log( 'Function save_token_imap' );

			if ( ! class_exists( 'WC_Payment_Token_CC' ) ) {
				self::debug_log( 'WC_Payment_Token_CC does not exist.' );
			} else {
				self::debug_log( 'WC_Payment_Token_CC exists.' );
			}

			// Usar el mismo prefijo que en el guardado de metadatos.
			$token_num   = get_post_meta( $post_id, 'redsys_email_referencia_tarjeta', true );
			$txnid       = get_post_meta( $post_id, 'redsys_email_ds_merchant_cof_txnid', true );
			$credit_card = get_post_meta( $post_id, 'redsys_email_numero_tarjeta', true );
			$date_raw    = (string) get_post_meta( $post_id, 'redsys_email_fecha_caducidad', true );
			$date        = trim( $date_raw );
			$ordermi     = get_post_meta( $post_id, 'redsys_email_npedido', true );
			$user_id     = WCRed()->get_redsys_transient( $ordermi );
			$dscardbrand = get_post_meta( $post_id, 'redsys_email_marca_tarjeta', true );
			$token_type  = WCRed()->get_redsys_transient( $ordermi . '_token_type' );

			if ( 'tokenr' === $token_type ) {
				self::debug_log( '$token_type: R' );
				$token_type = 'R';
			} else {
				self::debug_log( '$token_type: C' );
				$token_type = 'C';
			}
			if ( strlen( $date ) === 4 ) {
				$expiry_year  = substr( $date, 0, 2 );
				$expiry_month = substr( $date, 2, 2 );
				self::debug_log( 'Formato definido: YYMM' );
			} else {
				$expiry_year  = substr( $date, 0, 2 );
				$expiry_month = substr( $date, -2 );
				self::debug_log( 'Formato fallback para fecha de caducidad.' );
			}

			if ( $credit_card ) {
				$credit_card = WCRed()->get_last_four( $credit_card );
			} else {
				$credit_card = '0000';
			}

			self::debug_log( 'Creación Token' );

			self::debug_log( 'Creando token de pago con los siguientes datos:' );
			self::debug_log( 'Token: ' . $token_num );
			self::debug_log( '$txnid: ' . $txnid );
			self::debug_log( 'Gateway: redsys' );
			self::debug_log( 'User ID: ' . $user_id );
			self::debug_log( 'Card Type: ' . $dscardbrand );
			self::debug_log( 'Last 4 digits: ' . $credit_card );
			self::debug_log( 'Expiry Year determined: 20' . $expiry_year );
			self::debug_log( 'Expiry Month determined: ' . $expiry_month );
			self::debug_log( 'Token Type: ' . $token_type );

			$token = new WC_Payment_Token_CC();
			if ( is_object( $token ) ) {
				self::debug_log( 'WC_Payment_Token_CC instance successfully created.' );
			} else {
				self::debug_log( 'Failed to create WC_Payment_Token_CC instance.' );
				return false;
			}

			$token->set_token( $token_num );
			$token->set_gateway_id( 'redsys' );
			$token->set_user_id( $user_id );
			$token->set_card_type( $dscardbrand );
			$token->set_last4( $credit_card );
			$token->set_expiry_month( $expiry_month );
			$token->set_expiry_year( '20' . $expiry_year );
			$token->set_default( true );
			$token->save();

			$token_id = $token->get_id();
			self::debug_log( 'Token guardado, ID obtenido: ' . $token_id );

			// Asignar TXNID y token type utilizando funciones de WCRed().
			WCRed()->set_txnid( $token_id, $txnid );
			WCRed()->set_token_type( $token_id, $token_type );

			self::debug_log( 'Token creado correctamente con ID: ' . $token_id );

			return $token_id;
		}

		/**
		 * Guarda en el pedido los detalles de la transacción extraídos del correo.
		 *
		 * @param WC_Order|int $order Pedido (objeto WC_Order o su ID).
		 * @param array        $transaction_details Array asociativo con los detalles extraídos.
		 * @param int          $email_post_id ID del post del CPT "Redsys Emails".
		 * @return bool True si se actualizaron los metadatos; false en caso de error.
		 */
		public static function save_order_meta_from_transaction_details( $order, $transaction_details, $email_post_id = 0 ) {
			// Asegurarse de trabajar con un objeto WC_Order.
			if ( ! is_a( $order, 'WC_Order' ) ) {
				$order = wc_get_order( $order );
			}
			if ( ! $order ) {
				self::debug_log( 'No se encontró un pedido válido para actualizar metadatos.' );
				return false;
			}
			$order_id = $order->get_id();
			self::debug_log( 'Guardando metadatos de transacción en el pedido ID: ' . $order_id );

			// Actualiza cada meta si existe el valor.
			if ( ! empty( $transaction_details['npedido'] ) ) {
				WCRed()->update_order_meta( $order_id, '_payment_order_number_redsys', $transaction_details['npedido'] );
				self::debug_log( '_payment_order_number_redsys actualizado: ' . $transaction_details['npedido'] );
			}
			if ( ! empty( $transaction_details['fecha'] ) ) {
				WCRed()->update_order_meta( $order_id, '_payment_date_redsys', $transaction_details['fecha'] );
				self::debug_log( '_payment_date_redsys actualizado: ' . $transaction_details['fecha'] );
			}
			if ( ! empty( $transaction_details['hora'] ) ) {
				WCRed()->update_order_meta( $order_id, '_payment_hour_redsys', $transaction_details['hora'] );
				self::debug_log( '_payment_hour_redsys actualizado: ' . $transaction_details['hora'] );
			}
			if ( ! empty( $transaction_details['codigo_autorizacion'] ) ) {
				WCRed()->update_order_meta( $order_id, '_authorisation_code_redsys', $transaction_details['codigo_autorizacion'] );
				self::debug_log( '_authorisation_code_redsys actualizado: ' . $transaction_details['codigo_autorizacion'] );
			}
			if ( ! empty( $transaction_details['pais_tarjeta'] ) ) {
				WCRed()->update_order_meta( $order_id, '_card_country_insite', $transaction_details['pais_tarjeta'] );
				self::debug_log( '_card_country_insite actualizado: ' . $transaction_details['pais_tarjeta'] );
			}
			if ( ! empty( $transaction_details['tipo_tarjeta'] ) ) {
				// Asumimos que '1' es "Credit" y otro valor "Debit".
				$card_type = ( '1' === $transaction_details['tipo_tarjeta'] ) ? 'Credit' : 'Debit';
				WCRed()->update_order_meta( $order_id, '_card_type_insite', $card_type );
				self::debug_log( '_card_type_insite actualizado: ' . $card_type );
			}
			if ( ! empty( $transaction_details['nterminal'] ) ) {
				WCRed()->update_order_meta( $order_id, '_payment_terminal_redsys', $transaction_details['nterminal'] );
				self::debug_log( '_payment_terminal_redsys actualizado: ' . $transaction_details['nterminal'] );
			}
			if ( ! empty( $email_post_id ) ) {
				WCRed()->update_order_meta( $order_id, '_redsys_email_post_id', $email_post_id );
				self::debug_log( '_redsys_email_post_id actualizado: ' . $email_post_id );
			}
			return true;
		}

		/**
		 * Añade comentarios al pedido indicando que se recibió la notificación HTTP y mostrando el código de autorización.
		 *
		 * @param WC_Order|int $order Objeto o ID del pedido.
		 * @param array        $transaction_details Array con los detalles extraídos de la transacción.
		 * @return void
		 */
		public static function add_order_payment_complete_comments( $order, $transaction_details ) {
			// Asegurarse de trabajar con un objeto WC_Order.
			if ( ! is_a( $order, 'WC_Order' ) ) {
				$order = wc_get_order( $order );
			}
			if ( ! $order ) {
				self::debug_log( 'No se encontró un pedido válido para añadir comentarios.' );
				return;
			}

			// Añadir nota indicando que se recibió la notificación HTTP.
			$order->add_order_note( __( 'HTTP Notification received - payment completed', 'woocommerce-redsys' ) );

			// Si se recibió el código de autorización, se añade una nota con el mismo.
			if ( ! empty( $transaction_details['codigo_autorizacion'] ) ) {
				$order->add_order_note( __( 'Authorisation code: ', 'woocommerce-redsys' ) . $transaction_details['codigo_autorizacion'] );
			}

			self::debug_log( 'Order notes added: HTTP Notification received and Authorisation code note.' );
		}

		/**
		 * Completa el pedido basándose en la notificación HTTP de Redsys.
		 *
		 * Solo se completa el pedido si su estado actual es "pending".
		 * Luego, si el pedido necesita preautorización, se actualiza a "redsys-pre".
		 *
		 * @param WC_Order|int $order Pedido (objeto WC_Order o su ID).
		 * @return void
		 */
		public static function complete_order( $order ) {
			// Asegurarse de trabajar con un objeto WC_Order.
			if ( ! is_a( $order, 'WC_Order' ) ) {
				$order = wc_get_order( $order );
			}
			if ( ! $order ) {
				self::debug_log( 'No se encontró un pedido válido.' );
				return;
			}

			$current_status = $order->get_status();
			// Solo proceder si el pedido está en estado pendiente.
			$valid_statuses = array( 'pending' );
			if ( in_array( $current_status, $valid_statuses, true ) ) {
				$order->payment_complete();
				self::debug_log( 'Pedido completado (payment_complete) para el ID: ' . $order->get_id() );

				$needs_preauth = WCRed()->order_needs_preauth( $order->get_id() );
				if ( $needs_preauth ) {
					$order->update_status( 'redsys-pre', __( 'Preauthorized by Redsys', 'woocommerce-redsys' ) );
					self::debug_log( 'Pedido actualizado a redsys-pre (Preauthorized)' );
				}
				do_action( 'imap_post_payment_complete', $order->get_id() );
			} else {
				self::debug_log( 'El pedido no está en estado pendiente. Estado actual: ' . $current_status );
			}
		}

		/**
		 * Check whether the bundled PHP IMAP (Webklex) library is available.
		 *
		 * This is used as a fallback when the PHP IMAP extension (ext-imap) is not installed/enabled.
		 *
		 * @return bool
		 */
		private static function has_webklex_imap_support() {
			$required_extensions = array( 'openssl', 'json', 'mbstring', 'iconv', 'libxml', 'zip', 'fileinfo' );
			foreach ( $required_extensions as $extension ) {
				if ( ! extension_loaded( $extension ) ) {
					return false;
				}
			}

			if ( class_exists( 'Webklex\\PHPIMAP\\ClientManager', false ) ) {
				return true;
			}

			$autoload = REDSYS_PLUGIN_PATH_P . 'includes/php-imap/vendor/autoload.php';
			return file_exists( $autoload );
		}

		/**
		 * Load the bundled PHP IMAP (Webklex) autoloader.
		 *
		 * @return bool True when the classes are available.
		 */
		private static function load_webklex_imap_autoloader() {
			$required_extensions = array( 'openssl', 'json', 'mbstring', 'iconv', 'libxml', 'zip', 'fileinfo' );
			foreach ( $required_extensions as $extension ) {
				if ( ! extension_loaded( $extension ) ) {
					return false;
				}
			}

			if ( class_exists( 'Webklex\\PHPIMAP\\ClientManager', false ) ) {
				return true;
			}

			$autoload = REDSYS_PLUGIN_PATH_P . 'includes/php-imap/vendor/autoload.php';
			if ( ! file_exists( $autoload ) ) {
				return false;
			}

			require_once $autoload;
			return class_exists( 'Webklex\\PHPIMAP\\ClientManager', false );
		}

		/**
		 * Consulta los correos de los últimos 10 minutos y procesa los nuevos mensajes.
		 *
		 * Dependiendo de la opción "redsys_imap_type" (google o standard) se utiliza el método de conexión adecuado.
		 * Se filtran los mensajes cuyo remitente contenga el email de test o producción configurados.
		 * Luego se extraen los detalles de la transacción (combinando las dos estructuras) y se procesa el correo:
		 * - Se crea un post en el CPT "redsys_emails" con los metadatos extraídos.
		 * - Se asignan los términos de estado y transaction type.
		 * - Se actualizan los metadatos en el pedido correspondiente y se completan (o se marcan según preautorización).
		 */
		public static function cron_check_emails() {
			self::debug_log( 'Iniciando cron_check_emails().' );
			$imap_enabled = get_option( 'redsys_imap_enabled', false );
			self::debug_log( 'Valor redsys_imap_enabled: ' . var_export( $imap_enabled, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			if ( 'yes' !== $imap_enabled ) {
				self::debug_log( 'IMAP no está habilitado.' );
				return true;
			}

			$imap_type = get_option( 'redsys_imap_type', 'standard' );
			self::debug_log( 'Tipo de conexión IMAP: ' . $imap_type );

			if ( 'google' !== $imap_type && ! self::has_webklex_imap_support() ) {
				self::debug_log( 'Standard IMAP is selected, but the bundled PHP IMAP library is not available. Please make sure the required PHP extensions are enabled, or switch to Google IMAP.' );
				return true;
			}

			// Variables que usaremos para almacenar mensaje, subject, remitente y contenido.
			$subject             = '';
			$from                = '';
			$html_content        = '';
			$transaction_details = array();
			$post_id             = 0;

			if ( 'google' === $imap_type ) {
				// Rama Google (Gmail API).
				$client_id     = get_option( 'redsys_imap_google_client_id' );
				$client_secret = get_option( 'redsys_imap_google_client_secret' );
				$refresh_token = get_option( 'redsys_imap_google_refresh_token' );
				if ( empty( $client_id ) || empty( $client_secret ) || empty( $refresh_token ) ) {
					self::debug_log( 'Faltan credenciales para conectar con Google.' );
					return true;
				}
				if ( ! self::load_google_api() ) {
					return true;
				}

				try {
					$client = new Google\Client();
					$client->setApplicationName( 'WooCommerce Redsys Gateway' );
					$client->setClientId( $client_id );
					$client->setClientSecret( $client_secret );
					$client->setAccessType( 'offline' );
					$client->setScopes( array( 'https://mail.google.com/' ) );
					$client->setRedirectUri( home_url( '/wp-admin/admin-ajax.php?action=redsys_google_oauth_callback' ) );
					$client->refreshToken( $refresh_token );
					$access_token = $client->getAccessToken();
					if ( empty( $access_token ) || ! isset( $access_token['access_token'] ) ) {
						self::debug_log( 'No se pudo obtener el token de acceso.' );
						return true;
					}
					// Guardar nuevo refresh token si Google devuelve uno diferente.
					if ( isset( $access_token['refresh_token'] ) && ! empty( $access_token['refresh_token'] ) && $access_token['refresh_token'] !== $refresh_token ) {
						update_option( 'redsys_imap_google_refresh_token', $access_token['refresh_token'] );
						self::debug_log( 'Refresh token actualizado en cron.' );
					}
					if ( ! class_exists( 'Google\\Service\\Gmail' ) ) {
						self::debug_log( 'Error: Google\\Service\\Gmail class not available. Possible conflict with another plugin.' );
						return true;
					}
					$gmail_service = new Google\Service\Gmail( $client );
					self::debug_log( 'Token de acceso obtenido correctamente (Gmail).' );
					$opt_params        = array( 'q' => 'newer_than:10m' );
					$messages_response = $gmail_service->users_messages->listUsersMessages( 'me', $opt_params );
					$messages          = $messages_response->getMessages();
					self::debug_log( 'Número de mensajes obtenidos (Gmail): ' . count( (array) $messages ) );
					if ( empty( $messages ) ) {
						self::debug_log( 'No se encontraron mensajes en los últimos 10 minutos (Gmail).' );
						return true;
					}
					foreach ( $messages as $message ) {
						self::debug_log( 'Procesando mensaje ID (Gmail): ' . $message->getId() );
						// Evitar procesar mensajes ya existentes.
						$existing = get_posts(
							array(
								'post_type'      => 'redsys_emails',
								'meta_key'       => 'gmail_message_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
								'meta_value'     => $message->getId(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
								'posts_per_page' => 1,
								'fields'         => 'ids',
							)
						);
						if ( ! empty( $existing ) ) {
							self::debug_log( 'Mensaje ya procesado (Gmail): ' . $message->getId() );
							continue;
						}
						$msg     = $gmail_service->users_messages->get( 'me', $message->getId(), array( 'format' => 'full' ) );
						$headers = $msg->getPayload()->getHeaders();
						$subject = '';
						$from    = '';
						foreach ( $headers as $header ) {
							$name = strtolower( $header->getName() );
							if ( 'subject' === $name ) {
								$subject = $header->getValue();
							}
							if ( 'from' === $name ) {
								$from = $header->getValue();
							}
						}
						self::debug_log( 'Mensaje con remitente (Gmail): ' . $from );
						$test_email = get_option( 'redsys_imap_test_email', 'tpvvirtual_test@redsys.es' );
						$prod_email = get_option( 'redsys_imap_pro_email', 'tpvvirtual@redsys.es' );
						if ( stripos( $from, $test_email ) === false && stripos( $from, $prod_email ) === false ) {
							self::debug_log( 'Remitente no coincide, se omite (Gmail).' );
							continue;
						}
						// Obtener el contenido (prioridad a HTML, fallback a plain text).
						$html_content = '';
						$payload      = $msg->getPayload();
						if ( $payload->getMimeType() === 'text/html' ) {
							$data         = $payload->getBody()->getData();
							$html_content = base64_decode( strtr( $data, '-_', '+/' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
							self::debug_log( 'Contenido HTML obtenido del body (Gmail): ' . $html_content );
						} elseif ( $payload->getMimeType() === 'text/plain' ) {
							$data         = $payload->getBody()->getData();
							$html_content = base64_decode( strtr( $data, '-_', '+/' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
							self::debug_log( 'Contenido plain text obtenido del body (Gmail): ' . $html_content );
						} else {
							$parts = $payload->getParts();
							if ( is_array( $parts ) && ! empty( $parts ) ) {
								foreach ( $parts as $part ) {
									if ( $part->getMimeType() === 'text/html' ) {
										$data         = $part->getBody()->getData();
										$html_content = base64_decode( strtr( $data, '-_', '+/' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
										self::debug_log( 'Contenido HTML obtenido de una parte (Gmail): ' . $html_content );
										break;
									} elseif ( $part->getMimeType() === 'text/plain' ) {
										$data         = $part->getBody()->getData();
										$html_content = base64_decode( strtr( $data, '-_', '+/' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
										self::debug_log( 'Contenido plain text obtenido de una parte (Gmail): ' . $html_content );
									}
								}
							}
						}
						if ( ! empty( $html_content ) ) {
							self::debug_log( 'Iniciando extracción de detalles de la transacción (Gmail).' );
							$transaction_details = self::extract_transaction_details( $html_content );
							self::debug_log( 'Detalles extraídos (Gmail): ' . print_r( $transaction_details, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
						} else {
							self::debug_log( 'No se encontró contenido HTML para extraer detalles (Gmail).' );
						}
						// Procesar el mensaje: crear el post en el CPT "redsys_emails".
						$post_data = array(
							'post_title'   => $subject,
							'post_status'  => 'publish',
							'post_type'    => 'redsys_emails',
							'post_excerpt' => $msg->getSnippet(),
						);
						$post_id   = wp_insert_post( $post_data );
						if ( $post_id && ! is_wp_error( $post_id ) ) {
							update_post_meta( $post_id, 'gmail_message_id', $message->getId() );
							update_post_meta( $post_id, 'redsys_email_from', $from );
							update_post_meta( $post_id, 'redsys_email_subject', $subject );
							if ( ! empty( $transaction_details ) && is_array( $transaction_details ) ) {
								foreach ( $transaction_details as $key => $value ) {
									update_post_meta( $post_id, 'redsys_email_' . $key, $value );
								}
							}
						} else {
							self::debug_log( 'Error al crear post para el mensaje ID (Gmail): ' . $message->getId() );
							continue;
						}
						// Llamar a la parte común de procesamiento del pedido.
						self::process_order_after_email( $transaction_details, $post_id );
					}
				} catch ( Exception $e ) {
					if ( function_exists( 'wc_get_logger' ) ) {
						$logger = wc_get_logger();
						$logger->error( 'Error en el cron de Redsys Emails (Gmail): ' . $e->getMessage(), array( 'source' => 'redsys-imap' ) );
					}
					return true;
				}
			} else {
				// Rama IMAP estándar (vía librería PHP IMAP empaquetada - Webklex).
				if ( ! self::load_webklex_imap_autoloader() ) {
					self::debug_log( 'Standard IMAP requires either ext-imap or the bundled PHP IMAP library. The bundled library could not be loaded.' );
					return true;
				}

				try {
					$server     = get_option( 'redsys_imap_server' );
					$port       = (int) get_option( 'redsys_imap_port', '993' );
					$username   = get_option( 'redsys_imap_username' );
					$password   = get_option( 'redsys_imap_password' );
					$encryption = strtolower( get_option( 'redsys_imap_encryption', 'ssl' ) );

					if ( empty( $server ) || empty( $username ) || empty( $password ) ) {
						self::debug_log( 'Faltan credenciales para conectar con IMAP estándar.' );
						return true;
					}

					$imap_encryption = 'ssl';
					if ( 'none' === $encryption ) {
						$imap_encryption = false;
					} elseif ( in_array( $encryption, array( 'ssl', 'tls', 'starttls' ), true ) ) {
						$imap_encryption = $encryption;
					}

					$cm     = new Webklex\PHPIMAP\ClientManager();
					$client = $cm->make(
						array(
							'host'          => (string) $server,
							'port'          => $port,
							'protocol'      => 'imap',
							'encryption'    => $imap_encryption,
							'validate_cert' => true,
							'username'      => (string) $username,
							'password'      => (string) $password,
							'timeout'       => 30,
						)
					);

					$client->connect();
					$folder = $client->getFolder( 'INBOX' );
					if ( ! $folder ) {
						self::debug_log( 'No se pudo obtener la carpeta INBOX (IMAP).' );
						return true;
					}

						$ten_minutes_ago = time() - 600;
						$messages        = $folder->messages()->since( gmdate( 'd-M-Y', time() - DAY_IN_SECONDS ) )->get();
					if ( ! $messages || ( is_object( $messages ) && method_exists( $messages, 'count' ) && 0 === $messages->count() ) ) {
						self::debug_log( 'No se encontraron correos recientes en IMAP estándar.' );
						return true;
					}

					foreach ( $messages as $message ) {
						$message_date = null;
						$date_attr    = is_object( $message ) ? $message->getDate() : null;
						if ( is_object( $date_attr ) && method_exists( $date_attr, 'toDate' ) ) {
							$message_date = $date_attr->toDate();
						}

						$message_ts = $message_date && method_exists( $message_date, 'getTimestamp' ) ? $message_date->getTimestamp() : null;
						if ( is_int( $message_ts ) && $message_ts < $ten_minutes_ago ) {
							continue;
						}

						$message_id = is_object( $message ) ? trim( (string) $message->getMessageId() ) : '';
						if ( '' === $message_id && is_object( $message ) ) {
							$message_id = trim( (string) $message->getUid() );
						}

						if ( '' !== $message_id ) {
							$existing = get_posts(
								array(
									'post_type'      => 'redsys_emails',
									'meta_key'       => 'gmail_message_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
									'meta_value'     => $message_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
									'posts_per_page' => 1,
									'fields'         => 'ids',
								)
							);
							if ( ! empty( $existing ) ) {
								continue;
							}
						}

						$from       = is_object( $message ) ? (string) $message->getFrom() : '';
						$test_email = get_option( 'redsys_imap_test_email', 'tpvvirtual_test@redsys.es' );
						$prod_email = get_option( 'redsys_imap_pro_email', 'tpvvirtual@redsys.es' );
						if ( stripos( $from, $test_email ) === false && stripos( $from, $prod_email ) === false ) {
							continue;
						}

						$html_content = is_object( $message ) && method_exists( $message, 'getHTMLBody' ) ? $message->getHTMLBody() : '';
						if ( empty( $html_content ) && is_object( $message ) && method_exists( $message, 'getTextBody' ) ) {
							$html_content = $message->getTextBody();
						}
						if ( empty( $html_content ) ) {
							continue;
						}

						$transaction_details = self::extract_transaction_details( $html_content );

						$raw_subject     = is_object( $message ) ? (string) $message->getSubject() : '';
						$decoded_subject = iconv_mime_decode( $raw_subject, 0, 'UTF-8' );
						if ( empty( $decoded_subject ) ) {
							$decoded_subject = $raw_subject;
						}
						if ( empty( $decoded_subject ) ) {
							$decoded_subject = 'Sin asunto';
						}
						$subject = trim( $decoded_subject );

						$post_data = array(
							'post_title'   => $subject,
							'post_status'  => 'publish',
							'post_type'    => 'redsys_emails',
							'post_excerpt' => $subject,
						);

						$post_id = wp_insert_post( $post_data );
						if ( is_wp_error( $post_id ) || empty( $post_id ) ) {
							continue;
						}

						if ( '' !== $message_id ) {
							update_post_meta( $post_id, 'gmail_message_id', $message_id );
						}
						update_post_meta( $post_id, 'redsys_email_from', $from );
						update_post_meta( $post_id, 'redsys_email_subject', $subject );

						if ( ! empty( $transaction_details ) && is_array( $transaction_details ) ) {
							foreach ( $transaction_details as $key => $value ) {
								update_post_meta( $post_id, 'redsys_email_' . $key, $value );
							}
						}

						// Asignar términos de estado.
						$status_term = ( isset( $transaction_details['codigo_autorizacion'] ) && trim( $transaction_details['codigo_autorizacion'] ) !== '' )
						? __( 'Autorizado', 'woocommerce-redsys' )
						: __( 'No autorizado', 'woocommerce-redsys' );
						$term        = term_exists( $status_term, 'redsys_email_status' );
						if ( ! $term ) {
							$term = wp_insert_term( $status_term, 'redsys_email_status' );
						}
						wp_set_object_terms( $post_id, $status_term, 'redsys_email_status' );

						// Procesar Transaction Type.
						$transaction_code = '';
						if ( ! empty( $transaction_details['tipo_transaccion'] ) ) {
							$transaction_code = trim( $transaction_details['tipo_transaccion'] );
						} elseif (
						! empty( $transaction_details['codigo_respuesta'] ) &&
						trim( $transaction_details['codigo_respuesta'] ) === '0000' &&
						! empty( $transaction_details['codigo_autorizacion'] )
						) {
							$transaction_code = '0';
						}
						if ( '' !== $transaction_code ) {
							$transaction_desc = WCRed()->get_transaction_type_by_code( $transaction_code );
							if ( ! empty( $transaction_desc ) && __( 'Unknown transaction type code', 'woocommerce-redsys' ) !== $transaction_desc ) {
								$term = term_exists( $transaction_desc, 'redsys_email_transaction_type' );
								if ( ! $term ) {
									wp_insert_term( $transaction_desc, 'redsys_email_transaction_type' );
								}
								wp_set_object_terms( $post_id, $transaction_desc, 'redsys_email_transaction_type', false );
							}
						}

						// Procesar el pedido asociado al correo.
						self::process_order_after_email( $transaction_details, $post_id );
					}
				} catch ( Exception $e ) {
					if ( function_exists( 'wc_get_logger' ) ) {
						$logger = wc_get_logger();
						$logger->error( 'Error in Redsys Emails cron (IMAP): ' . $e->getMessage(), array( 'source' => 'redsys-imap' ) );
					}
					return true;
				}
			}

			return true;
		}

		/**
		 * Extrae los detalles de la transacción usando la estructura "custom names".
		 *
		 * Se asume que el formato es el tradicional basado en elementos <b>.
		 *
		 * @param string $html Contenido HTML del correo.
		 * @return array Array asociativo con los detalles extraídos.
		 */
		public static function extract_transaction_details_custom_names( $html ) {
			self::debug_log( 'Iniciando extract_transaction_details_custom_names().' );
			// Mostrar parte del HTML para depuración.
			self::debug_log( 'HTML recibido (primeros 500 caracteres): ' . substr( $html, 0, 500 ) . '...' );

			libxml_use_internal_errors( true );
			$doc = new DOMDocument();
			$doc->loadHTML( '<?xml encoding="UTF-8" ?>' . $html );
			$xpath = new DOMXPath( $doc );

			// Definición de las palabras clave configurables para la estructura custom (tradicional).
			$keywords = array(
				'operation'             => get_option( 'redsys_keyword_operation', 'Operación' ),
				'ncomercio'             => get_option( 'redsys_keyword_ncomercio', 'Nº comercio:' ),
				'nterminal'             => get_option( 'redsys_keyword_nterminal', 'Nº terminal:' ),
				'npedido'               => get_option( 'redsys_keyword_npedido', 'Nº pedido:' ),
				'importe'               => get_option( 'redsys_keyword_importe', 'Importe:' ),
				'divisa'                => get_option( 'redsys_keyword_divisa', 'Divisa:' ),
				'fecha'                 => get_option( 'redsys_keyword_fecha', 'Fecha:' ),
				'hora'                  => get_option( 'redsys_keyword_hora', 'Hora:' ),
				'indicador_pago_seguro' => get_option( 'redsys_keyword_indicador_pago_seguro', 'Indicador de pago seguro:' ),
				'numero_tarjeta'        => get_option( 'redsys_keyword_numero_tarjeta', 'Número tajeta:' ),
				'tipo_tarjeta'          => get_option( 'redsys_keyword_tipo_tarjeta', 'Tipo tarjeta:' ),
				'fecha_caducidad'       => get_option( 'redsys_keyword_fecha_caducidad', 'Fecha de caducidad:' ),
				'referencia_tarjeta'    => get_option( 'redsys_keyword_referencia_tarjeta', 'Referencia de tarjeta:' ),
				'pais_tarjeta'          => get_option( 'redsys_keyword_pais_tarjeta', 'País de la tarjeta:' ),
				'codigo_respuesta'      => get_option( 'redsys_keyword_codigo_respuesta', 'Código de respuesta:' ),
				'datos_comercio'        => get_option( 'redsys_keyword_datos_comercio', 'Datos del comercio:' ),
				'tipo_transaccion'      => get_option( 'redsys_keyword_tipo_transaccion', 'Tipo de transacción:' ),
				'idioma_cliente'        => get_option( 'redsys_keyword_idioma_cliente', 'Idioma del cliente:' ),
				'codigo_autorizacion'   => get_option( 'redsys_keyword_codigo_autorizacion', 'Código de autorización:' ),
				'marca_tarjeta'         => get_option( 'redsys_keyword_marca_tarjeta', 'Marca tarjeta:' ),
				'ds_merchant_cof_txnid' => get_option( 'redsys_keyword_ds_merchant_cof_txnid', 'Ds_Merchant_Cof_Txnid:' ),
				'metodo_pago_procesado' => get_option( 'redsys_keyword_metodo_pago_procesado', 'Método de pago procesado:' ),
				'server_url'            => get_option( 'redsys_keyword_server_url', 'Server URL:' ),
			);

			$details = array();
			foreach ( $keywords as $key => $kw ) {
				$query = "//b[contains(translate(text(), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), '" . strtolower( trim( $kw ) ) . "')]";
				$nodes = $xpath->query( $query );
				if ( $nodes->length > 0 ) {
					$b_node  = $nodes->item( 0 );
					$value   = '';
					$sibling = $b_node->nextSibling; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
					while ( $sibling && XML_TEXT_NODE !== $sibling->nodeType ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
						if ( $sibling->hasChildNodes() ) {
							$sibling = $sibling->firstChild; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
						} else {
							$sibling = $sibling->nextSibling; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
						}
					}
					if ( $sibling ) {
						$value = trim( $sibling->nodeValue ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
					}
					$details[ $key ] = $value;
					self::debug_log( "Custom Names - Extraído [$key]: $value" );
				} else {
					$details[ $key ] = '';
					self::debug_log( "Custom Names - No se encontró palabra clave para [$key]." );
				}
			}
			return $details;
		}

		/**
		 * Extrae los detalles de la transacción usando la estructura basada en "code".
		 *
		 * Se asume que el formato es similar a:
		 *   Ds_Card_Number:45488153****511<wbr>4;<br>
		 *   ...
		 *
		 * Se define un mapeo entre claves del correo y los meta keys ya utilizados.
		 *
		 * @param string $html Contenido HTML del correo.
		 * @return array Array asociativo con los detalles extraídos.
		 */
		public static function extract_transaction_details_code( $html ) {
			self::debug_log( 'Iniciando extract_transaction_details_code().' );

			// Elimina las etiquetas <wbr> en cualquier variante.
			$html = str_ireplace( array( '<wbr>', '<wbr/>', '<WBR>', '<WBR/>' ), '', $html );

			// Eliminar etiquetas innecesarias, salvo <br>.
			$text = strip_tags( $html, '<br>' );
			// Reemplazar <br> por saltos de línea.
			$text = str_ireplace( array( '<br>', '<br/>', '<br />' ), "\n", $text );
			// Dividir en líneas.
			$lines   = explode( "\n", $text );
			$details = array();

			// Mapeo entre claves del correo y los meta keys usados.
			$mapping = array(
				'Ds_Terminal'            => 'nterminal',
				'Ds_Response'            => 'codigo_respuesta',
				'Ds_Amount'              => 'importe',
				'Ds_SecurePayment'       => 'indicador_pago_seguro',
				'Ds_Merchant_Cof_Txnid'  => 'ds_merchant_cof_txnid',
				'Ds_Card_Country'        => 'pais_tarjeta',
				'Ds_Card_Brand'          => 'tipo_tarjeta',
				'Ds_ProcessedPayMethod'  => 'metodo_pago_procesado',
				'Ds_ConsumerLanguage'    => 'idioma_cliente',
				'Ds_Merchant_Identifier' => 'referencia_tarjeta',
				'Ds_Date'                => 'fecha',
				'Ds_ExpiryDate'          => 'fecha_caducidad',
				'Ds_MerchantData'        => 'datos_comercio', // Puede variar.
				'Ds_Order'               => 'npedido',
				'Ds_MerchantCode'        => 'ncomercio',
				'Ds_TransactionType'     => 'tipo_transaccion',
				'Ds_Hour'                => 'hora',
				'Ds_AuthorisationCode'   => 'codigo_autorizacion',
				'Ds_Currency'            => 'divisa',
				'Ds_Card_Number'         => 'numero_tarjeta',
			);

			foreach ( $lines as $line ) {
				$line = trim( $line );
				if ( empty( $line ) ) {
					continue;
				}
				// Usar una expresión regular non greedy para capturar hasta el primer ';'.
				if ( preg_match( '/^([\w_]+):\s*(.+?);/i', $line, $matches ) ) {
					$key   = $matches[1];
					$value = trim( $matches[2] );
					if ( isset( $mapping[ $key ] ) ) {
						$meta_key = $mapping[ $key ];
						// Si es el importe, dividirlo por 100.
						if ( 'importe' === $meta_key ) {
							$value = floatval( $value ) / 100;
							$value = number_format( $value, 2, '.', '' );
						}
						$details[ $meta_key ] = $value;
						self::debug_log( "Code - Extraído [$meta_key]: $value" );
					}
				}
			}
			return $details;
		}

		/**
		 * Función principal para extraer los detalles de la transacción.
		 *
		 * Se procesan ambas estructuras y se combinan los resultados.
		 * Para cada clave, si el valor extraído mediante el método CODE es no vacío, se usa ese valor;
		 * en caso contrario, se usa el obtenido con CUSTOM_NAMES.
		 *
		 * @param string $html Contenido HTML del correo.
		 * @return array Array asociativo con los detalles combinados.
		 */
		public static function extract_transaction_details( $html ) {
			self::debug_log( 'Iniciando extract_transaction_details().' );
			$custom_names = self::extract_transaction_details_custom_names( $html );
			$code_values  = self::extract_transaction_details_code( $html );

			$combined = array();
			$all_keys = array_unique( array_merge( array_keys( $custom_names ), array_keys( $code_values ) ) );
			foreach ( $all_keys as $key ) {
				$val_custom = isset( $custom_names[ $key ] ) ? trim( $custom_names[ $key ] ) : '';
				$val_code   = isset( $code_values[ $key ] ) ? trim( $code_values[ $key ] ) : '';
				// Si CODE tiene un valor, se usa; de lo contrario, se usa CUSTOM_NAMES.
				$combined[ $key ] = ( '' !== $val_code ) ? $val_code : $val_custom;
				self::debug_log( "Combined [$key]: " . $combined[ $key ] );
			}
			return $combined;
		}

		/**
		 * Muestra un enlace al correo de Redsys (post del CPT "redsys_emails") en la pantalla de edición de pedido.
		 *
		 * Aparece en la sección "General" del pedido, debajo de los datos principales.
		 * Requiere que se haya guardado en el meta '_redsys_email_post_id' el ID del post del correo.
		 *
		 * @param WC_Order $post_or_order_object Objeto del pedido.
		 */
		public static function show_redsys_email_in_order( $post_or_order_object ) {
			$order_id = ( $post_or_order_object instanceof WP_Post ) ? wc_get_order( $post_or_order_object->ID ) : $post_or_order_object;
			if ( WCRed()->is_redsys_order( $order_id ) ) {
				$order = wc_get_order( $order_id );
				// Obtenemos el ID del pedido.
				$email_post_id = WCRed()->get_email_id( $order_id );

				if ( ! empty( $email_post_id ) ) {
					// Generamos el enlace de edición al post de Redsys Emails.
					$edit_link = get_edit_post_link( $email_post_id );
					if ( $edit_link ) {
						echo '<h2 class="woocommerce-order-data__heading">' . esc_html__( 'Redsys Email ', 'woocommerce-redsys' ) . '<a href="' . esc_url( $edit_link ) . '" target="_blank">#' . (int) $email_post_id . '</a></h2> ';
					} else {
						// Por si el post se ha eliminado o no existe enlace.
						echo '<h2 class="woocommerce-order-data__heading">' . esc_html__( 'Redsys Email ', 'woocommerce-redsys' ) . '</h2> #' . (int) $email_post_id;
					}
				}
			}
		}
		/**
		 * Procesa el pedido después de recibir el correo de Redsys.
		 *
		 * Actualiza los metadatos del pedido, asigna taxonomías y añade comentarios.
		 *
		 * @param array $transaction_details Detalles de la transacción extraídos del correo.
		 * @param int   $email_post_id ID del post del CPT "redsys_emails".
		 */
		public static function process_order_after_email( $transaction_details, $email_post_id ) {
			if ( empty( $transaction_details['npedido'] ) ) {
				self::debug_log( 'No se encontró el número de pedido en los detalles de transacción.' );
				return;
			}
			$pedido = $transaction_details['npedido'];

			// Comprobar si es un "Add Method" (guardar token sin pedido).
			$transient     = $pedido . '_get_method';
			$is_add_method = WCRed()->get_redsys_transient( $transient );
			self::debug_log( '$is_add_method para pedido ' . $pedido . ': ' . var_export( $is_add_method, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			if ( 'yes' === $is_add_method ) {
				self::debug_log( 'It is Add Method. Calling save_token_imap( $email_post_id ).' );
				$save = self::save_token_imap( $email_post_id );
				if ( $save ) {
					self::debug_log( 'Token guardado con ID: ' . $save );
				}
				return;
			}

			$order_id_clean = WCRed()->clean_order_number( $pedido );
			$order          = wc_get_order( $order_id_clean );
			if ( ! $order ) {
				self::debug_log( 'No se encontró pedido para el número: ' . $pedido );
				return;
			} else {
				self::debug_log( 'Pedido encontrado con ID: ' . $order->get_id() );
			}

			// Actualizar metadatos del pedido.
			self::save_order_meta_from_transaction_details( $order, $transaction_details, $email_post_id );

			// Asignar taxonomías al CPT "redsys_emails" (asumiendo que $email_post_id es el ID del CPT).
			$status_term = ( isset( $transaction_details['codigo_autorizacion'] ) && trim( $transaction_details['codigo_autorizacion'] ) !== '' )
				? __( 'Authorized', 'woocommerce-redsys' )
				: __( 'Not Authorized', 'woocommerce-redsys' );
			$term        = term_exists( $status_term, 'redsys_email_status' );
			if ( ! $term ) {
				$term = wp_insert_term( $status_term, 'redsys_email_status' );
				if ( is_wp_error( $term ) ) {
					self::debug_log( 'Error insertando término de estado: ' . $term->get_error_message() );
				} else {
					self::debug_log( 'Término de estado insertado: ' . $status_term );
				}
			}
			wp_set_object_terms( $email_post_id, $status_term, 'redsys_email_status' );
			self::debug_log( "Estado asignado: {$status_term} para el CPT con ID: {$email_post_id}" );

			$transaction_code = '';
			if ( ! empty( $transaction_details['tipo_transaccion'] ) ) {
				$transaction_code = trim( $transaction_details['tipo_transaccion'] );
				self::debug_log( '$transaction_code: ' . $transaction_code );
			} elseif (
				! empty( $transaction_details['codigo_respuesta'] ) &&
				trim( $transaction_details['codigo_respuesta'] ) === '0000' &&
				! empty( $transaction_details['codigo_autorizacion'] )
			) {
				$transaction_code = '0';
				self::debug_log( 'Usando codigo_respuesta y codigo_autorizacion: se asigna transaction_code = 0' );
			}
			if ( '' !== $transaction_code ) {
				$transaction_desc = WCRed()->get_transaction_type_by_code( $transaction_code );
				if ( ! empty( $transaction_desc ) && __( 'Unknown transaction type code', 'woocommerce-redsys' ) !== $transaction_desc ) {
					$term = term_exists( $transaction_desc, 'redsys_email_transaction_type' );
					if ( ! $term ) {
						$term = wp_insert_term( $transaction_desc, 'redsys_email_transaction_type' );
						if ( is_wp_error( $term ) ) {
							self::debug_log( "Error insertando término para Transaction Type ($transaction_code): " . $term->get_error_message() );
						} else {
							self::debug_log( "Término insertado para Transaction Type ($transaction_code): $transaction_desc" );
						}
					} else {
						self::debug_log( "Término ya existe para Transaction Type ($transaction_code): $transaction_desc" );
					}
					wp_set_object_terms( $email_post_id, $transaction_desc, 'redsys_email_transaction_type', false );
					self::debug_log( "Transaction type '{$transaction_desc}' assigned to CPT post ID: {$email_post_id}" );
				} else {
					self::debug_log( "No se encontró un transaction type válido para el código: {$transaction_code}" );
				}
			} else {
				self::debug_log( 'No se encontró data para el tipo de transacción.' );
			}

			// Añadir comentarios al pedido.
			self::add_order_payment_complete_comments( $order, $transaction_details );

			// Completar o actualizar el estado del pedido.
			self::complete_order( $order );
		}
	}

endif;

// Instancia la clase para que se ejecute el constructor y se registren los hooks.
if ( class_exists( 'Redsys_Imap_Connection' ) ) {
	new Redsys_Imap_Connection();
}
