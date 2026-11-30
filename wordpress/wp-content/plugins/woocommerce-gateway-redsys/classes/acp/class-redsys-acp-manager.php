<?php
/**
 * Boots ACP: REST routes, rewrite, MCP ability.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @version 27.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Boots ACP (routes + /pay/acp/{checkout_id} redirect page).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 */
final class Redsys_ACP_Manager {

	const HANDOFF_TTL = 600; // 10 minutes.

	/**
	 * Initializes ACP features: REST routes, rewrite, MCP ability.
	 */
	public static function init(): void {
		// Master toggle gate. The admin screen still loads independently so the
		// site owner can flip ACP back on without touching the database.
		if ( class_exists( 'Redsys_ACP_Installer' ) && ! Redsys_ACP_Installer::is_acp_enabled() ) {
			return;
		}

		// Register REST routes (controller is non-static).
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );

		// Pretty URL for the auto-POST redirect to Redsys/Bizum HPP.
		add_action( 'init', array( __CLASS__, 'add_rewrite' ) );

		// /.well-known/agent-commerce.json discovery document.
		add_action( 'init', array( __CLASS__, 'add_well_known_route' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_well_known' ) );

		// Hourly cleanup of expired ACP sessions.
		if ( class_exists( 'Redsys_ACP_Cron' ) ) {
			Redsys_ACP_Cron::init();
		}

		// Mirror WooCommerce order state into the ACP sessions table on IPN.
		if ( class_exists( 'Redsys_ACP_Order_Sync' ) ) {
			Redsys_ACP_Order_Sync::init();
		}

		// Outbound webhook dispatcher (Fase 3): bridges internal hooks to
		// the persistent queue and runs the worker on a 1-minute cadence.
		if ( class_exists( 'Redsys_ACP_Webhook_Dispatcher' ) ) {
			Redsys_ACP_Webhook_Dispatcher::init();
		}

		// (Optional) Woo MCP ability
		add_action( 'abilities_api_init', array( __CLASS__, 'register_mcp_ability' ) );
		add_filter( 'woocommerce_mcp_include_ability', array( __CLASS__, 'include_mcp_ability' ), 10, 2 );
	}

	/**
	 * Registers the ACP REST routes.
	 */
	public static function register_rest_routes(): void {
		// Ensure the REST controller class exists and only instantiate it (do not declare it here).
		if ( ! class_exists( 'Redsys_ACP_REST_Controller' ) ) {
			return;
		}
		$controller = new Redsys_ACP_REST_Controller();
		$controller->register_routes();
		// Register Product Feed routes if the controller is available.
		if ( class_exists( 'Redsys_ACP_Feed_Controller' ) ) {
			( new Redsys_ACP_Feed_Controller() )->register_routes();
		}
		// Webhook self-registration endpoints (POST/GET/DELETE /webhooks).
		if ( class_exists( 'Redsys_ACP_Webhook_REST' ) ) {
			( new Redsys_ACP_Webhook_REST() )->register_routes();
		}
	}

	/**
	 * Adds rewrite rules for /pay/acp/{checkout_id} to render the auto-post form.
	 */
	public static function add_rewrite(): void {
		// /pay/acp/CHK_xxx
		add_rewrite_rule( '^pay/acp/([^/]+)/?', 'index.php?acp_chk=$matches[1]', 'top' );
		add_rewrite_tag( '%acp_chk%', '([^&]+)' );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_autopost' ) );
	}

	/**
	 * Register the rewrite rule and query var for the discovery document.
	 */
	public static function add_well_known_route(): void {
		add_rewrite_rule( '^\.well-known/agent-commerce\.json$', 'index.php?redsys_acp_well_known=1', 'top' );
		add_rewrite_tag( '%redsys_acp_well_known%', '([^&]+)' );
	}

	/**
	 * Render /.well-known/agent-commerce.json when requested.
	 */
	public static function maybe_render_well_known(): void {
		if ( ! get_query_var( 'redsys_acp_well_known' ) ) {
			return;
		}

		if ( class_exists( 'Redsys_ACP_Installer' ) && ! Redsys_ACP_Installer::is_acp_enabled() ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}

		nocache_headers();
		status_header( 200 );
		header( 'Content-Type: application/json; charset=utf-8' );

		echo wp_json_encode(
			self::build_well_known_document(),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		exit;
	}

	/**
	 * Build the discovery document body.
	 *
	 * @return array
	 */
	public static function build_well_known_document(): array {
		$site_url = home_url( '/' );
		$base     = home_url( '/wp-json/redsys-acp/v1/' );

		$gateways = array();
		if ( function_exists( 'WC' ) ) {
			$wc_instance = WC();
			if ( is_object( $wc_instance ) && method_exists( $wc_instance, 'payment_gateways' ) ) {
				$pg = $wc_instance->payment_gateways();
				if ( is_object( $pg ) && method_exists( $pg, 'payment_gateways' ) ) {
					$gateways = (array) $pg->payment_gateways();
				}
			}
		}
		$bizum_enabled   = isset( $gateways['bizumredsys'] ) && is_object( $gateways['bizumredsys'] )
			&& isset( $gateways['bizumredsys']->enabled ) && 'yes' === $gateways['bizumredsys']->enabled;
		$payment_methods = array( 'card' );
		if ( $bizum_enabled ) {
			$payment_methods[] = 'bizum';
		}

		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'EUR';
		$country  = '';
		if ( function_exists( 'WC' ) ) {
			$wc_instance = WC();
			if ( is_object( $wc_instance ) && isset( $wc_instance->countries ) && is_object( $wc_instance->countries )
				&& method_exists( $wc_instance->countries, 'get_base_country' ) ) {
				$country = (string) $wc_instance->countries->get_base_country();
			}
		}

		$logo = function_exists( 'get_site_icon_url' ) ? (string) get_site_icon_url( 512 ) : '';

		$languages = array( str_replace( '_', '-', get_locale() ) );
		$languages = (array) apply_filters( 'redsys_acp_well_known_languages', $languages );

		$version = defined( 'REDSYS_VERSION' ) ? REDSYS_VERSION : '';

		$doc = array(
			'schema_version'            => '2025-10',
			'spec'                      => 'agentic-commerce-protocol',
			'merchant'                  => array(
				'name'          => get_bloginfo( 'name' ),
				'url'           => $site_url,
				'logo_url'      => $logo,
				'support_email' => (string) get_option( 'admin_email', '' ),
			),
			'endpoints'                 => array(
				'product_feed'               => array(
					'url'          => $base . 'product-feed?format=openai',
					'format'       => 'openai-product-feed-v1',
					'csv_url'      => $base . 'product-feed.csv',
					'manifest_url' => $base . 'product-feed/manifest',
				),
				'checkout'                   => array(
					'create_session' => $base . 'checkout_sessions',
					'session_base'   => $base . 'checkout_sessions/{id}',
					'complete'       => $base . 'checkout_sessions/{id}/complete',
					'cancel'         => $base . 'checkout_sessions/{id}/cancel',
				),
				'external_checkout_fallback' => true,
			),
			'authentication'            => array(
				'methods'        => array( 'bearer_token', 'wc_api_key' ),
				'header_bearer'  => 'Authorization: Bearer XXX',
				'header_api_key' => 'X-MCP-API-Key: ck_xxx:cs_xxx',
			),
			'supported_features'        => array(
				'delegated_payment'          => false,
				'external_checkout_redirect' => true,
				'shipping_quotes'            => true,
				'tax_calculation'            => true,
				'discount_codes'             => false,
				'guest_checkout'             => true,
			),
			'supported_payment_methods' => $payment_methods,
			'currency'                  => $currency,
			'country'                   => $country,
			'languages'                 => array_values( array_unique( array_filter( $languages ) ) ),
			'webhooks'                  => array(
				'events'            => class_exists( 'Redsys_ACP_Webhook_Dispatcher' )
					? Redsys_ACP_Webhook_Dispatcher::supported_events()
					: array(),
				'register_url'      => $base . 'webhooks',
				'signature_header'  => 'X-ACP-Signature',
				'signature_format'  => 't=<unix_seconds>,v1=<hmac_sha256_hex>',
				'signature_payload' => '<unix_seconds> + "\n" + <raw_body>',
			),
			'rate_limits'               => array(
				'requests_per_minute' => 60,
			),
			'version'                   => $version,
			'documentation_url'         => 'https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/',
		);

		return apply_filters( 'redsys_acp_well_known_document', $doc );
	}

	/**
	 * Renders the auto-post form if the acp_chk query var is present.
	 */
	public static function maybe_render_autopost(): void {
		$chk = get_query_var( 'acp_chk' );
		if ( empty( $chk ) ) {
			return;
		}

		self::verify_handoff_signature( (string) $chk );

		$order_id = Redsys_ACP_Checkout_Service::order_id_from_checkout_id( $chk );
		if ( ! $order_id ) {
			wp_die( esc_html__( 'Invalid checkout.', 'woocommerce-redsys' ) );
		}

		$data = Redsys_ACP_Payment_Delegation::build_hpp_params( $order_id );
		self::render_autopost_form( $data['endpoint'], $data['fields'] );
		exit;
	}

	/**
	 * Verify the HMAC signature carried on the /pay/acp/{checkout_id} URL.
	 *
	 * Sends 410 Gone if the link is unsigned, the timestamp is older than
	 * HANDOFF_TTL seconds, or the signature does not match. The check can be
	 * bypassed for debugging via the `redsys_acp_skip_handoff_signature_check`
	 * filter.
	 *
	 * @param string $checkout_id Checkout id from the URL.
	 * @return void
	 */
	private static function verify_handoff_signature( string $checkout_id ): void {
		if ( apply_filters( 'redsys_acp_skip_handoff_signature_check', false, $checkout_id ) ) {
			return;
		}

		$secret = (string) get_option( 'redsys_acp_handoff_secret', '' );
		if ( '' === $secret ) {
			// No secret configured yet (very early state); fail closed for safety.
			status_header( 410 );
			wp_die( esc_html__( 'Expired link.', 'woocommerce-redsys' ), '', array( 'response' => 410 ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- handoff URL carries its own HMAC, no nonce.
		$ts_raw  = isset( $_GET['ts'] ) ? sanitize_text_field( wp_unslash( $_GET['ts'] ) ) : '';
		$sig_raw = isset( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$ts = (int) $ts_raw;
		if ( '' === $sig_raw || $ts <= 0 ) {
			status_header( 410 );
			wp_die( esc_html__( 'Expired link.', 'woocommerce-redsys' ), '', array( 'response' => 410 ) );
		}

		$ttl = (int) apply_filters( 'redsys_acp_handoff_ttl', self::HANDOFF_TTL );
		if ( ( time() - $ts ) > $ttl ) {
			status_header( 410 );
			wp_die( esc_html__( 'Expired link.', 'woocommerce-redsys' ), '', array( 'response' => 410 ) );
		}

		$expected = hash_hmac( 'sha256', $checkout_id . '|' . $ts, $secret );
		if ( ! hash_equals( $expected, $sig_raw ) ) {
			status_header( 410 );
			wp_die( esc_html__( 'Expired link.', 'woocommerce-redsys' ), '', array( 'response' => 410 ) );
		}
	}
	/**
	 * Renders an auto-submitting HTML form for redirecting to the payment gateway.
	 *
	 * @param string $endpoint The URL to which the form will be submitted.
	 * @param array  $fields   An associative array of form fields (name => value).
	 */
	private static function render_autopost_form( string $endpoint, array $fields ): void {
		nocache_headers();
		header( 'X-Frame-Options: SAMEORIGIN' );
		echo '<!doctype html><meta charset="utf-8"><title>Redirecting…</title>';
		echo '<form id="f" action="' . esc_url( $endpoint ) . '" method="post">';
		foreach ( $fields as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
		}
		echo '</form><script>document.getElementById("f").submit();</script>';
	}

	/**
	 * Registers the MCP ability for delegating payment.
	 */
	public static function register_mcp_ability(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return; // Woo MCP not present or feature flag off.
		}
		wp_register_ability(
			'redsys/acp-delegate-payment',
			array(
				'label'               => __( 'Redsys ACP: Delegate payment', 'woocommerce-redsys' ),
				'description'         => __( 'Returns a redirect URL for Redsys/Bizum payment handoff.', 'woocommerce-redsys' ),
				'execute_callback'    => array( __CLASS__, 'mcp_delegate_callback' ),
				'permission_callback' => '__return_true',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'checkout_id' => array( 'type' => 'string' ),
						'method'      => array(
							'type' => 'string',
							'enum' => array( 'card', 'bizum' ),
						),
					),
					'required'   => array( 'checkout_id', 'method' ),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'status' => array( 'type' => 'string' ),
						'action' => array(
							'type'       => 'object',
							'properties' => array(
								'type' => array( 'type' => 'string' ),
								'url'  => array( 'type' => 'string' ),
							),
						),
					),
				),
			)
		);
	}

	/**
	 * Determines whether to include the MCP ability for Redsys.
	 *
	 * @param bool   $include_d  Whether to include the ability by default.
	 * @param string $ability_id The ability ID being checked.
	 * @return bool  True to include the ability, false otherwise.
	 */
	public static function include_mcp_ability( $include_d, $ability_id ) {
		if ( function_exists( 'str_starts_with' ) && str_starts_with( (string) $ability_id, 'redsys/' ) ) {
			return true;
		}
		return $include_d;
	}

	/**
	 * Callback for delegating payment via MCP.
	 *
	 * @param array $args Arguments containing 'checkout_id' and 'method'.
	 * @return mixed Result of the payment delegation process.
	 */
	public static function mcp_delegate_callback( $args ) {
		$checkout_id = sanitize_text_field( $args['checkout_id'] ?? '' );
		$method      = sanitize_text_field( $args['method'] ?? 'card' );
		return Redsys_ACP_Payment_Delegation::start(
			array(
				'checkout_id' => $checkout_id,
				'method'      => $method,
			)
		);
	}
}
