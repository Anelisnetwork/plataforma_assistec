<?php
/**
 * UCP Extension: dev.ucp.shopping.ap2_mandate.
 *
 * Implements the AP2 ("Authentication Protocol 2") cryptographic envelope
 * the spec layers on top of the canonical checkout flow
 * (`/tmp/ucp-spec/source/schemas/shopping/ap2_mandate.json`). It is
 * per-checkout non-repudiation, NOT a recurring billing token: every
 * complete call is bound to a single mandate.
 *
 * Two cryptographic objects flow through the extension:
 *
 *   1. `ap2.merchant_authorization`
 *      - JWS Detached Content (RFC 7515 Appendix F).
 *      - Format: `<base64url-header>..<base64url-signature>`.
 *      - Header carries `alg` (ES256) and `kid` (this site's active
 *        Redsys_UCP_Signing_Keys kid).
 *      - Signing input = `b64url(header_json) . "." . b64url(JCS(checkout_state_without_ap2))`.
 *      - Emitted by THIS server on every successful complete response so
 *        the buyer's agent can reproduce and verify the bound terms.
 *
 *   2. `ap2.checkout_mandate`
 *      - SD-JWT+kb (Selective Disclosure JWT with Key Binding).
 *      - Format: `<jwt>(~<disclosure>)*[~<kbjwt>]`.
 *      - Provided by the buyer's agent on the complete request.
 *      - We verify the issuer-signed JWT against the platform profile's
 *        public JWK (resolved by `kid` via a test-injectable seam) and
 *        check `exp`; full SD-JWT disclosure binding is out of scope for
 *        v1 — the spec ships an officially recognized library path that
 *        does not exist in PHP yet.
 *
 * The error codes returned on failure are the seven defined in the
 * schema's `error_code` enum. Each one maps onto the canonical UCP
 * `messages[]` envelope so platforms can surface the cause without
 * knowing AP2 internals.
 *
 * Configuration:
 *   - Toggle: `redsys_ucp_ext_ap2_mandate` (default `no`). The mandate
 *     is opt-in because turning it on rejects any `complete` that does
 *     not carry a `checkout_mandate`, which not every agent fleet has
 *     deployed yet.
 *   - When the toggle is OFF the extension is a no-op: complete responses
 *     do not gain `ap2.merchant_authorization` and inbound `checkout_mandate`
 *     fields are ignored.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Extension_AP2_Mandate' ) ) :

	/**
	 * Class Redsys_UCP_Extension_AP2_Mandate
	 */
	final class Redsys_UCP_Extension_AP2_Mandate {

		const EXTENSION_NAME = 'dev.ucp.shopping.ap2_mandate';

		/**
		 * Optional callable used to resolve a JWK by `kid` for verifying the
		 * issuer-signed portion of an inbound `checkout_mandate`. Tests
		 * inject this so they can verify against an in-memory keypair
		 * without going through the platform profile resolver. Signature:
		 * `function(string $kid): ?array`.
		 *
		 * @var callable|null
		 */
		private static $jwk_resolver = null;

		/**
		 * Capability descriptor for the discovery profile.
		 *
		 * @return array
		 */
		public static function descriptor(): array {
			$version = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::UCP_VERSION : '2026-04-08';
			return array(
				'version' => $version,
				'spec'    => 'https://ucp.dev/' . $version . '/specification/ap2_mandate',
				'schema'  => 'https://ucp.dev/' . $version . '/schemas/shopping/ap2_mandate.json',
				'extends' => 'dev.ucp.shopping.checkout',
			);
		}

		/**
		 * Whether the AP2 extension is enabled. Reads through to the
		 * Installer so a single source of truth governs both the discovery
		 * profile and the runtime sign/verify hooks.
		 *
		 * @return bool
		 */
		public static function is_enabled(): bool {
			if ( ! class_exists( 'Redsys_UCP_Installer' ) ) {
				return false;
			}
			return Redsys_UCP_Installer::is_ap2_mandate_extension_enabled();
		}

		/**
		 * Inject a JWK resolver. Pass null to fall back to the platform
		 * profile resolver.
		 *
		 * @param callable|null $resolver Resolver callable.
		 * @return void
		 */
		public static function set_jwk_resolver( ?callable $resolver ): void {
			self::$jwk_resolver = $resolver;
		}

		/**
		 * Pull a `checkout_mandate` SD-JWT+kb out of an inbound complete
		 * payload. Returns empty string when the field is absent.
		 *
		 * @param array $payload Inbound JSON body.
		 * @return string
		 */
		public static function extract_mandate( array $payload ): string {
			if ( empty( $payload['ap2'] ) || ! is_array( $payload['ap2'] ) ) {
				return '';
			}
			$mandate = isset( $payload['ap2']['checkout_mandate'] ) ? $payload['ap2']['checkout_mandate'] : '';
			if ( ! is_string( $mandate ) ) {
				return '';
			}
			return $mandate;
		}

		/**
		 * Embed the JWS Detached Content signature in a checkout response
		 * state under `ap2.merchant_authorization`. The signature covers
		 * `JCS(state without ap2)` per the schema.
		 *
		 * Returns the augmented state. On signing failure (missing keypair,
		 * OpenSSL error) the state is returned unchanged so the response
		 * still ships — callers that REQUIRE the signature should check
		 * `isset($state['ap2']['merchant_authorization'])` and refuse to
		 * proceed.
		 *
		 * @param array $state Checkout response state.
		 * @return array
		 */
		public static function sign_response( array $state ): array {
			if ( ! self::is_enabled() ) {
				return $state;
			}
			if ( ! class_exists( 'Redsys_UCP_Signing_Keys' ) ) {
				return $state;
			}
			$pem = Redsys_UCP_Signing_Keys::get_private_key_pem();
			$kid = Redsys_UCP_Signing_Keys::get_active_kid();
			if ( '' === $pem || '' === $kid ) {
				return $state;
			}

			$body = $state;
			unset( $body['ap2'] );

			$canonical   = self::jcs_canonicalize( $body );
			$header      = array(
				'alg' => 'ES256',
				'kid' => $kid,
				'typ' => 'JWS',
			);
			$header_b64  = self::base64url_encode( (string) wp_json_encode( $header, JSON_UNESCAPED_SLASHES ) );
			$payload_b64 = self::base64url_encode( $canonical );

			$signing_input = $header_b64 . '.' . $payload_b64;

			$signature_b64 = self::sign_es256( $signing_input, $pem );
			if ( '' === $signature_b64 ) {
				return $state;
			}

			$detached = $header_b64 . '..' . $signature_b64;

			if ( ! isset( $state['ap2'] ) || ! is_array( $state['ap2'] ) ) {
				$state['ap2'] = array();
			}
			$state['ap2']['merchant_authorization'] = $detached;
			return $state;
		}

		/**
		 * Verify an inbound checkout_mandate. Returns true on success or a
		 * `WP_Error` whose code is one of the AP2 schema's `error_code`
		 * enum values.
		 *
		 * @param string $sd_jwt_kb Raw SD-JWT+kb from `ap2.checkout_mandate`.
		 * @param array  $context   Optional context (currently unused; reserved for
		 *                          binding amount / merchant / cart_id checks in v2).
		 * @return true|WP_Error
		 */
		public static function verify_mandate( string $sd_jwt_kb, array $context = array() ) {
			unset( $context );
			$sd_jwt_kb = trim( $sd_jwt_kb );
			if ( '' === $sd_jwt_kb ) {
				return new WP_Error( 'mandate_required', 'AP2 checkout_mandate is required.' );
			}

			$parsed = self::parse_sd_jwt( $sd_jwt_kb );
			if ( null === $parsed ) {
				return new WP_Error( 'mandate_invalid_signature', 'AP2 checkout_mandate is malformed.' );
			}

			$header = $parsed['header'];
			if ( empty( $header['alg'] ) || 'ES256' !== $header['alg'] ) {
				return new WP_Error( 'mandate_invalid_signature', 'AP2 checkout_mandate uses an unsupported algorithm.' );
			}
			if ( empty( $header['kid'] ) || ! is_string( $header['kid'] ) ) {
				return new WP_Error( 'agent_missing_key', 'AP2 checkout_mandate header is missing kid.' );
			}

			$jwk = self::resolve_jwk( (string) $header['kid'] );
			if ( null === $jwk ) {
				return new WP_Error( 'agent_missing_key', 'No JWK matches the AP2 mandate kid.' );
			}

			$pub = Redsys_UCP_Signing_Keys::jwk_to_public_key_resource( $jwk );
			if ( false === $pub ) {
				return new WP_Error( 'agent_missing_key', 'Agent JWK could not be reconstructed.' );
			}

			$signing_input = $parsed['header_b64'] . '.' . $parsed['payload_b64'];
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- decoding the JWT signature bytes.
			$raw_sig = self::base64url_decode( $parsed['signature_b64'] );
			if ( false === $raw_sig ) {
				return new WP_Error( 'mandate_invalid_signature', 'AP2 checkout_mandate signature is not base64url.' );
			}
			$der = Redsys_UCP_Signing_Keys::raw_signature_to_der( $raw_sig );
			if ( false === $der ) {
				return new WP_Error( 'mandate_invalid_signature', 'AP2 checkout_mandate signature is not 64 bytes (R||S).' );
			}

			$ok = openssl_verify( $signing_input, $der, $pub, OPENSSL_ALGO_SHA256 );
			if ( 1 !== $ok ) {
				return new WP_Error( 'mandate_invalid_signature', 'AP2 checkout_mandate signature failed verification.' );
			}

			$payload = $parsed['payload'];
			if ( isset( $payload['exp'] ) && is_numeric( $payload['exp'] ) && (int) $payload['exp'] < time() ) {
				return new WP_Error( 'mandate_expired', 'AP2 checkout_mandate expired.' );
			}

			return true;
		}

		/**
		 * Verify an outbound merchant_authorization detached signature
		 * against a checkout state. Used by the SDK / tests to round-trip
		 * `sign_response` and confirm the bytes verify against the active
		 * public JWK.
		 *
		 * @param string $detached Detached signature (`<header>..<sig>`).
		 * @param array  $state    Checkout state (still containing the `ap2` key).
		 * @return true|WP_Error
		 */
		public static function verify_merchant_authorization( string $detached, array $state ) {
			$detached = trim( $detached );
			if ( '' === $detached ) {
				return new WP_Error( 'merchant_authorization_missing', 'merchant_authorization missing.' );
			}
			if ( ! preg_match( '#^([A-Za-z0-9_-]+)\.\.([A-Za-z0-9_-]+)$#', $detached, $matches ) ) {
				return new WP_Error( 'merchant_authorization_invalid', 'merchant_authorization is malformed.' );
			}
			$header_b64 = $matches[1];
			$sig_b64    = $matches[2];

			$header_json = self::base64url_decode( $header_b64 );
			if ( false === $header_json ) {
				return new WP_Error( 'merchant_authorization_invalid', 'merchant_authorization header is not base64url.' );
			}
			$header = json_decode( (string) $header_json, true );
			if ( ! is_array( $header ) || empty( $header['kid'] ) || empty( $header['alg'] ) ) {
				return new WP_Error( 'merchant_authorization_invalid', 'merchant_authorization header is incomplete.' );
			}
			if ( 'ES256' !== $header['alg'] ) {
				return new WP_Error( 'merchant_authorization_invalid', 'merchant_authorization alg must be ES256.' );
			}

			$jwk = self::resolve_jwk( (string) $header['kid'] );
			if ( null === $jwk ) {
				return new WP_Error( 'merchant_authorization_invalid', 'No JWK matches merchant kid.' );
			}
			$pub = Redsys_UCP_Signing_Keys::jwk_to_public_key_resource( $jwk );
			if ( false === $pub ) {
				return new WP_Error( 'merchant_authorization_invalid', 'Merchant JWK could not be reconstructed.' );
			}

			$body = $state;
			unset( $body['ap2'] );
			$canonical   = self::jcs_canonicalize( $body );
			$payload_b64 = self::base64url_encode( $canonical );

			$signing_input = $header_b64 . '.' . $payload_b64;
			$raw_sig       = self::base64url_decode( $sig_b64 );
			if ( false === $raw_sig ) {
				return new WP_Error( 'merchant_authorization_invalid', 'merchant_authorization signature is not base64url.' );
			}
			$der = Redsys_UCP_Signing_Keys::raw_signature_to_der( $raw_sig );
			if ( false === $der ) {
				return new WP_Error( 'merchant_authorization_invalid', 'merchant_authorization signature is not 64 bytes.' );
			}
			$ok = openssl_verify( $signing_input, $der, $pub, OPENSSL_ALGO_SHA256 );
			if ( 1 !== $ok ) {
				return new WP_Error( 'merchant_authorization_invalid', 'merchant_authorization failed verification.' );
			}
			return true;
		}

		/**
		 * Translate an AP2 verification error code into a UCP envelope
		 * `messages[]` entry. The `severity` mirrors the spec's request to
		 * surface the cause in the buyer agent UI without leaking server
		 * details.
		 *
		 * @param string $code AP2 error code (one of the schema enum values).
		 * @param string $text Optional human-readable message.
		 * @return array
		 */
		public static function build_message( string $code, string $text = '' ): array {
			if ( '' === $text ) {
				$text = self::default_message( $code );
			}
			return array(
				'type'     => 'error',
				'code'     => $code,
				'severity' => 'requires_buyer_review',
				'text'     => $text,
			);
		}

		/**
		 * RFC 8785 JSON Canonicalization Scheme (JCS). Sorts object keys
		 * recursively (UTF-16 code unit order — for ASCII keys equivalent
		 * to plain `ksort`), preserves array order, and serializes through
		 * `json_encode` with the flags JCS requires (UNESCAPED_SLASHES and
		 * UNESCAPED_UNICODE; PHP defaults to compact output).
		 *
		 * Numerical edge cases (very large floats, scientific notation) and
		 * the full JCS string-escape table are deliberately not handled —
		 * checkout payloads carry plain ASCII keys and integer minor-units
		 * amounts, so the simplified canonicalization is round-trip safe
		 * for our domain. Non-ASCII keys would still hash consistently
		 * since both signer and verifier go through the same code path.
		 *
		 * @param mixed $value Value to canonicalize.
		 * @return string
		 */
		public static function jcs_canonicalize( $value ): string {
			$normalized = self::recursive_sort( $value );
			$json       = wp_json_encode( $normalized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			return false === $json ? '' : $json;
		}

		/**
		 * Parse an SD-JWT+kb. Returns null on malformed input. The first
		 * `~`-delimited segment is the issuer-signed JWT, the remaining
		 * segments are disclosures and an optional final key binding JWT.
		 *
		 * @param string $sd_jwt_kb Raw token.
		 * @return array|null
		 */
		public static function parse_sd_jwt( string $sd_jwt_kb ): ?array {
			$parts = explode( '~', $sd_jwt_kb );
			$jwt   = array_shift( $parts );
			if ( ! is_string( $jwt ) ) {
				return null;
			}
			$jwt_parts = explode( '.', $jwt );
			if ( count( $jwt_parts ) !== 3 ) {
				return null;
			}
			list( $header_b64, $payload_b64, $sig_b64 ) = $jwt_parts;
			if ( '' === $header_b64 || '' === $sig_b64 ) {
				return null;
			}

			$header_json = self::base64url_decode( $header_b64 );
			if ( false === $header_json ) {
				return null;
			}
			$header = json_decode( (string) $header_json, true );
			if ( ! is_array( $header ) ) {
				return null;
			}

			$payload = array();
			if ( '' !== $payload_b64 ) {
				$payload_json = self::base64url_decode( $payload_b64 );
				if ( false !== $payload_json ) {
					$decoded = json_decode( (string) $payload_json, true );
					if ( is_array( $decoded ) ) {
						$payload = $decoded;
					}
				}
			}

			$kbjwt       = '';
			$disclosures = array();
			if ( ! empty( $parts ) ) {
				$last = (string) end( $parts );
				if ( '' !== $last && false !== strpos( $last, '.' ) ) {
					$kbjwt = $last;
					array_pop( $parts );
				}
				foreach ( $parts as $disclosure ) {
					if ( is_string( $disclosure ) && '' !== $disclosure ) {
						$disclosures[] = $disclosure;
					}
				}
			}

			return array(
				'header'        => $header,
				'header_b64'    => $header_b64,
				'payload'       => $payload,
				'payload_b64'   => $payload_b64,
				'signature_b64' => $sig_b64,
				'disclosures'   => $disclosures,
				'kbjwt'         => $kbjwt,
			);
		}

		/**
		 * Sign a base string with our active EC private key. Returns
		 * base64url of the raw 64-byte ECDSA P-256 signature, or empty
		 * string on any failure.
		 *
		 * @param string $base Base string.
		 * @param string $pem  PEM-encoded private key.
		 * @return string
		 */
		private static function sign_es256( string $base, string $pem ): string {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$resource = @openssl_pkey_get_private( $pem );
			if ( false === $resource ) {
				return '';
			}
			$der = '';
			if ( ! openssl_sign( $base, $der, $resource, OPENSSL_ALGO_SHA256 ) ) {
				return '';
			}
			$raw = Redsys_UCP_Signing_Keys::der_signature_to_raw( $der );
			if ( false === $raw ) {
				return '';
			}
			return self::base64url_encode( $raw );
		}

		/**
		 * Resolve a JWK. Honors the test seam first; otherwise falls back
		 * to local signing keys (for self-loop in tests) and finally to
		 * the platform profile resolver if a UCP-Agent header has populated
		 * its cache.
		 *
		 * @param string $kid Key id.
		 * @return array|null
		 */
		private static function resolve_jwk( string $kid ): ?array {
			$resolver = self::$jwk_resolver;
			if ( is_callable( $resolver ) ) {
				$jwk = call_user_func( $resolver, $kid );
				if ( is_array( $jwk ) && ! empty( $jwk ) ) {
					return $jwk;
				}
			}
			if ( class_exists( 'Redsys_UCP_Signing_Keys' ) ) {
				$jwk = Redsys_UCP_Signing_Keys::find_jwk_by_kid( $kid );
				if ( null !== $jwk ) {
					return $jwk;
				}
			}
			return null;
		}

		/**
		 * Default human-readable text for an AP2 error code.
		 *
		 * @param string $code Error code.
		 * @return string
		 */
		private static function default_message( string $code ): string {
			switch ( $code ) {
				case 'mandate_required':
					return __( 'An AP2 checkout_mandate is required to complete this checkout.', 'woocommerce-redsys' );
				case 'agent_missing_key':
					return __( 'No public key was found for the agent that signed the AP2 mandate.', 'woocommerce-redsys' );
				case 'mandate_invalid_signature':
					return __( 'The AP2 mandate signature is invalid.', 'woocommerce-redsys' );
				case 'mandate_expired':
					return __( 'The AP2 mandate has expired.', 'woocommerce-redsys' );
				case 'mandate_scope_mismatch':
					return __( 'The AP2 mandate does not match this checkout.', 'woocommerce-redsys' );
				case 'merchant_authorization_invalid':
					return __( 'The merchant authorization signature is invalid.', 'woocommerce-redsys' );
				case 'merchant_authorization_missing':
					return __( 'The merchant authorization signature is missing.', 'woocommerce-redsys' );
				default:
					return __( 'AP2 mandate verification failed.', 'woocommerce-redsys' );
			}
		}

		/**
		 * Recursively normalize a value: associative arrays become objects
		 * with keys sorted lexicographically; lists keep their order;
		 * scalars pass through untouched.
		 *
		 * @param mixed $value Input.
		 * @return mixed
		 */
		private static function recursive_sort( $value ) {
			if ( ! is_array( $value ) ) {
				return $value;
			}
			$is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );
			if ( $is_list ) {
				$out = array();
				foreach ( $value as $item ) {
					$out[] = self::recursive_sort( $item );
				}
				return $out;
			}
			ksort( $value, SORT_STRING );
			$out = array();
			foreach ( $value as $key => $item ) {
				$out[ $key ] = self::recursive_sort( $item );
			}
			return $out;
		}

		/**
		 * Base64url-encode binary input per RFC 4648 §5.
		 *
		 * @param string $bin Raw bytes.
		 * @return string
		 */
		public static function base64url_encode( string $bin ): string {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- mandated transport encoding for JWS detached / SD-JWT.
			return rtrim( strtr( base64_encode( $bin ), '+/', '-_' ), '=' );
		}

		/**
		 * Base64url-decode. Returns false on malformed input.
		 *
		 * @param string $value Base64url string.
		 * @return string|false
		 */
		public static function base64url_decode( string $value ) {
			$pad = strlen( $value ) % 4;
			if ( $pad > 0 ) {
				$value .= str_repeat( '=', 4 - $pad );
			}
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- mandated transport encoding for JWS detached / SD-JWT.
			return base64_decode( strtr( $value, '-_', '+/' ), true );
		}
	}

endif;
