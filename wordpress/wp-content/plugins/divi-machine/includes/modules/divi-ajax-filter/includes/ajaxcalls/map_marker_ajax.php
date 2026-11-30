<?php
if (!defined('ABSPATH')) exit;

/**
 * Bootstrap Divi Builder for AJAX calls
 */
if (!function_exists('daf_ajax_bootstrap_divi_builder')) {
    function daf_ajax_bootstrap_divi_builder() {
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

/**
 * Render a Divi library layout properly
 */
if (!function_exists('daf_ajax_render_divi_layout')) {
    function daf_ajax_render_divi_layout($layout_id) {
        $post = get_post($layout_id);

        if (!$post instanceof WP_Post) {
            return '';
        }

        // Bootstrap Divi Builder if needed
        daf_ajax_bootstrap_divi_builder();

        $layout_content = $post->post_content;
        $rendered       = '';

        // Try et_builder_render_layout first (preferred for Divi layouts)
        if (function_exists('et_builder_render_layout')) {
            $rendered = et_builder_render_layout($layout_content);
        }

        // Fallback to do_shortcode
        if (empty($rendered)) {
            $rendered = do_shortcode($layout_content);
        }

        // Final fallback to the_content filter
        if (empty($rendered)) {
            $rendered = apply_filters('the_content', $layout_content);
        }

        return is_string($rendered) ? $rendered : '';
    }
}

if ( ! function_exists( 'ajax_marker_layout_ajax_handler' ) ) {

function ajax_marker_layout_ajax_handler(){

    global $post;

    if (!check_ajax_referer('filter_object', 'security')) {
        wp_send_json_error('Nonce verification failed');
    }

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
    $cache_key = 'daf_cache_key_filter_ajax_marker_layout_' . md5( json_encode( $all_post_data ) );

    $daf_cache_setting = get_option( 'daf_cache_settings', false );
    $daf_cache = isset( $daf_cache_setting['daf_cache'] ) ? $daf_cache_setting['daf_cache'] : 'true';

    if($daf_cache === 'on' || $daf_cache === 'true'){
        // Try to retrieve cached data
        $cached_result = daf_get_cache( $cache_key );
        if ( $cached_result !== false ) {
            echo wp_json_encode( $cached_result );
            exit;
        }
    }
    
    $post_id_get = isset($_POST['post_id'])?sanitize_text_field( wp_unslash( $_POST['post_id'] ) ):'';
    $tooltip_layout = isset($_POST['tooltip_layout'])?sanitize_text_field( wp_unslash( $_POST['tooltip_layout'] ) ):'';
    $tooltip_type = isset($_POST['tooltip_type'])? sanitize_text_field( wp_unslash( $_POST['tooltip_type'] ) ):'';
    $post_type = isset($_POST['post_type'])?sanitize_text_field( wp_unslash( $_POST['post_type'] ) ):'';
    $post_type = explode(',', $post_type);

    // $post   = get_post( $post_id );

    $post_id_get_array = explode( ',', $post_id_get );


    $args = array(
        'post_type' => $post_type,
        'post__in' => $post_id_get_array,
        'orderby' => 'post__in',
        'posts_per_page' => -1
    );

    query_posts( $args ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- Legacy; TODO: refactor to WP_Query

    $array_content_pass_to_js = array();

    if( have_posts() ) :
        // run the loop
        while( have_posts() ):
            the_post();
            $get_the_id = $post->ID;

            if ( $tooltip_type == 'layout' ) {
                // Use proper Divi layout rendering for library layouts
                $content = daf_ajax_render_divi_layout( $tooltip_layout );
            } else {
                // For shortcode type, execute the shortcode
                daf_ajax_bootstrap_divi_builder();
                $content = do_shortcode('[' . stripcslashes($tooltip_layout) . ']');
            }
            
            // Capture per-post styles (Divi 4/5 compatibility)
            $post_styles = '';
            if ( class_exists( '\\ET\\Builder\\FrontEnd\\Module\\Style' ) ) {
                $post_styles = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module', 'post' );
                \ET\Builder\FrontEnd\Module\Style::reset();
            } elseif ( class_exists( 'ET_Builder_Element' ) ) {
                $post_styles = ET_Builder_Element::get_style();
                ET_Builder_Element::clean_internal_modules_styles( false );
            }
            
            // Transform class names for map marker tooltips to match CSS
            // IMPORTANT: Do this BEFORE appending styles to avoid double transformation
            $content = preg_replace( '/et_pb_([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $content );
            $content = preg_replace( '/et_pb_([a-z_]+)_(\d+)( |")/', 'et_pb_df_ml_${1}_${2}${3}', $content );
            
            // Append inline styles to content AFTER content transformation
            if ( !empty( $post_styles ) ) {
                $post_styles = preg_replace('/\.et_pb_([a-z_]+)_(\d+)/', '.et_pb_df_ml_${1}_${2}', $post_styles);
                $content .= '<style type="text/css">' . $post_styles . '</style>';
            }
            
            $array_content_pass_to_js[$get_the_id] = $content;
        endwhile;
    endif;

    // Capture Divi's generated styles (Divi 4/5 compatibility)
    $internal_style = '';
    if ( class_exists( '\\ET\\Builder\\FrontEnd\\Module\\Style' ) ) {
        $internal_style = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module', 'post' );
        \ET\Builder\FrontEnd\Module\Style::reset();
    } elseif ( class_exists( 'ET_Builder_Element' ) ) {
        $internal_style = ET_Builder_Element::get_style();
        ET_Builder_Element::clean_internal_modules_styles( false );
    }

    $css_output = '';
    if ( $internal_style ) {
        // Clean up Divi-specific CSS prefixes
        $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l .et_pb_section ", "", $internal_style);
        $cleaned_styles = str_replace("body.woocommerce.et-db #et-boc .et-l ", "", $cleaned_styles);
        $cleaned_styles = str_replace("body.et-db #page-container #et-boc .et-l ", "", $cleaned_styles);
        $cleaned_styles = str_replace("body #page-container .et_pb_section ", "", $cleaned_styles);
        $cleaned_styles = str_replace(".et-db #et-boc .et-l .et_pb_section ", "", $cleaned_styles);
        $cleaned_styles = str_replace(".et-db #et-boc .et-l ", "", $cleaned_styles);

        // Transform class names for map marker tooltips
        $temp_styles = $cleaned_styles;
        $temp_styles = preg_replace('/et_pb_([a-z_]+)_(\d+)_tb_body/', 'et_pb_df_ml_${1}_${2}_tb_body', $temp_styles);
        $temp_styles = preg_replace('/et_pb_([a-z_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_df_ml_${1}_${2}${3}', $temp_styles);

        $cleaned_styles = preg_replace('/\.et_pb_([a-z_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ml_${1}_${2}_tb_body', $cleaned_styles);
        $cleaned_styles = preg_replace('/\.et_pb_([a-z_]+)_(\d+)( |"|\.|,|:)/', 'body.et-db #et-boc .et-l .et_pb_df_ml_${1}_${2}${3}', $cleaned_styles);

        $cleaned_styles = $temp_styles . ' ' . $cleaned_styles;

        $css_output = sprintf(
            '<style type="text/css" class="dmach_ajax_marker_styles">%s</style>',
            $cleaned_styles
        );
    }

    $result['css_output'] = $css_output;
    $result['content'] = function_exists( 'divi_ajax_filter_esc_previously' )
        ? divi_ajax_filter_esc_previously( $array_content_pass_to_js )
        : $array_content_pass_to_js;
    $result['post_ids'] = $post_id_get_array;

    wp_reset_postdata();

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $result, $daf_cache_expiry);
    }

    wp_send_json($result);
    wp_die();
}

add_action("wp_ajax_ajax_marker_layout_ajax_handler", "ajax_marker_layout_ajax_handler");
add_action("wp_ajax_nopriv_ajax_marker_layout_ajax_handler", "ajax_marker_layout_ajax_handler");

}
