<?php

// get taxonomy terms of the chosen taxonomy

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route('divi-ajax-filter/v1', '/get-saved-types', [
        'methods' => 'GET',
        'callback' => 'divi_ajax_filter_get_saved_types',
        'permission_callback' => '__return_true'
    ]);
});

function divi_ajax_filter_get_saved_types($data) {


    $dmach_acc_types_saved_array = array();
    $saved_types = [];
    if (class_exists('DMACHACC_DiviMachineAccount')) {
        $dmach_acc_types_saved_array = de_get_option_value('divi-machine-acc', 'dmach_acc_types_saved');
    }
    foreach ($dmach_acc_types_saved_array as $item) { 

        $saved_types[] = [
            'label' => $item,
            'value' => $item,
        ];
    }
        
        usort($saved_types, function($a, $b) {
            return strcmp($a['label'], $b['label']);
        });

    return new WP_REST_Response($saved_types, 200);
}
