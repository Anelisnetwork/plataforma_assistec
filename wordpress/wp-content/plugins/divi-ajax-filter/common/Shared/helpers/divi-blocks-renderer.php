<?php
/**
 * Helper functions for rendering Divi layouts with do_blocks
 * and preventing CSS/HTML class conflicts by renaming module identifiers.
 *
 * @package Divi Ajax Filter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData;

/**
 * Render a Divi/Gutenberg layout with do_blocks and apply class/CSS renaming
 * to prevent conflicts when the same layout is used multiple times.
 *
 * @param string   $post_content    The post content to render (typically from get_post()->post_content).
 * @param bool     $use_divi_styles Whether to capture and rename Divi styles (true for Divi modules, false for Gutenberg blocks).
 * @param int|null $context_post_id Optional. The post ID to use for dynamic content context (for loop rendering).
 * @return array Array with 'html' and 'styles' keys containing the rendered and renamed content.
 */
function daf_render_divi_layout( $post_content, $use_divi_styles = true, $context_post_id = null ) {
	if ( empty( $post_content ) ) {
		return array(
			'html'   => '',
			'styles' => '',
		);
	}

	global $post;
	$original_post = $post;
	$post_restored = false;

	// If a context post ID is provided, set up the post context for dynamic data.
	// This ensures Divi 5 dynamic content uses the correct post for ACF/meta fields.
	if ( $context_post_id ) {
		$context_post = get_post( $context_post_id );
		if ( $context_post instanceof WP_Post ) {
			$post = $context_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required for dynamic content context.
			setup_postdata( $context_post );
			$post_restored = true;
		}
	}

	// Check if this is Divi 5 block content with dynamic data.
	$is_divi5_content = strpos( $post_content, '<!-- wp:divi' ) !== false;
	$has_dynamic_data = strpos( $post_content, '$variable(' ) !== false;

	// For Divi 5 content with dynamic data, we need to manually process the dynamic content
	// BEFORE calling do_blocks(), because BlockParser only processes dynamic data when
	// the content is being filtered through 'the_content' or 'et_builder_render_layout' filters.
	// When we call do_blocks() directly, those filters aren't active.
	if ( $is_divi5_content && $has_dynamic_data && class_exists( 'ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData' ) ) {
		// Get the loop object for dynamic data resolution.
		$loop_object = $context_post_id ? get_post( $context_post_id ) : null;

		// Divi's get_processed_dynamic_data signature:
		// get_processed_dynamic_data($content, $post_id, $serialize, $loop_id, $loop_query_type, $loop_object)
		// The $loop_id parameter is actually the current post ID for loop context.
		$post_content = DynamicData::get_processed_dynamic_data(
			$post_content,
			$context_post_id ? (int) $context_post_id : null, // post_id for general context.
			false,                                             // serialize = false (Divi uses false in loop context).
			$context_post_id ? (int) $context_post_id : null, // loop_id = current post ID for loop variable resolution.
			'post',                                            // loop_query_type.
			$loop_object                                       // loop_object.
		);
	}

	$layout_content = do_blocks( $post_content );

	// Restore original post context if we changed it.
	if ( $post_restored ) {
		$post = $original_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring original post context.
		if ( $original_post instanceof WP_Post ) {
			setup_postdata( $original_post );
		} else {
			wp_reset_postdata();
		}
	}

	$layout_content = daf_clean_layout_classes( $layout_content );

	$post_styles = '';

	if ( $use_divi_styles && class_exists( 'ET\Builder\FrontEnd\Module\Style' ) ) {
		$post_styles = \ET\Builder\FrontEnd\Module\Style::render( 'default', 'module' );
		\ET\Builder\FrontEnd\Module\Style::reset();

		if ( ! empty( $post_styles ) ) {
			$post_styles = daf_clean_layout_styles( $post_styles );
		}
	}

	return array(
		'html'   => $layout_content,
		'styles' => $post_styles,
	);
}

/**
 * Rename et_pb_* class names in HTML to prevent conflicts.
 *
 * Renames classes like:
 * - et_pb_text_0 -> et_pb_df_ajax_filter_text_0
 * - et_pb_row_0_tb_body -> et_pb_df_ajax_filter_row_0_tb_body
 *
 * @param string $html The HTML content to process.
 * @return string The HTML with renamed classes.
 */
function daf_clean_layout_classes( $html ) {
	if ( empty( $html ) || ! is_string( $html ) ) {
		return $html;
	}

	$html = preg_replace(
		'/et_pb_([a-z_]+)_(\d+)_tb_body/',
		'et_pb_df_ajax_filter_${1}_${2}_tb_body',
		$html
	);

	// Rename generic module instance classes while being careful about boundaries (space, quote, >, or end).
	$html = preg_replace(
		'/et_pb_([a-z_]+)_(\d+)(?=(?:[ "\'>]))/',
		'et_pb_df_ajax_filter_${1}_${2}',
		$html
	);

	return $html;
}

/**
 * Rename et_pb_* CSS selectors to match renamed HTML classes.
 *
 * Renames selectors like:
 * - .et_pb_text_0 -> .et_pb_df_ajax_filter_text_0
 * - .et_pb_row_0.et_pb_row -> .et_pb_df_ajax_filter_row_0.et_pb_row
 *
 * @param string $css The CSS content to process.
 * @return string The CSS with renamed selectors.
 */
function daf_clean_layout_styles( $css ) {
	if ( empty( $css ) || ! is_string( $css ) ) {
		return $css;
	}

	$css = preg_replace(
		'/\.et_pb_([a-z_]+)_(\d+)/',
		'.et_pb_df_ajax_filter_${1}_${2}',
		$css
	);

	return $css;
}

/**
 * Output rendered layout HTML with optional SVG-safe output.
 *
 * @param string $html The HTML content to output.
 * @return void
 */
function daf_output_layout_html( $html ) {
	if ( empty( $html ) ) {
		return;
	}

	// Output (respecting SVG-safe output function if present).
	if ( ! function_exists( 'de_safe_output_svg' ) ) {
		echo wp_kses_post( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via de_safe_output_svg
		echo de_safe_output_svg( $html );
	}
}

/**
 * Output rendered layout styles.
 *
 * @param string $styles The CSS styles to output.
 * @return void
 */
function daf_output_layout_styles( $styles ) {
	if ( empty( $styles ) ) {
		return;
	}

	echo sprintf( '<style type="text/css">%s</style>', esc_html( $styles ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
