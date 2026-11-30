<?php
/**
 * UCP response envelope helper.
 *
 * The UCP spec (ucp.dev/2026-04-08) requires every response from a service
 * binding to carry a top-level `ucp` block describing the negotiation context
 * for that operation: the wire version honored by the server, the
 * capabilities the response actually exercised, and the payment handlers
 * that are relevant for the operation type.
 *
 * Example:
 *   {
 *     "ucp": {
 *       "version": "2026-04-08",
 *       "capabilities": { "dev.ucp.shopping.checkout": [...] },
 *       "payment_handlers": { "com.joseconti.redsys": [...] }
 *     },
 *     "id": "ucp_chk_...",
 *     ...payload
 *   }
 *
 * Phase 2 introduced the optional `WP_REST_Request` argument: when the
 * incoming request carries a `UCP-Agent` header, the envelope reflects the
 * intersection between the platform profile (declared by the agent) and the
 * business profile served at `/.well-known/ucp`. When the header is absent
 * the envelope falls back to the business-only view, preserving the Phase 1
 * behavior.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_Response_Envelope' ) ) :

	/**
	 * Class Redsys_UCP_Response_Envelope
	 */
	final class Redsys_UCP_Response_Envelope {

		/**
		 * Wrap a payload with the canonical UCP envelope.
		 *
		 * `$operation_type` selects the relevant slice of the active
		 * capability/payment-handler set. Recognized values:
		 *   - `create_checkout`, `update_checkout`, `complete_checkout`,
		 *     `cancel_checkout`, `get_checkout`: shopping.checkout, plus
		 *     payment handlers.
		 *   - `catalog_search`, `catalog_lookup`: shopping.catalog.* only,
		 *     no payment handlers.
		 *   - `get_order`, `cancel_order`, `refund_order`, `list_orders`:
		 *     shopping.order only, no payment handlers (post-purchase).
		 *
		 * Unknown values fall back to "all active capabilities, no payment
		 * handlers", which is a safe over-share — the spec allows extra
		 * fields and the consumer is free to ignore.
		 *
		 * @param array                $payload        Operation-specific payload.
		 * @param string               $operation_type Operation identifier.
		 * @param WP_REST_Request|null $request        Inbound request, when available. If
		 *                                             present and carrying `UCP-Agent`, the
		 *                                             envelope reflects the agent/server
		 *                                             intersection.
		 * @return array
		 */
		public static function wrap( array $payload, string $operation_type, ?WP_REST_Request $request = null ): array {
			return array_merge(
				array( 'ucp' => self::build_envelope( $operation_type, $request ) ),
				$payload
			);
		}

		/**
		 * Build just the envelope block (without the payload), so callers
		 * that need to embed it elsewhere (MCP/JSON-RPC results, batch
		 * responses) can do so without re-implementing the logic.
		 *
		 * @param string               $operation_type Operation identifier.
		 * @param WP_REST_Request|null $request        Inbound request, when available.
		 * @return array
		 */
		public static function build_envelope( string $operation_type, ?WP_REST_Request $request = null ): array {
			$ucp_version = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::UCP_VERSION : '2026-04-08';

			$business_caps = self::active_capabilities_for( $operation_type );
			$envelope      = array(
				'version'      => $ucp_version,
				'capabilities' => $business_caps,
			);

			$intersection_meta = self::compute_intersection( $request, $business_caps );
			if ( is_array( $intersection_meta ) ) {
				$envelope['capabilities'] = $intersection_meta['capabilities'];
				$envelope['agent']        = $intersection_meta['agent'];
			}

			$handlers = self::active_payment_handlers_for( $operation_type );
			if ( ! empty( $handlers ) ) {
				$envelope['payment_handlers'] = $handlers;
			}

			/**
			 * Filter the UCP response envelope right before it is merged into
			 * a response. Lets vendor extensions inject extra context (e.g.
			 * agent intersection results once Phase 2 lands).
			 *
			 * @param array                $envelope       Envelope.
			 * @param string               $operation_type Operation identifier.
			 * @param WP_REST_Request|null $request        Inbound request, if any.
			 */
			return (array) apply_filters( 'redsys_ucp_response_envelope', $envelope, $operation_type, $request );
		}

		/**
		 * Run the platform profile resolver against the request and return the
		 * intersection block when one applies. Returns null when the request
		 * carries no `UCP-Agent` header, when the resolver is missing (Phase 2
		 * dependencies not loaded), or when an error occurred (the envelope
		 * silently falls back to the business view; controllers that want to
		 * surface the error use `Redsys_UCP_Platform_Profile_Resolver::resolve`
		 * directly to inspect the WP_Error).
		 *
		 * @param WP_REST_Request|null $request       Inbound request.
		 * @param array                $business_caps Business capability map.
		 * @return array|null
		 */
		private static function compute_intersection( ?WP_REST_Request $request, array $business_caps ): ?array {
			if ( null === $request || ! class_exists( 'Redsys_UCP_Platform_Profile_Resolver' ) ) {
				return null;
			}
			$resolved = Redsys_UCP_Platform_Profile_Resolver::resolve( $request, $business_caps );
			if ( null === $resolved || ( function_exists( 'is_wp_error' ) && is_wp_error( $resolved ) ) ) {
				return null;
			}
			if ( ! is_array( $resolved ) || ! isset( $resolved['capabilities'] ) ) {
				return null;
			}
			return array(
				'capabilities' => $resolved['capabilities'],
				'agent'        => array(
					'platform_version' => isset( $resolved['platform_version'] ) ? (string) $resolved['platform_version'] : '',
				),
			);
		}

		/**
		 * Resolve the active capabilities relevant for the given operation
		 * type, by reading the merchant-side toggles directly. The shape
		 * mirrors `ucp.capabilities` from the discovery profile so consumers
		 * can compare apples to apples.
		 *
		 * @param string $operation_type Operation identifier.
		 * @return array Capabilities map keyed by canonical name.
		 */
		public static function active_capabilities_for( string $operation_type ): array {
			$discovery_doc = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::build_document() : array();
			$all           = isset( $discovery_doc['ucp']['capabilities'] ) && is_array( $discovery_doc['ucp']['capabilities'] )
				? $discovery_doc['ucp']['capabilities']
				: array();

			$relevant = self::relevant_capability_names_for( $operation_type );
			if ( empty( $relevant ) ) {
				return $all;
			}

			$out  = array();
			$keep = array_fill_keys( $relevant, true );
			foreach ( $relevant as $name ) {
				if ( isset( $all[ $name ] ) ) {
					$out[ $name ] = $all[ $name ];
				}
			}

			// Extensions: any capability whose `extends` includes one of
			// the relevant roots travels with it. The parent has to be
			// present in $out for the extension to be visible — that
			// matches the intersection pruning algorithm so consumers
			// never see an extension stripped of its parent.
			foreach ( $all as $name => $variants ) {
				if ( isset( $keep[ $name ] ) ) {
					continue;
				}
				if ( ! is_array( $variants ) || empty( $variants ) ) {
					continue;
				}
				$first   = $variants[0];
				$extends = isset( $first['extends'] ) ? $first['extends'] : null;
				$parents = array();
				if ( is_string( $extends ) ) {
					$parents = array( $extends );
				} elseif ( is_array( $extends ) ) {
					$parents = array_values( array_filter( $extends, 'is_string' ) );
				}
				foreach ( $parents as $parent ) {
					if ( isset( $out[ $parent ] ) ) {
						$out[ $name ] = $variants;
						break;
					}
				}
			}

			return $out;
		}

		/**
		 * Resolve the active payment handlers relevant for the given
		 * operation type. The spec says checkout and cart operations carry
		 * payment handlers; orders, catalog and post-purchase operations
		 * MUST NOT (the buyer never sees a payment selector after the
		 * purchase has settled).
		 *
		 * @param string $operation_type Operation identifier.
		 * @return array
		 */
		public static function active_payment_handlers_for( string $operation_type ): array {
			$checkout_ops = array(
				'create_checkout',
				'update_checkout',
				'complete_checkout',
				'cancel_checkout',
				'get_checkout',
				'create_cart',
				'update_cart',
				'get_cart',
			);
			if ( ! in_array( $operation_type, $checkout_ops, true ) ) {
				return array();
			}

			$discovery_doc = class_exists( 'Redsys_UCP_Discovery' ) ? Redsys_UCP_Discovery::build_document() : array();
			return isset( $discovery_doc['ucp']['payment_handlers'] ) && is_array( $discovery_doc['ucp']['payment_handlers'] )
				? $discovery_doc['ucp']['payment_handlers']
				: array();
		}

		/**
		 * Map an operation_type to the canonical capability names the
		 * envelope should advertise as "exercised" by the response.
		 *
		 * Returning an empty array means "do not filter" — used as the fall
		 * back for unknown operation types.
		 *
		 * @param string $operation_type Operation identifier.
		 * @return string[]
		 */
		private static function relevant_capability_names_for( string $operation_type ): array {
			switch ( $operation_type ) {
				case 'create_checkout':
				case 'update_checkout':
				case 'complete_checkout':
				case 'cancel_checkout':
				case 'get_checkout':
					return array( 'dev.ucp.shopping.checkout' );

				case 'create_cart':
				case 'update_cart':
				case 'get_cart':
					return array( 'dev.ucp.shopping.cart' );

				case 'catalog_search':
					return array( 'dev.ucp.shopping.catalog.search' );

				case 'catalog_lookup':
					return array( 'dev.ucp.shopping.catalog.lookup' );

				case 'get_order':
				case 'list_orders':
				case 'cancel_order':
				case 'refund_order':
					return array( 'dev.ucp.shopping.order' );
			}
			return array();
		}
	}

endif;
