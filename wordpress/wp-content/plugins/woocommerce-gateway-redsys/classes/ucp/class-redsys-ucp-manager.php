<?php
/**
 * UCP Manager: boots routes, rewrite for /pay/ucp/, and discovery.
 *
 * Equivalent to Redsys_ACP_Manager but for the UCP namespace. Honors the
 * `redsys_ucp_enabled` toggle so a merchant can run only ACP, only UCP, or
 * both.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Manager' ) ) :

	/**
	 * Class Redsys_UCP_Manager
	 */
	final class Redsys_UCP_Manager {

		const HANDOFF_TTL = 600;

		/**
		 * Initialize the UCP runtime.
		 *
		 * @return void
		 */
		public static function init(): void {
			if ( ! class_exists( 'Redsys_UCP_Installer' ) || ! Redsys_UCP_Installer::is_ucp_enabled() ) {
				return;
			}

			add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );

			// Early intercept of /.well-known/ucp.json BEFORE WordPress routing
			// kicks in. Mirrors the strategy used by mcp-content-manager-for-wordpress
			// for the OAuth metadata endpoints: when the request reaches PHP at
			// all, this serves the JSON directly without depending on the rewrite
			// rules being flushed. Static file in ABSPATH/.well-known/ucp.json
			// covers the case where the host (LiteSpeed/nginx) never lets the
			// request hit PHP.
			add_action( 'init', array( __CLASS__, 'maybe_serve_well_known_early' ), 1 );

			add_action( 'init', array( __CLASS__, 'add_rewrite' ) );
			add_action( 'init', array( __CLASS__, 'add_well_known_route' ) );
			add_action( 'template_redirect', array( __CLASS__, 'maybe_render_well_known' ) );
			add_action( 'template_redirect', array( __CLASS__, 'maybe_render_autopost' ) );

			if ( class_exists( 'Redsys_UCP_Cron' ) ) {
				Redsys_UCP_Cron::init();
			}
			if ( class_exists( 'Redsys_UCP_Order_Sync' ) ) {
				Redsys_UCP_Order_Sync::init();
			}
			if ( class_exists( 'Redsys_UCP_Webhook_Dispatcher' ) ) {
				Redsys_UCP_Webhook_Dispatcher::init();
			}
		}

		/**
		 * Register the REST routes for OAuth, capabilities and discovery.
		 *
		 * @return void
		 */
		public static function register_rest_routes(): void {
			if ( class_exists( 'Redsys_UCP_OAuth_REST' ) ) {
				( new Redsys_UCP_OAuth_REST() )->register_routes();
			}
			if ( class_exists( 'Redsys_UCP_Discovery' ) ) {
				( new Redsys_UCP_Discovery() )->register_routes();
			}
			if ( class_exists( 'Redsys_UCP_Capability_Checkout' ) ) {
				( new Redsys_UCP_Capability_Checkout() )->register_routes();
			}
			if ( class_exists( 'Redsys_UCP_Capability_Cart' ) ) {
				( new Redsys_UCP_Capability_Cart() )->register_routes();
			}
			if ( class_exists( 'Redsys_UCP_Capability_Catalog' ) ) {
				( new Redsys_UCP_Capability_Catalog() )->register_routes();
			}
			if ( class_exists( 'Redsys_UCP_Capability_Orders' ) ) {
				( new Redsys_UCP_Capability_Orders() )->register_routes();
			}
			if ( class_exists( 'Redsys_UCP_MCP_Server' ) && Redsys_UCP_Installer::is_mcp_transport_enabled() ) {
				( new Redsys_UCP_MCP_Server() )->register_routes();
			}
			if ( class_exists( 'Redsys_UCP_Capability_Identity' ) && Redsys_UCP_Installer::is_identity_capability_enabled() ) {
				// Idempotent: only registers the rest_post_dispatch filter
				// that emits `WWW-Authenticate` and the UCP `messages[]`
				// envelope on OAuth-protected error responses.
				( new Redsys_UCP_Capability_Identity() )->register_routes();
			}
			if ( class_exists( 'Redsys_UCP_Webhook_REST' ) ) {
				( new Redsys_UCP_Webhook_REST() )->register_routes();
			}
		}

		/**
		 * Register rewrite for /pay/ucp/{session_id}.
		 *
		 * @return void
		 */
		public static function add_rewrite(): void {
			add_rewrite_rule( '^pay/ucp/([^/]+)/?', 'index.php?ucp_chk=$matches[1]', 'top' );
			add_rewrite_tag( '%ucp_chk%', '([^&]+)' );
		}

		/**
		 * Register rewrites for the UCP discovery profile.
		 *
		 * Spec-canonical path is `/.well-known/ucp` (no extension). The
		 * pre-31.0.0 plugin used `/.well-known/ucp.json`, so we keep that as
		 * an alias for back-compat with anything that already cached it.
		 *
		 * @return void
		 */
		public static function add_well_known_route(): void {
			add_rewrite_rule( '^\.well-known/ucp$', 'index.php?redsys_ucp_well_known=1', 'top' );
			add_rewrite_rule( '^\.well-known/ucp\.json$', 'index.php?redsys_ucp_well_known=1', 'top' );
			add_rewrite_tag( '%redsys_ucp_well_known%', '([^&]+)' );
			// Namespaced under /redsys-ucp/.well-known/ to coexist with
			// other WordPress plugins that legitimately serve the host-root
			// `/.well-known/oauth-authorization-server` path (e.g. MCP
			// servers). RFC 8414 §3.1 permits multiple AS on the same host
			// when each issuer carries a distinct path component.
			add_rewrite_rule( '^redsys-ucp/\.well-known/oauth-authorization-server$', 'index.php?redsys_ucp_oauth_metadata=1', 'top' );
			add_rewrite_tag( '%redsys_ucp_oauth_metadata%', '([^&]+)' );
			// RFC 9728 protected resource metadata. Identity-linking
			// (`dev.ucp.common.identity_linking`) SHOULDs platforms
			// follow the `WWW-Authenticate: Bearer ... resource_metadata="..."`
			// pointer to discover the AS protecting a resource, so we
			// publish it next to the AS metadata under the same namespaced
			// `.well-known/` directory.
			add_rewrite_rule( '^redsys-ucp/\.well-known/oauth-protected-resource$', 'index.php?redsys_ucp_protected_resource=1', 'top' );
			add_rewrite_tag( '%redsys_ucp_protected_resource%', '([^&]+)' );
		}

		/**
		 * Early intercept of `/.well-known/ucp` (canonical) and the legacy
		 * `/.well-known/ucp.json` alias, on `init` priority 1, before WP
		 * routing kicks in. If the incoming REQUEST_URI matches either path,
		 * serve the JSON directly via `wp_send_json` and exit. This sidesteps
		 * rewrite-rule flushing and `template_redirect` ordering.
		 *
		 * Hosts that never forward `.well-known/` to PHP (LiteSpeed default,
		 * nginx, Plesk for ACME) hit the static file instead — see
		 * `Redsys_UCP_Discovery::ensure_well_known_file()`.
		 *
		 * @return void
		 */
		public static function maybe_serve_well_known_early(): void {
			if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
				return;
			}
			$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			$request_uri = strtok( $request_uri, '?' );

			$home_path = (string) wp_parse_url( home_url(), PHP_URL_PATH );
			$relative  = '' !== $home_path && 0 === strpos( $request_uri, $home_path )
				? substr( $request_uri, strlen( $home_path ) )
				: $request_uri;
			$relative  = '/' . ltrim( (string) $relative, '/' );

			if ( '/redsys-ucp/.well-known/oauth-authorization-server' === $relative ) {
				if ( ! class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) {
					return;
				}
				nocache_headers();
				wp_send_json( Redsys_UCP_OAuth_Metadata::build_metadata() );
			}

			if ( '/redsys-ucp/.well-known/oauth-protected-resource' === $relative ) {
				if ( ! class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) {
					return;
				}
				nocache_headers();
				wp_send_json( Redsys_UCP_OAuth_Metadata::build_protected_resource_metadata() );
			}

			if ( '/.well-known/ucp' !== $relative && '/.well-known/ucp.json' !== $relative ) {
				return;
			}
			if ( ! class_exists( 'Redsys_UCP_Discovery' ) ) {
				return;
			}

			nocache_headers();
			wp_send_json( Redsys_UCP_Discovery::build_document() );
		}

		/**
		 * Render /.well-known/ucp.json.
		 *
		 * @return void
		 */
		public static function maybe_render_well_known(): void {
			if ( get_query_var( 'redsys_ucp_oauth_metadata' ) ) {
				if ( ! class_exists( 'Redsys_UCP_Installer' ) || ! Redsys_UCP_Installer::is_ucp_enabled() ) {
					status_header( 404 );
					nocache_headers();
					exit;
				}
				if ( ! class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) {
					status_header( 404 );
					nocache_headers();
					exit;
				}
				nocache_headers();
				status_header( 200 );
				header( 'Content-Type: application/json; charset=utf-8' );
				echo wp_json_encode(
					Redsys_UCP_OAuth_Metadata::build_metadata(),
					JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
				);
				exit;
			}
			if ( get_query_var( 'redsys_ucp_protected_resource' ) ) {
				if ( ! class_exists( 'Redsys_UCP_Installer' ) || ! Redsys_UCP_Installer::is_ucp_enabled() ) {
					status_header( 404 );
					nocache_headers();
					exit;
				}
				if ( ! class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) {
					status_header( 404 );
					nocache_headers();
					exit;
				}
				nocache_headers();
				status_header( 200 );
				header( 'Content-Type: application/json; charset=utf-8' );
				echo wp_json_encode(
					Redsys_UCP_OAuth_Metadata::build_protected_resource_metadata(),
					JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
				);
				exit;
			}
			if ( ! get_query_var( 'redsys_ucp_well_known' ) ) {
				return;
			}
			if ( ! class_exists( 'Redsys_UCP_Installer' ) || ! Redsys_UCP_Installer::is_ucp_enabled() ) {
				status_header( 404 );
				nocache_headers();
				exit;
			}
			nocache_headers();
			status_header( 200 );
			header( 'Content-Type: application/json; charset=utf-8' );
			echo wp_json_encode(
				Redsys_UCP_Discovery::build_document(),
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			);
			exit;
		}

		/**
		 * Render the auto-posting form when /pay/ucp/{session_id} is hit.
		 *
		 * @return void
		 */
		public static function maybe_render_autopost(): void {
			$chk = get_query_var( 'ucp_chk' );
			if ( empty( $chk ) ) {
				return;
			}

			self::verify_handoff_signature( (string) $chk );

			$order_id = Redsys_UCP_Session_Store::order_id_for_session( (string) $chk );
			if ( ! $order_id ) {
				wp_die( esc_html__( 'Invalid session.', 'woocommerce-redsys' ) );
			}

			$data = Redsys_Commerce_HPP_Renderer::build_hpp_params( $order_id, '_ucp_payment_method' );
			Redsys_Commerce_HPP_Renderer::render_autopost_form( $data['endpoint'], $data['fields'] );
			exit;
		}

		/**
		 * Verify the HMAC signature on /pay/ucp/{session_id}.
		 *
		 * @param string $session_id Session id.
		 * @return void
		 */
		private static function verify_handoff_signature( string $session_id ): void {
			if ( apply_filters( 'redsys_ucp_skip_handoff_signature_check', false, $session_id ) ) {
				return;
			}

			$secret = (string) get_option( Redsys_UCP_Installer::HANDOFF_SECRET_OPTION, '' );

			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- handoff URL carries its own HMAC.
			$ts_raw  = isset( $_GET['ts'] ) ? sanitize_text_field( wp_unslash( $_GET['ts'] ) ) : '';
			$sig_raw = isset( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';
			// phpcs:enable WordPress.Security.NonceVerification.Recommended

			$ttl = (int) apply_filters( 'redsys_ucp_handoff_ttl', self::HANDOFF_TTL );
			$ok  = Redsys_Commerce_HPP_Renderer::verify_handoff_signature( $session_id, $ts_raw, $sig_raw, $secret, $ttl );

			if ( ! $ok ) {
				status_header( 410 );
				wp_die( esc_html__( 'Expired link.', 'woocommerce-redsys' ), '', array( 'response' => 410 ) );
			}
		}
	}

endif;
