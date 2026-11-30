<?php
/**
 * Redsys Advanced Settings
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 23.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'Redsys_Advanced_Settings' ) ) {
	/**
	 * Redsys Advanced Settings.
	 */
	class Redsys_Advanced_Settings {
		/**
		 * Initialize the settings.
		 */
		public static function init() {
			add_filter( 'woocommerce_settings_tabs_array', array( __CLASS__, 'add_settings_tab' ), 50 );
			add_action( 'woocommerce_settings_tabs_redsys_advanced', array( __CLASS__, 'settings_tab' ) );
			add_action( 'woocommerce_settings_save_redsys_advanced', array( __CLASS__, 'save_settings' ) );
			add_action( 'woocommerce_sections_redsys_advanced', array( __CLASS__, 'output_sections' ) );
			add_action( 'woocommerce_admin_field_redsysradiopatern', __CLASS__ . '::redsys_radio_pattern' );
			add_action( 'woocommerce_admin_field_redsysradioborder', __CLASS__ . '::redsys_radio_border' );
			add_action( 'woocommerce_admin_field_redsysradiomcenter', __CLASS__ . '::redsys_radio_mcenter' );
			add_action( 'woocommerce_admin_field_redsysradioframe', __CLASS__ . '::redsys_radio_frame' );
			add_action( 'woocommerce_admin_field_redsysconditionalrules', array( 'Redsys_Conditional_Rules', 'render_rules_builder' ) );
			add_action( 'woocommerce_settings_after_redsys_advanced', array( __CLASS__, 'redsys_print_clear_token_button' ) );
			add_action( 'wp_ajax_redsys_clear_google_oauth_token', array( __CLASS__, 'clear_google_oauth_token' ) );
		}
		/**
		 * Add a new settings tab to the WooCommerce settings tabs array.
		 *
		 * @param array $settings_tabs Array of WooCommerce setting tabs.
		 */
		public static function add_settings_tab( $settings_tabs ) {
			$settings_tabs['redsys_advanced'] = esc_html__( 'Redsys Advanced', 'woocommerce-redsys' );
			return $settings_tabs;
		}
		/**
		 * Uses the WooCommerce admin fields API to output settings via the @see woocommerce_admin_fields() function.
		 */
		public static function settings_tab() {
			global $current_section;
			if ( 'agentic_commerce' === $current_section ) {
				if ( class_exists( 'Redsys_ACP_Admin_Settings' ) ) {
					Redsys_ACP_Admin_Settings::render_tab();
				}
				if ( class_exists( 'Redsys_UCP_Admin_Settings' ) ) {
					Redsys_UCP_Admin_Settings::render();
				}
				if ( class_exists( 'Redsys_A2A_Admin_Settings' ) ) {
					Redsys_A2A_Admin_Settings::render();
				}
				return;
			}
			if ( 'app_manager' === $current_section ) {
				if ( class_exists( 'Redsys_Manager_Admin_Settings' ) ) {
					Redsys_Manager_Admin_Settings::render();
				}
				return;
			}
			if ( 'apps_plugins' === $current_section ) {
				if ( class_exists( 'Redsys_Apps_Plugins_Admin_Settings' ) ) {
					Redsys_Apps_Plugins_Admin_Settings::render();
				}
				return;
			}
			woocommerce_admin_fields( self::get_settings( $current_section ) );
		}
		/**
		 * Save settings.
		 */
		public static function save_settings() {
			global $current_section;
			$sections      = self::get_sections();
			$first_section = array_keys( $sections )[0];
			if ( '' === $current_section ) {
				$current_section = $first_section;
			}

			check_admin_referer( 'woocommerce-settings' );

			// Conditional rules have their own save logic.
			if ( 'conditional_rules' === $current_section ) {
				Redsys_Conditional_Rules::handle_save();
				return;
			}

			// Agentic Commerce delegates the save to the ACP/UCP admin classes,
			// which know which option ids belong to each protocol.
			if ( 'agentic_commerce' === $current_section ) {
				if ( class_exists( 'Redsys_ACP_Admin_Settings' ) ) {
					Redsys_ACP_Admin_Settings::save_tab();
				}
				if ( class_exists( 'Redsys_UCP_Admin_Settings' ) ) {
					Redsys_UCP_Admin_Settings::save();
				}
				if ( class_exists( 'Redsys_A2A_Admin_Settings' ) ) {
					Redsys_A2A_Admin_Settings::save();
				}
				return;
			}

			// Mac app API ("Behaviors towards the APP") delegates to its own class.
			if ( 'app_manager' === $current_section ) {
				if ( class_exists( 'Redsys_Manager_Admin_Settings' ) ) {
					Redsys_Manager_Admin_Settings::save();
				}
				return;
			}

			// "Apps and Plugins" is a read-only informational section: nothing to save.
			if ( 'apps_plugins' === $current_section ) {
				return;
			}

			// Obtener los valores actuales de las claves y del refresh token.
			$current_client_id     = get_option( 'redsys_imap_google_client_id' );
			$current_client_secret = get_option( 'redsys_imap_google_client_secret' );
			$current_refresh_token = get_option( 'redsys_imap_google_refresh_token' );

			// Obtener los nuevos valores enviados desde el formulario.
			$new_client_id     = isset( $_POST['redsys_imap_google_client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['redsys_imap_google_client_id'] ) ) : '';
			$new_client_secret = isset( $_POST['redsys_imap_google_client_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['redsys_imap_google_client_secret'] ) ) : '';

			// Si las claves han cambiado, revocar el refresh token (si existe) y borrarlo.
			if ( $new_client_id !== $current_client_id || $new_client_secret !== $current_client_secret ) {
				if ( ! empty( $current_refresh_token ) ) {
					$revoked = self::redsys_revoke_google_token( $current_refresh_token );
				}
				delete_option( 'redsys_imap_google_refresh_token' );
			}

			// Actualizar las opciones con los nuevos valores.
			woocommerce_update_options( self::get_settings( $current_section ) );

			// Si estamos en la sección IMAP y se ha seleccionado Google IMAP y está activado, se intenta la conexión.
			if ( 'imap' === $current_section ) {
				$enabled   = get_option( 'redsys_imap_enabled' );
				$imap_type = get_option( 'redsys_imap_type' );
				if ( 'yes' === $enabled && 'google' === $imap_type ) {
					$client_id          = get_option( 'redsys_imap_google_client_id' );
					$client_secret      = get_option( 'redsys_imap_google_client_secret' );
					$refresh_token      = get_option( 'redsys_imap_google_refresh_token' );
					$connection_success = Redsys_Imap_Connection::test_google_oauth_connection( $client_id, $client_secret, $refresh_token );
					if ( $connection_success ) {
						update_option( 'redsys_imap_google_connected', 'yes' );
					} else {
						update_option( 'redsys_imap_google_connected', 'no' );
					}
				}
			}
		}
		/**
		 * Revoca un token de Google.
		 *
		 * @param string $token El token a revocar.
		 * @return bool True si se revocó correctamente, false en caso de error.
		 */
		public static function redsys_revoke_google_token( $token ) {
			$revoke_url = 'https://accounts.google.com/o/oauth2/revoke?token=' . rawurlencode( $token );
			$response   = wp_remote_get( $revoke_url );
			if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
				return true;
			}
			return false;
		}
		/**
		 * Output the sections
		 */
		public static function output_sections() {
			global $current_section;
			$sections = self::get_sections();
			if ( empty( $sections ) ) {
				return;
			}
			echo '<ul class="subsubsub">';
			$array_keys = array_keys( $sections );
			foreach ( $array_keys as $id ) {
				echo '<li><a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=redsys_advanced&section=' . sanitize_title( $id ) ) ) . '" class="' . ( $current_section === $id ? 'current' : '' ) . '">' . esc_html( $sections[ $id ] ) . '</a> ' . ( end( $array_keys ) === $id ? '' : '|' ) . ' </li>';
			}
			echo '</ul><br class="clear" />';
			echo '
			<style>
			.radio_redsys{
				display: none !important;
			}
			.label_redsys {
				opacity: 0.2;
				padding-left: 12px;
			}
			label {
				cursor: pointer;
			}
			.radio_redsys:checked + label {
				opacity: 1;
			}
			</style>';
		}
		/**
		 * Get sections
		 */
		public static function get_sections() {
			$sections = array(
				''                        => esc_html__( 'General', 'woocommerce-redsys' ),
				'push_notifications'      => esc_html__( 'Push Notifications', 'woocommerce-redsys' ),
				'sequential_invoice'      => esc_html__( 'Sequential invoice number', 'woocommerce-redsys' ),
				'qr_codes'                => esc_html__( 'QR Codes', 'woocommerce-redsys' ),
				'saved_cards'             => esc_html__( 'Saved Cards (Tokenization)', 'woocommerce-redsys' ),
				'order_status_management' => esc_html__( 'Order Status Management', 'woocommerce-redsys' ),
				'conditional_rules'       => esc_html__( 'Conditional Rules', 'woocommerce-redsys' ),
				'subscriptions'           => esc_html__( 'Subscriptions', 'woocommerce-redsys' ),
				'imap'                    => esc_html__( 'IMAP Connection', 'woocommerce-redsys' ),
				'agentic_commerce'        => esc_html__( 'Agentic Commerce', 'woocommerce-redsys' ),
				// Hidden until the management app is publicly launched (v32). The
				// section handlers below stay wired so a direct URL keeps working.
				// 'app_manager'             => esc_html__( 'Behaviors towards the APP', 'woocommerce-redsys' ),
				// 'apps_plugins'            => esc_html__( 'Apps and Plugins', 'woocommerce-redsys' ),
			);
			return $sections;
		}
		/**
		 * Add radio pattern
		 *
		 * @param string $value performated value.
		 */
		public static function redsys_radio_pattern( $value ) {
			$option_value = get_option( 'redsys_qr_type' );
			if ( ! $option_value ) {
				$option_value = 'default';
			}
			?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $value['id'] ); ?>"><?php echo esc_html( $value['title'] ); ?></label>
			</th>
			<td class="forminp forminp-<?php echo esc_attr( sanitize_title( $value['type'] ) ); ?>">
				<fieldset>
					<ul>
					<?php
					foreach ( $value['options'] as $key => $val ) {
						$image = REDSYS_PLUGIN_URL_P . 'assets/images/svg/pattern/' . $val;
						?>
							<input type="radio" class="radio_redsys" value="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $option_value ); ?>/>
							<label class="label_redsys" for="<?php echo esc_html( $key ); ?>"> <img src="<?php echo esc_url( $image ); ?>"></label>
						<?php
					}
					?>
					</ul>
				</fieldset>
			</td>
		</tr>
			<?php
		}
		/**
		 * Add radio border pattern
		 *
		 * @param string $value performated value.
		 */
		public static function redsys_radio_border( $value ) {
			$option_value = get_option( 'redsys_qr_border' );
			if ( ! $option_value ) {
				$option_value = 'default';
			}
			?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $value['id'] ); ?>"><?php echo esc_html( $value['title'] ); ?></label>
			</th>
			<td class="forminp forminp-<?php echo esc_attr( sanitize_title( $value['type'] ) ); ?>">
				<fieldset>
					<ul>
					<?php
					foreach ( $value['options'] as $key => $val ) {
						$image = REDSYS_PLUGIN_URL_P . 'assets/images/svg/border/' . $val;
						?>
							<input type="radio" class="radio_redsys" value="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $option_value ); ?>/>
							<label class="label_redsys" for="<?php echo esc_html( $key ); ?>"> <img src="<?php echo esc_url( $image ); ?>"></label>
						<?php
					}
					?>
					</ul>
				</fieldset>
			</td>
		</tr>
			<?php
		}
		/**
		 * Add radio mcenter pattern
		 *
		 * @param string $value performated value.
		 */
		public static function redsys_radio_mcenter( $value ) {
			$option_value = get_option( 'redsys_qr_mcenter' );
			if ( ! $option_value ) {
				$option_value = 'default';
			}
			?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $value['id'] ); ?>"><?php echo esc_html( $value['title'] ); ?></label>
			</th>
			<td class="forminp forminp-<?php echo esc_attr( sanitize_title( $value['type'] ) ); ?>">
				<fieldset>
					<ul>
					<?php
					foreach ( $value['options'] as $key => $val ) {
						$image = REDSYS_PLUGIN_URL_P . 'assets/images/svg/mcenter/' . $val;
						?>
							<input type="radio" class="radio_redsys" value="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $option_value ); ?>/>
							<label class="label_redsys" for="<?php echo esc_html( $key ); ?>"> <img src="<?php echo esc_url( $image ); ?>"></label>
						<?php
					}
					?>
					</ul>
				</fieldset>
			</td>
		</tr>
			<?php
		}
		/**
		 * Add radio frame pattern
		 *
		 * @param string $value performated value.
		 */
		public static function redsys_radio_frame( $value ) {
			$option_value = get_option( 'redsys_qr_frame' );
			if ( ! $option_value ) {
				$option_value = 'none';
			}
			?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $value['id'] ); ?>"><?php echo esc_html( $value['title'] ); ?></label>
			</th>
			<td class="forminp forminp-<?php echo esc_attr( sanitize_title( $value['type'] ) ); ?>">
				<fieldset>
					<ul>
					<?php
					foreach ( $value['options'] as $key => $val ) {
						$image = REDSYS_PLUGIN_URL_P . 'assets/images/svg/frame/' . $val;
						?>
							<input type="radio" class="radio_redsys" value="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $option_value ); ?>/>
							<label class="label_redsys" for="<?php echo esc_html( $key ); ?>"> <img src="<?php echo esc_url( $image ); ?>"></label>
						<?php
					}
					?>
					</ul>
				</fieldset>
			</td>
		</tr>
			<?php
		}
		/**
		 * Get settings array
		 *
		 * @param string $section section name.
		 */
		public static function get_settings( $section = null ) {

			$saved_shipping_methods = maybe_unserialize( get_option( 'woocommerce_redsys_shipping_methods' ) );

			WCRed()->log( 'redsys-settings', 'saved_shipping_methods: ' . print_r( $saved_shipping_methods, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			if ( ! is_array( $saved_shipping_methods ) ) {
				$saved_shipping_methods = array();
			}

			$options_shipping = array();

			foreach ( $saved_shipping_methods as $method_id ) {
				// Aquí ajustamos para obtener el método de envío de forma diferente.
				$shipping_methods = WC()->shipping()->load_shipping_methods();

				if ( isset( $shipping_methods[ $method_id ] ) ) {
					$method                         = $shipping_methods[ $method_id ];
					$options_shipping[ $method_id ] = $method->get_method_title();
				}
			}

			WCRed()->log( 'redsys-settings', 'options_shipping: ' . print_r( $options_shipping, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			switch ( $section ) {
				case 'app_push':
					$license_key     = get_option( REDSYS_PREFIX . '_license_key', '' );
					$app_license_key = get_option( 'redsys_app_license_key', $license_key );
					$settings        = array(
						array(
							'title' => esc_html__( 'App & Push (api.joseconti.com)', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Secure proxy between the app and api.joseconti.com. Requires HTTPS and an active license.', 'woocommerce-redsys' ),
							'id'    => 'redsys_app_push_settings_title',
						),
						array(
							'title'   => esc_html__( 'Enable app proxy & push', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'default' => 'no',
							'desc'    => esc_html__( 'Allow the app to use this site as proxy and enable push delivery.', 'woocommerce-redsys' ),
							'id'      => 'redsys_app_push_enabled',
						),
						array(
							'title'    => esc_html__( 'API base URL', 'woocommerce-redsys' ),
							'type'     => 'text',
							'default'  => 'https://api.joseconti.com',
							'desc_tip' => esc_html__( 'HTTPS only. Change this only if support instructs you.', 'woocommerce-redsys' ),
							'id'       => 'redsys_app_api_base',
						),
						array(
							'title'    => esc_html__( 'License key (API secret)', 'woocommerce-redsys' ),
							'type'     => 'password',
							'default'  => $app_license_key,
							'desc'     => esc_html__( 'Uses the plugin license. Leave empty to reuse the existing license key.', 'woocommerce-redsys' ),
							'desc_tip' => esc_html__( 'Used as the HMAC key to sign every request.', 'woocommerce-redsys' ),
							'id'       => 'redsys_app_license_key',
						),
						array(
							'title'    => esc_html__( 'APNs environment', 'woocommerce-redsys' ),
							'type'     => 'select',
							'default'  => 'production',
							'desc_tip' => esc_html__( 'Use sandbox only for development devices/certificates.', 'woocommerce-redsys' ),
							'id'       => 'redsys_app_apns_env',
							'options'  => array(
								'production' => esc_html__( 'Production', 'woocommerce-redsys' ),
								'sandbox'    => esc_html__( 'Sandbox', 'woocommerce-redsys' ),
							),
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_app_push_settings_end',
						),
					);
					break;
				case 'push_notifications':
					$readonly = array(
						'checked'  => 'checked',
						'disabled' => 'disabled',
					);
					$settings = array(
						array(
							'title' => esc_html__( 'Redsys Push Notifications (by José Conti)', 'woocommerce-redsys' ),
							'type'  => 'title',
							'id'    => 'wc_settings_tab_redsys_sort_push_title',
						),
						array(
							'title'   => esc_html__( 'Enable Push Notifications', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'default' => 'no',
							'id'      => 'wc_settings_tab_redsys_sort_push_is_active',
						),
						array(
							'title' => esc_html__( 'Access Token', 'woocommerce-redsys' ),
							'type'  => 'text',
							'id'    => 'wc_settings_tab_redsys_sort_push_access_token',
						),
						array(
							'title' => esc_html__( 'Mobile App ID', 'woocommerce-redsys' ),
							'type'  => 'text',
							'id'    => 'wc_settings_tab_redsys_sort_push_mobile_app_id',
						),
						array(
							'title' => esc_html__( 'Identifier', 'woocommerce-redsys' ),
							'type'  => 'text',
							'desc'  => esc_html__( 'Your mobile with country code, Ex, 34666666666', 'woocommerce-redsys' ),
							'id'    => 'wc_settings_tab_redsys_sort_push_identifier',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'wc_settings_tab_redsys_sort_push_section_end',
						),
						array(
							'title' => esc_html__( 'Notification Types', 'woocommerce-redsys' ),
							'type'  => 'title',
							'id'    => 'wc_settings_tab_redsys_sort_push_notifications_title',
						),
						array(
							'title'             => __( 'Errors', 'woocommerce-redsys' ),
							'type'              => 'checkbox',
							'default'           => 'yes',
							'custom_attributes' => $readonly,
							'id'                => 'wc_settings_tab_redsys_sort_push_notify_errors',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'wc_settings_tab_redsys_sort_push_notifications_section_end',
						),
					);
					break;
				case 'sequential_invoice':
					$settings = array(
						array(
							'title' => __( 'Sequential Invoice Numbers', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => '',
							'id'    => 'wc_settings_tab_redsys_sort_invoices_title',
						),
						array(
							'title'   => esc_html__( 'Activate Sequential Invoice numbers', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Activate Sequential Invoice numbers.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'Activate Sequential Invoice numbers', 'woocommerce-redsys' ),
							'id'      => 'wc_settings_tab_redsys_sort_invoices_is_active',
						),
						array(
							'name' => esc_html__( 'First Invoice Number', 'woocommerce-redsys' ),
							'type' => 'text',
							'desc' => esc_html__( 'Add here the first invoice number. By Default is number 1. Save this number before activate it. Example 345 ', 'woocommerce-redsys' ),
							'id'   => 'wc_settings_tab_redsys_sort_invoices_first_invoice_number',
						),
						array(
							'name' => esc_html__( 'Invoice Number Length', 'woocommerce-redsys' ),
							'type' => 'text',
							'desc' => esc_html__( 'The Invoice number length, this is not required. Example 10, the result will be 0000000345', 'woocommerce-redsys' ),
							'id'   => 'wc_settings_tab_redsys_sort_invoices_length_invoice_number',
						),
						array(
							'name' => __( 'Prefix Invoice Number', 'woocommerce-redsys' ),
							'type' => 'text',
							// translators: %1$s and %2$s are the opening and closing <a> tags, %3$s is the link to the documentation.
							'desc' => sprintf( __( 'Add here a prefix invoice number, this is not required. Example WC-, the result will be WC-0000000345. Pattern are allowed ex. {Y} this will add the current year. You will find all patterns %1$sshere%2$s.', 'woocommerce-redsys' ), '<a href="https://docs.woocommerce.com/document/redsys-servired-sermepa-gateway/" target="_blank">', '</a>' ),
							'id'   => 'wc_settings_tab_redsys_sort_invoices_prefix_invoice_number',
						),
						array(
							'name' => esc_html__( 'Postfix Invoice Number', 'woocommerce-redsys' ),
							'type' => 'text',
							// translators: %1$s and %2$s are the opening and closing <a> tags, %3$s is the link to the documentation.
							'desc' => sprintf( __( 'Add here a postfix invoice number, this is not required. Example -2015 the result will be WC-0000000345-2015. Pattern are allowed ex. {Y} this will add the current year. You will find all patterns %1$sshere%2$s.', 'woocommerce-redsys' ), '<a href="https://docs.woocommerce.com/document/redsys-servired-sermepa-gateway/" target="_blank">', '</a>' ),
							'id'   => 'wc_settings_tab_redsys_sort_invoices_postfix_invoice_number',
						),
						array(
							'title'   => esc_html__( 'Reset Invoice Number', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Reset Invoice Number.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'If you enable Reset Invoice Number, every January 1st the invoice number will be reset and will start again with number 1. Is very important that if you enable this option, you use a prefix or postfix year pattern {Y}.', 'woocommerce-redsys' ),
							'id'      => 'wc_settings_tab_redsys_sort_invoices_reset_invoice_number',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'wc_settings_tab_redsys_sort_invoices_section_end',
						),
					);

					break;
				case 'qr_codes':
					$settings = array(
						array(
							'name' => esc_html__( 'QR Codes (by José Conti)', 'woocommerce-redsys' ),
							'type' => 'title',
							'desc' => '',
							'id'   => 'redsys_qr_title',
						),
						array(
							'title'   => esc_html__( 'Enable QR Codes', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Enable QR Codes.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => sprintf( esc_html__( 'Enable QR Codes, WooCommerce Redsys Gateway licence is needed', 'woocommerce-redsys' ) ),
							'id'      => 'redsys_qr_active',
						),
						array(
							'title'       => esc_html__( 'User plugins.joseconti.com', 'woocommerce-redsys' ),
							'type'        => 'text',
							'description' => esc_html__( 'User plugins.joseconti.com', 'woocommerce-redsys' ),
							'default'     => '',
							'id'          => 'redsys_qr_user_redsys_jc',
						),
						array(
							'title'       => esc_html__( 'QR Code Pattern', 'woocommerce-redsys' ),
							'type'        => 'redsysradiopatern',
							'description' => esc_html__( 'Select QR Code pattern.', 'woocommerce-redsys' ),
							'default'     => 'default_type',
							'id'          => 'redsys_qr_type',
							'options'     => array(
								'default_type'             => 'default.svg',
								'circle_type'              => 'circle.svg',
								'dot_type'                 => 'dot.svg',
								'star_type'                => 'star.svg',
								'diamond_type'             => 'diamond.svg',
								'sparkle_type'             => 'sparkle.svg',
								'danger_type'              => 'danger.svg',
								'cross_type'               => 'cross.svg',
								'plus_type'                => 'plus.svg',
								'x_type'                   => 'x.svg',
								'heart_type'               => 'heart.svg',
								'shake_type'               => 'shake.svg',
								'blob_type'                => 'blob.svg',
								'special-circle-orizz_type' => 'special-circle-orizz.svg',
								'special-circle-vert_type' => 'special-circle-vert.svg',
								'special-circle_type'      => 'special-circle.svg',
								'special-diamond_type'     => 'special-diamond.svg',
								'ribbon_type'              => 'ribbon.svg',
								'oriental_type'            => 'oriental.svg',
								'ellipse_type'             => 'ellipse.svg',
							),
						),
						array(
							'title'       => esc_html__( 'QR Code Marker border', 'woocommerce-redsys' ),
							'type'        => 'redsysradioborder',
							'description' => esc_html__( 'Select QR Code Marker border.', 'woocommerce-redsys' ),
							'default'     => 'default_border',
							'id'          => 'redsys_qr_border',
							'options'     => array(
								'default_border'      => 'default.svg',
								'flurry_border'       => 'flurry.svg',
								'sdoz_border'         => 'sdoz.svg',
								'drop_in_border'      => 'drop_in.svg',
								'drop_border'         => 'drop.svg',
								'dropeye_border'      => 'dropeye.svg',
								'dropeyeleft_border'  => 'dropeyeleft.svg',
								'dropeyeleaf_border'  => 'dropeyeleaf.svg',
								'dropeyeright_border' => 'dropeyeright.svg',
								'squarecircle_border' => 'squarecircle.svg',
								'circle_border'       => 'circle.svg',
								'rounded_border'      => 'rounded.svg',
								'flower_border'       => 'flower.svg',
								'flower_in_border'    => 'flower_in.svg',
								'leaf_border'         => 'leaf.svg',
								'3-corners_border'    => '3-corners.svg',
								'vortex_border'       => 'vortex.svg',
								'dots_border'         => 'dots.svg',
								'bruised_border'      => 'bruised.svg',
								'canvas_border'       => 'canvas.svg',
							),
						),
						array(
							'title'       => esc_html__( 'QR Code Marker center', 'woocommerce-redsys' ),
							'type'        => 'redsysradiomcenter',
							'description' => esc_html__( 'Select QR Code Marker center.', 'woocommerce-redsys' ),
							'default'     => 'default_mcenter',
							'id'          => 'redsys_qr_mcenter',
							'options'     => array(
								'default_mcenter'        => 'default.svg',
								'flurry_mcenter'         => 'flurry.svg',
								'sdoz_mcenter'           => 'sdoz.svg',
								'drop_in_mcenter'        => 'drop_in.svg',
								'drop_mcenter'           => 'drop.svg',
								'dropeye_mcenter'        => 'dropeye.svg',
								'circle_mcenter'         => 'circle.svg',
								'rounded_mcenter'        => 'rounded.svg',
								'sun_mcenter'            => 'sun.svg',
								'star_mcenter'           => 'star.svg',
								'diamond_mcenter'        => 'diamond.svg',
								'danger_mcenter'         => 'danger.svg',
								'cross_mcenter'          => 'cross.svg',
								'plus_mcenter'           => 'plus.svg',
								'x_mcenter'              => 'x.svg',
								'heart_mcenter'          => 'heart.svg',
								'vortex_mcenter'         => 'vortex.svg',
								'sparkle_dot_mcenter'    => 'sparkle_dot.svg',
								'9-dots_mcenter'         => '9-dots.svg',
								'9-dots-fat_mcenter'     => '9-dots-fat.svg',
								'flower_mcenter'         => 'flower.svg',
								'elastic_mcenter'        => 'elastic.svg',
								'diagonal_mcenter'       => 'diagonal.svg',
								'ropes_mcenter'          => 'ropes.svg',
								'ropes-vertical_mcenter' => 'ropes-vert.svg',
								'bruised_mcenter'        => 'bruised.svg',
							),
						),
						array(
							'title'       => esc_html__( 'QR Code Frame', 'woocommerce-redsys' ),
							'type'        => 'redsysradioframe',
							'description' => esc_html__( 'Select QR Code Frame.', 'woocommerce-redsys' ),
							'default'     => 'none_frame',
							'id'          => 'redsys_qr_frame',
							'options'     => array(
								'none_frame'           => 'none.svg',
								'bottom_frame'         => 'bottom.svg',
								'top_frame'            => 'top.svg',
								'balloon-bottom_frame' => 'balloon-bottom.svg',
								'balloon-top_frame'    => 'balloon-top.svg',
								'ribbon-bottom_frame'  => 'ribbon-bottom.svg',
								'ribbon-top_frame'     => 'ribbon-top.svg',
								'phone_frame'          => 'phone.svg',
								'cine_frame'           => 'cine.svg',
							),
						),
						array(
							'title'       => esc_html__( 'Frame label', 'woocommerce-redsys' ),
							'type'        => 'text',
							'description' => esc_html__( 'Text to show in frame', 'woocommerce-redsys' ),
							'default'     => esc_html__( 'SCAN ME', 'woocommerce-redsys' ),
							'id'          => 'redsys_qr_framelabel',
						),
						array(
							'title'       => esc_html__( 'Label Font', 'woocommerce-redsys' ),
							'type'        => 'select',
							'description' => esc_html__( 'Select Label Font', 'woocommerce-redsys' ),
							'default'     => 'AbrilFatface.svg',
							'options'     => array(
								'AbrilFatface.svg'        => 'AbrilFatface',
								'CormorantGaramond.svg'   => 'CormorantGaramond',
								'FredokaOne.svg'          => 'FredokaOne',
								'Galindo.svg'             => 'Galindo',
								'OleoScript.svg'          => 'OleoScript',
								'PlayfairDisplay.svg'     => 'PlayfairDisplay',
								'Shrikhand.svg'           => 'Shrikhand',
								'ZCOOLKuaiLe-Regular.svg' => 'ZCOOLKuaiLe',
							),
							'id'          => 'redsys_qr_label_font',
						),
						array(
							'title'       => esc_html__( 'Color Background', 'woocommerce-redsys' ),
							'type'        => 'text',
							'description' => esc_html__( 'Background #ffffff', 'woocommerce-redsys' ),
							'default'     => '#ffffff',
							'class'       => 'colorpick',
							'id'          => 'redsys_qr_backcolor',
						),
						array(
							'title'       => esc_html__( 'Color Foreground', 'woocommerce-redsys' ),
							'type'        => 'text',
							'description' => esc_html__( 'Foreground #000000', 'woocommerce-redsys' ),
							'default'     => '#000000',
							'class'       => 'colorpick',
							'id'          => 'redsys_qr_frontcolor',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'princial_section_end',
						),
						array(
							'name' => esc_html__( 'Logo', 'woocommerce-redsys' ),
							'type' => 'title',
							'desc' => '',
							'id'   => 'redsys_qr_logo_section',
						),
						array(
							'title'       => esc_html__( 'Logo Background Image', 'woocommerce-redsys' ),
							'type'        => 'text',
							'description' => esc_html__( 'Logo Background Image', 'woocommerce-redsys' ),
							'default'     => '',
							'id'          => 'redsys_qr_optionlogo',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'logo_section_end',
						),
						array(
							'name' => esc_html__( 'Gradient', 'woocommerce-redsys' ),
							'type' => 'title',
							'desc' => '',
							'id'   => 'redsys_qr_gradient_section',
						),
						array(
							'title'   => esc_html__( 'Enable Gradient Color', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Enable Gradient Color.', 'woocommerce-redsys' ),
							'default' => 'no',
							'id'      => 'redsys_qr_gradient_active',
						),
						array(
							'title'       => esc_html__( 'Second color', 'woocommerce-redsys' ),
							'type'        => 'text',
							'description' => esc_html__( 'Second color #8900d5', 'woocommerce-redsys' ),
							'default'     => '#8900d5',
							'class'       => 'colorpick',
							'id'          => 'redsys_qr_gradient_color',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'gradient_section_end',
						),
						array(
							'name' => esc_html__( 'Marker Custom Color', 'woocommerce-redsys' ),
							'type' => 'title',
							'desc' => '',
							'id'   => 'redsys_qr_marker_color_section',
						),
						array(
							'title'   => esc_html__( 'Enable Marker Custom Color', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Enable Marker Custom Color.', 'woocommerce-redsys' ),
							'default' => 'no',
							'id'      => 'redsys_qr_marker_color_active',
						),
						array(
							'title'       => esc_html__( 'Marker border color', 'woocommerce-redsys' ),
							'type'        => 'text',
							'description' => esc_html__( 'Marker border color', 'woocommerce-redsys' ),
							'default'     => '#000000',
							'class'       => 'colorpick',
							'id'          => 'redsys_qr_marker_out_color',
						),
						array(
							'title'       => esc_html__( 'Marker center color', 'woocommerce-redsys' ),
							'type'        => 'text',
							'description' => esc_html__( 'Marker center color', 'woocommerce-redsys' ),
							'default'     => '#000000',
							'class'       => 'colorpick',
							'id'          => 'redsys_qr_marker_in_color',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'marker_color_section_end',
						),
					);
					break;
				case 'saved_cards':
					$settings = array(
						array(
							'title' => esc_html__( 'Saved Cards', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => '',
							'id'    => 'title_saved_card',
						),
						array(
							'title'   => esc_html__( 'Send email to the customer.', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Send email to the customer.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'Send email to the customer when the card is about to expire this month.', 'woocommerce-redsys' ),
							'id'      => 'send_emails_to_customer_expired_card',
						),
						array(
							'title'   => esc_html__( 'Delete Credit Cards', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => __( 'Delete expired cards.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'Delete expired cards. This will keep a cleaner database, and users will see that they have no cards. If you have enabled the previous functionality, they were also notified that their card was about to expire.', 'woocommerce-redsys' ),
							'id'      => 'remove_expired_card',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'saved_cards_end',
						),
					);
					break;
				case 'order_status_management':
					$settings = array(
						// Section 1: Preauthorization Gateways.
						array(
							'title' => esc_html__( 'Preauthorization Gateways', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Configure the order status after successful payment for gateways that support preauthorization.', 'woocommerce-redsys' ),
							'id'    => 'redsys_osm_preauth_title',
						),
						array(
							'title'   => esc_html__( 'Redsys (Redirection)', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful payment via Redsys redirection.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_redsys',
						),
						array(
							'title'   => esc_html__( 'InSite (iFrame/JS)', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful payment via InSite.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_insite',
						),
						array(
							'title'   => esc_html__( 'After Preauthorization Confirmation', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after confirming a preauthorized order. Applies to Redsys and InSite gateways.', 'woocommerce-redsys' ),
							'default' => 'completed',
							'options' => array(
								'completed'  => esc_html__( 'Completed (default)', 'woocommerce-redsys' ),
								'processing' => esc_html__( 'Processing', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_preathorize_status',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_osm_preauth_end',
						),
						// Section 2: Standard Gateways.
						array(
							'title' => esc_html__( 'Standard Gateways', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Configure the order status after successful payment for standard gateways.', 'woocommerce-redsys' ),
							'id'    => 'redsys_osm_standard_title',
						),
						array(
							'title'   => esc_html__( 'Bizum (Redirection)', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful Bizum payment.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_bizumredsys',
						),
						array(
							'title'   => esc_html__( 'Bizum (Checkout)', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful Bizum Checkout payment.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_bizumcheckout',
						),
						array(
							'title'   => esc_html__( 'Direct Debit', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful Direct Debit payment.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_directdebitredsys',
						),
						array(
							'title'   => esc_html__( 'Apple Pay', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful Apple Pay payment.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_applepayredsys',
						),
						array(
							'title'   => esc_html__( 'Google Pay (Checkout)', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful Google Pay Checkout payment.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_googlepayredsys',
						),
						array(
							'title'   => esc_html__( 'Google Pay (Redirection)', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful Google Pay Redirection payment.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_googlepayredirecredsys',
						),
						array(
							'title'   => esc_html__( 'MasterPass', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful MasterPass payment.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_masterpass',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_osm_standard_end',
						),
						// Section 3: Gateways with Temporary Statuses.
						array(
							'title' => esc_html__( 'Gateways with Temporary Statuses', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'These gateways use intermediate statuses before final payment confirmation. The setting applies AFTER the payment is confirmed.', 'woocommerce-redsys' ),
							'id'    => 'redsys_osm_temporary_title',
						),
						array(
							'title'   => esc_html__( 'Bank Transfer (Redsys)', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after bank transfer is confirmed. The order will first be "Pending Bank Transfer" until confirmation.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_redsysbank',
						),
						array(
							'title'   => esc_html__( 'PayGold', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after PayGold payment is confirmed. The order is first "On Hold" when the payment link is sent.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_paygold',
						),
						array(
							'title'   => esc_html__( 'Inespay Bank Transfer', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after Inespay payment is confirmed.', 'woocommerce-redsys' ),
							'default' => 'processing',
							'options' => array(
								'processing' => esc_html__( 'Processing (default & recommended)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_autocomplete_inespayredsys',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_osm_temporary_end',
						),
						// Section 4: Virtual Products.
						array(
							'title' => esc_html__( 'Virtual / Downloadable Products', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Configure the order status when ALL products in the order are virtual or downloadable. This setting overrides the per-gateway status above. Orders with any physical product will use the gateway-specific setting.', 'woocommerce-redsys' ),
							'id'    => 'redsys_osm_virtual_title',
						),
						array(
							'title'   => esc_html__( 'Virtual-only orders status', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Status after successful payment when the order contains only virtual/downloadable products.', 'woocommerce-redsys' ),
							'default' => 'none',
							'options' => array(
								'none'       => esc_html__( 'Use gateway default (no override)', 'woocommerce-redsys' ),
								'completed'  => esc_html__( 'Completed (recommended for virtual products)', 'woocommerce-redsys' ),
								'processing' => esc_html__( 'Processing', 'woocommerce-redsys' ),
							),
							'id'      => 'redsys_virtual_order_status',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_osm_virtual_end',
						),
					);
					break;
				case 'conditional_rules':
					$settings = array(
						array(
							'title' => esc_html__( 'Conditional Rules', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Create rules to dynamically change terminal, merchant code (FUC), SHA256 key, or transaction type based on order conditions like product category, price, currency, language or user role. Rules are evaluated in priority order and the first match wins.', 'woocommerce-redsys' ),
							'id'    => 'redsys_conditional_rules_title',
						),
						array(
							'type' => 'redsysconditionalrules',
							'id'   => 'redsys_conditional_rules_builder',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_conditional_rules_end',
						),
					);
					break;
				case 'subscriptions':
					$settings = array(
						array(
							'title' => esc_html__( 'Subscription Renewals', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Configure how subscription renewal payments are processed.', 'woocommerce-redsys' ),
							'id'    => 'redsys_subscriptions_title',
						),
						array(
							'title'   => esc_html__( 'Renewal Payment Credentials', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Choose which credentials (FUC, terminal, SHA256 key, currency) are used for renewal payments. "Order credentials" (recommended) reads credentials stored with the renewal order itself, copied from the original order via the subscription — so if the original order was charged on terminal 2 in USD, renewals will also go to terminal 2 in USD. "Configured credentials" always uses the current gateway settings; use this only if the original terminal no longer exists.', 'woocommerce-redsys' ),
							'default' => 'parent_order',
							'id'      => 'redsys_renewal_credentials_source',
							'options' => array(
								'parent_order' => esc_html__( 'Use order credentials (recommended)', 'woocommerce-redsys' ),
								'gateway'      => esc_html__( 'Use configured credentials', 'woocommerce-redsys' ),
							),
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_subscriptions_end',
						),
					);
					break;
				case 'imap':
					// Generar y guardar un state parameter para protección CSRF.
					$oauth_state = wp_generate_password( 32, false );
					WCRed()->set_redsys_transient( 'redsys_google_oauth_state', $oauth_state, 600 );

					// Construimos el HTML del botón con heredoc utilizando marcadores.
					$oauth_button_html = <<<HTML
							<p>
								<button type="button" id="redsys_google_oauth_connect" class="button button-secondary">
									{BUTTON_TEXT}
								</button>
							</p>
							<script type="text/javascript">
							jQuery(document).ready(function($) {
								$("#redsys_google_oauth_connect").on("click", function(e) {
									e.preventDefault();
									var clientID = $("#redsys_imap_google_client_id").val();
									if ( ! clientID ) {
										alert("{ALERT_TEXT}");
										return;
									}
									var redirectURI = "{REDIRECT_URI}";
									var oauthURL = "https://accounts.google.com/o/oauth2/auth?client_id=" + encodeURIComponent(clientID) +
										"&redirect_uri=" + encodeURIComponent(redirectURI) +
										"&response_type=code" +
										"&scope=" + encodeURIComponent("https://mail.google.com/") +
										"&access_type=offline" +
										"&prompt=consent" +
										"&state=" + encodeURIComponent("{OAUTH_STATE}");
									window.location.href = oauthURL;
								});
							});
							</script>
						HTML;

					// Reemplazamos los marcadores por los valores deseados.
					$oauth_button_html = str_replace(
						array( '{BUTTON_TEXT}', '{ALERT_TEXT}', '{REDIRECT_URI}', '{OAUTH_STATE}' ),
						array(
							esc_html__( 'Connect with Google', 'woocommerce-redsys' ),
							esc_js( __( 'Please enter your Google OAuth Client ID first.', 'woocommerce-redsys' ) ),
							esc_js( home_url( '/wp-admin/admin-ajax.php?action=redsys_google_oauth_callback' ) ),
							esc_js( $oauth_state ),
						),
						$oauth_button_html
					);

					$settings = array(
						// ----------------------------------------------------------------------
						// Bloque general de IMAP Connection.
						// ----------------------------------------------------------------------
						array(
							'title' => esc_html__( 'IMAP Connection', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Configure the IMAP connection parameters for processing Redsys emails as a fallback for the IPN.', 'woocommerce-redsys' ),
							'id'    => 'redsys_imap_settings_title',
						),
						array(
							'title'   => esc_html__( 'Enable IMAP Connection', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'desc'    => esc_html__( 'Enable the IMAP fallback mechanism.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_enabled',
							'default' => 'no',
						),
						array(
							'title'   => esc_html__( 'IMAP Connection Type', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Select the type of IMAP connection to use.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_type',
							'default' => 'standard',
							'options' => array(
								'standard' => esc_html__( 'Use standard IMAP', 'woocommerce-redsys' ),
								'google'   => esc_html__( 'Google IMAP', 'woocommerce-redsys' ),
							),
						),
						array(
							'title'   => esc_html__( 'Redsys test email', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Account test email from is received email transactions.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_test_email',
							'default' => 'tpvvirtual_test@redsys.es',
						),
						array(
							'title'   => esc_html__( 'Redsys Production Email', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Account Production Email from is received email transactions.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_pro_email',
							'default' => 'TPVVirtual@redsys.es',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_imap_settings_general_end',
						),

						// ----------------------------------------------------------------------
						// Sección: Standard IMAP Settings
						// ----------------------------------------------------------------------
						array(
							'title' => esc_html__( 'Standard IMAP Settings', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Configure standard IMAP settings.', 'woocommerce-redsys' ),
							'id'    => 'redsys_imap_standard_settings_title',
						),
						array(
							'title'   => esc_html__( 'IMAP Server', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Server address for the IMAP connection.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_server',
							'default' => '',
						),
						array(
							'title'   => esc_html__( 'IMAP Port', 'woocommerce-redsys' ),
							'type'    => 'number',
							'desc'    => esc_html__( 'Port for the IMAP connection (default: 993).', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_port',
							'default' => '993',
						),
						array(
							'title'   => esc_html__( 'IMAP Username', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Username for the IMAP connection.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_username',
							'default' => '',
						),
						array(
							'title'   => esc_html__( 'IMAP Password', 'woocommerce-redsys' ),
							'type'    => 'password',
							'desc'    => esc_html__( 'Password for the IMAP connection.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_password',
							'default' => '',
						),
						array(
							'title'   => esc_html__( 'IMAP Encryption', 'woocommerce-redsys' ),
							'type'    => 'select',
							'desc'    => esc_html__( 'Encryption method for the IMAP connection.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_encryption',
							'default' => 'ssl',
							'options' => array(
								'ssl'  => esc_html__( 'SSL', 'woocommerce-redsys' ),
								'tls'  => esc_html__( 'TLS', 'woocommerce-redsys' ),
								'none' => esc_html__( 'None', 'woocommerce-redsys' ),
							),
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_imap_standard_settings_section_end',
						),

						// ----------------------------------------------------------------------
						// Sección: Google IMAP Settings
						// ----------------------------------------------------------------------
						array(
							'title' => esc_html__( 'Google IMAP Settings', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Configure Google IMAP settings (OAuth credentials).', 'woocommerce-redsys' ),
							'id'    => 'redsys_imap_google_settings_title',
						),
						array(
							'title'   => esc_html__( 'Google OAuth Client ID', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Client ID for Google OAuth authentication.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_google_client_id',
							'default' => '',
						),
						array(
							'title'   => esc_html__( 'Google OAuth Client Secret', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Client Secret for Google OAuth authentication.', 'woocommerce-redsys' ),
							'id'      => 'redsys_imap_google_client_secret',
							'default' => '',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_imap_google_settings_section_end',
						),

						// ---------------------------------------------------------
						// Sección: Transaction Email Keywords.
						// ---------------------------------------------------------
						array(
							'title' => esc_html__( 'Transaction Email Keywords', 'woocommerce-redsys' ),
							'type'  => 'title',
							'desc'  => esc_html__( 'Configure the keywords used to extract transaction details from the email HTML. Adjust these values if the emails arrive in another language or format.', 'woocommerce-redsys' ),
							'id'    => 'redsys_imap_keywords_title',
						),
						array(
							'title'   => esc_html__( 'Operation', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword to locate the operation status. Default: "Operación".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_operation',
							'default' => 'Operación',
						),
						array(
							'title'   => esc_html__( 'Commerce Number', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword to locate the commerce number. Default: "Nº comercio:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_ncomercio',
							'default' => 'Nº comercio:',
						),
						array(
							'title'   => esc_html__( 'Terminal Number', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword to locate the terminal number. Default: "Nº terminal:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_nterminal',
							'default' => 'Nº terminal:',
						),
						array(
							'title'   => esc_html__( 'Order Number', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword to locate the order number. Default: "Nº pedido:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_npedido',
							'default' => 'Nº pedido:',
						),
						array(
							'title'   => esc_html__( 'Amount', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword to locate the amount. Default: "Importe:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_importe',
							'default' => 'Importe:',
						),
						array(
							'title'   => esc_html__( 'Currency', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword to locate the currency. Default: "Divisa:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_divisa',
							'default' => 'Divisa:',
						),
						array(
							'title'   => esc_html__( 'Date', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword to locate the date. Default: "Fecha:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_fecha',
							'default' => 'Fecha:',
						),
						array(
							'title'   => esc_html__( 'Time', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword to locate the time. Default: "Hora:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_hora',
							'default' => 'Hora:',
						),
						array(
							'title'   => esc_html__( 'Secure Payment Indicator', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the secure payment indicator. Default: "Indicador de pago seguro:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_indicador_pago_seguro',
							'default' => 'Indicador de pago seguro:',
						),
						array(
							'title'   => esc_html__( 'Card Number', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the card number. Default: "Número tajeta:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_numero_tarjeta',
							'default' => 'Número tajeta:',
						),
						array(
							'title'   => esc_html__( 'Card Type', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the card type. Default: "Tipo tarjeta:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_tipo_tarjeta',
							'default' => 'Tipo tarjeta:',
						),
						array(
							'title'   => esc_html__( 'Expiration Date', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the card expiration date. Default: "Fecha de caducidad:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_fecha_caducidad',
							'default' => 'Fecha de caducidad:',
						),
						array(
							'title'   => esc_html__( 'Card Reference', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the card reference. Default: "Referencia de tarjeta:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_referencia_tarjeta',
							'default' => 'Referencia de tarjeta:',
						),
						array(
							'title'   => esc_html__( 'Card Country', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the card country. Default: "País de la tarjeta:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_pais_tarjeta',
							'default' => 'País de la tarjeta:',
						),
						array(
							'title'   => esc_html__( 'Response Code', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the response code. Default: "Código de respuesta:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_codigo_respuesta',
							'default' => 'Código de respuesta:',
						),
						array(
							'title'   => esc_html__( 'Commerce Data', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the commerce data. Default: "Datos del comercio:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_datos_comercio',
							'default' => 'Datos del comercio:',
						),
						array(
							'title'   => esc_html__( 'Transaction Type', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the transaction type. Default: "Tipo de transacción:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_tipo_transaccion',
							'default' => 'Tipo de transacción:',
						),
						array(
							'title'   => esc_html__( 'Client Language', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the client language. Default: "Idioma del cliente:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_idioma_cliente',
							'default' => 'Idioma del cliente:',
						),
						array(
							'title'   => esc_html__( 'Authorization Code', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the authorization code. Default: "Código de autorización:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_codigo_autorizacion',
							'default' => 'Código de autorización:',
						),
						array(
							'title'   => esc_html__( 'Card Brand', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the card brand. Default: "Marca tarjeta:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_marca_tarjeta',
							'default' => 'Marca tarjeta:',
						),
						array(
							'title'   => esc_html__( 'Ds_Merchant_Cof_Txnid', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for Ds_Merchant_Cof_Txnid. Default: "Ds_Merchant_Cof_Txnid:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_ds_merchant_cof_txnid',
							'default' => 'Ds_Merchant_Cof_Txnid:',
						),
						array(
							'title'   => esc_html__( 'Payment Method Processed', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the processed payment method. Default: "Método de pago procesado:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_metodo_pago_procesado',
							'default' => 'Método de pago procesado:',
						),
						array(
							'title'   => esc_html__( 'Server URL', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Keyword for the server URL. Default: "Server URL:".', 'woocommerce-redsys' ),
							'id'      => 'redsys_keyword_server_url',
							'default' => 'Server URL:',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'redsys_imap_keywords_section_end',
						),
					);
					break;
				default:
					$settings = array(
						array(
							'title' => esc_html__( 'General Settings', 'woocommerce-redsys' ),
							'type'  => 'title',
							'id'    => 'general_options',
						),
						array(
							'title'   => esc_html__( 'Enable Parametres in URL', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Enable Parametres in URL.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'Enable the parameters in the URL so that the thank you page verifies the parameters sent by Redsys and displays the payment details. Adjustments to the Redsys terminal are required. Check the guides at https://plugins.joseconti.com/tutoriales/como-configurar-el-terminal-de-redsys-para-notificaciones-via-url/ to see how to do it.', 'woocommerce-redsys' ),
							'id'      => 'redsys_url_parametres_enabled',
						),
						array(
							'title'   => esc_html__( 'Redsys email to customer (Click to Pay)', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Send DS_MERCHANT_EMAIL_TITULAR to Redsys to enable Click to Pay.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'If enabled, the customer email is sent to Redsys (DS_MERCHANT_EMAIL_TITULAR). Enable this to use Click to Pay, which must also be activated on your Redsys terminal: without the email, Redsys cannot identify the customer in Click to Pay. Disabled by default.', 'woocommerce-redsys' ),
							'id'      => 'redsys_send_email_titular',
						),
						array(
							'title'   => esc_html__( 'Domain for Notifications', 'woocommerce-redsys' ),
							'type'    => 'text',
							'desc'    => esc_html__( 'Warning: do not add a domain unless you know what you are doing. Default is empty. Use this to have Redsys send notifications to another domain or subdomain instead of this site.', 'woocommerce-redsys' ),
							'default' => '',
							'id'      => 'redsys_url_notify',
						),
						array(
							'title'   => esc_html__( 'Pay with One Click from Product', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Enable Pay with One Click from Product page adding a button. The one click payment must be active in the method (redirection or InSite).', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'Enable Pay with One Click from Product page adding a button. The one click payment must be active in the method (redirection or InSite).', 'woocommerce-redsys' ),
							'id'      => 'redsys_enable_one_click_button',
						),
						array(
							'title'   => __( 'Select Shipping Methods', 'woocommerce-redsys' ),
							'desc'    => __( 'Add the Shipping Methods that will include their rates as shipping options in the one-click payment button from the product.', 'woocommerce-redsys' ),
							'id'      => 'woocommerce_redsys_shipping_methods',
							'class'   => 'wc-enhanced-select',
							'css'     => 'width: 400px;',
							'type'    => 'multiselect',
							'options' => $options_shipping,
							'default' => '',
						),
						array(
							'title'   => esc_html__( 'Enable Order Cancellation', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Enable Order Cancellations.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'Enable Order Cancellation', 'woocommerce-redsys' ),
							'id'      => 'redsys_cancel_enabled',
						),
						array(
							'title'   => esc_html__( 'Cancellation Time (in seconds)', 'woocommerce-redsys' ),
							'type'    => 'number',
							'desc'    => esc_html__( 'Time in seconds for automatic cancellation of pending orders.', 'woocommerce-redsys' ),
							'default' => '1200',
							'id'      => 'redsys_cancel_time',
						),
						array(
							'title'   => esc_html__( 'Disable logos at Checkout', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Disable Payment Method logos at Checkout.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'Disable Payment Method logos at Checkout.', 'woocommerce-redsys' ),
							'id'      => 'redsys_disable_logos_checkout',
						),
						array(
							'title'   => esc_html__( 'Show Dashboard Widgets', 'woocommerce-redsys' ),
							'type'    => 'checkbox',
							'label'   => esc_html__( 'Show Dashboard Widgets.', 'woocommerce-redsys' ),
							'default' => 'no',
							'desc'    => esc_html__( 'Show Redsys Dashboard Widgets.', 'woocommerce-redsys' ),
							'id'      => 'redsys_dashboard_widget',
						),
						array(
							'title'    => esc_html__( 'Logo Display Option', 'woocommerce-redsys' ),
							'type'     => 'select',
							'desc'     => esc_html__( 'Choose how the logo is displayed with the payment method title.', 'woocommerce-redsys' ),
							'id'       => 'redsys_logo_display_option',
							'default'  => 'left',
							'options'  => array(
								'left'      => esc_html__( 'Left of Text', 'woocommerce-redsys' ),
								'right'     => esc_html__( 'Right of Text', 'woocommerce-redsys' ),
								'afterText' => esc_html__( 'After Text', 'woocommerce-redsys' ),
								'iconOnly'  => esc_html__( 'Icon Only', 'woocommerce-redsys' ),
							),
							'desc_tip' => true,
							'class'    => 'redsys-logo-display-option',
						),
						array(
							'type' => 'sectionend',
							'id'   => 'general_options',
						),
					);
					break;
			}

			return $settings;
		}
		/**
		 * Clear Google OAuth token.
		 */
		public static function clear_google_oauth_token() {
			check_ajax_referer( 'redsys_clear_google_oauth_token', 'nonce' );
			if ( current_user_can( 'manage_options' ) ) {
				$current_refresh_token = get_option( 'redsys_imap_google_refresh_token' );
				if ( ! empty( $current_refresh_token ) ) {
					$revoked = self::redsys_revoke_google_token( $current_refresh_token );
				}

				delete_option( 'redsys_imap_google_refresh_token' );
				update_option( 'redsys_imap_google_connected', 'no' );
				wp_send_json_success( __( 'Token cleared', 'woocommerce-redsys' ) );
			} else {
				wp_send_json_error( __( 'Not allowed', 'woocommerce-redsys' ) );
			}
		}
		/**
		 * Revoke Google OAuth token.
		 */
		public static function redsys_print_clear_token_button() {
			global $current_section;
			if ( 'imap' !== $current_section ) {
				return;
			}
			?>
			<tr valign="top">
				<th scope="row"><?php esc_html_e( 'Clear Refresh Token', 'woocommerce-redsys' ); ?></th>
				<td>
					<button type="button" id="redsys_google_oauth_clear_token" class="button button-secondary">
						<?php esc_html_e( 'Clear Refresh Token', 'woocommerce-redsys' ); ?>
					</button>
					<script type="text/javascript">
						jQuery(document).ready(function($) {
							$("#redsys_google_oauth_clear_token").on("click", function(e) {
								e.preventDefault();
								if ( confirm("<?php echo esc_js( __( 'Are you sure you want to clear the refresh token?', 'woocommerce-redsys' ) ); ?>") ) {
									$.post(ajaxurl, { action: "redsys_clear_google_oauth_token", nonce: "<?php echo esc_js( wp_create_nonce( 'redsys_clear_google_oauth_token' ) ); ?>" }, function(response) {
										if ( response.success ) {
											alert("<?php echo esc_js( __( 'Refresh token cleared', 'woocommerce-redsys' ) ); ?>");
											location.reload();
										} else {
											alert("<?php echo esc_js( __( 'Error clearing token', 'woocommerce-redsys' ) ); ?>");
										}
									});
								}
							});
						});
					</script>
				</td>
			</tr>
			<?php
		}
	}

	add_action( 'init', array( 'Redsys_Advanced_Settings', 'init' ) );
	add_action( 'init', array( 'Redsys_Conditional_Rules', 'init' ) );

}

if ( 'yes' === get_option( 'wc_settings_tab_redsys_sort_invoices_is_active' ) ) {
	add_filter( 'manage_edit-shop_order_columns', 'redsys_add_invoice_number' );
	add_action( 'manage_shop_order_posts_custom_column', 'redsys_add_invoice_number_value', 2 );
	add_filter( 'manage_edit-shop_order_sortable_columns', 'redsys_add_invoice_number_sortable_colum' );
	add_filter( 'manage_woocommerce_page_wc-orders_columns', 'redsys_add_invoice_number' );
	add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'redsys_add_invoice_number_value_hpos', 20, 2 );
	add_filter( 'manage_woocommerce_page_wc-orders_sortable_columns', 'redsys_add_invoice_number_sortable_colum' );
	add_action( 'woocommerce_email_before_order_table', 'redsys_add_invoice_number_to_customer_email' );
	add_action( 'woocommerce_payment_complete', 'redsys_sort_invoice_orders' );
	add_action( 'woocommerce_order_status_processing', 'redsys_sort_invoice_orders_admin' );
	add_action( 'woocommerce_order_status_completed', 'redsys_sort_invoice_orders_admin' );
	if ( ! is_admin() ) {
		add_filter( 'woocommerce_order_number', 'redsys_show_invoice_number', 10, 2 );
	}
}

/**
 * Add invoice number to the order list.
 *
 * @param array $columns Add Invocien Number to the order list.
 */
function redsys_add_invoice_number( $columns ) { // phpcs:ignore Universal.Files.SeparateFunctionsFromOO.Mixed

	$new_column = ( is_array( $columns ) ) ? $columns : array();
	if ( isset( $new_column['wc_actions'] ) ) {
		unset( $new_column['wc_actions'] );

		$new_column['invoice_number'] = __( 'Invoice Number', 'woocommerce-redsys' );

		$new_column['wc_actions'] = $columns['wc_actions'];
	} else {
		$new_column = $columns;
	}
	return $new_column;
}
/**
 * Add invoice number to the order list.
 *
 * @param array $column column.
 */
function redsys_add_invoice_number_value( $column ) {
	global $post;

	$invoice_number = WCRed()->get_order_meta( $post->ID, '_invoice_order_redsys', true );

	if ( 'invoice_number' === $column ) {
		echo ( ! empty( $invoice_number ) ? esc_html( $invoice_number ) : esc_html__( 'No invoice n&#176;', 'woocommerce-redsys' ) );
	}
}
/**
 * Add invoice number to the order list.
 *
 * @param array $column column.
 * @param int   $order_id order id.
 */
function redsys_add_invoice_number_value_hpos( $column, $order_id ) {

	$order = wc_get_order( $order_id );

	$invoice_number = WCRed()->get_order_meta( $order->get_id(), '_invoice_order_redsys', true );

	if ( 'invoice_number' === $column ) {
		echo ( ! empty( $invoice_number ) ? esc_html( $invoice_number ) : esc_html__( 'No invoice n&#176;', 'woocommerce-redsys' ) );
	}
}
/**
 * Sort by invoice number.
 *
 * @param array $columns columns.
 */
function redsys_add_invoice_number_sortable_colum( $columns ) {

	$custom = array(
		'invoice_number' => '_invoice_order_redsys',
	);
	return wp_parse_args( $custom, $columns );
}

/**
 * Add invoice number to customer email.
 *
 * @param int $order_id order.
 */
function redsys_sort_invoice_orders( $order_id ) {

	$reset_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_reset_invoice_number' );
	if ( 'yes' === $reset_invoice_number ) {
		redsys_check_current_year();
	}

	$last_invoice_number           = get_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number' );
	$before_prefix_invoice_number  = get_option( 'wc_settings_tab_redsys_sort_invoices_prefix_invoice_number' );
	$before_postfix_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_postfix_invoice_number' );
	$length_invoice_number         = get_option( 'wc_settings_tab_redsys_sort_invoices_length_invoice_number' );
	$prefix_invoice_number         = redsys_use_patterns( $before_prefix_invoice_number );
	$postfix_invoice_number        = redsys_use_patterns( $before_postfix_invoice_number );
	$get_invoice_if_exist          = WCRed()->get_order_meta( $order_id, '_invoice_order_redsys', true );

	if ( empty( $get_invoice_if_exist ) ) {
		if ( ! empty( $last_invoice_number ) ) {
			settype( $last_invoice_number, 'integer' );
		}
		if ( empty( $last_invoice_number ) ) {
			// Check if there is a option with the first invoice number.
			$first_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_first_invoice_number' );
			if ( empty( $first_invoice_number ) ) {
				$invoice_number = 1;
				update_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number', $invoice_number );
			} else {
				settype( $first_invoice_number, 'integer' );
				$invoice_number = $first_invoice_number;
				update_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number', $invoice_number );
			}
		} else {
			$invoice_number = ++$last_invoice_number;
			update_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number', $invoice_number );
		}
		if ( ! empty( $length_invoice_number ) && ( strlen( $invoice_number ) < $length_invoice_number ) ) {
			$invoice_number_long = str_pad( $invoice_number, $length_invoice_number, '0', STR_PAD_LEFT );
		} else {
			$invoice_number_long = $invoice_number;
		}
		$final_invoice_number = $prefix_invoice_number . $invoice_number_long . $postfix_invoice_number;
		WCRed()->update_order_meta( $order_id, '_invoice_order_redsys', $final_invoice_number );
	}
}

/**
 * Add invoice number to customer email.
 *
 * @param int $order_id order id.
 */
function redsys_sort_invoice_orders_admin( $order_id ) {

	$reset_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_reset_invoice_number' );
	if ( 'yes' === $reset_invoice_number ) {
		redsys_check_current_year();
	}

	$last_invoice_number           = get_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number' );
	$before_prefix_invoice_number  = get_option( 'wc_settings_tab_redsys_sort_invoices_prefix_invoice_number' );
	$before_postfix_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_postfix_invoice_number' );
	$length_invoice_number         = get_option( 'wc_settings_tab_redsys_sort_invoices_length_invoice_number' );
	$prefix_invoice_number         = redsys_use_patterns( $before_prefix_invoice_number );
	$postfix_invoice_number        = redsys_use_patterns( $before_postfix_invoice_number );
	$get_invoice_if_exist          = WCRed()->get_order_meta( $order_id, '_invoice_order_redsys', true );

	if ( empty( $get_invoice_if_exist ) ) {
		if ( ! empty( $last_invoice_number ) ) {
			settype( $last_invoice_number, 'integer' );
		}
		if ( empty( $last_invoice_number ) ) {
			// Check if there is a option with the first invoice number.
			$first_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_first_invoice_number' );
			if ( empty( $first_invoice_number ) ) {
				$invoice_number = 1;
				update_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number', $invoice_number );
			} else {
				settype( $first_invoice_number, 'integer' );
				$invoice_number = $first_invoice_number;
				update_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number', $invoice_number );
			}
		} else {
			$invoice_number = ++$last_invoice_number;
			update_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number', $invoice_number );
		}
		if ( ! empty( $length_invoice_number ) && ( strlen( $invoice_number ) < $length_invoice_number ) ) {
			$invoice_number_long = str_pad( $invoice_number, $length_invoice_number, '0', STR_PAD_LEFT );
		} else {
			$invoice_number_long = $invoice_number;
		}
		$final_invoice_number = $prefix_invoice_number . $invoice_number_long . $postfix_invoice_number;
		WCRed()->update_order_meta( $order_id, '_invoice_order_redsys', $final_invoice_number );
	}
}
/**
 * Customer_email_invoice_number.
 *
 * @param int $order Order ID.
 */
function redsys_add_invoice_number_to_customer_email( $order ) {

	$invoice_number = redsys_check_add_invoice_number( $order );
	if ( empty( $invoice_number ) ) {
		printf( esc_html__( 'Order Number: %s', 'woocommerce-redsys' ), esc_html( $order ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
	} else {
		echo '<h2>';
		printf( esc_html__( 'Invoice Number: %s', 'woocommerce-redsys' ), esc_html( $invoice_number ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		echo '</h2>';
	}
}
/**
 * Customer_email_invoice_number.
 *
 * @param int $order Order ID.
 */
function redsys_check_add_invoice_number( $order ) {
	global $woocommerce, $post;

	$reset_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_reset_invoice_number' );
	if ( 'yes' === $reset_invoice_number ) {
		redsys_check_current_year();
	}
	$get_invoice_if_exist          = WCRed()->get_order_meta( $order, '_invoice_order_redsys', true );
	$last_invoice_number           = get_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number' );
	$last_invoice_number           = get_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number' );
	$before_prefix_invoice_number  = get_option( 'wc_settings_tab_redsys_sort_invoices_prefix_invoice_number' );
	$before_postfix_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_postfix_invoice_number' );
	$length_invoice_number         = get_option( 'wc_settings_tab_redsys_sort_invoices_length_invoice_number' );
	$prefix_invoice_number         = redsys_use_patterns( $before_prefix_invoice_number );
	$postfix_invoice_number        = redsys_use_patterns( $before_postfix_invoice_number );

	if ( ! empty( $last_invoice_number ) ) {
		settype( $last_invoice_number, 'integer' );
	}

	if ( empty( $last_invoice_number ) ) {
		// Check if there is a option with the first invoice number.
		$first_invoice_number = get_option( 'wc_settings_tab_redsys_sort_invoices_first_invoice_number' );
		if ( empty( $first_invoice_number ) ) {
			$invoice_number = 1;
		} else {
			settype( $first_invoice_number, 'integer' );
			$invoice_number = $first_invoice_number;
		}
	} else {
		$invoice_number = $last_invoice_number;
	}
	if ( ! empty( $length_invoice_number ) && ( strlen( $invoice_number ) < $length_invoice_number ) ) {
		$invoice_number_long = str_pad( $invoice_number, $length_invoice_number, '0', STR_PAD_LEFT );
	} else {
		$invoice_number_long = $invoice_number;
	}
	$final_invoice_number = $prefix_invoice_number . $invoice_number_long . $postfix_invoice_number;
	return $final_invoice_number;
}

/**
 * Customer_email_invoice_number.
 *
 * @param int $oldnumber Numer.
 * @param int $order Order ID.
 */
function redsys_show_invoice_number( $oldnumber, $order ) {
	$preorderprefix = get_option( 'wc_settings_tab_redsys_sort_invoices_prefix_order_number' );
	$preordersufix  = get_option( 'wc_settings_tab_redsys_sort_invoices_postfix_order_number' );
	$orderprefix    = redsys_use_patterns( $preorderprefix );
	$ordersufix     = redsys_use_patterns( $preordersufix );

	if ( empty( $ordersufix ) && empty( $orderprefix ) ) {
			$ordersufix = __( '-ORDER', 'woocommerce-redsys' );
	}

	$order = WCRed()->get_order_meta( $oldnumber, '_invoice_order_redsys', true );
	if ( empty( $order ) ) {
		$order = $orderprefix . $oldnumber . $ordersufix;
	}
	if ( is_checkout() ) {
		$order = $oldnumber;
	}
	return $order;
}

/**
 * Invoice Pattern.
 *
 * @param string $string_text String.
 */
function redsys_use_patterns( $string_text ) {
	$numericzero                   = preg_replace( '/(\{d\})/', date_i18n( 'd' ), $string_text );
	$numeric                       = preg_replace( '/(\{j\})/', date_i18n( 'j' ), $numericzero );
	$english_suffix                = preg_replace( '/(\{S\})/', date_i18n( 'S' ), $numeric );
	$full_name                     = preg_replace( '/(\{l\})/', date_i18n( 'l' ), $english_suffix );
	$three_letter                  = preg_replace( '/(\{D\})/', date_i18n( 'D' ), $full_name );
	$month_numericzero             = preg_replace( '/(\{m\})/', date_i18n( 'm' ), $three_letter );
	$month_numeric                 = preg_replace( '/(\{n\})/', date_i18n( 'n' ), $month_numericzero );
	$textual_full                  = preg_replace( '/(\{F\})/', date_i18n( 'F' ), $month_numeric );
	$textual_three                 = preg_replace( '/(\{M\})/', date_i18n( 'M' ), $textual_full );
	$year_numeric_four             = preg_replace( '/(\{Y\})/', date_i18n( 'Y' ), $textual_three );
	$year_numeric_two              = preg_replace( '/(\{y\})/', date_i18n( 'y' ), $year_numeric_four );
	$time_lowercase                = preg_replace( '/(\{a\})/', date_i18n( 'a' ), $year_numeric_two );
	$time_uppercase                = preg_replace( '/(\{A\})/', date_i18n( 'A' ), $time_lowercase );
	$hour_twelve_without_zero      = preg_replace( '/(\{g\})/', date_i18n( 'g' ), $time_uppercase );
	$hour_twelve_zero              = preg_replace( '/(\{h\})/', date_i18n( 'h' ), $hour_twelve_without_zero );
	$hour_twenty_four_without_zero = preg_replace( '/(\{G\})/', date_i18n( 'G' ), $hour_twelve_zero );
	$hour_twenty_four_zero         = preg_replace( '/(\{H\})/', date_i18n( 'H' ), $hour_twenty_four_without_zero );
	$minutes                       = preg_replace( '/(\{i\})/', date_i18n( 'i' ), $hour_twenty_four_zero );
	$final                         = preg_replace( '/(\{s\})/', date_i18n( 's' ), $minutes );

	return $final;
}
/**
 * Redsys Check Current Year.
 */
function redsys_check_current_year() {
		$current_year = date_i18n( 'Y' );
		$saved_year   = get_option( 'redsys_saved_year' );
		settype( $saved_year, 'integer' );

	if ( empty( $saved_year ) ) {
		add_option( 'redsys_saved_year', $current_year );
	} elseif ( $current_year > $saved_year ) {
		update_option( 'redsys_saved_year', $current_year );
		update_option( 'wc_settings_tab_redsys_sort_invoices_first_invoice_number', '0' );
		update_option( 'wc_settings_tab_redsys_sort_invoices_last_invoice_number', '0' );
	}
}

if ( 'yes' === get_option( 'redsys_disable_logos_checkout' ) ) {
	add_filter( 'woocommerce_redsys_icon', '__return_empty_string' );
	add_filter( 'woocommerce_applepayredsys_icon', '__return_empty_string' );
	add_filter( 'woocommerce_bizumcheckout_icon', '__return_empty_string' );
	add_filter( 'woocommerce_bizumredsys_icon', '__return_empty_string' );
	add_filter( 'woocommerce_directdebitredsys_icon', '__return_empty_string' );
	add_filter( 'woocommerce_googlepayredsys_icon', '__return_empty_string' );
	add_filter( 'woocommerce_googlepayredirecredsys_icon', '__return_empty_string' );
	add_filter( 'woocommerce_insite_icon', '__return_empty_string' );
	add_filter( 'woocommerce_masterpass_icon', '__return_empty_string' );
	add_filter( 'woocommerce_paygold_icon', '__return_empty_string' );
	add_filter( 'woocommerce_bank_redsys_icon', '__return_empty_string' );
}
