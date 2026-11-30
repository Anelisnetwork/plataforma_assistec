<?php 

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$select2 = $selectSettings["enableSelect2"]["desktop"]["value"] ?? 'off';

// Get the field name/key - use acf_get if available, otherwise fall back to acf_name or cat_key
$field_name = '';
$field_key = '';
if (isset($acf_get) && is_array($acf_get)) {
    $field_name = isset($acf_get['name']) ? $acf_get['name'] : (isset($acf_name) ? $acf_name : (isset($cat_key) ? $cat_key : ''));
    $field_key = isset($acf_get['key']) ? $acf_get['key'] : (isset($acf_name) ? $acf_name : (isset($cat_key) ? $cat_key : ''));
} else {
    $field_name = isset($acf_name) ? $acf_name : (isset($cat_key) ? $cat_key : '');
    $field_key = isset($acf_name) ? $acf_name : (isset($cat_key) ? $cat_key : '');
}

?>
<div class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ) ?>"><?php echo esc_html( $custom_label_final ); ?></div>
<div class="et_pb_contact_field divi-filter-item" data-type="<?php echo esc_attr( $data_type );?>" name="<?php echo esc_attr( $acf_name ); ?>" data-field_type="select" data-filtertype="<?php echo esc_attr( $acf_filter_type );?>" data-filter-option="<?php echo esc_attr( $acf_name );?>" data-filter-count="<?php echo esc_attr( $radio_show_count );?>" data-show-empty="<?php echo esc_attr( $radio_show_empty );?>" data-filter-name="<?php echo esc_attr( $field_key );?>">
    <select id="<?php echo esc_attr( $field_name ) . '_' . esc_attr( $num ); ?>" class="divi-acf et_pb_contact_select" data-filtertype="divi-checkboxsingle" data-field_type="select" name="<?php echo esc_attr( $field_name ) . '_' . esc_attr( $num ); ?>" data-name="<?php echo esc_attr( $acf_name ); ?>">
        <option value="" <?php echo (count( $selected_vals) == 1 && $selected_vals[0] == '')?'selected':'';?>><?php echo esc_html( $select_placeholder ) ?></option>
        <?php
        if ($radio_options) {
            foreach ($radio_options as $option) {
                if ($option['type'] == 'optgroup_start') {
                    ?>
                    <optgroup label="<?php echo esc_attr($option['label']); ?>">
                    <?php
                } elseif ($option['type'] == 'optgroup_end') {
                    ?>
                    </optgroup>
                    <?php
                } else {
                    ?>
                    <option id="<?php echo esc_attr($option['id']); ?>" value="<?php echo esc_attr($option['value']); ?>" <?php echo wp_kses_post($option['selected']); ?>><?php echo esc_html($option['name']); ?></option>
                    <?php
                }
            }
        }
        ?>
    </select>
</div>
<?php

if ($select2 == "on") {
    ob_start();
    ?>
    jQuery(document).ready(function ($) {
        $('#<?php echo esc_html($field_name) . '_' . esc_html($num); ?>').select2({
            width: '100%',
            dropdownParent: $('#<?php echo esc_html($field_name) . '_' . esc_html($num); ?>').parent()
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
}
?>
