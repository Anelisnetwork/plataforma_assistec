<?php
/**
 * REST endpoints for webhook self-registration.
 *
 * Routes registered (under `redsys-acp/v1`):
 * - `POST   /webhooks`       Create a subscription. provider_id is taken from
 *                            the bearer token (NOT the payload, to prevent
 *                            agents from spoofing each other).
 * - `GET    /webhooks`       List the calling provider's subscriptions.
 *                            Secret is never echoed back.
 * - `DELETE /webhooks/{id}`  Delete a subscription owned by the caller.
 *
 * Authentication is delegated to `Redsys_ACP_Auth::validate_request`. When
 * the caller authenticated with a bearer token, the auth layer stores its
 * `provider_id` on the request as `_acp_provider_id`. WC API key callers do
 * not have an associated provider, so they receive `403`
 * `redsys_acp_webhook_no_provider` from these endpoints.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Webhook_REST' ) ) :

	/**
	 * Class Redsys_ACP_Webhook_REST
	 */
	final class Redsys_ACP_Webhook_REST {

		const NAMESPACE_ROOT = 'redsys-acp/v1';

		/**
		 * Register the routes.
		 */
		public function register_routes(): void {
			$ns = self::NAMESPACE_ROOT;

			register_rest_route(
				$ns,
				'/webhooks',
				array(
					array(
						'methods'             => WP_REST_Server::CREATABLE,
						'callback'            => array( $this, 'create_webhook' ),
						'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
						'args'                => self::create_args(),
					),
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'list_webhooks' ),
						'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
					),
				)
			);

			register_rest_route(
				$ns,
				'/webhooks/(?P<id>\d+)',
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_webhook' ),
					'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				)
			);
		}

		/**
		 * `args` schema for the create endpoint.
		 *
		 * @return array
		 */
		private static function create_args(): array {
			return array(
				'url'         => array(
					'type'     => 'string',
					'required' => true,
					'format'   => 'uri',
				),
				'secret'      => array(
					'type'      => 'string',
					'required'  => true,
					'minLength' => 16,
					'maxLength' => 128,
				),
				'events'      => array(
					'type'     => 'array',
					'required' => true,
					'minItems' => 1,
					'items'    => array(
						'type' => 'string',
					),
				),
				'description' => array(
					'type'      => 'string',
					'maxLength' => 255,
					'required'  => false,
				),
			);
		}

		/**
		 * Handle POST /webhooks.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function create_webhook( WP_REST_Request $request ) {
			$provider_id = (string) $request->get_param( '_acp_provider_id' );
			if ( '' === $provider_id ) {
				return new WP_Error(
					'redsys_acp_webhook_no_provider',
					__( 'Webhook registration requires a bearer token tied to a provider.', 'woocommerce-redsys' ),
					array( 'status' => 403 )
				);
			}

			$url    = (string) $request->get_param( 'url' );
			$secret = (string) $request->get_param( 'secret' );
			$events = (array) $request->get_param( 'events' );
			$desc   = $request->get_param( 'description' );
			$desc   = null === $desc ? null : (string) $desc;

			$url_check = self::validate_url( $url );
			if ( is_wp_error( $url_check ) ) {
				return $url_check;
			}

			$events_check = self::validate_events( $events );
			if ( is_wp_error( $events_check ) ) {
				return $events_check;
			}

			if ( ! class_exists( 'Redsys_ACP_Webhook_Store' ) ) {
				return new WP_Error( 'redsys_acp_webhook_unavailable', __( 'Webhook store is not available.', 'woocommerce-redsys' ), array( 'status' => 503 ) );
			}

			$id = Redsys_ACP_Webhook_Store::create( $provider_id, $url, $secret, $events_check, $desc );
			if ( $id <= 0 ) {
				return new WP_Error( 'redsys_acp_webhook_create_failed', __( 'Could not create webhook subscription.', 'woocommerce-redsys' ), array( 'status' => 500 ) );
			}

			$response = new WP_REST_Response(
				array(
					'id'          => $id,
					'provider_id' => $provider_id,
					'url'         => $url,
					'events'      => $events_check,
					'enabled'     => true,
					'description' => $desc,
				),
				201
			);
			return Redsys_ACP_Auth::decorate_response_headers( $response, $request );
		}

		/**
		 * Handle GET /webhooks.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function list_webhooks( WP_REST_Request $request ) {
			$provider_id = (string) $request->get_param( '_acp_provider_id' );
			if ( '' === $provider_id ) {
				return new WP_Error(
					'redsys_acp_webhook_no_provider',
					__( 'Webhook listing requires a bearer token tied to a provider.', 'woocommerce-redsys' ),
					array( 'status' => 403 )
				);
			}

			if ( ! class_exists( 'Redsys_ACP_Webhook_Store' ) ) {
				return new WP_Error( 'redsys_acp_webhook_unavailable', __( 'Webhook store is not available.', 'woocommerce-redsys' ), array( 'status' => 503 ) );
			}

			$rows = Redsys_ACP_Webhook_Store::list_for_provider( $provider_id, false );
			$out  = array();
			foreach ( $rows as $row ) {
				$out[] = array(
					'id'          => isset( $row->id ) ? (int) $row->id : 0,
					'provider_id' => isset( $row->provider_id ) ? (string) $row->provider_id : '',
					'url'         => isset( $row->url ) ? (string) $row->url : '',
					'events'      => isset( $row->events ) ? (array) $row->events : array(),
					'enabled'     => ! empty( $row->enabled ),
					'description' => isset( $row->description ) ? (string) $row->description : null,
					'created_at'  => isset( $row->created_at ) ? (string) $row->created_at : '',
				);
			}

			return Redsys_ACP_Auth::decorate_response_headers( new WP_REST_Response( array( 'items' => $out ) ), $request );
		}

		/**
		 * Handle DELETE /webhooks/{id}.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function delete_webhook( WP_REST_Request $request ) {
			$provider_id = (string) $request->get_param( '_acp_provider_id' );
			if ( '' === $provider_id ) {
				return new WP_Error(
					'redsys_acp_webhook_no_provider',
					__( 'Webhook deletion requires a bearer token tied to a provider.', 'woocommerce-redsys' ),
					array( 'status' => 403 )
				);
			}

			$id = (int) $request['id'];
			if ( $id <= 0 ) {
				return new WP_Error( 'redsys_acp_webhook_invalid_id', __( 'Invalid webhook id.', 'woocommerce-redsys' ), array( 'status' => 400 ) );
			}

			if ( ! class_exists( 'Redsys_ACP_Webhook_Store' ) ) {
				return new WP_Error( 'redsys_acp_webhook_unavailable', __( 'Webhook store is not available.', 'woocommerce-redsys' ), array( 'status' => 503 ) );
			}

			$existing = Redsys_ACP_Webhook_Store::get( $id );
			if ( ! $existing ) {
				return new WP_Error( 'redsys_acp_webhook_not_found', __( 'Webhook not found.', 'woocommerce-redsys' ), array( 'status' => 404 ) );
			}
			if ( isset( $existing->provider_id ) && (string) $existing->provider_id !== $provider_id ) {
				return new WP_Error( 'redsys_acp_webhook_forbidden', __( 'You cannot delete another provider\'s webhook.', 'woocommerce-redsys' ), array( 'status' => 403 ) );
			}

			$ok = Redsys_ACP_Webhook_Store::delete( $id );
			if ( ! $ok ) {
				return new WP_Error( 'redsys_acp_webhook_delete_failed', __( 'Could not delete webhook subscription.', 'woocommerce-redsys' ), array( 'status' => 500 ) );
			}

			return Redsys_ACP_Auth::decorate_response_headers( new WP_REST_Response( array( 'deleted' => true, 'id' => $id ), 200 ), $request );
		}

		/**
		 * Verify the URL points to an HTTPS endpoint (or to HTTP only when
		 * the merchant explicitly opts in via filter).
		 *
		 * @param string $url URL to check.
		 * @return true|WP_Error
		 */
		private static function validate_url( string $url ) {
			if ( '' === $url || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
				return new WP_Error( 'redsys_acp_webhook_invalid_url', __( 'Webhook URL is not valid.', 'woocommerce-redsys' ), array( 'status' => 400 ) );
			}
			$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
			if ( 'https' === $scheme ) {
				return true;
			}
			$allow_http = (bool) apply_filters( 'redsys_acp_webhook_allow_http', false, $url );
			if ( ! $allow_http ) {
				return new WP_Error( 'redsys_acp_webhook_https_required', __( 'Webhook URL must use HTTPS.', 'woocommerce-redsys' ), array( 'status' => 400 ) );
			}
			return true;
		}

		/**
		 * Filter the requested events down to the supported whitelist; fail
		 * when nothing is left.
		 *
		 * @param array $events Raw event ids from the request.
		 * @return array|WP_Error
		 */
		private static function validate_events( array $events ) {
			$supported = class_exists( 'Redsys_ACP_Webhook_Dispatcher' )
				? Redsys_ACP_Webhook_Dispatcher::supported_events()
				: array();
			$normalized = array_values( array_unique( array_map( 'strval', $events ) ) );
			$accepted   = array_values( array_intersect( $normalized, $supported ) );
			if ( empty( $accepted ) ) {
				return new WP_Error(
					'redsys_acp_webhook_unknown_events',
					__( 'None of the requested events are supported by this site.', 'woocommerce-redsys' ),
					array(
						'status'   => 400,
						'expected' => $supported,
					)
				);
			}
			return $accepted;
		}
	}

endif;
