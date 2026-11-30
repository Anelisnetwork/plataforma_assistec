<?php

// if accessed directly exit
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* for reference, js code for ajax 
  // load more gallery 
jQuery(document).ready(function ($) {
    $(document.body).on('click', '.et_pb_de_mach_load_more_button_link', function () {

        var $this = $(this);
        var $et_pb_gallery_grid = $this.closest('.et_pb_gallery_grid');
        var data_grid_image_ids = $et_pb_gallery_grid.attr('data-grid-image-ids');
        var data_load_more_num = $et_pb_gallery_grid.attr('data-load-more-num');

        var data = {
            'action': 'divi_filter_load_more_gallery_ajax_handler',
            'data_grid_image_ids': data_grid_image_ids,
            'data_load_more_num': data_load_more_num
        };

        $.ajax({
            url: filter_ajax_object.ajax_url, // AJAX handler
            data: data,
            type: 'POST',
            dataType: 'JSON',
            beforeSend: function () {
                $this.addClass('loading');
            },
            success: function (data) {
                $this.removeClass('loading');
                $et_pb_gallery_grid.find('.et_pb_gallery_image').last().after(data['content']);
                $et_pb_gallery_grid.attr('data-load-more-num', data['data_load_more_num']);
                if (data['data_load_more_num'] == 0) {
                    $this.hide();
                }
            }
        });

    });
});
*/

// divi_filter_load_more_gallery_ajax_handler
function divi_filter_load_more_gallery_ajax_handler() {

    $data_grid_image_ids = isset($_POST['data_grid_image_ids']) ? $_POST['data_grid_image_ids'] : '';
    $data_load_more_num = isset($_POST['data_load_more_num']) ? (int) $_POST['data_load_more_num'] : 0;
    $enable_lightbox = isset($_POST['enable_lightbox']) ? $_POST['enable_lightbox'] : '';
    $show_title_and_caption = isset($_POST['show_title_and_caption']) ? $_POST['show_title_and_caption'] : '';

    error_log("show_title_and_caption: " . $show_title_and_caption);

    //284,285,285,287,288,358,357,356,354,353
    $data_grid_image_ids = explode(',', $data_grid_image_ids);

    // the ones to display
    $data_grid_image_ids_display = array_slice($data_grid_image_ids, 0, $data_load_more_num);
    
    // the ones left
    $data_grid_image_ids = array_slice($data_grid_image_ids, $data_load_more_num);

    $data_load_more_num = count($data_grid_image_ids);
 
    $data_grid_image_ids = implode(',', $data_grid_image_ids);
    $data_grid_image_ids_display = implode(',', $data_grid_image_ids_display);

    // make array of data_grid_image_ids_display
    $data_grid_image_ids_display_array = explode(',', $data_grid_image_ids_display);

    $gallery_image_urls = array();

    ob_start();

    // for each data_grid_image_ids_display_array
    foreach ($data_grid_image_ids_display_array as $image) {
        // get image obj from the id
        $image_obj = wp_get_attachment_image_src($image, 'full');

        if(isset($image_obj) && !empty($image_obj)) {
            // get image alt from the id
            $image_alt = get_post_meta($image, '_wp_attachment_image_alt', true);
            // get image title from the id
            $image_title = get_the_title($image);
            // get image caption from the id
            $image_caption = get_the_excerpt($image);
            // get image srcset from the id
            $image_srcset = wp_get_attachment_image_srcset($image, 'full');


            ?>
            <div class="grid-item dmach-grid-item et_pb_de_mach_gallery_item et_pb_gallery_item et_pb_grid_item et_pb_bg_layout_light" style="position: relative;display: block;">
                <div class="grid-item-cont et_pb_gallery_image">
                    <?php if ($enable_lightbox == 'on') { ?>
                    <a href="<?php echo isset($image_obj[0]) ? $image_obj[0] : ''; ?>" title="<?php echo $image_title ?>">
                    <?php } ?>
                            <img class="de_mach_gallery_image" src="<?php echo isset($image_obj[0]) ? $image_obj[0] : ''; ?>" title="<?php echo esc_attr($image_title) ?>" alt="<?php echo esc_attr($image_alt) ?>" srcset="<?php echo $image_srcset;?>">
                            <span class="et_overlay"></span>

                    <?php if ($enable_lightbox == "on") { ?>
                    </a>
                    <?php } ?>
                </div>
                    <?php if ($show_title_and_caption == "on") { ?>
                    <h3 class="et_pb_gallery_title"><?php echo esc_html($image_title) ?></h3>
                    <p class="et_pb_gallery_caption"><?php echo esc_html($image_caption) ?></p>
                    <?php } ?>
            </div>
            <?php 

            // add urls to array
            $gallery_image_urls[] = $image_obj[0];
        }
    }

    $content = ob_get_clean();



    echo json_encode(array(
        'ids' => $data_grid_image_ids,
        'data_load_more_num' => $data_load_more_num,
        'data_grid_image_ids_display' => $data_grid_image_ids_display,
        'content' => $content,
        'gallery_image_urls' => $gallery_image_urls
    ));

    die();

}

add_action('wp_ajax_divi_filter_load_more_gallery_ajax_handler', 'divi_filter_load_more_gallery_ajax_handler');
add_action('wp_ajax_nopriv_divi_filter_load_more_gallery_ajax_handler', 'divi_filter_load_more_gallery_ajax_handler');
