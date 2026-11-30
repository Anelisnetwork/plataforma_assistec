<?php
/**
 * Redsys Express Custom Fields Handler
 *
 * Handles detection and collection of custom checkout fields for Express payments (Apple Pay, Google Pay).
 * Shows a modal to capture required custom fields before processing Express payments.
 *
 * @package WooCommerce Redsys Gateway
 * @since 30.0.0
 * @author José Conti
 * @license GNU General Public License v3.0
 * @copyright 2013-2026 José Conti
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Redsys_Express_Custom_Fields
 */
class Redsys_Express_Custom_Fields {

	/**
	 * Internal Redsys fields to always exclude.
	 *
	 * @var array
	 */
	private static $internal_fields = array(
		'billing_agente_navegador',
		'billing_http_accept_headers',
		'billing_idioma_navegador',
		'billing_altura_pantalla',
		'billing_anchura_pantalla',
		'billing_profundidad_color',
		'billing_diferencia_horaria',
		'billing_tz_horaria',
		'billing_java_activado',
		'billing_js_enabled_navegador',
	);

	/**
	 * Standard WooCommerce billing fields.
	 *
	 * @var array
	 */
	private static $standard_billing_fields = array(
		'billing_first_name',
		'billing_last_name',
		'billing_company',
		'billing_address_1',
		'billing_address_2',
		'billing_city',
		'billing_postcode',
		'billing_country',
		'billing_state',
		'billing_email',
		'billing_phone',
	);

	/**
	 * Standard WooCommerce shipping fields.
	 *
	 * @var array
	 */
	private static $standard_shipping_fields = array(
		'shipping_first_name',
		'shipping_last_name',
		'shipping_company',
		'shipping_address_1',
		'shipping_address_2',
		'shipping_city',
		'shipping_postcode',
		'shipping_country',
		'shipping_state',
		'shipping_phone',
	);

	/**
	 * Standard WooCommerce order/account fields.
	 *
	 * @var array
	 */
	private static $standard_other_fields = array(
		'order_comments',
		'account_username',
		'account_password',
		'account_password-2',
	);

	/**
	 * Singleton instance.
	 *
	 * @var Redsys_Express_Custom_Fields|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Redsys_Express_Custom_Fields
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		// AJAX handlers.
		add_action( 'wp_ajax_redsys_get_express_custom_fields', array( $this, 'ajax_get_custom_fields' ) );
		add_action( 'wp_ajax_nopriv_redsys_get_express_custom_fields', array( $this, 'ajax_get_custom_fields' ) );
		add_action( 'wp_ajax_redsys_save_express_custom_fields', array( $this, 'ajax_save_custom_fields' ) );
		add_action( 'wp_ajax_nopriv_redsys_save_express_custom_fields', array( $this, 'ajax_save_custom_fields' ) );

		// Enqueue scripts.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

		// Render inline custom fields above Express buttons on product page.
		// Priority 4 so fields appear BEFORE the buttons (which hook at 5).
		// Inline fields let us avoid the modal on mobile, where the modal's
		// async AJAX breaks the iOS Safari user gesture required by ApplePaySession.begin().
		add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'maybe_render_inline_fields' ), 4 );

		// Save fields to order after Express payment.
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'save_fields_to_order' ), 10, 1 );
	}

	/**
	 * Enqueue modal scripts and styles.
	 */
	public function enqueue_scripts() {
		// Only load on product, cart, and checkout pages.
		if ( ! is_product() && ! is_cart() && ! is_checkout() ) {
			return;
		}

		// Check if Apple Pay or Google Pay Express is enabled.
		$applepay_enabled  = 'yes' === WCRed()->get_redsys_option( 'express_custom_fields', 'applepayredsys' );
		$googlepay_enabled = 'yes' === WCRed()->get_redsys_option( 'express_custom_fields', 'googlepayredsys' );

		if ( ! $applepay_enabled && ! $googlepay_enabled ) {
			return;
		}

		// Enqueue CSS.
		wp_enqueue_style(
			'redsys-express-custom-fields-modal',
			REDSYS_PLUGIN_URL_P . 'assets/css/express-custom-fields-modal.min.css',
			array(),
			REDSYS_VERSION
		);

		// Enqueue JavaScript.
		wp_enqueue_script(
			'redsys-express-custom-fields-modal',
			REDSYS_PLUGIN_URL_P . 'assets/js/express-custom-fields-modal.min.js',
			array( 'jquery' ),
			REDSYS_VERSION,
			true
		);

		// Localize script.
		wp_localize_script(
			'redsys-express-custom-fields-modal',
			'redsys_express_custom_fields',
			array(
				'ajax_url'  => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'redsys_express_custom_fields_nonce' ),
				'is_blocks' => $this->is_blocks_checkout(),
				'i18n'      => array(
					'title'           => __( 'Información adicional requerida', 'woocommerce-redsys' ),
					'subtitle'        => __( 'Por favor, complete los siguientes campos antes de continuar con el pago.', 'woocommerce-redsys' ),
					'continue'        => __( 'Continuar con el pago', 'woocommerce-redsys' ),
					'cancel'          => __( 'Cancelar', 'woocommerce-redsys' ),
					'required'        => __( 'Este campo es obligatorio.', 'woocommerce-redsys' ),
					'loading'         => __( 'Cargando...', 'woocommerce-redsys' ),
					'error_saving'    => __( 'Error al guardar los campos. Por favor, inténtelo de nuevo.', 'woocommerce-redsys' ),
					'select_option'   => __( '-- Seleccione --', 'woocommerce-redsys' ),
				),
			)
		);
	}

	/**
	 * Get custom checkout fields (non-standard fields).
	 *
	 * @param string $context Context: 'classic' or 'blocks'.
	 * @return array Array of custom fields.
	 */
	public function get_custom_fields( $context = 'classic' ) {
		$custom_fields = array();

		if ( 'blocks' === $context ) {
			$custom_fields = $this->get_blocks_custom_fields();
		} else {
			$custom_fields = $this->get_classic_custom_fields();
		}

		// Filter out excluded fields from settings.
		$excluded = $this->get_excluded_fields();
		foreach ( $excluded as $field_key ) {
			unset( $custom_fields[ $field_key ] );
		}

		/**
		 * Filter custom fields for Express checkout modal.
		 *
		 * @param array  $custom_fields Array of custom fields.
		 * @param string $context       Context ('classic' or 'blocks').
		 */
		return apply_filters( 'redsys_express_custom_fields', $custom_fields, $context );
	}

	/**
	 * Get custom fields for classic checkout (shortcode).
	 *
	 * @return array
	 */
	private function get_classic_custom_fields() {
		$custom_fields = array();
		$seen_labels   = array();

		if ( ! function_exists( 'WC' ) || ! WC()->checkout() ) {
			return $custom_fields;
		}

		$checkout_fields = WC()->checkout()->get_checkout_fields();
		$all_standard    = array_merge(
			self::$standard_billing_fields,
			self::$standard_shipping_fields,
			self::$standard_other_fields,
			self::$internal_fields
		);

		foreach ( $checkout_fields as $fieldset_key => $fieldset ) {
			if ( ! is_array( $fieldset ) ) {
				continue;
			}

			foreach ( $fieldset as $field_key => $field ) {
				// Skip standard and internal fields.
				if ( in_array( $field_key, $all_standard, true ) ) {
					continue;
				}

				// Skip hidden fields.
				if ( isset( $field['type'] ) && 'hidden' === $field['type'] ) {
					continue;
				}

				// Only include required fields.
				if ( empty( $field['required'] ) ) {
					continue;
				}

				// Skip fields with the same label (e.g. same field in billing and shipping).
				$label     = isset( $field['label'] ) ? wp_strip_all_tags( $field['label'] ) : $field_key;
				$label_key = strtolower( trim( $label ) );
				if ( isset( $seen_labels[ $label_key ] ) ) {
					continue;
				}
				$seen_labels[ $label_key ] = true;

				$custom_fields[ $field_key ] = array(
					'key'         => $field_key,
					'label'       => $label,
					'type'        => isset( $field['type'] ) ? $field['type'] : 'text',
					'required'    => true,
					'placeholder' => isset( $field['placeholder'] ) ? $field['placeholder'] : '',
					'options'     => isset( $field['options'] ) ? $field['options'] : array(),
					'class'       => isset( $field['class'] ) ? $field['class'] : array(),
					'fieldset'    => $fieldset_key,
				);
			}
		}

		return $custom_fields;
	}

	/**
	 * Get custom fields for Blocks checkout.
	 *
	 * @return array
	 */
	private function get_blocks_custom_fields() {
		$custom_fields  = array();
		$seen_labels    = array();
		$seen_base_keys = array();

		// Try to get fields from WC Blocks CheckoutFields service (WC 8.6+).
		if ( class_exists( 'Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields' ) ) {
			try {
				$container       = \Automattic\WooCommerce\Blocks\Package::container();
				$checkout_fields = $container->get( \Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class );

				if ( method_exists( $checkout_fields, 'get_additional_fields' ) ) {
					$registered_fields = $checkout_fields->get_additional_fields();

					foreach ( $registered_fields as $field ) {
						// Only include required fields.
						if ( empty( $field['required'] ) ) {
							continue;
						}

						$field_id = isset( $field['id'] ) ? $field['id'] : '';
						if ( empty( $field_id ) ) {
							continue;
						}

						$label = isset( $field['label'] ) ? wp_strip_all_tags( $field['label'] ) : $field_id;

						// Track labels to avoid duplicates.
						$label_key = strtolower( trim( $label ) );
						if ( isset( $seen_labels[ $label_key ] ) ) {
							continue;
						}
						$seen_labels[ $label_key ] = true;

						// Track base key (part after namespace/) for cross-source dedup.
						$base_key = $field_id;
						if ( false !== strpos( $field_id, '/' ) ) {
							$parts    = explode( '/', $field_id );
							$base_key = end( $parts );
						}
						$seen_base_keys[ $base_key ] = true;

						// Normalize Blocks options from [{value,label}] to {value: label} format.
						$options = isset( $field['options'] ) ? $field['options'] : array();
						$options = $this->normalize_field_options( $options );

						$custom_fields[ $field_id ] = array(
							'key'         => $field_id,
							'label'       => $label,
							'type'        => isset( $field['type'] ) ? $field['type'] : 'text',
							'required'    => true,
							'placeholder' => isset( $field['placeholder'] ) ? $field['placeholder'] : '',
							'options'     => $options,
							'fieldset'    => isset( $field['location'] ) ? $field['location'] : 'contact',
						);
					}
				}
			} catch ( Exception $e ) {
				// Service not available, fall back to classic fields.
			}
		}

		// Also check classic fields for backwards compatibility.
		// Only add fields that don't have the same label or base key as already found Blocks fields.
		$classic_fields = $this->get_classic_custom_fields();
		foreach ( $classic_fields as $field_key => $field ) {
			$label     = isset( $field['label'] ) ? $field['label'] : $field_key;
			$label_key = strtolower( trim( $label ) );

			// Skip if we already have a field with this label.
			if ( isset( $seen_labels[ $label_key ] ) ) {
				continue;
			}

			// Skip if we already have this exact key.
			if ( isset( $custom_fields[ $field_key ] ) ) {
				continue;
			}

			// Skip if a Blocks field with this base key already exists.
			// E.g. classic "billing_user_type" matches Blocks "namespace/billing_user_type".
			if ( isset( $seen_base_keys[ $field_key ] ) ) {
				continue;
			}

			$seen_labels[ $label_key ]   = true;
			$custom_fields[ $field_key ] = $field;
		}

		return $custom_fields;
	}

	/**
	 * Normalize field options to {value: label} associative array.
	 *
	 * WC Blocks returns options as [{value: 'x', label: 'Y'}, ...] while
	 * classic checkout returns {value: label}. This normalizes both to {value: label}.
	 *
	 * @param array $options Raw options array.
	 * @return array Normalized options as {value: label}.
	 */
	private function normalize_field_options( $options ) {
		if ( empty( $options ) || ! is_array( $options ) ) {
			return array();
		}

		// Check if already in {value: label} format (associative array with string values).
		$first = reset( $options );
		if ( is_string( $first ) ) {
			return $options;
		}

		// Convert from [{value, label}] format to {value: label}.
		$normalized = array();
		foreach ( $options as $option ) {
			if ( is_array( $option ) && isset( $option['value'] ) ) {
				$label = isset( $option['label'] ) ? $option['label'] : $option['value'];
				$normalized[ $option['value'] ] = $label;
			}
		}

		return $normalized;
	}

	/**
	 * Get excluded fields from settings.
	 *
	 * @return array
	 */
	private function get_excluded_fields() {
		$excluded = array();

		// Get from Apple Pay settings.
		$apple_excluded = WCRed()->get_redsys_option( 'express_excluded_fields', 'applepayredsys' );
		if ( ! empty( $apple_excluded ) ) {
			$excluded = array_merge( $excluded, array_map( 'trim', explode( ',', $apple_excluded ) ) );
		}

		// Get from Google Pay settings.
		$gpay_excluded = WCRed()->get_redsys_option( 'express_excluded_fields', 'googlepayredsys' );
		if ( ! empty( $gpay_excluded ) ) {
			$excluded = array_merge( $excluded, array_map( 'trim', explode( ',', $gpay_excluded ) ) );
		}

		return array_unique( array_filter( $excluded ) );
	}

	/**
	 * Check if modal should be shown for Express payments.
	 *
	 * @param string $gateway Gateway ID (applepayredsys, googlepayredsys).
	 * @return bool
	 */
	public function should_show_modal( $gateway = 'applepayredsys' ) {
		// Check if feature is enabled.
		$enabled = WCRed()->get_redsys_option( 'express_custom_fields', $gateway );
		WCRed()->log( 'redsys-express', 'DEBUG should_show_modal - Gateway: ' . $gateway . ', express_custom_fields option: ' . var_export( $enabled, true ) );

		if ( 'yes' !== $enabled ) {
			WCRed()->log( 'redsys-express', 'DEBUG should_show_modal - Feature NOT enabled, returning false' );
			return false;
		}

		$custom_fields = $this->get_all_custom_fields();
		WCRed()->log( 'redsys-express', 'DEBUG should_show_modal - merged custom_fields count: ' . count( $custom_fields ) );

		return ! empty( $custom_fields );
	}

	/**
	 * Get the union of custom fields from BOTH contexts (Blocks API and classic
	 * `woocommerce_checkout_fields`), with `is_checkout()` forced true so plugins
	 * that gate their field registration on it (e.g. WooCommerce NIF/CIF/NIE
	 * adding `billing_dni`) include their fields in admin-ajax.php and product
	 * page contexts.
	 *
	 * Express buttons live OUTSIDE the actual checkout page (product page, cart,
	 * block checkout area), and the registering plugins are inconsistent about
	 * which API they target — Autónomos uses the Blocks API for
	 * `billing_user_type`, the DNI plugin uses the classic filter, etc. — so we
	 * always merge both sets and let the modal render the full required set.
	 *
	 * @return array Merged custom fields keyed by field key.
	 */
	private function get_all_custom_fields() {
		// Force is_checkout() to return true while we collect fields. WooCommerce
		// itself reads this filter inside is_checkout(), and most third-party DNI
		// plugins gate their field registration on it. Without this trick, the
		// AJAX request from product/cart pages and from the Blocks checkout (both
		// served by admin-ajax.php) would see is_checkout() as false and the DNI
		// field would never be added.
		$force_checkout = static function () {
			return true;
		};
		add_filter( 'woocommerce_is_checkout', $force_checkout, 999 );

		// Reset WC_Checkout's cached fields so the filter we just added re-runs.
		// WC_Checkout caches the result of get_checkout_fields() in $this->fields,
		// and if any earlier code in this request (or this same admin-ajax cycle)
		// already populated it, we'd get stale data without our filter applied.
		if ( function_exists( 'WC' ) && WC()->checkout() ) {
			$checkout = WC()->checkout();
			try {
				$reflection = new ReflectionClass( $checkout );
				if ( $reflection->hasProperty( 'fields' ) ) {
					$prop = $reflection->getProperty( 'fields' );
					$prop->setAccessible( true );
					$prop->setValue( $checkout, null );
				}
			} catch ( Exception $e ) {
				// Reflection unavailable on this PHP build; we still get fields
				// via the filter as long as no one called get_checkout_fields() yet.
			}
		}

		// `get_blocks_custom_fields()` already returns a Blocks-API + classic union
		// (the classic fallback always runs after the Blocks API attempt), so a
		// single call gives us the full set with our forced `is_checkout` filter
		// active inside the classic part.
		$merged = $this->get_blocks_custom_fields();

		remove_filter( 'woocommerce_is_checkout', $force_checkout, 999 );

		// Apply excluded-fields setting (mirrors get_custom_fields behaviour).
		$excluded = $this->get_excluded_fields();
		foreach ( $excluded as $field_key ) {
			unset( $merged[ $field_key ] );
		}

		WCRed()->log( 'redsys-express', 'DEBUG get_all_custom_fields - merged: ' . count( $merged ) . ', keys: ' . implode( ',', array_keys( $merged ) ) );

		/**
		 * Filter the merged Express custom fields.
		 *
		 * @param array $merged Field definitions keyed by field key.
		 */
		return apply_filters( 'redsys_express_custom_fields_merged', $merged );
	}

	/**
	 * Check if current page uses Blocks checkout.
	 *
	 * @return bool
	 */
	private function is_blocks_checkout() {
		if ( ! function_exists( 'has_block' ) ) {
			return false;
		}

		$checkout_page_id = wc_get_page_id( 'checkout' );
		if ( $checkout_page_id > 0 ) {
			$checkout_page = get_post( $checkout_page_id );
			if ( $checkout_page && has_block( 'woocommerce/checkout', $checkout_page ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Render inline custom fields on the product page above the Express buttons.
	 *
	 * Historical context: this path was added to work around an iOS Safari
	 * limitation. ApplePaySession.begin() must be called synchronously inside a
	 * user gesture, and the modal flow used to break that because the field-save
	 * AJAX between the modal's "Continue" click and session.begin() consumed the
	 * gesture. Rendering the fields inline let the user fill them BEFORE
	 * clicking, so the click handler could go straight into ApplePaySession.
	 *
	 * The modal path is now fully gesture-safe (the modal config is prefetched
	 * at page load and the post-submit save is fire-and-forget while the payment
	 * flow continues synchronously from the user's "Continue" click inside the
	 * modal), so the inline rendering is opt-in via the
	 * `redsys_express_render_inline_fields` filter — defaulting to false so the
	 * cleaner modal UX is used everywhere.
	 *
	 * Site owners who still want the old inline form on the product page can
	 * re-enable it with:
	 *
	 *     add_filter( 'redsys_express_render_inline_fields', '__return_true' );
	 */
	public function maybe_render_inline_fields() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		/**
		 * Allow disabling/enabling the inline form on the product page.
		 * Defaults to false: the modal flow is the supported UX.
		 *
		 * @param bool $render Whether to render the inline form. Default false.
		 */
		if ( ! apply_filters( 'redsys_express_render_inline_fields', false ) ) {
			return;
		}

		// Only render if at least one Express gateway has the feature enabled.
		$applepay_enabled  = 'yes' === WCRed()->get_redsys_option( 'express_custom_fields', 'applepayredsys' );
		$googlepay_enabled = 'yes' === WCRed()->get_redsys_option( 'express_custom_fields', 'googlepayredsys' );

		if ( ! $applepay_enabled && ! $googlepay_enabled ) {
			return;
		}

		// Try the same context the modal would use, then fall back to the other.
		// On the product page, Blocks-registered additional fields may or may not
		// be available depending on the plugin doing the registration.
		$is_blocks     = $this->is_blocks_checkout();
		$custom_fields = $this->get_custom_fields( $is_blocks ? 'blocks' : 'classic' );

		if ( empty( $custom_fields ) ) {
			$custom_fields = $this->get_custom_fields( $is_blocks ? 'classic' : 'blocks' );
		}

		WCRed()->log( 'redsys-express', 'DEBUG maybe_render_inline_fields - is_blocks: ' . ( $is_blocks ? 'yes' : 'no' ) . ', count: ' . count( $custom_fields ) );

		if ( empty( $custom_fields ) ) {
			return;
		}

		$saved = $this->get_saved_fields();

		?>
		<div id="redsys-express-inline-fields" class="redsys-express-inline-fields" data-redsys-express-inline-fields>
			<p class="redsys-express-inline-fields-title">
				<?php esc_html_e( 'Información adicional requerida para el pago rápido', 'woocommerce-redsys' ); ?>
			</p>
			<?php foreach ( $custom_fields as $field ) : ?>
				<?php $this->render_inline_field( $field, $saved ); ?>
			<?php endforeach; ?>
			<input type="hidden" id="redsys-express-inline-nonce" value="<?php echo esc_attr( wp_create_nonce( 'redsys_express_custom_fields_nonce' ) ); ?>">
		</div>
		<?php
	}

	/**
	 * Render a single inline field.
	 *
	 * @param array $field Field definition.
	 * @param array $saved Saved values from session.
	 */
	private function render_inline_field( $field, $saved ) {
		$key         = isset( $field['key'] ) ? $field['key'] : '';
		$label       = isset( $field['label'] ) ? $field['label'] : '';
		$type        = isset( $field['type'] ) ? $field['type'] : 'text';
		$required    = ! empty( $field['required'] );
		$placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
		$options     = isset( $field['options'] ) ? $field['options'] : array();
		$value       = isset( $saved[ $key ] ) ? $saved[ $key ] : '';
		$input_id    = 'redsys-express-inline-' . sanitize_html_class( $key );
		$req_attr    = $required ? ' required aria-required="true"' : '';
		$req_marker  = $required ? ' <span class="required" aria-hidden="true">*</span>' : '';

		?>
		<div class="redsys-express-inline-field" data-field-key="<?php echo esc_attr( $key ); ?>">
			<?php if ( 'checkbox' !== $type ) : ?>
			<label for="<?php echo esc_attr( $input_id ); ?>">
				<?php echo esc_html( $label ); ?><?php echo $req_marker; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</label>
			<?php endif; ?>
			<?php
			switch ( $type ) {
				case 'select':
					?>
					<select id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $key ); ?>"<?php echo $req_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-redsys-express-input>
						<option value=""><?php esc_html_e( '-- Seleccione --', 'woocommerce-redsys' ); ?></option>
						<?php foreach ( $options as $opt_value => $opt_label ) : ?>
							<option value="<?php echo esc_attr( $opt_value ); ?>" <?php selected( $value, $opt_value ); ?>>
								<?php echo esc_html( $opt_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<?php
					break;

				case 'textarea':
					?>
					<textarea id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $key ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>"<?php echo $req_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-redsys-express-input><?php echo esc_textarea( $value ); ?></textarea>
					<?php
					break;

				case 'checkbox':
					?>
					<label class="redsys-express-checkbox-label" for="<?php echo esc_attr( $input_id ); ?>">
						<input type="checkbox" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( '1', (string) $value ); ?><?php echo $req_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-redsys-express-input>
						<?php echo esc_html( $label ); ?><?php echo $req_marker; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</label>
					<?php
					break;

				case 'radio':
					$idx = 0;
					foreach ( $options as $opt_value => $opt_label ) :
						$rid = $input_id . '-' . $idx;
						?>
						<label class="redsys-express-radio-label" for="<?php echo esc_attr( $rid ); ?>">
							<input type="radio" id="<?php echo esc_attr( $rid ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $opt_value ); ?>" <?php checked( $value, $opt_value ); ?> data-redsys-express-input>
							<?php echo esc_html( $opt_label ); ?>
						</label>
						<?php
						++$idx;
					endforeach;
					break;

				case 'email':
				case 'tel':
				case 'number':
				case 'date':
					?>
					<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>"<?php echo $req_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-redsys-express-input>
					<?php
					break;

				default:
					?>
					<input type="text" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>"<?php echo $req_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-redsys-express-input>
					<?php
			}
			?>
			<span class="redsys-express-inline-error" role="alert" aria-live="polite"></span>
		</div>
		<?php
	}

	/**
	 * AJAX handler: Get custom fields.
	 */
	public function ajax_get_custom_fields() {
		check_ajax_referer( 'redsys_express_custom_fields_nonce', 'nonce' );

		$context = isset( $_POST['context'] ) ? sanitize_text_field( wp_unslash( $_POST['context'] ) ) : 'classic';
		$gateway = isset( $_POST['gateway'] ) ? sanitize_text_field( wp_unslash( $_POST['gateway'] ) ) : 'applepayredsys';

		// Debug logging.
		$enabled = WCRed()->get_redsys_option( 'express_custom_fields', $gateway );
		WCRed()->log( 'redsys-express', 'DEBUG ajax_get_custom_fields - Gateway: ' . $gateway . ', Context: ' . $context . ', Enabled: ' . $enabled );

		if ( ! $this->should_show_modal( $gateway ) ) {
			WCRed()->log( 'redsys-express', 'DEBUG ajax_get_custom_fields - should_show_modal returned false' );
			wp_send_json_success(
				array(
					'show_modal' => false,
					'fields'     => array(),
				)
			);
		}

		// Always return the union of Blocks-API and classic-filter fields, with
		// is_checkout() forced true so plugins that gate registration on it (e.g.
		// the Spanish NIF/CIF/NIE plugin adding billing_dni via
		// `woocommerce_billing_fields` only `if ( is_checkout() )`) still ship
		// their fields back from admin-ajax.php. The `$context` parameter is kept
		// only for backwards compatibility with older callers — the merged set
		// supersedes it.
		$custom_fields = $this->get_all_custom_fields();
		WCRed()->log( 'redsys-express', 'DEBUG ajax_get_custom_fields - merged Custom fields found: ' . count( $custom_fields ) );
		WCRed()->log( 'redsys-express', 'DEBUG ajax_get_custom_fields - Fields: ' . print_r( $custom_fields, true ) );

		wp_send_json_success(
			array(
				'show_modal' => ! empty( $custom_fields ),
				'fields'     => array_values( $custom_fields ),
				'i18n'       => array(
					'title'         => __( 'Información adicional requerida', 'woocommerce-redsys' ),
					'subtitle'      => __( 'Por favor, complete los siguientes campos antes de continuar con el pago.', 'woocommerce-redsys' ),
					'continue'      => __( 'Continuar con el pago', 'woocommerce-redsys' ),
					'cancel'        => __( 'Cancelar', 'woocommerce-redsys' ),
					'required'      => __( 'Este campo es obligatorio.', 'woocommerce-redsys' ),
					'select_option' => __( '-- Seleccione --', 'woocommerce-redsys' ),
				),
			)
		);
	}

	/**
	 * AJAX handler: Save custom fields.
	 */
	public function ajax_save_custom_fields() {
		WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Inicio' );

		check_ajax_referer( 'redsys_express_custom_fields_nonce', 'nonce' );

		$fields_data = array();
		if ( isset( $_POST['fields'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_fields = wp_unslash( $_POST['fields'] );
			WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - raw_fields type: ' . gettype( $raw_fields ) );
			if ( is_string( $raw_fields ) ) {
				$decoded = json_decode( $raw_fields, true );
				if ( is_array( $decoded ) ) {
					$fields_data = array_map( 'sanitize_text_field', $decoded );
				}
			} elseif ( is_array( $raw_fields ) ) {
				$fields_data = array_map( 'sanitize_text_field', $raw_fields );
			}
		}

		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;

		WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - fields_data: ' . print_r( $fields_data, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - order_id: ' . $order_id );

		if ( empty( $fields_data ) ) {
			WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - No fields data' );
			wp_send_json_error( __( 'No se han proporcionado datos de campos.', 'woocommerce-redsys' ) );
		}

		// Validate required fields against the same merged set of Blocks-API and
		// classic-filter fields the user actually saw in the modal. The
		// `$context` parameter is kept only for backwards-compat logging.
		$custom_fields = $this->get_all_custom_fields();
		$errors        = array();

		foreach ( $custom_fields as $field_key => $field ) {
			if ( ! empty( $field['required'] ) ) {
				if ( ! isset( $fields_data[ $field_key ] ) || '' === trim( $fields_data[ $field_key ] ) ) {
					$errors[ $field_key ] = sprintf(
						/* translators: %s: Field label */
						__( '%s es obligatorio.', 'woocommerce-redsys' ),
						$field['label']
					);
				}
			}
		}

		if ( ! empty( $errors ) ) {
			WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Validation errors: ' . print_r( $errors, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			wp_send_json_error( array( 'errors' => $errors ) );
		}

		// Store in session for later use.
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'redsys_express_custom_fields', $fields_data );
			WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Saved to session' );

			// Bridge Autonomos user type immediately to session for IRPF calculation.
			// This ensures the correct user type is available before any calculate_totals() call.
			// Check both classic key (billing_user_type) and Blocks key (autonomos/billing_user_type).
			$user_type_value = '';
			if ( isset( $fields_data['billing_user_type'] ) ) {
				$user_type_value = $fields_data['billing_user_type'];
			} elseif ( isset( $fields_data['autonomos/billing_user_type'] ) ) {
				$user_type_value = $fields_data['autonomos/billing_user_type'];
			}
			if ( ! empty( $user_type_value ) ) {
				WC()->session->set( 'autonomos_user_type', sanitize_text_field( $user_type_value ) );
				// Also set in $_POST so autonomos_custom_surcharge() can detect it during calculate_totals().
				$_POST['billing_user_type'] = sanitize_text_field( $user_type_value );
				WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Set autonomos_user_type in session AND $_POST: ' . $user_type_value );
				if ( function_exists( 'autonomos_save_user_type_to_session' ) ) {
					autonomos_save_user_type_to_session( $user_type_value );
				}
			}
		}

		// If order exists, save to order meta.
		if ( $order_id > 0 ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				foreach ( $fields_data as $key => $value ) {
					// Don't add _ prefix for fields with / (Blocks fields) or that already have _.
					if ( strpos( $key, '_' ) === 0 || strpos( $key, '/' ) !== false ) {
						$meta_key = $key;
					} else {
						$meta_key = '_' . $key;
					}
					$order->update_meta_data( $meta_key, sanitize_text_field( $value ) );
					WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Saved meta: ' . $meta_key . ' = ' . $value );
				}
				$order->save();
				WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Order saved' );
			}
		}

		// Recalculate cart totals so IRPF is applied correctly.
		$new_total = null;
		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() ) {
			WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Cart total BEFORE recalc: ' . WC()->cart->get_total( 'edit' ) );
			WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Session autonomos_user_type: ' . ( WC()->session ? WC()->session->get( 'autonomos_user_type', '(not set)' ) : '(no session)' ) );

			WC()->cart->calculate_totals();

			$new_total = (float) WC()->cart->get_total( 'edit' );

			WCRed()->log( 'redsys-express', 'DEBUG ajax_save_custom_fields - Cart total AFTER recalc: ' . $new_total );

			// Autonomos' surcharge filter skips when checkout uses Blocks.
			// Apply IRPF fallback if it was not applied by Autonomos.
			$new_total = $this->maybe_apply_irpf_fallback( $new_total );
		}

		$response = array(
			'message' => __( 'Campos guardados correctamente.', 'woocommerce-redsys' ),
		);

		if ( null !== $new_total ) {
			$response['new_total'] = number_format( (float) $new_total, 2, '.', '' );
		}

		wp_send_json_success( $response );
	}

	/**
	 * Apply IRPF fallback when Autonomos surcharge is skipped.
	 *
	 * Autonomos' autonomos_custom_surcharge() skips when the checkout page uses
	 * WooCommerce Blocks (is_checkout_block_page returns true), even during
	 * admin-ajax.php requests. This method detects that and calculates IRPF.
	 *
	 * @param float $total Current cart total.
	 * @return float Adjusted total.
	 */
	private function maybe_apply_irpf_fallback( $total ) {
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
			WCRed()->log( 'redsys-express', 'maybe_apply_irpf_fallback: Applied IRPF -' . $irpf_amount . ', adjusted total: ' . $total );
		}

		return $total;
	}

	/**
	 * Get saved custom fields from session.
	 *
	 * @return array
	 */
	public function get_saved_fields() {
		if ( function_exists( 'WC' ) && WC()->session ) {
			$saved = WC()->session->get( 'redsys_express_custom_fields', array() );
			return is_array( $saved ) ? $saved : array();
		}
		return array();
	}

	/**
	 * Save custom fields to order.
	 *
	 * @param int $order_id Order ID.
	 */
	public function save_fields_to_order( $order_id ) {
		$saved_fields = $this->get_saved_fields();

		if ( empty( $saved_fields ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		foreach ( $saved_fields as $key => $value ) {
			$meta_key = strpos( $key, '_' ) === 0 ? $key : '_' . $key;
			$order->update_meta_data( $meta_key, sanitize_text_field( $value ) );
		}
		$order->save();

		// Clear session data.
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'redsys_express_custom_fields', null );
		}
	}

	/**
	 * Clear saved fields from session.
	 */
	public function clear_saved_fields() {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'redsys_express_custom_fields', null );
		}
	}

	/**
	 * Save Express custom fields to order in both classic and Blocks formats.
	 *
	 * This ensures compatibility with plugins that read fields in either format.
	 * Classic format: _billing_user_type
	 * Blocks format:  _wc_billing/autonomos/billing_user_type
	 *
	 * Also fires woocommerce_set_additional_field_value for each field so that
	 * third-party plugins (Autonomos, etc.) can react to field changes.
	 *
	 * @param WC_Order $order      Order object.
	 * @param string   $log_channel Log channel name for debugging.
	 * @return bool True if fields were saved, false otherwise.
	 */
	public function save_express_fields_to_order( $order, $log_channel = 'redsys-express' ) {
		$express_fields = $this->get_saved_fields();

		if ( empty( $express_fields ) ) {
			return false;
		}

		WCRed()->log( $log_channel, 'Saving Express custom fields to order #' . $order->get_id() . ': ' . print_r( $express_fields, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r

		// Get Blocks custom fields definitions to find the mapping between classic and Blocks keys.
		$blocks_fields_defs  = $this->get_custom_fields( 'blocks' );
		$classic_fields_defs = $this->get_custom_fields( 'classic' );

		// Collect Blocks field IDs that we set, to fire woocommerce_set_additional_field_value later.
		$blocks_fields_to_notify = array();

		foreach ( $express_fields as $key => $value ) {
			$sanitized_value = sanitize_text_field( $value );

			if ( strpos( $key, '/' ) !== false ) {
				// ----- Blocks key (e.g., autonomos/billing_user_type) -----

				// 1. Save with original Blocks key.
				$order->update_meta_data( $key, $sanitized_value );

				// 2. Save with WC Blocks prefix (_wc_billing/, _wc_shipping/, _wc_other/).
				$fieldset = isset( $blocks_fields_defs[ $key ]['fieldset'] ) ? $blocks_fields_defs[ $key ]['fieldset'] : 'contact';

				$group = 'other';
				if ( 'address' === $fieldset || strpos( $key, 'billing' ) !== false ) {
					$order->update_meta_data( '_wc_billing/' . $key, $sanitized_value );
					$order->update_meta_data( '_wc_shipping/' . $key, $sanitized_value );
					$group = 'billing';
				} elseif ( strpos( $key, 'shipping' ) !== false ) {
					$order->update_meta_data( '_wc_shipping/' . $key, $sanitized_value );
					$group = 'shipping';
				} else {
					$order->update_meta_data( '_wc_other/' . $key, $sanitized_value );
				}

				// 3. Save classic format: extract the part after the namespace.
				$parts        = explode( '/', $key );
				$classic_key  = end( $parts );
				$classic_meta = strpos( $classic_key, '_' ) === 0 ? $classic_key : '_' . $classic_key;
				$order->update_meta_data( $classic_meta, $sanitized_value );

				// Queue for woocommerce_set_additional_field_value notification.
				$blocks_fields_to_notify[] = array(
					'key'   => $key,
					'value' => $sanitized_value,
					'group' => $group,
				);

			} else {
				// ----- Classic key (e.g., billing_user_type) -----

				// 1. Save with _ prefix (standard WooCommerce checkout format).
				$meta_key = strpos( $key, '_' ) === 0 ? $key : '_' . $key;
				$order->update_meta_data( $meta_key, $sanitized_value );

				// 2. Save with original key for backwards compatibility.
				$order->update_meta_data( $key, $sanitized_value );

				// 3. Find matching Blocks registration and save with Blocks prefix.
				foreach ( $blocks_fields_defs as $blocks_key => $blocks_field ) {
					// Match: Blocks key ends with the classic key (e.g., autonomos/billing_user_type ends with billing_user_type).
					if ( strpos( $blocks_key, '/' ) !== false ) {
						$parts         = explode( '/', $blocks_key );
						$blocks_suffix = end( $parts );
						if ( $blocks_suffix === $key ) {
							$fieldset = isset( $blocks_field['fieldset'] ) ? $blocks_field['fieldset'] : 'contact';

							$group = 'other';
							if ( 'address' === $fieldset || strpos( $blocks_key, 'billing' ) !== false ) {
								$order->update_meta_data( '_wc_billing/' . $blocks_key, $sanitized_value );
								$order->update_meta_data( '_wc_shipping/' . $blocks_key, $sanitized_value );
								$group = 'billing';
							} elseif ( strpos( $blocks_key, 'shipping' ) !== false ) {
								$order->update_meta_data( '_wc_shipping/' . $blocks_key, $sanitized_value );
								$group = 'shipping';
							} else {
								$order->update_meta_data( '_wc_other/' . $blocks_key, $sanitized_value );
							}

							// Queue for woocommerce_set_additional_field_value notification.
							$blocks_fields_to_notify[] = array(
								'key'   => $blocks_key,
								'value' => $sanitized_value,
								'group' => $group,
							);

							WCRed()->log( $log_channel, 'Mapped classic key "' . $key . '" to Blocks key "' . $blocks_key . '"' );
							break;
						}
					}
				}
			}
		}

		// Save meta to database before firing hooks (hooks may need to read from DB).
		$order->save();

		// Fire woocommerce_set_additional_field_value for each Blocks field.
		// This triggers backward compatibility hooks in plugins like Autonomos
		// (e.g., saving _billing_user_dni, _billing_user_type from Blocks keys).
		foreach ( $blocks_fields_to_notify as $field_info ) {
			/**
			 * Fires when an additional checkout field value is set.
			 *
			 * This replicates the hook that WooCommerce Blocks fires when persisting
			 * additional checkout field values, ensuring third-party plugins can react.
			 *
			 * @param string  $key      The field key (e.g., autonomos/billing_user_dni).
			 * @param string  $value    The field value.
			 * @param string  $group    The field group (billing, shipping, other).
			 * @param WC_Order $order   The order object.
			 */
			do_action( 'woocommerce_set_additional_field_value', $field_info['key'], $field_info['value'], $field_info['group'], $order );
			WCRed()->log( $log_channel, 'Fired woocommerce_set_additional_field_value for "' . $field_info['key'] . '" (group: ' . $field_info['group'] . ')' );
		}

		// Save again after hooks may have added additional meta (e.g., backward compatibility saves).
		$order->save();

		// Save to user meta for logged-in users (replicates what normal checkout does).
		if ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
			foreach ( $express_fields as $key => $value ) {
				$sanitized_value = sanitize_text_field( $value );

				if ( strpos( $key, '/' ) !== false ) {
					// Blocks key: extract classic key part for user meta.
					$parts       = explode( '/', $key );
					$classic_key = end( $parts );
				} else {
					$classic_key = $key;
				}

				// Save to user meta (e.g., billing_user_dni, billing_user_type).
				update_user_meta( $user_id, $classic_key, $sanitized_value );
				WCRed()->log( $log_channel, 'Saved to user meta: ' . $classic_key . ' = ' . $sanitized_value . ' for user ' . $user_id );
			}
		}

		// Clear the session after saving.
		$this->clear_saved_fields();
		WCRed()->log( $log_channel, 'Express custom fields saved to order #' . $order->get_id() . ' and session cleared.' );

		return true;
	}
}

/**
 * Get the singleton instance.
 *
 * @return Redsys_Express_Custom_Fields
 */
function redsys_express_custom_fields() {
	return Redsys_Express_Custom_Fields::instance();
}

// Initialize.
add_action( 'woocommerce_init', 'redsys_express_custom_fields' );
