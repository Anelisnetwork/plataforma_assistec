<?php
/**
 * Outbound webhook dispatcher.
 *
 * Bridges every internal ACP signal to the persistent webhook queue, signs
 * each request with HMAC-SHA256 (Stripe-style `t=...,v1=...` header), and
 * runs the worker on a 1-minute cadence (Action Scheduler when available,
 * otherwise the WP-Cron `redsys_acp_minute` interval).
 *
 * Internal hooks consumed:
 * - `redsys_acp_session_created`            -> emits `checkout_session_created`
 * - `redsys_acp_session_updated`            -> emits `checkout_session_updated`
 * - `redsys_acp_session_status_changed`     -> emits one of:
 *     `checkout_session_completed` (acp status `completed`)
 *     `checkout_session_canceled`  (acp status `canceled`)
 *     `refund_created`             (acp status `refunded`)
 *   plus `order_updated` on every transition so subscribers can listen
 *   to a single firehose if they want to.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Webhook_Dispatcher' ) ) :

	/**
	 * Class Redsys_ACP_Webhook_Dispatcher
	 */
	final class Redsys_ACP_Webhook_Dispatcher {

		const SCHEDULE_INTERVAL = 'redsys_acp_minute';
		const WORKER_HOOK       = 'redsys_acp_process_webhooks';
		const AS_GROUP          = 'redsys-acp';
		const API_VERSION       = '2025-10';
		const REQUEST_TIMEOUT   = 10;

		/**
		 * Optional callable used to deliver each webhook. Defaults to
		 * `wp_remote_post`. Tests inject a fake via `set_http_callable()`.
		 *
		 * @var callable|null
		 */
		private static $http_callable = null;

		/**
		 * Replace the HTTP transport used by `deliver_row()`. Pass `null` to
		 * fall back to `wp_remote_post`.
		 *
		 * @param callable|null $transport Replacement transport.
		 * @return void
		 */
		public static function set_http_callable( ?callable $transport ): void {
			self::$http_callable = $transport;
		}

		/**
		 * Default whitelist of supported event identifiers. Extendable via
		 * the `redsys_acp_webhook_supported_events` filter.
		 *
		 * @return array
		 */
		public static function supported_events(): array {
			$defaults = array(
				'checkout_session_created',
				'checkout_session_updated',
				'checkout_session_completed',
				'checkout_session_canceled',
				'order_updated',
				'refund_created',
			);
			$filtered = apply_filters( 'redsys_acp_webhook_supported_events', $defaults );
			return is_array( $filtered ) ? array_values( array_unique( array_map( 'strval', $filtered ) ) ) : $defaults;
		}

		/**
		 * Wire the dispatcher to internal hooks and schedule the worker.
		 */
		public static function init(): void {
			add_filter( 'cron_schedules', array( __CLASS__, 'add_minute_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- 60s interval is intentional for this delivery worker; falls back to Action Scheduler when available.

			add_action( 'redsys_acp_session_created', array( __CLASS__, 'on_session_created' ), 10, 4 );
			add_action( 'redsys_acp_session_updated', array( __CLASS__, 'on_session_updated' ), 10, 4 );
			add_action( 'redsys_acp_session_status_changed', array( __CLASS__, 'on_session_status_changed' ), 10, 4 );

			add_action( self::WORKER_HOOK, array( __CLASS__, 'process_due' ) );

			self::schedule_worker_baseline();
		}

		/**
		 * Register the `redsys_acp_minute` cron interval used as a fallback
		 * when Action Scheduler is not available.
		 *
		 * @param array $schedules Existing WP-Cron schedules.
		 * @return array
		 */
		public static function add_minute_schedule( $schedules ) {
			if ( ! is_array( $schedules ) ) {
				$schedules = array();
			}
			if ( ! isset( $schedules[ self::SCHEDULE_INTERVAL ] ) ) {
				$schedules[ self::SCHEDULE_INTERVAL ] = array(
					'interval' => MINUTE_IN_SECONDS,
					'display'  => __( 'Every minute (Redsys ACP webhook worker)', 'woocommerce-redsys' ),
				);
			}
			return $schedules;
		}

		/**
		 * Handler for `redsys_acp_session_created`.
		 *
		 * @param string      $checkout_id Checkout id.
		 * @param mixed       $order       WC_Order or null.
		 * @param array|null  $state       Session state (already in ACP shape) or null.
		 * @param string|null $provider_id Provider id resolved at create time.
		 * @return void
		 */
		public static function on_session_created( $checkout_id, $order, $state = null, $provider_id = null ): void {
			self::dispatch( 'checkout_session_created', (string) $checkout_id, $order, (string) $provider_id, is_array( $state ) ? $state : null );
		}

		/**
		 * Handler for `redsys_acp_session_updated`.
		 *
		 * @param string      $checkout_id Checkout id.
		 * @param mixed       $order       WC_Order or null.
		 * @param array|null  $state       Session state.
		 * @param string|null $provider_id Provider id.
		 * @return void
		 */
		public static function on_session_updated( $checkout_id, $order, $state = null, $provider_id = null ): void {
			self::dispatch( 'checkout_session_updated', (string) $checkout_id, $order, (string) $provider_id, is_array( $state ) ? $state : null );
		}

		/**
		 * Handler for `redsys_acp_session_status_changed`. Emits both the
		 * specific event (completed/canceled/refunded) and `order_updated`.
		 *
		 * @param string $checkout_id    Checkout id.
		 * @param string $new_acp_status Mapped ACP status (completed/canceled/...).
		 * @param mixed  $order          WC_Order or null.
		 * @param string $old_wc_status  Previous WC status (unused but kept for parity).
		 * @return void
		 */
		public static function on_session_status_changed( $checkout_id, $new_acp_status, $order = null, $old_wc_status = '' ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
			$checkout_id = (string) $checkout_id;
			if ( '' === $checkout_id ) {
				return;
			}
			$provider_id = self::provider_id_for_checkout( $checkout_id );

			$specific = self::specific_event_for_status( (string) $new_acp_status );
			if ( null !== $specific ) {
				self::dispatch( $specific, $checkout_id, $order, $provider_id, null );
			}

			// `order_updated` is always sent so an agent can subscribe to a
			// single firehose if it does not care about the specific event.
			self::dispatch( 'order_updated', $checkout_id, $order, $provider_id, null );
		}

		/**
		 * Worker entry point. Drains a batch of pending rows from the queue
		 * and delivers each one. Re-arms itself if work remains.
		 *
		 * @return void
		 */
		public static function process_due(): void {
			if ( ! class_exists( 'Redsys_ACP_Webhook_Queue' ) || ! class_exists( 'Redsys_ACP_Webhook_Store' ) ) {
				return;
			}

			$batch = (int) apply_filters( 'redsys_acp_webhook_batch_size', 25 );
			$rows  = Redsys_ACP_Webhook_Queue::pending_due( $batch );

			foreach ( $rows as $row ) {
				self::deliver_row( $row );
			}

			// If more work is queued, re-arm the worker immediately so we
			// drain the backlog without waiting a full minute.
			if ( Redsys_ACP_Webhook_Queue::pending_count() > 0 ) {
				self::schedule_worker_now();
			}
		}

		/**
		 * Deliver one queue row.
		 *
		 * @param object $row Queue row (from pending_due()).
		 * @return void
		 */
		private static function deliver_row( $row ): void {
			$id         = isset( $row->id ) ? (int) $row->id : 0;
			$webhook_id = isset( $row->webhook_id ) ? (int) $row->webhook_id : 0;
			$event_id   = isset( $row->event_id ) ? (string) $row->event_id : '';
			$event_type = isset( $row->event_type ) ? (string) $row->event_type : '';
			$payload    = isset( $row->payload ) ? (string) $row->payload : '{}';

			if ( $id <= 0 || $webhook_id <= 0 ) {
				return;
			}

			$webhook = Redsys_ACP_Webhook_Store::get( $webhook_id );
			if ( ! $webhook || empty( $webhook->enabled ) ) {
				// Subscription gone or disabled: drop the row.
				Redsys_ACP_Webhook_Queue::mark_failed( $id, 0, 'subscription disabled or removed' );
				return;
			}

			if ( apply_filters( 'redsys_acp_webhook_skip', false, $event_type, $webhook ) ) {
				Redsys_ACP_Webhook_Queue::mark_delivered( $id, 0 );
				return;
			}

			$body      = self::wrap_event_envelope( $event_id, $event_type, $payload );
			$timestamp = time();
			$signature = self::sign( $body, (string) $webhook->secret, $timestamp );
			$timeout   = (int) apply_filters( 'redsys_acp_webhook_timeout', self::REQUEST_TIMEOUT, $webhook );

			$args = array(
				'method'      => 'POST',
				'timeout'     => max( 1, $timeout ),
				'redirection' => 0,
				'blocking'    => true,
				'sslverify'   => true,
				'headers'     => array(
					'Content-Type'      => 'application/json',
					'User-Agent'        => 'Redsys-ACP-Webhooks/' . ( defined( 'REDSYS_VERSION' ) ? REDSYS_VERSION : '1.0' ),
					'X-ACP-Signature'   => $signature,
					'X-ACP-Event-Id'    => $event_id,
					'X-ACP-Event-Type'  => $event_type,
					'X-ACP-Api-Version' => self::API_VERSION,
				),
				'body'        => $body,
			);

			$args = apply_filters( 'redsys_acp_webhook_request_args', $args, $webhook, $event_type );

			$transport = self::$http_callable;
			$response  = is_callable( $transport ) ? call_user_func( $transport, (string) $webhook->url, $args ) : wp_remote_post( (string) $webhook->url, $args );

			if ( is_wp_error( $response ) ) {
				Redsys_ACP_Webhook_Queue::mark_attempt_failed( $id, 0, (string) $response->get_error_message() );
				return;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );

			if ( $code >= 200 && $code < 300 ) {
				Redsys_ACP_Webhook_Queue::mark_delivered( $id, $code );
				return;
			}

			if ( self::is_permanent_failure( $code ) ) {
				Redsys_ACP_Webhook_Queue::mark_failed( $id, $code, 'non-retryable response' );
				return;
			}

			Redsys_ACP_Webhook_Queue::mark_attempt_failed( $id, $code, 'http ' . $code );
		}

		/**
		 * Whether the upstream response code is a permanent failure that
		 * should NOT be retried (4xx other than 408/429).
		 *
		 * @param int $code HTTP status.
		 * @return bool
		 */
		private static function is_permanent_failure( int $code ): bool {
			if ( $code < 400 || $code >= 500 ) {
				return false;
			}
			if ( 408 === $code || 429 === $code ) {
				return false;
			}
			return true;
		}

		/**
		 * Send a synthetic `webhook.test` ping to a single subscriber and
		 * return a structured result the admin UI can display inline.
		 *
		 * Bypasses the queue: the call is synchronous so the merchant sees
		 * the response immediately. Reuses the same signature, headers and
		 * envelope as a regular delivery.
		 *
		 * @param int $webhook_id Webhook subscription id.
		 * @return array { ok: bool, code: int, error: string, message: string }
		 */
		public static function send_test_ping( int $webhook_id ): array {
			if ( ! class_exists( 'Redsys_ACP_Webhook_Store' ) ) {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'store_unavailable',
					'message' => __( 'Webhook store is not available.', 'woocommerce-redsys' ),
				);
			}
			$webhook = Redsys_ACP_Webhook_Store::get( $webhook_id );
			if ( ! $webhook ) {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'not_found',
					'message' => __( 'Webhook not found.', 'woocommerce-redsys' ),
				);
			}

			$event_id  = 'evt_test_' . wp_generate_password( 16, false, false );
			$envelope  = array(
				'id'          => $event_id,
				'type'        => 'webhook.test',
				'created_at'  => gmdate( 'Y-m-d\TH:i:s\Z' ),
				'api_version' => self::API_VERSION,
				'data'        => array(
					'message'     => 'This is a Redsys ACP webhook delivery test.',
					'provider_id' => isset( $webhook->provider_id ) ? (string) $webhook->provider_id : '',
				),
			);
			$body      = wp_json_encode( $envelope );
			$body      = false === $body ? '{}' : $body;
			$timestamp = time();
			$signature = self::sign( $body, (string) $webhook->secret, $timestamp );
			$timeout   = (int) apply_filters( 'redsys_acp_webhook_timeout', self::REQUEST_TIMEOUT, $webhook );

			$args = array(
				'method'      => 'POST',
				'timeout'     => max( 1, $timeout ),
				'redirection' => 0,
				'blocking'    => true,
				'sslverify'   => true,
				'headers'     => array(
					'Content-Type'      => 'application/json',
					'User-Agent'        => 'Redsys-ACP-Webhooks/' . ( defined( 'REDSYS_VERSION' ) ? REDSYS_VERSION : '1.0' ),
					'X-ACP-Signature'   => $signature,
					'X-ACP-Event-Id'    => $event_id,
					'X-ACP-Event-Type'  => 'webhook.test',
					'X-ACP-Api-Version' => self::API_VERSION,
				),
				'body'        => $body,
			);

			$transport = self::$http_callable;
			$response  = is_callable( $transport ) ? call_user_func( $transport, (string) $webhook->url, $args ) : wp_remote_post( (string) $webhook->url, $args );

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
				'message' => $ok
					? sprintf( /* translators: %d: HTTP status code */ __( 'Test ping accepted with HTTP %d.', 'woocommerce-redsys' ), $code )
					: sprintf( /* translators: %d: HTTP status code */ __( 'Test ping rejected with HTTP %d.', 'woocommerce-redsys' ), $code ),
			);
		}

		/**
		 * Build the canonical signature header value (`t=<unix>,v1=<hmac>`).
		 *
		 * The signed payload is `"<unix>\n<body>"`, identical to Stripe's
		 * webhook signing scheme so existing code samples on the agent side
		 * port verbatim.
		 *
		 * @param string $body      Raw JSON body.
		 * @param string $secret    Shared secret.
		 * @param int    $timestamp Unix timestamp.
		 * @return string
		 */
		public static function sign( string $body, string $secret, int $timestamp ): string {
			$mac = hash_hmac( 'sha256', $timestamp . "\n" . $body, $secret );
			return 't=' . $timestamp . ',v1=' . $mac;
		}

		/**
		 * Map an ACP status (as produced by `Order_Sync::map_status`) to the
		 * specific webhook event id, or null when no specific event applies.
		 *
		 * @param string $acp_status Status from Order_Sync.
		 * @return string|null
		 */
		private static function specific_event_for_status( string $acp_status ): ?string {
			switch ( $acp_status ) {
				case 'completed':
					return 'checkout_session_completed';
				case 'canceled':
					return 'checkout_session_canceled';
				case 'refunded':
					return 'refund_created';
				default:
					return null;
			}
		}

		/**
		 * Look up the provider id for a given checkout from the sessions
		 * table. Returns empty string when unknown so callers can still
		 * fan out to provider-agnostic webhooks (no provider filter).
		 *
		 * @param string $checkout_id Checkout id.
		 * @return string
		 */
		private static function provider_id_for_checkout( string $checkout_id ): string {
			if ( ! class_exists( 'Redsys_ACP_Session_Store' ) ) {
				return '';
			}
			$row = Redsys_ACP_Session_Store::get_by_checkout_id( $checkout_id );
			if ( $row && isset( $row->provider_id ) ) {
				return (string) $row->provider_id;
			}
			return '';
		}

		/**
		 * Resolve the data payload for an event and enqueue one row per
		 * matching webhook subscription.
		 *
		 * @param string     $event_type  Event id.
		 * @param string     $checkout_id Checkout id.
		 * @param mixed      $order       WC_Order or null.
		 * @param string     $provider_id Provider id (may be empty).
		 * @param array|null $state       Optional session state already on hand.
		 * @return void
		 */
		private static function dispatch( string $event_type, string $checkout_id, $order, string $provider_id, ?array $state ): void {
			if ( '' === $event_type || '' === $checkout_id ) {
				return;
			}
			if ( ! class_exists( 'Redsys_ACP_Webhook_Store' ) || ! class_exists( 'Redsys_ACP_Webhook_Queue' ) ) {
				return;
			}

			$data    = self::build_data_payload( $checkout_id, $order, $state );
			$payload = apply_filters( 'redsys_acp_webhook_event_payload', $data, $event_type, $checkout_id );

			$subscribers = Redsys_ACP_Webhook_Store::list_for_event(
				$event_type,
				'' !== $provider_id ? $provider_id : null
			);
			if ( empty( $subscribers ) ) {
				return;
			}

			foreach ( $subscribers as $webhook ) {
				if ( apply_filters( 'redsys_acp_webhook_skip', false, $event_type, $webhook ) ) {
					continue;
				}
				Redsys_ACP_Webhook_Queue::enqueue( (int) $webhook->id, $event_type, is_array( $payload ) ? $payload : array() );
			}

			self::schedule_worker_now();
		}

		/**
		 * Build the `data` portion of the event envelope. Pulls the latest
		 * state from `Checkout_Service::status()` so what the agent sees
		 * matches a `GET /checkout_sessions/{id}` issued at the same moment.
		 *
		 * @param string     $checkout_id Checkout id.
		 * @param mixed      $order       WC_Order instance or null.
		 * @param array|null $state       Optional pre-built state.
		 * @return array
		 */
		private static function build_data_payload( string $checkout_id, $order, ?array $state ): array {
			$session = $state;
			if ( null === $session && class_exists( 'Redsys_ACP_Checkout_Service' ) && method_exists( 'Redsys_ACP_Checkout_Service', 'status' ) ) {
				$session = Redsys_ACP_Checkout_Service::status( $checkout_id );
			}

			$order_data = array();
			if ( is_object( $order ) && method_exists( $order, 'get_id' ) ) {
				$order_data['id'] = (int) $order->get_id();
				if ( method_exists( $order, 'get_status' ) ) {
					$order_data['wc_status'] = (string) $order->get_status();
				}
				if ( method_exists( $order, 'get_total' ) && method_exists( $order, 'get_currency' ) ) {
					$currency               = (string) $order->get_currency();
					$order_data['total']    = self::to_minor_units( (float) $order->get_total(), $currency );
					$order_data['currency'] = $currency;
				}
			}

			return array(
				'checkout_session' => is_array( $session ) ? $session : array( 'id' => $checkout_id ),
				'order'            => $order_data,
			);
		}

		/**
		 * Wrap a stored payload into the canonical event envelope and
		 * return the JSON body string ready to send.
		 *
		 * @param string $event_id   Event id.
		 * @param string $event_type Event type.
		 * @param string $payload_json Stored payload JSON (already encoded).
		 * @return string
		 */
		private static function wrap_event_envelope( string $event_id, string $event_type, string $payload_json ): string {
			$data = json_decode( $payload_json, true );
			if ( ! is_array( $data ) ) {
				$data = array();
			}
			$envelope = array(
				'id'          => $event_id,
				'type'        => $event_type,
				'created_at'  => gmdate( 'Y-m-d\TH:i:s\Z' ),
				'api_version' => self::API_VERSION,
				'data'        => $data,
			);
			$encoded  = wp_json_encode( $envelope );
			return false === $encoded ? '{}' : $encoded;
		}

		/**
		 * Convert a major-units amount to the integer minor-units
		 * representation for the given currency. Delegates to
		 * `Redsys_ACP_Currency` when present.
		 *
		 * @param float  $amount   Amount.
		 * @param string $currency 3-letter ISO 4217 code.
		 * @return int
		 */
		private static function to_minor_units( float $amount, string $currency ): int {
			if ( class_exists( 'Redsys_ACP_Currency' ) && method_exists( 'Redsys_ACP_Currency', 'to_minor_units' ) ) {
				return (int) Redsys_ACP_Currency::to_minor_units( $amount, $currency );
			}
			return (int) round( $amount * 100 );
		}

		/**
		 * Make sure a worker run is scheduled in the near future, preferring
		 * Action Scheduler when WooCommerce ships it.
		 *
		 * @return void
		 */
		private static function schedule_worker_baseline(): void {
			if ( function_exists( 'as_next_scheduled_action' ) && function_exists( 'as_schedule_recurring_action' ) ) {
				if ( false === as_next_scheduled_action( self::WORKER_HOOK, array(), self::AS_GROUP ) ) {
					as_schedule_recurring_action( time() + MINUTE_IN_SECONDS, MINUTE_IN_SECONDS, self::WORKER_HOOK, array(), self::AS_GROUP );
				}
				return;
			}
			if ( ! wp_next_scheduled( self::WORKER_HOOK ) ) {
				wp_schedule_event( time() + MINUTE_IN_SECONDS, self::SCHEDULE_INTERVAL, self::WORKER_HOOK );
			}
		}

		/**
		 * Schedule an immediate worker run (used after enqueueing an event so
		 * agents do not wait a full minute for the first delivery).
		 *
		 * @return void
		 */
		private static function schedule_worker_now(): void {
			if ( function_exists( 'as_enqueue_async_action' ) && function_exists( 'as_next_scheduled_action' ) ) {
				if ( false === as_next_scheduled_action( self::WORKER_HOOK, array(), self::AS_GROUP ) ) {
					as_enqueue_async_action( self::WORKER_HOOK, array(), self::AS_GROUP );
				}
				return;
			}
			if ( ! wp_next_scheduled( self::WORKER_HOOK ) ) {
				wp_schedule_single_event( time() + 5, self::WORKER_HOOK );
			}
		}
	}

endif;
