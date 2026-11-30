<?php
if (!defined('ABSPATH')) exit;

function divi_filter_ajax_handler() {
    if ( function_exists( 'daf_debug_log_ajax_entry' ) ) {
        daf_debug_log_ajax_entry();
    }
    
    $divi_machine_options = maybe_unserialize(get_option('divi-machine_options'));

    global $wp_query, $wpdb, $post, $woocommerce, $address_filter_var, $price_filter_var, $wp_archive_query;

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


    $cache_key = 'daf_cache_key_filter_ajax_' . md5( json_encode( $all_post_data ) );
    $daf_cache_setting = get_option('daf_cache_settings', false); 
    $daf_cache = isset($daf_cache_setting['daf_cache']) ? $daf_cache_setting['daf_cache'] : 'off';
    
    if($daf_cache === 'on' || $daf_cache === 'true'){
        // Try to retrieve cached data
        $cached_result = daf_get_cache($cache_key);
        if ($cached_result !== false && !empty($cached_result)) {
            wp_send_json($cached_result);
            wp_die();
        }
    }

    $domain_name = '';

    $wc_product_attributes = array();

    if (defined('DE_DB_WOO_VERSION')) {

        $domain_name = 'divi-bodyshop-woocommerce';

    } else if (defined('DE_DMACH_VERSION')) {

        $domain_name = 'divi-machine';

    } else {

        $domain_name = 'divi-filter';

    }
    if (!check_ajax_referer('filter_object', 'security')) {
        wp_send_json_error('Nonce verification failed');
    }

    $query_raw = isset( $_POST['query'] ) ? sanitize_textarea_field( wp_unslash( $_POST['query'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
    if ( $query_raw !== null ) {
        $args = json_decode( stripslashes( html_entity_decode( $query_raw ) ), true ); // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    }

    ////
    $filter_item_id   = isset( $_POST['filter_item_id'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_item_id'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
    $filter_item_name = isset( $_POST['filter_item_name'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_item_name'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
    $filter_item_val  = isset( $_POST['filter_item_val'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_item_val'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
    $filter_input_type = isset( $_POST['filter_input_type'] ) ? sanitize_text_field( wp_unslash( $_POST['filter_input_type'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing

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

    /* if(isset($filter_item_val_array)){
        $filter_name_and_val_array = array_combine($filter_item_name_array, $filter_item_val_array);
    } */

    /* $all_filters_array = array_map(function ($filter_item_id_array, $filter_item_name_array, $filter_item_val_array, $filter_input_type_array) {
        return array_combine(['filter_item_id', 'filter_item_name', 'filter_item_val', 'filter_input_type'], [$filter_item_id_array, $filter_item_name_array, $filter_item_val_array, $filter_input_type_array]);
    }
    , $filter_item_id_array, $filter_item_name_array, $filter_item_val_array, $filter_input_type_array); */

    if ( isset( $_POST['exclude_posts'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        $args['post__not_in'] = explode( ',', sanitize_text_field( $_POST['exclude_posts'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    } else {
        unset( $args['post__not_in'] );
    }

    $posttype = $args['post_type'];

    // here get custom table name and columns name
    $acfCustomDatabase = !empty($_POST['acfCustomDatabase']) && is_array($_POST['acfCustomDatabase'])
    ? array_map(function($item) {
        $field = get_field_object(sanitize_text_field($item['column_map']));
        $column_map = isset($field['name']) ? $field['name'] : ''; // Set the column name

        return [
            'table_map'  => isset($item['table_map']) ? sanitize_text_field($item['table_map']) : '',
            'column_map' => sanitize_text_field($item['column_map']),
            'column_filtered_map' => $column_map,
        ];
    }, $acfCustomDatabase) : [];

    $language = !empty($_POST['lang']) ? sanitize_text_field($_POST['lang']) : 'en'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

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

    $product_id = !empty($_POST['product_id']) ? sanitize_text_field($_POST['product_id']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $looptype = !empty($_POST['looptype']) ? sanitize_text_field($_POST['looptype']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $get_saved_types = !empty($_POST['get_saved_types']) ? sanitize_text_field($_POST['get_saved_types']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $layoutid = !empty($_POST['layoutid']) ? sanitize_text_field($_POST['layoutid']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $noresults = !empty($_POST['noresults']) ? sanitize_text_field($_POST['noresults']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $no_results_text = !empty($_POST['no_results_text']) ? sanitize_text_field($_POST['no_results_text']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $current_page = !empty($_POST['current_page']) ? sanitize_text_field($_POST['current_page']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $args['paged'] = $current_page;
    $sortorder_origin = !empty($_POST['sortorder']) ? stripslashes(sanitize_text_field($_POST['sortorder'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $sortorder = json_decode( $sortorder_origin, true );

    if ( json_last_error() !== JSON_ERROR_NONE ) {
        $sortorder = $sortorder_origin;
    }

    $sortasc = !empty($_POST['sortasc']) ? sanitize_text_field($_POST['sortasc']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $orderby_param = !empty($_POST['orderby_param']) ? sanitize_text_field($_POST['orderby_param']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $columnscount = !empty($_POST['columnscount']) ? sanitize_text_field($_POST['columnscount']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $link_whole_gird = !empty($_POST['link_wholegrid']) ? sanitize_text_field($_POST['link_wholegrid']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $link_wholegrid_external = !empty($_POST['link_wholegrid_external']) ? sanitize_text_field($_POST['link_wholegrid_external']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $link_wholegrid_external_acf = !empty($_POST['link_wholegrid_external_acf']) ? sanitize_text_field($_POST['link_wholegrid_external_acf']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $loadmore = !empty($_POST['loadmore']) ? sanitize_text_field($_POST['loadmore']) : 'off'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $gridstyle = !empty($_POST['gridstyle']) ? sanitize_text_field($_POST['gridstyle']) : 'grid'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $loadmoretext = !empty($_POST['loadmoretext']) ? sanitize_text_field($_POST['loadmoretext']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $loadmoretextloading = !empty($_POST['loadmoretextloading']) ? sanitize_text_field($_POST['loadmoretextloading']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $loadmore_icon = !empty($_POST['loadmore_icon']) ? sanitize_text_field($_POST['loadmore_icon']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $resultcount = !empty($_POST['resultcount']) ? sanitize_text_field($_POST['resultcount']) : 'on'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $countposition = !empty($_POST['countposition']) ? sanitize_text_field($_POST['countposition']) : 'left'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $pagination_position = !empty($_POST['pagination_position']) ? sanitize_text_field($_POST['pagination_position']) : 'bottom'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $pagination_type = !empty($_POST['pagination_type']) ? sanitize_text_field($_POST['pagination_type']) : 'default'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $shortcode_name = !empty($_POST['shortcode_name']) ? sanitize_text_field($_POST['shortcode_name']) : '[de_loop_template_shortcode]'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    // get loop_var 
    $loop_var_get = !empty($_POST['loop_var']) ? sanitize_text_field($_POST['loop_var']) : 'nothing'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $loop_var = json_decode(stripslashes($loop_var_get), true);
    // get loop_templates in the loop_var

    
    $cat_loop_style = !empty($loop_var['loop_style'])?$loop_var['loop_style']:'custom_loop_layout';
    if($cat_loop_style == 'custom_loop_layout') {
        $layoutid = !empty($_POST['layoutid']) ? sanitize_text_field($_POST['layoutid']) : 'none'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    }else {
        $layoutid =  'none';    
    }
    $enable_overlay = !empty($loop_var['enable_overlay'])?$loop_var['enable_overlay']:'on';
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

    $result_count_single_text = ( isset( $_POST['result_count_single_text'] ) && $_POST['result_count_single_text'] !== '' ) ? $_POST['result_count_single_text'] : 'Showing the only result';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    $result_count_all_text = ( isset( $_POST['result_count_all_text'] ) && $_POST['result_count_all_text'] !== '' ) ? $_POST['result_count_all_text'] : 'Showing all %d results';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    $result_count_pagination_text = ( isset( $_POST['result_count_pagination_text'] ) && $_POST['result_count_pagination_text'] !== '' ) ? $_POST['result_count_pagination_text'] : 'Showing %d-%d of %d results';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed

    $postnumber = ( isset( $_POST['postnumber'] ) && $_POST['postnumber'] !== '' ) ? sanitize_text_field( wp_unslash( $_POST['postnumber'] ) ) : $args['posts_per_page']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $include_cats = ( isset( $_POST['include_cats'] ) && $_POST['include_cats'] !== '' ) ? $_POST['include_cats'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    $include_tags = ( isset( $_POST['include_tags'] ) && $_POST['include_tags'] !== '' ) ? $_POST['include_tags'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    $include_taxomony = ( isset( $_POST['include_taxomony'] ) && $_POST['include_taxomony'] !== '' ) ? $_POST['include_taxomony'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    $include_term = ( isset( $_POST['include_term'] ) && $_POST['include_term'] !== '' ) ? $_POST['include_term'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed

    $exclude_cats = ( isset( $_POST['exclude_cats'] ) && $_POST['exclude_cats'] !== '' ) ? $_POST['exclude_cats'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    $exclude_tags = ( isset( $_POST['exclude_tags'] ) && $_POST['exclude_tags'] !== '' ) ? $_POST['exclude_tags'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed

    $has_map = !empty($_POST['has_map']) ? sanitize_text_field($_POST['has_map']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $map_all_posts = !empty($_POST['map_all_posts']) ? sanitize_text_field($_POST['map_all_posts']) : 'off'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $map_selector = !empty($_POST['map_selector']) ? sanitize_text_field($_POST['map_selector']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $marker_layout = !empty($_POST['marker_layout']) ? sanitize_text_field($_POST['marker_layout']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $hide_non_purchasable = !empty($_POST['hide_non_purchasable']) ? sanitize_text_field($_POST['hide_non_purchasable']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $show_hidden_prod = !empty($_POST['show_hidden_prod']) ? sanitize_text_field($_POST['show_hidden_prod']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $sorttype = isset($_POST['sorttype']) ? sanitize_text_field($_POST['sorttype']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $posttax = isset($_POST['posttax']) ? $_POST['posttax'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    $postterm = isset($_POST['postterm']) ? $_POST['postterm'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed
    $category_currently_in = isset($_POST['category_currently_in']) ? sanitize_text_field($_POST['category_currently_in']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $current_custom_category = isset($_POST['current_custom_category']) ? sanitize_text_field($_POST['current_custom_category']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $current_custom_category_terms = isset($_POST['current_custom_category_terms']) ? sanitize_text_field($_POST['current_custom_category_terms']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $current_author = isset($_POST['current_author']) ? sanitize_text_field($_POST['current_author']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $current_loop_taxonomy = isset($_POST['current_loop_taxonomy']) ? sanitize_text_field($_POST['current_loop_taxonomy']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $current_loop_taxterm = isset($_POST['current_loop_taxterm']) ? $_POST['current_loop_taxterm'] : '';  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Special charaters are allowed

    $dmach_map_acf = !empty($divi_machine_options['dmach_map_acf']) ? $divi_machine_options['dmach_map_acf'] : '';
    $dmach_post_type = !empty($divi_machine_options['dmach_post_type']) ? $divi_machine_options['dmach_post_type'] : '';
    $dmach_post_type_custom = !empty($divi_machine_options['dmach_post_type_custom'])?$divi_machine_options['dmach_post_type_custom']:'';

    if ($dmach_post_type_custom !== "") {
        $dmach_post_type = $dmach_post_type_custom;
    }

    $acf_map_lat = isset($_POST['acf_map_lat']) ? sanitize_text_field($_POST['acf_map_lat']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $acf_map_lng = isset($_POST['acf_map_lng']) ? sanitize_text_field($_POST['acf_map_lng']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $acf_map_radius = isset($_POST['acf_map_radius']) ? sanitize_text_field($_POST['acf_map_radius']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $acf_map_radius_type = isset($_POST['acf_map_radius_type']) ? sanitize_text_field($_POST['acf_map_radius_type']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $acf_map_field = isset($_POST['acf_map_field']) ? sanitize_text_field($_POST['acf_map_field']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $ul_classes = !empty($_POST['ul_classes']) ? sanitize_text_field($_POST['ul_classes']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $filter_has_current_tax_term = !empty($_POST['filter_has_current_tax_term']) ? sanitize_text_field($_POST['filter_has_current_tax_term']) : 'false'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $onload_cats = !empty($_POST['onload_cats']) ? sanitize_text_field($_POST['onload_cats']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $onload_tags = !empty($_POST['onload_tags']) ? sanitize_text_field($_POST['onload_tags']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $onload_taxonomy = !empty($_POST['onload_taxonomy']) ? sanitize_text_field($_POST['onload_taxonomy']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $onload_terms = !empty($_POST['onload_terms']) ? sanitize_text_field($_POST['onload_terms']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    // get disable and include sticky posts from ajax
    $disable_sticky_posts = !empty($_POST['disable_sticky_posts']) ? sanitize_text_field($_POST['disable_sticky_posts']) : 'off'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $include_sticky_posts = !empty($_POST['include_sticky_posts']) ? sanitize_text_field($_POST['include_sticky_posts']) : 'on'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    // get data-include-sticky-posts-only
    $include_sticky_posts_only = !empty($_POST['include_sticky_posts_only']) ? sanitize_text_field($_POST['include_sticky_posts_only']) : 'off'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

    $filter_initial_only = !empty($_POST['filter_initial_only']) ? sanitize_text_field($_POST['filter_initial_only']) : 'off'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $initial_post_ids = !empty($_POST['initial_post_ids']) ? sanitize_text_field($_POST['initial_post_ids']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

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

    $post_taxonomies = get_object_taxonomies($posttype);
    if ( $posttype == 'product_variation' ) {
        $cpt_taxonomies = get_object_taxonomies('product');
    } else {
        $cpt_taxonomies = get_object_taxonomies($posttype);
    }
    // FiboSearch Compatibility
    if ( !empty( $args['s'] ) && !empty( $args['dgwt_wcas'] ) && ( $args['s'] == $args['dgwt_wcas'] ) ) {
        add_filter('dgwt/wcas/helpers/is_search_query', function( $enabled, $query){
            return true;
        }, 135, 2 );
    }

    $current_loop_taxonomy_in_request = false;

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
        foreach ($filter_item_name_array as $filter_name) {

            // IF OUR CATEGORY
            if (in_array($filter_name, $post_taxonomies)) {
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

                if (!empty($args[$filter_name])) {
                    unset($args[$filter_name]);
                }

                if (( in_array( 'product', $posttype ) || in_array( 'product_variation', $posttype ) ) && $filter_name == 'product_cat') {
                    unset($args['product_cat']);
                }

                if ($filter_has_current_tax_term == 'true') {
                    $current_loop_taxonomy_in_request = true;
                }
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
	
    if (isset($_POST['data_fields'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        $data_fields = map_deep( wp_unslash( $_POST['data_fields'] ), 'urldecode' ); // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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
    $daf_url_query = '';
    if ( isset( $_POST['filter_url_query'] ) && is_string( $_POST['filter_url_query'] ) ) {
        $daf_url_query = trim( ltrim( sanitize_text_field( wp_unslash( $_POST['filter_url_query'] ) ), '?' ) );
    }
    if ( ( ! isset( $data_fields ) || empty( $data_fields ) ) && $daf_url_query !== '' ) {
        $daf_skip_keys = array( 'filter', 'page', 'p_page', 'paged', 'orderby', 'is_search', 'post_type', 'security', 'action', 's' );
        $daf_fields_from_url = array();
        parse_str( $daf_url_query, $daf_url_params );
        if ( is_array( $daf_url_params ) ) {
            foreach ( $daf_url_params as $daf_key => $daf_val ) {
                if ( in_array( $daf_key, $daf_skip_keys, true ) ) {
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
                            'name'  => $daf_key,
                            'val'   => $daf_val,
                            'type'  => 'other',
                            'acf_type' => '',
                            'val_type' => '',
                        ),
                    ),
                );
            }
        }
        if ( ! empty( $daf_fields_from_url ) ) {
            $data_fields = $daf_fields_from_url;
            $_POST['data_fields'] = $daf_fields_from_url; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        }
    }
    if ( ( ! isset( $data_fields ) || empty( $data_fields ) ) && $daf_url_query === '' && ! empty( $_SERVER['HTTP_REFERER'] ) ) {
        $daf_referer = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
        $daf_ref_query = wp_parse_url( $daf_referer, PHP_URL_QUERY );
        if ( is_string( $daf_ref_query ) && $daf_ref_query !== '' ) {
            $daf_skip_keys = array( 'filter', 'page', 'p_page', 'paged', 'orderby', 'is_search', 'post_type', 'security', 'action', 's' );
            $daf_fields_from_url = array();
            parse_str( $daf_ref_query, $daf_url_params );
            if ( is_array( $daf_url_params ) ) {
                foreach ( $daf_url_params as $daf_key => $daf_val ) {
                    if ( in_array( $daf_key, $daf_skip_keys, true ) ) {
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
                                'name'  => $daf_key,
                                'val'   => $daf_val,
                                'type'  => 'other',
                                'acf_type' => '',
                                'val_type' => '',
                            ),
                        ),
                    );
                }
            }
            if ( ! empty( $daf_fields_from_url ) ) {
                $data_fields = $daf_fields_from_url;
                $_POST['data_fields'] = $daf_fields_from_url; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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
    // When data_fields is empty/null or partial (e.g., JavaScript selector mismatch, DOM reset), (important-comment)
    // parse filter_item_name and filter_item_val arrays to build/merge the query structure. (important-comment)
    // This ensures filtering works even when client-side data_fields construction fails. (important-comment)
    // DO NOT REMOVE: Critical for backward compatibility and Divi 5 support. (important-comment)
    $data_fields_param = ( isset( $_POST['data_fields'] ) ) ? $_POST['data_fields'] : null; // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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

    if (isset($_POST['data_fields']) || !empty($data_fields)) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        if (empty($data_fields)) {
            $data_fields = map_deep( wp_unslash( $_POST['data_fields'] ), 'urldecode' ); // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Sanizited in the next line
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
                        } else if (in_array($value['name'], $post_taxonomies)) {

                            if ( in_array( $value['name'], $wc_product_attributes ) ) {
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
                                    } else {
                                        $tax_query[] = array(
                                            'taxonomy' => $value['name'],
                                            'field' => 'slug',
                                            'terms' => explode(',', $value['val']) ,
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

                        } else {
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
                                                    );
                                                }
                                                    } else {
                                                        $meta_query[] = array(
                                                            'key' => $value['name'],
                                                            'value' => $value['val'],
                                                            'type' => $type,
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
                                            'value' => $range_value[0],
                                            'type'  => 'DATE',
                                        );
                                    }else{
                                        $meta_query[] = array(
                                            'key' => $value['name'],
                                            'value' => $range_value,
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
                                        // Serialized ACF multi-select stores each choice inside the string; requests send comma-separated values.
                                        // One LIKE on the full combined string does not match serialized storage — split like REST / main-loop handling.
                                        $raw_multi_val = isset( $value['val'] ) ? trim( wp_unslash( (string) $value['val'] ) ) : '';
                                        if ( '' !== $raw_multi_val ) {
                                            $val_and_array = explode( '|', $raw_multi_val );
                                            if ( count( $val_and_array ) > 1 ) {
                                                $query_arr = array( 'relation' => 'AND' );
                                                foreach ( $val_and_array as $or_value ) {
                                                    $or_value  = trim( $or_value );
                                                    $val_array = array_values( array_filter( array_map( 'trim', explode( ',', $or_value ) ), 'strlen' ) );
                                                    if ( count( $val_array ) > 1 ) {
                                                        $query_sub_arr   = array( 'relation' => 'OR' );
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
    
    if ( isset( $_POST['groupping_taxonomy'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        $args['groupping_taxonomy'] = sanitize_text_field($_POST['groupping_taxonomy']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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
            if (in_array("post", $posttype)) {
                $args['category__in'] = $include_cats_arr;
            } else {

                if (!empty($post_taxonomies) && in_array('category', $post_taxonomies)) {
                    $args['category__in'] = $include_cats_arr;
                } else {
                    $ending = "_category";
                    $cat_key = $posttype[0] . $ending;
                    if ($cat_key == "product_category" && class_exists( 'WooCommerce' )) {
                        $cat_key = "product_cat";
                    }
                    
                    $field = 'slug';
                    foreach ($include_cats_arr as $value) {
                        if (is_numeric($value) && ctype_digit($value)) {
                            $field = 'id';
                            break; // no need to continue once we find an int
                        }
                    }
                    
                    $args['tax_query'][] = array(
                        'taxonomy' => $cat_key,
                        'field' => $field,
                        'terms' => $include_cats_arr,
                        'operator' => 'IN'
                    );
                }
            }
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
                    if ($cat_key == "product_category") {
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
                    if ($cat_key == "product_category") {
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
    if ($current_loop_taxonomy_in_request == false) {
        if ($current_loop_taxonomy != '' && $current_loop_taxterm != '') {
            $args['taxonomy'] = $current_loop_taxonomy;
            $args['term'] = $current_loop_taxterm;
        } else if ($current_loop_taxonomy != '') {
            if ($args['taxonomy'] == $current_loop_taxonomy) {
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
                if ($cat_key == "product_category") {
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

        $args['tax_query'][] = $tax_query;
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

        $args['tax_query'][] = $tax_query;
    }

    //////////////////////////////////////////////
    $args_url = array(
        'post_type' => $posttype,
        'post_status' => 'publish',
        'orderby' => $sortorder,
        'order' => $sortasc
    );
    
    $args_url_final = array_merge($args_url, $args_url_acf);
    $args = array_merge($args, $args_url_final);

    // $args_url_final_send = add_query_arg( $args_url_final, 'http://localhost/divi-machine/' );
    // echo $args_url_final_send;
    $_GET['orderby'] = !empty($orderby_param) ? $orderby_param : '';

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

        $args = array_merge($args, $args1);

        if ($sortorder == "price" && $sortasc == "desc") {
            $_GET['orderby'] = 'price-desc';
        } else {
            $_GET['orderby'] = $sortorder;
        }

        if ($sortorder == "rand") {
            $args['orderby'] = 'rand(' . wp_rand() . ')';
        }

    } else if ($sortorder == 'acf_date_picker') {
        if (isset($_POST['acf_order_field'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            $acf_date_picker_field = sanitize_text_field($_POST['acf_order_field']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        }

        if (isset($_POST['acf_order_method'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            $acf_date_picker_method = sanitize_text_field($_POST['acf_order_method']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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
            $args['orderby'] = array( $field_orderby => $sortasc);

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
        if (isset($_POST['acf_sort_field'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            $acf_sort_field = sanitize_text_field($_POST['acf_sort_field']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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
    } else {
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
        }
    }
    
    $args['meta_query'] = array_merge($args['meta_query'], $meta_query);

    $args['tax_query'] = array_merge($args['tax_query'], $tax_query);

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
                $clauses['where'] = $clauses['where'] . " AND child_posts.ID NOT IN ( " . implode( ',', $w_query->query_vars['post__not_in'] ) . " ) ";
            }

            if ( !empty( $w_query->query_vars['product_attrs'] ) ) {
                $product_attrs = $w_query->query_vars['product_attrs'];
                foreach ( $product_attrs as $ind => $attr ) {
                    // Sanitize attribute name
                    $attr_name = sanitize_key( $attr['attr_name'] );
                    $meta_key = 'attribute_' . esc_sql( $attr_name );
                    
                    $clauses['join'] .= " 
                        LEFT JOIN {$wpdb->postmeta} AS child_meta{$ind} ON child_meta{$ind}.post_id = child_posts.id AND child_meta{$ind}.meta_key = '{$meta_key}'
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
                        // Sanitize attribute name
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
                        // Sanitize attribute name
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
    
    // if disable sticky posts == on
    if ($disable_sticky_posts == "on") {
      $args['ignore_sticky_posts'] = 1;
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
                if (!empty($acfData['table_map']) && !empty($acfData['column_map']) && $acfData['table_map'] != 'none') {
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
                                function( $val ) use ( $wpdb, $acf_table_alias, $column_filtered_map ) {
                                    $escaped_table  = esc_sql( $acf_table_alias );
                                    $escaped_column = esc_sql( $column_filtered_map );
                            
                                    // Concatenate the identifier part, and use prepare only for the value
                                    return $escaped_table . '.' . $escaped_column . $wpdb->prepare( ' LIKE %s', $val );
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

    if(isset($args['tax_query']) && !empty($args['tax_query'])){
        if((isset($args['category__in']) && !empty($args['category__in'])) || (isset($args['cat']) && !empty($args['cat'])) || (isset($args['category_name']) && !empty($args['category_name']))){
            $category_in = $args['category__in'];
            foreach ($args['tax_query'] as $tax_query) {
                if (
                    is_array($tax_query) &&
                    isset($tax_query['taxonomy'], $tax_query['field'], $tax_query['terms'], $tax_query['operator']) &&
                    $tax_query['taxonomy'] === 'category' &&
                    $tax_query['field'] === 'id' &&
                    $tax_query['operator'] === 'IN' &&
                    $tax_query['terms'] == $category_in
                ) {
                    unset($args['category__in']);
    
                    if (isset($args['cat']) && in_array($args['cat'], $category_in)) {
                        unset($args['cat']);
                        unset($args['category_name']);
                    }
    
                    break;
                }
                else{
                    unset($args['category__in']);
                    unset($args['cat']);
                    unset($args['category_name']);
                }
            }
        }

        if (isset($args['tag_id']) && !empty($args['tag_id']) && isset($args['tag_slug__in'])) {
            $tag_slugs = $args['tag_slug__in'];

            foreach ($args['tax_query'] as $tax_query) {
                if (
                    is_array($tax_query) &&
                    isset($tax_query['taxonomy'], $tax_query['field'], $tax_query['terms'], $tax_query['operator']) &&
                    $tax_query['taxonomy'] === 'post_tag' &&
                    $tax_query['field'] === 'slug' &&
                    $tax_query['operator'] === 'IN' &&
                    $tax_query['terms'] == $tag_slugs
                ) {
                    
                    unset($args['tag__in']);
                    unset($args['tag_id']);
                    unset($args['tag_slug__in']);
                    unset($args['tag']);

                    break;
                }
                else{
                    unset($args['tag__in']);
                    unset($args['tag_id']);
                    unset($args['tag_slug__in']);
                    unset($args['tag']);
                }
            }
        }
    }

    // Pagination URL/query var for JS data-paginationpage (matches Archive Loop / REST: {post_type}_page).
    $daf_filter_ajax_paged_var = 'page';
    if ( ! empty( $args['post_type'] ) ) {
        $daf_pt_for_pagi = is_array( $args['post_type'] ) ? reset( $args['post_type'] ) : $args['post_type'];
        if ( is_string( $daf_pt_for_pagi ) && $daf_pt_for_pagi !== '' ) {
            $daf_filter_ajax_paged_var = sanitize_key( $daf_pt_for_pagi ) . '_page';
        }
    }

    query_posts( $args ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- Legacy; TODO: refactor to WP_Query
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
        if (isset($_POST['show_rating'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            $show_rating = sanitize_text_field($_POST['show_rating']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        }

        if (isset($_POST['show_price'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            $show_price = sanitize_text_field($_POST['show_price']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        }

        if (isset($_POST['show_excerpt'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            $show_excerpt = sanitize_text_field($_POST['show_excerpt']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        }

        if (isset($_POST['show_add_to_cart'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            $show_add_to_cart = sanitize_text_field($_POST['show_add_to_cart']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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
                add_action('woocommerce_after_shop_loop_item', 'woocommerce_template_single_excerpt', 8);
            }
        }
        if(isset($show_add_to_cart)){
            if ($show_add_to_cart == 'on') {
                add_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 9);
            }
        }

        if ($show_featured_image == 'off') {
            remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
        }
        else{
            add_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
        }

        // if db_filter_loop_code exists, else use de_mach_archive_loop_code class
        if (class_exists('db_filter_loop_code')) {
            add_action( 'woocommerce_shop_loop_item_title', 'product_details_wrapper_start', 0 );
            add_action( 'woocommerce_after_shop_loop_item', 'product_details_wrapper_end', 10 );

            add_action( 'woocommerce_before_shop_loop_item_title', 'product_image_wrapper_start', 0 );
            add_action( 'woocommerce_before_shop_loop_item_title', 'product_image_wrapper_end', 20 );
        }
    }

    $show_sorting_menu = isset($_POST['show_sort']) ? sanitize_text_field($_POST['show_sort']) : 'off'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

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
    if (in_array('product', $args['post_type']) || in_array('product_variation', $args['post_type'])) {
        ob_start();
        do_action('woocommerce_before_shop_loop');
        $before_shop_loop = ob_get_contents();
        ob_end_clean();
    } else {
        $position_class = '';
        ob_start();
        if ( ( in_array('product', $args['post_type']) || in_array('product_variation', $args['post_type'] ) ) && $pagination_type == 'woocommerce' ) {
        do_action('woocommerce_before_shop_loop');   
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
            } elseif (!empty($_POST['orderby_param'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
                $param = strtolower(sanitize_text_field($_POST['orderby_param'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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
        if ( $loadmore == 'pagination' && ( $pagination_position == 'top' || $pagination_position == 'both' ) ) {
            $page_links = paginate_links(array('type' => 'array'));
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
            <div class="divi-filter-pagination" style="margin-bottom: 20px;" data-paginationpage="<?php echo esc_attr( $daf_filter_ajax_paged_var ); ?>"><?php echo wp_kses_post($pagination_str); ?></div>
        <?php
        }
        if ( $resultcount == 'on' && $countposition == 'top' ) {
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
        $before_shop_loop = ob_get_contents();
        ob_end_clean();
    }
    $filter_result = '';
    
    ob_start();


    if ( class_exists( 'woocommerce' ) && ( in_array( 'product', $args['post_type'] ) || in_array( 'product_variation', $args['post_type'] ) ) && $pagination_type == 'woocommerce' ) {
        if (have_posts()) {

            $mas_style = '';
            if ($gridstyle == 'masonry') {
                $mas_style = 'style="grid-auto-rows: 1px;"';
            }
            
            if (strpos($ul_classes, "products") === false) {
                $ul_classes = 'products ' . esc_attr($ul_classes);
            }

            echo '<ul class="' . esc_attr($ul_classes) . '" ' . esc_attr($mas_style) . '>';
            while (have_posts()) {
                the_post();
                global $product;

                $post_link = get_permalink(get_the_ID());
                $product_id = get_the_ID();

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
                                $product_classes = implode( " ", wc_get_product_class( '', $product_id ) );
                            }

                            echo '<li class="'.esc_attr($grid_class).' '. esc_attr( $product_classes ) . ' ">';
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

                        $product_content = apply_filters('the_content', get_post_field('post_content', wp_kses_post($layoutid)));
                        // $product_content = do_shortcode( get_post_field('post_content', wp_kses_post($layoutid) ) );

                        $product_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $product_content);
                        $product_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $product_content);

                        echo divi_ajax_filter_esc_previously($product_content); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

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
                if(isset($show_add_to_cart)){
                    if ($show_add_to_cart == 'on') {
                        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 9);
                    }
                }
                if ($show_featured_image == 'off') {
                    remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
                }
                else{
                    add_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
                }
                // if db_filter_loop_code exists, else use de_mach_archive_loop_code class
                if (class_exists('db_filter_loop_code')) {
                    remove_action( 'woocommerce_shop_loop_item_title', 'product_details_wrapper_start', 0 );
                    remove_action( 'woocommerce_after_shop_loop_item', 'product_details_wrapper_end', 10 );
                    remove_action( 'woocommerce_before_shop_loop_item_title', 'product_image_wrapper_start', 0 );
                    remove_action( 'woocommerce_before_shop_loop_item_title', 'product_image_wrapper_end', 20 );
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
                $noresult_content = apply_filters('the_content', get_post_field('post_content', wp_kses_post($noresults)));
                $noresult_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $noresult_content);
                $noresult_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $noresult_content);

                echo divi_ajax_filter_esc_previously($noresult_content); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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

                if ($has_map == 'on' && $dmach_map_acf !== "none" && in_array($dmach_post_type, $posttype) && $map_all_posts == 'on') {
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
                            $map_infoview_content = apply_filters( 'the_content', $marker_layout_content );
                        }

                        $map_infoview_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                        $map_infoview_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);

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

                if ( isset( $_POST['groupping_taxonomy'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
                    $groupping_taxonomy = sanitize_text_field($_POST['groupping_taxonomy']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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

                if ($gridstyle == "masonry") {
?>
            <div class="grid-item dmach-grid-item <?php echo esc_attr($terms_string) ?> post_id_<?php echo esc_html($post_id) ?>" data-id="<?php echo esc_attr($post_id);?>" data-posttype="<?php echo esc_attr($current_post_type);?>">
                <div class="grid-item-cont">
<?php
                } else {
?>
            <div class="grid-col dmach-grid-item <?php echo esc_attr($terms_string) ?> post_id_<?php echo esc_html($post_id) ?>" data-id="<?php echo esc_attr($post_id);?>" data-posttype="<?php echo esc_attr($current_post_type);?>">
                <div class="grid-item-cont">
<?php
                }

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

                    $post_content = apply_filters('the_content', get_post_field('post_content', $layoutid));
                    // $post_content = do_shortcode( get_post_field('post_content', $layoutid));
    
                    $post_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $post_content);
                    $post_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $post_content);
    
                    echo wp_kses_post($post_content);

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

                if ($link_whole_gird == "on") {
?>
                    </div>
<?php
                }
?>
            </div>
        </div>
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
                $content = do_shortcode('[et_pb_row global_module="' . $noresults . '"][/et_pb_row]');

                $content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}_${2}_tb_body', $content);
                $content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}_${2}${3}', $content);

                echo divi_ajax_filter_esc_previously($content); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>
            </div>
<?php
            }
            $filter_result = 'no-results-layout';
        }
    }
    $posts = ob_get_contents();
    ob_end_clean();

    $after_shop_loop = '';
    if ( class_exists( 'woocommerce' ) && in_array( 'product', $args['post_type'] ) && $pagination_type == 'woocommerce' ){
        ob_start();

        if ($loadmore == 'pagination' || ( $resultcount == 'on' && $countposition == 'bottom' ) ) {
            if ($pagination_type == 'divi-machine') {
                $page_links = paginate_links(array('type' => 'array'));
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
                <div class="divi-filter-pagination" style="margin-bottom: 20px;" data-paginationpage="<?php echo esc_attr( $daf_filter_ajax_paged_var ); ?>"><?php echo wp_kses_post($pagination_str); ?></div>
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
        var et_animation_data = <?php echo divi_ajax_filter_esc_previously($animation_data_json); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
            <?php
        endif;

        if ($link_options_data):
?>
        var et_link_options_data_ajax = <?php echo divi_ajax_filter_esc_previously($link_options_data_json); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;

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
                } else if (isset($current_page) && $wp_query->max_num_pages == $current_page) {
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
            $page_links = paginate_links(array('type' => 'array'));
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
            <div class="divi-filter-pagination <?php echo esc_attr($position_class); ?>" data-paginationpage="<?php echo esc_attr( $daf_filter_ajax_paged_var ); ?>"><?php echo wp_kses_post($pagination_str); ?></div>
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
        var et_animation_data = <?php echo divi_ajax_filter_esc_previously($animation_data_json); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
            <?php
        endif;

        if ($link_options_data):
?>
        var et_link_options_data_ajax = <?php echo divi_ajax_filter_esc_previously($link_options_data_json); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;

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

    if ( $loadmore != 'pagination' ) {
        add_action('woocommerce_after_shop_loop', 'woocommerce_pagination', 10);
    }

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
            </style>', divi_ajax_filter_esc_previously($cleaned_styles)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    $css_output = ob_get_contents();

    ob_end_clean();

    ///////////////////////////////////////////////////////////////////
    // FILTERS
    //////////////////////////////////////////////////////////////////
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

    $wp_archive_query = null;

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $return, $daf_cache_expiry);
    }

    wp_send_json($return);
    wp_die();
}

add_action('wp_ajax_divi_filter_ajax_handler', 'divi_filter_ajax_handler');
add_action('wp_ajax_nopriv_divi_filter_ajax_handler', 'divi_filter_ajax_handler');
