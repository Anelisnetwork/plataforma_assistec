<?php
/**
 * Currency helpers shared across the ACP layer.
 *
 * Centralizes the conversion of decimal amounts to minor units (cents, fils,
 * etc.) so the feed controller and the checkout service agree on the precision
 * for every ISO 4217 currency, including the ones with non-standard decimals
 * (JPY=0, BHD=3, etc.).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Currency' ) ) :

	/**
	 * Class Redsys_ACP_Currency
	 */
	final class Redsys_ACP_Currency {

		/**
		 * Map of ISO 4217 currencies whose minor unit precision differs from 2.
		 *
		 * @var array<string,int>
		 */
		private static $non_standard_decimals = array(
			// Zero-decimal currencies.
			'BIF' => 0,
			'CLP' => 0,
			'DJF' => 0,
			'GNF' => 0,
			'JPY' => 0,
			'KMF' => 0,
			'KRW' => 0,
			'MGA' => 0,
			'PYG' => 0,
			'RWF' => 0,
			'UGX' => 0,
			'VND' => 0,
			'VUV' => 0,
			'XAF' => 0,
			'XOF' => 0,
			'XPF' => 0,
			// Three-decimal currencies.
			'BHD' => 3,
			'IQD' => 3,
			'JOD' => 3,
			'KWD' => 3,
			'LYD' => 3,
			'OMR' => 3,
			'TND' => 3,
		);

		/**
		 * Resolve the number of decimals for the given ISO 4217 currency.
		 *
		 * Falls back to `wc_get_price_decimals()` (typically 2) when the
		 * currency is not in the non-standard map, so existing tax setups in
		 * Spain or any other 2-decimal country keep the same precision.
		 *
		 * @param string $currency ISO 4217 code (case insensitive).
		 * @return int
		 */
		public static function decimals_for( string $currency ): int {
			$code = strtoupper( $currency );
			if ( isset( self::$non_standard_decimals[ $code ] ) ) {
				return (int) self::$non_standard_decimals[ $code ];
			}
			if ( function_exists( 'wc_get_price_decimals' ) ) {
				return (int) wc_get_price_decimals();
			}
			return 2;
		}

		/**
		 * Convert a decimal amount to its minor unit representation for the
		 * given currency.
		 *
		 * @param float  $amount   Decimal amount (e.g., 12.50 EUR).
		 * @param string $currency ISO 4217 currency code.
		 * @return int
		 */
		public static function to_minor_units( float $amount, string $currency ): int {
			$decimals = self::decimals_for( $currency );
			$factor   = (int) pow( 10, max( 0, $decimals ) );
			return (int) round( $amount * $factor );
		}
	}

endif;
