<?php
if (!defined('ABSPATH')) exit;

if ( ! function_exists( 'divi_filter_get_post_modal_ajax_handler' ) ) {

function divi_filter_get_post_modal_ajax_handler() {

    global $post;

    $post_ids = array();
    $modal_layout = array();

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
    $cache_key = 'daf_cache_key_filter_get_post_modal_ajax_' . md5( json_encode( $all_post_data ) );
    $daf_cache_setting = get_option('daf_cache_settings', false);
    $daf_cache = isset($daf_cache_setting['daf_cache']) ? $daf_cache_setting['daf_cache'] : 'true';
    if($daf_cache === 'on' || $daf_cache === 'true'){
        // Try to retrieve cached data
        $cached_result = daf_get_cache($cache_key);
        if ($cached_result !== false) {
            echo json_encode($cached_result);
            exit;
        }
    }

    // prepare our arguments for the query
    if (isset($_POST['post_ids'])) {
        $post_ids = json_decode(stripslashes(sanitize_text_field(wp_unslash($_POST['post_ids']))));
    }
    
    $post_type = isset($_POST['post_type']) ? sanitize_text_field(wp_unslash($_POST['post_type'])) : '';

    if ( isset($_POST['modal_layout']) ) {
        $modal_layout =  json_decode(stripslashes(sanitize_text_field(wp_unslash($_POST['modal_layout'])))); 
    }

    if ( isset($_POST['modal_postype']) ) {
        $modal_postype =  json_decode(stripslashes(sanitize_text_field(wp_unslash($_POST['modal_postype'])))); 
    }

    $result = array();

    ob_start();

    foreach( $post_ids as $modal_index => $post_array ) {

        if (isset($modal_postype[$modal_index])) {
            if ($modal_postype[$modal_index] == "auto") {
                // Auto-detect post type from the first post ID (for single page usage)
                if (!empty($post_array) && !empty($post_array[0])) {
                    $detected_post_type = get_post_type($post_array[0]);
                    if ($detected_post_type) {
                        $post_type = $detected_post_type;
                    }
                }
            } else {
                $post_type = $modal_postype[$modal_index];
            }
        }

        // Fallback: if post_type is still empty, detect from first post ID
        if (empty($post_type) && !empty($post_array) && !empty($post_array[0])) {
            $post_type = get_post_type($post_array[0]);
        }

        $args = array(
            'post_type' => $post_type,
            'post__in' => (array)$post_array,
            'posts_per_page' => -1
        );

        // Use query_posts to properly set up global $post context for Divi modules
        query_posts($args); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts

        if (have_posts()):
            // run the loop
            while (have_posts()):
                the_post();
                $modal_content = apply_filters('the_content', get_post_field('post_content', $modal_layout[$modal_index]));

                $modal_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_dmach_ajax_modal_${1}_${2}_tb_body', $modal_content);
                $modal_content = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |")/', 'et_pb_dmach_ajax_modal_${1}_${2}${3}', $modal_content);

                $result['content']['show_modal_' . $modal_layout[$modal_index] . '_' . get_the_ID() ] = $modal_content;
            endwhile;
        endif;
        wp_reset_query();
    }

    $internal_style = false;
    if( class_exists( 'ET_Builder_Element' ) ) {
        // retrieve the styles for the modules
        $internal_style = ET_Builder_Element::get_style();
        // reset all the attributes after we retrieved styles
        // ET_Builder_Element::clean_internal_modules_styles( false );
    }
    $et_pb_rendering_column_content = false;

    // append styles
    if ($internal_style) {
?>
    <div class="dmach-modal-styles">
<?php
        $cleaned_styles = str_replace('#page-container', '#dmach-modal-wrapper', $internal_style);
        $cleaned_styles = str_replace('.et-db', '', $cleaned_styles);
        $cleaned_styles = str_replace('#et-boc .et-l', '', $cleaned_styles);
        $cleaned_styles = preg_replace('/et_pb_([a-z|_]+)_(\d+)_tb_body/', 'et_pb_dmach_ajax_modal_${1}_${2}_tb_body', $cleaned_styles, -1);
        $cleaned_styles = preg_replace('/et_pb_([a-z|_]+)_(\d+)( |"|\.|,|:)/', 'et_pb_dmach_ajax_modal_${1}_${2}${3}', $cleaned_styles, -1);

        printf('<style type="text/css" class="dmach_ajax_modal_styles">
              %1$s
            </style>', divi_ajax_filter_esc_previously($cleaned_styles)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>
    </div>
<?php
    }

    $css_output = ob_get_contents();
    ob_end_clean();

    $result['css_output'] = $css_output;

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $result, $daf_cache_expiry);
    }

    wp_send_json($result);

    wp_die();

}

add_action('wp_ajax_divi_filter_get_post_modal_ajax_handler', 'divi_filter_get_post_modal_ajax_handler');
add_action('wp_ajax_nopriv_divi_filter_get_post_modal_ajax_handler', 'divi_filter_get_post_modal_ajax_handler');

}
