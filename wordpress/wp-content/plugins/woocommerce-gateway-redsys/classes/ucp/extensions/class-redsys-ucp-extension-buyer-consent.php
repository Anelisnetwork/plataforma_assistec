<?php
/**
 * UCP Extension: dev.ucp.shopping.buyer_consent.
 *
 * Captures explicit GDPR / terms-of-service / age-verification consent
 * granted by the buyer at checkout time. Each consent record carries
 * its `kind`, the `version` of the document it refers to, and the UTC
 * `granted_at` timestamp — enough to reconstruct the full consent
 * audit trail on the merchant side.
 *
 * The merchant declares which consents are required via the
 * `redsys_ucp_buyer_consents_required` filter; consumer code that
 * reaches the canonical complete endpoint without satisfying every
 * required consent is rejected before HPP handoff.
 *
 * Extends `dev.ucp.shopping.checkout` only — cart sessions are
 * exploratory and the spec discourages binding consent before there is
 * a concrete offer.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Extension_Buyer_Consent' ) ) :

	/**
	 * Class Redsys_UCP_Extension_Buyer_Consent
	 */
	final class Redsys_UCP_Extension_Buyer_Consent {

		const EXTENSION_NAME = 'dev.ucp.shopping.buyer_consent';

		/**
		 * Capability descriptor for the discovery profile.
		 *
		 * @return array
		 */
		public static function descriptor(): array {
			$version = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::UCP_VERSION : '2026-04-08';
			return array(
				'version' => $version,
				'spec'    => 'https://ucp.dev/' . $version . '/specification/buyer_consent',
				'schema'  => 'https://ucp.dev/' . $version . '/schemas/shopping/buyer_consent.json',
				'extends' => 'dev.ucp.shopping.checkout',
			);
		}

		/**
		 * The list of consent kinds the merchant requires before checkout
		 * can complete. Defaults to `terms_of_service` so the spec's
		 * baseline GDPR scenario is covered. Merchants extend via
		 * `redsys_ucp_buyer_consents_required`.
		 *
		 * @return string[]
		 */
		public static function required_kinds(): array {
			$default = array( 'terms_of_service' );
			$value   = (array) apply_filters( 'redsys_ucp_buyer_consents_required', $default );
			$out     = array();
			foreach ( $value as $kind ) {
				if ( is_string( $kind ) && '' !== $kind ) {
					$out[] = sanitize_text_field( $kind );
				}
			}
			return array_values( array_unique( $out ) );
		}

		/**
		 * Normalize a `consents[]` block from a request body. Each entry
		 * MUST carry `kind` + `version` + `granted_at` (ISO-8601 UTC).
		 *
		 * @param array $payload Inbound JSON body.
		 * @return array<int,array>
		 */
		public static function extract_consents( array $payload ): array {
			if ( empty( $payload['consents'] ) || ! is_array( $payload['consents'] ) ) {
				return array();
			}
			$out  = array();
			$seen = array();
			foreach ( $payload['consents'] as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}
				$kind    = isset( $entry['kind'] ) && is_string( $entry['kind'] ) ? sanitize_text_field( $entry['kind'] ) : '';
				$version = isset( $entry['version'] ) && is_string( $entry['version'] ) ? sanitize_text_field( $entry['version'] ) : '';
				$granted = isset( $entry['granted_at'] ) && is_string( $entry['granted_at'] ) ? sanitize_text_field( $entry['granted_at'] ) : '';
				if ( '' === $kind || isset( $seen[ $kind ] ) ) {
					continue;
				}
				if ( '' === $granted ) {
					$granted = gmdate( 'Y-m-d\TH:i:s\Z' );
				} elseif ( ! self::is_iso8601( $granted ) ) {
					continue;
				}
				$seen[ $kind ] = true;
				$out[]         = array(
					'kind'       => $kind,
					'version'    => $version,
					'granted_at' => $granted,
				);
			}
			return $out;
		}

		/**
		 * Return the list of required `kind`s that the buyer has not yet
		 * granted. Empty when consent is fully satisfied.
		 *
		 * @param array $consents Consent entries already captured.
		 * @return string[]
		 */
		public static function missing_required( array $consents ): array {
			$required = self::required_kinds();
			if ( empty( $required ) ) {
				return array();
			}
			$granted_kinds = array();
			foreach ( $consents as $consent ) {
				if ( is_array( $consent ) && ! empty( $consent['kind'] ) && is_string( $consent['kind'] ) ) {
					$granted_kinds[] = $consent['kind'];
				}
			}
			return array_values( array_diff( $required, $granted_kinds ) );
		}

		/**
		 * Decide whether a string is a plausible ISO-8601 UTC datetime.
		 *
		 * @param string $value Candidate.
		 * @return bool
		 */
		private static function is_iso8601( string $value ): bool {
			return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+\-]\d{2}:?\d{2})$/', $value );
		}
	}

endif;
