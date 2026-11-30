<?php
/**
 * Append-only audit log for the A2A surface.
 *
 * Every JSON-RPC call lands here with: timestamp, client id (if
 * resolved), task id (if any), skill, method, HTTP status, jsonrpc
 * error code, duration, the IP, the User-Agent, the list of presented
 * scopes, a SHA-256 hash of the raw payload and a sanitized one-line
 * summary string. The raw payload itself is never stored.
 *
 * The summary is deliberately PCI/PII-conservative:
 *   - tokens (bearer / push secrets) and PAN-shaped digits are masked.
 *   - email-shaped strings are kept but with the local part trimmed
 *     to its first character.
 *   - everything past 240 characters is truncated.
 *
 * Self-healing follows the same pattern as every other A2A store.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Audit_Log' ) ) :

	/**
	 * Class Redsys_A2A_Audit_Log
	 */
	final class Redsys_A2A_Audit_Log {

		/**
		 * Cache flag for self-healing.
		 *
		 * @var bool
		 */
		private static $table_ready = false;

		/**
		 * Ensure the audit log table exists.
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
			$table = Redsys_A2A_Installer::audit_log_table();
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( ! is_string( $found ) || $found !== $table ) {
				Redsys_A2A_Installer::install_audit_log_schema();
			}
			self::$table_ready = true;
			return true;
		}

		/**
		 * Insert a new audit log entry.
		 *
		 * Expected keys (all optional unless noted):
		 *   ts                  - DATETIME(6) string; default now.
		 *   client_id           - int, internal id; null if auth failed.
		 *   task_id             - UUID string.
		 *   skill_id            - skill identifier.
		 *   jsonrpc_method      - method name on the wire.
		 *   ip                  - client IP.
		 *   user_agent          - UA string.
		 *   scopes_presented    - array of scopes from the token.
		 *   http_status         - HTTP status sent to the client.
		 *   jsonrpc_error       - JSON-RPC error code; null on success.
		 *   duration_ms         - measured server-side.
		 *   security_event      - bool flag, default false.
		 *   event_type          - e.g. 'rate_limit', 'scope_denied'.
		 *   payload             - raw payload (hashed + summarized; never stored).
		 *
		 * @param array $entry Entry data.
		 * @return int|false Insert id, or false on failure.
		 */
		public static function record( array $entry ) {
			self::ensure_table();
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'insert' ) ) {
				return false;
			}

			$payload      = $entry['payload'] ?? null;
			$payload_hash = null;
			$summary      = null;
			if ( null !== $payload ) {
				$encoded      = is_string( $payload ) ? $payload : (string) wp_json_encode( $payload );
				$payload_hash = hash( 'sha256', $encoded );
				$summary      = self::summarize( $payload );
			}

			$scopes = isset( $entry['scopes_presented'] ) && is_array( $entry['scopes_presented'] )
				? array_values( array_filter( $entry['scopes_presented'], 'is_string' ) )
				: array();

			$row = array(
				'ts'               => isset( $entry['ts'] ) ? (string) $entry['ts'] : self::now_microtime(),
				'client_id'        => isset( $entry['client_id'] ) && null !== $entry['client_id'] ? (int) $entry['client_id'] : null,
				'task_id'          => isset( $entry['task_id'] ) ? (string) $entry['task_id'] : null,
				'skill_id'         => isset( $entry['skill_id'] ) ? (string) $entry['skill_id'] : null,
				'jsonrpc_method'   => isset( $entry['jsonrpc_method'] ) ? (string) $entry['jsonrpc_method'] : null,
				'ip'               => isset( $entry['ip'] ) ? (string) $entry['ip'] : null,
				'user_agent'       => isset( $entry['user_agent'] ) ? substr( (string) $entry['user_agent'], 0, 255 ) : null,
				'scopes_presented' => empty( $scopes ) ? null : wp_json_encode( $scopes ),
				'http_status'      => isset( $entry['http_status'] ) ? (int) $entry['http_status'] : null,
				'jsonrpc_error'    => isset( $entry['jsonrpc_error'] ) ? (int) $entry['jsonrpc_error'] : null,
				'duration_ms'      => isset( $entry['duration_ms'] ) ? (int) $entry['duration_ms'] : null,
				'security_event'   => ! empty( $entry['security_event'] ) ? 1 : 0,
				'event_type'       => isset( $entry['event_type'] ) ? (string) $entry['event_type'] : null,
				'payload_hash'     => $payload_hash,
				'payload_summary'  => $summary,
			);

			$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_A2A_Installer::audit_log_table(),
				$row,
				array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s' )
			);
			if ( false === $inserted ) {
				return false;
			}
			return isset( $wpdb->insert_id ) ? (int) $wpdb->insert_id : 0;
		}

		/**
		 * Produce a sanitized one-line summary of an arbitrary payload.
		 * Masks card numbers, tokens, secrets and trims emails.
		 *
		 * @param mixed $payload Raw payload.
		 * @return string
		 */
		public static function summarize( $payload ): string {
			if ( is_string( $payload ) ) {
				$value = $payload;
			} else {
				$value = (string) wp_json_encode( $payload );
			}

			// Mask card-number-shaped digit strings (12-19 digits).
			$value = (string) preg_replace( '/\b\d{12,19}\b/', '***PAN***', $value );

			// Mask anything that looks like a long opaque token in JSON fields.
			$value = (string) preg_replace_callback(
				'/"(token|secret|password|access_token|refresh_token|bearer|push_secret|api_key)"\s*:\s*"[^"]+"/i',
				static function ( $matches ) {
					return '"' . $matches[1] . '":"***"';
				},
				$value
			);

			// Anonymise email-shaped strings.
			$value = (string) preg_replace_callback(
				'/([A-Za-z0-9._%+\-])[A-Za-z0-9._%+\-]*(@[A-Za-z0-9.\-]+\.[A-Za-z]{2,})/',
				static function ( $matches ) {
					return $matches[1] . '***' . $matches[2];
				},
				$value
			);

			if ( strlen( $value ) > 240 ) {
				$value = substr( $value, 0, 240 ) . '…';
			}
			return $value;
		}

		/**
		 * Microsecond-precision UTC timestamp suitable for DATETIME(6).
		 *
		 * @return string
		 */
		public static function now_microtime(): string {
			$ts      = microtime( true );
			$seconds = (int) $ts;
			$micros  = (int) round( ( $ts - $seconds ) * 1000000 );
			return gmdate( 'Y-m-d H:i:s', $seconds ) . '.' . str_pad( (string) $micros, 6, '0', STR_PAD_LEFT );
		}

		/**
		 * Fetch the most recent entries for an admin UI list. Returned in
		 * descending timestamp order.
		 *
		 * @param int $limit Max rows.
		 * @return array<int,object>
		 */
		public static function recent( int $limit = 50 ): array {
			self::ensure_table();
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) ) {
				return array();
			}
			$table = Redsys_A2A_Installer::audit_log_table();
			$sql   = "SELECT * FROM {$table} ORDER BY ts DESC LIMIT %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows  = $wpdb->get_results( $wpdb->prepare( $sql, max( 1, $limit ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return is_array( $rows ) ? $rows : array();
		}
	}

endif;
