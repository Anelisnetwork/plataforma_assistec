<?php 

use ET\Builder\FrontEnd\Module\Style;

// use DEAF\Modules\ArchiveLoop\Renderer;
// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

// Load shared REST utilities
require_once DE_DF_PATH . 'includes/restcalls/shared/rest-utilities.php';

if ( ! function_exists( 'divi_filter_rest_callback' ) ) {

add_action( 'rest_api_init', function () {
    register_rest_route( daf_get_rest_namespace() . '/v1', '/filter', array(
        'methods' => 'POST',
        'callback' => 'divi_filter_rest_callback',
        'permission_callback' => 'daf_rest_public_permission',
    ) );
} );

/**
 * Divi Beta 7+ changed dynamic content context detection for REST API requests.
 * In DynamicContentUtils::get_processed_dynamic_content(), REST requests now get
 * context='edit' instead of 'display', which triggers permission checks that block
 * ACF/custom field rendering on the frontend.
 * 
 * This filter bypasses the permission check for our filter/loadmore REST endpoints
 * by re-resolving custom field values after Divi's handler runs (which may have
 * returned a permission error or wrong value due to 'edit' context).
 * 
 * @since 4.0.17
 * 
 * NOTE: Function moved to includes/restcalls/shared/rest-utilities.php
 * This comment block is kept for historical reference.
 */

function divi_filter_rest_callback( WP_REST_Request $request ) {
    $start_time = microtime( true );
    $perf = array();
    $daf_runtime_css = '';
    $daf_runtime_js  = '';
    
    // Security: Validate request origin/referer to prevent CSRF attacks
    $origin_valid = daf_validate_rest_origin();
    if ( is_wp_error( $origin_valid ) ) {
        return new WP_Error(
            'rest_forbidden',
            __( 'Invalid request origin.', 'divi-machine' ),
            array( 'status' => 403 )
        );
    }
    
    $divi_machine_options = maybe_unserialize(get_option('divi-machine_options'));

    global $wp_query, $wpdb, $post, $woocommerce, $address_filter_var, $price_filter_var, $wp_archive_query;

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

    // Debug mode - requires admin privileges (checked in daf_is_debug_enabled)
    // Also check request parameter for REST API requests
    $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();
    $debug_param = $request->get_param('debug');
    $debug_requested = ! empty( $debug_param );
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
    if ( $debug_requested ) {
        // Helps confirm which code path is running on the site without exposing SQL.
        $debug_log['_marker'] = 'daf-filter-debug-v2-grouping';
    }
    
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
    $search_keyword   = '';
    $is_reset_raw     = $request->get_param('is_reset');
    $is_reset_request = ( '1' === $is_reset_raw || 1 === $is_reset_raw || true === $is_reset_raw || 'true' === $is_reset_raw );
    $query            = $request->get_param('query');
    $filter_item_id   = $request->get_param('filter_item_id');
    $filter_item_name = $request->get_param('filter_item_name');
    $filter_input_type = $request->get_param('filter_input_type');
    // Per-loop CSS/HTML scope (SUP-24035): aligns filter AJAX with load-more multi-loop class namespaces.
    $daf_filter_class_scope_id = function_exists( 'daf_rest_resolve_loop_class_scope_id' ) ? daf_rest_resolve_loop_class_scope_id( $request ) : 1;

    $query_decode_details = array(
        'success' => false,
        'strategy' => 'not_attempted',
        'attempts' => array(),
    );
    $decode_query_json = static function( $raw_query ) use ( &$query_decode_details ) {
        if ( ! is_string( $raw_query ) || $raw_query === '' ) {
            return null;
        }

        $candidates = array(
            'raw' => $raw_query,
            'html_entity_decode' => html_entity_decode( $raw_query ),
            'wp_unslash' => function_exists( 'wp_unslash' ) ? wp_unslash( $raw_query ) : $raw_query,
            'stripslashes_html_entity_decode' => stripslashes( html_entity_decode( $raw_query ) ),
            'stripslashes_raw' => stripslashes( $raw_query ),
        );

        foreach ( $candidates as $strategy => $candidate ) {
            $decoded = json_decode( $candidate, true );
            $error   = json_last_error();
            $query_decode_details['attempts'][] = array(
                'strategy' => $strategy,
                'error_code' => $error,
                'error_message' => json_last_error_msg(),
            );

            if ( JSON_ERROR_NONE === $error && is_array( $decoded ) ) {
                $query_decode_details['success'] = true;
                $query_decode_details['strategy'] = $strategy;
                return $decoded;
            }
        }

        $query_decode_details['success'] = false;
        $query_decode_details['strategy'] = 'all_failed';
        return null;
    };
    $decoded_query_args = $decode_query_json( $query );

    if ($daf_debug) {
        // Try to parse query and extract post_type for debugging
        $query_post_type_info = 'NOT SET';
        if ($query) {
            try {
                $query_temp = $decoded_query_args;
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
            'query_decode' => $query_decode_details,
            'loop_var_exists' => !empty($request->get_param('loop_var')),
            'initial_post_ids' => !empty($request->get_param('initial_post_ids')) ? sanitize_text_field($request->get_param('initial_post_ids')) : 'NOT SET',
        );
    }

    // Membership/content access can vary per user session. Never serve cached
    // HTML to authenticated users to avoid replaying guest-only restricted output.
    $daf_is_authenticated_request = is_user_logged_in();

    // Decode query early to extract post_type for cache key uniqueness
    $post_type_for_cache = '';
    $query_hash_for_cache = '';
    if ($query) {
        $temp_args = $decoded_query_args;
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

    // Get groupping_taxonomy early for cache key - this determines how posts are grouped by taxonomy
    // Different grouping settings must have different cache keys to prevent grouping state mixing
    $groupping_taxonomy_for_cache = !empty($request->get_param('groupping_taxonomy')) ? sanitize_key($request->get_param('groupping_taxonomy')) : 'none';

    // Cache key generation - include post_type, layoutid, groupping_taxonomy, and query hash to prevent cache collisions
    // Layout ID is critical: same post_type/page/filters but different layouts must not share cache
    // Groupping taxonomy is critical: same query but different grouping settings must not share cache
    // Map radius/address must be included so map filter results are not served from non-map cache
    $map_cache_slug = implode( '|', array(
        $request->get_param( 'indirizzo' ) !== null ? sanitize_text_field( $request->get_param( 'indirizzo' ) ) : '',
        $request->get_param( 'map_radius' ) !== null ? sanitize_text_field( $request->get_param( 'map_radius' ) ) : '',
        $request->get_param( 'map_radius_unit' ) !== null ? sanitize_text_field( $request->get_param( 'map_radius_unit' ) ) : '',
        $request->get_param( 'acf_map_lat' ) !== null ? sanitize_text_field( $request->get_param( 'acf_map_lat' ) ) : '',
        $request->get_param( 'acf_map_lng' ) !== null ? sanitize_text_field( $request->get_param( 'acf_map_lng' ) ) : '',
        $request->get_param( 'acf_map_field' ) !== null ? sanitize_text_field( $request->get_param( 'acf_map_field' ) ) : '',
    ) );
    $cache_key_parts = [
        $current_page,
        $daf_filter_class_scope_id,
        $filter_item_val,
        $post_type_for_cache,
        $layoutid_for_cache,
        $groupping_taxonomy_for_cache,
        $query_hash_for_cache,
        $map_cache_slug
    ];
    $cache_key = 'daf_cache_key_filter_ajax_' . md5(json_encode($cache_key_parts));
    $daf_cache_setting = get_option('daf_cache_settings', false);
    $daf_cache = isset($daf_cache_setting['daf_cache']) ? $daf_cache_setting['daf_cache'] : 'true';

    if ( ! $daf_is_authenticated_request && ( $daf_cache === 'on' || $daf_cache === 'true' ) ) {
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
        $args = is_array( $decoded_query_args ) ? $decoded_query_args : array();
        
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

        // Never pass internal debug/control keys through as WP_Query args.
        foreach ( array( 'daf_debug', 'debug' ) as $daf_internal_query_key ) {
            if ( isset( $args[ $daf_internal_query_key ] ) ) {
                unset( $args[ $daf_internal_query_key ] );
            }
        }
        
        // Add groupping_taxonomy from request to args - this is sent as a separate parameter from the frontend
        // The grouping SQL logic at line ~4490+ checks $args['groupping_taxonomy'] to apply GROUP BY taxonomy
        if ( ! empty( $groupping_taxonomy_for_cache ) && $groupping_taxonomy_for_cache !== 'none' ) {
            $args['groupping_taxonomy'] = $groupping_taxonomy_for_cache;
        }

        if ( function_exists( 'daf_normalize_loop_query_arg_constraints' ) ) {
            daf_normalize_loop_query_arg_constraints( $args );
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

    // Internal request/query params should never be treated as real filters.
    // Example: daf_debug=1 in the URL must not become a meta_query condition.
    $is_internal_filter_name = static function($filter_name) {
        if (!is_string($filter_name)) {
            return false;
        }
        $normalized = trim(strtolower($filter_name));
        return in_array(
            $normalized,
            array(
                'daf_debug',
                'debug',
                'filter'
            ),
            true
        );
    };

    // URL/query sync on the client can append internal params (e.g. daf_debug=1) to
    // filter_item_* arrays. Remove those pairs so they never clear tax_query, affect
    // cache keys, or reach meta_query if any code path misses a single guard.
    if ( isset( $filter_item_name_array ) && is_array( $filter_item_name_array ) ) {
        if ( ! isset( $filter_item_val_array ) || ! is_array( $filter_item_val_array ) ) {
            $filter_item_val_array = array();
        }
        $new_names = array();
        $new_vals  = array();
        $new_ids   = array();
        $new_types = array();
        $n         = count( $filter_item_name_array );
        for ( $i = 0; $i < $n; $i++ ) {
            $raw_name = isset( $filter_item_name_array[ $i ] ) ? $filter_item_name_array[ $i ] : '';
            $name     = is_string( $raw_name ) ? trim( $raw_name ) : '';
            if ( $name !== '' && $is_internal_filter_name( $name ) ) {
                continue;
            }
            $new_names[] = $filter_item_name_array[ $i ];
            $new_vals[]  = isset( $filter_item_val_array[ $i ] ) ? $filter_item_val_array[ $i ] : '';
            if ( isset( $filter_item_id_array ) && is_array( $filter_item_id_array ) ) {
                $new_ids[] = isset( $filter_item_id_array[ $i ] ) ? $filter_item_id_array[ $i ] : '';
            }
            if ( isset( $filter_input_type_array ) && is_array( $filter_input_type_array ) ) {
                $new_types[] = isset( $filter_input_type_array[ $i ] ) ? $filter_input_type_array[ $i ] : '';
            }
        }
        $filter_item_name_array = $new_names;
        $filter_item_val_array  = $new_vals;
        if ( isset( $filter_item_id_array ) && is_array( $filter_item_id_array ) ) {
            $filter_item_id_array = $new_ids;
        }
        if ( isset( $filter_input_type_array ) && is_array( $filter_input_type_array ) ) {
            $filter_input_type_array = $new_types;
        }
        $filter_item_name = implode( ', ', $filter_item_name_array );
        $filter_item_val  = implode( ', ', $filter_item_val_array );
        if ( isset( $filter_item_id ) ) {
            $filter_item_id = isset( $filter_item_id_array ) ? implode( ', ', $filter_item_id_array ) : '';
        }
        if ( isset( $filter_input_type ) ) {
            $filter_input_type = isset( $filter_input_type_array ) ? implode( ', ', $filter_input_type_array ) : '';
        }
    }

    // Confirm filter types/values in REST JSON when debug=1 (see response key debug.daf_filter_payload_pairs).
    if ( $log_filter_processing ) {
        $debug_log['daf_filter_payload_pairs'] = array(
            'filter_item_name_array'       => isset( $filter_item_name_array ) && is_array( $filter_item_name_array ) ? $filter_item_name_array : array(),
            'filter_item_val_array'        => isset( $filter_item_val_array ) && is_array( $filter_item_val_array ) ? $filter_item_val_array : array(),
            'filter_input_type_array'      => isset( $filter_input_type_array ) && is_array( $filter_input_type_array ) ? $filter_input_type_array : array(),
            'acf_multi_select_type_expect' => 'acfselectmulitple',
            'note'                         => 'If filter_input_type shows acfselect only for a multi-select field, markup was wrong and meta_query used a single LIKE on the whole string.',
        );
    }

    // Preserve search terms from URL-driven requests (e.g. ?filter=true&s=Garden),
    // even when Search field payloads are sparse on button-submit flows.
    $request_search_param = $request->get_param('s');
    if ( is_string( $request_search_param ) ) {
        $request_search_param = trim( wp_unslash( $request_search_param ) );
        if ( $request_search_param !== '' ) {
            $search_keyword = sanitize_text_field( $request_search_param );
        }
    }

    // Build a lookup so we can detect the originating input type per filter name.
    // This helps distinguish checkbox AND values (a|b means intersection)
    // from hierarchical taxonomy paths (parent|child means child term).
    $filter_input_type_lookup = array();
    if (
        !empty($filter_item_name_array) &&
        !empty($filter_input_type_array) &&
        is_array($filter_item_name_array) &&
        is_array($filter_input_type_array)
    ) {
        $filter_count = min(count($filter_item_name_array), count($filter_input_type_array));
        for ($i = 0; $i < $filter_count; $i++) {
            $lookup_name = isset($filter_item_name_array[$i]) ? trim($filter_item_name_array[$i]) : '';
            $lookup_type = isset($filter_input_type_array[$i]) ? strtolower(trim($filter_input_type_array[$i])) : '';
            if ($lookup_name === '' || $lookup_type === '' || $is_internal_filter_name($lookup_name)) {
                continue;
            }
            if (!isset($filter_input_type_lookup[$lookup_name])) {
                $filter_input_type_lookup[$lookup_name] = array();
            }
            if (!in_array($lookup_type, $filter_input_type_lookup[$lookup_name], true)) {
                $filter_input_type_lookup[$lookup_name][] = $lookup_type;
            }
        }
    }

    if (!isset($args) || !is_array($args)) {
        $args = array();
    }

    if ( null !== $request->get_param('exclude_posts') ) {
        $args['post__not_in'] = explode( ',', sanitize_text_field( $request->get_param('exclude_posts') ) );
    }

    // FIX: When reset is clicked (no filter values sent), clear taxonomy/filter-related args from the query
    // This ensures the WP_Query returns unfiltered posts, not posts filtered by the previous filter state.
    // The query parameter might still contain tax_query from the previous filter because JS sends data-filter-var
    // which was updated from the last filter response.
    //
    // IMPORTANT: When paginating from a Search Posts module, filter_item_val is also empty but the
    // query parameter already has tax_query / meta_query baked in from the search form. We must not
    // clear those — doing so shows all posts instead of the filtered set on page 2+.
    // Detection: check whether the incoming query already contains meaningful filter state.
    $daf_reset_was_archive_query = false; // Track if we're clearing an archive-like query (for order preservation later)
    if ( ( $is_reset_request || empty( $filter_item_val ) ) && isset( $args ) && is_array( $args ) ) {
        if ( $daf_debug ) {
            $debug_log['constraint_tracking_before_reset_logic'] = array(
                'is_reset_request' => $is_reset_request,
                'filter_item_val_raw' => $filter_item_val,
                'has_taxonomy_key' => isset( $args['taxonomy'] ),
                'has_term_key' => isset( $args['term'] ),
                'has_tax_query_key' => isset( $args['tax_query'] ),
                'has_meta_query_key' => isset( $args['meta_query'] ),
                'tax_query_preview' => isset( $args['tax_query'] ) ? $args['tax_query'] : 'NOT SET',
                'meta_query_preview' => isset( $args['meta_query'] ) ? $args['meta_query'] : 'NOT SET',
            );
        }

        // Check if the query already has a real tax_query (non-empty items beyond just 'relation')
        $query_has_tax_query = false;
        if ( isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
            foreach ( $args['tax_query'] as $key => $tq_item ) {
                if ( $key !== 'relation' && is_array( $tq_item ) && ! empty( $tq_item ) ) {
                    $query_has_tax_query = true;
                    break;
                }
            }
        }

        // Check if the query already has a real meta_query
        $query_has_meta_query = false;
        if ( isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ) {
            foreach ( $args['meta_query'] as $mq_item ) {
                if ( is_array( $mq_item ) && ! empty( $mq_item ) ) {
                    $query_has_meta_query = true;
                    break;
                }
            }
        }

        // Category/tag archives (and some loop JSON) encode constraints via cat/category_name/tag
        // vars, not only tax_query clauses. Treat those like encoded filter state so pagination
        // does not strip the archive and return unrelated posts.
        $query_has_builtin_tax_archive = function_exists( 'daf_rest_query_has_builtin_taxonomy_archive_constraints' )
            && daf_rest_query_has_builtin_taxonomy_archive_constraints( $args );

        // If the query already encodes filter state (pagination from Search Posts), skip clearing.
        // Otherwise this is a genuine reset — clear stale filter args.
        if ( $daf_debug ) {
            $debug_log['constraint_tracking_reset_decision'] = array(
                'query_has_tax_query' => $query_has_tax_query,
                'query_has_meta_query' => $query_has_meta_query,
                'query_has_builtin_taxonomy_archive_constraints' => $query_has_builtin_tax_archive,
                'will_clear_filter_constraints' => ( $is_reset_request || ( ! $query_has_tax_query && ! $query_has_meta_query && ! $query_has_builtin_tax_archive ) ),
                'reason' => $is_reset_request ? 'explicit_reset' : ( ( ! $query_has_tax_query && ! $query_has_meta_query && ! $query_has_builtin_tax_archive ) ? 'no_meaningful_query_constraints' : 'preserve_encoded_constraints' ),
            );
        }

        if ( $is_reset_request || ( ! $query_has_tax_query && ! $query_has_meta_query && ! $query_has_builtin_tax_archive ) ) {
            // Before clearing, check if this was an archive-like query (for order preservation later)
            if (isset($args['taxonomy']) || isset($args['term']) || isset($args['category_name']) || 
                isset($args['tag']) || isset($args['cat']) || isset($args['tag_id']) || isset($args['tax_query'])) {
                $daf_reset_was_archive_query = true;
            }

            // Clear taxonomy-related args that might be left over from previous filter
            unset( $args['taxonomy'] );
            unset( $args['term'] );
            unset( $args['term_id'] );
            unset( $args['tax_query'] );
            unset( $args['cat'] );
            unset( $args['category_name'] );
            unset( $args['tag'] );
            unset( $args['tag_id'] );
            unset( $args['tag_slug__in'] );
            unset( $args['tag_slug__and'] );
            unset( $args['tag__in'] );
            unset( $args['tag__and'] );
            unset( $args['category__in'] );
            unset( $args['category__and'] );
            unset( $args['meta_query'] );
            // Clear product_cat for WooCommerce
            unset( $args['product_cat'] );
        }

        if ( $daf_debug ) {
            $debug_log['constraint_tracking_after_reset_logic'] = array(
                'has_taxonomy_key' => isset( $args['taxonomy'] ),
                'has_term_key' => isset( $args['term'] ),
                'has_tax_query_key' => isset( $args['tax_query'] ),
                'has_meta_query_key' => isset( $args['meta_query'] ),
                'tax_query_after' => isset( $args['tax_query'] ) ? $args['tax_query'] : 'NOT SET',
                'meta_query_after' => isset( $args['meta_query'] ) ? $args['meta_query'] : 'NOT SET',
            );
        }
    }
    // here get custom table name and columns name
    $acfCustomDatabase = !empty($request->get_param('acfCustomDatabase')) && is_array($request->get_param('acfCustomDatabase')) 
    ? array_map(function($item) {
        $item = is_array($item) ? $item : array();
        $column_map_input = isset($item['column_map']) ? sanitize_text_field($item['column_map']) : '';
        $field = $column_map_input !== '' ? get_field_object($column_map_input) : array();
        $column_map = isset($field['name']) ? $field['name'] : ''; // Set the column name
        return [
            'table_map'  => isset($item['table_map']) ? sanitize_text_field($item['table_map']) : '',
            'column_map' => $column_map_input,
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

    // When the loop uses multiple post types, data-filter-var carries post_type as an array.
    // data-posttype on the loop is often a hyphen-joined token (e.g. events-location) for the DOM,
    // not a real WordPress post type — it must not override the decoded array (WP_Query would search CPT "events-location" and return nothing).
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
    
    // Normalize placeholder post types from frontend (auto-detect/autodetect) to real WP post types.
    // If only placeholders are present, prefer data-posttype request param, then fallback to "post".
    $posttype_raw = $args['post_type'];
    $posttype_list = is_array($posttype_raw) ? $posttype_raw : array($posttype_raw);
    $posttype_list = array_map('trim', array_map('strval', $posttype_list));
    $placeholder_post_types = array('auto-detect', 'autodetect', 'auto_detect', 'auto', 'detect', '');
    $posttype_list = array_values(array_filter($posttype_list, function($pt) use ($placeholder_post_types) {
        return !in_array(strtolower($pt), $placeholder_post_types, true);
    }));

    if ( function_exists( 'daf_rest_expand_posttype_list_hyphen_tokens' ) ) {
        $posttype_list = daf_rest_expand_posttype_list_hyphen_tokens( $posttype_list );
    }

    if (empty($posttype_list)) {
        $posttype_param = $request->get_param('posttype');
        if (!empty($posttype_param) && is_string($posttype_param)) {
            $posttype_from_param = array_map('trim', explode(',', $posttype_param));
            $posttype_from_param = array_values(array_filter($posttype_from_param, function($pt) use ($placeholder_post_types) {
                return !in_array(strtolower($pt), $placeholder_post_types, true);
            }));
            if (!empty($posttype_from_param)) {
                $posttype_list = $posttype_from_param;
            }
        }
    }

    if (empty($posttype_list)) {
        $posttype_list = array('post');
    }

    $args['post_type'] = $posttype_list;
    $posttype = $posttype_list;
    $post_type = is_array($posttype) ? $posttype[0] : $posttype; // Default fallback for single post type usage
    $paged_var = $post_type . '_page';
    
    // Ensure $posttype is always an array for consistency (WP_Query and foreach loops expect array)
    if (!is_array($posttype)) {
        $posttype = array($posttype);
    }

    // WordPress CPT archives often paginate with {post_type}_page in the URL (e.g. transactions_page).
    // URL→filter sync on the client can forward those as fake "filters", producing empty meta_query results.
    if ( isset( $filter_item_name_array ) && is_array( $filter_item_name_array ) ) {
        $daf_pagination_query_var_names = array( 'page', 'paged', 'p_page', 'cpage', 'post_page', 'product_page' );
        foreach ( $posttype as $daf_pt_for_paged_var ) {
            $daf_pt_key = sanitize_key( is_string( $daf_pt_for_paged_var ) ? $daf_pt_for_paged_var : (string) $daf_pt_for_paged_var );
            if ( $daf_pt_key !== '' ) {
                $daf_pagination_query_var_names[] = $daf_pt_key . '_page';
            }
        }
        $daf_pagination_query_var_names = array_unique( array_map( 'strtolower', $daf_pagination_query_var_names ) );

        // Never let pagination query vars survive in decoded args; they are transport state, not filters.
        if ( isset( $args ) && is_array( $args ) ) {
            foreach ( $daf_pagination_query_var_names as $daf_pagination_key ) {
                if ( isset( $args[ $daf_pagination_key ] ) ) {
                    unset( $args[ $daf_pagination_key ] );
                }
            }
            if ( isset( $args['query_vars'] ) && is_array( $args['query_vars'] ) ) {
                foreach ( $daf_pagination_query_var_names as $daf_pagination_key ) {
                    if ( isset( $args['query_vars'][ $daf_pagination_key ] ) ) {
                        unset( $args['query_vars'][ $daf_pagination_key ] );
                    }
                }
            }
        }
        if ( $daf_debug ) {
            $debug_log['pagination_var_guard'] = array(
                'removed_query_var_names' => $daf_pagination_query_var_names,
            );
        }

        if ( ! isset( $filter_item_val_array ) || ! is_array( $filter_item_val_array ) ) {
            $filter_item_val_array = array();
        }
        $daf_pruned_names = array();
        $daf_pruned_vals  = array();
        $daf_use_filter_ids   = isset( $filter_item_id_array ) && is_array( $filter_item_id_array );
        $daf_use_filter_types = isset( $filter_input_type_array ) && is_array( $filter_input_type_array );
        $daf_pruned_ids   = $daf_use_filter_ids ? array() : null;
        $daf_pruned_types = $daf_use_filter_types ? array() : null;
        for ( $daf_pi = 0, $daf_pc = count( $filter_item_name_array ); $daf_pi < $daf_pc; $daf_pi++ ) {
            $daf_raw_name = isset( $filter_item_name_array[ $daf_pi ] ) ? $filter_item_name_array[ $daf_pi ] : '';
            $daf_trim_name = is_string( $daf_raw_name ) ? trim( $daf_raw_name ) : '';
            if ( $daf_trim_name !== '' && in_array( strtolower( $daf_trim_name ), $daf_pagination_query_var_names, true ) ) {
                continue;
            }
            $daf_pruned_names[] = $filter_item_name_array[ $daf_pi ];
            $daf_pruned_vals[]  = isset( $filter_item_val_array[ $daf_pi ] ) ? $filter_item_val_array[ $daf_pi ] : '';
            if ( $daf_use_filter_ids ) {
                $daf_pruned_ids[] = isset( $filter_item_id_array[ $daf_pi ] ) ? $filter_item_id_array[ $daf_pi ] : '';
            }
            if ( $daf_use_filter_types ) {
                $daf_pruned_types[] = isset( $filter_input_type_array[ $daf_pi ] ) ? $filter_input_type_array[ $daf_pi ] : '';
            }
        }
        $filter_item_name_array = $daf_pruned_names;
        $filter_item_val_array  = $daf_pruned_vals;
        if ( $daf_use_filter_ids ) {
            $filter_item_id_array = $daf_pruned_ids;
        }
        if ( $daf_use_filter_types ) {
            $filter_input_type_array = $daf_pruned_types;
        }
        $filter_item_name = implode( ', ', $filter_item_name_array );
        $filter_item_val  = implode( ', ', $filter_item_val_array );
        if ( isset( $filter_item_id ) ) {
            $filter_item_id = $daf_use_filter_ids ? implode( ', ', $filter_item_id_array ) : '';
        }
        if ( isset( $filter_input_type ) ) {
            $filter_input_type = $daf_use_filter_types ? implode( ', ', $filter_input_type_array ) : '';
        }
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
    // Lock to request page: later merges from decoded query JSON must not override this.
    $daf_locked_filter_paged = max( 1, (int) $args['paged'] );

    if ($daf_debug || $debug_requested) {
        $debug_log['1b_paged_override'] = array(
            'raw_current_page_param' => $request->get_param('current_page'),
            'sanitized_current_page' => $current_page,
            'args_paged_after_override' => $args['paged'],
            'args_paged_from_query_json' => isset($debug_log['2_decoded_args']['paged']) ? $debug_log['2_decoded_args']['paged'] : 'not yet logged',
            'postnumber_param' => $request->get_param('postnumber'),
        );
    }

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
    $stock_visibility_mode = !empty($request->get_param('stock_visibility_mode')) ? sanitize_text_field($request->get_param('stock_visibility_mode')) : 'inherit';
    if (!in_array($stock_visibility_mode, array('inherit', 'hide', 'show'), true)) {
        $stock_visibility_mode = 'inherit';
    }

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
    $original_post_ids = !empty($request->get_param('original_post_ids')) ? sanitize_text_field($request->get_param('original_post_ids')) : '';
    $reset_post_ids_for_order = array();

    if ($filter_initial_only === 'on' && !empty($initial_post_ids)) {
        // Convert the comma-separated string of initial post IDs into an array
        $initial_post_ids_array = explode(',', $initial_post_ids);
        
        // Restrict all subsequent filters to these initially loaded posts
        $args['post__in'] = $initial_post_ids_array;
    }

    // On reset, restore the original query rather than constraining to specific post IDs.
    // The frontend's initial_post_ids only contains the first page of a paginated loop
    // (e.g. 6 of 41 posts), so using post__in would cap found_posts and break the
    // result count for ANY paginated loop (archives, CPT loops, blog pages, etc.).
    // The original query parameters (post type, taxonomy context, etc.) are sufficient
    // to reproduce the initial results.  Only use post__in on reset when the loop is
    // explicitly non-paginated (posts_per_page = -1), meaning initial IDs are complete.
    if ( $is_reset_request ) {
        $reset_ids_source = ! empty( $original_post_ids ) ? $original_post_ids : $initial_post_ids;
        $initial_post_ids_array = array_values(
            array_filter(
                array_map( 'absint', explode( ',', $reset_ids_source ) )
            )
        );
        $is_non_paginated = ( (int) $postnumber === -1 );
        if ( ! empty( $initial_post_ids_array ) && $is_non_paginated ) {
            $reset_post_ids_for_order = $initial_post_ids_array;
            $args['post__in'] = $initial_post_ids_array;
            $args['orderby']  = 'post__in';
            unset( $args['order'] );
        }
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
    $module_stock_status = $stock_status;

    if (!empty($filter_item_name_array)) {
        // Build a map of filter names to their values to check if we have actual filter values
        $filter_name_to_value = array();
        if (!empty($filter_item_val_array) && is_array($filter_item_val_array) && count($filter_item_name_array) === count($filter_item_val_array)) {
            foreach ($filter_item_name_array as $idx => $filter_name) {
                if ($is_internal_filter_name($filter_name)) {
                    continue;
                }
                $filter_val = isset($filter_item_val_array[$idx]) ? trim($filter_item_val_array[$idx]) : '';
                if (!empty($filter_val) && $filter_val !== 'all' && $filter_val !== 'null') {
                    $filter_name_to_value[$filter_name] = $filter_val;
                }
            }
        }

        if ( $search_keyword === '' && isset( $filter_name_to_value['s'] ) ) {
            $search_keyword = sanitize_text_field( $filter_name_to_value['s'] );
        }
        
        foreach ($filter_item_name_array as $filter_name) {
            if ($is_internal_filter_name($filter_name)) {
                continue;
            }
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
                // IF SEARCH TEXT - only unset when we have a new non-empty value so we don't
                // wipe the base query's search (e.g. on search results page initial filter run).
                if ($filter_name == "s") {
                    if ( isset( $filter_name_to_value['s'] ) && $filter_name_to_value['s'] !== '' ) {
                        unset($args['s']);
                    }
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

    // When data_fields is empty (e.g. pagination after search redirect), build from URL so filters apply.
    // Mirrors includes/ajaxcalls/filter_ajax.php (filter_url_query + HTTP_REFERER) for REST clients.
    $daf_url_query = '';
    $filter_url_query_param = $request->get_param( 'filter_url_query' );
    if ( is_string( $filter_url_query_param ) ) {
        $daf_url_query = trim( ltrim( sanitize_text_field( $filter_url_query_param ), '?' ) );
    }
    if ( ( ! isset( $data_fields ) || empty( $data_fields ) ) && $daf_url_query !== '' ) {
        $daf_skip_keys = array( 'filter', 'page', 'p_page', 'paged', 'cpage', 'post_page', 'product_page', 'orderby', 'is_search', 'post_type', 'security', 'action', 's', 'daf_debug', 'debug' );
        $daf_fields_from_url = array();
        parse_str( $daf_url_query, $daf_url_params );
        if ( is_array( $daf_url_params ) ) {
            foreach ( $daf_url_params as $daf_key => $daf_val ) {
                if ( in_array( $daf_key, $daf_skip_keys, true ) ) {
                    continue;
                }
                if ( is_string( $daf_key ) && preg_match( '/_page$/i', $daf_key ) ) {
                    continue;
                }
                if ( strpos( $daf_key, 'utm_' ) === 0 || $daf_key === 'gclid' || $daf_key === 'fbclid' ) {
                    continue;
                }
                if ( $daf_val === '' || $daf_val === null ) {
                    continue;
                }
                $daf_val = is_string( $daf_val ) ? sanitize_text_field( $daf_val ) : sanitize_text_field( (string) $daf_val );
                $daf_fields_from_url[] = array(
                    'fieldList' => array(
                        array(
                            'name'       => $daf_key,
                            'val'        => $daf_val,
                            'type'       => 'other',
                            'acf_type'   => '',
                            'val_type'   => '',
                        ),
                    ),
                );
            }
        }
        if ( ! empty( $daf_fields_from_url ) ) {
            $data_fields = $daf_fields_from_url;
            $request->set_param( 'data_fields', $daf_fields_from_url );
        }
    }
    if ( ( ! isset( $data_fields ) || empty( $data_fields ) ) && $daf_url_query === '' && ! empty( $_SERVER['HTTP_REFERER'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Referer parsed below
        $daf_referer = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        $daf_ref_query = wp_parse_url( $daf_referer, PHP_URL_QUERY );
        if ( is_string( $daf_ref_query ) && $daf_ref_query !== '' ) {
            $daf_skip_keys = array( 'filter', 'page', 'p_page', 'paged', 'cpage', 'post_page', 'product_page', 'orderby', 'is_search', 'post_type', 'security', 'action', 's', 'daf_debug', 'debug' );
            $daf_fields_from_url = array();
            parse_str( $daf_ref_query, $daf_url_params );
            if ( is_array( $daf_url_params ) ) {
                foreach ( $daf_url_params as $daf_key => $daf_val ) {
                    if ( in_array( $daf_key, $daf_skip_keys, true ) ) {
                        continue;
                    }
                    if ( is_string( $daf_key ) && preg_match( '/_page$/i', $daf_key ) ) {
                        continue;
                    }
                    if ( strpos( $daf_key, 'utm_' ) === 0 || $daf_key === 'gclid' || $daf_key === 'fbclid' ) {
                        continue;
                    }
                    if ( $daf_val === '' || $daf_val === null ) {
                        continue;
                    }
                    $daf_val = is_string( $daf_val ) ? sanitize_text_field( $daf_val ) : sanitize_text_field( (string) $daf_val );
                    $daf_fields_from_url[] = array(
                        'fieldList' => array(
                            array(
                                'name'       => $daf_key,
                                'val'        => $daf_val,
                                'type'       => 'other',
                                'acf_type'   => '',
                                'val_type'   => '',
                            ),
                        ),
                    );
                }
            }
            if ( ! empty( $daf_fields_from_url ) ) {
                $data_fields = $daf_fields_from_url;
                $request->set_param( 'data_fields', $daf_fields_from_url );
            }
        }
    }
    if ( ! isset( $data_fields ) ) {
        $data_fields = array();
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

    $daf_non_filter_param_names = array(
        'filter',
        'page',
        'p_page',
        'paged',
        'orderby',
        'is_search',
        'post_type',
        'security',
        'action',
        'page_id',
        'p',
        'preview',
        'preview_id',
        'preview_nonce',
        'daf_debug',
        'lang',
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
            
            if (
                $val === '' ||
                $val === 'null' ||
                $name === '' ||
                in_array($name, $existing_filter_names) ||
                in_array($name, $daf_non_filter_param_names, true)
            ) {
                continue;
            }
            
            $is_taxonomy = in_array($name, $post_taxonomies) ||
                          in_array($name, $post_cat_array) || 
                          taxonomy_exists($name) ||
                          (isset($wc_product_attributes) && is_array($wc_product_attributes) && in_array($name, $wc_product_attributes));

            if ( $is_taxonomy && $val !== '' ) {
                $delimiter = strpos( $val, '|' ) !== false ? '|' : ( strpos( $val, ',' ) !== false ? ',' : '' );
                if ( '' !== $delimiter ) {
                    $raw_terms = explode( $delimiter, $val );
                    $norm_terms = array();
                    foreach ( $raw_terms as $raw_term ) {
                        $normalized_term = sanitize_title( trim( $raw_term ) );
                        if ( '' !== $normalized_term ) {
                            $norm_terms[] = $normalized_term;
                        }
                    }
                    $val = implode( $delimiter, $norm_terms );
                } else {
                    $val = sanitize_title( $val );
                }
            }
            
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
                    if ( $value['name'] == 'post_type' || in_array( $value['name'], $daf_non_filter_param_names, true ) ) {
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
                                        $normalized_terms = array_values(
                                            array_filter(
                                                array_map(
                                                    static function($term_slug) {
                                                        return sanitize_title(trim($term_slug));
                                                    },
                                                    $val_and_array
                                                )
                                            )
                                        );

                                        $filter_name = isset($value['name']) ? $value['name'] : '';
                                        $filter_type = isset($value['type']) ? strtolower((string) $value['type']) : '';
                                        $lookup_types_for_filter = isset($filter_input_type_lookup[$filter_name]) ? $filter_input_type_lookup[$filter_name] : array();
                                        $is_checkbox_filter = (
                                            $filter_type === 'checkbox' ||
                                            in_array('checkbox', $lookup_types_for_filter, true)
                                        );
                                        $is_hierarchical_path = false;
                                        $taxonomy_obj = get_taxonomy($value['name']);

                                        // Detect true hierarchical parent->child path values:
                                        // e.g. parent|child should use child term only.
                                        // Non-hierarchical multi-term values should use AND intersection.
                                        if (
                                            $taxonomy_obj &&
                                            !empty($taxonomy_obj->hierarchical) &&
                                            count($normalized_terms) > 1
                                        ) {
                                            $path_term_objects = array();
                                            foreach ($normalized_terms as $path_term_slug) {
                                                $path_term = get_term_by('slug', $path_term_slug, $value['name']);
                                                if (!$path_term || is_wp_error($path_term)) {
                                                    $path_term_objects = array();
                                                    break;
                                                }
                                                $path_term_objects[] = $path_term;
                                            }

                                            if (count($path_term_objects) === count($normalized_terms)) {
                                                $is_hierarchical_path = true;
                                                for ($term_index = 1; $term_index < count($path_term_objects); $term_index++) {
                                                    $current_term = $path_term_objects[$term_index];
                                                    $expected_parent = $path_term_objects[$term_index - 1];
                                                    if ((int) $current_term->parent !== (int) $expected_parent->term_id) {
                                                        $is_hierarchical_path = false;
                                                        break;
                                                    }
                                                }
                                            }
                                        }

                                        if ($is_checkbox_filter || !$is_hierarchical_path) {
                                            // Checkbox "Multiple Select Relation = AND":
                                            // each selected taxonomy term must match.
                                            $and_tax_query = array('relation' => 'AND');
                                            foreach ($normalized_terms as $term_slug) {
                                                $and_tax_query[] = array(
                                                    'taxonomy' => $value['name'],
                                                    'field' => 'slug',
                                                    'terms' => array($term_slug),
                                                    'operator' => 'IN'
                                                );
                                            }
                                            if (count($and_tax_query) > 1) {
                                                $tax_query[] = $and_tax_query;
                                            }
                                        } else {
                                            // Hierarchical taxonomy path (e.g. parent|child):
                                            // keep using the last (most specific) term.
                                            $last_term = trim(end($normalized_terms));
                                            if ($last_term !== '') {
                                                $tax_query[] = array(
                                                    'taxonomy' => $value['name'],
                                                    'field' => 'slug',
                                                    'terms' => array($last_term),
                                                    'operator' => 'IN'
                                                );
                                            }
                                        }
                                    } else {
                                        $terms_array = explode(',', $value['val']);
                                        $tax_query[] = array(
                                            'taxonomy' => $value['name'],
                                            'field' => 'slug',
                                            'terms' => $terms_array,
                                            'operator' => 'IN'
                                        );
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
                                $candidate_search_keyword = isset( $value['val'] ) ? trim( (string) $value['val'] ) : '';
                                if ( $candidate_search_keyword !== '' ) {
                                    $search_keyword = sanitize_text_field( $candidate_search_keyword );
                                }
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

                                    // When datepicker sends a single date that equals today (Ymd), it is often an
                                    // unset/default value (e.g. field initialized to today). Applying it would
                                    // AND with search and return 0 results when the user only intended to search.
                                    // Skip applying this date filter when value is exactly today (filterable).
                                    // Use site timezone and UTC so we match both (server may be UTC while datepicker uses site/local date).
                                    $apply_datepicker_when_today = apply_filters( 'daf_apply_datepicker_when_today', false );
                                    $today_ymd_site = function_exists( 'wp_date' ) ? wp_date( 'Ymd' ) : date_i18n( 'Ymd' );
                                    $today_ymd_utc  = gmdate( 'Ymd' );
                                    if ( count( $range_value ) == 1 ) {
                                        $raw = trim( $range_value[0] );
                                        // Value may already be Ymd (e.g. 20260219); strtotime is not reliable for that in all PHP versions
                                        $single_date_ymd = ( preg_match( '/^\d{8}$/', $raw ) ) ? $raw : gmdate( 'Ymd', strtotime( $raw ) );
                                        $is_today = ( $single_date_ymd === $today_ymd_site || $single_date_ymd === $today_ymd_utc );
                                        if ( ! $apply_datepicker_when_today && $is_today ) {
                                            // Skip: value is today, treat as "no date selected"
                                            if ( $log_filter_processing ) {
                                                if ( ! isset( $debug_log['non_taxonomy_filter_processing'] ) ) {
                                                    $debug_log['non_taxonomy_filter_processing'] = array();
                                                }
                                                $debug_log['non_taxonomy_filter_processing'][] = array(
                                                    'filter_name' => $value['name'],
                                                    'filter_value' => $value['val'],
                                                    'filter_type' => 'datepicker',
                                                    'skipped_reason' => 'value_equals_today_treated_as_unset',
                                                );
                                            }
                                        } else {
                                            $meta_query[] = array(
                                                'key' => $value['name'],
                                                'value' => $single_date_ymd,
                                                'compare' => '=',
                                                'type'  => 'DATE',
                                            );
                                        }
                                    } else {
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
                                        // Serialized ACF multi-select: split commas so LIKE matches meta (same logic as filter_ajax.php).
                                        $raw_multi_val = isset( $value['val'] ) ? trim( wp_unslash( (string) $value['val'] ) ) : '';
                                        if ( '' !== $raw_multi_val ) {
                                            $val_and_array = explode( '|', $raw_multi_val );
                                            if ( count( $val_and_array ) > 1 ) {
                                                $query_arr = array( 'relation' => 'AND' );
                                                foreach ( $val_and_array as $or_value ) {
                                                    $or_value  = trim( $or_value );
                                                    $val_array = array_values( array_filter( array_map( 'trim', explode( ',', $or_value ) ), 'strlen' ) );
                                                    if ( count( $val_array ) > 1 ) {
                                                        $query_sub_arr = array( 'relation' => 'OR' );
                                                        foreach ( $val_array as $meta_val ) {
                                                            $query_sub_arr[] = array(
                                                                'key'     => $value['name'],
                                                                'value'   => '"' . $meta_val . '"',
                                                                'type'    => $type,
                                                                'compare' => 'LIKE',
                                                            );
                                                        }
                                                        $query_arr[] = $query_sub_arr;
                                                    } elseif ( count( $val_array ) === 1 ) {
                                                        $query_arr[] = array(
                                                            'key'     => $value['name'],
                                                            'value'   => '"' . $val_array[0] . '"',
                                                            'type'    => $type,
                                                            'compare' => 'LIKE',
                                                        );
                                                    }
                                                }
                                                if ( count( $query_arr ) > 1 ) {
                                                    $meta_query[] = $query_arr;
                                                }
                                            } else {
                                                $val_array = array_values( array_filter( array_map( 'trim', explode( ',', $raw_multi_val ) ), 'strlen' ) );
                                                if ( count( $val_array ) > 1 ) {
                                                    $query_arr = array( 'relation' => 'OR' );
                                                    foreach ( $val_array as $meta_val ) {
                                                        $query_arr[] = array(
                                                            'key'     => $value['name'],
                                                            'value'   => '"' . $meta_val . '"',
                                                            'type'    => $type,
                                                            'compare' => 'LIKE',
                                                        );
                                                    }
                                                    $meta_query[] = $query_arr;
                                                } else {
                                                    $meta_query[] = array(
                                                        'key'     => $value['name'],
                                                        'value'   => '"' . $val_array[0] . '"',
                                                        'type'    => $type,
                                                        'compare' => 'LIKE',
                                                    );
                                                }
                                            }
                                        }
                                    }
                                } else if ($value['type'] == "map_address") {

                                    $address = str_replace(" ", "+", $value['val']);

                                    if ($acf_map_lat == '' && $acf_map_lng == '') {
                                        $et_google_api_settings = get_option('et_google_api_settings');
                                        if (isset($et_google_api_settings['api_key'])) {
                                            $key = $et_google_api_settings['api_key'];
                                            $geocode_url = "https://maps.google.com/maps/api/geocode/json?address=$address&sensor=false&key=" . rawurlencode( $key );
                                            $geocode_response = wp_remote_get(
                                                $geocode_url,
                                                array(
                                                    'timeout' => 10,
                                                )
                                            );
                                            if ( ! is_wp_error( $geocode_response ) ) {
                                                $geocode_body = wp_remote_retrieve_body( $geocode_response );
                                                $json = json_decode( $geocode_body );
                                                if (
                                                    isset( $json->results[0]->geometry->location->lat ) &&
                                                    isset( $json->results[0]->geometry->location->lng )
                                                ) {
                                                    $acf_map_lat = $json->results[0]->geometry->location->lat;
                                                    $acf_map_lng = $json->results[0]->geometry->location->lng;
                                                }
                                            }
                                        }
                                        // Fallback to Nominatim if Google geocode not available or failed
                                        if ( ( $acf_map_lat === '' || $acf_map_lng === '' ) && function_exists( 'daf_geocode_address' ) ) {
                                            $coords = daf_geocode_address( $value['val'] );
                                            if ( is_array( $coords ) && isset( $coords['lat'], $coords['lng'] ) ) {
                                                $acf_map_lat = $coords['lat'];
                                                $acf_map_lng = $coords['lng'];
                                            }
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

    // Map radius filter: restrict to posts within radius of address/map center.
    // $address_filter_var is set when processing data_fields type "map_address" with lat/lng/radius.
    if ( is_array( $address_filter_var ) && ! empty( $address_filter_var['is_filter'] ) && function_exists( 'daf_get_post_ids_within_radius' ) ) {
        $center_lat = (float) $address_filter_var['lat'];
        $center_lng = (float) $address_filter_var['lng'];
        $radius_km = (float) $address_filter_var['radius'];
        if ( strtolower( (string) $address_filter_var['radius_unit'] ) === 'mi' || strtolower( (string) $address_filter_var['radius_unit'] ) === 'miles' ) {
            $radius_km *= 1.60934;
        }
        $map_field = ! empty( $address_filter_var['address_field'] ) ? $address_filter_var['address_field'] : $dmach_map_acf;
        if ( $radius_km > 0 && $map_field !== '' ) {
            $ids = daf_get_post_ids_within_radius( $center_lat, $center_lng, $radius_km, $posttype, $map_field );
            $args['post__in'] = ! empty( $ids ) ? $ids : array( 0 );
            if ( $daf_debug ) {
                $debug_log['map_radius_filter'] = array(
                    'center_lat' => $center_lat,
                    'center_lng' => $center_lng,
                    'radius_km' => $radius_km,
                    'map_field' => $map_field,
                    'post__in_count' => count( $args['post__in'] ),
                    'post__in_sample' => array_slice( $args['post__in'], 0, 15 ),
                );
            }
        } elseif ( $daf_debug ) {
            $debug_log['map_radius_skipped'] = array(
                'reason' => $radius_km <= 0 ? 'radius_zero' : 'map_field_empty',
                'radius_km' => $radius_km,
                'map_field' => $map_field,
            );
        }
    } elseif ( $daf_debug && ( $acf_map_radius !== '' || $request->get_param( 'map_radius' ) !== null ) ) {
        // Map params were sent but address_filter_var was not set (geocode failed or lat/lng/radius missing).
        $debug_log['map_radius_not_applied'] = array(
            'reason' => 'address_filter_var_not_set',
            'acf_map_lat' => $acf_map_lat !== '' ? '(set)' : '(empty)',
            'acf_map_lng' => $acf_map_lng !== '' ? '(set)' : '(empty)',
            'acf_map_radius' => $acf_map_radius !== '' ? $acf_map_radius : '(empty)',
            'acf_map_radius_type' => $acf_map_radius_type !== '' ? $acf_map_radius_type : '(empty)',
            'acf_map_field' => $acf_map_field !== '' ? $acf_map_field : '(empty)',
        );
    }

    // NOTE: We only store the grouping taxonomy in args here.
    // The actual SQL clause hook must be added right before the query runs, because this endpoint
    // temporarily removes `posts_clauses` and other query-modifying hooks to prevent third-party
    // plugins from hijacking results. Adding the hook too early would be removed.
    if ( null !== $request->get_param( 'groupping_taxonomy' ) ) {
        $args['groupping_taxonomy'] = sanitize_key( $request->get_param( 'groupping_taxonomy' ) );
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

        // Clear local $tax_query after transferring onload items to $args['tax_query'].
        // The onload_cats block uses relation => 'OR' internally (for multi-post-type support),
        // but that relation must not leak into the later tax_query merge which sets the
        // top-level relation for the entire query.
        $tax_query = array( 'relation' => 'AND' );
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
    
    // Check if this is a reset scenario (onload values are being applied OR reset button clicked)
    // $daf_reset_was_archive_query is set earlier when we detect a reset is clearing archive-like args
    $is_reset_scenario = (!empty($onload_cats) || !empty($onload_tags) || (!empty($onload_taxomony) && $onload_tax_choose != 'none'));
    
    // IMPORTANT: If a sort order is explicitly requested (sortorder is not empty),
    // this is NOT a reset button click - user is actively changing sort order
    // The preserve_order logic should only apply when truly resetting to original state
    $is_sortorder_change = !empty($sortorder) && $sortorder !== '';
    $is_reset_button_clicked = (($is_reset_request || empty($filter_item_val)) && isset($daf_reset_was_archive_query) && $daf_reset_was_archive_query && !$is_sortorder_change);
    
    // Check if decoded query looks like an archive query
    // Note: $daf_reset_was_archive_query catches cases where we already cleared the taxonomy args earlier
    $is_archive_query = false;
    if (isset($args['taxonomy']) && isset($args['term'])) {
        $is_archive_query = true;
    } elseif (isset($args['category_name']) || isset($args['tag'])) {
        $is_archive_query = true;
    } elseif (isset($args['cat']) || isset($args['tag_id'])) {
        $is_archive_query = true;
    } elseif (isset($daf_reset_was_archive_query) && $daf_reset_was_archive_query) {
        // We already detected this was an archive query before clearing taxonomy args
        $is_archive_query = true;
    }
    
    if (($is_reset_scenario && $is_archive_query) || $is_reset_button_clicked) {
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
    
    // Preserve post_status from decoded query so private/draft CPTs are included when the loop shows them
    $post_status_for_query = 'publish';
    if ( isset( $args['post_status'] ) ) {
        $decoded_status = $args['post_status'];
        if ( is_array( $decoded_status ) && ! empty( $decoded_status ) ) {
            $post_status_for_query = $decoded_status;
        } elseif ( is_string( $decoded_status ) && $decoded_status !== '' ) {
            $post_status_for_query = $decoded_status;
        }
    }
    $args_url = array(
        'post_type' => $posttype,
        'post_status' => $post_status_for_query,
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
            'post_status' => $post_status_for_query,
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
        } elseif ($sortorder == "rating") {
            $_GET['orderby'] = 'rating' . ( $sortasc === 'desc' ? '-desc' : '-asc' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Setting WooCommerce orderby parameter in REST context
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

        // Manually handle WooCommerce rating ordering: WooCommerce's posts_clauses filter is removed before our query runs, so use meta_key/orderby like price
        if ($sortorder == "rating" && class_exists('woocommerce') && (in_array('product', $posttype) || in_array('product_variation', $posttype))) {
            $args['meta_key'] = '_wc_average_rating';
            $args['orderby'] = 'meta_value_num';
            $args['order'] = ! empty( $sortasc ) ? $sortasc : 'DESC';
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

    // Apply secondary sort from the module's original query to guarantee
    // deterministic ordering across pages. Without this, posts that share the
    // same primary sort value can appear on multiple pages.
    if ( is_array( $decoded_query_args ) ) {
        $secondary_sort     = isset( $decoded_query_args['custom_secondary_sort'] )     ? $decoded_query_args['custom_secondary_sort']     : '';
        $secondary_sort_dir = isset( $decoded_query_args['custom_secondary_sort_dir'] ) ? $decoded_query_args['custom_secondary_sort_dir'] : 'ASC';

        if ( ! empty( $secondary_sort ) && isset( $args['orderby'] ) ) {
            $primary_orderby = $args['orderby'];
            $primary_order   = isset( $args['order'] ) ? $args['order'] : 'ASC';

            // Only convert to multi-sort array when the primary sort is a
            // simple WP field (string). Meta-based sorts use meta_key + orderby
            // = meta_value which needs different handling.
            if ( is_string( $primary_orderby ) && ! in_array( $primary_orderby, array( 'meta_value', 'meta_value_num' ), true ) ) {
                $args['orderby'] = array(
                    $primary_orderby => $primary_order,
                    $secondary_sort  => $secondary_sort_dir,
                );
                unset( $args['order'] );
            }
        }
    }

    $args['meta_query'] = array_merge($args['meta_query'], $meta_query);

    if ( function_exists( 'daf_normalize_meta_query_csv_like_to_in' ) ) {
        $args['meta_query'] = daf_normalize_meta_query_csv_like_to_in( $args['meta_query'] );
    }

    // Only merge tax_query if it has actual query items (not just relation key)
    // An empty tax_query with only 'relation' causes WP_Query to return 0 results
    $tax_query_items = array_filter($tax_query, function($key) {
        return $key !== 'relation';
    }, ARRAY_FILTER_USE_KEY);
    
    if (!empty($tax_query_items)) {
        // Use the existing args relation if set, otherwise default to AND.
        // Never inherit the local $tax_query relation (e.g. onload_cats uses OR internally
        // for multi-post-type support, which must not become the top-level relation).
        $existing_relation = isset($args['tax_query']['relation']) ? $args['tax_query']['relation'] : 'AND';
        $merged_items = array();
        
        // Helper function to validate tax_query item (supports both flat clauses and nested groups).
        // A valid item can be:
        // - A flat clause: taxonomy + non-empty terms
        // - A group clause: relation + at least one valid child clause/group
        $is_valid_tax_query_item = null;
        $is_valid_tax_query_item = function($item) use (&$is_valid_tax_query_item) {
            if (!is_array($item) || empty($item)) {
                return false;
            }

            // Flat taxonomy clause.
            if (isset($item['taxonomy']) && !empty($item['taxonomy']) && isset($item['terms'])) {
                $terms = is_array($item['terms']) ? $item['terms'] : array($item['terms']);
                foreach ($terms as $term) {
                    $candidate = is_string($term) ? trim($term) : $term;
                    if ($candidate !== '' && $candidate !== 'all' && $candidate !== 'null') {
                        return true;
                    }
                }
                return false;
            }

            // Nested relation group.
            if (isset($item['relation']) && in_array(strtoupper((string) $item['relation']), array('AND', 'OR'), true)) {
                foreach ($item as $group_key => $group_item) {
                    if ($group_key === 'relation') {
                        continue;
                    }
                    if ($is_valid_tax_query_item($group_item)) {
                        return true;
                    }
                }
            }

            return false;
        };
        
        // Get existing items from args (excluding relation)
        if (isset($args['tax_query']) && is_array($args['tax_query'])) {
            foreach ($args['tax_query'] as $key => $item) {
                if ($key !== 'relation' && $is_valid_tax_query_item($item)) {
                    $merged_items[] = $item;
                }
            }
        }
        
        // Add new items from tax_query, skipping any that duplicate an
        // existing clause (same taxonomy/field/terms/operator combination).
        $existing_signatures = array();
        foreach ($merged_items as $existing) {
            $existing_signatures[] = daf_tax_query_item_signature($existing);
        }

        foreach ($tax_query_items as $item) {
            if ($is_valid_tax_query_item($item)) {
                $sig = daf_tax_query_item_signature($item);
                if (!in_array($sig, $existing_signatures, true)) {
                    $merged_items[] = $item;
                    $existing_signatures[] = $sig;
                }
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

    // Only set search when we have a non-empty keyword; otherwise preserve base query's 's' (e.g. search results page).
    if ( isset( $search_keyword ) && $search_keyword !== '' ) {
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

        $exclude_outofstock_from_visibility = false;
        if ('hide' === $stock_visibility_mode) {
            $exclude_outofstock_from_visibility = true;
        } elseif ('inherit' === $stock_visibility_mode) {
            $exclude_outofstock_from_visibility = (
                'yes' === get_option( 'woocommerce_hide_out_of_stock_items' )
                && $module_stock_status !== ''
                && $stock_status !== 'outofstock'
                && $stock_status !== 'onbackorder'
            );
        }

        if ( $exclude_outofstock_from_visibility ) {
            $product_visibility_not_in[] = $product_visibility_terms['outofstock'];
        }

        if ( $log_filter_processing ) {
            $debug_log['stock_visibility_mode'] = array(
                'mode' => $stock_visibility_mode,
                'exclude_outofstock_from_visibility' => $exclude_outofstock_from_visibility,
                'woocommerce_hide_out_of_stock_items' => get_option( 'woocommerce_hide_out_of_stock_items' ),
                'module_stock_status' => $module_stock_status,
                'requested_stock_status' => $stock_status,
            );
        }

        if ( ! empty( $product_visibility_not_in ) ) {
            $args['tax_query'][] = array(
                'taxonomy' => 'product_visibility',
                'field' => 'term_taxonomy_id',
                'terms' => $product_visibility_not_in,
                'operator' => 'NOT IN',
            );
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

    // Apply onload taxonomy terms (used for "reset" / initial state).
    // Guard against invalid values like "none" which would otherwise create an invalid tax_query
    // and return no posts (common when module stores unset values as the literal string "none").
    if ( $onload_terms !== "" && count( $posttype ) != 0 ) {
        $onload_taxonomy_sanitized = isset( $onload_taxonomy ) ? sanitize_key( $onload_taxonomy ) : '';
        $onload_terms_sanitized = is_string( $onload_terms ) ? trim( $onload_terms ) : '';

        if (
            $onload_taxonomy_sanitized !== ''
            && $onload_taxonomy_sanitized !== 'none'
            && $onload_terms_sanitized !== ''
            && $onload_terms_sanitized !== 'none'
            && taxonomy_exists( $onload_taxonomy_sanitized )
        ) {
            $terms = array_filter(
                array_map( 'sanitize_title', array_map( 'trim', explode( ',', $onload_terms_sanitized ) ) )
            );

            if ( ! empty( $terms ) ) {
                $args['tax_query'][] = array(
                    'taxonomy' => $onload_taxonomy_sanitized,
                    'field'    => 'slug',
                    'terms'    => $terms,
                    'operator' => 'IN',
                );
            }
        }
    }


    if ($product_id !== '') {
        $args = apply_filters('divi_archive_post_args', $args, $product_id = null);
    } else {
        $post_id_args = get_the_ID(); 
        $args = apply_filters('divi_archive_post_args', $args, $post_id_args = null);
    }

    if ($daf_debug || $debug_requested) {
        $debug_log['2b_after_filters'] = array(
            'paged_after_apply_filters' => isset($args['paged']) ? $args['paged'] : 'NOT SET',
            'posts_per_page_after_apply_filters' => isset($args['posts_per_page']) ? $args['posts_per_page'] : 'NOT SET',
        );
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
                $escaped_stock_status = esc_sql( sanitize_text_field( $w_query->query_vars['stock_status'] ) );
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Value sanitized with esc_sql() and sanitize_text_field(); posts_clauses filter requires string concatenation
                $clauses['where'] = $clauses['where'] . " AND IF(ISNULL(child_posts.ID), meta_parent.meta_value, meta_child.meta_value) = '{$escaped_stock_status}' "; 
            }

            if ( !empty( $w_query->query_vars['post__not_in'] ) ) {
                $post_ids = array_filter( array_map( 'absint', $w_query->query_vars['post__not_in'] ) );
                if ( ! empty( $post_ids ) ) {
                    $post_ids_list = implode( ',', $post_ids );
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- IDs sanitized with absint()
                    $clauses['where'] = $clauses['where'] . " AND child_posts.ID NOT IN ( {$post_ids_list} ) ";
                }
            }

            if ( !empty( $w_query->query_vars['product_attrs'] ) ) {
                $product_attrs = $w_query->query_vars['product_attrs'];
                foreach ( $product_attrs as $ind => $attr ) {
                    $escaped_attr_name = esc_sql( sanitize_key( $attr['attr_name'] ) );
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Value sanitized with esc_sql() and sanitize_key(); posts_clauses filter requires string concatenation
                    $clauses['join'] .= " 
                        LEFT JOIN {$wpdb->postmeta} AS child_meta{$ind} ON child_meta{$ind}.post_id = child_posts.id AND child_meta{$ind}.meta_key = 'attribute_{$escaped_attr_name}'
                    ";

                    if ( $attr['attr_val'] != '' ) {
                        // if $attr['attr_val'] has comma separated values
                        if ( strpos( $attr['attr_val'], ',' ) !== false ) {
                            $attr_vals = explode( ',', $attr['attr_val'] );
                            $attr_vals = array_map( 'sanitize_text_field', $attr_vals );
                            $attr_vals = array_map( 'esc_sql', $attr_vals );
                            $first_val = $attr_vals[0];
                            $values_list = "'" . implode( "','", $attr_vals ) . "'";
                            
                            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Values sanitized with sanitize_text_field() and esc_sql()
                            $clauses['where'] .= "
                                AND IF(ISNULL(child_posts.ID), '{$first_val}', child_meta{$ind}.meta_value) IN ({$values_list})
                            ";
                        } else {
                            $attr_val = esc_sql( sanitize_text_field( $attr['attr_val'] ) );
                            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Value sanitized with sanitize_text_field() and esc_sql()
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
    
                $cache_key = 'unavailable_filter_posts_' . md5( $sql );
                $unavailable_posts = wp_cache_get( $cache_key, 'daf_postloop_cache' );

                if ( false === $unavailable_posts ) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Values are sanitized with sanitize_key(), sanitize_text_field(), and esc_sql()
                    $unavailable_posts = $wpdb->get_results( $sql, ARRAY_A ); 
                    wp_cache_set( $cache_key, $unavailable_posts, 'daf_postloop_cache', HOUR_IN_SECONDS );
                }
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

                $cache_key = 'unavailable_filter_posts_' . md5( $sql );
                $unavailable_posts = get_transient( $cache_key );

                if ( false === $unavailable_posts ) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Values are sanitized with sanitize_key(), sanitize_text_field(), and esc_sql()
                    $unavailable_posts = $wpdb->get_results( $sql, ARRAY_A ); 
                    set_transient( $cache_key, $unavailable_posts, HOUR_IN_SECONDS );
                }
            }
        } 
 
        if ( !empty( $unavailable_posts ) ) { 
            $unavailable_posts = array_column($unavailable_posts, 'post_parent'); 
            $args['post__not_in'] = $unavailable_posts; 
        } 
    }

    // When out-of-stock visibility is forced to "hide", parent-level stock visibility is not enough
    // for variable products. Ensure we only keep parent products that have at least one matching
    // in-stock variation for the currently selected product attributes (e.g. pa_talla=7-5).
    if (
        class_exists('woocommerce')
        && 'hide' === $stock_visibility_mode
        && in_array('product', $posttype, true)
        && !in_array('product_variation', $posttype, true)
        && !empty($current_product_attributes)
    ) {
        $variation_sql = "
            SELECT DISTINCT parent_posts.ID AS product_id
            FROM {$wpdb->posts} AS parent_posts
            INNER JOIN {$wpdb->posts} AS child_posts
                ON child_posts.post_parent = parent_posts.ID
                AND child_posts.post_type = 'product_variation'
                AND child_posts.post_status = 'publish'
            INNER JOIN {$wpdb->postmeta} AS child_stock
                ON child_stock.post_id = child_posts.ID
                AND child_stock.meta_key = '_stock_status'
                AND child_stock.meta_value = 'instock'
        ";

        $variation_attr_index = 0;
        foreach ($current_product_attributes as $attr) {
            if (empty($attr['attr_name']) || !isset($attr['attr_val']) || '' === trim((string) $attr['attr_val'])) {
                continue;
            }

            $attr_name = sanitize_key($attr['attr_name']);
            if ('' === $attr_name) {
                continue;
            }

            $raw_attr_val = (string) $attr['attr_val'];
            $normalized_attr_vals = preg_split('/[\\|,]/', $raw_attr_val);
            $normalized_attr_vals = array_values(array_filter(array_map(static function($term) {
                $term = sanitize_title(trim((string) $term));
                return '' !== $term ? $term : null;
            }, is_array($normalized_attr_vals) ? $normalized_attr_vals : array())));

            if (empty($normalized_attr_vals)) {
                continue;
            }

            $meta_key = 'attribute_' . $attr_name;
            $meta_key_escaped = esc_sql($meta_key);
            $meta_alias = 'variation_attr_' . $variation_attr_index;
            $meta_alias_escaped = esc_sql($meta_alias);

            $term_values_escaped = array_map(static function($term) {
                return "'" . esc_sql($term) . "'";
            }, $normalized_attr_vals);
            $term_values_sql = implode(',', $term_values_escaped);

            $variation_sql .= "
                INNER JOIN {$wpdb->postmeta} AS {$meta_alias_escaped}
                    ON {$meta_alias_escaped}.post_id = child_posts.ID
                    AND {$meta_alias_escaped}.meta_key = '{$meta_key_escaped}'
                    AND {$meta_alias_escaped}.meta_value IN ({$term_values_sql})
            ";
            $variation_attr_index++;
        }

        $variation_sql .= "
            WHERE parent_posts.post_type = 'product'
              AND parent_posts.post_status = 'publish'
        ";

        $variation_cache_key = 'daf_matching_instock_variation_products_' . md5($variation_sql);
        $matching_variation_products = wp_cache_get($variation_cache_key, 'daf_postloop_cache');

        if (false === $matching_variation_products) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- SQL parts are sanitized with sanitize_key(), sanitize_title(), and esc_sql()
            $matching_variation_products = $wpdb->get_col($variation_sql);
            wp_cache_set($variation_cache_key, $matching_variation_products, 'daf_postloop_cache', HOUR_IN_SECONDS);
        }

        $matching_variation_products = array_values(array_filter(array_map('absint', (array) $matching_variation_products)));

        if ($log_filter_processing) {
            $debug_log['variation_stock_visibility_constraint'] = array(
                'mode' => $stock_visibility_mode,
                'current_product_attributes' => $current_product_attributes,
                'matching_parent_count' => count($matching_variation_products),
                'matching_parent_sample' => array_slice($matching_variation_products, 0, 20),
            );
        }

        if (empty($matching_variation_products)) {
            // Force no matches while preserving query shape.
            $args['post__in'] = array(0);
        } elseif (!empty($args['post__in']) && is_array($args['post__in'])) {
            $existing_post_in = array_values(array_filter(array_map('absint', $args['post__in'])));
            $args['post__in'] = array_values(array_intersect($existing_post_in, $matching_variation_products));
            if (empty($args['post__in'])) {
                $args['post__in'] = array(0);
            }
        } else {
            $args['post__in'] = $matching_variation_products;
        }
    }

    if (!empty($sticky_posts_behavior)) {
        switch ($sticky_posts_behavior) {
            case 'include_normally':
                // Include sticky posts but do NOT pin them to the top (treat them like normal posts).
                // This also prevents WordPress from running special sticky logic that can reorder results
                // and break grouped ordering.
                $args['ignore_sticky_posts'] = 1;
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
        
        // Recursively search tax_query (including nested OR/AND groups) for a
        // matching taxonomy with an IN operator so we can merge terms into it
        // instead of adding a duplicate entry.
        $taxonomy_found = false;
        if (!empty($args['tax_query'])) {
            $taxonomy_found = daf_tax_query_contains_taxonomy(
                $args['tax_query'],
                $taxonomy_to_add
            );
        }
        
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

        $query_meta_items_before = 0;
        $query_tax_items_before  = 0;
        if ( is_array( $decoded_query_args ) ) {
            if ( isset( $decoded_query_args['meta_query'] ) && is_array( $decoded_query_args['meta_query'] ) ) {
                foreach ( $decoded_query_args['meta_query'] as $mq_key => $mq_item ) {
                    if ( $mq_key !== 'relation' && is_array( $mq_item ) && ! empty( $mq_item ) ) {
                        $query_meta_items_before++;
                    }
                }
            }
            if ( isset( $decoded_query_args['tax_query'] ) && is_array( $decoded_query_args['tax_query'] ) ) {
                foreach ( $decoded_query_args['tax_query'] as $tq_key => $tq_item ) {
                    if ( $tq_key !== 'relation' && is_array( $tq_item ) && ! empty( $tq_item ) ) {
                        $query_tax_items_before++;
                    }
                }
            }
        }
        $debug_log['constraint_diff_decoded_to_final'] = array(
            'decoded_has_post__in' => is_array( $decoded_query_args ) && isset( $decoded_query_args['post__in'] ),
            'final_has_post__in' => isset( $args['post__in'] ),
            'decoded_post__in_count' => ( is_array( $decoded_query_args ) && isset( $decoded_query_args['post__in'] ) && is_array( $decoded_query_args['post__in'] ) ) ? count( $decoded_query_args['post__in'] ) : 'NOT SET',
            'final_post__in_count' => ( isset( $args['post__in'] ) && is_array( $args['post__in'] ) ) ? count( $args['post__in'] ) : 'NOT SET',
            'decoded_meta_query_items_count' => $query_meta_items_before,
            'final_meta_query_items_count' => $meta_query_items_count,
            'decoded_tax_query_items_count' => $query_tax_items_before,
            'final_tax_query_items_count' => $tax_query_items_count,
            'decoded_search_value' => ( is_array( $decoded_query_args ) && array_key_exists( 's', $decoded_query_args ) ) ? $decoded_query_args['s'] : 'NOT SET',
            'final_search_value' => array_key_exists( 's', $args ) ? $args['s'] : 'NOT SET',
        );
    }

    // Ensure Divi Machine custom search stays active for AJAX filter requests.
    // Some filter cleanup paths can strip posts_search callbacks, which prevents
    // ACF textarea/group search from running even when `s` is present.
    $dmach_posts_search_added = false;
    if (
        ! empty( $args['s'] ) &&
        function_exists( 'dmach_advanced_custom_search' ) &&
        function_exists( 'dmach_get_option_value' )
    ) {
        // Always re-attach during AJAX search requests when `s` exists.
        // Some environments store DM search options differently (or as legacy values),
        // so gating on option shape can prevent the callback from ever attaching.
        if ( ! has_filter( 'posts_search', 'dmach_advanced_custom_search' ) ) {
            add_filter( 'posts_search', 'dmach_advanced_custom_search', 20, 2 );
            $dmach_posts_search_added = true;
        }
    }

    // Temporarily remove query-modifying filters to prevent plugins (Advanced Post Cache, 
    // SearchWP, etc.) from hijacking WP_Query results and returning wrong post types during AJAX pagination.
    // IMPORTANT: WPML/Polylang filters are preserved to ensure language filtering works correctly.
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
    
    // Patterns for filters we want to PRESERVE (WPML, Polylang, and other language plugins)
    // These are critical for multi-language sites to show only posts in the current language
    $preserve_patterns = array(
        'SitePress',           // WPML main class
        'WPML',                // WPML related classes
        'wpml',                // WPML functions
        'Polylang',            // Polylang classes
        'PLL',                 // Polylang shorthand
        'pll_',                // Polylang functions
        'icl_',                // WPML functions (icl = ICanLocalize)
        'dmach_advanced_custom_search', // Divi Machine ACF search integration (posts_search)
    );
    
    foreach ($filters_to_remove as $filter_name) {
        if (isset($wp_filter[$filter_name])) {
            // Clone the filter to save it
            $saved_filters[$filter_name] = clone $wp_filter[$filter_name];
            
            // Instead of removing all filters, selectively remove non-WPML/Polylang filters
            $preserved_callbacks = array();
            
            foreach ($wp_filter[$filter_name]->callbacks as $priority => $callbacks) {
                foreach ($callbacks as $callback_id => $callback_data) {
                    $should_preserve = false;
                    
                    // Check if this callback should be preserved
                    $callback = $callback_data['function'];
                    $callback_string = '';
                    
                    if (is_string($callback)) {
                        $callback_string = $callback;
                    } elseif (is_array($callback) && count($callback) >= 2) {
                        // Object method or static method
                        if (is_object($callback[0])) {
                            $callback_string = get_class($callback[0]) . '::' . $callback[1];
                        } elseif (is_string($callback[0])) {
                            $callback_string = $callback[0] . '::' . $callback[1];
                        }
                    } elseif ($callback instanceof Closure) {
                        // For closures, we can't easily identify them, so we'll skip them
                        // Most WPML/Polylang hooks use named methods, not closures
                        $callback_string = 'Closure';
                    }
                    
                    // Check if callback matches any preserve pattern
                    foreach ($preserve_patterns as $pattern) {
                        if (stripos($callback_string, $pattern) !== false) {
                            $should_preserve = true;
                            break;
                        }
                    }
                    
                    if ($should_preserve) {
                        if (!isset($preserved_callbacks[$priority])) {
                            $preserved_callbacks[$priority] = array();
                        }
                        $preserved_callbacks[$priority][$callback_id] = $callback_data;
                    }
                }
            }
            
            // Remove all filters first
            remove_all_filters($filter_name);
            
            // Re-add preserved callbacks (WPML/Polylang)
            foreach ($preserved_callbacks as $priority => $callbacks) {
                foreach ($callbacks as $callback_data) {
                    add_filter($filter_name, $callback_data['function'], $priority, $callback_data['accepted_args']);
                }
            }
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
    
    // Map radius filter: restrict results to posts within radius of address/center (non-taxonomy filter).
    // Address/radius can come from request params or from decoded query (data-filter-var), e.g. indirizzo/map_radius in $args.
    $map_radius_ids = null;
    $map_address_from_request = $request->get_param( 'indirizzo' );
    if ( ( $map_address_from_request === null || trim( (string) $map_address_from_request ) === '' ) && isset( $args['indirizzo'] ) && is_string( $args['indirizzo'] ) && trim( $args['indirizzo'] ) !== '' ) {
        $map_address_from_request = trim( $args['indirizzo'] );
    }
    $map_radius_from_request   = $request->get_param( 'map_radius' );
    if ( ( $map_radius_from_request === null || $map_radius_from_request === '' ) && isset( $args['map_radius'] ) && $args['map_radius'] !== '' ) {
        $map_radius_from_request = $args['map_radius'];
    }
    $map_radius_unit_from_request = $request->get_param( 'map_radius_unit' );
    if ( ( $map_radius_unit_from_request === null || $map_radius_unit_from_request === '' ) && isset( $args['map_radius_unit'] ) && $args['map_radius_unit'] !== '' ) {
        $map_radius_unit_from_request = $args['map_radius_unit'];
    }
    $map_lat_from_request     = $request->get_param( 'acf_map_lat' );
    $map_lng_from_request     = $request->get_param( 'acf_map_lng' );
    if ( ( $map_lat_from_request === null || $map_lat_from_request === '' ) && isset( $args['acf_map_lat'] ) && $args['acf_map_lat'] !== '' ) {
        $map_lat_from_request = $args['acf_map_lat'];
    }
    if ( ( $map_lng_from_request === null || $map_lng_from_request === '' ) && isset( $args['acf_map_lng'] ) && $args['acf_map_lng'] !== '' ) {
        $map_lng_from_request = $args['acf_map_lng'];
    }
    // Use lat/lng from earlier in request (e.g. set from data_fields map_address processing) if still missing
    if ( ( $map_lat_from_request === null || $map_lat_from_request === '' ) && isset( $acf_map_lat ) && $acf_map_lat !== '' ) {
        $map_lat_from_request = $acf_map_lat;
    }
    if ( ( $map_lng_from_request === null || $map_lng_from_request === '' ) && isset( $acf_map_lng ) && $acf_map_lng !== '' ) {
        $map_lng_from_request = $acf_map_lng;
    }
    $map_field_from_request   = $request->get_param( 'acf_map_field' );
    if ( ( $map_field_from_request === null || $map_field_from_request === '' ) && isset( $args['acf_map_field'] ) && $args['acf_map_field'] !== '' ) {
        $map_field_from_request = $args['acf_map_field'];
    }
    if ( ( $map_radius_from_request !== null && $map_radius_from_request !== '' && (float) $map_radius_from_request > 0 ) &&
         ( ( $map_field_from_request !== null && $map_field_from_request !== '' ) || ( isset( $dmach_map_acf ) && $dmach_map_acf !== '' ) ) ) {
        $map_field_name = ( $map_field_from_request !== null && $map_field_from_request !== '' )
            ? sanitize_text_field( $map_field_from_request )
            : sanitize_text_field( $dmach_map_acf );
        $radius_val     = (float) $map_radius_from_request;
        $unit           = strtolower( (string) $map_radius_unit_from_request );
        if ( $unit === 'mi' || $unit === 'miles' ) {
            $radius_km = $radius_val * 1.609344;
        } else {
            $radius_km = $radius_val;
        }
        $center_lat = null;
        $center_lng = null;
        if ( $map_lat_from_request !== null && $map_lat_from_request !== '' && $map_lng_from_request !== null && $map_lng_from_request !== '' ) {
            $center_lat = (float) $map_lat_from_request;
            $center_lng = (float) $map_lng_from_request;
        } elseif ( $map_address_from_request !== null && trim( (string) $map_address_from_request ) !== '' ) {
            $address = trim( (string) $map_address_from_request );
            $coords  = function_exists( 'daf_geocode_address' ) ? daf_geocode_address( $address ) : null;
            if ( is_array( $coords ) && isset( $coords['lat'] ) && isset( $coords['lng'] ) ) {
                $center_lat = (float) $coords['lat'];
                $center_lng = (float) $coords['lng'];
            }
        }
        if ( $center_lat !== null && $center_lng !== null && function_exists( 'daf_get_post_ids_within_radius' ) ) {
            $map_radius_ids = daf_get_post_ids_within_radius( $center_lat, $center_lng, $radius_km, $posttype, $map_field_name );
            if ( $log_filter_processing ) {
                $debug_log['map_radius_filter'] = array(
                    'center_lat' => $center_lat,
                    'center_lng' => $center_lng,
                    'radius_km'  => $radius_km,
                    'map_field'  => $map_field_name,
                    'ids_count'  => count( $map_radius_ids ),
                    'ids_sample' => array_slice( $map_radius_ids, 0, 10 ),
                );
            }
        } elseif ( $log_filter_processing && $map_radius_from_request !== null && $map_radius_from_request !== '' ) {
            $debug_log['map_radius_filter'] = array(
                'skipped'   => true,
                'reason'    => 'no_center',
                'had_lat'   => ( $map_lat_from_request !== null && $map_lat_from_request !== '' ),
                'had_lng'   => ( $map_lng_from_request !== null && $map_lng_from_request !== '' ),
                'had_address' => ( $map_address_from_request !== null && trim( (string) $map_address_from_request ) !== '' ),
                'hint'      => 'Send acf_map_lat and acf_map_lng, or use the daf_geocode_address filter to resolve indirizzo to lat/lng.',
            );
        }
    }
    if ( $map_radius_ids !== null ) {
        if ( empty( $map_radius_ids ) ) {
            $args['post__in'] = array( 0 );
        } else {
            if ( isset( $args['post__in'] ) && is_array( $args['post__in'] ) && ! empty( $args['post__in'] ) ) {
                $args['post__in'] = array_values( array_intersect( $args['post__in'], $map_radius_ids ) );
                if ( empty( $args['post__in'] ) ) {
                    $args['post__in'] = array( 0 );
                }
            } else {
                $args['post__in'] = $map_radius_ids;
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

    // Convert WooCommerce rating ordering to meta_query right before query execution (WooCommerce's posts_clauses filter is removed, so we apply ordering here)
    if (isset($args['orderby']) && $args['orderby'] == 'rating' && class_exists('woocommerce')) {
        $post_type_check = isset($args['post_type']) ? $args['post_type'] : $posttype;
        $is_product_type = false;
        if (is_array($post_type_check)) {
            $is_product_type = in_array('product', $post_type_check) || in_array('product_variation', $post_type_check);
        } else {
            $is_product_type = ($post_type_check == 'product' || $post_type_check == 'product_variation');
        }
        if ($is_product_type) {
            $args['meta_key'] = '_wc_average_rating';
            $args['orderby'] = 'meta_value_num';
            $args['order'] = ! empty( $args['order'] ) ? $args['order'] : 'DESC';
        }
    }

    // FINAL RESET ORDER LOCK:
    // On explicit reset, always restore the original visible sequence captured on load.
    // This must run after all sorting conversions so nothing can override post__in ordering.
    if ( $is_reset_request && !empty( $reset_post_ids_for_order ) ) {
        $args['post__in'] = $reset_post_ids_for_order;
        $args['orderby']  = 'post__in';
        unset( $args['order'] );
    }

    // Final defensive cleanup right before WP_Query: remove accidental empty post__in/post__not_in arrays.
    // Empty post__in can force empty results.
    foreach ( array( 'post__in', 'post__not_in' ) as $id_key ) {
        if ( isset( $args[ $id_key ] ) && is_array( $args[ $id_key ] ) ) {
            $raw_ids = $args[ $id_key ];
            $has_non_empty_value = (bool) array_filter( $raw_ids, function( $v ) {
                return $v !== '' && $v !== null && $v !== false;
            } );

            if ( ! $has_non_empty_value ) {
                unset( $args[ $id_key ] );
                if ( $log_filter_processing ) {
                    $debug_log['removed_empty_id_constraints'][] = $id_key;
                }
            } else {
                $normalized_ids = array_map( 'absint', $raw_ids );
                // Keep 0 sentinel if explicitly present (some paths use [0] to force no results).
                $normalized_ids = array_values( array_filter( $normalized_ids, function( $id ) {
                    return $id >= 0;
                } ) );
                $args[ $id_key ] = $normalized_ids;
            }
        }
    }

    // WooCommerce "popularity" sort uses posts_clauses (total_sales); that filter is stripped above, so apply it here for product queries.
    $popularity_posts_clauses_cb = null;
    $post_type_for_popularity = isset( $args['post_type'] ) ? $args['post_type'] : $posttype;
    $is_product_for_popularity = is_array( $post_type_for_popularity )
        ? ( in_array( 'product', $post_type_for_popularity, true ) || in_array( 'product_variation', $post_type_for_popularity, true ) )
        : ( $post_type_for_popularity === 'product' || $post_type_for_popularity === 'product_variation' );
    if ( class_exists( 'woocommerce' ) && $is_product_for_popularity && isset( $args['orderby'] ) && $args['orderby'] === 'popularity' ) {
        $popularity_posts_clauses_cb = function( $clauses, $w_query ) {
            global $wpdb;
            $lookup_table = property_exists( $wpdb, 'wc_product_meta_lookup' ) ? $wpdb->wc_product_meta_lookup : $wpdb->prefix . 'wc_product_meta_lookup';
            if ( strpos( $clauses['join'], 'wc_product_meta_lookup' ) === false ) {
                $clauses['join'] .= " LEFT JOIN {$lookup_table} wc_product_meta_lookup ON {$wpdb->posts}.ID = wc_product_meta_lookup.product_id ";
            }
            $clauses['orderby'] = ' wc_product_meta_lookup.total_sales DESC, wc_product_meta_lookup.product_id DESC ';
            return $clauses;
        };
        add_filter( 'posts_clauses', $popularity_posts_clauses_cb, 100, 2 );
    }

    // Re-attach grouping SQL (group-by-taxonomy) AFTER interfering filters were removed.
    // Otherwise the grouping ORDER BY is stripped and group headings can repeat.
    $grouping_taxonomy_for_query = isset( $args['groupping_taxonomy'] ) ? sanitize_key( $args['groupping_taxonomy'] ) : '';
    $grouping_posts_clauses_cb = null;
    if (
        $grouping_taxonomy_for_query !== ''
        && $grouping_taxonomy_for_query !== 'none'
        && taxonomy_exists( $grouping_taxonomy_for_query )
    ) {
        // Scope the SQL hook to the *next* query only (our $fresh_query).
        // We cannot reliably depend on custom query_vars surviving parse_query,
        // and we must not affect nested queries triggered during layout rendering.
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
                // causing repeated group headings and inconsistent ordering after reset/filter.
                //
                // Instead, join a derived table that selects ONE grouping term per post.
                //
                // IMPORTANT:
                // We choose a deterministic term ID (highest term_id, or parent term_id for hierarchies)
                // so initial page load and reset/filter results stay consistent.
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

    if ( function_exists( 'daf_normalize_loop_query_arg_constraints' ) && isset( $args ) && is_array( $args ) ) {
        daf_normalize_loop_query_arg_constraints( $args );
    }

    if ( isset( $daf_locked_filter_paged ) ) {
        $args['paged'] = $daf_locked_filter_paged;
        if ( $daf_debug || $debug_requested ) {
            $debug_log['1c_paged_relock_before_wp_query'] = array(
                'locked_paged' => $daf_locked_filter_paged,
            );
        }
    }

    $query_start_time = microtime( true );
    $fresh_query = new WP_Query($args);
    $query_end_time = microtime( true );
    $query_duration_ms = round(($query_end_time - $query_start_time) * 1000, 2);
    
    if ($daf_debug) {
        $perf['wp_query_ms'] = $query_duration_ms;
        $perf['query_found_posts'] = $fresh_query->found_posts;
        $perf['query_post_count'] = $fresh_query->post_count;
    }
    
    // Debug output:
    // - If full debug mode is enabled ($daf_debug), include full SQL.
    // - If debug was requested via parameter but not fully enabled, include a SAFE summary only.
    if ( $daf_debug || $debug_requested ) {
        // Get WP_Tax_Query internal state to see what WordPress thinks the clauses are
        $wp_tax_query_info = 'NOT AVAILABLE';
        if ( isset( $fresh_query->tax_query ) && is_object( $fresh_query->tax_query ) ) {
            $wp_tax_query_info = array(
                'queries' => isset( $fresh_query->tax_query->queries ) ? $fresh_query->tax_query->queries : 'NOT SET',
                'relation' => isset( $fresh_query->tax_query->relation ) ? $fresh_query->tax_query->relation : 'NOT SET',
            );
        }

        $sample_posts = array();
        $post_ids_this_page = array();
        if ( ! empty( $fresh_query->posts ) ) {
            foreach ( $fresh_query->posts as $p ) {
                if ( isset( $p->ID ) ) {
                    $post_ids_this_page[] = (int) $p->ID;
                }
            }
            foreach ( array_slice( $fresh_query->posts, 0, 8 ) as $p ) {
                $sample_posts[] = array(
                    'ID' => isset( $p->ID ) ? (int) $p->ID : 0,
                    'g_term_id' => isset( $p->g_term_id ) ? (int) $p->g_term_id : 0,
                    'g_term_name' => isset( $p->g_term_name ) ? (string) $p->g_term_name : '',
                );
            }
        }

        $pagination_overlap_hint = null;
        $initial_ids_param       = $request->get_param( 'initial_post_ids' );
        if ( ! empty( $initial_ids_param ) && is_string( $initial_ids_param ) ) {
            $initial_ids = array_filter( array_map( 'absint', explode( ',', str_replace( ' ', '', $initial_ids_param ) ) ) );
            $overlap     = array_intersect( $post_ids_this_page, $initial_ids );
            $pagination_overlap_hint = array(
                'initial_post_ids_param_length' => strlen( $initial_ids_param ),
                'initial_ids_parsed_count'      => count( $initial_ids ),
                'overlap_ids_with_initial'      => array_values( $overlap ),
                'overlap_count'                 => count( $overlap ),
            );
        }

        $sql_request = ! empty( $fresh_query->request ) ? (string) $fresh_query->request : '';
        $after_query = array(
            'found_posts' => $fresh_query->found_posts,
            'post_count' => $fresh_query->post_count,
            'max_num_pages' => $fresh_query->max_num_pages,
            'grouping_taxonomy' => $grouping_taxonomy_for_query,
            'sql_has_grouping_join' => ( $sql_request && stripos( $sql_request, ' g_group ' ) !== false ),
            'sql_has_grouping_terms_join' => ( $sql_request && stripos( $sql_request, ' g_terms ' ) !== false ),
            'sql_has_grouping_orderby' => ( $sql_request && stripos( $sql_request, 'order by g_terms.name' ) !== false ),
            'post_ids_this_page' => $post_ids_this_page,
            'sample_posts' => $sample_posts,
            'tax_query_normalize_snapshot' => function_exists( 'daf_get_last_tax_query_normalize_snapshot' ) ? daf_get_last_tax_query_normalize_snapshot() : null,
            'orderby_stabilize_snapshot' => function_exists( 'daf_get_last_orderby_stabilize_snapshot' ) ? daf_get_last_orderby_stabilize_snapshot() : null,
            'pagination_overlap_hint' => $pagination_overlap_hint,
            'pagination_debug_readme' => 'To verify numbered pagination, compare post_ids_this_page from two requests with the same filters: current_page 1 vs 2. The browser baseline [1) ON LOAD] is first-paint order and is not the same as filtered page 1. Overlap hints require initial_post_ids (hidden field).',
            'query_vars' => array(
                'post_type' => isset( $fresh_query->query_vars['post_type'] ) ? $fresh_query->query_vars['post_type'] : 'NOT SET',
                'paged' => isset( $fresh_query->query_vars['paged'] ) ? $fresh_query->query_vars['paged'] : 'NOT SET',
                'posts_per_page' => isset( $fresh_query->query_vars['posts_per_page'] ) ? $fresh_query->query_vars['posts_per_page'] : 'NOT SET',
                'orderby' => isset( $fresh_query->query_vars['orderby'] ) ? $fresh_query->query_vars['orderby'] : 'NOT SET',
                'order' => isset( $fresh_query->query_vars['order'] ) ? $fresh_query->query_vars['order'] : 'NOT SET',
                'tax_query' => isset( $fresh_query->query_vars['tax_query'] ) ? $fresh_query->query_vars['tax_query'] : 'NOT SET',
                'meta_query' => isset( $fresh_query->query_vars['meta_query'] ) ? $fresh_query->query_vars['meta_query'] : 'NOT SET',
            ),
            'wp_tax_query_internal' => $wp_tax_query_info,
        );

        if ( $daf_debug ) {
            $after_query['sql_request'] = $sql_request ? $sql_request : 'NO REQUEST';
        }

        $debug_log['after_query'] = $after_query;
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

    // Set WooCommerce loop properties so woocommerce_result_count() renders correctly.
    // Without this, WC reads from uninitialised loop props and shows wrong totals.
    if ( function_exists( 'wc_set_loop_prop' ) && in_array( 'product', (array) $args['post_type'], true ) ) {
        wc_set_loop_prop( 'total',        $wp_query->found_posts );
        wc_set_loop_prop( 'total_pages',  $wp_query->max_num_pages );
        wc_set_loop_prop( 'per_page',     absint( $args['posts_per_page'] ) );
        wc_set_loop_prop( 'current_page', max( 1, absint( $current_page ) ) );
        wc_set_loop_prop( 'is_paginated', true );
    }

    // Remove our scoped grouping SQL hook immediately after the query runs.
    if ( is_callable( $grouping_posts_clauses_cb ) ) {
        remove_filter( 'posts_clauses', $grouping_posts_clauses_cb, 728 );
    }
    if ( is_callable( $popularity_posts_clauses_cb ) ) {
        remove_filter( 'posts_clauses', $popularity_posts_clauses_cb, 100 );
    }
    if ( isset( $GLOBALS['daf_grouping_sql_state'] ) ) {
        unset( $GLOBALS['daf_grouping_sql_state'] );
    }

    if ( $dmach_posts_search_added ) {
        remove_filter( 'posts_search', 'dmach_advanced_custom_search', 20 );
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

    // Only clear taxonomy state for explicit reset requests.
    // Do NOT use empty(filter_item_val) as a reset signal here: in button/data-fields flows
    // filter_item_val can be empty while active filters are still applied via query/data_fields.
    // Clearing tax_query in that case poisons loadmore_param.post_var and Load More drops filters.
    if ( $is_reset_request ) {
        unset( $wp_query_var['taxonomy'] );
        unset( $wp_query_var['term'] );
        unset( $wp_query_var['term_id'] );
        if ( isset( $wp_query_var['tax_query'] ) ) {
            unset( $wp_query_var['tax_query'] );
        }

        // Re-add archive page taxonomy context so Load More stays scoped to the
        // current archive (e.g. product_cat=clothing).  Without this, post_var
        // carries no taxonomy constraint and Load More fetches from all terms.
        if ( ! empty( $current_loop_taxonomy ) && ! empty( $current_loop_taxterm ) ) {
            $wp_query_var['taxonomy'] = $current_loop_taxonomy;
            $wp_query_var['term']     = $current_loop_taxterm;
        }
    }

    $resolved_posts_per_page = absint( $postnumber );
    if ( $resolved_posts_per_page < 1 ) {
        $resolved_posts_per_page = isset( $args['posts_per_page'] ) ? absint( $args['posts_per_page'] ) : 0;
    }
    if ( $resolved_posts_per_page < 1 ) {
        $resolved_posts_per_page = isset( $wp_query->query_vars['posts_per_page'] ) ? absint( $wp_query->query_vars['posts_per_page'] ) : 0;
    }
    if ( $resolved_posts_per_page < 1 ) {
        $resolved_posts_per_page = absint( $wp_query->post_count );
    }

    $loadmore_param = array(
        'post_var'        => json_encode($wp_query_var) ,
        'max_num_pages'   => $wp_query->max_num_pages,
        'current_page'    => (get_query_var('paged')) ? get_query_var('paged') : 1,
        'found_posts'     => absint( $wp_query->found_posts ),
        'posts_per_page'  => $resolved_posts_per_page,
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
        
        $is_woocommerce_archive = class_exists('woocommerce') && (in_array('product', $args['post_type']) || in_array('product_variation', $args['post_type']));
        if ($is_woocommerce_archive) {
            // Let WooCommerce render native ordering/count markup so language + classes stay intact.
            if ($show_sorting_menu == 'on' || ($resultcount == 'on' && $countposition == 'top')) {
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
        if ( $resultcount == 'on' && $countposition == 'top' && ! $is_woocommerce_archive) {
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
            $current_g_taxonomy = 0;
            $post_index = 0;
            while (have_posts()) {
                the_post();
                $post_render_start = microtime( true );
                global $product;
                if ( function_exists( 'wc_setup_product_data' ) ) {
                    wc_setup_product_data( $post );
                }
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
                

                $hide_oos_in_render = ( get_option( 'woocommerce_hide_out_of_stock_items' ) === 'yes' )
                    && $module_stock_status !== ''
                    && $stock_status !== 'outofstock'
                    && $stock_status !== 'onbackorder';
                if ( $hide_oos_in_render && ! $product->managing_stock() && ! $product->is_in_stock() ) {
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
                        
                        $product_content = daf_rest_rewrite_ajax_loop_html_classes( $product_content, $daf_filter_class_scope_id );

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
                            $post_styles = daf_rest_rewrite_ajax_loop_runtime_css_selectors( $post_styles, $daf_filter_class_scope_id );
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

                $noresult_content = daf_rest_rewrite_ajax_loop_html_classes( $noresult_content, $daf_filter_class_scope_id );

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
                    $post_styles = daf_rest_rewrite_ajax_loop_runtime_css_selectors( $post_styles, $daf_filter_class_scope_id );
                    $daf_runtime_css .= "\n" . $post_styles;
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
                            $map_infoview_content = preg_replace('/et_pb_(?!column_|row_|section_)([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                            $map_infoview_content = preg_replace('/et_pb_(?!column_|row_|section_)([a-z_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);
                            
                            // Append inline styles to marker content AFTER content transformation
                            if ( !empty( $marker_post_styles ) ) {
                                $marker_post_styles = preg_replace('/\.et_pb_(?!column_|row_|section_)([a-z_]+)_(\d+)/', '.et_pb_df_ml_${1}_${2}', $marker_post_styles);
                                $daf_runtime_css .= "\n" . $marker_post_styles;
                            }
                        }

                        // Only transform if marker_layout is 'none' (title only) - layout path already transformed above
                        if ($marker_layout == 'none') {
                            $map_infoview_content = preg_replace('/et_pb_(?!column_|row_|section_)([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                            $map_infoview_content = preg_replace('/et_pb_(?!column_|row_|section_)([a-z_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);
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
                    $post_content = daf_rest_rewrite_ajax_loop_html_classes( $post_content, $daf_filter_class_scope_id );
    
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
                        $post_styles = daf_rest_rewrite_ajax_loop_runtime_css_selectors( $post_styles, $daf_filter_class_scope_id );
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

                    $content = daf_rest_rewrite_ajax_loop_html_classes( $content, $daf_filter_class_scope_id );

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
        $animation_data_json = wp_json_encode($animation_data);
        
        $link_options_data = ( function_exists( 'et_core_is_fb_enabled' ) && !et_core_is_fb_enabled() && function_exists( 'divi_ajax_filter_handle_animation_data' ) ) ? divi_ajax_filter_handle_animation_data() : array();
        $link_options_data_json = wp_json_encode($link_options_data);

        $link_options_data_json = daf_rest_rewrite_ajax_loop_html_classes( $link_options_data_json, $daf_filter_class_scope_id );

        /*if ( empty( $animation_data ) && empty( $link_options_data ) ) {
        return;
        }*/

        if ( $animation_data ) {
            $daf_runtime_js .= "\nvar et_animation_data = " . $animation_data_json . ";";
        }

        if ( $link_options_data ) {
            $daf_runtime_js .= "\nvar et_link_options_data_ajax = " . $link_options_data_json . ";";
            $daf_runtime_js .= "\njQuery.each(et_link_options_data_ajax, function(index, element) {";
            $daf_runtime_js .= "\n  var class_name = element.class, url_name = element.url, target_name = element.target;";
            $daf_runtime_js .= "\n  jQuery('.' + class_name).click(function (event) {";
            $daf_runtime_js .= "\n    event.stopPropagation();";
            $daf_runtime_js .= "\n    if (target_name == '_blank') { window.open(url_name, '_blank'); } else { window.open(url_name, '_self'); }";
            $daf_runtime_js .= "\n  });";
            $daf_runtime_js .= "\n});";
        }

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
        $animation_data_json = wp_json_encode($animation_data);

        $link_options_data = ( function_exists( 'et_core_is_fb_enabled' ) && !et_core_is_fb_enabled() && function_exists( 'divi_ajax_filter_handle_animation_data' ) ) ? divi_ajax_filter_handle_animation_data() : array();
        $link_options_data_json = wp_json_encode($link_options_data);

        $link_options_data_json = daf_rest_rewrite_ajax_loop_html_classes( $link_options_data_json, $daf_filter_class_scope_id );

        if ( $animation_data ) {
            $daf_runtime_js .= "\nvar et_animation_data = " . $animation_data_json . ";";
        }

        if ( $link_options_data ) {
            $daf_runtime_js .= "\nvar et_link_options_data_ajax = " . $link_options_data_json . ";";
            $daf_runtime_js .= "\njQuery.each(et_link_options_data_ajax, function(index, element) {";
            $daf_runtime_js .= "\n  var class_name = element.class, url_name = element.url, target_name = element.target;";
            $daf_runtime_js .= "\n  jQuery('.' + class_name).click(function (event) {";
            $daf_runtime_js .= "\n    event.stopPropagation();";
            $daf_runtime_js .= "\n    if (target_name == '_blank') { window.open(url_name, '_blank'); } else { window.open(url_name, '_self'); }";
            $daf_runtime_js .= "\n  });";
            $daf_runtime_js .= "\n});";
        }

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
        $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l .et_pb_section ", "", $internal_style);
        $cleaned_styles = str_replace("body.woocommerce.et-db #et-boc .et-l ", "", $cleaned_styles);
        $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l ", "", $cleaned_styles);
        $cleaned_styles = str_replace("body #page-container .et_pb_section ", "", $cleaned_styles);
        $cleaned_styles = str_replace(".et-db #et-boc .et-l .et_pb_section ", "", $cleaned_styles);
        $cleaned_styles = str_replace(".et-db #et-boc .et-l ", "", $cleaned_styles);
        $temp_styles = $cleaned_styles;
        $neg_tokens = '(?!df_ml_|df_ajax_filter_|column_|row_|section_)';
        $temp_styles = preg_replace( '/et_pb_' . $neg_tokens . '([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}' . $daf_filter_class_scope_id . '_${2}_tb_body', $temp_styles );
        $temp_styles = preg_replace( '/et_pb_' . $neg_tokens . '([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ajax_filter_${1}' . $daf_filter_class_scope_id . '_${2}${3}', $temp_styles );
        $temp_styles = daf_loadmore_scope_divi_section_row_tokens( $temp_styles, $daf_filter_class_scope_id );

        $map_styles = '';

        if ($has_map == 'on' && $dmach_map_acf !== "none" && in_array($dmach_post_type, $posttype) && $map_all_posts == 'off') {
            $map_neg = '(?!df_ml_|df_ajax_filter_|column_|row_|section_)';
            $map_styles = preg_replace( '/et_pb_' . $map_neg . '([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $cleaned_styles );
            $map_styles = preg_replace( '/et_pb_' . $map_neg . '([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ml_${1}_${2}${3}', $map_styles );
            $map_cleaned_styles = preg_replace( '/\.et_pb_' . $map_neg . '([a-z|_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ml_${1}_${2}_tb_body', $cleaned_styles );
            $map_cleaned_styles = preg_replace( '/\.et_pb_' . $map_neg . '([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ml_${1}_${2}${3}', $map_cleaned_styles );
            $map_styles = $map_styles . ' ' . $map_cleaned_styles;
        }
        $cleaned_styles = preg_replace( '/\.et_pb_' . $neg_tokens . '([a-z|_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}' . $daf_filter_class_scope_id . '_${2}_tb_body', $cleaned_styles );
        $cleaned_styles = preg_replace( '/\.et_pb_' . $neg_tokens . '([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}' . $daf_filter_class_scope_id . '_${2}${3}', $cleaned_styles );
        $cleaned_styles = $temp_styles . ' ' . $cleaned_styles . ' ' . $map_styles;

        echo divi_ajax_filter_esc_previously($cleaned_styles); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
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

    $before_shop_loop = $daf_extract_inline_assets( $before_shop_loop, $daf_runtime_css, $daf_runtime_js );
    $after_shop_loop  = $daf_extract_inline_assets( $after_shop_loop, $daf_runtime_css, $daf_runtime_js );
    $css_output       = $daf_extract_inline_assets( $css_output, $daf_runtime_css, $daf_runtime_js );
    $filers_html      = $daf_extract_inline_assets( $filers_html, $daf_runtime_css, $daf_runtime_js );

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
    // so custom padding/width beats theme `.et-db #et-boc .et-l .et_pb_section` on filtered views.
    if ( function_exists( 'daf_rest_boost_structural_section_row_selector_specificity' ) ) {
        $css_output = daf_rest_boost_structural_section_row_selector_specificity( $css_output );
    }
    // Scope structural section/row tokens in final blobs (multi-loop parity with load-more).
    if ( function_exists( 'daf_loadmore_scope_divi_section_row_tokens' ) ) {
        $css_output = daf_loadmore_scope_divi_section_row_tokens( $css_output, $daf_filter_class_scope_id );
        $posts      = daf_loadmore_scope_divi_section_row_tokens( $posts, $daf_filter_class_scope_id );
    }
    // Safety net: never return HTML wrappers inside css_output.
    $css_output = preg_replace( '/<[^>]+>/', '', $css_output );

    $returned_ids = array();
    if ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) {
        $returned_ids = wp_list_pluck( $wp_query->posts, 'ID' );
        $returned_ids = array_map( 'absint', $returned_ids );
    }

    $return = array(
        'before_shop_loop' => $before_shop_loop,
        'after_shop_loop' => $after_shop_loop,
        'posts' => $posts,
        'filters' => $filers_html,
        'loadmore_param' => $loadmore_param,
        'css_output' => $css_output,
        'inline_js' => trim( $daf_runtime_js ),
        'filter_result' => $filter_result,
        'returned_post_ids' => $returned_ids,
    );

    $map_post_types = is_array( $posttype ) ? $posttype : array_filter( array_map( 'trim', explode( ',', (string) $posttype ) ) );
    if ( $has_map == 'on' && $dmach_map_acf !== "none" && in_array( $dmach_post_type, $map_post_types, true ) ) {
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

    if ( ! $daf_is_authenticated_request && ( $daf_cache === 'on' || $daf_cache === 'true' ) ) {
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $return, $daf_cache_expiry);
    }

    wp_send_json($return);
    wp_die();
}

}

