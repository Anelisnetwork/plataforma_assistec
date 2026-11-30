<?php
/**
 * UCP MCP transport binding.
 *
 * Implements the second wire binding for the shopping service per the UCP
 * spec (`ucp.dev/2026-04-08/services/shopping/mcp.openrpc.json`). The
 * transport is the "streamable HTTP" subset of the Model Context Protocol,
 * which for our purposes degrades to plain JSON-RPC 2.0 over a single POST
 * endpoint.
 *
 * Endpoint:
 *   POST /wp-json/redsys-ucp/mcp/v1
 *
 * Methods accepted:
 *   - `initialize`   handshake. Returns server info + protocol version.
 *   - `tools/list`   enumerate the active capabilities as MCP tools.
 *   - `tools/call`   dispatch a tool by name into the existing REST
 *                    capability handlers.
 *
 * Tool naming follows the openrpc method names from the spec:
 *   create_checkout, get_checkout, update_checkout, complete_checkout,
 *   cancel_checkout, create_cart, get_cart, update_cart, cancel_cart,
 *   search_catalog, lookup_catalog, get_order, get_product.
 *
 * The dispatcher is a thin wrapper: it synthesizes a `WP_REST_Request`
 * against the existing handler, propagates the Bearer token + UCP-Agent
 * header so per-tool scope checks and the response envelope intersection
 * keep working, and then unwraps the `WP_REST_Response` payload as the
 * JSON-RPC `result`. WP_Error responses become JSON-RPC errors with the
 * UCP error code in `data.code`.
 *
 * Auth: the route is registered with an open `permission_callback` because
 * each method has its own scope requirement; the actual scope check runs
 * inside `dispatch_tool()` before invoking the handler.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_MCP_Server' ) ) :

	/**
	 * Class Redsys_UCP_MCP_Server
	 */
	final class Redsys_UCP_MCP_Server {

		const NAMESPACE        = 'redsys-ucp/mcp/v1';
		const PROTOCOL_VERSION = '2025-06-18';
		const SERVER_NAME      = 'redsys-ucp-shopping';
		const SERVER_VERSION   = '1.0.0';
		const TOOLS_CACHE_KEY  = 'redsys_ucp_mcp_tools_v1';
		const TOOLS_CACHE_TTL  = 60;
		const JSONRPC_VERSION  = '2.0';

		/**
		 * Standard JSON-RPC 2.0 error codes.
		 */
		const ERR_PARSE            = -32700;
		const ERR_INVALID_REQUEST  = -32600;
		const ERR_METHOD_NOT_FOUND = -32601;
		const ERR_INVALID_PARAMS   = -32602;
		const ERR_INTERNAL         = -32603;

		// Implementation-defined server errors (-32000 to -32099).
		const ERR_SERVER = -32000;

		/**
		 * Register the REST route. Single endpoint for the whole binding.
		 *
		 * @return void
		 */
		public function register_routes(): void {
			register_rest_route(
				self::NAMESPACE,
				'/',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_dispatch' ),
					'permission_callback' => array( $this, 'public_endpoint_permission' ),
				)
			);
		}

		/**
		 * Permission callback for the public MCP JSON-RPC endpoint.
		 *
		 * The MCP binding is a single JSON-RPC endpoint that must be reachable
		 * without a WordPress session: it performs its own authentication and
		 * the `tools/*` methods enforce their own capability checks inside the
		 * dispatcher, returning protocol-level JSON-RPC errors (status always
		 * 200) rather than a bare REST 401. A named callback is used instead
		 * of `__return_true` to make the public access model explicit.
		 *
		 * @return true
		 */
		public function public_endpoint_permission(): bool {
			return true;
		}

		/**
		 * REST adapter: receive the HTTP POST, decode JSON-RPC, hand off to
		 * `handle()`, and emit the JSON-RPC result/error as a 200 (per spec
		 * the status code is always 200; transport-level failures become
		 * JSON-RPC errors). Notifications (no `id`) return 204.
		 *
		 * @param WP_REST_Request $request Inbound HTTP request.
		 * @return WP_REST_Response
		 */
		public function rest_dispatch( WP_REST_Request $request ): WP_REST_Response {
			if ( ! Redsys_UCP_Installer::is_ucp_enabled() || ! Redsys_UCP_Installer::is_mcp_transport_enabled() ) {
				return new WP_REST_Response(
					self::error_response( null, self::ERR_SERVER, 'MCP transport is disabled.', array( 'status' => 503 ) ),
					200
				);
			}

			$body = $request->get_body();
			if ( ! is_string( $body ) || '' === $body ) {
				$payload = $request->get_json_params();
			} else {
				$payload = json_decode( $body, true );
				if ( null === $payload && JSON_ERROR_NONE !== json_last_error() ) {
					return new WP_REST_Response(
						self::error_response( null, self::ERR_PARSE, 'Parse error: ' . json_last_error_msg() ),
						200
					);
				}
			}

			// Batch requests: array of objects. We honor the JSON-RPC 2.0
			// batch spec by mapping over the entries; notifications are
			// dropped from the response array.
			if ( is_array( $payload ) && self::is_batch( $payload ) ) {
				$out = array();
				foreach ( $payload as $entry ) {
					if ( ! is_array( $entry ) ) {
						$out[] = self::error_response( null, self::ERR_INVALID_REQUEST, 'Invalid batch entry.' );
						continue;
					}
					$response = $this->handle( $entry, $request );
					if ( null !== $response ) {
						$out[] = $response;
					}
				}
				if ( empty( $out ) ) {
					return new WP_REST_Response( null, 204 );
				}
				return new WP_REST_Response( $out, 200 );
			}

			if ( ! is_array( $payload ) ) {
				return new WP_REST_Response(
					self::error_response( null, self::ERR_INVALID_REQUEST, 'Request must be a JSON object or array.' ),
					200
				);
			}

			$response = $this->handle( $payload, $request );
			if ( null === $response ) {
				return new WP_REST_Response( null, 204 );
			}
			return new WP_REST_Response( $response, 200 );
		}

		/**
		 * Handle a single JSON-RPC envelope. Returns null for notifications
		 * (no `id`), otherwise the JSON-RPC result/error array.
		 *
		 * @param array           $envelope JSON-RPC envelope.
		 * @param WP_REST_Request $request  Inbound transport request (for headers/auth).
		 * @return array|null
		 */
		public function handle( array $envelope, WP_REST_Request $request ): ?array {
			$has_id = array_key_exists( 'id', $envelope );
			$id     = $has_id ? $envelope['id'] : null;

			$jsonrpc = isset( $envelope['jsonrpc'] ) ? (string) $envelope['jsonrpc'] : '';
			if ( self::JSONRPC_VERSION !== $jsonrpc ) {
				return $has_id ? self::error_response( $id, self::ERR_INVALID_REQUEST, 'Missing or invalid "jsonrpc" version.' ) : null;
			}

			$method = isset( $envelope['method'] ) && is_string( $envelope['method'] ) ? $envelope['method'] : '';
			if ( '' === $method ) {
				return $has_id ? self::error_response( $id, self::ERR_INVALID_REQUEST, 'Missing "method".' ) : null;
			}

			$params = isset( $envelope['params'] ) && is_array( $envelope['params'] ) ? $envelope['params'] : array();

			switch ( $method ) {
				case 'initialize':
					return $has_id ? self::success_response( $id, $this->initialize_result( $params ) ) : null;

				case 'tools/list':
					return $has_id ? self::success_response( $id, array( 'tools' => self::tools_descriptor() ) ) : null;

				case 'tools/call':
					$result = $this->dispatch_tool( $params, $request );
					if ( ! $has_id ) {
						return null;
					}
					if ( isset( $result['__error__'] ) ) {
						$err = $result['__error__'];
						return self::error_response( $id, (int) $err['code'], (string) $err['message'], isset( $err['data'] ) ? (array) $err['data'] : null );
					}
					return self::success_response( $id, $result );

				case 'notifications/initialized':
					// Notification with no expected reply.
					return null;
			}

			return $has_id ? self::error_response( $id, self::ERR_METHOD_NOT_FOUND, 'Method not found: ' . $method ) : null;
		}

		/**
		 * Build the `initialize` response. The MCP handshake requires the
		 * server to advertise its protocol version, capabilities and
		 * server info.
		 *
		 * @param array $params Client-supplied initialize params.
		 * @return array
		 */
		private function initialize_result( array $params ): array {
			$client_version = isset( $params['protocolVersion'] ) ? (string) $params['protocolVersion'] : '';
			return array(
				'protocolVersion' => '' === $client_version ? self::PROTOCOL_VERSION : $client_version,
				'capabilities'    => array(
					'tools' => array( 'listChanged' => false ),
				),
				'serverInfo'      => array(
					'name'    => self::SERVER_NAME,
					'version' => self::SERVER_VERSION,
				),
				'instructions'    => 'Call tools/list to enumerate UCP shopping tools, then tools/call with name + arguments. Each tool maps 1:1 to the matching ucp.dev openrpc method.',
			);
		}

		/**
		 * Compose the MCP `tools` array. Result is cached in a transient for
		 * 60 seconds; the cache is keyed by capability toggle state so a
		 * merchant flipping a capability off invalidates the entry.
		 *
		 * @return array<int,array>
		 */
		public static function tools_descriptor(): array {
			$cache_key = self::tools_cache_key();
			$cached    = WCRed()->get_redsys_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}

			$tools = array();
			foreach ( self::tool_definitions() as $tool ) {
				if ( ! self::is_tool_available( (string) $tool['name'] ) ) {
					continue;
				}
				$tools[] = array(
					'name'        => (string) $tool['name'],
					'description' => (string) $tool['description'],
					'inputSchema' => $tool['inputSchema'],
				);
			}

			WCRed()->set_redsys_transient( $cache_key, $tools, self::TOOLS_CACHE_TTL );

			/**
			 * Filter the MCP tools list. Lets vendor extensions register
			 * additional tools or strip ones the merchant does not want
			 * exposed via MCP.
			 *
			 * @param array $tools Tools array.
			 */
			return (array) apply_filters( 'redsys_ucp_mcp_tools', $tools );
		}

		/**
		 * Dispatch a tool call. Resolves scope, builds a synthetic
		 * `WP_REST_Request`, invokes the matching capability handler and
		 * serializes the response.
		 *
		 * @param array           $params  JSON-RPC params (must contain `name` + `arguments`).
		 * @param WP_REST_Request $request Inbound transport request (for auth headers).
		 * @return array Either the result payload or `['__error__' => ...]`.
		 */
		private function dispatch_tool( array $params, WP_REST_Request $request ): array {
			$name = isset( $params['name'] ) && is_string( $params['name'] ) ? $params['name'] : '';
			if ( '' === $name ) {
				return self::tool_error( self::ERR_INVALID_PARAMS, 'Missing tool name.' );
			}
			$arguments = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();

			$tool = self::find_tool( $name );
			if ( null === $tool ) {
				return self::tool_error( self::ERR_METHOD_NOT_FOUND, 'Unknown tool: ' . $name );
			}
			if ( ! self::is_tool_available( $name ) ) {
				return self::tool_error( self::ERR_SERVER, 'Tool capability is disabled.', array( 'status' => 503 ) );
			}

			// Build the synthetic request first so the auth check has a
			// stable target to write the OAuth context onto.
			$inner = self::build_inner_request( $tool, $arguments, $request );

			$auth = self::authorize( $inner, (string) $tool['scope'] );
			if ( true !== $auth ) {
				return $auth;
			}

			try {
				$result = call_user_func( $tool['callback'], $inner );
			} catch ( \Throwable $e ) {
				return self::tool_error(
					self::ERR_INTERNAL,
					'Internal error.',
					array(
						'message' => $e->getMessage(),
					)
				);
			}

			if ( $result instanceof WP_Error ) {
				$code   = (string) $result->get_error_code();
				$status = 500;
				$data   = $result->get_error_data();
				if ( is_array( $data ) && isset( $data['status'] ) ) {
					$status = (int) $data['status'];
				}
				$jsonrpc_code = self::map_status_to_jsonrpc( $status );
				return self::tool_error(
					$jsonrpc_code,
					$result->get_error_message(),
					array(
						'code'   => $code,
						'status' => $status,
					)
				);
			}

			if ( $result instanceof WP_REST_Response ) {
				$payload = $result->get_data();
				return is_array( $payload ) ? $payload : array( 'value' => $payload );
			}

			if ( is_array( $result ) ) {
				return $result;
			}

			return array( 'value' => $result );
		}

		/**
		 * Build a synthetic `WP_REST_Request` mirroring the underlying REST
		 * shape. The handler reads `id`, JSON body and the OAuth context
		 * exactly the same way it does on the wire.
		 *
		 * The setters are guarded with `method_exists` and a property-
		 * write fallback so the binding stays compatible with the slimmer
		 * `WP_REST_Request` test stubs that ship with each unit test file.
		 *
		 * @param array           $tool      Tool descriptor.
		 * @param array           $arguments JSON-RPC arguments.
		 * @param WP_REST_Request $request   Transport request (for headers).
		 * @return WP_REST_Request
		 */
		private static function build_inner_request( array $tool, array $arguments, WP_REST_Request $request ): WP_REST_Request {
			$inner = new WP_REST_Request( (string) $tool['method'] );

			if ( isset( $arguments['id'] ) && '' !== (string) $arguments['id'] ) {
				$inner->set_param( 'id', (string) $arguments['id'] );
				if ( method_exists( $inner, 'set_url_params' ) ) {
					$inner->set_url_params( array( 'id' => (string) $arguments['id'] ) );
				}
			}

			$body_key = isset( $tool['body_key'] ) ? (string) $tool['body_key'] : '';
			$body     = '' !== $body_key && isset( $arguments[ $body_key ] ) && is_array( $arguments[ $body_key ] )
				? $arguments[ $body_key ]
				: array();

			// Catalog/orders read query params from the request rather than
			// a JSON body. Hoist them onto the request when applicable.
			if ( ! empty( $tool['query_params'] ) && is_array( $body ) ) {
				foreach ( (array) $tool['query_params'] as $param_name ) {
					if ( isset( $body[ $param_name ] ) ) {
						$inner->set_param( $param_name, $body[ $param_name ] );
					}
				}
			}

			if ( ! empty( $body ) ) {
				if ( method_exists( $inner, 'set_body' ) ) {
					$inner->set_body( (string) wp_json_encode( $body ) );
				}
				if ( method_exists( $inner, 'set_body_params' ) ) {
					$inner->set_body_params( $body );
				}
				// Mirror each body key onto the regular params bucket so
				// stubs that read from `params` continue to work.
				foreach ( $body as $key => $value ) {
					$inner->set_param( $key, $value );
				}
				self::write_header( $inner, 'Content-Type', 'application/json' );
			}

			// Propagate Bearer + UCP-Agent so the response envelope's
			// intersection logic and the per-tool scope check both see
			// what the wire request would have seen.
			$auth_header = (string) $request->get_header( 'authorization' );
			if ( '' !== $auth_header ) {
				self::write_header( $inner, 'Authorization', $auth_header );
			}
			$ucp_agent = (string) $request->get_header( 'ucp-agent' );
			if ( '' === $ucp_agent ) {
				$meta = isset( $arguments['meta'] ) && is_array( $arguments['meta'] ) ? $arguments['meta'] : array();
				if ( isset( $meta['ucp-agent'] ) ) {
					$ucp_agent = (string) wp_json_encode( $meta['ucp-agent'] );
				}
			}
			if ( '' !== $ucp_agent ) {
				self::write_header( $inner, 'UCP-Agent', $ucp_agent );
			}
			$idem = (string) $request->get_header( 'idempotency-key' );
			if ( '' !== $idem ) {
				self::write_header( $inner, 'Idempotency-Key', $idem );
			}

			return $inner;
		}

		/**
		 * Write a header onto a synthetic request, falling back to a
		 * direct property write when `set_header()` is unavailable (e.g.
		 * the slim test stubs).
		 *
		 * @param WP_REST_Request $request Target request.
		 * @param string          $name    Header name.
		 * @param string          $value   Header value.
		 * @return void
		 */
		private static function write_header( WP_REST_Request $request, string $name, string $value ): void {
			if ( method_exists( $request, 'set_header' ) ) {
				$request->set_header( $name, $value );
				return;
			}
			if ( property_exists( $request, 'headers' ) && is_array( $request->headers ) ) {
				$request->headers[ strtolower( $name ) ] = $value;
			}
		}

		/**
		 * Run scope authorization for a tool call. Returns `true` on success
		 * or a tool-error array.
		 *
		 * @param WP_REST_Request $inner Synthetic request (will get OAuth params written to it).
		 * @param string          $scope Required scope.
		 * @return true|array
		 */
		private static function authorize( WP_REST_Request $inner, string $scope ) {
			if ( '' === $scope ) {
				return true;
			}
			if ( ! class_exists( 'Redsys_UCP_OAuth_Server' ) ) {
				return self::tool_error( self::ERR_SERVER, 'OAuth server unavailable.', array( 'status' => 500 ) );
			}
			$callback = Redsys_UCP_OAuth_Server::require_scope( $scope );
			$verdict  = call_user_func( $callback, $inner );
			if ( true === $verdict ) {
				return true;
			}
			if ( $verdict instanceof WP_Error ) {
				$data   = $verdict->get_error_data();
				$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 401;
				$code   = self::map_status_to_jsonrpc( $status );
				return self::tool_error(
					$code,
					$verdict->get_error_message(),
					array(
						'code'   => $verdict->get_error_code(),
						'status' => $status,
					)
				);
			}
			return self::tool_error( self::ERR_SERVER, 'Authorization failed.', array( 'status' => 401 ) );
		}

		/**
		 * Map an HTTP status code to a JSON-RPC error code. We keep -32602
		 * for 400 (invalid params) and -32000+ for everything else, so
		 * clients that bucket by JSON-RPC code see a meaningful split
		 * between "your payload is wrong" vs "the server could not honor
		 * the request".
		 *
		 * @param int $status HTTP status.
		 * @return int
		 */
		private static function map_status_to_jsonrpc( int $status ): int {
			if ( 400 === $status ) {
				return self::ERR_INVALID_PARAMS;
			}
			if ( 404 === $status ) {
				return self::ERR_METHOD_NOT_FOUND;
			}
			return self::ERR_SERVER;
		}

		/**
		 * Whether the tool's underlying capability is currently enabled.
		 *
		 * @param string $name Tool name.
		 * @return bool
		 */
		private static function is_tool_available( string $name ): bool {
			$tool = self::find_tool( $name );
			if ( null === $tool ) {
				return false;
			}
			$capability = isset( $tool['capability_option'] ) ? (string) $tool['capability_option'] : '';
			if ( '' === $capability ) {
				return true;
			}
			return 'yes' === get_option( $capability, 'yes' );
		}

		/**
		 * Locate a tool definition by name.
		 *
		 * @param string $name Tool name.
		 * @return array|null
		 */
		private static function find_tool( string $name ): ?array {
			foreach ( self::tool_definitions() as $tool ) {
				if ( (string) $tool['name'] === $name ) {
					return $tool;
				}
			}
			return null;
		}

		/**
		 * Static catalog of UCP tools. Each entry carries everything the
		 * dispatcher needs to translate a `tools/call` envelope into a
		 * synthesized REST request:
		 *
		 *   - `name`              : openrpc method id from the spec.
		 *   - `description`       : short summary lifted from the openrpc.
		 *   - `inputSchema`       : JSON Schema for the arguments object.
		 *   - `scope`             : OAuth scope required.
		 *   - `capability_option` : Installer option that gates the tool
		 *                           (returns 503 when off).
		 *   - `callback`          : `[Class, 'method']` reference resolved
		 *                           when the catalog is consumed.
		 *   - `method`            : HTTP verb the inner handler expects.
		 *   - `body_key`          : name of the JSON-RPC `arguments` field
		 *                           used as the inner request body.
		 *   - `query_params`      : list of arguments to lift into REST
		 *                           query params (catalog/orders only).
		 *
		 * @return array<int,array>
		 */
		private static function tool_definitions(): array {
			$meta_schema = self::meta_schema();
			$id_schema   = array(
				'type'        => 'string',
				'description' => 'Resource identifier.',
			);

			return array(
				array(
					'name'              => 'create_checkout',
					'description'       => 'Create a new checkout session.',
					'scope'             => 'commerce:checkout:write',
					'capability_option' => Redsys_UCP_Installer::CAP_CHECKOUT_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Checkout', 'create_session' ),
					'method'            => 'POST',
					'body_key'          => 'checkout',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta'     => $meta_schema,
							'checkout' => array( 'type' => 'object' ),
						),
						'required'   => array( 'meta', 'checkout' ),
					),
				),
				array(
					'name'              => 'get_checkout',
					'description'       => 'Get a checkout session by id.',
					'scope'             => 'commerce:checkout:read',
					'capability_option' => Redsys_UCP_Installer::CAP_CHECKOUT_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Checkout', 'get_session' ),
					'method'            => 'GET',
					'body_key'          => '',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta' => $meta_schema,
							'id'   => $id_schema,
						),
						'required'   => array( 'meta', 'id' ),
					),
				),
				array(
					'name'              => 'update_checkout',
					'description'       => 'Update an existing checkout session.',
					'scope'             => 'commerce:checkout:write',
					'capability_option' => Redsys_UCP_Installer::CAP_CHECKOUT_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Checkout', 'patch_session' ),
					'method'            => 'PUT',
					'body_key'          => 'checkout',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta'     => $meta_schema,
							'id'       => $id_schema,
							'checkout' => array( 'type' => 'object' ),
						),
						'required'   => array( 'meta', 'id', 'checkout' ),
					),
				),
				array(
					'name'              => 'complete_checkout',
					'description'       => 'Complete a checkout session and place the order.',
					'scope'             => 'commerce:checkout:write',
					'capability_option' => Redsys_UCP_Installer::CAP_CHECKOUT_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Checkout', 'complete_session' ),
					'method'            => 'POST',
					'body_key'          => 'checkout',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta'     => $meta_schema,
							'id'       => $id_schema,
							'checkout' => array( 'type' => 'object' ),
						),
						'required'   => array( 'meta', 'id' ),
					),
				),
				array(
					'name'              => 'cancel_checkout',
					'description'       => 'Cancel a checkout session.',
					'scope'             => 'commerce:checkout:write',
					'capability_option' => Redsys_UCP_Installer::CAP_CHECKOUT_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Checkout', 'cancel_session' ),
					'method'            => 'POST',
					'body_key'          => '',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta' => $meta_schema,
							'id'   => $id_schema,
						),
						'required'   => array( 'meta', 'id' ),
					),
				),
				array(
					'name'              => 'create_cart',
					'description'       => 'Create a new cart session.',
					'scope'             => 'commerce:cart:write',
					'capability_option' => Redsys_UCP_Installer::CAP_CART_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Cart', 'create_cart' ),
					'method'            => 'POST',
					'body_key'          => 'cart',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta' => $meta_schema,
							'cart' => array( 'type' => 'object' ),
						),
						'required'   => array( 'meta', 'cart' ),
					),
				),
				array(
					'name'              => 'get_cart',
					'description'       => 'Get a cart session by id.',
					'scope'             => 'commerce:cart:read',
					'capability_option' => Redsys_UCP_Installer::CAP_CART_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Cart', 'get_cart' ),
					'method'            => 'GET',
					'body_key'          => '',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta' => $meta_schema,
							'id'   => $id_schema,
						),
						'required'   => array( 'meta', 'id' ),
					),
				),
				array(
					'name'              => 'update_cart',
					'description'       => 'Replace the contents of a cart session (full overwrite).',
					'scope'             => 'commerce:cart:write',
					'capability_option' => Redsys_UCP_Installer::CAP_CART_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Cart', 'update_cart' ),
					'method'            => 'PUT',
					'body_key'          => 'cart',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta' => $meta_schema,
							'id'   => $id_schema,
							'cart' => array( 'type' => 'object' ),
						),
						'required'   => array( 'meta', 'id', 'cart' ),
					),
				),
				array(
					'name'              => 'cancel_cart',
					'description'       => 'Cancel a cart session and release any reserved state.',
					'scope'             => 'commerce:cart:write',
					'capability_option' => Redsys_UCP_Installer::CAP_CART_OPTION,
					'callback'          => array( __CLASS__, 'cancel_cart_handler' ),
					'method'            => 'POST',
					'body_key'          => '',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta' => $meta_schema,
							'id'   => $id_schema,
						),
						'required'   => array( 'meta', 'id' ),
					),
				),
				array(
					'name'              => 'search_catalog',
					'description'       => 'Search the merchant catalog using query, filters and pagination.',
					'scope'             => 'commerce:catalog:read',
					'capability_option' => Redsys_UCP_Installer::CAP_CATALOG_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Catalog', 'search' ),
					'method'            => 'GET',
					'body_key'          => 'catalog',
					'query_params'      => array( 'q', 'page', 'per_page', 'updated_after' ),
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta'    => $meta_schema,
							'catalog' => array( 'type' => 'object' ),
						),
						'required'   => array( 'meta', 'catalog' ),
					),
				),
				array(
					'name'              => 'lookup_catalog',
					'description'       => 'Batch-lookup products or variants by id.',
					'scope'             => 'commerce:catalog:read',
					'capability_option' => Redsys_UCP_Installer::CAP_CATALOG_OPTION,
					'callback'          => array( __CLASS__, 'lookup_catalog_handler' ),
					'method'            => 'GET',
					'body_key'          => 'catalog',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta'    => $meta_schema,
							'catalog' => array( 'type' => 'object' ),
						),
						'required'   => array( 'meta', 'catalog' ),
					),
				),
				array(
					'name'              => 'get_product',
					'description'       => 'Get a single product by id.',
					'scope'             => 'commerce:catalog:read',
					'capability_option' => Redsys_UCP_Installer::CAP_CATALOG_OPTION,
					'callback'          => array( __CLASS__, 'get_product_handler' ),
					'method'            => 'GET',
					'body_key'          => 'catalog',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta'    => $meta_schema,
							'catalog' => array( 'type' => 'object' ),
						),
						'required'   => array( 'meta', 'catalog' ),
					),
				),
				array(
					'name'              => 'get_order',
					'description'       => 'Get an order by id.',
					'scope'             => 'commerce:orders:read',
					'capability_option' => Redsys_UCP_Installer::CAP_ORDERS_OPTION,
					'callback'          => array( 'Redsys_UCP_Capability_Orders', 'get_order' ),
					'method'            => 'GET',
					'body_key'          => '',
					'inputSchema'       => array(
						'type'       => 'object',
						'properties' => array(
							'meta' => $meta_schema,
							'id'   => $id_schema,
						),
						'required'   => array( 'meta', 'id' ),
					),
				),
			);
		}

		/**
		 * Common `meta` schema lifted from the upstream openrpc. Both
		 * tools/list and the per-tool inputSchema reference it so any
		 * generic MCP client can validate the envelope.
		 *
		 * @return array
		 */
		private static function meta_schema(): array {
			return array(
				'type'                 => 'object',
				'description'          => 'Request metadata. Maps to HTTP UCP-Agent / Idempotency-Key / Signature headers.',
				'required'             => array( 'ucp-agent' ),
				'additionalProperties' => true,
				'properties'           => array(
					'ucp-agent'       => array(
						'type'       => 'object',
						'required'   => array( 'profile' ),
						'properties' => array(
							'profile' => array(
								'type'        => 'string',
								'format'      => 'uri',
								'description' => 'URL to the platform UCP profile document.',
							),
						),
					),
					'idempotency-key' => array(
						'type'   => 'string',
						'format' => 'uuid',
					),
					'signature'       => array(
						'type'        => 'string',
						'description' => 'Detached JWS signature per RFC 7515 Appendix F.',
					),
				),
			);
		}

		/**
		 * `cancel_cart` handler shim. Resolves the cart and removes it; the
		 * REST surface does not have its own cancel route yet, so this
		 * lives in the MCP server until the canonical REST one lands.
		 *
		 * @param WP_REST_Request $request Synthetic request with `id` URL param.
		 * @return WP_REST_Response|WP_Error
		 */
		public static function cancel_cart_handler( WP_REST_Request $request ) {
			$cart_id = (string) $request['id'];
			if ( '' === $cart_id ) {
				return new WP_Error( 'invalid_id', 'Cart id is required.', array( 'status' => 400 ) );
			}
			if ( ! class_exists( 'Redsys_UCP_Cart_Store' ) ) {
				return new WP_Error( 'cart_unavailable', 'Cart store unavailable.', array( 'status' => 500 ) );
			}
			$row = Redsys_UCP_Cart_Store::get( $cart_id );
			if ( null === $row ) {
				return new WP_Error( 'not_found', 'Cart not found.', array( 'status' => 404 ) );
			}
			Redsys_UCP_Cart_Store::delete( $cart_id );

			$state             = Redsys_UCP_Capability_Cart::format_state( $cart_id, $row );
			$state['status']   = 'canceled';
			$state['canceled'] = true;

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( $state, 'cancel_cart', $request ),
				200
			);
		}

		/**
		 * `lookup_catalog` handler shim. Reads `ids` from arguments.catalog
		 * and resolves each product through `Capability_Catalog::format_product`.
		 *
		 * @param WP_REST_Request $request Synthetic request.
		 * @return WP_REST_Response|WP_Error
		 */
		public static function lookup_catalog_handler( WP_REST_Request $request ) {
			$body = (array) $request->get_json_params();
			$ids  = isset( $body['ids'] ) && is_array( $body['ids'] ) ? $body['ids'] : array();
			if ( empty( $ids ) && isset( $body['lookups'] ) && is_array( $body['lookups'] ) ) {
				foreach ( $body['lookups'] as $lookup ) {
					if ( is_array( $lookup ) && isset( $lookup['id'] ) ) {
						$ids[] = $lookup['id'];
					}
				}
			}

			$products = array();
			$missing  = array();
			foreach ( $ids as $raw_id ) {
				$id      = (int) $raw_id;
				$product = ( $id > 0 && function_exists( 'wc_get_product' ) ) ? wc_get_product( $id ) : null;
				if ( $product && method_exists( 'Redsys_UCP_Capability_Catalog', 'format_product' ) ) {
					$products[] = Redsys_UCP_Capability_Catalog::format_product( $product );
				} else {
					$missing[] = (string) $raw_id;
				}
			}

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap(
					array(
						'products' => $products,
						'missing'  => $missing,
					),
					'catalog_lookup',
					$request
				),
				200
			);
		}

		/**
		 * `get_product` handler shim. Reads `id` from arguments.catalog and
		 * returns the formatted product (or 404).
		 *
		 * @param WP_REST_Request $request Synthetic request.
		 * @return WP_REST_Response|WP_Error
		 */
		public static function get_product_handler( WP_REST_Request $request ) {
			$body = (array) $request->get_json_params();
			$id   = isset( $body['id'] ) ? (int) $body['id'] : 0;
			if ( $id <= 0 ) {
				return new WP_Error( 'invalid_id', 'Product id is required.', array( 'status' => 400 ) );
			}
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
			if ( ! $product ) {
				return new WP_Error( 'not_found', 'Product not found.', array( 'status' => 404 ) );
			}
			$formatted = method_exists( 'Redsys_UCP_Capability_Catalog', 'format_product' )
				? Redsys_UCP_Capability_Catalog::format_product( $product )
				: array();

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( $formatted, 'catalog_lookup', $request ),
				200
			);
		}

		/* JSON-RPC helpers. */

		/**
		 * Build a JSON-RPC success envelope.
		 *
		 * @param mixed $id     Request id (string|int|null).
		 * @param mixed $result Result payload.
		 * @return array
		 */
		public static function success_response( $id, $result ): array {
			return array(
				'jsonrpc' => self::JSONRPC_VERSION,
				'id'      => $id,
				'result'  => $result,
			);
		}

		/**
		 * Build a JSON-RPC error envelope.
		 *
		 * @param mixed      $id      Request id.
		 * @param int        $code    Numeric error code.
		 * @param string     $message Human-readable error.
		 * @param array|null $data    Optional structured payload.
		 * @return array
		 */
		public static function error_response( $id, int $code, string $message, ?array $data = null ): array {
			$err = array(
				'code'    => $code,
				'message' => $message,
			);
			if ( null !== $data ) {
				$err['data'] = $data;
			}
			return array(
				'jsonrpc' => self::JSONRPC_VERSION,
				'id'      => $id,
				'error'   => $err,
			);
		}

		/**
		 * Marker shape used internally to bubble errors out of dispatch_tool
		 * without prematurely losing the JSON-RPC `id`.
		 *
		 * @param int        $code    JSON-RPC error code.
		 * @param string     $message Message.
		 * @param array|null $data    Optional payload.
		 * @return array
		 */
		private static function tool_error( int $code, string $message, ?array $data = null ): array {
			return array(
				'__error__' => array(
					'code'    => $code,
					'message' => $message,
					'data'    => $data,
				),
			);
		}

		/**
		 * Determine whether a decoded payload is a JSON-RPC batch request.
		 *
		 * @param array $payload Decoded JSON.
		 * @return bool
		 */
		private static function is_batch( array $payload ): bool {
			if ( empty( $payload ) ) {
				return false;
			}
			$keys = array_keys( $payload );
			foreach ( $keys as $k ) {
				if ( ! is_int( $k ) ) {
					return false;
				}
			}
			return true;
		}

		/**
		 * Resolve the cache key for the tools list. Includes the toggle
		 * fingerprint so flipping a capability invalidates the cache.
		 *
		 * @return string
		 */
		private static function tools_cache_key(): string {
			$flags = array(
				(string) get_option( Redsys_UCP_Installer::CAP_CHECKOUT_OPTION, 'yes' ),
				(string) get_option( Redsys_UCP_Installer::CAP_CART_OPTION, 'yes' ),
				(string) get_option( Redsys_UCP_Installer::CAP_CATALOG_OPTION, 'yes' ),
				(string) get_option( Redsys_UCP_Installer::CAP_ORDERS_OPTION, 'yes' ),
			);
			return self::TOOLS_CACHE_KEY . '_' . substr( hash( 'sha256', implode( '|', $flags ) ), 0, 16 );
		}
	}

endif;
