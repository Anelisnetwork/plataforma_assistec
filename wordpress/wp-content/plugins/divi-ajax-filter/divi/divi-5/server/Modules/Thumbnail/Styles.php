<?php 

namespace DEAF\Modules\Thumbnail;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\StyleCommon\CommonStyle;
use DEAF\CLASSES\DE_D5_Callback;

class Styles {
    public static function module_styles( $args ) {
        $attrs    = $args['attrs'] ?? [];
        $elements = $args['elements'];
		$maxWidthStyle = $attrs['thumbnail']['advanced']['fullwidth']['desktop']['value'] === 'on' 
      ? '100% !important;' 
      : 'auto;';
        Style::add(
            [
                'id'            => $args['id'],
                'name'          => $args['name'],
                'orderIndex'    => $args['orderIndex'],
                'storeInstance' => $args['storeInstance'],
                'styles'        => [
                    // Module.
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
											'attr'     => $attrs['module']['advanced']['text'] ?? [],
										],
									],
									[
										'componentName' => 'divi/css',
										'props'         => [
											'attr'      => $attrs['css'] ?? [],
										],
									],
								],
							],
						]
                    ),
                    // thumbnail.
                    $elements->style(
                        [
                            'attrName' => 'thumbnail',
							'styleProps' => [
								'advancedStyles' => [
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => "{$args['orderClass']} img",
											'attr' => $attrs['thumbnail']['advanced']['height'],
											'property' => 'height',
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => "{$args['orderClass']} img",
											'attr'     =>  [
												'desktop' => [
													'value' => $maxWidthStyle
												],
											],
											'property' => 'max-width',
										],
									],
									[
										'componentName' => 'divi/common',
										'props'         => [
											'selector' => "{$args['orderClass']} .et_pb_module_inner",
											'attr' => $attrs['thumbnail']['advanced']['align'],
											'property' => 'text-align'
										],
									],
								]
							]
                        ]
                    ),
					// Overlay
						$elements->style(
							[
								'attrName' => 'overlay',
								'styleProps' => [
									'advancedStyles' => array_merge(
										[
											[
												'componentName' => 'divi/icon',
												'props'         => [
													'selector' => "{$args['orderClass']} .et_overlay:before",
													'attr' => $attrs['overlay']['advanced']['icon'] ?? [],
		                                			'property' => 'content',
		                                			'important' => true
												],
											],
											[
												'componentName' => 'divi/common',
												'props'         => [
													'selector' => "{$args['orderClass']} .et_overlay:before",
													'attr'     => $attrs['overlay']['advanced']['icon'] ?? [],
													'declarationFunction' => [ DE_D5_Callback::class, 'icon_style_declaration' ],
													'important' => true
												],
											]
										],
										!empty($attrs['overlay']['advanced']['backgroundColor']['desktop']['value']) ? [
											[
												'componentName' => 'divi/common',
												'props'         => [
													'selector' => "{$args['orderClass']} .et_overlay",
													'attr' => $attrs['overlay']['advanced']['backgroundColor'] ?? [],
													'property' => 'background-color',
												],
											]
										] : [],
										!empty($attrs['overlay']['advanced']['iconColor']['desktop']['value']) ? [
											[
												'componentName' => 'divi/common',
												'props'         => [
													'selector' => "{$args['orderClass']} .et_overlay:before",
													'attr' => $attrs['overlay']['advanced']['iconColor'] ?? [],
													'property' => 'color',
												],
											]
										] : []
									)
								]
							]
						),
                ],
            ]
        );
    }
}
