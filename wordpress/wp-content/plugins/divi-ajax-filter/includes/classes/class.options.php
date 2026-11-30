<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'DE_DF_options_interface' ) ) {
	class DE_DF_options_interface {

		var $licence;

		const P_CODE = 'DE_DAF';

		function __construct() {

			$this->licence = new DE_DF_LICENSE();

			// Run updates when landing on any of the plugin's licence/settings pages
			if ( isset( $_GET['page'] ) && in_array( $_GET['page'], [ 'de-daf-options', 'divi-daf-license', 'divi-engine' ], true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $this->options_update();
			}

			/**
			 * Add/remove this product from the global "needs license" list.
			 * (Skip if BodyCommerce defines a special path.)
			 */
			if ( ! defined( 'DE_DB_WOO_VERSION' ) ) {
				$de_get = get_option( 'de_plugins', [] );
				$product_key = array_search( self::P_CODE, $de_get, true );

				if ( ! $this->licence->licence_key_verify() ) {
					add_action( 'admin_notices', [ $this, 'admin_no_key_notices' ] );
					add_action( 'network_admin_notices', [ $this, 'admin_no_key_notices' ] );

					if ( $product_key === false ) {
						$de_get[] = self::P_CODE;
					}
				} else {
					if ( $product_key !== false ) {
						unset( $de_get[ $product_key ] );
					}
				}

				update_option( 'de_plugins', array_values( $de_get ) );
			}
		}

		function __destruct() {}

		/* ----------------------------
		 * Menus
		 * -------------------------- */

		function network_admin_menu() {
			if ( ! $this->licence->licence_key_verify() ) {
				$hookID = add_submenu_page(
					'divi-engine',
					'Divi Ajax Filter License',
					'Divi Ajax Filter License',
					'manage_options',
					'de-daf-options',
					[ $this, 'license_form_divi_daf' ]
				);
			} else {
				$hookID = add_submenu_page(
					'divi-engine',
					'Divi Ajax Filter License',
					'Divi Ajax Filter License',
					'manage_options',
					'de-daf-options',
					[ $this, 'licence_deactivate_form' ]
				);

				add_action( 'load-' . $hookID, [ $this, 'load_dependencies' ] );
				add_action( 'load-' . $hookID, [ $this, 'admin_notices' ] );
				add_action( 'admin_print_styles-' . $hookID, [ $this, 'admin_print_styles' ] );
				add_action( 'admin_print_scripts-' . $hookID, [ $this, 'admin_print_scripts' ] );
			}
		}

		function admin_menu() {
			if ( ! $this->licence->licence_key_verify() ) {
				$hookID = add_submenu_page(
					'divi-engine',
					'Divi Ajax Filter License',
					'Divi Ajax Filter License',
					'manage_options',
					'divi-daf-license',
					[ $this, 'license_form_divi_daf' ]
				);
			} else {
				$hookID = add_submenu_page(
					'divi-engine',
					'Divi Ajax Filter License',
					'Divi Ajax Filter License',
					'manage_options',
					'divi-daf-license',
					[ $this, 'licence_deactivate_form' ]
				);

				add_action( 'load-' . $hookID, [ $this, 'load_dependencies' ] );
			}

			add_action( 'load-' . $hookID, [ $this, 'admin_notices' ] );
			add_action( 'admin_print_styles-' . $hookID, [ $this, 'admin_print_styles' ] );
			add_action( 'admin_print_scripts-' . $hookID, [ $this, 'admin_print_scripts' ] );
		}

		/* ----------------------------
		 * Router + page selection
		 * -------------------------- */

		function options_interface() {
			if ( ! $this->licence->licence_key_verify() && ! is_multisite() ) {
				$this->license_form_divi_daf();
				return;
			}

			if ( ! $this->licence->licence_key_verify() && is_multisite() ) {
				$this->licence_multisite_require_nottice();
				return;
			}
		}

		function options_update() {
			// Activation or deactivation submit
			if ( isset( $_POST['daf_licence_form_submit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$this->licence_form_submit();
				return;
			}
		}

		function load_dependencies() {}
		function admin_print_styles() {}
		function admin_print_scripts() {}

		function admin_notices() {
			global $slt_form_submit_messages;

			if ( empty( $slt_form_submit_messages ) ) {
				return;
			}

			$messages = (array) $slt_form_submit_messages;

			if ( count( $messages ) > 0 ) {
				$messages_implode = implode( '</p><p>', $messages );
				echo "<div id='notice' class='updated error'><p>" . esc_html( $messages_implode ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		function admin_no_key_notices() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$screen = get_current_screen();

			if ( ! is_network_admin() ) {
				if ( isset( $screen->id ) && $screen->id === 'divi-daf-license' ) {
					return;
				}
				if ( ! is_plugin_active( 'divi-ajax-filter/divi-ajax-filter.php' ) ) {
					return;
				}

				?>
				<div class="updated error">
					<p>
						<?php
						echo esc_html__( 'Divi Ajax Filter is inactive, please enter your', 'divi-ajax-filter' );
						?>
						<a href="admin.php?page=divi-engine">
							<?php echo esc_html__( 'License Key', 'divi-ajax-filter' ); ?>
						</a>
						<?php echo esc_html__( 'to get updates', 'divi-ajax-filter' ); ?>
					</p>
				</div>
				<?php
			}
		}

		/* ----------------------------
		 * Form handlers
		 * -------------------------- */

		function licence_form_submit() {
			global $slt_form_submit_messages;

			// Verify nonce (single canonical nonce for this screen)
			$nonce  = isset( $_POST['daf_license_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['daf_license_nonce'] ) ) : '';
			$verify = $nonce ? wp_verify_nonce( $nonce, 'daf_license' ) : false;

			if ( ! $verify ) {
				wp_die( esc_html__( 'Security check failed.', 'divi-ajax-filter' ) );
			}

			$submit     = ! empty( $_POST['daf_licence_form_submit'] );
			$deactivate = ! empty( $_POST['daf_licence_deactivate'] );

			// Deactivate
			if ( $submit && $deactivate ) {
				$license_data = DE_DF_LICENSE::get_licence_data();
				$license_key  = $license_data['key'] ?? '';

				$args = [
					'woo_sl_action'     => 'deactivate',
					'licence_key'       => $license_key,
					'product_unique_id' => DE_DF_PRODUCT_ID,
					'domain'            => DE_DF_INSTANCE,
				];
				$request_uri = DE_DF_APP_API_URL . '?' . http_build_query( $args, '', '&' );
				$response    = wp_remote_get( $request_uri, [ 'timeout' => 15 ] );

				// Network / transport
				if ( is_wp_error( $response ) ) {
					$slt_form_submit_messages[] = sprintf(
						/* translators: 1: API URL, 2: error message */
						__( 'There was a problem connecting to %1$s. %2$s', 'divi-ajax-filter' ),
						DE_DF_APP_API_URL,
						$response->get_error_message()
					);
					return;
				}

				// HTTP status
				$code = (int) wp_remote_retrieve_response_code( $response );
				if ( $code !== 200 ) {
					if ( 403 === $code ) {
						$cf_ray = wp_remote_retrieve_header( $response, 'cf-ray' );

						$slt_form_submit_messages[] = sprintf(
							/* translators: %s: Cloudflare Ray ID */
							__( 'There was a problem connecting to diviengine.com. Our firewall may have blocked you. Ray ID: %s', 'divi-ajax-filter' ),
							$cf_ray ? $cf_ray : __( '(unavailable)', 'divi-ajax-filter' )
						);

					} else {

						$slt_form_submit_messages[] = sprintf(
							/* translators: 1: API URL, 2: HTTP status code */
							__( 'There was a problem connecting to %1$s (HTTP %2$d).', 'divi-ajax-filter' ),
							DE_DF_APP_API_URL,
							$code
						);
					}

					return;
				}

				// Parse data block
				$body   = wp_remote_retrieve_body( $response );
				$json   = json_decode( $body );
				$block  = is_array( $json ) ? end( $json ) : $json;

				if ( ! isset( $block->status ) ) {
					$slt_form_submit_messages[] = sprintf(
					/* translators: %s: API URL */
						__( 'There was a problem with the data block received from %s', 'divi-ajax-filter' ),
						DE_DF_APP_API_URL
					);
					return;
				}

				if ( $block->status === 'success' && $block->status_code === 's201' ) {
					$slt_form_submit_messages[] = $block->message;

					$license_data              = DE_DF_LICENSE::get_licence_data();
					$license_data['key']       = '';
					$license_data['last_check']= time();
					DE_DF_LICENSE::update_licence_data( $license_data ); // flushes cache

				} elseif ( in_array( $block->status_code, [ 'e002', 'e104', 'e110' ], true ) ) {
					$license_data              = DE_DF_LICENSE::get_licence_data();
					$license_data['key']       = '';
					$license_data['last_check']= time();
					DE_DF_LICENSE::update_licence_data( $license_data );
				} else {
					$slt_form_submit_messages[] = __( 'There was a problem deactivating the licence: ', 'divi-ajax-filter' ) . $block->message;
					return;
				}

				// Redirect after processing
				$current_url = 'http' . ( isset( $_SERVER['HTTPS'] ) ? 's' : '' ) . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotValidatedNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotValidatedNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Server variables for URL construction
				wp_safe_redirect( $current_url );
				exit;
			}

			// Activate
			if ( $submit && ! $deactivate ) {
				$license_key = isset( $_POST['license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['license_key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
				if ( $license_key === '' ) {
					$slt_form_submit_messages[] = __( "License Key can't be empty", 'divi-ajax-filter' );
					return;
				}

				$args = [
					'woo_sl_action'     => 'activate',
					'licence_key'       => $license_key,
					'product_unique_id' => DE_DF_PRODUCT_ID,
					'domain'            => DE_DF_INSTANCE,
				];
				$request_uri = DE_DF_APP_API_URL . '?' . http_build_query( $args, '', '&' );
				$response    = wp_remote_get( $request_uri, [ 'timeout' => 15 ] );

				// Network / transport
				if ( is_wp_error( $response ) ) {
					$slt_form_submit_messages[] = sprintf(
						/* translators: 1: API URL, 2: error message */
						__( 'There was a problem connecting to %1$s. %2$s', 'divi-ajax-filter' ),
						DE_DF_APP_API_URL,
						$response->get_error_message()
					);
					return;
				}

				// HTTP status
				$code = (int) wp_remote_retrieve_response_code( $response );
				if ( $code !== 200 ) {
					if ( 403 === $code ) {
						$cf_ray = wp_remote_retrieve_header( $response, 'cf-ray' );
						$slt_form_submit_messages[] = sprintf(
						/* translators: %s: Cloudflare Ray ID */
							__( 'There was a problem connecting to diviengine.com. Our firewall may have blocked you. Ray ID: %s', 'divi-ajax-filter' ),
							$cf_ray ? $cf_ray : __( '(unavailable)', 'divi-ajax-filter' )
						);
					} else {
						$slt_form_submit_messages[] = sprintf(
						/* translators: 1: API URL, 2: HTTP status code */
							__( 'There was a problem connecting to %1$s (HTTP %2$d).', 'divi-ajax-filter' ),
							DE_DF_APP_API_URL,
							$code
						);
					}
					return;
				}

				// Parse data block
				$body  = wp_remote_retrieve_body( $response );
				$json  = json_decode( $body );
				$block = is_array( $json ) ? end( $json ) : $json;

				if ( ! isset( $block->status ) ) {
					$slt_form_submit_messages[] = sprintf(
				/* translators: %s: API URL */
						__( 'There was a problem with the data block received from %s', 'divi-ajax-filter' ),
						DE_DF_APP_API_URL
					);
					return;
				}

				if ( $block->status === 'success' && in_array( $block->status_code, [ 's100', 's101' ], true ) ) {
					$slt_form_submit_messages['success'] = __( 'License Key Activated for ', 'divi-ajax-filter' ) . ( defined( 'DE_DF_PLUGIN_NAME' ) ? DE_DF_PLUGIN_NAME : 'Divi Ajax Filter' );

					$license_data                = DE_DF_LICENSE::get_licence_data();
					if ( empty( $license_data ) ) {
						$license_data = [];
					}
					$license_data['key']         = $license_key;
					$license_data['last_check']  = time();

					DE_DF_LICENSE::update_licence_data( $license_data ); // flushes cache

					// Optional redirect after message set
					$current_url = 'http' . ( isset( $_SERVER['HTTPS'] ) ? 's' : '' ) . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; // phpcs:ignore ET.Sniffs.ValidatedSanitizedInput.InputNotValidatedNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotValidatedNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Server variables for URL construction
					wp_safe_redirect( $current_url );
					exit;

				} else {
					$slt_form_submit_messages[] = __( 'There was a problem activating the licence: ', 'divi-ajax-filter' ) . $block->message;
					return;
				}
			}
		}

		/* ----------------------------
		 * Views
		 * -------------------------- */

		function license_form_divi_daf() {
			?>
			<div class="wrap">
				<div id="icon-settings" class="icon32"></div>
				<h2><?php esc_html_e( 'Divi Ajax Filter Software License', 'divi-ajax-filter' ); ?><br />&nbsp;</h2>

				<form id="form_data" name="form" method="post">
					<div class="postbox">

						<?php wp_nonce_field( 'divi_daf_license', 'daf_license_nonce' ); ?>
						<input type="hidden" name="daf_licence_form_submit" value="true" />

						<div class="section section-text ">
							<h4 class="heading"><?php esc_html_e( 'License Key', 'divi-ajax-filter' ); ?></h4>
							<div class="option">
								<div class="controls">
									<input type="text" value="" name="license_key" class="text-input">
								</div>
								<div class="explain">
									<?php esc_html_e( 'Enter the License Key you got when you bought this product. If you lost the key, you can retrieve it from', 'divi-ajax-filter' ); ?>
									<a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( 'My Account', 'divi-ajax-filter' ); ?></a><br />
									<?php esc_html_e( 'More keys can be generated from', 'divi-ajax-filter' ); ?>
									<a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( 'My Account', 'divi-ajax-filter' ); ?></a>
								</div>
							</div>
						</div>

					</div>

					<p class="submit">
						<input type="submit" name="Submit" class="button button-primary" value="<?php esc_attr_e( 'Save', 'divi-ajax-filter' ); ?>">
					</p>
				</form>
			</div>
			<?php
		}

		function licence_deactivate_form() {
			$license_data = DE_DF_LICENSE::get_licence_data();

			if ( is_multisite() ) {
				?>
				<div class="wrap">
					<div id="icon-settings" class="icon32"></div>
					<h2><?php esc_html_e( 'General Settings', 'divi-ajax-filter' ); ?></h2>
				<?php
			}
			?>
			<div id="form_data">
				<h2 class="subtitle"><?php esc_html_e( 'Divi Ajax Filter Software License', 'divi-ajax-filter' ); ?></h2>
				<div class="postbox">
					<form id="form_data" name="form" method="post">
						<?php wp_nonce_field( 'divi_daf_license', 'daf_license_nonce' ); ?>
						<input type="hidden" name="daf_licence_form_submit" value="true" />
						<input type="hidden" name="daf_licence_deactivate" value="true" />

						<div class="section section-text ">
							<h4 class="heading"><?php esc_html_e( 'License Key', 'divi-ajax-filter' ); ?></h4>
							<div class="option">
								<div class="controls">
									<?php if ( $this->licence->is_local_instance() ) : ?>
										<p><?php esc_html_e( 'Local instance, no key applied.', 'divi-ajax-filter' ); ?></p>
									<?php else : ?>
										<p>
											<b><?php echo esc_html( substr( (string) ( $license_data['key'] ?? '' ), 0, 20 ) ); ?>-xxxxxxxx-xxxxxxxx</b>
											&nbsp;&nbsp;&nbsp;
											<a class="button-primary" title="Deactivate" href="javascript:void(0)" onclick="jQuery(this).closest('form').submit();">
												<?php esc_html_e( 'Deactivate', 'divi-ajax-filter' ); ?>
											</a>
										</p>
									<?php endif; ?>
								</div>
								<div class="explain">
									<?php esc_html_e( 'You can generate more keys from', 'divi-ajax-filter' ); ?>
									<a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( 'My Account', 'divi-ajax-filter' ); ?></a>
								</div>
							</div>
						</div>
					</form>
				</div>
			</div>
			<?php
			if ( is_multisite() ) {
				?>
				</div>
				<?php
			}
		}

		function licence_multisite_require_nottice() {
			?>
			<div class="wrap">
				<div id="icon-settings" class="icon32"></div>
				<h2><?php esc_html_e( 'General Settings', 'divi-ajax-filter' ); ?></h2>

				<h2 class="subtitle"><?php esc_html_e( 'Divi Ajax Filter Software License', 'divi-ajax-filter' ); ?></h2>
				<div id="form_data">
					<div class="postbox">
						<div class="section section-text ">
							<h4 class="heading"><?php esc_html_e( 'License Key Required', 'divi-ajax-filter' ); ?>!</h4>
							<div class="option">
								<div class="explain">
									<?php esc_html_e( 'Enter the License Key you got when you bought this product. If you lost the key, you can retrieve it from', 'divi-ajax-filter' ); ?>
									<a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( 'My Account', 'divi-ajax-filter' ); ?></a><br />
									<?php esc_html_e( 'More keys can be generated from', 'divi-ajax-filter' ); ?>
									<a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( 'My Account', 'divi-ajax-filter' ); ?></a>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<?php
		}

		// Example: remove submenu if needed elsewhere
		function admin_remove_menu() {
			remove_submenu_page( 'divi-engine', 'de-daf-entries' );
		}
	}
}
