<?php
/**
 * Plugin-specific settings registration for Divi Ajax Filter.
 * This file registers settings fields and sanitization rules via filters
 * so the common settings endpoint remains plugin-agnostic.
 */

add_filter('de_settings_defaults_divi-ajax-filter', 'daf_register_settings_defaults', 10, 2);
add_filter('de_settings_sanitize_divi-ajax-filter', 'daf_register_settings_sanitization', 10, 3);
add_filter('divi_engine_plugin_ids', 'daf_register_plugin_id', 10, 1);
add_filter('de_typesense_configs', 'daf_register_typesense_config', 10, 1);


function daf_register_plugin_id($plugin_ids) {
  $plugin_ids['daf'] = 'DE_DF';
  return $plugin_ids;
}

function daf_register_typesense_config($configs) {
  $configs[] = array(
    'searchOnlyApiKey' => '9Hn1ZZ9rnPKGjiiD2fdsbfnWK0Fzytw5',
    'nodes' => array(
      array('host' => 'search1.diviengine.com', 'port' => 443, 'protocol' => 'https'),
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
  
  return array_merge($sanitized, array_filter($out, fn($v) => $v !== null));
}

/*
Register License for WPEnhanced
*/

add_filter('wp_enhanced_plugins', function($plugins) {
    $plugins['plugin-slug'] = 'free-downloads-woocommerce-pro';
    return $plugins;
});

add_filter('wp_enhanced_plugin_ids', function($ids) {
    $ids['plugin-slug'] = 73; // item ID
    return $ids;
});

add_filter('wp_enhanced_license_data', function($licenses) {
    $licenses['plugin-slug'] = get_option('plugin_license_key');
    return $licenses;
});
