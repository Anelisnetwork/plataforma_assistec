<?php
/**
 * All modules.
 *
 * @package Elicus\Modules;
 */

namespace Elicus\Modules;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use Elicus\Modules\BlogExtras\BlogExtras;

add_action(
    'divi_module_library_modules_dependency_tree',
    function( $dependency_tree ) {
        $dependency_tree->add_dependency( new BlogExtras() );
    }
);

// Register REST routes.
add_action(
    'divi_module_library_modules_dependency_tree',
    function() {
        $restApi = new RESTRegistration();
        $restApi->register_routes();
    }
);