<?php

// if accessed directly, exit
if (!defined('ABSPATH')) {
    exit;
}

ob_start();
?>
jQuery(document).ready(function($) {

    function handleFilterInput($input) {
        jQuery('.param-s').remove();
        var filter_param_type = $input.closest(".et_pb_de_mach_search_posts_item").hasClass("filter_params_yes_title") ? "title" : "no-title";
        var value = $input.val().trim();
        var name = $input.closest(".et_pb_de_mach_search_posts_item").find(".et_pb_contact_field_options_title").text();
        var slug = $input.data("name");
        var type = 'text';
        var iris_to = "";
        var irs_from = "";

        // get parent et_pb_de_mach_search_posts_item 
        var $parent_item = $input.closest(".et_pb_de_mach_search_posts_item");
        // if parent_item has class no_filter_params 
        if (!$parent_item.hasClass("no_filter_params")) {
            divi_filter_params(type, slug, value, name, filter_param_type, iris_to, irs_from);
        }

        divi_find_filters_to_filter();
        is_searching = false;
    }

    function handleConditionalFields($element) {
        if ($element.closest('.search_filter_cont').hasClass('condition-field')) {
            handle_conditional_fields($element);
        }
    }

    function applyDateRangePicker() {
        $('.js-datepicker').on('apply.daterangepicker', function(ev, picker) {
            if ($(this).closest(".et_pb_de_mach_search_posts_item").hasClass("filter_params")) {
                var filter_param_type = $(this).closest(".et_pb_de_mach_search_posts_item").hasClass("filter_params_yes_title") ? "title" : "no-title";
                var type = $(this).data('field_type');
                var slug = $(this).data("name");
                var name = $(this).closest(".et_pb_de_mach_search_posts_item").find(".et_pb_contact_field_options_title").text();
                var value = $(this).val().trim();
                var iris_to = "";
                var irs_from = "";

                divi_filter_params(type, slug, value, name, filter_param_type, iris_to, irs_from);
            }

            handleConditionalFields($(this));
            divi_find_filters_to_filter();
        });
    }

    function initializeFilterInputs() {
        var typingTimer;
        var is_searching = false;

        $('.divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=text]:not(.divi-acf-map):not(.js-datepicker)').each(function() {
            var $input = $(this);
            //var searchdelay = $input.attr('data-searchdelay');

            $input.on('keyup blur', function (e) {
                var searchdelay = $input.attr('data-searchdelay');
                //clearTimeout(typingTimer);
                if (event.type === 'keyup') {
                    searchdelay = searchdelay;
                } else if (e.type === 'blur') {
                    searchdelay = 0;
                }
                if (e.keyCode != 13 && e.keyCode != 9) {
                    typingTimer = setTimeout(function() {
                        if (!is_searching) {
                            is_searching = true;
                            handleFilterInput($input);
                        }
                    }, searchdelay);
                } else {
                    e.preventDefault();
                    e.stopPropagation();
                    if (!is_searching) {
                        is_searching = true;
                        handleFilterInput($input);
                    }
                    return false;
                }
            });

            $input.on('keydown', function(e) {
                clearTimeout(typingTimer);
                if (e.keyCode == 13) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            });

            $input.blur(function() {
                clearTimeout(typingTimer);
                if (!is_searching) {
                    is_searching = true;
                    handleFilterInput($(this));
                }
            });

            $input.bind("enterKey", function() {
                if (!is_searching) {
                    is_searching = true;
                    handleFilterInput($(this));
                }
            });
        });
    }
    
    // below on change event is not triggering for the swatch in block, so added click event for radio button
    $(document).on('click', '.divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=radio]', function() {
        $(this).prop("checked", true);
        //$('.divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=radio]').trigger('change');
    });
    $(document).on('change', '.divi_filter_<?php echo esc_attr($uniq_id); ?> select, .divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=radio], .divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=checkbox], .divi_filter_<?php echo esc_attr($uniq_id); ?> input[type=range]', function() {
        var iris_to = '';
        var irs_from = '';
        // if no checkbox or radio is checked, find the one the value is empty and check it
        if ( $(this).attr('type') == 'radio' || $(this).attr('type') == 'checkbox' ) {
            if ( $(this).closest('.et_pb_contact_field_options_list').find('input:checked').length == 0 ) {
                $(this).closest('.et_pb_contact_field_options_list').find('input[value=""]').prop('checked', true);
            }
        }
        var $this = $(this);
        if ($this.closest('.divi_filter_module').hasClass('sync_filter_item')) {
            set_sync_field($this);
        }
        if ($this.closest(".et_pb_de_mach_search_posts_item").hasClass("filter_params")) {
            var filter_param_type = $this.closest(".et_pb_de_mach_search_posts_item").hasClass("filter_params_yes_title") ? "title" : "no-title";
            var type = $this.data('field_type');
            var slug = $this.data("name");
            var name = $this.closest(".et_pb_de_mach_search_posts_item").find(".et_pb_contact_field_options_title").text();
            var value = ($this.is("select")) ? $this.find('option:selected').text().trim() : $this.val().trim();

            if ($this.attr("type") == "radio" || $this.attr("type") == "checkbox") {
                var t_title = $this.closest(".et_pb_contact_field_radio").find('.radio-label').attr('title');
                value = (typeof t_title !== 'undefined' && t_title !== "") ? t_title.trim() : value;
            }
            
            divi_filter_params(type, slug, value, name, filter_param_type, iris_to, irs_from);
        }

        if ( !( $(this).closest('.search_filter_cont').hasClass('condition-field') && ($(this).data('type') == 'has-child' || $(this).find('option:selected').data('type') == 'has-child') ) ){
            if ( $(this).closest('.search_filter_cont').hasClass('condition-field') ) {
                handle_conditional_fields($(this));
            }
            divi_find_filters_to_filter();
        } else if ( $(this).closest('.et_pb_contact_field_radio').hasClass('is-collapsible') && $(this).closest('.et_pb_contact_field_radio').attr('data_prevent_collapse') == 'off' ) {
            divi_find_filters_to_filter();
        } else if ( !$(this).closest('.et_pb_contact_field_radio').hasClass('is-collapsible') ) {
            handle_conditional_fields( $(this) );
            divi_find_filters_to_filter();
        }
        
    });

    $('.divi-tag-cloud a').click(function(event) {
        event.preventDefault();
    });

    applyDateRangePicker();
    initializeFilterInputs();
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
