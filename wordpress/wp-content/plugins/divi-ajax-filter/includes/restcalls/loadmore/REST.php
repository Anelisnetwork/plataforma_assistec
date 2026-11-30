<?php 
// use DEAF\Modules\ArchiveLoop\Renderer;
// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

add_action( 'rest_api_init', function () {
    register_rest_route( 'divi-ajax-filter/v1', '/loadmore', array(
        'methods' => 'POST',
        'callback' => 'divi_loadmore_rest_callback',
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public endpoint for frontend load more functionality, requires rate limiting in production
        'permission_callback' => '__return_true'
    ) );
} );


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

function divi_loadmore_rest_callback( WP_REST_Request $request ) {

    global $wp_query, $wp_archive_query, $address_filter_var, $price_filter_var;

    // Generate a unique cache key based on query parameters
    if ( ( null !== $request->get_param( 'query' ) ) && ( null !== $request->get_param( 'page' ) ) )  {
        $query = ( null !== $request->get_param( 'query' ) ) ? sanitize_text_field( wp_unslash( $request->get_param( 'query' ) ) ) : '';
        $page = ( null !== $request->get_param( 'page' ) ) ? absint( $request->get_param( 'page' ) ) : 1;  // Ensure page is an integer
    
        $cache_data = json_decode( $query );
        if ( is_object( $cache_data ) ) {
            $cache_data->paged = $page;
        }
        $cache_key = 'daf_cache_key_filter_loadmore_ajax_' . md5( json_encode( $cache_data ) );
        $daf_cache_setting = get_option( 'daf_cache_settings', false );
        $daf_cache = isset( $daf_cache_setting['daf_cache'] ) ? $daf_cache_setting['daf_cache'] : 'true';
    
        if($daf_cache === 'on' || $daf_cache === 'true'){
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

    $divi_machine_options = maybe_unserialize(get_option('divi-machine_options'));

    ob_start();

    // prepare our arguments for the query
    if (null !== $request->get_param( 'query' )) {
        $args = json_decode(stripslashes(html_entity_decode($request->get_param('query'))), true);  // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotSanitized -- Special charaters are allowed
    }

    if (isset($args['offset']) && $args['offset'] == 0) {
        unset($args['offset']);
    }
    ( null !== $request->get_param( 'page' ) ) ? $args['paged'] = $page_ind = sanitize_text_field($request->get_param('page')) + 1 : '';
    $args['post_status'] = 'publish';
    $layoutid = !empty($request->get_param('layoutid')) ? sanitize_text_field($request->get_param('layoutid')) : '';
    $posttype = !empty($request->get_param('posttype')) ? sanitize_text_field($request->get_param('posttype')) : '';
    
    // FIRST PRIORITY: Ensure post_type is set from posttype parameter (from data-posttype attribute)
    // This should override what's in the query args, as data-posttype is the highest priority source
    if (!empty($posttype)) {
        $args['post_type'] = $posttype;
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
    $countposition = !empty($request->get_param('countposition')) ? sanitize_text_field($request->get_param('countposition')) : 'left';

    
    $shortcode_name = !empty($request->get_param('shortcode_name')) ? sanitize_text_field($request->get_param('shortcode_name')) : '[de_loop_template_shortcode]';
    
    $loadmoretext = !empty($request->get_param('loadmoretext')) ? sanitize_text_field($request->get_param('loadmoretext')) : '';
    $loadmoretextloading = !empty($request->get_param('loadmoretextloading')) ? sanitize_text_field($request->get_param('loadmoretextloading')) : '';
    $loadmore_icon = !empty($request->get_param('loadmore_icon')) ? sanitize_text_field($request->get_param('loadmore_icon')) : '';
    $is_loadmore = !empty($request->get_param('is_loadmore')) ? sanitize_text_field($request->get_param('is_loadmore')) : '';
    $has_map = !empty($request->get_param('has_map')) ? sanitize_text_field($request->get_param('has_map')) : '';
    $map_all_posts = !empty($request->get_param('map_all_posts')) ? sanitize_text_field($request->get_param('map_all_posts')) : 'off';
    $map_selector = !empty($request->get_param('map_selector')) ? sanitize_text_field($request->get_param('map_selector')) : '';
    $marker_layout = !empty($request->get_param('marker_layout')) ? sanitize_text_field($request->get_param('marker_layout')) : '';
    
    $result_count_single_text = !empty($request->get_param('result_count_single_text')) ? sanitize_text_field($request->get_param('result_count_single_text')) : 'Showing the only result';
    $result_count_all_text = !empty($request->get_param('result_count_all_text')) ? sanitize_text_field($request->get_param('result_count_all_text')) : 'Showing all %d results';
    $result_count_pagination_text = !empty($request->get_param('result_count_pagination_text')) ? sanitize_text_field($request->get_param('result_count_pagination_text')) : 'Showing %d-%d of %d results';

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


    $groupping_taxonomy = ( null !== $request->get_param( 'groupping_taxonomy' ) ) ? sanitize_text_field( $request->get_param( 'groupping_taxonomy' ) ):'';
    $last_grouping_term_id = ( null !== $request->get_param( 'last_grouping_term_id' ) )?sanitize_text_field( $request->get_param( 'last_grouping_term_id' ) ):'';
    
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

    // it is always better to use WP_Query but not here
    if ( function_exists( 'WC' ) && WC() instanceof \WooCommerce && ( in_array('product', $posttype ) || in_array( 'product_variation', $posttype ) ) ){
        if ( in_array($sortorder, array("date", "relevance", "ID", "menu_order", "name", "modified", "title", "popularity", "rating", "price", "product_price") ) ){
            if ($sortorder == 'product_price') {
                $sortorder = 'price';
                $args['meta_key'] = '_price';
                $args['orderby'] = 'meta_value_num'; // Sort by numeric meta value (price)
                $args['order'] = $sortasc; // ASC or DESC
            } else {
                // Handle other sorting options
                $order_by = WC()->query->get_catalog_ordering_args($args['orderby'], $args['order']);
                $args = array_merge($args, $order_by);
            }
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
        $args['groupping_taxonomy'] = $groupping_taxonomy;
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

    query_posts($args); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- Legacy; TODO: refactor to WP_Query

    // Inform the builder if the current query are posts (Divi Dynamic Data to show in the loop layout)
    $wp_query->et_pb_blog_query = true;

    $wp_query->is_tax = false;

    if (!isset($wp_archive_query)) {
        $wp_archive_query = $wp_query;
    }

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
            $current_g_taxonomy = $last_grouping_term_id;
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
                            $marker_post_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_)([a-z_]+)_(\d+)/', '.et_pb_df_ml_${1}_${2}', $marker_post_styles);
                            $map_infoview_content .= '<style type="text/css">' . $marker_post_styles . '</style>';
                        }
                    }

                    // Use negative lookahead to skip already-transformed classes
                    $map_infoview_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $map_infoview_content);
                    $map_infoview_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $map_infoview_content);

                    $map_array[count($map_array) - 1]['infoview'] = $map_infoview_content;
                    $map_array[count($map_array) - 1]['title'] = get_the_title();
                }                    
            }

            if ( $groupping_taxonomy != '' ) {
                $post_id = get_the_ID();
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
                    $product_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}' . $page_ind . '_${2}_tb_body', $product_content);
                    $product_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}' . $page_ind . '_${2}${3}', $product_content);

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

                if ($link_whole_gird == "on") {
                    $post_link = get_permalink(get_the_ID());
                    if ($link_wholegrid_external == "on") {
                        $acf_get = get_field_object($link_wholegrid_external_acf);
                        $post_link = $acf_get['value'];
                    }
                    ?>
                <div class="bc-link-whole-grid-card" data-link-url="<?php echo esc_attr($post_link) ?>">
                <?php
                }
                if ($cat_loop_style == 'custom_loop_layout' || $cat_loop_style == 'off') {
                    daf_rest_bootstrap_divi_builder();
                    $post_content = daf_rest_render_divi_layout($layoutid, get_the_ID());

                    // Use negative lookahead to skip already-transformed classes
                    $post_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}' . $page_ind . '_${2}_tb_body', $post_content);
                    $post_content = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}' . $page_ind . '_${2}${3}', $post_content);

                    echo wp_kses_post($post_content); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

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
                        // Use negative lookahead to skip already-transformed classes
                        $post_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_)([a-z_]+)_(\d+)/', '.et_pb_df_ajax_filter_${1}_${2}', $post_styles);

                        echo sprintf(
                            '<style type="text/css">%s</style>',
                            $post_styles
                        );
                    }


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
        <?php }
        endwhile;
        $current_in_archive_loop = '';
    endif;

    $posts = ob_get_contents();
    ob_end_clean();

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

    if (isset($page_ind) && $wp_query->max_num_pages > $page_ind && $is_loadmore == 'on') {
        ?>
        <div class="dmach-loadmore et_pb_button <?php echo esc_attr($position_class); ?>" data-btntext="<?php echo esc_attr($loadmoretext) ?>" data-btntext_loading="<?php echo esc_attr($loadmoretextloading) ?>" tabindex="0" data-icon="<?php echo esc_attr($loadmore_icon) ?>"><?php echo esc_html($loadmoretext) ?></div>
        <?php
    }

    $after_post = ob_get_contents();
    ob_end_clean();

    ob_start();
    if ($resultcount == "on") {
        if (class_exists('woocommerce') && (in_array('product', $posttype) || in_array('product_variation', $posttype))) {
            $count = $wp_query->found_posts;
            /* translators: 1: First result number, 2: Last result number, 3: Total results. */
            $text = _n(
                'Showing %1$d–%2$d of %3$d result',
                'Showing %1$d–%2$d of %3$d results',
                $count,
                'divi-ajax-filter'
            );
            printf(
                esc_html( $text ),
                1,
                esc_html( ($page_ind - 1) * $postnumber + $wp_query->post_count ),
                esc_html( $count )
            );
            
        } else if ( $countposition == 'top' || $countposition == 'bottom' ) {
            $position_class = 'result_count_' . $countposition;
            if (isset($page_ind) && $wp_query->max_num_pages == $page_ind) {
                printf(esc_html($result_count_all_text) , esc_attr($wp_query->found_posts));
            } else {
                printf(esc_html($result_count_pagination_text) , "1" , esc_attr(($page_ind - 1) * $postnumber + $wp_query->post_count) , esc_attr($wp_query->found_posts));
            }
        }
    }

    $bc_result_count = ob_get_contents();
    ob_end_clean();

    ob_start();
    $internal_style = false;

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
        ?>
    <div class="df-loadmore-inner-styles">
        <?php
        $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l .et_pb_section ", "", $internal_style);
        $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l ", "", $cleaned_styles);
        $cleaned_styles = str_replace("body.woocommerce.et-db #et-boc .et-l ", "", $cleaned_styles);
        $cleaned_styles = str_replace("body #page-container .et_pb_section ", "", $cleaned_styles);
        $cleaned_styles = str_replace(".et-db #et-boc .et-l .et_pb_section ", "", $cleaned_styles);
        $cleaned_styles = str_replace(".et-db #et-boc .et-l ", "", $cleaned_styles);
        $temp_styles = $cleaned_styles;
        // Use negative lookahead to skip already-transformed classes (df_ml_ or df_ajax_filter_)
        $temp_styles = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}' . $page_ind . '_${2}_tb_body', $temp_styles);
        $temp_styles = preg_replace('/et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ajax_filter_${1}' . $page_ind . '_${2}${3}', $temp_styles);
        $temp_styles = preg_replace('/et_pb_de_mach_(?!df_ajax_filter_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_de_mach_df_ajax_filter_${1}' . $page_ind . '_${2}${3}', $temp_styles);
        $cleaned_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}' . $page_ind . '_${2}_tb_body', $cleaned_styles);
        $cleaned_styles = preg_replace('/\.et_pb_(?!df_ml_|df_ajax_filter_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}' . $page_ind . '_${2}${3}', $cleaned_styles);
        $cleaned_styles = preg_replace('/\.et_pb_de_mach_(?!df_ajax_filter_)([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_de_mach_df_ajax_filter_${1}' . $page_ind . '_${2}${3}', $cleaned_styles);
        $cleaned_styles = $temp_styles . ' ' . $cleaned_styles;

        printf('<style type="text/css" class="dmach_ajax_inner_styles">
      %1$s
    </style>', divi_ajax_filter_esc_previously($cleaned_styles)); // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
    ?>
    </div>
    <?php
    }

    $css_output = ob_get_contents();
    ob_end_clean();

    $return = array(
        'posts' => $posts,
        'after_post' => $after_post,
        'css_output' => $css_output
    );

    if ($has_map == 'on' && $dmach_map_acf !== "none" && in_array($dmach_post_type, $posttype)) {
        if (empty($map_array)) {
            $map_array = array();
        }
        $return['map_data'] = $map_array;
    }

    if ($bc_result_count != '') {
        $return['bc_result_count'] = $bc_result_count;
    }

    $wp_archive_query = null;

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $return, $daf_cache_expiry);
    }

    wp_send_json($return);

    die;
}
