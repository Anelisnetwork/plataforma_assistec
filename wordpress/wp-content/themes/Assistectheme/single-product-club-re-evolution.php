<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( function_exists( 'wc_notice_count' ) && wc_notice_count() > 0 && function_exists( 'woocommerce_output_all_notices' ) ) {
	echo '<div class="acl-product-notices">';
	woocommerce_output_all_notices();
	echo '</div>';
}

assistec_club_landing_markup();

get_footer();
