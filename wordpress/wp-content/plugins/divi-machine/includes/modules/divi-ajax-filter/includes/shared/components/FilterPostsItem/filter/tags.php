<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$cat_sub_collapsible = $taxonomySettings["collapsibleCategories"]["desktop"]["value"] ?? 'off';

$cat_sub_collapsible_prevent = $taxonomySettings["disableParentFilter"]["desktop"]["value"] ?? 'on';

$cat_tag_display_mode = $taxonomySettings["catDisplay"]["desktop"]["value"] ?? 'all_cat_sub';

$radio_style_from = $swatchSettings["source"]["desktop"]["value"] ?? 'woo';

$radio_swatch_acf_name = $swatchSettings["acfName"]["desktop"]["value"] ?? 'radio';
 // 1) First we get the term query
 if ($only_show_avail == "on") {
    $ending = "_tag";
    $cat_key = $post_type_choose . $ending;
    // 2) We get the WP_Query - get all the posts ID's on the page
    
    global $wp_query;
    $avail_terms = "";
    $current_query_var = $wp_query->query_vars;
    unset( $current_query_var['paged']);
    // Set reasonable maximum limit to prevent DoS attacks
    $current_query_var['posts_per_page'] = 10000;
    $the_query = new WP_Query( $current_query_var );
    $ID_array = $the_query->posts;
    foreach($ID_array as $item) { // Then for each ID - we then look for the category
        $terms_post = get_the_terms( $item->ID , $cat_key );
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

if ($custom_label !== ''  && $show_label =="on") {
    $custom_label_final = $custom_label;
} else {
    $daf_fpi_post_for_name = ( isset( $daf_fpi_post_for_wpml ) && $daf_fpi_post_for_wpml > 0 ) ? (int) $daf_fpi_post_for_wpml : null;
    $daf_fpi_seg           = isset( $daf_fpi_field_seg ) ? (string) $daf_fpi_field_seg : 'item';
    $fallback_name         = \DE_DAF_WPML_String_Keys::name( 'FilterPostsItem', $daf_fpi_post_for_name, $daf_fpi_seg, 'tags', 'fallbackLabel' );
    $custom_label_final    = de_daf_wpml_register_and_translate( 'Divi Machine - Filter Posts Item', $fallback_name, 'Tags' );
}

$ending = "_tag";
$cat_key = $post_type_choose . $ending;

$tax_orderby = 'term_id';

if ( $taxonomy_order != 'numeric' && $taxonomy_order != 'id' ) {
    $tax_orderby = $taxonomy_order;
}
$get_categories = get_terms( $cat_key, array('hide_empty' => $cat_tag_hide_empty_dis, 'include' => $avail_terms, 'orderby' => $tax_orderby, 'order' => 'ASC' ) ); // phpcs:ignore WordPress.WP.DeprecatedParameters.Get_termsParam2Found -- Will refactor in future

if ( is_wp_error( $get_categories ) ) {

    error_log( 'get_terms() error: ' . $get_categories->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug logging

    $get_categories = [];

}

if ( $taxonomy_order == 'numeric' && ! empty( $get_categories ) ) {
    usort( $get_categories, function($a, $b) {
        return strnatcmp( $a->name, $b->name );
    });
}

if ( $get_categories ) {
    $tag_slugs = wp_list_pluck( $get_categories, 'slug' );
                        
    if ( !empty ( $exclude_option_array ) ) {
        $tag_slugs = array_diff( $tag_slugs, $exclude_option_array );
    }

    if ( !empty( $include_option_array ) ) {
        $tag_slugs = array_intersect( $tag_slugs, $include_option_array);

        if ( empty( $tag_slugs ) && $hide_module_for_empty == 'on' ) {
            add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
        }
    }
} else {
    if ( $hide_module_for_empty == 'on' ) {
       add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
    }
}

$queryvar = get_query_var( $cat_key )?get_query_var( $cat_key):( !empty($_GET[$cat_key])? stripslashes(urldecode(sanitize_text_field($_GET[$cat_key]))) :'' );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Public filter parameter

$selected_vals = preg_split('/(,|\|)/', $queryvar);

if ($acf_filter_type == "select") {

    $selected_tags = preg_split('/(,|\|)/', $queryvar);
    $select_name = "tags";
    $filter_option = $cat_key;
    $placeholder_value = in_array('', $selected_tags)?'selected':'';
    $data_type = 'select';
    $filter_name = $cat_key;
    $select_id = $cat_key;
    $filtertype = 'customcategory';
    $select_multiple = '';

    $select_options = array();
    if ( $get_categories ) {
        foreach ( $get_categories as $cate_data ) {
            if ( in_array(  $cate_data->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array(  $cate_data->slug, $include_option_array) ) ) {
                continue;
            }
            $child_cats = get_terms(array( 'hide_empty' => false, 'parent' =>$cate_data->term_id, 'taxonomy' => $cat_key ) );
            $data_parent = '';
            if ( ! is_wp_error( $child_cats ) && ! empty( $child_cats ) ) {
                $data_parent = ' data-type="has-child"';
            }
            $parent_cat_id =  $cate_data->parent;
            $prefix = '';
            if ( isset( $cat_depth[$parent_cat_id] ) ) {
                $prefix = str_repeat( $cat_sub_prefix, $cat_depth[ $parent_cat_id ] );
                $cat_depth[  $cate_data->term_id ] = $cat_depth[$parent_cat_id] + 1;
            }
            $select_options[] = array(
                'id' =>  $cate_data->term_id,
                'data_parent' => $data_parent,
                'value' =>  $cate_data->slug,
                'selected' => in_array( $cate_data->slug, $selected_tags)?'selected':'',
                'prefix' => $prefix,
                'name' =>  $cate_data->name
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

    $queryvar = preg_split('/(,|\|)/', $queryvar);

    $selected_values = isset($selected_values) && is_array($selected_values) ? $selected_values : [];
    $acf_get = isset($acf_get) && is_array($acf_get) ? $acf_get : [];
    $acf_name = isset($acf_name) ? $acf_name : '';
    $cat_key = isset($cat_key) ? $cat_key : '';
    $cat_parent_data = isset($cat_parent_data) ? $cat_parent_data : '';
    $get_categories = isset($get_categories) && is_array($get_categories) ? $get_categories : [];
    $radio_options = isset($radio_options) && is_array($radio_options) ? $radio_options : [];
    $radio_style = isset($radio_style) ? $radio_style : '';
    $num = isset($num) ? $num : 0;

    // get tags slug
    $cat_inx = 0;
    if ($get_categories) {
        foreach ($get_categories as $cate_data) {
            $cat_indent = "";
            $prefix = '';
            if (in_array($cate_data->slug, $exclude_option_array) || (!empty($include_option_array) && !in_array($cate_data->slug, $include_option_array))) {
                $cat_inx++;
                continue;
            }
            $child_cats = get_terms(array( 'hide_empty' => false, 'parent' => $cate_data->term_id, 'taxonomy' => $cat_key ) );
            $data_parent = '';
            if ( ! is_wp_error( $child_cats ) && ! empty( $child_cats ) ) {
                $data_parent = ' data-type="has-child"';
            }
                        $parent_cat_id = $cate_data->parent;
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
                $cat_depth[ $cate_data->term_id ] = $cat_depth[$parent_cat_id] + 1;
            }
            $sub_cat_all = false;
            if ( $cat_sub_collapsible == 'on' && !empty($get_categories_arr) && ( $cat_inx < count($get_categories_arr[0]) - 1 ) && $cate_data->term_id == $get_categories_arr[0][$cat_inx + 1]->parent ) {
                 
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
            $collapsible_class = '';
            if ( $cat_sub_collapsible == 'on' && !empty($get_categories) && ( $cat_inx < count($get_categories) - 1 ) && $cate_data->term_id == $get_categories[$cat_inx + 1]->parent ) {
                $collapsible_class = apply_filters(
                    'daf_filter_posts_item_collapsible_class',
                    ''
                );
            }
            $cat_inx++;
            $selected = in_array($cate_data->slug, $queryvar) ? 'checked="checked"' : '';
             $image = '';

            if ($radio_style_from == 'woo' || $radio_style == 'image_swatch') {

                $thumbnail_id = get_term_meta( $cate_data->term_id, 'thumbnail_id', true );

                $image = wp_get_attachment_url( $thumbnail_id );

            } else {

                $term_id = $cate_data->term_id;

                $image_get = get_field( $radio_swatch_acf_name, $cate_data->taxonomy . "_" . $term_id );

                $image = $image_get["url"];

            }
            $radio_options[] = array(
                'type' => 'option',
                'id' => $cate_data->term_id . '_' . $cate_data->slug . '_' . $num,
                'value' => $cate_data->slug,
                'name' => $cate_data->name,
                'selected' => $selected,
                'style' => $radio_style,
                'image' => $image,
                'cat_id'=>$cate_data->term_id,
                'input_indent' => $input_indent,
                't_cat_indent' => isset($t_cat_indent)? $t_cat_indent:'empty',
                'sub_cat_all' => $sub_cat_all,
                'cat_indent' => $cat_indent,
                'prefix' => $prefix,
                'data_parent' => $data_parent,
                'collapsible_class'=> $collapsible_class,
                'cat_sub_collapsible_prevent' => $cat_sub_collapsible_prevent,
                'parent_cat_id' => $parent_cat_id,
            );
        }
    }

    // Radio/checkbox path: match select-branch metadata for REST JSON (avoids undefined vars when $restapi is set).
    $placeholder_value = in_array( '', $queryvar, true ) ? 'selected' : '';
    $select_name         = 'tags';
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
