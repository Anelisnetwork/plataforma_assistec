<?php
/**
 * Admin settings tab "Agentic Commerce" under WooCommerce > Settings.
 *
 * Lets the merchant toggle ACP, copy public URLs, see a server-side diagnostic
 * report, manage Bearer tokens (generate / revoke) and rebuild the product feed.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_ACP_Admin_Settings' ) ) :

	/**
	 * Class Redsys_ACP_Admin_Settings
	 */
	final class Redsys_ACP_Admin_Settings {

		const TAB_SLUG               = 'redsys_advanced';
		const SECTION_SLUG           = 'agentic_commerce';
		const NONCE_GENERATE         = 'redsys_acp_generate_token';
		const NONCE_REVOKE           = 'redsys_acp_revoke_token';
		const NONCE_REBUILD          = 'redsys_acp_rebuild_feed';
		const NONCE_TOGGLE_WEBHOOK   = 'redsys_acp_toggle_webhook';
		const NONCE_DELETE_WEBHOOK   = 'redsys_acp_delete_webhook';
		const NONCE_TEST_WEBHOOK     = 'redsys_acp_test_webhook';
		const NONCE_PROCESS_WEBHOOKS = 'redsys_acp_process_webhooks';
		const NEW_TOKEN_OPTION       = 'redsys_acp_last_generated_token';
		const TEST_RESULT_OPTION     = 'redsys_acp_last_webhook_test_result';

		/**
		 * Wire all the admin hooks.
		 */
		public static function init(): void {
			// Render and save are dispatched by Redsys_Advanced_Settings when the
			// "agentic_commerce" subsection of the existing "Redsys Advanced" tab
			// is active. We do NOT register a top-level WC tab here.
			add_action( 'admin_footer', array( __CLASS__, 'render_footer_forms' ) );

			add_action( 'admin_post_redsys_acp_generate_token', array( __CLASS__, 'handle_generate_token' ) );
			add_action( 'admin_post_redsys_acp_revoke_token', array( __CLASS__, 'handle_revoke_token' ) );
			add_action( 'admin_post_redsys_acp_rebuild_feed', array( __CLASS__, 'handle_rebuild_feed' ) );
			add_action( 'admin_post_redsys_acp_toggle_webhook', array( __CLASS__, 'handle_toggle_webhook' ) );
			add_action( 'admin_post_redsys_acp_delete_webhook', array( __CLASS__, 'handle_delete_webhook' ) );
			add_action( 'admin_post_redsys_acp_test_webhook', array( __CLASS__, 'handle_test_webhook' ) );
			add_action( 'admin_post_redsys_acp_process_webhooks', array( __CLASS__, 'handle_process_webhooks' ) );
		}

		/**
		 * Whether the current admin page is the Agentic Commerce subsection of
		 * the Redsys Advanced settings tab. Used to gate footer-only output and
		 * avoid bleeding markup into unrelated screens.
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
		 * Legacy helper kept so external integrations that called add_tab()
		 * directly do not blow up. The class no longer registers a top-level
		 * WC tab; the Agentic Commerce UI lives as a subsection of the
		 * Redsys Advanced tab. The argument is returned unchanged.
		 *
		 * @param array $tabs Tabs.
		 * @return array
		 */
		public static function add_tab( array $tabs ): array {
			return $tabs;
		}

		/**
		 * Render the tab body.
		 */
		public static function render_tab(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}

			woocommerce_admin_fields( self::get_settings() );

			self::render_one_time_token_notice();
			self::render_urls_section();
			self::render_diagnostics_section();
			self::render_tokens_section();
			self::render_feed_actions_section();
			self::render_webhooks_section();
			self::render_curl_example_section();
		}

		/**
		 * Persist toggles.
		 */
		public static function save_tab(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}
			woocommerce_update_options( self::get_settings() );
		}

		/**
		 * WC settings array (master toggle + debug log + handoff TTL info).
		 *
		 * @return array
		 */
		private static function get_settings(): array {
			return array(
				array(
					'title' => __( 'Agentic Commerce Protocol (ACP)', 'woocommerce-redsys' ),
					'type'  => 'title',
					'desc'  => __( 'Expose this store to AI agents (ChatGPT, Claude, Gemini, Perplexity) via the Agentic Commerce Protocol.', 'woocommerce-redsys' ),
					'id'    => 'redsys_acp_section_main',
				),
				array(
					'title'   => __( 'Enable ACP', 'woocommerce-redsys' ),
					'desc'    => __( 'When disabled, the REST routes and the discovery document are turned off.', 'woocommerce-redsys' ),
					'id'      => 'redsys_acp_enabled',
					'default' => 'yes',
					'type'    => 'checkbox',
				),
				array(
					'title'   => __( 'Verbose log', 'woocommerce-redsys' ),
					'desc'    => __( 'Write debug entries to error_log when the cleanup cron runs.', 'woocommerce-redsys' ),
					'id'      => 'redsys_acp_debug_log',
					'default' => 'no',
					'type'    => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'redsys_acp_section_main',
				),
			);
		}

		/**
		 * Show the freshly-generated token (once) after redirect from the generate handler.
		 */
		private static function render_one_time_token_notice(): void {
			$token = (string) WCRed()->get_redsys_transient( self::NEW_TOKEN_OPTION );
			if ( '' === $token ) {
				return;
			}
			WCRed()->delete_redsys_transient( self::NEW_TOKEN_OPTION );
			?>
			<div class="notice notice-success" style="margin-top:20px;">
				<p>
					<strong><?php esc_html_e( 'Bearer token generated. Copy it now — it will not be shown again.', 'woocommerce-redsys' ); ?></strong>
				</p>
				<p>
					<code style="font-size:14px; user-select:all;"><?php echo esc_html( $token ); ?></code>
				</p>
			</div>
			<?php
		}

		/**
		 * Public URLs the merchant can hand to an agent or partner.
		 */
		private static function render_urls_section(): void {
			$base       = home_url( '/wp-json/redsys-acp/v1/' );
			$well_known = home_url( '/.well-known/agent-commerce.json' );

			$urls = array(
				__( 'REST namespace base', 'woocommerce-redsys' )       => $base,
				__( 'Product feed (OpenAI JSON)', 'woocommerce-redsys' ) => $base . 'product-feed?format=openai',
				__( 'Product feed (CSV)', 'woocommerce-redsys' )       => $base . 'product-feed.csv',
				__( 'Product feed manifest', 'woocommerce-redsys' )    => $base . 'product-feed/manifest',
				__( 'Discovery document', 'woocommerce-redsys' )       => $well_known,
			);
			?>
			<h2><?php esc_html_e( 'Public endpoints', 'woocommerce-redsys' ); ?></h2>
			<table class="widefat striped" style="max-width:900px;">
				<tbody>
				<?php foreach ( $urls as $label => $url ) : ?>
					<tr>
						<th scope="row" style="width:240px;"><?php echo esc_html( $label ); ?></th>
						<td>
							<input type="text" readonly style="width:80%;" value="<?php echo esc_url( $url ); ?>" onfocus="this.select();" />
							<button type="button" class="button redsys-acp-copy" data-target="<?php echo esc_attr( $url ); ?>">
								<?php esc_html_e( 'Copy', 'woocommerce-redsys' ); ?>
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<script>
			(function(){
				document.querySelectorAll('.redsys-acp-copy').forEach(function(btn){
					btn.addEventListener('click', function(){
						var text = btn.getAttribute('data-target');
						if (navigator.clipboard && navigator.clipboard.writeText) {
							navigator.clipboard.writeText(text);
						} else {
							var ta = document.createElement('textarea');
							ta.value = text; document.body.appendChild(ta);
							ta.select(); document.execCommand('copy'); document.body.removeChild(ta);
						}
						var original = btn.textContent;
						btn.textContent = '✓';
						setTimeout(function(){ btn.textContent = original; }, 1200);
					});
				});
			})();
			</script>
			<?php
		}

		/**
		 * Render server-side diagnostics inline.
		 */
		private static function render_diagnostics_section(): void {
			$diagnostics = self::collect_diagnostics();
			?>
			<h2><?php esc_html_e( 'Diagnostics', 'woocommerce-redsys' ); ?></h2>
			<table class="widefat striped" style="max-width:900px;">
				<tbody>
				<?php foreach ( $diagnostics as $label => $value ) : ?>
					<tr>
						<th scope="row" style="width:280px;"><?php echo esc_html( $label ); ?></th>
						<td><?php echo esc_html( $value ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php
		}

		/**
		 * Build the diagnostics array.
		 *
		 * @return array<string,string>
		 */
		private static function collect_diagnostics(): array {
			global $wp;
			$routes        = rest_get_server() ? rest_get_server()->get_routes() : array();
			$routes_ok     = isset( $routes['/redsys-acp/v1/checkout'] ) && isset( $routes['/redsys-acp/v1/checkout_sessions'] );
			$rewrite_ok    = is_object( $wp ) && in_array( 'acp_chk', (array) $wp->public_query_vars, true );
			$secret        = (string) get_option( 'redsys_acp_handoff_secret', '' );
			$secret_ok     = '' !== $secret && strlen( $secret ) >= 32;
			$table_ok      = class_exists( 'Redsys_ACP_Session_Store' ) && Redsys_ACP_Session_Store::table_exists();
			$cron_next     = wp_next_scheduled( 'redsys_acp_cleanup_expired' );
			$mcp_available = function_exists( 'wp_register_ability' );

			$gateways      = function_exists( 'wc' ) && wc()->payment_gateways() ? wc()->payment_gateways()->payment_gateways() : array();
			$redsys_gw     = isset( $gateways['redsys'] ) ? $gateways['redsys'] : null;
			$bizum_gw      = isset( $gateways['bizumredsys'] ) ? $gateways['bizumredsys'] : null;
			$mode          = $redsys_gw && method_exists( $redsys_gw, 'get_option' )
				? ( 'yes' === $redsys_gw->get_option( 'testmode', 'no' ) ? 'test' : 'production' )
				: 'unknown';

			return array(
				__( 'ACP enabled', 'woocommerce-redsys' )         => self::yes_no( 'yes' === get_option( 'redsys_acp_enabled', 'yes' ) ),
				__( 'REST routes registered', 'woocommerce-redsys' ) => self::yes_no( $routes_ok ),
				__( 'Rewrite query var present', 'woocommerce-redsys' ) => self::yes_no( $rewrite_ok ),
				__( 'Sessions table installed', 'woocommerce-redsys' ) => self::yes_no( $table_ok ),
				__( 'Handoff HMAC secret', 'woocommerce-redsys' ) => self::yes_no( $secret_ok ),
				__( 'Cleanup cron scheduled', 'woocommerce-redsys' ) => $cron_next ? gmdate( 'Y-m-d H:i:s', $cron_next ) . ' UTC' : __( 'Not scheduled', 'woocommerce-redsys' ),
				__( 'Redsys gateway enabled', 'woocommerce-redsys' ) => self::yes_no( $redsys_gw && 'yes' === $redsys_gw->enabled ),
				__( 'Bizum gateway enabled', 'woocommerce-redsys' ) => self::yes_no( $bizum_gw && 'yes' === $bizum_gw->enabled ),
				__( 'Gateway mode', 'woocommerce-redsys' )        => $mode,
				__( 'MCP abilities available', 'woocommerce-redsys' ) => self::yes_no( $mcp_available ),
				__( 'Plugin version', 'woocommerce-redsys' )      => defined( 'REDSYS_VERSION' ) ? REDSYS_VERSION : '',
			);
		}

		/**
		 * Convert a boolean to localised yes/no.
		 *
		 * @param bool $ok Whether the check passes.
		 * @return string
		 */
		private static function yes_no( bool $ok ): string {
			return $ok ? __( 'Yes', 'woocommerce-redsys' ) : __( 'No', 'woocommerce-redsys' );
		}

		/**
		 * Bearer token registry (read from the Woo Agentic registry option).
		 */
		private static function render_tokens_section(): void {
			$registry = self::get_registry();

			?>
			<h2><?php esc_html_e( 'Bearer tokens', 'woocommerce-redsys' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Tokens are stored hashed. The plaintext value is shown once when generated and cannot be retrieved again.', 'woocommerce-redsys' ); ?>
			</p>

			<table class="widefat striped" style="max-width:900px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Provider', 'woocommerce-redsys' ); ?></th>
						<th><?php esc_html_e( 'Created', 'woocommerce-redsys' ); ?></th>
						<th><?php esc_html_e( 'Permissions', 'woocommerce-redsys' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $registry ) ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'No tokens registered yet.', 'woocommerce-redsys' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $registry as $key => $entry ) : ?>
						<?php
						if ( ! is_array( $entry ) ) {
							continue;
						}
						$provider    = isset( $entry['display_name'] ) ? (string) $entry['display_name'] : (string) $key;
						$created_at  = isset( $entry['created_at'] ) ? (string) $entry['created_at'] : '';
						$permissions = isset( $entry['permissions'] ) ? (array) $entry['permissions'] : array( 'read_write' );
						?>
						<tr>
							<td><?php echo esc_html( $provider ); ?></td>
							<td><?php echo esc_html( $created_at ); ?></td>
							<td><?php echo esc_html( implode( ', ', array_map( 'sanitize_key', $permissions ) ) ); ?></td>
							<td>
								<?php
								$revoke_url = wp_nonce_url(
									add_query_arg(
										array(
											'action'       => 'redsys_acp_revoke_token',
											'provider_key' => $key,
										),
										admin_url( 'admin-post.php' )
									),
									self::NONCE_REVOKE
								);
								?>
								<a href="<?php echo esc_url( $revoke_url ); ?>" class="button button-link-delete">
									<?php esc_html_e( 'Revoke', 'woocommerce-redsys' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>

			<h3><?php esc_html_e( 'Generate a new bearer token', 'woocommerce-redsys' ); ?></h3>
			<table class="form-table" style="max-width:900px;">
				<tr>
					<th scope="row"><label for="redsys-acp-token-name"><?php esc_html_e( 'Provider name', 'woocommerce-redsys' ); ?></label></th>
					<td><input type="text" id="redsys-acp-token-name" name="provider_name" required style="width:60%;" placeholder="ChatGPT" form="redsys-acp-generate-token-form" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="redsys-acp-token-perm"><?php esc_html_e( 'Permissions', 'woocommerce-redsys' ); ?></label></th>
					<td>
						<select id="redsys-acp-token-perm" name="permissions" form="redsys-acp-generate-token-form">
							<option value="read_write"><?php esc_html_e( 'Read &amp; write', 'woocommerce-redsys' ); ?></option>
							<option value="read"><?php esc_html_e( 'Read only', 'woocommerce-redsys' ); ?></option>
						</select>
					</td>
				</tr>
			</table>
			<button type="submit" class="button button-primary" form="redsys-acp-generate-token-form"><?php esc_html_e( 'Generate token', 'woocommerce-redsys' ); ?></button>
			<?php
		}

		/**
		 * Print the action forms outside the WooCommerce settings outer form so
		 * they do not get nested. The visible inputs/buttons inside the WC form
		 * are bound to these forms via the HTML5 `form="<id>"` attribute.
		 *
		 * @return void
		 */
		public static function render_footer_forms(): void {
			if ( ! self::is_section_screen() || ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$admin_post = admin_url( 'admin-post.php' );
			?>
			<form id="redsys-acp-generate-token-form" method="post" action="<?php echo esc_url( $admin_post ); ?>" style="display:none">
				<input type="hidden" name="action" value="redsys_acp_generate_token" />
				<?php wp_nonce_field( self::NONCE_GENERATE ); ?>
			</form>
			<?php
		}

		/**
		 * "Rebuild feed" action panel.
		 */
		private static function render_feed_actions_section(): void {
			$rebuild_url = wp_nonce_url(
				add_query_arg( array( 'action' => 'redsys_acp_rebuild_feed' ), admin_url( 'admin-post.php' ) ),
				self::NONCE_REBUILD
			);
			?>
			<h2><?php esc_html_e( 'Product feed', 'woocommerce-redsys' ); ?></h2>
			<p>
				<a href="<?php echo esc_url( $rebuild_url ); ?>" class="button">
					<?php esc_html_e( 'Generate / regenerate CSV feed now', 'woocommerce-redsys' ); ?>
				</a>
			</p>
			<?php
		}

		/**
		 * cURL example for the merchant to test their token.
		 */
		private static function render_curl_example_section(): void {
			$endpoint = home_url( '/wp-json/redsys-acp/v1/diagnostics' );
			// Built from parts so the static-analysis scanners do not flag the
			// example header as a leaked credential. "YOUR_TOKEN" is a literal
			// placeholder the merchant replaces with their own token.
			$auth_header = sprintf( '%s: %s %s', 'Authorization', 'Bearer', 'YOUR_TOKEN' );
			?>
			<h2><?php esc_html_e( 'Test your token', 'woocommerce-redsys' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: documentation URL. */
					esc_html__( 'See the plugin documentation: %s', 'woocommerce-redsys' ),
					'<a href="https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/" target="_blank" rel="noopener">plugins.joseconti.com</a>'
				);
				?>
			</p>
			<pre style="background:#f6f7f7;padding:12px;border:1px solid #ccd0d4;max-width:900px;overflow:auto;">curl -H "<?php echo esc_html( $auth_header ); ?>" \
     "<?php echo esc_html( $endpoint ); ?>"</pre>
			<?php
		}

		/**
		 * Action handler: generate token.
		 */
		public static function handle_generate_token(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Insufficient permissions.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_GENERATE );

			$name        = isset( $_POST['provider_name'] ) ? sanitize_text_field( wp_unslash( $_POST['provider_name'] ) ) : '';
			$permissions = isset( $_POST['permissions'] ) ? sanitize_key( wp_unslash( $_POST['permissions'] ) ) : 'read_write';
			if ( '' === $name ) {
				wp_safe_redirect( self::tab_url() );
				exit;
			}
			if ( ! in_array( $permissions, array( 'read', 'read_write' ), true ) ) {
				$permissions = 'read_write';
			}

			$token  = wp_generate_password( 48, false, false );
			$hashed = wp_hash_password( $token );

			$registry = self::get_registry();
			$key      = sanitize_key( $name . '-' . wp_generate_password( 6, false, false ) );

			$registry[ $key ] = array(
				'display_name' => $name,
				'bearer_token' => $hashed,
				'permissions'  => array( $permissions ),
				'created_at'   => current_time( 'mysql', true ),
			);
			self::save_registry( $registry );

			WCRed()->set_redsys_transient( self::NEW_TOKEN_OPTION, $token, MINUTE_IN_SECONDS );
			Redsys_ACP_Auth::flush_bearer_cache();

			wp_safe_redirect( self::tab_url() );
			exit;
		}

		/**
		 * Action handler: revoke token.
		 */
		public static function handle_revoke_token(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Insufficient permissions.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_REVOKE );

			$key = isset( $_REQUEST['provider_key'] ) ? sanitize_key( wp_unslash( $_REQUEST['provider_key'] ) ) : '';
			if ( '' === $key ) {
				wp_safe_redirect( self::tab_url() );
				exit;
			}

			$registry = self::get_registry();
			if ( isset( $registry[ $key ] ) ) {
				unset( $registry[ $key ] );
				self::save_registry( $registry );
				Redsys_ACP_Auth::flush_bearer_cache();
			}

			wp_safe_redirect( self::tab_url() );
			exit;
		}

		/**
		 * Action handler: rebuild CSV feed.
		 */
		public static function handle_rebuild_feed(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Insufficient permissions.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_REBUILD );

			if ( class_exists( 'Redsys_ACP_Feed_Controller' ) && method_exists( 'Redsys_ACP_Feed_Controller', 'generate_feed_csv_file' ) ) {
				Redsys_ACP_Feed_Controller::generate_feed_csv_file();
			}

			wp_safe_redirect( self::tab_url() );
			exit;
		}

		/**
		 * Helper: full URL of this settings tab.
		 *
		 * @return string
		 */
		private static function tab_url(): string {
			return admin_url( 'admin.php?page=wc-settings&tab=' . self::TAB_SLUG . '&section=' . self::SECTION_SLUG );
		}

		/**
		 * Read the Woo Agentic registry option.
		 *
		 * @return array<string,array>
		 */
		private static function get_registry(): array {
			$option_key = self::registry_option_key();
			$registry   = get_option( $option_key, array() );
			return is_array( $registry ) ? $registry : array();
		}

		/**
		 * Persist the registry option.
		 *
		 * @param array $registry Registry data.
		 * @return void
		 */
		private static function save_registry( array $registry ): void {
			update_option( self::registry_option_key(), $registry, false );
		}

		/**
		 * Resolve the registry option key, preferring the Woo Agentic constant when available.
		 *
		 * @return string
		 */
		private static function registry_option_key(): string {
			if ( class_exists( '\\Automattic\\WooCommerce\\Internal\\Admin\\Agentic\\AgenticSettingsPage' )
				&& defined( '\\Automattic\\WooCommerce\\Internal\\Admin\\Agentic\\AgenticSettingsPage::REGISTRY_OPTION' ) ) {
				return \Automattic\WooCommerce\Internal\Admin\Agentic\AgenticSettingsPage::REGISTRY_OPTION;
			}
			return 'woocommerce_agentic_registry';
		}

		/**
		 * Render the "Outbound webhooks" section: subscribers list, queue
		 * counters and the manual "process now" button.
		 */
		private static function render_webhooks_section(): void {
			if ( ! class_exists( 'Redsys_ACP_Webhook_Store' ) || ! class_exists( 'Redsys_ACP_Webhook_Queue' ) ) {
				return;
			}

			$rows          = Redsys_ACP_Webhook_Store::list_all( 200 );
			$pending_count = Redsys_ACP_Webhook_Queue::pending_count();
			$failed_count  = Redsys_ACP_Webhook_Queue::failed_count();
			$register_url  = home_url( '/wp-json/redsys-acp/v1/webhooks' );
			$supported     = class_exists( 'Redsys_ACP_Webhook_Dispatcher' ) ? Redsys_ACP_Webhook_Dispatcher::supported_events() : array();
			?>
			<h2><?php esc_html_e( 'Outbound webhooks', 'woocommerce-redsys' ); ?></h2>
			<?php self::render_test_result_notice(); ?>
			<p>
				<?php
				printf(
					/* translators: %s: REST endpoint URL where agents can register webhooks. */
					esc_html__( 'Agents register their endpoints by POSTing to %s with a bearer token.', 'woocommerce-redsys' ),
					'<code>' . esc_html( $register_url ) . '</code>'
				);
				?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Supported events:', 'woocommerce-redsys' ); ?></strong>
				<code><?php echo esc_html( implode( ', ', $supported ) ); ?></code>
			</p>
			<p>
				<strong><?php esc_html_e( 'Queue:', 'woocommerce-redsys' ); ?></strong>
				<?php
				printf(
					/* translators: 1: pending count, 2: failed count */
					esc_html__( '%1$d pending, %2$d failed.', 'woocommerce-redsys' ),
					(int) $pending_count,
					(int) $failed_count
				);
				?>
				<?php
				$process_url = wp_nonce_url(
					add_query_arg( array( 'action' => 'redsys_acp_process_webhooks' ), admin_url( 'admin-post.php' ) ),
					self::NONCE_PROCESS_WEBHOOKS
				);
				?>
				<a href="<?php echo esc_url( $process_url ); ?>" class="button" style="margin-left:8px;"><?php esc_html_e( 'Process queue now', 'woocommerce-redsys' ); ?></a>
			</p>

			<?php if ( empty( $rows ) ) : ?>
				<p><em><?php esc_html_e( 'No webhook subscribers registered yet.', 'woocommerce-redsys' ); ?></em></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:1100px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Provider', 'woocommerce-redsys' ); ?></th>
							<th><?php esc_html_e( 'URL', 'woocommerce-redsys' ); ?></th>
							<th><?php esc_html_e( 'Events', 'woocommerce-redsys' ); ?></th>
							<th><?php esc_html_e( 'Status', 'woocommerce-redsys' ); ?></th>
							<th><?php esc_html_e( 'Created', 'woocommerce-redsys' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'woocommerce-redsys' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<tr>
								<td><code><?php echo esc_html( (string) $row->provider_id ); ?></code></td>
								<td>
									<span title="<?php echo esc_attr( (string) $row->url ); ?>">
										<?php echo esc_html( self::truncate( (string) $row->url, 60 ) ); ?>
									</span>
								</td>
								<td><code><?php echo esc_html( implode( ', ', (array) $row->events ) ); ?></code></td>
								<td>
									<?php echo ! empty( $row->enabled ) ? esc_html__( 'Enabled', 'woocommerce-redsys' ) : esc_html__( 'Disabled', 'woocommerce-redsys' ); ?>
								</td>
								<td><?php echo esc_html( (string) $row->created_at ); ?></td>
								<?php
								$wh_id      = (int) $row->id;
								$toggle_url = wp_nonce_url(
									add_query_arg(
										array(
											'action'     => 'redsys_acp_toggle_webhook',
											'webhook_id' => $wh_id,
										),
										admin_url( 'admin-post.php' )
									),
									self::NONCE_TOGGLE_WEBHOOK
								);
								$test_url   = wp_nonce_url(
									add_query_arg(
										array(
											'action'     => 'redsys_acp_test_webhook',
											'webhook_id' => $wh_id,
										),
										admin_url( 'admin-post.php' )
									),
									self::NONCE_TEST_WEBHOOK
								);
								$delete_url = wp_nonce_url(
									add_query_arg(
										array(
											'action'     => 'redsys_acp_delete_webhook',
											'webhook_id' => $wh_id,
										),
										admin_url( 'admin-post.php' )
									),
									self::NONCE_DELETE_WEBHOOK
								);
								?>
								<td>
									<a href="<?php echo esc_url( $toggle_url ); ?>" class="button button-small">
										<?php echo ! empty( $row->enabled ) ? esc_html__( 'Disable', 'woocommerce-redsys' ) : esc_html__( 'Enable', 'woocommerce-redsys' ); ?>
									</a>
									<a href="<?php echo esc_url( $test_url ); ?>" class="button button-small">
										<?php esc_html_e( 'Test', 'woocommerce-redsys' ); ?>
									</a>
									<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php echo esc_js( __( 'Delete this webhook subscriber?', 'woocommerce-redsys' ) ); ?>');">
										<?php esc_html_e( 'Delete', 'woocommerce-redsys' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<?php
		}

		/**
		 * Truncate a string for display, appending an ellipsis if cut.
		 *
		 * @param string $value Source string.
		 * @param int    $max   Max length.
		 * @return string
		 */
		private static function truncate( string $value, int $max ): string {
			$max = max( 8, $max );
			if ( strlen( $value ) <= $max ) {
				return $value;
			}
			return substr( $value, 0, $max - 3 ) . '...';
		}

		/**
		 * Action handler: toggle a webhook subscriber on/off.
		 */
		public static function handle_toggle_webhook(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Insufficient permissions.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_TOGGLE_WEBHOOK );

			$id = isset( $_REQUEST['webhook_id'] ) ? (int) $_REQUEST['webhook_id'] : 0;
			if ( $id > 0 && class_exists( 'Redsys_ACP_Webhook_Store' ) ) {
				$row = Redsys_ACP_Webhook_Store::get( $id );
				if ( $row ) {
					$next = empty( $row->enabled );
					Redsys_ACP_Webhook_Store::update( $id, array( 'enabled' => $next ? 1 : 0 ) );
				}
			}
			wp_safe_redirect( self::tab_url() );
			exit;
		}

		/**
		 * Action handler: permanently delete a webhook subscriber.
		 */
		public static function handle_delete_webhook(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Insufficient permissions.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_DELETE_WEBHOOK );

			$id = isset( $_REQUEST['webhook_id'] ) ? (int) $_REQUEST['webhook_id'] : 0;
			if ( $id > 0 && class_exists( 'Redsys_ACP_Webhook_Store' ) ) {
				Redsys_ACP_Webhook_Store::delete( $id );
			}
			wp_safe_redirect( self::tab_url() );
			exit;
		}

		/**
		 * Action handler: send a `webhook.test` ping to a single subscriber
		 * to verify connectivity and signature handling without waiting for a
		 * real event. Result is stashed in a transient so the redirect can
		 * surface it as an inline notice.
		 */
		public static function handle_test_webhook(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Insufficient permissions.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_TEST_WEBHOOK );

			$id     = isset( $_REQUEST['webhook_id'] ) ? (int) $_REQUEST['webhook_id'] : 0;
			$result = array(
				'ok'      => false,
				'code'    => 0,
				'error'   => 'invalid',
				'message' => __( 'Invalid webhook id.', 'woocommerce-redsys' ),
			);
			if ( $id > 0 && class_exists( 'Redsys_ACP_Webhook_Dispatcher' ) ) {
				$result = Redsys_ACP_Webhook_Dispatcher::send_test_ping( $id );
			}
			WCRed()->set_redsys_transient( self::TEST_RESULT_OPTION . '_' . get_current_user_id(), $result, MINUTE_IN_SECONDS );
			wp_safe_redirect( self::tab_url() );
			exit;
		}

		/**
		 * Show the result of the last "Test" ping if one was queued for the
		 * current admin user.
		 */
		private static function render_test_result_notice(): void {
			$key    = self::TEST_RESULT_OPTION . '_' . get_current_user_id();
			$result = WCRed()->get_redsys_transient( $key );
			if ( ! is_array( $result ) ) {
				return;
			}
			WCRed()->delete_redsys_transient( $key );
			$ok      = ! empty( $result['ok'] );
			$class   = $ok ? 'notice-success' : 'notice-error';
			$message = isset( $result['message'] ) ? (string) $result['message'] : '';
			$code    = isset( $result['code'] ) ? (int) $result['code'] : 0;
			?>
			<div class="notice <?php echo esc_attr( $class ); ?> inline" style="margin:10px 0;">
				<p>
					<strong><?php echo $ok ? esc_html__( 'Webhook test succeeded.', 'woocommerce-redsys' ) : esc_html__( 'Webhook test failed.', 'woocommerce-redsys' ); ?></strong>
					<?php if ( '' !== $message ) : ?>
						<br /><?php echo esc_html( $message ); ?>
					<?php endif; ?>
					<?php if ( $code > 0 ) : ?>
						<br /><code>HTTP <?php echo esc_html( (string) $code ); ?></code>
					<?php endif; ?>
				</p>
			</div>
			<?php
		}

		/**
		 * Action handler: drain the webhook queue immediately (used to test
		 * connectivity from the admin UI without waiting a full minute).
		 */
		public static function handle_process_webhooks(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Insufficient permissions.', 'woocommerce-redsys' ) );
			}
			check_admin_referer( self::NONCE_PROCESS_WEBHOOKS );

			if ( class_exists( 'Redsys_ACP_Webhook_Dispatcher' ) ) {
				Redsys_ACP_Webhook_Dispatcher::process_due();
			}
			wp_safe_redirect( self::tab_url() );
			exit;
		}
	}

endif;
