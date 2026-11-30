<?php
/**
 * Redsys REST client.
 *
 * Centraliza la autenticación y conexión vía REST con Redsys para que pueda
 * ser reutilizada por InSite, suscripciones, Apple Pay, Google Pay, etc.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 27.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Redsys_REST_Client
 */
class Redsys_REST_Client {
	/**
	 * Firma usada por Redsys REST.
	 */
	const SIGNATURE_VERSION = 'HMAC_SHA256_V1';

	/**
	 * Endpoint en producción.
	 *
	 * @var string
	 */
	protected $live_endpoint = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';

	/**
	 * Endpoint en entorno de pruebas.
	 *
	 * @var string
	 */
	protected $test_endpoint = 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';

	/**
	 * Endpoint iniciaPeticion en producción (EMV3DS / DCC).
	 *
	 * @var string
	 */
	protected $live_init_endpoint = 'https://sis.redsys.es/sis/rest/iniciaPeticionREST';

	/**
	 * Endpoint iniciaPeticion en entorno de pruebas (EMV3DS / DCC).
	 *
	 * @var string
	 */
	protected $test_init_endpoint = 'https://sis-t.redsys.es:25443/sis/rest/iniciaPeticionREST';

	/**
	 * Timeout de la petición REST.
	 *
	 * @var int
	 */
	protected $timeout = 45;

	/**
	 * Canal de log (handler existente en el plugin).
	 *
	 * @var string
	 */
	protected $log_source = 'redsys';

	/**
	 * Logger callback (usa el logger del plugin).
	 *
	 * @var callable|null
	 */
	protected $logger = null;

	/**
	 * Activa o desactiva el log.
	 *
	 * @var bool
	 */
	protected $debug = false;

	/**
	 * Configuración adicional para wp_remote_post.
	 *
	 * @var array
	 */
	protected $default_request_args = array(
		'method'      => 'POST',
		'timeout'     => 45,
		'httpversion' => '1.0',
	);

	/**
	 * Redsys_REST_Client constructor.
	 *
	 * @param array $args Opciones: live_endpoint, test_endpoint, timeout, debug, log_source, request_args.
	 */
	public function __construct( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'live_endpoint'      => $this->live_endpoint,
				'test_endpoint'      => $this->test_endpoint,
				'live_init_endpoint' => $this->live_init_endpoint,
				'test_init_endpoint' => $this->test_init_endpoint,
				'timeout'            => $this->timeout,
				'debug'              => $this->debug,
				'log_source'         => $this->log_source,
				'logger'             => null,
				'request_args'       => array(),
			)
		);

		$this->live_endpoint        = $args['live_endpoint'];
		$this->test_endpoint        = $args['test_endpoint'];
		$this->live_init_endpoint   = $args['live_init_endpoint'];
		$this->test_init_endpoint   = $args['test_init_endpoint'];
		$this->timeout              = absint( $args['timeout'] );
		$this->debug                = (bool) $args['debug'];
		$this->log_source           = $args['log_source'];
		$this->logger               = $args['logger'];
		$this->default_request_args = wp_parse_args(
			$args['request_args'],
			array_merge(
				$this->default_request_args,
				array(
					'timeout'    => $this->timeout,
					'user-agent' => 'WooCommerce_Redsys_Gateway ' . REDSYS_VERSION,
				)
			)
		);

		if ( null === $this->logger && function_exists( 'WCRed' ) ) {
			$this->logger = array( WCRed(), 'log' );
		}
	}

	/**
	 * Devuelve el endpoint adecuado según modo de pruebas.
	 *
	 * @param bool $test_mode True si se usa entorno de pruebas.
	 * @return string
	 */
	public function get_endpoint( $test_mode = false ) {
		return $test_mode ? $this->test_endpoint : $this->live_endpoint;
	}

	/**
	 * Devuelve el endpoint iniciaPeticion (inicio de flujo EMV3DS/DCC).
	 *
	 * @param bool $test_mode True si se usa entorno de pruebas.
	 * @return string
	 */
	public function get_init_endpoint( $test_mode = false ) {
		return $test_mode ? $this->test_init_endpoint : $this->live_init_endpoint;
	}

	/**
	 * Crea el payload firmado que espera Redsys REST.
	 *
	 * @param array  $merchant_params Parámetros DS_MERCHANT* sin codificar.
	 * @param string $secretsha256    Clave SHA-256 (en base64) del terminal.
	 * @return array                  Payload listo para enviar.
	 */
	public function build_signed_payload( $merchant_params, $secretsha256 ) {
		$api = new WooRedsysAPI();
		foreach ( $merchant_params as $key => $value ) {
			$api->set_parameter( $key, $value );
		}

		$params    = $api->create_merchant_parameters();
		$signature = $api->create_merchant_signature( $secretsha256 );

		$payload = array(
			'Ds_SignatureVersion'   => self::SIGNATURE_VERSION,
			'Ds_MerchantParameters' => $params,
			'Ds_Signature'          => $signature,
		);

		$this->log_debug( 'Payload firmado generado: ' . print_r( $payload, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		return $payload;
	}

	/**
	 * Envía una petición REST firmada y devuelve cuerpo y datos decodificados.
	 *
	 * @param array $payload    Resultado de build_signed_payload().
	 * @param bool  $test_mode  True para usar endpoint de pruebas.
	 * @param array $args       Args adicionales para wp_remote_post (headers, body_format, etc).
	 *
	 * @return array|WP_Error   Array con response, decoded_body y json si procede o WP_Error.
	 */
	public function send_request( $payload, $test_mode = false, $args = array() ) {
		$endpoint     = isset( $args['endpoint'] ) ? $args['endpoint'] : $this->get_endpoint( $test_mode );
		$body_format  = isset( $args['body_format'] ) ? $args['body_format'] : 'json'; // El manual REST exige Content-Type application/json.
		$request_args = wp_parse_args(
			$args,
			$this->default_request_args
		);

		if ( 'json' === $body_format ) {
			$request_args['body']    = wp_json_encode( $payload );
			$request_args['headers'] = isset( $request_args['headers'] ) ? $request_args['headers'] : array();
			$request_args['headers'] = wp_parse_args(
				$request_args['headers'],
				array( 'Content-Type' => 'application/json' )
			);
		} else {
			$request_args['body'] = $payload;
		}

		$this->log_debug(
			sprintf(
				'Enviando petición REST a %1$s con args: %2$s',
				$endpoint,
				print_r( $request_args, true ) // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			)
		);

		$response = wp_remote_post( $endpoint, $request_args );

		if ( is_wp_error( $response ) ) {
			$this->log_debug( 'Error en la llamada REST: ' . $response->get_error_message() );
			return $response;
		}

		$body          = wp_remote_retrieve_body( $response );
		$json_response = json_decode( $body, true );

		$this->log_debug(
			sprintf(
				'Respuesta REST: HTTP %1$s Body: %2$s',
				wp_remote_retrieve_response_code( $response ),
				$body
			)
		);

		return array(
			'response'     => $response,
			'body'         => $body,
			'json'         => $json_response,
			'decoded_body' => is_array( $json_response ) ? $json_response : array(),
		);
	}

	/**
	 * Decodifica Ds_MerchantParameters y comprueba firma de Redsys.
	 *
	 * @param array|string $response_data Array con Ds_MerchantParameters/Ds_Signature o JSON recibido.
	 * @param string       $secretsha256  Clave SHA-256 (en base64) del terminal.
	 *
	 * @return array|WP_Error Resultado con params, firma y flags, o WP_Error en caso de formato inválido.
	 */
	public function decode_and_validate_response( $response_data, $secretsha256 ) {

		if ( is_string( $response_data ) ) {
			$response_data = json_decode( $response_data, true );
		}

		if ( ! is_array( $response_data ) ) {
			return new WP_Error( 'redsys_rest_invalid_response', __( 'Invalid Redsys REST response format.', 'woocommerce-redsys' ) );
		}

		$this->log_debug( 'Respuesta REST recibida (sin procesar): ' . print_r( $response_data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Las respuestas de error solo contienen errorCode.
		if ( isset( $response_data['errorCode'] ) ) {
			$this->log_debug( 'Respuesta de error REST: errorCode ' . $response_data['errorCode'] );
			return array(
				'error'     => true,
				'errorCode' => $response_data['errorCode'],
				'valid'     => false,
				'params'    => array(),
			);
		}

		$merchant_params  = $response_data['Ds_MerchantParameters'] ?? '';
		$remote_signature = $response_data['Ds_Signature'] ?? '';

		if ( empty( $merchant_params ) || empty( $remote_signature ) ) {
			return new WP_Error( 'redsys_rest_missing_fields', __( 'Missing Ds_MerchantParameters or Ds_Signature in Redsys response.', 'woocommerce-redsys' ) );
		}

		$api           = new WooRedsysAPI();
		$decoded_json  = $api->decode_merchant_parameters( $merchant_params );
		$local_sign    = $api->create_merchant_signature_notif( $secretsha256, $merchant_params );
		$decoded_array = json_decode( $decoded_json, true );
		$is_valid      = $api->verify_signature_notif( $merchant_params, $remote_signature, $secretsha256 );

		$this->log_debug(
			sprintf(
				'Validando respuesta REST. Firma remota: %1$s | Firma local: %2$s | Válida: %3$s',
				$remote_signature,
				$local_sign,
				$is_valid ? 'sí' : 'no'
			)
		);

		$this->log_debug( 'Ds_MerchantParameters decodificados: ' . print_r( $decoded_array, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		return array(
			'params'     => $decoded_array,
			'raw_params' => $decoded_json,
			'signature'  => $remote_signature,
			'local_sign' => $local_sign,
			'valid'      => $is_valid,
		);
	}

	/**
	 * Log de depuración.
	 *
	 * @param string $message Mensaje a loguear.
	 */
	protected function log_debug( $message ) {
		if ( $this->debug && is_callable( $this->logger ) ) {
			call_user_func( $this->logger, $this->log_source, $message );
		}
	}
}
