<?php
// Exit if accessed directly.

use ET\Builder\Packages\Module\Options\Loop\LoopUtils;
use ET\Builder\Packages\Module\Options\Loop\LoopContext;
use ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData;
use ET\Builder\FrontEnd\Module\Style;


if ( ! defined( 'ABSPATH' ) ) exit;


class DE_Divi_Loop_Meta {

    /**
     * Flag to track when we're rendering a loop item template.
     * Used to scope the dynamic data filter to only run during loop rendering.
     *
     * @var bool
     */
    private static $in_loop_template_render = false;

    /**
     * Initialize hooks.
     */
	public static function init() {
		add_filter( 'divi_loop_data_before_execution', [ __CLASS__, 'capture_loop_data' ], 10, 3 );
		add_filter( 'divi_loop_data_after_execution', [ __CLASS__, 'update_captured_loop_data' ], 999, 3 );
		add_action( 'wp_footer', [ __CLASS__, 'print_hidden_payload' ], 5 );
		add_filter( 'divi_loop_rendered_output', [ __CLASS__, 'wrap_loop_item' ], 10, 5 );

        add_action( 'rest_api_init', [ __CLASS__, 'register_rest' ] );
        
        add_filter(
            'divi_module_dynamic_data_resolved_value',
            [ __CLASS__, 'filter_dynamic_data_resolved_value' ],
            10,
            2
        );

	add_action( 'wp_footer', function() {
		if ( is_admin() || empty( self::$loops ) ) {
			return;
		}

			wp_enqueue_script(
				'de-divi-loop-filter',
				DE_DF_PLUGIN_URL . 'js/divi-loop-filter.min.js',
				[ 'jquery' ],
				DE_DF_VERSION,
				true
			);

		wp_localize_script( 'de-divi-loop-filter', 'DE_DAF', [
			'apiRoot' => esc_url_raw( rest_url() ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
		]);
	}, 6 );
	}

     /**
     * Post-process resolved dynamic data.
     *
     * Handles:
     * - color variables (gcid → CSS var)
     * - global font CSS vars
     * 
     * Note: We do NOT add before/after here as Divi's get_processed_dynamic_data
     * already handles this during resolution. Adding it here would cause duplication.
     */
        public static function filter_dynamic_data_resolved_value( $resolved_value, $args ) {
            $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();
            
            // Only process dynamic data when rendering loop item templates.
            // This prevents duplicate title/content issues on single theme builder templates.
            if ( ! self::$in_loop_template_render ) {
                return $resolved_value;
            }

            $type     = $args['type']  ?? '';
            $value    = $args['value'] ?? [];
            $name     = $value['name'] ?? '';
            $settings = is_array( $value['settings'] ?? null ) ? $value['settings'] : [];
            
            // Get post context for custom field resolution
            $post_id = null;
            $post = null;
            
            // First, try to get from LoopContext (most reliable for loop rendering)
            $loop_context = LoopContext::get();
            if ($loop_context) {
                $loop_object = $loop_context->get_result_for_position(0);
                if ($loop_object instanceof \WP_Post) {
                    $post = $loop_object;
                    $post_id = $post->ID;
                }
            }
            
            // Fallback to other sources
            if (!$post_id) {
                if (isset($args['post_id']) && $args['post_id']) {
                    $post_id = (int) $args['post_id'];
                    $post = get_post($post_id);
                } elseif (isset($GLOBALS['post']) && $GLOBALS['post'] instanceof \WP_Post) {
                    $post = $GLOBALS['post'];
                    $post_id = $post->ID;
                } elseif (isset($args['loop_object']) && $args['loop_object'] instanceof \WP_Post) {
                    $post = $args['loop_object'];
                    $post_id = $post->ID;
                }
            }
            
            // Debug logging for custom field resolution
            if ($daf_debug) {
                if (!isset($GLOBALS['daf_render_debug'])) {
                    $GLOBALS['daf_render_debug'] = array();
                }
                $standard_loop_vars = array('loop_post_title', 'loop_post_excerpt', 'loop_post_date', 'loop_post_modified_date', 'loop_post_author', 'loop_post_author_bio', 'loop_post_link', 'loop_post_thumbnail', 'loop_post_featured_image', 'loop_post_terms', 'loop_post_comment_count');
                $is_custom_field = !in_array($name, $standard_loop_vars) && !str_starts_with($name, 'loop_product_') && !str_starts_with($name, 'loop_term_') && !str_starts_with($name, 'loop_user_');
                
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'filter_dynamic_data_resolved_value',
                    'type' => $type,
                    'name' => $name,
                    'resolved_value' => is_string($resolved_value) ? substr($resolved_value, 0, 200) : (is_scalar($resolved_value) ? $resolved_value : gettype($resolved_value)),
                    'resolved_value_type' => gettype($resolved_value),
                    'resolved_value_empty' => empty($resolved_value),
                    'resolved_value_length' => is_string($resolved_value) ? strlen($resolved_value) : 'N/A',
                    'is_custom_field' => $is_custom_field,
                    'post_id' => $post_id,
                    'has_post' => !empty($post),
                    'is_manual_meta_key' => ($name === 'loop_post_meta_key_manual_custom_field'),
                    'select_loop_meta_key' => $settings['select_loop_meta_key'] ?? 'N/A',
                    'settings_keys' => array_keys($settings),
                );
            }
            
            // If resolved_value is NULL/empty and this looks like a custom field, try to resolve it
            // This handles ACF fields and custom meta fields that Divi couldn't resolve
            if (empty($resolved_value) && $post_id && $post && !empty($name)) {
                $standard_loop_vars = array('loop_post_title', 'loop_post_excerpt', 'loop_post_date', 'loop_post_modified_date', 'loop_post_author', 'loop_post_author_bio', 'loop_post_link', 'loop_post_thumbnail', 'loop_post_featured_image', 'loop_post_terms', 'loop_post_comment_count');
                $is_custom_field = !in_array($name, $standard_loop_vars) && !str_starts_with($name, 'loop_product_') && !str_starts_with($name, 'loop_term_') && !str_starts_with($name, 'loop_user_') && !str_starts_with($name, 'gcid-') && !str_starts_with($name, '--');
                
                // Handle Divi's manual meta key field - extract actual meta key from settings
                $actual_meta_key = $name;
                if ($name === 'loop_post_meta_key_manual_custom_field' && !empty($settings['select_loop_meta_key'])) {
                    $actual_meta_key = $settings['select_loop_meta_key'];
                    if ($daf_debug) {
                        $GLOBALS['daf_render_debug'][] = array(
                            'step' => 'filter_dynamic_data_resolved_value_extracted_meta_key',
                            'original_name' => $name,
                            'actual_meta_key' => $actual_meta_key,
                            'settings' => $settings,
                        );
                    }
                }
                
                if ($is_custom_field || $name === 'loop_post_meta_key_manual_custom_field') {
                    if ($daf_debug) {
                        $GLOBALS['daf_render_debug'][] = array(
                            'step' => 'filter_dynamic_data_resolved_value_attempting_fallback',
                            'name' => $name,
                            'actual_meta_key' => $actual_meta_key,
                            'type' => $type,
                            'post_id' => $post_id,
                        );
                    }
                    
                    // Try ACF first with actual meta key
                    if (function_exists('get_field')) {
                        $acf_value = get_field($actual_meta_key, $post_id);
                        if ($acf_value !== false && $acf_value !== null && $acf_value !== '') {
                            if ($daf_debug) {
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'filter_dynamic_data_resolved_value_acf_fallback',
                                    'name' => $name,
                                    'actual_meta_key' => $actual_meta_key,
                                    'acf_value' => is_string($acf_value) ? substr($acf_value, 0, 200) : (is_scalar($acf_value) ? $acf_value : gettype($acf_value)),
                                );
                            }
                            $resolved_value = is_array($acf_value) ? wp_json_encode($acf_value) : (string) $acf_value;
                        }
                    }
                    
                    // If still empty, try regular post meta with actual meta key
                    if (empty($resolved_value)) {
                        $meta_value = get_post_meta($post_id, $actual_meta_key, true);
                        if ($meta_value !== false && $meta_value !== null && $meta_value !== '') {
                            if ($daf_debug) {
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'filter_dynamic_data_resolved_value_meta_fallback',
                                    'name' => $name,
                                    'actual_meta_key' => $actual_meta_key,
                                    'meta_value' => is_string($meta_value) ? substr($meta_value, 0, 200) : (is_scalar($meta_value) ? $meta_value : gettype($meta_value)),
                                );
                            }
                            $resolved_value = is_array($meta_value) ? wp_json_encode($meta_value) : (string) $meta_value;
                        }
                    }
                    
                    if ($daf_debug && empty($resolved_value)) {
                        $GLOBALS['daf_render_debug'][] = array(
                            'step' => 'filter_dynamic_data_resolved_value_fallback_failed',
                            'name' => $name,
                            'actual_meta_key' => $actual_meta_key,
                            'type' => $type,
                            'acf_exists' => function_exists('get_field'),
                            'meta_exists' => !empty(get_post_meta($post_id, $actual_meta_key, true)),
                        );
                    }
                }
            }

            // For content type, check if value already contains before/after (indicating it was already processed)
            // This prevents duplication when get_processed_dynamic_data is called multiple times
            if ( 'content' === $type && ! empty( $resolved_value ) && is_string( $resolved_value ) ) {
            $before = (string) ( $settings['before'] ?? '' );
            $after  = (string) ( $settings['after']  ?? '' );
                
                // If before/after are set and the resolved value already starts/ends with them, it's been processed
                // Return as-is to prevent duplication
                if ( ! empty( $before ) && str_starts_with( $resolved_value, $before ) ) {
                    return $resolved_value;
                }
                if ( ! empty( $after ) && str_ends_with( $resolved_value, $after ) ) {
                    return $resolved_value;
        }
            }

            // Do NOT add before/after for content - Divi handles this during resolution
            // Adding it here causes duplication when rendering via AJAX

        // Colors
        if ( 'color' === $type ) {
            if ( is_string( $name ) && $name !== '' ) {
                if ( str_starts_with( $name, '--' ) ) {
                    return 'var(' . $name . ')';
                }
                if ( str_starts_with( $name, 'gcid-' ) ) {
                    return 'var(--' . $name . ')';
                }
                // If resolved_value is empty but name exists, return name as fallback
                if ( empty( $resolved_value ) ) {
                    return $name;
                }
                return $name;
            }
            return $resolved_value;
        }

        // Fonts stored as CSS vars
        if ( is_string( $name ) && str_starts_with( $name, '--et_global_' ) ) {
            return 'var(' . $name . ')';
        }
        
        // For content type with NULL resolved_value, try to resolve custom fields
        if ( 'content' === $type && empty( $resolved_value ) && $post_id && $post ) {
            $standard_loop_vars = array('loop_post_title', 'loop_post_excerpt', 'loop_post_date', 'loop_post_modified_date', 'loop_post_author', 'loop_post_author_bio', 'loop_post_link', 'loop_post_thumbnail', 'loop_post_featured_image', 'loop_post_terms', 'loop_post_comment_count');
            $is_custom_field = !in_array($name, $standard_loop_vars) && !str_starts_with($name, 'loop_product_') && !str_starts_with($name, 'loop_term_') && !str_starts_with($name, 'loop_user_');
            
            if ($is_custom_field && !empty($name)) {
                // Try ACF first
                if (function_exists('get_field')) {
                    $acf_value = get_field($name, $post_id);
                    if ($acf_value !== false && $acf_value !== null && $acf_value !== '') {
                        if ($daf_debug) {
                            $GLOBALS['daf_render_debug'][] = array(
                                'step' => 'filter_dynamic_data_resolved_value_acf_fallback',
                                'name' => $name,
                                'acf_value' => is_string($acf_value) ? substr($acf_value, 0, 200) : (is_scalar($acf_value) ? $acf_value : gettype($acf_value)),
                            );
                        }
                        $resolved_value = is_array($acf_value) ? wp_json_encode($acf_value) : (string) $acf_value;
                    }
                }
                
                // If still empty, try regular post meta
                if (empty($resolved_value)) {
                    $meta_value = get_post_meta($post_id, $name, true);
                    if ($meta_value !== false && $meta_value !== null && $meta_value !== '') {
                        if ($daf_debug) {
                            $GLOBALS['daf_render_debug'][] = array(
                                'step' => 'filter_dynamic_data_resolved_value_meta_fallback',
                                'name' => $name,
                                'meta_value' => is_string($meta_value) ? substr($meta_value, 0, 200) : (is_scalar($meta_value) ? $meta_value : gettype($meta_value)),
                            );
                        }
                        $resolved_value = is_array($meta_value) ? wp_json_encode($meta_value) : (string) $meta_value;
                    }
                }
            }
        }

        return $resolved_value;
    }

    /**
     * Preserve and resolve loop_post_meta_key_manual_custom_field tokens before replace_loop_variables_in_attrs runs.
     * This ensures custom fields are resolved while still allowing replace_loop_variables_in_attrs to handle attributes.
     */
    private static function preserve_and_resolve_manual_custom_fields($template, $query_type, $post, $daf_debug = false) {
        if (!is_array($template)) {
            return $template;
        }
        
        $post_id = ($post instanceof \WP_Post) ? $post->ID : null;
        if (!$post_id || !$post) {
            return $template;
        }
        
        // Process manual custom fields in the template structure
        // This resolves them so replace_loop_variables_in_attrs won't remove them
        return self::process_manual_custom_field_tokens_in_blocks($template, $post_id, $post, $daf_debug);
    }

    /**
     * Process loop_post_meta_key_manual_custom_field tokens in block structure recursively.
     */
    private static function process_manual_custom_field_tokens_in_blocks($block, $post_id, $post, $daf_debug = false) {
        if (!is_array($block)) {
            return $block;
        }
        
        // Process block attributes recursively
        if (isset($block['attrs']) && is_array($block['attrs'])) {
            $block['attrs'] = self::process_manual_custom_field_tokens_in_array($block['attrs'], $post_id, $post, $daf_debug);
        }
        
        // Process inner blocks recursively
        if (isset($block['innerBlocks']) && is_array($block['innerBlocks'])) {
            foreach ($block['innerBlocks'] as &$inner_block) {
                $inner_block = self::process_manual_custom_field_tokens_in_blocks($inner_block, $post_id, $post, $daf_debug);
            }
            unset($inner_block);
        }
        
        return $block;
    }
    
    /**
     * Process loop_post_meta_key_manual_custom_field tokens in array/string values recursively.
     */
    private static function process_manual_custom_field_tokens_in_array($data, $post_id, $post, $daf_debug = false) {
        if (is_array($data)) {
            foreach ($data as $key => &$value) {
                $value = self::process_manual_custom_field_tokens_in_array($value, $post_id, $post, $daf_debug);
            }
            unset($value);
            return $data;
        } elseif (is_string($data)) {
            return self::process_manual_custom_field_tokens_in_string($data, $post_id, $post, $daf_debug);
        }
        return $data;
    }
    
    /**
     * Process loop_post_meta_key_manual_custom_field tokens in a string.
     */
    private static function process_manual_custom_field_tokens_in_string($content, $post_id, $post, $daf_debug = false) {
        if (empty($content) || !$post_id || strpos($content, '$variable(') === false) {
            return $content;
        }
        
        // Find all $variable(...)$ tokens
        $pattern = '/\$variable\((.*?)\)\$/s';
        $content = preg_replace_callback($pattern, function($matches) use ($post, $post_id, $daf_debug) {
            $json_str = $matches[1];
            $json = json_decode($json_str, true);
            
            if (!$json || !isset($json['value']['name'])) {
                return $matches[0]; // Return original if can't parse
            }
            
            $name = $json['value']['name'] ?? '';
            $type = $json['type'] ?? '';
            $settings = $json['value']['settings'] ?? [];
            
            // Only process loop_post_meta_key_manual_custom_field
            if ($name !== 'loop_post_meta_key_manual_custom_field' || $type !== 'content') {
                return $matches[0]; // Return original for other tokens
            }
            
            // Extract actual meta key from settings
            $actual_meta_key = $settings['select_loop_meta_key'] ?? '';
            if (empty($actual_meta_key)) {
                if ($daf_debug) {
                    $GLOBALS['daf_render_debug'][] = array(
                        'step' => 'process_manual_custom_field_tokens_in_blocks_no_meta_key',
                        'settings' => $settings,
                    );
                }
                return $matches[0]; // Return original if no meta key
            }
            
            // Try to get the meta value
            $meta_value = '';
            
            // Build list of keys to try (in order of preference)
            $keys_to_try = array();
            
            // 1. Try the key as-is
            $keys_to_try[] = $actual_meta_key;
            
            // 2. If it starts with loop_post_meta_key_, strip that prefix
            if (str_starts_with($actual_meta_key, 'loop_post_meta_key_')) {
                $stripped = substr($actual_meta_key, strlen('loop_post_meta_key_'));
                $keys_to_try[] = $stripped;
                // Also try without leading underscore
                if (str_starts_with($stripped, '_')) {
                    $keys_to_try[] = substr($stripped, 1);
                }
            }
            
            // Try ACF first
            if (function_exists('get_field')) {
                foreach ($keys_to_try as $key) {
                    $acf_value = get_field($key, $post_id);
                    if ($acf_value !== false && $acf_value !== null && $acf_value !== '') {
                        // Handle ACF field objects - extract the value, not the field key
                        if (is_array($acf_value)) {
                            // If it's an ACF field array with 'value' key, use that
                            if (isset($acf_value['value'])) {
                                $meta_value = is_array($acf_value['value']) ? wp_json_encode($acf_value['value']) : (string) $acf_value['value'];
                            } else {
                                $meta_value = wp_json_encode($acf_value);
                            }
                        } else {
                            $meta_value = (string) $acf_value;
                        }
                        
                        // Don't use ACF field keys (they start with 'field_') - this means we got the wrong thing
                        if (str_starts_with($meta_value, 'field_')) {
                            $meta_value = '';
                            continue; // Try next key
                        }
                        
                        // If we have a valid value, use it
                        if (!empty($meta_value)) {
                            if ($daf_debug) {
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'process_manual_custom_field_tokens_acf_found',
                                    'original_key' => $actual_meta_key,
                                    'found_key' => $key,
                                    'meta_value' => is_string($meta_value) ? substr($meta_value, 0, 200) : (is_scalar($meta_value) ? $meta_value : gettype($meta_value)),
                                );
                            }
                            break;
                        }
                    }
                }
            }
            
            // Try regular post meta
            if (empty($meta_value)) {
                foreach ($keys_to_try as $key) {
                    $meta_value_raw = get_post_meta($post_id, $key, true);
                    if ($meta_value_raw !== false && $meta_value_raw !== null && $meta_value_raw !== '') {
                        $meta_value = is_array($meta_value_raw) ? wp_json_encode($meta_value_raw) : (string) $meta_value_raw;
                        
                        // Don't use ACF field keys (they start with 'field_') - this means we got the wrong thing
                        if (str_starts_with($meta_value, 'field_')) {
                            $meta_value = '';
                            continue; // Try next key
                        }
                        
                        // If we have a valid value, use it
                        if (!empty($meta_value)) {
                            if ($daf_debug) {
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'process_manual_custom_field_tokens_meta_found',
                                    'original_key' => $actual_meta_key,
                                    'found_key' => $key,
                                    'meta_value' => is_string($meta_value) ? substr($meta_value, 0, 200) : (is_scalar($meta_value) ? $meta_value : gettype($meta_value)),
                                );
                            }
                            break;
                        }
                    }
                }
            }
            
            
            // If we got a field key instead of a value, try to get the actual value using ACF
            if (!empty($meta_value) && str_starts_with($meta_value, 'field_') && function_exists('get_field')) {
                $field_key = $meta_value;
                $acf_value = get_field($field_key, $post_id);
                if ($acf_value !== false && $acf_value !== null && $acf_value !== '') {
                    $meta_value = is_array($acf_value) ? wp_json_encode($acf_value) : (string) $acf_value;
                    if ($daf_debug) {
                        $GLOBALS['daf_render_debug'][] = array(
                            'step' => 'process_manual_custom_field_tokens_acf_by_key',
                            'field_key' => $field_key,
                            'meta_value' => is_string($meta_value) ? substr($meta_value, 0, 200) : (is_scalar($meta_value) ? $meta_value : gettype($meta_value)),
                        );
                    }
                } else {
                    // If we can't get the value by field key, clear it (field is empty)
                    $meta_value = '';
                }
            }
            
            if ($daf_debug) {
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'process_manual_custom_field_tokens_in_blocks_resolved',
                    'actual_meta_key' => $actual_meta_key,
                    'meta_value' => is_string($meta_value) ? substr($meta_value, 0, 200) : (is_scalar($meta_value) ? $meta_value : gettype($meta_value)),
                    'post_id' => $post_id,
                );
            }
            
            // Apply before/after settings
            $before = $settings['before'] ?? '';
            $after = $settings['after'] ?? '';
            $resolved = $before . $meta_value . $after;
            
            // Return resolved value (don't escape - Divi will handle escaping in context)
            return $resolved;
        }, $content);
        
        return $content;
    }

    /**
     * Process loop_post_meta_key_manual_custom_field tokens by extracting the actual meta key
     * from settings and resolving the custom field value.
     */
    private static function process_manual_custom_field_tokens($content, $post_id, $loop_object, $daf_debug = false) {
        if (empty($content) || !$post_id) {
            return $content;
        }
        
        $post = $loop_object instanceof \WP_Post ? $loop_object : get_post($post_id);
        if (!$post) {
            return $content;
        }
        
        // Find all $variable(...)$ tokens
        $pattern = '/\$variable\((.*?)\)\$/s';
        $content = preg_replace_callback($pattern, function($matches) use ($post, $post_id, $daf_debug) {
            $json_str = $matches[1];
            $json = json_decode($json_str, true);
            
            if (!$json || !isset($json['value']['name'])) {
                return $matches[0]; // Return original if can't parse
            }
            
            $name = $json['value']['name'] ?? '';
            $type = $json['type'] ?? '';
            $settings = $json['value']['settings'] ?? [];
            
            // Only process loop_post_meta_key_manual_custom_field
            if ($name !== 'loop_post_meta_key_manual_custom_field' || $type !== 'content') {
                return $matches[0]; // Return original for other tokens
            }
            
            // Extract actual meta key from settings
            $actual_meta_key = $settings['select_loop_meta_key'] ?? '';
            if (empty($actual_meta_key)) {
                if ($daf_debug) {
                    $GLOBALS['daf_render_debug'][] = array(
                        'step' => 'process_manual_custom_field_tokens_no_meta_key',
                        'settings' => $settings,
                    );
                }
                return $matches[0]; // Return original if no meta key
            }
            
            // Try to get the meta value
            $meta_value = '';
            
            // Try ACF first
            if (function_exists('get_field')) {
                $acf_value = get_field($actual_meta_key, $post_id);
                if ($acf_value !== false && $acf_value !== null && $acf_value !== '') {
                    $meta_value = is_array($acf_value) ? wp_json_encode($acf_value) : (string) $acf_value;
                }
            }
            
            // Fallback to regular post meta
            if (empty($meta_value)) {
                $meta_value_raw = get_post_meta($post_id, $actual_meta_key, true);
                if ($meta_value_raw !== false && $meta_value_raw !== null && $meta_value_raw !== '') {
                    $meta_value = is_array($meta_value_raw) ? wp_json_encode($meta_value_raw) : (string) $meta_value_raw;
                }
            }
            
            if ($daf_debug) {
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'process_manual_custom_field_tokens_resolved',
                    'actual_meta_key' => $actual_meta_key,
                    'meta_value' => is_string($meta_value) ? substr($meta_value, 0, 200) : (is_scalar($meta_value) ? $meta_value : gettype($meta_value)),
                    'post_id' => $post_id,
                );
            }
            
            // Apply before/after settings
            $before = $settings['before'] ?? '';
            $after = $settings['after'] ?? '';
            $resolved = $before . $meta_value . $after;
            
            // Return resolved value (don't escape - Divi will handle escaping in context)
            return $resolved;
        }, $content);
        
        return $content;
    }

    /**
     * Recursively search $data (array/object/string) for $variable(...)$ patterns.
     */
    private static function findTemplateVariables($data, string $path, array &$found, array &$requests, $post = null, string $defaultQueryType = 'post_types'): void
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $childPath = $path . '[' . (is_int($key) ? $key : $key) . ']';
                self::findTemplateVariables($value, $childPath, $found, $requests, $post, $defaultQueryType);
            }
        } elseif (is_object($data)) {
            foreach (get_object_vars($data) as $key => $value) {
                $childPath = $path . '->' . $key;
                self::findTemplateVariables($value, $childPath, $found, $requests, $post, $defaultQueryType);
            }
        } elseif (is_string($data)) {
            self::pregMatchVariable($data, $path, $found, $requests, $post, $defaultQueryType);
        }
    }

    /**
     * Always try the 3-arg signature first: (string $name, string $query_type, WP_Post $post)
     * Fallback to 2-arg only if $post is unavailable.
     */
    private static function resolveLoopContent(string $name, string $queryType, $post, $settings, &$debug_log = null)
    {
        $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();
        
        if ($daf_debug && $debug_log !== null) {
            $debug_log[] = array(
                'step' => 'resolveLoopContent_start',
                'name' => $name,
                'queryType' => $queryType,
                'post_id' => ($post instanceof \WP_Post) ? $post->ID : (is_numeric($post) ? $post : 'null'),
                'settings' => $settings,
            );
        }
        
        // Normalise $post into a WP_Post (or null)
        if ($post && !($post instanceof \WP_Post)) {
            $post = get_post($post);
        }

        // Handle loop_position setting - get the post from LoopContext if specified
        if ( isset( $settings['loop_position'] ) && '' !== $settings['loop_position'] ) {
            $loopContext = LoopContext::get();
            if ( $loopContext ) {
                $loop_pos_0_based = max( 0, intval( $settings['loop_position'] ) - 1 );
                $loop_object = $loopContext->get_result_for_position( $loop_pos_0_based );
                if ( $loop_object instanceof \WP_Post ) {
                    $post = $loop_object;
                    if ($daf_debug && $debug_log !== null) {
                        $debug_log[] = array(
                            'step' => 'resolveLoopContent_loopPosition',
                            'loop_position_setting' => $settings['loop_position'],
                            'loop_pos_0_based' => $loop_pos_0_based,
                            'new_post_id' => $post->ID,
                        );
                    }
                }
            }
        }

        $post_id = ($post instanceof \WP_Post) ? $post->ID : null;

        // First, try DynamicContentUtils for comprehensive variable resolution (handles meta fields, etc.)
        $DynamicContentUtils = '\\ET\\Builder\\Packages\\Module\\Layout\\Components\\DynamicContent\\DynamicContentUtils';
        if (class_exists($DynamicContentUtils) && method_exists($DynamicContentUtils, 'get_processed_dynamic_content')) {
            try {
                $value_data = [
                    'name' => $name,
                    'settings' => $settings,
                    'post_id' => $post_id,
                ];
                
                if ($daf_debug && $debug_log !== null) {
                    $debug_log[] = array(
                        'step' => 'resolveLoopContent_DynamicContentUtils_attempt',
                        'value_data' => $value_data,
                        'post_id' => $post_id,
                        'queryType' => $queryType,
                        'post_type' => ($post instanceof \WP_Post) ? $post->post_type : 'null',
                    );
                }
                
                $result = $DynamicContentUtils::get_processed_dynamic_content(
                    $value_data,
                    $post_id,           // loop_id (post ID in loop context)
                    $queryType,         // loop_query_type
                    $post               // loop_object
                );
                
                if ($daf_debug && $debug_log !== null) {
                    $debug_log[] = array(
                        'step' => 'resolveLoopContent_DynamicContentUtils_result',
                        'result' => $result,
                        'result_type' => gettype($result),
                        'result_empty' => empty($result),
                        'result_length' => is_string($result) ? strlen($result) : 'N/A',
                    );
                }
                
                if (!empty($result)) {
                    return $result;
                }
            } catch (\Throwable $e) {
                if ($daf_debug && $debug_log !== null) {
                    $debug_log[] = array(
                        'step' => 'resolveLoopContent_DynamicContentUtils_error',
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    );
                }
                // Silent fail - let Divi handle the token
            }
        } else {
            if ($daf_debug && $debug_log !== null) {
                $debug_log[] = array(
                    'step' => 'resolveLoopContent_DynamicContentUtils_not_available',
                    'class_exists' => class_exists($DynamicContentUtils),
                    'method_exists' => class_exists($DynamicContentUtils) ? method_exists($DynamicContentUtils, 'get_processed_dynamic_content') : false,
                );
            }
        }

        // Fallback: Try LoopUtils for basic loop variables
        if ($post instanceof \WP_Post) {
            try {
                if ($daf_debug && $debug_log !== null) {
                    $debug_log[] = array(
                        'step' => 'resolveLoopContent_LoopUtils_attempt',
                        'name' => $name,
                        'queryType' => $queryType,
                        'post_id' => $post->ID,
                    );
                }
                
                $result = LoopUtils::get_loop_content_by_variable_name($name, $queryType, $post, $settings);
                
                if ($daf_debug && $debug_log !== null) {
                    $debug_log[] = array(
                        'step' => 'resolveLoopContent_LoopUtils_result',
                        'result' => $result,
                        'result_type' => gettype($result),
                        'result_empty' => empty($result),
                    );
                }
                
                if (!empty($result)) {
                    return $result;
                }
            } catch (\Throwable $e) {
                if ($daf_debug && $debug_log !== null) {
                    $debug_log[] = array(
                        'step' => 'resolveLoopContent_LoopUtils_error',
                        'error' => $e->getMessage(),
                    );
                }
                // Silent fail - let Divi handle the token
            }
        }

        if ($daf_debug && $debug_log !== null) {
            $debug_log[] = array(
                'step' => 'resolveLoopContent_return_empty',
                'name' => $name,
            );
        }

        return '';
    }

    private static function resolveVariablesInString(string $str, $post = null, string $defaultQueryType = 'post_types', &$debug_log = null): string {
        $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();
        
        return preg_replace_callback('/\$variable\((.*?)\)\$/s', function ($m) use ($post, $defaultQueryType, $daf_debug, &$debug_log) {
            $json = $m[1];
            $decoded = json_decode($json, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return $m[0]; // keep token for Divi to handle
            }

            $type      = $decoded['type'] ?? null;
            $name      = $decoded['value']['name'] ?? null;
            $settings  = $decoded['value']['settings'] ?? [];
            $queryType = $settings['query_type'] ?? $defaultQueryType;

            if (!$name) {
                return $m[0]; // keep token when malformed
            }

            $postValue = $post ?? ($GLOBALS['post'] ?? null);
            
            if ($daf_debug && $debug_log !== null) {
                $debug_log[] = array(
                    'step' => 'resolveVariablesInString_variable_found',
                    'type' => $type,
                    'name' => $name,
                    'queryType' => $queryType,
                    'post_id' => ($postValue instanceof \WP_Post) ? $postValue->ID : (is_numeric($postValue) ? $postValue : 'null'),
                    'full_token' => $m[0],
                );
            }
            
            // Handle different variable types
            switch ($type) {
                case 'content':
                    // Content tokens: text content like title, excerpt, etc.
                    // Note: We do NOT add before/after here as this function should only be used
                    // for cases where Divi's get_processed_dynamic_data won't process the content.
                    // If Divi will process it, let Divi handle before/after to avoid duplication.
                    $content = (string) self::resolveLoopContent((string)$name, (string)$queryType, $postValue, $settings, $debug_log);
                    // If resolution failed (empty string), keep the token for get_processed_dynamic_data to handle
                    // This is important for custom fields that might not be resolved here
                    $result = $content !== '' ? $content : $m[0];
                    
                    if ($daf_debug && $debug_log !== null) {
                        $debug_log[] = array(
                            'step' => 'resolveVariablesInString_content_result',
                            'name' => $name,
                            'resolved' => $content !== '',
                            'returned_token' => ($result === $m[0]),
                            'result_preview' => is_string($result) ? substr($result, 0, 100) : $result,
                        );
                    }
                    
                    return $result;
                    
                case 'src':
                    // Image source URLs
                    $content = (string) self::resolveLoopContent((string)$name, (string)$queryType, $postValue, $settings, $debug_log);
                    // If resolution failed, keep the token for get_processed_dynamic_data to handle
                    return $content !== '' ? $content : $m[0];
                    
                case 'url':
                    // Link URLs
                    $content = (string) self::resolveLoopContent((string)$name, (string)$queryType, $postValue, $settings, $debug_log);
                    // If resolution failed, keep the token for get_processed_dynamic_data to handle
                    return $content !== '' ? $content : $m[0];
                    
                case 'color':
                    // Color values - often CSS variables
                    if (is_string($name) && str_starts_with($name, '--')) {
                        return 'var(' . $name . ')';
                    }
                    if (is_string($name) && str_starts_with($name, 'gcid-')) {
                        return 'var(--' . $name . ')';
                    }
                    return $name ?? '';
                    
                default:
                    // For any other type, try to resolve it
                    $content = (string) self::resolveLoopContent((string)$name, (string)$queryType, $postValue, $settings, $debug_log);
                    if (!empty($content)) {
                        return $content;
                    }
                    // If we couldn't resolve it, keep the token for Divi to handle
                    return $m[0];
            }
        }, $str);
    }

    private static function resolveTemplateVariables(&$data, $post = null, string $defaultQueryType = 'post_types', &$debug_log = null): void
    {
        if (is_array($data)) {
            foreach ($data as &$v) {
                self::resolveTemplateVariables($v, $post, $defaultQueryType, $debug_log);
            }
            unset($v);
        } elseif (is_object($data)) {
            foreach ($data as &$v) {
                self::resolveTemplateVariables($v, $post, $defaultQueryType, $debug_log);
            }
            unset($v);
        } elseif (is_string($data)) {
            $data = self::resolveVariablesInString($data, $post, $defaultQueryType, $debug_log);
        }
    }

    /**
     * Extract $variable(...)$ occurrences from a string, LOG them,
     * and APPEND request rows into $requests:
     * ['name' => string, 'query_type' => string, 'post' => mixed]
     */
    private static function pregMatchVariable(string $str, string $path, array &$found, array &$requests, $post = null, string $defaultQueryType = 'post_types'): void
    {
        if (preg_match_all('/\$variable\((.*?)\)\$/s', $str, $matches)) {
            foreach ($matches[0] as $i => $full) {
                $json = $matches[1][$i]; // JSON inside the parentheses
                $found[] = ['match' => $full, 'json' => $json, 'path' => $path];

                // Parse inner JSON and log something useful
                $decoded = json_decode($json, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $name = $decoded['value']['name'] ?? null;
                    $queryType = $decoded['value']['settings']['query_type'] ?? $defaultQueryType;

                    if ($name) {
                        // Decide which $post to attach: passed-in wins, else global, else null
                        $postValue = $post ?? ($GLOBALS['post'] ?? null);

                        // Build the request row
                        $requests[] = [
                            'name'       => $name,
                            'query_type' => $queryType,
                            'post'       => $postValue,
                        ];
                    }
                } 
            }
        }
    }

    /**
     * Accepts: layout post ID, raw block HTML, or parsed block tree array.
     */

     private static function clean_loop_item_classes( $html, $post_id = 0 ) {
        if ( empty( $html ) || ! is_string( $html ) ) {
            return $html;
        }

        // Transform numbered Divi classes to unique per-post classes
        // This ensures each post has unique class names for CSS targeting
        // 
        // Pattern explanation:
        // - et_pb_ - literal prefix
        // - (?!df_ajax_filter) - negative lookahead to skip already-transformed classes
        // - ([a-z_]+) - module name (text, column, image, pricing_table, contact_form, etc.)
        // - _ - literal underscore before the index
        // - (\d+) - the module index (e.g., 0, 1, 2, 3...)
        // - lookahead ensures we match complete class names
        //
        // The negative lookahead (?!df_ajax_filter) ensures we don't match classes that 
        // have already been transformed (like et_pb_df_ajax_filter_text_3_p12651)
        
        // Handle _tb_body suffix (theme builder body classes)
        $html = preg_replace(
            '/et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)_tb_body/',
            'et_pb_df_ajax_filter_${1}_${2}_p' . $post_id . '_tb_body',
            $html
        );
        
        // Handle regular numbered classes
        // The negative lookahead (?!df_ajax_filter) prevents matching already-transformed classes
        // The ending lookahead ensures we match complete class names (not partial matches)
        $html = preg_replace(
            '/et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)(?=[\s"\'>])/',
            'et_pb_df_ajax_filter_${1}_${2}_p' . $post_id,
            $html
        );

        return $html;
    }

    private static function render_template_with_divi_css( $template, $post_id, $loop_id = '', $position = 0 ) {
        // Find LoopUtils class early for block processing
        $LoopUtilsClass = null;
        foreach ([
            '\\ET\\Builder\\Packages\\Module\\Options\\Loop\\LoopUtils',  // D5 path
            '\\ET\\Builder\\Packages\\Loop\\LoopUtils',
            '\\ET\\Builder\\Framework\\Loop\\LoopUtils'
        ] as $LU) {
            if ( class_exists($LU) ) {
                $LoopUtilsClass = $LU;
                break;
            }
        }

        $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();
        
        // Initialize global debug log if needed
        if ($daf_debug && !isset($GLOBALS['daf_render_debug'])) {
            $GLOBALS['daf_render_debug'] = array();
        }
        
        // Get the post object for loop variable resolution
        // First, try to get from LoopContext if available (set up in REST endpoint)
        $loop_context = LoopContext::get();
        $query_type = 'post_types';
        $query_item = null;
        
        if ($daf_debug) {
            $log_entry = array(
                'step' => 'render_template_with_divi_css_start',
                'post_id' => $post_id,
                'loop_id' => $loop_id,
                'position' => $position,
                'loop_context_available' => !empty($loop_context),
            );
            $GLOBALS['daf_render_debug'][] = $log_entry;
        }
        
        if ( $loop_context ) {
            // Use LoopContext to get the current loop object and query type
            $query_type = $loop_context->get_query_type();
            $query_item = $loop_context->get_result_for_position( $position );
            
            if ($daf_debug) {
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'render_template_with_divi_css_loopContext_used',
                    'query_type' => $query_type,
                    'query_item_type' => is_object($query_item) ? get_class($query_item) : gettype($query_item),
                    'query_item_id' => ($query_item instanceof \WP_Post) ? $query_item->ID : 'N/A',
                );
            }
        }
        
        // Fallback to determining from post_id if LoopContext not available
        if ( ! $query_item ) {
            $post_type = get_post_type($post_id);
            $query_type = ( $post_type === 'product' ) ? 'products' : 'post_types';
            $query_item = ( function_exists('wc_get_product') && $post_type === 'product' )
                ? ( wc_get_product($post_id) ?: get_post($post_id) )
                : get_post($post_id);
                
            if ($daf_debug) {
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'render_template_with_divi_css_fallback',
                    'post_type' => $post_type,
                    'query_type' => $query_type,
                    'query_item_type' => is_object($query_item) ? get_class($query_item) : gettype($query_item),
                );
            }
        }

        // 1) Normalize to raw block HTML, processing loop variables in blocks BEFORE serialization
        if ( is_numeric( $template ) ) {
            $p       = get_post( (int) $template );
            $content = $p && isset( $p->post_content ) ? (string) $p->post_content : '';
        } elseif ( is_array( $template ) ) {
            $blocks = ( isset($template['blockName']) ? [ $template ] : (array) $template );
            
            // Debug: Check for variable tokens before processing
            if ($daf_debug) {
                $blocks_json = wp_json_encode($blocks);
                $tokens_before = preg_match_all('/\$variable\((.*?)\)\$/s', $blocks_json, $matches_before);
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'before_process_loop_block_inner_blocks',
                    'blocks_count' => count($blocks),
                    'tokens_in_blocks' => $tokens_before,
                    'blocks_json_length' => strlen($blocks_json),
                );
            }
            
            // FIRST: Process loop_post_meta_key_manual_custom_field tokens in block structure
            // This must happen BEFORE process_loop_block_inner_blocks which removes them
            $post = $query_item instanceof \WP_Post ? $query_item : get_post($post_id);
            if ($post) {
                foreach ( $blocks as &$block ) {
                    $block = self::process_manual_custom_field_tokens_in_blocks($block, $post->ID, $post, $daf_debug);
                }
                unset($block);
            }
            
            // THEN: Process each block to replace loop variables in attributes BEFORE serialization
            // This is crucial - Divi's loop variables need to be resolved in the block attrs array
            if ( $LoopUtilsClass && method_exists($LoopUtilsClass, 'process_loop_block_inner_blocks') ) {
                foreach ( $blocks as &$block ) {
                    $block = $LoopUtilsClass::process_loop_block_inner_blocks( $block, $query_type, $query_item );
                }
                unset($block);
            }
            
            // Debug: Check for variable tokens after processing
            if ($daf_debug) {
                $blocks_json_after = wp_json_encode($blocks);
                $tokens_after = preg_match_all('/\$variable\((.*?)\)\$/s', $blocks_json_after, $matches_after);
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'after_process_loop_block_inner_blocks',
                    'tokens_in_blocks' => $tokens_after,
                    'tokens_removed' => $tokens_before - $tokens_after,
                );
            }
            
            $content = function_exists('wp_serialize_blocks') ? wp_serialize_blocks($blocks) : serialize_blocks($blocks);
            
            // Debug: Check for variable tokens in serialized content
            if ($daf_debug) {
                $tokens_in_content = preg_match_all('/\$variable\((.*?)\)\$/s', $content, $matches_content);
                $token_names = array();
                if ($tokens_in_content > 0) {
                    foreach ($matches_content[1] as $json_str) {
                        $json = json_decode($json_str, true);
                        if ($json) {
                            $token_names[] = $json['value']['name'] ?? 'unknown';
                        }
                    }
                }
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'after_serialize_blocks',
                    'tokens_in_content' => $tokens_in_content,
                    'token_names' => array_slice($token_names, 0, 10), // First 10
                );
            }
        } else {
            $content = (string) $template;
        }

        // 2) WP post context
        $prev_post   = $GLOBALS['post'] ?? null;
        $render_post = get_post( $post_id );
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentional override for loop rendering context
        if ( $render_post ) { $GLOBALS['post'] = $render_post; setup_postdata( $render_post ); }

        // 3) Build Dynamic Data class reference
        $DynClass = null;
        $dynCandidates = [
            '\\ET\\Builder\\Packages\\Module\\Layout\\Components\\DynamicData\\DynamicData', // D5 path
            '\\ET\\Builder\\Packages\\DynamicData\\DynamicData',                            // older guess
            '\\ET\\Builder\\Packages\\DynamicContent\\DynamicData',                         // fallback guess
        ];
        foreach ($dynCandidates as $cand) {
            if (class_exists($cand)) { $DynClass = $cand; break; }
        }

        // Re-use variables from block processing above (already defined: $query_type, $query_item)
        $loop_query_type = $query_type;
        $loop_object     = $query_item;

        $data_args = [
            'loop_id'         => (string) $loop_id,
            'loop_query_type' => (string) $loop_query_type,
            'loop_object'     => $loop_object,
        ];

        // 6) Manually process loop_post_meta_key_manual_custom_field tokens before get_processed_dynamic_data
        // These tokens need special handling because Divi's get_loop_content_by_variable_name doesn't handle them
        $removed_autop = false; if ( has_filter('the_content','wpautop') )      { remove_filter('the_content','wpautop');      $removed_autop = true; }
        $removed_textu = false; if ( has_filter('the_content','wptexturize') )  { remove_filter('the_content','wptexturize',10); $removed_textu = true; }

        // First, manually resolve loop_post_meta_key_manual_custom_field tokens
        $processed_content = self::process_manual_custom_field_tokens($content, $post_id, $loop_object, $daf_debug);
        
        // Then process dynamic data on serialized block content
        if ($DynClass && method_exists($DynClass, 'get_processed_dynamic_data')) {
            // Set flag to enable our dynamic data filter during loop template rendering.
            self::$in_loop_template_render = true;
            
            try {
                if ($daf_debug) {
                    $tokens_before = preg_match_all('/\$variable\((.*?)\)\$/s', $processed_content, $matches_before);
                    $GLOBALS['daf_render_debug'][] = array(
                        'step' => 'get_processed_dynamic_data_on_serialized_blocks',
                        'content_length' => strlen($processed_content),
                        'tokens_before' => $tokens_before,
                        'post_id' => $post_id,
                        'loop_query_type' => $loop_query_type,
                        'loop_object_type' => is_object($loop_object) ? get_class($loop_object) : gettype($loop_object),
                    );
                }
                
                // Process dynamic data on serialized block content
                $processed_content = $DynClass::get_processed_dynamic_data(
                    $processed_content,
                    (int) $post_id ?: null,  // post_id for general context
                    false,                    // serialize = false
                    (int) $post_id ?: null,  // loop_id = current post ID for loop variable resolution
                    $loop_query_type ?: null,
                    $loop_object ?: null
                );
                
                if ($daf_debug) {
                    $tokens_after = preg_match_all('/\$variable\((.*?)\)\$/s', $processed_content, $matches_after);
                    $GLOBALS['daf_render_debug'][] = array(
                        'step' => 'get_processed_dynamic_data_on_serialized_blocks_result',
                        'result_length' => strlen($processed_content),
                        'tokens_after' => $tokens_after,
                        'tokens_resolved' => $tokens_before - $tokens_after,
                    );
                }
            } finally {
                self::$in_loop_template_render = false;
            }
        }

                // Divi's get_processed_dynamic_data signature:
                // get_processed_dynamic_data($content, $post_id, $serialize, $loop_id, $loop_query_type, $loop_object)
                // The $loop_id parameter is actually the current post ID for loop context (not a string identifier).
                // Divi's LoopUtils uses it like: DynamicData::get_processed_dynamic_data($content, null, false, $current_post_id, $query_type, $query_item)
                $cb = function( $html ) use ( $DynClass, $post_id, $loop_query_type, $loop_object, $daf_debug ) {
                    $pre = $html;

                    // Set flag to enable our dynamic data filter during loop template rendering.
                    self::$in_loop_template_render = true;

                    try {
                        if ($DynClass && method_exists($DynClass, 'get_processed_dynamic_data')) {
                            if ($daf_debug) {
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'get_processed_dynamic_data_first_call',
                                    'html_length' => strlen($html),
                                    'html_preview' => substr($html, 0, 200),
                                    'post_id' => $post_id,
                                    'loop_query_type' => $loop_query_type,
                                    'loop_object_type' => is_object($loop_object) ? get_class($loop_object) : gettype($loop_object),
                                    'has_variable_tokens' => strpos($html, '$variable(') !== false,
                                );
                            }
                            
                            // Pass post_id as both 2nd param (post context) and 4th param (loop context)
                            $pre = $DynClass::get_processed_dynamic_data(
                                $html,
                                (int) $post_id ?: null,  // post_id for general context
                                false,                    // serialize = false (Divi uses false in loop context)
                                (int) $post_id ?: null,  // loop_id = current post ID for loop variable resolution
                                $loop_query_type ?: null,
                                $loop_object ?: null
                            );
                            
                            if ($daf_debug) {
                                // Extract remaining variable tokens after processing
                                $remaining_tokens = array();
                                if (preg_match_all('/\$variable\((.*?)\)\$/s', $pre, $token_matches)) {
                                    foreach ($token_matches[0] as $idx => $full_token) {
                                        $json = json_decode($token_matches[1][$idx], true);
                                        if ($json) {
                                            $remaining_tokens[] = array(
                                                'name' => $json['value']['name'] ?? 'unknown',
                                                'type' => $json['type'] ?? 'unknown',
                                                'token_preview' => substr($full_token, 0, 150),
                                            );
                                        }
                                    }
                                }
                                
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'get_processed_dynamic_data_first_result',
                                    'result_length' => strlen($pre),
                                    'result_preview' => substr($pre, 0, 200),
                                    'changed' => ($pre !== $html),
                                    'still_has_tokens' => strpos($pre, '$variable(') !== false,
                                    'remaining_tokens_count' => count($remaining_tokens),
                                    'remaining_tokens' => array_slice($remaining_tokens, 0, 10), // First 10 tokens
                                );
                            }
                        }
                        $out = do_blocks($pre);
                        
                        if ($daf_debug) {
                            $GLOBALS['daf_render_debug'][] = array(
                                'step' => 'do_blocks_result',
                                'result_length' => strlen($out),
                                'result_preview' => substr($out, 0, 200),
                            );
                        }
                        
                        if ($DynClass && method_exists($DynClass, 'get_processed_dynamic_data')) {
                            if ($daf_debug) {
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'get_processed_dynamic_data_second_call',
                                    'has_variable_tokens' => strpos($out, '$variable(') !== false,
                                );
                            }
                            
                            $out = $DynClass::get_processed_dynamic_data(
                                $out,
                                (int) $post_id ?: null,
                                false,
                                (int) $post_id ?: null,
                                $loop_query_type ?: null,
                                $loop_object ?: null
                            );
                            
                            if ($daf_debug) {
                                // Extract final remaining variable tokens
                                $final_tokens = array();
                                if (preg_match_all('/\$variable\((.*?)\)\$/s', $out, $token_matches)) {
                                    foreach ($token_matches[0] as $idx => $full_token) {
                                        $json = json_decode($token_matches[1][$idx], true);
                                        if ($json) {
                                            $final_tokens[] = array(
                                                'name' => $json['value']['name'] ?? 'unknown',
                                                'type' => $json['type'] ?? 'unknown',
                                                'token_preview' => substr($full_token, 0, 150),
                                            );
                                        }
                                    }
                                }
                                
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'get_processed_dynamic_data_second_result',
                                    'result_length' => strlen($out),
                                    'result_preview' => substr($out, 0, 200),
                                    'still_has_tokens' => strpos($out, '$variable(') !== false,
                                    'final_tokens_count' => count($final_tokens),
                                    'final_tokens' => array_slice($final_tokens, 0, 10), // First 10 tokens
                                );
                            }
                        }
                    } finally {
                        // Always reset flag, even if an exception occurs.
                        self::$in_loop_template_render = false;
                    }

                    return $out;
                };

        add_filter('et_builder_render_layout', $cb, 9);
        $rendered = apply_filters('et_builder_render_layout', $processed_content);
        remove_filter('et_builder_render_layout', $cb, 9);

        if ( $removed_autop ) { add_filter('the_content','wpautop'); }
        if ( $removed_textu ) { add_filter('the_content','wptexturize', 10); }

        /**
         * FIX: Preserve original class format to match initial page load
         * 
         * ISSUE: After AJAX filter, loop items were losing template classes and styling.
         * Classes were being renamed from et_pb_column_12_tb_body to et_pb_df_ajax_filter_column_12_p{post_id}_tb_body,
         * but initial page load keeps original format, causing mismatch.
         * 
         * SOLUTION: Don't rename HTML classes - preserve original format like et_pb_column_12_tb_body
         * This ensures AJAX responses match initial page load format, preserving background images and CSS styling.
         * 
         * NOTE: The class renaming (clean_loop_item_classes) was for the old system to prevent conflicts.
         * For the new loop builder, we keep the original classes to match initial page load behavior.
         * 
         * @since [Date] - Changed to preserve original class format instead of renaming
         */
        // Don't rename HTML classes for new loop builder - preserve original format to match initial page load
        // The class renaming was for the old system to prevent conflicts
        // For the new loop builder, we keep the original classes like et_pb_column_12_tb_body
        // Note: We're NOT calling clean_loop_item_classes() here to preserve original format
        
        $result = [
            'html' => $rendered,
            'styles' => ''
        ];
        
        $post_styles = Style::render('default', 'module');
        Style::reset();
        
        if (!empty($post_styles)) {
            // Clean up CSS selectors by removing Divi-specific body/page-container prefixes
            // This makes the CSS more portable and reusable
            $cleaned_css = str_replace('body.et-db #page-container #et-boc .et-l .et_pb_section ', '', $post_styles);
            $cleaned_css = str_replace('body.woocommerce.et-db #et-boc .et-l ', '', $cleaned_css);
            $cleaned_css = str_replace('body.et-db #page-container #et-boc .et-l ', '', $cleaned_css);
            $cleaned_css = str_replace('body #page-container .et_pb_section ', '', $cleaned_css);
            $cleaned_css = str_replace('.et-db #et-boc .et-l .et_pb_section ', '', $cleaned_css);
            $cleaned_css = str_replace('.et-db #et-boc .et-l ', '', $cleaned_css);
            
            // Transform CSS selectors to match the unique HTML classes
            // Pattern: .et_pb_{module}_{index} followed by common CSS selector chars
            // Negative lookahead (?!df_ajax_filter) prevents matching already-transformed selectors
            $temp_css = preg_replace('/\.et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)_tb_body/', '.et_pb_df_ajax_filter_${1}_${2}_p' . $post_id . '_tb_body', $cleaned_css);
            $temp_css = preg_replace('/\.et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)(?=[\s"\'.,:{>\[\]])/', '.et_pb_df_ajax_filter_${1}_${2}_p' . $post_id, $temp_css);
            
            $scoped_css = preg_replace('/\.et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)_tb_body/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}_${2}_p' . $post_id . '_tb_body', $post_styles);
            $scoped_css = preg_replace('/\.et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)(?=[\s"\'.,:{>\[\]])/', 'body.et-db #et-boc .et-l .et_pb_df_ajax_filter_${1}_${2}_p' . $post_id, $scoped_css);
            
            // Keep original CSS class names to match initial page load format
            $result['styles'] = trim($cleaned_css);
        }

        // 8) Restore post context
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring previous global state
        if ( $render_post ) { wp_reset_postdata(); $GLOBALS['post'] = $prev_post; }

        return $result;
    }

	private static $loops = [];            // list of detected loops (each: loop_id, query_type, post_type, query_args)
	private static $loop_index = [];       // loop_id => index in self::$loops
	private static $results_cache = [];    // loop_id => results array (cache per page render)

	public static function capture_loop_data( $loop_data, $attrs, $block ) {
		if ( is_admin() ) return $loop_data;
		if ( empty( $loop_data['loop_enabled'] ) || empty( $loop_data['query_args'] ) ) return $loop_data;

        $loop_id = null;
        if ( ! empty( $attrs['module']['advanced']['loop']['loop_pagination_id'] ) ) {
            $loop_id = (string) $attrs['module']['advanced']['loop']['loop_pagination_id'];
        } elseif ( ! empty( $attrs['module']['advanced']['loop']['desktop']['value']['loopId'] ) ) {
            $loop_id = (string) $attrs['module']['advanced']['loop']['desktop']['value']['loopId'];
        }

        $entry = [
            'loop_id'    => $loop_id,
            'query_type' => $loop_data['query_type'] ?? null,
            'post_type'  => $loop_data['post_type'] ?? null,
            'query_args' => $loop_data['query_args'],
        ];

        self::$loops[] = $entry;
        if ( $loop_id ) self::$loop_index[ $loop_id ] = count(self::$loops) - 1;

        // --- Store the per-item template block structure for this loop_id ---
        if ( $loop_id ) {
            $template = $block;
            // Remove the loop config from the template to keep it clean
            if ( isset( $template['attrs']['module']['advanced']['loop'] ) ) {
                unset( $template['attrs']['module']['advanced']['loop'] );
            }
            // Store in a transient for 1 hour
            set_transient( 'de_loop_item_template_' . $loop_id, wp_json_encode( $template ), HOUR_IN_SECONDS );
        }

        return $loop_data;
	}

	/**
	 * Update captured loop data after all Loop Extender modifications have been applied.
	 * This ensures the reset functionality uses the modified query args.
	 *
	 * @param array $loop_data The loop data containing query args (after modifications)
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function update_captured_loop_data( $loop_data, $attrs, $block ) {
		if ( is_admin() ) return $loop_data;
		if ( empty( $loop_data['loop_enabled'] ) || empty( $loop_data['query_args'] ) ) return $loop_data;

		$loop_id = null;
		if ( ! empty( $attrs['module']['advanced']['loop']['loop_pagination_id'] ) ) {
			$loop_id = (string) $attrs['module']['advanced']['loop']['loop_pagination_id'];
		} elseif ( ! empty( $attrs['module']['advanced']['loop']['desktop']['value']['loopId'] ) ) {
			$loop_id = (string) $attrs['module']['advanced']['loop']['desktop']['value']['loopId'];
		}

		if ( $loop_id && isset( self::$loop_index[ $loop_id ] ) ) {
			$index = self::$loop_index[ $loop_id ];
			if ( isset( self::$loops[ $index ] ) ) {
				self::$loops[ $index ]['query_args'] = $loop_data['query_args'];
			}
		}

		return $loop_data;
	}

	public static function print_hidden_payload() {
		if ( is_admin() || empty( self::$loops ) ) return;
		$json = wp_json_encode( self::$loops );
		if ( false === $json ) return;
		$encoded = esc_attr( base64_encode( $json ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Variable is already escaped above
		echo '<div id="de-divi-loop-meta" style="display:none" data-divi-loops="' . $encoded . '"></div>';
	}

	private static function get_loop_meta_by_id( string $loop_id ) {
		if ( isset( self::$loop_index[ $loop_id ] ) ) {
			return self::$loops[ self::$loop_index[ $loop_id ] ] ?? null;
		}
		foreach ( self::$loops as $meta ) {
			if ( ! empty( $meta['loop_id'] ) && $meta['loop_id'] === $loop_id ) return $meta;
		}
		return count(self::$loops) === 1 ? self::$loops[0] : null;
	}

	public static function wrap_loop_item( $output, $attrs, $block, $elements, $default_printed_style_attrs ) {
		if ( is_admin() || ! is_string( $output ) || $output === '' ) return $output;
		if ( ! isset( $attrs['__loop_iteration'] ) ) return $output; // only root repeated block

		$iteration = (int) $attrs['__loop_iteration'];

		// resolve loop_id (pagination id is the reliable one)
		static $current_loop_id = '';
		if ( ! empty( $attrs['module']['advanced']['loop']['loop_pagination_id'] ) ) {
			$current_loop_id = (string) $attrs['module']['advanced']['loop']['loop_pagination_id'];
		} elseif ( ! empty( $attrs['module']['advanced']['loop']['desktop']['value']['loopId'] ) ) {
			$current_loop_id = (string) $attrs['module']['advanced']['loop']['desktop']['value']['loopId'];
		}
		$loop_id = $current_loop_id;

		$post_id = 0; $term_id = 0; $user_id = 0;

		if ( $loop_id ) {
			$loop_meta = self::get_loop_meta_by_id( $loop_id );

			// cache results once per loop_id
			if ( $loop_meta && ! isset( self::$results_cache[ $loop_id ] ) ) {
				$existing_query = null;
				if (
					class_exists('\ET\Builder\Packages\Module\Options\Loop\LoopQueryRegistry') &&
					method_exists('\ET\Builder\Packages\Module\Options\Loop\LoopQueryRegistry', 'get_query_if_matches')
				) {
					$existing_query = \ET\Builder\Packages\Module\Options\Loop\LoopQueryRegistry::get_query_if_matches(
						$loop_id,
						$loop_meta['query_args'],
						$loop_meta['query_type']
					);
				}

				$results = [];
				if ( method_exists('\ET\Builder\Packages\Module\Options\Loop\LoopUtils', 'execute_query') ) {
					$res = \ET\Builder\Packages\Module\Options\Loop\LoopUtils::execute_query(
						$loop_meta['query_args'],
						$loop_meta['query_type'],
						$existing_query
					);
					$results = $res['results'] ?? [];
				}
				self::$results_cache[ $loop_id ] = $results;
			}

			$results = self::$results_cache[ $loop_id ] ?? [];
			if ( isset( $results[ $iteration ] ) ) {
				$obj = $results[ $iteration ];

				if ( is_object( $obj ) && $obj instanceof \WP_Post && isset( $obj->ID ) ) {
					$post_id = (int) $obj->ID;
				} elseif ( is_object( $obj ) && isset( $obj->term_id ) ) {
					$term_id = (int) $obj->term_id;
				} elseif ( is_object( $obj ) && $obj instanceof \WP_User ) {
					$user_id = (int) $obj->ID;
				} elseif ( is_array( $obj ) ) {
					if ( isset( $obj['ID'] ) )        $post_id = (int) $obj['ID'];
					elseif ( isset( $obj['term_id'] ) ) $term_id = (int) $obj['term_id'];
					elseif ( isset( $obj['user_id'] ) ) $user_id = (int) $obj['user_id'];
				}
			}
		}

		// last resort (may be the page ID—avoid if you can)
		if ( ! $post_id && function_exists( 'get_the_ID' ) ) $post_id = (int) get_the_ID();

		$attrs_html = sprintf(
            ' data-loop-id="%s" data-loop-index="%d" data-post-id="%d" data-term-id="%d" data-user-id="%d"',
            esc_attr( (string) $loop_id ),
            $iteration,
            $post_id,
            $term_id,
            $user_id
        );

        // Inject into the first tag (replace `<div ` with `<div …`)
        $output = preg_replace('/<div\b(?![^>]*data-loop-id)/i', '<div' . $attrs_html, $output, 1);

        return $output;
    }

    public static function register_rest() {
		register_rest_route('de-daf/v1', '/loop-items', [
            'methods'  => 'GET',
            'permission_callback' => '__return_true',
            'callback' => function (WP_REST_Request $req) {
                // Start output buffering to catch any PHP warnings/notices
                // that might otherwise break the JSON response
                ob_start();
                
                $start_time = microtime(true);
                $debug_log = array();
                $php_output = ''; // Will store any PHP output (warnings/notices)
                
                // Debug mode - requires admin privileges (checked in daf_is_debug_enabled)
                $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();

                $loop_id  = (string) $req['loop_id'];
                $base_b64 = (string) $req['base'];
                $per_page = max(1, min(200, (int) $req['per_page']));
                $filters_raw = (string) $req['filters'];
                $filters  = json_decode($filters_raw, true) ?: [];

                if ($daf_debug) {
                    $debug_log['1_request_params'] = array(
                        'loop_id' => $loop_id,
                        'per_page' => $per_page,
                        'filters_count' => count($filters),
                        'filters_raw' => substr($filters_raw, 0, 500),
                        'base_b64_present' => !empty($base_b64),
                    );
                }

                // 1) Base args from the Divi loop (or fallback)
                $args = [
                    'post_type'      => ['post'], // fallback, will be replaced by base
                    'post_status'    => 'publish',
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'posts_per_page' => $per_page,
                    'no_found_rows'  => true,
                ];
                
                $base_decoded = null;
                if ($base_b64) {
                    $decoded = base64_decode($base_b64, true);
                    if (is_string($decoded)) {
                        $json = json_decode($decoded, true);
                        if (is_array($json)) {
                            $base_decoded = $json;
                            $args = array_merge($args, $json);
                            $args['posts_per_page'] = $per_page; // enforce UI count
                            $args['no_found_rows']  = true;
                            $args['fields']         = 'ids';     // faster
                        }
                    }
                }
                
                if ($daf_debug) {
                    $debug_log['2_base_args'] = array(
                        'decoded_from_base64' => $base_decoded,
                        'merged_args' => $args,
                    );
                }

                // 2) Build tax / meta / keyword constraints
                $tax_query  = [];
                $meta_query = [];
                $s_keyword  = '';
                $filters_processed = [];

                foreach ($filters as $f) {
                    $name = sanitize_key($f['name'] ?? '');
                    $type = sanitize_key($f['type'] ?? '');
                    $val  = isset($f['val']) ? (string) $f['val'] : '';
                    
                    $filter_debug = array(
                        'name' => $name,
                        'type' => $type,
                        'val' => $val,
                        'action' => 'skipped',
                    );
                    
                    if (!$name || $val === '') {
                        $filter_debug['action'] = 'skipped - empty name or value';
                        $filters_processed[] = $filter_debug;
                        continue;
                    }

                    switch ($type) {
                        case 'taxonomy':
                        case 'select': // if you feed tax slugs via select
                        case 'radio':
                        case 'checkbox':
                            // support CSV of slugs
                            $terms = array_filter(array_map('sanitize_title', explode(',', $val)));
                            if ($terms) {
                                $tax_query[] = [
                                    'taxonomy' => $name,
                                    'field'    => 'slug',
                                    'terms'    => $terms,
                                    'operator' => 'IN',
                                ];
                                $filter_debug['action'] = 'added_tax_query';
                                $filter_debug['terms'] = $terms;
                            }
                            break;

                        case 'range':
                            // Expect "min;max". If product price: use _price. Otherwise treat as numeric meta for ACF key = $name
                            $bits = array_map('trim', explode(';', $val));
                            if (count($bits) === 2) {
                                $min = is_numeric($bits[0]) ? (float) $bits[0] : null;
                                $max = is_numeric($bits[1]) ? (float) $bits[1] : null;

                                // If this looks like a Woo price filter
                                if ($name === 'product_price' || $name === '_price') {
                                    $meta_query[] = [
                                        'key'     => '_price',
                                        'value'   => [$min ?? 0, $max ?? 999999999],
                                        'compare' => 'BETWEEN',
                                        'type'    => 'NUMERIC',
                                    ];
                                    // Ensure we're querying products
                                    if (empty($args['post_type'])) $args['post_type'] = ['product'];
                                    $filter_debug['action'] = 'added_price_meta_query';
                                } else {
                                    $meta_query[] = [
                                        'key'     => $name,
                                        'value'   => [$min ?? 0, $max ?? PHP_INT_MAX],
                                        'compare' => 'BETWEEN',
                                        'type'    => 'NUMERIC',
                                    ];
                                    $filter_debug['action'] = 'added_range_meta_query';
                                }
                                $filter_debug['min'] = $min;
                                $filter_debug['max'] = $max;
                            }
                            break;

                        case 'text':
                            // Option A (generic keyword search):
                            $s_keyword = $val;
                            $filter_debug['action'] = 'set_keyword_search';
                            // Option B (exact meta contains) — if you prefer:
                            // $meta_query[] = ['key' => $name, 'value' => $val, 'compare' => 'LIKE'];
                            break;

                        case 'meta':
                            // Check if this is an ACF checkbox field
                            // ACF checkbox fields store values as serialized arrays, so we need to use LIKE with quoted value
                            $is_acf_checkbox = false;
                            
                            // Try to get ACF field object to check if it's a checkbox
                            if (function_exists('acf_get_field')) {
                                $acf_field = acf_get_field($name);
                                if ($acf_field && isset($acf_field['type']) && $acf_field['type'] === 'checkbox') {
                                    $is_acf_checkbox = true;
                                }
                            }
                            
                            // Also check if field name suggests it might be an ACF field (common ACF field patterns)
                            // This is a fallback if acf_get_field doesn't work or field isn't registered
                            if (!$is_acf_checkbox && function_exists('get_field_object')) {
                                // Try to get field object - this works even if field isn't in field groups
                                $field_obj = get_field_object($name);
                                if ($field_obj && isset($field_obj['type']) && $field_obj['type'] === 'checkbox') {
                                    $is_acf_checkbox = true;
                                }
                            }
                            
                            if ($is_acf_checkbox) {
                                // ACF checkbox fields store values as serialized arrays
                                // The value appears in the serialized string as: "value"
                                // So we search for the quoted value using LIKE
                                
                                // Handle comma-separated values (multiple checkbox selections)
                                $values = array_filter(array_map('trim', explode(',', $val)));
                                
                                if (count($values) > 1) {
                                    // Multiple values: use OR relation to find posts that have ANY of these values
                                    $sub_query = ['relation' => 'OR'];
                                    foreach ($values as $single_val) {
                                        if ($single_val !== '') {
                                            $sub_query[] = [
                                                'key' => $name,
                                                'value' => '"' . $single_val . '"',
                                                'compare' => 'LIKE',
                                                'type' => 'CHAR',
                                            ];
                                        }
                                    }
                                    $meta_query[] = $sub_query;
                                    $filter_debug['action'] = 'added_acf_checkbox_meta_query_multi';
                                    $filter_debug['values'] = $values;
                                } else {
                                    // Single value
                                    $meta_query[] = [
                                        'key' => $name,
                                        'value' => '"' . $val . '"',
                                        'compare' => 'LIKE',
                                        'type' => 'CHAR',
                                    ];
                                    $filter_debug['action'] = 'added_acf_checkbox_meta_query';
                                }
                                $filter_debug['is_acf_checkbox'] = true;
                            } else {
                                // Generic meta equals for non-checkbox fields
                                $meta_query[] = ['key' => $name, 'value' => $val, 'compare' => '='];
                                $filter_debug['action'] = 'added_meta_equals_query';
                            }
                            break;
                            
                        default:
                            $filter_debug['action'] = 'unknown_type - no handler';
                            break;
                    }
                    
                    $filters_processed[] = $filter_debug;
                }

                if ($tax_query)  $args['tax_query']  = $tax_query;
                if ($meta_query) $args['meta_query'] = $meta_query;
                if ($s_keyword)  $args['s'] = $s_keyword;
                
                if ($daf_debug) {
                    $debug_log['3_filters_processing'] = array(
                        'filters_received' => count($filters),
                        'tax_queries_built' => count($tax_query),
                        'meta_queries_built' => count($meta_query),
                        'keyword_search' => $s_keyword ?: null,
                        'filters_detail' => $filters_processed,
                    );
                    $debug_log['4_final_query_args'] = $args;
                }

                // 3) Query + format
                $loop_id = (string) $req['loop_id'];
                $template_json = get_transient('de_loop_item_template_' . $loop_id);
                $template = $template_json ? json_decode($template_json, true) : null;
                
                if ($daf_debug) {
                    $debug_log['5_template'] = array(
                        'transient_key' => 'de_loop_item_template_' . $loop_id,
                        'template_found' => !empty($template),
                        'template_json_length' => $template_json ? strlen($template_json) : 0,
                    );
                }

                $count_args = $args;
                $count_args['no_found_rows'] = false;
                $count_args['fields'] = 'ids';
                $count_query = new WP_Query($count_args);
                $total_count = $count_query->found_posts;

                $q = new WP_Query($args);
                $ids = array_map('intval', (array) $q->posts);
                
                if ($daf_debug) {
                    $debug_log['6_query_results'] = array(
                        'total_found' => $total_count,
                        'ids_returned' => count($ids),
                        'post_ids' => array_slice($ids, 0, 20), // First 20 for brevity
                        'sql_query' => $q->request ?? 'N/A',
                    );
                }

                $response = [];
                $all_styles = [];

                $response['items'] = [];
                $render_errors = [];
                
                // Build query_results array from post IDs for LoopContext
                $query_results = array_map('get_post', $ids);
                $query_results = array_filter($query_results); // Remove any nulls
                $query_results = array_values($query_results); // Re-index array
                $query_type = 'post_types';
                $columns_per_row = 1; // Default, can be adjusted if needed
                
                $iteration = 0;
                foreach ($ids as $result_index => $pid) {
                    $item = [
                        'id'    => $pid,
                        'title' => get_the_title($pid),
                        'link'  => get_permalink($pid),
                    ];
                    if ($template) {
                        try {
                            // Make sure $pid is the correct product/post ID you want to render
                            $post = get_post($pid);
                            
                            if (!$post) {
                                $render_errors[] = array('post_id' => $pid, 'error' => 'Post not found');
                                $iteration++;
                                continue;
                            }
                            
                            // CRITICAL: Set up Divi 5 LoopContext before rendering
                            // This is required for dynamic content (loop variables) to resolve properly
                            // Signature: set_position_context(array $query_results, int $columns_per_row, int $loop_iteration, string $query_type)
                            if (class_exists('ET\Builder\Packages\Module\Options\Loop\LoopContext') &&
                                method_exists(LoopContext::class, 'set_position_context')) {
                                try {
                                    LoopContext::set_position_context(
                                        $query_results,
                                        $columns_per_row,
                                        $iteration,
                                        $query_type
                                    );
                                } catch (\Throwable $e) {
                                    // Log but don't fail - context might not be critical
                                    if ($daf_debug) {
                                        $render_errors[] = array('post_id' => $pid, 'context_error' => $e->getMessage());
                                    }
                                }
                            }

                            $found = [];
                            $requests = [];
                            self::findTemplateVariables($template, '$template', $found, $requests, $post, $query_type);
                            
                            // Debug: Log found variables for first item
                            if ($daf_debug && $iteration === 0) {
                                $variable_details = array();
                                foreach (array_slice($found, 0, 20) as $v) {
                                    $json = json_decode($v['json'] ?? '', true);
                                    $variable_details[] = array(
                                        'name' => $json['value']['name'] ?? 'unknown',
                                        'type' => $json['type'] ?? 'unknown',
                                        'path' => $v['path'] ?? 'unknown',
                                        'full_token' => substr($v['match'] ?? '', 0, 150),
                                    );
                                }
                                
                                $debug_log['10_first_item_variables'] = array(
                                    'post_id' => $pid,
                                    'post_title' => $post->post_title ?? 'N/A',
                                    'variables_found' => count($found),
                                    'variable_details' => $variable_details,
                                );
                            }

                            // Debug: Check for tokens in template before processing
                            if ($daf_debug && $iteration === 0) {
                                $template_json = wp_json_encode($template);
                                $tokens_in_template = preg_match_all('/\$variable\((.*?)\)\$/s', $template_json, $template_matches);
                                $template_token_names = array();
                                if ($tokens_in_template > 0) {
                                    foreach ($template_matches[1] as $json_str) {
                                        $json = json_decode($json_str, true);
                                        if ($json) {
                                            $template_token_names[] = $json['value']['name'] ?? 'unknown';
                                        }
                                    }
                                }
                                $debug_log['10_template_before_replace'] = array(
                                    'tokens_in_template' => $tokens_in_template,
                                    'token_names' => array_slice($template_token_names, 0, 20),
                                );
                            }
                            
                            // Use Divi's native variable replacement for block attributes
                            // This prepares the block structure for proper rendering
                            // We process manual custom fields FIRST, then let replace_loop_variables_in_attrs handle attributes
                            $resolved = $template;
                            if (class_exists('ET\Builder\Packages\Module\Options\Loop\LoopUtils') && 
                                method_exists(LoopUtils::class, 'replace_loop_variables_in_attrs')) {
                                try {
                                    // First, manually resolve loop_post_meta_key_manual_custom_field tokens in content areas
                                    // This preserves them so they don't get removed by replace_loop_variables_in_attrs
                                    $resolved = self::preserve_and_resolve_manual_custom_fields($resolved, $query_type, $post, $daf_debug);
                                    
                                    // Now let replace_loop_variables_in_attrs handle attributes (colors, image sources, etc.)
                                    $resolved = LoopUtils::replace_loop_variables_in_attrs($resolved, $query_type, $post);
                                    
                                    // Debug: Check for tokens after replace_loop_variables_in_attrs
                                    if ($daf_debug && $iteration === 0) {
                                        $resolved_json = wp_json_encode($resolved);
                                        $tokens_after_replace = preg_match_all('/\$variable\((.*?)\)\$/s', $resolved_json, $resolved_matches);
                                        $resolved_token_names = array();
                                        if ($tokens_after_replace > 0) {
                                            foreach ($resolved_matches[1] as $json_str) {
                                                $json = json_decode($json_str, true);
                                                if ($json) {
                                                    $resolved_token_names[] = $json['value']['name'] ?? 'unknown';
                                                }
                                            }
                                        }
                                        $debug_log['10_template_after_replace'] = array(
                                            'tokens_after_replace' => $tokens_after_replace,
                                            'tokens_removed' => $tokens_in_template - $tokens_after_replace,
                                            'remaining_token_names' => array_slice($resolved_token_names, 0, 20),
                                        );
                                    }
                                } catch (\Throwable $e) {
                                    // Log but don't fail
                                    if ($daf_debug) {
                                        $render_errors[] = array('post_id' => $pid, 'attrs_error' => $e->getMessage());
                                    }
                                }
                            }
                            
                            // NOTE: We do NOT call resolveTemplateVariables here because:
                            // 1. replace_loop_variables_in_attrs already handles variables in block attributes
                            // 2. Variables in content should be left as tokens for get_processed_dynamic_data to handle
                            // 3. Custom fields and other dynamic content need to be processed by get_processed_dynamic_data
                            //    which has access to the full LoopContext and can properly resolve all field types
                            
                            // Create debug log for variable resolution
                            $variable_debug_log = array();
                            
                            // Render with proper loop context
                            // Divi's get_processed_dynamic_data will handle ALL variable resolution including custom fields
                            $render_result = self::render_template_with_divi_css($resolved, $pid, $loop_id, $iteration);
                            $item['html'] = $render_result['html'];
                            
                            // Debug: Log HTML length and variable resolution for first item
                            if ($daf_debug && $iteration === 0) {
                                $debug_log['11_first_item_render'] = array(
                                    'html_length' => strlen($item['html'] ?? ''),
                                    'html_preview' => substr($item['html'] ?? '', 0, 500),
                                    'has_styles' => !empty($render_result['styles']),
                                    'styles_length' => strlen($render_result['styles'] ?? ''),
                                    'variable_resolution_debug' => $variable_debug_log,
                                );
                                
                                // Check for unresolved tokens in HTML
                                $unresolved_tokens = array();
                                if (preg_match_all('/\$variable\((.*?)\)\$/s', $item['html'], $token_matches)) {
                                    foreach ($token_matches[0] as $idx => $full_token) {
                                        $json = json_decode($token_matches[1][$idx], true);
                                        if ($json) {
                                            $unresolved_tokens[] = array(
                                                'full_token' => substr($full_token, 0, 100),
                                                'name' => $json['value']['name'] ?? 'unknown',
                                                'type' => $json['type'] ?? 'unknown',
                                            );
                                        }
                                    }
                                }
                                
                                if (!empty($unresolved_tokens)) {
                                    $debug_log['11_first_item_unresolved_tokens'] = $unresolved_tokens;
                                }
                            }
                            
                            if ( ! empty( $render_result['styles'] ) ) {
                                $all_styles[] = $render_result['styles'];
                            }
                            
                            $iteration++;
                        } catch (\Throwable $e) {
                            $render_errors[] = array('post_id' => $pid, 'error' => $e->getMessage(), 'trace' => $e->getTraceAsString());
                            $item['html'] = '<!-- Render error for post ' . $pid . ' -->';
                            $iteration++;
                        }
                    }
                    $response['items'][] = $item;
                }
                
                // Clear loop context after all items are rendered
                if (class_exists('ET\Builder\Packages\Module\Options\Loop\LoopContext') &&
                    method_exists(LoopContext::class, 'clear')) {
                    try {
                        LoopContext::clear();
                    } catch (\Throwable $e) {
                        // Ignore clear errors
                    }
                }

            
                $combined_styles = implode( ' ', $all_styles );

                $response['template'] = $template;
                $response['args']     = $args;
                $response['count']    = count($ids);
                $response['total_count'] = $total_count;
                $response['styles']   = trim($combined_styles);
                
                // Capture any PHP output (warnings/notices) from the buffer
                $php_output = ob_get_clean();
                
                // Add debug info to response if enabled
                if ($daf_debug) {
                    $debug_log['7_render_summary'] = array(
                        'items_rendered' => count($response['items']),
                        'styles_collected' => count($all_styles),
                        'render_errors' => $render_errors,
                    );
                    $debug_log['8_timing'] = array(
                        'total_time_ms' => round((microtime(true) - $start_time) * 1000, 2),
                    );
                    // Include any PHP warnings/notices in debug output
                    if (!empty($php_output)) {
                        $debug_log['9_php_output'] = array(
                            'length' => strlen($php_output),
                            'content' => substr($php_output, 0, 2000), // First 2000 chars
                            'warning' => 'PHP output detected - this was causing JSON parse errors',
                        );
                    }
                    // Include render debug log if available
                    if (isset($GLOBALS['daf_render_debug']) && is_array($GLOBALS['daf_render_debug'])) {
                        $debug_log['12_render_debug'] = $GLOBALS['daf_render_debug'];
                        // Clear for next request
                        unset($GLOBALS['daf_render_debug']);
                    }
                    $response['_debug'] = $debug_log;
                }

                return new WP_REST_Response([
                    'ids' => $ids,
                    'data' => $response,
                ]);
            },
        ]);
	}


}

DE_Divi_Loop_Meta::init();
