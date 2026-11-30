<?php

if (!defined('ABSPATH')) {
    exit;
}


$enable_radio_swatch_name = $swatchSettings["enableName"]["desktop"]["value"] ?? 'radio';
$radio_swatch_acf_name = $swatchSettings["acfName"]["desktop"]["value"] ?? 'radio';
$radio_style_from = $swatchSettings["source"]["desktop"]["value"] ?? 'woo';
$allImage = $swatchSettings["allImage"]["desktop"]["value"] ?? '';
$cat_sub_collapsible_all  = $taxonomySettings["subCatEnableAll"]["desktop"]["value"] ?? 'off';
$filter_limit_height_css = trim( (string) $filter_limit_height );

if ( '' !== $filter_limit_height_css ) {
    // Support both numeric values (e.g. "150") and unit values (e.g. "150px").
    if ( preg_match( '/^-?\d+(\.\d+)?$/', $filter_limit_height_css ) ) {
        $filter_limit_height_css .= 'px';
    } elseif ( ! preg_match( '/^-?\d+(\.\d+)?(px|em|rem|vh|vw|%)$/i', $filter_limit_height_css ) ) {
        $filter_limit_height_css = '200px';
    }
}

$css_class = '';

if ($radio_style == "image_swatch") {
    $css_class .= 'divi-swatch';
}

?>
<div class="et_pb_contact_field <?php echo esc_attr($css_class); ?>" data-type="radio" data-filtertype="radio">
    <div class="et_pb_contact_field_options_wrapper check_radio_normal radio-choice-<?php echo esc_attr($radio_choice) ?> divi-radio-<?php echo esc_attr($radio_style) ?>">
        <fieldset>
            <legend class="et_pb_contact_field_options_title <?php echo esc_attr($label_css) ?>"><?php echo esc_html($custom_label_final); ?></legend>
            <div class="et_pb_contact_field_options_list divi-filter-item <?php echo esc_attr($checkboxtype) . ' ' . esc_attr($empty_class); ?> <?php echo esc_attr($filter_limit_class); ?>" data-filter-count="<?php echo esc_attr($radio_show_count); ?>" data-show-empty="<?php echo esc_attr($radio_show_empty); ?>" data-filter-option="<?php echo esc_attr($cat_key); ?>" data-filter-name="<?php echo esc_attr($cat_key); ?>" data-limitsize="<?php echo esc_attr($filter_limit_height_css); ?>" style="max-height:<?php echo esc_attr($filter_limit_height_css); ?>;" <?php echo wp_kses_post($cat_parent_data); ?>>

                <?php if (($radio_all_hide != 'on') && $only_show_avail == "off") { ?>
                    <span class="et_pb_contact_field_radio">
                        <input type="<?php echo esc_attr($radio_select); ?>" id="<?php echo esc_attr($cat_key); ?>_all_<?php echo esc_attr($num); ?>" class="divi-acf input option-all" data-filtertype="<?php echo esc_attr($checkboxtype); ?>" value="" name="<?php echo esc_attr($cat_key) . '_' . esc_attr($num); ?>" data-name="<?php echo esc_attr($cat_key); ?>" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php echo (is_array($selected_values) && count($selected_values) == 1 && $selected_values[0] == '') ? 'checked="checked"' : ''; ?>>
                        <?php if ($radio_style == "tick_box") { do_action('daf_filter_posts_item_radio_checkmark'); } ?>
                        <?php if ($radio_style == "image_swatch") { 
                            ?>
                            <span class="radio-image-swatch-cont">
                                <?php if ($enable_radio_swatch_name == 'on') { echo esc_html($radio_all_text); } ?>
                                <label class="radio-label" data-value="all" for="<?php echo esc_attr($cat_key); ?>_all_<?php echo esc_attr($num); ?>" title="All">
                                    <i style="background-image:url(<?php echo esc_html($allImage); ?>);background-size: cover;background-repeat: no-repeat;background-position: center;"></i>
                                </label>
                            </span>
                        <?php } else { ?>
                        <label class="radio-label" data-value="all" for="<?php echo esc_attr($cat_key); ?>_all_<?php echo esc_attr($num); ?>" title="All"><i></i><?php echo esc_html($radio_all_text); ?></label>
                    <?php } ?>
                    </span>
                <?php } ?>

                <?php
                if (isset($radio_options) && is_array($radio_options)) {
                    foreach ($radio_options as $option) {
                        if ($option['type'] == 'optgroup_start') {
                            ?>
                            <div class="post_obj_sub_cat">
                                <label class="post_obj_sub_cat_name"><?php echo esc_attr($option['label']); ?></label>
                                <div class="post_obj_sub_cat_options">
                            <?php
                        } elseif ($option['type'] == 'optgroup_end') {
                            ?>
                                </div>
                            </div>
                            <?php
                        } else {
                            ?>
                            <span 
                            <?php echo isset($option['cat_indent']) ? wp_kses_post($option['cat_indent']) : ''; ?> 
                            class="et_pb_contact_field_radio <?php echo isset($option['collapsible_class']) ? esc_attr($option['collapsible_class']) : ''; ?>" 
                            data_prevent_collapse="<?php echo isset($option['cat_sub_collapsible_prevent']) ? esc_attr($option['cat_sub_collapsible_prevent']) : ''; ?>"  
                            data_parent_cat_id="<?php echo isset($option['parent_cat_id']) ? esc_attr($option['parent_cat_id']) : ''; ?>"  
                                data_cat_id="<?php echo isset($option['cat_id']) ? esc_attr($option['cat_id']) : ''; ?>"
                            >
                               <?php if ( 
                                    ( !isset($option['collapsible_class']) || $option['collapsible_class'] != 'is-collapsible' ) || 
                                    ( isset($option['cat_sub_collapsible_prevent']) && $option['cat_sub_collapsible_prevent'] == 'off' ) 
                                ) { ?>
                                <input 
                                <?php echo isset($option['input_indent']) ? wp_kses_post($option['input_indent']) : ''; ?> 
                                type="<?php echo isset($radio_select) ? esc_attr($radio_select) : 'radio'; ?>" 
                                <?php echo isset($option['data_parent']) ? wp_kses_post($option['data_parent']) : ''; ?> 
                                id="<?php echo isset($option['id']) ? esc_attr($option['id']) : ''; ?>" 
                                class="divi-acf input" 
                                data-filtertype="<?php echo isset($checkboxtype) ? esc_attr($checkboxtype) : ''; ?>" 
                                value="<?php echo isset($option['value']) ? esc_attr($option['value']) : ''; ?>" 
                                name="<?php echo isset($cat_key) && isset($num) ? esc_attr($cat_key) . '_' . esc_attr($num) : ''; ?>" 
                                data-name="<?php echo isset($cat_key) ? esc_attr($cat_key) : ''; ?>" 
                                data-required_mark="required" 
                                data-field_type="radio" 
                                data-original_id="radio" 
                                <?php echo isset($option['selected']) ? wp_kses_post($option['selected']) : ''; ?>>
                                <?php if ($option['style'] == "tick_box") { do_action('daf_filter_posts_item_radio_checkmark'); } ?>
                                <?php }?>
                                <?php if ($option['style'] == "image_swatch") { 
                                    ?>
                                    <span class="radio-image-swatch-cont">
                                        <?php if ($enable_radio_swatch_name == 'on') { echo esc_html($option['name']); } ?>
                                        <label class="radio-label" data-value="<?php echo esc_attr($option['value']); ?>" for="<?php echo esc_attr($option['id']); ?>" title="<?php echo esc_attr($option['name']); ?>">
                                            <i style="background-image:url(<?php echo esc_html($option['image']); ?>);background-size: cover;background-repeat: no-repeat;background-position: center;"></i>
                                        </label>
                                    </span>
                                <?php } else { ?>

                                    <label 
                                    class="radio-label" 
                                    data-value="<?php echo esc_attr($option['value']); ?>" 
                                    for="<?php echo esc_attr($option['id']); ?>" 
                                    title="<?php echo esc_attr($option['name']); ?>">
                                    <i></i>
                                    <?php 
                                        echo (isset($option['prefix']) ? esc_attr($option['prefix']) : '') . 
                                             (isset($option['name']) ? esc_html($option['name']) : ''); 
                                    ?>
                                    </label>
                                <?php } ?>
                            </span>
                                <?php if ( isset($option['sub_cat_all']) && $option['sub_cat_all'] ) { ?>

                                <span <?php echo wp_kses_post($option['t_cat_indent']); ?> class="et_pb_contact_field_radio" data_parent_cat_id="<?php echo esc_attr( $option['cat_id'] );?>" data_cat_id="<?php echo esc_attr( $option['cat_id'] ); ?>">
                                  <input <?php echo wp_kses_post($option['input_indent']); ?> type="<?php echo esc_attr($radio_select); ?>" id="<?php echo esc_attr( $option['id'] ); ?>_<?php echo esc_attr( $option['value'] ) . '_all'; ?>" class="divi-acf input" data-filtertype="<?php echo esc_attr( $checkboxtype ) ?>" value="<?php echo esc_attr($option['value']) ?>" data-name="<?php echo esc_attr( $cat_key );?>" name="<?php echo esc_attr( $cat_key ) . '_' . esc_attr( $num );?>" data-required_mark="required" data-field_type="<?php echo esc_attr( $radio_select );?>" <?php echo in_array($option['value'], $queryvar)?'checked':'';?> data-original_id="radio">
                                  <?php if ($radio_style == "tick_box") { do_action('daf_filter_posts_item_radio_checkmark_with_indent', $input_indent); } else {} ?>
                                  <label class="radio-label" data-value="<?php echo esc_attr( $option['value'] ) ?>" for="<?php echo esc_attr( $option['value'] ); ?>_<?php echo esc_attr( $option['value'] ) . '_all'; ?>" title="<?php echo esc_attr( $option['name'] );?>"><i></i><?php echo esc_attr( $option['prefix'] ) . esc_html($radio_all_text); ?></label>
                                </span>
                                <?php
                                    }
                                }
                            }
                        }
                    ?>
                </div>
            </div>
        </fieldset>
    </div>