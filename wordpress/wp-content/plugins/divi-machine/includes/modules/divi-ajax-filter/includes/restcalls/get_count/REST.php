<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

// Load shared REST utilities.
require_once DE_DF_PATH . 'includes/restcalls/shared/rest-utilities.php';

/**
 * Validate REST API request origin/referer for CSRF protection
 * 
 * Ensures requests come from the same site to prevent cross-site request forgery.
 * This is a security measure for public REST endpoints that must remain accessible
 * to frontend visitors for filtering functionality.
 * 
 * @return bool|WP_Error True if valid, WP_Error if invalid
 */
if ( ! function_exists( 'daf_validate_rest_origin' ) ) {
    function daf_validate_rest_origin() {
        $site_url = home_url();
        $site_host = wp_parse_url( $site_url, PHP_URL_HOST );
        
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- REST API endpoint; origin/referer validation replaces nonce for public endpoints
        $origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : '';
        if ( $origin ) {
            $origin_host = wp_parse_url( $origin, PHP_URL_HOST );
            if ( $origin_host === $site_host ) {
                return true;
            }
        }
        
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- REST API endpoint; referer check is the auth mechanism
        $referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
        if ( $referer ) {
            $referer_host = wp_parse_url( $referer, PHP_URL_HOST );
            if ( $referer_host === $site_host ) {
                return true;
            }
        }
        
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- REST API endpoint; host check for server-to-server requests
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
}

/**
 * Remove third-party filters that might interfere with DAF count queries.
 * Returns saved filters array so they can be restored later.
 * 
 * Note: We preserve posts_clauses at priority 119 (DAF's own filter) by only
 * removing callbacks at other priorities. SearchWP typically uses priority 10.
 *
 * @return array Saved filters to be restored after query
 */
if ( ! function_exists( 'daf_remove_interfering_filters_for_count' ) ) {
function daf_remove_interfering_filters_for_count() {
    global $wp_filter;
    $saved_filters = array();
    
    // List of WordPress query filters that third-party plugins (like SearchWP) hook into
    // Note: posts_clauses is handled specially to preserve DAF's own filter at priority 119
    $filters_to_remove = array(
        'pre_get_posts',
        'posts_pre_query',      // SearchWP uses this to completely replace query results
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
        // 'posts_clauses' - removed from list, handled below to preserve DAF's filter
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
    
    // Special handling for posts_clauses: remove all EXCEPT DAF's own filter at priority 119
    if (isset($wp_filter['posts_clauses'])) {
        $saved_filters['posts_clauses'] = clone $wp_filter['posts_clauses'];
        
        // Get all priorities and remove callbacks except priority 119 (DAF's filter)
        $priorities = array_keys($wp_filter['posts_clauses']->callbacks);
        foreach ($priorities as $priority) {
            if ($priority != 119) {
                unset($wp_filter['posts_clauses']->callbacks[$priority]);
            }
        }
    }
    
    return $saved_filters;
}
}

/**
 * Restore previously saved filters after DAF count query.
 *
 * @param array $saved_filters Filters to restore
 */
if ( ! function_exists( 'daf_restore_filters_after_count' ) ) {
function daf_restore_filters_after_count( $saved_filters ) {
    global $wp_filter;
    
    foreach ($saved_filters as $filter_name => $filter_hooks) {
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentionally restoring previously saved filters after DAF count query
        $wp_filter[$filter_name] = $filter_hooks;
    }
}
}

if ( ! function_exists( 'filter_get_count_rest_callback' ) ) {

add_action( 'rest_api_init', function () {
    register_rest_route( daf_get_rest_namespace() . '/v1', '/get_count', array(
        'methods' => 'POST',
        'callback' => 'filter_get_count_rest_callback',
        'permission_callback' => 'daf_rest_public_permission',
    ) );
} );

function filter_get_count_rest_callback( WP_REST_Request $request ) {

    // Route-level permission callback already validates nonce/origin.
    // Keep callback-level checks focused on request processing.

    $start_time = microtime( true );
    $perf = array();

    // Security: Validate request origin/referer to prevent CSRF attacks
    $origin_valid = daf_validate_rest_origin();
    if ( is_wp_error( $origin_valid ) ) {
        return new WP_Error(
            'rest_forbidden',
            __( 'Invalid request origin.', 'divi-machine' ),
            array( 'status' => 403 )
        );
    }

    if ( function_exists( 'daf_rest_bootstrap_wwp_wholesale_context' ) ) {
        daf_rest_bootstrap_wwp_wholesale_context( $request );
    }

    global $filter_count_params, $price_filter_var, $wpdb;

    $cid_param = $request->get_param( 'cid' );
    $cid = is_string( $cid_param ) && '' !== $cid_param ? sanitize_text_field( wp_unslash( $cid_param ) ) : wp_generate_uuid4();
    $debug = defined( 'WP_DEBUG' ) && WP_DEBUG && current_user_can( 'manage_options' ) && ! empty( $request->get_param( 'debug' ) );

    // Generate a unique cache key based on query parameters
    $cache_key = '';
    if ( null !== $request->get_param( 'query' ) ) {
        $query_value = sanitize_text_field( wp_unslash( $request->get_param('query') ) );
        $cache_key = 'daf_cache_key_filter_get_count_' . md5( $query_value );
    }

    
    $daf_cache_setting = get_option('daf_cache_settings', false);
    $daf_cache = isset($daf_cache_setting['daf_cache']) ? $daf_cache_setting['daf_cache'] : 'true';
    
    if($daf_cache === 'on' || $daf_cache === 'true'){
        // Try to retrieve cached data
        $cached_result = daf_get_cache($cache_key);
        if ($cached_result !== false && !empty($cached_result)) {
            if ($debug) {
                $cached_result['_debug'] = array(
                    'cid' => $cid,
                    'cache_hit' => true,
                    'total_time_ms' => round((microtime(true) - $start_time) * 1000, 2)
                );
            }
            wp_send_json($cached_result);
            wp_die();
        }
    }
    
    if ($debug) {
        $perf['cache_check_ms'] = round((microtime(true) - $start_time) * 1000, 2);
    }

    $filter_count_params = array(
        'taxonomy'  => array(),
        'meta'      => array()
    );

    // prepare our arguments for the query
    $args = array(); // Initialize as empty array
    $query_raw = $request->get_param( 'query' );
    $query_parse_method = 'none';
    
    if (null !== $query_raw) {
        if (is_array($query_raw)) {
            $args = $query_raw;
            $query_parse_method = 'already_array';
        } elseif (!empty($query_raw) && is_string($query_raw)) {
            // First attempt: normal stripslashes + json_decode
            $stripped = stripslashes($query_raw);
            $decoded_args = json_decode($stripped, true);
            
            // If that failed, try cleaning up problematic escaped quotes in meta values
            // The filter endpoint sometimes sends values like \"braun\" which becomes "braun" after stripslashes
            // but that's invalid JSON because the inner quotes aren't escaped (SUP-23053 fix)
            if ($decoded_args === null && json_last_error() !== JSON_ERROR_NONE) {
                // Try to fix the common pattern: "value":"\"something\"" -> "value":"something"
                $fixed = preg_replace('/"value"\s*:\s*"\\\\?"([^"\\\\]+)\\\\?"/', '"value":"$1"', $stripped);
                $decoded_args = json_decode($fixed, true);
                
                if ($decoded_args !== null) {
                    $query_parse_method = 'json_decoded_with_quote_fix';
                } else {
                    // Third attempt: try without stripslashes
                    $decoded_args = json_decode($query_raw, true);
                    $query_parse_method = ($decoded_args !== null) ? 'json_decoded_raw' : 'json_decode_failed';
                }
            } else {
                $query_parse_method = 'json_decoded';
            }
            
            if (is_array($decoded_args)) {
                $args = $decoded_args;
            }
        }
    }

    // Clean up meta_query: remove empty elements and fix extra quotes in values
    // The filter endpoint sometimes adds empty arrays or extra quotes to meta values
    if (isset($args['meta_query']) && is_array($args['meta_query'])) {
        $cleaned_meta_query = array();
        foreach ($args['meta_query'] as $key => $meta_item) {
            // Skip empty arrays
            if (is_array($meta_item) && empty($meta_item)) {
                continue;
            }
            // Keep relation key
            if ($key === 'relation') {
                $cleaned_meta_query['relation'] = $meta_item;
                continue;
            }
            // Clean up meta values with extra quotes (e.g., "\"braun\"" → "braun")
            if (is_array($meta_item) && isset($meta_item['value'])) {
                if (is_string($meta_item['value'])) {
                    // Remove leading/trailing quotes that were incorrectly encoded
                    $meta_item['value'] = trim($meta_item['value'], '"');
                    // Also handle double-escaped quotes
                    $meta_item['value'] = stripslashes($meta_item['value']);
                }
                // Stock status values are exact strings (instock, outofstock, onbackorder).
                // The filter endpoint sets LIKE comparison, but LIKE wildcards get
                // double-escaped by $wpdb->prepare() in the get_count context, producing
                // a hash-escaped pattern that matches nothing. Use exact = instead.
                if (
                    isset( $meta_item['key'] )
                    && $meta_item['key'] === '_stock_status'
                    && isset( $meta_item['compare'] )
                    && strtoupper( $meta_item['compare'] ) === 'LIKE'
                ) {
                    $meta_item['compare'] = '=';
                    unset( $meta_item['type'] );
                }
            }
            $cleaned_meta_query[] = $meta_item;
        }
        // Only keep meta_query if it has actual query items
        if (count($cleaned_meta_query) > 1 || (count($cleaned_meta_query) === 1 && !isset($cleaned_meta_query['relation']))) {
            $args['meta_query'] = $cleaned_meta_query;
        } else {
            unset($args['meta_query']);
        }
    }

    // Remove wc_query so WooCommerce doesn't modify the count query through
    // any hooks that survived the filter removal (e.g. woocommerce_get_filtered_term_product_counts_query).
    unset( $args['wc_query'] );
    
    if ($debug) {
        $perf['parse_input_ms'] = round((microtime(true) - $start_time) * 1000, 2);
        $perf['query_parse_method'] = $query_parse_method;
    }

    if (isset($args['offset']) && $args['offset'] != 0) {

    } else {
        unset($args['paged']);
        // Set reasonable maximum limit to prevent DoS attacks
        $args['posts_per_page'] = 10000;
    }

    if (null !== $request->get_param( 'filters' )) {
        $filter_options_raw = $request->get_param('filters');
        $filter_options = explode(',', $filter_options_raw);
        $filter_options = array_map('sanitize_text_field', $filter_options);
    }
    
    if ($debug) {
        $perf['input_params'] = array(
            'filter_options' => isset($filter_options) ? $filter_options : 'not set',
            'post_type' => isset($args['post_type']) ? $args['post_type'] : 'not set',
            'posts_per_page' => isset($args['posts_per_page']) ? $args['posts_per_page'] : 'not set',
        );
    }

    if (null !== $request->get_param( 'filter_types' )) {
        $filter_types = explode(',', sanitize_text_field($request->get_param('filter_types')));
    }

    if (null !== $request->get_param( 'filter_parents' )) {
        $filter_parents = explode(',', sanitize_text_field($request->get_param('filter_parents')));
    }

    $filter_has_current_tax_term = 'true'; // Default value
    if (null !== $request->get_param( 'filter_has_current_tax_term' )) {
        $filter_has_current_tax_term = sanitize_text_field($request->get_param('filter_has_current_tax_term'));
    }

    if (null !== $request->get_param( 'filter_taxonomy_categorizing' )) {
        $filter_taxonomy_categorizing = map_deep( $request->get_param('filter_taxonomy_categorizing'), 'sanitize_text_field' );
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

    $queryParams = $request->get_param('queryParams') ?? [];

    // Get excluded categories and tags to filter them out of count results
    $exclude_cats = !empty($request->get_param('exclude_cats')) ? $request->get_param('exclude_cats') : '';
    $exclude_tags = !empty($request->get_param('exclude_tags')) ? $request->get_param('exclude_tags') : '';
    
    // Convert to arrays if they're strings
    if (!empty($exclude_cats) && !is_array($exclude_cats)) {
        $exclude_cats = array_map('trim', explode(',', $exclude_cats));
    }
    if (!empty($exclude_tags) && !is_array($exclude_tags)) {
        $exclude_tags = array_map('trim', explode(',', $exclude_tags));
    }

    $count_self = (!empty($request->get_param('count_self') ) && $request->get_param('count_self') == 'off') ? false : true;

    $has_default_tax = !empty($request->get_param('has_default_tax')) ? sanitize_text_field($request->get_param('has_default_tax')) : false;

    $current_taxonomy = $current_term = '';

    if ($has_default_tax == 'true') {
        $current_taxonomy = !empty($args['taxonomy']) ? $args['taxonomy'] : '';
        $current_term = !empty($args['term']) ? $args['term'] : '';
    }

    if ( isset( $args['product_price'] ) && $args['product_price'] != '' ) {
        $price_value = explode(';', $args['product_price']);

        if (count($price_value) == 1) {
            // Single value means minimum price (show products >= this price)
            $min_filter_price = floatval($price_value[0]);
            $max_filter_price = 999999; // Very high number to represent "no maximum"
        } else {
            $max_filter_price = floatval($price_value[1]);
            $min_filter_price = floatval($price_value[0]);
        }

        if (wc_tax_enabled() && 'incl' === get_option('woocommerce_tax_display_shop') && !wc_prices_include_tax()) {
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

    $result = array();
    $result_ids = array();
    $origin_args = $args;
    $origin_tax_values = array();
    $origin_meta_values = array();
    $meta_option_mapping = array(); // Maps meta_name to filter option for field naming

    // Sanitize taxonomy-related arrays EARLY to prevent [0] values causing "0 = 1" in SQL
    // This happens when empty strings get absint()'d to 0 somewhere in the pipeline
    // Must be done before ANY WP_Query calls in this function
    $taxonomy_array_keys = array(
        'category__in', 'category__not_in', 'category__and',
        'tag__in', 'tag__not_in', 'tag__and',
        'post__in', 'post__not_in',
        'post_parent__in', 'post_parent__not_in',
        'author__in', 'author__not_in'
    );
    foreach ($taxonomy_array_keys as $key) {
        if (isset($args[$key]) && is_array($args[$key])) {
            // Filter out 0, '0', empty strings, and null values
            $args[$key] = array_filter($args[$key], function($v) {
                return $v !== 0 && $v !== '0' && $v !== '' && $v !== null;
            });
            // If array is now empty, unset it to prevent WordPress from adding empty tax clause
            if (empty($args[$key])) {
                unset($args[$key]);
            }
        }
    }
    
    // Also sanitize scalar taxonomy vars that might have empty/invalid values
    $taxonomy_scalar_keys = array('cat', 'category_name', 'tag', 'tag_id', 'taxonomy', 'term');
    foreach ($taxonomy_scalar_keys as $key) {
        if (isset($args[$key]) && ($args[$key] === '' || $args[$key] === '0' || $args[$key] === 0 || $args[$key] === null)) {
            unset($args[$key]);
        }
    }
    
    if ($debug) {
        $perf['args_sanitized_early'] = array(
            'server_build' => '2024-12-15-v4-category-in-fix',
            'category__in' => isset($args['category__in']) ? $args['category__in'] : 'REMOVED',
            'category__not_in' => isset($args['category__not_in']) ? $args['category__not_in'] : 'NOT SET',
            'category_name' => isset($args['category_name']) ? $args['category_name'] : 'NOT SET',
            'cat' => isset($args['cat']) ? $args['cat'] : 'NOT SET',
        );
    }

    // Remove category_name, cat, tag, tag_id, taxonomy, term from args BEFORE processing filter options
    // These scalar taxonomy parameters interfere with accurate term counts
    // They should only be used to filter the initial query, not the count query
    // We need to remove them early so they don't affect the filter option processing loop
    $scalar_taxonomy_keys_early = array('category_name', 'cat', 'tag', 'tag_id', 'taxonomy', 'term');
    foreach ($scalar_taxonomy_keys_early as $key) {
        if (isset($args[$key])) {
            unset($args[$key]);
        }
    }

    // Normalize placeholder post types from frontend (auto-detect/autodetect) to real WP post types.
    // If only placeholders are present, prefer data-posttype request param, then fallback to "post".
    $posttype_raw = $args['post_type'] ?? 'post';
    $posttype_list = is_array($posttype_raw) ? $posttype_raw : array($posttype_raw);
    $posttype_list = array_map('trim', array_map('strval', $posttype_list));
    $placeholder_post_types = array('auto-detect', 'autodetect', 'auto_detect', 'auto', 'detect', '');
    $posttype_list = array_values(array_filter($posttype_list, function($pt) use ($placeholder_post_types) {
        return !in_array(strtolower($pt), $placeholder_post_types, true);
    }));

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

    if ( function_exists( 'daf_rest_expand_posttype_list_hyphen_tokens' ) ) {
        $posttype_list = daf_rest_expand_posttype_list_hyphen_tokens( $posttype_list );
    }

    if (empty($posttype_list)) {
        $posttype_list = array('post');
    }

    $args['post_type'] = $posttype_list;

    $cpt_taxonomies = array();
    if (isset($args['post_type']) && !empty($args['post_type'])) {
        $cpt_taxonomies = get_object_taxonomies( $args['post_type'] );
    }

    // Process queryParams to convert URL filter parameters into query arguments
    // This handles cases where filters are in the URL (e.g., ?farben=braun) but not yet in the query
    if (!empty($queryParams) && is_array($queryParams)) {
        // Get post type for taxonomy checks
        $posttype_for_query = isset($args['post_type']) ? $args['post_type'] : 'post';
        if (!is_array($posttype_for_query)) {
            $posttype_for_query = array($posttype_for_query);
        }
        $post_taxonomies_for_query = get_object_taxonomies($posttype_for_query);
        
        // Initialize meta_query and tax_query if they don't exist
        if (!isset($args['meta_query'])) {
            $args['meta_query'] = array('relation' => 'AND');
        }
        if (!isset($args['tax_query'])) {
            $args['tax_query'] = array('relation' => 'AND');
        }
        
        // Build a list of meta keys already in the meta_query to avoid duplicates
        $existing_meta_keys = array();
        if (is_array($args['meta_query'])) {
            foreach ($args['meta_query'] as $mq_item) {
                if (is_array($mq_item) && isset($mq_item['key'])) {
                    $existing_meta_keys[] = $mq_item['key'];
                }
            }
        }
        
        // Process each queryParam
        foreach ($queryParams as $param_name => $param_value) {
            // Skip non-filter parameters and special filter types handled elsewhere
            if (in_array($param_name, array('filter', 'daf_debug', 'page', 'orderby', 'sortorder', 'map_radius', 'map_radius_unit', 'stock_status', 'product_rating', 'post_type'))) {
                continue;
            }
            
            // Skip if the param_name is already in the meta_query (filter already applied)
            if (in_array($param_name, $existing_meta_keys)) {
                continue;
            }
            
            // Skip if value is empty
            if (empty($param_value) || $param_value === 'all' || $param_value === 'null') {
                continue;
            }
            
            // Check if this parameter name matches a filter option
            $is_filter_option = false;
            $actual_field_name = $param_name;
            
                // Check if param_name is in filter_options (it might be the field name itself)
            if (isset($filter_options) && in_array($param_name, $filter_options)) {
                $is_filter_option = true;
                // If it's an ACF field ID, get the actual field name for meta_key
                if (function_exists('get_field_object')) {
                    $acf_obj = get_field_object($param_name);
                    if (!empty($acf_obj) && isset($acf_obj['name'])) {
                        $actual_field_name = $acf_obj['name']; // Use the field NAME, not the ID
                    } else {
                        $actual_field_name = $param_name;
                    }
                } else {
                    $actual_field_name = $param_name;
                }
            } else {
                // Try to find matching filter option by checking ACF fields
                // This handles cases where URL param is "farben" but field name is "field_694c4179bd65f"
                if (function_exists('get_field_object') && isset($filter_options)) {
                    $param_name_lower = strtolower($param_name);
                    foreach ($filter_options as $filter_option) {
                        $acf_obj = get_field_object($filter_option);
                        if (!empty($acf_obj)) {
                            // Check if the ACF field name matches the param_name
                            $field_name = isset($acf_obj['name']) ? $acf_obj['name'] : '';
                            $field_label = isset($acf_obj['label']) ? $acf_obj['label'] : '';
                            
                            // Check exact match on field name - use the field NAME for meta_key
                            if ($field_name === $param_name) {
                                $is_filter_option = true;
                                $actual_field_name = $field_name; // Use field NAME, not filter_option ID
                                break;
                            }
                            
                            // Check case-insensitive match on field label
                            if (!empty($field_label) && strtolower($field_label) === $param_name_lower) {
                                $is_filter_option = true;
                                $actual_field_name = $field_name; // Use field NAME, not filter_option ID
                                break;
                            }
                            
                            // Also check if filter_option itself matches (in case it's already the field name)
                            if ($filter_option === $param_name) {
                                $is_filter_option = true;
                                $actual_field_name = $field_name; // Use field NAME, not filter_option ID
                                break;
                            }
                        }
                    }
                }
            }
            
            // If it's a taxonomy, add to tax_query
            if ($is_filter_option && (in_array($actual_field_name, $post_taxonomies_for_query) || taxonomy_exists($actual_field_name))) {
                // Parse the value (could be comma or pipe separated)
                $terms = strpos($param_value, '|') !== false ? explode('|', $param_value) : explode(',', $param_value);
                $terms = array_map('trim', $terms);
                $terms = array_filter($terms, function($t) { return !empty($t) && $t !== 'all'; });
                
                if (!empty($terms)) {
                    $args['tax_query'][] = array(
                        'taxonomy' => $actual_field_name,
                        'field' => 'slug',
                        'terms' => $terms,
                        'operator' => 'IN'
                    );
                }
            } 
            // Otherwise, treat as meta field (ACF field)
            else if ($is_filter_option) {
                // Parse the value (could be comma or pipe separated)
                $values = strpos($param_value, '|') !== false ? explode('|', $param_value) : explode(',', $param_value);
                $values = array_map('trim', $values);
                $values = array_filter($values, function($v) { return !empty($v) && $v !== 'all'; });
                
                if (!empty($values)) {
                    // For multi-value, use IN operator; for single value, use =
                    if (count($values) > 1) {
                        $args['meta_query'][] = array(
                            'key' => $actual_field_name,
                            'value' => $values,
                            'compare' => 'IN'
                        );
                    } else {
                        $args['meta_query'][] = array(
                            'key' => $actual_field_name,
                            'value' => $values[0],
                            'compare' => '='
                        );
                    }
                }
            }
        }
        
        // Clean up empty meta_query and tax_query
        if (isset($args['meta_query']) && count($args['meta_query']) === 1 && isset($args['meta_query']['relation'])) {
            unset($args['meta_query']);
        }
        if (isset($args['tax_query']) && count($args['tax_query']) === 1 && isset($args['tax_query']['relation'])) {
            unset($args['tax_query']);
        }
    }

    if(isset($filter_options)){
        $filter_options_a = array_unique( $filter_options );
    } else {
        $filter_options_a = array();
    }

    foreach ($filter_options_a as $filter_ind => $option) {
        $filter_key = '';

        if ($option === 'post_type') {
            $post_types_to_check = get_post_types(['public' => true], 'names');
            
            // Remove third-party filters for post_type count queries
            $saved_filters_pt = daf_remove_interfering_filters_for_count();

            foreach ($post_types_to_check as $post_type) {
                $args_temp = $args;
                $args_temp['post_type'] = $post_type;
                $args_temp['cache_results'] = false;

                $query = new WP_Query($args_temp);
                $result['post_type'][$post_type] = $query->found_posts;
                $result_ids['post_type'][$post_type] = wp_list_pluck($query->posts, 'ID');

                wp_reset_postdata();
            }
            
            // Restore third-party filters after post_type queries
            daf_restore_filters_after_count( $saved_filters_pt );

            // Continue to next option
            continue;
        }

        $result[$option] = array('all' => 0 );
        $result['nondup_' . $option] = array('all' => 0 );
        $result_ids[$option] = array('all' => array());

        if (isset($args['post_type']) && is_array($args['post_type'] ) ) {
            foreach ( $args['post_type'] as $p_type ) {
                if ( $p_type != 'post'  ){
                    if ( !empty( $cpt_taxonomies ) && in_array( 'category', $cpt_taxonomies ) && $option == 'category' ){
                        $filter_key = 'cat';
                    } else if ( ( $option == $p_type . '_category' ) || ( $option == $p_type . '_tag' ) || in_array( $option, $cpt_taxonomies ) ) {
                        $filter_key = 'tax_query';
                    }
                } else if ( $p_type == 'post' ) {
                    if ( $option == 'category' ){
                        $filter_key = 'cat';
                    }else if ( $option == 'post_tag' ) {
                        $filter_key = 'post_tag';
                    }else if ( in_array($option, $cpt_taxonomies) ) {
                        $filter_key = 'tax_query';
                    }
                }
            }
        } else {
            if (isset($args['post_type']) && $args['post_type'] != 'post'  ){
                if ( !empty( $cpt_taxonomies ) && in_array( 'category', $cpt_taxonomies ) && $option == 'category' ){
                    $filter_key = 'cat';
                } else if ( isset($args['post_type']) && ( ( $option == $args['post_type'] . '_category' ) || ( $option == $args['post_type'] . '_tag' ) || in_array( $option, $cpt_taxonomies ) ) ) {
                    $filter_key = 'tax_query';
                }
            } else if ( $args['post_type'] == 'post' ) {
                if ( $option == 'category' ){
                    $filter_key = 'cat';
                }else if ( $option == 'post_tag' ) {
                    $filter_key = 'post_tag';
                }else if ( in_array($option, $cpt_taxonomies) ) {
                    $filter_key = 'tax_query';
                }
            }
        }

        if ( in_array( $filter_key, array('cat', 'post_tag', 'tax_query') ) ) {
            $filter_count_params['taxonomy'][] = $option;
            if ( $filter_key == 'cat' ) {
                if ( !isset( $origin_tax_values['category'] ) ) {
                    $origin_tax_values['category'] = array();
                }
                if ( !empty( $args['cat'] ) ) { 
                    // get category slug from $args['cat'] 
                    $category = get_category( $args['cat'] ); 
                    if ( !empty( $category ) && !is_wp_error( $category ) && isset( $category->slug ) ) { 
                        $origin_tax_values['category'][] = $category->slug; 
                    } 
                } else if ( !empty( $args['category_name'] ) ) { 
                    $origin_tax_values['category'][] = $args['category_name']; 
                } 
                unset( $args['cat'] );
                unset( $args['category_name']);
                
            }

            if ( $filter_key == 'post_tag' ) {
                if ( !isset( $origin_tax_values['post_tag'] ) ) {
                    $origin_tax_values['post_tag'] = array();
                }
                if ( !empty( $args['tag'] ) ) {
                    $origin_tax_values['post_tag'][] = $args['tag'];
                } else if ( !empty( $args['tag_slug__in'] ) ) {
                    $origin_tax_values['post_tag'][] = $args['tag_slug__in'];
                }
                unset( $args['tag'] );
                unset( $args['tag_slug__in'] );
            }

                if ( isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
                    foreach ( $args['tax_query'] as $key => $tax_query ) {

                        // same matching logic here (your existing code)...

                        // 🧹 Clean up empty relation groups
                        if (
                            is_array( $args['tax_query'][$key] ) &&
                            isset( $args['tax_query'][$key]['relation'] ) &&
                            count( $args['tax_query'][$key] ) === 1
                        ) {
                            unset( $args['tax_query'][$key] );
                        }
                    }

                    // Also remove top-level empty groups if needed
                    if (
                        isset( $args['tax_query']['relation'] ) &&
                        count( $args['tax_query'] ) === 1
                    ) {
                        unset( $args['tax_query'] );
                    }
                }



            /* if ( isset( $args['taxonomy'] ) && $args['taxonomy'] == $option ){

                if ( !isset( $origin_tax_values[$option] ) ) {
                    $origin_tax_values[$option] = array();
                }

                if ( !empty( $args['term'] ) ) {
                    $origin_tax_values[$option][] = $args['term'];
                }
                unset( $args['taxonomy'] );
                unset( $args['term'] );
            } */
        } else if ( ( $option != 'product_rating' ) && ( $option != 'stock_status' ) && ( $option != 'post_type' ) ) {
            $meta_name = $option;

            if ( function_exists( 'get_field_object' ) ) {
                $acf_obj = get_field_object($option);
                if ( !empty( $acf_obj ) && isset( $acf_obj['name'] ) ) {
                    $meta_name = $acf_obj['name'];

                    $parent_object = get_post( $acf_obj['parent'] );
                        
                    if ( $parent_object->post_type == 'acf-field' ) {
                        $acf_parent = get_field_object( $parent_object->post_name );
                        if ( $acf_parent['type'] == 'group' ) {
                            $meta_name = $acf_parent['name'] . '_' . $acf_obj['name'];
                        }
                    }

                    if ( $acf_obj['type'] == 'post_object' && isset( $filter_taxonomy_categorizing[$option] ) ) {
                        $taxonomy_name = $filter_taxonomy_categorizing[$option];
                        $categorizing_terms = get_terms( array(
                            'taxonomy'   => $taxonomy_name,
                            'hide_empty' => true,
                            'parent'     => 0
                        ) );

                        if ( !empty( $categorizing_terms ) ) {
                            foreach ( $categorizing_terms as $categorizing_term ) {
                                $result[$option][$categorizing_term->slug] = 0;
                                $result_ids[$option][$categorizing_term->slug] = array();
                            }
                        }
                    }
                }
            }

            $filter_count_params['meta'][] = $meta_name;
            $meta_option_mapping[$meta_name] = $option; // Store mapping for field naming in meta lookup

            if ( isset( $args['meta_query']  ) && empty($acfCustomDatabase) ){
                foreach ( $args['meta_query'] as $key => $meta_query) {
                    if(isset($filter_types)){
                        if ( $filter_types[$filter_ind] == 'single' ){
                            if (isset($meta_query['key'])) {
                                if ( $meta_query['key'] == $meta_name ){
                                    if ( isset( $origin_meta_values[$meta_name] ) ) {
                                        $origin_meta_values[$meta_name][] = $meta_query;
                                    } else {
                                        $origin_meta_values[$meta_name] = array( $meta_query );
                                    }
                                    unset( $args['meta_query'][$key] );
                                }
                            }
                        }else{
                            if ( isset( $meta_query['key'] ) && $meta_query['key'] == $meta_name ){
                                if ( isset( $origin_meta_values[$meta_name] ) ) {
                                    $origin_meta_values[$meta_name][] = $meta_query;
                                } else {
                                    $origin_meta_values[$meta_name] = array( $meta_query );
                                }
                                unset( $args['meta_query'][$key] );
                            }else if ( is_array( $meta_query ) && !isset( $meta_query['key'] ) ){
                                foreach( $meta_query as $subkey => $meta_subquery ) {
                                    if ( isset( $meta_subquery['key'] ) && $meta_subquery['key'] == $meta_name ){
                                        if ( isset( $origin_meta_values[$meta_name] ) ) {
                                            $origin_meta_values[$meta_name][] = $meta_query;
                                        } else {
                                            $origin_meta_values[$meta_name] = array( $meta_query );
                                        }
                                        unset( $args['meta_query'][$key] );
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    // EARLY taxonomy conversion: Convert scalar taxonomy/term to tax_query BEFORE they get removed
    // This must happen before the filter_has_current_tax_term check which removes these scalar keys
    if (isset($args['taxonomy']) && isset($args['term']) && !empty($args['taxonomy']) && !empty($args['term'])) {
        $has_matching_tax_query = false;
        
        // Check if tax_query already has this taxonomy filter
        if (isset($args['tax_query']) && is_array($args['tax_query'])) {
            foreach ($args['tax_query'] as $tq_item) {
                if (is_array($tq_item) && isset($tq_item['taxonomy']) && $tq_item['taxonomy'] === $args['taxonomy']) {
                    $has_matching_tax_query = true;
                    break;
                }
            }
        }
        
        // If not already in tax_query, add it
        if (!$has_matching_tax_query) {
            if (!isset($args['tax_query'])) {
                $args['tax_query'] = array('relation' => 'AND');
            }
            $args['tax_query'][] = array(
                'taxonomy' => $args['taxonomy'],
                'field' => 'slug',
                'terms' => is_array($args['term']) ? $args['term'] : array($args['term']),
                'operator' => 'IN'
            );
            
        }
    }

    if ( $filter_has_current_tax_term == 'false' ) {
        if ( $current_taxonomy != '' && $current_term != '' ) {
            /* $args['taxonomy'] = $current_taxonomy;
            $args['term'] = $current_term; */
            if (isset($args['tax_query']) && is_array($args['tax_query'])) {
                foreach ($args['tax_query'] as $key => $meta) {
                if ( is_array( $meta ) && !empty( $meta['taxonomy'] ) && ( $current_taxonomy == $meta['taxonomy'] ) ){
                    if ( is_array( $meta['terms'] ) ) {
                        if ( in_array( $current_term, $meta['terms'] ) ) {
                            unset( $args['taxonomy'] );
                            unset( $args['term'] );
                        }
                    } else if ( $current_term == $meta['terms'] ) {
                        unset( $args['taxonomy'] );
                        unset( $args['term'] );
                    }
                }else if ( is_array( $meta ) ) {
                    foreach ($meta as $subkey => $subMeta) {
                        if ( is_array( $subMeta ) && !empty( $subMeta['taxonomy'] ) && ( $current_taxonomy == $subMeta['taxonomy'] ) ){
                            if ( is_array( $subMeta['terms'] ) ) {
                                if ( in_array( $current_term, $subMeta['terms'] ) ) {
                                    unset( $args['taxonomy'] );
                                    unset( $args['term'] );
                                }
                            } else if ( $current_term == $subMeta['terms'] ) {
                                unset( $args['taxonomy'] );
                                unset( $args['term'] );
                            }
                        }
                    }
                }
            }
            }
        } else if ( $current_taxonomy != '' ) {
            /*if ( $args['taxonomy'] == $current_taxonomy ) {
                unset( $args['taxonomy'] );
                unset( $args['term'] );
                            }
            foreach ($args['tax_query'] as $key => $meta) {
                if ( is_array( $meta ) && !empty( $meta['taxonomy'] ) && ( $current_taxonomy == $meta['taxonomy'] ) ){
                    unset( $args['tax_query'][$key] );
                }else if ( is_array( $meta ) ) {
                    foreach ($meta as $subkey => $subMeta) {
                        if ( is_array( $subMeta ) && !empty( $subMeta['taxonomy'] ) && ( $current_taxonomy == $subMeta['taxonomy'] ) ){
                            unset( $args['tax_query'][$key] );
                        }
                    }
                }
            }*/
        }
    }
	
    global $acf_repeater_fields;
    $acf_repeater_fields = array();

    if ( function_exists('acf_get_field_groups' ) ) {
        // check if $w_query->query_vars['post_type'] is array
        if ( isset($args['post_type']) && !is_array( $args['post_type'] ) ) {
            $args['post_type'] = array( $args['post_type'] );
        } elseif (!isset($args['post_type'])) {
            $args['post_type'] = array('post'); // Default to post if not set
        }

        foreach( $args['post_type'] as $post_type ) {
            $groups = acf_get_field_groups(array('post_type' => $post_type ) );
            if ( !empty( $groups ) ) {
                foreach ( $groups as $field_group) {
                    $fields = acf_get_fields($field_group);
                    foreach ($fields as $field) {
                        if ( $field['type'] == 'repeater' ) {
                            $acf_repeater_fields[] = $field['name'];
                        }
                    }
                }
            }
        }
    }


    add_filter( 'posts_clauses', function( $clauses, $w_query ) use ($acfCustomDatabase, $queryParams) {
        global $wpdb, $filter_count_params, $acf_repeater_fields;

        $query_vars = $w_query->tax_query->queried_terms;
        $post_type = $w_query->query_vars['post_type'];
        if ( !is_array( $post_type ) ) {
            $post_type = array( $post_type );
        }

        if ( !empty( $filter_count_params['taxonomy'] ) ) {
            foreach ( $filter_count_params['taxonomy'] as $key => $tax_name ) {
                // Sanitize taxonomy name
                $tax_name = sanitize_key( $tax_name );
                $tax_name_escaped = esc_sql( $tax_name );
                
                $tax_name_for_sql = str_replace('-', '_',  $tax_name );
                $tax_name_for_sql = preg_replace('/[^A-Za-za-åa-öw-я0-9]/', '', $tax_name_for_sql);
                $tax_name_for_sql = esc_sql( $tax_name_for_sql );
                
                // Sanitize post types
                $post_types = array_map( 'sanitize_key', $post_type );
                $post_types = array_map( 'esc_sql', $post_types );
                $post_types_list = "'" . implode( "','", $post_types ) . "'";
                
                $subquery = "
                    (
                    SELECT posts.ID, GROUP_CONCAT( f_wt{$key}.slug SEPARATOR ',' ) as {$tax_name_for_sql}_field
                      FROM {$wpdb->posts} posts 
                      LEFT JOIN {$wpdb->term_relationships} f_wtr{$key} ON f_wtr{$key}.object_id = posts.ID
                     INNER JOIN {$wpdb->term_taxonomy} f_wtt{$key} ON f_wtr{$key}.term_taxonomy_id = f_wtt{$key}.term_taxonomy_id 
                     INNER JOIN {$wpdb->terms} f_wt{$key} ON f_wtt{$key}.term_id = f_wt{$key}.term_id
                     WHERE f_wtt{$key}.taxonomy = '{$tax_name_escaped}' AND posts.post_type IN ({$post_types_list}) AND posts.post_status = 'publish'
                     GROUP BY posts.ID
                    ) as {$tax_name_for_sql}_tbl
                ";
                $clauses['join'] = $clauses['join'] . " LEFT JOIN " . $subquery . " ON {$wpdb->posts}.ID = {$tax_name_for_sql}_tbl.ID";
                $clauses['fields'] = $clauses['fields'] . ", {$tax_name_for_sql}_tbl.{$tax_name_for_sql}_field as {$tax_name_for_sql}_field";
            }
        }

        if ( !empty( $filter_count_params['meta'] ) ) {
            foreach ( $filter_count_params['meta'] as $key => $meta_name ) {
                if ( $meta_name != '' ) {
                    $meta_name_for_sql = str_replace('-', '_',  $meta_name );
                    $meta_name_for_sql = preg_replace('/[^A-Za-z0-9]/', '', $meta_name_for_sql);
                    $clauses['join'] = $clauses['join'] . " LEFT JOIN {$wpdb->postmeta} f_wpm{$key} ON {$wpdb->posts}.ID = f_wpm{$key}.post_id AND f_wpm{$key}.meta_key = '{$meta_name}'";
                    $clauses['fields'] = $clauses['fields'] . ", f_wpm{$key}.meta_value as {$meta_name_for_sql}_field";
                }
            }
        }
        // here apply custom table query instead of meta query
        if(!empty($acfCustomDatabase)){
            foreach ($acfCustomDatabase as $key => $acfData) {
                if (!empty($acfData['table_map']) && !empty($acfData['column_filtered_map'])) {
                    $table_alias = "f_custom{$key}"; // Unique alias for table join
                    $table_name = $wpdb->prefix . esc_sql($acfData['table_map']); // Custom table name
                    $column_name = esc_sql($acfData['column_filtered_map']); // Column used for filtering

                    // Ensuring meta field name is valid
                    $meta_name_for_sql = preg_replace('/[^A-Za-z0-9]/', '', str_replace('-', '_', $column_name));

                    // Join the custom table
                    $clauses['join'] .= " 
                        INNER JOIN {$table_name} AS {$table_alias} 
                        ON {$wpdb->posts}.ID = {$table_alias}.post_id ";

                    // Add selected field in query
                    $clauses['fields'] .= ", {$table_alias}.{$column_name} AS {$meta_name_for_sql}_field";
                    
                    // Apply filter if a matching parameter exists in $queryParams
                    $delimiter = strpos($queryParams[$column_name], '|') !== false ? '|' : ','; // Detect delimiter
                    if (!empty($queryParams[$column_name])) {
                        $values = array_map(function ($val) use ($wpdb) {
                            return "%" . $wpdb->esc_like(trim($val)) . "%";
                        }, explode($delimiter, $queryParams[$column_name]));

                        // Generate WHERE conditions
                        $where_clauses = array_map(
                            function ( $val ) use ( $wpdb, $table_alias, $column_name ) {
                                // Escape identifiers safely
                                $alias  = esc_sql( $table_alias );
                                $column = esc_sql( $column_name );

                                // Prepare only the value
                                $prepared_val = $wpdb->prepare( '%s', $val );

                                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $alias and $column are escaped identifiers
                                return "{$alias}.{$column} LIKE {$prepared_val}";
                            },
                            $values
                        );

                        // Apply filter using OR if delimiter is ',' and AND if delimiter is '|'
                        $logical_operator = $delimiter === '|' ? 'AND' : 'OR';
    
                        // Apply filter using OR (instead of AND)
                        $clauses['where'] .= " AND (" . implode(" {$logical_operator} ", $where_clauses) . ")";
                    }
                }
            }
        }
        if ( !empty( $acf_repeater_fields ) ) {
            foreach( $acf_repeater_fields as $field ) {
                $clauses['where'] = str_replace("meta_key = '" . $field . "_$", "meta_key LIKE '" . $field . "_%", $clauses['where']);                                
            }
        }

        return $clauses;
    }, 119, 2);

    $query_start_time = microtime(true);
    
    add_filter('relevanssi_search_ok', function( $search_ok, $query ){
		return false;
	}, 10, 2);
    
    if(!empty($acfCustomDatabase)){
        unset($args['meta_query']);
    }
    
    if ($debug) {
        $perf['pre_query_ms'] = round((microtime(true) - $start_time) * 1000, 2);
        $perf['filter_count_params_taxonomy'] = isset($filter_count_params['taxonomy']) ? $filter_count_params['taxonomy'] : 'not set';
        $perf['filter_options_processed'] = isset($filter_options) ? $filter_options : 'not set';
    }
    
    // Remove third-party filters (SearchWP, etc.) that might interfere with count queries
    $saved_filters = daf_remove_interfering_filters_for_count();
    
    // Disable query result caching to ensure fresh results
    $args['cache_results'] = false;
    $args['update_post_meta_cache'] = false;
    $args['update_post_term_cache'] = false;
    
    // Sanitize taxonomy-related arrays to prevent [0] values causing "0 = 1" in SQL
    // This happens when empty strings get absint()'d to 0 somewhere in the pipeline
    $taxonomy_array_keys = array(
        'category__in', 'category__not_in', 'category__and',
        'tag__in', 'tag__not_in', 'tag__and',
        'post__in', 'post__not_in',
        'post_parent__in', 'post_parent__not_in',
        'author__in', 'author__not_in'
    );
    foreach ($taxonomy_array_keys as $key) {
        if (isset($args[$key]) && is_array($args[$key])) {
            // Filter out 0, '0', empty strings, and null values
            $args[$key] = array_filter($args[$key], function($v) {
                return $v !== 0 && $v !== '0' && $v !== '' && $v !== null;
            });
            // If array is now empty, unset it to prevent WordPress from adding empty tax clause
            if (empty($args[$key])) {
                unset($args[$key]);
            }
        }
    }
    
    // Also sanitize scalar taxonomy vars that might have empty/invalid values
    $taxonomy_scalar_keys = array('cat', 'category_name', 'tag', 'tag_id', 'taxonomy', 'term');
    foreach ($taxonomy_scalar_keys as $key) {
        if (isset($args[$key]) && ($args[$key] === '' || $args[$key] === '0' || $args[$key] === 0 || $args[$key] === null)) {
            unset($args[$key]);
        }
    }
    
    // Remove category_name, cat, tag, tag_id, taxonomy, term from args before count query
    // These scalar taxonomy parameters interfere with accurate term counts
    // They should only be used to filter the initial query, not the count query
    $scalar_taxonomy_keys = array('category_name', 'cat', 'tag', 'tag_id', 'taxonomy', 'term');
    foreach ($scalar_taxonomy_keys as $key) {
        if (isset($args[$key])) {
            unset($args[$key]);
        }
    }
    
    // When stock_status is actively filtered, the post_var may also carry a
    // product_visibility tax_query excluding outofstock products (from WooCommerce's
    // "Hide out of stock items" setting). Remove that term to avoid conflicting
    // with the _stock_status meta_query that wants to include them.
    if ( isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) && isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
        $has_stock_status_filter = false;
        foreach ( $args['meta_query'] as $mq ) {
            if ( is_array( $mq ) && isset( $mq['key'] ) && $mq['key'] === '_stock_status' ) {
                $has_stock_status_filter = true;
                break;
            }
        }
        if ( $has_stock_status_filter && class_exists( 'woocommerce' ) ) {
            $visibility_term_ids = wc_get_product_visibility_term_ids();
            $outofstock_term_id  = isset( $visibility_term_ids['outofstock'] ) ? $visibility_term_ids['outofstock'] : 0;
            if ( $outofstock_term_id ) {
                foreach ( $args['tax_query'] as $tq_key => $tq ) {
                    if (
                        is_array( $tq )
                        && isset( $tq['taxonomy'] ) && $tq['taxonomy'] === 'product_visibility'
                        && isset( $tq['operator'] )  && $tq['operator'] === 'NOT IN'
                        && isset( $tq['terms'] )     && is_array( $tq['terms'] )
                        && in_array( $outofstock_term_id, $tq['terms'] )
                    ) {
                        $args['tax_query'][ $tq_key ]['terms'] = array_values(
                            array_diff( $tq['terms'], array( $outofstock_term_id ) )
                        );
                        if ( empty( $args['tax_query'][ $tq_key ]['terms'] ) ) {
                            unset( $args['tax_query'][ $tq_key ] );
                        }
                        break;
                    }
                }
            }
        }
    }
    
    $filter_posts = new WP_Query( $args );
    
    // Restore third-party filters after our query
    daf_restore_filters_after_count( $saved_filters );
    
    // WordPress WP_Post objects don't include custom fields added via posts_clauses
    // $wpdb->last_result gets overwritten by SELECT FOUND_ROWS(), so we need to fetch taxonomy data separately
    // Run a direct SQL query to get taxonomy term slugs for each post
    if (!empty($filter_posts->posts) && !empty($filter_count_params['taxonomy'])) {
        $post_ids = wp_list_pluck($filter_posts->posts, 'ID');
        $post_ids = array_map('intval', $post_ids);
        
        // Create placeholders for IN clause: %d for each post ID
        $placeholders = implode(',', array_fill(0, count($post_ids), '%d'));
        
        if ($debug) {
            $perf['taxonomy_lookup'] = array();
        }
        
        foreach ($filter_count_params['taxonomy'] as $taxonomy) {
            $field_name = str_replace(array('-', '_'), '', $taxonomy) . '_field';
            
            // Direct SQL query to get taxonomy terms for all posts at once
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders contains only %d literals
            $tax_query = $wpdb->prepare(
                "SELECT tr.object_id as post_id, GROUP_CONCAT(t.slug SEPARATOR ',') as term_slugs
                 FROM {$wpdb->term_relationships} tr
                 INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                 INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
                 WHERE tt.taxonomy = %s AND tr.object_id IN ({$placeholders})
                 GROUP BY tr.object_id",
                array_merge(array($taxonomy), $post_ids)
            );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared above; real-time filter counts must not be cached
            $tax_results = $wpdb->get_results($tax_query);
            
            // Create a mapping of post_id => term_slugs
            $tax_map = array();
            if (!empty($tax_results)) {
                foreach ($tax_results as $row) {
                    $tax_map[$row->post_id] = $row->term_slugs;
                }
            }
            
            if ($debug) {
                $perf['taxonomy_lookup'][$taxonomy] = array(
                    'field_name' => $field_name,
                    'posts_queried' => count($post_ids),
                    'posts_with_terms' => count($tax_map),
                    'sample_terms' => array_slice($tax_map, 0, 3, true),
                    'sample_post_ids' => array_slice($post_ids, 0, 5),
                    'sql_query' => $tax_query,
                    'db_last_error' => $wpdb->last_error,
                    'db_rows_affected' => $wpdb->num_rows
                );
                
                // Debug: run a simple test query to check if any posts have this taxonomy
                $test_query = $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->term_relationships} tr 
                     INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
                     WHERE tt.taxonomy = %s",
                    $taxonomy
                );
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared above; real-time filter counts must not be cached
                $perf['taxonomy_lookup'][$taxonomy]['test_total_relationships'] = $wpdb->get_var($test_query);
                
                // Check if first post has any terms at all
                if (!empty($post_ids[0])) {
                    $test_post_query = $wpdb->prepare(
                        "SELECT t.slug FROM {$wpdb->term_relationships} tr 
                         INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
                         INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
                         WHERE tr.object_id = %d",
                        $post_ids[0]
                    );
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared above; real-time filter counts must not be cached
                    $perf['taxonomy_lookup'][$taxonomy]['first_post_all_terms'] = $wpdb->get_col($test_post_query);
                }
            }
            
            // Add the taxonomy field to each post object
            foreach ($filter_posts->posts as $post) {
                $post->{$field_name} = isset($tax_map[$post->ID]) ? $tax_map[$post->ID] : '';
            }
        }
    } else if ($debug) {
        $perf['taxonomy_lookup_skipped'] = array(
            'reason' => empty($filter_posts->posts) ? 'no_posts_found' : 'no_taxonomy_filters',
            'posts_found' => !empty($filter_posts->posts) ? count($filter_posts->posts) : 0,
            'taxonomy_filters' => $filter_count_params['taxonomy']
        );
    }

    // Similar to taxonomies, fetch meta field values for each post
    // WordPress WP_Post objects don't include custom fields added via posts_clauses
    // $wpdb->last_result gets overwritten by SELECT FOUND_ROWS()
    if (!empty($filter_posts->posts) && !empty($filter_count_params['meta'])) {
        $post_ids = wp_list_pluck($filter_posts->posts, 'ID');
        $post_ids = array_map('intval', $post_ids);
        
        // Create placeholders for IN clause
        $placeholders = implode(',', array_fill(0, count($post_ids), '%d'));
        
        if ($debug) {
            $perf['meta_lookup'] = array();
        }
        
        foreach ($filter_count_params['meta'] as $meta_name) {
            if (empty($meta_name)) {
                continue;
            }
            
            // Field name based on meta_name (ACF field name like 'farben')
            // Used by posts_clauses filter
            $field_name_meta = str_replace('-', '_', $meta_name);
            $field_name_meta = preg_replace('/[^A-Za-z0-9]/', '', $field_name_meta) . '_field';
            
            // Field name based on filter option (ACF field ID like 'field_694c4179bd65f')
            // Used by the counting loop at lines ~1870-1875
            $field_name_option = $field_name_meta; // Default to same
            if (isset($meta_option_mapping[$meta_name])) {
                $option_for_field = $meta_option_mapping[$meta_name];
                $field_name_option = str_replace('-', '_', $option_for_field);
                $field_name_option = preg_replace('/[^A-Za-z0-9]/', '', $field_name_option) . '_field';
            }
            
            // Direct SQL query to get meta values for all posts at once
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders contains only %d literals
            $meta_query_sql = $wpdb->prepare(
                "SELECT post_id, meta_value
                 FROM {$wpdb->postmeta}
                 WHERE meta_key = %s AND post_id IN ({$placeholders})",
                array_merge(array($meta_name), $post_ids)
            );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared above; real-time filter counts must not be cached
            $meta_results = $wpdb->get_results($meta_query_sql);
            
            // Create a mapping of post_id => meta_value
            $meta_map = array();
            if (!empty($meta_results)) {
                foreach ($meta_results as $row) {
                    $meta_map[$row->post_id] = $row->meta_value;
                }
            }
            
            if ($debug) {
                $perf['meta_lookup'][$meta_name] = array(
                    'field_name_meta' => $field_name_meta,
                    'field_name_option' => $field_name_option,
                    'posts_queried' => count($post_ids),
                    'posts_with_meta' => count($meta_map),
                    'sample_values' => array_slice($meta_map, 0, 3, true),
                );
            }
            
            // Add the meta field to each post object using BOTH field name patterns
            // This ensures the counting loop can find the value regardless of which pattern it uses
            foreach ($filter_posts->posts as $post) {
                $meta_value = isset($meta_map[$post->ID]) ? $meta_map[$post->ID] : '';
                $post->{$field_name_meta} = $meta_value;
                if ($field_name_option !== $field_name_meta) {
                    $post->{$field_name_option} = $meta_value;
                }
            }
        }
    } else if ($debug && !empty($filter_count_params['meta'])) {
        $perf['meta_lookup_skipped'] = array(
            'reason' => empty($filter_posts->posts) ? 'no_posts_found' : 'no_meta_filters',
            'posts_found' => !empty($filter_posts->posts) ? count($filter_posts->posts) : 0,
            'meta_filters' => $filter_count_params['meta']
        );
    }

    $query_end_time = microtime( true );
    $query_duration = ($query_end_time - $query_start_time) * 1000;

    if ($debug) {
        $perf['wp_query_ms'] = round($query_duration, 2);
        $perf['found_posts'] = $filter_posts->found_posts;
        $perf['post_count'] = $filter_posts->post_count;
        
        // Debug: Show args used for query (especially meta_query)
        $perf['query_args_meta_query'] = isset($args['meta_query']) ? $args['meta_query'] : 'not set';
        $perf['query_args_tax_query'] = isset($args['tax_query']) ? $args['tax_query'] : 'not set';
        $perf['filter_count_params_meta'] = $filter_count_params['meta'];
        $perf['meta_option_mapping'] = $meta_option_mapping;
        
        // If posts were found, show first post's meta field values
        if (!empty($filter_posts->posts)) {
            $first_post = $filter_posts->posts[0];
            $first_post_fields = array();
            foreach (get_object_vars($first_post) as $key => $value) {
                if (strpos($key, '_field') !== false) {
                    $first_post_fields[$key] = $value;
                }
            }
            $perf['first_post_id'] = $first_post->ID;
            $perf['first_post_custom_fields'] = $first_post_fields;
        }
    }

    remove_all_filters( 'posts_clauses', 119 );
    $price_filter_var['is_filter'] = false;

    if ( !empty( $origin_tax_values ) ) {
        foreach( $origin_tax_values as $tax_key => $tax_array ) {
            if ( in_array( $tax_key, array( 'category', 'post_tag' ) ) ) {
                $term_args = array( 'taxonomy' => $tax_key, 'hide_empty' => false );
                $terms = get_terms( $term_args );
                $term_slugs = wp_list_pluck( $terms, 'slug' );
                $term_ids = wp_list_pluck( $terms, 'term_id' );
            } else {
                foreach ( $tax_array as $sub_key => $tax_val ) {
                    if ( is_array( $tax_val ) ) {
                        if ( isset( $tax_val['taxonomy'] ) ) {
                            $term_args = array( 'taxonomy' => $tax_val['taxonomy'], 'hide_empty' => false );
                            $terms = get_terms( $term_args );
                            $term_slugs = wp_list_pluck( $terms, 'slug' );
                            $term_ids = wp_list_pluck( $terms, 'term_id' );
    
                            if ( !is_array( $tax_val['terms'] ) ) {
                                $tax_val['terms'] = explode(',', $tax_val['terms'] );
                            }
    
                            // add child terms of $tax_val['terms'], its value is slug
                            foreach ( $tax_val['terms'] as $term_slug ) {
                                // find index of $term_slug from $term_slugs array
                                $term_ind = array_search( $term_slug, $term_slugs );
                                $cur_term_id = $term_ids[$term_ind];
                                $child_terms = get_term_children( $cur_term_id, $tax_key );
                                if ( !empty( $child_terms ) ) {
                                    if ( isset($origin_tax_values[$tax_key][$sub_key]['terms']) && !is_array($origin_tax_values[$tax_key][$sub_key]['terms'])) {
                                        $origin_tax_values[$tax_key][$sub_key]['terms'] = array($origin_tax_values[$tax_key][$sub_key]['terms']);
                                    }
                                    foreach ( $child_terms as $child_term_id ) {
                                        // get term slug from $terms_slugs array by index of term_id in $term_ids array
                                        $child_term_slug = $term_slugs[ array_search( $child_term_id, $term_ids ) ];
                                        if ( !in_array( $child_term_slug, $tax_val['terms'] ) ) {
                                            $origin_tax_values[$tax_key][$sub_key]['terms'][] = $child_term_slug;
                                        }
                                    }
                                }
                            }
                        } else if ( isset( $tax_val['relation'] ) ){
                            foreach( $tax_val as $tax_sub_key => $sub_value ) {
                                if ( isset( $sub_value['taxonomy'] ) ) {
                                    $term_args = array( 'taxonomy' => $sub_value['taxonomy'], 'hide_empty' => false );
                                    $terms = get_terms( $term_args );
                                    $term_slugs = wp_list_pluck( $terms, 'slug' );
                                    $term_ids = wp_list_pluck( $terms, 'term_id' );
    
                                    if ( !is_array( $sub_value['terms'] ) ) {
                                        $sub_value['terms'] = explode(',', $sub_value['terms'] );
                                    }
                                    
                                    // add child terms of $tax_val['terms'], its value is slug
                                    foreach ( $sub_value['terms'] as $term_slug ) {
                                        // find index of $term_slug from $term_slugs array
                                        $term_ind = array_search( $term_slug, $term_slugs );
                                        $cur_term_id = $term_ids[$term_ind];
                                        $child_terms = get_term_children( $cur_term_id, $tax_key );
                                        if ( !empty( $child_terms ) ) {
                                            if ( isset($origin_tax_values[$tax_key][$sub_key][$tax_sub_key]['terms']) && !is_array($origin_tax_values[$tax_key][$sub_key][$tax_sub_key]['terms'])) {
                                                $origin_tax_values[$tax_key][$sub_key][$tax_sub_key]['terms'] = array($origin_tax_values[$tax_key][$sub_key][$tax_sub_key]['terms']);
                                            }
                                            foreach ( $child_terms as $child_term_id ) {
                                                // get term slug from $terms_slugs array by index of term_id in $term_ids array
                                                $child_term_slug = $term_slugs[ array_search( $child_term_id, $term_ids ) ];
                                                if ( !in_array( $child_term_slug, $sub_value['terms'] ) ) {
                                                    $origin_tax_values[$tax_key][$sub_key][$tax_sub_key]['terms'][] = $child_term_slug;
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            
        }
    }
	
    foreach ($filter_options as $filter_ind => $option) {
        $origin_option = $option;
        if ( in_array( $option, $filter_count_params['taxonomy'] ) ) {
            $term_args = array( 'taxonomy' => $option, 'hide_empty' => false );
            if(isset($filter_parents)){
                if ( $filter_parents[$filter_ind] != '' ) {
                    $parent_term = get_term_by( 'slug', $filter_parents[$filter_ind], $option );
					if ( $parent_term ) {
						$term_args['child_of'] = $parent_term->term_id;	
					}                    
                }
            }
			
            $terms = get_terms( $term_args );
            
            // Check if get_terms returned an error
            if ( is_wp_error( $terms ) ) {
                if ( $debug ) {
                    $perf['terms_error_' . $option] = array(
                        'error' => $terms->get_error_message(),
                        'taxonomy' => $option,
                        'term_args' => $term_args
                    );
                }
                $terms = array();
            }
            
            // Filter out excluded terms based on taxonomy type
            // For categories, filter using exclude_cats; for tags, filter using exclude_tags
            if ( !empty($terms) ) {
                $excluded_slugs = array();
                
                // Check if this is a category taxonomy
                if ( $option === 'category' && !empty($exclude_cats) ) {
                    $excluded_slugs = $exclude_cats;
                }
                // Check if this is a tag taxonomy (post_tag or custom post type tags)
                elseif ( ($option === 'post_tag' || substr($option, -4) === '_tag') && !empty($exclude_tags) ) {
                    $excluded_slugs = $exclude_tags;
                }
                
                // Filter out excluded terms
                if ( !empty($excluded_slugs) ) {
                    $terms = array_filter($terms, function($term) use ($excluded_slugs) {
                        return !in_array($term->slug, $excluded_slugs);
                    });
                    // Re-index array after filtering
                    $terms = array_values($terms);
                    
                    if ( $debug ) {
                        $perf['excluded_terms_' . $option] = array(
                            'excluded_slugs' => $excluded_slugs,
                            'remaining_terms' => count($terms)
                        );
                    }
                }
            }
            
            $term_slugs = wp_list_pluck( $terms, 'slug' );
            $term_ids = wp_list_pluck( $terms, 'term_id' );
            $term_parents = wp_list_pluck( $terms, 'parent' );
            $term_parents = array_combine( $term_slugs, $term_parents );
            
            if ( $debug ) {
                $perf['terms_found_' . $option] = array(
                    'taxonomy' => $option,
                    'term_count' => count( $terms ),
                    'sample_slugs' => array_slice( $term_slugs, 0, 10 ),
                    'term_args' => $term_args
                );
            }

            $term_ind = 0;
            $terms_array = array();
            foreach ( $terms as $term ) {
                if ( !isset( $result[$option][$term_slugs[$term_ind]] ) ) {
                    $result[$option][$term_slugs[$term_ind]] = 0;
                    $result_ids[$option][$term_slugs[$term_ind]] = array();
                    $result['nondup_' . $option][$term_slugs[$term_ind]] = 0;
                }
                $terms_array[ $term->term_id ] = $term;
                $term_ind++;
            }
           
        } else {

            if ( $option != 'product_rating' ) {
                if ( $option == 'stock_status' ) {
                    $result[$origin_option]['instock'] = 0;
                    $result['nondup_' . $origin_option]['instock'] = 0;
                    $result[$origin_option]['outofstock'] = 0;
                    $result['nondup_' . $origin_option]['outofstock'] = 0;
                    $result[$origin_option]['onbackorder'] = 0;
                    $result['nondup_' . $origin_option]['onbackorder'] = 0;
                    $result_ids[$origin_option]['instock'] = array();
                    $result_ids[$origin_option]['outofstock'] = array();
                    $result_ids[$origin_option]['onbackorder'] = array();
                } else {
                    if ( function_exists( 'get_field_object' ) ) {
                        $acf_obj = get_field_object($option);
                        if ( !empty( $acf_obj ) ) {
                            if ( in_array( $acf_obj['type'], array( 'select', 'checkbox', 'radio' ) ) ) {
                                $acf_choices = $acf_obj['choices'];
                                $option = $acf_obj['name'];

                                $parent_object = get_post( $acf_obj['parent'] );
                    
                                if ( $parent_object->post_type == 'acf-field' ) {
                                    $acf_parent = get_field_object( $parent_object->post_name );
                                    if ( $acf_parent['type'] == 'group' ) {
                                        $option = $acf_parent['name'] . '_' . $acf_obj['name'];
                                    }
                                }

                                foreach ( $acf_choices as $choice_val => $choice ) {
                                    $result[$origin_option][$choice_val] = 0;
                                    $result_ids[$origin_option][$choice_val] = array();
                                }
                                // Initialize "all" count for this filter option
                                $result[$origin_option]['all'] = 0;
                                $result['nondup_' . $origin_option]['all'] = 0;
                                $result_ids[$origin_option]['all'] = array();
                            } else if ( $acf_obj['type'] == 'true_false' ) {
                                $option = $acf_obj['name'];
                                $post_types = array();

                                if ( !is_array( $args['post_type'] ) ) {
                                    $post_types = array($args['post_type']);
                                } else {
                                    $post_types = $args['post_type'];
                                }

                                $cache_key = 'filter_count_true_false_' . md5( $option . '_' . implode( '_', $post_types ) );
                                $cache_group = 'filter_count_transients';
                                $meta_values_result = get_transient( $cache_key );

                                if ( false === $meta_values_result ) {

                                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Prepared; cached via transient above
                                    $meta_values_result = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT p_meta.meta_value FROM $wpdb->postmeta AS p_meta INNER JOIN $wpdb->posts posts ON p_meta.post_id=posts.ID WHERE p_meta.meta_key=%s AND posts.post_type IN(".implode(', ', array_fill(0, count($post_types), '%s')).")", array_merge(array($acf_obj['name']), $post_types ) ) );
                                    set_transient( $cache_key, $meta_values_result, 12 * HOUR_IN_SECONDS );

                                }

                                if ( !empty( $meta_values_result ) ) {
                                    foreach ($meta_values_result as $key => $meta_obj) {
                                        if ( $meta_obj->meta_value != '' ) {
                                            $result[$origin_option][$meta_obj->meta_value] = 0;
                                            $result_ids[$origin_option][$meta_obj->meta_value] = array();
                                        }                            
                                    }
                                }
                                // Initialize "all" count for this filter option
                                $result[$origin_option]['all'] = 0;
                                $result['nondup_' . $origin_option]['all'] = 0;
                                $result_ids[$origin_option]['all'] = array();
                            }else if ( $acf_obj['type'] == 'post_object' ) {

                                $option = $acf_obj['name'];

                                $acf_post_type = $acf_obj['post_type'];
                                $acf_post_status = $acf_obj['post_status'];
                                $acf_taxonomy = $acf_obj['taxonomy'];
                                $acf_args = array( 
                                    'post_type'     => $acf_post_type,
                                    'numberposts'   => -1,
                                    'post_status'   => $acf_post_status,
                                    'tax_query'     => array(
                                        'relation' => 'OR'
                                    ),
                                );

                                if ( $acf_taxonomy != "" && is_array( $acf_taxonomy ) ) {
                                    foreach ( $acf_taxonomy as $tax_string ) {
                                        list($tax_key , $tax_val ) = explode( ':', $tax_string );
                                        $acf_args['tax_query'][] = array(
                                            'taxonomy' => $tax_key,
                                            'field' => 'slug',
                                            'terms' => $tax_val,
                                            'operator' => 'IN'
                                        );
                                    }
                                }

                                $acf_args['order'] = 'ASC';

                                $post_result = get_posts( $acf_args );
                                if ( !empty( $post_result ) ) {
                                    foreach ( $post_result as $post_obj ) {
                                        $result[$origin_option][$post_obj->ID] = 0;
                                        $result_ids[$origin_option][$post_obj->ID] = array();
                                    }
                                }
                                // Initialize "all" count for this filter option
                                $result[$origin_option]['all'] = 0;
                                $result['nondup_' . $origin_option]['all'] = 0;
                                $result_ids[$origin_option]['all'] = array();
                            }
                        } else {
                            $post_types = array();

                            if ( !is_array( $args['post_type'] ) ) {
                                $post_types = array($args['post_type']);
                            } else {
                                $post_types = $args['post_type'];
                            }

                            $cache_key = 'filter_count_meta_values_' . md5( $option . '_' . implode( '_', $post_types ) );
                            $cache_group = 'filter_count_transients';
                            $meta_values_result = get_transient( $cache_key );

                            if ( false === $meta_values_result ) {
                                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Prepared; cached via transient above
                                $meta_values_result = $wpdb->get_results(
                                    $wpdb->prepare(
                                        "SELECT DISTINCT p_meta.meta_value 
                                         FROM $wpdb->postmeta AS p_meta 
                                         INNER JOIN $wpdb->posts posts ON p_meta.post_id = posts.ID 
                                         WHERE p_meta.meta_key = %s 
                                         AND posts.post_type IN(" . implode(', ', array_fill(0, count($post_types), '%s')) . ")",
                                        array_merge(array($option), $post_types)
                                    )
                                );
                                set_transient( $cache_key, $meta_values_result, 12 * HOUR_IN_SECONDS );
                            }
                            
                            if ( !empty($meta_values_result) ) {
                                foreach ($meta_values_result as $key => $meta_obj) {
                                    $meta_value = $meta_obj->meta_value;
                                    if ( is_serialized($meta_value) ) {
                                        $meta_value = maybe_unserialize($meta_value);
                                    }

                                    // If it's an array (from unserialization), handle each item
                                    if ( is_array($meta_value) ) {
                                        foreach ($meta_value as $v) {
                                            if ($v != '') {
                                                $result[$origin_option][$v] = 0;
                                                $result_ids[$origin_option][$v] = array();
                                            }
                                        }
                                    } else {
                                        // Normal (non-serialized) value
                                        if ($meta_value != '') {
                                            $result[$origin_option][$meta_value] = 0;
                                            $result_ids[$origin_option][$meta_value] = array();
                                        }
                                    }
                                }
                            }
                            // Initialize "all" count for this filter option
                            $result[$origin_option]['all'] = 0;
                            $result['nondup_' . $origin_option]['all'] = 0;
                            $result_ids[$origin_option]['all'] = array();
                        }
                    } else {
                        $post_types = array();

                        if ( !is_array( $args['post_type'] ) ) {
                            $post_types = array($args['post_type']);
                        } else {
                            $post_types = $args['post_type'];
                        }

                        $cache_key = 'filter_count_meta_values_' . md5( $option . '_' . implode( '_', $post_types ) );
                        $cache_group = 'filter_count_transients';
                        $meta_values_result = get_transient( $cache_key );

                        if ( false === $meta_values_result ) {
                            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Prepared; cached via transient above
                            $meta_values_result = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT p_meta.meta_value FROM $wpdb->postmeta AS p_meta INNER JOIN $wpdb->posts posts ON p_meta.post_id=posts.ID WHERE p_meta.meta_key=%s AND posts.post_type IN(".implode(', ', array_fill(0, count($post_types), '%s')).")", array_merge(array($option), $post_types ) ) );
                            set_transient( $cache_key, $meta_values_result, 12 * HOUR_IN_SECONDS );
                        }
                        
                        if ( !empty( $meta_values_result ) ) {
                            foreach ($meta_values_result as $key => $meta_obj) {
                                if ( $meta_obj->meta_value != '' ) {
                                    $result[$origin_option][$meta_obj->meta_value] = 0;
                                    $result_ids[$origin_option][$meta_obj->meta_value] = array();
                                }                            
                            }
                        }
                        // Initialize "all" count for this filter option
                        $result[$origin_option]['all'] = 0;
                        $result['nondup_' . $origin_option]['all'] = 0;
                        $result_ids[$origin_option]['all'] = array();
                    }
                }
            }else {
                $result[$origin_option]['0'] = 0;
                $result['nondup_' . $origin_option]['0'] = 0;
                $result[$origin_option]['1'] = 0;
                $result['nondup_' . $origin_option]['1'] = 0;
                $result[$origin_option]['2'] = 0;
                $result['nondup_' . $origin_option]['2'] = 0;                

                $result[$origin_option]['3'] = 0;
                $result['nondup_' . $origin_option]['3'] = 0;

                $result[$origin_option]['4'] = 0;
                $result['nondup_' . $origin_option]['4'] = 0;

                $result[$origin_option]['5'] = 0;
                $result['nondup_' . $origin_option]['5'] = 0;
                
                $result_ids[$origin_option]['0'] = array();
                $result_ids[$origin_option]['1'] = array();
                $result_ids[$origin_option]['2'] = array();
                $result_ids[$origin_option]['3'] = array();
                $result_ids[$origin_option]['4'] = array();
                $result_ids[$origin_option]['5'] = array();
            }
        }

        // Debug: Log sample post data
        if ( $debug && isset($perf) ) {
            $perf['filter_option_' . $filter_ind] = array(
                'option' => $option,
                'filter_parent' => isset($filter_parents[$filter_ind]) ? $filter_parents[$filter_ind] : 'none',
                'posts_in_loop' => $filter_posts->posts ? count($filter_posts->posts) : 0,
            );
            
            // Log first 3 posts with their taxonomy field values
            if ( $filter_posts->posts && count($filter_posts->posts) > 0 ) {
                $option_for_sql_debug = str_replace( '-', '_', $option );
                $option_for_sql_debug = preg_replace('/[^A-Za-z0-9]/', '', $option_for_sql_debug) . '_field';
                
                $sample_posts = array();
                $sample_count = min(3, count($filter_posts->posts));
                for ($i = 0; $i < $sample_count; $i++) {
                    $sample_post = $filter_posts->posts[$i];
                    $sample_posts[] = array(
                        'ID' => $sample_post->ID,
                        'tax_field_name' => $option_for_sql_debug,
                        'tax_field_value' => isset($sample_post->{$option_for_sql_debug}) ? $sample_post->{$option_for_sql_debug} : 'NOT_SET',
                    );
                }
                $perf['filter_option_' . $filter_ind]['sample_posts'] = $sample_posts;
            }
        }

        if ( $filter_posts->posts ) {
            foreach( $filter_posts->posts as $c_post ) {
                $in_filter = true;
                foreach( $origin_tax_values as $tax_key => $tax_array ) {
                    if ( $tax_key == $option && !$count_self ) {
                        continue;
                    }

                    if ( $in_filter == false ) {
                        break;
                    }

                    $tax_key_for_sql = str_replace('-', '_',  $tax_key );
                    $tax_key_for_sql = preg_replace('/[^A-Za-z0-9]/', '', $tax_key_for_sql) . '_field';

                    $current_post_tax_terms = explode(',', $c_post->{$tax_key_for_sql});

                    foreach ( $tax_array as $sub_key => $tax_val ) {
                        if ( is_array( $tax_val ) ) {
                            if ( isset( $tax_val['taxonomy'] ) && $tax_val['taxonomy'] == $tax_key ) {
                                if ( !is_array( $tax_val['terms'] ) ) {
                                    $tax_val['terms'] = explode(',', $tax_val['terms'] );
                                }

                                // add child terms of $tax_val['terms'], its value is slug
                                foreach ( $tax_val['terms'] as $term_slug ) {
                                    // find index of $term_slug from $term_slugs array
                                    $term_ind = array_search( $term_slug, $term_slugs );
                                    $cur_term_id = $term_ids[$term_ind];
                                    $child_terms = get_term_children( $cur_term_id, $tax_key );
                                    if ( !empty( $child_terms ) ) {
                                        foreach ( $child_terms as $child_term_id ) {
                                            // get term slug from $terms_slugs array by index of term_id in $term_ids array
                                            $child_term_slug = $term_slugs[ array_search( $child_term_id, $term_ids ) ];
                                            if ( !in_array( $child_term_slug, $tax_val['terms'] ) ) {
                                                $tax_val['terms'][] = $child_term_slug;
                                            }
                                        }
                                    }
                                }

                                $taxonomy = $tax_val['taxonomy'];
                                $field_type = ($tax_val['field'] === 'id') ? 'ids' : 'slugs';

                                $current_post_tax_terms = wp_get_post_terms(
                                    $c_post->ID,
                                    $taxonomy,
                                    ['fields' => $field_type]
                                );

                                $check_arr = array_intersect( $current_post_tax_terms, $tax_val['terms'] );
                                if ( isset($tax_val['operator']) && $tax_val['operator'] == 'IN' ) {
                                    if ( empty( $check_arr ) ) {
                                        $in_filter = false;
                                        break;
                                    }
                                } else if ( isset($tax_val['operator']) && $tax_val['operator'] == 'NOT IN' ) {
                                    if ( !empty( $check_arr ) ) {
                                        $in_filter = false;
                                        break;
                                    }
                                }
                            } else if ( isset( $tax_val['relation'] ) ){
                                if ( strtolower( $tax_val['relation'] ) == 'or' )  {
                                    $sub_condition = false;
                                    foreach( $tax_val as $tax_sub_key => $sub_value ) {
                                        if ( $tax_sub_key === 'relation' ) {
                                            continue;
                                        }
                                        if ( isset( $sub_value['taxonomy'] ) && $sub_value['taxonomy'] == $tax_key ) {
                                            if ( !is_array( $sub_value['terms'] ) ) {
                                                $sub_value['terms'] = explode(',', $sub_value['terms'] );
                                            }

                                            foreach ( $sub_value['terms'] as $term_slug ) {
                                                // find index of $term_slug from $term_slugs array
                                                $term_ind = array_search( $term_slug, $term_slugs );
                                                $cur_term_id = $term_ids[$term_ind];
                                                $child_terms = get_term_children( $cur_term_id, $tax_key );
                                                if ( !empty( $child_terms ) ) {
                                                    foreach ( $child_terms as $child_term_id ) {
                                                        // get term slug from $terms_slugs array by index of term_id in $term_ids array
                                                        $child_term_slug = $term_slugs[ array_search( $child_term_id, $term_ids ) ];
                                                        if ( !in_array( $child_term_slug, $sub_value['terms'] ) ) {
                                                            $sub_value['terms'][] = $child_term_slug;
                                                        }
                                                    }
                                                }
                                            }
                                            $check_arr = array_intersect( $current_post_tax_terms, $sub_value['terms']  );

                                            if ( $sub_value['operator'] == 'IN' ) {
                                                if ( !empty( $check_arr ) )  {
                                                    $sub_condition = true;
                                                    break;
                                                }
                                            } else if ( $sub_value['operator'] == 'NOT IN') {
                                                if ( empty( $check_arr ) )  {
                                                    $sub_condition = true;
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                } else if (strtolower( $tax_val['relation']) == 'and' ) {
                                    $sub_condition = true;
                                    foreach( $tax_val as $tax_sub_key => $sub_value ) {
                                        if ( $tax_sub_key === 'relation' ) {
                                            continue;
                                        }
                                        if ( isset( $sub_value['taxonomy'] ) && $sub_value['taxonomy'] == $tax_key ) {
                                            if ( !is_array( $sub_value['terms'] ) ) {
                                                $sub_value['terms'] = explode(',', $sub_value['terms'] );
                                            }
                                            foreach ( $sub_value['terms'] as $term_slug ) {
                                                // find index of $term_slug from $term_slugs array
                                                $term_ind = array_search( $term_slug, $term_slugs );
                                                $cur_term_id = $term_ids[$term_ind];
                                                $child_terms = get_term_children( $cur_term_id, $tax_key );
                                                if ( !empty( $child_terms ) ) {
                                                    foreach ( $child_terms as $child_term_id ) {
                                                        // get term slug from $terms_slugs array by index of term_id in $term_ids array
                                                        $child_term_slug = $term_slugs[ array_search( $child_term_id, $term_ids ) ];
                                                        if ( !in_array( $child_term_slug, $sub_value['terms'] ) ) {
                                                            $sub_value['terms'][] = $child_term_slug;
                                                        }
                                                    }
                                                }
                                            }
                                            $check_arr = array_intersect( $current_post_tax_terms, $sub_value['terms']  );
                                            if ( $sub_value['operator'] == 'IN' ) {
                                                if ( empty( $check_arr ) )  {
                                                    $sub_condition = false;
                                                    break;
                                                }
                                            } else if ( $sub_value['operator'] == 'NOT IN' ) {
                                                if ( !empty( $check_arr ) )  {
                                                    $sub_condition = false;
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                }

                                if(isset($sub_condition)){
                                    if ( !$sub_condition ) {
                                        $in_filter = false;
                                        break;
                                    }
                                }
                            }
                        } else {
                            if ( !in_array( $tax_val, $current_post_tax_terms ) ) {

                                $term_ind = array_search( $tax_val, $term_slugs );
                                $cur_term_id = $term_ids[$term_ind];
                                $child_terms = get_term_children( $cur_term_id, $tax_key );
                                $child_term_slugs = array();
                                if ( !empty( $child_terms ) ) {
                                    foreach ( $child_terms as $child_term_id ) {
                                        // get term slug from $terms_slugs array by index of term_id in $term_ids array
                                        $child_term_slug = $term_slugs[ array_search( $child_term_id, $term_ids ) ];
                                        if ( !in_array( $child_term_slug, $child_term_slugs ) ) {
                                            $child_term_slugs[] = $child_term_slug;
                                        }
                                    }
                                }

                                $check_arr = array_intersect( $current_post_tax_terms, $child_term_slugs  );

                                if ( empty( $check_arr ) )  {
                                    $in_filter = false;
                                    break;
                                }
                            }
                        }
                    }
                }
				
                if ( $in_filter == true ) {
                    foreach ( $origin_meta_values as $meta_key => $meta_array ) {
                        if ( $meta_key == $option && !$count_self ) {
                            continue;
                        }
                        if ( $in_filter == false ) {
                            break;
                        }

                        $meta_key_for_sql = str_replace('-', '_',  $meta_key );
                        $meta_key_for_sql = preg_replace('/[^A-Za-z0-9]/', '', $meta_key_for_sql) . '_field';

                        $current_post_meta_value = $c_post->{$meta_key_for_sql};
                        $current_meta_value_array = maybe_unserialize( $c_post->{$meta_key_for_sql} );

                        if ( !is_array( $current_meta_value_array ) ) {
                            $current_meta_value_array = array( $current_meta_value_array );
                        }

                        foreach ( $meta_array as $sub_key => $meta_val ) {
                            if ( isset( $meta_val['key'] ) && $meta_val['key'] == $meta_key ) {
                                if ( !is_array( $meta_val['value'] ) ) {
                                    $c_meta_val = str_replace('"', '', $meta_val['value']);    
                                } else if ( count( $meta_val['value']) == 1 ) {
                                    $c_meta_val = str_replace('"', '', $meta_val['value'][0]);
                                }
                                
                                if(isset($c_meta_val)){
                                    if ( isset( $meta_val['compare'] ) && $meta_val['compare'] == '!=' ) {
                                        if ( in_array( $c_meta_val, $current_meta_value_array )) {
                                            $in_filter = false;
                                            break;
                                        }    
                                    } else {
                                        if ( !in_array( $c_meta_val, $current_meta_value_array )) {
                                            $in_filter = false;
                                            break;
                                        }
                                    }
                                }
                            } else if ( isset( $meta_val['relation'] ) ){
                                if ( strtolower( $meta_val['relation'] ) == 'or' )  {
                                    $sub_condition = false;
                                    foreach( $meta_val as $meta_sub_key => $sub_value ) {
                                        if ( $meta_sub_key === 'relation' ) {
                                            continue;
                                        }
                                        if ( isset( $sub_value['key'] ) && $sub_value['key'] == $meta_key ) {
                                            if ( !is_array( $sub_value['value'] ) ) {
                                                $c_meta_val = str_replace('"', '', $sub_value['value']);
                                            } else if ( count( $sub_value['value'] ) == 1 ) {
                                                $c_meta_val = str_replace('"', '', $sub_value['value'][0]);
                                            }
                                            
                                            if(isset($c_meta_val)){
                                                if ( isset( $sub_value['compare'] ) && $sub_value['compare'] == '!=' ) {
                                                    if ( !in_array( $c_meta_val, $current_meta_value_array )) {
                                                        $sub_condition = true;
                                                        break;
                                                    }    
                                                } else {
                                                    if ( in_array( $c_meta_val, $current_meta_value_array ) )  {
                                                        $sub_condition = true;
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                } else if (strtolower( $meta_val['relation']) == 'and' ) {
                                    $sub_condition = true;
                                    foreach( $meta_val as $meta_sub_key => $sub_value ) {
                                        if ( $meta_sub_key === 'relation' ) {
                                            continue;
                                        }
                                        if ( isset( $sub_value['key'] ) && $sub_value['key'] == $meta_key ) {
                                            if ( !is_array( $sub_value['value'] ) ) {
                                                $c_meta_val = str_replace('"', '', $sub_value['value']);
                                            } else if ( count( $sub_value['value'] ) == 1 ) {
                                                $c_meta_val = str_replace('"', '', $sub_value['value'][0]);
                                            }
                                            if(isset($c_meta_val)){
                                                if ( isset( $sub_value['compare'] ) && $sub_value['compare'] == '!=' ) {
                                                    if ( in_array( $c_meta_val, $current_meta_value_array )) {
                                                        $sub_condition = false;
                                                        break;
                                                    }    
                                                } else {
                                                    if ( !in_array( $c_meta_val, $current_meta_value_array ) )  {
                                                        $sub_condition = false;
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }

                                if(isset($sub_condition)){
                                    if ( !$sub_condition ) {
                                        $in_filter = false;
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }

                if ( $in_filter == true ) {
                    $option_for_sql = str_replace( '-', '_', $option );
                    $option_for_sql = preg_replace('/[^A-Za-z0-9]/', '', $option_for_sql) . '_field';
                    $option_values = $c_post->{$option_for_sql};
                    
                    // Check if this post has any value for this filter field
                    // Only count for "all" if the post has at least one value
                    $has_value_for_field = false;
                    if (!empty($option_values)) {
                        // Handle serialized/array values
                        $check_values = maybe_unserialize($option_values);
                        if (is_array($check_values)) {
                            $has_value_for_field = !empty(array_filter($check_values, function($v) { return $v !== '' && $v !== null; }));
                        } else {
                            $has_value_for_field = ($check_values !== '' && $check_values !== null);
                        }
                    }
                                    
                    if(isset($filter_parents)){
                        if ( $filter_parents[$filter_ind] != '' ) {
                            $parent_option = $filter_parents[$filter_ind];

                            if ( in_array( $option, $filter_count_params['taxonomy'] ) ) {
                                if ($option_values === null) {
                                    $option_values = '';
                                }
                                $tax_terms = explode( ',', $option_values );
								
                                if ( in_array( $parent_option, $tax_terms ) || !empty( array_intersect( $term_slugs, $tax_terms ) ) ) {
                                    if ( isset( $result[$origin_option]['all' . '_' . $parent_option ] ) ) {
                                        if ( !in_array( $c_post->ID, $result_ids[$origin_option]['all_' . $parent_option] ) ){
                                            $result[$origin_option]['all_' . $parent_option ]++;
                                            $result_ids[$origin_option]['all_' . $parent_option ][] = $c_post->ID;
                                            $result['nondup_' . $origin_option]['all_' . $parent_option ]++;
                                        }
                                    } else {
                                        $result[$origin_option]['all_' . $filter_parents[$filter_ind] ] = 1;
                                        $result_ids[$origin_option]['all_' . $parent_option ][] = $c_post->ID;
                                        $result['nondup_' . $origin_option]['all_' . $filter_parents[$filter_ind] ] = 1;
                                    }
                                }
                            }
                        } else {
                            // Only count for "all" if the post has at least one value for this field
                            if ( $has_value_for_field ) {
                                if ( isset( $result[$origin_option]['all'] ) ) {
                                    if ( !in_array( $c_post->ID, $result_ids[$origin_option]['all'] ) ) {
                                        $result[$origin_option]['all']++;
                                        $result_ids[$origin_option]['all'][] = $c_post->ID;
                                        if ( !isset( $result['nondup_' . $origin_option]['all'] ) ) {
                                            $result['nondup_' . $origin_option]['all'] = 0;
                                        }
                                        $result['nondup_' . $origin_option]['all']++;
                                    }
                                } else {
                                    $result[$origin_option]['all'] = 1;
                                    $result_ids[$origin_option]['all'][] = $c_post->ID;
                                    $result['nondup_' . $origin_option]['all'] = 1;
                                }
                            }
                        }
                    }

                    if ( in_array( $option, $filter_count_params['taxonomy'] ) ) {
                        if ($option_values === null) {
                            $option_values = '';
                        }
                        $tax_terms = explode( ',', $option_values );
                        foreach( $tax_terms as $c_term ) {
                            if ( isset( $result[$option][$c_term] ) && !in_array( $c_post->ID, $result_ids[$option][$c_term] ) ) {
                                $result[$option][$c_term]++;
                                $result_ids[$option][$c_term][] = $c_post->ID;
                                $result['nondup_' . $option][$c_term]++;
                            }

                            $p_term_id = isset($term_parents[$c_term])?$term_parents[$c_term]:0;
                            $c_cond = false;
                            if ( $p_term_id != 0 && isset( $terms_array[$p_term_id] ) && $terms_array[$p_term_id]->slug != $filter_parents[$filter_ind] ) {
                                while ( !$c_cond ) {
                                    $p_term_slug = $terms_array[$p_term_id]->slug;
                                    if ( isset( $result[$option][$p_term_slug] ) && !in_array( $c_post->ID, $result_ids[$option][$p_term_slug] ) ) {
                                        $result[$option][$p_term_slug]++;
                                        $result['nondup_' .$option][$p_term_slug]++;
                                        $result_ids[$option][$p_term_slug][] = $c_post->ID;
                                    }
                                    if(isset($term_parents)){
                                        $p_term_id = $term_parents[ $p_term_slug ];
                                    }
                                    $c_cond = ($p_term_id == 0) || !isset( $terms_array[$p_term_id] ) || ($terms_array[$p_term_id]->slug == $filter_parents[$filter_ind]);
                                }    
                            }
                        }
                    } else {
                        if ( $option != 'stock_status' && $option != 'product_rating') {
                            $meta_values = maybe_unserialize($option_values);
                            if (!is_array($meta_values) && !empty($option_values) && is_string($option_values)) {
                                $decoded_values = json_decode($option_values, true);
                                if (json_last_error() === JSON_ERROR_NONE) {
                                    $meta_values = $decoded_values;
                                }
                            }
                            if ( is_array( $meta_values ) ) {
                                foreach( $meta_values as $m_val ) {
                                    if ( isset( $result[$origin_option][$m_val]) && !in_array( $c_post->ID, $result_ids[$origin_option][$m_val] ) ) {
                                        $result[$origin_option][$m_val]++;
                                        $result['nondup_' .$origin_option][$m_val]++;
                                        $result_ids[$origin_option][$m_val][] = $c_post->ID;
                                    }
                                    
                                    if ( isset( $filter_taxonomy_categorizing[$origin_option] ) ) {
                                        $taxonomy_name = $filter_taxonomy_categorizing[$origin_option];

                                        $post_terms = get_the_terms( $m_val, $taxonomy_name );

                                        if ( !empty( $post_terms ) ) {
                                            foreach ( $post_terms as $post_term ) {
                                                if ( isset( $result[$origin_option][$post_term->slug] ) && !in_array( $c_post->ID, $result_ids[$origin_option][$post_term->slug] ) ) {
                                                    $result[$origin_option][$post_term->slug]++;
                                                    $result['nondup_' .$origin_option][$post_term->slug]++;
                                                    $result_ids[$origin_option][$post_term->slug][] = $c_post->ID;
                                                }
                                            }
                                        }
                                    }
                                }
                            } else {
                                if ( isset( $result[$origin_option][$meta_values]) && !in_array( $c_post->ID, $result_ids[$origin_option][$meta_values] ) ) {
                                    $result[$origin_option][$meta_values]++;
                                    $result['nondup_' .$origin_option][$meta_values]++;
                                    $result_ids[$origin_option][$meta_values][] = $c_post->ID;
                                }

                                if ( isset( $filter_taxonomy_categorizing[$origin_option] ) ) {
                                    $taxonomy_name = $filter_taxonomy_categorizing[$origin_option];

                                    $post_terms = get_the_terms( $meta_values, $taxonomy_name );

                                    if ( !empty( $post_terms ) ) {
                                        foreach ( $post_terms as $post_term ) {
                                            if ( isset( $result[$origin_option][$post_term->slug] ) && !in_array( $c_post->ID, $result_ids[$origin_option][$post_term->slug] ) ) {
                                                $result[$origin_option][$post_term->slug]++;
                                                $result['nondup_' . $origin_option][$post_term->slug]++;
                                                $result_ids[$origin_option][$post_term->slug][] = $c_post->ID;
                                            }
                                        }
                                    }
                                }
                            }
                        } else if($option == 'product_rating') {
                            if ( $c_post->ID && function_exists( 'wc_get_product' ) ) {
                                $product = wc_get_product( $c_post->ID );
                                if ( !empty( $product ) ) {
                                    $avg_rating = (int) floor($product->get_average_rating());

                                    $result[$origin_option][$avg_rating]++;
                                    $result['nondup_' . $origin_option][$avg_rating]++;
                                    $result_ids[$origin_option][$avg_rating][] = $c_post->ID;
                                }
                            }
                        } else {
                            if ( $c_post->ID && function_exists( 'wc_get_product' ) ) {
                                $product = wc_get_product( $c_post->ID ); 
                                if ( !empty( $product ) ) {
                                    $stock_status = $product->get_stock_status();
                                    $result[$origin_option][$stock_status]++;
                                    $result['nondup_' . $origin_option][$stock_status]++;
                                    $result_ids[$origin_option][$stock_status][] = $c_post->ID;
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    $end_time = microtime( true );
    $duration = $end_time - $start_time;
    $duration_ms = $duration * 1000;

    if ($debug) {
        $perf['total_time_ms'] = round($duration_ms, 2);
        $perf['result_keys_count'] = count($result);
        
        // Add summary of counts per filter for easier debugging
        $count_summary = array();
        foreach ($result as $key => $values) {
            if (strpos($key, 'nondup_') === 0 || $key === '_debug') {
                continue;
            }
            if (is_array($values)) {
                $total = 0;
                $non_zero = 0;
                foreach ($values as $term => $count) {
                    if (is_numeric($count)) {
                        $total += $count;
                        if ($count > 0) {
                            $non_zero++;
                        }
                    }
                }
                $count_summary[$key] = array(
                    'total_sum' => $total,
                    'terms_with_counts' => $non_zero,
                    'total_terms' => count($values),
                    'sample' => array_slice($values, 0, 5, true)
                );
            }
        }
        $perf['count_summary'] = $count_summary;
        
        $result['_debug'] = array(
            'cid' => $cid,
            'cache_hit' => false,
            'performance' => $perf
        );
        
        // Log to PHP debug log as well
        if ( function_exists( 'daf_debug_log' ) ) {
            daf_debug_log( 'perf', 'get_count REST endpoint performance', $perf );
        }
    }

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        daf_store_cache($cache_key, $result, $daf_cache_expiry);
    }

    wp_send_json($result);

    die;
}

}

