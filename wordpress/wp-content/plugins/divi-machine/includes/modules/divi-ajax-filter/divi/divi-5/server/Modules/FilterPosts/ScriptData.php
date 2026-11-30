<?php 

namespace DEAF\Modules\FilterPosts;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

class ScriptData {
    public static function module_script_data($args) {
        $elements = $args['elements'];

        // User-visible strings for this module are output in Renderer.php (WPML). No extra script_data strings here.

        // Element Script Data Options.
        $elements->script_data(
            [
                'attrName' => 'module',
            ]
        );
    }
}
