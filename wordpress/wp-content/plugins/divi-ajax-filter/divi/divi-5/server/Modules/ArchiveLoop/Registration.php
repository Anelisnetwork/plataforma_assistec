<?php 

namespace DEAF\Modules\ArchiveLoop;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;

use ET\Builder\FrontEnd\Assets\DynamicAssetsUtils;

class Module implements DependencyInterface {
    public function load() {
        // Load module functionalities or any initial setup
        add_action( 'init', [ Registration::class, 'register_module' ] );
        //add_filter( 'divi_frontend_assets_dynamic_assets_global_assets_list', [ Registration::class,'add_custom_module_assets'] );
        add_filter( 'divi_frontend_assets_dynamic_assets_late_global_assets_list', [ Registration::class,'add_custom_module_assets'] );
    }
}

class Registration {
    public static function init() {
        // add_action('init', [self::class, 'register_module']);
        add_action('divi_module_library_modules_dependency_tree', function($dependency_tree) {
            $dependency_tree->add_dependency(new Module());
        });
    }
    public static function add_custom_module_assets( $global_asset_list, $assets_args = [], $dynamic_assets_instance = null ) {
        // Get assets prefix from `$assets_args` parameter or from utility.
        $assets_prefix = $assets_args['assets_prefix'] ?? DynamicAssetsUtils::get_dynamic_assets_path();
        
        // Add FontAwesome icons
        $global_asset_list['et_icons_all'] = [
            'css' => "{$assets_prefix}/css/icons_all.css",
        ];
        $global_asset_list['et_icons_fa'] = [
            'css' => "{$assets_prefix}/css/icons_fa_all.css",
        ];
        return $global_asset_list;
    }
    public static function register_module() {
        $module_json_folder_path = dirname(__DIR__, 4) . '/divi-5/server/Modules/ArchiveLoop';
        ModuleRegistration::register_module($module_json_folder_path, [
            'render_callback' => [Renderer::class, 'render_callback'],
        ]);
    }
}