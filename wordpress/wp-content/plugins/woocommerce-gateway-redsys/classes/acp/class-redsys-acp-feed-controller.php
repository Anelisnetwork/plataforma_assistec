<?php
/**
 * Redsys ACP Product Feed Controller
 *
 * Exposes a JSON Product Feed consumible por ACP (Agentic Commerce Protocol).
 * - GET /wp-json/redsys-acp/v1/product-feed
 * - GET /wp-json/redsys-acp/v1/product-feed.csv (CSV paginado para pruebas)
 * - GET /wp-json/redsys-acp/v1/product-feed/generate-csv (genera archivo CSV en uploads y devuelve manifest)
 * - GET /wp-json/redsys-acp/v1/product-feed/manifest (devuelve manifest con URL pública del CSV)
 *
 * Cada item del feed incluye:
 *  - id (int)
 *  - sku (string)
 *  - title (string)
 *  - description (string)
 *  - price (minor units, int)
 *  - currency (lowercase ISO 4217, string)
 *  - availability: in_stock | out_of_stock | backorder
 *  - image_url (string|null)
 *  - product_url (string)
 *  - categories (string[]) - slugs
 *  - brand (string|null)
 *  - variants (array) para productos variables: [{ id, sku, attributes:{...}, price, availability, image_url }]
 *  - updated_at (ISO8601)
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Redsys_ACP_Feed_Controller' ) ) :

	/**
	 * Class Redsys_ACP_Feed_Controller
	 */
	class Redsys_ACP_Feed_Controller {

		/**
		 * Devuelve una instancia inicializada de WP_Filesystem o WP_Error.
		 *
		 * @return WP_Filesystem_Base|WP_Error
		 */
		private function ensure_fs() {
			global $wp_filesystem;

			if ( $wp_filesystem instanceof WP_Filesystem_Base ) {
				return $wp_filesystem;
			}

			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}

			WP_Filesystem();

			if ( ! $wp_filesystem instanceof WP_Filesystem_Base ) {
				return new WP_Error( 'fs_unavailable', __( 'No se pudo inicializar WP_Filesystem.', 'woocommerce-redsys' ) );
			}

			return $wp_filesystem;
		}

		/**
		 * REST namespace.
		 *
		 * @var string
		 */
		const NS = 'redsys-acp/v1';

		/**
		 * Register routes.
		 *
		 * (Este controlador puede ser registrado desde el manager del plugin.)
		 *
		 * @return void
		 */
		public function register_routes(): void {
			register_rest_route(
				self::NS,
				'/product-feed',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_feed' ),
					'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
					'args'                => array(
						'page'          => array(
							'description'       => 'Page number (1-based).',
							'type'              => 'integer',
							'default'           => 1,
							'sanitize_callback' => 'absint',
						),
						'per_page'      => array(
							'description'       => 'Items per page (max 200).',
							'type'              => 'integer',
							'default'           => 50,
							'sanitize_callback' => 'absint',
						),
						'updated_after' => array(
							'description' => 'Only items updated after this ISO8601 datetime.',
							'type'        => 'string',
							'required'    => false,
						),
						'format'        => array(
							'description'       => 'Output format: default (agent) or openai (Product Feed Spec).',
							'type'              => 'string',
							'required'          => false,
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);

			// CSV paginated feed.
			register_rest_route(
				self::NS,
				'/product-feed.csv',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_feed_csv' ),
					'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
					'args'                => array(
						'page'          => array(
							'description'       => 'Page number (1-based).',
							'type'              => 'integer',
							'default'           => 1,
							'sanitize_callback' => 'absint',
						),
						'per_page'      => array(
							'description'       => 'Items per page (max 200).',
							'type'              => 'integer',
							'default'           => 50,
							'sanitize_callback' => 'absint',
						),
						'updated_after' => array(
							'description' => 'Only items updated after this ISO8601 datetime.',
							'type'        => 'string',
							'required'    => false,
						),
					),
				)
			);

			register_rest_route(
				self::NS,
				'/product-feed/generate-csv',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'generate_feed_csv_file' ),
					'permission_callback' => function ( WP_REST_Request $request ) {
						$auth = class_exists( 'Redsys_ACP_Auth' ) ? Redsys_ACP_Auth::validate_request( $request ) : new WP_Error(
							'rest_forbidden',
							__( 'Authentication handler unavailable.', 'woocommerce-redsys' ),
							array( 'status' => rest_authorization_required_code() )
						);

						if ( true === $auth ) {
							return true;
						}

						// Normalize to boolean true or WP_Error for REST permission checks.
						if ( $this->can_generate_feed() ) {
							return true;
						}

						if ( ! is_wp_error( $auth ) ) {
							$auth = new WP_Error(
								'rest_forbidden',
								__( 'Authentication failed.', 'woocommerce-redsys' ),
								array( 'status' => rest_authorization_required_code() )
							);
						}

						// nosemgrep scanner.php.wp.security.rest-route.permission-callback.incorrect-return.
						return $auth;
					},
					'args'                => array(
						'filename'   => array(
							'description'       => 'Optional filename for generated CSV.',
							'type'              => 'string',
							'required'          => false,
							'sanitize_callback' => 'sanitize_file_name',
						),
						'regenerate' => array(
							'description' => 'Force overwrite if file exists.',
							'type'        => 'boolean',
							'required'    => false,
						),
					),
				)
			);

			// Manifest route.
			register_rest_route(
				self::NS,
				'/product-feed/manifest',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_feed_manifest' ),
					'permission_callback' => array( 'Redsys_ACP_Auth', 'validate_request' ),
				)
			);
		}

		/**
		 * GET /product-feed
		 *
		 * @param WP_REST_Request $request Request.
		 * @return WP_REST_Response
		 */
		public function get_feed( WP_REST_Request $request ): WP_REST_Response {
			$page          = max( 1, (int) $request->get_param( 'page' ) );
			$per_page      = min( 200, max( 1, (int) $request->get_param( 'per_page' ) ) );
			$offset        = ( $page - 1 ) * $per_page;
			$updated_after = $request->get_param( 'updated_after' );

			$format    = $request->get_param( 'format' );
			$format    = is_string( $format ) ? strtolower( $format ) : '';
			$is_openai = ( 'openai' === $format );

			$args = array(
				'status'     => array( 'publish' ),
				'limit'      => $per_page,
				'offset'     => $offset,
				'return'     => 'objects',
				'visibility' => 'any',
			);

			if ( ! empty( $updated_after ) ) {
				$ts = strtotime( (string) $updated_after );
				if ( $ts ) {
					$args['date_modified'] = '>' . gmdate( 'Y-m-d H:i:s', $ts );
				}
			}

			$query   = new WC_Product_Query( $args );
			$results = $query->get_products();

			$items = array();
			foreach ( $results as $product ) {
				if ( ! $product instanceof WC_Product ) {
					continue;
				}

				// Skip child variations here; parent variable product will include variants.
				if ( $product->is_type( 'variation' ) ) {
					continue;
				}

				if ( $is_openai ) {
					$flattened = $this->product_to_openai_items( $product );
					if ( ! empty( $flattened ) ) {
						foreach ( $flattened as $row ) {
							$items[] = $row;
						}
					}
				} else {
					$items[] = $this->product_to_feed_item( $product );
				}
			}

			$total = (int) ( $is_openai ? $this->count_openai_rows() : $this->count_published_products() );

			$payload = array(
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => $total,
				'total_pages' => (int) ceil( $total / max( 1, $per_page ) ),
				'items'       => $items,
			);

			return $this->respond_with_auth_headers( $payload, $request );
		}

		/**
		 * Turn a product into a Product Feed item.
		 *
		 * @param WC_Product $product Product.
		 * @return array
		 */
		private function product_to_feed_item( WC_Product $product ): array {
			$id            = (int) $product->get_id();
			$title         = (string) $product->get_name();
			$short_desc    = $product->get_short_description();
			$long_desc     = $product->get_description();
			$desc_source   = $short_desc ? $short_desc : $long_desc;
			$desc          = wp_strip_all_tags( $desc_source );
			$sku           = (string) $product->get_sku();
			$price         = (float) $product->get_price(); // current price (sale/regular).
			$currency      = strtolower( get_woocommerce_currency() );
			$regular_price = (float) $product->get_regular_price();
			$sale_price    = (float) $product->get_sale_price();
			$on_sale       = $product->is_on_sale();
			$in_stock      = $product->is_in_stock();
			$backorder     = $product->backorders_allowed() && ! $in_stock;

			$availability = $in_stock ? 'in_stock' : ( $backorder ? 'backorder' : 'out_of_stock' );

			// Main image.
			$image_id = $product->get_image_id();
			if ( ! $image_id ) {
				$gallery  = $product->get_gallery_image_ids();
				$image_id = $gallery ? (int) reset( $gallery ) : 0;
			}
			$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : null;

			// Build gallery image URLs.
			$image_urls  = array();
			$gallery_ids = $product->get_gallery_image_ids();
			if ( ! empty( $gallery_ids ) && is_array( $gallery_ids ) ) {
				foreach ( $gallery_ids as $gid ) {
					$url = wp_get_attachment_image_url( (int) $gid, 'full' );
					if ( $url ) {
						$image_urls[] = $url;
					}
				}
			}
			// Ensure the main image is first if present and not already included.
			if ( $image_url && ! in_array( $image_url, $image_urls, true ) ) {
				array_unshift( $image_urls, $image_url );
			}
			// Placeholder fallback if no images at all.
			if ( empty( $image_url ) && function_exists( 'wc_placeholder_img_src' ) ) {
				$image_url = wc_placeholder_img_src();
			}
			if ( empty( $image_urls ) && ! empty( $image_url ) ) {
				$image_urls[] = $image_url;
			}

			// Product URL.
			$product_url = get_permalink( $id );

			// Categories (slugs).
			$terms = get_the_terms( $id, 'product_cat' );
			$cats  = array();
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				foreach ( $terms as $t ) {
					$cats[] = (string) $t->slug;
				}
			}

			// Choose updated ref date without short ternary.
			$mod_dt      = $product->get_date_modified( 'edit' );
			$crt_dt      = $product->get_date_created( 'edit' );
			$updated_ref = $mod_dt ? $mod_dt : $crt_dt;

			// Brand (taxonomy product_brand or attribute pa_brand).
			$brand = $this->detect_brand( $product );
			if ( ! $brand ) {
				$brand = get_bloginfo( 'name' );
			}

			// Compute variant summary for variable products (price_range, availability, inventory).
			$variants_data        = array();
			$price_min            = null;
			$price_max            = null;
			$parent_inventory_qty = $this->inventory_quantity_for_openai( $product );
			$has_any_in_stock     = false;
			$has_any_backorder    = false;

			if ( $product->is_type( 'variable' ) ) {
				$variants_data = $this->variants_for_variable_product( $product, $currency );
				foreach ( $variants_data as $vd ) {
					if ( isset( $vd['price'] ) ) {
						$p = (int) $vd['price'];
						if ( null === $price_min || $p < $price_min ) {
							$price_min = $p;
						}
						if ( null === $price_max || $p > $price_max ) {
							$price_max = $p;
						}
					}
					if ( isset( $vd['availability'] ) ) {
						if ( 'in_stock' === $vd['availability'] ) {
							$has_any_in_stock = true;
						} elseif ( 'backorder' === $vd['availability'] ) {
							$has_any_backorder = true;
						}
					}
					if ( isset( $vd['inventory_quantity'] ) ) {
						$parent_inventory_qty += (int) $vd['inventory_quantity'];
					}
				}
				// Derive parent availability from variants if any.
				if ( $has_any_in_stock ) {
					$availability = 'in_stock';
				} elseif ( $has_any_backorder ) {
					$availability = 'backorder';
				} else {
					$availability = 'out_of_stock';
				}
			}

			$item = array(
				'id'                 => $id,
				'sku'                => $sku,
				'title'              => $title,
				'description'        => $desc,
				'price'              => $this->to_minor_units( $price, $currency ),
				'regular_price'      => $this->to_minor_units( $regular_price, $currency ),
				'sale_price'         => $this->to_minor_units( $sale_price, $currency ),
				'on_sale'            => (bool) $on_sale,
				'currency'           => $currency,
				'availability'       => $availability,
				'image_url'          => $image_url,
				'image_urls'         => $image_urls,
				'product_url'        => $product_url,
				'categories'         => $cats,
				'brand'              => $brand,
				'inventory_quantity' => (int) $parent_inventory_qty,
				'updated_at'         => $this->format_iso8601( $updated_ref ),
			);

			if ( $product->is_type( 'variable' ) && null !== $price_min && null !== $price_max ) {
				$item['price_range'] = array(
					'min' => (int) $price_min,
					'max' => (int) $price_max,
				);
			}

			// Variants for variable products.
			if ( $product->is_type( 'variable' ) ) {
				$item['variants'] = $variants_data;
			}

			return $item;
		}

		/**
		 * Convert a Woo product into one or more OpenAI Product Feed rows.
		 * - Simple/external/grouped: one row.
		 * - Variable: one row per variation with item_group_id referencing parent ID.
		 *
		 * @param WC_Product $product Product.
		 * @return array Array of associative arrays (OpenAI-spec rows).
		 */
		private function product_to_openai_items( WC_Product $product ): array {
			$rows = array();

			// Flatten variations as separate rows.
			if ( $product->is_type( 'variable' ) ) {
				/**
				 * Parent product ID for item_group_id.
				 *
				 * @var string $parent_id Parent product ID for item_group_id.
				 */
				$parent_id   = (string) $product->get_id();
				$group_title = (string) $product->get_name();
				$currency    = strtoupper( get_woocommerce_currency() );
				$brand       = $this->detect_brand( $product );
				if ( ! $brand ) {
					$brand = get_bloginfo( 'name' );
				}

				foreach ( $product->get_available_variations() as $v ) {
					$vid = (int) ( $v['variation_id'] ?? 0 );
					if ( ! $vid ) {
						continue;
					}
					$vp = wc_get_product( $vid );
					if ( ! $vp instanceof WC_Product_Variation ) {
						continue;
					}

					// --- BEGIN optional fields for variable products ---
					$sku          = (string) $vp->get_sku();
					$product_type = (string) $vp->get_type();
					// Ratings live on the parent product in WooCommerce.
					$rating       = (float) $product->get_average_rating();
					$rating_count = (int) $product->get_review_count();
					$tags         = $this->get_product_tags_names( (int) $product->get_id() );
					$ids          = $this->get_identifiers_for_openai( $vp );
					$gtin         = isset( $ids['gtin'] ) ? (string) $ids['gtin'] : '';
					$mpn          = isset( $ids['mpn'] ) ? (string) $ids['mpn'] : '';
					$condition    = $this->get_condition_for_openai( $vp );
					// --- END optional fields for variable products ---

					$title       = $product->get_name();
					$description = wp_strip_all_tags( $product->get_description() );

					$price   = (float) $vp->get_price();
					$reg     = (float) $vp->get_regular_price();
					$sale    = (float) $vp->get_sale_price();
					$on_sale = $vp->is_on_sale();

					$image_id   = $vp->get_image_id() ? $vp->get_image_id() : $product->get_image_id();
					$image_link = $image_id ? wp_get_attachment_image_url( (int) $image_id, 'full' ) : '';
					if ( empty( $image_link ) && function_exists( 'wc_placeholder_img_src' ) ) {
						$image_link = wc_placeholder_img_src();
					}
					$additional  = array();
					$gallery_ids = $product->get_gallery_image_ids();
					if ( ! empty( $gallery_ids ) && is_array( $gallery_ids ) ) {
						foreach ( $gallery_ids as $gid ) {
							$url = wp_get_attachment_image_url( (int) $gid, 'full' );
							if ( $url && ! in_array( $url, $additional, true ) ) {
								$additional[] = $url;
							}
						}
					}

					$availability = $this->map_availability_for_openai( $vp );
					$inventory    = $this->inventory_quantity_for_openai( $vp );

					$attrs = array();
					if ( ! empty( $v['attributes'] ) && is_array( $v['attributes'] ) ) {
						foreach ( $v['attributes'] as $k => $val ) {
							$clean           = preg_replace( '/^attribute_/', '', (string) $k );
							$clean           = preg_replace( '/^pa_/', '', $clean );
							$attrs[ $clean ] = (string) $val;
						}
					}

					$row = array(
						'id'                        => (string) $vid,
						'item_group_id'             => $parent_id,
						'item_group_title'          => $group_title,
						'title'                     => $title,
						'description'               => $description,
						'brand'                     => $brand,
						'product_category'          => $this->category_path_for_openai( $product->get_id() ),
						'link'                      => get_permalink( $vid ),
						'image_link'                => $image_link,
						'additional_image_link'     => $additional,
						'price'                     => $this->format_price_currency( $price, $currency ),
						'sale_price'                => ( $on_sale && $sale > 0 && ( ( $reg > 0 && $sale < $reg ) || ( $reg <= 0 && $sale < $price ) ) ) ? $this->format_price_currency( $sale, $currency ) : null,
						'sale_price_effective_date' => $this->sale_window_for_openai( $vp ),
						'availability'              => $availability,
						'inventory_quantity'        => $inventory,
						'enable_search'             => 'true',
						'enable_checkout'           => 'false',
					);

					// --- BEGIN optional fields insertion for variable products ---
					if ( '' !== $sku ) {
						$row['sku'] = $sku;
					}
					$row['product_type'] = $product_type;
					if ( ! empty( $tags ) ) {
						$row['tags'] = $tags;
					}
					if ( $rating > 0 ) {
						$row['rating'] = $rating;
					}
					if ( $rating_count > 0 ) {
						$row['rating_count'] = $rating_count;
					}
					if ( '' !== $gtin ) {
						$row['gtin'] = $gtin;
					}
					if ( '' !== $mpn ) {
						$row['mpn'] = $mpn;
					}
					if ( '' !== $condition ) {
						$row['condition'] = $condition;
					}
					// --- END optional fields insertion for variable products ---

					// Variant attribute mapping to standard keys where possible (non-empty only), normalized.
					if ( isset( $attrs['color'] ) && '' !== trim( (string) $attrs['color'] ) ) {
						$row['color'] = $this->normalize_attr_value( (string) $attrs['color'] );
					}
					if ( isset( $attrs['size'] ) && '' !== trim( (string) $attrs['size'] ) ) {
						$row['size'] = $this->normalize_attr_value( (string) $attrs['size'] );
					}

					// Remove null entries (e.g., sale fields when no sale).
					$rows[] = $this->filter_nulls( $row );
				}

				return $rows;
			}

			// Non-variable products: single row.
			// --- BEGIN optional fields for non-variable products ---.
			$sku          = (string) $product->get_sku();
			$product_type = (string) $product->get_type();
			$rating       = (float) $product->get_average_rating();
			$rating_count = (int) $product->get_review_count();
			$tags         = $this->get_product_tags_names( (int) $product->get_id() );
			$ids          = $this->get_identifiers_for_openai( $product );
			$gtin         = isset( $ids['gtin'] ) ? (string) $ids['gtin'] : '';
			$mpn          = isset( $ids['mpn'] ) ? (string) $ids['mpn'] : '';
			$condition    = $this->get_condition_for_openai( $product );
			// Try to detect color/size from attributes on simple products.
			$color_simple = $this->get_attribute_value_name( $product, 'pa_color' );
			$size_simple  = $this->get_attribute_value_name( $product, 'pa_size' );
			// --- END optional fields for non-variable products ---

			$currency = strtoupper( get_woocommerce_currency() );
			$brand    = $this->detect_brand( $product );
			if ( ! $brand ) {
				$brand = get_bloginfo( 'name' );
			}

			$title       = $product->get_name();
			$description = wp_strip_all_tags( $product->get_description() );

			$price   = (float) $product->get_price();
			$reg     = (float) $product->get_regular_price();
			$sale    = (float) $product->get_sale_price();
			$on_sale = $product->is_on_sale();

			$image_id   = $product->get_image_id();
			$image_link = $image_id ? wp_get_attachment_image_url( (int) $image_id, 'full' ) : '';
			if ( empty( $image_link ) && function_exists( 'wc_placeholder_img_src' ) ) {
				$image_link = wc_placeholder_img_src();
			}
			$additional  = array();
			$gallery_ids = $product->get_gallery_image_ids();
			if ( ! empty( $gallery_ids ) && is_array( $gallery_ids ) ) {
				foreach ( $gallery_ids as $gid ) {
					$url = wp_get_attachment_image_url( (int) $gid, 'full' );
					if ( $url && ! in_array( $url, $additional, true ) ) {
						$additional[] = $url;
					}
				}
			}

			$availability = $this->map_availability_for_openai( $product );
			$inventory    = $this->inventory_quantity_for_openai( $product );

			$row = array(
				'id'                        => (string) $product->get_id(),
				'title'                     => $title,
				'description'               => $description,
				'brand'                     => $brand,
				'product_category'          => $this->category_path_for_openai( $product->get_id() ),
				'link'                      => get_permalink( $product->get_id() ),
				'image_link'                => $image_link,
				'additional_image_link'     => $additional,
				'price'                     => $this->format_price_currency( $price, $currency ),
				'sale_price'                => ( $on_sale && $sale > 0 && ( ( $reg > 0 && $sale < $reg ) || ( $reg <= 0 && $sale < $price ) ) ) ? $this->format_price_currency( $sale, $currency ) : null,
				'sale_price_effective_date' => $this->sale_window_for_openai( $product ),
				'availability'              => $availability,
				'inventory_quantity'        => $inventory,
				'enable_search'             => 'true',
				'enable_checkout'           => 'false',
			);

			// --- BEGIN optional fields insertion for non-variable products ---
			if ( '' !== $sku ) {
				$row['sku'] = $sku;
			}
			$row['product_type'] = $product_type;
			if ( ! empty( $tags ) ) {
				$row['tags'] = $tags;
			}
			if ( $rating > 0 ) {
				$row['rating'] = $rating;
			}
			if ( $rating_count > 0 ) {
				$row['rating_count'] = $rating_count;
			}
			if ( '' !== $gtin ) {
				$row['gtin'] = $gtin;
			}
			if ( '' !== $mpn ) {
				$row['mpn'] = $mpn;
			}
			if ( '' !== $condition ) {
				$row['condition'] = $condition;
			}
			if ( null !== $color_simple && '' !== trim( (string) $color_simple ) ) {
				$row['color'] = $this->normalize_attr_value( (string) $color_simple );
			}
			if ( null !== $size_simple && '' !== trim( (string) $size_simple ) ) {
				$row['size'] = $this->normalize_attr_value( (string) $size_simple );
			}
			// --- END optional fields insertion for non-variable products ---

			$rows[] = $this->filter_nulls( $row );
			return $rows;
		}

		/**
		 * Helper: map Woo availability to OpenAI (in_stock | out_of_stock | backorder).
		 *
		 * @param WC_Product $p Product.
		 * @return string
		 */
		private function map_availability_for_openai( WC_Product $p ): string {
			if ( $p->is_in_stock() ) {
				return 'in_stock';
			}
			if ( $p->backorders_allowed() ) {
				return 'backorder';
			}
			return 'out_of_stock';
		}

		/**
		 * Helper: inventory quantity for OpenAI (non-negative int).
		 * - If managing stock, return stock quantity (or 0 if null/negative).
		 * - If not managing stock, return 1 if in stock, else 0.
		 *
		 * @param WC_Product $p Product.
		 * @return int Non-negative inventory quantity.
		 */
		private function inventory_quantity_for_openai( WC_Product $p ): int {
			if ( $p->managing_stock() ) {
				$q = $p->get_stock_quantity();
				return max( 0, (int) ( null === $q ? 0 : $q ) );
			}
			return $p->is_in_stock() ? 1 : 0;
		}

		/**
		 * Helper: format price with currency for OpenAI (e.g., "19.99 USD").
		 *
		 * @param float  $amount        Amount as decimal.
		 * @param string $currency_upper Uppercase ISO code.
		 * @return string
		 */
		private function format_price_currency( float $amount, string $currency_upper ): string {
			$decimals = (int) wc_get_price_decimals();
			$num      = number_format( (float) $amount, $decimals, '.', '' );
			return $num . ' ' . strtoupper( $currency_upper );
		}

		/**
		 * Helper: sale window as `YYYY-MM-DD / YYYY-MM-DD` or null if no sale period.
		 *
		 * @param WC_Product $p Product.
		 * @return string|null
		 */
		private function sale_window_for_openai( WC_Product $p ): ?string {
			$from = $p->get_date_on_sale_from();
			$to   = $p->get_date_on_sale_to();
			if ( $from instanceof WC_DateTime && $to instanceof WC_DateTime ) {
				$from->setTimezone( new DateTimeZone( 'UTC' ) );
				$to->setTimezone( new DateTimeZone( 'UTC' ) );
				// Format as `YYYY-MM-DD / YYYY-MM-DD`.
				return $from->date( 'Y-m-d' ) . ' / ' . $to->date( 'Y-m-d' );
			}
			return null;
		}

		/**
		 * Helper: category path for OpenAI (e.g., "Clothing > T-Shirts > Graphic Tees") or empty string if no category.
		 *
		 * @param int $product_id Product ID.
		 * @return string
		 */
		private function category_path_for_openai( int $product_id ): string {
			$terms = get_the_terms( $product_id, 'product_cat' );
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				// Prefer the store’s default product category if set.
				$default_cat_id = (int) get_option( 'default_product_cat' );
				if ( $default_cat_id ) {
					$default_term = get_term( $default_cat_id, 'product_cat' );
					if ( $default_term && ! is_wp_error( $default_term ) && isset( $default_term->name ) ) {
						return (string) $default_term->name;
					}
				}
				// Fallback to the "uncategorized" slug (localized name), then site name.
				$uncat = get_term_by( 'slug', 'uncategorized', 'product_cat' );
				if ( $uncat && ! is_wp_error( $uncat ) && isset( $uncat->name ) ) {
					return (string) $uncat->name;
				}
				return (string) get_bloginfo( 'name' );
			}
			// Pick the first term and build its ancestor path.
			$term = reset( $terms );
			if ( ! $term || ! isset( $term->term_id ) ) {
				return '';
			}
			$anc   = get_ancestors( (int) $term->term_id, 'product_cat' );
			$anc   = array_reverse( array_map( 'intval', $anc ) );
			$names = array();
			foreach ( $anc as $tid ) {
				$t = get_term( $tid, 'product_cat' );
				if ( $t && ! is_wp_error( $t ) ) {
					$names[] = (string) $t->name;
				}
			}
			$names[] = (string) $term->name;
			return implode( ' > ', $names );
		}
		/**
		 * Helper: remove null/empty values from an associative array.
		 *
		 * @param array $row Associative array.
		 * @return array Filtered associative array.
		 */
		private function filter_nulls( array $row ): array {
			foreach ( $row as $k => $v ) {
				if ( null === $v ) {
					unset( $row[ $k ] );
					continue;
				}
				if ( is_string( $v ) ) {
					if ( '' === trim( $v ) ) {
						unset( $row[ $k ] );
						continue;
					}
				}
				if ( is_array( $v ) ) {
					if ( empty( $v ) ) {
						unset( $row[ $k ] );
						continue;
					}
				}
			}
			return $row;
		}

		/**
		 * Variants for a variable product.
		 *
		 * @param WC_Product_Variable $product Variable product.
		 * @param string              $currency Lowercase iso code.
		 * @return array
		 */
		private function variants_for_variable_product( WC_Product_Variable $product, string $currency ): array {
			$variants = array();
			foreach ( $product->get_available_variations() as $v ) {
				$vid = (int) ( $v['variation_id'] ?? 0 );
				if ( ! $vid ) {
					continue;
				}
				$vp = wc_get_product( $vid );
				if ( ! $vp instanceof WC_Product_Variation ) {
					continue;
				}

				// Choose updated ref date without short ternary for the variation.
				$v_mod_dt      = $vp->get_date_modified( 'edit' );
				$v_crt_dt      = $vp->get_date_created( 'edit' );
				$v_updated_ref = $v_mod_dt ? $v_mod_dt : $v_crt_dt;

				$price     = (float) $vp->get_price();
				$in_stock  = $vp->is_in_stock();
				$backorder = $vp->backorders_allowed() && ! $in_stock;
				$avail     = $in_stock ? 'in_stock' : ( $backorder ? 'backorder' : 'out_of_stock' );

				$regular_price = (float) $vp->get_regular_price();
				$sale_price    = (float) $vp->get_sale_price();
				$on_sale       = $vp->is_on_sale();

				$var_img_id = $vp->get_image_id();
				$image_id   = $var_img_id ? $var_img_id : $product->get_image_id();
				$image_url  = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : null;

				// Variation gallery falls back to parent gallery.
				$image_urls     = array();
				$parent_gallery = $product->get_gallery_image_ids();
				if ( $var_img_id && $image_url ) {
					$image_urls[] = $image_url;
				}
				if ( ! empty( $parent_gallery ) && is_array( $parent_gallery ) ) {
					foreach ( $parent_gallery as $gid ) {
						$url = wp_get_attachment_image_url( (int) $gid, 'full' );
						if ( $url && ! in_array( $url, $image_urls, true ) ) {
							$image_urls[] = $url;
						}
					}
				}
				if ( empty( $image_url ) && function_exists( 'wc_placeholder_img_src' ) ) {
					$image_url = wc_placeholder_img_src();
				}
				if ( empty( $image_urls ) && ! empty( $image_url ) ) {
					$image_urls[] = $image_url;
				}

				$attrs = array();
				// Attributes in $v['attributes'] come as 'attribute_pa_size' => 'xl' etc.
				if ( ! empty( $v['attributes'] ) && is_array( $v['attributes'] ) ) {
					foreach ( $v['attributes'] as $k => $val ) {
						$clean           = preg_replace( '/^attribute_/', '', (string) $k ); // remove 'attribute_'.
						$clean           = preg_replace( '/^pa_/', '', $clean ); // remove 'pa_' prefix to make it human/sluggish.
						$attrs[ $clean ] = (string) $val;
					}
				}

				$inv_qty = $this->inventory_quantity_for_openai( $vp );

				$variants[] = array(
					'id'                 => $vid,
					'sku'                => (string) $vp->get_sku(),
					'attributes'         => $attrs,
					'price'              => $this->to_minor_units( $price, $currency ),
					'regular_price'      => $this->to_minor_units( $regular_price, $currency ),
					'sale_price'         => $this->to_minor_units( $sale_price, $currency ),
					'on_sale'            => (bool) $on_sale,
					'availability'       => $avail,
					'image_url'          => $image_url,
					'image_urls'         => $image_urls,
					'inventory_quantity' => (int) $inv_qty,
					'updated_at'         => $this->format_iso8601( $v_updated_ref ),
				);
			}
			return $variants;
		}

		/**
		 * Detect brand from taxonomy or product attribute.
		 *
		 * @param WC_Product $product Product.
		 * @return string|null
		 */
		private function detect_brand( WC_Product $product ): ?string {
			$id = (int) $product->get_id();

			// Taxonomy-based brand (e.g., WooCommerce Brands or custom).
			$brand_terms = get_the_terms( $id, 'product_brand' );
			if ( ! is_wp_error( $brand_terms ) && ! empty( $brand_terms ) ) {
				$first = reset( $brand_terms );
				if ( $first && isset( $first->name ) ) {
					return (string) $first->name;
				}
			}

			// Attribute-based brand (common: 'pa_brand').
			$attrs = $product->get_attributes();
			foreach ( $attrs as $tax => $data ) {
				$tax = (string) $tax;
				if ( false !== stripos( $tax, 'brand' ) ) {
					if ( is_a( $data, 'WC_Product_Attribute' ) && $data->is_taxonomy() ) {
						$tax_name = $data->get_name(); // e.g., 'pa_brand'.
						$terms    = wc_get_product_terms( $id, $tax_name, array( 'fields' => 'names' ) );
						if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
							return (string) reset( $terms );
						}
					} else {
						// Custom product-level attribute (not taxonomy).
						$val = method_exists( $data, 'get_options' ) ? $data->get_options() : array();
						if ( ! empty( $val ) ) {
							$first = reset( $val );
							return is_string( $first ) ? $first : null;
						}
					}
				}
			}

			return null;
		}

		/**
		 * Convert a decimal price to minor units, honoring per-currency
		 * precision (JPY=0, BHD/KWD/OMR=3, etc.).
		 *
		 * @param float  $amount   Amount as decimal.
		 * @param string $currency ISO 4217 code (case insensitive).
		 * @return int
		 */
		private function to_minor_units( float $amount, string $currency ): int {
			if ( class_exists( 'Redsys_ACP_Currency' ) ) {
				return Redsys_ACP_Currency::to_minor_units( $amount, $currency );
			}
			$decimals = (int) wc_get_price_decimals();
			$factor   = (int) pow( 10, max( 0, $decimals ) );
			return (int) round( $amount * $factor );
		}

		/**
		 * Count published products (parents only) using WP_Query for accuracy across custom types.
		 *
		 * @return int
		 */
		private function count_published_products(): int {
			$q = new WP_Query(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => false,
				)
			);
			return (int) $q->found_posts;
		}

		/**
		 * Format a WP_DateTime or similar into ISO8601 string (UTC).
		 *
		 * @param mixed $date WP_DateTime|DateTime|string|null.
		 * @return string
		 */
		private function format_iso8601( $date ): string {
			if ( $date instanceof WC_DateTime ) {
				$dt = clone $date;
				$dt->setTimezone( new DateTimeZone( 'UTC' ) );
				return $dt->date( 'c' );
			}
			if ( $date instanceof DateTime ) {
				$dt = clone $date;
				$dt->setTimezone( new DateTimeZone( 'UTC' ) );
				return $dt->format( DATE_ATOM );
			}
			$ts = $date ? strtotime( (string) $date ) : time();
			return gmdate( DATE_ATOM, $ts );
		}

		/**
		 * Get product tag names.
		 *
		 * @param int $product_id Product ID.
		 * @return array
		 */
		private function get_product_tags_names( int $product_id ): array {
			$terms = get_the_terms( $product_id, 'product_tag' );
			$names = array();
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				foreach ( $terms as $t ) {
					if ( isset( $t->name ) ) {
						$names[] = (string) $t->name;
					}
				}
			}
			return $names;
		}

		/**
		 * Get GTIN/MPN identifiers from common meta keys.
		 *
		 * @param WC_Product $p Product.
		 * @return array{gtin?:string, mpn?:string}
		 */
		private function get_identifiers_for_openai( WC_Product $p ): array {
			$keys_gtin = array( '_gtin', '_ean', '_upc', '_barcode', 'hwp_product_gtin', '_wc_gpf_gtin' );
			$keys_mpn  = array( '_mpn', '_wc_gpf_mpn' );
			$out       = array();
			foreach ( $keys_gtin as $k ) {
				$val = $p->get_meta( $k, true );
				if ( is_string( $val ) && '' !== $val ) {
					$out['gtin'] = $val;
					break;
				}
			}
			foreach ( $keys_mpn as $k ) {
				$val = $p->get_meta( $k, true );
				if ( is_string( $val ) && '' !== $val ) {
					$out['mpn'] = $val;
					break;
				}
			}
			return $out;
		}

		/**
		 * Get condition for OpenAI spec (defaults to 'new').
		 *
		 * @param WC_Product $p Product.
		 * @return string
		 */
		private function get_condition_for_openai( WC_Product $p ): string {
			$val = $p->get_meta( '_condition', true );
			if ( is_string( $val ) && '' !== $val ) {
				$allowed = array( 'new', 'used', 'refurbished' );
				$lc      = strtolower( $val );
				if ( in_array( $lc, $allowed, true ) ) {
					return $lc;
				}
			}
			// Try attribute-based condition (e.g., pa_condition).
			$attr = $this->get_attribute_value_name( $p, 'pa_condition' );
			if ( is_string( $attr ) && '' !== $attr ) {
				$lc  = strtolower( $attr );
				$map = array(
					'new'         => 'new',
					'used'        => 'used',
					'refurbished' => 'refurbished',
				);
				return isset( $map[ $lc ] ) ? $map[ $lc ] : 'new';
			}
			return 'new';
		}

		/**
		 * Normaliza valores de atributos a Título: "blue" -> "Blue", "dark-blue" -> "Dark Blue".
		 *
		 * @param string $val Valor del atributo.
		 * @return string Valor normalizado.
		 */
		private function normalize_attr_value( string $val ): string {
			$val = trim( $val );
			if ( '' === $val ) {
				return $val;
			}
			$val = str_replace( array( '-', '_' ), ' ', $val );
			if ( function_exists( 'mb_convert_case' ) ) {
				$val = mb_convert_case( $val, MB_CASE_LOWER, 'UTF-8' );
				return mb_convert_case( $val, MB_CASE_TITLE, 'UTF-8' );
			}
			$val = strtolower( $val );
			return ucwords( $val );
		}

		/**
		 * Get a human-readable attribute value for a taxonomy attribute (e.g., 'pa_color').
		 *
		 * @param WC_Product $product Product.
		 * @param string     $attribute_slug Taxonomy attribute slug (e.g., 'pa_color').
		 * @return string|null
		 */
		private function get_attribute_value_name( WC_Product $product, string $attribute_slug ): ?string {
			$attrs = $product->get_attributes();
			if ( isset( $attrs[ $attribute_slug ] ) ) {
				$attr = $attrs[ $attribute_slug ];
				if ( is_a( $attr, 'WC_Product_Attribute' ) && $attr->is_taxonomy() ) {
					$terms = wc_get_product_terms( $product->get_id(), $attribute_slug, array( 'fields' => 'names' ) );
					if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
						return (string) reset( $terms );
					}
				}
			}
			return null;
		}
		/**
		 * Cuenta filas del feed OpenAI (variaciones aplanadas).
		 * Simple/external/grouped: 1 fila; Variable: nº de variaciones disponibles.
		 */
		private function count_openai_rows(): int {
			$q     = new WP_Query(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			$total = 0;
			if ( isset( $q->posts ) && is_array( $q->posts ) ) {
				foreach ( $q->posts as $pid ) {
					$p = wc_get_product( (int) $pid );
					if ( ! $p instanceof WC_Product ) {
						continue;
					}
					if ( $p->is_type( 'variable' ) ) {
						$vars   = $p->get_available_variations();
						$total += is_array( $vars ) ? count( $vars ) : 0;
					} else {
						++$total;
					}
				}
			}
			return (int) $total;
		}
		/**
		 * Encode a row as CSV (RFC 4180 basic rules) without using fopen/fputcsv.
		 *
		 * @param array $fields Fields to encode.
		 * @return string CSV line ending with CRLF.
		 */
		private function csv_encode_row( array $fields ): string {
			$out = array();
			foreach ( $fields as $v ) {
				$v           = (string) $v;
				$has_special = ( false !== strpos( $v, '"' ) ) || ( false !== strpos( $v, ',' ) ) || ( false !== strpos( $v, "\n" ) ) || ( false !== strpos( $v, "\r" ) );
				if ( false !== strpos( $v, '"' ) ) {
					$v = str_replace( '"', '""', $v );
				}
				if ( $has_special ) {
					$v = '"' . $v . '"';
				}
				$out[] = $v;
			}
			return implode( ',', $out ) . "\r\n";
		}

		/**
		 * CSV columns for the OpenAI Product Feed order.
		 *
		 * @return array
		 */
		private function openai_csv_columns(): array {
			return array(
				'id',
				'item_group_id',
				'item_group_title',
				'title',
				'description',
				'brand',
				'product_category',
				'link',
				'image_link',
				'additional_image_link',
				'price',
				'sale_price',
				'sale_price_effective_date',
				'availability',
				'inventory_quantity',
				'enable_search',
				'enable_checkout',
				'product_type',
				'sku',
				'condition',
				'color',
				'size',
				'rating',
				'rating_count',
				'gtin',
				'mpn',
			);
		}

		/**
		 * Normalize a single OpenAI row array into ordered CSV fields.
		 *
		 * @param array $row Row as produced by product_to_openai_items().
		 * @return array
		 */
		private function openai_row_to_csv_fields( array $row ): array {
			$cols   = $this->openai_csv_columns();
			$fields = array();
			foreach ( $cols as $key ) {
				if ( ! array_key_exists( $key, $row ) ) {
					$fields[] = '';
					continue;
				}
				$val = $row[ $key ];
				if ( is_array( $val ) ) {
					// Join arrays with "|" to keep CSV simple (e.g., additional_image_link).
					$val = implode( '|', array_map( 'strval', $val ) );
				} elseif ( is_bool( $val ) ) {
					$val = $val ? 'true' : 'false';
				} elseif ( is_null( $val ) ) {
					$val = '';
				}
				$fields[] = (string) $val;
			}
			return $fields;
		}

		/**
		 * GET /product-feed.csv
		 * Streams a CSV version of the OpenAI feed (paged).
		 *
		 * @param WP_REST_Request $request Request.
		 * @return WP_REST_Response
		 */
		public function get_feed_csv( WP_REST_Request $request ): WP_REST_Response {
			$page          = max( 1, (int) $request->get_param( 'page' ) );
			$per_page      = min( 200, max( 1, (int) $request->get_param( 'per_page' ) ) );
			$offset        = ( $page - 1 ) * $per_page;
			$updated_after = $request->get_param( 'updated_after' );

			$args = array(
				'status'     => array( 'publish' ),
				'limit'      => $per_page,
				'offset'     => $offset,
				'return'     => 'objects',
				'visibility' => 'any',
			);

			if ( ! empty( $updated_after ) ) {
				$ts = strtotime( (string) $updated_after );
				if ( $ts ) {
					$args['date_modified'] = '>' . gmdate( 'Y-m-d H:i:s', $ts );
				}
			}

			$query   = new WC_Product_Query( $args );
			$results = $query->get_products();

			// Build CSV as a string to avoid direct filesystem calls (PHPCS compliant).
			$csv  = '';
			$csv .= $this->csv_encode_row( $this->openai_csv_columns() );

			foreach ( $results as $product ) {
				if ( ! $product instanceof WC_Product ) {
					continue;
				}
				// Skip child variations: parent variable will expand.
				if ( $product->is_type( 'variation' ) ) {
					continue;
				}
				$rows = $this->product_to_openai_items( $product );
				foreach ( $rows as $row ) {
					$csv .= $this->csv_encode_row( $this->openai_row_to_csv_fields( $row ) );
				}
			}

			$total = (int) $this->count_openai_rows();

			$response = new WP_REST_Response( $csv );
			$response->set_status( 200 );
			$response->header( 'Content-Type', 'text/csv; charset=utf-8' );
			$response->header( 'X-Total-Count', (string) $total );
			$response->header( 'X-Page', (string) $page );
			$response->header( 'X-Per-Page', (string) $per_page );
			return $this->respond_with_auth_headers( $response, $request );
		}

		/**
		 * Permission callback for generating CSV file.
		 *
		 * @return bool
		 */
		public function can_generate_feed(): bool {
			return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown
		}

		/**
		 * Compute storage dir/url for feed files.
		 *
		 * @return array{dir:string,url:string}
		 */
		private function get_feed_storage(): array {
			$up  = wp_upload_dir();
			$dir = trailingslashit( $up['basedir'] ) . 'redsys-acp/';
			$url = trailingslashit( $up['baseurl'] ) . 'redsys-acp/';
			wp_mkdir_p( $dir );
			return array(
				'dir' => $dir,
				'url' => $url,
			);
		}

		/**
		 * Generate the full CSV file on disk and a small JSON manifest.
		 * URL: /wp-json/redsys-acp/v1/product-feed/generate-csv
		 *
		 * @param WP_REST_Request $request Request.
		 * @return WP_REST_Response
		 */
		public function generate_feed_csv_file( WP_REST_Request $request ): WP_REST_Response {
			$storage   = $this->get_feed_storage();
			$filename  = sanitize_file_name( (string) $request->get_param( 'filename' ) );
			$filename  = $filename ? $filename : 'feed-openai-latest.csv';
			$final     = $storage['dir'] . $filename;
			$manifest  = $storage['dir'] . 'feed-openai-manifest.json';
			$overwrite = (bool) $request->get_param( 'regenerate' );

			$fs = $this->ensure_fs();
			if ( is_wp_error( $fs ) ) {
				return rest_ensure_response( $fs );
			}

			if ( $fs->exists( $final ) && ! $overwrite ) {
				// If already exists and not forcing regenerate, just return current manifest/urls.
				return $this->respond_with_auth_headers( $this->build_manifest_payload( $final, $storage['url'], $manifest ), $request );
			}

			// Construimos CSV como string y lo volcamos con WP_Filesystem (sin fopen/fputcsv).
			$csv  = '';
			$csv .= $this->csv_encode_row( $this->openai_csv_columns() );

			// Iterar productos en bloques para no agotar memoria.
			$per_page = 250;
			$paged    = 1;
			do {
				$q = new WP_Query(
					array(
						'post_type'      => 'product',
						'post_status'    => 'publish',
						'posts_per_page' => $per_page,
						'paged'          => $paged,
						'fields'         => 'ids',
						'no_found_rows'  => false,
					)
				);

				if ( empty( $q->posts ) ) {
					break;
				}

				foreach ( $q->posts as $pid ) {
					$p = wc_get_product( (int) $pid );
					if ( ! $p instanceof WC_Product ) {
						continue;
					}
					// Omitir variaciones hijas; el padre variable expandirá.
					if ( $p->is_type( 'variation' ) ) {
						continue;
					}
					$rows = $this->product_to_openai_items( $p );
					foreach ( $rows as $row ) {
						$csv .= $this->csv_encode_row( $this->openai_row_to_csv_fields( $row ) );
					}
				}

				++$paged;
			} while ( $paged <= (int) $q->max_num_pages );

			// Escribir CSV final con WP_Filesystem.
			$ok = $fs->put_contents( $final, (string) $csv, FS_CHMOD_FILE );
			if ( ! $ok ) {
				return rest_ensure_response( new WP_Error( 'redsys_csv_write', 'Cannot write CSV file via WP_Filesystem.' ) );
			}

			// Write manifest JSON.
			$payload = $this->build_manifest_payload( $final, $storage['url'], $manifest );
			return $this->respond_with_auth_headers( $payload, $request );
		}

		/**
		 * Build and persist manifest JSON; returns array payload.
		 *
		 * @param string $csv_path   Absolute CSV path.
		 * @param string $base_url   Base uploads URL ending with slash.
		 * @param string $manifest_path Absolute manifest path.
		 * @return array
		 */
		private function build_manifest_payload( string $csv_path, string $base_url, string $manifest_path ): array {
			$fs = $this->ensure_fs();

			$csv_url = $base_url . basename( $csv_path );
			$rows    = (int) $this->count_openai_rows();

			$size   = 0;
			$sha256 = '';

			if ( ! is_wp_error( $fs ) ) {
				if ( $fs->exists( $csv_path ) ) {
					$size = (int) $fs->size( $csv_path );
					$dat  = $fs->get_contents( $csv_path );
					if ( false !== $dat && '' !== $dat ) {
						$sha256 = hash( 'sha256', (string) $dat );
					}
				}
			}

			$manifest = array(
				'generated_at' => gmdate( DATE_ATOM ),
				'format'       => 'csv',
				'rows'         => $rows,
				'csv_url'      => $csv_url,
				'file_size'    => (int) $size,
				'sha256'       => $sha256,
				'version'      => '1',
			);

			if ( ! is_wp_error( $fs ) ) {
				$fs->put_contents( $manifest_path, wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ), FS_CHMOD_FILE );
			}

			return $manifest;
		}

		/**
		 * GET /product-feed/manifest
		 * Returns the manifest JSON if present, with URLs.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return WP_REST_Response
		 */
		public function get_feed_manifest( WP_REST_Request $request ): WP_REST_Response { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
			$storage  = $this->get_feed_storage();
			$manifest = $storage['dir'] . 'feed-openai-manifest.json';
			$csv      = $storage['dir'] . 'feed-openai-latest.csv';
			$payload  = $this->build_manifest_payload( $csv, $storage['url'], $manifest );
			return $this->respond_with_auth_headers( $payload, $request );
		}

		/**
		 * Helper to attach MCP headers to REST responses.
		 *
		 * @param mixed           $payload Response payload or WP_REST_Response.
		 * @param WP_REST_Request $request Request.
		 * @return WP_REST_Response
		 */
		private function respond_with_auth_headers( $payload, WP_REST_Request $request ): WP_REST_Response {
			$response = rest_ensure_response( $payload );
			if ( class_exists( 'Redsys_ACP_Auth' ) ) {
				$response = Redsys_ACP_Auth::decorate_response_headers( $response, $request );
			}
			return $response;
		}
	}

endif;
