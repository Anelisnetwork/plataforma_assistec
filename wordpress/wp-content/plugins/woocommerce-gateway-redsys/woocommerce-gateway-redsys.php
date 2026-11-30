<?php
/**
 * Plugin Name: WooCommerce Servired/RedSys Spain Gateway
 * Requires Plugins: woocommerce
 * Plugin URI: https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * Description: Extends WooCommerce with RedSys gateway.
 * Version: 31.0.5
 * Author: José Conti
 * Author URI: https://plugins.joseconti.com/
 * Tested up to: 7.0
 * WC requires at least: 7.4
 * WC tested up to: 10.9
 * Text Domain: woocommerce-redsys
 * Domain Path: /languages/
 * Copyright: (C) 2013 - 2026 José Conti
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 1.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 * Woo: 187871:50392593e834002d8bee386333d1ed3c

 */

use Automattic\WooCommerce\Utilities\OrderUtil;

if ( ! defined( 'REDSYS_VERSION' ) ) {
	define( 'REDSYS_VERSION', '31.0.5' );
}
if ( ! defined( 'REDSYS_LICENSE_SITE_ID' ) ) {
	define( 'REDSYS_LICENSE_SITE_ID', 1 );
}
if ( ! defined( 'REDSYS_FLUSH_VERSION' ) ) {
	define( 'REDSYS_FLUSH_VERSION', 200 );
}

if ( ! defined( 'REDSYS_PLUGIN_URL_P' ) ) {
	define( 'REDSYS_PLUGIN_URL_P', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'REDSYS_PLUGIN_PATH_P' ) ) {
	define( 'REDSYS_PLUGIN_PATH_P', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'REDSYS_PLUGIN_FILE' ) ) {
	define( 'REDSYS_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'REDSYS_ABSPATH' ) ) {
	define( 'REDSYS_ABSPATH', dirname( REDSYS_PLUGIN_FILE ) . '/' );
}

if ( ! defined( 'REDSYS_PLUGIN_BASENAME' ) ) {
	define( 'REDSYS_PLUGIN_BASENAME', plugin_basename( REDSYS_PLUGIN_FILE ) );
}

if ( ! defined( 'REDSYS_POST_UPDATE_URL_P' ) ) {
	define( 'REDSYS_POST_UPDATE_URL_P', 'https://plugins.joseconti.com/2026/06/08/woocommerce-redsys-gateway-31-0-0/' );
}

if ( ! defined( 'REDSYS_ITEM_NAME' ) ) {
	define( 'REDSYS_ITEM_NAME', 'woocommerce-gateway-redsys' );
}

if ( ! defined( 'REDSYS_API_PATH' ) ) {
	define( 'REDSYS_API_PATH', REDSYS_PLUGIN_PATH_P . 'includes/api-redsys' );
}

if ( ! defined( 'REDSYS_LOG_ENABLED' ) ) {
	define( 'REDSYS_LOG_ENABLED', false );
}
$spaces = wp_spaces_regexp();
$prefix = preg_replace( "/$spaces/", '_', strtolower( REDSYS_ITEM_NAME ) );
if ( ! defined( 'REDSYS_PREFIX' ) ) {
	define( 'REDSYS_PREFIX', $prefix );
}

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

require_once REDSYS_PLUGIN_PATH_P . 'includes/defines.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-push-notifications.php'; // Version 18.0 Add Push Notifications.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-rest-client.php'; // REST client for Redsys (used across gateways).
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-app-api-client.php'; // API client for api.joseconti.com.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-app-rest-controller.php'; // REST endpoints for app proxy.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-app-push-events.php'; // Push dispatcher for app events.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-app-service.php'; // Bootstrapper for app/API integration.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager.php'; // Core helpers for the Mac app API (redsys-manager/v1).
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-admin-settings.php'; // "Behaviors towards the APP" settings section.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-user-profile.php'; // "App profile" field on the user edit screen.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-rest-controller.php'; // REST routes for redsys-manager/v1.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-idempotency.php'; // Idempotency-Key support for app writes.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-rate-limit.php'; // Per-user rate limit of the app API.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-serializer.php'; // Profile-gated serializers of the app API.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-rest-orders.php'; // Picking queue + order routes.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-rest-customers.php'; // Customer routes.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-rest-products.php'; // Product routes (admin).
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-rest-changes.php'; // Sync pull route (/changes).
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'manager/class-redsys-manager-rest-admin.php'; // Admin routes (users/profiles/settings).

/**
 * Glabal functions WCPSD2
 */
function WCPSD2() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-redsys-psd2.php'; // PSD2 class for Redsys.
	return new WC_Gateway_Redsys_PSD2();
}

/**
 * Global functions WCRed
 */
function WCRed() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-redsys-global.php'; // Global class for global functions.
	return new WC_Gateway_Redsys_Global();
}

/**
 * Filter the order status set by payment_complete() for Redsys gateways.
 *
 * Uses the centralized setting from Redsys Advanced > Order Status Management
 * to decide whether the order should be 'processing' or 'completed'.
 *
 * Preauthorized and resident-payment orders are excluded: they keep the
 * default 'processing' so the gateway can safely override them to
 * 'redsys-pre' or 'redsys-residentp' without triggering wrong emails.
 *
 * @param string   $status   Default status ('processing' or 'completed').
 * @param int      $order_id Order ID.
 * @param WC_Order $order    Order object (WooCommerce 7.0+).
 * @return string Filtered order status.
 */
function redsys_filter_payment_complete_order_status( $status, $order_id, $order = null ) {
	if ( ! $order ) {
		$order = wc_get_order( $order_id );
	}
	if ( ! $order ) {
		return $status;
	}

	$payment_method  = $order->get_payment_method();
	$redsys_gateways = array(
		'redsys',
		'insite',
		'bizumredsys',
		'bizumcheckout',
		'directdebitredsys',
		'paygold',
		'redsysbank',
		'inespayredsys',
		'applepayredsys',
		'googlepayredsys',
		'googlepayredirecredsys',
		'masterpass',
	);

	if ( ! in_array( $payment_method, $redsys_gateways, true ) ) {
		return $status;
	}

	// Preauth orders: keep default 'processing' so the gateway can set 'redsys-pre'.
	if ( in_array( $payment_method, array( 'redsys', 'insite' ), true )
		&& WCRed()->order_needs_preauth( $order_id )
	) {
		return $status;
	}

	// Resident payments (dpaymethod=D): keep default so gateway can set 'redsys-residentp'.
	if ( 'redsys' === $payment_method ) {
		$dpaymethod = $order->get_meta( '_redsys_dpaymethod' );
		if ( 'D' === $dpaymethod ) {
			return $status;
		}
	}

	// Virtual-only orders: use the global virtual status override if configured.
	$virtual_status = WCRed()->get_virtual_order_status();
	if ( 'none' !== $virtual_status && WCRed()->order_has_only_virtual_products( $order ) ) {
		return $virtual_status;
	}

	return WCRed()->get_order_status_after_payment( $payment_method );
}
add_filter( 'woocommerce_payment_complete_order_status', 'redsys_filter_payment_complete_order_status', 10, 3 );

/**
 * Return payment gateway features, guarding Agentic Commerce availability.
 *
 * @return array
 */
function redsys_get_agentic_features() {
	static $features = null;

	if ( null !== $features ) {
		return $features;
	}

	$features = array();

	if ( class_exists( '\\Automattic\\WooCommerce\\Blocks\\Payments\\PaymentGatewayFeature' )
		&& defined( '\\Automattic\\WooCommerce\\Blocks\\Payments\\PaymentGatewayFeature::AGENTIC_COMMERCE' )
	) {
		$features[] = \Automattic\WooCommerce\Blocks\Payments\PaymentGatewayFeature::AGENTIC_COMMERCE;
	}

	return $features;
}

/**
 * Deactivate conflicting plugins on premium activation.
 */
register_activation_hook(
	__FILE__,
	function () {
		require_once REDSYS_PLUGIN_DATA_PATH_P . 'deactivate-plugins.php';
		deactivate_plugins( plugins_to_deactivate(), true );
	}
);

/**
 * Global functions WCRed
 */
function redsys_deactivate_plugins() {
	require_once REDSYS_PLUGIN_DATA_PATH_P . 'deactivate-plugins.php';
	$plugins = plugins_to_deactivate();
	deactivate_plugins( $plugins, true );
}
add_action( 'admin_init', 'redsys_deactivate_plugins' );

/**
 * Load all the files.
 */
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-site-health.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-system-status.php';
require_once REDSYS_PLUGIN_NOTICE_PATH_P . 'notices.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-card-images.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-qr-codes.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-advanced-settings.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-apps-plugins-admin-settings.php'; // "Apps and Plugins" settings section.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-conditional-rules.php';
require_once REDSYS_PLUGIN_PATH_P . 'bloques-redsys/bloques-redsys.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-tokens-management.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-setup-guide.php';

// Load Express Custom Fields for Apple Pay / Google Pay modal.
require_once REDSYS_PLUGIN_PATH_P . 'includes/class-redsys-express-custom-fields.php';

// Load ACP classes.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-installer.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-currency.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-session-store.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-rest-controller.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-checkout-service.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-payment-delegation.php';
// New ACP support classes.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-auth.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-idempotency.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-feed-controller.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-cron.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-order-sync.php';
// Phase 3 outbound webhook stack (provider lookup, store, queue, dispatcher, REST).
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-provider-registry.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-webhook-store.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-webhook-queue.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-webhook-dispatcher.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-webhook-rest.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-manager.php';
if ( is_admin() ) {
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'acp/class-redsys-acp-admin-settings.php';
}

// Load shared (protocol-agnostic) helpers.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'shared/class-redsys-commerce-checkout-mapper.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'shared/class-redsys-commerce-shipping-quoter.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'shared/class-redsys-commerce-webhook-dispatcher.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'shared/class-redsys-commerce-hpp-renderer.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'shared/class-redsys-ucp-response-envelope.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'shared/class-redsys-ucp-message-signer.php';

// Load UCP classes.
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-installer.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-signing-keys.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-session-store.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-cart-store.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-state-machine.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-oauth-server.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-oauth-metadata.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-oauth-rest.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/extensions/class-redsys-ucp-extension-discount.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/extensions/class-redsys-ucp-extension-fulfillment.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/extensions/class-redsys-ucp-extension-buyer-consent.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/extensions/class-redsys-ucp-extension-ap2-mandate.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-discovery.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-platform-profile-resolver.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-capability-checkout.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-capability-cart.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-capability-catalog.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-capability-orders.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-capability-identity.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-mcp-server.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-webhook-store.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-webhook-queue.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-webhook-dispatcher.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-webhook-rest.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-cron.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-order-sync.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-manager.php';
if ( is_admin() ) {
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'ucp/class-redsys-ucp-admin-settings.php';
}

require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-installer.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-cron.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-scopes.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-clients-store.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-rate-limiter.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-oauth-bridge.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-bearer-provider.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-auth.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-agent-card.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-well-known.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-task-state-machine.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-task-store.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-audit-log.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-validator.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-redsys-bridge.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-limits.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-webhook-glue.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/abstract-class-redsys-a2a-skill.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/class-redsys-a2a-skill-order-resolver.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/class-redsys-a2a-skill-query-payment-status.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/class-redsys-a2a-skill-create-payment.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/class-redsys-a2a-skill-capture-payment.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/class-redsys-a2a-skill-refund-payment.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/class-redsys-a2a-skill-list-payments.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/class-redsys-a2a-skill-tokenize-card.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/skills/class-redsys-a2a-skill-recurrent-charge.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-skill-registry.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-jsonrpc-handler.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-sse-stream.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-push-dispatcher.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-rest-controller.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/admin/class-redsys-a2a-admin-confirmer.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/admin/class-redsys-a2a-admin-settings.php';
require_once REDSYS_PLUGIN_CLASS_PATH_P . 'a2a/class-redsys-a2a-bootstrap.php';

register_activation_hook(
	__FILE__,
	function () {
		if ( class_exists( 'Redsys_ACP_Installer' ) ) {
			Redsys_ACP_Installer::activate();
		}
		if ( class_exists( 'Redsys_UCP_Installer' ) ) {
			Redsys_UCP_Installer::activate();
		}
		if ( class_exists( 'Redsys_A2A_Installer' ) ) {
			Redsys_A2A_Installer::activate();
		}
		flush_rewrite_rules( false );
	}
);
register_deactivation_hook(
	__FILE__,
	function () {
		if ( class_exists( 'Redsys_ACP_Installer' ) ) {
			Redsys_ACP_Installer::deactivate();
		}
		if ( class_exists( 'Redsys_UCP_Installer' ) ) {
			Redsys_UCP_Installer::deactivate();
		}
		if ( class_exists( 'Redsys_A2A_Installer' ) ) {
			Redsys_A2A_Installer::deactivate();
		}
		flush_rewrite_rules( false );
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( class_exists( 'Redsys_ACP_Installer' ) ) {
			Redsys_ACP_Installer::maybe_upgrade();
		}
		if ( class_exists( 'Redsys_ACP_Manager' ) ) {
			Redsys_ACP_Manager::init();
		}
		if ( is_admin() && class_exists( 'Redsys_ACP_Admin_Settings' ) ) {
			Redsys_ACP_Admin_Settings::init();
		}
		if ( class_exists( 'Redsys_UCP_Installer' ) ) {
			Redsys_UCP_Installer::maybe_upgrade();
		}
		if ( class_exists( 'Redsys_UCP_Manager' ) ) {
			Redsys_UCP_Manager::init();
		}
		if ( is_admin() && class_exists( 'Redsys_UCP_Admin_Settings' ) ) {
			Redsys_UCP_Admin_Settings::init();
		}
		if ( class_exists( 'Redsys_A2A_Installer' ) ) {
			Redsys_A2A_Installer::maybe_upgrade();
		}
		if ( class_exists( 'Redsys_A2A_Bootstrap' ) ) {
			Redsys_A2A_Bootstrap::init();
		}
	}
);

add_filter(
	'woocommerce_features',
	function ( $features ) {
		$features['mcp_integration'] = true;
		return $features;
	}
);

new Redsys_Tokens_Management();
new Redsys_Setup_Guide();
Redsys_App_Service::init();
Redsys_Manager_User_Profile::init();
Redsys_Manager_REST_Controller::init();
Redsys_Manager_Rate_Limit::init();
Redsys_Manager_REST_Orders::init();
Redsys_Manager_REST_Customers::init();
Redsys_Manager_REST_Products::init();
Redsys_Manager_REST_Changes::init();
Redsys_Manager_REST_Admin::init();


if ( ! class_exists( 'WooRedsysAPI' ) ) {
	require_once REDSYS_PLUGIN_API_REDSYS_PATH . 'class-wooredsysapi.php';
	define( 'REDSYS_API_LOADED', 'yes' );
}

if ( ! class_exists( 'WooRedsysAPIWS' ) ) {
	require_once REDSYS_PLUGIN_API_REDSYS_PATH . 'class-wooredsysapiws.php';
	define( 'REDSYS_API_LOADED_WS', 'yes' );
}

require_once REDSYS_PLUGIN_API_REDSYS_PATH . 'init-redsys-api.php';

add_action( 'plugins_loaded', 'woocommerce_gateway_redsys_premium_init', 12 );

add_action(
	'after_setup_theme',
	function () {
		require_once REDSYS_PLUGIN_PATH_P . 'includes/thank-you-receipe.php';
	}
);

/**
 * Add Query Vars
 *
 * @param array $vars Query vars.
 */
function redsys_add_query_vars( $vars ) {
	$vars[] = 'add-redsys-method';
	return $vars;
}
add_filter( 'query_vars', 'redsys_add_query_vars' );

/**
 * Add Endpoint
 */
function redsys_add_endpoint() {
	global $wp_rewrite;

	add_rewrite_endpoint( 'add-redsys-method', EP_ALL );

	if ( WCRed()->has_to_flush() ) {
		$wp_rewrite->flush_rules();
	}
}
add_action( 'init', 'redsys_add_endpoint', 0 );
add_action( 'parse_request', array( 'WC_Gateway_Redsys', 'redsys_handle_requests' ) );

/**
 * Query Vars Pay
 *
 * @param array $vars Query vars.
 */
function redsys_add_query_vars_pay( $vars ) {
	$vars[] = 'redsys-add-card';
	return $vars;
}
add_filter( 'query_vars', 'redsys_add_query_vars_pay' );

/**
 * Add Endpoint Pay
 */
function redsys_add_endpoint_pay() {
	global $wp_rewrite;

	add_rewrite_endpoint( 'redsys-add-card', EP_ALL );

	if ( WCRed()->has_to_flush() ) {
		$wp_rewrite->flush_rules();
	}
}
add_action( 'init', 'redsys_add_endpoint_pay', 0 );

/**
 * Custom Template Pay
 *
 * @param string $template Template.
 */
function redsys_custom_template_pay( $template ) {
	global $wp_query;

	if ( isset( $wp_query->query_vars['redsys-add-card'] ) ) {
		$template = REDSYS_PLUGIN_PATH_P . 'includes/redsys-add-card.php';
	}
	return $template;
}
add_filter( 'template_include', 'redsys_custom_template_pay' );

/**
 * WooCommerce Redsys Gateway Init
 */
function woocommerce_gateway_redsys_premium_init() {
	if ( function_exists( 'redsys_add_select2' ) ) {
		return;
	}

	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}

	// Ensure IMAP class is loaded before scheduling the cron that uses it.
	if ( ! class_exists( 'Redsys_Imap_Connection' ) ) {
		require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-imap-connection.php';
	}
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-redsys-scheduled-actions.php';

	load_plugin_textdomain( 'woocommerce-redsys', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	/**
	 * Add Select2 to users Test Field
	 */
	function redsys_add_select2() {

		$screen = get_current_screen();

		if ( 'woocommerce_page_wc-settings' === $screen->id ) {
			wp_register_script( 'redsys-select2', REDSYS_PLUGIN_URL_P . 'assets/js/test-users.min.js', array( 'jquery', 'select2' ), REDSYS_VERSION, true );
			wp_enqueue_script( 'redsys-select2' );
		}
		if ( 'woocommerce_page_paygold-page' === $screen->id ) {
			wp_register_script( 'redsys-select2b', REDSYS_PLUGIN_URL_P . 'assets/js/pay-gold-search-user.min.js', array( 'jquery', 'select2' ), REDSYS_VERSION, true );
			wp_enqueue_script( 'redsys-select2b' );
		}
		if ( 'woocommerce_page_wc-settings' === $screen->id ) {
			wp_register_script( 'redsys-select2c', REDSYS_PLUGIN_URL_P . 'assets/js/shipping-search.min.js', array( 'jquery', 'select2' ), REDSYS_VERSION, true );
			wp_enqueue_script( 'redsys-select2c' );
		}
	}
	/**
	 * Get users for Test Field
	 */
	function redsys_get_users_settings_ajax_callback() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( -1, 403 );
		}

		if ( ! isset( $_GET['q'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_die();
		}
		$search = sanitize_text_field( wp_unslash( $_GET['q'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args   = array(
			'search'         => "*{$search}*",
			'fields'         => 'all',
			'search_columns' => array( 'user_login', 'user_email', 'user_nicename' ),
		);
		// The User Query.
		$user_query = new WP_User_Query( $args );
		$users      = $user_query->get_results();

		if ( ! empty( $users ) ) {
			$return = array();
			foreach ( $users as $user ) {
				$user_info = get_userdata( $user->ID );
				$return[]  = array( $user_info->ID, $user_info->user_email );
			}
			echo wp_json_encode( $return );
			wp_die();
		} else {
			wp_die();
		}
	}
	/**
	 * Get shipping methods for Test Field
	 */
	function redsys_search_shipping_methods_callback() {
		$term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Obtener instancias de métodos de envío.
		$shipping_methods = WC_Shipping::instance()->get_shipping_methods();

		// Preparar un array para los resultados.
		$results = array();

		// Iterar sobre los métodos de envío y filtrarlos.
		foreach ( $shipping_methods as $id => $shipping_method ) {
			if ( isset( $shipping_method->enabled ) && 'yes' === $shipping_method->enabled ) {
				// Verificar si el término de búsqueda coincide con el título del método de envío.
				if ( stripos( $shipping_method->method_title, $term ) !== false ) {
					$results[] = array(
						'id'   => $id,
						'text' => $shipping_method->method_title,
					);
				}
			}
		}
		wp_send_json( $results );
	}
	add_action( 'admin_enqueue_scripts', 'redsys_add_select2' );
	add_action( 'wp_ajax_redsys_search_shipping_methods', 'redsys_search_shipping_methods_callback' );
	add_action( 'wp_ajax_redsys_get_users_settings_search_users', 'redsys_get_users_settings_ajax_callback' );
	add_action( 'wp_ajax_redsys_get_users_settings_search_users_show_gateway', 'redsys_get_users_settings_ajax_callback' );
	add_action( 'wp_ajax_nopriv_verificar_estado_pago', array( 'WC_Gateway_Bizum_Checkout_Redsys', 'verificar_estado_pago_ajax' ) );
	add_action( 'wp_ajax_verificar_estado_pago', array( 'WC_Gateway_Bizum_Checkout_Redsys', 'verificar_estado_pago_ajax' ) );
	add_action( 'wp_ajax_redsys_google_oauth_callback', array( 'Redsys_Imap_Connection', 'redsys_google_oauth_callback' ) );
	add_action( 'wp_ajax_nopriv_redsys_google_oauth_callback', array( 'Redsys_Imap_Connection', 'redsys_google_oauth_callback' ) );
	// Apple Pay Block checkout AJAX handlers. Always register them because checkout_use_block()
	// may return false during AJAX requests (e.g. when the checkout block comes from an FSE
	// template instead of the page post_content). The JS is only loaded when blocks are active,
	// so these handlers will simply never be called on non-block checkouts.
	add_action( 'wp_ajax_redsys_update_checkout_address', array( 'WC_Gateway_Apple_Pay_Checkout', 'handle_update_checkout_address' ) );
	add_action( 'wp_ajax_nopriv_redsys_update_checkout_address', array( 'WC_Gateway_Apple_Pay_Checkout', 'handle_update_checkout_address' ) );
	add_action( 'wp_ajax_check_payment_status', array( 'WC_Gateway_Apple_Pay_Checkout', 'check_order_status_applepay' ) );
	add_action( 'wp_ajax_nopriv_check_payment_status', array( 'WC_Gateway_Apple_Pay_Checkout', 'check_order_status_applepay' ) );
	add_action( 'wp_ajax_pay_order_applepay', array( 'WC_Gateway_Apple_Pay_Checkout', 'pay_order_applepay' ) );
	add_action( 'wp_ajax_nopriv_pay_order_applepay', array( 'WC_Gateway_Apple_Pay_Checkout', 'pay_order_applepay' ) );
	add_action( 'wp_ajax_save_all_order_data_applepay', array( 'WC_Gateway_Apple_Pay_Checkout', 'save_all_order_data_applepay' ) );
	add_action( 'wp_ajax_nopriv_save_all_order_data_applepay', array( 'WC_Gateway_Apple_Pay_Checkout', 'save_all_order_data_applepay' ) );

	if ( ! class_exists( 'WC_Gateway_Redsys' ) ) {
		require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-redsys.php';
	}

	/**
	 * Add the Gateway to WooCommerce
	 *
	 * @param array $methods WooCommerce payment methods.
	 */
	function woocommerce_add_gateway_redsys_gateway( $methods ) {
		$methods[] = 'WC_Gateway_redsys';
		return $methods;
	}
	add_filter( 'woocommerce_payment_gateways', 'woocommerce_add_gateway_redsys_gateway' );

	// inlude metaboxes.
	require_once REDSYS_PLUGIN_METABOXES_PATH . 'metaboxes.php';

	/**
	 * Redirect users to Checkout after add to cart
	 *
	 * @param string $checkout_url URl checkout.
	 */
	function redsys_add_to_cart_redirect( $checkout_url ) {

		if ( ! is_checkout() && ! is_wc_endpoint_url() && ! is_admin() ) {

			$redirect = WCRed()->get_redsys_option( 'checkoutredirect', 'redsys' );

			if ( 'yes' === $redirect ) {
				$checkout_url = wc_get_checkout_url();
			}
		}
		return $checkout_url;
	}
	add_filter( 'woocommerce_add_to_cart_redirect', 'redsys_add_to_cart_redirect' );

	require_once REDSYS_PLUGIN_STATUS_PATH . 'status.php';

	/**
	 * Make Preauthorized Order editable
	 *
	 * @param bol $editable Order Editable (true/false).
	 * @param obj $order Order object.
	 */
	function redsys_preauthorized_is_editable( $editable, $order ) {

		if ( 'redsys-pre' === $order->get_status() ) {
			$editable = true;
		}
		return $editable;
	}
	add_filter( 'wc_order_is_editable', 'redsys_preauthorized_is_editable', 10, 2 );

	/**
	 * Add button to confirm preauthorization
	 *
	 * @param obj $order Order object.
	 */
	function redsys_add_buttom_preauthorization_ok( $order ) {
		if ( 'redsys-pre' === $order->get_status() ) {
			echo '<button type="button" class="button redsys-cancel-preauthorization" style="color: #8E1616; border-color: #8E1616; background: #f6f7f7; vertical-align: top;">' . esc_html__( 'Cancel Preauthorization', 'woocommerce-redsys' ) . '</button>';
			echo '<button type="button" class="button redsys-confirm-preauthorization">' . esc_html__( 'Confirm Preauthorization', 'woocommerce-redsys' ) . '</button>';
		} else {
			return;
		}
	}
	add_action( 'woocommerce_order_item_add_action_buttons', 'redsys_add_buttom_preauthorization_ok' );

	/**
	 * Add button to charge deposits.
	 *
	 * @param obj $order Order object.
	 */
	function redsys_add_buttom_charge_deposits( $order ) {
		if ( 'partial-payment' === $order->get_status() ) {
			$amount = 0;

			foreach ( $order->get_items() as $item ) {
				if ( ! empty( $item['is_deposit'] ) ) {
					$deposit_full_amount_ex_vat = '';
					$deposit_full_amount        = '';
					$deposit_full_amount_ex_vat = (float) $item['_deposit_full_amount_ex_tax'];
					$deposit_full_amount        = (float) $item['_deposit_full_amount'];

					if ( ! empty( $deposit_full_amount ) ) {
						$amount = $deposit_full_amount + $amount;
					} else {
						$amount = $deposit_full_amount_ex_vat + $amount;
					}
				}
			}
			$total     = $order->get_total();
			$remainder = $amount - $total;

			echo '<button type="button" class="button redsys-charge-full-deposit">' . esc_html__( 'Collect the remainder With Redsys: ', 'woocommerce-redsys' ) . esc_html( $remainder ) . '</button>';
		} else {
			return;
		}
	}
	add_action( 'woocommerce_order_item_add_action_buttons', 'redsys_add_buttom_charge_deposits' );

	/**
	 * Redsys CSS
	 */
	function redsys_css() {
		global $post_type;

		$current_screen = get_current_screen();

		if ( 'shop_order' === $post_type || 'woocommerce_page_wc-settings' === $current_screen->id || 'woocommerce_page_wc-orders' === $current_screen->id ) {
			wp_register_style( 'redsys-css', plugins_url( 'assets/css/redsys-css.css', __FILE__ ), array(), REDSYS_VERSION );
			wp_enqueue_style( 'redsys-css' );
		}
	}
	add_action( 'admin_enqueue_scripts', 'redsys_css' );

	if ( ! function_exists( 'woocommerce_admin_field_html' ) ) {
		/**
		 * Renderiza un campo de tipo HTML en la página de ajustes de WooCommerce.
		 *
		 * @param array $value Datos del campo.
		 */
		function woocommerce_admin_field_html( $value ) {
			if ( isset( $value['html'] ) ) {
				echo wp_kses_post( $value['html'] );
			}
		}
	}

	/**
	 * Redsys capture Order ID
	 */
	function redsys_capture_order_id() {
		if ( ! is_admin() && is_checkout() && WCRed()->checkout_use_block() ) {
			global $post;

				wp_enqueue_script( 'redsys_order_id_react', REDSYS_PLUGIN_URL_P . 'assets/js/capture-order-id.min.js', array( 'jquery' ), '1.0.0', true );
				$accept_headers = isset( $_SERVER['HTTP_ACCEPT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';
			wp_localize_script(
				'redsys_order_id_react',
				'redsysAjax',
				array(
					'ajaxurl'       => admin_url( 'admin-ajax.php' ),
					'nonce'         => wp_create_nonce( 'redsys_ajax_order_id_nonce' ),
					'acceptHeaders' => base64_encode( $accept_headers ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				)
			);
		}
	}
	add_action( 'wp_enqueue_scripts', 'redsys_capture_order_id' );

	/**
	 * Load Redsys CSS on checkout page.
	 */
	function redsys_checkout_css() {
		if ( is_checkout() ) {
			wp_enqueue_style( 'redsys-checkout-css', REDSYS_PLUGIN_URL_P . 'assets/css/redsys-checkout.css', array(), REDSYS_VERSION );
		}
	}
	add_action( 'wp_enqueue_scripts', 'redsys_checkout_css' );

	/**
	 *  Handle Redsys capture Order ID
	 */
	function handle_redsys_capture_order_id() {
		check_ajax_referer( 'redsys_ajax_order_id_nonce', 'nonce' );

		$log = wc_get_logger();

		$order_id           = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
		$navegador_base64   = isset( $_POST['navegadorBase64'] ) ? sanitize_text_field( wp_unslash( $_POST['navegadorBase64'] ) ) : '';
		$idioma             = isset( $_POST['idioma'] ) ? sanitize_text_field( wp_unslash( $_POST['idioma'] ) ) : '';
		$js_habilitado      = isset( $_POST['jsHabilitado'] ) ? sanitize_text_field( wp_unslash( $_POST['jsHabilitado'] ) ) : '';
		$altura_pantalla    = isset( $_POST['alturaPantalla'] ) ? sanitize_text_field( wp_unslash( $_POST['alturaPantalla'] ) ) : '';
		$anchura_pantalla   = isset( $_POST['anchuraPantalla'] ) ? sanitize_text_field( wp_unslash( $_POST['anchuraPantalla'] ) ) : '';
		$profundidad_color  = isset( $_POST['profundidadColor'] ) ? sanitize_text_field( wp_unslash( $_POST['profundidadColor'] ) ) : '';
		$diferencia_horaria = isset( $_POST['diferenciaHoraria'] ) ? sanitize_text_field( wp_unslash( $_POST['diferenciaHoraria'] ) ) : '';
		$tz_horaria         = isset( $_POST['tzHoraria'] ) ? sanitize_text_field( wp_unslash( $_POST['tzHoraria'] ) ) : '';
		$accept_headers     = isset( $_POST['acceptHeaders'] ) ? sanitize_text_field( wp_unslash( $_POST['acceptHeaders'] ) ) : '';

		if ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ) {
			WCRed()->log( 'redsys', 'Captura de datos del navegador: ' . print_r( $_POST, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		$data = array();

		if ( ! empty( $navegador_base64 ) ) {
			$agente                                  = base64_decode( sanitize_text_field( wp_unslash( $navegador_base64 ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$data['_billing_agente_navegador_field'] = sanitize_text_field( $agente );
		}

		if ( ! empty( $idioma ) ) {
			$data['_billing_idioma_navegador_field'] = sanitize_text_field( wp_unslash( $idioma ) );
		}

		if ( ! empty( $altura_pantalla ) ) {
			$data['_billing_altura_pantalla_field'] = sanitize_text_field( wp_unslash( $altura_pantalla ) );
		}

		if ( ! empty( $anchura_pantalla ) ) {
			$data['_billing_anchura_pantalla_field'] = sanitize_text_field( wp_unslash( $anchura_pantalla ) );
		}

		if ( ! empty( $profundidad_color ) ) {
			$data['_billing_profundidad_color_field'] = sanitize_text_field( wp_unslash( $profundidad_color ) );
		}

		if ( '' !== $diferencia_horaria ) {
			$data['_billing_diferencia_horaria_field'] = sanitize_text_field( wp_unslash( $diferencia_horaria ) );
		}

		if ( '' !== $tz_horaria ) {
			$data['_billing_tz_horaria_field'] = sanitize_text_field( wp_unslash( $tz_horaria ) );
		}

		if ( ! empty( $js_habilitado ) ) {
			$data['_billing_js_enabled_navegador_field'] = sanitize_text_field( wp_unslash( $js_habilitado ) );
		}

		if ( ! empty( $accept_headers ) ) {
			$headers                 = base64_decode( $accept_headers ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$data['_accept_headers'] = sanitize_text_field( $headers );
		}

		if ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ) {
			WCRed()->log( 'redsys', 'Datos: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( ! empty( $order_id ) ) {
			WCRed()->update_order_meta( $order_id, $data );
			if ( WC()->session ) {
							WC()->session->__unset( 'redsys_browser_data' );
			}
		} elseif ( WC()->session ) {
							WC()->session->set( 'redsys_browser_data', $data );
		}
				wp_send_json_success( 'Datos guardados' );
	}
		add_action( 'wp_ajax_redsys_check_order_id', 'handle_redsys_capture_order_id' );
		add_action( 'wp_ajax_nopriv_redsys_check_order_id', 'handle_redsys_capture_order_id' );

		/**
		 * Store the InSite operation token (idOper) and the prepared Redsys order number
		 * in the WooCommerce session.
		 *
		 * On the Blocks (Store API) checkout there is no order yet when the customer
		 * tokenises the card (getOrderId() returns 0 until "Place order"), so we cannot
		 * persist the token to order meta at this point. We stash it in the session and
		 * WC_Gateway_InSite_Support::attach_insite_data_to_order() moves it onto the real
		 * order while it is being created from the checkout request. Mirrors the browser
		 * data capture in handle_redsys_capture_order_id().
		 */
		function handle_redsys_save_insite_data() {
			check_ajax_referer( 'redsys_insite_save_nonce', 'nonce' );

			$number = isset( $_POST['modified_order_number'] ) ? sanitize_text_field( wp_unslash( $_POST['modified_order_number'] ) ) : '';
			$token  = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';

			if ( '' === $number || '' === $token ) {
				wp_send_json_error( 'missing_data' );
			}

			if ( ! function_exists( 'WC' ) || ! WC()->session ) {
				wp_send_json_error( 'no_session' );
			}

			// 3DS browser fingerprint. On the Blocks checkout the order does not exist yet, and the
			// legacy hook that moves the fingerprint onto the order does not fire, so we carry it here
			// and attach_insite_data_to_order() writes it to the order meta read by process_payment_block().
			// Without it Redsys rejects the authentication with SIS0574 ("browserUserAgent not indicated").
			$browser = array();
			if ( isset( $_POST['browser_user_agent'] ) && '' !== $_POST['browser_user_agent'] ) {
				$browser['_billing_agente_navegador_field'] = sanitize_text_field( wp_unslash( $_POST['browser_user_agent'] ) );
			}
			if ( isset( $_POST['browser_language'] ) && '' !== $_POST['browser_language'] ) {
				$browser['_billing_idioma_navegador_field'] = sanitize_text_field( wp_unslash( $_POST['browser_language'] ) );
			}
			if ( isset( $_POST['browser_screen_height'] ) && '' !== $_POST['browser_screen_height'] ) {
				$browser['_billing_altura_pantalla_field'] = sanitize_text_field( wp_unslash( $_POST['browser_screen_height'] ) );
			}
			if ( isset( $_POST['browser_screen_width'] ) && '' !== $_POST['browser_screen_width'] ) {
				$browser['_billing_anchura_pantalla_field'] = sanitize_text_field( wp_unslash( $_POST['browser_screen_width'] ) );
			}
			if ( isset( $_POST['browser_color_depth'] ) && '' !== $_POST['browser_color_depth'] ) {
				$browser['_billing_profundidad_color_field'] = sanitize_text_field( wp_unslash( $_POST['browser_color_depth'] ) );
			}
			if ( isset( $_POST['browser_tz'] ) && '' !== $_POST['browser_tz'] ) {
				$browser['_billing_tz_horaria_field'] = sanitize_text_field( wp_unslash( $_POST['browser_tz'] ) );
			}

			WC()->session->set(
				'redsys_insite_pending',
				array(
					'token'   => $token,
					'number'  => $number,
					'browser' => $browser,
				)
			);

			if ( function_exists( 'WCRed' ) ) {
				WCRed()->log( 'insite', '[JS] save_insite_data received - number: ' . $number . ' token: ' . $token . ' browser fields: ' . count( $browser ) );
			}

			wp_send_json_success( 'saved' );
		}
		add_action( 'wp_ajax_redsys_save_insite_data', 'handle_redsys_save_insite_data' );
		add_action( 'wp_ajax_nopriv_redsys_save_insite_data', 'handle_redsys_save_insite_data' );

		/**
		 * Lightweight logging endpoint for the InSite Blocks frontend.
		 *
		 * The card tokenisation step on the Blocks checkout happens entirely client-side
		 * (Redsys posts the idOper/error back to the browser), so when it fails it never
		 * reaches PHP and produces no server log. This endpoint lets the InSite block script
		 * mirror its key events into the "insite" WooCommerce log for diagnosis.
		 */
		function handle_redsys_insite_log() {
			check_ajax_referer( 'redsys_insite_save_nonce', 'nonce' );

			$message = isset( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : '';
			if ( '' !== $message && function_exists( 'WCRed' ) ) {
				WCRed()->log( 'insite', '[JS] ' . $message );
			}
			wp_send_json_success();
		}
		add_action( 'wp_ajax_redsys_insite_log', 'handle_redsys_insite_log' );
		add_action( 'wp_ajax_nopriv_redsys_insite_log', 'handle_redsys_insite_log' );

		/**
		 * Attach browser data from session to the order when it is created.
		 *
		 * @param WC_Order $order Order instance.
		 * @param array    $data  Checkout data.
		 */
	function redsys_attach_browser_data_to_order( $order, $data ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( WC()->session ) {
				$browser_data = WC()->session->get( 'redsys_browser_data' );
			if ( $browser_data && is_array( $browser_data ) ) {
				foreach ( $browser_data as $meta_key => $meta_value ) {
						$order->update_meta_data( $meta_key, $meta_value );
				}
				WC()->session->__unset( 'redsys_browser_data' );
			}
		}
	}
		add_action( 'woocommerce_checkout_create_order', 'redsys_attach_browser_data_to_order', 10, 2 );

		/**
		 * Redsys preauthorized JS
		 */
	function redsys_preauthorized_js() {
		global $post;

		$screen = get_current_screen();

		if ( is_admin() && ( 'shop_order' === $screen->id || 'woocommerce_page_wc-orders' === $screen->id ) ) {

			if ( isset( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$order_id = sanitize_text_field( wp_unslash( $_GET['id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}

			wp_enqueue_script( 'redsysajax-script', plugins_url( '/assets/js/preauthorizations.min.js', __FILE__ ), array( 'jquery', 'stupidtable', 'jquery-tiptip' ), REDSYS_VERSION, true );
			$done = true;
			if ( isset( $post->ID ) ) {
				$post_id = $post->ID;
			} elseif ( isset( $order_id ) ) {
				$post_id = $order_id;
			} else {
				$done = false;
			}
			if ( $done ) {
				$params = array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'postid'   => $post_id,
				);
				wp_localize_script( 'redsysajax-script', 'redsys_preauthorizations', $params );
			}
		}
	}
	add_action( 'admin_enqueue_scripts', 'redsys_preauthorized_js' );

	/**
	 * Redsys charge deposit JS
	 */
	function redsys_charge_deposit_js() {
		global $post;

		$screen = get_current_screen();

		if ( is_admin() && 'shop_order' === $screen->id ) {
			wp_enqueue_script( 'redsysajax-script-2', plugins_url( '/assets/js/woo-deposits-charge.min.js', __FILE__ ), array( 'jquery', 'stupidtable', 'jquery-tiptip' ), REDSYS_VERSION, true );

			if ( isset( $post->ID ) ) {
				$post_id = $post->ID;
			} else {
				$post_id = '';
			}
			$params = array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'postid'   => $post_id,
			);
			wp_localize_script( 'redsysajax-script-2', 'redsys_charge_depo', $params );
		}
	}
	add_action( 'admin_enqueue_scripts', 'redsys_charge_deposit_js' );

	// Adding all Redsys Gateways.

	$private_product = WCRed()->get_redsys_option( 'privateproduct', 'redsys' );
	$thankyoucheck   = WCRed()->get_redsys_option( 'sendemailthankyou', 'redsys' );
	$thankyourecipe  = get_option( 'redsys_url_parametres_enabled', 'no' );

	// Adding Private Products.
	if ( 'yes' === $private_product ) {
		require_once REDSYS_PLUGIN_PATH_P . 'includes/private-products.php';
	}

	// Adding emails Templates.
	require_once REDSYS_PLUGIN_PATH_P . 'includes/emails/class-redsys-wc-email.php';

	// Adding Thank you Check.
	if ( 'yes' === $thankyoucheck ) {
		require_once REDSYS_PLUGIN_PATH_P . 'includes/thank-you-checks.php';
	}

	// Adding Plugin List Links.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-plugin-list-links-redsys-premium.php'; // Version 16.1. Add Links to plugin list.

	// Adding Dashboard Widget.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-wp-dashboard.php'; // Version 16.1. WordPress Dashboard.

	// Adding all Redsys Gateways.

	// Adding Bizum.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-bizum-redsys.php'; // Bizum Version 6.0.

	// Adding MasterPass.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-masterpass-redsys.php'; // MasterPass Version 7.0.

	// Adding Redsys Bank Transfer.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-redsys-bank-transfer.php'; // Bank Transfer Version 9.0.

	// Adding InSIte.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-insite-redsys.php'; // Insite version 10.0. (version 15 refactoring).

	// Adding Direct Debit stand alone.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-direct-debit-redsys.php'; // Insite version 11.0.

	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-bizum-checkout-redsys.php'; // Bizum Checkout Version 21.0.

	// Adding Tokens in admin user profile.

	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-redsys-profile.php'; // Version 14.0.

	// Adding Pay Gold.

	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-paygold-redsys.php'; // Paygold Version 16.0.

	require_once REDSYS_PLUGIN_PATH_P . 'includes/banner-live.php';

	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-rest-redsys.php'; // Version 17.1.0.

	// Adding Google Pay redirection.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-googlepay-redirection-redsys.php'; // Google Pay version 21.2.0.

	// Adding Google Pay Checkout.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-googlepay-checkout.php'; // Google Pay version 22.0.0.

	// Adding Apple Pay Checkout.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-apple-pay-checkout.php'; // Apple Pay version 23.0.0.

	// Adding Inespay.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-gateway-inespay-redsys.php'; // Inespay version 28.0.0.
	require_once REDSYS_PLUGIN_PATH_P . 'includes/inespay-subscriptions-page.php';

	// Pay with One Click.
	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-pay-one-clic.php'; // Pay with one click 24.0.0.

	require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-redsys-imap-connection.php'; // gmail since 24.4.0.

	// require_once REDSYS_PLUGIN_CLASS_PATH_P . 'class-wc-redsys-terminal-page.php'; // Redsys page terminal since 25.6.0.

	/**
	 * Add Paygold page.
	 */
	if ( WCRed()->is_gateway_enabled( 'paygold' ) ) {
		include_once REDSYS_PLUGIN_PATH_P . 'includes/paygold-page.php';
		add_action( 'admin_menu', 'paygold_menu' );
	}
	/**
	 * Add Paygold menu.
	 */
	function paygold_menu() {
		global $paygold_page;

		$paygold_page = add_submenu_page(
			'woocommerce',
			esc_html__( 'Pay Gold Tools', 'woocommerce-redsys' ),
			esc_html__( 'Pay Gold Tools', 'woocommerce-redsys' ),
			'manage_options',
			'paygold-page',
			'paygold_page'
		);
	}
	/**
	 * Paygold Ajax Callback.
	 */
	function redsys_paygond_ajax_callback() {

		if ( is_admin() ) {

			if ( ! isset( $_GET['q'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_die();
			}

				$search = sanitize_text_field( wp_unslash( $_GET['q'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$args   = array(
					'search'         => '*' . $search . '*',
					'fields'         => 'all',
					'search_columns' => array( 'user_login', 'user_email', 'user_nicename' ),
				);

				// The User Query.
				$user_query = new WP_User_Query( $args );
				$users      = $user_query->get_results();
				if ( ! empty( $users ) ) {
						$return = array();
					foreach ( $users as $user ) {
						$user_info = get_userdata( $user->ID );
						$return[]  = array( $user_info->ID, $user_info->user_email );
					}
						wp_send_json( $return );
				}

				wp_die();
		}
	}
	add_action( 'wp_ajax_woo_search_users_paygold', 'redsys_paygond_ajax_callback' );

	/**
	 * Paygold CSS.
	 */
	function redsys_paygold_css() {
		wp_register_style( 'redsys_css_slect2', REDSYS_PLUGIN_URL_P . 'assets/css/select2.css', false, REDSYS_VERSION );
		wp_enqueue_style( 'redsys_css_slect2' );
	}
	add_action( 'admin_enqueue_scripts', 'redsys_paygold_css' );

	/**
	 * Add Ajax Actions.
	 */
	function redsys_add_ajax_actions() {
		if ( ! is_checkout() && ! is_wc_endpoint_url() ) {

			// Ajax Preautorizaciones.
			add_action( 'wp_ajax_redsys_preauth_action', array( 'WC_Gateway_Redsys', 'redsys_preauthorized_js_callback' ) );
			// Ajax Cancel Preautorizaciones.
			add_action( 'wp_ajax_redsys_cancel_preauth_action', array( 'WC_Gateway_Redsys', 'redsys_cancel_preauthorized_js_callback' ) );
			// Ajax carga deposits.
			add_action( 'wp_ajax_redsys_charge_depo_action', array( 'WC_Gateway_redsys', 'redsys_charge_depo_js_callback' ) );
		}

		add_action( 'wp_ajax_check_token_insite_from_action', array( 'WC_Gateway_InSite_Redsys', 'check_token_insite_from_action' ) );
		add_action( 'wp_ajax_nopriv_check_token_insite_from_action', array( 'WC_Gateway_InSite_Redsys', 'check_token_insite_from_action' ) );
		// Conservar.
		add_action( 'wp_ajax_check_token_insite_from_action_checkout', array( 'WC_Gateway_InSite_Redsys', 'check_token_insite_from_action_checkout' ) );
		add_action( 'wp_ajax_nopriv_check_token_insite_from_action_checkout', array( 'WC_Gateway_InSite_Redsys', 'check_token_insite_from_action_checkout' ) );

		// Add Ajax InSite Regenerate Order Number.
		add_action( 'wp_ajax_redsys_get_new_insite_order_number', array( 'WC_Gateway_InSite_Redsys', 'ajax_get_new_order_number' ) );
		add_action( 'wp_ajax_nopriv_redsys_get_new_insite_order_number', array( 'WC_Gateway_InSite_Redsys', 'ajax_get_new_order_number' ) );

		// Add Ajax Apple Pay.
		add_action( 'wp_ajax_validate_merchant', array( 'WC_Gateway_Apple_Pay_Checkout', 'handle_ajax_request_applepay' ) );
		add_action( 'wp_ajax_nopriv_validate_merchant', array( 'WC_Gateway_Apple_Pay_Checkout', 'handle_ajax_request_applepay' ) );
		add_action( 'wp_ajax_check_payment_status', array( 'WC_Gateway_Apple_Pay_Checkout', 'check_payment_status' ) );
		add_action( 'wp_ajax_nopriv_check_payment_status', array( 'WC_Gateway_Apple_Pay_Checkout', 'check_payment_status' ) );
	}
	add_action( 'admin_init', 'redsys_add_ajax_actions' );

	if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( 'WC_Gateway_Redsys', 'redsys_add_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( 'WC_Gateway_Redsys', 'redsys_bulk_actions_handler' ), 10, 3 );
	} else {
		add_filter( 'bulk_actions-edit-shop_order', array( 'WC_Gateway_Redsys', 'redsys_add_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-shop_order', array( 'WC_Gateway_Redsys', 'redsys_bulk_actions_handler' ), 10, 3 );
	}
	add_action( 'admin_init', 'redsys_register_bulk_action_for_subscriptions' );
	add_action( 'handle_bulk_actions-woocommerce_page_wc-orders--shop_subscription', 'redsys_bulk_actions_handler_for_subscriptions', 10, 3 );

	// Needed for allow "pay" 0€.
	add_filter( 'woocommerce_cart_needs_payment', array( 'WC_Gateway_Redsys_Global', 'cart_needs_payment' ), 10, 2 );
	add_filter( 'woocommerce_order_needs_payment', array( 'WC_Gateway_Redsys_Global', 'order_needs_payment' ), 10, 3 );
	// Add Pay Gold Bulk Actions.
	add_filter( 'bulk_actions-users', array( 'WC_Gateway_Paygold_Redsys', 'add_bulk_actions' ) );
	add_filter( 'handle_bulk_actions-users', array( 'WC_Gateway_Paygold_Redsys', 'paygold_bulk_actions_handler' ), 10, 3 );

	// Notices.
	add_action( 'admin_notices', 'redsys_show_admin_notices' );

	/**
	 * Add dns-prefetch to head.
	 */
	function redsys_woo_add_head_text() {
		echo '<!-- Added by WooCommerce Redsys Gateway v.' . esc_html( REDSYS_VERSION ) . ' - https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/ -->';
		if ( WCRed()->is_gateway_enabled( 'insite' ) ) {
			echo '<link rel="dns-prefetch" href="https://sis.redsys.es:443">';
			echo '<link rel="dns-prefetch" href="https://sis-t.redsys.es:25443">';
			echo '<link rel="dns-prefetch" href="https://sis-i.redsys.es:25443">';
		}
		if ( WCRed()->is_gateway_enabled( 'googlepayredsys' ) ) {
			echo '<link rel="dns-prefetch" href="https://pay.google.com">';
		}
		if ( WCRed()->is_gateway_enabled( 'applepayredsys' ) ) {
			echo '<link rel="dns-prefetch" href="https://applepay.cdn-apple.com">';
		}
		echo '<meta name="generator" content=" WooCommerce Redsys Gateway v.' . esc_html( REDSYS_VERSION ) . '">';
		echo '<!-- This site is powered by WooCommerce Redsys Gateway v.' . esc_html( REDSYS_VERSION ) . ' - https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/ -->';
	}
	add_action( 'wp_head', 'redsys_woo_add_head_text' );
	add_action( 'parse_request', array( 'WC_Redsys_Profile', 'redsys_handle_requests_add_method' ) );

	// Customization of the checkout buttons.
	include_once REDSYS_PLUGIN_PATH_P . 'loader/checkout-buttons.php';
	include_once REDSYS_PLUGIN_PATH_P . 'loader/one-clic-button.php';
	include_once REDSYS_PLUGIN_PATH_P . 'loader/refresh-checkout.php';
	include_once REDSYS_PLUGIN_PATH_P . 'loader/express-pay-product-buttons.php';

	$plugin_headers = get_file_data( __FILE__, array( 'Woo' => 'Woo' ) );

	if ( empty( $plugin_headers['Woo'] ) ) {
		require_once REDSYS_PLUGIN_PATH_P . 'classes/class-wc-gateway-redsys-license.php';

		new WC_Gateway_Redsys_License(
			'https://plugins.joseconti.com/',
			__FILE__,
			array(
				'version'    => REDSYS_VERSION,
				'item_name'  => REDSYS_ITEM_NAME,
				'menu_slug'  => REDSYS_ITEM_NAME . '-license',
				'menu_title' => 'REDSYS License',
				'license'    => '', // current license key.
				'prefix'     => REDSYS_PREFIX,
			)
		);
	}
}
/**
 * Add support for WooCommerce Blocks / Payments.
 */

require_once REDSYS_PLUGIN_PATH_P . 'includes/load-checkout-blocks.php';

/**
 * Check if the cart contains items that require `token_r` payment feature.
 *
 * @return bool `true` if the cart contains items that require `token_r` payment feature, `false` otherwise.
 */
function redsys_check_cart_for_token_r_requirement() {
	if ( did_action( 'wp_loaded' ) && isset( WC()->cart ) ) {
		$contents = WC()->cart->get_cart();
		if ( ! empty( $contents ) ) {

			foreach ( $contents as $item_key => $item ) {
				$product_id = $item['product_id'];
				if ( WCRed()->need_token_r( $product_id ) ) {
					return true;
				}
				continue;
			}
			return false;
		}
	}
	return false;
}

/**
 * Injecta los requisitos de pago personalizados para el API del carrito basado en el contenido del carrito.
 *
 * @return array Lista de características requeridas por los ítems en el carrito.
 */
function redsys_inject_payment_feature_requirements_for_cart_api() {
	if ( redsys_check_cart_for_token_r_requirement() ) {
		return array( 'redsys_token_r' );
	}

	// Si no hay productos en el carrito que requieran `token_r`, no se añade nada.
	return array();
}
/**
 * Registra los requisitos de pago personalizados para el API del carrito.
 */
add_action(
	'woocommerce_blocks_loaded',
	function () {
		// Registra los requisitos de pago personalizados utilizando el callback para verificar el carrito.
		woocommerce_store_api_register_payment_requirements(
			array(
				'data_callback' => 'redsys_inject_payment_feature_requirements_for_cart_api',
			)
		);
	}
);
/**
 * Check if the cart contains items that require `redsys_preauth` payment feature.
 *
 * @return bool `true` if the cart contains items that require `redsys_preauth` payment feature, `false` otherwise.
 */
function redsys_check_cart_for_preauth_requirement() {
	if ( did_action( 'wp_loaded' ) && isset( WC()->cart ) ) {
		$contents = WC()->cart->get_cart();
		if ( ! empty( $contents ) ) {

			$global_preauth = WCRed()->get_redsys_option( 'redsyspreauthall', 'redsys' );

			if ( 'yes' === $global_preauth ) {
				return true;
			}

			foreach ( $contents as $item_key => $item ) {
				$product_id = $item['product_id'];
				if ( WCRed()->need_preauth( $product_id ) ) {
					return true;
				}
				continue;
			}
			return false;
		}
	}
	return false;
}
/**
 * Add bulk action to change payment method to Redsys in WooCommerce Subscriptions.
 *
 * @param array $actions List of bulk actions.
 * @return array Updated bulk actions.
 */
function redsys_add_bulk_action_for_subscriptions( $actions ) {

	$actions['change_payment_method_redsys'] = __( 'Change Payment Method to Redsys', 'woocommerce-redsys' );
	return $actions;
}

/**
 * Register the bulk action filter only when the admin is loaded.
 */
function redsys_register_bulk_action_for_subscriptions() {
	if ( ! function_exists( 'wcs_is_subscription' ) ) {
		return; // WooCommerce Subscriptions no está activo.
	}

	add_filter( 'woocommerce_subscription_bulk_actions', 'redsys_add_bulk_action_for_subscriptions' );
}

/**
 * Handle bulk action to change payment method to Redsys in WooCommerce Subscriptions.
 *
 * @param string $redirect_to URL to redirect after processing.
 * @param string $action Name of the bulk action.
 * @param array  $subscription_ids List of subscription IDs.
 * @return string Updated redirect URL.
 */
function redsys_bulk_actions_handler_for_subscriptions( $redirect_to, $action, $subscription_ids ) {
	if ( 'change_payment_method_redsys' !== $action ) {
		return $redirect_to;
	}

	foreach ( $subscription_ids as $subscription_id ) {
		$subscription = wcs_get_subscription( $subscription_id );

		if ( $subscription && $subscription instanceof WC_Subscription ) {
			$subscription->update_meta_data( '_payment_method', 'redsys' );
			$subscription->update_meta_data( '_payment_method_title', 'Redsys' );
			$subscription->save();
		}
	}

	$redirect_to = add_query_arg( 'bulk_changed_to_redsys', count( $subscription_ids ), $redirect_to );
	return $redirect_to;
}

/**
 * Display admin notice after changing payment method to Redsys.
 */
function redsys_show_admin_notices() {
	if ( isset( $_GET['bulk_changed_to_redsys'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only admin notice after internal redirect.
		$count = absint( wp_unslash( $_GET['bulk_changed_to_redsys'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		printf(
			/* translators: %d: Number of subscriptions updated. */
			'<div class="updated"><p>' . esc_html__( '%d subscriptions have been updated to use Redsys as the payment method.', 'woocommerce-redsys' ) . '</p></div>',
			esc_html( $count )
		);
	}
}
/**
 * Injecta los requisitos de pago personalizados para el API del carrito basado en el contenido del carrito.
 *
 * @return array Lista de características requeridas por los ítems en el carrito.
 */
function redsys_preauth_inject_payment_feature_requirements_for_cart_api() {
	if ( redsys_check_cart_for_preauth_requirement() ) {
		return array( 'redsys_preauth' );
	}

	// Si no hay productos en el carrito que requieran `token_r`, no se añade nada.
	return array();
}
/**
 * Registra los requisitos de pago personalizados para el API del carrito.
 */
add_action(
	'woocommerce_blocks_loaded',
	function () {
		// Registra los requisitos de pago personalizados utilizando el callback para verificar el carrito.
		woocommerce_store_api_register_payment_requirements(
			array(
				'data_callback' => 'redsys_preauth_inject_payment_feature_requirements_for_cart_api',
			)
		);
	}
);
