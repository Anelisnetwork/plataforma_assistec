<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

if ( ! function_exists( 'post_loop_templates' ) ) {

function post_loop_templates(
    $loop_style,
    $loop_templates,
    $shortcodeName,
    $show_featured_image,
    $show_read_more,
    $read_more_text,
    $show_author,
    $show_date,
    $date_format,
    $show_categories,
    $show_categories_count,
    $show_tags,
    $show_content,
    $excerpt_length,
    $excerpt_more,
    $show_comments,
    $meta_separator,
    $loop_layout,
    $show_add_to_cart,
    $show_excerpt,
    $show_variations,
    $gridStyle,
    $contentVisibility,
    $loopTemplatesCustom,
    $post_type_choose,
    $buttonIcon = '',
    $buttonPlace = '',
    $buttonBgVideo = '',
    $show_title = 'on',
    $button_fullwidth = 'off',
    $card_border_width = '0px',
    $card_border_style = 'solid',
    $card_border_color = '#000000',
    $card_border_side = 'all',
    $card_border_radius_top_left = '0px',
    $card_border_radius_top_right = '0px',
    $card_border_radius_bottom_left = '0px',
    $card_border_radius_bottom_right = '0px',
    $card_box_shadow_type = 'none',
    $card_box_shadow_h = '0em',
    $card_box_shadow_v = '0em',
    $card_box_shadow_blur = '0.3em',
    $card_box_shadow_spread = '0',
    $card_box_shadow_color = '#000000',
    $card_box_shadow_position = 'outerShadow',
    $card_spacing_margin_top = '0',
    $card_spacing_margin_right = '0',
    $card_spacing_margin_bottom = '0',
    $card_spacing_margin_left = '0',
    $card_spacing_padding_top = '0',
    $card_spacing_padding_right = '0',
    $card_spacing_padding_bottom = '0',
    $card_spacing_padding_left = '0',
    $image_border_width = '0px',
    $image_border_style = 'solid',
    $image_border_color = '#000000',
    $image_border_side = 'all',
    $image_border_radius_top_left = '0px',
    $image_border_radius_top_right = '0px',
    $image_border_radius_bottom_left = '0px',
    $image_border_radius_bottom_right = '0px',
    $image_box_shadow_type = 'none',
    $image_box_shadow_h = '0em',
    $image_box_shadow_v = '0em',
    $image_box_shadow_blur = '0.3em',
    $image_box_shadow_spread = '0',
    $image_box_shadow_color = '#000000',
    $image_box_shadow_position = 'outerShadow',
    $image_spacing_margin_top = '0',
    $image_spacing_margin_right = '0',
    $image_spacing_margin_bottom = '0',
    $image_spacing_margin_left = '0',
    $image_spacing_padding_top = '0',
    $image_spacing_padding_right = '0',
    $image_spacing_padding_bottom = '0',
    $image_spacing_padding_left = '0',
    $featured_image_size = 'full',
    $excerpt_functionality = 'expand'
) {
    
    if ($loop_style == 'off') {

        $get_template = display_loop_layout($loop_layout, $post_type_choose); 

    } else if ($loop_style == 'on') {

        $get_template = display_loop_templates($loop_templates, $shortcodeName, $show_featured_image, $show_read_more, $read_more_text, $show_author, $show_date, $date_format, $show_categories, $show_categories_count, $show_tags, $show_content, $excerpt_length, $excerpt_more, $show_comments, $meta_separator, $show_add_to_cart, $show_excerpt, $show_variations, $gridStyle, $contentVisibility, $loopTemplatesCustom, $buttonIcon, $buttonPlace, $buttonBgVideo, $show_title, $button_fullwidth, $card_border_width, $card_border_style, $card_border_color, $card_border_side, $card_border_radius_top_left, $card_border_radius_top_right, $card_border_radius_bottom_left, $card_border_radius_bottom_right, $card_box_shadow_type, $card_box_shadow_h, $card_box_shadow_v, $card_box_shadow_blur, $card_box_shadow_spread, $card_box_shadow_color, $card_box_shadow_position, $card_spacing_margin_top, $card_spacing_margin_right, $card_spacing_margin_bottom, $card_spacing_margin_left, $card_spacing_padding_top, $card_spacing_padding_right, $card_spacing_padding_bottom, $card_spacing_padding_left, $image_border_width, $image_border_style, $image_border_color, $image_border_side, $image_border_radius_top_left, $image_border_radius_top_right, $image_border_radius_bottom_left, $image_border_radius_bottom_right, $image_box_shadow_type, $image_box_shadow_h, $image_box_shadow_v, $image_box_shadow_blur, $image_box_shadow_spread, $image_box_shadow_color, $image_box_shadow_position, $image_spacing_margin_top, $image_spacing_margin_right, $image_spacing_margin_bottom, $image_spacing_margin_left, $image_spacing_padding_top, $image_spacing_padding_right, $image_spacing_padding_bottom, $image_spacing_padding_left, $featured_image_size, $excerpt_functionality);

    } else if ($loop_style== 'shortcode') {
        
        $get_template = display_loop_shortcode($shortcodeName);
        
    }

    return $get_template;

}

}
