<?php
/**
 * Boots the Redsys App/API integration.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @since 28.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redsys_App_Service.
 */
class Redsys_App_Service {
	/**
	 * Shared API client instance.
	 *
	 * @var Redsys_App_Api_Client|null
	 */
	protected static $client = null;

	/**
	 * Initializes hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_action( 'plugins_loaded', array( __CLASS__, 'register_push_events' ) );
	}

	/**
	 * Registers REST routes.
	 */
	public static function register_rest_routes() {
		$controller = new Redsys_App_REST_Controller( self::get_client() );
		$controller->register_routes();
	}

	/**
	 * Registers push event hooks.
	 */
	public static function register_push_events() {
		$events = new Redsys_App_Push_Events( self::get_client() );
		$events->register();
	}

	/**
	 * Returns shared API client.
	 *
	 * @return Redsys_App_Api_Client
	 */
	protected static function get_client() {
		if ( ! self::$client instanceof Redsys_App_Api_Client ) {
			self::$client = new Redsys_App_Api_Client();
		}

		return self::$client;
	}
}
