<?php 

namespace DEAF\Modules\Thumbnail;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}


use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Layout\Components\Classnames;
use DEAF\Modules\ArchiveLoop\ScriptData;

class Renderer {
    public static function render_callback($attrs, $content, $block, $elements) {

        /*******************************************
        *
        * Start of rendering the module html output
        *
        *******************************************/

        /* Get all the variables we need */

        // $elements is an object, get the id
        $thumbnail = $elements->module_attrs["thumbnail"]["advanced"];

        $thuumbnailSize = $thumbnail["size"]["desktop"]["value"] ?? 'full';
        $linkImage = $thumbnail["linkImage"]["desktop"]["value"] ?? 'on';
        $newTab = $thumbnail["newTab"]["desktop"]["value"]  ?? 'off';
        $enablePlaceholder = $thumbnail["enablePlaceholder"]["desktop"]["value"]  ?? 'off';
        $placeholderImage = $thumbnail["placeholderImage"]["desktop"]["value"]  ?? '';
        $placeholder_alt = $thumbnail["placeholderAltText"]["desktop"]["value"]  ?? '';
        $placeholderTitleText = $thumbnail["placeholderTitleText"]["desktop"]["value"]  ?? '';
        $variationImageChange = $thumbnail["variationImageChange"]["desktop"]["value"]  ?? 'off';
        $enableTitleTag = $thumbnail["enableTitleTag"]["desktop"]["value"]  ?? 'on';
        $imageStyle = $thumbnail["imageStyle"]["desktop"]["value"]  ?? 'off';
        $flipImageACF = $thumbnail["flipImageACF"]["desktop"]["value"]  ?? 'off';

        /* End of getting variables */
        wp_reset_postdata(); // not sure if I need to have this or bug from Divi

        ob_start();

        $is_product = false;
        $image_src = "";

        global $de_loop_variable, $post, $de_categoryloop_term;

        if ( $post ) {
            $post_id = $post->ID;
        } else {
            $post_id = 0;
        }

        if ("on" == $newTab) {
            $newTab_dis = '_blank';
        } else {
            $newTab_dis = '';
        }

        if ( class_exists('woocommerce') ) {
            global $product;
            if ( $product && ( $product->get_id() == $post_id ) ) {
                $is_product = true;
            }
        }

        if ('on' == $linkImage) {
            if ($is_product) {
                global $product, $woocommerce;
                if (!is_a($product, 'WC_Product')) {
                    return;
                }
                $post_id = $product->get_id();
            }

            if (isset($de_loop_variable[$post_id]['permalink'])) {
                $url = $de_loop_variable[$post_id]['permalink'];
            } else {
                $url = $de_loop_variable[$post_id]['permalink'] = get_permalink($post_id);
            }

            
            if (isset($de_categoryloop_term)) {
                $url = get_term_link($de_categoryloop_term->term_id);
            }

            echo '<a href="' . esc_url($url) . '" target="'. esc_attr($newTab_dis) . '">';
        }
        
        $image_thumbnail = get_the_post_thumbnail($post_id);

        if ( $is_product && $image_thumbnail == '' ) {
            $parent_product_id = $product->get_parent_id();
            if ( $product->get_parent_id() != 0 ) {
                $image_thumbnail = get_the_post_thumbnail($parent_product_id);
            }
        }

        if ("flip_image" == $imageStyle || "flip_image_dmach" == $imageStyle) {

            if ($is_product) {

                if (isset($de_categoryloop_term)) {
                    $thumbnail_id = get_term_meta( $de_categoryloop_term->term_id, 'thumbnail_id', true );
                    $placeholder_alt = $de_categoryloop_term->name;
                    $image = wp_get_attachment_url( $thumbnail_id );
                    if ( !$image ) {
                        $image = wc_placeholder_img_src();
                      }
                    ?>
                    <img src="<?php echo esc_html($image); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" style="width: 100%;" class="featured-image">
                    <?php
                } else {
                    global $product;
                    $attachment_ids = $product->get_gallery_image_ids();
                    
                    $image_info  = "";
                    $image_src   = "";
                    $h           = "";
                    $w           = "";
                    $image_title = "";
                    $image_alt   = "";
                    
                    if (class_exists('ACF')) {
                        $acf_get = get_field_object($flipImageACF);
                        if ("" == $acf_get) {
                            if (!empty($attachment_ids)) {
                                $image_info          = wp_get_attachment_image_src($attachment_ids[0], $thuumbnailSize);
                                $attachment_first[1] = get_post_thumbnail_id($post_id);
                                $attachment          = wp_get_attachment_image_src($attachment_first[1], $thuumbnailSize);
                                $w                   = $attachment[1];
                                $h                   = $attachment[2];

                                if ("on" == $enableTitleTag) {
                                    $image_title = get_the_title($attachment_ids[0]);
                                } else {
                                    $image_title = "";
                                }
                                $image_alt = get_post_meta($attachment_ids[0], '_wp_attachment_image_alt', true);
                                $image_src = $image_info[0];
                            }
                        } else {
                            
                            if (is_array($acf_get)) {
                                $acf_type = $acf_get['type'];
                                $image    = null;
                                if (!empty($acf_get['parent']) && get_post_type($acf_get['parent']) != 'acf-field-group') {
                                    $parent_object     = get_post($acf_get['parent']);
                                    $parent_object_key = $parent_object->post_name;
                                    if (have_rows($parent_object_key, get_the_ID())) {
                                        while (have_rows($parent_object_key)):
                                            the_row();
                                            $image = get_sub_field($flipImageACF);
                                        endwhile;
                                    }
                                } else {
                                    $image = get_field($flipImageACF);
                                }

                                // if image is empty and woocommerce is active, try get the parent ID as this could be a variation
                                if ("" == $image && class_exists('woocommerce')) {
                                    global $product;

                                    if (isset($product) && $product->get_id() == $post_id) {
                                        $child_product_id = $product->get_id();
                                    }

                                    $variation = get_post($child_product_id);
                                    
                                    if ($variation && $variation->post_type == 'product_variation') {
                                        $parent_product_id = $variation->post_parent;
                                        if ($parent_product_id != 0) {
                                            $image = get_field($flipImageACF, $parent_product_id);
                                        }
                                    } else {
                                        $image = get_field($flipImageACF, $child_product_id);
                                    }
                                }

                                if ("image" == $acf_type) {
                                    $return_format = $acf_get['return_format'];
                                    if ("array" == $return_format) {
                                        $thumb      = wp_get_attachment_image_src($image['id'], $thuumbnailSize);
                                        $srcset     = wp_get_attachment_image_srcset($image['id'], $thuumbnailSize);
                                        $image_info = esc_url($thumb[0]);
                                        $alt        = esc_attr($image['alt']);
                                        $title      = esc_attr($image['caption']);
                                    } else if ("id" == $return_format) {
                                        $thumb      = wp_get_attachment_image_src($image, $thuumbnailSize);
                                        $srcset     = wp_get_attachment_image_srcset($image, $thuumbnailSize);
                                        $image_info = esc_url($thumb[0]);
                                        $alt        = "";
                                        $title      = "";
                                    } else if ("url" == $return_format) {
                                        $image_info = $image;
                                        $srcset     = "";
                                        $alt        = "";
                                        $title      = "";
                                    }

                                    if ("on" == $enableTitleTag) {
                                        $title = $title;
                                    } else {
                                        $title = "";
                                    }
                                }
                                $image_src = $image_info;
                            }
                        }
                    }
                    
                    if ("" == $image_src) {
                        if (!empty($attachment_ids)) {
                            $image_info          = wp_get_attachment_image_src($attachment_ids[0], $thuumbnailSize);
                            $attachment_first[1] = get_post_thumbnail_id($product->get_id());
                            $attachment          = wp_get_attachment_image_src($attachment_first[1], $thuumbnailSize);
                            $w                   = $attachment[1];
                            $h                   = $attachment[2];

                            if ("on" == $enableTitleTag) {
                                $image_title = get_the_title($attachment_ids[0]);
                            } else {
                                $image_title = "";
                            }
                            $image_alt = get_post_meta($attachment_ids[0], '_wp_attachment_image_alt', true);
                            $image_src = $image_info[0];
                        }
                    }

                    woocommerce_show_product_loop_sale_flash();
                    ?>
                    <div class="flip-image-cont">
                        <?php
                        if ("" !== $image_src && false !== $image_src) {
                            echo '<img class="secondary-image" src="' . esc_attr($image_src) . '" height="' . esc_attr($h) . '" width="' . esc_attr($w) . '" title="' . esc_attr($image_title) . '" alt="' . esc_attr($image_alt) . '">';
                        }
                        global $product;
                        $image_size = apply_filters('single_product_archive_thumbnail_size', $thuumbnailSize);
                        
                        if( $product->get_image($image_size,array(),false) ) {
                            echo $product ? wp_kses_post($product->get_image($image_size,array(),false)) : '';
                        } else { ?>
                            <img src="<?php echo esc_html($placeholderImage); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" title="<?php echo esc_attr($placeholderTitleText); ?>" style="width: 100%;" class="featured-image">
                        <?php }
                        
                        ?>
                        </div>
                        <?php
                    }
                
            } else if (class_exists('ACF')) {

              $acf_get = get_field_object($flipImageACF);

                if (is_array($acf_get)) {

                  $acf_type = $acf_get['type'];
                  $image    = null;
                  if (!empty($acf_get['parent']) && get_post_type($acf_get['parent']) != 'acf-field-group') {
                      $parent_object     = get_post($acf_get['parent']);
                      $parent_object_key = $parent_object->post_name;
                      if (have_rows($parent_object_key, get_the_ID())) {
                          while (have_rows($parent_object_key)):
                              the_row();
                              $image = get_sub_field($flipImageACF);
                          endwhile;
                      }
                  } else {
                      $image = get_field($flipImageACF);
                  }

                    if ("image" == $acf_type) {
                      $return_format = $acf_get['return_format'];
                      if ("array" == $return_format) {
                          $thumb      = wp_get_attachment_image_src($image['id'], $thuumbnailSize);
                          $srcset     = wp_get_attachment_image_srcset($image['id'], $thuumbnailSize);
                          $image_info = esc_url($thumb[0]);
                          $alt        = esc_attr($image['alt']);
                          $title      = esc_attr($image['caption']);
                      } else if ("id" == $return_format) {
                          $thumb      = wp_get_attachment_image_src($image, $thuumbnailSize);
                          $srcset     = wp_get_attachment_image_srcset($image, $thuumbnailSize);
                          $image_info = esc_url($thumb[0]);
                          $alt        = "";
                          $title      = "";
                      } else if ("url" == $return_format) {
                          $image_info = $image;
                          $srcset     = "";
                          $alt        = "";
                          $title      = "";
                      }

                         if ("on" == $enableTitleTag) {
                           $title = $title;
                        } else {
                             $title = "";
                         }
                        ?>
                        <?php if( !empty($image_info) ) { ?> 
                        <img class="secondary-image" src="<?php echo esc_attr($image_info); ?>" alt="<?php echo esc_attr($alt); ?>" title="<?php echo esc_attr($title); ?>" srcset="<?php echo esc_attr($srcset); ?>" />
                        <?php } ?>
                        <?php
                        if ("" == $image_thumbnail && "on" == $enablePlaceholder) {
                          ?>
                          <img src="<?php echo esc_html($placeholderImage); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" title="<?php echo esc_attr($placeholderTitleText); ?>" style="width: 100%;" class="featured-image">
                          <?php
                        } else {
                    
                            if ($thuumbnailSize == 'et-pb-portfolio-image') {
                                $width = 400;
                                $width = (int) apply_filters( 'et_pb_portfolio_image_width', $width );
                                $height = 284;
                                $height = (int) apply_filters( 'et_pb_portfolio_image_height', $height );
                                $thuumbnailSize = array($width, $height);
                            }

                            echo get_the_post_thumbnail($post_id, $thuumbnailSize, array(
                                'class' => 'featured-image'
                            ));
                        }
                    } else {
                        if ("" == $image_thumbnail && "on" == $enablePlaceholder) {
                            ?>
                            <img src="<?php echo esc_html($placeholderImage); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" title="<?php echo esc_attr($placeholderTitleText); ?>" style="width: 100%;" class="featured-image">
                            <?php
                        } else {
                            
                    
                    if ($thuumbnailSize == 'et-pb-portfolio-image') {
                        $width = 400;
                        $width = (int) apply_filters( 'et_pb_portfolio_image_width', $width );
                        $height = 284;
                        $height = (int) apply_filters( 'et_pb_portfolio_image_height', $height );
                        $thuumbnailSize = array($width, $height);
                    }

                            echo get_the_post_thumbnail($post_id, $thuumbnailSize, array(
                                'class' => 'featured-image'
                            ));
                        }
                    }
                }
            }

        } else if ("no_overlay" == $imageStyle) {
            
            if ($is_product) {
                
                if (isset($de_categoryloop_term)) {
                    $thumbnail_id = get_term_meta( $de_categoryloop_term->term_id, 'thumbnail_id', true );
                    $placeholder_alt = $de_categoryloop_term->name;
                    $image = wp_get_attachment_url( $thumbnail_id );
                    if ( !$image ) {
                        $image = wc_placeholder_img_src();
                      }
                    ?>
                    <img src="<?php echo esc_html($image); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" style="width: 100%;" class="featured-image">
                    <?php
                } else {
                    woocommerce_show_product_loop_sale_flash();
                    global $product;
                    $image_size = apply_filters('single_product_archive_thumbnail_size', $thuumbnailSize);
                    if( $product->get_image($image_size,array(),false) ) {
                            echo $product ? wp_kses_post($product->get_image($image_size,array(),false)) : '';
                    } else { ?>
                        <img src="<?php echo esc_html($placeholderImage); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" title="<?php echo esc_attr($placeholderTitleText); ?>" style="width: 100%;" class="featured-image">
                    <?php }
                }
            } else {
                if ("on" == $enableTitleTag) {
                    $title = get_the_title(get_post_thumbnail_id());
                } else {
                    $title = "";
                }
                
                $alt = get_post_meta(get_post_thumbnail_id(), '_wp_attachment_image_alt', true);
                if ("" == $image_thumbnail && "on" == $enablePlaceholder) {
                    ?>
                    <img src="<?php echo esc_html($placeholderImage); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" title="<?php echo esc_attr($placeholderTitleText); ?>" style="width: 100%;" class="featured-image">
                    <?php
                } else {
                    
                    
                    if ($thuumbnailSize == 'et-pb-portfolio-image') {
                        $width = 400;
                        $width = (int) apply_filters( 'et_pb_portfolio_image_width', $width );
                        $height = 284;
                        $height = (int) apply_filters( 'et_pb_portfolio_image_height', $height );
                        $thuumbnailSize = array($width, $height);
                    }
                    
                    echo get_the_post_thumbnail(get_the_id(), $thuumbnailSize, array(
                        'title' => $title,
                        'alt'   => $alt,
                        'class' => 'featured-image'
                    ));
                }

            }

        } else {
            
            if (class_exists('woocommerce') && $is_product ) {

                if (isset($de_categoryloop_term)) {
                    $thumbnail_id = get_term_meta( $de_categoryloop_term->term_id, 'thumbnail_id', true );
                    $placeholder_alt = $de_categoryloop_term->name;
                    $image = wp_get_attachment_url( $thumbnail_id );
                    if ( !$image ) {
                        $image = $placeholderImage;
                      }
                    ?>
                    <span class="et_shop_image">
                        <img src="<?php echo esc_html($image); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>"  class="featured-image">
                        <span class="et_overlay"></span>
                    </span>
                    <?php
                } else {
                    echo '<span class="et_shop_image">';
                    $image_size = apply_filters('single_product_archive_thumbnail_size', $thuumbnailSize);
                    if( $product->get_image($image_size,array(),false) ) {
                            echo $product ? wp_kses_post($product->get_image($image_size,array(),false)) : '';
                        } else { ?>
                            <img src="<?php echo esc_html($placeholderImage); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" title="<?php echo esc_attr($placeholderTitleText); ?>" style="width: 100%;" class="featured-image">
                        <?php }
                    echo '<span class="et_overlay"></span>';
                    echo '</span>';
                    //do_action('woocommerce_before_shop_loop_item_title');
                }
            } else {
            ?>
            <span class="et_shop_image">
                <?php
                if ("on" == $enableTitleTag) {
                    $title = get_the_title(get_post_thumbnail_id());
                } else {
                    $title = "";
                }
                
                $alt = get_post_meta(get_post_thumbnail_id(), '_wp_attachment_image_alt', true);
                
                
                if (get_the_post_thumbnail(get_the_id()) == "" && "on" == $enablePlaceholder) {
                    ?>
                    <img src="<?php echo esc_html($placeholderImage); ?>" alt="<?php echo esc_attr($placeholder_alt); ?>" title="<?php echo esc_attr($placeholderTitleText); ?>" class="featured-image">
                    <?php
                } else {
                    if ($thuumbnailSize == 'et-pb-portfolio-image') {
                        $width = 400;
                        $width = (int) apply_filters( 'et_pb_portfolio_image_width', $width );
                        $height = 284;
                        $height = (int) apply_filters( 'et_pb_portfolio_image_height', $height );
                        $thuumbnailSize = array($width, $height);
                    }

                    echo get_the_post_thumbnail(get_the_id(), $thuumbnailSize, array(
                        'title' => $title,
                        'alt'   => $alt,
                        'class' => 'featured-image'
                    ));
                }
                ?>
                <span class="et_overlay"></span>
            </span>
            <?php
            }
        }
        
        if ('on' == $linkImage) {
            echo '</a>';
        }
        

        $data = ob_get_clean();


        /*******************************************
        *
        * End of rendering the module html output
        *
        *******************************************/

        
        $module_inner = HTMLUtility::render(
            [
                'tag'               => 'div',
                'attributes'        => [
                    'class' => 'et_pb_module_inner',  // Append class names to the element
                ],
                'childrenSanitizer' => 'et_core_esc_previously',
                'children'          => $data,
            ]
        );

        $module_elements = $elements->style_components(
            [
                'attrName' => 'module',
            ]
        );

        $module_container_children = $module_elements . $module_inner;

        return Module::render(
            [
                // FE only.
                'orderIndex'          => $block->parsed_block['orderIndex'],
                'storeInstance'       => $block->parsed_block['storeInstance'],

                // VB equivalent.
                'attrs'               => $attrs,
                'elements'            => $elements,
                'id'                  => $block->parsed_block['id'],
                'moduleClassName'     => 'et_pb_df_thumbnail',
                'name'                => $block->block_type->name,
                'classnamesFunction'  => [ Renderer::class, 'module_classnames' ],
                'moduleCategory'      => $block->block_type->category,
                'stylesComponent'     => [ Styles::class, 'module_styles' ],
                'scriptDataComponent' => [ ScriptData::class, 'module_script_data' ],
                'children'            => $module_container_children,
            ]
        );

    }
    
    public static function module_classnames($args) {
        
        $classnames_instance = $args['classnamesInstance'];
        $attrs = $args['attrs'];

        $variationImageChange = $attrs['thumbnail']['advanced']['variationImageChange']['desktop']['value'] ?? 'off';
        $imageStyle = $attrs['thumbnail']['advanced']['imageStyle']['desktop']['value'] ?? 'default';

        $centerMobile = $attrs['thumbnail']['advanced']['centerMobile']['desktop']['value'] ?? 'on';

        if ($imageStyle === 'flip_image' || $imageStyle === 'flip_image_dmach') {
            $classnames_instance->add('flip-image-thumbnail');
        }
        if ($imageStyle === 'default') {
            $classnames_instance->add('et_pb_has_overlay');
        }

        if ($variationImageChange === 'on') {
            $classnames_instance->add('change_on_variation');
        }

        if ($centerMobile === 'on') {
            $classnames_instance->add('et_always_center_on_mobile');
        }

    }
}
