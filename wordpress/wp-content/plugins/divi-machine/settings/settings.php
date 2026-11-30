<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return (string)$needle !== '' && strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle) {
        return $needle !== '' && mb_strpos($haystack, $needle) !== false;
    }
}

if ( !function_exists( '_de_epanel_password_mask' ) ) {
	function _de_epanel_password_mask() {
		return '************';
	}
}

if ( !class_exists( 'de_menu' ) ) {
	class de_menu{
		function __construct() {
			add_action( 'admin_menu', array( $this, 'add_plugins_menu' ), 1 );
			add_action( 'admin_enqueue_scripts', array( $this, 'de_epanel_admin_scripts' ) );
			add_filter( 'wp_code_editor_settings', array( $this, 'de_epanel_enable_css_lint' ) );

			add_action( 'wp_ajax_de_save_epanel', array( $this, 'de_epanel_save_data' ) );

			add_action( 'view_notices', array( $this, 'de_epanel_license_notices' ) );
		}

		function de_epanel_save_data( ){
			global $deOptions, $deGlobalOptions;

			$license_callback = false;

			if ( isset($_POST['action']) ) {
				do_action( 'de_et_epanel_options' );

				$plugin_name = $_POST['plugin_name'];

				if ( empty($deGlobalOptions) || ( !isset( $deGlobalOptions[$plugin_name] ) && !is_array( $deGlobalOptions[$plugin_name] ) ) ) {
					if ( get_option( $plugin_name . '_options' ) ) {
						$deGlobalOptions[ $plugin_name ] = maybe_unserialize( get_option( $plugin_name . '_options' ) );
					} else {
						$deGlobalOptions[$plugin_name] = array();
					}
				}

				if ( 'de_save_epanel' === $_POST['action'] ) {
					check_admin_referer( 'de_epanel_nonce' );

					$options = $deOptions[ $plugin_name ];

					foreach ( $options as $sub_options ) {
						foreach ( $sub_options as $value ) {

							if ( isset( $value['id'] ) ) {
								$de_option_name = $value['id'];

								if ( $value['type'] == 'license') {
									$license_callback = call_user_func( $value['submit_function_name'] );
								} else {
									if ( isset( $_POST[ $value['id'] ] ) || 'checkbox_list' === $value['type'] || 'checkbox' === $value['type'] || 'checkbox2' === $value['type'] ) {
										if ( in_array( $value['type'], array( 'number', 'text', 'textlimit', 'password' ) ) ) {
											if( 'password' === $value['type'] && isset($de_option_name) && _de_epanel_password_mask() === $_POST[$de_option_name] ) {
												// The password was not modified so no need to update it
												continue;
											}

											if ( isset( $value['validation_type'] ) ) {
												// saves the value as integer
												if ( 'number' === $value['validation_type'] ) {
													$de_option_new_value = intval( stripslashes( $_POST[$value['id']] ) );
												}

												// makes sure the option is a url
												if ( 'url' === $value['validation_type'] ) {
													$de_option_new_value = esc_url_raw( stripslashes( $_POST[ $value['id'] ] ) );
												}

												// option is a date format
												if ( 'date_format' === $value['validation_type'] ) {
													$de_option_new_value = sanitize_option( 'date_format', $_POST[ $value['id'] ] );
												}

												/*
												 * html is not allowed
												 * wp_strip_all_tags can't be used here, because it returns trimmed text, some options need spaces ( e.g 'character to separate BlogName and Post title' option )
												 */
												if ( 'nohtml' === $value['validation_type'] ) {
													$de_option_new_value = stripslashes( wp_filter_nohtml_kses( $_POST[$value['id']] ) );
												}
												if ( 'apikey' === $value['validation_type'] ) {
													$de_option_new_value = stripslashes( sanitize_text_field( $_POST[ $value['id'] ]  ) );
												}
											} else {
												// use html allowed for posts if the validation type isn't provided
												if ( !is_array( $_POST[$value['id']] ) ) {
													$de_option_new_value = wp_kses_post( stripslashes( $_POST[ $value['id'] ] ) );
												} else {
													$de_option_new_value = stripslashes_deep( $_POST[$value['id']] );
												}
											}
										} elseif ( 'select' === $value['type'] ) {

											// select boxes that list pages / categories should save page/category ID ( as integer )
											if ( isset( $value['et_array_for'] ) && in_array( $value['et_array_for'], array( 'pages', 'categories' ) ) ) {
												$de_option_new_value = intval( stripslashes( $_POST[$value['id']] ) );
											} else { // html is not allowed in select boxes
												if ( !is_array( $_POST[$value['id']] ) ) {
													$de_option_new_value = sanitize_text_field( stripslashes( $_POST[$value['id']] ) );
												} else {
													$de_option_new_value = stripslashes_deep( $_POST[$value['id']] );
												}												
											}

										} elseif ( in_array( $value['type'], array( 'checkbox', 'checkbox2' ) ) ) {

											// saves 'on' value to the database, if the option is enabled
											if ( isset( $_POST[ $value['id'] ] ) ) {
												if ( $_POST[ $value['id'] ]  == 'on' ) {
													$de_option_new_value = '1';	
												} else if ( $_POST[ $value['id'] ] == 'off' ) {
													$de_option_new_value = '0';
												}												
											} else {
												$de_option_new_value = false;
											}

										} elseif ( 'upload' === $value['type'] ) {
											
											$de_option_new_value = stripslashes( $_POST[ $value['id'] ] );

										} elseif ( 'upload_file' === $value['type'] ) {

											// makes sure the option is a url											
											$de_option_new_value = esc_url_raw( stripslashes( $_POST[ $value['id'] ] ) );

										} elseif ( in_array( $value['type'], array( 'textcolorpopup', 'et_color_palette' ) ) ) {

											// the color value
											$de_option_new_value = sanitize_text_field( stripslashes( $_POST[$value['id']] ) );

										} elseif ( 'textarea' === $value['type'] ) {

											if ( isset( $value['validation_type'] ) ) {
												// html is not allowed
												if ( 'nohtml' === $value['validation_type'] ) {
													$de_option_new_value = wp_strip_all_tags( $_POST[ $value['id'] ] );
												}
											} else {
												if ( current_user_can( 'edit_theme_options' ) ) {
													$de_option_new_value = stripslashes( $_POST[ $value['id'] ] );
												} else {
													$de_option_new_value = stripslashes( wp_filter_post_kses( addslashes( $_POST[ $value['id'] ] ) ) ); // wp_filter_post_kses() expects slashed value
												}
											}

										} elseif ( 'de_editor' === $value['type'] ) {

											$de_option_new_value = stripslashes( $_POST[ $value['id'] ] );

										} elseif ( 'checkboxes' === $value['type'] ) {

											if ( isset( $value['value_sanitize_function'] ) && 'sanitize_text_field' === $value['value_sanitize_function'] ) {
												// strings
												$de_option_new_value = array_map( 'sanitize_text_field', stripslashes_deep( $_POST[ $value['id'] ] ) );
											} else {
												// saves categories / pages IDs
												$de_option_new_value = array_map( 'intval', stripslashes_deep( $_POST[ $value['id'] ] ) );
											}

										} elseif ( 'different_checkboxes' === $value['type'] ) {

											// saves 'author/date/categories/comments' options
											$de_option_new_value = array_map( 'sanitize_text_field', array_map( 'wp_strip_all_tags', stripslashes_deep( $_POST[$value['id']] ) ) );

										} elseif ( 'checkbox_list' === $value['type'] ) {
											// saves array of: 'value' => 'on' or 'off'
											$raw_checked_options = isset( $_POST[ $value['id'] ] ) ? stripslashes_deep( $_POST[ $value['id'] ] ) : array();
											$checkbox_options    = $value['options'];

											if ( is_callable( $checkbox_options ) ) {
												// @phpcs:ignore Generic.PHP.ForbiddenFunctions.Found
												$checkbox_options = call_user_func( $checkbox_options );
											}

											$allowed_values = array_values( $checkbox_options );

											if ( isset( $value['et_save_values'] ) && $value['et_save_values'] ) {
												$allowed_values = array_keys( $checkbox_options );
											}

											$de_option_new_value = array();

											foreach ( $allowed_values as $allowed_value ) {
												$de_option_new_value[ $allowed_value ] = in_array( $allowed_value, $raw_checked_options ) ? '1' : '0';
											}
										} else if ( 'image_radio' === $value['type'] ) {
											$de_option_new_value = isset( $_POST[ $value['id'] ] ) ? stripslashes_deep( $_POST[ $value['id'] ] ) : '';
										}
									}

									if ( isset($value['id']) && isset( $_POST[ $value['id'] ] ) ) {
										if ( false !== $de_option_name && false !== $de_option_new_value ) {
											$deGlobalOptions[$plugin_name][$de_option_name] = $de_option_new_value;
										}
									}
								}
							}
						}
					}

					update_option( $plugin_name . '_options', $deGlobalOptions[ $plugin_name ] );
				}
			}

			wp_send_json( array('result' => $license_callback ) );
		}


		function add_plugins_menu() {

			
			global $deMenus, $menu;

			$menuExist = false;

			foreach($menu as $item) {
				if(strtolower($item[0]) == strtolower('Divi Engine')) {
					$menuExist = true;
				}
			}

			if ( !$menuExist ) {
				$icon = plugins_url( 'images/dash-icon.svg', __FILE__ );
				add_menu_page( __( 'Divi Engine', 'divi-engine' ), __( 'Divi Engine', 'divi-engine' ), 'manage_options', 'divi-engine', 'divi_engine_page', $icon );
				$menuExist = true;
			}

			if ( $menuExist ) {
				foreach ( $deMenus as $plugin_name => $menus ) {
					foreach ( $menus as $menu_slug => $cur_menu ) {
						if ( $menu_slug != 'divi-engine' ) {
							add_submenu_page( 'divi-engine', $cur_menu[0], $cur_menu[1], 'manage_options', $menu_slug, array( $this, 'create_menu_page' ), $cur_menu[2] );
						}
					}
				}
			}
		}

		public function de_epanel_license_notices() {
			
			global $slt_form_submit_messages;
			
			if($slt_form_submit_messages == '')
				return;
	
			$messages = $slt_form_submit_messages;

			if(count($messages) > 0) {
				$messages_implode = implode("</p><p>", $messages);
				if (!array_key_exists('success', $messages)) {
				?> 
				<div class='license-updated license-error'><p><?php echo esc_html( $messages_implode ) ?></p></div>
				<?php } else {
					?>
					<div class='license-updated license-success'><p><?php echo esc_html( $messages_implode ) ?></p></div>
					<?php
				}
			}
		}

		function de_epanel_enable_css_lint( $settings ){
			$modes = array( 'text/css', 'css', 'text/x-scss', 'text/x-less', 'text/x-sass' );
			
			if ( in_array( $settings['codemirror']['mode'], $modes, true ) ) {
				$settings['codemirror']['lint'] = true;
				$settings['codemirror']['gutters'] = array( 'CodeMirror-lint-markers' );
			}

			return $settings;
		}

		function ajaxSecurityChecker() {
			if ( empty( $_POST['nonce'] ) ) {
				wp_send_json_error( __( 'Security check failed, please refresh the page and try again.', 'divi-engine' ) );
			}
			if ( ! wp_verify_nonce( $_POST['nonce'], 'de-ajax-button' ) ) { // phpcs:ignore
				wp_send_json_error( __( 'Security check failed, please refresh the page and try again.', 'divi-engine' ) );
			}
		}

		function de_epanel_admin_scripts( $hook ) {
			$current_screen = get_current_screen();

			// if et_get_theme_version is not defined, then we are not using Divi

			if ( ! function_exists( 'et_get_theme_version' ) ) {
				return;
			}

			if ( ! wp_style_is( 'et-core-admin', 'enqueued' ) ) {
				wp_enqueue_style( 'et-core-admin-epanel', ET_CORE_URL . '/admin/css/core.css', array(), et_get_theme_version() );
			}

			if ( str_starts_with($current_screen->id, 'divi-engine' ) || str_contains( $current_screen->id, 'dmach_post') || str_contains( $current_screen->id, 'dmach_tax')) {
				// if ET_CORE_TYPE is not defined, then we are not using Divi
				if ( ! defined( 'ET_CORE_TYPE' ) ) {
					return;
				}

				// if ET_CORE_TYPE is not 'theme', then we are not using Divi
				if ( 'theme' !== ET_CORE_TYPE ) {
					wp_enqueue_style( 'epanel-style', plugins_url( 'css/panel.css', __FILE__) );
				} else {
					wp_enqueue_style( 'epanel-style', get_template_directory_uri() . '/epanel/css/panel.css', array(), et_get_theme_version() );
				}
			}

			if ( wp_style_is( 'activecampaign-subscription-forms', 'enqueued' ) ) {
				// activecampaign-subscription-forms style breaks the panel.
				wp_dequeue_style( 'activecampaign-subscription-forms' );
			}

			// ePanel on theme others than Divi might want to add specific styling
			/*if ( ! apply_filters( 'et_epanel_is_divi', $is_divi ) ) {
				wp_enqueue_style( 'epanel-theme-style', apply_filters( 'et_epanel_style_url', get_template_directory_uri() . '/style-epanel.css'), array( 'epanel-style' ), et_get_theme_version() );
			}*/

			$this->de_divi_epanel_admin_js();

		}

		function de_divi_epanel_admin_js(){
			global $current_plugin;

			$current_screen = get_current_screen();

			$load_js = str_starts_with($current_screen->id, 'divi-engine' ) || str_contains( $current_screen->id, 'dmach_post') || str_contains( $current_screen->id, 'dmach_tax');

			$load_js = apply_filters( 'de_load_epanel_js', $load_js );

			if ( $load_js ) {

				$epanel_jsfolder = ET_CORE_URL . '/admin/js'; //get_template_directory_uri() . '/epanel/js';

				et_core_load_main_fonts();

				wp_register_script( 'epanel_colorpicker', $epanel_jsfolder . '/colorpicker.js', array(), et_get_theme_version() );
				wp_register_script( 'epanel_eye', $epanel_jsfolder . '/eye.js', array(), et_get_theme_version() );
				wp_register_script( 'epanel_checkbox', $epanel_jsfolder . '/checkbox.js', array(), et_get_theme_version() );
				wp_enqueue_script( 'wp-color-picker' );
				wp_enqueue_style( 'wp-color-picker' );

				$wp_color_picker_alpha_uri = defined( 'ET_BUILDER_URI' ) ? ET_BUILDER_URI . '/scripts/ext/wp-color-picker-alpha.min.js' : $epanel_jsfolder . '/wp-color-picker-alpha.min.js';

				wp_enqueue_script( 'wp-color-picker-alpha', $wp_color_picker_alpha_uri, array( 'jquery', 'wp-color-picker' ), et_get_theme_version(), true );

				wp_enqueue_script( 'epanel_functions_init', $epanel_jsfolder . '/functions-init.js', array( 'jquery', 'jquery-ui-tabs', 'jquery-form', 'epanel_colorpicker', 'epanel_eye', 'epanel_checkbox', 'wp-color-picker-alpha' ), et_get_theme_version() );
				/* wp_localize_script( 'epanel_functions_init', 'ePanelSettings', array(
					'clearpath'      => get_template_directory_uri() . '/epanel/images/empty.png',
					'de_epanel_nonce'   => wp_create_nonce( 'de_epanel_nonce' ),
					'help_label'     => esc_html__( 'Help', $current_plugin ),
					'et_core_nonces' => et_core_get_nonces(),
					'allowedCaps'    => array(
						'portability' => et_pb_is_allowed( 'portability' ) ? et_pb_is_allowed( 'et_code_snippets_portability' ) : false,
						'addLibrary'  => et_pb_is_allowed( 'divi_library' ) ? et_pb_is_allowed( 'add_library' ) : false,
						'saveLibrary' => et_pb_is_allowed( 'divi_library' ) ? et_pb_is_allowed( 'save_library' ) : false,
					),
					'i18n'           => [
						// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain -- Following the standard.
						'Code Snippet' => esc_html__( 'Code Snippet', $current_plugin ),
					],
				) ); */

				wp_localize_script( 'epanel_functions_init', 'ePanelishSettings', array(
					'clearpath'       => get_template_directory_uri() . '/epanel/images/empty.png',
					'de_epanel_nonce'   => wp_create_nonce( 'de_epanel_nonce' ),
					'help_label'      => esc_html__( 'Help', 'divi-machine' ),
					'et_core_nonces'  => et_core_get_nonces(),
				) );

				wp_enqueue_script( 'de_settings', plugins_url( 'js/de_settings.js', __FILE__)  , array( 'jquery' ), '1.1', true );
				wp_enqueue_style( 'de_settings', plugins_url( 'css/settings.css', __FILE__) );

				// Use WP 4.9 CodeMirror Editor for some fields
				if ( function_exists( 'wp_enqueue_code_editor' ) ) {
					wp_enqueue_code_editor(
						array(
							'type' => 'text/css',
						)
					);
					// Required for Javascript mode
					wp_enqueue_script( 'jshint' );
					wp_enqueue_script( 'htmlhint' );
				}

				wp_enqueue_script( 'de_epanel_uploader', plugins_url( 'js/custom_uploader.js', __FILE__), array('jquery', 'media-upload', 'thickbox'), et_get_theme_version() );
				wp_enqueue_media();
				wp_localize_script( 'de_epanel_uploader', 'epanel_uploader', array(
					'media_window_title' => esc_html__( 'Choose an File', 'divi-engine' ),
				) );
			}
		}

		function create_menu_page() {
			global $deMainTabs, $deTabNames, $deMenus, $deOptions;

			$menu_slug 		= $_GET['page'];
			$menu_tabs 		= array();
			$tabs           = array();
			$current_plugin = '';

			foreach( $deMainTabs as $plugin_name => $plugin_tabs ) {
				if ( isset( $plugin_tabs[$menu_slug] ) ) {
					$menu_tabs = $plugin_tabs[$menu_slug];
					$current_plugin = $plugin_name;
					break;
				}
			}

			$options = $deOptions[ $current_plugin ][ $menu_slug ];

			if ( $menu_slug != 'divi-engine' ) {
				foreach( $menu_tabs as $tab_slug ) {
					if ( isset( $deTabNames[ $current_plugin ][ $menu_slug ][ $tab_slug ] ) ) {
						$tabs[ $tab_slug ] = $deTabNames[ $current_plugin ][ $menu_slug ][ $tab_slug ];
					}
				}	
			}
			$licenses = array();

			$licenses = apply_filters( "divi_engine_license_data", $licenses );

			$plugins = apply_filters( "divi_engine_plugins", array());
			
			if ( isset($_GET['saved']) ) {
				if ( $_GET['saved'] ) echo '<div id="message" class="updated fade"><p><strong>' . esc_html( $current_plugin ) . ' ' . esc_html__( 'settings saved.', $current_plugin ) . '</strong></p></div>';
			}

			if ( isset($_GET['reset']) ) {
				if ( $_GET['reset'] ) echo '<div id="message" class="updated fade"><p><strong>' . esc_html( $current_plugin ) . ' ' . esc_html__( 'settings reset.', $current_plugin ) . '</strong></p></div>';
			}
		?>
			<div id="wrapper" class="<?php echo ($menu_slug != 'divi-engine' && isset($licenses[$current_plugin]) && empty($licenses[$current_plugin])) ? 'no-license' : ''; ?>">
				<div id="panel-wrap">

				<?php if ( $menu_slug != 'divi-engine' ) { ?>

					<div id="epanel-top">
						<button class="et-save-button" id="de-epanel-save-top"><?php esc_html_e( 'Save Changes', $current_plugin ); ?></button>
					</div>

				<?php } ?>

					<form method="post" id="main_options_form" enctype="multipart/form-data">
						<div id="epanel-wrapper">
							<div id="epanel" class="et-onload">
								<div id="epanel-content-wrap">
									<?php
									$current_plugin_license = isset($licenses[$current_plugin]) ? $licenses[$current_plugin] : '';
									$epanel_content_class = ($menu_slug != 'divi-engine' && $current_plugin_license == '')?'divi-engine':'';
									?>
									<div id="epanel-content" class="<?php echo $epanel_content_class;?>">

									<?php if ( $menu_slug != 'divi-engine' ) { ?>

										<div id="epanel-header">
											<h1 id="epanel-title"><?php echo esc_html__( $deMenus[ $current_plugin ][ $menu_slug ][0], $current_plugin ); ?></h1>
											<a href="#" class="et-defaults-button epanel-reset" title="<?php esc_attr_e( 'Reset to Defaults', $current_plugin ); ?>"><span class="label"><?php esc_html_e( 'Reset to Defaults', $current_plugin ); ?></span></a>
										</div>
										<ul id="epanel-mainmenu">
											<?php
												foreach ( $tabs as $tab_slug => $tab_name ) {

													printf( '<li><a href="#wrap-%1$s">%2$s</a></li>', esc_attr( $tab_slug ), esc_html( $tab_name ) );
												}
											?>
										</ul><!-- end epanel mainmenu -->

									<?php } ?>

										<?php
										foreach ($options as $value) {
											if ( ! isset( $value['type'] ) ) {
												continue;
											}

											if ( isset( $value['dynamic'] ) && $value['dynamic'] ) {
												continue;
											}

											if ( ! empty( $value[ 'depends_on' ] ) ) {
												// function defined in 'depends on' key returns false, if a setting shouldn't be displayed
												// @phpcs:ignore Generic.PHP.ForbiddenFunctions.Found
												if ( ! call_user_func( $value[ 'depends_on' ] ) ) {
													continue;
												}
											}

											$is_new_global_setting    = false;
											$global_setting_main_name = $global_setting_sub_name = '';

											if ( isset( $value['is_global'] ) && $value['is_global'] && ! empty( $value['id'] ) ) {
												$is_new_global_setting    = true;
												$global_setting_main_name = isset( $value['main_setting_name'] ) ? sanitize_text_field( $value['main_setting_name'] ) : '';
												$global_setting_sub_name  = isset( $value['sub_setting_name'] ) ? sanitize_text_field( $value['sub_setting_name'] ) : '';
											}

											// Is hidden option
											$is_hidden_option        = isset( $value['hide_option'] ) && $value['hide_option'];
											$hidden_option_classname = $is_hidden_option ? ' et-hidden-option' : '';
											$disabled                = $is_hidden_option ? 'disabled="disabled"' : '';
											$condition_field		 = isset( $value['condition_field'] ) ? ' data-condition-field="' . $value['condition_field'] . '"' : '';
											$condition_value		 = isset( $value['condition_value'] ) ? ' data-condition-value="' . $value['condition_value'] . '"' : '';

											if ( in_array( $value['type'], array('number', 'text', 'textlimit', 'textarea', 'select', 'sortable', 'checkboxes', 'different_checkboxes', 'colorpicker', 'textcolorpopup', 'upload', 'upload_file', 'callback_function', 'et_color_palette', 'password', 'de_editor', 'de_button', 'de_ajax_button', 'radio', 'image_radio' ) ) ) { ?>
													<div class="et-epanel-box <?php echo ($condition_field != '' && $condition_value != '')?'condition_field':'';?>" <?php echo $condition_field;?> <?php echo $condition_value;?>>
														<div class="et-box-title" <?php if ( !isset( $value['name'] ) || $value['name'] == "" ): ?> style="width:0 !important;" <?php endif; ?>>
															<h3><?php echo !empty( $value['name'] )?esc_html( $value['name'] ):''; ?></h3>
															<div class="et-box-descr">
																<p><?php
																if ( isset( $value['desc'] ) ) {
																	echo wp_kses( $value['desc'],
																		array(
																			'a' => array(
																				'href'   => array(),
																				'title'  => array(),
																				'target' => array(),
																			),
																		)
																	);
																}
																?></p>
															</div> <!-- end et-box-desc-content div -->
														</div> <!-- end div et-box-title -->

														<div class="et-box-content" <?php if( !isset($value['name']) || $value['name'] == ""): ?> style="padding-left:0 !important;" <?php endif; ?>>

													<?php 
														if ( '' !== $global_setting_main_name ) {
															if ( ! $setting = get_site_option( $global_setting_main_name ) ) {
																$setting = get_option( $global_setting_main_name, array() );
															}

															$et_input_value = isset( $setting[ $global_setting_sub_name ] ) ? $setting[ $global_setting_sub_name ] : (isset($value['std'])?$value['std']:'');
														} else {
															$et_input_value = !empty( $value['id'] )?de_get_option_value( $plugin_name, $value['id'] ):'';
															$et_input_value = isset( $et_input_value )  ? $et_input_value : (isset($value['std'])?$value['std']:'');
														}

													?>

													<?php if ( in_array( $value['type'], array( 'text', 'password' ) ) ) { ?>

														<?php
														if (is_array($et_input_value)) {
															$et_input_value = array_map('stripslashes', $et_input_value);
														} else {
															$et_input_value = stripslashes($et_input_value);
														}

															if ( isset( $value['use_std'] ) && $value['use_std'] ) {
																$et_input_value = $value['std'];
															}

															if( 'password' === $value['type'] && !empty( $et_input_value ) ) {
																$et_input_value = _de_epanel_password_mask();
															}

															if ( isset( $value['multiple'] ) && $value['multiple'] ) {
																$input_name = $value['id'] . '[]';
															} else {
																$input_name = $value['id'];
															}
														?>

														<input name="<?php echo esc_attr( $input_name ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>" type="<?php echo esc_attr( $value['type'] ); ?>" value="<?php echo esc_attr( $et_input_value ); ?>" />

														<?php } elseif ( 'number' === $value['type'] ) { ?>

														<?php
															$et_input_value = stripslashes( $et_input_value );
														?>

														<input name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>" type="number" max="<?php echo esc_attr( $value['max'] ); ?>" min="<?php echo esc_attr( $value['min'] ); ?>" step="<?php echo esc_attr( $value['step'] );?>" value="<?php echo esc_attr( $et_input_value ); ?>" />

														<?php } elseif ( 'textlimit' === $value['type'] ) { ?>
														
														<?php
															$et_input_value = et_get_option( $value['id'], '', '', false, $is_new_global_setting, $global_setting_main_name, $global_setting_sub_name );
															$et_input_value = ! empty( $et_input_value ) ? $et_input_value : $value['std'];
															$et_input_value = stripslashes( $et_input_value );
														?>

														<?php
															$et_input_value = stripslashes( $et_input_value );
														?>

														<input name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>" type="text" maxlength="<?php echo esc_attr( $value['max'] ); ?>" size="<?php echo esc_attr( $value['max'] ); ?>" value="<?php echo esc_attr( $et_input_value ); ?>" />
													<?php } elseif ( 'colorpicker' === $value['type'] ) { ?>

														<div id="colorpickerHolder"></div>

													<?php } elseif ( 'textcolorpopup' === $value['type'] ) { ?>

														<input name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>" class="colorpopup" type="text" value="<?php echo esc_attr( $et_input_value ); ?>" />

													<?php } elseif ( 'textarea' === $value['type'] ) { ?>

														<textarea name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>"><?php echo esc_textarea( $et_input_value ); ?></textarea>

													<?php } elseif ( 'de_editor' === $value['type'] ) { ?>

														<textarea name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>" class="de_editor_<?php echo $value['editor_type'];?>"><?php echo esc_textarea( $et_input_value ); ?></textarea>
													<?php } elseif ( 'de_ajax_button' === $value['type'] ) { ?>

													<?php
														$et_button_data = sprintf( ' data-nonce="%1$s"', esc_attr( wp_create_nonce( 'de-ajax-button' ) ) );
														$et_button_data .= isset( $value['button_text'] ) ? sprintf( ' data-button_text="%1$s"', esc_attr( $value['button_text'] ) ) : '';
														$et_button_data .= isset( $value['data_filter_callback'] ) ? sprintf( ' data-filter_callback="%1$s"', esc_attr( $value['data_filter_callback'] ) ) : '';
														$et_button_data .= isset( $value['action'] ) ? sprintf( ' data-action="%1$s"', esc_attr( $value['action'] ) ) : '';
														$et_button_data .= isset( $value['success_callback'] ) ? sprintf( ' data-success_callback="%1$s"', esc_attr( $value['success_callback'] ) ) : '';
														if ( !empty( $value['action'] ) ) {
															add_action( 'wp_ajax_' . $value['action'], array( $this, 'ajaxSecurityChecker' ), 1 );	
														}														
													?>

														<div class="de-button">
															<input class="de_ajax_button et-button <?php echo implode(' ', $value['class']);?>" type="button"<?php echo et_core_esc_previously( $et_button_data ); ?> value="<?php esc_attr_e( $value['button_text'], $current_plugin ); ?>" />
														</div>
													<?php } elseif ( 'de_button' === $value['type'] ) { ?>

													<?php
														$et_button_data = isset( $value['callback'] ) ? sprintf( ' data-callback="%1$s"', esc_attr( $value['callback'] ) ) : '';
													?>
														<div class="de-button">
															<input class="de_button et-button <?php echo $value['class'];?>" type="button"<?php echo et_core_esc_previously( $et_button_data ); ?> value="<?php esc_attr_e( $value['button_text'], $current_plugin ); ?>" />
														</div>
													<?php } elseif ( 'upload' === $value['type'] ) { ?>

														<div class="et-upload-box-img">
															<?php
																$et_upload_button_data = isset( $value['button_text'] ) ? sprintf( ' data-button_text="%1$s"', esc_attr( $value['button_text'] ) ) : '';
																$img_tag_added = false;
																if(isset($et_input_value) && !empty($et_input_value)) {															
																	if(is_numeric($et_input_value)) {
																		$et_input_src = wp_get_attachment_image_src( $et_input_value );
																		if(!empty($et_input_src) && isset($et_input_src[0])) {
																			$img_tag_added = true;																			
																			?>
																			<img src="<?php echo is_numeric($et_input_src[0]) ? intval($et_input_src[0]) : esc_url($et_input_src[0]);?>" height="100" width="100"/>
																			<?php
																		}
																	}
																}
																$style_display_none = '';
																if(false === $img_tag_added) {
																	$style_display_none = 'style="display:none"';
																	?>
																		<img src="<?php echo esc_url($et_input_src[0]);?>" height="100" width="100" style="display:none;"/>
																	<?php
																}
															?>
		
															<input id="<?php echo esc_attr( $value['id'] ); ?>" class="et-upload-field" type="hidden" size="90" name="<?php echo esc_attr( $value['id'] ); ?>" value="<?php echo esc_url( $et_input_value ); ?>" />
														</div>
														<div class="et-upload-buttons">															
															<span class="et-upload-image-reset" <?php echo $style_display_none;?>><?php esc_html_e( 'Reset', $current_plugin ); ?></span>
															<input class="et-upload-image-button" type="button"<?php echo et_core_esc_previously( $et_upload_button_data ); ?> value="<?php esc_attr_e( 'Upload', $current_plugin ); ?>" />
														</div>

														<div class="clear"></div>
														<?php } elseif ( 'upload_file' === $value['type'] ) { ?>														

													<?php
														$et_upload_button_data = isset( $value['button_text'] ) ? sprintf( ' data-button_text="%1$s"', esc_attr( $value['button_text'] ) ) : '';
													?>

														<input id="<?php echo esc_attr( $value['id'] ); ?>" class="et-upload-field" type="text" size="90" name="<?php echo esc_attr( $value['id'] ); ?>" value="<?php echo esc_url( $et_input_value ); ?>" />
														<div class="et-upload-buttons upload_file">
															<span class="et-upload-image-reset"><?php esc_html_e( 'Reset', $current_plugin ); ?></span>
															<input class="et-upload-image-button" type="button"<?php echo et_core_esc_previously( $et_upload_button_data ); ?> value="<?php esc_attr_e( 'Upload', $current_plugin ); ?>" />
														</div>

														<div class="clear"></div>
														

													<?php } elseif ( 'select' === $value['type'] ) { 
															
															if ( isset( $value['multiple'] ) && $value['multiple'] ) {
																$input_name = $value['id'] . '[]';
															} else {
																$input_name = $value['id'];
															}

															if ( isset( $value['use_std'] ) && $value['use_std'] ) {
																$et_input_value = $value['std'];
															}
													?>

														<select name="<?php echo esc_attr( $input_name ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>">
															<?php 
																$has_optgroup = false;
																foreach ( $value['options'] as $option_key => $option ) { ?>
																<?php
																	$et_select_active = '';
																	$et_use_option_values = ( isset( $value['et_array_for'] ) && in_array( $value['et_array_for'], array( 'pages', 'categories' ) ) ) ||
																	( isset( $value['et_save_values'] ) && $value['et_save_values'] ) ? true : false;

																	if ( is_array( $option ) ) {
																		if ( $has_optgroup ) {
																			echo '</optgroup>';
																		}
																		echo '<optgroup label="' . $option_key . '">';
																		$has_optgroup = true;
																		foreach ( $option as $sub_key => $sub_option ) {
																			$sub_option = strval( $sub_option );
																			$et_select_active = '';
																			if ( ( $et_use_option_values && ( $et_input_value === $sub_key ) ) || ( stripslashes( $et_input_value ) === trim( stripslashes( $sub_option ) ) ) || ( ! $et_input_value && isset( $value['std'] ) && stripslashes( $sub_option ) === stripslashes( $value['std'] ) ) )
																				$et_select_active = ' selected="selected"';
																		?>
																			<option<?php if ( $et_use_option_values ) echo ' value="' . esc_attr( $sub_key ) . '"'; ?> <?php echo et_core_esc_previously( $et_select_active ); ?>><?php echo esc_html( trim( $sub_option ) ); ?></option>
																		<?php
																		}
																	} else {
																		$option_key = strval( $option_key );
																		if ( ( $et_use_option_values && ( $et_input_value === $option_key ) ) || ( stripslashes( $et_input_value ) === trim( stripslashes( $option_key ) ) ) || ( ! $et_input_value && isset( $value['std'] ) && stripslashes( $option_key ) === stripslashes( $value['std'] ) ) )
																				$et_select_active = ' selected="selected"';
																?>
																<option<?php if ( $et_use_option_values ) echo ' value="' . esc_attr( $option_key ) . '"'; ?> <?php echo et_core_esc_previously( $et_select_active ); ?>><?php echo esc_html( trim( $option ) ); ?></option>
															<?php 
																	} 
																}

																if ( $has_optgroup ) {
																	echo '</optgroup>';
																}
															?>
														</select>

													<?php } elseif ( 'sortable' === $value['type'] ) { ?>

														<?php

														if ( empty( $value['options'] ) ) {
															esc_html_e( "You don't have pages", $current_plugin );
														} else {
															$i = 1;
															$className = 'inputs';

															// Get option value from database
															$options = de_get_option_value( $plugin_name, $value['id'] );
															$use_saved_value = true;

															if ( empty( $options ) ) {
																$options = $value['options'];
																$use_saved_value = false;
															}
															?>
															<ul class="de_sortable">
															<?php
															
															foreach ( $options as $option_key => $option ) {
																?>
																	<li class="de_sortable_item">
																		<i class="dashicons dashicons-menu"></i>
																		<input type="hidden" name="<?php echo esc_attr( $value['id'] ); ?>[]" value="<?php echo esc_attr( $option ); ?>" <?php echo esc_html( $checked ); ?> />
																		<label><?php echo ($use_saved_value)?esc_html( $value['options'][$option] ):esc_html( $value['options'][$option_key] ); ?></label>
																	</li>
																<?php 
															}
															?>
															</ul>
														<?php
														}
														?>
														<br class="et-clearfix"/>

													<?php } elseif ( 'radio' === $value['type'] ) { ?>
														<?php 
															$className = 'inputs different';

															foreach ( $value['options'] as $option_key => $option ) { 
																$et_select_active = '';
																$et_use_option_values = ( isset( $value['et_array_for'] ) && in_array( $value['et_array_for'], array( 'pages', 'categories' ) ) ) ||
																( isset( $value['et_save_values'] ) && $value['et_save_values'] ) ? true : false;

																$option_key = strval( $option_key );
																$et_checkboxes_label = $value['id'] . '-' . $option_key;

																if ( ( $et_use_option_values && ( $et_input_value === $option_key ) ) || ( stripslashes( $et_input_value ) === trim( stripslashes( $option_key ) ) ) || ( ! $et_input_value && isset( $value['std'] ) && stripslashes( $option_key ) === stripslashes( $value['std'] ) ) )
																		$et_select_active = ' checked="checked"';
														?>
															<p class="<?php echo esc_attr( $className ); ?>">
																<input type="radio" class="et-usual-radio" name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $et_checkboxes_label ); ?>" <?php if ( $et_use_option_values ) echo ' value="' . esc_attr( $option_key ) . '"'; ?> <?php echo et_core_esc_previously( $et_select_active ); ?> />
																<label for="<?php echo esc_attr( $et_checkboxes_label ); ?>"><?php echo esc_html( $option ); ?></label>
															</p>
														<?php 
															}
														?>

													<?php } elseif ( 'image_radio' === $value['type'] ) { ?>
														<?php 
															$className = 'inputs different image-radio';

															foreach ( $value['options'] as $option_key => $option ) { 
																$et_select_active = '';
																$et_use_option_values = ( isset( $value['et_array_for'] ) && in_array( $value['et_array_for'], array( 'pages', 'categories' ) ) ) ||
																( isset( $value['et_save_values'] ) && $value['et_save_values'] ) ? true : false;

																$option_key = strval( $option_key );
																$et_checkboxes_label = $value['id'] . '-' . $option_key;

																if ( ( $et_use_option_values && ( $et_input_value === $option_key ) ) || ( stripslashes( $et_input_value ) === trim( stripslashes( $option_key ) ) ) || ( ! $et_input_value && isset( $value['std'] ) && stripslashes( $option_key ) === stripslashes( $value['std'] ) ) )
																		$et_select_active = ' checked="checked"';
														?>
															<p class="<?php echo esc_attr( $className ); ?>">
																<input type="radio" class="et-usual-radio" name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $et_checkboxes_label ); ?>" <?php if ( $et_use_option_values ) echo ' value="' . esc_attr( $option_key ) . '"'; ?> <?php echo et_core_esc_previously( $et_select_active ); ?> />
																<label for="<?php echo esc_attr( $et_checkboxes_label ); ?>"><img style="<?php echo isset($value['height'])?"height:".$value['height']:'';?>" src="<?php echo esc_html( $option ); ?>"/></label>
															</p>
														<?php 
															}
														?>

													<?php } elseif ( 'checkboxes' === $value['type'] ) { ?>

														<?php
														if ( empty( $value['options'] ) ) {
															esc_html_e( "You don't have pages", $current_plugin );
														} else {
															$i = 1;
															$className = 'inputs';
															if ( isset( $value['excludeDefault'] ) && $value['excludeDefault'] === 'true' ) $className .= ' different';

															foreach ( $value['options'] as $option ) {
																$checked = "";
																$class_name_last = 0 === $i % 3 ? ' last' : '';

																if ( et_get_option( $value['id'] ) ) {
																	if ( in_array( $option, et_get_option( $value['id'] ) ) ) {
																		$checked = "checked=\"checked\"";
																	}
																}

																$et_checkboxes_label = $value['id'] . '-' . $option;
																if ( 'custom' === $value['usefor'] ) {
																	$et_helper = (array) $value['helper'];
																	$et_checkboxes_value = $et_helper[$option];
																} else {
																	if ( 'taxonomy_terms' === $value['usefor'] && isset( $value['taxonomy_name'] ) ) {
																		$et_checkboxes_term = get_term_by( 'id', $option, $value['taxonomy_name'] );
																		$et_checkboxes_value = sanitize_text_field( $et_checkboxes_term->name );
																	} else {
																		$et_checkboxes_value = ( 'pages' === $value['usefor'] ) ? get_pagename( $option ) : get_categname( $option );
																	}
																}
																?>

																<p class="<?php echo esc_attr( $className . $class_name_last ); ?>">
																	<input type="checkbox" class="et-usual-checkbox" name="<?php echo esc_attr( $value['id'] ); ?>[]" id="<?php echo esc_attr( $et_checkboxes_label ); ?>" value="<?php echo esc_attr( $option ); ?>" <?php echo esc_html( $checked ); ?> />
																	<label for="<?php echo esc_attr( $et_checkboxes_label ); ?>"><?php echo esc_html( $et_checkboxes_value ); ?></label>
																</p>

																<?php $i++;
															}
														}
														?>
														<br class="et-clearfix"/>
													<?php } elseif ( 'different_checkboxes' === $value['type'] ) { ?>

														<?php
														foreach ( $value['options'] as $option ) {
															$checked = '';
															if ( et_get_option( $value['id'] ) !== false ) {
																if ( in_array( $option, et_get_option( $value['id'] ) ) ) $checked = "checked=\"checked\"";
															} elseif ( isset( $value['std'] ) ) {
																if ( in_array( $option, $value['std'] ) ) {
																	$checked = "checked=\"checked\"";
																}
															} ?>

															<p class="postinfo <?php echo esc_attr( 'postinfo-' . $option ); ?>">
																<input type="checkbox" class="et-usual-checkbox" name="<?php echo esc_attr( $value['id'] ); ?>[]" id="<?php echo esc_attr( $value['id'] . '-' . $option ); ?>" value="<?php echo esc_attr( $option ); ?>" <?php echo esc_html( $checked ); ?> />
															</p>
														<?php } ?>
														<br class="et-clearfix"/>

													<?php } elseif ( 'callback_function' === $value['type'] ) {

														// @phpcs:ignore Generic.PHP.ForbiddenFunctions.Found
														echo call_user_func( $value['function_name'] ); ?>

													<?php } elseif ( 'et_color_palette' === $value['type'] ) {
															$items_amount = isset( $value['items_amount'] ) ? $value['items_amount'] : 1;
															// $et_input_value = et_get_option( $value['id'], '', '', false, $is_new_global_setting, $global_setting_main_name, $global_setting_sub_name );
															// $et_input_value_processed = str_replace( '|', '', $et_input_value );
															$et_input_value = ! empty( $et_input_value ) ? $et_input_value : (isset($value['std'])?$value['std']:'');
														?>
															<div class="et_pb_colorpalette_overview">
														<?php
															for ( $colorpalette_index = 1; $colorpalette_index <= $items_amount; $colorpalette_index++ ) { ?>
																<span class="colorpalette-item colorpalette-item-<?php echo esc_attr( $colorpalette_index ); ?>" data-index="<?php echo esc_attr( $colorpalette_index ); ?>"><span class="color"></span></span>
														<?php } ?>

															</div>

														<?php for ( $colorpicker_index = 1; $colorpicker_index <= $items_amount; $colorpicker_index++ ) { ?>
																<div class="colorpalette-colorpicker" data-index="<?php echo esc_attr( $colorpicker_index ); ?>">
																	<input data-index="<?php echo esc_attr( $colorpicker_index ); ?>" type="text" class="input-colorpalette-colorpicker" data-alpha="true" />
																</div>
														<?php } ?>

														<input name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>" class="et_color_palette_main_input" type="hidden" value="<?php echo esc_attr( $et_input_value ); ?>" />

													<?php } ?>

												</div> <!-- end et-box-content div -->
												<span class="et-box-description"></span>
											</div> <!-- end et-epanel-box div -->

									<?php } elseif ( 'checkbox' === $value['type'] || 'checkbox2' === $value['type'] ) { ?>
										<?php
											$et_box_class = 'checkbox' === $value['type'] ? 'et-epanel-box-small-1' : 'et-epanel-box-small-2';

											if ( '' !== $global_setting_main_name ) {
												if ( ! $setting = get_site_option( $global_setting_main_name ) ) {
													$setting = get_option( $global_setting_main_name, array() );
												}

												$saved_checkbox = isset( $setting[ $global_setting_sub_name ] ) ? $setting[ $global_setting_sub_name ] : (isset($value['std'])?$value['std']:'');	
											} else {
												$saved_checkbox = de_get_option_value( $plugin_name, $value['id'] );
												$checked = ( '1' === $saved_checkbox || (!$saved_checkbox && isset($value['std']) && 'on' === $value['std']) ) ?
														'checked="checked"' : '';
											}
											
										?>
										<div class="<?php echo esc_attr( 'et-epanel-box ' . $et_box_class . $hidden_option_classname ); ?> <?php echo ($condition_field != '' && $condition_value != '')?'condition_field':'';?>" <?php echo $condition_field;?> <?php echo $condition_value;?>>
											<div class="et-box-title"><h3><?php echo esc_html( $value['name'] ); ?></h3>
												<div class="et-box-descr">
													<p><?php
													if ( isset( $value['desc'] ) && ! empty( $value['desc'] ) ) {
														echo wp_kses( $value['desc'],  array(
															'a' => array(
																'href'   => array(),
																'title'  => array(),
																'target' => array(),
															),
														) );
													}
													?></p>
												</div> <!-- end et-box-desc-content div -->
											</div> <!-- end div et-box-title -->
											<div class="et-box-content">

												<?php if ( isset( $value['hidden_option_message'] ) && $is_hidden_option ) : ?>
													<div class="et-hidden-option-message">
														<?php echo et_core_esc_previously( wpautop( esc_html( $value['hidden_option_message'] ) ) ); ?>
													</div>
												<?php endif; ?>
												<input type="checkbox" class="et-checkbox yes_no_button" name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $value['id'] );?>" <?php echo et_core_esc_previously( $checked ); ?> <?php echo et_core_esc_previously( $disabled );?>/>

											</div> <!-- end et-box-content div -->
											<?php if ( 'et_pb_static_css_file' === $value['id'] ) { ?>
												<span class="et-button"><?php echo esc_html_x( 'Clear', 'clear static resources', $current_plugin ); ?></span>
											<?php } ?>
											<span class="et-box-description"></span>
										</div> <!-- end epanel-box-small div -->

									<?php } elseif ( 'checkbox_list' === $value['type'] ) { ?>

										<div class="<?php echo esc_attr( 'et-epanel-box et-epanel-box__checkbox-list' . $hidden_option_classname ); ?>">
											<div class="et-box-title">
												<h3><?php echo esc_html( $value['name'] ); ?></h3>
												<div class="et-box-descr">
													<p>
														<?php
														echo wp_kses( $value['desc'],  array(
															'a' => array(
																'href'   => array(),
																'title'  => array(),
																'target' => array(),
															),
														) );
														?>
													</p>
												</div> <!-- end et-box-descr div -->
											</div> <!-- end div et-box-title -->
											<div class="et-box-content et-epanel-box-small-2">
												<div class="et-box-content--list">
													<?php
													if ( empty( $value['options'] ) ) {
														esc_html_e( 'No available options.', $current_plugin );
													} else {
														$defaults = ( isset( $value['default'] ) && is_array( $value['default'] ) ) ? $value['default'] : array();
														$stored_values = maybe_unserialize( de_get_option_value( $plugin_name, $value['id'] ) );

														$value_options = $value['options'];
														if ( is_callable( $value_options ) ) {
															// @phpcs:ignore Generic.PHP.ForbiddenFunctions.Found
															$value_options = call_user_func( $value_options );
														}

														foreach ( $value_options as $option_key => $option ) {
															$option_value = isset( $value['et_save_values'] ) && $value['et_save_values'] ? sanitize_text_field( $option_key ) : sanitize_text_field( $option );
															$option_label = sanitize_text_field( $option );
															$checked = isset( $defaults[ $option_value ] ) ? $defaults[ $option_value ] : 'off';
															if ( isset( $stored_values[ $option_value ] ) ) {
																$checked = $stored_values[ $option_value ];
															}
															$checked = '1' === $checked ? 'checked="checked"' : '';
															$checkbox_list_id = sanitize_text_field( $value['id'] . '-' . $option_key );
															?>
															<div class="et-box-content">
																<span class="et-panel-box__checkbox-list-label">
																	<?php echo esc_html( $option_label ); ?>
																</span>
																<input type="checkbox" class="et-checkbox yes_no_button" name="<?php echo esc_attr( $value['id'] ); ?>[]" id="<?php echo esc_attr( $checkbox_list_id ); ?>" value="<?php echo esc_attr( $option_value ); ?>" <?php echo et_core_esc_previously( $checked ); ?> />
															</div> <!-- end et-box-content div -->
															<?php
														}
													}
													?>
												</div>
											</div>
											<span class="et-box-description"></span>
										</div> <!-- end epanel-box-small div -->

									<?php } elseif ( 'support' === $value['type'] ) { ?>

										<div class="inner-content">
											<?php include get_template_directory() . "/includes/functions/" . $value['name'] . ".php"; ?>
										</div>

									<?php } elseif ( 'html' === $value['type'] ) { ?>
									<?php
										$styles = '';
										if ( !empty( $value['style'] ) ) {
											foreach ( $value['style'] as $style_key => $style_value ) {
												if ( $style_value != '' ) {
													$styles .= $style_key . ':' . $style_value . ';';
												}												
											}
										}
									?>
										<<?php echo $value['html_tag'];?> class="<?php echo isset($value['class'])?$value['class']:'';?> <?php echo ($condition_field != '' && $condition_value != '')?'condition_field':'';?>" <?php echo $condition_field;?> <?php echo $condition_value;?> style="<?php echo $styles;?>"> <?php echo $value['html'];?> </<?php echo $value['html_tag'];?>>

									<?php } elseif ( 'license' === $value['type'] ) { ?>

										<h4 class="subheading"> <?php esc_html_e( 'License', $current_plugin );?> </h4>
										<div class="et-epanel-box">
											<div class="et-box-content">
												<?php echo call_user_func( $value['function_name'] ); ?>
											</div>
										</div>

									<?php } elseif ( 'subheading' === $value['type'] ) { ?>

										<h4 class="subheading <?php echo ($condition_field != '' && $condition_value != '')?'condition_field':'';?>" <?php echo $condition_field;?> <?php echo $condition_value;?>> <?php echo $value['name'];?> </h4>
										
									<?php } elseif ( 'de_desc' === $value['type'] ) { ?>

										<p class="description" style="padding-bottom: 20px;"> <?php echo $value['name'];?> </p>
										
									<?php } elseif ( 'contenttab-wrapstart' === $value['type'] || 'subcontent-start' === $value['type'] ) { ?>

										<?php $et_contenttab_class = 'contenttab-wrapstart' === $value['type'] ? 'et-content-div' : 'et-tab-content'; ?>

										<div id="<?php echo esc_attr( $value['name'] ); ?>" class="<?php echo esc_attr( $et_contenttab_class ); ?>">

									<?php } elseif ( 'contenttab-wrapend' === $value['type'] || 'subcontent-end' === $value['type'] ) { ?>

										</div> <!-- end <?php echo esc_html( $value['name'] ); ?> div -->

									<?php } elseif ( 'subnavtab-start' === $value['type'] ) { ?>

										<ul class="et-id-tabs">

									<?php } elseif ( 'subnavtab-end' === $value['type'] ) { ?>

										</ul>

									<?php } elseif ( 'subnav-tab' === $value['type'] ) { ?>

										<li><a href="#<?php echo esc_attr( $value['name'] ); ?>"><span class="pngfix"><?php echo esc_html( $value['desc'] ); ?></span></a></li>

									<?php } elseif ($value['type'] === "clearfix") { ?>

										<div class="et-clearfix"></div>

									<?php } ?>

								<?php } //end foreach ($options as $value) ?>

									</div> <!-- end epanel-content div -->
								</div> <!-- end epanel-content-wrap div -->
							</div> <!-- end epanel div -->
						</div> <!-- end epanel-wrapper div -->

					<?php if ( $menu_slug != 'divi-engine' ) { ?>

						<div id="epanel-bottom">
							<?php wp_nonce_field( 'de_epanel_nonce' ); ?>
							<button class="et-save-button" name="save" id="de-epanel-save"><?php esc_html_e( 'Save Changes', $current_plugin ); ?></button>
							<input type="hidden" name="plugin_name" value="<?php echo $current_plugin;?>" />
							<input type="hidden" name="action" value="de_save_epanel" />
						</div><!-- end epanel-bottom div -->

					<?php } ?>

					</form>
					<div class="reset-popup-overlay">
						<div class="defaults-hover">
							<div class="reset-popup-header"><?php esc_html_e( 'Reset', $current_plugin ); ?></div>
							<?php echo et_get_safe_localization( __( 'This will return all of the settings throughout the options page to their default values. <strong>Are you sure you want to do this?</strong>', $current_plugin ) ); ?>
							<div class="et-clearfix"></div>
							<form method="post">
								<?php wp_nonce_field( 'et-nojs-reset_epanel', '_wpnonce_reset' ); ?>
								<input name="reset" type="submit" value="<?php esc_attr_e( 'Yes', $current_plugin ); ?>" id="epanel-reset" />
								<input type="hidden" name="action" value="reset" />
							</form>
							<span class="no"><?php esc_html_e( 'No', $current_plugin ); ?></span>
						</div>
					</div>

				</div> <!-- end panel-wrap div -->
			</div> <!-- end wrapper div -->

		<?php
			/* if ( $menu_slug != 'divi-engine' && $licenses[$current_plugin] == '' ) {
				$message_template = '<strong>%1$s</strong> is inactive, please enter your <a href="%2$s">license key</a> to edit settings.';
				echo '<div class="license-warning"><p>' . sprintf( __( $message_template, $current_plugin ), $plugins[$current_plugin], admin_url( 'admin.php?page=divi-engine' ) ) . '</p></div>';
			} */
		?>

			<div id="epanel-ajax-saving">
				<img src="<?php echo esc_url( ET_CORE_URL . '/admin/images/ajax-loader.gif' ); ?>" alt="loading" id="loading" />
			</div>

			<script type="text/template" id="epanel-yes-no-button-template">
			<div class="et_pb_yes_no_button_wrapper">
				<div class="et_pb_yes_no_button"><!-- .et_pb_on_state || .et_pb_off_state -->
					<span class="et_pb_value_text et_pb_on_value"><?php esc_html_e( 'Enabled', $current_plugin ); ?></span>
					<span class="et_pb_button_slider"></span>
					<span class="et_pb_value_text et_pb_off_value"><?php esc_html_e( 'Disabled', $current_plugin ); ?></span>
				</div>
			</div>
			</script>

			<style type="text/css">
				#epanel p.postinfo-author .mark:after {
					content: '<?php esc_html_e( "Author", $current_plugin ); ?>';
				}

				#epanel p.postinfo-date .mark:after {
					content: '<?php esc_html_e( "Date", $current_plugin ); ?>';
				}

				#epanel p.postinfo-categories .mark:after {
					content: '<?php esc_html_e( "Categories", $current_plugin ); ?>';
				}

				#epanel p.postinfo-comments .mark:after {
					content: '<?php esc_html_e( "Comments", $current_plugin ); ?>';
				}

				#epanel p.postinfo-rating_stars .mark:after {
					content: '<?php esc_html_e( "Ratings", $current_plugin ); ?>';
				}
			</style>

		<?php
		}
	}

	$de_menu_obj = new de_menu();
}

if ( !function_exists( 'de_get_option_value' ) ) {
	function de_get_option_value( $plugin_name, $option_name ) {
		global $deGlobalOptions;

		if ( !isset( $deGlobalOptions[ $plugin_name ] ) ) {
			if ( get_option( $plugin_name . '_options' ) ) {
				$deGlobalOptions[ $plugin_name ] = maybe_unserialize( get_option( $plugin_name . '_options' ) );
			} else {
				// if plugin is bodycommerce, get old option
				if ( $plugin_name == 'divi-bodycommerce' && get_option( 'divi-bodyshop-woo_options' ) ) {
					$deGlobalOptions[ $plugin_name ] = maybe_unserialize( get_option( 'divi-bodyshop-woo_options' ) );
				} else {
					$deGlobalOptions[ $plugin_name ] = array();
				}
			}
		}

		return isset( $deGlobalOptions[ $plugin_name ][ $option_name ] )?maybe_unserialize($deGlobalOptions[ $plugin_name ][ $option_name ]):'';
	}
}
if ( !function_exists( 'divi_engine_page' ) ) {
	function divi_engine_page() {
		global $menu;
		$menuExist = false;
		foreach($menu as $item) {
			if(strtolower($item[0]) == strtolower('Divi Engine')) {
				$menuExist = true;
			}
		}

		if($menuExist) {

			$current_user = wp_get_current_user();

			$need_update = false;
			$localFileTS = 0;
			$settings_dynamic = array();

			$path = plugin_dir_path( __FILE__ );
			if ( !file_exists( $path . 'settings_page.json' ) ) {
				$need_update = true;
			} else {
				$settings_json = file_get_contents( $path . 'settings_page.json' );
				$settings_dynamic = json_decode($settings_json, true);

				$todayTS = strtotime(date('Y-m-d'));
				$localFileTS = strtotime($settings_dynamic['updated']);
				if ( $localFileTS < $todayTS ) {
					$need_update = true;
				}
			}

			if ( $need_update ) {
				$server_json = file_get_contents( "https://diviengine.com/json/plugins/settings_page.json" );
				$settings_dynamic = json_decode( $server_json, true );

				$settings_dynamic['updated'] = date('d-m-Y');
				file_put_contents( $path . 'settings_page.json', json_encode($settings_dynamic));
			}

			$plugins = apply_filters( "divi_engine_plugins", array() );

			$licenses = array();

			$licenses = apply_filters( "divi_engine_license_data", $licenses );
			$header_welcome = "";
			$header_inspirational = "";
			if(
				isset($settings_dynamic['divi-engine']) &&
				isset($settings_dynamic['divi-engine']['header']) &&
				isset($settings_dynamic['divi-engine']['header']['welcome'])
			) {					
				$header_welcome = $settings_dynamic['divi-engine']['header']['welcome'];
			}
			if(
				isset($settings_dynamic['divi-engine']) &&
				isset($settings_dynamic['divi-engine']['header']) &&
				isset($settings_dynamic['divi-engine']['header']['inspirational'])
			) {					
				$header_inspirational = $settings_dynamic['divi-engine']['header']['inspirational'];
			}
?>
		<div class="de_settings_page wrap">
		<?php do_action('view_notices'); ?>
			<div class="de_dashboard">
				<div class="de_dashboard_header">
					<div class="de_dashboard_welcome postbox" style="padding:0">
						<div class="inside" style="padding-bottom: 25px !important;">
							<h2><?php echo esc_html($header_welcome); ?> <?php echo esc_html($current_user->display_name); ?></h2>
							<h4 class="de_dashboard_inspirational" style="margin:0;">"<?php echo esc_html($header_inspirational); ?>"</h4>
						</div>
					</div>
					<div class="de_dashboard_notifications postbox" style="padding:0">
						<div class="postbox-header">
							<h2><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path d="M224 0c-17.7 0-32 14.3-32 32V51.2C119 66 64 130.6 64 208v18.8c0 47-17.3 92.4-48.5 127.6l-7.4 8.3c-8.4 9.4-10.4 22.9-5.3 34.4S19.4 416 32 416H416c12.6 0 24-7.4 29.2-18.9s3.1-25-5.3-34.4l-7.4-8.3C401.3 319.2 384 273.9 384 226.8V208c0-77.4-55-142-128-156.8V32c0-17.7-14.3-32-32-32zm45.3 493.3c12-12 18.7-28.3 18.7-45.3H224 160c0 17 6.7 33.3 18.7 45.3s28.3 18.7 45.3 18.7s33.3-6.7 45.3-18.7z"/></svg>Notifications</h2>
						</div>
						<div class="inside no-padding">
							<ul class="de_table_style_ul">
								<?php 
								
								if ( !empty( $licenses ) ) {
									foreach ($licenses as $plugin => $license) {
										if ( in_array( $plugin, array_keys( $plugins ) ) && $license == "" ){
											echo '<li>' . sprintf(esc_html__( 'Please enter your license key for %s', 'divi-membership' ), '<b>'. $plugins[$plugin] . '</b>' )  . '</li>';
										}
									}
								}
								if(
									isset($settings_dynamic['divi-engine']) &&
									isset($settings_dynamic['divi-engine']['header']) &&
									isset($settings_dynamic['divi-engine']['header']['notifications'])
								) {
									foreach ($settings_dynamic['divi-engine']['header']['notifications'] as $notification) {
	
										if ( isset($notification['plugin']) && !is_array( $notification['plugin'] ) && !empty( $notification['plugin'] ) ) {
											$notification['plugin'] = array( $notification['plugin'] );
										}
										if ( !empty( array_intersect( $notification['plugin'], array_keys( $plugins ) ) ) || in_array( "global", $notification['plugin'] ) ) {
											echo '<li>' . esc_html($notification['description']) . '<a href=" '. esc_html($notification['link']) . '" target="_blank"> ' . esc_html($notification['link_text']) . '</a></li>';	
										}								
									}
								}
								?>
							</ul>
						</div>
					</div>
				</div> <!-- end de_dashboard_header -->
				<div class="de_dashboard_body">
					<div class="de_dashboard_licenses postbox" style="padding:0">
						<div class="postbox-header">
							<h2><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M336 352c97.2 0 176-78.8 176-176S433.2 0 336 0S160 78.8 160 176c0 18.7 2.9 36.8 8.3 53.7L7 391c-4.5 4.5-7 10.6-7 17v80c0 13.3 10.7 24 24 24h80c13.3 0 24-10.7 24-24V448h40c13.3 0 24-10.7 24-24V384h40c6.4 0 12.5-2.5 17-7l33.3-33.3c16.9 5.4 35 8.3 53.7 8.3zm40-176c-22.1 0-40-17.9-40-40s17.9-40 40-40s40 17.9 40 40s-17.9 40-40 40z"/></svg>License</h2>
						</div>
						<div class="inside">
							<div class="license-list">
								<?php
								if ( !empty( $licenses ) ) {
									foreach ($licenses as $plugin => $license) {
										if ( in_array( $plugin, array_keys( $plugins ) ) ){
											?>
											<div class="license">
												<h5 class="plugin_name"><?php echo isset($plugins[$plugin]) ? $plugins[$plugin] : "";?></h5>
												<div class="license_data">
													<?php 
													if ( $license != "m_a" ) { 
														?>
														<form method="post">
															<?php if ( $license == "" ) { ?>
																<div class="wrap">
																	<div class="license-input">
																		<?php wp_nonce_field( $plugin . '_license', $plugin . '_license_nonce') ?>
																		<input type="hidden" name="<?php echo $plugin;?>_licence_form_submit" value="true" />
																		<input type="text" value="" name="license_key" class="text-input">
																		<button class="button button-primary" type="submit" title="Activate" id="license_activate"><?php echo esc_html__('Activate', $plugin);?></button>
																	</div>
																	<div class="explain">
																		<?php echo esc_html__("Please add your license key which you can get or generate from our website: ", $plugin  ) ?><a href="https://diviengine.com/my-account/" target="_blank"><?php echo esc_html__("My Account", $plugin  ) ?> </a>
																	</div>
																</div>
															<?php } else { ?>
																<div class="wrap">
																	<?php wp_nonce_field( $plugin . '_license', $plugin . '_license_nonce') ?>
																	<input type="hidden" name="<?php echo $plugin;?>_licence_form_submit" value="true" />
																	<input type="hidden" name="<?php echo $plugin;?>_licence_deactivate" class="licence_deactivate" value="true" />
																	<p><b><?php echo substr($license, 0, 20)?>-xxxxxxxx-xxxxxxxx</b></p>
																	<div class="explain" style="font-style:italic;">
																		<?php echo esc_html__("You can generate more keys from ", $plugin) ?><a href="https://diviengine.com/my-account/" target="_blank">My Account</a>
																	</div>
																</div>
																<div class="controls">
																	<button class="button button-primary" type="submit" title="Deactivate" id="license_deactivate"><?php echo esc_html__('Deactivate', $plugin);?></button>
																</div>
															<?php } ?>
														</form>
														<?php 
													} else { 
														echo esc_html__("License controlled by Elegant Themes API ", $plugin);
													}
													?>
												</div>
											</div>
											<?php										
										}
									}
								}

								foreach ($plugins as $slug => $plugin) {
									if ( !in_array( $slug, array_keys( $licenses ) ) ) { ?>
										<div class="license">
											<?php echo esc_html__("No License Required for");?> <b><?php echo $plugin; ?></b></div>
									<?php
									}
								}
								?>
							</div>
						</div>
					</div> <!-- end de_dashboard_licenses -->
					<div class="de_dashboard_help de_dashboard_notifications postbox" style="padding:0">
						<div class="postbox-header">
							<h2><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M256 0C114.6 0 0 114.6 0 256s114.6 256 256 256s256-114.6 256-256S397.4 0 256 0zM256 464c-114.7 0-208-93.31-208-208S141.3 48 256 48s208 93.31 208 208S370.7 464 256 464zM256 336c-18 0-32 14-32 32s13.1 32 32 32c17.1 0 32-14 32-32S273.1 336 256 336zM289.1 128h-51.1C199 128 168 159 168 198c0 13 11 24 24 24s24-11 24-24C216 186 225.1 176 237.1 176h51.1C301.1 176 312 186 312 198c0 8-4 14.1-11 18.1L244 251C236 256 232 264 232 272V288c0 13 11 24 24 24S280 301 280 288V286l45.1-28c21-13 34-36 34-60C360 159 329 128 289.1 128z"/></svg>Support Centre</h2>
						</div>
						<div class="inside">
							<h3>Get help</h3>
							<ul class="help-list">
								<li><a href="https://help.diviengine.com/" target="_blank"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path d="M96 0C43 0 0 43 0 96V416c0 53 43 96 96 96H384h32c17.7 0 32-14.3 32-32s-14.3-32-32-32V384c17.7 0 32-14.3 32-32V32c0-17.7-14.3-32-32-32H384 96zm0 384H352v64H96c-17.7 0-32-14.3-32-32s14.3-32 32-32zm32-240c0-8.8 7.2-16 16-16H336c8.8 0 16 7.2 16 16s-7.2 16-16 16H144c-8.8 0-16-7.2-16-16zm16 48H336c8.8 0 16 7.2 16 16s-7.2 16-16 16H144c-8.8 0-16-7.2-16-16s7.2-16 16-16z"/></svg>Documentation</a></li>
								<li>
									<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512">
										<path d="M352 128c0 70.7-57.3 128-128 128s-128-57.3-128-128S153.3 0 224 0s128 57.3 128 128zM0 482.3C0 383.8 79.8 304 178.3 304h91.4C368.2 304 448 383.8 448 482.3c0 16.4-13.3 29.7-29.7 29.7H29.7C13.3 512 0 498.7 0 482.3zM609.3 512H471.4c5.4-9.4 8.6-20.3 8.6-32v-8c0-60.7-27.1-115.2-69.8-151.8c2.4-.1 4.7-.2 7.1-.2h61.4C567.8 320 640 392.2 640 481.3c0 17-13.8 30.7-30.7 30.7zM432 256c-31 0-59-12.6-79.3-32.9C372.4 196.5 384 163.6 384 128c0-26.8-6.6-52.1-18.3-74.3C384.3 40.1 407.2 32 432 32c61.9 0 112 50.1 112 112s-50.1 112-112 112z"/>
									</svg>Ask the community&nbsp;&nbsp;
									<a href="https://www.facebook.com/groups/DiviEngineUsers">
										<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-facebook" viewBox="0 0 16 16"> <path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951z"/> </svg>	
									</a>
									<a href="https://discord.gg/wE3qzjeeHS">
										<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-discord" viewBox="0 0 16 16"> <path d="M13.545 2.907a13.227 13.227 0 0 0-3.257-1.011.05.05 0 0 0-.052.025c-.141.25-.297.577-.406.833a12.19 12.19 0 0 0-3.658 0 8.258 8.258 0 0 0-.412-.833.051.051 0 0 0-.052-.025c-1.125.194-2.22.534-3.257 1.011a.041.041 0 0 0-.021.018C.356 6.024-.213 9.047.066 12.032c.001.014.01.028.021.037a13.276 13.276 0 0 0 3.995 2.02.05.05 0 0 0 .056-.019c.308-.42.582-.863.818-1.329a.05.05 0 0 0-.01-.059.051.051 0 0 0-.018-.011 8.875 8.875 0 0 1-1.248-.595.05.05 0 0 1-.02-.066.051.051 0 0 1 .015-.019c.084-.063.168-.129.248-.195a.05.05 0 0 1 .051-.007c2.619 1.196 5.454 1.196 8.041 0a.052.052 0 0 1 .053.007c.08.066.164.132.248.195a.051.051 0 0 1-.004.085 8.254 8.254 0 0 1-1.249.594.05.05 0 0 0-.03.03.052.052 0 0 0 .003.041c.24.465.515.909.817 1.329a.05.05 0 0 0 .056.019 13.235 13.235 0 0 0 4.001-2.02.049.049 0 0 0 .021-.037c.334-3.451-.559-6.449-2.366-9.106a.034.034 0 0 0-.02-.019Zm-8.198 7.307c-.789 0-1.438-.724-1.438-1.612 0-.889.637-1.613 1.438-1.613.807 0 1.45.73 1.438 1.613 0 .888-.637 1.612-1.438 1.612Zm5.316 0c-.788 0-1.438-.724-1.438-1.612 0-.889.637-1.613 1.438-1.613.807 0 1.451.73 1.438 1.613 0 .888-.631 1.612-1.438 1.612Z"/> </svg>
									</a>
								</li>
								<li><a href="https://diviengine.atlassian.net/servicedesk/customer/portal/1" target="_blank"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><path d="M64 64C28.7 64 0 92.7 0 128v80c26.5 0 48 21.5 48 48s-21.5 48-48 48v80c0 35.3 28.7 64 64 64H512c35.3 0 64-28.7 64-64V304c-26.5 0-48-21.5-48-48s21.5-48 48-48V128c0-35.3-28.7-64-64-64H64zm64 96l0 192H448V160H128zm-32 0c0-17.7 14.3-32 32-32H448c17.7 0 32 14.3 32 32V352c0 17.7-14.3 32-32 32H128c-17.7 0-32-14.3-32-32V160z"/></svg>Submit a ticket</a></li>
								<li><a href="https://feedback.diviengine.com/" target="_blank"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M305.8 2.1C314.4 5.9 320 14.5 320 24V64h16c70.7 0 128 57.3 128 128V358.7c28.3 12.3 48 40.5 48 73.3c0 44.2-35.8 80-80 80s-80-35.8-80-80c0-32.8 19.7-61 48-73.3V192c0-35.3-28.7-64-64-64H320v40c0 9.5-5.6 18.1-14.2 21.9s-18.8 2.3-25.8-4.1l-80-72c-5.1-4.6-7.9-11-7.9-17.8s2.9-13.3 7.9-17.8l80-72c7-6.3 17.2-7.9 25.8-4.1zM104 80c0-13.3-10.7-24-24-24S56 66.7 56 80s10.7 24 24 24s24-10.7 24-24zm8 73.3V358.7c28.3 12.3 48 40.5 48 73.3c0 44.2-35.8 80-80 80s-80-35.8-80-80c0-32.8 19.7-61 48-73.3V153.3C19.7 141 0 112.8 0 80C0 35.8 35.8 0 80 0s80 35.8 80 80c0 32.8-19.7 61-48 73.3zM104 432c0-13.3-10.7-24-24-24s-24 10.7-24 24s10.7 24 24 24s24-10.7 24-24zm328 24c13.3 0 24-10.7 24-24s-10.7-24-24-24s-24 10.7-24 24s10.7 24 24 24z"/></svg>Feature Requests</a></li>
							</ul>
							<?php 
							global $shortname;
							if ( 'divi' === $shortname ) {
								$performance_options_url = get_admin_url() . 'admin.php?page=et_divi_options#general-2';
								$builder_options_url     = get_admin_url() . 'admin.php?page=et_divi_options#builder-2';
							} elseif ( 'extra' === $shortname ) {
								$performance_options_url = get_admin_url() . 'admin.php?page=et_extra_options#general-2';
								$builder_options_url     = get_admin_url() . 'admin.php?page=et_extra_options#builder-2';
							} else {
								$performance_options_url = get_admin_url() . 'admin.php?page=et_divi_options#tab_et_dashboard_tab_content_performance_main';
								$builder_options_url     = get_admin_url() . 'admin.php?page=et_divi_options#tab_et_dashboard_tab_content_advanced_main';
							}

							// Check if any Divi settings 
							$hide_divi_title = 'yes';
							if(
								isset($settings_dynamic['divi-engine']) &&
								isset($settings_dynamic['divi-engine']['support']) &&
								isset($settings_dynamic['divi-engine']['support']['divi_setttings']) &&
								is_array($settings_dynamic['divi-engine']['support']['divi_setttings'])
							) {
								foreach ($settings_dynamic['divi-engine']['support']['divi_setttings'] as $divi_settting) {
									$setting_id = $divi_settting['id'];
									if (strpos($setting_id, '_') === 0) {
										$setting_val = et_get_option( $shortname . $setting_id, 'on' );
									} else {
										$setting_val = et_get_option( $setting_id, 'on' );
									}
									
									if ($setting_val == 'on') {
										$hide_divi_title = 'no';
									}
								} 
							}

							// Check if any server settings 
							$hide_server_title = 'yes';
							if(
								isset($settings_dynamic['divi-engine']) &&
								isset($settings_dynamic['divi-engine']['support']) &&
								isset($settings_dynamic['divi-engine']['support']['server_settings']) &&
								is_array($settings_dynamic['divi-engine']['support']['server_settings'])
							) {
								foreach ($settings_dynamic['divi-engine']['support']['server_settings'] as $server_settting) {
									$setting_val = $server_settting['value'];
									$function = $server_settting['function'];
									$check_server_val = $function();
									
									if ($check_server_val < $setting_val) {
										$hide_server_title = 'no';
									}
								} 
							}
							?>

							<?php 
							if ($hide_divi_title == 'yes' && $hide_server_title == 'yes') { 
							} else {?>
							<h3>Common Issues</h3>
							<?php 
							}

							if ($hide_divi_title == 'no') { ?>
							<h4>Possible Divi Problematic Settings.</h4>
							<?php } ?>

							<ul class="de_table_style_ul">
							<?php
							if(
								isset($settings_dynamic['divi-engine']) &&
								isset($settings_dynamic['divi-engine']['support']) &&
								isset($settings_dynamic['divi-engine']['support']['divi_setttings']) &&
								is_array($settings_dynamic['divi-engine']['support']['divi_setttings'])
							) {
								foreach ($settings_dynamic['divi-engine']['support']['divi_setttings'] as $divi_settting) {
									$setting_id = $divi_settting['id'];
									$desc = $divi_settting['desc'];
									if (strpos($setting_id, '_') === 0) {
										$setting_val = et_get_option( $shortname . $setting_id, 'on' );
									} else {
										$setting_val = et_get_option( $setting_id, 'on' );
									}

									if ($setting_val == 'on') {
									?>
										<li><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M222.7 32.1c5 16.9-4.6 34.8-21.5 39.8C121.8 95.6 64 169.1 64 256c0 106 86 192 192 192s192-86 192-192c0-86.9-57.8-160.4-137.1-184.1c-16.9-5-26.6-22.9-21.5-39.8s22.9-26.6 39.8-21.5C434.9 42.1 512 140 512 256c0 141.4-114.6 256-256 256S0 397.4 0 256C0 140 77.1 42.1 182.9 10.6c16.9-5 34.8 4.6 39.8 21.5z"/></svg>
											<?php echo esc_html($desc); ?> <a href="<?php echo esc_html($performance_options_url); ?>">Disable it here</a>
										</li>
									<?php 
									}
								}
							}

							?>
							</ul>

							<?php if ($hide_server_title == 'no') { ?>
								<h4>Possible Server Problematic Settings.</h4>
							<?php } ?>
							
							<ul class="de_table_style_ul">
								<?php
								if(
									isset($settings_dynamic['divi-engine']) &&
									isset($settings_dynamic['divi-engine']['support']) &&
									isset($settings_dynamic['divi-engine']['support']['server_settings']) &&
									is_array($settings_dynamic['divi-engine']['support']['server_settings'])
								) {
									foreach ($settings_dynamic['divi-engine']['support']['server_settings'] as $server_settting) {
										$setting_id = $server_settting['id'];
										$setting_val = $server_settting['value'];
										$desc = $server_settting['desc'];
										$function = $server_settting['function'];

										$check_server_val = $function();
										
										if ($check_server_val < $setting_val) {
											?>
											<li><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path d="M222.7 32.1c5 16.9-4.6 34.8-21.5 39.8C121.8 95.6 64 169.1 64 256c0 106 86 192 192 192s192-86 192-192c0-86.9-57.8-160.4-137.1-184.1c-16.9-5-26.6-22.9-21.5-39.8s22.9-26.6 39.8-21.5C434.9 42.1 512 140 512 256c0 141.4-114.6 256-256 256S0 397.4 0 256C0 140 77.1 42.1 182.9 10.6c16.9-5 34.8 4.6 39.8 21.5z"/></svg>
												<?php echo esc_html($desc); ?>
											</li>
											<?php 
										}
									}
								}
								?>
							</ul>

						</div>
					</div> <!-- end de_dashboard_help -->

					<div class="de_dashboard_debug_option postbox" style="padding:0">
						<div class="postbox-header">
							<h2><svg width="20px" height="20px" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path fill="#fff" d="M4.6 15c-.9-2.6-.6-4.6-.5-5.4 2.4-1.5 5.3-2 8-1.3.7-.3 1.5-.5 2.3-.6-.1-.3-.2-.5-.3-.8h2l1.2-3.2-.9-.4-1 2.6h-1.8C13 4.8 12.1 4 11.1 3.4l2.1-2.1-.7-.7L10.1 3c-.7 0-1.5 0-2.3.1L5.4.7l-.7.7 2.1 2.1C5.7 4.1 4.9 4.9 4.3 6H2.5l-1-2.6-.9.4L1.8 7h2C3.3 8.3 3 9.6 3 11H1v1h2c0 1 .2 2 .5 3H1.8L.6 18.3l.9.3 1-2.7h1.4c.4.8 2.1 4.5 5.8 3.9-.3-.2-.5-.5-.7-.8-2.9 0-4.4-3.5-4.4-4zM9 3.9c2 0 3.7 1.6 4.4 3.8-2.9-1-6.2-.8-9 .6.7-2.6 2.5-4.4 4.6-4.4zm14.8 19.2l-4.3-4.3c2.1-2.5 1.8-6.3-.7-8.4s-6.3-1.8-8.4.7-1.8 6.3.7 8.4c2.2 1.9 5.4 1.9 7.7 0l4.3 4.3c.2.2.5.2.7 0 .2-.2.2-.5 0-.7zm-8.8-3c-2.8 0-5.1-2.3-5.1-5.1s2.3-5.1 5.1-5.1 5.1 2.3 5.1 5.1-2.3 5.1-5.1 5.1z"/><path style="fill:none!important" d="M0 0h24v24H0z"/></svg>Debug Options</h2>
						</div>
						<div class="inside">
							<h4>If you want to check module speed for any plugin, please enable following options.</h4>
							<form name="de_debug_options_form" method="post" class="de_debug_options_form">
								<?php
						$de_debug_option = get_option('de_debug_option');
						if ( isset( $_POST['de_debug_options_submit'] ) ) {
							$de_debug_option = $_POST['de_debug_option'];
							update_option('de_debug_option', $de_debug_option);
						}						
						foreach ( $plugins as $plugin_key => $plugin_name ) {
							?>
								<div class="et-epanel-box et-epanel-box-small-1">
									<div class="et-box-title">
										<h5><?php echo $plugin_name;?></h5>
									</div> <!-- end div et-box-title -->
									<div class="et-box-content">
										<input type="checkbox" class="et-checkbox yes_no_button" name="de_debug_option[<?php echo $plugin_key;?>]" value="on" <?php echo ( isset( $de_debug_option[$plugin_key] ) && $de_debug_option[$plugin_key] == 'on')?'checked':'';?> id="de_debug_<?php echo $plugin_key;?>" style="display: none;">
										<div class="et_pb_yes_no_button"><!-- .et_pb_on_state || .et_pb_off_state -->
											<span class="et_pb_value_text et_pb_on_value">Enabled</span>
											<span class="et_pb_button_slider"></span>
											<span class="et_pb_value_text et_pb_off_value">Disabled</span>
										</div>
									</div> <!-- end et-box-content div -->
								</div>
								<?php
						}
						?>						
								<div class="et-epanel-box et-epanel-box-small-1">
									<div class="et-box-title">
										<h5>Show Query?</h5>
									</div> <!-- end div et-box-title -->
									<div class="et-box-content">
										<input type="checkbox" class="et-checkbox yes_no_button" name="de_debug_option[show_query]" value="on" <?php echo ( isset( $de_debug_option['show_query'] ) && $de_debug_option['show_query'] == 'on')?'checked':'';?> id="de_debug_show_query" style="display: none;">
										<div class="et_pb_yes_no_button"><!-- .et_pb_on_state || .et_pb_off_state -->
											<span class="et_pb_value_text et_pb_on_value">Enabled</span>
											<span class="et_pb_button_slider"></span>
											<span class="et_pb_value_text et_pb_off_value">Disabled</span>
										</div>
									</div> <!-- end et-box-content div -->
								</div>
								<div class="et-epanel-box et-epanel-box-small-1">
									<div class="et-box-title">
										<h5>Show Debug Panel per module?</h5>
									</div> <!-- end div et-box-title -->
									<div class="et-box-content">
										<input type="checkbox" class="et-checkbox yes_no_button" name="de_debug_option[show_in_module]" value="on" <?php echo ( isset( $de_debug_option['show_in_module'] ) && $de_debug_option['show_in_module'] == 'on')?'checked':'';?> id="de_debug_show_in_module" style="display: none;">
										<div class="et_pb_yes_no_button"><!-- .et_pb_on_state || .et_pb_off_state -->
											<span class="et_pb_value_text et_pb_on_value">Enabled</span>
											<span class="et_pb_button_slider"></span>
											<span class="et_pb_value_text et_pb_off_value">Disabled</span>
										</div>
									</div> <!-- end et-box-content div -->
								</div>
								<input type="submit" name="de_debug_options_submit" value="Save" class="button-primary">
							</form>
						</div>
					</div>

				</div>
			</div>
			<div class="de_sidebar">
				<?php
				if(
					isset($settings_dynamic['divi-engine']) &&
					isset($settings_dynamic['divi-engine']['sidebar']) &&
					isset($settings_dynamic['divi-engine']['sidebar']['sale']) &&
					is_array($settings_dynamic['divi-engine']['sidebar']['sale'])
				) {
					foreach ($settings_dynamic['divi-engine']['sidebar']['sale'] as $sale) {
						echo '<div class="de_dashboard_licenses postbox" style="padding:0">';
						echo '<a href=" '. esc_html($sale['url']) . '" target="_blank">' . '<img src="' . esc_html($sale['image']) . '"></a>';
						echo '</div>';
					}
				}
				?>
			</div>
		</div> <!-- de_settings_page -->
		<script>
		jQuery(document).ready(function($){
			$('.de_dashboard .et_pb_yes_no_button').click(function(){
				$(this).prev().prop('checked', !$(this).prev().prop('checked'));
			});
		});
		</script>
		<?php
		}
	}
}

if ( !function_exists( 'de_enqueue_debug_assets') ) {
	function de_enqueue_debug_assets() {
		$de_debug_option = get_option('de_debug_option');
		$de_debug = false;
		$de_debug_show_in_module = false;

		if ( !empty( $de_debug_option ) ) {
			foreach ( $de_debug_option as $key => $value ) {
				if ( $key != 'show_query' && $key != 'show_in_module' ) {
					if ( $value == 'on' ) {
						$de_debug = true;
						break;
					}
				}
			}
		}

		if ( $de_debug ) {
			if ( isset( $de_debug_option['show_in_module'] ) && $de_debug_option['show_in_module'] == 'on' ) {
				$de_debug_show_in_module = "yes";
			} else {
				$de_debug_show_in_module = "no";
			}
			wp_enqueue_script( 'de-debug-js', plugins_url( 'js/de_debug.js', __FILE__)  , array( 'jquery' ), '1.0', true );
			wp_localize_script( 'de-debug-js', 'de_debug', array( 'show_in_module' => $de_debug_show_in_module ) );
			wp_enqueue_style( 'de-debug-css', plugins_url( 'css/de_debug.css', __FILE__) );
		}
	}

	add_action( 'wp_enqueue_scripts', 'de_enqueue_debug_assets' );
}