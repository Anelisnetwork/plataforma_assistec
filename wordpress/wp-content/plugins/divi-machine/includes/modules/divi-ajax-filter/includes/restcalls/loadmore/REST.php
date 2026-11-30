<?php 
// use DEAF\Modules\ArchiveLoop\Renderer;
// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

// Load shared REST utilities
require_once DE_DF_PATH . 'includes/restcalls/shared/rest-utilities.php';

if ( ! function_exists( 'divi_loadmore_rest_callback' ) ) {

add_action( 'rest_api_init', function () {
    register_rest_route( daf_get_rest_namespace() . '/v1', '/loadmore', array(
        'methods' => 'POST',
        'callback' => 'divi_loadmore_rest_callback',
        'permission_callback' => 'daf_rest_public_permission',
    ) );
} );


/**
 * NOTE: Functions moved to includes/restcalls/shared/rest-utilities.php:
 * - daf_rest_bootstrap_divi_builder() (using filter's version)
 * - daf_remove_interfering_filters() (renamed from daf_remove_interfering_filters_for_loadmore)
 * - daf_restore_filters() (renamed from daf_restore_filters_after_loadmore)
 * 
 * These functions are now shared between filter and loadmore endpoints.
 */

function divi_loadmore_rest_callback( WP_REST_Request $request ) {

    global $wp_query, $wp_archive_query, $address_filter_var, $price_filter_var;
    $daf_runtime_css = '';
    $daf_runtime_js  = '';
    // Default load-more page index for class/CSS scoping. Legacy mode only overwrites this when `page` is sent.
    $page_ind = 1;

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
    $log_loadmore_processing = $daf_debug || ($debug_param == '1');
    
    if ($debug_param) {
        $debug_log['debug_param_received'] = array(
            'debug_param' => $debug_param,
            'daf_is_debug_enabled' => function_exists('daf_is_debug_enabled') ? daf_is_debug_enabled() : 'function not exists',
            'current_user_can_manage_options' => function_exists('current_user_can') ? current_user_can('manage_options') : 'function not exists',
            'daf_debug_final' => $daf_debug,
            'log_loadmore_processing' => $log_loadmore_processing
        );
    }

    // Ensure page, postnumber, exclude_posts are available from JSON body when client sends application/json (e.g. D4 divi-filter-loadmore.js)
    if ( $request->get_param( 'page' ) === null || $request->get_param( 'postnumber' ) === null || $request->get_param( 'exclude_posts' ) === null ) {
        $json_params = $request->get_json_params();
        if ( is_array( $json_params ) ) {
            if ( $request->get_param( 'page' ) === null && isset( $json_params['page'] ) ) {
                $request->set_param( 'page', absint( $json_params['page'] ) );
            }
            if ( $request->get_param( 'postnumber' ) === null && isset( $json_params['postnumber'] ) ) {
                $request->set_param( 'postnumber', $json_params['postnumber'] );
            }
            if ( $request->get_param( 'exclude_posts' ) === null && isset( $json_params['exclude_posts'] ) ) {
                $request->set_param( 'exclude_posts', is_string( $json_params['exclude_posts'] ) ? $json_params['exclude_posts'] : '' );
            }
            if ( $request->get_param( 'daf_loadmore_scope_id' ) === null && isset( $json_params['daf_loadmore_scope_id'] ) ) {
                $request->set_param( 'daf_loadmore_scope_id', absint( $json_params['daf_loadmore_scope_id'] ) );
            }
        }
        if ( $request->get_param( 'page' ) === null || $request->get_param( 'postnumber' ) === null || $request->get_param( 'exclude_posts' ) === null ) {
            $raw = $request->get_body();
            if ( ! empty( $raw ) ) {
                $decoded = json_decode( $raw, true );
                if ( is_array( $decoded ) ) {
                    if ( $request->get_param( 'page' ) === null && isset( $decoded['page'] ) ) {
                        $request->set_param( 'page', absint( $decoded['page'] ) );
                    }
                    if ( $request->get_param( 'postnumber' ) === null && isset( $decoded['postnumber'] ) ) {
                        $request->set_param( 'postnumber', $decoded['postnumber'] );
                    }
                    if ( $request->get_param( 'exclude_posts' ) === null && isset( $decoded['exclude_posts'] ) ) {
                        $request->set_param( 'exclude_posts', is_string( $decoded['exclude_posts'] ) ? $decoded['exclude_posts'] : '' );
                    }
                    if ( $request->get_param( 'daf_loadmore_scope_id' ) === null && isset( $decoded['daf_loadmore_scope_id'] ) ) {
                        $request->set_param( 'daf_loadmore_scope_id', absint( $decoded['daf_loadmore_scope_id'] ) );
                    }
                    if ( isset( $decoded['debug'] ) && $request->get_param( 'debug' ) === null ) {
                        $request->set_param( 'debug', $decoded['debug'] );
                    }
                }
            }
        }
    }

    // Full loop query JSON must survive JSON POST bodies; without it, meta_query/tax constraints are lost on load more.
    if ( function_exists( 'daf_rest_merge_loadmore_query_from_json_body' ) ) {
        daf_rest_merge_loadmore_query_from_json_body( $request );
    }

    // Per-loop CSS/HTML class namespace: multiple Load More modules on one page must not share the same
    // et_pb_df_ajax_filter_* tokens (client sends daf_loadmore_scope_id and/or daf_filter_scope_id). WP paged stays in $page_ind.
    $class_scope_id = function_exists( 'daf_rest_resolve_loop_class_scope_id' ) ? daf_rest_resolve_loop_class_scope_id( $request ) : max( 1, absint( $request->get_param( 'daf_loadmore_scope_id' ) ) );

    // Re-check debug so logging works when debug was only in JSON body
    if ( $request->get_param( 'debug' ) == '1' ) {
        $log_loadmore_processing = true;
    }

    // Check if merged code is enabled (default: true for new installs)
    // This allows users to revert to legacy code if issues occur
    $daf_settings = get_option('daf_cache_settings', array());
    $use_merged_code = isset($daf_settings['daf_loadmore_use_merged_code']) 
        ? (bool) $daf_settings['daf_loadmore_use_merged_code'] 
        : true; // Default to true (use merged code)

    // PHASE 7: Set ACF REST context flag for proper ACF field resolution
    // This flag enables daf_resolve_custom_field_in_rest_context() to work correctly
    // Only set in merged code mode - legacy mode doesn't support ACF properly
    if ($use_merged_code) {
        $GLOBALS['daf_frontend_rest_context'] = true;
    }

    // Membership/content access can vary per user session. Never serve cached
    // HTML to authenticated users to avoid replaying guest-only restricted output.
    $daf_is_authenticated_request = is_user_logged_in();

    // Generate a unique cache key based on query parameters
    // Include layoutid in cache key to prevent layout mixing when user changes loop layout/template
    // Without layoutid, changing from "Custom Loop Layout" to "Loop Template" would return cached results
    // with the old layout because the cache key only included query + page
    // Include groupping_taxonomy in cache key to prevent grouping state mixing when user changes group-by-taxonomy setting
    if ( ( null !== $request->get_param( 'query' ) ) && ( null !== $request->get_param( 'page' ) ) )  {
        $query = ( null !== $request->get_param( 'query' ) ) ? sanitize_text_field( wp_unslash( $request->get_param( 'query' ) ) ) : '';
        $page = ( null !== $request->get_param( 'page' ) ) ? absint( $request->get_param( 'page' ) ) : 1;  // Ensure page is an integer
        
        // Get layoutid early for cache key - this determines which template/layout is used to render posts
        // Different layouts must have different cache keys to prevent layout mixing
        $layoutid_for_cache = !empty($request->get_param('layoutid')) ? sanitize_text_field($request->get_param('layoutid')) : 'none';
        
        // Get groupping_taxonomy early for cache key - this determines how posts are grouped by taxonomy
        // Different grouping settings must have different cache keys to prevent grouping state mixing
        $groupping_taxonomy_for_cache = !empty($request->get_param('groupping_taxonomy')) ? sanitize_key($request->get_param('groupping_taxonomy')) : 'none';

        // Include exclude_posts in cache key when present - when exclude_posts is used we force paged=1
        // and post__not_in, so different exclude lists must not share the same cached result
        $exclude_posts_for_cache = $request->get_param( 'exclude_posts' );
        $exclude_posts_for_cache = ( null !== $exclude_posts_for_cache && '' !== $exclude_posts_for_cache )
            ? sanitize_text_field( wp_unslash( $exclude_posts_for_cache ) )
            : '';

        $cache_data = json_decode( $query );
        if ( is_object( $cache_data ) ) {
            $cache_data->paged = $page;
            $cache_data->layoutid = $layoutid_for_cache; // Include layoutid in cache data
            $cache_data->groupping_taxonomy = $groupping_taxonomy_for_cache; // Include groupping_taxonomy in cache data
            $cache_data->exclude_posts = $exclude_posts_for_cache; // Include exclude_posts so cache key varies per exclude list
            $cache_data->daf_loadmore_scope_id = max( 1, absint( $request->get_param( 'daf_loadmore_scope_id' ) ) );
        }
        $cache_key = 'daf_cache_key_filter_loadmore_ajax_' . md5( json_encode( $cache_data ) );
        $daf_cache_setting = get_option( 'daf_cache_settings', false );
        $daf_cache = isset( $daf_cache_setting['daf_cache'] ) ? $daf_cache_setting['daf_cache'] : 'true';
    
        if ( ! $daf_is_authenticated_request && ( $daf_cache === 'on' || $daf_cache === 'true' ) ) {
            $cached_result = daf_get_cache( $cache_key );
            if ( $cached_result !== false && ! empty( $cached_result ) ) {
                wp_send_json( $cached_result );
                wp_die();
            }
        }
    }

    

    $domain_name = '';

    if (defined('DE_DB_WOO_VERSION')) {
        $domain_name = 'divi-bodyshop-woocommerce';
    } else if (defined('DE_DMACH_VERSION')) {
        $domain_name = 'divi-machine';
    } else {
        $domain_name = 'divi-filter';
    }

    // WPML/Polylang - switch language to ensure correct language filtering
    // This prevents duplicate posts from other languages appearing in loadmore results
    $language = $request->get_param( 'lang' );
    if ( ! empty( $language ) ) {
        $language = sanitize_text_field( $language );
        // Normalize common language codes
        if ( $language == 'en-US' || $language == 'en-GB' ) {
            $language = 'en';
        }
        
        // Check if WPML is active and switch the language
        if ( defined( 'ICL_LANGUAGE_CODE' ) && function_exists( 'icl_object_id' ) ) {
            global $sitepress;
            if ( $sitepress && method_exists( $sitepress, 'switch_lang' ) ) {
                $sitepress->switch_lang( $language );
                if ( $daf_debug ) {
                    $debug_log['wpml_language_switch'] = array(
                        'requested_lang' => $language,
                        'switched' => true,
                        'current_lang' => defined( 'ICL_LANGUAGE_CODE' ) ? ICL_LANGUAGE_CODE : 'unknown'
                    );
                }
            }
        }
        
        // Check if Polylang is active and switch the language
        if ( function_exists( 'pll_current_language' ) && function_exists( 'PLL' ) ) {
            PLL()->curlang = PLL()->model->get_language( $language );
            if ( $daf_debug ) {
                $debug_log['polylang_language_switch'] = array(
                    'requested_lang' => $language,
                    'switched' => true
                );
            }
        }
    }

    // FOX/WOOCS Currency Switcher - set currency from request for native support
    // This works when FOX adds 'divi-ajax-filter' to their $allow array
    $woocs_currency = $request->get_param( 'woocs_currency' );
    if ( ! empty( $woocs_currency ) ) {
        global $WOOCS;
        $woocs_currency = sanitize_text_field( $woocs_currency );
        if ( isset( $WOOCS ) && is_object( $WOOCS ) ) {
            if ( method_exists( $WOOCS, 'set_currency' ) ) {
                $WOOCS->set_currency( $woocs_currency );
            }
            if ( property_exists( $WOOCS, 'current_currency' ) ) {
                $WOOCS->current_currency = $woocs_currency;
            }
        }
    }

    if ( function_exists( 'daf_rest_bootstrap_wwp_wholesale_context' ) ) {
        daf_rest_bootstrap_wwp_wholesale_context( $request );
    }

    $divi_machine_options = maybe_unserialize(get_option('divi-machine_options'));

    ob_start();
    $filter_item_name_array = array();
    $filter_item_name_collate = array();

    // ============================================
    // PHASE 2: Query Argument Handling
    // ============================================
    // Merge filter's comprehensive query argument processing into loadmore
    // Legacy mode: Simple json_decode with basic post type detection
    // Merged mode: Filter's comprehensive handling with category/tag filtering, 
    //              reset handling, ACF support, and robust post type detection
    // ============================================

    if (!$use_merged_code) {
        // LEGACY CODE - Keep existing query argument handling unchanged
        // prepare our arguments for the query
        if (null !== $request->get_param( 'query' )) {
            $args = json_decode(stripslashes(html_entity_decode($request->get_param('query'))), true);  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
        }

        if (isset($args['offset']) && $args['offset'] == 0) {
            unset($args['offset']);
        }
        $page_param_legacy = $request->get_param( 'page' );
        if ( null !== $page_param_legacy ) {
            $args['paged'] = $page_ind = absint( $page_param_legacy ) + 1;
        }
        $args['post_status'] = 'publish';
        $layoutid = !empty($request->get_param('layoutid')) ? sanitize_text_field($request->get_param('layoutid')) : '';
        $posttype = !empty($request->get_param('posttype')) ? sanitize_text_field($request->get_param('posttype')) : '';
        
        // FIRST PRIORITY: Ensure post_type is set from posttype parameter (from data-posttype attribute)
        // This should override what's in the query args, as data-posttype is the highest priority source
        if (!empty($posttype)) {
            $args['post_type'] = $posttype;
        }
    } else {
        // NEW MERGED CODE - From filter/REST.php lines 185-820
        // Comprehensive query argument handling with category/tag filtering, reset handling, 
        // ACF custom database table support, and robust post type detection
        
        $query = $request->get_param('query');
        $query_decode_debug = array();
        $decoded_query_args = array();
        $filter_item_val = sanitize_text_field($request->get_param('filter_item_val'));
        $filter_item_id = $request->get_param('filter_item_id');
        $filter_item_name = $request->get_param('filter_item_name');
        $filter_input_type = $request->get_param('filter_input_type');
        $filter_item_name_array = array();
        $filter_item_name_collate = array();
        
        // Sanitize and decode JSON query with comprehensive filtering
        if ($query) {
            if ( function_exists( 'daf_decode_loop_query_json' ) ) {
                $args = daf_decode_loop_query_json( $query, $query_decode_debug );
            } else {
                $args = json_decode( stripslashes( html_entity_decode( $query ) ), true );
                $query_decode_debug = array(
                    'strategy' => 'legacy_stripslashes_html_entity',
                    'error'    => json_last_error() === JSON_ERROR_NONE ? 'none' : json_last_error_msg(),
                );
            }
            if ( is_array( $args ) ) {
                $decoded_query_args = $args;
            } else {
                $args = array();
            }
            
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

            if ( is_array( $args ) && function_exists( 'daf_sanitize_decoded_wp_query_meta_query' ) ) {
                daf_sanitize_decoded_wp_query_meta_query( $args );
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
            $debug_log['2_query_decode'] = array(
                'query_present' => !empty($query),
                'query_type' => gettype($query),
                'query_length' => is_string($query) ? strlen($query) : 0,
                'query_preview' => is_string($query) ? substr($query, 0, 220) : 'NOT STRING',
                'decode' => $query_decode_debug,
                'decoded_keys_sample' => is_array($decoded_query_args) ? array_slice(array_keys($decoded_query_args), 0, 20) : array(),
                'decoded_has_post_type' => is_array($decoded_query_args) && isset($decoded_query_args['post_type']),
                'decoded_has_tax_query' => is_array($decoded_query_args) && isset($decoded_query_args['tax_query']),
                'decoded_has_meta_query' => is_array($decoded_query_args) && isset($decoded_query_args['meta_query']),
            );
        }

        // Note: JS joins these arrays with ", " (comma+space), so we must split on ", " to preserve
        // values that contain commas (e.g., OR filter values like "mars,earth" for multi-select checkboxes)
        if(isset($filter_item_id)){
            $filter_item_id_array = explode(', ', $filter_item_id);
        }
        if(isset($filter_item_name)){
            $filter_item_name_array = explode(', ', $filter_item_name);
        }
        if(isset($filter_item_val)){
            $filter_item_val_array = explode(', ', $filter_item_val);
        }
        if(isset($filter_input_type)){
            $filter_input_type_array = explode(', ', $filter_input_type);
        }

        if ( null !== $request->get_param('exclude_posts') ) {
            $exclude_raw = sanitize_text_field( $request->get_param('exclude_posts') );
            if ( $exclude_raw !== '' ) {
                $incoming_exclude = array_filter( array_map( 'absint', explode( ',', $exclude_raw ) ) );
                $existing_exclude = array();
                if ( isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ) {
                    $existing_exclude = array_filter( array_map( 'absint', $args['post__not_in'] ) );
                }

                // If decoded query already constrains results via post__in, applying post__not_in can
                // accidentally exclude the entire allowed set (observed in some D5 loop configs).
                // In that case, shrink post__in instead of adding post__not_in.
                if ( isset( $args['post__in'] ) && is_array( $args['post__in'] ) && ! empty( $args['post__in'] ) ) {
                    $post_in = array_filter( array_map( 'absint', $args['post__in'] ) );
                    $args['post__in'] = array_values( array_diff( $post_in, $incoming_exclude ) );
                } else {
                    // Keep both decoded-query exclusions and request exclusions to prevent repeat posts.
                    $args['post__not_in'] = array_values( array_unique( array_merge( $existing_exclude, $incoming_exclude ) ) );
                }
            }
        }

        // LOADMORE-SPECIFIC: Do NOT clear taxonomy/filter-related args from the decoded query.
        // This clearing logic was ported from filter/REST.php where it handles filter resets
        // (empty filter_item_val = user clicked "reset all filters"). However, in the loadmore
        // context, the absence of filter_item_val is NORMAL — the loadmore JS never sends
        // filter_item_val/filter_item_id/filter_item_name. Instead, the active filter state
        // is already encoded in the 'query' parameter (from data-filter-var, which the filter
        // endpoint updates after each filter action). Clearing tax_query/meta_query here would
        // break "load more after filtering" by discarding the filter's taxonomy constraints.
        $daf_reset_was_archive_query = false;
        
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

        $decoded_multi_post_type = isset( $args['post_type'] ) && function_exists( 'daf_rest_decoded_post_type_is_multi' ) && daf_rest_decoded_post_type_is_multi( $args['post_type'] );
        if ( $decoded_multi_post_type ) {
            $post_type_found = true;
            $post_type_source = 'decoded_query_args_multi';
        }

        // FIRST PRIORITY (single-type and fallbacks): data-posttype request param from JS
        $posttype_param = $request->get_param('posttype');
        if ( ! $post_type_found && ! empty( $posttype_param ) && ! $is_post_type_empty( $posttype_param ) ) {
            $args['post_type'] = $posttype_param;
            $post_type_found = true;
            $post_type_source = 'data_posttype_attr';
        }

        // Second: check if post_type exists in decoded args (from data-filter-var)
        if ( ! $post_type_found && isset( $args['post_type'] ) && ! $is_post_type_empty( $args['post_type'] ) ) {
            $post_type_found = true;
            $post_type_source = 'decoded_query_args';
        }
        
        // If not found, check the query parameter directly (data-filter-var as raw string)
        if (!$post_type_found && $query) {
            $temp_args = is_array($decoded_query_args) ? $decoded_query_args : array();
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
        if ($log_loadmore_processing) {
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
            $query_tax_query_present = false;
            $query_tax_query_items = 0;
            if ($query) {
                $query_test = is_array($decoded_query_args) ? $decoded_query_args : array();
                if (is_array($query_test) && isset($query_test['post_type'])) {
                    $query_post_type = $query_test['post_type'];
                }
                if (is_array($query_test) && isset($query_test['tax_query']) && is_array($query_test['tax_query'])) {
                    $query_tax_query_present = true;
                    foreach ($query_test['tax_query'] as $tax_key => $tax_item) {
                        if ($tax_key !== 'relation' && is_array($tax_item) && !empty($tax_item['taxonomy'])) {
                            $query_tax_query_items++;
                        }
                    }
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
                'query_tax_query_present' => $query_tax_query_present,
                'query_tax_query_items' => $query_tax_query_items,
                'loop_var_exists' => !empty($request->get_param('loop_var')),
                'loop_var_status' => $loop_var_debug,
                'loop_var_post_type' => $loop_var_post_type,
            );
        }
        
        // Fallback to 'post' if still not set
        if (!$post_type_found || $is_post_type_empty($args['post_type'] ?? null)) {
            $args['post_type'] = 'post';
            if ($log_loadmore_processing) {
                $debug_log['post_type_detection']['fallback_to_post'] = true;
                $debug_log['post_type_detection']['warning'] = 'Post type defaulted to "post" - checked: data-posttype attr, query args, query param, loop_var, initial_post_ids';
            }
        }
        
        // Normalize placeholder post types from frontend (auto-detect/autodetect) to real WP post types.
        // Keep this aligned with get_count/filter behavior so pagination and load more resolve the same query.
        $placeholder_post_types = array( 'auto-detect', 'autodetect', 'auto_detect', 'auto', 'detect', '' );
        $posttype_raw = $args['post_type'] ?? 'post';
        $posttype_list = is_array( $posttype_raw ) ? $posttype_raw : array( $posttype_raw );
        $posttype_list = array_map( 'trim', array_map( 'strval', $posttype_list ) );
        $posttype_list = array_values( array_filter( $posttype_list, function( $pt ) use ( $placeholder_post_types ) {
            return ! in_array( strtolower( $pt ), $placeholder_post_types, true );
        } ) );

        // Fallback to decoded query post_type if current resolved source contains placeholders only.
        if ( empty( $posttype_list ) && ! empty( $query ) ) {
            $query_args_for_posttype = is_array( $decoded_query_args ) ? $decoded_query_args : array();
            if ( is_array( $query_args_for_posttype ) && isset( $query_args_for_posttype['post_type'] ) ) {
                $query_posttype = is_array( $query_args_for_posttype['post_type'] )
                    ? $query_args_for_posttype['post_type']
                    : array( $query_args_for_posttype['post_type'] );
                $query_posttype = array_map( 'trim', array_map( 'strval', $query_posttype ) );
                $query_posttype = array_values( array_filter( $query_posttype, function( $pt ) use ( $placeholder_post_types ) {
                    return ! in_array( strtolower( $pt ), $placeholder_post_types, true );
                } ) );
                if ( ! empty( $query_posttype ) ) {
                    $posttype_list = $query_posttype;
                }
            }
        }

        // Last fallback to request posttype param when it contains usable values.
        if ( empty( $posttype_list ) ) {
            $posttype_param = $request->get_param( 'posttype' );
            if ( ! empty( $posttype_param ) && is_string( $posttype_param ) ) {
                $posttype_from_param = array_map( 'trim', explode( ',', $posttype_param ) );
                $posttype_from_param = array_values( array_filter( $posttype_from_param, function( $pt ) use ( $placeholder_post_types ) {
                    return ! in_array( strtolower( $pt ), $placeholder_post_types, true );
                } ) );
                if ( ! empty( $posttype_from_param ) ) {
                    $posttype_list = $posttype_from_param;
                }
            }
        }

        if ( function_exists( 'daf_rest_expand_posttype_list_hyphen_tokens' ) ) {
            $posttype_list = daf_rest_expand_posttype_list_hyphen_tokens( $posttype_list );
        }

        if ( empty( $posttype_list ) ) {
            $posttype_list = array( 'post' );
        }

        $args['post_type'] = $posttype_list;

        // Get posttype from args (may be array or string)
        $posttype_from_args = $args['post_type'];
        $post_type = is_array($posttype_from_args) ? $posttype_from_args[0] : $posttype_from_args; // Default fallback for single post type usage
        
        // Convert posttype to string format for compatibility with existing loadmore code
        // (later code expects string format for comparisons and explode operations)
        if (is_array($posttype_from_args)) {
            $posttype = implode(',', $posttype_from_args);
        } else {
            $posttype = $posttype_from_args;
        }
        
        // PRESERVE: Loadmore's page increment logic
        if (isset($args['offset']) && $args['offset'] == 0) {
            unset($args['offset']);
        }
        $exclude_posts_param = $request->get_param( 'exclude_posts' );
        $has_exclude_posts = ( $exclude_posts_param !== null && $exclude_posts_param !== '' && trim( (string) $exclude_posts_param ) !== '' );
        $page_param = $request->get_param( 'page' );
        $page_ind = 1;
        if ( $has_exclude_posts ) {
            // Exclude-mode and offset don't mix well: offsets from initial/base queries can skip
            // the remaining pool after exclusions and produce false "no results".
            if ( isset( $args['offset'] ) ) {
                unset( $args['offset'] );
            }

            // Client sent IDs already on the page: return the next batch (first page excluding those IDs). Prevents duplicates on D4 where the initial list can be driven by WooCommerce (e.g. 12 per page) while the module's Post Number is 3; on D5 the loop is fully controlled by the builder so first-page count matches.
            $args['paged'] = 1;
        } elseif ( null !== $page_param ) {
            $args['paged'] = $page_ind = absint( $page_param ) + 1;
        }
        $args['post_status'] = 'publish';
        
        // Get layoutid and other loadmore-specific parameters
        $layoutid = !empty($request->get_param('layoutid')) ? sanitize_text_field($request->get_param('layoutid')) : '';
        
        // get_object_taxonomies() accepts array, but for single post type, pass as string for better compatibility
        // For single post type, pass as string; for multiple, pass as array
        // Use the original array format from args for taxonomy functions
        $posttype_for_taxonomies = is_array($posttype_from_args) && count($posttype_from_args) === 1 ? $posttype_from_args[0] : $posttype_from_args;
        $post_taxonomies = get_object_taxonomies($posttype_for_taxonomies);
        
        // Log available taxonomies when debug param is sent
        if ($log_loadmore_processing) {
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
        
        // Ensure $args['post_type'] is an array for WP_Query (WP_Query expects array for multiple post types)
        if (!is_array($args['post_type'])) {
            $args['post_type'] = array($args['post_type']);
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
        
        // Loadmore must preserve decoded query constraints from data-filter-var.
        // If tax_query already exists in decoded args, never clear it here.
        if ($has_filter_values && empty($args['tax_query'])) {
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
    }

    // WooCommerce: always hide out-of-stock and exclude-from-catalog on product loops (SUP-23375: loadmore was not applying this).
    $loadmore_posttype = isset( $args['post_type'] ) ? (array) $args['post_type'] : array();
    if ( class_exists( 'woocommerce' ) && ( in_array( 'product', $loadmore_posttype ) || in_array( 'product_variation', $loadmore_posttype ) ) ) {
        $product_visibility_terms = wc_get_product_visibility_term_ids();
        $product_visibility_not_in = array( $product_visibility_terms['exclude-from-catalog'] );
        if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
            $product_visibility_not_in[] = $product_visibility_terms['outofstock'];
        }
        if ( ! empty( $product_visibility_not_in ) ) {
            if ( ! isset( $args['tax_query'] ) || ! is_array( $args['tax_query'] ) ) {
                $args['tax_query'] = array();
            }
            $args['tax_query'][] = array(
                'taxonomy' => 'product_visibility',
                'field'    => 'term_taxonomy_id',
                'terms'    => $product_visibility_not_in,
                'operator' => 'NOT IN',
            );
        }
    }

    $noresults = !empty($request->get_param('noresults')) ? sanitize_text_field($request->get_param('noresults')) : '';
    $no_results_text = !empty($request->get_param('no_results_text')) ? sanitize_text_field($request->get_param('no_results_text')) : '';
    $sortorder = !empty($request->get_param('sortorder')) ? sanitize_text_field($request->get_param('sortorder')) : '';
    $sortasc = !empty($request->get_param('sortasc')) ? sanitize_text_field($request->get_param('sortasc')) : '';
    $gridstyle = !empty($request->get_param('gridstyle')) ? sanitize_text_field($request->get_param('gridstyle')) : '';
    $columnscount = !empty($request->get_param('columnscount')) ? sanitize_text_field($request->get_param('columnscount')) : '';
    $postnumber = !empty($request->get_param('postnumber')) ? sanitize_text_field($request->get_param('postnumber')) : '';
    $args['posts_per_page'] = $postnumber;
    $link_whole_gird = !empty($request->get_param('link_wholegrid')) ? sanitize_text_field($request->get_param('link_wholegrid')) : '';
    $link_wholegrid_external = !empty($request->get_param('link_wholegrid_external')) ? sanitize_text_field($request->get_param('link_wholegrid_external')) : '';
    $link_wholegrid_external_acf = !empty($request->get_param('link_wholegrid_external_acf')) ? sanitize_text_field($request->get_param('link_wholegrid_external_acf')) : '';
    $resultcount = !empty($request->get_param('resultcount')) ? sanitize_text_field($request->get_param('resultcount')) : '';
    // Archive Loop only uses top/bottom; legacy default "left" skipped bc_result_count generation entirely.
    $countposition = !empty($request->get_param('countposition')) ? sanitize_text_field($request->get_param('countposition')) : 'top';
    if ( 'top' !== $countposition && 'bottom' !== $countposition ) {
        $countposition = 'top';
    }

    
    $shortcode_name = !empty($request->get_param('shortcode_name')) ? sanitize_text_field($request->get_param('shortcode_name')) : '[de_loop_template_shortcode]';
    
    $loadmoretext = !empty($request->get_param('loadmoretext')) ? sanitize_text_field($request->get_param('loadmoretext')) : '';
    $loadmoretextloading = !empty($request->get_param('loadmoretextloading')) ? sanitize_text_field($request->get_param('loadmoretextloading')) : '';
    $loadmore_icon = !empty($request->get_param('loadmore_icon')) ? sanitize_text_field($request->get_param('loadmore_icon')) : '';
    $is_loadmore = !empty($request->get_param('is_loadmore')) ? sanitize_text_field($request->get_param('is_loadmore')) : '';
    $has_map = !empty($request->get_param('has_map')) ? sanitize_text_field($request->get_param('has_map')) : '';
    $map_all_posts = !empty($request->get_param('map_all_posts')) ? sanitize_text_field($request->get_param('map_all_posts')) : 'off';
    $map_selector = !empty($request->get_param('map_selector')) ? sanitize_text_field($request->get_param('map_selector')) : '';
    $marker_layout = !empty($request->get_param('marker_layout')) ? sanitize_text_field($request->get_param('marker_layout')) : '';
    
    $result_count_single_text = !empty($request->get_param('result_count_single_text')) ? sanitize_text_field($request->get_param('result_count_single_text')) : __('Showing the only result', 'divi-machine');
    // translators: %d: total number of results.
    $result_count_all_text = !empty($request->get_param('result_count_all_text')) ? sanitize_text_field($request->get_param('result_count_all_text')) : __('Showing all %d results', 'divi-machine');
    // translators: %1$d: first result number, %2$d: last result number, %3$d: total results.
    $result_count_pagination_text = !empty($request->get_param('result_count_pagination_text')) ? sanitize_text_field($request->get_param('result_count_pagination_text')) : __('Showing %1$d–%2$d of %3$d results', 'divi-machine');

    $dmach_map_acf = !empty($divi_machine_options['dmach_map_acf']) ? $divi_machine_options['dmach_map_acf'] : '';
    $dmach_post_type = !empty($divi_machine_options['dmach_post_type']) ? $divi_machine_options['dmach_post_type'] : '';

    $dmach_post_type_custom = !empty($divi_machine_options['dmach_post_type_custom'])?$divi_machine_options['dmach_post_type_custom']:'';

    // get loop_var 
    $loop_var_get = !empty($request->get_param('loop_var')) ? sanitize_text_field($request->get_param('loop_var')) : 'nothing';
    $loop_var = json_decode(stripslashes($loop_var_get), true);
    // get loop_templates in the loop_var
    
    $cat_loop_style = !empty($loop_var['loop_style'])?$loop_var['loop_style']:'custom_loop_layout';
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


    $groupping_taxonomy = ( null !== $request->get_param( 'groupping_taxonomy' ) ) ? sanitize_text_field( $request->get_param( 'groupping_taxonomy' ) ) : '';
    // Ensure this is an integer so strict comparisons (!==) work reliably.
    $last_grouping_term_id = ( null !== $request->get_param( 'last_grouping_term_id' ) ) ? absint( $request->get_param( 'last_grouping_term_id' ) ) : 0;
    
    // if the post type is product
    $show_variations = 'no';
    if ($posttype == 'product') {
        $loop_templates = !empty($loop_var['loop_templates'])?$loop_var['loop_templates']:'product-default';
        if ( isset( $loop_var['show_variations'] ) && $loop_var['show_variations'] != '' ) {
            $show_variations = $loop_var['show_variations'];    
        } 
    } else {
        $loop_templates = !empty($loop_var['loop_templates'])?$loop_var['loop_templates']:'divi-blog';
    }

    if ($dmach_post_type_custom !== "") {
      $dmach_post_type = $dmach_post_type_custom;
    }

    $_GET['orderby'] = !empty($args['orderby']) ? $args['orderby'] : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Setting WooCommerce orderby parameter in REST context

    $posttype = explode(',', $posttype);

    if ( !is_array( $posttype ) ) {
        $posttype = array( $posttype );
    }

    // ============================================
    // PHASE 5: Sorting Logic
    // ============================================
    // Merge filter's comprehensive sorting logic into loadmore
    // Legacy mode: Simple WooCommerce and standard WordPress sorting
    // Merged mode: Filter's comprehensive sorting with ACF support, custom fields,
    //              preserved orderby logic, and advanced meta_query handling
    // ============================================

    if (!$use_merged_code) {
        // LEGACY CODE - Keep existing sorting unchanged
        // Apply sorting for all post types (not just WooCommerce)
        // This ensures sortorder and sortasc are properly applied to the query
        if ( !empty($sortorder) ) {
            if ($daf_debug) {
                $debug_log['sorting_params'] = array(
                    'sortorder' => $sortorder,
                    'sortasc' => $sortasc,
                    'posttype' => $posttype,
                    'args_orderby_before' => isset($args['orderby']) ? $args['orderby'] : 'NOT SET',
                    'args_order_before' => isset($args['order']) ? $args['order'] : 'NOT SET',
                );
            }

            // Handle WooCommerce products
            if ( function_exists( 'WC' ) && WC() instanceof \WooCommerce && ( in_array('product', $posttype ) || in_array( 'product_variation', $posttype ) ) ){
                if ( in_array($sortorder, array("date", "relevance", "ID", "menu_order", "name", "modified", "title", "popularity", "rating", "price", "product_price") ) ){
                    // Convert product_price to price
                    if ($sortorder == 'product_price') {
                        $sortorder = 'price';
                    }
                    
                    // Handle price sorting - use meta_value_num for proper numeric ordering
                    if ($sortorder == 'price') {
                        $args['meta_key'] = '_price';
                        $args['orderby'] = 'meta_value_num';
                        $args['order'] = $sortasc;
                        // Set $_GET['orderby'] for WooCommerce compatibility
                        $_GET['orderby'] = ($sortasc == 'desc') ? 'price-desc' : 'price'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                    } else {
                        // Handle other WooCommerce sorting options (popularity, rating, date, etc.)
                        // Set $_GET['orderby'] for WooCommerce to read
                        $_GET['orderby'] = $sortorder; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        // Pass sortorder and sortasc directly (NOT $args which may be empty)
                        $order_by = WC()->query->get_catalog_ordering_args($sortorder, $sortasc);
                        $args = array_merge($args, $order_by);
                    }
                    
                    if ($daf_debug) {
                        $debug_log['wc_sorting_applied'] = array(
                            'sortorder' => $sortorder,
                            'sortasc' => $sortasc,
                            'args_orderby' => isset($args['orderby']) ? $args['orderby'] : 'NOT SET',
                            'args_order' => isset($args['order']) ? $args['order'] : 'NOT SET',
                            'args_meta_key' => isset($args['meta_key']) ? $args['meta_key'] : 'NOT SET',
                            'get_orderby' => isset($_GET['orderby']) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'NOT SET', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Debug logging only
                        );
                    }
                }
            } 
            // Handle non-WooCommerce post types - apply sorting directly
            else if ( in_array( $sortorder, array("date", "relevance", "ID", "rand", "menu_order", "name", "modified", "title", "popularity", "rating" ) ) ) {
                $args['orderby'] = $sortorder;
                $args['order'] = $sortasc;
                
                // Handle special cases
                if ($sortorder == "rand") {
                    $args['orderby'] = 'rand(' . wp_rand() . ')';
                }
                
                if ($daf_debug) {
                    $debug_log['sorting_applied'] = array(
                        'orderby' => $args['orderby'],
                        'order' => $args['order'],
                        'note' => 'Applied sorting for non-WooCommerce post type'
                    );
                }
            }
            
            if ($daf_debug) {
                $debug_log['sorting_final'] = array(
                    'args_orderby_after' => isset($args['orderby']) ? $args['orderby'] : 'NOT SET',
                    'args_order_after' => isset($args['order']) ? $args['order'] : 'NOT SET',
                );
            }
        } else if ($daf_debug) {
            $debug_log['sorting_skipped'] = array(
                'reason' => 'sortorder is empty',
                'sortorder' => $sortorder,
                'sortasc' => $sortasc
            );
        }
    } else {
        // NEW MERGED CODE - From filter/REST.php lines 2812-3042
        // Comprehensive sorting logic with ACF support, custom fields, and preserved orderby
        
        // Initialize variables that may not exist in loadmore
        $orderby_param = !empty($request->get_param('orderby_param')) ? sanitize_text_field($request->get_param('orderby_param')) : '';
        $looptype = !empty($request->get_param('looptype')) ? sanitize_text_field($request->get_param('looptype')) : '';
        $get_saved_types = !empty($request->get_param('saved_types')) ? sanitize_text_field($request->get_param('saved_types')) : '';
        $sorttype = !empty($request->get_param('sorttype')) ? sanitize_text_field($request->get_param('sorttype')) : '';
        
        // Initialize meta_query array if not exists
        if (!isset($meta_query) || !is_array($meta_query)) {
            $meta_query = array();
        }
        
        // Handle JSON decoding of sortorder (filter's approach)
        $sortorder_origin = !empty($request->get_param('sortorder')) ? stripslashes(sanitize_text_field($request->get_param('sortorder'))) : '';
        $sortorder_decoded = json_decode($sortorder_origin, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Not JSON, use as-is
            $sortorder = $sortorder_origin;
        } else {
            // JSON decoded successfully
            $sortorder = $sortorder_decoded;
        }
        
        // Preserve orderby/order from decoded query when onload values are applied (reset scenario)
        // This logic is simplified for loadmore (no onload values typically)
        $preserve_order = false;
        $preserved_orderby = null;
        $preserved_order = null;
        
        // Set $_GET['orderby'] for WooCommerce compatibility
        $_GET['orderby'] = !empty($orderby_param) ? $orderby_param : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Setting WooCommerce orderby parameter in REST context
        
        if (!is_array($sortorder)) {
            // Convert product_price to price for WooCommerce
            if ($sortorder == 'product_price' && class_exists('woocommerce')) {
                $sortorder = 'price';
            }
            
            // Handle standard WordPress and WooCommerce sorting options
            if (in_array($sortorder, array("date", "relevance", "ID", "rand", "menu_order", "name", "modified", "title", "popularity", "rating"))
                || ($sortorder == 'price' && class_exists('woocommerce') && (in_array('product', $posttype) || in_array('product_variation', $posttype)))) {
                
                $args1 = array(
                    'post_type' => $posttype,
                    'post_status' => 'publish',
                    'orderby' => $sortorder,
                    'order' => $sortasc
                );
                
                // If preserving order from decoded query, don't override it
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
                
                // Set $_GET['orderby'] for WooCommerce compatibility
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
                
                // Handle random sorting
                if ($sortorder == "rand") {
                    $args['orderby'] = 'rand(' . wp_rand() . ')';
                }
                
            } else if ($sortorder == 'acf_date_picker') {
                // ACF Date Picker sorting
                $acf_date_picker_field = null;
                $acf_date_picker_method = null;
                
                if (null !== $request->get_param('acf_order_field')) {
                    $acf_date_picker_field = sanitize_text_field($request->get_param('acf_order_field'));
                }
                
                if (null !== $request->get_param('acf_order_method')) {
                    $acf_date_picker_method = sanitize_text_field($request->get_param('acf_order_method'));
                }
                
                if (isset($acf_date_picker_field)) {
                    $acf_get = get_field_object($acf_date_picker_field);
                }
                
                $field_orderby = 'meta_value_num';
                $meta_type = 'DATE';
                if (isset($acf_get) && $acf_get['type'] == 'date_time_picker') {
                    $field_orderby = 'meta_value';
                    $meta_type = 'DATETIME';
                }
                
                // Remove existing meta_query entries for this field
                if (isset($args['meta_query']) && is_array($args['meta_query'])) {
                    foreach ($args['meta_query'] as $key => $meta) {
                        if (is_array($meta) && !empty($meta['key']) && isset($acf_get) && ($acf_get['name'] == $meta['key'])) {
                            unset($args['meta_query'][$key]);
                        } else if (is_array($meta)) {
                            foreach ($meta as $subkey => $subMeta) {
                                if (is_array($subMeta) && !empty($subMeta['key']) && isset($acf_get) && ($acf_get['name'] == $subMeta['key'])) {
                                    unset($args['meta_query'][$key]);
                                }
                            }
                        }
                    }
                }
                
                if (isset($acf_date_picker_method) && $acf_date_picker_method == 'today_future') {
                    if (isset($acf_get)) {
                        $args['meta_key'] = $acf_get['name'];
                    }
                    $args['orderby'] = array( 'meta_value_num' => 'ASC', 'ID' => 'ASC' );
                    unset( $args['order'] );
                    
                    $meta_query[] = array(
                        'key' => $acf_get['name'],
                        'compare' => '>',
                        'value' => gmdate("Y-m-d"),
                        'type' => 'DATE'
                    );
                    
                } elseif ($acf_date_picker_method == 'today_30') {
                    $args['meta_key'] = $acf_get['name'];
                    $args['orderby'] = array( 'meta_value_num' => 'ASC', 'ID' => 'ASC' );
                    unset( $args['order'] );
                    
                    $meta_query[] = array(
                        'key' => $acf_get['name'],
                        'compare' => '>',
                        'value' => gmdate("Y-m-d"),
                        'type' => 'DATE'
                    );
                    $meta_query[] = array(
                        'key' => $acf_get['name'],
                        'compare' => '<=',
                        'value' => gmdate("Y-m-d", strtotime("+30 days")),
                        'type' => 'DATE'
                    );
                    
                } elseif ($acf_date_picker_method == 'before_today') {
                    $args['meta_key'] = $acf_get['name'];
                    $args['orderby'] = array( 'meta_value_num' => 'ASC', 'ID' => 'ASC' );
                    unset( $args['order'] );
                    
                    $meta_query[] = array(
                        'key' => $acf_get['name'],
                        'compare' => '<=',
                        'value' => gmdate('Y-m-d', strtotime("-1 days")),
                        'type' => $meta_type
                    );
                    if (isset($acf_get) && $acf_get['type'] == 'date_time_picker') {
                        $args['meta_type'] = 'DATETIME';
                    }
                    
                } else {
                    if (isset($acf_get)) {
                        $args['meta_key'] = $acf_get['name'];
                    }
                    $args['orderby'] = array( 'meta_value_num' => $sortasc, 'ID' => 'ASC' );
                    unset( $args['order'] );
                }
                
            } else if (strpos($sortorder, 'rand') === 0) {
                // Random sorting with prefix
                $args['orderby'] = $sortorder;
            } else if (strpos($sortorder, 'menu_order') === 0) {
                // Menu order with prefix
                $args['orderby'] = $sortorder;
            } else if ($looptype == 'wishlist' && !empty($get_saved_types) && in_array($sortasc, explode(',', $get_saved_types))) {
                // Wishlist sorting
                $args['orderby'] = 'post__in';
            } else if ($sortorder == 'acf_field') {
                // ACF Field sorting
                $acf_sort_field = null;
                if (null !== $request->get_param('acf_sort_field')) {
                    $acf_sort_field = sanitize_text_field($request->get_param('acf_sort_field'));
                }
                
                if (isset($acf_sort_field)) {
                    $acf_get = get_field_object($acf_sort_field);
                }
                
                $meta_value_type = 'meta_value';
                if ($sorttype == 'range' || $sorttype == 'num' || $sorttype == 'number') {
                    $meta_value_type = 'meta_value_num';
                }
                
                if (isset($acf_get)) {
                    $args['meta_key'] = $acf_get['name'];
                    $args['orderby'] = $meta_value_type;
                    $args['order'] = $sortasc;
                }
                
            } elseif (strpos($sortorder, ' ') !== false) {
                // Multi-word sortorder
                $sortorder_arr = explode(' ', $sortorder);
                
                if (is_array($sortorder_arr) && count($sortorder_arr) > 1) {
                    $is_default = true;
                    foreach ($sortorder_arr as $key => $sort) {
                        if (!in_array($sort, array("date", "relevance", "ID", "rand", "menu_order", "name", "modified", "title", "popularity", "rating"))
                            && !($sortorder == 'price' && class_exists('woocommerce') && (in_array('product', $posttype) || in_array('product_variation', $posttype)))) {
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
                    $args['order'] = 'DESC';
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
                    if (isset($sorttype) && in_array($sorttype, array('range', 'num', 'number', 'numeric'))) {
                        $meta_value_type = 'meta_value_num';
                    }
                    $args['meta_key'] = $sortorder;
                    $args['orderby'] = $meta_value_type;
                    $args['order'] = !empty($sortasc) ? $sortasc : 'ASC';
                }
            }
        }
        
        // Merge meta_query items into args['meta_query']
        if (!empty($meta_query) && is_array($meta_query)) {
            if (!isset($args['meta_query']) || !is_array($args['meta_query'])) {
                $args['meta_query'] = array();
            }
            $args['meta_query'] = array_merge($args['meta_query'], $meta_query);
        }
        
        // Debug logging for merged sorting
        if ($daf_debug) {
            $debug_log['merged_sorting'] = array(
                'sortorder' => $sortorder,
                'sortasc' => $sortasc,
                'posttype' => $posttype,
                'args_orderby' => isset($args['orderby']) ? $args['orderby'] : 'NOT SET',
                'args_order' => isset($args['order']) ? $args['order'] : 'NOT SET',
                'args_meta_key' => isset($args['meta_key']) ? $args['meta_key'] : 'NOT SET',
                'get_orderby' => isset($_GET['orderby']) ? sanitize_text_field(wp_unslash($_GET['orderby'])) : 'NOT SET', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Debug logging only
            );
        }
    }

    remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_output_all_notices', 10);

    if ((in_array('product', $posttype) || in_array('product_variation', $posttype)) && $layoutid == 'none') {
        $show_rating = !empty($request->get_param('show_rating')) ? sanitize_text_field($request->get_param('show_rating')) : '';
        $show_price = !empty($request->get_param('show_price')) ? sanitize_text_field($request->get_param('show_price')) : '';
        $show_excerpt = !empty($request->get_param('show_excerpt')) ? sanitize_text_field($request->get_param('show_excerpt')) : '';
        $show_add_to_cart = !empty($request->get_param('show_add_to_cart')) ? sanitize_text_field($request->get_param('show_add_to_cart')) : '';

        if ($show_rating == 'off') {
            remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
        }
        if ($show_price == 'off') {
            remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10);
        }
        if ($show_excerpt == 'on') {
            add_action('woocommerce_after_shop_loop_item', 'woocommerce_template_single_excerpt', 8);
        }
        if ($show_add_to_cart == 'on') {
            remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 9);
        }
        if(defined(DE_DF_PATH)) {
            if ($show_featured_image == 'off') {
                remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
            }else{
                add_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
            }
        }

        if (class_exists('db_filter_loop_code')) {
            add_action( 'woocommerce_shop_loop_item_title', array( 'db_filter_loop_code', 'product_details_wrapper_start' ), 0 );
            add_action( 'woocommerce_after_shop_loop_item', array( 'db_filter_loop_code', 'product_details_wrapper_end' ), 10 );

            add_action( 'woocommerce_before_shop_loop_item_title', array( 'db_filter_loop_code', 'product_image_wrapper_start' ), 0 );
            add_action( 'woocommerce_before_shop_loop_item_title', array( 'db_filter_loop_code', 'product_image_wrapper_end' ), 20 );
        }
        else{
            add_action('woocommerce_after_shop_loop_item', 'product_details_wrapper_end', 10);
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
                    product_image_wrapper_with_overlay_end($enable_overlay, html_entity_decode( wp_kses( $loop_templates_overlay_icon, array(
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
                    ) ) ));
                }, 11);
        }
    }

    if ( isset( $args['product_price'] ) && $args['product_price'] != '' ) {
        $price_value = (explode(';', $args['product_price']));

        if (count($price_value) == 1) {
            // Single value means minimum price (show products >= this price)
            $min_filter_price = floatval($price_value[0]);
            $max_filter_price = 999999; // Very high number to represent "no maximum"
        }
        else {
            $max_filter_price = floatval($price_value[1]);
            $min_filter_price = floatval($price_value[0]);
        }

        if ( function_exists('wc_tax_enabled') && wc_tax_enabled() && 'incl' === get_option('woocommerce_tax_display_shop') && !wc_prices_include_tax()) {
            $tax_class = apply_filters('woocommerce_price_filter_widget_tax_class', ''); // Uses standard tax class.
            $tax_rates = WC_Tax::get_rates($tax_class);

            if ($tax_rates) {
                $min_filter_price -= WC_Tax::get_tax_total(WC_Tax::calc_inclusive_tax($min_filter_price, $tax_rates));
                $max_filter_price -= WC_Tax::get_tax_total(WC_Tax::calc_inclusive_tax($max_filter_price, $tax_rates));
            }
        }

        $price_filter_var['is_filter'] = true;
        $price_filter_var['min_price'] = $min_filter_price;
        $price_filter_var['max_price'] = $max_filter_price;
    }

    if ( $groupping_taxonomy != '' ) {
        // Only store the grouping taxonomy here. The SQL clause hook must be attached AFTER
        // we temporarily remove interfering query filters (posts_clauses is one of them).
        $args['groupping_taxonomy'] = $groupping_taxonomy;
    }

    // Temporarily remove third-party query-modifying filters to prevent plugins (SearchWP, 
    // Advanced Post Cache, WPML, etc.) from hijacking query results during AJAX load more.
    // This ensures consistent results between initial page load and infinite scroll pages.
    $saved_filters_loadmore = daf_remove_interfering_filters();

    // Re-attach grouping SQL (group-by-taxonomy) AFTER interfering filters were removed.
    $grouping_taxonomy_for_query = isset( $args['groupping_taxonomy'] ) ? sanitize_key( $args['groupping_taxonomy'] ) : '';
    $grouping_posts_clauses_cb = null;
    if (
        $grouping_taxonomy_for_query !== ''
        && $grouping_taxonomy_for_query !== 'none'
        && taxonomy_exists( $grouping_taxonomy_for_query )
    ) {
        // Scope the SQL hook to the *next* query only (query_posts()).
        // We cannot reliably depend on custom query_vars surviving parse_query,
        // and we must not affect nested queries triggered during rendering.
        $GLOBALS['daf_grouping_sql_state'] = array(
            'active' => true,
            'instance_id' => 0,
            'taxonomy' => $grouping_taxonomy_for_query,
        );

        $grouping_posts_clauses_cb = function( $clauses, $w_query ) {
                global $wpdb;

                if ( empty( $GLOBALS['daf_grouping_sql_state']['active'] ) ) {
                    return $clauses;
                }
                $state = $GLOBALS['daf_grouping_sql_state'];
                $qtax = ! empty( $state['taxonomy'] ) ? sanitize_key( $state['taxonomy'] ) : '';
                if ( $qtax === '' || $qtax === 'none' ) {
                    return $clauses;
                }

                // Bind to the first query that hits this hook after activation.
                $qid = function_exists( 'spl_object_id' ) ? spl_object_id( $w_query ) : 0;
                if ( empty( $state['instance_id'] ) ) {
                    $state['instance_id'] = $qid;
                    $GLOBALS['daf_grouping_sql_state'] = $state;
                } elseif ( $qid && $qid !== (int) $state['instance_id'] ) {
                    return $clauses;
                }

                // IMPORTANT: Posts can have multiple terms in the grouping taxonomy.
                // Joining term_relationships directly would duplicate post rows (one row per term),
                // causing repeated group headings and inconsistent ordering.
                //
                // Instead, join a derived table that selects ONE grouping term per post.
                //
                // IMPORTANT:
                // We choose a deterministic term ID (highest term_id, or parent term_id for hierarchies)
                // so initial page load and load more results stay consistent.
                $clauses['fields'] .= ", g_group.g_term_id as g_term_id, g_terms.name as g_term_name";

                $tax_sql = $wpdb->prepare( '%s', $qtax );
                $derived = "
                    LEFT JOIN (
                        SELECT
                            tr.object_id,
                            MAX(CASE WHEN tt.parent != 0 THEN tt.parent ELSE tt.term_id END) AS g_term_id
                        FROM {$wpdb->term_relationships} tr
                        INNER JOIN {$wpdb->term_taxonomy} tt
                            ON tr.term_taxonomy_id = tt.term_taxonomy_id
                            AND tt.taxonomy = {$tax_sql}
                        GROUP BY tr.object_id
                    ) g_group ON {$wpdb->posts}.ID = g_group.object_id
                    LEFT JOIN {$wpdb->terms} g_terms ON g_group.g_term_id = g_terms.term_id
                ";
                $clauses['join'] .= $derived;

                $existing_orderby = isset( $clauses['orderby'] ) ? trim( (string) $clauses['orderby'] ) : '';
                $clauses['orderby'] = $existing_orderby !== ''
                    ? "g_terms.name IS NULL, g_terms.name ASC, {$existing_orderby}"
                    : 'g_terms.name IS NULL, g_terms.name ASC';

                return $clauses;
            };

        add_filter( 'posts_clauses', $grouping_posts_clauses_cb, 728, 2 );
    }

    if ( isset( $args ) && is_array( $args ) && function_exists( 'daf_normalize_loop_query_arg_constraints' ) ) {
        daf_normalize_loop_query_arg_constraints( $args );
    }

    if (!$use_merged_code) {
        // LEGACY CODE - Keep existing query_posts() unchanged
        query_posts($args); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- Legacy; TODO: refactor to WP_Query

        // Inform the builder if the current query are posts (Divi Dynamic Data to show in the loop layout)
        $wp_query->et_pb_blog_query = true;

        $wp_query->is_tax = false;

        if (!isset($wp_archive_query)) {
            $wp_archive_query = $wp_query;
        }
    } else {
        // NEW MERGED CODE - From filter/REST.php lines 4536-4642
        // Use fresh WP_Query instead of query_posts() to avoid global $wp_query contamination
        
        // Force posts_per_page from module's "Post Number" (data-postnumber).
        $postnumber_request = $request->get_param( 'postnumber' );
        if ( $postnumber_request !== null && $postnumber_request !== '' ) {
            $pn = absint( $postnumber_request );
            if ( $pn > 0 ) {
                $args['posts_per_page'] = $pn;
            }
        }

        // Disable WordPress query result caching to ensure fresh results
        $args['cache_results'] = false;
        $args['update_post_meta_cache'] = false;
        $args['update_post_term_cache'] = false;

        if ($daf_debug) {
            $query_start_time = microtime( true );
        }

        $fresh_query = new WP_Query($args);

        if ($daf_debug) {
            $query_end_time = microtime( true );
            $query_duration_ms = round(($query_end_time - $query_start_time) * 1000, 2);
            $perf['wp_query_ms'] = $query_duration_ms;
            $perf['query_found_posts'] = $fresh_query->found_posts;
            $perf['query_post_count'] = $fresh_query->post_count;
            $post_type_breakdown = array();
            if ( ! empty( $fresh_query->posts ) && is_array( $fresh_query->posts ) ) {
                foreach ( $fresh_query->posts as $post_obj ) {
                    if ( ! is_object( $post_obj ) || ! isset( $post_obj->post_type ) ) {
                        continue;
                    }
                    $ptype = (string) $post_obj->post_type;
                    if ( ! isset( $post_type_breakdown[ $ptype ] ) ) {
                        $post_type_breakdown[ $ptype ] = 0;
                    }
                    $post_type_breakdown[ $ptype ]++;
                }
            }
            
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
                'sample_post_ids' => !empty($fresh_query->posts) ? array_slice(wp_list_pluck($fresh_query->posts, 'ID'), 0, 5) : array(),
                'query_vars' => array(
                    'post_type' => isset($fresh_query->query_vars['post_type']) ? $fresh_query->query_vars['post_type'] : 'NOT SET',
                    'paged' => isset($fresh_query->query_vars['paged']) ? $fresh_query->query_vars['paged'] : 'NOT SET',
                    'posts_per_page' => isset($fresh_query->query_vars['posts_per_page']) ? $fresh_query->query_vars['posts_per_page'] : 'NOT SET',
                    'tax_query' => isset($fresh_query->query_vars['tax_query']) ? $fresh_query->query_vars['tax_query'] : 'NOT SET',
                    'meta_query' => isset($fresh_query->query_vars['meta_query']) ? $fresh_query->query_vars['meta_query'] : 'NOT SET',
                ),
                'post_type_breakdown' => $post_type_breakdown,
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

        // Inform the builder if the current query are posts (Divi Dynamic Data to show in the loop layout)
        $wp_query->et_pb_blog_query = true;

        // Remove price filter hooks we added (they'll be restored with saved filters if they existed before)
        // Note: Loadmore doesn't have price_filter_var in this context, so this is for consistency with filter
        // If price filtering is needed in loadmore, it should be handled separately

        // Restore all saved filters (using loadmore's existing restoration function)
        daf_restore_filters( $saved_filters_loadmore );

        if ($daf_debug) {
            // Basic query debug info
            $first_posts = array();
            if ($wp_query->posts) {
                foreach (array_slice($wp_query->posts, 0, 3) as $debug_post) {
                    $first_posts[] = array('ID' => $debug_post->ID, 'post_type' => $debug_post->post_type);
                }
            }
            $debug_log['query_result'] = array(
                'filters_removed' => count($saved_filters_loadmore),
                'post_type' => $wp_query->get('post_type'),
                'found_posts' => $wp_query->found_posts,
                'first_posts' => $first_posts,
                'first_posts_post_type_breakdown' => array_count_values( array_map( function( $p ) {
                    return isset( $p['post_type'] ) ? (string) $p['post_type'] : 'unknown';
                }, $first_posts ) ),
            );
        }

        // Additional cleanup from filter (for compatibility)
        if ( !empty( $args['repeater_meta_key'] ) ) {
            remove_all_filters( 'posts_where', 209 );
            unset( $args['repeater_meta_key'] );
            unset($wp_query->query_vars['repeater_meta_key']);
        }

        remove_all_filters( 'dgwt/wcas/helpers/is_search_query', 135 );

        if ( in_array( 'product_variation', $posttype ) ) {
            remove_all_filters( 'posts_clauses', 129 );
        }

        if ( class_exists( 'woocommerce' ) && ( in_array('product', $args['post_type']) || in_array('product_variation', $args['post_type'] ) ) ) {
            $wp_query->set('wc_query', 'product_query');
        }

        $wp_query->is_tax = false;

        $wp_query_var = $wp_query->query_vars;

        if (!isset($wp_archive_query)) {
            $wp_archive_query = $wp_query;
        }

        unset( $wp_query_var['product_price'] );
      
    // Remove our scoped grouping SQL hook immediately after the query runs.
    if ( is_callable( $grouping_posts_clauses_cb ) ) {
        remove_filter( 'posts_clauses', $grouping_posts_clauses_cb, 728 );
    }
    if ( isset( $GLOBALS['daf_grouping_sql_state'] ) ) {
        unset( $GLOBALS['daf_grouping_sql_state'] );
    }

    // Inform the builder if the current query are posts (Divi Dynamic Data to show in the loop layout)
    $wp_query->et_pb_blog_query = true;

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
    }

    if (!$use_merged_code) {
        // LEGACY CODE - Keep existing post rendering unchanged
        if (have_posts()):
            global $wp_query, $wpdb, $post, $woocommerce, $current_in_archive_loop;
                            
            $current_in_archive_loop = '';

            // run the loop
            do_action('woocommerce_before_shop_loop');

        $marker_layout_content = '';
        if ( $marker_layout != 'none' ) {
            $marker_layout_content = get_post_field( 'post_content', $marker_layout );
        }

        if ( $groupping_taxonomy != '' ) {
            // Keep this as an int for strict comparisons later in the loop.
            $current_g_taxonomy = (int) $last_grouping_term_id;
        }

        while( have_posts() ):
            the_post();
            setup_postdata($post);

            if ($has_map == 'on' && $dmach_map_acf !== "none" && in_array($dmach_post_type, $posttype) && $map_all_posts == 'off') {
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
                        
                        // Append inline styles to marker content if available
                        if ( !empty( $marker_post_styles ) ) {
                            // Use negative lookahead to skip already-transformed classes
                            $marker_post_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z_]+)_(\d+)/', '.et_pb_df_ml_${1}_${2}', $marker_post_styles);
                            $daf_runtime_css .= "\n" . $marker_post_styles;
                        }
                    }

                    // Use negative lookahead to skip already-transformed classes
                    $map_infoview_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                    $map_infoview_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);

                    $map_array[count($map_array) - 1]['infoview'] = $map_infoview_content;
                    $map_array[count($map_array) - 1]['title'] = get_the_title();
                }                    
            }

            if ( $groupping_taxonomy != '' ) {
                $post_id = get_the_ID();

                $group_term_id = isset( $post->g_term_id ) ? absint( $post->g_term_id ) : 0;
                $group_term_name = isset( $post->g_term_name ) ? (string) $post->g_term_name : '';

                // Fallback for cases where grouping SQL isn't applied (or extra fields missing).
                if ( !$group_term_id || $group_term_name === '' ) {
                    $groupping_terms = wp_get_object_terms( $post_id, $groupping_taxonomy );
                    if ( ! empty( $groupping_terms ) && ! is_wp_error( $groupping_terms ) ) {
                        // Match initial render behavior: terms are ordered by name ASC,
                        // and the UI uses the LAST term (end()).
                        usort( $groupping_terms, function( $a, $b ) {
                            return strcasecmp( $a->name, $b->name );
                        } );
                        $last_term = end( $groupping_terms );
                        $group_term_id = isset( $last_term->term_id ) ? absint( $last_term->term_id ) : 0;
                        $group_term_name = isset( $last_term->name ) ? (string) $last_term->name : '';
                    }
                }

                if ( $group_term_id && $group_term_id !== $current_g_taxonomy && $group_term_name !== '' ) {
                    $current_g_taxonomy = $group_term_id;
                    ?>
                    <div class="groupping-term-title" data-term_id="<?php echo esc_attr( $group_term_id ); ?>">
                        <?php echo esc_html( $group_term_name ); ?>
                    </div>
                    <?php
                }
            }

            if (class_exists('woocommerce') && (in_array('product', $posttype) || in_array('product_variation', $posttype))) {

                global $product;

                $post_link = get_permalink(get_the_ID());
                $product_id = get_the_ID();
                
                if ($layoutid != 'none') {

                    if ($gridstyle == "masonry") {
                        $grid_class = "grid-item";
                    } else {
                        $grid_class = "grid-col";
                    }

                    echo '<li class="' . esc_attr($grid_class) . ' ' . esc_attr(implode(" ", wc_get_product_class('', $product_id))) . ' ">';
                    ?>
                <div class="grid-item-cont">
                <?php
                    if ($link_whole_gird == "on") {
                        ?>
                <div class="bc-link-whole-grid-card" data-link-url="<?php echo esc_attr($post_link) ?>">
                <?php
                    }
                    do_action('de_ajaxfilter_before_shop_loop_item');
                    
                    daf_rest_bootstrap_divi_builder();
                    $product_content = daf_rest_render_divi_layout($layoutid, $product_id);

                    // Use negative lookahead to skip already-transformed classes
                    $product_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}_tb_body', $product_content);
                    $product_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}${3}', $product_content);
                    $product_content = daf_loadmore_scope_divi_section_row_tokens( $product_content, $class_scope_id );

                     echo wp_kses_post($product_content); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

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
                } else {
                    // if cat_loop_style == shortcode
                    if ($cat_loop_style== 'shortcode') {
                        $addBrackets = '[' . wp_unslash($shortcode_name) . ']';
                        echo do_shortcode($addBrackets);
                    } else {
                        if ($gridstyle == "masonry") {
                            $grid_item_class = "grid-item";
                        } else {
                            $grid_item_class = "grid-col";
                        }
                        $post_id = $post->ID;

                        $terms = wp_get_object_terms($post_id, get_object_taxonomies($posttype));

                        $current_post_type = get_post_type();

                        $terms_array = array();
                        foreach ($terms as $term) {
                            $terms_array[] = $term->taxonomy . '-' . $term->slug;
                        }
                        $terms_string = implode(" ", $terms_array);
                        
                        // Make variables available to template
                        $gridStyle = $gridstyle;
                        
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
            } else {
                $post_id = $post->ID;

                $terms = wp_get_object_terms($post_id, get_object_taxonomies($posttype));

                $current_post_type = get_post_type();

                $terms_array = array();
                foreach ($terms as $term) {
                    $terms_array[] = $term->taxonomy . '-' . $term->slug;
                }
                $terms_string = implode(" ", $terms_array);
                $current_in_archive_loop = 'ajax_loadmore';
                
                // Make variables available to template
                $gridStyle = $gridstyle;

                if ($cat_loop_style == 'custom_loop_layout' || $cat_loop_style == 'off') {
                    // Determine grid class for non-products (matching filter REST.php structure)
                    if ($gridstyle == "masonry") {
                        $grid_class = "grid-item";
                    } else {
                        $grid_class = "grid-col";
                    }
                    
                    // Wrap non-product custom loop layout in div (matching filter REST.php structure)
                    echo '<div class="' . esc_attr( $grid_class ) . ' dmach-grid-item ' . esc_attr( $terms_string ) . ' post_id_' . esc_attr( $post_id ) . '" data-id="' . esc_attr( $post_id ) . '" data-posttype="' . esc_attr( $current_post_type ) . '">';
                    echo '<div class="grid-item-cont">';
                    
                    if ($link_whole_gird == "on") {
                        $post_link = get_permalink(get_the_ID());
                        if ($link_wholegrid_external == "on") {
                            $acf_get = get_field_object($link_wholegrid_external_acf);
                            if ( $acf_get && isset($acf_get['value']) ) {
                                $post_link = $acf_get['value'];
                            }
                        }
                        echo '<div class="bc-link-whole-grid-card" data-link-url="' . esc_attr($post_link) . '">';
                    }

                    daf_rest_bootstrap_divi_builder();
                    $post_content = daf_rest_render_divi_layout($layoutid, get_the_ID());

                    $post_content = daf_rest_rewrite_ajax_loop_html_classes( $post_content, $class_scope_id );

                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- de_kses_loop_layout_html() applies wp_kses_post plus script-body entity fix
                    echo function_exists( 'de_kses_loop_layout_html' ) ? de_kses_loop_layout_html( $post_content ) : wp_kses_post( $post_content );

                    if ($link_whole_gird == "on") {
                        echo '</div>'; // Close bc-link-whole-grid-card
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
                        $post_styles = daf_rest_rewrite_ajax_loop_runtime_css_selectors( $post_styles, $class_scope_id );
                        $daf_runtime_css .= "\n" . $post_styles;
                    }
                    
                    // Close wrapper divs for non-products (matching filter REST.php structure)
                    echo '</div>'; // grid-item-cont
                    echo '</div>'; // grid-col/grid-item dmach-grid-item

                } else {
                    // Shortcode or template loop style
                    if ($link_whole_gird == "on") {
                        $post_link = get_permalink(get_the_ID());
                        if ($link_wholegrid_external == "on") {
                            $acf_get = get_field_object($link_wholegrid_external_acf);
                            if ( $acf_get && isset($acf_get['value']) ) {
                                $post_link = $acf_get['value'];
                            }
                        }
                        echo '<div class="bc-link-whole-grid-card" data-link-url="' . esc_attr($post_link) . '">';
                    }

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
                    
                    if ($link_whole_gird == "on") {
                        echo '</div>'; // Close bc-link-whole-grid-card
                    }
                }
            }
        endwhile;
        $current_in_archive_loop = '';
    endif;
    } else {
        // NEW MERGED CODE - From filter/REST.php lines 4945-5490
        // Note: ACF context flag is set earlier (after $use_merged_code check) for all merged code operations
        
        // Define variables used in merged code (from filter)
        $ul_classes = !empty($request->get_param('ul_classes')) ? sanitize_text_field($request->get_param('ul_classes')) : '';
        
        // Note: Output buffering already started at line 155, so we output directly into that buffer
        
        $layout_render_start_time = microtime( true );
        $layout_render_times = array();

        if ( class_exists( 'woocommerce' ) && ( in_array( 'product', $args['post_type'] ) || in_array( 'product_variation', $args['post_type'] ) )) {
            if (have_posts()) {

                $mas_style = '';
                if ($gridstyle == 'masonry') {
                    $mas_style = 'style="grid-auto-rows: 1px;"';
                }

                // LOADMORE: Do NOT output wrapper - JS appends to existing container
                // Filter replaces entire wrapper, but loadmore only appends items
                // Wrapper already exists on page from initial load
                // (Removed: echo '<ul class="products et_pb_row_bodycommerce loop-grid grid-posts" ...>')
                $current_g_taxonomy = 0;
                $post_index = 0;
                while (have_posts()) {
                    the_post();
                    $post_render_start = microtime( true );
                    global $product;
                    $post_link = get_permalink(get_the_ID());
                    $product_id = get_the_ID();
                    $post_id = get_the_ID();
                    
                    if ( null !== $request->get_param( 'groupping_taxonomy' ) ) {
                        $group_term_id = isset( $post->g_term_id ) ? absint( $post->g_term_id ) : 0;
                        $group_term_name = isset( $post->g_term_name ) ? (string) $post->g_term_name : '';

                        // Fallback for cases where grouping SQL isn't applied (or extra fields missing).
                        if ( !$group_term_id || $group_term_name === '' ) {
                            $groupping_taxonomy = sanitize_key( $request->get_param( 'groupping_taxonomy' ) );
                            if ( $groupping_taxonomy && $groupping_taxonomy !== 'none' && taxonomy_exists( $groupping_taxonomy ) ) {
                                $groupping_terms = wp_get_object_terms( $post_id, $groupping_taxonomy );
                                if ( ! empty( $groupping_terms ) && ! is_wp_error( $groupping_terms ) ) {
                                    usort( $groupping_terms, function( $a, $b ) {
                                        return strcasecmp( $a->name, $b->name );
                                    } );
                                    $first_term = $groupping_terms[0];
                                    $group_term_id = isset( $first_term->term_id ) ? absint( $first_term->term_id ) : 0;
                                    $group_term_name = isset( $first_term->name ) ? (string) $first_term->name : '';
                                }
                            }
                        }

                        if ( $group_term_id && $group_term_id !== $current_g_taxonomy && $group_term_name !== '' ) {
                            $current_g_taxonomy = $group_term_id;
                            ?>
                            <div class="groupping-term-title" data-term_id="<?php echo esc_attr( $group_term_id ); ?>">
                                <?php echo esc_html( $group_term_name ); ?>
                            </div>
                            <?php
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
                            
                            $product_content = daf_rest_rewrite_ajax_loop_html_classes( $product_content, $class_scope_id );

                        if ( function_exists( 'et_core_esc_previously' ) ) {
                            echo et_core_esc_previously( $product_content ); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                        } else {
                            echo wp_kses_post( $product_content ); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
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
                                $post_styles = daf_rest_rewrite_ajax_loop_runtime_css_selectors( $post_styles, $class_scope_id );
                                $daf_runtime_css .= "\n" . $post_styles;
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
                // LOADMORE: No closing wrapper tag - wrapper exists on page
                // (Removed: echo '</ul>';)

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
                    if ($show_featured_image == 'off') {
                        remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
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

                    daf_rest_bootstrap_divi_builder();
                    $noresult_content = daf_rest_render_divi_layout($noresults);

                    $noresult_content = daf_rest_rewrite_ajax_loop_html_classes( $noresult_content, $class_scope_id );

                    if ( function_exists( 'et_core_esc_previously' ) ) {
                        echo et_core_esc_previously( $noresult_content ); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                    } else {
                        echo wp_kses_post( $noresult_content ); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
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
                        $post_styles = daf_rest_rewrite_ajax_loop_runtime_css_selectors( $post_styles, $class_scope_id );
                        $daf_runtime_css .= "\n" . $post_styles;
                    }

                }
                echo '</div>';
                $filter_result = 'no-results-layout';
            }
        } else {
            if (have_posts()) {
               
                // LOADMORE: Do NOT output wrapper - JS appends to existing container
                // Filter replaces entire wrapper, but loadmore only appends items
                // Wrapper already exists on page from initial load
                ?>
                <?php

                $marker_layout_content = '';
                if ( $marker_layout != 'none' ) {
                    $marker_layout_content = get_post_field( 'post_content', $marker_layout );
                }

                $current_g_taxonomy = 0;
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
                                $map_infoview_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                                $map_infoview_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);
                                
                                // Append inline styles to marker content AFTER content transformation
                                if ( !empty( $marker_post_styles ) ) {
                                    $marker_post_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z_]+)_(\d+)/', '.et_pb_df_ml_${1}_${2}', $marker_post_styles);
                                    $daf_runtime_css .= "\n" . $marker_post_styles;
                                }
                            }

                            // Only transform if marker_layout is 'none' (title only) - layout path already transformed above
                            if ($marker_layout == 'none') {
                                $map_infoview_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                                $map_infoview_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);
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

                    if ( null !== $request->get_param( 'groupping_taxonomy' ) ) {
                        $group_term_id = isset( $post->g_term_id ) ? absint( $post->g_term_id ) : 0;
                        $group_term_name = isset( $post->g_term_name ) ? (string) $post->g_term_name : '';

                        // Fallback for cases where grouping SQL isn't applied (or extra fields missing).
                        if ( !$group_term_id || $group_term_name === '' ) {
                            $groupping_taxonomy = sanitize_key( $request->get_param( 'groupping_taxonomy' ) );
                            if ( $groupping_taxonomy && $groupping_taxonomy !== 'none' && taxonomy_exists( $groupping_taxonomy ) ) {
                                $groupping_terms = wp_get_object_terms( $post_id, $groupping_taxonomy );
                                if ( ! empty( $groupping_terms ) && ! is_wp_error( $groupping_terms ) ) {
                                    usort( $groupping_terms, function( $a, $b ) {
                                        return strcasecmp( $a->name, $b->name );
                                    } );
                                    $first_term = $groupping_terms[0];
                                    $group_term_id = isset( $first_term->term_id ) ? absint( $first_term->term_id ) : 0;
                                    $group_term_name = isset( $first_term->name ) ? (string) $first_term->name : '';
                                }
                            }
                        }

                        if ( $group_term_id && $group_term_id !== $current_g_taxonomy && $group_term_name !== '' ) {
                            $current_g_taxonomy = $group_term_id;
                            ?>
                            <div class="groupping-term-title" data-term_id="<?php echo esc_attr( $group_term_id ); ?>">
                                <?php echo esc_html( $group_term_name ); ?>
                            </div>
                            <?php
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

                    if ( !empty( $filter_item_name_array ) && is_array( $filter_item_name_array ) ) {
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
                        $post_content = daf_rest_rewrite_ajax_loop_html_classes( $post_content, $class_scope_id );
        
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- de_kses_loop_layout_html() applies wp_kses_post plus script-body entity fix
                        echo function_exists( 'de_kses_loop_layout_html' ) ? de_kses_loop_layout_html( $post_content ) : wp_kses_post( $post_content );
                        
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
                            $post_styles = daf_rest_rewrite_ajax_loop_runtime_css_selectors( $post_styles, $class_scope_id );
                            $daf_runtime_css .= "\n" . $post_styles;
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
                // LOADMORE: No closing wrapper tag - wrapper exists on page
            ?>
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

                        $content = daf_rest_rewrite_ajax_loop_html_classes( $content, $class_scope_id );

                            if ( function_exists( 'et_core_esc_previously' ) ) {
                                echo et_core_esc_previously( $content ); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                            } else {
                                echo wp_kses_post( $content ); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                            }

                        ?>
                    </div>
                    <?php
                }
                $filter_result = 'no-results-layout';
            }
        }
        
        // Note: Output is captured at line 2056 into $posts variable (uses main buffer started at line 155)
        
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
    }

    // Restore third-party filters after our query is complete (legacy code only)
    // Merged code already restores filters at line 1099, so this is only for legacy
    if (!$use_merged_code) {
        daf_restore_filters( $saved_filters_loadmore );
    }

    $posts = ob_get_contents();
    ob_end_clean();

    // In exclude_posts mode, WP_Query metrics describe the remaining pool only.
    // For client pagination/load-more decisions we need grand totals (remaining + already displayed).
    $exclude_for_metrics = $request->get_param( 'exclude_posts' );
    if ( function_exists( 'daf_compute_loadmore_exclude_mode_metrics' ) && isset( $args ) && is_array( $args ) ) {
        $lm_metrics = daf_compute_loadmore_exclude_mode_metrics( $wp_query, $args, $exclude_for_metrics );
        $loadmore_found_posts           = $lm_metrics['loadmore_found_posts'];
        $loadmore_post_count            = $lm_metrics['loadmore_post_count'];
        $loadmore_remaining_found_posts = $lm_metrics['loadmore_remaining_found_posts'];
        $loadmore_max_num_pages         = $lm_metrics['loadmore_max_num_pages'];
        $loadmore_posts_per_page        = $lm_metrics['loadmore_posts_per_page'];
        $loadmore_displayed_before      = $lm_metrics['loadmore_displayed_before'];
    } else {
        $loadmore_found_posts = isset( $wp_query->found_posts ) ? absint( $wp_query->found_posts ) : 0;
        $loadmore_post_count = isset( $wp_query->post_count ) ? absint( $wp_query->post_count ) : 0;
        $loadmore_remaining_found_posts = $loadmore_found_posts;
        $loadmore_max_num_pages = isset( $wp_query->max_num_pages ) ? absint( $wp_query->max_num_pages ) : 0;
        $loadmore_posts_per_page = isset( $args['posts_per_page'] ) ? absint( $args['posts_per_page'] ) : 0;
        $loadmore_displayed_before = 0;
        if ( ! empty( $exclude_for_metrics ) ) {
            $exclude_ids_for_metrics = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( $exclude_for_metrics ) ) ) );
            $loadmore_displayed_before = count( array_unique( $exclude_ids_for_metrics ) );
            $loadmore_found_posts = $loadmore_found_posts + $loadmore_displayed_before;
            if ( $loadmore_posts_per_page > 0 ) {
                $loadmore_max_num_pages = (int) ceil( $loadmore_found_posts / $loadmore_posts_per_page );
            }
        }
    }

    $after_post = '';
    $position_class = '';
    ob_start();
    /*if ($resultcount == "on") {
        if ( $countposition != 'top' ) {
            if (!(class_exists('woocommerce') && (in_array('product', $posttype) || in_array('product_variation', $posttype)))) {
                $position_class = 'result_count_' . $countposition;
                echo '<p class="divi-filter-result-count ' . esc_attr($position_class) . '">';
                if (isset($page_ind) && $wp_query->max_num_pages == $page_ind) {
                    printf(esc_html($result_count_all_text) , esc_attr($wp_query->found_posts));
                } else {
                    printf(esc_html($result_count_pagination_text) , "1" , esc_attr(($page_ind - 1) * $postnumber + $wp_query->post_count) , esc_attr($wp_query->found_posts));
                }
                echo '</p>';
            }
        }
    }*/

    if (isset($page_ind) && $loadmore_max_num_pages > $page_ind && $is_loadmore == 'on') {
        ?>
        <div class="dmach-loadmore et_pb_button <?php echo esc_attr($position_class); ?>" data-btntext="<?php echo esc_attr($loadmoretext) ?>" data-btntext_loading="<?php echo esc_attr($loadmoretextloading) ?>" tabindex="0" data-icon="<?php echo esc_attr($loadmore_icon) ?>"><?php echo esc_html($loadmoretext) ?></div>
        <?php
    }

    $after_post = ob_get_contents();
    ob_end_clean();

    ob_start();
    if ($resultcount == "on") {
        $found_total = $loadmore_found_posts;
        $current_batch_count = $loadmore_post_count;

        $displayed_before = $loadmore_displayed_before;
        $exclude_for_count = $request->get_param( 'exclude_posts' );
        if ( empty( $exclude_for_count ) ) {
            $current_page_for_count = isset( $page_ind ) ? absint( $page_ind ) : ( isset( $args['paged'] ) ? absint( $args['paged'] ) : 1 );
            $displayed_before = max( 0, ( $current_page_for_count - 1 ) * absint( $postnumber ) );
        }

        $displayed_now = min( $found_total, $displayed_before + $current_batch_count );
        if ( $displayed_now < $displayed_before ) {
            $displayed_now = $displayed_before;
        }

        // Keep existing translated/custom text from frontend settings when available.
        $single_text = ! empty( $result_count_single_text ) ? $result_count_single_text : __( 'Showing the only result', 'divi-machine' );
        // translators: %d: total number of results.
        $all_text = ! empty( $result_count_all_text ) ? $result_count_all_text : __( 'Showing all %d results', 'divi-machine' );
        // translators: %1$d: first result number, %2$d: last result number, %3$d: total results.
        $pagination_text = ! empty( $result_count_pagination_text ) ? $result_count_pagination_text : __( 'Showing %1$d-%2$d of %3$d results', 'divi-machine' );

        if (class_exists('woocommerce') && (in_array('product', $posttype) || in_array('product_variation', $posttype))) {
            if ( $found_total <= 1 ) {
                echo esc_html( $single_text );
            } else if ( $displayed_now >= $found_total ) {
                printf( esc_html( $all_text ), esc_html( $found_total ) );
            } else {
                printf(
                    esc_html( $pagination_text ),
                    1,
                    esc_html( $displayed_now ),
                    esc_html( $found_total )
                );
            }
            
        } else if ( $countposition == 'top' || $countposition == 'bottom' ) {
            $position_class = 'result_count_' . $countposition;
            if ( $found_total <= 1 ) {
                echo esc_html( $single_text );
            } else if ( $displayed_now >= $found_total ) {
                printf( esc_html( $all_text ), esc_html( $found_total ) );
            } else {
                printf(
                    esc_html( $pagination_text ),
                    1,
                    esc_html( $displayed_now ),
                    esc_html( $found_total )
                );
            }
        }
    }

    $bc_result_count = ob_get_contents();
    ob_end_clean();

    // ============================================
    // PHASE 6: CSS/Style Output
    // ============================================
    // Merge filter's CSS output logic into loadmore
    // Legacy mode: Existing loadmore CSS output with page index
    // Merged mode: Filter's comprehensive CSS handling with map styles support,
    //              class transforms use $class_scope_id (per-loop); pagination uses $page_ind
    // ============================================

    ob_start();
    $internal_style = false;

    if (!$use_merged_code) {
        // LEGACY CODE - Keep existing CSS output unchanged
        if ( class_exists( '\\ET\\Builder\\FrontEnd\\Module\\Style' ) ) {
            // retrieve the styles for the modules
            $internal_style = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module', 'post' );
            // reset all the attributes after we retrieved styles
            \ET\Builder\FrontEnd\Module\Style::reset();
        } else if( class_exists( 'ET_Builder_Element' ) ) {
            // retrieve the styles for the modules
            $internal_style = ET_Builder_Element::get_style();
            // reset all the attributes after we retrieved styles
            ET_Builder_Element::clean_internal_modules_styles(false);
        $et_pb_rendering_column_content = false;
        } else {
            $internal_style = false;
        }

        // append styles
        if ($internal_style) {
            $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l .et_pb_section ", "", $internal_style);
            $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l ", "", $cleaned_styles);
            $cleaned_styles = str_replace("body.woocommerce.et-db #et-boc .et-l ", "", $cleaned_styles);
            $cleaned_styles = str_replace("body #page-container .et_pb_section ", "", $cleaned_styles);
            $cleaned_styles = str_replace(".et-db #et-boc .et-l .et_pb_section ", "", $cleaned_styles);
            $cleaned_styles = str_replace(".et-db #et-boc .et-l ", "", $cleaned_styles);
            $temp_styles = $cleaned_styles;
            // Skip transformed tokens and Divi structural column/row/section classes (parity with filter REST, SUP-24035).
            $temp_styles = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}_tb_body', $temp_styles);
            $temp_styles = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}${3}', $temp_styles);
            $temp_styles = preg_replace('/et_pb_de_mach_(?!df_ajax_filter_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_de_mach_df_ajax_filter_${1}' . $class_scope_id . '_${2}${3}', $temp_styles);
            $cleaned_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}_tb_body', $cleaned_styles);
            $cleaned_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}${3}', $cleaned_styles);
            $cleaned_styles = preg_replace('/\.et_pb_de_mach_(?!df_ajax_filter_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_de_mach_df_ajax_filter_${1}' . $class_scope_id . '_${2}${3}', $cleaned_styles);
            $cleaned_styles = $temp_styles . ' ' . $cleaned_styles;

            echo divi_ajax_filter_esc_previously($cleaned_styles); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    } else {
        // NEW MERGED CODE - From filter/REST.php lines 5738-5787
        // Comprehensive CSS output with map styles support
        // Loadmore class transforms use $class_scope_id
        
        if ( class_exists( '\\ET\\Builder\\FrontEnd\\Module\\Style' ) ) {
            // retrieve the styles for the modules (Divi 5)
            $internal_style = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module', 'post' );
            // reset all the attributes after we retrieved styles
            \ET\Builder\FrontEnd\Module\Style::reset();
        } else if( class_exists( 'ET_Builder_Element' ) ) {
            // retrieve the styles for the modules (Divi 4)
            $internal_style = ET_Builder_Element::get_style();
            // reset all the attributes after we retrieved styles
            ET_Builder_Element::clean_internal_modules_styles(false);
        } else {
            $internal_style = false;
        }
        $et_pb_rendering_column_content = false;

        // append styles
        if ($internal_style) {
            // Clean up style selectors (from filter)
            $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l .et_pb_section ", "", $internal_style);
            $cleaned_styles = str_replace("body.woocommerce.et-db #et-boc .et-l ", "", $cleaned_styles);
            $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l ", "", $cleaned_styles);
            $cleaned_styles = str_replace("body #page-container .et_pb_section ", "", $cleaned_styles);
            $cleaned_styles = str_replace(".et-db #et-boc .et-l .et_pb_section ", "", $cleaned_styles);
            $cleaned_styles = str_replace(".et-db #et-boc .et-l ", "", $cleaned_styles);
            
            // Transform classes ($class_scope_id)
            // Use negative lookahead to prevent double-transformation of already-transformed classes
            $temp_styles = $cleaned_styles;
            $temp_styles = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}_tb_body', $temp_styles);
            $temp_styles = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}${3}', $temp_styles);

            // Map styles handling (from filter)
            // Use negative lookahead to prevent double-transformation of already-transformed classes
            $map_styles = '';
            if ($has_map == 'on' && $dmach_map_acf !== "none" && in_array($dmach_post_type, $posttype) && $map_all_posts == 'off') {
                $map_styles = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $cleaned_styles);
                $map_styles = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ml_${1}_${2}${3}', $map_styles);
                $map_cleaned_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ml_${1}_${2}_tb_body', $cleaned_styles);
                $map_cleaned_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ml_${1}_${2}${3}', $map_cleaned_styles);
                $map_styles = $map_styles . ' ' . $map_cleaned_styles;
            }
            
            // Transform cleaned styles with body selector ($class_scope_id)
            // Use negative lookahead to prevent double-transformation of already-transformed classes
            $cleaned_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}_tb_body', $cleaned_styles);
            $cleaned_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_|column_|row_|section_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}' . $class_scope_id . '_${2}${3}', $cleaned_styles);
            $cleaned_styles = $temp_styles . ' ' . $cleaned_styles . ' ' . $map_styles;

            echo divi_ajax_filter_esc_previously($cleaned_styles); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }

    $css_output = ob_get_contents();
    ob_end_clean();

    $daf_extract_inline_assets = static function( $html, &$css_bucket, &$js_bucket ) {
        if ( ! is_string( $html ) || $html === '' ) {
            return $html;
        }

        if ( preg_match_all( '/<style\\b[^>]*>(.*?)<\\/style>/is', $html, $style_matches ) ) {
            foreach ( $style_matches[1] as $style_chunk ) {
                $css_bucket .= "\n" . trim( $style_chunk );
            }
            $html = preg_replace( '/<style\\b[^>]*>.*?<\\/style>/is', '', $html );
        }

        if ( preg_match_all( '/<script\\b[^>]*>(.*?)<\\/script>/is', $html, $script_matches ) ) {
            foreach ( $script_matches[1] as $script_chunk ) {
                $js_bucket .= "\n" . trim( $script_chunk );
            }
            $html = preg_replace( '/<script\\b[^>]*>.*?<\\/script>/is', '', $html );
        }

        return $html;
    };

    $after_post = $daf_extract_inline_assets( $after_post, $daf_runtime_css, $daf_runtime_js );
    $css_output = $daf_extract_inline_assets( $css_output, $daf_runtime_css, $daf_runtime_js );

    if ( ! empty( $map_array ) && is_array( $map_array ) ) {
        foreach ( $map_array as $map_index => $map_item ) {
            if ( isset( $map_item['infoview'] ) && is_string( $map_item['infoview'] ) ) {
                $map_array[ $map_index ]['infoview'] = $daf_extract_inline_assets( $map_item['infoview'], $daf_runtime_css, $daf_runtime_js );
            }
        }
    }

    if ( ! empty( trim( $daf_runtime_css ) ) ) {
        $css_output .= "\n" . trim( $daf_runtime_css );
    }
    // Structural section/row rules skip the module prefix pass (SUP-24035); add builder context
    // so custom layout CSS beats theme `.et-db #et-boc .et-l .et_pb_section` — parity with filter REST.
    if ( function_exists( 'daf_rest_boost_structural_section_row_selector_specificity' ) ) {
        $css_output = daf_rest_boost_structural_section_row_selector_specificity( $css_output );
    }
    // Always scope section/row tokens: load-more CSS is injected into document <head> and unprefixed
    // `.et_pb_section_*` selectors would otherwise affect every loop on the page.
    $css_output = daf_loadmore_scope_divi_section_row_tokens( $css_output, $class_scope_id );
    // Safety net: never return HTML wrappers inside css_output.
    $css_output = preg_replace( '/<[^>]+>/', '', $css_output );

    // Inline <style> inside returned post markup must match the same scoped classes as css_output.
    $posts = daf_loadmore_scope_divi_section_row_tokens( $posts, $class_scope_id );

    $return = array(
        'posts' => $posts,
        'after_post' => $after_post,
        'css_output' => $css_output,
        'inline_js' => trim( $daf_runtime_js ),
    );

    $map_post_types = is_array( $posttype ) ? $posttype : array_filter( array_map( 'trim', explode( ',', (string) $posttype ) ) );
    if ( $has_map == 'on' && $dmach_map_acf !== "none" && in_array( $dmach_post_type, $map_post_types, true ) ) {
        if (empty($map_array)) {
            $map_array = array();
        }
        $return['map_data'] = $map_array;
    }

    if ($bc_result_count != '') {
        $return['bc_result_count'] = $bc_result_count;
    }

    $returned_ids = array();
    if ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) {
        $returned_ids = wp_list_pluck( $wp_query->posts, 'ID' );
        $returned_ids = array_map( 'absint', $returned_ids );
    }
    $return['returned_post_ids'] = $returned_ids;

    $return['loadmore_metrics'] = array(
        'found_posts'    => $loadmore_found_posts,
        'remaining_found_posts' => $loadmore_remaining_found_posts,
        'post_count'     => $loadmore_post_count,
        'max_num_pages'  => $loadmore_max_num_pages,
        'current_page'   => isset( $args['paged'] ) ? absint( $args['paged'] ) : 1,
        'posts_per_page' => $loadmore_posts_per_page,
    );

    // Add debug info to response if debug mode is enabled OR if debug parameter was sent
    if ($daf_debug || !empty($debug_param)) {
        $return['debug'] = $debug_log;
        
        // Log to PHP debug log as well
        if ($daf_debug && function_exists( 'daf_debug_log' ) ) {
            daf_debug_log( 'loadmore', 'Loadmore REST endpoint debug', $debug_log );
        }
    }

    $wp_archive_query = null;

    if ( ! $daf_is_authenticated_request && ( $daf_cache === 'on' || $daf_cache === 'true' ) ) {
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $return, $daf_cache_expiry);
    }

    wp_send_json($return);

    die;
}

}

