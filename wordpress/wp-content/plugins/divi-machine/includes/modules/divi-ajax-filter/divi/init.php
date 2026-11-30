<?php 

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly !

/*
Get Theme Version
*/
if ( ! function_exists( 'de_get_theme_version' ) ) :
function de_get_theme_version() {
    $theme_info = wp_get_theme();

    if ( get_stylesheet_directory_uri() != get_template_directory_uri() ) {
        $theme_info = wp_get_theme( $theme_info->parent_theme );
    }

    $theme_version = $theme_info->display( 'Version' );
    
    return $theme_version;
}
endif;


/*
Load files for Divi Machine and BodyCommerce or just Ajax Filter if standalone
*/

add_action('plugins_loaded', function () {

  if (DE_DF_P === 'd_e') {

        if (defined('DE_DB_WOO_VERSION')) { // IF BC
            include(DE_DF_PATH . 'divi/classes/init.class.php');
            require_once (DE_DF_PATH . 'divi/daf-settings.php');
        } else if (defined('DE_DMACH_VERSION')) { // IF MACHINE
            include(DE_DF_PATH . 'divi/classes/init.class.php');
            require_once (DE_DF_PATH . 'divi/daf-settings.php');
        } else {
            if (DE_DF_P === 'd_e') { // if standalone and NOT marketplace, we remove our license page
                include(DE_DF_PATH . 'divi/classes/class.wooslt.php');
                include(DE_DF_PATH . 'divi/classes/class.licence.php');
                include(DE_DF_PATH . 'divi/classes/class.options.php');
                // include(DE_DF_PATH . 'divi/classes/class.updater.php'); // Disabled for WordPress.org compliance
            }
            include(DE_DF_PATH . 'divi/classes/init.class.php');

            $legacy_plugin_map = array(
                'DE_DB_WOO_VERSION' => 'divi-bodycommerce/divi-bodycommerce.php',
                'DE_DM_VERSION'     => 'divi-mobile/divi-mobile.php',
                'DE_DN_VERSION'     => 'divi-nitro/divi-nitro.php',
                'DE_DPP_VERSION'    => 'divi-protect/divi-protect.php',
                'DE_DMM_VERSION'    => 'divi-mega-menu/divi-mega-menu.php',
            );

            $active_plugins = (array) get_option( 'active_plugins', array() );
            if ( is_multisite() ) {
                $network_active_plugins = array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) );
                $active_plugins = array_merge( $active_plugins, $network_active_plugins );
            }
            $active_plugins = array_unique( $active_plugins );

            $our_other_plugins_active = false;
            foreach ( $legacy_plugin_map as $plugin_constant => $plugin_path ) {
                if ( defined( $plugin_constant ) || in_array( $plugin_path, $active_plugins, true ) ) {
                    $our_other_plugins_active = true;
                    break;
                }
            }

            // if no other plugins active, we show our old settings page
            if($our_other_plugins_active){
                if (file_exists(DE_DF_PATH . 'legacy-settings/settings.php')) {
                    include(DE_DF_PATH . 'legacy-settings/settings.php');
                }
                require_once (DE_DF_PATH . 'divi/daf-settings.php');

                add_action( 'admin_enqueue_scripts', 'load_divi_engine_admin_scripts_af' , 20);
                function load_divi_engine_admin_scripts_af() {
                    $current_screen = get_current_screen();
                    if ( is_customize_preview() ) {
                    } else {
                        if ( !empty( $current_screen ) && $current_screen->id == 'toplevel_page_divi-engine' ) {
                            wp_enqueue_style( 'divi-engine-admin-css', DE_DF_PLUGIN_URL . '/css/admin.min.css', false, DE_DF_VERSION );
                        }        
                
                        wp_enqueue_style( 'divi-engine-style', DE_DF_PLUGIN_URL . '/css/divi-engine.min.css' , array(), DE_DF_VERSION, 'all' );
                        wp_enqueue_script( 'divi-ajax-filter-select2-js', DE_DF_PLUGIN_URL . '/js/select2.min.js' , array( 'jquery' ), DE_DF_VERSION );
                        wp_enqueue_style( 'divi-ajax-filter-select2-css', DE_DF_PLUGIN_URL . '/css/select2.min.css' , array(), DE_DF_VERSION, 'all' );   
                    }
                }
            } else {
                // Add New Settings code
                include(DE_DF_PATH . 'includes/settings/organization/divi-engine/class-common-settings.php');
                require_once DE_DF_PATH . 'includes/settings/specific/settings.php';
            }
        }
    } else {

        include(DE_DF_PATH . 'includes/settings/organization/divi-engine/class-common-settings.php');
        require_once DE_DF_PATH . 'includes/settings/specific/settings.php';
    }
}, 20);


/*
Load Divi 4 Modules
*/
if ( !function_exists( 'de_load_divi4_modules' ) ) {
    function de_load_divi4_modules() {
        require_once DE_DF_PATH . 'divi/divi-4/includes/DiviFilterModules.php';
        require_once DE_DF_PATH . 'divi/divi-4/includes/loader.php';
    }
}

/*
Load Debug Helper Functions
*/
require_once DE_DF_PATH . 'divi/daf-debug.php';

/*
Load Third-Party Plugin Compatibility
*/
require_once DE_DF_PATH . 'includes/classes/class.memberpress-compat.php';

/*
Initialise the plugin
*/
if ( !function_exists( 'de_df_initialise_ext' ) ) {
    function de_df_initialise_ext()
    {
        daf_debug_log( 'init', 'Plugin initialization started', array(
            'DE_DF_VERSION' => DE_DF_VERSION,
            'DE_DF_P' => DE_DF_P,
            'is_bodycommerce' => defined('DE_DB_WOO_VERSION'),
            'is_divi_machine' => defined('DE_DMACH_VERSION'),
        ) );

        // Single load point: daf_merge_constraining_query_vars_for_filter (data-filter-var, Divi 5 Renderer, REST).
        // Must run before divi-5.php and cannot rely on init.class.php (skipped when DE_DF_P !== d_e).
        require_once DE_DF_PATH . 'divi/classes/daf-filter-query-var-merge.php';
        
        /*
        Check the theme version and load Divi 4 or Divi 5 modules 
        */
        $theme_version = de_get_theme_version();
        
        daf_debug_log( 'init', 'Divi theme version detected', array( 'version' => $theme_version ) );

        if ($theme_version >= '5') {
            require_once DE_DF_PATH . 'divi/divi-5/divi-5.php';
        } else {
            if ( !class_exists( 'DiviExtension' ) ){
                add_action( 'divi_extensions_init', 'de_load_divi4_modules' );
            }else{
                de_load_divi4_modules();
            }
        }

        /*
        Load the REST calls
        */
        require_once DE_DF_PATH . 'includes/restcalls/filter/REST.php';
        require_once DE_DF_PATH . 'includes/restcalls/get_count/REST.php';
        require_once DE_DF_PATH . 'includes/restcalls/loadmore/REST.php';
        require_once DE_DF_PATH . 'includes/restcalls/sub_category/REST.php';

        /*
        Load the ajax calls
        */
        require_once DE_DF_PATH . 'includes/ajaxcalls/post_ajax.php';

        /*
        Check if BC is active and then load variation swatches code 
        */
        if ( defined('DE_DB_WOO_VERSION')) {
            $bodycommerce_new_settings = get_option( 'bodycommerce_new_settings' );
            if ( $bodycommerce_new_settings == 'yes') {
                $db_settings = get_option('divi-bodycommerce_options');
            }else{
                $db_settings = get_option('divi-bodyshop-woo_options');
            }
            $enable_variation_swatches = maybe_unserialize( $db_settings );
            if ( isset( $enable_variation_swatches['enable_variation_swatches'][0] ) ) {
                $check_enable_variation_swatches = $enable_variation_swatches['enable_variation_swatches'][0];
            } else { 
                $check_enable_variation_swatches = "1"; 
            }
            if ($check_enable_variation_swatches == "0") {
                require_once DE_DF_PATH .'lib/variation-swatches.php';
                require_once DE_DF_PATH .'includes/classes/class-daf-term-meta.php';
            }
        } else {
            require_once DE_DF_PATH .'lib/variation-swatches.php';
            require_once DE_DF_PATH .'includes/classes/class-daf-term-meta.php';
        }
    }
}
de_df_initialise_ext();


if(!class_exists('DiviAjaxFilter_Admin')){
    require_once DE_DF_PATH .  'divi/class.daf-admin.php';
    new DiviAjaxFilter_Admin;
}

if (DE_DF_P === 'd_e') {
    require_once DE_DF_PATH .  'divi/daf-page-settings.php';
}

/*
Force Load Divi Module Styles (for Performance options)
*/
if ( !function_exists('divi_filter_dynamic_css_assets')) {
    function divi_filter_dynamic_css_assets( $modules ) {
        array_push( $modules, 'et_pb_contact_form' );
        return $modules;
    }
    add_filter( 'et_required_module_assets', 'divi_filter_dynamic_css_assets', 99 );
}

/*
Force load module styles above the fold
*/
if ( !function_exists('divi_filter_dynamic_css_assets_atf')) {
    function divi_filter_dynamic_css_assets_atf( $atf_modules ) {
        array_push( $atf_modules, 'et_pb_contact_form' );
        return $atf_modules;
    }
    add_filter( 'et_dynamic_assets_modules_atf', 'divi_filter_dynamic_css_assets_atf', 20 );
}

/*
Load the Divi Engine Ajax Handlers
*/
if ( !function_exists('divi_filter_load_actions_ajax') ) {
    function divi_filter_load_actions_ajax( $actions ) {
        $filter_handler_exist = false;
        $modal_handler_exist = false;
        $loadmore_handler_exist = false;
        $filter_counter_handler_exist = false;
        $filter_get_sub_category_handler_exist = false;
        $ajax_marker_layout_ajax_handler_exist = false;

        foreach ($actions as $key => $action) {
          if ( $action == 'divi_filter_ajax_handler' )
            $filter_handler_exist = true;
          if ( $action == 'divi_filter_get_post_modal_ajax_handler' )
            $modal_handler_exist = true;
          if ( $action == 'divi_filter_loadmore_ajax_handler')
            $loadmore_handler_exist = true;
          if ( $action == 'divi_filter_get_count_ajax_handler')
            $filter_counter_handler_exist = true;
          if ( $action == 'divi_filter_get_sub_category_handler')
            $filter_get_sub_category_handler_exist = true;
            if ( $action == 'ajax_marker_layout_ajax_handler')
            $ajax_marker_layout_ajax_handler_exist = true;
        }

        if ( !$filter_handler_exist )
          $actions[] = 'divi_filter_ajax_handler';

        if ( !$modal_handler_exist )
          $actions[] = 'divi_filter_get_post_modal_ajax_handler';

        if ( !$loadmore_handler_exist )
          $actions[] = 'divi_filter_loadmore_ajax_handler';

        if ( !$filter_counter_handler_exist )
          $actions[] = 'divi_filter_get_count_ajax_handler';

        if ( !$filter_get_sub_category_handler_exist )
          $actions[] = 'divi_filter_get_sub_category_handler';

          if ( !$ajax_marker_layout_ajax_handler_exist )
            $actions[] = 'ajax_marker_layout_ajax_handler';

        return $actions;
    }

    add_filter( 'et_builder_load_actions', 'divi_filter_load_actions_ajax' );
}

/**
 * One-time migration from Divi Theme Options (et_divi)
 * to our plugin option (divi-ajax-filter_options).
 */
if ( !function_exists( 'daf_migrate_divi_options_once' ) ) {
    add_action( 'admin_init', 'daf_migrate_divi_options_once' );
    function daf_migrate_divi_options_once() {
        // Only in admin and for capable users.
        if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Bail if we've already migrated.
        if ( get_option( 'divi-ajax-filter_migrated' ) ) {
            return;
        }

        // If the new option already exists, assume configured and mark migrated.
        $existing_new = get_option( 'divi-ajax-filter_options', null );
        if ( null !== $existing_new && false !== $existing_new ) {
            update_option( 'divi-ajax-filter_migrated', time() );
            return;
        }

        // Pull old Divi ePanel options.
        $et = get_option( 'et_divi', array() );
        if ( empty( $et ) || ! is_array( $et ) ) {
            // Nothing to migrate; still mark as migrated to avoid doing this again.
            update_option( 'divi-ajax-filter_migrated', time() );
            return;
        }

        // Helpers / defaults matching your new structure example.
        $defaults = array(
            'daf_cache'        => false,           // checkbox -> bool
            'daf_cache_type'   => 'wordpress-db',  // slug: 'redis' | 'memcached' | 'wordpress-db'
            'daf_cache_ip'     => '',
            'daf_cache_port'   => 0,
            'daf_cache_expiry' => 3600,
        );

        // Map old checkbox 'on'/'off' to bool.
        $daf_cache = false;
        if ( isset( $et['daf_cache'] ) ) {
            // Old saved values were "on"/"off" (strings). Treat anything truthy/"on" as true.
            $daf_cache = ( $et['daf_cache'] === 'on' || $et['daf_cache'] === 1 || $et['daf_cache'] === '1' );
        }

        // Map old select labels to new slugs.
        $old_type_raw = isset( $et['daf_cache_type'] ) ? (string) $et['daf_cache_type'] : '';
        $old_type     = strtolower( trim( $old_type_raw ) );

        // Old UI likely saved human labels like "Redis", "Memcached", "WordPress DB Cache" or "DB Cache".
        switch ( $old_type ) {
            case 'redis':
                $cache_type = 'redis';
                break;
            case 'memcached':
                $cache_type = 'memcached';
                break;
            case 'wordpress db cache':
            case 'db cache':
            case 'wordpress-db':
                $cache_type = 'wordpress-db';
                break;
            default:
                // If it was the "Please Select" or unknown, fall back to wordpress-db.
                $cache_type = 'wordpress-db';
                break;
        }

        // IP string (or socket path). Make sure it's a string.
        $cache_ip = isset( $et['daf_cache_ip'] ) ? (string) $et['daf_cache_ip'] : '';

        // Port (0 if socket path or empty).
        $cache_port = 0;
        if ( isset( $et['daf_cache_port'] ) ) {
            $cache_port = absint( $et['daf_cache_port'] );
        }

        // Expiry seconds.
        $cache_expiry = 3600;
        if ( isset( $et['daf_cache_expiry'] ) ) {
            $cache_expiry = max( 0, intval( $et['daf_cache_expiry'] ) );
        }

        // Build the new option array (WordPress will serialize it).
        $new = array(
            'daf_cache'        => $daf_cache,     // bool
            'daf_cache_type'   => $cache_type,    // slug
            'daf_cache_ip'     => $cache_ip,      // string
            'daf_cache_port'   => $cache_port,    // int
            'daf_cache_expiry' => $cache_expiry,  // int
        );

        // Ensure all keys exist using defaults.
        $new = wp_parse_args( $new, $defaults );

        // Save new options.
        update_option( 'divi-ajax-filter_options', $new );

        // Set a flag so we never run again.
        update_option( 'divi-ajax-filter_migrated', time() );
    }
}

/**
 * Apply URL parameter filters to WP_Query args for Divi 4 modules
 * 
 * This function handles URL-based filtering when ?filter=true is present.
 * It includes a fallback to parse $_SERVER['REQUEST_URI'] when $_GET is empty,
 * which can happen in certain caching/proxy configurations (e.g., Cloudways/Varnish).
 * 
 * @param array $args WP_Query arguments array
 * @param string|array $post_type_choose Post type(s) to filter
 * @param string $module_name Module name for debug logging (e.g., 'ArchiveLoop', 'MachineLoop')
 * @return array Modified WP_Query arguments with taxonomy filters applied
 */
if (!function_exists('daf_apply_url_filters_to_query')) {
    function daf_apply_url_filters_to_query($args, $post_type_choose, $module_name = 'Module') {
        $url_params = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (empty($url_params)) {
            $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : ''; // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended
            $query_string = $request_uri ? parse_url($request_uri, PHP_URL_QUERY) : '';
            if ($query_string) {
                parse_str($query_string, $url_params);
            }
        }

        if (isset($url_params['filter']) && $url_params['filter'] === 'true') {
            if (function_exists('daf_debug_log')) {
                daf_debug_log('url-filter', 'Applying URL parameters to Divi 4 ' . $module_name . ' initial query');
            }
            
            $available_taxonomies = array();
            if (is_array($post_type_choose)) {
                foreach ($post_type_choose as $pt) {
                    $taxonomies = get_object_taxonomies($pt, 'objects');
                    foreach ($taxonomies as $tax) {
                        $available_taxonomies[$tax->name] = $tax;
                    }
                }
            } else {
                $taxonomies = get_object_taxonomies($post_type_choose, 'objects');
                foreach ($taxonomies as $tax) {
                    $available_taxonomies[$tax->name] = $tax;
                }
            }
            
            foreach ($url_params as $param_key => $param_value) {
                if (in_array($param_key, array('filter', 'daf_debug', 'page', 'paged', 's', 'post_type', 'et_fb', 'PageSpeed'), true)) {
                    continue;
                }
                
                if (isset($available_taxonomies[$param_key])) {
                    $terms = sanitize_text_field(wp_unslash($param_value));
                    $terms_array = explode(',', $terms);
                    $terms_array = array_map('trim', $terms_array);
                    $terms_array = array_filter($terms_array);
                    
                    if (!empty($terms_array)) {
                        if (!isset($args['tax_query'])) {
                            $args['tax_query'] = array('relation' => 'AND');
                        }
                        
                        $args['tax_query'][] = array(
                            'taxonomy' => sanitize_key($param_key),
                            'field' => 'slug',
                            'terms' => $terms_array,
                            'operator' => 'IN'
                        );
                        
                        if (function_exists('daf_debug_log')) {
                            daf_debug_log('url-filter', 'Applied URL filter to ' . $module_name, array(
                                'taxonomy' => $param_key,
                                'terms' => $terms_array
                            ));
                        }
                    }
                }
            }

            // ACF meta_query filters: reuse the same logic that AJAX requests use.
            // include_main_loop() is loaded by daf-gutenberg.php via glob and handles
            // $GLOBALS['my_query_filters'] + $_GET to build the meta_query.
            // Ensure $_GET is populated so include_main_loop can read the filter values.
            $get_was_empty = empty( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( $get_was_empty && ! empty( $url_params ) ) {
                $_GET = $url_params; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            }

            if ( function_exists( 'include_main_loop' ) ) {
                $main_loop_result = include_main_loop( $args, $post_type_choose );
                if ( ! empty( $main_loop_result['args']['meta_query'] ) ) {
                    $args['meta_query'] = $main_loop_result['args']['meta_query'];

                    if ( function_exists( 'daf_debug_log' ) ) {
                        daf_debug_log( 'url-filter', 'Applied ACF meta_query filters to ' . $module_name . ' initial query', array(
                            'meta_query_count' => count( $main_loop_result['args']['meta_query'] ),
                        ) );
                    }
                }
            }

            if ( $get_was_empty && ! empty( $url_params ) ) {
                $_GET = array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            }
        }
        
        return $args;
    }
}
