<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// define path constant, if not already defined
if ( ! defined( 'DE_WPE_SETTINGS_PATH' ) ) {
    define( 'DE_WPE_SETTINGS_PATH', plugin_dir_path( __FILE__ ) );
}
// define URL constant, if not already defined
if ( ! defined( 'DE_WPE_SETTINGS_URL' ) ) {
    define( 'DE_WPE_SETTINGS_URL', plugin_dir_url( dirname( dirname( dirname( dirname( __FILE__ ) ) ) ) ) );
}

// Load the REST endpoint for product categories
require_once DE_WPE_SETTINGS_PATH . 'rest-endpoints/class-rest-endpoint.php';
// Load the REST endpoint for license management
require_once DE_WPE_SETTINGS_PATH . 'rest-endpoints/class-license-rest-endpoint.php';
// Load the REST endpoint for saving and getting settings
require_once DE_WPE_SETTINGS_PATH . 'rest-endpoints/class-settings-endpoint.php';

/**
 * Class Divi_Engine_Settings
 *
 * @since 1.0.0
 */

if ( ! class_exists( 'Divi_Engine_Settings' ) ) {

    class Divi_Engine_Settings {
        public function __construct() {
            add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
            add_action( 'admin_init', array( $this, 'register_settings' ) );
            add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_react_app' ) );
            add_action( 'admin_head', array( $this, 'admin_head_style' ) );
            register_activation_hook(__FILE__, array( $this, 'on_plugin_activation' ));
        }

        /**
         * Add settings page to the admin menu.
         */
        public function add_settings_page() {
            
            // Use plugin_dir_url(__FILE__) to get the URL to this directory, then append the image path
            $icon = DE_WPE_SETTINGS_URL . 'includes/settings/organization/divi-engine/images/dash-icon.svg';
            add_menu_page(
                __( 'Divi Engine Settings', 'divi-ajax-filter' ),
                __( 'Divi Engine', 'divi-ajax-filter' ),
                'manage_options',
                'divi-engine',
                array( $this, 'settings_page_content' ),
                $icon,
                100
            );
        }

        /**
         * Register settings for the plugin.
         */
        public function register_settings() {
            register_setting( 
                'divi_engine_options_group', 
                'divi_engine_options',
                array(
                    'sanitize_callback' => array( $this, 'sanitize_settings' )
                )
            );
        }

        /**
         * Sanitize settings before saving.
         *
         * @param array $input The input array to sanitize.
         * @return array The sanitized array.
         */
        public function sanitize_settings( $input ) {
            if ( ! is_array( $input ) ) {
                return array();
            }

            $sanitized = array();
            
            foreach ( $input as $key => $value ) {
                $key = sanitize_key( $key );
                
                if ( is_array( $value ) ) {
                    $sanitized[ $key ] = $this->sanitize_settings( $value );
                } else {
                    if ( filter_var( $value, FILTER_VALIDATE_URL ) ) {
                        $sanitized[ $key ] = esc_url_raw( $value );
                    } elseif ( is_numeric( $value ) ) {
                        $sanitized[ $key ] = is_float( $value ) ? floatval( $value ) : intval( $value );
                    } else {
                        $sanitized[ $key ] = sanitize_text_field( $value );
                    }
                }
            }
            
            return $sanitized;
        }

        /**
         * Render the settings page content.
         */
        public function settings_page_content() {
            // Run achievement initialization logic when the settings page is loaded
            $this->check_and_update_achievements();

            // Define endpoints
            $endpoints = array(
                'home' => admin_url('admin.php?page=divi-engine'),
            );
            ?>
            <div class="wrap">
                <div id="divi-engine-settings"></div>
                <?php foreach ($endpoints as $key => $url): ?>
                    <input type="hidden" id="de-endpoint-<?php echo esc_attr($key); ?>" value="<?php echo esc_url($url); ?>" />
                <?php endforeach; ?>
            </div>
            <?php
        }

        /**
         * Check and update achievements in the database.
         */
        public function check_and_update_achievements() {
            $incomplete_key = 'de_incomplete_achievements';
            $complete_key = 'de_complete_achievements';

            // Default achievement IDs
            $default_achievement_ids = [
                'plugin-setup',
                'customization',
            ];

            // Get existing achievements
            $incomplete_achievements = get_option($incomplete_key, []);
            $complete_achievements = get_option($complete_key, []);

            // Ensure achievements are arrays
            if (!is_array($incomplete_achievements)) {
                $incomplete_achievements = [];
            }
            if (!is_array($complete_achievements)) {
                $complete_achievements = [];
            }

            // Add missing achievement IDs to incomplete row
            foreach ($default_achievement_ids as $achievement_id) {
                if (!in_array($achievement_id, $complete_achievements, true) && !in_array($achievement_id, $incomplete_achievements, true)) {
                    $incomplete_achievements[] = $achievement_id;
                }
            }

            // Update the database
            update_option($incomplete_key, $incomplete_achievements);
        }

        /**
         * Hook into plugin activation.
         */
        public function on_plugin_activation() {
            $this->check_and_update_achievements();
        }

        /**
         * Add admin head style for menu icon.
         */
        public function admin_head_style() {
            echo '<style>.toplevel_page_divi-engine img {max-width: 16px;width: 100%; left: 9px;position: absolute;}</style>';
        }

        public function enqueue_react_app( $hook ) {

            $temp_js = DE_WPE_SETTINGS_URL . 'includes/settings/dist/settings-app.js';

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking admin page slug for conditional script enqueuing doesn't require nonce verification.
            if ( isset($_GET['page']) && sanitize_text_field( wp_unslash( $_GET['page'] ) ) === 'divi-engine' ) {
                // JS
                wp_enqueue_script(
                    'divi-engine-settings-app',
                    $temp_js ,
                    [ 'react', 'react-dom' ], // use WP's React
                    '1.1.1',
                    true
                );
                // wp_script_add_data('divi-engine-settings-app', 'type', 'module');

                // Pass WP data
                wp_localize_script(
                    'divi-engine-settings-app',
                    'diviEngineApiSettings',
                    [
                        'nonce'   => wp_create_nonce('wp_rest'),
                        'restUrl' => esc_url_raw(rest_url()),
                        'hasWoo'  => class_exists('WooCommerce'),
                        'settingsUrl' => DE_WPE_SETTINGS_URL,
                    ]
                );

                $typesense_configs = apply_filters('de_typesense_configs', array());
                
                wp_add_inline_script(
                    'divi-engine-settings-app',
                    'window.diviEngineSettingsObject = window.diviEngineSettingsObject || {};'
                    .'window.diviEngineSettingsObject.organization = "divi-engine";'
                    .'window.diviEngineSettingsObject.typesenseConfigs = '.wp_json_encode($typesense_configs).';',
                    'before'
                );
            }

            // Add custom CSS to resize the menu SVG icon
            add_action('admin_head', function() {
                echo '<style>
                    #adminmenu .toplevel_page_divi-engine .wp-menu-image img {
                            width: 20px;
                            padding: 0 !important;
                            position: absolute;
                            top: 50%;
                            transform: translateY(-50%);
                            left: 8px;
                    }
                </style>';
            });
        }

    }

    // Instantiate the class so it runs
    new Divi_Engine_Settings();

    // add_action('admin_menu', function() {
    //     global $menu;

    //     // Get the number of incomplete achievements
    //     $incomplete_achievements = get_option('de_incomplete_achievements', []);
    //     $count = is_array($incomplete_achievements) ? count($incomplete_achievements) : 0;

    //     // Find the Divi Engine menu item and add the red circle with the count
    //     foreach ($menu as &$menu_item) {
    //         if ($menu_item[2] === 'divi-ajax-filter') {
    //             if ($count > 0) {
    //                 $menu_item[0] .= " <span class='update-plugins count-$count'>$count</span>";
    //             }
    //             break;
    //         }
    //     }
    // });
}
