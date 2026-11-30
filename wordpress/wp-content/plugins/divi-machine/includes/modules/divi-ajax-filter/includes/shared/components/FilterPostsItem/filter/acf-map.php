<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ($custom_label !== '') {
    $custom_label_final = $custom_label;
} else {
    $custom_label_final = 'Search By Address';
}

if(empty($acfMapName)){
  printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( "Error: Please select ACF Field for Map.", 'divi-machine' ) );
  return;
}

$acf_get = array();
$acf_type = '';
$acf_name = $acfMapName;

if( class_exists('ACF') ) {
    $acf_get = get_field_object($acfMapName);
    if ( !is_array( $acf_get ) ) {
        printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( "Error: Please select a valid ACF map field.", 'divi-machine' ) );
        return;
    }
    $acf_type = isset( $acf_get['type'] ) ? $acf_get['type'] : '';

    $acf_name = isset( $acf_get['name'] ) ? $acf_get['name'] : $acf_name;
    $parent_object = isset( $acf_get['parent'] ) ? get_post( $acf_get['parent'] ) : null;
    
    if ( $parent_object instanceof WP_Post && $parent_object->post_type == 'acf-field' ) {
        $acf_parent = get_field_object( $parent_object->post_name );
        if ( is_array( $acf_parent ) && isset( $acf_parent['type'] ) && $acf_parent['type'] == 'group' ) {
            $acf_name = $acf_parent['name'] . '_' . $acf_get['name'];
        }
    }
}

$address_value = get_query_var($acf_name) ? get_query_var($acf_name) : ( !empty( $_GET[$acf_name] )?  stripslashes(urldecode(sanitize_text_field(wp_unslash($_GET[$acf_name])))) : '' );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$radius_value = get_query_var('map_radius') ? get_query_var('map_radius') : ( !empty( $_GET['map_radius'] )?  sanitize_text_field(wp_unslash($_GET['map_radius'])) : '' );  // phpcs:ignore WordPress.Security.NonceVerification.Recommended

if ( $custom_label_final != '' ) {
    do_action( 'wpml_register_single_string', 'divi-machine', 'Map Address Label', $custom_label_final );
}
$radius_label = 'Radius in ' . strtoupper($acfMapRadiusUnit);
do_action( 'wpml_register_single_string', 'divi-machine', 'Range Label for Search by Address ', $radius_label );

//wp_dequeue_script('google-maps-api');
//add_filter( 'et_pb_enqueue_google_maps_script', '__return_false' );

wp_enqueue_script('dmach_js_googlemaps_script');
$num = 0;
if (!isset($restapi) || $restapi==false) {
?>
<div class="et_pb_contact_field" data-type="address" data-filtertype="input" style="padding-left: 0;">
    <span class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ) ?>"><?php echo esc_html( $custom_label_final ); ?></span>
    <div class="et_pb_contact_field_options_wrapper divi-filter-item <?php echo ($acfMapInline == 'on')?'divi-acf-map-inline':'';?>">
      <div class="et_pb_contact_field_p" data-type="input" data-filtertype="input" style="padding-left: 0; margin: 0;">
        <label for="map_address_<?php echo esc_attr( $num );?>">
        <input id="map_address_<?php echo esc_attr( $num );?>" class="divi-acf divi-acf-map" data-filtertype="address" type="text" name="<?php echo esc_attr( $acf_name );?>" data-name="<?php echo esc_attr( $acf_name );?>" placeholder="Search By Address..." value="<?php echo esc_attr( $address_value ) ?>" onFocus="geolocate(this)" style="<?php echo ( $acfMapInline == 'on' )?'':'width: 100%;'?>">
        <span class="visually-hidden"><?php echo esc_html( $custom_label_final ); ?></span>
        </label>
        <input id="map_address_lat_<?php echo esc_attr( $num );?>" type="hidden" name="map_address_lat" class="map_address_lat">
        <input id="map_address_lng_<?php echo esc_attr( $num );?>" type="hidden" name="map_address_lng" class="map_address_lng">
    <?php if ( $acfMapInline != 'on' ) { ?>
        </div>
        <div class="et_pb_contact_field_p" data-type="input" data-filtertype="input" style="padding-left: 0; margin: 0;">
        <span class="radius_label"><?php echo esc_html($radius_label);?></span>
    <?php } 
        if ( $acfMapDropdown == 'on' ) {

            $acf_map_radius_select_values = str_replace(' ', '', $acfMapDropdownValues);
            $radius_values = explode(',', $acf_map_radius_select_values);
            asort( $radius_values );

            if ( in_array( "0", $radius_values ) ) {
                unset( $radius_values[0] );
            }
            ?>
            <span class="divi-acf-map-inline-radius-wrapper" style="<?php echo ( $acfMapInline == 'on' )?'width: 30%;':'width:100%'?>">
                <label for="map_radius_<?php echo esc_html( $num );?>" class="visually-hidden"><?php echo esc_html( $acfMapRadiusPlaceholder ); ?></label>
              <select id="map_radius_<?php echo esc_attr( $num );?>" class="divi-acf et_pb_contact_select divi-acf-map-radius" data-radius-type="<?php echo esc_attr( $acfMapRadiusUnit );?>" data-filtertype="radius" data-default-value="<?php echo ($acfMapRadiusValue != '') ? esc_html($acfMapRadiusValue) : ''; ?>" name="map_radius" data-name="map_radius">
              <?php   
              if ( $acfMapRadiusPlaceholder != '' ){
                echo '<option value="">' . esc_attr( $acfMapRadiusPlaceholder ) . '</option>';
              }
              $ind = 0;
              foreach ($radius_values as $key => $radius) {
                $prev_value = "0";
                /*if ( $ind != 0 ) {
                  $prev_value = $radius_values[ $key - 1 ];
                }*/
                //echo '<option value="' . $prev_value . ';' . $radius . '">' . $prev_value . ' - ' . $radius . $acfMapRadiusUnit . '</option>';

                // if $acfMapRadiusPlaceholder is not empty and $radius = $acfMapRadiusPlaceholder make it selected
                if ( $acfMapRadiusValue != '' && $radius == $acfMapRadiusValue ) {
                  echo '<option value="' . esc_html( $radius ) . '" selected>' . esc_attr( $radius ) . esc_attr( $acfMapRadiusUnit ) . '</option>';
                } else {
                  echo '<option value="' . esc_html( $radius ) . '">' . esc_attr( $radius ) . esc_attr( $acfMapRadiusUnit ) . '</option>';
                }

                $ind++;
              }
              ?>
              </select>
            </span> 
        <?php 
          } else { ?>
            <label for="map_radius_<?php echo esc_html( $num );?>" class="visually-hidden"><?php echo esc_html( $acfMapRadiusPlaceholder ); ?></label>
            <input id="map_radius_<?php echo esc_html( $num );?>" class="divi-acf divi-acf-map-radius" data-radius-type="<?php echo esc_attr( $acfMapRadiusUnit );?>" data-filtertype="radius" data-searchdelay="<?php echo esc_attr($text_typing_timeout); ?>" type="number" name="map_radius" data-name="map_radius" placeholder="<?php echo esc_html( $acfMapRadiusPlaceholder ); ?>" value="<?php echo esc_attr( $acfMapRadiusValue ) ?>" style="width: 100%;">
    <?php } ?>
      </div>
    </div>
</div>
<?php } else {
    $data = array(
        "label"=>$custom_label_final,
        "acfType"=>$acf_type,
        "acfName"=>$acf_name,
        "radiusLabel"=>$radius_label,
        "type"=>"map",
        );
    wp_send_json($data); 
    wp_die();
}