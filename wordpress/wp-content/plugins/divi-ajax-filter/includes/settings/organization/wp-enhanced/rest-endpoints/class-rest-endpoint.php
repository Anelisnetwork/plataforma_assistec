<?php

if (!defined('ABSPATH')) exit;

class WPEnhanced_REST_Endpoints {

    public function __construct() {
        add_action('rest_api_init', array($this, 'register_endpoints'));
    }

    public function register_endpoints() {
        register_rest_route('wpe/v1', '/incomplete-achievements', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_incomplete_achievements'),
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ));

        register_rest_route('wpe/v1', '/completed-achievements', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_completed_achievements'),
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ));
    }

    public function get_incomplete_achievements() {
        $incomplete = get_option('wpe_incomplete_achievements', array());
        
        $licenses = apply_filters("wp_enhanced_license_data", array());
        $plugins = apply_filters("wp_enhanced_plugins", array());

        $license_achievements = array();
        foreach ($plugins as $plugin => $name) {
            $is_complete = isset($licenses[$plugin]) && $licenses[$plugin] !== "";
            
            if (!$is_complete) {
                $license_achievements[] = array(
                    'name' => $name,
                    'href' => '#wp-enhanced-license-settings',
                    'icon' => 'License',
                    'description' => 'Enter your license key to enable updates.',
                );
            }
        }

        $all_incomplete = array_merge($license_achievements, $incomplete);

        return rest_ensure_response($all_incomplete);
    }

    public function get_completed_achievements() {
        $completed = get_option('wpe_complete_achievements', array());
        
        $licenses = apply_filters("wp_enhanced_license_data", array());
        $plugins = apply_filters("wp_enhanced_plugins", array());

        $license_achievements = array();
        foreach ($plugins as $plugin => $name) {
            $is_complete = isset($licenses[$plugin]) && $licenses[$plugin] !== "";
            
            if ($is_complete) {
                $license_achievements[] = array(
                    'name' => $name,
                    'href' => '#wp-enhanced-license-settings',
                    'icon' => 'License',
                    'description' => 'License is active.',
                );
            }
        }

        $all_completed = array_merge($license_achievements, $completed);

        return rest_ensure_response($all_completed);
    }

}

new WPEnhanced_REST_Endpoints();
