<?php
if (! defined('ABSPATH')) exit;

// check if scroll is enabled
add_filter('daf_filterposts_render_scroll','filterPostsRenderScrolltoFilterFn', 10, 2);
function filterPostsRenderScrolltoFilterFn($default, $scrollto) {
    return $scrollto;
}

add_filter('daf_filterposts_render_scrollto_where','filterPostsRenderScrolltoWhereFilterFn', 10, 2);
function filterPostsRenderScrolltoWhereFilterFn($default, $scrollto_where) {
    return $scrollto_where;
}

add_filter('daf_filterposts_render_scrollto_section','filterPostsRenderScrolltoSectionFilterFn', 10, 2);
function filterPostsRenderScrolltoSectionFilterFn($default, $scrollto_section) {
    return $scrollto_section;
}

add_filter('daf_filterposts_render_scrollto_fine_tune', 'filterPostsRenderScrolltoFineTuneFilterFn', 10, 2);
function filterPostsRenderScrolltoFineTuneFilterFn($default, $scrollto_fine_tune) {
    return $scrollto_fine_tune;
}

add_filter('daf_filterposts_render_scrollto_section_control','filterPostsRenderScrolltoSectionControlFiltersFn', 10, 2);
function filterPostsRenderScrolltoSectionControlFiltersFn($default, $scrollto_section) {
    return isset($scrollto_section) && $scrollto_section == 'main-filters';
}

add_filter('daf_filterposts_render_synchronize','filterPostsRenderSynchronizeFilterFn', 10, 2);
function filterPostsRenderSynchronizeFilterFn($default, $sync_filter_item) {
    if(isset($sync_filter_item) && $sync_filter_item == 'on'){
        return 'on';
    }
    return 'off';
}

// Add filter for synchronize control class
add_filter('daf_filterposts_render_synchronize_control_class','filterPostsRenderSynchronizeControlClassFilterFn', 10, 2);
function filterPostsRenderSynchronizeControlClassFilterFn( $default, $sync_filter_item) {
    if ($sync_filter_item === 'on') {
        return 'sync_filter_item';
    }
    return '';
}

// Add filter for appearance
add_filter('daf_filterposts_render_appearance','filterPostsRenderAppearanceFilterFn', 10, 2);
function filterPostsRenderAppearanceFilterFn($default, $appearance) {
        return $appearance;
}

// Add action for toggle condition
add_filter('daf_filterposts_render_appearance_toggle_condition', 'filterPostsRenderToggleSettingsFilterFn', 10, 2);
function filterPostsRenderToggleSettingsFilterFn($default, $appearance) {
    return $appearance == "toggle";
}
// Add action for slide condition
add_filter('daf_filterposts_render_appearance_slide_condition', 'filterPostsRenderSlideSettingsFilterFn', 10, 2);
function filterPostsRenderSlideSettingsFilterFn($default, $appearance) {
    return $appearance == "slide";
}
// Add action for toggle js
add_action('daf_filterposts_render_toggle_js', function ($filterToggleIcon, $filterToggleCloseIcon) {
    ?>
        var toggleIcon = '<?php echo wp_kses_post($filterToggleIcon); ?>';
        var toggleCloseIcon = '<?php echo wp_kses_post($filterToggleCloseIcon); ?>';
        $('.et_pb_contact_field_options_title').append(`<span class="toggle-icon">${toggleCloseIcon}</span>`);
        $(document).on('click', '.et_pb_contact_field_options_title', function(){
            const $title = $(this);
                const $parent = $title.closest('.de_ajax_filter_filter_posts_item');
                const allClasses = $parent.attr('class') || '';
                const hasVisible = allClasses.split(/\s+/).includes('visible');

                if (hasVisible) {
                    $(this).find('.toggle-icon').remove();
                    $(this).append(`<span class="toggle-icon">${toggleIcon}</span>`);
                } else {
                    $(this).find('.toggle-icon').remove();
                    $(this).append(`<span class="toggle-icon">${toggleCloseIcon}</span>`);
                }
            });
  <?php
}, 10, 3);

// Add filter for slide toggler hide text
add_filter('daf_filterposts_render_slide_toggler_hide_text', 'filterPostsRenderSlideTogglerHideTextFilterFn', 10, 2);
function filterPostsRenderSlideTogglerHideTextFilterFn($default, $slide_toggler_hide_text) {
    return $slide_toggler_hide_text;
}

add_filter('daf_filterposts_render_mobile_toggle_ind_filter', 'filterPostsRenderMobileToggleIndFilterFn', 10, 2);
function filterPostsRenderMobileToggleIndFilterFn($default, $mobile_toggle_ind_filter) {
    return $mobile_toggle_ind_filter;
}

// Add filter for mobile toggle individual filter condition
add_filter('daf_filterposts_render_mobile_toggle_ind_condition', 'filterPostsRenderMobileToggleIndConditionFilterFn', 10, 2);
function filterPostsRenderMobileToggleIndConditionFilterFn($default, $mobile_toggle_ind_filter) {
    return isset($mobile_toggle_ind_filter) && $mobile_toggle_ind_filter == 'on';
}

// check if mobile toggle is enabled
add_filter('daf_filterposts_render_mobile_toggle','filterPostsRenderMobileToggleFilterFn', 10, 2);
function filterPostsRenderMobileToggleFilterFn($default, $mobile_toggle) {
    return $mobile_toggle;
}

// Add filter for mobile toggle condition
add_filter('daf_filterposts_render_mobile_toggle_condition', 'filterPostsRenderMobileToggleConditionFilterFn', 10, 2);
function filterPostsRenderMobileToggleConditionFilterFn($default, $mobile_toggle) {
    return isset($mobile_toggle) && $mobile_toggle == 'on';
}

// PRO: Mobile toggle JS handler
add_action('daf_filterposts_render_mobile_toggle_js', function($mobileButtonsIcon, $filter_toggle_name, $filter_toggle_hide_name) {
?>
    $(document).on('click', '.mobile_toggle_trigger.et_pb_button', function (e) {
        e.preventDefault();
        var $this = $(this);
        var $icon = '<?php echo wp_kses_post($mobileButtonsIcon); ?>';
        var toggle_text = $(this).attr('data-toggle_text');
        var $showText = '<?php echo esc_js($filter_toggle_name); ?>';
        var $hideText = '<?php echo esc_js($filter_toggle_hide_name); ?>';
        if($('body').hasClass('mobile-filter-open')){
            if($icon){
                $(this).html($hideText +' '+ $icon);
            } else{
                $(this).html($hideText);
            }
        }
        else{
            if($icon){
                $(this).html($showText +' '+ $icon);
            } else{
                $(this).html($showText);
            }
        }
    });
<?php
}, 10, 3);

// Add filter for filter param container
add_filter('daf_filterposts_render_filter_param_container', 'filterPostsRenderFilterParamContainerFn', 10, 2);
function filterPostsRenderFilterParamContainerFn($default, $filter_param_container) {
    return $filter_param_container;
}

