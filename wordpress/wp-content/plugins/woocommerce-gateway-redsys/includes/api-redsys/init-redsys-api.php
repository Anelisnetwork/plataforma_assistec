<?php
/**
 * Initialization for Redsys API
 *
 * This file sets up the necessary paths and includes for the Redsys API.
 * It also initializes logging if enabled.
 *
 * @package WooRedsysAPI
 */

// Avoid direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Require the necessary files for Redsys API operations.
 */
require_once REDSYS_API_PATH . '/model/impl/class-isoperationmessage.php';
require_once REDSYS_API_PATH . '/model/impl/ISAuthenticationMessage.php';
require_once REDSYS_API_PATH . '/service/impl/ISService.php';
require_once REDSYS_API_PATH . '/service/impl/ISAuthenticationService.php';
