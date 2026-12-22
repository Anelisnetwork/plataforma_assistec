<?php
/**
 * Sincroniza la facturación WooCommerce de socios Club con la plataforma.
 * WordPress es la fuente de verdad. No toca el webhook de membresía.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ASSISTEC_API_BILLING_UPDATE = 'https://cuadrodemando.assistec.es/api/getbillingupdate/';

/**
 * Log propio de facturación Club.
 */
function assistec_log_facturacion_club( $mensaje, $tipo = 'info' ) {
	if ( ! function_exists( 'wc_get_logger' ) ) {
		return;
	}
	$logger   = wc_get_logger();
	$contexto = array( 'source' => 'debug-facturacion-club' );
	if ( 'error' === $tipo ) {
		$logger->error( $mensaje, $contexto );
	} elseif ( 'warning' === $tipo ) {
		$logger->warning( $mensaje, $contexto );
	} else {
		$logger->info( $mensaje, $contexto );
	}
}

/**
 * Socio Club: tiene membresía WooCommerce y no es Red ni Taller corporativo.
 */
function assistec_usuario_es_socio_club( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return false;
	}

	if ( function_exists( 'assistec_usuario_tiene_rol' ) ) {
		if ( assistec_usuario_tiene_rol( $user_id, 'um_taller' ) || assistec_usuario_tiene_rol( $user_id, 'um_red-de-talleres' ) ) {
			return false;
		}
	}

	if ( ! function_exists( 'wc_memberships_get_user_memberships' ) ) {
		return false;
	}

	$membresias = wc_memberships_get_user_memberships( $user_id );
	return ! empty( $membresias );
}

/**
 * Nombre de provincia a partir del código WooCommerce.
 */
function assistec_provincia_facturacion_club( $estado, $pais = 'ES' ) {
	$estado = trim( (string) $estado );
	$pais   = strtoupper( trim( (string) $pais ) );
	if ( $estado === '' ) {
		return '';
	}

	if ( $pais === '' || 'ES' === $pais ) {
		$mapa = array(
			'C'  => 'A Coruña',
			'VI' => 'Álava',
			'AB' => 'Albacete',
			'A'  => 'Alicante',
			'AL' => 'Almería',
			'O'  => 'Asturias',
			'AV' => 'Ávila',
			'BA' => 'Badajoz',
			'PM' => 'Baleares',
			'B'  => 'Barcelona',
			'BU' => 'Burgos',
			'CC' => 'Cáceres',
			'CA' => 'Cádiz',
			'S'  => 'Cantabria',
			'CS' => 'Castellón',
			'CE' => 'Ceuta',
			'CR' => 'Ciudad Real',
			'CO' => 'Córdoba',
			'CU' => 'Cuenca',
			'GI' => 'Girona',
			'GR' => 'Granada',
			'GU' => 'Guadalajara',
			'SS' => 'Guipúzcoa',
			'H'  => 'Huelva',
			'HU' => 'Huesca',
			'J'  => 'Jaén',
			'LO' => 'La Rioja',
			'GC' => 'Las Palmas',
			'LE' => 'León',
			'L'  => 'Lleida',
			'LU' => 'Lugo',
			'M'  => 'Madrid',
			'MA' => 'Málaga',
			'ML' => 'Melilla',
			'MU' => 'Murcia',
			'NA' => 'Navarra',
			'OR' => 'Ourense',
			'P'  => 'Palencia',
			'PO' => 'Pontevedra',
			'SA' => 'Salamanca',
			'TF' => 'Santa Cruz de Tenerife',
			'SG' => 'Segovia',
			'SE' => 'Sevilla',
			'SO' => 'Soria',
			'T'  => 'Tarragona',
			'TE' => 'Teruel',
			'TO' => 'Toledo',
			'V'  => 'Valencia',
			'VA' => 'Valladolid',
			'BI' => 'Vizcaya',
			'ZA' => 'Zamora',
			'Z'  => 'Zaragoza',
		);
		$codigo = strtoupper( $estado );
		if ( isset( $mapa[ $codigo ] ) ) {
			return $mapa[ $codigo ];
		}
	}

	if ( function_exists( 'WC' ) && WC() && WC()->countries ) {
		$estados = WC()->countries->get_states( $pais ? $pais : 'ES' );
		if ( is_array( $estados ) && isset( $estados[ $estado ] ) ) {
			return $estados[ $estado ];
		}
	}

	return $estado;
}

/**
 * Payload de facturación WooCommerce del usuario.
 */
function assistec_payload_facturacion_club( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return null;
	}

	$meta = function ( $clave ) use ( $user_id ) {
		return (string) get_user_meta( $user_id, $clave, true );
	};

	$pais   = $meta( 'billing_country' );
	$estado = $meta( 'billing_state' );
	$nif    = $meta( 'billing_nif' );
	if ( $nif === '' ) {
		$nif = $meta( '_billing_nif' );
	}
	if ( $nif === '' && function_exists( 'wc_get_orders' ) ) {
		$pedidos = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'limit'       => 1,
				'orderby'     => 'date',
				'order'       => 'DESC',
				'return'      => 'objects',
			)
		);
		if ( ! empty( $pedidos ) ) {
			$nif = (string) $pedidos[0]->get_meta( '_billing_nif' );
		}
	}

	return array(
		'email'               => $user->user_email,
		'billing_company'     => $meta( 'billing_company' ),
		'billing_nif'         => $nif,
		'billing_first_name'  => $meta( 'billing_first_name' ),
		'billing_last_name'   => $meta( 'billing_last_name' ),
		'billing_phone'       => $meta( 'billing_phone' ),
		'billing_email'       => $meta( 'billing_email' ) !== '' ? $meta( 'billing_email' ) : $user->user_email,
		'billing_address_1'   => $meta( 'billing_address_1' ),
		'billing_address_2'   => $meta( 'billing_address_2' ),
		'billing_postcode'    => $meta( 'billing_postcode' ),
		'billing_city'        => $meta( 'billing_city' ),
		'billing_state'       => assistec_provincia_facturacion_club( $estado, $pais ),
		'billing_country'     => $pais !== '' ? $pais : 'ES',
		'source'              => 'woocommerce_billing',
	);
}

/**
 * POST autenticado a getbillingupdate.
 *
 * @return array|WP_Error
 */
function assistec_llamar_api_facturacion_club( array $body_data ) {
	if ( ! defined( '_SHARED_SECRET_' ) || ! function_exists( 'generate_token' ) ) {
		return new WP_Error( 'assistec_secret', 'Falta secreto o generate_token de la integración Club.' );
	}

	$token_seguridad = generate_token( 32, _SHARED_SECRET_ );
	$args            = array(
		'body'        => wp_json_encode( $body_data ),
		'headers'     => array(
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $token_seguridad,
		),
		'timeout'     => 15,
		'blocking'    => true,
		'data_format' => 'body',
	);

	assistec_log_facturacion_club( 'POST getbillingupdate: ' . wp_json_encode( $body_data ) );

	$response = wp_remote_post( ASSISTEC_API_BILLING_UPDATE, $args );
	if ( is_wp_error( $response ) ) {
		assistec_log_facturacion_club( 'ERROR API: ' . $response->get_error_message(), 'error' );
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$body = wp_remote_retrieve_body( $response );
	$data = json_decode( $body, true );

	if ( $code < 200 || $code >= 300 ) {
		$msg = is_array( $data ) && ! empty( $data['error'] ) ? $data['error'] : $body;
		assistec_log_facturacion_club( "API HTTP {$code}: {$msg}", 'error' );
		return new WP_Error( 'assistec_api_http', $msg, array( 'status' => $code ) );
	}

	assistec_log_facturacion_club( 'Respuesta OK: ' . wp_json_encode( $data ) );
	return is_array( $data ) ? $data : array();
}

/**
 * Envía la facturación actual del socio Club a la plataforma.
 *
 * @return true|WP_Error|false false si no aplica.
 */
function assistec_sincronizar_facturacion_club( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id || ! assistec_usuario_es_socio_club( $user_id ) ) {
		return false;
	}

	static $enviados = array();
	if ( isset( $enviados[ $user_id ] ) ) {
		return $enviados[ $user_id ];
	}

	$payload = assistec_payload_facturacion_club( $user_id );
	if ( ! $payload ) {
		$enviados[ $user_id ] = new WP_Error( 'assistec_user', 'Usuario no encontrado' );
		return $enviados[ $user_id ];
	}

	$resultado            = assistec_llamar_api_facturacion_club( $payload );
	$enviados[ $user_id ] = is_wp_error( $resultado ) ? $resultado : true;
	return $enviados[ $user_id ];
}

function assistec_sync_facturacion_club_desde_usuario( $user_id ) {
	assistec_sincronizar_facturacion_club( $user_id );
}
add_action( 'woocommerce_customer_save_address', 'assistec_sync_facturacion_club_desde_usuario', 20, 1 );
add_action( 'woocommerce_save_account_details', 'assistec_sync_facturacion_club_desde_usuario', 20, 1 );
add_action( 'woocommerce_update_customer', 'assistec_sync_facturacion_club_desde_usuario', 20, 1 );
add_action( 'personal_options_update', 'assistec_sync_facturacion_club_desde_usuario', 20, 1 );
add_action( 'edit_user_profile_update', 'assistec_sync_facturacion_club_desde_usuario', 20, 1 );

function assistec_sync_facturacion_club_checkout( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$user_id = $order->get_user_id();
	if ( $user_id ) {
		assistec_sincronizar_facturacion_club( $user_id );
		assistec_programar_reintento_facturacion_club( $user_id );
	}
}
add_action( 'woocommerce_checkout_order_processed', 'assistec_sync_facturacion_club_checkout', 30, 1 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'assistec_sync_facturacion_club_checkout_blocks', 30, 1 );

function assistec_sync_facturacion_club_checkout_blocks( $order ) {
	if ( $order instanceof WC_Order ) {
		assistec_sync_facturacion_club_checkout( $order->get_id() );
	}
}

function assistec_sync_facturacion_club_pedido_admin( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$user_id = $order->get_user_id();
	if ( $user_id ) {
		assistec_sincronizar_facturacion_club( $user_id );
		assistec_programar_reintento_facturacion_club( $user_id );
	}
}
add_action( 'woocommerce_process_shop_order_meta', 'assistec_sync_facturacion_club_pedido_admin', 60, 1 );

/**
 * Reintento diferido: el webhook de membresía crea la ficha de forma asíncrona.
 */
function assistec_programar_reintento_facturacion_club( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return;
	}
	if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( 'assistec_sync_facturacion_club_async', array( $user_id ) ) ) {
		return;
	}
	if ( function_exists( 'as_schedule_single_action' ) ) {
		as_schedule_single_action( time() + 60, 'assistec_sync_facturacion_club_async', array( $user_id ) );
		return;
	}
	assistec_sincronizar_facturacion_club( $user_id );
}
add_action( 'assistec_sync_facturacion_club_async', 'assistec_sync_facturacion_club_desde_usuario', 10, 1 );

/**
 * Tras crear o cambiar la membresía, reintenta la facturación
 * por si el checkout llegó antes de existir la ficha en plataforma.
 */
function assistec_sync_facturacion_club_membresia( $plan, $args ) {
	if ( empty( $args['user_membership_id'] ) || ! function_exists( 'wc_memberships_get_user_membership' ) ) {
		return;
	}
	$user_membership = wc_memberships_get_user_membership( $args['user_membership_id'] );
	if ( ! $user_membership ) {
		return;
	}
	$user_id = $user_membership->get_user_id();
	assistec_sincronizar_facturacion_club( $user_id );
	assistec_programar_reintento_facturacion_club( $user_id );
}
add_action( 'wc_memberships_user_membership_saved', 'assistec_sync_facturacion_club_membresia', 30, 2 );
