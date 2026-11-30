<?php
/**
 * UCP Capability: Cart.
 *
 * Implements the `dev.ucp.shopping.cart` capability per the upstream
 * UCP REST OpenAPI:
 *
 *   POST   /cart-sessions
 *   GET    /cart-sessions/{id}
 *   PUT    /cart-sessions/{id}              (full overwrite per spec)
 *
 * The cart is intentionally lighter than the checkout: no payment
 * handler block in the envelope (per spec), and persistence lives in
 * its own `wp_redsys_ucp_carts` table rather than spawning a draft
 * `WC_Order`. We only mint an order when the platform promotes the
 * cart to a checkout session by calling `POST /checkout-sessions`
 * with a `cart_id`.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Capability_Cart' ) ) :

	/**
	 * Class Redsys_UCP_Capability_Cart
	 */
	final class Redsys_UCP_Capability_Cart {

		const CANONICAL_NAMESPACE = 'redsys-ucp/v1';

		/**
		 * Default cart TTL (minutes). Overridable via
		 * `redsys_ucp_cart_ttl_minutes`.
		 *
		 * @var int
		 */
		const DEFAULT_TTL_MINUTES = 720;

		/**
		 * Register the REST routes for the cart capability.
		 *
		 * @return void
		 */
		public function register_routes(): void {
			$write_scope = Redsys_UCP_OAuth_Server::require_scope( 'commerce:cart:write' );
			$read_scope  = Redsys_UCP_OAuth_Server::require_scope( 'commerce:cart:read' );

			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/cart-sessions',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_cart' ),
					'permission_callback' => $write_scope,
				)
			);
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/cart-sessions/(?P<id>[A-Za-z0-9_\\-]+)',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_cart' ),
						'permission_callback' => $read_scope,
					),
					array(
						'methods'             => 'PUT',
						'callback'            => array( $this, 'update_cart' ),
						'permission_callback' => $write_scope,
					),
				)
			);
		}

		/**
		 * POST /cart-sessions: create a new cart from the inbound payload.
		 *
		 * @param WP_REST_Request $request Inbound request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function create_cart( WP_REST_Request $request ) {
			if ( ! Redsys_UCP_Installer::is_ucp_enabled() ) {
				return new WP_Error( 'ucp_disabled', 'UCP is disabled.', array( 'status' => 503 ) );
			}
			if ( ! Redsys_UCP_Installer::is_cart_capability_enabled() ) {
				return new WP_Error( 'capability_disabled', 'Cart capability is disabled.', array( 'status' => 503 ) );
			}

			$payload = $request->get_json_params();
			if ( ! is_array( $payload ) ) {
				$payload = array();
			}

			$cart_id     = 'ucp_cart_' . wp_generate_password( 24, false, false );
			$ttl_minutes = (int) apply_filters( 'redsys_ucp_cart_ttl_minutes', self::DEFAULT_TTL_MINUTES, $cart_id );
			$state       = self::build_state_from_payload( $cart_id, $payload );

			Redsys_UCP_Cart_Store::create( $cart_id, $state, $ttl_minutes );

			/**
			 * Fires after a UCP cart has been created.
			 *
			 * @param string $cart_id Cart id.
			 * @param array  $state   Cart state shipped on the response.
			 */
			do_action( 'redsys_ucp_cart_created', $cart_id, $state );

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( self::format_state( $cart_id, Redsys_UCP_Cart_Store::get( $cart_id ) ?? $state ), 'create_cart', $request ),
				201
			);
		}

		/**
		 * GET /cart-sessions/{id}.
		 *
		 * @param WP_REST_Request $request Inbound request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_cart( WP_REST_Request $request ) {
			$cart_id = (string) $request['id'];
			$row     = Redsys_UCP_Cart_Store::get( $cart_id );
			if ( null === $row ) {
				return new WP_Error( 'not_found', 'Cart not found.', array( 'status' => 404 ) );
			}
			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( self::format_state( $cart_id, $row ), 'get_cart', $request ),
				200
			);
		}

		/**
		 * PUT /cart-sessions/{id}: full overwrite per spec. The body
		 * replaces the cart's contents entirely (only metadata
		 * fields the body does not touch are preserved).
		 *
		 * @param WP_REST_Request $request Inbound request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function update_cart( WP_REST_Request $request ) {
			$cart_id = (string) $request['id'];
			$row     = Redsys_UCP_Cart_Store::get( $cart_id );
			if ( null === $row ) {
				return new WP_Error( 'not_found', 'Cart not found.', array( 'status' => 404 ) );
			}

			$payload = $request->get_json_params();
			if ( ! is_array( $payload ) ) {
				return new WP_Error( 'invalid_body', 'Body must be a JSON object.', array( 'status' => 400 ) );
			}

			$next = self::build_state_from_payload( $cart_id, $payload );
			Redsys_UCP_Cart_Store::update( $cart_id, $next );

			$updated = Redsys_UCP_Cart_Store::get( $cart_id ) ?? array_merge( $row, $next );

			/**
			 * Fires after a UCP cart has been updated.
			 *
			 * @param string $cart_id Cart id.
			 * @param array  $state   Cart state shipped on the response.
			 */
			do_action( 'redsys_ucp_cart_updated', $cart_id, $updated );

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( self::format_state( $cart_id, $updated ), 'update_cart', $request ),
				200
			);
		}

		/**
		 * Build a normalized state array from a UCP request body. Used
		 * both at create time and at PUT time. Unrecognized keys are
		 * dropped silently — the spec forbids reflecting back fields the
		 * server did not intend to honor.
		 *
		 * @param string $cart_id Cart id.
		 * @param array  $payload Inbound JSON body.
		 * @return array
		 */
		public static function build_state_from_payload( string $cart_id, array $payload ): array {
			$currency       = self::resolve_currency();
			$line_items     = self::normalize_line_items( $payload['line_items'] ?? array(), $currency );
			$totals         = self::compute_totals( $line_items, $currency, $payload );
			$customer_email = isset( $payload['customer_email'] ) && is_string( $payload['customer_email'] )
				? sanitize_email( $payload['customer_email'] )
				: ( isset( $payload['buyer']['email'] ) && is_string( $payload['buyer']['email'] )
					? sanitize_email( $payload['buyer']['email'] )
					: null );

			$state = array(
				'cart_id'        => $cart_id,
				'customer_email' => '' === (string) $customer_email ? null : $customer_email,
				'line_items'     => $line_items,
				'totals'         => $totals,
				'currency'       => strtoupper( $currency ),
			);

			if ( class_exists( 'Redsys_UCP_Extension_Discount' )
				&& Redsys_UCP_Installer::is_discount_extension_enabled() ) {
				$codes                      = Redsys_UCP_Extension_Discount::extract_codes( $payload );
				$state['discount_codes']    = $codes;
				$state['applied_discounts'] = Redsys_UCP_Extension_Discount::summarize_from_totals( $totals, $codes, $currency );
			}

			if ( class_exists( 'Redsys_UCP_Extension_Buyer_Consent' )
				&& Redsys_UCP_Installer::is_buyer_consent_extension_enabled() ) {
				$state['buyer_consents'] = Redsys_UCP_Extension_Buyer_Consent::extract_consents( $payload );
			}

			return $state;
		}

		/**
		 * Format a stored cart row into the JSON shape returned by the
		 * REST endpoints. The shape omits fields whose extension is
		 * disabled, so the wire output never advertises capabilities the
		 * envelope did not declare.
		 *
		 * @param string $cart_id Cart id.
		 * @param array  $row     Row coming out of Redsys_UCP_Cart_Store.
		 * @return array
		 */
		public static function format_state( string $cart_id, array $row ): array {
			$currency = isset( $row['currency'] ) && is_string( $row['currency'] ) && '' !== $row['currency']
				? (string) $row['currency']
				: self::resolve_currency();

			$state = array(
				'id'             => $cart_id,
				'status'         => isset( $row['promoted_session_id'] ) && '' !== (string) $row['promoted_session_id']
					? 'promoted'
					: 'active',
				'customer_email' => $row['customer_email'] ?? null,
				'line_items'     => isset( $row['line_items'] ) && is_array( $row['line_items'] )
					? $row['line_items']
					: array(),
				'totals'         => isset( $row['totals'] ) && is_array( $row['totals'] )
					? $row['totals']
					: array(),
				'currency'       => strtoupper( $currency ),
			);

			if ( class_exists( 'Redsys_UCP_Extension_Discount' )
				&& Redsys_UCP_Installer::is_discount_extension_enabled() ) {
				$state['discount_codes']    = isset( $row['discount_codes'] ) && is_array( $row['discount_codes'] )
					? $row['discount_codes']
					: array();
				$state['applied_discounts'] = isset( $row['applied_discounts'] ) && is_array( $row['applied_discounts'] )
					? $row['applied_discounts']
					: array();
			}

			if ( class_exists( 'Redsys_UCP_Extension_Buyer_Consent' )
				&& Redsys_UCP_Installer::is_buyer_consent_extension_enabled() ) {
				$state['buyer_consents'] = isset( $row['buyer_consents'] ) && is_array( $row['buyer_consents'] )
					? $row['buyer_consents']
					: array();
			}

			$state['expires_at']          = isset( $row['expires_at'] )
				? gmdate( 'Y-m-d\TH:i:s\Z', strtotime( (string) $row['expires_at'] ) )
				: gmdate( 'Y-m-d\TH:i:s\Z', time() + 3600 );
			$state['created_at']          = isset( $row['created_at'] )
				? gmdate( 'Y-m-d\TH:i:s\Z', strtotime( (string) $row['created_at'] ) )
				: gmdate( 'Y-m-d\TH:i:s\Z' );
			$state['updated_at']          = isset( $row['updated_at'] )
				? gmdate( 'Y-m-d\TH:i:s\Z', strtotime( (string) $row['updated_at'] ) )
				: gmdate( 'Y-m-d\TH:i:s\Z' );
			$state['promoted_session_id'] = isset( $row['promoted_session_id'] ) && '' !== (string) $row['promoted_session_id']
				? (string) $row['promoted_session_id']
				: null;

			return $state;
		}

		/**
		 * Normalize line items submitted by the platform. We trust the
		 * platform-supplied unit prices because the cart capability is by
		 * design a thin "what would this look like" surface — totals are
		 * recomputed from the line item amounts the platform sent.
		 *
		 * @param array  $items    Raw items.
		 * @param string $currency Currency.
		 * @return array<int,array>
		 */
		private static function normalize_line_items( $items, string $currency ): array {
			if ( ! is_array( $items ) ) {
				return array();
			}
			$out = array();
			foreach ( $items as $index => $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$product_id  = isset( $item['product_id'] ) ? (string) $item['product_id'] : '';
				$variant_id  = isset( $item['variant_id'] ) ? (string) $item['variant_id'] : null;
				$quantity    = isset( $item['quantity'] ) ? max( 1, (int) $item['quantity'] ) : 1;
				$unit_amount = self::amount_from_input( $item['unit_amount'] ?? null, $currency );
				$line_id     = isset( $item['id'] ) && is_string( $item['id'] ) && '' !== $item['id']
					? sanitize_text_field( $item['id'] )
					: 'li_' . wp_generate_password( 12, false, false );
				$total       = array(
					'value'    => $unit_amount['value'] * $quantity,
					'currency' => $unit_amount['currency'],
				);
				$out[]       = array(
					'id'           => $line_id,
					'product_id'   => $product_id,
					'variant_id'   => $variant_id,
					'quantity'     => $quantity,
					'unit_amount'  => $unit_amount,
					'total_amount' => $total,
				);
				unset( $index );
			}
			return $out;
		}

		/**
		 * Normalize an amount field coming from the platform. Accepts the
		 * canonical `{value:int, currency:string}` shape, an integer in
		 * minor units, or a numeric major-units value. Falls back to zero.
		 *
		 * @param mixed  $input    Raw amount.
		 * @param string $currency Currency to apply when none provided.
		 * @return array
		 */
		private static function amount_from_input( $input, string $currency ): array {
			$out_currency = strtoupper( $currency );
			if ( is_array( $input ) ) {
				$value    = isset( $input['value'] ) ? (int) $input['value'] : 0;
				$currency = isset( $input['currency'] ) && is_string( $input['currency'] ) && '' !== $input['currency']
					? strtoupper( sanitize_text_field( $input['currency'] ) )
					: $out_currency;
				return array(
					'value'    => $value,
					'currency' => $currency,
				);
			}
			if ( is_int( $input ) ) {
				return array(
					'value'    => $input,
					'currency' => $out_currency,
				);
			}
			if ( is_numeric( $input ) ) {
				$decimals = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
				$factor   = (int) pow( 10, max( 0, $decimals ) );
				return array(
					'value'    => (int) round( ( (float) $input ) * $factor ),
					'currency' => $out_currency,
				);
			}
			return array(
				'value'    => 0,
				'currency' => $out_currency,
			);
		}

		/**
		 * Compute the cart totals from the normalized line items. The cart
		 * capability does NOT levy taxes or shipping by itself; if the
		 * platform wants those it has to promote the cart to a checkout
		 * session where the merchant's WooCommerce tax/shipping engines
		 * apply. Discounts are subtracted only when the discount
		 * extension is active and the platform supplied codes.
		 *
		 * @param array  $line_items Normalized line items.
		 * @param string $currency   Currency.
		 * @param array  $payload    Original request body (for explicit overrides).
		 * @return array
		 */
		private static function compute_totals( array $line_items, string $currency, array $payload ): array {
			$out_currency = strtoupper( $currency );
			$subtotal     = 0;
			foreach ( $line_items as $line ) {
				if ( isset( $line['total_amount']['value'] ) ) {
					$subtotal += (int) $line['total_amount']['value'];
				}
			}

			$discount = 0;
			if ( isset( $payload['discount_amount'] ) ) {
				$amount   = self::amount_from_input( $payload['discount_amount'], $currency );
				$discount = (int) $amount['value'];
			}

			$total = max( 0, $subtotal - $discount );

			return array(
				'subtotal' => array(
					'value'    => $subtotal,
					'currency' => $out_currency,
				),
				'discount' => array(
					'value'    => $discount,
					'currency' => $out_currency,
				),
				'total'    => array(
					'value'    => $total,
					'currency' => $out_currency,
				),
			);
		}

		/**
		 * Resolve the active store currency. Falls back to EUR when the
		 * WooCommerce helper is unavailable (which only happens in unit
		 * tests, not in production).
		 *
		 * @return string
		 */
		private static function resolve_currency(): string {
			if ( function_exists( 'get_woocommerce_currency' ) ) {
				$currency = (string) get_woocommerce_currency();
				if ( '' !== $currency ) {
					return strtoupper( $currency );
				}
			}
			return 'EUR';
		}
	}

endif;
