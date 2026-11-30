<?php
if (!defined('ABSPATH')) exit;

function divi_filter_get_count_ajax_handler() {

    if (!check_ajax_referer('filter_object', 'security')) {
        wp_send_json_error('Nonce verification failed');
    }
    
    ob_start();

    $start_time = microtime( true );

    global $filter_count_params, $price_filter_var, $wpdb;

    // Generate a unique cache key based on query parameters
    $all_post_data = [];

    foreach ( $_POST as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ( in_array( $key, ['security', 'action','filter_item_id'], true ) ) {
            continue; // Exclude nonce and action
        }

        // Handle arrays or JSON strings safely
        if ( is_array( $value ) ) {
            $all_post_data[ $key ] = array_map( 'sanitize_text_field', wp_unslash( $value ) );
        } else {
            $all_post_data[ $key ] = sanitize_text_field( wp_unslash( $value ) );
        }
    }
    $cache_key = 'daf_cache_key_filter_get_count_' . md5( json_encode( $all_post_data ) );
    $daf_cache_setting = get_option('daf_cache_settings', false);
    $daf_cache = isset($daf_cache_setting['daf_cache']) ? $daf_cache_setting['daf_cache'] : 'true';
    if($daf_cache === 'on' || $daf_cache === 'true'){
        // Try to retrieve cached data
        $cached_result = daf_get_cache($cache_key);
        if ($cached_result !== false && !empty($cached_result)) {
            wp_send_json($cached_result);
            wp_die();
        }
    }

    $filter_count_params = array(
        'taxonomy'  => array(),
        'meta'      => array()
    );

    // prepare our arguments for the query
    $query_raw = isset( $_POST['query'] ) ? sanitize_textarea_field( wp_unslash( $_POST['query'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
    if ( $query_raw !== null ) {
        $args = json_decode( stripslashes( html_entity_decode( $query_raw ) ), true ); // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- AJAX parameter, special characters allowed
    }

    if (isset($args['offset']) && $args['offset'] != 0) {

    } else {
        unset($args['paged']);
        // Set reasonable maximum limit to prevent DoS attacks
        $args['posts_per_page'] = 10000;
    }

    $filters_raw = isset( $_POST['filters'] ) ? sanitize_text_field( wp_unslash( $_POST['filters'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
    if ( $filters_raw !== null ) {
        $filter_options = explode( ',', $filters_raw ); // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- AJAX parameter, special characters allowed
    }

    if (isset($_POST['filter_types'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $filter_types = explode(',', sanitize_text_field($_POST['filter_types'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    }

    if (isset($_POST['filter_parents'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $filter_parents = explode(',', sanitize_text_field($_POST['filter_parents'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    }

    if (isset($_POST['filter_has_current_tax_term'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $filter_has_current_tax_term = sanitize_text_field($_POST['filter_has_current_tax_term']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    }

    if (isset($_POST['filter_taxonomy_categorizing'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $filter_taxonomy_categorizing = map_deep( $_POST['filter_taxonomy_categorizing'], 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    }

    $count_self = (!empty($_POST['count_self'] ) && $_POST['count_self'] == 'off') ? false : true; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

    $has_default_tax = !empty($_POST['has_default_tax']) ? sanitize_text_field($_POST['has_default_tax']) : false; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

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

    $cpt_taxonomies = get_object_taxonomies( $args['post_type'] );

    if(isset($filter_options)){
        $filter_options_a = array_unique( $filter_options );
    } else {
        $filter_options_a = array();
    }

    foreach ($filter_options_a as $filter_ind => $option) {
        $filter_key = '';

        if ($option === 'post_type') {
            $post_types_to_check = get_post_types(['public' => true], 'names');

            foreach ($post_types_to_check as $post_type) {
                $args_temp = $args;
                $args_temp['post_type'] = $post_type;

                $query = new WP_Query($args_temp);
                $result['post_type'][$post_type] = $query->found_posts;
                $result_ids['post_type'][$post_type] = wp_list_pluck($query->posts, 'ID');

                wp_reset_postdata();
            }

            // Continue to next option
            continue;
        }

        $result[$option] = array('all' => 0 );
        $result_ids[$option] = array('all' => array());

        if ( is_array($args['post_type'] ) ) {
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
            if ( $args['post_type'] != 'post'  ){
                if ( !empty( $cpt_taxonomies ) && in_array( 'category', $cpt_taxonomies ) && $option == 'category' ){
                    $filter_key = 'cat';
                } else if ( ( $option == $args['post_type'] . '_category' ) || ( $option == $args['post_type'] . '_tag' ) || in_array( $option, $cpt_taxonomies ) ) {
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
                foreach ( $args['tax_query'] as $key => $tax_query) {
                    if ( isset( $tax_query['taxonomy'] ) && $tax_query['taxonomy'] == $option ){
                        if ( isset( $origin_tax_values[$option] ) ) {
                            $origin_tax_values[$option][] = $tax_query;    
                        } else {
                            $origin_tax_values[$option] = array( $tax_query );
                        }
                        unset( $args['tax_query'][$key]);
                    }else if ( is_array( $tax_query ) && !isset( $tax_query['taxonomy'] ) ){
                        foreach( $tax_query as $subkey => $tax_subquery ) {
                            if ( isset( $tax_subquery['taxonomy'] ) && $tax_subquery['taxonomy'] == $option ){
                                if ( isset( $origin_tax_values[$option] ) ) {
                                    $origin_tax_values[$option][] = $tax_query;    
                                } else {
                                    $origin_tax_values[$option] = array( $tax_query );
                                }

                                unset( $args['tax_query'][$key]);
                            }
                        }
                    }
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

            if ( isset( $args['meta_query'] ) ){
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

    if ( $filter_has_current_tax_term == 'false' ) {
        if ( $current_taxonomy != '' && $current_term != '' ) {
            /* $args['taxonomy'] = $current_taxonomy;
            $args['term'] = $current_term; */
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
        if ( !is_array( $args['post_type'] ) ) {
            $args['post_type'] = array( $args['post_type'] );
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


    add_filter( 'posts_clauses', function( $clauses, $w_query ) {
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

    $filter_posts = new WP_Query( $args );

    $query_end_time = microtime( true );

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
            $term_slugs = wp_list_pluck( $terms, 'slug' );
            $term_ids = wp_list_pluck( $terms, 'term_id' );
            $term_parents = wp_list_pluck( $terms, 'parent' );
            $term_parents = array_combine( $term_slugs, $term_parents );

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
                    $result[$origin_option]['outofstock'] = 0;
                    $result[$origin_option]['onbackorder'] = 0;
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
                            } else if ( $acf_obj['type'] == 'true_false' ) {
                                $option = $acf_obj['name'];
                                $post_types = array();

                                if ( !is_array( $args['post_type'] ) ) {
                                    $post_types = array($args['post_type']);
                                } else {
                                    $post_types = $args['post_type'];
                                }
                                $meta_values_result = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT p_meta.meta_value FROM $wpdb->postmeta AS p_meta INNER JOIN $wpdb->posts posts ON p_meta.post_id=posts.ID WHERE p_meta.meta_key=%s AND posts.post_type IN(".implode(', ', array_fill(0, count($post_types), '%s')).")", array_merge(array($acf_obj['name']), $post_types ) ) );

                                if ( !empty( $meta_values_result ) ) {
                                    foreach ($meta_values_result as $key => $meta_obj) {
                                        if ( $meta_obj->meta_value != '' ) {
                                            $result[$origin_option][$meta_obj->meta_value] = 0;
                                            $result_ids[$origin_option][$meta_obj->meta_value] = array();
                                        }                            
                                    }
                                }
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
                            }
                        } else {
                            $post_types = array();

                            if ( !is_array( $args['post_type'] ) ) {
                                $post_types = array($args['post_type']);
                            } else {
                                $post_types = $args['post_type'];
                            }

                            $meta_values_result = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT p_meta.meta_value FROM $wpdb->postmeta AS p_meta INNER JOIN $wpdb->posts posts ON p_meta.post_id=posts.ID WHERE p_meta.meta_key=%s AND posts.post_type IN(".implode(', ', array_fill(0, count($post_types), '%s')).")", array_merge(array($option), $post_types ) ) );

                            if ( !empty( $meta_values_result ) ) {
                                foreach ($meta_values_result as $key => $meta_obj) {
                                    if ( $meta_obj->meta_value != '' ) {
                                        $result[$origin_option][$meta_obj->meta_value] = 0;
                                        $result_ids[$origin_option][$meta_obj->meta_value] = array();
                                    }                            
                                }
                            }
                        }
                    } else {
                        $post_types = array();

                        if ( !is_array( $args['post_type'] ) ) {
                            $post_types = array($args['post_type']);
                        } else {
                            $post_types = $args['post_type'];
                        }

                        $meta_values_result = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT p_meta.meta_value FROM $wpdb->postmeta AS p_meta INNER JOIN $wpdb->posts posts ON p_meta.post_id=posts.ID WHERE p_meta.meta_key=%s AND posts.post_type IN(".implode(', ', array_fill(0, count($post_types), '%s')).")", array_merge(array($option), $post_types ) ) );

                        if ( !empty( $meta_values_result ) ) {
                            foreach ($meta_values_result as $key => $meta_obj) {
                                if ( $meta_obj->meta_value != '' ) {
                                    $result[$origin_option][$meta_obj->meta_value] = 0;
                                    $result_ids[$origin_option][$meta_obj->meta_value] = array();
                                }                            
                            }
                        }
                    }
                }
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
                            if ( isset( $result[$origin_option]['all'] ) ) {
                                if ( !in_array( $c_post->ID, $result_ids[$origin_option]['all'] ) ) {
                                    $result[$origin_option]['all']++;
                                    $result_ids[$origin_option]['all'][] = $c_post->ID;
                                    $result['nondup_' . $origin_option]['all']++;
                                }
                            } else {
                                $result[$origin_option]['all'] = 1;
                                $result_ids[$origin_option]['all'][] = $c_post->ID;
                                $result['nondup_' . $origin_option]['all'] = 1;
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
                        if ( $option != 'stock_status' ) {
                            $meta_values = maybe_unserialize($option_values);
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
                                                $result['nondup_' .$origin_option][$post_term->slug]++;
                                                $result_ids[$origin_option][$post_term->slug][] = $c_post->ID;
                                            }
                                        }
                                    }
                                }
                            }
                        } else {
                            if ( $c_post->ID && function_exists( 'wc_get_product' ) ) {
                                $product = wc_get_product( $c_post->ID ); 
                                if ( !empty( $product ) ) {
                                    $stock_status = $product->get_stock_status();
                                    $result[$origin_option][$stock_status]++;
                                    $result['nondup_' .$origin_option][$stock_status]++;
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

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $result, $daf_cache_expiry);
    }

    wp_send_json($result);

    die;
}

add_action('wp_ajax_divi_filter_get_count_ajax_handler', 'divi_filter_get_count_ajax_handler');
add_action('wp_ajax_nopriv_divi_filter_get_count_ajax_handler', 'divi_filter_get_count_ajax_handler');
