<?php
// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

require_once dirname( __DIR__ ) . '/daf-field-compat.php';

if ( ! function_exists( 'include_linked_post_query' ) ) {

function include_linked_post_query(
    $acf_linked_acf,
    $current_post_type,
    $args,
    $include_cats,
    $post_type_choose,
    $cpt_taxonomies,
    $acf_name,
    $acf_value,
    $show_current_post,
    $post,
    $post_id
) {

    $acf_linked_acf_get = daf_loop_get_sub_field_object( $acf_linked_acf );
    if ( ! is_array( $acf_linked_acf_get ) ) {
        $acf_linked_acf_get = daf_loop_get_field_object( $acf_linked_acf );
    }
    if ( empty( $acf_linked_acf_get ) || ! is_array( $acf_linked_acf_get ) ) {
        return $args;
    }

    // Normalise CURRENT post type (the one we are "on")
    if ( empty( $current_post_type ) ) {
        $current_post_type = get_post_type( $post_id ?: ( isset( $post->ID ) ? $post->ID : 0 ) );
    }
    $curr_types = is_array( $current_post_type ) ? $current_post_type : array( $current_post_type );
    $curr_types = array_values( array_filter( array_map(
        static function ( $t ) { return is_string( $t ) ? strtolower( trim( $t ) ) : ''; },
        $curr_types
    ), static function ( $t ) { return $t !== '' && post_type_exists( $t ); } ) );

    //Normalise ACF post type (the one(s) allowed by the ACF field)
    $pt_choose = is_array( $post_type_choose ) ? $post_type_choose : array( $post_type_choose );
    $pt_choose = array_values( array_unique( array_filter( array_map(
        static function ( $t ) { return is_string( $t ) ? strtolower( trim( $t ) ) : ''; },
        $pt_choose
    ), static function ( $t ) { return $t !== '' && post_type_exists( $t ); } ) ) );
    if ( empty( $pt_choose ) ) { $pt_choose = array( 'post' ); }
    $args['post_type'] = $pt_choose;

    // ACF post types (allowed)
    $acf_post_types = isset( $acf_linked_acf_get['post_type'] ) ? (array) $acf_linked_acf_get['post_type'] : array();
    $acf_post_types = array_values( array_filter( array_map(
        static function ( $t ) { return is_string( $t ) ? strtolower( trim( $t ) ) : ''; },
        $acf_post_types
    ), static function ( $t ) { return $t !== '' && post_type_exists( $t ); } ) );
    $acf_accepts_any = empty( $acf_post_types );

    // Does current post type match ACF-allowed types?
    $matches_current = $acf_accepts_any ? true : ( count( array_intersect( $curr_types, $acf_post_types ) ) > 0 );

    // Handle ACF post object / relationship field
    if ( ! empty( $acf_linked_acf_get ) && ( $acf_linked_acf_get['type'] === 'post_object' || $acf_linked_acf_get['type'] === 'relationship' ) ) {

        if ( $matches_current ) {
            // Reverse lookup: find posts that link TO the current post
            $args['post_type'] = get_post_types( array( 'public' => true ), 'names' );
            
            if ( ( ! empty( $acf_linked_acf_get['multiple'] ) && $acf_linked_acf_get['multiple'] ) || $acf_linked_acf_get['type'] === 'relationship' ) {
                // Multiple values (array of IDs or objects)
                $args['meta_query'] = array(
                    array(
                        'key'     => $acf_linked_acf_get['name'],
                        'value'   => '"' . (int) $post_id . '"',
                        'compare' => 'LIKE',
                    ),
                );
            } else {
                // Single value (ID)
                $args['meta_query'] = array(
                    array(
                        'key'   => $acf_linked_acf_get['name'],
                        'value' => (int) $post_id,
                    ),
                );
            }
        } else {
            // Not current post type → ensure we only get posts of the types allowed by ACF
            // (and that the current post type is one of those allowed by ACF)
            $post_type_in_acf = $acf_accepts_any
                ? ! empty( $pt_choose )
                : ( count( array_intersect( $pt_choose, $acf_post_types ) ) > 0 );

            if ( $post_type_in_acf ) {
                $linked_post_ids = array();

                if ( $acf_linked_acf_get['return_format'] === 'object' ) {
                    if ( ! empty( $acf_linked_acf_get['value'] ) ) {
                        if ( is_array( $acf_linked_acf_get['value'] ) ) {
                            foreach ( $acf_linked_acf_get['value'] as $linked_post ) {
                                if ( is_object( $linked_post ) && isset( $linked_post->ID ) ) {
                                    $linked_post_ids[] = (int) $linked_post->ID;
                                }
                            }
                        } elseif ( is_object( $acf_linked_acf_get['value'] ) && isset( $acf_linked_acf_get['value']->ID ) ) {
                            $linked_post_ids[] = (int) $acf_linked_acf_get['value']->ID;
                        }
                    }
                } else {
                    // return_format = 'id'
                    if ( isset( $acf_linked_acf_get['value'] ) ) {
                        $linked_posts    = $acf_linked_acf_get['value'];
                        $linked_post_ids = is_array( $linked_posts ) ? array_map( 'intval', $linked_posts ) : array( (int) $linked_posts );
                    }
                }

                if ( empty( $linked_post_ids ) ) {
                    $linked_post_ids = array( -1 ); // ensure no results
                }

                $args['post__in'] = $linked_post_ids;
            }
        }

    } elseif ( ! empty( $acf_linked_acf_get ) && $acf_linked_acf_get['type'] === 'taxonomy' ) {
        // ACF taxonomy field → build tax_query
        $args['tax_query'] = array(
            array(
                'taxonomy' => $acf_linked_acf_get['taxonomy'],
                'field'    => 'term_id',
                'terms'    => (array) $acf_linked_acf_get['value'],
                'operator' => 'IN',
            ),
        );
    }

    // Ensure tax_query scaffold exists
    if ( empty( $args['tax_query'] ) || ! is_array( $args['tax_query'] ) ) {
        $args['tax_query'] = array();
    }
    if ( ! isset( $args['tax_query']['relation'] ) ) {
        $args['tax_query']['relation'] = 'AND';
    }

    // Include categories (OR across selected post types)
    if ( ! empty( $include_cats ) ) {
        $include_cats_arr = is_array( $include_cats ) ? $include_cats : explode( ',', $include_cats );
        $include_cats_arr = array_values( array_filter( array_map( 'trim', $include_cats_arr ), static function( $s ) { return $s !== ''; } ) );

        $tax_query_or = array( 'relation' => 'OR' );

        foreach ( $pt_choose as $post_type ) {
            if ( $post_type === 'post' ) {
                $tax_query_or[] = array(
                    'taxonomy' => 'category',
                    'field'    => 'slug',
                    'terms'    => $include_cats_arr,
                    'operator' => 'IN',
                );
            } else {
                $cat_key = $post_type . '_category';
                if ( $cat_key === 'product_category' ) {
                    $cat_key = 'product_cat';
                }

                if ( ! empty( $cpt_taxonomies ) && in_array( $cat_key, $cpt_taxonomies, true ) ) {
                    $tax_query_or[] = array(
                        'taxonomy' => $cat_key,
                        'field'    => 'slug',
                        'terms'    => $include_cats_arr,
                        'operator' => 'IN',
                    );
                } elseif ( ! empty( $cpt_taxonomies ) && in_array( 'category', $cpt_taxonomies, true ) ) {
                    $tax_query_or[] = array(
                        'taxonomy' => 'category',
                        'field'    => 'slug',
                        'terms'    => $include_cats_arr,
                        'operator' => 'IN',
                    );
                }
            }
        }

        if ( count( $tax_query_or ) > 1 ) {
            $args['tax_query'][] = $tax_query_or; // add the OR group
        }
    }

    // Extra ACF name/value filter
    if ( $acf_name !== 'none' ) {
        if ( $acf_value !== '' ) {
            $args['meta_query'] = apply_filters(
                'daf_al_post_include_acf_value_meta_query_full',
                isset( $args['meta_query'] ) ? $args['meta_query'] : array(),
                $acf_name,
                $acf_value
            );
        } else {
            if ( ! empty( $acf_name ) ) {
                $args['meta_query'] = apply_filters(
                    'daf_al_post_include_acf_empty_value_meta_query',
                    isset( $args['meta_query'] ) ? $args['meta_query'] : array(),
                    $acf_name
                );
            }
        }
    }

    // Exclude current post
    if ( $show_current_post === 'off' && ! empty( $post ) ) {
        $args['post__not_in'] = array( (int) $post->ID );

        if ( ! empty( $args['post__in'] ) ) {
            // ensure we don't exclude everything
            $result = array_intersect( $args['post__in'], $args['post__not_in'] );
            if ( ! empty( $result ) ) {
                $args['post__in'] = array_values( array_diff( $args['post__in'], $result ) );
                if ( empty( $args['post__in'] ) ) {
                    $args['post__in'] = array( 0 );
                }
            }
        }
    }

    return $args;
}

}

