<?php 

namespace DEAF\Modules\ArchiveLoop;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}


use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Text\TextClassnames;
use ET\Builder\FrontEnd\Module\Style;

use WP_Query;

class Renderer {

    private static $module_used = false;
    private static $module_post_type = null;
    private static $loop_templates_explicit = false;

    /**
     * Register/translate an Archive Loop (Divi 5) user-visible string for WPML String Translation.
     *
     * @param string          $value    Raw string from attributes or default.
     * @param int|string|null $post_id  Post ID for stable keys, or null when not on a singular post.
     * @param string          $block_id Divi block instance id (unique per module).
     * @param string          ...$path  Key segments (e.g. 'noResults', 'text').
     * @return string
     */
    private static function wpml_string_archive_loop( $value, $post_id, $block_id, ...$path ) {
        if ( ! is_string( $value ) || '' === trim( $value ) ) {
            return $value;
        }
        $post_for_name = ( null !== $post_id && '' !== $post_id && is_numeric( $post_id ) && (int) $post_id > 0 )
            ? (int) $post_id
            : null;
        $name = \DE_DAF_WPML_String_Keys::name( 'ArchiveLoop', $post_for_name, $block_id, ...$path );
        return de_daf_wpml_register_and_translate( 'Divi Machine - Archive Loop', $name, $value );
    }

    public static function init() {

        add_filter( 'body_class', [ __CLASS__, 'add_woocommerce_body_class' ], 999 );
        add_filter( 'woocommerce_catalog_orderby', [ __CLASS__,'divi_filter_loop_woocommerce_catalog_orderby'], 99 );
        add_action( 'template_redirect', [ __CLASS__, 'divi_filter_restore_get_params' ] );
        add_action( 'template_redirect', [ __CLASS__, 'check_module_post_type' ], 5 );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'divi_machine_loop_enqueue_styles' ] );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'divi_machine_loop_enqueue_scripts' ] );
        add_action( 'wp_footer', [ __CLASS__, 'enqueue_archive_loop_scripts' ], 5 );

    }

    public static function enqueue_archive_loop_scripts() {
        if ( ! self::$module_used ) {
            return;
        }

        wp_enqueue_script('divi-filter-cookie-js');
        wp_enqueue_script('divi-filter-js');
        wp_enqueue_script('divi-filter-loadmore-js');
    }

    /**
     * Output data-* attributes on the loop grid. Map-related keys are always emitted (even empty) so
     * divi-filter.js matches Divi 4: .attr() returns "" instead of undefined for map/cluster settings.
     */
    private static function echo_loop_grid_data_attributes( array $data_attributes ) {
        $always_emit = [
            'has-map',
            'map-selector',
            'map-center-post',
            'hide-marker-label',
            'map-cluster',
            'map-all-posts',
            'map-marker-layout',
        ];
        foreach ( $data_attributes as $key => $value ) {
            $force   = in_array( $key, $always_emit, true );
            $is_zero = ( $value === '0' || $value === 0 );
            if ( $force || ! empty( $value ) || $is_zero ) {
                $scalar = is_scalar( $value ) ? (string) $value : '';
                echo 'data-' . esc_attr( $key ) . '="' . esc_attr( $scalar ) . '" ';
            }
        }
    }

    public static function divi_machine_loop_enqueue_styles() {

        wp_register_style( 'dmach-image-background', DE_DF_PLUGIN_URL . 'css/loop-templates/image-background.min.css', array(), DE_DF_VERSION );
        wp_register_style( 'de-product-default', DE_DF_PLUGIN_URL . 'css/loop-templates/product-default.min.css', array(), DE_DF_VERSION );
        wp_register_style( 'daf-minimal-list', DE_DF_PLUGIN_URL . 'css/loop-templates/minimal-list.min.css', array(), DE_DF_VERSION );

    }

    /**
     * Mark that Ajax Filter frontend scripts (divi-filter.js, etc.) must load.
     * Used when Filter Posts appears without Archive Loop, or when layout is not visible in post_content scan.
     */
    public static function mark_frontend_assets_required() {
        self::$module_used = true;
    }

    public static function divi_machine_loop_enqueue_scripts() {

        $ajax_nonce = wp_create_nonce('filter_object');
        $rest_nonce = wp_create_nonce('wp_rest');
        wp_register_script( 'divi-filter-loadmore-js', DE_DF_PLUGIN_URL . 'js/divi-filter-loadmore.min.js', array( 'jquery' ), DE_DF_VERSION );
        wp_localize_script( 'divi-filter-loadmore-js', 'loadmore_ajax_object',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'restUrl' => esc_url_raw( rest_url('divi-ajax-filter/v1/') ),
                'security' => $ajax_nonce,
                'rest_nonce' => $rest_nonce,
                'wholesale_role' => function_exists( 'daf_get_current_user_wholesale_role_slug' ) ? daf_get_current_user_wholesale_role_slug() : '',
            )
        );

        $ajax_pagination = true;
        if (defined('DE_DB_WOO_VERSION')) {
            $bodycommerce_new_settings = get_option( 'bodycommerce_new_settings' );
            if ( $bodycommerce_new_settings == 'yes') {
                $mydata = get_option('divi-bodycommerce_options');
            }else{
                $mydata = get_option('divi-bodyshop-woo_options');
            }
            $mydata = maybe_unserialize($mydata);

            if (isset($mydata['disable_ajax_pagination']) && $mydata['disable_ajax_pagination'] == '1') {
                $ajax_pagination = false;
            }
            wp_register_script('divi-filter-js', DE_DF_PLUGIN_URL . 'js/divi-filter.min.js', array(
                'jquery'
            ), DE_DB_WOO_VERSION);
            wp_register_script('divi-filter-masonry-js', DE_DF_PLUGIN_URL . 'js/masonry.min.js', array(
                'jquery'
            ), DE_DB_WOO_VERSION);
            wp_register_script('markerclusterer-js', DE_DF_PLUGIN_URL . 'js/markerclusterer.min.js', array(
                'jquery'
            ), DE_DB_WOO_VERSION);

        }
        else {
            wp_register_script('divi-filter-js', DE_DF_PLUGIN_URL . 'js/divi-filter.min.js', array(
                'jquery'
            ), DE_DF_VERSION);
            wp_register_script('divi-filter-masonry-js', DE_DF_PLUGIN_URL . 'js/masonry.min.js', array(
                'jquery'
            ), DE_DF_VERSION);
            wp_register_script('markerclusterer-js', DE_DF_PLUGIN_URL . 'js/markerclusterer.min.js', array(
                'jquery'
            ), DE_DF_VERSION);
            wp_register_script('divi-filter-cookie-js', DE_DF_PLUGIN_URL . 'js/js-cookie.min.js', array(
                'jquery'
            ), DE_DF_VERSION);
            
        }

        wp_localize_script('divi-filter-js', 'filter_ajax_object', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'ajax_pagination' => $ajax_pagination,
            'restUrl' => esc_url_raw( rest_url('divi-ajax-filter/v1/') ),
            'security' => $ajax_nonce,
            'rest_nonce' => $rest_nonce,
            'wholesale_role' => function_exists( 'daf_get_current_user_wholesale_role_slug' ) ? daf_get_current_user_wholesale_role_slug() : '',
        ));
        
        wp_localize_script('divi-filter-js', 'd5_filter_ajax_object', array( 
            'de_df_plugin_url' => DE_DF_PLUGIN_URL,
            'restUrl' => esc_url_raw( rest_url('divi-ajax-filter/v1/') ),
            'nonce' => $rest_nonce,
            'isWooActive' => class_exists('WooCommerce'),
            'isMachine' => defined('DE_DMACH_VERSION'),
            'isAcfActive'      => class_exists('ACF') || class_exists('acf'),
            'wholesale_role' => function_exists( 'daf_get_current_user_wholesale_role_slug' ) ? daf_get_current_user_wholesale_role_slug() : '',
        ));

        wp_localize_script('markerclusterer-js', 'clusterer_obj', array(
            'imgPath' => DE_DF_PLUGIN_URL . 'images/markerClusterer/m'
        ));

    }


    public static function divi_filter_restore_get_params() {
        global $divi_filter_removed_param;
        //if ( !empty( $_GET['filter'] ) && $_GET['filter'] == 'true' ){
        if ( !empty($divi_filter_removed_param) ) {
            foreach ($divi_filter_removed_param as $key => $value ) {
                $_GET[$key] = $value;
            }
        }
        //}

        $divi_filter_removed_param = array();
    }

    // Check for Archive Loop module and extract post type early
    public static function check_module_post_type() {
        // Reset flags for each request
        self::$loop_templates_explicit = false;

        if ( ! class_exists( 'woocommerce' ) ) {
            return;
        }

        // Check if we're on a WooCommerce page first (fastest check)
        if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_shop() || is_product_category() || is_product_tag() || is_product() ) ) {
            self::$module_post_type = 'product';
            self::$module_used = true;
            return;
        }

        // Check current post content for module
        global $post;
        if ( $post && ! empty( $post->post_content ) ) {
            $content = get_post_field( 'post_content', $post->ID );
            self::extract_post_type_from_content( $content );
        }
    }

    // Extract post type from module content
    private static function extract_post_type_from_content( $content ) {
        // Quick check: Look for Archive Loop module identifier
        $has_d5_module = strpos( $content, 'de-ajax-filter/archive-loop' ) !== false;
        $has_d4_module = strpos( $content, 'et_pb_db_filter_loop' ) !== false;
        $has_filter_d5 = strpos( $content, 'de-ajax-filter/filter-posts' ) !== false;
        $has_filter_d4 = strpos( $content, 'et_pb_de_mach_filter_posts' ) !== false;

        // Filter Posts uses the same frontend bundle as Archive Loop and may sit on a page without a loop module.
        if ( ! $has_d5_module && ! $has_d4_module && ( $has_filter_d5 || $has_filter_d4 ) ) {
            self::$module_used = true;
            return;
        }

        if ( ! $has_d5_module && ! $has_d4_module ) {
            return;
        }

        // Check if loopTemplates was explicitly set in the content (not using default)
        // If loopTemplates is in the serialized content, user explicitly chose a template
        if ( $has_d5_module && strpos( $content, '"loopTemplates"' ) !== false ) {
            self::$loop_templates_explicit = true;
        }

        $found_module = false;
        $has_auto_detect = false;

        // Find all "type":{"desktop":{"value":[...]}} arrays
        if ( preg_match_all( '/"type"\s*:\s*\{\s*"desktop"\s*:\s*\{\s*"value"\s*:\s*\[([^\]]+)\]/', $content, $matches ) ) {
            foreach ( $matches[1] as $type_match ) {
                $found_module = true;
                $post_types_raw = json_decode('[' . $type_match . ']', true);
                if (is_array($post_types_raw) && !empty($post_types_raw)) {
                    // Check if auto-detect is present
                    foreach ($post_types_raw as $pt) {
                        $pt = trim($pt, "\"' ");
                        if ($pt === 'auto-detect' || empty($pt)) {
                            $has_auto_detect = true;
                        }
                    }
                    
                    $post_types = array_filter($post_types_raw, function($pt) {
                        $pt = trim($pt, "\"' ");
                        return !empty($pt) && $pt !== 'auto-detect' && mb_strlen($pt) > 1;
                    });
                    
                    if (!empty($post_types)) {
                        $post_type_choose = implode('-', array_values($post_types));
                        self::$module_post_type = $post_type_choose;
                        self::$module_used = true;
                        return;
                    }
                }
            }
        }

        if ( $found_module && $has_auto_detect && class_exists( 'WooCommerce' ) ) {
            self::$module_post_type = 'product';
            self::$module_used = true;
            return;
        } elseif ( $found_module && $has_auto_detect ) {
            self::$module_post_type = 'post';
            self::$module_used = true;
            return;
        }

        // Fallback: Check for "productType" or legacy "postType"
        if ( preg_match( '/"productType"\s*:\s*"([^"]+)"/', $content, $matches ) ) {
            self::$module_post_type = $matches[1];
            self::$module_used = true;
            return;
        }
        if ( preg_match( '/"postType"\s*:\s*"([^"]+)"/', $content, $matches ) ) {
            self::$module_post_type = $matches[1];
            self::$module_used = true;
            return;
        }

        // FALLBACK: If D5 module is found but no explicit post type in content,
        // this means the post type matches the module.json default (which is 'product').
        // Divi 5 doesn't serialize attributes that match defaults, so we need to
        // assume the default post type when the module is present but no type is found.
        if ( $has_d5_module && ! self::$module_used && class_exists( 'WooCommerce' ) ) {
            self::$module_post_type = 'product';
            self::$module_used = true;
            return;
        }
    }

    // Added Sort by Relevance to sort by filter
    public static function divi_filter_loop_woocommerce_catalog_orderby( $sortby ) {
        $sortby = array_merge( array( 'relevance' => __( 'Relevance', 'woocommerce' ) ), $sortby );
        unset( $sortby['menu_order'] );
        return $sortby;
    }

    // Add woocommerce class to the body when the module is used with products
    public static function add_woocommerce_body_class( $classes ) {
        if ( ! class_exists( 'woocommerce' ) || ! self::$module_used ) {
            return $classes;
        }

        // Use stored post type from early check (most reliable)
        $post_type = self::$module_post_type;
        
        // Fallback: Check query if post type not stored yet
        if ( ! $post_type ) {
            global $wp_query;
            $post_type = $wp_query->query_vars['post_type'] ?? $wp_query->get( 'post_type' ) ?? get_query_var( 'post_type' );
        }
        
        // Check if post type contains product
        if ( $post_type ) {
            $is_product = false;
            
            if ( is_string( $post_type ) ) {
                $is_product = ( $post_type === 'product' || $post_type === 'product_variation' || strpos( $post_type, 'product' ) !== false );
            } elseif ( is_array( $post_type ) ) {
                $is_product = ( in_array( 'product', $post_type ) || in_array( 'product_variation', $post_type ) );
            }
            
            if ( $is_product ) {
                $classes[] = 'woocommerce';
            }
        }
        
        return $classes;
    }

    public static function sort_post_types( $post_types ) {
        $post_type_orders = get_option( 'post_type_orders', array() );
        foreach ( $post_types as $post_name => $post_label ) {
            if ( !in_array( $post_name, $post_type_orders ) ) {
                $post_type_orders[] = $post_name;
            }
        }

        update_option( 'post_type_orders', $post_type_orders );

        $flipped_array = array_flip( $post_type_orders );

        $flipped_post_types = array_flip( $post_types );

        uasort( $flipped_post_types, function( $a, $b ) use ($flipped_array){
            return $flipped_array[$a] <=> $flipped_array[$b];
        });

        return array_flip( $flipped_post_types );
    }
    public static function change_columns_number($c) {
        $columns_count = 3;
        return $columns_count;
    }
    public static function product_image_wrapper_start() {
        echo "<div class='de_db_product_image'>";
    }
    public static function product_image_wrapper_end() {
        echo "</div>";
    }

    /**
     * Export template JSON from current module settings
     * Called via ?daf_export_template=design (or 'query')
     */
    private static function export_template_json( $attrs, $template_type ) {
        $filtered_attrs = array();
        
        $excluded_groups = array( 'builderVersion', 'module', 'default', 'type', 'selector', 'styleProps' );
        
        foreach ( $attrs as $group => $value ) {
            if ( ! in_array( $group, $excluded_groups ) && is_array( $value ) ) {
                $filtered_attrs[ $group ] = $value;
            }
        }
        
    }

    public static function render_callback($attrs, $content, $block, $elements) {

        self::$module_used = true;

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only template export for admin users only, no state changes
        if ( isset( $_GET['daf_export_template'] ) && current_user_can( 'manage_options' ) ) {
            $template_type = sanitize_text_field( wp_unslash( $_GET['daf_export_template'] ) );
            self::export_template_json( $attrs, $template_type );
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
            return '<div class="daf-template-exported">Template exported to browser console. Check console for details.</div>';
        }

        /*******************************************
        *
        * Start of rendering the module html output
        *
        *******************************************/

        /* Get all the variables we need */

        $start_time = microtime( true );

        global $address_filter_var,
                $divi_filter_removed_param, 
                $de_loop_variable, 
                $wp_archive_query, 
                $current_in_archive_loop, 
                $wp_query, 
                $wpdb, 
                $post, 
                $woocommerce;

        $is_woocommerce_active = class_exists( 'WooCommerce' );
        // Snapshot the original main-query context as early as possible.
        // Shared query builders can mutate $wp_query flags before the loop query is created.
        $original_wp_query = $wp_query;
        $original_post = $post;
        $block_id          = isset( $block->parsed_block['id'] ) ? (string) $block->parsed_block['id'] : '';
        $post_id_for_wpml = ( is_object( $post ) && ! empty( $post->ID ) ) ? (int) $post->ID : null;
        $original_queried_object = get_queried_object();
        $original_queried_object_id = get_queried_object_id();
        $original_wp_query_vars = ( $wp_query instanceof WP_Query && isset( $wp_query->query_vars ) ) ? $wp_query->query_vars : [];
        $original_wp_query_query = ( $wp_query instanceof WP_Query && isset( $wp_query->query ) ) ? $wp_query->query : [];
        $original_wp_query_request = ( $wp_query instanceof WP_Query && isset( $wp_query->request ) ) ? $wp_query->request : '';
        $original_wp_query_et_pb_blog_query_exists = ( $wp_query instanceof WP_Query && property_exists( $wp_query, 'et_pb_blog_query' ) );
        $original_wp_query_et_pb_blog_query = $original_wp_query_et_pb_blog_query_exists ? $wp_query->et_pb_blog_query : null;
        $original_query_flags = [
            'is_archive'           => is_archive(),
            'is_tax'               => is_tax(),
            'is_category'          => is_category(),
            'is_tag'               => is_tag(),
            'is_post_type_archive' => is_post_type_archive(),
            'is_search'            => is_search(),
            'is_home'              => is_home(),
            'is_page'              => is_page(),
            'is_single'            => is_single(),
            'is_singular'          => is_singular(),
        ];

        $map_array = array();
        if (!isset($curernt_custom_cat)) {
            $curernt_custom_cat = "";
        }

        if (!isset($curernt_custom_cat_terms)) {
            $curernt_custom_cat_terms = "";
        }

        $get_current_tax = get_query_var('taxonomy');
        $get_current_term = get_query_var( 'term' );

        $current_in_archive_loop = '';

        if ( !isset( $wp_archive_query) ) {
            $wp_archive_query = $wp_query;
        }

        $wp_query_var = $wp_query->query_vars;

        
                
        // Inform the builder if the current query are posts (Divi Dynamic Data to show in the loop layout)
        // $wp_query->et_pb_blog_query = true;

        if ( !empty($divi_filter_removed_param) ) {
            foreach ($divi_filter_removed_param as $key => $value ) {
              $_GET[$key] = $value;
            }
        }

        $is_search = is_search();
        $divi_filter_removed_param = array();
        $address_filter_var['is_filter'] = false;
        $de_loop_variable = array();

        $registered_post_types = et_get_registered_post_type_options( false, false );
        $registered_post_types = self::sort_post_types( $registered_post_types );
        $post_types = array_merge( array('auto-detect' => esc_html__('Auto Detect', 'divi-machine')), $registered_post_types);


        // Get the post settings
        $postSettings = $elements->module_attrs["post"]["advanced"];

        $has_saved_post_type_setting = isset( $attrs['post']['advanced']['type']['desktop'] ) && is_array( $attrs['post']['advanced']['type']['desktop'] ) && array_key_exists( 'value', $attrs['post']['advanced']['type']['desktop'] );
        $post_type = $postSettings["type"]["desktop"]["value"] ?? array( 'auto-detect' );
        if ( ! is_array( $post_type ) ) {
            $post_type = array( $post_type );
        }
        $post_type = array_values(
            array_filter(
                array_map(
                    static function( $pt ) {
                        return is_string( $pt ) ? trim( $pt ) : $pt;
                    },
                    $post_type
                ),
                static function( $pt ) {
                    return is_string( $pt ) ? mb_strlen( $pt ) > 0 : ! empty( $pt );
                }
            )
        );

        $is_auto_detect = empty( $post_type ) || ( 1 === count( $post_type ) && in_array( $post_type[0], array( '', 'auto-detect' ), true ) );

        if ( $is_woocommerce_active ) {
            // Only auto-switch to products for untouched/new modules.
            // Keep explicitly saved post type values (including auto-detect) unchanged.
            if ( $is_auto_detect && ! $has_saved_post_type_setting ) {
                $post_type = array( 'product' );
            }
        } else {
            if ( empty( $post_type ) || ( 1 === count( $post_type ) && 'product' === $post_type[0] ) ) {
                $post_type = array( 'auto-detect' );
            }
        }

        if ( empty( $post_type ) ) {
            $post_type = array( 'post' );
        }

        $post_type_choose = implode('-', $post_type);
        
        // Update stored post type if not already set (backup in case early check missed it)
        if ( ! self::$module_post_type ) {
            self::$module_post_type = $post_type_choose;
        }
        $post_status = $postSettings["status"]["desktop"]["value"] ?? 'publish';
        $includeCurrentPost = $postSettings["includeCurrentPost"]["desktop"]["value"] ?? 'off';
        $posts_number = $postSettings["count"]["desktop"]["value"] ?? 10;
        $stock_status = $postSettings["stockStatus"]["desktop"]["value"] ?? '';
        $recently_purchased = $postSettings["recentlyPurchased"]["desktop"]["value"] ?? false;
        $recently_purchased_days = $postSettings["recentlyPurchasedDays"]["desktop"]["value"] ?? '30';
        $product_type = $postSettings["productType"]["desktop"]["value"] ?? 'all';
        $author_filter = $postSettings["authorFilter"]["desktop"]["value"] ?? [];
        $on_sale_toggle = $postSettings["onSaleToggle"]["desktop"]["value"] ?? false;
        $featured_products_only = $postSettings["featuredProductsOnly"]["desktop"]["value"] ?? false;
        $ratingMin = $postSettings["ratingMin"]["desktop"]["value"] ?? 'all';
        $price_range_min = $postSettings["priceRangeMin"]["desktop"]["value"] ?? '';
        $price_range_max = $postSettings["priceRangeMax"]["desktop"]["value"] ?? '';
        $brand_filter = $postSettings["brandFilter"]["desktop"]["value"] ?? [];
        $post_offset = $postSettings["offset"]["desktop"]["value"] ?? 0;
        $include_cats = $postSettings["includeCategories"]["desktop"]["value"] ?? '';
        $include_tags = $postSettings["includeTags"]["desktop"]["value"] ?? '';
        $includeTaxonomyName = $postSettings["includeTaxonomyName"]["desktop"]["value"] ?? 'none';
        $includeTaxonomyterm = $postSettings["includeTaxonomyTerm"]["desktop"]["value"] ?? '';
        $include_terms_and_logic = $postSettings["includeTermsAndLogic"]["desktop"]["value"] ?? false;
        $exclude_terms_and_logic = $postSettings["excludeTermsAndLogic"]["desktop"]["value"] ?? false;
        $includeACFName = $postSettings["includeACFName"]["desktop"]["value"] ?? 'none';
        $includeACFValue = $postSettings["includeACFValue"]["desktop"]["value"] ?? '';
        $excludeTaxonomyName = $postSettings["excludeTaxonomyName"]["desktop"]["value"] ?? 'none';
        $excludeTaxonomyTerm = $postSettings["excludeTaxonomyTerm"]["desktop"]["value"] ?? '';
        $excludeACFName = $postSettings["excludeACFName"]["desktop"]["value"] ?? 'none';
        $excludeACFValue = $postSettings["excludeACFValue"]["desktop"]["value"] ?? '';
        $sticky_posts_behavior = $postSettings["stickyPostsBehavior"]["desktop"]["value"] ?? 'include_normally';
        $exclude_cats = $postSettings["excludeCategories"]["desktop"]["value"] ?? '';
        $exclude_tags = $postSettings["excludeTags"]["desktop"]["value"] ?? '';
        $excludeProducts = $postSettings["excludeProducts"]["desktop"]["value"] ?? '';
        $onload_cats = $postSettings["onloadCategories"]["desktop"]["value"] ?? '';
        $onload_tags = $postSettings["onloadTags"]["desktop"]["value"] ?? '';
        $onload_tax_choose = $postSettings["onloadTaxonomyName"]["desktop"]["value"] ?? 'none';
        $onload_taxomony = $postSettings["onloadTaxonomyTerm"]["desktop"]["value"] ?? '';
        $sortOrder = $postSettings["sortOrder"]["desktop"]["value"] ?? 'date';
        $orderBy = $postSettings["orderBy"]["desktop"]["value"] ?? 'ASC';
        
        $orderby_get = '';
        // phpcs:disable WordPress.Security.NonceVerification -- Reading non-sensitive sort parameter from URL
        if ( isset( $_GET['orderby'] ) ) {
            $orderby_get = sanitize_text_field( wp_unslash( $_GET['orderby'] ) );
        }
        // phpcs:enable WordPress.Security.NonceVerification
        
        if ( $orderby_get ) {
            $parts = explode( '-', strtolower( $orderby_get ) );
            if ( 2 === count( $parts ) ) {
                list( $field, $dir ) = $parts;
                if ( in_array( $field, array( 'date', 'title' ), true ) && in_array( $dir, array( 'asc', 'desc' ), true ) ) {
                    $sortOrder = $field;
                    $orderBy   = strtoupper( $dir );
                }
            }
        }
        
        $sortOrderACF = $postSettings["sortOrderACF"]["desktop"]["value"] ?? 'none';
        $sortOrderACFType = $postSettings["sortOrderACFType"]["desktop"]["value"] ?? 'string';
        $custom_field_meta_key = $postSettings["customFieldMetaKey"]["desktop"]["value"] ?? '';
        $custom_field_sort_type = $postSettings["customFieldSortType"]["desktop"]["value"] ?? 'string';
        $sortOrderDatePicker = $postSettings["sortOrderDatePicker"]["desktop"]["value"] ?? 'none';
        $sortOrderDatePickerMethod = $postSettings["sortOrderDatePickerMethod"]["desktop"]["value"] ?? 'default';
        $sortOrderDatePickerCustomDay = $postSettings["sortOrderDatePickerCustomDay"]["desktop"]["value"] ?? '30';
        $sort_order_published_date_method = $postSettings["sortOrderPublishedDateMethod"]["desktop"]["value"] ?? 'default';
        $sort_order_published_date_custom_day = $postSettings["sortOrderPublishedDateCustomDay"]["desktop"]["value"] ?? 30;
        $secondarySortOrder = $postSettings["secondarySortOrder"]["desktop"]["value"] ?? 'none';
        $secondarySortOrderACF = $postSettings["secondarySortOrderACF"]["desktop"]["value"] ?? 'none';
        $secondarySortOrderACFType = $postSettings["secondarySortOrderACFType"]["desktop"]["value"] ?? 'string';
        $secondarySortOrderDatePicker = $postSettings["secondarySortOrderDatePicker"]["desktop"]["value"] ?? 'none';
        $secondary_custom_field_meta_key = $postSettings["secondaryCustomFieldMetaKey"]["desktop"]["value"] ?? '';
        $secondary_custom_field_sort_type = $postSettings["secondaryCustomFieldSortType"]["desktop"]["value"] ?? 'string';
        $secondaryOrderBy = $postSettings["secondaryOrderBy"]["desktop"]["value"] ?? 'ASC';
        $is_main_loop = $postSettings["mainLoop"]["desktop"]["value"] ?? 'on';
        
        $current_taxonomy = '';
        $current_tax_term = '';

        // Auto-detect category/taxonomy archive pages and set onload values if not already set
        // This ensures reset button restores to the correct category/taxonomy
        if (($is_main_loop == 'on') && (is_category() || is_tag() || is_tax())) {
            $queried_object = get_queried_object();
            if ($queried_object && isset($queried_object->taxonomy) && isset($queried_object->slug)) {
                $queried_taxonomy = $queried_object->taxonomy;
                $queried_term_slug = $queried_object->slug;
                
                // Get taxonomies for the current post type to determine if this is a category-like taxonomy
                $cpt_taxonomies_for_check = array();
                if (is_array($post_type)) {
                    foreach ($post_type as $pt) {
                        $cpt_taxonomies_for_check = array_merge($cpt_taxonomies_for_check, get_object_taxonomies($pt));
                    }
                } else {
                    $cpt_taxonomies_for_check = get_object_taxonomies($post_type);
                }
                $cpt_taxonomies_for_check = array_unique($cpt_taxonomies_for_check);
                
                // Determine the category taxonomy for this post type
                $category_taxonomy = 'category';
                if (is_array($post_type) && (in_array('product', $post_type) || in_array('product_variation', $post_type)) && class_exists('WooCommerce')) {
                    $category_taxonomy = 'product_cat';
                } elseif (is_array($post_type) && in_array('post', $post_type)) {
                    $category_taxonomy = 'category';
                } else {
                    // For custom post types, try to find the category taxonomy
                    if (is_array($post_type) && !empty($post_type)) {
                        $first_pt = reset($post_type);
                        $ending = "_category";
                        $cat_key = $first_pt . $ending;
                        if (!empty($cpt_taxonomies_for_check) && in_array($cat_key, $cpt_taxonomies_for_check)) {
                            $category_taxonomy = $cat_key;
                        } elseif (!empty($cpt_taxonomies_for_check) && in_array('category', $cpt_taxonomies_for_check)) {
                            $category_taxonomy = 'category';
                        }
                    }
                }
                
                // If onload values are not set, auto-set them based on current archive
                if (empty($onload_cats) && empty($onload_taxomony)) {
                    // Check if this is a category archive matching the post type's category taxonomy
                    if (($queried_taxonomy == 'category' && is_category()) || 
                        ($queried_taxonomy == $category_taxonomy && $queried_taxonomy != 'category')) {
                        if (empty($onload_cats)) {
                            $onload_cats = $queried_term_slug;
                        }
                    }
                    // Check if this is a tag archive (for posts)
                    elseif (is_tag() && is_array($post_type) && in_array('post', $post_type) && $queried_taxonomy == 'post_tag') {
                        if (empty($onload_tags)) {
                            $onload_tags = $queried_term_slug;
                        }
                    }
                    // Check if this is a custom taxonomy archive (not category or tag)
                    elseif (is_tax() && !empty($queried_taxonomy) && 
                            $queried_taxonomy != 'category' && 
                            $queried_taxonomy != 'post_tag' && 
                            $queried_taxonomy != $category_taxonomy) {
                        // Set custom taxonomy onload values
                        if (empty($onload_taxomony)) {
                            $onload_tax_choose = $queried_taxonomy;
                            $onload_taxomony = $queried_term_slug;
                        }
                    }
                }

                if (empty($current_taxonomy) && empty($current_tax_term)) {
                    $current_taxonomy = $queried_taxonomy;
                    $current_tax_term = $queried_term_slug;
                }
            }
        }
        
        $disable_products_has_cat = $postSettings["disableProductsHasCat"]["desktop"]["value"] ?? 'off';
        $includeCurrentTerms = $postSettings["includeCurrentTerms"]["desktop"]["value"] ?? 'off';
        $groupPosts = $postSettings["groupPosts"]["desktop"]["value"] ?? 'off';
        $groupingTaxonomy = $postSettings["groupingTaxonomy"]["desktop"]["value"] ?? 'none';
        $show_empty_onload = $postSettings["showEmptyOnLoad"]["desktop"]["value"] ?? 'off';
        $displayType = $postSettings["displayType"]["desktop"]["value"] ?? 'default';
        $suppressFilters = $postSettings["suppressFilters"]["desktop"]["value"] ?? 'auto';
        $savedType = $postSettings["savedType"]["desktop"]["value"] ?? 'wishlist';
        $linkedPostACF = $postSettings["linkedPostACF"]["desktop"]["value"] ?? 'none';
        $relatedPostContent = $postSettings["relatedPostContent"]["desktop"]["value"] ?? 'categories';
        
        // When displayType is "post_object", force relatedPostContent to "post_object" 
        // so the downstream ACF Post Object relationship logic is triggered
        if ( $displayType === 'post_object' ) {
            $relatedPostContent = 'post_object';
        }
        
        $relatedPostObject = $postSettings["relatedPostObject"]["desktop"]["value"] ?? 'none';
        $relatedPostCategories = $postSettings["relatedPostCategories"]["desktop"]["value"] ?? 'default';
        $relatedContentTags = $postSettings["relatedContentTags"]["desktop"]["value"] ?? 'default';
        $relatedTaxonomy = $postSettings["relatedTaxonomy"]["desktop"]["value"] ?? ['none'];
        $relatedExcludeCategories = $postSettings["relatedExcludeCategories"]["desktop"]["value"] ?? [];
        $relatedExcludeTags = $postSettings["relatedExcludeTags"]["desktop"]["value"] ?? [];
        $relatedACF = $postSettings["relatedACF"]["desktop"]["value"] ?? 'none';
        $inCategoryLoop = $postSettings["inCategoryLoop"]["desktop"]["value"] ?? 'off';
        $specificPostObject = $postSettings["specificPostObject"]["desktop"]["value"] ?? 'off';
        $relationshipDirection = $postSettings['relationshipDirection']['desktop']['value'] ?? 'forward';
        if ( ! is_string( $relationshipDirection ) || ( 'forward' !== $relationshipDirection && 'reverse' !== $relationshipDirection ) ) {
            $relationshipDirection = 'forward';
        }

        // Get the loop settings
        $loopSettings = $elements->module_attrs["loop"]["advanced"];
        $has_saved_loop_templates_setting = isset( $attrs['loop']['advanced']['loopTemplates']['desktop'] ) && is_array( $attrs['loop']['advanced']['loopTemplates']['desktop'] ) && array_key_exists( 'value', $attrs['loop']['advanced']['loopTemplates']['desktop'] );

        $loop_style = $loopSettings["loopStyle"]["desktop"]["value"] ?? 'on';
        $shortcodeName = $loopSettings["shortcodeName"]["desktop"]["value"] ?? 'de_loop_template_shortcode';

        $loop_templates = $loopSettings["loopTemplates"]["desktop"]["value"] ?? 'divi-blog';
        
        if ( $is_woocommerce_active ) {
            if ( empty( $loop_templates ) ) {
                $loop_templates = 'product-default';
            }
        } else {
            if ( empty( $loop_templates ) || 'product-default' === $loop_templates ) {
                $loop_templates = 'divi-blog';
            }
        }
        
        // Only auto-correct template based on post_type when it was NOT explicitly set in post_content
        // If user explicitly chose a template (loopTemplates is in content), respect their choice
        if ( ! self::$loop_templates_explicit && ! $has_saved_loop_templates_setting ) {
            if(is_array($post_type) && in_array('post',$post_type) && $loop_templates == 'product-default' ) {
                $loop_templates = 'divi-blog';
            }
            if(is_array($post_type) && in_array('product',$post_type) && $loop_templates == 'divi-blog' ) {
                $loop_templates = 'product-default';
            }
        }
        // Safety fallback: product templates output empty markup for non-product post types.
        $is_product_post_type = is_array( $post_type ) && (
            in_array( 'product', $post_type, true ) || in_array( 'product_variation', $post_type, true )
        );
        if ( ! $is_product_post_type && in_array( $loop_templates, array( 'product-default', 'product-simple' ), true ) ) {
            $loop_templates = 'divi-blog';
        }
        $loopTemplatesCustom = $loopSettings["loopTemplatesCustom"]["desktop"]["value"] ?? 'none';
        $customLoop = $loopSettings["customLoop"]["desktop"]["value"] ?? 'off';
        $loop_layout = $loopSettings["loopLayout"]["desktop"]["value"] ?? 'none';
        
        // If loopLayout has a value (not 'none'), it means Custom Layout is being used
        // Override loopStyle to 'off' to enable Custom Layout mode
        if ($loop_layout && $loop_layout !== 'none' && $loop_layout !== '') {
            $loop_style = 'off';
        }
        $link_wholegrid = $loopSettings["linkWholeGrid"]["desktop"]["value"] ?? 'off';
        $link_whole_grid_external = $loopSettings["linkWholeGridExternal"]["desktop"]["value"] ?? 'off';
        $external_acf = $loopSettings["externalACF"]["desktop"]["value"] ?? 'none';
        $linkWholeGridNewTab = $loopSettings["linkWholeGridNewTab"]["desktop"]["value"] ?? 'off';
        $show_in_section = ($link_wholegrid == 'off' && ($loopSettings["showInSection"]["desktop"]["value"] ?? 'off') == 'on') ? 'on' : 'off';
        $contentSectionSelector = ($show_in_section == 'on') ? ($loopSettings["contentSectionSelector"]["desktop"]["value"] ?? '') : '';
        $contentSectionLayout = ($show_in_section == 'on') ? ($loopSettings["contentSectionLayout"]["desktop"]["value"] ?? 'none') : 'none';
        $show_in_same_row_mobile = ($show_in_section == 'on') ? ($loopSettings["showSameRowMobile"]["desktop"]["value"] ?? 'off') : 'off';
        $contentSectionLayout = $loopSettings["contentSectionLayout"]["desktop"]["value"] ?? 'none';
        $show_in_same_row_mobile = $loopSettings["showSameRowMobile"]["desktop"]["value"] ?? 'off';
        $buttonAlignment = $loopSettings["buttonAlignment"]["desktop"]["value"] ?? 'justified';

        // Get the grid settings
        $gridSettings = $elements->module_attrs["grid"]["advanced"];

        $grid_layout = $gridSettings["style"]["desktop"]["value"] ?? 'grid';
        $masonry_ajax_buffer = $gridSettings["masonryAjaxBuffer"]["desktop"]["value"] ?? '500';
        $equalHeight = $gridSettings["equalHeight"]["desktop"]["value"] ?? 'off';
        $alignLastModule = $gridSettings["alignLastModule"]["desktop"]["value"] ?? 'off';
        $columns = $gridSettings["columns"]["desktop"]["value"] ?? '4';
        $columns_tablet = $gridSettings["columns"]["tablet"]["value"] ?? '2';
        $columns_mobile = $gridSettings["columns"]["phone"]["value"] ?? '1';
        $customGutter = $gridSettings["customGutter"]["desktop"]["value"] ?? 'off';
        $customGutterGap = $gridSettings["customGutterGap"]["desktop"]["value"] ?? '25';
        $customGutterColumns = $gridSettings["customGutterColumns"]["desktop"]["value"] ?? '25';

        // Get the list grid settings
        $listGridSettings = $elements->module_attrs["listGrid"]["advanced"];
        $gridStyle = $elements->module_attrs['grid']['advanced']['style']['desktop']['value'] ?? 'grid';
        $listPosition = $listGridSettings["listPosition"]["desktop"]["value"] ?? 'left';
        $grid_list_default = $listGridSettings["defaultState"]["desktop"]["value"] ?? 'grid';
        $grid_list_cookie_time = $listGridSettings["listCookieTime"]["desktop"]["value"] ?? '30';
        $gridViewIcon = $listGridSettings["gridViewIcon"]["desktop"]["value"] ?? '&#xe08c;||divi||400';
        $listViewIcon = $listGridSettings["listViewIcon"]["desktop"]["value"] ?? '&#xf03a;||fa||900';
        $iconColor = $listGridSettings["iconColor"]["desktop"]["value"] ?? '';
        $hoverIconColor = $listGridSettings["hoverIconColor"]["desktop"]["value"] ?? '';
        $activeIconColor = $listGridSettings["activeIconColor"]["desktop"]["value"] ?? '';
        $iconBackgroundColor = $listGridSettings["iconBackgroundColor"]["desktop"]["value"] ?? '';
        $hoverIconBackgroundColor = $listGridSettings["hoverIconBackgroundColor"]["desktop"]["value"] ?? '';
        $activeIconBackgroundColor = $listGridSettings["activeIconBackgroundColor"]["desktop"]["value"] ?? '';
        $iconPadding = $listGridSettings["iconPadding"]["desktop"]["value"] ?? '7px|7px|7px|7px';
        $iconMargin = $listGridSettings["iconMargin"]["desktop"]["value"] ?? '0px|10px|0px|0px';
        
        if ( $orderby_get ) {
            $orderby_param = $orderby_get;
        } elseif ( isset( $wp_query_var['orderby'] ) ) {
            $orderby_param = $wp_query_var['orderby'];
        } else {
            $orderby_param = $sortOrder;
        }

        if ( is_array( $orderby_param ) ) {
            $orderby_param = json_encode( $orderby_param );
        }

        $sorttype = 'string';

        if ( strpos( $orderby_param, 'meta_value_num') !== false ){
            $sorttype = 'num';
        }

        if ( strpos( $orderby_param, 'meta_value') === 0 ) {
            $orderby_param = $wp_query_var['meta_key'];
        }
        if ( isset( $wp_query_var['search_orderby_title'] ) ) {
            unset( $wp_query_var['search_orderby_title'] );
        }

        // get cookie divi_engine_grid_list_view
        $grid_list_view = $grid_list_default;
        if (isset($_COOKIE['divi_engine_grid_list_view'])) {
            $grid_list_view = isset( $_COOKIE['divi_engine_grid_list_view'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['divi_engine_grid_list_view'] ) ) : '';
        }

        // if cookie is set to grid, add active class to grid button
        $grid_class = '';
        if ($grid_list_view == 'grid') {
            $grid_class = 'active';
        }

        // if cookie is set to list, add active class to list button
        $list_class = '';
        if ($grid_list_view == 'list') {
            $list_class = 'active';
        }

        // Get the Preloader settings
        $preloaderSettings = $elements->module_attrs["preloader"]["advanced"];

        $filter_update_animation = $preloaderSettings["animation"]["desktop"]["value"] ?? 'load-6';
        $color = $preloaderSettings["color"]["desktop"]["value"] ?? '#000000';
        $background = $preloaderSettings["background"]["desktop"]["value"] ?? '#ffffff';

        // Get the no results settings
        $noResultsSettings = $elements->module_attrs["noResults"]["advanced"];

        $no_posts_layout_text = $noResultsSettings["text"]["desktop"]["value"] ?? 'Sorry, No posts.';
        $no_posts_layout = $noResultsSettings["layout"]["desktop"]["value"] ?? 'none';

        // Get the load more settings
        $loadMoreSettings = $elements->module_attrs["loadMore"]["advanced"];

        $enable_loadmore = $loadMoreSettings["enable"]["desktop"]["value"] ?? 'off';
        $pagination_position = $loadMoreSettings["paginationPosition"]["desktop"]["value"] ?? 'center';
        $scrollto = $loadMoreSettings["scrollTo"]["desktop"]["value"] ?? 'on';
        $scrollto_fine_tune = $loadMoreSettings["scrollToOffset"]["desktop"]["value"] ?? '0';
        $loadmore_text = $loadMoreSettings["text"]["desktop"]["value"] ?? 'Load More';
        $loadmore_text_loading = $loadMoreSettings["textLoading"]["desktop"]["value"] ?? 'Loading...';

        // Get the result count settings
        $resultCount = $elements->module_attrs["resultCount"]["advanced"];

        // Get the result count settings
        $showSortingMenu = $elements->module_attrs["showSortingMenu"]["advanced"];
        $show_sorting_menu = $showSortingMenu["enable"]["desktop"]["value"] ?? 'off';

        $enable_resultcount = $resultCount["enable"]["desktop"]["value"] ?? 'off';
        $resultcount_position = $resultCount["position"]["desktop"]["value"] ?? 'top';
        $result_count_single_text = $resultCount["countSingleText"]["desktop"]["value"] ?? __( 'Showing the only result', 'divi-machine' );
        $result_count_all_text = $resultCount["countAllText"]["desktop"]["value"] ?? __( 'Showing all %d results', 'divi-machine' );
        $result_count_pagination_text = $resultCount["countMultipleText"]["desktop"]["value"] ?? __( 'Showing %1$d-%2$d of %3$d results', 'divi-machine' );

        // Get the map settings
        $mapSettings = $elements->module_attrs["map"]["advanced"];

        $hasMap = $mapSettings["hasMap"]["desktop"]["value"] ?? 'off';
        $mapSelector = $mapSettings["selector"]["desktop"]["value"] ?? '';
        $showAllMarkers = $mapSettings["showAll"]["desktop"]["value"] ?? 'off';
        $showAllCount = $mapSettings["showAllCount"]["desktop"]["value"] ?? '-1';
        $infoviewLayout = $mapSettings["infoviewLayout"]["desktop"]["value"] ?? 'none';
        $customIcon = $mapSettings["customIcon"]["desktop"]["value"] ?? '';
        $tooltipShortcode = $mapSettings["tooltipShortcode"]["desktop"]["value"] ?? '';
        $infoviewLayoutAjax = $mapSettings["infoviewLayoutAjax"]["desktop"]["value"] ?? 'off';
        $hideMarketLabel = $mapSettings["hideMarketLabel"]["desktop"]["value"] ?? 'off';
        $clusterMarkers = $mapSettings["cluster"]["desktop"]["value"] ?? 'on';
        $centerFirstPost = $mapSettings["centerFirstPost"]["desktop"]["value"] ?? 'on';

        // Get the loop templates settings
        $loopTemplatesSettings = $elements->module_attrs["loopTemplates"]["advanced"];

        $enable_overlay = $loopTemplatesSettings["enableOverlay"]["desktop"]["value"] ?? 'off';
        
        $show_rating = $loopTemplatesSettings["enableRating"]["desktop"]["value"] ?? 'off';
        $show_price = $loopTemplatesSettings["enablePrice"]["desktop"]["value"] ?? 'off';
        $show_excerpt = $loopTemplatesSettings["enableExcerpt"]["desktop"]["value"] ?? 'off';
        $show_excerpt_list_view = $loopTemplatesSettings["showExcerptListView"]["desktop"]["value"] ?? 'off';
        $show_add_to_cart = $loopTemplatesSettings["enableAddToCart"]["desktop"]["value"] ?? 'off';
        $show_variations = $loopTemplatesSettings["enableVariations"]["desktop"]["value"] ?? 'off';

        $show_featured_image = $loopTemplatesSettings["featuredImage"]["desktop"]["value"] ?? 'on';
        $featured_image_size = $loopTemplatesSettings["featuredImageSize"]["desktop"]["value"] ?? 'full';
        $show_title = $loopTemplatesSettings["postTitle"]["desktop"]["value"] ?? 'on';
        $show_read_more = $loopTemplatesSettings["readMore"]["desktop"]["value"] ?? 'off';
        $read_more_text = $loopTemplatesSettings["readMoreText"]["desktop"]["value"] ?? 'Read More';
        $button_fullwidth = $loopTemplatesSettings["buttonFullwidth"]["desktop"]["value"] ?? 'off';
        $show_author = $loopTemplatesSettings["author"]["desktop"]["value"] ?? 'on';
        $show_date = $loopTemplatesSettings["date"]["desktop"]["value"] ?? 'on';
        $date_format = $loopTemplatesSettings["dateFormat"]["desktop"]["value"] ?? 'F j, Y';
        $show_categories = $loopTemplatesSettings["categories"]["desktop"]["value"] ?? 'on';
        $show_categories_count = $loopTemplatesSettings["showCategoriesCount"]["desktop"]["value"] ?? 'on';
        $show_tags = $loopTemplatesSettings["tags"]["desktop"]["value"] ?? 'on';
        $show_content = $loopTemplatesSettings["contentDisplay"]["desktop"]["value"] ?? 'excerpt';
        $excerpt_length = $loopTemplatesSettings["excerptLength"]["desktop"]["value"] ?? '270';
        $excerpt_more = $loopTemplatesSettings["excerptMoreText"]["desktop"]["value"] ?? '...';
        $excerpt_functionality = $loopTemplatesSettings["excerptFunctionality"]["desktop"]["value"] ?? 'expand';
        $show_comments = $loopTemplatesSettings["commentCount"]["desktop"]["value"] ?? 'off';
        $meta_separator = $loopTemplatesSettings["metaSeparator"]["desktop"]["value"] ?? '|';
        $contentVisibility = $loopTemplatesSettings["contentVisibility"]["desktop"]["value"] ?? 'hover';
        $imageHoverAnimation = $loopTemplatesSettings["imageHoverAnimation"]["desktop"]["value"] ?? 'none';
        $contentAlignment = $loopTemplatesSettings["contentAlignment"]["desktop"]["value"] ?? 'center_center';
        $colorTheme = $loopTemplatesSettings["colorTheme"]["desktop"]["value"] ?? 'light';
        $sameHeight = $loopTemplatesSettings["sameHeight"]["desktop"]["value"] ?? 'on';
        $imageMinHeight = $loopTemplatesSettings["imageMinHeight"]["desktop"]["value"] ?? '150';
        $imageMaxHeight = $loopTemplatesSettings["imageMaxHeight"]["desktop"]["value"] ?? '150';

        $no_posts_layout_text = self::wpml_string_archive_loop( $no_posts_layout_text, $post_id_for_wpml, $block_id, 'noResults', 'text' );
        $loadmore_text         = self::wpml_string_archive_loop( $loadmore_text, $post_id_for_wpml, $block_id, 'loadMore', 'text' );
        $loadmore_text_loading = self::wpml_string_archive_loop( $loadmore_text_loading, $post_id_for_wpml, $block_id, 'loadMore', 'textLoading' );
        $result_count_single_text      = self::wpml_string_archive_loop( $result_count_single_text, $post_id_for_wpml, $block_id, 'resultCount', 'countSingleText' );
        $result_count_all_text         = self::wpml_string_archive_loop( $result_count_all_text, $post_id_for_wpml, $block_id, 'resultCount', 'countAllText' );
        $result_count_pagination_text  = self::wpml_string_archive_loop( $result_count_pagination_text, $post_id_for_wpml, $block_id, 'resultCount', 'countMultipleText' );
        $read_more_text = self::wpml_string_archive_loop( $read_more_text, $post_id_for_wpml, $block_id, 'loopTemplates', 'readMoreText' );
        $excerpt_more   = self::wpml_string_archive_loop( $excerpt_more, $post_id_for_wpml, $block_id, 'loopTemplates', 'excerptMoreText' );
        $meta_separator = self::wpml_string_archive_loop( $meta_separator, $post_id_for_wpml, $block_id, 'loopTemplates', 'metaSeparator' );

        $position_class = '';
        if ( $enable_resultcount == "on" ) {
            $position_class = 'result_count_' . $resultcount_position;
        }

        if ($loop_templates == 'product-default') {
            wp_enqueue_style('de-product-default');
        }
        if ($loop_templates == 'image-background') {
            wp_enqueue_style('dmach-image-background');
        }
        if ($loop_templates == 'minimal-list') {
            wp_enqueue_style('daf-minimal-list');
        }
        
        /* End of getting variables */
        wp_enqueue_script( 'wc-add-to-cart-variation' );
        // get the query_args from divi_ajax_filter_get_post_loop_query function
        
        $data = array(
            'call_from' => 'server',
            'postId' => $post->ID,
            'postType' => $post_type,
            'postStatus' => $post_status,
            'postNumber' => $posts_number,
            'stockStatus' => $stock_status,
            'recentlyPurchased' => $recently_purchased,
            'recentlyPurchasedDays' => $recently_purchased_days,
            'productType' => $product_type,
            'authorFilter' => $author_filter,
            'onSaleToggle' => $on_sale_toggle,
            'featuredProductsOnly' => $featured_products_only,
            'ratingMin' => $ratingMin,
            'priceRangeMin' => $price_range_min,
            'priceRangeMax' => $price_range_max,
            'brandFilter' => $brand_filter,
            'postOffset' => $post_offset,
            'postOrder' => $sortOrder,
            'postOrderBy' => $orderBy,
            'includeCategories' => $include_cats,
            'mainLoop' => $is_main_loop,
            'disableProductsHasCat' => $disable_products_has_cat,
            'displayType' => $displayType,
            'relationshipDirection' => $relationshipDirection,
            'suppressFilters' => $suppressFilters,
            'relatedPostContent' => $relatedPostContent,
            'relatedACF' => $relatedACF,
            'relatedPostObject' => $relatedPostObject,
            'specificPostObject' => $specificPostObject,
            'relatedPostCategories' => $relatedPostCategories,
            'linkedPostACF' => $linkedPostACF,
            'includeACFName' => $includeACFName,
            'includeACFValue' => $includeACFValue,
            'includeCurrentPost' => $includeCurrentPost,
            'excludeProducts'   => $excludeProducts,
            'excludeCategories' => $exclude_cats,
            'relatedExcludeCategories' => $relatedExcludeCategories,
            'relatedExcludeTags' => $relatedExcludeTags,
            'excludeTags' => $exclude_tags,
            'excludeTaxonomyName' => $excludeTaxonomyName,
            'excludeTaxonomyTerm' => $excludeTaxonomyTerm,
            'excludeACFName' => $excludeACFName,
            'excludeACFValue' => $excludeACFValue,
            'includeTaxonomyName' => $includeTaxonomyName,
            'includeTaxonomyTerm' => $includeTaxonomyterm,
            'includeTermsAndLogic' => $include_terms_and_logic,
            'excludeTermsAndLogic' => $exclude_terms_and_logic,
            'onloadCategories' => $onload_cats,
            'onloadTags' => $onload_tags,
            'onloadTaxonomyName' => $onload_tax_choose,
            'onloadTaxonomyTerm' => $onload_taxomony,
            'includeCurrentTerms' => $includeCurrentTerms,
            'inCategoryLoop' => $inCategoryLoop,
            'stickyPostsBehavior' => $sticky_posts_behavior,
            'groupPosts' => $groupPosts,
            'groupingTaxonomy' => $groupingTaxonomy,
            'sortOrderDatePicker' => $sortOrderDatePicker,
            'sortOrderDatePickerMethod' => $sortOrderDatePickerMethod,
            'sortOrderDatePickerCustomDay' => $sortOrderDatePickerCustomDay,
            'sortOrderPublishedDateMethod' => $sort_order_published_date_method,
            'sortOrderPublishedDateCustomDay' => $sort_order_published_date_custom_day,
            'sortOrderACF' => $sortOrderACF,
            'sortOrderACFType' => $sortOrderACFType,
            'customFieldMetaKey' => $custom_field_meta_key,
            'customFieldSortType' => $custom_field_sort_type,
            'secondarySortOrder' => $secondarySortOrder,
            'secondarySortOrderDatePicker' => $secondarySortOrderDatePicker,
            'secondarySortOrderACF' => $secondarySortOrderACF,
            'secondarySortOrderACFType' => $secondarySortOrderACFType,
            'secondaryCustomFieldMetaKey' => $secondary_custom_field_meta_key,
            'secondaryCustomFieldSortType' => $secondary_custom_field_sort_type,
            'secondaryOrderBy' => $secondaryOrderBy,
            'includeTags' => $include_tags,
            'includeTaxonomy' => $relatedTaxonomy,
            "custom_loop_template" => esc_attr($loopTemplatesCustom),
            "custom_loop" => $customLoop,
        );

        $classes = [
            isset($is_main_loop) && $is_main_loop == 'on' ? 'main-loop' : '',
            $show_in_section == 'on' ? 'show_in_section' : '',
            $show_in_same_row_mobile == 'on' ? 'show_in_same_row_mobile' : '',
            esc_attr($grid_layout),
            isset($is_main_loop) && $is_main_loop == 'on' && $is_search ? 'is_search_page' : ''
        ];

        $query_args = divi_ajax_filter_get_post_loop_query($data);
        if(!$query_args){
            // Restore context before exiting because shared query builders can mutate $wp_query.
            if ( $original_wp_query instanceof WP_Query ) {
                $original_wp_query->query_vars = $original_wp_query_vars;
                $original_wp_query->query = $original_wp_query_query;
                $original_wp_query->request = $original_wp_query_request;
                $original_wp_query->queried_object = $original_queried_object;
                $original_wp_query->queried_object_id = $original_queried_object_id;
                $original_wp_query->is_archive = ! empty( $original_query_flags['is_archive'] );
                $original_wp_query->is_tax = ! empty( $original_query_flags['is_tax'] );
                $original_wp_query->is_category = ! empty( $original_query_flags['is_category'] );
                $original_wp_query->is_tag = ! empty( $original_query_flags['is_tag'] );
                $original_wp_query->is_post_type_archive = ! empty( $original_query_flags['is_post_type_archive'] );
                $original_wp_query->is_search = ! empty( $original_query_flags['is_search'] );
                $original_wp_query->is_home = ! empty( $original_query_flags['is_home'] );
                $original_wp_query->is_page = ! empty( $original_query_flags['is_page'] );
                $original_wp_query->is_single = ! empty( $original_query_flags['is_single'] );
                $original_wp_query->is_singular = ! empty( $original_query_flags['is_singular'] );
                if ( $original_wp_query_et_pb_blog_query_exists ) {
                    $original_wp_query->et_pb_blog_query = $original_wp_query_et_pb_blog_query;
                } elseif ( property_exists( $original_wp_query, 'et_pb_blog_query' ) ) {
                    unset( $original_wp_query->et_pb_blog_query );
                }
            }
            if ( $original_post instanceof \WP_Post ) {
                setup_postdata( $original_post );
            } else {
                wp_reset_postdata();
            }
            return;
        }
        //echo "<pre>";
        //print_r($query_args);
        //echo "</pre>";
        $post_type_str = $query_args->args['post_type'][0] ?? 'post'; // Default fallback
        $paged_var = $post_type_str . '_page';
        if (!isset($paged) || ! $paged) {
            $paged = isset($_GET[$paged_var]) ? absint( wp_unslash( $_GET[$paged_var] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
        $base_url = remove_query_arg(array('paged', 'page'));
        $base = add_query_arg($paged_var, '%#%', $base_url);
        $query_args->args['paged'] = $paged;

        // Apply WooCommerce catalog ordering when orderby URL parameter is present.
        // This mirrors the Divi 4 behavior (ArchiveLoop.php) where WC()->query->get_catalog_ordering_args()
        // reads $_GET['orderby'] to return proper ordering args for price, popularity, rating, etc.
        if ( $is_main_loop === 'on' && $orderby_get && function_exists( 'WC' )
            && ( $post_type_choose === 'product' || $post_type_choose === 'product_variation' ) ) {
            $wc_orderby_args = WC()->query->get_catalog_ordering_args();
            if ( ! empty( $wc_orderby_args ) ) {
                $query_args->args = array_merge( $query_args->args, $wc_orderby_args );
            }
        }

        // Run loop query without mutating the original main query context.
        $loop_query = new WP_Query( $query_args->args ?? [] );
        $wp_query_var = $loop_query->query_vars;
        $loop_query->is_search = $is_search;
        if ( $post_type_choose === 'product' || $post_type_choose === 'product_variation' ) {
            $loop_query->set( 'wc_query', 'product_query' );
        }

        // Divi Machine setting options for the map
        $dmach_map_acf = de_get_option_value( 'divi-machine', 'dmach_map_acf' );
        $dmach_post_type = array( de_get_option_value( 'divi-machine', 'dmach_post_type' ) );
        $dmach_post_type_custom = de_get_option_value( 'divi-machine', 'dmach_post_type_custom' );

        if ( $dmach_post_type_custom !== '' && ! is_array( $dmach_post_type_custom ) ) {
            $dmach_post_type = explode( ',', $dmach_post_type_custom );
        } elseif ( is_array( $dmach_post_type_custom ) ) {
            $dmach_post_type = $dmach_post_type_custom;
        }

        if ( is_array( $dmach_post_type ) ) {
            $dmach_post_type = array_values( array_filter( array_map( 'trim', $dmach_post_type ), 'strlen' ) );
        } else {
            $dmach_post_type = array();
        }
        $dmach_map_post_type_matches_loop = empty( $dmach_post_type ) || ! empty( array_intersect( $dmach_post_type, $post_type ) );

        $dmach_effective_map_field = is_string( $dmach_map_acf ) ? $dmach_map_acf : '';
        if ( ( $dmach_effective_map_field === '' || 'none' === $dmach_effective_map_field )
            && function_exists( 'dmach_divi_get_map_pin_custom_field_key_from_post_content' )
            && $original_post instanceof \WP_Post
            && is_string( $original_post->post_content )
            && $original_post->post_content !== '' ) {
            $from_pin = dmach_divi_get_map_pin_custom_field_key_from_post_content( $original_post->post_content, 0 );
            if ( is_string( $from_pin ) && $from_pin !== '' ) {
                $dmach_effective_map_field = $from_pin;
            }
        }
        $dmach_effective_map_field = apply_filters( 'divi_machine_archive_loop_map_acf_field', $dmach_effective_map_field, $post_type, $query_args );
        $dmach_map_has_valid_field  = is_string( $dmach_effective_map_field ) && $dmach_effective_map_field !== '' && 'none' !== $dmach_effective_map_field;

        // Store the posts for Map module to display archive posts on map.
        // Collect map data for current page posts (when showAllMarkers is off) or all posts (when on)
        if ( 'on' === $hasMap && $dmach_map_post_type_matches_loop && $dmach_map_has_valid_field ) {
            $map_post_args = $query_args->args;
            if ( $showAllMarkers == 'on' ) {
                $map_post_args['posts_per_page'] = $showAllCount;
                unset($map_post_args['paged']);
            } else {
                // If showAllMarkers is off, only get current page posts
                $map_post_args['posts_per_page'] = $posts_number;
                $map_post_args['paged'] = $paged;
                unset($map_post_args['offset']); // Offset handled by paged
            }
            $map_posts = get_posts( $map_post_args );

            if ( $map_posts ) {

                if ($infoviewLayout == 'none' || $infoviewLayoutAjax == "on") {

                } else {
                    $map_layout_content = get_post_field('post_content', $infoviewLayout );
                }

                $temp_post = $post;

                foreach ( $map_posts as $map_post ) {
                    setup_postdata( $map_post );
                    $post = $map_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                    $current_post_type = get_post_type();

                    $map_field_for_post = apply_filters( 'divi_machine_archive_loop_map_field_for_post', $dmach_effective_map_field, (int) $map_post->ID, $map_post, $query_args );
                    $raw_map_value       = function_exists( 'dmach_get_archive_loop_map_value_for_post' ) ? dmach_get_archive_loop_map_value_for_post( $map_field_for_post, $map_post ) : get_field( $map_field_for_post, $map_post );
                    $map_row             = function_exists( 'dmach_prepare_archive_loop_map_array_entry' ) ? dmach_prepare_archive_loop_map_array_entry( $raw_map_value ) : ( is_array( $raw_map_value ) ? $raw_map_value : array() );
                    if ( empty( $map_row ) ) {
                        continue;
                    }
                    $map_array[] = $map_row; 

                    // $map_infoview_content = ""; 

                    if ($infoviewLayout == 'none' && $tooltipShortcode == "") { 
                        $map_infoview_content = $map_post->post_title;  
                    } else { 
                        if ($infoviewLayoutAjax == 'on') { 
                            $get_post_id = get_the_ID(); 
                            $map_infoview_content = '<div style="position:relative;min-width:80px;min-height:80px;"><div class="ajax-loading"><div class="spinner ripple-cont" style="width:30px;height:30px;"><div class="ripple" style="margin:0;"></div></div></div></div>'; 
                            $map_array[count($map_array) - 1]['post_id'] = $get_post_id; 
                        } else {
                            $get_post_id = get_the_ID();
                            $map_array[count($map_array) - 1]['post_id'] = $get_post_id;
                            if ( $infoviewLayout != "none" ) { 
                                if(isset($map_layout_content)){ 
                                    $map_infoview_content = \function_exists( '\\daf_with_map_loop_post_context' )
                                        ? \daf_with_map_loop_post_context(
                                            (int) $map_post->ID,
                                            static function () use ( $map_layout_content ) {
                                                return \apply_filters( 'the_content', $map_layout_content );
                                            }
                                        )
                                        : \apply_filters( 'the_content', $map_layout_content );
                                }
                            } elseif ( $tooltipShortcode != "" ) { 
                                $map_infoview_content = \do_shortcode( '[' . $tooltipShortcode . ']' );
                            }
                        } 
                    } 

                    $map_array[count($map_array) - 1]['infoview'] = $map_infoview_content; 
                    $map_array[count($map_array) - 1]['title'] = $map_post->post_title;//get_the_title();  
                } 
                wp_reset_postdata();
                $post = $temp_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
            }
        }

        $data_attributes = [
            'show_excerpt' => esc_attr($show_excerpt),
            'show_rating' => esc_attr($show_rating),
            'show_price' => esc_attr($show_price),
            'show_tags' => esc_attr($show_tags),
            'show_title'=> esc_attr($show_title),
            'show_add_to_cart' => esc_attr($show_add_to_cart),
            'link_wholegrid' => esc_attr($link_wholegrid),
            'wholegrid-external' => esc_attr($link_whole_grid_external),
            'wholegrid-external_acf' => esc_attr($external_acf),
            'layoutid' => esc_attr($loop_layout),
            'posttype' => esc_attr($post_type_choose),
            'noresults' => esc_attr($no_posts_layout),
            'no_results_text' => esc_attr($no_posts_layout_text),
            'sortorder' => esc_attr($orderby_param),
            'sorttype' => esc_attr($sorttype),
            'sortasc' => esc_attr($orderBy),
            'gridstyle' => esc_attr($grid_layout),
            'masonry_ajax_buffer' => esc_attr($masonry_ajax_buffer),
            'columnscount' => esc_attr($columns),
            'pagi_scrollto' => esc_attr($scrollto),
            'pagi_scrollto_fine' => esc_attr($scrollto_fine_tune),
            'postnumber' => esc_attr($posts_number),
            'stock_status' => esc_attr($stock_status),
            'recently_purchased' => esc_attr($recently_purchased),
            'recently_purchased_days' => esc_attr($recently_purchased_days),
            'product_type' => esc_attr($product_type),
            'author_filter' => esc_attr(json_encode($author_filter)),
            'on_sale_toggle' => esc_attr($on_sale_toggle ? 'true' : 'false'),
            'featured_products_only' => esc_attr($featured_products_only ? 'true' : 'false'),
            'rating_min' => esc_attr($ratingMin),
            'price_range_min' => esc_attr($price_range_min),
            'price_range_max' => esc_attr($price_range_max),
            'custom_field_meta_key' => esc_attr($custom_field_meta_key),
            'custom_field_sort_type' => esc_attr($custom_field_sort_type),
            'secondary_custom_field_meta_key' => esc_attr($secondary_custom_field_meta_key),
            'secondary_custom_field_sort_type' => esc_attr($secondary_custom_field_sort_type),
            'brand_filter' => is_array($brand_filter) ? esc_attr(implode(',', $brand_filter)) : esc_attr($brand_filter),
            'offset' => esc_attr($post_offset),
            'loadmore' => esc_attr($enable_loadmore),
            'show_sort' => esc_attr($show_sorting_menu),
            'resultcount' => esc_attr($enable_resultcount),
            'countposition' => esc_attr($resultcount_position),
            'result-count-single-text' => esc_attr($result_count_single_text),
            'result-count-all-text' => esc_attr($result_count_all_text),
            'result-count-pagination-text' => esc_attr($result_count_pagination_text),
            'btntext' => esc_attr($loadmore_text),
            'btntext_loading' => esc_attr($loadmore_text_loading),
            'search' => esc_attr(get_query_var('s')),
            'include_category' => esc_attr(is_array($include_cats)?implode(',',$include_cats):$include_cats),
            'include_tag' => esc_attr(is_array($include_tags)?implode(',',$include_tags):$include_tags),
            'exclude_category' => esc_attr(is_array($exclude_cats)?implode(',',$exclude_cats):$exclude_cats),
            'exclude_tags' => esc_attr(is_array($exclude_tags)?implode(',',$exclude_tags):$exclude_tags),
            'onload_cats' => esc_attr(is_array($onload_cats)?implode(',',$onload_cats):$onload_cats),
            'onload_tags' => esc_attr(is_array($onload_tags)?implode(',',$onload_tags):$onload_tags),
            'onload_tax' => esc_attr(is_array($onload_tax_choose)?implode(',',$onload_tax_choose):$onload_tax_choose),
            'onload_terms' => esc_attr(is_array($onload_taxomony)?implode(',',$onload_taxomony):$onload_taxomony),
            'current_category' => esc_attr($loop_query->query_vars['category_name']),
            'current_custom_category' => esc_attr($curernt_custom_cat),
            'current_custom_category_terms' => esc_attr($curernt_custom_cat_terms),
            'current_author' => !empty($authorname) ? esc_attr($authorname) : '',
            'filter-var' => esc_attr(htmlspecialchars(json_encode(\daf_merge_constraining_query_vars_for_filter( $wp_query_var, $loop_query )))),
            'current-page' => get_query_var($paged_var) ? esc_attr(get_query_var($paged_var)) : 1,
            'custom-page' => $paged_var ? esc_attr($paged_var) : 'page',
            'base-url' => $base_url ? esc_url($base_url) : '',
            'max-page' => esc_attr($loop_query->max_num_pages),
            'has-map' => esc_attr($hasMap),
            'map-selector' => esc_attr($mapSelector),
            'map-center-post' => esc_attr($centerFirstPost),
            'hide-marker-label' => esc_attr($hideMarketLabel),
            'map-cluster' => esc_attr($clusterMarkers),
            'map-all-posts' => esc_attr($showAllMarkers),
            'map-marker-layout' => esc_attr($infoviewLayout),
            'sticky-posts-behavior' => esc_attr($sticky_posts_behavior)
        ];
        $ul_classes = '';
        // Conditional attributes
        if (!empty($post_exclude)) {
            $data_attributes['post_exclude'] = esc_attr(implode(',', $post_exclude));
        }
        if ($customIcon != '') {
            $data_attributes['map_icon'] = esc_attr($customIcon);
        }
        if ($show_in_section == 'on') {
            $data_attributes['content_section_selector'] = esc_attr($contentSectionSelector);
            $data_attributes['content_section_layout'] = esc_attr($contentSectionLayout);
        }
        if ($orderby_param == 'acf_date_picker') {
            $data_attributes['acf-order-field'] = esc_attr($acf_date_picker_field);
            $data_attributes['acf-order-method'] = esc_attr($acf_date_picker_method);
        }
        if ($orderby_param == 'acf_field') {
            $data_attributes['acf-sort-field'] = esc_attr($sortOrderACF);
        }
        if ($enable_loadmore == 'pagination') {
            $data_attributes['pagination_position'] = esc_attr($pagination_position);
        }
        if ($includeTaxonomyterm !== '' && $includeTaxonomyName !== '') {
            $data_attributes['include_taxomony'] = esc_attr($includeTaxonomyName);
            $data_attributes['include_term'] = esc_attr(is_array($includeTaxonomyterm)?implode(',',$includeTaxonomyterm):$includeTaxonomyterm);
        }
        if (!empty($current_taxonomy)) {
            $data_attributes['current-taxonomy'] = esc_attr($current_taxonomy);
        }
        if (!empty($current_tax_term)) {
            $data_attributes['current-taxterm'] = esc_attr($current_tax_term);
        }
        if ($groupPosts == 'on') {
            $data_attributes['groupping-taxonomy'] = esc_attr($groupingTaxonomy);
        }
        if ($grid_layout == 'list') {
            $columns = 1;
            $columns_tablet = 1;
            $columns_mobile = 1;
        }
        if ($grid_layout == 'masonry') {
            $data_attributes['masonry-row-column'] = esc_attr($customGutterColumns);
            $data_attributes['masonry-row-gap'] = esc_attr($customGutterGap);
            $data_attributes['masonry-columns-desktop'] = esc_attr($columns);
            $data_attributes['masonry-columns-tablet'] = esc_attr($columns_tablet);
            $data_attributes['masonry-columns-mobile'] = esc_attr($columns_mobile);
            wp_enqueue_script('divi-filter-masonry-js');
        }
        // if ($loop_style == 'loop_templates') {
        //     $data_attributes['loop-var'] = json_encode([
        //         'loop_style' => esc_attr($loop_style),
        //         'loop_templates' => esc_attr($loop_templates),
        //         // 'enable_overlay' => esc_attr($enable_overlay),
        //         'show_featured_image' => esc_attr($show_featured_image),
        //         'show_read_more' => esc_attr($show_read_more),
        //         'show_author' => esc_attr($show_author),
        //         'show_date' => esc_attr($show_date),
        //         'date_format' => esc_attr($date_format),
        //         'show_categories' => esc_attr($show_categories),
        //         'show_content' => esc_attr($show_content),
        //         'show_comments' => esc_attr($show_comments),
        //         'excerpt_length' => esc_attr($excerpt_length),
        //         'excerpt_more' => esc_attr($excerpt_more),
        //         'meta_separator' => esc_attr($meta_separator),
        //         'read_more_text' => esc_attr($read_more_text),
        //         'custom_loop_template' => esc_attr($loopTemplatesCustom)
        //     ]);
        // }

        // Get post_type from query_args to include in data_loop_var
        // post_type can be a string or array, so we don't use esc_attr on it
        $post_type_for_loop_var = isset($query_args->args['post_type']) ? $query_args->args['post_type'] : 'post';
        
        $data_loop_var = [
            "loop_style" => esc_attr($loop_style),
            "loop_templates" => esc_attr($loop_templates),
            "enable_overlay" => esc_attr($enable_overlay),
            "show_variations" => esc_attr($show_variations),
            "show_excerpt_list_view" => esc_attr($show_excerpt_list_view),
            "show_featured_image" => esc_attr($show_featured_image),
            "featured_image_size" => esc_attr($featured_image_size),
            "show_title" => esc_attr($show_title),
            "show_read_more" => esc_attr($show_read_more),
            "button_fullwidth" => esc_attr($button_fullwidth),
            "show_author" => esc_attr($show_author),
            "show_date" => esc_attr($show_date),
            "date_format" => esc_attr($date_format),
            "show_categories" => esc_attr($show_categories),
            "show_categories_count" => esc_attr($show_categories_count),
            "show_tags" => esc_attr($show_tags),
            "show_content" => esc_attr($show_content),
            "show_comments" => esc_attr($show_comments),
            "excerpt_length" => esc_attr($excerpt_length),
            "excerpt_more" => esc_attr($excerpt_more),
            "excerpt_functionality" => esc_attr($excerpt_functionality),
            "meta_separator" => esc_attr($meta_separator),
            "read_more_text" => esc_attr($read_more_text),
            "custom_loop_template" => esc_attr($loopTemplatesCustom),
            "post_type" => $post_type_for_loop_var // Can be string or array, json_encode will handle it
        ];

        $data_loop_var_json = htmlspecialchars(json_encode($data_loop_var), ENT_QUOTES, 'UTF-8');
        if ( class_exists( 'woocommerce' ) && ( $post_type_choose == 'product' || $post_type_choose == 'product_variation' ) ) {

            if ($show_sorting_menu == 'off') {
                remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
            } else {
                add_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
            }
            
            remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
            
            if ($show_rating == 'off') {
                remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
            } else {
                add_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
            }
            if ($show_price == 'off') {
                remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10);
            } else {
                add_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10);
            }
            
            
            add_action('woocommerce_shop_loop_item_title', 
                        'product_details_wrapper_start', 0);
            add_action('woocommerce_after_shop_loop_item', 'product_details_wrapper_end', 10);
            
            add_action('woocommerce_before_shop_loop_item_title', array(
                 __CLASS__,
                'product_image_wrapper_start'
            ), 0);
            add_action('woocommerce_before_shop_loop_item_title', array(
                 __CLASS__,
                'product_image_wrapper_end'
            ), 20);
        } 
        ob_start();
        
        if ($loop_query->have_posts()) {
            ?>
        
            <div class="dmach-before-posts"></div>
            <?php if ($show_sorting_menu == 'on' && $post_type_choose !== 'product' && $post_type_choose !== 'product_variation') { 
                $selected_value = 'date-desc';
                if (!empty($orderby_param)) {
                    if (strpos($orderby_param, '-') !== false) {
                        $selected_value = strtolower($orderby_param);
                    } else {
                        $selected_value = strtolower($orderby_param) . '-' . strtolower($orderBy ?? 'desc');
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
            <?php } ?>
            <?php
            if ( $post_type_choose == 'product' || $post_type_choose == 'product_variation' ){
                    do_action('woocommerce_before_shop_loop');
                }
            $position_class = '';
            if ($enable_resultcount == "on" && $resultcount_position == "top") {
                $position_class = 'result_count_' . $resultcount_position;
                $current_page = get_query_var('paged') ? get_query_var('paged') : 1;
                echo '<p class="divi-filter-result-count ' . esc_attr($position_class) . '">';
                $args = $query_args->args;
                $total_posts = $loop_query->found_posts;
                $posts_per_page = $loop_query->get('posts_per_page');
                if (empty($args['ignore_sticky_posts']) || $args['ignore_sticky_posts'] === false) {
                    $sticky = get_option('sticky_posts');
                    if (!empty($sticky)) {
                        // Only count stickies that actually appear in this query scope
                        $sticky_included = get_posts([
                            'post__in' => $sticky,
                            'post_type' => $args['post_type'],
                            'posts_per_page' => -1,
                            'fields' => 'ids'
                        ]);
                        $total_posts += count($sticky_included);
                    }
                }
                $loop_query->max_num_pages = ceil($total_posts / $posts_per_page);
                if ($total_posts == 1) {
                    echo esc_html($result_count_single_text);
                } elseif (isset($current_page) && $loop_query->max_num_pages == $current_page) {
                    printf(esc_attr($result_count_all_text), esc_html($total_posts));
                } else {
                    printf(esc_attr($result_count_pagination_text), esc_html(($current_page - 1) * $posts_number + 1), esc_html(($current_page - 1) * $posts_number + $loop_query->post_count), esc_html($total_posts));
                }
                echo '</p>';
            }
            if ( $enable_loadmore == 'pagination' && ( $pagination_position == 'top' || $pagination_position == 'both' ) ) { 
                if ( $show_empty_onload != 'on' || isset( $_GET['filter'] ) ) {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended 
                
                $base = add_query_arg($paged_var, '%#%', $base_url);                
                $page_links = paginate_links(array(
                    'base' => $base,
                    'format' => '',
                    'current' => $paged,
                    'total' => $loop_query->max_num_pages,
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
                        <div class="divi-filter-pagination <?php echo esc_attr( $position_class );?>" style="margin-bottom: 20px;" data-paginationpage="<?php echo esc_attr($paged_var) ?>"><?php echo wp_kses_post($pagination_str); ?></div> 
                    <?php 
                } 
            } 
            ?>
            
            <div class="filter-param-tags"></div>
            <?php
            // hidden input with all the post IDs queried
            $post_ids = array();
            while ($loop_query->have_posts()) {
                $loop_query->the_post();
                $post_ids[] = get_the_ID();
            }
            // Rewind so the render loop below can output posts after collecting IDs.
            $loop_query->rewind_posts();

            if (!empty($post_ids)) {
                echo '<input type="hidden" class="daf_filter_post_ids" value="' . esc_attr( implode( ',', $post_ids ) )  . '">';
            }
            ?>
            <div class="filtered-posts-cont" data-ajaxload-anim="<?php echo esc_html($filter_update_animation); ?>">
                
                <?php 
                if ($grid_layout == 'grid_list') {
                    $get_grid_list_switcher = grid_list_switcher($grid_list_cookie_time, $grid_class, $list_class);
                    echo $get_grid_list_switcher; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
                ?>
        
                <div class="filtered-posts-loading <?php echo esc_attr($filter_update_animation); ?>"></div>
        

        
                <div class="dmach-grid-sizes divi-filter-archive-loop <?php echo esc_attr( implode( ' ', array_filter( $classes ) ) ); ?>"
                    <?php self::echo_loop_grid_data_attributes( $data_attributes ); ?>
                    <?php 
                        if ($loop_style == 'on' || $loop_style == 'shortcode') {
                            echo 'data-loop-var="' . esc_attr($data_loop_var_json) . '"';
                        }
                        if ($shortcodeName) {
                            $clean_shortcode = trim($shortcodeName, '[]');
                            echo "data-shortcode_name='".esc_attr($clean_shortcode)."'";
                        } 
                    ?>
                    <?php echo ($grid_layout == 'masonry') ? 'style="grid-auto-rows: 1px;"' : ''; ?>
                >
                    <?php if ($show_empty_onload == 'on' && !isset($_GET['filter'])) {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                                //wp_reset_query();
                            
                            ?>
                           <div class="divi-filter-loop-container default-layout col-desk-<?php echo esc_attr($columns); ?> col-tab-<?php echo esc_attr($columns_tablet); ?> col-mob-<?php echo esc_attr($columns_mobile); ?>">
                            <div class="grid-posts loop-grid">
                            </div>
                        </div>
                        <?php } else { 
                            // Check if post type includes product
                            $is_product_type = false;
                            if ( ! empty( $post_type ) && is_array( $post_type ) ) {
                                $is_product_type = in_array( 'product', $post_type ) || in_array( 'product_variation', $post_type );
                            }
                        ?>
                    <div class="divi-filter-loop-container default-layout  col-desk-<?php echo esc_attr($columns); ?> col-tab-<?php echo esc_attr($columns_tablet); ?> col-mob-<?php echo esc_attr($columns_mobile); ?>">
                        <?php 
                        // Check if custom layout is being used
                        $is_custom_layout = $loop_layout && $loop_layout !== 'none' && $loop_layout !== '';
                        if ( $is_product_type ) { ?>
                        <ul class="products et_pb_row_bodycommerce loop-grid grid-posts">
                        <?php } else if ( $is_custom_layout ) { ?>
                        <div class="et_pb_row_divifilter custom-loop-layout grid-posts loop-grid">
                        <?php } else { ?>
                        <div class="grid-posts loop-grid">
                        <?php } ?>
                            
                            <?php $current_g_taxonomy = ''; ?>
                            <?php while ($loop_query->have_posts()) {
                                $loop_query->the_post();

                                $current_post_type = get_post_type();
                                $post_id = get_the_ID();
                                $terms = wp_get_object_terms($post_id, get_object_taxonomies($current_post_type));
                                $terms_array = array();
                                foreach ($terms as $term) {
                                    $terms_array[] = $term->taxonomy . '-' . $term->slug;
                                }
                                $terms_string = implode(" ", $terms_array);
                                
                                $grid_item_class = ($grid_layout == "masonry") ? 'grid-item' : 'grid-col';

                                // Showing title of taxonomy by grouping posts taxonomy wise
                                 if ( $groupPosts == 'on' ) {
                                    // Prefer deterministic term selected by query (prevents repeated headings on page load).
                                    $group_term_id = isset( $post->g_term_id ) ? absint( $post->g_term_id ) : 0; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                                    $group_term_name = isset( $post->g_term_name ) ? (string) $post->g_term_name : ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

                                    if ( $group_term_id && $group_term_id !== (int) $current_g_taxonomy && $group_term_name !== '' ) {
                                        $current_g_taxonomy = $group_term_id;
                                        ?>
                                        <div class="groupping-term-title" data-term_id="<?php echo esc_attr( $current_g_taxonomy );?>">
                                            <?php echo esc_html( $group_term_name ); ?>
                                        </div>
                                        <?php
                                    } else {
                                        // Fallback for cases where query didn't include grouping fields.
                                        $groupping_taxonomy = $data_attributes['groupping-taxonomy'];
                                        $groupping_terms = wp_get_object_terms( $post_id, $groupping_taxonomy );
                                        // Get term ids array from $groupping_terms
                                        // Ensure $groupping_terms is an array (not WP_Error)
                                        if ( ! is_wp_error( $groupping_terms ) && is_array( $groupping_terms ) ) {
                                            $groupping_terms_array = wp_list_pluck( $groupping_terms, 'term_id');

                                            if ( !in_array($current_g_taxonomy, $groupping_terms_array) ) {
                                                $groupping_terms_array = array_values( $groupping_terms_array ); // Ensure array is properly indexed
                                                $current_g_taxonomy = ! empty( $groupping_terms_array ) ? end($groupping_terms_array) : '';
                                                $groupping_terms = array_values( $groupping_terms ); // Ensure array is properly indexed
                                                $last_term = ! empty( $groupping_terms ) ? end($groupping_terms) : null;
                                                if (!empty($last_term) && $last_term->name != "") {
                                                ?>
                                                <div class="groupping-term-title" data-term_id="<?php echo esc_attr( $current_g_taxonomy );?>">
                                                    <?php echo esc_attr($last_term->name); ?>
                                                </div>
                                                <?php
                                                }
                                            }
                                        }
                                    }
                                  }
                                ?>

                                            <?php
                                            if ($link_wholegrid == "on") {
                                                $post_link = isset( $de_loop_variable[$post_id]['permalink'] )?$de_loop_variable[$post_id]['permalink']:get_permalink();
                                                $de_loop_variable[$post_id]['permalink'] = $post_link;
                                                if ($link_whole_grid_external == "on") {
                                                    $acf_get = get_field_object($external_acf);
                                                    if ( $acf_get['value'] != "") {
                                                    $post_link = $acf_get['value'];
                                                    }
                                                }
                                            ?>
                                            <div class="bc-link-whole-grid-card" data-link-url="<?php echo esc_attr( $post_link ) ?>">
                                            <?php
                                                }
                                            // Divi 5 Thumbnail (and similar modules) skip wp_reset_postdata() when this is set,
                                            // so custom loop layouts keep the correct post while inner blocks render (see Post Title).
                                            $had_daf_loop_post_id = array_key_exists( 'daf_loop_post_id', $GLOBALS );
                                            $saved_daf_loop_post_id = $had_daf_loop_post_id ? $GLOBALS['daf_loop_post_id'] : null;
                                            $GLOBALS['daf_loop_post_id'] = (int) $post_id;

                                            $get_post_template = post_loop_templates($loop_style, $loop_templates, $shortcodeName, $show_featured_image, $show_read_more, $read_more_text, $show_author, $show_date, $date_format, $show_categories, $show_categories_count, $show_tags, $show_content, $excerpt_length, $excerpt_more, $show_comments, $meta_separator, $loop_layout, $show_add_to_cart, $show_excerpt, $show_variations, $gridStyle, $contentVisibility, $loopTemplatesCustom, $post_type_choose, '', '', '', $show_title, $button_fullwidth, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', $featured_image_size, $excerpt_functionality);

                                            if ( $had_daf_loop_post_id ) {
                                                $GLOBALS['daf_loop_post_id'] = $saved_daf_loop_post_id;
                                            } else {
                                                unset( $GLOBALS['daf_loop_post_id'] );
                                            }

                                                echo $get_post_template; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                if ($link_wholegrid == "on") {
                                                ?>
                                                </div>
                                            <?php
                                            }
                                            ?>

                            <?php } ?>
                        <?php if ( $is_product_type ) { ?>
                        </ul>
                        <?php } else { ?>
                        </div>
                        <?php } ?>
                    </div>
        
                </div>
            <?php } ?>
            </div>
        
            <div class="dmach-after-posts"></div>
        
            <?php 
            $position_class = '';
            if ($enable_resultcount == "on" && $resultcount_position == "bottom") {
                $position_class = 'result_count_' . $resultcount_position;
                $current_page = get_query_var('paged') ? get_query_var('paged') : 1;
                echo '<p class="divi-filter-result-count ' . esc_attr($position_class) . '">';
                $args = $query_args->args;
                $total_posts = $loop_query->found_posts;
                $posts_per_page = $loop_query->get('posts_per_page');
                if (empty($args['ignore_sticky_posts']) || $args['ignore_sticky_posts'] === false) {
                    $sticky = get_option('sticky_posts');
                    if (!empty($sticky)) {
                        // Only count stickies that actually appear in this query scope
                        $sticky_included = get_posts([
                            'post__in' => $sticky,
                            'post_type' => $args['post_type'],
                            'posts_per_page' => -1,
                            'fields' => 'ids'
                        ]);
                        $total_posts += count($sticky_included);
                    }
                }
                $loop_query->max_num_pages = ceil($total_posts / $posts_per_page);
                if ($total_posts == 1) {
                    echo esc_html($result_count_single_text);
                } elseif (isset($current_page) && $loop_query->max_num_pages == $current_page) {
                    printf(esc_attr($result_count_all_text), esc_html($total_posts));
                } else {
                    printf(esc_attr($result_count_pagination_text), esc_html(($current_page - 1) * $posts_number + 1), esc_html(($current_page - 1) * $posts_number + $loop_query->post_count), esc_html($total_posts));
                }
                echo '</p>';
            }
        
            if ($enable_loadmore == "on") {
                if ($loop_query->max_num_pages > 1) {
                    ?>
                    <div class="dmach-loadmore et_pb_button <?php echo esc_attr($position_class); ?>" tabindex="0"><?php echo esc_attr($loadmore_text); ?></div>
                    <?php
                } 
            } elseif ($enable_loadmore == 'pagination' && ($pagination_position == 'bottom' || $pagination_position == 'both')) {
                ?>
                <div class="divi-filter-pagination <?php echo esc_attr($position_class); ?>" data-paginationpage="<?php echo esc_attr($paged_var) ?>">
                <?php
                $base = add_query_arg($paged_var, '%#%', $base_url);                
                echo  paginate_links(array(
                    'base' => $base,
                    'format' => '',
                    'current' => $paged,
                    'total' => $loop_query->max_num_pages,
                    'type' => 'list',
                     // Preserve existing query args like filter=true
                    'add_args' => array_filter($_GET, function($key) use ($paged_var) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        return !in_array($key, array('page', 'paged', $paged_var));
                    }, ARRAY_FILTER_USE_KEY),
                    )); 
                ?>
                </div>
                <?php
            }
            // Add post's location with pins dynamically into selected map
            if ( 'on' === $hasMap && $dmach_map_post_type_matches_loop && $dmach_map_has_valid_field ) {
            
                if ($clusterMarkers == "on") {
                    wp_enqueue_script('markerclusterer-js');
                ?>
            <script>
            var locations = [];
            var labels = [];
            var i_windows = [];
            var map_ids = [];
            var markers = [];
            var markerClusterer;
            var daf_markers_initialized = false;
            var daf_current_infowindow = null; // Track currently open InfoWindow
            
            <?php if ( $customIcon != '' ) { ?>
            var custom_marker_icon = {
                url: "<?php echo esc_attr( $customIcon );?>",
            };
            <?php } ?>
            
            // Function to initialize markers - only runs once per map object instance
            function daf_init_map_markers($, map_obj, isRetry) {
                if (!map_obj) return false;
                
                var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                var imagePath = "<?php echo esc_url( DE_DF_PLUGIN_URL ) . '/images/markerClusterer/m'; ?>";
                
                // Only clear if we're retrying (map was reinitialized)
                if (isRetry && markers.length > 0) {
                    markers.forEach(function(marker) {
                        marker.setMap(null);
                    });
                    markers = [];
                    if (markerClusterer) {
                        markerClusterer.clearMarkers();
                        markerClusterer = null;
                    }
                }
                
                // Don't reinitialize if already done and not a retry
                if (daf_markers_initialized && !isRetry) {
                    return true;
                }
                
                markers = locations.map((location, i) => {
                    var marker = new google.maps.Marker({
                        position: location,
                    <?php if ( $customIcon != '' ) { ?>
                        icon: custom_marker_icon,
                    <?php } ?>
                    <?php if ( $hideMarketLabel !== 'on' ) { ?>
                        label: labels[i],
                    <?php }?>
                    });
                    
                    if ( i == 0 
                        && ( 
                            ( map_selector.find('.et_pb_map').data('center-lat') == "" && map_selector.find('.et_pb_map').data('center-lng') == "" ) 
                            || <?php echo ( $centerFirstPost == 'on' || $current_in_archive_loop!= '' )?'true':'false';?>
                    ) ) {
                        map_obj.setCenter(location);
                    }
                    
                    var i_window = new google.maps.InfoWindow({
                        content: i_windows[i]
                    });
                    
                    // Close InfoWindow when clicking on the map
                    google.maps.event.addListener(map_obj, "click", (function() {
                        i_window.close();
                        if (daf_current_infowindow) {
                            daf_current_infowindow.close();
                            daf_current_infowindow = null;
                        }
                        current_infowindow = undefined;
                        current_id = undefined;
                    }));
                    
                    // Close previous InfoWindow before opening new one
                    google.maps.event.addListener(marker, "click", (function() {
                        if (daf_current_infowindow) {
                            daf_current_infowindow.close();
                        }
                        i_window.open(map_obj, marker);
                        daf_current_infowindow = i_window;
                        if (typeof daf_marker_post_ids !== 'undefined' && daf_marker_post_ids[i]) {
                            current_infowindow = i_window;
                            current_id = daf_marker_post_ids[i];
                        }
                    }));
                    
                    return marker;
                });
                
                markerClusterer = new MarkerClusterer(map_obj, markers, {imagePath: imagePath});
                daf_markers_initialized = true;
                return true;
            }
            
            jQuery(document).ready(function($){
            var current_infowindow;
            var current_id;
            if ( $('<?php echo esc_html( $mapSelector );?>').length > 0 ){
            $('<?php echo esc_html( $mapSelector );?>').each( function(){
            $(this).find('.et_pb_map_pin').remove();
            <?php
                $map_ids = array();
                foreach ($map_array as $key => $map) {
                if (isset($map['lat']) && isset($map['lng']) && is_numeric($map['lat']) && is_numeric($map['lng'])) {
                    if ( $infoviewLayoutAjax== 'on' ) {
                    $map_ids[] = $map['post_id'];
                    }
                    ?>
                var t = `<?php echo wp_kses_post($map['infoview']) ;?>`;
                locations.push({ lat: <?php echo esc_attr($map['lat']);?>, lng: <?php echo esc_attr($map['lng']);?>});
                labels.push('<?php echo esc_html($map['title'][0]);?>');
                i_windows.push(t);
                <?php
                }
                }
                if ( ($infoviewLayout == 'none' && $tooltipShortcode == "") || $infoviewLayoutAjax != 'on' ) {
                ?>
            // D5 fix: Wait for Divi to fully initialize the map first
            var daf_check_count = 0;
            var daf_last_map_obj = null;
            
            var markerCl_interval = setInterval(function(){
                daf_check_count++;
                var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                var map_obj = map_selector.data("map");
                
                if (typeof map_obj !== 'undefined') {
                    // Check if this is a NEW map object (Divi reinitialized it)
                    if (daf_last_map_obj !== null && daf_last_map_obj !== map_obj) {
                        daf_markers_initialized = false;
                        daf_init_map_markers($, map_obj, true);
                    } else if (!daf_markers_initialized) {
                        // First time initialization
                        daf_init_map_markers($, map_obj, false);
                    }
                    daf_last_map_obj = map_obj;
                }
                
                // Stop checking after 5 seconds (map should be stable by then)
                if (daf_check_count > 50) {
                    clearInterval(markerCl_interval);
                }
            }, 100);
            
            // Also listen for Divi's map init event
            $(window).on('et_pb_init_modules', function() {
                setTimeout(function() {
                    var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                    var map_obj = map_selector.data("map");
                    if (map_obj && map_obj !== daf_last_map_obj) {
                        daf_markers_initialized = false;
                        daf_init_map_markers($, map_obj, true);
                        daf_last_map_obj = map_obj;
                    }
                }, 100);
            });
            <?php
                } else {  // infoview ajax
                $tooltip_type = 'layout';
                if ( $infoviewLayout == 'none' && $tooltipShortcode != '' ) {
                    $tooltip_type = 'shortcode';
                }
                $tooltip_layout = ( $infoviewLayout != 'none' )?$infoviewLayout:$tooltipShortcode;
                ?>
            var daf_marker_post_ids = '<?php echo esc_js( implode(',', $map_ids) ); ?>'.split(',');
            // Match non-AJAX path: Divi 5 may expose data("map") briefly then replace it — one-shot init orphans MarkerClusterer.
            var daf_check_count_ajax = 0;
            var daf_last_map_obj_ajax = null;
            var markerCl_interval = setInterval(function(){
                daf_check_count_ajax++;
                var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                var map_obj = map_selector.data("map");
                if (typeof map_obj !== 'undefined') {
                    if (daf_last_map_obj_ajax !== null && daf_last_map_obj_ajax !== map_obj) {
                        daf_markers_initialized = false;
                        daf_init_map_markers($, map_obj, true);
                    } else if (!daf_markers_initialized) {
                        daf_init_map_markers($, map_obj, false);
                    }
                    daf_last_map_obj_ajax = map_obj;
                }
                if (daf_check_count_ajax > 50) {
                    clearInterval(markerCl_interval);
                }
            }, 100);
            $(window).on('et_pb_init_modules', function() {
                setTimeout(function() {
                    var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                    var map_obj = map_selector.data("map");
                    if (map_obj && map_obj !== daf_last_map_obj_ajax) {
                        daf_markers_initialized = false;
                        daf_init_map_markers($, map_obj, true);
                        daf_last_map_obj_ajax = map_obj;
                    }
                }, 100);
            });
            $.ajax({
            url: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
            data: {
                action: 'ajax_marker_layout_ajax_handler',      
                security: filter_ajax_object.security,                          
                post_id: '<?php echo esc_js( implode(',', $map_ids) ); ?>',
                tooltip_layout: '<?php echo wp_kses_post($tooltip_layout);?>',
                tooltip_type: '<?php echo esc_js( $tooltip_type ); ?>',
                post_type: '<?php echo esc_js( implode(',', $post_type) ); ?>'
            },
            type: 'POST',
            success: function( data ) {
                if (!data || !data.content) {
                    return;
                }
                if (data.css_output) {
                    $('.main-loop').append(data.css_output);
                }
                i_windows = [];
                for (var _mi = 0; _mi < daf_marker_post_ids.length; _mi++) {
                    i_windows[_mi] = data.content[daf_marker_post_ids[_mi]];
                }
                var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                var map_obj = map_selector.data("map");
                if (typeof map_obj !== 'undefined') {
                    daf_markers_initialized = false;
                    daf_init_map_markers($, map_obj, true);
                }
                if (typeof current_infowindow !== 'undefined' && current_infowindow && typeof current_id !== 'undefined' && current_id && data.content && data.content[current_id]) {
                    current_infowindow.setContent(data.content[current_id]);
                }
            }
            });
            <?php
                }
                ?>
            });
            }
            });
            </script>
            <?php
            } else {
            ?>
            <script>
            var locations = [];
            var labels = [];
            var i_windows = [];
            var map_ids = [];
            var markers = [];
            var daf_markers_initialized = false;
            var daf_current_infowindow = null; // Track currently open InfoWindow
            
            <?php if ( $customIcon != '' ) { ?>
            var custom_marker_icon = {
                url: "<?php echo esc_attr( $customIcon );?>",
            };
            <?php } ?>
            
            // Function to initialize markers - only runs once per map object instance
            function daf_init_map_markers_nocl($, map_obj, isRetry) {
                if (!map_obj) return false;
                
                var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                
                // Only clear if we're retrying (map was reinitialized)
                if (isRetry && markers.length > 0) {
                    markers.forEach(function(marker) {
                        marker.setMap(null);
                    });
                    markers = [];
                }
                
                // Don't reinitialize if already done and not a retry
                if (daf_markers_initialized && !isRetry) {
                    return true;
                }
                
                markers = locations.map((location, i) => {
                    var marker = new google.maps.Marker({
                        position: location,
                        map: map_obj,
                    <?php if ( $customIcon != '' ) { ?>
                        icon: custom_marker_icon,
                    <?php } ?>
                    <?php if ( $hideMarketLabel !== 'on' ) { ?>
                        label: labels[i],
                    <?php }?>
                    });
                    
                    if ( i == 0 
                        && ( 
                            ( map_selector.find('.et_pb_map').data('center-lat') == "" && map_selector.find('.et_pb_map').data('center-lng') == "" ) 
                            || <?php echo ( $centerFirstPost == 'on' || $current_in_archive_loop!= '' )?'true':'false';?>
                    ) ) {
                        map_obj.setCenter(location);
                    }
                    
                    var i_window = new google.maps.InfoWindow({
                        content: i_windows[i]
                    });
                    
                    // Close InfoWindow when clicking on the map
                    google.maps.event.addListener(map_obj, "click", (function() {
                        i_window.close();
                        if (daf_current_infowindow) {
                            daf_current_infowindow.close();
                            daf_current_infowindow = null;
                        }
                        current_infowindow = undefined;
                        current_id = undefined;
                    }));
                    
                    // Close previous InfoWindow before opening new one
                    google.maps.event.addListener(marker, "click", (function() {
                        if (daf_current_infowindow) {
                            daf_current_infowindow.close();
                        }
                        i_window.open(map_obj, marker);
                        daf_current_infowindow = i_window;
                        current_infowindow = i_window;
                        current_id = map_ids[i];
                    }));
                    
                    return marker;
                });
                
                daf_markers_initialized = true;
                return true;
            }
            
            jQuery(document).ready(function($){
            var current_infowindow;
            var current_id;
            if ( $('<?php echo esc_html( $mapSelector );?>').length > 0 ){
            $('<?php echo esc_html( $mapSelector );?>').each( function(){
                $(this).find('.et_pb_map_pin').remove();
                <?php
                $map_ids = array();
                foreach ($map_array as $key => $map) {
                if (!empty($map['lat']) && !empty($map['lng']) && is_numeric($map['lat']) && is_numeric($map['lng'])) {
                    $map_ids[] = $map['post_id'];
                    if ( $key == 0 ) {
                ?>
                var map_obj = $(this).data("map");
                if ( $(this).find('.et_pb_map').data('center-lat') == "" && $(this).find('.et_pb_map').data('center-lng') == "" ) {
                    if ( map_obj ) {
                    map_obj.setCenter({ lat: <?php echo esc_attr($map['lat']);?>, lng: <?php echo esc_attr($map['lng']);?>});
                    }
                }
                <?php
                }
                ?>
                    var t = `<?php echo et_core_esc_previously( $map['infoview'] );?>`;
                    locations.push({ lat: <?php echo esc_attr($map['lat']);?>, lng: <?php echo esc_attr($map['lng']);?>});
                    labels.push('<?php echo  esc_attr($map['title'][0]);?>');
                    i_windows.push(t);
                    <?php
                }
                }
                ?>
                // D5 fix: Wait for Divi to fully initialize the map first
                var daf_check_count = 0;
                var daf_last_map_obj = null;
                
                var map_interval = setInterval(function(){
                    daf_check_count++;
                    var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                    var map_obj = map_selector.data("map");
                    
                    if (typeof map_obj !== 'undefined') {
                        // Check if this is a NEW map object (Divi reinitialized it)
                        if (daf_last_map_obj !== null && daf_last_map_obj !== map_obj) {
                            daf_markers_initialized = false;
                            daf_init_map_markers_nocl($, map_obj, true);
                        } else if (!daf_markers_initialized) {
                            // First time initialization
                            daf_init_map_markers_nocl($, map_obj, false);
                        }
                        daf_last_map_obj = map_obj;
                    }
                    
                    // Stop checking after 5 seconds (map should be stable by then)
                    if (daf_check_count > 50) {
                        clearInterval(map_interval);
                    }
                }, 100);
                
                // Also listen for Divi's map init event
                $(window).on('et_pb_init_modules', function() {
                    setTimeout(function() {
                        var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                        var map_obj = map_selector.data("map");
                        if (map_obj && map_obj !== daf_last_map_obj) {
                            daf_markers_initialized = false;
                            daf_init_map_markers_nocl($, map_obj, true);
                            daf_last_map_obj = map_obj;
                        }
                    }, 100);
                });
                <?php
                if ( $infoviewLayoutAjax == 'on' && ($infoviewLayout != 'none' || $tooltipShortcode != '' ) ) {
                $tooltip_type = 'layout';
                if ( $infoviewLayout == 'none' && $tooltipShortcode != '' ) {
                    $tooltip_type = 'shortcode';
                }
                $tooltip_layout = ( $infoviewLayout != 'none' )?$infoviewLayout:$tooltipShortcode;
                ?>
                var _map = $(this);
                map_ids = '<?php echo esc_js( implode(',', $map_ids) ); ?>'.split(',');
                $.ajax({
                    url: '<?php echo esc_attr( admin_url( 'admin-ajax.php' ) );?>',
                    data: {
                    action: 'ajax_marker_layout_ajax_handler',
                    security: filter_ajax_object.security,
                    post_id: '<?php echo esc_js( implode(',', $map_ids) ); ?>',
                    tooltip_layout: '<?php echo wp_kses_post($tooltip_layout);?>',
                    tooltip_type: '<?php echo esc_js( $tooltip_type ); ?>',
                    post_type: '<?php echo esc_js( implode(',', $post_type) ); ?>'
                    },
                    type: 'POST',
                    success: function( data ) {
                    if (!data || !data.content) {
                        return;
                    }
                    if (data.css_output) {
                        $('.main-loop').append(data.css_output);
                    }
                    i_windows = [];
                    for (var _nj = 0; _nj < map_ids.length; _nj++) {
                        i_windows[_nj] = data.content[map_ids[_nj]];
                    }
                    var map_selector = $("<?php echo esc_html( $mapSelector );?>");
                    var map_obj = map_selector.data("map");
                    if (typeof map_obj !== 'undefined') {
                        daf_markers_initialized = false;
                        daf_init_map_markers_nocl($, map_obj, true);
                    }
                    if (typeof current_infowindow !== 'undefined' && current_infowindow && typeof current_id !== 'undefined' && current_id && data.content && data.content[current_id]) {
                        current_infowindow.setContent(data.content[current_id]);
                    }
            });
                <?php
                }
                ?>
            });
            
            }
            });
            </script>
            <?php
            }
            }
        
            $end_time = microtime(true);
            $duration = $end_time - $start_time;
        
        } else { ?>
            <div class="filtered-posts-cont" data-ajaxload-anim="<?php echo esc_html($filter_update_animation); ?>" data-initial-no-results="1">
                
                <?php 
                if ($grid_layout == 'grid_list') {
                    $get_grid_list_switcher = grid_list_switcher($grid_list_cookie_time, $grid_class, $list_class);
                    echo $get_grid_list_switcher; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
                ?>
        
                <div class="filtered-posts-loading <?php echo esc_attr($filter_update_animation); ?>"></div>
        
                <div class="dmach-grid-sizes divi-filter-archive-loop <?php echo esc_attr( implode( ' ', array_filter( $classes ) ) ); ?>"
                <?php self::echo_loop_grid_data_attributes( $data_attributes ); ?>
                <?php 
                    if ($loop_style == 'on' || $loop_style == 'shortcode') {
                        echo 'data-loop-var="' . esc_attr($data_loop_var_json) . '"';
                    }
                    if ($shortcodeName) {
                        $clean_shortcode = trim($shortcodeName, '[]');
                        echo "data-shortcode_name='".esc_attr($clean_shortcode)."'";
                    } 
                ?>
                <?php echo ($grid_layout == 'masonry') ? 'style="grid-auto-rows: 1px;"' : ''; ?>
            >
            <?php if ($no_posts_layout == "none") { ?>
                <div class="divi-filter-loop-container default-layout col-desk-<?php echo esc_attr( $columns )?> col-tab-<?php echo esc_attr( $columns_tablet )?> col-mob-<?php echo esc_attr( $columns_mobile )?>" <?php echo ($grid_layout == 'masonry')?'style="grid-auto-rows: 1px;"':'';?>>
                    <div class="no-results-layout" data-classes="<?php echo esc_attr($ul_classes); ?>">
                    <?php
                    echo wp_kses_post($no_posts_layout_text);
                    ?>
                    </div>
                </div>
                <?php
            } else {
                ?>
                <div class="divi-filter-loop-container default-layout col-desk-<?php echo esc_attr( $columns )?> col-tab-<?php echo esc_attr( $columns_tablet )?> col-mob-<?php echo esc_attr( $columns_mobile )?>" <?php echo ($grid_layout == 'masonry')?'style="grid-auto-rows: 1px;"':'';?>>
                    <div class="no-results-layout" data-classes="<?php echo esc_attr($ul_classes); ?>">
                    <?php
                     $layout = get_post( $no_posts_layout );
                     
                     // Render the layout using the helper function (handles do_blocks + class/CSS renaming)
                     $rendered = daf_render_divi_layout($layout->post_content, true);
                     
                     // Output the rendered HTML and styles
                     daf_output_layout_html($rendered['html']);
                     daf_output_layout_styles($rendered['styles']);

                    ?>
                    </div>
                </div>
                <?php
            }
            ?>
                </div>
            </div>
        <?php }
        // Restore the exact query/post context that existed before this module rendered.
        // Restore original queried-object and condition flags for late Theme Builder checks.
        if ( $original_wp_query instanceof WP_Query ) {
            $original_wp_query->query_vars = $original_wp_query_vars;
            $original_wp_query->query = $original_wp_query_query;
            $original_wp_query->request = $original_wp_query_request;
            $original_wp_query->queried_object = $original_queried_object;
            $original_wp_query->queried_object_id = $original_queried_object_id;
            $original_wp_query->is_archive = ! empty( $original_query_flags['is_archive'] );
            $original_wp_query->is_tax = ! empty( $original_query_flags['is_tax'] );
            $original_wp_query->is_category = ! empty( $original_query_flags['is_category'] );
            $original_wp_query->is_tag = ! empty( $original_query_flags['is_tag'] );
            $original_wp_query->is_post_type_archive = ! empty( $original_query_flags['is_post_type_archive'] );
            $original_wp_query->is_search = ! empty( $original_query_flags['is_search'] );
            $original_wp_query->is_home = ! empty( $original_query_flags['is_home'] );
            $original_wp_query->is_page = ! empty( $original_query_flags['is_page'] );
            $original_wp_query->is_single = ! empty( $original_query_flags['is_single'] );
            $original_wp_query->is_singular = ! empty( $original_query_flags['is_singular'] );
            if ( $original_wp_query_et_pb_blog_query_exists ) {
                $original_wp_query->et_pb_blog_query = $original_wp_query_et_pb_blog_query;
            } elseif ( property_exists( $original_wp_query, 'et_pb_blog_query' ) ) {
                unset( $original_wp_query->et_pb_blog_query );
            }
        }
        if ( $original_post instanceof \WP_Post ) {
            setup_postdata( $original_post );
        } else {
            wp_reset_postdata();
        }

        $data = ob_get_clean();
        


        /*******************************************
        *
        * End of rendering the module html output
        *
        *******************************************/

        
        $module_inner = HTMLUtility::render(
            [
                'tag'               => 'div',
                'attributes'        => [
                    'class' => 'et_pb_module_inner',
                ],
                'childrenSanitizer' => 'et_core_esc_previously',
                'children'          => $data,
            ]
        );

        $module_elements = $elements->style_components(
            [
                'attrName' => 'module',
            ]
        );

        $module_container_children = $module_elements . $module_inner;

        return Module::render(
            [
                // FE only.
                'orderIndex'          => $block->parsed_block['orderIndex'],
                'storeInstance'       => $block->parsed_block['storeInstance'],

                // VB equivalent.
                'attrs'               => $attrs,
                'elements'            => $elements,
                'id'                  => $block->parsed_block['id'],
                'moduleclass'     => 'et_pb_de_mach_archive_loop',
                'name'                => $block->block_type->name,
                'classnamesFunction'  => [ Renderer::class, 'module_classnames' ],
                'moduleCategory'      => $block->block_type->category,
                'stylesComponent'     => [ Styles::class, 'module_styles' ],
                'scriptDataComponent' => [ ScriptData::class, 'module_script_data' ],
                'children'            => $module_container_children,
            ]
        );

    }
    
    public static function module_classnames($args) {
        /** @var \ET\Builder\Packages\Module\Layout\Components\Classnames $classnames_instance */
        $classnames_instance = $args['classnamesInstance'];
        $attrs = $args['attrs'];
        $post_type = $attrs["post"]["advanced"]["type"]["desktop"]["value"] ?? ['auto-detect'];
        // Convert to array if string
        if ( ! is_array( $post_type ) ) {
            $post_type = array( $post_type );
        }
        $post_type = array_values( array_filter( $post_type, fn( $pt ) => mb_strlen( trim( $pt ) ) > 1 ) );
        $linkWholeGridNewTab = $attrs['loop']['advanced']["linkWholeGridNewTab"]["desktop"]["value"] ?? 'off';
        $loopStyle = $attrs['loop']['advanced']['loopStyle']['desktop']['value'] ?? 'on';
        $linkWholeGrid = $attrs['loop']['advanced']['linkWholeGrid']['desktop']['value'] ?? 'off';
        $mainLoop = $attrs['post']['advanced']['mainLoop']['desktop']['value'] ?? 'on';
        $buttonAlignment = $attrs['loop']['advanced']['buttonAlignment']['desktop']['value'] ?? 'justified';
        $equalHeight = $attrs['grid']['advanced']['equalHeight']['desktop']['value'] ?? 'off';
        $alignLastModule = $attrs['grid']['advanced']['alignLastModule']['desktop']['value'] ?? 'off';
        $enableLoadMore = $attrs['loadMore']['advanced']['enable']['desktop']['value'] ?? 'off';
        $listPosition = $attrs["listGrid"]["advanced"]["listPosition"]["desktop"]["value"] ?? 'left';
        $displayType = $attrs['post']['advanced']["displayType"]["desktop"]["value"] ?? 'default';
        $savedType = $attrs['post']['advanced']["savedType"]["desktop"]["value"] ?? 'wishlist';
        
        $enable_overlay = $attrs['loopTemplates']['advanced']["enableOverlay"]["desktop"]["value"] ?? 'off';
        $show_excerpt_list_view = $attrs['loopTemplates']['advanced']["showExcerptListView"]["desktop"]["value"] ?? 'off';
        $show_variations = $attrs['loopTemplates']['advanced']["enableVariations"]["desktop"]["value"] ?? 'off';

        if ($show_excerpt_list_view == 'on') {
            $classnames_instance->add('de-show-short-desc-list');
        }
        if ( $enable_overlay == 'on' ) {
            $classnames_instance->add('et_pb_has_overlay');
        }

        if ( $linkWholeGridNewTab == 'on' ) {
            $classnames_instance->add('link_whole_new_tab');
        }

        if ($mainLoop == 'on') {
            $classnames_instance->add('main-loop');
            $classnames_instance->add('main-archive-loop');
        }

        $classnames_instance->add('loadmore-align-' . $buttonAlignment);

        if ( $equalHeight == 'on' ) {
            $classnames_instance->add('same-height-cards');
        }

        if ( $alignLastModule == 'on' ) {
            $classnames_instance->add('align-last-module');
        }

        if ( $enableLoadMore == 'on' ) {
            $classnames_instance->add('loadmore-enabled');
        }
                
        $classnames_instance->add('load_more_' . $enableLoadMore); 

        if ($displayType == "wishlist") {
            $classnames_instance->add($savedType);
            $classnames_instance->add("wishlist_loop");
        }

        if ($displayType == "users_posts") {
            $classnames_instance->add("users_posts_loop");
        }
        
       
        if ($loopStyle == 'on') {

            $loopTemplates = $attrs['loop']['advanced']['loopTemplates']['desktop']['value'] ?? 'divi-blog';
            $variationImageChange = $attrs['loopTemplates']['advanced']['contentVisibility']['desktop']['value'] ?? 'hover';
            $sameHeight = $attrs['loopTemplates']['advanced']['sameHeight']['desktop']['value'] ?? 'on';
            $contentAlignment = $attrs['loopTemplates']['advanced']['contentAlignment']['desktop']['value'] ?? 'center_center';
            if ($loopTemplates == 'default-product' && $show_variations == 'on') {
                $classnames_instance->add('de-show-variations');
            }
            if ($loopTemplates == 'divi-blog') {
                $classnames_instance->add('et_pb_blog_grid');
            }
            if ($loopTemplates == 'image-background') {
                if($sameHeight == 'on') {
                    $classnames_instance->add('loop_template_same_height');
                }
                $classnames_instance->add('loop_template_content_alignment_' . $contentAlignment);
                $classnames_instance->add('content_visibility_' . $variationImageChange);
            }

            $classnames_instance->add('de_loop_' . $loopTemplates);
        }

        $gridStyle = $attrs['grid']['advanced']['style']['desktop']['value'] ?? 'grid';
        // list view
        if ($gridStyle == 'list') {
            $classnames_instance->add('de_db_list_view');
            $classnames_instance->add('de-list-view');
            
        }
        $classnames_instance->add('grid-layout-' . $gridStyle);
        if ($gridStyle == 'grid_list') {
            $classnames_instance->add('grid-layout-grid');
            
            $grid_list_default = $attrs['listGrid']['advanced']["defaultState"]["desktop"]["value"] ?? 'grid';
            //$classnames_instance->add('de-'.$grid_list_default.'-view');
            
            // get cookie divi_engine_grid_list_view
            $grid_list_view = $grid_list_default;
            if (isset($_COOKIE['divi_engine_grid_list_view'])) {
                $grid_list_view = isset( $_COOKIE['divi_engine_grid_list_view'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['divi_engine_grid_list_view'] ) ) : '';
            }
            $classnames_instance->add('de-' .$grid_list_view. '-view');
            $classnames_instance->add('de-position-' .$listPosition. '-view');
        }

        $classnames_instance->add('clearfix');

        $text_options_classnames = TextClassnames::get_alignment_classnames( $attrs['module']['advanced']['text'] ?? [] );
        if ( $text_options_classnames ) {
            $classnames_instance->add( $text_options_classnames, true );
        }
    }
}


// Call the init method to add the woocommerce class to the body
Renderer::init();
