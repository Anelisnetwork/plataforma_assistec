<?php

if ( ! defined( 'ABSPATH' ) ) exit;

// get the post ID
$custom_post_id = get_the_ID();
// get the post link
$post_link = get_permalink( $custom_post_id );
// get the post title
$post_title = get_the_title( $custom_post_id );
// get the post author
$post_author = get_the_author();
// get the post author link
$post_author_link = get_author_posts_url( get_the_author_meta( 'ID' ) );
// get the post date
$post_date = get_the_date();
// get the post categories
$post_categories = get_the_category_list( ', ' );
// get the post tags
$post_tags = get_the_tag_list( '', ', ' );
if ( ! isset( $featured_image_size ) || empty( $featured_image_size ) ) {
    $featured_image_size = 'full';
}

// get the post thumbnail
$post_thumbnail = get_the_post_thumbnail( $custom_post_id, $featured_image_size );
// get the post thumbnail URL
$post_thumbnail_url = get_the_post_thumbnail_url( $custom_post_id, $featured_image_size );
// get the post thumbnail src
$post_thumbnail_src = wp_get_attachment_image_src( get_post_thumbnail_id( $custom_post_id ), $featured_image_size );

// if the post thumbnail src is not empty
if ( ! empty( $post_thumbnail_src ) ) {
    // get the post thumbnail src
    $post_thumbnail_src = $post_thumbnail_src[0];
} else {
    // set the post thumbnail src to empty
    $post_thumbnail_src = '';
}

// get the post thumbnail srcset
$post_thumbnail_srcset = wp_get_attachment_image_srcset( get_post_thumbnail_id( $custom_post_id ), $featured_image_size );
// get post thumbnail sizes
$post_thumbnail_sizes = wp_get_attachment_image_sizes( get_post_thumbnail_id( $custom_post_id ), $featured_image_size );
// get thumbnail alt
$thumbnail_alt = get_post_meta( get_post_thumbnail_id( $custom_post_id ), '_wp_attachment_image_alt', true );
if ( ! $thumbnail_alt ) {
    $thumbnail_alt = wp_kses_post( $post_title );
}

// Set default values for variables to prevent warnings
if ( ! isset( $show_featured_image ) ) {
    $show_featured_image = 'on';
}
if ( ! isset( $show_title ) ) {
    $show_title = 'on';
}
if ( ! isset( $show_author ) ) {
    $show_author = 'on';
}
if ( ! isset( $show_date ) ) {
    $show_date = 'on';
}
if ( ! isset( $date_format ) ) {
    $date_format = 'F j, Y';
}
if ( ! isset( $show_categories ) ) {
    $show_categories = 'on';
}
if ( ! isset( $show_categories_count ) ) {
    $show_categories_count = 'off';
}
if ( ! isset( $show_tags ) ) {
    $show_tags = 'off';
}
if ( ! isset( $show_comments ) ) {
    $show_comments = 'off';
}
if ( ! isset( $meta_separator ) ) {
    $meta_separator = '|';
}
if ( ! isset( $show_content ) ) {
    $show_content = 'off';
}
if ( ! isset( $excerpt_length ) ) {
    $excerpt_length = '270';
}
if ( ! isset( $excerpt_more ) ) {
    $excerpt_more = '...';
}
if ( ! isset( $show_read_more ) ) {
    $show_read_more = 'off';
}
if ( ! isset( $read_more_text ) ) {
    $read_more_text = 'Read More';
}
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
if ( ! isset( $excerpt_functionality ) ) {
    $excerpt_functionality = 'expand';
}

?>
<?php
// Check if current post type is product - use <li> for products, <article> for others
$current_post_type = get_post_type( $custom_post_id );
$is_product = ( $current_post_type == 'product' || $current_post_type == 'product_variation' );
$wrapper_tag = $is_product ? 'li' : 'article';
?>

<<?php echo esc_attr($wrapper_tag); ?> id="<?php echo esc_attr($custom_post_id); ?>" <?php post_class( 'grid-col et_pb_post clearfix grid-item'); ?>>
<div class="grid-item-cont">
    <?php if ( $show_featured_image == 'on' && $post_thumbnail_src !== '' ) { ?>
    <div class="et_pb_image_container">
        <a href="<?php echo esc_attr($post_link); ?>" class="entry-featured-image-url">
            <img decoding="async" src="<?php echo esc_attr($post_thumbnail_src);?>" alt="<?php echo esc_html($thumbnail_alt);?>" class="" srcset="<?php echo esc_attr($post_thumbnail_srcset);?>" sizes="<?php echo esc_attr($post_thumbnail_sizes);?>" />
        </a>
    </div>
    <?php } ?>
    <div class="post-content_cont">
        <?php if ($show_title == 'on') { ?>
        <h2 class="entry-title">
            <a href="<?php echo esc_attr($post_link); ?>"><?php echo wp_kses_post($post_title);?></a>
        </h2>
        <?php } ?>

    <?php 
    if ($show_author == 'on') {
        /* translators: %s: Post author name with link */
        $author = sprintf( __( 'by %s', 'divi-ajax-filter' ), '<span class="author vcard">' . get_the_author_posts_link() . '</span>' );
        
        if ($show_author == 'on' && $show_date == 'on' || $show_author == 'on' && $show_categories == 'on' || $show_author == 'on' && $show_tags == 'on' || $show_author == 'on' && $show_comments == 'on') {
            $author_separator =' <span class="meta_separator">'.$meta_separator.'</span> ';
        } else {
            $author_separator = '';
        }
    } else {
        $author = '';
        $author_separator = '';
    }

    if ( $show_date == 'on' ) {
        // phpcs:disable WordPress.WP.I18n.NoEmptyStrings -- intentionally used.

        $date = sprintf(
            /* translators: %s: The formatted date wrapped in a span tag */
            __( '%s', 'divi-ajax-filter' ),
            '<span class="published">' . esc_html( get_the_date( str_replace( '\\\\', '\\', $date_format ) ) ) . '</span>'
        );

        // phpcs:enable

        if (
            ( $show_date == 'on' && $show_categories == 'on' ) ||
            ( $show_date == 'on' && $show_tags == 'on' ) ||
            ( $show_date == 'on' && $show_comments == 'on' )
        ) {
            $date_separator = ' <span class="meta_separator">' . $meta_separator . '</span> ';

            $categories = divi_ajax_filter_get_the_term_list( ', ', $show_categories_count );

            /*if ($categories == '') {
                $date_separator = '';
            }*/

        } else {
            $date_separator = '';
        }
    } else {
        $date          = '';
        $date_separator = '';
    }
    
    if ($show_categories == 'on') {
        $categories = divi_ajax_filter_get_the_term_list( ', ', $show_categories_count );
        if ($show_categories == 'on' && ($show_tags == 'on' || $show_comments == 'on')) { 
            $categories_separator =' <span class="meta_separator">'.$meta_separator.'</span> ';
            if ($categories == '') {
                $categories_separator = '';
            }

        } else {
            $categories_separator = '';
        }
    } else {
        $categories = '';
        $categories_separator = '';
    }

    if ($show_tags == 'on') {
        $tags = get_the_tag_list( '', ', ' );
        if ($show_tags == 'on' && $show_comments == 'on') { 
            $tags_separator =' <span class="meta_separator">'.$meta_separator.'</span> ';
            if ($tags == '') {
                $tags_separator = '';
            }

        } else {
            $tags_separator = '';
        }
    } else {
        $tags = '';
        $tags_separator = '';
    }

    if ($show_comments == 'on') {
        /* translators: %s: Number of comments */
        $post_comments = divi_ajax_filter_maybe_convert_to_utf_8( sprintf( esc_html( _nx( '%s Comment', '%s Comments', get_comments_number(), 'number of comments', 'divi-ajax-filter' ) ), number_format_i18n( get_comments_number() ) ) );
    } else {
        $post_comments = '';
    }

    printf(
        '<p class="post-meta">%1$s %2$s %3$s %4$s %5$s %6$s %7$s %8$s %9$s</p>',
        wp_kses_post( $author ),
        wp_kses_post( $author_separator ),
        wp_kses_post( $date ),
        wp_kses_post( $date_separator ),
        wp_kses_post( $categories ),
        wp_kses_post( $categories_separator ),
        wp_kses_post( $tags ),
        wp_kses_post( $tags_separator ),
        esc_html( $post_comments )
    );
    ?>

    <?php if ($show_content !== 'none' ) { 
        if ( $show_read_more == 'on' ) {
            $css_style = 'style="padding-bottom: 10px;"';
        } else {
            $css_style = '';
        }
        ?>
    <div class="post-content">
        <div class="post-content-inner" <?php echo wp_kses_post($css_style); ?>>
            <?php
            if ($show_content == 'none') {
                            // do nothing
            } else if ($show_content == 'off') {
                // get excerpt_length
                $excerpt_length = $excerpt_length ? $excerpt_length : 270;
                // get excerpt_more
                $excerpt_more = $excerpt_more ? $excerpt_more : '...';
                // get excerpt
                $excerpt = get_the_excerpt();
                // get excerpt
                $excerpt = wp_trim_words( $excerpt, $excerpt_length, $excerpt_more );
                // echo excerpt
                echo wp_kses_post($excerpt);
            } else if ($show_content == 'on') {
                echo wp_kses_post(the_content());
            } else {
                echo wp_kses_post(the_excerpt());
            }
            ?>
        </div>
        <?php
        if ( $show_read_more == 'on' ) {
            $backVideo = '';
            $fullwidth_class = ($button_fullwidth == 'on') ? ' et_pb_button_fullwidth' : '';
            if(!empty($buttonIcon)){
                if(!empty($buttonBgVideo)){
                    echo '<div class="daf-video-background-container"><div class="daf-content-overlay">';

                    $backVideo = '<video autoplay muted loop playsinline class="daf-background-video">';
                        foreach ( $buttonBgVideo as $source ) :
                            $backVideo .= '<source src="'.esc_url( $source['src'] ).'" type="'.esc_attr( $source['type'] ).'">';
                        endforeach;
                    $backVideo .= '</video>';
                }

                if($buttonPlace == 'right'){
                    $read_more_custom = sprintf( ' <a href="%1$s" class="et_pb_button more-link'.$fullwidth_class.'" >%2$s '.$buttonIcon.$backVideo.'</a>', esc_url( get_permalink() ), esc_html( $read_more_text ) );
                    echo wp_kses_post( $read_more_custom );
                }
                else if($buttonPlace == 'left'){
                    $read_more_custom = sprintf( ' <a href="%1$s" class="et_pb_button more-link'.$fullwidth_class.'" >'.$buttonIcon.' %2$s '.$backVideo.'</a>', esc_url( get_permalink() ), esc_html( $read_more_text ) );
                    echo wp_kses_post( $read_more_custom );
                }
                else{
                    $read_more_custom = sprintf( ' <a href="%1$s" class="et_pb_button more-link'.$fullwidth_class.'" > %2$s '.$backVideo.'</a>', esc_url( get_permalink() ), esc_html( $read_more_text ) );
                    echo wp_kses_post( $read_more_custom );
                }

                if(!empty($buttonBgVideo)){
                    echo '</div></div>';
                }
            }
            else{
                $read_more_custom = sprintf( ' <a href="%1$s" class="et_pb_button more-link'.$fullwidth_class.'" > %2$s</a>', esc_url( get_permalink() ), esc_html( $read_more_text ) );
                echo wp_kses_post( $read_more_custom );
            }
        }
        ?>
    </div>  
    </div>
    <?php } 

    else if( $show_content == 'none' && $show_read_more == 'on'){
         $read_more_custom = sprintf( ' <a href="%1$s" class="et_pb_button more-link" >%2$s</a>', esc_url( get_permalink() ), esc_html( $read_more_text ) );
            echo wp_kses_post( $read_more_custom );

    }
    ?>  
 </div> 
</<?php echo esc_attr($wrapper_tag); ?>>
<?php                                                                                                                                                                                                                                                                                                