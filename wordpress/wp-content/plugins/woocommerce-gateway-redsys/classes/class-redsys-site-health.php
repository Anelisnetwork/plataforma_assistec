<?php
/**
 * Redsys Site Health
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 * @since 13.0.0
 * @author José Conti.
 * @license GNU General Public License v3.0
 * @license URI: http://www.gnu.org/licenses/gpl-3.0.html
 * @copyright 2013-2026 José Conti.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'site_status_tests', 'redsys_add_oficial_redsys_test' );
add_filter( 'site_status_tests', 'redsys_add_oficial_bizum_test' );
add_filter( 'site_status_tests', 'redsys_add_rest_url_test_test' );
add_filter( 'site_status_tests', 'redsys_add_rest_url_live_test' );

/**
 * Add REST test (test environment) to Site Health.
 *
 * @param array $tests Site Health tests.
 * @return array
 */
function redsys_add_rest_url_test_test( $tests ) {
	$tests['direct']['redsys_rest_test'] = array(
		'label' => __( 'Checking Redsys REST URL (Test)', 'woocommerce-redsys' ),
		'test'  => 'redsys_test_url_rest_test',
	);
	return $tests;
}

/**
 * Add REST test (live environment) to Site Health.
 *
 * @param array $tests Site Health tests.
 * @return array
 */
function redsys_add_rest_url_live_test( $tests ) {
	$tests['direct']['redsys_rest_live'] = array(
		'label' => __( 'Checking Redsys REST URL (Live)', 'woocommerce-redsys' ),
		'test'  => 'redsys_live_url_rest_test',
	);
	return $tests;
}

/**
 * Add test for Redsys to Site Health.
 *
 * @param array $tests Site Health tests.
 */
function redsys_add_oficial_redsys_test( $tests ) {
	$tests['direct']['oficial_redsys'] = array(
		'label' => __( 'Checking Redsys Plugin', 'woocommerce-redsys' ),
		'test'  => 'redsys_oficial_redsys_test',
	);
	return $tests;
}

/**
 * Add test for Bizum to Site Health.
 *
 * @param array $tests Site Health tests.
 */
function redsys_add_oficial_bizum_test( $tests ) {
	$tests['direct']['oficial_bizum'] = array(
		'label' => __( 'Checking Bizum Plugin', 'woocommerce-redsys' ),
		'test'  => 'redsys_oficial_bizum_test',
	);
	return $tests;
}

/**
 * Test for Redsys Plugin in Site Health.
 *
 * @return array
 */
function redsys_oficial_redsys_test() {
	if ( ( ! in_array( 'redsysoficial/class-wc-redsys.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) && ( ! in_array( 'redsys/class-wc-redsys.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) ) {
		$result = array(
			'label'       => __( 'Oficial Redsys and InSite Plugin not active, ok', 'woocommerce-redsys' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Redsys', 'woocommerce-redsys' ),
				'color' => 'red',
			),
			'description' => sprintf(
				'<p>%s</p>',
				__( 'This is Ok.', 'woocommerce-redsys' )
			),
			'actions'     => '',
			'test'        => 'redsys-oficial-redsys-test',
		);
		return $result;
	}

	$result = array(
		'label'       => __( 'WARNING: Oficial Redsys or InSite Plugin Active', 'woocommerce-redsys' ),
		'status'      => 'critical',
		'badge'       => array(
			'label' => __( 'Redsys', 'woocommerce-redsys' ),
			'color' => 'red',
		),
		'description' => sprintf(
			'<p>%s</p>',
			sprintf(
				__( // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
					'Oficial Redsys or InSIte plugin active, please deactivate it.
If you have both plugin active, WooCommerce Redsys Gateway by José Conti (WooCommerce.com), and Redsys WooCommerce (oficial plugin), you will have many problems. <a href="%1$s" target="_blank">Deactivate the Oficial Redsys Plugin</a>.',
					'woocommerce-redsys'
				),
				admin_url( 'plugins.php?s=redsys%20woocommerce&plugin_status=active' )
			)
		),
		'actions'     => '',
		'test'        => '',
	);
	return $result;
}

/**
 * Test for Bizum Plugin in Site Health.
 *
 * @return array
 */
function redsys_oficial_bizum_test() {
	if ( ! in_array( 'bizum/class-wc-bizum.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
		$result = array(
			'label'       => __( 'Oficial Bizum Plugin not active, ok', 'woocommerce-redsys' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Redsys', 'woocommerce-redsys' ),
				'color' => 'red',
			),
			'description' => sprintf(
				'<p>%s</p>',
				__( 'This is Ok.', 'woocommerce-redsys' )
			),
			'actions'     => '',
			'test'        => 'redsys-oficial-bizum-test',
		);
		return $result;
	}

	$result = array(
		'label'       => __( 'WARNING: Oficial Bizum Plugin Active', 'woocommerce-redsys' ),
		'status'      => 'critical',
		'badge'       => array(
			'label' => __( 'Redsys', 'woocommerce-redsys' ),
			'color' => 'red',
		),
		'description' => sprintf(
			'<p>%s</p>',
			sprintf(
				__( // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
					'Oficial Bizum plugin active, please deactivate it.
If you have both plugin active, WooCommerce Redsys Gateway by José Conti (WooCommerce.com), and Bizum WooCommerce (oficial plugin), you will have many problems. <a href="%1$s" target="_blank">Deactivate the Oficial Bizum Plugin</a>.',
					'woocommerce-redsys'
				),
				admin_url( 'plugins.php?s=Bizum%20WooCommerce&plugin_status=active' )
			)
		),
		'actions'     => '',
		'test'        => '',
	);
	return $result;
}

/**
 * Test REST connectivity to Redsys Test endpoint.
 *
 * @return array
 */
function redsys_test_url_rest_test() {
	$response = wp_remote_get(
		'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST',
		array(
			'timeout'   => 10,
			'sslverify' => true,
		)
	);

	$code = wp_remote_retrieve_response_code( $response );

	if ( ! is_wp_error( $response ) && 403 !== $code && $code < 500 ) {
		return array(
			'label'           => __( 'REST URL Test is reachable, OK', 'woocommerce-redsys' ),
			'status'          => 'good',
			'badge'           => array(
				'label' => __( 'Redsys', 'woocommerce-redsys' ),
				'color' => 'red',
			),
			/* translators: %d is the HTTP code returned by the Redsys REST endpoint. */
				'description' => sprintf(
					'<p>%s</p>',
					sprintf(
						/* translators: %d is the HTTP code returned by the Redsys REST endpoint. */
						__( 'Connection to the Redsys test REST endpoint succeeded. HTTP %d.', 'woocommerce-redsys' ),
						$code ? $code : 200
					)
				),
			'actions'         => '',
			'test'            => 'redsys-test-url-rest-test',
		);
	}

	$error_message = is_wp_error( $response ) ? $response->get_error_message() : '';
	if ( ! $error_message ) {
		/* translators: %s is the HTTP code. */
		$error_message = sprintf( __( 'HTTP %s', 'woocommerce-redsys' ), $code ? $code : __( 'unknown', 'woocommerce-redsys' ) );
	}
	return array(
		'label'       => __( 'WARNING: Cannot connect to Redsys Test REST URL', 'woocommerce-redsys' ),
		'status'      => 'recommended',
		'badge'       => array(
			'label' => __( 'Redsys', 'woocommerce-redsys' ),
			'color' => 'red',
		),
		'description' => sprintf(
			'<p>%s</p>',
			sprintf(
				/* translators: 1: error message, 2: HTTP code. */
				__( 'The connection to https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST failed. Error: %1$s (HTTP %2$s)', 'woocommerce-redsys' ),
				esc_html( $error_message ),
				$code ? $code : __( 'unknown', 'woocommerce-redsys' )
			)
		),
		'actions'     => '',
		'test'        => 'redsys-test-url-rest-test',
	);
}

/**
 * Test REST connectivity to Redsys Live endpoint.
 *
 * @return array
 */
function redsys_live_url_rest_test() {
	$response = wp_remote_get(
		'https://sis.redsys.es:443/sis/rest/trataPeticionREST',
		array(
			'timeout'   => 10,
			'sslverify' => true,
		)
	);

	$code = wp_remote_retrieve_response_code( $response );

	if ( ! is_wp_error( $response ) && 403 !== $code && $code < 500 ) {
		return array(
			'label'           => __( 'REST URL Live is reachable, OK', 'woocommerce-redsys' ),
			'status'          => 'good',
			'badge'           => array(
				'label' => __( 'Redsys', 'woocommerce-redsys' ),
				'color' => 'red',
			),
			/* translators: %d is the HTTP code returned by the Redsys REST endpoint. */
				'description' => sprintf(
					'<p>%s</p>',
					sprintf(
						/* translators: %d is the HTTP code returned by the Redsys REST endpoint. */
						__( 'Connection to the Redsys live REST endpoint succeeded. HTTP %d.', 'woocommerce-redsys' ),
						$code ? $code : 200
					)
				),
			'actions'         => '',
			'test'            => 'redsys-live-url-rest-test',
		);
	}

	$error_message = is_wp_error( $response ) ? $response->get_error_message() : '';
	if ( ! $error_message ) {
		/* translators: %s is the HTTP code. */
		$error_message = sprintf( __( 'HTTP %s', 'woocommerce-redsys' ), $code ? $code : __( 'unknown', 'woocommerce-redsys' ) );
	}
	return array(
		'label'       => __( 'WARNING: Cannot connect to Redsys Live REST URL', 'woocommerce-redsys' ),
		'status'      => 'recommended',
		'badge'       => array(
			'label' => __( 'Redsys', 'woocommerce-redsys' ),
			'color' => 'red',
		),
		'description' => sprintf(
			'<p>%s</p>',
			sprintf(
				/* translators: 1: error message, 2: HTTP code. */
				__( 'The connection to https://sis.redsys.es:443/sis/rest/trataPeticionREST failed. Error: %1$s (HTTP %2$s)', 'woocommerce-redsys' ),
				esc_html( $error_message ),
				$code ? $code : __( 'unknown', 'woocommerce-redsys' )
			)
		),
		'actions'     => '',
		'test'        => 'redsys-live-url-rest-test',
	);
}
