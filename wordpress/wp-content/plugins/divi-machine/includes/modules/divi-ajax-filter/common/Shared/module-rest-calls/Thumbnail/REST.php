<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

require_once DE_DF_PATH . 'includes/restcalls/shared/rest-utilities.php';

// create rest end point to get the post title from the first post
add_action( 'rest_api_init', function () {
    register_rest_route( 'divi-ajax-filter/v1', '/get-thumbnail-sizes', array(
        'methods' => 'GET',
        'callback' => 'divi_ajax_filter_get_thumbnail_sizes',
        'permission_callback' => 'daf_rest_editor_permission'
    ) );
} );

// create rest end point to get the post title from the first post
add_action( 'rest_api_init', function () {
    register_rest_route( 'divi-ajax-filter/v1', '/get-thumbnail-preview', array(
        'methods' => 'GET',
        'callback' => 'divi_ajax_filter_get_thumbnail_preview',
        'permission_callback' => 'daf_rest_editor_permission'
    ) );
} );

if ( ! function_exists( 'divi_ajax_filter_get_thumbnail_sizes' ) ) {

function divi_ajax_filter_get_thumbnail_sizes( $data ) {
  
  $sizes   = get_intermediate_image_sizes();

  // need to save each size as ['size_name'] = array('label' => 'Size Name')
  $thumbnail_sizes = array();

  // add full
  $thumbnail_sizes['full'] = array(
    'label' => de_daf_wpml_register_and_translate(
      'Divi Machine - Thumbnail',
      'rest.thumbnail_size.full',
      'Full'
    ),
  );

  foreach ($sizes as $size) {
    $thumbnail_sizes[$size] = array('label' => $size);
  }

  // remove duplicates
  $thumbnail_sizes = array_unique($thumbnail_sizes, SORT_REGULAR);

  return new WP_REST_Response( $thumbnail_sizes, 200 );
  
}

function divi_ajax_filter_get_thumbnail_preview( WP_REST_Request $request ) {
    global $de_loop_variable, $post, $de_categoryloop_term;
    $is_product = false;
    $image_src = '';
    $url = '';
    $thumbnail = '';
    $enableTitleTag = isset( $enableTitleTag ) ? $enableTitleTag : 'off';
    
    $param = (array) $request->get_params();
    $slug = isset( $param['post_slug'] ) ? trim( (string) $param['post_slug'], '/' ) : ''; // remove leading/trailing slashes
    $path_parts = explode('/', $slug);
    $slug = array_pop($path_parts); 
    $thumbnail_size = isset( $param['thumbnailSize'] ) ? sanitize_text_field( $param['thumbnailSize'] ) : 'full';
    $post_id = isset( $param['pageIdNumber'] ) ? absint( $param['pageIdNumber'] ) : 0;
    $flipImageACF = isset( $param['flipImageACF'] ) ? sanitize_text_field( $param['flipImageACF'] ) : '';
    $page_post_meta_backup = get_post_meta($post_id, '_daf_post_type', true);
   
    // Try all public post types
    $public_post_types = get_post_types(['public' => true], 'names');
    
    $args = array(
      'post_type'      => $page_post_meta_backup ? $page_post_meta_backup : $public_post_types,
      'posts_per_page' => 1,
    );

    $posts = get_posts($args);
    query_posts($args); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- Legacy; TODO: refactor to WP_Query
    if (have_posts()) {
      while (have_posts()) {
            the_post();
            // Get thumbnail
            $thumbnail = get_the_post_thumbnail_url( $post->ID, $thumbnail_size );
            $url = get_permalink( $post->ID );
            $post_id = $post->ID;
            if($thumbnail) {
                break;
            }
        }
    } else {
        return new WP_REST_Response([
            'error' => 'Post not found for slug: ' . $slug,
        ], 404);
    }
    if ( class_exists('woocommerce') ) {
      global $product;
      if ( $page_post_meta_backup == 'product' ) {
          $is_product = true;
      }
    }
    if ($is_product) {
      $product = wc_get_product( $post_id );
      if ( ! ( $product instanceof WC_Product ) ) {
          return new WP_REST_Response( array('thumbnail'=>$thumbnail, 'image_src'=>$image_src, 'url'=>$url), 200 );
      }
      $attachment_ids = $product->get_gallery_image_ids();
      
      $image_info  = "";
      $image_src   = "";
      $h           = "";
      $w           = "";
      $image_title = "";
      $image_alt   = "";
      if (class_exists('ACF')) {
            $acf_get = get_field_object($flipImageACF);
            if ("" == $acf_get) {
                if (!empty($attachment_ids)) {
                    $image_info          = wp_get_attachment_image_src($attachment_ids[0], $thumbnail_size);
                    $attachment_first[1] = get_post_thumbnail_id($post_id);
                    $attachment          = wp_get_attachment_image_src($attachment_first[1], $thumbnail_size);
                    $w                   = $attachment[1];
                    $h                   = $attachment[2];

                    if ("on" == $enableTitleTag) {
                        $image_title = get_the_title($attachment_ids[0]);
                    } else {
                        $image_title = "";
                    }
                    $image_alt = get_post_meta($attachment_ids[0], '_wp_attachment_image_alt', true);
                    $image_src = $image_info[0];
                }
            } else {
                if (is_array($acf_get)) {
                    $acf_type = $acf_get['type'];
                    $image    = null;
                    if (!empty($acf_get['parent']) && get_post_type($acf_get['parent']) != 'acf-field-group') {
                        $parent_object     = get_post($acf_get['parent']);
                        $parent_object_key = ( $parent_object instanceof WP_Post ) ? $parent_object->post_name : '';
                        if ( $parent_object_key !== '' && have_rows($parent_object_key, get_the_ID())) {
                            while (have_rows($parent_object_key)):
                                the_row();
                                $image = get_sub_field($flipImageACF);
                            endwhile;
                        }
                    } else {
                        $image = get_field($flipImageACF);
                    }

                    // if image is empty and woocommerce is active, try get the parent ID as this could be a variation
                    if ("" == $image && class_exists('woocommerce')) {
                        global $product;

                        if (isset($product) && $product instanceof WC_Product && $product->get_id() == $post_id) {
                            $child_product_id = $product->get_id();
                        }

                        $child_product_id = isset($child_product_id) ? absint($child_product_id) : 0;
                        if ( $child_product_id <= 0 ) {
                            $image = get_field($flipImageACF);
                        }
                        $variation = get_post($child_product_id);
                        
                        if ($variation && $variation->post_type == 'product_variation') {
                            $parent_product_id = $variation->post_parent;
                            if ($parent_product_id != 0) {
                                $image = get_field($flipImageACF, $parent_product_id);
                            }
                        } else {
                            $image = get_field($flipImageACF, $child_product_id);
                        }
                    }

                    if ("image" == $acf_type) {
                        $return_format = $acf_get['return_format'];
                        if ("array" == $return_format) {
                            $thumb      = wp_get_attachment_image_src($image['id'], $thumbnail_size);
                            $srcset     = wp_get_attachment_image_srcset($image['id'], $thumbnail_size);
                            $image_info = esc_url($thumb[0]);
                            $alt        = esc_attr($image['alt']);
                            $title      = esc_attr($image['caption']);
                        } else if ("id" == $return_format) {
                            $thumb      = wp_get_attachment_image_src($image, $thumbnail_size);
                            $srcset     = wp_get_attachment_image_srcset($image, $thumbnail_size);
                            $image_info = esc_url($thumb[0]);
                            $alt        = "";
                            $title      = "";
                        } else if ("url" == $return_format) {
                            $image_info = $image;
                            $srcset     = "";
                            $alt        = "";
                            $title      = "";
                        }

                        if ("on" == $enableTitleTag) {
                            $title = $title;
                        } else {
                            $title = "";
                        }
                    }
                    $image_src = is_string($image_info) ? $image_info : '';
                }
            }
            if ("" == $image_src) {
                if (!empty($attachment_ids)) {
                    $image_info          = wp_get_attachment_image_src($attachment_ids[0], $thumbnail_size);
                    $attachment_first[1] = get_post_thumbnail_id($product->get_id());
                    $attachment          = wp_get_attachment_image_src($attachment_first[1], $thumbnail_size);
                    $w                   = $attachment[1];
                    $h                   = $attachment[2];

                    if ("on" == $enableTitleTag) {
                        $image_title = get_the_title($attachment_ids[0]);
                    } else {
                        $image_title = "";
                    }
                    $image_alt = get_post_meta($attachment_ids[0], '_wp_attachment_image_alt', true);
                    $image_src = $image_info[0];
                }
            }
        }
    }else if (class_exists('ACF')) {

              $acf_get = get_field_object($flipImageACF);

                if (is_array($acf_get)) {

                  $acf_type = $acf_get['type'];
                  $image    = null;
                  if (!empty($acf_get['parent']) && get_post_type($acf_get['parent']) != 'acf-field-group') {
                      $parent_object     = get_post($acf_get['parent']);
                      $parent_object_key = ( $parent_object instanceof WP_Post ) ? $parent_object->post_name : '';
                      if ($parent_object_key !== '' && have_rows($parent_object_key, get_the_ID())) {
                          while (have_rows($parent_object_key)):
                              the_row();
                              $image = get_sub_field($flipImageACF);
                          endwhile;
                      }
                  } else {
                      $image = get_field($flipImageACF);
                  }

                    if ("image" == $acf_type) {
                      $return_format = $acf_get['return_format'];
                      if ("array" == $return_format) {
                          $thumb      = wp_get_attachment_image_src($image['id'], $thumbnail_size);
                          $srcset     = wp_get_attachment_image_srcset($image['id'], $thumbnail_size);
                          $image_info = esc_url($thumb[0]);
                          $alt        = esc_attr($image['alt']);
                          $title      = esc_attr($image['caption']);
                      } else if ("id" == $return_format) {
                          $thumb      = wp_get_attachment_image_src($image, $thumbnail_size);
                          $srcset     = wp_get_attachment_image_srcset($image, $thumbnail_size);
                          $image_info = esc_url($thumb[0]);
                          $alt        = "";
                          $title      = "";
                      } else if ("url" == $return_format) {
                          $image_info = $image;
                          $srcset     = "";
                          $alt        = "";
                          $title      = "";
                      }
                    }
                  }
                  $image_src = isset($image_info) && is_string($image_info) ? $image_info : '';
                }
    return new WP_REST_Response( array('thumbnail'=>$thumbnail ?: '','image_src'=>$image_src ?: '','url'=>$url), 200 );
}

}

