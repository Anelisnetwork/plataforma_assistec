<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

// Bundled copies load this file from different paths; require_once does not dedupe across paths.
if ( ! function_exists( 'divi_ajax_filter_get_acf_tables' ) ) {

	// create rest end point to get the post title from the first post
	add_action( 'rest_api_init', function () {
		register_rest_route( 'divi-ajax-filter/v1', '/get-acf-tables', array(
			'methods' => 'GET',
			'callback' => 'divi_ajax_filter_get_acf_tables',
			// This endpoint is only used in the Visual Builder for populating ACF table dropdowns.
			// Requires edit_posts capability (editors and above).
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' ) || current_user_can( 'manage_options' );
			},
		) );
	} );

	function divi_ajax_filter_get_acf_tables( $data ) {
		$acf_custom_database = array();
		if ( function_exists( 'acf_get_field_groups' ) ) {
			$acf_custom_database = [
				'none' => [
					'label' => esc_html__( 'Please select an ACF Database', 'divi-machine' ),
				],
			];

			$field_groups = acf_get_field_groups();
			foreach ( $field_groups as $group ) {
				$acf_ct_enable = $group['acf_ct_enable'] ?? false;
				if ( $acf_ct_enable ) {
					$acf_custom_database[ $group['acf_ct_table_name'] ] = array(
						'label' => $group['acf_ct_table_name'],
						'value' => $group['acf_ct_table_name'],
					);
				}
			}
		}
		uksort(
			$acf_custom_database,
			function ( $a, $b ) {
				if ( $a === 'none' ) {
					return -1;
				}
				if ( $b === 'none' ) {
					return 1;
				}
				return strcmp( $a, $b );
			}
		);

		return new WP_REST_Response( $acf_custom_database, 200 );
	}
}
