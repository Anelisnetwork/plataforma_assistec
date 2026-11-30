<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

if ( ! function_exists( 'wishlist_posts' ) ) {

function wishlist_posts($post_type_choose,$post_display_type,$args) {
    $user_id = get_current_user_id();
    $wishlist_ids = array();
    if ( $user_id != 0 ) {
        $get_wishlist_settings = get_user_meta( $user_id, 'machine_'.$post_display_type, true );
        if ( !empty( $get_wishlist_settings[$post_type_choose[0]] ) ) {
            $wishlist_ids = $get_wishlist_settings[$post_type_choose[0]];
        }
    }
    if ( !empty($wishlist_ids)) {
        $wishlist_ids = $wishlist_ids;
    } else {
        $wishlist_ids = array("9824139842183412321348912");
    }

    if (!$wishlist_ids) {
        $args['post__in'] = array( -1 );
    } else {
        $args['post__in'] = $wishlist_ids;
    }
    return $args;
}

}
