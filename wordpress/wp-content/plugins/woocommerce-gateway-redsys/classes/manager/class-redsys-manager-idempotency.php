<?php
/**
 * Idempotency-Key support for redsys-manager/v1 write endpoints.
 *
 * The app's offline queue resends every pending change with the same
 * Idempotency-Key header (spec F9). The first execution stores the final
 * response; any replay returns that stored response without re-applying
 * the side effect. Keys are scoped per user so one employee can never
 * replay another employee's response.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_Idempotency' ) ) :

	/**
	 * Class Redsys_Manager_Idempotency
	 */
	final class Redsys_Manager_Idempotency {

		const HEADER        = 'Idempotency-Key';
		const REPLAY_HEADER = 'X-Redsys-Manager-Idempotent-Replay';

		/**
		 * Read the Idempotency-Key header from a request.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return string Sanitized key, or empty string when not sent.
		 */
		public static function get_key( WP_REST_Request $request ) {
			$key = (string) $request->get_header( self::HEADER );
			$key = sanitize_text_field( $key );

			if ( strlen( $key ) > 255 ) {
				$key = substr( $key, 0, 255 );
			}

			return $key;
		}

		/**
		 * Storage TTL for stored responses, in seconds.
		 *
		 * @return int
		 */
		public static function ttl() {
			/**
			 * Filter how long idempotent responses are stored.
			 *
			 * @since 31.1.0
			 *
			 * @param int $ttl Seconds (default 48 hours).
			 */
			return (int) apply_filters( 'redsys_manager_idempotency_ttl', 2 * DAY_IN_SECONDS );
		}

		/**
		 * Transient name for a user + key pair.
		 *
		 * @param int    $user_id User ID.
		 * @param string $key     Idempotency key.
		 *
		 * @return string
		 */
		private static function transient_name( $user_id, $key ) {
			return 'redsys_manager_idem_' . md5( (int) $user_id . '|' . $key );
		}

		/**
		 * Return the stored response for a replayed key, when one exists.
		 *
		 * @param int    $user_id User ID.
		 * @param string $key     Idempotency key ('' = feature unused).
		 *
		 * @return WP_REST_Response|null Stored response or null on first execution.
		 */
		public static function get_stored_response( $user_id, $key ) {
			if ( '' === $key ) {
				return null;
			}

			$stored = get_transient( self::transient_name( $user_id, $key ) );

			if ( ! is_array( $stored ) || ! isset( $stored['status'], $stored['body'] ) ) {
				return null;
			}

			$response = new WP_REST_Response( $stored['body'], (int) $stored['status'] );
			$response->header( self::REPLAY_HEADER, 'true' );

			/**
			 * Filter the replayed idempotent response before it is returned.
			 *
			 * @since 31.1.0
			 *
			 * @param WP_REST_Response $response Replayed response.
			 * @param int              $user_id  User ID.
			 * @param string           $key      Idempotency key.
			 */
			return apply_filters( 'redsys_manager_idempotent_replay', $response, (int) $user_id, $key );
		}

		/**
		 * Store the final response of a write so replays do not repeat it.
		 *
		 * 5xx responses are never stored: a server-side failure must be
		 * retried for real, not replayed.
		 *
		 * @param int                       $user_id  User ID.
		 * @param string                    $key      Idempotency key ('' = feature unused).
		 * @param WP_REST_Response|WP_Error $response Final response.
		 *
		 * @return void
		 */
		public static function store_response( $user_id, $key, $response ) {
			if ( '' === $key ) {
				return;
			}

			if ( is_wp_error( $response ) ) {
				$data   = $response->get_error_data();
				$status = isset( $data['status'] ) ? (int) $data['status'] : 500;
				$body   = array(
					'code'    => $response->get_error_code(),
					'message' => $response->get_error_message(),
					'data'    => $data,
				);
			} else {
				$response = rest_ensure_response( $response );
				$status   = (int) $response->get_status();
				$body     = $response->get_data();
			}

			if ( $status >= 500 ) {
				return;
			}

			set_transient(
				self::transient_name( $user_id, $key ),
				array(
					'status' => $status,
					'body'   => $body,
				),
				self::ttl()
			);
		}

		/**
		 * Wrap a write handler with idempotency: replay when stored, execute
		 * and store otherwise.
		 *
		 * @param WP_REST_Request $request Request.
		 * @param callable        $handler Handler returning WP_REST_Response|WP_Error.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle( WP_REST_Request $request, $handler ) {
			$user_id = get_current_user_id();
			$key     = self::get_key( $request );

			$stored = self::get_stored_response( $user_id, $key );
			if ( null !== $stored ) {
				return $stored;
			}

			$response = call_user_func( $handler, $request );

			self::store_response( $user_id, $key, $response );

			return $response;
		}
	}

endif;
