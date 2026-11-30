<?php
/**
 * Minimal OAuth 2.0 server for UCP.
 *
 * Implements just what the spec needs:
 * - authorization_code grant (RFC 6749 §4.1).
 * - PKCE for public clients (RFC 7636).
 * - refresh_token grant.
 * - revocation (RFC 7009) and introspection (RFC 7662).
 *
 * Tokens are stored as SHA-256 hashes; the plaintext token returned to the
 * agent is never persisted.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_OAuth_Server' ) ) :

	/**
	 * Class Redsys_UCP_OAuth_Server
	 */
	final class Redsys_UCP_OAuth_Server {

		const ACCESS_TOKEN_TTL  = 3600;
		const REFRESH_TOKEN_TTL = 2592000;
		const CODE_TTL          = 600;

		const SUPPORTED_SCOPES = array(
			'commerce:checkout:read',
			'commerce:checkout:write',
			'commerce:cart:read',
			'commerce:cart:write',
			'commerce:catalog:read',
			'commerce:orders:read',
			'commerce:orders:write',
			'commerce:identity:link',
			// Canonical UCP scope tokens per the identity_linking spec
			// (`{capability}:{scope}` reverse-DNS form). Accepted alongside
			// the legacy `commerce:*` aliases above so tokens issued under
			// either name continue to work — `is_scope_granted()` resolves
			// the equivalence at check time. New integrations should request
			// the canonical names.
			'dev.ucp.shopping.checkout:read',
			'dev.ucp.shopping.checkout:manage',
			'dev.ucp.shopping.cart:read',
			'dev.ucp.shopping.cart:manage',
			'dev.ucp.shopping.catalog:read',
			'dev.ucp.shopping.order:read',
			'dev.ucp.shopping.order:manage',
		);

		/**
		 * Canonical scope vocabulary per the UCP identity_linking spec
		 * (`dev.ucp.common.identity_linking`). Only the operations the
		 * spec explicitly maps to user-authenticated access live here;
		 * read-only catalog and write-side cart/checkout/orders gate to
		 * a user identity token, while public catalog browsing does not.
		 *
		 * @var array<string,string>
		 */
		const SCOPE_ALIAS_MAP = array(
			'commerce:checkout:read'  => 'dev.ucp.shopping.checkout:read',
			'commerce:checkout:write' => 'dev.ucp.shopping.checkout:manage',
			'commerce:cart:read'      => 'dev.ucp.shopping.cart:read',
			'commerce:cart:write'     => 'dev.ucp.shopping.cart:manage',
			'commerce:catalog:read'   => 'dev.ucp.shopping.catalog:read',
			'commerce:orders:read'    => 'dev.ucp.shopping.order:read',
			'commerce:orders:write'   => 'dev.ucp.shopping.order:manage',
		);

		/**
		 * Per-request cache flag indicating that ensure_tables() has run.
		 *
		 * @var bool
		 */
		private static $tables_ready = false;

		/**
		 * Per-request cache flag indicating that the defensive column patch
		 * for `client_type` has run on the oauth_clients table.
		 *
		 * @var bool
		 */
		private static $client_type_column_ready = false;

		/**
		 * Filterable allowlist of OAuth scopes.
		 *
		 * UCP contributes the `commerce:*` / `dev.ucp.shopping.*` scopes here.
		 * Other surfaces (e.g. A2A) extend the list by adding their own scopes
		 * through the `redsys_oauth_supported_scopes` filter.
		 *
		 * @return array<int,string>
		 */
		public static function supported_scopes(): array {
			$scopes = self::SUPPORTED_SCOPES;
			/**
			 * Filter the OAuth supported scope allowlist.
			 *
			 * @param array<int,string> $scopes Default UCP scopes.
			 */
			$scopes = apply_filters( 'redsys_oauth_supported_scopes', $scopes );
			$out    = array();
			foreach ( (array) $scopes as $scope ) {
				$scope = sanitize_text_field( (string) $scope );
				if ( '' !== $scope ) {
					$out[] = $scope;
				}
			}
			return array_values( array_unique( $out ) );
		}

		/**
		 * Filterable scope alias map.
		 *
		 * UCP contributes the `commerce:* → dev.ucp.shopping.*` mapping here.
		 * Other surfaces (e.g. A2A) merge their own aliases via the
		 * `redsys_oauth_scope_alias_map` filter without touching this class.
		 *
		 * @return array<string,string>
		 */
		public static function scope_alias_map(): array {
			$map = self::SCOPE_ALIAS_MAP;
			/**
			 * Filter the OAuth scope alias map.
			 *
			 * @param array<string,string> $map Default UCP alias map.
			 */
			$map = apply_filters( 'redsys_oauth_scope_alias_map', $map );
			$out = array();
			foreach ( (array) $map as $alias => $canonical ) {
				$alias     = sanitize_text_field( (string) $alias );
				$canonical = sanitize_text_field( (string) $canonical );
				if ( '' !== $alias && '' !== $canonical ) {
					$out[ $alias ] = $canonical;
				}
			}
			return $out;
		}

		/**
		 * Check if tables exist; create them lazily if not (self-healing).
		 *
		 * @return bool
		 */
		private static function ensure_tables(): bool {
			if ( self::$tables_ready ) {
				return true;
			}
			global $wpdb;
			$expected = array(
				Redsys_UCP_Installer::oauth_clients_table(),
				Redsys_UCP_Installer::oauth_codes_table(),
				Redsys_UCP_Installer::oauth_tokens_table(),
			);
			$missing  = false;
			foreach ( $expected as $table ) {
				$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				if ( ! is_string( $found ) || $found !== $table ) {
					$missing = true;
					break;
				}
			}
			if ( $missing ) {
				if ( class_exists( 'Redsys_UCP_Installer' ) ) {
					Redsys_UCP_Installer::install_oauth_clients_schema();
					Redsys_UCP_Installer::install_oauth_codes_schema();
					Redsys_UCP_Installer::install_oauth_tokens_schema();
				}
			}
			self::$tables_ready = true;
			self::ensure_client_type_column();
			return true;
		}

		/**
		 * Defensive: add the `client_type` column to oauth_clients on sites
		 * whose table was created before db_version 3 and where dbDelta did
		 * not pick up the new column. Idempotent and silent: any failure is
		 * a no-op so the rest of the auth flow keeps working.
		 *
		 * @return void
		 */
		private static function ensure_client_type_column(): void {
			if ( self::$client_type_column_ready ) {
				return;
			}
			self::$client_type_column_ready = true;
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) || ! method_exists( $wpdb, 'query' ) ) {
				return;
			}
			try {
				$table  = Redsys_UCP_Installer::oauth_clients_table();
				$column = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$table} LIKE %s", 'client_type' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
				if ( ! is_string( $column ) || '' === $column ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
					$wpdb->query( "ALTER TABLE {$table} ADD COLUMN client_type VARCHAR(20) NOT NULL DEFAULT 'ucp' AFTER enabled, ADD KEY idx_client_type (client_type)" );
				}
			} catch ( \Throwable $e ) {
				// Silent: a missing/partial $wpdb mock or a permission error
				// on a hosting account must not block the auth flow.
				unset( $e );
			}
		}

		/**
		 * Hash a token for storage. Tokens are random URL-safe strings; we
		 * persist `sha256(token)` so a leaked database row cannot be replayed
		 * verbatim against the API.
		 *
		 * @param string $token Plaintext token.
		 * @return string
		 */
		public static function hash_token( string $token ): string {
			return hash( 'sha256', $token );
		}

		/**
		 * Generate a URL-safe random token.
		 *
		 * @param int $bytes Random bytes used to derive the token.
		 * @return string
		 */
		public static function generate_token( int $bytes = 32 ): string {
			return rtrim( strtr( base64_encode( random_bytes( $bytes ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		}

		/* Clients. */

		/**
		 * Register a new OAuth client. The plaintext secret (returned only
		 * here, never stored) is `null` for public clients (PKCE-only).
		 *
		 * @param array $args Client metadata.
		 * @return array { client_id: string, client_secret: string|null }
		 */
		public static function register_client( array $args ): array {
			self::ensure_tables();
			global $wpdb;

			$is_public   = ! empty( $args['is_public'] );
			$client_type = isset( $args['client_type'] ) ? sanitize_key( (string) $args['client_type'] ) : 'ucp';
			if ( '' === $client_type ) {
				$client_type = 'ucp';
			}
			/**
			 * Filter the client_id prefix for a given client_type. The prefix
			 * is concatenated with a random token to form the final client_id.
			 *
			 * @param string $prefix      Default prefix `<client_type>_`.
			 * @param string $client_type Client type bucket.
			 */
			$prefix        = (string) apply_filters( 'redsys_oauth_client_id_prefix', $client_type . '_', $client_type );
			$client_id     = $prefix . self::generate_token( 16 );
			$client_secret = $is_public ? '' : self::generate_token( 32 );
			$secret_hash   = '' === $client_secret ? '' : password_hash( $client_secret, PASSWORD_DEFAULT );

			$row = array(
				'client_id'          => $client_id,
				'client_secret_hash' => $secret_hash,
				'name'               => isset( $args['name'] ) ? sanitize_text_field( (string) $args['name'] ) : '',
				'redirect_uris'      => wp_json_encode( self::sanitize_redirect_uris( $args['redirect_uris'] ?? array() ) ),
				'allowed_scopes'     => wp_json_encode( self::sanitize_scopes( $args['allowed_scopes'] ?? array() ) ),
				'grant_types'        => isset( $args['grant_types'] ) ? sanitize_text_field( (string) $args['grant_types'] ) : 'authorization_code,refresh_token',
				'is_public'          => $is_public ? 1 : 0,
				'enabled'            => 1,
				'client_type'        => $client_type,
				'created_at'         => current_time( 'mysql', true ),
			);

			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_clients_table(),
				$row,
				array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
			);

			return array(
				'client_id'     => $client_id,
				'client_secret' => '' === $client_secret ? null : $client_secret,
				'client_type'   => $client_type,
			);
		}

		/**
		 * Sanitize a list of redirect URIs.
		 *
		 * @param mixed $value Input from request.
		 * @return array<int,string>
		 */
		private static function sanitize_redirect_uris( $value ): array {
			if ( is_string( $value ) ) {
				$value = preg_split( '/[\s,]+/', $value );
			}
			if ( ! is_array( $value ) ) {
				return array();
			}
			$out = array();
			foreach ( $value as $uri ) {
				$uri = esc_url_raw( (string) $uri );
				if ( '' !== $uri ) {
					$out[] = $uri;
				}
			}
			return array_values( array_unique( $out ) );
		}

		/**
		 * Sanitize a list of scopes against the supported allowlist.
		 *
		 * @param mixed $value Input from request.
		 * @return array<int,string>
		 */
		private static function sanitize_scopes( $value ): array {
			if ( is_string( $value ) ) {
				$value = preg_split( '/[\s,]+/', $value );
			}
			if ( ! is_array( $value ) ) {
				return array();
			}
			$allowed = self::supported_scopes();
			$out     = array();
			foreach ( $value as $scope ) {
				$scope = sanitize_text_field( (string) $scope );
				if ( '' !== $scope && in_array( $scope, $allowed, true ) ) {
					$out[] = $scope;
				}
			}
			return array_values( array_unique( $out ) );
		}

		/**
		 * Look up a client by id.
		 *
		 * @param string $client_id Client identifier.
		 * @return object|null
		 */
		public static function get_client( string $client_id ): ?object {
			self::ensure_tables();
			global $wpdb;
			$table = Redsys_UCP_Installer::oauth_clients_table();
			$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( "SELECT * FROM {$table} WHERE client_id = %s LIMIT 1", $client_id ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return $row ? $row : null;
		}

		/**
		 * Verify a client secret against the stored hash.
		 *
		 * @param object $client Client row.
		 * @param string $secret Plaintext secret.
		 * @return bool
		 */
		public static function verify_client_secret( object $client, string $secret ): bool {
			$hash = isset( $client->client_secret_hash ) ? (string) $client->client_secret_hash : '';
			if ( '' === $hash ) {
				return false;
			}
			return password_verify( $secret, $hash );
		}

		/**
		 * Update the `last_used_at` column for a client. Best-effort.
		 *
		 * @param string $client_id Client id.
		 * @return void
		 */
		public static function touch_client( string $client_id ): void {
			global $wpdb;
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_clients_table(),
				array( 'last_used_at' => current_time( 'mysql', true ) ),
				array( 'client_id' => $client_id ),
				array( '%s' ),
				array( '%s' )
			);
		}

		/**
		 * List registered clients (admin UI helper). When `$client_type` is
		 * a non-empty string the result is filtered to that bucket; otherwise
		 * every client across types is returned.
		 *
		 * @param string|null $client_type Optional client_type filter.
		 * @return array<int,object>
		 */
		public static function list_clients( ?string $client_type = null ): array {
			self::ensure_tables();
			global $wpdb;
			$table = Redsys_UCP_Installer::oauth_clients_table();
			if ( null !== $client_type && '' !== $client_type ) {
				$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->prepare( "SELECT * FROM {$table} WHERE client_type = %s ORDER BY created_at DESC", $client_type ) // phpcs:ignore WordPress.DB.PreparedSQL
				);
			} else {
				$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			}
			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Delete a client and revoke all associated tokens.
		 *
		 * @param string $client_id Client id.
		 * @return bool
		 */
		public static function delete_client( string $client_id ): bool {
			self::ensure_tables();
			global $wpdb;
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_tokens_table(),
				array( 'revoked' => 1 ),
				array( 'client_id' => $client_id ),
				array( '%d' ),
				array( '%s' )
			);
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_codes_table(),
				array( 'client_id' => $client_id ),
				array( '%s' )
			);
			$result = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_clients_table(),
				array( 'client_id' => $client_id ),
				array( '%s' )
			);
			return false !== $result;
		}

		/* Authorization codes. */

		/**
		 * Issue an authorization code after the user has consented.
		 *
		 * @param array $args Code metadata.
		 * @return string Plaintext authorization code.
		 */
		public static function issue_code( array $args ): string {
			self::ensure_tables();
			global $wpdb;

			$code = self::generate_token( 32 );

			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_codes_table(),
				array(
					'code'                  => $code,
					'client_id'             => (string) $args['client_id'],
					'user_id'               => (int) $args['user_id'],
					'redirect_uri'          => (string) $args['redirect_uri'],
					'scopes'                => wp_json_encode( self::sanitize_scopes( $args['scopes'] ?? array() ) ),
					'code_challenge'        => isset( $args['code_challenge'] ) ? (string) $args['code_challenge'] : null,
					'code_challenge_method' => isset( $args['code_challenge_method'] ) ? (string) $args['code_challenge_method'] : null,
					'expires_at'            => gmdate( 'Y-m-d H:i:s', time() + self::CODE_TTL ),
					'used'                  => 0,
					'created_at'            => current_time( 'mysql', true ),
				),
				array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
			);

			return $code;
		}

		/**
		 * Consume an authorization code (single-use). Returns the row only
		 * when the code is still valid; otherwise null.
		 *
		 * @param string $code Plaintext code.
		 * @return object|null
		 */
		public static function consume_code( string $code ): ?object {
			self::ensure_tables();
			global $wpdb;
			$table = Redsys_UCP_Installer::oauth_codes_table();
			$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( "SELECT * FROM {$table} WHERE code = %s LIMIT 1", $code ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			if ( ! $row ) {
				return null;
			}
			if ( 1 === (int) $row->used ) {
				return null;
			}
			if ( strtotime( $row->expires_at ) <= time() ) {
				return null;
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array( 'used' => 1 ),
				array( 'code' => $code ),
				array( '%d' ),
				array( '%s' )
			);
			return $row;
		}

		/* Tokens. */

		/**
		 * Issue a fresh access + refresh token pair for a client/user/scopes
		 * tuple. Returns the plaintext tokens (the only chance to capture them).
		 *
		 * @param string $client_id         Client id.
		 * @param int    $user_id           WP user id.
		 * @param array  $scopes            Granted scopes.
		 * @param string $parent_refresh    Optional parent refresh token (rotation).
		 * @return array { access_token, refresh_token, expires_in, token_type, scope }
		 */
		public static function issue_token_pair( string $client_id, int $user_id, array $scopes, string $parent_refresh = '' ): array {
			self::ensure_tables();
			global $wpdb;

			$access  = self::generate_token( 32 );
			$refresh = self::generate_token( 48 );

			$now             = current_time( 'mysql', true );
			$access_expires  = gmdate( 'Y-m-d H:i:s', time() + self::ACCESS_TOKEN_TTL );
			$refresh_expires = gmdate( 'Y-m-d H:i:s', time() + self::REFRESH_TOKEN_TTL );

			$parent_hash = '' === $parent_refresh ? null : self::hash_token( $parent_refresh );
			$scopes_json = wp_json_encode( self::sanitize_scopes( $scopes ) );

			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_tokens_table(),
				array(
					'token_hash'        => self::hash_token( $access ),
					'token_type'        => 'access',
					'client_id'         => $client_id,
					'user_id'           => $user_id,
					'scopes'            => $scopes_json,
					'expires_at'        => $access_expires,
					'revoked'           => 0,
					'parent_token_hash' => null,
					'created_at'        => $now,
				),
				array( '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s' )
			);

			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_tokens_table(),
				array(
					'token_hash'        => self::hash_token( $refresh ),
					'token_type'        => 'refresh',
					'client_id'         => $client_id,
					'user_id'           => $user_id,
					'scopes'            => $scopes_json,
					'expires_at'        => $refresh_expires,
					'revoked'           => 0,
					'parent_token_hash' => $parent_hash,
					'created_at'        => $now,
				),
				array( '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s' )
			);

			self::touch_client( $client_id );

			return array(
				'access_token'  => $access,
				'refresh_token' => $refresh,
				'token_type'    => 'Bearer',
				'expires_in'    => self::ACCESS_TOKEN_TTL,
				'scope'         => implode( ' ', self::sanitize_scopes( $scopes ) ),
			);
		}

		/**
		 * Look up a token row by plaintext value.
		 *
		 * @param string $token Plaintext token.
		 * @return object|null
		 */
		public static function find_token( string $token ): ?object {
			self::ensure_tables();
			global $wpdb;
			$table = Redsys_UCP_Installer::oauth_tokens_table();
			$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare( "SELECT * FROM {$table} WHERE token_hash = %s LIMIT 1", self::hash_token( $token ) ) // phpcs:ignore WordPress.DB.PreparedSQL
			);
			return $row ? $row : null;
		}

		/**
		 * Revoke a token (access or refresh). Idempotent.
		 *
		 * @param string $token Plaintext token.
		 * @return bool True when a row was updated.
		 */
		public static function revoke_token( string $token ): bool {
			self::ensure_tables();
			global $wpdb;
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				Redsys_UCP_Installer::oauth_tokens_table(),
				array( 'revoked' => 1 ),
				array( 'token_hash' => self::hash_token( $token ) ),
				array( '%d' ),
				array( '%s' )
			);
			return false !== $result && $result > 0;
		}

		/**
		 * Inspect a token. Returns the standard introspection shape.
		 *
		 * @param string $token Plaintext token.
		 * @return array { active: bool, ... }
		 */
		public static function introspect( string $token ): array {
			$row = self::find_token( $token );
			if ( ! $row ) {
				return array( 'active' => false );
			}
			if ( 1 === (int) $row->revoked ) {
				return array( 'active' => false );
			}
			if ( strtotime( (string) $row->expires_at ) <= time() ) {
				return array( 'active' => false );
			}

			$scopes = json_decode( (string) $row->scopes, true );
			$scopes = is_array( $scopes ) ? $scopes : array();

			return array(
				'active'     => true,
				'scope'      => implode( ' ', $scopes ),
				'scopes'     => $scopes,
				'client_id'  => (string) $row->client_id,
				'user_id'    => (int) $row->user_id,
				'token_type' => (string) $row->token_type,
				'exp'        => (int) strtotime( (string) $row->expires_at ),
			);
		}

		/**
		 * Verify PKCE for a code challenge / verifier pair.
		 *
		 * @param string $challenge Stored challenge (b64url).
		 * @param string $method    `plain` or `S256`.
		 * @param string $verifier  Raw verifier sent on /token.
		 * @return bool
		 */
		public static function verify_pkce( string $challenge, string $method, string $verifier ): bool {
			$method = '' === $method ? 'S256' : strtoupper( $method );
			if ( 'PLAIN' === $method ) {
				return hash_equals( $challenge, $verifier );
			}
			$expected = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			return hash_equals( $challenge, $expected );
		}

		/**
		 * Permission_callback factory: enforce a specific scope.
		 *
		 * Stores `_oauth_user_id`, `_oauth_client_id` and `_oauth_scopes` on
		 * the request so the handlers downstream can read them as parameters.
		 *
		 * @param string $scope Required scope.
		 * @return callable
		 */
		public static function require_scope( string $scope ): callable {
			return function ( $request ) use ( $scope ) {
				if ( ! ( $request instanceof WP_REST_Request ) ) {
					return new WP_Error( 'rest_forbidden', 'Invalid request.', array( 'status' => 401 ) );
				}
				$token = self::extract_bearer( $request );
				if ( '' === $token ) {
					return new WP_Error(
						'oauth_missing',
						'Bearer token required.',
						array(
							'status'             => 401,
							'required_scope'     => $scope,
							'required_scope_set' => self::scope_synonyms( $scope ),
						)
					);
				}
				$info = self::introspect( $token );
				if ( empty( $info['active'] ) ) {
					return new WP_Error(
						'oauth_invalid',
						'Invalid or expired token.',
						array(
							'status'             => 401,
							'required_scope'     => $scope,
							'required_scope_set' => self::scope_synonyms( $scope ),
						)
					);
				}
				$scopes = isset( $info['scopes'] ) && is_array( $info['scopes'] ) ? $info['scopes'] : array();
				if ( ! self::is_scope_granted( $scope, $scopes ) ) {
					return new WP_Error(
						'oauth_scope',
						'Insufficient scope.',
						array(
							'status'             => 403,
							'required_scope'     => $scope,
							'required_scope_set' => self::scope_synonyms( $scope ),
						)
					);
				}
				$request->set_param( '_oauth_user_id', (int) $info['user_id'] );
				$request->set_param( '_oauth_client_id', (string) $info['client_id'] );
				$request->set_param( '_oauth_scopes', $scopes );
				return true;
			};
		}

		/**
		 * Whether a granted scope set satisfies a required scope, treating
		 * the legacy `commerce:*` form and the canonical `dev.ucp.shopping.*`
		 * form as equivalent. Either side of `SCOPE_ALIAS_MAP` resolves to
		 * the same logical permission.
		 *
		 * @param string $required Required scope.
		 * @param array  $granted  Scopes attached to the token.
		 * @return bool
		 */
		public static function is_scope_granted( string $required, array $granted ): bool {
			$candidates = self::scope_synonyms( $required );
			foreach ( $candidates as $candidate ) {
				if ( in_array( $candidate, $granted, true ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Resolve the synonyms of a scope: itself plus its alias on the
		 * other side of `SCOPE_ALIAS_MAP`. Both halves of the map are
		 * checked so the lookup works regardless of which form was passed
		 * in by the caller.
		 *
		 * @param string $scope Scope to resolve.
		 * @return array<int,string>
		 */
		public static function scope_synonyms( string $scope ): array {
			$map = self::scope_alias_map();
			$set = array( $scope );
			if ( isset( $map[ $scope ] ) ) {
				$set[] = $map[ $scope ];
			}
			$flipped = array_flip( $map );
			if ( isset( $flipped[ $scope ] ) ) {
				$set[] = $flipped[ $scope ];
			}
			return array_values( array_unique( $set ) );
		}

		/**
		 * Canonical scope name per the UCP identity_linking spec (the
		 * `dev.ucp.shopping.*` form). Returns the input unchanged when no
		 * alias exists. Used by the protected-resource metadata and the
		 * `WWW-Authenticate` challenge to advertise scopes in the form
		 * the spec calls for.
		 *
		 * @param string $scope Scope name in any accepted form.
		 * @return string
		 */
		public static function canonical_scope( string $scope ): string {
			$map = self::scope_alias_map();
			if ( isset( $map[ $scope ] ) ) {
				return $map[ $scope ];
			}
			return $scope;
		}

		/**
		 * Extract a Bearer token from the request, supporting both the
		 * Authorization header and a `?access_token=` query parameter.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return string Plaintext token, or '' when missing.
		 */
		public static function extract_bearer( WP_REST_Request $request ): string {
			$header = (string) $request->get_header( 'authorization' );
			if ( '' !== $header && stripos( $header, 'Bearer ' ) === 0 ) {
				return trim( substr( $header, 7 ) );
			}
			$qs = (string) $request->get_param( 'access_token' );
			if ( '' !== $qs ) {
				return $qs;
			}
			return '';
		}

		/**
		 * Check that a redirect URI is registered for the given client.
		 *
		 * @param object $client       Client row.
		 * @param string $redirect_uri Redirect URI from the request.
		 * @return bool
		 */
		public static function is_valid_redirect_uri( object $client, string $redirect_uri ): bool {
			$registered = json_decode( (string) $client->redirect_uris, true );
			if ( ! is_array( $registered ) ) {
				return false;
			}
			return in_array( $redirect_uri, $registered, true );
		}

		/**
		 * Filter the requested scopes to the intersection with the client's
		 * allowlist.
		 *
		 * @param object $client            Client row.
		 * @param array  $requested_scopes  Scopes requested in the authorize step.
		 * @return array<int,string>
		 */
		public static function intersect_allowed_scopes( object $client, array $requested_scopes ): array {
			$allowed = json_decode( (string) $client->allowed_scopes, true );
			$allowed = is_array( $allowed ) ? $allowed : array();
			$out     = array();
			foreach ( $requested_scopes as $scope ) {
				$scope = sanitize_text_field( (string) $scope );
				if ( in_array( $scope, $allowed, true ) ) {
					$out[] = $scope;
				}
			}
			return array_values( array_unique( $out ) );
		}
	}

endif;
