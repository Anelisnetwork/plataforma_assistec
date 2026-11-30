<?php
/**
 * Counter-based rate limiter for the A2A surface.
 *
 * Three rolling windows per client: minute, hour, day. Each window is
 * a row in `redsys_a2a_rate_buckets` keyed by `(client_id, bucket_key)`
 * where `bucket_key` is a deterministic string built from the current
 * UTC time (`min:YYYYMMDDhhmm`, `hour:YYYYMMDDhh`, `day:YYYYMMDD`). The
 * primary key lets us run a single `INSERT ... ON DUPLICATE KEY UPDATE`
 * per hit, atomic at the row level — no transient TTL races and no
 * dependence on WP transients (forbidden in this project).
 *
 * The limiter tracks both `count` (number of calls in the window) and
 * `amount_total` (sum of monetary amounts in cents) so payments-related
 * skills can enforce a "max EUR per 24h per client" gate the same way
 * they enforce "max N calls per hour".
 *
 * Garbage collection is delegated to the hourly cron in
 * `Redsys_A2A_Cron::run()` — anything older than 7 days is deleted.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Rate_Limiter' ) ) :

	/**
	 * Class Redsys_A2A_Rate_Limiter
	 */
	final class Redsys_A2A_Rate_Limiter {

		const WINDOW_MINUTE = 'min';
		const WINDOW_HOUR   = 'hour';
		const WINDOW_DAY    = 'day';

		/**
		 * Per-request cache flag for ensure_table().
		 *
		 * @var bool
		 */
		private static $table_ready = false;

		/**
		 * Whether the bucket table exists; create it if not.
		 *
		 * @return bool
		 */
		public static function ensure_table(): bool {
			if ( self::$table_ready ) {
				return true;
			}
			if ( ! class_exists( 'Redsys_A2A_Installer' ) ) {
				return false;
			}
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
				return false;
			}
			$table = Redsys_A2A_Installer::rate_buckets_table();
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( ! is_string( $found ) || $found !== $table ) {
				Redsys_A2A_Installer::install_rate_buckets_schema();
			}
			self::$table_ready = true;
			return true;
		}

		/**
		 * Build the deterministic bucket key for the current request.
		 *
		 * @param string $window 'min'|'hour'|'day'.
		 * @param int    $now    Unix timestamp; defaults to the current time.
		 * @return string
		 */
		public static function bucket_key_for( string $window, int $now = 0 ): string {
			$now = $now > 0 ? $now : time();
			switch ( $window ) {
				case self::WINDOW_MINUTE:
					return 'min:' . gmdate( 'YmdHi', $now );
				case self::WINDOW_HOUR:
					return 'hour:' . gmdate( 'YmdH', $now );
				case self::WINDOW_DAY:
					return 'day:' . gmdate( 'Ymd', $now );
			}
			return 'min:' . gmdate( 'YmdHi', $now );
		}

		/**
		 * Increment one bucket atomically. Returns the new count, or 0
		 * when the underlying $wpdb does not support `query()` (test mocks).
		 *
		 * Use this when you have decided the call should consume budget.
		 * For a non-mutating peek use `current_count()` / `current_amount()`.
		 *
		 * @param int    $client_id    Internal a2a_clients.id.
		 * @param string $window       Window key ('min'|'hour'|'day').
		 * @param int    $amount_cents Optional money amount in cents to add.
		 * @return int New count after the increment.
		 */
		public static function increment( int $client_id, string $window, int $amount_cents = 0 ): int {
			self::ensure_table();
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'query' ) ) {
				return 0;
			}
			$table  = Redsys_A2A_Installer::rate_buckets_table();
			$bucket = self::bucket_key_for( $window );
			$now    = current_time( 'mysql', true );

			$sql      = "INSERT INTO {$table} (client_id, bucket_key, count, amount_total, updated_at) VALUES (%d, %s, 1, %d, %s) ON DUPLICATE KEY UPDATE count = count + 1, amount_total = amount_total + %d, updated_at = %s"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$prepared = $wpdb->prepare( $sql, $client_id, $bucket, max( 0, $amount_cents ), $now, max( 0, $amount_cents ), $now ); // phpcs:ignore WordPress.DB.PreparedSQL
			$wpdb->query( $prepared ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

			return self::current_count( $client_id, $window );
		}

		/**
		 * Current count for a (client, window) tuple. Returns 0 when the
		 * bucket does not exist yet.
		 *
		 * @param int    $client_id Client id.
		 * @param string $window    Window.
		 * @return int
		 */
		public static function current_count( int $client_id, string $window ): int {
			self::ensure_table();
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
				return 0;
			}
			$table  = Redsys_A2A_Installer::rate_buckets_table();
			$bucket = self::bucket_key_for( $window );
			$sql    = "SELECT count FROM {$table} WHERE client_id = %d AND bucket_key = %s LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$value  = $wpdb->get_var( $wpdb->prepare( $sql, $client_id, $bucket ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return (int) $value;
		}

		/**
		 * Current amount_total (cents) for a (client, window) tuple.
		 *
		 * @param int    $client_id Client id.
		 * @param string $window    Window.
		 * @return int
		 */
		public static function current_amount( int $client_id, string $window ): int {
			self::ensure_table();
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
				return 0;
			}
			$table  = Redsys_A2A_Installer::rate_buckets_table();
			$bucket = self::bucket_key_for( $window );
			$sql    = "SELECT amount_total FROM {$table} WHERE client_id = %d AND bucket_key = %s LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$value  = $wpdb->get_var( $wpdb->prepare( $sql, $client_id, $bucket ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return (int) $value;
		}

		/**
		 * Non-mutating check: would another call still fit inside the
		 * limit? `null` for a limit means "no cap".
		 *
		 * @param int      $client_id  Client id.
		 * @param string   $window     Window.
		 * @param int|null $max_count  Optional max count for this window.
		 * @param int|null $max_amount Optional max cents for this window.
		 * @param int      $about_to_add_cents Pending amount that will be added on hit.
		 * @return array{allowed: bool, reason: string|null, count: int, amount: int}
		 */
		public static function check( int $client_id, string $window, ?int $max_count, ?int $max_amount = null, int $about_to_add_cents = 0 ): array {
			$count  = self::current_count( $client_id, $window );
			$amount = self::current_amount( $client_id, $window );

			if ( null !== $max_count && $count + 1 > $max_count ) {
				return array(
					'allowed' => false,
					'reason'  => 'count_exceeded',
					'count'   => $count,
					'amount'  => $amount,
				);
			}
			if ( null !== $max_amount && $amount + max( 0, $about_to_add_cents ) > $max_amount ) {
				return array(
					'allowed' => false,
					'reason'  => 'amount_exceeded',
					'count'   => $count,
					'amount'  => $amount,
				);
			}
			return array(
				'allowed' => true,
				'reason'  => null,
				'count'   => $count,
				'amount'  => $amount,
			);
		}

		/**
		 * Reset all buckets for one client. Admin-only operation used
		 * after a manual revoke/rotate.
		 *
		 * @param int $client_id Client id.
		 * @return bool
		 */
		public static function reset_client( int $client_id ): bool {
			self::ensure_table();
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'delete' ) ) {
				return false;
			}
			$result = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_A2A_Installer::rate_buckets_table(),
				array( 'client_id' => $client_id ),
				array( '%d' )
			);
			return false !== $result;
		}
	}

endif;
