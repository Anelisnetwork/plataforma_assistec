<?php
/**
 * Outbound push-notification dispatcher for A2A tasks.
 *
 * When a task advances asynchronously — typically after the shopper
 * finishes SCA and the signed Redsys IPN moves the task via the webhook
 * glue — a client that registered a `push_url` on `tasks/send` is
 * notified out of band. This dispatcher owns that delivery: it signs the
 * body with the client's shared secret, POSTs it, and retries with
 * back-off on transient failures.
 *
 * Why not reuse `Redsys_UCP_Webhook_Dispatcher`? That dispatcher fans a
 * single event out to many merchant-managed subscriptions stored in its
 * own tables, signs with the Stripe-style `t=...,v1=...` header (or RFC
 * 9421), and is driven by `redsys_ucp_*` hooks. A2A push is point-to-
 * point (one `push_url` per task), uses the GitHub-style
 * `X-A2A-Signature: sha256=...` plus an `X-A2A-Timestamp` header the plan
 * mandates, and carries no subscription registry. So this is a dedicated
 * class — but it reuses the shared retry classification
 * (`Redsys_Commerce_Webhook_Dispatcher::is_permanent_failure()`) and the
 * same injectable-transport testing seam, and records every delivery in
 * the existing A2A audit log instead of a new queue table.
 *
 * Retries: the first attempt is dispatched asynchronously through Action
 * Scheduler; each transient failure reschedules the next attempt after
 * 1m, 5m, 30m and 2h respectively, up to four retries. A 4xx (other than
 * 408/429) is permanent and stops immediately.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Push_Dispatcher' ) ) :

	/**
	 * Class Redsys_A2A_Push_Dispatcher
	 */
	final class Redsys_A2A_Push_Dispatcher {

		/**
		 * Action Scheduler / wp-cron hook that delivers one attempt.
		 */
		const WORKER_HOOK = 'redsys_a2a_push_deliver';

		/**
		 * Action Scheduler group.
		 */
		const AS_GROUP = 'redsys-a2a';

		/**
		 * Maximum number of retries after the initial attempt.
		 */
		const MAX_RETRIES = 4;

		/**
		 * Back-off (seconds) before retry N, indexed by the zero-based
		 * attempt that just failed: 1m, 5m, 30m, 2h.
		 *
		 * @var array<int,int>
		 */
		const RETRY_SCHEDULE = array( 60, 300, 1800, 7200 );

		/**
		 * Signature header name (GitHub-style `sha256=<hex>`).
		 */
		const SIGNATURE_HEADER = 'X-A2A-Signature';

		/**
		 * Timestamp header name (Unix seconds; bound into the signature).
		 */
		const TIMESTAMP_HEADER = 'X-A2A-Timestamp';

		/**
		 * HTTP delivery timeout, seconds.
		 */
		const REQUEST_TIMEOUT = 10;

		/**
		 * Idempotent registration flag.
		 *
		 * @var bool
		 */
		private static $registered = false;

		/**
		 * Optional HTTP transport override. Defaults to wp_remote_post.
		 * Tests inject a fake here.
		 *
		 * @var callable|null
		 */
		private static $http_callable = null;

		/**
		 * Optional scheduler override. Receives (array $args, int $delay).
		 * Tests inject a recorder here to assert retry behaviour without
		 * Action Scheduler.
		 *
		 * @var callable|null
		 */
		private static $scheduler = null;

		/**
		 * Replace the HTTP transport. Pass null to restore wp_remote_post.
		 *
		 * @param callable|null $transport Custom transport.
		 * @return void
		 */
		public static function set_http_callable( ?callable $transport ): void {
			self::$http_callable = $transport;
		}

		/**
		 * Replace the scheduler. Pass null to restore Action Scheduler.
		 *
		 * @param callable|null $scheduler Custom scheduler.
		 * @return void
		 */
		public static function set_scheduler( ?callable $scheduler ): void {
			self::$scheduler = $scheduler;
		}

		/**
		 * Wire the dispatcher to the task lifecycle hooks. Idempotent.
		 *
		 * @return void
		 */
		public static function register(): void {
			if ( self::$registered ) {
				return;
			}
			self::$registered = true;

			add_action( 'redsys_a2a_task_advanced', array( __CLASS__, 'on_task_advanced' ), 10, 3 );
			add_action( 'redsys_a2a_task_refunded', array( __CLASS__, 'on_task_refunded' ), 10, 3 );
			add_action( self::WORKER_HOOK, array( __CLASS__, 'run_scheduled' ), 10, 1 );
		}

		/**
		 * React to a task advancing (fired by the webhook glue).
		 *
		 * @param string              $task_id A2A task uuid.
		 * @param string              $state   New state.
		 * @param array<string,mixed> $event   Event payload merged into artifacts.
		 * @return void
		 */
		public static function on_task_advanced( string $task_id, string $state, array $event ): void {
			self::enqueue(
				$task_id,
				'task.advanced',
				array(
					'state' => $state,
					'event' => $event,
				)
			);
		}

		/**
		 * React to a refund recorded against a task.
		 *
		 * @param string     $task_id  A2A task uuid.
		 * @param int        $order_id WC order id.
		 * @param float|null $amount   Amount refunded.
		 * @return void
		 */
		public static function on_task_refunded( string $task_id, int $order_id, $amount ): void {
			self::enqueue(
				$task_id,
				'task.refunded',
				array(
					'wc_order_id'  => (int) $order_id,
					'amount_cents' => null === $amount ? null : (int) round( (float) $amount * 100 ),
				)
			);
		}

		/**
		 * Schedule the first (immediate) delivery attempt for a task, but
		 * only when the client registered a push_url for it.
		 *
		 * @param string              $task_id    Task uuid.
		 * @param string              $event_type Event type identifier.
		 * @param array<string,mixed> $extra      Event-specific payload.
		 * @return void
		 */
		private static function enqueue( string $task_id, string $event_type, array $extra ): void {
			if ( ! class_exists( 'Redsys_A2A_Task_Store' ) ) {
				return;
			}
			$task = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
			if ( ! $task || '' === Redsys_A2A_Task_Store::push_url_of( $task ) ) {
				return;
			}

			self::schedule(
				array(
					'task_id'    => $task_id,
					'event_type' => $event_type,
					'extra'      => $extra,
					'attempt'    => 0,
				),
				0
			);
		}

		/**
		 * Schedule a delivery attempt after `$delay` seconds. Prefers
		 * Action Scheduler, falls back to wp-cron, and finally — when no
		 * scheduler exists at all (CLI / tests) — runs an immediate attempt
		 * inline so a delivery is never silently dropped.
		 *
		 * @param array<string,mixed> $args  Delivery descriptor.
		 * @param int                 $delay Seconds to wait.
		 * @return void
		 */
		private static function schedule( array $args, int $delay ): void {
			if ( is_callable( self::$scheduler ) ) {
				call_user_func( self::$scheduler, $args, $delay );
				return;
			}

			$payload = array( $args );

			if ( $delay <= 0 && function_exists( 'as_enqueue_async_action' ) ) {
				as_enqueue_async_action( self::WORKER_HOOK, $payload, self::AS_GROUP );
				return;
			}
			if ( function_exists( 'as_schedule_single_action' ) ) {
				as_schedule_single_action( time() + max( 0, $delay ), self::WORKER_HOOK, $payload, self::AS_GROUP );
				return;
			}
			if ( function_exists( 'wp_schedule_single_event' ) ) {
				wp_schedule_single_event( time() + max( 0, $delay ), self::WORKER_HOOK, $payload );
				return;
			}
			if ( $delay <= 0 ) {
				self::run_scheduled( $args );
			}
		}

		/**
		 * Worker callback: deliver one attempt and decide whether to retry.
		 *
		 * @param mixed $args Delivery descriptor (array) as scheduled.
		 * @return void
		 */
		public static function run_scheduled( $args ): void {
			if ( ! is_array( $args ) || ! class_exists( 'Redsys_A2A_Task_Store' ) ) {
				return;
			}
			$task_id    = (string) ( $args['task_id'] ?? '' );
			$event_type = (string) ( $args['event_type'] ?? '' );
			$extra      = isset( $args['extra'] ) && is_array( $args['extra'] ) ? $args['extra'] : array();
			$attempt    = (int) ( $args['attempt'] ?? 0 );

			$task = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
			if ( ! $task ) {
				return;
			}

			$result = self::deliver_once( $task, $event_type, $extra );

			if ( $result['ok'] ) {
				self::log( $task, $args, $result, true );
				return;
			}

			$permanent = class_exists( 'Redsys_Commerce_Webhook_Dispatcher' )
				&& Redsys_Commerce_Webhook_Dispatcher::is_permanent_failure( (int) $result['code'] );

			$next_delay = $permanent ? null : self::next_delay( $attempt );
			if ( null !== $next_delay ) {
				$next            = $args;
				$next['attempt'] = $attempt + 1;
				self::schedule( $next, $next_delay );
			}

			self::log( $task, $args, $result, false );
		}

		/**
		 * Back-off before the retry that follows a failed attempt, or null
		 * when the retry budget is exhausted.
		 *
		 * @param int $failed_attempt Zero-based attempt that just failed.
		 * @return int|null
		 */
		public static function next_delay( int $failed_attempt ): ?int {
			if ( $failed_attempt < 0 || $failed_attempt >= self::MAX_RETRIES ) {
				return null;
			}
			$schedule = self::RETRY_SCHEDULE;
			return isset( $schedule[ $failed_attempt ] ) ? (int) $schedule[ $failed_attempt ] : null;
		}

		/**
		 * Perform a single signed delivery. Returns a normalized result.
		 *
		 * @param object              $task       Task row.
		 * @param string              $event_type Event type identifier.
		 * @param array<string,mixed> $extra      Event-specific payload.
		 * @return array{ok:bool, code:int, error:string, message:string}
		 */
		public static function deliver_once( object $task, string $event_type, array $extra ): array {
			$url = Redsys_A2A_Task_Store::push_url_of( $task );
			if ( '' === $url ) {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'no_url',
					'message' => 'No push URL configured for task.',
				);
			}

			$body      = self::build_body( $task, $event_type, $extra );
			$secret    = Redsys_A2A_Task_Store::push_secret_of( $task );
			$timestamp = time();
			$headers   = self::build_headers( $body, $secret, $timestamp, $event_type, (string) $task->task_id );

			$request_args = array(
				'method'      => 'POST',
				'timeout'     => self::REQUEST_TIMEOUT,
				'redirection' => 0,
				'blocking'    => true,
				'sslverify'   => true,
				'headers'     => $headers,
				'body'        => $body,
			);

			$transport = self::$http_callable;
			if ( is_callable( $transport ) ) {
				$response = call_user_func( $transport, $url, $request_args );
			} elseif ( function_exists( 'wp_remote_post' ) ) {
				$response = wp_remote_post( $url, $request_args );
			} else {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'no_transport',
					'message' => 'No HTTP transport available.',
				);
			}

			if ( is_wp_error( $response ) ) {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'transport',
					'message' => (string) $response->get_error_message(),
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$ok   = $code >= 200 && $code < 300;

			return array(
				'ok'      => $ok,
				'code'    => $code,
				'error'   => $ok ? '' : 'http',
				'message' => $ok ? 'Delivered with HTTP ' . $code : 'Rejected with HTTP ' . $code,
			);
		}

		/**
		 * Compute the `X-A2A-Signature` value. The HMAC is taken over
		 * `<timestamp>.<body>` so a captured body cannot be replayed under
		 * a different timestamp.
		 *
		 * @param string $body      Raw JSON body.
		 * @param string $secret    Shared secret.
		 * @param int    $timestamp Unix timestamp.
		 * @return string
		 */
		public static function sign( string $body, string $secret, int $timestamp ): string {
			return 'sha256=' . hash_hmac( 'sha256', $timestamp . '.' . $body, $secret );
		}

		/**
		 * Build the outbound header set for one delivery.
		 *
		 * @param string $body       Raw JSON body.
		 * @param string $secret     Shared secret.
		 * @param int    $timestamp  Unix timestamp.
		 * @param string $event_type Event type identifier.
		 * @param string $task_id    Task uuid.
		 * @return array<string,string>
		 */
		public static function build_headers( string $body, string $secret, int $timestamp, string $event_type, string $task_id ): array {
			$ua = 'Redsys-A2A-Push/' . ( defined( 'REDSYS_VERSION' ) ? REDSYS_VERSION : '1.0' );
			return array(
				'Content-Type'         => 'application/json',
				'User-Agent'           => $ua,
				self::SIGNATURE_HEADER => self::sign( $body, $secret, $timestamp ),
				self::TIMESTAMP_HEADER => (string) $timestamp,
				'X-A2A-Event-Type'     => $event_type,
				'X-A2A-Task-Id'        => $task_id,
			);
		}

		/**
		 * Build the JSON body delivered to the client. Carries the public
		 * task projection (never the push secret) plus the event detail.
		 *
		 * @param object              $task       Task row.
		 * @param string              $event_type Event type identifier.
		 * @param array<string,mixed> $extra      Event-specific payload.
		 * @return string
		 */
		public static function build_body( object $task, string $event_type, array $extra ): string {
			$envelope = array(
				'type'       => $event_type,
				'created_at' => gmdate( 'Y-m-d\TH:i:s\Z' ),
				'task'       => Redsys_A2A_Task_Store::to_public_array( $task ),
				'event'      => $extra,
			);
			$json     = wp_json_encode( $envelope, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			return false === $json ? '{}' : $json;
		}

		/**
		 * Record a delivery attempt in the A2A audit log. The push secret
		 * never appears here — only the event type, attempt index and the
		 * transport result message (already free of card/token data).
		 *
		 * @param object              $task   Task row.
		 * @param array<string,mixed> $args   Delivery descriptor.
		 * @param array<string,mixed> $result deliver_once() result.
		 * @param bool                $ok     Whether the delivery succeeded.
		 * @return void
		 */
		private static function log( object $task, array $args, array $result, bool $ok ): void {
			if ( ! class_exists( 'Redsys_A2A_Audit_Log' ) ) {
				return;
			}
			Redsys_A2A_Audit_Log::record(
				array(
					'client_id'   => isset( $task->client_id ) ? (int) $task->client_id : null,
					'task_id'     => (string) $task->task_id,
					'skill_id'    => (string) $task->skill_id,
					'event_type'  => $ok ? 'push_delivered' : 'push_failed',
					'http_status' => (int) ( $result['code'] ?? 0 ),
					'payload'     => array(
						'event_type' => (string) ( $args['event_type'] ?? '' ),
						'attempt'    => (int) ( $args['attempt'] ?? 0 ),
						'message'    => (string) ( $result['message'] ?? '' ),
					),
				)
			);
		}
	}

endif;
