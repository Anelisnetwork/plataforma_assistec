<?php
/**
 * Plugin-specific settings registration for Divi Ajax Filter.
 * This file registers settings fields and sanitization rules via filters
 * so the common settings endpoint remains plugin-agnostic.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Support both product flavors from one codebase.
// Divi Engine flavor: divi-ajax-filter
// WP Enhanced flavor: blocks-ajax-filter
$daf_supported_settings_slugs = array( 'divi-ajax-filter', 'blocks-ajax-filter' );
foreach ( $daf_supported_settings_slugs as $daf_slug ) {
    add_filter( "de_settings_defaults_{$daf_slug}", 'daf_register_settings_defaults', 10, 2 );
    add_filter( "de_settings_sanitize_{$daf_slug}", 'daf_register_settings_sanitization', 10, 3 );
    add_filter( "wpe_settings_defaults_{$daf_slug}", 'daf_register_settings_defaults', 10, 2 );
    add_filter( "wpe_settings_sanitize_{$daf_slug}", 'daf_register_settings_sanitization', 10, 3 );
}

// Keep one option key across flavors, so settings persist when switching modes.
add_filter( 'de_option_name_blocks-ajax-filter', 'daf_blocks_option_name' );
add_filter( 'wpe_option_name_blocks-ajax-filter', 'daf_blocks_option_name' );

add_filter('divi_engine_plugin_ids', 'daf_register_plugin_id', 10, 1);
add_filter('de_typesense_configs', 'daf_register_typesense_config', 10, 1);
add_filter('wpe_typesense_configs', 'daf_register_typesense_config', 10, 1);

/**
 * Register this plugin with the settings framework for multi-plugin support.
 * This allows multiple Divi Engine plugins to share the same settings page.
 */
add_action( 'de_settings_register_plugin', 'daf_register_settings_plugin' );
add_action( 'wpe_settings_register_plugin', 'daf_register_settings_plugin' );

function daf_blocks_option_name() {
    return 'divi-ajax-filter_options';
}

function daf_get_settings_pages_script_url( $slug ) {
    if ( ! defined( 'DE_DF_PLUGIN_URL' ) ) {
        return '';
    }

    return trailingslashit( DE_DF_PLUGIN_URL ) . 'includes/settings/dist/' . sanitize_key( $slug ) . '-pages.js';
}

function daf_get_settings_plugin_config() {
    $is_wp_enhanced = defined( 'BAF_VERSION' )
        || (
            defined( 'DE_DF_AUTHOR' )
            && strtolower( (string) DE_DF_AUTHOR ) === 'wp enhanced'
        );

    if ( $is_wp_enhanced ) {
        return array(
            'organization' => 'wp-enhanced',
            'slug'         => 'blocks-ajax-filter',
            'label'        => 'Blocks Ajax Filter',
            'menu_page'    => 'wp-enhanced',
            'menu_parent'  => 'wp-enhanced',
        );
    }

    return array(
        'organization' => 'divi-engine',
        'slug'         => 'divi-ajax-filter',
        'label'        => 'Divi Ajax Filter',
        'menu_page'    => 'divi-engine',
        'menu_parent'  => 'divi-engine',
    );
}

function daf_register_settings_plugin( $registry ) {
    $config = daf_get_settings_plugin_config();

    $registry->add( array(
        'slug'              => $config['slug'],
        'label'             => $config['label'],
        'script_url'        => daf_get_settings_pages_script_url( $config['slug'] ),
        'version'           => defined( 'DE_DF_VERSION' ) ? DE_DF_VERSION : '1.0.0',
        'framework_version' => defined( 'DE_SETTINGS_FRAMEWORK_VERSION' ) ? DE_SETTINGS_FRAMEWORK_VERSION : '2.0.0',
    ) );
}


function daf_register_plugin_id($plugin_ids) {
  $plugin_ids['daf'] = 'DE_DF';
  return $plugin_ids;
}

// =============================================================================
// ADMIN SUBMENU REGISTRATION
// =============================================================================

add_action('admin_menu', 'daf_add_submenu', 999);

function daf_add_submenu() {
    global $submenu;

    $config = daf_get_settings_plugin_config();
    $menu_parent = $config['menu_parent'];
    $menu_page = $config['menu_page'];
    $slug = $config['slug'];
    $label = $config['label'];
    $target_url = 'admin.php?page=' . $menu_page . '#' . $slug;

    // Initialize the submenu array if it doesn't exist.
    if ( ! isset( $submenu[ $menu_parent ] ) ) {
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required to add custom URL submenu with hash fragment
        $submenu[ $menu_parent ] = array();
    }

    // Prevent duplicate registration.
    foreach ( $submenu[ $menu_parent ] as $item ) {
        if ( isset( $item[2] ) && $item[2] === $target_url ) {
            return;
        }
    }

    // Add submenu with custom URL including hash.
    // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required to add custom URL submenu with hash fragment
    $submenu[ $menu_parent ][] = array(
        $label,
        'manage_options',
        $target_url
    );
}

function daf_register_typesense_config($configs) {
  $config = daf_get_settings_plugin_config();

  if ( isset( $config['organization'] ) && $config['organization'] === 'wp-enhanced' ) {
    $configs[] = array(
      'searchOnlyApiKey' => 'q6o1PCxsm5f0awphPnTpFPJEyejgNE6r',
      'nodes' => array(
        array( 'host' => 'search.wpenhanced.com', 'port' => 443, 'protocol' => 'https' ),
      ),
      'collection' => 'blocks-ajax-filter',
    );

    return $configs;
  }

  $configs[] = array(
    'searchOnlyApiKey' => '9Hn1ZZ9rnPKGjiiD2fdsbfnWK0Fzytw5',
    'nodes' => array(
      array( 'host' => 'search1.diviengine.com', 'port' => 443, 'protocol' => 'https' ),
    ),
    'collection' => 'divi-ajax-filter',
  );

  return $configs;
}

function daf_register_settings_defaults($defaults, $plugin) {
  return array_merge($defaults, [
    'daf_cache'        => false,
    'daf_cache_type'   => 'none',
    'daf_cache_ip'     => '',
    'daf_cache_port'   => 0,
    'daf_cache_expiry' => 3600,
    'price_filter_setting' => true,
    'daf_loadmore_use_merged_code' => true,
    'daf_layout_rendering_mode' => 'standard',
  ]);
}

function daf_register_settings_sanitization($sanitized, $data, $plugin) {
  $out = [];
  
  $out['daf_cache'] = isset($data['daf_cache']) ? (bool) $data['daf_cache'] : null;
  
  if (isset($data['daf_cache_type'])) {
    $allowed = ['none', 'redis', 'memcached', 'wordpress-db'];
    $out['daf_cache_type'] = in_array($data['daf_cache_type'], $allowed, true) 
      ? $data['daf_cache_type'] 
      : 'none';
  }
  
  if (isset($data['daf_cache_ip'])) {
    $out['daf_cache_ip'] = sanitize_text_field($data['daf_cache_ip']);
  }
  
  if (isset($data['daf_cache_port'])) {
    $out['daf_cache_port'] = max(0, intval($data['daf_cache_port']));
  }
  
  if (isset($data['daf_cache_expiry'])) {
    $out['daf_cache_expiry'] = max(0, intval($data['daf_cache_expiry']));
  }
  
  if (isset($data['price_filter_setting'])) {
    $out['price_filter_setting'] = (bool) $data['price_filter_setting'];
  }
  
  if (isset($data['daf_loadmore_use_merged_code'])) {
    $out['daf_loadmore_use_merged_code'] = (bool) $data['daf_loadmore_use_merged_code'];
  }

  if (isset($data['daf_layout_rendering_mode'])) {
    $allowed_modes = ['standard', 'compatibility'];
    $mode = is_string($data['daf_layout_rendering_mode']) ? strtolower(trim($data['daf_layout_rendering_mode'])) : '';
    $out['daf_layout_rendering_mode'] = in_array($mode, $allowed_modes, true) ? $mode : 'standard';
  }

  if (!isset($data['daf_layout_rendering_mode']) && isset($data['daf_trust_layout_output'])) {
    // Backward compatibility for older clients still posting the toggle field.
    $out['daf_layout_rendering_mode'] = !empty($data['daf_trust_layout_output']) ? 'standard' : 'compatibility';
  }
  
  return array_merge($sanitized, array_filter($out, fn($v) => $v !== null));
}

// No WP Enhanced license: this repo is Divi Ajax Filter (Divi Engine) and Blocks Ajax Filter (free).
// Do not add wp_enhanced_plugins / wp_enhanced_plugin_ids / wp_enhanced_license_data here.
