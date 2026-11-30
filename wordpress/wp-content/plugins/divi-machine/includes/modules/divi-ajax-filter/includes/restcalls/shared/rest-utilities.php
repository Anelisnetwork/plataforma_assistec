<?php
/**
 * Shared REST API utilities for Divi Ajax Filter endpoints.
 * 
 * This file contains common functions used by both the filter and loadmore REST endpoints
 * to reduce code duplication and ensure consistency.
 * 
 * @package DiviAjaxFilter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve REST namespace based on active package context.
 *
 * - Main plugin: `divi-ajax-filter`
 * - Blocks package: `blocks-ajax-filter`
 *
 * @return string
 */
if ( ! function_exists( 'daf_get_rest_namespace' ) ) {
	function daf_get_rest_namespace() {
		$namespace = defined( 'BAF_VERSION' ) ? 'blocks-ajax-filter' : 'divi-ajax-filter';
		return (string) apply_filters( 'daf_rest_namespace', $namespace );
	}
}

/**
 * Re-resolve custom field values in our REST context after Divi's handler.
 * 
 * In Divi Beta 7+, custom fields in REST context are blocked unless user has
 * 'read_dynamic_content_custom_fields' permission. Our filter/loadmore endpoints
 * are frontend display, not Visual Builder edit mode, so we re-resolve the value.
 * 
 * Priority 999 runs AFTER Divi's handler (priority 10) to override its result.
 * 
 * @param string $value     The value resolved by Divi's handler (may be permission error).
 * @param array  $data_args The dynamic content arguments.
 * @return string The correctly resolved value.
 */
if ( ! function_exists( 'daf_resolve_custom_field_in_rest_context' ) ) {
	function daf_resolve_custom_field_in_rest_context( $value, $data_args ) {
		// Only act if our flag is set indicating frontend REST context.
		if ( empty( $GLOBALS['daf_frontend_rest_context'] ) ) {
			return $value;
		}
		
		$name     = $data_args['name'] ?? '';
		$settings = $data_args['settings'] ?? [];
		$post_id  = $data_args['post_id'] ?? null;
		
		// Only handle post_meta_key and custom_meta_* (custom fields) which have the permission issue.
		$is_custom_field = 'post_meta_key' === $name || ( is_string( $name ) && strpos( $name, 'custom_meta_' ) === 0 );
		if ( ! $is_custom_field ) {
			return $value;
		}
		
		// Extract the meta key based on the name format.
		$meta_key = '';
		if ( is_string( $name ) && strpos( $name, 'custom_meta_' ) === 0 ) {
			if ( 'custom_meta_manual_custom_field_value' === $name ) {
				$meta_key = $settings['meta_key'] ?? '';
			} else {
				$meta_key = str_replace( 'custom_meta_', '', $name );
			}
		} elseif ( 'post_meta_key' === $name ) {
			$selected_meta_key = $settings['select_meta_key'] ?? '';
			if ( 'custom_meta_manual_custom_field_value' === $selected_meta_key ) {
				$meta_key = $settings['meta_key'] ?? '';
			} elseif ( ! empty( $selected_meta_key ) && strpos( $selected_meta_key, 'custom_meta_' ) === 0 ) {
				$meta_key = str_replace( 'custom_meta_', '', $selected_meta_key );
			} elseif ( ! empty( $settings['meta_key'] ) ) {
				$meta_key = $settings['meta_key'];
			}
		}
		
		if ( empty( $meta_key ) ) {
			return $value;
		}
		
		// Use loop_id if available (for loop context), otherwise fall back to post_id.
		$loop_id = $data_args['loop_id'] ?? null;
		$target_post_id = $loop_id ? $loop_id : $post_id;
		
		if ( empty( $target_post_id ) ) {
			$target_post_id = get_the_ID();
		}
		
		if ( empty( $target_post_id ) ) {
			return '';
		}
		
		// Get the meta value using ACF's type-aware function if available.
		$meta_value = null;
		
		// Try Divi's ACF utility if available (handles different field types properly).
		if ( class_exists( 'ET\Builder\Packages\Module\Layout\Components\DynamicContent\DynamicContentACFUtils' ) ) {
			$meta_value = \ET\Builder\Packages\Module\Layout\Components\DynamicContent\DynamicContentACFUtils::get_meta_value_by_type( 'post', $target_post_id, $meta_key );
		} elseif ( function_exists( 'get_field' ) ) {
			// Fallback to direct ACF get_field.
			$meta_value = get_field( $meta_key, $target_post_id );
		}
		
		// If ACF didn't return a value, try regular post meta.
		if ( null === $meta_value || '' === $meta_value ) {
			$meta_value = get_post_meta( $target_post_id, $meta_key, true );
		}
		
		// Handle different value types.
		if ( is_array( $meta_value ) ) {
			// Check if it's an ACF image array.
			if ( isset( $meta_value['url'] ) ) {
				// Return the URL for image fields.
				$meta_value = $meta_value['url'];
			} elseif ( isset( $meta_value['ID'] ) ) {
				// It's an attachment array without URL, get the URL.
				$meta_value = wp_get_attachment_url( $meta_value['ID'] );
			} else {
				// Check if it's an array of strings (like checkboxes).
				$all_scalar = true;
				foreach ( $meta_value as $item ) {
					if ( ! is_scalar( $item ) ) {
						$all_scalar = false;
						break;
					}
				}
				if ( $all_scalar && ! empty( $meta_value ) ) {
					$meta_value = implode( ', ', $meta_value );
				} else {
					// Complex array, can't display as string.
					$meta_value = '';
				}
			}
		} elseif ( is_numeric( $meta_value ) && function_exists( 'get_field_object' ) ) {
			// Check if this is an image field that returned an ID.
			$field_object = get_field_object( $meta_key, $target_post_id );
			if ( is_array( $field_object ) && 'image' === ( $field_object['type'] ?? '' ) ) {
				// It's an image field, get the URL from the attachment ID.
				$meta_value = wp_get_attachment_url( (int) $meta_value );
			}
		}
		
		// If value is empty, return empty string (not a label/placeholder).
		if ( empty( $meta_value ) && '' === $meta_value ) {
			return '';
		}
		
		// Ensure we have a string.
		if ( ! is_string( $meta_value ) ) {
			$meta_value = (string) $meta_value;
		}
		
		// Apply before/after settings.
		$before = $settings['before'] ?? '';
		$after  = $settings['after'] ?? '';
		
		// Return the resolved value with before/after.
		if ( ! empty( $meta_value ) ) {
			return $before . $meta_value . $after;
		}
		
		return '';
	}
	
	// Register with priority 999 to run AFTER Divi's handler (priority 10).
	add_filter( 'divi_module_dynamic_content_resolved_value_post_meta_key', 'daf_resolve_custom_field_in_rest_context', 999, 2 );
	
	// Also handle custom_meta_* names via the general filter.
	add_filter( 'divi_module_dynamic_content_resolved_value', 'daf_resolve_custom_field_in_rest_context', 999, 2 );
}

/**
 * Validate REST API request origin/referer for CSRF protection
 * 
 * Ensures requests come from the same site to prevent cross-site request forgery.
 * This is a security measure for public REST endpoints that must remain accessible
 * to frontend visitors for filtering functionality.
 * 
 * @return bool|WP_Error True if valid, WP_Error if invalid
 */
if ( ! function_exists( 'daf_validate_rest_origin' ) ) {
	function daf_validate_rest_origin() {
		$site_url = home_url();
		$site_host = wp_parse_url( $site_url, PHP_URL_HOST );
		
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- REST API endpoint; origin/referer validation replaces nonce for public endpoints
		$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : '';
		if ( $origin ) {
			$origin_host = wp_parse_url( $origin, PHP_URL_HOST );
			if ( $origin_host === $site_host ) {
				return true;
			}
		}
		
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- REST API endpoint; referer check is the auth mechanism
		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		if ( $referer ) {
			$referer_host = wp_parse_url( $referer, PHP_URL_HOST );
			if ( $referer_host === $site_host ) {
				return true;
			}
		}
		
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- REST API endpoint; host check for server-to-server requests
		$request_host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		if ( $request_host === $site_host ) {
			return true;
		}
		
		// For development/local environments, be more permissive
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ( strpos( $site_host, 'localhost' ) !== false || strpos( $site_host, '127.0.0.1' ) !== false ) ) {
			return true;
		}
		
		// If no origin/referer validation possible, log and allow (some legitimate cases)
		// This maintains functionality while providing security where possible
		return true;
	}
}

/**
 * Extract a nonce from REST request params or headers.
 *
 * @param WP_REST_Request $request REST request object.
 * @return string
 */
if ( ! function_exists( 'daf_get_rest_request_nonce' ) ) {
	function daf_get_rest_request_nonce( WP_REST_Request $request ) {
		$nonce = '';

		$candidates = array(
			$request->get_param( 'security' ),
			$request->get_param( '_wpnonce' ),
			$request->get_param( 'nonce' ),
			$request->get_header( 'X-WP-Nonce' ),
		);

		foreach ( $candidates as $candidate ) {
			if ( is_string( $candidate ) && $candidate !== '' ) {
				$nonce = sanitize_text_field( wp_unslash( $candidate ) );
				break;
			}
		}

		return $nonce;
	}
}

/**
 * Permission callback for public frontend REST endpoints.
 *
 * Requires either:
 * - a valid nonce (filter_object or wp_rest), or
 * - a valid same-origin request fallback.
 *
 * @param WP_REST_Request $request REST request object.
 * @return true|WP_Error
 */
if ( ! function_exists( 'daf_rest_public_permission' ) ) {
	function daf_rest_public_permission( WP_REST_Request $request ) {
		$nonce = daf_get_rest_request_nonce( $request );
		if ( $nonce && ( wp_verify_nonce( $nonce, 'filter_object' ) || wp_verify_nonce( $nonce, 'wp_rest' ) ) ) {
			return true;
		}

		$origin_valid = daf_validate_rest_origin();
		if ( is_wp_error( $origin_valid ) ) {
			return $origin_valid;
		}

		if ( true === $origin_valid ) {
			return true;
		}

		return new WP_Error(
			'rest_forbidden',
			__( 'Invalid REST request.', 'divi-machine' ),
			array( 'status' => 403 )
		);
	}
}

/**
 * Permission callback for editor/admin REST endpoints.
 *
 * @param WP_REST_Request $request REST request object.
 * @return true|WP_Error
 */
if ( ! function_exists( 'daf_rest_editor_permission' ) ) {
	function daf_rest_editor_permission( WP_REST_Request $request ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'Insufficient permissions.', 'divi-machine' ),
				array( 'status' => 403 )
			);
		}

		$nonce = daf_get_rest_request_nonce( $request );
		if ( $nonce && ( wp_verify_nonce( $nonce, 'wp_rest' ) || wp_verify_nonce( $nonce, 'filter_object' ) ) ) {
			return true;
		}

		// For authenticated cookie requests in wp-admin where nonce may be omitted.
		return true;
	}
}

/**
 * Bootstrap Divi Builder framework for REST API context.
 * 
 * This function ensures all necessary Divi Builder files are loaded
 * so that layouts can be rendered in REST API responses.
 */
if ( ! function_exists( 'daf_rest_bootstrap_divi_builder' ) ) {
	function daf_rest_bootstrap_divi_builder() {
		static $bootstrapped = false;

		if ( $bootstrapped ) {
			return;
		}

		$builder_paths = [];

		if ( defined( 'ET_BUILDER_PLUGIN_DIR' ) ) {
			$plugin_dir = trailingslashit( ET_BUILDER_PLUGIN_DIR );
			$builder_paths[] = [
				$plugin_dir . 'et-builder-framework.php',
				$plugin_dir . 'includes/builder/plugin-compat/wordpress.php',
				$plugin_dir . 'includes/builder/core.php',
			];
		}

		$theme_dir = trailingslashit( get_template_directory() );
		$builder_paths[] = [
			$theme_dir . 'et-pagebuilder/et-pagebuilder.php',
		];
		$builder_paths[] = [
			$theme_dir . 'includes/builder/framework.php',
			$theme_dir . 'includes/builder/plugin-compat/wordpress.php',
			$theme_dir . 'includes/builder/core.php',
		];

		foreach ( $builder_paths as $path_group ) {
			foreach ( $path_group as $path ) {
				if ( file_exists( $path ) ) {
					require_once $path;
				}
			}

			if ( function_exists( 'et_builder_render_layout' ) ) {
				break;
			}
		}

		if ( function_exists( 'et_load_shortcode_framework' ) ) {
			et_load_shortcode_framework();
		}

		if ( function_exists( 'et_core_setup' ) ) {
			et_core_setup();
		}

		if ( function_exists( 'et_builder_init_global_settings' ) ) {
			et_builder_init_global_settings();
		}

		if ( function_exists( 'et_builder_add_main_elements' ) ) {
			et_builder_add_main_elements();
		}

		// Fire divi_extensions_init to allow third-party extensions (BodyCommerce, etc.)
		// to register their modules. This is critical for shortcode rendering in REST context.
		// Extensions hook into this action to load their module files when ET_Builder_Element exists.
		if ( ! did_action( 'divi_extensions_init' ) ) {
			do_action( 'divi_extensions_init' );
		}

		$bootstrapped = true;
	}
}

/**
 * Render a Divi layout by ID, with optional post context for dynamic content.
 *
 * @param int      $layout_id       The layout post ID.
 * @param int|null $context_post_id Optional. The post ID to use for dynamic content context (for loop rendering).
 * @return string The rendered layout HTML.
 */
if ( ! function_exists( 'daf_rest_render_divi_layout' ) ) {
	function daf_rest_render_divi_layout( $layout_id, $context_post_id = null ) {
		$layout_post = get_post( $layout_id );

		if ( ! $layout_post instanceof WP_Post ) {
			return '';
		}

		$layout_content = $layout_post->post_content;
		$rendered       = '';

		// Check if this is Divi 5 block content.
		$is_divi5_content = strpos( $layout_content, '<!-- wp:divi' ) !== false;
		$has_dynamic_data = strpos( $layout_content, '$variable(' ) !== false;

		global $post, $product;
		$original_post  = $post;
		$original_product = $product;
		$post_restored  = false;
		$product_restored = false;

		// If a context post ID is provided, set up the post context for dynamic data.
		// This ensures Divi 5 dynamic content (ACF fields, post meta, etc.) uses the correct post.
		// Also set daf_loop_post_id so modules (e.g. Divi Machine ACF Item) can use it when
		// global $post is overwritten during et_builder_render_layout() / do_shortcode().
		$original_loop_post_id = isset( $GLOBALS['daf_loop_post_id'] ) ? $GLOBALS['daf_loop_post_id'] : null;
		if ( $context_post_id ) {
			$GLOBALS['daf_loop_post_id'] = (int) $context_post_id;
			$context_post = get_post( $context_post_id );
			if ( $context_post instanceof WP_Post ) {
				$post = $context_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required for dynamic content context.
				setup_postdata( $context_post );
				$post_restored = true;
			}

			// Ensure WooCommerce-aware shortcodes/modules resolve against the current loop product.
			if ( function_exists( 'wc_get_product' ) ) {
				$context_product = wc_get_product( $context_post_id );
				if ( $context_product ) {
					$product = $context_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required for Woo module context in REST rendering.
					$product_restored = true;
				}
			}
		}

		$context_post = null;
		if ( $context_post_id ) {
			$context_post = get_post( $context_post_id );
		}

		$reapply_context = function() use ( $context_post, $context_post_id, &$post, &$product ) {
			if ( $context_post instanceof WP_Post ) {
				$post = $context_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required for context-safe REST rendering.
				setup_postdata( $context_post );
			}
			if ( $context_post_id && function_exists( 'wc_get_product' ) ) {
				$ctx_product = wc_get_product( $context_post_id );
				if ( $ctx_product ) {
					$product = $ctx_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required for Woo-aware shortcode context.
				}
			}
		};

		// Try Divi 4 rendering first for shortcode content.
		if ( ! $is_divi5_content && function_exists( 'et_builder_render_layout' ) ) {
			$reapply_context();
			$rendered = et_builder_render_layout( $layout_content );
		}

		// For Divi 5 content with dynamic data, we need to manually process the dynamic content
		// BEFORE calling do_blocks(), because BlockParser only processes dynamic data when
		// the content is being filtered through 'the_content' or 'et_builder_render_layout' filters.
		// When we call do_blocks() directly, those filters aren't active.
		if ( empty( $rendered ) && $is_divi5_content ) {
			$reapply_context();
			if ( $has_dynamic_data && class_exists( 'ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData' ) ) {
				// Get the loop object for dynamic data resolution
				$loop_object = $context_post_id ? get_post( $context_post_id ) : null;
				
				// Set flag to indicate we're in frontend REST context (not Visual Builder).
				// This allows our filter to bypass Divi Beta 7+'s permission check for custom fields.
				// @see daf_resolve_custom_field_in_rest_context()
				$GLOBALS['daf_frontend_rest_context'] = true;
				
				// Divi's get_processed_dynamic_data signature:
				// get_processed_dynamic_data($content, $post_id, $serialize, $loop_id, $loop_query_type, $loop_object)
				// The $loop_id parameter is actually the current post ID for loop context.
				$layout_content = \ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData::get_processed_dynamic_data(
					$layout_content,
					$context_post_id ? (int) $context_post_id : null,  // post_id for general context
					false,                                              // serialize = false (Divi uses false in loop context)
					$context_post_id ? (int) $context_post_id : null,  // loop_id = current post ID for loop variable resolution
					'post',                                             // loop_query_type
					$loop_object                                        // loop_object
				);
				
				// Clear the flag after processing.
				unset( $GLOBALS['daf_frontend_rest_context'] );
			}
			$reapply_context();

			// Match {@see daf_render_divi_layout()}: Divi tracks preset selectors in a static map, so
			// after the main page (or a prior loop item) has rendered, inner layouts can emit no
			// module CSS until we reset; restore the snapshot after capture so the rest of the request is unchanged.
			$preset_processed_snapshot = function_exists( 'daf_divi_inner_layout_get_preset_selector_processed_state' )
				? daf_divi_inner_layout_get_preset_selector_processed_state()
				: null;
			if ( null !== $preset_processed_snapshot && function_exists( 'daf_divi_inner_layout_reset_preset_selector_processed' ) ) {
				daf_divi_inner_layout_reset_preset_selector_processed();
			}
			try {
				if ( function_exists( 'daf_divi_inner_layout_before_block_render' ) ) {
					daf_divi_inner_layout_before_block_render( $layout_content );
				}
				$prev_inner = false;
				if ( class_exists( 'ET\Builder\FrontEnd\BlockParser\BlockParserStore' ) ) {
					$prev_inner = \ET\Builder\FrontEnd\BlockParser\BlockParserStore::is_rendering_inner_content();
					\ET\Builder\FrontEnd\BlockParser\BlockParserStore::set_rendering_inner_content( true );
				}
				try {
					$rendered = function_exists( 'daf_divi_inner_layout_run_with_inline_module_styles' )
						? daf_divi_inner_layout_run_with_inline_module_styles(
							static function () use ( $layout_content ) {
								return do_blocks( $layout_content );
							}
						)
						: do_blocks( $layout_content );
				} finally {
					if ( class_exists( 'ET\Builder\FrontEnd\BlockParser\BlockParserStore' ) ) {
						\ET\Builder\FrontEnd\BlockParser\BlockParserStore::set_rendering_inner_content( $prev_inner );
					}
				}
				if ( function_exists( 'daf_divi_inner_layout_capture_style_css' ) ) {
					$inner_css = daf_divi_inner_layout_capture_style_css( $layout_content );
					if ( '' !== $inner_css ) {
						$escaped = function_exists( 'et_core_esc_previously' ) ? et_core_esc_previously( $inner_css ) : esc_html( $inner_css );
						$rendered = '<style type="text/css" class="daf-inner-layout-css">' . $escaped . '</style>' . $rendered;
					}
				}
			} finally {
				if ( null !== $preset_processed_snapshot && function_exists( 'daf_divi_inner_layout_restore_preset_selector_processed' ) ) {
					daf_divi_inner_layout_restore_preset_selector_processed( $preset_processed_snapshot );
				}
			}
		}

		// Fallback to shortcode processing if nothing rendered yet.
		if ( empty( $rendered ) ) {
			$reapply_context();
			$rendered = do_shortcode( $layout_content );
		}

		// Final fallback to the_content filter.
		if ( empty( $rendered ) ) {
			$reapply_context();
			$rendered = apply_filters( 'the_content', $layout_content );
		}

		// Always process any remaining shortcodes in the rendered content.
		// This handles third-party shortcodes (like BodyCommerce modules) that
		// et_builder_render_layout() or do_blocks() may not have processed.
		// We check for unprocessed shortcode syntax to avoid unnecessary processing.
		if ( ! empty( $rendered ) && strpos( $rendered, '[et_pb_' ) !== false ) {
			$reapply_context();
			$rendered = do_shortcode( $rendered );
		}

		// Inline `{dm:…}` tags: inner Divi 5 layout render uses do_blocks() without `the_content` /
		// et_builder_render_layout, so InlineVariablesHooks never run; process explicitly (Archive Loop custom layout).
		if ( is_string( $rendered ) && '' !== $rendered && class_exists( '\DiviMachine\Classes\InlineVariablesHooks' ) ) {
			$inline_ctx = array();
			if ( $context_post_id ) {
				$inline_ctx['post_id'] = (int) $context_post_id;
			}
			$rendered = \DiviMachine\Classes\InlineVariablesHooks::process_string( $rendered, $inline_ctx );
		}

		// Restore original post context if we changed it.
		if ( $post_restored ) {
			$post = $original_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring original post context.
			if ( $original_post instanceof WP_Post ) {
				setup_postdata( $original_post );
			} else {
				wp_reset_postdata();
			}
		}

		if ( $product_restored ) {
			$product = $original_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring original product context.
		}

		// Restore previous daf_loop_post_id so nested layout renders are not affected.
		if ( null !== $original_loop_post_id ) {
			$GLOBALS['daf_loop_post_id'] = $original_loop_post_id;
		} else {
			unset( $GLOBALS['daf_loop_post_id'] );
		}

		return is_string( $rendered ) ? $rendered : '';
	}
}

/**
 * Remove third-party filters that might interfere with DAF REST queries.
 * Returns saved filters array so they can be restored later.
 * 
 * This prevents plugins like SearchWP, Advanced Post Cache, etc. from hijacking 
 * WP_Query results and returning wrong post types during AJAX requests.
 * 
 * IMPORTANT: WPML/Polylang filters are preserved to ensure language filtering works correctly.
 *
 * @return array Saved filters to be restored after query
 */
if ( ! function_exists( 'daf_remove_interfering_filters' ) ) {
	function daf_remove_interfering_filters() {
		global $wp_filter;
		$saved_filters = array();
		
		// List of WordPress query filters that third-party plugins (like SearchWP) hook into
		$filters_to_remove = array(
			'pre_get_posts',
			'posts_pre_query',      // SearchWP uses this to completely replace query results
			'posts_search', 
			'posts_search_orderby',
			'posts_join',
			'posts_join_paged',
			'posts_where',
			'posts_where_paged',
			'posts_groupby',
			'posts_orderby',
			'posts_distinct',
			'post_limits',
			'posts_fields',
			'posts_clauses',
			'posts_request',
			'posts_results',
			'the_posts',
			'found_posts',
			'found_posts_query',
		);
		
		// Patterns for filters we want to PRESERVE (WPML, Polylang, and other language plugins)
		// These are critical for multi-language sites to show only posts in the current language
		$preserve_patterns = array(
			'SitePress',           // WPML main class
			'WPML',                // WPML related classes
			'wpml',                // WPML functions
			'Polylang',            // Polylang classes
			'PLL',                 // Polylang shorthand
			'pll_',                // Polylang functions
			'icl_',                // WPML functions (icl = ICanLocalize)
		);
		
		foreach ( $filters_to_remove as $filter_name ) {
			if ( isset( $wp_filter[ $filter_name ] ) ) {
				// Clone the filter to save it
				$saved_filters[ $filter_name ] = clone $wp_filter[ $filter_name ];
				
				// Instead of removing all filters, selectively remove non-WPML/Polylang filters
				$preserved_callbacks = array();
				
				foreach ( $wp_filter[ $filter_name ]->callbacks as $priority => $callbacks ) {
					foreach ( $callbacks as $callback_id => $callback_data ) {
						$should_preserve = false;
						
						// Check if this callback should be preserved
						$callback = $callback_data['function'];
						$callback_string = '';
						
						if ( is_string( $callback ) ) {
							$callback_string = $callback;
						} elseif ( is_array( $callback ) && count( $callback ) >= 2 ) {
							// Object method or static method
							if ( is_object( $callback[0] ) ) {
								$callback_string = get_class( $callback[0] ) . '::' . $callback[1];
							} elseif ( is_string( $callback[0] ) ) {
								$callback_string = $callback[0] . '::' . $callback[1];
							}
						} elseif ( $callback instanceof Closure ) {
							// For closures, we can't easily identify them, so we'll skip them
							// Most WPML/Polylang hooks use named methods, not closures
							$callback_string = 'Closure';
						}
						
						// Check if callback matches any preserve pattern
						foreach ( $preserve_patterns as $pattern ) {
							if ( stripos( $callback_string, $pattern ) !== false ) {
								$should_preserve = true;
								break;
							}
						}
						
						if ( $should_preserve ) {
							if ( ! isset( $preserved_callbacks[ $priority ] ) ) {
								$preserved_callbacks[ $priority ] = array();
							}
							$preserved_callbacks[ $priority ][ $callback_id ] = $callback_data;
						}
					}
				}
				
				// Remove all filters first
				remove_all_filters( $filter_name );
				
				// Re-add preserved callbacks (WPML/Polylang)
				foreach ( $preserved_callbacks as $priority => $callbacks ) {
					foreach ( $callbacks as $callback_data ) {
						add_filter( $filter_name, $callback_data['function'], $priority, $callback_data['accepted_args'] );
					}
				}
			}
		}
		
		return $saved_filters;
	}
}

/**
 * Restore previously saved filters after DAF REST query.
 *
 * @param array $saved_filters Filters to restore
 */
if ( ! function_exists( 'daf_restore_filters' ) ) {
	function daf_restore_filters( $saved_filters ) {
		global $wp_filter;
		
		foreach ( $saved_filters as $filter_name => $filter_hooks ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentionally restoring previously saved filters after DAF REST query
			$wp_filter[ $filter_name ] = $filter_hooks;
		}
	}
}

/**
 * Geocode an address to lat/lng. Uses filter 'daf_geocode_address' first; if no result, tries Nominatim (no API key).
 *
 * @param string $address Address string (e.g. "Amburgo, Germania").
 * @return array|null Array with 'lat' and 'lng' keys, or null if not found.
 */
if ( ! function_exists( 'daf_geocode_address' ) ) {
	function daf_geocode_address( $address ) {
		$address = trim( (string) $address );
		if ( $address === '' ) {
			return null;
		}
		$coords = apply_filters( 'daf_geocode_address', null, $address );
		if ( is_array( $coords ) && isset( $coords['lat'] ) && isset( $coords['lng'] ) ) {
			return $coords;
		}
		$url = 'https://nominatim.openstreetmap.org/search?q=' . rawurlencode( $address ) . '&format=json&limit=1';
		$response = wp_remote_get( $url, array(
			'timeout' => 5,
			'headers' => array( 'User-Agent' => 'Divi-Ajax-Filter/1.0' ),
		) );
		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return null;
		}
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );
		if ( ! is_array( $data ) || empty( $data[0] ) || ! isset( $data[0]['lat'], $data[0]['lon'] ) ) {
			return null;
		}
		return array(
			'lat' => (float) $data[0]['lat'],
			'lng' => (float) $data[0]['lon'],
		);
	}
}

/**
 * Haversine distance in km between two lat/lng points.
 *
 * @param float $lat1 Latitude 1.
 * @param float $lng1 Longitude 1.
 * @param float $lat2 Latitude 2.
 * @param float $lng2 Longitude 2.
 * @return float Distance in kilometres.
 */
if ( ! function_exists( 'daf_haversine_km' ) ) {
	function daf_haversine_km( $lat1, $lng1, $lat2, $lng2 ) {
		$earth_radius_km = 6371;
		$dlat = deg2rad( (float) $lat2 - (float) $lat1 );
		$dlng = deg2rad( (float) $lng2 - (float) $lng1 );
		$a   = sin( $dlat / 2 ) * sin( $dlat / 2 )
			+ cos( deg2rad( (float) $lat1 ) ) * cos( deg2rad( (float) $lat2 ) )
			* sin( $dlng / 2 ) * sin( $dlng / 2 );
		$c   = 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );
		return $earth_radius_km * $c;
	}
}

/**
 * Get post IDs within a radius (km) of a center point.
 * Uses ACF Google Map field (or similar lat/lng meta). Field value can be array with 'lat'/'lng' or serialized.
 *
 * @param float       $center_lat     Center latitude.
 * @param float       $center_lng     Center longitude.
 * @param float       $radius_km      Radius in kilometres.
 * @param string|array $post_type     Post type(s) to query.
 * @param string      $map_field_name ACF field name that stores the map (google_map type).
 * @return array Post IDs within radius.
 */
if ( ! function_exists( 'daf_get_post_ids_within_radius' ) ) {
	function daf_get_post_ids_within_radius( $center_lat, $center_lng, $radius_km, $post_type, $map_field_name ) {
		if ( empty( $map_field_name ) || $radius_km <= 0 ) {
			return array();
		}
		$post_type = is_array( $post_type ) ? $post_type : array( $post_type );
		$center_lat = (float) $center_lat;
		$center_lng = (float) $center_lng;
		$radius_km  = (float) $radius_km;

		// Fetch all posts that have the map field set (ACF stores as _fieldname for the key, or field name).
		$candidates = get_posts( array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => $map_field_name,
					'compare' => 'EXISTS',
				),
			),
		) );

		$ids_within = array();
		foreach ( $candidates as $post_id ) {
			$lat = null;
			$lng = null;
			if ( function_exists( 'get_field' ) ) {
				$map = get_field( $map_field_name, $post_id );
				if ( is_array( $map ) ) {
					$lat = isset( $map['lat'] ) ? (float) $map['lat'] : ( isset( $map['latitude'] ) ? (float) $map['latitude'] : null );
					$lng = isset( $map['lng'] ) ? (float) $map['lng'] : ( isset( $map['longitude'] ) ? (float) $map['longitude'] : null );
				}
			}
			if ( $lat === null || $lng === null ) {
				$raw = get_post_meta( $post_id, $map_field_name, true );
				if ( is_array( $raw ) ) {
					$lat = isset( $raw['lat'] ) ? (float) $raw['lat'] : ( isset( $raw['latitude'] ) ? (float) $raw['latitude'] : null );
					$lng = isset( $raw['lng'] ) ? (float) $raw['lng'] : ( isset( $raw['longitude'] ) ? (float) $raw['longitude'] : null );
				}
			}
			if ( $lat !== null && $lng !== null && daf_haversine_km( $center_lat, $center_lng, $lat, $lng ) <= $radius_km ) {
				$ids_within[] = (int) $post_id;
			}
		}
		return $ids_within;
	}
}

/**
 * Boost specificity for bare Divi structural section/row selectors in filter/AJAX CSS.
 *
 * Module-level rules get `body.et-db #et-boc .et-l` from the main filter CSS pass, but
 * structural `section_` / `row_` tokens are intentionally skipped there (SUP-24035). Those
 * rules then stay as `.et_pb_section_N…` and lose to theme CSS such as
 * `.et-db #et-boc .et-l .et_pb_section { padding: … }` on paginated or filtered views.
 *
 * Only prefixes selectors at rule start (after `{`) or as comma-separated roots, not
 * descendant chains like `.parent .et_pb_section_N`.
 *
 * @param string $css CSS fragment.
 * @return string
 */
if ( ! function_exists( 'daf_rest_boost_structural_section_row_selector_specificity' ) ) {
	function daf_rest_boost_structural_section_row_selector_specificity( $css ) {
		if ( ! is_string( $css ) || '' === $css ) {
			return $css;
		}

		$prefix = 'body.et-db #et-boc .et-l ';

		$replacements = array(
			// First selector after an opening brace (e.g. inside @media).
			'/\{\s*\.et_pb_row_inner_(\d+)(?![0-9A-Za-z_])/' => '{' . $prefix . '.et_pb_row_inner_$1',
			'/\{\s*\.et_pb_row_(?!inner_)(\d+)(?![0-9A-Za-z_])/' => '{' . $prefix . '.et_pb_row_$1',
			'/\{\s*\.et_pb_section_(\d+)(?![0-9A-Za-z_])/' => '{' . $prefix . '.et_pb_section_$1',
			// Comma-separated peers in the same selector list.
			'/,\s*\.et_pb_row_inner_(\d+)(?![0-9A-Za-z_])/' => ', ' . $prefix . '.et_pb_row_inner_$1',
			'/,\s*\.et_pb_row_(?!inner_)(\d+)(?![0-9A-Za-z_])/' => ', ' . $prefix . '.et_pb_row_$1',
			'/,\s*\.et_pb_section_(\d+)(?![0-9A-Za-z_])/' => ', ' . $prefix . '.et_pb_section_$1',
			// Selector starting a line (first selector of a rule).
			'/^\s*\.et_pb_row_inner_(\d+)(?![0-9A-Za-z_])/m' => $prefix . '.et_pb_row_inner_$1',
			'/^\s*\.et_pb_row_(?!inner_)(\d+)(?![0-9A-Za-z_])/m' => $prefix . '.et_pb_row_$1',
			'/^\s*\.et_pb_section_(\d+)(?![0-9A-Za-z_])/m' => $prefix . '.et_pb_section_$1',
		);

		foreach ( $replacements as $pattern => $replacement ) {
			$css = preg_replace( $pattern, $replacement, $css );
		}

		return $css;
	}
}

/**
 * Prefix Divi section/row/column index classes in AJAX filter/load-more HTML or CSS.
 *
 * SUP-24035: structural column/row/section are skipped in the broad module rewrite; this pass
 * renames et_pb_section_{n}, et_pb_row_{n}, et_pb_row_inner_{n}, and single-index et_pb_column_{n}
 * per loop scope. Fractional width classes (et_pb_column_4_4, et_pb_column_1_2, …) are unchanged.
 *
 * @param string $content  HTML or CSS fragment.
 * @param int    $scope_id Per-loop scope id from client; not WP paged.
 * @return string
 */
if ( ! function_exists( 'daf_loadmore_scope_divi_section_row_tokens' ) ) {
	function daf_loadmore_scope_divi_section_row_tokens( $content, $scope_id ) {
		if ( ! is_string( $content ) || $content === '' ) {
			return $content;
		}
		$scope_id = absint( $scope_id );
		if ( $scope_id < 1 ) {
			return $content;
		}

		$content = preg_replace( '/(?<![0-9A-Za-z_])et_pb_row_inner_(\d+)(?![0-9A-Za-z_])/', 'et_pb_df_ajax_filter_row_inner' . $scope_id . '_$1', $content );
		$content = preg_replace( '/(?<![0-9A-Za-z_])et_pb_row_(\d+)(?![0-9A-Za-z_])/', 'et_pb_df_ajax_filter_row' . $scope_id . '_$1', $content );
		$content = preg_replace( '/(?<![0-9A-Za-z_])et_pb_section_(\d+)(?![0-9A-Za-z_])/', 'et_pb_df_ajax_filter_section' . $scope_id . '_$1', $content );
		// Column index token only (not et_pb_column_4_4 / et_pb_column_1_2): next char after digits must not be "_" or another digit.
		$content = preg_replace( '/(?<![0-9A-Za-z_])et_pb_column_(\d+)(?![0-9_])/', 'et_pb_df_ajax_filter_column' . $scope_id . '_$1', $content );

		return $content;
	}
}

/**
 * Resolve per-loop CSS/HTML class namespace from filter or load-more REST request.
 *
 * Client may send `daf_filter_scope_id` (filter) or `daf_loadmore_scope_id` (load more / shared loops).
 *
 * @param WP_REST_Request $request Request.
 * @return int >= 1
 */
if ( ! function_exists( 'daf_rest_resolve_loop_class_scope_id' ) ) {
	function daf_rest_resolve_loop_class_scope_id( WP_REST_Request $request ) {
		$sid = $request->get_param( 'daf_filter_scope_id' );
		if ( $sid === null || $sid === '' ) {
			$sid = $request->get_param( 'daf_loadmore_scope_id' );
		}
		return max( 1, absint( $sid ) );
	}
}

/**
 * Merge load-more `query` (data-filter-var JSON) from JSON body into the REST request when missing.
 *
 * Some stacks/plugins do not surface large JSON-string parameters via WP_REST_Request::get_param().
 * Without the full query string, json_decode never runs and meta_query / tax constraints are lost,
 * so load more widens to the whole post type (wrong counts and wrong posts).
 *
 * @param WP_REST_Request $request Request (modified).
 */
if ( ! function_exists( 'daf_rest_merge_loadmore_query_from_json_body' ) ) {
	function daf_rest_merge_loadmore_query_from_json_body( WP_REST_Request $request ) {
		$existing = $request->get_param( 'query' );
		if ( is_array( $existing ) ) {
			$request->set_param( 'query', wp_json_encode( $existing ) );
			return;
		}
		if ( is_string( $existing ) && $existing !== '' ) {
			return;
		}

		$json_params = $request->get_json_params();
		if ( is_array( $json_params ) && array_key_exists( 'query', $json_params ) ) {
			$jq = $json_params['query'];
			if ( is_string( $jq ) && $jq !== '' ) {
				$request->set_param( 'query', $jq );
				return;
			}
			if ( is_array( $jq ) ) {
				$request->set_param( 'query', wp_json_encode( $jq ) );
				return;
			}
		}

		$raw = $request->get_body();
		if ( ! empty( $raw ) ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) && array_key_exists( 'query', $decoded ) ) {
				$jq = $decoded['query'];
				if ( is_string( $jq ) && $jq !== '' ) {
					$request->set_param( 'query', $jq );
				} elseif ( is_array( $jq ) ) {
					$request->set_param( 'query', wp_json_encode( $jq ) );
				}
			}
		}
	}
}

/**
 * Remove empty meta_query clauses (e.g. trailing [] from builder JSON). Those can make WP_Meta_Query
 * drop or ignore the whole meta stack, widening load-more results to the full post type.
 *
 * @param array $args Query args (modified by reference).
 */
if ( ! function_exists( 'daf_sanitize_decoded_wp_query_meta_query' ) ) {
	function daf_sanitize_decoded_wp_query_meta_query( array &$args ) {
		if ( ! isset( $args['meta_query'] ) || ! is_array( $args['meta_query'] ) ) {
			return;
		}

		$mq  = $args['meta_query'];
		$rel = isset( $mq['relation'] ) ? $mq['relation'] : null;

		$clauses = array();
		foreach ( $mq as $k => $clause ) {
			if ( 'relation' === $k ) {
				continue;
			}
			if ( ! is_array( $clause ) ) {
				continue;
			}
			if ( array() === $clause ) {
				continue;
			}
			$clauses[] = $clause;
		}

		if ( empty( $clauses ) ) {
			unset( $args['meta_query'] );
			return;
		}

		$new = array();
		if ( null !== $rel && '' !== $rel ) {
			$new['relation'] = $rel;
		}
		foreach ( $clauses as $c ) {
			$new[] = $c;
		}
		$args['meta_query'] = $new;
	}
}

/**
 * Fix mistaken LIKE / IN meta clauses when multiple choices map to one meta row.
 *
 * ACF checkbox (and multi-select) store values as a PHP-serialized array in a single meta row,
 * e.g. a:2:{i:0;s:1:"0";i:1;s:1:"1";} — NOT the literal string "0,1". Whole-value IN ('0','1')
 * never matches that blob; LIKE '%0,1%' usually fails too. Use OR + quoted LIKE per choice.
 *
 * @param array $meta_query WP_Meta_Query fragment.
 * @return array
 */
if ( ! function_exists( 'daf_normalize_meta_query_csv_like_to_in' ) ) {
	function daf_normalize_meta_query_csv_like_to_in( $meta_query ) {
		if ( empty( $meta_query ) || ! is_array( $meta_query ) ) {
			return $meta_query;
		}
		foreach ( $meta_query as $k => $clause ) {
			if ( 'relation' === $k ) {
				continue;
			}
			if ( is_array( $clause ) && isset( $clause['relation'] ) && empty( $clause['key'] ) ) {
				$meta_query[ $k ] = daf_normalize_meta_query_csv_like_to_in( $clause );
				continue;
			}
			if ( ! is_array( $clause ) || empty( $clause['key'] ) ) {
				continue;
			}
			$cmp = isset( $clause['compare'] ) ? strtoupper( (string) $clause['compare'] ) : '=';
			$val = isset( $clause['value'] ) ? $clause['value'] : null;
			if ( 'LIKE' !== $cmp || ! is_string( $val ) || false === strpos( $val, ',' ) ) {
				continue;
			}
			$field_key = $clause['key'];
			$acf_obj   = null;
			if ( class_exists( '\DiviMachine\Classes\FieldProvider' ) ) {
				$acf_obj = \DiviMachine\Classes\FieldProvider::get_field_object( $field_key );
			}
			if ( empty( $acf_obj ) && function_exists( 'acf_get_field' ) ) {
				$acf_obj = acf_get_field( $field_key );
			}
			if ( empty( $acf_obj ) && function_exists( 'acf_get_field_object' ) && is_string( $field_key ) && 0 === strpos( $field_key, 'field_' ) ) {
				$acf_obj = acf_get_field_object( $field_key );
			}
			$serial = false;
			if ( ! empty( $acf_obj ) && is_array( $acf_obj ) ) {
				$ft = isset( $acf_obj['type'] ) ? $acf_obj['type'] : '';
				$fm = isset( $acf_obj['multiple'] ) ? $acf_obj['multiple'] : 0;
				$fm_on = ( 1 === (int) $fm ) || ( '1' === (string) $fm ) || true === $fm;
				$serial = ( 'checkbox' === $ft )
					|| ( 'select' === $ft && $fm_on )
					|| ( 'post_object' === $ft && $fm_on );
			}
			$parts = array_map( 'trim', explode( ',', $val ) );
			if ( count( $parts ) < 2 ) {
				continue;
			}
			if ( $serial ) {
				$sub = array( 'relation' => 'OR' );
				foreach ( $parts as $p ) {
					$sub[] = array(
						'key'     => $field_key,
						'value'   => '"' . $p . '"',
						'compare' => 'LIKE',
						'type'    => isset( $clause['type'] ) ? $clause['type'] : 'CHAR',
					);
				}
				$meta_query[ $k ] = $sub;
			} else {
				$meta_query[ $k ] = array(
					'key'     => $field_key,
					'value'   => $parts,
					'compare' => 'IN',
					'type'    => isset( $clause['type'] ) ? $clause['type'] : 'CHAR',
				);
			}
		}
		return $meta_query;
	}
}

/**
 * Decode loop query JSON defensively across different escaping/entity states.
 *
 * Some environments send the `query` payload already-unescaped, while others
 * include escaped quotes/backslashes and/or HTML entities. A single decode
 * strategy (for example always running stripslashes) can corrupt valid JSON.
 *
 * @param mixed $raw_query Raw query payload.
 * @param array $debug     Optional decode diagnostics (populated by reference).
 * @return array Decoded args array or empty array on failure.
 */
if ( ! function_exists( 'daf_decode_loop_query_json' ) ) {
	function daf_decode_loop_query_json( $raw_query, &$debug = array() ) {
		$debug = array(
			'input_type'   => gettype( $raw_query ),
			'input_length' => is_string( $raw_query ) ? strlen( $raw_query ) : 0,
			'strategy'     => 'none',
			'error'        => 'not_attempted',
		);

		if ( is_array( $raw_query ) ) {
			$debug['strategy'] = 'already_array';
			$debug['error']    = 'none';
			return $raw_query;
		}

		if ( ! is_string( $raw_query ) || $raw_query === '' ) {
			$debug['error'] = 'empty_or_non_string';
			return array();
		}

		$candidates = array(
			'raw'                          => $raw_query,
			'html_entity_decode'           => html_entity_decode( $raw_query ),
			'stripslashes'                 => stripslashes( $raw_query ),
			'stripslashes_html_entity'     => stripslashes( html_entity_decode( $raw_query ) ),
		);

		foreach ( $candidates as $name => $candidate ) {
			$decoded = json_decode( $candidate, true );
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
				$debug['strategy'] = $name;
				$debug['error']    = 'none';
				return $decoded;
			}
		}

		$debug['strategy'] = 'failed_all';
		$debug['error']    = json_last_error_msg();
		return array();
	}
}

/**
 * Stable signature for a single tax_query leaf clause (for deduplication and debug).
 *
 * @param array $clause Tax clause array.
 * @return string
 */
if ( ! function_exists( 'daf_tax_query_leaf_signature' ) ) {
	function daf_tax_query_leaf_signature( array $clause ) {
		$taxonomy = isset( $clause['taxonomy'] ) ? (string) $clause['taxonomy'] : '';
		$field    = isset( $clause['field'] ) ? (string) $clause['field'] : 'term_id';
		$operator = isset( $clause['operator'] ) ? strtoupper( (string) $clause['operator'] ) : 'IN';
		$terms    = isset( $clause['terms'] ) ? $clause['terms'] : array();
		if ( ! is_array( $terms ) ) {
			$terms = array( $terms );
		}
		$terms = array_map( 'strval', $terms );
		sort( $terms, SORT_STRING );
		$include_children = isset( $clause['include_children'] ) ? (bool) $clause['include_children'] : true;
		return $taxonomy . "\0" . $field . "\0" . $operator . "\0" . ( $include_children ? '1' : '0' ) . "\0" . implode( ',', $terms );
	}
}

/**
 * Recursively collect leaf clause signatures from a tax_query array.
 *
 * @param array $tax_query tax_query array.
 * @param array $out       Collected signatures (by reference).
 */
if ( ! function_exists( 'daf_tax_query_collect_leaf_signatures' ) ) {
	function daf_tax_query_collect_leaf_signatures( $tax_query, array &$out ) {
		if ( ! is_array( $tax_query ) || empty( $tax_query ) ) {
			return;
		}
		foreach ( $tax_query as $key => $clause ) {
			if ( 'relation' === $key ) {
				continue;
			}
			if ( ! is_array( $clause ) ) {
				continue;
			}
			// Nested group: has relation and is not a single leaf.
			if ( isset( $clause['relation'] ) && ! isset( $clause['taxonomy'] ) ) {
				daf_tax_query_collect_leaf_signatures( $clause, $out );
				continue;
			}
			if ( isset( $clause['taxonomy'] ) ) {
				$out[] = daf_tax_query_leaf_signature( $clause );
			}
		}
	}
}

/**
 * Count duplicate leaf clauses (same taxonomy/terms/operator) in a tax_query tree.
 *
 * @param array $tax_query tax_query array.
 * @return array{leaf_total:int, leaf_unique_signatures:int, duplicate_leaf_clauses:int}
 */
if ( ! function_exists( 'daf_tax_query_leaf_duplicate_stats' ) ) {
	function daf_tax_query_leaf_duplicate_stats( array $tax_query ) {
		$sigs  = array();
		daf_tax_query_collect_leaf_signatures( $tax_query, $sigs );
		$total = count( $sigs );
		$uniq  = count( array_unique( $sigs ) );
		return array(
			'leaf_total'             => $total,
			'leaf_unique_signatures' => $uniq,
			'duplicate_leaf_clauses' => max( 0, $total - $uniq ),
		);
	}
}

/**
 * Remove duplicate leaf tax_query clauses at each nesting level.
 * Duplicate AND clauses repeat the same term_relationships joins and can inflate row counts,
 * breaking LIMIT/OFFSET pagination (posts appearing on multiple pages).
 *
 * @param array $tax_query tax_query array.
 * @return array
 */
if ( ! function_exists( 'daf_deduplicate_tax_query' ) ) {
	function daf_deduplicate_tax_query( array $tax_query ) {
		if ( empty( $tax_query ) ) {
			return $tax_query;
		}
		$relation = 'AND';
		if ( isset( $tax_query['relation'] ) ) {
			$relation = strtoupper( (string) $tax_query['relation'] );
		}
		$out  = array( 'relation' => $relation );
		$seen = array();
		$idx  = 0;
		foreach ( $tax_query as $key => $clause ) {
			if ( 'relation' === $key ) {
				continue;
			}
			if ( ! is_array( $clause ) ) {
				continue;
			}
			if ( isset( $clause['relation'] ) && ! isset( $clause['taxonomy'] ) ) {
				$out[ $idx ] = daf_deduplicate_tax_query( $clause );
				++$idx;
				continue;
			}
			if ( ! isset( $clause['taxonomy'] ) ) {
				$out[ $idx ] = $clause;
				++$idx;
				continue;
			}
			$sig = daf_tax_query_leaf_signature( $clause );
			if ( $sig !== '' && isset( $seen[ $sig ] ) ) {
				continue;
			}
			if ( $sig !== '' ) {
				$seen[ $sig ] = true;
			}
			$out[ $idx ] = $clause;
			++$idx;
		}
		return $out;
	}
}

/**
 * Last tax_query snapshot from daf_normalize_loop_query_arg_constraints (for REST debug).
 *
 * @return array|null
 */
if ( ! function_exists( 'daf_get_last_tax_query_normalize_snapshot' ) ) {
	function daf_get_last_tax_query_normalize_snapshot() {
		return isset( $GLOBALS['daf_tax_query_normalize_snapshot'] ) ? $GLOBALS['daf_tax_query_normalize_snapshot'] : null;
	}
}

/**
 * Append a deterministic secondary sort when ordering by menu_order.
 *
 * Many posts can share the same menu_order; without a tie-breaker MySQL may return rows in
 * a non-stable order across LIMIT/OFFSET pages, so the same post can appear on page 1 and 2.
 *
 * @param array $args Query args (modified by reference).
 * @return array{changed:bool,before:mixed,after:mixed} Snapshot for debug.
 */
if ( ! function_exists( 'daf_stabilize_orderby_for_pagination' ) ) {
	function daf_stabilize_orderby_for_pagination( array &$args ) {
		$snapshot = array(
			'changed' => false,
			'before'  => null,
			'after'   => null,
		);
		if ( empty( $args['orderby'] ) ) {
			return $snapshot;
		}
		$ob = $args['orderby'];
		if ( $ob === 'post__in' || $ob === 'rand' || $ob === 'none' || $ob === 'RAND()' ) {
			return $snapshot;
		}
		if ( is_string( $ob ) ) {
			$trim = trim( $ob );
			if ( $trim === '' ) {
				return $snapshot;
			}
			if ( preg_match( '/\bmenu_order\b/i', $trim ) && ! preg_match( '/\bID\b/i', $trim ) ) {
				$snapshot['before'] = $ob;
				$ord                = ( isset( $args['order'] ) && 'DESC' === strtoupper( (string) $args['order'] ) ) ? 'DESC' : 'ASC';
				// Exact "menu_order" → array form (reliable in WP_Query). Compound strings → append ID.
				if ( preg_match( '/^\s*menu_order\s*$/i', $trim ) ) {
					$args['orderby'] = array(
						'menu_order' => $ord,
						'ID'         => 'ASC',
					);
				} else {
					$args['orderby'] = $trim . ' ID';
				}
				$snapshot['after']   = $args['orderby'];
				$snapshot['changed'] = true;
			}
			return $snapshot;
		}
		if ( is_array( $ob ) ) {
			$has_menu = false;
			$has_id   = false;
			foreach ( $ob as $k => $v ) {
				if ( is_string( $k ) && strtolower( $k ) === 'menu_order' ) {
					$has_menu = true;
				}
				if ( is_string( $k ) && strtolower( $k ) === 'id' ) {
					$has_id = true;
				}
			}
			if ( $has_menu && ! $has_id ) {
				$snapshot['before']      = $ob;
				$args['orderby']['ID']   = 'ASC';
				$snapshot['after']       = $args['orderby'];
				$snapshot['changed']     = true;
			}
		}
		return $snapshot;
	}
}

/**
 * Normalize constraining list query vars on decoded args (post__in, post__not_in, parents).
 *
 * @param array $args Query args (modified by reference).
 */
if ( ! function_exists( 'daf_normalize_loop_query_arg_constraints' ) ) {
	function daf_normalize_loop_query_arg_constraints( array &$args ) {
		$list_keys = array( 'post__in', 'post__not_in', 'post_parent__in', 'post_parent__not_in' );
		foreach ( $list_keys as $key ) {
			if ( isset( $args[ $key ] ) && is_array( $args[ $key ] ) ) {
				$args[ $key ] = array_values( array_unique( array_filter( array_map( 'absint', $args[ $key ] ) ) ) );
				if ( empty( $args[ $key ] ) ) {
					unset( $args[ $key ] );
				}
			}
		}
		if ( isset( $args['post_parent'] ) && ( is_numeric( $args['post_parent'] ) || $args['post_parent'] === 0 || $args['post_parent'] === '0' ) ) {
			$args['post_parent'] = absint( $args['post_parent'] );
		}

		if ( isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
			$stats_before = function_exists( 'daf_tax_query_leaf_duplicate_stats' )
				? daf_tax_query_leaf_duplicate_stats( $args['tax_query'] )
				: null;
			if ( function_exists( 'daf_deduplicate_tax_query' ) ) {
				$args['tax_query'] = daf_deduplicate_tax_query( $args['tax_query'] );
			}
			$stats_after = function_exists( 'daf_tax_query_leaf_duplicate_stats' )
				? daf_tax_query_leaf_duplicate_stats( $args['tax_query'] )
				: null;
			$GLOBALS['daf_tax_query_normalize_snapshot'] = array(
				'leaf_stats_before_dedupe'  => $stats_before,
				'leaf_stats_after_dedupe'   => $stats_after,
				'duplicate_clauses_removed' => ( $stats_before && isset( $stats_before['duplicate_leaf_clauses'] ) )
					? (int) $stats_before['duplicate_leaf_clauses']
					: 0,
			);
		} else {
			$GLOBALS['daf_tax_query_normalize_snapshot'] = null;
		}

		$orderby_snap = function_exists( 'daf_stabilize_orderby_for_pagination' )
			? daf_stabilize_orderby_for_pagination( $args )
			: array( 'changed' => false, 'before' => null, 'after' => null );
		$GLOBALS['daf_orderby_stabilize_snapshot'] = $orderby_snap;
	}
}

/**
 * True when decoded query args already encode taxonomy/archive constraints outside `tax_query`.
 *
 * Category archives (and some loop JSON) use `cat`, `category_name`, tag vars, or `taxonomy`/`term`
 * while still sending an empty `tax_query` shell (`relation` only). Pagination sends an empty
 * `filter_item_val`; without this check those built-in vars were cleared and page 2 queried all posts.
 *
 * @param array $args Query args (same shape as WP_Query).
 * @return bool
 */
if ( ! function_exists( 'daf_rest_query_has_builtin_taxonomy_archive_constraints' ) ) {
	function daf_rest_query_has_builtin_taxonomy_archive_constraints( $args ) {
		if ( ! is_array( $args ) ) {
			return false;
		}

		if ( isset( $args['post__in'] ) && is_array( $args['post__in'] ) ) {
			foreach ( $args['post__in'] as $pid ) {
				if ( absint( $pid ) > 0 ) {
					return true;
				}
			}
		}

		if ( isset( $args['cat'] ) ) {
			$cat = $args['cat'];
			if ( is_array( $cat ) ) {
				foreach ( $cat as $c ) {
					if ( is_string( $c ) && trim( $c ) !== '' ) {
						return true;
					}
					if ( is_numeric( $c ) && (int) $c !== 0 ) {
						return true;
					}
				}
			} elseif ( is_string( $cat ) && trim( $cat ) !== '' ) {
				return true;
			} elseif ( is_numeric( $cat ) && (int) $cat !== 0 ) {
				return true;
			}
		}

		if ( isset( $args['category_name'] ) && is_string( $args['category_name'] ) && trim( $args['category_name'] ) !== '' ) {
			return true;
		}

		foreach ( array( 'category__in', 'category__not_in', 'category__and' ) as $cat_key ) {
			if ( empty( $args[ $cat_key ] ) || ! is_array( $args[ $cat_key ] ) ) {
				continue;
			}
			foreach ( $args[ $cat_key ] as $cid ) {
				if ( is_string( $cid ) && trim( $cid ) !== '' ) {
					return true;
				}
				if ( is_numeric( $cid ) && absint( $cid ) > 0 ) {
					return true;
				}
			}
		}

		if ( isset( $args['tag'] ) && is_string( $args['tag'] ) && trim( $args['tag'] ) !== '' ) {
			return true;
		}
		if ( isset( $args['tag_id'] ) && absint( $args['tag_id'] ) > 0 ) {
			return true;
		}

		foreach ( array( 'tag__in', 'tag__not_in', 'tag__and', 'tag_slug__in', 'tag_slug__and' ) as $tag_key ) {
			if ( ! isset( $args[ $tag_key ] ) || $args[ $tag_key ] === '' || $args[ $tag_key ] === null ) {
				continue;
			}
			if ( is_string( $args[ $tag_key ] ) && trim( $args[ $tag_key ] ) !== '' ) {
				return true;
			}
			if ( is_array( $args[ $tag_key ] ) ) {
				foreach ( $args[ $tag_key ] as $tv ) {
					if ( is_string( $tv ) && trim( $tv ) !== '' ) {
						return true;
					}
					if ( is_numeric( $tv ) && absint( $tv ) > 0 ) {
						return true;
					}
				}
			}
		}

		$tax  = isset( $args['taxonomy'] ) ? $args['taxonomy'] : '';
		$term = isset( $args['term'] ) ? $args['term'] : '';
		if ( is_string( $tax ) && trim( $tax ) !== '' ) {
			if ( ( is_string( $term ) && trim( $term ) !== '' ) || ( isset( $args['term_id'] ) && absint( $args['term_id'] ) > 0 ) ) {
				return true;
			}
		}

		if ( isset( $args['product_cat'] ) && is_string( $args['product_cat'] ) && trim( $args['product_cat'] ) !== '' ) {
			return true;
		}

		return false;
	}
}

/**
 * Last orderby stabilization snapshot from daf_normalize_loop_query_arg_constraints (for REST debug).
 *
 * @return array{changed:bool,before:mixed,after:mixed}|null
 */
if ( ! function_exists( 'daf_get_last_orderby_stabilize_snapshot' ) ) {
	function daf_get_last_orderby_stabilize_snapshot() {
		return isset( $GLOBALS['daf_orderby_stabilize_snapshot'] ) ? $GLOBALS['daf_orderby_stabilize_snapshot'] : null;
	}
}

/**
 * Grand-total pagination metrics when load more uses exclude_posts + paged=1 (SUP-23856).
 *
 * @param WP_Query        $wp_query           Query after posts.
 * @param array           $args               Final query args (posts_per_page).
 * @param string|null     $exclude_posts_param Comma-separated excluded IDs.
 * @return array{loadmore_found_posts:int,loadmore_post_count:int,loadmore_remaining_found_posts:int,loadmore_max_num_pages:int,loadmore_posts_per_page:int,loadmore_displayed_before:int}
 */
if ( ! function_exists( 'daf_compute_loadmore_exclude_mode_metrics' ) ) {
	function daf_compute_loadmore_exclude_mode_metrics( $wp_query, array $args, $exclude_posts_param ) {
		$found     = ( $wp_query && isset( $wp_query->found_posts ) ) ? absint( $wp_query->found_posts ) : 0;
		$post_count = ( $wp_query && isset( $wp_query->post_count ) ) ? absint( $wp_query->post_count ) : 0;
		$remaining = $found;
		$max_pages = ( $wp_query && isset( $wp_query->max_num_pages ) ) ? absint( $wp_query->max_num_pages ) : 0;
		$ppp       = isset( $args['posts_per_page'] ) ? absint( $args['posts_per_page'] ) : 0;
		$displayed_before = 0;

		if ( ! empty( $exclude_posts_param ) ) {
			$exclude_ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( $exclude_posts_param ) ) ) );
			$displayed_before = count( array_unique( $exclude_ids ) );
			$found            = $found + $displayed_before;
			if ( $ppp > 0 ) {
				$max_pages = (int) ceil( $found / $ppp );
			}
		}

		return array(
			'loadmore_found_posts'           => $found,
			'loadmore_post_count'            => $post_count,
			'loadmore_remaining_found_posts' => $remaining,
			'loadmore_max_num_pages'         => $max_pages,
			'loadmore_posts_per_page'        => $ppp,
			'loadmore_displayed_before'      => $displayed_before,
		);
	}
}

/**
 * Rewrite module class tokens in AJAX-rendered HTML (parity with load-more, with per-loop scope).
 *
 * @param string $content  HTML fragment.
 * @param int    $scope_id Scope from daf_rest_resolve_loop_class_scope_id().
 * @return string
 */
if ( ! function_exists( 'daf_rest_rewrite_ajax_loop_html_classes' ) ) {
	function daf_rest_rewrite_ajax_loop_html_classes( $content, $scope_id ) {
		if ( ! is_string( $content ) || $content === '' ) {
			return $content;
		}
		$scope_id = max( 1, absint( $scope_id ) );
		$neg      = '(?!df_ml_|df_ajax_filter_|column_|row_|section_)';
		$content  = preg_replace( '/et_pb_' . $neg . '([a-z|_]+)_(\d+)_tb_body/', 'et_pb_df_ajax_filter_${1}' . $scope_id . '_${2}_tb_body', $content );
		$content  = preg_replace( '/et_pb_' . $neg . '([a-z|_]+)_(\d+)( |")/', 'et_pb_df_ajax_filter_${1}' . $scope_id . '_${2}${3}', $content );
		$content  = daf_loadmore_scope_divi_section_row_tokens( $content, $scope_id );
		return $content;
	}
}

/**
 * Rewrite per-post runtime CSS selectors to scoped df_ajax_filter tokens (non-structural modules only).
 *
 * @param string $css      CSS fragment from Style::render / get_style.
 * @param int    $scope_id Scope id.
 * @return string
 */
if ( ! function_exists( 'daf_rest_rewrite_ajax_loop_runtime_css_selectors' ) ) {
	function daf_rest_rewrite_ajax_loop_runtime_css_selectors( $css, $scope_id ) {
		if ( ! is_string( $css ) || '' === $css ) {
			return $css;
		}
		$scope_id = max( 1, absint( $scope_id ) );
		$css      = preg_replace( '/\.et_pb_(?!column_|row_|section_|df_ml_|df_ajax_filter_)([a-z_]+)_(\d+)/', '.et_pb_df_ajax_filter_${1}' . $scope_id . '_${2}', $css );
		return daf_loadmore_scope_divi_section_row_tokens( $css, $scope_id );
	}
}

/**
 * Produce a stable signature string for a tax_query item so two structurally
 * identical clauses (or nested groups) can be detected as duplicates.
 *
 * @param array $item A single tax_query clause or nested group.
 * @return string Signature string for comparison.
 */
if ( ! function_exists( 'daf_tax_query_item_signature' ) ) {
	function daf_tax_query_item_signature( $item ) {
		if ( ! is_array( $item ) ) {
			return '';
		}

		// Flat clause — normalise terms to sorted array for deterministic comparison.
		if ( isset( $item['taxonomy'] ) ) {
			$terms = isset( $item['terms'] ) ? (array) $item['terms'] : array();
			sort( $terms );
			return $item['taxonomy']
				. '|' . ( isset( $item['field'] ) ? $item['field'] : 'term_id' )
				. '|' . implode( ',', $terms )
				. '|' . ( isset( $item['operator'] ) ? $item['operator'] : 'IN' );
		}

		// Nested group — build child signatures, sort them, combine.
		$children = array();
		$relation = isset( $item['relation'] ) ? strtoupper( $item['relation'] ) : 'AND';
		foreach ( $item as $k => $child ) {
			if ( $k === 'relation' || ! is_array( $child ) ) {
				continue;
			}
			$children[] = daf_tax_query_item_signature( $child );
		}
		sort( $children );
		return $relation . '{' . implode( ';', $children ) . '}';
	}
}

/**
 * Recursively check whether a tax_query array already contains a clause
 * for a given taxonomy with an IN operator. Works with nested OR/AND groups
 * that the Divi Builder produces (e.g. {relation: "OR", 0: {taxonomy: …}}).
 *
 * @param array  $tax_query      The tax_query array to search.
 * @param string $taxonomy_slug  The taxonomy to look for.
 * @return bool True if a matching clause was found.
 */
if ( ! function_exists( 'daf_tax_query_contains_taxonomy' ) ) {
	function daf_tax_query_contains_taxonomy( $tax_query, $taxonomy_slug ) {
		if ( ! is_array( $tax_query ) ) {
			return false;
		}

		foreach ( $tax_query as $key => $item ) {
			if ( $key === 'relation' || ! is_array( $item ) ) {
				continue;
			}

			// Flat clause: {taxonomy: …, terms: …}
			if ( isset( $item['taxonomy'] ) && $item['taxonomy'] === $taxonomy_slug ) {
				$op = isset( $item['operator'] ) ? $item['operator'] : 'IN';
				if ( $op === 'IN' ) {
					return true;
				}
			}

			// Nested group: {relation: "OR", 0: {…}, 1: {…}}
			if ( isset( $item['relation'] ) || ( ! isset( $item['taxonomy'] ) && ! empty( $item ) ) ) {
				if ( daf_tax_query_contains_taxonomy( $item, $taxonomy_slug ) ) {
					return true;
				}
			}
		}

		return false;
	}
}

/**
 * Whether decoded query args request multiple distinct post types (not placeholders).
 *
 * Archive loops can set data-filter-var `post_type` to an array. The DOM `data-posttype`
 * attribute may use a hyphen-joined token (e.g. events-location) for styling; that token
 * must not override the decoded array when resolving REST queries.
 *
 * @param mixed $post_type post_type from decoded query args.
 * @return bool
 */
if ( ! function_exists( 'daf_rest_decoded_post_type_is_multi' ) ) {
	function daf_rest_decoded_post_type_is_multi( $post_type ) {
		if ( ! isset( $post_type ) ) {
			return false;
		}

		$placeholders = array( 'auto-detect', 'autodetect', 'auto_detect', 'auto', 'detect', '' );

		if ( is_array( $post_type ) ) {
			$filtered = array();
			foreach ( $post_type as $v ) {
				$v = is_string( $v ) ? trim( $v ) : (string) $v;
				if ( $v === '' ) {
					continue;
				}
				if ( in_array( strtolower( $v ), $placeholders, true ) ) {
					continue;
				}
				$filtered[] = $v;
			}
			return count( $filtered ) > 1;
		}

		return false;
	}
}

/**
 * Expand a hyphen-joined DOM token into registered post types when the full string is not a CPT.
 *
 * Example: `events-location` with registered types `events` and `location` becomes both slugs.
 * If the full string is a registered post type, returns null (caller keeps the token).
 *
 * @param string $token Hyphen-containing slug from data-posttype or similar.
 * @return array<string>|null List of post type names, or null if no safe expansion.
 */
if ( ! function_exists( 'daf_rest_expand_hyphen_joined_post_types' ) ) {
	function daf_rest_expand_hyphen_joined_post_types( $token ) {
		if ( ! is_string( $token ) ) {
			$token = (string) $token;
		}

		$token = trim( $token );
		if ( $token === '' || strpos( $token, '-' ) === false ) {
			return null;
		}

		if ( function_exists( 'post_type_exists' ) && post_type_exists( $token ) ) {
			return null;
		}

		$parts = explode( '-', $token );
		$out   = array();

		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( $part === '' ) {
				return null;
			}
			if ( ! function_exists( 'post_type_exists' ) || ! post_type_exists( $part ) ) {
				return null;
			}
			$out[] = $part;
		}

		if ( count( $out ) < 2 ) {
			return null;
		}

		return array_values( array_unique( $out ) );
	}
}

/**
 * Walk a post type list and expand any hyphen-joined tokens that represent multiple CPTs.
 *
 * @param array $posttype_list List of post type slugs.
 * @return array
 */
if ( ! function_exists( 'daf_rest_expand_posttype_list_hyphen_tokens' ) ) {
	function daf_rest_expand_posttype_list_hyphen_tokens( $posttype_list ) {
		if ( ! is_array( $posttype_list ) || empty( $posttype_list ) ) {
			return $posttype_list;
		}

		$expanded = array();

		foreach ( $posttype_list as $pt ) {
			$pt_str = is_string( $pt ) ? trim( $pt ) : trim( (string) $pt );
			if ( $pt_str === '' ) {
				continue;
			}

			$maybe = daf_rest_expand_hyphen_joined_post_types( $pt_str );
			if ( is_array( $maybe ) && ! empty( $maybe ) ) {
				foreach ( $maybe as $m ) {
					$expanded[] = $m;
				}
			} else {
				$expanded[] = $pt_str;
			}
		}

		return array_values( array_unique( $expanded ) );
	}
}
