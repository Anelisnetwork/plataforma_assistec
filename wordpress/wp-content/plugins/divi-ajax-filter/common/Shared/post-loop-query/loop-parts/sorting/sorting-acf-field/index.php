<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function sorting_acf_field($acf_sort_field, $acf_sort_type, $order_asc_desc) {

  $acf_get = get_field_object($acf_sort_field);
  if ( $acf_sort_type == 'string' ) {
            $args['orderby'] = array( 'meta_value' => $order_asc_desc );
  } else if ( $acf_sort_type == 'numeric') {
            $args['orderby'] = array( 'meta_value_num' => $order_asc_desc );
            $args['meta_type'] = 'NUMERIC';
  }

  $args['meta_key'] = $acf_get['name'];

  return $args;
}