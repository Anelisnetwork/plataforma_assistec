<?php 

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* what we need from previous file
$data_type
$range_id
$name
$range_options['min']
$range_options['max']
*/

$range_from = $rangeSettings["fromNumber"]["desktop"]["value"] ?? 0;
$range_to = $rangeSettings["toNumber"]["desktop"]["value"] ?? 100;
$range_hide_min_max = $rangeSettings["hideMinMaxLabels"]["desktop"]["value"] ?? 'off';
$range_hide_from_to = $rangeSettings["hideFromToLabels"]["desktop"]["value"] ?? 'off';
$hideFromToLabels = $rangeSettings["hideFromToLabels"]["desktop"]["value"] ?? 'off';
$range_prettify_enabled = $rangeSettings["prettify"]["desktop"]["value"] ?? 'on';
$range_type =  $rangeSettings["type"]["desktop"]["value"] ?? 'none';
$range_step = $rangeSettings["step"]["desktop"]["value"] ?? 1;
$range_skin = $rangeSettings["appearance"]["desktop"]["value"] ?? 'flat';

$range_prim_color = $rangeSettings["primaryColor"]["desktop"]["value"] ?? '#2ea3f2';
$range_sec_color = $rangeSettings["secondaryColor"]["desktop"]["value"] ?? '#efefef';
$range_breakpoint = $rangeSettings["breakpointer"]["desktop"]["value"] ?? '';
$range_custom_values = $rangeSettings["customValues"]["desktop"]["value"] ?? '0, 10, 100, 1000, 10000, 100000, 1000000';
$range_number_custom = $rangeSettings["values"]["desktop"]["value"] ?? 'default';

$range_min = $range_from;
$range_max = $range_to;

if ($range_hide_min_max == "off") {$range_hide_min_max = "false";} else {$range_hide_min_max = "true";};
if ($range_hide_from_to == "off") {$range_hide_from_to = "false";} else {$range_hide_from_to = "true";};
if ($range_prettify_enabled == "off") {$range_prettify_enabled = "false";} else {$range_prettify_enabled = "true";};

if ( $data_type == "checkbox" || ( $data_type == "select" && $acf_get['multiple'] == '1' ) ){
    $data_type = 'checkbox';
}

if ($range_type == "none") {
    if ($data_type == "range" || $data_type == "checkbox" || $data_type == "radio" || $data_type == "select" ) {
        $range_type = "double";
  } else if ($data_type == "number")  {
      $range_type = "single";
  } else {
      $range_type = "none";
  }
}
    
$range_ok = true;
    
// Initialize query variables
$range_from_query = "";
$range_to_query = "";

if (isset($queryvar)) {
    $queryvar_arr = (explode(";",$queryvar));
    if ( is_array( $queryvar_arr ) ) {
        if ( isset( $queryvar_arr[1] ) ){
            $range_from_query = $queryvar_arr[0];
            $range_to_query = $queryvar_arr[1];
        }else{
            $range_from_query = $queryvar_arr[0];
            $range_to_query = '';
        }
    } else {
        $range_from_query = "";
        $range_to_query = "";
    }
}

// When range_options are set (from_acf mode or WooCommerce prices), use them
// Otherwise, use the filter module settings (fromNumber/toNumber) for default mode
if (!isset($range_options['min']) || $range_options['min'] === null) {
    $range_options['min'] = $range_from; // Use fromNumber from filter settings
    $range_min = $range_from;
} else {
    // Use the provided min (from WooCommerce or ACF)
    $range_min = $range_options['min'];
}

if (!isset($range_options['max']) || $range_options['max'] === null) {
    $range_options['max'] = $range_to; // Use toNumber from filter settings
    $range_max = $range_to;
} else {
    // Use the provided max (from WooCommerce or ACF)
    $range_max = $range_options['max'];
}

// Set range_from and range_to from query if provided, otherwise use calculated values
if ($range_from_query != "") {
    $range_from = $range_from_query;
} else {
    // If no query value, use the min value (from WooCommerce/ACF or settings)
    $range_from = $range_min;
}
    
if ($range_to_query != "") {
    $range_to = $range_to_query;
} else {
    // If no query value, use the max value (from WooCommerce/ACF or settings)
    $range_to = $range_max;
}

if ( $range_to < $range_options['min'] && $range_options['max'] != '' ) {
    $range_to = $range_options['max'];
}

if ( $range_from > $range_max || $range_from < $range_min ) {
    $range_from = $range_min;
}

if ( empty( $origin_max ) ) {
    $origin_max = $range_max;
}


if ($range_max < $range_to && $range_max !== "") {
    $range_to = $range_max;
}
          
if ($range_max == "") {
    $origin_max = $range_max = $range_to;
}

if ( $range_from > $range_max || $range_from < $range_min ) {
    $range_from = $range_min;
}

if ( $range_breakpoint != '' && $range_breakpoint >= $range_max ) {
    $range_breakpoint = '';
}

if ( $range_breakpoint != '' ) {
    $range_max = floatval($range_breakpoint) + floatval($range_step);
    if ($range_to > $range_max ) {
        $range_to = $range_max;
    }
            
    if ($range_number_custom == 'custom') {
        $range_custom_val_arr = explode( ',', $range_custom_values );
        $range_custom_min = min( $range_custom_val_arr );
        $range_custom_max = max( $range_custom_val_arr );
        $range_max = $range_to = $range_custom_max;
        if ( empty($range_from) || $range_from >= $range_custom_max || $range_from < $range_custom_min ) {
            $range_from = $range_custom_min;
        }
        if ( empty( $range_to) || $range_to > $range_custom_max || $range_to <= $range_custom_min ) {
            $range_to = $range_custom_max;
        }
    }
}
// add filters to ammend values
$page_id = get_the_ID();
$range_min = apply_filters( 'divi_filter_range_min', $range_min, $range_options['min'], $acf_name, $num, $page_id );
$range_max = apply_filters( 'divi_filter_range_max', $range_max, $range_options['max'], $acf_name, $num, $page_id );
$range_from = apply_filters( 'divi_filter_range_from', $range_from, $acf_name, $num, $page_id );
$range_to = apply_filters( 'divi_filter_range_to', $range_to, $acf_name, $num, $page_id );
if ( $range_ok ) {
    $data_additional = '';
    if ( $range_breakpoint != '' ) {
        $data_additional = 'data-origin_max="' . $origin_max . '" data-current_max="' . $range_max . '"';
    }
    
    ?>
    <div class="et_pb_contact_field" data-type="<?php echo esc_attr( $data_type );?>" data-filtertype="range">
            <fieldset>
                <legend class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ) ?>"><?php echo esc_html( $custom_label_final ); ?></legend>
        
                <div class="divi-filter-item" data-filter-option="<?php echo esc_attr( $acf_name );?>">
                    <label class="range-label" data-value="<?php echo esc_attr( $name ); ?>" title="<?php echo esc_attr( $name ); ?>" for="<?php echo esc_attr( $range_id ) . '_' . esc_attr( $num ); ?>">

                    <input
                    id="<?php echo esc_attr( $range_id ) . '_' . esc_attr( $num ); ?>"
                    type="text"
                    class="divi-acf js-range-slider irs-hidden-input"
                    data-filtertype="rangeslider"
                    data-field_type="range"
                    name="<?php echo esc_attr( $name ) . '_' . esc_attr( $num ); ?>"
                    data-name="<?php echo esc_attr( $name ); ?>"
                    data-skin="<?php echo esc_attr( $range_skin ); ?>"
                    data-type="<?php echo esc_attr( $range_type ); ?>"
                    data-min="<?php echo esc_attr( $range_min ); ?>"
                    data-max="<?php echo esc_attr( $range_max ); ?>"
                    data-from="<?php echo esc_attr( $range_from ); ?>"
                    data-to="<?php echo esc_attr( $range_to ); ?>"
                    data-step="<?php echo esc_attr( $range_step ); ?>"
                    data-hide-min-max="<?php echo esc_attr( $range_hide_min_max ); ?>"
                    data-hide-from-to="<?php echo esc_attr( $range_hide_from_to ); ?>"
                    data-prettify_enabled="<?php echo esc_attr( $range_prettify_enabled ); ?>"
                    data-prefix="<?php echo esc_attr( $range_prefix ); ?>"
                    data-postfix="<?php echo esc_attr( $range_postfix ); ?>"
                    value=""
                    style="display: none;"
                    <?php echo wp_kses_post($data_additional); ?>
                     />
                        <span class="visually-hidden"><?php echo esc_html( $custom_label_final ); ?></span>
                    </label>
            
                </div>
            </fieldset>
        </div>
    
        <?php
        $css_classrend = "." . $css_class . "";
        ob_start();
        ?>
        <?php echo esc_html( $css_classrend ) ?> .irs-bar,
        <?php echo esc_html( $css_classrend ) ?> .irs-from,
        <?php echo esc_html( $css_classrend ) ?> .irs-to,
        <?php echo esc_html( $css_classrend ) ?> .irs-single,
        <?php echo esc_html( $css_classrend ) ?> span:not(.irs--sharp) .irs-handle>i:first-child,
        <?php echo esc_html( $css_classrend ) ?> .irs--sharp .irs-handle,
        <?php echo esc_html( $css_classrend ) ?> .irs-sharp .irs-handle{
            background: <?php echo esc_html( $range_prim_color ); ?> !important;
        }
    
        <?php echo esc_html( $css_classrend ) ?> .irs--sharp .irs-handle>i:first-child,
        <?php echo esc_html( $css_classrend ) ?> .irs-from:before,
        <?php echo esc_html( $css_classrend ) ?> .irs-to:before,
        <?php echo esc_html( $css_classrend ) ?> .irs-single:before {
            border-top-color: <?php echo esc_html( $range_prim_color ); ?> !important;
        }
    
        <?php echo esc_html( $css_classrend ) ?> .irs-line,
        <?php echo esc_html( $css_classrend ) ?> .irs-min,
        <?php echo esc_html( $css_classrend ) ?> .irs-max {
            background: <?php echo esc_html( $range_sec_color ); ?> !important;
        }
        <?php echo esc_html( $css_classrend ) ?> .irs--square .irs-handle,
        <?php echo esc_html( $css_classrend ) ?> .irs--round .irs-handle {
           border-color: <?php echo esc_html( $range_prim_color ); ?> !important;
        }
        <?php
        $daf_inline_css = trim( (string) ob_get_clean() );
        if ( $daf_inline_css !== '' ) {
            if ( ! wp_style_is( 'daf-template-inline-style', 'registered' ) ) {
                wp_register_style( 'daf-template-inline-style', false, array(), null );
            }
            wp_enqueue_style( 'daf-template-inline-style' );
            wp_add_inline_style( 'daf-template-inline-style', $daf_inline_css );
        }

        if ( !isset($acf_get['min']) || $acf_get['min'] == "") {
            $acf_get['min'] = "0";
        }

        if ($range_min == "") {
            $range_min = "0";
        }
        if ($range_max == "") {
            $range_max = "800";
        }

        if ($range_from == "") {
            $range_from = $range_min;
        }

        if ($range_to == "") {
            $range_to = $range_max;
        }

        ob_start();
        ?>
        jQuery(document).ready(function($) {

            var type = '<?php echo esc_html( $range_type ) ?>',
            min = <?php echo esc_html( $range_min ) ?>,
            max = <?php echo esc_html( $range_max ) ?>,
            from = <?php echo esc_html( $range_from ) ?>,
            to = <?php echo esc_html( $range_to ) ?>,
            step = <?php echo esc_html( $range_step ) ?>,
            skin = "<?php echo esc_html( $range_skin ) ?>",
            hide_min_max = <?php echo esc_html( $range_hide_min_max ) ?>,
            hide_from_to = <?php echo esc_html( $range_hide_from_to ) ?>,
            prettify_enabled = <?php echo esc_html( $range_prettify_enabled ) ?>,
            prettify_separator = "<?php echo esc_html( $range_prettify_separator ) ?>",
            prefix = "<?php echo esc_html( $range_prefix ) ?>",
            postfix = "<?php echo esc_html( $range_postfix ) ?>";

            var filters = [];

            var filter_item_name_arr = [];
            var filter_item_id_arr = [];
            var filter_item_val_arr = [];
            var filter_input_type_arr = [];
            jQuery('.divi-acf').each(function(i, obj) {
                var filter_item_name = jQuery(this).attr("name"),
                filter_item_id = jQuery(this).attr("id"),
                filter_item_val = jQuery(this).val(),
                filter_input_type = jQuery(this).attr('type');
                filter_item_name_arr.push(filter_item_name);
                filter_item_id_arr.push(filter_item_id);
                filter_item_val_arr.push(filter_item_val);
                filter_input_type_arr.push(filter_input_type);
            });

            var filter_item_name = jQuery(".<?php echo esc_js( $css_class ); ?> .js-range-slider").attr("name");
        
            <?php if ($range_number_custom == 'custom') {
                $range_custom_val_arr = explode( ',', $range_custom_values );
                $range_custom_min = min( $range_custom_val_arr );
                $range_custom_max = max( $range_custom_val_arr );
                if ( empty($range_from) || $range_from >= $range_custom_max || $range_from < $range_custom_min ) {
                    $range_from = $range_custom_min;
                }

                if ( empty( $range_to) || $range_to > $range_custom_max || $range_to <= $range_custom_min ) {
                    $range_to = $range_custom_max;
                }
                ?>
                var range_custom_values = [<?php echo esc_html( $range_custom_values ) ?>],
                from = range_custom_values.indexOf(<?php echo esc_html( $range_from ) ?>),
                to = range_custom_values.indexOf(<?php echo esc_html( $range_to ) ?>);
                <?php
            }
        
            if ( $range_breakpoint != '' ) { ?>
                function <?php echo esc_js( $css_class ); ?>_transform (n) {
                    var range_breakpoint = <?php echo esc_attr($range_breakpoint);?>;
                    if (n > <?php echo esc_attr($range_breakpoint);?> ) { <?php
                        if ( $range_prettify_enabled == 'true' ) { ?>
                            var prettify_separator = '<?php echo ($range_prettify_separator !='')?esc_attr($range_prettify_separator):',';?>';
                                return range_breakpoint.toString().replace(/(\d{1,3}(?=(?:\d\d\d)+(?!\d)))/g, "$1" + prettify_separator) + '+';
                                <?php
                        } else { 
                            ?>
                            return range_breakpoint.toString() + '+';
                            <?php
                        }
                        ?>                                    
                    }
                    return n;
                }
            <?php } ?>
        
            $(".<?php echo esc_js( $css_class ); ?> .js-range-slider").ionRangeSlider({
                type: type,
                <?php if ($range_number_custom == 'default' || $range_number_custom == 'from_acf') { ?>
                    min: min,
                    max: max,
                <?php } else { ?>
                    values: range_custom_values,
                <?php } ?>
                from: from,
                to: to,
                step: step,
                skin: skin,
                hide_min_max: hide_min_max,
                hide_from_to: hide_from_to,
                prettify_enabled: prettify_enabled,
                prettify_separator: prettify_separator,
                prefix: prefix,
                postfix: postfix,
                <?php if ( $range_breakpoint != '' ) { ?>
                    prettify: function (n) {
                        return <?php echo esc_js( $css_class ); ?>_transform(n);
                    },
                <?php } ?>
                onFinish: function (data) {
                    if ( $(".<?php echo esc_js( $css_class ); ?> .js-range-slider").parents('.et_pb_de_mach_search_posts'). length == 0 && $(".<?php echo esc_js( $css_class ); ?> .js-range-slider").parents('.updatetype-update_button').length == 0 ){
                        var _this = $(".<?php echo esc_js( $css_class ); ?> .js-range-slider");
                        var iris_to = data.to;
                        var irs_from = data.from;
                        if ( _this.closest(".et_pb_de_mach_search_posts_item").hasClass( "filter_params" ) && (irs_from != data.min || iris_to != data.max ) ) {

                            if ( _this.closest(".et_pb_de_mach_search_posts_item").hasClass( "filter_params_yes_title" ) ) {
                                var filter_param_type = "title";
                            } else {
                                var filter_param_type = "no-title";
                            }
                            var value = _this.closest(".et_pb_de_mach_search_posts_item").find(".js-range-slider").val(),
                            name = _this.closest(".et_pb_de_mach_search_posts_item").find(".et_pb_contact_field_options_title ").text(),
                            slug = _this.data("name"),
                            type = 'range';
                        
                            divi_filter_params(type, slug, value, name, filter_param_type, iris_to, irs_from);

                        } else {
                            if (jQuery('.param-' + _this.data('name') ).length) {
                                jQuery('.param-' + _this.data('name') ).remove();
                            }
                        }
                    
                        divi_find_filters_to_filter();

                    }
                }
            })
        
            <?php
            if ( isset($acf_get['name']) && !empty( $_GET[$acf_get['name']] ) && ( $range_from != $range_min || $range_to != $range_max ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ?>
            var acf_slider = $(".<?php echo esc_js( $css_class ); ?> .js-range-slider");
            if ( acf_slider.closest(".et_pb_de_mach_search_posts_item").hasClass( "filter_params" ) ) {
                if ( acf_slider.closest(".et_pb_de_mach_search_posts_item").hasClass( "filter_params_yes_title" ) ) {
                    var filter_param_type = "title";
                } else {
                    var filter_param_type = "no-title";
                }
            
                var value = acf_slider.closest(".et_pb_de_mach_search_posts_item").find(".js-range-slider").val(),
                name = acf_slider.closest(".et_pb_de_mach_search_posts_item").find(".et_pb_contact_field_options_title ").text(),
                slug = acf_slider.attr("name"),
                type = 'range',
                slider_data = acf_slider.data('ionRangeSlider'),
                iris_to = slider_data.options.to, 
                irs_from = slider_data.options.from;
            
                divi_filter_params(type, slug, value, name, filter_param_type, iris_to, irs_from);
            }
            <?php
            }
            ?>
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

    }