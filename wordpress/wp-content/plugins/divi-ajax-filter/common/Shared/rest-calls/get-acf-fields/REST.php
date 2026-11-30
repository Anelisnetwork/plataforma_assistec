<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}


// create rest end point to get the post title from the first post
add_action( 'rest_api_init', function () {
    register_rest_route( 'divi-ajax-filter/v1', '/get-acf-fields', array(
        'methods' => 'GET',
        'callback' => 'divi_ajax_filter_get_acf_fields',
        'permission_callback' => function($request) {
            // WordPress REST API automatically authenticates via cookies
            // Ensure we check the user after WordPress has processed authentication
            // Get the current user - WordPress will have authenticated from cookies if present
            $user_id = get_current_user_id();
            
            // If user is authenticated (has valid user ID from cookies)
            if ($user_id > 0) {
                // Check user capabilities
                $user = wp_get_current_user();
                if ($user && ($user->has_cap('edit_posts') || $user->has_cap('manage_options'))) {
                    return true;
                }
            }
            
            // Fallback: Verify nonce if provided (for cases where cookies might not work)
            $nonce = $request->get_header('X-WP-Nonce');
            if ($nonce && wp_verify_nonce($nonce, 'wp_rest')) {
                // Nonce is valid, check user capabilities again
                if (current_user_can('edit_posts') || current_user_can('manage_options')) {
                    return true;
                }
            }
            
            return false;
        }
    ) );
} );

function divi_ajax_filter_get_acf_children_fields($parentId){
    $fieldsPosts = get_posts([
        'posts_per_page' => -1,
        'post_type' => 'acf-field',
        'post_status' => 'publish',
        'post_parent' => $parentId,
    ]);

    $fields = [];

    foreach($fieldsPosts AS $p){
        $field_data = [
            'label' => $p->post_title,
            'value' => $p->post_excerpt,
        ];
        $children = divi_ajax_filter_get_acf_children_fields($p->ID);
        if($children){
            $field_data['options'] = $children;
        }
        $fields[$p->post_name] = $field_data;
    }

    return $fields;
}

function divi_ajax_filter_get_acf_fields($data){

    $response = [
        'none' => [
            'label' => esc_html__('Please select an ACF field', 'divi-ajax-filter')
        ]
    ];

    $groupsPosts = get_posts([
        'posts_per_page' => -1,
        'post_type' => 'acf-field-group',
        'post_status' => 'publish'
    ]);

    foreach($groupsPosts as $p){
        $group_data = [
            'label' => $p->post_title,
            'value' => $p->post_name,
            'options' => divi_ajax_filter_get_acf_children_fields($p->ID),
            'post_types' => []
        ];

        //set post types
        $settings = @unserialize($p->post_content) ?: [];
        if(!empty($settings['location'])){
            foreach($settings['location'] AS $group_location){
                $location_post_types = array_values(
                    array_map(
                        fn($sm) => $sm['value'],
                        array_filter($group_location, fn($sf) => $sf['param'] == 'post_type' && $sf['operator'] == '==')
                    )
                );
                if($location_post_types){
                    $group_data['post_types'] = array_merge($group_data['post_types'], $location_post_types);
                }
            }
        }

        if($group_data['options']){
            $response[$p->post_name] = $group_data;
        }
    }

    uksort($response, function($a, $b){
        if ($a === 'none') return -1;
        if ($b === 'none') return 1;
        return strcmp($a, $b);
    });

    return new WP_REST_Response( $response, 200 );
}

function __deprecated__de_af_get_acf_fields( $data ) {

    $acf_fields = array();

      $acf_fields['none'] = array('label' => esc_html__('Please select an ACF field', 'divi-ajax-filter'));
  
        if ( function_exists( 'acf_get_field_groups' ) ) {
          $field_groups = acf_get_field_groups();
          foreach ( $field_groups as $group ) {
            $group_id = isset($group['ID']) ? $group['ID'] : '';
            // DO NOT USE here: $fields = acf_get_fields($group['key']);
            // because it causes repeater field bugs and returns "trashed" fields
            $group_title = isset($group['title']) ? $group['title'] : '';

            $acf_fields[ $group_title ] = array('label' => $group_title);
            $fields = get_posts(array(
              'posts_per_page'   => -1,
              'post_type'        => 'acf-field',
              'orderby'          => 'title',
              'order'            => 'ASC',
              'suppress_filters' => true, // DO NOT allow WPML to modify the query
              'post_parent'      => $group_id,
              'post_status'       => 'publish',
              'update_post_meta_cache' => false
            ));
  
            foreach ( $fields as $field ) {
  
              $acf_fields[$field->post_name] = array('label' => $group_title . ' - ' . $field->post_title);
  
            }
  
          }
        } 
  
        $fields_all = get_posts(array(
          'posts_per_page'   => -1,
          'post_type'        => 'acf-field',
          'orderby'          => 'name',
          'order'            => 'ASC',
          'post_status'       => 'publish',
        ));
  
        if ( !empty( $fields_all ) ) {
          foreach ( $fields_all as $field ) {
  
            $post_parent = $field->post_parent;
            if ( $post_parent ) {
              $post_parent_obj = get_post( $post_parent );
              if ( $post_parent_obj ) {
                $post_parent_name = $post_parent_obj->post_title;
                $grandparent = wp_get_post_parent_id($post_parent);
                if ( $grandparent != 0 ) {
                  $grandparent_obj = get_post( $grandparent );  
                  if ($grandparent_obj) {
                    $grandparent_name = $grandparent_obj->post_title;
  
                    $acf_fields[$grandparent_name][$field->post_name] = array('label' => $group_title . ' - ' . $post_parent_name . ' - ' . $field->post_title);
                  }
                }
              }
            }
          }
        }
      
  
      foreach( $acf_fields as $key => $value ){
        if ( is_array( $value ) ) {
          asort( $acf_fields[$key] );
        }
      }
      
      return new WP_REST_Response( $acf_fields, 200 );
  
}
