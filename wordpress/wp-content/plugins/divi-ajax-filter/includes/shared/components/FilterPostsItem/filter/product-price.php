<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* PRICE SETTINGS */
if(isset($module_attrs)){
    $priceSettings = $module_attrs["price"]["advanced"];
}
$max_price_type = $priceSettings["maxPrice"]["desktop"]["value"] ?? 'store';
$min_price_type = $priceSettings["minPrice"]["desktop"]["value"] ?? 'store';

$range_options = array();

// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Public filter parameter, no nonce needed (important-comment)
$product_cat  = get_query_var( 'product_cat' )?get_query_var('product_cat') : ( !empty($_GET['product_cat'])? stripslashes(urldecode(sanitize_text_field($_GET['product_cat']))) : '');

// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Public filter parameter, no nonce needed (important-comment)
$queryvar = get_query_var('product_price') ? get_query_var('product_price') : ( !empty( $_GET['product_price'] )? sanitize_text_field($_GET['product_price']) : '' );

    if ( $max_price_type == 'store' || $max_price_type == 'category' ) {
    $sql = "SELECT MAX(a.max_price) AS max_price FROM {$wpdb->wc_product_meta_lookup} a JOIN {$wpdb->posts} b ON a.product_id=b.id";
    if ( $max_price_type == 'category' && !empty( $product_cat ) ) {
        $current_cat = get_term_by( 'slug', $product_cat, 'product_cat' );
        if ( $current_cat ) {
            $current_cat_id = absint( $current_cat->term_id );
            $categories = get_categories( array( 'child_of' => $current_cat->term_id, 'taxonomy' => 'product_cat' ) );
            $cat_ids = array( $current_cat_id );
            foreach ( $categories as $cat_key => $cate_data ) {
                $cat_ids[] = absint( $cate_data->term_id );
            }
            // Sanitize all category IDs and build safe IN clause
            $cat_ids = array_map( 'absint', $cat_ids );
            $cat_ids = array_unique( $cat_ids );
            $cat_ids_escaped = implode( ',', $cat_ids );
            $sql .= " JOIN {$wpdb->term_relationships} c ON b.id = c.object_id JOIN {$wpdb->term_taxonomy} d ON c.term_taxonomy_id = d.term_taxonomy_id JOIN {$wpdb->terms} e ON d.term_id = e.term_id WHERE e.term_id IN ({$cat_ids_escaped})";
        }
    }
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Category IDs are sanitized with absint()
    $max_price = ceil( $wpdb->get_var( $sql ) );

    if ( wc_tax_enabled() && 'incl' === get_option( 'woocommerce_tax_display_shop' ) && ! wc_prices_include_tax() ) {
        $tax_class = apply_filters( 'woocommerce_price_filter_widget_tax_class', '' ); // Uses standard tax class.
        $tax_rates = WC_Tax::get_rates( $tax_class );
        
        if ( $tax_rates ) {
            $max_price = ceil( $max_price + WC_Tax::get_tax_total( WC_Tax::calc_inclusive_tax( $max_price, $tax_rates ) ) );
        }
    }

} else {
    $max_price = $range_to;
}

if ( $min_price_type == 'store' || $min_price_type == 'category' ) {

    $sql = "SELECT MIN(a.min_price) AS min_price FROM {$wpdb->wc_product_meta_lookup} a JOIN {$wpdb->posts} b ON a.product_id=b.id";

    if ( $min_price_type == 'category' && !empty( $product_cat ) ) {
        $current_cat = get_term_by( 'slug', $product_cat, 'product_cat' );
        if ( $current_cat ) {
            $current_cat_id = absint( $current_cat->term_id );
            $categories = get_categories( array( 'child_of' => $current_cat->term_id, 'taxonomy' => 'product_cat' ) );
            $cat_ids = array( $current_cat_id );
            foreach ( $categories as $cat_key => $cate_data ) {
                $cat_ids[] = absint( $cate_data->term_id );
            }
            // Sanitize all category IDs
            $cat_ids = array_map( 'absint', $cat_ids );
            $cat_ids = array_unique( $cat_ids );
            $cat_ids_escaped = implode( ',', $cat_ids );

            $product_visibility_terms = wc_get_product_visibility_term_ids();
            // Sanitize visibility term IDs
            $visibility_exclude_search = absint( $product_visibility_terms['exclude-from-search'] );
            $visibility_exclude_catalog = absint( $product_visibility_terms['exclude-from-catalog'] );
            $product_visibility_not_in = $visibility_exclude_search . ',' . $visibility_exclude_catalog;
            
            $sql .= " JOIN {$wpdb->term_relationships} c ON b.id = c.object_id JOIN {$wpdb->term_taxonomy} d ON c.term_taxonomy_id = d.term_taxonomy_id JOIN {$wpdb->terms} e ON d.term_id = e.term_id WHERE e.term_id IN ({$cat_ids_escaped}) AND b.id not in (select p_a.id from {$wpdb->posts}  p_a JOIN {$wpdb->term_relationships} r_b ON p_a.id=r_b.object_id WHERE r_b.term_taxonomy_id IN ({$product_visibility_not_in}) group by p_a.id)";
        }
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Category IDs and visibility term IDs are sanitized with absint()
    $min_price = floor( $wpdb->get_var( $sql ) );

    if ( wc_tax_enabled() && 'incl' === get_option( 'woocommerce_tax_display_shop' ) && ! wc_prices_include_tax() ) {
        $tax_class = apply_filters( 'woocommerce_price_filter_widget_tax_class', '' ); // Uses standard tax class.
        $tax_rates = WC_Tax::get_rates( $tax_class );

        if ( $tax_rates ) {
            $min_price = ceil( $min_price + WC_Tax::get_tax_total( WC_Tax::calc_inclusive_tax( $min_price, $tax_rates ) ) );
        }
    }

} else {
    $min_price = $range_from;
}

$range_from_query = $min_price;
$range_to_query = $max_price;

if ( !empty( $queryvar ) ){
    $price_arr = (explode(";", $queryvar));
    if ( is_array( $price_arr ) ) {
        if ( isset( $price_arr[1] ) ) {
            $range_from_query = $price_arr[0];
            $range_to_query = $price_arr[1];
        } else {
            $range_from_query = $price_arr[0];
            $range_to_query = '';
        }
    }
}

if ($custom_label !== ''  && $show_label =="on") {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = 'Price Range';
}

do_action( 'wpml_register_single_string', 'divi-ajax-filter', 'Product Price Filter Label', $custom_label_final );

$data_type = 'price';
$range_id = 'price';
$name = 'product_price';
$acf_name = 'product_price';
$range_options['min'] = $min_price;
$range_options['max'] = $max_price;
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
