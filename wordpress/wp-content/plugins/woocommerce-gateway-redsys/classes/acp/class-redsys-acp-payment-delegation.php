<?php
/**
 * Bridges ACP "delegate payment" -> Redsys/Bizum HPP.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @version 27.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bridges ACP "delegate payment" -> Redsys/Bizum HPP.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 */
final class Redsys_ACP_Payment_Delegation {

	/**
	 * Initiates the payment delegation process for ACP.
	 *
	 * @param array $body The request body containing checkout_id and method.
	 * @return array The response array indicating the next action or error.
	 */
	public static function start( array $body ): array {
		$checkout_id = sanitize_text_field( $body['checkout_id'] ?? '' );
		$method      = sanitize_text_field( $body['method'] ?? 'card' );

		$order_id = Redsys_ACP_Checkout_Service::order_id_from_checkout_id( $checkout_id );
		if ( ! $order_id ) {
			return array(
				'status' => 'failed',
				'error'  => array(
					'code'    => 'not_found',
					'message' => 'Checkout not found',
				),
			);
		}

		$order = wc_get_order( $order_id );
		if ( $order ) {
			$order->update_meta_data( '_acp_payment_method', $method );
			$order->save();
		}

		// Validate shipping selection if order requires shipping.
		if ( $order && ! self::is_shipping_ready( $order ) ) {
			return array(
				'status' => 'failed',
				'error'  => array(
					'code'    => 'shipping_required',
					'message' => __( 'A shipping method must be selected before proceeding to payment.', 'woocommerce-redsys' ),
				),
			);
		}

		return array(
			'status' => 'action_required',
			'action' => array(
				'type' => 'redirect',
				'url'  => self::build_signed_handoff_url( $checkout_id ),
			),
		);
	}

	/**
	 * Build a signed /pay/acp/{checkout_id} URL with HMAC + timestamp.
	 *
	 * Signature: HMAC-SHA256( secret, "{checkout_id}|{ts}" ). The link expires
	 * after REDSYS_ACP_HANDOFF_TTL seconds (default 600s, 10 minutes).
	 *
	 * @param string $checkout_id Checkout id.
	 * @return string Signed URL ready to be returned to the agent.
	 */
	public static function build_signed_handoff_url( string $checkout_id ): string {
		$secret = (string) get_option( 'redsys_acp_handoff_secret', '' );
		$path   = '/pay/acp/' . rawurlencode( $checkout_id );

		if ( '' === $secret ) {
			return home_url( $path );
		}

		$ts        = time();
		$signature = hash_hmac( 'sha256', $checkout_id . '|' . $ts, $secret );
		$query     = http_build_query(
			array(
				'ts'  => $ts,
				'sig' => $signature,
			)
		);

		return home_url( $path . '?' . $query );
	}

	/**
	 * Build HPP params using your gateway helpers (NO secrets in REST).
	 *
	 * @param int $order_id The WooCommerce order ID.
	 * @return array
	 */
	public static function build_hpp_params( int $order_id ): array {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			wp_die( esc_html__( 'Invalid order.', 'woocommerce-redsys' ) );
		}
		if ( ! self::is_shipping_ready( $order ) ) {
			wp_die( esc_html__( 'Please select a shipping method before payment.', 'woocommerce-redsys' ) );
		}

		// Default payment method. Avoid short ternary per WPCS; sanitize stored meta.
		$method = 'card';
		if ( $order instanceof WC_Order ) {
			$meta_method = sanitize_text_field( (string) $order->get_meta( '_acp_payment_method', true ) );
			if ( '' !== $meta_method ) {
				$method = $meta_method;
			}
		}

		if ( 'bizum' === $method ) {
			$gateway = wc()->payment_gateways()->payment_gateways()['bizumredsys'] ?? null;
		} else {
			$gateway = wc()->payment_gateways()->payment_gateways()['redsys'] ?? null;
		}
		if ( ! $gateway ) {
			wp_die( esc_html__( 'Gateway not available.', 'woocommerce-redsys' ) );
		}

		// Reutilizamos tus métodos existentes para redirección:
		// - WC_Gateway_Redsys::get_redsys_args( $order )
		// - WC_Gateway_Bizum_Redsys::get_redsys_args( $order )
		// - WC_Gateway_Redsys::get_redsys_url_gateway( $user_id, 'rd' ).
		// Customer ID may be 0 (guest). Casting ensures integer and avoids short ternary per WPCS.
		$user_id  = (int) $order->get_customer_id();
		$args     = $gateway->get_redsys_args( $order ); // firma se hace en servidor.
		$endpoint = $gateway->get_redsys_url_gateway( $user_id, 'rd' );

		// El HPP espera: Ds_SignatureVersion, Ds_MerchantParameters, Ds_Signature
		// Tus gateways ya devuelven estos campos en $args.
		return array(
			'endpoint' => $endpoint,
			'fields'   => $args,
		);
	}

	/**
	 * Determines if the order requires shipping based on its items.
	 *
	 * @param WC_Order $order The WooCommerce order object.
	 * @return bool True if shipping is required, false otherwise.
	 */
	private static function order_requires_shipping( WC_Order $order ): bool {
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product && $product->needs_shipping() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Checks if the order has a shipping method selected and is ready for shipping.
	 *
	 * @param WC_Order $order The WooCommerce order object.
	 * @return bool True if shipping is ready or not required, false otherwise.
	 */
	private static function is_shipping_ready( WC_Order $order ): bool {
		if ( ! self::order_requires_shipping( $order ) ) {
			return true;
		}
		$shipping_items = $order->get_items( 'shipping' );
		return ! empty( $shipping_items );
	}
}
