<?php
/**
 * Plugin Name: Divi Blog Extras
 * Plugin URI: https://diviextended.com/product/divi-blog-extras
 * Description: A powerful and highly customizable Divi blog layout plugin with Archive and Custom Post Type support.
 * Version: 3.0.3
 * Author: Elicus
 * Author URI: https://elicus.com/
 * Update URI: https://diviextended.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: divi-blog-extras
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

define( 'ELICUS_BLOG_VERSION', '3.0.3' );
define( 'ELICUS_BLOG_OPTION', 'el-divi-blog-extras' );
define( 'ELICUS_BLOG_BASENAME', plugin_basename( __FILE__ ) );
define( 'ELICUS_BLOG_URL', plugin_dir_url( __FILE__ ) );
define( 'ELICUS_BLOG_PATH', plugin_dir_path( __FILE__ ) );
define( 'ELICUS_BLOG_MODULES_URL', ELICUS_BLOG_URL . 'divi-5/server/Modules/BlogExtras/' );
define( 'ELICUS_BLOG_MODULES_PATH', ELICUS_BLOG_PATH . 'divi-5/server/Modules/BlogExtras/' );

/**
 * Register Divi4 Modules
 */
function el_blog_extras_register_module() {
    require_once ELICUS_BLOG_PATH . 'divi-4/server/loader.php';
}
add_action( 'et_builder_ready', 'el_blog_extras_register_module' );

/**
 * Register Widget
 */
require_once plugin_dir_path( __FILE__ ) . 'includes/widgets/BlogExtras/BlogExtras.php';
function el_register_blog_widgets() {
    register_widget( 'El_Blog_Widget' );
}
add_action( 'widgets_init', 'el_register_blog_widgets' );

require_once plugin_dir_path( __FILE__ ) . 'includes/core/updater-sdk/updater-sdk.php';
if ( class_exists( 'DEX\UpdaterSDK\Updater' ) ) {
    ( new DEX\UpdaterSDK\Updater( array(
        'slug'    => 'divi-blog-extras',
        'version' => ELICUS_BLOG_VERSION,
        'file'    => __FILE__,
        'type'    => 'plugin',
        'api_url' => 'https://api.diviextended.com',
    ) ) )->init();
}

include_once ELICUS_BLOG_PATH . 'includes/DiviBlogExtras.php';
require_once ELICUS_BLOG_PATH . 'divi-5/divi-5.php';