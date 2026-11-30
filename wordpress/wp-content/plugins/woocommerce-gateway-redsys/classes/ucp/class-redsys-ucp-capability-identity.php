<?php
/**
 * UCP Capability: Identity Linking.
 *
 * Implements `dev.ucp.common.identity_linking` per the upstream UCP spec
 * (`ucp.dev/2026-04-08/specification/identity-linking`). The spec defines
 * identity linking as an OAuth 2.0 + RFC 8414 discovery flow plus a
 * per-merchant `config.scopes` declaration listing which scopes gate
 * user-authenticated operations. We already implement the OAuth side
 * (`Redsys_UCP_OAuth_Server` + `Redsys_UCP_OAuth_Metadata`); this class
 * is the thin glue that:
 *
 *   1. Builds the capability descriptor for the discovery profile, with
 *      `config.scopes` listing the UCP-format scope tokens (e.g.
 *      `dev.ucp.shopping.order:read`).
 *   2. Adds `WWW-Authenticate: Bearer` challenge headers to 401/403
 *      responses from OAuth-protected REST routes (RFC 6750 §3 +
 *      identity_linking spec error-handling section), with
 *      `error="invalid_token"` / `error="insufficient_scope"` and the
 *      `realm` / `resource_metadata` parameters the spec calls for.
 *   3. Augments WP_Error responses on those routes with a UCP-style
 *      `messages[]` payload (`identity_required` / `insufficient_scope`)
 *      so platforms can read structured error codes without parsing
 *      `WWW-Authenticate`.
 *
 * Note: there are NO new REST endpoints. The actual auth flow IS the
 * existing `/redsys-ucp/oauth/v1/{authorize|token|revoke}` surface plus
 * the `/redsys-ucp/.well-known/oauth-authorization-server` metadata.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Capability_Identity' ) ) :

	/**
	 * Class Redsys_UCP_Capability_Identity
	 */
	final class Redsys_UCP_Capability_Identity {

		const CAPABILITY_NAME = 'dev.ucp.common.identity_linking';

		/**
		 * REST namespace for routes wrapped by `WWW-Authenticate` injection.
		 * Keep in sync with the OAuth-protected capability handlers.
		 *
		 * @var string
		 */
		const PROTECTED_NAMESPACE = 'redsys-ucp/v1';

		/**
		 * UCP error codes carried inside the response body's `messages[]`
		 * array, per the identity_linking spec error-handling section.
		 */
		const MSG_IDENTITY_REQUIRED  = 'identity_required';
		const MSG_INSUFFICIENT_SCOPE = 'insufficient_scope';

		/**
		 * Wire up the `rest_post_dispatch` filter that augments OAuth
		 * error responses with `WWW-Authenticate` headers and UCP-shaped
		 * `messages[]`. Idempotent.
		 *
		 * @return void
		 */
		public function register_routes(): void {
			if ( ! has_filter( 'rest_post_dispatch', array( __CLASS__, 'augment_oauth_errors' ) ) ) {
				add_filter( 'rest_post_dispatch', array( __CLASS__, 'augment_oauth_errors' ), 10, 3 );
			}
		}

		/**
		 * `rest_post_dispatch` filter: when a 401/403 leaves an OAuth-protected
		 * UCP route with one of our error codes (`oauth_missing`,
		 * `oauth_invalid`, `oauth_scope`), emit:
		 *
		 *   - `WWW-Authenticate: Bearer realm="<issuer>", error="...",
		 *      scope="<full required scope set>", resource_metadata="..."`
		 *
		 * and shape the body as a UCP `messages[]` envelope so platforms
		 * can read either side.
		 *
		 * @param WP_REST_Response $response Outgoing response.
		 * @param WP_REST_Server   $server   REST server instance.
		 * @param WP_REST_Request  $request  Inbound request.
		 * @return WP_REST_Response
		 */
		public static function augment_oauth_errors( $response, $server, $request ) {
			unset( $server );

			if ( ! ( $response instanceof WP_REST_Response ) ) {
				return $response;
			}
			if ( ! ( $request instanceof WP_REST_Request ) ) {
				return $response;
			}

			$status = (int) $response->get_status();
			if ( 401 !== $status && 403 !== $status ) {
				return $response;
			}

			$route = (string) $request->get_route();
			if ( 0 !== strpos( ltrim( $route, '/' ), self::PROTECTED_NAMESPACE . '/' )
				&& ltrim( $route, '/' ) !== self::PROTECTED_NAMESPACE ) {
				return $response;
			}

			$data = $response->get_data();
			if ( ! is_array( $data ) || empty( $data['code'] ) ) {
				return $response;
			}

			$error_code = (string) $data['code'];
			if ( ! in_array( $error_code, array( 'oauth_missing', 'oauth_invalid', 'oauth_scope' ), true ) ) {
				return $response;
			}

			$realm    = self::resolve_realm();
			$resource = self::resolve_resource_metadata_url();

			$params = array(
				'realm' => $realm,
			);

			if ( 403 === $status && 'oauth_scope' === $error_code ) {
				$params['error'] = 'insufficient_scope';
				$scope_set       = self::extract_scope_set( $data );
				if ( ! empty( $scope_set ) ) {
					$params['scope'] = implode( ' ', $scope_set );
				}
				$ucp_code = self::MSG_INSUFFICIENT_SCOPE;
			} elseif ( 401 === $status && 'oauth_invalid' === $error_code ) {
				$params['error']             = 'invalid_token';
				$params['error_description'] = 'The access token is invalid or expired.';
				$ucp_code                    = self::MSG_IDENTITY_REQUIRED;
			} else {
				// `oauth_missing` — RFC 6750 §3.1: omit `error` when no token
				// was presented. The spec is explicit about this so the
				// client can distinguish "no auth" from "auth failed".
				$ucp_code = self::MSG_IDENTITY_REQUIRED;
			}

			if ( '' !== $resource ) {
				$params['resource_metadata'] = $resource;
			}

			$header_value = 'Bearer ' . self::format_challenge_params( $params );
			$response->header( 'WWW-Authenticate', $header_value );

			$message = isset( $data['message'] ) && is_string( $data['message'] )
				? $data['message']
				: ( self::MSG_INSUFFICIENT_SCOPE === $ucp_code
					? 'User identity token does not include the required scope.'
					: 'User identity is required for this operation.' );

			$messages = array(
				array(
					'type'     => 'error',
					'code'     => $ucp_code,
					'content'  => $message,
					'severity' => 'requires_buyer_review',
				),
			);

			if ( ! isset( $data['messages'] ) || ! is_array( $data['messages'] ) ) {
				$data['messages'] = $messages;
			} else {
				$data['messages'] = array_merge( $messages, $data['messages'] );
			}

			// Some test stubs do not implement `set_data()`; guard with a
			// direct property write fallback so the filter stays resilient
			// across the various lean response stubs in the test suite.
			if ( method_exists( $response, 'set_data' ) ) {
				$response->set_data( $data );
			} elseif ( property_exists( $response, 'data' ) ) {
				$response->data = $data; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			}
			return $response;
		}

		/**
		 * Build the discovery descriptor for `dev.ucp.common.identity_linking`.
		 * The shape mirrors the upstream `business_schema` from
		 * `schemas/common/identity_linking.json`:
		 *
		 *   {
		 *     "version": "<UCP version>",
		 *     "spec":    "<spec URL>",
		 *     "schema":  "<schema URL>",
		 *     "config": { "scopes": { "{capability}:{scope}": { ... }, ... } }
		 *   }
		 *
		 * `config.scopes` only lists scopes whose parent capability is
		 * enabled on this site, so a merchant who turned off Orders does
		 * not advertise scopes pointing at routes that return 503.
		 *
		 * @param string $version UCP version string used by the discovery profile.
		 * @return array
		 */
		public static function descriptor( string $version ): array {
			$scopes = self::user_authenticated_scopes();
			return array(
				'version' => $version,
				'spec'    => 'https://ucp.dev/' . $version . '/specification/identity-linking',
				'schema'  => 'https://ucp.dev/' . $version . '/schemas/common/identity_linking.json',
				'config'  => array(
					'scopes' => $scopes,
				),
			);
		}

		/**
		 * Compose the user-authenticated scope set. Each entry is a UCP
		 * scope token with a per-scope policy object that carries a
		 * human-readable `description` (per the spec — businesses SHOULD
		 * provide one). Scopes whose parent capability is OFF are filtered
		 * out so the negotiation intersection on the platform side is
		 * honest.
		 *
		 * @return array<string,array>
		 */
		public static function user_authenticated_scopes(): array {
			$out = array();

			$cap_orders   = 'yes' === get_option( Redsys_UCP_Installer::CAP_ORDERS_OPTION, 'yes' );
			$cap_checkout = 'yes' === get_option( Redsys_UCP_Installer::CAP_CHECKOUT_OPTION, 'yes' );
			$cap_cart     = 'yes' === get_option( Redsys_UCP_Installer::CAP_CART_OPTION, 'yes' );

			if ( $cap_orders ) {
				$out['dev.ucp.shopping.order:read']   = array(
					'description' => array(
						'plain'    => 'Read your order history (status, line items, totals, fulfillment).',
						'markdown' => '**Read your order history** (status, line items, totals, fulfillment).',
					),
				);
				$out['dev.ucp.shopping.order:manage'] = array(
					'description' => array(
						'plain'    => 'Manage your orders: cancel, request refunds, or trigger returns where allowed.',
						'markdown' => '**Manage your orders**: cancel, request refunds, or trigger returns where allowed.',
					),
				);
			}

			if ( $cap_checkout ) {
				$out['dev.ucp.shopping.checkout:manage'] = array(
					'description' => array(
						'plain'    => 'Create and complete a checkout session bound to your account, attaching saved addresses and stored consents.',
						'markdown' => '**Create and complete a checkout** bound to your account, attaching saved addresses and stored consents.',
					),
				);
			}

			if ( $cap_cart ) {
				$out['dev.ucp.shopping.cart:manage'] = array(
					'description' => array(
						'plain'    => 'Build and update a cart bound to your account.',
						'markdown' => '**Build and update a cart** bound to your account.',
					),
				);
			}

			/**
			 * Filter the user-authenticated scope map advertised in
			 * `dev.ucp.common.identity_linking.config.scopes`. Platforms
			 * read this to decide which scopes to request during the
			 * OAuth flow.
			 *
			 * @param array $out Scope map.
			 */
			return (array) apply_filters( 'redsys_ucp_identity_user_authenticated_scopes', $out );
		}

		/**
		 * Resolve the realm for the `WWW-Authenticate` challenge: the
		 * authorization server's issuer URI. RFC 6750 §3 lets the server
		 * pick this; the identity_linking spec pins it to the AS issuer
		 * so the platform can correlate the challenge with the AS the
		 * token came from.
		 *
		 * @return string
		 */
		private static function resolve_realm(): string {
			if ( class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) {
				return Redsys_UCP_OAuth_Metadata::issuer();
			}
			return untrailingslashit( home_url( '/' ) );
		}

		/**
		 * Resolve the public URL of the protected resource metadata.
		 *
		 * @return string
		 */
		private static function resolve_resource_metadata_url(): string {
			if ( class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) {
				return Redsys_UCP_OAuth_Metadata::protected_resource_url();
			}
			return '';
		}

		/**
		 * Pull the scope set from the WP_Error data we attach in
		 * `Redsys_UCP_OAuth_Server::require_scope`. Falls back to an
		 * empty set when the upstream did not annotate the error.
		 *
		 * @param array $data WP_REST_Response data array.
		 * @return array<int,string>
		 */
		private static function extract_scope_set( array $data ): array {
			if ( ! isset( $data['data'] ) || ! is_array( $data['data'] ) ) {
				return array();
			}
			if ( isset( $data['data']['required_scope_set'] ) && is_array( $data['data']['required_scope_set'] ) ) {
				return array_values( $data['data']['required_scope_set'] );
			}
			if ( isset( $data['data']['required_scope'] ) && is_string( $data['data']['required_scope'] ) ) {
				return array( $data['data']['required_scope'] );
			}
			return array();
		}

		/**
		 * Format an associative array of challenge parameters as the
		 * `key="value"` shape RFC 6750 §3 mandates. The spec requires
		 * every parameter to be a quoted string, so even integers /
		 * booleans get coerced.
		 *
		 * @param array $params Challenge parameters.
		 * @return string
		 */
		private static function format_challenge_params( array $params ): string {
			$parts = array();
			foreach ( $params as $name => $value ) {
				if ( '' === (string) $value ) {
					continue;
				}
				$escaped = str_replace( '"', '\\"', (string) $value );
				$parts[] = $name . '="' . $escaped . '"';
			}
			return implode( ', ', $parts );
		}
	}

endif;
