<?php
/**
 * CRUD over the `redsys_a2a_clients` table.
 *
 * Each row is one external A2A consumer. The store is the only place
 * that knows how to read / write the table; the auth gate and the
 * admin UI talk to it through this class. Self-healing: every public
 * method runs `ensure_table()` first so a dropped table is recreated
 * on the next hit rather than surfacing a fatal.
 *
 * Bearer tokens (the sandbox mode) are stored as SHA-256 hashes. The
 * plaintext token is returned only on creation — the same one-shot
 * pattern UCP uses for its OAuth secrets.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Clients_Store' ) ) :

	/**
	 * Class Redsys_A2A_Clients_Store
	 */
	final class Redsys_A2A_Clients_Store {

		/**
		 * Per-request cache flag for ensure_table().
		 *
		 * @var bool
		 */
		private static $table_ready = false;

		/**
		 * Create the table if it is missing. Cached per request.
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
			$table = Redsys_A2A_Installer::clients_table();
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( ! is_string( $found ) || $found !== $table ) {
				Redsys_A2A_Installer::install_clients_schema();
			}
			self::$table_ready = true;
			return true;
		}

		/**
		 * Generate a URL-safe random token. Shared with UCP's helper but
		 * kept independent so an A2A-only deploy still has the symbol.
		 *
		 * @param int $bytes Random bytes used to derive the token.
		 * @return string
		 */
		public static function generate_token( int $bytes = 32 ): string {
			return rtrim( strtr( base64_encode( random_bytes( $bytes ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		}

		/**
		 * Hash a token for storage. Plaintext is never persisted.
		 *
		 * @param string $token Plaintext token.
		 * @return string SHA-256 hex.
		 */
		public static function hash_token( string $token ): string {
			return hash( 'sha256', $token );
		}

		/**
		 * Generate a v4 UUID for the public client identifier.
		 *
		 * @return string
		 */
		public static function generate_uuid(): string {
			$bytes    = random_bytes( 16 );
			$bytes[6] = chr( ( ord( $bytes[6] ) & 0x0f ) | 0x40 );
			$bytes[8] = chr( ( ord( $bytes[8] ) & 0x3f ) | 0x80 );
			$hex      = bin2hex( $bytes );
			return substr( $hex, 0, 8 ) . '-'
				. substr( $hex, 8, 4 ) . '-'
				. substr( $hex, 12, 4 ) . '-'
				. substr( $hex, 16, 4 ) . '-'
				. substr( $hex, 20 );
		}

		/**
		 * Create a new A2A client row.
		 *
		 * Accepted args:
		 *   - display_name (required)
		 *   - auth_type ('oauth' | 'bearer'), default 'oauth'
		 *   - scopes (array of A2A scopes)
		 *   - oauth_client_id (string, optional — link to UCP oauth row)
		 *   - ip_whitelist (array of CIDR strings, optional)
		 *   - hours_window (string "HH:MM-HH:MM", optional)
		 *   - push_url, push_secret (string, optional)
		 *   - expires_at (DATETIME UTC, optional)
		 *   - created_by (int wp_user, optional)
		 *   - meta (assoc array, optional)
		 *
		 * Returns the created row plus the plaintext bearer token when
		 * `auth_type='bearer'` (only returned here — never stored in plain).
		 *
		 * @param array $args Creation payload.
		 * @return array{client: object, bearer: string|null, push_secret: string|null}
		 */
		public static function create( array $args ): array {
			self::ensure_table();
			global $wpdb;

			$auth_type = isset( $args['auth_type'] ) ? sanitize_key( (string) $args['auth_type'] ) : 'oauth';
			if ( ! in_array( $auth_type, array( 'oauth', 'bearer' ), true ) ) {
				$auth_type = 'oauth';
			}

			$bearer     = null;
			$key_prefix = null;
			$key_hash   = null;
			if ( 'bearer' === $auth_type ) {
				$bearer     = self::generate_token( 32 );
				$key_prefix = substr( $bearer, 0, 8 );
				$key_hash   = self::hash_token( $bearer );
			}

			$push_url    = isset( $args['push_url'] ) ? esc_url_raw( (string) $args['push_url'] ) : null;
			$push_secret = null;
			$push_hash   = null;
			if ( null !== $push_url && '' !== $push_url ) {
				$push_secret = self::generate_token( 32 );
				$push_hash   = self::hash_token( $push_secret );
			}

			$row = array(
				'client_uuid'      => self::generate_uuid(),
				'display_name'     => sanitize_text_field( (string) ( $args['display_name'] ?? '' ) ),
				'auth_type'        => $auth_type,
				'key_prefix'       => $key_prefix,
				'key_hash'         => $key_hash,
				'oauth_client_id'  => isset( $args['oauth_client_id'] ) ? sanitize_text_field( (string) $args['oauth_client_id'] ) : null,
				'scopes'           => wp_json_encode( self::filter_scopes( $args['scopes'] ?? array() ) ),
				'ip_whitelist'     => wp_json_encode( self::filter_ip_whitelist( $args['ip_whitelist'] ?? array() ) ),
				'hours_window'     => isset( $args['hours_window'] ) ? self::filter_hours_window( (string) $args['hours_window'] ) : null,
				'push_url'         => $push_url,
				'push_secret_hash' => $push_hash,
				'created_at'       => current_time( 'mysql', true ),
				'expires_at'       => self::filter_datetime( $args['expires_at'] ?? null ),
				'revoked_at'       => null,
				'last_used_at'     => null,
				'created_by'       => (int) ( $args['created_by'] ?? 0 ),
				'meta'             => wp_json_encode( is_array( $args['meta'] ?? null ) ? $args['meta'] : array() ),
			);

			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_A2A_Installer::clients_table(),
				$row,
				array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
			);

			$client = self::find_by_uuid( $row['client_uuid'] );
			return array(
				'client'      => $client,
				'bearer'      => $bearer,
				'push_secret' => $push_secret,
			);
		}

		/**
		 * Look up a client by its public UUID.
		 *
		 * @param string $uuid Client UUID.
		 * @return object|null
		 */
		public static function find_by_uuid( string $uuid ): ?object {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::clients_table();
			$sql   = "SELECT * FROM {$table} WHERE client_uuid = %s LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row   = $wpdb->get_row( $wpdb->prepare( $sql, $uuid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return $row ? $row : null;
		}

		/**
		 * Look up a client by its UCP OAuth client id (FK by string).
		 *
		 * Includes revoked rows so the auth gate can distinguish
		 * "client never existed" from "client was revoked" and respond
		 * with the more informative error code.
		 *
		 * @param string $oauth_client_id UCP OAuth client_id.
		 * @return object|null
		 */
		public static function find_by_oauth_client_id( string $oauth_client_id ): ?object {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::clients_table();
			$sql   = "SELECT * FROM {$table} WHERE oauth_client_id = %s LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row   = $wpdb->get_row( $wpdb->prepare( $sql, $oauth_client_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return $row ? $row : null;
		}

		/**
		 * Look up a client by its bearer token (plaintext is hashed before
		 * the lookup; the table only stores hashes).
		 *
		 * @param string $bearer Plaintext bearer token.
		 * @return object|null
		 */
		public static function find_by_bearer( string $bearer ): ?object {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::clients_table();
			$sql   = "SELECT * FROM {$table} WHERE auth_type = 'bearer' AND key_hash = %s AND revoked_at IS NULL LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row   = $wpdb->get_row( $wpdb->prepare( $sql, self::hash_token( $bearer ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return $row ? $row : null;
		}

		/**
		 * Touch the `last_used_at` column. Best-effort, silent on failure.
		 *
		 * @param int $client_id Internal autoincrement id.
		 * @return void
		 */
		public static function touch( int $client_id ): void {
			self::ensure_table();
			global $wpdb;
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_A2A_Installer::clients_table(),
				array( 'last_used_at' => current_time( 'mysql', true ) ),
				array( 'id' => $client_id ),
				array( '%s' ),
				array( '%d' )
			);
		}

		/**
		 * Mark a client as revoked. Idempotent — repeated calls just
		 * keep the original `revoked_at` value.
		 *
		 * @param string $uuid Client UUID.
		 * @return bool
		 */
		public static function revoke( string $uuid ): bool {
			self::ensure_table();
			global $wpdb;
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_A2A_Installer::clients_table(),
				array( 'revoked_at' => current_time( 'mysql', true ) ),
				array(
					'client_uuid' => $uuid,
					'revoked_at'  => null,
				),
				array( '%s' ),
				array( '%s', '%s' )
			);
			return false !== $result && $result > 0;
		}

		/**
		 * Rotate the bearer token of a sandbox-auth client. Returns the
		 * new plaintext token (returned here only — never stored in
		 * plain), or null when the client does not exist, has been
		 * revoked, or is not a bearer client.
		 *
		 * The previous token is invalidated atomically: only the new
		 * `key_hash` is persisted, so any captured copy of the old token
		 * stops authenticating immediately after the row update commits.
		 *
		 * @param string $uuid Client UUID.
		 * @return string|null
		 */
		public static function rotate_bearer( string $uuid ): ?string {
			$client = self::find_by_uuid( $uuid );
			if ( ! $client || 'bearer' !== (string) $client->auth_type || null !== $client->revoked_at ) {
				return null;
			}

			global $wpdb;
			$new_bearer = self::generate_token( 32 );
			$updated    = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_A2A_Installer::clients_table(),
				array(
					'key_prefix' => substr( $new_bearer, 0, 8 ),
					'key_hash'   => self::hash_token( $new_bearer ),
				),
				array( 'client_uuid' => $uuid ),
				array( '%s', '%s' ),
				array( '%s' )
			);
			if ( false === $updated ) {
				return null;
			}
			return $new_bearer;
		}

		/**
		 * List all clients (admin helper). The result is ordered by
		 * creation time descending so the latest entries land first.
		 *
		 * @param bool $include_revoked Whether to include revoked rows.
		 * @return array<int,object>
		 */
		public static function list_all( bool $include_revoked = true ): array {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::clients_table();
			if ( $include_revoked ) {
				$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			} else {
				$rows = $wpdb->get_results( "SELECT * FROM {$table} WHERE revoked_at IS NULL ORDER BY created_at DESC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			}
			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Decode the JSON scope list off a row.
		 *
		 * @param object $client Row from list_all/find_by_*.
		 * @return array<int,string>
		 */
		public static function scopes_of( object $client ): array {
			$scopes = json_decode( (string) ( $client->scopes ?? '' ), true );
			return is_array( $scopes ) ? array_values( array_filter( $scopes, 'is_string' ) ) : array();
		}

		/**
		 * Decode the IP whitelist off a row.
		 *
		 * @param object $client Row.
		 * @return array<int,string>
		 */
		public static function ip_whitelist_of( object $client ): array {
			$list = json_decode( (string) ( $client->ip_whitelist ?? '' ), true );
			return is_array( $list ) ? array_values( array_filter( $list, 'is_string' ) ) : array();
		}

		/**
		 * Whether a row is currently usable: not revoked, not expired.
		 *
		 * @param object $client Row.
		 * @return bool
		 */
		public static function is_active( object $client ): bool {
			if ( ! empty( $client->revoked_at ) ) {
				return false;
			}
			if ( ! empty( $client->expires_at ) ) {
				$ts = strtotime( (string) $client->expires_at );
				if ( $ts && $ts <= time() ) {
					return false;
				}
			}
			return true;
		}

		/**
		 * Reduce a list of arbitrary scope strings to the canonical
		 * A2A allowlist. Anything that is not an A2A scope is dropped.
		 *
		 * @param mixed $value Input scope list.
		 * @return array<int,string>
		 */
		private static function filter_scopes( $value ): array {
			if ( is_string( $value ) ) {
				$value = preg_split( '/[\s,]+/', $value );
			}
			if ( ! is_array( $value ) ) {
				return array();
			}
			$out = array();
			foreach ( $value as $scope ) {
				$scope = sanitize_text_field( (string) $scope );
				if ( '' !== $scope && class_exists( 'Redsys_A2A_Scopes' ) && Redsys_A2A_Scopes::is_a2a_scope( $scope ) ) {
					$out[] = $scope;
				}
			}
			return array_values( array_unique( $out ) );
		}

		/**
		 * Sanitize a list of CIDR strings. Drops anything that does not
		 * look like an IPv4/IPv6 CIDR.
		 *
		 * @param mixed $value Input.
		 * @return array<int,string>
		 */
		private static function filter_ip_whitelist( $value ): array {
			if ( is_string( $value ) ) {
				$value = preg_split( '/[\s,]+/', $value );
			}
			if ( ! is_array( $value ) ) {
				return array();
			}
			$out = array();
			foreach ( $value as $cidr ) {
				$cidr = sanitize_text_field( (string) $cidr );
				if ( '' === $cidr ) {
					continue;
				}
				if ( preg_match( '/^[0-9a-fA-F:.]+(\/\d{1,3})?$/', $cidr ) ) {
					$out[] = $cidr;
				}
			}
			return array_values( array_unique( $out ) );
		}

		/**
		 * Validate a `HH:MM-HH:MM` 24h window. Returns null when malformed.
		 *
		 * @param string $value Input.
		 * @return string|null
		 */
		private static function filter_hours_window( string $value ): ?string {
			$value = trim( $value );
			if ( '' === $value ) {
				return null;
			}
			if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)-([01]\d|2[0-3]):([0-5]\d)$/', $value ) ) {
				return null;
			}
			return $value;
		}

		/**
		 * Validate a DATETIME-ish input. Accepts a string or null. Returns
		 * a normalised `Y-m-d H:i:s` UTC string or null.
		 *
		 * @param mixed $value Input.
		 * @return string|null
		 */
		private static function filter_datetime( $value ): ?string {
			if ( null === $value || '' === $value ) {
				return null;
			}
			$ts = is_numeric( $value ) ? (int) $value : strtotime( (string) $value );
			if ( ! $ts ) {
				return null;
			}
			return gmdate( 'Y-m-d H:i:s', $ts );
		}
	}

endif;
