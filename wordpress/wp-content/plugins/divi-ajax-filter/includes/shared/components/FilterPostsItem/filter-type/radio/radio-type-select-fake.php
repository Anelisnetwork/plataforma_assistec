<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$input_indent = '';
$cat_sub_collapsible_all  = $taxonomySettings["subCatEnableAll"]["desktop"]["value"] ?? 'off';
?>
<div class="et_pb_contact_field" data-type="radio" data-filtertype="radio">
    
    <div class="et_pb_contact_field_options_wrapper check_radio_select radio-choice-<?php echo esc_attr( $radio_choice ) ?> divi-radio-<?php echo esc_attr( $radio_style ) ?>">
        <span class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ) ?>"><?php echo esc_html( $custom_label_final ); ?></span>
        <div class="et_pb_checkbox_select_wrapper">
            <span class="et_pb_contact_select"><?php echo esc_html($select_placeholder);?></span>
            <div class="et_pb_contact_field_options_list divi-filter-item <?php echo esc_attr( $checkboxtype ) . ' ' . esc_attr( $empty_class ); ?> <?php echo esc_attr($filter_limit_class); ?>" data-filter-count="<?php echo esc_attr( $radio_show_count );?>" data-show-empty="<?php echo esc_attr( $radio_show_empty );?>" data-filter-option="<?php echo esc_attr( $cat_key );?>" data-filter-name="<?php echo esc_attr( $cat_key );?>" data-limitsize="<?php echo esc_attr( $filter_limit_height ) ?>px" style="max-height:<?php echo esc_attr( $filter_limit_height) ?>px;" <?php echo wp_kses_post($cat_parent_data);?>>
                <?php if ( ($radio_all_hide != 'on') && $only_show_avail == "off" ) { ?>
                    <fieldset>
                        <legend class="visually-hidden"><?php echo esc_html( $custom_label_final ); ?></legend>
                        <span class="et_pb_contact_field_radio">
                        
                        <input type="<?php echo esc_attr( $radio_select ) ?>" id="<?php echo esc_attr( $cat_key ); ?>_all_<?php echo esc_attr( $num );?>" class="divi-acf input option-all" data-filtertype="<?php echo esc_attr( $checkboxtype ) ?>" value="" name="<?php echo esc_attr( $cat_key ) . '_' . esc_attr( $num );?>" data-name="<?php echo esc_attr( $cat_key );?>" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php echo (count($queryvar) == 1 && $queryvar[0] =='' )?'checked="checked"':'';?>>

                        <?php if ($radio_style == "tick_box") { do_action('daf_filter_posts_item_radio_checkmark'); } ?>

                        <label class="radio-label" data-value="all<?php echo ($cat_tag_display_mode=='only_child')?'_'. esc_attr( $cat_parent_category ):'';?>" for="<?php echo esc_attr( $cat_key ); ?>_all_<?php echo esc_attr( $num );?>" title="All"><i></i><?php echo esc_html( $radio_all_text ); ?>
                        </label>
                    </span>
                
                <?php } ?>
                
                <?php
                
                if ( $get_categories && $cat_sub_collapsible == 'on' ) :
                    $cat_inx = 0;
                    foreach ( $get_categories as $cate_data ) :
                        $cat_indent = "";
                        if ( in_array( $cate_data->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $cate_data->slug, $include_option_array) ) ) {
                            $cat_inx++;
                            continue;
                        }
                        $parent_cat_id = $cate_data->parent;
                        $term_cat_id = $cate_data->term_id;
                        $prefix = '';
                        $child_cats = get_terms(array( 'hide_empty' => false, 'parent' => $cate_data->term_id, 'taxonomy' => $cat_key ) );
                        $data_parent = '';
                        if ( !empty( $child_cats) && count( $child_cats ) > 0 ) {
                            $data_parent = ' data-type="has-child"';
                        }
                        $collapsible_class = '';
                        if ( $cat_sub_collapsible == 'on' && ( $cat_inx < count($get_categories) - 1 ) && $cate_data->term_id == $get_categories[$cat_inx + 1]->parent ) {
                            add_filter('modify_classes_filterpostitem', 'add_collapsible_class_for_sub_cat');
                            $collapsible_class = 'is-collapsible';
                        }
                        $cat_inx++;
                        if ( isset( $cat_depth[$parent_cat_id] ) ) {
                            if ( $sub_cat_indent_prefix == 'indent' ) {
                                $cat_sub_indent = intval( $cat_sub_indent );
                                $cat_indent = 'style="padding-left:'. esc_attr( ($cat_depth[ $parent_cat_id ] * $cat_sub_indent) )  .'px;"';
                                if ($radio_style == "tick_box") {
                                    $input_indent = apply_filters(
                                        'daf_filter_posts_item_input_indent',
                                        $input_indent,
                                        $cat_depth,
                                        $parent_cat_id,
                                        $cat_sub_indent
                                    );
                                }
                            } else {
                                $prefix = str_repeat( $cat_sub_prefix, $cat_depth[ $parent_cat_id ] );    
                            }                                    
                            $cat_depth[ $cate_data->term_id ] = $cat_depth[$parent_cat_id] + 1;
                        }
                        ?>
                        <span <?php echo wp_kses_post($cat_indent); ?> class="et_pb_contact_field_radio <?php echo esc_attr( $collapsible_class );?>" data_prevent_collapse="<?php echo esc_attr( $cat_sub_collapsible_prevent )?>" data_parent_cat_id="<?php echo esc_attr( $parent_cat_id )?>" data_cat_id="<?php echo esc_attr( $term_cat_id ) ?>">
                            <?php if ( $collapsible_class != 'is-collapsible' || $cat_sub_collapsible_prevent == 'off' ) { ?>
                                <input <?php echo wp_kses_post($input_indent); ?> type="<?php echo esc_attr( $radio_select ) ?>" <?php echo wp_kses_post($data_parent); ?>  id="<?php echo esc_attr( $cate_data->term_id ); ?>_<?php echo esc_attr( $cat->slug ) . '_' . esc_attr( $num ); ?>" class="divi-acf input" data-filtertype="<?php echo esc_attr( $checkboxtype ) ?>" value="<?php echo esc_attr( $cate_data->slug ) ?>" data-name="<?php echo esc_attr( $cat_key );?>" name="<?php echo esc_attr( $cat_key ) . '_' . esc_attr( $num );?>" data-required_mark="required" data-field_type="<?php echo esc_attr( $radio_select );?>" <?php echo in_array($cate_data->slug, $queryvar)?'checked':'';?> data-original_id="radio">
                                    <?php if ($radio_style == "tick_box") { do_action('daf_filter_posts_item_radio_checkmark_with_indent', $input_indent); } else {} ?>
                            <?php } ?>
                                <label class="radio-label" data-value="<?php echo esc_attr( $cate_data->slug ) ?>" for="<?php echo esc_attr( $cate_data->term_id ); ?>_<?php echo esc_attr( $cate_data->slug ) . '_' . esc_attr( $num ); ?>" title="<?php echo esc_attr( $cat->name );?>"><i></i><?php echo esc_attr( $prefix ) . esc_attr( $cate_data->name ); ?></label>
                        </span>
                        <?php
                        if ( $cat_sub_collapsible == 'on' && ( $cat_inx < count($get_categories) - 1 ) && $cate_data->term_id == $get_categories[$cat_inx + 1]->parent ) { 
                            if ( $cat_sub_collapsible_all == 'on' ) {
                                $t_cat_indent = '';
                                if ( isset( $cat_depth[$parent_cat_id] ) ) {
                                    if ( $sub_cat_indent_prefix == 'indent' ) {
                                        $cat_sub_indent = intval( $cat_sub_indent );
                                        $t_cat_indent = 'style="padding-left:'. esc_attr( ( ($cat_depth[ $parent_cat_id ] + 1) * $cat_sub_indent) )  .'px;"';
                                    } else {
                                        $prefix = str_repeat( $cat_sub_prefix, ( $cat_depth[ $parent_cat_id ] + 1 ) );
                                    }                                    
                                }
                                ?>
                                <span <?php echo wp_kses_post($t_cat_indent); ?> class="et_pb_contact_field_radio" data_parent_cat_id="<?php echo esc_attr( $cat_id )?>" data_cat_id="<?php echo esc_attr( $cat_id ) ?>">
                                    <input <?php echo wp_kses_post($input_indent); ?> type="<?php echo esc_attr( $radio_select ) ?>" id="<?php echo esc_attr( $cat->term_id ); ?>_<?php echo esc_attr( $cate_data->slug ) . '_all'; ?>" class="divi-acf input" data-filtertype="<?php echo esc_attr( $checkboxtype ) ?>" value="<?php echo esc_attr( $cate_data->slug ) ?>" data-name="<?php echo esc_attr( $cat_key );?>" name="<?php echo esc_attr( $cat_key ) . '_' . esc_attr( $num );?>" data-required_mark="required" data-field_type="<?php echo esc_attr( $radio_select );?>" <?php echo in_array($cate_data->slug, $queryvar)?'checked':'';?> data-original_id="radio">
                                        <?php if ($radio_style == "tick_box") { do_action('daf_filter_posts_item_radio_checkmark_with_indent', $input_indent); } else {} ?>
                                    <label class="radio-label" data-value="<?php echo esc_attr( $cate_data->slug ) ?>" for="<?php echo esc_attr( $cat->term_id ); ?>_<?php echo esc_attr( $cate_data->slug ) . '_all'; ?>" title="<?php echo esc_attr( $cate_data->name );?>"><i></i><?php echo esc_attr( $prefix ) . esc_html( $radio_all_text ); ?></label>
                                </span>
                                <?php
                            }                                  
                        }
                    endforeach;
                else:
                ?>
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
                            <span <?php echo isset($option['cat_indent']) ? wp_kses_post($option['cat_indent']) : ''; ?> class="et_pb_contact_field_radio <?php echo isset($option['collapsible_class']) ? esc_attr($option['collapsible_class']) : ''; ?>" data_prevent_collapse="<?php echo isset($option['cat_sub_collapsible_prevent']) ? esc_attr( $option['cat_sub_collapsible_prevent'] ) : '' ; ?>" data_parent_cat_id="<?php echo isset($option['parent_cat_id']) ? esc_attr( $option['parent_cat_id'] ) : '';?>" data_cat_id="<?php echo isset($option['cat_id']) ? esc_attr( $option['cat_id'] ) : ''; ?>">
                                <?php if ( (isset($option['collapsible_class']) && $option['collapsible_class'] != 'is-collapsible') || (isset($option['cat_sub_collapsible_prevent']) && $option['cat_sub_collapsible_prevent'] == 'off') ) { ?>
                                <input <?php echo isset($option['input_indent']) ? wp_kses_post($option['input_indent']) : ''; ?> type="<?php echo esc_attr($radio_select); ?>" <?php echo wp_kses_post($option['data_parent']); ?> id="<?php echo esc_attr($option['id']); ?>" class="divi-acf input" data-filtertype="<?php echo esc_attr($checkboxtype); ?>" value="<?php echo esc_attr($option['value']); ?>" name="<?php echo esc_attr($cat_key) . '_' . esc_attr($num); ?>" data-name="<?php echo esc_attr($cat_key); ?>" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php echo wp_kses_post($option['selected']); ?>>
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
                                    <label class="radio-label" data-value="<?php echo esc_attr($option['value']); ?>" for="<?php echo esc_attr($option['id']); ?>" title="<?php echo esc_attr($option['name']); ?>"><i></i><?php echo (isset($option['prefix']) ? esc_attr( $option['prefix'] ) : '') . esc_html($option['name']); ?></label>
                                <?php } ?>
                            </span>
                                <?php
                                if(isset($option['sub_cat_all']) && $option['sub_cat_all']){ ?>
                                <span <?php echo wp_kses_post($option['t_cat_indent']); ?> class="et_pb_contact_field_radio" data_parent_cat_id="<?php echo isset($option['cat_id']) ? esc_attr( $option['cat_id'] ) : '';?>" data_cat_id="<?php echo isset($option['cat_id']) ? esc_attr( $option['cat_id'] ) : ''; ?>">
                                  <input <?php echo wp_kses_post($option['input_indent']); ?> type="<?php echo esc_attr($radio_select); ?>" id="<?php echo esc_attr( $option['id'] ); ?>_<?php echo esc_attr( $option['value'] ) . '_all'; ?>" class="divi-acf input" data-filtertype="<?php echo esc_attr( $checkboxtype ) ?>" value="<?php echo esc_attr($option['value']) ?>" data-name="<?php echo esc_attr( $cat_key );?>" name="<?php echo esc_attr( $cat_key ) . '_' . esc_attr( $num );?>" data-required_mark="required" data-field_type="<?php echo esc_attr( $radio_select );?>" <?php echo in_array($option['value'], $queryvar)?'checked':'';?> data-original_id="radio">
                                  <?php if ($radio_style == "tick_box") { do_action('daf_filter_posts_item_radio_checkmark_with_indent', $input_indent); } else {} ?>
                                  <label class="radio-label" data-value="<?php echo esc_attr( $option['value'] ) ?>" for="<?php echo esc_attr( $option['value'] ); ?>_<?php echo esc_attr( $option['value'] ) . '_all'; ?>" title="<?php echo esc_attr( $option['name'] );?>"><i></i><?php echo (isset($option['prefix']) ? esc_attr( $option['prefix'] ) : '') . esc_html($radio_all_text); ?></label>
                                </span>
                                <?php
                                    }
                                  }                                  
                                }
                        }
                  
                ?>
                <?php endif; ?>
                </fieldset>
            </div>
        </div>
    </div>
</div>