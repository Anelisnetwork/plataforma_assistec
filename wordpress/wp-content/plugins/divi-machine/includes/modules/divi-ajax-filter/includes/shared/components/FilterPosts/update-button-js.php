<?php

// if accessed directly, exit
if (!defined('ABSPATH')) {
    exit;
}

ob_start();
?>
jQuery(document).ready(function($) {
    // Use event delegation to handle ALL filter buttons (for multiple synchronized filter modules)
    // This ensures clicks work on any filter button, even when there are multiple filter modules
    $(document).on('click', '#divi_filter_button', function(e) {
        e.preventDefault();
        
        $(".filter-param-tags").html("");
        divi_find_filters_to_filter();

        var type_arr = [],
            slug_arr = [],
            value_arr = [],
            name_arr = [],
            filter_param_type_arr = [],
            iris_to_arr = [],
            irs_from_arr = [];

        $('.et_pb_de_mach_search_posts_item').each(function() {
            if ($(this).hasClass("filter_params")) {
                var filter_param_type = $(this).hasClass("filter_params_yes_title") ? "title" : "no-title";
                var type = $(this).find(".et_pb_contact_field").data("type"),
                    slug = $(this).find('.divi-acf').data("name"),
                    name = $(this).find(".et_pb_contact_field_options_title").text(),
                    value = "",
                    iris_to = $(this).find(".irs-to").text(),
                    irs_from = $(this).find(".irs-from").text();

                if (type == "select") {
                    value = $(this).find('.divi-acf').val() !== "" ? $(this).find('.divi-acf option:selected').text() : "";
                } else if (type == "radio") {
                    var selected_radio = $(this).find('input:checked');
                    value = [];
                    selected_radio.each(function() {
                        var cur_value = $(this).closest('.et_pb_contact_field_radio').find('.radio-label').attr('title') || $(this).closest('.et_pb_contact_field_radio').find('.divi-acf').val();
                        value.push(cur_value);
                    });
                } else {
                    value = $(this).find('.divi-acf').val();
                }

                if (Array.isArray(value) && value.length > 0) {
                    $.each(value, function(ind, val) {
                        type_arr.push(type);
                        slug_arr.push(slug);
                        value_arr.push(val);
                        name_arr.push(name);
                        filter_param_type_arr.push(filter_param_type);
                        iris_to_arr.push(iris_to);
                        irs_from_arr.push(irs_from);
                    });
                } else if (!Array.isArray(value) && value != '') {
                    type_arr.push(type);
                    slug_arr.push(slug);
                    value_arr.push(value);
                    name_arr.push(name);
                    filter_param_type_arr.push(filter_param_type);
                    iris_to_arr.push(iris_to);
                    irs_from_arr.push(irs_from);
                }
            }
        });

        divi_filter_params_array(type_arr, slug_arr, value_arr, name_arr, filter_param_type_arr, iris_to_arr, irs_from_arr);
    });
    
    
    // below on change event is not triggering for the swatch in block, so added click event for radio button
    $(document).on('click', '.divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=radio]', function() {
        $(this).prop("checked", true);
        $('.divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=radio]').trigger('change');
    });

    $(document).on('change', '.divi_filter_<?php echo esc_attr($uniq_id); ?> select, .divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=radio], .divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=checkbox], .divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=range]', function() {
        var filter_item_name = $(this).data("name"),
            filter_item_val = $(this).val();
        divi_append_url(filter_item_name, filter_item_val);
        if ($(this).closest('.divi_filter_module').hasClass('sync_filter_item')) {
            set_sync_field($(this));
        }
    });

    $('.divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=text]:not(.divi-acf-map):not(.js-datepicker)').each(function() {
        var $input = $(this);
        $input.on('keyup', function(e) {
            if (e.keyCode == 13) {
                e.preventDefault();
                e.stopPropagation();
                divi_find_filters_to_filter();
                return false;
            }
        });

        $input.on('keydown', function(e) {
            if (e.keyCode == 13) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });
    });
});
<?php
$daf_inline_js = trim( (string) ob_get_clean() );
if ( $daf_inline_js !== '' ) {
    if ( ! wp_script_is( 'daf-template-inline-script', 'registered' ) ) {
        wp_register_script( 'daf-template-inline-script', false, array( 'jquery' ), null, true );
    }
    wp_enqueue_script( 'daf-template-inline-script' );
    wp_add_inline_script( 'daf-template-inline-script', $daf_inline_js, 'after' );
}
