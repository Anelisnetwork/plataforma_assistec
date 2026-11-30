<?php

namespace DEAF\Modules\Thumbnail;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use DEAF\CLASSES\DE_D5_Callback;

class Styles {

	/**
	 * Divi `divi/css` expects an array; migrated or legacy attrs may be a string.
	 *
	 * @param mixed $css Raw css attr.
	 * @return array
	 */
	private static function normalize_css_attr( $css ) {
		return is_array( $css ) ? $css : [];
	}

	/**
	 * @param mixed $text Module text attr.
	 * @return array
	 */
	private static function normalize_text_attr( $text ) {
		return is_array( $text ) ? $text : [];
	}

	/**
	 * Responsive field: allow plain string from migration.
	 *
	 * @param mixed $attr Raw attr.
	 * @return array
	 */
	private static function normalize_responsive_attr( $attr ) {
		if ( is_string( $attr ) && '' !== $attr ) {
			return [ 'desktop' => [ 'value' => $attr ] ];
		}
		return is_array( $attr ) ? $attr : [];
	}

	/**
	 * Only pass overlay colors to divi/common when desktop value is a scalar (not gradient array).
	 *
	 * @param mixed $attr Color group attr.
	 * @return bool
	 */
	private static function overlay_color_has_scalar_desktop_value( $attr ) {
		if ( ! is_array( $attr ) ) {
			return false;
		}
		$v = $attr['desktop']['value'] ?? null;
		return ( is_string( $v ) || is_numeric( $v ) ) && '' !== (string) $v;
	}

	public static function module_styles( $args ) {
		if ( ! class_exists( 'DEAF\CLASSES\DE_D5_Callback', false ) ) {
			$callback_file = dirname( __DIR__, 2 ) . '/Classes/class-ajax-filter.php';
			if ( is_readable( $callback_file ) ) {
				require_once $callback_file;
			}
		}

		$attrs    = $args['attrs'] ?? [];
		$elements = $args['elements'];
		$settings = $args['settings'] ?? [];

		$css_attr    = self::normalize_css_attr( $attrs['css'] ?? [] );
		$text_attr   = self::normalize_text_attr( $attrs['module']['advanced']['text'] ?? [] );
		$height_attr = self::normalize_responsive_attr( $attrs['thumbnail']['advanced']['height'] ?? [] );
		$align_attr  = self::normalize_responsive_attr( $attrs['thumbnail']['advanced']['align'] ?? [] );

		$max_width_style = ( $attrs['thumbnail']['advanced']['fullwidth']['desktop']['value'] ?? '' ) === 'on'
			? '100% !important;'
			: 'auto;';

		$overlay_bg   = $attrs['overlay']['advanced']['backgroundColor'] ?? [];
		$overlay_icon = $attrs['overlay']['advanced']['icon'] ?? [];
		$overlay_ic   = $attrs['overlay']['advanced']['iconColor'] ?? [];

		$show_overlay_bg   = self::overlay_color_has_scalar_desktop_value( $overlay_bg );
		$show_overlay_icon = self::overlay_color_has_scalar_desktop_value( $overlay_ic );

		$overlay_icon_font_declaration = static function ( $params ) {
			return DE_D5_Callback::icon_style_declaration( is_array( $params ) ? $params : [] );
		};

		Style::add(
			[
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => [
					$elements->style(
						[
							'attrName'   => 'module',
							'styleProps' => [
								'disabledOn'     => [
									'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
								],
								'advancedStyles' => [
									[
										'componentName' => 'divi/text',
										'props'         => [
											'selector' => implode(
												', ',
												[
													"{$args['orderClass']}",
												]
											),
											'attr'     => $text_attr,
										],
									],
									[
										'componentName' => 'divi/css',
										'props'         => [
											'attr' => $css_attr,
										],
									],
								],
							],
						]
					),
					$elements->style(
						[
							'attrName' => 'thumbnail',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => "{$args['orderClass']} img",
											'attr'     => $height_attr,
											'property' => 'height',
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => "{$args['orderClass']} img",
											'attr'     => [
												'desktop' => [
													'value' => $max_width_style,
												],
											],
											'property' => 'max-width',
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => "{$args['orderClass']} .et_pb_module_inner",
											'attr'     => $align_attr,
											'property' => 'text-align',
										],
									],
								],
							],
						]
					),
					$elements->style(
						[
							'attrName' => 'overlay',
							'styleProps' => [
								'advancedStyles' => array_merge(
									[
										[
											'componentName' => 'divi/icon',
											'props'         => [
												'selector'  => "{$args['orderClass']} .et_overlay:before",
												'attr'      => $overlay_icon,
												'property'  => 'content',
												'important' => true,
											],
										],
										[
											'componentName' => 'divi/common',
											'props'         => [
												'selector'            => "{$args['orderClass']} .et_overlay:before",
												'attr'                => $overlay_icon,
												'declarationFunction' => $overlay_icon_font_declaration,
												'important'           => true,
											],
										],
									],
									$show_overlay_bg ? [
										[
											'componentName' => 'divi/common',
											'props'         => [
												'selector' => "{$args['orderClass']} .et_overlay",
												'attr'     => $overlay_bg,
												'property' => 'background-color',
											],
										],
									] : [],
									$show_overlay_icon ? [
										[
											'componentName' => 'divi/common',
											'props'         => [
												'selector' => "{$args['orderClass']} .et_overlay:before",
												'attr'     => $overlay_ic,
												'property' => 'color',
											],
										],
									] : []
								),
							],
						]
					),
				],
			]
		);
	}
}
