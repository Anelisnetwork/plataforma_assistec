<?php 

namespace DEAF\Modules\FilterPostsItem;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;

class Module implements DependencyInterface {
    public function load() {
        // Load module functionalities or any initial setup
        add_action( 'init', [ Registration::class, 'register_module' ] );
    }
}

class Registration {
    public static function init() {
        // add_action('init', [self::class, 'register_module']);
        add_action('divi_module_library_modules_dependency_tree', function($dependency_tree) {
            $dependency_tree->add_dependency(new Module());
        });
    }

    public static function register_module() {
        $module_json_folder_path = dirname(__DIR__, 4) . '/divi-5/server/Modules/FilterPostsItem';
        ModuleRegistration::register_module($module_json_folder_path, [
            'render_callback' => [Renderer::class, 'render_callback'],
        ]);
    }
}