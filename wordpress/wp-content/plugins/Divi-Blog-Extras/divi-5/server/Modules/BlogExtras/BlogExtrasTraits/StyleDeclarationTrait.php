<?php
namespace Elicus\Modules\BlogExtras\BlogExtrasTraits;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Packages\StyleLibrary\Utils\StyleDeclarations;

trait StyleDeclarationTrait {

	public static function columns_declaration( array $args ): string {
		$attr_value = $args['attrValue'] ?? '';

		$style_declarations = new StyleDeclarations(
			[
				'returnType' => 'string',
				'important'  => [
					'width' => true,
				],
			]
		);

		$columns = $attr_value['number'] ?? '3';
		$spacing = $attr_value['spacing'] ?? '20px';

		if ( empty( $attr_value['number'] ) ) {
			if ( 'phone' === $args['breakpoint'] ) {
				if ( ! empty( $args['attr']['tablet']['value']['number'] ) ) {
					$columns = $args['attr']['tablet']['value']['number'];
				} else {
					$columns = $args['attr']['desktop']['value']['number'];
				}
			} else if ( 'tablet' === $args['breakpoint'] ) {
				$columns = $args['attr']['desktop']['value']['number'];
			} else {
				$columns = $args['attr']['desktop']['value']['number'];
			}
		}

		if ( empty( $attr_value['spacing'] ) ) {
			if ( 'phone' === $args['breakpoint'] ) {
				if ( ! empty( $args['attr']['tablet']['value']['spacing'] ) ) {
					$spacing = $args['attr']['tablet']['value']['spacing'];
				} else {
					$spacing = $args['attr']['desktop']['value']['spacing'];
				}
			} else if ( 'tablet' === $args['breakpoint'] ) {
				$spacing = $args['attr']['desktop']['value']['spacing'];
			} else {
				$spacing = $args['attr']['desktop']['value']['spacing'];
			}
		}

		$margin = floatval( $spacing )/intval( $columns ) . 'px';

		$divided_width 	= ( 100 / intval( $columns ) );
		$divided_width  = str_replace( ',', '.', $divided_width );


		$gutter = ( floatval( $spacing ) * ( absint( $columns ) - 1 ) ) / absint( $columns );

		if ( 0.0 !== floatval( $spacing ) ) {
			$width = 'calc(' . $divided_width . '% - ' . $gutter . 'px)';
		} else {
			$width = $divided_width . '%';
		}

		$style_declarations->add( 'width', $width );
		$style_declarations->add( 'float', 'left' );
		$style_declarations->add( 'margin-right', $spacing );
		$style_declarations->add( 'margin-bottom', $spacing );

		return $style_declarations->value();
	}

	public static function columns_margin_declaration( array $args ): string {
		$attr_value = $args['attrValue'] ?? '';

		$style_declarations = new StyleDeclarations(
			[
				'returnType' => 'string',
			]
		);

		$style_declarations->add( 'margin-right', '0' );

		return $style_declarations->value();
	}
	
	public static function columns_clear_declaration( array $args ): string {
		$attr_value = $args['attrValue'] ?? '';

		$style_declarations = new StyleDeclarations(
			[
				'returnType' => 'string',
			]
		);

		$style_declarations->add( 'clear', 'left' );

		return $style_declarations->value();
	}

	public static function masonry_columns_declaration( array $args ): string {
		$attr_value = $args['attrValue'] ?? '';

		$style_declarations = new StyleDeclarations(
			[
				'returnType' => 'string',
				'important'  => [
					'width' => true
				]
			]
		);

		$columns = $attr_value['number'] ?? 3;
		$spacing = $attr_value['spacing'] ?? '20px';

		if ( empty( $attr_value['number'] ) ) {
			if ( 'phone' === $args['breakpoint'] ) {
				if ( ! empty( $args['attr']['tablet']['value']['number'] ) ) {
					$columns = $args['attr']['tablet']['value']['number'];
				} else {
					$columns = $args['attr']['desktop']['value']['number'];
				}
			} else if ( 'tablet' === $args['breakpoint'] ) {
				$columns = $args['attr']['desktop']['value']['number'];
			} else {
				$columns = $args['attr']['desktop']['value']['number'];
			}
		}

		if ( empty( $attr_value['spacing'] ) ) {
			if ( 'phone' === $args['breakpoint'] ) {
				if ( ! empty( $args['attr']['tablet']['value']['spacing'] ) ) {
					$spacing = $args['attr']['tablet']['value']['spacing'];
				} else {
					$spacing = $args['attr']['desktop']['value']['spacing'];
				}
			} else if ( 'tablet' === $args['breakpoint'] ) {
				$spacing = $args['attr']['desktop']['value']['spacing'];
			} else {
				$spacing = $args['attr']['desktop']['value']['spacing'];
			}
		}

		$divided_width 	= ( 100 / intval( $columns ) );
		$divided_width  = str_replace( ',', '.', $divided_width );

		if ( 0.0 !== floatval( $spacing ) ) {
			$gutter = floatval( ( floatval( $spacing ) * ( absint( $columns ) - 1 ) ) / absint( $columns ) );
			$width 	= 'calc(' . $divided_width . '% - ' . $gutter . 'px)';
		} else {
			$width = $divided_width . '%';
		}

		$style_declarations->add( 'width', $width );
		$style_declarations->add( 'float', 'left' );
		$style_declarations->add( 'margin-bottom', $spacing );

		return $style_declarations->value();
	}

	public static function masonry_gutter_declaration( array $args ): string {
		$attr_value 	= $args['attrValue'] ?? '';
		$style_declarations = new StyleDeclarations(
			[
				'returnType' => 'string',
			]
		);

		$spacing = $attr_value['spacing'] ?? '20px';

		if ( empty ( $attr_value['spacing'] ) ) {
			if ( 'phone' === $args['breakpoint'] ) {
				if ( ! empty( $args['attr']['tablet']['value']['spacing'] ) ) {
					$spacing = $args['attr']['tablet']['value']['spacing'];
				} else {
					$spacing = $args['attr']['desktop']['value']['spacing'];
				}
			} else if ( 'tablet' === $args['breakpoint'] ) {
				$spacing = $args['attr']['desktop']['value']['spacing'];
			} else {
				$spacing = $args['attr']['desktop']['value']['spacing'];
			}
		}
		
		$style_declarations->add( 'width', $spacing );

		return $style_declarations->value();
	}
}
