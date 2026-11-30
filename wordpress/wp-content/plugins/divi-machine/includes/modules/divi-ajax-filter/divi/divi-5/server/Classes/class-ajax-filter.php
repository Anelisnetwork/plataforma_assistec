<?php 
namespace DEAF\CLASSES;
// if accessed directly, then exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

use ET\Builder\Packages\StyleLibrary\Utils\StyleDeclarations;
use ET\Builder\Packages\IconLibrary\IconFont\Utils;

// CLASS for our Divi 5 callback functions.
// Must check the namespaced class: class_exists( 'DE_D5_Callback' ) only tests the global namespace,
// so another plugin's \DE_D5_Callback could skip this block and leave DEAF\CLASSES\DE_D5_Callback undefined.

if ( ! class_exists( __NAMESPACE__ . '\\DE_D5_Callback', false ) ) {

	class DE_D5_Callback {
        public static function icon_style_declaration( array $params ): string {
            $raw = $params['attrValue'] ?? [];

            // Divi passes per-breakpoint state values; unwrap { value: { type, unicode, ... } } when present.
            if ( is_array( $raw ) && isset( $raw['value'] ) && is_array( $raw['value'] ) ) {
                $icon_attr = $raw['value'];
            } elseif ( is_array( $raw ) ) {
                $icon_attr = $raw;
            } else {
                $icon_attr = [];
            }

            $style_declarations = new StyleDeclarations(
                [
                    'returnType' => 'string',
                    'important'  => [
                        'font-family' => true,
                        'font-weight' => true,
                        'content'     => true,
                    ],
                ]
            );

            if ( isset( $icon_attr['type'] ) && is_string( $icon_attr['type'] ) ) {
                $font_family = 'fa' === $icon_attr['type'] ? 'FontAwesome' : 'ETmodules';
                $style_declarations->add( 'font-family', $font_family );
            }

            if ( ! empty( $icon_attr['weight'] ) && is_scalar( $icon_attr['weight'] ) ) {
                $style_declarations->add( 'font-weight', (string) $icon_attr['weight'] );
            }

            if ( ! empty( $icon_attr['color'] ) && is_scalar( $icon_attr['color'] ) ) {
                $style_declarations->add( 'color', (string) $icon_attr['color'] );
            }

            if ( ! empty( $icon_attr['size'] ) && is_scalar( $icon_attr['size'] ) ) {
                $style_declarations->add( 'font-size', (string) $icon_attr['size'] );
            }

            if ( ! empty( $icon_attr['unicode'] ) && is_scalar( $icon_attr['unicode'] ) ) {
                $style_declarations->add( 'content', (string) $icon_attr['unicode'] );
            }

            return $style_declarations->value();
        }
          public static function swatch_style( array $params ): string {
            $swatch_style = $params['attrValue'] ?? array();

            $style_declarations = new StyleDeclarations(
                array(
                    'returnType' => 'string',
                    'important'  => true,
                )
            );

            if ( isset( $swatch_style ) && 'square' === $swatch_style ) {
                
                $style_declarations->add( 'border-radius', '0' );

            } else {

                $style_declarations->add( 'border-radius', '100%' );
                $style_declarations->add('overflow', 'hidden');

            }

            return $style_declarations->value();
        }
        public static function swatch_alignment_style( array $params ): string {
            $swatch_alignment_style = $params['attrValue'] ?? array();

            $style_declarations = new StyleDeclarations(
                array(
                    'returnType' => 'string',
                    'important'  => true,
                )
            );

            if ( isset( $swatch_alignment_style ) && 'center' === $swatch_alignment_style ) {
                $style_declarations->add('float', 'none');
                $style_declarations->add('margin', '0 auto');

            } else if ( isset( $swatch_alignment_style ) && 'right' === $swatch_alignment_style ) {
                $style_declarations->add('float', 'right');
                $style_declarations->add('margin', '0 0 0 auto');
            }

            return $style_declarations->value();
        }

        public static function filterOptionLabelSpacingStyle( array $params ): string {
            $filter_option_label_spacing_style = $params['attrValue'] ?? array();
            $style_declarations                = new StyleDeclarations(
                array(
                    'returnType' => 'string',
                )
            );

            $margin  = $filter_option_label_spacing_style['margin'];
            $padding = $filter_option_label_spacing_style['padding'];

            if ( ! empty( $margin ) ) {
                if ( $margin['top'] ) {

                    $style_declarations->add( 'margin-top', $margin['top'] );
                }
                if ( $margin['right'] ) {
                    $style_declarations->add( 'margin-right', $margin['right'] );
                }
                if ( $margin['bottom'] ) {
                    $style_declarations->add( 'margin-bottom', $margin['bottom'] );
                }
                if ( $margin['left'] ) {
                    $style_declarations->add( 'margin-left', $margin['left'] );
                }
            }

            if ( ! empty( $padding ) ) {
                if ( $padding['top'] ) {
                    $style_declarations->add( 'padding-top', $padding['top'] );
                }
                if ( $padding['right'] ) {
                    $style_declarations->add( 'padding-right', $padding['right'] );
                }
                if ( $padding['bottom'] ) {
                    $style_declarations->add( 'padding-bottom', $padding['bottom'] );
                }
            }

            return $style_declarations->value();
        }
        
        public static function listTaxonomies($args, &$new_categories = array()) {

            $tax_order = '';

            if ( isset( $args['tax_order'] ) && $args['tax_order'] == 'numeric' ){
                $tax_order = $args['tax_order'];
                unset( $args['tax_order'] );
            }
            
            $categories = get_terms($args);

            if ( $tax_order == 'numeric' ) {
                usort( $categories, function($a, $b) {
                    return strnatcmp( $a->name, $b->name );
                });
            }

            if( !is_wp_error( $categories ) ) {
                foreach( $categories as $category ) {
                    $new_categories[] = $category;
                    $args['parent'] = $category->term_id;

                    if ( $tax_order == 'numeric' ) {
                        $args['tax_order'] = 'numeric';
                    }

                    self::listTaxonomies($args, $new_categories);
                }
            }
        }
    }
    

}
