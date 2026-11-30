<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'DE_DMACH_CodeAutoUpdate' ) ) {
    class DE_DMACH_CodeAutoUpdate {
        /** URL to check for updates, this is where the index.php script goes */
        public $api_url;

        private $slug;
        public $plugin;

        public function __construct( $api_url, $slug, $plugin ) {
            $this->api_url = $api_url;
            $this->slug    = $slug;
            $this->plugin  = $plugin;
        }

        public function check_for_plugin_update( $checked_data ) {
            if ( ! is_object( $checked_data ) || ! isset( $checked_data->response ) ) {
                return $checked_data;
            }

            $request_string = $this->DE_DMACH_prepare_request( 'plugin_update' );
            if ( $request_string === false ) {
                return $checked_data;
            }

            // Start checking for an update
            $request_uri = $this->api_url . '?' . http_build_query( $request_string, '', '&' );

            // Check if cached
            $data = get_site_transient( DE_DMACH_PRODUCT_ID . '-check_for_plugin_update_' . md5( $request_uri ) );

            // Allow manual force-check
            if ( isset( $_GET['force-check'] ) && sanitize_text_field( wp_unslash( $_GET['force-check'] ) ) === '1' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $data = false;
            }

            if ( $data === false ) {
                $data = wp_safe_remote_get(
                    $request_uri,
                    array(
                        'timeout' => 20,
                    )
                );

                if ( is_wp_error( $data ) || ( isset( $data['response']['code'] ) && (int) $data['response']['code'] !== 200 ) ) {
                    return $checked_data;
                }

                set_site_transient( DE_DMACH_PRODUCT_ID . '-check_for_plugin_update_' . md5( $request_uri ), $data, 60 * 60 * 4 );
            }

            $response_block = json_decode( $data['body'] );

            if ( ! is_array( $response_block ) || count( $response_block ) < 1 ) {
                return $checked_data;
            }

            // Retrieve the last message within the $response_block
            $response_block = $response_block[ count( $response_block ) - 1 ];
            $response       = isset( $response_block->message ) ? $response_block->message : '';

            // Feed the update data into WP updater
            if ( is_object( $response ) && ! empty( $response ) ) {
                $response = $this->postprocess_response( $response );
                $checked_data->response[ $this->plugin ] = $response;
            }

            return $checked_data;
        }

        private function postprocess_response( $response ) {
            // Include slug and plugin data
            $response->slug   = $this->slug;
            $response->plugin = $this->plugin;

            // If sections are being set
            if ( isset( $response->sections ) ) {
                $response->sections = (array) $response->sections;
            }

            // If banners are being set
            if ( isset( $response->banners ) ) {
                $response->banners = (array) $response->banners;
            }

            // If icons being set, convert to array
            if ( isset( $response->icons ) ) {
                $response->icons = (array) $response->icons;
            }

            return $response;
        }

        public function plugins_api_call( $def, $action, $args ) {
            if ( ! is_object( $args ) || ! isset( $args->slug ) || $args->slug !== $this->slug ) {
                return $def;
            }

            $request_string = $this->DE_DMACH_prepare_request( $action, $args );
            if ( $request_string === false ) {
                return new WP_Error(
                    'plugins_api_failed',
                    __( 'An error occurred when trying to identify the plugin.', 'divi-machine' ) .
                    '&lt;/p> &lt;p>&lt;a href=&quot;?&quot; onclick=&quot;document.location.reload(); return false;&quot;>' .
                    __( 'Try again', 'divi-machine' ) . '&lt;/a>'
                );
            }

            $request_uri = $this->api_url . '?' . http_build_query( $request_string, '', '&' );
            $data        = wp_remote_get( $request_uri );

            if ( is_wp_error( $data ) || ( isset( $data['response']['code'] ) && (int) $data['response']['code'] !== 200 ) ) {
                return new WP_Error(
                    'plugins_api_failed',
                    __( 'An Unexpected HTTP Error occurred during the API request.', 'divi-machine' ) .
                    '&lt;/p> &lt;p>&lt;a href=&quot;?&quot; onclick=&quot;document.location.reload(); return false;&quot;>' .
                    __( 'Try again', 'divi-machine' ) . '&lt;/a>',
                    is_wp_error( $data ) ? $data->get_error_message() : ''
                );
            }

            $response_block = json_decode( $data['body'] );
            // Retrieve the last message within the $response_block
            $response_block = $response_block[ count( $response_block ) - 1 ];
            $response       = isset( $response_block->message ) ? $response_block->message : null;

            if ( is_object( $response ) && ! empty( $response ) ) {
                // Include slug and plugin data
                $response->slug     = $this->slug;
                $response->plugin   = $this->plugin;
                $response->sections = isset( $response->sections ) ? (array) $response->sections : array();
                $response->banners  = isset( $response->banners ) ? (array) $response->banners : array();

                return $response;
            }

            return $def;
        }

        public function DE_DMACH_prepare_request( $action, $args = array() ) {
            global $wp_version;

            // Keep your existing licence class name
            $license_data = DE_DMACH_licence::get_licence_data();

            return array(
                'woo_sl_action'     => $action,
                'version'           => DE_DMACH_VERSION,
                'product_unique_id' => DE_DMACH_PRODUCT_ID,
                'licence_key'       => ! empty( $license_data['key'] ) ? $license_data['key'] : '',
                'domain'            => DE_DMACH_INSTANCE,
                'wp-version'        => $wp_version,
            );
        }
    }
}

if ( ! function_exists( 'DE_DMACH_run_updater' ) ) {
    function DE_DMACH_run_updater() {
        static $instance = null;
        if ( $instance ) {
            return;
        }

        if ( ! is_admin() ) {
            return;
        }

        $instance = new DE_DMACH_CodeAutoUpdate(
            DE_DMACH_APP_API_URL,
            'divi-machine',
            'divi-machine/divi-machine.php'
        );

        add_filter( 'pre_set_site_transient_update_plugins', array( $instance, 'check_for_plugin_update' ) );
        add_filter( 'plugins_api', array( $instance, 'plugins_api_call' ), 10, 3 );
    }

    add_action( 'plugins_loaded', 'DE_DMACH_run_updater', 1 );
}