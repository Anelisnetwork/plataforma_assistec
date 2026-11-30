<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$taxonomy_order = $taxonomySettings["termOrder"]["desktop"]["value"] ?? 'name';
$cat_tag_display_mode = $taxonomySettings["catDisplay"]["desktop"]["value"] ?? 'all_cat_sub';
$cat_parent_category = $taxonomySettings["catParentTerm"]["desktop"]["value"] ?? '';
$cat_sub_collapsible = $taxonomySettings["collapsibleCategories"]["desktop"]["value"] ?? 'off';
$cat_sub_indent = $taxonomySettings["subCatIndent"]["desktop"]["value"] ?? '20';
$cat_sub_prefix = $taxonomySettings["subCatPrefix"]["desktop"]["value"] ?? '-';
$cat_sub_collapsible_prevent = $taxonomySettings["disableParentFilter"]["desktop"]["value"] ?? 'on';
$sub_cat_indent_prefix = $taxonomySettings["subCatIdentification"]["desktop"]["value"] ?? 'prefix';
$cat_sub_collapsible_all = $taxonomySettings["subCatEnableAll"]["desktop"]["value"] ?? 'off';
$custom_tax_choose = $taxonomySettings["taxonomy"]["desktop"]["value"] ?? '';
$radio_style_from = $swatchSettings["source"]["desktop"]["value"] ?? 'woo';
$radio_swatch_acf_name = $swatchSettings["acfName"]["desktop"]["value"] ?? 'radio';

if(empty($custom_tax_choose) || $custom_tax_choose == 'none'){
  printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( "Error: Please select Taxonomy.", 'divi-machine' ) );
  return;
}

$cat_key = $custom_tax_choose;
if ($only_show_avail == "on") {
    global $wp_query;
    $avail_terms = "";
    $current_query_var = $wp_query->query_vars;
    unset( $current_query_var['paged']);
    // Set reasonable maximum limit to prevent DoS attacks
    $current_query_var['posts_per_page'] = 10000;
    $the_query = new WP_Query( $current_query_var );
    $ID_array = $the_query->posts;
    foreach($ID_array as $item) { // Then for each ID - we then look for the category
      $terms_post = get_the_terms( $item->ID , $custom_tax_choose );
      // 3) for each category we then add the ID to a string
      if (is_array($terms_post)) {
        foreach ($terms_post as $term_cat) {
          $term_cat_id = $term_cat->term_id;
          $avail_terms .= $term_cat_id.",";
        }
      }
    }
    $avail_terms = implode(',',array_unique(explode(',', $avail_terms)));
    if ( $avail_terms == '' ){
      $avail_terms = array(-1);
      add_filter('modify_classes_filterpostitem', 'add_divi_hide_for_no_avail_class');
    }
  } else {
    $avail_terms = '';
  }

  // GET AVAILABLE TAXONOMIES
  $taxonomy_details = get_taxonomy( $custom_tax_choose );

  if ($custom_label !== ''  && $show_label =="on") {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = isset($taxonomy_details->label) ? $taxonomy_details->label : '';
}

do_action( 'wpml_register_single_string', 'divi-machine', 'Taxonomy Filter Label - ' . $custom_tax_choose, $custom_label_final );

$custom_orderby = 'term_id';

$cat_args = array(
    'taxonomy'      => $custom_tax_choose, 
    'hide_empty'    => $cat_tag_hide_empty_dis, 
    'include'       => $avail_terms, 
    'parent'        => 0,
    'orderby'       => $custom_orderby, 
    'order'         => 'ASC'
);

if ( $taxonomy_order == 'id' ) {
    $cat_args['orderby'] = 'term_id';
} else {
    $cat_args['orderby'] = $taxonomy_order;
}

$cat_args['order'] = 'ASC';                    

$cat_parent_data = '';
switch ( $cat_tag_display_mode ) {
    case 'only_parents':
        $cat_args['parent'] = 0;
        $get_categories = get_terms( $cat_args );
        if ( is_wp_error( $get_categories ) ) {
            $get_categories = array();
        }

        if ( $taxonomy_order == 'numeric' && ! empty( $get_categories ) ) {
            usort( $get_categories, function($a, $b) {
                return strnatcmp( $a->name, $b->name );
            });
        }
        break;
    case 'only_child':
        $get_categories = apply_filters(
            'daf_filterposts_taxonomy_only_child',
            null,
            $cat_args,
            $cat_parent_category,
            $custom_tax_choose,
            $cat_show_only_children,
            $taxonomy_order
        );
        break;
    case 'category_child':
        $get_categories = apply_filters(
            'daf_filterposts_taxonomy_category_child',
            null,
            $cat_args,
            is_tax( $custom_tax_choose ),
            $custom_tax_choose,
            $cat_show_only_children,
            $taxonomy_order
        );
        break;
    case 'all_cat_sub':
        default:
        $cat_args['parent'] = 0;
        if ( $taxonomy_order == 'numeric' ) {
            $cat_args['tax_order'] = 'numeric';
        }
        daf_listTaxonomies( $cat_args, $get_categories );
        break;
}

if ( is_wp_error( $get_categories ) ) {
    $get_categories = array();
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Public filter parameter, no nonce needed (important-comment)
$queryvar = get_query_var( $custom_tax_choose )?get_query_var( $custom_tax_choose):( !empty($_GET[$custom_tax_choose])? stripslashes(urldecode(sanitize_text_field($_GET[$custom_tax_choose]))) :'' );
$get_categories = ( !empty( $get_categories) && is_array( $get_categories) )?array_values( $get_categories ):$get_categories;
$first_parent_id = ( !empty( $get_categories) && is_array( $get_categories) )?$get_categories[0]->parent:0;
$cat_depth = array( $first_parent_id => 0 );

$get_categories = ( !empty( $get_categories) && is_array( $get_categories) )?array_values( $get_categories ):$get_categories;
$first_parent_id = ( !empty( $get_categories) && is_array( $get_categories) )?$get_categories[0]->parent:0;
$cat_depth = array( $first_parent_id => 0 );
if ($acf_filter_type == "select") {
    

    $selected_cats = preg_split('/(,|\|)/', $queryvar);
    $select_name = "taxonomies";
    $filter_option = $custom_tax_choose;
    $placeholder_value = in_array('', $selected_cats)?'selected':'';
    $data_type = 'select';
    $filter_name = $custom_tax_choose;
    $select_id = $custom_tax_choose;
    $filtertype = 'customcategory';
    $select_multiple = '';

    $select_options = array();
    if ( $get_categories ) {
        foreach ( $get_categories as $category ) {     

            if ( in_array( $category->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $category->slug, $include_option_array) ) ) {
                continue;
            }
            $child_cats = get_terms(array( 'hide_empty' => false, 'parent' => $category->term_id, 'taxonomy' => $custom_tax_choose ) );
            $data_parent = '';
            if ( ! is_wp_error( $child_cats ) && ! empty( $child_cats ) ) {
                $data_parent = ' data-type="has-child"';
            }
            $parent_cat_id = $category->parent;
            $prefix = '';
            if ( isset( $cat_depth[$parent_cat_id] ) ) {
                $prefix = str_repeat( $cat_sub_prefix, $cat_depth[ $parent_cat_id ] );
                $cat_depth[ $category->term_id ] = $cat_depth[$parent_cat_id] + 1;
            }
            $select_options[] = array(
                'id' => $category->term_id,
                'data_parent' => $data_parent,
                'value' => $category->slug,
                'selected' => in_array($category->slug, $selected_cats)?'selected':'',
                'prefix' => $prefix,
                'name' => $category->name
            );
        }
    }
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
            "catKey"=>$cat_key
            );
        wp_send_json($data);
        wp_die();
    }

} else if ($acf_filter_type == "number_range") {

    $is_term_number = true;
    $term_min = 99999999;
    $term_max = 0;

    $range_options = array();
    // $range_options['min']
    // $range_options['max']
    
    $data_type = 'range'; 
    $range_id = $custom_tax_choose;
    $name = $custom_tax_choose;
    $acf_name = '';
    $range_from = '';
    $range_to = '';

    if ( !empty( $get_categories ) && is_array( $get_categories ) ) {
        foreach ( $get_categories as $category_term ) {
    
            $term_slug = $category_term->slug;
            if ( $value_type == 'decimal' ) {
                $term_slug = str_replace('-', '.', $term_slug );
            }
            if ( !is_numeric( $term_slug ) ) {
                $is_term_number = false;
                break;
            }else {
                $number_slug = ($value_type == 'decimal')?floatval($term_slug):intval($term_slug);
                $term_max = max( $term_max, $number_slug );
                $term_min = min( $term_min, $number_slug );
            }
        }
    } 

    if ( $is_term_number ) {
        if (isset($queryvar)) {
            $queryvar_arr = (explode(";",$queryvar));
            if ( is_array( $queryvar_arr ) ) {
                if ( isset( $queryvar_arr[1] ) ){
                    $range_from_query = $queryvar_arr[0];
                    $range_to_query = $queryvar_arr[1];
                }else{
                    $range_from_query = $queryvar_arr[0];
                    $range_to_query = '';
                }
            } else {
                $range_from_query = "";
                $range_to_query = "";
            }
        }

        if ($range_from_query != "") {
            $range_from = $range_from_query;
        }
        
        if ( $range_from > $term_max ) {
            $range_from = 0;
        }
        if ($range_to_query != "") {
            $range_to = $range_to_query;
        }
        
        if ( $term_max < $range_to) {
            $range_to = $term_max;
        }

        $range_options['min'] = $range_from;
        $range_options['max'] = $range_to;

        $acf_name = $custom_tax_choose;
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
            "min"=>isset($range_options['min']) ? $range_options['min'] : '',
            "max"=>isset($range_options['max']) ? $range_options['max'] : ''
            );
        wp_send_json($data); 
        wp_die();
    }
} else {
    $placeholder_value = isset($placeholder_value) ? $placeholder_value : '';
    $select_name = isset($select_name) ? $select_name : '';
    $select_id = isset($select_id) ? $select_id : '';
    $filtertype = isset($filtertype) ? $filtertype : '';

    $selected_values = isset($selected_values) && is_array($selected_values) ? $selected_values : [];
    $queryvar = preg_split('/(,|\|)/', $queryvar);
    $acf_get = isset($acf_get) && is_array($acf_get) ? $acf_get : [];
    $acf_name = isset($acf_name) ? $acf_name : '';
    $cat_key = isset($cat_key) ? $cat_key : '';
    $custom_tax_choose = isset($custom_tax_choose) ? $custom_tax_choose : '';
    $cat_parent_data = isset($cat_parent_data) ? $cat_parent_data : '';
    $get_categories = isset($get_categories) && is_array($get_categories) ? $get_categories : [];
    $get_categories_arr = array($get_categories);
    $radio_options = isset($radio_options) && is_array($radio_options) ? $radio_options : [];
    $radio_style = isset($radio_style) ? $radio_style : '';
    $num = isset($num) ? $num : 0;
    $get_categories_arr = array($get_categories);

    // get taxonomies slug
    $cat_inx = 0;
    if ($get_categories) {
        foreach ($get_categories as $category) {
            if (in_array($category->slug, $exclude_option_array) || (!empty($include_option_array) && !in_array($category->slug, $include_option_array))) {
                continue;
            }
            $selected = in_array($category->slug, $queryvar) ? 'checked="checked"' : '';
            $cat_indent = "";
              if ( in_array( $category->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $category->slug, $include_option_array) ) ) {
                  $cat_inx++;
                  continue;
              }
              $parent_cat_id = $category->parent;
              // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
              $cat_id = $category->term_id;
              $prefix = '';
              $child_cats = get_terms(array( 'hide_empty' => false, 'parent' => $category->term_id, 'taxonomy' => $cat_key ) );
              $data_parent = '';
              if ( ! is_wp_error( $child_cats ) && ! empty( $child_cats ) ) {
                  $data_parent = ' data-type="has-child"';
              }
              $collapsible_class = '';
              if ( $cat_sub_collapsible == 'on' && !empty($get_categories) && ( $cat_inx < count($get_categories) - 1 ) && $category->term_id == $get_categories[$cat_inx + 1]->parent ) {
                $collapsible_class = apply_filters(
                    'daf_filter_posts_item_collapsible_class',
                    ''
                );
              }
            $cat_inx++;
            $input_indent = '';
            if ( isset( $cat_depth[$parent_cat_id] ) ) {
                if ( $sub_cat_indent_prefix == 'indent' ) {
                    $cat_sub_indent = intval( $cat_sub_indent );
                    $cat_indent = 'style="padding-left:'. esc_attr( ($cat_depth[ $parent_cat_id ] * $cat_sub_indent) )  .'px;"';
                    if ($radio_style == "tick_box") {
                      $input_indent = apply_filters(
                            'daf_filter_posts_item_input_indent',
                            $input_indent,
                            $cat_depth,
                            $parent_cat_id,
                            $cat_sub_indent
                        );
                    }
                } else {
                    $prefix = str_repeat( $cat_sub_prefix, $cat_depth[ $parent_cat_id ] );    
                }                                    
                $cat_depth[ $category->term_id ] = $cat_depth[$parent_cat_id] + 1;
            }
            $sub_cat_all = false;
            if ( $cat_sub_collapsible == 'on' && !empty($get_categories_arr) && ( $cat_inx < count($get_categories_arr[0]) - 1 ) && $category->term_id == $get_categories_arr[0][$cat_inx + 1]->parent ) {
                 
              list($sub_cat_all, $t_cat_indent, $input_indent, $prefix) = apply_filters(
                    'daf_filter_posts_item_cat_sub_collapsible_condition',
                    array(
                        false,
                        '',
                        $input_indent,
                        $prefix
                    ),
                    $cat_sub_collapsible_all,
                    $cat_depth,
                    $parent_cat_id,
                    $sub_cat_indent_prefix,
                    $cat_sub_indent,
                    $radio_style,
                    $cat_sub_prefix,
                    $input_indent,
                    $prefix
                );
                
            }
            $selected = in_array($category->slug, $queryvar) ? 'checked="checked"' : '';
            $image = '';
            
            if ($radio_style_from == 'woo') {
                $thumbnail_id = get_term_meta( $category->term_id, 'thumbnail_id', true );
                $image = wp_get_attachment_url( $thumbnail_id );
            } else {
                $term_id = $category->term_id;
                $image_get = get_field( $radio_swatch_acf_name, $category->taxonomy . "_" . $term_id );
                if (is_array($image_get)) {
                    $image = $image_get['url'];
                } elseif (is_numeric($image_get)) {
                    $image = wp_get_attachment_url($image_get);
                } else {
                    $image = $image_get;
                }
            }
            $radio_options[] = array(
                'type' => 'option',
                'id' => $category->term_id . '_' . $category->slug . '_' . $num,
                'value' => $category->slug,
                'cat_id'=>$category->term_id,
                'name' => $category->name,
                'input_indent' => $input_indent,
                't_cat_indent' => isset($t_cat_indent)? $t_cat_indent:'empty',
                'sub_cat_all' => $sub_cat_all,
                'cat_indent' => $cat_indent,
                'prefix' => $prefix,
                'data_parent' => $data_parent,
                'selected' => $selected,
                'collapsible_class'=> $collapsible_class,
                'cat_sub_collapsible_prevent' => $cat_sub_collapsible_prevent,
                'parent_cat_id' => $parent_cat_id,
                'style' => $radio_style,
                'image' => $image  

            );
        }
    }
    $radio_select_type = "fake";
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
                "radioSelectType"=>$radio_select_type,
                "catParentData"=>$cat_parent_data
                );
            wp_send_json($data); 
            wp_die();
    }
}
