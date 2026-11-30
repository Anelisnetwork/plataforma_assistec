<?php
/**
 * `list_payments` skill.
 *
 * Read-only listing of the calling client's payment tasks, newest
 * first, with opaque signed cursor pagination. A client only ever sees
 * its own tasks (the store query is bound to `client_id` from the
 * authenticated context), the page size is hard-capped at 100, and the
 * cursor is HMAC-signed so a caller cannot forge or tamper with it to
 * reach another offset.
 *
 * Required scope: a2a:payments:read.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_List_Payments' ) ) :

	/**
	 * Class Redsys_A2A_Skill_List_Payments
	 *
	 * Not declared `final`: the store query is a `protected` seam so
	 * tests can inject fixtures without a database.
	 */
	class Redsys_A2A_Skill_List_Payments extends Redsys_A2A_Skill {

		const SKILL_ID  = 'list_payments';
		const MAX_LIMIT = 100;
		const DEF_LIMIT = 20;

		/**
		 * Canonical id.
		 *
		 * @return string
		 */
		public function id(): string {
			return self::SKILL_ID;
		}

		/**
		 * Human-friendly name.
		 *
		 * @return string
		 */
		public function name(): string {
			return 'List Payments';
		}

		/**
		 * Description for the Agent Card.
		 *
		 * @return string
		 */
		public function description(): string {
			return 'List your payment tasks, newest first, with cursor pagination (max 100 per page). Optional filters: state, created-at window, amount range.';
		}

		/**
		 * Tags.
		 *
		 * @return array<int,string>
		 */
		public function tags(): array {
			return array( 'payment', 'read', 'list' );
		}

		/**
		 * Schema path.
		 *
		 * @return string
		 */
		public function input_schema_path(): string {
			$base = defined( 'REDSYS_PLUGIN_PATH' ) ? REDSYS_PLUGIN_PATH : dirname( __DIR__, 3 ) . '/';
			return $base . 'includes/a2a/schemas/skill-list-payments.schema.json';
		}

		/**
		 * Required scope.
		 *
		 * @return string
		 */
		public function required_scope(): string {
			return Redsys_A2A_Scopes::PAYMENTS_READ;
		}

		/**
		 * Examples.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function examples(): array {
			return array(
				array( 'limit' => 20 ),
				array(
					'state'      => 'completed',
					'min_amount' => 1000,
				),
			);
		}

		/**
		 * Build the page and return it as a completed read.
		 *
		 * @param object              $task    Task row.
		 * @param array<string,mixed> $input   Validated input.
		 * @param array<string,mixed> $context Caller context.
		 * @return array<string,mixed>
		 */
		public function execute( object $task, array $input, array $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			$client_id = (int) ( $context['client']->id ?? 0 );

			$limit = isset( $input['limit'] ) ? (int) $input['limit'] : self::DEF_LIMIT;
			$limit = max( 1, min( self::MAX_LIMIT, $limit ) );

			$after_id = 0;
			if ( ! empty( $input['cursor'] ) ) {
				$after_id = self::decode_cursor( (string) $input['cursor'], $client_id );
				if ( $after_id < 0 ) {
					return array(
						'state'     => Redsys_A2A_Task_State_Machine::FAILED,
						'artifacts' => array(
							'error'   => 'invalid_cursor',
							'message' => 'The supplied cursor is invalid or was issued for another client.',
						),
					);
				}
			}

			$rows = $this->query_tasks(
				$client_id,
				array(
					'state'    => isset( $input['state'] ) ? (string) $input['state'] : '',
					'from'     => isset( $input['from'] ) ? self::to_mysql_utc( (string) $input['from'] ) : '',
					'to'       => isset( $input['to'] ) ? self::to_mysql_utc( (string) $input['to'] ) : '',
					'after_id' => $after_id,
					'limit'    => $limit,
				)
			);

			$min_amount = isset( $input['min_amount'] ) ? (int) $input['min_amount'] : null;
			$max_amount = isset( $input['max_amount'] ) ? (int) $input['max_amount'] : null;

			$payments = array();
			$last_id  = 0;
			foreach ( $rows as $row ) {
				$last_id = (int) ( $row->id ?? 0 );
				$summary = $this->summarize_task( $row );
				$amount  = $summary['amount'];
				if ( null !== $min_amount && ( null === $amount || $amount < $min_amount ) ) {
					continue;
				}
				if ( null !== $max_amount && ( null === $amount || $amount > $max_amount ) ) {
					continue;
				}
				$payments[] = $summary;
			}

			$has_more    = count( $rows ) >= $limit;
			$next_cursor = ( $has_more && $last_id > 0 ) ? self::encode_cursor( $last_id, $client_id ) : null;

			return array(
				'state'     => Redsys_A2A_Task_State_Machine::COMPLETED,
				'artifacts' => array(
					'payments'    => $payments,
					'count'       => count( $payments ),
					'has_more'    => $has_more,
					'next_cursor' => $next_cursor,
				),
			);
		}

		/**
		 * Seam: query the task store for a page of the client's tasks.
		 *
		 * @param int                 $client_id Client id.
		 * @param array<string,mixed> $args      Query args.
		 * @return array<int,object>
		 */
		protected function query_tasks( int $client_id, array $args ): array {
			return Redsys_A2A_Task_Store::list_for_client( $client_id, $args );
		}

		/**
		 * Project a task row to a compact public payment summary. Pulls
		 * the amount from the request payload (create_payment stores it in
		 * cents) when present.
		 *
		 * @param object $row Task row.
		 * @return array<string,mixed>
		 */
		protected function summarize_task( object $row ): array {
			$payload  = Redsys_A2A_Task_Store::request_payload_of( $row );
			$amount   = isset( $payload['amount'] ) ? (int) $payload['amount'] : null;
			$currency = isset( $payload['currency'] ) ? strtoupper( (string) $payload['currency'] ) : '';

			return array(
				'task_id'     => (string) ( $row->task_id ?? '' ),
				'skill_id'    => (string) ( $row->skill_id ?? '' ),
				'state'       => (string) ( $row->state ?? '' ),
				'wc_order_id' => empty( $row->wc_order_id ) ? null : (int) $row->wc_order_id,
				'amount'      => $amount,
				'currency'    => $currency,
				'created_at'  => (string) ( $row->created_at ?? '' ),
				'updated_at'  => (string) ( $row->updated_at ?? '' ),
			);
		}

		/**
		 * Encode an opaque, signed forward cursor. The body carries the
		 * last row id and the owning client id; the HMAC binds both so a
		 * cursor minted for one client cannot be replayed by another.
		 *
		 * @param int $last_id   Last row id of the current page.
		 * @param int $client_id Owning client id.
		 * @return string
		 */
		public static function encode_cursor( int $last_id, int $client_id ): string {
			$body = self::b64url_encode(
				(string) wp_json_encode(
					array(
						'a' => $last_id,
						'c' => $client_id,
					)
				)
			);
			$sig  = self::b64url_encode( hash_hmac( 'sha256', $body, self::cursor_secret(), true ) );
			return $body . '.' . $sig;
		}

		/**
		 * Decode a cursor and return the `after_id` it carries. Returns 0
		 * for an empty cursor and -1 when the cursor is malformed, its
		 * signature does not verify, or it was issued for another client.
		 *
		 * @param string $cursor    Opaque cursor.
		 * @param int    $client_id Expected owning client id.
		 * @return int
		 */
		public static function decode_cursor( string $cursor, int $client_id ): int {
			if ( '' === $cursor ) {
				return 0;
			}
			$parts = explode( '.', $cursor );
			if ( 2 !== count( $parts ) ) {
				return -1;
			}
			list( $body, $sig ) = $parts;
			$expected           = self::b64url_encode( hash_hmac( 'sha256', $body, self::cursor_secret(), true ) );
			if ( ! hash_equals( $expected, $sig ) ) {
				return -1;
			}
			$decoded = json_decode( (string) self::b64url_decode( $body ), true );
			if ( ! is_array( $decoded ) || ! isset( $decoded['a'], $decoded['c'] ) ) {
				return -1;
			}
			if ( (int) $decoded['c'] !== $client_id ) {
				return -1;
			}
			return max( 0, (int) $decoded['a'] );
		}

		/**
		 * Secret used to sign cursors. Bound to the site auth salt so it
		 * is stable across requests but unguessable by clients.
		 *
		 * @return string
		 */
		private static function cursor_secret(): string {
			if ( function_exists( 'wp_salt' ) ) {
				$salt = (string) wp_salt( 'auth' );
				if ( '' !== $salt ) {
					return 'a2a-cursor|' . $salt;
				}
			}
			if ( defined( 'AUTH_KEY' ) && '' !== (string) AUTH_KEY ) {
				return 'a2a-cursor|' . (string) AUTH_KEY;
			}
			return 'a2a-cursor|redsys-a2a-default';
		}

		/**
		 * Normalise an ISO-8601 timestamp to `Y-m-d H:i:s` UTC for the
		 * store query. Returns '' when the input does not parse.
		 *
		 * @param string $iso ISO-8601 timestamp.
		 * @return string
		 */
		private static function to_mysql_utc( string $iso ): string {
			$ts = strtotime( $iso );
			return false === $ts ? '' : gmdate( 'Y-m-d H:i:s', $ts );
		}

		/**
		 * URL-safe base64 encode without padding.
		 *
		 * @param string $data Raw bytes.
		 * @return string
		 */
		private static function b64url_encode( string $data ): string {
			return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		/**
		 * URL-safe base64 decode.
		 *
		 * @param string $data Encoded string.
		 * @return string
		 */
		private static function b64url_decode( string $data ): string {
			$padded = str_pad( strtr( $data, '-_', '+/' ), strlen( $data ) % 4 === 0 ? strlen( $data ) : strlen( $data ) + ( 4 - strlen( $data ) % 4 ), '=', STR_PAD_RIGHT );
			return (string) base64_decode( $padded ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		}
	}

endif;
