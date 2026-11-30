<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$custom_meta_name = $customMetaSettings["name"]["desktop"]["value"] ?? '';
$acf_name = $customMetaSettings["name"]["desktop"]["value"] ?? '';
$cat_key = $custom_meta_name;

global $wpdb;

$cache_key = 'daf_filter_posts_custom_meta_' . md5( $custom_meta_name . '_' . $post_type_choose );
$cache_group = 'daf_filter_posts_cache';
$get_cache_meta = wp_cache_get( $cache_key, $cache_group );

if ( $value_type == 'string' ) { 

    if ( false === $get_cache_meta ) {

         // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Safe query
        $meta_values_result = $wpdb->get_results( $wpdb->prepare("SELECT DISTINCT p_meta.meta_value FROM $wpdb->postmeta AS p_meta INNER JOIN $wpdb->posts posts ON p_meta.post_id=posts.ID WHERE p_meta.meta_key=%s AND posts.post_type=%s ORDER BY p_meta.meta_value ASC", $custom_meta_name, $post_type_choose) ); 
        wp_cache_set( $cache_key, $meta_values_result, $cache_group, HOUR_IN_SECONDS );

    } else {
        $meta_values_result = $get_cache_meta;
    }

} else { 

    if ( false === $get_cache_meta ) {

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Safe query
        $meta_values_result = $wpdb->get_results( $wpdb->prepare("SELECT DISTINCT p_meta.meta_value FROM $wpdb->postmeta AS p_meta INNER JOIN $wpdb->posts posts ON p_meta.post_id=posts.ID WHERE p_meta.meta_key=%s AND posts.post_type=%s ORDER BY p_meta.meta_value+0 ASC", $custom_meta_name, $post_type_choose) );
        wp_cache_set( $cache_key, $meta_values_result, $cache_group, HOUR_IN_SECONDS );
        
    } else {
        $meta_values_result = $get_cache_meta;
    }
    
} 

$meta_values = array();

if ( !empty( $meta_values_result ) ) {
    foreach ($meta_values_result as $key => $meta_obj) {
        if ( $meta_obj->meta_value != '' ) {
            $meta_values[] = $meta_obj->meta_value;    
        }                            
    }
}

$queryvar = get_query_var($custom_meta_name) ?  get_query_var($custom_meta_name)  : ( !empty( $_GET[$custom_meta_name] )?  stripcslashes(urldecode(sanitize_text_field(wp_unslash($_GET[$custom_meta_name]))))  : '' );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$selected_vals = preg_split('/(,|\|)/', $queryvar);

if ($custom_label !== '') {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = $custom_meta_name;
}

if ( !empty( $meta_values ) ) { 
    if ( $taxonomy_order == 'name' ) { 
        // Sort by natural order of strings 
        usort( $meta_values, 'strnatcmp' ); 
    } elseif ( $taxonomy_order == 'numeric' ) { 
        // Sort by numeric values 
        usort( $meta_values, function( $a, $b ) { 
            return (float)$a - (float)$b; 
        }); 
    } 
} 

do_action( 'wpml_register_single_string', 'divi-machine', 'ACF Filter Label - ' . $custom_meta_name, $custom_label_final );
if (!isset($restapi) || $restapi==false) {
?>
<div class="et_pb_contact">
<?php 
}
$placeholder_value = isset($placeholder_value) ? $placeholder_value : '';
$select_name = isset($select_name) ? $select_name : '';
$select_id = isset($select_id) ? $select_id : '';
$filtertype = isset($filtertype) ? $filtertype : '';
// if ($acf_filter_type == "select" || $acf_filter_type == "radio") {
// if ( !empty( $meta_values ) ) {

//     if ( !empty ( $exclude_option_array ) ) {
//         $meta_values = array_diff( $meta_values, $exclude_option_array );
//     }

//     if ( !empty( $include_option_array ) ) {
//         $meta_values = array_intersect( $meta_values, $include_option_array);

//         if ( empty( $meta_values ) && $hide_module_for_empty == 'on' ) {
//             $this->add_classname('hide_this');
//         }
//     }
// } else {
//     if ( $hide_module_for_empty == 'on' ) {
//         $this->add_classname( 'hide_this' );
//     }
// }
// }

if ($acf_filter_type == "select") {

    $select_multiple = '';

    $acf_type_filter = "acfselect";

    $data_type = 'select';
    $select_name = $custom_meta_name;
    $filter_option = $custom_meta_name;
    $placeholder_value = (count( $selected_vals) == 1 && $selected_vals[0] == '')?'selected':'';
    $filter_name = $custom_meta_name;
    $select_id = $custom_meta_name;
    $filtertype = "acfselect"; // why is this here?

    $select_options = array();

    if ( !empty( $meta_values ) ) {
        foreach ($meta_values as $key => $meta_value) {
            $selected = '';
            if ( in_array( $meta_value, $selected_vals ) ) {
                $selected = 'selected';
            }
            $select_options[] = array(
                'id' => $custom_meta_name,
                'value' => $meta_value,
                'name' => $meta_value,
                'selected' => $selected,
                'prefix' => '',
                'data_parent' => '',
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

} else if ($acf_filter_type == "radio") {

    $data_type = 'radio';
            
    $selected_values = isset($selected_values) && is_array($selected_values) ? $selected_values : [];
    $acf_get = isset($acf_get) && is_array($acf_get) ? $acf_get : [];
    $acf_name = isset($acf_name) ? $acf_name : '';
    $cat_key = isset($custom_meta_name) ? $custom_meta_name : '';
    $cat_parent_data = isset($cat_parent_data) ? $cat_parent_data : '';
    $get_categories = isset($get_categories) && is_array($get_categories) ? $get_categories : [];
    $radio_options = isset($radio_options) && is_array($radio_options) ? $radio_options : [];
    $radio_style = isset($radio_style) ? $radio_style : '';
    $num = isset($num) ? $num : 0;

    $radio_options = array();

    if ( !empty( $meta_values ) ) {
        foreach ($meta_values as $key => $meta_value) {
            // count($query_var_arr) == 1 && $query_var_arr[0] == '' )?'checked':''
            $selected = ( in_array( $meta_value, $selected_vals ) ) ? 'checked' : '';
            $radio_options[] = array(
                'type' => 'option',
                'id' => $custom_meta_name,
                'value' => $meta_value,
                'name' => $meta_value,
                'selected' => $selected,
                'style' => $radio_style,
                'image' => '',
                'prefix' => '',
                'data_parent' => '',
                'collapsible_class'=> '',
            );
        }
    }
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
            "radioSelectType"=>'',
            "catParentData"=>$cat_parent_data
            );
        wp_send_json($data); 
        wp_die();
    }

} else if ($acf_filter_type == "number_range") {

    $range_options = array();
    $range_type = isset($range_type) ? $range_type : 'double';
    if (!empty($meta_values)) {
        foreach ($meta_values as $key => $meta_value) {
            // if its not numberic, range type is none
            if (!is_numeric($meta_value)) {
                $range_type = 'none';
            }
        }
    }

    if ($range_type == "none") {
        echo esc_html__('Please make sure custom meta values are numeric.', 'divi-machine');
    } else {

        $range_ok = true;
    
        $data_type = "range";
        $range_type = 'double';
                
        $range_options = array();

        if ( isset( $meta_values ) ) {
            $value_array =  array_map( function( $val ) {
                return floatval( $val );
            }, $meta_values);
        } else {

        }

        if ( count( $value_array ) == 0 ) {
            echo esc_html__('Please make sure custom meta values are numeric.', 'divi-machine');
            $range_ok = false;
        } else {
            $range_options['min'] = min( $value_array );
            $range_options['max'] = max( $value_array );
        }

        $data_type = 'range'; 
        $range_id = $custom_meta_name;
        $name = $custom_meta_name;
        if (!isset($restapi) || $restapi==false) {
            require __DIR__ . '/../filter-type/number-range/index.php';
        }else{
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
} else if ($acf_filter_type == "date_range") {
    $acf_type = 'date_picker';
    $acf_get['name'] = $custom_meta_name;
    if (!isset($restapi) || $restapi==false) {
        require __DIR__ . '/../filter-type/date-range/index.php';
    } else {
        $data = array(
            "acfType"=>$acf_type,
            "acfName"=>$acf_get['name'],
            "type"=>"date",
            );
        wp_send_json($data); 
        wp_die();
    }
}
if (!isset($restapi) || $restapi==false) {
?>
</div>
<?php }