<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ($is_number_input == "on") {
  $text_search_type = 'number';
} else {
  $text_search_type = 'text';
}

  if ($custom_label !== '' && $show_label == "on") {
      $custom_label_final = $custom_label;
  } else {
      if($show_label == "on"){
          $custom_label_final = 'Search';
      }else{
          $custom_label_final='';
      }
  }

  if (get_search_query() != ""  && $show_label =="on") {
      $search_value = get_search_query();
  } else if ( !empty( $wp_query->query_vars['s']) ){
      $search_value = $wp_query->query_vars['s'];
  } else if ( isset($_GET['filter']) && sanitize_text_field(wp_unslash($_GET['filter'])) == 'true' && isset( $_GET['s'] ) && sanitize_text_field(wp_unslash($_GET['s'])) != '' ){  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      $search_value = sanitize_text_field(wp_unslash($_GET['s'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
  } else {
      $search_value = '';
  }
  $typing_delay = str_replace('px', '', $typing_delay);

  if ( $custom_label_final != '' ) {
      do_action( 'wpml_register_single_string', 'divi-ajax-filter', 'Search Filter Label', $custom_label_final );
  }
  if (!isset($restapi) || $restapi==false) {
  ?>
  <div class="et_pb_contact">
    <fieldset>
        <legend class="et_pb_contact_field_options_title">
            <label for="s_<?php echo esc_attr( $num );?>"><?php echo esc_html( $custom_label_final ); ?></label>
        </legend>
        <div class="et_pb_contact_field divi-filter-item" data-type="input" data-filtertype="input" style="padding-left: 0; display: flex;">
            <input id="s_<?php echo esc_attr( $num );?>" class="divi-acf" data-filter-option="<?php echo "s";?>" data-filtertype="textsearch" data-searchdelay="<?php echo esc_attr($typing_delay); ?>" type="<?php echo esc_attr($text_search_type); ?>" name="s" data-name="s" placeholder="<?php echo esc_html( $search_placeholder ); ?>" value="<?php echo esc_attr( $search_value ) ?>" style="width: 100%;">
        </div>
    </fieldset>
</div>
<?php
} else {
        $data = array(
            "label"=>$custom_label_final,
            "value"=>$placeholder_value,
            "name"=>$select_name,
            "id"=>$select_id,
            "filtertype"=>$filtertype,
            "type"=>'search',
            );
        wp_send_json($data); 
        wp_die();
    }
  ?>