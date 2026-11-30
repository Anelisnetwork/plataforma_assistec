<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


$product_cat  = get_query_var( 'product_cat' ) ? get_query_var('product_cat') : ( !empty($_GET['product_cat']) ? stripslashes(urldecode(sanitize_text_field(wp_unslash($_GET['product_cat']))) ) : '');   // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$product_weight = get_query_var('product_weight') ? get_query_var('product_weight') : ( !empty( $_GET['product_weight'] ) ?  stripslashes(urldecode(sanitize_text_field(wp_unslash($_GET['product_weight']))) ) : '' );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$sql = "SELECT MAX(b.meta_value) FROM {$wpdb->posts} a JOIN (SELECT * FROM {$wpdb->postmeta} WHERE meta_key='_weight') b ON a.id=b.post_id";

if ( !empty( $product_cat ) ) {
    // Sanitize product category slug
    $product_cat_slug = esc_sql( sanitize_title( $product_cat ) );
    $sql .= " JOIN {$wpdb->term_relationships} c ON a.id = c.object_id JOIN {$wpdb->term_taxonomy} d ON c.term_taxonomy_id = d.term_taxonomy_id JOIN {$wpdb->terms} e ON d.term_id = e.term_id WHERE e.slug='{$product_cat_slug}'";
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Product category slug is sanitized with sanitize_title() and esc_sql()
$max_weight = ceil( $wpdb->get_var( $sql ) );

if ( false === $max_weight_get ) {

     // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Safe query
    $max_weight = ceil( $wpdb->get_var( $sql ) );
    wp_cache_set( $cache_key, $max_weight, $cache_group, HOUR_IN_SECONDS );

} else {
    $max_weight = $max_weight_get;
}

if ( !empty( $range_to ) && $range_to != '800' ) {
    $max_weight = $range_to;
}

$min_weight = (!empty( $range_from ) && $range_from < $max_weight)?$range_from:0;

$range_from_query = 0;
$range_to_query = $max_weight;
if ( !empty( $product_weight ) ){
    $weight_arr = (explode(";", $product_weight));
    if ( is_array( $weight_arr ) ) {
        if ( isset( $weight_arr[1] ) ) {
            $range_from_query = $weight_arr[0];
            $range_to_query = $weight_arr[1];
        } else {
            $range_from_query = $weight_arr[0];
            $range_to_query = '';
        }
    }
}

if ($custom_label !== ''  && $show_label =="on") {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = 'Weight Range';
}

do_action( 'wpml_register_single_string', 'divi-machine', 'Product Weight Filter Label', $custom_label_final );

$data_type = 'range';
$range_id = 'weight';
$name = 'product_weight';
$acf_name = 'product_weight';
$range_options['min'] = $min_weight; 
$range_options['max'] = $max_weight;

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
            "min"=>$min_price,
            "max"=>$max_price
            );
        wp_send_json($data); 
        wp_die();
}