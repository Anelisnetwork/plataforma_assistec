<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function daf_include_related_post_acf_query($post_id, $args, $related_acf_field) {

    $acf_object = get_field_object( $related_acf_field );
    $is_multiple = false;
    $args['meta_query'] = array(
        'relation'  => 'AND'
    );

    if ( !empty( $acf_object ) ) {
        if ( in_array( $acf_object['type'], array('select', 'post_object') ) && ( $acf_object['multiple'] == '1' ) ) {
            $is_multiple = true;
        } else if ( $acf_object['type'] == 'checkbox' || $acf_object['type'] == 'relationship' ) {
            $is_multiple = true;
        } 

        if ( $is_multiple ) {
            $current_acf_values = maybe_unserialize(get_post_meta( $post_id, $acf_object['name'], true ));
            if ( !is_array( $current_acf_values ) ) {
                $current_acf_values = array( $current_acf_values );
            }

            if ( !empty( $current_acf_values ) ) {
                $meta_query = array(
                    'relation'  => 'OR'
                );
                foreach ( $current_acf_values as $cur_val ) {
                    $meta_query[] = array(
                        'key' => $acf_object['name'],
                        'value' => '"' . $cur_val . '"',
                        'compare' => 'LIKE'
                    );
                }
                $args['meta_query'][] = $meta_query;
            }
        } else {
            $current_acf_value = get_post_meta( $post_id, $acf_object['name'], true );
            $args['meta_query'][] = array(
                'key' => $acf_object['name'],
                'value' => $current_acf_value,
            );
        }
    }
    
    
    return $args;
}
