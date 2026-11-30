<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/* 
Plugin Name: Divi Ajax Filter 
Plugin URL: https://diviengine.com
Description: Create Ajax Filters for WooCommerce & ACF. Divi Ajax Filter is built into our BodyCommerce and Machine plugins, providing additional options and features without the need for extra installations.
Version: 4.0.17
WC tested up to: 9.3.3
Author: Divi Engine
Author URI: https://diviengine.com

License:     GPL2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: divi-ajax-filter
@author      diviengine.com
@copyright   2020 diviengine.com

I pray that you bless the people who interact and who own this website - I pray the blessing to be one that goes beyond worldly treasures but understanding the deep love you have for them.

John 14:6
I am the way, and the truth, and the life. No one comes to the Father except through me.

DE_DF_P: d_e | m_a

*/


defined('DE_DF_VERSION') or define('DE_DF_VERSION', '4.0.17');
defined('DE_DF_PATH') or define('DE_DF_PATH',   plugin_dir_path(__FILE__));
defined('DE_DF_PLUGIN_URL') or define('DE_DF_PLUGIN_URL',   plugin_dir_url(__FILE__));
defined('DE_DF_APP_API_URL') or define('DE_DF_APP_API_URL',      'https://diviengine.com/index.php');
defined('DE_DF_PRODUCT_ID') or define('DE_DF_PRODUCT_ID',           'WP-DE-DF');
defined('DE_DF_PRODUCT_URL') or define('DE_DF_PRODUCT_URL', 'https://diviengine.com/product/divi-ajax-filter/');
defined('DE_DF_INSTANCE') or define('DE_DF_INSTANCE', str_replace(array ("https://" , "http://"), "", home_url()));
defined('DE_DF_AUTHOR') or define('DE_DF_AUTHOR', 'Divi Engine');
defined('DE_DF_URL') or define('DE_DF_URL', 'https://www.diviengine.com');
defined('DE_DF_P') or define('DE_DF_P', 'd_e');

// load Divi Engine Init class
include(DE_DF_PATH . '/divi/init.php');
// load common Init file
include(DE_DF_PATH . '/common/init.php');


// Load the Pro filters and hooks
defined('DE_DF_PATH') or define('DE_DF_PATH', DE_DF_PATH);
defined('DE_DF_VERSION') or define('DE_DF_VERSION', DE_DF_VERSION);
defined('BAF_PRO_URL') or define('BAF_PRO_URL', DE_DF_PLUGIN_URL);

// Load the pro blocks hooks and filters
if ( file_exists( __DIR__ . '/blocks-pro/blocks-ajax-filter-pro.php' ) ) {
    include(DE_DF_PATH . '/blocks-pro/init.php');
} else {
    require_once DE_DF_PATH . '/blocks-pro/filter/index.php';
}

if ( file_exists( __DIR__ . '/.dev/.pro-dev-bootstrap.php' ) ) {
    include __DIR__ . '/.dev/.pro-dev-bootstrap.php';
}

/*
Declare compatibility with WooCommerce HPOS
*/
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

/*
If Ajax Filter is standalone, load the class
*/
if (DE_DF_P === 'd_e') {
    if (defined('DE_DB_WOO_VERSION')) {
    } else if (defined('DE_DMACH_VERSION')) {
    } else {
        if (class_exists('DE_DF')) {
            global $DE_DF;
            $DE_DF = new DE_DF();
        }
    }
}