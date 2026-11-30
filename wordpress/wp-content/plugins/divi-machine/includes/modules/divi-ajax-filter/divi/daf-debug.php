<?php
/**
 * Debug Helper Functions for Divi Ajax Filter
 * 
 * Enable debug mode by adding ?daf_debug=1 to the URL (admin only)
 * Debug logs will be written to wp-content/debug.log
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Check if debug mode is enabled
 * 
 * Requires admin privileges (manage_options capability) for security.
 * 
 * @return bool
 */
function daf_is_debug_enabled() {
    static $debug_enabled = null;
    
    if ( $debug_enabled === null ) {
        $debug_enabled = false;
        
        // Security: Only allow admins to enable debug mode
        // Check if user system is initialized before checking capabilities
        if ( ! function_exists( 'wp_get_current_user' ) || ! current_user_can( 'manage_options' ) ) {
            return false;
        }
        
        if ( isset( $_GET['daf_debug'] ) && $_GET['daf_debug'] == '1' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $debug_enabled = true;
        }
        
        if ( ! $debug_enabled && isset( $_COOKIE['daf_debug'] ) && $_COOKIE['daf_debug'] == '1' ) {
            $debug_enabled = true;
        }
        
        if ( ! $debug_enabled && isset( $_POST['daf_debug'] ) && $_POST['daf_debug'] == '1' ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $debug_enabled = true;
        }
        
        if ( ! $debug_enabled && isset( $_SERVER['HTTP_REFERER'] ) ) {
            $referer = sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
            if ( strpos( $referer, 'daf_debug=1' ) !== false ) {
                $debug_enabled = true;
            }
        }
    }
    
    return $debug_enabled;
}

/**
 * Log debug message to wp-content/debug.log
 * 
 * @param string $category Category of the log (e.g., 'init', 'query', 'ajax', 'url-params')
 * @param string $message Log message
 * @param mixed $data Optional data to log
 */
function daf_debug_log( $category, $message, $data = null ) {
    if ( ! daf_is_debug_enabled() ) {
        return;
    }
    
    $timestamp = current_time( 'Y-m-d H:i:s' );
    $log_message = sprintf( '[DAF][%s][%s] %s', $timestamp, strtoupper( $category ), $message );
    
    if ( $data !== null ) {
        if ( is_array( $data ) || is_object( $data ) ) {
            $log_message .= ' | Data: ' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES );
        } else {
            $log_message .= ' | Data: ' . $data;
        }
    }
    
    error_log( $log_message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
}

/**
 * Log URL parameters on page load
 */
function daf_debug_log_url_params() {
    if ( ! daf_is_debug_enabled() ) {
        return;
    }
    
    $url_params = array();
    foreach ( $_GET as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( $key !== 'daf_debug' ) {
            $url_params[ $key ] = sanitize_text_field( $value ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
    }
    
    if ( ! empty( $url_params ) ) {
        daf_debug_log( 'url-params', 'URL parameters detected', $url_params );
    } else {
        daf_debug_log( 'url-params', 'No URL parameters detected' );
    }
}
add_action( 'wp', 'daf_debug_log_url_params', 1 );

/**
 * Enable JavaScript debug mode by setting window.DE_DAF_DEBUG
 */
function daf_enable_js_debug_mode() {
    if ( ! daf_is_debug_enabled() ) {
        return;
    }
    
    ?>
    <script type="text/javascript">
        window.DE_DAF_DEBUG = true;
        document.cookie = 'daf_debug=1; path=/; max-age=3600';
        console.log('[DAF] Debug mode enabled via ?daf_debug=1');
        console.log('[DAF] Debug cookie set for AJAX/REST requests');
        console.log('[DAF] Use dafCopyDebug() to copy debug log to clipboard');
        console.log('[DAF] Use dafDumpDebug() to view debug log');
    </script>
    <?php
}
add_action( 'wp_head', 'daf_enable_js_debug_mode', 1 );

/**
 * Log when filter AJAX handler is called
 */
function daf_debug_log_ajax_entry() {
    if ( ! daf_is_debug_enabled() ) {
        return;
    }
    
    $post_data = array();
    foreach ( $_POST as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ( in_array( $key, array( 'security', 'action' ), true ) ) {
            continue;
        }
        
        if ( is_array( $value ) ) {
            $post_data[ $key ] = 'array(' . count( $value ) . ' items)';
        } elseif ( strlen( $value ) > 100 ) {
            $post_data[ $key ] = substr( $value, 0, 100 ) . '... (truncated)';
        } else {
            $post_data[ $key ] = $value;
        }
    }
    
    daf_debug_log( 'ajax', 'Filter AJAX handler called', $post_data );
}

/**
 * Log query args before WP_Query execution
 * 
 * @param array $args WP_Query arguments
 */
function daf_debug_log_query_args( $args ) {
    if ( ! daf_is_debug_enabled() ) {
        return;
    }
    
    $log_data = array(
        'post_type' => isset( $args['post_type'] ) ? $args['post_type'] : 'not set',
        'posts_per_page' => isset( $args['posts_per_page'] ) ? $args['posts_per_page'] : 'not set',
        'paged' => isset( $args['paged'] ) ? $args['paged'] : 'not set',
    );
    
    if ( isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
        $tax_count = 0;
        foreach ( $args['tax_query'] as $tax ) {
            if ( is_array( $tax ) && isset( $tax['taxonomy'] ) ) {
                $tax_count++;
            }
        }
        $log_data['tax_query_count'] = $tax_count;
    }
    
    if ( isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ) {
        $meta_count = 0;
        foreach ( $args['meta_query'] as $meta ) {
            if ( is_array( $meta ) && isset( $meta['key'] ) ) {
                $meta_count++;
            }
        }
        $log_data['meta_query_count'] = $meta_count;
    }
    
    daf_debug_log( 'query', 'WP_Query args prepared', $log_data );
}
