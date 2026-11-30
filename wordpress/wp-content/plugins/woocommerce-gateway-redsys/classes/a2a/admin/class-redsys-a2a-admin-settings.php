<?php
/**
 * Admin settings UI for the A2A surface.
 *
 * Rendered inside the existing "Agentic Commerce" subsection of the
 * "Redsys Advanced" WooCommerce settings tab, beneath the ACP and UCP
 * blocks, so the merchant manages the three agentic protocols from one
 * screen. This class never registers a top-level admin page on its own;
 * `Redsys_Advanced_Settings::settings_tab()` dispatches the render and
 * `::save_settings()` dispatches the save when the subsection is active.
 *
 * Internal nav uses a `a2a_panel` query var that switches between four
 * panels:
 *
 *   - Estado/Diagnóstico — feature toggle, db version, tables present.
 *   - Clientes — create / revoke / rotate-bearer of A2A clients.
 *   - Límites & modos — `redsys_a2a_limits` and `redsys_a2a_enabled_modes`.
 *   - Confirmaciones — list and approve tasks parked in `input-required`
 *     for sensitive skills (refund_payment, recurrent_charge).
 *
 * Every mutating action goes through a dedicated `admin_post_*` handler
 * with a check_admin_referer nonce and the `manage_woocommerce`
 * capability gate. The main settings form (Estado / Límites & modos)
 * saves through `save()` under the WooCommerce settings nonce.
 *
 * One-time secret display: a freshly created or rotated bearer token is
 * stashed in `redsys_a2a_last_created_secret` and rendered once on the
 * next page load, then deleted, mirroring the UCP convention.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Admin_Settings' ) ) :

	/**
	 * Class Redsys_A2A_Admin_Settings
	 */
	final class Redsys_A2A_Admin_Settings {

		const NONCE_CREATE_CLIENT = 'redsys_a2a_create_client';
		const NONCE_REVOKE_CLIENT = 'redsys_a2a_revoke_client';
		const NONCE_ROTATE_BEARER = 'redsys_a2a_rotate_bearer';
		const NONCE_CONFIRM_TASK  = 'redsys_a2a_confirm_task';
		const NEW_SECRET_OPTION   = 'redsys_a2a_last_created_secret';
		const LAST_NOTICE_OPTION  = 'redsys_a2a_last_admin_notice';
		const PANEL_QUERY_VAR     = 'a2a_panel';

		/**
		 * Idempotent registration flag.
		 *
		 * @var bool
		 */
		private static $registered = false;

		/**
		 * Wire the admin_post handlers. Idempotent. Safe to call on every
		 * `admin_init`.
		 *
		 * @return void
		 */
		public static function init(): void {
			if ( self::$registered ) {
				return;
			}
			self::$registered = true;

			add_action( 'admin_post_redsys_a2a_create_client', array( __CLASS__, 'handle_create_client' ) );
			add_action( 'admin_post_redsys_a2a_revoke_client', array( __CLASS__, 'handle_revoke_client' ) );
			add_action( 'admin_post_redsys_a2a_rotate_bearer', array( __CLASS__, 'handle_rotate_bearer' ) );
			add_action( 'admin_post_redsys_a2a_confirm_task', array( __CLASS__, 'handle_confirm_task' ) );
		}

		// -----------------------------------------------------------------
		// Top-level dispatch.
		// -----------------------------------------------------------------

		/**
		 * Render the A2A block inside the Agentic Commerce subsection.
		 *
		 * @return void
		 */
		public static function render(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				return;
			}

			$panel = self::current_panel();

			self::render_admin_notice();
			self::render_new_secret_notice();

			echo '<h2>' . esc_html__( 'A2A (Agent2Agent)', 'woocommerce-redsys' ) . '</h2>';
			echo '<p>' . esc_html__( 'Manage the Agent2Agent surface: clients, ceilings, exposed payment modes, and confirmation of sensitive operations parked in input-required.', 'woocommerce-redsys' ) . '</p>';

			self::render_panel_nav( $panel );

			echo '<div class="redsys-a2a-panel" style="margin-top:12px;">';
			switch ( $panel ) {
				case 'clientes':
					self::render_panel_clients();
					break;
				case 'limites':
					self::render_panel_limits();
					break;
				case 'confirmaciones':
					self::render_panel_confirmations();
					break;
				case 'estado':
				default:
					self::render_panel_estado();
			}
			echo '</div>';
		}

		/**
		 * Persist the options edited from the Estado and Límites panels.
		 * Called by `Redsys_Advanced_Settings::save_settings()` under the
		 * `woocommerce-settings` nonce when the Agentic Commerce
		 * subsection is active.
		 *
		 * @return void
		 */
		public static function save(): void {
			// `Redsys_Advanced_Settings::save_settings()` has already run
			// `check_admin_referer( 'woocommerce-settings' )` before it
			// delegated here; re-run it so phpcs sees a verification step
			// in this scope before any $_POST read. The call is idempotent.
			check_admin_referer( 'woocommerce-settings' );

			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				return;
			}

			// Estado panel: master toggle + retention.
			if ( isset( $_POST['redsys_a2a_enabled_submit'] ) ) {
				$enabled_raw = isset( $_POST['redsys_a2a_enabled'] ) ? sanitize_key( wp_unslash( (string) $_POST['redsys_a2a_enabled'] ) ) : '';
				update_option( 'redsys_a2a_enabled', 'yes' === $enabled_raw ? 'yes' : 'no' );

				$tasks = isset( $_POST['redsys_a2a_task_retention_days'] ) ? max( 1, absint( $_POST['redsys_a2a_task_retention_days'] ) ) : 90;
				$audit = isset( $_POST['redsys_a2a_audit_retention_days'] ) ? max( 1, absint( $_POST['redsys_a2a_audit_retention_days'] ) ) : 180;
				update_option( 'redsys_a2a_task_retention_days', $tasks );
				update_option( 'redsys_a2a_audit_retention_days', $audit );

				self::set_notice( 'updated', __( 'A2A status updated.', 'woocommerce-redsys' ) );
			}

			// Límites & modos panel.
			if ( isset( $_POST['redsys_a2a_limits_submit'] ) ) {
				self::save_modes_from_post();
				self::save_limits_from_post();
				self::set_notice( 'updated', __( 'A2A limits and modes updated.', 'woocommerce-redsys' ) );
			}
		}

		// -----------------------------------------------------------------
		// Panel renderers.
		// -----------------------------------------------------------------

		/**
		 * Render the Estado / Diagnóstico panel.
		 *
		 * @return void
		 */
		private static function render_panel_estado(): void {
			$enabled         = get_option( 'redsys_a2a_enabled', 'no' );
			$db_version      = (string) get_option( 'redsys_a2a_db_version', '0' );
			$task_retention  = (int) get_option( 'redsys_a2a_task_retention_days', 90 );
			$audit_retention = (int) get_option( 'redsys_a2a_audit_retention_days', 180 );

			$tables = array(
				'redsys_a2a_clients'      => self::table_exists( Redsys_A2A_Installer::clients_table() ),
				'redsys_a2a_tasks'        => self::table_exists( Redsys_A2A_Installer::tasks_table() ),
				'redsys_a2a_audit_log'    => self::table_exists( Redsys_A2A_Installer::audit_log_table() ),
				'redsys_a2a_rate_buckets' => self::table_exists( Redsys_A2A_Installer::rate_buckets_table() ),
			);

			$action_url = self::admin_url_for_panel( 'estado' );

			echo '<form method="post" action="' . esc_url( $action_url ) . '">';
			wp_nonce_field( 'woocommerce-settings' );

			echo '<table class="form-table" role="presentation"><tbody>';

			echo '<tr><th scope="row">' . esc_html__( 'A2A enabled', 'woocommerce-redsys' ) . '</th><td>';
			echo '<label><input type="checkbox" name="redsys_a2a_enabled" value="yes" ' . checked( 'yes', $enabled, false ) . ' /> ';
			esc_html_e( 'Accept Agent2Agent traffic on this site.', 'woocommerce-redsys' );
			echo '</label>';
			echo '<p class="description">' . esc_html__( 'When off, every A2A endpoint returns a service-unavailable error. The Agent Card remains visible at /.well-known/agent-card.json so discovery still works.', 'woocommerce-redsys' ) . '</p>';
			echo '</td></tr>';

			echo '<tr><th scope="row">' . esc_html__( 'Task retention (days)', 'woocommerce-redsys' ) . '</th><td>';
			echo '<input type="number" min="1" name="redsys_a2a_task_retention_days" value="' . esc_attr( (string) $task_retention ) . '" />';
			echo '<p class="description">' . esc_html__( 'How long terminal tasks (completed / failed / canceled) are kept before the hourly cron prunes them.', 'woocommerce-redsys' ) . '</p>';
			echo '</td></tr>';

			echo '<tr><th scope="row">' . esc_html__( 'Audit retention (days)', 'woocommerce-redsys' ) . '</th><td>';
			echo '<input type="number" min="1" name="redsys_a2a_audit_retention_days" value="' . esc_attr( (string) $audit_retention ) . '" />';
			echo '<p class="description">' . esc_html__( 'How long audit log rows are kept.', 'woocommerce-redsys' ) . '</p>';
			echo '</td></tr>';

			echo '<tr><th scope="row">' . esc_html__( 'Schema version', 'woocommerce-redsys' ) . '</th><td><code>' . esc_html( $db_version ) . '</code></td></tr>';

			echo '<tr><th scope="row">' . esc_html__( 'Tables', 'woocommerce-redsys' ) . '</th><td><ul style="margin:0;">';
			foreach ( $tables as $name => $present ) {
				echo '<li><code>' . esc_html( $name ) . '</code> — ' . ( $present ? esc_html__( 'present', 'woocommerce-redsys' ) : '<strong>' . esc_html__( 'missing', 'woocommerce-redsys' ) . '</strong>' ) . '</li>';
			}
			echo '</ul><p class="description">' . esc_html__( 'Missing tables are recreated on the next request that needs them (self-healing).', 'woocommerce-redsys' ) . '</p></td></tr>';

			echo '</tbody></table>';

			echo '<p class="submit"><button type="submit" name="redsys_a2a_enabled_submit" value="1" class="button-primary">' . esc_html__( 'Save status', 'woocommerce-redsys' ) . '</button></p>';
			echo '</form>';
		}

		/**
		 * Render the Clientes panel: list + create form + per-row actions.
		 *
		 * @return void
		 */
		private static function render_panel_clients(): void {
			if ( ! class_exists( 'Redsys_A2A_Clients_Store' ) ) {
				echo '<p>' . esc_html__( 'Clients store unavailable.', 'woocommerce-redsys' ) . '</p>';
				return;
			}
			$clients = Redsys_A2A_Clients_Store::list_all( true );

			echo '<h3>' . esc_html__( 'Registered clients', 'woocommerce-redsys' ) . '</h3>';

			echo '<table class="widefat striped">';
			echo '<thead><tr>';
			echo '<th>' . esc_html__( 'Name', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'UUID', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Auth', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Scopes', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Status', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Actions', 'woocommerce-redsys' ) . '</th>';
			echo '</tr></thead><tbody>';

			if ( empty( $clients ) ) {
				echo '<tr><td colspan="6"><em>' . esc_html__( 'No A2A clients registered yet.', 'woocommerce-redsys' ) . '</em></td></tr>';
			} else {
				foreach ( $clients as $client ) {
					self::render_client_row( $client );
				}
			}
			echo '</tbody></table>';

			self::render_client_create_form();
		}

		/**
		 * Render one client row in the clients table.
		 *
		 * @param object $client Client row from the store.
		 * @return void
		 */
		private static function render_client_row( object $client ): void {
			$revoked = null !== $client->revoked_at;
			$scopes  = Redsys_A2A_Clients_Store::scopes_of( $client );

			echo '<tr>';
			echo '<td>' . esc_html( (string) $client->display_name ) . '</td>';
			echo '<td><code>' . esc_html( (string) $client->client_uuid ) . '</code></td>';
			echo '<td>' . esc_html( (string) $client->auth_type ) . '</td>';
			echo '<td>' . esc_html( implode( ', ', $scopes ) ) . '</td>';
			echo '<td>' . ( $revoked ? '<strong>' . esc_html__( 'revoked', 'woocommerce-redsys' ) . '</strong>' : esc_html__( 'active', 'woocommerce-redsys' ) ) . '</td>';
			echo '<td>';
			if ( ! $revoked ) {
				$revoke_url = admin_url( 'admin-post.php' );
				echo '<form method="post" action="' . esc_url( $revoke_url ) . '" style="display:inline-block;margin-right:6px;">';
				echo '<input type="hidden" name="action" value="redsys_a2a_revoke_client" />';
				echo '<input type="hidden" name="client_uuid" value="' . esc_attr( (string) $client->client_uuid ) . '" />';
				wp_nonce_field( self::NONCE_REVOKE_CLIENT );
				echo '<button type="submit" class="button button-secondary" onclick="return confirm(\'' . esc_js( __( 'Revoke this client?', 'woocommerce-redsys' ) ) . '\');">' . esc_html__( 'Revoke', 'woocommerce-redsys' ) . '</button>';
				echo '</form>';

				if ( 'bearer' === (string) $client->auth_type ) {
					echo '<form method="post" action="' . esc_url( $revoke_url ) . '" style="display:inline-block;">';
					echo '<input type="hidden" name="action" value="redsys_a2a_rotate_bearer" />';
					echo '<input type="hidden" name="client_uuid" value="' . esc_attr( (string) $client->client_uuid ) . '" />';
					wp_nonce_field( self::NONCE_ROTATE_BEARER );
					echo '<button type="submit" class="button" onclick="return confirm(\'' . esc_js( __( 'Rotate the bearer token? The old token stops working immediately.', 'woocommerce-redsys' ) ) . '\');">' . esc_html__( 'Rotate token', 'woocommerce-redsys' ) . '</button>';
					echo '</form>';
				}
			} else {
				echo '<em>' . esc_html__( 'no actions', 'woocommerce-redsys' ) . '</em>';
			}
			echo '</td>';
			echo '</tr>';
		}

		/**
		 * Render the "new client" form below the clients table.
		 *
		 * @return void
		 */
		private static function render_client_create_form(): void {
			$action_url   = admin_url( 'admin-post.php' );
			$known_scopes = self::known_scopes();

			echo '<h3 style="margin-top:24px;">' . esc_html__( 'Register a new client', 'woocommerce-redsys' ) . '</h3>';
			echo '<form method="post" action="' . esc_url( $action_url ) . '">';
			echo '<input type="hidden" name="action" value="redsys_a2a_create_client" />';
			wp_nonce_field( self::NONCE_CREATE_CLIENT );

			echo '<table class="form-table" role="presentation"><tbody>';

			echo '<tr><th><label for="redsys_a2a_display_name">' . esc_html__( 'Display name', 'woocommerce-redsys' ) . '</label></th><td>';
			echo '<input type="text" id="redsys_a2a_display_name" name="display_name" class="regular-text" required />';
			echo '</td></tr>';

			echo '<tr><th>' . esc_html__( 'Auth type', 'woocommerce-redsys' ) . '</th><td>';
			echo '<label><input type="radio" name="auth_type" value="oauth" checked /> ' . esc_html__( 'OAuth (UCP authorization server)', 'woocommerce-redsys' ) . '</label><br />';
			echo '<label><input type="radio" name="auth_type" value="bearer" /> ' . esc_html__( 'Sandbox bearer (testing only — requires WP_DEBUG)', 'woocommerce-redsys' ) . '</label>';
			echo '</td></tr>';

			echo '<tr><th><label for="redsys_a2a_oauth_client_id">' . esc_html__( 'OAuth client_id', 'woocommerce-redsys' ) . '</label></th><td>';
			echo '<input type="text" id="redsys_a2a_oauth_client_id" name="oauth_client_id" class="regular-text" placeholder="a2a_…" />';
			echo '<p class="description">' . esc_html__( 'Only when Auth type is OAuth. Must start with a2a_.', 'woocommerce-redsys' ) . '</p>';
			echo '</td></tr>';

			echo '<tr><th>' . esc_html__( 'Scopes', 'woocommerce-redsys' ) . '</th><td>';
			foreach ( $known_scopes as $scope ) {
				echo '<label style="display:block;"><input type="checkbox" name="scopes[]" value="' . esc_attr( $scope ) . '" /> <code>' . esc_html( $scope ) . '</code></label>';
			}
			echo '</td></tr>';

			echo '<tr><th><label for="redsys_a2a_ip_whitelist">' . esc_html__( 'IP whitelist', 'woocommerce-redsys' ) . '</label></th><td>';
			echo '<textarea id="redsys_a2a_ip_whitelist" name="ip_whitelist" rows="2" class="large-text" placeholder="203.0.113.4&#10;198.51.100.0/24"></textarea>';
			echo '<p class="description">' . esc_html__( 'One IP or CIDR per line. Empty means no restriction.', 'woocommerce-redsys' ) . '</p>';
			echo '</td></tr>';

			echo '<tr><th><label for="redsys_a2a_hours_window">' . esc_html__( 'Hours window (UTC)', 'woocommerce-redsys' ) . '</label></th><td>';
			echo '<input type="text" id="redsys_a2a_hours_window" name="hours_window" class="regular-text" placeholder="08:00-20:00" />';
			echo '<p class="description">' . esc_html__( 'Format HH:MM-HH:MM. Wraps midnight when start > end. Empty means all day.', 'woocommerce-redsys' ) . '</p>';
			echo '</td></tr>';

			echo '<tr><th><label for="redsys_a2a_expires_at">' . esc_html__( 'Expires at (UTC)', 'woocommerce-redsys' ) . '</label></th><td>';
			echo '<input type="text" id="redsys_a2a_expires_at" name="expires_at" class="regular-text" placeholder="2027-01-01 00:00:00" />';
			echo '</td></tr>';

			echo '</tbody></table>';
			echo '<p class="submit"><button type="submit" class="button button-primary">' . esc_html__( 'Create client', 'woocommerce-redsys' ) . '</button></p>';
			echo '</form>';
		}

		/**
		 * Render the Límites & modos panel.
		 *
		 * @return void
		 */
		private static function render_panel_limits(): void {
			$action_url = self::admin_url_for_panel( 'limites' );
			$config     = Redsys_A2A_Limits::config();
			$modes      = Redsys_A2A_Redsys_Bridge::enabled_modes();

			$max_amount = isset( $config['max_amount'] ) && is_array( $config['max_amount'] ) ? $config['max_amount'] : array();
			$sensitive  = isset( $config['sensitive_threshold'] ) && is_array( $config['sensitive_threshold'] ) ? $config['sensitive_threshold'] : array();

			echo '<form method="post" action="' . esc_url( $action_url ) . '">';
			wp_nonce_field( 'woocommerce-settings' );

			echo '<h3>' . esc_html__( 'Exposed payment modes', 'woocommerce-redsys' ) . '</h3>';
			echo '<p>';
			foreach ( array( 'redirect', 'insite', 'bizum' ) as $mode ) {
				echo '<label style="margin-right:18px;"><input type="checkbox" name="redsys_a2a_modes[]" value="' . esc_attr( $mode ) . '" ';
				checked( true, in_array( $mode, $modes, true ) );
				echo ' /> <code>' . esc_html( $mode ) . '</code></label>';
			}
			echo '</p>';

			echo '<h3>' . esc_html__( 'Hard ceilings — max_amount (cents, 0 = no cap)', 'woocommerce-redsys' ) . '</h3>';
			echo '<table class="form-table" role="presentation"><tbody>';
			foreach ( self::operation_skills() as $op ) {
				$val = isset( $max_amount[ $op ] ) ? (int) $max_amount[ $op ] : 0;
				echo '<tr><th><label for="max_amount_' . esc_attr( $op ) . '"><code>' . esc_html( $op ) . '</code></label></th><td>';
				echo '<input type="number" min="0" id="max_amount_' . esc_attr( $op ) . '" name="redsys_a2a_max_amount[' . esc_attr( $op ) . ']" value="' . esc_attr( (string) $val ) . '" />';
				echo '</td></tr>';
			}
			echo '</tbody></table>';

			echo '<h3>' . esc_html__( 'Sensitivity thresholds — sensitive_threshold (cents, 0 = never sensitive)', 'woocommerce-redsys' ) . '</h3>';
			echo '<p class="description">' . esc_html__( 'Operations above the threshold are parked at input-required for admin confirmation.', 'woocommerce-redsys' ) . '</p>';
			echo '<table class="form-table" role="presentation"><tbody>';
			foreach ( array( 'refund_payment', 'recurrent_charge' ) as $op ) {
				$val = isset( $sensitive[ $op ] ) ? (int) $sensitive[ $op ] : 0;
				echo '<tr><th><label for="sens_' . esc_attr( $op ) . '"><code>' . esc_html( $op ) . '</code></label></th><td>';
				echo '<input type="number" min="0" id="sens_' . esc_attr( $op ) . '" name="redsys_a2a_sensitive[' . esc_attr( $op ) . ']" value="' . esc_attr( (string) $val ) . '" />';
				echo '</td></tr>';
			}
			echo '</tbody></table>';

			echo '<p class="submit"><button type="submit" name="redsys_a2a_limits_submit" value="1" class="button-primary">' . esc_html__( 'Save limits & modes', 'woocommerce-redsys' ) . '</button></p>';
			echo '</form>';
		}

		/**
		 * Render the Confirmaciones panel: list every task awaiting human
		 * approval for refund_payment / recurrent_charge.
		 *
		 * @return void
		 */
		private static function render_panel_confirmations(): void {
			$tasks = Redsys_A2A_Task_Store::list_input_required_for_skills(
				Redsys_A2A_Admin_Confirmer::confirmable_skills(),
				50
			);

			echo '<h3>' . esc_html__( 'Operations awaiting confirmation', 'woocommerce-redsys' ) . '</h3>';

			if ( empty( $tasks ) ) {
				echo '<p><em>' . esc_html__( 'No tasks awaiting confirmation.', 'woocommerce-redsys' ) . '</em></p>';
				return;
			}

			$action_url = admin_url( 'admin-post.php' );

			echo '<table class="widefat striped">';
			echo '<thead><tr>';
			echo '<th>' . esc_html__( 'Skill', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Task', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'WC order', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Detail', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Submitted', 'woocommerce-redsys' ) . '</th>';
			echo '<th>' . esc_html__( 'Action', 'woocommerce-redsys' ) . '</th>';
			echo '</tr></thead><tbody>';

			foreach ( $tasks as $task ) {
				$artifacts = Redsys_A2A_Task_Store::artifacts_of( $task );
				$detail    = isset( $artifacts['confirmation_required'] ) && is_array( $artifacts['confirmation_required'] )
					? $artifacts['confirmation_required']
					: array();
				$amount    = isset( $detail['amount'] ) ? (int) $detail['amount'] : 0;
				$currency  = isset( $detail['currency'] ) ? (string) $detail['currency'] : '';
				$reason    = isset( $detail['reason'] ) ? (string) $detail['reason'] : '';

				echo '<tr>';
				echo '<td><code>' . esc_html( (string) $task->skill_id ) . '</code></td>';
				echo '<td><code>' . esc_html( (string) $task->task_id ) . '</code></td>';
				echo '<td>' . ( $task->wc_order_id ? esc_html( (string) (int) $task->wc_order_id ) : '—' ) . '</td>';
				echo '<td>' . esc_html( number_format( $amount / 100, 2 ) . ' ' . $currency ) . ( '' !== $reason ? '<br /><small>' . esc_html( $reason ) . '</small>' : '' ) . '</td>';
				echo '<td>' . esc_html( (string) $task->created_at ) . '</td>';
				echo '<td>';
				echo '<form method="post" action="' . esc_url( $action_url ) . '" style="display:inline;">';
				echo '<input type="hidden" name="action" value="redsys_a2a_confirm_task" />';
				echo '<input type="hidden" name="task_id" value="' . esc_attr( (string) $task->task_id ) . '" />';
				wp_nonce_field( self::NONCE_CONFIRM_TASK );
				$btn_label = ( 'refund_payment' === (string) $task->skill_id )
					? sprintf( /* translators: %d: WooCommerce order id. */ __( 'Confirm refund #%d', 'woocommerce-redsys' ), (int) $task->wc_order_id )
					: __( 'Confirm recurrent charge', 'woocommerce-redsys' );
				echo '<button type="submit" class="button button-primary" onclick="return confirm(\'' . esc_js( __( 'Execute this operation now? Money will move.', 'woocommerce-redsys' ) ) . '\');">' . esc_html( $btn_label ) . '</button>';
				echo '</form>';
				echo '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		}

		// -----------------------------------------------------------------
		// Action handlers.
		// -----------------------------------------------------------------

		/**
		 * Handle `POST admin-post.php?action=redsys_a2a_create_client`.
		 *
		 * @return void
		 */
		public static function handle_create_client(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_die( esc_html__( 'You do not have permission to manage A2A.', 'woocommerce-redsys' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( self::NONCE_CREATE_CLIENT );

			$display_name     = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['display_name'] ) ) : '';
			$auth_type        = isset( $_POST['auth_type'] ) ? sanitize_key( wp_unslash( (string) $_POST['auth_type'] ) ) : 'oauth';
			$oauth_client_id  = isset( $_POST['oauth_client_id'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['oauth_client_id'] ) ) : '';
			$scopes           = isset( $_POST['scopes'] ) && is_array( $_POST['scopes'] )
				? map_deep( wp_unslash( $_POST['scopes'] ), 'sanitize_text_field' )
				: array();
			$ip_whitelist_raw = isset( $_POST['ip_whitelist'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['ip_whitelist'] ) ) : '';
			$ip_whitelist     = '' === $ip_whitelist_raw
				? array()
				: array_values( array_filter( array_map( 'trim', preg_split( "/\r?\n/", $ip_whitelist_raw ) ) ) );
			$hours_window     = isset( $_POST['hours_window'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['hours_window'] ) ) : '';
			$expires_at       = isset( $_POST['expires_at'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['expires_at'] ) ) : '';

			if ( '' === $display_name ) {
				self::set_notice( 'error', __( 'Display name is required.', 'woocommerce-redsys' ) );
				self::redirect_to_panel( 'clientes' );
				return;
			}

			$created = Redsys_A2A_Clients_Store::create(
				array(
					'display_name'    => $display_name,
					'auth_type'       => $auth_type,
					'scopes'          => $scopes,
					'oauth_client_id' => '' === $oauth_client_id ? null : $oauth_client_id,
					'ip_whitelist'    => array_values( $ip_whitelist ),
					'hours_window'    => '' === $hours_window ? null : $hours_window,
					'expires_at'      => '' === $expires_at ? null : $expires_at,
					'created_by'      => get_current_user_id(),
				)
			);

			if ( ! empty( $created['bearer'] ) ) {
				update_option(
					self::NEW_SECRET_OPTION,
					array(
						'client_uuid' => (string) $created['client']->client_uuid,
						'bearer'      => (string) $created['bearer'],
						'kind'        => 'created',
					),
					false
				);
			}

			self::set_notice( 'updated', __( 'A2A client created.', 'woocommerce-redsys' ) );
			self::redirect_to_panel( 'clientes' );
		}

		/**
		 * Handle revoke.
		 *
		 * @return void
		 */
		public static function handle_revoke_client(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_die( esc_html__( 'You do not have permission to manage A2A.', 'woocommerce-redsys' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( self::NONCE_REVOKE_CLIENT );

			$uuid = isset( $_POST['client_uuid'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['client_uuid'] ) ) : '';
			if ( '' === $uuid ) {
				self::set_notice( 'error', __( 'Client UUID is required.', 'woocommerce-redsys' ) );
				self::redirect_to_panel( 'clientes' );
				return;
			}
			$ok = Redsys_A2A_Clients_Store::revoke( $uuid );
			self::set_notice( $ok ? 'updated' : 'error', $ok ? __( 'A2A client revoked.', 'woocommerce-redsys' ) : __( 'Could not revoke (already revoked?).', 'woocommerce-redsys' ) );
			self::redirect_to_panel( 'clientes' );
		}

		/**
		 * Handle rotate.
		 *
		 * @return void
		 */
		public static function handle_rotate_bearer(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_die( esc_html__( 'You do not have permission to manage A2A.', 'woocommerce-redsys' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( self::NONCE_ROTATE_BEARER );

			$uuid = isset( $_POST['client_uuid'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['client_uuid'] ) ) : '';
			if ( '' === $uuid ) {
				self::set_notice( 'error', __( 'Client UUID is required.', 'woocommerce-redsys' ) );
				self::redirect_to_panel( 'clientes' );
				return;
			}
			$new_bearer = Redsys_A2A_Clients_Store::rotate_bearer( $uuid );
			if ( null === $new_bearer ) {
				self::set_notice( 'error', __( 'Could not rotate the bearer (client revoked or not a bearer client).', 'woocommerce-redsys' ) );
				self::redirect_to_panel( 'clientes' );
				return;
			}

			update_option(
				self::NEW_SECRET_OPTION,
				array(
					'client_uuid' => $uuid,
					'bearer'      => $new_bearer,
					'kind'        => 'rotated',
				),
				false
			);

			self::set_notice( 'updated', __( 'Bearer token rotated. The previous token stops working immediately.', 'woocommerce-redsys' ) );
			self::redirect_to_panel( 'clientes' );
		}

		/**
		 * Handle confirm a parked task.
		 *
		 * @return void
		 */
		public static function handle_confirm_task(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_die( esc_html__( 'You do not have permission to manage A2A.', 'woocommerce-redsys' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( self::NONCE_CONFIRM_TASK );

			$task_id = isset( $_POST['task_id'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['task_id'] ) ) : '';
			if ( '' === $task_id ) {
				self::set_notice( 'error', __( 'Task id is required.', 'woocommerce-redsys' ) );
				self::redirect_to_panel( 'confirmaciones' );
				return;
			}

			$result = Redsys_A2A_Admin_Confirmer::confirm_task( $task_id, get_current_user_id() );
			self::set_notice( $result['ok'] ? 'updated' : 'error', (string) $result['message'] );
			self::redirect_to_panel( 'confirmaciones' );
		}

		// -----------------------------------------------------------------
		// Save helpers.
		// -----------------------------------------------------------------

		/**
		 * Persist the modes form input as `redsys_a2a_enabled_modes`.
		 *
		 * @return void
		 */
		private static function save_modes_from_post(): void {
			check_admin_referer( 'woocommerce-settings' );

			$raw     = isset( $_POST['redsys_a2a_modes'] ) && is_array( $_POST['redsys_a2a_modes'] )
				? map_deep( wp_unslash( $_POST['redsys_a2a_modes'] ), 'sanitize_key' )
				: array();
			$allowed = array( 'redirect', 'insite', 'bizum' );
			$modes   = array_values( array_intersect( $raw, $allowed ) );
			if ( empty( $modes ) ) {
				$modes = array( 'redirect' );
			}
			update_option( 'redsys_a2a_enabled_modes', $modes );
		}

		/**
		 * Persist the max_amount and sensitive_threshold maps under the
		 * single `redsys_a2a_limits` option, preserving any other keys
		 * the option may carry (frequency, aggregate_24h_cents, etc.).
		 *
		 * @return void
		 */
		private static function save_limits_from_post(): void {
			check_admin_referer( 'woocommerce-settings' );

			$current = get_option( 'redsys_a2a_limits', array() );
			$current = is_array( $current ) ? $current : array();

			$max_raw = isset( $_POST['redsys_a2a_max_amount'] ) && is_array( $_POST['redsys_a2a_max_amount'] )
				? map_deep( wp_unslash( $_POST['redsys_a2a_max_amount'] ), 'absint' )
				: array();
			$max_map = array();
			foreach ( self::operation_skills() as $op ) {
				$max_map[ $op ] = isset( $max_raw[ $op ] ) ? (int) $max_raw[ $op ] : 0;
			}

			$sens_raw = isset( $_POST['redsys_a2a_sensitive'] ) && is_array( $_POST['redsys_a2a_sensitive'] )
				? map_deep( wp_unslash( $_POST['redsys_a2a_sensitive'] ), 'absint' )
				: array();
			$sens_map = array();
			foreach ( array( 'refund_payment', 'recurrent_charge' ) as $op ) {
				$sens_map[ $op ] = isset( $sens_raw[ $op ] ) ? (int) $sens_raw[ $op ] : 0;
			}

			$current['max_amount']          = $max_map;
			$current['sensitive_threshold'] = $sens_map;

			update_option( 'redsys_a2a_limits', $current );
		}

		// -----------------------------------------------------------------
		// Small helpers.
		// -----------------------------------------------------------------

		/**
		 * Stash a notice for the next admin page load.
		 *
		 * @param string $kind    'updated' or 'error'.
		 * @param string $message Human-readable message.
		 * @return void
		 */
		private static function set_notice( string $kind, string $message ): void {
			update_option(
				self::LAST_NOTICE_OPTION,
				array(
					'kind'    => 'error' === $kind ? 'error' : 'updated',
					'message' => $message,
				),
				false
			);
		}

		/**
		 * Render and drop the stashed notice.
		 *
		 * @return void
		 */
		private static function render_admin_notice(): void {
			$notice = get_option( self::LAST_NOTICE_OPTION, null );
			if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
				return;
			}
			delete_option( self::LAST_NOTICE_OPTION );
			$class = 'error' === ( $notice['kind'] ?? '' ) ? 'notice notice-error' : 'notice notice-success';
			echo '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( (string) $notice['message'] ) . '</p></div>';
		}

		/**
		 * Render and drop the one-time secret notice.
		 *
		 * @return void
		 */
		private static function render_new_secret_notice(): void {
			$payload = get_option( self::NEW_SECRET_OPTION, null );
			if ( ! is_array( $payload ) || empty( $payload['bearer'] ) ) {
				return;
			}
			delete_option( self::NEW_SECRET_OPTION );
			$kind = 'rotated' === ( $payload['kind'] ?? '' )
				? __( 'New bearer token (rotated)', 'woocommerce-redsys' )
				: __( 'New bearer token (created)', 'woocommerce-redsys' );

			echo '<div class="notice notice-warning"><p><strong>' . esc_html( $kind ) . ':</strong> ';
			echo '<code style="user-select:all;">' . esc_html( (string) $payload['bearer'] ) . '</code> ';
			echo esc_html__( 'Copy it now — it will not be shown again.', 'woocommerce-redsys' );
			echo '</p></div>';
		}

		/**
		 * Resolve the current panel from the query string.
		 *
		 * @return string
		 */
		private static function current_panel(): string {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation param.
			$raw   = isset( $_GET[ self::PANEL_QUERY_VAR ] ) ? sanitize_key( wp_unslash( (string) $_GET[ self::PANEL_QUERY_VAR ] ) ) : 'estado';
			$valid = array( 'estado', 'clientes', 'limites', 'confirmaciones' );
			return in_array( $raw, $valid, true ) ? $raw : 'estado';
		}

		/**
		 * Settings URL for the agentic_commerce subsection + a specific
		 * A2A inner panel.
		 *
		 * @param string $panel Panel slug.
		 * @return string
		 */
		private static function admin_url_for_panel( string $panel ): string {
			return admin_url( 'admin.php?page=wc-settings&tab=redsys_advanced&section=agentic_commerce&' . self::PANEL_QUERY_VAR . '=' . $panel );
		}

		/**
		 * 302 back to the panel after an action handler runs.
		 *
		 * @param string $panel Panel slug.
		 * @return void
		 */
		private static function redirect_to_panel( string $panel ): void {
			wp_safe_redirect( self::admin_url_for_panel( $panel ) );
			exit;
		}

		/**
		 * Render the four-panel tab nav.
		 *
		 * @param string $current Current panel slug.
		 * @return void
		 */
		private static function render_panel_nav( string $current ): void {
			$panels = array(
				'estado'         => __( 'Status', 'woocommerce-redsys' ),
				'clientes'       => __( 'Clients', 'woocommerce-redsys' ),
				'limites'        => __( 'Limits & modes', 'woocommerce-redsys' ),
				'confirmaciones' => __( 'Confirmations', 'woocommerce-redsys' ),
			);
			echo '<h2 class="nav-tab-wrapper" style="margin-top:8px;">';
			foreach ( $panels as $slug => $label ) {
				$class = ( $current === $slug ) ? 'nav-tab nav-tab-active' : 'nav-tab';
				echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( self::admin_url_for_panel( $slug ) ) . '">' . esc_html( $label ) . '</a>';
			}
			echo '</h2>';
		}

		/**
		 * Skill ids that participate in the max_amount UI.
		 *
		 * @return array<int,string>
		 */
		private static function operation_skills(): array {
			return array(
				'create_payment',
				'capture_payment',
				'refund_payment',
				'recurrent_charge',
				'tokenize_card',
			);
		}

		/**
		 * Scope vocabulary surfaced in the create-client form.
		 *
		 * @return array<int,string>
		 */
		private static function known_scopes(): array {
			if ( class_exists( 'Redsys_A2A_Scopes' ) && method_exists( 'Redsys_A2A_Scopes', 'all' ) ) {
				$list = Redsys_A2A_Scopes::all();
				if ( is_array( $list ) ) {
					return array_values( array_filter( $list, 'is_string' ) );
				}
			}
			return array(
				'a2a:payments:read',
				'a2a:payments:create',
				'a2a:payments:capture',
				'a2a:payments:refund',
				'a2a:payments:tokenize',
			);
		}

		/**
		 * Whether a custom table currently exists.
		 *
		 * @param string $table Table name (already prefixed).
		 * @return bool
		 */
		private static function table_exists( string $table ): bool {
			global $wpdb;
			if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
				return false;
			}
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return is_string( $found ) && $found === $table;
		}
	}

endif;
