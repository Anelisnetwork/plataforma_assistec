<?php
/**
 * UCP outbound webhook dispatcher.
 *
 * Bridges internal `redsys_ucp_*` hooks into the persistent queue and uses
 * `Redsys_Commerce_Webhook_Dispatcher` to sign and deliver every payload with
 * a `X-UCP-Signature` header.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Webhook_Dispatcher' ) ) :

	/**
	 * Class Redsys_UCP_Webhook_Dispatcher
	 */
	final class Redsys_UCP_Webhook_Dispatcher {

		const SCHEDULE_INTERVAL = 'redsys_ucp_minute';
		const WORKER_HOOK       = 'redsys_ucp_process_webhooks';
		const AS_GROUP          = 'redsys-ucp';
		const API_VERSION       = '1.0.0';

		/**
		 * Default whitelist of supported event identifiers.
		 *
		 * @return array<int,string>
		 */
		public static function supported_events(): array {
			$defaults = array(
				'commerce.checkout.session.created',
				'commerce.checkout.session.updated',
				'commerce.checkout.session.completed',
				'commerce.checkout.session.canceled',
				'commerce.order.updated',
				'commerce.order.refunded',
			);
			$filtered = apply_filters( 'redsys_ucp_webhook_supported_events', $defaults );
			return is_array( $filtered ) ? array_values( array_unique( array_map( 'strval', $filtered ) ) ) : $defaults;
		}

		/**
		 * Wire the dispatcher to internal hooks and schedule the worker.
		 *
		 * @return void
		 */
		public static function init(): void {
			add_filter( 'cron_schedules', array( __CLASS__, 'add_minute_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval

			add_action( 'redsys_ucp_session_created', array( __CLASS__, 'on_session_created' ), 10, 4 );
			add_action( 'redsys_ucp_session_updated', array( __CLASS__, 'on_session_updated' ), 10, 4 );
			add_action( 'redsys_ucp_session_status_changed', array( __CLASS__, 'on_session_status_changed' ), 10, 4 );

			add_action( self::WORKER_HOOK, array( __CLASS__, 'process_due' ) );

			self::schedule_worker_baseline();
		}

		/**
		 * Register the per-minute cron interval used as a fallback when
		 * Action Scheduler is not present.
		 *
		 * @param array $schedules Existing schedules.
		 * @return array
		 */
		public static function add_minute_schedule( $schedules ) {
			if ( ! is_array( $schedules ) ) {
				$schedules = array();
			}
			if ( ! isset( $schedules[ self::SCHEDULE_INTERVAL ] ) ) {
				$schedules[ self::SCHEDULE_INTERVAL ] = array(
					'interval' => MINUTE_IN_SECONDS,
					'display'  => __( 'Every minute (Redsys UCP webhook worker)', 'woocommerce-redsys' ),
				);
			}
			return $schedules;
		}

		/**
		 * Listener for the session_created hook.
		 *
		 * @param string     $session_id Session id.
		 * @param mixed      $order      WC_Order or null.
		 * @param array|null $state      Session state.
		 * @param string     $client_id  OAuth client id.
		 * @return void
		 */
		public static function on_session_created( $session_id, $order, $state = null, $client_id = '' ): void {
			self::dispatch( 'commerce.checkout.session.created', (string) $session_id, $order, (string) $client_id, is_array( $state ) ? $state : null );
		}

		/**
		 * Listener for the session_updated hook.
		 *
		 * @param string     $session_id Session id.
		 * @param mixed      $order      WC_Order or null.
		 * @param array|null $state      Session state.
		 * @param string     $client_id  OAuth client id.
		 * @return void
		 */
		public static function on_session_updated( $session_id, $order, $state = null, $client_id = '' ): void {
			self::dispatch( 'commerce.checkout.session.updated', (string) $session_id, $order, (string) $client_id, is_array( $state ) ? $state : null );
		}

		/**
		 * Listener for status changes.
		 *
		 * @param string $session_id     Session id.
		 * @param string $new_ucp_status Mapped UCP status.
		 * @param mixed  $order          WC_Order or null.
		 * @param string $old_wc_status  Previous WC status.
		 * @return void
		 */
		public static function on_session_status_changed( $session_id, $new_ucp_status, $order = null, $old_wc_status = '' ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
			$session_id = (string) $session_id;
			if ( '' === $session_id ) {
				return;
			}
			$client_id = self::client_id_for_session( $session_id );

			$specific = self::specific_event_for_status( (string) $new_ucp_status );
			if ( null !== $specific ) {
				self::dispatch( $specific, $session_id, $order, $client_id, null );
			}
			self::dispatch( 'commerce.order.updated', $session_id, $order, $client_id, null );
		}

		/**
		 * Worker entry point.
		 *
		 * @return void
		 */
		public static function process_due(): void {
			$batch = (int) apply_filters( 'redsys_ucp_webhook_batch_size', 25 );
			$rows  = Redsys_UCP_Webhook_Queue::pending_due( $batch );

			foreach ( $rows as $row ) {
				self::deliver_row( $row );
			}

			if ( Redsys_UCP_Webhook_Queue::pending_count() > 0 ) {
				self::schedule_worker_now();
			}
		}

		/**
		 * Deliver one row.
		 *
		 * @param object $row Queue row.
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
			$webhook = Redsys_UCP_Webhook_Store::get( $webhook_id );
			if ( ! $webhook || empty( $webhook->enabled ) ) {
				Redsys_UCP_Webhook_Queue::mark_failed( $id, 0, 'subscription disabled or removed' );
				return;
			}

			$body   = Redsys_Commerce_Webhook_Dispatcher::wrap_event_envelope( $event_id, $event_type, $payload, self::API_VERSION );
			$result = Redsys_Commerce_Webhook_Dispatcher::deliver(
				array(
					'url'         => (string) $webhook->url,
					'protocol'    => 'ucp',
					'secret'      => (string) $webhook->secret,
					'event_id'    => $event_id,
					'event_type'  => $event_type,
					'body'        => $body,
					'api_version' => self::API_VERSION,
					'timeout'     => (int) apply_filters( 'redsys_ucp_webhook_timeout', 10, $webhook ),
				)
			);

			if ( $result['ok'] ) {
				Redsys_UCP_Webhook_Queue::mark_delivered( $id, (int) $result['code'] );
				return;
			}
			if ( Redsys_Commerce_Webhook_Dispatcher::is_permanent_failure( (int) $result['code'] ) ) {
				Redsys_UCP_Webhook_Queue::mark_failed( $id, (int) $result['code'], (string) $result['message'] );
				return;
			}
			Redsys_UCP_Webhook_Queue::mark_attempt_failed( $id, (int) $result['code'], (string) $result['message'] );
		}

		/**
		 * Resolve the OAuth client id stored on the session row.
		 *
		 * @param string $session_id Session id.
		 * @return string
		 */
		private static function client_id_for_session( string $session_id ): string {
			$row = Redsys_UCP_Session_Store::get_by_session_id( $session_id );
			if ( $row && isset( $row->client_id ) ) {
				return (string) $row->client_id;
			}
			return '';
		}

		/**
		 * Map the UCP status to the specific event id.
		 *
		 * @param string $ucp_status UCP status.
		 * @return string|null
		 */
		private static function specific_event_for_status( string $ucp_status ): ?string {
			switch ( $ucp_status ) {
				case 'completed':
					return 'commerce.checkout.session.completed';
				case 'canceled':
					return 'commerce.checkout.session.canceled';
				case 'refunded':
					return 'commerce.order.refunded';
				default:
					return null;
			}
		}

		/**
		 * Enqueue rows for every matching subscription.
		 *
		 * @param string     $event_type Event type id.
		 * @param string     $session_id Session id.
		 * @param mixed      $order      WC_Order or null.
		 * @param string     $client_id  Client id (may be empty).
		 * @param array|null $state      Optional pre-built state.
		 * @return void
		 */
		private static function dispatch( string $event_type, string $session_id, $order, string $client_id, ?array $state ): void {
			if ( '' === $event_type || '' === $session_id ) {
				return;
			}

			$data    = array(
				'checkout_session' => is_array( $state ) ? $state : array( 'id' => $session_id ),
				'order'            => self::order_payload( $order ),
			);
			$payload = apply_filters( 'redsys_ucp_webhook_event_payload', $data, $event_type, $session_id );

			$subscribers = Redsys_UCP_Webhook_Store::list_for_event(
				$event_type,
				'' !== $client_id ? $client_id : null
			);
			if ( empty( $subscribers ) ) {
				return;
			}

			foreach ( $subscribers as $webhook ) {
				if ( apply_filters( 'redsys_ucp_webhook_skip', false, $event_type, $webhook ) ) {
					continue;
				}
				Redsys_UCP_Webhook_Queue::enqueue( (int) $webhook->id, $event_type, is_array( $payload ) ? $payload : array() );
			}

			self::schedule_worker_now();
		}

		/**
		 * Mini representation of the order suitable for embedding in events.
		 *
		 * @param mixed $order WC_Order or null.
		 * @return array
		 */
		private static function order_payload( $order ): array {
			$out = array();
			if ( is_object( $order ) && method_exists( $order, 'get_id' ) ) {
				$out['id'] = (int) $order->get_id();
				if ( method_exists( $order, 'get_status' ) ) {
					$out['wc_status'] = (string) $order->get_status();
				}
				if ( method_exists( $order, 'get_total' ) && method_exists( $order, 'get_currency' ) ) {
					$currency        = (string) $order->get_currency();
					$out['total']    = (float) $order->get_total();
					$out['currency'] = $currency;
				}
			}
			return $out;
		}

		/**
		 * Send a synthetic `webhook.test` ping to a single subscriber and
		 * return a structured result the admin UI can display inline. Bypasses
		 * the queue so the merchant sees the response immediately. Reuses the
		 * shared dispatcher so the signature/header/envelope shape matches a
		 * regular delivery.
		 *
		 * @param int $webhook_id Webhook subscription id.
		 * @return array { ok: bool, code: int, error: string, message: string }
		 */
		public static function send_test_ping( int $webhook_id ): array {
			if ( ! class_exists( 'Redsys_UCP_Webhook_Store' ) ) {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'store_unavailable',
					'message' => __( 'Webhook store is not available.', 'woocommerce-redsys' ),
				);
			}
			$webhook = Redsys_UCP_Webhook_Store::get( $webhook_id );
			if ( ! $webhook ) {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'not_found',
					'message' => __( 'Webhook not found.', 'woocommerce-redsys' ),
				);
			}

			$event_id = 'evt_test_' . wp_generate_password( 16, false, false );
			$payload  = wp_json_encode(
				array(
					'message'   => 'This is a Redsys UCP webhook delivery test.',
					'client_id' => isset( $webhook->client_id ) ? (string) $webhook->client_id : '',
				)
			);
			$payload  = false === $payload ? '{}' : $payload;
			$body     = Redsys_Commerce_Webhook_Dispatcher::wrap_event_envelope( $event_id, 'webhook.test', $payload, self::API_VERSION );

			return Redsys_Commerce_Webhook_Dispatcher::deliver(
				array(
					'url'         => (string) $webhook->url,
					'protocol'    => 'ucp',
					'secret'      => (string) $webhook->secret,
					'event_id'    => $event_id,
					'event_type'  => 'webhook.test',
					'body'        => $body,
					'api_version' => self::API_VERSION,
					'timeout'     => (int) apply_filters( 'redsys_ucp_webhook_timeout', 10, $webhook ),
				)
			);
		}

		/**
		 * Schedule the recurring worker if it is not already armed.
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
		 * Schedule an immediate worker run.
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
