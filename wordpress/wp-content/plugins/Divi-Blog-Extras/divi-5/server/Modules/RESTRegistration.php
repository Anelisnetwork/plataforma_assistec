<?php
/**
 * REST Registration.
 *
 * @package Elicus\Modules;
 */
namespace Elicus\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\Route\RESTRoute;
use Elicus\Modules\BlogExtras\BlogExtrasController;

/**
 * Class RESTRegistration
 *
 * @package Elicus\Modules
 */
class RESTRegistration {
	/**
	 * Register REST routes for modules.
	 */
	public function register_routes() {
		try {
			$route = new RESTRoute( 'elicus/v1' ); // Namespace for the extension.
			// Route for modules.
			$route->prefix( '/modules' )->get( '/blog-extras', BlogExtrasController::class );
			
		} catch ( \Exception $e ) {
			// Divi 4 with no RESTRoute class.
		}
	}
}
