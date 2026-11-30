<?php 

namespace DEAF\Modules\PostTitle;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}
ob_start();

echo '<h1 class="df-post-title">Post Title</h1>';

$data = ob_get_clean();