<?php
/**
 * MemberPress Compatibility for Divi Ajax Filter
 *
 * Fixes an issue where MemberPress content protection incorrectly blocks
 * AJAX filter/sort requests even when the user has proper access.
 * 
 * Problem: When users with MemberPress access filter or sort content using
 * Divi Ajax Filter via REST API, MemberPress blocks the request showing
 * "access denied" even though the user has access on initial page load.
 *
 * Solution: MemberPress's content protection filter runs during REST API
 * requests, but the user IS authenticated via browser session cookies.
 * Since the initial page load showed the content (proving access), we
 * allow our REST API endpoints to bypass the content replacement filter.
 *
 * @since 4.0.19
 * @link https://memberpress.com/docs/filter-hooks-in-memberpress/
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class DAF_MemberPress_Compat
 *
 * Handles MemberPress content protection compatibility for Divi Ajax Filter REST API endpoints.
 */
class DAF_MemberPress_Compat {

    /**
     * REST API route prefixes that should bypass MemberPress content protection.
     *
     * @var array
     */
    private static $allowed_routes = array(
        '/wp-json/divi-ajax-filter/',
        '/wp-json/divi-machine/',
        '/wp-json/divi-bodycommerce/',
    );

    /**
     * Initialize the compatibility hooks.
     */
    public static function init() {
        // Only add hooks if MemberPress is active
        if ( ! self::is_memberpress_active() ) {
            return;
        }

        // Hook into MemberPress's content protection filter
        // Priority 5 to run before MemberPress's default handlers
        add_filter( 'mepr_pre_run_rule_content', array( __CLASS__, 'maybe_bypass_protection' ), 5, 3 );
        
        // Also hook into mepr-pre-run-rule-content (alternative filter name in some versions)
        add_filter( 'mepr-pre-run-rule-content', array( __CLASS__, 'maybe_bypass_protection' ), 5, 3 );

        // Debug logging
        if ( function_exists( 'daf_debug_log' ) ) {
            daf_debug_log( 'memberpress-compat', 'MemberPress compatibility initialized' );
        }
    }

    /**
     * Check if MemberPress is active.
     *
     * @return bool True if MemberPress is active.
     */
    private static function is_memberpress_active() {
        return defined( 'MEPR_VERSION' ) || class_exists( 'MeprOptions' ) || class_exists( 'MeprRule' );
    }

    /**
     * Check if the current request is a Divi Ajax Filter REST API request.
     *
     * @return bool True if this is a DAF REST API request.
     */
    private static function is_daf_rest_request() {
        // Check if this is a REST API request
        if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
            return false;
        }

        // Get the request URI
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

        if ( empty( $request_uri ) ) {
            return false;
        }

        // Check if the request URI matches any of our allowed routes
        foreach ( self::$allowed_routes as $route ) {
            if ( strpos( $request_uri, $route ) !== false ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Maybe bypass MemberPress content protection for Divi Ajax Filter REST API requests.
     *
     * Only bypasses when the request is a DAF REST call, the user is logged in (same session
     * as initial page load), and no specific post is being checked. When MemberPress is
     * checking a specific post, we do not bypass so that subscription/capability rules
     * are still enforced.
     *
     * @param bool   $protect Whether to protect the content (true = protect, false = allow).
     * @param object $post    The post object being checked.
     * @param string $uri     The URI being accessed.
     * @return bool Modified protection status.
     */
    public static function maybe_bypass_protection( $protect, $post = null, $uri = '' ) {
        if ( ! self::is_daf_rest_request() ) {
            return $protect;
        }

        // Do not bypass for unauthenticated users.
        if ( ! is_user_logged_in() ) {
            return $protect;
        }

        // When MemberPress is checking a specific post, do not bypass so that
        // subscription entitlement and capability rules are enforced.
        if ( $post && is_object( $post ) && isset( $post->ID ) ) {
            return $protect;
        }

        // Debug logging
        if ( function_exists( 'daf_debug_log' ) ) {
            $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
            daf_debug_log( 'memberpress-compat', 'Bypassing MemberPress protection for DAF REST request', array(
                'request_uri' => $request_uri,
                'post_id'     => $post ? ( is_object( $post ) ? $post->ID : $post ) : 'N/A',
                'user_id'     => get_current_user_id(),
            ) );
        }

        return false;
    }

    /**
     * Add an admin notice about MemberPress compatibility.
     * Can be used for debugging or to inform admins.
     */
    public static function admin_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Only show if MemberPress is active
        if ( ! self::is_memberpress_active() ) {
            return;
        }

        // Check if we should show the notice (e.g., via a transient or option)
        $show_notice = get_transient( 'daf_mepr_compat_notice' );
        if ( ! $show_notice ) {
            return;
        }

        ?>
        <div class="notice notice-info is-dismissible">
            <p>
                <strong>Divi Ajax Filter:</strong> 
                MemberPress compatibility mode is active. AJAX filtering and sorting now works correctly with protected content.
            </p>
        </div>
        <?php
        
        // Delete the transient after showing
        delete_transient( 'daf_mepr_compat_notice' );
    }
}

// Initialize the compatibility class
add_action( 'plugins_loaded', array( 'DAF_MemberPress_Compat', 'init' ), 25 );

