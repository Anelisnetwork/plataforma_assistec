<?php 

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

if ( class_exists( 'DEAF\Modules\FilterPostsItem\Registration', false ) ) {
	return;
}

require_once get_template_directory() . '/includes/builder-5/server/Framework/DependencyManagement/Interfaces/DependencyInterface.php';

require_once __DIR__ . '/Renderer.php';
require_once __DIR__ . '/Styles.php';
require_once __DIR__ . '/ScriptData.php';

require_once __DIR__ . '/Registration.php';
// Initialize the module registration
DEAF\Modules\FilterPostsItem\Registration::init();