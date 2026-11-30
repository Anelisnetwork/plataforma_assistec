<?php
/**
 * REST controller for the Redsys app proxy.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @since 28.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redsys_App_REST_Controller.
 */
class Redsys_App_REST_Controller {
	/**
	 * Namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'redsys-app/v1';

	/**
	 * API client.
	 *
	 * @var Redsys_App_Api_Client
	 */
	protected $api_client;

	/**
	 * Redsys_App_REST_Controller constructor.
	 *
	 * @param Redsys_App_Api_Client $api_client Client.
	 */
	public function __construct( Redsys_App_Api_Client $api_client ) {
		$this->api_client = $api_client;
	}

	/**
	 * Registers routes.
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/login',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_login' ),
				'permission_callback' => array( $this, 'public_permissions' ),
				'args'                => array(),
			)
		);

		register_rest_route(
			$this->namespace,
			'/register-device',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_register_device' ),
				'permission_callback' => array( $this, 'public_permissions' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/user-roles',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'handle_user_roles' ),
				'permission_callback' => array( $this, 'authenticated_permissions' ),
			)
		);
	}

	/**
	 * Permissions for public endpoints (requires feature enabled + HTTPS).
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return true|WP_Error
	 */
	public function public_permissions( ?WP_REST_Request $request = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Request is optional for compatibility.
		if ( ! $this->api_client->is_enabled() ) {
			return new WP_Error( 'redsys_app_disabled', __( 'Redsys app proxy is disabled.', 'woocommerce-redsys' ), array( 'status' => 403 ) );
		}

		if ( ! $this->is_https() ) {
			return new WP_Error( 'redsys_app_https_required', __( 'HTTPS is required for Redsys app endpoints.', 'woocommerce-redsys' ), array( 'status' => 403 ) );
		}

		$license_check = $this->validate_license();
		if ( is_wp_error( $license_check ) ) {
			return $license_check;
		}

		return true;
	}

	/**
	 * Permissions for authenticated endpoints.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return true|WP_Error
	 */
	public function authenticated_permissions( ?WP_REST_Request $request = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Request is optional for compatibility.
		$common_permissions = $this->public_permissions();
		if ( is_wp_error( $common_permissions ) ) {
			return $common_permissions;
		}

		$user = wp_get_current_user();
		if ( empty( $user ) || 0 === $user->ID ) {
			return new WP_Error( 'redsys_app_auth_required', __( 'Authentication required.', 'woocommerce-redsys' ), array( 'status' => 401 ) );
		}

		return true;
	}

	/**
	 * Handles login proxy.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_login( WP_REST_Request $request ) {
		$params   = $this->get_json_params( $request );
		$username = isset( $params['username'] ) ? sanitize_text_field( wp_unslash( $params['username'] ) ) : '';
		$password = isset( $params['password'] ) ? (string) $params['password'] : '';

		if ( '' === $username || '' === $password ) {
			return new WP_Error( 'redsys_app_missing_credentials', __( 'Username and password are required.', 'woocommerce-redsys' ), array( 'status' => 400 ) );
		}

		$user = wp_authenticate( $username, $password );
		if ( is_wp_error( $user ) ) {
			return new WP_Error( 'redsys_app_invalid_credentials', __( 'Invalid username or password.', 'woocommerce-redsys' ), array( 'status' => 401 ) );
		}

		$site_domain = $this->api_client->get_site_domain();
		if ( is_wp_error( $site_domain ) ) {
			return $site_domain;
		}

		$response = $this->api_client->send_signed_post(
			'/v1/auth',
			array(
				'username'    => $username,
				'password'    => $password,
				'license_key' => $this->api_client->get_license_key(),
				'site_domain' => $site_domain,
			),
			array(
				'mask_fields' => array( 'password', 'license_key' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = isset( $response['json'] ) ? $response['json'] : array();
		if ( isset( $data['license_key'] ) ) {
			unset( $data['license_key'] );
		}

		return rest_ensure_response( $data );
	}

	/**
	 * Handles device registration proxy.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_register_device( WP_REST_Request $request ) {
		$params       = $this->get_json_params( $request );
		$device_token = isset( $params['device_token'] ) ? sanitize_text_field( wp_unslash( $params['device_token'] ) ) : '';
		$platform     = isset( $params['platform'] ) ? sanitize_text_field( wp_unslash( $params['platform'] ) ) : '';
		$app_version  = isset( $params['app_version'] ) ? sanitize_text_field( wp_unslash( $params['app_version'] ) ) : '';
		$locale       = isset( $params['locale'] ) ? sanitize_text_field( wp_unslash( $params['locale'] ) ) : '';
		$roles        = $this->sanitize_roles( isset( $params['roles'] ) ? $params['roles'] : array() );

		if ( '' === $device_token || '' === $platform ) {
			return new WP_Error( 'redsys_app_missing_device_data', __( 'Device token and platform are required.', 'woocommerce-redsys' ), array( 'status' => 400 ) );
		}

		$bearer_token = $this->get_bearer_token( $request, $params );
		if ( '' === $bearer_token ) {
			return new WP_Error( 'redsys_app_missing_bearer', __( 'Bearer token is required to register the device.', 'woocommerce-redsys' ), array( 'status' => 401 ) );
		}

		$payload = array(
			'device_token'     => $device_token,
			'platform'         => $platform,
			'apns_environment' => $this->api_client->get_apns_environment(),
			'app_version'      => $app_version,
			'locale'           => $locale,
			'roles'            => $roles,
		);

		$response = $this->api_client->send_signed_post(
			'/v1/push/register-device',
			$payload,
			array(
				'headers'     => array(
					'Authorization' => 'Bearer ' . $bearer_token,
				),
				'mask_fields' => array( 'device_token' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return rest_ensure_response( isset( $response['json'] ) ? $response['json'] : array() );
	}

	/**
	 * Returns app roles for the authenticated user.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_user_roles( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Signature required by WP REST.
		$user = wp_get_current_user();
		if ( empty( $user ) || 0 === $user->ID ) {
			return new WP_Error( 'redsys_app_auth_required', __( 'Authentication required.', 'woocommerce-redsys' ), array( 'status' => 401 ) );
		}

		$roles = $this->get_user_app_roles( $user->ID );

		return rest_ensure_response(
			array(
				'roles' => $roles,
			)
		);
	}

	/**
	 * Ensures license and feature are ready.
	 *
	 * @return true|WP_Error
	 */
	protected function validate_license() {
		$license_key = $this->api_client->get_license_key();
		if ( '' === $license_key ) {
			return new WP_Error( 'redsys_app_missing_license', __( 'Redsys license key is required to talk with the API.', 'woocommerce-redsys' ), array( 'status' => 400 ) );
		}

		if ( function_exists( 'WCRed' ) && is_callable( array( WCRed(), 'check_product_key' ) ) ) {
			$is_active = WCRed()->check_product_key();
			if ( true !== $is_active ) {
				return new WP_Error( 'redsys_app_license_inactive', __( 'The Redsys license for this site is not active.', 'woocommerce-redsys' ), array( 'status' => 403 ) );
			}
		}

		return true;
	}

	/**
	 * Returns JSON params from the current request.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return array
	 */
	protected function get_json_params( ?WP_REST_Request $request = null ) {
		if ( $request instanceof WP_REST_Request ) {
			$params = $request->get_json_params();
			return is_array( $params ) ? $params : array();
		}

		$params = json_decode( file_get_contents( 'php://input' ), true ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- REST payload.
		return is_array( $params ) ? $params : array();
	}

	/**
	 * Checks if the current request is HTTPS (site or request).
	 *
	 * @return bool
	 */
	protected function is_https() {
		if ( is_ssl() ) {
			return true;
		}

		$scheme = wp_parse_url( home_url(), PHP_URL_SCHEME );
		return 'https' === $scheme;
	}

	/**
	 * Extracts bearer token from Authorization header or body.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param array           $params  JSON params.
	 * @return string
	 */
	protected function get_bearer_token( WP_REST_Request $request, $params ) {
		$header = $request->get_header( 'authorization' );
		if ( empty( $header ) ) {
			$header = $request->get_header( 'Authorization' );
		}

		if ( is_string( $header ) && 0 === stripos( $header, 'bearer ' ) ) {
			return trim( substr( $header, 7 ) );
		}

		if ( isset( $params['token'] ) ) {
			return sanitize_text_field( wp_unslash( $params['token'] ) );
		}

		return '';
	}

	/**
	 * Retrieves sanitized app roles from user meta.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	protected function get_user_app_roles( $user_id ) {
		$stored = get_user_meta( $user_id, 'redsys_app_roles', true );

		if ( empty( $stored ) ) {
			return array();
		}

		if ( is_string( $stored ) ) {
			$decoded = json_decode( $stored, true );
			$stored  = is_array( $decoded ) ? $decoded : array( $stored );
		}

		$sanitized = array();
		if ( is_array( $stored ) ) {
			foreach ( $stored as $role ) {
				$role = sanitize_text_field( (string) $role );
				if ( '' !== $role ) {
					$sanitized[] = $role;
				}
			}
		}

		return array_values( array_unique( $sanitized ) );
	}

	/**
	 * Normalizes roles from request.
	 *
	 * @param mixed $roles Roles.
	 * @return array
	 */
	protected function sanitize_roles( $roles ) {
		if ( empty( $roles ) ) {
			return array();
		}

		if ( is_string( $roles ) ) {
			$decoded = json_decode( $roles, true );
			$roles   = is_array( $decoded ) ? $decoded : array( $roles );
		}

		$sanitized = array();
		if ( is_array( $roles ) ) {
			foreach ( $roles as $role ) {
				$role = sanitize_text_field( (string) $role );
				if ( '' !== $role ) {
					$sanitized[] = $role;
				}
			}
		}

		return array_values( array_unique( $sanitized ) );
	}
}
