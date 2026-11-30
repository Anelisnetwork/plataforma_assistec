<?php
/**
 * Helpers for serializing the main query into data-filter-var (load more / filter REST).
 *
 * @package Divi_Ajax_Filter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'daf_merge_constraining_query_vars_for_filter' ) ) {
	/**
	 * Merge live WP_Query constraints into the array encoded as data-filter-var so REST can rebuild
	 * the same post pool (post__in, post__not_in, parent constraints) when query_vars alone omit them.
	 *
	 * @param array    $wp_query_var Query vars destined for data-filter-var JSON.
	 * @param WP_Query $wp_query     The query that produced the loop (main or custom loop query).
	 * @return array
	 */
	function daf_merge_constraining_query_vars_for_filter( $wp_query_var, $wp_query ) {
		if ( ! ( $wp_query instanceof WP_Query ) || ! is_array( $wp_query_var ) ) {
			return $wp_query_var;
		}

		$list_keys = array( 'post__in', 'post__not_in', 'post_parent__in', 'post_parent__not_in' );
		foreach ( $list_keys as $key ) {
			$val = $wp_query->get( $key );
			if ( ! is_array( $val ) || empty( $val ) ) {
				continue;
			}
			$clean = array_values( array_filter( array_map( 'absint', $val ) ) );
			if ( ! empty( $clean ) ) {
				$wp_query_var[ $key ] = $clean;
			}
		}

		$post_parent = $wp_query->get( 'post_parent' );
		if ( $post_parent !== '' && $post_parent !== null && is_numeric( $post_parent ) ) {
			$wp_query_var['post_parent'] = absint( $post_parent );
		}

		return $wp_query_var;
	}
}
