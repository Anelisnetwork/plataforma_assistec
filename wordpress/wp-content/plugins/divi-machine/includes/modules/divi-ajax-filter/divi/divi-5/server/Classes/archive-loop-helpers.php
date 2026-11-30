<?php
/**
 * Map marker helpers for Divi 5 Archive Loop (shared with Divi Machine packaging).
 *
 * @package Divi_Ajax_Filter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'dmach_get_archive_loop_map_value_for_post' ) ) {
	/**
	 * Get the map/location custom field value for a single post in the Archive Loop map markers array.
	 *
	 * Uses {@see \DiviMachine\Classes\FieldProvider} when available (ACF, Meta Box, etc.), like other
	 * machine AJAX paths; otherwise falls back to {@see get_field()} for ACF.
	 *
	 * @param string         $field_key ACF/SCF field name or key, or the Divi Machine map option value.
	 * @param int|\WP_Post   $post      Post ID or post object for this marker.
	 * @return mixed  Field value (e.g. ACF `google_map` array) or null/empty.
	 */
	function dmach_get_archive_loop_map_value_for_post( $field_key, $post ) {
		if ( ! is_string( $field_key ) || '' === $field_key || 'none' === $field_key ) {
			return null;
		}
		$post_id = $post instanceof \WP_Post ? (int) $post->ID : (int) $post;
		if ( $post_id < 1 ) {
			return null;
		}

		$value = null;
		if ( class_exists( '\DiviMachine\Classes\FieldProvider' ) ) {
			$value = \DiviMachine\Classes\FieldProvider::get_field( $field_key, $post_id, 'post' );
		}

		// Google Map fields are ACF (or SCF) types: if the active provider is e.g. Meta Box, FieldProvider
		// returns null even when ACF stores the data — fall back to ACF get_field.
		if ( ( null === $value || false === $value || '' === $value ) && function_exists( 'get_field' ) ) {
			$value = get_field( $field_key, $post_id );
		}

		return $value;
	}
}

if ( ! function_exists( 'dmach_prepare_archive_loop_map_array_entry' ) ) {
	/**
	 * Build a map marker array for Archive Loop / divi-filter.js: must include `lat` and `lng` (strings or numbers)
	 * for {@see \DEAF\Modules\ArchiveLoop\Renderer} output, and may include other keys from the field.
	 *
	 * @param mixed $value Raw value from ACF (google_map array) or empty.
	 * @return array Normalized marker row (possibly empty; never null).
	 */
	function dmach_prepare_archive_loop_map_array_entry( $value ) {
		if ( ! is_array( $value ) || $value === array() ) {
			return array();
		}

		$lat = null;
		$lng = null;
		if ( isset( $value['lat'] ) && '' !== $value['lat'] && null !== $value['lat'] ) {
			$lat = $value['lat'];
		} elseif ( isset( $value['Lat'] ) && '' !== $value['Lat'] && null !== $value['Lat'] ) {
			$lat = $value['Lat'];
		}
		if ( isset( $value['lng'] ) && '' !== $value['lng'] && null !== $value['lng'] ) {
			$lng = $value['lng'];
		} elseif ( isset( $value['long'] ) && '' !== $value['long'] && null !== $value['long'] ) {
			$lng = $value['long'];
		} elseif ( isset( $value['Lng'] ) && '' !== $value['Lng'] && null !== $value['Lng'] ) {
			$lng = $value['Lng'];
		}

		$out = $value;
		if ( null !== $lat && null !== $lng && ( is_numeric( $lat ) || is_numeric( (string) $lat ) ) && ( is_numeric( $lng ) || is_numeric( (string) $lng ) ) ) {
			$out['lat'] = (string) $lat;
			$out['lng'] = (string) $lng;
		} else {
			// No valid pair; return empty so JS does not get partial keys.
			return array();
		}
		return $out;
	}
}

if ( ! function_exists( 'dmach_divi_post_meta_key_from_variable_payload' ) ) {
	/**
	 * Get the ACF / custom field *name* Divi encodes in a $variable( … )$ payload (decoded array).
	 *
	 * @param array $decoded Output shape matches {@see \ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData::get_data_value()}.
	 * @return string|null Field name/key, or null.
	 */
	function dmach_divi_post_meta_key_from_variable_payload( array $decoded ) {
		$type = isset( $decoded['type'] ) ? (string) $decoded['type'] : '';
		if ( 'content' !== $type ) {
			return null;
		}
		$value    = isset( $decoded['value'] ) && is_array( $decoded['value'] ) ? $decoded['value'] : array();
		$name     = isset( $value['name'] ) ? (string) $value['name'] : '';
		$settings = isset( $value['settings'] ) && is_array( $value['settings'] ) ? $value['settings'] : array();

		// "Custom Field" option (post_meta_key) in Divi 5.
		if ( 'post_meta_key' === $name ) {
			$selected = isset( $settings['select_meta_key'] ) ? (string) $settings['select_meta_key'] : '';
			if ( 'custom_meta_manual_custom_field_value' === $selected && ! empty( $settings['meta_key'] ) ) {
				return (string) $settings['meta_key'];
			}
			if ( is_string( $selected ) && '' !== $selected && 0 === strpos( $selected, 'custom_meta_' ) ) {
				return (string) str_replace( 'custom_meta_', '', $selected );
			}
			if ( ! empty( $settings['meta_key'] ) && is_string( $settings['meta_key'] ) ) {
				return (string) $settings['meta_key'];
			}
			return null;
		}

		// Simple "custom_meta_fieldname" or manual entry.
		if ( 'custom_meta_manual_custom_field_value' === $name && ! empty( $settings['meta_key'] ) ) {
			return (string) $settings['meta_key'];
		}
		if ( is_string( $name ) && '' !== $name && 0 === strpos( $name, 'custom_meta_' ) ) {
			if ( 'custom_meta_manual_custom_field_value' === $name ) {
				return null;
			}
			return (string) str_replace( 'custom_meta_', '', $name );
		}

		return null;
	}
}

if ( ! function_exists( 'dmach_divi_get_map_pin_custom_field_key_from_post_content' ) ) {
	/**
	 * Read the ACF / meta field *name* used as Divi dynamic content on a `divi/map-pin` (same as Visual Builder
	 * "Custom Field" on "Map Pin Address") from *raw* `post_content` of a layout (before dynamic resolution on FE).
	 *
	 * @param string  $content      Full block markup (e.g. layout or template `post_content`).
	 * @param int     $pin_index    Which map-pin block (0 = first). If you have one map, use 0.
	 * @return string|null         Field name (e.g. `dealer_location` or ACF `field_xxx` key) or null.
	 */
	function dmach_divi_get_map_pin_custom_field_key_from_post_content( $content, $pin_index = 0 ) {
		if ( ! is_string( $content ) || $content === '' || false === strpos( $content, 'divi/map-pin' ) ) {
			return null;
		}
		if ( ! class_exists( '\ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData' ) ) {
			return null;
		}

		$pin_index = (int) $pin_index;
		$chunks    = array();
		$offset    = 0;
		while ( ( $p = strpos( $content, 'divi/map-pin', $offset ) ) !== false ) {
			$next     = strpos( $content, '<!-- wp:', $p + 1 );
			$chunks[] = ( false === $next ) ? substr( $content, $p ) : substr( $content, $p, $next - $p );
			$offset   = $p + 1;
		}
		if ( ! isset( $chunks[ $pin_index ] ) ) {
			return null;
		}
		$chunk = $chunks[ $pin_index ];
		if ( ! preg_match_all( '/\$variable\((.+?)\)\$/', $chunk, $m ) || empty( $m[1] ) ) {
			return null;
		}
		foreach ( $m[1] as $inner ) {
			$data = \ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData::get_data_value( (string) $inner );
			if ( ! is_array( $data ) || $data === array() ) {
				continue;
			}
			$key = dmach_divi_post_meta_key_from_variable_payload( $data );
			if ( is_string( $key ) && $key !== '' ) {
				return $key;
			}
		}
		return null;
	}
}
