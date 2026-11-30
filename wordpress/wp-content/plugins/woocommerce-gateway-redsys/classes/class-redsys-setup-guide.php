<?php
/**
 * Redsys setup onboarding guide.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redsys setup guide.
 */
class Redsys_Setup_Guide {
	/**
	 * Current step.
	 *
	 * @var string
	 */
	private $step = '';

	/**
	 * Steps for the guide.
	 *
	 * @var array
	 */
	private $steps = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_page' ) );
		add_action( 'admin_init', array( $this, 'define_steps' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register hidden page for the setup guide.
	 */
	public function register_page() {
		$menu_slug = apply_filters( 'redsys_onboarding_menu_slug', 'redsys-onboarding' );
		if ( ! is_string( $menu_slug ) || '' === trim( $menu_slug ) ) {
			$menu_slug = 'redsys-onboarding';
		}

		add_submenu_page( '', __( 'Redsys Setup', 'woocommerce-redsys' ), __( 'Redsys Setup', 'woocommerce-redsys' ), 'manage_options', $menu_slug, array( $this, 'render' ) );
	}

	/**
	 * Prepare steps.
	 */
	public function define_steps() {
		$this->steps = array(
			'intro'    => array(
				'name'    => __( 'Introduction', 'woocommerce-redsys' ),
				'view'    => array( $this, 'step_intro' ),
				'handler' => array( $this, 'step_intro_save' ),
			),
			'gateways' => array(
				'name'    => __( 'Payment methods', 'woocommerce-redsys' ),
				'view'    => array( $this, 'step_gateways' ),
				'handler' => array( $this, 'step_gateways_save' ),
			),
			'basic'    => array(
				'name'    => __( 'Basic configuration', 'woocommerce-redsys' ),
				'view'    => array( $this, 'step_basic' ),
				'handler' => array( $this, 'step_basic_save' ),
			),
			'testmode' => array(
				'name'    => __( 'Test mode', 'woocommerce-redsys' ),
				'view'    => array( $this, 'step_testmode' ),
				'handler' => array( $this, 'step_testmode_save' ),
			),
			'debug'    => array(
				'name'    => __( 'Debug', 'woocommerce-redsys' ),
				'view'    => array( $this, 'step_debug' ),
				'handler' => array( $this, 'step_debug_save' ),
			),
			'finish'   => array(
				'name'    => __( 'Finished', 'woocommerce-redsys' ),
				'view'    => array( $this, 'step_finish' ),
				'handler' => '__return_false',
			),
		);
		$this->step  = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : 'intro'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Enqueue styles for the guide.
	 */
	public function enqueue_assets() {
		if ( isset( $_GET['page'] ) && 'redsys-onboarding' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_enqueue_style( 'redsys-onboarding', REDSYS_PLUGIN_URL_P . 'assets/css/redsys-onboarding.css', array(), REDSYS_VERSION );
		}
	}

	/**
	 * Output the guide wrapper.
	 */
	public function render() {
		if ( ! empty( $_POST['save_step'] ) && isset( $this->steps[ $this->step ]['handler'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			check_admin_referer( 'redsys_onboarding' );
			call_user_func( $this->steps[ $this->step ]['handler'] );
		}
		echo '<div class="redsys-onboarding">';
		$this->step_navigation();
		call_user_func( $this->steps[ $this->step ]['view'] );
		echo '</div>';
	}

	/**
	 * Display step navigation.
	 */
	private function step_navigation() {
		echo '<ol class="redsys-steps">';
		foreach ( $this->steps as $step_id => $step ) {
			$class = 'redsys-step';
			if ( $step_id === $this->step ) {
				$class .= ' redsys-step-active';
			}
			echo '<li class="' . esc_attr( $class ) . '">' . esc_html( $step['name'] ) . '</li>';
		}
		echo '</ol>';
	}

	/**
	 * Introduction step.
	 */
	public function step_intro() {
		?>
		<h1><?php esc_html_e( 'Welcome to the Redsys setup guide', 'woocommerce-redsys' ); ?></h1>
		<p><?php esc_html_e( 'This guide will help you configure Redsys payment methods.', 'woocommerce-redsys' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'redsys_onboarding' ); ?>
			<p class="redsys-onboarding-actions">
				<button class="button button-primary" name="save_step" value="1"><?php esc_html_e( 'Start', 'woocommerce-redsys' ); ?></button>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=redsys' ) ); ?>"><?php esc_html_e( 'Skip guide', 'woocommerce-redsys' ); ?></a>
			</p>
		</form>
		<?php
	}

	/**
	 * Save intro step and go to the gateways step.
	 */
	public function step_intro_save() {
		wp_safe_redirect( $this->next_step_link() );
		exit;
	}

	/**
	 * Gateways selection step.
	 */
	public function step_gateways() {
		$gateways = $this->get_redsys_gateways();
		?>
		<h1><?php esc_html_e( 'Select the payment methods you want to enable', 'woocommerce-redsys' ); ?></h1>
		<p><?php esc_html_e( 'Here you can enable all the methods you want to use. Keep in mind that before you can use these methods, they must be enabled on the terminal. These are not enabled by default in the terminal and you must request the bank to activate them.', 'woocommerce-redsys' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'redsys_onboarding' ); ?>
			<ul class="redsys-gateways">
				<?php foreach ( $gateways as $id => $data ) : ?>
					<li>
						<?php $field_id = 'redsys_gateway_' . sanitize_key( $id ); ?>
						<input type="checkbox" id="<?php echo esc_attr( $field_id ); ?>" name="redsys_gateways[]" value="<?php echo esc_attr( $id ); ?>" <?php checked( 'yes', $data['enabled'] ); ?> />
						<label for="<?php echo esc_attr( $field_id ); ?>">
							<?php echo esc_html( $data['title'] ); ?>
						</label>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="redsys-onboarding-actions">
				<a class="button" href="<?php echo esc_url( $this->previous_step_link() ); ?>"><?php esc_html_e( 'Back', 'woocommerce-redsys' ); ?></a>
				<button class="button button-primary" name="save_step" value="1"><?php esc_html_e( 'Continue', 'woocommerce-redsys' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Basic configuration step.
	 */
	public function step_basic() {
		?>
		<h1><?php esc_html_e( 'Basic configuration', 'woocommerce-redsys' ); ?></h1>
		<p><?php esc_html_e( 'These details are sent in the welcome email or can be found on the Redsys Channels website.', 'woocommerce-redsys' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'redsys_onboarding' ); ?>
			<table class="form-table">
				<tr>
					<th><label for="redsys_customer"><?php esc_html_e( 'FUC', 'woocommerce-redsys' ); ?></label></th>
					<td><input type="text" id="redsys_customer" name="redsys_customer" value="<?php echo esc_attr( $this->get_setting( 'customer' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="redsys_terminal"><?php esc_html_e( 'Terminal', 'woocommerce-redsys' ); ?></label></th>
					<td><input type="text" id="redsys_terminal" name="redsys_terminal" value="<?php echo esc_attr( $this->get_setting( 'terminal' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="redsys_sha256"><?php esc_html_e( 'SHA256', 'woocommerce-redsys' ); ?></label></th>
					<td><input type="text" id="redsys_sha256" name="redsys_sha256" value="<?php echo esc_attr( $this->get_setting( 'secretsha256' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="redsys_sha256_test"><?php esc_html_e( 'Test SHA256', 'woocommerce-redsys' ); ?></label></th>
					<td><input type="text" id="redsys_sha256_test" name="redsys_sha256_test" value="<?php echo esc_attr( $this->get_setting( 'customtestsha256' ) ); ?>" /></td>
				</tr>
			</table>
			<?php if ( WCRed()->is_gateway_enabled( 'paygold' ) ) : ?>
				<h2><?php esc_html_e( 'Paygold', 'woocommerce-redsys' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="paygold_customer"><?php esc_html_e( 'FUC', 'woocommerce-redsys' ); ?></label></th>
						<td><input type="text" id="paygold_customer" name="paygold_customer" value="<?php echo esc_attr( $this->get_setting( 'customer', 'paygold' ) ); ?>" /></td>
					</tr>
					<tr>
						<th><label for="paygold_terminal"><?php esc_html_e( 'Terminal', 'woocommerce-redsys' ); ?></label></th>
						<td><input type="text" id="paygold_terminal" name="paygold_terminal" value="<?php echo esc_attr( $this->get_setting( 'terminal', 'paygold' ) ); ?>" /></td>
					</tr>
					<tr>
						<th><label for="paygold_sha256"><?php esc_html_e( 'SHA256', 'woocommerce-redsys' ); ?></label></th>
						<td><input type="text" id="paygold_sha256" name="paygold_sha256" value="<?php echo esc_attr( $this->get_setting( 'secretsha256', 'paygold' ) ); ?>" /></td>
					</tr>
				</table>
			<?php endif; ?>
			<p class="redsys-onboarding-actions">
				<a class="button" href="<?php echo esc_url( $this->previous_step_link() ); ?>"><?php esc_html_e( 'Back', 'woocommerce-redsys' ); ?></a>
				<button class="button button-primary" name="save_step" value="1"><?php esc_html_e( 'Continue', 'woocommerce-redsys' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Save gateways step and go to basic configuration.
	 */
	public function step_gateways_save() {
		check_admin_referer( 'redsys_onboarding' );
		$selected = isset( $_POST['redsys_gateways'] ) ? array_map( 'sanitize_key', wp_unslash( (array) $_POST['redsys_gateways'] ) ) : array();
		$gateways = $this->get_redsys_gateways();
		foreach ( $gateways as $id => $data ) {
			$settings            = get_option( 'woocommerce_' . $id . '_settings', array() );
			$settings['enabled'] = in_array( $id, $selected, true ) ? 'yes' : 'no';
			update_option( 'woocommerce_' . $id . '_settings', $settings );
		}
		wp_safe_redirect( $this->next_step_link() );
		exit;
	}

	/**
	 * Save basic configuration and go to finish.
	 */
	public function step_basic_save() {
		check_admin_referer( 'redsys_onboarding' );

		$customer    = isset( $_POST['redsys_customer'] ) ? sanitize_text_field( wp_unslash( $_POST['redsys_customer'] ) ) : '';
		$terminal    = isset( $_POST['redsys_terminal'] ) ? sanitize_text_field( wp_unslash( $_POST['redsys_terminal'] ) ) : '';
		$sha256      = isset( $_POST['redsys_sha256'] ) ? sanitize_text_field( wp_unslash( $_POST['redsys_sha256'] ) ) : '';
		$sha256_test = isset( $_POST['redsys_sha256_test'] ) ? sanitize_text_field( wp_unslash( $_POST['redsys_sha256_test'] ) ) : '';
		$gateways    = array_keys( $this->get_redsys_gateways() );

		foreach ( $gateways as $id ) {
			if ( 'paygold' === $id ) {
				continue;
			}
			$settings                     = get_option( 'woocommerce_' . $id . '_settings', array() );
			$settings['customer']         = $customer;
			$settings['terminal']         = $terminal;
			$settings['secretsha256']     = $sha256;
			$settings['customtestsha256'] = $sha256_test;
			update_option( 'woocommerce_' . $id . '_settings', $settings );
		}

		if ( WCRed()->is_gateway_enabled( 'paygold' ) ) {
			$pg_customer = isset( $_POST['paygold_customer'] ) ? sanitize_text_field( wp_unslash( $_POST['paygold_customer'] ) ) : '';
			$pg_terminal = isset( $_POST['paygold_terminal'] ) ? sanitize_text_field( wp_unslash( $_POST['paygold_terminal'] ) ) : '';
			$pg_sha256   = isset( $_POST['paygold_sha256'] ) ? sanitize_text_field( wp_unslash( $_POST['paygold_sha256'] ) ) : '';

			$pg_settings                 = get_option( 'woocommerce_paygold_settings', array() );
			$pg_settings['customer']     = $pg_customer;
			$pg_settings['terminal']     = $pg_terminal;
			$pg_settings['secretsha256'] = $pg_sha256;
			update_option( 'woocommerce_paygold_settings', $pg_settings );
		}

		wp_safe_redirect( $this->next_step_link() );
		exit;
	}

	/**
	 * Test mode step.
	 */
	public function step_testmode() {
		?>
		<h1><?php esc_html_e( 'Test mode', 'woocommerce-redsys' ); ?></h1>
		<p><?php esc_html_e( 'Choose whether to enable test mode.', 'woocommerce-redsys' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'redsys_onboarding' ); ?>
			<ul class="redsys-gateways">
				<li>
					<input type="radio" id="redsys_testmode_yes" name="redsys_testmode" value="yes" />
					<label for="redsys_testmode_yes"><?php esc_html_e( 'Enable test mode', 'woocommerce-redsys' ); ?></label>
				</li>
				<li>
					<input type="radio" id="redsys_testmode_no" name="redsys_testmode" value="no" checked />
					<label for="redsys_testmode_no"><?php esc_html_e( 'Disable test mode', 'woocommerce-redsys' ); ?></label>
				</li>
			</ul>
			<p class="redsys-onboarding-actions">
				<a class="button" href="<?php echo esc_url( $this->previous_step_link() ); ?>"><?php esc_html_e( 'Back', 'woocommerce-redsys' ); ?></a>
				<button class="button button-primary" name="save_step" value="1"><?php esc_html_e( 'Continue', 'woocommerce-redsys' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Save test mode and go to debug step.
	 */
	public function step_testmode_save() {
		check_admin_referer( 'redsys_onboarding' );

		$testmode = ( isset( $_POST['redsys_testmode'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['redsys_testmode'] ) ) ) ? 'yes' : 'no';
		foreach ( array_keys( $this->get_redsys_gateways() ) as $id ) {
			$settings             = get_option( 'woocommerce_' . $id . '_settings', array() );
			$settings['testmode'] = $testmode;
			update_option( 'woocommerce_' . $id . '_settings', $settings );
		}
		wp_safe_redirect( $this->next_step_link() );
		exit;
	}

	/**
	 * Debug step.
	 */
	public function step_debug() {
		?>
		<h1><?php esc_html_e( 'Debug', 'woocommerce-redsys' ); ?></h1>
		<p><?php esc_html_e( 'Keeping the log enabled is recommended so that if there is any issue and you need to contact José Conti for support, you can share the log to help diagnose the problem.', 'woocommerce-redsys' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'redsys_onboarding' ); ?>
			<ul class="redsys-gateways">
				<li>
					<input type="radio" id="redsys_debug_yes" name="redsys_debug" value="yes" checked />
					<label for="redsys_debug_yes"><?php esc_html_e( 'Enable logging', 'woocommerce-redsys' ); ?></label>
				</li>
				<li>
					<input type="radio" id="redsys_debug_no" name="redsys_debug" value="no" />
					<label for="redsys_debug_no"><?php esc_html_e( 'Disable logging', 'woocommerce-redsys' ); ?></label>
				</li>
			</ul>
			<p class="redsys-onboarding-actions">
				<a class="button" href="<?php echo esc_url( $this->previous_step_link() ); ?>"><?php esc_html_e( 'Back', 'woocommerce-redsys' ); ?></a>
				<button class="button button-primary" name="save_step" value="1"><?php esc_html_e( 'Continue', 'woocommerce-redsys' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Save debug step and go to finish.
	 */
	public function step_debug_save() {
		check_admin_referer( 'redsys_onboarding' );

		$debug = ( isset( $_POST['redsys_debug'] ) && 'no' === sanitize_text_field( wp_unslash( $_POST['redsys_debug'] ) ) ) ? 'no' : 'yes';
		foreach ( array_keys( $this->get_redsys_gateways() ) as $id ) {
			$settings          = get_option( 'woocommerce_' . $id . '_settings', array() );
			$settings['debug'] = $debug;
			update_option( 'woocommerce_' . $id . '_settings', $settings );
		}
		wp_safe_redirect( $this->next_step_link() );
		exit;
	}

	/**
	 * Get a setting value for a gateway.
	 *
	 * @param string $field   Option name.
	 * @param string $gateway Gateway id.
	 * @return string
	 */
	private function get_setting( $field, $gateway = 'redsys' ) {
		return WCRed()->get_redsys_option( $field, $gateway );
	}

	/**
	 * Get Redsys gateways and their settings.
	 *
	 * @return array
	 */
	private function get_redsys_gateways() {
		$ids = array(
			'redsys',
			'bizumredsys',
			'bizumcheckout',
			'masterpass',
			'redsysbank',
			'insite',
			'directdebitredsys',
			'paygold',
			'googlepayredirecredsys',
			'googlepayredsys',
			'applepayredsys',
		);

		$available = WC()->payment_gateways()->payment_gateways();
		$gateways  = array();

		foreach ( $ids as $id ) {
			if ( isset( $available[ $id ] ) ) {
				$gateway         = $available[ $id ];
				$settings        = get_option( 'woocommerce_' . $id . '_settings', array() );
				$gateways[ $id ] = array(
					'title'   => $gateway->get_method_title(),
					'enabled' => isset( $settings['enabled'] ) ? $settings['enabled'] : 'no',
				);
			}
		}

		return $gateways;
	}

	/**
	 * Finish step.
	 */
	public function step_finish() {
		$is_apple_pay_enabled = WCRed()->is_gateway_enabled( 'applepayredsys' );
		?>
		<h1><?php esc_html_e( 'Setup complete', 'woocommerce-redsys' ); ?></h1>
		<p><?php esc_html_e( 'You can now adjust the Redsys payment settings.', 'woocommerce-redsys' ); ?></p>
		<?php if ( $is_apple_pay_enabled ) : ?>
				<p>
					<?php
					printf(
						wp_kses(
							// translators: %s: URL to the Apple Pay setup tutorial.
							__( 'Because you enabled Apple Pay on the checkout page, your plugin license includes the required Apple Pay certificate. Follow the steps described <a href="%s" target="_blank" rel="noopener noreferrer">here</a> to finish setting up Apple Pay on the checkout page.', 'woocommerce-redsys' ),
							array(
								'a' => array(
									'href'   => array(),
									'target' => array(),
									'rel'    => array(),
								),
							)
						),
						esc_url( 'https://plugins.joseconti.com/en/tutoriales/how-to-set-up-apple-pay-on-the-checkout-page/' )
					);
					?>
			</p>
		<?php endif; ?>
		<p class="redsys-onboarding-actions">
			<a class="button" href="<?php echo esc_url( $this->previous_step_link() ); ?>"><?php esc_html_e( 'Back', 'woocommerce-redsys' ); ?></a>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=redsys' ) ); ?>"><?php esc_html_e( 'Go to settings', 'woocommerce-redsys' ); ?></a>
		</p>
		<?php
	}

	/**
	 * Get link for next step.
	 *
	 * @return string
	 */
	private function next_step_link() {
		$keys          = array_keys( $this->steps );
		$current_index = array_search( $this->step, $keys, true );
		$next          = isset( $keys[ $current_index + 1 ] ) ? $keys[ $current_index + 1 ] : $keys[ $current_index ];
		return add_query_arg( 'step', $next, admin_url( 'admin.php?page=redsys-onboarding' ) );
	}

	/**
	 * Get link for previous step.
	 *
	 * @return string
	 */
	private function previous_step_link() {
		$keys          = array_keys( $this->steps );
		$current_index = array_search( $this->step, $keys, true );
		$prev          = isset( $keys[ $current_index - 1 ] ) ? $keys[ $current_index - 1 ] : $keys[ $current_index ];
		return add_query_arg( 'step', $prev, admin_url( 'admin.php?page=redsys-onboarding' ) );
	}
}
