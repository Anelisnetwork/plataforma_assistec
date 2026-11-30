<?php

use ET\Builder\FrontEnd\Assets\DynamicAssetsUtils;

/**
 * @param DynamicAssets $dynamic_assets_instance The DynamicAssets instance for advanced access
 * @return array Modified assets list with additional CSS and JavaScript files
 */
function add_custom_module_assets( $global_asset_list, $assets_args = [], $dynamic_assets_instance = null ) {

    // Get assets prefix from `$assets_args` parameter or from utility.
    $assets_prefix = $assets_args['assets_prefix'] ?? DynamicAssetsUtils::get_dynamic_assets_path();

    // Add FontAwesome icons
    $global_asset_list['et_icons_fa'] = [
        'css' => "{$assets_prefix}/css/icons_fa_all.css",
    ];

    // Add button styles
    /*
    'divi/button'                               => array(
				'css' => array(
					"{$prefix}/css/button{$suffix}.css",
					"{$prefix}/css/buttons{$suffix}.css",
				),
			),
    */
    $cpt_suffix = $assets_args['cpt_suffix'] ?? '';
    $global_asset_list['divi/button'] = [
        'css' => "{$assets_prefix}/css/buttons{$cpt_suffix}.css",
    ];


    // Conditionally add animations based on detection
    if ( ! empty( $assets_args['has_animation_style'] ) ) {
        $global_asset_list['animations'] = [
            'css' => "{$assets_prefix}/css/animations{$cpt_suffix}.css",
        ];
    }

    return $global_asset_list;
}

// Use the same function for both early and late detection

add_filter( 'divi_frontend_assets_dynamic_assets_global_assets_list', 'add_custom_module_assets' );