<?php
/**
 * UCP Capability: Checkout.
 *
 * Implements two REST surfaces for the same handlers:
 *
 * Canonical UCP paths (`redsys-ucp/v1`, per upstream OpenAPI):
 *   POST   /checkout-sessions
 *   GET    /checkout-sessions/{id}
 *   PUT    /checkout-sessions/{id}              (RFC 7396 JSON Merge Patch body)
 *   POST   /checkout-sessions/{id}/complete
 *   POST   /checkout-sessions/{id}/cancel
 *
 * Legacy plugin paths (`redsys-ucp/checkout/v1`, kept for back-compat with the
 * pre-31.0.0 routing — to be removed in v32.0.0):
 *   POST   /sessions
 *   GET    /sessions/{id}
 *   PATCH  /sessions/{id}
 *   POST   /sessions/{id}/complete
 *   POST   /sessions/{id}/cancel
 *
 * The adapter normalizes incoming UCP payloads into the internal shape used by
 * `Redsys_Commerce_Checkout_Mapper`, then formats the response according to the
 * UCP CheckoutSession schema (amounts as `{value, currency}`, escalation as a
 * first-class block, etc.) wrapped in the canonical UCP response envelope.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Capability_Checkout' ) ) :

	/**
	 * Class Redsys_UCP_Capability_Checkout
	 */
	final class Redsys_UCP_Capability_Checkout {

		const NAMESPACE           = 'redsys-ucp/checkout/v1';
		const CANONICAL_NAMESPACE = 'redsys-ucp/v1';

		/**
		 * Register the REST routes.
		 *
		 * Two URL surfaces, identical handlers:
		 *
		 *   1. Canonical UCP paths under `redsys-ucp/v1` matching the
		 *      upstream OpenAPI (`/checkout-sessions`). The spec uses `PUT`
		 *      (not `PATCH`) for partial updates with merge-patch semantics
		 *      — we honor that on the canonical route and keep `PATCH` on
		 *      the legacy route.
		 *   2. Legacy paths under `redsys-ucp/checkout/v1` (`/sessions`)
		 *      kept for back-compat with anything that already integrated
		 *      against the pre-31.0.0 routing. To be removed in v32.0.0.
		 *
		 * @return void
		 */
		public function register_routes(): void {
			$write_scope = Redsys_UCP_OAuth_Server::require_scope( 'commerce:checkout:write' );
			$read_scope  = Redsys_UCP_OAuth_Server::require_scope( 'commerce:checkout:read' );

			// Canonical UCP routes.
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/checkout-sessions',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_session' ),
					'permission_callback' => $write_scope,
				)
			);
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/checkout-sessions/(?P<id>[A-Za-z0-9_\\-]+)',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_session' ),
						'permission_callback' => $read_scope,
					),
					array(
						'methods'             => 'PUT',
						'callback'            => array( $this, 'patch_session' ),
						'permission_callback' => $write_scope,
					),
				)
			);
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/checkout-sessions/(?P<id>[A-Za-z0-9_\\-]+)/complete',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'complete_session' ),
					'permission_callback' => $write_scope,
				)
			);
			register_rest_route(
				self::CANONICAL_NAMESPACE,
				'/checkout-sessions/(?P<id>[A-Za-z0-9_\\-]+)/cancel',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'cancel_session' ),
					'permission_callback' => $write_scope,
				)
			);

			// Legacy routes (back-compat).
			register_rest_route(
				self::NAMESPACE,
				'/sessions',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_session' ),
					'permission_callback' => $write_scope,
				)
			);

			register_rest_route(
				self::NAMESPACE,
				'/sessions/(?P<id>[A-Za-z0-9_\\-]+)',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_session' ),
						'permission_callback' => $read_scope,
					),
					array(
						'methods'             => 'PATCH',
						'callback'            => array( $this, 'patch_session' ),
						'permission_callback' => $write_scope,
					),
				)
			);

			register_rest_route(
				self::NAMESPACE,
				'/sessions/(?P<id>[A-Za-z0-9_\\-]+)/complete',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'complete_session' ),
					'permission_callback' => $write_scope,
				)
			);

			register_rest_route(
				self::NAMESPACE,
				'/sessions/(?P<id>[A-Za-z0-9_\\-]+)/cancel',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'cancel_session' ),
					'permission_callback' => $write_scope,
				)
			);
		}

		/**
		 * POST /sessions: create a new UCP checkout session.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function create_session( WP_REST_Request $request ) {
			if ( ! Redsys_UCP_Installer::is_ucp_enabled() ) {
				return new WP_Error( 'ucp_disabled', 'UCP is disabled.', array( 'status' => 503 ) );
			}
			if ( 'yes' !== get_option( Redsys_UCP_Installer::CAP_CHECKOUT_OPTION, 'yes' ) ) {
				return new WP_Error( 'capability_disabled', 'Checkout capability is disabled.', array( 'status' => 503 ) );
			}

			$payload = $request->get_json_params();
			if ( ! is_array( $payload ) ) {
				$payload = array();
			}

			// Cart → Checkout promotion: when the platform passes `cart_id`,
			// hydrate the draft order from the stored cart instead of from
			// the inline payload. Idempotent — replaying the call returns
			// the same checkout session id by short-circuiting on the
			// promoted_session_id column.
			$cart_payload = null;
			$cart_id      = isset( $payload['cart_id'] ) && is_string( $payload['cart_id'] )
				? sanitize_text_field( $payload['cart_id'] )
				: '';
			if ( '' !== $cart_id && class_exists( 'Redsys_UCP_Cart_Store' ) ) {
				$cart_row = Redsys_UCP_Cart_Store::get( $cart_id );
				if ( null === $cart_row ) {
					return new WP_Error(
						'cart_not_found',
						'Referenced cart does not exist or has expired.',
						array( 'status' => 404 )
					);
				}
				$promoted_id = isset( $cart_row['promoted_session_id'] ) ? (string) $cart_row['promoted_session_id'] : '';
				if ( '' !== $promoted_id ) {
					return new WP_Error(
						'cart_already_promoted',
						'Cart has already been promoted to a checkout session.',
						array(
							'status'     => 409,
							'session_id' => $promoted_id,
						)
					);
				}
				$cart_payload = self::payload_from_cart_row( $cart_row, $payload );
				$payload      = $cart_payload;
			}

			$normalized = self::normalize_payload( $payload );
			$order      = Redsys_Commerce_Checkout_Mapper::create_draft_order( $normalized );

			$selected_fulfillment = '';
			if ( class_exists( 'Redsys_UCP_Extension_Fulfillment' ) ) {
				$selected_fulfillment = (string) Redsys_UCP_Extension_Fulfillment::extract_selected_id( $payload );
			} elseif ( ! empty( $payload['fulfillment_option_id'] ) && is_string( $payload['fulfillment_option_id'] ) ) {
				$selected_fulfillment = sanitize_text_field( $payload['fulfillment_option_id'] );
			}
			if ( '' !== $selected_fulfillment ) {
				Redsys_Commerce_Checkout_Mapper::apply_shipping_rate( $order, $selected_fulfillment );
			}

			// Discount codes (extension `dev.ucp.shopping.discount`).
			if ( class_exists( 'Redsys_UCP_Extension_Discount' )
				&& Redsys_UCP_Installer::is_discount_extension_enabled() ) {
				$codes = Redsys_UCP_Extension_Discount::extract_codes( $payload );
				if ( ! empty( $codes ) ) {
					Redsys_UCP_Extension_Discount::apply_to_order( $order, $codes, (string) $order->get_currency() );
				}
			}

			// Buyer consents (extension `dev.ucp.shopping.buyer_consent`).
			if ( class_exists( 'Redsys_UCP_Extension_Buyer_Consent' )
				&& Redsys_UCP_Installer::is_buyer_consent_extension_enabled() ) {
				$consents = Redsys_UCP_Extension_Buyer_Consent::extract_consents( $payload );
				$order->update_meta_data( '_ucp_consents', $consents );
			}

			$order->calculate_totals( true );

			$session_id = 'ucp_chk_' . wp_generate_password( 24, false, false );
			$order->update_meta_data( '_ucp_session_id', $session_id );
			if ( '' !== $cart_id ) {
				$order->update_meta_data( '_ucp_cart_id', $cart_id );
			}
			$order->save();

			$client_id = (string) $request->get_param( '_oauth_client_id' );
			$user_id   = (int) $request->get_param( '_oauth_user_id' );
			$ttl       = (int) apply_filters( 'redsys_ucp_session_ttl_minutes', 60, $session_id, $order );

			Redsys_UCP_Session_Store::create( $session_id, (int) $order->get_id(), '' === $client_id ? null : $client_id, $user_id > 0 ? $user_id : null, $ttl );

			if ( '' !== $cart_id && class_exists( 'Redsys_UCP_Cart_Store' ) ) {
				Redsys_UCP_Cart_Store::mark_promoted( $cart_id, $session_id );
			}

			$state = self::format_state( $order, $session_id );

			/**
			 * Fires after a UCP session has been created and persisted.
			 *
			 * @param string   $session_id Session id.
			 * @param WC_Order $order      Underlying order.
			 * @param array    $state      UCP-shaped session state.
			 * @param string   $client_id  OAuth client id (may be empty).
			 */
			do_action( 'redsys_ucp_session_created', $session_id, $order, $state, $client_id );

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( $state, 'create_checkout', $request ),
				201
			);
		}

		/**
		 * GET /sessions/{id}: fetch a session.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function get_session( WP_REST_Request $request ) {
			$session_id = (string) $request['id'];
			$order      = self::resolve_order( $session_id );
			if ( null === $order ) {
				return new WP_Error( 'not_found', 'Session not found.', array( 'status' => 404 ) );
			}
			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( self::format_state( $order, $session_id ), 'get_checkout', $request ),
				200
			);
		}

		/**
		 * PATCH /sessions/{id}: apply RFC 7396 JSON Merge Patch.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function patch_session( WP_REST_Request $request ) {
			$session_id = (string) $request['id'];
			$order      = self::resolve_order( $session_id );
			if ( null === $order ) {
				return new WP_Error( 'not_found', 'Session not found.', array( 'status' => 404 ) );
			}

			$patch = $request->get_json_params();
			if ( ! is_array( $patch ) ) {
				return new WP_Error( 'invalid_patch', 'Body must be a JSON object.', array( 'status' => 400 ) );
			}

			if ( array_key_exists( 'buyer', $patch ) || array_key_exists( 'billing_address', $patch ) ) {
				$billing = self::normalize_address( isset( $patch['billing_address'] ) ? (array) $patch['billing_address'] : array() );
				$buyer   = self::normalize_buyer( isset( $patch['buyer'] ) ? (array) $patch['buyer'] : array() );
				$billing = array_merge( $buyer, $billing );
				if ( ! empty( $billing ) ) {
					Redsys_Commerce_Checkout_Mapper::apply_billing( $order, $billing );
				}
			}
			if ( array_key_exists( 'shipping_address', $patch ) ) {
				$shipping = self::normalize_address( (array) $patch['shipping_address'] );
				if ( ! empty( $shipping ) ) {
					Redsys_Commerce_Checkout_Mapper::apply_shipping( $order, $shipping );
				}
			}
			if ( array_key_exists( 'line_items', $patch ) && is_array( $patch['line_items'] ) ) {
				foreach ( $order->get_items() as $item_id => $existing ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
					$order->remove_item( $item_id );
				}
				$items = self::normalize_line_items( $patch['line_items'] );
				if ( ! empty( $items ) ) {
					Redsys_Commerce_Checkout_Mapper::apply_line_items( $order, $items );
				}
			}
			$selected_fulfillment_patch = '';
			if ( class_exists( 'Redsys_UCP_Extension_Fulfillment' ) ) {
				$selected_fulfillment_patch = (string) Redsys_UCP_Extension_Fulfillment::extract_selected_id( $patch );
			} elseif ( array_key_exists( 'fulfillment_option_id', $patch ) && is_string( $patch['fulfillment_option_id'] ) ) {
				$selected_fulfillment_patch = sanitize_text_field( $patch['fulfillment_option_id'] );
			}
			if ( '' !== $selected_fulfillment_patch ) {
				Redsys_Commerce_Checkout_Mapper::apply_shipping_rate( $order, $selected_fulfillment_patch );
			}
			if ( array_key_exists( 'payment', $patch ) && is_array( $patch['payment'] ) ) {
				$instrument = isset( $patch['payment']['selected_instrument'] ) ? sanitize_text_field( (string) $patch['payment']['selected_instrument'] ) : '';
				if ( in_array( $instrument, array( 'card', 'bizum' ), true ) ) {
					$order->update_meta_data( '_ucp_payment_method', $instrument );
				}
			}

			// `discount_codes[]` on a PATCH replaces the active set per the
			// PUT / merge-patch semantics in the spec. Coupons not present
			// in the new list are removed before the new list is applied,
			// so a PATCH with `discount_codes: []` clears all coupons.
			if ( array_key_exists( 'discount_codes', $patch )
				&& class_exists( 'Redsys_UCP_Extension_Discount' )
				&& Redsys_UCP_Installer::is_discount_extension_enabled() ) {
				$next_codes = Redsys_UCP_Extension_Discount::extract_codes( $patch );
				$next_lower = array_map( 'strtolower', $next_codes );
				$existing   = method_exists( $order, 'get_coupon_codes' ) ? (array) $order->get_coupon_codes() : array();
				foreach ( $existing as $existing_code ) {
					if ( ! in_array( strtolower( (string) $existing_code ), $next_lower, true )
						&& method_exists( $order, 'remove_coupon' ) ) {
						$order->remove_coupon( (string) $existing_code );
					}
				}
				if ( ! empty( $next_codes ) ) {
					Redsys_UCP_Extension_Discount::apply_to_order( $order, $next_codes, (string) $order->get_currency() );
				}
			}

			// `consents[]` on a PATCH MERGES with previously-captured
			// consents — the buyer cannot revoke consent in-flight.
			// New entries replace prior records of the same `kind`.
			if ( array_key_exists( 'consents', $patch )
				&& class_exists( 'Redsys_UCP_Extension_Buyer_Consent' )
				&& Redsys_UCP_Installer::is_buyer_consent_extension_enabled() ) {
				$incoming = Redsys_UCP_Extension_Buyer_Consent::extract_consents( $patch );
				$existing = (array) $order->get_meta( '_ucp_consents', true );
				$merged   = self::merge_consents( is_array( $existing ) ? $existing : array(), $incoming );
				$order->update_meta_data( '_ucp_consents', $merged );
			}

			$order->calculate_totals( true );
			$order->save();

			$state = self::format_state( $order, $session_id );

			/**
			 * Fires after a UCP session has been patched.
			 *
			 * @param string   $session_id Session id.
			 * @param WC_Order $order      Underlying order.
			 * @param array    $state      UCP-shaped session state.
			 * @param string   $client_id  OAuth client id (may be empty).
			 */
			do_action( 'redsys_ucp_session_updated', $session_id, $order, $state, (string) $request->get_param( '_oauth_client_id' ) );

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( $state, 'update_checkout', $request ),
				200
			);
		}

		/**
		 * POST /sessions/{id}/complete: hand off to the HPP via escalation.
		 *
		 * Until Redsys publishes Delegated Payment Tokens, complete returns
		 * `requires_escalation` with a signed `continue_url`.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function complete_session( WP_REST_Request $request ) {
			$session_id = (string) $request['id'];
			$order      = self::resolve_order( $session_id );
			if ( null === $order ) {
				return new WP_Error( 'not_found', 'Session not found.', array( 'status' => 404 ) );
			}

			$payload = $request->get_json_params();
			if ( is_array( $payload ) && ! empty( $payload['payment']['selected_instrument'] ) ) {
				$instrument = sanitize_text_field( (string) $payload['payment']['selected_instrument'] );
				if ( in_array( $instrument, array( 'card', 'bizum' ), true ) ) {
					$order->update_meta_data( '_ucp_payment_method', $instrument );
				}
			}

			$status = Redsys_UCP_State_Machine::derive_status( $order );
			if ( 'ready_for_complete' !== $status ) {
				return new WP_Error(
					'not_ready',
					'Session is not ready to complete.',
					array(
						'status'         => 400,
						'session_status' => $status,
					)
				);
			}

			// AP2 mandate gate: when the extension is enabled, an inbound
			// `ap2.checkout_mandate` is mandatory and must verify against
			// the agent's published JWK before we mark the order awaiting
			// payment. Failure short-circuits with the spec-defined error
			// code so the platform UI can surface the cause.
			if ( class_exists( 'Redsys_UCP_Extension_AP2_Mandate' ) && Redsys_UCP_Extension_AP2_Mandate::is_enabled() ) {
				$mandate = Redsys_UCP_Extension_AP2_Mandate::extract_mandate( is_array( $payload ) ? $payload : array() );
				$check   = Redsys_UCP_Extension_AP2_Mandate::verify_mandate( $mandate );
				if ( is_wp_error( $check ) ) {
					$code = (string) $check->get_error_code();
					return new WP_Error(
						$code,
						$check->get_error_message(),
						array(
							'status'   => 'mandate_required' === $code ? 400 : 422,
							'messages' => array( Redsys_UCP_Extension_AP2_Mandate::build_message( $code, $check->get_error_message() ) ),
						)
					);
				}
				$order->update_meta_data( '_ucp_ap2_mandate', $mandate );
			}

			// Buyer-consent gate: when the extension is enabled, every
			// required consent kind MUST be present in the order's
			// captured consent block before we hand off to the HPP. Only
			// runs at complete time — create / patch tolerate incomplete
			// consent so the platform can build up the checkout
			// progressively.
			if ( class_exists( 'Redsys_UCP_Extension_Buyer_Consent' )
				&& Redsys_UCP_Installer::is_buyer_consent_extension_enabled() ) {
				// Allow the platform to attach late consents on the same
				// `complete` call so a single round-trip is enough.
				if ( is_array( $payload ) ) {
					$incoming = Redsys_UCP_Extension_Buyer_Consent::extract_consents( $payload );
					if ( ! empty( $incoming ) ) {
						$prior  = (array) $order->get_meta( '_ucp_consents', true );
						$merged = self::merge_consents( is_array( $prior ) ? $prior : array(), $incoming );
						$order->update_meta_data( '_ucp_consents', $merged );
					}
				}
				$captured = (array) $order->get_meta( '_ucp_consents', true );
				$missing  = Redsys_UCP_Extension_Buyer_Consent::missing_required( is_array( $captured ) ? $captured : array() );
				if ( ! empty( $missing ) ) {
					$message = __( 'Required buyer consents are missing.', 'woocommerce-redsys' );
					return new WP_Error(
						'consent_required',
						$message,
						array(
							'status'   => 400,
							'data'     => array( 'missing' => array_values( $missing ) ),
							'messages' => array(
								array(
									'type'     => 'error',
									'code'     => 'consent_required',
									'severity' => 'requires_buyer_review',
									'text'     => $message,
									'data'     => array( 'missing' => array_values( $missing ) ),
								),
							),
						)
					);
				}
			}

			$order->update_meta_data( '_ucp_awaiting_external_payment', '1' );
			$order->save();

			/**
			 * Fires when a UCP session has been escalated to the HPP.
			 *
			 * @param string   $session_id Session id.
			 * @param WC_Order $order      Underlying order.
			 * @param array    $payload    Original request payload.
			 */
			do_action( 'redsys_ucp_complete_handoff', $session_id, $order, is_array( $payload ) ? $payload : array() );

			$state = self::format_state( $order, $session_id );
			if ( class_exists( 'Redsys_UCP_Extension_AP2_Mandate' ) && Redsys_UCP_Extension_AP2_Mandate::is_enabled() ) {
				$state = Redsys_UCP_Extension_AP2_Mandate::sign_response( $state );
			}

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( $state, 'complete_checkout', $request ),
				200
			);
		}

		/**
		 * POST /sessions/{id}/cancel.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function cancel_session( WP_REST_Request $request ) {
			$session_id = (string) $request['id'];
			$order      = self::resolve_order( $session_id );
			if ( null === $order ) {
				return new WP_Error( 'not_found', 'Session not found.', array( 'status' => 404 ) );
			}

			if ( $order->get_status() !== 'cancelled' ) {
				$order->update_status( 'cancelled', 'Cancelled via UCP.' );
				$order->save();
			}
			Redsys_UCP_Session_Store::update_status( $session_id, 'canceled' );

			$state = self::format_state( $order, $session_id );

			/**
			 * Fires when a UCP session has been canceled.
			 *
			 * @param string   $session_id  Session id.
			 * @param string   $new_status  Mapped UCP status (always `canceled`).
			 * @param WC_Order $order       Underlying order.
			 * @param string   $old_status  Previous WC status.
			 */
			do_action( 'redsys_ucp_session_status_changed', $session_id, 'canceled', $order, '' );

			return new WP_REST_Response(
				Redsys_UCP_Response_Envelope::wrap( $state, 'cancel_checkout', $request ),
				200
			);
		}

		/* Helpers. */

		/**
		 * Project a stored cart row into an inbound checkout payload shape.
		 * Inline payload keys take precedence over cart-derived ones so the
		 * platform can override individual fields (e.g. force a specific
		 * `buyer.email`) on the same `POST /checkout-sessions` call that
		 * promotes the cart.
		 *
		 * @param array $cart_row       Hydrated cart row.
		 * @param array $inline_payload Payload that came on the request.
		 * @return array
		 */
		private static function payload_from_cart_row( array $cart_row, array $inline_payload ): array {
			$out = array();

			if ( ! empty( $cart_row['line_items'] ) && is_array( $cart_row['line_items'] ) ) {
				$projected = array();
				foreach ( $cart_row['line_items'] as $line ) {
					if ( ! is_array( $line ) ) {
						continue;
					}
					$projected[] = array(
						'product_id' => isset( $line['product_id'] ) ? $line['product_id'] : 0,
						'variant_id' => isset( $line['variant_id'] ) ? $line['variant_id'] : 0,
						'quantity'   => isset( $line['quantity'] ) ? (int) $line['quantity'] : 1,
					);
				}
				if ( ! empty( $projected ) ) {
					$out['line_items'] = $projected;
				}
			}
			if ( ! empty( $cart_row['discount_codes'] ) && is_array( $cart_row['discount_codes'] ) ) {
				$out['discount_codes'] = $cart_row['discount_codes'];
			}
			if ( ! empty( $cart_row['selected_fulfillment_option_id'] ) ) {
				$out['selected_fulfillment_option_id'] = (string) $cart_row['selected_fulfillment_option_id'];
			}
			if ( ! empty( $cart_row['buyer_consents'] ) && is_array( $cart_row['buyer_consents'] ) ) {
				$out['consents'] = $cart_row['buyer_consents'];
			}
			if ( ! empty( $cart_row['customer_email'] ) ) {
				$out['buyer'] = array( 'email' => (string) $cart_row['customer_email'] );
			}

			// Inline payload wins on a per-key basis. `cart_id` itself is
			// stripped because the downstream normalize_payload does not
			// know it.
			foreach ( $inline_payload as $key => $value ) {
				if ( 'cart_id' === $key ) {
					continue;
				}
				$out[ $key ] = $value;
			}
			if ( isset( $out['buyer'] ) && is_array( $out['buyer'] )
				&& isset( $cart_row['customer_email'] ) && '' !== (string) $cart_row['customer_email']
				&& empty( $out['buyer']['email'] ) ) {
				$out['buyer']['email'] = (string) $cart_row['customer_email'];
			}
			return $out;
		}

		/**
		 * Merge incoming consents into the previously-captured set. New
		 * entries replace any prior record sharing the same `kind`; existing
		 * kinds the platform did not re-send are preserved (the buyer
		 * cannot revoke consent in-flight).
		 *
		 * @param array $existing Prior consent records.
		 * @param array $incoming Newly-submitted records.
		 * @return array
		 */
		private static function merge_consents( array $existing, array $incoming ): array {
			$by_kind = array();
			foreach ( $existing as $entry ) {
				if ( is_array( $entry ) && ! empty( $entry['kind'] ) && is_string( $entry['kind'] ) ) {
					$by_kind[ $entry['kind'] ] = $entry;
				}
			}
			foreach ( $incoming as $entry ) {
				if ( is_array( $entry ) && ! empty( $entry['kind'] ) && is_string( $entry['kind'] ) ) {
					$by_kind[ $entry['kind'] ] = $entry;
				}
			}
			return array_values( $by_kind );
		}

		/**
		 * Resolve a session id to a WC_Order. Returns null when no order can
		 * be found (either because the session id is unknown or because the
		 * underlying order was deleted).
		 *
		 * @param string $session_id Session id.
		 * @return WC_Order|null
		 */
		private static function resolve_order( string $session_id ): ?WC_Order {
			$order_id = Redsys_UCP_Session_Store::order_id_for_session( $session_id );
			if ( $order_id <= 0 ) {
				return null;
			}
			$order = wc_get_order( $order_id );
			return $order instanceof WC_Order ? $order : null;
		}

		/**
		 * Normalize a UCP request body into the internal shape used by the
		 * shared mapper.
		 *
		 * @param array $payload UCP payload.
		 * @return array
		 */
		private static function normalize_payload( array $payload ): array {
			$out = array();
			if ( ! empty( $payload['line_items'] ) && is_array( $payload['line_items'] ) ) {
				$out['items'] = self::normalize_line_items( $payload['line_items'] );
			}
			$buyer   = self::normalize_buyer( isset( $payload['buyer'] ) && is_array( $payload['buyer'] ) ? $payload['buyer'] : array() );
			$billing = self::normalize_address( isset( $payload['billing_address'] ) && is_array( $payload['billing_address'] ) ? $payload['billing_address'] : array() );
			$billing = array_merge( $buyer, $billing );
			if ( ! empty( $billing ) ) {
				$out['billing'] = $billing;
			}
			$shipping = self::normalize_address( isset( $payload['shipping_address'] ) && is_array( $payload['shipping_address'] ) ? $payload['shipping_address'] : array() );
			if ( ! empty( $shipping ) ) {
				$out['shipping'] = $shipping;
			}
			return $out;
		}

		/**
		 * Convert UCP `line_items` into the internal item shape.
		 *
		 * @param array $items Raw items.
		 * @return array
		 */
		private static function normalize_line_items( array $items ): array {
			$out = array();
			foreach ( $items as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$out[] = array(
					'product_id' => isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0,
					'variant_id' => isset( $item['variant_id'] ) ? absint( $item['variant_id'] ) : 0,
					'quantity'   => isset( $item['quantity'] ) ? max( 1, absint( $item['quantity'] ) ) : 1,
				);
			}
			return $out;
		}

		/**
		 * Normalize the `buyer` block into address-compatible fields.
		 *
		 * @param array $buyer UCP buyer data.
		 * @return array
		 */
		private static function normalize_buyer( array $buyer ): array {
			$out = array();
			if ( ! empty( $buyer['email'] ) ) {
				$out['email'] = sanitize_email( (string) $buyer['email'] );
			}
			if ( ! empty( $buyer['phone'] ) ) {
				$out['phone'] = sanitize_text_field( (string) $buyer['phone'] );
			}
			if ( isset( $buyer['name'] ) && is_array( $buyer['name'] ) ) {
				if ( ! empty( $buyer['name']['given'] ) ) {
					$out['first_name'] = sanitize_text_field( (string) $buyer['name']['given'] );
				}
				if ( ! empty( $buyer['name']['family'] ) ) {
					$out['last_name'] = sanitize_text_field( (string) $buyer['name']['family'] );
				}
			}
			return $out;
		}

		/**
		 * Convert a UCP address block to the internal shape.
		 *
		 * @param array $addr Raw address.
		 * @return array
		 */
		private static function normalize_address( array $addr ): array {
			$out = array();
			if ( ! empty( $addr['name'] ) ) {
				$parts             = preg_split( '/\s+/', trim( (string) $addr['name'] ), 2 );
				$out['first_name'] = sanitize_text_field( $parts[0] ?? '' );
				$out['last_name']  = sanitize_text_field( $parts[1] ?? '' );
			}
			$map = array(
				'line1'       => 'address_1',
				'line2'       => 'address_2',
				'city'        => 'city',
				'state'       => 'state',
				'postal_code' => 'postcode',
				'country'     => 'country',
				'company'     => 'company',
			);
			foreach ( $map as $src => $dst ) {
				if ( ! empty( $addr[ $src ] ) ) {
					$value = sanitize_text_field( (string) $addr[ $src ] );
					if ( 'country' === $dst ) {
						$value = strtoupper( $value );
					}
					$out[ $dst ] = $value;
				}
			}
			return $out;
		}

		/**
		 * Format a WC_Order as a UCP CheckoutSession.
		 *
		 * @param WC_Order $order      Order.
		 * @param string   $session_id Session id.
		 * @return array
		 */
		public static function format_state( WC_Order $order, string $session_id ): array {
			$currency = (string) $order->get_currency();

			$line_items = array();
			foreach ( $order->get_items() as $item_id => $item ) {
				/**
				 * Iterate items.
				 *
				 * @var WC_Order_Item_Product $item
				 */
				$product = method_exists( $item, 'get_product' ) ? $item->get_product() : null;

				$qty   = (int) $item->get_quantity();
				$total = (float) $item->get_total() + (float) $item->get_total_tax();
				$unit  = $qty > 0 ? $total / max( 1, $qty ) : $total;

				$line_items[] = array(
					'id'           => 'li_' . (string) $item_id,
					'product_id'   => $product ? (string) $product->get_id() : (string) $item_id,
					'variant_id'   => $product && $product->is_type( 'variation' ) ? (string) $product->get_id() : null,
					'quantity'     => $qty,
					'unit_amount'  => self::amount( $unit, $currency ),
					'total_amount' => self::amount( $total, $currency ),
				);
			}

			$fulfillment_options = array();
			$quotes              = Redsys_Commerce_Shipping_Quoter::quote( $order );
			foreach ( $quotes as $quote ) {
				$fulfillment_options[] = array(
					'id'     => (string) $quote['id'],
					'type'   => 'shipping',
					'label'  => (string) $quote['label'],
					'amount' => self::amount( (float) $quote['total'], $currency ),
				);
			}

			$selected_id = Redsys_Commerce_Checkout_Mapper::selected_shipping_rate_id( $order );

			$totals = array(
				'subtotal' => self::amount( (float) $order->get_subtotal(), $currency ),
				'shipping' => self::amount( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), $currency ),
				'tax'      => self::amount( (float) $order->get_total_tax(), $currency ),
				'discount' => self::amount( (float) $order->get_discount_total(), $currency ),
				'total'    => self::amount( (float) $order->get_total(), $currency ),
			);

			$status = Redsys_UCP_State_Machine::derive_status( $order );

			$buyer = array(
				'email' => $order->get_billing_email(),
				'name'  => array(
					'given'  => $order->get_billing_first_name(),
					'family' => $order->get_billing_last_name(),
				),
				'phone' => $order->get_billing_phone(),
			);

			$shipping_address = array(
				'name'        => trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ),
				'line1'       => $order->get_shipping_address_1(),
				'line2'       => $order->get_shipping_address_2(),
				'city'        => $order->get_shipping_city(),
				'state'       => $order->get_shipping_state(),
				'postal_code' => $order->get_shipping_postcode(),
				'country'     => $order->get_shipping_country(),
			);

			$billing_address = array(
				'name'        => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'line1'       => $order->get_billing_address_1(),
				'line2'       => $order->get_billing_address_2(),
				'city'        => $order->get_billing_city(),
				'state'       => $order->get_billing_state(),
				'postal_code' => $order->get_billing_postcode(),
				'country'     => $order->get_billing_country(),
			);

			$messages   = array();
			$escalation = array(
				'required'     => false,
				'reason'       => null,
				'continue_url' => null,
			);

			if ( 'requires_escalation' === $status ) {
				$secret                     = (string) get_option( Redsys_UCP_Installer::HANDOFF_SECRET_OPTION, '' );
				$continue_url               = Redsys_Commerce_HPP_Renderer::build_signed_handoff_url( 'ucp', $session_id, $secret );
				$escalation['required']     = true;
				$escalation['reason']       = 'payment_authorization_required_via_external_url';
				$escalation['continue_url'] = $continue_url;
				$messages[]                 = array(
					'type' => 'info',
					'code' => 'redirect_required',
					'text' => __( 'Continue at the Redsys hosted page to authorize the payment.', 'woocommerce-redsys' ),
				);
			}

			$instrument = (string) $order->get_meta( '_ucp_payment_method', true );
			if ( '' === $instrument ) {
				$instrument = 'card';
			}

			$session_row = Redsys_UCP_Session_Store::get_by_session_id( $session_id );
			$expires_at  = $session_row && isset( $session_row->expires_at ) ? gmdate( 'Y-m-d\TH:i:s\Z', strtotime( (string) $session_row->expires_at ) ) : gmdate( 'Y-m-d\TH:i:s\Z', time() + 3600 );
			$created_at  = $session_row && isset( $session_row->created_at ) ? gmdate( 'Y-m-d\TH:i:s\Z', strtotime( (string) $session_row->created_at ) ) : gmdate( 'Y-m-d\TH:i:s\Z' );
			$updated_at  = $session_row && isset( $session_row->updated_at ) ? gmdate( 'Y-m-d\TH:i:s\Z', strtotime( (string) $session_row->updated_at ) ) : gmdate( 'Y-m-d\TH:i:s\Z' );

			return array(
				'id'                    => $session_id,
				'status'                => $status,
				'buyer'                 => $buyer,
				'shipping_address'      => $shipping_address,
				'billing_address'       => $billing_address,
				'line_items'            => $line_items,
				'fulfillment_options'   => $fulfillment_options,
				'fulfillment_option_id' => $selected_id,
				'totals'                => $totals,
				'payment'               => array(
					'selected_instrument'       => $instrument,
					'selected_handler'          => 'redsys',
					'delegated_token_supported' => false,
				),
				'messages'              => $messages,
				'escalation'            => $escalation,
				'expires_at'            => $expires_at,
				'created_at'            => $created_at,
				'updated_at'            => $updated_at,
			);
		}

		/**
		 * Convert a major-units amount into a UCP amount object
		 * `{value: int, currency: string}` honoring the precision of the
		 * supplied currency.
		 *
		 * @param float  $amount   Amount in major units.
		 * @param string $currency 3-letter ISO 4217 code.
		 * @return array
		 */
		private static function amount( float $amount, string $currency ): array {
			$value = 0;
			if ( class_exists( 'Redsys_ACP_Currency' ) && method_exists( 'Redsys_ACP_Currency', 'to_minor_units' ) ) {
				$value = (int) Redsys_ACP_Currency::to_minor_units( $amount, $currency );
			} else {
				$decimals = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
				$factor   = (int) pow( 10, max( 0, $decimals ) );
				$value    = (int) round( $amount * $factor );
			}
			return array(
				'value'    => $value,
				'currency' => strtoupper( $currency ),
			);
		}
	}

endif;
