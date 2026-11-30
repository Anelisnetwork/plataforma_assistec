<?php
/**
 * Installer / upgrader for ACP storage and one-time setup.
 *
 * Handles:
 * - Creation of the {prefix}redsys_acp_sessions table.
 * - Creation of the {prefix}redsys_acp_webhooks table.
 * - Creation of the {prefix}redsys_acp_webhook_queue table.
 * - Generation of the HMAC handoff secret used to sign /pay/acp/ links.
 * - Tracking of the ACP database version for future migrations.
 * - Rewrite-rule flush on activation.
 * - Cleanup of scheduled events on deactivation.
 *
 * Each per-table installer is exposed publicly and is idempotent (dbDelta
 * tolerates re-runs). Stores call their corresponding installer on demand
 * when ensure_table() detects the table is missing, so the plugin self-heals
 * if the table disappears outside our control (partial restore, hosting that
 * revoked CREATE TABLE mid-flight, etc.).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Installer' ) ) :

	/**
	 * Class Redsys_ACP_Installer
	 */
	final class Redsys_ACP_Installer {

		const DB_VERSION_OPTION     = 'redsys_acp_db_version';
		const HANDOFF_SECRET_OPTION = 'redsys_acp_handoff_secret';
		const ENABLED_OPTION        = 'redsys_acp_enabled';

		const CURRENT_DB_VERSION = '2';

		/**
		 * Activation callback. Invoked from register_activation_hook.
		 */
		public static function activate(): void {
			self::install_schema();
			self::ensure_handoff_secret();
			self::ensure_default_options();
			self::register_rewrites_for_flush();
			flush_rewrite_rules( false );
		}

		/**
		 * Deactivation callback. Invoked from register_deactivation_hook.
		 *
		 * Clears both WP-Cron events (the cleanup cron and the WP-Cron fallback
		 * for the webhook worker) and any Action Scheduler actions left behind
		 * by the dispatcher when AS is the active backend. as_unschedule_all_actions
		 * is a no-op when no actions match, so it is safe even if AS is unused.
		 */
		public static function deactivate(): void {
			wp_clear_scheduled_hook( 'redsys_acp_cleanup_expired' );
			wp_clear_scheduled_hook( 'redsys_acp_process_webhooks' );

			if ( function_exists( 'as_unschedule_all_actions' ) ) {
				as_unschedule_all_actions( 'redsys_acp_process_webhooks', array(), 'redsys-acp' );
			}

			flush_rewrite_rules( false );
		}

		/**
		 * Run pending upgrades. Safe to call on every plugins_loaded.
		 */
		public static function maybe_upgrade(): void {
			$installed = (string) get_option( self::DB_VERSION_OPTION, '' );
			if ( self::CURRENT_DB_VERSION === $installed ) {
				return;
			}

			self::install_schema();
			self::ensure_handoff_secret();
			self::ensure_default_options();
		}

		/**
		 * Install / upgrade every ACP table.
		 *
		 * Each per-table installer is invoked individually. dbDelta is
		 * idempotent so this is safe to call repeatedly. After running, the
		 * stored DB version is bumped to CURRENT_DB_VERSION.
		 */
		public static function install_schema(): void {
			self::install_sessions_schema();
			self::install_webhooks_schema();
			self::install_webhook_queue_schema();

			update_option( self::DB_VERSION_OPTION, self::CURRENT_DB_VERSION, false );
		}

		/**
		 * Create or update the redsys_acp_sessions table via dbDelta.
		 */
		public static function install_sessions_schema(): void {
			global $wpdb;

			if ( ! function_exists( 'dbDelta' ) ) {
				$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
				if ( ! file_exists( $upgrade ) ) {
					return; // Test bootstrap or trimmed WP install: nothing to do.
				}
				require_once $upgrade;
			}

			$table           = self::sessions_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				checkout_id VARCHAR(64) NOT NULL,
				order_id BIGINT(20) UNSIGNED NOT NULL,
				status VARCHAR(32) NOT NULL DEFAULT 'pending',
				provider_id VARCHAR(64) DEFAULT NULL,
				expires_at DATETIME NOT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (checkout_id),
				KEY idx_order_id (order_id),
				KEY idx_expires (expires_at, status)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_acp_webhooks table via dbDelta.
		 *
		 * Stores subscriber endpoints registered by agents (or the merchant
		 * via the admin UI). The shared secret is kept in cleartext on
		 * purpose: it is not a password, it is HMAC material we need
		 * verbatim to sign every outgoing payload.
		 */
		public static function install_webhooks_schema(): void {
			global $wpdb;

			if ( ! function_exists( 'dbDelta' ) ) {
				$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
				if ( ! file_exists( $upgrade ) ) {
					return; // Test bootstrap or trimmed WP install: nothing to do.
				}
				require_once $upgrade;
			}

			$table           = self::webhooks_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				provider_id VARCHAR(64) NOT NULL,
				url VARCHAR(2048) NOT NULL,
				secret VARCHAR(128) NOT NULL,
				events TEXT NOT NULL,
				enabled TINYINT(1) NOT NULL DEFAULT 1,
				description VARCHAR(255) DEFAULT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_provider (provider_id, enabled)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_acp_webhook_queue table via dbDelta.
		 *
		 * Each row is one delivery attempt unit. event_id is a uuidv4 the
		 * dispatcher generates at enqueue time; agents can use the
		 * `X-ACP-Event-Id` header to deduplicate retries.
		 */
		public static function install_webhook_queue_schema(): void {
			global $wpdb;

			if ( ! function_exists( 'dbDelta' ) ) {
				$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
				if ( ! file_exists( $upgrade ) ) {
					return; // Test bootstrap or trimmed WP install: nothing to do.
				}
				require_once $upgrade;
			}

			$table           = self::webhook_queue_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				webhook_id BIGINT(20) UNSIGNED NOT NULL,
				event_type VARCHAR(64) NOT NULL,
				event_id VARCHAR(64) NOT NULL,
				payload LONGTEXT NOT NULL,
				attempt_count INT UNSIGNED NOT NULL DEFAULT 0,
				next_attempt_at DATETIME NOT NULL,
				last_error TEXT DEFAULT NULL,
				last_response_code INT UNSIGNED DEFAULT NULL,
				status VARCHAR(16) NOT NULL DEFAULT 'pending',
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_status_next (status, next_attempt_at),
				KEY idx_webhook (webhook_id)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Ensure the handoff HMAC secret exists.
		 */
		private static function ensure_handoff_secret(): void {
			$existing = (string) get_option( self::HANDOFF_SECRET_OPTION, '' );
			if ( '' !== $existing && strlen( $existing ) >= 32 ) {
				return;
			}
			$secret = wp_generate_password( 64, true, true );
			update_option( self::HANDOFF_SECRET_OPTION, $secret, false );
		}

		/**
		 * Ensure the master toggle option exists with a sensible default.
		 */
		private static function ensure_default_options(): void {
			if ( false === get_option( self::ENABLED_OPTION, false ) ) {
				update_option( self::ENABLED_OPTION, 'yes', true );
			}
		}

		/**
		 * Register the rewrite rules so flush_rewrite_rules picks them up at activation.
		 */
		private static function register_rewrites_for_flush(): void {
			add_rewrite_rule( '^pay/acp/([^/]+)/?', 'index.php?acp_chk=$matches[1]', 'top' );
			add_rewrite_tag( '%acp_chk%', '([^&]+)' );
			add_rewrite_rule( '^\.well-known/agent-commerce\.json$', 'index.php?redsys_acp_well_known=1', 'top' );
			add_rewrite_tag( '%redsys_acp_well_known%', '([^&]+)' );
		}

		/**
		 * Resolve the sessions table name with the current $wpdb prefix.
		 *
		 * @return string
		 */
		public static function sessions_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_acp_sessions';
		}

		/**
		 * Resolve the webhooks table name with the current $wpdb prefix.
		 *
		 * @return string
		 */
		public static function webhooks_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_acp_webhooks';
		}

		/**
		 * Resolve the webhook queue table name with the current $wpdb prefix.
		 *
		 * @return string
		 */
		public static function webhook_queue_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_acp_webhook_queue';
		}

		/**
		 * Whether ACP is enabled on this site.
		 *
		 * @return bool
		 */
		public static function is_acp_enabled(): bool {
			return 'yes' === get_option( self::ENABLED_OPTION, 'yes' );
		}
	}

endif;
