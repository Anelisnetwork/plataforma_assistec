<?php
/**
 * WPML String Translation for Blocks Ajax Filter Pro (Gutenberg extension hooks).
 *
 * The Pro package does not ship separate block render.php files; it augments the free
 * blocks via `daf_*` filters. This file registers/translates strings emitted only
 * through those Pro filters (after priority 10 callbacks).
 *
 * @package Divi_Ajax_Filter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'de_daf_wpml_register_and_translate' ) ) {
	return;
}

/**
 * Radio list "Show more" / "Show less" — Pro sets defaults when attributes are empty.
 *
 * Runs at priority 100 so it runs after Pro callbacks (priority 10).
 */
add_filter(
	'daf_filter_posts_item_render_radio_limit_show_more_text',
	static function ( $text, $radio_more_attr ) {
		$text        = (string) $text;
		$raw_attr    = isset( $radio_more_attr ) ? trim( (string) $radio_more_attr ) : '';
		$key_segment = '' === $raw_attr ? 'default_show_more' : 'custom|' . md5( $text );
		$name        = 'blocks_pro|gutenberg|radio_limit|' . $key_segment;
		return de_daf_wpml_register_and_translate( 'Divi Machine - Filter Posts Item', $name, $text );
	},
	100,
	2
);

add_filter(
	'daf_filter_posts_item_render_radio_limit_show_less_text',
	static function ( $text, $radio_less_attr ) {
		$text        = (string) $text;
		$raw_attr    = isset( $radio_less_attr ) ? trim( (string) $radio_less_attr ) : '';
		$key_segment = '' === $raw_attr ? 'default_show_less' : 'custom|' . md5( $text );
		$name        = 'blocks_pro|gutenberg|radio_limit|' . $key_segment;
		return de_daf_wpml_register_and_translate( 'Divi Machine - Filter Posts Item', $name, $text );
	},
	100,
	2
);
