<?php
/**
 * Class WC_Gateway_Inespay_Redsys
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 28.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Gateway_Inespay_Redsys' ) ) :

	/**
	 * Inespay payment gateway.
	 */
	class WC_Gateway_Inespay_Redsys extends WC_Payment_Gateway {

		/**
		 * Gateway ID.
		 *
		 * @var string
		 */
		public $id = 'inespayredsys';

		/**
		 * Whether the gateway has fields.
		 *
		 * @var bool
		 */
		public $has_fields = false;

		/**
		 * API key.
		 *
		 * @var string
		 */
		protected $api_key;

		/**
		 * API token.
		 *
		 * @var string
		 */
		protected $api_token;

		/**
		 * Optional creditor account (IBAN).
		 *
		 * @var string
		 */
		protected $creditor_account;

		/**
		 * Optional expiration in minutes.
		 *
		 * @var string
		 */
		protected $expiration;

		/**
		 * Content type for callbacks.
		 *
		 * @var string
		 */
		protected $notif_content_type;

		/**
		 * Debug flag.
		 *
		 * @var string
		 */
		protected $debug;

		/**
		 * Test mode flag.
		 *
		 * @var string
		 */
		protected $testmode;

		/**
		 * Current environment (san|pro).
		 *
		 * @var string
		 */
		protected $environment;

		/**
		 * Users that can view gateway in test mode.
		 *
		 * @var array
		 */
		protected $testshowgateway;

		/**
		 * Product availability mode: always, all_except, only_selected.
		 *
		 * @var string
		 */
		protected $product_availability;

		/**
		 * Notification URL for callbacks.
		 *
		 * @var string
		 */
		public $notify_url;

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->method_title       = __( 'Inespay Bank Transfer Premium (by José Conti)', 'woocommerce-redsys' );
			$this->method_description = __( 'Instant bank transfer via Inespay.', 'woocommerce-redsys' );
			$this->icon               = apply_filters( 'woocommerce_' . $this->id . '_icon', REDSYS_PLUGIN_URL_P . 'assets/images/inespay.svg' );
			$this->supports           = array(
				'products',
				'refunds',
				'subscriptions',
				'subscription_suspension',
				'subscription_reactivation',
				'subscription_cancellation',
				'subscription_amount_changes',
				'subscription_date_changes',
				'subscription_payment_method_change_admin',
				'subscription_payment_method_change_customer',
				'subscription_payment_method_change',
				'multiple_subscriptions',
				'yith_subscriptions',
				'yith_subscriptions_multiple',
				'yith_subscriptions_scheduling',
				'yith_subscriptions_payment_date',
				'yith_subscriptions_recurring_amount',
				'aswc_subscriptions',
				'wbte_wc_subscriptions',
				'cart_checkout_blocks',
			);
			$this->notify_url         = add_query_arg( 'wc-api', 'wc_gateway_' . $this->id, home_url( '/' ) );

			$this->init_form_fields();
			$this->init_settings();

			$this->title            = WCRed()->get_redsys_option( 'title', $this->id );
			$this->description      = WCRed()->get_redsys_option( 'description', $this->id );
			$this->debug            = WCRed()->get_redsys_option( 'debug', $this->id );
			$this->testmode         = WCRed()->get_redsys_option( 'testmode', $this->id );
			$this->testshowgateway  = WCRed()->get_redsys_option( 'testshowgateway', $this->id );
			$this->api_key          = WCRed()->get_redsys_option( 'api_key', $this->id );
			$this->api_token        = WCRed()->get_redsys_option( 'api_token', $this->id );
			$this->environment      = ( 'yes' === $this->testmode ) ? 'san' : 'pro';
			$this->creditor_account     = WCRed()->get_redsys_option( 'creditor_account', $this->id );
			$this->expiration           = WCRed()->get_redsys_option( 'expiration', $this->id );
			$this->product_availability = WCRed()->get_redsys_option( 'product_availability', $this->id );
			// Inespay callbacks use JSON; keep it fixed.
			$this->notif_content_type = 'application/json';

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_action( 'woocommerce_api_wc_gateway_' . $this->id, array( $this, 'handle_callback' ) );
			add_action( 'woocommerce_api_wc_gateway_' . $this->id . '_return', array( $this, 'handle_return_redirect' ) );
			add_filter( 'woocommerce_available_payment_gateways', array( $this, 'maybe_limit_gateway_visibility' ) );

			// WooCommerce Subscriptions (WCS).
			if ( class_exists( 'WC_Subscriptions_Order' ) ) {
				add_action( 'woocommerce_scheduled_subscription_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );
			}

			// YITH WooCommerce Subscription renewals.
			add_action( 'ywsbs_pay_renew_order_with_' . $this->id, array( $this, 'renew_yith_subscription' ), 10, 2 );

			// Advanced Subscriptions for WooCommerce.
			add_action( 'advanced_scheduled_subscription_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );
			add_filter( 'aswc_jc_process_renewal_payment_' . $this->id, array( $this, 'aswc_process_renewal_payment' ), 10, 5 );

			// WBTE WC Subscriptions.
			add_action( 'wbte_subscription_scheduled_renewal_payment_' . $this->id, array( $this, 'doing_scheduled_subscription_payment' ), 10, 2 );
			add_filter( 'wbte_subscription_payment_meta', array( $this, 'wbte_add_subscription_payment_meta' ), 10, 2 );
			add_action( 'wbte_subscription_activated_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
			add_action( 'wbte_subscription_on-hold_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
			add_action( 'wbte_subscription_cancelled_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );
			add_action( 'wbte_subscription_expired_' . $this->id, array( $this, 'wbte_log_subscription_status_change' ) );

			// Subscriptions for WooCommerce (WP Swings).
			add_action( 'wps_sfw_other_payment_gateway_renewal', array( $this, 'wps_sfw_process_subscription_payment' ), 10, 3 );
			add_filter( 'wps_sfw_supported_payment_gateway_for_woocommerce', array( $this, 'wps_sfw_supported_payment_gateway' ), 10, 2 );

			// SUMO Subscriptions.
			add_filter( 'sumosubscriptions_available_payment_gateways', __CLASS__ . '::add_subscription_supports' );
		}

		/**
		 * Comprueba si la dirección del cliente está en un país permitido.
		 *
		 * @return bool
		 */
		protected function is_allowed_country() {
			$allowed  = array( 'ES', 'PT', 'IT' );
			$customer = WC()->customer;
			$billing  = $customer ? $customer->get_billing_country() : '';
			$shipping = $customer ? $customer->get_shipping_country() : '';
			$country  = $shipping ? $shipping : $billing;

			if ( empty( $country ) ) {
				$base    = wc_get_base_location();
				$country = isset( $base['country'] ) ? $base['country'] : '';
			}

			return in_array( strtoupper( $country ), $allowed, true );
		}

		/**
		 * Only available in allowed countries.
		 *
		 * @return bool
		 */
		public function is_available() {
			// Check if gateway is enabled.
			if ( 'yes' !== $this->enabled ) {
				return false;
			}

			if ( ! $this->is_allowed_country() ) {
				return false;
			}

			if ( ! $this->is_available_for_cart_products() ) {
				return false;
			}

			return true;
		}

		/**
		 * Check if the gateway is available based on cart products configuration.
		 *
		 * Logic:
		 * - 'always': Gateway is always available.
		 * - 'all_except': Gateway is available unless a product has _inespay_not_allowed = 'yes'.
		 * - 'only_selected': Gateway is only available if at least one product has _inespay_allowed = 'yes'.
		 *
		 * For subscriptions: ALL products must allow payment.
		 * For simple payments: At least ONE product must allow payment.
		 *
		 * @return bool
		 */
		protected function is_available_for_cart_products() {
			// Skip check if not on frontend or no cart.
			if ( is_admin() || ! WC()->cart || WC()->cart->is_empty() ) {
				return true;
			}

			$availability = $this->product_availability;

			// If 'always' or not set, gateway is available.
			if ( empty( $availability ) || 'always' === $availability ) {
				return true;
			}

			$cart_items       = WC()->cart->get_cart();
			$is_subscription  = $this->cart_contains_subscription();
			$allowed_count    = 0;
			$disallowed_count = 0;
			$total_products   = count( $cart_items );

			foreach ( $cart_items as $cart_item ) {
				$product_id = $cart_item['product_id'];
				$product    = wc_get_product( $product_id );

				if ( ! $product ) {
					continue;
				}

				if ( 'all_except' === $availability ) {
					// Check if product is explicitly disallowed.
					$not_allowed = $product->get_meta( '_inespay_not_allowed' );
					if ( 'yes' === $not_allowed ) {
						++$disallowed_count;
					} else {
						++$allowed_count;
					}
				} elseif ( 'only_selected' === $availability ) {
					// Check if product is explicitly allowed.
					$allowed = $product->get_meta( '_inespay_allowed' );
					if ( 'yes' === $allowed ) {
						++$allowed_count;
					} else {
						++$disallowed_count;
					}
				}
			}

			// Apply subscription vs simple payment logic.
			if ( $is_subscription && 'all_except' === $availability ) {
				// For subscriptions: ALL products must NOT be disallowed.
				return 0 === $disallowed_count;
			} elseif ( $is_subscription && 'only_selected' === $availability ) {
				// For subscriptions: ALL products must be explicitly allowed.
				return $allowed_count === $total_products;
			} elseif ( ! $is_subscription && 'all_except' === $availability ) {
				// For simple payments: At least one product must NOT be disallowed.
				return $allowed_count > 0;
			} elseif ( ! $is_subscription && 'only_selected' === $availability ) {
				// For simple payments: At least one product must be explicitly allowed.
				return $allowed_count > 0;
			}

			return true;
		}

		/**
		 * Check if the cart contains a subscription product.
		 *
		 * @return bool
		 */
		protected function cart_contains_subscription() {
			if ( ! WC()->cart ) {
				return false;
			}

			// WooCommerce Subscriptions.
			if ( class_exists( 'WC_Subscriptions_Cart' ) && WC_Subscriptions_Cart::cart_contains_subscription() ) {
				return true;
			}

			// YITH Subscriptions.
			if ( function_exists( 'YITH_WC_Subscription' ) ) {
				foreach ( WC()->cart->get_cart() as $cart_item ) {
					$product = wc_get_product( $cart_item['product_id'] );
					if ( $product && 'yes' === $product->get_meta( '_ywsbs_subscription' ) ) {
						return true;
					}
				}
			}

			// SUMO Subscriptions.
			if ( function_exists( 'sumo_is_subscription_product' ) ) {
				foreach ( WC()->cart->get_cart() as $cart_item ) {
					if ( sumo_is_subscription_product( $cart_item['product_id'] ) ) {
						return true;
					}
				}
			}

			// Subscriptions for WooCommerce (WP Swings).
			if ( function_exists( 'wps_sfw_check_product_is_subscription' ) ) {
				foreach ( WC()->cart->get_cart() as $cart_item ) {
					if ( wps_sfw_check_product_is_subscription( $cart_item['product_id'] ) ) {
						return true;
					}
				}
			}

			// Advanced Subscriptions for WooCommerce.
			if ( function_exists( 'aswc_cart_has_subscription_product' ) && aswc_cart_has_subscription_product() ) {
				return true;
			}

			return false;
		}

		/**
		 * Build description for payment; for subscriptions use subscription ID + customer name.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		protected function get_payment_description( $order ) {
			$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

				$subscription_id = $this->get_subscription_id_from_order( $order );
			if ( $subscription_id ) {
				/* translators: 1: Subscription ID, 2: Customer name. */
				return sprintf( __( 'Subscription %1$s - %2$s', 'woocommerce-redsys' ), $subscription_id, $name );
			}

				/* translators: 1: Order number, 2: Store name. */
				return sprintf( __( 'Order %1$s - %2$s', 'woocommerce-redsys' ), $order->get_order_number(), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		}

		/**
		 * Try to extract a subscription ID from the order across supported plugins.
		 *
		 * @param WC_Order $order Order.
		 * @return int|false
		 */
		protected function get_subscription_id_from_order( $order ) {
			$order_id = $order->get_id();

			if ( function_exists( 'wcs_get_subscriptions_for_order' ) ) {
				$subscriptions = wcs_get_subscriptions_for_order( $order->get_id(), array( 'order_type' => 'any' ) );
				if ( ! empty( $subscriptions ) && is_array( $subscriptions ) ) {
					$subscription_ids = array_keys( $subscriptions );
					$subscription_id  = absint( reset( $subscription_ids ) );
					return $subscription_id;
				}
			}

			// SUMO Subscriptions.
			if ( function_exists( 'sumosubs_get_subscriptions_by_order' ) ) {
				$sumo_subs = sumosubs_get_subscriptions_by_order( $order_id );
				if ( ! empty( $sumo_subs ) ) {
					return absint( reset( $sumo_subs ) );
				}
			}

			// YITH Subscriptions stores subscriptions meta.
			if ( defined( 'YITH_YWSBS_PREMIUM' ) || defined( 'YITH_YWSBS_VERSION' ) ) {
				$yith_meta = $order->get_meta( 'subscriptions' );
				if ( is_array( $yith_meta ) && ! empty( $yith_meta ) ) {
					$keys = array_keys( $yith_meta );
					return absint( reset( $keys ) );
				}
				if ( ! empty( $yith_meta ) && is_scalar( $yith_meta ) ) {
					return absint( $yith_meta );
				}
			}

			// SUMO Subscriptions: try common meta keys.
			if ( defined( 'SUMO_SUBSCRIPTIONS_PLUGIN_FILE' ) ) {
				$sumo_keys = array(
					'_sumo_subscription_id',
					'_sumo_parent_subscription_id',
					'sumo_subscription_id',
				);
				foreach ( $sumo_keys as $key ) {
					$val = $order->get_meta( $key );
					if ( $val ) {
						return absint( $val );
					}
				}
			}

			// Subscriptions for WooCommerce (WP Swings).
			if ( function_exists( 'wps_sfw_order_has_subscription' ) || defined( 'SUBSCRIPTIONS_FOR_WOOCOMMERCE_VERSION' ) || defined( 'WOOCOMMERCE_SUBSCRIPTIONS_PRO_VERSION' ) ) {
				$wps_keys = array(
					'wps_sfw_subscription_id',
					'_wps_sfw_subscription_id',
					'wps_sfw_parent_order',
				);
				$wps_id   = $order->get_meta( 'wps_subscription_id' );
				if ( $wps_id ) {
					return absint( $wps_id );
				}
				foreach ( $wps_keys as $key ) {
					$val = $order->get_meta( $key );
					if ( $val ) {
						return absint( $val );
					}
				}
			}

			// Advanced Subscriptions for WooCommerce (ASWC).
			if ( function_exists( 'aswc_get_meta_data' ) ) {
				$aswc_id = aswc_get_meta_data( $order_id, 'aswc_subscription', true );
				if ( $aswc_id ) {
					return absint( $aswc_id );
				}
			}

			return false;
		}

		/**
		 * Build subscription context (id, frequency, start/end dates) from supported plugins.
		 *
		 * @param WC_Order $order Order.
		 * @return array|false
		 */
		protected function get_subscription_context( $order ) {
			$subscription_id = $this->get_subscription_id_from_order( $order );
			if ( ! $subscription_id ) {
				return false;
			}

			// Defaults.
			$frequency        = 'Monthly';
			$start_date       = gmdate( 'Y-m-d', strtotime( '+1 day' ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
			$end_date         = '';
			$recurring_amount = null;

			// WooCommerce Subscriptions detail (best effort).
			if ( function_exists( 'wcs_is_subscription' ) && wcs_is_subscription( $subscription_id ) ) {
				$sub = wcs_get_subscription( $subscription_id );
				if ( $sub ) {
					$interval  = (int) $sub->get_billing_interval();
					$period    = $sub->get_billing_period();
					$frequency = $this->map_subscription_frequency( $interval, $period );

					$next_payment = $sub->get_date( 'next_payment' );
					if ( $next_payment ) {
						$start_date = gmdate( 'Y-m-d', $sub->get_time( 'next_payment' ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
					}

					$end = $sub->get_date( 'end' );
					if ( $end ) {
						$end_date = gmdate( 'Y-m-d', $sub->get_time( 'end' ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
					}

					// WC Subscriptions::get_total() returns the recurring amount, not the parent order total.
					$recurring_amount = (float) $sub->get_total();
				}
			} elseif ( function_exists( 'sumo_get_subscription_plan' ) ) {
				$plan = sumo_get_subscription_plan( $subscription_id );
				if ( is_array( $plan ) ) {
					$interval = ! empty( $plan['subscription_duration_value'] ) ? absint( $plan['subscription_duration_value'] ) : 1;
					$period   = '';
					if ( ! empty( $plan['subscription_duration'] ) ) {
						$period_map = array(
							'D' => 'day',
							'W' => 'week',
							'M' => 'month',
							'Y' => 'year',
						);
						$period     = isset( $period_map[ $plan['subscription_duration'] ] ) ? $period_map[ $plan['subscription_duration'] ] : 'month';
					}
					$frequency = $this->map_subscription_frequency( $interval, $period );

					if ( isset( $plan['recurring_amount'] ) && '' !== $plan['recurring_amount'] ) {
						$recurring_amount = (float) $plan['recurring_amount'];
					} elseif ( isset( $plan['subscription_amount'] ) && '' !== $plan['subscription_amount'] ) {
						$recurring_amount = (float) $plan['subscription_amount'];
					}
				}
				$start_meta = get_post_meta( $subscription_id, 'sumo_get_sub_start_date', true );
				if ( $start_meta ) {
					$start_date = gmdate( 'Y-m-d', strtotime( $start_meta ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				}
				$next_meta = get_post_meta( $subscription_id, 'sumo_get_next_payment_date', true );
				if ( $next_meta && '--' !== $next_meta && 'N/A' !== $next_meta ) {
					$start_date = gmdate( 'Y-m-d', strtotime( $next_meta ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				}
				$end_meta = get_post_meta( $subscription_id, 'sumo_get_saved_due_date', true );
				if ( $end_meta && '--' !== $end_meta ) {
					$end_date = gmdate( 'Y-m-d', strtotime( $end_meta ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				}
				if ( null === $recurring_amount ) {
					$sumo_amount_meta = get_post_meta( $subscription_id, 'sumo_get_recurring_amount', true );
					if ( '' !== $sumo_amount_meta && null !== $sumo_amount_meta ) {
						$recurring_amount = (float) $sumo_amount_meta;
					}
				}
			} elseif ( function_exists( 'ywsbs_get_subscription' ) ) {
				$sub = ywsbs_get_subscription( $subscription_id );
				if ( $sub && is_object( $sub ) ) {
					$interval  = (int) $sub->get_price_is_per();
					$period    = $this->normalize_period( $sub->get_price_time_option() );
					$frequency = $this->map_subscription_frequency( $interval, $period );

					$start_ts = (int) $sub->get_start_date();
					if ( $start_ts ) {
						$start_date = gmdate( 'Y-m-d', $start_ts ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
					}
					$next_ts = (int) $sub->get_payment_due_date();
					if ( $next_ts ) {
						$start_date = gmdate( 'Y-m-d', $next_ts ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
					}
					$end_ts = (int) $sub->get_expired_date();
					if ( $end_ts ) {
						$end_date = gmdate( 'Y-m-d', $end_ts ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
					}

					if ( method_exists( $sub, 'get_recurring_amount' ) ) {
						$recurring_amount = (float) $sub->get_recurring_amount();
					} elseif ( method_exists( $sub, 'get_price_to_pay' ) ) {
						$recurring_amount = (float) $sub->get_price_to_pay();
					} elseif ( isset( $sub->price_is_per_paid ) ) {
						$recurring_amount = (float) $sub->price_is_per_paid;
					}
				}
				if ( null === $recurring_amount ) {
					$yith_amount_meta = get_post_meta( $subscription_id, 'price_is_per_paid', true );
					if ( '' !== $yith_amount_meta && null !== $yith_amount_meta ) {
						$recurring_amount = (float) $yith_amount_meta;
					}
				}
			} elseif ( function_exists( 'wps_sfw_get_meta_data' ) || function_exists( 'wps_wsp_get_meta_data' ) ) {
				// Subscriptions for WooCommerce (WP Swings, lite/pro).
				$get_meta = function_exists( 'wps_sfw_get_meta_data' ) ? 'wps_sfw_get_meta_data' : 'wps_wsp_get_meta_data';

				$interval_number = absint( call_user_func( $get_meta, $subscription_id, 'wps_sfw_subscription_number', true ) );
				$interval_type   = call_user_func( $get_meta, $subscription_id, 'wps_sfw_subscription_interval', true );
				if ( $interval_number && $interval_type ) {
					$frequency = $this->map_subscription_frequency( $interval_number, $this->normalize_period( $interval_type ) );
				}

				$start_meta = call_user_func( $get_meta, $subscription_id, 'wps_schedule_start', true );
				if ( $start_meta ) {
					$start_date = gmdate( 'Y-m-d', strtotime( $start_meta ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				}

				$next_meta = call_user_func( $get_meta, $subscription_id, 'wps_next_payment_date', true );
				if ( $next_meta ) {
					$start_date = gmdate( 'Y-m-d', strtotime( $next_meta ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				}

				$end_meta = call_user_func( $get_meta, $subscription_id, 'wps_susbcription_end', true );
				if ( $end_meta ) {
					$end_date = gmdate( 'Y-m-d', strtotime( $end_meta ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				}

				$wps_total_keys = array( 'wps_recurring_total', 'wps_sfw_subscription_total', 'wps_subscription_price' );
				foreach ( $wps_total_keys as $wps_key ) {
					$wps_amount = call_user_func( $get_meta, $subscription_id, $wps_key, true );
					if ( '' !== $wps_amount && null !== $wps_amount ) {
						$recurring_amount = (float) $wps_amount;
						break;
					}
				}
			} elseif ( function_exists( 'aswc_get_meta_data' ) ) {
				// Advanced Subscriptions for WooCommerce (ASWC).
				$aswc_interval_number = absint( aswc_get_meta_data( $subscription_id, 'aswc_subscription_number', true ) );
				$aswc_interval_type   = (string) aswc_get_meta_data( $subscription_id, 'aswc_subscription_interval', true );
				if ( $aswc_interval_number && $aswc_interval_type ) {
					$frequency = $this->map_subscription_frequency( $aswc_interval_number, $this->normalize_period( $aswc_interval_type ) );
				}

				$aswc_next = (int) aswc_get_meta_data( $subscription_id, 'aswc_next_payment_date', true );
				if ( $aswc_next ) {
					$start_date = gmdate( 'Y-m-d', $aswc_next ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				}

				$aswc_end = (int) aswc_get_meta_data( $subscription_id, 'aswc_subscription_end', true );
				if ( $aswc_end ) {
					$end_date = gmdate( 'Y-m-d', $aswc_end ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
				}

				$aswc_amount = aswc_get_meta_data( $subscription_id, 'aswc_recurring_total', true );
				if ( '' !== $aswc_amount && null !== $aswc_amount ) {
					$recurring_amount = (float) $aswc_amount;
				}
			}

			if ( null === $recurring_amount ) {
				$this->log( 'Could not determine recurring amount for subscription ' . $subscription_id . '; will fall back to order total when creating periodic mandate.' );
			}

			return array(
				'subscription_id'  => $subscription_id,
				'frequency'        => $frequency,
				'start_date'       => $start_date,
				'end_date'         => $end_date,
				'recurring_amount' => $recurring_amount,
			);
		}

		/**
		 * Normalize period strings to day/week/month/year.
		 *
		 * @param string $period Period raw.
		 * @return string
		 */
		protected function normalize_period( $period ) {
			$period = strtolower( (string) $period );
			$map    = array(
				'd'      => 'day',
				'day'    => 'day',
				'days'   => 'day',
				'w'      => 'week',
				'week'   => 'week',
				'weeks'  => 'week',
				'm'      => 'month',
				'month'  => 'month',
				'months' => 'month',
				'y'      => 'year',
				'year'   => 'year',
				'years'  => 'year',
			);
			return isset( $map[ $period ] ) ? $map[ $period ] : 'month';
		}

		/**
		 * Create periodic mandate after single payment success.
		 *
		 * @param WC_Order $order Order.
		 */
		protected function maybe_create_periodic_mandate( $order ) {
			$context  = $order->get_meta( '_inespay_subscription_context' );
			$periodic = $order->get_meta( '_inespay_periodic_payin_id' );

			if ( empty( $context ) || $periodic ) {
				$this->log( 'Skipping periodic creation. Context empty or already exists. Context: ' . print_r( $context, true ) . ' | periodicPayinId: ' . $periodic ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				return;
			}

			$recurring_amount = ( isset( $context['recurring_amount'] ) && null !== $context['recurring_amount'] && '' !== $context['recurring_amount'] )
				? (float) $context['recurring_amount']
				: (float) $order->get_total();

			$payload = array(
				'amount'                    => WCRed()->redsys_amount_format( $recurring_amount ),
				'currency'                  => 'EUR',
				'description'               => $this->get_payment_description( $order ),
				'reference'                 => (string) WCRed()->prepare_order_number( $order->get_id() ),
				'successLinkRedirect'       => $order->get_checkout_order_received_url(),
				'successLinkRedirectMethod' => 'POST',
				'abortLinkRedirect'         => wc_get_checkout_url(),
				'abortLinkRedirectMethod'   => 'POST',
				'notifUrl'                  => $this->notify_url,
				'notifUrlContentType'       => 'json',
				'frequency'                 => $context['frequency'],
				'startDate'                 => $context['start_date'],
			);

			if ( ! empty( $context['end_date'] ) ) {
				$payload['endDate'] = $context['end_date'];
			}

			if ( ! empty( $this->creditor_account ) ) {
				$payload['creditorAccount'] = $this->creditor_account;
			}

			$this->log( 'Creating periodic mandate after single payment. Payload: ' . print_r( $payload, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			$response = wp_remote_post(
				$this->get_api_url( 'v22/payins/periodic/init' ),
				array(
					'headers' => array(
						'Content-Type'  => 'application/json',
						'X-Api-Key'     => $this->api_key,
						'Authorization' => $this->api_token,
					),
					'body'    => wp_json_encode( $payload ),
					'timeout' => 30,
				)
			);

			if ( is_wp_error( $response ) ) {
				$this->log( 'Error creating periodic mandate: ' . $response->get_error_message() );
				$this->update_subscriptions_status( $order, 'on-hold', __( 'Inespay: periodic mandate could not be created. Subscription left on hold.', 'woocommerce-redsys' ) );
				$this->notify_admin_periodic_failure( $order, $response->get_error_message() );
				return;
			}

			$code = wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			$this->log( 'Periodic mandate response (' . $code . '): ' . print_r( $body, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			if ( 200 === $code && ! empty( $body['periodicPayinId'] ) ) {
				$order->update_meta_data( '_inespay_periodic_payin_id', sanitize_text_field( $body['periodicPayinId'] ) );
				if ( ! empty( $body['periodicPayinLink'] ) ) {
					$order->update_meta_data( '_inespay_periodic_payin_link', esc_url_raw( $body['periodicPayinLink'] ) );
				}
				$order->save();
				$order->add_order_note(
					sprintf(
					/* translators: 1: Periodic Payin ID, 2: Recurring amount sent to Inespay. */
						__( 'Inespay periodic mandate created. ID: %1$s. Recurring amount: %2$s', 'woocommerce-redsys' ),
						esc_html( $body['periodicPayinId'] ),
						esc_html( wc_price( $recurring_amount, array( 'currency' => $order->get_currency() ) ) )
					)
				);
				// Esperamos a la autorización del cliente (callback del mandato) antes de activar.
				$this->update_subscriptions_status( $order, 'on-hold', __( 'Inespay: periodic mandate created. Waiting for customer authorization.', 'woocommerce-redsys' ) );
			} else {
				$this->log( 'Periodic mandate creation failed or missing data. Response: ' . print_r( $body, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				$this->update_subscriptions_status( $order, 'on-hold', __( 'Inespay: periodic mandate not created. Subscription left on hold.', 'woocommerce-redsys' ) );
				$this->notify_admin_periodic_failure( $order, print_r( $body, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
		}

		/**
		 * Build transfer subject used for the bank transfer concept.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		protected function build_transfer_subject( $order ) {
			$prepared_number = WCRed()->prepare_order_number( $order->get_id() );
			$customer_name   = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

			if ( empty( $customer_name ) ) {
				$customer_name = $order->get_formatted_billing_full_name();
			}

			if ( empty( $customer_name ) ) {
				return sprintf(
					/* translators: %s: Order number. */
					__( 'Subscription %s', 'woocommerce-redsys' ),
					$prepared_number
				);
			}

			return sprintf(
				/* translators: 1: Order number. 2: Customer name. */
				__( 'Subscription %1$s %2$s', 'woocommerce-redsys' ),
				$prepared_number,
				$customer_name
			);
		}

		/**
		 * Store transfer subject on order and related subscriptions.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $subject Subject string.
		 */
		protected function store_transfer_subject( $order, $subject ) {
			if ( empty( $subject ) ) {
				return;
			}

			$order->update_meta_data( '_inespay_transfer_subject', $subject );

			$subs = $this->get_related_subscriptions( $order );

			if ( empty( $subs ) ) {
				return;
			}

			foreach ( $subs as $sub_id => $type ) {
				switch ( $type ) {
					case 'wcs':
						if ( function_exists( 'wcs_get_subscription' ) ) {
							$sub = wcs_get_subscription( $sub_id );
							if ( $sub ) {
								$sub->update_meta_data( '_inespay_transfer_subject', $subject );
								$sub->save();
								break;
							}
						}
						// phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.Found
					case 'yith':
					case 'sumo':
					case 'wps':
					default:
						update_post_meta( $sub_id, '_inespay_transfer_subject', $subject );
						break;
				}
			}
		}

		/**
		 * Return handler after initial single payment: waits for periodic link and redirects.
		 */
		public function handle_return_redirect() {
			$order_id  = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_key = isset( $_GET['order_key'] ) ? sanitize_text_field( wp_unslash( $_GET['order_key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( ! $order_id || ! $order_key ) {
				wp_die( esc_html__( 'Invalid return data.', 'woocommerce-redsys' ) );
			}

			$order = wc_get_order( $order_id );
			if ( ! $order || $order->get_order_key() !== $order_key ) {
				wp_die( esc_html__( 'Invalid order.', 'woocommerce-redsys' ) );
			}

			$context       = $order->get_meta( '_inespay_subscription_context' );
			$periodic_link = $order->get_meta( '_inespay_periodic_payin_link' );
			$periodic_id   = $order->get_meta( '_inespay_periodic_payin_id' );

			$this->log(
				'Return handler data -> order: ' . $order_id .
				' context: ' . print_r( $context, true ) . // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				' periodic_id: ' . $periodic_id .
				' periodic_link: ' . $periodic_link
			);

			// Petición de sondeo ajax: devolvemos estado.
			if ( isset( $_GET['check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( $periodic_link ) {
					wp_send_json_success(
						array(
							'link' => $periodic_link,
						)
					);
				} else {
					wp_send_json_success(
						array(
							'pending' => true,
						)
					);
				}
			}

			// Si no es suscripción, o ya no hay que crear mandato, ir a thankyou.
			if ( empty( $context ) ) {
				$this->log( 'Return handler: no context, redirecting to thankyou.' );
				wp_safe_redirect( $order->get_checkout_order_received_url() );
				exit;
			}

			$refresh_url = esc_url(
				add_query_arg(
					array(
						'wc-api'    => 'wc_gateway_' . $this->id . '_return',
						'order_id'  => $order_id,
						'order_key' => $order_key,
						'_t'        => time(),
					),
					home_url( '/' )
				)
			);

			// Render the intermediate screen even when the periodic link is already known,
			// so the customer has time to read what is about to happen before being sent
			// back to Inespay to authorize the recurring mandate.
			$display_delay_seconds = 6;
			$meta_refresh_url      = $periodic_link ? esc_url_raw( $periodic_link ) : $refresh_url;
			$continue_button_url   = $periodic_link ? esc_url_raw( $periodic_link ) : $refresh_url;

			if ( $periodic_link ) {
				$this->log( 'Return handler: periodic link found; showing intermediate screen for ' . $display_delay_seconds . 's before redirecting to ' . $periodic_link );
			}

			nocache_headers();
			?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta http-equiv="refresh" content="<?php echo absint( $display_delay_seconds ); ?>;url=<?php echo esc_attr( $meta_refresh_url ); ?>">
			<style>
				:root {
					--bg-start: #0f172a;
					--bg-end: #111827;
					--card-bg: #0b1020;
					--text-primary: #e5e7eb;
					--text-muted: #94a3b8;
					--accent: #22d3ee;
				}
				* { box-sizing: border-box; }
				body {
					font-family: "Inter", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
					margin: 0;
					min-height: 100vh;
					display: flex;
					align-items: center;
					justify-content: center;
					background: radial-gradient(circle at 20% 20%, rgba(34, 211, 238, 0.08), transparent 25%), radial-gradient(circle at 80% 10%, rgba(167, 139, 250, 0.09), transparent 30%), linear-gradient(135deg, var(--bg-start), var(--bg-end));
					color: var(--text-primary);
				}
				.msg {
					background: var(--card-bg);
					border: 1px solid rgba(255, 255, 255, 0.06);
					border-radius: 18px;
					padding: 28px 28px 32px;
					width: min(720px, 90vw);
					box-shadow: 0 15px 50px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.03);
				}
				h2 {
					margin: 0 0 8px;
					font-size: 24px;
					letter-spacing: -0.02em;
				}
				p {
					margin: 0 0 12px;
					color: var(--text-muted);
					font-size: 15px;
					line-height: 1.7;
				}
				.status {
					display: inline-flex;
					align-items: center;
					gap: 10px;
					padding: 12px 14px;
					border-radius: 12px;
					background: rgba(34, 211, 238, 0.08);
					color: var(--text-primary);
					font-weight: 600;
					margin: 10px 0 16px;
				}
				.loader {
					width: 18px;
					height: 18px;
					border: 2px solid rgba(255, 255, 255, 0.2);
					border-top-color: var(--accent);
					border-radius: 50%;
					animation: spin 1s linear infinite;
				}
				.actions {
					margin-top: 12px;
				}
				a.button {
					display: inline-flex;
					align-items: center;
					justify-content: center;
					padding: 10px 14px;
					border-radius: 10px;
					background: var(--accent);
					color: #0b1020;
					font-weight: 700;
					text-decoration: none;
					transition: transform 0.15s ease, box-shadow 0.2s ease;
					box-shadow: 0 8px 20px rgba(34, 211, 238, 0.25);
				}
				a.button:hover { transform: translateY(-1px); box-shadow: 0 10px 24px rgba(34, 211, 238, 0.35); }
				@keyframes spin { to { transform: rotate(360deg); } }
			</style>
			<script>
			<?php if ( $periodic_link ) : ?>
			// Periodic link already known: keep the screen visible briefly before redirecting.
			setTimeout(function(){
				window.location.href = <?php echo wp_json_encode( esc_url_raw( $periodic_link ) ); ?>;
			}, <?php echo absint( $display_delay_seconds ) * 1000 - 500; ?>);
			<?php else : ?>
			(function poll(){
				fetch('<?php echo esc_url_raw( add_query_arg( 'check', '1', $refresh_url ) ); ?>', { credentials: 'same-origin' })
					.then(res => res.json())
					.then(data => {
						if (data && data.success && data.data && data.data.link) {
							setTimeout(function(){ window.location.href = data.data.link; }, <?php echo absint( $display_delay_seconds ) * 1000 - 500; ?>);
						} else {
							setTimeout(poll, <?php echo absint( $this->get_option( 'redirect_delay', 6 ) ) * 1000; ?>);
						}
					})
					.catch(() => setTimeout(poll, <?php echo absint( $this->get_option( 'redirect_delay', 6 ) ) * 1000; ?>));
			})();
			<?php endif; ?>
			</script>
		</head>
		<body>
			<div class="msg">
				<h2><?php esc_html_e( 'We are preparing your subscription', 'woocommerce-redsys' ); ?></h2>
				<p><?php esc_html_e( 'Your initial payment is done. We are generating the recurring transfer with your bank. Please wait, we will redirect you to confirm it.', 'woocommerce-redsys' ); ?></p>
				<div class="status"><span class="loader"></span><span><?php esc_html_e( 'Creating the mandate…', 'woocommerce-redsys' ); ?></span></div>
				<p><?php esc_html_e( 'This usually takes just a moment. If nothing happens, you can continue manually.', 'woocommerce-redsys' ); ?></p>
				<div class="actions">
					<a class="button" href="<?php echo esc_url( $continue_button_url ); ?>"><?php esc_html_e( 'Continue now', 'woocommerce-redsys' ); ?></a>
				</div>
			</div>
		</body>
		</html>
			<?php
			exit;
		}

		/**
		 * Map subscription interval/period to Inespay frequency enum.
		 *
		 * @param int    $interval Interval.
		 * @param string $period   Period (day|week|month|year).
		 * @return string
		 */
		protected function map_subscription_frequency( $interval, $period ) {
			$interval = max( 1, absint( $interval ) );
			switch ( $period ) {
				case 'day':
					return 'Daily';
				case 'week':
					return ( 2 === $interval ) ? 'EveryTwoWeeks' : 'Weekly';
				case 'month':
					if ( 1 === $interval ) {
						return 'Monthly';
					}
					if ( 2 === $interval ) {
						return 'EveryTwoMonths';
					}
					if ( 3 === $interval ) {
						return 'Quarterly';
					}
					if ( 6 === $interval ) {
						return 'SemiAnnual';
					}
					return 'Monthly';
				case 'year':
				default:
					return 'Annual';
			}
		}

		/**
		 * Admin options panel.
		 */
		public function admin_options() {
			$back_url = admin_url( 'admin.php?page=wc-settings&tab=checkout' );
			?>
			<h3>
				<a href="<?php echo esc_url( $back_url ); ?>" style="text-decoration: none; color: inherit; margin-right: 6px;">&lt;</a>
				<?php esc_html_e( 'Inespay Bank Transfer (by José Conti)', 'woocommerce-redsys' ); ?>
			</h3>
			<p><?php esc_html_e( 'Inespay redirects customers to authorize an instant bank transfer.', 'woocommerce-redsys' ); ?></p>
			<?php
			WCRed()->return_help_notice();
			?>
			<table class="form-table">
				<?php $this->generate_settings_html(); ?>
			</table>
			<?php
		}

		/**
		 * Initialise settings form fields.
		 */
		public function init_form_fields() {
			$options    = array();
			$selections = (array) WCRed()->get_redsys_option( 'testforuserid', $this->id );
			if ( ! empty( $selections ) ) {
				foreach ( $selections as $user_id ) {
					if ( ! empty( $user_id ) ) {
						$user_data = get_userdata( $user_id );
						if ( $user_data && ! empty( $user_data->user_email ) ) {
							$options[ esc_html( $user_id ) ] = esc_html( $user_data->user_email );
						}
					}
				}
			}

				$options_show    = array();
				$selections_show = (array) WCRed()->get_redsys_option( 'testshowgateway', $this->id );
			if ( ! empty( $selections_show ) ) {
				foreach ( $selections_show as $user_id ) {
					$user_data = get_userdata( $user_id );
					if ( $user_data && ! empty( $user_data->user_email ) ) {
						$options_show[ esc_html( $user_id ) ] = esc_html( $user_data->user_email );
					}
				}
			}

			$this->form_fields = array(
				'enabled'          => array(
					'title'   => __( 'Enable/Disable', 'woocommerce-redsys' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable Inespay Bank Transfer', 'woocommerce-redsys' ),
					'default' => 'no',
				),
				'title'            => array(
					'title'       => __( 'Title', 'woocommerce-redsys' ),
					'type'        => 'text',
					'description' => __( 'Title shown at checkout.', 'woocommerce-redsys' ),
					'default'     => __( 'Inespay Bank Transfer', 'woocommerce-redsys' ),
					'desc_tip'    => true,
				),
				'description'      => array(
					'title'       => __( 'Description', 'woocommerce-redsys' ),
					'type'        => 'textarea',
					'description' => __( 'Description shown at checkout.', 'woocommerce-redsys' ),
					'default'     => __( 'Pay securely via your online banking with Inespay.', 'woocommerce-redsys' ),
				),
				'logo'                 => array(
					'title'       => __( 'Gateway logo at checkout', 'woocommerce-redsys' ),
					'type'        => 'text',
					'description' => __( 'Add link to image logo for Gateway at checkout.', 'woocommerce-redsys' ),
				),
				'product_availability' => array(
					'title'       => __( 'Product Availability', 'woocommerce-redsys' ),
					'type'        => 'select',
					'description' => __( 'Control which products can be paid with this payment method.', 'woocommerce-redsys' ),
					'default'     => 'always',
					'options'     => array(
						'always'        => __( 'Always', 'woocommerce-redsys' ),
						'all_except'    => __( 'All except selected products', 'woocommerce-redsys' ),
						'only_selected' => __( 'Only selected products', 'woocommerce-redsys' ),
					),
					'desc_tip'    => true,
				),
				'api_key'              => array(
					'title'       => __( 'API Key', 'woocommerce-redsys' ),
					'type'        => 'text',
					'description' => __( 'API Key from your Inespay project.', 'woocommerce-redsys' ),
					'desc_tip'    => true,
				),
				'api_token'        => array(
					'title'       => __( 'API Token', 'woocommerce-redsys' ),
					'type'        => 'password',
					'description' => __( 'API Token (Bearer) from your Inespay project.', 'woocommerce-redsys' ),
					'desc_tip'    => true,
				),
				'creditor_account' => array(
					'title'       => __( 'Creditor IBAN (optional)', 'woocommerce-redsys' ),
					'type'        => 'text',
					'description' => __( 'Set a specific creditor IBAN if you manage multiple accounts in Inespay.', 'woocommerce-redsys' ),
				),
				'expiration'       => array(
					'title'             => __( 'Link expiration (minutes)', 'woocommerce-redsys' ),
					'type'              => 'number',
					'description'       => __( 'Optional timeout for the payment link. Leave empty for default.', 'woocommerce-redsys' ),
					'custom_attributes' => array(
						'min' => 1,
					),
				),
				'redirect_delay'   => array(
					'title'             => __( 'Delay before redirecting to the subscription mandate (seconds)', 'woocommerce-redsys' ),
					'type'              => 'number',
					'description'       => __( 'Seconds to wait on the intermediate screen before redirecting to Inespay to authorize the recurring transfer. Default: 6 seconds.', 'woocommerce-redsys' ),
					'default'           => 6,
					'custom_attributes' => array(
						'min' => 2,
						'max' => 20,
					),
				),
				'test_details'     => array(
					'title'       => __( 'Test & Debug', 'woocommerce-redsys' ),
					'type'        => 'title',
					'description' => __( 'When you need to perform tests and debug, you can configure everything here. Read what each option is for to configure everything as you need.', 'woocommerce-redsys' ),
				),
				'testmode'         => array(
					'title'       => __( 'Running in test mode', 'woocommerce-redsys' ),
					'type'        => 'checkbox',
					'label'       => __( 'Running in test mode', 'woocommerce-redsys' ),
					'default'     => 'no',
					'description' => __( 'Select this option for the initial testing required by your bank, deselect this option once you pass the required test phase and your production environment is active.', 'woocommerce-redsys' ),
				),
				'testshowgateway'  => array(
					'title'       => __( 'Show to this users', 'woocommerce-redsys' ),
					'type'        => 'multiselect',
					'label'       => __( 'Show the gateway in the chcekout when it is in test mode', 'woocommerce-redsys' ),
					'class'       => 'js-woo-show-gateway-test-settings',
					'id'          => 'woocommerce_inespayredsys_showtestforuserid',
					'options'     => $options_show,
					'default'     => '',
					'description' => __( 'Select users that will see the gateway when it is in test mode. If no users are selected, will be shown to all users', 'woocommerce-redsys' ),
				),
				'testforuser'      => array(
					'title'       => __( 'Running in test mode for a user', 'woocommerce-redsys' ),
					'type'        => 'checkbox',
					'label'       => __( 'Running in test mode for a user', 'woocommerce-redsys' ),
					'default'     => 'no',
					'description' => __( 'The user selected below will use the terminal in test mode. Other users will continue to use live mode unless you have the "Running in test mode" option checked.', 'woocommerce-redsys' ),
				),
				'testforuserid'    => array(
					'title'       => __( 'Users', 'woocommerce-redsys' ),
					'type'        => 'multiselect',
					'label'       => __( 'Users running in test mode', 'woocommerce-redsys' ),
					'class'       => 'js-woo-allowed-users-settings',
					'id'          => 'woocommerce_inespayredsys_testforuserid',
					'options'     => $options,
					'default'     => '',
					'description' => __( 'Select users running in test mode', 'woocommerce-redsys' ),
				),
				'debug'            => array(
					'title'       => __( 'Debug Log', 'woocommerce-redsys' ),
					'type'        => 'checkbox',
					'label'       => __( 'Enable logging', 'woocommerce-redsys' ),
					'default'     => 'yes',
					/* translators: %s: Log file path. */
					'description' => __( 'Log Inespay events, such as notifications requests, inside <code>WooCommerce > Status > Logs</code> (search for logs named "inespayredsys").', 'woocommerce-redsys' ),
				),
			);
		}

		/**
		 * Limit gateway visibility when in test mode.
		 *
		 * @param array $gateways Gateways.
		 * @return array
		 */
		public function maybe_limit_gateway_visibility( $gateways ) {
			if ( 'yes' !== $this->testmode ) {
				return $gateways;
			}

			if ( empty( $this->testshowgateway ) || ! is_array( $this->testshowgateway ) ) {
				return $gateways;
			}

			$current_user = get_current_user_id();
			if ( $current_user && in_array( $current_user, $this->testshowgateway, true ) ) {
				return $gateways;
			}

			unset( $gateways[ $this->id ] );
			return $gateways;
		}

		/**
		 * Add gateway to SUMO Subscriptions available gateways.
		 *
		 * @param array $subscription_gateways Gateways list.
		 * @return array
		 */
		public static function add_subscription_supports( $subscription_gateways ) {
			$subscription_gateways[] = 'inespayredsys';
			return $subscription_gateways;
		}

		/**
		 * Handle scheduled subscription payments (WCS) placeholder.
		 *
		 * @param float    $amount_to_charge Amount.
		 * @param WC_Order $renewal_order    Renewal order.
		 */
		public function doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( ! $renewal_order instanceof WC_Order ) {
				return;
			}

			// Set renewal order to "Pending Redsys Bank Transfer" and notify admin to verify the transfer.
			try {
				$renewal_order->update_status(
					'inespay-pbankt',
					__( 'Inespay renewal pending bank transfer confirmation.', 'woocommerce-redsys' )
				);
			} catch ( Exception $e ) {
				$renewal_order->add_order_note(
					sprintf(
						/* translators: %s: error message. */
						__( 'Could not place renewal on hold: %s', 'woocommerce-redsys' ),
						$e->getMessage()
					)
				);
			}

			$transfer_subject = $this->get_transfer_subject_from_order( $renewal_order );
			$emails           = WC()->mailer()->get_emails();

			if ( isset( $emails['Redsys_Inespay_Review_Email'] ) ) {
				$emails['Redsys_Inespay_Review_Email']->trigger( $renewal_order->get_id(), $transfer_subject );
			}

			// Pause all linked subscriptions (WCS, YITH, SUMO, WPS) until manual confirmation.
			$this->update_subscriptions_status(
				$renewal_order,
				'on-hold',
				__( 'Inespay: subscription on hold pending bank transfer verification.', 'woocommerce-redsys' )
			);
		}

		/**
		 * Process ASWC (Advanced Subscriptions for WooCommerce) renewal payment.
		 *
		 * Inespay requires manual bank transfer confirmation, so this method:
		 * 1. Sets the order to "pending bank transfer" status
		 * 2. Sends email to admin for manual review
		 * 3. Pauses the subscription until payment is confirmed
		 *
		 * @param bool     $status          Current status.
		 * @param int      $order_id        Order ID.
		 * @param float    $amount          Amount to charge.
		 * @param int      $subscription_id Subscription ID.
		 * @param WC_Order $order           Order object.
		 *
		 * @return bool True because the renewal process was initiated (requires manual bank verification).
		 */
		public function aswc_process_renewal_payment( $status, $order_id, $amount, $subscription_id, $order ) {

			if ( ! ( $order instanceof WC_Order ) ) {
				$order = wc_get_order( $order_id );
			}

			if ( ! $order ) {
				return false;
			}

			$this->log( 'ASWC renewal payment initiated for order ' . $order_id . ', subscription ' . $subscription_id );

			// Use the same flow as other subscription plugins - set to pending bank transfer.
			$this->doing_scheduled_subscription_payment( $amount, $order );

			// Return true because the process was initiated successfully.
			// The actual payment requires manual bank verification.
			return true;
		}

		/**
		 * Add Redsys payment meta to WBTE subscription admin display.
		 *
		 * @param array  $payment_meta Current payment meta.
		 * @param object $subscription WBTE Subscription object.
		 * @return array
		 */
		public function wbte_add_subscription_payment_meta( $payment_meta, $subscription ) {

			if ( $this->id !== $subscription->get_payment_method() ) {
				return $payment_meta;
			}

			$payment_meta[ $this->id ] = array(
				'post_meta' => array(
					'_payment_order_number_redsys' => array(
						'value' => $subscription->get_meta( '_payment_order_number_redsys', true ),
						'label' => __( 'Redsys Order Number', 'woocommerce-redsys' ),
					),
					'_payment_terminal_redsys'     => array(
						'value' => $subscription->get_meta( '_payment_terminal_redsys', true ),
						'label' => __( 'Redsys Terminal', 'woocommerce-redsys' ),
					),
					'_authorisation_code_redsys'   => array(
						'value' => $subscription->get_meta( '_authorisation_code_redsys', true ),
						'label' => __( 'Redsys Authorisation Code', 'woocommerce-redsys' ),
					),
				),
			);

			return $payment_meta;
		}

		/**
		 * Log WBTE subscription status changes for Inespay gateway.
		 *
		 * @param object $subscription WBTE Subscription object.
		 */
		public function wbte_log_subscription_status_change( $subscription ) {

			if ( 'yes' === $this->debug ) {
				WCRed()->log( 'inespayredsys', 'WBTE Subscription #' . $subscription->get_id() . ' status changed to: ' . $subscription->get_status() );
			}
		}

		/**
		 * Renew YITH Subscription.
		 *
		 * Handles the ywsbs_pay_renew_order_with_{gateway_id} action from YITH WooCommerce Subscription.
		 * Inespay requires manual bank transfer confirmation, so this method:
		 * 1. Sets the order to "pending bank transfer" status
		 * 2. Sends email to admin for manual review
		 * 3. Pauses the YITH subscription until payment is confirmed
		 *
		 * @param WC_Order $renewal_order   Renewal order.
		 * @param bool     $is_manual_renew Whether this is a manual renewal.
		 * @return bool
		 */
		public function renew_yith_subscription( $renewal_order = null, $is_manual_renew = null ) {
			if ( ! ( $renewal_order instanceof WC_Order ) ) {
				$renewal_order = wc_get_order( $renewal_order );
			}

			if ( ! $renewal_order ) {
				return false;
			}

			$amount_to_charge = $renewal_order->get_total();

			// This sets the order to pending bank transfer and sends email to admin.
			$this->doing_scheduled_subscription_payment( $amount_to_charge, $renewal_order );

			// Put YITH subscriptions on hold until bank transfer is confirmed.
			$subscriptions = $renewal_order->get_meta( 'subscriptions' );
			if ( ! empty( $subscriptions ) && function_exists( 'ywsbs_get_subscription' ) ) {
				// subscriptions can be an array of IDs.
				$subscription_ids = is_array( $subscriptions ) ? $subscriptions : array( $subscriptions );
				foreach ( $subscription_ids as $subscription_id ) {
					$subscription = ywsbs_get_subscription( $subscription_id );
					if ( $subscription ) {
						$subscription->update_status( 'on-hold' );
					}
				}
				$renewal_order->add_order_note(
					__( 'YITH Subscription(s) on hold pending bank transfer confirmation.', 'woocommerce-redsys' )
				);
			}

			// Return true because the order is now waiting for manual payment confirmation, not failed.
			return true;
		}

		/**
		 * Handle Subscriptions for WooCommerce (WP Swings) renewal orders placeholder.
		 *
		 * @param WC_Order $renewal_order   Renewal order.
		 * @param int      $subscription_id Subscription ID.
		 * @param string   $payment_method  Payment method slug.
		 */
		public function wps_sfw_process_subscription_payment( $renewal_order, $subscription_id, $payment_method ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			// Placeholder for future WP Swings renewal handling.
		}

		/**
		 * Ensure gateway appears in WP Swings supported gateways list.
		 *
		 * @param array  $supported_payment_method Supported gateways.
		 * @param string $payment_method           Current gateway slug.
		 * @return array
		 */
		public function wps_sfw_supported_payment_gateway( $supported_payment_method, $payment_method ) {
			if ( $this->id === $payment_method && ! in_array( $payment_method, $supported_payment_method, true ) ) {
				$supported_payment_method[] = $payment_method;
			}

			return $supported_payment_method;
		}

		/**
		 * Process payment.
		 *
		 * @param int $order_id Order ID.
		 * @return array|\WP_Error
		 */
		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $this->api_key || ! $this->api_token ) {
				wc_add_notice( __( 'Payment error: Inespay credentials are missing.', 'woocommerce-redsys' ), 'error' );
				return array(
					'result'   => 'failure',
					'redirect' => wc_get_checkout_url(),
				);
			}

			$subscription_context = $this->get_subscription_context( $order );
			$notify_url           = $this->notify_url;

			if ( $subscription_context ) {
				$return_args = array(
					'wc-api'    => 'wc_gateway_' . $this->id . '_return',
					'order_id'  => $order->get_id(),
					'order_key' => $order->get_order_key(),
				);
				$success_url = add_query_arg( $return_args, home_url( '/' ) );
				$abort_url   = $success_url;
			} else {
				$success_url = $order->get_checkout_order_received_url();
				$abort_url   = wc_get_checkout_url();
			}

			// Siempre iniciamos con pago único; la suscripción periódica se crea tras el callback.
			$payload = array(
				'amount'                    => WCRed()->redsys_amount_format( $order->get_total() ),
				'currency'                  => 'EUR',
				'description'               => $this->get_payment_description( $order ),
				// Reference required by Inespay to identify the payment.
				'reference'                 => (string) WCRed()->prepare_order_number( $order->get_id() ),
				'successLinkRedirect'       => $success_url,
				'successLinkRedirectMethod' => 'GET',
				'abortLinkRedirect'         => $abort_url,
				'abortLinkRedirectMethod'   => 'GET',
				'notifUrl'                  => $notify_url,
				// Inespay accepts "json" or "x-www-form-urlencoded".
				'notifUrlContentType'       => 'json',
			);

			if ( ! empty( $this->expiration ) ) {
				$payload['expiration'] = absint( $this->expiration );
			}

			if ( ! empty( $this->creditor_account ) ) {
				$payload['creditorAccount'] = $this->creditor_account;
			}

				$transfer_subject = '';

			if ( $subscription_context ) {
				$transfer_subject = $this->build_transfer_subject( $order );
			}

				// Guardamos contexto para crear el mandato periódico tras el callback.
			if ( $subscription_context ) {
				$order->update_meta_data( '_inespay_subscription_context', $subscription_context );
				if ( $transfer_subject ) {
					$this->store_transfer_subject( $order, $transfer_subject );
				}
				$order->save();
			}

			$this->log( 'process_payment payload (single): ' . print_r( $payload, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			$response = wp_remote_post(
				$this->get_api_url( 'v22/payins/single/init' ),
				array(
					'headers' => array(
						'Content-Type'  => 'application/json',
						'X-Api-Key'     => $this->api_key,
						// Inespay expects the raw token, no Bearer prefix.
						'Authorization' => $this->api_token,
					),
					'body'    => wp_json_encode( $payload ),
					'timeout' => 30,
				)
			);

			if ( is_wp_error( $response ) ) {
				$this->log( 'process_payment error: ' . $response->get_error_message() );
				wc_add_notice( __( 'Could not start payment with Inespay. Please try again or use another method.', 'woocommerce-redsys' ), 'error' );
				return array(
					'result'   => 'failure',
					'redirect' => wc_get_checkout_url(),
				);
			}

			$code = wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			$this->log( 'process_payment response (' . $code . '): ' . print_r( $body, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			if ( 200 !== $code || empty( $body['singlePayinLink'] ) || empty( $body['singlePayinId'] ) ) {
				wc_add_notice( __( 'Could not start payment with Inespay. Please try again or use another method.', 'woocommerce-redsys' ), 'error' );
				return array(
					'result'   => 'failure',
					'redirect' => wc_get_checkout_url(),
				);
			}

			$order->update_meta_data( '_inespay_single_payin_id', sanitize_text_field( $body['singlePayinId'] ) );
			$order->update_meta_data( '_inespay_status', 'initiated' );
			$order->update_meta_data( '_inespay_reference', sanitize_text_field( $payload['reference'] ) );
			if ( ! empty( $payload['creditorAccount'] ) ) {
				$order->update_meta_data( '_inespay_creditor_account', sanitize_text_field( $payload['creditorAccount'] ) );
			}
			if ( $subscription_context ) {
				$order->update_meta_data( '_inespay_subscription_context', $subscription_context );
			}
			$order->save();

			return array(
				'result'   => 'success',
				'redirect' => esc_url_raw( $body['singlePayinLink'] ),
			);
		}

		/**
		 * Handle callback from Inespay.
		 */
		public function handle_callback() {
				$remote_ip = '';
			if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
				$remote_ip = filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP );
				$remote_ip = $remote_ip ? $remote_ip : '';
			}
			if ( 'yes' === $this->debug ) {
				$this->log( 'Callback received from IP: ' . $remote_ip );
			}

			$raw_body = file_get_contents( 'php://input' );
			$this->log( 'Callback raw body: ' . $raw_body );
			$data = json_decode( $raw_body, true );

			// Handle form-encoded payloads.
			if ( empty( $data ) && ! empty( $raw_body ) ) {
				$parsed = array();
				parse_str( $raw_body, $parsed );
				if ( ! empty( $parsed ) && is_array( $parsed ) ) {
					$data = $parsed;
				}
			}

			if ( empty( $data ) && ! empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$data = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}

			// SECURITY: authenticate the notification before trusting it. Inespay signs every
			// notification with dataReturn (Base64-encoded JSON) and signatureDataReturn, where
			// signatureDataReturn = base64( hash_hmac( 'sha256', dataReturn, API_KEY, hex ) ). The
			// callback is rejected (fail closed) unless that signature is present and valid, so a
			// forged or unsigned request can never mark an order as paid. This covers both the
			// single-payin and the periodic-mandate notifications.
			$data_return = isset( $data['dataReturn'] ) ? sanitize_text_field( $data['dataReturn'] ) : '';
			$signature   = '';
			foreach ( array( 'signatureDataReturn', 'signature_data_return', 'signature' ) as $sig_field ) {
				if ( ! empty( $data[ $sig_field ] ) ) {
					$signature = sanitize_text_field( $data[ $sig_field ] );
					break;
				}
			}

			if ( empty( $data_return ) || empty( $signature ) || empty( $this->api_key ) ) {
				$this->log( 'Callback rejected: missing dataReturn/signatureDataReturn or API Key not configured.' );
				wp_die( 'KO', '', array( 'response' => 401 ) );
			}

			$expected_signature = base64_encode( hash_hmac( 'sha256', $data_return, $this->api_key, false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

			if ( ! hash_equals( $expected_signature, $signature ) ) {
				$this->log( 'Callback rejected: invalid signature.' );
				wp_die( 'KO', '', array( 'response' => 401 ) );
			}

			// Signature verified: decode the authenticated payload and rely ONLY on these values.
			$decoded_json = base64_decode( $data_return ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$this->log( 'Decoded dataReturn JSON: ' . $decoded_json );
			$decoded_arr = json_decode( $decoded_json, true );
			if ( ! is_array( $decoded_arr ) ) {
				$this->log( 'Callback rejected: dataReturn did not decode to a valid payload.' );
				wp_die( 'KO', '', array( 'response' => 401 ) );
			}
			$data = array_merge( $data, $decoded_arr );

			$this->log( 'Callback payload: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			if ( empty( $data['singlePayinId'] ) && empty( $data['periodicPayinId'] ) ) {
				$this->log( 'Callback missing payin identifiers, returning OK to avoid retries.' );
				wp_die( 'OK', '', array( 'response' => 200 ) );
			}

			$order = null;
			if ( ! empty( $data['singlePayinId'] ) ) {
				$order = $this->get_order_by_payin_id( sanitize_text_field( $data['singlePayinId'] ) );
			}
			if ( ! $order && ! empty( $data['periodicPayinId'] ) ) {
				$orders = wc_get_orders(
					array(
						'limit'        => 1,
						'meta_key'     => '_inespay_periodic_payin_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'meta_value'   => sanitize_text_field( $data['periodicPayinId'] ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
						'meta_compare' => '=',
					)
				);
				if ( ! empty( $orders ) && is_a( $orders[0], 'WC_Order' ) ) {
					$order = $orders[0];
				}
			}

			if ( ! $order ) {
				$this->log( 'Order not found for callback. singlePayinId: ' . ( isset( $data['singlePayinId'] ) ? $data['singlePayinId'] : '' ) . ' periodicPayinId: ' . ( isset( $data['periodicPayinId'] ) ? $data['periodicPayinId'] : '' ) . '. Returning 200 to avoid retries.' );
				wp_die( 'OK', '', array( 'response' => 200 ) );
			}

			if ( ! empty( $data['codStatus'] ) && in_array( $data['codStatus'], array( 'OK', 'SETTLED' ), true ) && ! empty( $data['singlePayinId'] ) ) {

				// SECURITY: verify the signed amount matches the order total (defence in depth).
				$returned_amount = isset( $data['amount'] ) ? intval( $data['amount'] ) : null;
				$expected_amount = intval( WCRed()->redsys_amount_format( $order->get_total() ) );

				if ( null !== $returned_amount && $returned_amount !== $expected_amount ) {
					$order->update_status(
						'on-hold',
						sprintf(
							/* translators: 1: expected amount in cents, 2: received amount in cents. */
							__( 'Inespay validation error: order vs. notification amount mismatch (order: %1$s - received: %2$s). Payment NOT completed.', 'woocommerce-redsys' ),
							$expected_amount,
							$returned_amount
						)
					);
					$this->log( 'Callback amount mismatch. Expected: ' . $expected_amount . ' Received: ' . $returned_amount . '. Order set on-hold.' );
					wp_die( 'OK', '', array( 'response' => 200 ) );
				}

				// Inespay settles in EUR; refuse to complete an order in any other currency.
				if ( 'EUR' !== $order->get_currency() ) {
					$order->update_status(
						'on-hold',
						sprintf(
							/* translators: %s: order currency code. */
							__( 'Inespay validation error: unexpected order currency (%s). Inespay settles in EUR. Payment NOT completed.', 'woocommerce-redsys' ),
							esc_html( $order->get_currency() )
						)
					);
					$this->log( 'Callback currency mismatch: ' . $order->get_currency() . '. Order set on-hold.' );
					wp_die( 'OK', '', array( 'response' => 200 ) );
				}

				$order->payment_complete();
				$order->add_order_note(
					sprintf(
						/* translators: 1: Inespay ID, 2: Status */
						__( 'Inespay payment completed. ID: %1$s, Status: %2$s', 'woocommerce-redsys' ),
						esc_html( $data['singlePayinId'] ),
						esc_html( $data['codStatus'] )
					)
				);

				// Si hay suscripción, mantenla en espera hasta autorizar el mandato periódico.
				$context      = $order->get_meta( '_inespay_subscription_context' );
				$has_periodic = $order->get_meta( '_inespay_periodic_payin_id' );
				if ( ! empty( $context ) && ! $has_periodic ) {
					$this->update_subscriptions_status(
						$order,
						'on-hold',
						__( 'Inespay: initial payment confirmed. Awaiting authorization of the recurring mandate.', 'woocommerce-redsys' )
					);
				}
				do_action( 'inespay_post_payment_complete', $order->get_id() );
			} else {
				$order->add_order_note(
					sprintf(
						/* translators: %s: Inespay status code. */
						__( 'Inespay callback received with status: %1$s', 'woocommerce-redsys' ),
						isset( $data['codStatus'] ) ? esc_html( $data['codStatus'] ) : __( 'unknown', 'woocommerce-redsys' )
					)
				);
			}

			// Persist meta with transaction data (single or periodic).
			if ( isset( $data['singlePayinId'] ) ) {
				$order->update_meta_data( '_inespay_single_payin_id', sanitize_text_field( $data['singlePayinId'] ) );
			}
			if ( isset( $data['periodicPayinId'] ) ) {
				$order->update_meta_data( '_inespay_periodic_payin_id', sanitize_text_field( $data['periodicPayinId'] ) );
			}
			if ( isset( $data['codStatus'] ) ) {
				$order->update_meta_data( '_inespay_status', sanitize_text_field( $data['codStatus'] ) );
			}
			if ( isset( $data['debtorAccount'] ) ) {
				$order->update_meta_data( '_inespay_debtor_account', sanitize_text_field( $data['debtorAccount'] ) );
			}
			if ( isset( $data['debtorName'] ) ) {
				$order->update_meta_data( '_inespay_debtor_name', sanitize_text_field( $data['debtorName'] ) );
			}
			if ( isset( $data['reference'] ) ) {
				$order->update_meta_data( '_inespay_reference', sanitize_text_field( $data['reference'] ) );
			}
			if ( isset( $data['creditorAccount'] ) ) {
				$order->update_meta_data( '_inespay_creditor_account', sanitize_text_field( $data['creditorAccount'] ) );
			}
			$order->save();

			// Si es suscripción pendiente de mandato periódico, créalo ahora (callback del pago único).
			if ( ! empty( $data['singlePayinId'] ) && empty( $data['periodicPayinId'] ) ) {
				$this->maybe_create_periodic_mandate( $order );
			}

			// Si es callback del mandato periódico con OK, activar suscripciones.
			if ( ! empty( $data['periodicPayinId'] ) && ! empty( $data['codStatus'] ) && in_array( $data['codStatus'], array( 'OK', 'SETTLED' ), true ) ) {
				$this->update_subscriptions_status( $order, 'active', __( 'Inespay: recurring mandate authorized.', 'woocommerce-redsys' ) );
			}

			wp_die( 'OK', '', array( 'response' => 200 ) );
		}

		/**
		 * Process refund through Inespay.
		 *
		 * @param int    $order_id Order ID.
		 * @param float  $amount Amount.
		 * @param string $reason Reason.
		 * @return bool|WP_Error
		 */
		public function process_refund( $order_id, $amount = null, $reason = '' ) {
			$order    = wc_get_order( $order_id );
			$payin_id = $order ? $order->get_meta( '_inespay_single_payin_id' ) : '';

			if ( empty( $payin_id ) ) {
				return new WP_Error( 'inespay_refund_missing_payin', __( 'No Inespay payment ID found for this order.', 'woocommerce-redsys' ) );
			}

			$refund_amount = $amount ? $amount : $order->get_total();
			/* translators: 1: Order number, 2: Refund reason. */
			$description = sprintf( __( 'Refund order %1$s %2$s', 'woocommerce-redsys' ), $order->get_order_number(), $reason );
			$payload     = array(
				'singlePayinId'            => $payin_id,
				'amount'                   => WCRed()->redsys_amount_format( $refund_amount ),
				'description'              => $description,
				'reference'                => (string) WCRed()->prepare_order_number( $order->get_id() ) . '-refund',
				'okNotifUrl'               => $this->notify_url,
				'errorNotifUrl'            => $this->notify_url,
				'okNotifUrlContentType'    => 'json',
				'errorNotifUrlContentType' => 'json',
			);

			if ( ! empty( $this->creditor_account ) ) {
				$payload['collectingIBAN'] = $this->creditor_account;
			}

			$this->log( 'process_refund payload: ' . print_r( $payload, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			$response = wp_remote_post(
				$this->get_api_url( 'v22/refunds/init' ),
				array(
					'headers' => array(
						'Content-Type'  => 'application/json',
						'X-Api-Key'     => $this->api_key,
						// Inespay expects the raw token, no Bearer prefix.
						'Authorization' => $this->api_token,
					),
					'body'    => wp_json_encode( $payload ),
					'timeout' => 30,
				)
			);

			if ( is_wp_error( $response ) ) {
				$this->log( 'process_refund error: ' . $response->get_error_message() );
				return $response;
			}

			$code = wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			$this->log( 'process_refund response (' . $code . '): ' . print_r( $body, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			if ( 200 !== $code || empty( $body['status'] ) || '200' !== (string) $body['status'] ) {
				return new WP_Error( 'inespay_refund_failed', __( 'Inespay refund failed.', 'woocommerce-redsys' ) );
			}

			$order->add_order_note(
				sprintf(
					/* translators: 1: Amount, 2: Payin ID. */
					__( 'Inespay refund initiated for %1$s EUR. Payin ID: %2$s', 'woocommerce-redsys' ),
					esc_html( $payload['amount'] ),
					esc_html( $payin_id )
				)
			);
			return true;
		}

		/**
		 * Build API URL for endpoint.
		 *
		 * @param string $path Path.
		 * @return string
		 */
		protected function get_api_url( $path ) {
			$base = 'san' === $this->environment ? 'https://apiflow.inespay.com/san/' : 'https://apiflow.inespay.com/pro/';
			return $base . ltrim( $path, '/' );
		}

		/**
		 * Find order by payin id.
		 *
		 * @param string $payin_id Payin ID.
		 * @return WC_Order|false
		 */
		protected function get_order_by_payin_id( $payin_id ) {
			$orders = wc_get_orders(
				array(
					'limit'        => 1,
					'meta_key'     => '_inespay_single_payin_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'   => $payin_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'meta_compare' => '=',
				)
			);
			if ( ! empty( $orders ) && is_a( $orders[0], 'WC_Order' ) ) {
				return $orders[0];
			}
			return false;
		}

		/**
		 * Update related subscriptions statuses across supported plugins.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $status Target status.
		 * @param string   $note   Note to add.
		 */
		protected function update_subscriptions_status( $order, $status, $note = '' ) {
			$subs = $this->get_related_subscriptions( $order );
			if ( empty( $subs ) ) {
				return;
			}

			foreach ( $subs as $sub_id => $type ) {
				try {
					switch ( $type ) {
						case 'wcs':
							$sub = wcs_get_subscription( $sub_id );
							if ( $sub ) {
								try {
									$sub->update_status( $status );
								} catch ( Exception $e ) {
									// Fallback to direct set_status if update_status rejects transition.
									$sub->set_status( $status );
									$sub->save();
								}
								if ( $note ) {
									$sub->add_order_note( $note );
								}
							}
							break;
						case 'yith':
							$sub = ywsbs_get_subscription( $sub_id );
							if ( $sub && is_object( $sub ) ) {
								$sub->update_status( $status, 'Inespay' );
								if ( $note ) {
									$sub->add_note( $note );
								}
							}
							break;
						case 'sumo':
							if ( function_exists( 'sumosubs_update_subscription_status' ) ) {
								sumosubs_update_subscription_status( $sub_id, $status );
							} else {
								update_post_meta( $sub_id, 'sumo_subscription_status', $status );
							}
							if ( $note ) {
								wc_get_order( $sub_id )->add_order_note( $note );
							}
							break;
						case 'wps':
							update_post_meta( $sub_id, 'wps_subscription_status', $status );
							if ( $note ) {
								wc_get_order( $sub_id )->add_order_note( $note );
							}
							break;
						case 'aswc':
							if ( function_exists( 'aswc_update_meta_data' ) ) {
								aswc_update_meta_data( $sub_id, 'aswc_subscription_status', $status );
							} else {
								update_post_meta( $sub_id, 'aswc_subscription_status', $status );
							}
							if ( $note ) {
								$aswc_order = wc_get_order( $sub_id );
								if ( $aswc_order ) {
									$aswc_order->add_order_note( $note );
								}
							}
							break;
					}
				} catch ( Exception $e ) {
					$this->log( 'Could not update subscription ' . $sub_id . ' to ' . $status . '. Error: ' . $e->getMessage() );
				}
			}

			if ( $note ) {
				$order->add_order_note( $note );
			}
		}

		/**
		 * Collect related subscription IDs and their type.
		 *
		 * @param WC_Order $order Order.
		 * @return array
		 */
		protected function get_related_subscriptions( $order ) {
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
			if ( function_exists( 'aswc_get_meta_data' ) ) {
				$aswc_id = aswc_get_meta_data( $order_id, 'aswc_subscription', true );
				if ( $aswc_id ) {
					$found[ absint( $aswc_id ) ] = 'aswc';
				}
			}

			return $found;
		}

		/**
		 * Build the subject line for the renewal email.
		 *
		 * @param WC_Order $order Renewal order.
		 * @return string
		 */
		protected function build_subscription_email_subject( WC_Order $order ) {
			$transfer_subject = $this->get_transfer_subject_from_order( $order );

			return sprintf(
				/* translators: %s: transfer subject string. */
				__( 'Check transfer: %s', 'woocommerce-redsys' ),
				$transfer_subject
			);
		}

		/**
		 * Build the body for the renewal email.
		 *
		 * @param WC_Order $order Renewal order.
		 * @return string
		 */
		protected function build_subscription_email_body( WC_Order $order ) {
			$transfer_subject = $this->get_transfer_subject_from_order( $order );
			$review_url       = $this->get_transfer_review_admin_url();

			$html = '<p>' . esc_html__( 'A subscription renewal paid with Inespay needs manual verification.', 'woocommerce-redsys' ) . '</p>';
			// translators: %s is the Subscription number.
			$html .= '<p>' . sprintf( esc_html__( 'Search in your bank for: %s', 'woocommerce-redsys' ), esc_html( $transfer_subject ) ) . '</p>';
			$html .= '<p>';
			// translators: %s is the renewal order number.
			$html .= sprintf( esc_html__( 'Order: %s', 'woocommerce-redsys' ), esc_html( $order->get_order_number() ) ) . '<br />';
			// translators: %s is the customer full name.
			$html .= sprintf( esc_html__( 'Customer: %s', 'woocommerce-redsys' ), esc_html( $order->get_formatted_billing_full_name() ) ) . '<br />';
			// translators: %s is the formatted order total with currency.
			$html .= sprintf( wp_kses_post( __( 'Total: %s', 'woocommerce-redsys' ) ), wp_kses_post( $order->get_formatted_order_total() ) );
			$html .= '</p>';
			$html .= '<p><strong>' . esc_html__( 'Transfer description:', 'woocommerce-redsys' ) . '</strong> ' . esc_html( $transfer_subject ) . '</p>';
			$html .= '<p>' . esc_html__( 'Please confirm the bank transfer has been received and update the subscription accordingly.', 'woocommerce-redsys' ) . '</p>';
			$html .= '<p><a href="' . esc_url( $review_url ) . '">' . esc_html__( 'Open transfer review screen', 'woocommerce-redsys' ) . '</a></p>';

			return $html;
		}

		/**
		 * Get the admin URL for reviewing Inespay transfers.
		 *
		 * @return string
		 */
		protected function get_transfer_review_admin_url() {
			return admin_url( 'admin.php?page=redsys-inespay-subscriptions&tab=review' );
		}

		/**
		 * Retrieve the exact transfer subject stored for the subscription/order.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		protected function get_transfer_subject_from_order( WC_Order $order ) {
			$subject = $order->get_meta( '_inespay_transfer_subject', true );

			if ( empty( $subject ) ) {
				$subs = $this->get_related_subscriptions( $order );
				foreach ( $subs as $sub_id => $type ) {
					switch ( $type ) {
						case 'wcs':
							if ( function_exists( 'wcs_get_subscription' ) ) {
								$sub = wcs_get_subscription( $sub_id );
								if ( $sub ) {
									$subject = $sub->get_meta( '_inespay_transfer_subject', true );
								}
							}
							break;
						default:
							$subject = get_post_meta( $sub_id, '_inespay_transfer_subject', true );
							break;
					}

					if ( ! empty( $subject ) ) {
						break;
					}
				}
			}

			if ( empty( $subject ) ) {
				$subject = $this->build_transfer_subject( $order );
			}

			return sanitize_text_field( $subject );
		}

		/**
		 * Notify admin when periodic mandate cannot be created.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $error Error message.
		 */
		protected function notify_admin_periodic_failure( $order, $error ) {
			$emails = WC()->mailer()->get_emails();
			if ( isset( $emails['Redsys_Inespay_Periodic_Failure_Email'] ) ) {
				$emails['Redsys_Inespay_Periodic_Failure_Email']->trigger( $order, $error );
			}
			$this->log( 'Admin notified about periodic mandate failure. Error: ' . $error );
			}

			/**
			 * Declare payment gateway features.
			 *
			 * @return array
			 */
			public function get_payment_gateway_features() {
				return function_exists( 'redsys_get_agentic_features' ) ? redsys_get_agentic_features() : array();
			}

			/**
			 * Agentic provider identifier.
			 *
			 * @return string
			 */
			public function get_agentic_commerce_provider() {
				return 'redsys';
			}

			/**
			 * Agentic supported payment methods.
			 *
			 * @return array
			 */
			public function get_agentic_commerce_payment_methods() {
				return array( 'direct_debit' );
			}

			/**
			 * Log helper.
			 *
			 * @param string $message Message.
			 */
			protected function log( $message ) {
			if ( function_exists( 'WCRed' ) && WCRed() ) {
				WCRed()->log( $this->id, $message );
			} else {
				wc_get_logger()->debug( $message, array( 'source' => $this->id ) );
			}
		}
	}

	/**
	 * Register gateway with WooCommerce.
	 *
	 * @param array $methods Methods.
	 * @return array
	 */
	function woocommerce_add_gateway_inespay_redsys( $methods ) {  // phpcs:ignore Universal.Files.SeparateFunctionsFromOO.Mixed
		$methods[] = 'WC_Gateway_Inespay_Redsys';
		return $methods;
	}
	add_filter( 'woocommerce_payment_gateways', 'woocommerce_add_gateway_inespay_redsys' );

endif;
