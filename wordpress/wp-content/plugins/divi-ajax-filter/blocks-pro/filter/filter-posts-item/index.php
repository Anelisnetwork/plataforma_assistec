<?php
if (! defined('ABSPATH')) exit;

add_filter('daf_filter_posts_item_render_show_filter_parameters', 'filterPostsItemRenderShowFilterParametersFn', 10, 2);
function filterPostsItemRenderShowFilterParametersFn($default, $filter_params)
{
    return $filter_params;
}

// Add filter for show filter parameters condition
add_filter('daf_filter_posts_item_render_show_filter_parameters_condition', 'filterPostsItemRenderShowFilterParametersConditionFn', 10, 2);
function filterPostsItemRenderShowFilterParametersConditionFn($default, $filter_params)
{
    return isset($filter_params) && $filter_params !== 'no';
}

// Add filter for filter param container
add_filter('daf_filter_posts_item_render_filter_param_container', 'filterPostsItemRenderFilterParamContainerFn', 10, 2);
function filterPostsItemRenderFilterParamContainerFn($default, $filter_param_container)
{
    return $filter_param_container;
}

// Add filter for range appearance
add_filter('daf_filter_posts_item_render_range_appearance', 'filterPostsItemRenderRangeAppearanceFilterFn', 10, 2);
function filterPostsItemRenderRangeAppearanceFilterFn($default, $appearance)
{
    return $appearance;
}

// Add filter for radio deselect
add_filter('daf_filter_posts_item_render_radio_deselect', 'filterPostsItemRenderRadioDeselectFilterFn', 10, 2);
function filterPostsItemRenderRadioDeselectFilterFn($default, $radio_deselect)
{
    return isset($radio_deselect) && $radio_deselect === 'on' ? 'on' : 'off';
}

add_filter('daf_filter_posts_item_render_radio_deselect_condition', 'filterPostsItemRenderRadioDeselectConditionFn', 10, 2);
function filterPostsItemRenderRadioDeselectConditionFn($default, $radio_deselect)
{
    return isset($radio_deselect) && $radio_deselect === 'on';
}

add_filter('daf_filter_posts_item_render_range_values', 'filterPostsItemRenderRangeValuesFilterFn', 10, 2);
function filterPostsItemRenderRangeValuesFilterFn($default, $rangeValueSource)
{
    return $rangeValueSource;
}

add_filter('daf_filter_posts_item_render_taxonomy_filter_type', 'filterPostsItemRenderTaxonomyFilterTypeFilterFn', 10, 2);
function filterPostsItemRenderTaxonomyFilterTypeFilterFn($default, $taxonomy_filter_type)
{
    return $taxonomy_filter_type;
}

add_filter('daf_filter_posts_item_render_cat_show_only_children', 'filterPostsItemRenderCatShowOnlyChildrenFilterFn', 10, 2);
function filterPostsItemRenderCatShowOnlyChildrenFilterFn($default, $cat_show_only_children)
{
    return isset($cat_show_only_children) && $cat_show_only_children === 'on' ? 'on' : 'off';
}

add_filter('daf_filter_posts_item_render_taxonomy_parent_term', 'filterPostsItemRenderTaxonomyParentTermFilterFn', 10, 2);
function filterPostsItemRenderTaxonomyParentTermFilterFn($default, $parent_term)
{
    return $parent_term;
}

// Add filter for taxonomy, category only child
add_filter('daf_filterposts_taxonomy_only_child', 'dafFilterPostsTaxonomyOnlyChildFn', 10, 6);
function dafFilterPostsTaxonomyOnlyChildFn($default, $cat_args, $cat_parent_category, $custom_tax_choose, $cat_show_only_children, $taxonomy_order)
{
    $parent_term = get_term_by('slug', $cat_parent_category, $custom_tax_choose);
    $cat_parent_data = ' data-parent-cat="' . $cat_parent_category . '"';
    if ($parent_term) {
        $term_id = $parent_term->term_id;
        $cat_args['parent'] = $term_id;
    } else {
        $cat_args['parent'] = 0;
    }

    if ($cat_show_only_children == 'on') {
        $get_categories = get_terms($cat_args);
        if ($taxonomy_order == 'numeric') {
            usort($get_categories, function ($a, $b) {
                return strnatcmp($a->name, $b->name);
            });
        }
    } else {
        if ($taxonomy_order == 'numeric') {
            $cat_args['tax_order'] = 'numeric';
        }
        daf_listTaxonomies($cat_args, $get_categories);
    }

    return isset($get_categories) ? $get_categories : null;
}

// Add filter for taxonomy, category child
add_filter('daf_filterposts_taxonomy_category_child', 'dafFilterPostsTaxonomyCategoryChildFn', 10, 6);
function dafFilterPostsTaxonomyCategoryChildFn($default, $cat_args, $conditions, $custom_tax_choose, $cat_show_only_children, $taxonomy_order)
{
    if ($conditions) {
        if ($custom_tax_choose != 'category') {
            $current_cat = get_query_var($custom_tax_choose);
            $current_cat_obj = get_term_by('slug', $current_cat, $custom_tax_choose);
        } else {
            $current_cat_obj = get_queried_object();
        }
        if (isset($current_cat_obj)) {
            $cat_args['parent'] = $current_cat_obj->term_id;
            if ($cat_show_only_children == 'on') {
                $get_categories = get_terms($cat_args);
                if ($taxonomy_order == 'numeric') {
                    usort($get_categories, function ($a, $b) {
                        return strnatcmp($a->name, $b->name);
                    });
                }
            } else {
                if ($taxonomy_order == 'numeric') {
                    $cat_args['tax_order'] = 'numeric';
                }
                daf_listTaxonomies($cat_args, $get_categories);
            }
        }
    } else {
        $cat_args['parent'] = 0;
        if ($taxonomy_order == 'numeric') {
            $cat_args['tax_order'] = 'numeric';
        }
        daf_listTaxonomies($cat_args, $get_categories);
    }
    return isset($get_categories) ? $get_categories : null;
}

// Add filter for conditional title
add_filter('daf_filter_posts_item_render_conditional_title', 'filterPostsItemRenderConditionalTitleFn', 10, 2);
function filterPostsItemRenderConditionalTitleFn($default, $field_title)
{
    return $field_title;
}

// Add filter for conditional ID
add_filter('daf_filter_posts_item_render_conditional_id', 'filterPostsItemRenderConditionalIdFn', 10, 2);
function filterPostsItemRenderConditionalIdFn($default, $field_id)
{
    return $field_id;
}

// Add filter for conditional logic
add_filter('daf_filter_posts_item_render_conditional_logic', 'filterPostsItemRenderConditionalLogicFn', 10, 2);
function filterPostsItemRenderConditionalLogicFn($default, $conditional_logic)
{
    return $conditional_logic;
}
// Add filter for conditional logic rules
add_filter('daf_filter_posts_item_render_conditional_logic_rules', 'filterPostsItemRenderConditionalLogicRulesFn', 10, 2);
function filterPostsItemRenderConditionalLogicRulesFn($default, $conditional_logic_rules)
{
    return $conditional_logic_rules;
}
// Add filter for conditional logic relation
add_filter('daf_filter_posts_item_render_conditional_logic_relation', 'filterPostsItemRenderConditionalLogicRelationFn', 10, 2);
function filterPostsItemRenderConditionalLogicRelationFn($default, $conditional_logic_relation)
{
    return $conditional_logic_relation;
}

add_filter('daf_filter_posts_item_conditional', function ($default, $conditional_logic, $conditional_logic_rules, $conditional_logic_relation) {
    $conditional_logic_attr = '';
    $conditional_display = '';

    if ('on' === $conditional_logic && ! empty($conditional_logic_rules)) {
        $ruleset = array();

        foreach ($conditional_logic_rules as $condition_row) {
            $condition_value = isset($condition_row['value']) ? $condition_row['value'] : '';
            $condition_value = trim($condition_value);

            $ruleset[] = array(
                strtolower($condition_row['field']),
                $condition_row['condition'],
                $condition_value
            );
        }

        if (! empty($ruleset)) {
            $json     = wp_json_encode($ruleset);
            $relation = $conditional_logic_relation === 'off' ? 'any' : 'all';

            $conditional_logic_attr = sprintf(
                ' data-conditional-logic="%1$s" data-conditional-relation="%2$s"',
                esc_attr($json),
                $relation
            );

            $conditional_display = '';
        }
    }
    // return both values as array
    return array(
        'conditional_logic_attr'     => $conditional_logic_attr,
        'conditional_display'  => $conditional_display,
    );
}, 10, 4);


// Add filter for radio limit height
add_filter('daf_filter_posts_item_render_radio_limit_height_enable', function ($default, $radioLimitHeight) {
    return $radioLimitHeight ? 'on' : 'off';
}, 10, 2);

add_filter('daf_filter_posts_item_render_filter_limit_condition', 'filterPostsItemRenderFilterLimitConditionFn', 10, 2);
function filterPostsItemRenderFilterLimitConditionFn($default, $filter_limit)
{
    return isset($filter_limit) && $filter_limit == 'on';
}

add_action('daf_filter_posts_item_render_filter_limit_text_show_more_less', function ($filter_limit_show_more_text, $filter_limit_show_less_text, $radioMoreIcon, $radioLessIcon) {
    echo '<span class="limit_filter_text showmore">' . esc_html($filter_limit_show_more_text) . wp_kses_post($radioMoreIcon) . '</span>';
    echo '<span class="limit_filter_text showless">' . esc_html($filter_limit_show_less_text) . wp_kses_post($radioLessIcon) . '</span>';
}, 10, 4);

// Add filter for radio limit height value
add_filter('daf_filter_posts_item_render_radio_limit_height_value', function ($default, $radioMaxHeight) {
    return $radioMaxHeight ?? '200';
}, 10, 2);

// Add filter for radio limit show more text
add_filter('daf_filter_posts_item_render_radio_limit_show_more_text', function ($default, $radioMoreText) {
    return trim($radioMoreText ?? '') ?: 'Show More';
}, 10, 2);

// Add filter for radio limit show less text
add_filter('daf_filter_posts_item_render_radio_limit_show_less_text', function ($default, $radioLessText) {
    return trim($radioLessText ?? '') ?: 'Show Less';
}, 10, 2);


add_filter('daf_filter_posts_item_render_radio_more_icon', function ($default, $radioMoreIcon) {
    return daf_render_svg_from_array($radioMoreIcon) ?? '';
}, 10, 2);

add_filter('daf_filter_posts_item_render_radio_less_icon', function ($default, $radioLessIcon) {
    return daf_render_svg_from_array($radioLessIcon) ?? '';
}, 10, 2);

add_filter('daf_filter_posts_item_render_radio_icon_size', function ($default, $radioIconSize) {
    return $radioIconSize ?? 0;
}, 10, 2);

add_filter('daf_filter_posts_item_render_radio_icon_position_top', function ($default, $radioIconPositionTop) {
    return $radioIconPositionTop ?? 0;
}, 10, 2);

add_filter('daf_filter_posts_item_render_radio_icon_position_right', function ($default, $radioIconPositionRight) {
    return $radioIconPositionRight ?? 0;
}, 10, 2);

add_filter('daf_filter_posts_item_style', function ($daf_style, $block_id, $radioIconSize, $radioIconPositionTop, $radioIconPositionRight) {
    $daf_style .= "#{$block_id} .limit_filter_text svg{";
    if ($radioIconSize != 0) {
        $daf_style .= "width: {$radioIconSize}px;";
        $daf_style .= "height: {$radioIconSize}px;";
    }
    if ($radioIconPositionTop != 0) {
        $daf_style .= "margin-top: {$radioIconPositionTop}px;";
    }
    if ($radioIconPositionRight != 0) {
        $daf_style .= "margin-left: {$radioIconPositionRight}px;";
    }
    $daf_style .= "}";
    return $daf_style;
}, 10, 5);

// Add filter for collapsible categories
add_filter('daf_filter_posts_item_render_collapsible_categories', 'filterPostsItemRenderCollapsibleCategoriesFilterFn', 10, 2);
function filterPostsItemRenderCollapsibleCategoriesFilterFn($default, $collapsible_categories)
{
    return $collapsible_categories;
}

add_filter('daf_filter_posts_item_render_taxonomy_collapsible_categories', 'filterPostsItemRenderTaxonomyCollapsibleCategoriesFilterFn', 10, 2);
function filterPostsItemRenderTaxonomyCollapsibleCategoriesFilterFn($default, $collapsible_categories)
{
    return $collapsible_categories === 'on' ? 'on' : 'off';
}

add_action('daf_filter_posts_item_render_filter_taxonomy_collapsible_categories_js', function ($filterTaxonomyCollapsibleCategories, $filterTaxonomyCatCollapseIcon, $filterTaxonomyCatCollapseCloseIcon) {
    if ($filterTaxonomyCollapsibleCategories && (!empty($filterTaxonomyCatCollapseIcon) || !empty($filterTaxonomyCatCollapseCloseIcon))) { ?>
        <script>
            jQuery(document).ready(function($) {
                function collapsibleIconChange() {
                    $('.et_pb_contact_field_radio.is-collapsible').each(function() {
                        const $label = $(this).find('label.radio-label');
                        const svgIcon = `<?php echo wp_kses_post($filterTaxonomyCatCollapseIcon); ?>`;
                        const svgCloseIcon = `<?php echo wp_kses_post($filterTaxonomyCatCollapseCloseIcon); ?>`;

                        $label.find('svg').remove();
                        $(this).addClass('collapsible-icon');
                        if ($(this).hasClass('open')) {
                            $label.append(svgCloseIcon);
                        } else {
                            $label.append(svgIcon);
                        }
                    });
                }

                collapsibleIconChange();

                $('.collapsible-icon').click(function(e) {
                    e.stopPropagation();
                    // var data_prevent_collapse = $(this).attr('data_prevent_collapse');
                    // if (data_prevent_collapse === 'off') {
                    //     $(this).toggleClass("open");
                    // }
                    setTimeout(function() {
                        collapsibleIconChange();
                    }, 100); // Adjust the timeout duration as needed
                });
            });
        </script>
<?php }
}, 10, 3);


add_filter('daf_filter_posts_item_collapsible_class', function ($class) {
    add_filter('modify_classes_filterpostitem', 'add_divi_sub_cat_collapsible_class');
    return 'is-collapsible';
}, 10, 1);

add_filter('daf_filter_posts_item_cat_sub_collapsible_condition', function (
    $defaults,
    $cat_sub_collapsible_all,
    $cat_depth,
    $parent_cat_id,
    $sub_cat_indent_prefix,
    $cat_sub_indent,
    $radio_style,
    $cat_sub_prefix,
    $input_indent,
    $prefix
) {
    $sub_cat_all = false;
    $t_cat_indent = '';
    $input_indent = $defaults[2];
    $prefix = $defaults[3];
    if ($cat_sub_collapsible_all == 'on') {
        $sub_cat_all = true;
        $t_cat_indent = '';

        if (isset($cat_depth[$parent_cat_id])) {
            if ($sub_cat_indent_prefix == 'indent') {
                $cat_sub_indent = intval($cat_sub_indent);
                $t_cat_indent = 'style="padding-left:' . esc_attr((($cat_depth[$parent_cat_id] + 1) * $cat_sub_indent))  . 'px;"';
                if ($radio_style == "tick_box") {
                    $input_indent = 'style="left:' . esc_attr((($cat_depth[$parent_cat_id] + 1) * $cat_sub_indent))  . 'px;"';
                }
            } else {
                $prefix = str_repeat($cat_sub_prefix, ($cat_depth[$parent_cat_id] + 1));
            }
        }
    }
    return array($sub_cat_all, $t_cat_indent, $input_indent, $prefix);
}, 10, 10);

add_filter('daf_filter_posts_item_render_radio_appearance', function ($default, $radioApperance) {
    return $radioApperance ?? 'normal';
}, 10, 2);

add_filter('daf_filter_posts_item_input_indent', function ($input_indent, $cat_depth, $parent_cat_id, $cat_sub_indent) {
    return 'style="left:' . esc_attr(($cat_depth[$parent_cat_id] * $cat_sub_indent))  . 'px;"';
}, 10, 4);

add_action('daf_filter_posts_item_radio_checkmark', function () {
    echo '<span class="checkmark"></span>';
});

add_action('daf_filter_posts_item_radio_checkmark_with_indent', function ($input_indent) {
    echo '<span ' . wp_kses_post($input_indent) . ' class="checkmark"></span>';
}, 10, 1);

add_action('daf_filter_posts_item_render_filter_post_type', function ($default, $filter_post_type) {
    return $filter_post_type;
}, 10, 2);

add_action('daf_filter_posts_item_render_acf_pro', function ($vars) {
    $acfSettings = $vars['acfSettings'];
    $custom_label = $vars['custom_label'];
    $taxonomy_order = $vars['taxonomy_order'];
    $categorizing_post_object = $vars['categorizing_post_object'];
    $categorizing_taxonomy = $vars['categorizing_taxonomy'];
    $exclude_option_array = $vars['exclude_option_array'];
    $include_option_array = $vars['include_option_array'];
    $hide_module_for_empty = $vars['hide_module_for_empty'];
    $acf_filter_type = $vars['acf_filter_type'];
    $radio_select = $vars['radio_select'];
    $num = $vars['num'];
    $radio_style = $vars['radio_style'];
    $range_type = $vars['range_type'];
    $range_number_custom = $vars['range_number_custom'];
    $selectSettings = $vars['selectSettings'];
    $label_css = $vars['label_css'];
    $select_placeholder = $vars['select_placeholder'];
    $radio_show_count = $vars['radio_show_count'];
    $radio_show_empty = $vars['radio_show_empty'];
    $radioSettings = $vars['radioSettings'];
    $swatchSettings = $vars['swatchSettings'];
    $taxonomySettings = $vars['taxonomySettings'];
    $radio_all_hide = $vars['radio_all_hide'];
    $only_show_avail = $vars['only_show_avail'];
    $radio_all_text = $vars['radio_all_text'];
    $filter_limit_class = $vars['filter_limit_class'];
    $filter_limit_height = $vars['filter_limit_height'];
    $sub_cat_indent_prefix = $vars['sub_cat_indent_prefix'];
    $cat_sub_prefix = $vars['cat_sub_prefix'];
    $dateSettings = $vars['dateSettings'];
    $rangeSettings = $vars['rangeSettings'];
    $css_class = $vars['css_class'];
    $range_prefix = $vars['range_prefix'];
    $range_postfix = $vars['range_postfix'];
    $range_prettify_separator = $vars['range_prettify_separator'];
    require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/acf.php';
}, 10, 1);

add_action('daf_filter_posts_item_render_posttypes_pro', function ($vars) {
    $custom_label = $vars['custom_label'];
    $show_label = $vars['show_label'];
    $postTypeSettings = $vars['postTypeSettings'];
    $num = $vars['num'];
    $selectSettings = $vars['selectSettings'];
    $label_css = $vars['label_css'];
    $exclude_option_array = $vars['exclude_option_array'];
    $include_option_array = $vars['include_option_array'];
    $radio_show_count = $vars['radio_show_count'];
    $radio_show_empty = $vars['radio_show_empty'];
    $radio_select = $vars['radio_select'];
    $select_placeholder = $vars['select_placeholder'];

    require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/post-types.php';
}, 10, 1);

add_action('daf_filter_posts_item_render_acf_map_pro', function ($vars) {
    $custom_label = $vars['custom_label'];
    $acfMapName = $vars['acfMapName'];
    $acfMapRadiusUnit = $vars['acfMapRadiusUnit'];
    $label_css = $vars['label_css'];
    $acfMapInline = $vars['acfMapInline'];
    $num = $vars['num'];
    $acfMapDropdown = $vars['acfMapDropdown'];
    $acfMapDropdownValues = $vars['acfMapDropdownValues'];
    $acfMapRadiusPlaceholder = $vars['acfMapRadiusPlaceholder'];
    $acfMapRadiusValue = $vars['acfMapRadiusValue'];
    require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/acf-map.php';
}, 10, 1);

add_action('daf_filter_posts_item_render_productrating_pro', function ($vars) {
    $productAttributeSettings = $vars['productAttributeSettings'];
    $custom_label = $vars['custom_label'];
    $show_label = $vars['show_label'];
    $select_placeholder = $vars['select_placeholder'];
    $num = $vars['num'];
    $exclude_option_array = $vars['exclude_option_array'];
    $include_option_array = $vars['include_option_array'];
    $label_css = $vars['label_css'];
    $filter_limit_class = $vars['filter_limit_class'];
    $filter_limit_height = $vars['filter_limit_height'];
    $radio_show_count = $vars['radio_show_count'];
    $radio_show_empty = $vars['radio_show_empty'];
    $radio_select = $vars['radio_select'];
    $selectSettings = $vars['selectSettings'];
    require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/product-rating.php';
}, 10, 1);
