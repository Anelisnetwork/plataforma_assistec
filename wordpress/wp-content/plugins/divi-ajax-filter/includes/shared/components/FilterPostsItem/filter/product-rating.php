<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if(isset($module_attrs)){
    $productAttributeSettings = $module_attrs["productAttributeFilter"]["advanced"];
}
$attribute_swatch = $productAttributeSettings["swatches"]["desktop"]["value"] ?? 'off';

$queryvar = get_query_var('product_rating') ? get_query_var('product_rating') : ( !empty( $_GET['product_rating'] ) ? sanitize_text_field( wp_unslash( $_GET['product_rating'] ) ) : '' );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended

if ($custom_label !== '' && $show_label =="on") {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = 'Product Rating';
}

do_action( 'wpml_register_single_string', 'divi-ajax-filter', 'Product Rating Filter Label', $custom_label_final );

$terms = array(0, 1, 2, 3, 4, 5);

if ( $attribute_swatch == 'on' ){
    if (!isset($restapi) || $restapi==false) {
    ?>
    <div class="et_pb_contact_field divi-swatch divi-swatch-full" data-type="radio" data-filtertype="radio">
        <fieldset class="et_pb_contact_field_options_wrapper">
            <legend class="et_pb_contact_field_options_title <?php echo esc_html( $label_css ) ?>"><?php echo esc_html( $custom_label_final ); ?></legend>
            <div class="et_pb_contact_field_options_list divi-filter-item divi-checkboxsingle <?php echo esc_attr($filter_limit_class); ?>" data-filter-count="<?php echo esc_attr( $radio_show_count );?>" data-show-empty="<?php echo esc_attr( $radio_show_empty );?>" data-filter-option="product_rating" data-filter-name="product_rating" data-limitsize="<?php echo esc_attr( $filter_limit_height ) ?>px" style="max-height:<?php echo esc_attr( $filter_limit_height ) ?>;">
                <span class="et_pb_contact_field_radio remove_filter">
                    <input type="<?php echo esc_attr( $radio_select ) ?>" id="product_rating_all_<?php echo esc_attr( $num );?>" class="divi-acf input" data-filtertype="divi-checkboxsingle" value="" name="product_rating" data-name="product_rating" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php checked( $queryvar, '' );?>>
                    <label class="radio-label" data-value="all" title="All" for="product_rating_all_<?php echo esc_attr( $num );?>"><i></i><?php echo esc_html__( 'Remove Filter', 'divi-ajax-filter' ); ?></label>
                </span>
                <?php
                if ( !empty( $terms ) ) {
                    foreach ($terms as $term_data) {
                        if ( in_array( $term_data , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $term_data, $include_option_array) ) ) {
                            continue;
                        }
                        ?>
                        <span class="et_pb_contact_field_radio">
                            <input type="<?php echo esc_attr( $radio_select ); ?>" id="product_rating_<?php echo esc_attr( $term_data . '_' . $num ); ?>" class="divi-acf input" data-filtertype="divi-checkboxsingle" value="<?php echo esc_attr( $term_data ); ?>" name="product_rating" data-name="product_rating" data-required_mark="required" data-field_type="radio" data-original_id="radio" <?php checked( $queryvar, $term_data ); ?>>
                            <label class="radio-label" data-value="<?php echo esc_attr( $term_data ); ?>" title="<?php echo esc_attr( $term_data ); ?>" for="product_rating_<?php echo esc_attr( $term_data . '_' . $num ); ?>">
                                <div class="star-rating" role="img">
                                    <span style="width:<?php echo esc_attr( 20 * $term_data ); ?>%"></span>
                                </div>
                                <span class="visually-hidden">product_rating</span>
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
}
} 
if($attribute_swatch == 'off' || (isset($restapi) || $restapi==true) ) {

        $select_options = array();

        // et_pb_contact_field
        $filter_option = 'product_rating'; // data-filter-option
        $placeholder_value = $select_placeholder; // data-placeholder-value
        $data_type = 'select'; // data-type
        // select
        $select_name = 'product_rating'; // name
        $filter_name = 'product_rating'; // data-filter-name
        $select_id = 'product_rating_' . $num; // id
        $filtertype = 'divi-checkboxsingle'; // data-filtertype
        $select_multiple = '';
        
        if ( !empty($terms) ) {
            foreach ($terms as $term_data) {
                if ( in_array( $term_data , $exclude_option_array ) || ( !empty( $include_option_array) && !in_array( $term_data, $include_option_array) ) ) {
                    continue;
                }

                /* translators: %d: Number of rating stars */
                $term_value = ($term_data == 0)?esc_html__('No Rating', 'divi-ajax-filter'):sprintf(esc_html__('%d Rating(s)', 'divi-ajax-filter'), $term_data);

                $select_options[] = array(
                    'id' => 'product_rating_' . $term_data . '_' . $num,
                    'data_parent' => '',
                    'value' => $term_data,
                    'selected' => $queryvar == $term_data ? 'selected' : '',
                    'prefix' => '',
                    'name' => $term_value
                );
            }
        }
        if (!isset($restapi) || $restapi==false) {
            require __DIR__ . '/../filter-type/select/index.php';
        } else {
            $data = array(
            "label"=>$custom_label_final,
            "value"=>$placeholder_value,
            "name"=>$select_name,
            "id"=>$select_id,
            "filtertype"=>$filtertype,
            "type"=>"rating",
            "options"=>$select_options,
            "catKey"=>$cat_key
            );
            wp_send_json($data);
            wp_die();
        }
    }
