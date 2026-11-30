<?php
/**
 * Divi Machine – Core bootstrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'DE_DMACH' ) ) {

	class DE_DMACH {

		/** @var DE_DMACH_licence|null */
		private $licence = null;

		/** @var DE_DMACH_options_interface|null */
		private $interface = null;

		/** @var array<string,mixed> */
		public static array $divi_layouts = [];

		/**
		 * Constructor: hooks in at the right time.
		 */
		public function __construct() {
			add_action( 'init',       [ $this, 'load_textdomain' ] );
			add_action( 'admin_init', [ $this, 'boot_admin' ] );
		}

		/**
		 * Load the plugin textdomain for translations.
		 */
		public function load_textdomain(): void {
			load_plugin_textdomain(
				'divi-machine',
				false,
				dirname( plugin_basename( __FILE__ ) ) . '/languages'
			);
		}

		/**
		 * Admin boot sequence: only for wp-admin screens.
		 */
		public function boot_admin(): void {
			if ( ! is_admin() ) {
				return;
			}
			if ( wp_doing_ajax() ) {
				return;
			}
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return;
			}
			if ( ! current_user_can( 'update_plugins' ) ) {
				return;
			}

			// Instantiate once.
			if ( null === $this->licence ) {
				$this->licence = new DE_DMACH_licence();
			}

			if ( null === $this->interface ) {
				$this->interface = new DE_DMACH_options_interface();
			}
		}

		/**
		 * Log data to a file.
		 *
		 * @param mixed $data
		 */
		public static function log_data( $data ): void {

			$lines = is_array( $data ) ? $data : [ $data ];

			$log_file = defined( 'DE_DMACH_PATH' )
				? trailingslashit( DE_DMACH_PATH ) . 'log.txt'
				: __DIR__ . '/log.txt';

			$writable = is_writable( dirname( $log_file ) );

			if ( $writable ) {
				$fp = @fopen( $log_file, 'a' );
				if ( $fp ) {
					foreach ( $lines as $key => $line ) {
						$key   = trim( (string) $key );
						$line  = is_scalar( $line ) ? (string) $line : wp_json_encode( $line );
						$entry = $key !== '' ? ( $key . ' ' . $line ) : $line;
						fwrite( $fp, $entry . PHP_EOL );
					}
					fclose( $fp );
					return;
				}
			}

			// Fallback (no-op or replace with error_log if preferred).
			foreach ( $lines as $key => $line ) {
				// Intentionally left blank.
			}
		}
	}
}
