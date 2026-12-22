<?php
/**
 * Sincronización corporativa Red/Taller con el cuadro de mando (sin membresía Club).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ASSISTEC_META_TOKEN_CORPORATIVO = '_assistec_cuadro_de_mando_token_corporativo';
const ASSISTEC_API_CORPORATE_UPDATE  = 'https://cuadrodemando.assistec.es/api/getcorporateupdate/';

/**
 * Log propio para no mezclar con el del Club.
 */
function assistec_log_corporativo( $mensaje, $tipo = 'info' ) {
	if ( ! function_exists( 'wc_get_logger' ) ) {
		return;
	}
	$logger  = wc_get_logger();
	$contexto = array( 'source' => 'debug-red-corporativa' );
	if ( 'error' === $tipo ) {
		$logger->error( $mensaje, $contexto );
	} elseif ( 'warning' === $tipo ) {
		$logger->warning( $mensaje, $contexto );
	} else {
		$logger->info( $mensaje, $contexto );
	}
}

/**
 * ¿El usuario tiene el rol Ultimate Member indicado?
 */
function assistec_usuario_tiene_rol( $user_id, $rol ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return false;
	}
	return in_array( $rol, (array) $user->roles, true );
}

/**
 * Estado de suscripción de una Red (valores ACF: activa / inactiva).
 */
function assistec_estado_red( $red_user_id ) {
	$estado = get_user_meta( $red_user_id, 'red_estado_suscripcion', true );
	if ( '' === $estado && function_exists( 'get_field' ) ) {
		$estado = get_field( 'red_estado_suscripcion', 'user_' . $red_user_id );
	}
	return is_string( $estado ) ? strtolower( $estado ) : '';
}

/**
 * Nombre de la red en la plataforma: el usuario de WordPress, no el nombre de la persona.
 *
 * @param WP_User|false|null $red Usuario Red.
 */
function assistec_nombre_red_plataforma( $red ) {
	if ( ! $red || empty( $red->user_login ) ) {
		return '';
	}
	return (string) $red->user_login;
}

/**
 * ID Padre (usuario Red) de un Taller.
 */
function assistec_id_padre_taller( $taller_user_id ) {
	$padre = get_user_meta( $taller_user_id, 'taller_id_padre', true );
	if ( '' === $padre && function_exists( 'get_field' ) ) {
		$padre = get_field( 'taller_id_padre', 'user_' . $taller_user_id );
	}
	if ( is_array( $padre ) && isset( $padre['ID'] ) ) {
		$padre = $padre['ID'];
	} elseif ( is_object( $padre ) && isset( $padre->ID ) ) {
		$padre = $padre->ID;
	}
	return absint( $padre );
}

/**
 * Estado individual de un Taller (ACF: activa / inactiva).
 * Sin valor guardado se trata como activa (talleres ya existentes).
 */
function assistec_estado_taller( $taller_user_id ) {
	$estado = get_user_meta( $taller_user_id, 'taller_estado_suscripcion', true );
	if ( '' === $estado && function_exists( 'get_field' ) ) {
		$estado = get_field( 'taller_estado_suscripcion', 'user_' . $taller_user_id );
	}
	if ( ! is_string( $estado ) || '' === $estado ) {
		return 'activa';
	}
	return strtolower( $estado );
}

/**
 * Límite de licencias de una Red (criterio A: todo taller vinculado cuenta, activo o no).
 */
function assistec_limite_licencias_red( $red_user_id ) {
	$red_user_id = absint( $red_user_id );
	$limite      = get_user_meta( $red_user_id, 'red_limite_licencias', true );
	if ( '' === $limite && function_exists( 'get_field' ) ) {
		$limite = get_field( 'red_limite_licencias', 'user_' . $red_user_id );
	}
	if ( '' === $limite || null === $limite ) {
		return null;
	}
	return max( 0, (int) $limite );
}

/**
 * Nº de talleres vinculados a una Red (activos e inactivos).
 *
 * @param int $red_user_id     Usuario Red.
 * @param int $exclude_user_id Taller a excluir del conteo (p. ej. el que se está editando).
 */
function assistec_contar_talleres_de_red( $red_user_id, $exclude_user_id = 0 ) {
	$red_user_id = absint( $red_user_id );
	if ( ! $red_user_id ) {
		return 0;
	}

	$args = array(
		'role'       => 'um_taller',
		'number'     => -1,
		'fields'     => 'ID',
		'meta_query' => array(
			array(
				'key'     => 'taller_id_padre',
				'value'   => array( (string) $red_user_id, (int) $red_user_id ),
				'compare' => 'IN',
			),
		),
	);

	$exclude_user_id = absint( $exclude_user_id );
	if ( $exclude_user_id ) {
		$args['exclude'] = array( $exclude_user_id );
	}

	return count( get_users( $args ) );
}

/**
 * ¿La Red puede asociar este taller sin superar el límite?
 * Si el taller ya estaba vinculado a esa misma Red, no consume plaza nueva.
 */
function assistec_red_puede_asociar_taller( $red_user_id, $taller_user_id = 0 ) {
	$red_user_id    = absint( $red_user_id );
	$taller_user_id = absint( $taller_user_id );

	if ( ! $red_user_id || ! assistec_usuario_tiene_rol( $red_user_id, 'um_red-de-talleres' ) ) {
		return false;
	}

	// Ya vinculado a esta Red: re-guardar no ocupa plaza extra.
	if ( $taller_user_id && assistec_id_padre_taller( $taller_user_id ) === $red_user_id ) {
		return true;
	}

	$limite = assistec_limite_licencias_red( $red_user_id );
	if ( null === $limite ) {
		return false;
	}

	return assistec_contar_talleres_de_red( $red_user_id, $taller_user_id ) < $limite;
}

/**
 * Mensaje de error de cupo para UI / logs.
 */
function assistec_mensaje_limite_licencias( $red_user_id, $taller_user_id = 0 ) {
	$limite = assistec_limite_licencias_red( $red_user_id );
	if ( null === $limite ) {
		return 'La red no tiene un límite de licencias configurado. Configúralo antes de asociar talleres.';
	}
	$usados = assistec_contar_talleres_de_red( $red_user_id, absint( $taller_user_id ) );
	return sprintf(
		'Límite de licencias alcanzado (%d/%d). No se puede asociar más talleres a esta red.',
		$usados,
		$limite
	);
}

/**
 * Normaliza el valor del campo ACF user (ID Padre) a un entero.
 */
function assistec_normalizar_id_usuario_acf( $value ) {
	if ( is_array( $value ) ) {
		if ( isset( $value['ID'] ) ) {
			return absint( $value['ID'] );
		}
		$value = reset( $value );
	}
	if ( is_object( $value ) && isset( $value->ID ) ) {
		return absint( $value->ID );
	}
	return absint( $value );
}

/**
 * ID del usuario WP que se está editando en un guardado ACF de ficha de usuario.
 */
function assistec_user_id_desde_contexto_acf() {
	if ( ! empty( $_POST['post_id'] ) && is_string( $_POST['post_id'] ) && 0 === strpos( $_POST['post_id'], 'user_' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return absint( substr( wp_unslash( $_POST['post_id'] ), 5 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}
	if ( ! empty( $_REQUEST['user_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return absint( $_REQUEST['user_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return 0;
}

/**
 * Validación ACF: no permitir asociar un taller si la Red no tiene plaza libre.
 */
function assistec_validar_limite_al_asociar_taller( $valid, $value, $field, $input ) {
	if ( true !== $valid ) {
		return $valid;
	}

	$padre_id = assistec_normalizar_id_usuario_acf( $value );
	if ( ! $padre_id ) {
		return $valid;
	}

	$taller_id = assistec_user_id_desde_contexto_acf();
	if ( assistec_red_puede_asociar_taller( $padre_id, $taller_id ) ) {
		return $valid;
	}

	return assistec_mensaje_limite_licencias( $padre_id, $taller_id );
}
add_filter( 'acf/validate_value/name=taller_id_padre', 'assistec_validar_limite_al_asociar_taller', 10, 4 );

/**
 * POST autenticado a getcorporateupdate.
 *
 * @return array|WP_Error Decoded JSON or error.
 */
function assistec_llamar_api_corporativa( array $body_data ) {
	if ( ! defined( '_SHARED_SECRET_' ) || ! function_exists( 'generate_token' ) ) {
		return new WP_Error( 'assistec_secret', 'Falta secreto o generate_token de la integración Club.' );
	}

	$token_seguridad = generate_token( 32, _SHARED_SECRET_ );

	$args = array(
		'body'        => wp_json_encode( $body_data ),
		'headers'     => array(
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $token_seguridad,
		),
		'timeout'     => 15,
		'blocking'    => true,
		'data_format' => 'body',
	);

	assistec_log_corporativo( 'POST getcorporateupdate: ' . wp_json_encode( $body_data ) );

	$response = wp_remote_post( ASSISTEC_API_CORPORATE_UPDATE, $args );

	if ( is_wp_error( $response ) ) {
		assistec_log_corporativo( 'ERROR API: ' . $response->get_error_message(), 'error' );
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$body = wp_remote_retrieve_body( $response );
	$data = json_decode( $body, true );

	if ( $code < 200 || $code >= 300 ) {
		$msg = is_array( $data ) && ! empty( $data['error'] ) ? $data['error'] : $body;
		assistec_log_corporativo( "API HTTP {$code}: {$msg}", 'error' );
		return new WP_Error( 'assistec_api_http', $msg, array( 'status' => $code ) );
	}

	assistec_log_corporativo( 'Respuesta OK: ' . wp_json_encode( $data ) );
	return is_array( $data ) ? $data : array();
}

/**
 * Activa (o reactiva) un Taller hijo en la plataforma y guarda el token.
 */
function assistec_sync_taller_activo( $taller_user_id ) {
	$taller_user_id = absint( $taller_user_id );
	if ( ! assistec_usuario_tiene_rol( $taller_user_id, 'um_taller' ) ) {
		return;
	}

	if ( 'activa' !== assistec_estado_taller( $taller_user_id ) ) {
		assistec_sync_taller_inactivo( $taller_user_id );
		return;
	}

	$padre_id = assistec_id_padre_taller( $taller_user_id );
	if ( ! $padre_id || ! assistec_usuario_tiene_rol( $padre_id, 'um_red-de-talleres' ) ) {
		assistec_log_corporativo( "Taller {$taller_user_id}: sin ID Padre de Red válido; no se sincroniza." );
		return;
	}

	// Red de seguridad si se asoció sin pasar por validación ACF (meta ya guardada).
	// Cuenta el resto de vinculados; si no hay plaza y este taller aún no tenía token, no activar.
	$limite_red = assistec_limite_licencias_red( $padre_id );
	$otros      = assistec_contar_talleres_de_red( $padre_id, $taller_user_id );
	$token_prev = get_user_meta( $taller_user_id, ASSISTEC_META_TOKEN_CORPORATIVO, true );
	if ( null === $limite_red || ( $otros >= $limite_red && '' === (string) $token_prev ) ) {
		assistec_log_corporativo(
			"Taller {$taller_user_id}: " . assistec_mensaje_limite_licencias( $padre_id, $taller_user_id ),
			'warning'
		);
		assistec_sync_taller_inactivo( $taller_user_id );
		return;
	}

	if ( 'activa' !== assistec_estado_red( $padre_id ) ) {
		assistec_sync_taller_inactivo( $taller_user_id );
		return;
	}

	$user  = get_userdata( $taller_user_id );
	$padre = get_userdata( $padre_id );
	if ( ! $user || ! $padre ) {
		return;
	}

	$nombre = (string) $user->display_name;
	if ( '' === $nombre ) {
		$nombre = trim( $user->first_name . ' ' . $user->last_name );
	}

	$respuesta = assistec_llamar_api_corporativa(
		array(
			'email'        => $user->user_email,
			'first_name'   => $user->first_name,
			'last_name'    => $user->last_name,
			'nombre'       => $nombre,
			'contacto'     => (string) get_user_meta( $taller_user_id, 'taller_contacto', true ),
			'telefono'     => (string) get_user_meta( $taller_user_id, 'taller_telefono', true ),
			'telefono2'    => (string) get_user_meta( $taller_user_id, 'taller_telefono2', true ),
			'direccion'    => (string) get_user_meta( $taller_user_id, 'taller_direccion', true ),
			'cp'           => (string) get_user_meta( $taller_user_id, 'taller_cp', true ),
			'localidad'    => (string) get_user_meta( $taller_user_id, 'taller_localidad', true ),
			'provincia'    => (string) get_user_meta( $taller_user_id, 'taller_provincia', true ),
			'parent_email'  => $padre->user_email,
			'parent_nombre' => assistec_nombre_red_plataforma( $padre ),
			'status'        => 'active',
			'scope'         => 'single',
			'source'        => 'wordpress_red_corporativa',
		)
	);

	if ( is_wp_error( $respuesta ) ) {
		return;
	}

	if ( ! empty( $respuesta['token'] ) ) {
		update_user_meta( $taller_user_id, ASSISTEC_META_TOKEN_CORPORATIVO, sanitize_text_field( $respuesta['token'] ) );
		assistec_log_corporativo( "Token corporativo guardado para usuario {$taller_user_id}." );
	}
}

/**
 * Desactiva un Taller hijo concreto.
 */
function assistec_sync_taller_inactivo( $taller_user_id ) {
	$taller_user_id = absint( $taller_user_id );
	$user           = get_userdata( $taller_user_id );
	$padre_id       = assistec_id_padre_taller( $taller_user_id );
	$padre          = $padre_id ? get_userdata( $padre_id ) : null;

	if ( ! $user || ! $padre ) {
		delete_user_meta( $taller_user_id, ASSISTEC_META_TOKEN_CORPORATIVO );
		return;
	}

	assistec_llamar_api_corporativa(
		array(
			'email'        => $user->user_email,
			'first_name'   => $user->first_name,
			'last_name'    => $user->last_name,
			'parent_email'  => $padre->user_email,
			'parent_nombre' => assistec_nombre_red_plataforma( $padre ),
			'status'        => 'inactive',
			'scope'         => 'single',
			'source'        => 'wordpress_red_corporativa',
		)
	);

	delete_user_meta( $taller_user_id, ASSISTEC_META_TOKEN_CORPORATIVO );
	assistec_log_corporativo( "Token corporativo eliminado para usuario {$taller_user_id}." );
}

/**
 * Crea o actualiza la propia Red en la plataforma (taller tipo 2 + usuario rango 2).
 */
function assistec_sync_red( $red_user_id ) {
	$red_user_id = absint( $red_user_id );
	if ( ! assistec_usuario_tiene_rol( $red_user_id, 'um_red-de-talleres' ) ) {
		return false;
	}

	$red = get_userdata( $red_user_id );
	if ( ! $red ) {
		return false;
	}

	$estado = assistec_estado_red( $red_user_id );
	// Solo Activa abre acceso en plataforma; sin estado o Inactiva → Inactivo.
	$activar = ( 'activa' === $estado );

	$nombre_red = assistec_nombre_red_plataforma( $red );

	$respuesta = assistec_llamar_api_corporativa(
		array(
			'email'        => $red->user_email,
			'first_name'   => $red->first_name,
			'last_name'    => $red->last_name,
			'nombre'       => $nombre_red,
			'display_name' => $nombre_red,
			'parent_email' => $red->user_email,
			'status'       => $activar ? 'active' : 'inactive',
			'scope'        => 'red',
			'source'       => 'wordpress_red_corporativa',
		)
	);

	if ( is_wp_error( $respuesta ) ) {
		return false;
	}

	if ( ! empty( $respuesta['token'] ) ) {
		update_user_meta( $red_user_id, ASSISTEC_META_TOKEN_CORPORATIVO, sanitize_text_field( $respuesta['token'] ) );
		assistec_log_corporativo( "Token corporativo de Red guardado para usuario {$red_user_id}." );
	} elseif ( ! $activar ) {
		delete_user_meta( $red_user_id, ASSISTEC_META_TOKEN_CORPORATIVO );
	}

	return $activar;
}

/**
 * Revoca o reactiva todos los talleres hijos de una Red.
 */
function assistec_sync_hijos_de_red( $red_user_id, $activar ) {
	$red_user_id = absint( $red_user_id );
	$red         = get_userdata( $red_user_id );
	if ( ! $red || ! assistec_usuario_tiene_rol( $red_user_id, 'um_red-de-talleres' ) ) {
		return;
	}

	$hijos = get_users(
		array(
			'role'       => 'um_taller',
			'number'     => -1,
			'meta_query' => array(
				array(
					'key'     => 'taller_id_padre',
					'value'   => array( (string) $red_user_id, (int) $red_user_id ),
					'compare' => 'IN',
				),
			),
		)
	);

	if ( $activar ) {
		foreach ( $hijos as $hijo ) {
			// Respetar talleres marcados individualmente como Inactiva.
			if ( 'activa' === assistec_estado_taller( $hijo->ID ) ) {
				assistec_sync_taller_activo( $hijo->ID );
			}
		}
		return;
	}

	// Una sola llamada de revocación masiva en plataforma + limpieza de metas WP.
	assistec_llamar_api_corporativa(
		array(
			'email'        => '',
			'parent_email' => $red->user_email,
			'status'       => 'inactive',
			'scope'        => 'parent',
			'source'       => 'wordpress_red_corporativa',
		)
	);

	foreach ( $hijos as $hijo ) {
		delete_user_meta( $hijo->ID, ASSISTEC_META_TOKEN_CORPORATIVO );
	}

	assistec_log_corporativo( 'Revocados ' . count( $hijos ) . " hijos de la Red {$red_user_id}." );
}

/**
 * Punto único de sincronización al guardar un usuario Red o Taller.
 * La clave incluye estado e ID Padre para que un profile_update temprano
 * no bloquee el acf/save_post posterior (cuando ya están los campos ACF).
 */
function assistec_sincronizar_usuario_corporativo( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return;
	}

	$firma = $user_id . '|' . assistec_estado_red( $user_id ) . '|' . assistec_id_padre_taller( $user_id ) . '|' . assistec_estado_taller( $user_id );

	static $procesados = array();
	if ( isset( $procesados[ $firma ] ) ) {
		return;
	}
	$procesados[ $firma ] = true;

	if ( assistec_usuario_tiene_rol( $user_id, 'um_taller' ) ) {
		if ( 'activa' === assistec_estado_taller( $user_id ) ) {
			assistec_sync_taller_activo( $user_id );
		} else {
			assistec_sync_taller_inactivo( $user_id );
		}
		return;
	}

	if ( assistec_usuario_tiene_rol( $user_id, 'um_red-de-talleres' ) ) {
		$activa = assistec_sync_red( $user_id );
		assistec_sync_hijos_de_red( $user_id, (bool) $activa );
	}
}

/**
 * Tras guardar campos ACF de usuario (momento fiable para ID Padre / estado).
 */
function assistec_acf_guardar_usuario_corporativo( $post_id ) {
	if ( ! is_string( $post_id ) || 0 !== strpos( $post_id, 'user_' ) ) {
		return;
	}

	assistec_sincronizar_usuario_corporativo( absint( substr( $post_id, 5 ) ) );
}
add_action( 'acf/save_post', 'assistec_acf_guardar_usuario_corporativo', 20 );

/**
 * Alta / edición de usuario sin pasar por ACF (p. ej. rol asignado al crear).
 */
function assistec_profile_update_usuario_corporativo( $user_id ) {
	assistec_sincronizar_usuario_corporativo( $user_id );
}
add_action( 'user_register', 'assistec_profile_update_usuario_corporativo', 30 );
add_action( 'profile_update', 'assistec_profile_update_usuario_corporativo', 30 );

/**
 * Al borrar en WP un usuario Red o Taller: baja lógica en plataforma y libera el email.
 * No aplica a socios Club / otros roles.
 */
function assistec_borrar_usuario_corporativo( $user_id ) {
	$user_id = absint( $user_id );
	$user    = get_userdata( $user_id );
	if ( ! $user ) {
		return;
	}

	$es_red    = assistec_usuario_tiene_rol( $user_id, 'um_red-de-talleres' );
	$es_taller = assistec_usuario_tiene_rol( $user_id, 'um_taller' );
	if ( ! $es_red && ! $es_taller ) {
		return;
	}

	$respuesta = assistec_llamar_api_corporativa(
		array(
			'email'        => $user->user_email,
			'first_name'   => $user->first_name,
			'last_name'    => $user->last_name,
			'parent_email' => $user->user_email,
			'status'       => 'inactive',
			'scope'        => 'delete',
			'entity'       => $es_red ? 'red' : 'taller',
			'source'       => 'wordpress_red_corporativa_delete',
		)
	);

	delete_user_meta( $user_id, ASSISTEC_META_TOKEN_CORPORATIVO );

	if ( is_wp_error( $respuesta ) ) {
		assistec_log_corporativo( "Error al dar de baja en plataforma el usuario {$user_id}: " . $respuesta->get_error_message(), 'error' );
		return;
	}

	assistec_log_corporativo( "Baja corporativa OK usuario WP {$user_id} ({$user->user_email})." );
}
add_action( 'delete_user', 'assistec_borrar_usuario_corporativo', 10, 1 );

/**
 * Token corporativo usable ahora mismo.
 * - Red: meta + Estado Activa
 * - Taller: meta + taller Activo + Red padre con Estado Activa
 */
function assistec_token_corporativo_vigente( $user_id ) {
	$user_id = absint( $user_id );
	$token   = get_user_meta( $user_id, ASSISTEC_META_TOKEN_CORPORATIVO, true );
	if ( empty( $token ) ) {
		return '';
	}

	if ( assistec_usuario_tiene_rol( $user_id, 'um_red-de-talleres' ) ) {
		return ( 'activa' === assistec_estado_red( $user_id ) ) ? $token : '';
	}

	if ( ! assistec_usuario_tiene_rol( $user_id, 'um_taller' ) ) {
		return '';
	}

	if ( 'activa' !== assistec_estado_taller( $user_id ) ) {
		return '';
	}

	$padre_id = assistec_id_padre_taller( $user_id );
	if ( ! $padre_id || 'activa' !== assistec_estado_red( $padre_id ) ) {
		return '';
	}

	return $token;
}

/**
 * Acceso al Club Re-Evolution: membresía WooCommerce activa
 * o Red/Taller con token corporativo vigente (Red Activa).
 */
function assistec_usuario_tiene_acceso_club( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}

	static $cache = array();
	if ( array_key_exists( $user_id, $cache ) ) {
		return $cache[ $user_id ];
	}

	if ( function_exists( 'wc_memberships_get_user_memberships' ) ) {
		$args       = array(
			'status' => array( 'wcm-active', 'active', 'wcm-free_trial', 'free_trial', 'wcm-pending-cancel', 'pending-cancel' ),
		);
		$membresias = wc_memberships_get_user_memberships( $user_id, $args );
		if ( ! empty( $membresias ) ) {
			$cache[ $user_id ] = true;
			return true;
		}
	}

	if ( assistec_token_corporativo_vigente( $user_id ) !== '' ) {
		$cache[ $user_id ] = true;
		return true;
	}

	$cache[ $user_id ] = false;
	return false;
}

/**
 * Capacidades de contenido restringido de Memberships para Red/Taller Activa.
 * No usa assistec_usuario_tiene_acceso_club() para evitar recursión con user_has_cap.
 */
function assistec_memberships_cap_corporativo( $all_caps, $caps, $args ) {
	if ( empty( $args[0] ) || empty( $args[1] ) ) {
		return $all_caps;
	}

	$cap_solicitada = $args[0];
	$user_id        = (int) $args[1];

	$caps_corporativas = array(
		'wc_memberships_access_all_restricted_content',
		'wc_memberships_view_restricted_post_content',
		'wc_memberships_view_delayed_post_content',
		'wc_memberships_view_restricted_product',
		'wc_memberships_view_delayed_product',
		'wc_memberships_view_restricted_taxonomy_term',
		'wc_memberships_view_delayed_taxonomy_term',
		'wc_memberships_view_restricted_product_taxonomy_term',
		'wc_memberships_view_delayed_product_taxonomy_term',
	);

	if ( ! in_array( $cap_solicitada, $caps_corporativas, true ) ) {
		return $all_caps;
	}

	if ( assistec_token_corporativo_vigente( $user_id ) === '' ) {
		return $all_caps;
	}

	foreach ( (array) $caps as $cap ) {
		if ( in_array( $cap, $caps_corporativas, true ) ) {
			$all_caps[ $cap ] = true;
		}
	}

	return $all_caps;
}
add_filter( 'user_has_cap', 'assistec_memberships_cap_corporativo', 20, 3 );

/**
 * Oculta el banner "Restricted content... as an administrator" de Memberships
 * para Super-Admin de plataforma y para quien no gestiona WooCommerce.
 */
function assistec_ocultar_aviso_admin_memberships( $display ) {
	if ( function_exists( 'assistec_usuario_es_admin_plataforma' ) && assistec_usuario_es_admin_plataforma() ) {
		return false;
	}
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return false;
	}
	return $display;
}
add_filter( 'wc_memberships_display_restricted_content_admin_notice', 'assistec_ocultar_aviso_admin_memberships' );
