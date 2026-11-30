<?php

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}
use ET\Builder\FrontEnd\Module\Style;
// create rest endpoint to get the custom loop layout for posts
add_action( 'rest_api_init', function () {
  register_rest_route( 'divi-ajax-filter/v1', '/get-custom-loop-layout', array(
    'methods' => 'POST',
    'callback' => 'divi_ajax_filter_get_custom_loop_layout',
    'permission_callback' => '__return_true', // Make sure this endpoint is accessible
  ) );
} );

function divi_ajax_filter_get_custom_loop_layout( $data ) {
  $postQuery = $data->get_param('postQuery');
  $loopLayout = $data->get_param('loopLayout');
  $noResultsText = $data->get_param('noResultsText');
  $noResultsLayout = $data->get_param('noResultsLayout');
  $posts = false;
  $output = '';

  ob_start();

  $the_query = new WP_Query($postQuery['args']);
    
  if ($the_query->have_posts()) {
    if($loopLayout !== 'none') {
    while ($the_query->have_posts()) {
      $the_query->the_post();
      $current_post_id = get_the_ID();
      $current_post_type = get_post_type( $current_post_id );
      
      // Get terms for filtering classes
      $terms = wp_get_object_terms( $current_post_id, get_object_taxonomies( $current_post_type ) );
      $terms_array = array();
      if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term_obj ) {
          $terms_array[] = $term_obj->taxonomy . '-' . $term_obj->slug;
        }
      }
      $terms_string = implode( " ", $terms_array );

      ?>
        <li class="grid-col dmach-grid-item <?php echo esc_attr( $terms_string ); ?> post_id_<?php echo esc_attr( $current_post_id ); ?>" data-id="<?php echo esc_attr( $current_post_id ); ?>" data-posttype="<?php echo esc_attr( $current_post_type ); ?>">
      <?php 

      $loop_layout_content_id = $loopLayout; 
      $loop_layout_post = get_post($loop_layout_content_id);

      if ($loop_layout_post) {

        $loop_layout_content = apply_filters('the_content', $loop_layout_post->post_content);
     
      echo wp_kses_post($loop_layout_content);
      }
      if ( class_exists( Style::class ) ) {
        $internal_style = Style::render( 'default', 'module', 'post' );
        if ( $internal_style ) { ?>

          <style id="de-vb-archive-loop-style" type="text/css">
              <?php echo esc_html( $internal_style ); ?>
          </style>  
        <?php }
        // Reset so next post starts counters from 0 again.
        Style::reset();
      }
      ?>
        </li>
      <?php

    }
    } else {
      echo "No layout has been selected.";
    }
    $posts=true;
  } else {
    $posts=false;
    if( $noResultsLayout !== 'none') {
        $loop_layout_content_id = $noResultsLayout; 
        $loop_layout_post = get_post($loop_layout_content_id);
        $loop_layout_content = apply_filters('the_content', $loop_layout_post->post_content);
        echo wp_kses_post($loop_layout_content);
        if ( class_exists( Style::class ) ) {
          $internal_style = Style::render( 'default', 'module', 'post' );
          if ( $internal_style ) { ?>
          <style id="de-vb-archive-loop-style" type="text/css">
              <?php echo esc_html( $internal_style ); ?>
          </style>  
        <?php }
      }
    } else {
        echo '<div class="divi-filter-loop-container default-layout">
                    <div class="no-results-layout">
                    '.wp_kses_post($noResultsText).'
                    </div>
                </div>';
    }
  }

  wp_reset_postdata();
  
      
  $output = ob_get_clean();

  return new WP_REST_Response(array('html' => $output,'posts'=>$posts), 200);
}
