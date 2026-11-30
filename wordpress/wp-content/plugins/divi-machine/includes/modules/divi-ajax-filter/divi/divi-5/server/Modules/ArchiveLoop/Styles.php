<?php 

namespace DEAF\Modules\ArchiveLoop;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use DEAF\CLASSES\DE_D5_Callback;

class Styles {
    public static function module_styles( $args ) {	
        $attrs    = $args['attrs'] ?? [];
        $elements = $args['elements'];
        $settings = $args['settings'] ?? [];
        if(!$attrs && is_object($elements) && $elements instanceof \ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements){
            $attrs = $elements->module_attrs;
        }

        $itemSelector  = '.'.str_replace(['-', '/'], '_', $args['id']);
        $mainSelector = "{$args['orderClass']}{$itemSelector}";

		$loopStyle = $attrs['loop']['advanced']['loopStyle']['desktop']['value'] ?? 'on';
		$enable_loadmore = $attrs['loadMore']['advanced']['enable']['desktop']['value'] ?? 'off';
		$enable_overlay = $attrs['loopTemplates']['advanced']['enableOverlay']['desktop']['value'] ?? 'off';
		$loadmore_align = $attrs['loadMore']['advanced']['loadmoreAlign']['desktop']['value'] ?? 'off';
		$customGutter = $attrs['grid']['advanced']['customGutter']['desktop']['value'] ?? 'off';
		$gridStyle = $attrs['grid']['advanced']['style']['desktop']['value'] ?? 'grid';
		$preloaderBackgroundColor = $attrs['preloader']['advanced']['background']['desktop']['value'] ?? '#ffffff';
		$preloaderColor = $attrs['preloader']['advanced']['color']['desktop']['value'] ?? '#000000';
		
		$resultCount = $attrs['resultCount']['advanced']['enable']['desktop']['value'] ?? 'off';

        $styles = [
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
                            [
	                            'componentName' => 'divi/boxShadow',
	                            'props' => [
	                                'selector' => "{$args['orderClass']} .product",
	                                'attr' => $attrs['loopTemplates']['advanced']['loopProductShadow'] ?? [],
	                            ],
                        	],
                        ],
                    ],
                ]
            ),
            $elements->style(['attrName' => 'product']),
        ];

		// all text styling
		$styles[] = $elements->style(['attrName' => 'productLoopTitle']);
		$styles[] = $elements->style(['attrName' => 'productLoopPrice']);
		$styles[] = $elements->style(['attrName' => 'productLoopCategory']);
		$styles[] = $elements->style(['attrName' => 'productLoopCategoryCount']);
		$styles[] = $elements->style(['attrName' => 'loopTitle']);
		$styles[] = $elements->style(['attrName' => 'loopExcerpt']);
		$styles[] = $elements->style(['attrName' => 'loopMeta']);
		$styles[] = $elements->style(['attrName' => 'loopMetaLinks']);
		$styles[] = $elements->style(['attrName' => 'loopContentLinks']);
		$styles[] = $elements->style(['attrName' => 'groupingTaxTitle']);
		$styles[] = $elements->style(['attrName' => 'paginationFont']);
		$styles[] = $elements->style(['attrName' => 'paginationBorder']);
		$styles[] = $elements->style(['attrName' => 'activePaginationFont']);
		$styles[] = $elements->style(['attrName' => 'groupingTaxonomyTitle']);
		$styles[] = $elements->style(['attrName' => 'buttonLoopTemplate']);
		$styles[] = $elements->style(['attrName' => 'cartButtonLoopTemplate']);
		$styles[] = $elements->style(['attrName' => 'viewCartButtonTemplate']);
		$styles[] = $elements->style(['attrName' => 'buttonLoopLoadMore']);
		$styles[] = $elements->style(['attrName' => 'gridBoxShadow']);
		$styles[] = $elements->style(['attrName' => 'resultCountFont']);

		if ($loadmore_align == 'center') {
			$styles[] = $elements->style(
				[
					'attrName'   => 'loadMoreButton',
					'styleProps' => [
						'advancedStyles' => [
							
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .dmach-loadmore",
									'attr'     =>  [
										'desktop' => [
											'value' => 'translateX(-50%)'
										],
									],
									'property' => 'transform',
								],
							],
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .dmach-loadmore",
									'attr'     =>  [
										'desktop' => [
											'value' => '50%'
										],
									],
									'property' => 'left',
								],
							],
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .dmach-loadmore",
									'attr'     =>  [
										'desktop' => [
											'value' => 'left'
										],
									],
									'property' => 'float',
								],
							],
						],
					],
				]
			);
		} else if($loadmore_align == 'right') {
			$styles[] = $elements->style(
				[
					'attrName'   => 'loadMoreButton',
					'styleProps' => [
						'advancedStyles' => [
							
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .dmach-loadmore",
									'attr'     =>  [
										'desktop' => [
											'value' => 'right'
										],
									],
									'property' => 'float',
								],
							],
							
						],
					],
				]
			);
		}
		if ($resultCount == 'off' && $enable_loadmore == 'on') {
			$styles[] = $elements->style(
				[
					'attrName'   => 'loadMoreButton',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .dmach-loadmore",
									'attr'     =>  [
										'desktop' => [
											'value' => 'inline-block'
										],
									],
									'property' => 'display',
								],
							],
						],
					],
				]
			);
		}
		// Product rating color
		if (!empty($attrs['loopTemplates']['advanced']['ratingStarColor']['desktop']['value'])) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'starRatingColor',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props' => [
									'selector' => "{$args['orderClass']} .products .star-rating span:before",
									'attr' => $attrs['loopTemplates']['advanced']['ratingStarColor'] ?? [],
									'property' => 'color',
									'important' => true
								],
							],
						],
					],
				]
			);
		}
		// On sale badge color
		if (!empty($attrs['loopTemplates']['advanced']['saleBadgeColor']['desktop']['value'])) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'onSaleBgColor',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props' => [
									'selector' => "{$args['orderClass']} span.onsale",
									'attr' => $attrs['loopTemplates']['advanced']['saleBadgeColor'] ?? [],
									'property' => 'background-color',
									'important' => true
								],
							],
						],
					],
				]
			);
		}
		// pagination color
		if (!empty($attrs['loadMore']['advanced']['paginationBgColor']['desktop']['value'])) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'paginationItemBgColor',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .divi-filter-pagination ul.page-numbers li",
									'attr'     => $attrs['loadMore']['advanced']['paginationBgColor'],
									'property' => 'background-color',
								],
							],
						],
					],
				]
			);
		}
		if (!empty($attrs['loadMore']['advanced']['paginationActiveBgColor']['desktop']['value'])) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'paginationActiveItemBgColor',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .divi-filter-pagination ul.page-numbers li span.current",
									'attr'     =>  $attrs['loadMore']['advanced']['paginationActiveBgColor'],
									'property' => 'background-color',
								],
							],
						],
					],
				]
			);
		}
		
		//Item Separator Color
		if (!empty($attrs['loopTemplates']['advanced']['itemSeparatorColor']['desktop']['value'])) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'loopTemplatesItemSeparatorColor',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .post-meta .meta_separator",
									'attr'     => $attrs['loopTemplates']['advanced']['itemSeparatorColor']?? [],
									'property' => 'color',
									'important' => true
								],
							],
						],
					],
				]
			);
		}
		// Loop Templates
		if ($loopStyle == 'on') {
			
			$loopTemplates = $attrs['loop']['advanced']['loopTemplates']['desktop']['value'] ?? 'divi-blog';
			$colorTheme = $attrs['loopTemplates']['advanced']['colorTheme']['desktop']['value'] ?? 'light';

            $styles[] = $elements->style(
                [
                    'attrName' => 'loopTemplatesItemSpacing',
                    'styleProps' => [
                        'advancedStyles' => [
                        	[
		                        'componentName' => 'divi/spacing',
		                        'props'         => [
		                            'selector' => "{$args['orderClass']} article .post-content_cont,{$args['orderClass']} .de_db_product_details",
		                            'attr' => $attrs['loopTemplates']['advanced']['itemSpacing']['decoration']['spacing'] ?? [],
		                        ],
		                    ],
                        ],
                    ],
                ]
            );

			if (!empty($attrs['loopTemplates']['advanced']['loopItemBackgroundColor']['desktop']['value'])) {
				$styles[] = $elements->style(
					[
						'attrName'   => 'loopTemplatesBackgroundBgColor',
						'styleProps' => [
							'advancedStyles' => [
								[
									'componentName' => 'divi/common',
									'props'         => [
										'selector' => "{$args['orderClass']}.et_pb_blog_grid article, {$args['orderClass']}.et_pb_blog_grid article .et_pb_post, {$args['orderClass']} .daf-template-loop",
										'attr'     => $attrs['loopTemplates']['advanced']['loopItemBackgroundColor'] ?? [],
										'property' => 'background-color',
									],
								],
							],
						],
					]
				);
			}
			$styles[] = $elements->style(
				[
					'attrName'   => 'loopTemplatesBorderBoxShadow',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/border',
								'props'         => [
									'selector' => "{$args['orderClass']}.et_pb_blog_grid article, {$args['orderClass']}.et_pb_blog_grid article .et_pb_post, {$args['orderClass']} .daf-template-loop,{$args['orderClass']} .loop-grid .grid-item",
									'attr'     => $attrs['loopTemplates']['advanced']['itemBorderStyles'] ?? [],
								],
							],
							[
								'componentName' => 'divi/boxShadow',
								'props'         => [
									'selector' => "{$args['orderClass']}.et_pb_blog_grid article, {$args['orderClass']}.et_pb_blog_grid article .et_pb_post, {$args['orderClass']} .daf-template-loop, {$args['orderClass']} .loop-grid .grid-item",
									'attr'     => $attrs['loopTemplates']['advanced']['itemBoxShadow'] ?? [],
								],
							],
						],
					],
				]
			);

			// Loop Templates - Image Background ONLY
			if ($loopTemplates == 'image-background') {
				$imageMinHeight = $attrs['loopTemplates']['advanced']['imageMinHeight']['desktop']['value'] ?? '150';
				$imageMaxHeight = $attrs['loopTemplates']['advanced']['imageMaxHeight']['desktop']['value'] ?? '500';

				$imageHoverAnimation = $attrs['loopTemplates']['advanced']['imageHoverAnimation']['desktop']['value'] ?? 'none';
				
				// add the image min height to the module
				$loopTemplatesImageBackgroundStyles = [
					[
						'componentName' => 'divi/common',
						'props'         => [
							'selector' => "{$args['orderClass']} article, {$args['orderClass']}.de_loop_image-background article .image_bg_content",
							'attr'     =>  [
								'desktop' => [
									'value' => 'hidden'
								],
							],
							'property' => 'overflow',
						],
					],
					[
						'componentName' => 'divi/common',
						'props'         => [
							'selector' => "{$args['orderClass']} article, {$args['orderClass']}.de_loop_image-background article .image_bg_content",
							'attr'     => $attrs['loopTemplates']['advanced']['imageMinHeight'],
							'property' => 'min-height',
						],
					],
					[
						'componentName' => 'divi/common',
						'props'         => [
							'selector' => "{$args['orderClass']} article, {$args['orderClass']}.de_loop_image-background article .image_bg_content",
							'attr'     => $attrs['loopTemplates']['advanced']['imageMaxHeight'],
							'property' => 'max-height',
						],
					],
				];
				
				if (!empty($attrs['loopTemplates']['advanced']['overlayColor']['desktop']['value'])) {
					$loopTemplatesImageBackgroundStyles[] = [
						'componentName' => 'divi/common',
						'props'         => [
							'selector' => "{$args['orderClass']}.de_loop_image-background .image_bg_content::before,{$args['orderClass']}.de_loop_image-background.content_visibility_hover article:hover .image_bg_content::before, {$args['orderClass']}.de_loop_image-background.content_visibility_always .image_bg_content::before",
							'attr'     => $attrs['loopTemplates']['advanced']['overlayColor'] ?? [],
							'property' => 'background-color',
						],
					];
				}
				
				$styles[] = $elements->style(
					[
					'attrName'   => 'loopTemplatesImageBackground',
					'styleProps' => [
						'advancedStyles' => $loopTemplatesImageBackgroundStyles
					],
					]
				);

				if ($imageHoverAnimation === 'zoomIn') {
					$styles[] = $elements->style(
					[
						'attrName'   => 'loopTemplatesImageBackground',
						'styleProps' => [
							'advancedStyles' => [
								[
									'componentName' => 'divi/common',
									'props'         => [
										'selector' => "{$args['orderClass']}.de_loop_image-background article:hover .image_bg_content",
										'attr'     =>  [
											'desktop' => [
												'value' => 'scale(1.2)'
											],
										],
										'property' => 'transform',
									],
								],
								[
									'componentName' => 'divi/common',
									'props'         => [
										'selector' => "{$args['orderClass']}.de_loop_image-background article .image_bg_content",
										'attr'     =>  [
											'desktop' => [
												'value' => 'transform 0.5s ease-in-out'
											],
										],
										'property' => 'transition',
									],
								],
							],
						],
					]
					);
				}				


				// Loop Templates - Color Theme
				if ($colorTheme === 'light') {
					$styles[] = $elements->style(
					[
						'attrName'   => 'loopTemplatesColorTheme',
						'styleProps' => [
							'advancedStyles' => [
								[
	                                'componentName' => 'divi/common',
	                                'props'         => [
	                                    'selector' => "{$args['orderClass']}.de_loop_image-background .image_bg_content::before",
										'attr'     =>  [
											'desktop' => [
												'value' => 'rgba(0, 0, 0, 0.5)'
											],
										],
	                                    'property' => 'background',
	                                    'important' => true
	                                ],
	                            ],
								[
									'componentName' => 'divi/common',
									'props'         => [
										'selector' => "{$args['orderClass']}.de_loop_image-background .dmach-grid-item h2, {$args['orderClass']}.de_loop_image-background .dmach-grid-item p, {$args['orderClass']}.de_loop_image-background .dmach-grid-item a, {$args['orderClass']}.de_loop_image-background .dmach-grid-item span, {$args['orderClass']}.de_loop_image-background .post-content-inner",
										'attr'     =>  [
											'desktop' => [
												'value' => '#ffffff'
											],
										],
										'property' => 'color',
									],
								],
							],
						],
					]
					);
				} else {
					$styles[] = $elements->style(
					[
                    'attrName'   => 'loopTemplatesColorTheme',
                    'styleProps' => [
                        'advancedStyles' => [
                            [
                                'componentName' => 'divi/common',
                                'props'         => [
                                    'selector' => "{$args['orderClass']}.de_loop_image-background .image_bg_content::before",
									'attr'     =>  [
										'desktop' => [
											'value' => 'rgba(255, 255, 255, 0.5)'
										],
									],
                                    'property' => 'background',
                                    'important' => true
                                ],
                            ],
                            [
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']}.de_loop_image-background .dmach-grid-item h2, {$args['orderClass']}.de_loop_image-background .dmach-grid-item p, {$args['orderClass']}.de_loop_image-background .dmach-grid-item a, {$args['orderClass']}.de_loop_image-background .dmach-grid-item span, {$args['orderClass']}.de_loop_image-background .post-content-inner",
									'attr'     =>  [
										'desktop' => [
											'value' => '#000'
										],
									],
									'property' => 'color',
								],
							],
                        ],
                    ],
					]
					);
				}
			}
		}
		if ($enable_overlay == 'on') {
			$overlayIconAdvancedStyles = [
				[
					'componentName' => 'divi/common',
					'props'         => [
						'selector' => "{$args['orderClass']} .et_overlay:before, {$args['orderClass']} .et_pb_extra_overlay:before",
						'attr'     => $attrs['loopTemplates']['advanced']['hoverIcon'] ?? [],
						 'declarationFunction' => [ DE_D5_Callback::class, 'icon_style_declaration' ],
						 'important' => true
					],
				],
				[
					'componentName' => 'divi/icon',
					'props'         => [
						'selector' => "{$args['orderClass']} .et_overlay:before, {$args['orderClass']} .et_pb_extra_overlay:before",
						'attr'     => $attrs['loopTemplates']['advanced']['hoverIcon'] ?? [],
						 'property' => 'content',
						 
					],
				],
			];
			
			if (!empty($attrs['loopTemplates']['advanced']['iconHoverColor']['desktop']['value'])) {
				$overlayIconAdvancedStyles[] = [
					'componentName' => 'divi/common',
					'props'         => [
						'selector' => "{$args['orderClass']} .et_overlay:before, {$args['orderClass']} .et_pb_extra_overlay:before",
						'attr'     => $attrs['loopTemplates']['advanced']['iconHoverColor'] ?? [],
						'property' => 'color',
						'important' => true
					],
				];
			}
			
			if (!empty($attrs['loopTemplates']['advanced']['hoverOverlayColor']['desktop']['value'])) {
				$overlayIconAdvancedStyles[] = [
					'componentName' => 'divi/common',
					'props'         => [
						'selector' => "{$args['orderClass']} .et_overlay, {$args['orderClass']} .et_pb_extra_overlay",
						'attr'     => $attrs['loopTemplates']['advanced']['hoverOverlayColor'] ?? [],
						'property' => 'background',
						'important' => true
					],
				];
			}
			
			$styles[] = $elements->style(
				[
					'attrName'   => 'overlayIcon',
					'styleProps' => [
						'advancedStyles' => $overlayIconAdvancedStyles
					],
				]
			);
		}
        if ($gridStyle == 'grid_list') {

			$iconColor = $attrs['listGrid']['advanced']['iconColor']['desktop']['value'] ?? '#000000';
			$hoverIconColor = $attrs['listGrid']['advanced']['hoverIconColor']['desktop']['value'] ?? '#000000';
			$activeIconColor = $attrs['listGrid']['advanced']['activeIconColor']['desktop']['value'] ?? '#000000';
			$iconBackgroundColor = $attrs['listGrid']['advanced']['iconBackgroundColor']['desktop']['value'] ?? '#ffffff';
			$hoverIconBackgroundColor = $attrs['listGrid']['advanced']['hoverIconBackgroundColor']['desktop']['value'] ?? '#ededed';
			$activeIconBackgroundColor = $attrs['listGrid']['advanced']['activeIconBackgroundColor']['desktop']['value'] ?? '#ededed';

            $styles[] = $elements->style([
                'attrName'   => 'listGridIconStyles',
                'styleProps' => [
                    'advancedStyles' => [
                        // add icon :after for grid view
                        [
                            'componentName' => 'divi/common',
                            'props'         => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher .divi-engine-grid-view:after",
                                'attr'     => $attrs['listGrid']['advanced']['gridViewIcon'] ?? [],
                                'declarationFunction' => [ DE_D5_Callback::class, 'icon_style_declaration' ]
                            ],
                        ],
                        [
                            'componentName' => 'divi/icon',
                            'props'         => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher .divi-engine-grid-view:after",
                                'attr'     => $attrs['listGrid']['advanced']['gridViewIcon'] ?? [],
                                'property' => 'content',
                                'important' => true
                            ],
                        ],
                        // add icon :after for list view
                        [
                            'componentName' => 'divi/icon',
                            'props'         => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher .divi-engine-list-view:after",
                                'attr'     => $attrs['listGrid']['advanced']['listViewIcon'] ?? [],
                                'property' => 'content',
                                'important' => true
                            ],
                        ],
                        [
                            'componentName' => 'divi/common',
                            'props'         => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher .divi-engine-list-view:after",
                                'attr'     => $attrs['listGrid']['advanced']['listViewIcon'] ?? [],
                                'declarationFunction' => [ DE_D5_Callback::class, 'icon_style_declaration' ]
                            ],
                        ],
                        // add icon color
                        [
                            'componentName' => 'divi/common',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button:after",
                                'attr' => $attrs['listGrid']['advanced']['iconColor'] ?? [],
                                'property' => 'color',
                            ],
                        ],
                        // add hover icon color
                        [
                            'componentName' => 'divi/common',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button.active:after",
                                'attr' => $attrs['listGrid']['advanced']['activeIconColor'] ?? [],
                                'property' => 'color',
                            ],
                        ],
                        // add active icon color
                        [
                            'componentName' => 'divi/common',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button",
                                'attr' => $attrs['listGrid']['advanced']['iconBackgroundColor'] ?? [],
                                'property' => 'background-color',
                            ],
                        ],
                        // add icon background color
                        [
                            'componentName' => 'divi/common',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button:hover",
                                'attr' => $attrs['listGrid']['advanced']['hoverIconBackgroundColor'] ?? [],
                                'property' => 'background-color',
                            ],
                        ],
                        // add hover icon color
                        [
                            'componentName' => 'divi/common',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button:not(.active):hover:after",
                                'attr' => $attrs['listGrid']['advanced']['hoverIconColor'] ?? [],
                                'property' => 'color',
                            ],
                        ],
                        // add active icon background color
                        [
                            'componentName' => 'divi/common',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button.active",
                                'attr' => $attrs['listGrid']['advanced']['activeIconBackgroundColor'] ?? [],
                                'property' => 'background-color',
                            ],
                        ],
                        // add icon spacing
                        [
                            'componentName' => 'divi/spacing',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button",
                                'attr' => $attrs['listGrid']['advanced']['iconSpacing'] ?? [],
                            ],
                        ],
                        // add icon borders
                        [
                            'componentName' => 'divi/border',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button",
                                'attr' => $attrs['listGrid']['advanced']['iconBorderStyles'] ?? [],
                            ],
                        ],
                        // add icon shadow
                        [
                            'componentName' => 'divi/boxShadow',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-engine-grid-list-view-switcher button",
                                'attr' => $attrs['listGrid']['advanced']['iconBoxShadow'] ?? [],
                            ],
                        ],
                    ],
                ],
            ]);

		}

		if ($customGutter == 'on' &&  isset($attrs['grid'])) {


			$styles[] = $elements->style(
				[
					'attrName'   => 'loopCustomGutter',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .divi-filter-archive-loop .divi-filter-loop-container > :not(.no-results-layout),{$args['orderClass']} .divi-filter-archive-loop .loop-grid",
									'attr'     => $attrs['grid']['advanced']['customGutterGap'],
									'property' => 'grid-row-gap',
									'important' => true,
								],
							],
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .divi-filter-archive-loop  .divi-filter-loop-container > :not(.no-results-layout),{$args['orderClass']} .divi-filter-archive-loop .loop-grid",
									'attr'     =>  $attrs['grid']['advanced']['customGutterColumns'],
									'property' => 'grid-column-gap',
									'important' => true,
								],
							],
						],
					],
				]
			);

		}

		if ($preloaderBackgroundColor !== '' && isset($attrs['preloader'])) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'preloaderBackgroundColor',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .ajax-loading",
									'attr'     => $attrs['preloader']['advanced']['background'],
									'property' => 'background-color',
								],
							],
						],
					],
				]
			);
		}

		if ($preloaderColor !== '' &&  isset($attrs['preloader'])) {
			$styles[] = $elements->style(
				[
					'attrName'   => 'preloaderAnimColor',
					'styleProps' => [
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .line",
									'attr'     => $attrs['preloader']['advanced']['color'],
									'property' => 'background-color',
								],
							],
						],
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .donut",
									'attr'     => $attrs['preloader']['advanced']['color'],
									'property' => 'border-top-color',
								],
							],
						],
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .donut.multi",
									'attr'     => $attrs['preloader']['advanced']['color'],
									'property' => 'border-bottom-color',
								],
							],
						],
						'advancedStyles' => [
							[
								'componentName' => 'divi/common',
								'props'         => [
									'selector' => "{$args['orderClass']} .ripple",
									'attr'     => $attrs['preloader']['advanced']['color'],
									'property' => 'border-color',
								],
							],
						],
					],
				]
			);
		}

		// Fix for grouping term title grid-column issue
		// Make grouping term title span all columns so it doesn't take up a grid slot
		$styles[] = $elements->style(
			[
				'attrName'   => 'groupingTermTitleGridColumn',
				'styleProps' => [
					'advancedStyles' => [
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector' => "{$args['orderClass']} .groupping-term-title",
								'attr'     => [
									'desktop' => [
										'value' => '1 / -1'
									],
								],
								'property' => 'grid-column',
							],
						],
						[
							'componentName' => 'divi/common',
							'props'         => [
								'selector' => "{$args['orderClass']} .groupping-term-title + div, {$args['orderClass']} .groupping-term-title + li, {$args['orderClass']} .groupping-term-title + article",
								'attr'     => [
									'desktop' => [
										'value' => '1'
									],
								],
								'property' => 'grid-column-start',
							],
						],
					],
				],
			]
		);

        Style::add(
            [
                'id'            => $args['id'],
                'name'          => $args['name'],
                'orderIndex'    => $args['orderIndex'],
                'storeInstance' => $args['storeInstance'],
                'styles'        => $styles,
            ]
        );
    }
}
