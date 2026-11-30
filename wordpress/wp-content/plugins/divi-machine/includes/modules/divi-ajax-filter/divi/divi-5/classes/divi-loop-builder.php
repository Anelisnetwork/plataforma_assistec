<?php
// Exit if accessed directly.

use ET\Builder\Packages\Module\Options\Loop\LoopUtils;
use ET\Builder\Packages\Module\Options\Loop\LoopContext;
use ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\FrontEnd\Module\ScriptData;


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
     * Nesting depth for do_blocks() while rendering an Ajax Filter loop item template.
     * Used by loop-aware modules (e.g. D5 Thumbnail) to avoid wp_reset_postdata() breaking context.
     *
     * @var int
     */
    private static $loop_item_do_blocks_depth = 0;

    /**
     * Whether we are inside do_blocks() for an Ajax Filter loop item template render.
     *
     * @return bool
     */
    public static function is_inside_loop_item_block_render() {
        return self::$loop_item_do_blocks_depth > 0;
    }

    /**
     * Whether loop item template processing is active (dynamic data scope + block render pipeline).
     *
     * @return bool
     */
    public static function is_rendering_loop_item_template() {
        return self::$in_loop_template_render;
    }

    /**
     * Format an array value for display.
     * Converts arrays to comma-separated strings instead of JSON.
     * Handles nested arrays and special ACF field types.
     *
     * @param mixed $value The value to format.
     * @param string $separator The separator to use when joining array values (default: ", ").
     * @return string The formatted string value.
     */
    private static function format_array_for_display( $value, $separator = ', ' ) {
        if ( ! is_array( $value ) ) {
            return (string) $value;
        }
        
        // If array is empty, return empty string
        if ( empty( $value ) ) {
            return '';
        }
        
        // Handle associative arrays (like ACF field objects)
        // Check if this is an ACF field object with 'value' key
        if ( isset( $value['value'] ) ) {
            return self::format_array_for_display( $value['value'], $separator );
        }
        
        // Handle arrays of objects (like ACF post object fields)
        $formatted_values = array();
        foreach ( $value as $item ) {
            if ( is_array( $item ) ) {
                // Nested array - check for common keys
                if ( isset( $item['label'] ) ) {
                    $formatted_values[] = (string) $item['label'];
                } elseif ( isset( $item['name'] ) ) {
                    $formatted_values[] = (string) $item['name'];
                } elseif ( isset( $item['title'] ) ) {
                    $formatted_values[] = (string) $item['title'];
                } elseif ( isset( $item['post_title'] ) ) {
                    $formatted_values[] = (string) $item['post_title'];
                } else {
                    // Fall back to first scalar value in the array
                    foreach ( $item as $v ) {
                        if ( is_scalar( $v ) ) {
                            $formatted_values[] = (string) $v;
                            break;
                        }
                    }
                }
            } elseif ( is_object( $item ) ) {
                // Handle WP objects
                if ( $item instanceof \WP_Post ) {
                    $formatted_values[] = $item->post_title;
                } elseif ( $item instanceof \WP_Term ) {
                    $formatted_values[] = $item->name;
                } elseif ( $item instanceof \WP_User ) {
                    $formatted_values[] = $item->display_name;
                } elseif ( method_exists( $item, '__toString' ) ) {
                    $formatted_values[] = (string) $item;
                }
            } elseif ( is_scalar( $item ) ) {
                $formatted_values[] = (string) $item;
            }
        }
        
        return implode( $separator, $formatted_values );
    }

    /**
     * Apply Divi date formatting when dynamic date settings are present.
     *
     * ACF date fields often store values as YYYYMMDD. Normalize these values to
     * YYYY-MM-DD first, otherwise ModuleUtils::format_date() treats them as Unix timestamps.
     *
     * @param mixed $value Raw dynamic value.
     * @param array $settings Dynamic token settings.
     * @return mixed
     */
    private static function maybe_format_dynamic_date_value( $value, $settings ) {
        if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
            return $value;
        }

        if ( ! is_array( $settings ) ) {
            return $value;
        }

        if ( ! isset( $settings['date_format'] ) && ! isset( $settings['custom_date_format'] ) ) {
            return $value;
        }

        if (
            ! class_exists( '\ET\Builder\Packages\ModuleUtils\ModuleUtils' ) ||
            ! method_exists( '\ET\Builder\Packages\ModuleUtils\ModuleUtils', 'format_date' )
        ) {
            return $value;
        }

        $raw = trim( (string) $value );
        if ( '' === $raw ) {
            return $value;
        }

        $format_input = $raw;
        if ( preg_match( '/^\d{8}$/', $raw ) ) {
            $year  = (int) substr( $raw, 0, 4 );
            $month = (int) substr( $raw, 4, 2 );
            $day   = (int) substr( $raw, 6, 2 );

            if ( checkdate( $month, $day, $year ) ) {
                $format_input = sprintf( '%04d-%02d-%02d', $year, $month, $day );
            }
        }

        // Divi often keeps date_format on custom-field tokens. ModuleUtils::format_date() treats
        // plain numbers as Unix seconds; small integers (e.g. ACF "number of days" = 24) become
        // January 1970. Skip timestamp formatting unless the number is large enough to be a real
        // epoch time, or we normalized YYYYMMDD above (then $format_input !== $raw).
        if ( $format_input === $raw && preg_match( '/^-?\d+(\.\d+)?$/', $raw ) && ! preg_match( '/^\d{8}$/', $raw ) ) {
            $as_float = (float) $raw;
            if ( abs( $as_float ) < ( 365 * DAY_IN_SECONDS ) ) { // Below ~Jan 1 1971 as Unix time; not a real post date.
                return $value;
            }
        }

        $formatted = \ET\Builder\Packages\ModuleUtils\ModuleUtils::format_date( $format_input, $settings );
        return '' !== trim( (string) $formatted ) ? $formatted : $value;
    }

    /**
     * Resolve loop meta type from dynamic content variable name/settings.
     *
     * @param string $name Dynamic variable name.
     * @param array  $settings Dynamic variable settings.
     * @return string One of: post, term, user, or empty string.
     */
    private static function get_loop_meta_type( $name, $settings ) {
        $selected_loop_meta_key = is_array( $settings ) ? (string) ( $settings['select_loop_meta_key'] ?? '' ) : '';

        if ( str_starts_with( $name, 'loop_post_meta_key_' ) || str_starts_with( $selected_loop_meta_key, 'loop_post_meta_key_' ) ) {
            return 'post';
        }
        if ( str_starts_with( $name, 'loop_term_meta_key_' ) || str_starts_with( $selected_loop_meta_key, 'loop_term_meta_key_' ) ) {
            return 'term';
        }
        if ( str_starts_with( $name, 'loop_user_meta_key_' ) || str_starts_with( $selected_loop_meta_key, 'loop_user_meta_key_' ) ) {
            return 'user';
        }

        return '';
    }

    /**
     * Resolve actual loop meta key from dynamic content variable name/settings.
     *
     * Mirrors Divi's loop meta option behavior:
     * - selected option stores a prefixed value (loop_post_meta_key_<key>)
     * - manual custom field stores real key in loop_meta_key
     *
     * @param string $name Dynamic variable name.
     * @param array  $settings Dynamic variable settings.
     * @return string Resolved meta key, or original name when no mapping exists.
     */
    private static function get_loop_meta_key( $name, $settings ) {
        $selected_loop_meta_key = is_array( $settings ) ? (string) ( $settings['select_loop_meta_key'] ?? '' ) : '';
        $loop_meta_key          = is_array( $settings ) ? (string) ( $settings['loop_meta_key'] ?? '' ) : '';
        $meta_type              = self::get_loop_meta_type( $name, $settings );

        $is_manual_selection = '' !== $selected_loop_meta_key && str_ends_with( $selected_loop_meta_key, '_manual_custom_field_value' );
        $is_manual_name      = str_starts_with( $name, 'loop_post_meta_key_manual_custom_field' )
            || str_starts_with( $name, 'loop_term_meta_key_manual_custom_field' )
            || str_starts_with( $name, 'loop_user_meta_key_manual_custom_field' );

        // For manual custom field selections, the real key is stored in loop_meta_key.
        if ( ( $is_manual_selection || $is_manual_name ) && '' !== $loop_meta_key ) {
            return $loop_meta_key;
        }

        // Prefer explicit selected_loop_meta_key value when available.
        if ( str_starts_with( $selected_loop_meta_key, 'loop_post_meta_key_' ) ) {
            return str_replace( 'loop_post_meta_key_', '', $selected_loop_meta_key );
        }
        if ( str_starts_with( $selected_loop_meta_key, 'loop_term_meta_key_' ) ) {
            return str_replace( 'loop_term_meta_key_', '', $selected_loop_meta_key );
        }
        if ( str_starts_with( $selected_loop_meta_key, 'loop_user_meta_key_' ) ) {
            return str_replace( 'loop_user_meta_key_', '', $selected_loop_meta_key );
        }

        // Fallback to name-based extraction for persisted loop variable names.
        if ( str_starts_with( $name, 'loop_post_meta_key_' ) ) {
            return str_replace( 'loop_post_meta_key_', '', $name );
        }
        if ( str_starts_with( $name, 'loop_term_meta_key_' ) ) {
            return str_replace( 'loop_term_meta_key_', '', $name );
        }
        if ( str_starts_with( $name, 'loop_user_meta_key_' ) ) {
            return str_replace( 'loop_user_meta_key_', '', $name );
        }

        // user meta fallback in Divi: missing selection can still point to manual loop_meta_key.
        if ( 'user' === $meta_type && '' === $selected_loop_meta_key && '' !== $loop_meta_key ) {
            return $loop_meta_key;
        }

        return $name;
    }

    /**
     * Determine whether a dynamic value is effectively empty.
     *
     * Handles values that look non-empty to PHP (e.g. "&nbsp;" or HTML wrappers)
     * but render as blank output in loop templates.
     *
     * @param mixed $value Dynamic resolved value.
     * @return bool
     */
    private static function is_effectively_empty_dynamic_value( $value ) {
        if ( null === $value || false === $value ) {
            return true;
        }

        if ( is_array( $value ) ) {
            return empty( $value );
        }

        if ( is_object( $value ) ) {
            return false;
        }

        $normalized = html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' );
        $normalized = wp_strip_all_tags( $normalized );
        $normalized = str_replace( "\xc2\xa0", ' ', $normalized );
        $normalized = preg_replace( '/\s+/u', ' ', $normalized );
        $normalized = trim( (string) $normalized );

        return '' === $normalized;
    }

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
            
            // Resolve current loop item first from explicit args.
            // LoopContext position 0 can point to the first item, which causes wrong
            // product checks for subsequent items in AJAX-rendered loops.
            if (isset($args['loop_object']) && $args['loop_object'] instanceof \WP_Post) {
                $post = $args['loop_object'];
                $post_id = $post->ID;
            } elseif (isset($args['post_id']) && $args['post_id']) {
                $post_id = (int) $args['post_id'];
                $post = get_post($post_id);
            } elseif (isset($GLOBALS['post']) && $GLOBALS['post'] instanceof \WP_Post) {
                $post = $GLOBALS['post'];
                $post_id = $post->ID;
            }

            // Fallback: derive from LoopContext using the current loop position when available.
            if (!$post_id) {
                $loop_context = LoopContext::get();
                if ($loop_context) {
                    $loop_position = isset($settings['loop_position']) ? (int) $settings['loop_position'] : 0;
                    $loop_object = $loop_context->get_result_for_position($loop_position);
                    if ($loop_object instanceof \WP_Post) {
                        $post = $loop_object;
                        $post_id = $post->ID;
                    }
                }
            }

            // Prevent false sale values during AJAX loop rendering.
            // Divi can resolve loop_product_price_sale as a formatted zero when no sale exists.
            if (
                'content' === $type &&
                'loop_product_price_sale' === $name &&
                $post_id &&
                function_exists('wc_get_product')
            ) {
                $product = wc_get_product($post_id);
                if ($product && method_exists($product, 'is_on_sale') && !$product->is_on_sale()) {
                    return '';
                }
            }

            // Keep Loop Builder date variables consistent with initial render formatting.
            // During AJAX updates, Divi can resolve loop_post_date with default site format.
            // Re-apply Divi's date formatter using the variable settings from the token.
            if (
                'content' === $type &&
                $post_id &&
                in_array($name, array('loop_post_date', 'loop_post_modified_date'), true) &&
                class_exists('\ET\Builder\Packages\ModuleUtils\ModuleUtils') &&
                method_exists('\ET\Builder\Packages\ModuleUtils\ModuleUtils', 'format_date')
            ) {
                $timestamp = ('loop_post_modified_date' === $name)
                    ? get_post_timestamp($post_id, 'modified')
                    : get_post_timestamp($post_id);

                if ($timestamp) {
                    $resolved_value = \ET\Builder\Packages\ModuleUtils\ModuleUtils::format_date($timestamp, $settings);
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
                    'resolved_value_effectively_empty' => self::is_effectively_empty_dynamic_value( $resolved_value ),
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
            if ( self::is_effectively_empty_dynamic_value( $resolved_value ) && $post_id && $post && !empty($name)) {
                $standard_loop_vars = array('loop_post_title', 'loop_post_excerpt', 'loop_post_date', 'loop_post_modified_date', 'loop_post_author', 'loop_post_author_bio', 'loop_post_link', 'loop_post_thumbnail', 'loop_post_featured_image', 'loop_post_terms', 'loop_post_comment_count');
                $is_custom_field = !in_array($name, $standard_loop_vars) && !str_starts_with($name, 'loop_product_') && !str_starts_with($name, 'loop_term_') && !str_starts_with($name, 'loop_user_') && !str_starts_with($name, 'gcid-') && !str_starts_with($name, '--');
                $is_manual_loop_meta_name = str_starts_with( $name, 'loop_post_meta_key_manual_custom_field' )
                    || str_starts_with( $name, 'loop_term_meta_key_manual_custom_field' )
                    || str_starts_with( $name, 'loop_user_meta_key_manual_custom_field' );
                
                // Resolve loop meta variable names/settings to the real meta key.
                $actual_meta_key = self::get_loop_meta_key( $name, $settings );
                $loop_meta_type  = self::get_loop_meta_type( $name, $settings );
                if ( $daf_debug && $actual_meta_key !== $name ) {
                    $GLOBALS['daf_render_debug'][] = array(
                        'step' => 'filter_dynamic_data_resolved_value_extracted_meta_key',
                        'original_name' => $name,
                        'actual_meta_key' => $actual_meta_key,
                        'loop_meta_type' => $loop_meta_type,
                        'loop_meta_key_setting' => $settings['loop_meta_key'] ?? '',
                        'select_loop_meta_key' => $settings['select_loop_meta_key'] ?? '',
                        'settings' => $settings,
                    );
                }
                
                if ( $is_custom_field || $is_manual_loop_meta_name ) {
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
                            $resolved_value = is_array($acf_value) ? self::format_array_for_display($acf_value) : (string) $acf_value;
                            $resolved_value = self::maybe_format_dynamic_date_value( $resolved_value, $settings );
                        }
                    }
                    
                    // If still empty, try regular meta with resolved key (post/term/user aware)
                    if ( self::is_effectively_empty_dynamic_value( $resolved_value ) ) {
                        if ( 'term' === $loop_meta_type && isset( $args['loop_object'] ) && $args['loop_object'] instanceof \WP_Term ) {
                            $meta_value = get_term_meta( (int) $args['loop_object']->term_id, $actual_meta_key, true );
                        } elseif ( 'user' === $loop_meta_type && isset( $args['loop_object'] ) && $args['loop_object'] instanceof \WP_User ) {
                            $meta_value = get_user_meta( (int) $args['loop_object']->ID, $actual_meta_key, true );
                        } else {
                            $meta_value = get_post_meta($post_id, $actual_meta_key, true);
                        }
                        if ($meta_value !== false && $meta_value !== null && $meta_value !== '') {
                            if ($daf_debug) {
                                $GLOBALS['daf_render_debug'][] = array(
                                    'step' => 'filter_dynamic_data_resolved_value_meta_fallback',
                                    'name' => $name,
                                    'actual_meta_key' => $actual_meta_key,
                                    'meta_value' => is_string($meta_value) ? substr($meta_value, 0, 200) : (is_scalar($meta_value) ? $meta_value : gettype($meta_value)),
                                );
                            }
                            $resolved_value = is_array($meta_value) ? self::format_array_for_display($meta_value) : (string) $meta_value;
                            $resolved_value = self::maybe_format_dynamic_date_value( $resolved_value, $settings );
                        }
                    }
                    
                    if ($daf_debug && self::is_effectively_empty_dynamic_value( $resolved_value )) {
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
        if ( 'content' === $type && self::is_effectively_empty_dynamic_value( $resolved_value ) && $post_id && $post ) {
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
                        $resolved_value = is_array($acf_value) ? self::format_array_for_display($acf_value) : (string) $acf_value;
                        $resolved_value = self::maybe_format_dynamic_date_value( $resolved_value, $settings );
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
                        $resolved_value = is_array($meta_value) ? self::format_array_for_display($meta_value) : (string) $meta_value;
                        $resolved_value = self::maybe_format_dynamic_date_value( $resolved_value, $settings );
                    }
                }
            }
        }

        return $resolved_value;
    }

    /**
     * Preserve and resolve loop meta tokens before replace_loop_variables_in_attrs runs.
     * This prevents loop_*_meta_key_* values from being stripped during attr preprocessing.
     */
    private static function preserve_and_resolve_manual_custom_fields($template, $query_type, $post, $daf_debug = false) {
        if (!is_array($template)) {
            return $template;
        }
        
        $post_id = ($post instanceof \WP_Post) ? $post->ID : null;
        if (!$post_id || !$post) {
            return $template;
        }
        
        // Process loop meta tokens in the template structure so replace_loop_variables_in_attrs
        // doesn't wipe unresolved meta tokens.
        return self::process_manual_custom_field_tokens_in_blocks($template, $post_id, $post, $daf_debug);
    }

    /**
     * Process loop meta tokens in block structure recursively.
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
     * Process loop meta tokens in array/string values recursively.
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
     * Process loop meta tokens in a string.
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
            
            // Process content tokens for any loop meta variable.
            $is_loop_meta_name = str_starts_with($name, 'loop_post_meta_key_')
                || str_starts_with($name, 'loop_term_meta_key_')
                || str_starts_with($name, 'loop_user_meta_key_');
            if ($type !== 'content' || !$is_loop_meta_name) {
                return $matches[0]; // Return original for other tokens
            }
            
            // Resolve actual meta key (manual + standard) from token/settings.
            $actual_meta_key = self::get_loop_meta_key( $name, $settings );
            $loop_meta_type  = self::get_loop_meta_type( $name, $settings );
            if (empty($actual_meta_key)) {
                if ($daf_debug) {
                    $GLOBALS['daf_render_debug'][] = array(
                        'step' => 'process_manual_custom_field_tokens_in_blocks_no_meta_key',
                        'name' => $name,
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
            
            // 2. If it starts with loop_*_meta_key_, strip known prefixes
            if (str_starts_with($actual_meta_key, 'loop_post_meta_key_')) {
                $stripped = substr($actual_meta_key, strlen('loop_post_meta_key_'));
                $keys_to_try[] = $stripped;
                // Also try without leading underscore
                if (str_starts_with($stripped, '_')) {
                    $keys_to_try[] = substr($stripped, 1);
                }
            }
            if (str_starts_with($actual_meta_key, 'loop_term_meta_key_')) {
                $stripped = substr($actual_meta_key, strlen('loop_term_meta_key_'));
                $keys_to_try[] = $stripped;
                if (str_starts_with($stripped, '_')) {
                    $keys_to_try[] = substr($stripped, 1);
                }
            }
            if (str_starts_with($actual_meta_key, 'loop_user_meta_key_')) {
                $stripped = substr($actual_meta_key, strlen('loop_user_meta_key_'));
                $keys_to_try[] = $stripped;
                if (str_starts_with($stripped, '_')) {
                    $keys_to_try[] = substr($stripped, 1);
                }
            }
            
            // Try ACF first (post meta only).
            if ($loop_meta_type !== 'term' && $loop_meta_type !== 'user' && function_exists('get_field')) {
                foreach ($keys_to_try as $key) {
                    $acf_value = get_field($key, $post_id);
                    if ($acf_value !== false && $acf_value !== null && $acf_value !== '') {
                        // Handle ACF field objects - extract the value, not the field key
                        if (is_array($acf_value)) {
                            // If it's an ACF field array with 'value' key, use that
                            if (isset($acf_value['value'])) {
                                $meta_value = is_array($acf_value['value']) ? self::format_array_for_display($acf_value['value']) : (string) $acf_value['value'];
                            } else {
                                $meta_value = self::format_array_for_display($acf_value);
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
            
            // Try regular meta by type.
            if (empty($meta_value)) {
                foreach ($keys_to_try as $key) {
                    if ( 'term' === $loop_meta_type && $post instanceof \WP_Term ) {
                        $meta_value_raw = get_term_meta( (int) $post->term_id, $key, true );
                    } elseif ( 'user' === $loop_meta_type && $post instanceof \WP_User ) {
                        $meta_value_raw = get_user_meta( (int) $post->ID, $key, true );
                    } else {
                        $meta_value_raw = get_post_meta($post_id, $key, true);
                    }
                    if ($meta_value_raw !== false && $meta_value_raw !== null && $meta_value_raw !== '') {
                        $meta_value = is_array($meta_value_raw) ? self::format_array_for_display($meta_value_raw) : (string) $meta_value_raw;
                        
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
                                    'name' => $name,
                                    'meta_type' => $loop_meta_type,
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
                    $meta_value = is_array($acf_value) ? self::format_array_for_display($acf_value) : (string) $acf_value;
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

            $meta_value = self::maybe_format_dynamic_date_value( $meta_value, $settings );
            
            if ($daf_debug) {
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'process_manual_custom_field_tokens_in_blocks_resolved',
                    'name' => $name,
                    'meta_type' => $loop_meta_type,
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
     * Process loop meta tokens in serialized content before DynamicData handling.
     */
    private static function process_manual_custom_field_tokens($content, $post_id, $loop_object, $daf_debug = false) {
        if (empty($content) || !$post_id) {
            return $content;
        }
        
        $post = $loop_object instanceof \WP_Post ? $loop_object : get_post($post_id);
        if (!$post) {
            return $content;
        }

        return self::process_manual_custom_field_tokens_in_string( $content, $post_id, $post, $daf_debug );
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
     * Transform a single class name to match unique per-post classes.
     * 
     * @param string $class_name The original class name (e.g., 'et_pb_text_0')
     * @param int    $post_id    The post ID to append
     * @return string The transformed class name (e.g., 'et_pb_df_ajax_filter_text_0_p123')
     */
    private static function transform_class_name( $class_name, $post_id ) {
        if ( empty( $class_name ) || ! is_string( $class_name ) ) {
            return $class_name;
        }

        // CRITICAL: Handle column classes first - these are structural and must be transformed
        if ( preg_match( '/^et_pb_column_(?!df_ajax_filter)(\d+)$/', $class_name, $matches ) ) {
            return 'et_pb_df_ajax_filter_column_' . $matches[1] . '_p' . $post_id;
        } elseif ( preg_match( '/^et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)_tb_body$/', $class_name, $matches ) ) {
            // Handle _tb_body suffix (exclude column classes)
            return 'et_pb_df_ajax_filter_' . $matches[1] . '_' . $matches[2] . '_p' . $post_id . '_tb_body';
        } elseif ( preg_match( '/^et_pb_(?!df_ajax_filter)(?!column_)([a-z_]+)_(\d+)$/', $class_name, $matches ) ) {
            // Handle regular numbered classes (exclude column classes)
            return 'et_pb_df_ajax_filter_' . $matches[1] . '_' . $matches[2] . '_p' . $post_id;
        }

        return $class_name;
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
        
        // CRITICAL: Handle column classes specifically - these are structural and must be transformed
        // Column classes like et_pb_column_0, et_pb_column_2, etc. need to be unique per post
        // to prevent CSS conflicts with other columns on the page
        $html = preg_replace(
            '/\bet_pb_column_(?!df_ajax_filter)(\d+)(?=[\s"\'<>])/',
            'et_pb_df_ajax_filter_column_${1}_p' . $post_id,
            $html
        );
        
        // Handle regular numbered classes (text, image, group, etc.)
        // The negative lookahead (?!df_ajax_filter) prevents matching already-transformed classes
        // The ending lookahead ensures we match complete class names (not partial matches)
        // Exclude column classes since we handle them separately above
        $html = preg_replace(
            '/et_pb_(?!df_ajax_filter)(?!column_)([a-z_]+)_(\d+)(?=[\s"\'>])/',
            'et_pb_df_ajax_filter_${1}_${2}_p' . $post_id,
            $html
        );
        
        // CRITICAL: Ensure the first et_pb_row in each loop item has et_pb_row_nested class
        // In Divi's Loop Builder, the outer row of each loop item is inside the loop column,
        // making it a "nested row". When rendering via REST API, this class may be missing.
        // We need to add it to the first row element to match Divi's expected structure.
        // Only add if the first row doesn't already have et_pb_row_nested
        // Using preg_replace with limit=1 to only affect the first occurrence
        $html = preg_replace(
            '/(<div[^>]*class="[^"]*)\bet_pb_row\b((?![^"]*\bet_pb_row_nested\b)[^"]*")/',
            '$1et_pb_row et_pb_row_nested$2',
            $html,
            1 // Only process first match
        );

        return $html;
    }

    /**
     * Parse a localized price string into a float.
     */
    private static function parse_loop_price_amount( $raw_text ) {
        $text = html_entity_decode( wp_strip_all_tags( (string) $raw_text ), ENT_QUOTES, 'UTF-8' );
        $text = str_replace( "\xC2\xA0", ' ', $text ); // nbsp
        $text = trim( $text );
        if ( '' === $text ) {
            return null;
        }

        $numeric = preg_replace( '/[^0-9,\.\-]/u', '', $text );
        if ( '' === $numeric || '-' === $numeric ) {
            return null;
        }

        $has_comma = false !== strpos( $numeric, ',' );
        $has_dot   = false !== strpos( $numeric, '.' );

        if ( $has_comma && $has_dot ) {
            $last_comma = strrpos( $numeric, ',' );
            $last_dot   = strrpos( $numeric, '.' );
            if ( false !== $last_comma && false !== $last_dot ) {
                if ( $last_comma > $last_dot ) {
                    // Decimal separator is comma.
                    $numeric = str_replace( '.', '', $numeric );
                    $numeric = str_replace( ',', '.', $numeric );
                } else {
                    // Decimal separator is dot.
                    $numeric = str_replace( ',', '', $numeric );
                }
            }
        } elseif ( $has_comma ) {
            $parts = explode( ',', $numeric );
            if ( 2 === count( $parts ) && strlen( $parts[1] ) <= 2 ) {
                $numeric = $parts[0] . '.' . $parts[1];
            } else {
                $numeric = str_replace( ',', '', $numeric );
            }
        }

        if ( ! is_numeric( $numeric ) ) {
            return null;
        }

        return (float) $numeric;
    }

    /**
     * Get inner HTML for a DOM node.
     */
    private static function get_dom_inner_html( \DOMNode $node ) {
        $html = '';
        $document = $node->ownerDocument;
        if ( ! $document ) {
            return $html;
        }
        foreach ( $node->childNodes as $child ) {
            $html .= $document->saveHTML( $child );
        }
        return $html;
    }

    /**
     * Clear strike-through styling from text containers that render WooCommerce prices.
     */
    private static function clear_non_sale_price_strike_through( $html ) {
        $normalized = (string) $html;
        if ( '' === trim( $normalized ) || ! class_exists( '\DOMDocument' ) ) {
            return array(
                'html' => $normalized,
                'updated' => 0,
            );
        }

        $dom = new \DOMDocument( '1.0', 'UTF-8' );
        $wrapped_html = '<?xml encoding="UTF-8" ?><div id="daf-loop-root">' . $normalized . '</div>';
        $previous = libxml_use_internal_errors( true );
        $loaded = $dom->loadHTML( $wrapped_html );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );

        if ( ! $loaded ) {
            return array(
                'html' => $normalized,
                'updated' => 0,
            );
        }

        $root = $dom->getElementById( 'daf-loop-root' );
        if ( ! $root ) {
            return array(
                'html' => $normalized,
                'updated' => 0,
            );
        }

        $xpath = new \DOMXPath( $dom );
        $nodes = $xpath->query(
            './/*[contains(concat(" ", normalize-space(@class), " "), " et_pb_text_inner ")][.//span[contains(concat(" ", normalize-space(@class), " "), " woocommerce-Price-amount ")]]',
            $root
        );

        if ( ! $nodes || 0 === $nodes->length ) {
            return array(
                'html' => $normalized,
                'updated' => 0,
            );
        }

        $updated = 0;
        foreach ( $nodes as $node ) {
            if ( ! ( $node instanceof \DOMElement ) ) {
                continue;
            }
            $current_style = trim( (string) $node->getAttribute( 'style' ) );
            $append_style = 'text-decoration-line:none !important;text-decoration:none !important;';
            $node->setAttribute( 'style', $current_style ? ( rtrim( $current_style, ';' ) . ';' . $append_style ) : $append_style );
            $updated++;
        }

        if ( $updated < 1 ) {
            return array(
                'html' => $normalized,
                'updated' => 0,
            );
        }

        return array(
            'html' => self::get_dom_inner_html( $root ),
            'updated' => $updated,
        );
    }

    /**
     * Remove false zero amount spans when a non-zero amount is present.
     *
     * @return array{html:string,removed:int,non_zero_count:int}
     */
    private static function strip_false_zero_amount_spans( $html, $force_remove_zero = false ) {
        $normalized = (string) $html;
        if ( '' === trim( $normalized ) || ! class_exists( '\DOMDocument' ) ) {
            return array(
                'html' => $normalized,
                'removed' => 0,
                'non_zero_count' => 0,
                'zero_count' => 0,
            );
        }

        $dom = new \DOMDocument( '1.0', 'UTF-8' );
        $wrapped_html = '<?xml encoding="UTF-8" ?><div id="daf-loop-root">' . $normalized . '</div>';
        $previous = libxml_use_internal_errors( true );
        $loaded = $dom->loadHTML( $wrapped_html );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );

        if ( ! $loaded ) {
            return array(
                'html' => $normalized,
                'removed' => 0,
                'non_zero_count' => 0,
                'zero_count' => 0,
            );
        }

        $root = $dom->getElementById( 'daf-loop-root' );
        if ( ! $root ) {
            return array(
                'html' => $normalized,
                'removed' => 0,
                'non_zero_count' => 0,
                'zero_count' => 0,
            );
        }

        $xpath = new \DOMXPath( $dom );
        $nodes = $xpath->query(
            './/span[contains(concat(" ", normalize-space(@class), " "), " woocommerce-Price-amount ")]',
            $root
        );

        if ( ! $nodes || 0 === $nodes->length ) {
            return array(
                'html' => $normalized,
                'removed' => 0,
                'non_zero_count' => 0,
                'zero_count' => 0,
            );
        }

        $remove_nodes = array();
        $non_zero_count = 0;
        $zero_count = 0;
        foreach ( $nodes as $node ) {
            $amount = self::parse_loop_price_amount( $node->textContent );
            $is_zero = ( null !== $amount && abs( $amount ) < 0.000001 );

            if ( null !== $amount && ! $is_zero ) {
                $non_zero_count++;
            }
            if ( $is_zero ) {
                $zero_count++;
                $remove_nodes[] = $node;
            }
        }

        if ( ! $force_remove_zero && $non_zero_count < 1 ) {
            return array(
                'html' => $normalized,
                'removed' => 0,
                'non_zero_count' => $non_zero_count,
                'zero_count' => $zero_count,
            );
        }

        $removed = 0;
        foreach ( $remove_nodes as $node ) {
            if ( ! $node->parentNode ) {
                continue;
            }
            $node->parentNode->removeChild( $node );
            $removed++;
        }

        if ( $removed > 0 ) {
            $normalized = self::get_dom_inner_html( $root );
        }

        return array(
            'html' => $normalized,
            'removed' => $removed,
            'non_zero_count' => $non_zero_count,
            'zero_count' => $zero_count,
        );
    }

    /**
     * Remove false sale fragments for non-sale WooCommerce products (Divi 5 loop AJAX HTML).
     *
     * Uses WooCommerce product state and standard Woo/Divi class names only — not site-specific.
     *
     * @param array|null $cleanup_meta Pass an empty array to collect stats for debug REST payloads; omit or null otherwise.
     */
    private static function normalize_non_sale_price_markup( $html, $post_id, &$cleanup_meta = null ) {
        $collect_cleanup_meta = is_array( $cleanup_meta );

        if ( ! function_exists( 'wc_get_product' ) ) {
            if ( $collect_cleanup_meta ) {
                $cleanup_meta = array(
                    'applied' => false,
                    'reason' => 'woocommerce_not_available',
                );
            }
            return $html;
        }

        $product = wc_get_product( (int) $post_id );
        if ( ! $product || ! method_exists( $product, 'is_on_sale' ) || $product->is_on_sale() ) {
            if ( $collect_cleanup_meta ) {
                $cleanup_meta = array(
                    'applied' => false,
                    'reason' => ( ! $product ? 'product_not_found' : 'product_is_on_sale' ),
                );
            }
            return $html;
        }

        $normalized = (string) $html;
        $sale_span_removed = 0;
        $del_removed = 0;
        $zero_amount_removed = 0;
        $non_zero_amount_count = 0;
        $zero_amount_count = 0;
        $force_zero_removal = false;
        $strike_cleared_count = 0;

        // Remove explicit sale wrappers used by Divi WC price modules.
        $normalized = preg_replace(
            '/<span[^>]*\bet_pb_wc_price_sale\b[^>]*>.*?<\/span>/is',
            '',
            $normalized,
            -1,
            $sale_span_removed
        );

        // Remove strike-through sale amount markup for non-sale products.
        $normalized = preg_replace(
            '/<del\b[^>]*>\s*(?:<span[^>]*\bwoocommerce-Price-amount\b[^>]*>.*?<\/span>\s*)+<\/del>/is',
            '',
            $normalized,
            -1,
            $del_removed
        );

        // Fallback: if Woo renders an extra plain 0,00 span for non-sale products, remove only
        // zero amount spans for non-sale products that have a real non-zero price.
        $regular_price = method_exists( $product, 'get_regular_price' ) ? (float) $product->get_regular_price() : 0.0;
        $current_price = method_exists( $product, 'get_price' ) ? (float) $product->get_price() : 0.0;
        if ( $regular_price > 0 || $current_price > 0 ) {
            $force_zero_removal = true;
            $zero_result = self::strip_false_zero_amount_spans( $normalized, $force_zero_removal );
            $normalized = $zero_result['html'];
            $zero_amount_removed = (int) $zero_result['removed'];
            $non_zero_amount_count = (int) $zero_result['non_zero_count'];
            $zero_amount_count = (int) ( $zero_result['zero_count'] ?? 0 );

            // Non-sale products can still inherit strike-through styling from the "regular price"
            // text module. Remove that decoration from rendered price containers.
            $strike_result = self::clear_non_sale_price_strike_through( $normalized );
            $normalized = $strike_result['html'];
            $strike_cleared_count = (int) ( $strike_result['updated'] ?? 0 );
        }

        if ( $collect_cleanup_meta ) {
            $cleanup_meta = array(
                'applied' => true,
                'post_id' => (int) $post_id,
                'sale_span_removed' => (int) $sale_span_removed,
                'del_removed' => (int) $del_removed,
                'zero_amount_removed' => (int) $zero_amount_removed,
                'zero_amount_count' => (int) $zero_amount_count,
                'non_zero_amount_count' => (int) $non_zero_amount_count,
                'force_zero_removal' => (bool) $force_zero_removal,
                'regular_price' => (float) $regular_price,
                'current_price' => (float) $current_price,
                'strike_cleared_count' => (int) $strike_cleared_count,
            );
        }

        return $normalized;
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
            // CRITICAL: Use position 0 here, NOT $position!
            // The _loop_iteration is already set in LoopContext by set_position_context().
            // The formula in get_result_for_position is: (loop_iteration * columns) + position
            // Since we want the item at the current iteration, position should be 0.
            // Passing $position would double-count: (iteration * 1) + iteration = 2*iteration = out of bounds!
            $query_item = $loop_context->get_result_for_position( 0 );
            
            if ($daf_debug) {
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'render_template_with_divi_css_loopContext_used',
                    'query_type' => $query_type,
                    'query_item_type' => is_object($query_item) ? get_class($query_item) : gettype($query_item),
                    'query_item_id' => ($query_item instanceof \WP_Post) ? $query_item->ID : 'N/A',
                    'loop_iteration' => $loop_context->get_current_iteration(),
                );
            }
        }
        
        // Fallback to determining from post_id if LoopContext not available
        if ( ! $query_item ) {
            $post_type = get_post_type($post_id);
            // CRITICAL: Always use 'post_types' query_type for any post type including products!
            // Divi's get_loop_content_by_variable_name() only recognizes: post_types, current_page, terms, user_roles
            // 'products' is NOT a valid query_type - it falls through to default returning empty string!
            // Divi handles WooCommerce products via loop_product_* variable names, not via query_type
            // 
            // Also: Always use WP_Post objects, not WC_Product!
            // Divi's LoopUtils calls $query_item->ID directly, which triggers WooCommerce's
            // __get magic method on WC_Product and returns unexpected types.
            // Divi's WooCommerceLoopHandler::_validate_and_get_product() internally converts
            // WP_Post to WC_Product when needed.
            $query_type = 'post_types';
            $query_item = get_post($post_id);
                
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
                // Check for WooCommerce blocks in serialized content (Divi 5 uses divi/woocommerce-* naming)
                $has_wc_price_serialized = strpos($content, 'woocommerce-price') !== false || strpos($content, 'wc-price') !== false || strpos($content, 'wc_price') !== false;
                $has_wc_add_to_cart_serialized = strpos($content, 'woocommerce-add-to-cart') !== false || strpos($content, 'wc-add-to-cart') !== false || strpos($content, 'wc_add_to_cart') !== false;
                $GLOBALS['daf_render_debug'][] = array(
                    'step' => 'after_serialize_blocks',
                    'tokens_in_content' => $tokens_in_content,
                    'token_names' => array_slice($token_names, 0, 10), // First 10
                    'has_wc_price_serialized' => $has_wc_price_serialized,
                    'has_wc_add_to_cart_serialized' => $has_wc_add_to_cart_serialized,
                    'content_length' => strlen($content),
                );
                error_log('[DAF WC DEBUG] after_serialize_blocks: wc_price=' . ($has_wc_price_serialized ? 'true' : 'false') . ', wc_add_to_cart=' . ($has_wc_add_to_cart_serialized ? 'true' : 'false') . ', content_length=' . strlen($content));
            }
        } else {
            $content = (string) $template;
        }

        // 2) WP post context
        $prev_post   = $GLOBALS['post'] ?? null;
        $render_post = get_post( $post_id );
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentional override for loop rendering context
        if ( $render_post ) { $GLOBALS['post'] = $render_post; setup_postdata( $render_post ); }

        // 2b) Push the render post onto Divi's post stack - CRITICAL for WooCommerce modules
        // Divi's WooCommerce blocks use DynamicAssetsUtils::get_current_post_id() which checks ET_Post_Stack.
        // Without this, WC modules get the wrong product ID and fail to render.
        $used_post_stack = false;
        if ( class_exists( '\ET_Post_Stack' ) && $render_post ) {
            \ET_Post_Stack::replace( $render_post );
            $used_post_stack = true;
        }
        
        // 2c) Set Divi's WooCommerce REST request params - CRITICAL for WC modules in REST context
        // Divi's WC modules use DynamicAssetsUtils::get_current_post_id() which checks
        // WooCommerceUtils::$_current_rest_request_query_params['currentPage']['id']
        // Without this, WC modules can't find the correct product ID in REST API context.
        $wc_utils_class = 'ET\\Builder\\Packages\\WooCommerce\\WooCommerceUtils';
        $prev_rest_params = null;
        if ( class_exists( $wc_utils_class ) ) {
            try {
                $reflection = new \ReflectionClass( $wc_utils_class );
                $property = $reflection->getProperty( '_current_rest_request_query_params' );
                $property->setAccessible( true );
                $prev_rest_params = $property->getValue();
                
                // Set the currentPage.id that Divi's WC modules look for
                $property->setValue( null, [
                    'currentPage' => [ 'id' => $post_id ],
                    'et_post_id' => $post_id,
                    'post' => $post_id,
                ] );
            } catch ( \Exception $e ) {
                // Silently fail - WC modules may not render correctly but won't break the loop
            }
        }
        
        // 2d) WooCommerce product context - required for WC modules (price, add to cart) to render properly
        // This mirrors WooCommerceUtils::render_module_template() behavior from Divi 5 core
        // We must use 'global $product' declaration AND $GLOBALS to ensure WC modules can access it
        global $product;
        $prev_product = $product ?? null;
        $is_wc_product = $render_post && 'product' === $render_post->post_type && function_exists( 'wc_get_product' );
        
        if ( $is_wc_product ) {
            // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentional override for WC module rendering
            $wc_product = wc_get_product( $post_id );
            
            if ( $wc_product instanceof \WC_Product ) {
                // Set BOTH the global keyword variable AND $GLOBALS array to ensure all access methods work
                $product = $wc_product;
                $GLOBALS['product'] = $wc_product;
                
                // Also set up WooCommerce product data hook for proper template functions
                if ( function_exists( 'wc_setup_product_data' ) ) {
                    wc_setup_product_data( $wc_product );
                }
            }
        }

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
                        ++self::$loop_item_do_blocks_depth;
                        try {
                            $out = do_blocks( $pre );
                        } finally {
                            --self::$loop_item_do_blocks_depth;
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

        // IMPORTANT: We bypass et_builder_render_layout filter and call our callback directly.
        // Divi's filter at lower priority was rendering blocks before our callback,
        // stripping WooCommerce modules in the process. Direct callback call preserves them.
        $rendered = $cb($processed_content);

        if ( $removed_autop ) { add_filter('the_content','wpautop'); }
        if ( $removed_textu ) { add_filter('the_content','wptexturize', 10); }

        // Normalize false sale markup for non-sale products first (SUP-23637).
        $price_cleanup = null;
        if ( $daf_debug ) {
            $price_cleanup = array();
        }
        $rendered = self::normalize_non_sale_price_markup( $rendered, $post_id, $price_cleanup );

        // Transform HTML classes to unique per-post identifiers
        // This prevents CSS conflicts when multiple loop items have the same template
        // e.g., et_pb_text_0 → et_pb_df_ajax_filter_text_0_p1341
        $rendered = self::clean_loop_item_classes( $rendered, $post_id );
        
        $result = [
            'html' => $rendered,
            'styles' => '',
            'link_data' => [],
            'interactions_data' => [],
            'animation_data' => [],
        ];
        if ( $daf_debug && null !== $price_cleanup ) {
            $result['price_cleanup'] = $price_cleanup;
        }
        
        // Collect script data (for dynamic links, interactions, animations, etc.)
        // This data is used by Divi's JavaScript to bind handlers and effects to elements
        if ( class_exists( '\ET\Builder\FrontEnd\Module\ScriptData' ) ) {
            // Collect link script data (for dynamic links like "Link Module" option)
            $link_data = ScriptData::get_data( 'link' );
            if ( ! empty( $link_data ) ) {
                // Transform class names to match the unique per-post classes we created
                // e.g., et_pb_text_0 → et_pb_df_ajax_filter_text_0_p1341
                foreach ( $link_data as $key => $item ) {
                    if ( isset( $item['class'] ) ) {
                        // Apply same transformation as clean_loop_item_classes
                        $original_class = $item['class'];
                        // Handle _tb_body suffix
                        if ( preg_match( '/^et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)_tb_body$/', $original_class, $matches ) ) {
                            $link_data[ $key ]['class'] = 'et_pb_df_ajax_filter_' . $matches[1] . '_' . $matches[2] . '_p' . $post_id . '_tb_body';
                        } elseif ( preg_match( '/^et_pb_(?!df_ajax_filter)([a-z_]+)_(\d+)$/', $original_class, $matches ) ) {
                            $link_data[ $key ]['class'] = 'et_pb_df_ajax_filter_' . $matches[1] . '_' . $matches[2] . '_p' . $post_id;
                        }
                    }
                }
                $result['link_data'] = array_values( $link_data );
            }

            // Collect animation script data (for entrance animations, removes et_animated class)
            $animation_data = ScriptData::get_data( 'animation' );
            if ( ! empty( $animation_data ) ) {
                // Animation data is an array of animation items
                // Each item may have selectors/classes that need transformation
                $transformed_animation_data = [];
                foreach ( $animation_data as $anim_key => $anim_item ) {
                    $transformed_item = $anim_item;
                    
                    // Transform selector if present
                    if ( isset( $anim_item['selector'] ) ) {
                        $transformed_item['selector'] = self::transform_class_name( $anim_item['selector'], $post_id );
                    }
                    
                    // Transform class if present
                    if ( isset( $anim_item['class'] ) ) {
                        $transformed_item['class'] = self::transform_class_name( $anim_item['class'], $post_id );
                    }
                    
                    // Transform moduleId if present (contains class info)
                    if ( isset( $anim_item['moduleId'] ) ) {
                        // moduleId might be like 'divi/text-0', we might need to transform related classes
                        $transformed_item['moduleId'] = $anim_item['moduleId'];
                    }
                    
                    $transformed_animation_data[] = $transformed_item;
                }
                $result['animation_data'] = $transformed_animation_data;
            }

            // Collect interactions script data (for hover effects, mouse movements, etc.)
            $interactions_data = ScriptData::get_data( 'interactions' );
            if ( ! empty( $interactions_data ) ) {
                // Transform class names in interactions data
                // Interactions data is keyed by module ID (e.g., 'divi/text-0')
                foreach ( $interactions_data as $module_id => $interactions ) {
                    if ( ! is_array( $interactions ) ) {
                        continue;
                    }

                    // Each module can have multiple interactions
                    foreach ( $interactions as $interaction_key => $interaction ) {
                        // Transform triggerClass (element that gets interacted with)
                        if ( isset( $interaction['triggerClass'] ) ) {
                            $interactions_data[ $module_id ][ $interaction_key ]['triggerClass'] = self::transform_class_name( 
                                $interaction['triggerClass'], 
                                $post_id 
                            );
                        }

                        // Transform targetClass (element that receives the effect)
                        if ( isset( $interaction['target']['targetClass'] ) ) {
                            $interactions_data[ $module_id ][ $interaction_key ]['target']['targetClass'] = self::transform_class_name( 
                                $interaction['target']['targetClass'], 
                                $post_id 
                            );
                        }
                    }
                }
                $result['interactions_data'] = $interactions_data;
            }

            // Reset ScriptData for the next item
            ScriptData::reset();
        }
        
        // Read only post-scope styles to avoid pulling/clearing global Theme Builder CSS.
        $post_styles = Style::render( 'default', 'module', 'post' );
        if ( method_exists( Style::class, 'clear_styles_for_key' ) ) {
            // Clear only loop item style bucket; keep page-level header/footer styles intact.
            Style::clear_styles_for_key( 0 );
        } elseif ( ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
            // Fallback for environments without scoped clear support.
            // Limit full reset to async requests where page-level styles are not being generated.
            Style::reset();
        }
        
        if (!empty($post_styles)) {
            // Clean up CSS selectors by removing Divi-specific body/page-container prefixes
            $cleaned_css = str_replace('body.et-db #page-container #et-boc .et-l .et_pb_section ', '', $post_styles);
            $cleaned_css = str_replace('body.woocommerce.et-db #et-boc .et-l ', '', $cleaned_css);
            $cleaned_css = str_replace('body.et-db #page-container #et-boc .et-l ', '', $cleaned_css);
            $cleaned_css = str_replace('body #page-container .et_pb_section ', '', $cleaned_css);
            $cleaned_css = str_replace('.et-db #et-boc .et-l .et_pb_section ', '', $cleaned_css);
            $cleaned_css = str_replace('.et-db #et-boc .et-l ', '', $cleaned_css);
            
            // CRITICAL: Transform column classes in CSS first - these are structural and must match HTML
            // Column classes like .et_pb_column_0, .et_pb_column_2, etc. need to be unique per post
            $temp_css = preg_replace('/\.et_pb_column_(?!df_ajax_filter)(\d+)(?=[\s"\'.,:{>\[\]])/', '.et_pb_df_ajax_filter_column_${1}_p' . $post_id, $cleaned_css);
            
            // Transform CSS selectors to match the unique HTML classes
            // Pattern: .et_pb_{module}_{index} followed by common CSS selector chars
            // Negative lookahead (?!df_ajax_filter) prevents matching already-transformed selectors
            // Exclude column classes since we handle them separately above
            $temp_css = preg_replace('/\.et_pb_(?!df_ajax_filter)(?!column_)([a-z_]+)_(\d+)_tb_body/', '.et_pb_df_ajax_filter_${1}_${2}_p' . $post_id . '_tb_body', $temp_css);
            $temp_css = preg_replace('/\.et_pb_(?!df_ajax_filter)(?!column_)([a-z_]+)_(\d+)(?=[\s"\'.,:{>\[\]])/', '.et_pb_df_ajax_filter_${1}_${2}_p' . $post_id, $temp_css);
            
            // Create a higher-priority version by prefixing top-level transformed selectors.
            // This keeps selectors valid and avoids injecting `body...` in the middle of a selector.
            $priority_css = preg_replace(
                '/(^|}|,)\s*(\.et_pb_df_ajax_filter_[a-z0-9_]+(?:\s*:[^{,]+)?)/im',
                '$1 body.et-db #page-container #et-boc .et-l $2',
                $temp_css
            );

            // Fallback priority specifically for buttons.
            // Some themes/plugins inject broad rules like `body .et_pb_button` that can override
            // our per-post button styles when the full Divi page-container chain is not present.
            $button_priority_css = preg_replace(
                '/(^|}|,)\s*(\.et_pb_df_ajax_filter_button_[a-z0-9_]+(?:\s*:[^{,]+)?)/im',
                '$1 body .et_pb_button$2',
                $temp_css
            );
            
            // Keep base transformed selectors + stronger scoped selectors.
            $result['styles'] = trim($temp_css . ' ' . $priority_css . ' ' . $button_priority_css);
        }

        // 8) Restore post context
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring previous global state
        if ( $render_post ) { wp_reset_postdata(); $GLOBALS['post'] = $prev_post; }

        // 8b) Restore WooCommerce product context
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring previous global state
        if ( $is_wc_product ) {
            $product = $prev_product;
        }
        
        // 8c) Restore Divi's WooCommerce REST params
        if ( $prev_rest_params !== null && class_exists( $wc_utils_class ) ) {
            try {
                $reflection = new \ReflectionClass( $wc_utils_class );
                $property = $reflection->getProperty( '_current_rest_request_query_params' );
                $property->setAccessible( true );
                $property->setValue( null, $prev_rest_params );
            } catch ( \Exception $e ) {
                // Silently fail - this is cleanup
            }
        }
        
        // 8d) Restore Divi's post stack - must happen AFTER rendering is complete
        if ( $used_post_stack ) {
            \ET_Post_Stack::restore();
        }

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
            $template_cache_key = 'de_loop_item_template_' . $loop_id;
            $template_json = wp_json_encode( $template );
            // Store in a transient for 1 hour (fast path).
            set_transient( $template_cache_key, $template_json, HOUR_IN_SECONDS );
            // Also persist a non-autoloaded option as a fallback for hosts where transients
            // are unavailable or aggressively evicted between page render and AJAX request.
            update_option( $template_cache_key, $template_json, false );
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
                
                // Debug mode - check REST request parameter first, then fall back to global function
                // The REST API request has debug=1 parameter that daf_is_debug_enabled() may not see
                $daf_debug = !empty( $req['debug'] ) || ( function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled() );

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

                // 2) Build tax / meta / keyword constraints (merge with base so archive context is preserved)
                $tax_query  = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : [];
                $meta_query = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : [];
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
                            
                        case 'select': // if you feed tax slugs via select, OR ACF select fields
                        case 'radio':
                        case 'checkbox':
                            // Check if this is an ACF field - if so, treat as meta query, not taxonomy
                            $is_acf_field = false;
                            if (function_exists('acf_get_field')) {
                                $acf_field = acf_get_field($name);
                                if ($acf_field && isset($acf_field['type'])) {
                                    $is_acf_field = true;
                                }
                            }
                            
                            // Also check via get_field_object as fallback
                            if (!$is_acf_field && function_exists('get_field_object')) {
                                $field_obj = get_field_object($name);
                                if ($field_obj && isset($field_obj['type'])) {
                                    $is_acf_field = true;
                                }
                            }
                            
                            if ($is_acf_field) {
                                // ACF select/radio fields - treat as meta query with exact match
                                $meta_query[] = ['key' => $name, 'value' => $val, 'compare' => '='];
                                $filter_debug['action'] = 'added_acf_meta_query_from_select';
                                $filter_debug['is_acf_field'] = true;
                            } else {
                                // Not an ACF field - treat as taxonomy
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
                            }
                            break;

                        case 'range':
                            // Expect "min;max" (ionRangeSlider) or "min - max" (datepicker/display). Normalize separator.
                            $val_normalized = preg_replace('/\s*-\s*/', ';', $val);
                            $bits = array_map('trim', explode(';', $val_normalized));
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
                            // Date range passed as "YYYYMMDD;YYYYMMDD" should use BETWEEN.
                            // Loop Builder datepicker filters for ACF date fields arrive as type "meta".
                            $val_normalized = preg_replace('/\s*-\s*/', ';', $val);
                            $range_values = array_map('trim', explode(';', (string) $val_normalized));
                            if (
                                count($range_values) === 2 &&
                                preg_match('/^\d{8}$/', $range_values[0]) &&
                                preg_match('/^\d{8}$/', $range_values[1])
                            ) {
                                $meta_query[] = [
                                    'key'     => $name,
                                    'value'   => [$range_values[0], $range_values[1]],
                                    'compare' => 'BETWEEN',
                                    // DATE type works for all ACF date storage formats:
                                    // Ymd (date picker), Y-m-d H:i:s (date/time picker).
                                    'type'    => 'DATE',
                                ];
                                $filter_debug['action'] = 'added_meta_date_between_query';
                                $filter_debug['range'] = $range_values;
                                break;
                            }

                            // Check if this is an ACF field that stores values as serialized arrays
                            // ACF checkbox fields and select fields with "multiple" enabled store as serialized arrays
                            // We need to use LIKE with quoted value for these
                            // ACF select (single) and radio fields store values as plain strings, so we use exact match (=)
                            $is_serialized_field = false;
                            $acf_field_type = null;
                            $acf_field_obj = null;
                            
                            // Try to get ACF field object to check field type and settings
                            if (function_exists('acf_get_field')) {
                                $acf_field = acf_get_field($name);
                                if ($acf_field && isset($acf_field['type'])) {
                                    $acf_field_obj = $acf_field;
                                    $acf_field_type = $acf_field['type'];
                                    // Checkbox fields always store as serialized array
                                    if ($acf_field_type === 'checkbox') {
                                        $is_serialized_field = true;
                                    }
                                    // Select fields with "multiple" enabled store as serialized array
                                    if ($acf_field_type === 'select' && !empty($acf_field['multiple'])) {
                                        $is_serialized_field = true;
                                    }
                                }
                            }
                            
                            // Fallback: try get_field_object if acf_get_field didn't work
                            if (!$acf_field_obj && function_exists('get_field_object')) {
                                $field_obj = get_field_object($name);
                                if ($field_obj && isset($field_obj['type'])) {
                                    $acf_field_obj = $field_obj;
                                    $acf_field_type = $field_obj['type'];
                                    if ($acf_field_type === 'checkbox') {
                                        $is_serialized_field = true;
                                    }
                                    if ($acf_field_type === 'select' && !empty($field_obj['multiple'])) {
                                        $is_serialized_field = true;
                                    }
                                }
                            }
                            
                            if ($is_serialized_field) {
                                // ACF checkbox and multi-select fields store values as serialized arrays
                                // The value appears in the serialized string as: "value"
                                // So we search for the quoted value using LIKE
                                
                                // Handle comma-separated values (multiple selections)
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
                                    $filter_debug['action'] = 'added_acf_serialized_meta_query_multi';
                                    $filter_debug['values'] = $values;
                                } else {
                                    // Single value
                                    $meta_query[] = [
                                        'key' => $name,
                                        'value' => '"' . $val . '"',
                                        'compare' => 'LIKE',
                                        'type' => 'CHAR',
                                    ];
                                    $filter_debug['action'] = 'added_acf_serialized_meta_query';
                                }
                                $filter_debug['is_serialized_field'] = true;
                                $filter_debug['acf_field_type'] = $acf_field_type;
                            } else {
                                // ACF select (single), radio fields, and custom meta fields store as plain strings
                                // Handle comma-separated values for multiple filter selections
                                $values = array_filter(array_map('trim', explode(',', $val)));
                                
                                if (count($values) > 1) {
                                    // Multiple values: use IN to find posts that have ANY of these values
                                    // For single-value fields, each post has ONE value, so we check if it's in the list
                                    $meta_query[] = [
                                        'key' => $name,
                                        'value' => $values,
                                        'compare' => 'IN',
                                    ];
                                    $filter_debug['action'] = 'added_meta_in_query';
                                    $filter_debug['values'] = $values;
                                } else {
                                    // Single value: use exact match
                                    $meta_query[] = ['key' => $name, 'value' => $val, 'compare' => '='];
                                    $filter_debug['action'] = 'added_meta_equals_query';
                                }
                                $filter_debug['acf_field_type'] = $acf_field_type;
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
                $template_cache_key = 'de_loop_item_template_' . $loop_id;
                $template_json = get_transient( $template_cache_key );
                if ( false === $template_json || '' === $template_json ) {
                    // Fallback to persisted option when transient is missing.
                    $template_json = get_option( $template_cache_key, '' );
                    // Warm the transient again for subsequent requests.
                    if ( ! empty( $template_json ) ) {
                        set_transient( $template_cache_key, $template_json, HOUR_IN_SECONDS );
                    }
                }
                $template = $template_json ? json_decode( $template_json, true ) : null;
                
                if ($daf_debug) {
                    $has_wc_in_stored = $template_json && (strpos($template_json, 'woocommerce') !== false);
                    $debug_log['5_template'] = array(
                        'transient_key' => 'de_loop_item_template_' . $loop_id,
                        'template_found' => !empty($template),
                        'template_json_length' => $template_json ? strlen($template_json) : 0,
                        'has_wc_blocks' => $has_wc_in_stored,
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
                $all_link_data = [];
                $all_interactions_data = [];
                $all_animation_data = [];

                $response['items'] = [];
                $render_errors = [];
                
                // Build query_results array from post IDs for LoopContext
                // NOTE: We use WP_Post objects here, NOT WC_Product objects.
                // Divi's LoopUtils internally handles product data via its own mechanisms.
                // Using WC_Product objects causes "Product properties should not be accessed directly" errors
                // because Divi accesses $object->ID directly instead of using get_id().
                $query_results = array_map('get_post', $ids);
                $query_results = array_filter($query_results); // Remove any nulls
                $query_results = array_values($query_results); // Re-index array
                
                // Determine query_type - ALWAYS use 'post_types' for any post type including products
                // Divi's get_loop_content_by_variable_name() only recognizes: post_types, current_page, terms, user_roles
                // 'products' is NOT a valid query_type and would fall through to default returning empty string!
                // Divi handles WooCommerce products via loop_product_* variable names, not via query_type
                $first_post_type = !empty($ids) ? get_post_type($ids[0]) : 'post';
                $query_type = 'post_types';
                $columns_per_row = 1; // Default, can be adjusted if needed
                
                // Debug: Check if query_results count matches ids count
                if ($daf_debug) {
                    $debug_log['5b_query_results_check'] = array(
                        'ids_count' => count($ids),
                        'query_results_count' => count($query_results),
                        'query_type' => $query_type,
                        'first_post_type' => $first_post_type,
                        'mismatch' => count($ids) !== count($query_results),
                    );
                    if (count($ids) !== count($query_results)) {
                        error_log('[DAF] WARNING: query_results count (' . count($query_results) . ') does not match ids count (' . count($ids) . ')');
                    }
                }
                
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

                            if ($daf_debug) {
                                if (!isset($debug_log['13_sale_html_checks'])) {
                                    $debug_log['13_sale_html_checks'] = array();
                                }
                                if (count($debug_log['13_sale_html_checks']) < 120) {
                                    $has_sale_class = (bool) preg_match('/et_pb_wc_price_sale/', (string) $item['html']);
                                    $has_del_markup = (bool) preg_match('/<del\b/i', (string) $item['html']);
                                    $price_cleanup = ( isset( $render_result['price_cleanup'] ) && is_array( $render_result['price_cleanup'] ) ) ? $render_result['price_cleanup'] : array();
                                    $debug_log['13_sale_html_checks'][] = array(
                                        'post_id' => (int) $pid,
                                        'iteration' => (int) $iteration,
                                        'has_sale_class' => $has_sale_class,
                                        'has_del_markup' => $has_del_markup,
                                        'cleanup_applied' => (bool) ( $price_cleanup['applied'] ?? false ),
                                        'cleanup_reason' => (string) ( $price_cleanup['reason'] ?? '' ),
                                        'cleanup_sale_span_removed' => (int) ( $price_cleanup['sale_span_removed'] ?? 0 ),
                                        'cleanup_del_removed' => (int) ( $price_cleanup['del_removed'] ?? 0 ),
                                        'cleanup_zero_amount_removed' => (int) ( $price_cleanup['zero_amount_removed'] ?? 0 ),
                                        'cleanup_strike_cleared_count' => (int) ( $price_cleanup['strike_cleared_count'] ?? 0 ),
                                    );
                                }
                            }
                            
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
                            
                            // Collect link data for this item (for dynamic links)
                            if ( ! empty( $render_result['link_data'] ) ) {
                                $all_link_data = array_merge( $all_link_data, $render_result['link_data'] );
                            }

                            // Collect animation data for this item (entrance animations)
                            if ( ! empty( $render_result['animation_data'] ) ) {
                                $all_animation_data = array_merge( $all_animation_data, $render_result['animation_data'] );
                            }

                            // Collect interactions data for this item (for animations, hover effects, etc.)
                            if ( ! empty( $render_result['interactions_data'] ) ) {
                                // Interactions data is keyed by module ID, so we need to merge properly
                                foreach ( $render_result['interactions_data'] as $module_id => $interactions ) {
                                    if ( ! isset( $all_interactions_data[ $module_id ] ) ) {
                                        $all_interactions_data[ $module_id ] = [];
                                    }
                                    // Merge interactions for this module ID
                                    if ( is_array( $interactions ) ) {
                                        $all_interactions_data[ $module_id ] = array_merge( 
                                            $all_interactions_data[ $module_id ], 
                                            $interactions 
                                        );
                                    }
                                }
                            }
                            
                            $iteration++;
                        } catch (\Throwable $e) {
                            $error_msg = $e->getMessage();
                            $error_file = basename($e->getFile());
                            $error_line = $e->getLine();
                            $error_trace = $e->getTraceAsString();
                            
                            // Log full error to PHP error log for debugging
                            error_log( sprintf(
                                '[DAF] Loop Builder render error for post %d (iteration %d): %s in %s:%d | Query results count: %d | Trace: %s',
                                $pid,
                                $iteration,
                                $error_msg,
                                $e->getFile(),
                                $error_line,
                                count($query_results),
                                $error_trace
                            ) );
                            
                            $render_errors[] = array(
                                'post_id' => $pid,
                                'iteration' => $iteration,
                                'query_results_count' => count($query_results),
                                'error' => $error_msg,
                                'file' => $error_file,
                                'line' => $error_line,
                                'trace' => $error_trace
                            );
                            // Include error details in HTML comment for easier debugging
                            $item['html'] = '<!-- Render error for post ' . $pid . ': ' . esc_html($error_msg) . ' in ' . $error_file . ':' . $error_line . ' -->';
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
                $response['link_data'] = $all_link_data;
                $response['interactions_data'] = $all_interactions_data;
                $response['animation_data'] = $all_animation_data;
                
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
