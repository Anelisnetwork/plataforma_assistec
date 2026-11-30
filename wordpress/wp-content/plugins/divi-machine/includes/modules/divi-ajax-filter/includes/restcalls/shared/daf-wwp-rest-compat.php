<?php
/**
 * WooCommerce Wholesale Prices (WWP) — REST compatibility for Divi Ajax Filter.
 *
 * WWP treats only certain REST routes as “wholesale endpoints” and may require a
 * wholesale_role hint. Our filter/loadmore/count/sub_category routes render HTML via
 * PHP; this file ensures WWP’s wholesale context matches the logged-in user during those requests.
 *
 * @package Divi_Ajax_Filter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'daf_get_current_user_wholesale_role_slug' ) ) {
	/**
	 * Active wholesale role slug for the current user (WWP), or empty string.
	 *
	 * @return string
	 */
	function daf_get_current_user_wholesale_role_slug() {
		if ( ! class_exists( 'WWP_Wholesale_Roles' ) ) {
			return '';
		}
		$wwp_roles = WWP_Wholesale_Roles::getInstance();
		if ( ! is_object( $wwp_roles ) || ! method_exists( $wwp_roles, 'getUserWholesaleRole' ) ) {
			return '';
		}
		$user_roles = $wwp_roles->getUserWholesaleRole();
		if ( empty( $user_roles ) || ! is_array( $user_roles ) ) {
			return '';
		}
		$first = isset( $user_roles[0] ) ? $user_roles[0] : '';
		if ( ! is_string( $first ) || '' === $first ) {
			return '';
		}
		return sanitize_key( $first );
	}
}

if ( ! function_exists( 'daf_wwp_rest_is_daf_route' ) ) {
	/**
	 * Whether the REST route is one of Divi Ajax Filter’s public product loop endpoints.
	 *
	 * @param string $route Route from WP_REST_Request::get_route().
	 * @return bool
	 */
	function daf_wwp_rest_is_daf_route( $route ) {
		if ( ! is_string( $route ) || '' === $route ) {
			return false;
		}
		return (bool) preg_match( '#/[a-z0-9_-]+/v1/(filter|loadmore|get_count|sub_category)$#', $route );
	}
}

if ( ! function_exists( 'daf_wwp_filter_is_wholesale_endpoint' ) ) {
	/**
	 * Tell WWP to treat DAF REST loop endpoints as wholesale-aware (see wwp_is_wholesale_endpoint).
	 *
	 * @param bool             $is_wholesale Previous value.
	 * @param WP_REST_Request  $request      Request object.
	 * @return bool
	 */
	function daf_wwp_filter_is_wholesale_endpoint( $is_wholesale, $request ) {
		if ( $is_wholesale ) {
			return true;
		}
		if ( ! $request instanceof WP_REST_Request ) {
			return $is_wholesale;
		}
		if ( daf_wwp_rest_is_daf_route( $request->get_route() ) ) {
			return true;
		}
		return $is_wholesale;
	}
	add_filter( 'wwp_is_wholesale_endpoint', 'daf_wwp_filter_is_wholesale_endpoint', 10, 2 );
}

if ( ! function_exists( 'daf_rest_bootstrap_wwp_wholesale_context' ) ) {
	/**
	 * Set wholesale_role on the REST request from the current user (do not trust client role for pricing).
	 *
	 * @param WP_REST_Request $request Request.
	 */
	function daf_rest_bootstrap_wwp_wholesale_context( WP_REST_Request $request ) {
		if ( ! class_exists( 'WWP_Wholesale_Roles' ) ) {
			return;
		}
		$role = daf_get_current_user_wholesale_role_slug();
		if ( '' === $role ) {
			return;
		}
		$request->set_param( 'wholesale_role', $role );
	}
}
