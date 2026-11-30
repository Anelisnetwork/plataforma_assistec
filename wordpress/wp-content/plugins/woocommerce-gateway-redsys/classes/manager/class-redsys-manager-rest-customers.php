<?php
/**
 * Customer routes of the redsys-manager/v1 API (F5).
 *
 * GET   /customers      (view_edit_customers) — search + pagination.
 * GET   /customers/{id} (view_edit_customers) — profile + recent orders.
 * PATCH /customers/{id} (view_edit_customers) — edit with 409/422. Idempotent.
 *
 * Only the Atención and Administrador profiles hold view_edit_customers
 * (permissions matrix, spec section 4); everyone else gets the guard's 403.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_REST_Customers' ) ) :

	/**
	 * Class Redsys_Manager_REST_Customers
	 */
	final class Redsys_Manager_REST_Customers {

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
				'/customers',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_list' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'view_edit_customers' ),
					'args'                => array(
						'page'           => array(
							'type'              => 'integer',
							'default'           => 1,
							'minimum'           => 1,
							'sanitize_callback' => 'absint',
						),
						'per_page'       => array(
							'type'              => 'integer',
							'default'           => 20,
							'minimum'           => 1,
							'maximum'           => 100,
							'sanitize_callback' => 'absint',
						),
						'search'         => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'modified_after' => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/customers/(?P<id>\d+)',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( __CLASS__, 'handle_get' ),
						'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'view_edit_customers' ),
						'args'                => array(
							'id' => array(
								'type'              => 'integer',
								'required'          => true,
								'sanitize_callback' => 'absint',
							),
						),
					),
					array(
						'methods'             => 'PATCH',
						'callback'            => array( __CLASS__, 'handle_patch' ),
						'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'view_edit_customers' ),
						'args'                => array(
							'id'                => array(
								'type'              => 'integer',
								'required'          => true,
								'sanitize_callback' => 'absint',
							),
							'expected_modified' => array(
								'type'        => array( 'integer', 'string' ),
								'required'    => true,
								'description' => 'Last known modified timestamp of the customer (modified_ts).',
							),
						),
					),
				)
			);
		}

		/**
		 * Load a customer (a WP user with customer data) or fail with 404.
		 *
		 * @param int $customer_id Customer/user ID.
		 *
		 * @return WC_Customer|WP_Error
		 */
		private static function get_customer( $customer_id ) {
			$customer_id = (int) $customer_id;

			if ( $customer_id <= 0 || ! get_user_by( 'id', $customer_id ) || ! class_exists( 'WC_Customer' ) ) {
				return self::not_found();
			}

			try {
				$customer = new WC_Customer( $customer_id );
			} catch ( Exception $e ) {
				return self::not_found();
			}

			if ( $customer->get_id() <= 0 ) {
				return self::not_found();
			}

			return $customer;
		}

		/**
		 * 404 for customers.
		 *
		 * @return WP_Error
		 */
		private static function not_found() {
			return new WP_Error(
				'redsys_manager_customer_not_found',
				__( 'Customer not found.', 'woocommerce-redsys' ),
				array( 'status' => 404 )
			);
		}

		/**
		 * GET /customers — search by name/email, pagination, modified_after.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_list( WP_REST_Request $request ) {
			$page     = (int) $request->get_param( 'page' );
			$per_page = (int) $request->get_param( 'per_page' );
			$search   = (string) $request->get_param( 'search' );

			/**
			 * Filter which WP roles count as store customers for the app.
			 *
			 * @since 31.1.0
			 *
			 * @param string[] $roles Role slugs.
			 */
			$roles = (array) apply_filters( 'redsys_manager_customer_roles', array( 'customer' ) );

			$args = array(
				'role__in'    => $roles,
				'number'      => $per_page,
				'paged'       => $page,
				'orderby'     => 'registered',
				'order'       => 'DESC',
				'fields'      => 'ID',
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

			$modified_after = Redsys_Manager_REST_Controller::parse_time_param( $request->get_param( 'modified_after' ) );
			if ( $modified_after > 0 ) {
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => 'last_update',
						'value'   => $modified_after,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				);
			}

			/**
			 * Filter the WP_User_Query args of the customers list.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $args    Query args.
			 * @param WP_REST_Request $request Inbound request.
			 */
			$args = (array) apply_filters( 'redsys_manager_customers_args', $args, $request );

			// nosemgrep: audit.php.wp.security.wp-user-query-email-leak -- Capability-gated endpoint (view_edit_customers); the user_email column is only searched on an exact is_email() match, never via substring wildcard, so it cannot be used to enumerate addresses.
			$query = new WP_User_Query( $args );

			$items = array();
			foreach ( (array) $query->get_results() as $user_id ) {
				$customer = self::get_customer( (int) $user_id );
				if ( is_wp_error( $customer ) ) {
					continue;
				}
				$items[] = Redsys_Manager_Serializer::customer( $customer );
			}

			$total = (int) $query->get_total();

			$response = array(
				'items'       => $items,
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => $total,
				'total_pages' => (int) ceil( $total / $per_page ),
			);

			/**
			 * Filter the customers list response before it is sent.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $response Response payload.
			 * @param WP_REST_Request $request  Inbound request.
			 */
			return rest_ensure_response( apply_filters( 'redsys_manager_customers_response', $response, $request ) );
		}

		/**
		 * GET /customers/{id} — profile, summary and recent order history.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_get( WP_REST_Request $request ) {
			$customer = self::get_customer( (int) $request['id'] );
			if ( is_wp_error( $customer ) ) {
				return $customer;
			}

			/**
			 * Filter the customer detail response before it is sent.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $data    Response payload.
			 * @param WP_REST_Request $request Inbound request.
			 */
			return rest_ensure_response( apply_filters( 'redsys_manager_customer_response', self::detail_payload( $customer ), $request ) );
		}

		/**
		 * Full customer payload: summary plus recent order history. Shared
		 * by GET and PATCH (fix 2026-06-11: the PATCH response lacked
		 * recent_orders and the app card lost its history after saving).
		 *
		 * @param WC_Customer $customer Customer.
		 *
		 * @return array
		 */
		private static function detail_payload( $customer ) {
			$profile = Redsys_Manager::get_user_profile( get_current_user_id() );
			$data    = Redsys_Manager_Serializer::customer( $customer, true );

			/**
			 * Filter how many recent orders the customer detail includes.
			 *
			 * @since 31.1.0
			 *
			 * @param int $limit Default 10.
			 */
			$history_limit = (int) apply_filters( 'redsys_manager_customer_history_limit', 10 );

			$orders = function_exists( 'wc_get_orders' ) ? wc_get_orders(
				array(
					'type'        => 'shop_order',
					'customer_id' => $customer->get_id(),
					'limit'       => $history_limit,
					'orderby'     => 'date',
					'order'       => 'DESC',
				)
			) : array();

			$data['recent_orders'] = array();
			foreach ( (array) $orders as $order ) {
				$data['recent_orders'][] = Redsys_Manager_Serializer::order( $order, $profile );
			}

			return $data;
		}

		/**
		 * PATCH /customers/{id} — edit identity, contact and addresses with
		 * optimistic concurrency (409) and per-field validation (422).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_patch( WP_REST_Request $request ) {
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_patch' ) );
		}

		/**
		 * Customer edit worker (wrapped by idempotency).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_patch( WP_REST_Request $request ) {
			$customer = self::get_customer( (int) $request['id'] );
			if ( is_wp_error( $customer ) ) {
				return $customer;
			}

			$modified = Redsys_Manager_Serializer::date_pair( $customer->get_date_modified() );
			$conflict = Redsys_Manager_REST_Controller::check_expected_modified( $request, $modified['ts'] );
			if ( is_wp_error( $conflict ) ) {
				return $conflict;
			}

			$user = wp_get_current_user();

			/**
			 * Fires right before the app edits a customer.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Customer     $customer Customer.
			 * @param WP_REST_Request $request  Inbound request.
			 * @param int             $user_id  Acting user ID.
			 */
			do_action( 'redsys_manager_before_customer_edit', $customer, $request, (int) $user->ID );

			$first_name = $request->get_param( 'first_name' );
			if ( null !== $first_name ) {
				$customer->set_first_name( sanitize_text_field( (string) $first_name ) );
			}

			$last_name = $request->get_param( 'last_name' );
			if ( null !== $last_name ) {
				$customer->set_last_name( sanitize_text_field( (string) $last_name ) );
			}

			$email = $request->get_param( 'email' );
			if ( null !== $email ) {
				$email = sanitize_email( (string) $email );
				if ( '' === $email || ! is_email( $email ) ) {
					return new WP_Error(
						'redsys_manager_validation',
						__( 'Invalid email address.', 'woocommerce-redsys' ),
						array(
							'status' => 422,
							'field'  => 'email',
						)
					);
				}
				$existing = email_exists( $email );
				if ( false !== $existing && (int) $existing !== $customer->get_id() ) {
					return new WP_Error(
						'redsys_manager_validation',
						__( 'Another user already uses this email address.', 'woocommerce-redsys' ),
						array(
							'status' => 422,
							'field'  => 'email',
						)
					);
				}
				$customer->set_email( $email );
				$customer->set_billing_email( $email );
			}

			$phone = $request->get_param( 'phone' );
			if ( null !== $phone ) {
				$customer->set_billing_phone( sanitize_text_field( (string) $phone ) );
			}

			foreach ( array( 'billing', 'shipping' ) as $type ) {
				$address = $request->get_param( $type );
				if ( ! is_array( $address ) ) {
					continue;
				}
				$result = self::apply_address( $customer, $address, $type );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}

			$customer->save();

			/**
			 * Fires right after the app edited a customer.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Customer     $customer Customer (saved).
			 * @param WP_REST_Request $request  Inbound request.
			 * @param int             $user_id  Acting user ID.
			 */
			do_action( 'redsys_manager_after_customer_edit', $customer, $request, (int) $user->ID );

			$customer = self::get_customer( $customer->get_id() );

			// Mismo payload que el detalle (con historial): la ficha de la
			// app sustituye su cliente por esta respuesta (fix 2026-06-11).
			return rest_ensure_response( self::detail_payload( $customer ) );
		}

		/**
		 * Apply a whitelisted billing/shipping edit to a customer.
		 *
		 * @param WC_Customer $customer Customer.
		 * @param array       $address  Requested fields.
		 * @param string      $type     'billing' or 'shipping'.
		 *
		 * @return true|WP_Error
		 */
		private static function apply_address( $customer, $address, $type ) {
			$allowed = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone' );
			if ( 'billing' === $type ) {
				$allowed[] = 'email';
			}

			foreach ( $address as $key => $value ) {
				$key = sanitize_key( $key );
				if ( ! in_array( $key, $allowed, true ) ) {
					continue;
				}

				$value = sanitize_text_field( (string) $value );

				if ( 'email' === $key && '' !== $value && ! is_email( $value ) ) {
					return new WP_Error(
						'redsys_manager_validation',
						__( 'Invalid email address.', 'woocommerce-redsys' ),
						array(
							'status' => 422,
							'field'  => $type . '.email',
						)
					);
				}

				$setter = 'set_' . $type . '_' . $key;
				if ( is_callable( array( $customer, $setter ) ) ) {
					$customer->{$setter}( $value );
				}
			}

			return true;
		}
	}

endif;
