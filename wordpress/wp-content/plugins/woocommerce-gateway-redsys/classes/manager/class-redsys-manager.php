<?php
/**
 * Core helpers for the Redsys Manager app API (redsys-manager/v1).
 *
 * Shared accessors used by the admin settings, the user profile field and the
 * REST controller: feature toggles (all filterable), employee profile catalog,
 * per-profile capability matrix and user profile resolution/assignment with
 * the "last administrator" guard.
 *
 * Everything is opt-in (default OFF) and fail-safe: nothing here assumes
 * WooCommerce functions exist without checking.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager' ) ) :

	/**
	 * Class Redsys_Manager
	 */
	final class Redsys_Manager {

		const API_VERSION      = '1.1.0';
		const REST_NAMESPACE   = 'redsys-manager/v1';
		const PROFILE_META_KEY = 'redsys_manager_profile';

		const PROFILE_ALMACEN       = 'almacen';
		const PROFILE_FACTURACION   = 'facturacion';
		const PROFILE_ATENCION      = 'atencion';
		const PROFILE_ADMINISTRADOR = 'administrador';

		/**
		 * Whether the app API is enabled for this store (opt-in, default OFF).
		 *
		 * @return bool
		 */
		public static function is_enabled() {
			$enabled = ( 'yes' === get_option( 'redsys_manager_enabled', 'no' ) );

			/**
			 * Filter whether the Redsys Manager app API is enabled.
			 *
			 * @since 31.1.0
			 *
			 * @param bool $enabled Enabled flag as stored in options.
			 */
			return (bool) apply_filters( 'redsys_manager_enabled', $enabled );
		}

		/**
		 * Whether the "Atención" profile may execute refunds in this store.
		 *
		 * Default OFF: refunds stay restricted to the Administrador profile.
		 *
		 * @return bool
		 */
		public static function allow_refunds_atencion() {
			$allowed = ( 'yes' === get_option( 'redsys_manager_allow_refunds_atencion', 'no' ) );

			/**
			 * Filter whether the Atención profile may refund orders.
			 *
			 * @since 31.1.0
			 *
			 * @param bool $allowed Allowed flag as stored in options.
			 */
			return (bool) apply_filters( 'redsys_manager_allow_refunds_atencion', $allowed );
		}

		/**
		 * Minimum app version accepted by this store. Empty string = any.
		 *
		 * @return string
		 */
		public static function min_app_version() {
			$version = (string) get_option( 'redsys_manager_min_app_version', '' );

			/**
			 * Filter the minimum accepted app version.
			 *
			 * @since 31.1.0
			 *
			 * @param string $version Version string as stored in options.
			 */
			return (string) apply_filters( 'redsys_manager_min_app_version', $version );
		}

		/**
		 * Whether the plugin license is active, through EITHER licensing channel:
		 *
		 * 1. Own license server (plugins.joseconti.com): option
		 *    `{REDSYS_PREFIX}_license_status` === 'valid' (same check used by the
		 *    QR codes feature and the license page).
		 * 2. WooCommerce.com subscription: `WCRed()->check_product_key()` (WC_Helper,
		 *    cached in the redsys_license_active transient).
		 *
		 * The own-license check runs first because it is a local option read; the
		 * WooCommerce.com check may hit the Helper API on cache miss.
		 *
		 * @return bool
		 */
		public static function is_license_active() {
			$active = false;

			if ( defined( 'REDSYS_PREFIX' ) && 'valid' === get_option( REDSYS_PREFIX . '_license_status' ) ) {
				$active = true;
			}

			if ( ! $active && function_exists( 'WCRed' ) && is_callable( array( WCRed(), 'check_product_key' ) ) && true === WCRed()->check_product_key() ) {
				$active = true;
			}

			/**
			 * Filter whether the plugin license is considered active for the app API.
			 *
			 * @since 31.1.0
			 *
			 * @param bool $active License active through either channel.
			 */
			return (bool) apply_filters( 'redsys_manager_license_active', $active );
		}

		/**
		 * Catalog of employee profiles: key => translated label.
		 *
		 * @return array<string,string>
		 */
		public static function get_profiles() {
			$profiles = array(
				self::PROFILE_ALMACEN       => __( 'Warehouse / picking', 'woocommerce-redsys' ),
				self::PROFILE_FACTURACION   => __( 'Billing', 'woocommerce-redsys' ),
				self::PROFILE_ATENCION      => __( 'Customer service', 'woocommerce-redsys' ),
				self::PROFILE_ADMINISTRADOR => __( 'Administrator', 'woocommerce-redsys' ),
			);

			/**
			 * Filter the catalog of app profiles.
			 *
			 * Third parties may add profiles; capabilities for added profiles
			 * must be provided via `redsys_manager_profile_capabilities`.
			 *
			 * @since 31.1.0
			 *
			 * @param array $profiles Map of profile key => label.
			 */
			return (array) apply_filters( 'redsys_manager_profiles', $profiles );
		}

		/**
		 * App capability keys granted to a profile in this store.
		 *
		 * Single server-side status transition (processing -> completed) is the
		 * `mark_order_completed` capability; the per-profile UI label ("Marcar
		 * enviado" vs "Completar pedido") is app-side only.
		 *
		 * @param string $profile_key Profile key.
		 *
		 * @return string[]
		 */
		public static function get_profile_capabilities( $profile_key ) {
			$matrix = array(
				self::PROFILE_ALMACEN       => array(
					'view_picking_queue',
					'view_order_basic',
					'mark_order_completed',
					'add_order_note',
					'print_documents',
					// Ajuste de CANTIDADES en preautorizados (venta al peso:
					// quien pesa, apunta). PATCH scoped: solo line_items con
					// id+quantity sobre redsys-pre (decisión José 2026-06-11).
					'adjust_preauth_lines',
				),
				self::PROFILE_FACTURACION   => array(
					'view_order_basic',
					'view_order_financial',
					'mark_order_completed',
					'add_order_note',
					'print_documents',
					'view_invoices_export',
					'capture_preauth',
				),
				self::PROFILE_ATENCION      => array(
					'view_order_basic',
					'view_order_financial',
					'mark_order_completed',
					'edit_order_data',
					'add_order_note',
					'print_documents',
					'view_edit_customers',
				),
				self::PROFILE_ADMINISTRADOR => array(
					'view_picking_queue',
					'view_order_basic',
					'view_order_financial',
					'mark_order_completed',
					'edit_order_data',
					'add_order_note',
					'print_documents',
					'view_invoices_export',
					'view_edit_customers',
					'refund_orders',
					'capture_preauth',
					'manage_products',
					'manage_profiles',
				),
			);

			$capabilities = isset( $matrix[ $profile_key ] ) ? $matrix[ $profile_key ] : array();

			// Refunds for Atención depend on the per-store toggle (default OFF).
			if ( self::PROFILE_ATENCION === $profile_key && self::allow_refunds_atencion() ) {
				$capabilities[] = 'refund_orders';
			}

			/**
			 * Filter the app capabilities granted to a profile.
			 *
			 * @since 31.1.0
			 *
			 * @param string[] $capabilities Capability keys.
			 * @param string   $profile_key  Profile key.
			 */
			return (array) apply_filters( 'redsys_manager_profile_capabilities', $capabilities, $profile_key );
		}

		/**
		 * Whether a profile holds a given app capability in this store.
		 *
		 * @param string $profile_key Profile key.
		 * @param string $capability  App capability key.
		 *
		 * @return bool
		 */
		public static function profile_can( $profile_key, $capability ) {
			return in_array( $capability, self::get_profile_capabilities( $profile_key ), true );
		}

		/**
		 * Resolve the app profile assigned to a user in THIS site.
		 *
		 * @param int $user_id User ID.
		 *
		 * @return string Profile key, or empty string when none assigned.
		 */
		public static function get_user_profile( $user_id ) {
			$profile  = (string) get_user_meta( (int) $user_id, self::PROFILE_META_KEY, true );
			$profiles = self::get_profiles();

			if ( '' !== $profile && ! isset( $profiles[ $profile ] ) ) {
				$profile = '';
			}

			/**
			 * Filter the resolved app profile for a user.
			 *
			 * @since 31.1.0
			 *
			 * @param string $profile Profile key ('' = none).
			 * @param int    $user_id User ID.
			 */
			return (string) apply_filters( 'redsys_manager_user_profile', $profile, (int) $user_id );
		}

		/**
		 * Count users holding the Administrador profile in this site.
		 *
		 * @param int $exclude_user_id Optional user ID to exclude from the count.
		 *
		 * @return int
		 */
		public static function count_admin_users( $exclude_user_id = 0 ) {
			$args = array(
				'meta_key'    => self::PROFILE_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => self::PROFILE_ADMINISTRADOR, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'      => 'ID',
				'number'      => -1,
				'count_total' => false,
			);

			if ( $exclude_user_id > 0 ) {
				$args['exclude'] = array( (int) $exclude_user_id );
			}

			$ids = get_users( $args );

			return is_array( $ids ) ? count( $ids ) : 0;
		}

		/**
		 * Assign (or remove) the app profile of a user, enforcing the
		 * "store can never be left without an Administrador" rule (409).
		 *
		 * @param int    $user_id     User ID.
		 * @param string $profile_key New profile key, or empty string to remove.
		 *
		 * @return true|WP_Error
		 */
		public static function set_user_profile( $user_id, $profile_key ) {
			$user_id     = (int) $user_id;
			$profile_key = sanitize_key( $profile_key );
			$profiles    = self::get_profiles();

			if ( '' !== $profile_key && ! isset( $profiles[ $profile_key ] ) ) {
				return new WP_Error(
					'redsys_manager_invalid_profile',
					__( 'Unknown app profile.', 'woocommerce-redsys' ),
					array( 'status' => 422 )
				);
			}

			$current = (string) get_user_meta( $user_id, self::PROFILE_META_KEY, true );

			// Last-administrator guard: server-side source of truth.
			if ( self::PROFILE_ADMINISTRADOR === $current && self::PROFILE_ADMINISTRADOR !== $profile_key && 0 === self::count_admin_users( $user_id ) ) {
				return new WP_Error(
					'redsys_manager_last_admin',
					__( 'The store cannot be left without an Administrator. Assign the Administrator profile to another user before changing this one.', 'woocommerce-redsys' ),
					array( 'status' => 409 )
				);
			}

			/**
			 * Fires right before an app profile assignment changes.
			 *
			 * @since 31.1.0
			 *
			 * @param int    $user_id     User ID.
			 * @param string $profile_key New profile key ('' = remove).
			 * @param string $current     Previous profile key.
			 */
			do_action( 'redsys_manager_before_set_user_profile', $user_id, $profile_key, $current );

			if ( '' === $profile_key ) {
				delete_user_meta( $user_id, self::PROFILE_META_KEY );
			} else {
				update_user_meta( $user_id, self::PROFILE_META_KEY, $profile_key );
			}

			/**
			 * Fires right after an app profile assignment changed.
			 *
			 * @since 31.1.0
			 *
			 * @param int    $user_id     User ID.
			 * @param string $profile_key New profile key ('' = removed).
			 * @param string $current     Previous profile key.
			 */
			do_action( 'redsys_manager_after_set_user_profile', $user_id, $profile_key, $current );

			return true;
		}
	}

endif;
