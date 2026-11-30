<?php
/**
 * Installer / upgrader for UCP storage.
 *
 * Handles:
 * - Creation of the {prefix}redsys_ucp_sessions table.
 * - Creation of the {prefix}redsys_ucp_oauth_clients table.
 * - Creation of the {prefix}redsys_ucp_oauth_codes table.
 * - Creation of the {prefix}redsys_ucp_oauth_tokens table.
 * - Creation of the {prefix}redsys_ucp_webhooks table.
 * - Creation of the {prefix}redsys_ucp_webhook_queue table.
 * - Generation of the HMAC handoff secret used to sign /pay/ucp/ links.
 * - Tracking of the UCP database version for future migrations.
 *
 * Each per-table installer is exposed publicly and is idempotent (dbDelta
 * tolerates re-runs). Stores call their corresponding installer on demand
 * when ensure_table() detects the table is missing.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Installer' ) ) :

	/**
	 * Class Redsys_UCP_Installer
	 */
	final class Redsys_UCP_Installer {

		const DB_VERSION_OPTION         = 'redsys_ucp_db_version';
		const HANDOFF_SECRET_OPTION     = 'redsys_ucp_handoff_secret';
		const ENABLED_OPTION            = 'redsys_ucp_enabled';
		const ALLOW_REFUNDS_OPTION      = 'redsys_ucp_allow_refunds_via_api';
		const CAP_CHECKOUT_OPTION       = 'redsys_ucp_cap_checkout';
		const CAP_CATALOG_OPTION        = 'redsys_ucp_cap_catalog';
		const CAP_ORDERS_OPTION         = 'redsys_ucp_cap_orders';
		const CAP_CART_OPTION           = 'redsys_ucp_cap_cart';
		const CAP_IDENTITY_OPTION       = 'redsys_ucp_cap_identity';
		const EXT_DISCOUNT_OPTION       = 'redsys_ucp_ext_discount';
		const EXT_FULFILLMENT_OPTION    = 'redsys_ucp_ext_fulfillment';
		const EXT_BUYER_CONSENT_OPTION  = 'redsys_ucp_ext_buyer_consent';
		const EXT_AP2_MANDATE_OPTION    = 'redsys_ucp_ext_ap2_mandate';
		const MCP_TRANSPORT_OPTION      = 'redsys_ucp_transport_mcp';
		const EMBEDDED_TRANSPORT_OPTION = 'redsys_ucp_transport_embedded';
		const DCR_ENABLED_OPTION        = 'redsys_ucp_dcr_enabled';

		const CURRENT_DB_VERSION = '3';

		/**
		 * Activation callback. Invoked alongside the ACP installer.
		 *
		 * @return void
		 */
		public static function activate(): void {
			self::install_schema();
			self::ensure_handoff_secret();
			self::ensure_default_options();
			self::register_rewrites_for_flush();
			if ( class_exists( 'Redsys_UCP_Signing_Keys' ) && Redsys_UCP_Signing_Keys::is_supported() ) {
				Redsys_UCP_Signing_Keys::ensure_keypair();
			}
			if ( self::is_ucp_enabled() && class_exists( 'Redsys_UCP_Discovery' ) ) {
				Redsys_UCP_Discovery::ensure_well_known_file();
			}
			if ( self::is_ucp_enabled() && class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) {
				Redsys_UCP_OAuth_Metadata::ensure_well_known_file();
			}
		}

		/**
		 * Deactivation callback. Mirrors the ACP cleanup pattern.
		 *
		 * @return void
		 */
		public static function deactivate(): void {
			wp_clear_scheduled_hook( 'redsys_ucp_cleanup_expired' );
			wp_clear_scheduled_hook( 'redsys_ucp_process_webhooks' );

			if ( function_exists( 'as_unschedule_all_actions' ) ) {
				as_unschedule_all_actions( 'redsys_ucp_process_webhooks', array(), 'redsys-ucp' );
				as_unschedule_all_actions( 'redsys_ucp_cleanup_expired', array(), 'redsys-ucp' );
			}

			if ( class_exists( 'Redsys_UCP_Discovery' ) ) {
				Redsys_UCP_Discovery::remove_well_known_file();
			}
			if ( class_exists( 'Redsys_UCP_OAuth_Metadata' ) ) {
				Redsys_UCP_OAuth_Metadata::remove_well_known_file();
			}
		}

		/**
		 * Run pending upgrades. Safe to call on every plugins_loaded.
		 *
		 * @return void
		 */
		public static function maybe_upgrade(): void {
			$installed = (string) get_option( self::DB_VERSION_OPTION, '' );
			if ( self::CURRENT_DB_VERSION === $installed ) {
				return;
			}
			self::install_schema();
			self::ensure_handoff_secret();
			self::ensure_default_options();
		}

		/**
		 * Install / upgrade every UCP table.
		 *
		 * @return void
		 */
		public static function install_schema(): void {
			self::install_sessions_schema();
			self::install_oauth_clients_schema();
			self::install_oauth_codes_schema();
			self::install_oauth_tokens_schema();
			self::install_webhooks_schema();
			self::install_webhook_queue_schema();
			self::install_carts_schema();

			update_option( self::DB_VERSION_OPTION, self::CURRENT_DB_VERSION, false );
		}

		/**
		 * Create or update the redsys_ucp_sessions table.
		 *
		 * @return void
		 */
		public static function install_sessions_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::sessions_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				session_id VARCHAR(64) NOT NULL,
				order_id BIGINT(20) UNSIGNED NOT NULL,
				status VARCHAR(32) NOT NULL DEFAULT 'incomplete',
				client_id VARCHAR(64) DEFAULT NULL,
				user_id BIGINT(20) UNSIGNED DEFAULT NULL,
				expires_at DATETIME NOT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (session_id),
				KEY idx_order_id (order_id),
				KEY idx_client (client_id),
				KEY idx_expires (expires_at, status)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_ucp_oauth_clients table.
		 *
		 * @return void
		 */
		public static function install_oauth_clients_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::oauth_clients_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				client_id VARCHAR(64) NOT NULL,
				client_secret_hash VARCHAR(255) NOT NULL,
				name VARCHAR(255) NOT NULL,
				redirect_uris TEXT NOT NULL,
				allowed_scopes TEXT NOT NULL,
				grant_types VARCHAR(255) NOT NULL DEFAULT 'authorization_code,refresh_token',
				is_public TINYINT(1) NOT NULL DEFAULT 0,
				enabled TINYINT(1) NOT NULL DEFAULT 1,
				client_type VARCHAR(20) NOT NULL DEFAULT 'ucp',
				last_used_at DATETIME DEFAULT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (client_id),
				KEY idx_client_type (client_type)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_ucp_oauth_codes table.
		 *
		 * @return void
		 */
		public static function install_oauth_codes_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::oauth_codes_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				code VARCHAR(128) NOT NULL,
				client_id VARCHAR(64) NOT NULL,
				user_id BIGINT(20) UNSIGNED NOT NULL,
				redirect_uri VARCHAR(2048) NOT NULL,
				scopes TEXT NOT NULL,
				code_challenge VARCHAR(128) DEFAULT NULL,
				code_challenge_method VARCHAR(16) DEFAULT NULL,
				expires_at DATETIME NOT NULL,
				used TINYINT(1) NOT NULL DEFAULT 0,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (code),
				KEY idx_client (client_id),
				KEY idx_expires (expires_at)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_ucp_oauth_tokens table.
		 *
		 * @return void
		 */
		public static function install_oauth_tokens_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::oauth_tokens_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				token_hash VARCHAR(64) NOT NULL,
				token_type VARCHAR(16) NOT NULL,
				client_id VARCHAR(64) NOT NULL,
				user_id BIGINT(20) UNSIGNED NOT NULL,
				scopes TEXT NOT NULL,
				expires_at DATETIME NOT NULL,
				revoked TINYINT(1) NOT NULL DEFAULT 0,
				parent_token_hash VARCHAR(64) DEFAULT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (token_hash),
				KEY idx_client (client_id),
				KEY idx_user (user_id),
				KEY idx_expires (expires_at, revoked)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_ucp_webhooks table.
		 *
		 * @return void
		 */
		public static function install_webhooks_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::webhooks_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				client_id VARCHAR(64) NOT NULL,
				url VARCHAR(2048) NOT NULL,
				secret VARCHAR(128) NOT NULL,
				events TEXT NOT NULL,
				enabled TINYINT(1) NOT NULL DEFAULT 1,
				description VARCHAR(255) DEFAULT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_client (client_id, enabled)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_ucp_webhook_queue table.
		 *
		 * @return void
		 */
		public static function install_webhook_queue_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::webhook_queue_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				webhook_id BIGINT(20) UNSIGNED NOT NULL,
				event_type VARCHAR(64) NOT NULL,
				event_id VARCHAR(64) NOT NULL,
				payload LONGTEXT NOT NULL,
				attempt_count INT UNSIGNED NOT NULL DEFAULT 0,
				next_attempt_at DATETIME NOT NULL,
				last_error TEXT DEFAULT NULL,
				last_response_code INT UNSIGNED DEFAULT NULL,
				status VARCHAR(16) NOT NULL DEFAULT 'pending',
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_status_next (status, next_attempt_at),
				KEY idx_webhook (webhook_id)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Create or update the redsys_ucp_carts table.
		 *
		 * Cart sessions are mutable in-flight carts (Phase 4 cart capability).
		 * They store line items, totals, optional discount codes / applied
		 * discounts, fulfillment options, selected shipping option and the
		 * GDPR consent block. They become a UCP checkout session when the
		 * platform calls `POST /checkout-sessions` with a `cart_id`.
		 *
		 * @return void
		 */
		public static function install_carts_schema(): void {
			global $wpdb;

			if ( ! self::load_dbdelta() ) {
				return;
			}

			$table           = self::carts_table();
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table} (
				cart_id VARCHAR(64) NOT NULL,
				customer_email VARCHAR(255) DEFAULT NULL,
				line_items LONGTEXT NOT NULL,
				totals LONGTEXT NOT NULL,
				discount_codes TEXT DEFAULT NULL,
				applied_discounts TEXT DEFAULT NULL,
				fulfillment_options TEXT DEFAULT NULL,
				selected_fulfillment_option_id VARCHAR(128) DEFAULT NULL,
				buyer_consents TEXT DEFAULT NULL,
				promoted_session_id VARCHAR(64) DEFAULT NULL,
				expires_at DATETIME NOT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (cart_id),
				KEY idx_customer (customer_email),
				KEY idx_expires (expires_at)
			) {$charset_collate};";

			dbDelta( $sql );
		}

		/**
		 * Lazy-load wp-admin/includes/upgrade.php so dbDelta is available.
		 *
		 * @return bool
		 */
		private static function load_dbdelta(): bool {
			if ( function_exists( 'dbDelta' ) ) {
				return true;
			}
			$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
			if ( ! file_exists( $upgrade ) ) {
				return false;
			}
			require_once $upgrade;
			return function_exists( 'dbDelta' );
		}

		/**
		 * Make sure the handoff HMAC secret exists.
		 *
		 * @return void
		 */
		private static function ensure_handoff_secret(): void {
			$existing = (string) get_option( self::HANDOFF_SECRET_OPTION, '' );
			if ( '' !== $existing && strlen( $existing ) >= 32 ) {
				return;
			}
			$secret = wp_generate_password( 64, true, true );
			update_option( self::HANDOFF_SECRET_OPTION, $secret, false );
		}

		/**
		 * Ensure default options exist.
		 *
		 * UCP arrancs apagado por defecto en sitios con ACP previo (decision
		 * documentada en UCP-CONTINUE-PROMPT.md).
		 *
		 * @return void
		 */
		private static function ensure_default_options(): void {
			if ( false === get_option( self::ENABLED_OPTION, false ) ) {
				update_option( self::ENABLED_OPTION, 'no', true );
			}
			if ( false === get_option( self::ALLOW_REFUNDS_OPTION, false ) ) {
				update_option( self::ALLOW_REFUNDS_OPTION, 'no', true );
			}
			if ( false === get_option( self::CAP_CHECKOUT_OPTION, false ) ) {
				update_option( self::CAP_CHECKOUT_OPTION, 'yes', true );
			}
			if ( false === get_option( self::CAP_CATALOG_OPTION, false ) ) {
				update_option( self::CAP_CATALOG_OPTION, 'yes', true );
			}
			if ( false === get_option( self::CAP_ORDERS_OPTION, false ) ) {
				update_option( self::CAP_ORDERS_OPTION, 'yes', true );
			}
			if ( false === get_option( self::CAP_IDENTITY_OPTION, false ) ) {
				// Identity linking IS the existing OAuth 2.0 + RFC 8414
				// flow; turning this on just publishes the
				// `dev.ucp.common.identity_linking` declaration in the
				// discovery profile (and emits RFC 6750 `WWW-Authenticate`
				// challenges on 401/403). Default ON so a merchant who
				// flipped UCP itself ON does not have to also remember to
				// flip a sub-toggle to claim spec conformance for the
				// auth flow they already serve.
				update_option( self::CAP_IDENTITY_OPTION, 'yes', true );
			}
			if ( false === get_option( self::CAP_CART_OPTION, false ) ) {
				update_option( self::CAP_CART_OPTION, 'yes', true );
			}
			if ( false === get_option( self::EXT_DISCOUNT_OPTION, false ) ) {
				update_option( self::EXT_DISCOUNT_OPTION, 'yes', true );
			}
			if ( false === get_option( self::EXT_FULFILLMENT_OPTION, false ) ) {
				update_option( self::EXT_FULFILLMENT_OPTION, 'yes', true );
			}
			if ( false === get_option( self::EXT_BUYER_CONSENT_OPTION, false ) ) {
				// Buyer-consent is opt-in: the merchant has to declare which
				// consents (terms, marketing, age verification, etc.) they
				// require before this is anything other than a no-op.
				update_option( self::EXT_BUYER_CONSENT_OPTION, 'no', true );
			}
			if ( false === get_option( self::EXT_AP2_MANDATE_OPTION, false ) ) {
				// AP2 mandate is opt-in: turning it ON makes
				// `ap2.checkout_mandate` MANDATORY on every checkout
				// `complete` request, which not every agent fleet has
				// deployed yet. The merchant flips this on once their
				// integration partners ship AP2 client support.
				update_option( self::EXT_AP2_MANDATE_OPTION, 'no', true );
			}
			if ( false === get_option( self::MCP_TRANSPORT_OPTION, false ) ) {
				// MCP transport is the second binding for the shopping
				// service per the UCP spec
				// (`ucp.dev/2026-04-08/services/shopping/mcp.openrpc.json`).
				// Default ON because the merchant has already opted in to
				// UCP and the binding is gated by the same Bearer-token
				// auth as REST; nothing extra to configure.
				update_option( self::MCP_TRANSPORT_OPTION, 'yes', true );
			}
			if ( false === get_option( self::EMBEDDED_TRANSPORT_OPTION, false ) ) {
				// Embedded Protocol is a client-to-client postMessage binding
				// (iframe + JSON-RPC over MessagePort). The plugin only
				// declares the binding in discovery; the merchant frontend
				// MUST implement the `ec.ready` handshake on the iframe
				// page. Default OFF because there is nothing to point at
				// until the merchant builds that page.
				update_option( self::EMBEDDED_TRANSPORT_OPTION, 'no', true );
			}
			if ( false === get_option( self::DCR_ENABLED_OPTION, false ) ) {
				// Dynamic Client Registration (RFC 7591) defaults to ON because
				// without it agents like ChatGPT/Claude/Gemini cannot self-onboard
				// and the merchant has to hand-craft a client per integration. The
				// trade-off is that any HTTP client can register; the consent UI
				// still gates real access, so the spam blast radius is just rows
				// in the oauth_clients table. Merchants who run B2B-only
				// integrations can flip this off in the admin.
				update_option( self::DCR_ENABLED_OPTION, 'yes', true );
			}
		}

		/**
		 * Register rewrite rules so flush_rewrite_rules picks them up at activation.
		 *
		 * @return void
		 */
		private static function register_rewrites_for_flush(): void {
			add_rewrite_rule( '^pay/ucp/([^/]+)/?', 'index.php?ucp_chk=$matches[1]', 'top' );
			add_rewrite_tag( '%ucp_chk%', '([^&]+)' );
			add_rewrite_rule( '^\.well-known/ucp\.json$', 'index.php?redsys_ucp_well_known=1', 'top' );
			add_rewrite_tag( '%redsys_ucp_well_known%', '([^&]+)' );
		}

		/**
		 * Whether UCP is enabled on this site.
		 *
		 * @return bool
		 */
		public static function is_ucp_enabled(): bool {
			return 'yes' === get_option( self::ENABLED_OPTION, 'no' );
		}

		/**
		 * Whether UCP refunds via API are explicitly allowed.
		 *
		 * @return bool
		 */
		public static function are_refunds_via_api_allowed(): bool {
			return 'yes' === get_option( self::ALLOW_REFUNDS_OPTION, 'no' );
		}

		/**
		 * Whether Dynamic Client Registration (RFC 7591) is enabled, allowing
		 * agents to self-register an OAuth client by POST /oauth/v1/register
		 * without admin intervention. When OFF, the merchant must create
		 * clients by hand from the admin UI.
		 *
		 * @return bool
		 */
		public static function is_dcr_enabled(): bool {
			return 'yes' === get_option( self::DCR_ENABLED_OPTION, 'yes' );
		}

		/**
		 * Resolve a UCP table name. Defined as inline helpers to avoid the
		 * test bootstrap having to mock $wpdb->prefix in every fixture.
		 *
		 * @return string
		 */
		public static function sessions_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_sessions';
		}

		/**
		 * OAuth clients table.
		 *
		 * @return string
		 */
		public static function oauth_clients_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_oauth_clients';
		}

		/**
		 * OAuth authorization codes table.
		 *
		 * @return string
		 */
		public static function oauth_codes_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_oauth_codes';
		}

		/**
		 * OAuth tokens table.
		 *
		 * @return string
		 */
		public static function oauth_tokens_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_oauth_tokens';
		}

		/**
		 * UCP webhooks table.
		 *
		 * @return string
		 */
		public static function webhooks_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_webhooks';
		}

		/**
		 * UCP webhook queue table.
		 *
		 * @return string
		 */
		public static function webhook_queue_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_webhook_queue';
		}

		/**
		 * UCP carts table.
		 *
		 * @return string
		 */
		public static function carts_table(): string {
			global $wpdb;
			return $wpdb->prefix . 'redsys_ucp_carts';
		}

		/**
		 * Whether the cart capability is enabled by the merchant.
		 *
		 * @return bool
		 */
		public static function is_cart_capability_enabled(): bool {
			return 'yes' === get_option( self::CAP_CART_OPTION, 'yes' );
		}

		/**
		 * Whether the discount extension is enabled. Discount extends both
		 * the checkout and the cart capability per the UCP spec, so the
		 * envelope advertises it whenever either parent is active.
		 *
		 * @return bool
		 */
		public static function is_discount_extension_enabled(): bool {
			return 'yes' === get_option( self::EXT_DISCOUNT_OPTION, 'yes' );
		}

		/**
		 * Whether the fulfillment extension is enabled. Extends checkout only.
		 *
		 * @return bool
		 */
		public static function is_fulfillment_extension_enabled(): bool {
			return 'yes' === get_option( self::EXT_FULFILLMENT_OPTION, 'yes' );
		}

		/**
		 * Whether the buyer-consent extension is enabled. Extends checkout only.
		 *
		 * @return bool
		 */
		public static function is_buyer_consent_extension_enabled(): bool {
			return 'yes' === get_option( self::EXT_BUYER_CONSENT_OPTION, 'no' );
		}

		/**
		 * Whether the AP2 mandate extension is enabled. Extends checkout only.
		 * When ON, every `complete` request MUST carry an `ap2.checkout_mandate`
		 * SD-JWT+kb and the response gains an `ap2.merchant_authorization`
		 * detached JWS signature.
		 *
		 * @return bool
		 */
		public static function is_ap2_mandate_extension_enabled(): bool {
			return 'yes' === get_option( self::EXT_AP2_MANDATE_OPTION, 'no' );
		}

		/**
		 * Whether the MCP transport binding is published in the discovery
		 * profile and routed at `/wp-json/redsys-ucp/mcp/v1`. The binding is
		 * a thin JSON-RPC 2.0 wrapper around the same handlers that serve
		 * the REST routes; disabling it just removes the extra surface.
		 *
		 * @return bool
		 */
		public static function is_mcp_transport_enabled(): bool {
			return 'yes' === get_option( self::MCP_TRANSPORT_OPTION, 'yes' );
		}

		/**
		 * Whether the Embedded Protocol transport binding is advertised in
		 * the discovery profile. The plugin does not serve the iframe page
		 * itself — when this toggle is ON, the merchant frontend MUST
		 * implement the `ec.ready` handshake on the URL pointed to by the
		 * binding `endpoint`. Default OFF (opt-in) for that reason.
		 *
		 * @return bool
		 */
		public static function is_embedded_transport_enabled(): bool {
			return 'yes' === get_option( self::EMBEDDED_TRANSPORT_OPTION, 'no' );
		}

		/**
		 * Whether the `dev.ucp.common.identity_linking` capability is
		 * advertised in the discovery profile, and whether 401/403
		 * responses on OAuth-protected routes carry the spec-mandated
		 * `WWW-Authenticate` challenge plus UCP `messages[]` envelope.
		 *
		 * Turning this off does NOT disable OAuth itself — the auth flow
		 * keeps working — it just stops claiming spec conformance for
		 * identity linking and skips the challenge augmentation.
		 *
		 * @return bool
		 */
		public static function is_identity_capability_enabled(): bool {
			return 'yes' === get_option( self::CAP_IDENTITY_OPTION, 'yes' );
		}
	}

endif;
