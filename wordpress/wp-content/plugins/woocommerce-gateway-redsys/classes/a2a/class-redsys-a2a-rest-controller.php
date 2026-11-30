<?php
/**
 * REST controller for the Redsys A2A surface.
 *
 * Owns every endpoint under the `wc-redsys-a2a/v1` namespace. Phase 2
 * registers only `agent-card`. Phase 4 plugs in `rpc`, Phase 5 adds
 * `sca/return/{taskId}`, Phase 7 adds `tasks/{taskId}/stream` and
 * `tasks/{taskId}/cancel`, etc. Centralising the controller keeps the
 * routing surface small and predictable.
 *
 * Until Phase 3 wires up the auth gate, the extended Agent Card route
 * is intentionally permissive (`permission_callback => __return_true`)
 * because the document contains no secrets — the public form already
 * served at `/.well-known/agent-card.json` differs only in optional
 * fields that an A2A client may want to discover. Phase 3 swaps this
 * for the real OAuth gate.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_REST_Controller' ) ) :

	/**
	 * Class Redsys_A2A_REST_Controller
	 */
	final class Redsys_A2A_REST_Controller {

		/**
		 * Wire the REST registration hook. Idempotent.
		 *
		 * @return void
		 */
		public static function init(): void {
			add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		}

		/**
		 * Return the namespace under which every A2A endpoint is registered.
		 *
		 * @return string
		 */
		public static function namespace(): string {
			return class_exists( 'Redsys_A2A_Bootstrap' )
				? Redsys_A2A_Bootstrap::REST_NAMESPACE
				: 'wc-redsys-a2a/v1';
		}

		/**
		 * Register every route on the A2A surface.
		 *
		 * @return void
		 */
		public static function register_routes(): void {
			$ns = self::namespace();

			register_rest_route(
				$ns,
				'/agent-card',
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'route_agent_card' ),
					'permission_callback' => array( __CLASS__, 'agent_card_permission' ),
					'args'                => array(),
				)
			);

			register_rest_route(
				$ns,
				'/rpc',
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'route_jsonrpc' ),
					// Permission_callback returns true here because the
					// JSON-RPC route enforces auth + rate-limit itself
					// inside `route_jsonrpc()` so it can shape the reply
					// as a proper JSON-RPC error envelope instead of a
					// bare WP_Error/REST 401 page.
					'permission_callback' => array( __CLASS__, 'public_route_permission' ),
					'args'                => array(),
				)
			);

			register_rest_route(
				$ns,
				'/tasks/(?P<taskId>[A-Za-z0-9\-]+)/stream',
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'route_task_stream' ),
					// The SSE handler authenticates the bearer and verifies
					// task ownership itself so it can take over the response
					// (text/event-stream + exit) instead of letting the REST
					// server serialize a JSON body.
					'permission_callback' => array( __CLASS__, 'public_route_permission' ),
					'args'                => array(
						'taskId' => array(
							'required' => true,
							'type'     => 'string',
						),
					),
				)
			);

			register_rest_route(
				$ns,
				'/sca/return/(?P<taskId>[A-Za-z0-9\-]+)',
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'route_sca_return' ),
					// Public browser callback after the shopper completes
					// SCA on the gateway page. It carries no secret and
					// only redirects to the client-provided return_url or
					// the order-received page. Task state is driven by the
					// signed IPN, never by this callback.
					'permission_callback' => array( __CLASS__, 'public_route_permission' ),
					'args'                => array(
						'taskId' => array(
							'required' => true,
							'type'     => 'string',
						),
					),
				)
			);
		}

		/**
		 * Permission callback for intentionally public A2A routes.
		 *
		 * These routes (JSON-RPC, SSE task stream and the SCA browser
		 * return) are reachable without WordPress authentication by design:
		 * each handler performs its own bearer/ownership verification and
		 * rate-limiting, or carries no secret at all (the SCA redirect).
		 * A named callback is used instead of `__return_true` so the access
		 * model is explicit and auditable.
		 *
		 * @return true
		 */
		public static function public_route_permission(): bool {
			return true;
		}

		/**
		 * Handle `GET /wc-redsys-a2a/v1/sca/return/{taskId}`.
		 *
		 * Browser landing point after SCA. Redirects to the return_url
		 * the client supplied on create_payment, falling back to the
		 * WooCommerce order-received page, and finally to the site home.
		 * It never mutates task state — that is the signed IPN's job.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return WP_REST_Response
		 */
		public static function route_sca_return( $request ) {
			$task_id = sanitize_text_field( (string) $request->get_param( 'taskId' ) );
			$target  = home_url( '/' );

			if ( class_exists( 'Redsys_A2A_Task_Store' ) ) {
				$task = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
				if ( $task ) {
					$payload = Redsys_A2A_Task_Store::request_payload_of( $task );
					if ( ! empty( $payload['return_url'] ) ) {
						$target = esc_url_raw( (string) $payload['return_url'] );
					} elseif ( ! empty( $task->wc_order_id ) && function_exists( 'wc_get_order' ) ) {
						$order = wc_get_order( (int) $task->wc_order_id );
						if ( $order && method_exists( $order, 'get_checkout_order_received_url' ) ) {
							$target = (string) $order->get_checkout_order_received_url();
						}
					}
				}
			}

			$response = new WP_REST_Response( null, 302 );
			$response->header( 'Location', $target );
			$response->header( 'Cache-Control', 'no-store' );
			return $response;
		}

		/**
		 * Handle `GET /wp-json/wc-redsys-a2a/v1/tasks/{taskId}/stream`.
		 *
		 * Delegates to the SSE streamer, which authenticates, verifies
		 * ownership and then either returns a JSON error response (which
		 * the REST server serializes) or takes over the connection and
		 * streams Server-Sent Events until the task is terminal.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return WP_REST_Response|void
		 */
		public static function route_task_stream( $request ) {
			if ( ! class_exists( 'Redsys_A2A_SSE_Stream' ) ) {
				return new WP_REST_Response(
					array(
						'error'   => 'a2a_unavailable',
						'message' => 'SSE streamer missing.',
					),
					503
				);
			}
			return Redsys_A2A_SSE_Stream::route_stream( $request );
		}

		/**
		 * Permission callback for the extended Agent Card route.
		 *
		 * Phase 2 stub: the extended card holds no secrets, so we let
		 * unauthenticated calls through. Phase 3 replaces this with the
		 * real A2A auth gate so the extended form can include private
		 * skills, scope sets and limits derived from the caller.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return bool|WP_Error
		 */
		public static function agent_card_permission( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			/**
			 * Allow later phases to install the real auth gate here.
			 *
			 * @param bool|WP_Error $allowed Whether the request may proceed.
			 * @param WP_REST_Request $request Request.
			 */
			return apply_filters( 'redsys_a2a_agent_card_permission', true, $request );
		}

		/**
		 * Handle `POST /wp-json/wc-redsys-a2a/v1/rpc`.
		 *
		 * Always returns a JSON-RPC envelope (200 OK with `error` set on
		 * failure) so the wire shape stays predictable; HTTP-level
		 * non-200 codes are reserved for `auth_required` / `rate_limited`
		 * / `https_required` where the request never reached dispatch.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return WP_REST_Response
		 */
		public static function route_jsonrpc( $request ) {
			if ( ! class_exists( 'Redsys_A2A_Auth' ) || ! class_exists( 'Redsys_A2A_JsonRpc_Handler' ) ) {
				$body = array(
					'jsonrpc' => '2.0',
					'id'      => null,
					'error'   => array(
						'code'    => -32603,
						'message' => 'A2A subsystem unavailable.',
					),
				);
				return new WP_REST_Response( $body, 503 );
			}

			$context = Redsys_A2A_Auth::gate_for_jsonrpc( $request );
			if ( $context instanceof WP_Error ) {
				$status = (int) ( $context->get_error_data()['status'] ?? 401 );
				$code   = ( 429 === $status ) ? -32003 : -32001;
				return new WP_REST_Response(
					Redsys_A2A_JsonRpc_Handler::error_response( null, $code, (string) $context->get_error_message(), $context->get_error_data() ),
					$status
				);
			}

			$context['user_agent'] = (string) $request->get_header( 'user_agent' );

			$body = (string) $request->get_body();
			if ( '' !== $body ) {
				$envelope = json_decode( $body, true );
				if ( ! is_array( $envelope ) ) {
					return new WP_REST_Response(
						Redsys_A2A_JsonRpc_Handler::error_response( null, -32700, 'Parse error.' ),
						400
					);
				}
			} else {
				$envelope = $request->get_json_params();
				if ( ! is_array( $envelope ) ) {
					$envelope = array();
				}
			}

			$response = Redsys_A2A_JsonRpc_Handler::handle( $envelope, $context );

			$rest = new WP_REST_Response( $response, 200 );
			$rest->header( 'Cache-Control', 'no-store' );
			$rest->header( 'X-Content-Type-Options', 'nosniff' );
			return $rest;
		}

		/**
		 * Handle `GET /wp-json/wc-redsys-a2a/v1/agent-card`.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return WP_REST_Response|WP_Error
		 */
		public static function route_agent_card( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( ! class_exists( 'Redsys_A2A_Agent_Card' ) ) {
				return new WP_Error( 'a2a_unavailable', 'Agent Card builder missing.', array( 'status' => 503 ) );
			}

			$card     = Redsys_A2A_Agent_Card::extended();
			$etag     = Redsys_A2A_Agent_Card::etag( $card );
			$response = new WP_REST_Response( $card, 200 );

			$response->header( 'ETag', $etag );
			$response->header( 'Cache-Control', 'private, max-age=60, must-revalidate' );
			$response->header( 'X-Content-Type-Options', 'nosniff' );

			$inm = $request instanceof WP_REST_Request ? (string) $request->get_header( 'if_none_match' ) : '';
			if ( '' !== $inm && hash_equals( $etag, $inm ) ) {
				$response->set_status( 304 );
				$response->set_data( null );
			}

			return $response;
		}
	}

endif;
