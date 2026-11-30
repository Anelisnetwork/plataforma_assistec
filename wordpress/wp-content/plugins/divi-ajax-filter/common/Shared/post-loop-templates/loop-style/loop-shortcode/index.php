<?php 
// if accessed directly, exit

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function display_loop_shortcode($shortcode) {

    ob_start();
    $shortcode = '[' . $shortcode . ']';
    echo do_shortcode($shortcode);

    $layout = ob_get_clean();

    return $layout;
    
}