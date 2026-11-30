<?php
/**
 * UCP cart store backed by a custom table.
 *
 * Carts are mutable in-flight shopping containers separate from
 * `Redsys_UCP_Session_Store` (which tracks WooCommerce-backed checkout
 * sessions). Carts hold their entire payload as JSON in `line_items` /
 * `totals` / extension columns; we do NOT mint a draft `WC_Order` until
 * the platform promotes the cart to a checkout session, because the spec
 * explicitly allows long-lived carts that may never reach checkout.
 *
 * Self-healing: every public read/write goes through `ensure_table()`
 * which lazily re-runs `Redsys_UCP_Installer::install_carts_schema()` if
 * the table is missing. Same pattern as `Redsys_UCP_Session_Store` and
 * `Redsys_UCP_Webhook_Store`.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Cart_Store' ) ) :

	/**
	 * Class Redsys_UCP_Cart_Store
	 */
	final class Redsys_UCP_Cart_Store {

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
				return Redsys_UCP_Installer::carts_table();
			}
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_carts';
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
				Redsys_UCP_Installer::install_carts_schema();
			}
			self::$table_ready = self::table_exists();
			return self::$table_ready;
		}

		/**
		 * Persist a new cart row (or replace an existing one with the same
		 * cart_id, which is what the spec calls for on full overwrites).
		 *
		 * @param string $cart_id     Cart id (primary key).
		 * @param array  $data        Associative payload to persist.
		 * @param int    $ttl_minutes TTL in minutes (default 720 = 12h).
		 * @return bool
		 */
		public static function create( string $cart_id, array $data, int $ttl_minutes = 720 ): bool {
			global $wpdb;
			if ( '' === $cart_id || ! self::ensure_table() ) {
				return false;
			}

			$ttl_minutes = max( 1, $ttl_minutes );
			$expires_at  = gmdate( 'Y-m-d H:i:s', time() + ( $ttl_minutes * MINUTE_IN_SECONDS ) );

			$row = self::shape_row( $cart_id, $data, $expires_at );

			$result = $wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				$row,
				array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
			);
			return false !== $result;
		}

		/**
		 * Update fields on an existing cart row. Only the keys present in
		 * `$data` are touched — pass `null` as a value to clear a column.
		 *
		 * Returns false when the cart does not exist.
		 *
		 * @param string $cart_id Cart id.
		 * @param array  $data    Fields to update.
		 * @return bool
		 */
		public static function update( string $cart_id, array $data ): bool {
			global $wpdb;
			if ( '' === $cart_id || ! self::ensure_table() ) {
				return false;
			}
			$existing = self::get( $cart_id );
			if ( null === $existing ) {
				return false;
			}

			$columns = array(
				'customer_email'                 => '%s',
				'line_items'                     => '%s',
				'totals'                         => '%s',
				'discount_codes'                 => '%s',
				'applied_discounts'              => '%s',
				'fulfillment_options'            => '%s',
				'selected_fulfillment_option_id' => '%s',
				'buyer_consents'                 => '%s',
				'promoted_session_id'            => '%s',
				'expires_at'                     => '%s',
			);

			$updates = array();
			$formats = array();
			foreach ( $columns as $column => $format ) {
				if ( ! array_key_exists( $column, $data ) ) {
					continue;
				}
				$updates[ $column ] = self::serialize_column( $column, $data[ $column ] );
				$formats[]          = $format;
			}
			if ( empty( $updates ) ) {
				return true;
			}
			$updates['updated_at'] = current_time( 'mysql', true );
			$formats[]             = '%s';

			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				$updates,
				array( 'cart_id' => $cart_id ),
				$formats,
				array( '%s' )
			);
			return false !== $result;
		}

		/**
		 * Fetch a cart row by id and return it with JSON columns decoded.
		 *
		 * Returns null when the cart does not exist or the table is
		 * unavailable.
		 *
		 * @param string $cart_id Cart id.
		 * @return array|null
		 */
		public static function get( string $cart_id ): ?array {
			global $wpdb;
			if ( '' === $cart_id || ! self::ensure_table() ) {
				return null;
			}
			$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE cart_id = %s LIMIT 1', $cart_id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			if ( null === $row || false === $row ) {
				return null;
			}
			return self::hydrate_row( (array) $row );
		}

		/**
		 * Mark a cart as promoted to a checkout session. Stores the
		 * `session_id` so we can short-circuit duplicate promotion calls.
		 *
		 * @param string $cart_id    Cart id.
		 * @param string $session_id UCP checkout session id.
		 * @return bool
		 */
		public static function mark_promoted( string $cart_id, string $session_id ): bool {
			return self::update( $cart_id, array( 'promoted_session_id' => $session_id ) );
		}

		/**
		 * Delete a cart row.
		 *
		 * @param string $cart_id Cart id.
		 * @return bool
		 */
		public static function delete( string $cart_id ): bool {
			global $wpdb;
			if ( '' === $cart_id || ! self::ensure_table() ) {
				return false;
			}
			$result = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array( 'cart_id' => $cart_id ),
				array( '%s' )
			);
			return false !== $result;
		}

		/**
		 * Return up to `$batch` carts whose `expires_at` is in the past.
		 * Cron uses this for housekeeping.
		 *
		 * @param int $batch Maximum rows to return.
		 * @return array<int,array>
		 */
		public static function get_expired( int $batch = 50 ): array {
			global $wpdb;
			if ( ! self::ensure_table() ) {
				return array();
			}
			$batch = max( 1, min( 500, $batch ) );
			$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					'SELECT * FROM ' . self::table() . ' WHERE expires_at <= %s ORDER BY expires_at ASC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL
					current_time( 'mysql', true ),
					$batch
				)
			);
			if ( ! is_array( $rows ) ) {
				return array();
			}
			$out = array();
			foreach ( $rows as $row ) {
				$out[] = self::hydrate_row( (array) $row );
			}
			return $out;
		}

		/**
		 * Build the database row shape from a logical payload, encoding the
		 * JSON columns and applying the default empty-string for nullable
		 * text columns when the caller did not provide a value.
		 *
		 * @param string $cart_id    Cart id.
		 * @param array  $data       Logical payload.
		 * @param string $expires_at MySQL DATETIME UTC.
		 * @return array
		 */
		private static function shape_row( string $cart_id, array $data, string $expires_at ): array {
			$now = current_time( 'mysql', true );
			return array(
				'cart_id'                        => $cart_id,
				'customer_email'                 => self::serialize_column( 'customer_email', $data['customer_email'] ?? null ),
				'line_items'                     => self::serialize_column( 'line_items', $data['line_items'] ?? array() ),
				'totals'                         => self::serialize_column( 'totals', $data['totals'] ?? array() ),
				'discount_codes'                 => self::serialize_column( 'discount_codes', $data['discount_codes'] ?? null ),
				'applied_discounts'              => self::serialize_column( 'applied_discounts', $data['applied_discounts'] ?? null ),
				'fulfillment_options'            => self::serialize_column( 'fulfillment_options', $data['fulfillment_options'] ?? null ),
				'selected_fulfillment_option_id' => self::serialize_column( 'selected_fulfillment_option_id', $data['selected_fulfillment_option_id'] ?? null ),
				'buyer_consents'                 => self::serialize_column( 'buyer_consents', $data['buyer_consents'] ?? null ),
				'promoted_session_id'            => self::serialize_column( 'promoted_session_id', $data['promoted_session_id'] ?? null ),
				'expires_at'                     => $expires_at,
				'created_at'                     => $now,
				'updated_at'                     => $now,
			);
		}

		/**
		 * Encode a logical value into the storage format for the given
		 * column. JSON columns are `json_encode`d; nullable scalar columns
		 * are returned as empty string when null.
		 *
		 * @param string $column Column name.
		 * @param mixed  $value  Logical value.
		 * @return string
		 */
		private static function serialize_column( string $column, $value ): string {
			$json_columns = array(
				'line_items',
				'totals',
				'discount_codes',
				'applied_discounts',
				'fulfillment_options',
				'buyer_consents',
			);
			if ( in_array( $column, $json_columns, true ) ) {
				if ( null === $value ) {
					return '';
				}
				return (string) wp_json_encode( $value );
			}
			if ( null === $value ) {
				return '';
			}
			return (string) $value;
		}

		/**
		 * Decode a raw DB row into a logical array suitable for the API
		 * layer. JSON columns are decoded; nullable scalar columns convert
		 * empty strings back to null so callers can use `??` safely.
		 *
		 * @param array $row Raw row.
		 * @return array
		 */
		private static function hydrate_row( array $row ): array {
			$json_columns = array(
				'line_items',
				'totals',
				'discount_codes',
				'applied_discounts',
				'fulfillment_options',
				'buyer_consents',
			);
			foreach ( $json_columns as $column ) {
				if ( ! array_key_exists( $column, $row ) ) {
					continue;
				}
				if ( '' === $row[ $column ] || null === $row[ $column ] ) {
					$row[ $column ] = null;
					continue;
				}
				$decoded        = json_decode( (string) $row[ $column ], true );
				$row[ $column ] = is_array( $decoded ) ? $decoded : null;
			}
			$nullable_scalars = array(
				'customer_email',
				'selected_fulfillment_option_id',
				'promoted_session_id',
			);
			foreach ( $nullable_scalars as $column ) {
				if ( array_key_exists( $column, $row ) && '' === $row[ $column ] ) {
					$row[ $column ] = null;
				}
			}
			return $row;
		}
	}

endif;
