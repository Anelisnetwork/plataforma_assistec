<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ($taxonomySettings) {
    $taxonomy_order = $taxonomySettings["termOrder"]["desktop"]["value"] ?? 'name';
    $cat_tag_display_mode = $taxonomySettings["catDisplay"]["desktop"]["value"] ?? 'all_cat_sub';
    $cat_tag_display_mode = apply_filters('daf_filter_posts_item_render_taxonomy_filter_type', validate_fpi_render_taxonomy_filter_type($cat_tag_display_mode), $cat_tag_display_mode);
    $cat_parent_category = $taxonomySettings["catParentTerm"]["desktop"]["value"] ?? '';
    $cat_sub_collapsible = $taxonomySettings["collapsibleCategories"]["desktop"]["value"] ?? 'off';
    $cat_sub_indent = $taxonomySettings["subCatIndent"]["desktop"]["value"] ?? '20';
    // $cat_sub_prefix is set and translated in the parent render (Divi 5 / block); do not overwrite here.
    $cat_sub_collapsible_prevent = $taxonomySettings["disableParentFilter"]["desktop"]["value"] ?? 'on';
    $sub_cat_indent_prefix = $taxonomySettings["subCatIdentification"]["desktop"]["value"] ?? 'prefix';
    $cat_sub_collapsible_all = $taxonomySettings["subCatEnableAll"]["desktop"]["value"] ?? 'off';
}   
$radio_style_from = $swatchSettings["source"]["desktop"]["value"] ?? 'woo';
$radio_swatch_acf_name = $swatchSettings["acfName"]["desktop"]["value"] ?? 'radio';

/* END GET SPECIFIC VARIABLES */

if ($only_show_avail == "on") { // 1) First we get the term query
    global $wp_query;
    $current_query_var = $wp_query->query_vars;
    unset( $current_query_var['paged']);
    // Set reasonable maximum limit to prevent DoS attacks
    $current_query_var['posts_per_page'] = 10000;
    $the_query = new WP_Query( $current_query_var );
    $ID_array = $the_query->posts;
    $avail_terms = '';
    foreach($ID_array as $item) { // 2) Then for each ID - we then look for the category
      if ($post_type_choose == 'post') {
        $terms_post = get_the_category( $item->ID );
      } else if ( $post_type_choose == 'product' ) {
        $terms_post = get_the_terms( $item->ID , 'product_cat' );
      } else {
        $cat_key = $post_type_choose . '_category';
        if ( !empty( $cpt_taxonomies ) && in_array( 'category', $cpt_taxonomies ) ){
          $terms_post = get_the_category( $item->ID );
        } else {
          $terms_post = get_the_terms( $item->ID , $cat_key );
        }
      }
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

if ($custom_label !== '') {
    $custom_label_final = $custom_label;
} else {
    $daf_fpi_post_for_name = ( isset( $daf_fpi_post_for_wpml ) && $daf_fpi_post_for_wpml > 0 ) ? (int) $daf_fpi_post_for_wpml : null;
    $daf_fpi_seg           = isset( $daf_fpi_field_seg ) ? (string) $daf_fpi_field_seg : 'item';
    $fallback_name         = \DE_DAF_WPML_String_Keys::name( 'FilterPostsItem', $daf_fpi_post_for_name, $daf_fpi_seg, 'category', 'fallbackLabel' );
    $custom_label_final    = de_daf_wpml_register_and_translate( 'Divi Machine - Filter Posts Item', $fallback_name, 'Categories' );
}

$cat_args = array(
    'hide_empty' => $cat_tag_hide_empty_dis,
    'include'   => $avail_terms,
);

if ($post_type_choose == 'post') {
    $cat_key = 'category';
} else if ( $post_type_choose == 'product' ) {
    $cat_key = 'product_cat';
} else {
    $cpt_taxonomies = get_object_taxonomies( $post_type_choose );

    if ( !empty( $cpt_taxonomies ) && in_array( 'category', $cpt_taxonomies ) ){
        $cat_key = 'category';
    }else{
        $ending = "_category";
        $cat_key = $post_type_choose . $ending;
    }
}

$cat_args['taxonomy'] = $cat_key;

if ( $taxonomy_order == 'id' ) {
    $cat_args['orderby'] = 'term_id';
} else if ( $taxonomy_order == 'numeric' ) {
    //$cat_args['orderby'] = 'name';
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
            $cat_key,
            $cat_show_only_children,
            $taxonomy_order
        );
        break;
    case 'category_child':
        $get_categories = apply_filters(
            'daf_filterposts_taxonomy_category_child',
            null,
            $cat_args,
            is_tax( $cat_key ) || ( $cat_key == 'category' && is_category() ),
            $cat_key,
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
        daf_listTaxonomies($cat_args, $get_categories);
        break;
}

if ( is_wp_error( $get_categories ) ) {
    $get_categories = array();
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Public filter parameter, no nonce needed (important-comment)
$queryvar = !empty($_GET[$cat_key])?stripcslashes(urldecode(sanitize_text_field($_GET[$cat_key]))):(get_query_var( $cat_key )?get_query_var( $cat_key):'' );
$get_categories = ( !empty( $get_categories) && is_array( $get_categories) )?array_values( $get_categories ):$get_categories;
$first_parent_id = ( !empty( $get_categories) && is_array( $get_categories) )?$get_categories[0]->parent:0;
$cat_depth = array( $first_parent_id => 0 );

if ( $get_categories ) {
    $cat_slugs = wp_list_pluck( $get_categories, 'slug' );
    
    if ( !empty ( $exclude_option_array ) ) {
        $cat_slugs = array_diff( $cat_slugs, $exclude_option_array );
    }

    if ( !empty( $include_option_array ) ) {
        $cat_slugs = array_intersect( $cat_slugs, $include_option_array);

        if ( empty( $cat_slugs ) && $hide_module_for_empty == 'on' ) {
            add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
        }
    }
} else {
    if ( $hide_module_for_empty == 'on' ) {
        add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
    }
}

if ($acf_filter_type == "select") {

    $selected_cats = preg_split('/(,|\|)/', $queryvar);
    $select_name = "categories";
    $filter_option = $cat_key;
    $placeholder_value = in_array('', $selected_cats)?'selected':'';
    $data_type = 'select';
    $filter_name = $cat_key;
    $select_id = $cat_key;
    $filtertype = 'customcategory';
    $select_multiple = '';

    $select_options = array();
    if ( $get_categories ) {
        foreach ( $get_categories as $category ) {
        
            if ( in_array( $category->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $category->slug, $include_option_array) ) ) {
                continue;
            }
            $child_cats = get_terms(array( 'hide_empty' => false, 'parent' => $category->term_id, 'taxonomy' => $cat_key ) );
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
                'cat_id'=>$category->term_id,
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
    

} else {    
    $selected_values = preg_split('/(,|\|)/', $queryvar);
    $queryvar = preg_split('/(,|\|)/', $queryvar);
    $acf_get = isset($acf_get) && is_array($acf_get) ? $acf_get : [];
    $acf_name = isset($acf_name) ? $acf_name : '';
    $cat_key = isset($cat_key) ? $cat_key : '';
    $cat_parent_data = isset($cat_parent_data) ? $cat_parent_data : '';
    $get_categories = isset($get_categories) && is_array($get_categories) ? $get_categories : [];
    $get_categories_arr = array($get_categories);
    $radio_options = isset($radio_options) && is_array($radio_options) ? $radio_options : [];
    $radio_style = isset($radio_style) ? $radio_style : '';
    $num = isset($num) ? $num : 0;    

    // get category slug
    $cat_inx = 0;
    if ($get_categories) {
        foreach ( $get_categories as $category ) {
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
              $prefix = '';
              $child_cats = get_terms(array( 'hide_empty' => false, 'parent' => $category->term_id, 'taxonomy' => $cat_key ) );
              $data_parent = '';
              if ( ! is_wp_error( $child_cats ) && ! empty( $child_cats ) ) {
                  $data_parent = ' data-type="has-child"';
              }
              $collapsible_class = '';
              if ( $cat_sub_collapsible == 'on' && ( $cat_inx < count($get_categories) - 1 ) && $category->term_id == $get_categories[$cat_inx + 1]->parent ) {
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
           
            if ( $cat_sub_collapsible == 'on' && ( $cat_inx < count($get_categories_arr[0]) - 1 ) && $category->term_id == $get_categories_arr[0][$cat_inx]->parent ) {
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
                        
            $image = '';
            if ($radio_style_from == 'woo' || $radio_style == 'image_swatch') {
                $thumbnail_id = get_term_meta( $category->term_id, 'thumbnail_id', true );
                $image = wp_get_attachment_url( $thumbnail_id );
            } else {
                $term_id = $category->term_id;
                $image_get = get_field( $radio_swatch_acf_name, $category->taxonomy . "_" . $term_id );
                $image = $image_get["url"];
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

    // Radio/checkbox path: match select-branch metadata for REST JSON (avoids undefined vars when $restapi is set).
    $placeholder_value = in_array( '', $queryvar, true ) ? 'selected' : '';
    $select_name         = 'categories';
    $select_id           = $cat_key;
    $filtertype          = 'customcategory';
    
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
