<?php
/**
 * Class Redsys Pay One Clic
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 24.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Redsys Pay One Clic
 */
class Redsys_Pay_One_Clic {

	/**
	 * Contructor.
	 */
	public function __construct() {
	}
	/**
	 * Get Billing Address
	 *
	 * @param int $user_id Userd ID.
	 */
	public function get_billing_address( $user_id ) {
		$billing_address = array(
			'first_name' => get_user_meta( $user_id, 'first_name', true ),
			'last_name'  => get_user_meta( $user_id, 'last_name', true ),
			'company'    => get_user_meta( $user_id, 'billing_company', true ),
			'email'      => get_user_meta( $user_id, 'billing_email', true ),
			'phone'      => get_user_meta( $user_id, 'billing_phone', true ),
			'address_1'  => get_user_meta( $user_id, 'billing_address_1', true ),
			'address_2'  => get_user_meta( $user_id, 'billing_address_2', true ),
			'city'       => get_user_meta( $user_id, 'billing_city', true ),
			'state'      => get_user_meta( $user_id, 'billing_state', true ),
			'postcode'   => get_user_meta( $user_id, 'billing_postcode', true ),
			'country'    => get_user_meta( $user_id, 'billing_country', true ),
		);
		return $billing_address;
	}
	/**
	 * Get Shipping Address
	 *
	 * @param int $user_id Userd ID.
	 */
	public function get_shipping_address( $user_id ) {
		if ( get_user_meta( $user_id, 'first_name', true ) ) {
			$shipping_address = array(
				'first_name' => get_user_meta( $user_id, 'first_name', true ),
				'last_name'  => get_user_meta( $user_id, 'last_name', true ),
				'company'    => get_user_meta( $user_id, 'shipping_company', true ),
				'email'      => get_user_meta( $user_id, 'shipping_email', true ),
				'phone'      => get_user_meta( $user_id, 'shipping_phone', true ),
				'address_1'  => get_user_meta( $user_id, 'shipping_address_1', true ),
				'address_2'  => get_user_meta( $user_id, 'shipping_address_2', true ),
				'city'       => get_user_meta( $user_id, 'shipping_city', true ),
				'state'      => get_user_meta( $user_id, 'shipping_state', true ),
				'postcode'   => get_user_meta( $user_id, 'shipping_postcode', true ),
				'country'    => get_user_meta( $user_id, 'shipping_country', true ),
			);
		} else {
			$shipping_address = array(
				'first_name' => get_user_meta( $user_id, 'first_name', true ),
				'last_name'  => get_user_meta( $user_id, 'last_name', true ),
				'company'    => get_user_meta( $user_id, 'billing_company', true ),
				'email'      => get_user_meta( $user_id, 'billing_email', true ),
				'phone'      => get_user_meta( $user_id, 'billing_phone', true ),
				'address_1'  => get_user_meta( $user_id, 'billing_address_1', true ),
				'address_2'  => get_user_meta( $user_id, 'billing_address_2', true ),
				'city'       => get_user_meta( $user_id, 'billing_city', true ),
				'state'      => get_user_meta( $user_id, 'billing_state', true ),
				'postcode'   => get_user_meta( $user_id, 'billing_postcode', true ),
				'country'    => get_user_meta( $user_id, 'billing_country', true ),
			);
		}
				return $shipping_address;
	}
	/**
	 * Create a subscription for an order and a given product.
	 * Supports multiple subscription plugins:
	 * - WooCommerce Subscriptions
	 * - YITH WooCommerce Subscription
	 * - SUMO Subscriptions
	 * - Advanced Subscriptions for WooCommerce (ASWC)
	 * - Subscriptions for WooCommerce (WP Swings)
	 *
	 * @param int    $order_id   Order ID.
	 * @param int    $product_id Product ID.
	 * @param int    $user_id    User ID.
	 * @param string $status     Initial subscription status.
	 *
	 * @return int|false Subscription ID on success, false on failure.
	 */
	public function create_subscription_for_order( $order_id, $product_id, $user_id = 0, $status = 'pending' ) {

		$order   = wc_get_order( $order_id );
		$product = wc_get_product( $product_id );

		if ( ! $order || ! $product ) {
			return false;
		}

		$subscription_id = false;

		// 1. WooCommerce Subscriptions.
		if ( function_exists( 'wcs_create_subscription' ) && $product->is_type( array( 'subscription', 'variable-subscription', 'subscription_variation' ) ) ) {
			// Determine initial status.
			$initial_status = ! empty( $status ) ? $status : 'on-hold';

			$subscription_args = array(
				'order_id'          => $order_id,
				'customer_id'       => $user_id,
				'billing_period'    => WC_Subscriptions_Product::get_period( $product ),
				'billing_interval'  => WC_Subscriptions_Product::get_interval( $product ),
				'start_date'        => gmdate( 'Y-m-d H:i:s' ),
				'trial_end_date'    => WC_Subscriptions_Product::get_trial_expiration_date( $product ),
				'next_payment_date' => WC_Subscriptions_Product::get_first_renewal_payment_date( $product, $order_id ),
				'end_date'          => WC_Subscriptions_Product::get_expiration_date( $product ),
				'status'            => $initial_status,
			);

			$subscription = wcs_create_subscription( $subscription_args );

			if ( ! is_wp_error( $subscription ) && $subscription instanceof WC_Subscription ) {
				$subscription->add_product( $product );
				$subscription->calculate_totals();
				$subscription->set_parent_id( $order_id );
				$subscription->set_payment_method( 'redsys' );
				$subscription->save();
				$subscription_id = $subscription->get_id();
			}

			return $subscription_id;
		}

		// 2. YITH WooCommerce Subscription.
		if ( defined( 'YITH_YWSBS_VERSION' ) ) {
			$is_yith_subscription = $product->get_meta( '_ywsbs_subscription' );
			if ( 'yes' === $is_yith_subscription ) {
				// YITH creates subscriptions via checkout hook.
				do_action( 'woocommerce_checkout_order_processed', $order_id, array(), $order );
				return true;
			}
		}

		// 3. SUMO Subscriptions.
		if ( function_exists( 'sumo_is_subscription_product' ) && sumo_is_subscription_product( $product_id ) ) {
			// SUMO creates subscriptions via checkout hook.
			do_action( 'woocommerce_checkout_order_processed', $order_id, array(), $order );
			return true;
		}

		// 4. Advanced Subscriptions for WooCommerce (ASWC).
		if ( function_exists( 'aswc_is_subscription_product' ) && aswc_is_subscription_product( $product_id ) ) {
			do_action( 'woocommerce_checkout_order_processed', $order_id, array(), $order );
			// Also trigger store API hook for blocks compatibility.
			do_action( 'woocommerce_store_api_checkout_order_processed', $order );
			return true;
		}

		// 5. Subscriptions for WooCommerce (WP Swings).
		if ( function_exists( 'wps_sfw_check_product_is_subscription' ) && wps_sfw_check_product_is_subscription( $product_id ) ) {
			$order->update_meta_data( 'wps_sfw_order_has_subscription', 'yes' );
			$order->save();
			do_action( 'woocommerce_checkout_order_processed', $order_id, array(), $order );
			return true;
		}

		return $subscription_id;
	}

	/**
	 * Update Subscription Status for all supported subscription plugins.
	 * Supports:
	 * - WooCommerce Subscriptions
	 * - YITH WooCommerce Subscription
	 * - SUMO Subscriptions
	 * - Advanced Subscriptions for WooCommerce (ASWC)
	 * - Subscriptions for WooCommerce (WP Swings)
	 *
	 * @param int    $order_id   Order ID.
	 * @param string $new_status New Status.
	 */
	public function update_subscription_status( $order_id, $new_status ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// 1. WooCommerce Subscriptions.
		if ( function_exists( 'wcs_order_contains_subscription' ) && wcs_order_contains_subscription( $order_id ) ) {
			$subscriptions = wcs_get_subscriptions_for_order( $order_id );
			foreach ( $subscriptions as $subscription ) {
				$subscription->update_status( $new_status );
			}
		}

		// 2. YITH WooCommerce Subscription.
		if ( defined( 'YITH_YWSBS_VERSION' ) ) {
			$subscription_ids = $order->get_meta( 'subscriptions' );
			if ( ! empty( $subscription_ids ) && is_array( $subscription_ids ) ) {
				foreach ( $subscription_ids as $sub_id ) {
					if ( function_exists( 'ywsbs_get_subscription' ) ) {
						$subscription = ywsbs_get_subscription( $sub_id );
						if ( $subscription ) {
							$yith_status = 'active' === $new_status ? 'active' : $new_status;
							$subscription->set( 'status', $yith_status );
						}
					}
				}
			}
		}

		// 3. SUMO Subscriptions - Status is handled automatically via order status change.
		// When order status changes to completed/processing, SUMO activates subscription.

		// 4. Advanced Subscriptions for WooCommerce (ASWC).
		if ( function_exists( 'aswc_get_subscriptions_for_order' ) ) {
			$aswc_subscriptions = aswc_get_subscriptions_for_order( $order_id );
			if ( ! empty( $aswc_subscriptions ) ) {
				foreach ( $aswc_subscriptions as $aswc_sub ) {
					if ( is_object( $aswc_sub ) && method_exists( $aswc_sub, 'update_status' ) ) {
						$aswc_sub->update_status( $new_status );
					}
				}
			}
		}

		// 5. Subscriptions for WooCommerce (WP Swings) - Status handled via order hooks.
		// When order is completed, WPS SFW activates subscriptions automatically.
	}
	/**
	 * Create Order
	 *
	 * @param int    $user_id Userd ID.
	 * @param int    $product_id Product ID.
	 * @param int    $qty Quantity.
	 * @param string $shipping_method Shipping Method.
	 * @param string $gateway_id Gateway ID.
	 */
	public function create_order( $user_id, $product_id, $qty, $shipping_method = '', $gateway_id = 'redsys' ) {

		WCRed()->log( 'redsys-pay', 'create_order' );
		WCRed()->log( 'redsys-pay', 'user_id: ' . $user_id );
		WCRed()->log( 'redsys-pay', 'product_id: ' . $product_id );
		WCRed()->log( 'redsys-pay', 'qty: ' . $qty );
		WCRed()->log( 'redsys-pay', 'gateway_id: ' . $gateway_id );
		WCRed()->log( 'redsys-pay', 'shipping_method: ' . $shipping_method );

		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user_id          = get_current_user_id();
		$args             = array(
			'customer_id' => $user_id,
		);
		$order            = wc_create_order( $args );
		$billing_address  = $this->get_billing_address( $user_id );
		$shipping_address = $this->get_shipping_address( $user_id );
		$order->add_product( wc_get_product( $product_id ), $qty );
		$order->set_address( $billing_address, 'billing' );
		$order->set_address( $shipping_address, 'shipping' );
		$gateways = WC()->payment_gateways->payment_gateways();
		$order->set_payment_method( $gateways[ $gateway_id ] );

		WCRed()->log( 'redsys-pay', 'shipping_method: ' . $shipping_method );

		if ( ! empty( $shipping_method ) ) {
			list($method_id, $encoded_label, $cost_cents) = explode( '-', $shipping_method );

			$label = base64_decode( $encoded_label ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$cost  = floatval( $cost_cents ) / 100; // Convierte los centavos a formato decimal.

			WCRed()->log( 'redsys-pay', 'method_id: ' . $method_id );
			WCRed()->log( 'redsys-pay', 'label: ' . $label );
			WCRed()->log( 'redsys-pay', 'cost: ' . $cost );

			// Se asume que $method_id tiene el formato 'method:instance_id'.
			list($method, $instance_id) = explode( ':', $method_id );

			// Recuperar la instancia del método de envío.
			$shipping_method_instance = WC_Shipping_Zones::get_shipping_method( $instance_id );

			if ( $shipping_method_instance ) {
				$item = new WC_Order_Item_Shipping();
				$item->set_method_title( $label );
				$item->set_method_id( $method_id ); // Aquí usamos 'method:instance_id'.
				$item->set_total( $cost );
				$order->add_item( $item );
			}
		}

		$order->calculate_totals();
		// Update the status and add a note.
		$order->update_status( 'pending', 'Redsys Pay with 1clic Button!', true );
		// Save.
		$order->save();

		$order_id        = $order->get_id();
		$subscription_id = $this->create_subscription_for_order( $order_id, $product_id, $user_id, 'on-hold' );

		return $order_id;
	}
		/**
		 * Process Payment
		 *
		 * @param int                    $order_id Order ID.
		 * @param string                 $token    Token.
		 * @param WC_Gateway_Redsys|null $gateway  Gateway instance.
		 */
	public function process_payment( $order_id, $token, $gateway = null ) {

			$order      = wc_get_order( $order_id );
			$gateway    = $gateway ? $gateway : new WC_Gateway_Redsys();
			$token_type = 'C';

		if ( 'yes' === $gateway->debug ) {
			WCRed()->log( 'redsys', 'Order bigger 0' );
		}
		$token_type = WCRed()->get_redsys_transient( $order_id . '_redsys_token_type' );
		if ( 'R' === $token_type ) {
			$result = $gateway->pay_with_token_r( $order_id, $token );
			if ( $result ) {
				if ( 'yes' === $gateway->debug ) {
					WCRed()->log( 'redsys', 'Pago mediante token CORRECTO' );
				}
				$this->update_subscription_status( $order_id, 'active' );
				return array(
					'result'   => 'success',
					'redirect' => add_query_arg( 'utm_nooverride', '1', $gateway->get_return_url( $order ) ),
				);
			} else {
				if ( 'yes' === $gateway->debug ) {
					WCRed()->log( 'redsys', 'Pago mediante token FALLIDO' );
				}
				$error = 'We are having trouble charging the card, please try another one';
				/**
				 * Redsys_post_payment_error.
				 *
				 * @param int    $order_id Order ID.
				 * @param string $error Error.
				 * @since 23.0.0
				 */
				do_action( 'redsys_post_payment_error', $order->get_id(), $error );
				wc_add_notice( 'We are having trouble charging the card, please try another one. ', 'error' );
			}
		} else {
			$result = $gateway->pay_with_token_c( $order_id, $token );
			if ( 'success' === $result ) {
				if ( 'yes' === $gateway->debug ) {
					WCRed()->log( 'redsys', '$result: success' );
				}
				return array(
					'result'   => 'success',
					'redirect' => add_query_arg( 'utm_nooverride', '1', $gateway->get_return_url( $order ) ),
				);
			} elseif ( 'ChallengeRequest' === $result ) {
				if ( 'yes' === $gateway->debug ) {
					WCRed()->log( 'redsys', '$result: ChallengeRequest' );
				}
				return array(
					'result'   => 'success',
					'redirect' => $order->get_checkout_payment_url( true ) . '#3DSform',
				);
			} elseif ( 'threeDSMethodURL' === $result ) {
				if ( 'yes' === $gateway->debug ) {
					WCRed()->log( 'redsys', '$result: threeDSMethodURL' );
					WCRed()->log( 'redsys', '$gateway->notify_url: ' . $gateway->notify_url );
				}
				return array(
					'result'   => 'success',
					'redirect' => $gateway->notify_url . '&threeDSMethodURL=true&order=' . $order_id,
				);
			}
		}
	}
}
/**
 * WCRed_pay
 *
 * @return Redsys_Pay_One_Clic
 */
function WCRed_pay() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid,Universal.Files.SeparateFunctionsFromOO.Mixed
	return new Redsys_Pay_One_Clic();
}
