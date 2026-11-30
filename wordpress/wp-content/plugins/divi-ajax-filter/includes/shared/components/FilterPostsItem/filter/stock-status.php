<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$daf_radio_style_from = $swatchSettings["source"]["desktop"]["value"] ?? 'woo';
$daf_radio_swatch_acf_name = $swatchSettings["acfName"]["desktop"]["value"] ?? 'radio';

$daf_queryvar = get_query_var('stock_status') ? get_query_var('stock_status') : ( !empty( $_GET['stock_status'] ) ? sanitize_text_field( wp_unslash( $_GET['stock_status'] ) ) : '' );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$daf_cat_key = 'stock_status';
if ($custom_label !== ''  && $show_label =="on") {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = 'Stock Status';
}

do_action( 'wpml_register_single_string', 'divi-ajax-filter', 'Stock Status Filter Label', $custom_label_final );

$daf_terms = wc_get_product_stock_status_options();

if ($acf_filter_type == "select") {

    $select_options = array();

    // et_pb_contact_field
    $filter_option = 'stock_status'; // data-filter-option
    $placeholder_value = $select_placeholder; // data-placeholder-value
    $data_type = 'select'; // data-type
    // select
    $select_name = 'stock_status'; // name
    $filter_name = 'stock_status'; // data-filter-name
    $select_id = 'stock_status_'; // id
    $filtertype = 'divi-checkboxsingle'; // data-filtertype
    $select_multiple = '';

    if ( !empty($daf_terms) ) {
        foreach ( $daf_terms as $daf_key=>$daf_taxonomy_term ) {
           

            $daf_term_value = ($daf_taxonomy_term == "")?esc_html__('Stock Status', 'divi-ajax-filter'):$daf_taxonomy_term;
            // make variable , lowercase and replace spaces with underscores
            $daf_taxonomy_term = strtolower(str_replace(' ', '_', $daf_taxonomy_term));
            $daf_taxonomy_term_val = strtolower(str_replace('_', '', $daf_taxonomy_term));
            $daf_selected = ($daf_taxonomy_term_val == $daf_queryvar) ? 'selected' : '';
            $select_options[] = array(
                'id' => 'stock_status_' . $daf_taxonomy_term . '_' . $num,
                'data_parent' => '',
                'value' => $daf_key,
                'selected' => $daf_selected,
                'prefix' => '',
                'name' => $daf_term_value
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
            "catKey"=>$daf_cat_key
            );
        wp_send_json($data);
        wp_die();
    }

} else if ( $acf_filter_type == "radio" ) {

    $daf_queryvar = preg_split('/(,|\|)/', $daf_queryvar);
    $selected_values = isset($selected_values) && is_array($selected_values) ? $selected_values : [];
    $acf_get = isset($acf_get) && is_array($acf_get) ? $acf_get : [];
    $acf_name = isset($acf_name) ? $acf_name : '';
    $custom_tax_choose = isset($custom_tax_choose) ? $custom_tax_choose : '';
    $cat_parent_data = isset($cat_parent_data) ? $cat_parent_data : '';
    $get_categories = isset($get_categories) && is_array($get_categories) ? $get_categories : [];
    $radio_options = isset($radio_options) && is_array($radio_options) ? $radio_options : [];
    $radio_style = isset($radio_style) ? $radio_style : '';
    $num = isset($num) ? $num : 0;

    if ($daf_terms) {
        foreach ( $daf_terms as $daf_key=>$daf_taxonomy_term ) {
            

            $daf_term_value = ($daf_taxonomy_term == "")?esc_html__('Stock Status', 'divi-ajax-filter'):$daf_taxonomy_term;
            // make variable , lowercase and replace spaces with underscores
            $daf_taxonomy_term = strtolower(str_replace(' ', '_', $daf_taxonomy_term));
            $daf_taxonomy_term_val = strtolower(str_replace('_', '', $daf_taxonomy_term));
            
            $daf_selected = ($daf_taxonomy_term_val == $daf_queryvar) ? 'checked="checked"' : '';
            
            $radio_options[] = array(
                'type' => 'option',
                'id' => 'stock_status_' . $daf_taxonomy_term . '_' . $num,
                'value' => $daf_key,
                'name' => $daf_term_value,
                'selected' => $daf_selected,
                'style' => $radio_style,
               'image' => $radio_style == 'image_swatch' ? wp_get_attachment_url(get_term_meta($daf_taxonomy_term->term_id, 'thumbnail_id', true)) : '',
                'prefix' => '',
                'data_parent' => '',
                'collapsible_class'=> '',
            );
        }
        
    }

    $radio_select_type = "fake";
    if (!isset($restapi) || $restapi==false) {
        require __DIR__ . '/../filter-type/radio/index.php';
    }else{
        $data = array(
            "label"=>$custom_label_final,
            "value"=>$placeholder_value,
            "name"=>$select_name,
            "id"=>$select_id,
            "filtertype"=>$filtertype,
            "type"=>$acf_filter_type,
            "options"=>$radio_options,
            "catKey"=>$daf_cat_key,
            "radioSelectType"=>$radio_select_type,
            "catParentData"=>$cat_parent_data
            );
        wp_send_json($data); 
        wp_die();
    }
}
