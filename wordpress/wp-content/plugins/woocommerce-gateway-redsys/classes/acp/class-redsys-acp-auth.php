<?php
/**
 * Redsys ACP Auth utilities.
 *
 * Implements the Woo MCP authentication requirements described at
 * https://developer.woocommerce.com/docs/features/mcp/#authentication-and-security
 *
 * Requirements covered:
 * - X-MCP-API-Key header using WooCommerce REST API keys (ck_xxx:cs_xxx).
 * - HTTPS transport enforcement (filterable for local dev).
 * - Permission validation (read/write/read_write vs HTTP verb).
 * - Optional Idempotency-Key support.
 * - Request-Id echoing.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Redsys_ACP_Auth' ) ) :

	/**
	 * Class Redsys_ACP_Auth
	 */
	final class Redsys_ACP_Auth {

		const HEADER_API_KEY           = 'x-mcp-api-key';
		const HEADER_BEARER            = 'authorization';
		const BEARER_CACHE_PREFIX      = 'redsys_acp_bearer_';
		const BEARER_CACHE_VALID_TTL   = 5 * MINUTE_IN_SECONDS;
		const BEARER_CACHE_INVALID_TTL = MINUTE_IN_SECONDS;

		/**
		 * Validate an ACP request.
		 *
		 * Returns true on success or WP_Error on failure (so it can be used
		 * directly from a REST permission_callback).
		 *
		 * @param WP_REST_Request $request Request.
		 * @return bool|WP_Error
		 */
		public static function validate_request( WP_REST_Request $request ) {
			$https = self::enforce_https( $request );
			if ( is_wp_error( $https ) ) {
				return $https;
			}

			// First, try Agentic bearer token (matches Woo core Agentic auth).
			$bearer = self::validate_bearer_token( $request );
			if ( true === $bearer ) {
				return true;
			}
			if ( is_wp_error( $bearer ) ) {
				return $bearer;
			}

			// Fallback to legacy MCP API key header.
			$api_key_header = trim( (string) self::get_header_any( $request, array( self::HEADER_API_KEY ) ) );
			if ( '' === $api_key_header ) {
				return self::error( 'redsys_acp_auth_missing_api_key', __( 'Missing X-MCP-API-Key header.', 'woocommerce-redsys' ), 401 );
			}

			$pair = explode( ':', $api_key_header, 2 );
			if ( 2 !== count( $pair ) ) {
				return self::error( 'redsys_acp_auth_malformed_api_key', __( 'X-MCP-API-Key must contain a consumer key and secret separated by a colon.', 'woocommerce-redsys' ), 400 );
			}
			$consumer_key    = trim( (string) $pair[0] );
			$consumer_secret = trim( (string) $pair[1] );
			if ( '' === $consumer_key || '' === $consumer_secret ) {
				return self::error( 'redsys_acp_auth_incomplete_api_key', __( 'Consumer key or secret missing from X-MCP-API-Key.', 'woocommerce-redsys' ), 400 );
			}

			$record = self::get_api_key_record( $consumer_key );
			if ( is_wp_error( $record ) ) {
				return $record;
			}

			if ( empty( $record->consumer_secret ) || ! hash_equals( (string) $record->consumer_secret, $consumer_secret ) ) {
				return self::error( 'redsys_acp_auth_bad_secret', __( 'Invalid MCP API key secret.', 'woocommerce-redsys' ), 401 );
			}

			$method = strtoupper( $request->get_method() );
			if ( ! self::method_allowed_for_permission( $method, (string) $record->permissions ) ) {
				return self::error( 'redsys_acp_auth_permission_denied', __( 'API key does not allow this HTTP method.', 'woocommerce-redsys' ), 403 );
			}

			$body_hash = self::canonical_body_hash( $request );
			$request->set_param( '_acp_body_hash', $body_hash );

			// Optional Idempotency-Key support.
			$idem_key = self::get_header_any( $request, array( 'idempotency-key' ) );
			if ( ! empty( $idem_key ) && class_exists( 'Redsys_ACP_Idempotency' ) ) {
				$cache_hit = Redsys_ACP_Idempotency::check_and_remember( $idem_key, $body_hash );
				if ( is_wp_error( $cache_hit ) ) {
					return $cache_hit; // 409 if duplicate with different body, for example.
				}
				// Store on request for echoing later.
				$request->set_param( '_acp_idempotency_key', $idem_key );
			}

			// 6) Request-Id (optional).
			$req_id = self::get_header_any( $request, array( 'x-request-id', 'request-id' ) );
			if ( empty( $req_id ) ) {
				$req_id = self::uuidv4();
			}
			$request->set_param( '_acp_request_id', $req_id );
			$request->set_param( '_acp_api_key_permissions', (string) $record->permissions );
			$request->set_param( '_acp_api_user_id', isset( $record->user_id ) ? (int) $record->user_id : 0 );

			return true;
		}

		/**
		 * Attach echo headers (Idempotency-Key, Request-Id) to a response.
		 *
		 * @param WP_REST_Response $response Response.
		 * @param WP_REST_Request  $request  Request.
		 * @return WP_REST_Response
		 */
		public static function decorate_response_headers( WP_REST_Response $response, WP_REST_Request $request ): WP_REST_Response {
			$idem = $request->get_param( '_acp_idempotency_key' );
			if ( ! empty( $idem ) ) {
				$response->header( 'Idempotency-Key', $idem );
			}
			$req_id = $request->get_param( '_acp_request_id' );
			if ( ! empty( $req_id ) ) {
				$response->header( 'Request-Id', $req_id );
			}
			return $response;
		}

		/**
		 * Extract body as sent.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return string
		 */
		private static function raw_body( WP_REST_Request $request ): string {
			$raw = $request->get_body();
			if ( '' === $raw ) {
				$raw = file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			return (string) $raw;
		}

		/**
		 * Get a header trying multiple names (case-insensitive).
		 *
		 * @param WP_REST_Request $request Request.
		 * @param array           $names   Candidate names.
		 * @return string
		 */
		private static function get_header_any( WP_REST_Request $request, array $names ): string {
			foreach ( $names as $n ) {
				$val = $request->get_header( $n );
				if ( '' !== $val && null !== $val ) {
					return (string) $val;
				}
				// Try canonical capitalization fallback.
				$val = $request->get_header( self::canonical_header_name( $n ) );
				if ( '' !== $val && null !== $val ) {
					return (string) $val;
				}
			}
			return '';
		}

		/**
		 * Canonicalize a header name (simple Title-Case with dashes).
		 *
		 * @param string $name Name.
		 * @return string
		 */
		private static function canonical_header_name( string $name ): string {
			$parts = array_map( 'strtolower', preg_split( '/-/', $name ) );
			$parts = array_map(
				static function ( $p ) {
					return ucfirst( $p );
				},
				$parts
			);
			return implode( '-', $parts );
		}

		/**
		 * Generate a deterministic hash of the request for idempotency tracking.
		 *
		 * Includes method, route, sorted query params and raw body so that two
		 * requests that share an `Idempotency-Key` but differ in their query
		 * string (e.g. `?format=openai` vs `?format=csv`) do not collide.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return string
		 */
		private static function canonical_body_hash( WP_REST_Request $request ): string {
			$route = method_exists( $request, 'get_route' ) ? (string) $request->get_route() : '';
			$query = method_exists( $request, 'get_query_params' ) ? (array) $request->get_query_params() : array();
			ksort( $query );
			$query_str = http_build_query( $query );
			$data      = strtoupper( $request->get_method() ) . "\n" . $route . "\n" . $query_str . "\n" . self::raw_body( $request );
			return hash( 'sha256', $data );
		}

		/**
		 * Validate Agentic bearer token using Woo Agentic registry, when available.
		 *
		 * On success, stamps the resolved `provider_id` on the request as
		 * `_acp_provider_id` so downstream code (webhook registration,
		 * checkout creation, allowlist enforcement in Phase 4) can act on a
		 * trustworthy identity instead of trusting client payload.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return bool|WP_Error|null True if valid, WP_Error if malformed/invalid, null to continue with other auth.
		 */
		private static function validate_bearer_token( WP_REST_Request $request ) {
			$auth_header = self::get_header_any( $request, array( self::HEADER_BEARER ) );
			if ( empty( $auth_header ) ) {
				return null;
			}
			if ( 0 !== stripos( $auth_header, 'Bearer ' ) ) {
				return self::error( 'redsys_acp_auth_invalid_bearer', __( 'Invalid authorization.', 'woocommerce-redsys' ), 400 );
			}
			$token = trim( substr( $auth_header, 7 ) );
			if ( '' === $token ) {
				return self::error( 'redsys_acp_auth_invalid_bearer', __( 'Invalid authorization.', 'woocommerce-redsys' ), 400 );
			}

			$cache_key = self::BEARER_CACHE_PREFIX . hash( 'sha256', $token );
			$cached    = WCRed()->get_redsys_transient( $cache_key );
			if ( 'invalid' === $cached ) {
				return self::error( 'redsys_acp_auth_invalid_bearer', __( 'Invalid authorization.', 'woocommerce-redsys' ), 401 );
			}
			if ( is_string( $cached ) && 0 === strpos( $cached, 'valid:' ) ) {
				$request->set_param( '_acp_provider_id', substr( $cached, strlen( 'valid:' ) ) );
				return true;
			}
			// Legacy cache value from earlier plugin versions: still treat as
			// authenticated but resolve the provider id fresh.
			if ( 'valid' === $cached ) {
				$resolved = class_exists( 'Redsys_ACP_Provider_Registry' )
					? (string) Redsys_ACP_Provider_Registry::provider_id_for_token( $token )
					: '';
				$request->set_param( '_acp_provider_id', $resolved );
				return true;
			}

			// Check Woo Agentic registry (matches WooCommerce core Agentic implementation).
			if ( class_exists( '\\Automattic\\WooCommerce\\Internal\\Admin\\Agentic\\AgenticSettingsPage' ) ) {
				$registry = get_option( \Automattic\WooCommerce\Internal\Admin\Agentic\AgenticSettingsPage::REGISTRY_OPTION, array() );
				foreach ( $registry as $provider_config ) {
					if ( ! is_array( $provider_config ) || empty( $provider_config['bearer_token'] ) ) {
						continue;
					}
					if ( wp_check_password( $token, $provider_config['bearer_token'] ) ) {
						$provider_id = isset( $provider_config['provider_id'] ) ? (string) $provider_config['provider_id'] : '';
						WCRed()->set_redsys_transient( $cache_key, 'valid:' . $provider_id, self::BEARER_CACHE_VALID_TTL );
						$request->set_param( '_acp_provider_id', $provider_id );
						return true;
					}
				}
			}

			WCRed()->set_redsys_transient( $cache_key, 'invalid', self::BEARER_CACHE_INVALID_TTL );
			return self::error( 'redsys_acp_auth_invalid_bearer', __( 'Invalid authorization.', 'woocommerce-redsys' ), 401 );
		}

		/**
		 * Invalidate the bearer-token cache for a single plaintext token.
		 *
		 * Useful when the admin generates or rotates a single token and still has
		 * the plaintext value at hand.
		 *
		 * @param string $token Plaintext bearer token.
		 * @return void
		 */
		public static function invalidate_bearer_cache( string $token ): void {
			if ( '' === $token ) {
				return;
			}
			WCRed()->delete_redsys_transient( self::BEARER_CACHE_PREFIX . hash( 'sha256', $token ) );
		}

		/**
		 * Invalidate every cached bearer-token entry. Used when revoking tokens
		 * from the admin UI, where the plaintext value is no longer available.
		 *
		 * @return int Number of cache entries removed.
		 */
		public static function flush_bearer_cache(): int {
			global $wpdb;
			$prefix = '_transient_' . self::BEARER_CACHE_PREFIX;
			$rows   = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$wpdb->esc_like( $prefix ) . '%'
				)
			);
			$count  = 0;
			if ( is_array( $rows ) ) {
				foreach ( $rows as $option_name ) {
					$key = substr( (string) $option_name, strlen( '_transient_' ) );
					if ( '' !== $key && WCRed()->delete_redsys_transient( $key ) ) {
						++$count;
					}
				}
			}
			return $count;
		}

		/**
		 * Generate a RFC4122 version 4 UUID.
		 *
		 * @return string
		 */
		private static function uuidv4(): string {
			$data    = random_bytes( 16 );
			$data[6] = chr( ( ord( $data[6] ) & 0x0f ) | 0x40 );
			$data[8] = chr( ( ord( $data[8] ) & 0x3f ) | 0x80 );
			return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $data ), 4 ) );
		}

		/**
		 * Helper to build WP_Error with status.
		 *
		 * @param string $code    Error code.
		 * @param string $message Message.
		 * @param int    $status  HTTP status.
		 * @return WP_Error
		 */
		private static function error( string $code, string $message, int $status ): WP_Error {
			return new WP_Error(
				$code,
				$message,
				array(
					'status' => $status,
				)
			);
		}

		/**
		 * Ensure HTTP transport is secure unless explicitly allowed.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return true|WP_Error
		 */
		private static function enforce_https( WP_REST_Request $request ) {
			$allow_insecure = apply_filters( 'woocommerce_mcp_allow_insecure_transport', false, $request );
			if ( $allow_insecure ) {
				return true;
			}

			if ( is_ssl() || self::server_claims_https() ) {
				return true;
			}

			return self::error( 'redsys_acp_auth_https_required', __( 'HTTPS is required for MCP requests.', 'woocommerce-redsys' ), 403 );
		}

		/**
		 * Detect HTTPS when behind common proxies.
		 *
		 * @return bool
		 */
		private static function server_claims_https(): bool {
			$proto = isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) ) : '';
			if ( 'https' === $proto ) {
				return true;
			}
			$forwarded_ssl = isset( $_SERVER['HTTP_X_FORWARDED_SSL'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_SSL'] ) ) ) : '';
			if ( 'on' === $forwarded_ssl ) {
				return true;
			}
			$port = isset( $_SERVER['SERVER_PORT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_PORT'] ) ) : '';
			return '443' === $port;
		}

		/**
		 * Locate the WooCommerce API key row that matches the consumer key.
		 *
		 * @param string $consumer_key Consumer key provided by the client.
		 * @return object|WP_Error
		 */
		private static function get_api_key_record( string $consumer_key ) {
			global $wpdb;

			if ( '' === $consumer_key ) {
				return self::error( 'redsys_acp_auth_invalid_key', __( 'Invalid MCP API key.', 'woocommerce-redsys' ), 401 );
			}

			if ( ! function_exists( 'wc_api_hash' ) ) {
				return self::error( 'redsys_acp_auth_wc_missing', __( 'WooCommerce REST API helpers are unavailable.', 'woocommerce-redsys' ), 500 );
			}

			$hash = wc_api_hash( $consumer_key );

			$record = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT key_id, user_id, permissions, consumer_secret FROM {$wpdb->prefix}woocommerce_api_keys WHERE consumer_key = %s LIMIT 1",
					$hash
				)
			);
			if ( ! $record ) {
				return self::error( 'redsys_acp_auth_invalid_key', __( 'Invalid MCP API key.', 'woocommerce-redsys' ), 401 );
			}

			return $record;
		}

		/**
		 * Check if the HTTP method is allowed for the given permission type.
		 *
		 * @param string $method      HTTP verb (GET/POST/...).
		 * @param string $permission  Stored permission (read|write|read_write).
		 * @return bool
		 */
		private static function method_allowed_for_permission( string $method, string $permission ): bool {
			$method     = strtoupper( $method );
			$permission = strtolower( $permission );

			if ( 'OPTIONS' === $method ) {
				return true; // Always allow CORS preflight.
			}

			$read_methods  = array( 'GET', 'HEAD' );
			$write_methods = array( 'POST', 'PUT', 'PATCH', 'DELETE' );

			if ( 'read' === $permission ) {
				return in_array( $method, $read_methods, true );
			}

			if ( 'write' === $permission ) {
				return in_array( $method, $write_methods, true );
			}

			// Default to read_write.
			return in_array( $method, array_merge( $read_methods, $write_methods ), true );
		}
	}

endif;
