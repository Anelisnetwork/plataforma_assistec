<?php
/**
 * UCP Extension: dev.ucp.shopping.discount.
 *
 * Allows agents to apply discount codes (`discount_codes[]` in the
 * request body) and read back the resulting line of `applied_discounts[]`
 * in the response. Per the spec, this extension extends BOTH
 * `dev.ucp.shopping.checkout` AND `dev.ucp.shopping.cart`, so it shows
 * up in the envelope of either operation provided its parent is present.
 *
 * The class is intentionally stateless: it produces / parses the
 * extension blocks and lets the cart and checkout controllers handle
 * persistence. The actual coupon resolution leans on WooCommerce's
 * native coupon engine (`WC_Coupon`) so any custom coupon plugin keeps
 * working transparently.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Extension_Discount' ) ) :

	/**
	 * Class Redsys_UCP_Extension_Discount
	 */
	final class Redsys_UCP_Extension_Discount {

		const EXTENSION_NAME = 'dev.ucp.shopping.discount';

		/**
		 * Capability descriptor for the discovery profile.
		 *
		 * @return array
		 */
		public static function descriptor(): array {
			$version = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::UCP_VERSION : '2026-04-08';
			return array(
				'version' => $version,
				'spec'    => 'https://ucp.dev/' . $version . '/specification/discount',
				'schema'  => 'https://ucp.dev/' . $version . '/schemas/shopping/discount.json',
				'extends' => array(
					'dev.ucp.shopping.checkout',
					'dev.ucp.shopping.cart',
				),
			);
		}

		/**
		 * Extract a clean list of discount codes from a request body.
		 *
		 * @param array $payload Inbound JSON body.
		 * @return string[]
		 */
		public static function extract_codes( array $payload ): array {
			if ( empty( $payload['discount_codes'] ) || ! is_array( $payload['discount_codes'] ) ) {
				return array();
			}
			$out  = array();
			$seen = array();
			foreach ( $payload['discount_codes'] as $code ) {
				if ( ! is_string( $code ) ) {
					continue;
				}
				$normalized = strtolower( trim( $code ) );
				if ( '' === $normalized || isset( $seen[ $normalized ] ) ) {
					continue;
				}
				$seen[ $normalized ] = true;
				$out[]               = sanitize_text_field( $code );
			}
			return $out;
		}

		/**
		 * Apply a list of discount codes to a draft `WC_Order` and return
		 * the resulting `applied_discounts[]` entries shaped per the UCP
		 * extension schema.
		 *
		 * Codes that fail validation are dropped silently; callers that
		 * want to surface them as `messages[]` can compare the input
		 * against the returned array.
		 *
		 * @param WC_Order $order    Draft order.
		 * @param string[] $codes    Discount codes to apply.
		 * @param string   $currency Currency for amount serialization.
		 * @return array<int,array>
		 */
		public static function apply_to_order( WC_Order $order, array $codes, string $currency ): array {
			$applied = array();
			if ( empty( $codes ) ) {
				return $applied;
			}
			$existing = method_exists( $order, 'get_coupon_codes' ) ? (array) $order->get_coupon_codes() : array();
			foreach ( $codes as $code ) {
				if ( in_array( strtolower( $code ), array_map( 'strtolower', $existing ), true ) ) {
					continue;
				}
				if ( ! method_exists( $order, 'apply_coupon' ) ) {
					continue;
				}
				$result = $order->apply_coupon( $code );
				if ( function_exists( 'is_wp_error' ) && is_wp_error( $result ) ) {
					continue;
				}
			}
			$final = method_exists( $order, 'get_coupon_codes' ) ? (array) $order->get_coupon_codes() : array();
			foreach ( $final as $code ) {
				$applied[] = array(
					'code'   => (string) $code,
					'kind'   => 'coupon',
					'amount' => self::amount( (float) $order->get_discount_total(), $currency ),
				);
			}
			return $applied;
		}

		/**
		 * Compute applied discounts directly from cart `totals`. Used by the
		 * cart capability where there is no `WC_Order` instance yet.
		 *
		 * @param array  $totals   Cart totals.
		 * @param array  $codes    Discount codes (raw, from the platform).
		 * @param string $currency Currency for amount serialization.
		 * @return array<int,array>
		 */
		public static function summarize_from_totals( array $totals, array $codes, string $currency ): array {
			if ( empty( $codes ) ) {
				return array();
			}
			$discount_value = isset( $totals['discount']['value'] )
				? (int) $totals['discount']['value']
				: ( isset( $totals['discount'] ) && is_numeric( $totals['discount'] ) ? (int) $totals['discount'] : 0 );
			$out            = array();
			$each           = count( $codes ) > 0 ? (int) floor( $discount_value / count( $codes ) ) : 0;
			foreach ( $codes as $code ) {
				$out[] = array(
					'code'   => (string) $code,
					'kind'   => 'coupon',
					'amount' => array(
						'value'    => $each,
						'currency' => strtoupper( $currency ),
					),
				);
			}
			return $out;
		}

		/**
		 * Convert a major-units float into the canonical `{value, currency}`
		 * minor-units shape the spec uses across the envelope.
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
