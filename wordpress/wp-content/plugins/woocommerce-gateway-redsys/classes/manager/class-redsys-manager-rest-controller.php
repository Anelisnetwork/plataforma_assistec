<?php
/**
 * REST controller for the Redsys Manager app API (redsys-manager/v1).
 *
 * Sprint 1 surface: GET /handshake. Authentication is WordPress core
 * Application Passwords (Basic Auth over HTTPS); this controller never
 * handles raw credentials. The permission callback is the canonical guard
 * for every route in the namespace: feature enabled (opt-in), HTTPS,
 * active license, authenticated user, assigned profile and minimum app
 * version.
 *
 * Guard pattern follows Redsys_App_REST_Controller::public_permissions()
 * (same checks, own options) — see docs/api/rest-redsys-manager-v1.md in
 * the app project for the wire contract.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_REST_Controller' ) ) :

	/**
	 * Class Redsys_Manager_REST_Controller
	 */
	final class Redsys_Manager_REST_Controller {

		const APP_VERSION_HEADER = 'X-Redsys-Manager-App-Version';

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
				'/handshake',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_handshake' ),
					'permission_callback' => array( __CLASS__, 'authenticated_permissions' ),
					'args'                => array(),
				)
			);
		}

		/**
		 * Canonical guard for every redsys-manager/v1 route.
		 *
		 * Order matters and is part of the contract with the app:
		 * 1. Feature toggle (403 redsys_manager_disabled) — opt-in, default OFF.
		 * 2. WooCommerce present (503) — fail safe, never fatal.
		 * 3. HTTPS (403 redsys_manager_https_required).
		 * 4. Active license, through EITHER channel — plugins.joseconti.com
		 *    license OR WooCommerce.com subscription
		 *    (403 redsys_manager_license_inactive).
		 * 5. Authenticated user (401 redsys_manager_auth_required) — core
		 *    Application Passwords already rejected invalid credentials with
		 *    its own 401 before reaching here.
		 * 6. Assigned profile in THIS store (403 redsys_manager_no_profile).
		 * 7. Minimum app version, when the app declares one
		 *    (403 redsys_manager_app_outdated).
		 * 8. Per-user rate limit (429 redsys_manager_rate_limited).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return true|WP_Error
		 */
		public static function authenticated_permissions( WP_REST_Request $request ) {
			if ( ! Redsys_Manager::is_enabled() ) {
				return new WP_Error(
					'redsys_manager_disabled',
					__( 'The app API is not enabled in this store.', 'woocommerce-redsys' ),
					array( 'status' => 403 )
				);
			}

			if ( ! function_exists( 'WC' ) ) {
				return new WP_Error(
					'redsys_manager_woocommerce_missing',
					__( 'WooCommerce is not active in this store.', 'woocommerce-redsys' ),
					array( 'status' => 503 )
				);
			}

			if ( ! is_ssl() ) {
				return new WP_Error(
					'redsys_manager_https_required',
					__( 'HTTPS is required for the app API.', 'woocommerce-redsys' ),
					array( 'status' => 403 )
				);
			}

			if ( ! Redsys_Manager::is_license_active() ) {
				return new WP_Error(
					'redsys_manager_license_inactive',
					__( 'The plugin license is not active in this store. Both the plugins.joseconti.com license and the WooCommerce.com subscription are accepted.', 'woocommerce-redsys' ),
					array( 'status' => 403 )
				);
			}

			$user_id = get_current_user_id();
			if ( 0 === $user_id ) {
				return new WP_Error(
					'redsys_manager_auth_required',
					__( 'Authentication required. Connect with your WordPress user and an Application Password.', 'woocommerce-redsys' ),
					array( 'status' => 401 )
				);
			}

			$profile = Redsys_Manager::get_user_profile( $user_id );
			if ( '' === $profile ) {
				return new WP_Error(
					'redsys_manager_no_profile',
					__( 'This user has no app profile assigned in this store. An Administrator can assign one in wp-admin.', 'woocommerce-redsys' ),
					array( 'status' => 403 )
				);
			}

			$min_version = Redsys_Manager::min_app_version();
			$app_version = (string) $request->get_header( self::APP_VERSION_HEADER );
			if ( '' !== $min_version && '' !== $app_version && version_compare( $app_version, $min_version, '<' ) ) {
				return new WP_Error(
					'redsys_manager_app_outdated',
					__( 'The app version is older than the minimum accepted by this store. Update the app.', 'woocommerce-redsys' ),
					array(
						'status'          => 403,
						'min_app_version' => $min_version,
					)
				);
			}

			if ( class_exists( 'Redsys_Manager_Rate_Limit' ) ) {
				$rate = Redsys_Manager_Rate_Limit::check( $user_id );
				if ( is_wp_error( $rate ) ) {
					return $rate;
				}
			}

			/**
			 * Filter the final guard verdict for redsys-manager/v1 routes.
			 *
			 * Returning a WP_Error rejects the request. Allows extensions to
			 * add per-store restrictions (IP ranges, schedules, etc.).
			 *
			 * @since 31.1.0
			 *
			 * @param true|WP_Error   $verdict Guard verdict so far (true).
			 * @param WP_REST_Request $request Inbound request.
			 * @param int             $user_id Authenticated user ID.
			 * @param string          $profile Resolved profile key.
			 */
			return apply_filters( 'redsys_manager_rest_permission', true, $request, $user_id, $profile );
		}

		/**
		 * Permission callback factory: canonical guard + app capability.
		 *
		 * The server is always the source of truth (F2): every data route
		 * revalidates its capability here regardless of what the app UI
		 * shows. Returns a callable suitable for permission_callback.
		 *
		 * Generalized in Sprint 5 (no duplication): accepts a single
		 * capability or an array of alternatives — the profile passes when
		 * it holds ANY of them (e.g. product READS allow `manage_products`
		 * OR `edit_order_data`, decision 2026-06-11). The 403 reports the
		 * first (canonical) capability in `data.capability`.
		 *
		 * @param string|string[] $capability App capability key(s), matrix spec section 4.
		 *
		 * @return callable
		 */
		public static function capability_permissions( $capability ) {
			$capabilities = array_values( (array) $capability );

			return function ( WP_REST_Request $request ) use ( $capabilities ) {
				$verdict = Redsys_Manager_REST_Controller::authenticated_permissions( $request );
				if ( true !== $verdict ) {
					return $verdict;
				}

				$profile = Redsys_Manager::get_user_profile( get_current_user_id() );

				$allowed = false;
				foreach ( $capabilities as $candidate ) {
					if ( Redsys_Manager::profile_can( $profile, (string) $candidate ) ) {
						$allowed = true;
						break;
					}
				}

				if ( ! $allowed ) {
					return new WP_Error(
						'redsys_manager_forbidden',
						__( 'Your app profile does not allow this operation in this store.', 'woocommerce-redsys' ),
						array(
							'status'     => 403,
							'capability' => (string) $capabilities[0],
						)
					);
				}

				return true;
			};
		}

		/**
		 * Parse a time parameter: unix timestamp or any strtotime() string.
		 *
		 * @param mixed $value Raw parameter value.
		 *
		 * @return int Unix timestamp (UTC), or 0 when empty/unparseable.
		 */
		public static function parse_time_param( $value ) {
			$value = trim( (string) $value );

			if ( '' === $value ) {
				return 0;
			}

			if ( is_numeric( $value ) ) {
				return max( 0, (int) $value );
			}

			$ts = strtotime( $value );

			return false === $ts ? 0 : max( 0, (int) $ts );
		}

		/**
		 * Optimistic-concurrency check shared by every PATCH route (F7).
		 *
		 * Compares the expected_modified parameter of the request against
		 * the entity's real modified timestamp. A mismatch is the 409 that
		 * triggers the app's conflict policy (state changes never come
		 * through here; they always apply, F9).
		 *
		 * @param WP_REST_Request $request     Request carrying expected_modified.
		 * @param int             $current_ts  Entity modified timestamp (0 = none recorded).
		 *
		 * @return true|WP_Error
		 */
		public static function check_expected_modified( WP_REST_Request $request, $current_ts ) {
			$expected = self::parse_time_param( $request->get_param( 'expected_modified' ) );

			if ( 0 === (int) $current_ts || 0 === $expected ) {
				return true;
			}

			if ( $expected === (int) $current_ts ) {
				return true;
			}

			return new WP_Error(
				'redsys_manager_conflict',
				__( 'The resource changed on the server since it was last read. Review the differences and decide.', 'woocommerce-redsys' ),
				array(
					'status'           => 409,
					'current_modified' => (int) $current_ts,
				)
			);
		}

		/**
		 * GET /handshake — store metadata + resolved profile + capabilities.
		 *
		 * This is what the app calls on connect (F1) and on every profile
		 * refresh (F2): the response is the contract that lets the app mount
		 * the per-profile UI. The server remains the source of truth — every
		 * future route re-validates capabilities regardless of what the UI
		 * shows.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response
		 */
		public static function handle_handshake( WP_REST_Request $request ) {
			$user    = wp_get_current_user();
			$profile = Redsys_Manager::get_user_profile( $user->ID );
			$labels  = Redsys_Manager::get_profiles();

			$base_location = function_exists( 'wc_get_base_location' ) ? wc_get_base_location() : array(
				'country' => '',
				'state'   => '',
			);

			$response = array(
				'store'   => array(
					'name'            => (string) get_bloginfo( 'name' ),
					'url'             => (string) home_url(),
					'currency'        => function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : '',
					'wc_version'      => function_exists( 'WC' ) ? (string) WC()->version : '',
					'plugin_version'  => defined( 'REDSYS_VERSION' ) ? (string) REDSYS_VERSION : '',
					'api_version'     => Redsys_Manager::API_VERSION,
					'min_app_version' => Redsys_Manager::min_app_version(),
					// Merchant postal address (WooCommerce store address):
					// the app prints it as the sender on shipping labels and
					// delivery notes (S25-S27). Added in api_version 1.1.0.
					'address'         => array(
						'address_1' => (string) get_option( 'woocommerce_store_address', '' ),
						'address_2' => (string) get_option( 'woocommerce_store_address_2', '' ),
						'city'      => (string) get_option( 'woocommerce_store_city', '' ),
						'postcode'  => (string) get_option( 'woocommerce_store_postcode', '' ),
						'state'     => isset( $base_location['state'] ) ? (string) $base_location['state'] : '',
						'country'   => isset( $base_location['country'] ) ? (string) $base_location['country'] : '',
					),
				),
				'user'    => array(
					'id'           => (int) $user->ID,
					'display_name' => (string) $user->display_name,
				),
				'profile' => array(
					'key'          => $profile,
					'label'        => isset( $labels[ $profile ] ) ? (string) $labels[ $profile ] : $profile,
					'capabilities' => Redsys_Manager::get_profile_capabilities( $profile ),
				),
			);

			/**
			 * Filter the handshake response before it is sent to the app.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $response Handshake payload.
			 * @param WP_REST_Request $request  Inbound request.
			 * @param WP_User         $user     Authenticated user.
			 */
			$response = (array) apply_filters( 'redsys_manager_handshake_response', $response, $request, $user );

			/**
			 * Fires after a successful handshake.
			 *
			 * @since 31.1.0
			 *
			 * @param int    $user_id User ID.
			 * @param string $profile Resolved profile key.
			 */
			do_action( 'redsys_manager_after_handshake', (int) $user->ID, $profile );

			return rest_ensure_response( $response );
		}
	}

endif;
