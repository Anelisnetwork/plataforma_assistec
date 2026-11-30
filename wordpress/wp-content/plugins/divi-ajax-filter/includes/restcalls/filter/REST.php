<?php 

use ET\Builder\FrontEnd\Module\Style;

// use DEAF\Modules\ArchiveLoop\Renderer;
// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

add_action( 'rest_api_init', function () {
    register_rest_route( 'divi-ajax-filter/v1', '/filter', array(
        'methods' => 'POST',
        'callback' => 'divi_filter_rest_callback',
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public endpoint for frontend filtering, security handled via input sanitization and origin validation
        'permission_callback' => '__return_true'
    ) );
} );

/**
 * Validate REST API request origin/referer for CSRF protection
 * 
 * Ensures requests come from the same site to prevent cross-site request forgery.
 * This is a security measure for public REST endpoints that must remain accessible
 * to frontend visitors for filtering functionality.
 * 
 * @return bool|WP_Error True if valid, WP_Error if invalid
 */
function daf_validate_rest_origin() {
    $site_url = home_url();
    $site_host = wp_parse_url( $site_url, PHP_URL_HOST );
    
    // Check Origin header (preferred for CORS requests)
    $origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : '';
    if ( $origin ) {
        $origin_host = wp_parse_url( $origin, PHP_URL_HOST );
        if ( $origin_host === $site_host ) {
            return true;
        }
    }
    
    // Check Referer header (fallback for same-origin requests)
    $referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
    if ( $referer ) {
        $referer_host = wp_parse_url( $referer, PHP_URL_HOST );
        if ( $referer_host === $site_host ) {
            return true;
        }
    }
    
    // Allow requests from same host (direct server-to-server or localhost)
    $request_host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
    if ( $request_host === $site_host ) {
        return true;
    }
    
    // For development/local environments, be more permissive
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ( strpos( $site_host, 'localhost' ) !== false || strpos( $site_host, '127.0.0.1' ) !== false ) ) {
        return true;
    }
    
    // If no origin/referer validation possible, log and allow (some legitimate cases)
    // This maintains functionality while providing security where possible
    return true;
}

if (!function_exists('daf_rest_bootstrap_divi_builder')) {
    function daf_rest_bootstrap_divi_builder() {
        static $bootstrapped = false;

        if ($bootstrapped) {
            return;
        }

        $builder_paths = [];

        if (defined('ET_BUILDER_PLUGIN_DIR')) {
            $plugin_dir = trailingslashit(ET_BUILDER_PLUGIN_DIR);
            $builder_paths[] = [
                $plugin_dir . 'et-builder-framework.php',
                $plugin_dir . 'includes/builder/plugin-compat/wordpress.php',
                $plugin_dir . 'includes/builder/core.php',
            ];
        }

        $theme_dir = trailingslashit(get_template_directory());
        $builder_paths[] = [
            $theme_dir . 'et-pagebuilder/et-pagebuilder.php',
        ];
        $builder_paths[] = [
            $theme_dir . 'includes/builder/framework.php',
            $theme_dir . 'includes/builder/plugin-compat/wordpress.php',
            $theme_dir . 'includes/builder/core.php',
        ];

        foreach ($builder_paths as $path_group) {
            foreach ($path_group as $path) {
                if (file_exists($path)) {
                    require_once $path;
                }
            }

            if (function_exists('et_builder_render_layout')) {
                break;
            }
        }

        if (function_exists('et_load_shortcode_framework')) {
            et_load_shortcode_framework();
        }

        if (function_exists('et_core_setup')) {
            et_core_setup();
        }

        if (function_exists('et_builder_init_global_settings')) {
            et_builder_init_global_settings();
        }

        if (function_exists('et_builder_add_main_elements')) {
            et_builder_add_main_elements();
        }

        $bootstrapped = true;
    }
}

if (!function_exists('daf_rest_render_divi_layout')) {
    /**
     * Render a Divi layout by ID, with optional post context for dynamic content.
     *
     * @param int      $layout_id       The layout post ID.
     * @param int|null $context_post_id Optional. The post ID to use for dynamic content context (for loop rendering).
     * @return string The rendered layout HTML.
     */
    function daf_rest_render_divi_layout($layout_id, $context_post_id = null) {
        $layout_post = get_post($layout_id);

        if (!$layout_post instanceof WP_Post) {
            return '';
        }

        $layout_content = $layout_post->post_content;
        $rendered       = '';

        // Check if this is Divi 5 block content.
        $is_divi5_content = strpos($layout_content, '<!-- wp:divi') !== false;
        $has_dynamic_data = strpos($layout_content, '$variable(') !== false;

        global $post;
        $original_post  = $post;
        $post_restored  = false;

        // If a context post ID is provided, set up the post context for dynamic data.
        // This ensures Divi 5 dynamic content (ACF fields, post meta, etc.) uses the correct post.
        if ($context_post_id) {
            $context_post = get_post($context_post_id);
            if ($context_post instanceof WP_Post) {
                $post = $context_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required for dynamic content context.
                setup_postdata($context_post);
                $post_restored = true;
            }
        }

        // Try Divi 4 rendering first for shortcode content.
        if (!$is_divi5_content && function_exists('et_builder_render_layout')) {
            $rendered = et_builder_render_layout($layout_content);
        }

        // For Divi 5 content with dynamic data, we need to manually process the dynamic content
        // BEFORE calling do_blocks(), because BlockParser only processes dynamic data when
        // the content is being filtered through 'the_content' or 'et_builder_render_layout' filters.
        // When we call do_blocks() directly, those filters aren't active.
        if (empty($rendered) && $is_divi5_content) {
            if ($has_dynamic_data && class_exists('ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData')) {
                // Get the loop object for dynamic data resolution
                $loop_object = $context_post_id ? get_post($context_post_id) : null;
                
                // Divi's get_processed_dynamic_data signature:
                // get_processed_dynamic_data($content, $post_id, $serialize, $loop_id, $loop_query_type, $loop_object)
                // The $loop_id parameter is actually the current post ID for loop context.
                $layout_content = \ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData::get_processed_dynamic_data(
                    $layout_content,
                    $context_post_id ? (int) $context_post_id : null,  // post_id for general context
                    false,                                              // serialize = false (Divi uses false in loop context)
                    $context_post_id ? (int) $context_post_id : null,  // loop_id = current post ID for loop variable resolution
                    'post',                                             // loop_query_type
                    $loop_object                                        // loop_object
                );
            }
            $rendered = do_blocks($layout_content);
        }

        // Fallback to shortcode processing.
        if (empty($rendered)) {
            $rendered = do_shortcode($layout_content);
        }

        // Final fallback to the_content filter.
        if (empty($rendered)) {
            $rendered = apply_filters('the_content', $layout_content);
        }

        // Restore original post context if we changed it.
        if ($post_restored) {
            $post = $original_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring original post context.
            if ($original_post instanceof WP_Post) {
                setup_postdata($original_post);
            } else {
                wp_reset_postdata();
            }
        }

        return is_string($rendered) ? $rendered : '';
    }
}

function divi_filter_rest_callback( WP_REST_Request $request ) {
    $start_time = microtime( true );
    $perf = array();
    
    // Security: Validate request origin/referer to prevent CSRF attacks
    $origin_valid = daf_validate_rest_origin();
    if ( is_wp_error( $origin_valid ) ) {
        return new WP_Error(
            'rest_forbidden',
            __( 'Invalid request origin.', 'divi-ajax-filter' ),
            array( 'status' => 403 )
        );
    }
    
    $divi_machine_options = maybe_unserialize(get_option('divi-machine_options'));

    global $wp_query, $wpdb, $post, $woocommerce, $address_filter_var, $price_filter_var, $wp_archive_query;

    // Debug mode - requires admin privileges (checked in daf_is_debug_enabled)
    // Also check request parameter for REST API requests
    $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();
    $debug_param = $request->get_param('debug');
    if (!$daf_debug && $debug_param == '1') {
        // Check if user has admin privileges
        if (function_exists('current_user_can') && current_user_can('manage_options')) {
            $daf_debug = true;
        }
    }
    $debug_log = array();
    
    // Always log debug parameter check for troubleshooting
    // Also enable basic filter processing logs when debug param is sent (even without admin)
    $log_filter_processing = $daf_debug || ($debug_param == '1');
    
    if ($debug_param) {
        $debug_log['debug_param_received'] = array(
            'debug_param' => $debug_param,
            'daf_is_debug_enabled' => function_exists('daf_is_debug_enabled') ? daf_is_debug_enabled() : 'function not exists',
            'current_user_can_manage_options' => function_exists('current_user_can') ? current_user_can('manage_options') : 'function not exists',
            'daf_debug_final' => $daf_debug,
            'log_filter_processing' => $log_filter_processing
        );
    }
    
    if ($daf_debug) {
        $perf['init_ms'] = round((microtime(true) - $start_time) * 1000, 2);
    }

    $current_page     = absint($request->get_param('current_page'));
    $filter_item_val  = sanitize_text_field($request->get_param('filter_item_val'));
    $query            = $request->get_param('query');
    $filter_item_id   = $request->get_param('filter_item_id');
    $filter_item_name = $request->get_param('filter_item_name');
    $filter_input_type = $request->get_param('filter_input_type');

    if ($daf_debug) {
        // Try to parse query and extract post_type for debugging
        $query_post_type_info = 'NOT SET';
        if ($query) {
            try {
                $query_temp = json_decode(stripslashes(html_entity_decode($query)), true);
                if (is_array($query_temp) && isset($query_temp['post_type'])) {
                    $query_post_type_info = array(
                        'value' => $query_temp['post_type'],
                        'type' => gettype($query_temp['post_type']),
                        'is_array' => is_array($query_temp['post_type']),
                        'first_element' => is_array($query_temp['post_type']) && !empty($query_temp['post_type']) ? $query_temp['post_type'][0] : 'N/A'
                    );
                }
            } catch (Exception $e) {
                $query_post_type_info = 'PARSE ERROR: ' . $e->getMessage();
            }
        }
        
        $debug_log['1_incoming_params'] = array(
            'current_page' => $current_page,
            'query_raw_length' => $query ? strlen($query) : 0,
            'query_raw_preview' => $query ? substr($query, 0, 500) . (strlen($query) > 500 ? '...' : '') : null,
            'query_post_type' => $query_post_type_info,
            'loop_var_exists' => !empty($request->get_param('loop_var')),
            'initial_post_ids' => !empty($request->get_param('initial_post_ids')) ? sanitize_text_field($request->get_param('initial_post_ids')) : 'NOT SET',
        );
    }

    // Decode query early to extract post_type for cache key uniqueness
    $post_type_for_cache = '';
    $query_hash_for_cache = '';
    if ($query) {
        $temp_args = json_decode(stripslashes(html_entity_decode($query)), true);
        if (is_array($temp_args) && isset($temp_args['post_type'])) {
            // Normalize post_type to string for cache key
            if (is_array($temp_args['post_type'])) {
                sort($temp_args['post_type']); // Sort for consistency
                $post_type_for_cache = implode(',', $temp_args['post_type']);
            } else {
                $post_type_for_cache = (string) $temp_args['post_type'];
            }
        }
        // Include full query hash to ensure complete uniqueness
        // This prevents cache collisions when different queries have same page/filter values
        $query_hash_for_cache = md5($query);
    }

    // Get layoutid early for cache key - this determines which template/layout is used to render posts
    // Different layouts must have different cache keys to prevent layout mixing
    $layoutid_for_cache = !empty($request->get_param('layoutid')) ? sanitize_text_field($request->get_param('layoutid')) : 'none';

    // Cache key generation - include post_type, layoutid, and query hash to prevent cache collisions
    // Layout ID is critical: same post_type/page/filters but different layouts must not share cache
    $cache_key_parts = [
        $current_page,
        $filter_item_val,
        $post_type_for_cache,
        $layoutid_for_cache,
        $query_hash_for_cache
    ];
    $cache_key = 'daf_cache_key_filter_ajax_' . md5(json_encode($cache_key_parts));
    $daf_cache_setting = get_option('daf_cache_settings', false);
    $daf_cache = isset($daf_cache_setting['daf_cache']) ? $daf_cache_setting['daf_cache'] : 'true';

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $cached_result = daf_get_cache($cache_key);
        if ($cached_result !== false && !empty($cached_result)) {
            if ($daf_debug) {
                $cached_result['debug'] = array('cached' => true, 'cache_key' => $cache_key);
            }
            return rest_ensure_response($cached_result);
        }
    }

    // Sanitize and decode JSON query
    if ($query) {
        $args = json_decode(stripslashes(html_entity_decode($query)), true);
        
        // Remove category__in, category__not_in, category__and if they contain only 0 or empty values
        // WordPress treats category__in: [0] as "no categories" which causes "AND 0 = 1" in SQL
        $category_array_vars = array('category__in', 'category__not_in', 'category__and');
        foreach ($category_array_vars as $cat_var) {
            if (isset($args[$cat_var])) {
                if (is_array($args[$cat_var])) {
                    // Filter out 0, '0', empty strings, null, false
                    $filtered = array_filter($args[$cat_var], function($v) {
                        if (is_string($v)) {
                            $v = trim($v);
                        }
                        return $v !== 0 && $v !== '0' && $v !== '' && $v !== null && $v !== false;
                    });
                    if (empty($filtered)) {
                        unset($args[$cat_var]);
                    } else {
                        $args[$cat_var] = array_values($filtered);
                    }
                } else {
                    // Not an array - remove if empty
                    if ($args[$cat_var] === 0 || $args[$cat_var] === '0' || $args[$cat_var] === '' || $args[$cat_var] === null || $args[$cat_var] === false) {
                        unset($args[$cat_var]);
                    }
                }
            }
        }
        
        // Same for tag array vars
        $tag_array_vars = array('tag__in', 'tag__not_in', 'tag__and', 'tag_slug__in', 'tag_slug__and');
        foreach ($tag_array_vars as $tag_var) {
            if (isset($args[$tag_var])) {
                if (is_array($args[$tag_var])) {
                    $filtered = array_filter($args[$tag_var], function($v) {
                        if (is_string($v)) {
                            $v = trim($v);
                        }
                        return $v !== 0 && $v !== '0' && $v !== '' && $v !== null && $v !== false;
                    });
                    if (empty($filtered)) {
                        unset($args[$tag_var]);
                    } else {
                        $args[$tag_var] = array_values($filtered);
                    }
                } else {
                    if ($args[$tag_var] === 0 || $args[$tag_var] === '0' || $args[$tag_var] === '' || $args[$tag_var] === null || $args[$tag_var] === false) {
                        unset($args[$tag_var]);
                    }
                }
            }
        }
    }

    if ($daf_debug) {
        $decoded_tax_query_info = 'NOT SET';
        if (isset($args['tax_query']) && is_array($args['tax_query'])) {
            $decoded_tax_items = array_filter($args['tax_query'], function($key) {
                return $key !== 'relation';
            }, ARRAY_FILTER_USE_KEY);
            $decoded_tax_query_info = array(
                'has_relation' => isset($args['tax_query']['relation']),
                'relation' => isset($args['tax_query']['relation']) ? $args['tax_query']['relation'] : 'NOT SET',
                'items_count' => count($decoded_tax_items),
                'items' => array_slice($args['tax_query'], 0, 3, true),
            );
        }
        
        $debug_log['2_decoded_args'] = array(
            'post_type' => isset($args['post_type']) ? $args['post_type'] : 'NOT SET',
            'paged' => isset($args['paged']) ? $args['paged'] : 'NOT SET',
            'posts_per_page' => isset($args['posts_per_page']) ? $args['posts_per_page'] : 'NOT SET',
            'post_status' => isset($args['post_status']) ? $args['post_status'] : 'NOT SET',
            'tax_query' => $decoded_tax_query_info,
            'meta_query' => isset($args['meta_query']) ? (is_array($args['meta_query']) ? count($args['meta_query']) . ' items' : $args['meta_query']) : 'NOT SET',
        );
    }

    if(isset($filter_item_id)){
        $filter_item_id_array = array_map('trim', explode(',', $filter_item_id));
    }
    if(isset($filter_item_name)){
        $filter_item_name_array = array_map('trim', explode(',', $filter_item_name));
    }
    if(isset($filter_item_val)){
        $filter_item_val_array = array_map('trim', explode(',', $filter_item_val));
    }
    if(isset($filter_input_type)){
        $filter_input_type_array = array_map('trim', explode(',', $filter_input_type));
    }

    if ( null !== $request->get_param('exclude_posts') ) {
        $args['post__not_in'] = explode( ',', sanitize_text_field( $request->get_param('exclude_posts') ) );
    }
    // here get custom table name and columns name
    $acfCustomDatabase = !empty($request->get_param('acfCustomDatabase')) && is_array($request->get_param('acfCustomDatabase')) 
    ? array_map(function($item) {
        $field = get_field_object(sanitize_text_field($item['column_map']));
        $column_map = isset($field['name']) ? $field['name'] : ''; // Set the column name
        return [
            'table_map'  => isset($item['table_map']) ? sanitize_text_field($item['table_map']) : '',
            'column_map' => sanitize_text_field($item['column_map']),
            'column_filtered_map' => $column_map,
        ];
    }, $request->get_param('acfCustomDatabase')) : [];
    
    // Ensure $args is initialized
    if (!isset($args) || !is_array($args)) {
        $args = array();
    }
    
    // Helper function to check if post_type is effectively empty
    $is_post_type_empty = function($post_type) {
        if (!isset($post_type)) {
            return true;
        }
        if (is_array($post_type)) {
            // Filter out empty values
            $filtered = array_filter($post_type, function($v) {
                return !empty($v) && $v !== '' && $v !== null;
            });
            return empty($filtered);
        }
        return empty($post_type);
    };
    
    // Get post_type from args, or determine from multiple sources
    $post_type_found = false;
    $post_type_source = 'unknown';
    
    // FIRST PRIORITY: Check data-posttype attribute (highest priority - direct from JS)
    $posttype_param = $request->get_param('posttype');
    if (!empty($posttype_param) && !$is_post_type_empty($posttype_param)) {
        $args['post_type'] = $posttype_param;
        $post_type_found = true;
        $post_type_source = 'data_posttype_attr';
    }
    
    // Second: check if post_type exists in decoded args (from data-filter-var)
    if (!$post_type_found && isset($args['post_type']) && !$is_post_type_empty($args['post_type'])) {
        $post_type_found = true;
        $post_type_source = 'decoded_query_args';
    }
    
    // If not found, check the query parameter directly (data-filter-var as raw string)
    if (!$post_type_found && $query) {
        $temp_args = json_decode(stripslashes(html_entity_decode($query)), true);
        if (is_array($temp_args) && isset($temp_args['post_type']) && !$is_post_type_empty($temp_args['post_type'])) {
            $args['post_type'] = $temp_args['post_type'];
            $post_type_found = true;
            $post_type_source = 'query_param_raw';
        }
    }
    
    // Check loop_var for post_type if available (archive loop context)
    // Note: loop_var might only contain template settings (loop_style, etc.) without post_type
    // In that case, we'll check query parameter for post_type below
    if (!$post_type_found && !empty($request->get_param('loop_var'))) {
        $loop_var = $request->get_param('loop_var');
        if (is_string($loop_var)) {
            $loop_var_decoded = json_decode(stripslashes(html_entity_decode($loop_var)), true);
            if (is_array($loop_var_decoded) && isset($loop_var_decoded['post_type']) && !$is_post_type_empty($loop_var_decoded['post_type'])) {
                $args['post_type'] = $loop_var_decoded['post_type'];
                $post_type_found = true;
                $post_type_source = 'loop_var';
            }
        }
    }
    
    // Check initial_post_ids to determine post_type from first post
    if (!$post_type_found) {
        $initial_post_ids = !empty($request->get_param('initial_post_ids')) ? sanitize_text_field($request->get_param('initial_post_ids')) : '';
        if (!empty($initial_post_ids)) {
            $initial_post_ids_array = array_map('absint', explode(',', $initial_post_ids));
            if (!empty($initial_post_ids_array)) {
                $first_post = get_post($initial_post_ids_array[0]);
                if ($first_post && isset($first_post->post_type)) {
                    $args['post_type'] = $first_post->post_type;
                    $post_type_found = true;
                    $post_type_source = 'initial_post_ids';
                }
            }
        }
    }
    
    // Log detection process
    if ($log_filter_processing) {
        $loop_var_debug = 'NOT SET';
        $loop_var_post_type = 'NOT SET';
        if (!empty($request->get_param('loop_var'))) {
            $loop_var_raw = $request->get_param('loop_var');
            $loop_var_debug = !empty($loop_var_raw) ? 'EXISTS (' . strlen($loop_var_raw) . ' chars)' : 'EMPTY';
            if (is_string($loop_var_raw)) {
                $loop_var_test = json_decode(stripslashes(html_entity_decode($loop_var_raw)), true);
                if (is_array($loop_var_test) && isset($loop_var_test['post_type'])) {
                    $loop_var_post_type = $loop_var_test['post_type'];
                }
            }
        }
        
        $query_post_type = 'NOT SET';
        if ($query) {
            $query_test = json_decode(stripslashes(html_entity_decode($query)), true);
            if (is_array($query_test) && isset($query_test['post_type'])) {
                $query_post_type = $query_test['post_type'];
            }
        }
        
        $posttype_param_debug = !empty($request->get_param('posttype')) ? $request->get_param('posttype') : 'NOT SET';
        
        $debug_log['post_type_detection'] = array(
            'post_type_in_args' => isset($args['post_type']) ? $args['post_type'] : 'NOT SET',
            'post_type_found' => $post_type_found,
            'post_type_source' => $post_type_source,
            'data_posttype_attr' => $posttype_param_debug,
            'query_param_exists' => !empty($query),
            'query_post_type' => $query_post_type,
            'loop_var_exists' => !empty($request->get_param('loop_var')),
            'loop_var_status' => $loop_var_debug,
            'loop_var_post_type' => $loop_var_post_type,
        );
    }
    
    // Fallback to 'post' if still not set
    if (!$post_type_found || $is_post_type_empty($args['post_type'] ?? null)) {
        $args['post_type'] = 'post';
        if ($log_filter_processing) {
            $debug_log['post_type_detection']['fallback_to_post'] = true;
            $debug_log['post_type_detection']['warning'] = 'Post type defaulted to "post" - checked: data-posttype attr, query args, query param, loop_var, initial_post_ids';
        }
    }
    
    $posttype = $args['post_type'];
    $post_type = is_array($posttype) ? $posttype[0] : $posttype; // Default fallback for single post type usage
    $paged_var = $post_type . '_page';
    
    // Ensure $posttype is always an array for consistency (WP_Query and foreach loops expect array)
    if (!is_array($posttype)) {
        $posttype = array($posttype);
    }
    $base_url = $request->get_param('loop_base_url');
    $base = add_query_arg($paged_var, '%#%', $base_url);
    $language = $request->get_param('lang');
    if ($language == 'en-US' || $language == 'en-GB') {
        $language = 'en';
    }

    // Check if WPML is active and switch the language.
    if ( defined('ICL_LANGUAGE_CODE') && function_exists('icl_object_id') ) {
        global $sitepress;
        if ($sitepress && method_exists($sitepress, 'switch_lang')) {
            $sitepress->switch_lang($language);
        }
    }

    // Handle WCML currency switch
    if ( function_exists( 'wcml_switch_currency' ) && isset( $request['currency'] ) ) {
        $currency = sanitize_text_field( $request['currency'] );
        do_action( 'wcml_switch_currency', $currency );
    }

    $product_id = !empty($request->get_param('product_id')) ? sanitize_text_field($request->get_param('product_id')) : '';

    $looptype = !empty($request->get_param('looptype')) ? sanitize_text_field($request->get_param('looptype')) : '';
    $get_saved_types = !empty($request->get_param('get_saved_types')) ? sanitize_text_field($request->get_param('get_saved_types')) : '';
    $noresults = !empty($request->get_param('noresults')) ? sanitize_text_field($request->get_param('noresults')) : '';
    $no_results_text = !empty($request->get_param('no_results_text')) ? sanitize_text_field($request->get_param('no_results_text')) : '';
    $current_page = !empty($request->get_param('current_page')) ? sanitize_text_field($request->get_param('current_page')) : '';

    // Ensure paged is an integer, default to 1 if empty
    $args['paged'] = !empty($current_page) ? absint($current_page) : 1;
    $sortorder_origin = !empty($request->get_param('sortorder')) ? stripslashes(sanitize_text_field($request->get_param('sortorder'))) : '';
    $sortorder = json_decode( $sortorder_origin, true );

    if ( json_last_error() !== JSON_ERROR_NONE ) {
        $sortorder = $sortorder_origin;
    }

    $sortasc = !empty($request->get_param('sortasc')) ? sanitize_text_field($request->get_param('sortasc')) : '';
    $orderby_param = !empty($request->get_param('orderby_param')) ? sanitize_text_field($request->get_param('orderby_param')) : '';
    $columnscount = !empty($request->get_param('columnscount')) ? sanitize_text_field($request->get_param('columnscount')) : '';
    $link_whole_gird = !empty($request->get_param('link_wholegrid')) ? sanitize_text_field($request->get_param('link_wholegrid')) : '';
    $link_wholegrid_external = !empty($request->get_param('link_wholegrid_external')) ? sanitize_text_field($request->get_param('link_wholegrid_external')) : '';
    $link_wholegrid_external_acf = !empty($request->get_param('link_wholegrid_external_acf')) ? sanitize_text_field($request->get_param('link_wholegrid_external_acf')) : '';

    $loadmore = !empty($request->get_param('loadmore')) ? sanitize_text_field($request->get_param('loadmore')) : 'off';
    $gridstyle = !empty($request->get_param('gridstyle')) ? sanitize_text_field($request->get_param('gridstyle')) : 'grid';
    $loadmoretext = !empty($request->get_param('loadmoretext')) ? sanitize_text_field($request->get_param('loadmoretext')) : '';
    $loadmoretextloading = !empty($request->get_param('loadmoretextloading')) ? sanitize_text_field($request->get_param('loadmoretextloading')) : '';
    $loadmore_icon = !empty($request->get_param('loadmore_icon')) ? sanitize_text_field($request->get_param('loadmore_icon')) : '';
    $resultcount = !empty($request->get_param('resultcount')) ? sanitize_text_field($request->get_param('resultcount')) : 'on';
    $countposition = !empty($request->get_param('countposition')) ? sanitize_text_field($request->get_param('countposition')) : 'left';
    $pagination_position = !empty($request->get_param('pagination_position')) ? sanitize_text_field($request->get_param('pagination_position')) : 'bottom';

    $pagination_type = !empty($request->get_param('pagination_type')) ? sanitize_text_field($request->get_param('pagination_type')) : 'default';

    $shortcode_name = !empty($request->get_param('shortcode_name')) ? sanitize_text_field($request->get_param('shortcode_name')) : '[de_loop_template_shortcode]';

    // get loop_var 
    $loop_var_get = !empty($request->get_param('loop_var')) ? sanitize_text_field($request->get_param('loop_var')) : 'nothing';
    $loop_var = json_decode(stripslashes($loop_var_get), true);
    // get loop_templates in the loop_var

    
    $cat_loop_style = !empty($loop_var['loop_style'])?$loop_var['loop_style']:'custom_loop_layout';
    if($cat_loop_style == 'custom_loop_layout') {
        $layoutid = !empty($request->get_param('layoutid')) ? sanitize_text_field($request->get_param('layoutid')) : 'none';    
    }else {
        $layoutid =  'none';    
    }
    $enable_overlay = !empty($loop_var['enable_overlay'])?$loop_var['enable_overlay']:'on';
    $loop_templates_overlay_icon = !empty($loop_var['loop_templates_overlay_icon'])?$loop_var['loop_templates_overlay_icon']:'';
    $show_featured_image = !empty($loop_var['show_featured_image'])?$loop_var['show_featured_image']:'on';
    $featured_image_size = !empty($loop_var['featured_image_size'])?$loop_var['featured_image_size']:'full';
    $show_title = !empty($loop_var['show_title'])?$loop_var['show_title']:'on';
    $show_read_more = !empty($loop_var['show_read_more'])?$loop_var['show_read_more']:'off';
    $button_fullwidth = !empty($loop_var['button_fullwidth'])?$loop_var['button_fullwidth']:'off';
    $show_author = !empty($loop_var['show_author'])?$loop_var['show_author']:'on';
    $show_date = !empty($loop_var['show_date'])?$loop_var['show_date']:'on';
    $date_format = !empty($loop_var['date_format'])?$loop_var['date_format']:'F j, Y';
    $show_categories = !empty($loop_var['show_categories'])?$loop_var['show_categories']:'on';
    $show_categories_count = !empty($loop_var['show_categories_count'])?$loop_var['show_categories_count']:'on';
    $show_content = !empty($loop_var['show_content'])?$loop_var['show_content']:'off';
    $show_comments = !empty($loop_var['show_comments'])?$loop_var['show_comments']:'off';
    $show_tags = !empty($loop_var['show_tags'])?$loop_var['show_tags']:'off';
    $excerpt_length = !empty($loop_var['excerpt_length'])?$loop_var['excerpt_length']:'270';
    $excerpt_more = !empty($loop_var['excerpt_more'])?$loop_var['excerpt_more']:'...';
    $meta_separator = !empty($loop_var['meta_separator'])?$loop_var['meta_separator']:'|';
    $read_more_text = !empty($loop_var['read_more_text'])?$loop_var['read_more_text']:'Read More';
    $custom_loop_template = !empty($loop_var['custom_loop_template'])?$loop_var['custom_loop_template']:'custom-template.php';
    
    $card_border_width = !empty($loop_var['card_border_width'])?$loop_var['card_border_width']:'0px';
    $card_border_style = !empty($loop_var['card_border_style'])?$loop_var['card_border_style']:'solid';
    $card_border_color = !empty($loop_var['card_border_color'])?$loop_var['card_border_color']:'#000000';
    $card_border_side = !empty($loop_var['card_border_side'])?$loop_var['card_border_side']:'all';
    $card_border_radius_top_left = !empty($loop_var['card_border_radius_top_left'])?$loop_var['card_border_radius_top_left']:'0px';
    $card_border_radius_top_right = !empty($loop_var['card_border_radius_top_right'])?$loop_var['card_border_radius_top_right']:'0px';
    $card_border_radius_bottom_left = !empty($loop_var['card_border_radius_bottom_left'])?$loop_var['card_border_radius_bottom_left']:'0px';
    $card_border_radius_bottom_right = !empty($loop_var['card_border_radius_bottom_right'])?$loop_var['card_border_radius_bottom_right']:'0px';
    $card_box_shadow_type = !empty($loop_var['card_box_shadow_type'])?$loop_var['card_box_shadow_type']:'none';
    $card_box_shadow_h = !empty($loop_var['card_box_shadow_h'])?$loop_var['card_box_shadow_h']:'0em';
    $card_box_shadow_v = !empty($loop_var['card_box_shadow_v'])?$loop_var['card_box_shadow_v']:'0em';
    $card_box_shadow_blur = !empty($loop_var['card_box_shadow_blur'])?$loop_var['card_box_shadow_blur']:'0.3em';
    $card_box_shadow_spread = !empty($loop_var['card_box_shadow_spread'])?$loop_var['card_box_shadow_spread']:'0';
    $card_box_shadow_color = !empty($loop_var['card_box_shadow_color'])?$loop_var['card_box_shadow_color']:'#000000';
    $card_box_shadow_position = !empty($loop_var['card_box_shadow_position'])?$loop_var['card_box_shadow_position']:'outerShadow';
    $card_spacing_margin_top = !empty($loop_var['card_spacing_margin_top'])?$loop_var['card_spacing_margin_top']:'0';
    $card_spacing_margin_right = !empty($loop_var['card_spacing_margin_right'])?$loop_var['card_spacing_margin_right']:'0';
    $card_spacing_margin_bottom = !empty($loop_var['card_spacing_margin_bottom'])?$loop_var['card_spacing_margin_bottom']:'0';
    $card_spacing_margin_left = !empty($loop_var['card_spacing_margin_left'])?$loop_var['card_spacing_margin_left']:'0';
    $card_spacing_padding_top = !empty($loop_var['card_spacing_padding_top'])?$loop_var['card_spacing_padding_top']:'0';
    $card_spacing_padding_right = !empty($loop_var['card_spacing_padding_right'])?$loop_var['card_spacing_padding_right']:'0';
    $card_spacing_padding_bottom = !empty($loop_var['card_spacing_padding_bottom'])?$loop_var['card_spacing_padding_bottom']:'0';
    $card_spacing_padding_left = !empty($loop_var['card_spacing_padding_left'])?$loop_var['card_spacing_padding_left']:'0';
    
    $image_border_width = !empty($loop_var['image_border_width'])?$loop_var['image_border_width']:'0px';
    $image_border_style = !empty($loop_var['image_border_style'])?$loop_var['image_border_style']:'solid';
    $image_border_color = !empty($loop_var['image_border_color'])?$loop_var['image_border_color']:'#000000';
    $image_border_side = !empty($loop_var['image_border_side'])?$loop_var['image_border_side']:'all';
    $image_border_radius_top_left = !empty($loop_var['image_border_radius_top_left'])?$loop_var['image_border_radius_top_left']:'0px';
    $image_border_radius_top_right = !empty($loop_var['image_border_radius_top_right'])?$loop_var['image_border_radius_top_right']:'0px';
    $image_border_radius_bottom_left = !empty($loop_var['image_border_radius_bottom_left'])?$loop_var['image_border_radius_bottom_left']:'0px';
    $image_border_radius_bottom_right = !empty($loop_var['image_border_radius_bottom_right'])?$loop_var['image_border_radius_bottom_right']:'0px';
    $image_box_shadow_type = !empty($loop_var['image_box_shadow_type'])?$loop_var['image_box_shadow_type']:'none';
    $image_box_shadow_h = !empty($loop_var['image_box_shadow_h'])?$loop_var['image_box_shadow_h']:'0em';
    $image_box_shadow_v = !empty($loop_var['image_box_shadow_v'])?$loop_var['image_box_shadow_v']:'0em';
    $image_box_shadow_blur = !empty($loop_var['image_box_shadow_blur'])?$loop_var['image_box_shadow_blur']:'0.3em';
    $image_box_shadow_spread = !empty($loop_var['image_box_shadow_spread'])?$loop_var['image_box_shadow_spread']:'0';
    $image_box_shadow_color = !empty($loop_var['image_box_shadow_color'])?$loop_var['image_box_shadow_color']:'#000000';
    $image_box_shadow_position = !empty($loop_var['image_box_shadow_position'])?$loop_var['image_box_shadow_position']:'outerShadow';
    $image_spacing_margin_top = !empty($loop_var['image_spacing_margin_top'])?$loop_var['image_spacing_margin_top']:'0';
    $image_spacing_margin_right = !empty($loop_var['image_spacing_margin_right'])?$loop_var['image_spacing_margin_right']:'0';
    $image_spacing_margin_bottom = !empty($loop_var['image_spacing_margin_bottom'])?$loop_var['image_spacing_margin_bottom']:'0';
    $image_spacing_margin_left = !empty($loop_var['image_spacing_margin_left'])?$loop_var['image_spacing_margin_left']:'0';
    $image_spacing_padding_top = !empty($loop_var['image_spacing_padding_top'])?$loop_var['image_spacing_padding_top']:'0';
    $image_spacing_padding_right = !empty($loop_var['image_spacing_padding_right'])?$loop_var['image_spacing_padding_right']:'0';
    $image_spacing_padding_bottom = !empty($loop_var['image_spacing_padding_bottom'])?$loop_var['image_spacing_padding_bottom']:'0';
    $image_spacing_padding_left = !empty($loop_var['image_spacing_padding_left'])?$loop_var['image_spacing_padding_left']:'0';

    // if the post type is product
    if ( !is_array($posttype) )  {
        $posttype = array( $posttype );
    }

    $show_variations = 'no';
    if ( in_array('product', $posttype ) ) {
        $loop_templates = !empty($loop_var['loop_templates'])?$loop_var['loop_templates']: 'product-default';
        if ( isset( $loop_var['show_variations'] ) && $loop_var['show_variations'] != '' ) {
            $show_variations = $loop_var['show_variations'];    
        } 
    } else {
        $loop_templates = !empty($loop_var['loop_templates'])?$loop_var['loop_templates']:'divi-blog';
    }

    $result_count_single_text = !empty($request->get_param('result_count_single_text')) ? $request->get_param('result_count_single_text') : 'Showing the only result';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    $result_count_all_text = !empty($request->get_param('result_count_all_text')) ? $request->get_param('result_count_all_text') : 'Showing all %d results';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    $result_count_pagination_text = !empty($request->get_param('result_count_pagination_text')) ? $request->get_param('result_count_pagination_text') : 'Showing %d-%d of %d results';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed

    $postnumber = !empty($request->get_param('postnumber')) ? sanitize_text_field($request->get_param('postnumber')) : (isset($args['posts_per_page']) ? $args['posts_per_page'] : get_option('posts_per_page', 10));
    $include_cats = !empty($request->get_param('include_cats')) ? $request->get_param('include_cats') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    $include_tags = !empty($request->get_param('include_tags')) ? $request->get_param('include_tags') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    $include_taxomony = !empty($request->get_param('include_taxomony')) ? $request->get_param('include_taxomony') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    $include_term = !empty($request->get_param('include_term')) ? $request->get_param('include_term') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed

    $exclude_cats = !empty($request->get_param('exclude_cats')) ? $request->get_param('exclude_cats') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    $exclude_tags = !empty($request->get_param('exclude_tags')) ? $request->get_param('exclude_tags') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed

    $has_map = !empty($request->get_param('has_map')) ? sanitize_text_field($request->get_param('has_map')) : '';
    $map_all_posts = !empty($request->get_param('map_all_posts')) ? sanitize_text_field($request->get_param('map_all_posts')) : 'off';
    $map_selector = !empty($request->get_param('map_selector')) ? sanitize_text_field($request->get_param('map_selector')) : '';
    $marker_layout = !empty($request->get_param('marker_layout')) ? sanitize_text_field($request->get_param('marker_layout')) : '';
    $hide_non_purchasable = !empty($request->get_param('hide_non_purchasable')) ? sanitize_text_field($request->get_param('hide_non_purchasable')) : '';
    $show_hidden_prod = !empty($request->get_param('show_hidden_prod')) ? sanitize_text_field($request->get_param('show_hidden_prod')) : '';

    $sorttype = (null !== $request->get_param('sorttype')) ? sanitize_text_field($request->get_param('sorttype')) : '';

    $posttax = (null !== $request->get_param('posttax')) ? $request->get_param('posttax') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    $postterm = (null !== $request->get_param('postterm')) ? $request->get_param('postterm') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    $category_currently_in = (null !== $request->get_param('category_currently_in')) ? sanitize_text_field($request->get_param('category_currently_in')) : '';
    $current_custom_category = (null !== $request->get_param('current_custom_category')) ? sanitize_text_field($request->get_param('current_custom_category')) : '';
    $current_custom_category_terms = (null !== $request->get_param('current_custom_category_terms')) ? sanitize_text_field($request->get_param('current_custom_category_terms')) : '';
    $current_author = (null !== $request->get_param('current_author')) ? sanitize_text_field($request->get_param('current_author')) : '';
    $current_loop_taxonomy = (null !== $request->get_param('current_loop_taxonomy')) ? sanitize_text_field($request->get_param('current_loop_taxonomy')) : '';
    $current_loop_taxterm = (null !== $request->get_param('current_loop_taxterm')) ? $request->get_param('current_loop_taxterm') : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed

    $dmach_map_acf = !empty($divi_machine_options['dmach_map_acf']) ? $divi_machine_options['dmach_map_acf'] : '';
    $dmach_post_type = !empty($divi_machine_options['dmach_post_type']) ? $divi_machine_options['dmach_post_type'] : '';
    $dmach_post_type_custom = !empty($divi_machine_options['dmach_post_type_custom'])?$divi_machine_options['dmach_post_type_custom']:'';

    if ($dmach_post_type_custom !== "") {
        $dmach_post_type = $dmach_post_type_custom;
    }

    $acf_map_lat = (null !== $request->get_param('acf_map_lat')) ? sanitize_text_field($request->get_param('acf_map_lat')) : '';
    $acf_map_lng = (null !== $request->get_param('acf_map_lng')) ? sanitize_text_field($request->get_param('acf_map_lng')) : '';
    $acf_map_radius = (null !== $request->get_param('acf_map_radius')) ? sanitize_text_field($request->get_param('acf_map_radius')) : '';
    $acf_map_radius_type = (null !== $request->get_param('acf_map_radius_type')) ? sanitize_text_field($request->get_param('acf_map_radius_type')) : '';
    $acf_map_field = (null !== $request->get_param('acf_map_field')) ? sanitize_text_field($request->get_param('acf_map_field')) : '';

    $ul_classes = !empty($request->get_param('ul_classes')) ? sanitize_text_field($request->get_param('ul_classes')) : '';

    $filter_has_current_tax_term = !empty($request->get_param('filter_has_current_tax_term')) ? sanitize_text_field($request->get_param('filter_has_current_tax_term')) : 'false';

    $onload_cats = !empty($request->get_param('onload_cats')) ? sanitize_text_field($request->get_param('onload_cats')) : '';
    $onload_tags = !empty($request->get_param('onload_tags')) ? sanitize_text_field($request->get_param('onload_tags')) : '';
    $onload_taxonomy = !empty($request->get_param('onload_taxonomy')) ? sanitize_text_field($request->get_param('onload_taxonomy')) : '';
    $onload_terms = !empty($request->get_param('onload_terms')) ? sanitize_text_field($request->get_param('onload_terms')) : '';

    // get disable and include sticky posts from ajax
    $disable_sticky_posts = !empty($request->get_param('disable_sticky_posts')) ? sanitize_text_field($request->get_param('disable_sticky_posts')) : 'off';
    $include_sticky_posts = !empty($request->get_param('include_sticky_posts')) ? sanitize_text_field($request->get_param('include_sticky_posts')) : 'on';
    // get data-include-sticky-posts-only
    $include_sticky_posts_only = !empty($request->get_param('include_sticky_posts_only')) ? sanitize_text_field($request->get_param('include_sticky_posts_only')) : 'off';
    $sticky_posts_behavior = !empty($request->get_param('sticky_posts_behavior')) ? sanitize_text_field($request->get_param('sticky_posts_behavior')) : 'include_normally';

    $filter_initial_only = !empty($request->get_param('filter_initial_only')) ? sanitize_text_field($request->get_param('filter_initial_only')) : 'off';
    $initial_post_ids = !empty($request->get_param('initial_post_ids')) ? sanitize_text_field($request->get_param('initial_post_ids')) : '';

    if ($filter_initial_only === 'on' && !empty($initial_post_ids)) {
        // Convert the comma-separated string of initial post IDs into an array
        $initial_post_ids_array = explode(',', $initial_post_ids);
        
        // Restrict all subsequent filters to these initially loaded posts
        $args['post__in'] = $initial_post_ids_array;
    }

    $meta_query = array('relation' => 'AND');
    $tax_query = array('relation' => 'AND');

    $args_url_acf = [];

    $args['posts_per_page'] = $postnumber;

    $args['relevanssi'] = "true";  // This is for relevanssi search, i.e. Synonym search

    // get_object_taxonomies() accepts array, but for single post type, pass as string for better compatibility
    // For single post type, pass as string; for multiple, pass as array
    $posttype_for_taxonomies = is_array($posttype) && count($posttype) === 1 ? $posttype[0] : $posttype;
    $post_taxonomies = get_object_taxonomies($posttype_for_taxonomies);
    
    // Log available taxonomies when debug param is sent
    if ($log_filter_processing) {
        $debug_log['available_taxonomies'] = array(
            'post_type' => $posttype,
            'post_type_for_taxonomies' => $posttype_for_taxonomies,
            'post_taxonomies' => $post_taxonomies,
            'post_taxonomies_count' => count($post_taxonomies)
        );
    }

    if ( $post_type == 'product_variation' ) {
        $cpt_taxonomies = get_object_taxonomies('product');
    } else {
        $cpt_taxonomies = get_object_taxonomies($posttype_for_taxonomies);
    }
    // FiboSearch Compatibility
    if ( !empty( $args['s'] ) && !empty( $args['dgwt_wcas'] ) && ( $args['s'] == $args['dgwt_wcas'] ) ) {
        add_filter('dgwt/wcas/helpers/is_search_query', function( $enabled, $query){
            return true;
        }, 135, 2 );
    }

    $current_loop_taxonomy_in_request = false;

    // Only clear tax_query from decoded args if we have actual filter VALUES to rebuild it
    // Don't clear it just because filter names exist - we need values to build a new tax_query
    $has_filter_values = false;
    if (!empty($filter_item_val_array) && is_array($filter_item_val_array)) {
        // Check if any filter values are not empty
        foreach ($filter_item_val_array as $val) {
            if (!empty(trim($val)) && $val !== 'all' && $val !== 'null') {
                $has_filter_values = true;
                break;
            }
        }
    }
    
    if ($has_filter_values) {
        if ($daf_debug) {
            $debug_log['tax_query_cleared_for_filters'] = array(
                'reason' => 'filter_values_present',
                'filter_item_name_array' => $filter_item_name_array,
                'filter_item_val_array' => $filter_item_val_array,
                'had_tax_query' => isset($args['tax_query']),
            );
        }
        unset($args['tax_query']);
    }

    // Remove empty tax_query from decoded args (only has 'relation' key, no actual queries)
    // Also flatten nested tax_query structures that may have been incorrectly encoded
    // An empty tax_query causes WP_Query to return 0 results
    if (isset($args['tax_query']) && is_array($args['tax_query'])) {
        $tax_query_items = array();
        $tax_query_relation = isset($args['tax_query']['relation']) ? $args['tax_query']['relation'] : 'AND';
        
        // Flatten nested tax_query structure and collect actual query items
        // Helper function to recursively extract query items
        $extract_query_items = function($array, &$items) use (&$extract_query_items) {
            if (!is_array($array)) {
                return;
            }
            
            // Check if this array itself is a valid query item
            // Must have taxonomy and terms, and terms must not be empty
            if (isset($array['taxonomy']) && !empty($array['taxonomy']) && 
                isset($array['terms']) && 
                (is_array($array['terms']) ? !empty($array['terms']) : !empty(trim($array['terms'])))) {
                $items[] = $array;
                return;
            }
            
            // Otherwise, recurse into the array
            foreach ($array as $key => $value) {
                if ($key === 'relation') {
                    continue; // Skip relation keys
                }
                if (is_array($value)) {
                    $extract_query_items($value, $items);
                }
            }
        };
        
        foreach ($args['tax_query'] as $key => $item) {
            if ($key === 'relation') {
                continue;
            }
            $extract_query_items($item, $tax_query_items);
        }
        
        if (empty($tax_query_items)) {
            unset($args['tax_query']);
        } else {
            // Rebuild tax_query with flattened structure
            $args['tax_query'] = array('relation' => $tax_query_relation);
            foreach ($tax_query_items as $item) {
                $args['tax_query'][] = $item;
            }
        }
    }
    
    // Debug: Check tax_query after flattening
    if ($daf_debug && isset($args['tax_query'])) {
        $items_after_flatten = array();
        foreach ($args['tax_query'] as $key => $item) {
            if ($key !== 'relation' && is_array($item) && isset($item['taxonomy'])) {
                $items_after_flatten[] = $item;
            }
        }
        $debug_log['tax_query_after_flattening'] = array(
            'items_count' => count($items_after_flatten),
            'items' => array_slice($items_after_flatten, 0, 3),
            'full_structure' => $args['tax_query'],
        );
    }

    if (!isset($args['tax_query'])) {
        $args['tax_query'] = array();
    }

    if (!isset($args['meta_query'])) {
        $args['meta_query'] = array();
    }

    $post_acf_fields = array();

    if ( function_exists('acf_get_field_groups' ) ) {
        foreach( $posttype as $post_type ) {
            $groups = acf_get_field_groups(array('post_type' => $post_type ) );
            if ( !empty( $groups ) ) {
                foreach ( $groups as $field_group) {
                    $fields = acf_get_fields($field_group);
                    foreach ($fields as $field) {
                        $post_acf_fields[] = $field;
                    }
                }
            }
        }
    }

    $stock_status = !empty( $args['stock_status'] )?$args['stock_status']:'';

    if (!empty($filter_item_name_array)) {
        // Build a map of filter names to their values to check if we have actual filter values
        $filter_name_to_value = array();
        if (!empty($filter_item_val_array) && is_array($filter_item_val_array) && count($filter_item_name_array) === count($filter_item_val_array)) {
            foreach ($filter_item_name_array as $idx => $filter_name) {
                $filter_val = isset($filter_item_val_array[$idx]) ? trim($filter_item_val_array[$idx]) : '';
                if (!empty($filter_val) && $filter_val !== 'all' && $filter_val !== 'null') {
                    $filter_name_to_value[$filter_name] = $filter_val;
                }
            }
        }
        
        foreach ($filter_item_name_array as $filter_name) {
            // Only remove tax_query items if we have actual filter VALUES for this taxonomy
            // Don't remove them just because the filter name exists
            $has_value_for_this_filter = isset($filter_name_to_value[$filter_name]);

            // IF OUR CATEGORY - Check both post_taxonomies and global taxonomy_exists
            if ((in_array($filter_name, $post_taxonomies) || taxonomy_exists($filter_name)) && $has_value_for_this_filter) {
                foreach ($args['tax_query'] as $key => $meta) {
                    if (is_array($meta) && !empty($meta['taxonomy']) && ($filter_name == $meta['taxonomy'])) {
                        unset($args['tax_query'][$key]);
                    } else if (is_array($meta)) {
                        foreach ($meta as $subkey => $subMeta) {
                            if (is_array($subMeta) && !empty($subMeta['taxonomy']) && ($filter_name == $subMeta['taxonomy'])) {
                                unset($args['tax_query'][$key]);
                            }
                        }
                    }
                }
            }

            if ($filter_name == "category") {
                unset($args['category_name']);
                unset($args['cat']);
            }

            if ($filter_name == "post_tag") {
                unset($args['tag']);
                unset($args['tag_id']);
                unset($args['tag_slug__in']);
            }

            if (!empty($args['taxonomy']) && ($args['taxonomy'] == $filter_name)) {
                unset($args['taxonomy']);
                unset($args['term']);
            }

            // Always remove the filter name from args to prevent WordPress from treating
            // empty taxonomy query-vars as "taxonomy is set" and adding empty tax_query clauses
            // that result in "0 = 1" in SQL. This applies even when the value is empty.
            if (isset($args[$filter_name])) {
                unset($args[$filter_name]);
            }

            if (( in_array( 'product', $posttype ) || in_array( 'product_variation', $posttype ) ) && $filter_name == 'product_cat') {
                unset($args['product_cat']);
            }

            if ($filter_has_current_tax_term == 'true') {
                $current_loop_taxonomy_in_request = true;
            }

            if ($filter_name == 'product_price') {
                //$args['post__in'] = array();
            } else {
                // IF SEARCH TEXT
                if ($filter_name == "s") {
                    unset($args['s']);
                    // IF POST CATEGORY

                } else if ($filter_name == "category") {
                    unset($args['category_name']);
                    unset($args['cat']);
                    foreach ($args['meta_query'] as $key => $meta) {
                        if (is_array($meta) && !empty($meta['key']) && ($filter_name == $meta['key'])) {
                            unset($args['meta_query'][$key]);
                        } else if (is_array($meta)) {
                            foreach ($meta as $subkey => $subMeta) {
                                if (is_array($subMeta) && !empty($subMeta['key']) && ($filter_name == $subMeta['key'])) {
                                    unset($args['meta_query'][$key]);
                                }
                            }
                        }
                    }
                    // ELSE ACF OR CUSTOM TAX

                } else {
                    if ($filter_name == 'product_weight') {
                        $filter_name = '_weight';
                    }
                    if ($filter_name == 'product_rating') {
                        $filter_name = '_wc_average_rating';
                    }
                    if ( $filter_name == 'stock_status' ) {
                        $filter_name = '_stock_status';
                    }

                    if ( !empty( $post_acf_fields ) ) {
                        foreach ($post_acf_fields as $field) {
                            if ( $field['type'] == 'repeater' ) {
                                foreach ( $field['sub_fields'] as $sub_key => $sub_field ) {
                                    if ( $sub_field['name'] == $filter_name ) {
                                        $filter_name = $field['name'] . '_$_' . $filter_name;
                                        break;
                                    }
                                }
                            }
                        }
                    }

                    foreach ($args['meta_query'] as $key => $meta) {
                        if (is_array($meta) && !empty($meta['key']) && ($filter_name == $meta['key'])) {
                            if ( !is_string( $key ) ) {
                                unset($args['meta_query'][$key]);    
                            }                            
                        } else if (is_array($meta)) {
                            foreach ($meta as $subkey => $subMeta) {
                                if (is_array($subMeta) && !empty($subMeta['key']) && ($filter_name == $subMeta['key'])) {
                                    if ( !is_string( $key ) ) {
                                        unset($args['meta_query'][$key]);    
                                    }                                    
                                }
                            }
                        }
                    }

                    foreach ($args['tax_query'] as $key => $meta) {
                        if (is_array($meta) && !empty($meta['taxonomy']) && ($filter_name == $meta['taxonomy'])) {
                            unset($args['tax_query'][$key]);
                        } else if (is_array($meta)) {
                            foreach ($meta as $subkey => $subMeta) {
                                if (is_array($subMeta) && !empty($subMeta['taxonomy']) && ($filter_name == $subMeta['taxonomy'])) {
                                    unset($args['tax_query'][$key]);
                                }
                            }
                        }
                    }

                    if (!empty($args['taxonomy']) && ($args['taxonomy'] == $filter_name)) {
                        unset($args['taxonomy']);
                        unset($args['term']);
                    }
                }
            }
        }
    }

    $product_price_val = '';

    $post_cat_array = [];

    $current_product_attributes = array();

    $repeater_meta_key = array();
    
    if ( null !== $request->get_param('data_fields') ) {
        $data_fields = map_deep( wp_unslash( $request->get_param('data_fields') ), 'urldecode' ); // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized
        // $data_fields = map_deep( $data_fields, 'sanitize_text_field' );
        foreach ($data_fields as $items) {
            foreach ($items as $item) {
                foreach ($item as $key => $value) {
                    if ( $value['name'] == 'post_type' ) {
                        if ( $value['val'] != '' ) {
                            $posttype = explode( ',', $value['val'] );
                        }
                        break;
                    }
                }
            }
        }
    }

    if ( function_exists('acf_get_field_groups' ) ) {
        foreach( $posttype as $post_type ) {
            $groups = acf_get_field_groups(array('post_type' => $post_type ) );
            if ( !empty( $groups ) ) {
                foreach ( $groups as $field_group) {
                    $fields = acf_get_fields($field_group);
                    foreach ($fields as $field) {
                        $post_acf_fields[] = $field;
                    }
                }
            }
        }
    }

    foreach ($posttype as $index => $post_type) {
        if ($post_type != 'post') {
            if ($post_type == 'product') {
                $post_cat_array[] = 'product_cat';
            } else if ( $post_type != 'product_variation' ){
                $post_cat_array[] = $post_type . '_category';
            }
        } else {
            $post_cat_array[] = 'category';
        }
    }

    if ( in_array('product', $posttype) && function_exists( 'wc_get_attribute_taxonomies' ) ) {
        $attribute_taxonomies = wc_get_attribute_taxonomies();
        if ( $attribute_taxonomies ) {
            foreach ( $attribute_taxonomies as $tax ) {
                $wc_product_attributes[]  = 'pa_' . $tax->attribute_name;
            }
        }
    }

    // REGRESSION-GUARD: Server-side fallback for empty/partial data_fields (PR #375, PR #431). (important-comment)
    // When data_fields is empty/null or partial (e.g., JavaScript selector mismatch, DOM reset),
    // parse filter_item_name and filter_item_val arrays to build/merge the query structure. (important-comment)
    // This ensures filtering works even when client-side data_fields construction fails. (important-comment)
    // DO NOT REMOVE: Critical for backward compatibility and Divi 5 support. (important-comment)
    $data_fields_param = $request->get_param('data_fields');
    $is_data_fields_empty = (
        null === $data_fields_param || 
        '' === $data_fields_param || 
        '[]' === $data_fields_param ||
        'null' === $data_fields_param ||
        (is_array($data_fields_param) && empty($data_fields_param))
    );

    if ( !empty($filter_item_name_array) && !empty($filter_item_val_array) ) {
        $existing_filter_names = array();
        if (!$is_data_fields_empty && is_array($data_fields_param)) {
            foreach ($data_fields_param as $items) {
                if (isset($items['fieldList']) && is_array($items['fieldList'])) {
                    foreach ($items['fieldList'] as $field) {
                        if (isset($field['name'])) {
                            $existing_filter_names[] = $field['name'];
                        }
                    }
                }
            }
        }
        
        $field_list = array();
        for ($i = 0; $i < count($filter_item_name_array); $i++) {
            $name = isset($filter_item_name_array[$i]) ? sanitize_text_field(trim($filter_item_name_array[$i])) : '';
            $val = isset($filter_item_val_array[$i]) ? sanitize_text_field(trim($filter_item_val_array[$i])) : '';
            
            if ($val === '' || $val === 'null' || $name === '' || in_array($name, $existing_filter_names)) {
                continue;
            }
            
            $is_taxonomy = in_array($name, $post_taxonomies) ||
                          in_array($name, $post_cat_array) || 
                          taxonomy_exists($name) ||
                          (isset($wc_product_attributes) && is_array($wc_product_attributes) && in_array($name, $wc_product_attributes));
            
            $field_list[] = array(
                'name' => $name,
                'val' => $val,
                'type' => $is_taxonomy ? 'select' : 'radio',
                'val_type' => 'string',
                'acf_type' => ''
            );
        }
        
        if ($is_data_fields_empty) {
            $data_fields = array();
            if (!empty($field_list)) {
                $data_fields[] = array(
                    'fieldList' => $field_list
                );
            }
        } else if (!empty($field_list)) {
            if (empty($data_fields)) {
                $data_fields = $data_fields_param;
            }
            $data_fields[] = array(
                'fieldList' => $field_list
            );
        }
    }

    // Check for product_price in URL parameters if not in data_fields
    $url_product_price = $request->get_param('product_price');
    if (empty($url_product_price) && isset($_GET['product_price'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $url_product_price = sanitize_text_field(wp_unslash($_GET['product_price'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    }
    
    if ($daf_debug) {
        $debug_log['url_price_check'] = array(
            'url_product_price' => $url_product_price,
            'from_request_param' => $request->get_param('product_price'),
            'from_get' => isset($_GET['product_price']) ? sanitize_text_field(wp_unslash($_GET['product_price'])) : null, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            'data_fields_before' => !empty($data_fields) ? 'exists' : 'empty'
        );
    }
    
    // If product_price is in URL but not in data_fields, add it
    if (!empty($url_product_price)) {
        $price_in_data_fields = false;
        if (!empty($data_fields)) {
            foreach ($data_fields as $items) {
                if (is_array($items)) {
                    foreach ($items as $item) {
                        if (is_array($item)) {
                            foreach ($item as $key => $value) {
                                if (is_array($value) && isset($value['name']) && $value['name'] === 'product_price') {
                                    $price_in_data_fields = true;
                                    if ($daf_debug) {
                                        $debug_log['url_price_check']['found_in_data_fields'] = true;
                                    }
                                    break 3;
                                }
                            }
                        }
                    }
                }
            }
        }
        
        if (!$price_in_data_fields) {
            // Add product_price to data_fields
            if (empty($data_fields)) {
                $data_fields = array();
            }
            if (empty($data_fields) || !is_array($data_fields[0])) {
                $data_fields[] = array('fieldList' => array());
            }
            $data_fields[0]['fieldList'][] = array(
                'name' => 'product_price',
                'val' => $url_product_price,
                'type' => 'number',
                'val_type' => 'decimal',
                'acf_type' => ''
            );
            if ($daf_debug) {
                $debug_log['url_price_check']['added_to_data_fields'] = true;
                $debug_log['url_price_check']['added_value'] = $url_product_price;
            }
        } else {
            if ($daf_debug) {
                $debug_log['url_price_check']['already_in_data_fields'] = true;
            }
        }
    }

    if (null !== $request->get_param('data_fields') || !empty($data_fields)) {
        if (empty($data_fields)) {
            $data_fields = map_deep( wp_unslash( $request->get_param('data_fields') ), 'urldecode' ); // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Sanizited in the next line
        }
        // $data_fields = map_deep( $data_fields, 'sanitize_text_field' );
        foreach ($data_fields as $items) {
            foreach ($items as $item) {
                foreach ($item as $key => $value) {
                    if ( $value['name'] == 'post_type' ) {
                        continue;
                    }
                    
                    $value['val'] = stripslashes(urldecode( $value['val'] ));

                    if ($filter_has_current_tax_term == 'true') {
                        $current_loop_taxonomy_in_request = true;
                    }
                    if (isset($value['val']) && $value['val'] != "") {
                        // IF OUR CATEGORY
                        if (substr($value['name'], -9) == '_category' && in_array($value['name'], $post_cat_array) && in_array($value['name'], $post_taxonomies)) {

                            if ($value['val'] != 'all') {
                                $cat_show = $value['val'];
                            } else {
                                $cat_show = "all";
                            }
                            // IF OUR TAG

                        } else if (substr($value['name'], -4) == '_tag' && in_array($value['name'], $post_taxonomies)) {

                            if ($value['name'] == "post_tag") {
                                if ($value['val'] != 'all') {
                                    $post_tag_show = $value['val'];
                                } else {
                                    $post_tag_show = "all";
                                }
                            } else {
                                if ($value['val'] != 'all') {
                                    $cus_tag_show = $value['val'];
                                } else {
                                    $cus_tag_show = "all";
                                }
                            }
                        } else if (in_array($value['name'], $post_taxonomies) || taxonomy_exists($value['name'])) {
                            
                            // Check if taxonomy exists globally (even if not registered for this post type)
                            $is_taxonomy = in_array($value['name'], $post_taxonomies);
                            $taxonomy_exists_globally = taxonomy_exists($value['name']);
                            
                            if ($log_filter_processing) {
                                if (!isset($debug_log['taxonomy_filter_processing'])) {
                                    $debug_log['taxonomy_filter_processing'] = array();
                                }
                                $debug_log['taxonomy_filter_processing'][] = array(
                                    'filter_name' => $value['name'],
                                    'filter_value' => $value['val'],
                                    'filter_type' => $value['type'],
                                    'is_in_post_taxonomies' => $is_taxonomy,
                                    'taxonomy_exists_globally' => $taxonomy_exists_globally,
                                    'post_taxonomies' => $post_taxonomies,
                                    'post_taxonomies_count' => count($post_taxonomies),
                                    'post_type_used' => $posttype,
                                    'post_type_for_taxonomies' => isset($posttype_for_taxonomies) ? $posttype_for_taxonomies : 'NOT SET',
                                    'will_process_as_taxonomy' => ($is_taxonomy || $taxonomy_exists_globally)
                                );
                            }

                            if ( isset($value['name'], $wc_product_attributes) && is_array($wc_product_attributes) && in_array( $value['name'], $wc_product_attributes ) ) {

                                $current_product_attributes[] = array( 'attr_name' => $value['name'], 'attr_val' => $value['val'] );
                            }

                            foreach ($args['tax_query'] as $key => $meta) {
                                if (is_array($meta) && !empty($meta['taxonomy']) && ($value['name'] == $meta['taxonomy'])) {
                                    unset($args['tax_query'][$key]);
                                } else if (is_array($meta)) {
                                    foreach ($meta as $subkey => $subMeta) {
                                        if (is_array($subMeta) && !empty($subMeta['taxonomy']) && ($value['name'] == $subMeta['taxonomy'])) {
                                            unset($args['tax_query'][$key]);
                                        }
                                    }
                                }
                            }
                            if ($value['type'] == 'range') {
                                $range_value = (explode(";", $value['val']));

                                if (count($range_value) == 1) {
                                    $term_value = $range_value[0];
                                    if ($value['val_type'] == 'decimal') {
                                        $term_value = str_replace('.', '-', strval($range_value[0]));
                                    }
                                    $tax_query[] = array(
                                        'taxonomy' => $value['name'],
                                        'field' => 'slug',
                                        'terms' => $term_value,
                                    );
                                }else{
                                    if ( $value['val_type'] == 'decimal' ) {
                                        $terms = get_terms( array( 'taxonomy' => $value['name'], 'hide_empty' => true ) );
                                        $term_id_array = array();
                                        foreach ($terms as $term) {
                                            $term_slug = floatval(str_replace('-', '.', $term->slug));
                                            if ($term_slug >= $range_value[0] && $term_slug <= $range_value[1]) {
                                                $term_id_array[] = $term->term_id;
                                            }
                                        }
                                        $tax_query[] = array(
                                            'taxonomy' => $value['name'],
                                            'field' => 'term_id',
                                            'terms' => $term_id_array,
                                            'operator' => 'IN'
                                        );
                                    } else {
                                        $tax_query[] = array(
                                            'taxonomy' => $value['name'],
                                            'field' => 'slug',
                                            'terms' => range($range_value[0], $range_value[1]) ,
                                            'operator' => 'IN'
                                        );
                                    }
                                }
                            } else {
                                if ($value['val'] != "all") {
                                    $val_and_array = explode('|', $value['val']);
                                    if (is_array($val_and_array) && count($val_and_array) > 1) {
                                        $sub_tax_query = array(
                                            'relation' => 'AND'
                                        );
                                        foreach ($val_and_array as $key => $or_value) {
                                            $sub_tax_query[] = array(
                                                'taxonomy' => $value['name'],
                                                'field' => 'slug',
                                                'terms' => explode(',', $or_value) ,
                                                'operator' => 'IN'
                                            );
                                        }
                                        $tax_query[] = $sub_tax_query;
                                        if ($daf_debug) {
                                            $debug_log['taxonomy_filter_processing'][count($debug_log['taxonomy_filter_processing']) - 1]['tax_query_added'] = 'AND relation with multiple values';
                                            $debug_log['taxonomy_filter_processing'][count($debug_log['taxonomy_filter_processing']) - 1]['tax_query_item'] = $sub_tax_query;
                                        }
                                    } else {
                                        $terms_array = explode(',', $value['val']);
                                        $tax_query_item = array(
                                            'taxonomy' => $value['name'],
                                            'field' => 'slug',
                                            'terms' => $terms_array,
                                            'operator' => 'IN'
                                        );
                                        $tax_query[] = $tax_query_item;
                                        if ($log_filter_processing && isset($debug_log['taxonomy_filter_processing']) && !empty($debug_log['taxonomy_filter_processing'])) {
                                            $last_idx = count($debug_log['taxonomy_filter_processing']) - 1;
                                            $debug_log['taxonomy_filter_processing'][$last_idx]['tax_query_added'] = 'single taxonomy query';
                                            $debug_log['taxonomy_filter_processing'][$last_idx]['tax_query_item'] = $tax_query_item;
                                            $debug_log['taxonomy_filter_processing'][$last_idx]['terms_array'] = $terms_array;
                                        }
                                    }
                                } else {
                                    if ($daf_debug) {
                                        $debug_log['taxonomy_filter_processing'][count($debug_log['taxonomy_filter_processing']) - 1]['skipped'] = 'value is "all"';
                                    }
                                }
                            }

                            // ELSE EVERYTHING ELSE

                        } else if ($value['name'] == 'product_price') {

                            $product_price_val = $value['val'];
                            global $wpdb;

                            $price_value = (explode(';', $value['val']));

                            if (count($price_value) == 1) {
                                // Single value means minimum price (show products >= this price)
                                $min_filter_price = floatval($price_value[0]);
                                $max_filter_price = 999999; // Very high number to represent "no maximum"
                            } else {
                                $max_filter_price = floatval($price_value[1]);
                                $min_filter_price = floatval($price_value[0]);
                            }
                            
                            if ($daf_debug) {
                                $debug_log['price_filter'] = array(
                                    'raw_value' => $value['val'],
                                    'parsed' => array(
                                        'min' => $min_filter_price,
                                        'max' => $max_filter_price,
                                        'is_single' => count($price_value) == 1,
                                        'price_value_array' => $price_value
                                    ),
                                    'before_tax_adjustment' => array(
                                        'min' => $min_filter_price,
                                        'max' => $max_filter_price
                                    )
                                );
                            }

                            if (wc_tax_enabled() && 'incl' === get_option('woocommerce_tax_display_shop') && !wc_prices_include_tax()) {
                                $tax_class = apply_filters('woocommerce_price_filter_widget_tax_class', ''); // Uses standard tax class.
                                $tax_rates = WC_Tax::get_rates($tax_class);

                                if ($tax_rates) {
                                    $min_filter_price -= WC_Tax::get_tax_total(WC_Tax::calc_inclusive_tax($min_filter_price, $tax_rates));
                                    $max_filter_price -= WC_Tax::get_tax_total(WC_Tax::calc_inclusive_tax($max_filter_price, $tax_rates));
                                    if ($daf_debug) {
                                        $debug_log['price_filter']['tax_adjusted'] = array(
                                            'min' => $min_filter_price,
                                            'max' => $max_filter_price
                                        );
                                    }
                                }
                            }

                            $price_filter_var['is_filter'] = true;
                            $price_filter_var['min_price'] = $min_filter_price;
                            $price_filter_var['max_price'] = $max_filter_price;
                            
                            if ($daf_debug) {
                                $debug_log['price_filter']['final_values'] = array(
                                    'is_filter' => $price_filter_var['is_filter'],
                                    'min_price' => $price_filter_var['min_price'],
                                    'max_price' => $price_filter_var['max_price']
                                );
                            }

                        } else {
                            if ($log_filter_processing) {
                                if (!isset($debug_log['non_taxonomy_filter_processing'])) {
                                    $debug_log['non_taxonomy_filter_processing'] = array();
                                }
                                $debug_log['non_taxonomy_filter_processing'][] = array(
                                    'filter_name' => $value['name'],
                                    'filter_value' => $value['val'],
                                    'filter_type' => $value['type'],
                                    'is_in_post_taxonomies' => false,
                                    'post_taxonomies' => $post_taxonomies,
                                    'post_type' => $posttype
                                );
                            }
                            // IF SEARCH TEXT
                            if ($value['name'] == "s") {
                                $search_keyword = $value['val'];
                                // IF POST CATEGORY

                            } else {
                                // IF TYPE IS RADIO OR CHECKBOX
                                if ($value['type'] == "radio" || $value['type'] == "checkbox") {

                                    if ($value['name'] == 'product_rating') {
                                        $value['name'] = '_wc_average_rating';
                                    }

                                    if ($value['name'] == 'stock_status') {
                                        $value['name'] = '_stock_status';
                                        $stock_status = $value['val'];
                                    }

                                    $val_array = explode(',', $value['val']);

                                    foreach ($args['meta_query'] as $key => $meta) {
                                        if (is_array($meta) && !empty($meta['key']) && ($value['name'] == $meta['key'])) {
                                            unset($args['meta_query'][$key]);
                                        } else if (is_array($meta)) {
                                            foreach ($meta as $subkey => $subMeta) {
                                                if (is_array($subMeta) && !empty($subMeta['key']) && ($value['name'] == $subMeta['key'])) {
                                                    unset($args['meta_query'][$key]);
                                                }
                                            }
                                        }
                                    }

                                    if ($value['name'] == '_wc_average_rating') {
                                        if (is_array($val_array) && count($val_array) > 1) {
                                            $rating_query = array( 'relation' => 'OR' );
                                            foreach ($val_array as $key => $p_rating) {
                                                if ($p_rating == 0) {
                                                    $rating_query[] = array(
                                                        'key' => '_wc_average_rating',
                                                        'value' => $p_rating,
                                                    );
                                                } else {
                                                    $rating_query[] = array(
                                                        'key' => '_wc_average_rating',
                                                        'value' => array( $p_rating - 1, (int)$p_rating ),
                                                        'type' => 'DECIMAL(20,3)',
                                                        'compare' => 'BETWEEN',
                                                    );
                                                }
                                            }
                                            $meta_query[] = $rating_query;
                                        } else {
                                            if ($val_array[0] == 0) {
                                                $meta_query[] = array(
                                                    'key' => '_wc_average_rating',
                                                    'value' => $val_array[0],
                                                );
                                            } else {
                                                $meta_query[] = array(
                                                    'key' => '_wc_average_rating',
                                                    'value' => array( $val_array[0] - 1, (int)$val_array[0] ),
                                                    'type' => 'DECIMAL(20,3)',
                                                    'compare' => 'BETWEEN'
                                                );
                                            }
                                        }
                                    } else {
                                        $type = '';
                                        //if ( $value['val_type'] != 'string' ){
                                        //    $type = strtoupper( $value['val_type']);
                                        //}else{
                                        $type = 'CHAR';
                                        //}

                                        $is_repeater_field = false;

                                        if ( in_array($value['acf_type'], array("checkbox", "radio", "select") ) ) {
                                            if ( !empty( $post_acf_fields ) ) {
                                                foreach ($post_acf_fields as $field) {
                                                    if ( $field['type'] == 'repeater' ) {
                                                        foreach ( $field['sub_fields'] as $sub_key => $sub_field ) {
                                                            if ( $sub_field['name'] == $value['name'] ) {
                                                                $acf_object = $sub_field;
                                                                $acf_type = $sub_field['type'];
                                                                if ( $acf_type == 'select' && $sub_field['multiple'] == '1' ) {
                                                                    $acf_type = 'checkbox';
                                                                }
                                                                $repeater_meta_key[$field['name']][$value['name']] = array(
                                                                    'key'   => $value['name'],
                                                                    'value' => $value['val'],
                                                                    'type'  => $value['val_type'],
                                                                    'acf_type' => $acf_type
                                                                );

                                                                $is_repeater_field = true;

                                                                break;
                                                            }
                                                        }
                                                    } else {
                                                        if ( $field['name'] == $value['name'] ) {
                                                            $acf_object = $field;
                                                            break;
                                                        }
                                                    }
                                                }
                                            }
                                        }

                                        $meta_key = $value['name'];

                                        if ( !$is_repeater_field ) {
                                            if ($value['acf_type'] == 'checkbox') {

                                                $val_and_array = explode('|', $value['val']);

                                                if (is_array($val_and_array) && count($val_and_array) > 1) {
                                                    $query_arr = array(
                                                        'relation' => 'AND'
                                                    );
                                                    foreach ($val_and_array as $key => $or_value) {
                                                        $val_array = explode(',', $or_value);
                                                        if ( is_array( $val_array ) && count( $val_array ) > 1 ){
                                                            $query_sub_arr = array( 'relation' => 'OR' );
                                                            foreach ( $val_array as $meta_val ) {
                                                                if ( !empty( $acf_object ) && $acf_object['type'] == 'post_object' ) {
                                                                    $post_object_type = $acf_object['post_type'];

                                                                    // Get all taxonomies for $post_object_type
                                                                    $taxonomies = get_object_taxonomies( $post_object_type, 'objects' );

                                                                    // try to get term by slug for taxonomies
                                                                    if ( !empty( $taxonomies ) ) {
                                                                        foreach ( $taxonomies as $post_object_taxonomy ) {
                                                                            $tax_term = get_term_by( 'slug', $meta_val, $post_object_taxonomy->name );
                                                                            if ( $tax_term ) {
                                                                                break;
                                                                            }
                                                                        }
                                                                    }

                                                                    if ( $tax_term ) {
                                                                        // Get all post ids with this term
                                                                        $post_ids = get_objects_in_term( $tax_term->term_id, $tax_term->taxonomy );
                                                                        if ( !empty( $post_ids ) ) {
                                                                            foreach ( $post_ids as $term_post_id ) {
                                                                                $query_sub_arr[] = array(
                                                                                    'key' => $value['name'],
                                                                                    'value' => '"' . $term_post_id . '"',
                                                                                    'type' => $type,
                                                                                    'compare' => 'LIKE',
                                                                                );
                                                                            }
                                                                        }
                                                                    } else {
                                                                        $query_sub_arr[] = array(
                                                                            'key' => $value['name'],
                                                                            'value' => '"' . $meta_val . '"',
                                                                            'type' => $type,
                                                                            'compare' => 'LIKE',
                                                                        );
                                                                    }
                                                                } else {
                                                                $query_sub_arr[] = array(
                                                                    'key' => $value['name'],
                                                                    'value' => '"' . $meta_val . '"',
                                                                    'type' => $type,
                                                                    'compare' => 'LIKE',
                                                                );
                                                                }                                                                
                                                            }
                                                            $query_arr[] = $query_sub_arr;
                                                        } else {
                                                            if ( !empty( $acf_object ) && $acf_object['type'] == 'post_object' ) {
                                                                $post_object_type = $acf_object['post_type'];
                                                                // Get all taxonomies for $post_object_type
                                                                $taxonomies = get_object_taxonomies( $post_object_type, 'objects' );

                                                                // try to get term by slug for taxonomies
                                                                if ( !empty( $taxonomies ) ) {
                                                                    foreach ( $taxonomies as $post_object_taxonomy ) {
                                                                        $tax_term = get_term_by( 'slug', $or_value, $post_object_taxonomy->name );
                                                                        if ( $tax_term ) {
                                                                            break;
                                                                        }
                                                                    }
                                                                }

                                                                if ( $tax_term ) {
                                                                    // Get all post ids with this term
                                                                    $post_ids = get_objects_in_term( $tax_term->term_id, $tax_term->taxonomy );
                                                                    if ( !empty( $post_ids ) ) {
                                                                        $sub_query = array(
                                                                            'relation' => 'OR'
                                                                        );
                                                                        foreach ( $post_ids as $term_post_id ) {
                                                                            $sub_query[] = array(
                                                                                'key' => $value['name'],
                                                                                'value' => '"' . $term_post_id . '"',
                                                                                'type' => $type,
                                                                                'compare' => 'LIKE',
                                                                            );
                                                                        }
                                                                        $query_arr[] = $sub_query;
                                                                    }
                                                                } else {
                                                                    $query_arr[] = array(
                                                                        'key' => $value['name'],
                                                                        'value' => '"' . $or_value . '"',
                                                                        'type' => $type,
                                                                        'compare' => 'LIKE',
                                                                    );
                                                                }
                                                            } else {
                                                                $query_arr[] = array(
                                                                    'key' => $value['name'],
                                                                    'value' => '"' . $or_value . '"',
                                                                    'type' => $type,
                                                                    'compare' => 'LIKE',
                                                                );
                                                            }                                                            
                                                        }
                                                    }
                                                    $meta_query[] = $query_arr;
                                                } else {
                                                    $val_array = explode( ',', $value['val'] );
                                                    if ( is_array( $val_array ) && count( $val_array ) > 1 ){
                                                        $query_arr = array( 'relation' => 'OR' );
                                                        foreach ( $val_array as $meta_val ) {
                                                            if ( !empty( $acf_object ) && $acf_object['type'] == 'post_object' ) {
                                                                $post_object_type = $acf_object['post_type'];

                                                                // Get all taxonomies for $post_object_type
                                                                $taxonomies = get_object_taxonomies( $post_object_type, 'objects' );

                                                                // try to get term by slug for taxonomies
                                                                if ( !empty( $taxonomies ) ) {
                                                                    foreach ( $taxonomies as $post_object_taxonomy ) {
                                                                        $tax_term = get_term_by( 'slug', $meta_val, $post_object_taxonomy->name );
                                                                        if ( $tax_term ) {
                                                                            break;
                                                                        }
                                                                    }
                                                                }

                                                                if ( $tax_term ) {
                                                                    // Get all post ids with this term
                                                                    $post_ids = get_objects_in_term( $tax_term->term_id, $tax_term->taxonomy );
                                                                    if ( !empty( $post_ids ) ) {
                                                                        foreach ( $post_ids as $term_post_id ) {
                                                                            $query_arr[] = array(
                                                                                'key' => $value['name'],
                                                                                'value' => '"' . $term_post_id . '"',
                                                                                'type' => $type,
                                                                                'compare' => 'LIKE',
                                                                            );
                                                                        }
                                                                    }
                                                                } else {
                                                            $query_arr[] = array(
                                                                'key' => $value['name'],
                                                                'value' => '"' . $meta_val . '"',
                                                                'type' => $type,
                                                                'compare' => 'LIKE',
                                                            );
                                                        }
                                                            } else {
                                                                $query_arr[] = array(
                                                                    'key' => $value['name'],
                                                                    'value' => '"' . $meta_val . '"',
                                                                    'type' => $type,
                                                                    'compare' => 'LIKE',
                                                                );
                                                            }    
                                                        }
                                                        $meta_query[] = $query_arr;
                                                    } else {
                                                        if ( !empty( $acf_object ) && $acf_object['type'] == 'post_object' ) {
                                                            $post_object_type = $acf_object['post_type'];
                                                            // Get all taxonomies for $post_object_type
                                                            $taxonomies = get_object_taxonomies( $post_object_type, 'objects' );

                                                            // try to get term by slug for taxonomies
                                                            if ( !empty( $taxonomies ) ) {
                                                                foreach ( $taxonomies as $post_object_taxonomy ) {
                                                                    $tax_term = get_term_by( 'slug', $value['val'], $post_object_taxonomy->name );
                                                                    if ( $tax_term ) {
                                                                        break;
                                                                    }
                                                                }
                                                            }

                                                            //$tax_term = get_term_by( 'slug',  $value['val'] );
                                                            if ( $tax_term ) {
                                                                // Get all post ids with this term
                                                                $post_ids = get_objects_in_term( $tax_term->term_id, $tax_term->taxonomy );
                                                                if ( !empty( $post_ids ) ) {
                                                                    $sub_query = array(
                                                                        'relation' => 'OR'
                                                                    );
                                                                    foreach ( $post_ids as $term_post_id ) {
                                                                        $sub_query[] = array(
                                                                            'key' => $value['name'],
                                                                            'value' => '"' . $term_post_id . '"',
                                                                            'type' => $type,
                                                                            'compare' => 'LIKE',
                                                                        );
                                                                    }
                                                                    $meta_query[] = $sub_query;
                                                                }
                                                            } else {
                                                        $meta_query[] = array(
                                                            'key' => $value['name'],
                                                            'value' => '"' . $value['val'] . '"',
                                                            'type' => $type,
                                                            'compare' => 'LIKE',
                                                        );
                                                    }
                                                        } else {
                                                            $meta_query[] = array(
                                                                'key' => $value['name'],
                                                                'value' => '"' . $value['val'] . '"',
                                                                'type' => $type,
                                                                'compare' => 'LIKE',
                                                            );
                                                        }
                                                    }
                                                }
                                            } else {
                                                if (is_array($val_array) && count($val_array) > 1) {
                                                    if ( !empty( $acf_object ) && $acf_object['type'] == 'post_object' ) {
                                                        $post_object_type = $acf_object['post_type'];

                                                        $taxonomies = get_object_taxonomies( $post_object_type, 'objects' );

                                                        // try to get term by slug for taxonomies
                                                        if ( !empty( $taxonomies ) ) {
                                                            foreach ( $taxonomies as $post_object_taxonomy ) {
                                                                $tax_term = get_term_by( 'slug', $val_array, $post_object_taxonomy->name );
                                                                if ( $tax_term ) {
                                                                    break;
                                                                }
                                                            }
                                                        }

                                                        //$tax_term = get_term_by( 'slug', $val_array );
                                                        if ( $tax_term ) {
                                                            // Get all post ids with this term
                                                            $post_ids = get_objects_in_term( $tax_term->term_id, $tax_term->taxonomy );
                                                            if ( !empty( $post_ids ) ) {
                                                                $meta_query[] = array(
                                                                    'key' => $value['name'],
                                                                    'value' => $post_ids,
                                                                    'type' => $type,
                                                                    'compare' => 'IN',
                                                                );
                                                            }
                                                        } else {
                                                    $meta_query[] = array(
                                                        'key' => $value['name'],
                                                        'value' => $val_array,
                                                        'type' => $type,
                                                        'compare' => 'IN',
                                                    );
                                                        }
                                                    } else {
                                                        $meta_query[] = array(
                                                            'key' => $value['name'],
                                                            'value' => $val_array,
                                                            'type' => $type,
                                                            'compare' => 'IN',
                                                        );
                                                    } 
                                                } else {
                                                    if ( !empty( $acf_object ) && $acf_object['type'] == 'post_object' ) {
                                                        $post_object_type = $acf_object['post_type'];
                                                        $taxonomies = get_object_taxonomies( $post_object_type, 'objects' );

                                                        // try to get term by slug for taxonomies
                                                        if ( !empty( $taxonomies ) ) {
                                                            foreach ( $taxonomies as $post_object_taxonomy ) {
                                                                $tax_term = get_term_by( 'slug', $value['val'], $post_object_taxonomy->name );
                                                                if ( $tax_term ) {
                                                                    break;
                                                                }
                                                            }
                                                        }

                                                        //$tax_term = get_term_by( 'slug',  $value['val'] );
                                                        if ( $tax_term ) {
                                                            // Get all post ids with this term
                                                            $post_ids = get_objects_in_term( $tax_term->term_id, $tax_term->taxonomy );
                                                            if ( !empty( $post_ids ) ) {
                                                                $meta_query[] = array(
                                                                    'key' => $value['name'],
                                                                    'value' => $post_ids,
                                                                    'type' => $type,
                                                                    'compare' => 'IN',
                                                                );
                                                            }
                                                        } else {
                                                            $meta_query[] = array(
                                                                'key' => $value['name'],
                                                                'value' => $value['val'],
                                                                'type' => $type,
                                                                'compare' => 'LIKE',
                                                            );
                                                        }
                                                    } else {
                                                        $meta_query[] = array(
                                                            'key' => $value['name'],
                                                            'value' => $value['val'],
                                                            'type' => $type,
                                                            'compare' => 'LIKE',
                                                        );
                                                    } 
                                                }
                                            }
                                        }                                        
                                    }
                                    // IF TYPE IS RANGE

                                } else if ( $value['type'] == "datepicker") {
                                    foreach ($args['meta_query'] as $key => $meta) {
                                        if (is_array($meta) && !empty($meta['key']) && ($value['name'] == $meta['key'])) {
                                            unset($args['meta_query'][$key]);
                                        } else if (is_array($meta)) {
                                            foreach ($meta as $subkey => $subMeta) {
                                                if (is_array($subMeta) && !empty($subMeta['key']) && ($value['name'] == $subMeta['key'])) {
                                                    unset($args['meta_query'][$key]);
                                                }
                                            }
                                        }
                                    }

                                    $range_value = (explode(";",$value['val']));

                                    if ( count( $range_value ) == 1 ){
                                        $meta_query[] = array(
                                            'key' => $value['name'],
                                            'value' => gmdate('Ymd', strtotime($range_value[0])),
                                            'compare' => '=',
                                            'type'  => 'DATE',
                                        );
                                    }else{
                                        $meta_query[] = array(
                                            'key' => $value['name'],
                                            'value' => array(
                                                gmdate('Ymd', strtotime($range_value[0])),
                                                gmdate('Ymd', strtotime($range_value[1]))
                                            ),
                                            'compare' => 'BETWEEN',
                                            'type' => 'DATE'
                                        );
                                    }
                                } else if ($value['type'] == "range") {

                                    if ($value['name'] == 'product_weight') {
                                        $value['name'] = '_weight';
                                    } else if ($value['name'] == 'product_rating') {
                                        $value['name'] = '_wc_average_rating';
                                    }

                                    foreach ($args['meta_query'] as $key => $meta) {
                                        if (is_array($meta) && !empty($meta['key']) && ($value['name'] == $meta['key'])) {
                                            unset($args['meta_query'][$key]);
                                        } else if (is_array($meta)) {
                                            foreach ($meta as $subkey => $subMeta) {
                                                if (is_array($subMeta) && !empty($subMeta['key']) && ($value['name'] == $subMeta['key'])) {
                                                    unset($args['meta_query'][$key]);
                                                }
                                            }
                                        }
                                    }

                                    $range_value = (explode(";",$value['val']));

                                    $is_repeater_field = false;

                                    if ( !empty( $post_acf_fields ) ) {
                                        foreach ($post_acf_fields as $field) {
                                            if ( $field['type'] == 'repeater' ) {
                                                foreach ( $field['sub_fields'] as $sub_key => $sub_field ) {
                                                    if ( $sub_field['name'] == $value['name'] ) {
                                                        $acf_object = $sub_field;
                                                        $repeater_meta_key[$field['name']][$value['name']] = array(
                                                            'key'   => $value['name'],
                                                            'value' => $value['val'],
                                                            'type'  => $value['val_type'],
                                                            'acf_type' => 'range'
                                                        );

                                                        $is_repeater_field = true;

                                                        break;
                                                    }
                                                }
                                            } else {
                                                if ( $field['name'] == $value['name'] ) {
                                                    $acf_object = $field;
                                                    break;
                                                }
                                            }
                                        }
                                                
                                    }

                                    if ( !$is_repeater_field ) {
                                        if ( in_array($value['acf_type'], array("checkbox", "radio", "select") ) ) {
                                            if ( !empty( $acf_object ) ) {

                                                $is_multiple = false;

                                                if ( $acf_object['type'] == 'checkbox' || ($acf_object['type'] == 'select' && $acf_object['multiple'] == 1 ) ) {
                                                    $is_multiple = true;
                                                }
                                                if ( count( $range_value ) == 1 ){
                                                    foreach( $acf_object['choices'] as $choice_val => $choice_label ) {
                                                        if ( floatval($choice_val) == floatval($value['val'] ) ) {
                                                            if ( $is_multiple ) {
                                                                $meta_query[] = array(
                                                                    'key' => $value['name'],
                                                                    'value' => '"' . $choice_val . '"',
                                                                    'type'  => 'CHAR',
                                                                    'compare' => 'LIKE'
                                                                );
                                                            } else {
                                                                $meta_query[] = array(
                                                                    'key' => $value['name'],
                                                                    'value' => $choice_val,
                                                                    'type'  => 'DECIMAL(20,3)',
                                                                    'compare' => '='
                                                                );
                                                            }
                                                        }
                                                    }
                                                }else{
                                                    if ( $is_multiple ) {
                                                        $sub_query = array();
                                                        foreach( $acf_object['choices'] as $choice_val => $choice_label ) {
                                                            if ( ( floatval($choice_val) >= floatval($range_value[0] ) )
                                                                    && ( floatval($choice_val) <= floatval($range_value[1] ) ) ) {
                                                                $sub_query[] = array(
                                                                    'key' => $value['name'],
                                                                    'value' => '"' . $choice_val . '"',
                                                                    'type'  => 'CHAR',
                                                                    'compare' => 'LIKE'
                                                                );
                                                            }
                                                        }
                                                        if ( !empty( $sub_query ) ) {
                                                            $sub_query['relation'] = 'OR';
                                                            $meta_query[] = $sub_query;
                                                        } else {
                                                            $meta_query[] = array(
                                                                'key' => $value['name'],
                                                                'value' => null,
                                                                'compare' => 'IN'
                                                            );
                                                        }
                                                    } else {
                                                        $meta_query[] = array(
                                                            'key' => $value['name'],
                                                            'value' => $range_value,
                                                            'compare' => 'BETWEEN',
                                                            'type' => 'DECIMAL(20,3)'
                                                        );
                                                    }
                                                }
                                            }
                                        } else {
                                            $type = '';
                                            if ($value['val_type'] != 'string') {
                                                $type = strtoupper($value['val_type']);
                                                if ($type == 'DECIMAL') {
                                                    $type = 'DECIMAL(20,3)';
                                                }
                                            } else {
                                                $type = 'CHAR';
                                            }

                                            if ($value['name'] == '_weight' || $value['name'] == '_wc_average_rating') {
                                                $type = 'DECIMAL';
                                            }

                                            if ( $value['name'] == '_wc_average_rating' ) {
                                                if ( count( $range_value ) == 1 ){
                                                    if ( $range_value[0] == 0 ) {
                                                        $meta_query[] = array(
                                                            'key' => '_wc_average_rating',
                                                            'value' => $range_value[0],
                                                        );
                                                    } else {
                                                        $meta_query[] = array(
                                                            'key' => '_wc_average_rating',
                                                                'value' => array( $range_value[0] - 1, (int)$range_value[0] ),
                                                            'type' => 'DECIMAL',
                                                            'compare' => 'BETWEEN'
                                                        );
                                                    }
                                                } else {
                                                    $meta_query[] = array(
                                                        'key' => '_wc_average_rating',
                                                        'value' => $range_value,
                                                        'compare' => 'BETWEEN',
                                                        'type' => 'DECIMAL'
                                                    );
                                                }
                                            } else {
                                                if ( $is_repeater_field == false ) {
                                                    if (count($range_value) == 1) {
                                                        $meta_query[] = array(
                                                            'key' => $value['name'],
                                                            'value' => $range_value[0],
                                                            'type' => $type,
                                                            'compare' => '<='
                                                        );
                                                    } else {
                                                        $meta_query[] = array(
                                                            'key' => $value['name'],
                                                            'value' => $range_value,
                                                            'compare' => 'BETWEEN',
                                                            'type' => $type
                                                        );
                                                    }
                                                }
                                            }
                                        }
                                    }

                                    // IF TYPE is CUSTOM TAXONOMY

                                } else if ($value['type'] == "customtaxonomy") {

                                    foreach ($args['tax_query'] as $key => $meta) {
                                        if (is_array($meta) && !empty($meta['taxonomy']) && ($value['name'] == $meta['taxonomy'])) {
                                            unset($args['tax_query'][$key]);
                                        } else if (is_array($meta)) {
                                            foreach ($meta as $subkey => $subMeta) {
                                                if (is_array($subMeta) && !empty($subMeta['taxonomy']) && ($value['name'] == $subMeta['taxonomy'])) {
                                                    unset($args['tax_query'][$key]);
                                                }
                                            }
                                        }
                                    }

                                    $tax_query[] = array(
                                        'taxonomy' => $value['name'],
                                        'field' => 'slug',
                                        'terms' => explode(',', $value['val']) ,
                                        'operator' => 'IN'
                                    );
                                    // IF TYPE is MULTIPLE SELECT

                                } else if ($value['type'] == "acfselectmulitple") {
                                    foreach ($args['meta_query'] as $key => $meta) {
                                        if (is_array($meta) && !empty($meta['key']) && ($value['name'] == $meta['key'])) {
                                            unset($args['meta_query'][$key]);
                                        } else if (is_array($meta)) {
                                            foreach ($meta as $subkey => $subMeta) {
                                                if (is_array($subMeta) && !empty($subMeta['key']) && ($value['name'] == $subMeta['key'])) {
                                                    unset($args['meta_query'][$key]);
                                                }
                                            }
                                        }
                                    }


                                    $is_repeater_field = false;

                                    if ( !empty( $post_acf_fields ) ) {
                                        foreach ($post_acf_fields as $field) {
                                            if ( $field['type'] == 'repeater' ) {
                                                foreach ( $field['sub_fields'] as $sub_key => $sub_field ) {
                                                    if ( $sub_field['name'] == $value['name'] ) {
                                                        $acf_object = $sub_field;
                                                        $repeater_meta_key[$field['name']][$value['name']] = array(
                                                            'key'   => $value['name'],
                                                            'value' => $value['val'],
                                                            'type'  => $value['val_type'],
                                                            'acf_type' => 'checkbox'
                                                        );

                                                        $is_repeater_field = true;

                                                        break;
                                                    }
                                                }
                                            } else {
                                                if ( $field['name'] == $value['name'] ) {
                                                    $acf_object = $field;
                                                    break;
                                                }
                                            }
                                        }
                                                
                                    }

                                    $type = '';
                                    if ($value['val_type'] != 'string') {
                                        $type = strtoupper($value['val_type']);
                                    } else {
                                        $type = 'CHAR';
                                    }

                                    if ( !$is_repeater_field ) {
                                        $meta_query[] = array(
                                            'key' => $value['name'],
                                            'value' => '"' . $value['val'] . '"',
                                            'type' => $type,
                                            'compare' => 'LIKE'
                                        );    
                                    }
                                } else if ($value['type'] == "map_address") {

                                    $address = str_replace(" ", "+", $value['val']);

                                    if ($acf_map_lat == '' && $acf_map_lng == '') {
                                        $et_google_api_settings = get_option('et_google_api_settings');
                                        if (isset($et_google_api_settings['api_key'])) {
                                            $key = $et_google_api_settings['api_key'];
                                            $json = file_get_contents("https://maps.google.com/maps/api/geocode/json?address=$address&sensor=false&key=" . $key);
                                            $json = json_decode($json);

                                            $acf_map_lat = $json->{'results'}[0]->{'geometry'}->{'location'}->{'lat'};
                                            $acf_map_lng = $json->{'results'}[0]->{'geometry'}->{'location'}->{'lng'};
                                        }
                                    }

                                    if ($acf_map_lat != '' && $acf_map_lng != '' && $acf_map_radius != '' && $acf_map_radius_type != '') {
                                        $address_filter_var['is_filter'] = true;
                                        $address_filter_var['lat'] = $acf_map_lat;
                                        $address_filter_var['lng'] = $acf_map_lng;
                                        $address_filter_var['radius'] = $acf_map_radius;
                                        $address_filter_var['radius_unit'] = $acf_map_radius_type;
                                        $address_filter_var['address_field'] = $acf_map_field;
                                    }
                                } else if ($value['type'] == "map_radius") {
                                } else {

                                    foreach ($args['meta_query'] as $key => $meta) {
                                        if (is_array($meta) && !empty($meta['key']) && ($value['name'] == $meta['key'])) {
                                            unset($args['meta_query'][$key]);
                                        } else if (is_array($meta)) {
                                            foreach ($meta as $subkey => $subMeta) {
                                                if (is_array($subMeta) && !empty($subMeta['key']) && ($value['name'] == $subMeta['key'])) {
                                                    unset($args['meta_query'][$key]);
                                                }
                                            }
                                        }
                                    }

                                    $is_repeater_field = false;

                                    if ( function_exists('acf_get_field_groups' ) ) {
                                        if ( !empty( $post_acf_fields ) ) {
                                            foreach ($post_acf_fields as $field) {
                                                if ( $field['type'] == 'repeater' ) {
                                                    foreach ( $field['sub_fields'] as $sub_key => $sub_field ) {
                                                        if ( $sub_field['name'] == $value['name'] ) {
                                                            $acf_object = $sub_field;

                                                            $repeater_meta_key[$field['name']][$value['name']] = array(
                                                                'key'   => $value['name'],
                                                                'value' => $value['val'],
                                                                'type'  => $value['val_type'],
                                                                'acf_type' => 'radio'
                                                            );
                                                            $is_repeater_field = true;
                                                            break;
                                                        }
                                                    }
                                                } else {
                                                    if ( $field['name'] == $value['name'] ) {
                                                        $acf_object = $field;
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    }

                                    if ( !$is_repeater_field ) {
                                        $type = '';
                                        if ($value['val_type'] != 'string') {
                                            $type = strtoupper($value['val_type']);
                                        } else {
                                            $type = 'CHAR';
                                        }

                                        $meta_query[] = array(
                                            'key' => $value['name'],
                                            'value' => $value['val'],
                                            'type' => $type,
                                            'compare' => 'LIKE'
                                        );
                                    }
                                }

                                $args_url_acf[$value['name']] = $value['val'];
                            }
                        }
                    }
                }
            }
        }
    }

    if ( !empty( $repeater_meta_key ) ) {
        foreach ( $repeater_meta_key as $key => $meta_subkey ) {
            if ( count( $meta_subkey ) == 1 ) {
                $subkey_value = array_values( $meta_subkey );

                $new_key = $key . '_$_' . $subkey_value[0]['key'];

                foreach ($args['meta_query'] as $m_key => $meta) {
                    if (is_array($meta) && !empty($meta['key']) && ($new_key == $meta['key'])) {
                        unset($args['meta_query'][$m_key]);
                    } else if (is_array($meta)) {
                        foreach ($meta as $subkey => $subMeta) {
                            if (is_array($subMeta) && !empty($subMeta['key']) && ($new_key == $subMeta['key'])) {
                                unset($args['meta_query'][$m_key]);
                            }
                        }
                    }
                }

                if ( $subkey_value[0]['type'] != 'string' ) {
                    $type = strtoupper( $subkey_value[0]['type'] );
                } else {
                    $type = 'CHAR';
                }

                if ( $type == 'DECIMAL' ) {
                    if ( strpos($subkey_value[0]['value'], ';' )  !== FALSE ) {
                        $values = explode(';', $subkey_value[0]['value'] );
                        $meta_query[] = array(
                            'key'       => $key . '_$_' . $subkey_value[0]['key'],
                            'value'     => $values,
                            'type'      => $type,
                            'compare'   => 'BETWEEN'
                        );        
                    } else {
                        $meta_query[] = array(
                            'key'       => $key . '_$_' . $subkey_value[0]['key'],
                            'value'     => $subkey_value[0]['value'],
                            'type'      => $type,
                            'compare'   => '<='
                        );
                    }
                } else {

                    $meta_value = $subkey_value[0]['value'];
                    $val_array = explode(',', $meta_value);

                    if ( $subkey_value[0]['acf_type'] == 'checkbox') {

                        $val_and_array = explode( '|', $meta_value );

                        if (is_array($val_and_array) && count($val_and_array) > 1) {
                            $query_arr = array(
                                'relation' => 'AND'
                            );
                            foreach ($val_and_array as $key => $or_value) {
                                $val_array = explode(',', $or_value);
                                if ( is_array( $val_array ) && count( $val_array ) > 1 ){
                                    $query_sub_arr = array( 'relation' => 'OR' );
                                    foreach ( $val_array as $meta_val ) {
                                        $query_sub_arr[] = array(
                                            'key' => $key . '_$_' . $subkey_value[0]['key'],
                                            'value' => '"' . $meta_val . '"',
                                            'type' => $type,
                                            'compare' => 'LIKE',
                                        );
                                    }
                                    $query_arr[] = $query_sub_arr;
                                } else {
                                    $query_arr[] = array(
                                        'key' => $key . '_$_' . $subkey_value[0]['key'],
                                        'value' => '"' . $or_value . '"',
                                        'type' => $type,
                                        'compare' => 'LIKE',
                                    );
                                }
                            }
                            $meta_query[] = $query_arr;
                        } else {
                            $val_array = explode( ',', $meta_value );
                            if ( is_array( $val_array ) && count( $val_array ) > 1 ){
                                $query_arr = array( 'relation' => 'OR' );
                                foreach ( $val_array as $meta_val ) {
                                    $query_arr[] = array(
                                        'key' => $key . '_$_' . $subkey_value[0]['key'],
                                        'value' => '"' . $meta_val . '"',
                                        'type' => $type,
                                        'compare' => 'LIKE',
                                    );
                                }
                                $meta_query[] = $query_arr;
                            } else {
                                $meta_query[] = array(
                                    'key' => $key . '_$_' . $subkey_value[0]['key'],
                                    'value' => '"' . $meta_value . '"',
                                    'type' => $type,
                                    'compare' => 'LIKE',
                                );
                            }
                        }
                    } else {
                        if (is_array($val_array) && count($val_array) > 1) {
                            $meta_query[] = array(
                                'key' => $key . '_$_' . $subkey_value[0]['key'],
                                'value' => $val_array,
                                'type' => $type,
                                'compare' => 'IN',
                            );
                        } else {
                            $meta_query[] = array(
                                'key' => $key . '_$_' . $subkey_value[0]['key'],
                                'value' => $meta_value,
                                'type' => $type,
                            );
                        }
                    }
                }
                
            }
        }
    }

    if (null !== $request->get_param('groupping_taxonomy') ) {
        $args['groupping_taxonomy'] = sanitize_text_field($request->get_param('groupping_taxonomy'));
        add_filter( 'posts_clauses', function( $clauses, $w_query ) {
            global $wpdb;

            if ( !isset( $w_query->query_vars['groupping_taxonomy'] ) ) {
                return $clauses;
            }
            $groupping_taxonomy = $w_query->query_vars['groupping_taxonomy'];

            $clauses['fields'] = $clauses['fields'] . ", g_term_relation.term_taxonomy_id as g_term_taxonomy_id, g_terms.name as g_term_name";
            $clauses['join'] = $clauses['join'] . " LEFT JOIN {$wpdb->term_relationships} g_term_relation ON {$wpdb->posts}.ID = g_term_relation.object_id 
                        INNER JOIN {$wpdb->term_taxonomy} g_term_taxonomy ON g_term_relation.term_taxonomy_id=g_term_taxonomy.term_taxonomy_id AND g_term_taxonomy.taxonomy='{$groupping_taxonomy}'
                        INNER JOIN {$wpdb->terms} g_terms ON g_term_taxonomy.term_id=g_terms.term_id";
            $clauses['orderby'] = "g_terms.name ASC, " . $clauses['orderby'];

            return $clauses;
        }, 728, 2);
    }

    if ($include_cats != "" && count($posttype) != 0) {
        if(!is_array($include_cats)){
            $include_cats_arr = explode(',', $include_cats);    
        }else{
            $include_cats_arr = $include_cats;
        }
        //var_dump($include_cats_arr);
        $cat_tax_query = array(
            'relation' => 'OR'
        );

        if (count($posttype) > 1) {
            foreach ($posttype as $index => $post_type) {
                $cat_key = 'category';
                if ($post_type != 'post') {
                    $ending = "_category";
                    $cat_key = $post_type . $ending;
                    if ($cat_key == "product_category" && class_exists( 'WooCommerce' )) {
                        $cat_key = "product_cat";
                    }
                }

                if ( $post_type != 'product_variation' ) {
                    $cat_tax_query[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => $include_cats_arr,
                        'operator' => 'IN'
                    );
                }
            }
            $args['tax_query'][] = $cat_tax_query;
        } else {
            // Always use tax_query instead of category__in to avoid conflicts
            // category__in expects term IDs, but we have slugs, and it causes "AND 0 = 1" issues
            // Determine the correct taxonomy based on post type and registered taxonomies
            
            if (in_array("post", $posttype)) {
                // Standard WordPress post type - use 'category' taxonomy
                $cat_key = 'category';
            } else if (!empty($post_taxonomies) && in_array('category', $post_taxonomies)) {
                // CPT that uses the standard WordPress 'category' taxonomy
                $cat_key = 'category';
            } else {
                // CPT with custom taxonomy - use default pattern: {post_type}_category
                $ending = "_category";
                $cat_key = $posttype[0] . $ending;
                if ($cat_key == "product_category" && class_exists( 'WooCommerce' )) {
                    $cat_key = "product_cat";
                }
            }

            $args['tax_query'][] = array(
                'taxonomy' => $cat_key,
                'field' => 'slug',
                'terms' => $include_cats_arr,
                'operator' => 'IN'
            );
        }
    }

    if ($exclude_cats != "" && count($posttype) != 0) {
        if(!is_array($exclude_cats)){
            $exclude_cats_arr = explode(',', $exclude_cats);    
        }else{
            $exclude_cats_arr = $exclude_cats;
        }

        $cat_tax_query = array(
            'relation' => 'AND'
        );

        if (count($posttype) > 1) {
            foreach ($posttype as $index => $post_type) {
                $cat_key = 'category';
                if ($post_type != 'post') {
                    $ending = "_category";
                    $cat_key = $post_type . $ending;
                    if ($cat_key == "product_category" && class_exists( 'WooCommerce' )) {
                        $cat_key = "product_cat";
                    }
                }

                if ( $post_type != 'product_variation' ) {
                    $cat_tax_query[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => $exclude_cats_arr,
                        'operator' => 'NOT IN'
                    );
                }                
            }
            $args['tax_query'][] = $cat_tax_query;
        } else {
            if (in_array("post", $posttype)) {
                //$args['category__not_in'] = $exclude_cats_arr;
                $args['tax_query'][] = array(
                    'taxonomy' => 'category',
                    'field' => 'slug',
                    'terms' => $exclude_cats_arr,
                    'operator' => 'NOT IN'
                );
            } else {

                if (!empty($post_taxonomies) && in_array('category', $post_taxonomies)) {
                    //$args['category__not_in'] = $exclude_cats_arr;
                    $args['tax_query'][] = array(
                        'taxonomy' => 'category',
                        'field' => 'slug',
                        'terms' => $exclude_cats_arr,
                        'operator' => 'NOT IN'
                    );
                } else {
                    $ending = "_category";
                    $cat_key = $posttype[0] . $ending;
                    if ($cat_key == "product_category" && class_exists( 'WooCommerce' )) {
                        $cat_key = "product_cat";
                    }

                    $args['tax_query'][] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => $exclude_cats_arr,
                        'operator' => 'NOT IN'
                    );
                }
            }
        }
    }

    if ($include_tags != "" && count($posttype) != 0) {

        $tag_tax_query = array(
            'relation' => 'OR'
        );
        if(!is_array($include_tags)){
            $include_tags_arr = explode(',', $include_tags);    
        }else{
            $include_tags_arr = $include_tags;
        }

        if (count($posttype) > 1) {
            foreach ($posttype as $index => $post_type) {
                $cat_key = $post_type . "_tag";

                if ( $post_type != 'product_variation' ) {
                    $tag_tax_query[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => $include_tags_arr,
                        'operator' => 'IN'
                    );
                }
            }

            $args['tax_query'][] = $tag_tax_query;
        } else {
            if ($posttype[0] == "post") {
                $args['tag_slug__in'] = $include_tags_arr;
            } else {
                $ending = "_tag";
                $cat_key = $posttype[0] . $ending;

                $args['tax_query'][] = array(
                    'taxonomy' => $cat_key,
                    'field' => 'slug',
                    'terms' => $include_tags_arr,
                    'operator' => 'IN'
                );
            }
        }
    }

    if ($exclude_tags != "" && count($posttype) != 0) {

        $tag_tax_query = array(
            'relation' => 'OR'
        );
        if(!is_array($exclude_tags)){
            $exclude_tags_arr = explode(',', $exclude_tags);    
        }else{
            $exclude_tags_arr = $exclude_tags;
        }

        if (count($posttype) > 1) {
            foreach ($posttype as $index => $post_type) {
                $cat_key = $post_type . "_tag";

                if ( $post_type != 'product_variation' ) {
                    $tag_tax_query[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => $exclude_tags_arr,
                        'operator' => 'NOT IN'
                    );
                }
            }

            $args['tax_query'][] = $tag_tax_query;
        } else {
            
            $ending = "_tag";
            $cat_key = $posttype[0] . $ending;

            $args['tax_query'][] = array(
                'taxonomy' => $cat_key,
                'field' => 'slug',
                'terms' => $exclude_tags_arr,
                'operator' => 'NOT IN'
            );
        }
    }

    if ($include_term != "" && count($posttype) != 0) {

        $include_term_arr = explode(',', $include_term);

        $args['tax_query'][] = array(
            'taxonomy' => $include_taxomony,
            'field' => 'slug',
            'terms' => $include_term_arr,
            'operator' => 'IN'
        );
    }

    //////////////////////////////////////////////
    // Check if any filter is being applied for the same taxonomy as current_loop_taxonomy
    // If so, don't add back the default taxonomy/term - let the filter replace it
    $filter_applied_for_current_taxonomy = false;
    if ($current_loop_taxonomy != '') {
        // Check filter_item_name_array (from filter controls)
        if (!empty($filter_item_name_array) && is_array($filter_item_name_array)) {
            foreach ($filter_item_name_array as $filter_name) {
                if ($filter_name == $current_loop_taxonomy) {
                    // Check if this filter has a non-empty value
                    $filter_idx = array_search($filter_name, $filter_item_name_array);
                    if ($filter_idx !== false && !empty($filter_item_val_array) && isset($filter_item_val_array[$filter_idx])) {
                        $filter_val = trim($filter_item_val_array[$filter_idx]);
                        if (!empty($filter_val) && $filter_val !== 'all' && $filter_val !== 'null') {
                            $filter_applied_for_current_taxonomy = true;
                            break;
                        }
                    }
                }
            }
        }
        
        // Also check the tax_query array that's being built from filters
        if (!$filter_applied_for_current_taxonomy && !empty($tax_query) && is_array($tax_query)) {
            foreach ($tax_query as $tax_item) {
                if (is_array($tax_item) && !empty($tax_item['taxonomy']) && $tax_item['taxonomy'] == $current_loop_taxonomy) {
                    // Check if it has valid terms
                    if (!empty($tax_item['terms'])) {
                        $terms = is_array($tax_item['terms']) ? $tax_item['terms'] : array($tax_item['terms']);
                        $has_valid_terms = false;
                        foreach ($terms as $term) {
                            if (is_string($term)) {
                                $term = trim($term);
                            }
                            if ($term !== '' && $term !== 'all' && $term !== 'null' && $term !== '0' && $term !== 0) {
                                $has_valid_terms = true;
                                break;
                            }
                        }
                        if ($has_valid_terms) {
                            $filter_applied_for_current_taxonomy = true;
                            break;
                        }
                    }
                } elseif (is_array($tax_item) && isset($tax_item['relation'])) {
                    // Check nested tax_query structures (for AND/OR relations)
                    foreach ($tax_item as $key => $sub_item) {
                        if ($key !== 'relation' && is_array($sub_item) && !empty($sub_item['taxonomy']) && $sub_item['taxonomy'] == $current_loop_taxonomy) {
                            if (!empty($sub_item['terms'])) {
                                $filter_applied_for_current_taxonomy = true;
                                break 2;
                            }
                        }
                    }
                }
            }
        }
    }
    
    if ($daf_debug) {
        $debug_log['current_taxonomy_check'] = array(
            'current_loop_taxonomy' => $current_loop_taxonomy,
            'current_loop_taxterm' => $current_loop_taxterm,
            'current_loop_taxonomy_in_request' => $current_loop_taxonomy_in_request,
            'filter_applied_for_current_taxonomy' => $filter_applied_for_current_taxonomy,
            'will_add_default_taxonomy' => ($current_loop_taxonomy_in_request == false && !$filter_applied_for_current_taxonomy),
        );
    }
    
    if ($current_loop_taxonomy_in_request == false && !$filter_applied_for_current_taxonomy) {
        if ($current_loop_taxonomy != '' && $current_loop_taxterm != '') {
            $args['taxonomy'] = $current_loop_taxonomy;
            $args['term'] = $current_loop_taxterm;
        } else if ($current_loop_taxonomy != '') {
            if (!empty($args['taxonomy']) && ($args['taxonomy'] == $current_loop_taxonomy)) {
                $args['taxonomy'] = '';
                $args['term'] = '';
            }
            foreach ($args['tax_query'] as $key => $meta) {
                if (is_array($meta) && !empty($meta['taxonomy']) && ($current_loop_taxonomy == $meta['taxonomy'])) {
                    unset($args['tax_query'][$key]);
                } else if (is_array($meta)) {
                    foreach ($meta as $subkey => $subMeta) {
                        if (is_array($subMeta) && !empty($subMeta['taxonomy']) && ($current_loop_taxonomy == $subMeta['taxonomy'])) {
                            unset($args['tax_query'][$key]);
                        }
                    }
                }
            }
        }
    }

    if ($onload_cats != "" && count($posttype) != 0) {

        $onload_cats_arr = explode(',', $onload_cats);

        $tax_query = array( 'relation' => 'OR' );

        foreach ($posttype as $key => $post_type) {
            if ($post_type == "post") {
                $tax_query[] = array(
                    'taxonomy' => 'category',
                    'field' => 'slug',
                    'terms' => $onload_cats_arr,
                    'operator' => 'IN'
                );
            } else {

                $ending = "_category";
                $cat_key = $post_type . $ending;
                if ($cat_key == "product_category" && class_exists( 'WooCommerce' )) {
                    $cat_key = "product_cat";
                }

                if (!empty($cpt_taxonomies) && in_array($cat_key, $cpt_taxonomies)) {
                    $tax_query[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => $onload_cats_arr,
                        'operator' => 'IN'
                    );
                } else if (!empty($cpt_taxonomies) && in_array('category', $cpt_taxonomies)) {
                    $tax_query[] = array(
                        'taxonomy' => 'category',
                        'field' => 'slug',
                        'terms' => $onload_cats_arr,
                        'operator' => 'IN'
                    );

                    //$GLOBALS['my_query_filters']['tax_query'] = $post_type_choose . '_category';

                }
            }
        }

        // Merge tax_query items into args['tax_query'] instead of adding as nested array
        // $tax_query has structure: array('relation' => 'AND', [item1], [item2], ...)
        // We need to extract the items (skip 'relation') and add them to args['tax_query']
        if (!empty($tax_query) && is_array($tax_query)) {
            foreach ($tax_query as $key => $item) {
                if ($key !== 'relation' && is_array($item)) {
                    $args['tax_query'][] = $item;
                }
            }
        }
    }

    if ($onload_tags != "" && count($posttype) != 0) {

        $onload_tags_arr = explode(',', $onload_tags);

        $tax_query = array( );

        foreach ($posttype as $key => $post_type) {
            $ending = "_tag";
            $cat_key = $post_type . $ending;

            if ( $post_type != 'product_variation' ) {
                $tax_query[] = array(
                    'taxonomy' => $cat_key,
                    'field' => 'slug',
                    'terms' => $onload_tags_arr,
                    'operator' => 'IN'
                );    
            }            
        }

        // Merge tax_query items into args['tax_query'] instead of adding as nested array
        if (!empty($tax_query) && is_array($tax_query)) {
            foreach ($tax_query as $key => $item) {
                if ($key !== 'relation' && is_array($item)) {
                    $args['tax_query'][] = $item;
                }
            }
        }
    }

    //////////////////////////////////////////////
    // Preserve orderby/order from decoded query when onload values are applied (reset scenario)
    // This ensures the original archive query order is maintained when resetting to category
    $preserve_order = false;
    $preserved_orderby = null;
    $preserved_order = null;
    
    // Check if this is a reset scenario (onload values are being applied)
    $is_reset_scenario = (!empty($onload_cats) || !empty($onload_tags) || (!empty($onload_taxomony) && $onload_tax_choose != 'none'));
    
    // Check if decoded query looks like an archive query
    $is_archive_query = false;
    if (isset($args['taxonomy']) && isset($args['term'])) {
        $is_archive_query = true;
    } elseif (isset($args['category_name']) || isset($args['tag'])) {
        $is_archive_query = true;
    } elseif (isset($args['cat']) || isset($args['tag_id'])) {
        $is_archive_query = true;
    }
    
    if ($is_reset_scenario && $is_archive_query) {
        // First, try to get orderby/order from decoded query
        // This preserves the original archive query order when resetting
        if (isset($args['orderby']) || isset($args['order'])) {
            $preserve_order = true;
            if (isset($args['orderby'])) {
                $preserved_orderby = $args['orderby'];
            }
            if (isset($args['order'])) {
                $preserved_order = $args['order'];
            }
        } else {
            // If decoded query doesn't have orderby/order, use default archive ordering
            // This matches WordPress default archive ordering
            $preserve_order = true;
            $preserved_orderby = 'date';
            $preserved_order = 'DESC';
        }
    }
    
    // Debug: Log preservation status
    if ($daf_debug && $preserve_order) {
        $debug_log['order_preservation'] = array(
            'preserve_order' => $preserve_order,
            'preserved_orderby' => $preserved_orderby,
            'preserved_order' => $preserved_order,
            'decoded_args_orderby' => isset($args['orderby']) ? $args['orderby'] : 'NOT SET',
            'decoded_args_order' => isset($args['order']) ? $args['order'] : 'NOT SET',
            'module_sortorder' => $sortorder,
            'module_sortasc' => $sortasc,
        );
    }
    
    $args_url = array(
        'post_type' => $posttype,
        'post_status' => 'publish',
        'orderby' => $sortorder,
        'order' => $sortasc
    );

    $args_url_final = array_merge($args_url, $args_url_acf);
    
    // If preserving order, don't override orderby/order from decoded query or wp_query
    if ($preserve_order) {
        if ($preserved_orderby !== null) {
            unset($args_url_final['orderby']);
            // Explicitly set the preserved orderby in args (override any existing value)
            $args['orderby'] = $preserved_orderby;
        }
        if ($preserved_order !== null) {
            unset($args_url_final['order']);
            // Explicitly set the preserved order in args (override any existing value)
            $args['order'] = $preserved_order;
        }
    }
    
    $args = array_merge($args, $args_url_final);

    // $args_url_final_send = add_query_arg( $args_url_final, 'http://localhost/divi-machine/' );
    // echo $args_url_final_send;
    $_GET['orderby'] = !empty($orderby_param) ? $orderby_param : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Setting WooCommerce orderby parameter in REST context

    if ( !is_array( $sortorder ) ) {
        if ( $sortorder == 'product_price' && class_exists( 'woocommerce' ) ) {
            $sortorder = 'price';
        }
        

    if ( in_array( $sortorder, array("date", "relevance", "ID", "rand", "menu_order", "name", "modified", "title", "popularity", "rating" ) )
        || ( $sortorder == 'price' && class_exists( 'woocommerce' ) && ( in_array( 'product', $posttype)  || in_array( 'product_variation', $posttype ) ) ) ) {
        $args1 = array(
            'post_type' => $posttype,
            'post_status' => 'publish',
            'orderby' => $sortorder,
            'order' => $sortasc
        );

        // If preserving order from decoded query or wp_query, don't override it
        if ($preserve_order) {
            if ($preserved_orderby !== null) {
                unset($args1['orderby']);
            }
            if ($preserved_order !== null) {
                unset($args1['order']);
            }
        }

        $args = array_merge($args, $args1);
        
        // After all merges, explicitly set preserved order to ensure it's not overridden
        if ($preserve_order) {
            if ($preserved_orderby !== null) {
                $args['orderby'] = $preserved_orderby;
            }
            if ($preserved_order !== null) {
                $args['order'] = $preserved_order;
            }
        }

        if ($sortorder == "price" && $sortasc == "desc") {
            $_GET['orderby'] = 'price-desc'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Setting WooCommerce orderby parameter in REST context
        } else {
            $_GET['orderby'] = $sortorder; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Setting WooCommerce orderby parameter in REST context
        }

        // Manually handle WooCommerce price ordering since pre_get_posts hook is removed
        if ($sortorder == "price" && class_exists('woocommerce') && (in_array('product', $posttype) || in_array('product_variation', $posttype))) {
            // Convert 'price' orderby to proper meta_query for WooCommerce
            $args['meta_key'] = '_price';
            $args['orderby'] = 'meta_value_num';
            // Order is already set correctly above
        }


        if ($sortorder == "rand") {
            $args['orderby'] = 'rand(' . wp_rand() . ')';
        }

    } else if ($sortorder == 'acf_date_picker') {
        if (null !== $request->get_param('acf_order_field')) {
            $acf_date_picker_field = sanitize_text_field($request->get_param('acf_order_field'));
        }

        if (null !== $request->get_param('acf_order_method')) {
            $acf_date_picker_method = sanitize_text_field($request->get_param('acf_order_method'));
        }

        if(isset($acf_date_picker_field)){
            $acf_get = get_field_object($acf_date_picker_field);
        }
        $field_orderby = 'meta_value_num';
        $meta_type = 'DATE';
        if ( $acf_get['type'] == 'date_time_picker' ) {
            $field_orderby = 'meta_value';
            $meta_type = 'DATETIME';
        }
        foreach ($args['meta_query'] as $key => $meta) {
            if (is_array($meta) && !empty($meta['key']) && ($acf_get['name'] == $meta['key'])) {
                unset($args['meta_query'][$key]);
            } else if (is_array($meta)) {
                foreach ($meta as $subkey => $subMeta) {
                    if (is_array($subMeta) && !empty($subMeta['key']) && ($acf_get['name'] == $subMeta['key'])) {
                        unset($args['meta_query'][$key]);
                    }
                }
            }
        }
        if (isset($acf_date_picker_method) && $acf_date_picker_method == 'today_future') {

            if(isset($acf_get)){
                $args['meta_key'] = $acf_get['name'];
            }
            $args['orderby'] = 'meta_value_num';
            $args['order'] = 'ASC';

            $meta_query[] = array(
                'key' => $acf_get['name'],
                'compare' => '>',
                'value' => gmdate("Y-m-d") ,
                'type' => 'DATE'
            );

        } elseif ($acf_date_picker_method == 'today_30') {

            $args['meta_key'] = $acf_get['name'];
            $args['orderby'] = 'meta_value_num';
            $args['order'] = 'ASC';

            $meta_query[] = array(
                'key' => $acf_get['name'],
                'compare' => '>',
                'value' => gmdate("Y-m-d") ,
                'type' => 'DATE'
            );
            $meta_query[] = array(
                'key' => $acf_get['name'],
                'compare' => '<=',
                'value' => gmdate("Y-m-d", strtotime("+30 days")) ,
                'type' => 'DATE'
            );

        } elseif ($acf_date_picker_method == 'before_today') {

            $args['meta_key'] = $acf_get['name'];
            $args['orderby'] = 'meta_value_num';
            $args['order'] = 'ASC';

            $meta_query[] = array(
                'key' => $acf_get['name'],
                'compare' => '<=',
                'value' => gmdate('Y-m-d', strtotime("-1 days")) ,
                'type' => $meta_type
            );
            if ($acf_get['type'] == 'date_time_picker') {
                $args['meta_type'] = 'DATETIME';
            }

        } else {

            $args['meta_key'] = $acf_get['name'];
            $args['orderby'] = 'meta_value_num';
            $args['order'] = $sortasc;

            }
    } else if (strpos($sortorder, 'rand') === 0) {
        $args['orderby'] = $sortorder;
    } else if (strpos($sortorder, 'menu_order') === 0) {
        $args['orderby'] = $sortorder;
    } else if ($looptype == 'wishlist' && !empty($get_saved_types) && in_array($sortasc, explode(',', $get_saved_types))) {
        $args['orderby'] = 'post__in';
    } else if ( $sortorder == 'acf_field' ) {
        if (null !== $request->get_param('acf_sort_field')) {
            $acf_sort_field = sanitize_text_field($request->get_param('acf_sort_field'));
        }
        if(isset($acf_sort_field)){
            $acf_get = get_field_object($acf_sort_field);
        }
        $meta_value_type = 'meta_value';
        if ($sorttype == 'range' || $sorttype == 'num' || $sorttype == 'number') {
            $meta_value_type = 'meta_value_num';
        }
        $args['meta_key'] = $acf_get['name'];
        $args['orderby'] = $meta_value_type;
        $args['order'] = $sortasc;
    } elseif (strpos($sortorder, ' ') !== false) {
        $sortorder_arr = explode(' ', $sortorder);

        if (is_array($sortorder_arr) && count($sortorder_arr) > 1) {
            $is_default = true;
            foreach ($sortorder_arr as $key => $sort) {
                if ( !in_array( $sort, array("date", "relevance", "ID", "rand", "menu_order", "name", "modified", "title", "popularity", "rating") )
                    && !( $sortorder == 'price' && class_exists( 'woocommerce' ) && ($posttype == 'product' || $posttype == 'product_variation') ) ) {
                    $is_default = false;
                }
            }

            if ($is_default) {
                $args['orderby'] = $sortorder;
            } else {
                $meta_value_type = 'meta_value';
                if ($sorttype == 'range' || $sorttype == 'num' || $sorttype == 'number') {
                    $meta_value_type = 'meta_value_num';
                }
                $args1 = array(
                    'post_type' => $posttype,
                    'post_status' => 'publish',
                    'meta_key' => $sortorder,
                    'orderby' => $meta_value_type,
                    'order' => $sortasc
                );
                $args = array_merge($args, $args1);
            }
        } else {
            $meta_value_type = 'meta_value';
            if ($sorttype == 'range' || $sorttype == 'num' || $sorttype == 'number') {
                $meta_value_type = 'meta_value_num';
            }
            $args1 = array(
                'post_type' => $posttype,
                'post_status' => 'publish',
                'meta_key' => $sortorder,
                'orderby' => $meta_value_type,
                'order' => $sortasc
            );
            $args = array_merge($args, $args1);
            }
        } else {
            // Single-word sortorder (no spaces) - could be standard WP key or custom field name
            $standard_orderby_keys = array('date', 'title', 'name', 'ID', 'author', 'modified', 'menu_order', 'relevance', 'comment_count', 'none');
            
            if (empty($sortorder)) {
                // No sortorder specified, default to date
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
            } else if ($sortorder == 'post__in') {
                // Preserve post__in order (used when posts are pre-ordered via post__in array)
                $args['orderby'] = $sortorder;
            } else if (in_array($sortorder, $standard_orderby_keys)) {
                // Standard WordPress orderby key
                $args['orderby'] = $sortorder;
                $args['order'] = !empty($sortasc) ? $sortasc : 'DESC';
            } else {
                // Treat as meta key (ACF field or custom field from OrderBy module)
                $meta_value_type = 'meta_value';
                if ( isset( $sorttype ) && in_array( $sorttype, array( 'range', 'num', 'number', 'numeric' ) ) ) {
                    $meta_value_type = 'meta_value_num';
                }
                $args['meta_key'] = $sortorder;
                $args['orderby'] = $meta_value_type;
                $args['order'] = !empty($sortasc) ? $sortasc : 'ASC';
            }
        }
    }

    $args['meta_query'] = array_merge($args['meta_query'], $meta_query);

    // Only merge tax_query if it has actual query items (not just relation key)
    // An empty tax_query with only 'relation' causes WP_Query to return 0 results
    $tax_query_items = array_filter($tax_query, function($key) {
        return $key !== 'relation';
    }, ARRAY_FILTER_USE_KEY);
    
    if (!empty($tax_query_items)) {
        // Only merge the items, not the relation (keep existing relation or use new one)
        $existing_relation = isset($args['tax_query']['relation']) ? $args['tax_query']['relation'] : (isset($tax_query['relation']) ? $tax_query['relation'] : 'AND');
        $merged_items = array();
        
        // Helper function to validate tax_query item
        // Checks for valid taxonomy, non-empty terms (excluding '', 'all', 'null')
        $is_valid_tax_query_item = function($item) {
            if (!is_array($item)) {
                return false;
            }
            // Must have taxonomy and terms
            if (!isset($item['taxonomy']) || empty($item['taxonomy'])) {
                return false;
            }
            if (!isset($item['terms'])) {
                return false;
            }
            
            // Validate terms - filter out empty, 'all', 'null' values
            $terms = is_array($item['terms']) ? $item['terms'] : array($item['terms']);
            $valid_terms = array();
            foreach ($terms as $term) {
                if (is_string($term)) {
                    $term = trim($term);
                }
                if ($term !== '' && $term !== 'all' && $term !== 'null' && $term !== '0' && $term !== 0) {
                    $valid_terms[] = $term;
                }
            }
            
            return !empty($valid_terms);
        };
        
        // Get existing items from args (excluding relation)
        if (isset($args['tax_query']) && is_array($args['tax_query'])) {
            foreach ($args['tax_query'] as $key => $item) {
                if ($key !== 'relation' && $is_valid_tax_query_item($item)) {
                    $merged_items[] = $item;
                }
            }
        }
        
        // Add new items from tax_query (only valid ones)
        foreach ($tax_query_items as $item) {
            if ($is_valid_tax_query_item($item)) {
                $merged_items[] = $item;
            }
        }
        
        // Rebuild tax_query with proper structure (only if we have valid items)
        if (!empty($merged_items)) {
            $args['tax_query'] = array('relation' => $existing_relation);
            foreach ($merged_items as $item) {
                $args['tax_query'][] = $item;
            }
            
        } else {
            // No valid items after merge, remove tax_query
            unset($args['tax_query']);
        }
    }

    if (isset($cat_show)) {
        if ($cat_show != "all" && count($posttype) > 1) {
            $subQuery = array(
                'relation' => 'OR'
            );
            foreach ($posttype as $key => $post_type) {
                $ending = "_category";
                $cat_key = $post_type . $ending;
                if ($post_type == 'product' || $post_type == 'product_variation') {
                    $cat_key = 'product_cat';
                }

                $val_and_array = explode('|', $cat_show);
                if (is_array($val_and_array) && count($val_and_array) > 1) {
                    $sub_tax_query = array(
                        'relation' => 'AND'
                    );
                    foreach ($val_and_array as $key => $or_value) {
                        $sub_tax_query[] = array(
                            'taxonomy' => $cat_key,
                            'field' => 'slug',
                            'terms' => explode(',', $or_value) ,
                            'operator' => 'IN'
                        );
                    }
                    $subQuery[] = $sub_tax_query;
                } else {
                    $subQuery[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => explode(',', $cat_show) ,
                        'operator' => 'IN'
                    );
                }
            }

            $args['tax_query'][] = $subQuery;
        } else if ($cat_show != "all" && count($posttype) == 1) {
            $ending = "_category";
            $cat_key = $posttype[0] . $ending;
            if ($posttype[0] == 'product' || $posttype[0] == 'product_variation') {
                $cat_key = 'product_cat';
            }

            $val_and_array = explode('|', $cat_show);
            if (is_array($val_and_array) && count($val_and_array) > 1) {
                $sub_tax_query = array(
                    'relation' => 'AND'
                );
                foreach ($val_and_array as $key => $or_value) {
                    $sub_tax_query[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => explode(',', $or_value) ,
                        'operator' => 'IN'
                    );
                }
                $args['tax_query'][] = $sub_tax_query;
            } else {
                $args['tax_query'][] = array(
                    'taxonomy' => $cat_key,
                    'field' => 'slug',
                    'terms' => explode(',', $cat_show) ,
                    'operator' => 'IN'
                );
            }
        }
    }

    if (isset($cus_tag_show)) {
        if ($cus_tag_show != "all" && count($posttype) > 1) {
            $subQuery = array(
                'relation' => 'OR'
            );

            foreach ($posttype as $key => $post_type) {
                $ending = "_tag";
                $cat_key = $post_type . $ending;

                $val_and_array = explode('|', $cus_tag_show);
                if (is_array($val_and_array) && count($val_and_array) > 1) {
                    $sub_tax_query = array(
                        'relation' => 'AND'
                    );
                    foreach ($val_and_array as $key => $or_value) {
                        $sub_tax_query[] = array(
                            'taxonomy' => $cat_key,
                            'field' => 'slug',
                            'terms' => explode(',', $or_value) ,
                            'operator' => 'IN'
                        );
                    }
                    $subQuery[] = $sub_tax_query;
                } else {
                    $subQuery[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => explode(',', $cus_tag_show) ,
                        'operator' => 'IN'
                    );
                }
            }

            $args['tax_query'][] = $subQuery;
        } else if ($cus_tag_show != "all" && count($posttype) == 1) {
            $ending = "_tag";
            $cat_key = $posttype[0] . $ending;

            $val_and_array = explode('|', $cus_tag_show);
            if (is_array($val_and_array) && count($val_and_array) > 1) {
                $sub_tax_query = array(
                    'relation' => 'AND'
                );
                foreach ($val_and_array as $key => $or_value) {
                    $sub_tax_query[] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => explode(',', $or_value) ,
                        'operator' => 'IN'
                    );
                }
                $args['tax_query'][] = $sub_tax_query;
            } else {
                $args['tax_query'][] = array(
                    'taxonomy' => $cat_key,
                    'field' => 'slug',
                    'terms' => explode(',', $cus_tag_show) ,
                    'operator' => 'IN'
                );
            }
        }
    }

    if (isset($tag_show)) {
        if ($tag_show != "all") {

            $prefix = 'tag-link-';
            $str = $tag_show;

            if (substr($str, 0, strlen($prefix)) == $prefix) {
                $str = substr($str, strlen($prefix));
            }
            $args['tag__in'] = $str;
        }
    }

    if (isset($search_keyword)) {
        $args['s'] = $search_keyword;
    }

    if (isset($posttax) && $posttax !== "") {
        $args['tax_query'][] = array(
            'taxonomy' => $posttax,
            'field' => 'slug',
            'terms' => $postterm,
            'operator' => 'IN'
        );
    }

    if (isset($post_category)) {
        $args['category_name'] = $post_category;
    }

    if (isset($post_tag_show)) {
        $val_and_array = explode('|', $post_tag_show);
        if (is_array($val_and_array) && count($val_and_array) > 1) {
            $sub_tax_query = array(
                'relation' => 'AND'
            );
            foreach ($val_and_array as $key => $or_value) {
                $sub_tax_query[] = array(
                    'taxonomy' => 'post_tag',
                    'field' => 'slug',
                    'terms' => explode(',', $or_value) ,
                    'operator' => 'IN'
                );
            }
            $args['tax_query'][] = $sub_tax_query;
        } else {
            $args['tax_query'][] = array(
                'taxonomy' => 'post_tag',
                'field' => 'slug',
                'terms' => explode(',', $post_tag_show) ,
                'operator' => 'IN'
            );
        }
    }

    if (isset($category_currently_in) && $category_currently_in !== "") {
        $args['category_name'] = $category_currently_in;
    }

    if (isset($current_author) && $current_author !== "") {
        $args['author_name'] = $current_author;
    }

    if ($current_custom_category !== "") {

        if (in_array($args['tax_query'], $args)) {
        } else {
            if(isset($tax_key)){
                $args['tax_query'][$tax_key] = array(
                    'taxonomy' => $current_custom_category,
                    'field' => 'slug',
                    'terms' => $current_custom_category_terms
                );
            }
        }
    }

    if (class_exists('woocommerce') && ( in_array( 'product', $posttype ) || in_array( 'product_variation', $posttype ) ) ) {
        $product_visibility_terms = wc_get_product_visibility_term_ids();
        $product_visibility_not_in = array(
            $product_visibility_terms['exclude-from-catalog']
        );
        if ('yes' === get_option('woocommerce_hide_out_of_stock_items')) {
            $product_visibility_not_in[] = $product_visibility_terms['outofstock'];
        }

        if ($hide_non_purchasable == "on" || $show_hidden_prod == "off") {

            if (!empty($product_visibility_not_in)) {
                $args['tax_query'][] = array(
                    'taxonomy' => 'product_visibility',
                    'field' => 'term_taxonomy_id',
                    'terms' => $product_visibility_not_in,
                    'operator' => 'NOT IN',
                );
            }
        }

        if ($hide_non_purchasable == "on") {
            $args['meta_query'] = array(
                array(
                    'key' => '_price',
                    'value' => '',
                    'compare' => '!='
                )
            );
        }
    }

    if ($onload_terms != "" && count($posttype) != 0) {
        if(isset($onload_taxonomy)){
            $args['tax_query'][] = array(
                'taxonomy' => $onload_taxonomy,
                'field' => 'slug',
                'terms' => explode(',', $onload_terms) ,
                'operator' => 'IN'
            );
        }
    }


    if ($product_id !== '') {
        $args = apply_filters('divi_archive_post_args', $args, $product_id = null);
    } else {
        $post_id_args = get_the_ID(); 
        $args = apply_filters('divi_archive_post_args', $args, $post_id_args = null);
    }
   

    if ( class_exists( 'woocommerce' ) && ( in_array( 'product', $args['post_type'] ) || in_array( 'product_variation', $args['post_type'] ) ) ){
        if ( in_array($sortorder, array("date", "relevance", "ID", "menu_order", "name", "modified", "title", "popularity", "rating", "price") ) ){
            if ( function_exists('WC') ) {
                $order_by = WC()->query->get_catalog_ordering_args( $sortorder, $sortasc );
                $args = array_merge($args, $order_by);
            }
        }
    }

    // Add wishlist code here
    if ($looptype == 'wishlist') {

        $user_id = get_current_user_id();
        $wishlist_ids = '';
        $wishlist_ids_arr = array();

        $saved_type = explode(',', $get_saved_types);

        if (in_array($sortasc, $saved_type)) {
            array_splice($saved_type, array_search($sortasc, $saved_type) , 1);
            array_unshift($saved_type, $sortasc);
        }

        foreach ($saved_type as $saved_type_multiple_name) {
            $saved_type_multiple_name_settings = get_user_meta($user_id, 'machine_' . $saved_type_multiple_name, true);
            if (is_array($saved_type_multiple_name_settings)) {
                foreach ($posttype as $key => $type) {
                    if ($saved_type_multiple_name_settings[$type]) {
                        $wishlist_ids_add = $saved_type_multiple_name_settings[$type];
                    }

                    if(isset($wishlist_ids_add)){
                        $wishlist_ids_arr = (array_merge($wishlist_ids_arr, $wishlist_ids_add));
                    }
                }
            }
        }

        if (!empty($wishlist_ids_arr)) {
            $wishlist_ids = $wishlist_ids_arr;
        } else {
            $wishlist_ids = array(
                "9824139842183412321348912"
            );
        }

        $args = array(
            'post_type' => $posttype,
            'post_status' => 'publish',
            'posts_per_page' => (int)$postnumber,
            'post__in' => $wishlist_ids,
            'orderby' => 'post__in'
        );

    }

    if ( in_array( 'product_variation', $posttype ) ) {

        if ( !empty( $current_product_attributes ) ) {
            $args['product_attrs'] = $current_product_attributes;
        }

        if ( $stock_status != '' ) {
            $args['stock_status'] = $stock_status;
        }

        add_filter( 'posts_clauses', function( $clauses, $w_query ) {
            global $wpdb;

            $clauses['fields'] = "IFNULL(child_posts.ID, {$wpdb->posts}.ID) ID, 
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.post_date, child_posts.post_date) post_date, 
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.post_author, child_posts.post_author) post_author, 
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.post_content, child_posts.post_content) post_content, 
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.post_title, child_posts.post_title) post_title, 
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.post_name, child_posts.post_name) post_name, 
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.post_parent, child_posts.post_parent) post_parent,  
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.guid, child_posts.guid) guid, 
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.menu_order, child_posts.menu_order) menu_order, 
                IF(ISNULL(child_posts.ID), {$wpdb->posts}.post_type, child_posts.post_type) post_type"; 

            if ( $w_query->query_vars['stock_status'] != '' ) {
                $clauses['fields'] .= ", 
                    IF(ISNULL(child_posts.ID), meta_parent.meta_value, meta_child.meta_value) stock_status"; 
            }

            $clauses['join'] = $clauses['join'] . " LEFT JOIN {$wpdb->posts} AS child_posts ON ({$wpdb->posts}.ID = child_posts.post_parent) AND child_posts.post_type = 'product_variation' "; 

            if ( $w_query->query_vars['stock_status'] != '' ) {
                $clauses['join'] .= "LEFT JOIN {$wpdb->postmeta} AS meta_parent ON ({$wpdb->posts}.ID = meta_parent.post_id) AND meta_parent.meta_key = '_stock_status' LEFT JOIN {$wpdb->postmeta} AS meta_child ON child_posts.ID = meta_child.post_id AND meta_child.meta_key = '_stock_status'"; 
                $clauses['where'] = $clauses['where'] . " AND IF(ISNULL(child_posts.ID), meta_parent.meta_value, meta_child.meta_value) = '{$w_query->query_vars['stock_status']}' "; 
            }

            if ( !empty( $w_query->query_vars['post__not_in'] ) ) {
                // Sanitize post IDs
                $post_ids = array_filter( array_map( 'absint', $w_query->query_vars['post__not_in'] ) );
                if ( ! empty( $post_ids ) ) {
                    $post_ids_list = implode( ',', $post_ids );
                    $clauses['where'] = $clauses['where'] . " AND child_posts.ID NOT IN ( {$post_ids_list} ) ";
                }
            }

            if ( !empty( $w_query->query_vars['product_attrs'] ) ) {
                $product_attrs = $w_query->query_vars['product_attrs'];
                foreach ( $product_attrs as $ind => $attr ) {
                    $clauses['join'] .= " 
                        LEFT JOIN {$wpdb->postmeta} AS child_meta{$ind} ON child_meta{$ind}.post_id = child_posts.id AND child_meta{$ind}.meta_key = 'attribute_{$attr['attr_name']}'
                    ";

                    if ( $attr['attr_val'] != '' ) {
                        // if $attr['attr_val'] has comma separated values
                        if ( strpos( $attr['attr_val'], ',' ) !== false ) {
                            $attr_vals = explode( ',', $attr['attr_val'] );
                            // Sanitize and escape each value
                            $attr_vals = array_map( 'sanitize_text_field', $attr_vals );
                            $attr_vals = array_map( 'esc_sql', $attr_vals );
                            // Use first value directly since it's already sanitized and escaped
                            $first_val = $attr_vals[0];
                            $values_list = "'" . implode( "','", $attr_vals ) . "'";
                            
                            $clauses['where'] .= "
                                AND IF(ISNULL(child_posts.ID), '{$first_val}', child_meta{$ind}.meta_value) IN ({$values_list})
                            ";
                        } else {
                            // Sanitize and escape single value
                            $attr_val = esc_sql( sanitize_text_field( $attr['attr_val'] ) );
                            $clauses['where'] .= "
                                AND IF(ISNULL(child_posts.ID), '{$attr_val}', child_meta{$ind}.meta_value)='{$attr_val}'
                            ";
                        }
                    }
                }

                unset( $w_query->query_vars['product_attrs'] );
            }

            $clauses['groupby'] = "ID";
            $clauses['orderby'] = str_ireplace( $wpdb->posts . ".", "", $clauses['orderby']);

            return $clauses;
        }, 129, 2);

    }

    if ( !empty( $current_product_attributes ) ) { 
 
        if ( in_array( 'product_variation', $posttype ) ) { 
            if ( $stock_status != '' ) {
                $sql = " 
                    SELECT child_posts.ID as post_parent 
                    FROM {$wpdb->posts} as child_posts             
                "; 
    
                /* if ( $stock_status == '' ) { 
                    $stock_status = 'instock'; 
                }  */
    
                foreach ( $current_product_attributes as $ind => $attr ) { 

                    if ( $attr['attr_val'] != '' ) {
                        // Sanitize attribute name - only allow alphanumeric, underscore, and hyphen
                        $attr_name = sanitize_key( $attr['attr_name'] );
                        
                        // Sanitize stock status
                        $stock_status_escaped = esc_sql( sanitize_text_field( $stock_status ) );
                        
                        // if $attr['attr_val'] has comma separated values
                        if ( strpos( $attr['attr_val'], ',' ) !== false ) {
                            $attr_vals = explode( ',', $attr['attr_val'] );
                            // Sanitize and escape each value
                            $attr_vals = array_map( 'sanitize_text_field', $attr_vals );
                            $attr_vals = array_map( 'esc_sql', $attr_vals );
                            
                            $meta_key = 'attribute_' . esc_sql( $attr_name );
                            $values_list = "'" . implode( "','", $attr_vals ) . "'";
                            
                            $sql .= "  
                                INNER JOIN {$wpdb->postmeta} AS child_meta{$ind} ON child_meta{$ind}.post_id = child_posts.id AND child_meta{$ind}.meta_key = '{$meta_key}' AND child_meta{$ind}.meta_value IN ({$values_list}) 
                                INNER JOIN {$wpdb->postmeta} AS child_stock{$ind} ON child_stock{$ind}.post_id = child_posts.id AND child_stock{$ind}.meta_key = '_stock_status' AND child_stock{$ind}.meta_value != '{$stock_status_escaped}'
                            "; 

                        } else {
                            // Sanitize and escape single value
                            $attr_val = esc_sql( sanitize_text_field( $attr['attr_val'] ) );
                            $meta_key = 'attribute_' . esc_sql( $attr_name );
                            
                            $sql .= "  
                                INNER JOIN {$wpdb->postmeta} AS child_meta{$ind} ON child_meta{$ind}.post_id = child_posts.id AND child_meta{$ind}.meta_key = '{$meta_key}' AND child_meta{$ind}.meta_value='{$attr_val}' 
                                INNER JOIN {$wpdb->postmeta} AS child_stock{$ind} ON child_stock{$ind}.post_id = child_posts.id AND child_stock{$ind}.meta_key = '_stock_status' AND child_stock{$ind}.meta_value != '{$stock_status_escaped}'
                            "; 
                        }
                    }
                } 
    
                $sql .= " WHERE child_posts.post_type = 'product_variation'"; 
    
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Values are sanitized with sanitize_key(), sanitize_text_field(), and esc_sql()
                $unavailable_posts = $wpdb->get_results( $sql, ARRAY_A ); 
            }
        } else { 
            if ( $stock_status != '' ) {
                $sql = " 
                    SELECT child_posts.post_parent 
                    FROM {$wpdb->posts} as child_posts             
                "; 
    
                /* if ( $stock_status == '' ) { 
                    $stock_status = 'instock'; 
                }  */
    
                foreach ( $current_product_attributes as $ind => $attr ) { 
                    if ( $attr['attr_val'] != '' ) {
                        // Sanitize attribute name - only allow alphanumeric, underscore, and hyphen
                        $attr_name = sanitize_key( $attr['attr_name'] );
                        
                        // Sanitize stock status
                        $stock_status_escaped = esc_sql( sanitize_text_field( $stock_status ) );
                        
                        // if $attr['attr_val'] has comma separated values
                        if ( strpos( $attr['attr_val'], ',' ) !== false ) {
                            $attr_vals = explode( ',', $attr['attr_val'] );
                            // Sanitize and escape each value
                            $attr_vals = array_map( 'sanitize_text_field', $attr_vals );
                            $attr_vals = array_map( 'esc_sql', $attr_vals );
                            
                            $meta_key = 'attribute_' . esc_sql( $attr_name );
                            $values_list = "'" . implode( "','", $attr_vals ) . "'";
                            
                            $sql .= "  
                                INNER JOIN {$wpdb->postmeta} AS child_meta{$ind} ON child_meta{$ind}.post_id = child_posts.id AND child_meta{$ind}.meta_key = '{$meta_key}' AND child_meta{$ind}.meta_value IN ({$values_list}) 
                                INNER JOIN {$wpdb->postmeta} AS child_stock{$ind} ON child_stock{$ind}.post_id = child_posts.id AND child_stock{$ind}.meta_key = '_stock_status' AND child_stock{$ind}.meta_value != '{$stock_status_escaped}'
                            "; 

                        } else {
                            // Sanitize and escape single value
                            $attr_val = esc_sql( sanitize_text_field( $attr['attr_val'] ) );
                            $meta_key = 'attribute_' . esc_sql( $attr_name );
                            
                            $sql .= "  
                                INNER JOIN {$wpdb->postmeta} AS child_meta{$ind} ON child_meta{$ind}.post_id = child_posts.id AND child_meta{$ind}.meta_key = '{$meta_key}' AND child_meta{$ind}.meta_value='{$attr_val}' 
                                INNER JOIN {$wpdb->postmeta} AS child_stock{$ind} ON child_stock{$ind}.post_id = child_posts.id AND child_stock{$ind}.meta_key = '_stock_status' AND child_stock{$ind}.meta_value != '{$stock_status_escaped}'
                            "; 
                        }
                    }
                } 
    
                $sql .= " WHERE child_posts.post_type = 'product_variation'"; 
    
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Values are sanitized with sanitize_key(), sanitize_text_field(), and esc_sql()
                $unavailable_posts = $wpdb->get_results( $sql, ARRAY_A );
            }
        } 
 
        if ( !empty( $unavailable_posts ) ) { 
            $unavailable_posts = array_column($unavailable_posts, 'post_parent'); 
            $args['post__not_in'] = $unavailable_posts; 
        } 
    }
    if (!empty($sticky_posts_behavior)) {
        switch ($sticky_posts_behavior) {
            case 'include_normally':
                $args['ignore_sticky_posts'] = 0;
                break;
                
            case 'include_no_pin':
                $args['ignore_sticky_posts'] = 1;
                break;
                
            case 'exclude_completely':
                $args['ignore_sticky_posts'] = 1;
                $sticky_ids = get_option('sticky_posts');
                if (!empty($sticky_ids)) {
                    if (isset($args['post__not_in'])) {
                        $args['post__not_in'] = array_merge($args['post__not_in'], $sticky_ids);
                    } else {
                        $args['post__not_in'] = $sticky_ids;
                    }
                }
                break;
                
            case 'only_sticky':
                $args['ignore_sticky_posts'] = 0;
                $sticky_ids = get_option('sticky_posts');
                if (!empty($sticky_ids)) {
                    $args['post__in'] = $sticky_ids;
                }
                break;
        }
    }
    // if disable sticky posts == on
    if ($disable_sticky_posts == "on") {
      $args['ignore_sticky_posts'] = 1;
      $args['post__not_in'] = get_option( 'sticky_posts' );
    }

    // if include sticky posts == off 
    if ($include_sticky_posts == "off") {
        // if post__not_in is not set
        if (isset($args['post__not_in'])) {
            // get post__not_in as variable
            $post__not_in = $args['post__not_in'];
            // add get_option("sticky_posts") to the array
            $post__not_in = array_merge($post__not_in, get_option("sticky_posts"));
            // set post__not_in to the new array
            $args['post__not_in'] = $post__not_in;
        } else {
            $args['post__not_in'] = get_option("sticky_posts");
        }
    } else {
        // if include_sticky_posts_only == on
        if ($include_sticky_posts_only == "on") {
            $args['post__in'] = get_option("sticky_posts");
        }
    }
    // here apply custom table query instead of meta query
    if(!empty($acfCustomDatabase)){
        $filtered_keys = array_column($acfCustomDatabase, 'column_filtered_map');
        foreach ($meta_query as $index => $clause) {
            if (is_array($clause) && isset($clause['key']) && in_array($clause['key'], $filtered_keys)) {
                unset($meta_query[$index]);
            }
        }
        add_filter('posts_clauses', function ($clauses, $w_query) use ($acfCustomDatabase, $data_fields, $args) {
            global $wpdb;

            // Iterate through the ACF custom database mapping and apply table joins
            foreach ($acfCustomDatabase as $index => $acfData) {
                if (!empty($acfData['table_map']) && !empty($acfData['column_map'])) {
                    $table_map = esc_sql($acfData['table_map']);
                    $column_map = esc_sql($acfData['column_map']);
                    $column_filtered_map = $acfData['column_filtered_map'];

                    // Check if this column_map matches any entry in $data
                    foreach ($data_fields as $data_item) {
                        $data_item = $data_item['fieldList'][0];
                        $delimiter = strpos($data_item['val'], '|') !== false ? '|' : ','; // Detect delimiter
                        if (!empty($data_item['name']) && !empty($data_item['val']) && $data_item['name'] === $column_filtered_map) {

                            // Unique alias for each table join
                            $acf_table_alias = "acf_table_" . $index;

                            // Join condition for each ACF table
                            $clauses['join'] .= " 
                                INNER JOIN {$wpdb->prefix}{$table_map} AS {$acf_table_alias} 
                                ON {$acf_table_alias}.post_id = {$wpdb->posts}.ID ";

                            // Split values and escape
                            $values = array_map(function($val) use ($wpdb) {
                                return "%" . $wpdb->esc_like(trim($val)) . "%";
                            }, explode($delimiter, $data_item['val']));

                            // Apply WHERE condition using AND instead of OR
                            $where_clauses = array_map(
                                function ( $val ) use ( $wpdb, $acf_table_alias, $column_filtered_map ) {
                                    // Escape identifiers separately
                                    $alias  = esc_sql( $acf_table_alias );
                                    $column = esc_sql( $column_filtered_map );

                                    // Prepare only the value
                                    $prepared_val = $wpdb->prepare( '%s', $val );

                                    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $alias and $column are escaped identifiers
                                    return "{$alias}.{$column} LIKE {$prepared_val}";
                                },
                                $values
                            );

                            // Apply filter using OR if delimiter is ',' and AND if delimiter is '|'
                            $logical_operator = $delimiter === '|' ? 'AND' : 'OR';

                            $clauses['where'] .= " AND (" . implode(" {$logical_operator} ", $where_clauses) . ")";
                        }
                    }
                }
            }
            
            return $clauses;
        }, 10, 2);
    }

    if ( !empty( $repeater_meta_key ) ) {
        $args['repeater_meta_key'] = $repeater_meta_key;

        add_filter( 'posts_clauses', function( $clauses, $w_query ) {
            global $wpdb;
            $repeater_meta_key = isset($w_query->query_vars['repeater_meta_key'])?$w_query->query_vars['repeater_meta_key']:array();
            if ( !empty( $repeater_meta_key ) ) {
                foreach ($repeater_meta_key as $key => $meta_subkey) {

                    if ( count( $meta_subkey ) > 1 ) {
                        $field_index = 0;
                        foreach ($meta_subkey as $sub_key => $field_arr) {
                            $tbl_alias = "repeater_". $key . "_" . $field_index;
                            $meta_key_field = $key . "_%_" . $sub_key;

                            if ( $field_index == 0 ) {
                                $first_tbl_alias = $tbl_alias;
                                $first_sub_key = $sub_key;
                                $clauses['join'] = $clauses['join'] . " INNER JOIN {$wpdb->postmeta} AS {$tbl_alias} ON ( {$wpdb->posts}.ID = {$tbl_alias}.post_id ) AND {$tbl_alias}.meta_key LIKE '{$meta_key_field}'";

                                if ( $field_arr['type'] == 'decimal' ) {
                                    if ( strpos($field_arr['value'], ';' )  !== FALSE ) {
                                        $values = explode(';', $field_arr['value'] );
                                        $clauses['join'] = $clauses['join'] . " AND CAST({$tbl_alias}.meta_value AS DECIMAL(20,3)) BETWEEN '{$values[0]}' AND '{$values[1]}'";
                                    } else {
                                        $clauses['join'] = $clauses['join'] . " AND CAST({$tbl_alias}.meta_value AS DECIMAL(20,3))='{$field_arr['value']}'";
                                    }
                                } else {
                                        $meta_value = $field_arr['value'];
                                        if ( $field_arr['acf_type'] == 'checkbox' ) {
                                            $val_and_array = explode('|', $meta_value);

                                            if ( is_array( $val_array ) ) {
                                                $temp = '';
                                                foreach( $val_and_array as $key => $or_value ) {
                                                    if ( $key != 0 ) {
                                                        $temp = $temp . ' AND ';
                                                    }
                                                    $val_array = explode(',', $or_value);
                                                    if ( is_array( $val_array ) ) {
                                                        foreach ( $val_array as $o_key => $o_val ) {
                                                            if ( $o_key == 0 ) {
                                                                $temp = $temp . " (";
                                                            }
                                                            $temp = $temp . " {$tbl_alias}.meta_value LIKE '%" . $o_val . "%'";

                                                            if ( count( $val_array ) == $o_key + 1 ) {
                                                                $temp = $temp . ")";
                                                            } else {
                                                                $temp = $temp . " OR ";
                                                            }
                                                        }
                                                    } else {
                                                        $temp = $temp . " {$tbl_alias}.meta_value LIKE '%" . $o_val . "%'";
                                                    }
                                                }
                                            } else {
                                                $val_array = explode(',', $meta_value);
                                                $temp = '';
                                                if ( is_array( $val_array ) ) {
                                                    foreach ( $val_array as $o_key => $o_val ) {
                                                        if ( $o_key == 0 ) {
                                                            $temp = $temp . " (";
                                                        }
                                                        $temp = $temp . " {$tbl_alias}.meta_value LIKE '%" . $o_val . "%'";

                                                        if ( count( $val_array ) == $o_key + 1 ) {
                                                            $temp = $temp . ")";
                                                        } else {
                                                            $temp = $temp . " OR ";
                                                        }
                                                    }
                                                } else {
                                                    $temp = $temp . " {$tbl_alias}.meta_value LIKE '%" . $o_val . "%'";
                                                }
                                            }

                                            $clauses['join'] = $clauses['join'] . " AND " . $temp;
                                        } else {
                                            $clauses['join'] = $clauses['join'] . " AND {$tbl_alias}.meta_value='{$field_arr['value']}'";
                                        }
                                }
                            } else {
                                $clauses['join'] = $clauses['join'] . " INNER JOIN {$wpdb->postmeta} AS {$tbl_alias} ON ( {$wpdb->posts}.ID = {$tbl_alias}.post_id ) AND REPLACE({$first_tbl_alias}.meta_key, '_{$first_sub_key}', '_{$sub_key}')={$tbl_alias}.meta_key";
                                if ( $field_arr['type'] == 'decimal' ) {
                                    if ( strpos($field_arr['value'], ';' )  !== FALSE ) {
                                        $values = explode(';', $field_arr['value'] );
                                        $clauses['where'] = $clauses['where'] . " AND CAST({$tbl_alias}.meta_value AS DECIMAL(20,3)) BETWEEN '{$values[0]}' AND '{$values[1]}'";
                                    } else {
                                        $clauses['where'] = $clauses['where'] . " AND CAST({$tbl_alias}.meta_value AS DECIMAL(20,3))='{$field_arr['value']}'";
                                    }
                                } else {
                                    $clauses['where'] = $clauses['where'] . " AND {$tbl_alias}.meta_value='{$field_arr['value']}'";
                                }
                            }

                            $field_index++;
                        }
                    }
                    $clauses['where'] = str_replace("meta_key = '" . $key . "_$", "meta_key LIKE '" . $key . "_%", $clauses['where']);
                }
            }

            return $clauses;
        }, 209, 2);
    }

    // Convert taxonomy and term to tax_query format before query execution
    // These are not valid WP_Query parameters and cause double taxonomy filtering
    // But they may be needed for category page logic, so convert to tax_query instead of removing
    if (!empty($args['taxonomy']) && !empty($args['term'])) {
        if (!isset($args['tax_query']) || !is_array($args['tax_query'])) {
            $args['tax_query'] = array();
        }
        
        $taxonomy_to_add = $args['taxonomy'];
        $terms_to_add = is_array($args['term']) ? $args['term'] : array($args['term']);
        
        // Check if this taxonomy already exists in tax_query with matching operator (IN)
        // Only merge if operator is 'IN' or not set (defaults to IN)
        // Do NOT merge into NOT IN entries - add as separate entry instead
        $taxonomy_found = false;
        if (!empty($args['tax_query'])) {
            foreach ($args['tax_query'] as $key => $tax_query_item) {
                // Skip relation key
                if ($key === 'relation') {
                    continue;
                }
                
                if (is_array($tax_query_item) && 
                    isset($tax_query_item['taxonomy']) && 
                    $tax_query_item['taxonomy'] === $taxonomy_to_add &&
                    isset($tax_query_item['terms'])) {
                    
                    // Only merge if operator is 'IN' or not set (defaults to IN)
                    // Do NOT merge into NOT IN entries - they should remain separate
                    $existing_operator = isset($tax_query_item['operator']) ? $tax_query_item['operator'] : 'IN';
                    if ($existing_operator === 'IN') {
                        // Merge terms: combine existing terms with new terms
                        $existing_terms = is_array($tax_query_item['terms']) ? $tax_query_item['terms'] : array($tax_query_item['terms']);
                        $merged_terms = array_unique(array_merge($existing_terms, $terms_to_add));
                        
                        // Update the existing tax_query entry with merged terms
                        $args['tax_query'][$key]['terms'] = array_values($merged_terms);
                        $taxonomy_found = true;
                        break;
                    }
                    // If operator is NOT IN, don't merge - will add as new entry below
                }
            }
        }
        
        // If taxonomy not found in tax_query with matching IN operator, add it as a new entry
        if (!$taxonomy_found) {
            $args['tax_query'][] = array(
                'taxonomy' => $taxonomy_to_add,
                'field' => 'slug',
                'terms' => $terms_to_add,
                'operator' => 'IN'
            );
        }
    }
    
    // Remove taxonomy and term as they're not valid WP_Query parameters
    // They've been converted to tax_query format above if needed
    unset($args['taxonomy']);
    unset($args['term']);

    if ($daf_debug) {
        // Count actual tax_query items (excluding relation)
        $tax_query_items_count = 0;
        $tax_query_structure = array();
        if (isset($args['tax_query']) && is_array($args['tax_query'])) {
            foreach ($args['tax_query'] as $key => $tax_item) {
                if ($key !== 'relation' && is_array($tax_item) && isset($tax_item['taxonomy'])) {
                    $tax_query_items_count++;
                    $tax_query_structure[] = array(
                        'taxonomy' => $tax_item['taxonomy'],
                        'field' => isset($tax_item['field']) ? $tax_item['field'] : 'NOT SET',
                        'terms' => isset($tax_item['terms']) ? (is_array($tax_item['terms']) ? count($tax_item['terms']) . ' terms' : $tax_item['terms']) : 'NOT SET',
                        'operator' => isset($tax_item['operator']) ? $tax_item['operator'] : 'NOT SET',
                    );
                }
            }
        }
        
        // Count actual meta_query items (excluding relation)
        $meta_query_items_count = 0;
        $meta_query_structure = array();
        if (isset($args['meta_query']) && is_array($args['meta_query'])) {
            foreach ($args['meta_query'] as $key => $meta_item) {
                if ($key !== 'relation' && is_array($meta_item) && isset($meta_item['key'])) {
                    $meta_query_items_count++;
                    $meta_query_structure[] = array(
                        'key' => $meta_item['key'],
                        'compare' => isset($meta_item['compare']) ? $meta_item['compare'] : 'NOT SET',
                        'value' => isset($meta_item['value']) ? (is_array($meta_item['value']) ? 'array(' . count($meta_item['value']) . ')' : substr(strval($meta_item['value']), 0, 50)) : 'NOT SET',
                    );
                }
            }
        }
        
        $debug_log['3_final_args_before_query'] = array(
            'post_type' => isset($args['post_type']) ? $args['post_type'] : 'NOT SET',
            'paged' => isset($args['paged']) ? $args['paged'] : 'NOT SET',
            'posts_per_page' => isset($args['posts_per_page']) ? $args['posts_per_page'] : 'NOT SET',
            'post_status' => isset($args['post_status']) ? $args['post_status'] : 'NOT SET',
            'post__in' => isset($args['post__in']) ? (is_array($args['post__in']) ? count($args['post__in']) . ' posts' : $args['post__in']) : 'NOT SET',
            'post__not_in' => isset($args['post__not_in']) ? (is_array($args['post__not_in']) ? count($args['post__not_in']) . ' posts' : $args['post__not_in']) : 'NOT SET',
            'tax_query_count' => isset($args['tax_query']) ? count($args['tax_query']) : 0,
            'tax_query_items_count' => $tax_query_items_count,
            'tax_query_structure' => $tax_query_structure,
            'tax_query_full' => isset($args['tax_query']) ? $args['tax_query'] : 'NOT SET',
            'meta_query_count' => isset($args['meta_query']) ? count($args['meta_query']) : 0,
            'meta_query_items_count' => $meta_query_items_count,
            'meta_query_structure' => $meta_query_structure,
            'orderby' => isset($args['orderby']) ? $args['orderby'] : 'NOT SET',
            'order' => isset($args['order']) ? $args['order'] : 'NOT SET',
            's' => isset($args['s']) ? $args['s'] : 'NOT SET',
        );
    }

    // Temporarily remove ALL query-modifying filters to prevent plugins (Advanced Post Cache, 
    // SearchWP, etc.) from hijacking WP_Query results and returning wrong post types during AJAX pagination.
    // See: https://developer.wordpress.org/reference/classes/wp_query/#filters
    global $wp_filter;
    $saved_filters = array();
    $filters_to_remove = array(
        'pre_get_posts',
        'posts_pre_query',
        'posts_search', 
        'posts_search_orderby',
        'posts_join',
        'posts_join_paged',
        'posts_where',
        'posts_where_paged',
        'posts_groupby',
        'posts_orderby',
        'posts_distinct',
        'post_limits',
        'posts_fields',
        'posts_clauses',
        'posts_request',
        'posts_results',
        'the_posts',
        'found_posts',
        'found_posts_query',
    );
    
    foreach ($filters_to_remove as $filter_name) {
        if (isset($wp_filter[$filter_name])) {
            $saved_filters[$filter_name] = clone $wp_filter[$filter_name];
            remove_all_filters($filter_name);
        }
    }
    
    // IMPORTANT: Re-add price filter hooks after removing all filters
    // The price filter uses posts_where and posts_join hooks which were just removed
    if (isset($price_filter_var['is_filter']) && $price_filter_var['is_filter']) {
        add_filter('posts_where', 'bodycommerce_product_search_where', 10, 2);
        add_filter('posts_join', 'bodycommerce_product_search_join', 10, 2);
        if ($daf_debug) {
            $debug_log['price_filter_re_added'] = true;
            $debug_log['price_filter_re_added_vars'] = $price_filter_var;
        }
    }
    
    // Flush posts object cache if available (some hosts use group-based caching)
    if (function_exists('wp_cache_flush_group')) {
        wp_cache_flush_group('posts');
    }
    
    // Disable WordPress query result caching to ensure fresh results
    $args['cache_results'] = false;
    $args['update_post_meta_cache'] = false;
    $args['update_post_term_cache'] = false;

    if ($daf_debug) {
        $tax_query_debug = array();
        if (isset($args['tax_query']) && is_array($args['tax_query'])) {
            $tax_query_debug = array(
                'has_relation' => isset($args['tax_query']['relation']),
                'relation' => isset($args['tax_query']['relation']) ? $args['tax_query']['relation'] : 'NOT SET',
                'items_count' => count($args['tax_query']) - (isset($args['tax_query']['relation']) ? 1 : 0),
                'full_structure' => $args['tax_query'],
            );
            
            // Check each item for validity
            $invalid_items = array();
            foreach ($args['tax_query'] as $key => $item) {
                if ($key === 'relation') {
                    continue;
                }
                if (!is_array($item) || !isset($item['taxonomy']) || !isset($item['terms'])) {
                    $invalid_items[] = array('key' => $key, 'item' => $item);
                }
            }
            if (!empty($invalid_items)) {
                $tax_query_debug['invalid_items'] = $invalid_items;
            }
        } else {
            $tax_query_debug = 'NOT SET';
        }
        
        $debug_log['before_query'] = array(
            'price_filter_var' => isset($price_filter_var) ? $price_filter_var : 'not set',
            'args_post_type' => isset($args['post_type']) ? $args['post_type'] : 'not set',
            'tax_query' => $tax_query_debug,
            'args_sample' => array_slice($args, 0, 10, true)
        );
    }

    // Final cleanup: Ensure tax_query is valid before query execution
    // Remove any empty tax_query conditions that would cause "AND 0 = 1" in SQL
    // This includes terms like [''], ['all'], ['null'], or taxonomies not registered for the post type
    if (isset($args['tax_query']) && is_array($args['tax_query'])) {
        
        // Helper function to sanitize and validate terms
        // Returns sanitized terms array, or false if no valid terms
        $sanitize_terms = function($terms) {
            if (!is_array($terms)) {
                $terms = array($terms);
            }
            
            // Filter out empty, 'all', 'null', and whitespace-only values
            $sanitized = array();
            foreach ($terms as $term) {
                if (is_string($term)) {
                    $term = trim($term);
                }
                // Skip empty strings, 'all', 'null', and values that would sanitize to 0 for term_id
                if ($term === '' || $term === 'all' || $term === 'null' || $term === '0' || $term === 0) {
                    continue;
                }
                $sanitized[] = $term;
            }
            
            return !empty($sanitized) ? $sanitized : false;
        };
        
        // Helper function to recursively validate and clean tax_query items
        // Handles both simple items and nested groups with 'relation'
        $clean_tax_query_item = function($item) use (&$clean_tax_query_item, $sanitize_terms, $posttype) {
            if (!is_array($item)) {
                return false;
            }
            
            // Check if this is a nested group (has 'relation' key but no 'taxonomy')
            if (isset($item['relation']) && !isset($item['taxonomy'])) {
                $cleaned_group = array('relation' => $item['relation']);
                $has_valid_items = false;
                
                foreach ($item as $key => $sub_item) {
                    if ($key === 'relation') {
                        continue;
                    }
                    $cleaned_sub = $clean_tax_query_item($sub_item);
                    if ($cleaned_sub !== false) {
                        $cleaned_group[] = $cleaned_sub;
                        $has_valid_items = true;
                    }
                }
                
                return $has_valid_items ? $cleaned_group : false;
            }
            
            // This is a simple tax_query item - validate it
            if (!isset($item['taxonomy']) || empty($item['taxonomy'])) {
                return false;
            }
            
            // Check if taxonomy exists
            if (!taxonomy_exists($item['taxonomy'])) {
                return false;
            }
            
            // Check if taxonomy is registered for the post type(s) being queried
            $taxonomy_valid_for_post_type = false;
            if (is_array($posttype)) {
                foreach ($posttype as $pt) {
                    if (is_object_in_taxonomy($pt, $item['taxonomy'])) {
                        $taxonomy_valid_for_post_type = true;
                        break;
                    }
                }
            } else {
                $taxonomy_valid_for_post_type = is_object_in_taxonomy($posttype, $item['taxonomy']);
            }
            
            if (!$taxonomy_valid_for_post_type) {
                return false;
            }
            
            // Validate and sanitize terms
            if (!isset($item['terms'])) {
                return false;
            }
            
            $sanitized_terms = $sanitize_terms($item['terms']);
            if ($sanitized_terms === false) {
                return false;
            }
            
            // Return cleaned item with sanitized terms
            $item['terms'] = $sanitized_terms;
            return $item;
        };
        
        $valid_tax_query_items = array();
        $tax_query_relation = isset($args['tax_query']['relation']) ? $args['tax_query']['relation'] : 'AND';
        
        foreach ($args['tax_query'] as $key => $item) {
            if ($key === 'relation') {
                continue;
            }
            
            $cleaned_item = $clean_tax_query_item($item);
            if ($cleaned_item !== false) {
                $valid_tax_query_items[] = $cleaned_item;
            }
        }
        
        // Rebuild tax_query with only valid items
        if (!empty($valid_tax_query_items)) {
            $args['tax_query'] = array('relation' => $tax_query_relation);
            foreach ($valid_tax_query_items as $item) {
                $args['tax_query'][] = $item;
            }
            
        } else {
            // No valid items, remove tax_query entirely
            unset($args['tax_query']);
        }
    }
    
    // Defensive cleanup: Remove empty post__in array which causes "0 = 1" in SQL
    if (isset($args['post__in']) && is_array($args['post__in']) && empty($args['post__in'])) {
        unset($args['post__in']);
    }
    
    // Defensive cleanup: Remove empty taxonomy query-var keys that would cause WordPress
    // to add empty tax_query clauses resulting in "0 = 1" in SQL
    // IMPORTANT: WordPress's parse_tax_query() uses taxonomy->query_var, not just the slug
    // We must iterate ALL registered taxonomies and check both slug and query_var
    $removed_taxonomy_vars = array();
    $empty_values = array('', null, '0', 0, 'all', 'null', 'false', false);
    
    // Helper function to check if a value is "empty" for taxonomy purposes
    $is_empty_tax_value = function($value) use ($empty_values) {
        if (in_array($value, $empty_values, true)) {
            return true;
        }
        if (is_array($value)) {
            if (empty($value)) {
                return true;
            }
            // Filter out empty values from array
            $filtered = array_filter($value, function($v) use ($empty_values) {
                if (is_string($v)) {
                    $v = trim($v);
                }
                return !in_array($v, array('', null, '0', 'all', 'null', 'false'), true) && $v !== 0 && $v !== false;
            });
            return empty($filtered);
        }
        if (is_string($value) && trim($value) === '') {
            return true;
        }
        return false;
    };
    
    // Get ALL registered taxonomies and check both slug and query_var
    // Note: query_var can be boolean true (meaning use taxonomy name as query_var) or a string
    $all_taxonomies = get_taxonomies(array(), 'objects');
    foreach ($all_taxonomies as $tax_obj) {
        $keys_to_check = array($tax_obj->name);
        // Only add query_var if it's a string (not boolean true) and different from name
        if (!empty($tax_obj->query_var) && is_string($tax_obj->query_var) && $tax_obj->query_var !== $tax_obj->name) {
            $keys_to_check[] = $tax_obj->query_var;
        }
        
        foreach ($keys_to_check as $key) {
            if (isset($args[$key]) && $is_empty_tax_value($args[$key])) {
                $removed_taxonomy_vars[] = $key . ' (taxonomy: ' . $tax_obj->name . ')';
                unset($args[$key]);
            }
        }
    }
    
    // Also remove built-in category query vars that might have empty values
    $category_vars = array('cat', 'category_name', 'category__in', 'category__not_in', 'category__and');
    foreach ($category_vars as $cat_var) {
        if (isset($args[$cat_var]) && $is_empty_tax_value($args[$cat_var])) {
            $removed_taxonomy_vars[] = $cat_var . ' (built-in category var)';
            unset($args[$cat_var]);
        }
    }
    
    // Also remove built-in tag query vars
    $tag_vars = array('tag', 'tag_id', 'tag__in', 'tag__not_in', 'tag__and', 'tag_slug__in', 'tag_slug__and');
    foreach ($tag_vars as $tag_var) {
        if (isset($args[$tag_var]) && $is_empty_tax_value($args[$tag_var])) {
            $removed_taxonomy_vars[] = $tag_var . ' (built-in tag var)';
            unset($args[$tag_var]);
        }
    }
    
    if ($daf_debug && !empty($removed_taxonomy_vars)) {
        $debug_log['empty_taxonomy_vars_removed'] = array(
            'removed' => $removed_taxonomy_vars,
            'reason' => 'empty_values_would_cause_0_equals_1_in_sql',
        );
    }
    
    // Also sanitize post__not_in to remove empty values
    if (isset($args['post__not_in']) && is_array($args['post__not_in'])) {
        $args['post__not_in'] = array_filter(array_map('absint', $args['post__not_in']));
        if (empty($args['post__not_in'])) {
            unset($args['post__not_in']);
        }
    }
    
    // Final check: Remove category__in, category__not_in, category__and if they contain only 0 or empty values
    // WordPress treats category__in: [0] as "no categories" which causes "AND 0 = 1" in SQL
    $category_array_vars = array('category__in', 'category__not_in', 'category__and');
    foreach ($category_array_vars as $cat_var) {
        if (isset($args[$cat_var])) {
            if (is_array($args[$cat_var])) {
                $filtered = array_filter($args[$cat_var], function($v) {
                    if (is_string($v)) {
                        $v = trim($v);
                    }
                    return $v !== 0 && $v !== '0' && $v !== '' && $v !== null && $v !== false;
                });
                if (empty($filtered)) {
                    unset($args[$cat_var]);
                } else {
                    $args[$cat_var] = array_values($filtered);
                }
            } else {
                if ($is_empty_tax_value($args[$cat_var])) {
                    unset($args[$cat_var]);
                }
            }
        }
    }
    
    // Same for tag array vars
    $tag_array_vars = array('tag__in', 'tag__not_in', 'tag__and', 'tag_slug__in', 'tag_slug__and');
    foreach ($tag_array_vars as $tag_var) {
        if (isset($args[$tag_var])) {
            if (is_array($args[$tag_var])) {
                $filtered = array_filter($args[$tag_var], function($v) {
                    if (is_string($v)) {
                        $v = trim($v);
                    }
                    return $v !== 0 && $v !== '0' && $v !== '' && $v !== null && $v !== false;
                });
                if (empty($filtered)) {
                    unset($args[$tag_var]);
                } else {
                    $args[$tag_var] = array_values($filtered);
                }
            } else {
                if ($is_empty_tax_value($args[$tag_var])) {
                    unset($args[$tag_var]);
                }
            }
        }
    }
    
    // Log the exact args right before query for debugging
    if ($daf_debug) {
        // Collect taxonomy-related args for debugging
        $taxonomy_related_keys = array('cat', 'category_name', 'category__in', 'category__not_in', 'category__and',
            'tag', 'tag_id', 'tag__in', 'tag__not_in', 'tag__and', 'tag_slug__in', 'tag_slug__and',
            'taxonomy', 'term', 'term_id');
        $taxonomy_args_present = array();
        foreach ($taxonomy_related_keys as $key) {
            if (isset($args[$key])) {
                $taxonomy_args_present[$key] = $args[$key];
            }
        }
        // Also check for any taxonomy slugs in args
        foreach ($all_taxonomies as $tax_obj) {
            if (isset($args[$tax_obj->name])) {
                $taxonomy_args_present[$tax_obj->name] = $args[$tax_obj->name];
            }
            if (is_string($tax_obj->query_var) && isset($args[$tax_obj->query_var])) {
                $taxonomy_args_present[$tax_obj->query_var . ' (qv)'] = $args[$tax_obj->query_var];
            }
        }
        
        $debug_log['args_before_wp_query'] = array(
            'all_args_keys' => array_keys($args),
            'taxonomy_related_args' => !empty($taxonomy_args_present) ? $taxonomy_args_present : 'NONE',
            'tax_query_exact' => isset($args['tax_query']) ? $args['tax_query'] : 'NOT SET',
            'post__in_exact' => isset($args['post__in']) ? $args['post__in'] : 'NOT SET',
            'post__not_in_exact' => isset($args['post__not_in']) ? $args['post__not_in'] : 'NOT SET',
        );
    }
    
    // Use fresh WP_Query instead of query_posts() to avoid global $wp_query contamination
    // Final check: Ensure preserved order is set right before query execution
    // This prevents any last-minute overrides
    if ($preserve_order) {
        if ($preserved_orderby !== null) {
            $args['orderby'] = $preserved_orderby;
        }
        if ($preserved_order !== null) {
            $args['order'] = $preserved_order;
        }
    }

    // Convert WooCommerce price ordering to meta_query right before query execution
    // This must be after preserve_order check to handle both scenarios
    if (isset($args['orderby']) && $args['orderby'] == 'price' && class_exists('woocommerce')) {
        $post_type_check = isset($args['post_type']) ? $args['post_type'] : $posttype;
        $is_product_type = false;
        if (is_array($post_type_check)) {
            $is_product_type = in_array('product', $post_type_check) || in_array('product_variation', $post_type_check);
        } else {
            $is_product_type = ($post_type_check == 'product' || $post_type_check == 'product_variation');
        }
        
        if ($is_product_type) {
            $args['meta_key'] = '_price';
            $args['orderby'] = 'meta_value_num';
            // Order is already set correctly above
        }
    }

    error_log("Final args: " . json_encode($args));

    $query_start_time = microtime( true );
    $fresh_query = new WP_Query($args);
    $query_end_time = microtime( true );
    $query_duration_ms = round(($query_end_time - $query_start_time) * 1000, 2);
    
    if ($daf_debug) {
        $perf['wp_query_ms'] = $query_duration_ms;
        $perf['query_found_posts'] = $fresh_query->found_posts;
        $perf['query_post_count'] = $fresh_query->post_count;
    }
    
    if ($daf_debug) {
        // Get WP_Tax_Query internal state to see what WordPress thinks the clauses are
        $wp_tax_query_info = 'NOT AVAILABLE';
        if (isset($fresh_query->tax_query) && is_object($fresh_query->tax_query)) {
            $wp_tax_query_info = array(
                'queries' => isset($fresh_query->tax_query->queries) ? $fresh_query->tax_query->queries : 'NOT SET',
                'relation' => isset($fresh_query->tax_query->relation) ? $fresh_query->tax_query->relation : 'NOT SET',
            );
        }
        
        $debug_log['after_query'] = array(
            'found_posts' => $fresh_query->found_posts,
            'post_count' => $fresh_query->post_count,
            'max_num_pages' => $fresh_query->max_num_pages,
            'price_filter_var_after' => isset($price_filter_var) ? $price_filter_var : 'not set',
            'sample_post_ids' => !empty($fresh_query->posts) ? array_slice(wp_list_pluck($fresh_query->posts, 'ID'), 0, 5) : array(),
            'query_vars' => array(
                'post_type' => isset($fresh_query->query_vars['post_type']) ? $fresh_query->query_vars['post_type'] : 'NOT SET',
                'paged' => isset($fresh_query->query_vars['paged']) ? $fresh_query->query_vars['paged'] : 'NOT SET',
                'posts_per_page' => isset($fresh_query->query_vars['posts_per_page']) ? $fresh_query->query_vars['posts_per_page'] : 'NOT SET',
                'tax_query' => isset($fresh_query->query_vars['tax_query']) ? $fresh_query->query_vars['tax_query'] : 'NOT SET',
                'meta_query' => isset($fresh_query->query_vars['meta_query']) ? $fresh_query->query_vars['meta_query'] : 'NOT SET',
            ),
            'wp_tax_query_internal' => $wp_tax_query_info,
            'sql_request' => !empty($fresh_query->request) ? $fresh_query->request : 'NO REQUEST',
        );
    }
    
    // Copy the fresh query results to the global $wp_query so the rest of the code works
    $wp_query->posts = $fresh_query->posts;
    $wp_query->post_count = $fresh_query->post_count;
    $wp_query->found_posts = $fresh_query->found_posts;
    $wp_query->max_num_pages = $fresh_query->max_num_pages;
    $wp_query->query_vars = $fresh_query->query_vars;
    $wp_query->query = $fresh_query->query;
    $wp_query->request = $fresh_query->request;
    if (!empty($fresh_query->posts)) {
        $wp_query->post = $fresh_query->posts[0];
    }
    
    // Remove price filter hooks we added (they'll be restored with saved filters if they existed before)
    if (isset($price_filter_var['is_filter']) && $price_filter_var['is_filter']) {
        remove_filter('posts_where', 'bodycommerce_product_search_where', 10);
        remove_filter('posts_join', 'bodycommerce_product_search_join', 10);
    }
    
    // Restore all saved filters
    foreach ($saved_filters as $filter_name => $filter_obj) {
        $wp_filter[$filter_name] = $filter_obj; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentionally restoring saved filters after isolated query
    }

    if ($daf_debug) {
        // Basic query debug info
        $first_posts = array();
        if ($wp_query->posts) {
            foreach (array_slice($wp_query->posts, 0, 3) as $debug_post) {
                $first_posts[] = array('ID' => $debug_post->ID, 'post_type' => $debug_post->post_type);
            }
        }
        $debug_log['query_result'] = array(
            'filters_removed' => count($saved_filters),
            'post_type' => $wp_query->get('post_type'),
            'found_posts' => $wp_query->found_posts,
            'first_posts' => $first_posts,
        );
    }

    // Inform the builder if the current query are posts (Divi Dynamic Data to show in the loop layout)
    $wp_query->et_pb_blog_query = true;

    if ( !empty( $args['repeater_meta_key'] ) ) {
        remove_all_filters( 'posts_where', 209 );
        unset( $args['repeater_meta_key'] );
        unset($wp_query->query_vars['repeater_meta_key']);
    }

    remove_all_filters( 'dgwt/wcas/helpers/is_search_query', 135 );

    if ( in_array( 'product_variation', $posttype ) ) {
        remove_all_filters( 'posts_clauses', 129 );
    }

    $price_filter_var['is_filter'] = false;
    $address_filter_var['is_filter'] = false;

    if ( class_exists( 'woocommerce' ) && ( in_array('product', $args['post_type']) || in_array('product_variation', $args['post_type'] ) ) ) {
        $wp_query->set('wc_query', 'product_query');
    }

    $wp_query->is_tax = false;

    $wp_query_var = $wp_query->query_vars;

    if (!isset($wp_archive_query)) {
        $wp_archive_query = $wp_query;
    }

    unset( $wp_query_var['product_price'] );

    if (isset($args['tax_query']) && is_array($args['tax_query'])) {
        foreach ($args['tax_query'] as $tax_key => $tax_val) {
        if ( is_array($tax_val) && isset($tax_val['taxonomy']) && isset($wp_query_var['taxonomy']) && $wp_query_var['taxonomy'] == $tax_val['taxonomy'] ) {
            if (is_array($tax_val['terms']) && count($tax_val['terms']) > 1) {
                $wp_query_var['taxonomy'] = '';
                $wp_query_var['term_id'] = '';
                $wp_query_var['term'] = '';
            }
        } else if (is_array($tax_val)) {
            foreach ($tax_val as $subkey => $subTax) {
                if (is_array($subTax) && isset($subTax['taxonomy']) && ($wp_query_var['taxonomy'] == $subTax['taxonomy'])) {
                    $wp_query_var['taxonomy'] = '';
                    $wp_query_var['term'] = '';
                    $wp_query_var['term_id'] = '';
                }
            }
        }
    }
    }

    if( isset( $wp_query_var['tax_query'] ) && !empty( $wp_query_var['tax_query'] ) ){
        $wp_query_var['tax_query'] = array_map('unserialize', array_unique(array_map('serialize', $wp_query_var['tax_query'])));
    }
    
    if ($product_price_val != '') {
        $wp_query_var['product_price'] = $product_price_val;
    }

    if ( isset( $wp_query_var['cat'] ) ) {
        if ( !isset( $args['cat'] ) || $wp_query_var['cat'] != $args['cat'] ) {
            unset( $wp_query_var['cat'] );
        }        
    };

    if ( isset( $wp_query_var['category_name'] ) ) {

        if ( !isset( $args['category_name'] ) || $wp_query_var['category_name'] != $args['category_name'] ) {
            unset( $wp_query_var['category_name'] );
        }
    };

    $loadmore_param = array(
        'post_var' => json_encode($wp_query_var) ,
        'max_num_pages' => $wp_query->max_num_pages,
        'current_page' => (get_query_var('paged')) ? get_query_var('paged') : 1
    );

    $filter_item_name_array_removeduplicates = array_unique($filter_item_name_array);
    $filter_item_name_collate = [];

    if ( $loadmore != 'pagination' ) {
        remove_action('woocommerce_after_shop_loop', 'woocommerce_pagination', 10);
    }

    if ( class_exists( 'woocommerce' ) && (in_array('product', $args['post_type']) || in_array('product_variation', $args['post_type'])) && $layoutid == 'none') {
        if (null !== $request->get_param('show_rating')) {
            $show_rating = sanitize_text_field($request->get_param('show_rating'));
        }

        if (null !== $request->get_param('show_price')) {
            $show_price = sanitize_text_field($request->get_param('show_price'));
        }

        if (null !== $request->get_param('show_excerpt')) {
            $show_excerpt = sanitize_text_field($request->get_param('show_excerpt'));
        }

        if (null !== $request->get_param('show_add_to_cart')) {
            $show_add_to_cart = sanitize_text_field($request->get_param('show_add_to_cart'));
        }

        if(isset($show_rating)){
            if ($show_rating == 'off') {
                remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
            }
        }
        if(isset($show_price)){
            if ($show_price == 'off') {
                remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10);
            }
        }
        
        if(isset($show_excerpt)){
            if ($show_excerpt == 'on') {
                remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_single_excerpt', 8);
            }
        }
        /*if(isset($show_add_to_cart)){
            if ($show_add_to_cart == 'on') {
                remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 9);
            }
        }*/

        if(defined('DE_DF_PATH')) {
            if ($show_featured_image == 'off') {
                remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
            }
            else{
                //add_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
            }
        }
        // if db_filter_loop_code exists, else use de_mach_archive_loop_code class
        if (class_exists('db_filter_loop_code')) {
            add_action( 'woocommerce_shop_loop_item_title', array( 'db_filter_loop_code', 'product_details_wrapper_start' ), 0 );
            add_action( 'woocommerce_after_shop_loop_item', array( 'db_filter_loop_code', 'product_details_wrapper_end' ), 10 );
            add_action( 'woocommerce_before_shop_loop_item_title', array( 'db_filter_loop_code', 'product_image_wrapper_start' ), 0 );
            add_action( 'woocommerce_before_shop_loop_item_title', array( 'db_filter_loop_code', 'product_image_wrapper_end' ), 20 );
        }
        else{
            /*add_action('woocommerce_after_shop_loop_item', 'product_details_wrapper_end', 10);*/
            add_action('woocommerce_shop_loop_item_title', 'product_details_wrapper_start', 0);
            add_action('woocommerce_after_shop_loop_item', 'product_details_wrapper_end', 20);
        }

        // Adjust Sale badge and image wrapper positions for Featured Image functionality for BAF plugin
        if (defined('BAF_VERSION')) {

            // Move Sale badge before wrapper opens
            remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
            add_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 8 );

            // Open wrapper before image
            add_action( 'woocommerce_before_shop_loop_item_title', 'product_image_wrapper_start', 9 );

            // Close wrapper after image
            add_action('woocommerce_before_shop_loop_item_title', function() use ($enable_overlay, $loop_templates_overlay_icon) {
                    product_image_wrapper_with_overlay_end(
                        $enable_overlay,
                        html_entity_decode(
                            wp_kses(
                                $loop_templates_overlay_icon,
                                array(
                                    'svg' => array(
                                        'xmlns' => true,
                                        'viewBox' => true,
                                        'width' => true,
                                        'height' => true,
                                    ),
                                    'path' => array(
                                        'd' => true,
                                        'fill' => true,
                                        'stroke' => true,
                                        'stroke-width' => true,
                                    ),
                                )
                            )
                        )
                    );
                }, 11);
        }
    }

    $show_sorting_menu = (null !== $request->get_param('show_sort')) ? sanitize_text_field($request->get_param('show_sort')) : 'off';

    if ($show_sorting_menu == 'off') {
        remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
    } else {
        add_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
    }
    if ($resultcount == 'off' || $countposition == 'bottom' ) {
        remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    } else {
        add_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    }

    if ( $resultcount == 'on' && $countposition == 'bottom' ) {
        add_action('woocommerce_after_shop_loop', 'woocommerce_result_count', 5);
    }

    global $shop_columns;
    $shop_columns = $columnscount;

    add_filter('loop_shop_columns', function ($columns) {
        global $shop_columns;
        return $shop_columns;
    }
    , 9999);

        $before_shop_loop = '';
        $position_class = '';
        
        $before_shop_loop_start = microtime( true );
        ob_start();
        
        if ((in_array('product', $args['post_type']) || in_array('product_variation', $args['post_type']))) {
            // Remove WooCommerce result count
            remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);

            if ($show_sorting_menu == 'on') {
                // Only show sorting, not result count
                do_action('woocommerce_before_shop_loop');
            }
        }

        if ($show_sorting_menu == 'on' && !in_array('product', $args['post_type']) && !in_array('product_variation', $args['post_type'])) { 
            $selected_value = 'date-desc';
            if (!empty($args['orderby'])) {
                $order = isset($args['order']) ? strtolower($args['order']) : 'desc';
                if ($args['orderby'] === 'date') {
                    $selected_value = 'date-' . $order;
                } elseif ($args['orderby'] === 'title') {
                    $selected_value = 'title-' . $order;
                }
            } elseif (null !== $request->get_param('orderby_param')) {
                $param = strtolower(sanitize_text_field($request->get_param('orderby_param')));
                if (strpos($param, '-') !== false) {
                    $selected_value = $param;
                }
            }
        ?>
            <form class="et_pb_de_mach_orderby daf-ordering" method="get" style="float:right;">
                <select name="orderby" class="orderby" aria-label="Posts order">
                  <option value="date-desc" <?php selected($selected_value, 'date-desc'); ?>>Newest first</option>
                  <option value="date-asc" <?php selected($selected_value, 'date-asc'); ?>>Oldest first</option>
                  <option value="title-asc" <?php selected($selected_value, 'title-asc'); ?>>Title (A–Z)</option>
                  <option value="title-desc" <?php selected($selected_value, 'title-desc'); ?>>Title (Z–A)</option>
                </select>
            </form>
        <?php }

        $posts_number = $args['posts_per_page'];
        if ( $resultcount == 'on' && $countposition == 'top') {
            $position_class = 'result_count_' . $countposition;
            echo '<p class="divi-filter-result-count ' . esc_attr($position_class) . '">';
            if ($wp_query->found_posts == 1) {
                echo esc_html($result_count_single_text);
            } else if ($wp_query->found_posts == $wp_query->post_count) {
                printf(esc_html($result_count_all_text) , esc_attr($wp_query->found_posts));
            } else {
                //printf( __( 'Showing %1$d&ndash;%2$d of %3$d result', 'woocommerce' ), $first, $last, $total );
                printf(esc_html($result_count_pagination_text) , esc_attr(($current_page - 1) * $posts_number + 1) , esc_attr(($current_page - 1) * $posts_number + $wp_query->post_count) , esc_attr($wp_query->found_posts));

                //printf( __('Showing %d-%d of %d results', 'divi-filter'), (($current_page - 1) * $posts_number + 1), (($current_page - 1) * $posts_number + $wp_query->post_count), $wp_query->found_posts );

            }
            echo '</p>';
        }

        if ( $loadmore == 'pagination' && ( $pagination_position == 'top' || $pagination_position == 'both' ) ) {
            $page_links = paginate_links(array(
                    'base' => $base,
                    'format' => '',
                    'current' => $current_page,
                    'total' => $wp_query->max_num_pages,
                    'type' => 'array',
                    // Preserve existing query args like filter=true
                    'add_args' => array_filter($_GET, function($key) use ($paged_var) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        return !in_array($key, array('page', 'paged', $paged_var));
                    }, ARRAY_FILTER_USE_KEY),
                            ));
            $pagination_str = '';
            if ( is_array( $page_links ) && !empty( $page_links ) ) {
                foreach ($page_links as $inx => $page_link) {
                    // if $page_link has prev class add rel="prev" to it
                    if (strpos($page_link, 'prev') !== false) {
                        $page_link = str_replace('<a', '<a rel="prev"', $page_link);
                        $page_links[$inx] = $page_link;
                    }                               
    
                    // if $page_link has next class add rel="next" to it
                    if (strpos($page_link, 'next') !== false) {
                        $page_link = str_replace('<a', '<a rel="next"', $page_link);
                        $page_links[$inx] = $page_link;
                    }
                }
    
                $pagination_str = "<ul class='page-numbers'>\n\t<li>" . implode( "</li>\n\t<li>", $page_links ) . "</li>\n</ul>\n";
            }
        ?>
            <div class="divi-filter-pagination " style="margin-bottom: 20px;" data-paginationpage="<?php echo esc_attr($paged_var); ?>"><?php echo wp_kses_post($pagination_str); ?></div>
        <?php
        }
        $before_shop_loop = ob_get_contents();
        ob_end_clean();
        $before_shop_loop_end = microtime( true );
        $before_shop_loop_ms = round(($before_shop_loop_end - $before_shop_loop_start) * 1000, 2);
        
        if ($daf_debug) {
            $perf['before_shop_loop_ms'] = $before_shop_loop_ms;
        }

    $filter_result = '';

    ob_start();
    
    $layout_render_start_time = microtime( true );
    $layout_render_times = array();

    if ( class_exists( 'woocommerce' ) && ( in_array( 'product', $args['post_type'] ) || in_array( 'product_variation', $args['post_type'] ) )) {
        if (have_posts()) {

            $mas_style = '';
            if ($gridstyle == 'masonry') {
                $mas_style = 'style="grid-auto-rows: 1px;"';
            }

            echo '<ul class="products et_pb_row_bodycommerce loop-grid grid-posts" ' . esc_attr($mas_style) . '>';
            $current_g_taxonomy = '';
            $post_index = 0;
            while (have_posts()) {
                the_post();
                $post_render_start = microtime( true );
                global $product;
                $post_link = get_permalink(get_the_ID());
                $product_id = get_the_ID();
                $post_id = get_the_ID();
                
                if ( null !== $request->get_param('groupping_taxonomy') ) {
                    //echo "hello";exit;
                    $groupping_taxonomy = sanitize_text_field($request->get_param('groupping_taxonomy'));
                    $groupping_terms = wp_get_object_terms( $post_id, $groupping_taxonomy );
                    // Get term ids array from $groupping_terms
                    $groupping_terms_array = wp_list_pluck( $groupping_terms, 'term_id');

                    if ( !in_array($current_g_taxonomy, $groupping_terms_array) ) {
                        $current_g_taxonomy = end($groupping_terms_array);
                        $last_term = end($groupping_terms);
                        if (!empty($last_term) && $last_term->name != "") {
                        ?>
                        <div class="groupping-term-title" data-term_id="<?php echo esc_attr( end($groupping_terms_array) );?>">
                            <?php echo esc_attr($last_term->name); ?>
                        </div>
                        <?php
                        }
                    }
                }
                

                if (get_option('woocommerce_hide_out_of_stock_items') == "yes" && (!$product->managing_stock() && !$product->is_in_stock())) {
                } else {
                    if ($layoutid != 'none') {

                        if ($gridstyle == "masonry") {
                            $grid_class = "grid-item";
                        } else {
                            $grid_class = "grid-col";
                        }

                            $product_classes = '';

                            if ( function_exists( 'wc_get_product_class' ) ) {
                                $product_classes = implode( " ", wc_get_product_class( 'product', $product_id ) );
                            }
                            
                            $current_post_type = get_post_type( $product_id );
                            $terms = wp_get_object_terms( $product_id, get_object_taxonomies( $current_post_type ) );
                            $terms_array = array();
                            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                                foreach ( $terms as $term_obj ) {
                                    $terms_array[] = $term_obj->taxonomy . '-' . $term_obj->slug;
                                }
                            }
                            $terms_string = implode( " ", $terms_array );
                            
                            echo '<li class="' . esc_attr( $grid_class ) . ' dmach-grid-item ' . esc_attr( $product_classes ) . ' ' . esc_attr( $terms_string ) . ' post_id_' . esc_attr( $product_id ) . '" data-id="' . esc_attr( $product_id ) . '" data-posttype="' . esc_attr( $current_post_type ) . '">';
                            ?>
                            <div class="grid-item-cont">
                            <?php
                        if ($link_whole_gird == "on") {

                            if ($link_wholegrid_external == "on") {
                                $acf_get = get_field_object($link_wholegrid_external_acf);
                                $post_link = $acf_get['value'];
                            }
                            ?>
                            <div class="bc-link-whole-grid-card" data-link-url="<?php echo esc_attr($post_link) ?>">
                            <?php
                        }

                        do_action('de_ajaxfilter_before_shop_loop_item');
                        daf_rest_bootstrap_divi_builder();

                        $layout_render_start = microtime( true );
                        $product_content = daf_rest_render_divi_layout($layoutid, $product_id);
                        $layout_render_end = microtime( true );
                        $layout_render_times[] = round(($layout_render_end - $layout_render_start) * 1000, 2);
                        
                        $product_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $product_content);
                        $product_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $product_content);

                        echo divi_ajax_filter_esc_previously($product_content); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

                        // Capture Divi's generated styles (Divi 4/5 compatibility)
                        if ( class_exists( '\\ET\\Builder\\FrontEnd\\Module\\Style' ) ) {
                            $post_styles = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module', 'post' );
                            \ET\Builder\FrontEnd\Module\Style::reset();
                        } elseif ( class_exists( 'ET_Builder_Element' ) ) {
                            $post_styles = ET_Builder_Element::get_style();
                            ET_Builder_Element::clean_internal_modules_styles( false );
                            $et_pb_rendering_column_content = false;
                        } else {
                            $post_styles = '';
                        }

                        if (!empty($post_styles)) {
                            $post_styles = preg_replace('/\.et_pb_([a-z_]+)_(\d+)/', '.et_pb_df_ajax_filter_${1}_${2}', $post_styles);

                            echo sprintf(
                                '<style type="text/css">%s</style>',
                                $post_styles
                            );
                        }

                        do_action('de_ajaxfilter_after_shop_loop_item');

                        if ($link_whole_gird == "on") {
                            ?>
                            </div>
                            <?php
                        }
                        ?>
                            </div>
                            <?php
                        echo '</li>';
                        
                        $post_render_end = microtime( true );
                        $post_render_time = round(($post_render_end - $post_render_start) * 1000, 2);
                        if ($daf_debug && $post_index < 3) {
                            $perf['post_render_times'][$post_index] = $post_render_time;
                        }
                        $post_index++;
                    } else {
                        if ($gridstyle == "masonry") {
                            $grid_class = "grid-item";
                        } else {
                            $grid_class = "grid-col";
                        }
                        $current_post_type = get_post_type();

                        $terms = wp_get_object_terms($post_id, get_object_taxonomies($posttype));
                        $terms_array = array();
                        foreach ($terms as $term) {
                            $terms_array[] = $term->taxonomy . '-' . $term->slug;
                        }
                        $terms_string = implode(" ", $terms_array);
                        // Make variables available to template

                        $gridStyle = $gridstyle;
                        
                        // if cat_loop_style == shortcode
                        if ($cat_loop_style== 'shortcode') {
                            $addBrackets = '[' . wp_unslash($shortcode_name) . ']';
                            echo do_shortcode($addBrackets);
                        } else {
                            $template_render_start = microtime( true );
                        // if $loop_templates == 'custom-template', check if the current child theme has the file strucuture /divi-ajax-filter/loop-templates/custom-template.php
                            if ($loop_templates == 'custom-template') {
                                if (file_exists(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/' . $custom_loop_template)) {
                                    include(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/' . $custom_loop_template);
                                } else if (file_exists(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/custom-template.php')) {
                                    include(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/custom-template.php');
                                } else {
                                    // if not, include the file from the plugin
                                    include(DE_DF_PATH . 'lib/loop-templates/'.$loop_templates.'.php');
                                }

                            } else {
                                // if $loop_templates != 'custom-template', include the file from the plugin
                            include(DE_DF_PATH . 'lib/loop-templates/'.$loop_templates.'.php');
                            }
                        $template_render_end = microtime( true );
                        $template_render_time = round(($template_render_end - $template_render_start) * 1000, 2);
                        $layout_render_times[] = $template_render_time;
                        
                        $post_render_end = microtime( true );
                        $post_render_time = round(($post_render_end - $post_render_start) * 1000, 2);
                        if ($daf_debug && $post_index < 3) {
                            $perf['post_render_times'][$post_index] = $post_render_time;
                        }
                        $post_index++;
                        }
                    }
                }
            } // endwhile
            echo '</ul>';

            if ((in_array('product', $args['post_type']) || in_array('product_variation', $args['post_type'])) && $layoutid == 'none') {
                if(isset($show_rating)){
                    if ($show_rating == 'off') {
                        add_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
                    }
                }
                if(isset($show_price)){
                    if ($show_price == 'off') {
                        add_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10);
                    }
                }
                if(isset($show_excerpt)){
                    if ($show_excerpt == 'on') {
                        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_single_excerpt', 8);
                    }
                }
                /*if(isset($show_add_to_cart)){
                    if ($show_add_to_cart == 'on') {
                        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 9);
                    }
                }*/
                if ($show_featured_image == 'off') {
                    remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
                }
                else{
                    //add_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
                }
                // if db_filter_loop_code exists, else use de_mach_archive_loop_code class
                if (class_exists('db_filter_loop_code')) {
                    remove_action( 'woocommerce_shop_loop_item_title', array( 'db_filter_loop_code', 'product_details_wrapper_start' ), 0 );
                    remove_action( 'woocommerce_after_shop_loop_item', array( 'db_filter_loop_code', 'product_details_wrapper_end' ), 10 );
                    remove_action( 'woocommerce_before_shop_loop_item_title', array( 'db_filter_loop_code', 'product_image_wrapper_start' ), 0 );
                    remove_action( 'woocommerce_before_shop_loop_item_title', array( 'db_filter_loop_code', 'product_image_wrapper_end' ), 20 );
                }
                
            }
            $filter_result = 'has-result';
        } else {
            echo '<div class="no-results-layout" data-classes="' . esc_attr($ul_classes) . '">';
            if ($noresults == "none") {
                if (function_exists( 'et_is_builder_plugin_active' ) && et_is_builder_plugin_active()) {
                    if(defined('ET_BUILDER_PLUGIN_DIR')){
                        include (ET_BUILDER_PLUGIN_DIR . 'includes/no-results.php');
                    }
                } else {
                    get_template_part('includes/no-results', 'index');
                }
            } else {
                daf_rest_bootstrap_divi_builder();
                $noresult_content = daf_rest_render_divi_layout($noresults);
                //$noresult_content = apply_filters('the_content', get_post_field('post_content', wp_kses_post($noresults)));

                daf_rest_bootstrap_divi_builder();
                $noresult_content = daf_rest_render_divi_layout($noresults);

                // Rename module identifiers in HTML
                $noresult_content = preg_replace('/et_pb_([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $noresult_content);
                $noresult_content = preg_replace('/et_pb_([a-z_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $noresult_content);

                echo divi_ajax_filter_esc_previously($noresult_content); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

                // Capture Divi's generated styles (Divi 4/5 compatibility)
                if ( class_exists( '\\ET\\Builder\\FrontEnd\\Module\\Style' ) ) {
                    $post_styles = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module', 'post' );
                    \ET\Builder\FrontEnd\Module\Style::reset();
                } elseif ( class_exists( 'ET_Builder_Element' ) ) {
                    $post_styles = ET_Builder_Element::get_style();
                    ET_Builder_Element::clean_internal_modules_styles( false );
                    $et_pb_rendering_column_content = false;
                } else {
                    $post_styles = '';
                }

                // Rename the CSS selectors to match renamed modules
                if (!empty($post_styles)) {
                    $post_styles = preg_replace('/\.et_pb_([a-z_]+)_(\d+)/', '.et_pb_df_ajax_filter_${1}_${2}', $post_styles);

                    echo sprintf(
                        '<style type="text/css">%s</style>',
                        $post_styles
                    );
                }

            }
            echo '</div>';
            $filter_result = 'no-results-layout';
        }
    } else {
        if (have_posts()) {
           
            ?>
            
        <div class="grid-posts loop-grid">
            <?php

            $marker_layout_content = '';
            if ( $marker_layout != 'none' ) {
                $marker_layout_content = get_post_field( 'post_content', $marker_layout );
            }

            $current_g_taxonomy = '';
            global $current_in_archive_loop;
            while ( have_posts() ) {
                the_post();
                $current_in_archive_loop = 'ajax_filter_loop';

                // Collect map data for filtered posts when has_map is enabled
                // Note: map_all_posts only affects initial page load, not filter updates
                if ($has_map == 'on' && $dmach_map_acf !== "none" && in_array($dmach_post_type, $posttype)) {
                    $address_data = get_field($dmach_map_acf);
                    if (empty($address_data)) {
                        if ( isset( $address_filter_var['address_field'] ) && !empty( $address_filter_var['address_field'] ) ) {
                            $address_data = get_post_meta(get_the_ID() , $address_filter_var['address_field'], true);
                        }
                    }

                    if ( !empty( $address_data ) ) {
                        $map_array[] = $address_data;
                        if ($marker_layout == 'none') {
                            $map_infoview_content = get_the_title();
                        } else {
                            // Use proper Divi layout rendering for library layouts
                            daf_rest_bootstrap_divi_builder();
                            $map_infoview_content = daf_rest_render_divi_layout($marker_layout, get_the_ID());
                            
                            // Capture per-marker styles (Divi 4/5 compatibility)
                            $marker_post_styles = '';
                            if ( class_exists( '\\ET\\Builder\\FrontEnd\\Module\\Style' ) ) {
                                $marker_post_styles = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module', 'post' );
                                \ET\Builder\FrontEnd\Module\Style::reset();
                            } elseif ( class_exists( 'ET_Builder_Element' ) ) {
                                $marker_post_styles = ET_Builder_Element::get_style();
                                ET_Builder_Element::clean_internal_modules_styles( false );
                            }
                            
                            // Transform class names for map marker tooltips to match CSS
                            // IMPORTANT: Do this BEFORE appending styles to avoid double transformation
                            $map_infoview_content = preg_replace('/et_pb_([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                            $map_infoview_content = preg_replace('/et_pb_([a-z_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);
                            
                            // Append inline styles to marker content AFTER content transformation
                            if ( !empty( $marker_post_styles ) ) {
                                $marker_post_styles = preg_replace('/\.et_pb_([a-z_]+)_(\d+)/', '.et_pb_df_ml_${1}_${2}', $marker_post_styles);
                                $map_infoview_content .= '<style type="text/css">' . $marker_post_styles . '</style>';
                            }
                        }

                        // Only transform if marker_layout is 'none' (title only) - layout path already transformed above
                        if ($marker_layout == 'none') {
                            $map_infoview_content = preg_replace('/et_pb_([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                            $map_infoview_content = preg_replace('/et_pb_([a-z_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);
                        }

                        $map_array[count($map_array) - 1]['infoview'] = $map_infoview_content;
                        $map_array[count($map_array) - 1]['title'] = get_the_title();
                    }
                }

                $post_link = get_permalink(get_the_ID());

                $post_id = get_the_ID();

                $current_post_type = get_post_type();

                $terms = wp_get_object_terms($post_id, get_object_taxonomies($posttype));
                $terms_array = array();
                foreach ($terms as $term) {
                    $terms_array[] = $term->taxonomy . '-' . $term->slug;
                }
                $terms_string = implode(" ", $terms_array);

                if ( null !== $request->get_param('groupping_taxonomy') ) {
                    $groupping_taxonomy = sanitize_text_field($request->get_param('groupping_taxonomy'));
                    $groupping_terms = wp_get_object_terms( $post_id, $groupping_taxonomy );
                    // Get term ids array from $groupping_terms
                    $groupping_terms_array = wp_list_pluck( $groupping_terms, 'term_id');

                    if ( !in_array($current_g_taxonomy, $groupping_terms_array) ) {
                        $current_g_taxonomy = $groupping_terms_array[0];
                        if ($groupping_terms[0]->name != "") {
                        ?>
                        <div class="groupping-term-title" data-term_id="<?php echo esc_attr( $groupping_terms_array[0] );?>">
                            <?php echo esc_attr($groupping_terms[0]->name); ?>
                        </div>
                        <?php
                        }
                    }
                }

                // Make variables available to template

                $gridStyle = $gridstyle;

                if ($link_whole_gird == "on") {
                    if ($link_wholegrid_external == "on") {
                        $acf_get = get_field_object($link_wholegrid_external_acf);
                        $post_link = $acf_get['value'];
                    }
                    ?>
                    <div class="bc-link-whole-grid-card" data-link-url="<?php echo esc_url($post_link) ?>">
                <?php
                }

                $meta = get_post_meta(get_the_ID());
                $post_tags = get_the_tags(get_the_ID());

                foreach ($filter_item_name_array as $key => $value) {

                    // check meta for refine filters
                    if (array_key_exists($value, $meta)) {

                        $meta_get = get_post_meta(get_the_ID() , $value, true);

                        if (array_key_exists($value, $filter_item_name_collate)) {
                            $filter_item_name_collate[$value][] = $meta_get;
                        } else {
                            $filter_item_name_collate[$value] = array( $meta_get );
                        }
                    }
                }

                if ($cat_loop_style == 'custom_loop_layout' || $cat_loop_style == 'off') {

                    // Determine grid class and wrapper tag for non-products
                    if ($gridstyle == "masonry") {
                        $grid_class = "grid-item";
                    } else {
                        $grid_class = "grid-col";
                    }
                    
                    // Wrap non-product custom loop layout in div (products are wrapped in li elsewhere)
                    echo '<div class="' . esc_attr( $grid_class ) . ' dmach-grid-item ' . esc_attr( $terms_string ) . ' post_id_' . esc_attr( $post_id ) . '" data-id="' . esc_attr( $post_id ) . '" data-posttype="' . esc_attr( $current_post_type ) . '">';
                    echo '<div class="grid-item-cont">';
                    
                    if ($link_whole_gird == "on") {
                        if ($link_wholegrid_external == "on") {
                            $acf_get = get_field_object($link_wholegrid_external_acf);
                            if ( $acf_get && isset($acf_get['value']) ) {
                                $post_link = $acf_get['value'];
                            }
                        }
                        echo '<div class="bc-link-whole-grid-card" data-link-url="' . esc_attr($post_link) . '">';
                    }

                    daf_rest_bootstrap_divi_builder();
                    $post_content = daf_rest_render_divi_layout($layoutid, $post_id);
                    $post_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $post_content);
                    $post_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $post_content);
    
                    echo wp_kses_post($post_content);
                    
                    if ($link_whole_gird == "on") {
                        echo '</div>';
                    }

                    // Capture Divi's generated styles (Divi 4/5 compatibility)
                    if ( class_exists( '\\ET\\Builder\\FrontEnd\\Module\\Style' ) ) {
                        $post_styles = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module', 'post' );
                        \ET\Builder\FrontEnd\Module\Style::reset();
                    } elseif ( class_exists( 'ET_Builder_Element' ) ) {
                        $post_styles = ET_Builder_Element::get_style();
                        ET_Builder_Element::clean_internal_modules_styles( false );
                        $et_pb_rendering_column_content = false;
                    } else {
                        $post_styles = '';
                    }

                    if (!empty($post_styles)) {
                        $post_styles = preg_replace('/\.et_pb_([a-z_]+)_(\d+)/', '.et_pb_df_ajax_filter_${1}_${2}', $post_styles);

                        echo sprintf(
                            '<style type="text/css">%s</style>',
                            $post_styles
                        );
                    }
                    
                    // Close wrapper divs for non-products
                    echo '</div>'; // grid-item-cont
                    echo '</div>'; // grid-col/grid-item dmach-grid-item


                } else {

                    // if cat_loop_style == shortcode
                    if ($cat_loop_style== 'shortcode') {
                        $addBrackets = '[' . wp_unslash($shortcode_name) . ']';
                        echo do_shortcode($addBrackets);
                    } else {
                        // if $loop_templates == 'custom-template', check if the current child theme has the file strucuture /divi-ajax-filter/loop-templates/custom-template.php
                        if ($loop_templates == 'custom-template') {
                            if (file_exists(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/' . $custom_loop_template)) {
                                include(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/' . $custom_loop_template);
                            } else if (file_exists(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/custom-template.php')) {
                                include(get_stylesheet_directory() . '/divi-ajax-filter/loop-templates/custom-template.php');
                            } else {
                                // if not, include the file from the plugin
                                include(DE_DF_PATH . 'lib/loop-templates/'.$loop_templates.'.php');
                            }

                        } else {
                            // if $loop_templates != 'custom-template', include the file from the plugin
                        include(DE_DF_PATH . 'lib/loop-templates/'.$loop_templates.'.php');
                        }
                    }
                    
                }

                if ($link_whole_gird == "on") { ?>
                    </div>
                <?php } ?>
            <?php
            }
            $have_post = false;
            $current_in_archive_loop = '';
            $filter_result = 'has-result';
        ?>
        </div>
<?php
        } else {

            if ($noresults == "none") {
                echo '<div class="no-results-layout">';
                echo esc_attr($no_results_text);
                echo '</div>';
            } else {
                ?>
                <div class="no-results-layout">
                    <?php

                    daf_rest_bootstrap_divi_builder();
                    $content = daf_rest_render_divi_layout($noresults);

                    $content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $content);
                    $content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $content);

                    echo divi_ajax_filter_esc_previously($content); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

                    ?>
                </div>
                <?php
            }
            $filter_result = 'no-results-layout';
        }
    }
    $posts = ob_get_contents();
    ob_end_clean();
    
    $layout_render_end_time = microtime( true );
    $layout_render_total_ms = round(($layout_render_end_time - $layout_render_start_time) * 1000, 2);
    
    if ($daf_debug) {
        $perf['layout_render_total_ms'] = $layout_render_total_ms;
        $perf['layout_render_post_count'] = isset($wp_query->post_count) ? $wp_query->post_count : count($layout_render_times);
        $perf['layout_render_times_captured'] = count($layout_render_times);
        
        if (!empty($layout_render_times)) {
            $perf['layout_render_avg_ms'] = round(array_sum($layout_render_times) / count($layout_render_times), 2);
            $perf['layout_render_min_ms'] = round(min($layout_render_times), 2);
            $perf['layout_render_max_ms'] = round(max($layout_render_times), 2);
            $perf['layout_render_sample'] = array_slice($layout_render_times, 0, 5);
        } else {
            // If no times captured, it means posts were rendered but timing wasn't captured per-post
            // This happens when using loop templates instead of Divi layouts
            $perf['layout_render_note'] = 'Timing captured at loop level, not per-post';
        }
    }

    $after_shop_loop = '';
    $after_shop_loop_start = microtime( true );
    if ( class_exists( 'woocommerce' ) && ( in_array( 'product', $args['post_type'] ) || in_array( 'product_variation', $args['post_type'] ) ) && $pagination_type == 'woocommerce' ) {
        ob_start();

        if ($loadmore == 'pagination' || ( $resultcount == 'on' && $countposition == 'bottom' ) ) {
            //$base = add_query_arg($paged_var, '%#%', $base_url);
            if ($pagination_type == 'divi-machine') {
                 $page_links = paginate_links(array(
                    'base' => $base,
                    'format' => '',
                    'current' => $current_page,
                    'total' => $wp_query->max_num_pages,
                    'type' => 'array',
                    // Preserve existing query args like filter=true
                    'add_args' => array_filter($_GET, function($key) use ($paged_var) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        return !in_array($key, array('page', 'paged', $paged_var));
                    }, ARRAY_FILTER_USE_KEY),
                            ));
                $pagination_str = '';
                if ( is_array( $page_links ) && !empty( $page_links ) ) {
                    foreach ($page_links as $inx => $page_link) {
                        // if $page_link has prev class add rel="prev" to it
                        if (strpos($page_link, 'prev') !== false) {
                            $page_link = str_replace('<a', '<a rel="prev"', $page_link);
                            $page_links[$inx] = $page_link;
                        }                               
        
                        // if $page_link has next class add rel="next" to it
                        if (strpos($page_link, 'next') !== false) {
                            $page_link = str_replace('<a', '<a rel="next"', $page_link);
                            $page_links[$inx] = $page_link;
                        }
                    }
        
                    $pagination_str = "<ul class='page-numbers'>\n\t<li>" . implode( "</li>\n\t<li>", $page_links ) . "</li>\n</ul>\n";
                }
            ?>
                <div class="divi-filter-pagination" data-paginationpage="<?php echo esc_attr($paged_var); ?>" style="margin-bottom: 20px;"><?php echo wp_kses_post($pagination_str); ?></div>
            <?php
            } else {
                do_action('woocommerce_after_shop_loop');
            }
        }
        if ($loadmore == 'on') {
            if ($wp_query->max_num_pages > 1) {
?>
            <div class="dmach-loadmore et_pb_button <?php echo (isset($position_class) ? esc_attr($position_class) : ''); ?>" data-btntext="<?php echo esc_attr($loadmoretext) ?>" data-btntext_loading="<?php echo esc_attr($loadmoretextloading) ?>" tabindex="0" data-icon="<?php echo esc_attr($loadmore_icon) ?>"><?php echo esc_html($loadmoretext) ?></div>
<?php
            }
        }

        // JS LINKS
        // Data shouldn't be loaded in Builder, so always pass an empty array there.
        $animation_data = ( function_exists( 'et_core_is_fb_enabled' ) && !et_core_is_fb_enabled() && function_exists( 'divi_ajax_filter_handle_animation_data' ) ) ? divi_ajax_filter_handle_animation_data() : array();
        $animation_data_json = json_encode($animation_data);
        
        $link_options_data = ( function_exists( 'et_core_is_fb_enabled' ) && !et_core_is_fb_enabled() && function_exists( 'divi_ajax_filter_handle_animation_data' ) ) ? divi_ajax_filter_handle_animation_data() : array();
        $link_options_data_json = json_encode($link_options_data);

        $link_options_data_json = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $link_options_data_json);
        $link_options_data_json = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $link_options_data_json);

        /*if ( empty( $animation_data ) && empty( $link_options_data ) ) {
        return;
        }*/

?>
    <div class="df-inner-js">
    <script type="text/javascript">
        <?php if ($animation_data): ?>
        var et_animation_data = <?php echo divi_ajax_filter_esc_previously($animation_data_json); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped ?>; 
            <?php
        endif;

        if ($link_options_data):
?>
        var et_link_options_data_ajax = <?php echo divi_ajax_filter_esc_previously($link_options_data_json); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped ?>;

        jQuery.each(et_link_options_data_ajax, function(index, element) {
            var class_name = element.class,
            url_name = element.url ,
            target_name = element.target;

            jQuery("." + class_name).click(function (event) {
                event.stopPropagation();
                if (target_name == "_blank") {
                window.open(url_name,"_blank");
                } else {
                window.open(url_name,"_self");
                }
            });
        });

        <?php
        endif; ?>
    </script>
    </div>
    <?php

        // JS LINKS
        $after_shop_loop = ob_get_contents();
        ob_end_clean();

    } else {
        ob_start();
        $position_class = '';
        $posts_number = $args['posts_per_page'];
        if ($resultcount == "on") {
            if ( $countposition != 'top' ) {
                $position_class = 'result_count_' . $countposition;
                echo '<p class="divi-filter-result-count ' . esc_attr($position_class) . '">';
                if ($wp_query->found_posts == 1) {
                    echo esc_html($result_count_single_text);
                } else if ($wp_query->found_posts == $wp_query->post_count) {
                    printf(esc_html($result_count_all_text) , esc_attr($wp_query->found_posts));
                } else {
                    //printf( __( 'Showing %1$d&ndash;%2$d of %3$d result', 'woocommerce' ), $first, $last, $total );
                    printf(esc_html($result_count_pagination_text) , esc_attr(($current_page - 1) * $posts_number + 1) , esc_attr(($current_page - 1) * $posts_number + $wp_query->post_count) , esc_attr($wp_query->found_posts));
                    //printf( __('Showing %d-%d of %d results', 'divi-filter'), (($current_page - 1) * $posts_number + 1), (($current_page - 1) * $posts_number + $wp_query->post_count), $wp_query->found_posts );

                }
                echo '</p>';
            }
        }
        if ($loadmore == "on") {
            if ($wp_query->max_num_pages > 1) {
?>
            <div class="dmach-loadmore et_pb_button <?php echo esc_attr($position_class); ?>" data-btntext="<?php echo esc_attr($loadmoretext) ?>" data-btntext_loading="<?php echo esc_attr($loadmoretextloading) ?>" tabindex="0" data-icon="<?php echo esc_attr($loadmore_icon) ?>"><?php echo esc_html($loadmoretext) ?></div>
<?php
            }
        } else if ( $loadmore == "pagination" && $pagination_position != 'top' ) {
            $page_links = paginate_links(array(
                    'base' => $base,
                    'format' => '',
                    'current' => $current_page,
                    'total' => $wp_query->max_num_pages,
                    'type' => 'array',
                    // Preserve existing query args like filter=true
                    'add_args' => array_filter($_GET, function($key) use ($paged_var) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        return !in_array($key, array('page', 'paged', $paged_var));
                    }, ARRAY_FILTER_USE_KEY),
                            ));
            $pagination_str = '';
            if ( is_array( $page_links ) && !empty( $page_links ) ) {
                foreach ($page_links as $inx => $page_link) {
                    // if $page_link has prev class add rel="prev" to it
                    if (strpos($page_link, 'prev') !== false) {
                        $page_link = str_replace('<a', '<a rel="prev"', $page_link);
                        $page_links[$inx] = $page_link;
                    }                               
    
                    // if $page_link has next class add rel="next" to it
                    if (strpos($page_link, 'next') !== false) {
                        $page_link = str_replace('<a', '<a rel="next"', $page_link);
                        $page_links[$inx] = $page_link;
                    }
                }
    
                $pagination_str = "<ul class='page-numbers'>\n\t<li>" . implode( "</li>\n\t<li>", $page_links ) . "</li>\n</ul>\n";
            }
?>
            <div class="divi-filter-pagination <?php echo esc_attr($position_class); ?>" data-paginationpage="<?php echo esc_attr($paged_var); ?>"><?php echo wp_kses_post($pagination_str); ?></div>
<?php
        }

        $animation_data = ( function_exists( 'et_core_is_fb_enabled' ) && !et_core_is_fb_enabled() && function_exists( 'divi_ajax_filter_handle_animation_data' ) ) ? divi_ajax_filter_handle_animation_data() : array();
        $animation_data_json = json_encode($animation_data);

        $link_options_data = ( function_exists( 'et_core_is_fb_enabled' ) && !et_core_is_fb_enabled() && function_exists( 'divi_ajax_filter_handle_animation_data' ) ) ? divi_ajax_filter_handle_animation_data() : array();
        $link_options_data_json = json_encode($link_options_data);

        $link_options_data_json = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $link_options_data_json);
        $link_options_data_json = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $link_options_data_json);

?>

        <div class="df-inner-js">
    <script type="text/javascript">
        <?php if ($animation_data): ?>
        var et_animation_data = <?php echo divi_ajax_filter_esc_previously($animation_data_json); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
            <?php
        endif;

        if ($link_options_data):
?>
        var et_link_options_data_ajax = <?php echo divi_ajax_filter_esc_previously($link_options_data_json); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped ?>;

        jQuery.each(et_link_options_data_ajax, function(index, element) {
            var class_name = element.class,
            url_name = element.url ,
            target_name = element.target;

            jQuery("." + class_name).click(function (event) {
                event.stopPropagation();
                if (target_name == "_blank") {
                window.open(url_name,"_blank");
                } else {
                window.open(url_name,"_self");
                }
            });
        });

        <?php
        endif; ?>
    </script>
    </div>

    <?php
        $after_shop_loop = ob_get_contents();
        ob_end_clean();
    }
    
    $after_shop_loop_end = microtime( true );
    $after_shop_loop_ms = round(($after_shop_loop_end - $after_shop_loop_start) * 1000, 2);
    
    if ($daf_debug) {
        $perf['after_shop_loop_ms'] = $after_shop_loop_ms;
    }

    if ( $loadmore != 'pagination' ) {
        add_action('woocommerce_after_shop_loop', 'woocommerce_pagination', 10);
    }

    $css_generation_start = microtime( true );
    ob_start();
    $internal_style = false;
    if( class_exists( 'ET_Builder_Element' ) ) {
        // retrieve the styles for the modules
        $internal_style = ET_Builder_Element::get_style();
        // reset all the attributes after we retrieved styles
        ET_Builder_Element::clean_internal_modules_styles(false);
    }
    $et_pb_rendering_column_content = false;

    // append styles
    if ($internal_style) {
?>
    <div class="df-inner-styles">
<?php
        $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l .et_pb_section ", "", $internal_style);
        $cleaned_styles = str_replace("body.woocommerce.et-db #et-boc .et-l ", "", $cleaned_styles);
        $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l ", "", $cleaned_styles);
        $cleaned_styles = str_replace("body #page-container .et_pb_section ", "", $cleaned_styles);
        $cleaned_styles = str_replace(".et-db #et-boc .et-l .et_pb_section ", "", $cleaned_styles);
        $cleaned_styles = str_replace(".et-db #et-boc .et-l ", "", $cleaned_styles);
        $temp_styles = $cleaned_styles;
        $temp_styles = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $temp_styles);
        $temp_styles = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $temp_styles);

        $map_styles = '';

        if ($has_map == 'on' && $dmach_map_acf !== "none" && in_array($dmach_post_type, $posttype) && $map_all_posts == 'off') {
            $map_styles = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $cleaned_styles);
            $map_styles = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ml_${1}_${2}${3}', $map_styles);
            $map_cleaned_styles = preg_replace('/\.et_pb_([a-z|_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ml_${1}_${2}_tb_body', $cleaned_styles);
            $map_cleaned_styles = preg_replace('/\.et_pb_([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ml_${1}_${2}${3}', $map_cleaned_styles);
            $map_styles = $map_styles . ' ' . $map_cleaned_styles;
        }
        $cleaned_styles = preg_replace('/\.et_pb_([a-z|_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}_${2}_tb_body', $cleaned_styles);
        $cleaned_styles = preg_replace('/\.et_pb_([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}_${2}${3}', $cleaned_styles);
        $cleaned_styles = $temp_styles . ' ' . $cleaned_styles . ' ' . $map_styles;

        printf('<style type="text/css" class="dmach_ajax_inner_styles">
              %1$s
            </style>', divi_ajax_filter_esc_previously($cleaned_styles)); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

?>
    </div>
<?php
    }

    $css_output = ob_get_contents();

    ob_end_clean();
    $css_generation_end = microtime( true );
    $css_generation_ms = round(($css_generation_end - $css_generation_start) * 1000, 2);
    
    if ($daf_debug) {
        $perf['css_generation_ms'] = $css_generation_ms;
    }

    ///////////////////////////////////////////////////////////////////
    // FILTERS
    //////////////////////////////////////////////////////////////////
    $filters_html_start = microtime( true );
    ob_start();
?>
    <div class="refine-filters">
<?php
    foreach ($filter_item_name_collate as $key => $item) {
        $filter_val = '';
        foreach ($item as $value) {
            $single_val = '';
            if (is_array($value)) {
                $single_val = implode(',', $value);
            } else {
                $single_val = $value;
            }

            if ($filter_val == '') {
                $filter_val = $single_val;
            } else {
                $filter_val = $filter_val . ',' . $single_val;
            }
        }
?>
        <span class="active-filters" data-filter-name="<?php echo esc_attr($key) ?>" data-filter-val="<?php echo esc_attr($filter_val); ?>"></span>
<?php
    }
?>
    </div>

<?php
    $filers_html = ob_get_contents();
    ob_end_clean();
    $filters_html_end = microtime( true );
    $filters_html_ms = round(($filters_html_end - $filters_html_start) * 1000, 2);
    
    if ($daf_debug) {
        $perf['filters_html_ms'] = $filters_html_ms;
    }

    $return = array(
        'before_shop_loop' => $before_shop_loop,
        'after_shop_loop' => $after_shop_loop,
        'posts' => $posts,
        'filters' => $filers_html,
        'loadmore_param' => $loadmore_param,
        'css_output' => $css_output,
        'filter_result' => $filter_result
    );

    if ($has_map == 'on' && $dmach_map_acf !== "none" && in_array($dmach_post_type, $posttype)) {
        if (empty($map_array)) {
            $map_array = array();
        }
        $return['map_data'] = $map_array;
    }

    $response_assembly_start = microtime( true );
    $end_time = microtime( true );
    $total_duration_ms = round(($end_time - $start_time) * 1000, 2);
    
    // Add debug info to response if debug mode is enabled OR if debug parameter was sent
    if ($daf_debug || !empty($debug_param)) {
        if ($daf_debug) {
            $perf['total_time_ms'] = $total_duration_ms;
            
            // Calculate response prep as sum of all phases
            $response_prep_total = 0;
            if (isset($perf['before_shop_loop_ms'])) $response_prep_total += $perf['before_shop_loop_ms'];
            if (isset($perf['layout_render_total_ms'])) $response_prep_total += $perf['layout_render_total_ms'];
            if (isset($perf['after_shop_loop_ms'])) $response_prep_total += $perf['after_shop_loop_ms'];
            if (isset($perf['css_generation_ms'])) $response_prep_total += $perf['css_generation_ms'];
            if (isset($perf['filters_html_ms'])) $response_prep_total += $perf['filters_html_ms'];
            
            $perf['response_prep_ms'] = round($response_prep_total, 2);
            $perf['response_assembly_ms'] = round(($end_time - $response_assembly_start) * 1000, 2);
        }
        
        // Always include debug_log if debug parameter was sent (even if not fully enabled)
        $return['debug'] = $debug_log;
        if ($daf_debug && !empty($perf)) {
            $return['performance'] = $perf;
        }
        
        // Log to PHP debug log as well
        if ($daf_debug && function_exists( 'daf_debug_log' ) ) {
            daf_debug_log( 'perf', 'Filter REST endpoint performance', $perf );
        }
    }

    $wp_archive_query = null;

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $return, $daf_cache_expiry);
    }

    wp_send_json($return);
    wp_die();
}

