<?php
/**
 * Class WC_Gateway_Redsys_Global
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 *
 * @since 13.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Utilities\OrderUtil;

/**
 * Gateway class
 */
class WC_Gateway_Redsys_Global {
	/**
	 * Debug
	 *
	 * @var bool
	 */
	public $debug = false;
	/**
	 * Debug
	 *
	 * @var bool
	 */
	public $log = false;
	/**
	 * Mapeo de reemplazos para caracteres específicos.
	 *
	 * @var array
	 */
	const CHAR_REPLACEMENTS = array(
		// Latin Basic & Extended-A.
		'ª' => 'a',
		'º' => 'o',
		'À' => 'A',
		'Á' => 'A',
		'Â' => 'A',
		'Ã' => 'A',
		'Ä' => 'A',
		'Å' => 'A',
		'Æ' => 'AE',
		'Ç' => 'C',
		'È' => 'E',
		'É' => 'E',
		'Ê' => 'E',
		'Ë' => 'E',
		'Ì' => 'I',
		'Í' => 'I',
		'Î' => 'I',
		'Ï' => 'I',
		'Ð' => 'D',
		'Ñ' => 'N',
		'Ò' => 'O',
		'Ó' => 'O',
		'Ô' => 'O',
		'Õ' => 'O',
		'Ö' => 'O',
		'Ù' => 'U',
		'Ú' => 'U',
		'Û' => 'U',
		'Ü' => 'U',
		'Ý' => 'Y',
		'Þ' => 'TH',
		'ß' => 's',
		'à' => 'a',
		'á' => 'a',
		'â' => 'a',
		'ã' => 'a',
		'ä' => 'a',
		'å' => 'a',
		'æ' => 'ae',
		'ç' => 'c',
		'è' => 'e',
		'é' => 'e',
		'ê' => 'e',
		'ë' => 'e',
		'ì' => 'i',
		'í' => 'i',
		'î' => 'i',
		'ï' => 'i',
		'ð' => 'd',
		'ñ' => 'n',
		'ò' => 'o',
		'ó' => 'o',
		'ô' => 'o',
		'õ' => 'o',
		'ö' => 'o',
		'ø' => 'o',
		'ù' => 'u',
		'ú' => 'u',
		'û' => 'u',
		'ü' => 'u',
		'ý' => 'y',
		'þ' => 'th',
		'ÿ' => 'y',
		'Ø' => 'O',

		// Latin Extended-B.
		'Ș' => 'S',
		'ș' => 's',
		'Ț' => 'T',
		'ț' => 't',

		// Currency symbols.
		'€' => 'E',
		'£' => '',

		// Vietnamese diacritics.
		'Ơ' => 'O',
		'ơ' => 'o',
		'Ư' => 'U',
		'ư' => 'u',
		'Ầ' => 'A',
		'ầ' => 'a',
		'Ằ' => 'A',
		'ằ' => 'a',
		'Ề' => 'E',
		'ề' => 'e',
		'Ả' => 'A',
		'ả' => 'a',
		'Ẩ' => 'A',
		'ẩ' => 'a',
		'Ẳ' => 'A',
		'ẳ' => 'a',

		// Pinyin diacritics.
		'Ǖ' => 'U',
		'ǖ' => 'u',
		'Ǘ' => 'U',
		'ǘ' => 'u',
		'Ǚ' => 'U',
		'ǚ' => 'u',
		'Ǜ' => 'U',
		'ǜ' => 'u',

		// Other replacements.
		'&' => '-',
		'<' => ' ',
		'>' => ' ',
		'/' => ' ',
		'"' => ' ',
		"'" => ' ',
		'?' => ' ',
		'¿' => ' ',
		'#' => ' ',
		'@' => ' ',
		'[' => ' ',
		']' => ' ',
	);
	/**
	 * Live URL WS
	 *
	 * @var string
	 */
	public $liveurlws;
	/**
	 * Test URL WS
	 *
	 * @var string
	 */
	public $testurlws;

	/**
	 * Constructor
	 */
	public function __construct() {

		$this->liveurlws = 'https://sis.redsys.es:443/sis/rest/trataPeticionREST';
		$this->testurlws = 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';

		add_action( 'woocommerce_available_payment_gateways', array( $this, 'disable_gateways_preauth' ), 100 );
		add_action( 'woocommerce_available_payment_gateways', array( $this, 'disable_gateways_token_r' ), 10 );
		add_action( 'woocommerce_payment_token_deleted', array( $this, 'handle_token_deleted' ), 10, 2 );
	}
		/**
		 * Debug function
		 *
		 * @param string $log is the log message.
		 */
	public function debug( $log ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$level = 'debug';
			$this->log( 'redsys-global', $log, $level );
		}
	}
	/**
	 * Check if debug logging is active for a given handler.
	 *
	 * Uses a static cache to avoid repeated database lookups.
	 *
	 * @param string $handler The log handler name.
	 * @return bool True if debug is active, false otherwise.
	 *
	 * @since 25.2.0
	 */
	private function is_debug_active( $handler ) {
		static $cache = array();

		if ( isset( $cache[ $handler ] ) ) {
			return $cache[ $handler ];
		}

		// Map handler names that differ from their gateway ID.
		$handler_to_gateway = array(
			'redsysbanktransfer' => 'redsysbank',
			'redsys-pay'         => 'redsys',
			'redsys-express'     => 'redsys',
		);

		$gateway_id = isset( $handler_to_gateway[ $handler ] ) ? $handler_to_gateway[ $handler ] : $handler;
		$settings   = get_option( 'woocommerce_' . $gateway_id . '_settings' );

		$cache[ $handler ] = ( is_array( $settings ) && isset( $settings['debug'] ) && 'yes' === $settings['debug'] );

		return $cache[ $handler ];
	}

	/**
	 * Mask a secret value so it can be written to logs safely.
	 *
	 * Keeps only the last 4 characters of the secret (e.g. the merchant
	 * SHA-256 key) so it never reaches the logs in plain text.
	 *
	 * @param mixed $secret Secret value to mask.
	 *
	 * @return string Masked representation of the secret.
	 *
	 * @since 31.1.0
	 */
	public function mask_secret( $secret ) {
		$secret = (string) $secret;
		if ( '' === $secret ) {
			return '[empty]';
		}
		if ( strlen( $secret ) <= 8 ) {
			return '****';
		}
		return '****' . substr( $secret, -4 );
	}

	/**
	 * Add log function.
	 *
	 * Only logs if debug is active for the given handler's gateway.
	 *
	 * @param string $handler is the log handler.
	 * @param string $message is the log message.
	 * @param string $level is the log level.
	 *
	 * @since 25.1.0
	 */
	public function log( $handler, $message, $level = 'info' ) {
		if ( ! $this->is_debug_active( $handler ) ) {
			return;
		}

		$logger  = wc_get_logger();
		$context = array( 'source' => $handler );

		switch ( $level ) {
			case 'debug':
				$logger->debug( $message, $context );
				break;
			case 'info':
				$logger->info( $message, $context );
				break;
			case 'notice':
				$logger->notice( $message, $context );
				break;
			case 'warning':
				$logger->warning( $message, $context );
				break;
			case 'error':
				$logger->error( $message, $context );
				break;
			case 'critical':
				$logger->critical( $message, $context );
				break;
			case 'alert':
				$logger->alert( $message, $context );
				break;
			case 'emergency':
				$logger->emergency( $message, $context );
				break;
		}
	}
	/**
	 * Get Redsys Ownsetting
	 *
	 * @param string $gateway is the WooCommerce gateway name.
	 */
	public function get_redsys_ownsetting( $gateway ) {

		if ( is_multisite() ) {

			$options = get_option( 'woocommerce_' . $gateway . '_settings' );

			if ( ! empty( $options ) ) {
				$redsys_options = maybe_unserialize( $options );
				if ( array_key_exists( 'ownsetting', $redsys_options ) ) {
					$option_value = $redsys_options['ownsetting'];
					return $option_value;
				} else {
					return false;
				}
			} else {
				return false;
			}
		} else {
			return false;
		}
	}
	/**
	 * Send customer email
	 *
	 * @param int    $order_id Order ID.
	 * @param string $subject Email subject.
	 * @param string $message Email message.
	 * @param string $heading Email heading.
	 */
	public function send_customer_email( $order_id, $subject, $message, $heading ) {
		$order      = wc_get_order( $order_id );
		$email_name = get_option( 'woocommerce_email_from_name' );
		$email_from = get_option( 'woocommerce_email_from_address' );
		$headers[]  = 'Content-Type: text/html; charset=UTF-8';
		$headers[]  = 'From: ' . $email_name . ' <' . $email_from . '>';
		if ( $order ) {
			$mailer          = WC()->mailer();
			$wrapped_message = $mailer->wrap_message( $heading, $message );
			$mailer->send( $order->get_billing_email(), $subject, $wrapped_message );
		}
	}
	/**
	 * Send admin email
	 *
	 * @param int    $order_id Order ID.
	 * @param string $subject Email subject.
	 * @param string $message Email message.
	 * @param string $heading Email heading.
	 */
	public function send_admin_email( $order_id, $subject, $message, $heading ) {
		$order      = wc_get_order( $order_id );
		$email_name = get_option( 'woocommerce_email_from_name' );
		$email_from = get_option( 'woocommerce_email_from_address' );
		$headers[]  = 'Content-Type: text/html; charset=UTF-8';
		$headers[]  = 'From: ' . $email_name . ' <' . $email_from . '>';
		if ( $order ) {
			$mailer          = WC()->mailer();
			$wrapped_message = $mailer->wrap_message( $heading, $message );
			$mailer->send( $email_from, $subject, $wrapped_message );
		}
	}
	/**
	 * Get option from WordPress
	 *
	 * @param string $option Option.
	 */
	public function get_wp_option( $option ) {
		return get_option( $option, false );
	}
	/**
	 * Get option from main site
	 *
	 * @param string $gateway Gateway.
	 */
	public function get_option_from_main_site( $gateway ) {
		$this->debug( 'get_option_from_main_site( $gateway )' );
		$this->debug( 'get_site_option( "redsys_cached" ): ' . get_site_option( 'redsys_cached' ) );
		if ( 'yes' !== get_site_option( 'redsys_cached' ) ) {
			delete_site_option( 'redsys_option_' . $gateway );
			switch_to_blog( 1 );
			$options = get_option( 'woocommerce_' . $gateway . '_settings' );
			restore_current_blog();
			return $options;
		}

		$cached_option = get_site_option( 'redsys_option_' . $gateway );

		if ( false !== $cached_option ) {
			return $cached_option;
		}

		switch_to_blog( 1 );
		$options = get_option( 'woocommerce_' . $gateway . '_settings' );
		restore_current_blog();

		// Considera cambiar esto por un set_transient si el objetivo es cachear.
		update_site_option( 'redsys_option_' . $gateway, $options );

		return $options;
	}
	/**
	 * Get option from main site
	 *
	 * @param string $option Option.
	 * @param string $gateway Gateway.
	 */
	public function get_redsys_option( $option, $gateway ) {
		$options = get_option( 'woocommerce_' . $gateway . '_settings' );

		if ( empty( $options ) ) {
					return 'debug' === $option ? 'yes' : false;
		}

		$redsys_options = maybe_unserialize( $options );

		if ( 'all' === $option ) {
						return $redsys_options;
		}

		return isset( $redsys_options[ $option ] ) ? $redsys_options[ $option ] : ( 'debug' === $option ? 'yes' : false );
	}
	/**
	 * Get the configured order status after successful payment for a specific gateway.
	 *
	 * Reads from the centralized Order Status Management settings.
	 * Falls back to the old per-gateway 'orderdo' setting if the new option
	 * does not exist yet. Ultimate fallback is 'processing'.
	 *
	 * @param string $gateway_id The WooCommerce gateway ID.
	 * @return string 'processing' or 'completed'.
	 */
	public function get_order_status_after_payment( $gateway_id ) {
		$option_key = 'redsys_autocomplete_' . $gateway_id;
		$status     = get_option( $option_key, false );

		if ( false === $status ) {
			$old_orderdo = $this->get_redsys_option( 'orderdo', $gateway_id );
			if ( $old_orderdo && in_array( $old_orderdo, array( 'processing', 'completed' ), true ) ) {
				$status = $old_orderdo;
			} else {
				$status = 'processing';
			}
			update_option( $option_key, $status );
		}

		return in_array( $status, array( 'processing', 'completed' ), true ) ? $status : 'processing';
	}
	/**
	 * Get the configured order status after preauthorization confirmation.
	 *
	 * @return string 'completed' or 'processing'.
	 */
	public function get_preauth_confirmed_status() {
		$status = get_option( 'redsys_preathorize_status', 'completed' );
		return in_array( $status, array( 'processing', 'completed' ), true ) ? $status : 'completed';
	}
	/**
	 * Get the configured order status for virtual-only orders.
	 *
	 * @return string 'none', 'processing' or 'completed'.
	 */
	public function get_virtual_order_status() {
		$status = get_option( 'redsys_virtual_order_status', 'none' );
		return in_array( $status, array( 'none', 'processing', 'completed' ), true ) ? $status : 'none';
	}
	/**
	 * Check if an order contains only virtual products.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool True if all products in the order are virtual.
	 */
	public function order_has_only_virtual_products( $order ) {
		$items = $order->get_items();
		if ( empty( $items ) ) {
			return false;
		}
		foreach ( $items as $item ) {
			$product = $item->get_product();
			if ( ! $product || ! $product->is_virtual() ) {
				return false;
			}
		}
		return true;
	}
		/**
		 * Return help notice
		 */
	public function return_help_notice() {
		$wizard_url = admin_url( 'admin.php?page=redsys-onboarding' );
		?>
				<p>
						<a href="<?php echo esc_url( $wizard_url ); ?>" class="button button-primary">
		<?php esc_html_e( 'Launch Redsys setup guide', 'woocommerce-redsys' ); ?>
						</a>
				</p>
		<?php
		$guias  = 'https://plugins.joseconti.com/tutoriales/';
		$faq    = 'https://plugins.joseconti.com/redsys-for-woocommerce/';
		$ticket = 'https://plugins.joseconti.com/soporte/';
		printf(
			wp_kses(
				'<div class="redsysnotice">
                                <span class="dashicons dashicons-welcome-learn-more redsysnotice-dash"></span>
                                <span class="redsysnotice__content">' .
				// translators: Links to Jose Conti Redsys website Guides, Faq and Suport tickets.
				__( 'For Redsys Help: Check the website <a href="%1$s" target="_blank" rel="noopener">Guides</a> for setup <a href="%2$s" target="_blank" rel="noopener">FAQ page</a> for working problems, or open a <a href="%3$s" target="_blank" rel="noopener"> Ticket</a> for support', 'woocommerce-redsys' ) . '<span></div>',
				array(
					'a'    => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
					'div'  => array(
						'class' => array(),
					),
					'span' => array(
						'class' => array(),
					),
				)
			),
			esc_url( $guias ),
			esc_url( $faq ),
			esc_url( $ticket )
		);
	}
	/**
	 * Get Redsys Order Number
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_redsys_order_number( $order_id ) {
		return $this->get_order_meta( $order_id, '_payment_order_number_redsys', true );
	}
	/**
	 * Get Redsys token R
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_redsys_token_r( $order_id ) {

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			$this->debug( 'get_redsys_token_r: FALSE' );
			return false;
		}

		foreach ( $order->get_items() as $item ) {
			$product_id = $item->get_product_id();
			$get        = get_post_meta( $product_id, '_redsystokenr', true );
			if ( 'yes' === $get ) {
				return true;
			}
		}

		$this->debug( 'get_redsys_token_r: FALSE' );
		return false;
	}
	/**
	 * Check if order needs preauth
	 *
	 * @param int $order_id Order ID.
	 */
	public function order_needs_preauth( $order_id ) {
		$order = is_a( $order_id, 'WC_Abstract_Order' ) ? $order_id : wc_get_order( $order_id );

		if ( ! $order ) {
			return false;
		}

		if ( 'yes' === $this->get_redsys_option( 'redsyspreauthall', 'redsys' ) ) {
			return true;
		}

		foreach ( $order->get_items() as $item ) {
			if ( 'yes' === get_post_meta( $item->get_product_id(), '_redsyspreauth', true ) ) {
				return true;
			}
		}

		return false;
	}
	/**
	 * Get Parend Order ID from Subscriptin ID.
	 *
	 * @param int $subscription_id Subscription ID.
	 */
	public function get_order_id_from_subscription( $subscription_id ) {
		if ( function_exists( 'wcs_is_subscription' ) ) {
			if ( wcs_is_subscription( $subscription_id ) ) {
				if ( function_exists( 'wcs_get_subscription' ) ) {
					$subscription = wcs_get_subscription( $subscription_id );
					$order_id     = $subscription->get_parent_id();
					return $order_id;
				}
			}
			return false;
		}
		return false;
	}
	/**
	 * Check if order needs subscription
	 *
	 * @param int $product_id Order ID.
	 */
	public function check_redsys_subscription_checkout( $product_id ) {

		$get = get_post_meta( $product_id, '_redsystokenr', true );

		if ( 'yes' === $get ) {
			return true;
		} else {
			return false;
		}
	}
	/**
	 * Check if order needs subscription
	 *
	 * @param int $product_id Order ID.
	 */
	public function check_yith_subscription_checkout( $product_id ) {

		if ( defined( 'YITH_YWSBS_PREMIUM' ) || defined( 'YITH_YWSBS_VERSION' ) ) {
			$get = get_post_meta( $product_id, '_ywsbs_subscription', true );

			if ( 'yes' === $get ) {
				return true;
			} else {
				return false;
			}
		}
		return false;
	}
	/**
	 * Check if order needs subscription
	 *
	 * @param int $product_id Order ID.
	 */
	public function check_sumo_subscription_checkout( $product_id ) {

		if ( defined( 'SUMO_SUBSCRIPTIONS_PLUGIN_FILE' ) ) {
			$get = (string) get_post_meta( $product_id, 'sumo_susbcription_status', true );

			if ( '1' === $get ) {
				return true;
			} else {
				return false;
			}
		}
		return false;
	}
	/**
	 * Check if order needs subscription
	 *
	 * @param int $product_id Order ID.
	 */
	public function check_subscription_aswc_checkout( $product_id ) {

		if ( function_exists( 'aswc_check_product_is_subscriptionn' ) ) {
			$product = wc_get_product( $product_id );
			if ( ! is_object( $product ) ) {
				return false;
			}
			if ( aswc_check_product_is_subscription( $product ) || aswc_check_variable_product_is_subscription( $product ) ) {
				return true;
			}
			return false;
		} else {
			return false;
		}
	}
	/**
	 * Check if Subscriptions for WooCommerce product is a subscription.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return bool
	 */
	public function check_wps_subscription_checkout( $product_id ) {

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return false;
		}

		if ( function_exists( 'wps_sfw_check_product_is_subscription' ) && wps_sfw_check_product_is_subscription( $product ) ) {
			return true;
		}

		if ( function_exists( 'wps_sfw_check_variable_product_is_subscription' ) && wps_sfw_check_variable_product_is_subscription( $product ) ) {
			return true;
		}

		$meta_keys = array( '_wps_sfw_product', 'wps_sfw_variable_product' );
		foreach ( $meta_keys as $meta_key ) {
			if ( 'yes' === get_post_meta( $product_id, $meta_key, true ) ) {
				return true;
			}
		}

		$parent_id = $product->get_parent_id();
		if ( $parent_id ) {
			foreach ( $meta_keys as $meta_key ) {
				if ( 'yes' === get_post_meta( $parent_id, $meta_key, true ) ) {
					return true;
				}
			}
		}

		return false;
	}
	/**
	 * Check if product is a WBTE WC Subscription product.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public function check_wbte_wc_subscription_checkout( $product_id ) {

		if ( ! defined( 'WBTE_WC_SUBSCRIPTION_VERSION' ) ) {
			return false;
		}

		if ( 'yes' === get_post_meta( $product_id, '_is_wbte_wc_subscription_product', true ) ) {
			return true;
		}

		$product = wc_get_product( $product_id );
		if ( $product ) {
			$parent_id = $product->get_parent_id();
			if ( $parent_id && 'yes' === get_post_meta( $parent_id, '_is_wbte_wc_subscription_product', true ) ) {
				return true;
			}
		}

		return false;
	}
	/**
	 * Check if a product is a WPSubscription (ConversWP) subscription product.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public function check_wpsubscription_checkout( $product_id ) {

		if ( ! defined( 'WP_SUBSCRIPTION_VERSION' ) ) {
			return false;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return false;
		}

		if ( $product->get_meta( '_subscrpt_enabled' ) ) {
			return true;
		}

		$parent_id = $product->get_parent_id();
		if ( $parent_id ) {
			$parent = wc_get_product( $parent_id );
			if ( $parent && $parent->get_meta( '_subscrpt_enabled' ) ) {
				return true;
			}
		}

		return false;
	}
	/**
	 * Copy Redsys payment meta to WBTE WC Subscription objects.
	 *
	 * Called after successful payment for orders containing WBTE subscriptions.
	 * Copies payment details from the parent order to each subscription object
	 * so they are visible in the WBTE admin panel.
	 *
	 * @param int $order_id Order ID.
	 */
	public function copy_redsys_meta_to_wbte_subscriptions( $order_id ) {

		if ( ! defined( 'WBTE_WC_SUBSCRIPTION_VERSION' ) || ! function_exists( 'wbte_subs_get_order' ) ) {
			return;
		}

		if ( ! $this->check_order_has_wbte_subscription( $order_id ) ) {
			return;
		}

		$this->debug( 'copy_redsys_meta_to_wbte_subscriptions: order_id ' . $order_id );

		$order_wrapper = wbte_subs_get_order( $order_id );
		if ( ! $order_wrapper ) {
			return;
		}

		$subscriptions = $order_wrapper->get_subscriptions( 'objects' );
		if ( empty( $subscriptions ) ) {
			$this->debug( 'copy_redsys_meta_to_wbte_subscriptions: no subscriptions found' );
			return;
		}

		$meta_keys = array(
			'_payment_order_number_redsys',
			'_payment_terminal_redsys',
			'_authorisation_code_redsys',
			'_corruncy_code_redsys',
			'_redsys_secretsha256',
			'_order_fuc_redsys',
		);

		$order = $this->get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		foreach ( $subscriptions as $subscription ) {
			foreach ( $meta_keys as $meta_key ) {
				$value = $this->get_order_meta( $order_id, $meta_key, true );
				if ( ! empty( $value ) ) {
					$subscription->update_meta_data( $meta_key, $value );
				}
			}

			$subscription->update_meta_data( '_payment_method', $order->get_payment_method() );
			$subscription->update_meta_data( '_payment_method_title', $order->get_payment_method_title() );
			$subscription->save();

			$this->debug( 'copy_redsys_meta_to_wbte_subscriptions: copied meta to subscription #' . $subscription->get_id() );
		}
	}
	/**
	 * Check if order needs subscription
	 *
	 * @param int $product_id Order ID.
	 */
	public function check_woo_subscription_checkout( $product_id ) {

		if ( class_exists( 'WC_Subscriptions_Product' ) && WC_Subscriptions_Product::is_subscription( $product_id ) ) {
			return true;
		} else {
			return false;
		}
	}
	/**
	 * Check if order needs subscription
	 *
	 * @param int $product_id Order ID.
	 */
	public function check_all_woo_subscription_checkout( $product_id ) {

		$get = get_post_meta( $product_id, '_ywsbs_subscription', true );

		if ( 'yes' === $get ) {
			return true;
		} else {
			return false;
		}
	}
	/**
	 * Clean data
	 *
	 * @param string $out Data to clean.
	 *
	 * @return string
	 */
	public function clean_data( $out ) {
		return strtr( $out, self::CHAR_REPLACEMENTS );
	}
	/**
	 * Get Order
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_order( $order_id ) {
		$order = wc_get_order( $order_id );
		return $order;
	}
	/**
	 * Set Txnid
	 *
	 * @param int $token_id Token ID.
	 * @param int $redsys_txnid Redsys Txnid.
	 */
	public function set_txnid( $token_id, $redsys_txnid ) {
		if ( $redsys_txnid ) {
			update_option( 'txnid_' . $token_id, $redsys_txnid );
		}
	}
	/**
	 * Set Token Type
	 *
	 * @param int $token_id Token ID.
	 * @param int $type Type.
	 */
	public function set_token_type( $token_id, $type ) {
		if ( $token_id && $type ) {
			update_option( 'token_type_' . $token_id, $type );
		}
	}
	/**
	 * Get Txnid
	 *
	 * @param int $token_id Token ID.
	 */
	public function get_txnid( $token_id ) {
		$this->debug( 'get_txnid( $token_id )' );
		$this->debug( '$token_id: ' . $token_id );
		if ( $token_id ) {
			$this->debug( 'Hay Token ID' );
			$redsys_txnid = trim( (string) get_option( 'txnid_' . $token_id, '' ) );
			$this->debug( '$redsys_txnid: ' . $redsys_txnid );
			if ( $redsys_txnid && ! empty( $redsys_txnid ) && '' !== $redsys_txnid ) {
				$this->debug( 'Hay $redsys_txnid' );
				return trim( $redsys_txnid );
			} else {
				$this->debug( 'No hay $redsys_txnid' );
				$redsys_txnid = trim( (string) get_option( 'txnid_' . WCRed()->get_token_by_id( $token_id ), '' ) );
				if ( $redsys_txnid ) {
					return $redsys_txnid;
				}
			}
			return '999999999999999'; // Temporal return for old tokens.
		}
		return false;
	}
	/**
	 * Get Token Type
	 *
	 * @param int $token_id Token ID.
	 */
	public function get_token_type( $token_id ) {
		if ( $token_id ) {
			$redsys_token_type = trim( (string) get_option( 'token_type_' . $token_id, '' ) );
			if ( 'R' === $redsys_token_type || 'C' === $redsys_token_type ) {
				return $redsys_token_type;
			} else {
				$redsys_token_type = get_option( 'token_type_' . $this->get_token_by_id( $token_id ), false );
				if ( 'R' === $redsys_token_type || 'C' === $redsys_token_type ) {
					return $redsys_token_type;
				}
			}
			return 'R'; // Temporal return for old tokens.
		}
		return false;
	}
	/**
	 * What to do with token
	 *
	 * @param string $token_id Token.
	 *
	 * @return bool Returns true if the token can be used, false otherwise.
	 */
	public function maybe_use_token( $token_id ) {
		$error_e174 = WCRed()->get_redsys_transient( 'redsys_E174_' . $token_id );
		if ( 'E174' === $error_e174 ) {
			return false;
		}
		return true;
	}
	/**
	 * What to do with token
	 *
	 * @param WC_Order $order Order.
	 * @param string   $token_id Token.
	 * @param string   $error_code Error code.
	 *
	 * @return string|false
	 */
	public function check_token_error( $order = false, $token_id = false, $error_code = false ) {
		if ( ! $order || ! $token_id || ! $error_code ) {
			return false;
		}
		$this->debug( 'check_token_error( $token_id, $error_code = false )' );
		$this->debug( '$token_id: ' . $token_id );
		$this->debug( '$error_code: ' . $error_code );
		$error_e174 = WCRed()->get_redsys_transient( 'redsys_E174_' . $token_id );
		if ( 'E174' === $error_e174 ) {
			return 'waiting';
		}
		/**
		 * 115: Titular de la tarjeta no identificado o cuenta cancelada. No reintentar.
		 * 172: Denegada, no repetir.
		 * 173: Denegada, no repetir sin actualizar datos de la tarjeta.
		 * 174: Denegada, no repetir antes de 72 horas.
		 */
		if (
			'0115' === $error_code ||
			'115' === $error_code ||
			'0172' === $error_code ||
			'172' === $error_code ||
			'0173' === $error_code ||
			'173' === $error_code
			) {
			// Hay que eliminar el token.
			$token = WC_Payment_Tokens::get( $token_id );
			if ( $token ) {
				$order_id    = $order->get_id();
				$card_number = $token->get_last4();
				$subject     = esc_html__( 'Your Credit Card has been Deleted', 'woocommerce-redsys' );
				$heading     = esc_html__( 'Credit Card Deleted', 'woocommerce-redsys' );
				/* translators: 1: last 4 digits of card, 2: my account payment methods URL */
				$message = sprintf(
					esc_html__( 'Your credit card ending in %1$s has been removed because the issuer has indicated that the card has been cancelled or is no longer valid (error code: %2$s). If you wish to continue enjoying your subscription, please add a new payment method at: %3$s', 'woocommerce-redsys' ),
					$card_number ? $card_number : '****',
					$error_code,
					'<a href="' . esc_url( wc_get_account_endpoint_url( 'payment-methods' ) ) . '">' . esc_html__( 'My account > Payment Methods > Add new Payment Method', 'woocommerce-redsys' ) . '</a>'
				);
				$this->send_customer_email( $order_id, $subject, $message, $heading );

				// Notify admin.
				$admin_subject = esc_html__( 'Credit Card Removed for a Customer', 'woocommerce-redsys' );
				$admin_heading = esc_html__( 'Credit Card Automatically Removed', 'woocommerce-redsys' );
				/* translators: 1: last 4 digits of card, 2: error code, 3: order ID */
				$admin_message = sprintf(
					esc_html__( 'The credit card ending in %1$s has been automatically removed due to Redsys response code %2$s (card cancelled or no longer valid). Order: #%3$s. The customer has been notified to add a new payment method.', 'woocommerce-redsys' ),
					$card_number ? $card_number : '****',
					$error_code,
					$order_id
				);
				$this->send_admin_email( $order_id, $admin_subject, $admin_message, $admin_heading );

				WC_Payment_Tokens::delete( $token_id );
				return 'delete_token';
			}
			return 'no_token';

		}
		if (
			'0174' === $error_code ||
			'174' === $error_code
			) {
			// Esperar 72 horas.
			WCRed()->set_redsys_transient( 'redsys_E174_' . $token_id, 'E174', 72 * HOUR_IN_SECONDS );
			return 'waiting';
		}
		return 'normal_error';
	}
	/**
	 * Get DS Error
	 */
	public function get_ds_error() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'dserrors.php';

		$dserrors = array();
		$dserrors = redsys_return_dserrors();
		return $dserrors;
	}
	/**
	 * Get DS Response
	 */
	public function get_ds_response() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'dsresponse.php';

		$dsresponse = array();
		$dsresponse = redsys_return_dsresponse();
		return $dsresponse;
	}
	/**
	 * Get msg error
	 */
	public function get_msg_error() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'insiteerrors.php';

		$msgerrors = array();
		$msgerrors = redsys_return_insiteerrors();
		return $msgerrors;
	}
	/**
	 * Get country codes
	 */
	public function get_country_codes_phone() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'countries-2.php';

		$countries = array();
		$countries = redsys_get_country_code_2();
		return $countries;
	}
	/**
	 * Get country codes 2
	 *
	 * @param string $country_code_2 Country Code 2.
	 */
	public function get_country_codes_2( $country_code_2 ) {

		$countries = array();
		$countries = $this->get_country_codes_phone();

		if ( $countries ) {
			foreach ( $countries as $country => $valor ) {
				$country_2_up = strtoupper( $country_code_2 );
				if ( $country_2_up === $country ) {
					return $valor;
				} else {
					continue;
				}
			}
		}
		return false;
	}
	/**
	 * Get country codes
	 */
	public function get_country_codes() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'countries.php';

		$countries = array();
		$countries = redsys_get_country_code();
		return $countries;
	}
	/**
	 * Get country codes 3
	 *
	 * @param string $country_code_2 Country code 2.
	 */
	public function get_country_codes_3( $country_code_2 ) {

		$countries = array();
		$countries = $this->get_country_codes();

		if ( $countries ) {
			foreach ( $countries as $country => $valor ) {
				$country_2_up = strtoupper( $country_code_2 );
				if ( $country_2_up === $country ) {
					return $valor;
				} else {
					continue;
				}
			}
		}
		return false;
	}
	/**
	 * Obtiene la descripción en inglés para un código de transacción de Redsys.
	 *
	 * @param string|int $code Código de transacción (por ejemplo, '0', '1', '7', etc.).
	 * @return string Descripción en inglés asociada al código, o un texto indicando
	 *                que no se encontró si el código no existe en el array.
	 */
	public function get_transaction_type_by_code( $code ) {
		// Incluimos el archivo donde se define la función redsys_return_responsecodes().
		include_once REDSYS_PLUGIN_DATA_PATH_P . 'transaction-type.php';

		// Obtenemos el array asociativo con los códigos y sus descripciones.
		$responsecodes = redsys_get_transaction_types();

		// Convertimos el $code a cadena (por si viene como entero).
		$code_as_string = (string) $code;

		// Verificamos si existe la clave en el array. Si existe, la retornamos. Si no, devolvemos "Unknown code".
		if ( isset( $responsecodes[ $code_as_string ] ) ) {
			return $responsecodes[ $code_as_string ];
		}

		// Por si el código no está definido en el array.
		return __( 'Unknown transaction type code', 'woocommerce-redsys' );
	}
	/**
	 * Check if is DS Error
	 *
	 * @param string $error_code Error code.
	 */
	public function is_ds_error( $error_code = null ) {

		$ds_errors = array();
		$ds_errors = $this->get_ds_error();

		if ( $error_code ) {
			foreach ( $ds_errors as $ds_error => $value ) {
				if ( (string) $ds_error === (string) $error_code ) {
					return true;
				} else {
					continue;
				}
			}
			return false;
		}
		return false;
	}
	/**
	 * Check if is DS Response
	 *
	 * @param string $error_code Error code.
	 */
	public function is_ds_response( $error_code = null ) {

		$ds_response  = array();
		$ds_responses = $this->get_ds_response();

		if ( $error_code ) {
			foreach ( $ds_responses as $ds_response => $value ) {
				if ( (string) $ds_response === (string) $error_code ) {
					return true;
				}
				continue;
			}
			return false;
		}
		return false;
	}
	/**
	 * Check if is msg error
	 *
	 * @param string $error_code Error code.
	 */
	public function is_msg_error( $error_code = null ) {

		$msg_errors = array();
		$msg_errors = $this->get_msg_error();

		if ( $error_code ) {
			foreach ( $msg_errors as $msg_error => $value ) {
				if ( (string) $msg_error === (string) $error_code ) {
					return true;
				} else {
					continue;
				}
			}
			return false;
		}
		return false;
	}
	/**
	 * Get msg Error by code
	 *
	 * @param string $error_code Error code.
	 */
	public function get_msg_error_by_code( $error_code = null ) {

		$smg_errors = array();
		$smg_errors = $this->get_msg_error();

		if ( $error_code ) {
			if ( ! empty( $error_code ) ) {
				if ( ! empty( $smg_errors ) ) {
					foreach ( $smg_errors as $msg_error => $value ) {
						if ( (string) $msg_error === (string) $error_code ) {
							return $value;
						} else {
							continue;
						}
					}
				}
			} else {
				return false;
			}
		}
		return false;
	}
	/**
	 * Get Error by code
	 *
	 * @param string $error_code Error code.
	 */
	public function get_error_by_code( $error_code = null ) {

		$ds_errors = array();
		$ds_errors = $this->get_ds_error();

		if ( $error_code ) {
			if ( ! empty( $error_code ) ) {
				if ( ! empty( $ds_errors ) ) {
					foreach ( $ds_errors as $ds_error => $value ) {
						if ( (string) $ds_error === (string) $error_code ) {
							return $value;
						} else {
							continue;
						}
					}
				}
			} else {
				return false;
			}
		}
		return false;
	}
	/**
	 * Get Response by code
	 *
	 * @param string $error_code Error code.
	 */
	public function get_response_by_code( $error_code = null ) {

		$ds_responses = array();
		$ds_responses = $this->get_ds_response();

		if ( $error_code ) {
			if ( ! empty( $error_code ) ) {
				if ( ! empty( $ds_responses ) ) {
					foreach ( $ds_responses as $ds_response => $value ) {
						if ( (string) $ds_response === (string) $error_code ) {
							return $value;
						} else {
							continue;
						}
					}
				}
			} else {
				return false;
			}
		}
		return false;
	}
	/**
	 * Check if is Redsys Error
	 *
	 * @param string $error_code Error code.
	 */
	public function is_redsys_error( $error_code = null ) {

		if ( $error_code ) {
			if ( $this->is_ds_error( $error_code ) ) {
				return true;
			} elseif ( $this->is_ds_response( $error_code ) ) {
				return true;
			} elseif ( $this->is_msg_error( $error_code ) ) {
				return true;
			} else {
				return false;
			}
		}
		return false;
	}
	/**
	 * Get Redsys Error
	 *
	 * @param string $error_code Error code.
	 */
	public function get_error( $error_code = null ) {

		if ( $error_code ) {
			if ( $this->is_ds_error( $error_code ) ) {
				return $this->get_error_by_code( $error_code );
			} elseif ( $this->is_ds_response( $error_code ) ) {
				return $this->get_response_by_code( $error_code );
			} elseif ( $this->is_msg_error( $error_code ) ) {
				return $this->get_msg_error_by_code( $error_code );
			} else {
				return false;
			}
		}
		return false;
	}
	/**
	 * Get error type
	 *
	 * @param string $error_code Error code.
	 */
	public function get_error_type( $error_code = null ) {

		if ( $error_code ) {
			if ( $this->is_ds_error( $error_code ) ) {
				return 'ds_error';
			} elseif ( $this->is_ds_response( $error_code ) ) {
				return 'ds_response';
			} elseif ( $this->is_msg_error( $error_code ) ) {
				return 'msg_error';
			} else {
				return false;
			}
		}
		return false;
	}
	/**
	 * Get currencies
	 */
	public function get_currencies() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'currencies.php';

		$currencies = array();
		$currencies = redsys_return_currencies();
		return $currencies;
	}
	/**
	 * Get allowed currencies
	 */
	public function allowed_currencies() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'allowed-currencies.php';

		$currencies = array();
		$currencies = redsys_return_allowed_currencies();
		return $currencies;
	}
	/**
	 * Get Redsys languages
	 */
	public function get_redsys_languages() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'languages.php';

		$languages = array();
		$languages = redsys_return_languages();
		return $languages;
	}
	/**
	 * Get Redsys WP languages
	 */
	public function get_redsys_wp_languages() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'wplanguages.php';

		$languages = array();
		$languages = redsys_return_all_languages_code();
		return $languages;
	}
	/**
	 * Get Order types
	 */
	public function get_orders_type() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'redsys-types.php';

		$types = array();
		$types = redsys_return_types();
		return $types;
	}
	/**
	 * Get lang code
	 *
	 * @param string $lang Language.
	 */
	public function get_lang_code( $lang = 'en' ) {

		$lang = trim( $lang );

		$languages = array();
		$languages = $this->get_redsys_wp_languages();

		if ( ! empty( $languages ) ) {
			foreach ( $languages as $language => $value ) {
				if ( (string) $language === (string) $lang ) {
					return $value;
				} else {
					continue;
				}
			}
			return '2';
		}
		return '2';
	}
	/**
	 * Get Order types
	 */
	public function get_orders_number_type() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'number-order-type.php';

		$types = array();
		$types = redsys_return_number_order_type();
		return $types;
	}
	/**
	 * Check if order exist
	 *
	 * @param string $order_id Order ID.
	 */
	public function order_exist( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( empty( $order ) ) {
			return false;
		}
		return true;
	}
	/**
	 * Check if post exist
	 *
	 * @param string $order_id Order ID.
	 */
	public function post_exist( $order_id ) {
		$post_status = get_post_status( $order_id );

		if ( false === $post_status ) {
			return false;
		} else {
			return true;
		}
	}
	/**
	 * Check if order is redsys order
	 *
	 * @param string $order_id Order ID.
	 * @param string $type Order type.
	 */
	public function is_redsys_order( $order_id, $type = null ) {

		$order = wc_get_order( $order_id );

		if ( $order ) {

			$gateway      = $order->get_payment_method();
			$redsys_types = $this->get_orders_type();

			if ( empty( $redsys_types ) ) {
				return false;
			}

			if ( $type ) {
				return $gateway === $type;
			}

			foreach ( $redsys_types as $redsys_type ) {
				if ( (string) $redsys_type === (string) $gateway ) {
					return true;
				}
			}
		}
	}
	/**
	 * Get Gateway
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_gateway( $order_id ) {

		$post_status = $this->order_exist( $order_id );

		if ( $post_status ) {
			$order   = new WC_Order( $order_id );
			$gateway = $order->get_payment_method();
			return $gateway;
		} else {
			return false;
		}
	}
	/**
	 * Get Order date
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_order_date( $order_id ) {
		$date_decoded = str_replace( '%2F', '/', $this->get_order_meta( $order_id, '_payment_date_redsys', true ) );
		if ( ! $date_decoded ) {
			return false;
		}
		return $date_decoded;
	}
	/**
	 * Get Order de
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_order_hour( $order_id ) {
		$hour_decoded = str_replace( '%3A', ':', $this->get_order_meta( $order_id, '_payment_hour_redsys', true ) );
		if ( ! $hour_decoded ) {
			return false;
		}
		return $hour_decoded;
	}
	/**
	 * Get email ID Meta
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_email_id( $order_id ) {
		$email_id = $this->get_order_meta( $order_id, '_redsys_email_post_id', true );
		if ( ! $email_id ) {
			return false;
		}
		return $email_id;
	}
	/**
	 * Get Order auth
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_order_auth( $order_id ) {
		$auth = $this->get_order_meta( $order_id, '_authorisation_code_redsys', true );
		if ( ! $auth ) {
			return false;
		}
		return $auth;
	}
	/**
	 * Get Order Number
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_order_mumber( $order_id ) {
		$number = $this->get_order_meta( $order_id, '_payment_order_number_redsys', true );
		if ( ! $number ) {
			return false;
		}
		return $number;
	}
	/**
	 * Get order auth refund.
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_order_auth_refund( $order_id ) {
		$auth = $this->get_order_meta( $order_id, '_authorisation_code_refund_redsys', true );
		if ( ! $auth ) {
			return false;
		}
		return $auth;
	}
	/**
	 * Get Order Paygold Link
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_order_pay_gold_link( $order_id ) {
		$link = $this->get_order_meta( $order_id, '_paygold_link_redsys', true );
		if ( ! $link ) {
			return false;
		}
		return $link;
	}
	/**
	 * Set Order Paygold Link
	 *
	 * @param string $order_id Order ID.
	 * @param string $link Link.
	 */
	public function set_order_paygold_link( $order_id, $link ) {
		$this->update_order_meta( $order_id, '_paygold_link_redsys', $link );
	}
	/**
	 * Update order meta.
	 *
	 * @param int    $post_id Post ID.
	 * @param array  $meta_key_array Meta keys array.
	 * @param string $meta_value Meta value.
	 *
	 * @return void
	 */
	public function update_order_meta( $post_id, $meta_key_array, $meta_value = false ) {
		$this->debug( 'Function update_order_meta()' );
		if ( ! is_array( $meta_key_array ) ) {
			$meta_keys = array( $meta_key_array => $meta_value );
		} else {
			$meta_keys = $meta_key_array;
		}
		$order_id = $this->get_order_meta( $post_id, 'post_id', true );
		if ( $order_id ) {
			$post_id = $order_id;
			$order   = wc_get_order( $post_id );
		} else {
			$order = wc_get_order( $post_id );
		}
		foreach ( $meta_keys as $meta_key => $meta_value ) {
			$this->debug( '$post_id: ' . $post_id );
			$this->debug( '$meta_key: ' . $meta_key );
			$this->debug( '$meta_value: ' . $meta_value );
			$order->update_meta_data( $meta_key, $meta_value );
		}
		$order->save();
	}
	/**
	 * Get order meta.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $key Meta key.
	 * @param bool   $single Single.
	 * @param string $context Context.
	 *
	 * @return mixed
	 */
	public function get_order_meta( $order_id, $key, $single = true, $context = false ) {

		$order = wc_get_order( $order_id );
		if ( $order && is_string( $key ) ) {
			$getter_context = $context ? $context : 'view';

			if (
				0 === strpos( $key, '_billing_' ) ||
				0 === strpos( $key, '_shipping_' ) ||
				'_payment_method' === $key ||
				'_payment_method_title' === $key
			) {
				$getter = 'get' . $key;
				if ( is_callable( array( $order, $getter ) ) ) {
					return $order->{$getter}( $getter_context );
				}
			}

			return $order->get_meta( $key, $single, $context );
		}
		return false;
	}
	/**
	 * Legacy per-order transient bag. Restored for back-compat with any
	 * external integrations that may have called these method names directly,
	 * now backed by the wp_options-based helpers below to avoid object cache
	 * eviction.
	 *
	 * @param array  $data     Data.
	 * @param string $order_id Order ID.
	 */
	public function set_transient( $data = false, $order_id = false ) {
		if ( ! $order_id || ! $data ) {
			return false;
		}
		if ( is_array( $data ) ) {
			$data = array( $data );
		}
		$serialized = maybe_serialize( $data );
		$this->set_redsys_transient( 'redsys_transients_' . $order_id, $serialized, 3600 );
	}
	/**
	 * Legacy per-order transient getter. See set_transient() above.
	 *
	 * @param string $order_id Order ID.
	 */
	public function get_transient( $order_id = false ) {
		if ( ! $order_id ) {
			return false;
		}
		$transient = $this->get_redsys_transient( 'redsys_transients_' . $order_id );
		if ( $transient ) {
			$transient = maybe_unserialize( $transient );
			return $transient;
		}
		return false;
	}
	/**
	 * Save InSite temporary data as a single serialized option.
	 * Uses update_option with autoload=false to always persist to database,
	 * bypassing object cache issues that affect transients.
	 * Merges with existing data for incremental updates.
	 *
	 * @param string $order_id The Redsys order number.
	 * @param array  $data     Key-value pairs to store.
	 * @return bool True on success.
	 */
	public function set_insite_data( $order_id, $data ) {
		if ( ! $order_id || ! is_array( $data ) ) {
			return false;
		}
		$existing = get_option( '_redsys_insite_' . $order_id, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}
		$merged             = array_merge( $existing, $data );
		$merged['_created'] = isset( $existing['_created'] ) ? $existing['_created'] : time();
		$merged['_updated'] = time();
		return update_option( '_redsys_insite_' . $order_id, $merged, false );
	}
	/**
	 * Get InSite temporary data. Auto-expires after 24 hours.
	 *
	 * @param string $order_id The Redsys order number.
	 * @return array|false The data array, or false if not found/expired.
	 */
	public function get_insite_data( $order_id ) {
		if ( ! $order_id ) {
			return false;
		}
		$data = get_option( '_redsys_insite_' . $order_id, false );
		if ( ! $data || ! is_array( $data ) ) {
			return false;
		}
		if ( isset( $data['_created'] ) && ( time() - $data['_created'] ) > DAY_IN_SECONDS ) {
			$this->delete_insite_data( $order_id );
			return false;
		}
		return $data;
	}
	/**
	 * Get a single value from InSite temporary data.
	 *
	 * @param string $order_id The Redsys order number.
	 * @param string $key      The data key.
	 * @return mixed The value, or false if not found.
	 */
	public function get_insite_value( $order_id, $key ) {
		$data = $this->get_insite_data( $order_id );
		return ( $data && isset( $data[ $key ] ) ) ? $data[ $key ] : false;
	}
	/**
	 * Delete InSite temporary data and associated reverse lookups.
	 *
	 * @param string $order_id The Redsys order number.
	 * @return bool True if deleted.
	 */
	public function delete_insite_data( $order_id ) {
		if ( ! $order_id ) {
			return false;
		}
		$data = get_option( '_redsys_insite_' . $order_id, array() );
		if ( is_array( $data ) && ! empty( $data['_rl_keys'] ) ) {
			foreach ( $data['_rl_keys'] as $rl_key ) {
				delete_option( '_redsys_insite_rl_' . $rl_key );
			}
		}
		return delete_option( '_redsys_insite_' . $order_id );
	}
	/**
	 * Save a 3DS reverse lookup (MD→order, TransID→order).
	 * Also registers the lookup key in the main data for cleanup.
	 *
	 * @param string $lookup_key The 3DS identifier (MD or TransID).
	 * @param string $order_id   The Redsys order number.
	 * @return bool True on success.
	 */
	public function set_insite_reverse_lookup( $lookup_key, $order_id ) {
		if ( ! $lookup_key || ! $order_id ) {
			return false;
		}
		update_option( '_redsys_insite_rl_' . $lookup_key, $order_id, false );
		$data = get_option( '_redsys_insite_' . $order_id, array() );
		if ( is_array( $data ) ) {
			if ( ! isset( $data['_rl_keys'] ) ) {
				$data['_rl_keys'] = array();
			}
			if ( ! in_array( $lookup_key, $data['_rl_keys'], true ) ) {
				$data['_rl_keys'][] = $lookup_key;
				update_option( '_redsys_insite_' . $order_id, $data, false );
			}
		}
		return true;
	}
	/**
	 * Get a 3DS reverse lookup.
	 *
	 * @param string $lookup_key The 3DS identifier (MD or TransID).
	 * @return string|false The Redsys order number, or false.
	 */
	public function get_insite_reverse_lookup( $lookup_key ) {
		if ( ! $lookup_key ) {
			return false;
		}
		return get_option( '_redsys_insite_rl_' . $lookup_key, false );
	}
	/**
	 * Cleanup orphaned InSite options older than max_age.
	 * Called by scheduled action to prevent wp_options table growth.
	 *
	 * @param int $max_age Maximum age in seconds (default DAY_IN_SECONDS).
	 * @return int Number of options deleted.
	 */
	public function cleanup_orphaned_insite_options( $max_age = DAY_IN_SECONDS ) {
		global $wpdb;
		$options = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_redsys_insite_' ) . '%'
			)
		);
		$deleted = 0;
		$now     = time();
		foreach ( $options as $opt ) {
			$val = maybe_unserialize( $opt->option_value );
			if ( is_array( $val ) && isset( $val['_created'] ) ) {
				if ( ( $now - $val['_created'] ) > $max_age ) {
					if ( ! empty( $val['_rl_keys'] ) ) {
						foreach ( $val['_rl_keys'] as $rl ) {
							delete_option( '_redsys_insite_rl_' . $rl );
						}
					}
					delete_option( $opt->option_name );
					$deleted++;
				}
			} elseif ( strpos( $opt->option_name, '_redsys_insite_rl_' ) === 0 ) {
				$parent_order = $opt->option_value;
				$parent       = get_option( '_redsys_insite_' . $parent_order, false );
				if ( ! $parent ) {
					delete_option( $opt->option_name );
					$deleted++;
				}
			}
		}
		return $deleted;
	}
	/**
	 * Acquire renewal processing lock atomically using wp_options.
	 * Replaces the previous transient-based lock that was vulnerable to object
	 * cache returning a stale "not set" answer while the underlying DB row
	 * existed, which let two parallel scheduled renewals call iniciaPeticion
	 * for the same order, generate two pending Id Opers in Redsys, and
	 * trigger SIS0502 on the follow-up trataPeticion.
	 *
	 * Uses add_option with autoload=false. add_option returns false on the
	 * second concurrent caller because the unique key on option_name causes
	 * the INSERT to fail, giving us atomic acquisition without involving the
	 * object cache layer.
	 *
	 * @param int $order_id The renewal order ID.
	 * @param int $ttl      Lock TTL in seconds (default 120).
	 * @return bool True if acquired, false if already held by another worker.
	 */
	public function acquire_renewal_lock( $order_id, $ttl = 120 ) {
		if ( ! $order_id ) {
			return false;
		}
		$key = '_redsys_renewal_lock_' . $order_id;
		$now = time();
		// Sweep stale locks (best effort) so a crashed worker does not block forever.
		$existing = get_option( $key, false );
		if ( is_array( $existing ) && isset( $existing['expires'] ) && (int) $existing['expires'] < $now ) {
			delete_option( $key );
			wp_cache_delete( $key, 'options' );
		}
		$value = array(
			'expires' => $now + (int) $ttl,
			'pid'     => function_exists( 'getmypid' ) ? getmypid() : 0,
		);
		return (bool) add_option( $key, $value, '', false );
	}
	/**
	 * Release renewal processing lock.
	 *
	 * @param int $order_id The renewal order ID.
	 * @return bool True if released.
	 */
	public function release_renewal_lock( $order_id ) {
		if ( ! $order_id ) {
			return false;
		}
		$key = '_redsys_renewal_lock_' . $order_id;
		$result = delete_option( $key );
		wp_cache_delete( $key, 'options' );
		return $result;
	}
	/**
	 * Drop-in replacement for set_transient that stores the value as a regular
	 * wp_options row with autoload=false, instead of a transient.
	 *
	 * Why: WP transients live in the object cache when one is configured
	 * (Redis, Memcached, host-managed cache). On poorly behaving caches we have
	 * seen get_transient() return false even when the underlying DB row exists,
	 * which silently breaks Redsys 3DS / token flows mid-checkout (idOper sent
	 * to trataPeticion stops matching the iniciaPeticion's order, Redsys
	 * answers SIS0502, the operation hangs and Action Scheduler retries it
	 * dozens of times). Persisting in wp_options with autoload=false bypasses
	 * the object cache layer for these critical state fragments.
	 *
	 * The TTL is honored at read time by stamping the payload with an
	 * `expires` timestamp; expired rows are deleted on next read and by the
	 * scheduled cleanup_orphaned_redsys_transients() sweep.
	 *
	 * @param string $key   Transient key (no prefix; this helper namespaces it).
	 * @param mixed  $value Value to store.
	 * @param int    $ttl   TTL in seconds. 0 means no expiration (matches WP).
	 * @return bool True on success.
	 */
	public function set_redsys_transient( $key, $value, $ttl = 0 ) {
		if ( '' === (string) $key ) {
			return false;
		}
		$option_name = '_redsys_t_' . $key;
		$payload     = array(
			'value'   => $value,
			'expires' => $ttl > 0 ? time() + (int) $ttl : 0,
			'created' => time(),
		);
		return update_option( $option_name, $payload, false );
	}
	/**
	 * Drop-in replacement for get_transient. Returns the stored value, or
	 * false when not found or expired (and deletes expired rows on read).
	 *
	 * @param string $key Transient key.
	 * @return mixed The value, or false when not found/expired.
	 */
	public function get_redsys_transient( $key ) {
		if ( '' === (string) $key ) {
			return false;
		}
		$option_name = '_redsys_t_' . $key;
		$payload     = get_option( $option_name, false );
		if ( ! is_array( $payload ) || ! array_key_exists( 'value', $payload ) ) {
			return false;
		}
		if ( ! empty( $payload['expires'] ) && (int) $payload['expires'] < time() ) {
			delete_option( $option_name );
			return false;
		}
		return $payload['value'];
	}
	/**
	 * Drop-in replacement for delete_transient.
	 *
	 * @param string $key Transient key.
	 * @return bool True if deleted (or did not exist).
	 */
	public function delete_redsys_transient( $key ) {
		if ( '' === (string) $key ) {
			return false;
		}
		return delete_option( '_redsys_t_' . $key );
	}
	/**
	 * Sweep expired Redsys transient-equivalent options. Bounded per call to
	 * avoid OOM on installs with many entries; the scheduled action calls it
	 * repeatedly until everything expired is gone.
	 *
	 * @param int $max_iterations Maximum rows to inspect per call (default 500).
	 * @return int Number of options deleted.
	 */
	public function cleanup_orphaned_redsys_transients( $max_iterations = 500 ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT %d",
				$wpdb->esc_like( '_redsys_t_' ) . '%',
				(int) $max_iterations
			)
		);
		$deleted = 0;
		$now     = time();
		foreach ( $rows as $row ) {
			$payload = maybe_unserialize( $row->option_value );
			if ( is_array( $payload ) && ! empty( $payload['expires'] ) && (int) $payload['expires'] < $now ) {
				delete_option( $row->option_name );
				++$deleted;
			}
		}
		return $deleted;
	}
	/**
	 * Idempotent get-or-create of the persisted Redsys order number
	 * (_redsys_transaction_id2) for an order.
	 *
	 * IMPORTANT: subscription renewals must NOT use this. Redsys registers
	 * every order number it has ever processed (authorised, declined or
	 * duplicated) and rejects any reuse with SIS0051, so a renewal charge that
	 * re-reads a stored number gets stuck in an endless "número de pedido
	 * repetido" loop — the duplicate arrives as a plain errorCode, not as a
	 * signed decline, so no response-based cleanup can ever release it.
	 * Renewal charges call create_new_transaction_id() instead, which ALWAYS
	 * generates a fresh number. Kept for backwards compatibility.
	 *
	 * @param int    $order_id The WC order ID.
	 * @param string $gateway  Optional gateway slug for prepare_order_number.
	 * @return string The Redsys order number to send.
	 */
	public function get_or_create_transaction_id( $order_id, $gateway = false ) {
		if ( ! $order_id ) {
			return '';
		}
		$existing = $this->get_order_meta( $order_id, '_redsys_transaction_id2', true );
		if ( ! empty( $existing ) ) {
			return (string) $existing;
		}
		$transaction_id2 = $this->prepare_order_number( $order_id, $gateway );
		$this->update_order_meta( $order_id, '_redsys_transaction_id2', $transaction_id2 );
		return $transaction_id2;
	}
	/**
	 * Generate a BRAND-NEW Redsys order number for a renewal charge attempt.
	 *
	 * Business rule: every subscription-renewal attempt MUST send a freshly
	 * generated DS_MERCHANT_ORDER — a previously stored number is never read
	 * back. Redsys keeps every number it has ever seen registered forever, so
	 * resending a stored one answers SIS0051 ("número de pedido repetido") on
	 * every retry, with no way out.
	 *
	 * Within the attempt itself the returned value is used for both
	 * iniciaPeticion and trataPeticion through a local variable, so the pair
	 * can never mismatch (SIS0502). Duplicate concurrent workers are stopped
	 * by acquire_renewal_lock() BEFORE this runs. The generated number is
	 * persisted to _redsys_transaction_id2 (overwriting any previous
	 * attempt's) ONLY so the IPN / refund reverse-lookup can resolve the order
	 * from the last number actually sent — it is never read to build a charge.
	 *
	 * @param int    $order_id The renewal order ID.
	 * @param string $gateway  Gateway slug so prepare_order_number() honours
	 *                         the configured type (redsysordertype/subfix).
	 * @return string The Redsys order number to send.
	 */
	public function create_new_transaction_id( $order_id, $gateway = false ) {
		if ( ! $order_id ) {
			return '';
		}
		$transaction_id2 = $this->prepare_order_number( $order_id, $gateway );
		$this->update_order_meta( $order_id, '_redsys_transaction_id2', $transaction_id2 );
		return $transaction_id2;
	}
	/**
	 * Get status pending.
	 */
	public function get_status_pending() {

		include_once REDSYS_PLUGIN_DATA_PATH_P . 'redsys-status-paid.php';

		$status = array();
		$status = redsys_return_status_paid();
		return apply_filters( 'redsys_status_pending', $status );
	}
	/**
	 * Check if order is paid.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return bool
	 */
	public function is_paid( $order_id ) {

		global $wpdb;

		$this->debug( 'is_paid()' );
		$this->debug( '$order_id: ' . $order_id );

		if ( ! $this->order_exist( $order_id ) ) {
			return false;
		}

		$this->debug( 'Order exist' );

		// Read status directly from the database to bypass any object cache
		// (Redis/Memcached/etc.). Late or out-of-order payment notifications
		// could otherwise re-process an already-paid order when a stale cached
		// status is returned by wc_get_order()/$order->get_status().
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->prefix}wc_orders WHERE id = %d", $order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		} else {
			$status = $wpdb->get_var( $wpdb->prepare( "SELECT post_status FROM {$wpdb->posts} WHERE ID = %d", $order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		if ( ! $status ) {
			return false;
		}

		// Normalize wc- prefix; legacy CPT stores statuses as "wc-completed",
		// HPOS may store them with or without the prefix depending on version.
		$status = preg_replace( '/^wc-/', '', (string) $status );

		$this->debug( '$status (fresh from DB): ' . $status );

		$status_paid = $this->get_status_pending();
		if ( ! $status_paid ) {
			return false;
		}

		foreach ( $status_paid as $spaid ) {
			if ( (string) $status === (string) $spaid ) {
				return false;
			}
		}
		return true;
	}
	/**
	 * Check if order is cancelled.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return bool
	 */
	public function is_cancelled( $order_id ) {

		if ( $this->order_exist( $order_id ) ) {

			$order  = $this->get_order( $order_id );
			$status = $order->get_status();

			if ( 'cancelled' === $status ) {
				return true;
			}
			return false;
		}
	}
	/**
	 * Check if Gateway is enabled.
	 *
	 * @param string $gateway Gateway.
	 */
	public function is_gateway_enabled( $gateway ) {
		$is_enabled = $this->get_redsys_option( 'enabled', $gateway );

		if ( 'yes' === $is_enabled ) {
			return true;
		} else {
			return false;
		}
	}
	/**
	 * Check if token is valid.
	 *
	 * @param int $token_id Token ID.
	 */
	public function check_if_token_is_valid( $token_id ) {

		$token        = WC_Payment_Tokens::get( $token_id );
		$year         = $token->get_expiry_year();
		$month        = $token->get_expiry_month();
		$act_year     = date( 'Y' ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
		$act_month    = date( 'm' ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
		$delete_token = $this->get_redsys_option( 'deletetoken', 'redsys' );
		if ( $year >= $act_year ) {
			if ( $year > $act_year ) {
				return true;
			} elseif ( $year === $act_year && $month >= $act_month ) {
				return true;
			} else {
				if ( 'yes' === $delete_token ) {
					WC_Payment_Tokens::delete( $token_id );
				}
				return false;
			}
		} else {
			if ( 'yes' === $delete_token ) {
				WC_Payment_Tokens::delete( $token_id );
			}
			return false;
		}
	}
	/**
	 * Check Token Type exist in tokens.
	 *
	 * @param array  $tokens Tokens.
	 * @param string $type Type.
	 */
	public function check_type_exist_in_tokens( $tokens, $type ) {
		foreach ( $tokens as $token ) {
			$token_num  = $token->get_token();
			$token_id   = $token->get_id();
			$token_type = $this->get_token_type( $token_id );
			if ( $token_type === $type ) {
				if ( $token->get_gateway_id() === 'redsys' ) {
					$valid_token = $this->check_if_token_is_valid( $token_id );
					if ( $valid_token ) {
						return true;
					}
					break;
				} else {
					continue;
				}
			}
			return false;
		}
	}
	/**
	 * Get Redsys Users Token.
	 *
	 * @param string $type Type.
	 * @param array  $data Data.
	 */
	public function get_redsys_users_token( $type = false, $data = false ) {
		// $type puede ser R (suscripción) o C (principalmente pago con 1 clic) en estos momentos.
		$customer_token = false;
		if ( is_user_logged_in() ) {
			if ( ! $type ) {
				$tokens = WC_Payment_Tokens::get_customer_tokens( get_current_user_id(), 'redsys' );
				foreach ( $tokens as $token ) {
					if ( $token->get_gateway_id() === 'redsys' ) {
						$valid_token = $this->check_if_token_is_valid( $token->get_id() );
						if ( $valid_token ) {
							return $token->get_token();
						}
						break;
					} else {
						continue;
					}
				}
			} else {
				$tokens = WC_Payment_Tokens::get_customer_tokens( get_current_user_id(), 'redsys' );
				foreach ( $tokens as $token ) {
					$token_num = $token->get_token();
					$token_id  = $token->get_id();
					$type_type = $this->get_token_type( $token_id );
					if ( $type === $type_type ) {
						if ( $token->get_gateway_id() === 'redsys' ) {
							$valid_token = $this->check_if_token_is_valid( $token_id );
							if ( $valid_token ) {
								if ( 'id' === $data ) {
									return $token_id;
								}
								return $token_num;
							}
						}
						continue;
					} else {
						continue;
					}
				}
			}
		}
		return $customer_token;
	}
	/**
	 * Get Users Token Bulk.
	 *
	 * @param string $user_id User ID.
	 * @param string $type Type.
	 * @param array  $data Data.
	 */
	public function get_users_token_bulk( $user_id, $type = false, $data = false ) {
		$customer_token = false;
		$tokens         = WC_Payment_Tokens::get_customer_tokens( $user_id, 'redsys' );

		if ( ! $type ) {
			foreach ( $tokens as $token ) {
				if ( $token->get_gateway_id() === 'redsys' ) {
					$valid_token = $this->check_if_token_is_valid( $token->get_id() );
					if ( $valid_token ) {
						return $token->get_token();
					}
				} else {
					continue;
				}
			}
		} else {
			// Solo se aplica la selección del ID más alto si $type es 'R'.
			if ( 'R' === $type ) {
				$highest_token_id = 0;
				$selected_token   = null;

				foreach ( $tokens as $token ) {
					$token_num = $token->get_token();
					$token_id  = $token->get_id();
					$type_type = $this->get_token_type( $token_id );

					if ( 'R' === $type_type ) {
						$valid_token = $this->check_if_token_is_valid( $token_id );

						// Verificar si el token es válido y tiene el ID más alto hasta el momento.
						if ( $valid_token && $token_id > $highest_token_id ) {
							$highest_token_id = $token_id;
							$selected_token   = $token;
						}
					}
				}

				// Devolver el token seleccionado con el ID más alto si existe.
				if ( $selected_token ) {
					return ( 'id' === $data ) ? $selected_token->get_id() : $selected_token->get_token();
				}
			} else {
				// Si $type no es 'R', usa la lógica original.
				foreach ( $tokens as $token ) {
					$token_num = $token->get_token();
					$token_id  = $token->get_id();
					$type_type = $this->get_token_type( $token_id );

					if ( $type === $type_type || ! $type_type ) {
						$valid_token = $this->check_if_token_is_valid( $token_id );
						if ( $valid_token ) {
							return ( 'id' === $data ) ? $token_id : $token_num;
						}
					}
				}
			}
			return $customer_token;
		}
	}
	/**
	 * Clean Order Number.
	 *
	 * @param string $ordernumber Order Number.
	 */
	public function clean_order_number( $ordernumber ) {
		$this->debug( 'Function clean_order_number()' );
		$this->debug( '$ordernumber: ' . $ordernumber );

		// 1) Fast path: transient saved when the order number was generated
		// (prepare_order_number) or when a refund was requested (ask_for_refund).
		// It maps the exact Redsys order number to the real WooCommerce order ID.
		$real_order = WCRed()->get_redsys_transient( 'redys_order_temp_' . $ordernumber );
		if ( $real_order ) {
			$this->debug( 'clean_order_number resolved by transient: ' . $real_order );
			return $real_order;
		}

		// 2) Robust fallback: the transient may have expired (refunds processed
		// long after payment, PayGold links paid days later, delayed/retried
		// notifications...). Reverse-look up the order by the order-number meta
		// persisted for it, so we never lose the high-order digits of large IDs
		// (the "1 billion bug").
		$found = $this->get_order_id_by_redsys_order_number( $ordernumber );
		if ( $found ) {
			$this->debug( 'clean_order_number resolved by meta lookup: ' . $found );
			return (string) $found;
		}

		// 3) Last-resort legacy heuristic. Lossy for order IDs with 10+ digits, so
		// it only applies to the very first notification of a brand-new order whose
		// number has not been persisted yet (where the 1h transient above is fresh).
		return ltrim( substr( $ordernumber, 3 ), '0' );
	}
	/**
	 * Reverse-look up the WooCommerce order ID from a Redsys order number, using
	 * the meta where that number is persisted. Used as a robust fallback by
	 * clean_order_number() when the order-number transient has expired.
	 *
	 * @param string $ordernumber Redsys order number (Ds_Order).
	 * @return int|false Order ID, or false when no order matches.
	 */
	public function get_order_id_by_redsys_order_number( $ordernumber ) {
		$ordernumber = (string) $ordernumber;
		if ( '' === $ordernumber ) {
			return false;
		}
		// _payment_order_number_redsys is written for every paid order; it is the
		// number echoed back in refund notifications. _redsys_transaction_id2 is
		// the persistent number stored at generation time (PayGold links, renewals).
		foreach ( array( '_payment_order_number_redsys', '_redsys_transaction_id2' ) as $meta_key ) {
			$orders = wc_get_orders(
				array(
					'limit'      => 1,
					'return'     => 'ids',
					'status'     => 'any',
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'     => $meta_key,
							'value'   => $ordernumber,
							'compare' => '=',
						),
					),
				)
			);
			if ( ! empty( $orders ) ) {
				return (int) $orders[0];
			}
		}
		return false;
	}
	/**
	 * Get Letters Up.
	 *
	 * @param string $length Length.
	 */
	public function get_letters_up( $length ) {
		$characters        = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$characters_length = strlen( $characters );
		$random_string     = '';
		for ( $i = 0; $i < $length; $i++ ) {
			$random_string .= $characters[ wp_rand( 0, $characters_length - 1 ) ];
		}
		return $random_string;
	}
	/**
	 * Get Letters.
	 *
	 * @param string $length Length.
	 */
	public function get_letters( $length ) {
		$characters        = 'abcdefghijklmnopqrstuvwxyz';
		$characters_length = strlen( $characters );
		$random_string     = '';
		for ( $i = 0; $i < $length; $i++ ) {
			$random_string .= $characters[ wp_rand( 0, $characters_length - 1 ) ];
		}
		return $random_string;
	}
	/**
	 * Prepare Order Number.
	 *
	 * @param string $order_id Order ID.
	 * @param string $gateway Gateway.
	 */
	public function prepare_order_number( $order_id, $gateway = false ) {

		if ( ! $gateway ) {
			$transaction_id  = str_pad( $order_id, 12, '0', STR_PAD_LEFT );
			$transaction_id1 = wp_rand( 1, 999 ); // lets to create a random number.
			$transaction_id2 = substr_replace( $transaction_id, $transaction_id1, 0, -9 ); // new order number.
		} else {
			$ordernumbertype = $this->get_redsys_option( 'redsysordertype', $gateway );
			$sufix           = $this->get_redsys_option( 'subfix', $gateway );

			if ( ! $sufix ) {
				$sufix = '';
			}
			if ( ! $ordernumbertype || 'threepluszeros' === $ordernumbertype ) {
				$transaction_id  = str_pad( $order_id, 12, '0', STR_PAD_LEFT );
				$transaction_id1 = wp_rand( 1, 999 ); // lets to create a random number.
				$transaction_id2 = substr_replace( $transaction_id, $transaction_id1, 0, -9 ); // new order number.
			} elseif ( 'endoneletter' === $ordernumbertype ) {
				$letters         = $this->get_letters( 1 );
				$transaction_id2 = str_pad( $order_id . $letters . $sufix, 9, '0', STR_PAD_LEFT );
			} elseif ( 'endtwoletters' === $ordernumbertype ) {
				$letters         = $this->get_letters( 2 );
				$transaction_id2 = str_pad( $order_id . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endthreeletters' === $ordernumbertype ) {
				$letters         = $this->get_letters( 3 );
				$transaction_id2 = str_pad( $order_id . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endoneletterup' === $ordernumbertype ) {
				$letters         = $this->get_letters_up( 1 );
				$transaction_id2 = str_pad( $order_id . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endtwolettersup' === $ordernumbertype ) {
				$letters         = $this->get_letters_up( 2 );
				$transaction_id2 = str_pad( $order_id . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endthreelettersup' === $ordernumbertype ) {
				$letters         = $this->get_letters_up( 3 );
				$transaction_id2 = str_pad( $order_id . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endoneletterdash' === $ordernumbertype ) {
				$letters         = $this->get_letters( 1 );
				$transaction_id2 = str_pad( $order_id . '-' . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endtwolettersdash' === $ordernumbertype ) {
				$letters         = $this->get_letters( 2 );
				$transaction_id2 = str_pad( $order_id . '-' . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endthreelettersdash' === $ordernumbertype ) {
				$letters         = $this->get_letters( 3 );
				$transaction_id2 = str_pad( $order_id . '-' . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endoneletterupdash' === $ordernumbertype ) {
				$letters         = $this->get_letters_up( 1 );
				$transaction_id2 = str_pad( $order_id . '-' . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endtwolettersupdash' === $ordernumbertype ) {
				$letters         = $this->get_letters_up( 2 );
				$transaction_id2 = str_pad( $order_id . '-' . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'endthreelettersupdash' === $ordernumbertype ) {
				$letters         = $this->get_letters_up( 3 );
				$transaction_id2 = str_pad( $order_id . '-' . $letters . $sufix, 12, '0', STR_PAD_LEFT );
			} elseif ( 'simpleorder' === $ordernumbertype ) {
				$transaction_id2 = str_pad( $order_id . $sufix, 12, '0', STR_PAD_LEFT );
			} else {
				// Safety net: any unrecognised/legacy value falls back to the
				// default "3 random digits + zeros + order_id" scheme. It is the
				// only type that never collides on retries (it is random), so it
				// must ALWAYS be the default whenever nothing valid is configured.
				$transaction_id  = str_pad( $order_id, 12, '0', STR_PAD_LEFT );
				$transaction_id1 = wp_rand( 1, 999 ); // lets to create a random number.
				$transaction_id2 = substr_replace( $transaction_id, $transaction_id1, 0, -9 ); // new order number.
			}
		}
		/**
		 * Filter Redsys Order Number
		 *
		 * @param string $transaction_id2 Order Number.
		 * @param int    $order_id Order ID.
		 * @param string $gateway Gateway.
		 *
		 * @return string Order Number.
		 * @since 25.1.0
		 */
		$transaction_id2 = apply_filters( 'redsys_order_number', $transaction_id2, $order_id, $gateway );
		WCRed()->set_redsys_transient( 'redys_order_temp_' . $transaction_id2, $order_id, 3600 );
		return $transaction_id2;
	}
	/**
	 * Redsys amount format
	 *
	 * @param  float $total Order total.
	 */
	public function redsys_amount_format( $total ) {

		if ( 0 === $total || 0.00 === $total ) {
			return '000';
		}

		$order_total_sign = number_format( $total, 2, '', '' );
		return $order_total_sign;
	}
	/**
	 * Obtiene una descripción del producto para utilizarla como descripción del pedido en Redsys.
	 *
	 * @param WC_Order $order Objeto que representa el pedido de WooCommerce.
	 * @param string   $gateway Nombre de la pasarela de pago.
	 * @return string|null Cadena de texto con la descripción del producto, o null si el pedido no es de Redsys.
	 */
	public function product_description( $order, $gateway ) {

		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return '';
		}

		$this->debug( 'function product_description' );
		$this->debug( '$gateway: ' . $gateway );
		// Inicializar variables para almacenar los IDs de producto, nombres y SKUs.
		$product_ids = array();
		$names       = array();
		$skus        = array();

		// Recorrer los elementos del pedido para obtener información de cada producto.
		foreach ( $order->get_items() as $item ) {
			// Almacenar el ID de producto y nombre en arrays separados.
			$product_ids[] = $item->get_product_id();
			$names[]       = $item->get_name();
			// Obtener el objeto de producto correspondiente y obtener su SKU.
			$product = wc_get_product( $item->get_product_id() );
			if ( $product ) {
				$skus[] = $product->get_sku();
			} else {
				$skus[] = false;
			}
		}

		// Definir las opciones de descripción disponibles y sus valores correspondientes.
		$description_options = array(
			'id'    => implode( ', ', $product_ids ),
			'name'  => implode( ', ', $names ),
			'sku'   => implode( ', ', $skus ),
			'order' => __( 'Order', 'woocommerce-redsys' ) . ' ' . $order->get_order_number(),
		);

		// Obtener el tipo de descripción seleccionado por el usuario.
		$description_type = $this->get_redsys_option( 'descripredsys', $gateway );

		// Obtener el valor correspondiente a la opción seleccionada.
		$description = isset( $description_options[ $description_type ] ) ? $description_options[ $description_type ] : $description_options['order'];

		$this->debug( '$description: ' . $description );

		/**
		 * Aplicar cualquier filtro definido por otros plugins o temas.
		 *
		 * @param string  $description Descripción del producto.
		 * @param WC_Order $order Objeto que representa el pedido de WooCommerce.
		 *
		 * @return string Descripción del producto.
		 * @since 20.0.0
		 */
		$description = apply_filters( 'redsys_product_description', $description, $order );

		// Devolver la descripción del producto.
		return $description;
	}
	/**
	 * Check if order has yith subscriptions
	 *
	 * @param int $order_id Order ID.
	 */
	public function check_order_has_yith_subscriptions( $order_id ) {
		if ( defined( 'YITH_YWSBS_PREMIUM' ) || defined( 'YITH_YWSBS_VERSION' ) ) {
			$order    = $this->get_order( $order_id );
			$has_meta = $order->get_meta( 'subscriptions' );
			if ( $has_meta ) {
				return true;
			}
		}
		return false;
	}
	/**
	 * Check if order has SUMO subscriptions
	 *
	 * @param int $order_id Order ID.
	 */
	public function check_order_has_sumo_subscriptions( $order_id ) {
		$this->debug( 'Function check_order_has_sumo_subscriptions' );
		if ( defined( 'SUMO_SUBSCRIPTIONS_PLUGIN_FILE' ) ) {
			$this->debug( 'SUMO_SUBSCRIPTIONS_PLUGIN_FILE defined' );
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				$this->debug( 'Not an Order' );
				return false;
			}
			$items = $order->get_items();
			foreach ( $items as $item ) {
				$product_id   = $item->get_product_id();
				$variation_id = $item->get_variation_id();
				$this->debug( '$product_id: ' . $product_id );
				$this->debug( '$variation_id: ' . $variation_id );

				// Check if it's a variable product and get the parent ID.
				if ( $variation_id ) {
					$product_id = wp_get_post_parent_id( $variation_id );
					$this->debug( '$variation_id $product_id: ' . $product_id );
				}

				$sumo_status = get_post_meta( $product_id, 'sumo_susbcription_status', true );
				$this->debug( '$sumo_status (raw): ' . maybe_serialize( $sumo_status ) );

				// If the value is serialized, unserialize it.
				if ( is_serialized( $sumo_status ) ) {
					$sumo_status = maybe_unserialize( $sumo_status );
					$this->debug( '$sumo_status (unserialized): ' . maybe_serialize( $sumo_status ) );
				}

				// Check if $sumo_status is an array and if '1' is present in it.
				if ( is_array( $sumo_status ) && in_array( '1', $sumo_status, true ) ) {
					$this->debug( '$sumo_status array contains 1: return true' );
					return true;
				}

				// Check if $sumo_status is a string and equals '1'.
				if ( '1' === (string) $sumo_status ) {
					$this->debug( '$sumo_status string equals 1: return true' );
					return true;
				}
			}
			$this->debug( 'foreach: return false' );
			return false;
		}
		$this->debug( 'SUMO_SUBSCRIPTIONS_PLUGIN_FILE not defined' );
		return false;
	}
	/**
	 * Check if order has WPS subscriptions
	 *
	 * @param int $order_id Order ID.
	 */
	public function check_order_has_wps_subscriptions( $order_id ) {
		$this->debug( 'Function check_order_has_wps_subscriptions' );
		if ( ! $order_id ) {
			return false;
		}

		if ( function_exists( 'wps_sfw_order_has_subscription' ) && wps_sfw_order_has_subscription( $order_id ) ) {
			$this->debug( 'wps_sfw_order_has_subscription: TRUE' );
			return true;
		}

		$order = $this->get_order( $order_id );
		if ( $order ) {
			$order_meta = $order->get_meta( 'wps_sfw_order_has_subscription' );
			if ( 'yes' === $order_meta ) {
				$this->debug( "Order meta 'wps_sfw_order_has_subscription': TRUE" );
				return true;
			}
		}

		$meta_value = get_post_meta( $order_id, 'wps_sfw_order_has_subscription', true );
		if ( 'yes' === $meta_value ) {
			$this->debug( "get_post_meta 'wps_sfw_order_has_subscription': TRUE" );
			return true;
		}

		return false;
	}
	/**
	 * Check if order has pre order
	 *
	 * @param int $order_id Order ID.
	 */
	public function check_order_has_aswc_subscription( $order_id ) {

		$this->debug( 'function check_order_has_aswc_subscription( $order_id )' );

		if ( ! function_exists( 'aswc_order_has_subscription' ) ) {
			$this->debug( 'aswc_order_has_subscription NOT Exist' );
			return false;
		}
		$exists = aswc_order_has_subscription( $order_id );
		$this->debug( 'aswc_order_has_subscription: ' . ( $exists ? 'TRUE' : 'FALSE' ) );
		if ( ! $exists ) {
			$this->debug( 'aswc_order_has_subscription: FALSE' );
			return false;
		}
		$this->debug( 'aswc_order_has_subscription: TRUE' );
		// If the function exists, we can safely call it.
		return true;
	}
	/**
	 * Check if order has WBTE WC Subscription.
	 *
	 * @param int $order_id Order ID.
	 * @return bool
	 */
	public function check_order_has_wbte_subscription( $order_id ) {

		$this->debug( 'function check_order_has_wbte_subscription( $order_id )' );

		if ( ! defined( 'WBTE_WC_SUBSCRIPTION_VERSION' ) ) {
			$this->debug( 'WBTE_WC_SUBSCRIPTION_VERSION NOT defined' );
			return false;
		}

		$order = $this->get_order( $order_id );
		if ( ! $order ) {
			return false;
		}

		foreach ( $order->get_items() as $item ) {
			$product_id = is_callable( array( $item, 'get_product_id' ) ) ? (int) $item->get_product_id() : 0;
			if ( $product_id > 0 && 'yes' === get_post_meta( $product_id, '_is_wbte_wc_subscription_product', true ) ) {
				$this->debug( 'check_order_has_wbte_subscription: TRUE (product_id: ' . $product_id . ')' );
				return true;
			}
			$variation_id = is_callable( array( $item, 'get_variation_id' ) ) ? (int) $item->get_variation_id() : 0;
			if ( $variation_id > 0 ) {
				$product = wc_get_product( $variation_id );
				if ( $product ) {
					$parent_id = $product->get_parent_id();
					if ( $parent_id && 'yes' === get_post_meta( $parent_id, '_is_wbte_wc_subscription_product', true ) ) {
						$this->debug( 'check_order_has_wbte_subscription: TRUE (parent_id: ' . $parent_id . ')' );
						return true;
					}
				}
			}
		}

		$this->debug( 'check_order_has_wbte_subscription: FALSE' );
		return false;
	}
	/**
	 * Check if order contains WPSubscription (ConversWP) subscription products.
	 *
	 * @param int $order_id Order ID.
	 * @return bool
	 */
	public function check_order_has_wpsubscription( $order_id ) {

		$this->debug( 'function check_order_has_wpsubscription( $order_id )' );

		if ( ! defined( 'WP_SUBSCRIPTION_VERSION' ) ) {
			$this->debug( 'WP_SUBSCRIPTION_VERSION NOT defined' );
			return false;
		}

		$order = $this->get_order( $order_id );
		if ( ! $order ) {
			return false;
		}

		foreach ( $order->get_items() as $item ) {
			$product_id = is_callable( array( $item, 'get_product_id' ) ) ? (int) $item->get_product_id() : 0;
			if ( $product_id > 0 && $this->check_wpsubscription_checkout( $product_id ) ) {
				$this->debug( 'check_order_has_wpsubscription: TRUE (product_id: ' . $product_id . ')' );
				return true;
			}
			$variation_id = is_callable( array( $item, 'get_variation_id' ) ) ? (int) $item->get_variation_id() : 0;
			if ( $variation_id > 0 && $this->check_wpsubscription_checkout( $variation_id ) ) {
				$this->debug( 'check_order_has_wpsubscription: TRUE (variation_id: ' . $variation_id . ')' );
				return true;
			}
		}

		$this->debug( 'check_order_has_wpsubscription: FALSE' );
		return false;
	}
	/**
	 * Check if order has pre order
	 *
	 * @param int $order_id Order ID.
	 */
	public function check_order_has_pre_order( $order_id ) {

		if ( ! class_exists( 'WC_Pre_Orders_Order' ) ) {
			return false;
		} elseif ( WC_Pre_Orders_Order::order_contains_pre_order( $order_id ) ) {
			return true;
		} else {
			$this->debug( 'check_order_has_pre_order: FALSE' );
			return false;
		}
	}
	/**
	 * Create add payment method number
	 */
	public function create_add_payment_method_number() {

		wp_cache_delete( 'number_ad_paymnt_mehod' );
		$current_number = get_option( 'number_ad_paymnt_mehod' );

		if ( ! $current_number ) {
			update_option( 'number_ad_paymnt_mehod', '1', false );
			$number_to_send = str_pad( '1', 12, '0', STR_PAD_LEFT );
			return $number_to_send;
		} else {
			$new_number    = intval( $current_number ) + 1;
			$string_number = strval( $new_number );
			update_option( 'number_ad_paymnt_mehod', $string_number, false );
			$number_to_send = str_pad( $string_number, 12, '0', STR_PAD_LEFT );
			return $number_to_send;
		}
	}
	/**
	 * Create checkout insite number
	 */
	public function create_checkout_insite_number() {

		wp_cache_delete( 'number_insite_checkout' );
		$current_number = get_option( 'number_insite_checkout' );

		if ( ! $current_number ) {
			update_option( 'number_insite_checkout', '1', false );
			$number_to_send = '1' . str_pad( '1', 11, '0', STR_PAD_LEFT );
			return $number_to_send;
		} else {
			$new_number    = intval( $current_number ) + 1;
			$string_number = strval( $new_number );
			update_option( 'number_insite_checkout', $string_number, false );
			$number_to_send = '1' . str_pad( $string_number, 11, '0', STR_PAD_LEFT );
			return $number_to_send;
		}
	}
	/**
	 * Get url add payment method
	 *
	 * @param string $gateway Gateway.
	 * @param int    $user_id User ID.
	 * @param string $token_type Token type.
	 */
	public function get_url_add_payment_method( $gateway, $user_id, $token_type ) {

		$number = $this->create_add_payment_method_number();
		WCRed()->set_redsys_transient( $number, $user_id, DAY_IN_SECONDS * 2 );
		WCRed()->set_redsys_transient( $number . '_get_method', 'yes', DAY_IN_SECONDS * 2 );
		WCRed()->set_redsys_transient( $number . '_token_type', $token_type, DAY_IN_SECONDS * 2 );
		$pay_url = wc_get_endpoint_url( 'add-redsys-method', $number, wc_get_endpoint_url( 'add-payment-method' ) );

		return add_query_arg(
			array(
				'redsys-payment-method' => $number,
				'redsys-gateway'        => $gateway,
				'redsys-token'          => $token_type,
			),
			$pay_url
		);
	}
	/**
	 * Get url redsys payment
	 *
	 * @param int    $order_id Order ID.
	 * @param string $final_notify_url Final notify url.
	 */
	public function get_url_redsys_payment( $order_id, $final_notify_url ) {

		$pay_url = $final_notify_url;
		if ( 'iframe' === $this->get_redsys_option( 'usebrowserreceipt', 'redsys' ) ) {
			WCRed()->set_redsys_transient( $order_id . '_iframe', 'yes' );
			return add_query_arg(
				array(
					'redsys-order-id' => $order_id,
					'redsys-iframe'   => 'yes',
				),
				$pay_url
			);
		}
		return add_query_arg(
			array(
				'redsys-order-id' => $order_id,
			),
			$pay_url
		);
	}
	/**
	 * Get url redsys payment
	 *
	 * @param int    $order_id Order ID.
	 * @param string $final_notify_url Final notify url.
	 */
	public function get_url_bizum_payment( $order_id, $final_notify_url ) {

		$pay_url = $final_notify_url;
		WCRed()->set_redsys_transient( $order_id . '_iframe', 'yes' );
		return add_query_arg(
			array(
				'bizum-order-id' => $order_id,
				'bizum-iframe'   => 'yes',
			),
			$pay_url
		);
	}
	/**
	 * Check if a known subscription plugin exists.
	 *
	 * @return bool True if a known subscription plugin is active, false otherwise.
	 */
	public function subscription_plugin_exist() {
		if ( function_exists( 'wcs_order_contains_subscription' ) ) {
			return true;
		}

		if ( defined( 'YITH_YWSBS_PREMIUM' ) || defined( 'YITH_YWSBS_VERSION' ) ) {
			return true;
		}

		if ( function_exists( 'aswc_check_product_is_subscription' ) ) {
			return true;
		}

		if ( defined( 'SUMO_SUBSCRIPTIONS_PLUGIN_FILE' ) ) {
			return true;
		}

		if ( function_exists( 'wps_sfw_order_has_subscription' ) || defined( 'SUBSCRIPTIONS_FOR_WOOCOMMERCE_VERSION' ) || defined( 'WOOCOMMERCE_SUBSCRIPTIONS_PRO_VERSION' ) ) {
			return true;
		}

		return false;
	}
	/**
	 * Get all tokens by type.
	 *
	 * @param int    $user_id User ID.
	 * @param string $type Type.
	 */
	public function get_all_tokens( $user_id, $type ) {
		$tokens = WC_Payment_Tokens::get_customer_tokens( $user_id, 'redsys' );
		foreach ( $tokens as $token ) {
			$token_num = $token->get_token();
			$token_id  = $token->get_id();
			$type_type = $this->get_token_type( $token_id );
			if ( $type === $type_type ) {
				if ( $token->get_gateway_id() === 'redsys' ) {
					$brand = $token->get_card_type();
					$last4 = $token->get_last4();
					$month = $token->get_expiry_month();
					$year  = substr( $token->get_expiry_year(), -2 );
					$last4 = $token->get_last4();
					echo esc_html( $brand ) . ' - ' . esc_html( $token->get_token() ) . ' - ' . esc_html( $last4 ) . ' - ' . esc_html( $month ) . '/' . esc_html( $year ) . "\r\n";
					continue;
				} else {
					continue;
				}
			} else {
				continue;
			}
		}
	}
	/**
	 * Check tokens exist.
	 *
	 * @param int    $user_id User ID.
	 * @param string $type Type.
	 */
	public function check_tokens_exist( $user_id, $type ) {
		$tokens = WC_Payment_Tokens::get_customer_tokens( $user_id, 'redsys' );
		foreach ( $tokens as $token ) {
			$token_num = $token->get_token();
			$token_id  = $token->get_id();
			$type_type = $this->get_token_type( $token_id );
			if ( $type === $type_type ) {
				if ( $token->get_gateway_id() === 'redsys' ) {
					$valid_token = $this->check_if_token_is_valid( $token->get_id() );
					return true;
				} else {
					continue;
				}
			} else {
				continue;
			}
		}
		return false;
	}
	/**
	 * Get all tokens by type.
	 *
	 * @param int    $user_id User ID.
	 * @param string $type Type.
	 */
	public function get_all_tokens_checkout( $user_id, $type ) {
		$tokens = WC_Payment_Tokens::get_customer_tokens( $user_id, 'redsys' );
		foreach ( $tokens as $token ) {
			$token_num = $token->get_token();
			$token_id  = $token->get_id();
			$type_type = $this->get_token_type( $token_id );
			if ( $type === $type_type ) {
				if ( $token->get_gateway_id() === 'redsys' ) {
					$valid_token = $this->check_if_token_is_valid( $token->get_id() );
					$token_id    = $token->get_id();
					$brand       = $token->get_card_type();
					$last4       = $token->get_last4();
					$month       = $token->get_expiry_month();
					$year        = substr( $token->get_expiry_year(), -2 );
					echo '<input id="' . esc_html( $token_id ) . '" type="radio" class="input-radio" name="token" value="' . esc_html( $token_id ) . '" />';
					echo '<label for="' . esc_html( $token_id ) . '"> ' . esc_html( $brand ) . ' ' . esc_html__( 'ending in', 'woocommerce-redsys' ) . ' ' . esc_html( $last4 ) . ' (' . esc_html__( 'expires ', 'woocommerce-redsys' ) . esc_html( $month ) . '/' . esc_html( $year ) . ')</label><br />';
					continue;
				} else {
					continue;
				}
			} else {
				continue;
			}
		}
	}
	/**
	 * Check if order contains subscription.
	 *
	 * @param int $order_id Order ID.
	 */
	public function order_contains_subscription( $order_id ) {

		if ( ! function_exists( 'wcs_order_contains_subscription' ) ) {
			$this->debug( 'wcs_order_contains_subscription DONT Exist' );
		} else {
			$this->debug( 'wcs_order_contains_subscription Exist' );
		}
		$this->debug( 'Function order_contains_subscription()' );
		if ( $this->check_order_has_yith_subscriptions( $order_id ) ) {
			$this->debug( 'check_order_has_yith_subscriptions: TRUE' );
			return true;
		} elseif ( $this->check_order_has_sumo_subscriptions( $order_id ) ) {
			$this->debug( 'check_order_has_sumo_subscriptions: TRUE' );
			return true;
		} elseif ( $this->check_order_has_wps_subscriptions( $order_id ) ) {
			$this->debug( 'check_order_has_wps_subscriptions: TRUE' );
			return true;
		} elseif ( $this->check_order_has_pre_order( $order_id ) ) {
			$this->debug( 'check_order_has_pre_order: TRUE' );
			return true;
		} elseif ( $this->get_redsys_token_r( $order_id ) ) {
			$this->debug( 'get_redsys_token_r: TRUE' );
			return true;
		} elseif ( $this->check_order_has_aswc_subscription( $order_id ) ) {
			$this->debug( 'check_order_has_aswc_subscription: TRUE' );
			return true;
		} elseif ( $this->check_order_has_wbte_subscription( $order_id ) ) {
			$this->debug( 'check_order_has_wbte_subscription: TRUE' );
			return true;
		} elseif ( $this->check_order_has_wpsubscription( $order_id ) ) {
			$this->debug( 'check_order_has_wpsubscription: TRUE' );
			return true;
		} elseif ( $this->order_contains_subscription_product( $order_id ) ) {
			$this->debug( 'order_contains_subscription_product: TRUE' );
			return true;
		} elseif ( ! function_exists( 'wcs_order_contains_subscription' ) ) {
			$this->debug( '! function_exists( "wcs_order_contains_subscription" ): FALSE' );
			return false;
		} elseif ( wcs_order_contains_subscription( $order_id ) ) {
			$this->debug( 'wcs_order_contains_subscription: TRUE' );
			return true;
		} elseif ( wcs_order_contains_resubscribe( $order_id ) ) {
			$this->debug( 'wcs_order_contains_resubscribe: TRUE' );
			return true;
		} elseif ( wcs_order_contains_renewal( $order_id ) ) {
			$this->debug( 'wcs_order_contains_renewal: TRUE' );
			return true;
		} else {
			$this->debug( 'order_contains_subscription: FALSE' );
			return false;
		}
	}

	/**
	 * Detect subscription products in an order (initial subscription purchase).
	 *
	 * Some subscription plugins (e.g. Woo Subscriptions) create the subscription *after* the initial order is paid,
	 * so parent/renewal checks can return false during checkout. For tokenization flows we still need to detect
	 * that the order contains subscription products at payment time.
	 *
	 * @param int $order_id Order ID.
	 * @return bool
	 */
	private function order_contains_subscription_product( $order_id ) {
		$order = $this->get_order( $order_id );
		if ( ! $order ) {
			return false;
		}

		foreach ( $order->get_items() as $item ) {
			$product_id   = is_callable( array( $item, 'get_product_id' ) ) ? (int) $item->get_product_id() : 0;
			$variation_id = is_callable( array( $item, 'get_variation_id' ) ) ? (int) $item->get_variation_id() : 0;

			// YITH Subscriptions marks subscription products via a product meta flag, and the actual subscription
			// object/order meta can be created after the initial order is paid.
			if ( $product_id > 0 && $this->check_yith_subscription_checkout( $product_id ) ) {
				return true;
			}
			if ( $variation_id > 0 && $this->check_yith_subscription_checkout( $variation_id ) ) {
				return true;
			}

			// WBTE WC Subscriptions marks subscription products via a product meta flag.
			if ( $product_id > 0 && $this->check_wbte_wc_subscription_checkout( $product_id ) ) {
				return true;
			}
			if ( $variation_id > 0 && $this->check_wbte_wc_subscription_checkout( $variation_id ) ) {
				return true;
			}

			// WPSubscription (ConversWP) marks subscription products via _subscrpt_enabled meta.
			if ( $product_id > 0 && $this->check_wpsubscription_checkout( $product_id ) ) {
				return true;
			}
			if ( $variation_id > 0 && $this->check_wpsubscription_checkout( $variation_id ) ) {
				return true;
			}

			if ( ! is_callable( array( $item, 'get_product' ) ) ) {
				continue;
			}

			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			if ( class_exists( 'WC_Subscriptions_Product' ) && is_callable( array( 'WC_Subscriptions_Product', 'is_subscription' ) ) ) {
				if ( WC_Subscriptions_Product::is_subscription( $product ) ) {
					return true;
				}
			}

			if ( is_callable( array( $product, 'get_type' ) ) ) {
				$type = (string) $product->get_type();
				if ( in_array( $type, array( 'subscription', 'variable-subscription', 'subscription_variation' ), true ) ) {
					return true;
				}
			}

			// WooCommerce All Products Subscriptions stores schemes on the product.
			if ( class_exists( 'WCS_ATT' ) ) {
				$product_id = is_callable( array( $product, 'get_id' ) ) ? (int) $product->get_id() : 0;
				if ( $product_id > 0 && get_post_meta( $product_id, '_wcsatt_schemes', true ) ) {
					return true;
				}
			}
		}

		return false;
	}
	/**
	 * Check if order is paid Loop.
	 *
	 * @param int $order_id Order ID.
	 */
	public function check_order_is_paid_loop( $order_id ) {
		$x = 0;
		do {
			sleep( 5 );
			$result = $this->is_paid( $order_id );
			++$x;
		} while ( $x <= 20 && false === $result );

			// Forzar recarga del pedido desde la BD para evitar doble notificación
			// si algún hook cargó el pedido antes del sleep y quedó cacheado.
			// Compatibilidad con CPT (wp_posts) y HPOS (custom tables).
			clean_post_cache( $order_id );
			wp_cache_delete( $order_id, 'posts' );
			wp_cache_delete( $order_id, 'post_meta' );
			wp_cache_delete( $order_id, 'orders' );
			wp_cache_delete( $order_id, 'order_meta' );
			if ( class_exists( 'Automattic\WooCommerce\Caches\OrderCache' ) ) {
				$order_cache = wc_get_container()->get( \Automattic\WooCommerce\Caches\OrderCache::class );
				$order_cache->remove( $order_id );
			}
		if ( $result ) {
			return true;
		} else {
			return false;
		}
	}
	/**
	 * Collect invoice by ID.
	 *
	 * @param int $order_id Order ID.
	 */
	public function collect_invoice_by_id( $order_id ) {
		$order  = new WC_Order( $order_id );
		$result = WC_Gateway_Redsys::charge_invoive_by_order( $order );
		return $result;
	}
	/**
	 * Check if order needs payment.
	 *
	 * @param bool    $needs_payment Whether the order needs payment.
	 * @param WC_Cart $cart Cart object.
	 */
	public static function cart_needs_payment( $needs_payment, $cart ) {

		foreach ( $cart->get_cart() as $item => $values ) {

			$product_id = $values['product_id'];
			$get        = get_post_meta( $product_id, '_redsystokenr', true );
			if ( false === $needs_payment && 0 === $cart->total && 'yes' === $get ) {
				$needs_payment = true;
				return $needs_payment;
			}
		}
		return $needs_payment;
	}
	/**
	 * Check if order needs payment.
	 *
	 * @param bool     $needs_payment Whether the order needs payment.
	 * @param WC_Order $order Order object.
	 * @param array    $valid_order_statuses Array of valid order statuses.
	 */
	public static function order_needs_payment( $needs_payment, $order, $valid_order_statuses ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		// $global = new WC_Gateway_Redsys_Global();
		// Skips checks if the order already needs payment.

		$order_id = $order->get_id();

		$need_token = WCRed()->check_order_needs_token_r( $order_id );

		if ( $need_token ) {
			return true;
		}

		if ( $needs_payment ) {
			return $needs_payment;
		}

		if ( $order->get_total() > 0 ) {
			return $needs_payment;
		}
	}
	/**
	 * Check simple product subscription.
	 *
	 * @param int $product_id Product ID.
	 */
	public function check_simple_product_subscription( $product_id ) {

		$this->debug( 'Function check_simple_product_subscription()' );

		$product = wc_get_product( $product_id );

		$is_variable = $product instanceof WC_Product_Variable;

		if ( $is_variable ) {
			$variations = $product->get_available_variations();
			foreach ( $variations as $variation ) {
				$variation_product  = wc_get_product( $variation['variation_id'] );
				$variation_id       = $variation_product->get_id();
				$subscription_check = $this->check_subscription( $variation_id );
				if ( 'R' === $subscription_check ) {
					return 'R';
				}
			}
			return 'C';
		} else {
			return $this->check_subscription( $product_id );
		}
	}
	/**
	 * Check if product is subscription.
	 *
	 * @param int $product_id Product ID.
	 */
	private function check_subscription( $product_id ) {
		$this->debug( 'Function check_subscription()' );
			$terms             = get_the_terms( $product_id, 'product_type' );
			$product_type_slug = '';

		if ( is_array( $terms ) && ! empty( $terms ) ) {
			$first_term = reset( $terms );
			if ( is_object( $first_term ) && isset( $first_term->slug ) ) {
				$product_type_slug = $first_term->slug;
			}
		}

		if ( $this->check_redsys_subscription_checkout( $product_id ) ) {
			$this->debug( 'check_redsys_subscription_checkout: TRUE' );
			return 'R';
		} elseif ( $this->check_yith_subscription_checkout( $product_id ) ) {
			$this->debug( 'check_yith_subscription_checkout: TRUE' );
			return 'R';
		} elseif ( $this->check_woo_subscription_checkout( $product_id ) ) {
			$this->debug( 'check_woo_subscription_checkout: TRUE' );
			return 'R';
		} elseif ( $this->check_sumo_subscription_checkout( $product_id ) ) {
			$this->debug( 'check_sumo_subscription_checkout: TRUE' );
			return 'R';
		} elseif ( class_exists( 'WC_Subscriptions_Cart' ) && WC_Subscriptions_Cart::cart_contains_subscription() ) {
			$this->debug( 'WC_Subscriptions_Cart::cart_contains_subscription(): TRUE' );
			return 'R';
		} elseif ( $this->check_subscription_aswc_checkout( $product_id ) ) {
			$this->debug( 'check_subscription_aswc_checkout(): TRUE' );
			return 'R';
		} elseif ( $this->check_wbte_wc_subscription_checkout( $product_id ) ) {
			$this->debug( 'check_wbte_wc_subscription_checkout(): TRUE' );
			return 'R';
		} elseif ( $this->check_wps_subscription_checkout( $product_id ) ) {
			$this->debug( 'check_wps_subscription_checkout(): TRUE' );
			return 'R';
		} elseif ( $this->check_wpsubscription_checkout( $product_id ) ) {
			$this->debug( 'check_wpsubscription_checkout(): TRUE' );
			return 'R';
		} elseif ( 'subscription' === $product_type_slug ) {
			$this->debug( 'get_the_terms( $product_id, "product_type" )[0]->slug: subscription' );
			return 'R';
		} elseif ( 'variable-subscription' === $product_type_slug ) {
			$this->debug( 'get_the_terms( $product_id, "product_type" )[0]->slug: variable-subscription' );
			return 'R';
		} elseif ( class_exists( 'WCS_ATT' ) ) {
			$this->debug( 'class_exists( "WCS_ATT" ): TRUE' );
			if ( get_post_meta( $product_id, '_wcsatt_schemes', true ) ) {
				$this->debug( 'get_post_meta( $product_id, "_wcsatt_schemes", true ): ' . get_post_meta( $product_id, '_wcsatt_schemes', true ) );
				// _wcsatt_schemes exists, so All Products Subscriptions is in action.
				return 'R';
			} else {
				$this->debug( 'get_post_meta( $product_id, "_wcsatt_schemes", true ): FALSE' );
			}
		} else {
			$this->debug( 'check_simple_product_subscription() return C )' );
			return 'C';
		}
	}
	/**
	 * Check if product needs preauth.
	 *
	 * @param int $product_id Product ID.
	 */
	public function need_preauth( $product_id ) {

		$global_preauth = $this->get_redsys_option( 'redsyspreauthall', 'redsys' );

		if ( 'yes' === $global_preauth ) {
			return true;
		}

		$need = get_post_meta( $product_id, '_redsyspreauth', true );
		if ( 'yes' === $need ) {
			return true;
		}
		return false;
	}
	/**
	 * Check if product needs token R.
	 *
	 * @param int $product_id Product ID.
	 */
	public function need_token_r( $product_id ) {

		$need = get_post_meta( $product_id, '_redsystokenr', true );
		if ( 'yes' === $need ) {
			return true;
		}
		return false;
	}
	/**
	 * Check if card needs Preauth
	 *
	 * @param array $the_card The Card.
	 */
	public function check_card_preauth( $the_card ) {

		$global_preauth = $this->get_redsys_option( 'redsyspreauthall', 'redsys' );

		if ( 'yes' === $global_preauth ) {
			return true;
		}

		foreach ( $the_card as $cart_item_key => $cart_item ) {
			$product_id = $cart_item['product_id'];
			$preauth    = $this->need_preauth( $product_id );
			if ( $preauth ) {
				return true;
			}
			continue;
		}
		return false;
	}
	/**
	 * Check Card for Subscription.
	 *
	 * @param array $the_card The Card.
	 */
	public function check_card_for_subscription( $the_card ) {

		if ( function_exists( 'wps_sfw_is_cart_has_subscription_product' ) && wps_sfw_is_cart_has_subscription_product() ) {
			return 'R';
		}

		foreach ( $the_card as $cart_item_key => $cart_item ) {

			$product_id = $cart_item['product_id'];

			if ( $this->check_wps_subscription_checkout( $product_id ) ) {
				return 'R';
			}

			if ( $this->check_wbte_wc_subscription_checkout( $product_id ) ) {
				return 'R';
			}

			if ( $this->check_wpsubscription_checkout( $product_id ) ) {
				return 'R';
			}

			if ( class_exists( 'WCS_ATT' ) ) {
				if ( ! empty( get_post_meta( $product_id, '_wcsatt_schemes', true ) ) ) {
					$this->debug( 'check_card_for_subscription All Product Subscriptions: ' . print_r( get_post_meta( $product_id, '_wcsatt_schemes', true ), true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
					return 'R';
				}
			}
			$token_type = $this->check_simple_product_subscription( $product_id );
			if ( 'R' === $token_type ) {
				return $token_type;
			}
			if ( class_exists( 'WC_Subscriptions_Cart' ) ) {
				if ( WC_Subscriptions_Cart::cart_contains_subscription() ) {
					return 'R';
				}
			}
			if ( function_exists( 'aswc_cart_has_subscription_product' ) && aswc_cart_has_subscription_product() ) {
				return 'R';
			}

			if ( 'subscription' === get_the_terms( $product_id, 'product_type' )[0]->slug ) {
				return 'R';
			} elseif ( 'variable-subscription' === get_the_terms( $product_id, 'product_type' )[0]->slug ) {
				return 'R';
			}
			continue;
		}
		return 'C';
	}
	/**
	 * Check if product needs token R.
	 *
	 * @param int $product_id Product ID.
	 */
	public function check_product_for_subscription( $product_id ) {
		$product = wc_get_product( $product_id );

		// Verifica si el producto es una instancia de WC_Product_Variable.
		$is_variable = $product instanceof WC_Product_Variable;

		if ( $is_variable ) {
			// Si es un producto variable, verifica cada variación.
			$variations = $product->get_available_variations();
			foreach ( $variations as $variation ) {
				$variation_product  = wc_get_product( $variation['variation_id'] );
				$subscription_check = $this->check_simple_product_subscription( $variation_product->get_id() );
				if ( 'R' === $subscription_check ) {
					return 'R';
				}
			}
		}
		if ( class_exists( 'WCS_ATT' ) ) {
			$schemes = $product->get_meta( '_wcsatt_schemes', true );
			if ( ! empty( $schemes ) ) {
				$this->debug( 'check_product_for_subscription All Product Subscriptions: ' . print_r( $schemes, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				return 'R';
			}
		}

		if ( $this->check_wps_subscription_checkout( $product_id ) ) {
			return 'R';
		}

		if ( $this->check_wbte_wc_subscription_checkout( $product_id ) ) {
			return 'R';
		}

		$token_type = $this->check_simple_product_subscription( $product_id );
		if ( 'R' === $token_type ) {
			return $token_type;
		}
		$token_type = $this->check_simple_product_subscription( $product_id );
		if ( 'R' === $token_type ) {
			return $token_type;
		}

		if ( class_exists( 'WC_Subscriptions_Product' ) ) {
			if ( WC_Subscriptions_Product::is_subscription( $product ) ) {
				return 'R';
			}
		}

		$product_type = $product->get_type();
		if ( 'subscription' === $product_type || 'variable-subscription' === $product_type ) {
			return 'R';
		}

		return 'C';
	}

	/**
	 * Get token by id.
	 *
	 * @param int $token_id Token ID.
	 */
	public function get_token_by_id( $token_id ) {

		$token = WC_Payment_Tokens::get( (int) $token_id );
		return (string) $token->get_token();
	}
	/**
	 * Get card brand.
	 *
	 * @param string $dscardbrand Card brand.
	 */
	public function get_card_brand( $dscardbrand = false ) {

		if ( ! $dscardbrand ) {
			return __( 'Unknown', 'woocommerce-redsys' );
		}
		if ( '1' === $dscardbrand ) {
			$dscardbrand = 'Visa';
		} elseif ( '2' === $dscardbrand ) {
			$dscardbrand = 'MasterCard';
		} elseif ( '8' === $dscardbrand ) {
			$dscardbrand = 'Amex';
		} elseif ( '9' === $dscardbrand ) {
			$dscardbrand = 'JCB';
		} elseif ( '6' === $dscardbrand ) {
			$dscardbrand = 'Diners';
		} elseif ( '22' === $dscardbrand ) {
			$dscardbrand = 'UPI';
		} elseif ( '7' === $dscardbrand ) {
			$dscardbrand = 'Privada';
		} else {
			$dscardbrand = __( 'Unknown', 'woocommerce-redsys' );
		}
		return $dscardbrand;
	}
	/**
	 * Función para obtener una opción configurada en 'redsys' o 'insite'.
	 *
	 * @param string $option Nombre de la opción a buscar.
	 * @return mixed Valor de la opción configurada o false si no existe.
	 */
	protected function get_configured_option( $option ) {
		// Comprobar configuración en 'redsys'.
		$value = WCRed()->get_redsys_option( $option, 'redsys' );
		if ( $value ) {
			return $value;
		}

		// Si no está configurado en 'redsys', comprobar en 'insite'.
		$value = WCRed()->get_redsys_option( $option, 'insite' );
		if ( $value ) {
			return $value;
		}

		// Si no se encuentra en ninguna configuración, devolver false.
		return false;
	}
	/**
	 * Get Redsys SHA-256.
	 *
	 * @return string Redsys SHA-256.
	 */
	public function get_redsys_sha_256() {
		$redsys_test = WCRed()->get_redsys_option( 'testmode', 'redsys' );
		$sha256_live = $this->get_redsys_option( 'secretsha256', 'redsys' );
		$sha256_test = $this->get_redsys_option( 'customtestsha256', 'redsys' );
		return 'yes' === $redsys_test ? $sha256_test : $sha256_live;
	}
	/**
	 * Get Redsys endpoint URL Rest.
	 *
	 * @return string Redsys endpoint URL.
	 */
	public function get_redsys_endpoint() {
		$redsys_test = WCRed()->get_redsys_option( 'testmode', 'redsys' );
		return 'yes' === $redsys_test ? $this->testurlws : $this->liveurlws;
	}
	/**
	 * Get token type.
	 *
	 * @param int    $token_id Token ID.
	 * @param string $token Token.
	 *
	 * @return string Token type.
	 */
	public function handle_token_deleted( $token_id, $token ) {

		$id_removed = WCRed()->get_redsys_transient( 'token_removed_' . $token_id );
		if ( $id_removed ) {
			return;
		}
		// Verificar si el token pertenece a Redsys.
		if ( ! in_array( $token->get_gateway_id(), array( 'redsys' ), true ) ) {
			return; // No hacer nada si no es un token de Redsys.
		}
		$this->debug( 'Function handle_token_deleted() called' );

		$data = array(
			'merchant_code'       => $this->get_configured_option( 'customer' ),
			'terminal'            => $this->get_configured_option( 'terminal' ),
			'sha256'              => $this->get_redsys_sha_256(),
			'redsys_adr'          => $this->get_redsys_endpoint(),
			'merchant_identifier' => $token->get_token(),
			'txnid'               => WCRed()->get_txnid( $token_id ),
			'token_id'            => $token_id,
		);

		$this->debug( 'Data to remove token: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Llamar a la función principal para eliminar el token.
		$result = $this->remove_token( $data );
	}
	/**
	 * Create remove payment method number
	 */
	public function create_remove_payment_method_number() {

		wp_cache_delete( 'number_remove_payment_method' );
		$current_number = get_option( 'number_remove_payment_method' );

		if ( ! $current_number ) {
			// Si no existe el número actual, inicializarlo con "1".
			update_option( 'number_remove_payment_method', '1', false );
			$number_to_send = '2' . str_pad( '1', 11, '0', STR_PAD_LEFT ); // Añadir prefijo "2".
			return $number_to_send;
		} else {
			// Incrementar el número actual y construir el nuevo número.
			$new_number    = intval( $current_number ) + 1;
			$string_number = strval( $new_number );
			update_option( 'number_remove_payment_method', $string_number, false );
			$number_to_send = '2' . str_pad( $string_number, 11, '0', STR_PAD_LEFT ); // Añadir prefijo "2".
			return $number_to_send;
		}
	}
	/**
	 * Remove token.
	 *
	 * @param array $data Data.
	 */
	public function remove_token( $data ) {

		$this->debug( 'Function remove_token() called' );
		$this->debug( 'Data received: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		/**
		 * Filter to disable remote token deletion temporarily while unexpected removals are investigated.
		 *
		 * @since 23.0.0
		 *
		 * @param bool  $disabled Whether the remote removal is disabled.
		 * @param array $data     Token payload received from Redsys.
		 */
		if ( apply_filters( 'redsys_disable_remote_token_removal', true, $data ) ) {
			return false;
		}

		$merchant_code       = $data['merchant_code'];
		$merchant_identifier = $data['merchant_identifier'];
		$order_id            = $this->create_remove_payment_method_number();
		$terminal            = ltrim( $data['terminal'], '0' );
		$secretsha256        = $data['sha256'];
		$redsys_adr          = $data['redsys_adr'];
		$txnid               = $data['txnid'];
		$token_id            = $data['token_id'];

		$this->debug( 'Ds_Merchant_MerchantCode: ' . $merchant_code );
		$this->debug( 'Ds_Merchant_Identifier: ' . $merchant_identifier );
		$this->debug( 'Ds_Merchant_Cof_Txnid: ' . $txnid );
		$this->debug( 'Ds_Mercheant_Order (generated): ' . $order_id );
		$this->debug( 'Ds_Merchant_Terminal: ' . $terminal );
		$this->debug( 'Ds_Merchant_TransactionType: 44' );
		$this->debug( 'redsys_adr: ' . $redsys_adr );
		$this->debug( 'Ds_Merchant_ProductDescription: Remove token' );

		$mi_obj = new WooRedsysAPI();

		$mi_obj->set_parameter( 'Ds_Merchant_MerchantCode', $merchant_code );
		$mi_obj->set_parameter( 'Ds_Merchant_Terminal', $terminal );
		$mi_obj->set_parameter( 'Ds_Merchant_TransactionType', '44' );
		$mi_obj->set_parameter( 'Ds_Merchant_Order', $order_id );
		$mi_obj->set_parameter( 'Ds_Merchant_Identifier', $merchant_identifier );
		$mi_obj->set_parameter( 'Ds_Merchant_Cof_Txnid', $txnid );
		$mi_obj->set_parameter( 'Ds_Merchant_ProductDescription', 'Remove token' );

		$this->debug( 'Parameters set in WooRedsysAPI object' );

		$version   = 'HMAC_SHA256_V1';
		$params    = $mi_obj->create_merchant_parameters();
		$signature = $mi_obj->create_merchant_signature( $secretsha256 );

		$this->debug( 'Merchant parameters created: ' . $params );
		$this->debug( 'Merchant signature created: ' . $signature );

		$response = wp_remote_post(
			$redsys_adr,
			array(
				'method'      => 'POST',
				'timeout'     => 45,
				'httpversion' => '1.0',
				'user-agent'  => 'WooCommerce',
				'body'        => array(
					'Ds_SignatureVersion'   => $version,
					'Ds_MerchantParameters' => $params,
					'Ds_Signature'          => $signature,
				),
			)
		);

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		$this->debug( "Response code: $response_code" );
		$this->debug( "Response body: $response_body" );

		if ( is_wp_error( $response ) ) {
			$this->debug( 'Error in wp_remote_post: ' . $response->get_error_message() );
			return false;
		}

		$result        = json_decode( $response_body );
		$decodec       = $mi_obj->decode_merchant_parameters( $result->Ds_MerchantParameters ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$decodec_array = json_decode( $decodec );

		$this->debug( 'Decoded response: ' . print_r( $decodec_array, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		$return = array(
			'order_id'        => $decodec_array->Ds_Order, // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		'merchant_code'       => $decodec_array->Ds_MerchantCode, // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		'terminal'            => ltrim( $decodec_array->Ds_Terminal, '0' ), // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		'ds_terminal'         => $decodec_array->Ds_Response, // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		'ds_transaction_type' => $decodec_array->Ds_TransactionType, // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		);

		$this->debug( 'Return data: ' . print_r( $return, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		if (
		(int) $order_id === (int) $decodec_array->Ds_Order && // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		(int) $merchant_code === (int) $decodec_array->Ds_MerchantCode && // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		(int) $terminal === (int) $decodec_array->Ds_Terminal && // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		000 === (int) $decodec_array->Ds_Response && // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		44 === (int) $decodec_array->Ds_TransactionType // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		) {
			$this->debug( 'Token removed successfully' );
			WCRed()->set_redsys_transient( 'token_removed_' . $token_id, 'yes', 60 );
			return true;
		} else {
			$this->debug( 'Token removal failed' );
			return false;
		}
	}
	/**
	 * Check REST connectivity (previously SOAP).
	 *
	 * @param string $terminal_state Terminal state (real|test).
	 *
	 * @return boolean
	 */
	public function check_soap( $terminal_state = 'real' ) {
		$link = ( 'real' === $terminal_state ) ? 'https://sis.redsys.es:443/sis/rest/trataPeticionREST' : 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';

		$response = wp_remote_get(
			$link,
			array(
				'timeout'   => 10,
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		return 200 === (int) wp_remote_retrieve_response_code( $response );
	}
	/**
	 * Get the IP.
	 *
	 * @return string
	 */
	public function get_the_ip() {

		if ( isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
		} elseif ( isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
		} elseif ( isset( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
		} else {
			return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		}
	}
	/**
	 * Send paygold link.
	 *
	 * @param int    $post_id Post ID.
	 * @param array  $data Data.
	 * @param string $type Type.
	 */
	public function send_paygold_link( $post_id = false, $data = false, $type = false ) {

		$status = '';

		if ( $post_id ) {
			$order  = $this->get_order( $post_id );
			$status = is_a( $order, 'WC_Order' ) ? $order->get_status() : '';
		}

		$this->debug( '$status: ' . $status );
		$this->debug( 'arrive to Global send_paygold_link() function' );
		$this->debug( '$post_id: ' . $post_id );
		$this->debug( '$data: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		if ( $post_id ) {

			// Capturamos todo de $post_id.
			$order_id                        = $post_id;
			$order                           = $this->get_order( $order_id );
			$type                            = $data['send_type'];
			$send_to                         = $data['send_to'];
			$subject                         = remove_accents( $this->get_redsys_option( 'subject', 'paygold' ) );
			$name                            = remove_accents( $order->get_billing_first_name() );
			$last_name                       = remove_accents( $order->get_billing_last_name() );
			$adress_ship_ship_addr_line1     = remove_accents( $order->get_billing_address_1() );
			$adress_ship_ship_addr_line2     = remove_accents( $order->get_billing_address_2() );
			$adress_ship_ship_addr_city      = remove_accents( $order->get_billing_city() );
			$adress_ship_ship_addr_state     = remove_accents( strtolower( $order->get_billing_state() ) );
			$adress_ship_ship_addr_post_code = remove_accents( $order->get_billing_postcode() );
			$adress_ship_ship_addr_country   = remove_accents( strtolower( $order->get_billing_country() ) );
			$customermail                    = $order->get_billing_email();
			$order_total_sign                = $this->redsys_amount_format( $order->get_total() );
			$orderid2                        = $this->prepare_order_number( $order_id, 'paygold' );
			// Persist the order number to meta (_redsys_transaction_id2) so the
			// notification can recover the real order ID even if the PayGold link is
			// paid days later, once the order-number transient (1h) has expired.
			// Avoids the lossy substr/ltrim fallback for large order IDs.
			$this->update_order_meta( $order_id, '_redsys_transaction_id2', $orderid2 );
			$product_description             = $this->product_description( $order, 'paygold' );
			$description                     = WCRed()->product_description( $order, 'paygold' );
		} else {
			$order_id                        = $this->create_add_payment_method_number();
			$user_id                         = $data['user_id'];
			$user                            = get_user_by( 'id', $user_id );
			$type                            = $data['link_type'];
			$token_type                      = $data['token_type'];
			$send_to                         = $data['send_to'];
			$subject                         = remove_accents( $this->get_redsys_option( 'subject', 'paygold' ) );
			$name                            = remove_accents( $user->billing_first_name );
			$last_name                       = remove_accents( $user->billing_last_name );
			$adress_ship_ship_addr_line1     = remove_accents( $user->billing_address_1 );
			$adress_ship_ship_addr_line2     = remove_accents( $user->billing_address_2 );
			$adress_ship_ship_addr_city      = remove_accents( $user->billing_city );
			$adress_ship_ship_addr_state     = remove_accents( strtolower( $user->billing_state ) );
			$adress_ship_ship_addr_post_code = remove_accents( $user->billing_postcode );
			$adress_ship_ship_addr_country   = remove_accents( strtolower( $user->billing_country ) );
			$customermail                    = $data['email'];
			$order_total_sign                = '0';
			$orderid2                        = $order_id;
			$product_description             = 'Add Payment Method';
			$description                     = $data['description'];
		}
		$texto_libre1         = '';
		$sms_txt              = $this->get_redsys_option( 'sms', 'paygold' );
		$currency_codes       = $this->get_currencies();
		$currency             = $currency_codes[ get_woocommerce_currency() ];
		$paygold              = new WC_Gateway_Paygold_Redsys();
			$url_ok           = esc_attr( WCRed()->check_url( add_query_arg( 'utm_nooverride', '1', $paygold->get_return_url( $order ) ) ) );
		$transaction_type     = 'F';
		$mi_obj               = new WooRedsysAPIWS();
		$liveurlws            = 'https://sis.redsys.es:443/sis/services/SerClsWSEntradaV2?wsdl';
		$customer             = $this->get_redsys_option( 'customer', 'paygold' );
		$commercename         = $this->get_redsys_option( 'commercename', 'paygold' );
		$ds_merchant_terminal = $this->get_redsys_option( 'terminal', 'paygold' );
		$secretsha256         = $this->get_redsys_option( 'secretsha256', 'paygold' );
		$descripredsys        = $this->get_redsys_option( 'descripredsys', 'paygold' );
		$merchantgroup        = $this->get_redsys_option( 'merchantgroup', 'paygold' );
		$p2f_xmldata          = '&lt;![CDATA[&lt;nombreComprador&gt;' . $name . ' ' . $last_name . '&lt;&#47;nombreComprador&gt;&lt;direccionComprador&gt;' . $adress_ship_ship_addr_line1 . ' ' . $adress_ship_ship_addr_line2 . ', ' . $adress_ship_ship_addr_city . ', ' . $adress_ship_ship_addr_state . ', ' . $adress_ship_ship_addr_post_code . ', ' . $adress_ship_ship_addr_country . '&lt;&#47;direccionComprador&gt;&lt;textoLibre1&gt;' . $texto_libre1 . '&lt;&#47;textoLibre1&gt;&lt;subjectMailCliente&gt;' . $subject . '&lt;&#47;subjectMailCliente&gt;]]&gt;';
		$ds_signature         = '';
		$expiration           = $this->get_redsys_option( 'expiration', 'paygold' );
		$not_use_https        = $this->get_redsys_option( 'not_use_https', 'paygold' );
		$notify_url_not_https = str_replace( 'https:', 'http:', add_query_arg( 'wc-api', 'WC_Gateway_paygold', $this->get_notify_home_url() ) );
		$notify_url           = add_query_arg( 'wc-api', 'WC_Gateway_paygold', $this->get_notify_home_url() );

		if ( ! $expiration ) {
			$expiration = '1440';
		}

		if ( 'yes' === $this->get_redsys_option( 'debug', 'paygold' ) ) {
			$this->debug( '$expiration: ' . $expiration );
		}

		if ( 'yes' === $not_use_https ) {
				$final_notify_url = $notify_url_not_https;
		} else {
			$final_notify_url = $notify_url;
		}

		if ( 'yes' === $this->get_redsys_option( 'debug', 'paygold' ) ) {
			$this->debug( '$final_notify_url: ' . $final_notify_url );
		}

		if ( ! $merchantgroup ) {
			$ds_merchant_group = '';
		} else {
			$ds_merchant_group = '<DS_MERCHANT_GROUP>' . $merchantgroup . '</DS_MERCHANT_GROUP>';
		}

		if ( 'SMS' === $type ) {
			$send     = '<DS_MERCHANT_CUSTOMER_MOBILE>' . $send_to . '</DS_MERCHANT_CUSTOMER_MOBILE>';
			$sms_text = '<DS_MERCHANT_CUSTOMER_SMS_TEXT>' . $sms_txt . '</DS_MERCHANT_CUSTOMER_SMS_TEXT>';
			$xmldata  = '';
		} else {
			$send     = '<DS_MERCHANT_CUSTOMER_MAIL>' . $send_to . '</DS_MERCHANT_CUSTOMER_MAIL>';
			$sms_text = '';
			$xmldata  = '<DS_MERCHANT_P2F_XMLDATA>' . $p2f_xmldata . '</DS_MERCHANT_P2F_XMLDATA>';
		}

		$merchant_params = array(
			'DS_MERCHANT_AMOUNT'             => $order_total_sign,
			'DS_MERCHANT_ORDER'              => $orderid2,
			'DS_MERCHANT_MERCHANTCODE'       => $customer,
			'DS_MERCHANT_CURRENCY'           => $currency,
			'DS_MERCHANT_MERCHANTURL'        => $final_notify_url,
			'DS_MERCHANT_TERMINAL'           => $ds_merchant_terminal,
			'DS_MERCHANT_PRODUCTDESCRIPTION' => WCRed()->clean_data( $description ),
			'DS_MERCHANT_P2F_EXPIRYDATE'     => $expiration,
			'DS_MERCHANT_URLOK'              => $url_ok,
			'DS_MERCHANT_TRANSACTIONTYPE'    => $transaction_type,
		);

		if ( 'Add Payment Method' === $product_description ) {
			if ( 'R' === $token_type ) {
				$merchant_params['DS_MERCHANT_IDENTIFIER'] = 'REQUIRED';
				$merchant_params['DS_MERCHANT_COF_INI']    = 'S';
				$merchant_params['DS_MERCHANT_COF_TYPE']   = 'R';
				if ( $ds_merchant_group ) {
					$merchant_params['DS_MERCHANT_GROUP'] = $merchantgroup;
				}
				$exp_sec = $expiration * 60;
				$trans   = $orderid2 . '_add_method_type_subcription';
				WCRed()->set_redsys_transient( $trans, 'R', $exp_sec );
				WCRed()->set_redsys_transient( $orderid2 . '_user_id_token', $user_id, $exp_sec );
			}
			if ( 'C' === $token_type ) {
				$merchant_params['DS_MERCHANT_IDENTIFIER'] = 'REQUIRED';
				$merchant_params['DS_MERCHANT_COF_INI']    = 'S';
				$merchant_params['DS_MERCHANT_COF_TYPE']   = 'C';
				if ( $ds_merchant_group ) {
					$merchant_params['DS_MERCHANT_GROUP'] = $merchantgroup;
				}
				$exp_sec = $expiration * 60;
				$trans   = $orderid2 . '_add_method_type_subcription';
				WCRed()->set_redsys_transient( $trans, 'C', $exp_sec );
				WCRed()->set_redsys_transient( $orderid2 . '_user_id_token', $user_id, $exp_sec );
			}
		} elseif ( $ds_merchant_group ) {
			$merchant_params['DS_MERCHANT_GROUP'] = $merchantgroup;
		}

		if ( 'SMS' === $type ) {
			$merchant_params['DS_MERCHANT_CUSTOMER_MOBILE']   = $send_to;
			$merchant_params['DS_MERCHANT_CUSTOMER_SMS_TEXT'] = $sms_text ? wp_strip_all_tags( $sms_txt ) : wp_strip_all_tags( $sms_txt );
		} else {
			$merchant_params['DS_MERCHANT_CUSTOMER_MAIL'] = $send_to;
			$merchant_params['DS_MERCHANT_P2F_XMLDATA']   = $p2f_xmldata;
		}

		$rest_client = new Redsys_REST_Client(
			array(
				'debug'      => ( 'yes' === $this->get_redsys_option( 'debug', 'paygold' ) ),
				'log_source' => 'paygold',
			)
		);

		// Paygold no tiene modo pruebas: siempre endpoint de producción.
		$redsys_rest_endpoint = $rest_client->get_endpoint( false );
		if ( 'yes' === $this->get_redsys_option( 'debug', 'paygold' ) ) {
			$this->debug( '$redsys_rest_endpoint: ' . $redsys_rest_endpoint );
		}

		$payload      = $rest_client->build_signed_payload( $merchant_params, $secretsha256 );
		$rest_request = $rest_client->send_request(
			$payload,
			false,
			array(
				'endpoint' => $redsys_rest_endpoint,
			)
		);

		if ( is_wp_error( $rest_request ) ) {
			$this->debug( 'There was and error: ' . $rest_request->get_error_message() );
			return 'error';
		}

		$validated = $rest_client->decode_and_validate_response( $rest_request['decoded_body'], $secretsha256 );
		if ( is_wp_error( $validated ) ) {
			$this->debug( 'There was and error: ' . $validated->get_error_message() );
			return 'error';
		}

		$rest_params       = $validated['params'];
		$authorisationcode = isset( $rest_params['Ds_AuthorisationCode'] ) ? (string) $rest_params['Ds_AuthorisationCode'] : '';
		$codigo            = isset( $rest_params['Ds_Response'] ) ? (int) $rest_params['Ds_Response'] : null;
		$redsys_order      = isset( $rest_params['Ds_Order'] ) ? (string) $rest_params['Ds_Order'] : '';
		$terminal          = isset( $rest_params['Ds_Terminal'] ) ? (string) $rest_params['Ds_Terminal'] : '';
		$currency_code     = isset( $rest_params['Ds_Currency'] ) ? (string) $rest_params['Ds_Currency'] : '';
		$response          = $codigo;
		$urlpago2fases     = isset( $rest_params['Ds_UrlPago2Fases'] ) ? (string) $rest_params['Ds_UrlPago2Fases'] : '';

		if ( 9998 === (int) $response && ! empty( $urlpago2fases ) ) {
			$this->debug( '$urlpago2fases: ' . $urlpago2fases );
			return $urlpago2fases;
		} else {
			$error = $this->get_error( $codigo );
			$this->debug( 'There was and error: ' . $error );
			return $error;
		}
	}
	/**
	 * Check if we need to flush rewrite rules
	 *
	 * @return bool
	 */
	public function has_to_flush() {

		$flush_version = get_option( 'redsys_flush_version' );

		if ( ! $flush_version || (int) $flush_version < (int) REDSYS_FLUSH_VERSION ) {
			update_option( 'redsys_flush_version', REDSYS_FLUSH_VERSION );
			return true;
		} else {
			return false;
		}
	}
	/**
	 * Check if an order needs a token
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return bool
	 */
	public function check_order_needs_token_r( $order_id ) {
		$order = wc_get_order( $order_id );
		$items = $order->get_items();
		foreach ( $items as $item ) {
			$product_id = $item->get_product_id();
			$get        = get_post_meta( $product_id, '_redsystokenr', true );
			if ( 'yes' === $get ) {
				return true;
			}
			continue;
		}
		return false;
	}
	/**
	 * Base64 URL encode
	 *
	 * @param string $json The input string to encode.
	 * @return string The base64 URL encoded string.
	 */
	public function base64_url_encode( $json ) {
		return strtr( base64_encode( $json ), '+/', '-_' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}
	/**
	 * Do the 3D Secure method
	 *
	 * @param int $order_id Order ID.
	 */
	public function do_make_3dmethod( $order_id ) {

		$three_ds_server_trans_id = WCRed()->get_redsys_transient( 'threeDSServerTransID_' . $order_id );
		$three_ds_method_url      = WCRed()->get_redsys_transient( 'threeDSMethodURL_' . $order_id );
		$final_notify_url         = WCRed()->get_redsys_transient( 'final_notify_url_' . $order_id );
		$array_data               = array(
			'threeDSServerTransID'         => $three_ds_server_trans_id,
			'threeDSMethodNotificationURL' => $final_notify_url,
		);
		$json                     = wp_json_encode( $array_data );
		$this->debug( '$json: ' . $json );
		$json_datos_3dsecure_codificad = $this->base64_url_encode( $json ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		$this->debug( '$json_datos_3dsecure_codificad: ' . $json_datos_3dsecure_codificad );
		echo '<form id="tresdmethod" method="POST" action="' . esc_url( $three_ds_method_url ) . '">
				<input type="hidden" name="threeDSMethodData" value="' . esc_html( $json_datos_3dsecure_codificad ) . '" />
				<input name="submit_3ds" type="submit" class="button-alt" id="submit_redsys_3ds_method" value="' . esc_html__( 'Press here if you are not redirected', 'woocommerce-redsys' ) . '" />
			</form>';
	}
	/**
	 * Send push notifications
	 *
	 * @param string $type Type of notification.
	 */
	public function send_push( $type ) {

		if ( 'error' === $type || ! $type ) {
			return true;
		}
		return false;
	}
	/**
	 * Push notifications
	 *
	 * @param string $message Message.
	 * @param string $type Type of notification.
	 */
	public function push( $message, $type = false ) {

		$send = $this->send_push( $type );
		if ( $send ) {
			$push = new Redsys_Push_Notifications();
			$push->call( $message );
		}
	}
	/**
	 * Get Order Edit URL
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_order_edit_url( $order_id ) {
		if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$url = get_admin_url() . 'admin.php?page=wc-orders&id=' . esc_attr( $order_id ) . '&amp;action=edit';
		} else {
			$url = get_admin_url() . 'post.php?post=' . esc_attr( $order_id ) . '&amp;action=edit';
		}
		return $url;
	}
	/**
	 * Get Post Edit URL
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_post_edit_url( $order_id ) {
		_doing_it_wrong( 'WCRed()->get_post_edit_url( $order_id )', 'Deprecated function, use WCRed()->get_order_edit_url( $order_id )', '19.0.0' );
		$url = esc_url( $this->get_order_edit_url( $order_id ) );
		return $url;
	}
	/**
	 * Get last 4 digits of a card number, with support for masked or short inputs.
	 *
	 * @param string $number  Primary card number or masked.
	 * @param string $number2 Secondary card number.
	 *
	 * @return string Last 4 digits.
	 */
	public function get_last_four( $number = false, $number2 = false ) {

		if ( ( ! $number2 && ! $number ) || ( '' === $number && '' === $number2 ) ) {
			return '0000';
		}

		$source = $number2 ? $number2 : $number;

		// Remove all non-digit characters (e.g., asterisks).
		$digits = preg_replace( '/\D/', '', $source );

		// Return last 4 digits or pad if less than 4.
		return ( strlen( $digits ) >= 4 ) ? substr( $digits, -4 ) : str_pad( $digits, 4, '0', STR_PAD_LEFT );
	}
	/**
	 * Add subscription note
	 *
	 * @param string $text Text.
	 * @param int    $order_id Order ID.
	 *
	 * @return bool
	 */
	public function add_subscription_note( $text, $order_id ) {

		// Try WooCommerce Subscriptions first.
		if ( function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			$subscriptions = wcs_get_subscriptions_for_order( $order_id, array( 'order_type' => 'any' ) );
			if ( $subscriptions ) {
				foreach ( $subscriptions as $subscription_id => $subscription_obj ) {
					$subscription_obj->add_order_note( $text );
				}
				return true;
			}
		}

		// Try SUMO Subscriptions.
		if ( function_exists( 'sumosubs_get_subscriptions_by_order' ) && function_exists( 'sumo_add_subscription_note' ) ) {
			$subscriptions = sumosubs_get_subscriptions_by_order( $order_id );
			if ( ! empty( $subscriptions ) ) {
				foreach ( $subscriptions as $subscription_id ) {
					sumo_add_subscription_note( $text, $subscription_id, 'system', 'redsys_payment' );
				}
				return true;
			}
		}

		return false;
	}
	/**
	 * Check if the product key is valid
	 *
	 * @return bool
	 */
	public function check_product_key() {
		if ( is_multisite() ) {
			switch_to_blog( REDSYS_LICENSE_SITE_ID );
		}

		$license = WCRed()->get_redsys_transient( 'redsys_license_active' );

		if ( 'yes' === $license ) {
			if ( is_multisite() ) {
				restore_current_blog();
			}
			return true;
		}

		if ( ! class_exists( 'WC_Helper' ) ) {
			if ( is_multisite() ) {
				restore_current_blog();
			}
			return;
		}

		$woocommerce_account_auth = WC_Helper_Options::get( 'auth' );
		if ( empty( $woocommerce_account_auth ) ) {
			if ( is_multisite() ) {
				restore_current_blog();
			}
			return false;
		}

		$woocommerce_account_connected = ! empty( $woocommerce_account_auth );

		if ( ! $woocommerce_account_connected ) {
			if ( is_multisite() ) {
				restore_current_blog();
			}
			return false;
		}

		$woocommerce_account_subscriptions = WC_Helper::get_subscriptions();
		$site_id                           = absint( $woocommerce_account_auth['site_id'] );
		$has_active_product_key            = false;

		foreach ( $woocommerce_account_subscriptions as $subscription ) {
			if ( isset( $subscription['product_id'] ) && REDSYS_PRODUCT_ID_WOO === $subscription['product_id'] ) {
				$has_active_product_key = in_array( $site_id, $subscription['connections'], false ); // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- In case the value from $subscription['connections'] is a string.
				if ( true === $has_active_product_key ) {
					WCRed()->set_redsys_transient( 'redsys_license_active', 'yes', WEEK_IN_SECONDS );
					if ( is_multisite() ) {
						restore_current_blog();
					}
					return true;
				}
			}
		}

		if ( is_multisite() ) {
			restore_current_blog();
		}
		return false;
	}
	/**
	 * Check if the card needs preauth.
	 *
	 * @return bool
	 */
	public function cart_has_preauth() {

		if ( did_action( 'wp_loaded' ) && isset( WC()->cart ) ) {
			$contents = WC()->cart->get_cart();
			if ( ! empty( $contents ) ) {

				$global_preauth = $this->get_redsys_option( 'redsyspreauthall', 'redsys' );

				if ( 'yes' === $global_preauth ) {
					return true;
				}

				foreach ( $contents as $item_key => $item ) {
					$product_id = $item['product_id'];
					if ( $this->need_preauth( $product_id ) ) {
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
	 * Check if the card needs tokenization.
	 *
	 * @return bool
	 */
	public function cart_has_token_r() {

		if ( did_action( 'wp_loaded' ) && isset( WC()->cart ) ) {
			$contents = WC()->cart->get_cart();
			if ( ! empty( $contents ) ) {

				foreach ( $contents as $item_key => $item ) {
					$product_id = $item['product_id'];
					if ( $this->need_token_r( $product_id ) ) {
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
	 * Disable gateways that don't support preauth.
	 *
	 * @param array $available_gateways Available gateways.
	 *
	 * @return bool
	 */
	public function disable_gateways_preauth( $available_gateways ) {

		if ( $this->cart_has_preauth() ) {
			foreach ( $available_gateways as $gateway_id => $gateway ) {

				$supports_preauth = $gateway->supports( 'redsys_preauth' );
				$support_filter   = apply_filters( 'redsys_allow_preauth', $gateway_id, false );

				if ( ! $supports_preauth && ! $support_filter ) {
					unset( $available_gateways[ $gateway_id ] );
				}
			}
		}
		return $available_gateways;
	}
	/**
	 * Disable gateways that don't support tokenization.
	 *
	 * @param array $available_gateways Available gateways.
	 *
	 * @return bool
	 */
	public function disable_gateways_token_r( $available_gateways ) {

		if ( $this->cart_has_token_r() ) {
			foreach ( $available_gateways as $gateway_id => $gateway ) {

				$supports_token_r = $gateway->supports( 'redsys_token_r' );
				$support_filter   = apply_filters( 'redsys_allow_token_r', $gateway_id, false );

				if ( ! $supports_token_r && ! $support_filter ) {
					unset( $available_gateways[ $gateway_id ] );
				}
			}
		}
		return $available_gateways;
	}
	/**
	 * Get order item.
	 *
	 * @param int      $item_id Item id.
	 * @param WC_Order $order Order.
	 * @return array
	 * @throws InvalidArgumentException Invalid data.
	 */
	public function get_order_item( $item_id, $order ) {

		$item = array();

		if ( ! is_a( $order, 'WC_Abstract_Order' ) ) {
			throw new InvalidArgumentException( esc_html__( 'Invalid data. No valid subscription / order was passed in.', 'woocommerce-redsys' ), 422 );
		}

		if ( ! absint( $item_id ) ) {
			throw new InvalidArgumentException( esc_html__( 'Invalid data. No valid item id was passed in.', 'woocommerce-redsys' ), 422 );
		}

		foreach ( $order->get_items() as $line_item_id => $line_item ) {
			if ( $item_id === $line_item_id ) {
				$item = $line_item;
				break;
			}
		}

		return $item;
	}
	/**
	 * Check and ensure the given URL includes the site's domain.
	 *
	 * @param string $url The URL to check.
	 * @return string The updated URL with the domain ensured.
	 */
	public function check_url( $url ) {
		// Obtener el dominio actual del sitio.
		$site_url = home_url();

		// Logger de WooCommerce (source: redsys-global).
		$logger = function_exists( 'wc_get_logger' ) ? wc_get_logger() : null;

		if ( $logger ) {
			$logger->debug(
				'check_url start ' . wp_json_encode(
					array(
						'input_url' => (string) $url,
						'site_url'  => (string) $site_url,
					)
				),
				array( 'source' => 'redsys-global' )
			);
		}

		// Si la URL ya es absoluta (tiene esquema), no prefijar home_url.
		// Esto permite dominios custom de notificación distintos al home_url.
		$is_absolute = ( 0 === strpos( $url, 'http://' ) || 0 === strpos( $url, 'https://' ) );

		if ( $is_absolute ) {
			if ( $logger ) {
				$logger->debug( 'check_url: input is already an absolute URL, skipping prefix.', array( 'source' => 'redsys-global' ) );
			}
		} elseif ( strpos( $url, $site_url ) !== 0 ) {
			if ( $logger ) {
				$logger->debug( 'check_url: input missing site domain, prefixing.', array( 'source' => 'redsys-global' ) );
			}
			// Si no incluye el dominio, añadirlo.
			$url = trailingslashit( $site_url ) . ltrim( $url, '/' );
		} elseif ( $logger ) {
				$logger->debug( 'check_url: input already contains site domain.', array( 'source' => 'redsys-global' ) );
		}

		if ( $logger ) {
			$logger->debug(
				'check_url return ' . wp_json_encode(
					array(
						'return_url' => (string) $url,
					)
				),
				array( 'source' => 'redsys-global' )
			);
		}

		return $url;
	}
	/**
	 * Get canonical product id.
	 *
	 * @param WC_Product|WC_Order_Item $item_or_product Item or product.
	 */
	public function get_canonical_product_id( $item_or_product ) {

		if ( is_a( $item_or_product, 'WC_Product' ) ) {
			$product_id = $item_or_product->get_id();
		} elseif ( is_a( $item_or_product, 'WC_Order_Item' ) ) {
			$product_id = ( $item_or_product->get_variation_id() ) ? $item_or_product->get_variation_id() : $item_or_product->get_product_id();
		} else {
			$product_id = ( ! empty( $item_or_product['variation_id'] ) ) ? $item_or_product['variation_id'] : $item_or_product['product_id'];
		}

		return $product_id;
	}
	/**
	 * Check if checkout uses blocks.
	 *
	 * Uses WooCommerce's CartCheckoutUtils when available (handles FSE block themes
	 * where the checkout block lives in a template, not in the page post_content).
	 *
	 * @return bool
	 */
	public function checkout_use_block() {
		// WooCommerce 8.3+ provides a reliable helper that also checks FSE templates.
		if ( class_exists( '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils' )
			&& method_exists( '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils', 'is_checkout_block_default' )
		) {
			return \Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils::is_checkout_block_default();
		}

		$checkout_page_id = wc_get_page_id( 'checkout' );

		// Block themes: check templates stored in the database.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			if ( class_exists( '\Automattic\WooCommerce\Blocks\Utils\BlockTemplateUtils' )
				&& method_exists( '\Automattic\WooCommerce\Blocks\Utils\BlockTemplateUtils', 'get_block_templates_from_db' )
			) {
				$templates = \Automattic\WooCommerce\Blocks\Utils\BlockTemplateUtils::get_block_templates_from_db( array( 'checkout' ), 'wp_template' );
				foreach ( $templates as $template ) {
					if ( ! empty( $template->content ) && has_block( 'woocommerce/checkout', $template->content ) ) {
						return true;
					}
				}
			}
		}

		if ( class_exists( 'WC_Blocks_Utils' ) && method_exists( 'WC_Blocks_Utils', 'has_block_in_page' ) ) {
			return WC_Blocks_Utils::has_block_in_page( $checkout_page_id, 'woocommerce/checkout' );
		}

		// Fallback: check the page post_content directly.
		if ( function_exists( 'has_block' ) && $checkout_page_id ) {
			$post = get_post( $checkout_page_id );
			if ( $post && has_block( 'woocommerce/checkout', $post->post_content ) ) {
				return true;
			}
		}

		return false;
	}
	/**
	 * Check if cart uses blocks.
	 *
	 * Uses WooCommerce's CartCheckoutUtils when available (handles FSE block themes
	 * where the cart block lives in a template, not in the page post_content).
	 *
	 * @return bool
	 */
	public function cart_use_block() {
		// WooCommerce 8.3+ provides a reliable helper that also checks FSE templates.
		if ( class_exists( '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils' )
			&& method_exists( '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils', 'is_cart_block_default' )
		) {
			return \Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils::is_cart_block_default();
		}

		$cart_page_id = wc_get_page_id( 'cart' );

		// Block themes: check templates stored in the database.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			if ( class_exists( '\Automattic\WooCommerce\Blocks\Utils\BlockTemplateUtils' )
				&& method_exists( '\Automattic\WooCommerce\Blocks\Utils\BlockTemplateUtils', 'get_block_templates_from_db' )
			) {
				$templates = \Automattic\WooCommerce\Blocks\Utils\BlockTemplateUtils::get_block_templates_from_db( array( 'cart' ), 'wp_template' );
				foreach ( $templates as $template ) {
					if ( ! empty( $template->content ) && has_block( 'woocommerce/cart', $template->content ) ) {
						return true;
					}
				}
			}
		}

		if ( class_exists( 'WC_Blocks_Utils' ) && method_exists( 'WC_Blocks_Utils', 'has_block_in_page' ) ) {
			return WC_Blocks_Utils::has_block_in_page( $cart_page_id, 'woocommerce/cart' );
		}

		// Fallback: check the page post_content directly.
		if ( function_exists( 'has_block' ) && $cart_page_id ) {
			$post = get_post( $cart_page_id );
			if ( $post && has_block( 'woocommerce/cart', $post->post_content ) ) {
				return true;
			}
		}

		return false;
	}
	/**
	 * Check if the cart needs preauth.
	 *
	 * @return bool
	 */
	public function all_virtual_products() {
		// Comprueba si WC() y WC()->cart están definidos.
		if ( ! function_exists( 'WC' ) || ! isset( WC()->cart ) ) {
			return false; // Retorna falso porque no se puede determinar el estado del carrito.
		}

		// Comprueba si el carrito está vacío.
		if ( WC()->cart->is_empty() ) {
			return false; // Retorna falso porque el carrito está vacío.
		}

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$producto = $cart_item['data'];
			// Verifica si el producto es simple y no es virtual.
			if ( ! $producto->is_virtual() ) {
				return false;
			}
			// Si el producto es variable, verifica cada variación en el carrito.
			if ( $producto->is_type( 'variable' ) ) {
				$variaciones = $producto->get_available_variations();
				foreach ( $variaciones as $variacion ) {
					$producto_variacion = new WC_Product_Variation( $variacion['variation_id'] );
					if ( ! $producto_variacion->is_virtual() ) {
						return false;
					}
				}
			}
		}
		return true;
	}
	/**
	 * Check if order is a payment method change.
	 *
	 * @param int $order_id Order ID.
	 * @return bool
	 */
	public function is_payment_method_change_order( $order_id ) {

		// Check if this order is for a payment method change (from Woo Subscriptions).
		if ( function_exists( 'wcs_is_subscription' ) && wcs_is_subscription( $order_id ) ) {
			$this->debug( 'Checking is_payment_method_change_order = TRUE' );
			return true;
		}
		$this->debug( 'Checking is_payment_method_change_order = FALSE' );
		return false;
	}
	/**
	 * Get notify hom URL
	 *
	 * @param bool $checkout Checkout.
	 *
	 * @return string
	 */
	public function get_notify_home_url( $checkout = false ) {
		// Los métodos checkout (InSite, Bizum Checkout, etc.) NUNCA deben usar dominio personalizado
		// porque dependen de flujos PSD2/3DS con callbacks CRES que deben llegar al mismo dominio.
		if ( $checkout ) {
			return home_url( '/' );
		}

		// Para métodos de redirección, usar dominio personalizado si está configurado.
		$option_url_notify = get_option( 'redsys_url_notify', false );

		if ( empty( $option_url_notify ) || '' === trim( $option_url_notify ) ) {
			return home_url( '/' );
		}

		$option_url_notify = trim( $option_url_notify );

		// Asegurar que el dominio custom siempre tenga esquema https://.
		if ( 0 !== strpos( $option_url_notify, 'http://' ) && 0 !== strpos( $option_url_notify, 'https://' ) ) {
			$option_url_notify = 'https://' . $option_url_notify;
		}

		return trailingslashit( $option_url_notify );
	}
	/**
	 * Apply a gateway-specific filter to payment data and ALWAYS save
	 * payment credentials (FUC, Terminal, SHA256, Currency, Testmode) to order meta.
	 *
	 * @param string $filter_name The filter name (e.g., 'redsys_modify_data_to_send').
	 * @param array  $data_send   The payment data array (must contain 'customer',
	 *                            'DSMerchantTerminal', 'secretsha256', 'currency' keys.
	 *                            Optionally 'testmode' with 'yes' or 'no').
	 * @param int    $order_id    The WooCommerce order ID.
	 * @param string $log_channel The log channel name (e.g., 'redsys', 'bizumredsys').
	 * @param bool   $debug       Whether debug logging is enabled.
	 *
	 * @return array The (possibly filtered) data array.
	 */
	public function apply_gateway_filter_and_save_meta( $filter_name, $data_send, $order_id, $log_channel = 'redsys', $debug = false ) {

		$data_send = apply_filters( $filter_name, $data_send );

		if ( $debug ) {
			WCRed()->log( $log_channel, ' ' );
			WCRed()->log( $log_channel, 'apply_gateway_filter_and_save_meta() - filter: ' . $filter_name );
			WCRed()->log( $log_channel, ' ' );
		}

		// Check if order exists before saving meta.
		// In classic checkout AJAX, $order_id may be a Redsys order number (no WC order yet).
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			if ( $debug ) {
				WCRed()->log( $log_channel, 'apply_gateway_filter_and_save_meta() - Order #' . $order_id . ' not found, skipping meta save (filter still applied).' );
			}
			return $data_send;
		}

		$meta_data = array(
			'_order_fuc_redsys'        => isset( $data_send['customer'] ) ? $data_send['customer'] : '',
			'_payment_terminal_redsys' => isset( $data_send['DSMerchantTerminal'] ) ? $data_send['DSMerchantTerminal'] : '',
			'_redsys_secretsha256'     => isset( $data_send['secretsha256'] ) ? $data_send['secretsha256'] : '',
		);

		if ( ! empty( $data_send['currency'] ) ) {
			$meta_data['_corruncy_code_redsys'] = $data_send['currency'];
		}

		if ( isset( $data_send['testmode'] ) ) {
			$meta_data['_redsys_test_mode'] = $data_send['testmode'];
		}

		WCRed()->update_order_meta( $order_id, $meta_data );

		if ( $debug ) {
			WCRed()->log( $log_channel, 'Payment credentials saved to order meta:' );
			WCRed()->log( $log_channel, '  _order_fuc_redsys: ' . ( isset( $data_send['customer'] ) ? $data_send['customer'] : '' ) );
			WCRed()->log( $log_channel, '  _payment_terminal_redsys: ' . ( isset( $data_send['DSMerchantTerminal'] ) ? $data_send['DSMerchantTerminal'] : '' ) );
			WCRed()->log( $log_channel, '  _redsys_secretsha256: ' . WCRed()->mask_secret( isset( $data_send['secretsha256'] ) ? $data_send['secretsha256'] : '' ) );
			if ( ! empty( $data_send['currency'] ) ) {
				WCRed()->log( $log_channel, '  _corruncy_code_redsys: ' . $data_send['currency'] );
			}
			if ( isset( $data_send['testmode'] ) ) {
				WCRed()->log( $log_channel, '  _redsys_test_mode: ' . $data_send['testmode'] );
			}
		}

		return $data_send;
	}
	/**
	 * Get payment credentials from parent order/subscription meta for renewals.
	 * Falls back to gateway settings if meta is not found.
	 *
	 * @param WC_Order $renewal_order The renewal order.
	 * @param object   $gateway       The payment gateway instance.
	 * @param int      $user_id       The customer user ID.
	 * @param string   $log_channel   The log channel name.
	 * @param bool     $debug         Whether debug logging is enabled.
	 *
	 * @return array Array with 'customer', 'terminal', 'secretsha256', 'currency', 'testmode' keys.
	 */
	public function get_renewal_payment_credentials( $renewal_order, $gateway, $user_id, $log_channel = 'redsys', $debug = false ) {

		$order_id       = $renewal_order->get_id();
		$currency_codes = WCRed()->get_currencies();

		// Determine the credential source from the advanced setting.
		$credentials_source = get_option( 'redsys_renewal_credentials_source', 'parent_order' );

		if ( $debug ) {
			WCRed()->log( $log_channel, 'Renewal credentials source setting: ' . $credentials_source );
		}

		if ( 'gateway' === $credentials_source ) {
			// Use credentials directly from the gateway configuration.
			$customer     = $gateway->customer;
			$terminal     = $gateway->terminal;
			$secretsha256 = $gateway->get_redsys_sha256( $user_id );
			$currency     = $currency_codes[ get_woocommerce_currency() ];
			$testmode     = $gateway->testmode;

			if ( $debug ) {
				WCRed()->log( $log_channel, 'Using configured gateway credentials directly' );
			}
		} else {
			// Read credentials from the renewal order itself. Subscription plugins copy
			// these meta from the subscription when the renewal order is created.
			$customer     = WCRed()->get_order_meta( $order_id, '_order_fuc_redsys', true );
			$terminal     = WCRed()->get_order_meta( $order_id, '_payment_terminal_redsys', true );
			$secretsha256 = WCRed()->get_order_meta( $order_id, '_redsys_secretsha256', true );
			$currency     = WCRed()->get_order_meta( $order_id, '_corruncy_code_redsys', true );
			$testmode     = WCRed()->get_order_meta( $order_id, '_redsys_test_mode', true );

			if ( $debug ) {
				WCRed()->log( $log_channel, 'Using renewal order credentials from order #' . $order_id );
			}

			// If some credentials are missing from the renewal order, fill from gateway config.
			if ( ! $customer ) {
				$customer = $gateway->customer;
			}
			if ( ! $terminal ) {
				$terminal = $gateway->terminal;
			}
			if ( ! $secretsha256 ) {
				$secretsha256 = $gateway->get_redsys_sha256( $user_id );
			}
			if ( ! $currency ) {
				$currency = $currency_codes[ get_woocommerce_currency() ];
			}
			if ( ! $testmode ) {
				$testmode = $gateway->testmode;
			}
		}

		if ( $debug ) {
			WCRed()->log( $log_channel, 'Renewal credentials resolved:' );
			WCRed()->log( $log_channel, '  customer (FUC): ' . $customer );
			WCRed()->log( $log_channel, '  terminal: ' . $terminal );
			WCRed()->log( $log_channel, '  secretsha256: ' . WCRed()->mask_secret( $secretsha256 ) );
			WCRed()->log( $log_channel, '  currency: ' . $currency );
			WCRed()->log( $log_channel, '  testmode: ' . $testmode );
		}

		return array(
			'customer'     => $customer,
			'terminal'     => $terminal,
			'secretsha256' => $secretsha256,
			'currency'     => $currency,
			'testmode'     => $testmode,
		);
	}
	/**
	 * Ask for refund
	 *
	 * @param  int    $order_id Order ID.
	 * @param  string $transaction_id Transaction ID.
	 * @param  float  $amount Amount.
	 * @param  string $payment_method Payment Method.
	 *
	 * @return bool
	 */
	public function ask_for_refund( $order_id, $transaction_id, $amount, $payment_method ) {

		$payment_gateway = WC_Payment_Gateways::instance()->payment_gateways()[ $payment_method ];

		// post code to REDSYS.
		$order    = WCRed()->get_order( $order_id );

		// Save a transient mapping the Redsys order number -> real WooCommerce order ID
		// so the asynchronous refund notification (IPN) can recover the exact order ID
		// through clean_order_number(). The mapping created at payment time by
		// prepare_order_number() has a 1h TTL and is long gone by refund time, and the
		// substr/ltrim fallback loses high-order digits for large order IDs
		// (the "1 billion bug"). Here we already know the real ID, so we just
		// store it; nothing needs to be calculated.
		if ( ! empty( $transaction_id ) ) {
			WCRed()->set_redsys_transient( 'redys_order_temp_' . $transaction_id, $order_id, DAY_IN_SECONDS );
		}

		$terminal = WCRed()->get_order_meta( $order_id, '_payment_terminal_redsys', true );
		if ( ! $terminal ) {
			$terminal = $payment_gateway->terminal;
		}
		$currency_codes = WCRed()->get_currencies();
		$user_id        = $order->get_customer_id();
		$secretsha256   = $payment_gateway->get_redsys_sha256( $user_id );
		$commerce_fuc   = WCRed()->get_order_meta( $order_id, '_order_fuc_redsys', true );

		if ( ! $commerce_fuc ) {
			$commerce_fuc = $payment_gateway->customer;
		}

		if ( 'yes' === $payment_gateway->debug ) {
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, '/**************************/' );
			WCRed()->log( $payment_method, __( 'Starting asking for Refund', 'woocommerce-redsys' ) );
			WCRed()->log( $payment_method, '/**************************/' );
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, __( 'Terminal : ', 'woocommerce-redsys' ) . $terminal );
		}
		$transaction_type  = '3';
		$secretsha256_meta = WCRed()->get_order_meta( $order_id, '_redsys_secretsha256', true );
		if ( $secretsha256_meta ) {
			$secretsha256 = $secretsha256_meta;
			if ( 'yes' === $payment_gateway->debug ) {
				WCRed()->log( $payment_method, __( 'Using meta for SHA256', 'woocommerce-redsys' ) );
				WCRed()->log( $payment_method, __( 'The SHA256 Meta is: ', 'woocommerce-redsys' ) . WCRed()->mask_secret( $secretsha256 ) );
			}
		} else {
			$secretsha256 = $secretsha256;
			if ( 'yes' === $payment_gateway->debug ) {
				WCRed()->log( $payment_method, __( 'Using settings for SHA256', 'woocommerce-redsys' ) );
				WCRed()->log( $payment_method, __( 'The SHA256 settings is: ', 'woocommerce-redsys' ) . WCRed()->mask_secret( $secretsha256 ) );
			}
		}
		if ( 'yes' === $payment_gateway->not_use_https ) {
			$final_notify_url = $payment_gateway->notify_url_not_https;
		} else {
			$final_notify_url = $payment_gateway->notify_url;
		}
		$redsys_adr        = $payment_gateway->get_redsys_url_gateway_rest();
		$autorization_code = WCRed()->get_order_meta( $order_id, '_authorisation_code_redsys', true );
		$autorization_date = WCRed()->get_order_meta( $order_id, '_payment_date_redsys', true );
		$currencycode      = WCRed()->get_order_meta( $order_id, '_corruncy_code_redsys', true );
		$merchan_name      = WCRed()->get_order_meta( $order_id, '_billing_first_name', true );
		$merchant_lastnme  = WCRed()->get_order_meta( $order_id, '_billing_last_name', true );

		if ( 'yes' === $payment_gateway->debug ) {
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, __( 'All data from meta', 'woocommerce-redsys' ) );
			WCRed()->log( $payment_method, '**********************' );
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, __( 'If something is empty, the data was not saved', 'woocommerce-redsys' ) );
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, __( 'All data from meta', 'woocommerce-redsys' ) );
			WCRed()->log( $payment_method, __( 'Authorization Code : ', 'woocommerce-redsys' ) . $autorization_code );
			WCRed()->log( $payment_method, __( 'Authorization Date : ', 'woocommerce-redsys' ) . $autorization_date );
			WCRed()->log( $payment_method, __( 'Currency Codey : ', 'woocommerce-redsys' ) . $currencycode );
			WCRed()->log( $payment_method, __( 'Terminal : ', 'woocommerce-redsys' ) . $terminal );
			WCRed()->log( $payment_method, __( 'SHA256 : ', 'woocommerce-redsys' ) . WCRed()->mask_secret( $secretsha256_meta ) );
			WCRed()->log( $payment_method, __( 'FUC : ', 'woocommerce-redsys' ) . $commerce_fuc );
		}

		if ( ! empty( $currencycode ) ) {
			$currency = $currencycode;
		} elseif ( ! empty( $currency_codes ) ) {
				$currency = $currency_codes[ get_woocommerce_currency() ];
		}

		$mi_obj = new WooRedsysAPI();
		$mi_obj->set_parameter( 'DS_MERCHANT_AMOUNT', $amount );
		$mi_obj->set_parameter( 'DS_MERCHANT_ORDER', $transaction_id );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTCODE', $commerce_fuc );
		$mi_obj->set_parameter( 'DS_MERCHANT_CURRENCY', $currency );
		$mi_obj->set_parameter( 'DS_MERCHANT_TRANSACTIONTYPE', $transaction_type );
		$mi_obj->set_parameter( 'DS_MERCHANT_TERMINAL', $terminal );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTURL', $final_notify_url );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLOK', add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $payment_gateway->get_return_url( $order ) ) ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_URLKO', $order->get_cancel_order_url() );
		$mi_obj->set_parameter( 'DS_MERCHANT_CONSUMERLANGUAGE', '001' );
		$mi_obj->set_parameter( 'DS_MERCHANT_PRODUCTDESCRIPTION', WCRed()->clean_data( WCRed()->product_description( $order, $payment_method ) ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_TITULAR', WCRed()->clean_data( $merchan_name ) . ' ' . WCRed()->clean_data( $merchant_lastnme ) );
		$mi_obj->set_parameter( 'DS_MERCHANT_MERCHANTNAME', $payment_gateway->commercename );

		if ( 'yes' === $payment_gateway->debug ) {
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, __( 'Data sent to Redsys for refund', 'woocommerce-redsys' ) );
			WCRed()->log( $payment_method, '*********************************' );
			WCRed()->log( $payment_method, ' ' );
			WCRed()->log( $payment_method, __( 'URL to Redsys : ', 'woocommerce-redsys' ) . $redsys_adr );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_AMOUNT : ', 'woocommerce-redsys' ) . $amount );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_ORDER : ', 'woocommerce-redsys' ) . $transaction_id );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_MERCHANTCODE : ', 'woocommerce-redsys' ) . $commerce_fuc );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_CURRENCY : ', 'woocommerce-redsys' ) . $currency );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_TRANSACTIONTYPE : ', 'woocommerce-redsys' ) . $transaction_type );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_TERMINAL : ', 'woocommerce-redsys' ) . $terminal );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_MERCHANTURL : ', 'woocommerce-redsys' ) . $final_notify_url );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_URLOK : ', 'woocommerce-redsys' ) . add_query_arg( 'utm_nooverride', '1', WCRed()->check_url( $payment_gateway->get_return_url( $order ) ) ) );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_URLKO : ', 'woocommerce-redsys' ) . $order->get_cancel_order_url() );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_CONSUMERLANGUAGE : 001', 'woocommerce-redsys' ) );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_PRODUCTDESCRIPTION : ', 'woocommerce-redsys' ) . WCRed()->clean_data( WCRed()->product_description( $order, $payment_method ) ) );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_MERCHANTNAME : ', 'woocommerce-redsys' ) . $payment_gateway->commercename );
			WCRed()->log( $payment_method, __( 'DS_MERCHANT_AUTHORISATIONCODE : ', 'woocommerce-redsys' ) . $autorization_code );
			WCRed()->log( $payment_method, __( 'Ds_Merchant_TransactionDate : ', 'woocommerce-redsys' ) . $autorization_date );
			WCRed()->log( $payment_method, __( 'ask_for_refund Asking por order #: ', 'woocommerce-redsys' ) . $order_id );
			WCRed()->log( $payment_method, ' ' );
		}

		$version   = 'HMAC_SHA256_V1';
		$request   = '';
		$params    = $mi_obj->create_merchant_parameters();
		$signature = $mi_obj->create_merchant_signature( $secretsha256 );

		// Realizar la solicitud POST a Redsys.
		$response = wp_remote_post(
			$redsys_adr,
			array(
				'method'      => 'POST',
				'timeout'     => 45,
				'httpversion' => '1.0',
				'user-agent'  => 'WooCommerce',
				'body'        => array(
					'Ds_SignatureVersion'   => $version,
					'Ds_MerchantParameters' => $params,
					'Ds_Signature'          => $signature,
				),
			)
		);

		// Verificar si hubo un error en la solicitud.
		if ( is_wp_error( $response ) ) {
			if ( 'yes' === $payment_gateway->debug ) {
				WCRed()->log( $payment_method, 'Refund error en wp_remote_post: ' . $response->get_error_message() );
			}
			return false;
		}

		// Obtener el código de estado HTTP.
		$http_code = wp_remote_retrieve_response_code( $response );

		// Obtener el cuerpo de la respuesta.
		$response_body = wp_remote_retrieve_body( $response );

		if ( 'yes' === $payment_gateway->debug ) {
			WCRed()->log( $payment_method, 'Refund HTTP status: ' . $http_code );
			WCRed()->log( $payment_method, 'Refund response body: ' . $response_body );
		}

		// Verificar que la respuesta fue exitosa.
		if ( 200 !== $http_code ) {
			if ( 'yes' === $payment_gateway->debug ) {
				WCRed()->log( $payment_method, 'Refund HTTP error: ' . $http_code );
			}
			return false;
		}

		// Decodificar la respuesta JSON.
		$response_data = json_decode( $response_body, true );
		if ( 'yes' === $payment_gateway->debug ) {
			WCRed()->log( $payment_method, 'Refund response data: ' . print_r( $response_data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			if ( 'yes' === $payment_gateway->debug ) {
				WCRed()->log( $payment_method, 'Refund JSON decode error: ' . json_last_error_msg() );
				WCRed()->log( $payment_method, 'Refund raw response: ' . $response_body );
			}
			return false;
		}

		// Verificar que los campos necesarios existen en la respuesta.
		if (
			! isset( $response_data['Ds_SignatureVersion'], $response_data['Ds_MerchantParameters'], $response_data['Ds_Signature'] )
		) {
			if ( 'yes' === $payment_gateway->debug ) {
				WCRed()->log( $payment_method, 'Refund missing required fields in response.' );
				WCRed()->log( $payment_method, 'Refund full response: ' . print_r( $response_data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}
			return false;
		}

		// Decodificar los parámetros del merchant.
		$decoded_parameters = $mi_obj->decode_merchant_parameters( $response_data['Ds_MerchantParameters'] );
		$parameters         = json_decode( $decoded_parameters, true );

		if ( 'yes' === $payment_gateway->debug ) {
			WCRed()->log( $payment_method, 'Refund decoded parameters: ' . print_r( $decoded_parameters, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if (
			isset( $parameters['Ds_Response'] )
			&& '0900' === $parameters['Ds_Response']
			&& isset( $parameters['Ds_AuthorisationCode'] )
		) {
			$authorisation_code = sanitize_text_field( $parameters['Ds_AuthorisationCode'] );

			if ( $order instanceof WC_Order ) {
				WCRed()->update_order_meta( $order->get_id(), '_authorisation_code_refund_redsys', $authorisation_code );
			}
			WCRed()->log( $payment_method, 'Refund authorisation code: ' . $authorisation_code );
			return true;
		}
		WCRed()->log( $payment_method, 'Refund error: ' . $parameters['Ds_Response'] );
		return false;
	}
	/**
	 * Print overlay image.
	 */
	public function print_overlay_image() {

		$image = REDSYS_PLUGIN_URL_P . 'assets/images/loader-2.gif';
		echo '
		<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd"><html xmlns="http://www.w3.org/1999/xhtml">
			<head>
				<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
				<title>Untitled Document</title>
				<style type="text/css">
					body {
						background: #EEEEEE;
						opacity: 0.6;
					}
					section {
					  width: 100%;
					  /*border: 1px solid #2d2d2d;*/
					  display: flex;
					  justify-content: center;
					  align-items: center;
					}
					#redsysover1 {
						color: #fff;
						padding: 12px;
						display: inline-block;
					}
					h2 {
						color: #fff;
						text-align: center;
						font-size: xx-large;
					}
				</style>
			</head>
			<body>
				<section>
					<div id="redsysover1">
						<img src="' . esc_url( $image ) . '" alt="" width="250" height="250" />
						<h2>Processing payment</h2>
					</div>
				</section>
			</body>
		</html>';
	}
}
