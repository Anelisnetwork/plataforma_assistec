<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

if ( ! function_exists( 'include_taxonomy_query' ) ) {

function include_taxonomy_query($custom_tax_choose, $include_taxomony) {
    
    $tax_query = array( 'relation' => 'AND' );
    $include_taxomony = !is_array($include_taxomony)? explode(',', $include_taxomony) : $include_taxomony;

    if ($include_taxomony && count($include_taxomony) > 0) {
        $tax_query = array(
            'taxonomy'  => $custom_tax_choose,
            'field'     => 'slug',
            'terms'     => $include_taxomony,
            'operator' => 'IN'
        );          
    }
    return $tax_query;
}

}
