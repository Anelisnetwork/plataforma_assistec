<?php
/**
 * Register new status with ID "wc-redsys-pre".
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 13.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
/**
 * Copyright: (C) 2013 - 2025 José Conti
 */
function redsys_register_preauthorized_status() {

	register_post_status(
		'wc-redsys-pre',
		array(
			'label'                     => 'Preauthorized by Redsys',
			'public'                    => true,
			'show_in_admin_status_list' => true,
			'show_in_admin_all_list'    => true,
			'label_count'               => _n_noop( 'Preauthorized <span class="count">(%s)</span>', 'Preauthorized <span class="count">(%s)</span>' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		)
	);
}
add_action( 'init', 'redsys_register_preauthorized_status' );

/**
 * Copyright: (C) 2013 - 2025 José Conti
 */
function redsys_register_resident_payment_status() {

	register_post_status(
		'wc-redsys-residentp',
		array(
			'label'                     => 'Resident Payment',
			'public'                    => true,
			'show_in_admin_status_list' => true,
			'show_in_admin_all_list'    => true,
			'label_count'               => _n_noop( 'Resident Payment <span class="count">(%s)</span>', 'Resident Payments <span class="count">(%s)</span>' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		)
	);
}
add_action( 'init', 'redsys_register_resident_payment_status' );

/**
 * Copyright: (C) 2013 - 2025 José Conti
 */
function redsys_register_pending_bank_transfer_payment_status() {

	register_post_status(
		'wc-redsys-pbankt',
		array(
			'label'                     => 'Pending Redsys Bank Transfer',
			'public'                    => true,
			'show_in_admin_status_list' => true,
			'show_in_admin_all_list'    => true,
			'label_count'               => _n_noop( 'Pending Redsys Bank Transfer <span class="count">(%s)</span>', 'Pending Redsys Bank Transfer <span class="count">(%s)</span>' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		)
	);
}
add_action( 'init', 'redsys_register_pending_bank_transfer_payment_status' );

/**
 * Register pending bank transfer status for Inespay.
 */
function redsys_register_pending_inespay_bank_transfer_payment_status() {

	register_post_status(
		'wc-inespay-pbankt',
		array(
			'label'                     => 'Pending Inespay Bank Transfer',
			'public'                    => true,
			'show_in_admin_status_list' => true,
			'show_in_admin_all_list'    => true,
			'label_count'               => _n_noop( 'Pending Inespay Bank Transfer <span class="count">(%s)</span>', 'Pending Inespay Bank Transfer <span class="count">(%s)</span>' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		)
	);
}
add_action( 'init', 'redsys_register_pending_inespay_bank_transfer_payment_status' );

/**
 * Add registered status to list of WC Order statuses
 *
 * @param array $wc_statuses_arr Array of all order statuses on the website.
 */
function redsys_add_preauthorized_status( $wc_statuses_arr ) {

	$new_statuses_arr = array();

	// add new order status after processing.
	foreach ( $wc_statuses_arr as $id => $label ) {
		$new_statuses_arr[ $id ] = $label;

		if ( 'wc-processing' === $id ) { // after "Completed" status.
			$new_statuses_arr['wc-redsys-pre'] = __( 'Preauthorized', 'woocommerce-redsys' );
		}
	}
	return $new_statuses_arr;
}
add_filter( 'wc_order_statuses', 'redsys_add_preauthorized_status' );

/**
 * Add registered status to list of WC Order statuses
 *
 * @param array $wc_statuses_arr Array of all order statuses on the website.
 */
function redsys_add_resident_payment_status( $wc_statuses_arr ) {

	$new_statuses_arr = array();

	// add new order status after processing.
	foreach ( $wc_statuses_arr as $id => $label ) {
		$new_statuses_arr[ $id ] = $label;

		if ( 'wc-processing' === $id ) { // after "Completed" status.
			$new_statuses_arr['wc-redsys-residentp'] = __( 'Resident Payment', 'woocommerce-redsys' );
		}
	}
	return $new_statuses_arr;
}
add_filter( 'wc_order_statuses', 'redsys_add_resident_payment_status' );

/**
 * Add registered status to list of WC Order statuses
 *
 * @param array $wc_statuses_arr Array of all order statuses on the website.
 */
function redsys_add_pending_bank_transfer_payment_status( $wc_statuses_arr ) {

	$new_statuses_arr = array();

	// add new order status after processing.
	foreach ( $wc_statuses_arr as $id => $label ) {
		$new_statuses_arr[ $id ] = $label;

		if ( 'wc-processing' === $id ) { // after "Completed" status.
			$new_statuses_arr['wc-redsys-pbankt'] = __( 'Pending Redsys Bank Transfer', 'woocommerce-redsys' );
			$new_statuses_arr['wc-inespay-pbankt'] = __( 'Pending Inespay Bank Transfer', 'woocommerce-redsys' );
		}
	}
	return $new_statuses_arr;
}
add_filter( 'wc_order_statuses', 'redsys_add_pending_bank_transfer_payment_status' );

/**
 * When a subscription order paid with Inespay is created, move it to the
 * "Pending Inespay Bank Transfer" status for easier tracking.
 *
 * @param int $order_id Order ID.
 */
function redsys_maybe_mark_inespay_subscription_as_pending_transfer( $order_id ) {
	$order = wc_get_order( $order_id );

	if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
		return;
	}

	// Avoid changing subscription posts; only affect standard orders.
	if ( 'shop_subscription' === $order->get_type() ) {
		return;
	}

	if ( 'inespayredsys' !== $order->get_payment_method() ) {
		return;
	}

	if ( ! function_exists( 'WCRed' ) || ! WCRed()->order_contains_subscription( $order_id ) ) {
		return;
	}

	$current_status = $order->get_status(); // e.g., "pending".

	// Skip if already set or if the order is already finalized.
	$terminal_statuses = array( 'completed', 'processing', 'cancelled', 'refunded', 'failed' );
	if ( in_array( $current_status, array( 'redsys-pbankt', 'inespay-pbankt' ), true ) || in_array( $current_status, $terminal_statuses, true ) ) {
		return;
	}

	$order->update_status(
		'inespay-pbankt',
		__( 'Inespay: awaiting bank transfer confirmation.', 'woocommerce-redsys' )
	);
}
add_action( 'woocommerce_new_order', 'redsys_maybe_mark_inespay_subscription_as_pending_transfer', 20, 1 );
