<?php
/**
 * Push event dispatcher for api.joseconti.com.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @since 28.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redsys_App_Push_Events.
 */
class Redsys_App_Push_Events {
	/**
	 * API client.
	 *
	 * @var Redsys_App_Api_Client
	 */
	protected $api_client;

	/**
	 * Constructor.
	 *
	 * @param Redsys_App_Api_Client $api_client API client.
	 */
	public function __construct( Redsys_App_Api_Client $api_client ) {
		$this->api_client = $api_client;
	}

	/**
	 * Registers hooks.
	 */
	public function register() {
		add_action( 'redsys_post_payment_complete', array( $this, 'handle_payment_success' ), 10, 1 );
		add_action( 'redsys_post_payment_error', array( $this, 'handle_payment_error' ), 10, 2 );

		// Generic hook to allow other parts of the plugin to send push events.
		add_action( 'redsys_app_push_event', array( $this, 'send_custom_event' ), 10, 2 );
	}

	/**
	 * Handles payment success.
	 *
	 * @param int $order_id Order ID.
	 */
	public function handle_payment_success( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$title = __( 'Payment completed', 'woocommerce-redsys' );
		$body  = sprintf(
			/* translators: %s: order number. */
			__( 'Order #%s has been paid successfully.', 'woocommerce-redsys' ),
			$order->get_order_number()
		);

		$this->dispatch_push(
			array(
				'event_type' => 'payment.success',
				'title'      => $title,
				'body'       => $body,
				'metadata'   => $this->get_order_metadata( $order ),
			)
		);
	}

	/**
	 * Handles payment error.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $error    Error message.
	 */
	public function handle_payment_error( $order_id, $error = '' ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$reason = sanitize_text_field( $error );
		$title  = __( 'Payment failed', 'woocommerce-redsys' );
		$body   = sprintf(
			/* translators: %s: order number. */
			__( 'Order #%s payment failed.', 'woocommerce-redsys' ),
			$order->get_order_number()
		);

		if ( '' !== $reason ) {
			$body .= ' ' . $reason;
		}

		$this->dispatch_push(
			array(
				'event_type' => 'payment.failed',
				'title'      => $title,
				'body'       => $body,
				'metadata'   => $this->get_order_metadata( $order, $reason ),
			)
		);
	}

	/**
	 * Sends a custom event via hook.
	 *
	 * @param string $event_type Event type (e.g., payment.success).
	 * @param array  $payload    Additional payload.
	 */
	public function send_custom_event( $event_type, $payload = array() ) {
		if ( empty( $event_type ) ) {
			return;
		}

		$payload               = is_array( $payload ) ? $payload : array();
		$payload['event_type'] = $this->sanitize_event_type( $event_type );

		$this->dispatch_push( $payload );
	}

	/**
	 * Dispatches push payload to the API.
	 *
	 * @param array $payload Payload.
	 */
	protected function dispatch_push( array $payload ) {
		if ( ! $this->should_send() ) {
			return;
		}

		if ( empty( $payload['event_type'] ) ) {
			return;
		}

		$license_key = $this->api_client->get_license_key();
		if ( empty( $payload['license_key'] ) ) {
			$payload['license_key'] = $license_key;
		}

		$site_domain = $this->api_client->get_site_domain();
		if ( is_wp_error( $site_domain ) ) {
			if ( function_exists( 'WCRed' ) ) {
				WCRed()->log( 'redsys-app-api', 'Push send skipped: missing site domain.' );
			}
			return;
		}

		if ( empty( $payload['site_domain'] ) ) {
			$payload['site_domain'] = $site_domain;
		}

		$response = $this->api_client->send_push( $payload );
		if ( is_wp_error( $response ) && function_exists( 'WCRed' ) ) {
			WCRed()->log( 'redsys-app-api', 'Push send error: ' . $response->get_error_message() );
		}
	}

	/**
	 * Checks whether pushes should be sent.
	 *
	 * @return bool
	 */
	protected function should_send() {
		if ( ! $this->api_client->is_enabled() ) {
			return false;
		}

		$license_key = $this->api_client->get_license_key();
		if ( '' === $license_key ) {
			return false;
		}

		if ( function_exists( 'WCRed' ) && is_callable( array( WCRed(), 'check_product_key' ) ) ) {
			$is_active = WCRed()->check_product_key();
			if ( true !== $is_active ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Builds metadata from an order.
	 *
	 * @param WC_Order $order  Order.
	 * @param string   $reason Optional reason.
	 * @return array
	 */
	protected function get_order_metadata( WC_Order $order, $reason = '' ) {
		$metadata = array(
			'order_id' => $order->get_id(),
			'amount'   => (float) $order->get_total(),
			'currency' => $order->get_currency(),
		);

		if ( '' !== $reason ) {
			$metadata['reason'] = $reason;
		}

		return $metadata;
	}

	/**
	 * Sanitizes event type while preserving dots.
	 *
	 * @param string $event_type Event type.
	 * @return string
	 */
	protected function sanitize_event_type( $event_type ) {
		$event_type = (string) $event_type;
		$event_type = preg_replace( '/[^a-zA-Z0-9._-]/', '', $event_type );
		return $event_type;
	}
}
