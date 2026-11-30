<?php
/**
 * "App profile" field on the WordPress user edit screen.
 *
 * Adds the per-site employee profile selector (Warehouse / Billing /
 * Customer service / Administrator) to wp-admin -> Users -> edit user.
 * Only users with `manage_woocommerce` can see or change it. The
 * "store can never be left without an Administrator" rule is enforced
 * both as a friendly form error and server-side in Redsys_Manager.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_User_Profile' ) ) :

	/**
	 * Class Redsys_Manager_User_Profile
	 */
	final class Redsys_Manager_User_Profile {

		const NONCE_ACTION = 'redsys_manager_save_profile';
		const NONCE_FIELD  = 'redsys_manager_profile_nonce';
		const POST_FIELD   = 'redsys_manager_profile';

		/**
		 * Hook everything.
		 *
		 * @return void
		 */
		public static function init() {
			add_action( 'show_user_profile', array( __CLASS__, 'render_field' ) );
			add_action( 'edit_user_profile', array( __CLASS__, 'render_field' ) );
			add_action( 'user_profile_update_errors', array( __CLASS__, 'validate_on_save' ), 10, 3 );
			add_action( 'personal_options_update', array( __CLASS__, 'save_field' ) );
			add_action( 'edit_user_profile_update', array( __CLASS__, 'save_field' ) );
		}

		/**
		 * Whether the current user may manage app profiles.
		 *
		 * @return bool
		 */
		public static function current_user_can_manage() {
			$can = current_user_can( 'manage_woocommerce' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce core capability.

			/**
			 * Filter who can assign app profiles in wp-admin.
			 *
			 * @since 31.1.0
			 *
			 * @param bool $can Capability check result.
			 */
			return (bool) apply_filters( 'redsys_manager_can_manage_profiles', $can );
		}

		/**
		 * Render the selector on the user edit screen.
		 *
		 * @param WP_User $user User being edited.
		 *
		 * @return void
		 */
		public static function render_field( $user ) {
			if ( ! self::current_user_can_manage() || ! ( $user instanceof WP_User ) ) {
				return;
			}

			$current  = Redsys_Manager::get_user_profile( $user->ID );
			$profiles = Redsys_Manager::get_profiles();
			$is_last  = ( Redsys_Manager::PROFILE_ADMINISTRADOR === $current && 0 === Redsys_Manager::count_admin_users( $user->ID ) );
			?>
			<h2><?php echo esc_html__( 'Redsys app', 'woocommerce-redsys' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="<?php echo esc_attr( self::POST_FIELD ); ?>"><?php echo esc_html__( 'App profile', 'woocommerce-redsys' ); ?></label>
					</th>
					<td>
						<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>
						<select name="<?php echo esc_attr( self::POST_FIELD ); ?>" id="<?php echo esc_attr( self::POST_FIELD ); ?>">
							<option value="" <?php selected( $current, '' ); ?>><?php echo esc_html__( '— No profile (no app access) —', 'woocommerce-redsys' ); ?></option>
							<?php foreach ( $profiles as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php echo esc_html__( 'Profile used by the Mac app in THIS store. Independent from the WordPress role.', 'woocommerce-redsys' ); ?>
						</p>
						<?php if ( $is_last ) : ?>
							<p class="description" style="color:#996300;">
								<?php echo esc_html__( 'This user is the only Administrator of the app in this store. The store cannot be left without an Administrator.', 'woocommerce-redsys' ); ?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php
		}

		/**
		 * Surface the last-administrator violation as a native form error so
		 * the user edit screen aborts the update with a readable message.
		 *
		 * @param WP_Error $errors Errors object (by reference upstream).
		 * @param bool     $update Whether this is an update.
		 * @param stdClass $user   User object being saved.
		 *
		 * @return void
		 */
		public static function validate_on_save( $errors, $update, $user ) {
			if ( ! $update || ! isset( $user->ID ) || ! self::is_our_submission() ) {
				return;
			}

			if ( ! self::current_user_can_manage() ) {
				return;
			}

			$new     = self::posted_profile();
			$current = Redsys_Manager::get_user_profile( (int) $user->ID );

			if ( Redsys_Manager::PROFILE_ADMINISTRADOR === $current && Redsys_Manager::PROFILE_ADMINISTRADOR !== $new && 0 === Redsys_Manager::count_admin_users( (int) $user->ID ) ) {
				$errors->add(
					'redsys_manager_last_admin',
					esc_html__( 'The store cannot be left without an Administrator. Assign the Administrator profile to another user before changing this one.', 'woocommerce-redsys' )
				);
			}
		}

		/**
		 * Persist the profile (capability + nonce verified; guard re-checked
		 * server-side in Redsys_Manager::set_user_profile()).
		 *
		 * @param int $user_id User being saved.
		 *
		 * @return void
		 */
		public static function save_field( $user_id ) {
			if ( ! self::is_our_submission() || ! self::current_user_can_manage() ) {
				return;
			}

			if ( ! current_user_can( 'edit_user', $user_id ) ) {
				return;
			}

			$result = Redsys_Manager::set_user_profile( (int) $user_id, self::posted_profile() );

			if ( is_wp_error( $result ) && function_exists( 'WCRed' ) && is_callable( array( WCRed(), 'log' ) ) ) {
				WCRed()->log( 'redsys-manager', 'Profile assignment rejected: ' . $result->get_error_code() );
			}
		}

		/**
		 * Whether the current request carries our field with a valid nonce.
		 *
		 * @return bool
		 */
		private static function is_our_submission() {
			if ( ! isset( $_POST[ self::NONCE_FIELD ], $_POST[ self::POST_FIELD ] ) ) {
				return false;
			}

			return false !== wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION );
		}

		/**
		 * Sanitized posted profile value.
		 *
		 * @return string
		 */
		private static function posted_profile() {
			if ( ! isset( $_POST[ self::POST_FIELD ] ) || ! self::is_our_submission() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in is_our_submission().
				return '';
			}

			return sanitize_key( wp_unslash( $_POST[ self::POST_FIELD ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in is_our_submission().
		}

		/**
		 * Remove every trace of the feature (called from uninstall).
		 *
		 * @return void
		 */
		public static function cleanup() {
			delete_option( 'redsys_manager_enabled' );
			delete_option( 'redsys_manager_allow_refunds_atencion' );
			delete_option( 'redsys_manager_min_app_version' );
			delete_option( 'redsys_manager_rate_limit' );
			delete_metadata( 'user', 0, Redsys_Manager::PROFILE_META_KEY, '', true );
		}
	}

endif;
