<?php
/**
 * Admin routes of the redsys-manager/v1 API (F6, S20-S22).
 *
 * GET /users               (manage_profiles) — site users with app profile.
 * PUT /users/{id}/profile  (manage_profiles) — assign/remove a profile,
 *                          enforcing the last-administrator rule (409)
 *                          already implemented in Redsys_Manager. Idempotent.
 * GET /settings            (manage_profiles) — read-only API status block.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_REST_Admin' ) ) :

	/**
	 * Class Redsys_Manager_REST_Admin
	 */
	final class Redsys_Manager_REST_Admin {

		/**
		 * Hook route registration.
		 *
		 * @return void
		 */
		public static function init() {
			add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		}

		/**
		 * Register the namespace routes.
		 *
		 * @return void
		 */
		public static function register_routes() {
			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/users',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_list_users' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'manage_profiles' ),
					'args'                => array(
						'page'     => array(
							'type'              => 'integer',
							'default'           => 1,
							'minimum'           => 1,
							'sanitize_callback' => 'absint',
						),
						'per_page' => array(
							'type'              => 'integer',
							'default'           => 50,
							'minimum'           => 1,
							'maximum'           => 100,
							'sanitize_callback' => 'absint',
						),
						'search'   => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/users/(?P<id>\d+)/profile',
				array(
					'methods'             => 'PUT',
					'callback'            => array( __CLASS__, 'handle_set_profile' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'manage_profiles' ),
					'args'                => array(
						'id'      => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'profile' => array(
							'type'              => 'string',
							'required'          => true,
							'description'       => 'Profile key, or empty string to remove the profile.',
							'sanitize_callback' => 'sanitize_key',
						),
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/settings',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_settings' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'manage_profiles' ),
					'args'                => array(),
				)
			);
		}

		/**
		 * GET /users — site users with their app profile, for the S20 matrix.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_list_users( WP_REST_Request $request ) {
			$page     = (int) $request->get_param( 'page' );
			$per_page = (int) $request->get_param( 'per_page' );
			$search   = (string) $request->get_param( 'search' );

			$args = array(
				'number'      => $per_page,
				'paged'       => $page,
				'orderby'     => 'display_name',
				'order'       => 'ASC',
				'count_total' => true,
			);

			if ( '' !== $search ) {
				if ( is_email( $search ) ) {
					// Exact email lookup only: no surrounding wildcards, so the
					// user_email column cannot be used to enumerate addresses by
					// substring (e.g. "*@gmail.com*").
					$args['search']         = $search;
					$args['search_columns'] = array( 'user_email' );
				} else {
					// Non-email term: wildcard search on the public-ish columns,
					// never on user_email.
					$args['search']         = '*' . $search . '*';
					$args['search_columns'] = array( 'user_login', 'user_nicename', 'display_name' );
				}
			}

			/**
			 * Filter the WP_User_Query args of the admin users list.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $args    Query args.
			 * @param WP_REST_Request $request Inbound request.
			 */
			$args = (array) apply_filters( 'redsys_manager_users_args', $args, $request );

			// nosemgrep: audit.php.wp.security.wp-user-query-email-leak -- Capability-gated endpoint (manage_profiles); the user_email column is only searched on an exact is_email() match, never via substring wildcard, so it cannot be used to enumerate addresses.
			$query = new WP_User_Query( $args );

			$items = array();
			foreach ( (array) $query->get_results() as $user ) {
				$items[] = array(
					'id'           => (int) $user->ID,
					'display_name' => (string) $user->display_name,
					'email'        => (string) $user->user_email,
					'profile'      => Redsys_Manager::get_user_profile( (int) $user->ID ),
				);
			}

			$total = (int) $query->get_total();

			$response = array(
				'items'       => $items,
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => $total,
				'total_pages' => (int) ceil( $total / $per_page ),
				'profiles'    => Redsys_Manager::get_profiles(),
				'admin_count' => Redsys_Manager::count_admin_users(),
			);

			/**
			 * Filter the admin users list response before it is sent.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $response Response payload.
			 * @param WP_REST_Request $request  Inbound request.
			 */
			return rest_ensure_response( apply_filters( 'redsys_manager_users_response', $response, $request ) );
		}

		/**
		 * PUT /users/{id}/profile — delegate to Redsys_Manager::set_user_profile,
		 * which owns validation (422) and the last-admin rule (409).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_set_profile( WP_REST_Request $request ) {
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_set_profile' ) );
		}

		/**
		 * Profile assignment worker (wrapped by idempotency).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_set_profile( WP_REST_Request $request ) {
			$user_id = (int) $request['id'];

			if ( ! get_user_by( 'id', $user_id ) ) {
				return new WP_Error(
					'redsys_manager_user_not_found',
					__( 'User not found.', 'woocommerce-redsys' ),
					array( 'status' => 404 )
				);
			}

			$profile = (string) $request->get_param( 'profile' );

			$result = Redsys_Manager::set_user_profile( $user_id, $profile );
			if ( is_wp_error( $result ) ) {
				return $result;
			}

			return rest_ensure_response(
				array(
					'id'          => $user_id,
					'profile'     => Redsys_Manager::get_user_profile( $user_id ),
					'admin_count' => Redsys_Manager::count_admin_users(),
				)
			);
		}

		/**
		 * GET /settings — the read-only API status block of S22.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_settings( WP_REST_Request $request ) {
			$response = array(
				'enabled'                => Redsys_Manager::is_enabled(),
				'allow_refunds_atencion' => Redsys_Manager::allow_refunds_atencion(),
				'min_app_version'        => Redsys_Manager::min_app_version(),
				'api_version'            => Redsys_Manager::API_VERSION,
				'plugin_version'         => defined( 'REDSYS_VERSION' ) ? (string) REDSYS_VERSION : '',
				// Requests per minute PER USER (0 = unlimited; 2026-06-11).
				'rate_limit'             => (int) get_option( 'redsys_manager_rate_limit', 300 ),
			);

			/**
			 * Filter the settings response before it is sent.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $response Response payload.
			 * @param WP_REST_Request $request  Inbound request.
			 */
			return rest_ensure_response( apply_filters( 'redsys_manager_settings_response', $response, $request ) );
		}
	}

endif;
