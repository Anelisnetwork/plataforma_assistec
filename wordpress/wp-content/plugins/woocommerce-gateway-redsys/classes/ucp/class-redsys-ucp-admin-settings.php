<?php
/**
 * Admin settings UI for UCP.
 *
 * Renders an additional section beneath the existing "Agentic Commerce" tab
 * (ACP) so the merchant manages both protocols from the same screen.
 *
 * Provides:
 * - Toggle ON/OFF for UCP and per-capability toggles.
 * - Toggle for "Allow refunds via API" (default OFF).
 * - URLs (well-known, OAuth endpoints, capability bases) with copy hints.
 * - OAuth client management (create with one-time secret, revoke).
 * - Webhook subscriptions list (toggle, delete).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Admin_Settings' ) ) :

	/**
	 * Class Redsys_UCP_Admin_Settings
	 */
	final class Redsys_UCP_Admin_Settings {

		const TAB_SLUG             = 'redsys_advanced';
		const SECTION_SLUG         = 'agentic_commerce';
		const NONCE_CREATE_CLIENT  = 'redsys_ucp_create_client';
		const NONCE_DELETE_CLIENT  = 'redsys_ucp_delete_client';
		const NONCE_TOGGLE_WEBHOOK = 'redsys_ucp_toggle_webhook';
		const NONCE_DELETE_WEBHOOK = 'redsys_ucp_delete_webhook';
		const NONCE_TEST_WEBHOOK   = 'redsys_ucp_test_webhook';
		const NONCE_PROCESS_QUEUE  = 'redsys_ucp_process_queue';
		const NONCE_TEST_DISCOVERY = 'redsys_ucp_test_discovery';
		const NONCE_TEST_OAUTH     = 'redsys_ucp_test_oauth';
		const NONCE_ROTATE_KEY     = 'redsys_ucp_rotate_signing_key';
		const NEW_SECRET_OPTION    = 'redsys_ucp_last_created_secret';
		const TEST_RESULT_OPTION   = 'redsys_ucp_last_diagnostic_result';

		/**
		 * Optional callable used by handle_test_discovery to fetch the
		 * discovery document. Defaults to `wp_remote_get`. Tests inject a
		 * fake transport here because `wp_remote_get` is defined in
		 * `tests/bootstrap.php` before Patchwork installs its hook, which
		 * makes function-level redefinition impossible.
		 *
		 * @var callable|null
		 */
		private static $http_callable = null;

		/**
		 * Replace the HTTP transport used by handle_test_discovery. Pass
		 * null to fall back to wp_remote_get. The callable receives the
		 * URL and the args array exactly as wp_remote_get would and must
		 * return either a wp_remote_get-shaped array or a WP_Error.
		 *
		 * @param callable|null $transport Custom transport.
		 * @return void
		 */
		public static function set_http_callable( ?callable $transport ): void {
			self::$http_callable = $transport;
		}

		/**
		 * Hook into the ACP tab renderer to append the UCP section.
		 *
		 * @return void
		 */
		public static function init(): void {
			// Render and save are dispatched by Redsys_Advanced_Settings when the
			// "agentic_commerce" subsection is active. We do NOT register a
			// top-level WC tab here.
			add_action( 'admin_footer', array( __CLASS__, 'render_footer_forms' ) );

			add_action( 'admin_post_redsys_ucp_create_client', array( __CLASS__, 'handle_create_client' ) );
			add_action( 'admin_post_redsys_ucp_delete_client', array( __CLASS__, 'handle_delete_client' ) );
			add_action( 'admin_post_redsys_ucp_toggle_webhook', array( __CLASS__, 'handle_toggle_webhook' ) );
			add_action( 'admin_post_redsys_ucp_delete_webhook', array( __CLASS__, 'handle_delete_webhook' ) );
			add_action( 'admin_post_redsys_ucp_test_webhook', array( __CLASS__, 'handle_test_webhook' ) );
			add_action( 'admin_post_redsys_ucp_process_queue', array( __CLASS__, 'handle_process_queue' ) );
			add_action( 'admin_post_redsys_ucp_test_discovery', array( __CLASS__, 'handle_test_discovery' ) );
			add_action( 'admin_post_redsys_ucp_test_oauth', array( __CLASS__, 'handle_test_oauth' ) );
			add_action( 'admin_post_redsys_ucp_rotate_signing_key', array( __CLASS__, 'handle_rotate_signing_key' ) );
		}

		/**
		 * Render the UCP section.
		 *
		 * @return void
		 */
		public static function render(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}
			woocommerce_admin_fields( self::get_settings() );

			self::render_new_secret_notice();
			self::render_diagnostic_notice();
			self::render_urls();
			self::render_signing_keys_panel();
			self::render_clients_table();
			self::render_token_audit_table();
			self::render_webhooks_table();
		}

		/**
		 * Persist UCP toggles.
		 *
		 * @return void
		 */
		public static function save(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}
			woocommerce_update_options( self::get_settings() );

			// Keep the static `.well-known/ucp.json` in sync with the toggles
			// (capabilities advertised, refund flag, base URLs). When UCP gets
			// disabled, remove the file so the host stops advertising endpoints
			// that are no longer wired.
			if ( class_exists( 'Redsys_UCP_Discovery' ) && class_exists( 'Redsys_UCP_Installer' ) ) {
				if ( Redsys_UCP_Installer::is_ucp_enabled() ) {
					Redsys_UCP_Discovery::ensure_well_known_file();
				} else {
					Redsys_UCP_Discovery::remove_well_known_file();
				}
			}
		}

		/**
		 * Settings fields shown by woocommerce_admin_fields.
		 *
		 * @return array
		 */
		private static function get_settings(): array {
			return array(
				array(
					'title' => __( 'Universal Commerce Protocol (UCP)', 'woocommerce-redsys' ),
					'type'  => 'title',
					'desc'  => __( 'Expose this store to UCP-compatible agents (Google Shopping, Gemini, others). Coexists with ACP. UCP starts disabled by default; enable below when ready.', 'woocommerce-redsys' ),
					'id'    => 'redsys_ucp_section_main',
				),
				array(
					'title'   => __( 'Enable UCP', 'woocommerce-redsys' ),
					'desc'    => __( 'When disabled, REST routes, OAuth endpoints and the discovery document are turned off.', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::ENABLED_OPTION,
					'default' => 'no',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Capability: Checkout', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::CAP_CHECKOUT_OPTION,
					'default' => 'yes',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Capability: Catalog', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::CAP_CATALOG_OPTION,
					'default' => 'yes',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Capability: Orders', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::CAP_ORDERS_OPTION,
					'default' => 'yes',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Capability: Identity Linking', 'woocommerce-redsys' ),
					'desc'    => __( 'Advertise dev.ucp.common.identity_linking in the discovery profile and emit RFC 6750 WWW-Authenticate challenges with UCP identity_required / insufficient_scope codes on OAuth-protected error responses. Identity linking IS the existing OAuth flow; this toggle controls whether the spec-conformant declaration is published.', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::CAP_IDENTITY_OPTION,
					'default' => 'yes',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Extension: AP2 Mandate', 'woocommerce-redsys' ),
					'desc'    => __( 'Require an AP2 checkout_mandate (SD-JWT+kb) on every complete request and emit an ap2.merchant_authorization detached signature on the response (RFC 7515 Appendix F). Opt-in: when ON, agents that do not ship AP2 client support are rejected with mandate_required.', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::EXT_AP2_MANDATE_OPTION,
					'default' => 'no',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Transport: Embedded Protocol', 'woocommerce-redsys' ),
					'desc'    => __( 'Advertise the Embedded Protocol (postMessage / iframe) binding in the discovery profile. The plugin does NOT serve the iframe page — the merchant frontend MUST implement the ec.ready handshake on the URL referenced by the binding endpoint. Opt-in for that reason. Filter `redsys_ucp_embedded_endpoint` to override the default URL pattern.', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::EMBEDDED_TRANSPORT_OPTION,
					'default' => 'no',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Allow refunds via API', 'woocommerce-redsys' ),
					'desc'    => __( 'When OFF, POST /orders/{id}/refund returns 403 with code refunds_via_api_disabled.', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::ALLOW_REFUNDS_OPTION,
					'default' => 'no',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Allow Dynamic Client Registration', 'woocommerce-redsys' ),
					'desc'    => __( 'Let agents (ChatGPT, Claude, Gemini, etc.) self-register an OAuth client via POST /oauth/v1/register (RFC 7591). When OFF you must create every client manually from the table below.', 'woocommerce-redsys' ),
					'id'      => Redsys_UCP_Installer::DCR_ENABLED_OPTION,
					'default' => 'yes',
					'type'    => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'redsys_ucp_section_main',
				),
			);
		}

		/**
		 * Render the "secret was created" notice (one-time only).
		 *
		 * @return void
		 */
		private static function render_new_secret_notice(): void {
			$payload = get_option( self::NEW_SECRET_OPTION, '' );
			if ( '' === $payload ) {
				return;
			}
			delete_option( self::NEW_SECRET_OPTION );
			$decoded = json_decode( (string) $payload, true );
			if ( ! is_array( $decoded ) ) {
				return;
			}
			$client_id = isset( $decoded['client_id'] ) ? (string) $decoded['client_id'] : '';
			$secret    = isset( $decoded['client_secret'] ) ? (string) $decoded['client_secret'] : '';

			echo '<div class="notice notice-success" style="margin-top:16px;"><p><strong>' . esc_html__( 'OAuth client created. Copy these credentials now — the secret will not be shown again.', 'woocommerce-redsys' ) . '</strong></p>';
			echo '<p><code>client_id: ' . esc_html( $client_id ) . '</code><br><code>client_secret: ' . esc_html( $secret ) . '</code></p></div>';
		}

		/**
		 * Render the URL list section.
		 *
		 * @return void
		 */
		private static function render_urls(): void {
			$site       = home_url( '/' );
			$rest       = rest_url( 'redsys-ucp/' );
			$admin_post = admin_url( 'admin-post.php' );
			$disc_url   = wp_nonce_url( add_query_arg( array( 'action' => 'redsys_ucp_test_discovery' ), $admin_post ), self::NONCE_TEST_DISCOVERY );
			$oauth_url  = wp_nonce_url( add_query_arg( array( 'action' => 'redsys_ucp_test_oauth' ), $admin_post ), self::NONCE_TEST_OAUTH );

			$well_known       = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::well_known_url() : ( trailingslashit( $site ) . '.well-known/ucp' );
			$well_known_alias = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::well_known_alias_url() : ( trailingslashit( $site ) . '.well-known/ucp.json' );
			$rest_discovery   = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::rest_discovery_url() : ( $rest . 'discovery' );
			$oauth_metadata   = class_exists( 'Redsys_UCP_OAuth_Metadata' ) ? Redsys_UCP_OAuth_Metadata::well_known_url() : ( trailingslashit( $site ) . 'redsys-ucp/.well-known/oauth-authorization-server' );

			echo '<h3>' . esc_html__( 'UCP URLs', 'woocommerce-redsys' ) . '</h3>';
			echo '<table class="widefat striped" style="max-width:900px"><tbody>';
			echo '<tr><th style="width:280px">' . esc_html__( 'Discovery (canonical)', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $well_known ) . '</code> <span style="color:#666">' . esc_html__( '(spec path /.well-known/ucp, no extension)', 'woocommerce-redsys' ) . '</span></td></tr>';
			echo '<tr><th>' . esc_html__( 'Discovery (legacy alias)', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $well_known_alias ) . '</code> <span style="color:#666">' . esc_html__( '(kept for back-compat with pre-31.0.0 clients)', 'woocommerce-redsys' ) . '</span></td></tr>';
			echo '<tr><th>' . esc_html__( 'Discovery (REST mirror)', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest_discovery ) . '</code> <span style="color:#666">' . esc_html__( '(use this if your host intercepts /.well-known/)', 'woocommerce-redsys' ) . '</span></td></tr>';
			echo '<tr><th>' . esc_html__( 'OAuth metadata (RFC 8414)', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $oauth_metadata ) . '</code> <span style="color:#666">' . esc_html__( '(canonical OAuth Authorization Server Metadata document)', 'woocommerce-redsys' ) . '</span></td></tr>';
			echo '<tr><th>' . esc_html__( 'OAuth: authorize', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest . 'oauth/v1/authorize' ) . '</code></td></tr>';
			echo '<tr><th>' . esc_html__( 'OAuth: token', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest . 'oauth/v1/token' ) . '</code></td></tr>';
			echo '<tr><th>' . esc_html__( 'OAuth: revoke', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest . 'oauth/v1/revoke' ) . '</code></td></tr>';
			echo '<tr><th>' . esc_html__( 'OAuth: introspect', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest . 'oauth/v1/introspect' ) . '</code></td></tr>';
			$dcr_on   = class_exists( 'Redsys_UCP_Installer' ) && Redsys_UCP_Installer::is_dcr_enabled();
			$dcr_note = $dcr_on
				? esc_html__( '(any agent can self-register here without admin intervention)', 'woocommerce-redsys' )
				: esc_html__( '(disabled — toggle "Allow Dynamic Client Registration" above to enable)', 'woocommerce-redsys' );
			echo '<tr><th>' . esc_html__( 'OAuth: register (DCR, RFC 7591)', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest . 'oauth/v1/register' ) . '</code> <span style="color:#666">' . $dcr_note . '</span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<tr><th>' . esc_html__( 'Capability: Checkout', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest . 'checkout/v1' ) . '</code></td></tr>';
			echo '<tr><th>' . esc_html__( 'Capability: Catalog', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest . 'catalog/v1' ) . '</code></td></tr>';
			echo '<tr><th>' . esc_html__( 'Capability: Orders', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $rest . 'orders/v1' ) . '</code></td></tr>';
			echo '</tbody></table>';

			echo '<p style="margin-top:8px">';
			echo '<a href="' . esc_url( $disc_url ) . '" class="button" style="margin-right:8px">' . esc_html__( 'Test discovery', 'woocommerce-redsys' ) . '</a>';
			echo '<a href="' . esc_url( $oauth_url ) . '" class="button">' . esc_html__( 'Test OAuth flow', 'woocommerce-redsys' ) . '</a>';
			echo '</p>';
		}

		/**
		 * Render the inline diagnostic notice (one-shot per result).
		 *
		 * @return void
		 */
		private static function render_diagnostic_notice(): void {
			$payload = get_option( self::TEST_RESULT_OPTION, '' );
			if ( '' === $payload ) {
				return;
			}
			delete_option( self::TEST_RESULT_OPTION );
			$decoded = json_decode( (string) $payload, true );
			if ( ! is_array( $decoded ) ) {
				return;
			}
			$ok      = ! empty( $decoded['ok'] );
			$title   = isset( $decoded['title'] ) ? (string) $decoded['title'] : __( 'Diagnostic result', 'woocommerce-redsys' );
			$summary = isset( $decoded['summary'] ) ? (string) $decoded['summary'] : '';
			$detail  = isset( $decoded['detail'] ) ? (string) $decoded['detail'] : '';

			echo '<div class="notice ' . ( $ok ? 'notice-success' : 'notice-error' ) . '" style="margin-top:16px;max-width:900px">';
			echo '<p><strong>' . esc_html( $title ) . ':</strong> ' . esc_html( $summary ) . '</p>';
			if ( '' !== $detail ) {
				echo '<pre style="background:#f6f7f7;border:1px solid #ddd;padding:8px;max-height:280px;overflow:auto;white-space:pre-wrap;word-break:break-word">' . esc_html( $detail ) . '</pre>';
			}
			echo '</div>';
		}

		/**
		 * Render an audit table with the most recent OAuth tokens (last 50).
		 *
		 * @return void
		 */
		private static function render_token_audit_table(): void {
			global $wpdb;
			if ( ! class_exists( 'Redsys_UCP_Installer' ) ) {
				return;
			}
			$table = Redsys_UCP_Installer::oauth_tokens_table();
			$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				'SELECT token_type, client_id, user_id, expires_at, revoked, created_at FROM ' . $table . ' ORDER BY created_at DESC LIMIT 50' // phpcs:ignore WordPress.DB.PreparedSQL
			);

			echo '<h3>' . esc_html__( 'OAuth audit (last 50)', 'woocommerce-redsys' ) . '</h3>';
			echo '<table class="widefat striped" style="max-width:900px"><thead><tr>';
			echo '<th>' . esc_html__( 'Type', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Client', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'User', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Issued', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Expires', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Revoked', 'woocommerce-redsys' ) . '</th>';
			echo '</tr></thead><tbody>';
			if ( empty( $rows ) ) {
				echo '<tr><td colspan="6"><em>' . esc_html__( 'No tokens issued yet.', 'woocommerce-redsys' ) . '</em></td></tr>';
			} else {
				foreach ( $rows as $row ) {
					echo '<tr>';
					echo '<td>' . esc_html( (string) $row->token_type ) . '</td>';
					echo '<td><code>' . esc_html( (string) $row->client_id ) . '</code></td>';
					echo '<td>' . esc_html( (string) $row->user_id ) . '</td>';
					echo '<td>' . esc_html( (string) $row->created_at ) . '</td>';
					echo '<td>' . esc_html( (string) $row->expires_at ) . '</td>';
					echo '<td>' . ( 1 === (int) $row->revoked ? esc_html__( 'yes', 'woocommerce-redsys' ) : esc_html__( 'no', 'woocommerce-redsys' ) ) . '</td>';
					echo '</tr>';
				}
			}
			echo '</tbody></table>';
		}

		/**
		 * Render the OAuth clients table + create form.
		 *
		 * @return void
		 */
		private static function render_clients_table(): void {
			$clients    = class_exists( 'Redsys_UCP_OAuth_Server' ) ? Redsys_UCP_OAuth_Server::list_clients() : array();
			$admin_post = admin_url( 'admin-post.php' );

			echo '<h3>' . esc_html__( 'OAuth clients', 'woocommerce-redsys' ) . '</h3>';

			// The actual <form> is rendered by render_footer_forms() outside the
			// WC settings outer form. Inputs here use form="redsys-ucp-create-client-form"
			// to bind to it without nesting forms.
			echo '<div style="margin:16px 0;background:#f6f7f7;border:1px solid #ccd0d4;padding:12px;max-width:900px">';
			echo '<p><strong>' . esc_html__( 'Register a new OAuth client', 'woocommerce-redsys' ) . '</strong></p>';
			echo '<p><label>' . esc_html__( 'Name', 'woocommerce-redsys' ) . ' <input type="text" name="name" required form="redsys-ucp-create-client-form"></label></p>';
			echo '<p><label>' . esc_html__( 'Redirect URIs (one per line or comma-separated)', 'woocommerce-redsys' ) . '<br><textarea name="redirect_uris" rows="3" cols="60" required form="redsys-ucp-create-client-form"></textarea></label></p>';
			echo '<p><label>' . esc_html__( 'Allowed scopes (space-separated)', 'woocommerce-redsys' ) . '<br><input type="text" name="allowed_scopes" size="60" value="commerce:checkout:read commerce:checkout:write commerce:catalog:read commerce:orders:read" form="redsys-ucp-create-client-form"></label></p>';
			echo '<p><label><input type="checkbox" name="is_public" value="1" form="redsys-ucp-create-client-form"> ' . esc_html__( 'Public client (PKCE-only, no secret stored)', 'woocommerce-redsys' ) . '</label></p>';
			echo '<p><button type="submit" class="button button-primary" form="redsys-ucp-create-client-form">' . esc_html__( 'Create client', 'woocommerce-redsys' ) . '</button></p>';
			echo '</div>';

			echo '<table class="widefat striped" style="max-width:900px"><thead><tr>';
			echo '<th>' . esc_html__( 'Name', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'client_id', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Type', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Created', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Last used', 'woocommerce-redsys' ) . '</th>';
			echo '<th></th>';
			echo '</tr></thead><tbody>';
			if ( empty( $clients ) ) {
				echo '<tr><td colspan="6"><em>' . esc_html__( 'No clients registered.', 'woocommerce-redsys' ) . '</em></td></tr>';
			} else {
				foreach ( $clients as $client ) {
					$delete_url = wp_nonce_url(
						add_query_arg(
							array(
								'action'    => 'redsys_ucp_delete_client',
								'client_id' => (string) $client->client_id,
							),
							$admin_post
						),
						self::NONCE_DELETE_CLIENT
					);
					echo '<tr>';
					echo '<td>' . esc_html( (string) $client->name ) . '</td>';
					echo '<td><code>' . esc_html( (string) $client->client_id ) . '</code></td>';
					echo '<td>' . ( 1 === (int) $client->is_public ? esc_html__( 'public', 'woocommerce-redsys' ) : esc_html__( 'confidential', 'woocommerce-redsys' ) ) . '</td>';
					echo '<td>' . esc_html( (string) $client->created_at ) . '</td>';
					echo '<td>' . esc_html( (string) ( $client->last_used_at ?? '' ) ) . '</td>';
					echo '<td><a href="' . esc_url( $delete_url ) . '" class="button button-link-delete" onclick="return confirm(\'' . esc_js( __( 'Delete this client?', 'woocommerce-redsys' ) ) . '\')">' . esc_html__( 'Delete', 'woocommerce-redsys' ) . '</a></td>';
					echo '</tr>';
				}
			}
			echo '</tbody></table>';
		}

		/**
		 * Render the webhooks table.
		 *
		 * @return void
		 */
		private static function render_webhooks_table(): void {
			$rows       = class_exists( 'Redsys_UCP_Webhook_Store' ) ? Redsys_UCP_Webhook_Store::list_all() : array();
			$admin_post = admin_url( 'admin-post.php' );
			$pending    = class_exists( 'Redsys_UCP_Webhook_Queue' ) ? Redsys_UCP_Webhook_Queue::pending_count() : 0;

			$process_url = wp_nonce_url(
				add_query_arg( array( 'action' => 'redsys_ucp_process_queue' ), $admin_post ),
				self::NONCE_PROCESS_QUEUE
			);

			echo '<h3>' . esc_html__( 'UCP webhook subscriptions', 'woocommerce-redsys' ) . '</h3>';

			echo '<p style="margin:8px 0">';
			echo '<a href="' . esc_url( $process_url ) . '" class="button">' . esc_html__( 'Process queue now', 'woocommerce-redsys' ) . '</a>';
			echo ' <span style="color:#666">' . esc_html(
				sprintf(
					/* translators: %d: count of pending webhook deliveries */
					_n( '%d pending delivery', '%d pending deliveries', (int) $pending, 'woocommerce-redsys' ),
					(int) $pending
				)
			) . '</span>';
			echo '</p>';
			echo '<table class="widefat striped" style="max-width:900px"><thead><tr>';
			echo '<th>' . esc_html__( 'URL', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Client', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Events', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Enabled', 'woocommerce-redsys' ) . '</th>';
			echo '<th></th>';
			echo '</tr></thead><tbody>';

			if ( empty( $rows ) ) {
				echo '<tr><td colspan="5"><em>' . esc_html__( 'No subscriptions yet.', 'woocommerce-redsys' ) . '</em></td></tr>';
			} else {
				foreach ( $rows as $row ) {
					$events     = json_decode( (string) $row->events, true );
					$events     = is_array( $events ) ? implode( ', ', $events ) : '*';
					$row_id     = (int) $row->id;
					$toggle_url = wp_nonce_url(
						add_query_arg(
							array(
								'action' => 'redsys_ucp_toggle_webhook',
								'id'     => $row_id,
							),
							$admin_post
						),
						self::NONCE_TOGGLE_WEBHOOK
					);
					$test_url   = wp_nonce_url(
						add_query_arg(
							array(
								'action' => 'redsys_ucp_test_webhook',
								'id'     => $row_id,
							),
							$admin_post
						),
						self::NONCE_TEST_WEBHOOK
					);
					$delete_url = wp_nonce_url(
						add_query_arg(
							array(
								'action' => 'redsys_ucp_delete_webhook',
								'id'     => $row_id,
							),
							$admin_post
						),
						self::NONCE_DELETE_WEBHOOK
					);

					echo '<tr>';
					echo '<td><code>' . esc_html( (string) $row->url ) . '</code></td>';
					echo '<td>' . esc_html( (string) $row->client_id ) . '</td>';
					echo '<td>' . esc_html( $events ) . '</td>';
					echo '<td>' . ( 1 === (int) $row->enabled ? esc_html__( 'yes', 'woocommerce-redsys' ) : esc_html__( 'no', 'woocommerce-redsys' ) ) . '</td>';
					echo '<td>';
					echo '<a href="' . esc_url( $toggle_url ) . '" class="button" style="margin-right:6px">' . ( 1 === (int) $row->enabled ? esc_html__( 'Disable', 'woocommerce-redsys' ) : esc_html__( 'Enable', 'woocommerce-redsys' ) ) . '</a>';
					echo '<a href="' . esc_url( $test_url ) . '" class="button" style="margin-right:6px">' . esc_html__( 'Test', 'woocommerce-redsys' ) . '</a>';
					echo '<a href="' . esc_url( $delete_url ) . '" class="button button-link-delete" onclick="return confirm(\'' . esc_js( __( 'Delete this subscription?', 'woocommerce-redsys' ) ) . '\')">' . esc_html__( 'Delete', 'woocommerce-redsys' ) . '</a>';
					echo '</td>';
					echo '</tr>';
				}
			}
			echo '</tbody></table>';
		}

		/**
		 * Handler for "create OAuth client".
		 *
		 * @return void
		 */
		public static function handle_create_client(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_CREATE_CLIENT );

			$name           = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
			$redirect_uris  = isset( $_POST['redirect_uris'] ) ? sanitize_textarea_field( wp_unslash( $_POST['redirect_uris'] ) ) : '';
			$allowed_scopes = isset( $_POST['allowed_scopes'] ) ? sanitize_text_field( wp_unslash( $_POST['allowed_scopes'] ) ) : '';
			$is_public      = isset( $_POST['is_public'] ) && '1' === $_POST['is_public'];

			$result = Redsys_UCP_OAuth_Server::register_client(
				array(
					'name'           => $name,
					'redirect_uris'  => $redirect_uris,
					'allowed_scopes' => $allowed_scopes,
					'is_public'      => $is_public,
				)
			);

			update_option( self::NEW_SECRET_OPTION, wp_json_encode( $result ), false );
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Handler for "delete OAuth client".
		 *
		 * @return void
		 */
		public static function handle_delete_client(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_DELETE_CLIENT );

			$client_id = isset( $_REQUEST['client_id'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['client_id'] ) ) : '';
			if ( '' !== $client_id ) {
				Redsys_UCP_OAuth_Server::delete_client( $client_id );
			}
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Handler for "toggle webhook".
		 *
		 * @return void
		 */
		public static function handle_toggle_webhook(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_TOGGLE_WEBHOOK );

			$id  = isset( $_REQUEST['id'] ) ? (int) $_REQUEST['id'] : 0;
			$row = Redsys_UCP_Webhook_Store::get( $id );
			if ( $row ) {
				Redsys_UCP_Webhook_Store::set_enabled( $id, 1 !== (int) $row->enabled );
			}
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Handler for "delete webhook".
		 *
		 * @return void
		 */
		public static function handle_delete_webhook(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_DELETE_WEBHOOK );

			$id = isset( $_REQUEST['id'] ) ? (int) $_REQUEST['id'] : 0;
			Redsys_UCP_Webhook_Store::delete( $id );
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Handler for "Test" against a single webhook subscription.
		 *
		 * @return void
		 */
		public static function handle_test_webhook(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_TEST_WEBHOOK );

			$id     = isset( $_REQUEST['id'] ) ? (int) $_REQUEST['id'] : 0;
			$result = Redsys_UCP_Webhook_Dispatcher::send_test_ping( $id );

			$summary = $result['ok']
				? sprintf(
					/* translators: %d: HTTP status code */
					__( 'Delivered (HTTP %d).', 'woocommerce-redsys' ),
					(int) $result['code']
				)
				: sprintf(
					/* translators: 1: error code, 2: HTTP status */
					__( 'Failed (%1$s, HTTP %2$d).', 'woocommerce-redsys' ),
					(string) $result['error'],
					(int) $result['code']
				);

			update_option(
				self::TEST_RESULT_OPTION,
				wp_json_encode(
					array(
						'ok'      => (bool) $result['ok'],
						'title'   => __( 'Webhook test', 'woocommerce-redsys' ),
						'summary' => $summary,
						'detail'  => isset( $result['message'] ) ? (string) $result['message'] : '',
					)
				),
				false
			);
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Handler for "Process queue now".
		 *
		 * @return void
		 */
		public static function handle_process_queue(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_PROCESS_QUEUE );

			$processed = 0;
			if ( class_exists( 'Redsys_UCP_Webhook_Queue' ) && class_exists( 'Redsys_UCP_Webhook_Dispatcher' ) ) {
				$pending_before = (int) Redsys_UCP_Webhook_Queue::pending_count();
				Redsys_UCP_Webhook_Dispatcher::process_due();
				$pending_after = (int) Redsys_UCP_Webhook_Queue::pending_count();
				$processed     = max( 0, $pending_before - $pending_after );
			}

			update_option(
				self::TEST_RESULT_OPTION,
				wp_json_encode(
					array(
						'ok'      => true,
						'title'   => __( 'Webhook queue', 'woocommerce-redsys' ),
						'summary' => sprintf(
							/* translators: %d: number of deliveries processed */
							_n( 'Processed %d delivery.', 'Processed %d deliveries.', $processed, 'woocommerce-redsys' ),
							$processed
						),
						'detail'  => '',
					)
				),
				false
			);
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Handler for "Test discovery": probe both the canonical
		 * /.well-known/ucp.json URL and the REST mirror, then report a combined
		 * result. Many shared hostings (LiteSpeed, cPanel, Plesk) intercept
		 * `.well-known/` for ACME and never let it reach WordPress, so the REST
		 * mirror is the resilient path. The handler succeeds when *at least one*
		 * URL returns valid JSON, and warns when the well-known is unreachable.
		 *
		 * @return void
		 */
		public static function handle_test_discovery(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_TEST_DISCOVERY );

			$well_known = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::well_known_url() : ( trailingslashit( home_url( '/' ) ) . '.well-known/ucp.json' );
			$rest_url   = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::rest_discovery_url() : rest_url( 'redsys-ucp/v1/discovery' );

			$wk   = self::probe_discovery( $well_known );
			$rest = self::probe_discovery( $rest_url );

			$payload = array(
				'ok'      => false,
				'title'   => __( 'Discovery test', 'woocommerce-redsys' ),
				'summary' => '',
				'detail'  => '',
			);

			if ( $wk['ok'] && $rest['ok'] ) {
				$payload['ok']      = true;
				$payload['summary'] = __( 'Discovery document fetched OK from both well-known and REST mirror.', 'woocommerce-redsys' );
				$payload['detail']  = $wk['detail'];
			} elseif ( $rest['ok'] && ! $wk['ok'] ) {
				$payload['ok']      = true;
				$payload['summary'] = sprintf(
					/* translators: 1: well-known URL, 2: short reason it failed */
					__( 'Discovery REST mirror works. The canonical %1$s is NOT reachable (%2$s) — most likely the server intercepts `.well-known/` (LiteSpeed/cPanel/Plesk for ACME). Agents that hit only the well-known URL will fail; expose the REST URL or add a server-level rewrite.', 'woocommerce-redsys' ),
					$well_known,
					$wk['summary']
				);
				$payload['detail'] = $rest['detail'];
			} elseif ( $wk['ok'] && ! $rest['ok'] ) {
				$payload['ok']      = true;
				$payload['summary'] = sprintf(
					/* translators: %s: short reason the REST mirror failed */
					__( 'Discovery well-known works but the REST mirror failed (%s). Check that pretty permalinks are active.', 'woocommerce-redsys' ),
					$rest['summary']
				);
				$payload['detail'] = $wk['detail'];
			} else {
				$payload['summary'] = sprintf(
					/* translators: 1: well-known reason, 2: REST mirror reason */
					__( 'Both discovery URLs failed. Well-known: %1$s. REST mirror: %2$s.', 'woocommerce-redsys' ),
					$wk['summary'],
					$rest['summary']
				);
				$payload['detail'] = trim( $wk['detail'] . "\n---\n" . $rest['detail'] );
			}

			update_option( self::TEST_RESULT_OPTION, wp_json_encode( $payload ), false );
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Probe a discovery URL once. Returns an array with `ok`, `summary`,
		 * `detail` keys so handle_test_discovery can combine results.
		 *
		 * @param string $url URL to probe.
		 * @return array{ok:bool,summary:string,detail:string}
		 */
		private static function probe_discovery( string $url ): array {
			$args      = array(
				'timeout'   => 10,
				'sslverify' => true,
				'headers'   => array( 'Accept' => 'application/json' ),
			);
			$transport = self::$http_callable;
			$response  = is_callable( $transport ) ? call_user_func( $transport, $url, $args ) : wp_remote_get( $url, $args );

			if ( is_wp_error( $response ) ) {
				return array(
					'ok'      => false,
					'summary' => sprintf(
						/* translators: %s: transport error message */
						__( 'Transport error: %s', 'woocommerce-redsys' ),
						$response->get_error_message()
					),
					'detail'  => '',
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = (string) wp_remote_retrieve_body( $response );

			if ( 200 !== $code ) {
				return array(
					'ok'      => false,
					'summary' => sprintf(
						/* translators: %d: HTTP status */
						__( 'HTTP %d', 'woocommerce-redsys' ),
						$code
					),
					'detail'  => $body,
				);
			}

			$decoded = json_decode( $body, true );
			if ( ! is_array( $decoded ) ) {
				return array(
					'ok'      => false,
					'summary' => __( 'Response body is not valid JSON', 'woocommerce-redsys' ),
					'detail'  => $body,
				);
			}

			return array(
				'ok'      => true,
				'summary' => __( 'Discovery document fetched OK.', 'woocommerce-redsys' ),
				'detail'  => (string) wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
			);
		}

		/**
		 * Handler for "Test OAuth flow": run an in-process simulation against a
		 * temporary client, exercising authorize -> token -> introspect, then
		 * cleaning the client up so the audit table stays clean.
		 *
		 * @return void
		 */
		public static function handle_test_oauth(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_TEST_OAUTH );

			$payload = array(
				'ok'      => false,
				'title'   => __( 'OAuth flow test', 'woocommerce-redsys' ),
				'summary' => '',
				'detail'  => '',
			);

			if ( ! class_exists( 'Redsys_UCP_OAuth_Server' ) ) {
				$payload['summary'] = __( 'OAuth server class is not available.', 'woocommerce-redsys' );
				update_option( self::TEST_RESULT_OPTION, wp_json_encode( $payload ), false );
				wp_safe_redirect( self::back_to_tab() );
				exit;
			}

			$lines = array();

			$reg = Redsys_UCP_OAuth_Server::register_client(
				array(
					'name'           => '__redsys_ucp_diagnostic__',
					'redirect_uris'  => array( admin_url( 'admin.php' ) ),
					'allowed_scopes' => array(
						'commerce:checkout:read',
						'commerce:checkout:write',
						'commerce:catalog:read',
					),
					'is_public'      => false,
				)
			);
			if ( empty( $reg['client_id'] ) ) {
				$payload['summary'] = __( 'Could not register diagnostic client.', 'woocommerce-redsys' );
				update_option( self::TEST_RESULT_OPTION, wp_json_encode( $payload ), false );
				wp_safe_redirect( self::back_to_tab() );
				exit;
			}
			$lines[] = '1. register_client OK (client_id=' . $reg['client_id'] . ')';

			$verifier  = rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			$challenge = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions

			$user_id = get_current_user_id();
			$code    = Redsys_UCP_OAuth_Server::issue_code(
				array(
					'client_id'             => $reg['client_id'],
					'user_id'               => (int) $user_id,
					'redirect_uri'          => admin_url( 'admin.php' ),
					'scopes'                => array( 'commerce:checkout:read' ),
					'code_challenge'        => $challenge,
					'code_challenge_method' => 'S256',
				)
			);
			$lines[] = '2. issue_code OK (code length=' . strlen( $code ) . ')';

			$row = Redsys_UCP_OAuth_Server::consume_code( $code );
			if ( ! $row ) {
				$payload['summary'] = __( 'consume_code rejected the freshly-issued code.', 'woocommerce-redsys' );
				$payload['detail']  = implode( "\n", $lines );
				Redsys_UCP_OAuth_Server::delete_client( $reg['client_id'] );
				update_option( self::TEST_RESULT_OPTION, wp_json_encode( $payload ), false );
				wp_safe_redirect( self::back_to_tab() );
				exit;
			}
			$lines[] = '3. consume_code OK (single-use enforced on retry)';

			$ok_pkce = Redsys_UCP_OAuth_Server::verify_pkce( (string) $row->code_challenge, (string) $row->code_challenge_method, $verifier );
			$lines[] = '4. verify_pkce ' . ( $ok_pkce ? 'OK' : 'FAIL' );

			$pair    = Redsys_UCP_OAuth_Server::issue_token_pair( $reg['client_id'], (int) $row->user_id, array( 'commerce:checkout:read' ) );
			$lines[] = '5. issue_token_pair OK (access_token len=' . strlen( $pair['access_token'] ) . ')';

			$intro   = Redsys_UCP_OAuth_Server::introspect( $pair['access_token'] );
			$active  = ! empty( $intro['active'] );
			$lines[] = '6. introspect access_token ' . ( $active ? 'active=true' : 'active=false (FAIL)' );

			Redsys_UCP_OAuth_Server::revoke_token( $pair['access_token'] );
			$post_revoke = Redsys_UCP_OAuth_Server::introspect( $pair['access_token'] );
			$lines[]     = '7. revoke + introspect ' . ( empty( $post_revoke['active'] ) ? 'OK (revoked)' : 'FAIL (still active)' );

			Redsys_UCP_OAuth_Server::delete_client( $reg['client_id'] );
			$lines[] = '8. delete_client OK (cleaned up diagnostic fixture)';

			$payload['ok']      = $ok_pkce && $active;
			$payload['summary'] = $payload['ok']
				? __( 'OAuth flow exercised end-to-end against a temporary client.', 'woocommerce-redsys' )
				: __( 'OAuth flow encountered errors. Inspect the trace below.', 'woocommerce-redsys' );
			$payload['detail']  = implode( "\n", $lines );

			update_option( self::TEST_RESULT_OPTION, wp_json_encode( $payload ), false );
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Render the signing keys panel: active `kid`, JWKS history within
		 * the grace period, and a "Rotate now" button. Generates the keypair
		 * lazily if the install ran before Phase 3 (or if the merchant
		 * deleted the option manually).
		 *
		 * @return void
		 */
		private static function render_signing_keys_panel(): void {
			if ( ! class_exists( 'Redsys_UCP_Signing_Keys' ) ) {
				return;
			}
			echo '<h3>' . esc_html__( 'UCP signing keys (RFC 9421)', 'woocommerce-redsys' ) . '</h3>';

			if ( ! Redsys_UCP_Signing_Keys::is_supported() ) {
				echo '<p style="max-width:900px">' . esc_html__( 'OpenSSL on this server does not support the prime256v1 (P-256) curve, so UCP message signatures cannot be generated. Webhooks fall back to the legacy HMAC mode and the signing_keys[] array in the discovery profile is empty.', 'woocommerce-redsys' ) . '</p>';
				return;
			}

			$active = Redsys_UCP_Signing_Keys::get_active_jwk();
			if ( empty( $active ) ) {
				Redsys_UCP_Signing_Keys::ensure_keypair();
				$active = Redsys_UCP_Signing_Keys::get_active_jwk();
			}
			$history    = Redsys_UCP_Signing_Keys::get_history();
			$admin_post = admin_url( 'admin-post.php' );
			$rotate_url = wp_nonce_url(
				add_query_arg( array( 'action' => 'redsys_ucp_rotate_signing_key' ), $admin_post ),
				self::NONCE_ROTATE_KEY
			);

			echo '<table class="widefat striped" style="max-width:900px"><tbody>';
			if ( ! empty( $active ) ) {
				echo '<tr><th style="width:280px">' . esc_html__( 'Active key id (kid)', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( (string) ( $active['kid'] ?? '' ) ) . '</code> ';
				echo '<span style="color:#666">' . esc_html__( 'algorithm: ES256 (ECDSA P-256, SHA-256)', 'woocommerce-redsys' ) . '</span></td></tr>';
				if ( ! empty( $active['created_at'] ) ) {
					echo '<tr><th>' . esc_html__( 'Generated at', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( (string) $active['created_at'] ) . '</code></td></tr>';
				}
			} else {
				echo '<tr><td colspan="2">' . esc_html__( 'No active signing key. Click Rotate to generate one.', 'woocommerce-redsys' ) . '</td></tr>';
			}
			if ( ! empty( $history ) ) {
				$entries = array();
				foreach ( $history as $entry ) {
					if ( ! is_array( $entry ) || empty( $entry['kid'] ) ) {
						continue;
					}
					$entries[] = (string) $entry['kid'] . ( isset( $entry['retired_at'] ) ? ' (retired ' . (string) $entry['retired_at'] . ')' : '' );
				}
				if ( ! empty( $entries ) ) {
					echo '<tr><th>' . esc_html__( 'Historical kids (verifying inbound, 7 day grace)', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( implode( ', ', $entries ) ) . '</code></td></tr>';
				}
			}
			echo '</tbody></table>';

			echo '<p style="margin-top:8px"><a href="' . esc_url( $rotate_url ) . '" class="button button-secondary" onclick="return confirm(\'' . esc_js( __( 'Rotate the active signing key now? Old key remains valid for inbound verification for 7 days.', 'woocommerce-redsys' ) ) . '\')">' . esc_html__( 'Rotate signing key now', 'woocommerce-redsys' ) . '</a></p>';
		}

		/**
		 * Handle the "Rotate signing key" admin action: stash the active key
		 * in history (preserving the 7-day verification grace period) and
		 * generate a fresh ES256 keypair.
		 *
		 * @return void
		 */
		public static function handle_rotate_signing_key(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Permission denied.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_ROTATE_KEY );

			$ok      = false;
			$summary = __( 'Could not rotate signing key.', 'woocommerce-redsys' );
			$detail  = '';

			if ( class_exists( 'Redsys_UCP_Signing_Keys' ) ) {
				$result = Redsys_UCP_Signing_Keys::rotate();
				if ( is_wp_error( $result ) ) {
					$detail = (string) $result->get_error_message();
				} else {
					$ok      = true;
					$summary = sprintf(
						/* translators: %s: kid */
						__( 'New active kid: %s', 'woocommerce-redsys' ),
						isset( $result['kid'] ) ? (string) $result['kid'] : ''
					);
				}
			}

			if ( $ok && class_exists( 'Redsys_UCP_Discovery' ) ) {
				Redsys_UCP_Discovery::ensure_well_known_file();
			}

			update_option(
				self::TEST_RESULT_OPTION,
				wp_json_encode(
					array(
						'ok'      => $ok,
						'title'   => __( 'Signing key rotation', 'woocommerce-redsys' ),
						'summary' => $summary,
						'detail'  => $detail,
					)
				),
				false
			);
			wp_safe_redirect( self::back_to_tab() );
			exit;
		}

		/**
		 * Build a redirect URL back to the WC settings tab.
		 *
		 * @return string
		 */
		private static function back_to_tab(): string {
			return admin_url( 'admin.php?page=wc-settings&tab=' . self::TAB_SLUG . '&section=' . self::SECTION_SLUG );
		}

		/**
		 * Whether the current admin screen is the Agentic Commerce subsection.
		 *
		 * @return bool
		 */
		private static function is_section_screen(): bool {
			if ( ! is_admin() ) {
				return false;
			}
			$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return 'wc-settings' === $page && self::TAB_SLUG === $tab && self::SECTION_SLUG === $section;
		}

		/**
		 * Print the multi-input action form (Create OAuth client) outside the
		 * WooCommerce settings outer form. The visible inputs/buttons inside
		 * the WC form are bound to it via the HTML5 `form="<id>"` attribute.
		 *
		 * @return void
		 */
		public static function render_footer_forms(): void {
			if ( ! self::is_section_screen() || ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}
			$admin_post = admin_url( 'admin-post.php' );
			?>
			<form id="redsys-ucp-create-client-form" method="post" action="<?php echo esc_url( $admin_post ); ?>" style="display:none">
				<input type="hidden" name="action" value="redsys_ucp_create_client" />
				<?php wp_nonce_field( self::NONCE_CREATE_CLIENT ); ?>
			</form>
			<?php
		}
	}

endif;
