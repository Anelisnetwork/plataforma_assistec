<?php

if ( ! defined( 'ABSPATH' ) ) exit;

// get the post ID
$custom_post_id = get_the_ID();

?>
<?php
// Check if current post type is product - use <li> for products, <article> for others
$current_post_type = get_post_type( $custom_post_id );
$is_product = ( $current_post_type == 'product' || $current_post_type == 'product_variation' );
$wrapper_tag = $is_product ? 'li' : 'article';
?>

<<?php echo esc_attr($wrapper_tag); ?> id="<?php echo esc_attr($custom_post_id); ?>" <?php post_class( 'et_pb_post clearfix grid-item'); ?>>
<div class="grid-item-cont">
<p>
    Here you can create your own custom template for each post in the loop. To do this you will need to create a child theme if you do not have one.
    <br><br>
    Create the folder /divi-ajax-filter/loop-templates/custom-template.php 
    <br><br>
    Add the content you want for each post there.
</p>
</div>
</<?php echo esc_attr($wrapper_tag); ?>>