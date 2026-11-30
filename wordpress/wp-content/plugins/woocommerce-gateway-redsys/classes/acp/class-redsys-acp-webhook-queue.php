<?php
/**
 * Persistent FIFO queue for outbound webhook deliveries.
 *
 * Each row represents one delivery attempt unit. The dispatcher enqueues a
 * row whenever an internal hook fires, and the worker drains
 * `pending_due()` on a 1-minute schedule (Action Scheduler if available, else
 * the custom WP-Cron `redsys_acp_minute` interval).
 *
 * Self-healing pattern: every public CRUD method calls ensure_table() first,
 * recreating the table on demand if it has gone missing.
 *
 * Backoff (exponential, 6 attempts max): 1m, 5m, 30m, 2h, 6h, 24h. After the
 * sixth attempt the row is marked `failed` and ignored by the worker until an
 * admin manually retries it.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Webhook_Queue' ) ) :

	/**
	 * Class Redsys_ACP_Webhook_Queue
	 */
	final class Redsys_ACP_Webhook_Queue {

		const MAX_ATTEMPTS = 6;
		const BACKOFF      = array( 60, 300, 1800, 7200, 21600, 86400 );

		const STATUS_PENDING   = 'pending';
		const STATUS_DELIVERED = 'delivered';
		const STATUS_FAILED    = 'failed';

		/**
		 * Per-request cache flag for ensure_table().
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
			if ( class_exists( 'Redsys_ACP_Installer' ) ) {
				return Redsys_ACP_Installer::webhook_queue_table();
			}
			global $wpdb;
			return $wpdb->prefix . 'redsys_acp_webhook_queue';
		}

		/**
		 * Whether the underlying table currently exists in the database.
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
		 * Make sure the table exists, recreating it on demand if not.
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
			if ( class_exists( 'Redsys_ACP_Installer' ) ) {
				Redsys_ACP_Installer::install_webhook_queue_schema();
			}
			self::$table_ready = self::table_exists();
			return self::$table_ready;
		}

		/**
		 * Push one delivery attempt onto the queue.
		 *
		 * Generates a uuidv4 event id at insert time so the dispatcher can
		 * include it as `X-ACP-Event-Id` and the receiving agent can
		 * deduplicate retries.
		 *
		 * @param int    $webhook_id Webhook subscription id.
		 * @param string $event_type Event type identifier.
		 * @param array  $payload    Decoded payload (will be JSON-encoded).
		 * @return int Inserted row id, or 0 on failure.
		 */
		public static function enqueue( int $webhook_id, string $event_type, array $payload ): int {
			global $wpdb;
			if ( $webhook_id <= 0 || '' === $event_type || ! self::ensure_table() ) {
				return 0;
			}

			$encoded = wp_json_encode( $payload );

			$result = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'webhook_id'      => $webhook_id,
					'event_type'      => $event_type,
					'event_id'        => 'evt_' . self::uuidv4(),
					'payload'         => $encoded ? $encoded : '{}',
					'attempt_count'   => 0,
					'next_attempt_at' => current_time( 'mysql', true ),
					'status'          => self::STATUS_PENDING,
					'created_at'      => current_time( 'mysql', true ),
					'updated_at'      => current_time( 'mysql', true ),
				),
				array( '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
			);
			if ( false === $result ) {
				return 0;
			}
			return (int) $wpdb->insert_id;
		}

		/**
		 * Fetch up to $batch pending rows whose next_attempt_at is in the
		 * past. Caller is responsible for marking each row as delivered or
		 * failed via the matching helpers.
		 *
		 * @param int $batch Max rows.
		 * @return array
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
					self::STATUS_PENDING,
					current_time( 'mysql', true ),
					$batch
				)
			);
			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Count of rows still waiting to be delivered (any status==pending).
		 *
		 * @return int
		 */
		public static function pending_count(): int {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return 0;
			}
			$value = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE status = %s', self::STATUS_PENDING ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return (int) $value;
		}

		/**
		 * Count of rows that exhausted their attempts and are sitting on
		 * `failed`. Useful for the admin dashboard widget.
		 *
		 * @return int
		 */
		public static function failed_count(): int {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return 0;
			}
			$value = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE status = %s', self::STATUS_FAILED ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return (int) $value;
		}

		/**
		 * Mark a queued row as delivered.
		 *
		 * @param int $id            Row id.
		 * @param int $response_code HTTP status code returned by the agent.
		 * @return void
		 */
		public static function mark_delivered( int $id, int $response_code ): void {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return;
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'status'             => self::STATUS_DELIVERED,
					'last_response_code' => $response_code,
					'last_error'         => null,
					'updated_at'         => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%s', '%d', '%s', '%s' ),
				array( '%d' )
			);
		}

		/**
		 * Increment attempt_count on a row. If it has reached MAX_ATTEMPTS
		 * the status is flipped to `failed`; otherwise next_attempt_at is
		 * pushed back according to BACKOFF.
		 *
		 * @param int    $id            Row id.
		 * @param int    $response_code HTTP status code (or 0 on transport failure).
		 * @param string $error         Short error description.
		 * @return void
		 */
		public static function mark_attempt_failed( int $id, int $response_code, string $error ): void {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return;
			}
			$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT attempt_count FROM ' . self::table() . ' WHERE id = %d', $id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			if ( ! $row ) {
				return;
			}
			$attempts = (int) $row->attempt_count + 1;
			$is_final = $attempts >= self::MAX_ATTEMPTS;

			$last_slot = count( self::BACKOFF ) - 1;
			$delay     = (int) self::BACKOFF[ min( $attempts - 1, $last_slot ) ];
			$next_at   = gmdate( 'Y-m-d H:i:s', time() + $delay );
			$new_state = $is_final ? self::STATUS_FAILED : self::STATUS_PENDING;

			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'status'             => $new_state,
					'attempt_count'      => $attempts,
					'next_attempt_at'    => $next_at,
					'last_response_code' => $response_code,
					'last_error'         => self::truncate_error( $error ),
					'updated_at'         => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%s', '%d', '%s', '%d', '%s', '%s' ),
				array( '%d' )
			);
		}

		/**
		 * Force a non-retryable failure (used when the response code is
		 * permanent, e.g. 404 / 410, so we do not waste backoff slots).
		 *
		 * @param int    $id            Row id.
		 * @param int    $response_code HTTP status code.
		 * @param string $error         Short error description.
		 * @return void
		 */
		public static function mark_failed( int $id, int $response_code, string $error ): void {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return;
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'status'             => self::STATUS_FAILED,
					'attempt_count'      => self::MAX_ATTEMPTS,
					'last_response_code' => $response_code,
					'last_error'         => self::truncate_error( $error ),
					'updated_at'         => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%s', '%d', '%d', '%s', '%s' ),
				array( '%d' )
			);
		}

		/**
		 * Re-queue a failed row for an immediate retry.
		 *
		 * @param int $id Row id.
		 * @return bool
		 */
		public static function retry( int $id ): bool {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return false;
			}
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'status'          => self::STATUS_PENDING,
					'attempt_count'   => 0,
					'next_attempt_at' => current_time( 'mysql', true ),
					'last_error'      => null,
					'updated_at'      => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%s', '%d', '%s', '%s', '%s' ),
				array( '%d' )
			);
			return false !== $result;
		}

		/**
		 * Generate an RFC 4122 v4 UUID.
		 *
		 * @return string
		 */
		private static function uuidv4(): string {
			$data    = function_exists( 'random_bytes' ) ? random_bytes( 16 ) : openssl_random_pseudo_bytes( 16 );
			$data[6] = chr( ( ord( $data[6] ) & 0x0f ) | 0x40 );
			$data[8] = chr( ( ord( $data[8] ) & 0x3f ) | 0x80 );
			return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $data ), 4 ) );
		}

		/**
		 * Limit `last_error` to a column-friendly length so a pathological
		 * upstream never bloats a queue row.
		 *
		 * @param string $error Raw error string.
		 * @return string
		 */
		private static function truncate_error( string $error ): string {
			if ( strlen( $error ) <= 1000 ) {
				return $error;
			}
			return substr( $error, 0, 997 ) . '...';
		}
	}

endif;
