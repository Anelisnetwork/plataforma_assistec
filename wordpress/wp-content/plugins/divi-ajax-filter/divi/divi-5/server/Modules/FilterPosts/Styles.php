<?php 

namespace DEAF\Modules\FilterPosts;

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
        // Safely get values, handling both nested array and direct string formats
        $appearance = '';
        if (isset($attrs['layout']['advanced']['appearance'])) {
            $app = $attrs['layout']['advanced']['appearance'];
            if (is_string($app)) {
                $appearance = $app;
            } elseif (isset($app['desktop']['value'])) {
                $appearance = $app['desktop']['value'];
            } elseif (isset($app['desktop']) && is_string($app['desktop'])) {
                $appearance = $app['desktop'];
            }
        }
        
        $toggleIndividualItems = '';
        if (isset($attrs['mobile']['advanced']['toggleIndividualItems'])) {
            $tii = $attrs['mobile']['advanced']['toggleIndividualItems'];
            if (is_string($tii)) {
                $toggleIndividualItems = $tii;
            } elseif (isset($tii['desktop']['value'])) {
                $toggleIndividualItems = $tii['desktop']['value'];
            } elseif (isset($tii['desktop']) && is_string($tii['desktop'])) {
                $toggleIndividualItems = $tii['desktop'];
            }
        }
        
        $toggle = '';
        if (isset($attrs['mobile']['advanced']['toggle'])) {
            $tg = $attrs['mobile']['advanced']['toggle'];
            if (is_string($tg)) {
                $toggle = $tg;
            } elseif (isset($tg['desktop']['value'])) {
                $toggle = $tg['desktop']['value'];
            } elseif (isset($tg['desktop']) && is_string($tg['desktop'])) {
                $toggle = $tg['desktop'];
            }
        }
        
        $toggleCloseIcon = '';
        if (isset($attrs['filter']['advanced']['toggleCloseIcon'])) {
            $tci = $attrs['filter']['advanced']['toggleCloseIcon'];
            if (is_string($tci)) {
                $toggleCloseIcon = $tci;
            } elseif (isset($tci['desktop']['value'])) {
                $toggleCloseIcon = $tci['desktop']['value'];
            } elseif (isset($tci['desktop']) && is_string($tci['desktop'])) {
                $toggleCloseIcon = $tci['desktop'];
            }
        }
        
        $toggleIcon = '';
        if (isset($attrs['filter']['advanced']['toggleIcon'])) {
            $ti = $attrs['filter']['advanced']['toggleIcon'];
            if (is_string($ti)) {
                $toggleIcon = $ti;
            } elseif (isset($ti['desktop']['value'])) {
                $toggleIcon = $ti['desktop']['value'];
            } elseif (isset($ti['desktop']) && is_string($ti['desktop'])) {
                $toggleIcon = $ti['desktop'];
            }
        }
        
        $mobileToggleIcon = '';
        if (isset($attrs['mobile']['advanced']['toggleIcon'])) {
            $mti = $attrs['mobile']['advanced']['toggleIcon'];
            if (is_string($mti)) {
                $mobileToggleIcon = $mti;
            } elseif (isset($mti['phone']['value'])) {
                $mobileToggleIcon = $mti['phone']['value'];
            } elseif (isset($mti['phone']) && is_string($mti['phone'])) {
                $mobileToggleIcon = $mti['phone'];
            } elseif (isset($mti['desktop']['value'])) {
                $mobileToggleIcon = $mti['desktop']['value'];
            } elseif (isset($mti['desktop']) && is_string($mti['desktop'])) {
                $mobileToggleIcon = $mti['desktop'];
            }
        }
        $styles = [];
        // Module.
        $styles[] = $elements->style([
            'attrName'   => 'module',
            'styleProps' => [
                'disabledOn'     => [
                    'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
                ],
                'advancedStyles' => [
                    [
                        'componentName' => 'divi/text',
                        'props'         => [
                            'selector' => "{$args['orderClass']}, {$args['orderClass']} .button_container .et_pb_button",
                            'attr' => $attrs['module']['advanced']['text'] ?? [],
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
        ]);

        //Filter item
        $filterItemAdvancedStyles = [];
        
        // Item Padding - only add if valid spacing structure
        if (isset($attrs['filter']['advanced']['itemPadding']) && is_array($attrs['filter']['advanced']['itemPadding'])) {
            $filterItemAdvancedStyles[] = [
                'componentName' => 'divi/spacing',
                'props' => [
                    'selector' => "{$args['orderClass']} .de_ajax_filter_filter_posts_item",
                    'attr' => $attrs['filter']['advanced']['itemPadding'],
                    'important' => true
                ]
            ];
        }
        
        // Helper function to safely extract string value from responsive attribute
        $getStringValue = function($attr) {
            if (is_string($attr) && !empty($attr)) {
                return $attr;
            }
            if (is_array($attr)) {
                // Check desktop value
                if (isset($attr['desktop']['value']) && is_string($attr['desktop']['value']) && !empty($attr['desktop']['value'])) {
                    return $attr['desktop']['value'];
                }
                if (isset($attr['desktop']) && is_string($attr['desktop']) && !empty($attr['desktop'])) {
                    return $attr['desktop'];
                }
            }
            return '';
        };
        
        // Helper function to validate responsive attribute has string values (not arrays/objects)
        $hasValidStringValues = function($attr) {
            if (!is_array($attr)) {
                return is_string($attr) && !empty($attr);
            }
            // Check all breakpoints have string values
            foreach (['desktop', 'tablet', 'phone'] as $breakpoint) {
                if (isset($attr[$breakpoint]['value']) && !is_string($attr[$breakpoint]['value'])) {
                    return false; // Value exists but is not a string
                }
                if (isset($attr[$breakpoint]) && !is_array($attr[$breakpoint]) && !is_string($attr[$breakpoint])) {
                    return false;
                }
            }
            return true;
        };
        
        // Filter Item Top Margin
        $filterItemTopAttr = $attrs['filter']['advanced']['filterItemTop'] ?? null;
        if ($filterItemTopAttr && $getStringValue($filterItemTopAttr) && $hasValidStringValues($filterItemTopAttr)) {
            $filterItemAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props' => [
                    'selector' => "{$args['orderClass']} .divi-filter-item",
                    'attr' => $filterItemTopAttr,
                    'property' => 'margin-top',
                    'important' => true
                ]
            ];
        }
        
        // Item Background Color
        $itemBgColorAttr = $attrs['filter']['advanced']['itemBackgroundColor'] ?? null;
        if ($itemBgColorAttr && $getStringValue($itemBgColorAttr) && $hasValidStringValues($itemBgColorAttr)) {
            $filterItemAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props' => [
                    'selector' => "{$args['orderClass']} .divi-filter-item",
                    'attr' => $itemBgColorAttr,
                    'property' => 'background-color'
                ]
            ];
        }
        
        // Label Padding Top
        $labelPadTopAttr = $attrs['filter']['advanced']['labelPaddingTop'] ?? null;
        if ($labelPadTopAttr && $getStringValue($labelPadTopAttr) && $hasValidStringValues($labelPadTopAttr)) {
            $filterItemAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props' => [
                    'selector' => "{$args['orderClass']} .et_pb_contact_field_options_title",
                    'attr' => $labelPadTopAttr,
                    'property' => 'padding-top'
                ]
            ];
        }
        
        // Only add filterItem style if there are any advanced styles to apply
        if (!empty($filterItemAdvancedStyles)) {
            $styles[] = $elements->style([
                'attrName'   => 'filterItem',
                'styleProps' => [
                    'advancedStyles' => $filterItemAdvancedStyles
                ]
            ]);
        }

        if ($toggle == 'on'){
            $styles[] = $elements->style([
                'attrName'   => 'toggleDropdownPadding',
                'styleProps' => [
                    'advancedStyles' => [
                        [
                            'componentName' => 'divi/spacing',
                            'props' => [
                                'selector' => "{$args['orderClass']} .divi-filter-item",
                                'attr' => $attrs['filter']['advanced']['toggleDropdownPadding'] ?? [],
                                'important' => true
                            ]
                        ]
                    ]
                ]
            ]);
        }
        if ($toggleCloseIcon != "" && $appearance == 'toggle') {
            $styles[] = $elements->style([
                'attrName'   => 'toggleCloseIcon',
                'styleProps' => [
                    'advancedStyles' => [
                        [
                            'componentName' => 'divi/icon',
                            'props' => [
                                'selector' => "{$args['orderClass']} .visible .et_pb_contact_field_options_title::after",
                                'attr' => $attrs['filter']['advanced']['toggleCloseIcon'] ?? [],
                                'property' => 'content',
                                'important' => true
                            ]
                        ]
                    ]
                ]
            ]);
        }
        if ($toggleCloseIcon != "" && $toggleIndividualItems == 'on') {
            $styles[] = $elements->style([
                'attrName'   => 'toggleCloseIcon',
                'styleProps' => [
                    'advancedStyles' => [
                        [
                            'componentName' => 'divi/icon',
                            'props' => [
                                'selector' => "{$args['orderClass']} .visible .et_pb_contact_field_options_title::after",
                                'attr' => $attrs['filter']['advanced']['toggleCloseIcon'] ?? [],
                                'property' => 'content',
                                'important' => true
                            ]
                        ]
                    ]
                ]
            ]);
        }
        if ($toggleIcon != "" && $appearance == 'toggle') {
            $styles[] = $elements->style([
                'attrName'   => 'toggleIcon',
                'styleProps' => [
                    'advancedStyles' => [
                        [
                            'componentName' => 'divi/icon',
                            'props' => [
                                'selector' => "{$args['orderClass']} .et_pb_contact_field_options_title::after",
                                'attr' => $attrs['filter']['advanced']['toggleIcon'] ?? [],
                                'property' => 'content',
                                'important' => true
                            ]
                        ]
                    ]
                ]
            ]);
        }
        if ($toggleIcon != "" && $toggleIndividualItems == 'on') {
            $styles[] = $elements->style([
                'attrName'   => 'toggleIcon',
                'styleProps' => [
                    'advancedStyles' => [
                        [
                            'componentName' => 'divi/icon',
                            'props' => [
                                'selector' => "{$args['orderClass']} .et_pb_contact_field_options_title::after",
                                'attr' => $attrs['filter']['advanced']['toggleIcon'] ?? [],
                                'property' => 'content',
                                'important' => true
                            ]
                        ]
                    ]
                ]
            ]);
        }
        if ($mobileToggleIcon != "" && $toggle == 'on') {
            $styles[] = $elements->style([
                'attrName'   => 'toggleIcon',
                'styleProps' => [
                    'advancedStyles' => [
                        [
                            'componentName' => 'divi/icon',
                            'props' => [
                                'selector' => "{$args['orderClass']} #divi_filter_mobile_trigger.mobile_toggle_trigger.et_pb_button:after",
                                'attr' => $attrs['mobile']['advanced']['toggleIcon'] ?? [],
                                'property' => 'content',
                                'important' => true
                            ]
                        ],
                        [
                            'componentName' => 'divi/common',
                            'props'         => [
                                'selector' => "{$args['orderClass']} #divi_filter_mobile_trigger.mobile_toggle_trigger.et_pb_button:after",
                                'attr' => $attrs['mobile']['advanced']['toggleIcon'] ?? [],
                                'declarationFunction' => [ DE_D5_Callback::class, 'icon_style_declaration' ]
                            ],
                        ],
                    ]
                ]
            ]);
        }
        
        //Filter fields
        $filterFieldsAdvancedStyles = [];
        
        // Field Spacing - only add if valid spacing structure
        if (isset($attrs['filter']['advanced']['fieldSpacing']) && is_array($attrs['filter']['advanced']['fieldSpacing'])) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/spacing',
                'props'         => [
                    'selector' => "{$args['orderClass']} .de_ajax_filter_filter_posts_item .divi-filter-item",
                    'attr' => $attrs['filter']['advanced']['fieldSpacing'],
                ],
            ];
        }
        
        // Field Background Color
        $fieldBgColorAttr = $attrs['filter']['advanced']['fieldBackgroundColor'] ?? null;
        if ($fieldBgColorAttr && $getStringValue($fieldBgColorAttr) && $hasValidStringValues($fieldBgColorAttr)) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$args['orderClass']} .et_pb_contact_select, {$args['orderClass']} .et_pb_checkbox_select_wrapper .et_pb_contact_field_options_list, {$args['orderClass']} .et_pb_contact_field[type='checkbox'] + label i, {$args['orderClass']} .et_pb_contact_field[type='radio'] + label i",
                    'attr' => $fieldBgColorAttr,
                    'property' => 'background-color'
                ],
            ];
        }
        
        // Field Text Color
        $fieldTextColorAttr = $attrs['filter']['advanced']['fieldTextColor'] ?? null;
        if ($fieldTextColorAttr && $getStringValue($fieldTextColorAttr) && $hasValidStringValues($fieldTextColorAttr)) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$args['orderClass']} .et_pb_contact_select, {$args['orderClass']} .et_pb_checkbox_select_wrapper .et_pb_contact_field_options_list, {$args['orderClass']} .et_pb_contact_field[type='checkbox'] + label i, {$args['orderClass']} .et_pb_contact_field[type='radio'] + label i",
                    'attr' => $fieldTextColorAttr,
                    'property' => 'color'
                ],
            ];
        }
        
        // Field Focus Background Color
        $fieldFocusBgColorAttr = $attrs['filter']['advanced']['fieldFocusBackgroundColor'] ?? null;
        if ($fieldFocusBgColorAttr && $getStringValue($fieldFocusBgColorAttr) && $hasValidStringValues($fieldFocusBgColorAttr)) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$args['orderClass']} .et_pb_contact_select:focus, {$args['orderClass']} .et_pb_contact_field[type='checkbox']:active + label i, {$args['orderClass']} .et_pb_contact_field[type='radio']:active + label i",
                    'attr' => $fieldFocusBgColorAttr,
                    'property' => 'background-color'
                ],
            ];
        }
        
        // Field Focus Text Color
        $fieldFocusTextColorAttr = $attrs['filter']['advanced']['fieldFocusTextColor'] ?? null;
        if ($fieldFocusTextColorAttr && $getStringValue($fieldFocusTextColorAttr) && $hasValidStringValues($fieldFocusTextColorAttr)) {
            $filterFieldsAdvancedStyles[] = [
                'componentName' => 'divi/common',
                'props'         => [
                    'selector' => "{$args['orderClass']} .et_pb_contact_select:focus, {$args['orderClass']} .et_pb_contact_field[type='checkbox']:active + label i, {$args['orderClass']} .et_pb_contact_field[type='radio']:active + label i",
                    'attr' => $fieldFocusTextColorAttr,
                    'property' => 'color'
                ],
            ];
        }
        
        // Only add filterFields style if there are any advanced styles to apply
        if (!empty($filterFieldsAdvancedStyles)) {
            $styles[] = $elements->style([
                'attrName'   => 'filterFields',
                'styleProps' => [
                    'advancedStyles' => $filterFieldsAdvancedStyles
                ]
            ]);
        }

        // Decoration
        $styles[] = $elements->style([
            'attrName'   => 'filterPostsDecoration',
            'styleProps' => [
                'advancedStyles' => [
                    [
                        'componentName' => 'divi/sizing',
                        'props' => [
                            'selector' => "{$args['orderClass']}",
                            'attr' => $attrs['module']['decoration']['sizing'] ?? [],
                        ]
                    ],
                    [
                        'componentName' => 'divi/spacing',
                        'props' => [
                            'selector' => "{$args['orderClass']}",
                            'attr' => $attrs['module']['decoration']['spacing'] ?? [],
                        ]
                    ],
                    [
                        'componentName' => 'divi/boxShadow',
                        'props' => [
                            'selector' => "{$args['orderClass']}",
                            'attr' => $attrs['module']['decoration']['boxShadow'] ?? [],
                        ]
                    ],
                    [
                        'componentName' => 'divi/filters',
                        'props' => [
                            'selector' => "{$args['orderClass']}",
                            'attr' => $attrs['module']['decoration']['filters'] ?? [],
                        ]
                    ],
                    [
                        'componentName' => 'divi/transform',
                        'props' => [
                            'selector' => "{$args['orderClass']}",
                            'attr' => $attrs['module']['decoration']['transform'] ?? [],
                        ]
                    ],
                    
                    [
                        'componentName' => 'divi/animation',
                        'props' => [
                            'selector' => "{$args['orderClass']}",
                            'attr' => $attrs['module']['decoration']['transition'] ?? [],
                        ]
                    ]
                ]
            ]
        ]);
        
        // Safely check button enable flags
        $filterAllButtonsEnable = false;
        if (isset($attrs['filterAllButtons']['decoration']['button']['desktop']['value']['enable'])) {
            $filterAllButtonsEnable = ($attrs['filterAllButtons']['decoration']['button']['desktop']['value']['enable'] == 'on');
        } elseif (isset($attrs['filterAllButtons']['decoration']['button']['desktop']['value']) && is_string($attrs['filterAllButtons']['decoration']['button']['desktop']['value'])) {
            $filterAllButtonsEnable = ($attrs['filterAllButtons']['decoration']['button']['desktop']['value'] == 'on');
        }
        if ($filterAllButtonsEnable) {
            $styles[] = $elements->style(['attrName' => 'filterAllButtons']);
        }
        
        $filterSearchButtonEnable = false;
        if (isset($attrs['filterSearchButton']['decoration']['button']['desktop']['value']['enable'])) {
            $filterSearchButtonEnable = ($attrs['filterSearchButton']['decoration']['button']['desktop']['value']['enable'] == 'on');
        } elseif (isset($attrs['filterSearchButton']['decoration']['button']['desktop']['value']) && is_string($attrs['filterSearchButton']['decoration']['button']['desktop']['value'])) {
            $filterSearchButtonEnable = ($attrs['filterSearchButton']['decoration']['button']['desktop']['value'] == 'on');
        }
        if ($filterSearchButtonEnable) {
            $styles[] = $elements->style(['attrName' => 'filterSearchButton']);
        }
        
        $filterResetButtonEnable = false;
        if (isset($attrs['filterResetButton']['decoration']['button']['desktop']['value']['enable'])) {
            $filterResetButtonEnable = ($attrs['filterResetButton']['decoration']['button']['desktop']['value']['enable'] == 'on');
        } elseif (isset($attrs['filterResetButton']['decoration']['button']['desktop']['value']) && is_string($attrs['filterResetButton']['decoration']['button']['desktop']['value'])) {
            $filterResetButtonEnable = ($attrs['filterResetButton']['decoration']['button']['desktop']['value'] == 'on');
        }
        if ($filterResetButtonEnable) {
            $styles[] = $elements->style(['attrName' => 'filterResetButton']);
        }
        
        $filterParamEnable = false;
        if (isset($attrs['filterParam']['decoration']['button']['desktop']['value']['enable'])) {
            $filterParamEnable = ($attrs['filterParam']['decoration']['button']['desktop']['value']['enable'] == 'on');
        } elseif (isset($attrs['filterParam']['decoration']['button']['desktop']['value']) && is_string($attrs['filterParam']['decoration']['button']['desktop']['value'])) {
            $filterParamEnable = ($attrs['filterParam']['decoration']['button']['desktop']['value'] == 'on');
        }
        if ($filterParamEnable) {
            $styles[] = $elements->style(['attrName' => 'filterParam']);
        }
        
        $mobileToggle = '';
        if (isset($attrs['mobile']['advanced']['toggle'])) {
            $mt = $attrs['mobile']['advanced']['toggle'];
            if (is_string($mt)) {
                $mobileToggle = $mt;
            } elseif (isset($mt['desktop']['value'])) {
                $mobileToggle = $mt['desktop']['value'];
            } elseif (isset($mt['desktop']) && is_string($mt['desktop'])) {
                $mobileToggle = $mt['desktop'];
            }
        }
        $mobileToggleButtonEnable = false;
        if (isset($attrs['mobileToggleButton']['decoration']['button']['desktop']['value']['enable'])) {
            $mobileToggleButtonEnable = ($attrs['mobileToggleButton']['decoration']['button']['desktop']['value']['enable'] == 'on');
        } elseif (isset($attrs['mobileToggleButton']['decoration']['button']['desktop']['value']) && is_string($attrs['mobileToggleButton']['decoration']['button']['desktop']['value'])) {
            $mobileToggleButtonEnable = ($attrs['mobileToggleButton']['decoration']['button']['desktop']['value'] == 'on');
        }
        if (($mobileToggle == 'on' || $mobileToggleButtonEnable) && isset($attrs['mobileToggleButton'])) {
            $styles[] = $elements->style(['attrName' => 'mobileToggleButton']);
        }
        
        $styles[] = $elements->style(['attrName' => 'itemFont']);
        $styles[] = $elements->style(['attrName' => 'filterHeadingFont']);
        $styles[] = $elements->style(['attrName' => 'fieldFont']);
        $styles[] = $elements->style(['attrName' => 'itemBoxShadow']);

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
