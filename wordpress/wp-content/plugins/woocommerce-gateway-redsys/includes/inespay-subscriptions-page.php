<?php
/**
 * Inespay Subscriptions admin page.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 28.1.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check if any supported subscriptions plugin is active.
 *
 * @return bool
 */
function redsys_has_subscription_plugin_support() {
	return function_exists( 'wcs_get_subscription' )
		|| function_exists( 'wcs_get_subscriptions_for_order' )
		|| function_exists( 'sumosubs_get_subscriptions_by_order' )
		|| defined( 'YITH_YWSBS_PREMIUM' )
		|| defined( 'YITH_YWSBS_VERSION' )
		|| function_exists( 'wps_sfw_order_has_subscription' )
		|| defined( 'SUBSCRIPTIONS_FOR_WOOCOMMERCE_VERSION' )
		|| defined( 'WOOCOMMERCE_SUBSCRIPTIONS_PRO_VERSION' )
		|| defined( 'ASWC_VERSION' );
}

/**
 * Normalize subscription status strings.
 *
 * @param string $status Raw status.
 * @return string
 */
function redsys_normalize_subscription_status( $status ) {
	$status = strtolower( (string) $status );
	$status = str_replace( 'wc-', '', $status );
	return $status;
}

/**
 * Determine if a status should be flagged as "review".
 *
 * @param string $status Normalized status.
 * @return bool
 */
function redsys_subscription_status_needs_review( $status ) {
	$review_statuses = array(
		'pending',
		'on-hold',
		'onhold',
		'pending-cancel',
		'pending_cancel',
		'pending-payment',
		'pending_payment',
	);

	return in_array( $status, $review_statuses, true );
}

/**
 * Collect related subscriptions for an order (multi-plugin support).
 *
 * @param WC_Order $order Order instance.
 * @return array Array of subscription_id => type.
 */
function redsys_get_subscriptions_for_order( $order ) {
	$order_id = $order->get_id();
	$found    = array();

	if ( function_exists( 'wcs_get_subscriptions_for_order' ) ) {
		$subs = wcs_get_subscriptions_for_order( $order_id, array( 'order_type' => 'any' ) );
		foreach ( $subs as $sub_id => $sub_obj ) {
			$found[ $sub_id ] = 'wcs';
		}
	}

	if ( function_exists( 'sumosubs_get_subscriptions_by_order' ) ) {
		$sumo = sumosubs_get_subscriptions_by_order( $order_id );
		if ( ! empty( $sumo ) ) {
			foreach ( (array) $sumo as $sid ) {
				$found[ absint( $sid ) ] = 'sumo';
			}
		}
	}

	if ( defined( 'YITH_YWSBS_PREMIUM' ) || defined( 'YITH_YWSBS_VERSION' ) ) {
		$yith_meta = $order->get_meta( 'subscriptions' );
		if ( is_array( $yith_meta ) ) {
			foreach ( array_keys( $yith_meta ) as $sid ) {
				$found[ absint( $sid ) ] = 'yith';
			}
		} elseif ( ! empty( $yith_meta ) ) {
			$found[ absint( $yith_meta ) ] = 'yith';
		}
	}

	if ( function_exists( 'wps_sfw_order_has_subscription' ) || defined( 'SUBSCRIPTIONS_FOR_WOOCOMMERCE_VERSION' ) || defined( 'WOOCOMMERCE_SUBSCRIPTIONS_PRO_VERSION' ) ) {
		$wps_keys = array(
			'wps_subscription_id',
			'_wps_sfw_subscription_id',
			'wps_sfw_subscription_id',
		);
		foreach ( $wps_keys as $key ) {
			$val = $order->get_meta( $key );
			if ( $val ) {
				$found[ absint( $val ) ] = 'wps';
			}
		}
	}

	// Advanced Subscriptions for WooCommerce (ASWC).
	if ( defined( 'ASWC_VERSION' ) ) {
		$aswc_args = array(
			'limit'      => -1,
			'return'     => 'ids',
			'type'       => 'aswc_subscriptions',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Querying ASWC subscriptions by parent order.
				array(
					'key'   => '_aswc_parent_order',
					'value' => $order_id,
				),
			),
		);

		// Check if HPOS is enabled.
		if ( class_exists( 'Automattic\WooCommerce\Utilities\OrderUtil' ) && Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$aswc_subs = wc_get_orders( $aswc_args );
		} else {
			$aswc_subs = get_posts(
				array(
					'numberposts' => -1,
					'post_type'   => 'aswc_subscriptions',
					'fields'      => 'ids',
					'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Querying ASWC subscriptions by parent order.
						array(
							'key'   => '_aswc_parent_order',
							'value' => $order_id,
						),
					),
				)
			);
		}

		if ( ! empty( $aswc_subs ) ) {
			foreach ( (array) $aswc_subs as $aswc_sub_id ) {
				$sub_id = is_object( $aswc_sub_id ) ? $aswc_sub_id->get_id() : absint( $aswc_sub_id );
				if ( $sub_id && ! isset( $found[ $sub_id ] ) ) {
					$found[ $sub_id ] = 'aswc';
				}
			}
		}
	}

	return $found;
}

/**
 * Get subscription status across supported plugins.
 *
 * @param int    $subscription_id Subscription ID.
 * @param string $type            Plugin type.
 * @return string
 */
function redsys_get_subscription_status_value( $subscription_id, $type ) {
	switch ( $type ) {
		case 'wcs':
			if ( function_exists( 'wcs_get_subscription' ) ) {
				$sub = wcs_get_subscription( $subscription_id );
				if ( $sub ) {
					return $sub->get_status();
				}
			}
			break;
		case 'yith':
			if ( function_exists( 'ywsbs_get_subscription' ) ) {
				$sub = ywsbs_get_subscription( $subscription_id );
				if ( $sub && method_exists( $sub, 'get_status' ) ) {
					return $sub->get_status();
				}
			}
			break;
		case 'sumo':
			$status = get_post_meta( $subscription_id, 'sumo_subscription_status', true );
			if ( $status ) {
				return $status;
			}
			break;
		case 'wps':
			$status = get_post_meta( $subscription_id, 'wps_subscription_status', true );
			if ( $status ) {
				return $status;
			}
			$status = get_post_meta( $subscription_id, '_wps_sfw_subscription_status', true );
			if ( $status ) {
				return $status;
			}
			break;
		case 'aswc':
			if ( function_exists( 'aswc_get_meta_data' ) ) {
				$status = aswc_get_meta_data( $subscription_id, 'aswc_subscription_status', true );
				if ( $status ) {
					return $status;
				}
			}
			$status = get_post_meta( $subscription_id, '_aswc_subscription_status', true );
			if ( $status ) {
				return $status;
			}
			break;
	}

	return '';
}

/**
 * Check if subscription uses Inespay gateway.
 *
 * @param int      $subscription_id Subscription ID.
 * @param string   $type            Plugin type.
 * @param WC_Order $order           Fallback order.
 * @return bool
 */
function redsys_is_inespay_subscription( $subscription_id, $type, $order ) {
	$gateway_ids = array( 'inespayredsys' );
	switch ( $type ) {
		case 'wcs':
			if ( function_exists( 'wcs_get_subscription' ) ) {
				$sub = wcs_get_subscription( $subscription_id );
				if ( $sub && method_exists( $sub, 'get_payment_method' ) ) {
					return in_array( $sub->get_payment_method(), $gateway_ids, true );
				}
			}
			break;
		case 'aswc':
			// ASWC subscriptions extend WC_Order, so we can use get_payment_method().
			if ( class_exists( 'ASWC_Subscription' ) ) {
				$sub = new ASWC_Subscription( $subscription_id );
				if ( $sub && method_exists( $sub, 'get_payment_method' ) ) {
					return in_array( $sub->get_payment_method(), $gateway_ids, true );
				}
			}
			// Fallback to post meta.
			$pm = get_post_meta( $subscription_id, '_payment_method', true );
			if ( $pm && in_array( $pm, $gateway_ids, true ) ) {
				return true;
			}
			break;
		case 'yith':
		case 'sumo':
		case 'wps':
		default:
			$pm = get_post_meta( $subscription_id, '_payment_method', true );
			if ( $pm && in_array( $pm, $gateway_ids, true ) ) {
				return true;
			}
			break;
	}

	if ( $order instanceof WC_Order ) {
		return in_array( $order->get_payment_method(), $gateway_ids, true );
	}

	return false;
}

/**
 * Get pending (or pending-transfer) orders linked to a subscription.
 *
 * @param int    $subscription_id Subscription ID.
 * @param string $type            Plugin type.
 * @param int    $limit           Max orders to fetch (-1 all).
 * @return array
 */
function redsys_get_pending_orders_for_subscription( $subscription_id, $type, $limit = -1 ) {
	$pending_ids = array();
	$statuses    = array( 'pending', 'redsys-pbankt', 'inespay-pbankt' );

	switch ( $type ) {
		case 'wcs':
			if ( function_exists( 'wcs_get_related_orders' ) ) {
				$relation_types = array( 'renewal', 'parent', 'switch', 'resubscribe' );
				foreach ( $relation_types as $relation_type ) {
					$related = wcs_get_related_orders( $subscription_id, 'ids', $relation_type );
					foreach ( (array) $related as $order_id ) {
						if ( in_array( $order_id, $pending_ids, true ) ) {
							continue;
						}
						$order = wc_get_order( $order_id );
						if ( $order && $order->has_status( $statuses ) ) {
							$pending_ids[] = $order_id;
						}
					}
				}
			}

			// Fallback: query renewal orders via meta in case relation lookup misses custom statuses.
			if ( empty( $pending_ids ) ) {
				$orders = wc_get_orders(
					array(
						'limit'      => $limit,
						'status'     => $statuses,
						'meta_query' => array(
							'relation' => 'OR',
							array(
								'key'     => '_subscription_renewal',
								'value'   => $subscription_id,
								'compare' => '=',
							),
							array(
								'key'     => '_subscription_resubscribe',
								'value'   => $subscription_id,
								'compare' => '=',
							),
							array(
								'key'     => '_subscription_switch',
								'value'   => $subscription_id,
								'compare' => '=',
							),
						),
					)
				);
				foreach ( $orders as $order ) {
					$pending_ids[] = $order->get_id();
				}
			}
			break;
		case 'aswc':
			// ASWC uses _aswc_last_renewal_order_id and queries by parent order.
			$parent_order_id = 0;
			if ( function_exists( 'aswc_get_meta_data' ) ) {
				$parent_order_id = aswc_get_meta_data( $subscription_id, 'aswc_parent_order', true );
			} else {
				$parent_order_id = get_post_meta( $subscription_id, '_aswc_parent_order', true );
			}

			// Check parent order status.
			if ( $parent_order_id ) {
				$parent_order = wc_get_order( $parent_order_id );
				if ( $parent_order && $parent_order->has_status( $statuses ) ) {
					$pending_ids[] = $parent_order_id;
				}
			}

			// Also check for renewal orders linked to this subscription.
			$orders = wc_get_orders(
				array(
					'limit'      => $limit,
					'status'     => $statuses,
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Querying ASWC related orders.
						'relation' => 'OR',
						array(
							'key'     => '_aswc_subscription_id',
							'value'   => $subscription_id,
							'compare' => '=',
						),
						array(
							'key'     => 'aswc_subscription_id',
							'value'   => $subscription_id,
							'compare' => '=',
						),
					),
				)
			);
			foreach ( $orders as $order ) {
				$order_id = $order->get_id();
				if ( ! in_array( $order_id, $pending_ids, true ) ) {
					$pending_ids[] = $order_id;
				}
			}
			break;
		case 'wps':
			$keys   = array( 'wps_subscription_id', '_wps_sfw_subscription_id', 'wps_sfw_subscription_id' );
			$or_set = array( 'relation' => 'OR' );
			foreach ( $keys as $key ) {
				$or_set[] = array(
					'key'     => $key,
					'value'   => $subscription_id,
					'compare' => '=',
				);
			}
				$orders = wc_get_orders(
					array(
						'limit'      => $limit,
						'status'     => $statuses,
						'meta_query' => $or_set, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Querying related subscription orders.
					)
				);
			foreach ( $orders as $order ) {
				$pending_ids[] = $order->get_id();
			}
			break;
		case 'yith':
		case 'sumo':
		default:
				$orders = wc_get_orders(
					array(
						'limit'      => $limit,
						'status'     => $statuses,
						'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Querying related subscription orders.
							'relation' => 'OR',
							array(
								'key'     => 'subscriptions',
								'value'   => $subscription_id,
								'compare' => 'LIKE',
						),
						array(
							'key'     => 'subscription_id',
							'value'   => $subscription_id,
							'compare' => '=',
						),
						array(
							'key'     => '_subscription_id',
							'value'   => $subscription_id,
							'compare' => '=',
						),
						),
					)
				);
			foreach ( $orders as $order ) {
				$pending_ids[] = $order->get_id();
			}
			break;
	}

	return array_values( array_unique( $pending_ids ) );
}

/**
 * Human readable status label.
 *
 * @param string $status Normalized status.
 * @return string
 */
function redsys_get_subscription_status_label( $status ) {
	$map = array(
		'active'         => __( 'Active', 'woocommerce-redsys' ),
		'pending'        => __( 'Pending', 'woocommerce-redsys' ),
		'pending-cancel' => __( 'Pending Cancellation', 'woocommerce-redsys' ),
		'pending_cancel' => __( 'Pending Cancellation', 'woocommerce-redsys' ),
		'on-hold'        => __( 'On hold', 'woocommerce-redsys' ),
		'onhold'         => __( 'On hold', 'woocommerce-redsys' ),
		'cancelled'      => __( 'Cancelled', 'woocommerce-redsys' ),
		'canceled'       => __( 'Cancelled', 'woocommerce-redsys' ),
		'expired'        => __( 'Expired', 'woocommerce-redsys' ),
		'trial'          => __( 'Trial', 'woocommerce-redsys' ),
		'paused'         => __( 'Paused', 'woocommerce-redsys' ),
		'failed'         => __( 'Failed', 'woocommerce-redsys' ),
		'payment-failed' => __( 'Payment Failed', 'woocommerce-redsys' ),
		'payment_failed' => __( 'Payment Failed', 'woocommerce-redsys' ),
	);

	if ( isset( $map[ $status ] ) ) {
		return $map[ $status ];
	}

	return ucfirst( $status );
}

/**
 * Build status badge markup.
 *
 * @param string $status Normalized status.
 * @return string
 */
function redsys_render_subscription_status_badge( $status ) {
	$class = 'status-' . sanitize_html_class( $status ? $status : 'unknown' );
	$label = redsys_get_subscription_status_label( $status ? $status : __( 'Unknown', 'woocommerce-redsys' ) );

	return sprintf(
		'<mark class="status %1$s"><span>%2$s</span></mark>',
		esc_attr( $class ),
		esc_html( $label )
	);
}

/**
 * Get subscription customer name across supported plugins.
 *
 * @param int      $subscription_id Subscription ID.
 * @param string   $type            Plugin type.
 * @param WC_Order $fallback_order  Fallback order for customer data.
 * @return string
 */
function redsys_get_subscription_customer_name( $subscription_id, $type, $fallback_order ) {
	switch ( $type ) {
		case 'wcs':
			if ( function_exists( 'wcs_get_subscription' ) ) {
				$sub = wcs_get_subscription( $subscription_id );
				if ( $sub ) {
					$name = $sub->get_formatted_billing_full_name();
					if ( ! empty( $name ) ) {
						return $name;
					}
				}
			}
			break;
		case 'yith':
			if ( function_exists( 'ywsbs_get_subscription' ) ) {
				$sub = ywsbs_get_subscription( $subscription_id );
				if ( $sub ) {
					if ( method_exists( $sub, 'get_customer_name' ) ) {
						$name = $sub->get_customer_name();
						if ( ! empty( $name ) ) {
							return $name;
						}
					}
					if ( method_exists( $sub, 'get_billing_full_name' ) ) {
						$name = $sub->get_billing_full_name();
						if ( ! empty( $name ) ) {
							return $name;
						}
					}
				}
			}
			break;
		case 'aswc':
			if ( class_exists( 'ASWC_Subscription' ) ) {
				$sub = new ASWC_Subscription( $subscription_id );
				if ( $sub ) {
					$name = $sub->get_formatted_billing_full_name();
					if ( ! empty( $name ) ) {
						return $name;
					}
				}
			}
			break;
	}

	$name = trim( $fallback_order->get_billing_first_name() . ' ' . $fallback_order->get_billing_last_name() );

	if ( empty( $name ) ) {
		$name = $fallback_order->get_formatted_billing_full_name();
	}

	return $name ? $name : __( 'Unknown customer', 'woocommerce-redsys' );
}

/**
 * Get subject for subscription row.
 *
 * @param int      $subscription_id Subscription ID.
 * @param WC_Order $order           Related order.
 * @return string
 */
function redsys_get_subscription_subject( $subscription_id, $order ) {
	$subject = get_post_meta( $subscription_id, '_inespay_transfer_subject', true );

	if ( empty( $subject ) ) {
		$subject = $order->get_meta( '_inespay_transfer_subject' );
	}

	if ( empty( $subject ) ) {
		$subject = $order->get_meta( '_inespay_reference' );
	}

	return $subject ? $subject : __( 'Not available', 'woocommerce-redsys' );
}

/**
 * Get subscription products (comma separated).
 *
 * @param int      $subscription_id Subscription ID.
 * @param string   $type            Plugin type.
 * @param WC_Order $order           Fallback order.
 * @return string
 */
function redsys_get_subscription_products( $subscription_id, $type, $order ) {
	$names = array();

	switch ( $type ) {
		case 'wcs':
			if ( function_exists( 'wcs_get_subscription' ) ) {
				$sub = wcs_get_subscription( $subscription_id );
				if ( $sub && method_exists( $sub, 'get_items' ) ) {
					foreach ( $sub->get_items( 'line_item' ) as $item ) {
						$names[] = $item->get_name();
					}
				}
			}
			break;
		case 'yith':
			if ( function_exists( 'ywsbs_get_subscription' ) ) {
				$sub = ywsbs_get_subscription( $subscription_id );
				if ( $sub && method_exists( $sub, 'get_items' ) ) {
					foreach ( $sub->get_items() as $item ) {
						$names[] = is_object( $item ) && method_exists( $item, 'get_name' ) ? $item->get_name() : '';
					}
				}
			}
			break;
		case 'aswc':
			// ASWC_Subscription extends WC_Order, so get_items works.
			if ( class_exists( 'ASWC_Subscription' ) ) {
				$sub = new ASWC_Subscription( $subscription_id );
				if ( $sub && method_exists( $sub, 'get_items' ) ) {
					foreach ( $sub->get_items( 'line_item' ) as $item ) {
						$names[] = $item->get_name();
					}
				}
			}
			// Fallback to product_name meta.
			if ( empty( $names ) ) {
				$product_name = '';
				if ( function_exists( 'aswc_get_meta_data' ) ) {
					$product_name = aswc_get_meta_data( $subscription_id, 'product_name', true );
				} else {
					$product_name = get_post_meta( $subscription_id, '_product_name', true );
				}
				if ( ! empty( $product_name ) ) {
					$names[] = $product_name;
				}
			}
			break;
	}

	if ( empty( $names ) && $order instanceof WC_Order ) {
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$names[] = $item->get_name();
		}
	}

	$names = array_filter( array_map( 'trim', $names ) );

	return empty( $names ) ? __( 'Not available', 'woocommerce-redsys' ) : implode( ', ', array_unique( $names ) );
}

/**
 * Cancel subscription by type.
 *
 * @param int    $subscription_id Subscription ID.
 * @param string $type            Plugin type.
 */
function redsys_cancel_subscription( $subscription_id, $type ) {
	try {
		switch ( $type ) {
			case 'wcs':
				if ( function_exists( 'wcs_get_subscription' ) ) {
					$sub = wcs_get_subscription( $subscription_id );
					if ( $sub ) {
						try {
							$sub->update_status( 'cancelled' );
						} catch ( Exception $e ) {
							// Fallback to direct setter.
							if ( method_exists( $sub, 'set_status' ) ) {
								$sub->set_status( 'cancelled' );
								$sub->save();
							}
						}
					}
				}
				break;
			case 'yith':
				if ( function_exists( 'ywsbs_get_subscription' ) ) {
					$sub = ywsbs_get_subscription( $subscription_id );
					if ( $sub && method_exists( $sub, 'update_status' ) ) {
						try {
							$sub->update_status( 'cancelled' );
						} catch ( Exception $e ) {
							if ( method_exists( $sub, 'set_status' ) ) {
								$sub->set_status( 'cancelled' );
								if ( method_exists( $sub, 'save' ) ) {
									$sub->save();
								}
							} else {
								update_post_meta( $subscription_id, 'ywsbs_subscription_status', 'cancelled' );
							}
						}
					}
				}
				break;
			case 'sumo':
				if ( function_exists( 'sumosubs_update_subscription_status' ) ) {
					sumosubs_update_subscription_status( $subscription_id, 'cancelled' );
				} else {
					update_post_meta( $subscription_id, 'sumo_subscription_status', 'cancelled' );
				}
				break;
			case 'aswc':
				// Advanced Subscriptions for WooCommerce.
				if ( class_exists( 'ASWC_Subscription' ) ) {
					$sub = new ASWC_Subscription( $subscription_id );
					if ( $sub ) {
						try {
							$sub->set_status( 'cancelled' );
							$sub->save();
						} catch ( Exception $e ) {
							// Fallback to meta update.
							if ( function_exists( 'aswc_update_meta_data' ) ) {
								aswc_update_meta_data( $subscription_id, 'aswc_subscription_status', 'cancelled' );
							} else {
								update_post_meta( $subscription_id, '_aswc_subscription_status', 'cancelled' );
							}
						}
					}
				} elseif ( function_exists( 'aswc_update_meta_data' ) ) {
					// Fallback if class not available.
					aswc_update_meta_data( $subscription_id, 'aswc_subscription_status', 'cancelled' );
				} else {
					update_post_meta( $subscription_id, '_aswc_subscription_status', 'cancelled' );
				}
				break;
			case 'wps':
			default:
				// WP Swings / Subscriptions-for-WooCommerce.
				if ( function_exists( 'wps_sfw_update_meta_data' ) ) {
					wps_sfw_update_meta_data( $subscription_id, 'wps_subscription_status', 'cancelled' );
					wps_sfw_update_meta_data( $subscription_id, '_wps_sfw_subscription_status', 'cancelled' );
				} else {
					update_post_meta( $subscription_id, 'wps_subscription_status', 'cancelled' );
					update_post_meta( $subscription_id, '_wps_sfw_subscription_status', 'cancelled' );
				}
				// Trigger hooks if available.
				if ( has_action( 'wps_sfw_subscription_cancel' ) ) {
					do_action( 'wps_sfw_subscription_cancel', $subscription_id, 'cancelled' );
				}
				break;
		}
	} catch ( Exception $e ) {
		// Avoid breaking the request; optionally log if WCRed exists.
		if ( function_exists( 'WCRed' ) ) {
			WCRed()->log( 'inespay', 'Could not cancel subscription ' . $subscription_id . ': ' . $e->getMessage() );
		}
	}
}

/**
 * Get edit link for subscription.
 *
 * @param int    $subscription_id Subscription ID.
 * @param string $type            Plugin type.
 * @return string
 */
function redsys_get_subscription_edit_link( $subscription_id, $type ) {
	if ( 'wcs' === $type && function_exists( 'wcs_get_subscription' ) ) {
		$sub = wcs_get_subscription( $subscription_id );
		if ( $sub && method_exists( $sub, 'get_edit_order_url' ) ) {
			return $sub->get_edit_order_url();
		}
	}

	if ( 'aswc' === $type && class_exists( 'ASWC_Subscription' ) ) {
		$sub = new ASWC_Subscription( $subscription_id );
		if ( $sub && method_exists( $sub, 'get_edit_order_url' ) ) {
			return $sub->get_edit_order_url();
		}
	}

	return get_edit_post_link( $subscription_id, '' );
}

/**
 * Collect subscriptions created via Inespay.
 *
 * @return array
 */
function redsys_collect_inespay_subscriptions() {
	$orders = wc_get_orders(
		array(
			'limit'      => -1,
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Filter orders to Inespay subscriptions.
				'relation' => 'AND',
				array(
					'key'   => '_payment_method',
					'value' => 'inespayredsys',
				),
			array(
				'relation' => 'OR',
				array(
					'key'     => '_inespay_subscription_context',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_inespay_periodic_payin_id',
					'compare' => 'EXISTS',
				),
			),
			),
		)
	);

	$subscriptions = array();

	if ( empty( $orders ) ) {
		return $subscriptions;
	}

	foreach ( $orders as $order ) {
		if ( ! is_a( $order, 'WC_Order' ) ) {
			continue;
		}

		$subs = redsys_get_subscriptions_for_order( $order );

		if ( empty( $subs ) ) {
			continue;
		}

		foreach ( $subs as $sub_id => $type ) {
			if ( isset( $subscriptions[ $sub_id ] ) ) {
				continue;
			}

			if ( ! redsys_is_inespay_subscription( $sub_id, $type, $order ) ) {
				continue;
			}

			$status                   = redsys_normalize_subscription_status( redsys_get_subscription_status_value( $sub_id, $type ) );
			$subscriptions[ $sub_id ] = array(
				'id'             => $sub_id,
				'type'           => $type,
				'status'         => $status,
				'customer'       => redsys_get_subscription_customer_name( $sub_id, $type, $order ),
				'subject'        => redsys_get_subscription_subject( $sub_id, $order ),
				'products'       => redsys_get_subscription_products( $sub_id, $type, $order ),
				'pending_orders' => redsys_get_pending_orders_for_subscription( $sub_id, $type ),
				'link'           => redsys_get_subscription_edit_link( $sub_id, $type ),
			);
		}
	}

	return array_values( $subscriptions );
}

/**
 * Render the admin page content.
 *
 * @param string $default_tab Default tab slug.
 */
function redsys_render_inespay_subscriptions_page( $default_tab = 'all' ) {
	if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
		wp_die( esc_html__( 'You do not have permission to access this page.', 'woocommerce-redsys' ) );
	}

	$all_subscriptions = redsys_collect_inespay_subscriptions();

	$active = array_filter(
		$all_subscriptions,
		function ( $item ) {
			return 'active' === $item['status'];
		}
	);

	$review = array_filter(
		$all_subscriptions,
		function ( $item ) {
			return redsys_subscription_status_needs_review( $item['status'] );
		}
	);

	$expired = array_filter(
		$all_subscriptions,
		function ( $item ) {
			return 'expired' === $item['status'];
		}
	);

	$cancelled = array_filter(
		$all_subscriptions,
		function ( $item ) {
			return in_array( $item['status'], array( 'cancelled', 'canceled' ), true );
		}
	);

	$counts = array(
		'all'       => count( $all_subscriptions ),
		'active'    => count( $active ),
		'expired'   => count( $expired ),
		'cancelled' => count( $cancelled ),
		'review'    => count( $review ),
	);

	$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $default_tab; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$allowed     = array( 'all', 'active', 'review', 'expired', 'cancelled' );

	if ( ! in_array( $current_tab, $allowed, true ) ) {
		$current_tab = 'all';
	}

	switch ( $current_tab ) {
		case 'active':
			$display     = $active;
			$total_items = count( $active );
			break;
		case 'expired':
			$display     = $expired;
			$total_items = count( $expired );
			break;
		case 'cancelled':
			$display     = $cancelled;
			$total_items = count( $cancelled );
			break;
		case 'review':
			$display     = $review;
			$total_items = count( $review );
			break;
		case 'all':
		default:
			$display     = $all_subscriptions;
			$total_items = count( $all_subscriptions );
			break;
	}

		$per_page     = 20;
		$current_page = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$total_pages  = max( 1, (int) ceil( $total_items / $per_page ) );

	if ( $total_items > $per_page ) {
		$offset  = ( $current_page - 1 ) * $per_page;
		$display = array_slice( $display, $offset, $per_page );
	}

		$tabs = array(
			'all'       => array(
				/* translators: %d: Count of subscriptions. */
				'label' => sprintf( _n( 'All (%d)', 'All (%d)', $counts['all'], 'woocommerce-redsys' ), $counts['all'] ),
			),
			'active'    => array(
				/* translators: %d: Count of active subscriptions. */
				'label' => sprintf( _n( 'Active (%d)', 'Active (%d)', $counts['active'], 'woocommerce-redsys' ), $counts['active'] ),
			),
			'expired'   => array(
				/* translators: %d: Count of expired subscriptions. */
				'label' => sprintf( _n( 'Expired (%d)', 'Expired (%d)', $counts['expired'], 'woocommerce-redsys' ), $counts['expired'] ),
			),
			'cancelled' => array(
				/* translators: %d: Count of cancelled subscriptions. */
				'label' => sprintf( _n( 'Cancelled (%d)', 'Cancelled (%d)', $counts['cancelled'], 'woocommerce-redsys' ), $counts['cancelled'] ),
			),
			'review'    => array(
				/* translators: %d: Count of subscriptions that need bank review. */
				'label' => sprintf( _n( 'Review at bank (%d)', 'Review at bank (%d)', $counts['review'], 'woocommerce-redsys' ), $counts['review'] ),
			),
		);
		?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Inespay Subscriptions', 'woocommerce-redsys' ); ?></h1>
		<ul class="subsubsub">
			<?php
			$items_output = array();
			foreach ( $tabs as $slug => $tab ) {
				$class          = $slug === $current_tab ? 'current' : '';
				$items_output[] = sprintf(
					'<li><a class="%1$s" href="%2$s">%3$s</a></li>',
					esc_attr( $class ),
					esc_url( add_query_arg( 'tab', $slug ) ),
					esc_html( $tab['label'] )
				);
			}
			echo wp_kses_post( implode( ' | ', $items_output ) );
			?>
		</ul>
		<style>
			.subsubsub { margin-bottom: 12px; }
			.redsys-subscriptions-table .column-id { width: 120px; }
			.redsys-subscriptions-table .column-status { width: 140px; }
			.redsys-subscriptions-table .column-pending { width: 160px; }
			.redsys-subscriptions-table .column-actions { width: 90px; text-align: center; }
			.redsys-subscriptions-table mark.status { display: inline-block; padding: 6px 10px; border-radius: 4px; background: #e5e5e5; color: #444; font-weight: 600; }
			.redsys-subscriptions-table mark.status.status-active { background: #c6e6c3; color: #1f6932; }
			.redsys-subscriptions-table mark.status.status-pending,
			.redsys-subscriptions-table mark.status.status-on-hold,
			.redsys-subscriptions-table mark.status.status-onhold { background: #f0e1b0; color: #8a5b00; }
			.redsys-subscriptions-table mark.status.status-cancelled,
			.redsys-subscriptions-table mark.status.status-canceled { background: #d9d9d9; color: #555; }
			.redsys-subscriptions-table mark.status.status-expired { background: #d7c3d8; color: #4f2d4f; }
			.redsys-subscriptions-table mark.status.status-failed,
			.redsys-subscriptions-table mark.status.status-payment-failed,
			.redsys-subscriptions-table mark.status.status-payment_failed { background: #f5c6c6; color: #8a1f1f; }
			.redsys-subscriptions-table .redsys-action-icon { margin-left: 6px; display: inline-block; }
		</style>
		<table class="wp-list-table widefat fixed striped redsys-subscriptions-table">
			<thead>
				<tr>
					<th scope="col" class="column-id"><?php esc_html_e( 'Subscription ID', 'woocommerce-redsys' ); ?></th>
					<th scope="col" class="column-status"><?php esc_html_e( 'Status', 'woocommerce-redsys' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Product', 'woocommerce-redsys' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Name', 'woocommerce-redsys' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Transfer subject', 'woocommerce-redsys' ); ?></th>
					<th scope="col" class="column-pending"><?php esc_html_e( 'Pending orders', 'woocommerce-redsys' ); ?></th>
					<th scope="col" class="column-actions"><?php esc_html_e( 'Actions', 'woocommerce-redsys' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $display ) ) : ?>
					<tr>
						<td colspan="4"><?php esc_html_e( 'No Inespay subscriptions found for this view.', 'woocommerce-redsys' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $display as $row ) : ?>
						<tr>
							<td>
								<?php if ( ! empty( $row['link'] ) ) : ?>
									<a href="<?php echo esc_url( $row['link'] ); ?>" target="_blank" rel="noopener noreferrer">#<?php echo esc_html( $row['id'] ); ?></a>
								<?php else : ?>
									#<?php echo esc_html( $row['id'] ); ?>
								<?php endif; ?>
							</td>
							<td><?php echo wp_kses_post( redsys_render_subscription_status_badge( $row['status'] ) ); ?></td>
							<td><?php echo esc_html( $row['products'] ); ?></td>
							<td><?php echo esc_html( $row['customer'] ); ?></td>
							<td><?php echo esc_html( $row['subject'] ); ?></td>
							<td>
								<?php if ( ! empty( $row['pending_orders'] ) ) : ?>
									<?php
									$links = array();
									foreach ( $row['pending_orders'] as $pending_id ) {
										$link = get_edit_post_link( $pending_id, '' );
										if ( $link ) {
											$links[] = '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">#' . esc_html( $pending_id ) . '</a>';
										} else {
											$links[] = '#' . esc_html( $pending_id );
										}
									}
									echo wp_kses_post( implode( ', ', $links ) );
									?>
								<?php else : ?>
									<span aria-hidden="true">—</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $row['link'] ) : ?>
									<a href="<?php echo esc_url( $row['link'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'View subscription', 'woocommerce-redsys' ); ?>" title="<?php esc_attr_e( 'View subscription', 'woocommerce-redsys' ); ?>">
										<span class="dashicons dashicons-visibility"></span>
									</a>
								<?php else : ?>
									<span aria-hidden="true">—</span>
								<?php endif; ?>
								<?php
								$primary_order = ! empty( $row['pending_orders'] ) ? absint( $row['pending_orders'][0] ) : 0;
									$transfer_url  = $primary_order
										? wp_nonce_url(
											add_query_arg(
												array(
													'action'          => 'redsys_mark_transfer_received',
													'subscription_id' => absint( $row['id'] ),
													'order_id'        => $primary_order,
													'type'            => sanitize_key( $row['type'] ),
												),
												admin_url( 'admin-post.php' )
											),
											'redsys_mark_transfer_' . $row['id']
										)
										: '';
									$cancel_url    = wp_nonce_url(
										add_query_arg(
											array(
												'action' => 'redsys_cancel_subscription',
												'subscription_id' => absint( $row['id'] ),
											'type'   => sanitize_key( $row['type'] ),
										),
										admin_url( 'admin-post.php' )
									),
									'redsys_cancel_' . $row['id']
								);
								?>
									<?php if ( $transfer_url ) : ?>
										<a href="<?php echo esc_url( $transfer_url ); ?>" class="redsys-action-icon" title="<?php esc_attr_e( 'Mark transfer received (complete renewal)', 'woocommerce-redsys' ); ?>" aria-label="<?php esc_attr_e( 'Mark transfer received (complete renewal)', 'woocommerce-redsys' ); ?>">
											<span class="dashicons dashicons-money-alt"></span>
										</a>
									<?php endif; ?>
									<a href="<?php echo esc_url( $cancel_url ); ?>" class="redsys-action-icon" title="<?php esc_attr_e( 'Cancel order and subscription', 'woocommerce-redsys' ); ?>" aria-label="<?php esc_attr_e( 'Cancel order and subscription', 'woocommerce-redsys' ); ?>">
										<span class="dashicons dashicons-dismiss"></span>
									</a>
								</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'current'   => $current_page,
								'total'     => $total_pages,
								'prev_text' => __( '&laquo;', 'woocommerce-redsys' ),
								'next_text' => __( '&raquo;', 'woocommerce-redsys' ),
							)
						)
					);
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

add_action(
	'admin_menu',
	function () {
		if ( ! is_admin() || ! redsys_has_subscription_plugin_support() ) {
			return;
		}

		add_submenu_page(
			'woocommerce',
			__( 'Inespay Subscriptions', 'woocommerce-redsys' ),
			__( 'Inespay Subscriptions', 'woocommerce-redsys' ),
			'manage_woocommerce', // phpcs:ignore WordPress.WP.Capabilities.Unknown
			'redsys-inespay-subscriptions',
			'redsys_render_inespay_subscriptions_page'
		);
	}
);

/**
 * Handle mark-as-paid action for a subscription's order.
 */
add_action(
	'admin_post_redsys_mark_subscription_paid',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
			wp_die( esc_html__( 'You do not have permission to do this.', 'woocommerce-redsys' ) );
		}

		$subscription_id = isset( $_GET['subscription_id'] ) ? absint( wp_unslash( $_GET['subscription_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order_id        = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$nonce           = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $subscription_id || ! $order_id || ! wp_verify_nonce( $nonce, 'redsys_mark_paid_' . $subscription_id ) ) {
			wp_die( esc_html__( 'Invalid request.', 'woocommerce-redsys' ) );
		}

		$order = wc_get_order( $order_id );
	if ( $order && $order->has_status( array( 'pending', 'redsys-pbankt', 'inespay-pbankt', 'on-hold', 'onhold' ) ) ) {
			$order->update_status(
				'completed',
				__( 'Manually marked as paid from Inespay Subscriptions screen.', 'woocommerce-redsys' )
			);
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=redsys-inespay-subscriptions' ) );
		exit;
	}
);

/**
 * Handle mark transfer received action (complete renewal order).
 */
add_action(
	'admin_post_redsys_mark_transfer_received',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
			wp_die( esc_html__( 'You do not have permission to do this.', 'woocommerce-redsys' ) );
		}

		$subscription_id = isset( $_GET['subscription_id'] ) ? absint( wp_unslash( $_GET['subscription_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order_id        = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$type            = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$nonce           = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $subscription_id || ! $order_id || ! wp_verify_nonce( $nonce, 'redsys_mark_transfer_' . $subscription_id ) ) {
			wp_die( esc_html__( 'Invalid request.', 'woocommerce-redsys' ) );
		}

		$order = wc_get_order( $order_id );

		if ( $order && $order->has_status( array( 'pending', 'redsys-pbankt', 'inespay-pbankt', 'on-hold', 'onhold' ) ) ) {
			$order->payment_complete();
			if ( ! $order->has_status( array( 'completed', 'processing' ) ) ) {
				$order->update_status( 'completed', __( 'Inespay transfer confirmed manually.', 'woocommerce-redsys' ) );
			} else {
				$order->add_order_note( __( 'Inespay transfer confirmed manually.', 'woocommerce-redsys' ) );
			}

			if ( function_exists( 'WCRed' ) ) {
				WCRed()->log( 'inespay', 'Manual transfer confirmation for order ' . $order_id . ' (subscription ' . $subscription_id . ')' );
			}

			if ( $subscription_id && 'wcs' === $type && function_exists( 'wcs_get_subscription' ) ) {
				$sub = wcs_get_subscription( $subscription_id );
				if ( $sub ) {
					try {
						$sub->update_status( 'active', __( 'Inespay transfer confirmed manually.', 'woocommerce-redsys' ) );
					} catch ( Exception $e ) {
						$sub->add_order_note(
							sprintf(
								/* translators: %s: error message. */
								__( 'Could not update subscription status after confirming transfer: %s', 'woocommerce-redsys' ),
								$e->getMessage()
							)
						);
					}
				}
			}

			// Handle ASWC subscriptions.
			if ( $subscription_id && 'aswc' === $type && class_exists( 'ASWC_Subscription' ) ) {
				$sub = new ASWC_Subscription( $subscription_id );
				if ( $sub ) {
					try {
						$sub->set_status( 'active' );
						$sub->save();
						$sub->add_order_note( __( 'Inespay transfer confirmed manually.', 'woocommerce-redsys' ) );
					} catch ( Exception $e ) {
						$sub->add_order_note(
							sprintf(
								/* translators: %s: error message. */
								__( 'Could not update subscription status after confirming transfer: %s', 'woocommerce-redsys' ),
								$e->getMessage()
							)
						);
					}
				}
			}
			do_action( 'inespay_post_payment_complete', $order->get_id() );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=redsys-inespay-subscriptions' ) );
		exit;
	}
);

/**
 * Handle cancel subscription action.
 */
add_action(
	'admin_post_redsys_cancel_subscription',
	function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
			wp_die( esc_html__( 'You do not have permission to do this.', 'woocommerce-redsys' ) );
		}

		$subscription_id = isset( $_GET['subscription_id'] ) ? absint( wp_unslash( $_GET['subscription_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$type            = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$nonce           = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $subscription_id || ! wp_verify_nonce( $nonce, 'redsys_cancel_' . $subscription_id ) ) {
			wp_die( esc_html__( 'Invalid request.', 'woocommerce-redsys' ) );
		}

		redsys_cancel_subscription( $subscription_id, $type );

		// Also cancel related pending orders for this subscription.
		$pending_orders = redsys_get_pending_orders_for_subscription( $subscription_id, $type, -1 );
		if ( ! empty( $pending_orders ) ) {
			foreach ( $pending_orders as $order_id ) {
				$order = wc_get_order( $order_id );
				if ( $order && ! $order->has_status( array( 'cancelled', 'refunded', 'completed' ) ) ) {
					$order->update_status(
						'cancelled',
						__( 'Cancelled from Inespay Subscriptions screen.', 'woocommerce-redsys' )
					);
				}
			}
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=redsys-inespay-subscriptions' ) );
		exit;
	}
);
