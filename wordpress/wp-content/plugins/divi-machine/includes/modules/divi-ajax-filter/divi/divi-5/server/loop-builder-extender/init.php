<?php
/**
 * Loop Builder Extender for Divi 5
 * Extends Divi's native Loop Builder with additional filtering capabilities
 *
 * @package Divi Ajax Filter
 */

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/query-helpers.php';
require_once __DIR__ . '/callbacks.php';
require_once __DIR__ . '/rest-calls/get-authors.php';

if ( class_exists( 'DEAF_Loop_Builder_Callbacks' ) && method_exists( 'DEAF_Loop_Builder_Callbacks', 'filter_terms_clauses_include_missing_meta_for_sort' ) ) {
	add_filter( 'terms_clauses', array( 'DEAF_Loop_Builder_Callbacks', 'filter_terms_clauses_include_missing_meta_for_sort' ), 10, 3 );
}

if ( ! function_exists( 'deaf_add_loop_callback_filter' ) ) {
	/**
	 * Safely register loop callback filters only when callback exists.
	 *
	 * Prevents fatals when another plugin loads an older
	 * DEAF_Loop_Builder_Callbacks class without newer methods.
	 *
	 * @param string $method   Static callback method name.
	 * @param int    $priority Hook priority.
	 * @return void
	 */
	function deaf_add_loop_callback_filter( $method, $priority = 10 ) {
		if ( class_exists( 'DEAF_Loop_Builder_Callbacks' ) && method_exists( 'DEAF_Loop_Builder_Callbacks', $method ) ) {
			add_filter( 'divi_loop_data_after_execution', array( 'DEAF_Loop_Builder_Callbacks', $method ), $priority, 3 );
		}
	}
}

/**
 * Add filter to process custom post status for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_loop_post_status', 10 );
deaf_add_loop_callback_filter( 'process_loop_exclude_current_post', 10 );

/**
 * Add filter to process relationship types for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_loop_relationship_type', 10 );
deaf_add_loop_callback_filter( 'process_acf_sorting', 10 );

/**
 * Add filter to process ACF Date Picker sorting for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_loop_acf_date_picker_sorting', 10 );

/**
 * Add filter to process Published Date sorting for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_loop_published_date_sorting', 10 );

/**
 * Add filter to process term AND logic for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_term_and_logic', 10 );

/**
 * Add filter to process multiple orderby for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_multiple_orderby', 10 );

/**
 * Add filter to process author filter for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_loop_author_filter', 10 );

/**
 * Add filter to process Custom Field sorting for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_custom_field_sorting', 70 );

/**
 * Add filter to process Featured Products for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_featured_products_filter', 74 );

/**
 * Add filter to process on sale filter for Loop Builder
 */
deaf_add_loop_callback_filter( 'dlex_apply_on_sale_filter', 75 );

/**
 * Add filter to process minimum rating for WooCommerce products
 */
deaf_add_loop_callback_filter( 'dlex_apply_min_rating_filter', 76 );

/**
 * Add filter to process Has Reviews filter for Loop Builder
 */
deaf_add_loop_callback_filter( 'dlex_apply_has_reviews_filter', 77 );

/**
 * Add filter to apply WooCommerce sorting for Loop Builder
 */
deaf_add_loop_callback_filter( 'dlex_apply_sort_by', 78 );

/**
 * Add filter to exclude out of stock products for Loop Builder
 */
deaf_add_loop_callback_filter( 'dlex_apply_exclude_oos_filter', 79 );

/**
 * Add filter to apply price range for Loop Builder
 */
deaf_add_loop_callback_filter( 'dlex_apply_price_range', 80 );

/**
 * Add filter to process Product Type for Loop Builder
 */
deaf_add_loop_callback_filter( 'dlex_apply_product_type', 81 );

/**
 * Add filter to process Brand Filter for Loop Builder
 */
deaf_add_loop_callback_filter( 'dlex_apply_brand_filter', 81 );

/**
 * Add filter to process Recently Purchased for Loop Builder
 */
deaf_add_loop_callback_filter( 'process_recently_purchased', 82 );

/**
 * Add ACF Field option to Loop Builder orderBy dropdown
 * Applies to all post types
 */
if ( ! function_exists( 'daf_add_acf_orderby_option' ) ) {
	function daf_add_acf_orderby_option( $order_by_options ) {
		$is_acf_active = class_exists( 'ACF' );
		$is_woo_active = class_exists( 'WooCommerce' );

		if ( $is_acf_active ) {
			$order_by_options[] = array(
				'value' => 'acf_sort_field',
				'label' => esc_html__( 'ACF Field', 'divi-loop-extender' ),
			);
			$order_by_options[] = array(
				'value' => 'acf_date_picker',
				'label' => esc_html__( 'ACF Date Picker', 'divi-loop-extender' ),
			);
		}

		$order_by_options[] = array(
			'value' => 'multiple_orderby',
			'label' => esc_html__( 'Multiple Order By', 'divi-loop-extender' ),
		);
		$order_by_options[] = array(
			'value' => 'custom_field',
			'label' => esc_html__( 'Custom Field', 'divi-loop-extender' ),
		);

		if ( $is_woo_active ) {
			$order_by_options[] = array(
				'value' => 'woo_newest',
				'label' => esc_html__( 'WooCommerce: Newest', 'divi-loop-extender' ),
			);
			$order_by_options[] = array(
				'value' => 'woo_best_selling',
				'label' => esc_html__( 'WooCommerce: Best Selling', 'divi-loop-extender' ),
			);
			$order_by_options[] = array(
				'value' => 'woo_highest_rated',
				'label' => esc_html__( 'WooCommerce: Rating', 'divi-loop-extender' ),
			);
			$order_by_options[] = array(
				'value' => 'woo_most_reviewed',
				'label' => esc_html__( 'WooCommerce: Reviewed', 'divi-loop-extender' ),
			);
			$order_by_options[] = array(
				'value' => 'woo_price',
				'label' => esc_html__( 'WooCommerce: Price', 'divi-loop-extender' ),
			);
			$order_by_options[] = array(
				'value' => 'woo_discount_percent',
				'label' => esc_html__( 'WooCommerce: % Discount', 'divi-loop-extender' ),
			);
		}

		return $order_by_options;
	}
}

add_filter( 'et_builder_loop_order_by_options_post', 'daf_add_acf_orderby_option', 10, 1 );
add_filter( 'et_builder_loop_order_by_options_page', 'daf_add_acf_orderby_option', 10, 1 );
add_filter( 'et_builder_loop_order_by_options_product', 'daf_add_acf_orderby_option', 10, 1 );
add_filter( 'et_builder_loop_order_by_options_post_taxonomies', 'daf_add_acf_orderby_option', 10, 1 );
add_filter( 'et_builder_loop_order_by_options_multiple_taxonomies', 'daf_add_acf_orderby_option', 10, 1 );

add_action( 'init', function() {
	$post_types = get_post_types( array( 'public' => true ), 'names' );
	foreach ( $post_types as $post_type ) {
		if ( ! in_array( $post_type, array( 'post', 'page', 'product', 'attachment' ), true ) ) {
			add_filter( "et_builder_loop_order_by_options_{$post_type}", 'daf_add_acf_orderby_option', 10, 1 );
		}
	}
}, 999 );

/**
 * Add filter to handle users_posts display type
 * Shows posts authored by the current logged-in user
 */
add_filter( 'daf_postloop_query_users_posts_args', function( $args ) {
	global $current_user;
	$args['author__in'] = array( $current_user->ID );
	return $args;
}, 10, 1 );

// create rest end point to get the post title from the first post
add_action( 'rest_api_init', function () {
    register_rest_route( 'divi-loop-extender/v1', '/get-acf-fields', array(
        'methods' => 'GET',
        'callback' => 'divi_loop_extender_get_acf_fields',
        // This endpoint is only used in the Visual Builder for populating ACF field dropdowns.
        // Requires edit_posts capability (editors and above).
        'permission_callback' => function () {
            return current_user_can( 'edit_posts' ) || current_user_can( 'manage_options' );
        },
    ) );
    register_rest_route( 'divi-loop-extender/v1', '/get-product-brands', array(
        'methods' => 'GET',
        'callback' => 'divi_loop_extender_get_product_brands',
        // This endpoint is only used in the Visual Builder for populating brand filter dropdowns.
        // Requires edit_posts capability (editors and above).
        'permission_callback' => function () {
            return current_user_can( 'edit_posts' ) || current_user_can( 'manage_options' );
        },
    ) );
} );

if ( ! function_exists( 'divi_loop_extender_get_acf_children_fields' ) ) {
	function divi_loop_extender_get_acf_children_fields($parentId){
		$fieldsPosts = get_posts([
			'posts_per_page' => -1,
			'post_type' => 'acf-field',
			'post_status' => 'publish',
			'post_parent' => $parentId,
		]);

		$fields = [];

		foreach($fieldsPosts AS $p){
			$field_data = [
				'label' => $p->post_title,
				'value' => $p->post_excerpt,
			];
			$children = divi_loop_extender_get_acf_children_fields($p->ID);
			if($children){
				$field_data['options'] = $children;
			}
			$fields[$p->post_name] = $field_data;
		}

		return $fields;
	}
}

if ( ! function_exists( 'divi_loop_extender_get_acf_fields' ) ) {
	function divi_loop_extender_get_acf_fields($data){

		$response = [
			'none' => [
				'label' => esc_html__('Please select an ACF field', 'divi-loop-extender')
			]
		];

		$groupsPosts = get_posts([
			'posts_per_page' => -1,
			'post_type' => 'acf-field-group',
			'post_status' => 'publish'
		]);

		foreach($groupsPosts as $p){
			$group_data = [
				'label' => $p->post_title,
				'value' => $p->post_name,
				'options' => divi_loop_extender_get_acf_children_fields($p->ID),
				'post_types' => []
			];
			$group_data['taxonomies'] = array();

			//set post types
			$settings = @unserialize($p->post_content) ?: [];
			if(!empty($settings['location'])){
				foreach($settings['location'] AS $group_location){
					$location_post_types = array_values(
						array_map(
							fn($sm) => $sm['value'],
							array_filter($group_location, fn($sf) => $sf['param'] == 'post_type' && $sf['operator'] == '==')
						)
					);
					if($location_post_types){
						$group_data['post_types'] = array_merge($group_data['post_types'], $location_post_types);
					}

					$location_taxonomies = array_values(
						array_map(
							fn($sm) => $sm['value'],
							array_filter(
								$group_location,
								fn($sf) => $sf['param'] === 'taxonomy' && $sf['operator'] === '=='
							)
						)
					);
					if($location_taxonomies){
						$group_data['taxonomies'] = array_merge($group_data['taxonomies'], $location_taxonomies);
					}
				}
			}

			$group_data['post_types'] = array_values(array_unique(array_filter($group_data['post_types'])));
			$group_data['taxonomies'] = array_values(array_unique(array_filter($group_data['taxonomies'])));

			if($group_data['options']){
				$response[$p->post_name] = $group_data;
			}
		}

		uksort($response, function($a, $b){
			if ($a === 'none') return -1;
			if ($b === 'none') return 1;
			return strcmp($a, $b);
		});

		return new WP_REST_Response( $response, 200 );
	}
}

if ( ! function_exists( 'divi_loop_extender_get_product_brands' ) ) {
	function divi_loop_extender_get_product_brands( $data ) {
		$response = array();

		$response['all'] = array(
			'label' => esc_html__( 'All Brands', 'divi-loop-extender' ),
			'value' => 'all',
		);

		$brands = get_terms( array(
			'taxonomy'   => 'product_brand',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		) );

		if ( ! is_wp_error( $brands ) && ! empty( $brands ) ) {
			foreach ( $brands as $brand ) {
				$response[ $brand->term_id ] = array(
					'label' => esc_html( $brand->name ),
					'value' => $brand->term_id,
				);
			}
		}

		return new WP_REST_Response( $response, 200 );
	}
}
