<?php
/**
 * REST endpoints for self-registration of UCP webhooks.
 *
 * Routes:
 *   POST   /redsys-ucp/v1/webhooks
 *   GET    /redsys-ucp/v1/webhooks
 *   DELETE /redsys-ucp/v1/webhooks/{id}
 *
 * Authentication is the standard UCP OAuth bearer token; no specific scope is
 * required because the agent is expected to manage its own subscriptions.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Webhook_REST' ) ) :

	/**
	 * Class Redsys_UCP_Webhook_REST
	 */
	final class Redsys_UCP_Webhook_REST {

		const NAMESPACE = 'redsys-ucp/v1';

		/**
		 * Register the REST routes.
		 *
		 * @return void
		 */
		public function register_routes(): void {
			register_rest_route(
				self::NAMESPACE,
				'/webhooks',
				array(
					array(
						'methods'             => WP_REST_Server::CREATABLE,
						'callback'            => array( $this, 'create' ),
						'permission_callback' => Redsys_UCP_OAuth_Server::require_scope( 'commerce:checkout:read' ),
					),
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'list_for_client' ),
						'permission_callback' => Redsys_UCP_OAuth_Server::require_scope( 'commerce:checkout:read' ),
					),
				)
			);

			register_rest_route(
				self::NAMESPACE,
				'/webhooks/(?P<id>\\d+)',
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete' ),
					'permission_callback' => Redsys_UCP_OAuth_Server::require_scope( 'commerce:checkout:read' ),
				)
			);
		}

		/**
		 * POST /webhooks: create a subscription.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function create( WP_REST_Request $request ) {
			$body = $request->get_json_params();
			if ( ! is_array( $body ) ) {
				$body = array();
			}
			$url = isset( $body['url'] ) ? esc_url_raw( (string) $body['url'] ) : '';
			if ( '' === $url ) {
				return new WP_Error( 'invalid_url', 'Missing url.', array( 'status' => 400 ) );
			}
			$events = array();
			if ( ! empty( $body['events'] ) && is_array( $body['events'] ) ) {
				foreach ( $body['events'] as $event ) {
					$events[] = sanitize_text_field( (string) $event );
				}
			}
			if ( empty( $events ) ) {
				$events = Redsys_UCP_Webhook_Dispatcher::supported_events();
			}

			$id = Redsys_UCP_Webhook_Store::create(
				array(
					'client_id'   => (string) $request->get_param( '_oauth_client_id' ),
					'url'         => $url,
					'events'      => $events,
					'enabled'     => true,
					'description' => isset( $body['description'] ) ? (string) $body['description'] : '',
				)
			);
			if ( $id <= 0 ) {
				return new WP_Error( 'create_failed', 'Could not create subscription.', array( 'status' => 500 ) );
			}
			$row = Redsys_UCP_Webhook_Store::get( $id );
			if ( ! $row ) {
				return new WP_Error( 'create_failed', 'Could not create subscription.', array( 'status' => 500 ) );
			}
			return new WP_REST_Response(
				array(
					'id'          => (int) $row->id,
					'url'         => (string) $row->url,
					'events'      => json_decode( (string) $row->events, true ),
					'enabled'     => 1 === (int) $row->enabled,
					'secret'      => (string) $row->secret,
					'description' => (string) $row->description,
				),
				201
			);
		}

		/**
		 * GET /webhooks: list subscriptions for the current client.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response
		 */
		public function list_for_client( WP_REST_Request $request ) {
			$client_id = (string) $request->get_param( '_oauth_client_id' );
			$rows      = Redsys_UCP_Webhook_Store::list_all();
			$out       = array();
			foreach ( $rows as $row ) {
				if ( '' !== $client_id && (string) $row->client_id !== $client_id ) {
					continue;
				}
				$out[] = array(
					'id'          => (int) $row->id,
					'url'         => (string) $row->url,
					'events'      => json_decode( (string) $row->events, true ),
					'enabled'     => 1 === (int) $row->enabled,
					'description' => (string) $row->description,
				);
			}
			return new WP_REST_Response( $out, 200 );
		}

		/**
		 * DELETE /webhooks/{id}.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function delete( WP_REST_Request $request ) {
			$id  = (int) $request['id'];
			$row = Redsys_UCP_Webhook_Store::get( $id );
			if ( ! $row ) {
				return new WP_Error( 'not_found', 'Subscription not found.', array( 'status' => 404 ) );
			}
			$client_id = (string) $request->get_param( '_oauth_client_id' );
			if ( '' !== $client_id && (string) $row->client_id !== $client_id ) {
				return new WP_Error( 'forbidden', 'Not yours.', array( 'status' => 403 ) );
			}
			Redsys_UCP_Webhook_Store::delete( $id );
			return new WP_REST_Response( null, 204 );
		}
	}

endif;
