<?php
/**
 * Periodic maintenance for the A2A surface.
 *
 * Schedules a single hourly action (`redsys_a2a_cleanup`) that:
 *   - Marks pending or working tasks past their `expires_at` as failed.
 *   - Purges old completed/failed/canceled tasks beyond the retention
 *     window so the table does not grow unbounded.
 *   - Drops rate-limit buckets older than seven days (counters are only
 *     consulted within their own window, anything older is dead weight).
 *   - Trims audit log rows beyond the configured retention.
 *
 * Stores get cleaned in Phase 1 only at the schema level. Concrete purge
 * SQL lives here, gated by feature checks so the cron survives even before
 * the rest of the A2A code is wired up.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Cron' ) ) :

	/**
	 * Class Redsys_A2A_Cron
	 */
	final class Redsys_A2A_Cron {

		const HOOK = 'redsys_a2a_cleanup';

		const RETENTION_TASKS_OPTION = 'redsys_a2a_task_retention_days';
		const RETENTION_AUDIT_OPTION = 'redsys_a2a_audit_retention_days';

		const DEFAULT_TASK_RETENTION_DAYS  = 90;
		const DEFAULT_AUDIT_RETENTION_DAYS = 180;

		/**
		 * Wire the cron schedule and the action handler.
		 *
		 * @return void
		 */
		public static function init(): void {
			add_action( 'init', array( __CLASS__, 'maybe_schedule' ) );
			add_action( self::HOOK, array( __CLASS__, 'run' ) );
		}

		/**
		 * Schedule the cleanup hourly if it is not scheduled already.
		 *
		 * @return void
		 */
		public static function maybe_schedule(): void {
			if ( ! function_exists( 'wp_next_scheduled' ) || ! function_exists( 'wp_schedule_event' ) ) {
				return;
			}
			if ( wp_next_scheduled( self::HOOK ) ) {
				return;
			}
			wp_schedule_event( time() + 600, 'hourly', self::HOOK );
		}

		/**
		 * Drop the scheduled action. Invoked from the installer's
		 * deactivate() callback.
		 *
		 * @return void
		 */
		public static function unschedule(): void {
			if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
				wp_clear_scheduled_hook( self::HOOK );
			}
		}

		/**
		 * One-shot cleanup pass. Safe to invoke from CLI for testing.
		 *
		 * @return void
		 */
		public static function run(): void {
			if ( ! class_exists( 'Redsys_A2A_Installer' ) ) {
				return;
			}
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'query' ) ) {
				return;
			}

			$now = current_time( 'mysql', true );

			$tasks = Redsys_A2A_Installer::tasks_table();
			// Expire non-terminal tasks past their TTL. Terminal states are
			// left alone so the audit chain stays intact.
			try {
				$sql = "UPDATE {$tasks} SET state = 'failed', updated_at = %s, last_event_seq = last_event_seq + 1 WHERE state IN ('submitted','working','input-required') AND expires_at < %s"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
				$wpdb->query( $wpdb->prepare( $sql, $now, $now ) );
			} catch ( \Throwable $e ) {
				unset( $e );
			}

			$task_retention  = max( 1, (int) get_option( self::RETENTION_TASKS_OPTION, self::DEFAULT_TASK_RETENTION_DAYS ) );
			$audit_retention = max( 1, (int) get_option( self::RETENTION_AUDIT_OPTION, self::DEFAULT_AUDIT_RETENTION_DAYS ) );

			$day           = defined( 'DAY_IN_SECONDS' ) ? DAY_IN_SECONDS : 86400;
			$tasks_cutoff  = gmdate( 'Y-m-d H:i:s', time() - ( $task_retention * $day ) );
			$audit_cutoff  = gmdate( 'Y-m-d H:i:s', time() - ( $audit_retention * $day ) );
			$bucket_cutoff = gmdate( 'Y-m-d H:i:s', time() - ( 7 * $day ) );

			try {
				$sql = "DELETE FROM {$tasks} WHERE state IN ('completed','failed','canceled') AND updated_at < %s"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
				$wpdb->query( $wpdb->prepare( $sql, $tasks_cutoff ) );
			} catch ( \Throwable $e ) {
				unset( $e );
			}

			$audit = Redsys_A2A_Installer::audit_log_table();
			try {
				$sql = "DELETE FROM {$audit} WHERE ts < %s"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
				$wpdb->query( $wpdb->prepare( $sql, $audit_cutoff ) );
			} catch ( \Throwable $e ) {
				unset( $e );
			}

			$buckets = Redsys_A2A_Installer::rate_buckets_table();
			try {
				$sql = "DELETE FROM {$buckets} WHERE updated_at < %s"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
				$wpdb->query( $wpdb->prepare( $sql, $bucket_cutoff ) );
			} catch ( \Throwable $e ) {
				unset( $e );
			}
		}
	}

endif;
