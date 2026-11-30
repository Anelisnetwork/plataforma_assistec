<?php
/**
 * The Template for displaying Block Extended Layout
 *
 * This template can be overridden by copying it to yourtheme/divi-blog-extras/layouts/block_extended.php.
 *
 * HOWEVER, on occasion Divi-Blog-Extras will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen.
 *
 * @author      Elicus Technologies <hello@elicus.com>
 * @link        https://www.elicus.com/
 * @copyright   2026 Elicus Technologies Private Limited
 * @version     3.0.0
 */

namespace Elicus\Modules\BlogExtras\BlogExtrasTraits;

use ET\Builder\Framework\Utility\HTMLUtility;

$post_object  = get_post( $post_id );
$post_content = el_blog_strip_shortcodes( $post_object->post_content, true );

if ( isset( $is_search ) && $is_search ) {
    // phpcs:ignore WordPress,Variables,GlobalVariables,OverrideProhibited.
    $post_type = get_post_type( $post_object );
}

$target = ( 'on' === $post_link_target ) ? '_blank' : '_self';

// Post Categories
$categories = '';
if ( 'on' === $show_categories ) {
    $object_taxonomies = get_object_taxonomies( esc_html( $post_type ), 'objects' );
    $post_term_list   = '';
    if ( ! empty( $object_taxonomies ) ) {
        $filtered_taxonomies = json_decode( ELICUS_BLOG_FILTERED_TAXONOMIES );
        $filtered_taxonomies[] = 'post_tag';
        $terms_array = [];
        foreach ( $object_taxonomies as $taxonomy_key => $taxonomy_obj ) {
            if ( ! in_array( $taxonomy_key, $filtered_taxonomies, true ) ) {
                $post_terms = get_the_terms( $post_id, $taxonomy_key );
                if ( $post_terms && ! is_wp_error( $post_terms ) ) {
                    foreach ( $post_terms as $post_term ) {
                        $href = get_term_link( intval( $post_term->term_id ), $taxonomy_key );
                        $term_class = 'el_' . esc_attr( $taxonomy_key ) . '_term el_term_' . esc_attr( $post_term->slug );
                        $attributes = [
                            'href'    => esc_url( $href ),
                            'target'  => $target,
                            'class'   => $term_class,
                            'rel'     => 'category term tag',
                        ];
                        if ( 'on' === $category_color_from_terms ) {
                            $color        = get_term_meta( $post_term->term_id, 'el_term_color', true );
                            $color_hover  = get_term_meta( $post_term->term_id, 'el_term_hover_color', true );
                            $bgcolor      = get_term_meta( $post_term->term_id, 'el_term_bgcolor', true );
                            $bgcolor_hover = get_term_meta( $post_term->term_id, 'el_term_hover_bgcolor', true );
                            $attributes['data-color']        = esc_attr( $color );
                            $attributes['data-color-hover']  = esc_attr( $color_hover );
                            $attributes['data-bgcolor']      = esc_attr( $bgcolor );
                            $attributes['data-bgcolor-hover'] = esc_attr( $bgcolor_hover );
                            $style = '';
                            if ( $color ) $style .= 'color:' . $color . ' !important;';
                            if ( $bgcolor ) $style .= 'background-color:' . $bgcolor . ' !important; border-color:' . $bgcolor . ' !important;';
                            if ( $style ) $attributes['style'] = $style;
                        }
                        $terms_array[] = HTMLUtility::render([
                            'tag'        => 'a',
                            'attributes' => $attributes,
                            'children'   => $post_term->name,
                            'childrenSanitizer' => 'esc_html'
                        ]);
                    }
                }
            }
        }
        if ( ! empty( $terms_array ) ) {
            $post_term_list = implode( ', ', $terms_array );
        }
    }
    if ( ! empty( $post_term_list ) ) {
        $categories = HTMLUtility::render([
            'tag'      => 'div',
            'attributes' => [ 'class' => 'post-categories' ],
            'children' => et_core_esc_previously( $post_term_list ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]);
    }
}

// Post Featured Image
$featured = '';
if ( '' !== $thumb && 'on' === $show_featured_image ) {
    $back_thumb = el_get_post_thumbnail( $post_id, esc_html( $featured_image_size ), 'et_pb_post_main_image', false, true );
    $image_link = HTMLUtility::render([
        'tag'      => 'a',
        'attributes' => [
            'href'   => esc_url( get_the_permalink( $post_id ) ),
            'target' => $target,
            'class'  => 'entry-featured-image-url',
        ],
        'children' => et_core_esc_previously( $thumb ) . ( 'on' === $enable_overlay ? et_core_esc_previously( $overlay_output ) : '' ),
        'childrenSanitizer' => 'et_core_esc_previously',
    ]);
    $media_container = HTMLUtility::render([
        'tag'      => 'div',
        'attributes' => [ 'class' => 'post-media-container' ],
        'children' => HTMLUtility::render([
            'tag'      => 'div',
            'attributes' => [ 'class' => 'post-media' ],
            'children' => et_core_esc_previously( $image_link ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]),
        'childrenSanitizer' => 'et_core_esc_previously'
    ]);
    $background_media = HTMLUtility::render([
        'tag'      => 'div',
        'attributes' => [ 'class' => 'post-media', 'style' => 'background-image: url(' . esc_url( $back_thumb ) . ')' ],
        'children' => HTMLUtility::render([
            'tag'      => 'a',
            'attributes' => [ 'href' => esc_url( get_the_permalink( $post_id ) ), 'target' => $target, 'class' => 'abs-url' ],
            'children' => esc_html( get_the_title( $post_id ) ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]) . ( 'on' === $enable_overlay ? et_core_esc_previously( $overlay_output ) : '' ),
        'childrenSanitizer' => 'et_core_esc_previously',
    ]);

    if ( 'top' === $image_position ) {
        $featured .= et_core_esc_previously( $media_container );
    } elseif ( 'alternate' === $image_position ) {
        $featured .= ( 0 === $counter % 2 ) ? et_core_esc_previously( $media_container ) : et_core_esc_previously( $background_media );
    } elseif ( 'background' === $image_position ) {
        $featured .= et_core_esc_previously( $background_media );
    }
}

// Post Content
$content = HTMLUtility::render([
    'tag'      => 'div',
    'attributes' => [ 'class' => 'post-content' ],
    'children' => et_core_esc_previously(
        HTMLUtility::render([
            'tag'      => 'a',
            'attributes' => [ 'href' => esc_url( get_the_permalink( $post_id ) ), 'target' => $target, 'class' => 'abs-url' ],
            'children' => esc_html( get_the_title( $post_id ) ),
            'childrenSanitizer' => 'et_core_esc_previously'
        ]) .
        HTMLUtility::render([
            'tag'      => $processed_header_level,
            'attributes' => [ 'class' => 'entry-title' ],
            'children' => HTMLUtility::render([
                'tag'      => 'a',
                'attributes' => [
                    'href'   => esc_url( get_the_permalink( $post_id ) ),
                    'target' => $target,
                ],
                'children' => wp_kses(
                    get_the_title( $post_id ),
                    [
                        'br'     => [ 'class' => true ],
                        'em'     => [ 'class' => true ],
                        'strong' => [ 'class' => true ],
                        'i'      => [ 'class' => true ],
                        'hr'     => [ 'class' => true ],
                        'ins'    => [ 'class' => true ],
                        'del'    => [ 'class' => true ],
                        'strike' => [ 'class' => true ],
                        'sub'    => [ 'class' => true ],
                        'sup'    => [ 'class' => true ],
                        'a'      => [ 'href' => true, 'rel' => true, 'name' => true, 'target' => true, 'class' => true ],
                        'span'   => [ 'class' => true ],
                        'p'      => [ 'class' => true ],
                        'img'    => [ 'alt' => true, 'align' => true, 'height' => true, 'loading' => true, 'src' => true, 'width' => true, 'class' => true ],
                    ]
                ),
                'childrenSanitizer' => 'et_core_esc_previously'
            ]),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]) .
        HTMLUtility::render([
            'tag'      => 'div',
            'attributes' => [ 'class' => 'post-data' ],
            'children' => et_core_esc_previously(
                ( 'on' === $show_content ) ?
                    ( et_pb_is_pagebuilder_used( $post_id ) ?
                        do_shortcode( $post_content ) :
                        wp_kses_post( el_blog_strip_shortcodes( apply_filters( 'the_content', $post_content ) ) )
                    ) :
                    ( ( has_excerpt( $post_object ) && 'on' === $use_manual_excerpt && 0 !== intval( $excerpt_length ) && '' !== trim( $post_object->post_excerpt ) ) ?
                        wpautop( el_blog_strip_shortcodes( get_the_excerpt( $post_id ) ) ) :
                        ( 0 !== intval( $excerpt_length ) ?
                            wpautop( strip_shortcodes( el_blog_truncate_post( $excerpt_length, false, $post_object, true ) ) ) :
                            ''
                        )
                    )
            ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]) .
        ( 'on' !== $show_content && 'on' === $show_read_more ?
            ( 'on' === $use_read_more_button ?
                HTMLUtility::render([
                    'tag'      => 'p',
                    'attributes' => [ 'class' => 'el-read-more-btn' ],
                    'children' => et_core_esc_previously( $read_more_button ),
                    'childrenSanitizer' => 'et_core_esc_previously',
                ]) :
                HTMLUtility::render([
                    'tag'      => 'p',
                    'attributes' => [ 'class' => 'el-read-more-link' ],
                    'children' => HTMLUtility::render([
                        'tag'      => 'a',
                        'attributes' => [
                            'href'   => esc_url( get_permalink( $post_id ) ),
                            'class'  => 'more-link',
                            'target' => esc_attr( $target ),
                        ],
                        'children' => esc_html( $read_more_text ),
                        'childrenSanitizer' => 'et_core_esc_previously'
                    ]),
                    'childrenSanitizer' => 'et_core_esc_previously'
                ])
            ) :
            ''
        )
    ),
    'childrenSanitizer' => 'et_core_esc_previously',
]);

// Post Meta
$meta = '';
if ( 'on' === $show_author || 'on' === $show_date || 'on' === $show_comments || 'on' === $show_read_time ) {
    $meta_items = '';
    if ( 'on' === $show_author ) {
        $meta_items .= HTMLUtility::render([
            'tag'      => 'span',
            'attributes' => [ 'class' => 'author vcard' ],
            'children' => et_core_esc_previously(
                sprintf(
                    '<span class="et-pb-icon">&#xe08a;</span>%s',
                    get_the_author_posts_link()
                )
            ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]);
    }
    if ( 'on' === $show_author && 'on' === $show_date ) {
        $meta_items .= et_core_intentionally_unescaped( ' | ', 'fixed_string' );
    }
    if ( 'on' === $show_date ) {
        $meta_items .= HTMLUtility::render([
            'tag'      => 'span',
            'attributes' => [ 'class' => 'published' ],
            'children' => et_core_esc_previously(
                sprintf(
                    '<span class="et-pb-icon">&#xe023;</span>%s',
                    esc_html( get_the_date( $date_format, $post_id ) )
                )
            ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]);
    }
    if ( ( 'on' === $show_author || 'on' === $show_date ) && 'on' === $show_comments ) {
        $meta_items .= et_core_intentionally_unescaped( ' | ', 'fixed_string' );
    }
    if ( 'on' === $show_comments ) {
        $meta_items .= HTMLUtility::render([
            'tag'      => 'span',
            'attributes' => [ 'class' => 'comments' ],
            'children' => et_core_esc_previously(
                sprintf(
                    '<span class="et-pb-icon">&#xe065;</span>%s',
                    esc_html( number_format_i18n( get_comments_number( $post_id ) ) )
                )
            ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]);
    }
    if ( ( 'on' === $show_author || 'on' === $show_date || 'on' === $show_comments ) && 'on' === $show_read_time ) {
        $meta_items .= et_core_intentionally_unescaped( ' | ', 'fixed_string' );
    }
    if ( 'on' === $show_read_time ) {
        $meta_items .= HTMLUtility::render([
            'tag'      => 'span',
            'attributes' => [ 'class' => 'read-time' ],
            'children' => et_core_esc_previously(
                sprintf(
                    '<span class="et-pb-icon">&#xe06b;</span>%d %s',
                    intval( el_blog_estimated_read_time( apply_filters( 'the_content', $post_content ) ) ),
                    esc_html( $read_time_text )
                )
            ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]);
    }

    if ( ! empty( $meta_items ) ) {
        $meta = HTMLUtility::render([
            'tag'      => 'p',
            'attributes' => [ 'class' => 'post-meta' ],
            'children' => et_core_esc_previously( $meta_items ),
            'childrenSanitizer' => 'et_core_esc_previously',
        ]);
    }
}

// Output
$output .= et_core_esc_previously( $categories . $featured . $content . $meta );