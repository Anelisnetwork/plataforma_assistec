<?php
/**
 * Plugin-specific settings registration for Divi Machine.
 * This file registers settings fields and sanitization rules via filters
 * so the common settings endpoint remains plugin-agnostic.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'de_settings_defaults_divi-machine', 'dmach_register_settings_defaults', 10, 2 );
add_filter( 'de_settings_sanitize_divi-machine', 'dmach_register_settings_sanitization', 10, 3 );
add_filter( 'de_option_name_divi-machine', 'dmach_option_name', 10, 1 );
add_filter( 'divi_engine_plugin_ids', 'dmach_register_plugin_id', 10, 1 );
add_filter( 'divi_engine_plugins', 'dmach_register_plugin_name_for_license_page', 10, 1 );
add_filter( 'divi_engine_license_data', 'dmach_register_license_data_for_license_page', 20, 1 );
add_filter( 'divi_engine_plugins', 'dmach_remove_embedded_ajax_filter_from_license_page', 999, 1 );
add_filter( 'divi_engine_license_data', 'dmach_remove_embedded_ajax_filter_from_license_page', 999, 1 );
add_filter( 'de_typesense_configs', 'dmach_register_typesense_config', 10, 1 );
add_action( 'de_settings_register_plugin', 'dmach_register_settings_plugin' );
add_action( 'de_settings_register_plugin', 'dmach_register_embedded_ajax_filter_settings_plugin', 20 );
add_action( 'admin_menu', 'dmach_add_submenu', 99999 );
add_action( 'admin_enqueue_scripts', 'dmach_enqueue_settings_runtime_data', 20 );
add_action( 'rest_api_init', 'dmach_register_settings_tool_routes' );

// Legacy class uses British spelling (LICENCE) while shared REST endpoint expects LICENSE.
if ( class_exists( 'DE_DMACH_LICENCE' ) && ! class_exists( 'DE_DMACH_LICENSE' ) ) {
	class_alias( 'DE_DMACH_LICENCE', 'DE_DMACH_LICENSE' );
}

function dmach_option_name() {
	// Keep using the legacy option row so switching between old/new UI doesn't lose data.
	return 'divi-machine_options';
}

function dmach_get_settings_pages_script_url( $slug ) {
	if ( ! defined( 'DE_DMACH_PATH_URL' ) ) {
		return '';
	}

	return trailingslashit( DE_DMACH_PATH_URL ) . 'includes/settings/dist/' . sanitize_key( $slug ) . '-pages.js';
}

function dmach_get_settings_plugin_config() {
	return array(
		'slug'        => 'divi-machine',
		'label'       => 'Divi Machine',
		'menu_page'   => 'divi-engine',
		'menu_parent' => 'divi-engine',
	);
}

function dmach_register_settings_plugin( $registry ) {
	$config = dmach_get_settings_plugin_config();
	$pages_bundle_version = defined( 'DE_DMACH_VERSION' ) ? DE_DMACH_VERSION : '1.0.0';
	$pages_bundle_path    = DE_DMACH_PATH . 'includes/settings/dist/' . $config['slug'] . '-pages.js';
	if ( file_exists( $pages_bundle_path ) ) {
		$pages_bundle_version .= '.' . (string) filemtime( $pages_bundle_path );
	}

	$registry->add(
		array(
			'slug'              => $config['slug'],
			'label'             => $config['label'],
			'script_url'        => dmach_get_settings_pages_script_url( $config['slug'] ),
			'version'           => $pages_bundle_version,
			'framework_version' => defined( 'DE_SETTINGS_FRAMEWORK_VERSION' ) ? DE_SETTINGS_FRAMEWORK_VERSION : '2.0.0',
		)
	);
}

/**
 * Register bundled Divi Ajax Filter settings pages inside Divi Machine.
 *
 * This keeps Ajax Filter settings available in Machine's shared settings app,
 * while license rows are controlled separately by Machine filters.
 *
 * @param DE_Settings_Plugin_Registry $registry Settings framework registry.
 * @return void
 */
function dmach_register_embedded_ajax_filter_settings_plugin( $registry ) {
	$bundle_relative_path = 'includes/modules/divi-ajax-filter/includes/settings/dist/divi-ajax-filter-pages.js';
	$bundle_file_path     = DE_DMACH_PATH . $bundle_relative_path;

	if ( ! file_exists( $bundle_file_path ) ) {
		return;
	}

	$bundle_version = defined( 'DE_DF_VERSION' ) ? DE_DF_VERSION : ( defined( 'DE_DMACH_VERSION' ) ? DE_DMACH_VERSION : '1.0.0' );
	$bundle_version .= '.' . (string) filemtime( $bundle_file_path );
	$bundle_url      = trailingslashit( DE_DMACH_PATH_URL ) . $bundle_relative_path;

	$registry->add(
		array(
			'slug'              => 'divi-ajax-filter',
			'label'             => 'Divi Ajax Filter',
			'script_url'        => $bundle_url,
			'version'           => $bundle_version,
			'framework_version' => defined( 'DE_SETTINGS_FRAMEWORK_VERSION' ) ? DE_SETTINGS_FRAMEWORK_VERSION : '2.0.0',
		)
	);
}

function dmach_register_plugin_id( $plugin_ids ) {
	$plugin_ids['divi-machine'] = 'DE_DMACH';
	$plugin_ids['dmach'] = 'DE_DMACH';
	return $plugin_ids;
}

/**
 * Ensure the shared license page always shows this plugin name correctly.
 *
 * @param array $plugins_list Existing plugin labels.
 * @return array
 */
function dmach_register_plugin_name_for_license_page( $plugins_list ) {
	$plugins_list['divi-machine'] = 'Divi Machine';
	return $plugins_list;
}

/**
 * Provide Divi Machine license key data for the shared license page.
 *
 * @param array $licenses Existing plugin licenses.
 * @return array
 */
function dmach_register_license_data_for_license_page( $licenses ) {
	$license_key  = '';

	if ( class_exists( 'DE_DMACH_LICENCE' ) && is_callable( array( 'DE_DMACH_LICENCE', 'get_licence_data' ) ) ) {
		$license_data = DE_DMACH_LICENCE::get_licence_data();
		if ( is_array( $license_data ) && isset( $license_data['key'] ) ) {
			$license_key = (string) $license_data['key'];
		}
	}

	$licenses['divi-machine'] = $license_key;
	return $licenses;
}

/**
 * Keep Ajax Filter settings available in Machine, but hide its own license row.
 *
 * Embedded Ajax Filter registers license keys like `daf` in its legacy layer.
 * In Divi Machine we only want Machine license entries in the shared license page.
 *
 * @param array $items Plugin list or license data array.
 * @return array
 */
function dmach_remove_embedded_ajax_filter_from_license_page( $items ) {
	if ( ! is_array( $items ) ) {
		return $items;
	}

	unset( $items['daf'] );
	unset( $items['divi-ajax-filter'] );

	return $items;
}

function dmach_add_submenu() {
	global $submenu;

	$config      = dmach_get_settings_plugin_config();
	$menu_parent = $config['menu_parent'];
	$menu_page   = $config['menu_page'];
	$slug        = $config['slug'];
	$label       = $config['label'];
	$dashboard_label = __( 'Dashboard', 'divi-machine' );
	$dashboard_url = 'admin.php?page=' . $menu_page . '#dashboard';
	$target_url  = 'admin.php?page=' . $menu_page . '#' . $slug;

	// In new settings mode, hide legacy CPT submenu entries under Divi Engine.
	remove_submenu_page( $menu_parent, 'edit.php?post_type=dmach_post' );
	remove_submenu_page( $menu_parent, 'edit.php?post_type=dmach_tax' );

	if ( ! isset( $submenu[ $menu_parent ] ) ) {
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required to add custom URL submenu with hash fragment
		$submenu[ $menu_parent ] = array();
	}

	$has_plugin_item = false;
	$has_dashboard   = false;
	$filtered_items  = array();

	foreach ( $submenu[ $menu_parent ] as $item ) {
		if ( ! isset( $item[2] ) ) {
			$filtered_items[] = $item;
			continue;
		}

		$item_slug = (string) $item[2];

		// Hide any legacy Divi Machine CPT submenu rows in the new shared settings menu.
		if ( 0 === strpos( $item_slug, 'edit.php?post_type=dmach_' ) ) {
			continue;
		}

		// Force the first Divi Engine item to use #dashboard.
		if ( 'admin.php?page=' . $menu_page === $item_slug || $dashboard_url === $item_slug ) {
			$item[0] = $dashboard_label;
			$item[2] = $dashboard_url;
			$has_dashboard = true;
		}

		if ( $item[2] === $target_url ) {
			$has_plugin_item = true;
		}

		$filtered_items[] = $item;
	}

	if ( ! $has_dashboard ) {
		array_unshift(
			$filtered_items,
			array(
				$dashboard_label,
				'manage_options',
				$dashboard_url,
			)
		);
	}

	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required to rewrite submenu ordering and URLs.
	$submenu[ $menu_parent ] = $filtered_items;

	if ( $has_plugin_item ) {
		return;
	}

	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required to add custom URL submenu with hash fragment
	$submenu[ $menu_parent ][] = array(
		$label,
		'manage_options',
		$target_url,
	);
}

function dmach_register_typesense_config( $configs ) {
	$config = dmach_get_settings_plugin_config();

	$configs[] = array(
		'searchOnlyApiKey' => '9Hn1ZZ9rnPKGjiiD2fdsbfnWK0Fzytw5',
		'nodes'            => array(
			array(
				'host'     => 'search1.diviengine.com',
				'port'     => 443,
				'protocol' => 'https',
			),
		),
		'collection'       => $config['slug'],
	);

	return $configs;
}

/**
 * Inject Divi Machine runtime data for the plugin pages bundle.
 *
 * @param string $hook Current admin page hook.
 */
function dmach_enqueue_settings_runtime_data( $hook ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page check.
	$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'divi-engine' !== $current_page ) {
		return;
	}

	$acf_groups = dmach_get_acf_group_options_for_ui();
	wp_add_inline_script(
		'de-settings-divi-machine',
		'window.diviEngineApiSettings = window.diviEngineApiSettings || {}; window.diviEngineApiSettings.dmachAcfGroups = ' . wp_json_encode( $acf_groups ) . ';',
		'before'
	);
}

/**
 * Build ACF group options for Search settings checkboxes.
 *
 * @return array
 */
function dmach_get_acf_group_options_for_ui() {
	$options = array();
	if ( class_exists( 'DEDMACH_INIT' ) && is_callable( array( 'DEDMACH_INIT', 'get_acf_field_group' ) ) ) {
		$raw = DEDMACH_INIT::get_acf_field_group();
		if ( is_array( $raw ) ) {
			foreach ( $raw as $value => $label ) {
				$key = sanitize_key( (string) $value );
				if ( '' === $key || 'none' === $key ) {
					continue;
				}

				$options[] = array(
					'value' => $key,
					'label' => is_scalar( $label ) ? sanitize_text_field( (string) $label ) : $key,
				);
			}
		}
	}

	return $options;
}

function dmach_register_settings_defaults( $defaults, $plugin ) {
	$acf_group_defaults = array();
	if ( class_exists( 'DEDMACH_INIT' ) && is_callable( array( 'DEDMACH_INIT', 'search_acf_group_default' ) ) ) {
		$maybe_defaults = DEDMACH_INIT::search_acf_group_default();
		if ( is_array( $maybe_defaults ) ) {
			$acf_group_defaults = $maybe_defaults;
		}
	}

	$defaults['enable_debug']                  = 'off';
	$defaults['enable_speed_debug']            = 'off';
	$defaults['machine_custom_css']            = '';
	$defaults['machine_custom_js']             = '';
	$defaults['settings_delete_from_database'] = 'off';
	$defaults['use_dm_search']                 = 'on';
	$defaults['search_enable_post_common']     = array(
		'content'  => 'on',
		'excerpt'  => 'on',
		'taxonomy' => 'on',
		'comments' => 'on',
	);
	$defaults['search_enable_acf_group']       = $acf_group_defaults;
	$defaults['dmach_map_acf']                 = 'none';
	$defaults['dmach_post_type']               = '';
	$defaults['dmach_post_type_custom']        = '';
	$defaults['dmach_countdown_acf']           = 'none';
	$defaults['dmach_countdown_post_type']     = '';
	$defaults['dmach_countdown_post_type_custom'] = '';

	return $defaults;
}

function dmach_register_settings_sanitization( $sanitized, $data, $plugin ) {
	$sanitized['enable_debug']                  = dmach_sanitize_toggle( $data, 'enable_debug', 'off' );
	$sanitized['enable_speed_debug']            = dmach_sanitize_toggle( $data, 'enable_speed_debug', 'off' );
	$sanitized['machine_custom_css']            = dmach_sanitize_editor_value( $data, 'machine_custom_css' );
	$sanitized['machine_custom_js']             = dmach_sanitize_editor_value( $data, 'machine_custom_js' );
	$sanitized['settings_delete_from_database'] = dmach_sanitize_toggle( $data, 'settings_delete_from_database', 'off' );
	$sanitized['use_dm_search']                 = dmach_sanitize_toggle( $data, 'use_dm_search', 'on' );
	$sanitized['search_enable_post_common']     = dmach_sanitize_on_off_array(
		isset( $data['search_enable_post_common'] ) ? $data['search_enable_post_common'] : array(),
		array( 'content', 'excerpt', 'taxonomy', 'comments' )
	);
	$sanitized['search_enable_acf_group']       = dmach_sanitize_on_off_array(
		isset( $data['search_enable_acf_group'] ) ? $data['search_enable_acf_group'] : array()
	);
	$sanitized['dmach_map_acf']                 = isset( $data['dmach_map_acf'] ) ? sanitize_text_field( wp_unslash( (string) $data['dmach_map_acf'] ) ) : 'none';
	$sanitized['dmach_post_type']               = isset( $data['dmach_post_type'] ) ? sanitize_key( wp_unslash( (string) $data['dmach_post_type'] ) ) : '';
	$sanitized['dmach_post_type_custom']        = isset( $data['dmach_post_type_custom'] ) ? sanitize_key( wp_unslash( (string) $data['dmach_post_type_custom'] ) ) : '';
	$sanitized['dmach_countdown_acf']           = isset( $data['dmach_countdown_acf'] ) ? sanitize_text_field( wp_unslash( (string) $data['dmach_countdown_acf'] ) ) : 'none';
	$sanitized['dmach_countdown_post_type']     = isset( $data['dmach_countdown_post_type'] ) ? sanitize_key( wp_unslash( (string) $data['dmach_countdown_post_type'] ) ) : '';
	$sanitized['dmach_countdown_post_type_custom'] = isset( $data['dmach_countdown_post_type_custom'] ) ? sanitize_key( wp_unslash( (string) $data['dmach_countdown_post_type_custom'] ) ) : '';

	return $sanitized;
}

/**
 * Keep legacy "on"/"off" checkbox values used by Divi Machine options.
 *
 * @param array  $data    Incoming REST payload.
 * @param string $key     Setting key.
 * @param string $default Default value if key not present.
 * @return string
 */
function dmach_sanitize_toggle( $data, $key, $default = 'off' ) {
	if ( ! isset( $data[ $key ] ) ) {
		return $default === 'on' ? 'on' : 'off';
	}

	$value = $data[ $key ];
	$truthy = (
		true === $value ||
		1 === $value ||
		'1' === $value ||
		'on' === $value ||
		'true' === $value
	);

	return $truthy ? 'on' : 'off';
}

/**
 * Preserve editor content format used by legacy settings.
 *
 * @param array  $data Incoming REST payload.
 * @param string $key  Setting key.
 * @return string
 */
function dmach_sanitize_editor_value( $data, $key ) {
	if ( ! isset( $data[ $key ] ) ) {
		return '';
	}

	return is_string( $data[ $key ] ) ? wp_unslash( $data[ $key ] ) : '';
}

/**
 * Sanitize checkbox-list values while preserving legacy on/off object shape.
 *
 * @param mixed $raw_value     Incoming list value.
 * @param array $allowed_keys  Optional strict key allowlist.
 * @return array
 */
function dmach_sanitize_on_off_array( $raw_value, $allowed_keys = array() ) {
	if ( ! is_array( $raw_value ) ) {
		return array();
	}

	$allowed_map = array();
	if ( ! empty( $allowed_keys ) ) {
		$allowed_map = array_fill_keys( $allowed_keys, true );
	}

	$sanitized = array();
	foreach ( $raw_value as $raw_key => $raw_item_value ) {
		$key = sanitize_key( (string) $raw_key );
		if ( '' === $key ) {
			continue;
		}

		if ( ! empty( $allowed_map ) && ! isset( $allowed_map[ $key ] ) ) {
			continue;
		}

		$truthy = (
			true === $raw_item_value ||
			1 === $raw_item_value ||
			'1' === $raw_item_value ||
			'on' === $raw_item_value ||
			'true' === $raw_item_value
		);
		$sanitized[ $key ] = $truthy ? 'on' : 'off';
	}

	return $sanitized;
}

/**
 * Register Divi Machine-specific tool routes (import/export/migration) for the
 * new settings UI while keeping legacy option schema compatibility.
 */
function dmach_register_settings_tool_routes() {
	register_rest_route(
		'de/v1',
		'/settings/divi-machine/module-overrides/post-types',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dmach_rest_get_override_post_types',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/module-overrides/acf-fields',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dmach_rest_get_override_acf_fields',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/export',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dmach_rest_export_settings',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/import',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'dmach_rest_import_settings',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/migrate-shortcodes',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'dmach_rest_migrate_shortcodes',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/content-types',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dmach_rest_list_content_types',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/content-types/post-types',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dmach_rest_list_post_types',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/content-types/taxonomies',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dmach_rest_list_taxonomies',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/content-types',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'dmach_rest_save_content_type',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/content-types/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dmach_rest_get_content_type',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/content-types/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::DELETABLE,
			'callback'            => 'dmach_rest_delete_content_type',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);

	register_rest_route(
		'de/v1',
		'/settings/divi-machine/content-types/post-type-options',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'dmach_rest_content_type_post_type_options',
			'permission_callback' => 'dmach_rest_can_manage_settings',
		)
	);
}

function dmach_rest_can_manage_settings() {
	return current_user_can( 'manage_options' );
}

/**
 * Return post type options for Module Override settings.
 *
 * @return WP_REST_Response
 */
function dmach_rest_get_override_post_types() {
	$post_types = dmach_get_available_post_types_for_overrides();
	$options    = array(
		array(
			'value' => '',
			'label' => __( '-- Select --', 'divi-machine' ),
		),
	);

	foreach ( $post_types as $post_type_key => $post_type_label ) {
		$options[] = array(
			'value' => (string) $post_type_key,
			'label' => (string) $post_type_label,
		);
	}

	return rest_ensure_response(
		array(
			'options' => $options,
		)
	);
}

/**
 * Return ACF field options for the selected post type.
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response
 */
function dmach_rest_get_override_acf_fields( WP_REST_Request $request ) {
	$post_type = sanitize_key( (string) $request->get_param( 'post_type' ) );
	$fields    = dmach_get_acf_fields_for_override_post_type( $post_type );
	$options   = array(
		array(
			'value' => 'none',
			'label' => __( 'Please select an ACF field', 'divi-machine' ),
		),
	);

	foreach ( $fields as $field_key => $field_label ) {
		$key = sanitize_key( (string) $field_key );
		if ( '' === $key || 'none' === $key ) {
			continue;
		}

		$options[] = array(
			'value' => $key,
			'label' => is_scalar( $field_label ) ? sanitize_text_field( (string) $field_label ) : $key,
		);
	}

	return rest_ensure_response(
		array(
			'options'   => $options,
			'post_type' => $post_type,
		)
	);
}

/**
 * Build the post type list used by legacy Module Override settings.
 *
 * @return array<string,string>
 */
function dmach_get_available_post_types_for_overrides() {
	$post_types = array();

	$de_mach_post_types = get_posts(
		array(
			'post_type'      => 'dmach_post',
			'numberposts'    => -1,
			'post_status'    => 'any',
			'suppress_filters' => true,
		)
	);

	if ( is_array( $de_mach_post_types ) ) {
		foreach ( $de_mach_post_types as $post_type_post ) {
			$de_mach_post_type_key = get_post_meta( $post_type_post->ID, 'divi-machine_dmach_post_type_key', true );
			$key                    = sanitize_key( (string) $de_mach_post_type_key );
			if ( '' === $key ) {
				continue;
			}
			$post_types[ $key ] = $post_type_post->post_title ? sanitize_text_field( $post_type_post->post_title ) : $key;
		}
	}

	$all_wp_post_types = get_post_types(
		array(
			'public' => true,
		),
		'objects'
	);
	if ( is_array( $all_wp_post_types ) ) {
		foreach ( $all_wp_post_types as $post_type_key => $post_type_obj ) {
			$key = sanitize_key( (string) $post_type_key );
			if ( '' === $key || 'attachment' === $key ) {
				continue;
			}
			$label = isset( $post_type_obj->label ) ? sanitize_text_field( (string) $post_type_obj->label ) : $key;
			$post_types[ $key ] = $label;
		}
	}

	if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'custom-post-type-ui/custom-post-type-ui.php' ) ) {
		$cptui_post_types = get_option( 'cptui_post_types', array() );
		if ( is_array( $cptui_post_types ) ) {
			foreach ( $cptui_post_types as $post_type_key => $post_type_config ) {
				$key = sanitize_key( (string) $post_type_key );
				if ( '' === $key ) {
					continue;
				}
				$label = isset( $post_type_config['label'] ) ? sanitize_text_field( (string) $post_type_config['label'] ) : $key;
				$post_types[ $key ] = $label;
			}
		}
	}

	if ( class_exists( 'WooCommerce' ) ) {
		$post_types['product'] = __( 'Products', 'divi-machine' );
	}

	ksort( $post_types );
	return $post_types;
}

/**
 * Fetch ACF fields limited to groups that apply to the selected post type.
 *
 * @param string $post_type Selected post type slug.
 * @return array<string,string>
 */
function dmach_get_acf_fields_for_override_post_type( $post_type ) {
	$post_type = sanitize_key( (string) $post_type );
	if ( '' === $post_type ) {
		return array();
	}

	$fields = array();

	// Use ACF APIs when available so we can filter fields by group location rules.
	if ( function_exists( 'acf_get_field_groups' ) ) {
		$field_groups = acf_get_field_groups();
		if ( is_array( $field_groups ) ) {
			foreach ( $field_groups as $group ) {
				if ( ! dmach_acf_group_matches_post_type( $group, $post_type ) ) {
					continue;
				}

				$group_id    = isset( $group['ID'] ) ? absint( $group['ID'] ) : 0;
				$group_title = isset( $group['title'] ) ? sanitize_text_field( (string) $group['title'] ) : '';
				if ( 0 === $group_id ) {
					continue;
				}

				$group_fields = get_posts(
					array(
						'posts_per_page'         => -1,
						'post_type'              => 'acf-field',
						'orderby'                => 'name',
						'order'                  => 'ASC',
						'suppress_filters'       => true,
						'post_parent'            => $group_id,
						'post_status'            => 'publish',
						'update_post_meta_cache' => false,
					)
				);

				if ( ! is_array( $group_fields ) ) {
					continue;
				}

				foreach ( $group_fields as $field ) {
					$field_key = sanitize_key( (string) $field->post_name );
					if ( '' === $field_key ) {
						continue;
					}

					$field_label         = sanitize_text_field( (string) $field->post_title );
					$fields[ $field_key ] = '' !== $group_title ? $field_label . ' - ' . $group_title : $field_label;
				}
			}
		}
	}

	// Fallback: if we can't match by location (or ACF API is unavailable), expose all known ACF fields.
	if ( empty( $fields ) && class_exists( 'Divi_Ajax_Filter_DE_Filter' ) && is_callable( array( 'Divi_Ajax_Filter_DE_Filter', 'get_acf_fields' ) ) ) {
		$raw_fields = Divi_Ajax_Filter_DE_Filter::get_acf_fields();
		if ( is_array( $raw_fields ) ) {
			foreach ( $raw_fields as $field_key => $field_label ) {
				$key = sanitize_key( (string) $field_key );
				if ( '' === $key || 'none' === $key ) {
					continue;
				}
				$fields[ $key ] = is_scalar( $field_label ) ? sanitize_text_field( (string) $field_label ) : $key;
			}
		}
	}

	return $fields;
}

/**
 * Check whether an ACF field group applies to a post type.
 *
 * @param array  $group     ACF field group array.
 * @param string $post_type Post type slug.
 * @return bool
 */
function dmach_acf_group_matches_post_type( $group, $post_type ) {
	$post_type = sanitize_key( (string) $post_type );
	if ( '' === $post_type ) {
		return false;
	}

	$locations = isset( $group['location'] ) && is_array( $group['location'] ) ? $group['location'] : array();
	if ( empty( $locations ) ) {
		return true;
	}

	$has_post_type_rules = false;
	foreach ( $locations as $location_group ) {
		if ( ! is_array( $location_group ) ) {
			continue;
		}

		$group_mentions_post_type = false;
		$group_matches            = true;

		foreach ( $location_group as $rule ) {
			if ( ! is_array( $rule ) || ( $rule['param'] ?? '' ) !== 'post_type' ) {
				continue;
			}

			$group_mentions_post_type = true;
			$has_post_type_rules      = true;

			$operator = (string) ( $rule['operator'] ?? '==' );
			$value    = sanitize_key( (string) ( $rule['value'] ?? '' ) );

			if ( '!=' === $operator ) {
				if ( $post_type === $value ) {
					$group_matches = false;
					break;
				}
			} else {
				if ( $post_type !== $value ) {
					$group_matches = false;
					break;
				}
			}
		}

		if ( $group_mentions_post_type && $group_matches ) {
			return true;
		}
	}

	// If no post_type rule exists, treat as globally applicable.
	return ! $has_post_type_rules;
}

function dmach_rest_export_settings() {
	$option_name = dmach_option_name();
	$saved       = get_option( $option_name, array() );
	$saved       = is_array( $saved ) ? $saved : array();

	$rows = array();
	foreach ( $saved as $key => $value ) {
		if ( is_scalar( $value ) || null === $value ) {
			$raw = (string) $value;
		} else {
			$raw = wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		$rows[] = array( (string) $key, $raw );
	}

	return rest_ensure_response(
		array(
			'rows' => $rows,
		)
	);
}

function dmach_rest_import_settings( WP_REST_Request $request ) {
	$csv = $request->get_param( 'csv' );
	if ( ! is_string( $csv ) || '' === trim( $csv ) ) {
		return new WP_Error(
			'dmach_invalid_csv',
			__( 'No CSV content was provided.', 'divi-machine' ),
			array( 'status' => 400 )
		);
	}

	$rows   = preg_split( '/\r\n|\r|\n/', $csv );
	$parsed = array();

	foreach ( $rows as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}

		$columns = str_getcsv( $line );
		if ( empty( $columns ) || ! isset( $columns[0] ) ) {
			continue;
		}

		$key = sanitize_key( (string) $columns[0] );
		if ( '' === $key ) {
			continue;
		}

		$raw_value = isset( $columns[1] ) ? (string) $columns[1] : '';
		$raw_value = preg_replace( '/\<br(\s*)?\/?\>/i', '', $raw_value );

		$decoded = json_decode( $raw_value, true );
		if ( null === $decoded && JSON_ERROR_NONE !== json_last_error() ) {
			$parsed[ $key ] = $raw_value;
		} else {
			$parsed[ $key ] = $decoded;
		}
	}

	$clean    = apply_filters( 'de_settings_sanitize_divi-machine', array(), $parsed, 'divi-machine' );
	$existing = get_option( dmach_option_name(), array() );
	$existing = is_array( $existing ) ? $existing : array();
	$to_save  = array_replace( $existing, $clean );

	update_option( dmach_option_name(), $to_save, false );

	return rest_ensure_response(
		array(
			'message'  => __( 'Settings imported successfully.', 'divi-machine' ),
			'settings' => $to_save,
		)
	);
}

function dmach_rest_migrate_shortcodes() {
	$response = dmach_proxy_legacy_ajax_action( 'divi_machine_migrate_shortcode_action' );
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	if ( empty( $response['success'] ) ) {
		$error_message = __( 'Migration failed.', 'divi-machine' );
		if ( isset( $response['data']['message'] ) && is_string( $response['data']['message'] ) ) {
			$error_message = $response['data']['message'];
		}

		return new WP_Error(
			'dmach_migration_failed',
			$error_message,
			array( 'status' => 500 )
		);
	}

	return rest_ensure_response(
		array(
			'message'       => isset( $response['data']['message'] ) ? $response['data']['message'] : __( 'Migration completed successfully.', 'divi-machine' ),
			'updated_count' => isset( $response['data']['updated_count'] ) ? (int) $response['data']['updated_count'] : 0,
			'meta_updated'  => isset( $response['data']['meta_updated'] ) ? (int) $response['data']['meta_updated'] : 0,
			'posts'         => isset( $response['data']['posts'] ) && is_array( $response['data']['posts'] ) ? $response['data']['posts'] : array(),
		)
	);
}

/**
 * Proxy legacy admin-ajax handlers to preserve existing business logic while
 * exposing them through the REST-based settings UI.
 *
 * @param string $action Legacy admin-ajax action name.
 * @return array|WP_Error
 */
function dmach_proxy_legacy_ajax_action( $action ) {
	$ajax_url = admin_url( 'admin-ajax.php' );
	if ( ! $ajax_url ) {
		return new WP_Error(
			'dmach_ajax_url_missing',
			__( 'Could not determine admin AJAX URL.', 'divi-machine' ),
			array( 'status' => 500 )
		);
	}

	$cookie_header = dmach_build_auth_cookie_header();
	if ( '' === $cookie_header ) {
		return new WP_Error(
			'dmach_auth_cookie_missing',
			__( 'Authentication cookies were not found for this request.', 'divi-machine' ),
			array( 'status' => 401 )
		);
	}

	$request_args = array(
		'timeout' => 120,
		'headers' => array(
			'Cookie' => $cookie_header,
		),
		'body'    => array(
			'action' => $action,
			'nonce'  => wp_create_nonce( 'de-ajax-button' ),
		),
	);

	$remote = wp_remote_post( $ajax_url, $request_args );
	if ( is_wp_error( $remote ) ) {
		return new WP_Error(
			'dmach_ajax_proxy_error',
			$remote->get_error_message(),
			array( 'status' => 500 )
		);
	}

	$body = wp_remote_retrieve_body( $remote );
	$data = json_decode( $body, true );
	if ( ! is_array( $data ) ) {
		return new WP_Error(
			'dmach_ajax_proxy_invalid_json',
			__( 'Legacy migration endpoint returned an invalid response.', 'divi-machine' ),
			array( 'status' => 500 )
		);
	}

	return $data;
}

/**
 * Build cookie header from current request so proxied admin-ajax requests keep
 * the same authenticated user context.
 *
 * @return string
 */
function dmach_build_auth_cookie_header() {
	if ( empty( $_COOKIE ) || ! is_array( $_COOKIE ) ) {
		return '';
	}

	$parts = array();
	foreach ( $_COOKIE as $cookie_name => $cookie_value ) {
		if ( ! is_string( $cookie_name ) || ! is_scalar( $cookie_value ) ) {
			continue;
		}

		$include_cookie = (
			0 === strpos( $cookie_name, 'wordpress_logged_in_' ) ||
			0 === strpos( $cookie_name, 'wordpress_sec_' ) ||
			'wp-settings-time-' === substr( $cookie_name, 0, 17 ) ||
			'wp-settings-' === substr( $cookie_name, 0, 12 ) ||
			'wordpress_test_cookie' === $cookie_name
		);

		if ( ! $include_cookie ) {
			continue;
		}

		$parts[] = rawurlencode( $cookie_name ) . '=' . rawurlencode( (string) $cookie_value );
	}

	return implode( '; ', $parts );
}

/**
 * Normalize content type key used by CPT manager routes.
 *
 * @param mixed $type Requested type.
 * @return string
 */
function dmach_normalize_content_type( $type ) {
	$type = sanitize_key( (string) $type );
	return ( 'dmach_tax' === $type ) ? 'dmach_tax' : 'dmach_post';
}

/**
 * Get list of post-type meta keys that store array values.
 *
 * @return string[]
 */
function dmach_content_type_post_array_meta_keys() {
	return array(
		'divi-machine_dmach_taxonomies',
		'divi-machine_dmach_supports',
	);
}

/**
 * Get list of post-type meta keys that store true/false values as "1"/"0".
 *
 * @return string[]
 */
function dmach_content_type_post_boolean_meta_keys() {
	return array(
		'divi-machine_dmach_public',
		'divi-machine_dmach_public_queryable',
		'divi-machine_dmach_show_in_admin_sidebar',
		'divi-machine_dmach_show_in_admin_bar',
		'divi-machine_dmach_show_in_nav_menus',
		'divi-machine_dmach_gutenberg',
		'divi-machine_dmach_prettify_post',
		'divi-machine_dmach_exclude_from_search',
		'divi-machine_dmach_hierarchical',
		'divi-machine_dmach_rewrite',
		'divi-machine_dmach_rewrite_withfront',
	);
}

/**
 * Get list of taxonomy meta keys that store true/false values as "1"/"0".
 *
 * @return string[]
 */
function dmach_content_type_tax_boolean_meta_keys() {
	return array(
		'divi-machine_dmach_tax_public',
		'divi-machine_dmach_tax_public_queryable',
		'divi-machine_dmach_tax_hierarchical',
		'divi-machine_dmach_tax_show_ui',
		'divi-machine_dmach_tax_show_in_menu',
		'divi-machine_dmach_tax_show_nav_menu',
		'divi-machine_dmach_tax_show_admin_column',
		'divi-machine_dmach_tax_rewrite',
		'divi-machine_dmach_tax_rewrite_front',
		'divi-machine_dmach_tax_rewrite_hierarchical',
	);
}

/**
 * Get editable meta key list for the selected manager type.
 *
 * @param string $type Manager type.
 * @return string[]
 */
function dmach_content_type_meta_keys( $type ) {
	if ( 'dmach_tax' === $type ) {
		return array(
			'divi-machine_dmach_tax_slug',
			'divi-machine_dmach_tax_plural',
			'divi-machine_dmach_tax_single',
			'divi-machine_dmach_tax_post_type',
			'divi-machine_dmach_tax_menu_name',
			'divi-machine_dmach_tax_all_items',
			'divi-machine_dmach_tax_edit_item',
			'divi-machine_dmach_tax_view_item',
			'divi-machine_dmach_tax_update_item',
			'divi-machine_dmach_tax_add_new',
			'divi-machine_dmach_tax_new_item',
			'divi-machine_dmach_tax_parent',
			'divi-machine_dmach_tax_parent_colon',
			'divi-machine_dmach_tax_search',
			'divi-machine_dmach_tax_popular',
			'divi-machine_dmach_tax_seperate_commas',
			'divi-machine_dmach_tax_add_remove',
			'divi-machine_dmach_tax_most_used',
			'divi-machine_dmach_tax_notfound',
			'divi-machine_dmach_tax_noterms',
			'divi-machine_dmach_tax_item_list_nav',
			'divi-machine_dmach_tax_item_list',
			'divi-machine_dmach_tax_public',
			'divi-machine_dmach_tax_public_queryable',
			'divi-machine_dmach_tax_hierarchical',
			'divi-machine_dmach_tax_show_ui',
			'divi-machine_dmach_tax_show_in_menu',
			'divi-machine_dmach_tax_show_nav_menu',
			'divi-machine_dmach_tax_show_admin_column',
			'divi-machine_dmach_tax_rewrite',
			'divi-machine_dmach_tax_query_rewrite_custom',
			'divi-machine_dmach_tax_rewrite_front',
			'divi-machine_dmach_tax_rewrite_hierarchical',
		);
	}

	return array(
		'divi-machine_dmach_name_singular',
		'divi-machine_dmach_post_type_key',
		'divi-machine_dmach_description',
		'divi-machine_dmach_public',
		'divi-machine_dmach_public_queryable',
		'divi-machine_dmach_show_in_admin_sidebar',
		'divi-machine_dmach_show_admin_sidebar_postion',
		'divi-machine_dmach_show_admin_sidebar_icon',
		'divi-machine_dmach_show_in_admin_bar',
		'divi-machine_dmach_show_in_nav_menus',
		'divi-machine_dmach_taxonomies',
		'divi-machine_dmach_supports',
		'divi-machine_dmach_gutenberg',
		'divi-machine_dmach_prettify_post',
		'divi-machine_dmach_exclude_from_search',
		'divi-machine_dmach_enable_archives',
		'divi-machine_dmach_custom_archive_slug',
		'divi-machine_dmach_custom_post_slug',
		'divi-machine_dmach_hierarchical',
		'divi-machine_dmach_rewrite',
		'divi-machine_dmach_rewrite_withfront',
		'divi-machine_dmach_name_plural',
		'divi-machine_dmach_menu_name',
		'divi-machine_dmach_admin_bar_name',
		'divi-machine_dmach_all_items',
		'divi-machine_dmach_add_new_item',
		'divi-machine_dmach_add_new',
		'divi-machine_dmach_new_item',
		'divi-machine_dmach_edit_item',
		'divi-machine_dmach_update_item',
		'divi-machine_dmach_view_item',
		'divi-machine_dmach_view_items',
		'divi-machine_dmach_search_item',
	);
}

/**
 * Build defaults used when creating new content types in the React editor.
 *
 * @param string $type             Manager type.
 * @param string $title            Human label.
 * @param string $slug             Slug value.
 * @param string $attach_post_type Taxonomy post type.
 * @return array<string,mixed>
 */
function dmach_content_type_default_fields( $type, $title, $slug, $attach_post_type = '' ) {
	if ( 'dmach_tax' === $type ) {
		$plural = sprintf( __( '%ss', 'divi-machine' ), $title );
		return array(
			'divi-machine_dmach_tax_slug'               => $slug,
			'divi-machine_dmach_tax_plural'             => $plural,
			'divi-machine_dmach_tax_single'             => $title,
			'divi-machine_dmach_tax_post_type'          => $attach_post_type,
			'divi-machine_dmach_tax_menu_name'          => $plural,
			'divi-machine_dmach_tax_all_items'          => sprintf( __( 'All %s', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_edit_item'          => sprintf( __( 'Edit %s', 'divi-machine' ), $title ),
			'divi-machine_dmach_tax_view_item'          => sprintf( __( 'View %s', 'divi-machine' ), $title ),
			'divi-machine_dmach_tax_update_item'        => sprintf( __( 'Update %s', 'divi-machine' ), $title ),
			'divi-machine_dmach_tax_add_new'            => sprintf( __( 'Add New %s', 'divi-machine' ), $title ),
			'divi-machine_dmach_tax_new_item'           => sprintf( __( 'New %s Name', 'divi-machine' ), $title ),
			'divi-machine_dmach_tax_parent'             => sprintf( __( 'Parent %s', 'divi-machine' ), $title ),
			'divi-machine_dmach_tax_parent_colon'       => sprintf( __( 'Parent %s:', 'divi-machine' ), $title ),
			'divi-machine_dmach_tax_search'             => sprintf( __( 'Search %s', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_popular'            => sprintf( __( 'Popular %s', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_seperate_commas'    => sprintf( __( 'Separate %s with commas', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_add_remove'         => sprintf( __( 'Add or remove %s', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_most_used'          => sprintf( __( 'Most used %s', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_notfound'           => sprintf( __( 'No %s found', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_noterms'            => sprintf( __( 'No %s', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_item_list_nav'      => sprintf( __( '%s list navigation', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_item_list'          => sprintf( __( '%s list', 'divi-machine' ), $plural ),
			'divi-machine_dmach_tax_public'             => '1',
			'divi-machine_dmach_tax_public_queryable'   => '1',
			'divi-machine_dmach_tax_hierarchical'       => '1',
			'divi-machine_dmach_tax_show_ui'            => '1',
			'divi-machine_dmach_tax_show_in_menu'       => '1',
			'divi-machine_dmach_tax_show_nav_menu'      => '1',
			'divi-machine_dmach_tax_show_admin_column'  => '1',
			'divi-machine_dmach_tax_rewrite'            => '1',
			'divi-machine_dmach_tax_query_rewrite_custom' => $slug,
			'divi-machine_dmach_tax_rewrite_front'      => '1',
			'divi-machine_dmach_tax_rewrite_hierarchical' => '1',
		);
	}

	return array(
		'divi-machine_dmach_name_singular'           => $title,
		'divi-machine_dmach_post_type_key'           => $slug,
		'divi-machine_dmach_description'             => '',
		'divi-machine_dmach_public'                  => '1',
		'divi-machine_dmach_public_queryable'        => '1',
		'divi-machine_dmach_show_in_admin_sidebar'   => '1',
		'divi-machine_dmach_show_admin_sidebar_postion' => '20',
		'divi-machine_dmach_show_admin_sidebar_icon' => 'dashicons-admin-post',
		'divi-machine_dmach_show_in_admin_bar'       => '1',
		'divi-machine_dmach_show_in_nav_menus'       => '1',
		'divi-machine_dmach_taxonomies'              => array( 'category', 'tag' ),
		'divi-machine_dmach_supports'                => array( 'title', 'editor', 'thumbnail', 'custom-fields', 'page-attributes', 'excerpt' ),
		'divi-machine_dmach_gutenberg'               => '1',
		'divi-machine_dmach_prettify_post'           => '0',
		'divi-machine_dmach_exclude_from_search'     => '0',
		'divi-machine_dmach_enable_archives'         => 'true',
		'divi-machine_dmach_custom_archive_slug'     => '',
		'divi-machine_dmach_custom_post_slug'        => '',
		'divi-machine_dmach_hierarchical'            => '0',
		'divi-machine_dmach_rewrite'                 => '1',
		'divi-machine_dmach_rewrite_withfront'       => '1',
		'divi-machine_dmach_name_plural'             => $title,
		'divi-machine_dmach_menu_name'               => $title,
		'divi-machine_dmach_admin_bar_name'          => $title,
		'divi-machine_dmach_all_items'               => sprintf( __( 'All %s', 'divi-machine' ), $title ),
		'divi-machine_dmach_add_new_item'            => sprintf( __( 'Add New %s', 'divi-machine' ), $title ),
		'divi-machine_dmach_add_new'                 => __( 'Add New', 'divi-machine' ),
		'divi-machine_dmach_new_item'                => sprintf( __( 'New %s', 'divi-machine' ), $title ),
		'divi-machine_dmach_edit_item'               => sprintf( __( 'Edit %s', 'divi-machine' ), $title ),
		'divi-machine_dmach_update_item'             => sprintf( __( 'Update %s', 'divi-machine' ), $title ),
		'divi-machine_dmach_view_item'               => sprintf( __( 'View %s', 'divi-machine' ), $title ),
		'divi-machine_dmach_view_items'              => sprintf( __( 'View %s', 'divi-machine' ), $title ),
		'divi-machine_dmach_search_item'             => sprintf( __( 'Search %s', 'divi-machine' ), $title ),
	);
}

/**
 * Sanitize a single content-type meta field.
 *
 * @param string $type     Manager type.
 * @param string $meta_key Meta key.
 * @param mixed  $value    Raw value.
 * @return mixed
 */
function dmach_content_type_sanitize_meta_value( $type, $meta_key, $value ) {
	$post_array_keys = dmach_content_type_post_array_meta_keys();
	$post_bool_keys  = dmach_content_type_post_boolean_meta_keys();
	$tax_bool_keys   = dmach_content_type_tax_boolean_meta_keys();

	if ( in_array( $meta_key, $post_array_keys, true ) ) {
		$raw_values = is_array( $value ) ? $value : explode( ',', (string) $value );
		$cleaned    = array();
		foreach ( $raw_values as $raw_item ) {
			$item = sanitize_key( (string) $raw_item );
			if ( '' !== $item ) {
				$cleaned[] = $item;
			}
		}
		return array_values( array_unique( $cleaned ) );
	}

	if ( in_array( $meta_key, $post_bool_keys, true ) || in_array( $meta_key, $tax_bool_keys, true ) ) {
		if ( is_bool( $value ) ) {
			return $value ? '1' : '0';
		}
		$normalized = strtolower( sanitize_text_field( (string) $value ) );
		return in_array( $normalized, array( '1', 'true', 'on', 'yes' ), true ) ? '1' : '0';
	}

	if ( 'divi-machine_dmach_show_admin_sidebar_postion' === $meta_key ) {
		return (string) absint( $value );
	}

	if ( 'divi-machine_dmach_enable_archives' === $meta_key ) {
		$archive_mode = sanitize_key( (string) $value );
		return in_array( $archive_mode, array( 'true', 'false', 'true_custom' ), true ) ? $archive_mode : 'true';
	}

	if ( in_array( $meta_key, array( 'divi-machine_dmach_post_type_key', 'divi-machine_dmach_tax_slug', 'divi-machine_dmach_tax_post_type' ), true ) ) {
		return sanitize_key( remove_accents( (string) $value ) );
	}

	return sanitize_text_field( (string) $value );
}

/**
 * Build editor payload used for single content-type endpoint.
 *
 * @param WP_Post $post Post object.
 * @return array<string,mixed>
 */
function dmach_content_type_prepare_editor_payload( WP_Post $post ) {
	$type   = dmach_normalize_content_type( $post->post_type );
	$fields = dmach_content_type_default_fields(
		$type,
		sanitize_text_field( (string) $post->post_title ),
		'dmach_tax' === $type
			? sanitize_key( (string) get_post_meta( $post->ID, 'divi-machine_dmach_tax_slug', true ) )
			: sanitize_key( (string) get_post_meta( $post->ID, 'divi-machine_dmach_post_type_key', true ) ),
		sanitize_key( (string) get_post_meta( $post->ID, 'divi-machine_dmach_tax_post_type', true ) )
	);

	foreach ( dmach_content_type_meta_keys( $type ) as $meta_key ) {
		$raw_value = get_post_meta( $post->ID, $meta_key, true );
		if ( in_array( $meta_key, dmach_content_type_post_array_meta_keys(), true ) ) {
			$raw_value = maybe_unserialize( $raw_value );
			$raw_value = is_array( $raw_value ) ? $raw_value : array();
		}
		$fields[ $meta_key ] = dmach_content_type_sanitize_meta_value( $type, $meta_key, $raw_value );
	}

	return array(
		'id'               => (int) $post->ID,
		'type'             => $type,
		'title'            => sanitize_text_field( (string) $post->post_title ),
		'status'           => 'publish' === $post->post_status ? 'publish' : 'draft',
		'slug'             => 'dmach_tax' === $type
			? (string) $fields['divi-machine_dmach_tax_slug']
			: (string) $fields['divi-machine_dmach_post_type_key'],
		'description'      => (string) ( $fields['divi-machine_dmach_description'] ?? '' ),
		'attach_post_type' => (string) ( $fields['divi-machine_dmach_tax_post_type'] ?? '' ),
		'fields'           => $fields,
	);
}

/**
 * Fetch full single content-type payload.
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response|WP_Error
 */
function dmach_rest_get_content_type( WP_REST_Request $request ) {
	$item_id = absint( $request->get_param( 'id' ) );
	if ( $item_id <= 0 ) {
		return new WP_Error(
			'dmach_content_type_invalid_id',
			__( 'Invalid item ID.', 'divi-machine' ),
			array( 'status' => 400 )
		);
	}

	$post = get_post( $item_id );
	if ( ! ( $post instanceof WP_Post ) ) {
		return new WP_Error(
			'dmach_content_type_not_found',
			__( 'Could not find the selected item.', 'divi-machine' ),
			array( 'status' => 404 )
		);
	}

	if ( 'dmach_post' !== $post->post_type && 'dmach_tax' !== $post->post_type ) {
		return new WP_Error(
			'dmach_content_type_invalid_type',
			__( 'This item is not managed by Divi Machine.', 'divi-machine' ),
			array( 'status' => 400 )
		);
	}

	return rest_ensure_response( dmach_content_type_prepare_editor_payload( $post ) );
}

/**
 * Fetch content types for the React manager page.
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response
 */
function dmach_rest_list_content_types( WP_REST_Request $request ) {
	$type = dmach_normalize_content_type( $request->get_param( 'type' ) );
	return dmach_rest_list_content_types_by_type( $type );
}

/**
 * Fetch post type list endpoint.
 *
 * @return WP_REST_Response
 */
function dmach_rest_list_post_types() {
	return dmach_rest_list_content_types_by_type( 'dmach_post' );
}

/**
 * Fetch taxonomy list endpoint.
 *
 * @return WP_REST_Response
 */
function dmach_rest_list_taxonomies() {
	return dmach_rest_list_content_types_by_type( 'dmach_tax' );
}

/**
 * Shared list payload builder for content type manager pages.
 *
 * @param string $type Content type key.
 * @return WP_REST_Response
 */
function dmach_rest_list_content_types_by_type( $type ) {
	$type  = dmach_normalize_content_type( $type );
	$posts = get_posts(
		array(
			'post_type'              => $type,
			'post_status'            => 'any',
			'posts_per_page'         => -1,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'suppress_filters'       => true,
			'update_post_meta_cache' => false,
		)
	);

	$items = array();
	if ( is_array( $posts ) ) {
		foreach ( $posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			$is_tax  = ( 'dmach_tax' === $type );
			$slug    = $is_tax
				? get_post_meta( $post->ID, 'divi-machine_dmach_tax_slug', true )
				: get_post_meta( $post->ID, 'divi-machine_dmach_post_type_key', true );
			$details = array(
				'id'               => (int) $post->ID,
				'title'            => sanitize_text_field( (string) $post->post_title ),
				'status'           => (string) $post->post_status,
				'slug'             => sanitize_key( (string) $slug ),
				'description'      => (string) get_post_meta( $post->ID, 'divi-machine_dmach_description', true ),
				'attach_post_type' => (string) get_post_meta( $post->ID, 'divi-machine_dmach_tax_post_type', true ),
			);

			$items[] = $details;
		}
	}

	return rest_ensure_response(
		array(
			'type'  => $type,
			'items' => $items,
		)
	);
}

/**
 * Return post type options for taxonomy "attach to post type" field.
 *
 * @return WP_REST_Response
 */
function dmach_rest_content_type_post_type_options() {
	$post_types = dmach_get_available_post_types_for_overrides();
	$options    = array();

	foreach ( $post_types as $value => $label ) {
		$key = sanitize_key( (string) $value );
		if ( '' === $key ) {
			continue;
		}

		$options[] = array(
			'value' => $key,
			'label' => sanitize_text_field( (string) $label ),
		);
	}

	return rest_ensure_response(
		array(
			'options' => $options,
		)
	);
}

/**
 * Create or update a Divi Machine manager entry (dmach_post/dmach_tax).
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response|WP_Error
 */
function dmach_rest_save_content_type( WP_REST_Request $request ) {
	$type          = dmach_normalize_content_type( $request->get_param( 'type' ) );
	$item_id       = absint( $request->get_param( 'id' ) );
	$status        = ( 'publish' === $request->get_param( 'status' ) ) ? 'publish' : 'draft';
	$fields_raw    = $request->get_param( 'fields' );
	$fields_input  = is_array( $fields_raw ) ? $fields_raw : array();
	$fields_sanitized = array();
	foreach ( dmach_content_type_meta_keys( $type ) as $meta_key ) {
		if ( ! array_key_exists( $meta_key, $fields_input ) ) {
			continue;
		}
		$fields_sanitized[ $meta_key ] = dmach_content_type_sanitize_meta_value( $type, $meta_key, $fields_input[ $meta_key ] );
	}

	$title = sanitize_text_field( (string) $request->get_param( 'title' ) );
	if ( '' === $title ) {
		$title = ( 'dmach_tax' === $type )
			? sanitize_text_field( (string) ( $fields_sanitized['divi-machine_dmach_tax_single'] ?? '' ) )
			: sanitize_text_field( (string) ( $fields_sanitized['divi-machine_dmach_name_singular'] ?? '' ) );
	}

	$sanitized_slug = sanitize_key( remove_accents( (string) $request->get_param( 'slug' ) ) );
	if ( '' === $sanitized_slug ) {
		$sanitized_slug = ( 'dmach_tax' === $type )
			? sanitize_key( (string) ( $fields_sanitized['divi-machine_dmach_tax_slug'] ?? '' ) )
			: sanitize_key( (string) ( $fields_sanitized['divi-machine_dmach_post_type_key'] ?? '' ) );
	}

	$description = sanitize_text_field( (string) $request->get_param( 'description' ) );
	if ( '' === $description ) {
		$description = sanitize_text_field( (string) ( $fields_sanitized['divi-machine_dmach_description'] ?? '' ) );
	}

	$attach_post = sanitize_key( (string) $request->get_param( 'attach_post_type' ) );
	if ( '' === $attach_post ) {
		$attach_post = sanitize_key( (string) ( $fields_sanitized['divi-machine_dmach_tax_post_type'] ?? '' ) );
	}

	if ( '' === $title ) {
		return new WP_Error(
			'dmach_content_type_missing_title',
			__( 'Please provide a name.', 'divi-machine' ),
			array( 'status' => 400 )
		);
	}

	if ( '' === $sanitized_slug ) {
		return new WP_Error(
			'dmach_content_type_missing_slug',
			__( 'Please provide a valid slug.', 'divi-machine' ),
			array( 'status' => 400 )
		);
	}

	if ( 'dmach_tax' === $type && '' === $attach_post ) {
		return new WP_Error(
			'dmach_tax_missing_post_type',
			__( 'Please choose a post type for this taxonomy.', 'divi-machine' ),
			array( 'status' => 400 )
		);
	}

	$is_new = ( 0 === $item_id );
	if ( ! $is_new ) {
		$existing = get_post( $item_id );
		if ( ! ( $existing instanceof WP_Post ) || $existing->post_type !== $type ) {
			return new WP_Error(
				'dmach_content_type_not_found',
				__( 'Could not find the selected item.', 'divi-machine' ),
				array( 'status' => 404 )
			);
		}
	}

	if ( $is_new ) {
		$item_id = wp_insert_post(
			array(
				'post_type'   => $type,
				'post_title'  => $title,
				'post_status' => $status,
			),
			true
		);
		if ( is_wp_error( $item_id ) ) {
			return $item_id;
		}
	} else {
		$updated = wp_update_post(
			array(
				'ID'          => $item_id,
				'post_title'  => $title,
				'post_status' => $status,
			),
			true
		);
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
	}

	if ( 'dmach_tax' === $type ) {
		dmach_save_content_type_tax_meta( $item_id, $title, $sanitized_slug, $attach_post, $is_new, $fields_sanitized );
	} else {
		dmach_save_content_type_post_meta( $item_id, $title, $sanitized_slug, $description, $is_new, $fields_sanitized );
	}

	flush_rewrite_rules( false );

	return rest_ensure_response(
		array(
			'message' => $is_new
				? __( 'Item created successfully.', 'divi-machine' )
				: __( 'Item updated successfully.', 'divi-machine' ),
			'item_id' => $item_id,
			'type'    => $type,
		)
	);
}

/**
 * Delete a manager entry permanently.
 *
 * @param WP_REST_Request $request Request object.
 * @return WP_REST_Response|WP_Error
 */
function dmach_rest_delete_content_type( WP_REST_Request $request ) {
	$item_id = absint( $request->get_param( 'id' ) );
	if ( $item_id <= 0 ) {
		return new WP_Error(
			'dmach_content_type_invalid_id',
			__( 'Invalid item ID.', 'divi-machine' ),
			array( 'status' => 400 )
		);
	}

	$post = get_post( $item_id );
	if ( ! ( $post instanceof WP_Post ) ) {
		return new WP_Error(
			'dmach_content_type_not_found',
			__( 'Could not find the selected item.', 'divi-machine' ),
			array( 'status' => 404 )
		);
	}

	if ( 'dmach_post' !== $post->post_type && 'dmach_tax' !== $post->post_type ) {
		return new WP_Error(
			'dmach_content_type_invalid_type',
			__( 'This item is not managed by Divi Machine.', 'divi-machine' ),
			array( 'status' => 400 )
		);
	}

	$deleted = wp_delete_post( $item_id, true );
	if ( ! $deleted ) {
		return new WP_Error(
			'dmach_content_type_delete_failed',
			__( 'Could not delete the selected item.', 'divi-machine' ),
			array( 'status' => 500 )
		);
	}

	flush_rewrite_rules( false );

	return rest_ensure_response(
		array(
			'message' => __( 'Item deleted permanently.', 'divi-machine' ),
			'item_id' => $item_id,
		)
	);
}

/**
 * Save post-type manager meta values.
 *
 * @param int    $post_id      dmach_post ID.
 * @param string $title        Item title.
 * @param string $slug         Post type slug.
 * @param string $description  Description.
 * @param bool   $is_new       Whether this is a new record.
 * @param array  $fields_input Sanitized field input.
 */
function dmach_save_content_type_post_meta( $post_id, $title, $slug, $description, $is_new, $fields_input = array() ) {
	$meta_values = dmach_content_type_default_fields( 'dmach_post', $title, $slug );
	$meta_values['divi-machine_dmach_description'] = $description;

	if ( ! $is_new ) {
		$meta_values = array();
		foreach ( dmach_content_type_meta_keys( 'dmach_post' ) as $meta_key ) {
			$current_value = get_post_meta( $post_id, $meta_key, true );
			if ( in_array( $meta_key, dmach_content_type_post_array_meta_keys(), true ) ) {
				$current_value = maybe_unserialize( $current_value );
				$current_value = is_array( $current_value ) ? $current_value : array();
			}
			$meta_values[ $meta_key ] = dmach_content_type_sanitize_meta_value( 'dmach_post', $meta_key, $current_value );
		}

		$meta_values['divi-machine_dmach_name_singular'] = $title;
		$meta_values['divi-machine_dmach_post_type_key'] = $slug;
		$meta_values['divi-machine_dmach_description']   = $description;
	}

	foreach ( $fields_input as $meta_key => $meta_value ) {
		if ( ! in_array( $meta_key, dmach_content_type_meta_keys( 'dmach_post' ), true ) ) {
			continue;
		}
		$meta_values[ $meta_key ] = dmach_content_type_sanitize_meta_value( 'dmach_post', $meta_key, $meta_value );
	}

	foreach ( $meta_values as $meta_key => $meta_value ) {
		update_post_meta( $post_id, $meta_key, $meta_value );
	}
}

/**
 * Save taxonomy manager meta values.
 *
 * @param int    $post_id          dmach_tax ID.
 * @param string $title            Taxonomy label.
 * @param string $slug             Taxonomy slug.
 * @param string $attach_post_type Post type slug.
 * @param bool   $is_new           Whether this is a new record.
 * @param array  $fields_input     Sanitized field input.
 */
function dmach_save_content_type_tax_meta( $post_id, $title, $slug, $attach_post_type, $is_new, $fields_input = array() ) {
	$meta_values = dmach_content_type_default_fields( 'dmach_tax', $title, $slug, $attach_post_type );

	if ( ! $is_new ) {
		$meta_values = array();
		foreach ( dmach_content_type_meta_keys( 'dmach_tax' ) as $meta_key ) {
			$current_value         = get_post_meta( $post_id, $meta_key, true );
			$meta_values[ $meta_key ] = dmach_content_type_sanitize_meta_value( 'dmach_tax', $meta_key, $current_value );
		}

		$meta_values['divi-machine_dmach_tax_slug']      = $slug;
		$meta_values['divi-machine_dmach_tax_single']    = $title;
		$meta_values['divi-machine_dmach_tax_post_type'] = $attach_post_type;
	}

	foreach ( $fields_input as $meta_key => $meta_value ) {
		if ( ! in_array( $meta_key, dmach_content_type_meta_keys( 'dmach_tax' ), true ) ) {
			continue;
		}
		$meta_values[ $meta_key ] = dmach_content_type_sanitize_meta_value( 'dmach_tax', $meta_key, $meta_value );
	}

	foreach ( $meta_values as $meta_key => $meta_value ) {
		update_post_meta( $post_id, $meta_key, $meta_value );
	}
}
