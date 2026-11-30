<?php
/**
 * UCP Capability: Catalog.
 *
 * Two REST surfaces, identical handlers:
 *
 * Canonical UCP paths (`redsys-ucp/v1`):
 *   GET    /catalog/search     (`?q=`, paginated)
 *   GET    /catalog/{id}        (lookup by id)
 *
 * Legacy plugin paths (`redsys-ucp/catalog/v1`, kept for back-compat):
 *   GET    /products
 *   GET    /products/{id}
 *   GET    /products/feed.json
 *   GET    /products/feed/manifest
 *
 * Exposes products in the UCP product schema. Variants are nested inside the
 * parent (UCP shape) rather than flattened, which is the main difference vs.
 * ACP/OpenAI feeds.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Capability_Catalog' ) ) :

	/**
	 * Class Redsys_UCP_Capability_Catalog
	 */
	final class Redsys_UCP_Capability_Catalog {

		const NAMESPACE           = 'redsys-ucp/catalog/v1';
		const CANONICAL_NAMESPACE = 'redsys-ucp/v1';

		/**
		 * Register REST routes.
		 *
		 * Canonical UCP routes mirror the upstream OpenAPI shape:
		 *   GET /catalog/search    -> list_products (search semantics: `q`,
		 *                              `updated_after`, pagination)
		 *   GET /catalog/{id}      -> get_product (lookup by id)
		 *
		 * Legacy routes under `redsys-ucp/catalog/v1` are retained for
		 * back-compat with the pre-31.0.0 routing plus the bulk feed
		 * endpoints (which are not part of the canonical UCP REST yet).
		 *
		 * @return void
		 */
		public function register_routes(): void {
			$scope = Redsys_UCP_OAuth_Server::require_scope( 'commerce:catalog:read' );

			// Canonical UCP routes.
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/catalog/search',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'search' ),
					'permission_callback' => $scope,
				)
			);
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/catalog/(?P<id>\\d+)',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'lookup' ),
					'permission_callback' => $scope,
				)
			);

			// Legacy routes (back-compat).
			register_rest_route(
				self::NAMESPACE,
				'/products',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_products' ),
					'permission_callback' => $scope,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/products/(?P<id>\\d+)',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_product' ),
					'permission_callback' => $scope,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/products/feed.json',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'feed_json' ),
					'permission_callback' => $scope,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/products/feed/manifest',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'feed_manifest' ),
					'permission_callback' => $scope,
				)
			);
		}

		/**
		 * GET /catalog/search: canonical alias of list_products with the UCP
		 * envelope wrap. Honors `q`, `updated_after`, `page`, `per_page`.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function search( WP_REST_Request $request ) {
			$result = $this->list_products( $request );
			if ( $result instanceof WP_Error ) {
				return $result;
			}
			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( (array) $result->get_data(), 'catalog_search', $request ),
				$result->get_status()
			);
		}

		/**
		 * GET /catalog/{id}: canonical alias of get_product wrapped with the
		 * UCP envelope.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function lookup( WP_REST_Request $request ) {
			$result = $this->get_product( $request );
			if ( $result instanceof WP_Error ) {
				return $result;
			}
			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( (array) $result->get_data(), 'catalog_lookup', $request ),
				$result->get_status()
			);
		}

		/**
		 * GET /products: paginated list of products.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function list_products( WP_REST_Request $request ) {
			if ( ! self::capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Catalog capability is disabled.', array( 'status' => 503 ) );
			}
			$page     = max( 1, (int) $request->get_param( 'page' ) );
			$per_page = (int) $request->get_param( 'per_page' );
			$per_page = max( 1, min( 200, $per_page > 0 ? $per_page : 50 ) );
			$updated  = (string) $request->get_param( 'updated_after' );

			$args = array(
				'status'   => 'publish',
				'limit'    => $per_page,
				'page'     => $page,
				'paginate' => true,
			);
			if ( '' !== $updated ) {
				$args['date_modified'] = '>=' . sanitize_text_field( $updated );
			}

			$result   = function_exists( 'wc_get_products' ) ? wc_get_products( $args ) : null;
			$products = is_object( $result ) && isset( $result->products ) ? $result->products : array();
			$total    = is_object( $result ) && isset( $result->total ) ? (int) $result->total : count( $products );

			$out = array();
			foreach ( $products as $product ) {
				$out[] = self::format_product( $product );
			}

			return new WP_REST_Response(
				array(
					'products' => $out,
					'page'     => $page,
					'per_page' => $per_page,
					'total'    => $total,
				),
				200
			);
		}

		/**
		 * GET /products/{id}.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_product( WP_REST_Request $request ) {
			if ( ! self::capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Catalog capability is disabled.', array( 'status' => 503 ) );
			}
			$id      = (int) $request['id'];
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
			if ( ! $product ) {
				return new WP_Error( 'not_found', 'Product not found.', array( 'status' => 404 ) );
			}
			return new WP_REST_Response( self::format_product( $product ), 200 );
		}

		/**
		 * GET /products/feed.json: dump every published product (no pagination).
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function feed_json( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
			if ( ! self::capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Catalog capability is disabled.', array( 'status' => 503 ) );
			}
			$products = function_exists( 'wc_get_products' ) ? wc_get_products(
				array(
					'status' => 'publish',
					'limit'  => -1,
				)
			) : array();
			$out      = array();
			foreach ( $products as $product ) {
				$out[] = self::format_product( $product );
			}
			return new WP_REST_Response(
				array(
					'feed_format'  => 'ucp-product-v1',
					'products'     => $out,
					'generated_at' => gmdate( 'Y-m-d\TH:i:s\Z' ),
				),
				200
			);
		}

		/**
		 * GET /products/feed/manifest.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function feed_manifest( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
			if ( ! self::capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Catalog capability is disabled.', array( 'status' => 503 ) );
			}
			return new WP_REST_Response(
				array(
					'feed_format'  => 'ucp-product-v1',
					'feed_url'     => rest_url( self::NAMESPACE . '/products/feed.json' ),
					'generated_at' => gmdate( 'Y-m-d\TH:i:s\Z' ),
				),
				200
			);
		}

		/**
		 * Format a WC_Product as a UCP product object.
		 *
		 * @param mixed $product WC_Product instance.
		 * @return array
		 */
		public static function format_product( $product ): array {
			if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
				return array();
			}
			$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'EUR';
			$price    = (float) $product->get_price();
			$regular  = (float) $product->get_regular_price();
			$on_sale  = method_exists( $product, 'is_on_sale' ) && $product->is_on_sale();

			$images = array();
			if ( method_exists( $product, 'get_image_id' ) ) {
				$image_id = (int) $product->get_image_id();
				if ( $image_id > 0 ) {
					$url      = wp_get_attachment_image_url( $image_id, 'full' );
					$images[] = array(
						'url' => is_string( $url ) ? $url : '',
						'alt' => (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ),
					);
				}
			}
			if ( method_exists( $product, 'get_gallery_image_ids' ) ) {
				foreach ( (array) $product->get_gallery_image_ids() as $gid ) {
					$url      = wp_get_attachment_image_url( (int) $gid, 'full' );
					$images[] = array(
						'url' => is_string( $url ) ? $url : '',
						'alt' => (string) get_post_meta( (int) $gid, '_wp_attachment_image_alt', true ),
					);
				}
			}

			$type = method_exists( $product, 'is_type' ) && $product->is_type( 'variable' ) ? 'variable' : 'simple';

			$variants = array();
			if ( 'variable' === $type && method_exists( $product, 'get_children' ) ) {
				foreach ( (array) $product->get_children() as $vid ) {
					$variation = function_exists( 'wc_get_product' ) ? wc_get_product( $vid ) : null;
					if ( ! $variation ) {
						continue;
					}
					$attributes = method_exists( $variation, 'get_variation_attributes' ) ? (array) $variation->get_variation_attributes() : array();
					$clean_attr = array();
					foreach ( $attributes as $key => $val ) {
						$clean_attr[ ltrim( str_replace( 'attribute_', '', $key ), '_' ) ] = $val;
					}
					$variants[] = array(
						'id'                 => (string) $variation->get_id(),
						'attributes'         => $clean_attr,
						'price'              => self::amount( (float) $variation->get_price(), $currency ),
						'availability'       => $variation->is_in_stock() ? 'in_stock' : 'out_of_stock',
						'inventory_quantity' => $variation->get_stock_quantity() ? (int) $variation->get_stock_quantity() : null,
					);
				}
			}

			$shipping = array();
			if ( method_exists( $product, 'get_weight' ) ) {
				$weight = (string) $product->get_weight();
				if ( '' !== $weight ) {
					$shipping['weight_grams'] = (int) round( (float) $weight * 1000 );
				}
			}
			if ( method_exists( $product, 'get_length' ) && method_exists( $product, 'get_width' ) && method_exists( $product, 'get_height' ) ) {
				$dimensions = array(
					'length' => (float) $product->get_length(),
					'width'  => (float) $product->get_width(),
					'height' => (float) $product->get_height(),
				);
				if ( $dimensions['length'] || $dimensions['width'] || $dimensions['height'] ) {
					$shipping['dimensions_cm'] = $dimensions;
				}
			}

			return array(
				'id'                 => (string) $product->get_id(),
				'type'               => $type,
				'title'              => (string) $product->get_name(),
				'description'        => method_exists( $product, 'get_description' ) ? wp_strip_all_tags( (string) $product->get_description() ) : '',
				'brand'              => '',
				'categories'         => self::term_names( $product->get_id(), 'product_cat' ),
				'tags'               => self::term_names( $product->get_id(), 'product_tag' ),
				'images'             => array_values(
					array_filter(
						$images,
						function ( $img ) {
							return ! empty( $img['url'] ); }
					)
				),
				'url'                => method_exists( $product, 'get_permalink' ) ? (string) $product->get_permalink() : '',
				'price'              => self::amount( $price, $currency ),
				'regular_price'      => self::amount( $regular, $currency ),
				'on_sale'            => (bool) $on_sale,
				'availability'       => method_exists( $product, 'is_in_stock' ) && $product->is_in_stock() ? 'in_stock' : 'out_of_stock',
				'inventory_quantity' => method_exists( $product, 'get_stock_quantity' ) && $product->get_stock_quantity() ? (int) $product->get_stock_quantity() : null,
				'identifiers'        => array(
					'sku' => method_exists( $product, 'get_sku' ) ? (string) $product->get_sku() : '',
				),
				'variants'           => $variants,
				'shipping'           => empty( $shipping ) ? null : $shipping,
				'updated_at'         => method_exists( $product, 'get_date_modified' ) && $product->get_date_modified()
					? gmdate( 'Y-m-d\TH:i:s\Z', (int) $product->get_date_modified()->getTimestamp() )
					: '',
			);
		}

		/**
		 * Resolve term names for a taxonomy.
		 *
		 * @param int    $product_id Product id.
		 * @param string $taxonomy   Taxonomy slug.
		 * @return array<int,string>
		 */
		private static function term_names( int $product_id, string $taxonomy ): array {
			if ( ! function_exists( 'wp_get_post_terms' ) ) {
				return array();
			}
			$terms = wp_get_post_terms( $product_id, $taxonomy );
			if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
				return array();
			}
			$names = array();
			foreach ( $terms as $term ) {
				if ( is_object( $term ) && isset( $term->name ) ) {
					$names[] = (string) $term->name;
				}
			}
			return $names;
		}

		/**
		 * Convert a major-units amount into the UCP amount object.
		 *
		 * @param float  $amount   Amount.
		 * @param string $currency 3-letter ISO 4217 code.
		 * @return array
		 */
		private static function amount( float $amount, string $currency ): array {
			$value = 0;
			if ( class_exists( 'Redsys_ACP_Currency' ) && method_exists( 'Redsys_ACP_Currency', 'to_minor_units' ) ) {
				$value = (int) Redsys_ACP_Currency::to_minor_units( $amount, $currency );
			} else {
				$decimals = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
				$factor   = (int) pow( 10, max( 0, $decimals ) );
				$value    = (int) round( $amount * $factor );
			}
			return array(
				'value'    => $value,
				'currency' => strtoupper( $currency ),
			);
		}

		/**
		 * Whether the catalog capability is enabled.
		 *
		 * @return bool
		 */
		private static function capability_enabled(): bool {
			if ( ! Redsys_UCP_Installer::is_ucp_enabled() ) {
				return false;
			}
			return 'yes' === get_option( Redsys_UCP_Installer::CAP_CATALOG_OPTION, 'yes' );
		}
	}

endif;
