<?php
/**
 * UCP webhook delivery queue.
 *
 * Persistent FIFO with exponential backoff (1m, 5m, 30m, 2h, 6h, 24h) and a
 * maximum of 6 attempts. Mirrors the ACP queue.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Webhook_Queue' ) ) :

	/**
	 * Class Redsys_UCP_Webhook_Queue
	 */
	final class Redsys_UCP_Webhook_Queue {

		const MAX_ATTEMPTS = 6;

		/**
		 * Backoff (in seconds) by attempt number (0-indexed).
		 *
		 * @var array<int,int>
		 */
		private static $backoff = array( 60, 300, 1800, 7200, 21600, 86400 );

		/**
		 * Cached table-ready flag.
		 *
		 * @var bool
		 */
		private static $table_ready = false;

		/**
		 * Resolve the table name.
		 *
		 * @return string
		 */
		public static function table(): string {
			return Redsys_UCP_Installer::webhook_queue_table();
		}

		/**
		 * Whether the table physically exists.
		 *
		 * @return bool
		 */
		public static function table_exists(): bool {
			global $wpdb;
			$table = self::table();
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return is_string( $found ) && $found === $table;
		}

		/**
		 * Lazily create the table if it disappeared.
		 *
		 * @return bool
		 */
		private static function ensure_table(): bool {
			if ( self::$table_ready ) {
				return true;
			}
			if ( self::table_exists() ) {
				self::$table_ready = true;
				return true;
			}
			Redsys_UCP_Installer::install_webhook_queue_schema();
			self::$table_ready = self::table_exists();
			return self::$table_ready;
		}

		/**
		 * Enqueue a delivery row.
		 *
		 * @param int    $webhook_id Subscription id.
		 * @param string $event_type Event identifier.
		 * @param array  $payload    Stored payload (data block).
		 * @return int Inserted id, 0 on failure.
		 */
		public static function enqueue( int $webhook_id, string $event_type, array $payload ): int {
			global $wpdb;
			if ( $webhook_id <= 0 || '' === $event_type || ! self::ensure_table() ) {
				return 0;
			}
			$json   = wp_json_encode( $payload );
			$json   = false === $json ? '{}' : $json;
			$result = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'webhook_id'      => $webhook_id,
					'event_type'      => $event_type,
					'event_id'        => 'evt_' . wp_generate_password( 16, false, false ),
					'payload'         => $json,
					'attempt_count'   => 0,
					'next_attempt_at' => current_time( 'mysql', true ),
					'status'          => 'pending',
					'created_at'      => current_time( 'mysql', true ),
					'updated_at'      => current_time( 'mysql', true ),
				),
				array( '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
			);
			return false !== $result ? (int) $wpdb->insert_id : 0;
		}

		/**
		 * Pending rows whose next_attempt_at has elapsed.
		 *
		 * @param int $batch Maximum rows.
		 * @return array<int,object>
		 */
		public static function pending_due( int $batch = 25 ): array {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return array();
			}
			$batch = max( 1, min( 200, $batch ) );
			$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					'SELECT * FROM ' . self::table() . ' WHERE status = %s AND next_attempt_at <= %s ORDER BY next_attempt_at ASC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL
					'pending',
					current_time( 'mysql', true ),
					$batch
				)
			);
			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Total pending rows.
		 *
		 * @return int
		 */
		public static function pending_count(): int {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return 0;
			}
			return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE status = %s', 'pending' ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
		}

		/**
		 * Mark a row as delivered.
		 *
		 * @param int $id   Row id.
		 * @param int $code HTTP status.
		 * @return void
		 */
		public static function mark_delivered( int $id, int $code ): void {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return;
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'status'             => 'delivered',
					'last_response_code' => $code,
					'updated_at'         => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%s', '%d', '%s' ),
				array( '%d' )
			);
		}

		/**
		 * Permanent failure (no further attempts).
		 *
		 * @param int    $id    Row id.
		 * @param int    $code  HTTP status.
		 * @param string $error Error message.
		 * @return void
		 */
		public static function mark_failed( int $id, int $code, string $error ): void {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return;
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'status'             => 'failed',
					'last_response_code' => $code,
					'last_error'         => $error,
					'updated_at'         => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%s', '%d', '%s', '%s' ),
				array( '%d' )
			);
		}

		/**
		 * Transient failure: reschedule with exponential backoff.
		 *
		 * @param int    $id    Row id.
		 * @param int    $code  HTTP status.
		 * @param string $error Error message.
		 * @return void
		 */
		public static function mark_attempt_failed( int $id, int $code, string $error ): void {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return;
			}
			$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT attempt_count FROM ' . self::table() . ' WHERE id = %d LIMIT 1', $id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			if ( ! $row ) {
				return;
			}
			$next_attempt = (int) $row->attempt_count + 1;
			if ( $next_attempt >= self::MAX_ATTEMPTS ) {
				self::mark_failed( $id, $code, $error . ' (max attempts reached)' );
				return;
			}
			$delay = isset( self::$backoff[ $next_attempt ] ) ? self::$backoff[ $next_attempt ] : end( self::$backoff );
			$next  = gmdate( 'Y-m-d H:i:s', time() + $delay );

			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'attempt_count'      => $next_attempt,
					'next_attempt_at'    => $next,
					'last_response_code' => $code,
					'last_error'         => $error,
					'updated_at'         => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%d', '%s', '%d', '%s', '%s' ),
				array( '%d' )
			);
		}
	}

endif;
