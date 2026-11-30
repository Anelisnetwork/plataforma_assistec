<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* PRODUCT ATTRIBUTE SETTINGS */
if(isset($module_attrs)){
    $productAttributeSettings = $module_attrs["productAttributeFilter"]["advanced"];
}
$attribute_swatch = $productAttributeSettings["swatches"]["desktop"]["value"] ?? 'off';
$product_attribute = $productAttributeSettings["attribute"]["desktop"]["value"] ?? 'none';
$radio_style_from = $swatchSettings["source"]["desktop"]["value"] ?? 'woo';
$radio_swatch_acf_name = $swatchSettings["acfName"]["desktop"]["value"] ?? 'radio';
$cat_tag_display_mode = $taxonomySettings["catDisplay"]["desktop"]["value"] ?? 'all_cat_sub';
if(empty($product_attribute) || $product_attribute == 'none'){
  printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( "Error: Please select Product Attribute.", 'divi-ajax-filter' ) );
  return;
}

// GET AVAILABLE PRO ATTR
// 1) First we get the term query
if ($only_show_avail == "on") {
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
        $terms_post = get_the_terms( $item->ID , $product_attribute );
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

// GET AVAILABLE PRO ATTR
$tax_orderby = 'term_id';

if ( $taxonomy_order != 'numeric' && $taxonomy_order != 'id' ) {
    $tax_orderby = $taxonomy_order;
}

// Ensure taxonomy has 'pa_' prefix, but don't append if it already exists
$product_taxonomy = (strpos($product_attribute, 'pa_') === 0) ? $product_attribute : 'pa_' . $product_attribute;

$terms_array = array(
    'taxonomy' => $product_taxonomy,
    'hide_empty' => $cat_tag_hide_empty_dis,
    'include' => $avail_terms,
    'orderby' => $tax_orderby,
    'order'   => 'ASC'
);

$terms = get_terms( $terms_array );


if ( $taxonomy_order == 'numeric' ) {

    usort( $terms, function($a, $b) {
        return strnatcmp( $a->name, $b->name );
    });
}

$name = str_replace( 'pa_', '', wc_sanitize_taxonomy_name( $product_attribute ) );
$taxonomy_array = wc_get_attribute_taxonomies();
$taxonomies = wp_list_pluck( $taxonomy_array, 'attribute_label', 'attribute_name' );
$taxonomy_types = wp_list_pluck( $taxonomy_array, 'attribute_type', 'attribute_name' );

if ($custom_label !== '') {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = $taxonomies[$name];
}

do_action( 'wpml_register_single_string', 'divi-ajax-filter', 'Product Attribute Filter Label - ' . $product_attribute, $custom_label_final );
$product_attribute = 'pa_'.$name;
$queryvar = get_query_var( $product_attribute ) ? get_query_var( $product_attribute ) : ( !empty( $_GET[$product_attribute] ) ? stripslashes( urldecode( sanitize_text_field( wp_unslash( $_GET[$product_attribute] ) ) ) ) : '' );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended

if ( !empty( $terms ) ) {
    $term_slugs = wp_list_pluck( $terms, 'slug' );
    
    if ( !empty ( $exclude_option_array ) ) {
        $term_slugs = array_diff( $term_slugs, $exclude_option_array );
    }

    if ( !empty( $include_option_array ) ) {
        $term_slugs = array_intersect( $term_slugs, $include_option_array);

        if ( empty( $term_slugs ) && $hide_module_for_empty == 'on' ) {
            add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
        }
    }
} else {
    if ( $hide_module_for_empty == 'on' ) {
       add_filter('modify_classes_filterpostitem', 'add_hide_class_for_filters');
    }
}


// if swatches is on else do the normal filter

if ( $attribute_swatch == 'on' ){
    if (!isset($restapi) || $restapi==false) { 
        require __DIR__ . '/../filter-type/attr-swatches/index.php';
    } else {
        $terms_arr=array();
        if ( !empty( $terms ) ) {
        foreach ($terms as $term_data) {
            if ( in_array( $term_data->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $term_data->slug, $include_option_array) ) ) {
                continue;
            }
            $value = get_term_meta( $term_data->term_id, 'product_attribute_'.$taxonomy_types[$name], TRUE );
            $term_data->meta_value = $value;
            $terms_arr[]=$term_data;
            }
        }
        $data = array(
            "type"=>"swatch",
            "label"=>$custom_label_final,
            "name"=>$name,
            "taxonomyType"=>$taxonomy_types[$name],
            "productAttribute"=>$product_attribute,
            "terms"=>$terms_arr,
            "exclude"=>$exclude_option_array,
            "include"=>$include_option_array
        );
        wp_send_json($data);
        wp_die();
    }
} else {

    if ($acf_filter_type == "select") {
    
        $selected_cats = preg_split('/(,|\|)/', $queryvar);

        // et_pb_contact_field
        $filter_option = $product_attribute; // data-filter-option
        $placeholder_value = in_array('', $selected_cats)?'selected':'';
        $data_type = 'select'; // data-type
        // select
        $select_name = $product_attribute; // name
        $filter_name = $product_attribute; // data-filter-name
        $cat_key = $select_name;
        $select_id = $product_attribute; // id
        $filtertype = 'customtag'; // data-filtertype
        $select_multiple = '';
    
        $select_options = array();
        if ($terms){
            foreach ($terms as $taxonomy_term) {

                if ( in_array( $taxonomy_term->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $taxonomy_term->slug, $include_option_array) ) ) {
                    continue;
                }
                $select_options[] = array(
                    'id' => $taxonomy_term->term_id,
                    'data_parent' => '',
                    'value' => $taxonomy_term->slug,
                    'selected' => in_array($taxonomy_term->slug, $selected_cats)?'selected':'',
                    'prefix' => '',
                    'name' => $taxonomy_term->name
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
        $term_min = 999999999;
        $term_max = 0;
        $data_type = 'range';
        $acf_name = $name;
        $range_id = $product_attribute;

        foreach ($terms as $taxonomy_term) {
            $term_slug = $taxonomy_term->slug;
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
                    "min"=>$range_from,
                    "max"=>$range_to
                );
                wp_send_json($data);
                wp_die();
            }

        } else {
            echo '<p>' . esc_html__( 'This attribute contains non numeric value.', 'divi-ajax-filter' ) . '</p>';
        }
    
    } else {
        $selected_values = preg_split('/(,|\|)/', $queryvar);
        $queryvar = preg_split('/(,|\|)/', $queryvar); 
        $acf_get = isset($acf_get) && is_array($acf_get) ? $acf_get : [];
        $acf_name = isset($acf_name) ? $acf_name : '';
        $cat_key = $product_attribute;
        $custom_tax_choose = isset($custom_tax_choose) ? $custom_tax_choose : '';
        $cat_parent_data = isset($cat_parent_data) ? $cat_parent_data : '';
        $get_categories = isset($get_categories) && is_array($get_categories) ? $get_categories : [];
        $radio_options = isset($radio_options) && is_array($radio_options) ? $radio_options : [];
        $radio_style = isset($radio_style) ? $radio_style : '';
        $num = isset($num) ? $num : 0;

        if ($terms) {
            foreach ($terms as $taxonomy_term) {
                if (in_array($taxonomy_term->slug, $exclude_option_array) || (!empty($include_option_array) && !in_array($taxonomy_term->slug, $include_option_array))) {
                    continue;
                }

                $selected = in_array($taxonomy_term->slug, $queryvar) ? 'checked="checked"' : '';
                $image = '';
                if ($radio_style_from == 'woo' || $radio_style == 'image_swatch') {
                    $thumbnail_id = get_term_meta( $taxonomy_term->term_id, 'thumbnail_id', true );
                    $image = wp_get_attachment_url( $thumbnail_id );
                } else {
                    $term_id = $taxonomy_term->term_id;
                    $image_get = get_field( $radio_swatch_acf_name, $taxonomy_term->taxonomy . "_" . $term_id );
                    $image = $image_get["url"];
                }
                $radio_options[] = array(
                    'type' => 'option',
                    'id' => $taxonomy_term->term_id . '_' . $taxonomy_term->slug . '_' . $num,
                    'value' => $taxonomy_term->slug,
                    'name' => $taxonomy_term->name,
                    'selected' => $selected,
                    'style' => $radio_style,
                    'image' => $image,
                    'prefix' => '',
                    'data_parent' => '',
                    'collapsible_class'=> '',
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
}