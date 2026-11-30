<?php 

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$select2 = $selectSettings["enableSelect2"]["desktop"]["value"] ?? 'off';

?>
<fieldset>
<legend class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ); ?>"><?php echo esc_html( $custom_label_final ); ?></legend>

<div class="et_pb_contact_field divi-filter-item" data-type="<?php echo esc_attr( $data_type );?>" data-filtertype="select" name="<?php echo esc_attr($select_name); ?>" data-field_type="select" data-filter-option="<?php echo esc_attr( $filter_option );?>" data-filter-count="<?php echo esc_attr( $radio_show_count );?>" data-show-empty="<?php echo esc_attr( $radio_show_empty );?>" data-filter-name="<?php echo esc_attr($filter_name); ?>">
    <label class="visually-hidden" for="<?php echo esc_attr( $select_id ) . '_' . esc_attr( $num ); ?>"><?php echo esc_attr( $filter_option );?></label>
    <select id="<?php echo esc_attr( $select_id ) . '_' . esc_attr( $num ); ?>" class="divi-acf et_pb_contact_select" data-filtertype="<?php echo esc_attr($filtertype); ?>" data-field_type="select" name="<?php echo esc_attr( $select_id ) . '_' . esc_attr( $num ) ?>" data-name="<?php echo esc_attr( $filter_option );?>" <?php echo esc_attr( $select_multiple ); ?>>
    
        <option value="" <?php echo esc_html($placeholder_value); ?>><?php echo esc_html( $select_placeholder ) ?></option>
    
        <?php
        if ($select_options) {
            foreach ($select_options as $option) {
                if (isset($option['type']) && $option['type'] === 'optgroup_start') {
                    ?>
                    <optgroup label="<?php echo esc_attr( $option['label'] ); ?>">
                    <?php
                } elseif (isset($option['type']) && $option['type'] === 'optgroup_end') {
                    ?>
                    </optgroup>
                    <?php
                } else {
                    ?>
                    <option id="<?php echo esc_attr( $option['id'] ) . '_' . esc_attr( $num ); ?>" <?php echo wp_kses_post($option['data_parent']);?> value="<?php echo esc_attr( $option['value'] ); ?>" <?php echo esc_html($option['selected']);?>><?php echo esc_html( $option['prefix'] ) . esc_html( $option['name'] ); ?></option>
                    <?php
                }
            }
        }
        ?>
    </select>
</div>
</fieldset>
<?php

if ($select2 == "on") {
    ?>
    <script>
    jQuery(document).ready(function ($) {
        $('#<?php echo esc_html($select_id) . '_' . esc_html($num); ?>').select2({
            width: '100%',
            dropdownParent: $('#<?php echo esc_html($select_id) . '_' . esc_html($num); ?>').parent()
        });
    });
    </script>
    <?php 
}