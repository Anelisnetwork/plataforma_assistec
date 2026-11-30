<?php 

namespace DEAF\Modules\FilterPostsItem;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use ET\Builder\FrontEnd\Module\Style;
use DEAF\CLASSES\DE_D5_Callback;

class Styles {
    public static function module_styles( $args ) {
        $attrs    = $args['attrs'] ?? [];
        $elements = $args['elements'];
        if(!$attrs && is_object($elements) && $elements instanceof \ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements){
            $attrs = $elements->module_attrs;
        }
        $itemSelector  = '.'.str_replace(['-', '/'], '_', $args['id']);
        $mainSelector = "{$args['orderClass']}";
        // Module.
        $styles = [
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
                                    'selector' => "{$mainSelector}",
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
            )
        ];

        //Range Slider
        $styles[] = $elements->style(['attrName' => 'rangePrimaryFont']);
        $styles[] = $elements->style(['attrName' => 'rangeSecondaryFont']);
        $styles[] = $elements->style(['attrName' => 'radioButtonText']);
        $styles[] = $elements->style(['attrName' => 'radioButtonTextChecked']);
        $styles[] = $elements->style(['attrName' => 'countText']);
        $styles[] = $elements->style([
            'attrName'   => 'rangeSlider',
            'styleProps' => [
                'advancedStyles' => [
                    [
                        'componentName' => 'divi/common',
                        'props'         => [
                            'selector' =>  "{$mainSelector} .irs-bar, {$mainSelector} .irs-from, {$mainSelector} .irs-to, {$mainSelector} .irs-single, {$mainSelector} span:not(.irs--sharp) .irs-handle>i:first-child, {$mainSelector} .irs-sharp .irs-handle, {$mainSelector} .irs--sharp .irs-handle",
                            'attr' => $attrs['range']['decoration']['primaryColor']['desktop']['value'] ?? [],
                            'property' => 'background',
                            'important' => true,
                        ],
                    ],
                    [
                        'componentName' => 'divi/common',
                        'props'         => [
                            'selector' =>  "{$mainSelector} .irs--sharp .irs-handle>i:first-child, {$mainSelector} .irs-from:before, {$mainSelector} .irs-to:before, {$mainSelector} .irs-single:before",
                            'attr' => $attrs['range']['decoration']['primaryColor']['desktop']['value'] ?? [],
                            'property' => 'border-top-color',
                            'important' => true,
                        ],
                    ],
                    [
                        'componentName' => 'divi/common',
                        'props'         => [
                            'selector' =>  "{$mainSelector} .irs--square .irs-handle, {$mainSelector} .irs--round .irs-handle, {$mainSelector} .irs--sharp .irs-handle",
                            'attr' => $attrs['range']['decoration']['primaryColor']['desktop']['value'] ?? [],
                            'property' => 'border-color',
                            'important' => true,
                        ],
                    ],
                    [
                        'componentName' => 'divi/common',
                        'props'         => [
                            'selector' =>  "{$mainSelector} .irs-line, {$mainSelector} .irs-min, {$mainSelector} .irs-max",
                            'attr' => $attrs['range']['decoration']['secondaryColor']['desktop']['value'] ?? [],
                            'property' => 'background',
                            'important' => true,
                        ],
                    ],
                ]
            ]
        ]);

        // Field
        $filterFieldsAdvancedStyles = [
            // add icon :after for checkbox collapse
            [
                'componentName' => 'divi/icon',
                'props'         => [
                    'selector' => "{$mainSelector} .et_pb_contact_field_radio.is-collapsible.open:after",
                    'attr'     => $attrs['taxonomyFilter']['advanced']['catCollapseCloseIcon'] ?? [],
                    'property' => 'content',
                ],
            ],
            [
                'componentName' => 'divi/icon',
                'props'         => [
                    'selector' => "{$mainSelector} .et_pb_contact_field_radio.is-collapsible:after",
                    'attr'     => $attrs['taxonomyFilter']['advanced']['catCollapseIcon'] ?? [],
                    'property' => 'content',
                ],
            ],
            [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$mainSelector} .et_pb_contact_field_radio.is-collapsible:after",
                    'attr'     => $attrs['taxonomyFilter']['advanced']['catCollapseIconFontSize'] ?? [],
                    'property' => 'font-size',
                ],
            ],
            [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$mainSelector} .et_pb_contact_field_radio.is-collapsible:after",
                    'attr'     => $attrs['taxonomyFilter']['advanced']['catCollapseIconColor'] ?? [],
                    'property' => 'color',
                ],
            ],
            [
                'componentName' => 'divi/icon',
                'props'         => [
                    'selector' => "{$mainSelector} .limit_filter_text.showless:after",
                    'attr'     => $attrs['radio']['advanced']['lessIcon'] ?? [],
                    'property' => 'content',
                ],
            ],
            [
                'componentName' => 'divi/icon',
                'props'         => [
                    'selector' => "{$mainSelector} .limit_filter_text.showmore:after",
                    'attr'     => $attrs['radio']['advanced']['moreIcon'] ?? [],
                    'property' => 'content',
                ],
            ],
            [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$mainSelector} .limit_filter_text.showmore:after, {$mainSelector} .limit_filter_text.showless:after",
                    'attr'     => $attrs['radio']['advanced']['iconSize'] ?? [],
                    'property' => 'font-size',
                ],
            ],
            [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$mainSelector} .limit_filter_text.showmore:after, {$mainSelector} .limit_filter_text.showless:after",
                    'attr'     => $attrs['radio']['advanced']['iconPositionTop'] ?? [],
                    'property' => 'top',
                ],
            ],
            [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$mainSelector} .limit_filter_text.showmore:after, {$mainSelector} .limit_filter_text.showless:after",
                    'attr'     => $attrs['radio']['advanced']['iconPositionRight'] ?? [],
                    'property' => 'right',
                ],
            ],
            [
                'componentName' => 'divi/spacing',
                'props'         => [
                    'selector' => "{$mainSelector} .divi-filter-item, {$mainSelector} .divi-filter-item .et_pb_contact_select",
                    'attr' => $attrs['field']['decoration']['fieldSpacing'] ?? [],
                ],
            ],
            [
                'componentName' => 'divi/font',
                'props'         => [
                     'selector' => "{$mainSelector} .divi-filter-item, {$mainSelector} .divi-filter-item .et_pb_contact_select",
                    'attr' => $attrs['field']['decoration']['fieldFont'] ?? [],
                ],
            ]
        ];
        
        if (!empty($attrs['field']['decoration']['fieldBackgroundColor']['desktop']['value'])) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' =>  "{$mainSelector} .divi-filter-item, {$mainSelector} .divi-filter-item .et_pb_contact_select",
                    'attr' => $attrs['field']['decoration']['fieldBackgroundColor'] ?? [],
                    'property' => 'background-color'
                ],
            ];
        }
        
        if (!empty($attrs['field']['decoration']['fieldTextColor']['desktop']['value'])) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                      'selector' => "{$mainSelector} .divi-filter-item, {$mainSelector} .divi-filter-item .et_pb_contact_select",
                    'attr' => $attrs['field']['decoration']['fieldTextColor'] ?? [],
                    'property' => 'color'
                ],
            ];
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$mainSelector} .et_pb_contact_field[data-type=select]:after",
                    'attr' => $attrs['field']['decoration']['fieldTextColor'] ?? [],
                    'property' => 'border-top-color'
                ],
            ];
        }
        
        if (!empty($attrs['field']['decoration']['fieldFocusBackgroundColor']['desktop']['value'])) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                      'selector' => "{$mainSelector} .divi-filter-item:focus, {$mainSelector} .divi-filter-item .et_pb_contact_select:focus",
                    'attr' => $attrs['field']['decoration']['fieldFocusBackgroundColor'] ?? [],
                    'property' => 'background-color'
                ],
            ];
        }
        
        if (!empty($attrs['field']['decoration']['fieldFocusTextColor']['desktop']['value'])) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$mainSelector} .divi-filter-item:focus, {$mainSelector} .divi-filter-item .et_pb_contact_select:focus",
                    'attr' => $attrs['field']['decoration']['fieldFocusTextColor'] ?? [],
                    'property' => 'color'
                ],
            ];
        }
        
        $styles[] = $elements->style([
            'attrName'   => 'filterFields',
            'styleProps' => [
                'advancedStyles' => $filterFieldsAdvancedStyles
            ]
        ]);
        
        // Field Items Settings
        /*$styles[] = $elements->style(
            array(
                'attrName'   => 'filterItemSettings',
                'styleProps' => array(
                    'advancedStyles' => array(
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'  => "{$mainSelector} .divi-filter-item",
                                'attr'      => $attrs['general']['advanced']['labelPaddingTop'] ?? array(),
                                'property'  => 'margin-top',
                                'important' => true,
                            ),
                        ),
                        array(
                            'componentName' => 'divi/spacing',
                            'props'         => array(
                                'selector' => "{$mainSelector} .divi-filter-item",
                                'attr'     => $attrs['general']['advanced']['filterOptionSpacing']['decoration']['spacing'] ?? array(),
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'            => "{$mainSelector} .divi-filter-item .radio-image-swatch-cont, {$mainSelector} .divi-filter-item .et_pb_contact_select",
                                'attr'                => $attrs['general']['advanced']['filterOptionLabelSpacing']['decoration']['spacing'] ?? array(),
                                'declarationFunction' => array( DE_D5_Callback::class, 'filterOptionLabelSpacingStyle' ),
                            ),
                        ),
                    ),
                ),
            )
        );*/

        // Decoration
        $styles[] = $elements->style([
            'attrName'   => 'filterPostsItemDecoration',
            'styleProps' => [
                'advancedStyles' => [
                    [
                        'componentName' => 'divi/sizing',
                        'props' => [
                            'selector' => "{$mainSelector}",
                            'attr' => $attrs['module']['decoration']['sizing'] ?? [],
                        ]
                    ],
                    [
                        'componentName' => 'divi/spacing',
                        'props' => [
                            'selector' => "{$mainSelector}",
                            'attr' => $attrs['module']['decoration']['spacing'] ?? [],
                        ]
                    ],
                    [
                        'componentName' => 'divi/boxShadow',
                        'props' => [
                            'selector' => "{$mainSelector}",
                            'attr' => $attrs['module']['decoration']['boxShadow'] ?? [],
                        ]
                    ],
                    [
                        'componentName' => 'divi/filters',
                        'props' => [
                            'selector' => "{$mainSelector}",
                            'attr' => $attrs['module']['decoration']['filters'] ?? [],
                        ]
                    ],
                    [
                        'componentName' => 'divi/transform',
                        'props' => [
                            'selector' => "{$mainSelector}",
                            'attr' => $attrs['module']['decoration']['transform'] ?? [],
                        ]
                    ],
                    // !!! VB has `divi/animation` style component, but not in FE. !!!
                    [
                        'componentName' => 'divi/animation',
                        'props' => [
                            'selector' => "{$mainSelector}",
                            'attr' => $attrs['module']['decoration']['transition'] ?? [],
                        ]
                    ]
                ]
            ]
        ]);
        // Get gap value safely - handle both string and nested array structures
        $gapValue = '20px'; // default
        if (isset($attrs['radio']['advanced']['gap'])) {
            $gap = $attrs['radio']['advanced']['gap'];
            if (is_string($gap)) {
                $gapValue = $gap;
            } elseif (isset($gap['desktop']['value'])) {
                $gapValue = $gap['desktop']['value'];
            } elseif (isset($gap['desktop']) && is_string($gap['desktop'])) {
                $gapValue = $gap['desktop'];
            }
        }

        $inlineSpacingHorizontal = '8px';
        if (isset($attrs['radio']['advanced']['inlineSpacingHorizontal']['desktop']['value'])) {
            $inlineSpacingHorizontal = $attrs['radio']['advanced']['inlineSpacingHorizontal']['desktop']['value'];
        }
        $inlineSpacingVertical = '8px';
        if (isset($attrs['radio']['advanced']['inlineSpacingVertical']['desktop']['value'])) {
            $inlineSpacingVertical = $attrs['radio']['advanced']['inlineSpacingVertical']['desktop']['value'];
        }

        $inlineSpacingSelector = "{$mainSelector}.inline_checkboxes .radio-image-swatch-cont,{$mainSelector}.inline_checkboxes .et_pb_contact_field_radio";
        
        $radioInlineGaps = 
        array(
            'desktop' => array(
            'value' => array(
                'padding' => array(),
                'margin' => array(
                    'right' => $gapValue,
                    'syncVertical' => 'off',
                    'syncHorizontal' => 'off',
                    'left' => '0px',
                    'top' => '0px',
                    'bottom' => '0px',
                )
            )
        )
        );
        // Radio Inline Gap.
        $styles[] = $elements->style(
            array(
                'attrName'   => 'radioInlineGaps',
                'styleProps' => array(
                    'advancedStyles' => array(
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => $inlineSpacingSelector,
                                'attr'     => array( 'desktop' => array( 'value' => $inlineSpacingHorizontal ) ),
                                'property' => 'margin-right',
                                'important' => true,
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => $inlineSpacingSelector,
                                'attr'     => array( 'desktop' => array( 'value' => $inlineSpacingVertical ) ),
                                'property' => 'margin-bottom',
                                'important' => true,
                            ),
                        ),
                        array(
                            'componentName' => 'divi/spacing',
                            'props'         => array(
                                'selector' => $inlineSpacingSelector,
                                'attr'     =>  $radioInlineGaps ?? array(),
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "{$mainSelector} .divi-radio-buttons .et_pb_contact_field_radio input+label, 
                                {$mainSelector} .divi-radio-tick_box .checkmark, 
                                {$mainSelector} .divi-radio-tick_box.radio-choice-radio .divi-checkboxmulti input ~ .checkmark",
                                'attr'     => $attrs['radio']['advanced']['inputBackgroundColor'] ?? array(),
                                'property' => 'background-color',
                                'important' => true,
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "
                                {$mainSelector} .divi-radio-buttons .et_pb_contact_field_radio input:checked+label, 
                                {$mainSelector} .divi-radio-tick_box.radio-choice-check input:checked ~ .checkmark, 
                                {$mainSelector} .divi-radio-tick_box input:checked~.checkmark,
                                {$mainSelector} .divi-radio-tick_box.radio-choice-radio .divi-checkboxmulti input:checked ~ .checkmark, 
                                {$mainSelector} .divi-radio-tick_box .divi-checkboxmulti input:checked ~ .checkmark",
                                'attr'     => $attrs['radio']['advanced']['inputCheckedBackgroundColor'] ?? array(),
                                'property' => 'background-color',
                                'important' => true,
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "
                                {$mainSelector} .divi-radio-tick_box .checkmark:after",
                                'attr'     => $attrs['radio']['advanced']['inputCheckedTickColor'] ?? array(),
                                'property' => 'border-color',
                                'important' => true,
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "
                                {$mainSelector} .divi-radio-tick_box.radio-choice-radio .divi-checkboxsingle input:checked ~ .checkmark:after",
                                'attr'     => $attrs['radio']['advanced']['inputCheckedTickColor'] ?? array(),
                                'property' => 'background-color',
                                'important' => true,
                            ),
                        ),
                    ),
                ),
            )
        );
        
        // Star Settings
        $styles[] = $elements->style(
            array(
                'attrName'   => 'star',
                'styleProps' => array(
                    'advancedStyles' => array(
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'            => "{$mainSelector} .divi-filter-item .star-rating:before",
                               'attr' => $attrs['rating']['advanced']['backgroundColor'] ?? array(),
                                'property' => 'color',
                                'important' => true,
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'            => "{$mainSelector} .divi-swatch .et_pb_contact_field_radio label .star-rating span:before",
                                'attr'                => $attrs['rating']['advanced']['color'] ?? array(),
                                'property' => 'color',
                                'important' => true,
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'            => "{$mainSelector} .divi-swatch .et_pb_contact_field_radio input:checked~label .star-rating span:before,{$mainSelector} .divi-swatch .et_pb_contact_field_radio label:hover .star-rating span:before",
                                'attr'                => $attrs['rating']['advanced']['activeColor'] ?? array(),
                                'property' => 'color',
                                'important' => true,
                            ),
                        ),
                    ),
                ),
            )
        );
        
         $styles[] = $elements->style(
            array(
                'attrName'   => 'filterCount',
                'styleProps' => array(
                    'advancedStyles' => array(
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'            => "{$mainSelector} .divi-filter-item span.et_pb_contact_field_radio .radio-count",
                                'attr'                => $attrs['filterCount']['advanced']['distanceTop'] ?? array(),
                                'property' => 'top',
                                'important' => true,
                            ),
                        ),
                    )
                )
            )
        );
        // Swatch Settings
        $styles[] = $elements->style(
            array(
                'attrName'   => 'swatch',
                'styleProps' => array(
                    'advancedStyles' => array(
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'            => "{$mainSelector} .radio-image-swatch-cont :is(label, label i), {$mainSelector} .divi-swatch .et_pb_contact_field_radio label:not([data-value=all]), {$mainSelector}  .radio-image-swatch .radio-image-swatch-cont label",
                                'attr'                => $attrs['swatch']['advanced']['style'] ?? array(),
                                'declarationFunction' => array( DE_D5_Callback::class, 'swatch_style' ),
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'            => "{$mainSelector} .divi-swatch .et_pb_contact_field_radio label:not([data-value=all]) i, {$mainSelector} .radio-image-swatch .radio-image-swatch-cont label i",
                                'attr'                => $attrs['swatch']['advanced']['style'] ?? array(),
                                'declarationFunction' => array( DE_D5_Callback::class, 'swatch_style' ),
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "{$mainSelector} .divi-swatch .divi-radio-image_swatch .radio-image-swatch-cont label, {$mainSelector} .divi-swatch .et_pb_contact_field_radio label:not([data-value='all']), {$mainSelector} .radio-image-swatch .radio-image-swatch-cont label",
                                'attr'     => $attrs['swatch']['advanced']['width'] ?? array(),
                                'property' => 'width',
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "{$mainSelector} .divi-swatch .divi-radio-image_swatch .radio-image-swatch-cont label, {$mainSelector} .divi-swatch .et_pb_contact_field_radio label:not([data-value='all']), {$mainSelector} .radio-image-swatch .radio-image-swatch-cont label",
                                'attr'     => $attrs['swatch']['advanced']['height'] ?? array(),
                                'property' => 'height',
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "{$mainSelector} .divi-swatch .divi-radio-image_swatch .radio-image-swatch-cont label, {$mainSelector} .divi-swatch .et_pb_contact_field_radio label:not([data-value='all']), {$mainSelector} .radio-image-swatch .radio-image-swatch-cont label",
                                'attr'     => $attrs['swatch']['advanced']['backgroundColor'] ?? array(),
                                'property' => 'background-color',
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "{$mainSelector} .divi-swatch .divi-radio-image_swatch .radio-image-swatch-cont label, {$mainSelector} .divi-swatch .et_pb_contact_field_radio label:not([data-value='all']), {$mainSelector} .radio-image-swatch .radio-image-swatch-cont label",
                                'attr'     => $attrs['swatch']['advanced']['borderColor'] ?? array(),
                                'property' => 'border-color',
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "{$mainSelector} .divi-swatch .divi-radio-image_swatch input:checked ~ .radio-image-swatch-cont label, {$mainSelector} .divi-swatch .et_pb_contact_field_radio label.selected, {$mainSelector} .divi-swatch .et_pb_contact_field_radio input:checked ~ .radio-image-swatch-cont label",
                                'attr'     => $attrs['swatch']['advanced']['activeBackgroundColor'] ?? array(),
                                'property' => 'background-color',
                                'important' => true
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                               'selector' => "{$mainSelector} .divi-swatch .divi-radio-image_swatch input:checked ~ .radio-image-swatch-cont label, {$mainSelector} .divi-swatch .et_pb_contact_field_radio label.selected, {$mainSelector} .divi-swatch .et_pb_contact_field_radio input:checked ~ .radio-image-swatch-cont label",
                                'attr'     => $attrs['swatch']['advanced']['activeBorderColor'] ?? array(),
                                'property' => 'border-color',
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector' => "{$mainSelector} .divi-swatch .divi-radio-image_swatch .radio-image-swatch-cont label, {$mainSelector} .divi-swatch .et_pb_contact_field_radio label:not([data-value='all']), {$mainSelector} .radio-image-swatch .radio-image-swatch-cont label",
                                'attr'     => $attrs['swatch']['advanced']['borderWidth'] ?? array(),
                                'property' => 'border-width',
                            ),
                        ),
                        array(
                            'componentName' => 'divi/common',
                            'props'         => array(
                                'selector'            => "{$mainSelector} .divi-swatch .et_pb_contact_field_radio label",
                                'attr'                => $attrs['swatch']['advanced']['alignment'] ?? array(),
                                'declarationFunction' => array( DE_D5_Callback::class, 'swatch_alignment_style' ),
                            ),
                        ),
                    ),
                ),
            )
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
