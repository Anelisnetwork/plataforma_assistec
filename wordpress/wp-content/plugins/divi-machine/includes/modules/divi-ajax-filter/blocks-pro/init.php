<?php
if (! defined('ABSPATH')) exit;

if ( ! function_exists( 'baf_pro_block_init' ) ) {

function baf_pro_block_init() {

    // Enqueue Script for Pro Blocks
    add_action('enqueue_block_assets', function () {
        wp_enqueue_script(
            'divi-ajax-filter-block-pro',
            plugins_url('build/index.js', __FILE__),
            array('wp-blocks', 'wp-element', 'wp-components', 'wp-compose', 'wp-block-editor', 'wp-hooks'),
            BAF_PRO_VERSION,
            true
        );

        wp_localize_script(
            'divi-ajax-filter-block-pro',
            'diviAjaxFilterBlockProData',
            array(
                'nonce'    => wp_create_nonce('wp_rest'),
                'de_df_plugin_url' => BAF_PRO_URL,
            )
        );
    });

}
add_action( 'init', 'baf_pro_block_init' );

// load filter file
require_once BAF_PRO_PATH . '/blocks-pro/filter/index.php';

}