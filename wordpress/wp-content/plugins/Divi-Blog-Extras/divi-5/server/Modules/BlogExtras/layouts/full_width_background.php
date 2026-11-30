<?php
/**
 * The Template for displaying Full Width Background Layout
 *
 * This template can be overridden by copying it to yourtheme/divi-blog-extras/layouts/full_width_background.php.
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
$post_media_inner = '';
if ( '' !== $thumb && 'on' === $show_featured_image ) {
    $back_thumb = el_get_post_thumbnail( $post_id, esc_html( $featured_image_size ), 'et_pb_post_main_image', false, true );
    $post_media_inner .= HTMLUtility::render([
        'tag'      => 'a',
        'attributes' => [ 'href' => esc_url( get_the_permalink( $post_id ) ), 'target' => $target, 'class' => 'abs-url' ],
        'children' => esc_html( get_the_title( $post_id ) ),
        'childrenSanitizer' => 'et_core_esc_previously'
    ]);
    if ( 'on' === $enable_overlay ) {
        $post_media_inner .= et_core_esc_previously( $overlay_output );
    }
}
// Post Content.
$post_content_output = HTMLUtility::render([
    'tag'      => 'div',
    'attributes' => [ 'class' => 'post-content' ],
    'children' => et_core_esc_previously(
        // Post Meta.
        ( 'on' === $show_author || 'on' === $show_date || 'on' === $show_categories || 'on' === $show_comments || 'on' === $show_read_time ?
            HTMLUtility::render([
                'tag'      => 'p',
                'attributes' => [ 'class' => 'post-meta' ],
                'children' => et_core_esc_previously(
                    ( 'on' === $show_author ?
                        et_get_safe_localization(
                            sprintf(
                                '%1$s <span class="author vcard">%2$s</span>',
                                esc_html__( 'By', 'divi-blog-extras' ),
                                get_the_author_posts_link()
                            )
                        ) :
                        ''
                    ) .
                    ( ( 'on' === $show_author && 'on' === $show_date ) ? et_get_safe_localization( '<span class="divider"> | </span>' ) : '' ) .
                    ( 'on' === $show_date ?
                        et_get_safe_localization(
                            sprintf(
                                '<span class="published">%s</span>',
                                esc_html( get_the_date( $date_format, $post_id ) )
                            )
                        ) :
                        ''
                    ) .
                    ( ( ( 'on' === $show_author || 'on' === $show_date ) && 'on' === $show_categories && 'on' === $show_categories ) ? et_get_safe_localization( '<span class="divider"> | </span>' ) : '' ) .
                    ( 'on' === $show_categories ?
                        HTMLUtility::render([
                            'tag'      => 'span',
                            'attributes' => [ 'class' => 'post-categories' ],
                            'children' => et_core_esc_previously(
                                (function() use ($post_type, $post_id, $target, $category_color_from_terms, $category_background_color) {
                                    $post_term_list    = '';
                                    $object_taxonomies = get_object_taxonomies( $post_type, 'objects' );
                                    if ( 'on' !== $category_color_from_terms ) {
                                        if ( '' === $category_background_color ) {
                                            $post_term_list = [];
                                        }
                                    }
                                    if ( ! empty( $object_taxonomies ) ) {
                                        $filtered_taxonomies = json_decode( ELICUS_BLOG_FILTERED_TAXONOMIES );
                                        $filtered_taxonomies[] = 'post_tag';
                                        foreach ( $object_taxonomies as $taxonomy_key => $taxonomy_obj ) {
                                            if ( ! in_array( $taxonomy_key, $filtered_taxonomies, true ) ) {
                                                $post_terms = get_the_terms( $post_id, $taxonomy_key );
                                                if ( $post_terms && ! is_wp_error( $post_terms ) ) {
                                                    foreach ( $post_terms as $term ) {
                                                        $term_link_attributes = [
                                                            'href'   => esc_url( get_term_link( intval( $term->term_id ), esc_html( $taxonomy_key ) ) ),
                                                            'target' => $target,
                                                            'rel'    => 'category term tag',
                                                            'class'  => 'el_' . esc_attr( $taxonomy_key ) . '_term el_term_' . esc_attr( $term->slug ),
                                                        ];
                                                        if ( 'on' === $category_color_from_terms ) {
                                                            $color        = get_term_meta( $term->term_id, 'el_term_color', true );
                                                            $color_hover  = get_term_meta( $term->term_id, 'el_term_hover_color', true );
                                                            $bgcolor      = get_term_meta( $term->term_id, 'el_term_bgcolor', true );
                                                            $bgcolor_hover = get_term_meta( $term->term_id, 'el_term_hover_bgcolor', true );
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
                                                                'children'   => $term->name,
                                                                'childrenSanitizer' => 'esc_html'
                                                            ]);
                                                        } else {
                                                            if ( '' === $category_background_color ) {
                                                                $post_term_list[] = HTMLUtility::render([
                                                                    'tag'        => 'a',
                                                                    'attributes' => $term_link_attributes,
                                                                    'children'   => $term->name,
                                                                    'childrenSanitizer' => 'esc_html'
                                                                ]);
                                                            } else {
                                                                $post_term_list .= HTMLUtility::render([
                                                                    'tag'        => 'a',
                                                                    'attributes' => $term_link_attributes,
                                                                    'children'   => $term->name,
                                                                    'childrenSanitizer' => 'esc_html'
                                                                ]);
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                    return is_array( $post_term_list ) && ! empty( $post_term_list ) ? implode( ', ', $post_term_list ) : $post_term_list;
                                })()
                            ),
                            'childrenSanitizer' => 'et_core_esc_previously',
                        ]) :
                        ''
                    ) .
                    ( ( ( 'on' === $show_author || 'on' === $show_date || 'on' === $show_categories ) && 'on' === $show_comments ) ? et_get_safe_localization( '<span class="divider"> | </span>' ) : '' ) .
                    ( 'on' === $show_comments ?
                        et_get_safe_localization(
                            sprintf(
                                '<span class="comments">%s</span>',
                                sprintf(
                                    // translators: %s: comment.
                                    esc_html( _nx( '%s Comment', '%s Comments', get_comments_number( $post_id ), 'number of comments', 'divi-blog-extras' ) ),
                                    number_format_i18n( get_comments_number( $post_id ) )
                                )
                            )
                        ) :
                        ''
                    ) .
                    ( ( ( 'on' === $show_author || 'on' === $show_date || 'on' === $show_categories || 'on' === $show_comments ) && 'on' === $show_read_time ) ? et_get_safe_localization( '<span class="divider"> | </span>' ) : '' ) .
                    ( 'on' === $show_read_time ?
                        et_get_safe_localization(
                            sprintf(
                                '<span class="read-time">%d %s</span>',
                                intval( el_blog_estimated_read_time( apply_filters( 'the_content', $post_content ) ) ),
                                esc_html( $read_time_text )
                            )
                        ) :
                        ''
                    )
                ),
                'childrenSanitizer' => 'et_core_esc_previously',
            ]) :
            ''
        ) .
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

// Output
;
if ( '' !== $thumb && 'on' === $show_featured_image ) {
    $output .= HTMLUtility::render([
        'tag'      => 'div',
        'attributes' => [ 'class' => 'post-media', 'style' => 'background-image: url(' . esc_url( $back_thumb ) . ')' ],
        'children' => et_core_esc_previously( $post_media_inner . $post_content_output ),
        'childrenSanitizer' => 'et_core_esc_previously',
    ]);
} else {
	$output .= et_core_esc_previously( $post_content_output );
}