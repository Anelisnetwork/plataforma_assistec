<?php
/**
 * Filter Posts Item: VB “filter type” options + shared Ajax Filter custom-field UI helpers.
 * FieldProvider is only loaded when DE_DMACH_PATH is set (Divi Machine); otherwise ACF-only fallbacks.
 *
 * @package DiviMachine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'dmach_filter_posts_item_field_provider_ready' ) ) {

/**
 * @return bool Whether Divi Machine Field Provider class is available.
 */
function dmach_filter_posts_item_field_provider_ready() {
	static $resolved = null;
	if ( null !== $resolved ) {
		return $resolved;
	}
	if ( ! defined( 'DE_DMACH_PATH' ) || ! DE_DMACH_PATH ) {
		$resolved = false;
		return false;
	}
	if ( ! class_exists( '\DiviMachine\Classes\FieldProvider', false ) ) {
		$fp_path = DE_DMACH_PATH . 'divi/divi-5/server/Classes/FieldProvider.php';
		if ( is_readable( $fp_path ) ) {
			require_once $fp_path;
		}
	}
	$resolved = class_exists( '\DiviMachine\Classes\FieldProvider', false );
	return $resolved;
}

/**
 * @return array<string, array{label: string}>
 */
function dmach_get_filter_options_for_vb() {
	$wpml_ctx = 'Divi Machine - Filter Posts Item';
	$vb_label = static function ( $key, $text ) use ( $wpml_ctx ) {
		return de_daf_wpml_register_and_translate( $wpml_ctx, 'vb.filter_type.' . $key, $text );
	};

	$filter_options = array(
		'category'    => array( 'label' => $vb_label( 'category', 'Categories' ) ),
		'tags'        => array( 'label' => $vb_label( 'tags', 'Tags' ) ),
		'search'      => array( 'label' => $vb_label( 'search', 'Search' ) ),
		'taxonomy'    => array( 'label' => $vb_label( 'taxonomy', 'Taxonomy' ) ),
		'custom_meta' => array( 'label' => $vb_label( 'custom_meta', 'Custom Meta' ) ),
		'posttypes'   => array( 'label' => $vb_label( 'posttypes', 'Post Types' ) ),
	);

	$show_acf_filter = false;
	$show_acf_map    = false;
	$fp_ready        = dmach_filter_posts_item_field_provider_ready();

	if ( $fp_ready ) {
		if ( 'none' !== \DiviMachine\Classes\FieldProvider::get_active_provider() ) {
			$show_acf_filter = true;
		}
		if ( \DiviMachine\Classes\FieldProvider::is_acf_api_available() ) {
			$show_acf_map = true;
		}
	} elseif ( function_exists( 'acf_get_field_groups' ) ) {
		$show_acf_filter = true;
		$show_acf_map    = true;
	}

	if ( $show_acf_filter ) {
		$label = 'ACF Fields';
		$acf_key = 'acf_fields';
		if ( $fp_ready ) {
			$p = \DiviMachine\Classes\FieldProvider::get_active_provider();
			if ( ! in_array( $p, array( 'acf', 'scf' ), true ) ) {
				$label   = 'Custom Fields';
				$acf_key = 'custom_fields';
			}
		}
		$filter_options['acf'] = array( 'label' => $vb_label( $acf_key, $label ) );
	}

	if ( $show_acf_map ) {
		$filter_options['acf_map'] = array( 'label' => $vb_label( 'acf_map', 'ACF Map Radius Search' ) );
	}

	if ( class_exists( 'WooCommerce' ) ) {
		$filter_options['productattr']   = array( 'label' => $vb_label( 'productattr', 'Product Attributes' ) );
		$filter_options['stock_status']  = array( 'label' => $vb_label( 'stock_status', 'Stock Status' ) );
		$filter_options['productprice']  = array( 'label' => $vb_label( 'productprice', 'Product Price' ) );
		$filter_options['productweight'] = array( 'label' => $vb_label( 'productweight', 'Product Weight' ) );
		$filter_options['productrating'] = array( 'label' => $vb_label( 'productrating', 'Product Rating' ) );
	}

	return $filter_options;
}

/**
 * @param string $field_identifier Field name or key from module settings.
 * @return array|null
 */
function dmach_filter_get_field_object_for_ui( $field_identifier ) {
	$field_identifier = is_string( $field_identifier ) ? trim( $field_identifier ) : '';
	if ( $field_identifier === '' || 'none' === $field_identifier ) {
		return null;
	}

	if ( dmach_filter_posts_item_field_provider_ready() ) {
		$provider = \DiviMachine\Classes\FieldProvider::get_active_provider();
		if ( in_array( $provider, array( 'acf', 'scf' ), true ) && function_exists( 'get_field_object' ) ) {
			$obj = get_field_object( $field_identifier );
			return is_array( $obj ) ? $obj : null;
		}
		if ( 'none' !== $provider ) {
			$obj = \DiviMachine\Classes\FieldProvider::get_field_object( $field_identifier, null, 'post' );
			return dmach_filter_normalize_field_object_for_filter_ui( $obj, $field_identifier );
		}
	}

	if ( function_exists( 'get_field_object' ) ) {
		$obj = get_field_object( $field_identifier );
		return is_array( $obj ) ? $obj : null;
	}

	return null;
}

/**
 * @param array|null $obj
 * @param string     $fallback_key
 * @return array|null
 */
function dmach_filter_normalize_field_object_for_filter_ui( $obj, $fallback_key ) {
	if ( ! is_array( $obj ) ) {
		return null;
	}
	if ( ! isset( $obj['key'] ) || $obj['key'] === '' ) {
		$obj['key'] = isset( $obj['name'] ) && $obj['name'] !== '' ? $obj['name'] : $fallback_key;
	}
	if ( ! array_key_exists( 'multiple', $obj ) ) {
		$obj['multiple'] = '0';
	}
	return $obj;
}

}

