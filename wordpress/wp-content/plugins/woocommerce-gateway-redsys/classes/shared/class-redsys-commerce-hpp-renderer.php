<?php
/**
 * Render the auto-submitting HTML form that hands off to Redsys/Bizum HPP.
 *
 * Both ACP (`/pay/acp/{checkout_id}`) and UCP (`/pay/ucp/{session_id}`) reuse
 * the same gateway-driven `get_redsys_args()` flow. Centralizing it here keeps
 * the HPP rendering logic in one place even though each protocol owns its own
 * route, signature secret and TTL.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Commerce_HPP_Renderer' ) ) :

	/**
	 * Class Redsys_Commerce_HPP_Renderer
	 */
	final class Redsys_Commerce_HPP_Renderer {

		/**
		 * Build the HPP request fields for an order, picking the gateway that
		 * matches the previously-selected `_acp_payment_method` /
		 * `_ucp_payment_method` meta.
		 *
		 * @param int    $order_id   WooCommerce order id.
		 * @param string $meta_key   Meta key holding the chosen instrument
		 *                           (`_acp_payment_method` for ACP,
		 *                           `_ucp_payment_method` for UCP).
		 * @return array { endpoint: string, fields: array }
		 */
		public static function build_hpp_params( int $order_id, string $meta_key ): array {
			$order = wc_get_order( $order_id );

			if ( ! $order ) {
				wp_die( esc_html__( 'Invalid order.', 'woocommerce-redsys' ) );
			}
			if ( ! self::is_shipping_ready( $order ) ) {
				wp_die( esc_html__( 'Please select a shipping method before payment.', 'woocommerce-redsys' ) );
			}

			$method = 'card';
			if ( $order instanceof WC_Order ) {
				$meta_method = sanitize_text_field( (string) $order->get_meta( $meta_key, true ) );
				if ( '' !== $meta_method ) {
					$method = $meta_method;
				}
			}

			$gateways = function_exists( 'WC' ) && is_object( WC()->payment_gateways() )
				? WC()->payment_gateways()->payment_gateways()
				: array();

			if ( 'bizum' === $method ) {
				$gateway = isset( $gateways['bizumredsys'] ) ? $gateways['bizumredsys'] : null;
			} else {
				$gateway = isset( $gateways['redsys'] ) ? $gateways['redsys'] : null;
			}
			if ( ! $gateway ) {
				wp_die( esc_html__( 'Gateway not available.', 'woocommerce-redsys' ) );
			}

			$user_id  = (int) $order->get_customer_id();
			$args     = $gateway->get_redsys_args( $order );
			$endpoint = $gateway->get_redsys_url_gateway( $user_id, 'rd' );

			return array(
				'endpoint' => $endpoint,
				'fields'   => $args,
			);
		}

		/**
		 * Render the auto-posting form. Caller is responsible for exiting after.
		 *
		 * @param string $endpoint Form action URL.
		 * @param array  $fields   Hidden form fields.
		 * @return void
		 */
		public static function render_autopost_form( string $endpoint, array $fields ): void {
			nocache_headers();
			header( 'X-Frame-Options: SAMEORIGIN' );
			echo '<!doctype html><meta charset="utf-8"><title>Redirecting…</title>';
			echo '<form id="f" action="' . esc_url( $endpoint ) . '" method="post">';
			foreach ( $fields as $k => $v ) {
				echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
			}
			echo '</form><script>document.getElementById("f").submit();</script>';
		}

		/**
		 * Build a signed handoff URL (`/pay/{prefix}/{session_id}?ts=...&sig=...`).
		 *
		 * Signature: HMAC-SHA256( secret, "{session_id}|{ts}" ).
		 *
		 * @param string $path_prefix Path segment under `/pay/` (`acp` or `ucp`).
		 * @param string $session_id  Session/checkout id to embed.
		 * @param string $secret      Shared HMAC secret.
		 * @return string Absolute URL ready to ship to the agent.
		 */
		public static function build_signed_handoff_url( string $path_prefix, string $session_id, string $secret ): string {
			$path = '/pay/' . rawurlencode( $path_prefix ) . '/' . rawurlencode( $session_id );

			if ( '' === $secret ) {
				return home_url( $path );
			}

			$ts        = time();
			$signature = hash_hmac( 'sha256', $session_id . '|' . $ts, $secret );
			$query     = http_build_query(
				array(
					'ts'  => $ts,
					'sig' => $signature,
				)
			);
			return home_url( $path . '?' . $query );
		}

		/**
		 * Verify that the timestamp/signature in the request match the secret.
		 *
		 * Returns true on success. On failure the caller is responsible for
		 * issuing the 410 Gone response — this helper just decides yes/no.
		 *
		 * @param string $session_id Session id from the URL.
		 * @param string $ts_raw     Raw `ts` query value.
		 * @param string $sig_raw    Raw `sig` query value.
		 * @param string $secret     Shared HMAC secret.
		 * @param int    $ttl        Maximum allowed age in seconds.
		 * @return bool
		 */
		public static function verify_handoff_signature( string $session_id, string $ts_raw, string $sig_raw, string $secret, int $ttl ): bool {
			if ( '' === $secret ) {
				return false;
			}
			$ts = (int) $ts_raw;
			if ( '' === $sig_raw || $ts <= 0 ) {
				return false;
			}
			if ( ( time() - $ts ) > $ttl ) {
				return false;
			}
			$expected = hash_hmac( 'sha256', $session_id . '|' . $ts, $secret );
			return hash_equals( $expected, $sig_raw );
		}

		/**
		 * Whether the order has a shipping selection or does not need one.
		 *
		 * @param WC_Order $order Order to inspect.
		 * @return bool
		 */
		private static function is_shipping_ready( WC_Order $order ): bool {
			$needs = false;
			foreach ( $order->get_items() as $item ) {
				$product = method_exists( $item, 'get_product' ) ? $item->get_product() : null;
				if ( $product && method_exists( $product, 'needs_shipping' ) && $product->needs_shipping() ) {
					$needs = true;
					break;
				}
			}
			if ( ! $needs ) {
				return true;
			}
			$shipping_items = $order->get_items( 'shipping' );
			return ! empty( $shipping_items );
		}
	}

endif;
