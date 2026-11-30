<?php
/**
 * CRUD over the `redsys_a2a_tasks` table.
 *
 * Owns task lifecycle persistence end-to-end: insert, transition,
 * lookup by uuid / idempotency key / WooCommerce or Redsys order id,
 * artifact updates, sca_redirect_url stamping, and cancellation.
 *
 * The store is the only place that knows how to read / write tasks;
 * the JSON-RPC handler, the skills, and the webhook glue all go
 * through it. Every public method runs `ensure_table()` first so a
 * dropped table is recreated lazily instead of surfacing a fatal.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Task_Store' ) ) :

	/**
	 * Class Redsys_A2A_Task_Store
	 */
	final class Redsys_A2A_Task_Store {

		const DEFAULT_TTL_SECONDS = 86400;

		/**
		 * Cache flag for self-healing.
		 *
		 * @var bool
		 */
		private static $table_ready = false;

		/**
		 * Ensure the tasks table exists.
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
			$table = Redsys_A2A_Installer::tasks_table();
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( ! is_string( $found ) || $found !== $table ) {
				Redsys_A2A_Installer::install_tasks_schema();
			}
			self::$table_ready = true;
			return true;
		}

		/**
		 * Generate a v4 UUID for the task.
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
		 * Create a new task row in state `submitted`.
		 *
		 * Honours `(client_id, idempotency_key)` UNIQUE: if a row with
		 * the same pair already exists it is returned unchanged instead
		 * of creating a new task. The caller is expected to surface the
		 * existing row to the client (the spec calls this idempotent
		 * replay).
		 *
		 * @param array $args Creation payload.
		 *                    Required keys: client_id (int), skill_id (string), request_payload (array).
		 *                    Optional keys: idempotency_key, push_url, push_secret, ttl_seconds.
		 * @return object Inserted (or matching) row.
		 */
		public static function create( array $args ): object {
			self::ensure_table();
			global $wpdb;

			$client_id       = (int) ( $args['client_id'] ?? 0 );
			$skill_id        = sanitize_text_field( (string) ( $args['skill_id'] ?? '' ) );
			$idempotency_key = isset( $args['idempotency_key'] ) ? sanitize_text_field( (string) $args['idempotency_key'] ) : null;
			$request_payload = is_array( $args['request_payload'] ?? null ) ? $args['request_payload'] : array();
			$ttl             = (int) ( $args['ttl_seconds'] ?? self::DEFAULT_TTL_SECONDS );
			$ttl             = $ttl > 0 ? $ttl : self::DEFAULT_TTL_SECONDS;
			$push_url        = isset( $args['push_url'] ) ? esc_url_raw( (string) $args['push_url'] ) : null;
			$push_secret     = isset( $args['push_secret'] ) ? (string) $args['push_secret'] : null;
			$push_hash       = ( null === $push_secret || '' === $push_secret ) ? null : hash( 'sha256', $push_secret );

			if ( null !== $idempotency_key && '' !== $idempotency_key ) {
				$existing = self::find_by_idempotency( $client_id, $idempotency_key );
				if ( $existing ) {
					return $existing;
				}
			}

			$task_uuid = self::generate_uuid();
			$now       = current_time( 'mysql', true );

			$row = array(
				'task_id'          => $task_uuid,
				'client_id'        => $client_id,
				'skill_id'         => $skill_id,
				'state'            => Redsys_A2A_Task_State_Machine::SUBMITTED,
				'idempotency_key'  => $idempotency_key,
				'request_payload'  => wp_json_encode( $request_payload ),
				'artifacts'        => null,
				'sca_redirect_url' => null,
				'push_url'         => $push_url,
				'push_secret_hash' => $push_hash,
				'push_secret'      => ( null === $push_secret || '' === $push_secret ) ? null : $push_secret,
				'redsys_order_id'  => null,
				'wc_order_id'      => null,
				'created_at'       => $now,
				'updated_at'       => $now,
				'expires_at'       => gmdate( 'Y-m-d H:i:s', time() + $ttl ),
				'last_event_seq'   => 0,
			);

			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_A2A_Installer::tasks_table(),
				$row,
				array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%d' )
			);

			$task = self::find_by_uuid( $task_uuid );
			return $task ? $task : (object) $row;
		}

		/**
		 * Find a task by its public UUID.
		 *
		 * @param string $task_id UUID.
		 * @return object|null
		 */
		public static function find_by_uuid( string $task_id ): ?object {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::tasks_table();
			$sql   = "SELECT * FROM {$table} WHERE task_id = %s LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row   = $wpdb->get_row( $wpdb->prepare( $sql, $task_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return $row ? $row : null;
		}

		/**
		 * Find a task by (client_id, idempotency_key).
		 *
		 * @param int    $client_id        Internal client id.
		 * @param string $idempotency_key  Key supplied by the caller.
		 * @return object|null
		 */
		public static function find_by_idempotency( int $client_id, string $idempotency_key ): ?object {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::tasks_table();
			$sql   = "SELECT * FROM {$table} WHERE client_id = %d AND idempotency_key = %s LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row   = $wpdb->get_row( $wpdb->prepare( $sql, $client_id, $idempotency_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return $row ? $row : null;
		}

		/**
		 * Find a task by the WC order id stamped on it.
		 *
		 * @param int $wc_order_id WooCommerce order id.
		 * @return object|null
		 */
		public static function find_by_wc_order_id( int $wc_order_id ): ?object {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::tasks_table();
			$sql   = "SELECT * FROM {$table} WHERE wc_order_id = %d ORDER BY id DESC LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row   = $wpdb->get_row( $wpdb->prepare( $sql, $wc_order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return $row ? $row : null;
		}

		/**
		 * Find a task by the Redsys order id stamped on it.
		 *
		 * @param string $redsys_order_id Ds_Order value.
		 * @return object|null
		 */
		public static function find_by_redsys_order_id( string $redsys_order_id ): ?object {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::tasks_table();
			$sql   = "SELECT * FROM {$table} WHERE redsys_order_id = %s ORDER BY id DESC LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row   = $wpdb->get_row( $wpdb->prepare( $sql, $redsys_order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return $row ? $row : null;
		}

		/**
		 * List a client's tasks newest-first, with keyset pagination over
		 * the auto-increment id. Optional filters narrow by state and by
		 * a created_at window. The page size is hard-capped at 100 so a
		 * caller can never force an unbounded scan.
		 *
		 * @param int   $client_id Internal client id.
		 * @param array $args       {
		 *     Optional query arguments.
		 *
		 *     @type string $state     A2A state to filter by.
		 *     @type string $from      Inclusive created_at lower bound (Y-m-d H:i:s UTC).
		 *     @type string $to        Inclusive created_at upper bound (Y-m-d H:i:s UTC).
		 *     @type int    $after_id  Return only rows with id < this (keyset cursor).
		 *     @type int    $limit     Page size, 1..100.
		 * }
		 * @return array<int,object> Task rows, newest first.
		 */
		public static function list_for_client( int $client_id, array $args = array() ): array {
			self::ensure_table();
			global $wpdb;
			$table = Redsys_A2A_Installer::tasks_table();

			$where  = array( 'client_id = %d' );
			$params = array( $client_id );

			if ( ! empty( $args['state'] ) && in_array( (string) $args['state'], Redsys_A2A_Task_State_Machine::states(), true ) ) {
				$where[]  = 'state = %s';
				$params[] = (string) $args['state'];
			}
			if ( ! empty( $args['from'] ) ) {
				$where[]  = 'created_at >= %s';
				$params[] = (string) $args['from'];
			}
			if ( ! empty( $args['to'] ) ) {
				$where[]  = 'created_at <= %s';
				$params[] = (string) $args['to'];
			}
			if ( isset( $args['after_id'] ) && (int) $args['after_id'] > 0 ) {
				$where[]  = 'id < %d';
				$params[] = (int) $args['after_id'];
			}

			$limit = isset( $args['limit'] ) ? (int) $args['limit'] : 20;
			$limit = max( 1, min( 100, $limit ) );

			$where_sql = implode( ' AND ', $where );
			$sql       = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$params[]  = $limit;

			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Admin-wide list of tasks parked in `input-required` for one of
		 * the given skills, newest first. Used by the confirmation panel
		 * so a merchant can find every refund / recurrent charge waiting
		 * for human approval across every A2A client.
		 *
		 * @param array<int,string> $skill_ids Skill ids to filter on.
		 * @param int               $limit     Page size, hard-capped at 100.
		 * @return array<int,object>
		 */
		public static function list_input_required_for_skills( array $skill_ids, int $limit = 50 ): array {
			self::ensure_table();
			global $wpdb;

			$skill_ids = array_values(
				array_filter(
					array_map( 'sanitize_text_field', $skill_ids ),
					static function ( $s ) {
						return '' !== $s;
					}
				)
			);
			if ( empty( $skill_ids ) ) {
				return array();
			}

			$table        = Redsys_A2A_Installer::tasks_table();
			$placeholders = implode( ',', array_fill( 0, count( $skill_ids ), '%s' ) );
			$limit        = max( 1, min( 100, $limit ) );
			$sql          = "SELECT * FROM {$table} WHERE state = %s AND skill_id IN ({$placeholders}) ORDER BY id DESC LIMIT %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$params       = array_merge( array( Redsys_A2A_Task_State_Machine::INPUT_REQUIRED ), $skill_ids, array( $limit ) );

			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Transition a task to a new state, validating against the
		 * state machine. Updates updated_at and increments last_event_seq.
		 *
		 * @param string              $task_id    UUID.
		 * @param string              $new_state  Target state.
		 * @param array<string,mixed> $extra      Optional fields to update along
		 *                                        with the state (artifacts, sca_redirect_url,
		 *                                        redsys_order_id, wc_order_id).
		 * @return object|null Updated row, or null when not found / invalid transition.
		 */
		public static function transition( string $task_id, string $new_state, array $extra = array() ): ?object {
			$task = self::find_by_uuid( $task_id );
			if ( ! $task ) {
				return null;
			}
			$current_state = (string) $task->state;
			if ( ! Redsys_A2A_Task_State_Machine::can_transition( $current_state, $new_state ) ) {
				return null;
			}
			return self::write_update(
				$task,
				array_merge( $extra, array( 'state' => $new_state ) )
			);
		}

		/**
		 * Update fields on a task without changing state. Used by skills
		 * to stamp metadata (wc_order_id, redsys_order_id) right after
		 * creating the order but before issuing the SCA redirect.
		 *
		 * @param string              $task_id UUID.
		 * @param array<string,mixed> $fields  Whitelisted fields to set.
		 * @return object|null
		 */
		public static function update_fields( string $task_id, array $fields ): ?object {
			$task = self::find_by_uuid( $task_id );
			if ( ! $task ) {
				return null;
			}
			return self::write_update( $task, $fields );
		}

		/**
		 * Internal updater that knows the whitelist of mutable fields.
		 *
		 * @param object              $task   Current row.
		 * @param array<string,mixed> $fields Fields to update (a subset of the whitelist).
		 * @return object Updated row.
		 */
		private static function write_update( object $task, array $fields ): object {
			global $wpdb;

			$whitelist = array(
				'state',
				'artifacts',
				'sca_redirect_url',
				'redsys_order_id',
				'wc_order_id',
				'last_event_seq',
				'expires_at',
				'push_url',
				'push_secret_hash',
				'push_secret',
			);

			$data    = array();
			$formats = array();
			foreach ( $whitelist as $key ) {
				if ( ! array_key_exists( $key, $fields ) ) {
					continue;
				}
				$value = $fields[ $key ];
				switch ( $key ) {
					case 'wc_order_id':
					case 'last_event_seq':
						$data[ $key ] = (int) $value;
						$formats[]    = '%d';
						break;
					case 'artifacts':
						$data[ $key ] = ( null === $value ) ? null : ( is_string( $value ) ? $value : (string) wp_json_encode( $value ) );
						$formats[]    = '%s';
						break;
					default:
						$data[ $key ] = ( null === $value ) ? null : (string) $value;
						$formats[]    = '%s';
				}
			}

			// Bump last_event_seq automatically when the caller didn't
			// hand us one; SSE clients consume this monotonically.
			if ( ! array_key_exists( 'last_event_seq', $data ) ) {
				$data['last_event_seq'] = ( (int) $task->last_event_seq ) + 1;
				$formats[]              = '%d';
			}

			$data['updated_at'] = current_time( 'mysql', true );
			$formats[]          = '%s';

			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_A2A_Installer::tasks_table(),
				$data,
				array( 'task_id' => $task->task_id ),
				$formats,
				array( '%s' )
			);

			$refreshed = self::find_by_uuid( (string) $task->task_id );
			return $refreshed ? $refreshed : $task;
		}

		/**
		 * Decode the artifacts blob into an associative array.
		 *
		 * @param object $task Task row.
		 * @return array<string,mixed>
		 */
		public static function artifacts_of( object $task ): array {
			$raw = $task->artifacts ?? null;
			if ( null === $raw || '' === $raw ) {
				return array();
			}
			$decoded = json_decode( (string) $raw, true );
			return is_array( $decoded ) ? $decoded : array();
		}

		/**
		 * Plaintext push secret stored on the task, used to HMAC-sign
		 * outbound push notifications. Empty string when the client never
		 * configured push for this task.
		 *
		 * Kept retrievable (not just hashed) because, unlike a bearer that
		 * we only verify, a signing secret must be replayed to compute the
		 * `X-A2A-Signature` header. The receiver verifies with the same
		 * shared secret. Never exposed in `to_public_array()`.
		 *
		 * @param object $task Task row.
		 * @return string
		 */
		public static function push_secret_of( object $task ): string {
			return isset( $task->push_secret ) ? (string) $task->push_secret : '';
		}

		/**
		 * Push target URL stored on the task, or empty string.
		 *
		 * @param object $task Task row.
		 * @return string
		 */
		public static function push_url_of( object $task ): string {
			return isset( $task->push_url ) ? (string) $task->push_url : '';
		}

		/**
		 * Decode the request_payload blob.
		 *
		 * @param object $task Task row.
		 * @return array<string,mixed>
		 */
		public static function request_payload_of( object $task ): array {
			$raw = $task->request_payload ?? '';
			if ( '' === $raw ) {
				return array();
			}
			$decoded = json_decode( (string) $raw, true );
			return is_array( $decoded ) ? $decoded : array();
		}

		/**
		 * Project a task row to the public JSON-RPC shape returned by
		 * `tasks/get` and embedded in `tasks/send` responses.
		 *
		 * @param object $task Row.
		 * @return array<string,mixed>
		 */
		public static function to_public_array( object $task ): array {
			return array(
				'task_id'          => (string) $task->task_id,
				'skill_id'         => (string) $task->skill_id,
				'state'            => (string) $task->state,
				'idempotency_key'  => $task->idempotency_key ? (string) $task->idempotency_key : null,
				'artifacts'        => self::artifacts_of( $task ),
				'sca_redirect_url' => $task->sca_redirect_url ? (string) $task->sca_redirect_url : null,
				'redsys_order_id'  => $task->redsys_order_id ? (string) $task->redsys_order_id : null,
				'wc_order_id'      => $task->wc_order_id ? (int) $task->wc_order_id : null,
				'created_at'       => (string) $task->created_at,
				'updated_at'       => (string) $task->updated_at,
				'expires_at'       => (string) $task->expires_at,
				'last_event_seq'   => (int) $task->last_event_seq,
			);
		}
	}

endif;
