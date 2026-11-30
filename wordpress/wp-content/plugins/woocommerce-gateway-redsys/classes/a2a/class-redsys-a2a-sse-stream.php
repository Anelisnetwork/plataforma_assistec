<?php
/**
 * Server-Sent Events stream for a single A2A task.
 *
 * Backs `GET /wp-json/wc-redsys-a2a/v1/tasks/{taskId}/stream`, the URL a
 * client receives in the `stream_url` field of a `tasks/sendSubscribe`
 * response. The connection stays open and emits one `task-update` event
 * every time the task advances (its `last_event_seq` grows), plus a
 * comment heartbeat every 15 seconds of silence so proxies do not drop
 * an idle connection. The stream closes when the task reaches a terminal
 * state or the per-connection budget expires, at which point a spec-
 * compliant client reconnects with `Last-Event-ID`.
 *
 * Resumability: the client sends the sequence number of the last event
 * it processed in the `Last-Event-ID` header (or `?last_event_id=` for
 * EventSource). On (re)connect we immediately replay the current task
 * state when its sequence is newer, so no transition is ever missed
 * across a dropped connection.
 *
 * WordPress' REST transport buffers a normal JSON response, which is the
 * opposite of what SSE needs. The route callback therefore takes over
 * the response itself: it streams with `echo`/`flush()` and `exit`s
 * before the REST server can serialize anything. The pure helpers
 * (`format_event`, `parse_last_event_id`, `task_event`) are isolated so
 * they can be unit-tested without a live socket.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_SSE_Stream' ) ) :

	/**
	 * Class Redsys_A2A_SSE_Stream
	 */
	final class Redsys_A2A_SSE_Stream {

		/**
		 * Maximum lifetime of a single stream connection, in seconds. The
		 * client is expected to reconnect (with Last-Event-ID) once a
		 * stream closes, so this only bounds how long one socket lives.
		 */
		const MAX_DURATION_SECONDS = 300;

		/**
		 * Seconds of silence before a heartbeat comment is emitted.
		 */
		const HEARTBEAT_SECONDS = 15;

		/**
		 * How often the task row is polled for changes, in seconds.
		 */
		const POLL_INTERVAL_SECONDS = 2;

		/**
		 * Event name carried by every task snapshot frame.
		 */
		const EVENT_NAME = 'task-update';

		/**
		 * REST callback for the stream route.
		 *
		 * Returns a normal `WP_REST_Response` (which the REST server then
		 * serializes) only on the auth / not-found error paths. On the
		 * happy path it switches the connection to SSE and never returns —
		 * it streams and `exit`s.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return WP_REST_Response|void
		 */
		public static function route_stream( $request ) {
			$resolved = self::authenticate_and_resolve( $request );
			if ( $resolved instanceof WP_REST_Response ) {
				return $resolved;
			}

			self::send_stream_headers();
			self::stream( $resolved, self::parse_last_event_id( $request ) );
			exit;
		}

		/**
		 * Authenticate the caller and resolve the task they own.
		 *
		 * Mirrors `tasks/get`: a task that does not belong to the caller is
		 * reported as not-found so the surface never discloses the
		 * existence of another client's task.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return object|WP_REST_Response Task row, or an error response.
		 */
		private static function authenticate_and_resolve( $request ) {
			if ( ! class_exists( 'Redsys_A2A_Auth' ) || ! class_exists( 'Redsys_A2A_Task_Store' ) ) {
				return new WP_REST_Response(
					array(
						'error'   => 'a2a_unavailable',
						'message' => 'A2A subsystem unavailable.',
					),
					503
				);
			}

			$context = Redsys_A2A_Auth::authenticate( $request );
			if ( $context instanceof WP_Error ) {
				$status = (int) ( $context->get_error_data()['status'] ?? 401 );
				return new WP_REST_Response(
					array(
						'error'   => $context->get_error_code(),
						'message' => $context->get_error_message(),
					),
					$status
				);
			}

			$authorized = Redsys_A2A_Auth::authorize( $context, '' );
			if ( $authorized instanceof WP_Error ) {
				$status = (int) ( $authorized->get_error_data()['status'] ?? 403 );
				return new WP_REST_Response(
					array(
						'error'   => $authorized->get_error_code(),
						'message' => $authorized->get_error_message(),
					),
					$status
				);
			}

			$task_id   = sanitize_text_field( (string) $request->get_param( 'taskId' ) );
			$caller_id = (int) ( $context['client']->id ?? 0 );
			$task      = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
			if ( ! $task || (int) $task->client_id !== $caller_id ) {
				return new WP_REST_Response(
					array(
						'error'   => 'task_not_found',
						'message' => 'Unknown task_id.',
					),
					404
				);
			}

			return $task;
		}

		/**
		 * Emit the SSE response headers and turn off every output buffer so
		 * each frame reaches the client immediately.
		 *
		 * @return void
		 */
		private static function send_stream_headers(): void {
			if ( function_exists( 'nocache_headers' ) ) {
				nocache_headers();
			}
			if ( ! headers_sent() ) {
				header( 'Content-Type: text/event-stream; charset=utf-8' );
				header( 'Cache-Control: no-cache, no-store, must-revalidate' );
				header( 'Connection: keep-alive' );
				// Defeat nginx/FastCGI response buffering for this route.
				header( 'X-Accel-Buffering: no' );
				header( 'X-Content-Type-Options: nosniff' );
			}
			while ( ob_get_level() > 0 ) {
				ob_end_flush();
			}
		}

		/**
		 * The streaming loop. Polls the task row, emits a frame on every
		 * sequence bump, heartbeats on silence, and returns when the task
		 * is terminal, the connection drops, or the time budget is spent.
		 *
		 * @param object $task          Task row resolved for the caller.
		 * @param int    $last_seen_seq Sequence the client already processed.
		 * @return void
		 */
		private static function stream( object $task, int $last_seen_seq ): void {
			$task_id    = (string) $task->task_id;
			$started_at = time();
			$last_beat  = time();
			$last_seq   = $last_seen_seq;

			// Replay the current state on connect when it is newer than what
			// the client last saw (or when the client sent no cursor at all).
			$current = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
			if ( $current ) {
				$seq = (int) $current->last_event_seq;
				if ( 0 === $last_seq || $seq > $last_seq ) {
					echo self::task_event( $current ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					self::flush();
					$last_seq  = $seq;
					$last_beat = time();
				}
				if ( Redsys_A2A_Task_State_Machine::is_terminal( (string) $current->state ) ) {
					return;
				}
			}

			while ( ! connection_aborted() && ( time() - $started_at ) < self::MAX_DURATION_SECONDS ) {
				sleep( self::POLL_INTERVAL_SECONDS );

				$current = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
				if ( ! $current ) {
					break;
				}

				$seq = (int) $current->last_event_seq;
				if ( $seq > $last_seq ) {
					echo self::task_event( $current ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					self::flush();
					$last_seq  = $seq;
					$last_beat = time();

					if ( Redsys_A2A_Task_State_Machine::is_terminal( (string) $current->state ) ) {
						break;
					}
				} elseif ( ( time() - $last_beat ) >= self::HEARTBEAT_SECONDS ) {
					echo ": heartbeat\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					self::flush();
					$last_beat = time();
				}
			}
		}

		/**
		 * Flush the current frame out to the socket.
		 *
		 * @return void
		 */
		private static function flush(): void {
			@flush(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		/**
		 * Build the SSE frame describing a task's current public state.
		 *
		 * @param object $task Task row.
		 * @return string
		 */
		public static function task_event( object $task ): string {
			return self::format_event(
				(int) $task->last_event_seq,
				self::EVENT_NAME,
				Redsys_A2A_Task_Store::to_public_array( $task )
			);
		}

		/**
		 * Format one SSE frame. The payload is JSON-encoded on a single
		 * line so it never needs to be split across multiple `data:` lines.
		 *
		 * @param int                 $id    Event id (the task sequence number).
		 * @param string              $event Event name.
		 * @param array<string,mixed> $data  Event payload.
		 * @return string
		 */
		public static function format_event( int $id, string $event, array $data ): string {
			$json = (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			return 'id: ' . $id . "\n"
				. 'event: ' . $event . "\n"
				. 'data: ' . $json . "\n\n";
		}

		/**
		 * Resolve the resume cursor from the request: the standard
		 * `Last-Event-ID` header, falling back to a `?last_event_id=` query
		 * arg for EventSource clients that cannot set headers.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return int
		 */
		public static function parse_last_event_id( $request ): int {
			if ( ! $request instanceof WP_REST_Request ) {
				return 0;
			}
			$value = (string) $request->get_header( 'last_event_id' );
			if ( '' === $value ) {
				$value = (string) $request->get_param( 'last_event_id' );
			}
			return max( 0, (int) $value );
		}
	}

endif;
