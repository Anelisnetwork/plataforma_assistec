<?php 

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

// Divi Machine, Divi BodyCommerce, and other plugins may each ship this module under a different
// path; require_once does not dedupe across paths, which would fatally redeclare DEAF classes.
if ( class_exists( 'DEAF\Modules\ArchiveLoop\Registration', false ) ) {
	return;
}

require_once get_template_directory() . '/includes/builder-5/server/Framework/DependencyManagement/Interfaces/DependencyInterface.php';

require_once __DIR__ . '/Styles.php';
require_once __DIR__ . '/ScriptData.php';
require_once __DIR__ . '/Registration.php';
require_once __DIR__ . '/Renderer.php';
// Initialize the module registration
DEAF\Modules\ArchiveLoop\Registration::init();