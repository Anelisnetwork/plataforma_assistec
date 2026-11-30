<?php
/**
 * Installer / upgrader for A2A storage.
 *
 * Creates and migrates the four custom tables that back the Agent2Agent
 * protocol surface:
 *
 *   - {prefix}redsys_a2a_clients      — credentials, scopes, limits.
 *   - {prefix}redsys_a2a_tasks        — long-running A2A task state.
 *   - {prefix}redsys_a2a_audit_log    — append-only audit trail.
 *   - {prefix}redsys_a2a_rate_buckets — rate-limit counters per client.
 *
 * Each table has its own public installer that is idempotent (dbDelta
 * tolerates re-runs). Stores call their corresponding installer on demand
 * when ensure_table() detects the table is missing — the same self-healing
 * pattern UCP uses. The plugin must keep working on hosts that drop tables,
 * roll back databases or block dbDelta during activation.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Installer' ) ) :

	/**
	 * Class Redsys_A2A_Installer
	 */
	final class Redsys_A2A_Installer {

		const DB_VERSION_OPTION = 'redsys_a2a_db_version';
		const ENABLED_OPTION    = 'redsys_a2a_enabled';

		const CURRENT_DB_VERSION = '2';

		/**
		 * Activation callback. Invoked alongside the UCP / ACP installers.
		 *
		 * @return void
		 */
		public static function activate(): void {
			self::install_schema();
			self::ensure_default_options();
		}

		/**
		 * Deactivation callback.
		 *
		 * @return void
		 */
		public static function deactivate(): void {
			wp_clear_scheduled_hook( 'redsys_a2a_cleanup' );

			if ( function_exists( 'as_unschedule_all_actions' ) ) {
				as_unschedule_all_actions( 'redsys_a2a_cleanup', array(), 'redsys-a2a' );
			}
		}

		/**
		 * Run pending upgrades. Safe to call on every plugins_loaded.
		 *
		 * @return void
		 */
		public static function maybe_upgrade(): void {
			$installed = (string) get_option( self::DB_VERSION_OPTION, '' );
			if ( self::CURRENT_DB_VERSION === $installed ) {
				return;
			}
			self::install_schema();
			self::ensure_default_options();
		}

		/**
		 * Install / upgrade every A2A table in one pass.
		 *
		 * @return void
		 */
		public static function install_schema(): void {
			self::install_clients_schema();
			self::install_tasks_schema();
			self::install_audit_log_schema();
			self::install_rate_buckets_schema();

			update_option( self::DB_VERSION_OPTION, self::CURRENT_DB_VERSION, false );
		}

		/**
		 * Create or update the redsys_a2a_clients table.
		 *
		 * Each row identifies a single A2A consumer (e.g. a shopping
		 * concierge). The bearer token hash is stored alongside the
		 * OAuth client id so the auth gate can validate either credential
		 * type without joining tables.
		 *
		 * @return void
		 */
		public static function install_clients_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::clients_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				client_uuid CHAR(36) NOT NULL,
				display_name VARCHAR(120) NOT NULL,
				auth_type VARCHAR(16) NOT NULL DEFAULT 'oauth',
				key_prefix CHAR(8) DEFAULT NULL,
				key_hash CHAR(64) DEFAULT NULL,
				oauth_client_id VARCHAR(120) DEFAULT NULL,
				scopes TEXT NOT NULL,
				ip_whitelist TEXT DEFAULT NULL,
				hours_window VARCHAR(40) DEFAULT NULL,
				push_url VARCHAR(2048) DEFAULT NULL,
				push_secret_hash CHAR(64) DEFAULT NULL,
				push_secret VARCHAR(255) DEFAULT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				expires_at DATETIME DEFAULT NULL,
				revoked_at DATETIME DEFAULT NULL,
				last_used_at DATETIME DEFAULT NULL,
				created_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				meta LONGTEXT DEFAULT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_client_uuid (client_uuid),
				KEY idx_auth_type (auth_type),
				KEY idx_revoked (revoked_at),
				KEY idx_expires (expires_at),
				KEY idx_oauth_client (oauth_client_id)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_a2a_tasks table.
		 *
		 * Idempotency: UNIQUE (client_id, idempotency_key) — repeated
		 * tasks/send calls with the same key reuse the existing row.
		 *
		 * @return void
		 */
		public static function install_tasks_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::tasks_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				task_id CHAR(36) NOT NULL,
				client_id BIGINT(20) UNSIGNED NOT NULL,
				skill_id VARCHAR(60) NOT NULL,
				state VARCHAR(20) NOT NULL DEFAULT 'submitted',
				idempotency_key VARCHAR(128) DEFAULT NULL,
				request_payload LONGTEXT NOT NULL,
				artifacts LONGTEXT DEFAULT NULL,
				sca_redirect_url TEXT DEFAULT NULL,
				push_url VARCHAR(2048) DEFAULT NULL,
				push_secret_hash CHAR(64) DEFAULT NULL,
				push_secret VARCHAR(255) DEFAULT NULL,
				redsys_order_id VARCHAR(20) DEFAULT NULL,
				wc_order_id BIGINT(20) UNSIGNED DEFAULT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				expires_at DATETIME NOT NULL,
				last_event_seq INT UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_task_id (task_id),
				UNIQUE KEY uniq_client_idem (client_id, idempotency_key),
				KEY idx_state_expires (state, expires_at),
				KEY idx_redsys_order (redsys_order_id),
				KEY idx_wc_order (wc_order_id),
				KEY idx_skill (skill_id)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_a2a_audit_log table.
		 *
		 * Append-only. Admin UI never offers edit/delete; cron prunes by
		 * retention policy. Raw payloads are NOT stored — only a SHA-256
		 * hash and a sanitized summary.
		 *
		 * @return void
		 */
		public static function install_audit_log_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::audit_log_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				ts DATETIME(6) NOT NULL,
				client_id BIGINT(20) UNSIGNED DEFAULT NULL,
				task_id CHAR(36) DEFAULT NULL,
				skill_id VARCHAR(60) DEFAULT NULL,
				jsonrpc_method VARCHAR(60) DEFAULT NULL,
				ip VARCHAR(45) DEFAULT NULL,
				user_agent VARCHAR(255) DEFAULT NULL,
				scopes_presented TEXT DEFAULT NULL,
				http_status SMALLINT UNSIGNED DEFAULT NULL,
				jsonrpc_error INT DEFAULT NULL,
				duration_ms INT UNSIGNED DEFAULT NULL,
				security_event TINYINT(1) NOT NULL DEFAULT 0,
				event_type VARCHAR(40) DEFAULT NULL,
				payload_hash CHAR(64) DEFAULT NULL,
				payload_summary TEXT DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY idx_ts (ts),
				KEY idx_client_ts (client_id, ts),
				KEY idx_task (task_id),
				KEY idx_security (security_event, ts),
				KEY idx_event_type (event_type)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_a2a_rate_buckets table.
		 *
		 * Composite primary key (client_id, bucket_key) so a single
		 * INSERT … ON DUPLICATE KEY UPDATE increments the counter
		 * atomically per (client, time window). Cron purges entries
		 * older than seven days.
		 *
		 * @return void
		 */
		public static function install_rate_buckets_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::rate_buckets_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				client_id BIGINT(20) UNSIGNED NOT NULL,
				bucket_key VARCHAR(40) NOT NULL,
				count INT UNSIGNED NOT NULL DEFAULT 0,
				amount_total BIGINT UNSIGNED NOT NULL DEFAULT 0,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (client_id, bucket_key),
				KEY idx_bucket (bucket_key)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Lazy-load wp-admin/includes/upgrade.php so dbDelta is available.
		 *
		 * @return bool
		 */
		private static function load_dbdelta(): bool {
			if ( function_exists( 'dbDelta' ) ) {
				return true;
			}
			$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
			if ( ! file_exists( $upgrade ) ) {
				return false;
			}
			require_once $upgrade;
			return function_exists( 'dbDelta' );
		}

		/**
		 * Ensure default options exist. A2A starts disabled on existing
		 * sites: a merchant must consciously opt in from the admin tab.
		 *
		 * @return void
		 */
		private static function ensure_default_options(): void {
			if ( false === get_option( self::ENABLED_OPTION, false ) ) {
				update_option( self::ENABLED_OPTION, 'no', true );
			}
		}

		/**
		 * Whether A2A is enabled on this site.
		 *
		 * @return bool
		 */
		public static function is_a2a_enabled(): bool {
			return 'yes' === get_option( self::ENABLED_OPTION, 'no' );
		}

		/**
		 * A2A clients table.
		 *
		 * @return string
		 */
		public static function clients_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_a2a_clients';
		}

		/**
		 * A2A tasks table.
		 *
		 * @return string
		 */
		public static function tasks_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_a2a_tasks';
		}

		/**
		 * A2A audit log table.
		 *
		 * @return string
		 */
		public static function audit_log_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_a2a_audit_log';
		}

		/**
		 * A2A rate-limit buckets table.
		 *
		 * @return string
		 */
		public static function rate_buckets_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_a2a_rate_buckets';
		}

		/**
		 * Map of table identifier => installer callback. Used by stores
		 * implementing the ensure_table() self-healing pattern.
		 *
		 * @return array<string,array{0:callable():string,1:callable():void}>
		 */
		public static function table_installers(): array {
			return array(
				'clients'      => array(
					array( __CLASS__, 'clients_table' ),
					array( __CLASS__, 'install_clients_schema' ),
				),
				'tasks'        => array(
					array( __CLASS__, 'tasks_table' ),
					array( __CLASS__, 'install_tasks_schema' ),
				),
				'audit_log'    => array(
					array( __CLASS__, 'audit_log_table' ),
					array( __CLASS__, 'install_audit_log_schema' ),
				),
				'rate_buckets' => array(
					array( __CLASS__, 'rate_buckets_table' ),
					array( __CLASS__, 'install_rate_buckets_schema' ),
				),
			);
		}
	}

endif;
