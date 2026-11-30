<?php
/**
 * Adapter between A2A skills and the existing Redsys gateway flow.
 *
 * The bridge deliberately does NOT rebuild the Redsys signed payload
 * itself. Instead a create_payment skill provisions a real WooCommerce
 * order in `pending` state and hands the client WooCommerce's native
 * "pay for order" URL. When the shopper opens that URL the existing
 * gateway (`WC_Gateway_Redsys` / InSite / Bizum) runs its normal
 * `process_payment()` / `receipt_page()` path, including SCA/3DS, and
 * the standard Redsys IPN updates the order. The A2A webhook glue then
 * mirrors that order state change onto the A2A task.
 *
 * This keeps every cent of the signing, 3DS and exemption logic in one
 * place (the gateway) and means the A2A surface can never accidentally
 * diverge from the checkout that real customers use.
 *
 * Signature verification of inbound notifications is delegated to
 * `WooRedsysAPI::verify_signature_notif()` (extracted in Phase 5) so
 * the glue verifies exactly as the gateway does.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Redsys_Bridge' ) ) :

	/**
	 * Class Redsys_A2A_Redsys_Bridge
	 */
	class Redsys_A2A_Redsys_Bridge {

		/**
		 * Map an A2A `mode` to the WooCommerce gateway id that should
		 * settle the order.
		 *
		 * @param string $mode redirect|insite|bizum.
		 * @return string Gateway id, or '' when the mode is unknown.
		 */
		public static function gateway_id_for_mode( string $mode ): string {
			$map = array(
				'redirect' => 'redsys',
				'insite'   => 'insite',
				'bizum'    => 'bizum',
			);
			$id  = $map[ $mode ] ?? '';
			/**
			 * Filter the gateway id resolved for an A2A payment mode.
			 *
			 * @param string $id   Gateway id.
			 * @param string $mode Requested A2A mode.
			 */
			return (string) apply_filters( 'redsys_a2a_gateway_id_for_mode', $id, $mode );
		}

		/**
		 * Whether a given A2A payment mode is enabled by the merchant.
		 * A mode is usable when its underlying WooCommerce gateway is
		 * available, and when the admin has not excluded it from A2A.
		 *
		 * @param string $mode redirect|insite|bizum.
		 * @return bool
		 */
		public static function is_mode_enabled( string $mode ): bool {
			$gateway_id = self::gateway_id_for_mode( $mode );
			if ( '' === $gateway_id ) {
				return false;
			}
			$enabled_modes = self::enabled_modes();
			return in_array( $mode, $enabled_modes, true );
		}

		/**
		 * Modes the merchant has exposed to A2A. Defaults to redirect
		 * only — the safest, most universally supported flow — until the
		 * admin opts more in (Phase 8).
		 *
		 * @return array<int,string>
		 */
		public static function enabled_modes(): array {
			$stored = get_option( 'redsys_a2a_enabled_modes', null );
			if ( null === $stored || '' === $stored ) {
				$modes = array( 'redirect' );
			} else {
				$modes = is_array( $stored ) ? $stored : array( 'redirect' );
			}
			/**
			 * Filter the A2A payment modes exposed to clients.
			 *
			 * @param array<int,string> $modes Enabled mode list.
			 */
			$modes = (array) apply_filters( 'redsys_a2a_enabled_modes', $modes );
			return array_values( array_intersect( $modes, array( 'redirect', 'insite', 'bizum' ) ) );
		}

		/**
		 * Provision a pending WooCommerce order for an A2A payment.
		 *
		 * The amount comes in cents; we add it as a single fee line so
		 * the order total matches exactly without needing a catalog
		 * product. The order is tagged with the A2A client and task so
		 * the webhook glue and admin can trace it.
		 *
		 * @param array<string,mixed> $input    Validated skill input.
		 * @param string              $mode     Payment mode.
		 * @param int                 $client_id A2A client internal id.
		 * @param string              $task_id  A2A task uuid.
		 * @return WC_Order|WP_Error
		 */
		public static function provision_order( array $input, string $mode, int $client_id, string $task_id ) {
			if ( ! function_exists( 'wc_create_order' ) ) {
				return new WP_Error( 'a2a_wc_unavailable', 'WooCommerce is not available.', array( 'status' => 503 ) );
			}
			$gateway_id = self::gateway_id_for_mode( $mode );
			if ( '' === $gateway_id ) {
				return new WP_Error( 'a2a_unknown_mode', 'Unknown payment mode.', array( 'status' => 400 ) );
			}

			$amount_cents = (int) ( $input['amount'] ?? 0 );
			$currency     = isset( $input['currency'] ) ? strtoupper( substr( (string) $input['currency'], 0, 3 ) ) : get_woocommerce_currency();
			$amount       = round( $amount_cents / 100, 2 );

			$order = wc_create_order(
				array(
					'status'   => 'pending',
					'currency' => $currency,
				)
			);
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			// Add the requested amount as a fee line so the order total
			// equals the amount without a catalog product.
			if ( class_exists( 'WC_Order_Item_Fee' ) ) {
				$fee = new WC_Order_Item_Fee();
				$fee->set_name( self::order_reference( $input ) );
				$fee->set_amount( (string) $amount );
				$fee->set_total( (string) $amount );
				$fee->set_tax_status( 'none' );
				$order->add_item( $fee );
			}

			$customer = is_array( $input['customer'] ?? null ) ? $input['customer'] : array();
			if ( ! empty( $customer['email'] ) ) {
				$order->set_billing_email( sanitize_email( (string) $customer['email'] ) );
			}
			if ( ! empty( $customer['first_name'] ) ) {
				$order->set_billing_first_name( sanitize_text_field( (string) $customer['first_name'] ) );
			}
			if ( ! empty( $customer['last_name'] ) ) {
				$order->set_billing_last_name( sanitize_text_field( (string) $customer['last_name'] ) );
			}

			$order->set_payment_method( $gateway_id );
			$order->update_meta_data( '_redsys_a2a_task_id', $task_id );
			$order->update_meta_data( '_redsys_a2a_client_id', $client_id );
			$order->update_meta_data( '_redsys_a2a_order_reference', self::order_reference( $input ) );
			$order->calculate_totals();
			$order->save();

			return $order;
		}

		/**
		 * WooCommerce "pay for order" URL the client redirects the
		 * shopper to. The gateway takes over from there with its normal
		 * SCA-aware flow.
		 *
		 * @param WC_Order $order Provisioned order.
		 * @return string
		 */
		public static function payment_url( $order ): string {
			if ( is_object( $order ) && method_exists( $order, 'get_checkout_payment_url' ) ) {
				return (string) $order->get_checkout_payment_url( true );
			}
			return '';
		}

		/**
		 * Provision a pending WooCommerce order for an A2A tokenization
		 * request. Identical to `provision_order()` but tagged so the
		 * checkout flow knows to create a Redsys reference (token) when
		 * the cardholder completes SCA, and forced onto the redirect
		 * gateway which is the only flow that always supports tokenization.
		 *
		 * @param array<string,mixed> $input     Validated skill input.
		 * @param int                 $client_id A2A client internal id.
		 * @param string              $task_id   A2A task uuid.
		 * @return WC_Order|WP_Error
		 */
		public static function provision_tokenization_order( array $input, int $client_id, string $task_id ) {
			$order = self::provision_order( $input, 'redirect', $client_id, $task_id );
			if ( is_wp_error( $order ) ) {
				return $order;
			}
			$order->update_meta_data( '_redsys_a2a_tokenize', 'yes' );
			$order->save();
			return $order;
		}

		/**
		 * Capture (confirm) a pre-authorized payment by delegating to the
		 * gateway's own `ask_for_confirm_preauthorization()`. The bridge
		 * builds none of the signed payload itself — it only resolves the
		 * Redsys order number and the formatted amount the gateway needs.
		 *
		 * Also reused by the redsys-manager/v1 capture endpoint (Sprint 5):
		 * with `$detailed_errors` the gateway returns a WP_Error carrying
		 * the Redsys code/text on a decline instead of a plain false.
		 *
		 * @param int      $order_id        WooCommerce order id.
		 * @param int|null $amount_cents    Amount to capture in cents, or null for full.
		 * @param bool     $detailed_errors Ask the gateway for WP_Error detail on failure. Default false (historical contract).
		 * @return bool|WP_Error True on a confirmed capture, WP_Error otherwise.
		 */
		public static function capture( int $order_id, ?int $amount_cents, bool $detailed_errors = false ) {
			if ( ! function_exists( 'WCRed' ) || ! class_exists( 'WC_Gateway_Redsys' ) ) {
				return new WP_Error( 'a2a_gateway_unavailable', 'Redsys gateway is not available.', array( 'status' => 503 ) );
			}
			$order = wc_get_order( $order_id );
			if ( ! $order instanceof WC_Order ) {
				return new WP_Error( 'a2a_order_not_found', 'Order not found.', array( 'status' => 404 ) );
			}
			$transaction_id = WCRed()->get_redsys_order_number( $order_id );
			if ( empty( $transaction_id ) ) {
				return new WP_Error( 'a2a_no_transaction', 'Order has no Redsys transaction to capture.', array( 'status' => 409 ) );
			}
			$decimal   = ( null === $amount_cents ) ? (float) $order->get_total() : ( (int) $amount_cents / 100 );
			$formatted = WCRed()->redsys_amount_format( $decimal );
			$gateway   = new WC_Gateway_Redsys();
			$result    = $gateway->ask_for_confirm_preauthorization( $order_id, $transaction_id, $formatted, $detailed_errors );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			return (bool) $result;
		}

		/**
		 * Refund a captured payment through WooCommerce's own refund
		 * pipeline (`wc_create_refund()` with `api_refund`), so the refund
		 * is recorded on the order, the gateway's `process_refund()` asks
		 * Redsys for the money back, and the public `redsys_post_refund`
		 * action fires for the webhook glue. The bridge reconstructs no
		 * Redsys payload.
		 *
		 * @param int      $order_id     WooCommerce order id.
		 * @param int|null $amount_cents Amount to refund in cents, or null for full total.
		 * @param string   $reason       Optional reason.
		 * @return WC_Order_Refund|WP_Error
		 */
		public static function refund( int $order_id, ?int $amount_cents, string $reason = '' ) {
			if ( ! function_exists( 'wc_create_refund' ) ) {
				return new WP_Error( 'a2a_wc_unavailable', 'WooCommerce is not available.', array( 'status' => 503 ) );
			}
			$order = wc_get_order( $order_id );
			if ( ! $order instanceof WC_Order ) {
				return new WP_Error( 'a2a_order_not_found', 'Order not found.', array( 'status' => 404 ) );
			}
			$amount = ( null === $amount_cents ) ? (float) $order->get_total() : ( (int) $amount_cents / 100 );

			return wc_create_refund(
				array(
					'order_id'   => $order_id,
					'amount'     => $amount,
					'reason'     => $reason,
					'api_refund' => true,
				)
			);
		}

		/**
		 * Charge a stored card token without the cardholder present by
		 * delegating to the gateway's merchant-initiated token charge
		 * (`pay_with_token_r()`). The order must already exist and carry
		 * the amount; the gateway reads the Redsys reference from the WC
		 * payment token.
		 *
		 * @param int $order_id WooCommerce order id.
		 * @param int $token_id WooCommerce payment token id.
		 * @return bool|WP_Error
		 */
		public static function recurrent_charge( int $order_id, int $token_id ) {
			if ( ! class_exists( 'WC_Gateway_Redsys' ) ) {
				return new WP_Error( 'a2a_gateway_unavailable', 'Redsys gateway is not available.', array( 'status' => 503 ) );
			}
			$gateway = new WC_Gateway_Redsys();
			$result  = $gateway->pay_with_token_r( $order_id, $token_id );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			// pay_with_token_r returns truthy / a success array on success
			// and a failure array (result=>failure) when the charge is
			// declined; normalise both to a boolean.
			if ( is_array( $result ) ) {
				return isset( $result['result'] ) && 'failure' !== $result['result'];
			}
			return (bool) $result;
		}

		/**
		 * Verify the HMAC signature of an inbound Redsys notification,
		 * delegating to the gateway's own primitive so the A2A path can
		 * never drift from the checkout path.
		 *
		 * @param string $data        Ds_MerchantParameters payload.
		 * @param string $remote_sign Ds_Signature.
		 * @param string $sha256_key  SHA-256 merchant key.
		 * @return bool
		 */
		public static function verify_notification_signature( string $data, string $remote_sign, string $sha256_key ): bool {
			if ( ! class_exists( 'WooRedsysAPI' ) ) {
				return false;
			}
			$api = new WooRedsysAPI();
			return $api->verify_signature_notif( $data, $remote_sign, $sha256_key );
		}

		/**
		 * Sanitised order reference from the input.
		 *
		 * @param array<string,mixed> $input Skill input.
		 * @return string
		 */
		private static function order_reference( array $input ): string {
			$ref = isset( $input['order_reference'] ) ? sanitize_text_field( (string) $input['order_reference'] ) : '';
			return '' !== $ref ? $ref : 'A2A payment';
		}
	}

endif;
