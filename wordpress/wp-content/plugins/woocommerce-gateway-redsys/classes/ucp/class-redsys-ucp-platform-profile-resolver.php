<?php
/**
 * UCP platform profile resolver.
 *
 * UCP requires bidirectional capability discovery: the business publishes its
 * own profile at `/.well-known/ucp`, and a calling agent ("platform") declares
 * its profile via the `UCP-Agent` request header (RFC 8941 Structured Field,
 * Dictionary form). The server fetches the platform profile, intersects the
 * advertised capabilities, and answers using only the version+capability set
 * that both sides understand.
 *
 * This resolver implements that pipeline:
 *   1. Parse `UCP-Agent` to extract the `profile=` URL.
 *   2. Fetch the URL over HTTPS with a transient cache (60-300s TTL).
 *   3. Validate the fetched JSON minimally (top-level `ucp.version`,
 *      capabilities reverse-domain).
 *   4. Compute the intersection per the algorithm in
 *      ucp.dev/2026-04-08/specification/overview ("Intersection Algorithm").
 *
 * The class is split into pure functions so each step can be unit-tested in
 * isolation (`parse_ucp_agent_header`, `intersect_capabilities`) without
 * needing the network. `set_http_callable()` lets tests inject a fake
 * transport without going through Brain\Monkey.
 *
 * Errors are returned as `WP_Error` with the codes the spec defines:
 *   - `invalid_profile_url`     (HTTP 400)
 *   - `profile_unreachable`     (HTTP 424)
 *   - `profile_malformed`       (HTTP 422)
 *   - `version_unsupported`     (HTTP 422)
 *   - `capabilities_incompatible` (HTTP 200, semantic error)
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Platform_Profile_Resolver' ) ) :

	/**
	 * Class Redsys_UCP_Platform_Profile_Resolver
	 */
	final class Redsys_UCP_Platform_Profile_Resolver {

		/**
		 * Minimum cache TTL (seconds). The spec mandates `>= 60`.
		 *
		 * @var int
		 */
		const CACHE_TTL_MIN = 60;

		/**
		 * Maximum cache TTL (seconds). The spec mandates `<= 300`.
		 *
		 * @var int
		 */
		const CACHE_TTL_MAX = 300;

		/**
		 * Default cache TTL when the response provides no Cache-Control hint.
		 *
		 * @var int
		 */
		const CACHE_TTL_DEFAULT = 300;

		/**
		 * Transient key prefix for the per-URL profile cache. The full key is
		 * `redsys_ucp_platform_profile_<sha1(url)>`.
		 *
		 * @var string
		 */
		const CACHE_KEY_PREFIX = 'redsys_ucp_platform_profile_';

		/**
		 * HTTP request timeout (seconds). The spec recommends a small bound so
		 * a slow platform cannot stall every checkout call. 5s is generous
		 * enough for any well-run CDN-fronted profile.
		 *
		 * @var float
		 */
		const HTTP_TIMEOUT_SECONDS = 5.0;

		/**
		 * Optional injected HTTP transport. Tests substitute this to avoid
		 * real network calls. Signature is the same as `wp_remote_get`:
		 * `function( string $url, array $args ): array|WP_Error`.
		 *
		 * @var callable|null
		 */
		private static $http_callable = null;

		/**
		 * Inject a fake HTTP transport. Pass `null` to clear it and fall back
		 * to `wp_remote_get`.
		 *
		 * @param callable|null $transport Transport callable.
		 * @return void
		 */
		public static function set_http_callable( ?callable $transport ): void {
			self::$http_callable = $transport;
		}

		/**
		 * Parse the incoming `UCP-Agent` header and extract the `profile=`
		 * value. Implements RFC 8941 Dictionary parsing tightly enough to
		 * cover real-world UCP platform clients.
		 *
		 * Recognized forms:
		 *   UCP-Agent: agent="x", profile="https://platform.example/.well-known/ucp"
		 *   UCP-Agent: profile="https://platform.example/.well-known/ucp"
		 *
		 * Returns `null` when the header is absent or contains no `profile`
		 * key. Returns an empty string for a malformed header so the caller
		 * can short-circuit with `invalid_profile_url`.
		 *
		 * @param WP_REST_Request $request Inbound request.
		 * @return string|null Parsed profile URL, empty string for malformed,
		 *                     or null when no UCP-Agent header was sent.
		 */
		public static function parse_ucp_agent_header( WP_REST_Request $request ): ?string {
			$header = method_exists( $request, 'get_header' ) ? (string) $request->get_header( 'ucp-agent' ) : '';
			if ( '' === $header ) {
				return null;
			}

			$members = self::parse_dictionary( $header );
			if ( ! is_array( $members ) ) {
				return '';
			}
			if ( ! array_key_exists( 'profile', $members ) ) {
				return null;
			}

			$value = $members['profile'];
			if ( ! is_string( $value ) || '' === $value ) {
				return '';
			}
			return $value;
		}

		/**
		 * Fetch and cache a platform profile. Validates the URL is HTTPS and
		 * returns either the decoded array or a `WP_Error` keyed by one of
		 * the spec error codes.
		 *
		 * Cache strategy: transient keyed by `sha1(url)`. TTL clamped to
		 * `[CACHE_TTL_MIN, CACHE_TTL_MAX]`. We do not honor `Cache-Control`
		 * from the upstream because the spec already pins the bounds; this
		 * keeps the cache predictable.
		 *
		 * @param string $url Platform profile URL.
		 * @return array|WP_Error Decoded profile or error.
		 */
		public static function fetch_platform_profile( string $url ) {
			if ( '' === $url ) {
				return new WP_Error( 'invalid_profile_url', 'Profile URL is empty.', array( 'status' => 400 ) );
			}
			if ( 0 !== strpos( $url, 'https://' ) ) {
				return new WP_Error( 'invalid_profile_url', 'Profile URL must use HTTPS.', array( 'status' => 400 ) );
			}
			if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
				return new WP_Error( 'invalid_profile_url', 'Profile URL is malformed.', array( 'status' => 400 ) );
			}

			$cache_key = self::CACHE_KEY_PREFIX . sha1( $url );
			$cached    = WCRed()->get_redsys_transient( $cache_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}

			$args = array(
				'timeout'     => self::HTTP_TIMEOUT_SECONDS,
				'redirection' => 0,
				'sslverify'   => true,
				'headers'     => array(
					'Accept' => 'application/json',
				),
			);

			$transport = self::$http_callable;
			$response  = is_callable( $transport ) ? call_user_func( $transport, $url, $args ) : wp_remote_get( $url, $args );

			if ( is_wp_error( $response ) ) {
				return new WP_Error(
					'profile_unreachable',
					'Could not fetch platform profile: ' . $response->get_error_message(),
					array( 'status' => 424 )
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( $code < 200 || $code >= 300 ) {
				return new WP_Error(
					'profile_unreachable',
					'Platform profile returned HTTP ' . $code . '.',
					array( 'status' => 424 )
				);
			}

			$body = (string) wp_remote_retrieve_body( $response );
			if ( '' === $body ) {
				return new WP_Error(
					'profile_malformed',
					'Platform profile body is empty.',
					array( 'status' => 422 )
				);
			}

			$decoded = json_decode( $body, true );
			if ( ! is_array( $decoded ) ) {
				return new WP_Error(
					'profile_malformed',
					'Platform profile is not a JSON object.',
					array( 'status' => 422 )
				);
			}

			$validation = self::validate_against_schema( $decoded );
			if ( is_wp_error( $validation ) ) {
				return $validation;
			}

			$ttl = (int) apply_filters( 'redsys_ucp_platform_profile_ttl', self::CACHE_TTL_DEFAULT, $url, $decoded );
			$ttl = max( self::CACHE_TTL_MIN, min( self::CACHE_TTL_MAX, $ttl ) );
			WCRed()->set_redsys_transient( $cache_key, $decoded, $ttl );
			return $decoded;
		}

		/**
		 * Minimum-viable validation against the upstream `profile_schema.json`.
		 *
		 * The plugin does not bundle a JSON Schema validator (no Composer
		 * deps allowed), so we validate the load-bearing invariants
		 * structurally:
		 *   - Top-level `ucp` block exists.
		 *   - `ucp.version` is a date string `YYYY-MM-DD`.
		 *   - `ucp.capabilities`, when present, is keyed by reverse-domain
		 *     names and each value is a list of variants with a `version`.
		 *
		 * @param array $profile Decoded platform profile.
		 * @return true|WP_Error
		 */
		public static function validate_against_schema( array $profile ) {
			if ( ! isset( $profile['ucp'] ) || ! is_array( $profile['ucp'] ) ) {
				return new WP_Error(
					'profile_malformed',
					'Profile is missing a top-level `ucp` block.',
					array( 'status' => 422 )
				);
			}
			$ucp = $profile['ucp'];
			if ( ! isset( $ucp['version'] ) || ! is_string( $ucp['version'] )
				|| ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ucp['version'] ) ) {
				return new WP_Error(
					'profile_malformed',
					'Profile `ucp.version` must be an ISO date.',
					array( 'status' => 422 )
				);
			}
			if ( isset( $ucp['capabilities'] ) ) {
				if ( ! is_array( $ucp['capabilities'] ) ) {
					return new WP_Error(
						'profile_malformed',
						'Profile `ucp.capabilities` must be an object.',
						array( 'status' => 422 )
					);
				}
				foreach ( $ucp['capabilities'] as $name => $variants ) {
					if ( ! is_string( $name ) || ! self::is_reverse_domain( $name ) ) {
						return new WP_Error(
							'profile_malformed',
							'Capability name is not reverse-domain: ' . (string) $name,
							array( 'status' => 422 )
						);
					}
					if ( ! is_array( $variants ) ) {
						return new WP_Error(
							'profile_malformed',
							'Capability variants must be a list.',
							array( 'status' => 422 )
						);
					}
				}
			}
			return true;
		}

		/**
		 * Return true if `$name` looks like a reverse-domain capability id
		 * (`dev.ucp.shopping.checkout`, `com.example.foo`).
		 *
		 * @param string $name Capability name.
		 * @return bool
		 */
		public static function is_reverse_domain( string $name ): bool {
			return (bool) preg_match( '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/', $name );
		}

		/**
		 * Compute the capability intersection between business and platform
		 * profiles. Implements the spec algorithm:
		 *   1. Match by name.
		 *   2. For each match, pick the highest version present in BOTH
		 *      variant lists (versions are ISO dates, so lexicographic and
		 *      chronological order coincide).
		 *   3. Prune extensions whose `extends` parent did not survive step 2.
		 *   4. Repeat step 3 until the result stabilizes.
		 *
		 * Both inputs use the discovery-document shape:
		 *   `array<string, array<int, array{version:string, ...}>>`.
		 *
		 * @param array $business_caps Business-side capability map.
		 * @param array $platform_caps Platform-side capability map.
		 * @return array Intersected capability map.
		 */
		public static function intersect_capabilities( array $business_caps, array $platform_caps ): array {
			$result = array();
			foreach ( $business_caps as $name => $business_variants ) {
				if ( ! is_string( $name ) || ! is_array( $business_variants ) ) {
					continue;
				}
				if ( ! isset( $platform_caps[ $name ] ) || ! is_array( $platform_caps[ $name ] ) ) {
					continue;
				}
				$picked = self::pick_common_variant( $business_variants, (array) $platform_caps[ $name ] );
				if ( null !== $picked ) {
					$result[ $name ] = array( $picked );
				}
			}

			// Stabilize: prune extensions whose parent is missing.
			while ( true ) {
				$changed = false;
				foreach ( $result as $name => $variants ) {
					$variant = isset( $variants[0] ) && is_array( $variants[0] ) ? $variants[0] : array();
					$parents = array();
					if ( isset( $variant['extends'] ) ) {
						if ( is_string( $variant['extends'] ) ) {
							$parents = array( $variant['extends'] );
						} elseif ( is_array( $variant['extends'] ) ) {
							$parents = array_values( array_filter( $variant['extends'], 'is_string' ) );
						}
					}
					if ( empty( $parents ) ) {
						continue;
					}
					$any_parent_present = false;
					foreach ( $parents as $parent_name ) {
						if ( isset( $result[ $parent_name ] ) ) {
							$any_parent_present = true;
							break;
						}
					}
					if ( ! $any_parent_present ) {
						unset( $result[ $name ] );
						$changed = true;
					}
				}
				if ( ! $changed ) {
					break;
				}
			}

			return $result;
		}

		/**
		 * Pick the highest `version` present in both variant lists. Returns
		 * the matching business-side variant (so the spec/schema URLs stay
		 * the canonical ones the business advertised). Returns `null` when
		 * the two lists share no version.
		 *
		 * @param array $business_variants Business variant list.
		 * @param array $platform_variants Platform variant list.
		 * @return array|null
		 */
		private static function pick_common_variant( array $business_variants, array $platform_variants ): ?array {
			$platform_versions = array();
			foreach ( $platform_variants as $variant ) {
				if ( is_array( $variant ) && isset( $variant['version'] ) && is_string( $variant['version'] ) ) {
					$platform_versions[ $variant['version'] ] = true;
				}
			}
			if ( empty( $platform_versions ) ) {
				return null;
			}

			$best   = null;
			$best_v = '';
			foreach ( $business_variants as $variant ) {
				if ( ! is_array( $variant ) || ! isset( $variant['version'] ) || ! is_string( $variant['version'] ) ) {
					continue;
				}
				$version = $variant['version'];
				if ( ! isset( $platform_versions[ $version ] ) ) {
					continue;
				}
				if ( strcmp( $version, $best_v ) > 0 ) {
					$best   = $variant;
					$best_v = $version;
				}
			}
			return $best;
		}

		/**
		 * Resolve a request to its intersection-aware envelope context.
		 *
		 * Possible return values:
		 *   - `null`     : no `UCP-Agent` header → caller falls back to the
		 *                  business-only envelope.
		 *   - `WP_Error` : header present but a step failed (one of the 5
		 *                  spec error codes). The caller decides whether to
		 *                  promote the error or to soft-degrade depending on
		 *                  the operation.
		 *   - `array`    : `{ 'version' => string, 'capabilities' => array,
		 *                  'platform_version' => string }` ready to be merged
		 *                  into the response envelope.
		 *
		 * @param WP_REST_Request $request       Inbound request.
		 * @param array           $business_caps Business capability map.
		 * @return array|WP_Error|null
		 */
		public static function resolve( WP_REST_Request $request, array $business_caps ) {
			$profile_url = self::parse_ucp_agent_header( $request );
			if ( null === $profile_url ) {
				return null;
			}
			if ( '' === $profile_url ) {
				return new WP_Error( 'invalid_profile_url', 'UCP-Agent header is malformed.', array( 'status' => 400 ) );
			}

			$profile = self::fetch_platform_profile( $profile_url );
			if ( is_wp_error( $profile ) ) {
				return $profile;
			}

			$platform_version = isset( $profile['ucp']['version'] ) ? (string) $profile['ucp']['version'] : '';
			$server_version   = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::UCP_VERSION : '';
			if ( '' !== $platform_version && '' !== $server_version && $platform_version !== $server_version ) {
				return new WP_Error(
					'version_unsupported',
					'Platform UCP version `' . $platform_version . '` is not supported by this server (`' . $server_version . '`).',
					array(
						'status'           => 422,
						'platform_version' => $platform_version,
						'server_version'   => $server_version,
					)
				);
			}

			$platform_caps = isset( $profile['ucp']['capabilities'] ) && is_array( $profile['ucp']['capabilities'] )
				? $profile['ucp']['capabilities']
				: array();

			$intersection = self::intersect_capabilities( $business_caps, $platform_caps );
			if ( empty( $intersection ) ) {
				return new WP_Error(
					'capabilities_incompatible',
					'No capabilities intersect between platform and business profiles.',
					array( 'status' => 200 )
				);
			}

			return array(
				'version'          => $server_version,
				'capabilities'     => $intersection,
				'platform_version' => $platform_version,
			);
		}

		/**
		 * Minimal RFC 8941 Dictionary parser. Returns an associative array
		 * `<key> => <value>` (values: string for sf-string, true/false for
		 * sf-boolean, int/float for sf-number, otherwise raw token) or null
		 * if the input is not parseable.
		 *
		 * Only the constructs UCP actually uses are supported (strings, bare
		 * tokens, parameters are ignored). Anything we cannot parse returns
		 * null so the caller can short-circuit with `invalid_profile_url`.
		 *
		 * @param string $input Header value.
		 * @return array|null
		 */
		private static function parse_dictionary( string $input ): ?array {
			$input = trim( $input );
			if ( '' === $input ) {
				return null;
			}

			$result = array();
			$length = strlen( $input );
			$pos    = 0;

			while ( $pos < $length ) {
				while ( $pos < $length && ' ' === $input[ $pos ] ) {
					++$pos;
				}
				if ( $pos >= $length ) {
					break;
				}

				// Parse key: ALPHA *(ALPHA / DIGIT / "_" / "-" / "." / "*").
				$start = $pos;
				if ( ! preg_match( '/[a-zA-Z*]/', $input[ $pos ] ) ) {
					return null;
				}
				while ( $pos < $length && preg_match( '/[a-zA-Z0-9_\-.*]/', $input[ $pos ] ) ) {
					++$pos;
				}
				$key = substr( $input, $start, $pos - $start );
				if ( '' === $key ) {
					return null;
				}

				// Either '=' for value, ',' for next bare token, or end.
				$value = true;
				if ( $pos < $length && '=' === $input[ $pos ] ) {
					++$pos;
					$value = self::parse_bare_item( $input, $pos );
					if ( null === $value ) {
						return null;
					}
				}

				$result[ $key ] = $value;

				// Skip parameters (";k=v") — UCP does not use them.
				while ( $pos < $length && ';' === $input[ $pos ] ) {
					++$pos;
					while ( $pos < $length && ',' !== $input[ $pos ] ) {
						++$pos;
					}
				}

				// Skip OWS and the optional comma separator.
				while ( $pos < $length && ( ' ' === $input[ $pos ] || "\t" === $input[ $pos ] ) ) {
					++$pos;
				}
				if ( $pos < $length ) {
					if ( ',' !== $input[ $pos ] ) {
						return null;
					}
					++$pos;
					while ( $pos < $length && ( ' ' === $input[ $pos ] || "\t" === $input[ $pos ] ) ) {
						++$pos;
					}
				}
			}

			return $result;
		}

		/**
		 * Parse a single bare item (sf-string or token) starting at `$pos`,
		 * advancing the cursor past it. Returns null on parse error.
		 *
		 * @param string $input Header value.
		 * @param int    $pos   Cursor (passed by reference).
		 * @return mixed
		 */
		private static function parse_bare_item( string $input, int &$pos ) {
			$length = strlen( $input );
			if ( $pos >= $length ) {
				return null;
			}
			$char = $input[ $pos ];

			if ( '"' === $char ) {
				++$pos;
				$start = $pos;
				$out   = '';
				while ( $pos < $length ) {
					$ch = $input[ $pos ];
					if ( '\\' === $ch && $pos + 1 < $length ) {
						$next = $input[ $pos + 1 ];
						if ( '\\' === $next || '"' === $next ) {
							$out .= $next;
							$pos += 2;
							continue;
						}
						return null;
					}
					if ( '"' === $ch ) {
						++$pos;
						return $out;
					}
					$out .= $ch;
					++$pos;
				}
				return null; // Unterminated string.
			}

			// Bare token: ALPHA / "*" then tchar / ":" / "/".
			if ( preg_match( '/[a-zA-Z*]/', $char ) ) {
				$start = $pos;
				while ( $pos < $length && preg_match( '/[!#$%&\'*+\-.^_`|~0-9a-zA-Z:\/]/', $input[ $pos ] ) ) {
					++$pos;
				}
				return substr( $input, $start, $pos - $start );
			}

			return null;
		}

		/**
		 * Forget the cached profile for a given URL. Useful during admin
		 * "Test connection" flows or when the platform issues a refresh
		 * signal.
		 *
		 * @param string $url Profile URL.
		 * @return void
		 */
		public static function purge_cache( string $url ): void {
			if ( '' === $url ) {
				return;
			}
			WCRed()->delete_redsys_transient( self::CACHE_KEY_PREFIX . sha1( $url ) );
		}
	}

endif;
