<?php
/**
 * RFC 8414 OAuth 2.0 Authorization Server Metadata for UCP.
 *
 * Builds the document served at
 * `/redsys-ucp/.well-known/oauth-authorization-server`. The path is
 * deliberately namespaced under `/redsys-ucp/` so this plugin coexists
 * with other WordPress plugins that legitimately register the host-root
 * `/.well-known/oauth-authorization-server` path (most notably the
 * MCP Content Manager plugin and self-hosted MCP servers). The standard
 * permits multiple authorization servers on the same host as long as
 * each one exposes its metadata under a distinct issuer URI; see
 * RFC 8414 §3.1, which explicitly accepts an issuer with a path
 * component.
 *
 * Issuer is therefore `home_url('/redsys-ucp')` (path-aware) rather
 * than `home_url('/')`. Existing OAuth clients that pinned the prior
 * host-root URL get a one-time re-registration; the change is documented
 * in the v31.0.0 changelog so the migration path is explicit.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) :

	/**
	 * Class Redsys_UCP_OAuth_Metadata
	 */
	final class Redsys_UCP_OAuth_Metadata {

		/**
		 * Issuer base path. The full issuer URI is `home_url(self::ISSUER_PATH)`
		 * with no trailing slash, per RFC 8414 §2 ("issuer identifier").
		 *
		 * @var string
		 */
		const ISSUER_PATH = '/redsys-ucp';

		/**
		 * Public path of the well-known relative to home_url. Namespaced
		 * under `/redsys-ucp/` so the plugin never collides with other
		 * AS metadata on the host root.
		 *
		 * @var string
		 */
		const WELL_KNOWN_PATH = '/redsys-ucp/.well-known/oauth-authorization-server';

		/**
		 * Public path of the RFC 9728 protected resource metadata document.
		 * Sits under the same namespaced subdirectory as the AS metadata so
		 * the host-root `.well-known/` does not collide with whatever else
		 * the merchant runs on the same domain.
		 *
		 * @var string
		 */
		const PROTECTED_RESOURCE_PATH = '/redsys-ucp/.well-known/oauth-protected-resource';

		/**
		 * Build the metadata document.
		 *
		 * The fields populated here are the ones RFC 8414 lists as REQUIRED
		 * plus the ones the UCP spec calls out explicitly:
		 *   - issuer (REQUIRED)
		 *   - authorization_endpoint (REQUIRED unless implicit-only)
		 *   - token_endpoint (REQUIRED unless implicit-only)
		 *   - revocation_endpoint, introspection_endpoint (RECOMMENDED)
		 *   - registration_endpoint (only when DCR is enabled)
		 *   - response_types_supported (REQUIRED)
		 *   - grant_types_supported (RECOMMENDED)
		 *   - token_endpoint_auth_methods_supported (RECOMMENDED)
		 *   - scopes_supported (RECOMMENDED)
		 *   - code_challenge_methods_supported (RECOMMENDED for PKCE)
		 *
		 * @return array
		 */
		public static function build_metadata(): array {
			$auth_base = rest_url( 'redsys-ucp/oauth/v1/' );
			$issuer    = self::issuer();

			$dcr_enabled = class_exists( 'Redsys_UCP_Installer' ) && Redsys_UCP_Installer::is_dcr_enabled();
			$scopes      = class_exists( 'Redsys_UCP_OAuth_Server' )
				? array_values( Redsys_UCP_OAuth_Server::supported_scopes() )
				: array();

			$doc = array(
				'issuer'                                => $issuer,
				'authorization_endpoint'                => $auth_base . 'authorize',
				'token_endpoint'                        => $auth_base . 'token',
				'revocation_endpoint'                   => $auth_base . 'revoke',
				'introspection_endpoint'                => $auth_base . 'introspect',
				'response_types_supported'              => array( 'code' ),
				'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
				'token_endpoint_auth_methods_supported' => array( 'client_secret_basic', 'client_secret_post', 'none' ),
				'revocation_endpoint_auth_methods_supported' => array( 'client_secret_basic', 'client_secret_post' ),
				'introspection_endpoint_auth_methods_supported' => array( 'client_secret_basic', 'client_secret_post' ),
				'code_challenge_methods_supported'      => array( 'S256' ),
				'scopes_supported'                      => $scopes,
				// RFC 9207: advertise that the authorize endpoint returns
				// the `iss` parameter on every authorization response. The
				// UCP identity_linking spec makes this MUST-level for the
				// business side.
				'authorization_response_iss_parameter_supported' => true,
				'service_documentation'                 => 'https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/',
			);
			if ( $dcr_enabled ) {
				$doc['registration_endpoint'] = $auth_base . 'register';
			}
			// RFC 9728 pointer: the protected resource metadata sits next
			// to this AS metadata document under the same namespaced path.
			// Platforms can hop here from a `WWW-Authenticate` challenge
			// without guessing the location.
			$doc['protected_resource_metadata_url'] = untrailingslashit( home_url( '/' ) ) . self::PROTECTED_RESOURCE_PATH;

			/**
			 * Filter the OAuth metadata document before it is served at
			 * `/redsys-ucp/.well-known/oauth-authorization-server`.
			 *
			 * @param array $doc Metadata document.
			 */
			return (array) apply_filters( 'redsys_ucp_oauth_authorization_server_metadata', $doc );
		}

		/**
		 * Resolve the issuer URI per RFC 8414 §2 / §3.1: the issuer MAY
		 * include a path component, so we use `home_url('/redsys-ucp')` to
		 * scope this AS distinctly from anything else on the host. No
		 * trailing slash.
		 *
		 * @return string
		 */
		public static function issuer(): string {
			return untrailingslashit( home_url( self::ISSUER_PATH ) );
		}

		/**
		 * Resolve the public URL of the well-known.
		 *
		 * @return string
		 */
		public static function well_known_url(): string {
			return untrailingslashit( home_url( '/' ) ) . self::WELL_KNOWN_PATH;
		}

		/**
		 * Build the RFC 9728 OAuth Protected Resource Metadata document.
		 *
		 * The document points platforms at the resource URL (where their
		 * Bearer tokens are accepted) and at the authorization server that
		 * issued those tokens. Conformant platforms hop here from a
		 * `WWW-Authenticate: Bearer ... resource_metadata="..."` challenge
		 * to discover both pieces without relying on naming conventions.
		 *
		 * The shape follows RFC 9728 §3:
		 *   - `resource`                : the absolute URL of the protected API.
		 *   - `authorization_servers[]` : issuer URIs (matches the AS metadata `issuer`).
		 *   - `scopes_supported[]`      : every scope the resource may require.
		 *   - `bearer_methods_supported`: how Bearer tokens may be presented.
		 *
		 * @return array
		 */
		public static function build_protected_resource_metadata(): array {
			$scopes = class_exists( 'Redsys_UCP_OAuth_Server' )
				? array_values( Redsys_UCP_OAuth_Server::supported_scopes() )
				: array();

			$doc = array(
				'resource'                 => rest_url( 'redsys-ucp/v1' ),
				'authorization_servers'    => array( self::issuer() ),
				'scopes_supported'         => $scopes,
				'bearer_methods_supported' => array( 'header' ),
				'resource_documentation'   => 'https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/',
			);

			/**
			 * Filter the RFC 9728 protected resource metadata document.
			 *
			 * @param array $doc Document.
			 */
			return (array) apply_filters( 'redsys_ucp_oauth_protected_resource_metadata', $doc );
		}

		/**
		 * Resolve the public URL of the protected resource metadata.
		 *
		 * @return string
		 */
		public static function protected_resource_url(): string {
			return untrailingslashit( home_url( '/' ) ) . self::PROTECTED_RESOURCE_PATH;
		}

		/**
		 * Write the metadata document as a static file at
		 * `<host_root>/redsys-ucp/.well-known/oauth-authorization-server`.
		 * Same rationale as `Redsys_UCP_Discovery::ensure_well_known_file()`:
		 * hosts that intercept `.well-known/` before WP runs serve the JSON
		 * directly from disk. The namespaced subdirectory keeps the file
		 * out of the host-root `.well-known/` that other plugins / ACME
		 * clients use.
		 *
		 * @return bool
		 */
		public static function ensure_well_known_file(): bool {
			if ( ! class_exists( 'Redsys_UCP_Discovery' ) ) {
				return false;
			}
			$host_root = Redsys_UCP_Discovery::host_root_dir();
			if ( '' === $host_root ) {
				return false;
			}
			$dir = $host_root . 'redsys-ucp/.well-known';
			if ( ! is_dir( $dir ) ) {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
				if ( ! @mkdir( $dir, 0755, true ) && ! is_dir( $dir ) ) {
					return false;
				}
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
			if ( ! is_writable( $dir ) ) {
				return false;
			}
			$ok = self::write_static_doc( $dir . '/oauth-authorization-server', self::build_metadata() );
			// RFC 9728 protected resource metadata sits next to the AS
			// metadata so a single mkdir + writable check covers both.
			$ok = self::write_static_doc( $dir . '/oauth-protected-resource', self::build_protected_resource_metadata() ) && $ok;
			return $ok;
		}

		/**
		 * Persist a JSON document to disk only when the body has changed,
		 * to avoid pointless writes on every request that calls this helper.
		 *
		 * @param string $path Absolute file path.
		 * @param array  $doc  Document to encode.
		 * @return bool
		 */
		private static function write_static_doc( string $path, array $doc ): bool {
			$body = (string) wp_json_encode(
				$doc,
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			);
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$current = file_exists( $path ) ? (string) file_get_contents( $path ) : '';
			if ( $current === $body ) {
				return true;
			}
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			return false !== @file_put_contents( $path, $body );
		}

		/**
		 * Remove the static metadata file when UCP is disabled. Cleans up
		 * both the new namespaced location and the legacy host-root file
		 * left behind by pre-fix installations.
		 *
		 * @return void
		 */
		public static function remove_well_known_file(): void {
			if ( ! class_exists( 'Redsys_UCP_Discovery' ) ) {
				return;
			}
			$host_root = Redsys_UCP_Discovery::host_root_dir();
			if ( '' === $host_root ) {
				return;
			}
			$paths = array(
				$host_root . 'redsys-ucp/.well-known/oauth-authorization-server',
				$host_root . 'redsys-ucp/.well-known/oauth-protected-resource',
				// Legacy: pre-fix installations wrote the file to the host
				// root .well-known directory. Remove it so the file does
				// not keep advertising stale endpoints alongside other
				// plugins on the same host.
				$host_root . '.well-known/oauth-authorization-server',
			);
			foreach ( $paths as $path ) {
				if ( file_exists( $path ) ) {
					// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink
					@unlink( $path );
				}
			}
		}
	}

endif;
