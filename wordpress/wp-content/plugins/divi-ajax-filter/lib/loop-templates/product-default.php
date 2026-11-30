<?php

if ( ! defined( 'ABSPATH' ) ) exit;

$is_product = (class_exists('woocommerce') && (get_post_type() == "product" || get_post_type() == "product_variation"));

if ( ! $is_product ) {
    return;
}

// Prepare <li> attributes - common for all contexts
global $product, $post;
$current_post_id = get_the_ID();
$current_post_type = get_post_type( $current_post_id );

// Get product object
if ( ! isset( $product ) ) {
    $product = wc_get_product( $current_post_id );
}

// Prepare product classes
$class = 'daf-template-loop daf-product-template daf-product-template-default grid-item';

if ( $product && $product->get_type() == 'variation' ) {
    // get parent product id
    $main_product_id = $product->get_parent_id();
    $classes = wc_get_product_class( $class, $main_product_id);
} else {
    $classes = wc_get_product_class( $class, $current_post_id );
}

// Ensure $classes is an array
if ( ! is_array( $classes ) ) {
    $classes = array( $class );
}

// Output opening <li> tag - always output from template
echo '<li class="' . esc_attr( implode( ' ', $classes ) ) . '">';

?>
    <?php
    /**
     * Hook: woocommerce_shop_loop.
     *
     * @hooked WC_Structured_Data::generate_product_data() - 10
     */

    do_action('woocommerce_shop_loop');
    // wc_get_template_part('content', 'product');
    global $product;

    // Ensure visibility.
    if ( empty( $product ) || ! $product->is_visible() ) {
        echo '</li>';
        return;
    }

    ?>
      <div class="grid-item-cont">
        <div class="et_pb_image_container">
      <?php
        /**
         * Hook: woocommerce_before_shop_loop_item.
         *
         * @hooked woocommerce_template_loop_product_link_open - 10
         */
        do_action( 'woocommerce_before_shop_loop_item' );
    
        /**
         * Hook: woocommerce_before_shop_loop_item_title.
         *
         * @hooked woocommerce_show_product_loop_sale_flash - 10
         * @hooked woocommerce_template_loop_product_thumbnail - 10
         */
        if ( ! isset( $show_featured_image ) ) {
            $show_featured_image = 'on';
        }
        if ( $show_featured_image === 'on' ) {
            do_action( 'woocommerce_before_shop_loop_item_title' );
        }

        /**
         * Hook: woocommerce_after_shop_loop_item.
         *
         * @hooked woocommerce_template_loop_product_link_close - 5
         * @hooked woocommerce_template_loop_add_to_cart - 10
         */
        // do_action( 'woocommerce_after_shop_loop_item' );
        woocommerce_template_loop_product_link_close();
        echo '</div><div class="post-content_cont">';
        
        woocommerce_template_loop_product_link_open();
        
        /**
         * Hook: woocommerce_shop_loop_item_title.
         *
         * @hooked product_details_wrapper_start - 0
         * @hooked woocommerce_template_loop_product_title - 10
         */
        if ( ! isset( $show_title ) ) {
            $show_title = 'on';
        }
        // Conditionally remove the title hook if show_title is off
        if ( $show_title == 'off' ) {
            remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
        }
        
        // Always call the hook to ensure wrapper is always created
        do_action( 'woocommerce_shop_loop_item_title' );
        
        // Restore the title hook if it was removed (for next iteration)
        if ( $show_title == 'on' ) {
            add_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
        }
    
        /**
         * Hook: woocommerce_after_shop_loop_item_title.
         *
         * @hooked woocommerce_template_loop_rating - 5
         * @hooked woocommerce_template_loop_price - 10
         */
        do_action( 'woocommerce_after_shop_loop_item_title' );

        // if $fullwidth is not set, set it as ''
        if ( ! isset( $gridStyle ) ) {
            $gridStyle = '';
        }        

        if ( ! isset( $show_categories ) ) {
            $show_categories = 'off';
        }

        if ( ! isset( $show_categories_count ) ) {
            $show_categories_count = 'off';
        }

        // Tags support (mirror categories behavior)
        if ( ! isset( $show_tags ) ) {
            $show_tags = 'off';
        }

        /**
         * Display taxonomy terms for product (categories/tags).
         *
         * @param WC_Product $product
         * @param string $taxonomy
         * @param string $css_class
         * @param bool $show_count
         */
        if ( ! function_exists( 'daf_display_product_terms' ) ) {
            function daf_display_product_terms( $product, $taxonomy, $css_class, $show_count = false ) {
                // Always default to current product ID
                $term_product_id = $product->get_id();

                // If it's a variation, switch to parent
                if ( $product->get_type() === 'variation' ) {
                    $parent_id = $product->get_parent_id();
                    if ( $parent_id ) {
                        $term_product_id = $parent_id;
                    }
                }

                $terms = get_the_terms( $term_product_id, $taxonomy );

                if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                    $items = [];

                    foreach ( $terms as $term_obj ) {
                        $name = esc_html( $term_obj->name );

                        if ( $show_count && isset( $term_obj->count ) ) {
                            $name .= ' <span class="count">(' . intval( $term_obj->count ) . ')</span>';
                        }

                        $items[] = $name;
                    }

                    echo '<div class="' . esc_attr( $css_class ) . '">' . wp_kses_post( implode( ', ', $items ) ) . '</div>';
                }
            }
        }

        if ( $show_categories === 'on' ) {
            daf_display_product_terms( $product, 'product_cat', 'woocommerce-loop-category__title', $show_categories_count === 'on' );
        }

        if ( $show_tags === 'on' ) {
            daf_display_product_terms( $product, 'product_tag', 'woocommerce-loop-tags__title' );
        }

        if ( ! isset( $show_excerpt ) ) {
            $show_excerpt = 'off';
        }
        if ( $show_excerpt == 'on' ) {
            // Remove WooCommerce's default short description output to avoid duplicate
            remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_single_excerpt', 20 );
            // get the product excerpt
            $excerpt = $product->get_short_description();
            // echo the excerpt
            echo '<div class="product-short-description">' . wp_kses_post( $excerpt ) . '</div>';
        }
        woocommerce_template_loop_product_link_close();
        if ( ! isset( $show_add_to_cart ) ) {
            $show_add_to_cart = 'on';
        }

        if ( ! isset( $show_variations ) ) {
            $show_variations = 'off';
        }
        
        if ( ! isset( $read_more_text ) ) {
            $read_more_text = 'Read More';
        }
        daf_modify_product_add_to_cart_text( $read_more_text );
        
        // Remove the action that was added in ArchiveLoop to prevent duplicate add to cart
        remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 9 );
        remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
        
        if ( ! isset( $buttonIcon ) ) {
            $buttonIcon = '';
        }
        if ( ! isset( $buttonPlace ) ) {
            $buttonPlace = '';
        }
        if ( ! isset( $buttonBgVideo ) ) {
            $buttonBgVideo = '';
        }
        if ( ! isset( $button_fullwidth ) ) {
            $button_fullwidth = 'off';
        }
        
        if ( empty( $buttonIcon ) ) {
            if ( $show_add_to_cart == 'on' ) {
                if ( $button_fullwidth == 'on' ) {
                    add_filter( 'woocommerce_loop_add_to_cart_link', function( $link ) {
                        return str_replace( 'class="button', 'class="button et_pb_button_fullwidth', $link );
                    }, 10, 1 );
                }
                if ( $show_variations == 'on' ) {
                    woocommerce_template_single_add_to_cart();
                } else {
                    woocommerce_template_loop_add_to_cart();
                }
                if ( $button_fullwidth == 'on' ) {
                    remove_all_filters( 'woocommerce_loop_add_to_cart_link', 10 );
                }
            }
        } else {
            daf_cart_button( $buttonIcon, $buttonPlace, $buttonBgVideo, $show_add_to_cart, $show_variations, $button_fullwidth, $read_more_text );
        }
        
        // Remove short description from after shop loop item (in case any theme/plugin adds it)
        remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_single_excerpt', 8 );
        do_action( 'woocommerce_after_shop_loop_item' );
        ?>
        </div>
</li>
<?php
?>