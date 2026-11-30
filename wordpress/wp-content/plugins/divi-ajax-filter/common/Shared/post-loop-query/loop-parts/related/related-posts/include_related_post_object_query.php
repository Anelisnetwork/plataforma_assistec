<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function include_related_post_object_query($post, $args, $related_exclude_cats, $related_exclude_tags, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $cpt) {

    $post_objects = get_field_object($acf_name_related);
    if(!empty($post_objects)){
        // If post type is "post"
        if ($cpt == 'post') {
            $post_type_in_acf = false;
            foreach ( $post_type_choose as $key => $type ) {
                if ( isset( $post_objects['post_type'] ) && in_array( $type, $post_objects['post_type'] ) ) {
                    $post_type_in_acf = true;
                    break;
                }
            }
        } else {
            // If all other posts so not blog
            if ( isset( $post_objects['parent'] ) && !empty( $post_objects['parent'] ) ) {
                $parent_obj = get_post( $post_objects['parent'] );
                $parent_acf_obj = get_field_object( $parent_obj->post_name );
                if ( $parent_obj->post_type == 'acf-field' && isset($parent_acf_obj['type']) && $parent_acf_obj['type'] == 'repeater')  {
                    $post_objects = get_sub_field_object($acf_name_related);
                }
            }

            $post_type_in_acf = false;
            foreach ( $post_type_choose as $key => $type ) {
                if ( isset( $post_objects['post_type'] ) && in_array( $type, $post_objects['post_type'] ) ) {
                    $post_type_in_acf = true;
                    break;
                }
            }
        }

        $meta_query = array();

        if ( ($post_objects['type'] == 'post_object' || $post_objects['type'] == 'relationship') && !$post_type_in_acf ){

            $linked_post_id = "";

            if ( ( isset($post_objects['multiple']) && ( $post_objects['multiple'] == true || $post_objects['multiple'] == 1 ) ) || $post_objects['type'] == 'relationship' ) {

                $get_value_arrs = $post_objects['value'];

                if ($specific_post_objects == 'on' && $cpt == 'post') {
                    $posts_in_array = array();
                    foreach ($get_value_arrs as $get_value_arr) {
                        if ( $post_objects['return_format'] == 'object' ) {
                            $posts_in_array[] = $get_value_arr->ID;
                        } else {
                            $posts_in_array[] = $get_value_arr;
                        }
                    }

                    if (!$posts_in_array) {
                        $args['post__in'] = array( -1 );
                    } else {
                        $args['post__in'] = $posts_in_array;
                    }

                } else {
                    if ( !empty( $get_value_arrs ) ) {
                    $meta_query = array(
                        'relation' => 'OR'
                    );

                    foreach ($get_value_arrs as $get_value_arr) {

                        if ( $post_objects['return_format'] == 'object' ) {
                            $meta_query[] = array(
                                'key' => $post_objects['name'],
                                'value' => '"' . $get_value_arr->ID . '"',
                                'compare' => 'LIKE'
                            );
                        } else {
                            $meta_query[] = array(
                                'key' => $post_objects['name'],
                                'value' => '"' . $get_value_arr . '"',
                                'compare' => 'LIKE'
                            );
                        }
                    }
                } else {
                    $args['post__in'] = array( -1 );
                }
                }

            } else {

                $get_value = $post_objects['value'];

                if ( $post_objects['return_format'] == 'object' ) {
                    $linked_post_id = $get_value->ID;	
                } else {
                    $linked_post_id = $get_value;
                }                                        

                if ($specific_post_objects == 'on' && $cpt == 'post') {
                    if (!$linked_post_id) {
                        $args['post__in'] = array( -1 );
                    } else {
                        $args['post__in'] = $linked_post_id;
                    }
                } else {
                    if ($cpt == 'post') {
                        $meta_query[] = array(
                            'key' => $post_objects['name'],
                            'value' =>  $linked_post_id,
                            'compare' => 'LIKE'
                        );
                    } else {
                        $meta_query[] = array(
                            'key' => $post_objects['name'],
                            'value' =>  $linked_post_id
                        );
                    }
                }
            }

            if ( !empty($meta_query) ) {
                $args['meta_query'][] = $meta_query;
            }

        } else if ( ($post_objects['type'] == 'post_object' || $post_objects['type'] == 'relationship') && $post_type_in_acf ) {

            // Case No 2:
            $related_post_ids = array();
            if ( $post_objects['return_format'] == 'object' ) {
                if ( !empty( $post_objects['value'] ) ) {
                    if ( is_array( $post_objects['value'] ) ) {
                        foreach ( $post_objects['value'] as $post_ind => $post_obj ) {
                            $related_post_ids[] = $post_obj->ID;
                        }
                    } else {
                        $related_post_ids[] = $post_objects['value']->ID;
                    }                                          
                }
            } else if ( $post_objects['return_format'] == 'id' ) {
                $related_post_ids = is_array( $post_objects['value'] ) ? $post_objects['value']: array($post_objects['value']);
            }

            if (!$related_post_ids) {
                $args['post__in'] = array( -1 );
            } else {
                $args['post__in'] = $related_post_ids;
            }
            
        }
    }
    return $args;
}