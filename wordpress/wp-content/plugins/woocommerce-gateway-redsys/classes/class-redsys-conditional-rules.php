<?php
/**
 * Redsys Conditional Rules
 *
 * Visual rule builder for dynamically changing Redsys payment parameters
 * (terminal, FUC, SHA256, transaction type, test mode) based on conditions
 * like product category, price range, currency, language, and user role.
 *
 * @package WooCommerce Redsys Gateway
 * @since 25.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Redsys_Conditional_Rules
 */
class Redsys_Conditional_Rules {

	const OPTION_KEY   = 'redsys_conditional_rules';
	const NONCE_ACTION = 'redsys_conditional_rules_save';

	/**
	 * Cached order context for the current request.
	 *
	 * @var array|null
	 */
	private static $cached_context = null;

	/**
	 * Filter-to-gateway mapping.
	 *
	 * @var array
	 */
	private static $filter_gateway_map = array(
		'redsys_modify_data_to_send'        => 'redsys',
		'insite_modify_data_to_send'        => 'insite',
		'bizum_modify_data_to_send'         => 'bizum',
		'bizumcheckout_modify_data_to_send' => 'bizumcheckout',
		'apple_modify_data_to_send'         => 'applepay',
		'gpay_modify_data_to_send'          => 'gpayredirection',
		'gpaycheckout_modify_data_to_send'  => 'googlepay',
		'masterpass_modify_data_to_send'    => 'masterpass',
		'paygold_modify_data_to_send'       => 'paygold',
		'banktransfer_modify_data_to_send'  => 'banktransfer',
		'directdebit_modify_data_to_send'   => 'directdebit',
	);

	/**
	 * Initialize the conditional rules system.
	 */
	public static function init() {
		// Register filter hooks on all gateways.
		foreach ( array_keys( self::$filter_gateway_map ) as $filter ) {
			add_filter( $filter, array( __CLASS__, 'apply_rules_for_filter' ), 10, 1 );
		}

		// Admin assets.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_redsys_search_rule_categories', array( __CLASS__, 'ajax_search_categories' ) );
		add_action( 'wp_ajax_redsys_search_rule_tags', array( __CLASS__, 'ajax_search_tags' ) );
	}

	// =========================================================================
	// Storage
	// =========================================================================

	/**
	 * Get all saved rules.
	 *
	 * @return array
	 */
	public static function get_rules() {
		$raw = get_option( self::OPTION_KEY, '' );
		if ( empty( $raw ) ) {
			return array();
		}
		$rules = json_decode( $raw, true );
		if ( ! is_array( $rules ) ) {
			return array();
		}
		return $rules;
	}

	/**
	 * Save rules to the database.
	 *
	 * @param array $rules The rules array.
	 * @return bool
	 */
	public static function save_rules( $rules ) {
		if ( ! is_array( $rules ) ) {
			return false;
		}
		return update_option( self::OPTION_KEY, wp_json_encode( $rules ), 'yes' );
	}

	// =========================================================================
	// Admin UI — Render
	// =========================================================================

	/**
	 * Render the rules builder custom field.
	 *
	 * @param array $value Field configuration from WooCommerce settings API.
	 */
	public static function render_rules_builder( $value ) {
		$rules = self::get_rules();
		?>
		<tr valign="top">
			<td colspan="2" class="redsys-rules-full-width">
				<div id="redsys-conditional-rules-app">
					<div class="redsys-rules-header">
						<div class="redsys-rules-header-left">
							<h3><?php esc_html_e( 'Conditional Rules', 'woocommerce-redsys' ); ?></h3>
							<p class="redsys-rules-description">
								<?php esc_html_e( 'Rules are evaluated in order (drag to reorder). The first matching rule wins.', 'woocommerce-redsys' ); ?>
							</p>
						</div>
						<button type="button" class="button button-primary" id="redsys-add-rule">
							<?php esc_html_e( '+ Add Rule', 'woocommerce-redsys' ); ?>
						</button>
					</div>
					<div id="redsys-rules-list" class="redsys-rules-list"></div>
					<div id="redsys-rules-empty" class="redsys-rules-empty" style="display:none;">
						<p><?php esc_html_e( 'No conditional rules created yet. Click "Add Rule" to create your first rule.', 'woocommerce-redsys' ); ?></p>
					</div>
					<input type="hidden" name="redsys_conditional_rules_data" id="redsys-conditional-rules-data" value="<?php echo esc_attr( wp_json_encode( $rules ) ); ?>">
					<input type="hidden" name="redsys_conditional_rules_nonce" value="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Enqueue admin scripts and styles for the conditional rules builder.
	 */
	public static function enqueue_admin_assets() {
		$screen = get_current_screen();
		if ( ! $screen || 'woocommerce_page_wc-settings' !== $screen->id ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$section = isset( $_GET['section'] ) ? sanitize_text_field( wp_unslash( $_GET['section'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

		if ( 'redsys_advanced' !== $tab || 'conditional_rules' !== $section ) {
			return;
		}

		wp_enqueue_style(
			'redsys-conditional-rules-css',
			REDSYS_PLUGIN_URL_P . 'assets/css/redsys-conditional-rules.css',
			array(),
			REDSYS_VERSION
		);

		wp_enqueue_script(
			'redsys-conditional-rules-js',
			REDSYS_PLUGIN_URL_P . 'assets/js/redsys-conditional-rules.min.js',
			array( 'jquery', 'jquery-ui-sortable', 'select2' ),
			REDSYS_VERSION,
			true
		);

		wp_localize_script( 'redsys-conditional-rules-js', 'redsysRulesData', array(
			'rules'          => self::get_rules(),
			'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( self::NONCE_ACTION ),
			'searchCatNonce' => wp_create_nonce( 'redsys_search_rule_categories' ),
			'searchTagNonce' => wp_create_nonce( 'redsys_search_rule_tags' ),
			'currencies'     => self::get_currencies_list(),
			'roles'          => self::get_roles_list(),
			'paymentMethods' => self::get_payment_methods_list(),
			'i18n'           => array(
				'addRule'          => __( '+ Add Rule', 'woocommerce-redsys' ),
				'deleteRule'       => __( 'Delete', 'woocommerce-redsys' ),
				'deleteConfirm'    => __( 'Are you sure you want to delete this rule?', 'woocommerce-redsys' ),
				'ruleName'         => __( 'New Rule', 'woocommerce-redsys' ),
				'enabled'          => __( 'Enabled', 'woocommerce-redsys' ),
				'applyTo'          => __( 'Apply to Payment Methods', 'woocommerce-redsys' ),
				'allMethods'       => __( 'All payment methods (leave empty)', 'woocommerce-redsys' ),
				'ifConditions'     => __( 'IF all of these conditions are met:', 'woocommerce-redsys' ),
				'thenActions'      => __( 'THEN change these settings:', 'woocommerce-redsys' ),
				'addCondition'     => __( '+ Add Condition', 'woocommerce-redsys' ),
				'selectCondition'  => __( 'Select condition...', 'woocommerce-redsys' ),
				'productCategory'  => __( 'Product Category', 'woocommerce-redsys' ),
				'productTag'       => __( 'Product Tag', 'woocommerce-redsys' ),
				'orderAmount'      => __( 'Order Amount', 'woocommerce-redsys' ),
				'currency'         => __( 'Currency', 'woocommerce-redsys' ),
				'language'         => __( 'Language', 'woocommerce-redsys' ),
				'userRole'         => __( 'User Role', 'woocommerce-redsys' ),
				'containsAny'     => __( 'contains any of', 'woocommerce-redsys' ),
				'containsAll'     => __( 'contains all of', 'woocommerce-redsys' ),
				'notContains'     => __( 'does not contain', 'woocommerce-redsys' ),
				'is'              => __( 'is', 'woocommerce-redsys' ),
				'isNot'           => __( 'is not', 'woocommerce-redsys' ),
				'greaterThan'     => __( 'is greater than', 'woocommerce-redsys' ),
				'lessThan'        => __( 'is less than', 'woocommerce-redsys' ),
				'between'         => __( 'is between', 'woocommerce-redsys' ),
				'equalTo'         => __( 'is equal to', 'woocommerce-redsys' ),
				'and'             => __( 'and', 'woocommerce-redsys' ),
				'terminal'           => __( 'Terminal Number', 'woocommerce-redsys' ),
				'merchantCode'       => __( 'Merchant Code (FUC)', 'woocommerce-redsys' ),
				'sha256'             => __( 'SHA256 Secret Key', 'woocommerce-redsys' ),
				'transactionType'    => __( 'Transaction Type', 'woocommerce-redsys' ),
				'testMode'           => __( 'Test Mode', 'woocommerce-redsys' ),
				'notifyUrl'          => __( 'Notification URL', 'woocommerce-redsys' ),
				'returnUrl'          => __( 'Return URL (cancel)', 'woocommerce-redsys' ),
				'gatewayLanguage'    => __( 'Gateway Language', 'woocommerce-redsys' ),
				'currencyAction'     => __( 'Currency Code (Redsys)', 'woocommerce-redsys' ),
				'urlOk'              => __( 'Success URL', 'woocommerce-redsys' ),
				'productDescription' => __( 'Product Description', 'woocommerce-redsys' ),
				'merchantName'       => __( 'Commerce Name', 'woocommerce-redsys' ),
				'noChange'           => __( 'No change', 'woocommerce-redsys' ),
				'payment'            => __( 'Payment (0)', 'woocommerce-redsys' ),
				'preauth'            => __( 'Preauthorization (1)', 'woocommerce-redsys' ),
				'yes'                => __( 'Enabled', 'woocommerce-redsys' ),
				'no'                 => __( 'Disabled', 'woocommerce-redsys' ),
				'leaveEmpty'         => __( 'Leave empty for no change', 'woocommerce-redsys' ),
				'searchCategories' => __( 'Search categories...', 'woocommerce-redsys' ),
				'searchTags'      => __( 'Search tags...', 'woocommerce-redsys' ),
				'noConditions'    => __( 'No conditions added. This rule will always match.', 'woocommerce-redsys' ),
				'ruleAlwaysMatch' => __( 'Warning: A rule without conditions will always match and stop evaluation of subsequent rules.', 'woocommerce-redsys' ),
			),
		) );
	}

	// =========================================================================
	// Admin — Save
	// =========================================================================

	/**
	 * Handle saving rules from the settings form.
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$nonce = isset( $_POST['redsys_conditional_rules_nonce'] ) ? wp_unslash( $_POST['redsys_conditional_rules_nonce'] ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_data = isset( $_POST['redsys_conditional_rules_data'] ) ? wp_unslash( $_POST['redsys_conditional_rules_data'] ) : '[]';
		$rules    = json_decode( $raw_data, true );

		if ( ! is_array( $rules ) ) {
			$rules = array();
		}

		$sanitized_rules = self::sanitize_rules( $rules );
		self::save_rules( $sanitized_rules );
	}

	/**
	 * Sanitize the rules array.
	 *
	 * @param array $rules Raw rules from POST.
	 * @return array Sanitized rules.
	 */
	private static function sanitize_rules( $rules ) {
		$sanitized = array();
		$priority  = 1;

		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}

			$clean_rule = array(
				'id'              => isset( $rule['id'] ) ? sanitize_text_field( $rule['id'] ) : 'rule_' . time() . '_' . wp_rand( 1000, 9999 ),
				'name'            => isset( $rule['name'] ) ? sanitize_text_field( $rule['name'] ) : '',
				'enabled'         => isset( $rule['enabled'] ) ? (bool) $rule['enabled'] : true,
				'priority'        => $priority,
				'payment_methods' => array(),
				'conditions'      => array(),
				'actions'         => array(
					'DSMerchantTerminal'  => null,
					'customer'            => null,
					'secretsha256'        => null,
					'transaction_type'    => null,
					'testmode'            => null,
					'final_notify_url'    => null,
					'returnfromredsys'    => null,
					'gatewaylanguage'     => null,
					'currency'            => null,
					'url_ok'              => null,
					'product_description' => null,
					'merchant_name'       => null,
				),
			);

			// Sanitize payment methods.
			if ( ! empty( $rule['payment_methods'] ) && is_array( $rule['payment_methods'] ) ) {
				$valid_methods = array_keys( self::$filter_gateway_map );
				// Add gateway IDs (values of the map).
				$valid_gateways = array_values( self::$filter_gateway_map );
				$all_valid      = array_merge( $valid_methods, $valid_gateways );
				foreach ( $rule['payment_methods'] as $method ) {
					$method = sanitize_text_field( $method );
					if ( in_array( $method, $all_valid, true ) ) {
						$clean_rule['payment_methods'][] = $method;
					}
				}
			}

			// Sanitize conditions.
			if ( ! empty( $rule['conditions'] ) && is_array( $rule['conditions'] ) ) {
				foreach ( $rule['conditions'] as $condition ) {
					$clean_condition = self::sanitize_condition( $condition );
					if ( $clean_condition ) {
						$clean_rule['conditions'][] = $clean_condition;
					}
				}
			}

			// Sanitize actions.
			if ( ! empty( $rule['actions'] ) && is_array( $rule['actions'] ) ) {
				$actions = $rule['actions'];
				// Text fields — sanitize_text_field for short values.
				$text_fields = array( 'DSMerchantTerminal', 'customer', 'secretsha256', 'gatewaylanguage', 'currency', 'merchant_name' );
				foreach ( $text_fields as $field ) {
					if ( ! empty( $actions[ $field ] ) ) {
						$clean_rule['actions'][ $field ] = sanitize_text_field( $actions[ $field ] );
					}
				}

				// URL fields — esc_url_raw for URLs.
				$url_fields = array( 'final_notify_url', 'returnfromredsys', 'url_ok' );
				foreach ( $url_fields as $field ) {
					if ( ! empty( $actions[ $field ] ) ) {
						$clean_rule['actions'][ $field ] = esc_url_raw( $actions[ $field ] );
					}
				}

				// Free text field — sanitize_textarea_field for description.
				if ( ! empty( $actions['product_description'] ) ) {
					$clean_rule['actions']['product_description'] = sanitize_textarea_field( $actions['product_description'] );
				}

				// Select fields with restricted values.
				if ( isset( $actions['transaction_type'] ) && '' !== $actions['transaction_type'] ) {
					$clean_rule['actions']['transaction_type'] = in_array( $actions['transaction_type'], array( '0', '1' ), true ) ? $actions['transaction_type'] : null;
				}
				if ( isset( $actions['testmode'] ) && '' !== $actions['testmode'] ) {
					$clean_rule['actions']['testmode'] = in_array( $actions['testmode'], array( 'yes', 'no' ), true ) ? $actions['testmode'] : null;
				}
			}

			$sanitized[] = $clean_rule;
			++$priority;
		}

		return $sanitized;
	}

	/**
	 * Sanitize a single condition.
	 *
	 * @param array $condition Raw condition.
	 * @return array|null Sanitized condition or null if invalid.
	 */
	private static function sanitize_condition( $condition ) {
		if ( ! is_array( $condition ) || empty( $condition['type'] ) ) {
			return null;
		}

		$valid_types = array( 'product_category', 'product_tag', 'amount', 'currency', 'language', 'user_role' );
		$type        = sanitize_text_field( $condition['type'] );

		if ( ! in_array( $type, $valid_types, true ) ) {
			return null;
		}

		$operator = isset( $condition['operator'] ) ? sanitize_text_field( $condition['operator'] ) : '';
		$value    = isset( $condition['value'] ) ? $condition['value'] : '';
		$value2   = isset( $condition['value2'] ) ? sanitize_text_field( $condition['value2'] ) : '';

		// Validate operators per type.
		$valid_operators = self::get_valid_operators( $type );
		if ( ! in_array( $operator, $valid_operators, true ) ) {
			return null;
		}

		// Sanitize value based on type.
		switch ( $type ) {
			case 'product_category':
			case 'product_tag':
				if ( is_array( $value ) ) {
					$value = array_map( 'absint', $value );
					$value = array_filter( $value );
				} else {
					$value = array();
				}
				if ( empty( $value ) ) {
					return null;
				}
				break;

			case 'amount':
				$value  = sanitize_text_field( $value );
				$value2 = sanitize_text_field( $value2 );
				if ( '' === $value ) {
					return null;
				}
				break;

			case 'currency':
			case 'language':
				$value = sanitize_text_field( $value );
				if ( '' === $value ) {
					return null;
				}
				break;

			case 'user_role':
				if ( is_array( $value ) ) {
					$value = array_map( 'sanitize_text_field', $value );
					$value = array_filter( $value );
				} else {
					$value = array( sanitize_text_field( $value ) );
					$value = array_filter( $value );
				}
				if ( empty( $value ) ) {
					return null;
				}
				break;
		}

		$clean = array(
			'type'     => $type,
			'operator' => $operator,
			'value'    => $value,
		);

		if ( 'amount' === $type && 'between' === $operator ) {
			$clean['value2'] = $value2;
		}

		return $clean;
	}

	/**
	 * Get valid operators for a condition type.
	 *
	 * @param string $type Condition type.
	 * @return array Valid operators.
	 */
	private static function get_valid_operators( $type ) {
		switch ( $type ) {
			case 'product_category':
			case 'product_tag':
				return array( 'contains_any', 'contains_all', 'not_contains' );
			case 'amount':
				return array( 'greater_than', 'less_than', 'between', 'equal' );
			case 'currency':
			case 'language':
				return array( 'is', 'is_not' );
			case 'user_role':
				return array( 'is', 'is_not' );
			default:
				return array();
		}
	}

	// =========================================================================
	// AJAX Handlers
	// =========================================================================

	/**
	 * AJAX handler for searching product categories.
	 */
	public static function ajax_search_categories() {
		check_ajax_referer( 'redsys_search_rule_categories', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error();
		}

		$term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';

		$categories = get_terms( array(
			'taxonomy'   => 'product_cat',
			'search'     => $term,
			'hide_empty' => false,
			'number'     => 20,
			'fields'     => 'id=>name',
		) );

		$results = array();
		if ( ! is_wp_error( $categories ) ) {
			foreach ( $categories as $id => $name ) {
				$results[] = array(
					'id'   => $id,
					'text' => $name,
				);
			}
		}

		wp_send_json( array( 'results' => $results ) );
	}

	/**
	 * AJAX handler for searching product tags.
	 */
	public static function ajax_search_tags() {
		check_ajax_referer( 'redsys_search_rule_tags', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error();
		}

		$term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';

		$tags = get_terms( array(
			'taxonomy'   => 'product_tag',
			'search'     => $term,
			'hide_empty' => false,
			'number'     => 20,
			'fields'     => 'id=>name',
		) );

		$results = array();
		if ( ! is_wp_error( $tags ) ) {
			foreach ( $tags as $id => $name ) {
				$results[] = array(
					'id'   => $id,
					'text' => $name,
				);
			}
		}

		wp_send_json( array( 'results' => $results ) );
	}

	// =========================================================================
	// Helper lists for admin UI
	// =========================================================================

	/**
	 * Get currencies list for the UI.
	 *
	 * @return array
	 */
	private static function get_currencies_list() {
		$currencies = get_woocommerce_currencies();
		$list       = array();
		foreach ( $currencies as $code => $name ) {
			$list[] = array(
				'code' => $code,
				'name' => $name . ' (' . $code . ')',
			);
		}
		return $list;
	}

	/**
	 * Get WordPress roles for the UI.
	 *
	 * @return array
	 */
	private static function get_roles_list() {
		$roles = wp_roles()->get_names();
		$list  = array();
		foreach ( $roles as $slug => $name ) {
			$list[] = array(
				'slug' => $slug,
				'name' => translate_user_role( $name ),
			);
		}
		return $list;
	}

	/**
	 * Get payment methods list for the UI.
	 *
	 * @return array
	 */
	public static function get_payment_methods_list() {
		return array(
			array(
				'id'   => 'redsys',
				'name' => __( 'Redsys (Redirection)', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'insite',
				'name' => __( 'InSite / Pay with card', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'bizum',
				'name' => __( 'Bizum (Redirection)', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'bizumcheckout',
				'name' => __( 'Bizum (Checkout)', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'applepay',
				'name' => __( 'Apple Pay', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'googlepay',
				'name' => __( 'Google Pay (Checkout)', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'gpayredirection',
				'name' => __( 'Google Pay (Redirection)', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'masterpass',
				'name' => __( 'MasterPass', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'paygold',
				'name' => __( 'PayGold', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'banktransfer',
				'name' => __( 'Bank Transfer', 'woocommerce-redsys' ),
			),
			array(
				'id'   => 'directdebit',
				'name' => __( 'Direct Debit', 'woocommerce-redsys' ),
			),
		);
	}

	// =========================================================================
	// Rule Evaluation Engine
	// =========================================================================

	/**
	 * Entry point for filter hooks. Uses current_filter() to identify the gateway.
	 *
	 * @param array $data_send Payment data array.
	 * @return array Modified or unchanged payment data.
	 */
	public static function apply_rules_for_filter( $data_send ) {
		return self::apply_rules( $data_send, current_filter() );
	}

	/**
	 * Apply conditional rules to payment data.
	 *
	 * @param array  $data_send   Payment data array.
	 * @param string $filter_name The filter name that triggered this call.
	 * @return array Modified or unchanged payment data.
	 */
	public static function apply_rules( $data_send, $filter_name ) {
		$rules = self::get_rules();
		if ( empty( $rules ) ) {
			return $data_send;
		}

		$context        = self::get_order_context( $data_send );
		$current_gateway = isset( self::$filter_gateway_map[ $filter_name ] ) ? self::$filter_gateway_map[ $filter_name ] : '';

		// Sort by priority ascending.
		usort( $rules, function ( $a, $b ) {
			$pa = isset( $a['priority'] ) ? (int) $a['priority'] : 999;
			$pb = isset( $b['priority'] ) ? (int) $b['priority'] : 999;
			return $pa - $pb;
		} );

		foreach ( $rules as $rule ) {
			// Skip disabled rules.
			if ( empty( $rule['enabled'] ) ) {
				continue;
			}

			// Check payment method scope.
			if ( ! empty( $rule['payment_methods'] ) && ! empty( $current_gateway ) ) {
				if ( ! in_array( $current_gateway, $rule['payment_methods'], true ) ) {
					continue;
				}
			}

			// Evaluate all conditions (AND logic).
			if ( self::evaluate_rule( $rule, $context ) ) {
				// First match wins — apply actions.
				$data_send = self::apply_actions( $data_send, $rule['actions'] );

				if ( function_exists( 'WCRed' ) ) {
					$rule_name = isset( $rule['name'] ) ? $rule['name'] : $rule['id'];
					WCRed()->log( 'redsys', 'Conditional rule matched: "' . $rule_name . '" (filter: ' . $filter_name . ')' );
				}

				return $data_send;
			}
		}

		return $data_send;
	}

	/**
	 * Apply a rule's actions to payment data.
	 *
	 * @param array $data_send Payment data.
	 * @param array $actions   Rule actions.
	 * @return array Modified payment data.
	 */
	private static function apply_actions( $data_send, $actions ) {
		if ( ! is_array( $actions ) ) {
			return $data_send;
		}

		// String fields: override if not empty.
		$string_fields = array(
			'DSMerchantTerminal',
			'customer',
			'secretsha256',
			'final_notify_url',
			'returnfromredsys',
			'gatewaylanguage',
			'url_ok',
			'product_description',
			'merchant_name',
		);
		foreach ( $string_fields as $field ) {
			if ( ! empty( $actions[ $field ] ) ) {
				$data_send[ $field ] = $actions[ $field ];
			}
		}

		// Currency: convert alphabetic code (EUR, USD) to numeric code (978, 840) if needed.
		if ( ! empty( $actions['currency'] ) ) {
			$currency_value = $actions['currency'];

			// If value is alphabetic (e.g., "EUR", "USD"), convert to numeric.
			if ( ! is_numeric( $currency_value ) && function_exists( 'WCRed' ) ) {
				$currency_codes = WCRed()->get_currencies();
				$currency_upper = strtoupper( $currency_value );

				if ( isset( $currency_codes[ $currency_upper ] ) ) {
					// Convert alphabetic to numeric (EUR → 978).
					$data_send['currency'] = $currency_codes[ $currency_upper ];
				} else {
					// Not found in currency list, use as-is.
					$data_send['currency'] = $currency_value;
				}
			} else {
				// Already numeric or WCRed not available, use as-is.
				$data_send['currency'] = $currency_value;
			}
		}

		// Select fields: override if explicitly set (not null, not empty string).
		if ( isset( $actions['transaction_type'] ) && null !== $actions['transaction_type'] && '' !== $actions['transaction_type'] ) {
			$data_send['transaction_type'] = $actions['transaction_type'];
		}
		if ( isset( $actions['testmode'] ) && null !== $actions['testmode'] && '' !== $actions['testmode'] ) {
			$data_send['testmode'] = $actions['testmode'];
		}

		return $data_send;
	}

	/**
	 * Evaluate all conditions in a rule (AND logic).
	 *
	 * @param array $rule    The rule to evaluate.
	 * @param array $context The order context.
	 * @return bool True if all conditions pass (or no conditions).
	 */
	private static function evaluate_rule( $rule, $context ) {
		if ( empty( $rule['conditions'] ) || ! is_array( $rule['conditions'] ) ) {
			// A rule with no conditions always matches.
			return true;
		}

		foreach ( $rule['conditions'] as $condition ) {
			if ( ! self::evaluate_condition( $condition, $context ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Evaluate a single condition against the order context.
	 *
	 * @param array $condition The condition to evaluate.
	 * @param array $context   The order context.
	 * @return bool
	 */
	private static function evaluate_condition( $condition, $context ) {
		if ( ! is_array( $condition ) || empty( $condition['type'] ) ) {
			return false;
		}

		switch ( $condition['type'] ) {
			case 'product_category':
				return self::evaluate_product_category( $condition, $context );
			case 'product_tag':
				return self::evaluate_product_tag( $condition, $context );
			case 'amount':
				return self::evaluate_amount( $condition, $context );
			case 'currency':
				return self::evaluate_currency( $condition, $context );
			case 'language':
				return self::evaluate_language( $condition, $context );
			case 'user_role':
				return self::evaluate_user_role( $condition, $context );
			default:
				return false;
		}
	}

	// =========================================================================
	// Condition Evaluators
	// =========================================================================

	/**
	 * Evaluate product category condition.
	 *
	 * @param array $condition Condition data.
	 * @param array $context   Order context.
	 * @return bool
	 */
	private static function evaluate_product_category( $condition, $context ) {
		$cart_categories = isset( $context['product_categories'] ) ? $context['product_categories'] : array();
		$rule_categories = isset( $condition['value'] ) ? (array) $condition['value'] : array();
		$rule_categories = array_map( 'intval', $rule_categories );

		if ( empty( $rule_categories ) ) {
			return false;
		}

		$intersection = array_intersect( $cart_categories, $rule_categories );

		switch ( $condition['operator'] ) {
			case 'contains_any':
				return ! empty( $intersection );
			case 'contains_all':
				return count( $intersection ) === count( $rule_categories );
			case 'not_contains':
				return empty( $intersection );
			default:
				return false;
		}
	}

	/**
	 * Evaluate product tag condition.
	 *
	 * @param array $condition Condition data.
	 * @param array $context   Order context.
	 * @return bool
	 */
	private static function evaluate_product_tag( $condition, $context ) {
		$cart_tags = isset( $context['product_tags'] ) ? $context['product_tags'] : array();
		$rule_tags = isset( $condition['value'] ) ? (array) $condition['value'] : array();
		$rule_tags = array_map( 'intval', $rule_tags );

		if ( empty( $rule_tags ) ) {
			return false;
		}

		$intersection = array_intersect( $cart_tags, $rule_tags );

		switch ( $condition['operator'] ) {
			case 'contains_any':
				return ! empty( $intersection );
			case 'contains_all':
				return count( $intersection ) === count( $rule_tags );
			case 'not_contains':
				return empty( $intersection );
			default:
				return false;
		}
	}

	/**
	 * Evaluate order amount condition.
	 * Amount values are in the store's currency format (e.g., "50.00" for 50 EUR).
	 *
	 * @param array $condition Condition data.
	 * @param array $context   Order context.
	 * @return bool
	 */
	private static function evaluate_amount( $condition, $context ) {
		$order_amount = isset( $context['amount'] ) ? floatval( $context['amount'] ) : 0;
		$rule_value   = isset( $condition['value'] ) ? floatval( $condition['value'] ) : 0;
		$rule_value2  = isset( $condition['value2'] ) ? floatval( $condition['value2'] ) : 0;

		switch ( $condition['operator'] ) {
			case 'greater_than':
				return $order_amount > $rule_value;
			case 'less_than':
				return $order_amount < $rule_value;
			case 'between':
				$min = min( $rule_value, $rule_value2 );
				$max = max( $rule_value, $rule_value2 );
				return $order_amount >= $min && $order_amount <= $max;
			case 'equal':
				return abs( $order_amount - $rule_value ) < 0.01;
			default:
				return false;
		}
	}

	/**
	 * Evaluate currency condition.
	 *
	 * @param array $condition Condition data.
	 * @param array $context   Order context.
	 * @return bool
	 */
	private static function evaluate_currency( $condition, $context ) {
		$current_currency = isset( $context['wc_currency'] ) ? strtoupper( $context['wc_currency'] ) : '';
		$rule_currency    = isset( $condition['value'] ) ? strtoupper( $condition['value'] ) : '';

		if ( empty( $rule_currency ) || empty( $current_currency ) ) {
			return false;
		}

		switch ( $condition['operator'] ) {
			case 'is':
				return $current_currency === $rule_currency;
			case 'is_not':
				return $current_currency !== $rule_currency;
			default:
				return false;
		}
	}

	/**
	 * Evaluate language condition.
	 * Supports WPML, Polylang, and fallback to WordPress locale.
	 *
	 * @param array $condition Condition data.
	 * @param array $context   Order context.
	 * @return bool
	 */
	private static function evaluate_language( $condition, $context ) {
		$current_language = isset( $context['language'] ) ? strtolower( $context['language'] ) : '';
		$rule_language    = isset( $condition['value'] ) ? strtolower( $condition['value'] ) : '';

		if ( empty( $rule_language ) || empty( $current_language ) ) {
			return false;
		}

		switch ( $condition['operator'] ) {
			case 'is':
				return $current_language === $rule_language;
			case 'is_not':
				return $current_language !== $rule_language;
			default:
				return false;
		}
	}

	/**
	 * Evaluate user role condition.
	 *
	 * @param array $condition Condition data.
	 * @param array $context   Order context.
	 * @return bool
	 */
	private static function evaluate_user_role( $condition, $context ) {
		$user_roles = isset( $context['user_roles'] ) ? $context['user_roles'] : array();
		$rule_roles = isset( $condition['value'] ) ? (array) $condition['value'] : array();

		if ( empty( $rule_roles ) ) {
			return false;
		}

		$intersection = array_intersect( $user_roles, $rule_roles );

		switch ( $condition['operator'] ) {
			case 'is':
				return ! empty( $intersection );
			case 'is_not':
				return empty( $intersection );
			default:
				return false;
		}
	}

	// =========================================================================
	// Context Builder
	// =========================================================================

	/**
	 * Build the order context from cart/order data.
	 * Cached per request to avoid rebuilding for multiple filter calls.
	 *
	 * @param array $data_send Payment data.
	 * @return array Order context.
	 */
	private static function get_order_context( $data_send ) {
		if ( null !== self::$cached_context ) {
			return self::$cached_context;
		}

		$context = array(
			'amount'             => 0,
			'wc_currency'        => '',
			'language'           => '',
			'user_roles'         => array(),
			'product_categories' => array(),
			'product_tags'       => array(),
		);

		// Amount: convert from Redsys format (cents without decimals) to float.
		if ( ! empty( $data_send['order_total_sign'] ) ) {
			// order_total_sign is in cents (e.g., "15000" for 150.00).
			$context['amount'] = floatval( $data_send['order_total_sign'] ) / 100;
		}

		// Currency: WooCommerce currency code.
		$context['wc_currency'] = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';

		// Language detection: WPML > Polylang > WordPress locale.
		if ( function_exists( 'icl_get_current_language' ) ) {
			$context['language'] = icl_get_current_language();
		} elseif ( function_exists( 'pll_current_language' ) ) {
			$context['language'] = pll_current_language();
		} else {
			$context['language'] = substr( get_locale(), 0, 2 );
		}

		// User roles.
		$user = wp_get_current_user();
		if ( $user && $user->ID ) {
			$context['user_roles'] = (array) $user->roles;
		} else {
			$context['user_roles'] = array( 'guest' );
		}

		// Product categories and tags from cart or order.
		$product_ids = self::get_product_ids_from_context();
		foreach ( $product_ids as $product_id ) {
			$cats = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $cats ) ) {
				$context['product_categories'] = array_merge( $context['product_categories'], $cats );
			}
			$tags = wp_get_post_terms( $product_id, 'product_tag', array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $tags ) ) {
				$context['product_tags'] = array_merge( $context['product_tags'], $tags );
			}
		}

		$context['product_categories'] = array_unique( array_map( 'intval', $context['product_categories'] ) );
		$context['product_tags']       = array_unique( array_map( 'intval', $context['product_tags'] ) );

		self::$cached_context = $context;
		return $context;
	}

	/**
	 * Get product IDs from the current cart or order being processed.
	 *
	 * @return array Product IDs.
	 */
	private static function get_product_ids_from_context() {
		$product_ids = array();

		// Try cart first.
		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( ! empty( $cart_item['product_id'] ) ) {
					$product_ids[] = (int) $cart_item['product_id'];
				}
			}
		}

		// If cart is empty, try to get from the order being processed.
		if ( empty( $product_ids ) ) {
			// Check for order_id in the current processing context.
			global $wp;
			$order_id = 0;

			if ( ! empty( $wp->query_vars['order-pay'] ) ) {
				$order_id = absint( $wp->query_vars['order-pay'] );
			}

			if ( $order_id ) {
				$order = wc_get_order( $order_id );
				if ( $order ) {
					foreach ( $order->get_items() as $item ) {
						$product_ids[] = (int) $item->get_product_id();
					}
				}
			}
		}

		return array_unique( $product_ids );
	}
}
