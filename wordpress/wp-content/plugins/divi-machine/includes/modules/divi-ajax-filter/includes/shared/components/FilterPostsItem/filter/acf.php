<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$acf_name = $acfSettings["name"]["desktop"]["value"] ?? 'none';
$true_text = $acfSettings["trueText"]["desktop"]["value"] ?? 'Yes';
$false_text = $acfSettings["falseText"]["desktop"]["value"] ?? 'No';

$dmach_ffo = dirname( __DIR__, 4 ) . '/dmach-filter-posts-item-helpers.php';
if ( is_readable( $dmach_ffo ) ) {
    require_once $dmach_ffo;
}

if ( function_exists( 'dmach_filter_get_field_object_for_ui' ) ) {
    $acf_get = dmach_filter_get_field_object_for_ui( $acf_name );
} elseif ( function_exists( 'get_field_object' ) ) {
    $acf_get = get_field_object( $acf_name );
} else {
    $acf_get = null;
}
if ( ! is_array( $acf_get ) ) {
	printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( 'Error: Please select a valid custom field.', 'divi-machine' ) );
	return;
}
    $acf_type = isset( $acf_get['type'] ) ? $acf_get['type'] : '';
    $placeholder_value = '';
    $select_name = '';
    $select_id = '';
    $filtertype = '';

    if ( 'true_false' === $acf_type || 'switch' === $acf_type ) {
        $acf_get['choices'] = array(
            '1' => $true_text ? esc_html( $true_text ) : __( 'True', 'divi-machine' ),
            '0' => $false_text ? esc_html( $false_text ) : __( 'False', 'divi-machine' ),
        );
    }

    $acf_name = $acf_get['name'];
    $cat_key = $acf_get['name'];
    $parent_object = isset( $acf_get['parent'] ) ? get_post( $acf_get['parent'] ) : null;
                    
    if ( $parent_object instanceof WP_Post && $parent_object->post_type == 'acf-field' ) {
        $acf_parent = get_field_object( $parent_object->post_name );
        if ( is_array( $acf_parent ) && isset( $acf_parent['type'] ) && $acf_parent['type'] == 'group' ) {
            $acf_name = $acf_parent['name'] . '_' . $acf_get['name'];
        } else if ( is_array( $acf_parent ) && isset( $acf_parent['type'] ) && $acf_parent['type'] == 'repeater' ) {
            $radio_show_empty = 'on';
            $radio_show_count = 'off';
        }
    }

    $queryvar = get_query_var($acf_name) ?  get_query_var($acf_name)  : ( !empty( $_GET[$acf_name] )?  stripcslashes(urldecode(sanitize_text_field(wp_unslash($_GET[$acf_name]))))  : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    $selected_vals = preg_split('/(,|\|)/', $queryvar);

    if ($custom_label !== '') {
      $custom_label_final = $custom_label;
    } else {
      $custom_label_final = $acf_get['label'];
    }

    if ( !empty( $acf_get['choices' ] ) ) {
        if ( $taxonomy_order == 'name' || $taxonomy_order == 'numeric' ) {
            uksort( $acf_get['choices'], 'strnatcmp' );
        }
    }

    $need_categorizing = false;

    if ( $acf_type == 'post_object' && empty( $acf_get['choices'] ) ) {
        $acf_post_type = $acf_get['post_type'];
        $selected_taxonomy = $acf_get['taxonomy'];
        $base_args = array( 
            'post_type'     => $acf_post_type,
            'numberposts'   => -1,
            'tax_query'     => array(
                'relation' => 'OR' 
            ),
        );

        if ( $selected_taxonomy != "" && is_array( $selected_taxonomy ) ) {
            foreach ( $selected_taxonomy as $tax_string ) {
                list($tax_key , $tax_val ) = explode( ':', $tax_string );
                $base_args['tax_query'][] = array(
                    'taxonomy' => $tax_key,
                    'field' => 'slug',
                    'terms' => $tax_val,
                    'operator' => 'IN'
                );
            }
        }

        if ( $taxonomy_order == 'id' ) {
            $base_args['orderby'] = 'ID';
        } else if ( $taxonomy_order == 'name' || $taxonomy_order == 'numeric' ) {
            $base_args['orderby'] = 'title';
        } else {
            $base_args['orderby'] = 'menu_order';
        }

        $base_args['order'] = 'ASC';
        $acf_get['choices'] = array();

        if ( $categorizing_post_object == 'on' && $categorizing_taxonomy != 'none' ) {
            $acf_post_types = $acf_get['post_type'];
            if ( !is_array( $acf_post_types ) ) {
                $acf_post_types = array( $acf_get['post_type'] );
            }

            foreach ( $acf_post_types as $key => $acf_p_type ) {
                $post_taxonomies = get_object_taxonomies( $acf_p_type );

                if ( in_array( $categorizing_taxonomy, $post_taxonomies ) ) {
                    $need_categorizing = true;
                    break;
                }
            }
        }

        if ( $need_categorizing ) {
            $categorizing_terms = get_terms( array(
                'taxonomy'   => $categorizing_taxonomy,
                'hide_empty' => true,
                'parent'     => 0
            ) );

            if ( !empty( $categorizing_terms ) ) {
                foreach ( $categorizing_terms as $c_term ) {
                    $acf_args = $base_args;
                    $acf_args['tax_query'][] = array(
                        'taxonomy' => $categorizing_taxonomy,
                        'field' => 'slug',
                        'terms' => $c_term->slug,
                        'operator' => 'IN'
                    );
                    
                    $post_result = get_posts( $acf_args );
                    if ( !empty( $post_result ) ) {
                        foreach ( $post_result as $post_obj ) {
                            if ( !empty ( $exclude_option_array ) && in_array( $post_obj->ID, $exclude_option_array ) ) {
                                continue;
                            }

                            if ( !empty( $include_option_array ) && !in_array( $post_obj->ID, $include_option_array ) ) {
                                continue;
                            }

                            $acf_get['choices'][ $c_term->slug . '_' . $post_obj->ID ] = array(
                                'term_slug'     => $c_term->slug,
                                'term_name'     => $c_term->name,
                                'post_id'       => $post_obj->ID,
                                'post_title'    => $post_obj->post_title
                            );
                        }
                    }
                }
            }

        } else {

            $post_result = get_posts( $base_args );
            if ( !empty( $post_result ) ) {
                foreach ( $post_result as $post_obj ) {
                    $acf_get['choices'][ $post_obj->ID ] = $post_obj->post_title;
                }
            }
        }
    }

    do_action( 'wpml_register_single_string', 'divi-machine', 'ACF Filter Label - ' . $acf_get['name'], $custom_label_final );
    if (!isset($restapi) || $restapi==false) {
    ?>
    <div class="et_pb_contact">
        <?php
        }
        $current_categorizing_terms = array(); 

        if ( !empty( $acf_get['choices'] ) ) {
            if ( !$need_categorizing ) {
              // For ACF fields, check against values (not keys) since include/exclude options come as slugs/values
              $acf_values = array_values( $acf_get['choices'] );
              if ( $acf_type == 'post_object' ) {
                  // For post_object, values are post titles, but we also need to check post slugs/IDs
                  $acf_keys = array_keys( $acf_get['choices'] );
                  $acf_values_to_check = array();
                  foreach ( $acf_get['choices'] as $key => $value ) {
                      if ( is_numeric( $key ) ) {
                          $post_slug = get_post_field( 'post_name', $key );
                          if ( $post_slug ) {
                              $acf_values_to_check[] = $post_slug;
                          }
                          $acf_values_to_check[] = $key; // Also check post ID
                      }
                      $acf_values_to_check[] = $value; // Post title
                  }
                  $acf_values = $acf_values_to_check;
              }
              
              if ( !empty ( $exclude_option_array ) ) {
                  $acf_values = array_diff( $acf_values, $exclude_option_array );

                      if ( empty( $acf_values ) && $hide_module_for_empty == 'on' && $acf_filter_type != 'number_range' ) {
                          // Don't hide range filters - they don't have discrete options to count
                          add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
                      }
              }

              if ( !empty( $include_option_array ) ) {
                  $acf_values = array_intersect( $acf_values, $include_option_array);

                  if ( empty( $acf_values ) && $hide_module_for_empty == 'on' && $acf_filter_type != 'number_range' ) {
                      // Don't hide range filters - they don't have discrete options to count
                      add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
                  }
              }
            }
        } else {
            if ( $hide_module_for_empty == 'on' && $acf_filter_type != 'number_range' ) {
                // Don't hide range filters - they don't have discrete options to count
                add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
            }
        }

        if ($acf_filter_type == "select") {

            if ( $acf_type == "checkbox" || ( $acf_type == "select" && $acf_get['multiple'] == '1' ) || ( $acf_type == "post_object" && $acf_get['multiple'] == '1' ) ){
                $data_type = 'checkbox';
            }

            if (isset($acf_get['multiple']) && $acf_get['multiple'] == '1') {
              $select_multiple = 'multiple';
            } else {
              $select_multiple = '';
            }

            if ($acf_type == "select" || $acf_type == "checkbox" || $acf_type == 'true_false' || $acf_type == 'radio' || $acf_type == 'post_object' ) {

                if ($acf_type == "select" || $acf_type == 'true_false' || $acf_type == 'post_object' ) {
                  $acf_type_filter = "acfselect";
                } else {
                  if ($radio_select == "checkbox") {
                    $acf_type_filter = "divi-checkboxmulti";
                  } else {
                    $acf_type_filter = "divi-checkboxsingle";
                  }
                }

                $data_type = 'select';

                $select_name = "categories";
                $filter_option = $acf_name;
                $placeholder_value = (count( $selected_vals) == 1 && $selected_vals[0] == '')?'selected':'';
                $filter_name = $acf_get['key'];
                $select_id = $acf_get['name'];
                // Match Divi 4 SearchPostsItem: data-filtertype must be acfselect + mulitple (legacy typo) so REST/filter_ajax use the serialized multi-select path.
                $filtertype = $acf_type_filter;
                if ( isset( $acf_get['multiple'] ) && '1' === (string) $acf_get['multiple'] ) {
                    if ( $acf_type === 'select' || $acf_type === 'true_false' || $acf_type === 'post_object' ) {
                        $filtertype = $acf_type_filter . 'mulitple';
                    }
                }

                $select_options = array();
                
                if ( !empty( $acf_get['choices'] ) ) {
                    foreach($acf_get['choices'] as $key => $value) {
                        $prefix = '';
                        if ( !$need_categorizing ) {
                            // For ACF fields, check against value (slug/name) instead of key
                            $should_exclude = false;
                            if ( !empty($exclude_option_array) ) {
                                if ( in_array( $value, $exclude_option_array ) || in_array( $key, $exclude_option_array ) ) {
                                    $should_exclude = true;
                                }
                                // For post_object, also check post slug
                                if ( $acf_type == 'post_object' && is_numeric( $key ) ) {
                                    $post_slug = get_post_field( 'post_name', $key );
                                    if ( $post_slug && in_array( $post_slug, $exclude_option_array ) ) {
                                        $should_exclude = true;
                                    }
                                }
                            }
                            
                            $should_include = true;
                            if ( !empty($include_option_array) ) {
                                if ( !in_array( $value, $include_option_array ) && !in_array( $key, $include_option_array ) ) {
                                    // For post_object, also check post slug
                                    if ( $acf_type == 'post_object' && is_numeric( $key ) ) {
                                        $post_slug = get_post_field( 'post_name', $key );
                                        if ( !$post_slug || !in_array( $post_slug, $include_option_array ) ) {
                                            $should_include = false;
                                        }
                                    } else {
                                        $should_include = false;
                                    }
                                }
                            }
                            
                            if ( $should_exclude || !$should_include ) {
                                continue;
                            }
                            
                            $selected = (!(count($selected_vals) == 1 && $selected_vals[0] == '') && in_array($key, $selected_vals)) ? 'selected' : '';
                            $select_options[] = array(
                                'value' => $key,
                                'name' => $value,
                                'selected' => $selected,
                                'id' => $key,
                                'data_parent' => '',
                                'prefix' => $prefix
                            );
                        } else {
                            // For categorized post_object fields, check against post_slug, term_slug, post_id, or post_title
                            $post_slug = isset($value['post_slug']) ? $value['post_slug'] : get_post_field('post_name', $value['post_id']);
                            $term_slug = isset($value['term_slug']) ? $value['term_slug'] : '';
                            $combined_key = $key; // This is term_slug_post_id format
                            
                            $should_exclude = false;
                            if ( !empty($exclude_option_array) ) {
                                if ( in_array($post_slug, $exclude_option_array) || 
                                     in_array($term_slug, $exclude_option_array) ||
                                     in_array($combined_key, $exclude_option_array) ||
                                     in_array($value['post_id'], $exclude_option_array) ||
                                     in_array($value['post_title'], $exclude_option_array) ) {
                                    $should_exclude = true;
                                }
                            }
                            
                            $should_include = true;
                            if ( !empty($include_option_array) ) {
                                if ( !in_array($post_slug, $include_option_array) && 
                                     !in_array($term_slug, $include_option_array) &&
                                     !in_array($combined_key, $include_option_array) &&
                                     !in_array($value['post_id'], $include_option_array) &&
                                     !in_array($value['post_title'], $include_option_array) ) {
                                    $should_include = false;
                                }
                            }
                            
                            if ( $should_exclude || !$should_include ) {
                                continue;
                            }
                            
                            if ( isset($value['term_slug']) && !in_array($value['term_slug'], $current_categorizing_terms) ) {
                                if ( !empty($current_categorizing_terms) ) {
                                    $select_options[] = array(
                                        'type' => 'optgroup_end'
                                    );
                                }
                                $current_categorizing_terms[] = $value['term_slug'];
                                $select_options[] = array(
                                    'type' => 'optgroup_start',
                                    'label' => $value['term_name']
                                );
                            }
                            $selected = (!(count($selected_vals) == 1 && $selected_vals[0] == '') && in_array($value['post_id'], $selected_vals)) ? 'selected' : '';
                            $select_options[] = array(
                                'value' => $value['post_id'],
                                'name' => $value['post_title'],
                                'selected' => $selected,
                                'id' => $value['post_id'],
                                'data_parent' => '',
                                'prefix' => $prefix
                            );
                        }
                    }
                    if ( $need_categorizing ) {
                        $select_options[] = array(
                            'type' => 'optgroup_end'
                        );
                    }
                }

                $acf_is_multiple_select = isset( $acf_get['multiple'] ) && $acf_get['multiple'] == '1';

                if (!isset($restapi) || $restapi==false) {
                    require __DIR__ . '/../filter-type/select/index.php';
                } else {
                    $data = array(
                        "label"=>$custom_label_final,
                        "value"=>$placeholder_value,
                        "name"=>$select_name,
                        "id"=>$select_id,
                        "filtertype"=>$filtertype,
                        "type"=>$acf_filter_type,
                        "options"=>$select_options,
                        "catKey"=>$cat_key,
                        "acfName"=>$acf_name,
                        "filterName"=>$filter_name,
                        "acfType"=>$acf_type
                        );
                    wp_send_json($data);
                    wp_die();
                }
            } else {
                 printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( "Error: Filter type value is incompatible with the ACF field selected. Please make sure your ACF field is a select or checkbox type.", 'divi-machine' ) );
            }

        } else if ($acf_filter_type == "radio") {

            $_skip_field = true;
             if( $acf_type == "checkbox" || $acf_type == "select" || $acf_type == "post_object" || $acf_type == "radio" ) {
                $_skip_field = false;
            }
            if ( $acf_type == "checkbox" || ( $acf_type == "select" && $acf_get['multiple'] == '1' ) || ( $acf_type == "post_object" && $acf_get['multiple'] == '1' ) ){
                $data_type = 'checkbox';
            }
            
            $selected_values = isset($selected_values) && is_array($selected_values) ? $selected_values : [];
            $acf_get = isset($acf_get) && is_array($acf_get) ? $acf_get : [];
            $acf_name = isset($acf_name) ? $acf_name : '';
            $cat_key = isset($cat_key) ? $cat_key : '';
            $cat_parent_data = isset($cat_parent_data) ? $cat_parent_data : '';
            $get_categories = isset($get_categories) && is_array($get_categories) ? $get_categories : [];
            $radio_options = isset($radio_options) && is_array($radio_options) ? $radio_options : [];
            $radio_style = isset($radio_style) ? $radio_style : '';
            $num = isset($num) ? $num : 0;

            $radio_options = array();
             if( $_skip_field ) {
                printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( "Error: Filter type value is incompatible with the ACF field selected. Please make sure your ACF field is a select or checkbox type.", 'divi-machine' ) );
            } else {

                if (!empty($acf_get['choices'])) {
                    foreach ($acf_get['choices'] as $key => $value) {
                        if (!$need_categorizing) {
                            // For ACF fields, check against value (slug/name) instead of key
                            $should_exclude = false;
                            if ( !empty($exclude_option_array) ) {
                                if ( in_array( $value, $exclude_option_array ) || in_array( $key, $exclude_option_array ) ) {
                                    $should_exclude = true;
                                }
                                // For post_object, also check post slug
                                if ( $acf_type == 'post_object' && is_numeric( $key ) ) {
                                    $post_slug = get_post_field( 'post_name', $key );
                                    if ( $post_slug && in_array( $post_slug, $exclude_option_array ) ) {
                                        $should_exclude = true;
                                    }
                                }
                            }
                            
                            $should_include = true;
                            if ( !empty($include_option_array) ) {
                                if ( !in_array( $value, $include_option_array ) && !in_array( $key, $include_option_array ) ) {
                                    // For post_object, also check post slug
                                    if ( $acf_type == 'post_object' && is_numeric( $key ) ) {
                                        $post_slug = get_post_field( 'post_name', $key );
                                        if ( !$post_slug || !in_array( $post_slug, $include_option_array ) ) {
                                            $should_include = false;
                                        }
                                    } else {
                                        $should_include = false;
                                    }
                                }
                            }
                            
                            if ( $should_exclude || !$should_include ) {
                                continue;
                            }
                            
                            $selected = (!(count($selected_values) == 1 && $selected_values[0] == '') && in_array($key, $selected_values)) ? 'checked="checked"' : '';
                            $radio_options[] = array(
                                'type' => 'option',
                                'id' => $acf_get['name'] . '_' . $key . '_' . $num,
                                'value' => $key,
                                'name' => $value,
                                'style' => $radio_style,
                                'selected' => $selected,
                                'prefix' => '',
                                'data_parent' => '',
                                'collapsible_class'=> '',
                            );
                        } else {
                            // For categorized post_object fields, check against post_slug, term_slug, post_id, or post_title
                            $post_slug = isset($value['post_slug']) ? $value['post_slug'] : get_post_field('post_name', $value['post_id']);
                            $term_slug = isset($value['term_slug']) ? $value['term_slug'] : '';
                            $combined_key = $key; // This is term_slug_post_id format
                            
                            $should_exclude = false;
                            if ( !empty($exclude_option_array) ) {
                                if ( in_array($post_slug, $exclude_option_array) || 
                                     in_array($term_slug, $exclude_option_array) ||
                                     in_array($combined_key, $exclude_option_array) ||
                                     in_array($value['post_id'], $exclude_option_array) ||
                                     in_array($value['post_title'], $exclude_option_array) ) {
                                    $should_exclude = true;
                                }
                            }
                            
                            $should_include = true;
                            if ( !empty($include_option_array) ) {
                                if ( !in_array($post_slug, $include_option_array) && 
                                     !in_array($term_slug, $include_option_array) &&
                                     !in_array($combined_key, $include_option_array) &&
                                     !in_array($value['post_id'], $include_option_array) &&
                                     !in_array($value['post_title'], $include_option_array) ) {
                                    $should_include = false;
                                }
                            }
                            
                            if ( $should_exclude || !$should_include ) {
                                continue;
                            }
                            
                            if (isset($value['term_slug']) && !in_array($value['term_slug'], $current_categorizing_terms)) {
                                if (!empty($current_categorizing_terms)) {
                                    $radio_options[] = array('type' => 'optgroup_end');
                                }
                                $current_categorizing_terms[] = $value['term_slug'];
                                $radio_options[] = array(
                                    'type' => 'optgroup_start',
                                    'label' => $value['term_name']
                                );
                            }
                            $selected = (!(count($selected_values) == 1 && $selected_values[0] == '') && in_array($value['post_id'], $selected_values)) ? 'checked="checked"' : '';
                            $radio_options[] = array(
                                'type' => 'option',
                                'id' => $acf_get['name'] . '_' . $key . '_' . $num,
                                'value' => $value['post_id'],
                                'name' => $value['post_title'],
                                'style' => $radio_style,
                                'selected' => $selected,
                                'prefix' => '',
                                'data_parent' => '',
                                'collapsible_class'=> '',
                            );
                        }
                    }
                    if ($need_categorizing) {
                        $radio_options[] = array('type' => 'optgroup_end');
                    }
                }
                
                if ($get_categories) {
                    foreach ($get_categories as $taxonomy_cat) {
                        if (in_array($taxonomy_cat->slug, $exclude_option_array) || (!empty($include_option_array) && !in_array($taxonomy_cat->slug, $include_option_array))) {
                            continue;
                        }
                        $selected = in_array($taxonomy_cat->slug, $queryvar) ? 'checked="checked"' : '';
                        $radio_options[] = array(
                            'type' => 'option',
                            'id' => $taxonomy_cat->term_id . '_' . $taxonomy_cat->slug . '_' . $num,
                            'value' => $taxonomy_cat->slug,
                            'name' => $taxonomy_cat->name,
                            'selected' => $selected,
                            'style' => $radio_style,
                            'image' => $radio_style == 'image_swatch' ? wp_get_attachment_url(get_term_meta($taxonomy_cat->term_id, 'thumbnail_id', true)) : '',
                            'prefix' => '',
                            'data_parent' => '',
                            'collapsible_class'=> '',
                        );
                    }
                }
                         

                $data_type = $acf_type;
                if (!isset($restapi) || $restapi==false) {
                    require __DIR__ . '/../filter-type/radio/index.php';
                } else {
                    $data = array(
                        "label"=>$custom_label_final,
                        "value"=>$placeholder_value,
                        "name"=>$select_name,
                        "id"=>$select_id,
                        "filtertype"=>$filtertype,
                        "type"=>$acf_filter_type,
                        "options"=>$radio_options,
                        "catKey"=>$cat_key,
                        "radioSelectType"=>$data_type,
                        "catParentData"=>$cat_parent_data,
                        'acfName'=>$acf_name
                        );
                    wp_send_json($data); 
                    wp_die();
                }
            }

        } else if ( $acf_filter_type == 'date_range' ) {
            if (!isset($restapi) || $restapi==false) {
                require __DIR__ . '/../filter-type/date-range/index.php';
            } else {
                $data = array(
                    "acfType"=>$acf_type,
                    "acfName"=>$acf_get['name'],
                    "type"=>"date",
                    "label"=>$custom_label_final,
                    );
                wp_send_json($data); 
                wp_die();
            }
        } else if ($acf_filter_type == "number_range") {

            // $range_type = 'single';
            if( 'range' == $acf_get['type'] ){
                $range_type = 'single';
            } else if ( !empty( $acf_get['choices'] ) ) {
                foreach ($acf_get['choices'] as $key => $value) {
                    // if its not numberic, range type is none
                    if ( !is_numeric( $key ) ) {
                        $range_type = 'single';
                    }
                }
            }

            if ($range_type == "none") {
                printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( "Error: Filter type value is incompatible with the ACF field selected. Please make sure your ACF field type is a number or a range.", 'divi-machine' ) );
            } else {

                    $range_ok = true;
                    
                    $data_type = $acf_type;
                
                    $range_options = array();

                    $data_type = 'range'; 
                    $range_id = $acf_get['name'];
                    $name = $acf_get['name'];
                    
                    // When range_number_custom is 'default', use filter module settings (fromNumber/toNumber)
                    // When it's 'from_acf', query actual stored values from database to get min/max
                    if ( $range_number_custom == 'from_acf' ) {
                        // Query actual ACF field values from database to get real min/max
                        global $wpdb;
                        // Query all numeric values for this ACF field from the post type
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Safe query
                        $meta_values_result = $wpdb->get_results( $wpdb->prepare(
                            "SELECT DISTINCT p_meta.meta_value 
                            FROM $wpdb->postmeta AS p_meta 
                            INNER JOIN $wpdb->posts posts ON p_meta.post_id=posts.ID 
                            WHERE p_meta.meta_key=%s 
                            AND posts.post_type=%s 
                            AND posts.post_status='publish'
                            AND p_meta.meta_value != ''
                            AND p_meta.meta_value IS NOT NULL
                            ORDER BY p_meta.meta_value+0 ASC", 
                            $acf_name, 
                            $post_type_choose
                        ) );
                        
                        $numeric_values = array();
                        if ( !empty( $meta_values_result ) ) {
                            foreach ($meta_values_result as $meta_obj) {
                                $val = floatval($meta_obj->meta_value);
                                if ( $val !== false && !is_nan($val) ) {
                                    $numeric_values[] = $val;
                                }
                            }
                        }
                        
                        if ( !empty( $numeric_values ) ) {
                            // Use actual min/max from stored values
                            $range_options['min'] = min( $numeric_values );
                            $range_options['max'] = max( $numeric_values );
                        } else {
                            // Fallback to ACF field constraints if no values found
                            $range_options['min'] = ($acf_get['min']) ? $acf_get['min'] : 0;
                            $range_options['max'] = ($acf_get['max']) ? $acf_get['max'] : 100;
                        }
                    } else {
                        // For 'default' or 'custom', don't set range_options here
                        // Let the number-range template use fromNumber/toNumber from filter settings
                        // This allows the filter module settings to take precedence
                        $range_options['min'] = null;
                        $range_options['max'] = null;
                    }
                    
                    if ( $data_type == "range" || $data_type == "number" ) {
                        // Already handled above based on $range_number_custom
                    } else {
                        if ( isset( $acf_get['choices'] ) ) {
                            $value_array = array_keys( $acf_get['choices'] );
                            $value_array = array_map( function( $val ) {
                                return floatval( $val );
                            }, $value_array);
                            if ( count( $value_array ) == 0 ) {
                                echo esc_html__('Please make sure your ACF item is a number or a range field.', 'divi-machine');
                                $range_ok = false;
                            } else {
                                $range_options['min'] = min( $value_array );
                                $range_options['max'] = max( $value_array );
                            }
                        } else {
                            echo esc_html__('Please make sure your ACF item is a number or a range field.', 'divi-machine');
                            $range_ok = false;
                        }
                    }
                    if (!isset($restapi) || $restapi==false) {
                        require __DIR__ . '/../filter-type/number-range/index.php';
                    } else {
                        $data = array(
                            "id"=>$range_id,
                            "label"=>$custom_label_final,
                            "name"=>$name,
                            "dataType"=>$data_type,
                            "acfName"=>$acf_name,
                            "type"=>"number",
                            "min"=>$range_options['min'],
                            "max"=>$range_options['max']
                            );
                        wp_send_json($data); 
                        wp_die();
                    }
            }
        }
        if (!isset($restapi) || $restapi==false) { ?>
    </div>
    <?php }
