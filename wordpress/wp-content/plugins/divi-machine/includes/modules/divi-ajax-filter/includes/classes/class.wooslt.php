<?php
/**
 * Divi Ajax Filter – Core bootstrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'DE_DF' ) ) {

	class DE_DF {

		/** @var DE_DF_LICENSE|null */
		private $licence = null;

		/** @var DE_DF_options_interface|null */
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
		 * Note: load_plugin_textdomain() is no longer needed for WordPress.org hosted plugins.
		 * WordPress automatically loads translations since version 4.6.
		 */
	public function load_textdomain(): void {
		// Translations are automatically loaded by WordPress for wp.org hosted plugins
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
				$this->licence = new DE_DF_LICENSE();
			}

			if ( null === $this->interface ) {
				$this->interface = new DE_DF_options_interface();
			}
		}

		/**
		 * Log data to a file.
		 *
		 * @param mixed $data
		 */
		public static function log_data( $data ): void {

			$lines = is_array( $data ) ? $data : [ $data ];

			$log_file = defined( 'DE_DF_PATH' )
				? trailingslashit( DE_DF_PATH ) . 'log.txt'
				: __DIR__ . '/log.txt';

			global $wp_filesystem;
			if ( empty( $wp_filesystem ) ) {
				require_once ABSPATH . '/wp-admin/includes/file.php';
				WP_Filesystem();
			}

			$writable = $wp_filesystem->is_writable( dirname( $log_file ) );

			if ( $writable ) {
				$content = '';
				foreach ( $lines as $key => $line ) {
					$key   = trim( (string) $key );
					$line  = is_scalar( $line ) ? (string) $line : wp_json_encode( $line );
					$entry = $key !== '' ? ( $key . ' ' . $line ) : $line;
					$content .= $entry . PHP_EOL;
				}
			
				$existing = $wp_filesystem->exists( $log_file ) ? $wp_filesystem->get_contents( $log_file ) : '';
				$wp_filesystem->put_contents( $log_file, $existing . $content, FS_CHMOD_FILE );
				return;
			}

			// Fallback: no-op (or optionally error_log).
			foreach ( $lines as $key => $line ) {
				// Intentionally left blank.
			}
		}
	}
}
