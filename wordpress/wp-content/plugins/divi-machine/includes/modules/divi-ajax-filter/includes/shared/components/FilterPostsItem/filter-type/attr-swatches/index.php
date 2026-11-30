<?php 

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$query_var_arr = preg_split('/(,|\|)/', $queryvar);

$empty_class = '';
if ( $radio_show_empty == 'on' ){
    $empty_class = 'show-empty';
}

if ($radio_select == "checkbox") {
    $checkboxtype = "divi-checkboxmulti";
} else {
    $checkboxtype = "divi-checkboxsingle";
}
$select2 = $selectSettings["enableSelect2"]["desktop"]["value"] ?? 'off';

if ( $taxonomy_types[$name] != 'select' && $taxonomy_types[$name] != 'button' ) {
    ?>
    <div class="et_pb_contact_field divi-swatch" data-type="radio" data-filtertype="radio">
        <fieldset class="et_pb_contact_field_options_wrapper">
            <legend class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ) ?>"><?php echo esc_html( $custom_label_final ); ?></legend>
            <div class="et_pb_contact_field_options_list divi-filter-item <?php echo esc_attr( $checkboxtype );?> <?php echo esc_attr($filter_limit_class); ?>" data-filter-count="<?php echo esc_attr( $radio_show_count );?>" data-show-empty="<?php echo esc_attr( $radio_show_empty );?>" data-filter-option="<?php echo esc_attr( $product_attribute );?>" data-filter-name="<?php echo esc_attr( $product_attribute );?>" data-limitsize="<?php echo esc_attr( $filter_limit_height ) ?>px" style="max-height:<?php echo esc_attr( $filter_limit_height ) ?>px;">
                <span class="et_pb_contact_field_radio remove_filter">
                    <input type="<?php echo esc_attr( $radio_select ) ?>" id="<?php echo esc_attr( $product_attribute );?>_all_<?php echo esc_attr( $num );?>" class="divi-acf input" data-filtertype="<?php echo esc_attr( $checkboxtype );?>" value="" name="<?php echo esc_attr( $product_attribute );?>" data-name="<?php echo esc_attr( $product_attribute );?>" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php echo (count($query_var_arr) == 1 && $query_var_arr[0] == '')?'checked':'';?>>
                    <label class="radio-label" data-value="all" for="<?php echo esc_attr( $product_attribute );?>_all_<?php echo esc_attr( $num );?>" title="All"><i></i><?php echo esc_html__( 'Remove Filter', 'divi-machine' ); ?></label>
                </span>
                <?php
                if ( !empty( $terms ) ) {
                    foreach ($terms as $term_data) {
                        if ( in_array( $term_data->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $term_data->slug, $include_option_array) ) ) {
                            continue;
                        }
                        $value = get_term_meta( $term_data->term_id, 'product_attribute_'.$taxonomy_types[$name], TRUE );
                        ?>
                        <span class="et_pb_contact_field_radio">
                        <?php
                        $attribute_key = esc_attr( $product_attribute ); // Sanitize the dynamic key safely
                        $selected = '';

                        if ( isset( $_GET[ $attribute_key ] ) && sanitize_text_field( wp_unslash( $_GET[ $attribute_key ] ) ) === esc_attr( $term_data->slug ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended 
                            $selected = 'selected';
                        }
                        ?>

                        <label class="radio-label <?php echo esc_attr( $selected ); ?>"
                            data-value="<?php echo esc_attr( $term_data->slug ); ?>"
                            title="<?php echo esc_attr( $term_data->name ); ?>"
                            for="<?php echo esc_attr( $term_data->term_id . '_' . $term_data->slug . '_' . $num ); ?>">


                          
                            <input type="<?php echo esc_attr( $radio_select ) ?>" id="<?php echo esc_attr( $term_data->term_id ); ?>_<?php echo esc_attr( $term_data->slug ) . '_' . esc_attr( $num ) ?>" class="divi-acf input" data-filtertype="<?php echo esc_attr( $checkboxtype );?>" value="<?php echo esc_attr( $term_data->slug ) ?>" name="<?php echo esc_attr( $product_attribute );?>" data-name="<?php echo esc_attr( $product_attribute );?>" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php echo in_array( $term_data->slug, $query_var_arr )?'checked':'';?>>
                           <i style="<?php echo ($taxonomy_types[$name] == 'color')?'background':'background-image';?>:<?php echo ($taxonomy_types[$name] == 'color' )? esc_attr( $value ):"url('". esc_attr( $value )."')";?>;background-size: cover;background-repeat: no-repeat;background-position: center;"></i>
                           <span class="visually-hidden"><?php echo esc_attr( $term_data->name );?></span>
                       </label>
                        </span>
                        <?php
                    }
                }
                ?>
            </div>
        </fieldset>
    </div>
    <?php
    
} else if ( $taxonomy_types[$name] == 'button' ){
    ?>
    <div class="et_pb_contact_field divi-swatch" data-type="radio" data-filtertype="radio">
        <div class="et_pb_contact_field_options_wrapper">
            <span class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ) ?>"><?php echo esc_html( $custom_label_final ); ?></span>
            <div class="et_pb_contact_field_options_list divi-filter-item divi-checkboxsingle <?php echo esc_attr($filter_limit_class); ?>" data-filter-count="<?php echo esc_attr( $radio_show_count );?>" data-show-empty="<?php echo esc_attr( $radio_show_empty );?>" data-filter-option="<?php echo esc_attr( $product_attribute );?>" data-filter-name="<?php echo esc_attr( $product_attribute );?>" data-limitsize="<?php echo esc_attr( $filter_limit_height ) ?>px" style="max-height:<?php echo esc_attr( $filter_limit_height ) ?>px;">
                <span class="et_pb_contact_field_radio remove_filter">
                    <input type="<?php echo esc_attr( $radio_select ) ?>" id="<?php echo esc_attr( $product_attribute );?>_all_<?php echo esc_attr( $num );?>" class="divi-acf input" data-filtertype="divi-checkboxsingle" value="" name="<?php echo esc_attr( $product_attribute );?>" data-name="<?php echo esc_attr( $product_attribute );?>" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php echo ( count($query_var_arr) == 1 && $query_var_arr[0] == '' )?'checked':'';?>>
                    <label class="radio-label" data-value="all" for="<?php echo esc_attr( $product_attribute );?>_all_<?php echo esc_attr( $num );?>" title="All"><i></i><?php echo esc_html__( 'Remove Filter', 'divi-machine' ); ?></label>
                </span>
                <?php
                if ( !empty( $terms ) ) {
                    foreach ($terms as $term_data) {    
                        if ( in_array( $term_data->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $term_data->slug, $include_option_array) ) ) {
                            continue;
                        }
                        $value = get_term_meta( $term_data->term_id, 'product_attribute_'.$taxonomy_types[$name], TRUE );
                        ?>
                        <span class="et_pb_contact_field_radio">
                            <input type="<?php echo esc_attr( $radio_select ) ?>" id="<?php echo esc_attr( $term_data->term_id ); ?>_<?php echo esc_attr( $term_data->slug ) . '_' . esc_attr( $num ) ?>" class="divi-acf input" data-filtertype="divi-checkboxsingle" value="<?php echo esc_attr( $term_data->slug ) ?>" name="<?php echo esc_attr( $product_attribute );?>" data-name="<?php echo esc_attr( $product_attribute );?>" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php echo in_array( $term_data->slug, $query_var_arr )?'checked':'';?>>
                            <label class="radio-label" data-value="<?php echo esc_attr( $term_data->slug ) ?>" title="<?php echo esc_attr( $term_data->name );?>" for="<?php echo esc_attr( $term_data->term_id ); ?>_<?php echo esc_attr( $term_data->slug ) . '_' . esc_attr( $num ) ?>"><i><?php echo esc_html( $term_data->name );?><?php echo esc_attr( $product_attribute );?></i></label>
                        </span>
                        <?php
                    }
                }
                ?>
            </div>
        </div>
    </div>
    <?php
} else if ( $taxonomy_types[$name] == 'select' ) {
    ?>
    <div class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ) ?>"><?php echo esc_html( $custom_label_final ); ?></div>
    <div class="et_pb_contact_field divi-filter-item" data-type="select" data-field_type="select" data-filtertype="select" data-filter-option="<?php echo esc_attr( $product_attribute );?>" data-filter-count="<?php echo esc_attr( $radio_show_count );?>" data-show-empty="<?php echo esc_attr( $radio_show_empty );?>" data-filter-name="<?php echo esc_attr( $product_attribute );?>">
        <select id="<?php echo esc_attr( $product_attribute ) . '_' . esc_attr( $num ); ?>" class="divi-acf et_pb_contact_select" data-field_type="select" data-filtertype="customtag" data-name="<?php echo esc_attr( $product_attribute ) ?>" name="<?php echo esc_attr( $product_attribute ) ?>">
            <option value="" <?php echo ( count($query_var_arr) == 1 &&  $query_var_arr[0] == '' )?'selected':'';?>><?php echo esc_html( $select_placeholder ) ?></option>
            <?php
            if ( !empty($terms) ) :
                foreach ( $terms as $term_data ) :
                    if ( in_array( $term_data->slug , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $term_data->slug, $include_option_array) ) ) {
                        continue;
                    }
                    ?>
                    <option id="<?php echo esc_attr( $term_data->term_id ) . '_' . esc_attr( $num ); ?>" value="<?php echo esc_attr( $term_data->slug ); ?>" <?php echo in_array( $term_data->slug, $query_var_arr )?'selected':'';?>><?php echo esc_html( $term_data->name ); ?></option>
                    <?php
                    endforeach;
                endif;
                ?>
        </select>
    </div>
    <?php
    if ($select2 == "on") {
        ob_start();
        ?>
        jQuery(document).ready(function ($) {
            $('#<?php echo esc_html($product_attribute) . '_' . esc_html($num); ?>').select2({
                width: '100%',
                dropdownParent: $('#<?php echo esc_html($product_attribute) . '_' . esc_html($num); ?>').parent()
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
} else {

}