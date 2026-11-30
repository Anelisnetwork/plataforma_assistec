<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

require_once dirname( __DIR__, 2 ) . '/daf-field-compat.php';

if ( ! function_exists( 'sorting_acf_date_picker' ) ) {

function sorting_acf_date_picker($acf_date_picker_field, $acf_date_picker_method, $acf_date_picker_custom_day, $order_asc_desc) {
  $meta_query = [];
  $acf_get = daf_loop_get_field_object( $acf_date_picker_field );
  if ( empty( $acf_get ) || ! is_array( $acf_get ) || empty( $acf_get['name'] ) ) {
    return array();
  }
  $field_orderby = 'meta_value_num';
  $meta_type = 'DATE';
  if ( $acf_get['type'] == 'date_time_picker' ) {
    $field_orderby = 'meta_value';
    $meta_type = 'DATETIME';
  }

  if ($acf_date_picker_method == 'today') {

    $args['meta_key'] = $acf_get['name'];
    $args['orderby'] = array( $field_orderby => $order_asc_desc);
    //$args['order'] = $order_asc_desc;//'ASC';

    $meta_query[] = array(
      'key' => $acf_get['name'],
      'compare' => '=',
      'value' => gmdate("Y-m-d"),
      'type' => 'DATE'
    );

    /* if ($acf_get['type'] == 'date_time_picker') {
      $args['meta_type'] = 'DATETIME';
    } */
  } elseif ($acf_date_picker_method == 'today_future') {

    $args['meta_key'] = $acf_get['name'];
    $args['orderby'] = array( $field_orderby => $order_asc_desc );
    //$args['order'] = $order_asc_desc;//'ASC';

    $meta_query[] = array(
      'key' => $acf_get['name'],
      'compare' => '>=',
      'value' => gmdate("Y-m-d"),
      'type' => $meta_type
    );
    if ($acf_get['type'] == 'date_time_picker') {
      $args['meta_type'] = 'DATETIME';
    }
  } elseif ($acf_date_picker_method == 'today_30') {

            $args['meta_key'] = $acf_get['name'];
    $args['orderby'] = array( $field_orderby => $order_asc_desc );
    //$args['order'] = $order_asc_desc;//'ASC';

    $meta_query[] = array(
    'key' => $acf_get['name'],
    'compare' => '>=',
    'value' => gmdate("Y-m-d"),
    'type' => $meta_type
    );

            $meta_query[] = array(
      'key' => $acf_get['name'],
      'compare' => '<=',
      'value' => gmdate("Y-m-d", strtotime("+".$acf_date_picker_custom_day." days")),
      'type' => $meta_type
            );
    if ($acf_get['type'] == 'date_time_picker') {
      $args['meta_type'] = 'DATETIME';
    }
  } elseif ($acf_date_picker_method == 'before_today') {
        
    $args['meta_key'] = $acf_get['name'];
    $args['orderby'] = array( $field_orderby => $order_asc_desc );
    //$args['order'] = $order_asc_desc;

    $meta_query[] = array(
      'key' => $acf_get['name'],
      'compare' => '<',
      'value' => gmdate('Y-m-d'),
      'type' => $meta_type
    );
    /* if ($acf_get['type'] == 'date_time_picker') {
      $args['meta_type'] = 'DATETIME';
    } */
  } elseif ($acf_date_picker_method == 'last_week') {
        
    $args['meta_key'] = $acf_get['name'];
    $args['orderby'] = array( $field_orderby => $order_asc_desc );
    //$args['order'] = $order_asc_desc;

    $meta_query[] = array(
      'key' => $acf_get['name'],
      'compare' => 'BETWEEN',
      'value' => array(gmdate("Y-m-d", strtotime("-7 days")), gmdate("Y-m-d")),
      'type' => $meta_type
    );
    if ($acf_get['type'] == 'date_time_picker') {
      $args['meta_type'] = 'DATETIME';
    }
  } elseif ($acf_date_picker_method == 'past_30') {
        
    $args['meta_key'] = $acf_get['name'];
    $args['orderby'] = array( $field_orderby => $order_asc_desc );
    //$args['order'] = $order_asc_desc;

    $meta_query[] = array(
      'key' => $acf_get['name'],
      'compare' => 'BETWEEN',
      'value' => array(gmdate("Y-m-d", strtotime("-".$acf_date_picker_custom_day." days")), gmdate('Y-m-d',strtotime("-1 days"))),
      'type' => $meta_type
    );
    if ($acf_get['type'] == 'date_time_picker') {
      $args['meta_type'] = 'DATETIME';
    }
  } else {

    if ($acf_get['type'] == 'date_time_picker') {
                $args['orderby'] = array( 'meta_value' => $order_asc_desc );
      $args['meta_type'] = 'DATETIME';
    } else if ( $acf_get['type'] == 'date_picker' ) {
              $args['orderby'] = array( 'meta_value_num' => $order_asc_desc );
    } else {
                $args['orderby'] = array( 'meta_value' => $order_asc_desc );
    }
    $args['meta_key'] = $acf_get['name'];
    //$args['order'] = $order_asc_desc;

  }

  $args['meta_query'] = $meta_query;

  return ($args);

}

}
