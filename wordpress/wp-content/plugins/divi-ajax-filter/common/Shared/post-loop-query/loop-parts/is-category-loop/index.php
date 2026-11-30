<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function include_is_category_loop($de_categoryloop_term) {
    $tax_query = array();
    if ( !isset($de_categoryloop_term) ) {
        $de_categoryloop_term = get_queried_object();
        if($de_categoryloop_term){
            $tax_query = array(
                'taxonomy'  => $de_categoryloop_term->taxonomy,
                'field'     => 'slug',
                'terms'     => $de_categoryloop_term->slug,
                'operator' => 'IN'
            );
        }
    }
    return $tax_query;
}