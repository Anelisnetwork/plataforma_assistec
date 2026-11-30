<?php
/**
 * UCP webhook subscription store.
 *
 * Mirror of Redsys_ACP_Webhook_Store backed by `wp_redsys_ucp_webhooks`.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Webhook_Store' ) ) :

	/**
	 * Class Redsys_UCP_Webhook_Store
	 */
	final class Redsys_UCP_Webhook_Store {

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
			return Redsys_UCP_Installer::webhooks_table();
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
			Redsys_UCP_Installer::install_webhooks_schema();
			self::$table_ready = self::table_exists();
			return self::$table_ready;
		}

		/**
		 * Create a new subscription.
		 *
		 * @param array $args Subscription data.
		 * @return int Inserted id, 0 on failure.
		 */
		public static function create( array $args ): int {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return 0;
			}
			$row    = array(
				'client_id'   => isset( $args['client_id'] ) ? (string) $args['client_id'] : '',
				'url'         => isset( $args['url'] ) ? (string) $args['url'] : '',
				'secret'      => isset( $args['secret'] ) ? (string) $args['secret'] : wp_generate_password( 64, true, true ),
				'events'      => wp_json_encode( isset( $args['events'] ) && is_array( $args['events'] ) ? array_values( $args['events'] ) : array() ),
				'enabled'     => empty( $args['enabled'] ) ? 0 : 1,
				'description' => isset( $args['description'] ) ? sanitize_text_field( (string) $args['description'] ) : null,
				'created_at'  => current_time( 'mysql', true ),
				'updated_at'  => current_time( 'mysql', true ),
			);
			$result = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				$row,
				array( '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
			);
			return false !== $result ? (int) $wpdb->insert_id : 0;
		}

		/**
		 * Look up a single subscription by id.
		 *
		 * @param int $id Subscription id.
		 * @return object|null
		 */
		public static function get( int $id ): ?object {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return null;
			}
			$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d LIMIT 1', $id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return $row ? $row : null;
		}

		/**
		 * Subscriptions matching an event (and optionally a client).
		 *
		 * @param string      $event_type Event id.
		 * @param string|null $client_id  Client id filter.
		 * @return array<int,object>
		 */
		public static function list_for_event( string $event_type, ?string $client_id = null ): array {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return array();
			}
			$rows = $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' WHERE enabled = 1' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			if ( ! is_array( $rows ) ) {
				return array();
			}
			$out = array();
			foreach ( $rows as $row ) {
				if ( null !== $client_id && '' !== $client_id ) {
					if ( '' !== (string) $row->client_id && (string) $row->client_id !== $client_id ) {
						continue;
					}
				}
				$events = json_decode( (string) $row->events, true );
				$events = is_array( $events ) ? $events : array();
				if ( empty( $events ) || in_array( '*', $events, true ) || in_array( $event_type, $events, true ) ) {
					$out[] = $row;
				}
			}
			return $out;
		}

		/**
		 * List every subscription (admin UI).
		 *
		 * @return array<int,object>
		 */
		public static function list_all(): array {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return array();
			}
			$rows = $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY created_at DESC' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Toggle the enabled flag.
		 *
		 * @param int  $id      Subscription id.
		 * @param bool $enabled True to enable.
		 * @return bool
		 */
		public static function set_enabled( int $id, bool $enabled ): bool {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return false;
			}
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'enabled'    => $enabled ? 1 : 0,
					'updated_at' => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%d', '%s' ),
				array( '%d' )
			);
			return false !== $result;
		}

		/**
		 * Delete a subscription.
		 *
		 * @param int $id Subscription id.
		 * @return bool
		 */
		public static function delete( int $id ): bool {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return false;
			}
			return false !== $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array( 'id' => $id ),
				array( '%d' )
			);
		}
	}

endif;
