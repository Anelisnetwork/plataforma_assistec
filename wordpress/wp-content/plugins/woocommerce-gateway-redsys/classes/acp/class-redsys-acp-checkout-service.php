<?php
/**
 * Creates/reads WC_Order drafts and maps ACP status.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @version 27.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates/reads WC_Order drafts and maps ACP status.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 */
final class Redsys_ACP_Checkout_Service {

	/**
	 * Crea un pedido borrador y mapea líneas + direcciones + shipping (si llegan).
	 *
	 * @param array $payload The request payload.
	 * @return array Response data including checkout_id, order_id, totals, items, shipping options.
	 */
	public static function create( array $payload ): array {
		// 1) Crea pedido borrador.
		$order = wc_create_order( array( 'status' => 'pending' ) );

		// 2) Añade líneas si llegan.
		if ( ! empty( $payload['items'] ) && is_array( $payload['items'] ) ) {
			foreach ( $payload['items'] as $it ) {
				$product_id = absint( $it['product_id'] ?? ( $it['id'] ?? 0 ) );
				$qty        = max( 1, absint( $it['quantity'] ?? 1 ) );
				if ( $product_id ) {
					$product = wc_get_product( $product_id );
					if ( $product ) {
						$order->add_product( $product, $qty );
					}
				}
			}
		}

		// 3) Mapea buyer/billing/shipping (opcionales).
		$billing_raw  = array();
		$shipping_raw = array();

		// Permitimos varias claves: billing | buyer | customer.
		if ( ! empty( $payload['billing'] ) && is_array( $payload['billing'] ) ) {
			$billing_raw = $payload['billing'];
		} elseif ( ! empty( $payload['buyer'] ) && is_array( $payload['buyer'] ) ) {
			$billing_raw = $payload['buyer'];
		} elseif ( ! empty( $payload['customer'] ) && is_array( $payload['customer'] ) ) {
			$billing_raw = $payload['customer'];
		}
		if ( ! empty( $payload['shipping'] ) && is_array( $payload['shipping'] ) ) {
			$shipping_raw = $payload['shipping'];
		} elseif ( ! empty( $payload['fulfillment_address'] ) && is_array( $payload['fulfillment_address'] ) ) {
			$shipping_raw = $payload['fulfillment_address'];
		}

		$billing  = self::normalize_address_array( $billing_raw );
		$shipping = self::normalize_address_array( $shipping_raw );

		// Si falta shipping y tenemos billing, copiamos.
		if ( empty( $shipping ) && ! empty( $billing ) ) {
			$shipping = $billing;
		}

		// 4) Aplicamos a pedido.
		if ( ! empty( $billing ) ) {
			self::apply_billing_to_order( $order, $billing );

			// Vincula cliente existente por email si coincide.
			if ( empty( $order->get_customer_id() ) && ! empty( $billing['email'] ) ) {
				$user = get_user_by( 'email', sanitize_email( $billing['email'] ) );
				if ( $user && isset( $user->ID ) ) {
					$order->set_customer_id( (int) $user->ID );
				}
			}
		}
		if ( ! empty( $shipping ) ) {
			self::apply_shipping_to_order( $order, $shipping );
		}

		// 5) (Opcional) Selección de método de envío si llega 'shipping_method'.
		$selected_shipping = null;
		if ( ! empty( $payload['shipping_method'] ) && is_string( $payload['shipping_method'] ) ) {
			self::apply_shipping_rate_to_order( $order, $payload['shipping_method'] );
			$selected_shipping = self::get_selected_shipping_from_order( $order );
		}

		// 6) Recalcula totales.
		$order->calculate_totals( true );

		// 7) checkout_id y persistencia.
		$checkout_id = 'CHK_' . wp_generate_password( 18, false, false );
		$order->update_meta_data( '_acp_checkout_id', $checkout_id );
		$order->save();

		// 8) Resolve the provider id, preferring the bearer-trusted value
		// (set by the REST controller from Redsys_ACP_Auth) over anything
		// the client may have put in `provider_id`.
		$provider_id = '';
		if ( isset( $payload['_acp_provider_id'] ) && is_string( $payload['_acp_provider_id'] ) && '' !== $payload['_acp_provider_id'] ) {
			$provider_id = sanitize_key( $payload['_acp_provider_id'] );
		} elseif ( isset( $payload['provider_id'] ) && is_string( $payload['provider_id'] ) ) {
			$provider_id = sanitize_key( $payload['provider_id'] );
		}

		// 9) Persist the ACP session in the custom table for fast lookups and TTL tracking.
		if ( class_exists( 'Redsys_ACP_Session_Store' ) ) {
			$ttl_minutes = (int) apply_filters( 'redsys_acp_session_ttl_minutes', 60, $checkout_id, $order );
			Redsys_ACP_Session_Store::create( $checkout_id, (int) $order->get_id(), '' === $provider_id ? null : $provider_id, $ttl_minutes );
		}

		// 10) Build ACP-shaped response.
		$selected_id = null;
		if ( $selected_shipping ) {
			$selected_id = self::selected_shipping_rate_id_from_order( $order );
		}
		$state = self::to_acp_state( $order, $selected_id );

		/**
		 * Fires once a brand-new ACP session is fully persisted.
		 *
		 * Subscribed by Redsys_ACP_Webhook_Dispatcher to enqueue a
		 * `checkout_session_created` outbound webhook. Other extensions can
		 * hook in for analytics, fraud screening, etc.
		 *
		 * @param string        $checkout_id Newly minted checkout id.
		 * @param WC_Order      $order       Underlying draft order.
		 * @param array         $state       ACP-shaped session state.
		 * @param string        $provider_id Provider id (empty when none).
		 */
		do_action( 'redsys_acp_session_created', $checkout_id, $order, $state, $provider_id );

		return $state;
	}

	/**
	 * Normaliza direcciones: soporta alias address1|address_1|line1, postal_code|postcode|zip, name -> first/last.
	 *
	 * @param array $raw Raw address data to normalize.
	 * @return array Normalized address array.
	 */
	private static function normalize_address_array( array $raw ): array {
		if ( empty( $raw ) ) {
			return array();
		}
		$out = array();

		// Nombre.
		if ( ! empty( $raw['first_name'] ) ) {
			$out['first_name'] = sanitize_text_field( $raw['first_name'] );
		}
		if ( ! empty( $raw['last_name'] ) ) {
			$out['last_name'] = sanitize_text_field( $raw['last_name'] );
		}
		if ( empty( $out['first_name'] ) && empty( $out['last_name'] ) && ! empty( $raw['name'] ) ) {
			$parts             = preg_split( '/\s+/', trim( (string) $raw['name'] ), 2 );
			$out['first_name'] = sanitize_text_field( $parts[0] ?? '' );
			$out['last_name']  = sanitize_text_field( $parts[1] ?? '' );
		}

		// Empresa.
		if ( ! empty( $raw['company'] ) ) {
			$out['company'] = sanitize_text_field( $raw['company'] );
		}

		// Dirección.
		$address1 = $raw['address1'] ?? ( $raw['address_1'] ?? ( $raw['line1'] ?? ( $raw['line_one'] ?? '' ) ) );
		$address2 = $raw['address2'] ?? ( $raw['address_2'] ?? ( $raw['line2'] ?? ( $raw['line_two'] ?? '' ) ) );
		if ( ! empty( $address1 ) ) {
			$out['address_1'] = sanitize_text_field( $address1 );
		}
		if ( ! empty( $address2 ) ) {
			$out['address_2'] = sanitize_text_field( $address2 );
		}

		// Ciudad/Provincia/País.
		if ( ! empty( $raw['city'] ) ) {
			$out['city'] = sanitize_text_field( $raw['city'] );
		}
		if ( ! empty( $raw['state'] ) ) {
			$out['state'] = sanitize_text_field( $raw['state'] );
		}
		if ( ! empty( $raw['country'] ) ) {
			$out['country'] = strtoupper( sanitize_text_field( $raw['country'] ) );
		}

		// Código postal.
		$postcode = $raw['postal_code'] ?? ( $raw['postcode'] ?? ( $raw['zip'] ?? '' ) );
		if ( ! empty( $postcode ) ) {
			$out['postcode'] = sanitize_text_field( $postcode );
		}

		// Contacto.
		if ( ! empty( $raw['email'] ) ) {
			$out['email'] = sanitize_email( $raw['email'] );
		}
		$phone_in = $raw['phone'] ?? ( $raw['phone_number'] ?? '' );
		if ( ! empty( $phone_in ) ) {
			$phone        = preg_replace( '/[^0-9+\s\-().]/', '', (string) $phone_in );
			$out['phone'] = $phone;
		}

		return $out;
	}

	/**
	 * Aplica billing normalizado al pedido.
	 *
	 * @param WC_Order $order   The WooCommerce order object.
	 * @param array    $billing Normalized billing address data.
	 */
	private static function apply_billing_to_order( WC_Order $order, array $billing ): void {
		if ( isset( $billing['first_name'] ) ) {
			$order->set_billing_first_name( $billing['first_name'] );
		}
		if ( isset( $billing['last_name'] ) ) {
			$order->set_billing_last_name( $billing['last_name'] );
		}
		if ( isset( $billing['company'] ) ) {
			$order->set_billing_company( $billing['company'] );
		}
		if ( isset( $billing['address_1'] ) ) {
			$order->set_billing_address_1( $billing['address_1'] );
		}
		if ( isset( $billing['address_2'] ) ) {
			$order->set_billing_address_2( $billing['address_2'] );
		}
		if ( isset( $billing['city'] ) ) {
			$order->set_billing_city( $billing['city'] );
		}
		if ( isset( $billing['state'] ) ) {
			$order->set_billing_state( $billing['state'] );
		}
		if ( isset( $billing['postcode'] ) ) {
			$order->set_billing_postcode( $billing['postcode'] );
		}
		if ( isset( $billing['country'] ) ) {
			$order->set_billing_country( $billing['country'] );
		}
		if ( isset( $billing['email'] ) ) {
			$order->set_billing_email( $billing['email'] );
		}
		if ( isset( $billing['phone'] ) ) {
			$order->set_billing_phone( $billing['phone'] );
		}
	}

	/**
	 * Aplica shipping normalizado al pedido.
	 *
	 * @param WC_Order $order   The WooCommerce order object.
	 * @param array    $shipping Normalized shipping address data.
	 */
	private static function apply_shipping_to_order( WC_Order $order, array $shipping ): void {
		if ( isset( $shipping['first_name'] ) ) {
			$order->set_shipping_first_name( $shipping['first_name'] );
		}
		if ( isset( $shipping['last_name'] ) ) {
			$order->set_shipping_last_name( $shipping['last_name'] );
		}
		if ( isset( $shipping['company'] ) ) {
			$order->set_shipping_company( $shipping['company'] );
		}
		if ( isset( $shipping['address_1'] ) ) {
			$order->set_shipping_address_1( $shipping['address_1'] );
		}
		if ( isset( $shipping['address_2'] ) ) {
			$order->set_shipping_address_2( $shipping['address_2'] );
		}
		if ( isset( $shipping['city'] ) ) {
			$order->set_shipping_city( $shipping['city'] );
		}
		if ( isset( $shipping['state'] ) ) {
			$order->set_shipping_state( $shipping['state'] );
		}
		if ( isset( $shipping['postcode'] ) ) {
			$order->set_shipping_postcode( $shipping['postcode'] );
		}
		if ( isset( $shipping['country'] ) ) {
			$order->set_shipping_country( $shipping['country'] );
		}
	}

	/**
	 * Snapshot billing para respuesta (debug).
	 *
	 * @param WC_Order $order The WooCommerce order object.
	 * @return array
	 */
	private static function expose_billing_from_order( WC_Order $order ): array {
		return array(
			'first_name'  => $order->get_billing_first_name(),
			'last_name'   => $order->get_billing_last_name(),
			'company'     => $order->get_billing_company(),
			'address1'    => $order->get_billing_address_1(),
			'address2'    => $order->get_billing_address_2(),
			'city'        => $order->get_billing_city(),
			'state'       => $order->get_billing_state(),
			'postal_code' => $order->get_billing_postcode(),
			'country'     => $order->get_billing_country(),
			'email'       => $order->get_billing_email(),
			'phone'       => $order->get_billing_phone(),
		);
	}

	/**
	 * Snapshot shipping para respuesta (debug).
	 *
	 * @param WC_Order $order The WooCommerce order object.
	 * @return array
	 */
	private static function expose_shipping_from_order( WC_Order $order ): array {
		return array(
			'first_name'  => $order->get_shipping_first_name(),
			'last_name'   => $order->get_shipping_last_name(),
			'company'     => $order->get_shipping_company(),
			'address1'    => $order->get_shipping_address_1(),
			'address2'    => $order->get_shipping_address_2(),
			'city'        => $order->get_shipping_city(),
			'state'       => $order->get_shipping_state(),
			'postal_code' => $order->get_shipping_postcode(),
			'country'     => $order->get_shipping_country(),
		);
	}

	/**
	 * Indica si el pedido requiere envío (algún producto necesita shipping).
	 *
	 * @param WC_Order $order The WooCommerce order object.
	 * @return bool
	 */
	private static function order_requires_shipping( WC_Order $order ): bool {
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product && $product->needs_shipping() ) {
				return true;
			}
		}
		return false;
	}
	/**
	 * Construye un paquete de envío a partir del pedido (para cotización).
	 *
	 * @param WC_Order $order The WooCommerce order object.
	 * @return array Shipping package array.
	 */
	private static function build_shipping_package_from_order( WC_Order $order ): array {
		$contents      = array();
		$contents_cost = 0.0;

		foreach ( $order->get_items() as $item_id => $item ) {
			/**
			 * Iterates through order items to build the shipping package contents.
			 *
			 * @var WC_Order_Item_Product $item item The order item object.
			 */
			$product        = $item->get_product();
			$qty            = (int) $item->get_quantity();
			$line_subt      = (float) $item->get_subtotal();
			$contents_cost += $line_subt;

			$contents[ $item_id ] = array(
				'data'       => $product,
				'quantity'   => $qty,
				'line_total' => $line_subt,
				'line_tax'   => (float) $item->get_subtotal_tax(),
			);
		}

		$destination = array(
			'country'   => $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country(),
			'state'     => $order->get_shipping_state() ? $order->get_shipping_state() : $order->get_billing_state(),
			'postcode'  => $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode(),
			'city'      => $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city(),
			'address'   => $order->get_shipping_address_1() ? $order->get_shipping_address_1() : $order->get_billing_address_1(),
			'address_2' => $order->get_shipping_address_2() ? $order->get_shipping_address_2() : $order->get_billing_address_2(),
		);

		return array(
			'contents'        => $contents,
			'contents_cost'   => $contents_cost,
			'applied_coupons' => array(),
			'user'            => array( 'ID' => (int) $order->get_customer_id() ),
			'destination'     => $destination,
		);
	}
	/**
	 * Cotiza métodos de envío disponibles para el pedido.
	 *
	 * @param WC_Order $order The WooCommerce order object.
	 * @return array Array of shipping method quotes.
	 */
	private static function get_shipping_quotes( WC_Order $order ): array {
		if ( ! self::order_requires_shipping( $order ) ) {
			return array();
		}

		$package  = self::build_shipping_package_from_order( $order );
		$shipping = new WC_Shipping();
		$shipping->calculate_shipping( array( $package ) );
		$packages = $shipping->get_packages();

		$rates = array();
		if ( ! empty( $packages ) && ! empty( $packages[0]['rates'] ) ) {
			/**
			 * Iterates through shipping rates and constructs an array of rate details.
			 *
			 * @var WC_Shipping_Rate $rate rate The shipping rate object.
			 */
			foreach ( $packages[0]['rates'] as $rate ) {
				$cost    = (float) $rate->get_cost();
				$taxes   = array_map( 'floatval', (array) $rate->get_taxes() );
				$taxsum  = array_sum( $taxes );
				$rates[] = array(
					'id'          => $rate->get_id(), // method_id:instance_id.
					'label'       => $rate->get_label(),
					'method_id'   => $rate->get_method_id(),
					'instance_id' => method_exists( $rate, 'get_instance_id' ) ? (int) $rate->get_instance_id() : null,
					'cost'        => $cost,
					'tax'         => $taxsum,
					'taxes'       => $taxes, // preserve per-rate taxes for set_taxes().
					'total'       => $cost + $taxsum,
				);
			}
		}
		return $rates;
	}

	/**
	 * Elimina líneas de envío existentes y aplica la tarifa indicada al pedido.
	 *
	 * @param WC_Order $order   The WooCommerce order object.
	 * @param string   $rate_id method_id:instance_id tal y como devuelve WC_Shipping_Rate::get_id().
	 */
	private static function apply_shipping_rate_to_order( WC_Order $order, string $rate_id ): void {
		if ( '' === $rate_id ) {
			return;
		}

		// Quita envíos anteriores.
		foreach ( $order->get_items( 'shipping' ) as $item_id => $ship_item ) {
			$order->remove_item( $item_id );
		}

		// Busca la tarifa entre las cotizaciones actuales.
		$quotes = self::get_shipping_quotes( $order );
		$match  = null;
		foreach ( $quotes as $q ) {
			if ( $q['id'] === $rate_id ) {
				$match = $q;
				break;
			}
		}
		if ( ! $match ) {
			return;
		}

		$item = new WC_Order_Item_Shipping();
		$item->set_method_title( $match['label'] );
		$item->set_method_id( $match['method_id'] );
		if ( isset( $match['instance_id'] ) && null !== $match['instance_id'] && method_exists( $item, 'set_instance_id' ) ) {
			$item->set_instance_id( (int) $match['instance_id'] );
		}
		$item->set_total( (float) $match['cost'] );
		$item->set_taxes( array( 'total' => isset( $match['taxes'] ) && is_array( $match['taxes'] ) ? $match['taxes'] : array() ) );

		$order->add_item( $item );
	}
	/**
	 * Convert a float amount into minor units (e.g., cents) honoring the
	 * precision rules of every ISO 4217 currency, including JPY (0 decimals)
	 * and BHD/KWD/OMR (3 decimals).
	 *
	 * @param float  $amount   Decimal amount.
	 * @param string $currency ISO 4217 currency code.
	 * @return int
	 */
	private static function to_minor_units( float $amount, string $currency ): int {
		if ( class_exists( 'Redsys_ACP_Currency' ) ) {
			return Redsys_ACP_Currency::to_minor_units( $amount, $currency );
		}
		$decimals = (int) wc_get_price_decimals();
		$factor   = (int) pow( 10, max( 0, $decimals ) );
		return (int) round( $amount * $factor );
	}

	/**
	 * Compose the selected shipping rate id (method_id:instance_id) from the order, if any.
	 *
	 * @param WC_Order $order WooCommerce order.
	 * @return string|null
	 */
	private static function selected_shipping_rate_id_from_order( WC_Order $order ): ?string {
		$methods = $order->get_items( 'shipping' );
		if ( empty( $methods ) ) {
			return null;
		}
		$m           = reset( $methods );
		$method_id   = method_exists( $m, 'get_method_id' ) ? (string) $m->get_method_id() : '';
		$instance_id = method_exists( $m, 'get_instance_id' ) ? $m->get_instance_id() : null;

		if ( '' === $method_id ) {
			return null;
		}
		if ( null === $instance_id ) {
			return $method_id;
		}
		return $method_id . ':' . (string) $instance_id;
	}

	/**
	 * Derive ACP status for the order.
	 *
	 * @param WC_Order   $order                WooCommerce order.
	 * @param string|nil $selected_shipping_id Selected shipping id or null.
	 * @return string
	 */
	private static function derive_acp_status( WC_Order $order, ?string $selected_shipping_id ): string {
		$wc_status = $order->get_status();

		if ( $order->is_paid() || 'completed' === $wc_status ) {
			return 'completed';
		}
		if ( 'cancelled' === $wc_status ) {
			return 'canceled';
		}
		if ( 'failed' === $wc_status ) {
			return 'failed';
		}
		if ( in_array( $wc_status, array( 'preautorizado', 'preauthorized' ), true ) ) {
			return 'requires_capture';
		}

		$items_present     = count( $order->get_items() ) > 0;
		$requires_shipping = self::order_requires_shipping( $order );
		$has_shipping      = ( null !== $selected_shipping_id ) || ( null !== self::selected_shipping_rate_id_from_order( $order ) );

		if ( $items_present && ( ! $requires_shipping || $has_shipping ) ) {
			return 'ready_for_payment';
		}
		return 'not_ready_for_payment';
	}

	/**
	 * Build an ACP-shaped cart state from a WooCommerce order.
	 *
	 * @param WC_Order    $order                Woo order.
	 * @param null|string $selected_shipping_id Optional selected shipping id (method_id:instance_id).
	 * @return array
	 */
	private static function to_acp_state( WC_Order $order, ?string $selected_shipping_id = null ): array {
		$currency      = (string) $order->get_currency();
		$currency_code = strtolower( $currency );

		// Line items.
		$line_items      = array();
		$items_subtotal  = 0.0;
		$items_tax_total = 0.0;

		foreach ( $order->get_items() as $item ) {
			/**
			 * Iterates through order items to build the line items array.
			 *
			 * @var WC_Order_Item_Product $item item The order item object.
			 *
			 * @psalm-suppress PossiblyNullReference
			 */
			$product    = $item->get_product();
			$pid        = $product ? (int) $product->get_id() : (int) $item->get_id();
			$sku        = $product ? (string) $product->get_sku() : '';
			$title      = (string) $item->get_name();
			$qty        = (int) $item->get_quantity();
			$subtotal   = (float) $item->get_subtotal();
			$line_total = (float) $item->get_total();
			$tax        = (float) $item->get_total_tax();
			$discount   = max( 0.0, $subtotal - $line_total );
			$total      = $line_total + $tax;

			$items_subtotal  += $subtotal;
			$items_tax_total += $tax;

			$line_items[] = array(
				'id'       => $pid,
				'sku'      => $sku,
				'title'    => $title,
				'quantity' => $qty,
				'amounts'  => array(
					'base_amount' => self::to_minor_units( $subtotal, $currency ),
					'discount'    => self::to_minor_units( $discount, $currency ),
					'subtotal'    => self::to_minor_units( $line_total, $currency ), // after discount, before tax.
					'tax'         => self::to_minor_units( $tax, $currency ),
					'total'       => self::to_minor_units( $total, $currency ),
				),
			);
		}

		// Totals.
		$shipping_total = (float) $order->get_shipping_total();
		$shipping_tax   = (float) $order->get_shipping_tax();
		$tax_total      = (float) $order->get_total_tax();
		$total          = (float) $order->get_total();

		$totals = array(
			'subtotal' => self::to_minor_units( $items_subtotal, $currency ),
			'discount' => self::to_minor_units( (float) $order->get_discount_total(), $currency ),
			'shipping' => self::to_minor_units( $shipping_total + $shipping_tax, $currency ),
			'tax'      => self::to_minor_units( $tax_total, $currency ),
			'total'    => self::to_minor_units( $total, $currency ),
			'currency' => $currency_code,
		);

		// Fulfillment options (shipping quotes).
		$quotes              = self::get_shipping_quotes( $order );
		$fulfillment_options = array();
		foreach ( $quotes as $q ) {
			$fulfillment_options[] = array(
				'id'     => (string) $q['id'],
				'label'  => (string) $q['label'],
				'amount' => self::to_minor_units( (float) $q['total'], $currency ),
			);
		}

		// Selected fulfillment id.
		if ( null === $selected_shipping_id ) {
			$selected_shipping_id = self::selected_shipping_rate_id_from_order( $order );
		}

		// Status derivation.
		$status = self::derive_acp_status( $order, $selected_shipping_id );

		// External checkout fallback link (order-pay).
		$external_checkout = $order->get_checkout_payment_url();

		$checkout_id = (string) $order->get_meta( '_acp_checkout_id', true );

		return array(
			'checkout_id'           => $checkout_id,
			'status'                => $status,
			'currency'              => $currency_code,
			'line_items'            => $line_items,
			'totals'                => $totals,
			'fulfillment_options'   => $fulfillment_options,
			'fulfillment_option_id' => $selected_shipping_id,
			'payment_provider'      => 'redsys',
			'links'                 => array(
				'external_checkout' => $external_checkout,
			),
		);
	}

	/**
	 * Build a Woo Agentic-compatible checkout session state.
	 *
	 * @param WC_Order    $order                Woo order.
	 * @param null|string $selected_shipping_id Optional selected shipping id.
	 * @return array
	 */
	public static function to_agentic_state( WC_Order $order, ?string $selected_shipping_id = null ): array {
		if ( null === $selected_shipping_id ) {
			$selected_shipping_id = self::selected_shipping_rate_id_from_order( $order );
		}

		$currency      = (string) $order->get_currency();
		$currency_code = strtolower( $currency );

		$line_items = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			/**
			 * Order line iteration variable.
			 *
			 * @var WC_Order_Item_Product $item
			 */
			$product    = $item->get_product();
			$product_id = $product ? (int) $product->get_id() : (int) $item_id;
			$quantity   = (int) $item->get_quantity();
			$subtotal   = (float) $item->get_subtotal();
			$line_tot   = (float) $item->get_total();
			$tax        = (float) $item->get_total_tax();
			$discount   = max( 0.0, $subtotal - $line_tot );
			$total      = $line_tot + $tax;

			$line_items[] = array(
				'id'          => (string) $item_id,
				'item'        => array(
					'id'       => (string) $product_id,
					'quantity' => $quantity,
				),
				'base_amount' => self::to_minor_units( $subtotal, $currency ),
				'discount'    => self::to_minor_units( $discount, $currency ),
				'subtotal'    => self::to_minor_units( $line_tot, $currency ),
				'tax'         => self::to_minor_units( $tax, $currency ),
				'total'       => self::to_minor_units( $total, $currency ),
			);
		}

		$items_subtotal = 0.0;
		foreach ( $order->get_items() as $item ) {
			$items_subtotal += (float) $item->get_subtotal();
		}

		$totals = array(
			'subtotal' => self::to_minor_units( $items_subtotal, $currency ),
			'discount' => self::to_minor_units( (float) $order->get_discount_total(), $currency ),
			'shipping' => self::to_minor_units( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), $currency ),
			'tax'      => self::to_minor_units( (float) $order->get_total_tax(), $currency ),
			'total'    => self::to_minor_units( (float) $order->get_total(), $currency ),
			'currency' => $currency_code,
		);

		$fulfillment_options = array();
		foreach ( self::get_shipping_quotes( $order ) as $q ) {
			$fulfillment_options[] = array(
				'type'   => 'shipping',
				'id'     => (string) $q['id'],
				'label'  => (string) $q['label'],
				'amount' => self::to_minor_units( (float) $q['total'], $currency ),
			);
		}

		$payment_provider = self::get_agentic_provider_data( $order );
		$status           = self::derive_acp_status( $order, $selected_shipping_id );
		if ( 'requires_capture' === $status ) {
			$status = 'ready_for_payment';
		}

		return array(
			'id'                    => (string) $order->get_meta( '_acp_checkout_id', true ),
			'buyer'                 => array(
				'first_name'   => $order->get_billing_first_name(),
				'last_name'    => $order->get_billing_last_name(),
				'email'        => $order->get_billing_email(),
				'phone_number' => $order->get_billing_phone(),
			),
			'payment_provider'      => $payment_provider,
			'status'                => $status,
			'currency'              => $currency_code,
			'line_items'            => $line_items,
			'fulfillment_address'   => array(
				'name'        => trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ),
				'line_one'    => $order->get_shipping_address_1(),
				'line_two'    => $order->get_shipping_address_2(),
				'city'        => $order->get_shipping_city(),
				'state'       => $order->get_shipping_state(),
				'country'     => $order->get_shipping_country(),
				'postal_code' => $order->get_shipping_postcode(),
			),
			'fulfillment_options'   => $fulfillment_options,
			'fulfillment_option_id' => $selected_shipping_id,
			'totals'                => $totals,
			'links'                 => array(
				'external_checkout' => $order->get_checkout_payment_url(),
			),
		);
	}

	/**
	 * Get Agentic state by checkout id.
	 *
	 * @param string $checkout_id Checkout ID.
	 * @return array
	 */
	public static function to_agentic_state_from_checkout_id( string $checkout_id ): array {
		$order_id = self::order_id_from_checkout_id( $checkout_id );
		if ( ! $order_id ) {
			return array(
				'status' => 'failed',
				'error'  => array(
					'code'    => 'not_found',
					'message' => 'Checkout not found',
				),
			);
		}
		$order = wc_get_order( $order_id );
		return self::to_agentic_state( $order, self::selected_shipping_rate_id_from_order( $order ) );
	}

	/**
	 * Convert existing ACP response data into Agentic state (best-effort).
	 *
	 * @param array $data ACP-shaped array.
	 * @return array
	 */
	public static function to_agentic_state_from_data( array $data ): array {
		if ( isset( $data['checkout_id'] ) ) {
			return self::to_agentic_state_from_checkout_id( (string) $data['checkout_id'] );
		}
		return $data;
	}

	/**
	 * Build provider data for Agentic response.
	 *
	 * @param WC_Order $order Order.
	 * @return array|null
	 */
	private static function get_agentic_provider_data( WC_Order $order ): ?array {
		$method_meta = sanitize_text_field( (string) $order->get_meta( '_acp_payment_method', true ) );
		$payment_id  = $order->get_payment_method();

		$method = 'card';
		if ( '' !== $method_meta ) {
			$method = $method_meta;
		} elseif ( '' !== $payment_id ) {
			$map = array(
				'redsys'                  => 'card',
				'bizumredsys'             => 'bizum',
				'directdebitredsys'       => 'direct_debit',
				'redsysbanktransfer'      => 'bank_transfer',
				'googlepayredsysredirect' => 'google_pay',
				'masterpassredsys'        => 'masterpass',
				'inespayredsys'           => 'direct_debit',
			);
			if ( isset( $map[ $payment_id ] ) ) {
				$method = $map[ $payment_id ];
			}
		}

		return array(
			'provider'                  => 'redsys',
			'supported_payment_methods' => array( $method ),
		);
	}

	/**
	 * Retrieves the selected shipping method details from the order.
	 *
	 * @param WC_Order $order The WooCommerce order object.
	 * @return array|null An associative array with shipping method details or null if none selected.
	 */
	private static function get_selected_shipping_from_order( WC_Order $order ): ?array {
		$methods = $order->get_items( 'shipping' );
		if ( empty( $methods ) ) {
			return null;
		}

		$m     = reset( $methods );
		$total = (float) $m->get_total();
		$taxes = (array) $m->get_taxes();
		$tax   = 0.0;
		if ( ! empty( $taxes['total'] ) ) {
			foreach ( $taxes['total'] as $t ) {
				$tax += (float) $t;
			}
		}
		return array(
			'method_id'    => $m->get_method_id(),
			'instance_id'  => method_exists( $m, 'get_instance_id' ) ? (int) $m->get_instance_id() : null,
			'method_title' => $m->get_method_title(),
			'cost'         => $total,
			'tax'          => $tax,
			'total'        => $total + $tax,
		);
	}

	/**
	 * Actualiza un checkout existente: direcciones y método de envío.
	 *
	 * @param string $checkout_id The ACP checkout ID.
	 * @param array  $payload     The data to update the checkout with.
	 * @return array              The updated checkout response.
	 */
	public static function update( string $checkout_id, array $payload ): array {
		$order_id = self::order_id_from_checkout_id( $checkout_id );
		if ( ! $order_id ) {
			return array(
				'status' => 'failed',
				'error'  => array(
					'code'    => 'not_found',
					'message' => 'Checkout not found',
				),
			);
		}
		$order = wc_get_order( $order_id );

		// Actualiza billing/shipping si llegan.
		if ( ! empty( $payload['billing'] ) && is_array( $payload['billing'] ) ) {
			$billing = self::normalize_address_array( $payload['billing'] );
			self::apply_billing_to_order( $order, $billing );
		}
		if ( ! empty( $payload['shipping'] ) && is_array( $payload['shipping'] ) ) {
			$shipping = self::normalize_address_array( $payload['shipping'] );
			self::apply_shipping_to_order( $order, $shipping );
		} elseif ( ! empty( $payload['fulfillment_address'] ) && is_array( $payload['fulfillment_address'] ) ) {
			$shipping = self::normalize_address_array( $payload['fulfillment_address'] );
			self::apply_shipping_to_order( $order, $shipping );
		}

		// Aplica método de envío si llega.
		if ( ! empty( $payload['shipping_method'] ) && is_string( $payload['shipping_method'] ) ) {
			self::apply_shipping_rate_to_order( $order, $payload['shipping_method'] );
		}

		$order->calculate_totals( true );
		$order->save();

		$selected_id = self::selected_shipping_rate_id_from_order( $order );
		$state       = self::to_acp_state( $order, $selected_id );

		$provider_id = self::provider_id_for_session( $checkout_id );

		/**
		 * Fires once an ACP session has been updated and totals recomputed.
		 *
		 * Subscribed by Redsys_ACP_Webhook_Dispatcher to enqueue a
		 * `checkout_session_updated` outbound webhook.
		 *
		 * @param string   $checkout_id Checkout id.
		 * @param WC_Order $order       Underlying order.
		 * @param array    $state       ACP-shaped session state.
		 * @param string   $provider_id Provider id (empty when none).
		 */
		do_action( 'redsys_acp_session_updated', $checkout_id, $order, $state, $provider_id );

		return $state;
	}

	/**
	 * Look up the provider id stored alongside a session, returning empty
	 * string when the sessions table is unavailable.
	 *
	 * @param string $checkout_id Checkout id.
	 * @return string
	 */
	private static function provider_id_for_session( string $checkout_id ): string {
		if ( '' === $checkout_id || ! class_exists( 'Redsys_ACP_Session_Store' ) ) {
			return '';
		}
		$row = Redsys_ACP_Session_Store::get_by_checkout_id( $checkout_id );
		if ( $row && isset( $row->provider_id ) ) {
			return (string) $row->provider_id;
		}
		return '';
	}

	/**
	 * Retrieves the status and totals for a given ACP checkout ID.
	 *
	 * @param string $checkout_id The ACP checkout ID.
	 * @return array Status and totals information for the checkout.
	 */
	public static function status( string $checkout_id ): array {
		$order_id = self::order_id_from_checkout_id( $checkout_id );
		if ( ! $order_id ) {
			return array(
				'status' => 'failed',
				'error'  => array(
					'code'    => 'not_found',
					'message' => 'Checkout not found',
				),
			);
		}
		$order = wc_get_order( $order_id );

		return self::to_acp_state( $order, self::selected_shipping_rate_id_from_order( $order ) );
	}

	/**
	 * Complete a checkout session.
	 *
	 * Until Redsys publishes Delegated Payment Tokens this method behaves as the
	 * Phase 5.A "Option A" fallback: when the session is ready for payment the
	 * agent receives a `requires_action` response carrying a signed redirect URL
	 * to the Redsys/Bizum HPP handoff (`/pay/acp/{checkout_id}?ts=&sig=`). The
	 * `payment_token` argument is reserved for the future Delegated flow and is
	 * silently ignored at the moment.
	 *
	 * @param string $checkout_id Checkout id.
	 * @param array  $payload     Request payload (e.g., delegated token in the future).
	 * @return WP_Error|array
	 */
	public static function complete( string $checkout_id, array $payload ) {
		$order_id = self::order_id_from_checkout_id( $checkout_id );
		if ( ! $order_id ) {
			return new WP_Error(
				'redsys_acp_not_found',
				__( 'Checkout not found.', 'woocommerce-redsys' ),
				array( 'status' => 404 )
			);
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return new WP_Error(
				'redsys_acp_not_found',
				__( 'Checkout not found.', 'woocommerce-redsys' ),
				array( 'status' => 404 )
			);
		}

		// Optional payment method hint from the agent (card|bizum) gets stored
		// so that the handoff renderer picks the right gateway.
		if ( ! empty( $payload['method'] ) && is_string( $payload['method'] ) ) {
			$method = sanitize_text_field( $payload['method'] );
			if ( in_array( $method, array( 'card', 'bizum' ), true ) ) {
				$order->update_meta_data( '_acp_payment_method', $method );
				$order->save();
			}
		}

		$selected_id = self::selected_shipping_rate_id_from_order( $order );
		$status      = self::derive_acp_status( $order, $selected_id );

		if ( 'ready_for_payment' !== $status ) {
			return new WP_Error(
				'redsys_acp_not_ready',
				__( 'Checkout session is not ready for payment.', 'woocommerce-redsys' ),
				array(
					'status'         => 400,
					'session_status' => $status,
				)
			);
		}

		/**
		 * Fires when an ACP checkout session has been handed off to the HPP.
		 *
		 * Used by the outbound webhook dispatcher (Fase 3) to enqueue a
		 * `checkout_session_completed` event for subscribed providers.
		 *
		 * @param string   $checkout_id ACP checkout id.
		 * @param WC_Order $order       Underlying WooCommerce order.
		 * @param array    $payload     Original request payload.
		 */
		do_action( 'redsys_acp_complete_handoff', $checkout_id, $order, $payload );

		return self::build_handoff_response( $checkout_id );
	}

	/**
	 * Build the `requires_action` payload that points the agent at the signed
	 * Redsys/Bizum HPP handoff URL.
	 *
	 * Extracted to a public helper so it can be exercised by unit tests without
	 * having to spin up a fully wired WC_Order, and so future endpoints (e.g. a
	 * `/payment/handoff` shortcut) can reuse the same shape.
	 *
	 * @param string $checkout_id ACP checkout id.
	 * @return array
	 */
	public static function build_handoff_response( string $checkout_id ): array {
		$handoff_url = '';
		if ( class_exists( 'Redsys_ACP_Payment_Delegation' ) ) {
			$handoff_url = Redsys_ACP_Payment_Delegation::build_signed_handoff_url( $checkout_id );
		}

		return array(
			'id'                    => $checkout_id,
			'checkout_id'           => $checkout_id,
			'status'                => 'requires_action',
			'action'                => array(
				'type' => 'redirect_to_url',
				'url'  => $handoff_url,
			),
			'external_checkout_url' => $handoff_url,
			'payment_provider'      => 'redsys',
		);
	}

	/**
	 * Cancel a checkout session (sets order to cancelled if exists).
	 *
	 * @param string $checkout_id Checkout id.
	 * @param array  $payload     Request payload (unused).
	 * @return array
	 */
	public static function cancel( string $checkout_id, array $payload ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$order_id = self::order_id_from_checkout_id( $checkout_id );
		if ( ! $order_id ) {
			return array(
				'status' => 'failed',
				'error'  => array(
					'code'    => 'not_found',
					'message' => 'Checkout not found',
				),
			);
		}
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$order->update_status( 'cancelled', 'Cancelled via ACP endpoint.' );
			$order->save();
		}
		if ( class_exists( 'Redsys_ACP_Session_Store' ) ) {
			Redsys_ACP_Session_Store::update_status( $checkout_id, 'canceled' );
		}
		return self::to_acp_state( $order, self::selected_shipping_rate_id_from_order( $order ) );
	}

	/**
	 * Retrieves the WooCommerce order ID associated with a given ACP checkout ID.
	 *
	 * @param string $checkout_id The ACP checkout ID.
	 * @return int The WooCommerce order ID, or 0 if not found.
	 */
	public static function order_id_from_checkout_id( string $checkout_id ): int {
		if ( '' === $checkout_id ) {
			return 0;
		}
		// Primary: custom sessions table (fast, primary-key lookup).
		if ( class_exists( 'Redsys_ACP_Session_Store' ) ) {
			$order_id = Redsys_ACP_Session_Store::order_id_for_checkout( $checkout_id );
			if ( $order_id > 0 ) {
				return $order_id;
			}
		}
		// Fallback: legacy meta_query lookup for orders created before the table existed.
		$orders = wc_get_orders(
			array(
				'limit'        => 1,
				'return'       => 'ids',
				'meta_key'     => '_acp_checkout_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'   => $checkout_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'meta_compare' => '=',
				'orderby'      => 'date',
				'order'        => 'DESC',
			)
		);
		return ! empty( $orders ) ? (int) $orders[0] : 0;
	}
}
