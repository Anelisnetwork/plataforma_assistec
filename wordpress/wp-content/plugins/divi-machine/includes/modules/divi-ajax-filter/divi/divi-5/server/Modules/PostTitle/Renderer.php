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
        // wp_reset_postdata() restores the main query's $post. That breaks Archive Loop custom
        // layouts (secondary WP_Query + Theme Builder): every item would show the same post.
        // Custom loop rendering sets $GLOBALS['daf_loop_post_id'] in daf_rest_render_divi_layout().
        if ( empty( $GLOBALS['daf_loop_post_id'] ) ) {
            wp_reset_postdata();
        }

        global $de_loop_variable, $post;

        if ( $post ) {
            $post_id = $post->ID;
        } else {
            $post_id = 0;
        }

        $block_id         = isset( $block->parsed_block['id'] ) ? (string) $block->parsed_block['id'] : '';
        $post_id_for_wpml = ( is_object( $post ) && ! empty( $post->ID ) ) ? (int) $post->ID : null;

        /* Get all the variables we need */

        // $elements is an object, get the id
        $titleSetting = $elements->module_attrs["title"]["advanced"];

        $title_tag = $titleSetting["tag"]["desktop"]["value"] ?? 'h1';
        $titleFrom = $titleSetting["titleFrom"]["desktop"]["value"] ?? 'post';
        $linkPost = $titleSetting["linkPost"]["desktop"]["value"] ?? 'off';
        $new_tab = $titleSetting["newTab"]["desktop"]["value"] ?? 'off';

        $custom_title_override = self::title_advanced_string( $titleSetting, 'customTitle' );
        if ( '' === $custom_title_override ) {
            $custom_title_override = self::title_advanced_string( $titleSetting, 'custom_title' );
        }
        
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
        // Dynamic titles from posts, products, or taxonomies follow WPML post/taxonomy translation — do not pass through String Translation here.
        if ( '' !== $custom_title_override ) {
            $title = self::wpml_string_post_title( $custom_title_override, $post_id_for_wpml, $block_id, 'title', 'customTitle' );
        } elseif ($titleFrom == 'post') {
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

        $prefix = self::title_advanced_string( $titleSetting, 'titlePrefix' );
        if ( '' === $prefix ) {
            $prefix = self::title_advanced_string( $titleSetting, 'prefix' );
        }
        $suffix = self::title_advanced_string( $titleSetting, 'titleSuffix' );
        if ( '' === $suffix ) {
            $suffix = self::title_advanced_string( $titleSetting, 'suffix' );
        }
        if ( '' !== $prefix ) {
            $title = self::wpml_string_post_title( $prefix, $post_id_for_wpml, $block_id, 'title', 'titlePrefix' ) . $title;
        }
        if ( '' !== $suffix ) {
            $title = $title . self::wpml_string_post_title( $suffix, $post_id_for_wpml, $block_id, 'title', 'titleSuffix' );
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

    /**
     * Register/translate a Post Title module settings string (not dynamic post/taxonomy titles).
     *
     * @param string        $value    Raw string from module attributes.
     * @param int|string|null $post_id Post ID for stable keys, or null when not on a singular post.
     * @param string        $block_id Divi block instance id (unique per module).
     * @param string        ...$path  Key segments, e.g. 'title', 'titlePrefix'.
     * @return string
     */
    private static function wpml_string_post_title( $value, $post_id, $block_id, ...$path ) {
        if ( ! is_string( $value ) || '' === trim( $value ) ) {
            return $value;
        }
        $post_for_name = ( null !== $post_id && '' !== $post_id && is_numeric( $post_id ) && (int) $post_id > 0 )
            ? (int) $post_id
            : null;
        $name          = \DE_DAF_WPML_String_Keys::name( 'PostTitle', $post_for_name, $block_id, ...$path );
        return de_daf_wpml_register_and_translate( 'Divi Machine - Post Title', $name, $value );
    }

    /**
     * Read a title.advanced desktop string value (optional fields such as custom title or prefix).
     *
     * @param array  $title_setting Title advanced attrs.
     * @param string $key           Attribute key.
     * @return string Trimmed string or empty.
     */
    private static function title_advanced_string( $title_setting, $key ) {
        if ( ! is_array( $title_setting ) || ! isset( $title_setting[ $key ]['desktop']['value'] ) ) {
            return '';
        }
        $v = $title_setting[ $key ]['desktop']['value'];
        if ( ! is_string( $v ) ) {
            return '';
        }
        return trim( $v );
    }
}
