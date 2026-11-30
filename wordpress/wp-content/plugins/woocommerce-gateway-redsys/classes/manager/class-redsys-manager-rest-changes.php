<?php
/**
 * Sync pull route of the redsys-manager/v1 API (F9, read side).
 *
 * GET /changes?since={ts} returns the entities modified after the cursor:
 * orders (any profile: view_order_basic is in every profile), customers
 * (only profiles with view_edit_customers) and products (only
 * manage_products). The response carries server_time as the next cursor.
 * When an entity hits its cap, truncated=true and the app repeats the
 * call using the highest modified_ts received.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 31.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Manager_REST_Changes' ) ) :

	/**
	 * Class Redsys_Manager_REST_Changes
	 */
	final class Redsys_Manager_REST_Changes {

		/**
		 * Hook route registration.
		 *
		 * @return void
		 */
		public static function init() {
			add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		}

		/**
		 * Register the namespace routes.
		 *
		 * @return void
		 */
		public static function register_routes() {
			register_rest_route(
				Redsys_Manager::REST_NAMESPACE,
				'/changes',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_changes' ),
					'permission_callback' => Redsys_Manager_REST_Controller::capability_permissions( 'view_order_basic' ),
					'args'                => array(
						'since'    => array(
							'type'              => array( 'integer', 'string' ),
							'required'          => true,
							'description'       => 'Cursor: unix timestamp (UTC) of the last pull.',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'entities' => array(
							'type'              => 'string',
							'default'           => '',
							'description'       => 'Comma-separated subset: orders,customers,products.',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);
		}

		/**
		 * Per-entity cap of change entries returned in one call.
		 *
		 * @return int
		 */
		private static function cap() {
			/**
			 * Filter the per-entity cap of GET /changes.
			 *
			 * @since 31.1.0
			 *
			 * @param int $cap Default 200.
			 */
			return max( 1, (int) apply_filters( 'redsys_manager_changes_cap', 200 ) );
		}

		/**
		 * GET /changes — delta pull per entity, gated by profile.
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return WP_REST_Response|WP_Error
		 */
		public static function handle_changes( WP_REST_Request $request ) {
			$since = Redsys_Manager_REST_Controller::parse_time_param( $request->get_param( 'since' ) );
			if ( 0 === $since ) {
				return new WP_Error(
					'redsys_manager_validation',
					__( 'The since parameter must be a valid timestamp.', 'woocommerce-redsys' ),
					array(
						'status' => 422,
						'field'  => 'since',
					)
				);
			}

			$profile = Redsys_Manager::get_user_profile( get_current_user_id() );

			$requested = array_filter( array_map( 'sanitize_key', explode( ',', (string) $request->get_param( 'entities' ) ) ) );
			if ( empty( $requested ) ) {
				$requested = array( 'orders', 'customers', 'products' );
			}

			$cap       = self::cap();
			$changes   = array();
			$truncated = false;

			if ( in_array( 'orders', $requested, true ) ) {
				$result    = self::order_changes( $since, $cap );
				$changes   = array_merge( $changes, $result['entries'] );
				$truncated = $truncated || $result['truncated'];
			}

			if ( in_array( 'customers', $requested, true ) && Redsys_Manager::profile_can( $profile, 'view_edit_customers' ) ) {
				$result    = self::customer_changes( $since, $cap );
				$changes   = array_merge( $changes, $result['entries'] );
				$truncated = $truncated || $result['truncated'];
			}

			if ( in_array( 'products', $requested, true ) && Redsys_Manager::profile_can( $profile, 'manage_products' ) ) {
				$result    = self::product_changes( $since, $cap );
				$changes   = array_merge( $changes, $result['entries'] );
				$truncated = $truncated || $result['truncated'];
			}

			$now = time();

			$response = array(
				'server_time'    => gmdate( 'Y-m-d\TH:i:s\Z', $now ),
				'server_time_ts' => $now,
				'since_ts'       => $since,
				'truncated'      => $truncated,
				'changes'        => $changes,
			);

			/**
			 * Filter the changes response before it is sent.
			 *
			 * @since 31.1.0
			 *
			 * @param array           $response Response payload.
			 * @param WP_REST_Request $request  Inbound request.
			 * @param string          $profile  Requesting profile key.
			 */
			return rest_ensure_response( apply_filters( 'redsys_manager_changes_response', $response, $request, $profile ) );
		}

		/**
		 * Orders modified after the cursor.
		 *
		 * @param int $since Cursor timestamp.
		 * @param int $cap   Max entries.
		 *
		 * @return array { entries: array[], truncated: bool }
		 */
		private static function order_changes( $since, $cap ) {
			$orders = function_exists( 'wc_get_orders' ) ? wc_get_orders(
				array(
					'type'          => 'shop_order',
					'date_modified' => '>' . $since,
					'limit'         => $cap + 1,
					'orderby'       => 'date',
					'order'         => 'ASC',
				)
			) : array();

			$entries = array();
			foreach ( (array) $orders as $order ) {
				if ( ! is_a( $order, 'WC_Order' ) ) {
					continue;
				}
				$modified  = Redsys_Manager_Serializer::date_pair( $order->get_date_modified() );
				$entries[] = array(
					'entity'      => 'order',
					'id'          => (int) $order->get_id(),
					'status'      => (string) $order->get_status(),
					'modified'    => $modified['iso'],
					'modified_ts' => $modified['ts'],
				);
			}

			return self::cap_entries( $entries, $cap );
		}

		/**
		 * Customers modified after the cursor (last_update meta, kept
		 * current by the WooCommerce customer data store).
		 *
		 * @param int $since Cursor timestamp.
		 * @param int $cap   Max entries.
		 *
		 * @return array { entries: array[], truncated: bool }
		 */
		private static function customer_changes( $since, $cap ) {
			$query = new WP_User_Query(
				array(
					'number'      => $cap + 1,
					'fields'      => 'ID',
					'count_total' => false,
					'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'     => 'last_update',
							'value'   => $since,
							'compare' => '>',
							'type'    => 'NUMERIC',
						),
					),
				)
			);

			$entries = array();
			foreach ( (array) $query->get_results() as $user_id ) {
				$last_update = (int) get_user_meta( (int) $user_id, 'last_update', true );
				$entries[]   = array(
					'entity'      => 'customer',
					'id'          => (int) $user_id,
					'modified'    => gmdate( 'Y-m-d\TH:i:s\Z', $last_update ),
					'modified_ts' => $last_update,
				);
			}

			return self::cap_entries( $entries, $cap );
		}

		/**
		 * Products modified after the cursor.
		 *
		 * @param int $since Cursor timestamp.
		 * @param int $cap   Max entries.
		 *
		 * @return array { entries: array[], truncated: bool }
		 */
		private static function product_changes( $since, $cap ) {
			$products = function_exists( 'wc_get_products' ) ? wc_get_products(
				array(
					'status'        => array( 'publish', 'private', 'draft' ),
					'date_modified' => '>' . $since,
					'limit'         => $cap + 1,
					'orderby'       => 'date',
					'order'         => 'ASC',
				)
			) : array();

			$entries = array();
			foreach ( (array) $products as $product ) {
				$modified  = Redsys_Manager_Serializer::date_pair( $product->get_date_modified() );
				$entries[] = array(
					'entity'      => 'product',
					'id'          => (int) $product->get_id(),
					'modified'    => $modified['iso'],
					'modified_ts' => $modified['ts'],
				);
			}

			return self::cap_entries( $entries, $cap );
		}

		/**
		 * Apply the per-entity cap and flag truncation.
		 *
		 * @param array[] $entries Entries (cap + 1 were queried).
		 * @param int     $cap     Cap.
		 *
		 * @return array { entries: array[], truncated: bool }
		 */
		private static function cap_entries( $entries, $cap ) {
			$truncated = count( $entries ) > $cap;

			if ( $truncated ) {
				usort(
					$entries,
					function ( $a, $b ) {
						return $a['modified_ts'] <=> $b['modified_ts'];
					}
				);
				$entries = array_slice( $entries, 0, $cap );
			}

			return array(
				'entries'   => $entries,
				'truncated' => $truncated,
			);
		}
	}

endif;
