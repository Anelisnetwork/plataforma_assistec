<?php 

namespace DEAF\Modules\PostTitle;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}


use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\Module\Module;
use DEAF\Modules\ArchiveLoop\ScriptData;

class Renderer {
    public static function render_callback($attrs, $content, $block, $elements) {

        /*******************************************
        *
        * Start of rendering the module html output
        *
        *******************************************/
        wp_reset_postdata(); // not sure if I need to have this or bug from Divi

        global $de_loop_variable, $post;

        if ( $post ) {
            $post_id = $post->ID;
        } else {
            $post_id = 0;
        }   

        /* Get all the variables we need */

        $title = '';

        // $elements is an object, get the id
        $titleSetting = $elements->module_attrs["title"]["advanced"];

        $title_tag = $titleSetting["tag"]["desktop"]["value"] ?? 'h1';
        $titleFrom = $titleSetting["titleFrom"]["desktop"]["value"] ?? 'post';
        $linkPost = $titleSetting["linkPost"]["desktop"]["value"] ?? 'off';
        $new_tab = $titleSetting["newTab"]["desktop"]["value"] ?? 'off';
        
        if ("on" == $new_tab) {
            $new_tab_dis = '_blank';
        } else {
            $new_tab_dis = '';
        }

        /* End of getting variables */

        ob_start();

        if (class_exists('woocommerce') && get_post_type() == "product") {
            $class_name = "product_title";
        } else if (defined('DE_DMACH_VERSION')) {
            $class_name = "dmach-post-title";
        } else {
            $class_name = "df-post-title";
        }
        
        $title = '';
        if ($titleFrom == 'post') {
            // Only use post title cache when getting title from post
            if (isset($de_loop_variable[$post_id]['title'])) {
                $title = $de_loop_variable[$post_id]['title'];
            } else {
                if (class_exists('woocommerce')) {
                    global $product;
        
                    // Get the current product object
                    if (!$product || $product->get_id() !== $post_id) {
                        $product = wc_get_product($post_id);
                    }
        
                    // If the product is a variation, append the variation attributes to the title
                    if ($product && $product->is_type('variation')) {
                        $parent_product = wc_get_product($product->get_parent_id());
                        $title = $parent_product->get_name();
        
                        // Get variation attributes and display the name instead of the slug
                        $variation_attributes = $product->get_attributes();
                        if (!empty($variation_attributes)) {
                            $variation_details = [];
                            foreach ($variation_attributes as $attribute_name => $attribute_value_slug) {
                                // Use the taxonomy to get the full name of the attribute value
                                $attribute_taxonomy = str_replace('attribute_', '', $attribute_name);
        
                                if (taxonomy_exists($attribute_taxonomy)) {
                                    // Get the term name from the slug
                                    $term = get_term_by('slug', $attribute_value_slug, $attribute_taxonomy);
                                    if ($term) {
                                        $variation_details[] = $term->name;
                                    }
                                } else {
                                    // For custom attributes (not taxonomy-based), just use the raw value
                                    $variation_details[] = $attribute_value_slug;
                                }
                            }
                            // Append attributes to title, separated by a dash
                            $title .= ' - ' . implode(', ', $variation_details);
                        }
                    } else {
                        // For regular products, use the standard title
                        $title = get_the_title($post_id);
                    }
        
                    $de_loop_variable[$post_id]['title'] = $title;
                } else {
                    $title = $de_loop_variable[$post_id]['title'] = get_the_title();
                }
            }
        } else {
            // Taxonomy title - do not use post title cache
            global $de_categoryloop_term;
            if (isset($de_categoryloop_term)) {
                $title = $de_categoryloop_term->name;
                $url = get_term_link($de_categoryloop_term->term_id, $de_categoryloop_term->taxonomy);
            } else {
                $term = get_queried_object();
                if ( ! is_wp_error( $term ) && isset( $term ) && ! empty( $term->name ) ) {
                    $title = $term->name;
                } else {
                    $title = ''; // or provide fallback text
                }
                if ( ! is_wp_error( $term ) && isset( $term ) ) {
                    $url = get_term_link($term->term_id, $term->taxonomy);
                }
            }
        }

        if ('on' == $linkPost) {
            if (class_exists('woocommerce') && get_post_type() == "product") {
                global $product, $woocommerce;
                if (!is_a($product, 'WC_Product')) {
                    return;
                }
                $post_id = $product->get_id();
            }

            if ($titleFrom == 'post') {
                if (isset($de_loop_variable[$post_id]['permalink'])) {
                    $url = $de_loop_variable[$post_id]['permalink'];
                } else {
                    $url = $de_loop_variable[$post_id]['permalink'] = get_permalink($post_id);
                }
            }
            
            if ( isset($url) && !empty($url) ) {
            echo '<a href="' . esc_url($url) . '" target="'. esc_attr($new_tab_dis) . '">';
            }
        }
                    
        // if title is empty, get the title from the post
        if (empty($title)) {
            $title = get_the_title();
        }

        echo '<' . esc_attr($title_tag) . ' itemprop="name" class="entry-title de_title_module ' . esc_attr($class_name) . '">';
        echo wp_kses_post($title);
        echo '</' . esc_attr($title_tag) . '>';

        if ('on' == $linkPost) {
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
                    'class' => 'et_pb_module_inner',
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
                'moduleClassName'     => 'et_pb_df_title',
                'name'                => $block->block_type->name,
                'classnamesFunction'  => [ Registration::class, 'module_classnames' ],
                'moduleCategory'      => $block->block_type->category,
                'stylesComponent'     => [ Styles::class, 'module_styles' ],
                'scriptDataComponent' => [ ScriptData::class, 'module_script_data' ],
                'children'            => $module_container_children,
            ]
        );

    }
}
