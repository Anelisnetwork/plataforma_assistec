<?php
namespace Elicus\Modules\BlogExtras\BlogExtrasTraits;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

trait CustomCssTrait {
    public static function custom_css() {
        return \WP_Block_Type_Registry::get_instance()->get_registered( 'et-pb/blog-extras' )->customCssFields;
    }
}