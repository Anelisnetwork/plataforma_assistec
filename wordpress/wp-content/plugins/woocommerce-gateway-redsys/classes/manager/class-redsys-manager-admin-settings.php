<?php
/**
 * Admin settings UI for the Redsys Manager app API.
 *
 * Renders the "Behaviors towards the APP" section inside the Redsys advanced
 * settings tab (WooCommerce -> Settings -> Redsys Advanced Settings). The
 * section is delegated from Redsys_Advanced_Settings the same way the
 * Agentic Commerce section delegates to its own classes.
 *
 * All options are opt-in with safe defaults (everything OFF) so the existing
 * installed base is not affected in any way until a merchant enables the API.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_Admin_Settings' ) ) :

	/**
	 * Class Redsys_Manager_Admin_Settings
	 */
	final class Redsys_Manager_Admin_Settings {

		const SECTION_SLUG = 'app_manager';

		/**
		 * Render the section fields.
		 *
		 * @return void
		 */
		public static function render() {
			if ( ! function_exists( 'woocommerce_admin_fields' ) ) {
				return;
			}
			woocommerce_admin_fields( self::get_settings() );
		}

		/**
		 * Save the section fields.
		 *
		 * Nonce is verified upstream by Redsys_Advanced_Settings::save_settings()
		 * via check_admin_referer( 'woocommerce-settings' ); capability is
		 * enforced by WooCommerce for the settings screen itself.
		 *
		 * @return void
		 */
		public static function save() {
			if ( ! function_exists( 'woocommerce_update_options' ) ) {
				return;
			}

			/**
			 * Fires before the Redsys Manager settings are saved.
			 *
			 * @since 31.1.0
			 */
			do_action( 'redsys_manager_before_save_settings' );

			woocommerce_update_options( self::get_settings() );

			/**
			 * Fires after the Redsys Manager settings are saved.
			 *
			 * @since 31.1.0
			 */
			do_action( 'redsys_manager_after_save_settings' );
		}

		/**
		 * Settings fields shown by woocommerce_admin_fields.
		 *
		 * @return array
		 */
		private static function get_settings() {
			$settings = array(
				array(
					'title' => esc_html__( 'Behaviors towards the APP', 'woocommerce-redsys' ),
					'type'  => 'title',
					'desc'  => esc_html__( 'Controls how this store behaves towards the Mac management app. The API is opt-in: while disabled, the app cannot connect to this store. Requires HTTPS and an active license.', 'woocommerce-redsys' ),
					'id'    => 'redsys_manager_settings_title',
				),
				array(
					'title'   => esc_html__( 'Enable the app API', 'woocommerce-redsys' ),
					'type'    => 'checkbox',
					'default' => 'no',
					'desc'    => esc_html__( 'Allow the Mac app to connect to this store (namespace redsys-manager/v1). Disabled by default.', 'woocommerce-redsys' ),
					'id'      => 'redsys_manager_enabled',
				),
				array(
					'title'   => esc_html__( 'Allow refunds for the Customer service profile', 'woocommerce-redsys' ),
					'type'    => 'checkbox',
					'default' => 'no',
					'desc'    => esc_html__( 'If disabled, refunds from the app are restricted to the Administrator profile.', 'woocommerce-redsys' ),
					'id'      => 'redsys_manager_allow_refunds_atencion',
				),
				array(
					'title'    => esc_html__( 'Minimum app version', 'woocommerce-redsys' ),
					'type'     => 'text',
					'default'  => '',
					'desc_tip' => esc_html__( 'Leave empty to accept any app version. Change it only if support instructs you.', 'woocommerce-redsys' ),
					'id'       => 'redsys_manager_min_app_version',
				),
				array(
					'title'             => esc_html__( 'API requests per minute (per employee)', 'woocommerce-redsys' ),
					'type'              => 'number',
					'default'           => '300',
					'desc_tip'          => esc_html__( 'Rate limit applied PER USER, never per IP: several employees sharing the same connection do not affect each other. Set 0 to disable the limit. Default: 300.', 'woocommerce-redsys' ),
					'id'                => 'redsys_manager_rate_limit',
					'custom_attributes' => array(
						'min'  => '0',
						'step' => '1',
					),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'redsys_manager_settings_end',
				),
			);

			/**
			 * Filter the Redsys Manager settings fields.
			 *
			 * Lets extensions add behavior toggles to the
			 * "Behaviors towards the APP" section.
			 *
			 * @since 31.1.0
			 *
			 * @param array $settings WooCommerce settings fields array.
			 */
			return (array) apply_filters( 'redsys_manager_settings_fields', $settings );
		}
	}

endif;
