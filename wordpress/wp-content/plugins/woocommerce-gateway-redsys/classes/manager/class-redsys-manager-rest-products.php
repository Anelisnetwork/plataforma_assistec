<?php
/**
 * Product routes of the redsys-manager/v1 API (Admin, S18/S19).
 *
 * GET   /products      (manage_products OR edit_order_data) — list.
 * GET   /products/{id} (manage_products OR edit_order_data) — detail.
 * PATCH /products/{id} (manage_products) — ONLY name, regular price and
 * stock are editable (S19: SKU, type and status are read-only in v1).
 *
 * Product READS also allow `edit_order_data` (atencion/administrador)
 * since Sprint 5 (decision 2026-06-11): "Añadir línea…" in S14 needs a
 * product search to resolve product_id. Editing stays admin-only.
 * Optimistic concurrency via expected_modified (409) and per-field 422.
 *
 * Included in Sprint 2 by Jose's decision (2026-06-10): the plugin API
 * ships complete so the app's Admin sprint needs no further plugin work.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_REST_Products' ) ) :

	/**
	 * Class Redsys_Manager_REST_Products
	 */
	final class Redsys_Manager_REST_Products {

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
				'/products',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_list' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( array( 'manage_products', 'edit_order_data' ) ),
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
				'/products/(?P<id>\d+)',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( __CLASS__, 'handle_get' ),
						'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( array( 'manage_products', 'edit_order_data' ) ),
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
						'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'manage_products' ),
						'args'                => array(
							'id'                => array(
								'type'              => 'integer',
								'required'          => true,
								'sanitize_callback' => 'absint',
							),
							'expected_modified' => array(
								'type'        => array( 'integer', 'string' ),
								'required'    => true,
								'description' => 'Last known modified timestamp of the product (modified_ts).',
							),
						),
					),
				)
			);
		}

		/**
		 * Load a product or fail with 404.
		 *
		 * @param int $product_id Product ID.
		 *
		 * @return WC_Product|WP_Error
		 */
		private static function get_product( $product_id ) {
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $product_id ) : false;

			if ( ! $product || ! $product->exists() ) {
				return new WP_Error(
					'redsys_manager_product_not_found',
					__( 'Product not found.', 'woocommerce-redsys' ),
					array( 'status' => 404 )
				);
			}

			return $product;
		}

		/**
		 * GET /products — list with search, pagination and modified_after.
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
			 * Filter the product statuses listed in the app.
			 *
			 * @since 31.1.0
			 *
			 * @param string[] $statuses Post statuses.
			 */
			$statuses = (array) apply_filters( 'redsys_manager_product_statuses', array( 'publish', 'private', 'draft' ) );

			$args = array(
				'status'   => $statuses,
				'limit'    => $per_page,
				'page'     => $page,
				'paginate' => true,
				'orderby'  => 'date',
				'order'    => 'DESC',
			);

			if ( '' !== $search ) {
				$found = new WP_Query(
					array(
						'post_type'      => 'product',
						'post_status'    => $statuses,
						's'              => $search,
						'fields'         => 'ids',
						'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- bounded product search, IDs only.
						'no_found_rows'  => true,
					)
				);

				$ids = array_map( 'intval', (array) $found->posts );

				// An SKU match should also find the product (core search misses meta).
				if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
					$sku_match = (int) wc_get_product_id_by_sku( $search );
					if ( $sku_match > 0 && ! in_array( $sku_match, $ids, true ) ) {
						$ids[] = $sku_match;
					}
				}

				if ( empty( $ids ) ) {
					$ids = array( 0 );
				}

				$args['include'] = $ids;
			}

			$modified_after = Redsys_Manager_REST_Controller::parse_time_param( $request->get_param( 'modified_after' ) );
			if ( $modified_after > 0 ) {
				$args['date_modified'] = '>' . $modified_after;
			}

			/**
			 * Filter the wc_get_products args of the products list.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $args    Query args.
			 * @param WP_REST_Request $request Inbound request.
			 */
			$args = (array) apply_filters( 'redsys_manager_products_args', $args, $request );

			$result   = function_exists( 'wc_get_products' ) ? wc_get_products( $args ) : null;
			$products = is_object( $result ) && isset( $result->products ) ? $result->products : array();

			$items = array();
			foreach ( $products as $product ) {
				$items[] = Redsys_Manager_Serializer::product( $product );
			}

			$response = array(
				'items'       => $items,
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => is_object( $result ) && isset( $result->total ) ? (int) $result->total : count( $items ),
				'total_pages' => is_object( $result ) && isset( $result->max_num_pages ) ? (int) $result->max_num_pages : 1,
			);

			/**
			 * Filter the products list response before it is sent.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $response Response payload.
			 * @param WP_REST_Request $request  Inbound request.
			 */
			return rest_ensure_response( apply_filters( 'redsys_manager_products_response', $response, $request ) );
		}

		/**
		 * GET /products/{id}.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_get( WP_REST_Request $request ) {
			$product = self::get_product( (int) $request['id'] );
			if ( is_wp_error( $product ) ) {
				return $product;
			}

			return rest_ensure_response( Redsys_Manager_Serializer::product( $product ) );
		}

		/**
		 * PATCH /products/{id} — edit name / regular price / stock only.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_patch( WP_REST_Request $request ) {
			return Redsys_Manager_Idempotency::handle( $request, array( __CLASS__, 'do_patch' ) );
		}

		/**
		 * Product edit worker (wrapped by idempotency).
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function do_patch( WP_REST_Request $request ) {
			$product = self::get_product( (int) $request['id'] );
			if ( is_wp_error( $product ) ) {
				return $product;
			}

			$modified = Redsys_Manager_Serializer::date_pair( $product->get_date_modified() );
			$conflict = Redsys_Manager_REST_Controller::check_expected_modified( $request, $modified['ts'] );
			if ( is_wp_error( $conflict ) ) {
				return $conflict;
			}

			$user = wp_get_current_user();

			/**
			 * Fires right before the app edits a product.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Product      $product Product.
			 * @param WP_REST_Request $request Inbound request.
			 * @param int             $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_before_product_edit', $product, $request, (int) $user->ID );

			$name = $request->get_param( 'name' );
			if ( null !== $name ) {
				$name = sanitize_text_field( (string) $name );
				if ( '' === $name ) {
					return self::validation_error( 'name', __( 'The product name cannot be empty.', 'woocommerce-redsys' ) );
				}
				$product->set_name( $name );
			}

			$regular_price = $request->get_param( 'regular_price' );
			if ( null !== $regular_price && '' !== $regular_price ) {
				if ( ! is_numeric( $regular_price ) || (float) $regular_price < 0 ) {
					return self::validation_error( 'regular_price', __( 'The price must be zero or a positive number.', 'woocommerce-redsys' ) );
				}
				$product->set_regular_price( wc_format_decimal( $regular_price ) );
			}

			$stock_quantity = $request->get_param( 'stock_quantity' );
			if ( null !== $stock_quantity && '' !== $stock_quantity ) {
				if ( ! is_numeric( $stock_quantity ) || (int) $stock_quantity < 0 ) {
					return self::validation_error( 'stock_quantity', __( 'The stock quantity must be zero or a positive number.', 'woocommerce-redsys' ) );
				}

				/**
				 * Filter whether editing stock from the app enables stock
				 * management on products that do not manage stock yet.
				 *
				 * @since 31.1.0
				 *
				 * @param bool       $enable  Default true.
				 * @param WC_Product $product Product.
				 */
				if ( ! $product->get_manage_stock() && apply_filters( 'redsys_manager_enable_manage_stock', true, $product ) ) {
					$product->set_manage_stock( true );
				}

				$product->set_stock_quantity( (int) $stock_quantity );
			}

			$stock_status = $request->get_param( 'stock_status' );
			if ( null !== $stock_status && '' !== $stock_status ) {
				$stock_status = sanitize_key( (string) $stock_status );
				$known        = function_exists( 'wc_get_product_stock_status_options' ) ? array_keys( wc_get_product_stock_status_options() ) : array( 'instock', 'outofstock', 'onbackorder' );
				if ( ! in_array( $stock_status, $known, true ) ) {
					return self::validation_error( 'stock_status', __( 'Unknown stock status.', 'woocommerce-redsys' ) );
				}
				$product->set_stock_status( $stock_status );
			}

			$product->save();

			/**
			 * Fires right after the app edited a product.
			 *
			 * @since 31.1.0
			 *
			 * @param WC_Product      $product Product (saved).
			 * @param WP_REST_Request $request Inbound request.
			 * @param int             $user_id Acting user ID.
			 */
			do_action( 'redsys_manager_after_product_edit', $product, $request, (int) $user->ID );

			return rest_ensure_response( Redsys_Manager_Serializer::product( wc_get_product( $product->get_id() ) ) );
		}

		/**
		 * Build the per-field 422 of this controller.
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
	}

endif;
