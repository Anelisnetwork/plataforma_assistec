<?php

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

// daf-filter-query-var-merge.php is loaded in divi/init.php (de_df_initialise_ext) before this file.

/*
Load Loop Builder extender regardless of theme version since Loop Builder is available in Divi 5 (important-comment)
*/
if ( file_exists( DE_DF_PATH . 'divi/divi-5/server/loop-builder-extender/init.php' ) ) {
    require_once DE_DF_PATH . 'divi/divi-5/server/loop-builder-extender/init.php';
}

// Setup constants.
define( 'DIVI_ENGINE_DIVI_5_PATH', plugin_dir_path( __FILE__ ) );
define( 'DIVI_ENGINE_DIVI_5_URL', plugin_dir_url( __FILE__ ) );


// Require php files.
// require_once DTMC_PATH . 'divi-5/vendor/autoload.php';
// require_once DTMC_PATH . 'divi-5/server/Modules/Modules.php';

// require_once D5_TUTORIAL_SIMPLE_QUICK_MODULE_PATH . 'server/index.php';

require_once DIVI_ENGINE_DIVI_5_PATH . 'server/Classes/class-ajax-filter.php';
require_once DIVI_ENGINE_DIVI_5_PATH . 'server/Classes/archive-loop-helpers.php';

require_once DIVI_ENGINE_DIVI_5_PATH . 'classes/divi-loop-builder.php';
require_once DIVI_ENGINE_DIVI_5_PATH . 'classes/class-dynamic-assets.php';

$module_files = glob( DIVI_ENGINE_DIVI_5_PATH . 'server/Modules/*/*.php' );

// DEAF modules: one bootstrap file per folder require_once's Renderer, Registration, etc. The glob would
// also load those siblings; a second plugin uses a different path so require_once does not dedupe.
$deaf_module_bootstrap_files = array(
	'ArchiveLoop'     => 'ArchiveLoop.php',
	'FilterPosts'     => 'FilterPosts.php',
	'FilterPostsItem' => 'FilterPostsItem.php',
	'PostTitle'       => 'PostTitle.php',
	'Thumbnail'       => 'Thumbnail.php',
);

// Load custom Divi Builder modules
foreach ( (array) $module_files as $module_file ) {
  if ( $module_file ) {
    $module_dir  = dirname( $module_file );
    $module_slug = basename( $module_dir );
    if ( isset( $deaf_module_bootstrap_files[ $module_slug ] )
      && basename( $module_file ) !== $deaf_module_bootstrap_files[ $module_slug ] ) {
      continue;
    }

    require_once $module_file;

    $rest_file = dirname($module_file) . '/REST.php';

    if (file_exists($rest_file)) {
      require_once $rest_file;
    }

  }
}

$shared_rest_files_1 = glob( DIVI_ENGINE_DIVI_5_PATH . 'server/Shared/*/*/*.php' );
$shared_rest_files_2 = glob( DIVI_ENGINE_DIVI_5_PATH . 'server/Shared/*/*.php' );

$shared_rest_files = array_merge($shared_rest_files_1, $shared_rest_files_2);

foreach ( (array) $shared_rest_files as $shared_rest_file ) {
  if ( $shared_rest_file ) {
    require_once $shared_rest_file;
  }
}


/**
 * Enqueue Divi 5 Visual Builder Assets
 *
 * @since 1.0.0
 */
function d5_tutorial_simple_quick_module_enqueue_visual_builder_assets() {
  if ( et_core_is_fb_enabled() && et_builder_d5_enabled() ) {
    // After Divi's own enqueue pass so Divi script handles exist in WP_Scripts (WP 6.9+ notices
    // if dependencies are not registered). App-frame VB registers divi-module-library / divi-rest;
    // top window often does not, so only attach them when registered.
    $deps = array( 'react', 'jquery', 'wp-hooks' );
    foreach ( array( 'divi-module-library', 'divi-rest' ) as $divi_script_handle ) {
      if ( wp_script_is( $divi_script_handle, 'registered' ) ) {
        $deps[] = $divi_script_handle;
      }
    }

    wp_enqueue_script(
      'divi-ajax-filter-visual-builder',
      DIVI_ENGINE_DIVI_5_URL . 'visual-builder/build/divi-ajax-filter.js',
      $deps,
      DE_DF_VERSION,
      true
    );

    // Localize the script with new data (buildUrl used for chunk loading)
    wp_localize_script(
        'divi-ajax-filter-visual-builder',
        'DAF_API',
        array(
            'restRoot'     => esc_url_raw( rest_url() ),
            'nonce'        => wp_create_nonce( 'wp_rest' ),
            'buildUrl'     => esc_url_raw( trailingslashit( DIVI_ENGINE_DIVI_5_URL . 'visual-builder/build' ) ),
            // Match Loop Extender: loop-builder-extender scripts gate ACF/Woo fields on DAF_API (not d5_filter_ajax_object).
            'isAcfActive'  => class_exists( 'ACF' ) || class_exists( 'acf' ),
            'isWooActive'  => class_exists( 'WooCommerce' ),
        )
    );
    
    wp_localize_script(
        'divi-ajax-filter-visual-builder',
        'd5_filter_ajax_object',
        array( 
            'de_df_plugin_url' => DE_DF_PLUGIN_URL,
            'restUrl' => esc_url_raw( rest_url('divi-ajax-filter/v1/') ),
            'nonce' => wp_create_nonce('wp_rest'),
            'isWooActive' => class_exists('WooCommerce'),
            'isMachine' => defined('DE_DMACH_VERSION'),
            'isAcfActive' => class_exists('ACF') || class_exists('acf'),
            'wholesale_role' => function_exists( 'daf_get_current_user_wholesale_role_slug' ) ? daf_get_current_user_wholesale_role_slug() : '',
        )
    );

    // Enqueue Module style for Visual Builder.
    wp_enqueue_style("divi-ajax-filter-module-style");

      add_action('wp_footer', function(){
          ?>
          <script>
              //clean local storage cache
              jQuery(window).load(($) => {
                  Object.keys(localStorage).forEach(key => {
                      if (key.startsWith("ajax-filter-")) {
                          localStorage.removeItem(key);
                      }
                  });
              })
          </script>
          <?php
      }, 100);

  }
}

add_action( 'divi_visual_builder_assets_after_enqueue_scripts', 'd5_tutorial_simple_quick_module_enqueue_visual_builder_assets' );


/**
 * Register Module Assets
 *
 * @since 1.0.0
 */
function d5_divi_ajax_filter_module_styles() {
  wp_register_style(
    'divi-ajax-filter-module-style',
    DIVI_ENGINE_DIVI_5_URL . 'visual-builder/build/style.css',
    array(),
    DE_DF_VERSION
  );
}

add_action( 'wp_enqueue_scripts', 'd5_divi_ajax_filter_module_styles' );

/**
 * Add this Filter hook with return value of true so that module styles are enqueued
 * on the Frontend only if the module is being used on the page
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
