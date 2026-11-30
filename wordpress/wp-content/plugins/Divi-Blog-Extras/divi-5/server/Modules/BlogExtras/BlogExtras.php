<?php
/**
 *
 * @package Elicus\Modules\BlogExtras;
 */

namespace Elicus\Modules\BlogExtras;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use Elicus\Modules\BlogExtras\BlogExtrasTraits;

/**
 * Class BlogExtras
 *
 * @package Elicus\Modules\BlogExtras
 */
class BlogExtras implements DependencyInterface {

    use BlogExtrasTraits\RenderCallbackTrait;
    use BlogExtrasTraits\RenderContentTrait;
    use BlogExtrasTraits\ModuleClassnamesTrait;
    use BlogExtrasTraits\ModuleStylesTrait;
    use BlogExtrasTraits\ModuleScriptDataTrait;

    public function load() {
        $module_json_folder_path = dirname( __DIR__, 3 ) . '/visual-builder/modules-json/blog-extras';

        add_action(
            'init',
            function() use ( $module_json_folder_path ) {
                ModuleRegistration::register_module(
                    $module_json_folder_path,
                    [
                        'render_callback' => [ BlogExtras::class, 'render_callback' ],
                    ]
                );
            }
        );
    }
}