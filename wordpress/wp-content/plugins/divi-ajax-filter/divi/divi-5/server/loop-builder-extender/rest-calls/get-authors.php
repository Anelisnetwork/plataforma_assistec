<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'divi-loop-extender/v1', '/get-authors', array(
		'methods' => 'GET',
		'callback' => 'divi_loop_extender_get_authors',
		// This endpoint is only used in the Visual Builder for populating author dropdowns.
		// Requires edit_posts capability (editors and above).
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' ) || current_user_can( 'manage_options' );
		},
	) );
} );

if ( ! function_exists( 'divi_loop_extender_get_authors' ) ) {
	function divi_loop_extender_get_authors( $data ) {
		$authors = array();
		
		$authors['none'] = array(
			'label' => esc_html__( 'All Authors', 'divi-loop-extender' ),
			'value' => 'none'
		);

		$users = get_users( array(
			'who' => 'authors',
			'orderby' => 'display_name',
			'order' => 'ASC',
			'fields' => array( 'ID', 'display_name' )
		) );

		foreach ( $users as $user ) {
			$authors[ $user->ID ] = array(
				'label' => esc_html( $user->display_name ),
				'value' => $user->ID
			);
		}

		return new WP_REST_Response( $authors, 200 );
	}
}
