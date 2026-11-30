<?php
/**
 * ACP REST endpoints: checkout + delegated payment + diagnostics.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @version 27.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ACP REST endpoints: checkout + delegated payment + diagnostics.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 */
final class Redsys_ACP_REST_Controller extends WP_REST_Controller {

	/**
	 * Register REST routes for ACP.
	 *
	 * Note: Non-static (matches WP_REST_Controller signature).
	 */
	public function register_routes(): void {
		$ns = 'redsys-acp/v1';

		$create_args   = self::get_session_create_args();
		$update_args   = self::get_session_update_args();
		$complete_args = self::get_session_complete_args();
		$cancel_args   = self::get_session_cancel_args();
		$delegate_args = self::get_payment_delegate_args();

		register_rest_route(
			$ns,
			'/checkout',
			array(
				'methods'             => WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'create_checkout' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $create_args,
			)
		);

		register_rest_route(
			$ns,
			'/checkout/(?P<id>[A-Za-z0-9_\-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'get_checkout' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
			)
		);

		register_rest_route(
			$ns,
			'/payment/delegate',
			array(
				'methods'             => WP_REST_Server::CREATABLE, // POST.
				'callback'            => array( $this, 'delegate_payment' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $delegate_args,
			)
		);

		// Diagnostics endpoint to verify wiring (routes, rewrite, gateways, mode).
		register_rest_route(
			$ns,
			'/diagnostics',
			array(
				'methods'             => WP_REST_Server::READABLE, // GET.
				'callback'            => array( $this, 'diagnostics' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
			)
		);
		// === ACP-compliant endpoints (Agentic Checkout) ===
		register_rest_route(
			$ns,
			'/checkout_sessions',
			array(
				'methods'             => WP_REST_Server::CREATABLE, // POST (create).
				'callback'            => array( $this, 'acp_create_session' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $create_args,
			)
		);

		register_rest_route(
			$ns,
			'/checkout_sessions/(?P<id>[A-Za-z0-9_\-]+)',
			array(
				'methods'             => WP_REST_Server::CREATABLE, // POST (update).
				'callback'            => array( $this, 'acp_update_session' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $update_args,
			)
		);

		register_rest_route(
			$ns,
			'/checkout_sessions/(?P<id>[A-Za-z0-9_\-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE, // GET (read).
				'callback'            => array( $this, 'acp_get_session' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
			)
		);

		register_rest_route(
			$ns,
			'/checkout_sessions/(?P<id>[A-Za-z0-9_\-]+)/complete',
			array(
				'methods'             => WP_REST_Server::CREATABLE, // POST (complete).
				'callback'            => array( $this, 'acp_complete_session' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $complete_args,
			)
		);

		register_rest_route(
			$ns,
			'/checkout_sessions/(?P<id>[A-Za-z0-9_\-]+)/cancel',
			array(
				'methods'             => WP_REST_Server::CREATABLE, // POST (cancel) - optional.
				'callback'            => array( $this, 'acp_cancel_session' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $cancel_args,
			)
		);

		// Woo Agentic Commerce compatible namespace.
		$agentic_ns = 'wc/agentic/v1';
		register_rest_route(
			$agentic_ns,
			'/checkout-sessions',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'agentic_create_session' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $create_args,
			)
		);
		register_rest_route(
			$agentic_ns,
			'/checkout-sessions/(?P<id>[A-Za-z0-9_\-]+)',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'agentic_update_session' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $update_args,
			)
		);
		register_rest_route(
			$agentic_ns,
			'/checkout-sessions/(?P<id>[A-Za-z0-9_\-]+)/complete',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'agentic_complete_session' ),
				'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				'args'                => $complete_args,
			)
		);
	}

	/**
	 * JSON Schema definition for the buyer object.
	 *
	 * @return array
	 */
	private static function buyer_schema(): array {
		return array(
			'type'                 => 'object',
			'additionalProperties' => true,
			'properties'           => array(
				'email'        => array(
					'type'   => 'string',
					'format' => 'email',
				),
				'first_name'   => array(
					'type'      => 'string',
					'maxLength' => 100,
				),
				'last_name'    => array(
					'type'      => 'string',
					'maxLength' => 100,
				),
				'name'         => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'phone_number' => array(
					'type'      => 'string',
					'maxLength' => 30,
				),
			),
		);
	}

	/**
	 * JSON Schema definition for an address object (billing/shipping).
	 *
	 * @param bool $required Whether the inner required fields apply.
	 * @return array
	 */
	private static function address_schema( bool $required = false ): array {
		$schema = array(
			'type'                 => 'object',
			'additionalProperties' => true,
			'properties'           => array(
				'name'        => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'first_name'  => array(
					'type'      => 'string',
					'maxLength' => 100,
				),
				'last_name'   => array(
					'type'      => 'string',
					'maxLength' => 100,
				),
				'line_one'    => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'line_two'    => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'address1'    => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'address_1'   => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'line1'       => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'address2'    => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'address_2'   => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'line2'       => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
				'city'        => array(
					'type'      => 'string',
					'maxLength' => 100,
				),
				'state'       => array(
					'type'      => 'string',
					'maxLength' => 100,
				),
				'country'     => array(
					'type'      => 'string',
					'pattern'   => '^[A-Za-z]{2}$',
					'minLength' => 2,
					'maxLength' => 2,
				),
				'postal_code' => array(
					'type'      => 'string',
					'maxLength' => 20,
				),
				'postcode'    => array(
					'type'      => 'string',
					'maxLength' => 20,
				),
				'zip'         => array(
					'type'      => 'string',
					'maxLength' => 20,
				),
			),
		);

		if ( $required ) {
			$schema['required'] = array( 'country' );
		}

		return $schema;
	}

	/**
	 * JSON Schema for /checkout_sessions create payload.
	 *
	 * @return array
	 */
	private static function get_session_create_args(): array {
		return array(
			'items'               => array(
				'description' => __( 'Line items for the checkout session.', 'woocommerce-redsys' ),
				'type'        => 'array',
				'required'    => true,
				'minItems'    => 1,
				'items'       => array(
					'type'                 => 'object',
					'additionalProperties' => true,
					'required'             => array( 'product_id' ),
					'properties'           => array(
						'product_id'   => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'variation_id' => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'quantity'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
					),
				),
			),
			'buyer'               => array(
				'description' => __( 'Buyer details.', 'woocommerce-redsys' ),
				'required'    => false,
			) + self::buyer_schema(),
			'fulfillment_address' => array(
				'description' => __( 'Shipping address.', 'woocommerce-redsys' ),
				'required'    => false,
			) + self::address_schema( false ),
			'billing_address'     => array(
				'description' => __( 'Billing address.', 'woocommerce-redsys' ),
				'required'    => false,
			) + self::address_schema( false ),
			'shipping_method'     => array(
				'description' => __( 'Selected shipping method id (method_id or method_id:instance_id).', 'woocommerce-redsys' ),
				'type'        => 'string',
				'required'    => false,
				'maxLength'   => 100,
			),
			'provider_id'         => array(
				'description' => __( 'Optional agent provider identifier (e.g., openai-chatgpt).', 'woocommerce-redsys' ),
				'type'        => 'string',
				'required'    => false,
				'maxLength'   => 64,
			),
		);
	}

	/**
	 * JSON Schema for /checkout_sessions/{id} update payload (everything optional).
	 *
	 * @return array
	 */
	private static function get_session_update_args(): array {
		$args = self::get_session_create_args();
		if ( isset( $args['items']['required'] ) ) {
			$args['items']['required'] = false;
		}
		if ( isset( $args['items']['minItems'] ) ) {
			unset( $args['items']['minItems'] );
		}
		return $args;
	}

	/**
	 * JSON Schema for /checkout_sessions/{id}/complete payload.
	 *
	 * @return array
	 */
	private static function get_session_complete_args(): array {
		return array(
			'payment_token' => array(
				'description' => __( 'Delegated payment token (when supported by the processor).', 'woocommerce-redsys' ),
				'type'        => 'string',
				'required'    => false,
				'maxLength'   => 512,
			),
			'method'        => array(
				'description' => __( 'Optional payment method hint.', 'woocommerce-redsys' ),
				'type'        => 'string',
				'enum'        => array( 'card', 'bizum' ),
				'required'    => false,
			),
		);
	}

	/**
	 * JSON Schema for /checkout_sessions/{id}/cancel payload.
	 *
	 * @return array
	 */
	private static function get_session_cancel_args(): array {
		return array(
			'reason' => array(
				'description' => __( 'Optional cancellation reason.', 'woocommerce-redsys' ),
				'type'        => 'string',
				'required'    => false,
				'maxLength'   => 255,
			),
		);
	}

	/**
	 * JSON Schema for /payment/delegate payload.
	 *
	 * @return array
	 */
	private static function get_payment_delegate_args(): array {
		return array(
			'checkout_id' => array(
				'description' => __( 'Existing ACP checkout id.', 'woocommerce-redsys' ),
				'type'        => 'string',
				'required'    => true,
				'maxLength'   => 64,
			),
			'method'      => array(
				'description' => __( 'Payment method to use at the gateway.', 'woocommerce-redsys' ),
				'type'        => 'string',
				'enum'        => array( 'card', 'bizum' ),
				'required'    => false,
				'default'     => 'card',
			),
		);
	}

	/**
	 * Create a new checkout session.
	 *
	 * @param WP_REST_Request $r The REST request object.
	 * @return WP_REST_Response The REST response object.
	 */
	public function create_checkout( WP_REST_Request $r ) {
		$payload = $r->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = array();
		}
		self::inject_authenticated_provider( $r, $payload );

		$response = Redsys_ACP_Checkout_Service::create( $payload );
		$response = rest_ensure_response( $response );
		if ( class_exists( 'Redsys_ACP_Auth' ) ) {
			$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
		}
		return $response;
	}

	/**
	 * Retrieve the status of an existing checkout session.
	 *
	 * @param WP_REST_Request $r The REST request object.
	 * @return WP_REST_Response The REST response object.
	 */
	public function get_checkout( WP_REST_Request $r ) {
		$id       = sanitize_text_field( $r['id'] ?? '' );
		$response = Redsys_ACP_Checkout_Service::status( $id );
		$response = rest_ensure_response( $response );
		if ( class_exists( 'Redsys_ACP_Auth' ) ) {
			$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
		}
		return $response;
	}

	/**
	 * Delegate payment via MCP to Redsys/Bizum HPP.
	 *
	 * @param WP_REST_Request $r The REST request object.
	 * @return WP_REST_Response The REST response object.
	 */
	public function delegate_payment( WP_REST_Request $r ) {
		$body = $r->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
		}
		$response = Redsys_ACP_Payment_Delegation::start( $body );
		$response = rest_ensure_response( $response );
		if ( class_exists( 'Redsys_ACP_Auth' ) ) {
			$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
		}
		return $response;
	}

	/**
	 * Diagnostics endpoint to verify wiring (routes, rewrite, gateways, mode).
	 *
	 * @param WP_REST_Request $r The REST request object.
	 * @return WP_REST_Response The REST response object.
	 */
	public function diagnostics( WP_REST_Request $r ) {
		// Gateways availability.
		$gateways       = function_exists( 'wc' ) && wc()->payment_gateways() ? wc()->payment_gateways()->payment_gateways() : array();
		$redsys_gw      = isset( $gateways['redsys'] ) ? $gateways['redsys'] : null;
		$bizum_gw       = isset( $gateways['bizumredsys'] ) ? $gateways['bizumredsys'] : null;
		$redsys_enabled = $redsys_gw && isset( $redsys_gw->enabled ) && 'yes' === $redsys_gw->enabled;
		$bizum_enabled  = $bizum_gw && isset( $bizum_gw->enabled ) && 'yes' === $bizum_gw->enabled;

		// Mode (test/prod) best-effort.
		$mode = null;
		if ( $redsys_gw && method_exists( $redsys_gw, 'get_option' ) ) {
			$mode = 'yes' === $redsys_gw->get_option( 'testmode', 'no' ) ? 'test' : 'production';
		}

		// Rewrite readiness: query var present? example URL.
		global $wp;
		$rewrite_ok           = is_object( $wp ) && isset( $wp->public_query_vars ) && in_array( 'acp_chk', (array) $wp->public_query_vars, true );
		$autopost_url_example = home_url( '/pay/acp/CHK_example' );

		// REST routes present?
		$routes    = rest_get_server() ? rest_get_server()->get_routes() : array();
		$ns_prefix = '/redsys-acp/v1';
		$routes_ok = isset( $routes[ "$ns_prefix/checkout" ] ) && isset( $routes[ "$ns_prefix/payment/delegate" ] );

		// MCP ability available?
		$mcp_available = function_exists( 'wp_register_ability' );

		// Endpoints for HPP (examples).
		$endpoint_card  = null;
		$endpoint_bizum = null;
		if ( $redsys_gw && method_exists( $redsys_gw, 'get_redsys_url_gateway' ) ) {
			// 0 as user_id is acceptable to just retrieve the base URL; gateway will resolve to env (test/prod).
			$endpoint_card = $redsys_gw->get_redsys_url_gateway( 0, 'rd' );
		}
		if ( $bizum_gw && method_exists( $bizum_gw, 'get_redsys_url_gateway' ) ) {
			$endpoint_bizum = $bizum_gw->get_redsys_url_gateway( 0, 'rd' );
		}

		$response = rest_ensure_response(
			array(
				'plugin'            => 'woocommerce-gateway-redsys',
				'routes_registered' => (bool) $routes_ok,
				'rewrite'           => array(
					'query_var_present' => (bool) $rewrite_ok,
					'example_url'       => $autopost_url_example,
				),
				'gateways'          => array(
					'redsys' => array(
						'enabled'          => (bool) $redsys_enabled,
						'class'            => $redsys_gw ? get_class( $redsys_gw ) : null,
						'endpoint_example' => $endpoint_card,
						'mode'             => $mode,
					),
					'bizum'  => array(
						'enabled'          => (bool) $bizum_enabled,
						'class'            => $bizum_gw ? get_class( $bizum_gw ) : null,
						'endpoint_example' => $endpoint_bizum,
					),
				),
				'mcp'               => array(
					'available' => (bool) $mcp_available,
				),
			)
		);
		if ( class_exists( 'Redsys_ACP_Auth' ) ) {
			$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
		}
		return $response;
	}
	/**
	 * ACP: Create a checkout session (POST /checkout_sessions).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function acp_create_session( WP_REST_Request $r ) {
		$payload = $r->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = array();
		}
		self::inject_authenticated_provider( $r, $payload );

		// Delegate to service. Service should return ACP-shaped cart state.
		if ( method_exists( 'Redsys_ACP_Checkout_Service', 'create' ) ) {
			$response = Redsys_ACP_Checkout_Service::create( $payload );
			$response = rest_ensure_response( $response );
			if ( class_exists( 'Redsys_ACP_Auth' ) ) {
				$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
			}
			return $response;
		}

		return new WP_Error(
			'redsys_acp_not_implemented',
			'ACP create is not implemented on this site.',
			array( 'status' => 501 )
		);
	}

	/**
	 * ACP: Update a checkout session (POST /checkout_sessions/{id}).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function acp_update_session( WP_REST_Request $r ) {
		$id      = sanitize_text_field( $r['id'] ?? '' );
		$payload = $r->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = array();
		}
		self::inject_authenticated_provider( $r, $payload );

		if ( method_exists( 'Redsys_ACP_Checkout_Service', 'update' ) ) {
			$response = Redsys_ACP_Checkout_Service::update( $id, $payload );
			$response = rest_ensure_response( $response );
			if ( class_exists( 'Redsys_ACP_Auth' ) ) {
				$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
			}
			return $response;
		}

		return new WP_Error(
			'redsys_acp_not_implemented',
			'ACP update is not implemented on this site.',
			array( 'status' => 501 )
		);
	}

	/**
	 * ACP: Read a checkout session (GET /checkout_sessions/{id}).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function acp_get_session( WP_REST_Request $r ) {
		$id = sanitize_text_field( $r['id'] ?? '' );

		if ( method_exists( 'Redsys_ACP_Checkout_Service', 'status' ) ) {
			$response = Redsys_ACP_Checkout_Service::status( $id );
			$response = rest_ensure_response( $response );
			if ( class_exists( 'Redsys_ACP_Auth' ) ) {
				$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
			}
			return $response;
		}

		return new WP_Error(
			'redsys_acp_not_implemented',
			'ACP read is not implemented on this site.',
			array( 'status' => 501 )
		);
	}

	/**
	 * ACP: Complete a checkout session (POST /checkout_sessions/{id}/complete).
	 *
	 * Phase 5.A behaviour: when the session is ready for payment the response is
	 * `requires_action` with `action.type=redirect_to_url` pointing at the signed
	 * `/pay/acp/{id}` handoff. When Redsys publishes Delegated Payment Tokens
	 * (Phase 5.B) the same endpoint will consume `payment_token` and finalize the
	 * charge inline.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function acp_complete_session( WP_REST_Request $r ) {
		$id      = sanitize_text_field( $r['id'] ?? '' );
		$payload = $r->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = array();
		}

		if ( method_exists( 'Redsys_ACP_Checkout_Service', 'complete' ) ) {
			$response = Redsys_ACP_Checkout_Service::complete( $id, $payload );
			$response = rest_ensure_response( $response );
			if ( class_exists( 'Redsys_ACP_Auth' ) ) {
				$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
			}
			return $response;
		}

		return new WP_Error(
			'redsys_acp_not_supported',
			'ACP complete is not available (Delegated payments not supported yet).',
			array( 'status' => 501 )
		);
	}

	/**
	 * ACP: Cancel a checkout session (POST /checkout_sessions/{id}/cancel).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function acp_cancel_session( WP_REST_Request $r ) {
		$id      = sanitize_text_field( $r['id'] ?? '' );
		$payload = $r->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = array();
		}

		if ( method_exists( 'Redsys_ACP_Checkout_Service', 'cancel' ) ) {
			$response = Redsys_ACP_Checkout_Service::cancel( $id, $payload );
			$response = rest_ensure_response( $response );
			if ( class_exists( 'Redsys_ACP_Auth' ) ) {
				$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
			}
			return $response;
		}

		return new WP_Error(
			'redsys_acp_not_implemented',
			'ACP cancel is not implemented on this site.',
			array( 'status' => 501 )
		);
	}

	/**
	 * Agentic (Woo core compatible) create checkout session.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function agentic_create_session( WP_REST_Request $r ) {
		$response = $this->acp_create_session( $r );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return $this->format_agentic_response( $response, $r );
	}

	/**
	 * Agentic update checkout session.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function agentic_update_session( WP_REST_Request $r ) {
		$response = $this->acp_update_session( $r );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return $this->format_agentic_response( $response, $r );
	}

	/**
	 * Agentic complete checkout session.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function agentic_complete_session( WP_REST_Request $r ) {
		$response = $this->acp_complete_session( $r );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return $this->format_agentic_response( $response, $r );
	}

	/**
	 * Normalize response to Woo Agentic schema.
	 *
	 * @param WP_REST_Response|array $response Response.
	 * @param WP_REST_Request        $r        Request.
	 * @return WP_REST_Response
	 */
	private function format_agentic_response( $response, WP_REST_Request $r ): WP_REST_Response {
		$data = is_object( $response ) && method_exists( $response, 'get_data' ) ? $response->get_data() : $response;
		if ( method_exists( 'Redsys_ACP_Checkout_Service', 'to_agentic_state' ) && is_array( $data ) ) {
			// requires_action carries an action.url that must reach the agent
			// untouched. Rebuilding the state from the order would erase it.
			$is_requires_action = isset( $data['status'] ) && 'requires_action' === $data['status'];
			if ( ! $is_requires_action ) {
				if ( isset( $data['checkout_id'] ) ) {
					$agentic  = Redsys_ACP_Checkout_Service::to_agentic_state_from_checkout_id( (string) $data['checkout_id'] );
					$response = rest_ensure_response( $agentic );
				} elseif ( isset( $data['status'] ) && isset( $data['totals'] ) ) {
					$agentic  = Redsys_ACP_Checkout_Service::to_agentic_state_from_data( $data );
					$response = rest_ensure_response( $agentic );
				}
			}
		}
		if ( class_exists( 'Redsys_ACP_Auth' ) ) {
			$response = Redsys_ACP_Auth::decorate_response_headers( $response, $r );
		}
		return $response;
	}

	/**
	 * Copy the bearer-derived provider id (set by Redsys_ACP_Auth) into the
	 * payload under `_acp_provider_id` so the service layer can prefer the
	 * trusted identity over a client-supplied `provider_id`.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param array           $payload Payload (passed by reference).
	 * @return void
	 */
	private static function inject_authenticated_provider( WP_REST_Request $request, array &$payload ): void {
		$provider_id = (string) $request->get_param( '_acp_provider_id' );
		if ( '' !== $provider_id ) {
			$payload['_acp_provider_id'] = $provider_id;
		}
	}
}
