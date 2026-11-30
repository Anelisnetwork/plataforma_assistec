<?php
namespace Elicus\Modules\BlogExtras\BlogExtrasTraits;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Options\Text\TextStyle;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Layout\Components\StyleCommon\CommonStyle;
use ET\Builder\Packages\StyleLibrary\Utils\StyleDeclarations;
use Elicus\Modules\BlogExtras\BlogExtras;

trait ModuleStylesTrait {

    use CustomCssTrait;
    use StyleDeclarationTrait;


    public static function module_styles( $args ) {
        $attrs          = $args['attrs'] ?? [];
        $order_class    = $args['orderClass'];
        $elements       = $args['elements'];
        $settings       = $args['settings'] ?? [];

        $styles = [
            // Element: Module.
            $elements->style([
                'attrName'   => 'module',
                'styleProps' => [
                    'disabledOn' => [
                        'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
                    ],
                ],
            ]),

            TextStyle::style([
                'selector' => $args['orderClass'],
                'attr'     => $attrs['module']['advanced']['text'] ?? [],
            ]),

            CssStyle::style([
                'selector'  => $args['orderClass'],
                'attr'      => $attrs['css'] ?? [],
                'cssFields' => self::custom_css(),
            ]),

            $elements->style([
                'attrName' => 'title',
            ]),

            $elements->style([
                'attrName' => 'body',
            ]),

            $elements->style([
                'attrName' => 'meta',
            ])
        ];

        $layout                                 = $attrs['module']['advanced']['layout']['desktop']['value'] ?? 'grid_extended';
        $masony_layout                          = $attrs['module']['advanced']['masonryLayout']['desktop']['value'] ?? 'vertical_grid';
        $slider_layout                          = $attrs['module']['advanced']['sliderLayout']['desktop']['value'] ?? 'background_cover';
        $show_pagination                        = $attrs['pagination']['advanced']['show']['desktop']['value'] ?? 'off';
        $pagination_type                        = $attrs['pagination']['advanced']['type']['desktop']['value'] ?? 'on';
        $use_filterable_blog                    = $attrs['filterableCategory']['advanced']['useFilterableBlog']['desktop']['value'] ?? 'off';
        $show_read_more                         = $attrs['readMore']['advanced']['show']['desktop']['value'] ?? 'on';
        $use_read_more_button                   = $attrs['readMore']['advanced']['useReadMoreButton']['desktop']['value'] ?? 'off';
        $show_image_on_mobile                   = $attrs['posts']['advanced']['showFeaturedImageMobile']['desktop']['value'] ??  'on';
        $show_categories                        = $attrs['posts']['advanced']['showCategories']['desktop']['value'] ?? 'on';
        $color_from_terms                       = $attrs['category']['advanced']['colorFromTerms']['desktop']['value'] ?? 'off';
        $category_colors                        = $attrs['category']['advanced']['color']['desktop']['value'] ?? [];
        $block_extended_overlay                 = $attrs['module']['advanced']['blockExtendedOverlay']['desktop']['value'] ?? '';
        $image_position                         = $attrs['module']['advanced']['imagePosition']['desktop']['value'] ?? 'top';
        $masonry_block_extended_image_position  = $attrs['module']['advanced']['masonryBlockExtendedImagePosition']['desktop']['value'] ?? 'top';
        $slider_block_extended_image_position   = $attrs['module']['advanced']['sliderBlockExtendedImagePosition']['desktop']['value'] ?? 'top';
        $read_more                              = $attrs['readMore']['decoration']['button']['desktop']['value'] ?? [];
        $enable_custom_read_more                = $read_more['enable'] ?? 'off';
        $enable_read_more_icon                  = $read_more['icon']['enable'] ?? 'on';

        $enable_coverflow_shadow                = $attrs['slider']['advanced']['enableCoverflowShadow']['desktop']['value'] ?? 'off';
        $show_control_dots                      = $attrs['dots']['advanced']['show']['desktop']['value'] ?? 'off';
        $show_arrows                            = $attrs['arrows']['advanced']['show']['desktop']['value'] ?? 'off';
        $dots_style                             = $attrs['dots']['advanced']['style']['desktop']['value'] ?? 'solid_dot';
        $equalize_slides_height                 = $attrs['slider']['advanced']['equalizeSlidesHeight']['desktop']['value'] ?? 'off';

        $masonry                = false;
        $slider                 = false;

        if ( 'masonry' === $layout ) {
            $layout     = $masony_layout;
            $masonry    = true;
            array_push(
                $styles,
                CommonStyle::style( [
                    'selector' => "{$order_class} .el-dbe-blog-extra .el-isotope-item",
                    'attr'     => $attrs['module']['advanced']['columns'],
                    'declarationFunction' => [ BlogExtras::class, 'masonry_columns_declaration' ],
                    'important' => true,
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .el-dbe-blog-extra .el-isotope-item-gutter",
                    'attr'     => $attrs['module']['advanced']['columns'],
                    'declarationFunction' => [ BlogExtras::class, 'masonry_gutter_declaration' ]
                ] )
            );
        } else if ( 'vertical_grid' === $layout ) {
            array_push(
                $styles,
                CommonStyle::style( [
                    'selector' => "{$order_class} .el_dbe_vertical_grid",
                    'attr'     => $attrs['module']['advanced']['columns'],
                    'declarationFunction' => [ BlogExtras::class, 'columns_declaration' ]
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .vertical_grid",
                    'attr'     => $attrs['module']['advanced']['layout'],
                    'declarationFunction' => function ($params) {
                        $declarations = new StyleDeclarations([
                            'returnType' => 'string'
                        ]);
                        $declarations->add( 'display', 'flex' );
                        $declarations->add( 'flex-wrap', 'wrap' );
                        $declarations->add( 'width', '100%' );

                        return $declarations->value();
                    }
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .el_dbe_vertical_grid .post-meta",
                    'attr'     => $attrs['module']['advanced']['layout'],
                    'declarationFunction' => function ($params) {
                        $declarations = new StyleDeclarations([
                            'returnType' => 'string'
                        ]);
                        $declarations->add( 'align-self', 'flex-end' );
                        
                        return $declarations->value();
                    }
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .el_dbe_vertical_grid",
                    'attr'     => $attrs['module']['advanced']['columns'],
                    'declarationFunction' => [ BlogExtras::class, 'columns_margin_declaration' ],
                    'selectorFunction' => function( $params ) use ( $attrs, $order_class ) {
                        $breakpoint = $params['breakpoint'];
                        $column     = $params['attr'][$breakpoint]['value']['number'];
                        return "{$order_class} .el_dbe_vertical_grid:nth-child({$column}n+$column)";
                    }
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .el_dbe_vertical_grid",
                    'attr'     => $attrs['module']['advanced']['columns'],
                    'declarationFunction' => [ BlogExtras::class, 'columns_clear_declaration' ],
                    'selectorFunction' => function( $params ) use ( $attrs, $order_class ) {
                        $breakpoint = $params['breakpoint'];
                        $column     = $params['attr'][$breakpoint]['value']['number'];
                        return "{$order_class} .el_dbe_vertical_grid:nth-child({$column}n+1)";
                    }
                ] )
            );
        }

        if ( 'full_width' === $layout ) {
            array_push(
                $styles,
                $elements->style([
                    'attrName' => 'fullWidthDate',
                ])
            );
        }

        if ( 'slider' === $layout ) {
            $layout = $slider_layout;
            $slider = true;
            array_push(
                $styles,
                $elements->style([
                    'attrName' => 'slider',
                ])
            );
            if ( 'on' === $show_control_dots ) {
                array_push(
                    $styles,
                    $elements->style([
                        'attrName' => 'dots',
                    ])
                );
            }
            if ( 'on' === $show_arrows ) {
                array_push(
                    $styles,
                    $elements->style([
                        'attrName' => 'arrows',
                    ])
                );
            }
        }

        if ( 'off' === $show_image_on_mobile ) {
            array_push(
                $styles,
                CommonStyle::style( [
                    'selector' => "{$order_class} .et_pb_post_extra:not(.el_dbe_full_width_background) .post-media, {$order_class} .et_pb_post_extra:not(.el_dbe_full_width_background) .post-media-container",
                    'attr'     => $attrs['posts']['advanced']['showFeaturedImageMobile'],
                    'declarationFunction' => function ($params) {
                        $declarations = new StyleDeclarations([
                            'returnType' => 'string',
                            'important'  => [
                                'display' => true,
                            ],
                        ]);
                        $declarations->add('display', 'none');
                        return $declarations->value();
                    },
                    'atRules' => '@media only screen and (max-width: 767px)'
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .et_pb_post_extra.el_dbe_full_width .post-content",
                    'attr'     => $attrs['posts']['advanced']['showFeaturedImageMobile'],
                    'declarationFunction' => function ($params) {
                        $declarations = new StyleDeclarations([
                            'returnType' => 'string'
                        ]);
                        $declarations->add('margin-left', '0');
                        $declarations->add('padding', '0');
                        return $declarations->value();
                    },
                    'atRules' => '@media only screen and (max-width: 767px)'
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-content, {$order_class} .et_pb_post_extra.el_dbe_block_extended.et_pb_no_thumb .post-content",
                    'attr'     => $attrs['posts']['advanced']['showFeaturedImageMobile'],
                    'declarationFunction' => function ($params) {
                        $declarations = new StyleDeclarations([
                            'returnType' => 'string'
                        ]);
                        $declarations->add('padding', '20px');
                        return $declarations->value();
                    },
                    'atRules' => '@media only screen and (max-width: 767px)'
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .et_pb_post_extra.el_dbe_block_extended.image-top .post-categories",
                    'attr'     => $attrs['posts']['advanced']['showFeaturedImageMobile'],
                    'declarationFunction' => function ($params) {
                        $declarations = new StyleDeclarations([
                            'returnType' => 'string'
                        ]);
                        $declarations->add('position', 'relative');
                        return $declarations->value();
                    },
                    'atRules' => '@media only screen and (max-width: 767px)'
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .et_pb_post_extra.el_dbe_list .post-media + .post-content",
                    'attr'     => $attrs['posts']['advanced']['showFeaturedImageMobile'],
                    'declarationFunction' => function ($params) {
                        $declarations = new StyleDeclarations([
                            'returnType' => 'string'
                        ]);
                        $declarations->add('width', '100%');
                        return $declarations->value();
                    },
                    'atRules' => '@media only screen and (max-width: 767px)'
                ] )
            );
        }

        if ( 'on' === $show_categories ) {
            array_push(
                $styles,
                CommonStyle::style( [
                    'selector' => "{$order_class} .et_pb_post.et_pb_post_extra .post-categories a, {$order_class} .et_pb_post_extra.et_pb_no_thumb .post-categories a",
                    'attr'     => $attrs['category']['advanced']['color'],
                    'declarationFunction' => function ($params) {
                        $text_color = $params['attrValue']['textColor'];
                        $bg_color   = $params['attrValue']['backgroundColor'];
                        
                        $declarations = new StyleDeclarations([
                            'returnType' => 'string',
                            'important'  => [
                                'color' => true,
                            ],
                        ]);

                        if ( '' !== $text_color ) {
                            $declarations->add('color', $text_color);
                        }

                        if ( '' !== $bg_color ) {
                            $declarations->add('background-color', $bg_color);
                            $declarations->add('border-color', $bg_color);
                        }
                        
                        if ( '' !== $bg_color || '' !== $text_color ) {
                            return $declarations->value();
                        }

                        return '';
                        
                    }
                ] )
            );

            if ( 'block_extended' !== $layout && 'grid_extended' !== $layout && 'off' === $color_from_terms && '' === $category_colors['backgroundColor'] ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .et_pb_post_extra .post-categories a, {$order_class} .et_pb_post_extra.et_pb_no_thumb .post-categories a",
                        'attr'     => [ 'desktop' => [ 'value' => '0' ] ],
                        'property' => "margin-right",
                    ] )
                );
            }

            if ( '' !== $category_colors['backgroundColor'] || 'on' === $color_from_terms ) {
                if ( 'box_extended' === $layout || 'classic' === $layout ) {
                    array_push(
                        $styles,
                        CommonStyle::style( [
                            'selector' => "{$order_class} .et_pb_post_extra .post-categories a, {$order_class} .et_pb_post_extra.et_pb_no_thumb .post-categories a",
                            'attr'     => [ 'desktop' => [ 'value' => '5px' ] ],
                            'property' => "padding",
                        ] )
                    );
                }

                if ( 'full_width' === $layout || 'full_width_background' === $layout || 'vertical_grid' === $layout ) {
                    array_push(
                        $styles,
                        CommonStyle::style( [
                            'selector' => "{$order_class} .et_pb_post_extra .post-categories a, {$order_class} .et_pb_post_extra.et_pb_no_thumb .post-categories a",
                            'attr'     => [ 'desktop' => [ 'value' => '2px 4px' ] ],
                            'property' => "padding",
                        ] )
                    );
                }

                if ( 'vertical_grid' === $layout ) {
                    array_push(
                        $styles,
                        CommonStyle::style( [
                            'selector' => "{$order_class} .et_pb_post_extra .post-categories, {$order_class} .et_pb_post_extra.et_pb_no_thumb .post-categories",
                            'attr'     => [ 'desktop' => [ 'value' => '5px' ] ],
                            'property' => "margin-bottom",
                        ] )
                    );
                }
            }
        }

        if ( $masonry && 'block_extended' === $layout ) {
            $image_position = $masonry_block_extended_image_position;
        }

        if ( $slider && 'block_extended' === $layout ) {
            $image_position = $slider_block_extended_image_position;
        }

        if ( 'block_extended' === $layout && ( 'background' === $image_position || 'alternate' === $image_position ) ) {
            if ( $masonry ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-media:before",
                        'attr'     => $attrs['module']['advanced']['masonryBlockExtendedOverlay'],
                        'property' => "background",
                    ] )
                );
            } else if ( $slider ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-media:before",
                        'attr'     => $attrs['module']['advanced']['sliderBlockExtendedOverlay'],
                        'property' => "background",
                    ] )
                );
            } else {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-media:before",
                        'attr'     => $attrs['module']['advanced']['blockExtendedOverlay'],
                        'property' => "background",
                    ] )
                );
            }

            array_push(
                $styles,
                CommonStyle::style( [
                    'selector' => "{$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-content, {$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-meta",
                    'attr'     => [ 'desktop' => [ 'value' => 'transparent' ] ],
                    'property' => "background-color",
                ] ),
                CommonStyle::style( [
                    'selector' => "{$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-meta, {$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-content *, {$order_class} .et_pb_post_extra.el_dbe_block_extended.image-background .post-meta a",
                    'attr'     => [ 'desktop' => [ 'value' => '#fff' ] ],
                    'property' => "color",
                ] )
            );

        }

        if ( 'on' === $show_pagination && ! $slider ) {
            if ( 'on' === $pagination_type ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .el-loader",
                        'attr'     => $attrs['pagination']['advanced']['loaderColor'],
                        'property' => "color",
                        'important' => true,
                    ] ),
                    $elements->style([
                        'attrName' => 'loadMore',
                    ])
                );
            }

            if ( 'off' === $pagination_type ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .el-blog-pagination a.page-numbers",
                        'attr'     => $attrs['pagination']['advanced']['pageBackgroundColor'],
                        'property' => "background",
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .el-blog-pagination .page-numbers.current",
                        'attr'     => $attrs['pagination']['advanced']['activePageBackgroundColor'],
                        'property' => "background",
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .el-blog-pagination a.page-numbers",
                        'attr'     => $attrs['pagination']['advanced']['pageColor'],
                        'property' => "color",
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .el-blog-pagination .page-numbers.current",
                        'attr'     => $attrs['pagination']['advanced']['activePageColor'],
                        'property' => "color",
                    ] ),
                );
            }

            array_push(
                $styles,
                $elements->style([
                    'attrName' => 'pagination',
                ])
            );
        }

        if ( 'on' === $show_read_more && 'on' === $use_read_more_button ) {
            array_push(
                $styles,
                $elements->style([
                    'attrName' => 'readMore',
                ]),
            );
        }

        array_push(
            $styles,
            CommonStyle::style( [
                'selector' => "{$order_class} .et_overlay:before",
                'attr'     => $attrs['overlay']['advanced']['iconColor'],
                'property' => "color",
                'important'=> true,
            ] ),
            CommonStyle::style( [
                'selector' => "{$order_class} .et_overlay",
                'attr'     => $attrs['overlay']['advanced']['overlayColor'],
                'property' => "background-color",
                'important'=> true,
            ] ),
            CommonStyle::style( [
                'selector' => "{$order_class} .post-content p:not(.post-meta)",
                'attr'     => $attrs['posts']['advanced']['contentColor'],
                'property' => "color",
                'important'=> true,
            ] )
        );

        if ( 'on' === $use_filterable_blog ) {
            array_push(
                $styles,
                $elements->style([
                    'attrName' => 'filterableCategory',
                ]),
                $elements->style([
                    'attrName' => 'activeFilterableCategory',
                ])
            );
        }

        if ( $slider ) {
            if ( 'on' === $enable_coverflow_shadow ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-container-3d .swiper-slide-shadow-left",
                        'attr'     => $attrs['slider']['advanced']['coverflowShadowColor'],
                        'declarationFunction' => function ($params) {
                            $shadow_color = $params['attrValue'];
                            
                            $declarations = new StyleDeclarations([
                                'returnType' => 'string',
                            ]);

                            if ( '' !== $shadow_color ) {
                                $gardient = sprintf( 'linear-gradient(to left,%1$s,rgba(0,0,0,0));', esc_attr( $shadow_color ) );
                                $declarations->add('background-image', $gardient);
                                return $declarations->value();
                            }

                            return '';
                        }
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .wiper-container-3d .swiper-slide-shadow-right",
                        'attr'     => $attrs['slider']['advanced']['coverflowShadowColor'],
                        'declarationFunction' => function ($params) {
                            $shadow_color = $params['attrValue'];
                            
                            $declarations = new StyleDeclarations([
                                'returnType' => 'string',
                            ]);

                            if ( '' !== $shadow_color ) {
                                $gardient = sprintf( 'linear-gradient(to right,%1$s,rgba(0,0,0,0));', esc_attr( $shadow_color ) );
                                $declarations->add('background-image', $gardient);
                                return $declarations->value();
                            }

                            return '';
                        }
                    ] )
                );
            } else {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-container-3d .swiper-slide-shadow-left, {$order_class} .swiper-container-3d .swiper-slide-shadow-right",
                        'attr'     => [ 'desktop' => [ 'value' => 'none' ] ],
                        'property' => "background-image",
                    ] )
                );
            }

            if ( 'on' === $show_control_dots ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-pagination-bullet",
                        'attr'     => $attrs['dots']['advanced']['inactiveColor'],
                        'property' => "background"
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .transparent_dot .swiper-pagination-bullet",
                        'attr'     => $attrs['dots']['advanced']['inactiveColor'],
                        'property' => "border-color",
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-pagination-bullet.swiper-pagination-bullet-active",
                        'attr'     => $attrs['dots']['advanced']['activeColor'],
                        'property' => "background"
                    ] )
                );

                if ( 'stretched_dot' === $dots_style ) {
                    array_push(
                        $styles,
                        CommonStyle::style( [
                            'selector' => "{$order_class} .stretched_dot .swiper-pagination-bullet",
                            'attr'     => $attrs['slider']['advanced']['transitionDuration'],
                            'declarationFunction' => function ($params) {
                                $transition_duration = $params['attrValue'];
                                
                                $declarations = new StyleDeclarations([
                                    'returnType' => 'string',
                                ]);

                                if ( '' !== $transition_duration ) {
                                    $transition_duration = sprintf( 'all %1$sms ease;', intval( $transition_duration ) );
                                    $declarations->add('transition', $transition_duration);
                                    return $declarations->value();
                                }

                                return '';
                            }
                        ] )
                    );
                }
            }

            if ( 'on' === $show_arrows ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-button-prev::after, {$order_class} .swiper-button-next::after",
                        'attr'     => $attrs['arrows']['advanced']['color'],
                        'property' => "color"
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-button-prev::after, {$order_class} .swiper-button-next::after",
                        'attr'     => $attrs['arrows']['advanced']['fontSize'],
                        'property' => "font-size",
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-button-prev",
                        'attr'     => $attrs['arrows']['advanced']['showOnHover'],
                        'declarationFunction' => function ($params) {
                            $show_on_hover = $params['attrValue'];
                            
                            $declarations = new StyleDeclarations([
                                'returnType' => 'string',
                            ]);

                            if ( 'on' === $show_on_hover ) {
                                $declarations->add('visibility', 'hidden');
                                $declarations->add('opacity', '0');
                                $declarations->add('transform', 'translateX(40px)translateY(-50%)');
                                $declarations->add('transition', 'all 300ms ease');
                                return $declarations->value();
                            }

                            return '';
                        }
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class}:hover .swiper-button-prev",
                        'attr'     => $attrs['arrows']['advanced']['showOnHover'],
                        'declarationFunction' => function ($params) {
                            $show_on_hover = $params['attrValue'];
                            
                            $declarations = new StyleDeclarations([
                                'returnType' => 'string',
                            ]);

                            if ( 'on' === $show_on_hover ) {
                                $declarations->add('visibility', 'visible');
                                $declarations->add('opacity', '1');
                                $declarations->add('transform', 'translateX(0)translateY(-50%)');
                                return $declarations->value();
                            }

                            return '';
                        }
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-button-next",
                        'attr'     => $attrs['arrows']['advanced']['showOnHover'],
                        'declarationFunction' => function ($params) {
                            $show_on_hover = $params['attrValue'];
                            
                            $declarations = new StyleDeclarations([
                                'returnType' => 'string',
                            ]);

                            if ( 'on' === $show_on_hover ) {
                                $declarations->add('visibility', 'hidden');
                                $declarations->add('opacity', '0');
                                $declarations->add('transform', 'translateX(-40px)translateY(-50%)');
                                $declarations->add('transition', 'all 300ms ease');
                                return $declarations->value();
                            }

                            return '';
                        }
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class}:hover .swiper-button-next",
                        'attr'     => $attrs['arrows']['advanced']['showOnHover'],
                        'declarationFunction' => function ($params) {
                            $show_on_hover = $params['attrValue'];
                            
                            $declarations = new StyleDeclarations([
                                'returnType' => 'string',
                            ]);

                            if ( 'on' === $show_on_hover ) {
                                $declarations->add('visibility', 'visible');
                                $declarations->add('opacity', '1');
                                $declarations->add('transform', 'translateX(0)translateY(-50%)');
                                return $declarations->value();
                            }

                            return '';
                        }
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-button-prev.swiper-button-disabled, {$order_class} .swiper-button-next.swiper-button-disabled, {$order_class}:hover .swiper-button-prev.swiper-button-disabled, {$order_class}:hover .swiper-button-next.swiper-button-disabled",
                        'attr'     => $attrs['arrows']['advanced']['showOnHover'],
                        'declarationFunction' => function ($params) {
                            $show_on_hover = $params['attrValue'];
                            
                            $declarations = new StyleDeclarations([
                                'returnType' => 'string',
                            ]);

                            if ( 'on' === $show_on_hover ) {
                                $declarations->add('opacity', '0.35');
                                return $declarations->value();
                            }

                            return '';
                        }
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-button-prev::after, {$order_class} .swiper-button-next::after",
                        'attr'     => $attrs['arrows']['advanced']['backgroundColor'],
                        'property' => "background"
                    ] )
                );
            }

            if ( 'on' === $equalize_slides_height ) {
                array_push(
                    $styles,
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-wrapper",
                        'attr'     => [ 'desktop' => [ 'value' => 'stretch' ] ],
                        'property' => "align-items"
                    ] ),
                    CommonStyle::style( [
                        'selector' => "{$order_class} .swiper-slide",
                        'attr'     => [ 'desktop' => [ 'value' => 'auto' ] ],
                        'property' => "height"
                    ] )
                );
            }
        }

        Style::add([
            'id'            => $args['id'],
            'name'          => $args['name'],
            'orderIndex'    => $args['orderIndex'],
            'storeInstance' => $args['storeInstance'],
            'styles'        => $styles,
        ]);
    }
}