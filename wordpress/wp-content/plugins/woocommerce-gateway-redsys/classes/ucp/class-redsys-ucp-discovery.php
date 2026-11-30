<?php
/**
 * UCP discovery document.
 *
 * Builds the body of `/.well-known/ucp.json` and the optional negotiation
 * endpoint `POST /redsys-ucp/v1/negotiate`. The document is generated on the
 * fly so it always reflects the live configuration (toggles, capabilities,
 * currency, etc.).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Discovery' ) ) :

	/**
	 * Class Redsys_UCP_Discovery
	 */
	final class Redsys_UCP_Discovery {

		const NAMESPACE = 'redsys-ucp/v1';

		/**
		 * UCP wire version this profile claims compatibility with. The spec
		 * (ucp.dev / Universal-Commerce-Protocol/ucp on GitHub) is currently
		 * pre-1.0 and uses a Jinja `{{ ucp_version }}` placeholder that is
		 * replaced at build time by the upstream date stamp. There is no
		 * tagged release yet, so we pin to the date of the latest spec freeze
		 * we have read against. Bump this when the spec ships a release tag
		 * and we re-validate the profile shape.
		 *
		 * @var string
		 */
		const UCP_VERSION = '2026-04-08';

		/**
		 * Shopping service binding spec URL (REST). Required by the namespace
		 * authority rule: when a service or capability is named under
		 * `dev.ucp.*`, its `spec` and `schema` URLs MUST originate at
		 * `https://ucp.dev/...`.
		 *
		 * @var string
		 */
		const UCP_SHOPPING_SPEC = 'https://ucp.dev/' . self::UCP_VERSION . '/specification/overview';

		/**
		 * Shopping service REST schema URL (canonical OpenAPI 3.1.0).
		 *
		 * @var string
		 */
		const UCP_SHOPPING_REST_SCHEMA = 'https://ucp.dev/' . self::UCP_VERSION . '/services/shopping/rest.openapi.json';

		/**
		 * Shopping service MCP binding spec URL (overview, same anchor as
		 * REST). Per the namespace authority rule the URL points at
		 * `ucp.dev`, not the merchant.
		 *
		 * @var string
		 */
		const UCP_SHOPPING_MCP_SPEC = 'https://ucp.dev/' . self::UCP_VERSION . '/specification/overview';

		/**
		 * Shopping service MCP openrpc schema URL.
		 *
		 * @var string
		 */
		const UCP_SHOPPING_MCP_SCHEMA = 'https://ucp.dev/' . self::UCP_VERSION . '/services/shopping/mcp.openrpc.json';

		/**
		 * Shopping service Embedded Protocol binding spec URL (overview, same
		 * anchor as REST/MCP). Embedded Protocol is a client-to-client
		 * postMessage interface defined in `embedded.openrpc.json` upstream;
		 * the binding is declarative because there is no server endpoint to
		 * call — the iframe page is served by the merchant frontend.
		 *
		 * @var string
		 */
		const UCP_SHOPPING_EMBEDDED_SPEC = 'https://ucp.dev/' . self::UCP_VERSION . '/specification/overview';

		/**
		 * Shopping service Embedded Protocol openrpc schema URL.
		 *
		 * @var string
		 */
		const UCP_SHOPPING_EMBEDDED_SCHEMA = 'https://ucp.dev/' . self::UCP_VERSION . '/services/shopping/embedded.openrpc.json';

		/**
		 * Register the optional negotiation REST endpoint.
		 *
		 * @return void
		 */
		public function register_routes(): void {
			register_rest_route(
				self::NAMESPACE,
				'/negotiate',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'negotiate' ),
					'permission_callback' => array( $this, 'public_endpoint_permission' ),
				)
			);
			// Mirror of /.well-known/ucp.json for hostings that intercept the
			// `.well-known/` path at the server level (LiteSpeed/cPanel/Plesk
			// for ACME) and never let it reach WordPress. Functionally
			// identical to the well-known endpoint.
			register_rest_route(
				self::NAMESPACE,
				'/discovery',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_discovery' ),
					'permission_callback' => array( $this, 'public_endpoint_permission' ),
				)
			);
		}

		/**
		 * Permission callback for the public UCP discovery endpoints.
		 *
		 * Capability negotiation and the discovery mirror of
		 * `/.well-known/ucp.json` are intentionally public: they expose only
		 * non-sensitive service metadata that an unauthenticated agent needs
		 * in order to learn how to connect. A named callback is used instead
		 * of `__return_true` to make the public access model explicit.
		 *
		 * @return true
		 */
		public function public_endpoint_permission(): bool {
			return true;
		}

		/**
		 * Return the canonical `/.well-known/ucp` URL (no extension), as
		 * required by the UCP spec.
		 *
		 * @return string
		 */
		public static function well_known_url(): string {
			return trailingslashit( home_url( '/' ) ) . '.well-known/ucp';
		}

		/**
		 * Return the legacy `/.well-known/ucp.json` URL kept as an alias for
		 * back-compat with anything that already cached the pre-31.0.0 path.
		 *
		 * @return string
		 */
		public static function well_known_alias_url(): string {
			return trailingslashit( home_url( '/' ) ) . '.well-known/ucp.json';
		}

		/**
		 * Return the REST mirror URL of the discovery document.
		 *
		 * @return string
		 */
		public static function rest_discovery_url(): string {
			return rest_url( self::NAMESPACE . '/discovery' );
		}

		/**
		 * REST callback for the discovery mirror.
		 *
		 * @return WP_REST_Response
		 */
		public function rest_discovery() {
			return new WP_REST_Response( self::build_document(), 200 );
		}

		/**
		 * Resolve the host's document root (where the public URL `/` is
		 * served from), as opposed to ABSPATH (where WordPress is installed).
		 * They differ when WP lives in a subdirectory.
		 *
		 * Example values for a WP-in-subdir install:
		 *
		 *   home_url()  = https://domain.com/            (what users type)
		 *   site_url()  = https://domain.com/tienda/     (where WP files are)
		 *   ABSPATH     = /home/user/public_html/tienda/
		 *   host_root   = /home/user/public_html/
		 *
		 * `.well-known/ucp.json` MUST live at the host root because the
		 * canonical URL is `https://domain.com/.well-known/ucp.json`, which
		 * the server resolves against the document root regardless of where
		 * WP is mounted. Falls back gracefully to ABSPATH for the common
		 * "WP at root" case and to $_SERVER['DOCUMENT_ROOT'] when the
		 * computation is inconclusive.
		 *
		 * @return string Trailing-slashed absolute path to the host doc root.
		 */
		public static function host_root_dir(): string {
			if ( ! defined( 'ABSPATH' ) ) {
				return '';
			}
			$abspath = wp_normalize_path( (string) ABSPATH );
			$abspath = rtrim( $abspath, '/' );

			$home_path = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
			$site_path = trim( (string) wp_parse_url( site_url(), PHP_URL_PATH ), '/' );

			// WP at root: home_url and site_url share the same path (often
			// empty). ABSPATH is already the host root.
			if ( $home_path === $site_path ) {
				return $abspath . '/';
			}

			// Subdirectory install: site_url has extra path segments below
			// home_url. Strip those segments from the tail of ABSPATH.
			$rel_subdir = '' === $home_path
				? $site_path
				: ltrim( (string) substr( $site_path, strlen( $home_path ) ), '/' );

			if ( '' !== $rel_subdir ) {
				$suffix = '/' . str_replace( '\\', '/', $rel_subdir );
				if ( substr( $abspath, -strlen( $suffix ) ) === $suffix ) {
					return substr( $abspath, 0, -strlen( $suffix ) ) . '/';
				}
			}

			// Computation failed (custom WP layout, symlinks, atypical
			// home/site combination). Try $_SERVER['DOCUMENT_ROOT'] as a
			// last resort and finally ABSPATH.
			if ( ! empty( $_SERVER['DOCUMENT_ROOT'] ) ) {
				$doc_root = wp_normalize_path(
					sanitize_text_field( wp_unslash( (string) $_SERVER['DOCUMENT_ROOT'] ) )
				);
				$doc_root = rtrim( $doc_root, '/' );
				if ( '' !== $doc_root && is_dir( $doc_root ) ) {
					return $doc_root . '/';
				}
			}

			return $abspath . '/';
		}

		/**
		 * Write the discovery document as a physical file at
		 * `<host_root>/.well-known/ucp.json`. This serves two roles, in order
		 * of importance:
		 *
		 * 1. nginx and LiteSpeed shared hostings serve `.well-known/` directly
		 *    from disk without invoking PHP. With the file on disk at the
		 *    *host root* (NOT ABSPATH — see host_root_dir for the subdirectory
		 *    case), those hosts return the JSON correctly even when the
		 *    request never reaches WordPress.
		 *
		 * 2. On Apache hosts where `.htaccess` routes the request through WP,
		 *    the early-init interceptor in Redsys_UCP_Manager serves the
		 *    document with the correct Content-Type. The static file is the
		 *    fallback if WP fails to load.
		 *
		 * The Content-Type returned by the server may be text/plain on some
		 * hosts (default for extensionless / unknown MIME), but every JSON
		 * client we care about parses on body content, not headers. Same
		 * pattern as mcp-content-manager-for-wordpress.
		 *
		 * @return bool True on success or when the file is already up-to-date.
		 */
		public static function ensure_well_known_file(): bool {
			$host_root = self::host_root_dir();
			if ( '' === $host_root ) {
				return false;
			}
			$dir = $host_root . '.well-known';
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
			$body = (string) wp_json_encode(
				self::build_document(),
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			);

			// The spec-canonical filename has no extension (`ucp`), but we
			// also keep the `ucp.json` alias for back-compat with anything
			// that already cached the pre-31.0.0 URL.
			$paths = array(
				$dir . '/ucp',
				$dir . '/ucp.json',
			);

			$ok = true;
			foreach ( $paths as $path ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$current = file_exists( $path ) ? (string) file_get_contents( $path ) : '';
				if ( $current === $body ) {
					continue;
				}
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				if ( false === @file_put_contents( $path, $body ) ) {
					$ok = false;
				}
			}
			return $ok;
		}

		/**
		 * Remove the static discovery files from the host root (both the
		 * canonical `ucp` and the legacy `ucp.json` alias). Called when UCP
		 * is disabled or the plugin is uninstalled, so we do not leave a
		 * stale JSON document advertising endpoints that no longer exist.
		 *
		 * @return void
		 */
		public static function remove_well_known_file(): void {
			$host_root = self::host_root_dir();
			if ( '' === $host_root ) {
				return;
			}
			foreach ( array( '.well-known/ucp', '.well-known/ucp.json' ) as $rel ) {
				$path = $host_root . $rel;
				if ( file_exists( $path ) ) {
					// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink
					@unlink( $path );
				}
			}
		}

		/**
		 * Build the UCP discovery profile.
		 *
		 * The shape mirrors the upstream `profile_schema.json` from the
		 * Universal Commerce Protocol spec (Universal-Commerce-Protocol/ucp
		 * on GitHub):
		 *
		 *   {
		 *     "ucp": {
		 *       "version": "<YYYY-MM-DD>",
		 *       "services": {
		 *         "dev.ucp.shopping": [ { transport, endpoint, spec, schema } ]
		 *       },
		 *       "capabilities": {
		 *         "dev.ucp.shopping.checkout": [ { version, spec, schema } ],
		 *         ...
		 *       },
		 *       "payment_handlers": {
		 *         "com.joseconti.redsys": [ { id, version, available_instruments, config } ]
		 *       }
		 *     },
		 *     "signing_keys": [ ... JWKs ... ]
		 *   }
		 *
		 * Departures from full conformance (deferred to a later release):
		 *   1. `signing_keys` is empty. RFC 9421 HTTP Message Signatures are
		 *      a v32.0.0 target; once we generate ES256 keys at activation
		 *      and sign responses, this array gets populated automatically.
		 *   2. The REST endpoint we expose at `services["dev.ucp.shopping"]`
		 *      points to `wp-json/redsys-ucp/v1`, which serves the existing
		 *      capability paths (checkout/v1, catalog/v1, orders/v1). The
		 *      canonical UCP REST OpenAPI uses `/checkout-sessions` etc.;
		 *      we will rename the routes in v31.x.
		 *   3. The `oauth` block at the top level is a vendor extension —
		 *      the canonical spec puts OAuth/API keys outside the profile
		 *      and uses RFC 9421 signatures as the primary auth. We keep
		 *      OAuth+DCR working for clients that need it; a follow-up will
		 *      move this to a sibling `/.well-known/oauth-authorization-server`
		 *      (RFC 8414) document.
		 *
		 * Custom merchant metadata sits under `business` (also an extension —
		 * the spec keeps the profile minimal). The `business` object is
		 * informational; spec-conformant consumers MUST NOT rely on it.
		 *
		 * @return array
		 */
		public static function build_document(): array {
			$site_url  = home_url( '/' );
			$rest_base = rest_url( 'redsys-ucp/v1' );

			$bizum_enabled = self::is_bizum_enabled();
			$instruments   = array( array( 'type' => 'card' ) );
			if ( $bizum_enabled ) {
				$instruments[] = array( 'type' => 'bizum' );
			}

			$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'EUR';
			$country  = '';
			if ( function_exists( 'WC' ) ) {
				$wc_instance = WC();
				if ( is_object( $wc_instance ) && property_exists( $wc_instance, 'countries' ) && is_object( $wc_instance->countries )
					&& method_exists( $wc_instance->countries, 'get_base_country' ) ) {
					$country = (string) $wc_instance->countries->get_base_country();
				}
			}

			$logo      = function_exists( 'get_site_icon_url' ) ? (string) get_site_icon_url( 512 ) : '';
			$languages = array( str_replace( '_', '-', get_locale() ) );
			$languages = (array) apply_filters( 'redsys_ucp_languages', $languages );

			// Shopping service bindings. REST is mandatory and lives at
			// position 0 so consumers that only know REST keep working.
			// MCP is published as a second binding when the transport
			// toggle is on; the JSON-RPC 2.0 endpoint serves the same
			// handlers as REST behind a single POST. A2A / embedded are
			// still pending phases.
			$shopping_bindings = array(
				array(
					'version'   => self::UCP_VERSION,
					'transport' => 'rest',
					'endpoint'  => $rest_base,
					'spec'      => self::UCP_SHOPPING_SPEC,
					'schema'    => self::UCP_SHOPPING_REST_SCHEMA,
				),
			);
			if ( Redsys_UCP_Installer::is_mcp_transport_enabled() ) {
				$shopping_bindings[] = array(
					'version'   => self::UCP_VERSION,
					'transport' => 'mcp',
					'endpoint'  => rest_url( 'redsys-ucp/mcp/v1' ),
					'spec'      => self::UCP_SHOPPING_MCP_SPEC,
					'schema'    => self::UCP_SHOPPING_MCP_SCHEMA,
				);
			}
			if ( Redsys_UCP_Installer::is_embedded_transport_enabled() ) {
				// Embedded Protocol is a postMessage binding — there is no
				// REST/JSON-RPC endpoint to call. The `endpoint` URL points
				// at the iframe page the merchant frontend serves; the
				// plugin does NOT ship that page. Platforms detect support
				// via the binding's mere presence in this list. The URL
				// pattern below is a sensible default (`/pay/ucp/embedded`
				// under the same handoff prefix used for HPP redirects);
				// merchants can override it with the `redsys_ucp_embedded_endpoint`
				// filter when their frontend mounts the iframe elsewhere.
				$default_embedded_endpoint = trailingslashit( $site_url ) . 'pay/ucp/embedded';
				$embedded_endpoint         = (string) apply_filters(
					'redsys_ucp_embedded_endpoint',
					$default_embedded_endpoint
				);
				$shopping_bindings[]       = array(
					'version'   => self::UCP_VERSION,
					'transport' => 'embedded',
					'endpoint'  => '' === $embedded_endpoint ? $default_embedded_endpoint : $embedded_endpoint,
					'spec'      => self::UCP_SHOPPING_EMBEDDED_SPEC,
					'schema'    => self::UCP_SHOPPING_EMBEDDED_SCHEMA,
				);
			}
			$services = array(
				'dev.ucp.shopping' => $shopping_bindings,
			);

			// Capabilities use the canonical reverse-domain names. Only the
			// ones the merchant has enabled are advertised so the negotiation
			// intersection on the platform side is honest.
			$capabilities = array();
			if ( 'yes' === get_option( Redsys_UCP_Installer::CAP_CHECKOUT_OPTION, 'yes' ) ) {
				$capabilities['dev.ucp.shopping.checkout'] = array(
					array(
						'version' => self::UCP_VERSION,
						'spec'    => 'https://ucp.dev/' . self::UCP_VERSION . '/specification/checkout',
						'schema'  => 'https://ucp.dev/' . self::UCP_VERSION . '/schemas/shopping/checkout.json',
					),
				);
			}
			if ( 'yes' === get_option( Redsys_UCP_Installer::CAP_CATALOG_OPTION, 'yes' ) ) {
				$capabilities['dev.ucp.shopping.catalog.search'] = array(
					array(
						'version' => self::UCP_VERSION,
						'spec'    => 'https://ucp.dev/' . self::UCP_VERSION . '/specification/catalog/search',
						'schema'  => 'https://ucp.dev/' . self::UCP_VERSION . '/schemas/shopping/catalog_search.json',
					),
				);
				$capabilities['dev.ucp.shopping.catalog.lookup'] = array(
					array(
						'version' => self::UCP_VERSION,
						'spec'    => 'https://ucp.dev/' . self::UCP_VERSION . '/specification/catalog/lookup',
						'schema'  => 'https://ucp.dev/' . self::UCP_VERSION . '/schemas/shopping/catalog_lookup.json',
					),
				);
			}
			if ( 'yes' === get_option( Redsys_UCP_Installer::CAP_ORDERS_OPTION, 'yes' ) ) {
				$capabilities['dev.ucp.shopping.order'] = array(
					array(
						'version' => self::UCP_VERSION,
						'spec'    => 'https://ucp.dev/' . self::UCP_VERSION . '/specification/order',
						'schema'  => 'https://ucp.dev/' . self::UCP_VERSION . '/schemas/shopping/order.json',
					),
				);
			}
			if ( 'yes' === get_option( Redsys_UCP_Installer::CAP_CART_OPTION, 'yes' ) ) {
				$capabilities['dev.ucp.shopping.cart'] = array(
					array(
						'version' => self::UCP_VERSION,
						'spec'    => 'https://ucp.dev/' . self::UCP_VERSION . '/specification/cart',
						'schema'  => 'https://ucp.dev/' . self::UCP_VERSION . '/schemas/shopping/cart.json',
					),
				);
			}

			// Identity linking declaration (Phase 6). The capability lives
			// under `dev.ucp.common.*` because it is shared across services,
			// not under `dev.ucp.shopping.*`. `config.scopes` enumerates
			// the user-authenticated scopes the merchant offers via the
			// existing OAuth 2.0 + RFC 8414 flow — the spec defines
			// identity linking as that flow plus this declaration, NOT a
			// separate REST surface. Default toggle is ON so a UCP-enabled
			// merchant claims spec conformance for the auth they already
			// serve.
			if ( class_exists( 'Redsys_UCP_Capability_Identity' )
				&& Redsys_UCP_Installer::is_identity_capability_enabled() ) {
				$capabilities[ Redsys_UCP_Capability_Identity::CAPABILITY_NAME ] = array(
					Redsys_UCP_Capability_Identity::descriptor( self::UCP_VERSION ),
				);
			}

			// Extensions (Phase 4). Each one carries an `extends` field so
			// the intersection algorithm prunes orphans correctly when the
			// platform turned the parent capability off.
			$has_checkout = isset( $capabilities['dev.ucp.shopping.checkout'] );
			$has_cart     = isset( $capabilities['dev.ucp.shopping.cart'] );
			if ( ( $has_checkout || $has_cart )
				&& class_exists( 'Redsys_UCP_Extension_Discount' )
				&& 'yes' === get_option( Redsys_UCP_Installer::EXT_DISCOUNT_OPTION, 'yes' ) ) {
				$capabilities[ Redsys_UCP_Extension_Discount::EXTENSION_NAME ] = array(
					Redsys_UCP_Extension_Discount::descriptor(),
				);
			}
			if ( $has_checkout
				&& class_exists( 'Redsys_UCP_Extension_Fulfillment' )
				&& 'yes' === get_option( Redsys_UCP_Installer::EXT_FULFILLMENT_OPTION, 'yes' ) ) {
				$capabilities[ Redsys_UCP_Extension_Fulfillment::EXTENSION_NAME ] = array(
					Redsys_UCP_Extension_Fulfillment::descriptor(),
				);
			}
			if ( $has_checkout
				&& class_exists( 'Redsys_UCP_Extension_Buyer_Consent' )
				&& 'yes' === get_option( Redsys_UCP_Installer::EXT_BUYER_CONSENT_OPTION, 'no' ) ) {
				$capabilities[ Redsys_UCP_Extension_Buyer_Consent::EXTENSION_NAME ] = array(
					Redsys_UCP_Extension_Buyer_Consent::descriptor(),
				);
			}
			if ( $has_checkout
				&& class_exists( 'Redsys_UCP_Extension_AP2_Mandate' )
				&& 'yes' === get_option( Redsys_UCP_Installer::EXT_AP2_MANDATE_OPTION, 'no' ) ) {
				$capabilities[ Redsys_UCP_Extension_AP2_Mandate::EXTENSION_NAME ] = array(
					Redsys_UCP_Extension_AP2_Mandate::descriptor(),
				);
			}

			// Payment handler. Vendor namespace `com.joseconti.redsys` because
			// the spec reserves `dev.ucp.*` to capabilities sanctioned by the
			// UCP governing body — Redsys is a real PSP exposed by this
			// plugin author, so it lives under the author's reverse-domain.
			$payment_handlers = array(
				'com.joseconti.redsys' => array(
					array(
						'id'                    => 'redsys',
						'version'               => self::UCP_VERSION,
						'spec'                  => 'https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/',
						'available_instruments' => $instruments,
						'config'                => array(
							'redirect_required_until_delegated_api_available' => true,
							'redirect_url_template' => trailingslashit( $site_url ) . 'pay/ucp/{session_id}?ts={ts}&sig={sig}',
						),
					),
				),
			);

			// OAuth metadata served at the namespaced well-known
			// `/redsys-ucp/.well-known/oauth-authorization-server`
			// (RFC 8414 §3.1 path-aware issuer). The pointer below tells
			// consumers where to look — the canonical UCP profile no
			// longer carries the endpoint list inline. Vendor extension;
			// spec-conformant clients MUST treat it as non-authoritative.
			$oauth_metadata_url = class_exists( 'Redsys_UCP_OAuth_Metadata' )
				? Redsys_UCP_OAuth_Metadata::well_known_url()
				: untrailingslashit( home_url( '/' ) ) . '/redsys-ucp/.well-known/oauth-authorization-server';

			$signing_keys = class_exists( 'Redsys_UCP_Signing_Keys' )
				? Redsys_UCP_Signing_Keys::get_public_jwks_array()
				: array();

			$doc = array(
				'ucp'                => array(
					'version'          => self::UCP_VERSION,
					'services'         => $services,
					'capabilities'     => $capabilities,
					'payment_handlers' => $payment_handlers,
				),
				'signing_keys'       => $signing_keys,
				// Vendor extensions (allowed by `additionalProperties: true`
				// on the base profile schema). Consumers building against
				// the canonical spec MUST treat these as non-authoritative.
				'business'           => array(
					'id'            => sanitize_title( get_bloginfo( 'name' ) ),
					'name'          => get_bloginfo( 'name' ),
					'url'           => $site_url,
					'logo_url'      => $logo,
					'support_email' => (string) get_option( 'admin_email', '' ),
					'country'       => $country,
					'currency'      => $currency,
					'languages'     => array_values( array_unique( array_filter( $languages ) ) ),
				),
				'oauth_metadata_url' => $oauth_metadata_url,
				'conformance'        => array(
					'level' => 'partial',
					'notes' => 'Profile shape follows ucp.dev/2026-04-08. RFC 9421 message signatures, OAuth metadata (RFC 8414), RFC 9728 protected resource metadata, RFC 9207 iss parameter on authorization responses, the dev.ucp.common.identity_linking capability with config.scopes, canonical /checkout-sessions and /cart-sessions REST paths, the discount/fulfillment/buyer_consent/ap2_mandate extensions, the MCP transport binding, and the Embedded Protocol transport binding are served. AP2 ships ap2.merchant_authorization (JWS Detached Content per RFC 7515 Appendix F) on every successful complete; full SD-JWT+kb selective-disclosure verification of inbound checkout_mandate is reduced to issuer-signed JWT verification for v1. The Embedded Protocol binding is declarative: the merchant frontend MUST implement the ec.ready handshake on the URL referenced by services["dev.ucp.shopping"][transport=embedded][endpoint] — the plugin does not serve the iframe page itself. See changelog v31.0.0 for the residual gap list.',
				),
			);

			return apply_filters( 'redsys_ucp_well_known_document', $doc );
		}

		/**
		 * POST /redsys-ucp/v1/negotiate.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response
		 */
		public function negotiate( WP_REST_Request $request ) {
			$payload  = $request->get_json_params();
			$supports = is_array( $payload ) && isset( $payload['supports'] ) && is_array( $payload['supports'] ) ? $payload['supports'] : array();

			$doc = self::build_document();

			$selected    = array();
			$unsupported = array();
			foreach ( $supports as $cap => $versions ) {
				if ( ! is_array( $versions ) ) {
					continue;
				}
				if ( isset( $doc['capabilities'][ $cap ]['version'] ) && in_array( $doc['capabilities'][ $cap ]['version'], $versions, true ) ) {
					$selected[ $cap ] = $doc['capabilities'][ $cap ]['version'];
				} else {
					$unsupported[] = $cap;
				}
			}

			return new WP_REST_Response(
				array(
					'selected'                => $selected,
					'unsupported_by_merchant' => $unsupported,
					'expires_in'              => 3600,
				),
				200
			);
		}

		/**
		 * Whether Bizum is configured as a payment gateway.
		 *
		 * @return bool
		 */
		private static function is_bizum_enabled(): bool {
			if ( ! function_exists( 'WC' ) ) {
				return false;
			}
			$wc = WC();
			if ( ! is_object( $wc ) || ! method_exists( $wc, 'payment_gateways' ) ) {
				return false;
			}
			$pg = $wc->payment_gateways();
			if ( ! is_object( $pg ) || ! method_exists( $pg, 'payment_gateways' ) ) {
				return false;
			}
			$gateways = (array) $pg->payment_gateways();
			$gateway  = isset( $gateways['bizumredsys'] ) ? $gateways['bizumredsys'] : null;
			return is_object( $gateway ) && isset( $gateway->enabled ) && 'yes' === $gateway->enabled;
		}
	}

endif;
