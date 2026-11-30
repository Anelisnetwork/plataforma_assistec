<?php
/**
 * Redsys System Status section for WooCommerce.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @author José Conti
 * @since 27.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers Redsys info into the WooCommerce system status report.
 */
class Redsys_System_Status {

	/**
	 * Init hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_system_status_report', array( __CLASS__, 'render_section' ) );
	}

	/**
	 * Output custom section into the WC System Status report.
	 */
	public static function render_section() {
		// Active Redsys gateways.
		$gateway_ids = array(
			'redsys',
			'insite',
			'bizumcheckout',
			'bizumredsys',
			'googlepayredsys',
			'googlepayredirecredsys',
			'applepayredsys',
			'directdebitredsys',
			'paygold',
			'masterpass',
			'redsysbank',
		);

		$active_methods = array();
		if ( class_exists( 'WC_Payment_Gateways' ) ) {
			$gateways = WC_Payment_Gateways::instance()->payment_gateways();
			foreach ( $gateways as $gateway ) {
				if ( in_array( $gateway->id, $gateway_ids, true ) && 'yes' === $gateway->enabled ) {
					$active_methods[] = $gateway->get_title() . ' (' . $gateway->id . ')';
				}
			}
		}

		// Gather settings/status values.
		$global_preauth       = WCRed()->get_redsys_option( 'redsyspreauthall', 'redsys' );
		$one_click_cards      = WCRed()->get_redsys_option( 'usetokens', 'redsys' );
		$insite_one_click     = WCRed()->get_redsys_option( 'pay1clic', 'insite' );
		$apple_terminal_type  = WCRed()->get_redsys_option( 'terminaltype', 'applepayredsys' );
		$google_terminal_type = WCRed()->get_redsys_option( 'terminaltype', 'googlepayredsys' );

		$rest_test_status = self::connectivity_status( 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST' );
		$rest_live_status = self::connectivity_status( 'https://sis.redsys.es:443/sis/rest/trataPeticionREST' );
		$soap_test_status = self::connectivity_status( 'https://sis-t.redsys.es:25443/sis/services/SerClsWSEntradaV2?wsdl' );
		$soap_live_status = self::connectivity_status( 'https://sis.redsys.es:443/sis/services/SerClsWSEntradaV2?wsdl' );

		// Output section table.
		echo '<table class="wc_status_table widefat" cellspacing="0">';
		echo '<thead><tr><th colspan="3" data-export-label="Redsys for WooCommerce">';
		$help_text = __( 'Esta sección muestra los detalles del plugin Redsys for WooCommerce Premium by José Conti.', 'woocommerce-redsys' );
		$help_tip  = function_exists( 'wc_help_tip' )
			? wc_help_tip( $help_text, true )
			: '<span class="woocommerce-help-tip" tabindex="0" data-tip="' . esc_attr( $help_text ) . '" aria-label="' . esc_attr( $help_text ) . '"></span>';

		echo '<h2><strong>' . esc_html__( 'Redsys for WooCommerce', 'woocommerce-redsys' ) . '</strong>' . wp_kses_post( $help_tip ) . '</h2>';
		echo '</th></tr></thead>';
		echo '<tbody>';

		self::render_row( __( 'Active Redsys methods', 'woocommerce-redsys' ), empty( $active_methods ) ? __( 'None', 'woocommerce-redsys' ) : implode( ', ', $active_methods ) );
		self::render_row( __( 'Global preauthorizations', 'woocommerce-redsys' ), ( 'yes' === $global_preauth ) ? __( 'Yes', 'woocommerce-redsys' ) : __( 'No', 'woocommerce-redsys' ) );
		self::render_row( __( '1-Click tokens (general)', 'woocommerce-redsys' ), ( 'yes' === $one_click_cards ) ? __( 'Enabled', 'woocommerce-redsys' ) : __( 'Disabled', 'woocommerce-redsys' ) );
		self::render_row( __( '1-Click tokens (InSite)', 'woocommerce-redsys' ), ( 'yes' === $insite_one_click ) ? __( 'Enabled', 'woocommerce-redsys' ) : __( 'Disabled', 'woocommerce-redsys' ) );
		self::render_row( __( 'Apple Pay terminal type', 'woocommerce-redsys' ), $apple_terminal_type ? $apple_terminal_type : __( 'Not set', 'woocommerce-redsys' ) );
		self::render_row( __( 'Google Pay terminal type', 'woocommerce-redsys' ), $google_terminal_type ? $google_terminal_type : __( 'Not set', 'woocommerce-redsys' ) );
		self::render_row_html( __( 'REST Test endpoint', 'woocommerce-redsys' ), self::format_status_mark( $rest_test_status ) );
		self::render_row_html( __( 'REST Live endpoint', 'woocommerce-redsys' ), self::format_status_mark( $rest_live_status ) );
		self::render_row_html( __( 'SOAP Test endpoint', 'woocommerce-redsys' ), self::format_status_mark( $soap_test_status ) );
		self::render_row_html( __( 'SOAP Live endpoint', 'woocommerce-redsys' ), self::format_status_mark( $soap_live_status ) );

		echo '</tbody></table>';
	}

	/**
	 * Helper to render a single row.
	 *
	 * @param string $label Field label.
	 * @param string $value Field value.
	 */
	private static function render_row( $label, $value ) {
		echo '<tr>';
		echo '<td data-export-label="' . esc_attr( $label ) . '">' . esc_html( $label ) . ':</td>';
		echo '<td class="help">&nbsp;</td>';
		echo '<td>' . esc_html( $value ) . '</td>';
		echo '</tr>';
	}

	/**
	 * Render a row allowing HTML in value.
	 *
	 * @param string $label Field label.
	 * @param string $value HTML value.
	 */
	private static function render_row_html( $label, $value ) {
		echo '<tr>';
		echo '<td data-export-label="' . esc_attr( $label ) . '">' . esc_html( $label ) . ':</td>';
		echo '<td class="help">&nbsp;</td>';
		echo '<td>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Value is escaped by format_status_mark().
		echo $value;
		echo '</td>';
		echo '</tr>';
	}

	/**
	 * Perform a lightweight connectivity check.
	 *
	 * @param string $url URL to test.
	 * @return string
	 */
	private static function connectivity_status( $url ) {
		$args = array(
			'timeout'    => 5,
			'sslverify'  => true,
			'user-agent' => 'WooCommerce_Redsys_Status_Check',
		);

		// HEAD first (fast). Some endpoints deny HEAD, so fall back to GET.
		$response = wp_remote_head( $url, $args );
		if ( is_wp_error( $response ) || in_array( wp_remote_retrieve_response_code( $response ), array( 400, 401, 403, 405 ), true ) ) {
			$response = wp_remote_get( $url, $args );
		}

		if ( is_wp_error( $response ) ) {
			return array(
				'class' => 'error',
				'text'  => 'Error: ' . $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );

		// Consider reachability OK for most 2xx-4xx except explicit auth/forbidden failures (403).
		if ( $code >= 500 || 403 === $code ) {
			return array(
				'class' => 'error',
				'text'  => sprintf( 'Error HTTP %d', $code ),
			);
		}

		return array(
			'class' => 'yes',
			'text'  => sprintf( 'Reachable (%d)', $code ),
		);
	}

	/**
	 * Format the status mark HTML for system status tables.
	 *
	 * @param array $status Status array with class/text.
	 * @return string
	 */
	private static function format_status_mark( $status ) {
		if ( empty( $status['class'] ) || empty( $status['text'] ) ) {
			return esc_html__( 'Unknown', 'woocommerce-redsys' );
		}
		$class = in_array( $status['class'], array( 'yes', 'error', 'warning' ), true ) ? $status['class'] : 'warning';
		$icon  = ( 'yes' === $class )
			? '<span class="dashicons dashicons-yes"></span>'
			: '<span class="dashicons dashicons-no-alt"></span>';

		return '<mark class="' . esc_attr( $class ) . '">' . $icon . ' ' . esc_html( $status['text'] ) . '</mark>';
	}
}

Redsys_System_Status::init();
