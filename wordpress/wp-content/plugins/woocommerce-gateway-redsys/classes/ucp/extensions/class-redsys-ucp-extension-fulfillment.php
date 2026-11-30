<?php
/**
 * UCP Extension: dev.ucp.shopping.fulfillment.
 *
 * Surfaces shipping rate options without committing to a checkout. The
 * checkout capability already exposes `fulfillment_options[]` and
 * `fulfillment_option_id` natively; this extension's role is to give
 * the cart capability the same affordance and to standardize the shape
 * across both endpoints.
 *
 * Per the spec the extension extends `dev.ucp.shopping.checkout` only —
 * platform agents that only declare `cart` see no fulfillment block in
 * the envelope (cart implementations frequently keep shipping out of
 * scope until the buyer actually signals intent to pay).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Extension_Fulfillment' ) ) :

	/**
	 * Class Redsys_UCP_Extension_Fulfillment
	 */
	final class Redsys_UCP_Extension_Fulfillment {

		const EXTENSION_NAME = 'dev.ucp.shopping.fulfillment';

		/**
		 * Capability descriptor for the discovery profile.
		 *
		 * @return array
		 */
		public static function descriptor(): array {
			$version = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::UCP_VERSION : '2026-04-08';
			return array(
				'version' => $version,
				'spec'    => 'https://ucp.dev/' . $version . '/specification/fulfillment',
				'schema'  => 'https://ucp.dev/' . $version . '/schemas/shopping/fulfillment.json',
				'extends' => 'dev.ucp.shopping.checkout',
			);
		}

		/**
		 * Quote shipping rates for a draft order and return them in the
		 * shape used by both checkout and cart responses (`{id, type,
		 * label, amount}`). Reuses the protocol-agnostic quoter so we
		 * stay consistent with whatever the merchant has configured in
		 * WooCommerce shipping zones.
		 *
		 * @param WC_Order $order    Draft order.
		 * @param string   $currency Currency.
		 * @return array<int,array>
		 */
		public static function quote_for_order( WC_Order $order, string $currency ): array {
			if ( ! class_exists( 'Redsys_Commerce_Shipping_Quoter' ) ) {
				return array();
			}
			$quotes = Redsys_Commerce_Shipping_Quoter::quote( $order );
			$out    = array();
			foreach ( $quotes as $quote ) {
				$out[] = array(
					'id'     => isset( $quote['id'] ) ? (string) $quote['id'] : '',
					'type'   => 'shipping',
					'label'  => isset( $quote['label'] ) ? (string) $quote['label'] : '',
					'amount' => self::amount( isset( $quote['total'] ) ? (float) $quote['total'] : 0.0, $currency ),
				);
			}
			return $out;
		}

		/**
		 * Sanitize a `selected_fulfillment_option_id` value coming in the
		 * request body. Returns null when the value is missing or empty.
		 *
		 * @param array $payload Inbound JSON body.
		 * @return string|null
		 */
		public static function extract_selected_id( array $payload ): ?string {
			$key = 'selected_fulfillment_option_id';
			if ( ! isset( $payload[ $key ] ) ) {
				$key = 'fulfillment_option_id';
			}
			if ( ! isset( $payload[ $key ] ) || ! is_string( $payload[ $key ] ) ) {
				return null;
			}
			$value = sanitize_text_field( $payload[ $key ] );
			return '' === $value ? null : $value;
		}

		/**
		 * Build a `{value, currency}` minor-units amount.
		 *
		 * @param float  $amount   Major units.
		 * @param string $currency 3-letter ISO 4217.
		 * @return array
		 */
		private static function amount( float $amount, string $currency ): array {
			$value = 0;
			if ( class_exists( 'Redsys_ACP_Currency' ) && method_exists( 'Redsys_ACP_Currency', 'to_minor_units' ) ) {
				$value = (int) Redsys_ACP_Currency::to_minor_units( $amount, $currency );
			} else {
				$decimals = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
				$factor   = (int) pow( 10, max( 0, $decimals ) );
				$value    = (int) round( $amount * $factor );
			}
			return array(
				'value'    => $value,
				'currency' => strtoupper( $currency ),
			);
		}
	}

endif;
