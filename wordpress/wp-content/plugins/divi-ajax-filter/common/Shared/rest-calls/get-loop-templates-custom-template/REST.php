<?php

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

// create rest endpoint to get the custom loop layout for posts
add_action( 'rest_api_init', function () {
  register_rest_route( 'divi-ajax-filter/v1', '/get-loop-templates-custom-template', array(
    'methods' => 'POST',
    'callback' => 'divi_ajax_filter_get_loop_templates_custom_template',
    'permission_callback' => '__return_true', // Make sure this endpoint is accessible
  ) );
} );

function divi_ajax_filter_get_loop_templates_custom_template( $data ) {
  $postQuery = $data->get_param('postQuery');
  $loopTemplatesCustom = $data->get_param('loopTemplatesCustom');

  $output = '';

  ob_start();

  $the_query = new WP_Query($postQuery['args']);
    
  if ($the_query->have_posts()) {
    while ($the_query->have_posts()) {
      $the_query->the_post();

      ?>
        <div class="grid-item-cont">
      <?php 
      
      if (file_exists(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/' . $loopTemplatesCustom)) {
        include(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/' . $loopTemplatesCustom);
      } else if (file_exists(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/custom-template.php')) {
        include(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/custom-template.php');
      } else {
        // if not, include the file from the plugin
        include(DE_DF_PATH . 'lib/loop-templates/'.$loopTemplatesCustom);
      }

      ?>
        </div>
      <?php

    }
  }

  wp_reset_postdata();
  
      
  $output = ob_get_clean();

  return new WP_REST_Response(array('html' => $output), 200);
}
