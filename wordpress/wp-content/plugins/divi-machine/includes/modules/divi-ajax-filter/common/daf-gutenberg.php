<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$loop_parts = glob( DE_DF_PATH . 'common/Shared/post-loop-query/loop-parts/*/*/*.php' );
$loop_parts_2 = glob( DE_DF_PATH . 'common/Shared/post-loop-query/loop-parts/*/*.php' );
$loop_parts = array_merge( $loop_parts, $loop_parts_2 );
foreach ( (array) $loop_parts as $loop_part ) {
    if ( $loop_part ) {
        require_once $loop_part;
    }
}

$loop_parts3 = glob( DE_DF_PATH . 'common/Shared/post-loop-templates/loop-style/*/*.php' );
foreach ( (array) $loop_parts3 as $loop_part ) {
    if ( $loop_part ) {
        require_once $loop_part;
    }
}

if(!function_exists('divi_ajax_filter_get_post_loop_query')){
    require_once DE_DF_PATH . 'common/Shared/post-loop-query/REST.php';
}

// if(!function_exists('de_af_get_archive_loop')){
//     require_once DE_DF_PATH . 'divi/divi-5/server/Modules/ArchiveLoop/REST.php';
// }


// $module_files = glob( DE_DF_PATH . 'common/Shared/Modules/*/*.php' );

// // Load custom Divi Builder modules
// foreach ( (array) $module_files as $module_file ) {
//     if ( $module_file ) {
        
//         $rest_file = dirname($module_file) . '/REST.php';

//         if (file_exists($rest_file)) {
//             require_once $rest_file;
//         }

//     }
// }

$shared_rest_files_1 = glob( DE_DF_PATH . 'common/Shared/*/*/*.php' );
$shared_rest_files_2 = glob( DE_DF_PATH . 'common/Shared/*/*.php' );

$shared_rest_files = array_merge($shared_rest_files_1, $shared_rest_files_2);

foreach ( (array) $shared_rest_files as $shared_rest_file ) {
    if ( $shared_rest_file ) {
        require_once $shared_rest_file;
    }
}

if ( ! function_exists( 'validate_fpi_render_taxonomy_filter_type' ) ) {
    function validate_fpi_render_taxonomy_filter_type( $taxonomy_filter_type ) {
        $allowed = array(  'only_parents',  'all_cat_sub' );

        if ( in_array( $taxonomy_filter_type, $allowed, true ) ) {
            return $taxonomy_filter_type;
        }
        return 'all_cat_sub';
    }
}

if ( ! function_exists( 'divi_ajax_filter_maybe_convert_to_utf_8' ) ){
    function divi_ajax_filter_maybe_convert_to_utf_8( $string ) {
        if ( function_exists( 'mb_convert_encoding' ) ) {
            return mb_convert_encoding( $string, 'UTF-8' );
        }
    
        return $string;
    }
}

if ( ! function_exists( 'divi_ajax_filter_get_the_term_list' ) ){
    function divi_ajax_filter_get_the_term_list( $separator = '', $show_categories_count = 'off' ) {
        $id       = get_the_ID();
        $taxonomy = divi_ajax_filter_get_category_taxonomy( get_post_type( $id ));

        if ( $taxonomy ) {
            $terms = get_the_terms( $id, $taxonomy );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                $links = [];
                foreach ( $terms as $term ) {
                    $name = esc_html( $term->name );

                    if ( $show_categories_count === 'on' ) {
                        $name .= ' <span class="count">(' . intval( $term->count ) . ')</span>';
                    }

                    $term_link = get_term_link( $term );

                    if ( ! is_wp_error( $term_link ) ) {
                        $links[] = '<a href="' . esc_url( $term_link ) . '" rel="tag">' . $name . '</a>';
                    }
                }

                // Wrap comma in span for styling
                $output = '';
                $total = count( $links );
                foreach ( $links as $index => $link ) {
                    $output .= $link;
                    if ( $index < $total - 1 ) {
                        $output .= '<span class="comma">, </span>';
                    }
                }

                return $output;
            }
        }
    }
}


if ( ! function_exists( 'divi_ajax_filter_get_category_taxonomy' ) ){
    function divi_ajax_filter_get_category_taxonomy( $post_type, $show_categories_count = 'off' ) {
        // Address common cases.
        switch ( $post_type ) {
            case 'page':
                return false;
            case 'post':
                return 'category';
            case 'project':
                return 'project_category';
            case 'product':
                return 'product_cat';
        }
    
        // Unknown post_type, guess the taxonomy.
        $taxonomies = get_object_taxonomies( $post_type, 'names' );
    
        foreach ( array( 'category', 'cat' ) as $pattern ) {
            $matches = preg_grep( '/' . $pattern . '$/', $taxonomies );
            if ( ! empty( $matches ) ) {
                return reset( $matches );
            }
        }
    
        // Fallback: no match found
        return false;
    }
}

if ( ! function_exists( 'divi_ajax_filter_esc_previously' ) ) {
    function divi_ajax_filter_esc_previously( $passthru ) {

        // For arrays, recursively escape each element
        if ( is_array( $passthru ) ) {
            return array_map( 'divi_ajax_filter_esc_previously', $passthru );
        }

        // For objects, convert to JSON
        if ( is_object( $passthru ) ) {
            return wp_json_encode( $passthru );
        }

        // If Divi's escaping function exists, use it.
        if ( function_exists( 'et_core_esc_previously' ) ) {
            return wp_kses_post( et_core_esc_previously( $passthru ) );
        }

        // For normal text or HTML strings
        if ( is_string( $passthru ) ) {
            return wp_kses_post( $passthru );
        }

        // Default fallback
        return esc_html( (string) $passthru );
    }
}

if ( ! function_exists( 'divi_ajax_filter_intentionally_unescaped' ) ){
    function divi_ajax_filter_intentionally_unescaped( $passthru, $excuse ) {
        // Add valid excuses as they arise
        $valid_excuses = array(
            'cap_based_sanitized',
            'fixed_string',
            'react_jsx',
            'html',
            'underscore_template',
        );

        if ( ! in_array( $excuse, $valid_excuses ) ) {
            _doing_it_wrong( __FUNCTION__, esc_html__( 'This is not a valid excuse to not escape the passed value.', 'divi-machine' ), esc_html( wp_get_theme()->get('Version') ) );
        }

        return $passthru;
    }
}

if ( ! function_exists( 'divi_ajax_filter_esc_wp' ) ){
    function divi_ajax_filter_esc_wp( $passthru ) {
        return $passthru;
    }
}

if ( ! function_exists( 'product_details_wrapper_start' ) ){
    function product_details_wrapper_start() {
        echo "<div class='de_db_product_details'>";
    }
}

if ( ! function_exists( 'product_details_wrapper_end' ) ){
    function product_details_wrapper_end() {
        echo "</div>";
    }
}

if ( ! function_exists( 'product_image_wrapper_start' ) ){
    function product_image_wrapper_start() {
        echo "<div class='de_db_product_image'><span class='et_shop_image'>";
    }
}

if ( ! function_exists( 'product_image_wrapper_end' ) ){
    function product_image_wrapper_end() {
        echo "<span class='et_overlay'></span></span></div>";
    }
}

if ( ! function_exists( 'product_image_wrapper_with_overlay_end' ) ){
    function product_image_wrapper_with_overlay_end($enable_overlay, $loop_templates_overlay_icon) {
        if ( ! empty( $enable_overlay ) && $enable_overlay === 'on' ) {
            echo "<span class='et_overlay'>" . wp_kses_post( $loop_templates_overlay_icon ) . "</span>";
        }
        echo "</span></div>";
    }
}

if ( ! function_exists( 'divi_ajax_filter_handle_animation_data' ) ){
    function divi_ajax_filter_handle_animation_data( $element_data = false ) {
        static $data         = array();
        static $data_classes = array();

        if ( ! $element_data ) {
            return $data;
        }

        // This should not be possible but let's be safe
        if ( empty( $element_data['class'] ) ) {
            return;
        }

        // Prevent duplication animation data entries created by global modules
        if ( in_array( $element_data['class'], $data_classes ) ) {
            return;
        }

        $data[]         = divi_ajax_filter_esc_previously( $element_data );
        $data_classes[] = divi_ajax_filter_esc_previously( $element_data['class'] );
    }
}

if ( ! function_exists( 'daf_render_svg_from_array' ) ){
    function daf_render_svg_from_array($svgArray) {
        if (empty($svgArray['props'])) {
            return '';
        }

        $xmlns = isset($svgArray['props']['xmlns']) ? $svgArray['props']['xmlns'] : 'http://www.w3.org/2000/svg';
        $viewBox = isset($svgArray['props']['viewBox']) ? $svgArray['props']['viewBox'] : '0 0 24 24';

        $childProps = $svgArray['props']['children']['props'] ?? [];

        if (empty($childProps['d'])) {
            return '';
        }

        $d = $childProps['d'];

        $attributes = '';
        $attributeMap = [
            'fillRule' => 'fill-rule',
            'clipRule' => 'clip-rule',
        ];

        foreach ($attributeMap as $key => $svgAttr) {
            if (!empty($childProps[$key])) {
                $attributes .= sprintf(' %s="%s"', esc_attr($svgAttr), esc_attr($childProps[$key]));
            }
        }

        return sprintf(
            '<svg xmlns="%s" viewBox="%s"><path d="%s"%s /></svg>',
            esc_attr($xmlns),
            esc_attr($viewBox),
            esc_attr($d),
            $attributes
        );
    }
}
if( ! function_exists( 'daf_modify_product_add_to_cart_text' ) ){
    function daf_modify_product_add_to_cart_text( $read_more_text ) {
        add_filter( 'woocommerce_product_add_to_cart_text', function( $text, $product ) use ( $read_more_text ) {
            if ( ! $product->is_in_stock() ) {
                // Change text for out of stock products - using esc_html instead of translation since $read_more_text is already translated
                $text = esc_html( $read_more_text );
            }
            return $text;
        }, 10, 2 );
    }
}
if ( ! function_exists( 'daf_cart_button' ) ){
    function daf_cart_button($buttonIcon, $buttonPlace, $buttonBgVideo, $show_add_to_cart = 'on', $show_variations = 'off', $button_fullwidth = 'off',$read_more_text='Read More') {
        global $product;

        if ( empty( $product ) ) {
            return;
        }
         // Always get the label dynamically (it will return "Read more", "Add to cart", etc.)
        $label = esc_html( $product->add_to_cart_text() );
        // If the product is NOT purchasable or out of stock — show Read More button
        $backVideo = '';
        if(!empty($buttonBgVideo)){
            echo '<div class="daf-video-background-container"><div class="daf-content-overlay">';

            $backVideo = '<video autoplay muted loop playsinline class="daf-background-video">';
                foreach ( $buttonBgVideo as $source ) :
                    $backVideo .= '<source src="'.esc_url( $source['src'] ).'" type="'.esc_attr( $source['type'] ).'">';
                endforeach;
            $backVideo .= '</video>';
        }
        if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {            
            $url     = esc_url( get_permalink( $product->get_id() ) );
            $classes = 'button product_type_simple et_pb_button';
            $svg     = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                            <path d="M10.6 6L9.4 7l4.6 5-4.6 5 1.2 1 5.4-6z"></path>
                        </svg>';

            echo sprintf(
                '<a href="%1$s" class="%2$s" rel="nofollow" style="position: relative;">%3$s %4$s%5$s</a>',
                esc_url( $url ),
                esc_attr( $classes ),
                esc_html( $read_more_text ),
                wp_kses_post( $svg ),
                wp_kses_post( $backVideo )
            );

            if ( ! empty( $buttonBgVideo ) ) {
                echo '</div></div>';
            }

            return;
        }


        if ($show_add_to_cart !== 'on' && $show_variations !== 'on') {
			return;
		}

        if ( $show_variations === 'on' && $product->is_type( 'variable' ) ) {
			woocommerce_template_single_add_to_cart();
		}
        else {
            $product_id = $product->get_id();
            $url        = esc_url( $product->add_to_cart_url() );
            $label      = esc_html( $product->add_to_cart_text() );
            $classes    = implode( ' ', array_filter( array(
                'et_pb_button',
                'button',
                'add_to_cart_button',
                $product->is_purchasable() && $product->is_in_stock() ? 'ajax_add_to_cart' : '',
                $button_fullwidth == 'on' ? 'et_pb_button_fullwidth' : '',
            ) ) );

            // Icon placement logic
            if ( $buttonPlace === 'left' ) {
                $button_content = $buttonIcon . ' ' . $label;
            } elseif ( $buttonPlace === 'right' ) {
                $button_content = $label . ' ' . $buttonIcon;
            } else {
                $button_content = $label;
            }

            echo sprintf(
                '<a href="%1$s" data-product_id="%2$d" class="%3$s">%4$s%5$s</a>',
                esc_url( $url ),
                esc_attr( $product_id ),
                esc_attr( $classes ),
                wp_kses_post( $button_content ),
                wp_kses_post( $backVideo )
            );
        }

        if(!empty($buttonBgVideo)){
            echo '</div></div>';
        }
    }
}

if ( ! function_exists( 'daf_listTaxonomies' ) ){
    function daf_listTaxonomies($args, &$new_categories = array()) {

        $tax_order = '';

        if ( isset( $args['tax_order'] ) && $args['tax_order'] == 'numeric' ){
            $tax_order = $args['tax_order'];
            unset( $args['tax_order'] );
        }
        
        $categories = get_terms($args);

        if (is_wp_error($categories)) {
            return;
        }

        if ( $tax_order == 'numeric' ) {
            usort( $categories, function($a, $b) {
                return strnatcmp( $a->name, $b->name );
            });
        }

        if( !is_wp_error( $categories ) ) {
            foreach( $categories as $category ) {
                $new_categories[] = $category;
                $args['parent'] = $category->term_id;

                if ( $tax_order == 'numeric' ) {
                    $args['tax_order'] = 'numeric';
                }

                daf_listTaxonomies($args, $new_categories);
            }
        }
    }
}

/**
 * Add class 'sub_cat_collapsible' for different filters
 */
if ( ! function_exists( 'add_collapsible_class_for_sub_cat' ) ){
    function add_collapsible_class_for_sub_cat($classnames_instance) {
        if (is_object($classnames_instance)) {
            $classnames_instance->add('sub_cat_collapsible');
        }
        elseif (is_array($classnames_instance)) {
            $classnames_instance[] = 'sub_cat_collapsible';
        }
        return $classnames_instance;
    }
}

/**
 * Add class 'sub_cat_collapsible' for different filters
 */
if ( ! function_exists( 'add_divi_sub_cat_collapsible_class' ) ){
    function add_divi_sub_cat_collapsible_class($classnames_instance) {
        if (is_object($classnames_instance)) {
            $classnames_instance->add('sub_cat_collapsible');
        }
        elseif (is_array($classnames_instance)) {
            $classnames_instance[] = 'sub_cat_collapsible';
        }
        return $classnames_instance;
    }
}

/**
 * Add class 'hide_this' for different filters
 */
if ( ! function_exists( 'add_hide_class_for_filters' ) ){
    function add_hide_class_for_filters($classnames_instance) {
        // Don't add hide_this for range filters - they don't have discrete options to count
        $is_range_filter = false;
        if (is_object($classnames_instance)) {
            // Check if this is a range filter by looking for the is_range_filter class
            if (method_exists($classnames_instance, 'has')) {
                $is_range_filter = $classnames_instance->has('is_range_filter');
            } elseif (method_exists($classnames_instance, 'contains')) {
                $is_range_filter = $classnames_instance->contains('is_range_filter');
            }
        } elseif (is_array($classnames_instance)) {
            $is_range_filter = in_array('is_range_filter', $classnames_instance, true);
        }
        
        // Only add hide_this if it's not a range filter
        if (!$is_range_filter) {
            if (is_object($classnames_instance)) {
                $classnames_instance->add('hide_this');
            }
            elseif (is_array($classnames_instance)) {
                $classnames_instance[] = 'hide_this';
            }
        }
        return $classnames_instance;
    }
}

/**
 * Add class 'no-avail-term' for product attributes
 */
if ( ! function_exists( 'add_divi_hide_for_no_avail_class' ) ){
    function add_divi_hide_for_no_avail_class($classnames_instance) {
        if (is_object($classnames_instance)) {
            $classnames_instance->add('divi-hide');
            $classnames_instance->add('no-avail-terms');
        }
        elseif (is_array($classnames_instance)) {
            $classnames_instance[] = 'divi-hide';
            $classnames_instance[] = 'no-avail-terms';
        }
        return $classnames_instance;
    }
}

if ( ! function_exists( 'daf_mime_content_type_from_url' ) ) {
    function daf_mime_content_type_from_url( $url ) {
        $ext = strtolower( pathinfo( $url, PATHINFO_EXTENSION ) );
        switch ( $ext ) {
            case 'mp4':
            case 'm4v':
                return 'video/mp4';
            case 'webm':
                return 'video/webm';
            case 'ogg':
            case 'ogv':
                return 'video/ogg';
            default:
                return null;
        }
    }
}

if ( ! function_exists( 'daf_url_exists' ) ) {
    function daf_url_exists( $url ) {
        $headers = @get_headers( $url );
        return is_array( $headers ) && strpos( $headers[0], '200' ) !== false;
    }
}


if ( !function_exists('divi_filter_reg_block_editor_enqueue_scripts') ) {
/**
 * Registers all necessary scripts and styles for range slider and date range picker.
 * These will be conditionally enqueued later in the editor only when needed.
 */  
  function divi_filter_reg_block_editor_enqueue_scripts() {
      
    wp_register_script( 'divi-filter-rangeSlider-js', DE_DF_PLUGIN_URL.'js/ion.rangeSlider.min.js', array( 'jquery' ), DE_DF_VERSION, true );
    wp_register_style( 'divi-filter-rangeSlider-css', DE_DF_PLUGIN_URL. 'css/ion.rangeSlider.min.css' , array(), DE_DF_VERSION, 'all' );

    wp_register_script( 'divi-filter-moment-js', false, array( 'moment' ), DE_DF_VERSION, true );
    
    wp_localize_script(
    'moment',
    'diviFilter',
    [
        'de_df_plugin_url' => DE_DF_PLUGIN_URL.'js/divi-filter.min.js',
        'de_df_select2_js_url' => DE_DF_PLUGIN_URL.'js/select2.min.js',
        'de_df_select2_css_url' => DE_DF_PLUGIN_URL.'css/select2.min.css',
        'de_df_daterangepicker_js_url' => DE_DF_PLUGIN_URL.'js/daterangepicker.js',
        'de_df_daterangepicker_css_url' => DE_DF_PLUGIN_URL.'css/daterangepicker.css',
        'de_df_ion_rangeSlider_js_url' => DE_DF_PLUGIN_URL.'js/ion.rangeSlider.min.js',
        'de_df_ion_rangeSlider_css_url' => DE_DF_PLUGIN_URL.'css/ion.rangeSlider.min.css',
    ]
    );

    wp_register_script( 'divi-filter-daterange-js', DE_DF_PLUGIN_URL.'js/daterangepicker.js', array( 'jquery', 'moment' ), DE_DF_VERSION, true );
    wp_register_style( 'divi-filter-daterange-css', DE_DF_PLUGIN_URL. 'css/daterangepicker.css' , array(), DE_DF_VERSION, 'all' );
    
  }
  
  add_action( 'admin_enqueue_scripts', 'divi_filter_reg_block_editor_enqueue_scripts' );    
}

if ( !function_exists('divi_filter_enqueue_block_editor_assets') ) {
    /**
     * Enqueues registered scripts/styles only if the 'filter-posts-item' block is present in the editor.
     */
    function divi_filter_enqueue_block_editor_assets() {
        if ( ! is_admin() ) {
            return;
        }

        $current_screen = get_current_screen();

        // Ensure we're on a post editor screen
        if ( ! $current_screen || $current_screen->base !== 'post' ) {
            return;
        }

        global $post;

        // Ensure post is available and supports block checking
        if ( ! $post instanceof WP_Post || ! has_block( 'divi-ajax-filter/filter-posts-item', $post ) ) {
            return;
        }

        // Enqueue only if our block is used
        wp_enqueue_script( 'divi-filter-rangeSlider-js' );
        wp_enqueue_style( 'divi-filter-rangeSlider-css' );

        wp_enqueue_script( 'divi-filter-moment-js' );
        wp_enqueue_script( 'divi-filter-daterange-js' );
        wp_enqueue_style( 'divi-filter-daterange-css' );
        

    }
    add_action( 'enqueue_block_editor_assets', 'divi_filter_enqueue_block_editor_assets' );
}

if ( !function_exists('convert_js_format_to_php') ) {
    function convert_js_format_to_php($js_format) {
        $replacements = [
            'YYYY' => 'Y',
            'YY'   => 'y',
            'MMMM' => 'F',
            'MMM'  => 'M',
            'MM'   => 'm',
            'M'    => 'n',
            'DD'   => 'd',
            'D'    => 'j',
            'dddd' => 'l',
            'ddd'  => 'D',
            'A'    => 'A',
            'a'    => 'a',
            'HH'   => 'H',
            'H'    => 'G',
            'hh'   => 'h',
            'h'    => 'g',
            'mm'   => 'i',
            'ss'   => 's',
        ];
        return strtr($js_format, $replacements);
    }
}

$acf_fields = array();
// check if acf_get_field_groups() function exists
if ( function_exists( 'acf_get_field_groups' ) ) {
    $field_groups = acf_get_field_groups();
} else {
    $field_groups = array();
}

foreach ( $field_groups as $group ) {
    // DO NOT USE here: $fields = acf_get_fields($group['key']);
    // because it causes repeater field bugs and returns "trashed" fields
    $fields = get_posts(array(
        'posts_per_page'   => -1,
        'post_type'        => 'acf-field',
        'orderby'          => 'menu_order',
        'order'            => 'ASC',
        'post_parent'      => $group['ID'],
        'post_status'      => 'any',
        'update_post_meta_cache' => false
    ));

    foreach ( $fields as $field ) {
        $parent_object = get_post( $field->post_parent );
        $acf_name_arg = $field->post_excerpt;
  
        if ( $parent_object->post_type == 'acf-field' ) {
            $acf_parent = get_field_object( $parent_object->post_name );
            if ( $acf_parent['type'] == 'group' ) {
                $acf_name_arg = $acf_parent['name'] . '_' . $acf_name_arg;
            }
        }
        $acf_fields[$field->post_name] = $acf_name_arg;
    }
}

// array of filters (field key => field name)
$GLOBALS['my_query_filters'] = $acf_fields;

if ( ! function_exists( 'dmach_parse_tax_query' ) ) {
	add_action( 'parse_tax_query', 'dmach_parse_tax_query', 10 );
	function dmach_parse_tax_query( $query ) {
		if ( function_exists( 'dedmach_bootstrap_my_query_filters_global' ) ) {
			dedmach_bootstrap_my_query_filters_global();
		}
		if ( isset( $_GET['filter'] ) && $_GET['filter'] == "true" ) { // phpcs:ignore
        $post_type = isset($query->query_vars['post_type'])?$query->query_vars['post_type']:''; 
        if ( !empty( $post_type ) ){
            if ( !is_array( $post_type ) ) {
                $post_type = array( $post_type );
            }
            $categories_array = array();
            foreach( $post_type as $i => $type ) {
                if ( $type == 'post' ) {
                    $categories_array[] = 'category';
                } else {
                    $categories_array[] = $type . '_category';  
                }            
            }
            foreach ($query->tax_query->queries as $key => $tax_query) {
                if (!($categories_array)) {
                    if (in_array( $tax_query['taxonomy'], $categories_array )) {
                        if (isset($tax_query['taxonomy'])) {
                            if (!isset($GLOBALS['my_query_filters']['tax_query']) || !in_array($tax_query['taxonomy'], $GLOBALS['my_query_filters']['tax_query'])) {
                                unset($query->tax_query->queries[$key]);
                            }
                        }
                    }
                }
            }
		}
	}
	}
}
