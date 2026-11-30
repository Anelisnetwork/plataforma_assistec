<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function daf_include_wp_query($wp_query, $args, $cpt_taxonomies, $post_type_choose) {

    if ( $wp_query->is_main_query() && $wp_query->is_archive() ){

        if ( !empty( $wp_query->query['author_name'] ) ){
            $args['author_name'] = $wp_query->query['author_name'];
        }

        if ( !empty( $wp_query->query_vars['cat'] ) ){
            $args['cat'] = $wp_query->query_vars['cat'];
        }

        if ( !empty( $wp_query->query_vars['category'] ) ){
            $args['category'] = $wp_query->query_vars['category'];
        }

        if ( !empty( $wp_query->query_vars['category_name'] ) ){
            $args['category_name'] = $wp_query->query_vars['category_name'];
        }

        if ( !empty( $wp_query->query_vars['tag'] ) ){
            $args['tag'] = $wp_query->query_vars['tag'];
        }

        if ( !empty( $wp_query->query_vars['year'] ) ){
            $args['year'] = $wp_query->query_vars['year'];
        }

        if ( !empty( $wp_query->query_vars['monthnum'] ) ){
            $args['monthnum'] = $wp_query->query_vars['monthnum'];
        }
        
        if ( !empty( $wp_query->query_vars['day'] ) ){
            $args['day'] = $wp_query->query_vars['day'];
        }

        foreach( $post_type_choose as $key => $type ) {
            if ( !empty( $wp_query->query_vars[$type . '_tag'] ) ){

                $cat_key = $type . '_tag';
                $cus_tag_show = $wp_query->query_vars[$type . '_tag'];
                $args['tax_query'][] = array(
                    'taxonomy'  => $cat_key,
                    'field'     => 'slug',
                    'terms'     => $cus_tag_show,
                    'operator' => 'IN'
                );
            }

            if ( !empty( $wp_query->query_vars[$type . '_category'] ) ){

                $cat_key = $type . '_category';
                $cus_tag_show = $wp_query->query_vars[$type . '_category'];

                if ($cus_tag_show != "all"){

                    $val_and_array = explode( '|', $cus_tag_show );
                    if ( is_array( $val_and_array ) && count( $val_and_array ) > 1 ) {
                        $sub_tax_query = array(
                            'relation' => 'AND'
                        );
                        foreach ($val_and_array as $key => $or_value) {
                            $sub_tax_query[] = array(
                                'taxonomy'  => $cat_key,
                                'field'     => 'slug',
                                'terms'     => explode( ',' , $or_value ),
                                'operator' => 'IN'
                            );
                        }
                        $args['tax_query'][] = $sub_tax_query;
                    } else {
                        $args['tax_query'][] = array(
                            'taxonomy'  => $cat_key,
                            'field'     => 'slug',
                            'terms'     => explode( ',' , $cus_tag_show ),
                            'operator' => 'IN'
                        );
                    }
                }
            }
          }
    }

    return $args;

}
