<?php
/**
 * Basic per-user rate limit for the redsys-manager/v1 API.
 *
 * Fixed-window counter stored in a transient per user. Runs as step 8 of
 * the canonical guard, after authentication, so anonymous probes never
 * consume a user's quota and credential errors stay handled by core.
 * Exceeding the limit returns 429 redsys_manager_rate_limited with a
 * Retry-After header.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_Rate_Limit' ) ) :

	/**
	 * Class Redsys_Manager_Rate_Limit
	 */
	final class Redsys_Manager_Rate_Limit {

		/**
		 * Hook the Retry-After header onto rate-limited REST responses.
		 *
		 * @return void
		 */
		public static function init() {
			add_filter( 'rest_post_dispatch', array( __CLASS__, 'add_retry_after_header' ), 10, 3 );
		}

		/**
		 * Effective limit configuration.
		 *
		 * The limit is configurable from wp-admin ("Behaviors towards the
		 * APP": requests per minute PER USER, 0 disables it — added
		 * 2026-06-11); the filter still has the last word.
		 *
		 * @return array { limit: int, window: int } Requests allowed per window (seconds).
		 */
		public static function get_config() {
			$config = array(
				'limit'  => (int) get_option( 'redsys_manager_rate_limit', 300 ),
				'window' => 60,
			);

			/**
			 * Filter the per-user rate limit of the app API.
			 *
			 * Return an empty array (or limit <= 0) to disable rate limiting.
			 *
			 * @since 31.1.0
			 *
			 * @param array $config { limit: int, window: int seconds }.
			 */
			$config = (array) apply_filters( 'redsys_manager_rate_limit', $config );

			return array(
				'limit'  => isset( $config['limit'] ) ? (int) $config['limit'] : 0,
				'window' => isset( $config['window'] ) ? max( 1, (int) $config['window'] ) : 60,
			);
		}

		/**
		 * Count this request against the user's window and reject on excess.
		 *
		 * Counts once per PHP execution: WordPress runs the permission
		 * callback again when computing the Allow header, and that second
		 * run must not consume quota.
		 *
		 * @param int $user_id Authenticated user ID.
		 *
		 * @return true|WP_Error
		 */
		public static function check( $user_id ) {
			static $verdicts = array();

			$user_id = (int) $user_id;
			if ( isset( $verdicts[ $user_id ] ) ) {
				return $verdicts[ $user_id ];
			}

			$config = self::get_config();

			if ( $config['limit'] <= 0 ) {
				return true;
			}

			$transient = 'redsys_manager_rl_' . (int) $user_id;
			$now       = time();
			$bucket    = get_transient( $transient );

			if ( ! is_array( $bucket ) || ! isset( $bucket['start'], $bucket['count'] ) || ( $now - (int) $bucket['start'] ) >= $config['window'] ) {
				$bucket = array(
					'start' => $now,
					'count' => 0,
				);
			}

			++$bucket['count'];

			$remaining_window = $config['window'] - ( $now - (int) $bucket['start'] );
			set_transient( $transient, $bucket, max( 1, $remaining_window ) );

			if ( $bucket['count'] <= $config['limit'] ) {
				$verdicts[ $user_id ] = true;

				return true;
			}

			$verdicts[ $user_id ] = new WP_Error(
				'redsys_manager_rate_limited',
				__( 'Too many requests. Slow down and retry shortly.', 'woocommerce-redsys' ),
				array(
					'status'      => 429,
					'retry_after' => max( 1, $remaining_window ),
				)
			);

			return $verdicts[ $user_id ];
		}

		/**
		 * Add the Retry-After header to 429 responses of this API.
		 *
		 * @param WP_HTTP_Response $result  Outgoing result.
		 * @param WP_REST_Server   $server  Server.
		 * @param WP_REST_Request  $request Inbound request.
		 *
		 * @return WP_HTTP_Response
		 */
		public static function add_retry_after_header( $result, $server, $request ) {
			unset( $server );

			if ( ! ( $result instanceof WP_HTTP_Response ) || 429 !== $result->get_status() ) {
				return $result;
			}

			$route = (string) $request->get_route();
			if ( 0 !== strpos( $route, '/' . Redsys_Manager::REST_NAMESPACE ) ) {
				return $result;
			}

			$data = $result->get_data();
			if ( is_array( $data ) && isset( $data['data']['retry_after'] ) ) {
				$result->header( 'Retry-After', (string) (int) $data['data']['retry_after'] );
			}

			return $result;
		}
	}

endif;
