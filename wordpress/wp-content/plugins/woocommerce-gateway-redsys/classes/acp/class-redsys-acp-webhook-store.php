<?php
/**
 * Persistent store for outbound webhook subscriptions.
 *
 * Each row in {prefix}redsys_acp_webhooks is a delivery target registered
 * either via the REST endpoint (`POST /redsys-acp/v1/webhooks`) or by the
 * merchant from the admin UI. The shared secret is intentionally stored in
 * cleartext: it is HMAC material we need verbatim to sign every payload.
 *
 * The store implements the self-healing table pattern: every public CRUD
 * method calls ensure_table() first, so a missing table (after a partial
 * restore, a revoked CREATE TABLE permission during the upgrade window, or
 * any other accident) is recreated on demand instead of throwing.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Webhook_Store' ) ) :

	/**
	 * Class Redsys_ACP_Webhook_Store
	 */
	final class Redsys_ACP_Webhook_Store {

		/**
		 * Per-request cache flag indicating that ensure_table() has already
		 * verified (or recreated) the underlying MySQL table.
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
				return Redsys_ACP_Installer::webhooks_table();
			}
			global $wpdb;
			return $wpdb->prefix . 'redsys_acp_webhooks';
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
				Redsys_ACP_Installer::install_webhooks_schema();
			}
			self::$table_ready = self::table_exists();
			return self::$table_ready;
		}

		/**
		 * Insert a new webhook subscription.
		 *
		 * @param string      $provider_id Provider id that owns the subscription.
		 * @param string      $url         Endpoint URL (validated upstream).
		 * @param string      $secret      Shared HMAC secret.
		 * @param array       $events      List of event types this webhook accepts.
		 * @param string|null $description Human-readable description.
		 * @return int Inserted id, or 0 on failure.
		 */
		public static function create( string $provider_id, string $url, string $secret, array $events, ?string $description = null ): int {
			global $wpdb;

			if ( '' === $provider_id || '' === $url || '' === $secret ) {
				return 0;
			}
			if ( ! self::ensure_table() ) {
				return 0;
			}

			$events_json = wp_json_encode( array_values( array_unique( array_map( 'strval', $events ) ) ) );

			$result = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'provider_id' => $provider_id,
					'url'         => $url,
					'secret'      => $secret,
					'events'      => $events_json ? $events_json : '[]',
					'enabled'     => 1,
					'description' => null === $description ? null : (string) $description,
					'created_at'  => current_time( 'mysql', true ),
					'updated_at'  => current_time( 'mysql', true ),
				),
				array( '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
			);

			if ( false === $result ) {
				return 0;
			}
			return (int) $wpdb->insert_id;
		}

		/**
		 * Update a subset of columns on an existing webhook.
		 *
		 * Accepted keys: url, secret, events (array), enabled (bool|int),
		 * description, provider_id. Anything else is ignored.
		 *
		 * @param int   $id   Webhook id.
		 * @param array $data Updated columns.
		 * @return bool
		 */
		public static function update( int $id, array $data ): bool {
			global $wpdb;
			if ( $id <= 0 || empty( $data ) || ! self::ensure_table() ) {
				return false;
			}

			$columns = array();
			$formats = array();

			if ( array_key_exists( 'url', $data ) ) {
				$columns['url'] = (string) $data['url'];
				$formats[]      = '%s';
			}
			if ( array_key_exists( 'secret', $data ) ) {
				$columns['secret'] = (string) $data['secret'];
				$formats[]         = '%s';
			}
			if ( array_key_exists( 'events', $data ) ) {
				$events            = is_array( $data['events'] ) ? $data['events'] : array();
				$encoded           = wp_json_encode( array_values( array_unique( array_map( 'strval', $events ) ) ) );
				$columns['events'] = $encoded ? $encoded : '[]';
				$formats[]         = '%s';
			}
			if ( array_key_exists( 'enabled', $data ) ) {
				$columns['enabled'] = (int) ( $data['enabled'] ? 1 : 0 );
				$formats[]          = '%d';
			}
			if ( array_key_exists( 'description', $data ) ) {
				$columns['description'] = null === $data['description'] ? null : (string) $data['description'];
				$formats[]              = '%s';
			}
			if ( array_key_exists( 'provider_id', $data ) ) {
				$columns['provider_id'] = (string) $data['provider_id'];
				$formats[]              = '%s';
			}

			if ( empty( $columns ) ) {
				return false;
			}

			$columns['updated_at'] = current_time( 'mysql', true );
			$formats[]             = '%s';

			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				$columns,
				array( 'id' => $id ),
				$formats,
				array( '%d' )
			);
			return false !== $result;
		}

		/**
		 * Delete a webhook by id.
		 *
		 * @param int $id Webhook id.
		 * @return bool
		 */
		public static function delete( int $id ): bool {
			global $wpdb;
			if ( $id <= 0 || ! self::ensure_table() ) {
				return false;
			}
			$result = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array( 'id' => $id ),
				array( '%d' )
			);
			return false !== $result && $result > 0;
		}

		/**
		 * Fetch a single webhook by id.
		 *
		 * @param int $id Webhook id.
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
			return $row ? self::hydrate( $row ) : null;
		}

		/**
		 * Webhooks owned by a given provider.
		 *
		 * @param string $provider_id   Provider id.
		 * @param bool   $only_enabled  When true, exclude disabled rows.
		 * @return array
		 */
		public static function list_for_provider( string $provider_id, bool $only_enabled = true ): array {
			global $wpdb;
			if ( '' === $provider_id || ! self::ensure_table() ) {
				return array();
			}
			$sql = 'SELECT * FROM ' . self::table() . ' WHERE provider_id = %s';
			if ( $only_enabled ) {
				$sql .= ' AND enabled = 1';
			}
			$sql .= ' ORDER BY id ASC';
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( $sql, $provider_id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return is_array( $rows ) ? array_map( array( __CLASS__, 'hydrate' ), $rows ) : array();
		}

		/**
		 * Webhooks subscribed to a given event type. Optionally constrained
		 * to a single provider (caller passes provider when fan-out has been
		 * resolved upstream).
		 *
		 * The events column stores a JSON array; we filter with a simple
		 * LIKE for portability and apply a strict in-PHP filter on the way
		 * out so a substring match cannot slip in.
		 *
		 * @param string      $event_type   Event id.
		 * @param string|null $provider_id  Optional provider id.
		 * @return array
		 */
		public static function list_for_event( string $event_type, ?string $provider_id = null ): array {
			global $wpdb;
			if ( '' === $event_type || ! self::ensure_table() ) {
				return array();
			}

			$like = '%"' . $wpdb->esc_like( $event_type ) . '"%';
			$args = array( $like );
			$sql  = 'SELECT * FROM ' . self::table() . ' WHERE enabled = 1 AND events LIKE %s';
			if ( null !== $provider_id && '' !== $provider_id ) {
				$sql   .= ' AND provider_id = %s';
				$args[] = $provider_id;
			}
			$sql .= ' ORDER BY id ASC';

			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( $sql, $args ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			$rows = is_array( $rows ) ? array_map( array( __CLASS__, 'hydrate' ), $rows ) : array();

			// Strict filter: reject rows whose decoded events array does not
			// actually contain $event_type (LIKE is permissive).
			return array_values(
				array_filter(
					$rows,
					static function ( $row ) use ( $event_type ) {
						return is_array( $row->events ) && in_array( $event_type, $row->events, true );
					}
				)
			);
		}

		/**
		 * Page through every registered webhook (admin UI).
		 *
		 * @param int $limit Max rows to return.
		 * @return array
		 */
		public static function list_all( int $limit = 100 ): array {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return array();
			}
			$limit = max( 1, min( 500, $limit ) );
			$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC LIMIT %d', $limit ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return is_array( $rows ) ? array_map( array( __CLASS__, 'hydrate' ), $rows ) : array();
		}

		/**
		 * Decode the events JSON column on a row coming from the database.
		 *
		 * @param object $row Raw row.
		 * @return object
		 */
		private static function hydrate( $row ): object {
			// Idempotent: leave an already-decoded events array alone so a
			// shared row passed through the strict filter twice (first per
			// event, then per provider) does not get nuked on the second
			// pass.
			if ( ! isset( $row->events ) ) {
				$row->events = array();
			} elseif ( is_string( $row->events ) ) {
				$decoded     = json_decode( $row->events, true );
				$row->events = is_array( $decoded ) ? array_values( array_map( 'strval', $decoded ) ) : array();
			} elseif ( ! is_array( $row->events ) ) {
				$row->events = array();
			}
			$row->enabled = isset( $row->enabled ) ? (int) $row->enabled : 0;
			return $row;
		}
	}

endif;
