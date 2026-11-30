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

if ( ! class_exists( 'WP_Enhanced_Settings' ) ) {

	class WP_Enhanced_Settings {

		public function __construct() {
			define( 'WPE_SETTINGS_PATH', plugin_dir_path( __FILE__ ) );
			define( 'WPE_SETTINGS_URL', plugin_dir_url( __FILE__ ) );

			add_action( 'admin_menu', array( $this, 'admin_menu' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
			add_action( 'admin_head', array( $this, 'admin_head_style' ) );

			require_once WPE_SETTINGS_PATH . 'rest-endpoints/class-settings-endpoint.php';
			require_once WPE_SETTINGS_PATH . 'rest-endpoints/class-license-rest-endpoint.php';
			require_once WPE_SETTINGS_PATH . 'rest-endpoints/class-rest-endpoint.php';
		}

		public function admin_menu() {
            $icon = DE_WPE_SETTINGS_URL . 'includes/settings/organization/wp-enhanced/images/dash-icon.svg';
			
			add_menu_page(
				__( 'WP Enhanced Settings', 'divi-ajax-filter' ),
				__( 'WP Enhanced', 'divi-ajax-filter' ),
				'manage_options',
				'wp-enhanced',
				array( $this, 'admin_page' ),
				$icon,
				100
			);
		}

		public function admin_page() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! isset( $_GET['page'] ) || sanitize_text_field( wp_unslash( $_GET['page'] ) ) !== 'wp-enhanced' ) {
				return;
			}

			echo '<div id="wp-enhanced-settings" data-organization="wp-enhanced"></div>';
		}

		public function admin_enqueue_scripts() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! isset( $_GET['page'] ) || sanitize_text_field( wp_unslash( $_GET['page'] ) ) !== 'wp-enhanced' ) {
				return;
			}

			// Add admin style for menu icon (ensure style is loaded)
			wp_enqueue_style( 'wp-enhanced-admin-style', false );
			$custom_css = '.toplevel_page_wp-enhanced img { max-width: 16px; width: 100%; }';
			wp_add_inline_style( 'wp-enhanced-admin-style', $custom_css );

			wp_enqueue_script(
				'wp-enhanced-settings',
				WPE_SETTINGS_URL . '../../dist/settings-app.js',
				array( 'wp-element' ),
				'1.1.1',
				true
			);

			wp_add_inline_script(
				'wp-enhanced-settings',
				'window.React = window.React || ( window.wp && window.wp.element ); window.ReactDOM = window.ReactDOM || ( window.wp && window.wp.element );',
				'before'
			);

			wp_localize_script(
				'wp-enhanced-settings',
				'diviEngineApiSettings',
				array(
					'restUrl' => rest_url(),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
				)
			);

			// Merge both localize calls and add typesenseConfigs
			$typesense_configs = apply_filters('wpe_typesense_configs', array());
			wp_add_inline_script(
				'wp-enhanced-settings',
				'window.diviEngineSettingsObject = window.diviEngineSettingsObject || {};
				window.diviEngineSettingsObject.organization = "wp-enhanced";
				window.diviEngineSettingsObject.typesenseConfigs = ' . wp_json_encode($typesense_configs) . ';',
				'before'
			);
		}

		public function admin_head_style() {
			echo '<style>.toplevel_page_wp-enhanced img {max-width: 16px;width: 100%; left: 9px;position: absolute;}</style>';
		}
	}

	new WP_Enhanced_Settings();

}
