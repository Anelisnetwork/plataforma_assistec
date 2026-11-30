<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$queryvar = get_query_var('post_type') ? get_query_var('post_type') : (!empty($_GET['post_type']) ? stripslashes(urldecode(sanitize_text_field(wp_unslash($_GET['post_type'])))) : '');  // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$selected_post_types = preg_split('/(,|\|)/', $queryvar); // Handles comma or pipe-separated

$placeholder_value = in_array('', $selected_post_types)?'selected':'';
if ($custom_label !== ''  && $show_label =="on") {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = 'Post Types';
}
/*
$select_options[] = array(
                'id' => $cat->term_id,
                'data_parent' => $data_parent,
                'value' => $cat->slug,
                'selected' => in_array($cat->slug, $selected_cats)?'selected':'',
                'prefix' => $prefix,
                'name' => $cat->name
            );
            */

/* POST TYPE SETTINGS */
$postTypeSettings = array();
if (
    isset($module_attrs['postTypeFilter']) &&
    isset($module_attrs['postTypeFilter']['advanced']) &&
    is_array($module_attrs['postTypeFilter']['advanced'])
) {
    $postTypeSettings = $module_attrs["postTypeFilter"]["advanced"];
}
$postTypes = $postTypeSettings["postTypes"]["desktop"]["value"] ?? array();
if ( !is_array( $postTypes ) ) {
    $postTypes = array();
}

/* $postTypes will look like this
Array ( [0] => Array ( [value] => project [dragID] => b25f2e32-398d-4be1-8059-b9964633927f ) )
*/



$select_options = array();

$select_name = 'post_type';
$filter_option = 'post_type';
$data_type = 'select';
$filter_name = 'post_type';
$select_id = 'select_post_types_' . $num;
$filtertype = 'posttypes';
$cat_key = 'post_type';
$placeholder_value = 'Select Value';
$custom_label_final = $custom_label !== '' ? $custom_label : $custom_label_final;
$select_multiple = '';
foreach ( $postTypes as $option ) {
    $value = $option["value"] ?? '';
    if ( in_array( $value, $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $value, $include_option_array) ) ) {
            continue;
        }
    $pt = get_post_type_object( $value );

    $select_options[] = array(
        'id' => $value,
        'data_parent' => $option["data_parent"] ?? '',
        'value' => $value,
        'selected' => in_array( $value, $selected_post_types ) ? 'selected' : '',
        'prefix' => $option["prefix"] ?? '',
        'name' => ( $pt && isset( $pt->labels ) && isset( $pt->labels->name ) ) ? $pt->labels->name : $value
    );
}

if (!isset($restapi) || $restapi==false) {
    require __DIR__ . '/../filter-type/select/index.php';
}else{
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