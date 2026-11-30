<?php
/**
 * ACP session store backed by a custom table.
 *
 * Replaces the slow meta_query lookup of `_acp_checkout_id` with a primary-key
 * lookup against {prefix}redsys_acp_sessions. The legacy meta is still written
 * by Redsys_ACP_Checkout_Service so consumers of older orders keep working.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Session_Store' ) ) :

	/**
	 * Class Redsys_ACP_Session_Store
	 */
	final class Redsys_ACP_Session_Store {

		/**
		 * Per-request cache flag indicating that ensure_table() has already
		 * verified (or created) the underlying MySQL table. Avoids running
		 * SHOW TABLES on every CRUD call.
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
				return Redsys_ACP_Installer::sessions_table();
			}
			global $wpdb;
			return $wpdb->prefix . 'redsys_acp_sessions';
		}

		/**
		 * Detect whether the table exists. Used so the rest of the plugin can
		 * fall back to meta lookups while a migration is pending.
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
		 * Make sure the sessions table exists, creating it on demand if not.
		 *
		 * Hosting can wipe a table between requests (partial backup restore,
		 * migration plugins, revoked CREATE TABLE permissions during the
		 * upgrade window). Rather than failing the request, we re-run the
		 * idempotent dbDelta installer the moment a CRUD operation needs
		 * the table.
		 *
		 * @return bool True when the table is guaranteed to be present.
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
				Redsys_ACP_Installer::install_sessions_schema();
			}
			self::$table_ready = self::table_exists();
			return self::$table_ready;
		}

		/**
		 * Insert (or replace) a session row.
		 *
		 * @param string      $checkout_id  ACP checkout id (primary key).
		 * @param int         $order_id     WooCommerce order id.
		 * @param string|null $provider_id  Optional provider identifier.
		 * @param int         $ttl_minutes  Time-to-live in minutes (default 60).
		 * @return bool
		 */
		public static function create( string $checkout_id, int $order_id, ?string $provider_id = null, int $ttl_minutes = 60 ): bool {
			global $wpdb;

			if ( '' === $checkout_id || $order_id <= 0 ) {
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
					'checkout_id' => $checkout_id,
					'order_id'    => $order_id,
					'status'      => 'pending',
					'provider_id' => $provider_id,
					'expires_at'  => $expires_at,
					'created_at'  => current_time( 'mysql', true ),
					'updated_at'  => current_time( 'mysql', true ),
				),
				array( '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
			);

			return false !== $result;
		}

		/**
		 * Retrieve a session row by checkout id.
		 *
		 * @param string $checkout_id Checkout id.
		 * @return object|null
		 */
		public static function get_by_checkout_id( string $checkout_id ): ?object {
			global $wpdb;
			if ( '' === $checkout_id || ! self::ensure_table() ) {
				return null;
			}
			$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE checkout_id = %s LIMIT 1', $checkout_id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return $row ? $row : null;
		}

		/**
		 * Retrieve the most recent session row for a given order.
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
		 * @param string $checkout_id Checkout id.
		 * @param string $status      New status (pending, completed, expired, canceled, failed).
		 * @return bool
		 */
		public static function update_status( string $checkout_id, string $status ): bool {
			global $wpdb;
			if ( '' === $checkout_id || '' === $status || ! self::ensure_table() ) {
				return false;
			}
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'status'     => $status,
					'updated_at' => current_time( 'mysql', true ),
				),
				array( 'checkout_id' => $checkout_id ),
				array( '%s', '%s' ),
				array( '%s' )
			);
			return false !== $result;
		}

		/**
		 * Extend the TTL of an existing session.
		 *
		 * @param string   $checkout_id      Checkout id.
		 * @param int|null $extra_ttl_minutes Minutes to add from now (default 60).
		 * @return bool
		 */
		public static function touch( string $checkout_id, ?int $extra_ttl_minutes = null ): bool {
			global $wpdb;
			if ( '' === $checkout_id || ! self::ensure_table() ) {
				return false;
			}
			$minutes    = max( 1, (int) ( null === $extra_ttl_minutes ? 60 : $extra_ttl_minutes ) );
			$expires_at = gmdate( 'Y-m-d H:i:s', time() + ( $minutes * MINUTE_IN_SECONDS ) );

			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'expires_at' => $expires_at,
					'updated_at' => current_time( 'mysql', true ),
				),
				array( 'checkout_id' => $checkout_id ),
				array( '%s', '%s' ),
				array( '%s' )
			);
			return false !== $result;
		}

		/**
		 * Delete a session.
		 *
		 * @param string $checkout_id Checkout id.
		 * @return bool
		 */
		public static function delete( string $checkout_id ): bool {
			global $wpdb;
			if ( '' === $checkout_id || ! self::ensure_table() ) {
				return false;
			}
			$result = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array( 'checkout_id' => $checkout_id ),
				array( '%s' )
			);
			return false !== $result;
		}

		/**
		 * Return up to $batch sessions whose expires_at is in the past and which
		 * are still in `pending` status.
		 *
		 * @param int $batch Maximum rows to return (default 50).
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
					'pending',
					current_time( 'mysql', true ),
					$batch
				)
			);
			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Resolve a checkout id to a WooCommerce order id, hitting the table first
		 * and falling back to the legacy meta lookup.
		 *
		 * @param string $checkout_id Checkout id.
		 * @return int Order id, or 0 when not found.
		 */
		public static function order_id_for_checkout( string $checkout_id ): int {
			$row = self::get_by_checkout_id( $checkout_id );
			if ( $row && isset( $row->order_id ) ) {
				return (int) $row->order_id;
			}
			return 0;
		}
	}

endif;
