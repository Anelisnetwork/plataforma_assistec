<?php
/**
 * UCP session store backed by a custom table.
 *
 * Mirrors the design of Redsys_ACP_Session_Store but with a separate table
 * ({prefix}redsys_ucp_sessions) so ACP and UCP do not interfere.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Session_Store' ) ) :

	/**
	 * Class Redsys_UCP_Session_Store
	 */
	final class Redsys_UCP_Session_Store {

		/**
		 * Per-request cache flag.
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
			if ( class_exists( 'Redsys_UCP_Installer' ) ) {
				return Redsys_UCP_Installer::sessions_table();
			}
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_sessions';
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
		 * Make sure the table exists, recreating it on demand.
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
			if ( class_exists( 'Redsys_UCP_Installer' ) ) {
				Redsys_UCP_Installer::install_sessions_schema();
			}
			self::$table_ready = self::table_exists();
			return self::$table_ready;
		}

		/**
		 * Insert (or replace) a session row.
		 *
		 * @param string      $session_id   UCP session id (primary key).
		 * @param int         $order_id     WooCommerce order id.
		 * @param string|null $client_id    OAuth client id (may be null).
		 * @param int|null    $user_id      WP user id (may be null for guests).
		 * @param int         $ttl_minutes  Time-to-live in minutes (default 60).
		 * @return bool
		 */
		public static function create( string $session_id, int $order_id, ?string $client_id = null, ?int $user_id = null, int $ttl_minutes = 60 ): bool {
			global $wpdb;

			if ( '' === $session_id || $order_id <= 0 ) {
				return false;
			}
			if ( ! self::ensure_table() ) {
				return false;
			}

			$ttl_minutes = max( 1, $ttl_minutes );
			$expires_at  = gmdate( 'Y-m-d H:i:s', time() + ( $ttl_minutes * MINUTE_IN_SECONDS ) );

			$result = $wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'session_id' => $session_id,
					'order_id'   => $order_id,
					'status'     => 'incomplete',
					'client_id'  => $client_id,
					'user_id'    => $user_id,
					'expires_at' => $expires_at,
					'created_at' => current_time( 'mysql', true ),
					'updated_at' => current_time( 'mysql', true ),
				),
				array( '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
			);
			return false !== $result;
		}

		/**
		 * Retrieve a session row.
		 *
		 * @param string $session_id Session id.
		 * @return object|null
		 */
		public static function get_by_session_id( string $session_id ): ?object {
			global $wpdb;
			if ( '' === $session_id || ! self::ensure_table() ) {
				return null;
			}
			$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE session_id = %s LIMIT 1', $session_id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return $row ? $row : null;
		}

		/**
		 * Retrieve the latest session row for a given order.
		 *
		 * @param int $order_id Order id.
		 * @return object|null
		 */
		public static function get_by_order_id( int $order_id ): ?object {
			global $wpdb;
			if ( $order_id <= 0 || ! self::ensure_table() ) {
				return null;
			}
			$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE order_id = %d ORDER BY created_at DESC LIMIT 1', $order_id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return $row ? $row : null;
		}

		/**
		 * Update the status of a session.
		 *
		 * @param string $session_id Session id.
		 * @param string $status     New status.
		 * @return bool
		 */
		public static function update_status( string $session_id, string $status ): bool {
			global $wpdb;
			if ( '' === $session_id || '' === $status || ! self::ensure_table() ) {
				return false;
			}
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'status'     => $status,
					'updated_at' => current_time( 'mysql', true ),
				),
				array( 'session_id' => $session_id ),
				array( '%s', '%s' ),
				array( '%s' )
			);
			return false !== $result;
		}

		/**
		 * Resolve a session id to an order id.
		 *
		 * @param string $session_id Session id.
		 * @return int
		 */
		public static function order_id_for_session( string $session_id ): int {
			$row = self::get_by_session_id( $session_id );
			if ( $row && isset( $row->order_id ) ) {
				return (int) $row->order_id;
			}
			return 0;
		}

		/**
		 * Return up to $batch sessions whose expires_at is in the past and
		 * which are still in `incomplete` status.
		 *
		 * @param int $batch Maximum rows to return.
		 * @return array<int,object>
		 */
		public static function get_expired( int $batch = 50 ): array {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return array();
			}
			$batch = max( 1, min( 500, $batch ) );
			$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					'SELECT * FROM ' . self::table() . ' WHERE status = %s AND expires_at <= %s ORDER BY expires_at ASC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL
					'incomplete',
					current_time( 'mysql', true ),
					$batch
				)
			);
			return is_array( $rows ) ? $rows : array();
		}
	}

endif;
