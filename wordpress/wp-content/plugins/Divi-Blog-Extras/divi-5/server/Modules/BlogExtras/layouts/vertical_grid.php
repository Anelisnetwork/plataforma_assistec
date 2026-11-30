<?php
/**
 * The Template for displaying Masonry Vertical Grid Layout
 *
 * This template can be overridden by copying it to yourtheme/divi-blog-extras/layouts/vertical_grid.php.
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

// Post Featured Image.
$post_media_output = '';
if ( '' !== $thumb && 'on' === $show_featured_image ) {
    $post_media_output = HTMLUtility::render([
        'tag'      => 'div',
        'attributes' => [ 'class' => 'post-media' ],
        'children' => et_core_esc_previously(
            HTMLUtility::render([
                'tag'      => 'a',
                'attributes' => [
                    'href'   => esc_url( get_the_permalink( $post_id ) ),
                    'target' => $target,
                    'class'  => 'entry-featured-image-url',
                ],
                'children' => et_core_esc_previously( $thumb ),
                'childrenSanitizer' => 'et_core_esc_previously'
            ]) .
            ( 'on' === $enable_overlay ? et_core_esc_previously( $overlay_output ) : '' )
        ),
        'childrenSanitizer' => 'et_core_esc_previously',
    ]);
}

// Post Content.
$post_content_output = HTMLUtility::render([
    'tag'      => 'div',
    'attributes' => [ 'class' => 'post-content' ],
    'children' => et_core_esc_previously(
        // Categories.
        ( 'on' === $show_categories ?
            HTMLUtility::render([
                'tag'      => 'div',
                'attributes' => [ 'class' => 'post-categories' ],
                'children' => et_core_esc_previously(
                    (function() use ($post_type, $post_id, $target, $category_color_from_terms, $category_background_color) {
                        $post_term_list    = '';
                        $object_taxonomies = get_object_taxonomies( esc_html( $post_type ), 'objects' );
                        if ( 'on' !== $category_color_from_terms ) {
                            if ( '' === $category_background_color ) {
                                $post_term_list = [];
                            }
                        }
                        if ( ! empty( $object_taxonomies ) ) {
                            $filtered_taxonomies = json_decode( ELICUS_BLOG_FILTERED_TAXONOMIES );
                            array_push( $filtered_taxonomies, 'post_tag' );
                            foreach ( $object_taxonomies as $object_taxonomy_key => $object_taxonomy ) {
                                if ( ! in_array( $object_taxonomy_key, $filtered_taxonomies, true ) ) {
                                    $post_terms = get_the_terms( $post_id, $object_taxonomy_key );
                                    if ( $post_terms && ! is_wp_error( $post_terms ) ) {
                                        foreach ( $post_terms as $post_term ) {
                                            $term_link_attributes = [
                                                'href'   => esc_url( get_term_link( intval( $post_term->term_id ), esc_html( $object_taxonomy_key ) ) ),
                                                'target' => $target,
                                                'rel'    => 'category term tag',
                                                'class'  => 'el_' . esc_attr( $object_taxonomy_key ) . '_term el_term_' . esc_html( $post_term->slug ),
                                            ];
                                            if ( 'on' === $category_color_from_terms ) {
                                                $hasbgcolor   = false;
                                                $color        = get_term_meta( $post_term->term_id, 'el_term_color', true );
                                                $color_hover  = get_term_meta( $post_term->term_id, 'el_term_hover_color', true );
                                                $bgcolor      = get_term_meta( $post_term->term_id, 'el_term_bgcolor', true );
                                                $bgcolor_hover = get_term_meta( $post_term->term_id, 'el_term_hover_bgcolor', true );
                                                if ( '' !== $color ) $term_link_attributes['data-color'] = esc_attr( $color );
                                                if ( '' !== $color_hover ) $term_link_attributes['data-color-hover'] = esc_attr( $color_hover );
                                                if ( '' !== $bgcolor ) $term_link_attributes['data-bgcolor'] = esc_attr( $bgcolor );
                                                if ( '' !== $bgcolor_hover ) $term_link_attributes['data-bgcolor-hover'] = esc_attr( $bgcolor_hover );
                                                $style = '';
                                                if ( '' !== $color ) $style .= 'color: ' . $color . ' !important;';
                                                if ( '' !== $bgcolor ) $style .= 'background-color: ' . $bgcolor . ' !important;';
                                                if ( '' !== $style ) $term_link_attributes['style'] = $style;
                                                $post_term_list .= HTMLUtility::render([
                                                    'tag'        => 'a',
                                                    'attributes' => $term_link_attributes,
                                                    'children'   => $post_term->name,
                                                    'childrenSanitizer' => 'esc_html'
                                                ]);
                                            } else {
                                                if ( '' === $category_background_color ) {
                                                    $post_term_list[] = HTMLUtility::render([
                                                        'tag'        => 'a',
                                                        'attributes' => $term_link_attributes,
                                                        'children'   => $post_term->name,
                                                        'childrenSanitizer' => 'esc_html'
                                                    ]);
                                                } else {
                                                    $post_term_list .= HTMLUtility::render([
                                                        'tag'        => 'a',
                                                        'attributes' => $term_link_attributes,
                                                        'children'   => $post_term->name,
                                                        'childrenSanitizer' => 'esc_html'
                                                    ]);
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                            return is_array( $post_term_list ) && ! empty( $post_term_list ) ? implode( ', ', $post_term_list ) : $post_term_list;
                        }
                    })()
                ),
                'childrenSanitizer' => 'et_core_esc_previously',
            ]) :
            ''
        ) .
        // Post Title.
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
        // Post Excerpt or Content.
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
        // Read More.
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
                            'target' => $target,
                            'class'  => 'more-link',
                        ],
                        'children' => et_core_esc_previously( $read_more_text ),
                        'childrenSanitizer' => 'et_core_esc_previously',
                    ]),
                    'childrenSanitizer' => 'et_core_esc_previously',
                ])
            ) :
            ''
        )
    ),
    'childrenSanitizer' => 'et_core_esc_previously',
]);

// Post Meta.
$post_meta_output = '';
if ( 'on' === $show_author || 'on' === $show_date || 'on' === $show_comments || 'on' === $show_read_time ) {
    $post_meta_output = HTMLUtility::render([
        'tag'      => 'p',
        'attributes' => [ 'class' => 'post-meta' ],
        'children' => et_core_esc_previously(
            ( 'on' === $show_author ?
                et_get_safe_localization(
                    sprintf(
                        '<span class="author vcard"><span class="et-pb-icon">&#xe08a;</span>%s</span>',
                        get_the_author_posts_link()
                    )
                ) :
                ''
            ) .
            ( 'on' === $show_date ?
                et_get_safe_localization(
                    sprintf(
                        '<span class="published"><span class="et-pb-icon">&#xe023;</span>%s</span>',
                        esc_html( get_the_date( $date_format, $post_id ) )
                    )
                ) :
                ''
            ) .
            ( 'on' === $show_comments ?
                et_get_safe_localization(
                    sprintf(
                        '<span class="comments"><span class="et-pb-icon">&#xe065;</span>%s</span>',
                        esc_html( number_format_i18n( get_comments_number( $post_id ) ) )
                    )
                ) :
                ''
            ) .
            ( 'on' === $show_read_time ?
                et_get_safe_localization(
                    sprintf(
                        '<span class="read-time"><span class="et-pb-icon">&#xe06b;</span>%d %s</span>',
                        intval( el_blog_estimated_read_time( apply_filters( 'the_content', $post_content ) ) ),
                        esc_html( $read_time_text )
                    )
                ) :
                ''
            )
        ),
        'childrenSanitizer' => 'et_core_esc_previously',
    ]);
}

// Output
$output .= et_core_esc_previously( $post_media_output . $post_content_output . $post_meta_output );