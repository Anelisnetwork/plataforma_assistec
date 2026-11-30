<?php
/**
 * Express Pay Product Buttons (Apple Pay & Google Pay).
 *
 * Displays Apple Pay and Google Pay express checkout buttons on product pages.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 25.0.0
 * @author Jose Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 Jose Conti.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Redsys_Express_Pay_Product_Buttons
 *
 * Handles display of Apple Pay and Google Pay express buttons on product pages.
 */
class Redsys_Express_Pay_Product_Buttons {

	/**
	 * Singleton instance.
	 *
	 * @var Redsys_Express_Pay_Product_Buttons|null
	 */
	private static $instance = null;

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Get singleton instance.
	 *
	 * @return Redsys_Express_Pay_Product_Buttons
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		// Main hook to display buttons on product page.
		add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'display_express_pay_buttons' ), 5 );

		// Enqueue scripts and styles.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_redsys_express_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_redsys_express_add_to_cart', array( $this, 'ajax_add_to_cart' ) );

		add_action( 'wp_ajax_redsys_express_get_shipping_methods', array( $this, 'ajax_get_shipping_methods' ) );
		add_action( 'wp_ajax_nopriv_redsys_express_get_shipping_methods', array( $this, 'ajax_get_shipping_methods' ) );

		add_action( 'wp_ajax_redsys_express_update_shipping', array( $this, 'ajax_update_shipping' ) );
		add_action( 'wp_ajax_nopriv_redsys_express_update_shipping', array( $this, 'ajax_update_shipping' ) );

		add_action( 'wp_ajax_redsys_express_process_applepay', array( $this, 'ajax_process_applepay' ) );
		add_action( 'wp_ajax_nopriv_redsys_express_process_applepay', array( $this, 'ajax_process_applepay' ) );

		add_action( 'wp_ajax_redsys_express_process_googlepay', array( $this, 'ajax_process_googlepay' ) );
		add_action( 'wp_ajax_nopriv_redsys_express_process_googlepay', array( $this, 'ajax_process_googlepay' ) );

		add_action( 'wp_ajax_redsys_express_validate_merchant', array( $this, 'ajax_validate_merchant' ) );
		add_action( 'wp_ajax_nopriv_redsys_express_validate_merchant', array( $this, 'ajax_validate_merchant' ) );
	}

	/**
	 * Bridge Autonomos user type from express custom fields session to autonomos session key.
	 *
	 * The Autonomos Premium plugin reads 'autonomos_user_type' from WC session to apply IRPF.
	 * Express checkout custom fields save 'billing_user_type' under 'redsys_express_custom_fields'.
	 * This method bridges the gap so IRPF is applied correctly in calculate_totals().
	 */
	private function maybe_set_autonomos_user_type() {
		if ( ! isset( WC()->session ) ) {
			return;
		}

		// Check if Autonomos plugin is active.
		if ( ! function_exists( 'autonomos_save_user_type_to_session' ) ) {
			return;
		}

		// Get saved express custom fields from session.
		$express_fields = WC()->session->get( 'redsys_express_custom_fields', array() );
		if ( empty( $express_fields ) || ! is_array( $express_fields ) ) {
			return;
		}

		// Look for billing_user_type in various key formats.
		$user_type = '';
		if ( isset( $express_fields['billing_user_type'] ) ) {
			$user_type = $express_fields['billing_user_type'];
		} elseif ( isset( $express_fields['autonomos/billing_user_type'] ) ) {
			$user_type = $express_fields['autonomos/billing_user_type'];
		}

		if ( ! empty( $user_type ) ) {
			WC()->session->set( 'autonomos_user_type', sanitize_text_field( $user_type ) );
			// Also set in $_POST so autonomos_custom_surcharge() can detect it during calculate_totals().
			$_POST['billing_user_type'] = sanitize_text_field( $user_type );
			WCRed()->log( 'redsys-express', 'Set autonomos_user_type from express custom fields: ' . $user_type );
		}
	}

	/**
	 * Apply custom fields received in the current AJAX request directly to the
	 * WC session, BEFORE the autonomos bridge runs.
	 *
	 * The Express modal save AJAX (`redsys_save_express_custom_fields`) is fired
	 * fire-and-forget by the modal so the user click gesture survives long enough
	 * for `new ApplePaySession()`. That means the modal save can race with
	 * Apple Pay's first server callback (this `redsys_express_add_to_cart`
	 * AJAX). To break the race, the JS sends the same `custom_fields` map as
	 * part of every Apple Pay / Google Pay AJAX call, and we update the session
	 * here so `maybe_set_autonomos_user_type()` always finds the right value
	 * when it runs immediately after.
	 */
	private function maybe_apply_inline_custom_fields() {
		if ( ! isset( $_POST['custom_fields'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified by the caller; each element is sanitized in the loop below.
		$raw = wp_unslash( $_POST['custom_fields'] );
		if ( ! is_array( $raw ) ) {
			return;
		}
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		$sanitized = array();
		foreach ( $raw as $key => $value ) {
			$sanitized[ sanitize_text_field( $key ) ] = is_string( $value ) ? sanitize_text_field( $value ) : sanitize_text_field( (string) $value );
		}

		// Merge with anything already in session so we don't drop fields that
		// arrived earlier through the dedicated save endpoint.
		$existing = WC()->session->get( 'redsys_express_custom_fields', array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}
		$merged = array_merge( $existing, $sanitized );

		WC()->session->set( 'redsys_express_custom_fields', $merged );
		WCRed()->log( 'redsys-express', 'Inline custom_fields applied to session: ' . print_r( $sanitized, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
	}

	/**
	 * Normalize a state value coming from Apple Pay / Google Pay payment sheets
	 * to the WooCommerce state code expected by shipping zones and tax rules.
	 *
	 * Apple Pay sends `administrativeArea` as the full localized state name
	 * (e.g. "Barcelona") while WooCommerce stores and matches state codes
	 * (e.g. "B"). Without this conversion, shipping zones restricted by state
	 * fail to match and the customer falls into the wrong (usually more
	 * expensive) zone.
	 *
	 * @param string $country Two-letter country code (uppercase).
	 * @param string $state   Raw state value as received from the payment sheet.
	 * @return string State code if found, otherwise the original value.
	 */
	private function normalize_state_code( $country, $state ) {
		if ( '' === $state || '' === $country || ! function_exists( 'WC' ) || ! WC()->countries ) {
			return $state;
		}

		$states = WC()->countries->get_states( $country );
		if ( ! is_array( $states ) || empty( $states ) ) {
			return $state;
		}

		// Already a valid code.
		if ( isset( $states[ $state ] ) ) {
			return $state;
		}

		$code = array_search( $state, $states, true );
		if ( false !== $code ) {
			return (string) $code;
		}

		// Try a case-insensitive match as a last resort (Apple Pay localization).
		$state_lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $state ) : strtolower( $state );
		foreach ( $states as $code => $name ) {
			$name_lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name ) : strtolower( $name );
			if ( $name_lower === $state_lower ) {
				return (string) $code;
			}
		}

		return $state;
	}

	/**
	 * Get cart total adjusted for IRPF when Autonomos surcharge is skipped.
	 *
	 * Autonomos' autonomos_custom_surcharge() skips when the checkout page uses
	 * WooCommerce Blocks (is_checkout_block_page returns true), even during
	 * admin-ajax.php requests from product pages. This method detects that
	 * situation and calculates the IRPF deduction ourselves.
	 *
	 * @return float Adjusted total.
	 */
	private function get_irpf_adjusted_total() {
		$total = (float) WC()->cart->get_total( 'edit' );

		if ( ! WC()->session ) {
			return $total;
		}

		$user_type = WC()->session->get( 'autonomos_user_type', '' );
		if ( 'business' !== $user_type && 'self_employed' !== $user_type ) {
			return $total;
		}

		// If IRPF fee already exists in cart, Autonomos handled it.
		foreach ( WC()->cart->get_fees() as $fee ) {
			if ( stripos( $fee->name, 'IRPF' ) !== false ) {
				return $total;
			}
		}

		// Only apply fallback if checkout uses Blocks (surcharge is skipped for Blocks).
		if ( ! function_exists( 'has_block' ) || ! function_exists( 'wc_get_page_id' ) ) {
			return $total;
		}
		$checkout_page_id = wc_get_page_id( 'checkout' );
		if ( $checkout_page_id <= 0 ) {
			return $total;
		}
		$checkout_page = get_post( $checkout_page_id );
		if ( ! $checkout_page || ! has_block( 'woocommerce/checkout', $checkout_page ) ) {
			return $total;
		}

		// Calculate IRPF deduction.
		$irpf_pct = (float) get_option( 'autonomos_per_retention', 0 );
		if ( $irpf_pct <= 0 ) {
			return $total;
		}

		if ( class_exists( 'Autonomos_IRPF_Calculator' ) ) {
			$irpf_amount = Autonomos_IRPF_Calculator::calculate_from_cart( WC()->cart, $irpf_pct );
		} else {
			$irpf_amount = round( (float) WC()->cart->get_subtotal() * $irpf_pct / 100, 2 );
		}

		if ( $irpf_amount > 0 ) {
			$total = round( $total - $irpf_amount, 2 );
			WCRed()->log( 'redsys-express', 'get_irpf_adjusted_total: Applied IRPF -' . $irpf_amount . ', adjusted total: ' . $total );
		}

		return $total;
	}

	/**
	 * Check if the product is variable or variable subscription.
	 *
	 * @param WC_Product $product Product object.
	 * @return bool True if variable, false otherwise.
	 */
	private function is_variable_product( $product ) {
		if ( ! $product ) {
			return false;
		}

		$type = $product->get_type();

		return in_array(
			$type,
			array(
				'variable',
				'variable-subscription',
			),
			true
		);
	}

	/**
	 * Check if Apple Pay button should be shown.
	 *
	 * @return bool
	 */
	private function should_show_applepay() {
		return WCRed()->is_gateway_enabled( 'applepayredsys' ) && 'yes' === WCRed()->get_redsys_option( 'expressonproduct', 'applepayredsys' );
	}

	/**
	 * Check if Google Pay button should be shown.
	 *
	 * @return bool
	 */
	private function should_show_googlepay() {
		return WCRed()->is_gateway_enabled( 'googlepayredsys' ) && 'yes' === WCRed()->get_redsys_option( 'expressonproduct', 'googlepayredsys' );
	}

	/**
	 * Check if terms and conditions acceptance is required.
	 *
	 * @return bool
	 */
	private function require_terms_acceptance() {
		// Use WooCommerce's built-in function to check if terms checkbox should be shown.
		if ( function_exists( 'wc_terms_and_conditions_checkbox_enabled' ) ) {
			return wc_terms_and_conditions_checkbox_enabled();
		}

		// Fallback: Check WooCommerce terms page setting.
		$terms_page_id = wc_terms_and_conditions_page_id();
		if ( ! $terms_page_id || $terms_page_id <= 0 ) {
			return false;
		}

		// Check if terms checkbox text is not empty.
		$checkbox_text = get_option( 'woocommerce_checkout_terms_and_conditions_checkbox_text', '' );
		return ! empty( $checkbox_text );
	}

	/**
	 * Check if custom fields modal is enabled for Express payments.
	 *
	 * @return bool
	 */
	private function custom_fields_enabled() {
		// Check if enabled for Apple Pay or Google Pay.
		$applepay_enabled  = 'yes' === WCRed()->get_redsys_option( 'express_custom_fields', 'applepayredsys' );
		$googlepay_enabled = 'yes' === WCRed()->get_redsys_option( 'express_custom_fields', 'googlepayredsys' );

		return $applepay_enabled || $googlepay_enabled;
	}

	/**
	 * Are there actual custom fields to show on this product page?
	 *
	 * Even when the feature is enabled, the underlying field set may be empty on
	 * the product page (e.g., Blocks-registered additional fields are only
	 * available once the checkout block has run). Returning false here lets the
	 * JS skip every async lookup so ApplePaySession.begin() can be invoked
	 * synchronously inside the click handler on iOS Safari.
	 *
	 * @return bool
	 */
	private function has_custom_fields_to_show() {
		if ( ! $this->custom_fields_enabled() ) {
			return false;
		}

		if ( ! function_exists( 'redsys_express_custom_fields' ) ) {
			return false;
		}

		$service = redsys_express_custom_fields();
		if ( ! $service ) {
			return false;
		}

		// `should_show_modal()` consults the merged Blocks-API + classic field set
		// with `is_checkout()` forced true, so it returns true when either source
		// registers any required field. Same source of truth the AJAX handler
		// uses, which keeps `custom_fields_enabled` (sent to JS) consistent with
		// what the modal actually renders at click time.
		if ( method_exists( $service, 'should_show_modal' ) ) {
			if ( $service->should_show_modal( 'applepayredsys' ) ) {
				return true;
			}
			if ( $service->should_show_modal( 'googlepayredsys' ) ) {
				return true;
			}
			return false;
		}

		// Defensive fallback for older builds of the service class.
		$classic = method_exists( $service, 'get_custom_fields' ) ? $service->get_custom_fields( 'classic' ) : array();
		if ( ! empty( $classic ) ) {
			return true;
		}

		$blocks = method_exists( $service, 'get_custom_fields' ) ? $service->get_custom_fields( 'blocks' ) : array();
		return ! empty( $blocks );
	}

	/**
	 * Display express pay buttons on product page.
	 */
	public function display_express_pay_buttons() {
		global $product;

		if ( ! is_product() ) {
			return;
		}

		// Ensure we have a valid WC_Product object.
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			$product = wc_get_product( get_the_ID() );
		}

		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}

		$product_id = $product->get_id();

		$show_applepay  = $this->should_show_applepay();
		$show_googlepay = $this->should_show_googlepay();

		if ( ! $show_applepay && ! $show_googlepay ) {
			return;
		}

		$is_variable     = $this->is_variable_product( $product );
		$is_subscription = 'R' === WCRed()->check_product_for_subscription( $product_id );
		$needs_shipping  = $product->needs_shipping();

		// Data for JS.
		$button_data = array(
			'is_variable'     => $is_variable,
			'is_subscription' => $is_subscription,
			'needs_shipping'  => $needs_shipping,
			'product_id'      => $product_id,
		);

		$button_count = ( $show_applepay ? 1 : 0 ) + ( $show_googlepay ? 1 : 0 );
		?>
		<div id="redsys-express-pay-container"
			class="redsys-express-pay-buttons"
			data-config='<?php echo esc_attr( wp_json_encode( $button_data ) ); ?>'>

			<?php if ( $is_variable ) : ?>
			<div class="redsys-express-variation-notice" id="redsys-variation-notice">
				<?php esc_html_e( 'Select product options to enable express checkout', 'woocommerce-redsys' ); ?>
			</div>
			<?php endif; ?>

			<div class="redsys-express-buttons-wrapper <?php echo $button_count > 1 ? 'multiple-buttons' : 'single-button'; ?>"
				<?php echo $is_variable ? 'style="display:none;"' : ''; ?>>

				<?php if ( $show_applepay ) : ?>
				<div id="redsys-applepay-express-button"
					class="redsys-express-button redsys-applepay-button <?php echo $is_variable ? 'disabled' : ''; ?>">
					<!-- Apple Pay button rendered via JS -->
				</div>
				<?php endif; ?>

				<?php if ( $show_googlepay ) : ?>
				<div id="redsys-googlepay-express-button"
					class="redsys-express-button redsys-googlepay-button <?php echo $is_variable ? 'disabled' : ''; ?>">
					<!-- Google Pay button rendered via JS -->
				</div>
				<?php endif; ?>

			</div>

			<!-- Hidden fields for tokens and data -->
			<input type="hidden" id="redsys-express-variation-id" value="">
			<input type="hidden" id="redsys-express-product-qty" value="1">
		</div>
		<?php
	}

	/**
	 * Enqueue scripts and styles.
	 */
	public function enqueue_scripts() {
		if ( ! is_product() ) {
			return;
		}

		global $product;

		// Ensure we have a valid WC_Product object.
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			$product = wc_get_product( get_the_ID() );
		}

		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}

		$show_applepay  = $this->should_show_applepay();
		$show_googlepay = $this->should_show_googlepay();

		if ( ! $show_applepay && ! $show_googlepay ) {
			return;
		}

		// CSS.
		wp_enqueue_style(
			'redsys-express-pay-product',
			REDSYS_PLUGIN_URL_P . 'assets/css/express-pay-product.css',
			array(),
			REDSYS_VERSION
		);

		$dependencies = array( 'jquery' );

		// Apple Pay SDK.
		if ( $show_applepay ) {
			wp_enqueue_script(
				'redsys-external-applepay-sdk',
				'https://applepay.cdn-apple.com/jsapi/1.latest/apple-pay-sdk.js',
				array(),
				REDSYS_VERSION,
				true
			);
			$dependencies[] = 'redsys-external-applepay-sdk';
		}

		// Google Pay SDK.
		if ( $show_googlepay ) {
			wp_enqueue_script(
				'redsys-google-pay-sdk',
				'https://pay.google.com/gp/p/js/pay.js',
				array(),
				REDSYS_VERSION,
				true
			);
			$dependencies[] = 'redsys-google-pay-sdk';
		}

		// Custom fields modal script and styles (if enabled).
		if ( $this->custom_fields_enabled() ) {
			wp_enqueue_style(
				'redsys-express-custom-fields-modal',
				REDSYS_PLUGIN_URL_P . 'assets/css/express-custom-fields-modal.css',
				array(),
				REDSYS_VERSION
			);

			wp_enqueue_script(
				'redsys-express-custom-fields-modal',
				REDSYS_PLUGIN_URL_P . 'assets/js/express-custom-fields-modal.min.js',
				array( 'jquery' ),
				REDSYS_VERSION,
				true
			);

			// Localize custom fields modal script.
			wp_localize_script(
				'redsys-express-custom-fields-modal',
				'redsys_express_custom_fields',
				array(
					'ajax_url'  => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( 'redsys_express_custom_fields_nonce' ),
					'is_blocks' => false,
					'order_id'  => 0,
					'i18n'      => array(
						'title'         => __( 'Additional Information', 'woocommerce-redsys' ),
						'subtitle'      => __( 'Please fill in the required information to continue.', 'woocommerce-redsys' ),
						'cancel'        => __( 'Cancel', 'woocommerce-redsys' ),
						'continue'      => __( 'Continue', 'woocommerce-redsys' ),
						'required'      => __( 'This field is required.', 'woocommerce-redsys' ),
						'loading'       => __( 'Processing...', 'woocommerce-redsys' ),
						'error_saving'  => __( 'An error occurred. Please try again.', 'woocommerce-redsys' ),
						'select_option' => __( '-- Select --', 'woocommerce-redsys' ),
					),
				)
			);

			$dependencies[] = 'redsys-express-custom-fields-modal';
		}

		// Main script.
		wp_enqueue_script(
			'redsys-express-pay-product',
			REDSYS_PLUGIN_URL_P . 'assets/js/express-pay-product.min.js',
			$dependencies,
			REDSYS_VERSION,
			true
		);

		// Localize script.
		wp_localize_script(
			'redsys-express-pay-product',
			'redsys_express_pay',
			$this->get_script_params( $product )
		);
	}

	/**
	 * Get parameters for JS script.
	 *
	 * @param WC_Product $product Product object.
	 * @return array Script parameters.
	 */
	private function get_script_params( $product ) {
		$store_country = 'ES';
		if ( function_exists( 'wc_get_base_location' ) ) {
			$base_location = wc_get_base_location();
			if ( isset( $base_location['country'] ) ) {
				$store_country = $base_location['country'];
			}
		}

		$product_price = $product ? $product->get_price() : 0;

		// Get commerce name.
		$commerce_name_applepay  = WCRed()->get_redsys_option( 'commercename', 'applepayredsys' );
		$commerce_name_googlepay = WCRed()->get_redsys_option( 'commercename', 'googlepayredsys' );

		if ( empty( $commerce_name_applepay ) ) {
			$commerce_name_applepay = get_bloginfo( 'name' );
		}
		if ( empty( $commerce_name_googlepay ) ) {
			$commerce_name_googlepay = get_bloginfo( 'name' );
		}

		// Determine environment.
		$applepay_testmode  = 'yes' === WCRed()->get_redsys_option( 'testmode', 'applepayredsys' );
		$googlepay_testmode = 'yes' === WCRed()->get_redsys_option( 'testmode', 'googlepayredsys' );

		// Check if product is a subscription.
		$is_subscription = $product ? $this->is_subscription_product( $product->get_id() ) : false;
		$button_type     = $is_subscription ? 'subscribe' : 'buy';
		$locale          = str_replace( '_', '-', get_locale() );

		// Check if product needs shipping (virtual products don't need shipping).
		$needs_shipping = false;
		if ( $product ) {
			// Virtual or downloadable-only products don't need shipping.
			if ( $product->is_virtual() || ( $product->is_downloadable() && ! $product->needs_shipping() ) ) {
				$needs_shipping = false;
			} else {
				// For all other products (including physical subscriptions), check WooCommerce's needs_shipping.
				$needs_shipping = $product->needs_shipping();
			}
		}

		return array(
			'ajax_url'        => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( 'redsys_express_pay_nonce' ),
			'product_id'      => $product ? $product->get_id() : 0,
			'product_price'   => number_format( (float) $product_price, 2, '.', '' ),
			'currency'        => get_woocommerce_currency(),
			'country_code'    => $store_country,
			'show_applepay'   => $this->should_show_applepay(),
			'show_googlepay'  => $this->should_show_googlepay(),
			'is_variable'     => $product ? $this->is_variable_product( $product ) : false,
			'needs_shipping'  => $needs_shipping,
			'is_subscription' => $is_subscription,
			'button_type'     => $button_type,
			'locale'          => $locale,

			// Apple Pay config.
			'applepay'        => array(
				'merchant_id'   => WCRed()->get_redsys_option( 'g_merchant_id', 'applepayredsys' ),
				'merchant_name' => WCRed()->clean_data( $commerce_name_applepay ),
				'testmode'      => $applepay_testmode,
			),

			// Google Pay config.
			'googlepay'       => array(
				'merchant_id'         => WCRed()->get_redsys_option( 'g_merchant_id', 'googlepayredsys' ),
				'merchant_name'       => WCRed()->clean_data( $commerce_name_googlepay ),
				'gateway_merchant_id' => WCRed()->get_redsys_option( 'customer', 'googlepayredsys' ),
				'environment'         => $googlepay_testmode ? 'TEST' : 'PRODUCTION',
			),

			// i18n.
			'i18n'            => array(
				'select_variation'   => __( 'Please select product options', 'woocommerce-redsys' ),
				'processing'         => __( 'Processing...', 'woocommerce-redsys' ),
				'error_add_to_cart'  => __( 'Error adding product to cart', 'woocommerce-redsys' ),
				'error_payment'      => __( 'Payment error. Please try again.', 'woocommerce-redsys' ),
				'error_shipping'     => __( 'Shipping is not available for your address', 'woocommerce-redsys' ),
				'accept_terms'       => __( 'You must accept the terms and conditions to continue.', 'woocommerce-redsys' ),
				'terms_title'        => __( 'Complete your purchase', 'woocommerce-redsys' ),
				'terms_label'        => __( 'I have read and agree to the website terms and conditions', 'woocommerce-redsys' ),
				'cancel'             => __( 'Cancel', 'woocommerce-redsys' ),
				'continue_payment'   => __( 'Continue', 'woocommerce-redsys' ),
				'message_before_pay'     => __( 'You must accept the terms and conditions before proceeding with payment.', 'woocommerce-redsys' ),
				'view_terms'             => __( 'View Terms and Conditions', 'woocommerce-redsys' ),
				'virtual_delivery'       => __( 'Virtual Delivery', 'woocommerce-redsys' ),
				'virtual_delivery_desc'  => __( 'Delivered electronically', 'woocommerce-redsys' ),
			),

			// Terms and conditions.
			'require_terms'         => $this->require_terms_acceptance(),
			'terms_url'             => wc_get_page_permalink( 'terms' ),

			// Custom fields modal configuration.
			// Only flag as enabled when there are ACTUAL fields to collect.
			// This avoids the modal AJAX (which would break the iOS Safari user
			// gesture) when the feature is on but the field set is empty on this page.
			'custom_fields_enabled' => $this->has_custom_fields_to_show(),
			'custom_fields_url'     => admin_url( 'admin-ajax.php' ),
			'custom_fields_nonce'   => wp_create_nonce( 'redsys_express_custom_fields_nonce' ),
		);
	}

	/**
	 * AJAX: Add product to temporary cart.
	 */
	public function ajax_add_to_cart() {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'redsys_express_pay_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		}

		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$quantity     = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;
		$attributes   = isset( $_POST['attributes'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['attributes'] ) ) : array();

		WCRed()->log( 'redsys-express', 'AJAX add_to_cart: product_id=' . $product_id . ', variation_id=' . $variation_id . ', qty=' . $quantity );

		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => 'Invalid product' ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => 'Product not found' ) );
		}

		// Empty temporary cart.
		WC()->cart->empty_cart();

		// Add product.
		if ( $variation_id ) {
			$cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $attributes );
		} else {
			$cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity );
		}

		if ( ! $cart_item_key ) {
			WCRed()->log( 'redsys-express', 'Error adding to cart: product_id=' . $product_id );
			wp_send_json_error( array( 'message' => 'Could not add to cart' ) );
		}

		// Set customer address for tax calculation (important for virtual products).
		$country  = isset( $_POST['country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country'] ) ) ) : '';
		$state    = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
		$postcode = isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '';
		$city     = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
		$state    = $this->normalize_state_code( $country, $state );

		if ( ! empty( $country ) ) {
			WC()->customer->set_billing_country( $country );
			WC()->customer->set_billing_state( $state );
			WC()->customer->set_billing_postcode( $postcode );
			WC()->customer->set_billing_city( $city );
			WC()->customer->set_shipping_country( $country );
			WC()->customer->set_shipping_state( $state );
			WC()->customer->set_shipping_postcode( $postcode );
			WC()->customer->set_shipping_city( $city );
		}

		// Apply any custom_fields the JS sent inline with this request, then bridge
		// Autonomos user type so IRPF gets the right value during calculate_totals().
		$this->maybe_apply_inline_custom_fields();
		$this->maybe_set_autonomos_user_type();

		// Calculate totals (IRPF fee will be applied if Autonomos user type is set).
		WC()->cart->calculate_totals();

		$total    = $this->get_irpf_adjusted_total();
		$subtotal = WC()->cart->get_subtotal();

		// Explicitly set session data to ensure cart persists across AJAX calls.
		WC()->session->set( 'cart', WC()->cart->get_cart_for_session() );
		WC()->session->save_data();

		WCRed()->log( 'redsys-express', 'Cart updated: total=' . $total . ', subtotal=' . $subtotal . ', cart_hash=' . WC()->cart->get_cart_hash() );

		wp_send_json_success(
			array(
				'total'          => number_format( (float) $total, 2, '.', '' ),
				'subtotal'       => number_format( (float) $subtotal, 2, '.', '' ),
				'cart_item_key'  => $cart_item_key,
				'needs_shipping' => WC()->cart->needs_shipping(),
				'cart_hash'      => WC()->cart->get_cart_hash(),
			)
		);
	}

	/**
	 * AJAX: Get available shipping methods.
	 */
	public function ajax_get_shipping_methods() {
		WCRed()->log( 'redsys-express', '=== ajax_get_shipping_methods START ===' );

		// Make sure WooCommerce is fully initialized.
		if ( ! WC()->cart ) {
			WCRed()->log( 'redsys-express', 'ERROR: WC()->cart is null, initializing...' );
			wc_load_cart();
		}

		// Get cart from session if it exists.
		$session_cart = WC()->session ? WC()->session->get( 'cart', null ) : null;
		WCRed()->log( 'redsys-express', 'Session cart data: ' . ( $session_cart ? 'exists with ' . count( $session_cart ) . ' items' : 'null' ) );

		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'redsys_express_pay_nonce' ) ) {
			WCRed()->log( 'redsys-express', 'ERROR: Invalid nonce' );
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		}

		WCRed()->log( 'redsys-express', 'Nonce verified successfully' );

		$country  = isset( $_POST['country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['country'] ) ) ) : '';
		$state    = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '';
		$postcode = isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '';
		$city     = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
		$state    = $this->normalize_state_code( $country, $state );

		WCRed()->log( 'redsys-express', 'Getting shipping methods for: ' . $country . ', ' . $state . ', ' . $postcode );

		if ( empty( $country ) ) {
			wp_send_json_error( array( 'message' => 'Country is required' ) );
		}

		WCRed()->log( 'redsys-express', 'Step 1: Country validated, updating customer address...' );

		// Check if cart exists and has items.
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			WCRed()->log( 'redsys-express', 'ERROR: Cart is empty or not initialized' );
			wp_send_json_error( array( 'message' => 'Cart is empty' ) );
		}

		WCRed()->log( 'redsys-express', 'Cart is valid with ' . WC()->cart->get_cart_contents_count() . ' items' );

		// Check if customer exists.
		if ( ! WC()->customer ) {
			WCRed()->log( 'redsys-express', 'ERROR: WC()->customer is null' );
			wp_send_json_error( array( 'message' => 'Customer not initialized' ) );
		}

		WCRed()->log( 'redsys-express', 'Customer object is valid' );

		// Update customer shipping address.
		WC()->customer->set_shipping_country( $country );
		WC()->customer->set_shipping_state( $state );
		WC()->customer->set_shipping_postcode( $postcode );
		WC()->customer->set_shipping_city( $city );

		WCRed()->log( 'redsys-express', 'Step 2: Customer address updated, calculating shipping...' );

		// Apply any custom_fields the JS sent inline with this request, then bridge
		// Autonomos user type so IRPF gets the right value during calculate_totals().
		$this->maybe_apply_inline_custom_fields();
		$this->maybe_set_autonomos_user_type();

		// Calculate shipping.
		WC()->cart->calculate_shipping();
		WC()->cart->calculate_totals();

		WCRed()->log( 'redsys-express', 'Step 3: Shipping calculated, getting packages...' );

		$packages = WC()->shipping()->get_packages();

		WCRed()->log( 'redsys-express', 'Step 4: Got ' . count( $packages ) . ' packages' );

		$shipping_methods = array();

		foreach ( $packages as $package_key => $package ) {
			WCRed()->log( 'redsys-express', 'Package ' . $package_key . ' has ' . ( isset( $package['rates'] ) ? count( $package['rates'] ) : 0 ) . ' rates' );

			if ( ! empty( $package['rates'] ) ) {
				foreach ( $package['rates'] as $rate_id => $rate ) {
					WCRed()->log( 'redsys-express', 'Found rate: ' . $rate_id . ' - ' . $rate->get_label() . ' - ' . $rate->get_cost() );
					$shipping_methods[] = array(
						'id'     => $rate_id,
						'label'  => $rate->get_label(),
						'amount' => number_format( (float) $rate->get_cost(), 2, '.', '' ),
					);
				}
			}
		}

		WCRed()->log( 'redsys-express', 'Total shipping methods found: ' . count( $shipping_methods ) );

		// If no shipping methods available, check if cart actually needs shipping.
		if ( empty( $shipping_methods ) ) {
			// Check if cart contains only virtual products that don't need shipping.
			$cart_needs_shipping = WC()->cart->needs_shipping();

			WCRed()->log( 'redsys-express', 'No shipping rates found. Cart needs shipping: ' . ( $cart_needs_shipping ? 'yes' : 'no' ) );
			WCRed()->log( 'redsys-express', 'Packages count: ' . count( $packages ) );

			if ( ! $cart_needs_shipping ) {
				// Return a virtual shipping method for products that don't need shipping.
				$shipping_methods[] = array(
					'id'     => 'virtual_shipping',
					'label'  => __( 'No shipping required', 'woocommerce-redsys' ),
					'amount' => '0.00',
				);
				WCRed()->log( 'redsys-express', 'Cart does not need shipping (virtual products), returning virtual shipping method' );
			} else {
				WCRed()->log( 'redsys-express', 'No shipping methods available for this address. Please configure shipping zones in WooCommerce.' );
				wp_send_json_error( array( 'message' => __( 'No shipping methods available for your address', 'woocommerce-redsys' ) ) );
			}
		}

		$total = $this->get_irpf_adjusted_total();

		WCRed()->log( 'redsys-express', 'Step 5: Sending response with ' . count( $shipping_methods ) . ' methods and total: ' . $total );

		wp_send_json_success(
			array(
				'shipping_methods' => $shipping_methods,
				'total'            => number_format( (float) $total, 2, '.', '' ),
			)
		);
	}

	/**
	 * AJAX: Update selected shipping method.
	 */
	public function ajax_update_shipping() {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'redsys_express_pay_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		}

		$shipping_method = isset( $_POST['shipping_method'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method'] ) ) : '';

		if ( empty( $shipping_method ) ) {
			wp_send_json_error( array( 'message' => 'Shipping method required' ) );
		}

		WCRed()->log( 'redsys-express', 'Updating shipping method to: ' . $shipping_method );

		// Apply any custom_fields the JS sent inline with this request, then bridge
		// Autonomos user type so IRPF gets the right value during calculate_totals().
		$this->maybe_apply_inline_custom_fields();
		$this->maybe_set_autonomos_user_type();

		// Handle virtual shipping for products that don't need shipping.
		if ( 'virtual_shipping' === $shipping_method || 'virtual-delivery' === $shipping_method ) {
			// No shipping needed, just calculate totals.
			WC()->cart->calculate_totals();
			$total = $this->get_irpf_adjusted_total();
			wp_send_json_success(
				array(
					'total' => number_format( (float) $total, 2, '.', '' ),
				)
			);
			return;
		}

		// Set selected shipping method.
		WC()->session->set( 'chosen_shipping_methods', array( $shipping_method ) );

		// Recalculate totals.
		WC()->cart->calculate_totals();

		$total = $this->get_irpf_adjusted_total();

		wp_send_json_success(
			array(
				'total' => number_format( (float) $total, 2, '.', '' ),
			)
		);
	}

	/**
	 * AJAX: Validate Apple Pay merchant.
	 */
	public function ajax_validate_merchant() {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'redsys_express_pay_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		}

		$validation_url = isset( $_POST['validationURL'] ) ? esc_url_raw( wp_unslash( $_POST['validationURL'] ) ) : '';

		if ( empty( $validation_url ) ) {
			wp_send_json_error( array( 'message' => 'Validation URL required' ) );
		}

		// Validate that the URL is from Apple's domain to prevent SSRF attacks.
		$parsed_url = wp_parse_url( $validation_url );
		$host       = isset( $parsed_url['host'] ) ? $parsed_url['host'] : '';

		// Only allow Apple's official domains for merchant validation.
		$allowed_domains = array(
			'apple-pay-gateway.apple.com',
			'apple-pay-gateway-nc-pod1.apple.com',
			'apple-pay-gateway-nc-pod2.apple.com',
			'apple-pay-gateway-nc-pod3.apple.com',
			'apple-pay-gateway-nc-pod4.apple.com',
			'apple-pay-gateway-nc-pod5.apple.com',
			'apple-pay-gateway-pr-pod1.apple.com',
			'apple-pay-gateway-pr-pod2.apple.com',
			'apple-pay-gateway-pr-pod3.apple.com',
			'apple-pay-gateway-pr-pod4.apple.com',
			'apple-pay-gateway-pr-pod5.apple.com',
			'apple-pay-gateway-cert.apple.com',
			'cn-apple-pay-gateway.apple.com',
			'cn-apple-pay-gateway-sh-pod1.apple.com',
			'cn-apple-pay-gateway-sh-pod2.apple.com',
			'cn-apple-pay-gateway-sh-pod3.apple.com',
			'cn-apple-pay-gateway-tj-pod1.apple.com',
			'cn-apple-pay-gateway-tj-pod2.apple.com',
			'cn-apple-pay-gateway-tj-pod3.apple.com',
			'cn-apple-pay-gateway-cert.apple.com',
		);

		if ( ! in_array( $host, $allowed_domains, true ) ) {
			WCRed()->log( 'redsys-express', 'Apple Pay validation rejected - invalid domain: ' . $host );
			wp_send_json_error( array( 'message' => 'Invalid Apple Pay validation URL' ) );
		}

		WCRed()->log( 'redsys-express', 'Validating Apple Pay merchant: ' . $validation_url );

		// Get merchant certificate paths from gateway settings.
		$certificate_path = WCRed()->get_redsys_option( 'merchant_id_pem', 'applepayredsys' );
		$key_path         = WCRed()->get_redsys_option( 'merchant_id_key', 'applepayredsys' );
		$merchant_id      = WCRed()->get_redsys_option( 'g_merchant_id', 'applepayredsys' );
		$commerce_name    = WCRed()->get_redsys_option( 'commercename', 'applepayredsys' );

		if ( empty( $commerce_name ) ) {
			$commerce_name = get_bloginfo( 'name' );
		}

		$domain_name = wp_parse_url( home_url(), PHP_URL_HOST );

		$data = array(
			'merchantIdentifier' => $merchant_id,
			'displayName'        => $commerce_name,
			'initiative'         => 'web',
			'initiativeContext'  => $domain_name,
		);

		WCRed()->log( 'redsys-express', 'Apple Pay validation data: ' . print_r( $data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		WCRed()->log( 'redsys-express', 'Certificate path: ' . $certificate_path );
		WCRed()->log( 'redsys-express', 'Key path: ' . $key_path );

		// Set up custom cURL options for SSL certificate authentication.
		// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$custom_curl_options = function ( $handle, $_r, $_url ) use ( $certificate_path, $key_path ) {
			// Set SSL certificate and key for Apple Pay authentication.
			if ( ! empty( $certificate_path ) && file_exists( $certificate_path ) ) {
				curl_setopt( $handle, CURLOPT_SSLCERT, $certificate_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
			}
			if ( ! empty( $key_path ) && file_exists( $key_path ) ) {
				curl_setopt( $handle, CURLOPT_SSLKEY, $key_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
			}
			return $handle;
		};

		add_filter( 'http_api_curl', $custom_curl_options, 10, 3 );

		// Safe to call wp_remote_post - URL has been validated against Apple's allowed domains whitelist above.
		$response = wp_remote_post(
			// nosemgrep scanner.php.wp.security.ssrf.
			$validation_url, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			array(
				'method'  => 'POST',
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $data ),
				'timeout' => 30,
			)
		);

		remove_filter( 'http_api_curl', $custom_curl_options, 10, 3 );

		WCRed()->log( 'redsys-express', 'Response Code: ' . wp_remote_retrieve_response_code( $response ) );

		if ( is_wp_error( $response ) ) {
			WCRed()->log( 'redsys-express', 'Apple Pay validation error: ' . $response->get_error_message() );
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		$body = wp_remote_retrieve_body( $response );
		WCRed()->log( 'redsys-express', 'Response body: ' . $body );
		$result = json_decode( $body, true );

		if ( $result ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( array( 'message' => 'Invalid response from Apple' ) );
		}
	}

	/**
	 * Check if cart contains a subscription product.
	 *
	 * @return bool True if cart has subscription, false otherwise.
	 */
	private function cart_has_subscription() {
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
	 * Check if a product is a subscription.
	 *
	 * @param int $product_id Product ID.
	 * @return bool True if product is subscription, false otherwise.
	 */
	private function is_subscription_product( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return false;
		}

		// WooCommerce Subscriptions.
		if ( class_exists( 'WC_Subscriptions_Product' ) && WC_Subscriptions_Product::is_subscription( $product ) ) {
			return true;
		}

		// YITH Subscriptions.
		if ( function_exists( 'YITH_WC_Subscription' ) && 'yes' === $product->get_meta( '_ywsbs_subscription' ) ) {
			return true;
		}

		// SUMO Subscriptions.
		if ( function_exists( 'sumo_is_subscription_product' ) && sumo_is_subscription_product( $product_id ) ) {
			return true;
		}

		// Subscriptions for WooCommerce (WP Swings).
		if ( function_exists( 'wps_sfw_check_product_is_subscription' ) && wps_sfw_check_product_is_subscription( $product_id ) ) {
			return true;
		}

		// Advanced Subscriptions for WooCommerce.
		if ( function_exists( 'aswc_check_product_is_subscription' ) && aswc_check_product_is_subscription( $product ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if user creation is required for express checkout.
	 *
	 * User creation is required if:
	 * - Guest checkout is disabled in WooCommerce settings, OR
	 * - Cart contains a subscription product
	 *
	 * @return bool True if user must be created, false otherwise.
	 */
	private function requires_user_creation() {
		// If user is already logged in, no need to create.
		if ( is_user_logged_in() ) {
			return false;
		}

		// Check if guest checkout is disabled.
		$guest_checkout_enabled = 'yes' === get_option( 'woocommerce_enable_guest_checkout', 'yes' );

		// Check if cart has subscription.
		$has_subscription = $this->cart_has_subscription();

		// Require user creation if guest checkout is disabled OR cart has subscription.
		if ( ! $guest_checkout_enabled || $has_subscription ) {
			return true;
		}

		return false;
	}

	/**
	 * Create or get user for express checkout.
	 *
	 * @param string $email         User email.
	 * @param string $first_name    First name.
	 * @param string $last_name     Last name.
	 * @param string $phone         Phone number.
	 * @param array  $billing_data  Billing address data.
	 * @param array  $shipping_data Shipping address data.
	 * @return array|WP_Error Array with 'user_id' (int) and 'is_new' (bool), or WP_Error on failure.
	 */
	private function create_or_get_user( $email, $first_name, $last_name, $phone, $billing_data, $shipping_data ) {
		// Check if user already exists.
		$existing_user = get_user_by( 'email', $email );

		if ( $existing_user ) {
			WCRed()->log( 'redsys-express', 'User already exists with email: ' . $email . ', ID: ' . $existing_user->ID );
			// Return existing user ID for order association, but flag as NOT new
			// so callers do NOT set auth cookie (prevents account takeover).
			return array(
				'user_id' => $existing_user->ID,
				'is_new'  => false,
			);
		}

		// Generate username from email.
		$username = sanitize_user( current( explode( '@', $email ) ), true );

		// Ensure username is unique.
		$original_username = $username;
		$counter           = 1;
		while ( username_exists( $username ) ) {
			$username = $original_username . $counter;
			++$counter;
		}

		// Generate random password.
		$password = wp_generate_password( 12, true );

		// Create user.
		$user_id = wp_create_user( $username, $password, $email );

		if ( is_wp_error( $user_id ) ) {
			WCRed()->log( 'redsys-express', 'Error creating user: ' . $user_id->get_error_message() );
			return $user_id;
		}

		WCRed()->log( 'redsys-express', 'Created new user with ID: ' . $user_id . ' for email: ' . $email );

		// Update user meta with name.
		wp_update_user(
			array(
				'ID'           => $user_id,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => $first_name . ' ' . $last_name,
			)
		);

		// Set user role to customer.
		$user = new WP_User( $user_id );
		$user->set_role( 'customer' );

		// Save billing data to user meta.
		update_user_meta( $user_id, 'billing_first_name', $first_name );
		update_user_meta( $user_id, 'billing_last_name', $last_name );
		update_user_meta( $user_id, 'billing_email', $email );
		update_user_meta( $user_id, 'billing_phone', $phone );
		update_user_meta( $user_id, 'billing_address_1', $billing_data['address_1'] );
		update_user_meta( $user_id, 'billing_city', $billing_data['city'] );
		update_user_meta( $user_id, 'billing_state', $billing_data['state'] );
		update_user_meta( $user_id, 'billing_postcode', $billing_data['postcode'] );
		update_user_meta( $user_id, 'billing_country', $billing_data['country'] );

		// Save shipping data to user meta.
		update_user_meta( $user_id, 'shipping_first_name', $shipping_data['first_name'] );
		update_user_meta( $user_id, 'shipping_last_name', $shipping_data['last_name'] );
		update_user_meta( $user_id, 'shipping_address_1', $shipping_data['address_1'] );
		update_user_meta( $user_id, 'shipping_city', $shipping_data['city'] );
		update_user_meta( $user_id, 'shipping_state', $shipping_data['state'] );
		update_user_meta( $user_id, 'shipping_postcode', $shipping_data['postcode'] );
		update_user_meta( $user_id, 'shipping_country', $shipping_data['country'] );

		// Send new account email to user.
		WC()->mailer()->customer_new_account( $user_id );

		return array(
			'user_id' => $user_id,
			'is_new'  => true,
		);
	}

	/**
	 * Process subscription creation for express checkout orders.
	 *
	 * Triggers the necessary hooks for subscription plugins to create subscriptions
	 * when an order is created via Express Checkout (Apple Pay/Google Pay on product page).
	 *
	 * Supports:
	 * - WooCommerce Subscriptions
	 * - YITH WooCommerce Subscription
	 * - SUMO Subscriptions
	 * - Advanced Subscriptions for WooCommerce (ASWC)
	 * - Subscriptions for WooCommerce (WP Swings)
	 *
	 * @param WC_Order $order The order object.
	 * @return void
	 */
	private function maybe_create_subscriptions( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$order_id = $order->get_id();

		// Check if order contains subscription products.
		if ( ! $this->cart_has_subscription() ) {
			WCRed()->log( 'redsys-express', 'Order ' . $order_id . ' does not contain subscription products.' );
			return;
		}

		WCRed()->log( 'redsys-express', 'Order ' . $order_id . ' contains subscription products. Creating subscriptions...' );

		// Ensure cart totals are calculated.
		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->calculate_totals();
		}

		// Trigger the standard WooCommerce checkout order processed hook.
		// Most subscription plugins hook into this to create their subscriptions.
		do_action( 'woocommerce_checkout_order_processed', $order_id, array(), $order );

		// Also trigger the Store API hook for blocks compatibility.
		do_action( 'woocommerce_store_api_checkout_order_processed', $order );

		// WooCommerce Subscriptions specific handling.
		if ( class_exists( 'WC_Subscriptions_Cart' ) && is_callable( array( 'WC_Subscriptions_Cart', 'cart_contains_subscription' ) ) ) {
			if ( WC_Subscriptions_Cart::cart_contains_subscription() ) {
				// Check if subscriptions were created.
				$subscriptions = array();
				if ( function_exists( 'wcs_get_subscriptions_for_order' ) ) {
					$subscriptions = wcs_get_subscriptions_for_order( $order_id, array( 'order_type' => 'parent' ) );
				}

				if ( ! empty( $subscriptions ) ) {
					WCRed()->log( 'redsys-express', 'WooCommerce Subscriptions created ' . count( $subscriptions ) . ' subscription(s) for order ' . $order_id );
				} else {
					WCRed()->log( 'redsys-express', 'WooCommerce Subscriptions: No subscriptions created yet for order ' . $order_id . ' (may be created on payment complete).' );
				}
			}
		}

		// YITH WooCommerce Subscription handling.
		if ( function_exists( 'YITH_WC_Subscription' ) ) {
			// YITH creates subscriptions on woocommerce_checkout_order_processed which we already triggered.
			WCRed()->log( 'redsys-express', 'YITH Subscriptions: Checkout order processed hook triggered for order ' . $order_id );
		}

		// SUMO Subscriptions handling.
		// SUMO creates subscriptions via woocommerce_order_status_changed hook (triggered on payment_complete).
		// We also need to save payment info for automatic renewals.
		if ( function_exists( 'sumo_is_cart_contains_subscription_items' ) && sumo_is_cart_contains_subscription_items() ) {
			// Save subscription payment info for SUMO renewals.
			if ( function_exists( 'sumo_save_subscription_payment_info' ) ) {
				$customer_id = $order->get_customer_id();
				sumo_save_subscription_payment_info(
					$order,
					array(
						'payment_type'   => 'auto',
						'payment_method' => 'redsys', // Apple Pay/Google Pay delegate renewals to Redsys.
						'payment_key'    => $customer_id ? $customer_id : '',
					)
				);
				WCRed()->log( 'redsys-express', 'SUMO Subscriptions: Payment info saved for order ' . $order_id );
			}
			WCRed()->log( 'redsys-express', 'SUMO Subscriptions: Subscription will be created on payment_complete for order ' . $order_id );
		}

		// Advanced Subscriptions for WooCommerce (ASWC) handling.
		// ASWC creates subscriptions via woocommerce_checkout_order_processed (priority 999)
		// and woocommerce_store_api_checkout_order_processed (priority 100) which we already triggered above.
		if ( function_exists( 'aswc_cart_has_subscription_product' ) && aswc_cart_has_subscription_product() ) {
			WCRed()->log( 'redsys-express', 'ASWC: Checkout order processed hooks triggered for order ' . $order_id );
		}

		// Subscriptions for WooCommerce (WP Swings) handling.
		if ( function_exists( 'wps_sfw_check_product_is_subscription' ) ) {
			// WP Swings also hooks into woocommerce_checkout_order_processed.
			WCRed()->log( 'redsys-express', 'WP Swings Subscriptions: Checkout order processed hook triggered for order ' . $order_id );
		}
	}

	/**
	 * AJAX: Process Apple Pay payment.
	 */
	public function ajax_process_applepay() {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'redsys_express_pay_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		}

		WCRed()->log( 'redsys-express', 'Processing Apple Pay payment' );

		// Get payment data.
		$token     = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$reference = isset( $_POST['reference'] ) ? sanitize_text_field( wp_unslash( $_POST['reference'] ) ) : '';

		// Billing data.
		$billing_email      = isset( $_POST['billing_email'] ) ? sanitize_email( wp_unslash( $_POST['billing_email'] ) ) : '';
		$billing_phone      = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '';
		$billing_first_name = isset( $_POST['billing_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) : '';
		$billing_last_name  = isset( $_POST['billing_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) : '';
		$billing_address_1  = isset( $_POST['billing_address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_address_1'] ) ) : '';
		$billing_city       = isset( $_POST['billing_city'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_city'] ) ) : '';
		$billing_state      = isset( $_POST['billing_state'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_state'] ) ) : '';
		$billing_postcode   = isset( $_POST['billing_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_postcode'] ) ) : '';
		$billing_country    = isset( $_POST['billing_country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['billing_country'] ) ) ) : '';
		$billing_state      = $this->normalize_state_code( $billing_country, $billing_state );

		// Shipping data.
		$shipping_first_name = isset( $_POST['shipping_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_first_name'] ) ) : $billing_first_name;
		$shipping_last_name  = isset( $_POST['shipping_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_last_name'] ) ) : $billing_last_name;
		$shipping_address_1  = isset( $_POST['shipping_address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_address_1'] ) ) : $billing_address_1;
		$shipping_city       = isset( $_POST['shipping_city'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_city'] ) ) : $billing_city;
		$shipping_state      = isset( $_POST['shipping_state'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_state'] ) ) : $billing_state;
		$shipping_postcode   = isset( $_POST['shipping_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_postcode'] ) ) : $billing_postcode;
		$shipping_country    = isset( $_POST['shipping_country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['shipping_country'] ) ) ) : $billing_country;
		$shipping_state      = $this->normalize_state_code( $shipping_country, $shipping_state );

		if ( empty( $token ) ) {
			wp_send_json_error( array( 'message' => 'Payment token required' ) );
		}

		// Check if user creation is required.
		$user_id = 0;
		if ( $this->requires_user_creation() ) {
			if ( empty( $billing_email ) ) {
				wp_send_json_error( array( 'message' => __( 'Email is required to create an account', 'woocommerce-redsys' ) ) );
			}

			$billing_data = array(
				'address_1' => $billing_address_1,
				'city'      => $billing_city,
				'state'     => $billing_state,
				'postcode'  => $billing_postcode,
				'country'   => $billing_country,
			);

			$shipping_data = array(
				'first_name' => $shipping_first_name,
				'last_name'  => $shipping_last_name,
				'address_1'  => $shipping_address_1,
				'city'       => $shipping_city,
				'state'      => $shipping_state,
				'postcode'   => $shipping_postcode,
				'country'    => $shipping_country,
			);

			$user_result = $this->create_or_get_user(
				$billing_email,
				$billing_first_name,
				$billing_last_name,
				$billing_phone,
				$billing_data,
				$shipping_data
			);

			if ( is_wp_error( $user_result ) ) {
				wp_send_json_error( array( 'message' => $user_result->get_error_message() ) );
			}

			$user_id = $user_result['user_id'];

			// Security: only authenticate newly created users.
			// Existing users get the order associated but NO auth cookie (prevents account takeover).
			if ( $user_result['is_new'] ) {
				wc_set_customer_auth_cookie( $user_id );
				WCRed()->log( 'redsys-express', 'New user created and logged in: ' . $user_id );
			} else {
				WCRed()->log( 'redsys-express', 'Existing user ' . $user_id . ' - order will be associated without login' );
			}
		} elseif ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
		}

		// Create order from cart.
		$checkout = WC()->checkout();

		$order_data = array(
			'billing_first_name'  => $billing_first_name,
			'billing_last_name'   => $billing_last_name,
			'billing_email'       => $billing_email,
			'billing_phone'       => $billing_phone,
			'billing_address_1'   => $billing_address_1,
			'billing_city'        => $billing_city,
			'billing_state'       => $billing_state,
			'billing_postcode'    => $billing_postcode,
			'billing_country'     => $billing_country,
			'shipping_first_name' => $shipping_first_name,
			'shipping_last_name'  => $shipping_last_name,
			'shipping_address_1'  => $shipping_address_1,
			'shipping_city'       => $shipping_city,
			'shipping_state'      => $shipping_state,
			'shipping_postcode'   => $shipping_postcode,
			'shipping_country'    => $shipping_country,
			'payment_method'      => 'applepayredsys',
		);

		// Create order.
		$order_id = $checkout->create_order( $order_data );

		if ( is_wp_error( $order_id ) ) {
			WCRed()->log( 'redsys-express', 'Error creating order: ' . $order_id->get_error_message() );
			wp_send_json_error( array( 'message' => $order_id->get_error_message() ) );
		}

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			wp_send_json_error( array( 'message' => 'Order not created' ) );
		}

		// Assign user to order if created/logged in.
		if ( $user_id > 0 ) {
			$order->set_customer_id( $user_id );
		}

		// Save Apple Pay token data with correct meta keys that the gateway expects.
		$order->update_meta_data( '_apple_token_redsys', $token );
		$order->update_meta_data( '_apple_referencia_redsys', $reference );
		$order->update_meta_data( '_redsys_express_checkout', 'applepay' );
		$order->save();

		// Save Express custom fields (DNI, autonomo/particular/empresa, etc.) from session to order meta.
		// Saves in both classic (_billing_user_type) and Blocks (_wc_billing/autonomos/billing_user_type) formats.
		if ( function_exists( 'redsys_express_custom_fields' ) ) {
			redsys_express_custom_fields()->save_express_fields_to_order( $order, 'redsys-express' );
		}

		WCRed()->log( 'redsys-express', 'Order created: ' . $order_id . ' with reference: ' . $reference . ( $user_id ? ' for user: ' . $user_id : ' as guest' ) );

		// Create subscriptions if the order contains subscription products.
		// This must be done before processing the payment.
		$this->maybe_create_subscriptions( $order );

		// Process payment using the blocks support class (same as checkout Express).
		// This ensures consistent behavior between product page and checkout.
		if ( class_exists( 'WC_Gateway_Apple_Pay_Redsys_Support' ) ) {
			$support = new WC_Gateway_Apple_Pay_Redsys_Support();

			// Set the token and reference in order meta (already done above).
			// Set transient with reference as key (for order lookup).
			WCRed()->set_redsys_transient( $reference, $order_id, 3600 );

			WCRed()->log( 'redsys-express', 'Processing payment via blocks support class for order: ' . $order_id );

			// Call the support class process_payment which handles REST API directly.
			$result = $support->process_payment( $order_id );

			WCRed()->log( 'redsys-express', 'Payment result: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			if ( isset( $result['result'] ) && 'success' === $result['result'] ) {
				// Empty cart.
				WC()->cart->empty_cart();

				wp_send_json_success(
					array(
						'result'       => 'success',
						'redirect_url' => isset( $result['redirect'] ) ? $result['redirect'] : $this->get_return_url_for_order( $order ),
						'order_id'     => $order_id,
					)
				);
			} else {
				wp_send_json_error(
					array(
						'message' => isset( $result['message'] ) ? $result['message'] : 'Payment failed',
					)
				);
			}
		} else {
			// Fallback to gateway process_payment if blocks support not available.
			$gateway = WC()->payment_gateways()->payment_gateways()['applepayredsys'];

			if ( ! $gateway ) {
				wp_send_json_error( array( 'message' => 'Apple Pay gateway not found' ) );
			}

			// Set transient with reference as key (for order lookup) - same as gateway does.
			WCRed()->set_redsys_transient( $reference, $order_id, 3600 );

			WCRed()->log( 'redsys-express', 'Processing payment via gateway (fallback) for order: ' . $order_id );

			$result = $gateway->process_payment( $order_id );

			WCRed()->log( 'redsys-express', 'Payment result: ' . print_r( $result, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

			if ( 'success' === $result['result'] ) {
				// Empty cart.
				WC()->cart->empty_cart();

				wp_send_json_success(
					array(
						'result'       => 'success',
						'redirect_url' => $result['redirect'],
						'order_id'     => $order_id,
					)
				);
			} else {
				wp_send_json_error(
					array(
						'message' => isset( $result['message'] ) ? $result['message'] : 'Payment failed',
					)
				);
			}
		}
	}

	/**
	 * Get return URL for order.
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	private function get_return_url_for_order( $order ) {
		$gateway = WC()->payment_gateways()->payment_gateways()['applepayredsys'];
		if ( $gateway && method_exists( $gateway, 'get_return_url' ) ) {
			return $gateway->get_return_url( $order );
		}
		return $order->get_checkout_order_received_url();
	}

	/**
	 * AJAX: Process Google Pay payment.
	 */
	public function ajax_process_googlepay() {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'redsys_express_pay_nonce' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		}

		WCRed()->log( 'redsys-express', 'Processing Google Pay payment' );

		// Get payment data.
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';

		// Shipping method selected in Google Pay sheet.
		$shipping_method = isset( $_POST['shipping_method'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_method'] ) ) : '';

		// Billing data.
		$billing_email      = isset( $_POST['billing_email'] ) ? sanitize_email( wp_unslash( $_POST['billing_email'] ) ) : '';
		$billing_phone      = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '';
		$billing_first_name = isset( $_POST['billing_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) : '';
		$billing_last_name  = isset( $_POST['billing_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) : '';
		$billing_address_1  = isset( $_POST['billing_address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_address_1'] ) ) : '';
		$billing_city       = isset( $_POST['billing_city'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_city'] ) ) : '';
		$billing_state      = isset( $_POST['billing_state'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_state'] ) ) : '';
		$billing_postcode   = isset( $_POST['billing_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_postcode'] ) ) : '';
		$billing_country    = isset( $_POST['billing_country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['billing_country'] ) ) ) : '';
		$billing_state      = $this->normalize_state_code( $billing_country, $billing_state );

		// Shipping data.
		$shipping_first_name = isset( $_POST['shipping_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_first_name'] ) ) : $billing_first_name;
		$shipping_last_name  = isset( $_POST['shipping_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_last_name'] ) ) : $billing_last_name;
		$shipping_address_1  = isset( $_POST['shipping_address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_address_1'] ) ) : $billing_address_1;
		$shipping_city       = isset( $_POST['shipping_city'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_city'] ) ) : $billing_city;
		$shipping_state      = isset( $_POST['shipping_state'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_state'] ) ) : $billing_state;
		$shipping_postcode   = isset( $_POST['shipping_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_postcode'] ) ) : $billing_postcode;
		$shipping_country    = isset( $_POST['shipping_country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['shipping_country'] ) ) ) : $billing_country;
		$shipping_state      = $this->normalize_state_code( $shipping_country, $shipping_state );

		if ( empty( $token ) ) {
			wp_send_json_error( array( 'message' => 'Payment token required' ) );
		}

		// Check if user creation is required.
		$user_id = 0;
		if ( $this->requires_user_creation() ) {
			if ( empty( $billing_email ) ) {
				wp_send_json_error( array( 'message' => __( 'Email is required to create an account', 'woocommerce-redsys' ) ) );
			}

			$billing_data = array(
				'address_1' => $billing_address_1,
				'city'      => $billing_city,
				'state'     => $billing_state,
				'postcode'  => $billing_postcode,
				'country'   => $billing_country,
			);

			$shipping_data = array(
				'first_name' => $shipping_first_name,
				'last_name'  => $shipping_last_name,
				'address_1'  => $shipping_address_1,
				'city'       => $shipping_city,
				'state'      => $shipping_state,
				'postcode'   => $shipping_postcode,
				'country'    => $shipping_country,
			);

			$user_result = $this->create_or_get_user(
				$billing_email,
				$billing_first_name,
				$billing_last_name,
				$billing_phone,
				$billing_data,
				$shipping_data
			);

			if ( is_wp_error( $user_result ) ) {
				wp_send_json_error( array( 'message' => $user_result->get_error_message() ) );
			}

			$user_id = $user_result['user_id'];

			// Security: only authenticate newly created users.
			// Existing users get the order associated but NO auth cookie (prevents account takeover).
			if ( $user_result['is_new'] ) {
				wc_set_customer_auth_cookie( $user_id );
				WCRed()->log( 'redsys-express', 'New user created and logged in: ' . $user_id );
			} else {
				WCRed()->log( 'redsys-express', 'Existing user ' . $user_id . ' - order will be associated without login' );
			}
		} elseif ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
		}

		// Update customer address and recalculate shipping before creating order.
		if ( ! empty( $shipping_method ) && 'virtual_shipping' !== $shipping_method && 'virtual-delivery' !== $shipping_method ) {
			WC()->customer->set_shipping_country( $shipping_country );
			WC()->customer->set_shipping_state( $shipping_state );
			WC()->customer->set_shipping_postcode( $shipping_postcode );
			WC()->customer->set_shipping_city( $shipping_city );
			WC()->customer->set_shipping_address_1( $shipping_address_1 );

			// Set the chosen shipping method in session so create_order() picks it up.
			WC()->session->set( 'chosen_shipping_methods', array( $shipping_method ) );

			// Recalculate shipping and totals.
			WC()->cart->calculate_shipping();
			WC()->cart->calculate_totals();

			WCRed()->log( 'redsys-express', 'Shipping recalculated for Google Pay with method: ' . $shipping_method );
		} elseif ( empty( $shipping_method ) || 'virtual-delivery' === $shipping_method ) {
			// Virtual product: set customer billing address for correct tax calculation.
			WC()->customer->set_billing_country( $billing_country );
			WC()->customer->set_billing_state( $billing_state );
			WC()->customer->set_billing_postcode( $billing_postcode );
			WC()->customer->set_billing_city( $billing_city );
			WC()->customer->set_shipping_country( $billing_country );
			WC()->customer->set_shipping_state( $billing_state );
			WC()->customer->set_shipping_postcode( $billing_postcode );
			WC()->customer->set_shipping_city( $billing_city );
			WC()->cart->calculate_totals();

			WCRed()->log( 'redsys-express', 'Virtual product: billing address set for tax calculation' );
		}

		// Create order from cart.
		$checkout = WC()->checkout();

		$order_data = array(
			'billing_first_name'  => $billing_first_name,
			'billing_last_name'   => $billing_last_name,
			'billing_email'       => $billing_email,
			'billing_phone'       => $billing_phone,
			'billing_address_1'   => $billing_address_1,
			'billing_city'        => $billing_city,
			'billing_state'       => $billing_state,
			'billing_postcode'    => $billing_postcode,
			'billing_country'     => $billing_country,
			'shipping_first_name' => $shipping_first_name,
			'shipping_last_name'  => $shipping_last_name,
			'shipping_address_1'  => $shipping_address_1,
			'shipping_city'       => $shipping_city,
			'shipping_state'      => $shipping_state,
			'shipping_postcode'   => $shipping_postcode,
			'shipping_country'    => $shipping_country,
			'payment_method'      => 'googlepayredsys',
		);

		// Create order.
		$order_id = $checkout->create_order( $order_data );

		if ( is_wp_error( $order_id ) ) {
			WCRed()->log( 'redsys-express', 'Error creating order: ' . $order_id->get_error_message() );
			wp_send_json_error( array( 'message' => $order_id->get_error_message() ) );
		}

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			wp_send_json_error( array( 'message' => 'Order not created' ) );
		}

		// Assign user to order if created/logged in.
		if ( $user_id > 0 ) {
			$order->set_customer_id( $user_id );
		}

		// Save Google Pay token data (must use '_gpay_token_redsys' key, same as checkout/blocks).
		$order->update_meta_data( '_gpay_token_redsys', $token );
		$order->update_meta_data( '_redsys_express_checkout', 'googlepay' );
		$order->save();

		// Explicitly add shipping method to order (same approach as blocks checkout).
		if ( ! empty( $shipping_method ) && 'virtual_shipping' !== $shipping_method && false !== strpos( $shipping_method, ':' ) ) {
			list( $method_id, $instance_id ) = explode( ':', $shipping_method );
			$instance_id                      = absint( $instance_id );

			// Try to find the actual shipping rate from calculated packages.
			$rate = null;
			if ( WC()->shipping() ) {
				$shipping_packages = WC()->shipping()->get_packages();
				foreach ( $shipping_packages as $package ) {
					if ( isset( $package['rates'][ $shipping_method ] ) ) {
						$rate = $package['rates'][ $shipping_method ];
						break;
					}
				}
			}

			// Create shipping line item.
			$item = new \WC_Order_Item_Shipping();
			if ( $rate instanceof \WC_Shipping_Rate ) {
				$item->set_shipping_rate( $rate );
			} else {
				$item->set_method_title( $method_id );
				$item->set_method_id( $method_id );
				$item->set_instance_id( $instance_id );
				$item->set_total( 0 );
			}

			// Remove existing shipping items to avoid duplicates.
			foreach ( $order->get_items( 'shipping' ) as $item_id => $existing_item ) {
				$order->remove_item( $item_id );
			}

			$order->add_item( $item );
			$order->calculate_totals();
			$order->save();

			WCRed()->log( 'redsys-express', 'Shipping method added to Google Pay order: ' . $shipping_method );
		}

		// Save Express custom fields AFTER all order modifications (shipping, totals).
		// This ensures no subsequent calculate_totals() or save() overwrites the custom fields.
		// Saves in classic (_billing_user_type), Blocks (_wc_billing/autonomos/billing_user_type),
		// and user meta formats. Also fires woocommerce_set_additional_field_value hook.
		if ( function_exists( 'redsys_express_custom_fields' ) ) {
			redsys_express_custom_fields()->save_express_fields_to_order( $order, 'redsys-express' );
		}

		WCRed()->log( 'redsys-express', 'Order created: ' . $order_id . ( $user_id ? ' for user: ' . $user_id : ' as guest' ) );

		// Create subscriptions if the order contains subscription products.
		// This must be done before processing the payment.
		$this->maybe_create_subscriptions( $order );

		// Process payment with gateway.
		$gateway = WC()->payment_gateways()->payment_gateways()['googlepayredsys'];

		if ( ! $gateway ) {
			wp_send_json_error( array( 'message' => 'Google Pay gateway not found' ) );
		}

		// Set transients for the gateway.
		WCRed()->set_redsys_transient( $order_id . '_gpay_token_redsys', $token, 3600 );

		$result = $gateway->process_payment( $order_id );

		if ( 'success' === $result['result'] ) {
			// Empty cart.
			WC()->cart->empty_cart();

			wp_send_json_success(
				array(
					'result'       => 'success',
					'redirect_url' => $result['redirect'],
					'order_id'     => $order_id,
				)
			);
		} else {
			wp_send_json_error(
				array(
					'message' => isset( $result['message'] ) ? $result['message'] : 'Payment failed',
				)
			);
		}
	}
}

/**
 * Initialize Express Pay Product Buttons.
 */
add_action(
	'init',
	function () {
		// Only initialize if at least one gateway is enabled.
		if ( function_exists( 'WCRed' ) ) {
			if ( WCRed()->is_gateway_enabled( 'applepayredsys' ) || WCRed()->is_gateway_enabled( 'googlepayredsys' ) ) {
				Redsys_Express_Pay_Product_Buttons::get_instance();
			}
		}
	}
);
