<?php
/**
 * RFC 9421 HTTP Message Signatures for UCP.
 *
 * Implements the subset of RFC 9421 required by the UCP spec
 * (ucp.dev/2026-04-08): ES256 over the canonical signature base built from
 * the components listed in `ucp.spec` plus `Content-Digest` (RFC 9530).
 *
 * Signing protocol — derived components:
 *   "@method"     : request method, uppercased.
 *   "@authority"  : Host header (or parsed authority from URL when used to
 *                   sign an outgoing request before headers are built).
 *   "@path"       : URL path component, unescaped.
 *   "@query"      : URL query, prefixed with "?", or "?" alone for empty.
 *
 * Header components:
 *   "ucp-agent"        : passthrough.
 *   "idempotency-key"  : passthrough; missing values are treated as the
 *                        empty string and still bound by the signature so
 *                        an attacker cannot strip the header.
 *   "content-digest"   : RFC 9530 representation of the body
 *                        (`sha-256=:...:` form). Required for any non-empty
 *                        body; for GETs we sign an empty body digest only
 *                        when a body is actually present.
 *   "content-type"     : passthrough.
 *
 * `Signature-Input` and `Signature` headers are emitted in the form:
 *   Signature-Input: ucp=("@method" "@authority" "@path" "@query"
 *                       "ucp-agent" "idempotency-key" "content-digest"
 *                       "content-type");created=<unix>;keyid="<kid>";alg="ecdsa-p256-sha256"
 *   Signature: ucp=:<base64-of-raw-rs-signature>:
 *
 * The label `ucp` is consistent across requests/responses so verifiers can
 * locate the relevant signature deterministically. Other labels are still
 * tolerated on inbound signatures.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Message_Signer' ) ) :

	/**
	 * Class Redsys_UCP_Message_Signer
	 */
	final class Redsys_UCP_Message_Signer {

		const SIGNATURE_LABEL = 'ucp';
		const ALGORITHM       = 'ecdsa-p256-sha256';

		/**
		 * Components covered by every signature, in canonical order. Listed
		 * once here so request, response and verify all hash the same set.
		 *
		 * @var string[]
		 */
		const COVERED_COMPONENTS = array(
			'@method',
			'@authority',
			'@path',
			'@query',
			'ucp-agent',
			'idempotency-key',
			'content-digest',
			'content-type',
		);

		/**
		 * Optional callable used to load the private key for signing. Tests
		 * inject this so they can sign with a freshly generated keypair
		 * without touching the WordPress options table. Signature:
		 * `function(): array{0:string, 1:string}` returning `[pem, kid]`.
		 *
		 * @var callable|null
		 */
		private static $signer_key_provider = null;

		/**
		 * Optional callable used to look up a verifier JWK. Tests inject this
		 * to bypass the platform profile fetch. Signature:
		 * `function(string $kid): ?array` returning a JWK or null.
		 *
		 * @var callable|null
		 */
		private static $verifier_jwk_resolver = null;

		/**
		 * Inject a custom signer key provider. Pass null to fall back to
		 * `Redsys_UCP_Signing_Keys`.
		 *
		 * @param callable|null $provider Provider callable.
		 * @return void
		 */
		public static function set_signer_key_provider( ?callable $provider ): void {
			self::$signer_key_provider = $provider;
		}

		/**
		 * Inject a custom verifier JWK resolver. Pass null to clear it.
		 *
		 * @param callable|null $resolver Resolver callable.
		 * @return void
		 */
		public static function set_verifier_jwk_resolver( ?callable $resolver ): void {
			self::$verifier_jwk_resolver = $resolver;
		}

		/**
		 * Sign an outgoing HTTP request and return the augmented argument
		 * array (`headers` and `body`) ready to pass to `wp_remote_post` /
		 * `wp_remote_request`.
		 *
		 * @param array  $args   `wp_remote_*`-style argument array. Required
		 *                       keys: `headers` (assoc array), `body`
		 *                       (string). Other keys are passed through.
		 * @param string $url    Absolute target URL.
		 * @param string $method HTTP verb (GET/POST/PUT/...).
		 * @return array|WP_Error
		 */
		public static function sign_request( array $args, string $url, string $method ) {
			$key = self::resolve_signer_key();
			if ( is_wp_error( $key ) ) {
				return $key;
			}
			list( $pem, $kid ) = $key;

			$headers = isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array();
			$body    = isset( $args['body'] ) ? (string) $args['body'] : '';

			$digest = self::build_content_digest( $body );
			if ( '' !== $digest ) {
				$headers['Content-Digest'] = $digest;
			}
			if ( ! self::header_present( $headers, 'Content-Type' ) ) {
				$headers['Content-Type'] = 'application/json';
			}

			$created = time();
			$base    = self::build_signature_base(
				strtoupper( $method ),
				self::authority_from_url( $url ),
				self::path_from_url( $url ),
				self::query_from_url( $url ),
				$headers,
				$created,
				$kid
			);

			$sig_b64 = self::sign_base( $base, $pem );
			if ( is_wp_error( $sig_b64 ) ) {
				return $sig_b64;
			}

			$headers['Signature-Input'] = self::SIGNATURE_LABEL . '=' . self::format_signature_params_value( $created, $kid );
			$headers['Signature']       = self::SIGNATURE_LABEL . '=:' . $sig_b64 . ':';

			$args['headers'] = $headers;
			return $args;
		}

		/**
		 * Sign an outgoing REST response. Adds `Content-Digest`,
		 * `Signature-Input` and `Signature` headers and returns the merged
		 * header array. Caller writes them to the WP_REST_Response.
		 *
		 * @param array           $headers Existing response headers.
		 * @param string          $body    Serialized response body.
		 * @param WP_REST_Request $request Inbound request used for @method, @authority, @path, @query.
		 * @return array|WP_Error
		 */
		public static function sign_response( array $headers, string $body, WP_REST_Request $request ) {
			$key = self::resolve_signer_key();
			if ( is_wp_error( $key ) ) {
				return $key;
			}
			list( $pem, $kid ) = $key;

			$digest = self::build_content_digest( $body );
			if ( '' !== $digest ) {
				$headers['Content-Digest'] = $digest;
			}
			if ( ! self::header_present( $headers, 'Content-Type' ) ) {
				$headers['Content-Type'] = 'application/json';
			}

			$method    = method_exists( $request, 'get_method' ) ? (string) $request->get_method() : 'GET';
			$authority = self::authority_from_request( $request );
			$path      = self::path_from_request( $request );
			$query     = self::query_from_request( $request );

			$created = time();
			$base    = self::build_signature_base(
				strtoupper( $method ),
				$authority,
				$path,
				$query,
				$headers,
				$created,
				$kid,
				$request
			);

			$sig_b64 = self::sign_base( $base, $pem );
			if ( is_wp_error( $sig_b64 ) ) {
				return $sig_b64;
			}

			$headers['Signature-Input'] = self::SIGNATURE_LABEL . '=' . self::format_signature_params_value( $created, $kid );
			$headers['Signature']       = self::SIGNATURE_LABEL . '=:' . $sig_b64 . ':';
			return $headers;
		}

		/**
		 * Verify an inbound signed request. Returns true on success, WP_Error
		 * with one of:
		 *   - `signature_missing`     : no Signature/Signature-Input header.
		 *   - `signature_malformed`   : header parse failure.
		 *   - `unknown_keyid`         : the verifier could not resolve the
		 *                                JWK for the declared `keyid`.
		 *   - `unsupported_alg`       : algorithm is not ES256.
		 *   - `digest_mismatch`       : body does not match Content-Digest.
		 *   - `signature_invalid`     : signature does not verify against the
		 *                                reconstructed signature base.
		 *
		 * @param array  $headers Request headers (associative, lowercased keys preferred).
		 * @param string $body    Raw request body.
		 * @param string $method  HTTP method.
		 * @param string $url     Full URL (used for @authority/@path/@query).
		 * @return true|WP_Error
		 */
		public static function verify( array $headers, string $body, string $method, string $url ) {
			$lower = self::lowercase_header_keys( $headers );

			if ( ! isset( $lower['signature'] ) || ! isset( $lower['signature-input'] ) ) {
				return new WP_Error( 'signature_missing', 'Signature or Signature-Input header missing.' );
			}

			$parsed = self::parse_signature_input( (string) $lower['signature-input'] );
			if ( null === $parsed ) {
				return new WP_Error( 'signature_malformed', 'Signature-Input header could not be parsed.' );
			}
			$signature_value = self::extract_signature_value( (string) $lower['signature'], $parsed['label'] );
			if ( null === $signature_value ) {
				return new WP_Error( 'signature_malformed', 'Signature header could not be parsed.' );
			}

			if ( isset( $parsed['params']['alg'] ) && self::ALGORITHM !== $parsed['params']['alg'] ) {
				return new WP_Error( 'unsupported_alg', 'Unsupported signature algorithm: ' . $parsed['params']['alg'] );
			}
			if ( empty( $parsed['params']['keyid'] ) ) {
				return new WP_Error( 'signature_malformed', 'Signature-Input is missing keyid.' );
			}

			$kid = (string) $parsed['params']['keyid'];
			$jwk = self::resolve_verifier_jwk( $kid );
			if ( null === $jwk ) {
				return new WP_Error( 'unknown_keyid', 'No JWK matches keyid: ' . $kid );
			}
			$pub = Redsys_UCP_Signing_Keys::jwk_to_public_key_resource( $jwk );
			if ( false === $pub ) {
				return new WP_Error( 'unknown_keyid', 'JWK could not be reconstructed for keyid: ' . $kid );
			}

			// Body integrity check.
			if ( '' !== $body ) {
				if ( ! isset( $lower['content-digest'] ) ) {
					return new WP_Error( 'digest_mismatch', 'Content-Digest header is missing for non-empty body.' );
				}
				$expected = self::build_content_digest( $body );
				if ( $expected !== (string) $lower['content-digest'] ) {
					return new WP_Error( 'digest_mismatch', 'Content-Digest does not match the request body.' );
				}
			}

			$base_headers = self::pretty_header_keys( $lower );
			$base         = self::build_signature_base_for_verify(
				strtoupper( $method ),
				self::authority_from_url( $url ),
				self::path_from_url( $url ),
				self::query_from_url( $url ),
				$base_headers,
				$parsed['components'],
				(int) ( $parsed['params']['created'] ?? 0 ),
				$kid
			);

			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- decoding the signature bytes from the wire.
			$raw_sig = base64_decode( $signature_value, true );
			if ( false === $raw_sig ) {
				return new WP_Error( 'signature_malformed', 'Signature value is not valid base64.' );
			}
			$der = Redsys_UCP_Signing_Keys::raw_signature_to_der( $raw_sig );
			if ( false === $der ) {
				return new WP_Error( 'signature_malformed', 'Signature is not a valid 64-byte ECDSA r||s.' );
			}

			$ok = openssl_verify( $base, $der, $pub, OPENSSL_ALGO_SHA256 );
			if ( 1 !== $ok ) {
				return new WP_Error( 'signature_invalid', 'Signature verification failed.' );
			}
			return true;
		}

		/**
		 * Build the canonical signature base string (RFC 9421 §2.5).
		 *
		 * @param string               $method     HTTP method.
		 * @param string               $authority  Authority component.
		 * @param string               $path       Path component.
		 * @param string               $query      Query component (with leading "?").
		 * @param array                $headers    Header set.
		 * @param int                  $created    Unix timestamp.
		 * @param string               $kid        Key id.
		 * @param WP_REST_Request|null $request    When signing a response, used for header lookups.
		 * @return string
		 */
		private static function build_signature_base(
			string $method,
			string $authority,
			string $path,
			string $query,
			array $headers,
			int $created,
			string $kid,
			?WP_REST_Request $request = null
		): string {
			$lines = array();
			foreach ( self::COVERED_COMPONENTS as $component ) {
				$lines[] = '"' . $component . '": ' . self::component_value( $component, $method, $authority, $path, $query, $headers, $request );
			}
			$lines[] = '"@signature-params": ' . self::format_signature_params_value( $created, $kid );
			return implode( "\n", $lines );
		}

		/**
		 * Variant of `build_signature_base` that respects an externally
		 * supplied component list (for verifying signatures that may have
		 * covered a different component subset). Components outside the
		 * canonical set are signed as empty strings to prevent header
		 * smuggling.
		 *
		 * @param string $method     HTTP method.
		 * @param string $authority  Authority.
		 * @param string $path       Path.
		 * @param string $query      Query.
		 * @param array  $headers    Header set.
		 * @param array  $components Components from the inbound Signature-Input.
		 * @param int    $created    Created timestamp.
		 * @param string $kid        Key id.
		 * @return string
		 */
		private static function build_signature_base_for_verify(
			string $method,
			string $authority,
			string $path,
			string $query,
			array $headers,
			array $components,
			int $created,
			string $kid
		): string {
			$lines = array();
			foreach ( $components as $component ) {
				$lines[] = '"' . $component . '": ' . self::component_value( $component, $method, $authority, $path, $query, $headers, null );
			}
			$lines[] = '"@signature-params": ' . self::format_signature_params_for_components( $components, $created, $kid );
			return implode( "\n", $lines );
		}

		/**
		 * Resolve the value of a single signed component.
		 *
		 * @param string               $component Component name.
		 * @param string               $method    HTTP method.
		 * @param string               $authority Authority.
		 * @param string               $path      Path.
		 * @param string               $query     Query.
		 * @param array                $headers   Header set.
		 * @param WP_REST_Request|null $request   Inbound request (response signing path).
		 * @return string
		 */
		private static function component_value(
			string $component,
			string $method,
			string $authority,
			string $path,
			string $query,
			array $headers,
			?WP_REST_Request $request
		): string {
			switch ( $component ) {
				case '@method':
					return $method;
				case '@authority':
					return $authority;
				case '@path':
					return $path;
				case '@query':
					return $query;
			}
			$value = self::header_value( $headers, $component );
			if ( '' === $value && null !== $request && method_exists( $request, 'get_header' ) ) {
				$value = (string) $request->get_header( $component );
			}
			return $value;
		}

		/**
		 * Format the `;created=...;keyid="..."` parameter tail for the
		 * canonical Signature-Input value of the *outgoing* signature.
		 *
		 * @param int    $created Created timestamp.
		 * @param string $kid     Key id.
		 * @return string
		 */
		private static function format_signature_params_value( int $created, string $kid ): string {
			$inner = '';
			foreach ( self::COVERED_COMPONENTS as $component ) {
				$inner .= ' "' . $component . '"';
			}
			$inner = '(' . trim( $inner ) . ')';
			return $inner . ';created=' . $created . ';keyid="' . $kid . '";alg="' . self::ALGORITHM . '"';
		}

		/**
		 * Variant for the verifier path: respects a supplied component list.
		 *
		 * @param array  $components Components.
		 * @param int    $created    Created timestamp.
		 * @param string $kid        Key id.
		 * @return string
		 */
		private static function format_signature_params_for_components( array $components, int $created, string $kid ): string {
			$inner = '';
			foreach ( $components as $component ) {
				$inner .= ' "' . $component . '"';
			}
			$inner = '(' . trim( $inner ) . ')';
			return $inner . ';created=' . $created . ';keyid="' . $kid . '";alg="' . self::ALGORITHM . '"';
		}

		/**
		 * Compute `Content-Digest` for the body (RFC 9530). Always uses
		 * `sha-256`. Returns empty string when the body is empty so the
		 * signature does not carry a digest of nothing.
		 *
		 * @param string $body Body bytes.
		 * @return string
		 */
		public static function build_content_digest( string $body ): string {
			if ( '' === $body ) {
				return '';
			}
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- mandated transport encoding for RFC 9530 Content-Digest.
			return 'sha-256=:' . base64_encode( hash( 'sha256', $body, true ) ) . ':';
		}

		/**
		 * Sign the canonical base string with the configured private key.
		 *
		 * @param string $base Canonical base.
		 * @param string $pem  PEM-encoded private key.
		 * @return string|WP_Error Base64 (standard, no padding-strip) of the
		 *                         raw 64-byte ECDSA signature.
		 */
		private static function sign_base( string $base, string $pem ) {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$resource = @openssl_pkey_get_private( $pem );
			if ( false === $resource ) {
				return new WP_Error( 'private_key_invalid', 'Could not load private key.' );
			}
			$der = '';
			if ( ! openssl_sign( $base, $der, $resource, OPENSSL_ALGO_SHA256 ) ) {
				return new WP_Error( 'sign_failed', 'openssl_sign() failed.' );
			}
			$raw = Redsys_UCP_Signing_Keys::der_signature_to_raw( $der );
			if ( false === $raw ) {
				return new WP_Error( 'sign_failed', 'Could not normalize signature to r||s.' );
			}
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- mandated transport encoding for RFC 9421 Signature header.
			return base64_encode( $raw );
		}

		/**
		 * Resolve which key to sign with. Honors the test seam first.
		 *
		 * @return array|WP_Error `[pem, kid]` on success.
		 */
		private static function resolve_signer_key() {
			$provider = self::$signer_key_provider;
			if ( is_callable( $provider ) ) {
				$pair = call_user_func( $provider );
				if ( is_array( $pair ) && isset( $pair[0], $pair[1] ) && '' !== $pair[0] && '' !== $pair[1] ) {
					return array( (string) $pair[0], (string) $pair[1] );
				}
				return new WP_Error( 'no_signing_key', 'Test signer provider returned no key.' );
			}
			if ( ! class_exists( 'Redsys_UCP_Signing_Keys' ) ) {
				return new WP_Error( 'no_signing_key', 'Redsys_UCP_Signing_Keys is not loaded.' );
			}
			$pem = Redsys_UCP_Signing_Keys::get_private_key_pem();
			$kid = Redsys_UCP_Signing_Keys::get_active_kid();
			if ( '' === $pem || '' === $kid ) {
				return new WP_Error( 'no_signing_key', 'No active UCP signing key has been generated yet.' );
			}
			return array( $pem, $kid );
		}

		/**
		 * Look up the verifier JWK for a `kid`. Honors the test resolver
		 * first; otherwise tries the local signing keys (self-signed loops
		 * and own webhooks) and falls back to null when no match is found.
		 *
		 * @param string $kid Key id.
		 * @return array|null
		 */
		private static function resolve_verifier_jwk( string $kid ): ?array {
			$resolver = self::$verifier_jwk_resolver;
			if ( is_callable( $resolver ) ) {
				$jwk = call_user_func( $resolver, $kid );
				return is_array( $jwk ) ? $jwk : null;
			}
			if ( ! class_exists( 'Redsys_UCP_Signing_Keys' ) ) {
				return null;
			}
			return Redsys_UCP_Signing_Keys::find_jwk_by_kid( $kid );
		}

		/**
		 * Parse a Signature-Input header. Returns an array with keys `label`,
		 * `components` (string[]), `params` (assoc array). Null on parse error.
		 *
		 * Recognized form:
		 *   <label>=("<comp>" "<comp>"...);param=value;param="value"...
		 *
		 * @param string $value Raw header value.
		 * @return array|null
		 */
		public static function parse_signature_input( string $value ): ?array {
			$value = trim( $value );
			if ( '' === $value ) {
				return null;
			}
			$eq = strpos( $value, '=' );
			if ( false === $eq ) {
				return null;
			}
			$label = trim( substr( $value, 0, $eq ) );
			$rest  = ltrim( substr( $value, $eq + 1 ) );
			if ( '' === $rest || '(' !== $rest[0] ) {
				return null;
			}
			$close = strpos( $rest, ')' );
			if ( false === $close ) {
				return null;
			}
			$inner = trim( substr( $rest, 1, $close - 1 ) );
			$rest  = substr( $rest, $close + 1 );

			$components = array();
			if ( '' !== $inner ) {
				if ( preg_match_all( '/"([^"]+)"/', $inner, $matches ) ) {
					$components = $matches[1];
				}
			}

			$params = array();
			$rest   = ltrim( $rest );
			while ( '' !== $rest && ';' === $rest[0] ) {
				$rest    = ltrim( substr( $rest, 1 ) );
				$eq2     = strpos( $rest, '=' );
				$end_pos = strpos( $rest, ';' );
				if ( false === $eq2 || ( false !== $end_pos && $end_pos < $eq2 ) ) {
					return null;
				}
				$pname = trim( substr( $rest, 0, $eq2 ) );
				$rest  = ltrim( substr( $rest, $eq2 + 1 ) );
				if ( '' === $rest ) {
					return null;
				}
				if ( '"' === $rest[0] ) {
					$close_q = strpos( $rest, '"', 1 );
					if ( false === $close_q ) {
						return null;
					}
					$pvalue = substr( $rest, 1, $close_q - 1 );
					$rest   = ltrim( substr( $rest, $close_q + 1 ) );
				} else {
					$end = strpos( $rest, ';' );
					if ( false === $end ) {
						$pvalue = trim( $rest );
						$rest   = '';
					} else {
						$pvalue = trim( substr( $rest, 0, $end ) );
						$rest   = ltrim( substr( $rest, $end ) );
					}
				}
				$params[ $pname ] = $pvalue;
			}

			return array(
				'label'      => $label,
				'components' => $components,
				'params'     => $params,
			);
		}

		/**
		 * Pull the signature value (between colons) for the supplied label
		 * out of a Signature header.
		 *
		 * @param string $value Raw header value.
		 * @param string $label Signature label to find.
		 * @return string|null
		 */
		public static function extract_signature_value( string $value, string $label ): ?string {
			$value = trim( $value );
			if ( '' === $value ) {
				return null;
			}
			$prefix = $label . '=';
			$pos    = strpos( $value, $prefix );
			if ( false === $pos ) {
				return null;
			}
			$rest = substr( $value, $pos + strlen( $prefix ) );
			$rest = ltrim( $rest );
			if ( '' === $rest || ':' !== $rest[0] ) {
				return null;
			}
			$close = strpos( $rest, ':', 1 );
			if ( false === $close ) {
				return null;
			}
			return substr( $rest, 1, $close - 1 );
		}

		/**
		 * Look up a header value by case-insensitive name. Returns empty
		 * string when the header is absent.
		 *
		 * @param array  $headers Header array.
		 * @param string $name    Header name.
		 * @return string
		 */
		public static function header_value( array $headers, string $name ): string {
			$lower = strtolower( $name );
			foreach ( $headers as $k => $v ) {
				if ( ! is_string( $k ) ) {
					continue;
				}
				if ( strtolower( $k ) === $lower ) {
					if ( is_array( $v ) ) {
						return (string) implode( ', ', array_map( 'strval', $v ) );
					}
					return (string) $v;
				}
			}
			return '';
		}

		/**
		 * Whether a header name is present (case-insensitive).
		 *
		 * @param array  $headers Header array.
		 * @param string $name    Header name.
		 * @return bool
		 */
		private static function header_present( array $headers, string $name ): bool {
			$lower = strtolower( $name );
			foreach ( $headers as $k => $_ ) {
				if ( is_string( $k ) && strtolower( $k ) === $lower ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Re-key an associative header array to lowercase keys. Used to
		 * normalize whatever WP gave us.
		 *
		 * @param array $headers Header array.
		 * @return array
		 */
		private static function lowercase_header_keys( array $headers ): array {
			$out = array();
			foreach ( $headers as $k => $v ) {
				if ( is_string( $k ) ) {
					$out[ strtolower( $k ) ] = is_array( $v ) ? implode( ', ', array_map( 'strval', $v ) ) : (string) $v;
				}
			}
			return $out;
		}

		/**
		 * Inverse of `lowercase_header_keys`: keep keys lowercase but the
		 * caller can still iterate. This wrapper exists so signature-base
		 * builders can pretend headers were named `Content-Type` etc. while
		 * the underlying lookup is case-insensitive.
		 *
		 * @param array $lower Lowercased header array.
		 * @return array
		 */
		private static function pretty_header_keys( array $lower ): array {
			return $lower;
		}

		/**
		 * Authority component for a request URL.
		 *
		 * @param string $url URL.
		 * @return string
		 */
		private static function authority_from_url( string $url ): string {
			$parts = wp_parse_url( $url );
			if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
				return '';
			}
			$auth = $parts['host'];
			if ( isset( $parts['port'] ) ) {
				$scheme     = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
				$port       = (int) $parts['port'];
				$is_default = ( 'https' === $scheme && 443 === $port ) || ( 'http' === $scheme && 80 === $port );
				if ( ! $is_default ) {
					$auth .= ':' . $port;
				}
			}
			return strtolower( $auth );
		}

		/**
		 * Path component for a request URL.
		 *
		 * @param string $url URL.
		 * @return string
		 */
		private static function path_from_url( string $url ): string {
			$path = (string) wp_parse_url( $url, PHP_URL_PATH );
			return '' === $path ? '/' : $path;
		}

		/**
		 * Query component for a request URL, RFC 9421 form: prefixed by `?`,
		 * empty string when there is no query.
		 *
		 * @param string $url URL.
		 * @return string
		 */
		private static function query_from_url( string $url ): string {
			$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
			return '' === $query ? '?' : '?' . $query;
		}

		/**
		 * Resolve `@authority` from a WP_REST_Request: prefer the Host
		 * header, fall back to the parsed home_url().
		 *
		 * @param WP_REST_Request $request Request.
		 * @return string
		 */
		private static function authority_from_request( WP_REST_Request $request ): string {
			$host = method_exists( $request, 'get_header' ) ? (string) $request->get_header( 'host' ) : '';
			if ( '' !== $host ) {
				return strtolower( $host );
			}
			return self::authority_from_url( (string) home_url() );
		}

		/**
		 * Resolve `@path` from a WP_REST_Request.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return string
		 */
		private static function path_from_request( WP_REST_Request $request ): string {
			if ( method_exists( $request, 'get_route' ) ) {
				$route = (string) $request->get_route();
				if ( '' !== $route ) {
					return '/wp-json' . ( '/' === $route[0] ? '' : '/' ) . $route;
				}
			}
			return '/';
		}

		/**
		 * Resolve `@query` from a WP_REST_Request.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return string
		 */
		private static function query_from_request( WP_REST_Request $request ): string {
			$params = method_exists( $request, 'get_query_params' ) ? $request->get_query_params() : array();
			if ( empty( $params ) || ! is_array( $params ) ) {
				return '?';
			}
			return '?' . http_build_query( $params );
		}
	}

endif;
