<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

if ( ! function_exists( 'include_tax_query_params' ) ) {

function include_tax_query_params($post_type_choose, $is_main_loop, $args, $cpt_taxonomies) {

    $post_type_categories = array();

    // if post_type_choose is not an array, convert it to an array
    if ( !is_array($post_type_choose) ) {
        $post_type_choose = explode(',', $post_type_choose);
    }

    foreach ( $post_type_choose as $key => $type ) {
        if ( $type != 'post' ) {
            if ( $type == 'product' ) {
              $post_type_categories[] = 'product_cat';
            } else {
              $post_type_categories[] = $type . '_category';
            }
        } else {
            $post_type_categories[] = 'category';
        }
        $post_type_categories[] = $type . '_tag';
    }


    if ( $is_main_loop == 'on' ) {
        foreach ( $_GET as $key => $value ) {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( in_array( $key, $post_type_categories ) ||
                ( in_array( 'post', $post_type_choose ) && $key == 'category') ||
                ( $key == 'category' && !empty( $cpt_taxonomies ) && in_array( 'category', $cpt_taxonomies ) ) ){
                if ( $value != 'all' && $value != '' ) {
                    $val_and_array = explode( '|', $value );
                    if ( is_array( $val_and_array ) && count( $val_and_array ) > 1 ) {
                        $sub_tax_query = array(
                            'relation' => 'AND'
                        );
                        foreach ($val_and_array as $sub_key => $or_value) {
                            $sub_tax_query[] = array(
                                'taxonomy'  => $key,
                                'field'     => 'slug',
                                'terms'     => explode( ',' , $or_value ),
                                'operator' => 'IN'
                            );
                        }
                        $args['tax_query'][] = $sub_tax_query;
                    } else {
                        $args['tax_query'][] = array(
                            'taxonomy'  => $key,
                            'field'     => 'slug',
                            'terms'     => explode( ',' , $value ),
                            'operator' => 'IN'
                        );
                    }

                    $GLOBALS['my_query_filters']['tax_query'] = $post_type_categories;
                }
            }

            if ( !in_array( $key, $post_type_categories ) && !( in_array( 'post', $post_type_choose ) && $key == 'category' ) && !( $key == 'category' && !empty( $cpt_taxonomies ) && in_array( 'category', $cpt_taxonomies ) ) && in_array( $key, $cpt_taxonomies ) ) {
                if ( $value != '' && $value != 'all'){
                    $val_and_array = explode( '|', $value );
                    if ( is_array( $val_and_array ) && count( $val_and_array ) > 1 ) {
                        $sub_tax_query = array(
                            'relation' => 'AND'
                        );
                        foreach ($val_and_array as $sub_key => $or_value) {
                            $sub_tax_query[] = array(
                                'taxonomy'  => $key,
                                'field'     => 'slug',
                                'terms'     => explode( ',' , $or_value ),
                                'operator' => 'IN'
                            );
                        }
                        $args['tax_query'][] = $sub_tax_query;
                    } else {
                        $args['tax_query'][] = array(
                            'taxonomy'  => $key,
                            'field'     => 'slug',
                            'terms'     => explode( ',' , $value ),
                            'operator' => 'IN'
                        );
                    }
                }
            }
        }
    }

    return $args;
 
}

}
