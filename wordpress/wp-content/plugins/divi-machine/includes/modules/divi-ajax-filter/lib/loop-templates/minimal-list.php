<?php

if ( ! defined( 'ABSPATH' ) ) exit;

// get the post ID
$custom_post_id = get_the_ID();
// get the post link
$post_link = get_permalink( $custom_post_id );
// get the post title
$post_title = get_the_title( $custom_post_id );
// get the post categories
$post_categories = get_the_category_list( ', ' );
// get the post tags
$post_tags = get_the_tag_list( '', ', ' );
if ( ! isset( $featured_image_size ) || empty( $featured_image_size ) ) {
    $featured_image_size = 'medium';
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
if ( ! isset( $show_categories ) ) {
    $show_categories = 'on';
}
if ( ! isset( $show_categories_count ) ) {
    $show_categories_count = 'off';
}
if ( ! isset( $show_tags ) ) {
    $show_tags = 'off';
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

<<?php echo esc_attr($wrapper_tag); ?> id="<?php echo esc_attr($custom_post_id); ?>" <?php post_class( 'et_pb_post clearfix grid-item daf-minimal-list'); ?>>
<div class="grid-item-cont daf-minimal-list-container">
    <div class="daf-minimal-list-layout">
        <?php if ($show_featured_image == 'on' && $post_thumbnail_src !== '') { ?>
        <div class="daf-minimal-list-image">
            <a href="<?php echo esc_attr($post_link); ?>" class="entry-featured-image-url">
                <img decoding="async" src="<?php echo esc_attr($post_thumbnail_src);?>" alt="<?php echo esc_html($thumbnail_alt);?>" class="" srcset="<?php echo esc_attr($post_thumbnail_srcset);?>" sizes="<?php echo esc_attr($post_thumbnail_sizes);?>" />
            </a>
        </div>
        <?php } ?>
        
        <div class="daf-minimal-list-content">
            <div class="daf-minimal-list-content-inner">
                
                <?php if ($show_title == 'on') { ?>
                <h2 class="entry-title">
                    <a href="<?php echo esc_attr($post_link); ?>"><?php echo wp_kses_post($post_title);?></a>
                </h2>
                <?php } ?>

                <?php if ($show_categories == 'on' || $show_tags == 'on') { ?>
                <div class="daf-minimal-list-meta">
                    <?php 
                    if ($show_categories == 'on') {
                        $categories = divi_ajax_filter_get_the_term_list( ', ', $show_categories_count );
                        if ($categories !== '') {
                            echo '<span class="daf-categories">' . wp_kses_post($categories) . '</span>';
                        }
                    }
                    
                    if ($show_categories == 'on' && $show_tags == 'on' && $categories !== '') {
                        $tags = get_the_tag_list( '', ', ' );
                        if ($tags) {
                            echo ' <span class="meta-separator">|</span> ';
                        }
                    }
                    
                    if ($show_tags == 'on') {
                        $tags = get_the_tag_list( '', ', ' );
                        if ($tags) {
                            echo '<span class="daf-tags">' . wp_kses_post($tags) . '</span>';
                        }
                    }
                    ?>
                </div>
                <?php } ?>

                <?php if ($show_content !== 'none' ) { ?>
                <div class="daf-minimal-list-description">
                    <?php 
                    if ($show_content == 'off') {                
                        // get excerpt_length
                        $excerpt_length = $excerpt_length ? $excerpt_length : 270;
                        // get excerpt_more
                        $excerpt_more = $excerpt_more ? $excerpt_more : '...';
                        $full_excerpt = strip_tags(get_the_content(), '<strong><em><b><i>'); // keep formatting if needed, but remove links
                        $excerpt = wp_trim_words( $full_excerpt, $excerpt_length, '' );
                        // Trim words for initial display
                        $words = explode(' ', $full_excerpt);
                        $excerpt_functionality = isset($excerpt_functionality) ? $excerpt_functionality : 'expand';
                        $toggle_class = ($excerpt_functionality === 'nothing') ? 'custom-excerpt-toggle no-action' : 'custom-excerpt-toggle';
                        ?>
                        <div class="custom-excerpt-wrapper" data-wordlimit="<?php echo esc_attr($excerpt_length); ?>" data-excerpt-functionality="<?php echo esc_attr($excerpt_functionality); ?>" data-post-link="<?php echo esc_url($post_link); ?>">
                            <span class="custom-excerpt"><?php echo esc_html($excerpt); ?></span>

                            <?php if (count($words) > $excerpt_length): ?>
                                <span class="<?php echo esc_attr($toggle_class); ?>"><?php echo esc_html($excerpt_more); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="custom-full-excerpt-wrapper" style="display: none;" data-wordlimit="<?php echo esc_attr($excerpt_length); ?>">
                            <span class="custom-full-excerpt"><?php echo esc_html($full_excerpt); ?></span>
                        </div>
                    <?php
                    } else if ($show_content == 'on') {
                        echo wp_kses_post(the_content());
                    } else {
                        echo wp_kses_post(the_excerpt());
                    }
                    ?>
                </div>
                <?php } ?>

                <?php if ( $show_read_more == 'on' ) { 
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
                } ?>

            </div>
        </div>
    </div>
</div>
</<?php echo esc_attr($wrapper_tag); ?>>
<?php                                                                                                                                                
