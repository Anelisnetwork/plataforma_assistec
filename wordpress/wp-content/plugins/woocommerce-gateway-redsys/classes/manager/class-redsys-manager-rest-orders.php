<?php
/**
 * Order routes of the redsys-manager/v1 API.
 *
 * GET  /picking/queue        (view_picking_queue)  — F3, no financial data.
 * GET  /orders               (view_order_basic)    — F4/F5, financial gated.
 * GET  /orders/{id}          (view_order_basic)    — detail, financial gated.
 * POST /orders/{id}/status   (mark_order_completed)— single core transition.
 * PATCH /orders/{id}         (edit_order_data)     — F7, idempotent + 409.
 * POST /orders/{id}/notes    (add_order_note)      — every profile.
 * POST /orders/{id}/refund   (refund_orders)       — F5, toggle-gated.
 * POST /orders/{id}/capture  (capture_preauth)     — F13, redsys-pre only.
 *
 * Every route runs the canonical guard plus its app capability
 * (Redsys_Manager_REST_Controller::capability_permissions). Inside, only
 * the WooCommerce PHP API is used (wc_get_orders, update_status,
 * wc_create_refund) — reuse, never duplication.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_REST_Orders' ) ) :

	/**
	 * Class Redsys_Manager_REST_Orders
	 */
	final class Redsys_Manager_REST_Orders {

		/**
		 * Order meta key of the "ready to capture" flag: the warehouse
		 * finished preparing a preauthorized order (Slice G, 2026-06-11).
		 * Not a status (core-statuses-only decision): preauthorized orders
		 * keep redsys-pre until captured; this flag is the signal Billing
		 * filters by to know what to capture.
		 */
		const READY_META = '_redsys_manager_ready';

		/**
		 * Order meta key holding the amount authorized by the preauthorization.
		 *
		 * Snapshotted when an order enters `redsys-pre` so the app can show
		 * "Autorizado (preautorización)" next to the current (possibly
		 * edited) total in S9/S14/S28. Lazily backfilled for orders that
		 * were preauthorized before this version (see ensure_authorized_total).
		 */
		const AUTHORIZED_TOTAL_META = '_redsys_manager_authorized_total';

		/**
		 * Hook route registration and the authorized-total snapshot.
		 *
		 * @return void
		 */
		public static function init() {
			add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
			add_action( 'woocommerce_order_status_redsys-pre', array( __CLASS__, 'snapshot_authorized_total' ), 10, 2 );
			// El almacenamiento legacy (CPT) descarta meta_query en
			// wc_get_orders (HPOS lo soporta nativo): este puente lo pasa a
			// WP_Query para que el flag "listo" filtre en ambos backends.
			add_filter( 'woocommerce_order_data_store_cpt_get_orders_query', array( __CLASS__, 'pass_meta_query_cpt' ), 10, 2 );
			// El flag "preparado" es trabajo PENDIENTE: cualquier transición
			// fuera de los estados preparables (completar, capturar a
			// completed, cancelar, reembolsar...) lo limpia.
			add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'maybe_clear_ready_flag' ), 10, 4 );
		}

		/**
		 * Statuses where the warehouse can mark an order as prepared
		 * (decision 2026-06-11: the warehouse NEVER transitions — it marks
		 * ready and Billing completes or captures).
		 *
		 * @return string[] Status slugs without the wc- prefix.
		 */
		private static function ready_statuses() {
			/**
			 * Filter the statuses where the ready-to-review flag applies.
			 *
			 * @since 31.2.0
			 *
			 * @param string[] $statuses Status slugs.
			 */
			return (array) apply_filters( 'redsys_manager_ready_statuses', array( 'processing', 'redsys-pre' ) );
		}

		/**
		 * Clear the prepared flag when the order leaves the preparable
		 * statuses: a completed/cancelled/refunded order is no longer
		 * pending work, so the "Preparados" filter stays truthful.
		 *
		 * @param int           $order_id Order ID.
		 * @param string        $from     Previous status.
		 * @param string        $to       New status.
		 * @param WC_Order|null $order    Order when provided by the hook.
		 *
		 * @return void
		 */
		public static function maybe_clear_ready_flag( $order_id, $from, $to, $order = null ) {
			if ( in_array( $to, self::ready_statuses(), true ) ) {
				return;
			}
			if ( ! is_a( $order, 'WC_Order' ) ) {
				$order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_id ) : false;
			}
			if ( $order && is_a( $order, 'WC_Order' ) && 'yes' === (string) $order->get_meta( self::READY_META ) ) {
				$order->delete_meta_data( self::READY_META );
				$order->save();
			}
		}

		/**
		 * Forward meta_query from wc_get_orders args to the legacy CPT query.
		 *
		 * @param array $query      WP_Query args built by the data store.
		 * @param array $query_vars Original wc_get_orders args.
		 *
		 * @return array
		 */
		public static function pass_meta_query_cpt( $query, $query_vars ) {
			if ( ! empty( $query_vars['meta_query'] ) ) {
				$existing            = isset( $query['meta_query'] ) ? (array) $query['meta_query'] : array();
				$query['meta_query'] = array_merge( $existing, array( (array) $query_vars['meta_query'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			}
			return $query;
		}

		/**
		 * Snapshot the authorized amount the moment an order becomes
		 * preauthorized (any entry path: redirect, InSite, Bizum, etc.).
		 *
		 * @param int           $order_id Order ID.
		 * @param WC_Order|null $order    Order when provided by the hook.
		 *
		 * @return void
		 */
		public static function snapshot_authorized_total( $order_id, $order = null ) {
			if ( ! is_a( $order, 'WC_Order' ) ) {
				$order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_id ) : false;
			}
			if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
				return;
			}
			$order->update_meta_data( self::AUTHORIZED_TOTAL_META, (string) $order->get_total() );
			$order->save();
		}

		/**
		 * Lazy backfill of the authorized total for orders preauthorized
		 * before the snapshot hook existed: records the CURRENT total as
		 * authorized, so it must run BEFORE any app edit changes the total.
		 *
		 * @param WC_Order $order Order in redsys-pre status.
		 *
		 * @return void
		 */
		private static function ensure_authorized_total( $order ) {
			if ( 'redsys-pre' !== $order->get_status() ) {
				return;
			}
			if ( '' !== (string) $order->get_meta( self::AUTHORIZED_TOTAL_META ) ) {
				return;
			}
			self::snapshot_authorized_total( $order->get_id(), $order );
		}

		/**
		 * Shared pagination args.
		 *
		 * @return array
		 */
		private static function pagination_args() {
			return array(
				'page'     => array(
					'type'              => 'integer',
					'default'           => 1,
					'minimum'           => 1,
					'sanitize_callback' => 'absint',
				),
				'per_page' => array(
					'type'              => 'integer',
					'default'           => 20,
					'minimum'           => 1,
					'maximum'           => 100,
					'sanitize_callback' => 'absint',
				),
			);
		}

		/**
		 * Register the namespace routes.
		 *
		 * @return void
		 */
		public static function register_routes() {
			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/picking/queue',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_picking_queue' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'view_picking_queue' ),
					'args'                => array_merge(
						self::pagination_args(),
						array(
							'modified_after' => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
						)
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/orders',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_list_orders' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'view_order_basic' ),
					'args'                => array_merge(
						self::pagination_args(),
						array(
							'status'         => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
							'date_after'     => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
							'date_before'    => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
							'modified_after' => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
							'search'         => array(
								'type'              => 'string',
								'default'           => '',
								'sanitize_callback' => 'sanitize_text_field',
							),
							'ready'          => array(
								'type'              => 'string',
								'default'           => '',
								'enum'              => array( '', 'true', 'false' ),
								'sanitize_callback' => 'sanitize_key',
							),
						)
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/orders/(?P<id>\d+)',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( __CLASS__, 'handle_get_order' ),
						'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'view_order_basic' ),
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
						'callback'            => array( __CLASS__, 'handle_patch_order' ),
						// adjust_preauth_lines (almacen): el worker limita ese
						// caso a cantidades de líneas sobre redsys-pre.
						'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( array( 'edit_order_data', 'adjust_preauth_lines' ) ),
						'args'                => array(
							'id'                => array(
								'type'              => 'integer',
								'required'          => true,
								'sanitize_callback' => 'absint',
							),
							'expected_modified' => array(
								'type'        => array( 'integer', 'string' ),
								'required'    => true,
								'description' => 'Last known modified timestamp of the order (modified_ts).',
							),
						),
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/orders/(?P<id>\d+)/status',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'handle_order_status' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'mark_order_completed' ),
					'args'                => array(
						'id'     => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'status' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_key',
						),
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/orders/(?P<id>\d+)/notes',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'handle_add_note' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'add_order_note' ),
					'args'                => array(
						'id'               => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'note'             => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_textarea_field',
						),
						'is_customer_note' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/orders/(?P<id>\d+)/ready',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'handle_ready' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'mark_order_completed' ),
					'args'                => array(
						'id'    => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'ready' => array(
							'type'    => 'boolean',
							'default' => true,
						),
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/orders/(?P<id>\d+)/capture',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'handle_capture' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'capture_preauth' ),
					'args'                => array(
						'id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				)
			);

			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/orders/(?P<id>\d+)/refund',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'handle_refund' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'refund_orders' ),
					'args'                => array(
						'id'         => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'amount'     => array(
							'type'    => array( 'number', 'string' ),
							'default' => '',
						),
						// Required unless previewing — enforced in the
						// worker (422 with field=reason), not here, so the
						// preview calculation can run without one.
						'reason'     => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_textarea_field',
						),
						'line_items' => array(
							'type'    => 'array',
							'default' => array(),
						),
						'restock'    => array(
							'type'    => array( 'boolean', 'null' ),
							'default' => null,
						),
						'preview'    => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
				)
			);
		}

		/**
		 * Load a real order (never a refund object) or fail with 404.
		 *
		 * @param int $order_id Order ID.
		 *
		 * @return WC_Order|WP_Error
		 */
		private static function get_order( $order_id ) {
			$order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_id ) : false;

			if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
				return new WP_Error(
					'redsys_manager_order_not_found',
					__( 'Order not found.', 'woocommerce-redsys' ),
					array( 'status' => 404 )
				);
			}

			return $order;
		}

		/**
		 * Current profile of the authenticated user.
		 *
		 * @return string
		 */
		private static function profile() {
			return Redsys_Manager::get_user_profile( get_current_user_id() );
		}

		/**
		 * Statuses listed by default in /orders (no explicit filter):
		 * every registered status EXCEPT internal ones like the Blocks
		 * checkout draft — the app must never show draft orders
		 * (fix 2026-06-11, caught by Jose in the S5-B test point).
		 *
		 * @return string[] Status slugs without the wc- prefix.
		 */
		private static function visible_statuses() {
			$known = function_exists( 'wc_get_order_statuses' ) ? array_keys( wc_get_order_statuses() ) : array();
			$slugs = array();
			foreach ( $known as $status ) {
				$slugs[] = 0 === strpos( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
			}

			/**
			 * Filter the statuses hidden from the app order lists.
			 *
			 * @since 31.2.0
			 *
			 * @param string[] $hidden Status slugs hidden by default.
			 */
			$hidden = (array) apply_filters( 'redsys_manager_hidden_statuses', array( 'checkout-draft' ) );

			return array_values( array_diff( $slugs, $hidden ) );
		}

		/**
		 * Whether a status is hidden from the app order lists.
		 *
		 * @param string $status Status slug without the wc- prefix.
		 *
		 * @return bool
		 */
		private static function is_hidden_status( $status ) {
			return ! in_array( $status, self::visible_statuses(), true );
		}

		/**
		 * GET /picking/queue — F3: oldest first, no financial fields.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_picking_queue( WP_REST_Request $request ) {
			$page     = (int) $request->get_param( 'page' );
			$per_page = (int) $request->get_param( 'per_page' );

			/**
			 * Filter the order statuses that form the picking queue.
			 *
			 * Since 2026-06-11 the default includes 'redsys-pre' (Redsys
			 * preauthorized orders): they are prepared as usual in the
			 * warehouse, but the app never transitions them — capturing the
			 * preauthorization is their only way out of the queue.
			 *
			 * @since 31.1.0
			 *
			 * @param string[] $statuses Status slugs without the wc- prefix.
			 */
			$statuses = (array) apply_filters( 'redsys_manager_picking_statuses', array( 'processing', 'redsys-pre' ) );

			$args = array(
				'type'     => 'shop_order',
				'status'   => $statuses,
				'limit'    => $per_page,
				'page'     => $page,
				'paginate' => true,
				'orderby'  => 'date',
				'order'    => 'ASC',
				// Los preautorizados marcados "listo para cobrar" salen de
				// la cola (Slice G): la cola es "pendiente de preparar".
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => self::READY_META,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => self::READY_META,
						'value'   => 'yes',
						'compare' => '!=',
					),
				),
			);

			$modified_after = Redsys_Manager_REST_Controller::parse_time_param( $request->get_param( 'modified_after' ) );
			if ( $modified_after > 0 ) {
				$args['date_modified'] = '>' . $modified_after;
			}

			/**
			 * Filter the wc_get_orders args of the picking queue.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $args    Query args.
			 * @param WP_REST_Request $request Inbound request.
			 */
			$args = (array) apply_filters( 'redsys_manager_picking_queue_args', $args, $request );

			$result = wc_get_orders( $args );
			$orders = is_object( $result ) && isset( $result->orders ) ? $result->orders : array();

			$items = array();
			foreach ( $orders as $order ) {
				$items[] = Redsys_Manager_Serializer::order_picking( $order );
			}

			$response = array(
				'items'       => $items,
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => is_object( $result ) && isset( $result->total ) ? (int) $result->total : count( $items ),
				'total_pages' => is_object( $result ) && isset( $result->max_num_pages ) ? (int) $result->max_num_pages : 1,
			);

			/**
			 * Filter the picking queue response before it is sent.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $response Response payload.
			 * @param WP_REST_Request $request  Inbound request.
			 */
			return rest_ensure_response( apply_filters( 'redsys_manager_picking_queue_response', $response, $request ) );
		}

		/**
		 * GET /orders — F4/F5: filters + profile-gated financial block.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_list_orders( WP_REST_Request $request ) {
			$page     = (int) $request->get_param( 'page' );
			$per_page = (int) $request->get_param( 'per_page' );
			$profile  = self::profile();
			$search   = (string) $request->get_param( 'search' );

			if ( '' !== $search && function_exists( 'wc_order_search' ) ) {
				return self::list_orders_by_search( $search, $request, $profile );
			}

			$args = array(
				'type'     => 'shop_order',
				'limit'    => $per_page,
				'page'     => $page,
				'paginate' => true,
				'orderby'  => 'date',
				'order'    => 'DESC',
			);

			$status = sanitize_key( (string) $request->get_param( 'status' ) );
			if ( '' !== $status ) {
				$known = function_exists( 'wc_get_order_statuses' ) ? array_keys( wc_get_order_statuses() ) : array();
				if ( ! in_array( 'wc-' . $status, $known, true ) ) {
					return new WP_Error(
						'redsys_manager_validation',
						__( 'Unknown order status.', 'woocommerce-redsys' ),
						array(
							'status' => 422,
							'field'  => 'status',
						)
					);
				}
				$args['status'] = array( $status );
			} else {
				// Without an explicit filter, list only visible statuses:
				// drafts (checkout-draft) never reach the app.
				$args['status'] = self::visible_statuses();
			}

			$date_after  = Redsys_Manager_REST_Controller::parse_time_param( $request->get_param( 'date_after' ) );
			$date_before = Redsys_Manager_REST_Controller::parse_time_param( $request->get_param( 'date_before' ) );
			if ( $date_after > 0 && $date_before > 0 ) {
				$args['date_created'] = $date_after . '...' . $date_before;
			} elseif ( $date_after > 0 ) {
				$args['date_created'] = '>=' . $date_after;
			} elseif ( $date_before > 0 ) {
				$args['date_created'] = '<=' . $date_before;
			}

			// Filtro "listo para cobrar" (Slice G): ready=true|false.
			$ready = sanitize_key( (string) $request->get_param( 'ready' ) );
			if ( 'true' === $ready ) {
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => self::READY_META,
						'value' => 'yes',
					),
				);
			} elseif ( 'false' === $ready ) {
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => self::READY_META,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => self::READY_META,
						'value'   => 'yes',
						'compare' => '!=',
					),
				);
			}

			$modified_after = Redsys_Manager_REST_Controller::parse_time_param( $request->get_param( 'modified_after' ) );
			if ( $modified_after > 0 ) {
				$args['date_modified'] = '>' . $modified_after;
			}

			/**
			 * Filter the wc_get_orders args of the orders list.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $args    Query args.
			 * @param WP_REST_Request $request Inbound request.
			 */
			$args = (array) apply_filters( 'redsys_manager_orders_args', $args, $request );

			$result = wc_get_orders( $args );
			$orders = is_object( $result ) && isset( $result->orders ) ? $result->orders : array();

			$items = array();
			foreach ( $orders as $order ) {
				$items[] = Redsys_Manager_Serializer::order( $order, $profile );
			}

			$response = array(
				'items'       => $items,
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => is_object( $result ) && isset( $result->total ) ? (int) $result->total : count( $items ),
				'total_pages' => is_object( $result ) && isset( $result->max_num_pages ) ? (int) $result->max_num_pages : 1,
			);

			/**
			 * Filter the orders list response before it is sent.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $response Response payload.
			 * @param WP_REST_Request $request  Inbound request.
			 */
			return rest_ensure_response( apply_filters( 'redsys_manager_orders_response', $response, $request ) );
		}

		/**
		 * Orders list in search mode: wc_order_search works on both HPOS and
		 * legacy storage, so the page is sliced in PHP.
		 *
		 * @param string          $search  Search term.
		 * @param WP_REST_Request $request Request.
		 * @param string          $profile Requesting profile.
		 *
		 * @return WP_REST_Response
		 */
		private static function list_orders_by_search( $search, WP_REST_Request $request, $profile ) {
			$page     = (int) $request->get_param( 'page' );
			$per_page = (int) $request->get_param( 'per_page' );
			$status   = sanitize_key( (string) $request->get_param( 'status' ) );

			$ids = wc_order_search( $search );

			/**
			 * Filter the order IDs matched by a search before pagination.
			 *
			 * @since 31.1.0
			 *
			 * @param int[]  $ids    Matched order IDs.
			 * @param string $search Search term.
			 */
			$ids = (array) apply_filters( 'redsys_manager_order_search_ids', $ids, $search );

			$matched = array();
			foreach ( $ids as $order_id ) {
				$order = wc_get_order( (int) $order_id );
				if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
					continue;
				}
				if ( '' !== $status && $order->get_status() !== $status ) {
					continue;
				}
				// Drafts and other hidden statuses never reach the app.
				if ( '' === $status && self::is_hidden_status( (string) $order->get_status() ) ) {
					continue;
				}
				$matched[] = $order;
			}

			$total = count( $matched );
			$slice = array_slice( $matched, ( $page - 1 ) * $per_page, $per_page );

			$items = array();
			foreach ( $slice as $order ) {
				$items[] = Redsys_Manager_Serializer::order( $order, $profile );
			}

			$response = array(
				'items'       => $items,
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => $total,
				'total_pages' => (int) ceil( $total / $per_page ),
			);

			/** This filter is documented above in handle_list_orders(). */
			return rest_ensure_response( apply_filters( 'redsys_manager_orders_response', $response, $request ) );
		}

		/**
		 * GET /orders/{id} — detail with notes, financial gated by profile.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_get_order( WP_REST_Request $request ) {
			$order = self::get_order( (int) $request['id'] );
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			return rest_ensure_response( Redsys_Manager_Serializer::order( $order, self::profile(), true ) );
		}

		/**
		 * POST /orders/{id}/status — the ONLY server transition of v1:
		 * processing -> completed ("Marcar enviado" and "Completar pedido"
		 * are the same transition with different UI labels). Anything else
		 * is 409 redsys_manager_invalid_transition. Idempotent.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_order_status( WP_REST_Request $request ) {
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_order_status' ) );
		}

		/**
		 * Status transition worker (wrapped by idempotency).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_order_status( WP_REST_Request $request ) {
			$order = self::get_order( (int) $request['id'] );
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			$target  = sanitize_key( (string) $request->get_param( 'status' ) );
			$current = (string) $order->get_status();

			/**
			 * Filter the allowed server-side status transitions of the app.
			 *
			 * Spec decision (2026-06-10): core statuses only, single
			 * transition processing -> completed.
			 *
			 * @since 31.1.0
			 *
			 * @param array $transitions Map of current status => allowed targets.
			 */
			$transitions = (array) apply_filters(
				'redsys_manager_allowed_transitions',
				array( 'processing' => array( 'completed' ) )
			);

			if ( $current === $target ) {
				// Replay-friendly no-op: the work is already reflected.
				return rest_ensure_response( Redsys_Manager_Serializer::order( $order, self::profile(), true ) );
			}

			$allowed = isset( $transitions[ $current ] ) ? (array) $transitions[ $current ] : array();
			if ( ! in_array( $target, $allowed, true ) ) {
				return new WP_Error(
					'redsys_manager_invalid_transition',
					__( 'This status change is not allowed from the order\'s current status.', 'woocommerce-redsys' ),
					array(
						'status'         => 409,
						'current_status' => $current,
					)
				);
			}

			$user = wp_get_current_user();

			/**
			 * Fires right before the app changes an order status.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Order $order   Order.
			 * @param string   $target  Target status.
			 * @param string   $current Current status.
			 * @param int      $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_before_order_status', $order, $target, $current, (int) $user->ID );

			$note = sprintf(
				/* translators: %s: employee display name. */
				__( 'Status changed via the Redsys Manager app by %s.', 'woocommerce-redsys' ),
				$user->display_name
			);

			/**
			 * Filter the order note recorded on an app status change.
			 *
			 * @since 31.1.0
			 *
			 * @param string   $note  Note text.
			 * @param WC_Order $order Order.
			 */
			$note = (string) apply_filters( 'redsys_manager_status_change_note', $note, $order );

			$order->update_status( $target, $note );

			/**
			 * Fires right after the app changed an order status.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Order $order   Order (already transitioned).
			 * @param string   $target  Target status.
			 * @param string   $current Previous status.
			 * @param int      $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_after_order_status', $order, $target, $current, (int) $user->ID );

			return rest_ensure_response( Redsys_Manager_Serializer::order( wc_get_order( $order->get_id() ), self::profile(), true ) );
		}

		/**
		 * PATCH /orders/{id} — F7: edit lines / addresses / customer note
		 * with expected_modified (409 conflict) and per-field 422. Idempotent.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_patch_order( WP_REST_Request $request ) {
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_patch_order' ) );
		}

		/**
		 * Order edit worker (wrapped by idempotency).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_patch_order( WP_REST_Request $request ) {
			$order = self::get_order( (int) $request['id'] );
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			// Perfil con `adjust_preauth_lines` pero SIN `edit_order_data`
			// (almacén): edición SCOPED — solo cantidades de líneas
			// existentes y solo en pedidos preautorizados (Slice G,
			// decisión José 2026-06-11: quien pesa, apunta).
			$profile = self::profile();
			if ( ! Redsys_Manager::profile_can( $profile, 'edit_order_data' ) ) {
				/** This filter is documented in do_capture(). */
				$capturable = (array) apply_filters( 'redsys_manager_capturable_statuses', array( 'redsys-pre' ) );

				$line_items   = $request->get_param( 'line_items' );
				$solo_lineas  = is_array( $line_items ) && ! empty( $line_items );
				$sin_extras   = null === $request->get_param( 'shipping_address' )
					&& null === $request->get_param( 'billing_address' )
					&& null === $request->get_param( 'customer_note' );
				$solo_existentes = true;
				if ( $solo_lineas ) {
					foreach ( $line_items as $edit ) {
						if ( ! is_array( $edit ) || empty( $edit['id'] ) ) {
							$solo_existentes = false;
							break;
						}
					}
				}

				if ( ! in_array( $order->get_status(), $capturable, true ) || ! $solo_lineas || ! $sin_extras || ! $solo_existentes ) {
					return new WP_Error(
						'redsys_manager_forbidden',
						__( 'Your app profile only allows adjusting line quantities of preauthorized orders.', 'woocommerce-redsys' ),
						array(
							'status'     => 403,
							'capability' => 'edit_order_data',
						)
					);
				}
			}

			/**
			 * Filter which order statuses accept data edits from the app.
			 *
			 * Since 2026-06-11 the default includes 'redsys-pre' so the final
			 * amount of a preauthorized order (e.g. real weight) can be
			 * adjusted by editing its lines before capturing.
			 *
			 * @since 31.1.0
			 *
			 * @param string[] $statuses Editable status slugs.
			 */
			$editable = (array) apply_filters( 'redsys_manager_editable_statuses', array( 'pending', 'on-hold', 'processing', 'redsys-pre' ) );
			if ( ! in_array( $order->get_status(), $editable, true ) ) {
				return new WP_Error(
					'redsys_manager_not_editable',
					__( 'This order can no longer be edited from the app.', 'woocommerce-redsys' ),
					array(
						'status'         => 409,
						'current_status' => (string) $order->get_status(),
					)
				);
			}

			$modified = Redsys_Manager_Serializer::date_pair( $order->get_date_modified() );
			$conflict = Redsys_Manager_REST_Controller::check_expected_modified( $request, $modified['ts'] );
			if ( is_wp_error( $conflict ) ) {
				return $conflict;
			}

			// Preauthorized order edited before any snapshot existed: record
			// the authorized amount BEFORE the edit changes the total (F13).
			self::ensure_authorized_total( $order );

			$user = wp_get_current_user();

			/**
			 * Fires right before the app edits an order's data.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Order        $order   Order.
			 * @param WP_REST_Request $request Inbound request.
			 * @param int             $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_before_order_edit', $order, $request, (int) $user->ID );

			$lines_changed = false;

			$line_items = $request->get_param( 'line_items' );
			if ( is_array( $line_items ) ) {
				$result = self::apply_line_items( $order, $line_items );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				$lines_changed = $result;
			}

			foreach ( array( 'shipping_address', 'billing_address' ) as $address_param ) {
				$address = $request->get_param( $address_param );
				if ( ! is_array( $address ) ) {
					continue;
				}
				$result = self::apply_address( $order, $address, 'shipping_address' === $address_param ? 'shipping' : 'billing' );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}

			$customer_note = $request->get_param( 'customer_note' );
			if ( null !== $customer_note ) {
				$order->set_customer_note( sanitize_textarea_field( (string) $customer_note ) );
			}

			if ( $lines_changed ) {
				$order->calculate_totals();
			}

			$order->save();

			/**
			 * Filter whether app edits leave an audit note on the order.
			 *
			 * @since 31.1.0
			 *
			 * @param bool     $log   Default true.
			 * @param WC_Order $order Order.
			 */
			if ( apply_filters( 'redsys_manager_log_order_edits', true, $order ) ) {
				$order->add_order_note(
					sprintf(
						/* translators: %s: employee display name. */
						__( 'Order edited via the Redsys Manager app by %s.', 'woocommerce-redsys' ),
						$user->display_name
					)
				);
			}

			/**
			 * Fires right after the app edited an order's data.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Order        $order   Order (saved).
			 * @param WP_REST_Request $request Inbound request.
			 * @param int             $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_after_order_edit', $order, $request, (int) $user->ID );

			return rest_ensure_response( Redsys_Manager_Serializer::order( wc_get_order( $order->get_id() ), self::profile(), true ) );
		}

		/**
		 * Apply line item edits: quantity change (stepper), removal
		 * (quantity 0) and addition (product_id without id). S7/S9/S14.
		 *
		 * @param WC_Order $order Order.
		 * @param array    $line_items Requested edits.
		 *
		 * @return bool|WP_Error True when something changed.
		 */
		private static function apply_line_items( $order, $line_items ) {
			$changed = false;

			foreach ( $line_items as $index => $edit ) {
				if ( ! is_array( $edit ) ) {
					return self::validation_error( 'line_items', __( 'Each line item edit must be an object.', 'woocommerce-redsys' ) );
				}

				$quantity = isset( $edit['quantity'] ) ? $edit['quantity'] : null;
				if ( ! is_numeric( $quantity ) || (int) $quantity < 0 ) {
					return self::validation_error( 'line_items.' . $index . '.quantity', __( 'Quantity must be zero or a positive number.', 'woocommerce-redsys' ) );
				}
				$quantity = (int) $quantity;

				if ( ! empty( $edit['id'] ) ) {
					$item = $order->get_item( (int) $edit['id'], false );
					if ( ! $item || ! is_a( $item, 'WC_Order_Item_Product' ) ) {
						return self::validation_error( 'line_items.' . $index . '.id', __( 'Line item not found in this order.', 'woocommerce-redsys' ) );
					}

					if ( 0 === $quantity ) {
						$order->remove_item( (int) $edit['id'] );
						$changed = true;
						continue;
					}

					$old_quantity  = max( 1, (int) $item->get_quantity() );
					$unit_subtotal = (float) $item->get_subtotal() / $old_quantity;
					$unit_total    = (float) $item->get_total() / $old_quantity;

					$item->set_quantity( $quantity );
					$item->set_subtotal( (string) wc_format_decimal( $unit_subtotal * $quantity ) );
					$item->set_total( (string) wc_format_decimal( $unit_total * $quantity ) );
					$item->save();
					$changed = true;
					continue;
				}

				if ( empty( $edit['product_id'] ) ) {
					return self::validation_error( 'line_items.' . $index, __( 'Provide an existing line id or a product_id to add.', 'woocommerce-redsys' ) );
				}

				if ( 0 === $quantity ) {
					return self::validation_error( 'line_items.' . $index . '.quantity', __( 'Quantity must be at least 1 to add a product.', 'woocommerce-redsys' ) );
				}

				$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $edit['product_id'] ) : false;
				if ( ! $product || ! $product->exists() ) {
					return self::validation_error( 'line_items.' . $index . '.product_id', __( 'Product not found.', 'woocommerce-redsys' ) );
				}

				$order->add_product( $product, $quantity );
				$changed = true;
			}

			return $changed;
		}

		/**
		 * Apply a whitelisted address edit to an order.
		 *
		 * @param WC_Order $order   Order.
		 * @param array    $address Requested fields.
		 * @param string   $type    'shipping' or 'billing'.
		 *
		 * @return true|WP_Error
		 */
		private static function apply_address( $order, $address, $type ) {
			$allowed = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone' );
			if ( 'billing' === $type ) {
				$allowed[] = 'email';
			}

			$clean = array();
			foreach ( $address as $key => $value ) {
				$key = sanitize_key( $key );
				if ( ! in_array( $key, $allowed, true ) ) {
					continue;
				}
				$value = sanitize_text_field( (string) $value );

				if ( 'email' === $key && '' !== $value && ! is_email( $value ) ) {
					return self::validation_error( $type . '_address.email', __( 'Invalid email address.', 'woocommerce-redsys' ) );
				}

				$clean[ $key ] = $value;
			}

			if ( ! empty( $clean ) ) {
				$order->set_address( $clean, $type );
			}

			return true;
		}

		/**
		 * Build the per-field 422 used across the API (S24 presentation).
		 *
		 * @param string $field   Field path.
		 * @param string $message Translated message.
		 *
		 * @return WP_Error
		 */
		private static function validation_error( $field, $message ) {
			return new WP_Error(
				'redsys_manager_validation',
				$message,
				array(
					'status' => 422,
					'field'  => $field,
				)
			);
		}

		/**
		 * POST /orders/{id}/notes — every profile can add a note. Idempotent.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_add_note( WP_REST_Request $request ) {
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_add_note' ) );
		}

		/**
		 * Note creation worker (wrapped by idempotency).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_add_note( WP_REST_Request $request ) {
			$order = self::get_order( (int) $request['id'] );
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			$note = trim( (string) $request->get_param( 'note' ) );
			if ( '' === $note ) {
				return self::validation_error( 'note', __( 'The note cannot be empty.', 'woocommerce-redsys' ) );
			}

			$is_customer_note = (bool) $request->get_param( 'is_customer_note' );
			$user             = wp_get_current_user();

			/**
			 * Fires right before the app adds an order note.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Order $order            Order.
			 * @param string   $note             Note content.
			 * @param bool     $is_customer_note Whether the customer will see it.
			 * @param int      $user_id          Acting user ID.
			 */
			do_action( 'redsys_manager_before_add_note', $order, $note, $is_customer_note, (int) $user->ID );

			$note_id = $order->add_order_note( $note, $is_customer_note, true );

			/**
			 * Fires right after the app added an order note.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Order $order   Order.
			 * @param int      $note_id Created note ID.
			 * @param int      $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_after_add_note', $order, (int) $note_id, (int) $user->ID );

			return rest_ensure_response(
				array(
					'note_id' => (int) $note_id,
					'notes'   => Redsys_Manager_Serializer::order_notes( $order->get_id() ),
				)
			);
		}

		/**
		 * POST /orders/{id}/refund — F5/S15: total, by line items, or a
		 * legacy free amount; reason required, capability already gated by
		 * the per-store toggle for the Atención profile. Never queued
		 * app-side; idempotency still honored as a safety net. With
		 * `preview: true` the request is a pure calculation (no refund is
		 * created, no idempotency): the app shows the EXACT amount —
		 * including any adjustment hooked into `redsys_manager_refund_lines`
		 * (v2: WooCommerce Autónomos IRPF) — before the employee confirms.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_refund( WP_REST_Request $request ) {
			if ( rest_sanitize_boolean( $request->get_param( 'preview' ) ) ) {
				return self::do_refund( $request );
			}
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_refund' ) );
		}

		/**
		 * Refund worker (wrapped by idempotency unless previewing).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_refund( WP_REST_Request $request ) {
			$order = self::get_order( (int) $request['id'] );
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			$preview = rest_sanitize_boolean( $request->get_param( 'preview' ) );
			$reason  = trim( (string) $request->get_param( 'reason' ) );
			if ( '' === $reason && ! $preview ) {
				return self::validation_error( 'reason', __( 'A refund reason is required.', 'woocommerce-redsys' ) );
			}

			$remaining = (float) $order->get_remaining_refund_amount();

			// Per-line mode (S15 "Por productos"): quantities per order item
			// (products and shipping); the server computes the amounts.
			$lines_raw    = $request->get_param( 'line_items' );
			$refund_lines = array();
			$detail       = array();

			if ( is_array( $lines_raw ) && ! empty( $lines_raw ) ) {
				$built = self::build_refund_lines( $order, $lines_raw );
				if ( is_wp_error( $built ) ) {
					return $built;
				}

				/**
				 * Filter the per-line refund amounts before previewing or
				 * creating the refund. Each entry is keyed by order item id:
				 * `array( 'qty' => int, 'refund_total' => float,
				 * 'refund_tax' => array( tax_id => float ) )`. The total
				 * amount is recomputed AFTER this filter, so adjustments
				 * (v2: WooCommerce Autónomos discounting IRPF retention)
				 * reach both the preview and the actual refund.
				 *
				 * @since 31.1.0
				 *
				 * @param array    $lines     Refund lines for wc_create_refund.
				 * @param WC_Order $order     Order.
				 * @param array    $lines_raw Lines as requested by the app.
				 */
				$refund_lines = apply_filters( 'redsys_manager_refund_lines', $built['lines'], $order, $lines_raw );

				$amount = 0.0;
				foreach ( $refund_lines as $item_id => $line ) {
					$line_total = (float) $line['refund_total'];
					$line_tax   = 0.0;
					if ( isset( $line['refund_tax'] ) && is_array( $line['refund_tax'] ) ) {
						$line_tax = (float) array_sum( $line['refund_tax'] );
					}
					$amount                  += $line_total + $line_tax;
					$detail[ (int) $item_id ] = array(
						'id'        => (int) $item_id,
						// Shipping is stored with qty 0 (Woo convention) but
						// travels as 1 on the wire (the whole line).
						'quantity'  => max( 1, (int) $line['qty'] ),
						'total'     => (string) wc_format_decimal( $line_total, wc_get_price_decimals() ),
						'total_tax' => (string) wc_format_decimal( $line_tax, wc_get_price_decimals() ),
					);
				}
				$amount = (float) wc_format_decimal( $amount, wc_get_price_decimals() );
			} else {
				// Amount mode: explicit amount, or the full remaining total.
				$amount_raw = $request->get_param( 'amount' );
				$amount     = ( null === $amount_raw || '' === $amount_raw ) ? $remaining : (float) wc_format_decimal( $amount_raw );
			}

			if ( $amount <= 0 || $amount > $remaining + 0.000001 ) {
				return new WP_Error(
					'redsys_manager_validation',
					sprintf(
						/* translators: %s: maximum refundable amount. */
						__( 'Invalid refund amount. The maximum refundable amount is %s.', 'woocommerce-redsys' ),
						(string) $remaining
					),
					array(
						'status'    => 422,
						'field'     => empty( $refund_lines ) ? 'amount' : 'line_items',
						'remaining' => (string) $remaining,
					)
				);
			}

			if ( $preview ) {
				return rest_ensure_response(
					array(
						'preview'          => true,
						'amount'           => (string) wc_format_decimal( $amount, wc_get_price_decimals() ),
						'currency'         => (string) $order->get_currency(),
						'remaining_refund' => (string) $remaining,
						'lines'            => array_values( $detail ),
					)
				);
			}

			if ( ! function_exists( 'wc_create_refund' ) ) {
				return new WP_Error(
					'redsys_manager_woocommerce_missing',
					__( 'WooCommerce refund API is not available.', 'woocommerce-redsys' ),
					array( 'status' => 503 )
				);
			}

			$user = wp_get_current_user();

			// Restock only makes sense when the app says WHAT came back:
			// default true in per-line mode (wp-admin behavior), false in
			// amount mode (nothing to restock).
			$restock_param   = $request->get_param( 'restock' );
			$restock_default = ! empty( $refund_lines ) && ( null === $restock_param || rest_sanitize_boolean( $restock_param ) );

			/**
			 * Fires right before the app creates a refund.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Order $order   Order.
			 * @param float    $amount  Refund amount.
			 * @param string   $reason  Reason.
			 * @param int      $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_before_refund', $order, $amount, $reason, (int) $user->ID );

			$refund = wc_create_refund(
				array(
					'order_id'       => $order->get_id(),
					'amount'         => $amount,
					'reason'         => $reason,
					'line_items'     => $refund_lines,
					/**
					 * Filter whether app refunds are also sent to the payment gateway.
					 *
					 * @since 31.1.0
					 *
					 * @param bool     $refund_payment Default true.
					 * @param WC_Order $order          Order.
					 */
					'refund_payment' => (bool) apply_filters( 'redsys_manager_refund_payment', true, $order ),
					/**
					 * Filter whether app refunds restock the refunded items.
					 *
					 * @since 31.1.0
					 *
					 * @param bool     $restock Default: the app's `restock`
					 *                          param (true) in per-line mode,
					 *                          false in amount mode.
					 * @param WC_Order $order   Order.
					 */
					'restock_items'  => (bool) apply_filters( 'redsys_manager_refund_restock', $restock_default, $order ),
				)
			);

			if ( is_wp_error( $refund ) ) {
				$data = $refund->get_error_data();
				if ( ! is_array( $data ) || ! isset( $data['status'] ) ) {
					$refund->add_data( array( 'status' => 422 ) );
				}
				return $refund;
			}

			/**
			 * Fires right after the app created a refund.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Order        $order   Order.
			 * @param WC_Order_Refund $refund  Created refund.
			 * @param int             $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_after_refund', $order, $refund, (int) $user->ID );

			return rest_ensure_response( Redsys_Manager_Serializer::order( wc_get_order( $order->get_id() ), self::profile(), true ) );
		}

		/**
		 * Build the wc_create_refund line array from the app payload
		 * (`line_items: [{id, quantity}]`). Amounts are proportional to the
		 * original line (total / quantity × refunded units, same per tax),
		 * exactly like wp-admin precomputes them. Shipping items are
		 * refunded whole (quantity 1 = the full shipping line).
		 *
		 * @param WC_Order $order     Order.
		 * @param array    $lines_raw Lines as sent by the app.
		 *
		 * @return array|WP_Error `array( 'lines' => array )` or a 422 whose
		 *                        `field` indexes the SENT array
		 *                        ("line_items.{i}.quantity").
		 */
		private static function build_refund_lines( $order, $lines_raw ) {
			$lines    = array();
			$decimals = wc_get_price_decimals();

			foreach ( array_values( $lines_raw ) as $index => $entry ) {
				if ( ! is_array( $entry ) || empty( $entry['id'] ) ) {
					return self::validation_error( 'line_items.' . $index . '.id', __( 'Each refund line needs an order item id.', 'woocommerce-redsys' ) );
				}

				$item_id = (int) $entry['id'];
				$qty     = isset( $entry['quantity'] ) ? (int) $entry['quantity'] : 0;
				$item    = $order->get_item( $item_id );

				if ( ! $item ) {
					return self::validation_error( 'line_items.' . $index . '.id', __( 'This line does not belong to the order.', 'woocommerce-redsys' ) );
				}
				if ( isset( $lines[ $item_id ] ) ) {
					return self::validation_error( 'line_items.' . $index . '.id', __( 'Duplicate refund line.', 'woocommerce-redsys' ) );
				}

				$type = $item->get_type();

				if ( 'line_item' === $type ) {
					// get_qty_refunded_for_item() is negative.
					$available = (int) $item->get_quantity() + (int) $order->get_qty_refunded_for_item( $item_id );
					if ( $qty < 1 || $qty > $available ) {
						return new WP_Error(
							'redsys_manager_validation',
							sprintf(
								/* translators: %d: maximum refundable units of this order line. */
								__( 'Invalid quantity. Up to %d units of this line can be refunded.', 'woocommerce-redsys' ),
								$available
							),
							array(
								'status'    => 422,
								'field'     => 'line_items.' . $index . '.quantity',
								'available' => $available,
							)
						);
					}

					$item_qty     = max( 1, (int) $item->get_quantity() );
					$refund_total = (float) wc_format_decimal( (float) $item->get_total() / $item_qty * $qty, $decimals );
					$refund_tax   = array();
					$taxes        = $item->get_taxes();
					if ( isset( $taxes['total'] ) && is_array( $taxes['total'] ) ) {
						foreach ( $taxes['total'] as $tax_id => $tax_total ) {
							if ( '' === $tax_total ) {
								continue;
							}
							$refund_tax[ $tax_id ] = (float) wc_format_decimal( (float) $tax_total / $item_qty * $qty, $decimals );
						}
					}

					$lines[ $item_id ] = array(
						'qty'          => $qty,
						'refund_total' => $refund_total,
						'refund_tax'   => $refund_tax,
					);
					continue;
				}

				if ( 'shipping' === $type ) {
					if ( 1 !== $qty ) {
						return self::validation_error( 'line_items.' . $index . '.quantity', __( 'Shipping lines are refunded whole: send quantity 1.', 'woocommerce-redsys' ) );
					}
					$already = (float) $order->get_total_refunded_for_item( $item_id, 'shipping' );
					if ( $already > 0 ) {
						return self::validation_error( 'line_items.' . $index . '.id', __( 'This shipping line was already refunded.', 'woocommerce-redsys' ) );
					}

					$refund_tax = array();
					$taxes      = $item->get_taxes();
					if ( isset( $taxes['total'] ) && is_array( $taxes['total'] ) ) {
						foreach ( $taxes['total'] as $tax_id => $tax_total ) {
							if ( '' === $tax_total ) {
								continue;
							}
							$refund_tax[ $tax_id ] = (float) wc_format_decimal( (float) $tax_total, $decimals );
						}
					}

					$lines[ $item_id ] = array(
						'qty'          => 0,
						'refund_total' => (float) wc_format_decimal( (float) $item->get_total(), $decimals ),
						'refund_tax'   => $refund_tax,
					);
					continue;
				}

				return self::validation_error( 'line_items.' . $index . '.id', __( 'Only product and shipping lines can be refunded.', 'woocommerce-redsys' ) );
			}

			return array( 'lines' => $lines );
		}

		/**
		 * POST /orders/{id}/ready — Slice G: the warehouse marks a
		 * preauthorized order as ready to capture (or unmarks it). Not a
		 * status transition: the flag lives in order meta and Billing
		 * filters by it. Idempotent.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_ready( WP_REST_Request $request ) {
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_ready' ) );
		}

		/**
		 * Ready-flag worker (wrapped by idempotency).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_ready( WP_REST_Request $request ) {
			$order = self::get_order( (int) $request['id'] );
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			if ( ! in_array( $order->get_status(), self::ready_statuses(), true ) ) {
				return new WP_Error(
					'redsys_manager_not_preparable',
					__( 'Only orders being prepared (processing or preauthorized) can be marked ready.', 'woocommerce-redsys' ),
					array(
						'status'         => 409,
						'current_status' => (string) $order->get_status(),
					)
				);
			}

			$ready   = (bool) $request->get_param( 'ready' );
			$current = ( 'yes' === (string) $order->get_meta( self::READY_META ) );

			if ( $ready === $current ) {
				// Replay-friendly no-op: the flag already reflects reality.
				return rest_ensure_response( Redsys_Manager_Serializer::order( $order, self::profile(), true ) );
			}

			$user = wp_get_current_user();

			/**
			 * Fires right before the ready-to-capture flag changes.
			 *
			 * @since 31.2.0
			 *
			 * @param WC_Order $order   Order.
			 * @param bool     $ready   New flag value.
			 * @param int      $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_before_ready', $order, $ready, (int) $user->ID );

			if ( $ready ) {
				$order->update_meta_data( self::READY_META, 'yes' );
				$note = sprintf(
					/* translators: %s: employee display name. */
					__( 'Marked ready to capture via the Redsys Manager app by %s.', 'woocommerce-redsys' ),
					$user->display_name
				);
			} else {
				$order->delete_meta_data( self::READY_META );
				$note = sprintf(
					/* translators: %s: employee display name. */
					__( 'Unmarked ready to capture via the Redsys Manager app by %s.', 'woocommerce-redsys' ),
					$user->display_name
				);
			}
			$order->save();

			/**
			 * Filter the order note recorded on a ready-flag change.
			 *
			 * @since 31.2.0
			 *
			 * @param string   $note  Note text ('' = no note).
			 * @param WC_Order $order Order.
			 * @param bool     $ready New flag value.
			 */
			$note = (string) apply_filters( 'redsys_manager_ready_note', $note, $order, $ready );
			if ( '' !== $note ) {
				$order->add_order_note( $note );
			}

			/**
			 * Fires right after the ready-to-capture flag changed.
			 *
			 * @since 31.2.0
			 *
			 * @param WC_Order $order   Order (saved).
			 * @param bool     $ready   New flag value.
			 * @param int      $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_after_ready', $order, $ready, (int) $user->ID );

			return rest_ensure_response( Redsys_Manager_Serializer::order( wc_get_order( $order->get_id() ), self::profile(), true ) );
		}

		/**
		 * POST /orders/{id}/capture — F13/S28: confirm a Redsys
		 * preauthorization for the CURRENT order total. Reuses the gateway's
		 * own capture mechanism through the A2A bridge (no payload is built
		 * here). Never queued app-side; idempotency honored as a safety net.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_capture( WP_REST_Request $request ) {
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_capture' ) );
		}

		/**
		 * Capture worker (wrapped by idempotency).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_capture( WP_REST_Request $request ) {
			$order = self::get_order( (int) $request['id'] );
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			/**
			 * Filter the order statuses the app may capture.
			 *
			 * Default: only `redsys-pre` (Redsys preauthorized). The capture
			 * is the ONLY way out of that status from the app (F13).
			 *
			 * @since 31.2.0
			 *
			 * @param string[] $statuses Capturable status slugs.
			 */
			$capturable = (array) apply_filters( 'redsys_manager_capturable_statuses', array( 'redsys-pre' ) );
			if ( ! in_array( $order->get_status(), $capturable, true ) ) {
				return new WP_Error(
					'redsys_manager_not_preauthorized',
					__( 'The order is no longer preauthorized: it may have been captured elsewhere or changed status.', 'woocommerce-redsys' ),
					array(
						'status'         => 409,
						'current_status' => (string) $order->get_status(),
					)
				);
			}

			if ( ! class_exists( 'Redsys_A2A_Redsys_Bridge' ) || ! function_exists( 'WCRed' ) ) {
				return new WP_Error(
					'redsys_manager_gateway_unavailable',
					__( 'The Redsys gateway is not available in this store.', 'woocommerce-redsys' ),
					array( 'status' => 503 )
				);
			}

			// Make sure the authorized amount survives the status change
			// (legacy orders preauthorized before the snapshot hook existed).
			self::ensure_authorized_total( $order );

			$user = wp_get_current_user();

			/**
			 * Fires right before the app captures a preauthorization.
			 *
			 * @since 31.2.0
			 *
			 * @param WC_Order $order   Order (still redsys-pre).
			 * @param int      $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_before_capture', $order, (int) $user->ID );

			// Full capture of the CURRENT total (already adjusted via PATCH
			// if the final amount differs): null = order total in the bridge.
			$result = Redsys_A2A_Redsys_Bridge::capture( $order->get_id(), null, true );

			if ( is_wp_error( $result ) ) {
				$code = $result->get_error_code();
				if ( 'a2a_gateway_unavailable' === $code ) {
					return new WP_Error(
						'redsys_manager_gateway_unavailable',
						__( 'The Redsys gateway is not available in this store.', 'woocommerce-redsys' ),
						array( 'status' => 503 )
					);
				}
				$data         = $result->get_error_data();
				$gateway_code = is_array( $data ) && isset( $data['gateway_code'] ) ? (string) $data['gateway_code'] : '';

				return new WP_Error(
					'redsys_manager_capture_failed',
					$result->get_error_message(),
					array(
						'status'       => 422,
						'gateway_code' => $gateway_code,
					)
				);
			}

			if ( true !== $result ) {
				return new WP_Error(
					'redsys_manager_capture_failed',
					__( 'The gateway did not confirm the capture.', 'woocommerce-redsys' ),
					array( 'status' => 422 )
				);
			}

			// Mirror the wp-admin confirm flow: the preauth transient no
			// longer applies once the capture is confirmed.
			WCRed()->delete_redsys_transient( $order->get_id() . '_redsys_preauth' );

			// The gateway leaves the order in 'completed'; honor the
			// configured post-capture status when the store chose otherwise
			// (same status the type-2 IPN applies: redsys_preathorize_status).
			$configured = WCRed()->get_preauth_confirmed_status();
			$order      = wc_get_order( $order->get_id() );
			if ( $order && $configured !== $order->get_status() ) {
				$order->update_status(
					$configured,
					__( 'Post-capture status configured by the store.', 'woocommerce-redsys' )
				);
			}

			$note = sprintf(
				/* translators: %s: employee display name. */
				__( 'Preauthorization captured via the Redsys Manager app by %s.', 'woocommerce-redsys' ),
				$user->display_name
			);

			/**
			 * Filter the order note recorded on an app capture.
			 *
			 * @since 31.2.0
			 *
			 * @param string   $note  Note text.
			 * @param WC_Order $order Order.
			 */
			$note = (string) apply_filters( 'redsys_manager_capture_note', $note, $order );
			if ( $order && '' !== $note ) {
				$order->add_order_note( $note );
			}

			/**
			 * Fires right after the app captured a preauthorization.
			 *
			 * @since 31.2.0
			 *
			 * @param WC_Order $order   Order (already transitioned).
			 * @param int      $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_after_capture', $order, (int) $user->ID );

			return rest_ensure_response( Redsys_Manager_Serializer::order( wc_get_order( $order->get_id() ), self::profile(), true ) );
		}
	}

endif;
