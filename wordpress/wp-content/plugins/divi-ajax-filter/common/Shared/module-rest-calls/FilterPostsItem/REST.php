<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route('divi-ajax-filter/v1', '/get-filter-options', [
        'methods' => 'GET',
        'callback' => 'divi_ajax_filter_get_filter_options',
        'permission_callback' => '__return_true'
    ]);
});

add_action('rest_api_init', function () {
    register_rest_route('divi-ajax-filter/v1', '/get-product-attributes', [
        'methods' => 'GET',
        'callback' => 'divi_ajax_filter_get_filter_product_attribute_options',
        'permission_callback' => '__return_true'
    ]);
});

add_action('rest_api_init', function () {
    register_rest_route('divi-ajax-filter/v1', '/get-filter-chosen', [
        'methods' => 'POST',
        'callback' => 'divi_ajax_filter_get_filter_chosen',
        'permission_callback' => '__return_true'
    ]);
});

function divi_ajax_filter_get_filter_chosen($data) {

  return \DEAF\Modules\FilterPostsItem\Renderer::getChildrenData($data->get_param('attrs')); 
}

function divi_ajax_filter_get_filter_options($data) {

    $filterOptions = array();

    $filterOptions['category'] = array('label' => 'Categories');
    $filterOptions['tags'] = array('label' => 'Tags');
    $filterOptions['search'] = array('label' => 'Search');
    $filterOptions['taxonomy'] = array('label' => 'Taxonomy');
    $filterOptions['custom_meta'] = array('label' => 'Custom Meta');
    $filterOptions['posttypes'] = array('label' => 'Post Types');

    if ( function_exists( 'acf_get_field_groups' ) ){
        $filterOptions['acf'] = array('label' => 'ACF Fields');
        $filterOptions['acf_map'] = array('label' => 'ACF Map Radius Search');
    }

    if ( class_exists('WooCommerce') ){
        $filterOptions['productattr'] = array('label' => 'Product Attributes');
        $filterOptions['stock_status'] = array('label' => 'Stock Status');
        $filterOptions['productprice'] = array('label' => 'Product Price');
        $filterOptions['productweight'] = array('label' => 'Product Weight');
        $filterOptions['productrating'] = array('label' => 'Product Rating');
        // $filterOptions['product_variation'] = array('label' => 'Product Variation');
    }    

    // Directly use json_encode with JSON_UNESCAPED_SLASHES
    return new WP_REST_Response(json_decode(json_encode($filterOptions, JSON_UNESCAPED_SLASHES)), 200);
}

function divi_ajax_filter_get_filter_product_attribute_options($data) {

  $filterOptions = array();

  if ( class_exists('WooCommerce') ){

    $filterOptions['none'] = array('label' => 'Please select an Product Attribute');
    
    $attribute_taxonomies = wc_get_attribute_taxonomies();

    if ( !empty($attribute_taxonomies) ){
      foreach ( $attribute_taxonomies as $tax ){
        $filterOptions[$tax->attribute_name] = array('label' => $tax->attribute_label);
      }
    }

  }

  // Directly use json_encode with JSON_UNESCAPED_SLASHES
  return new WP_REST_Response(json_decode(json_encode($filterOptions, JSON_UNESCAPED_SLASHES)), 200);

}
