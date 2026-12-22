<?php
/**
 * Lote de correo de acceso Assistec para una Red.
 * Lo ejecuta la URL de Plesk; no usa WP-Cron ni pantallas de admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ASSISTEC_CORREO_ACCESO_LOTE = 10;

/**
 * Talleres activos de una Red que aún no tienen el correo de acceso enviado.
 *
 * @param int $red_id Usuario Red.
 * @return WP_User[]
 */
function assistec_talleres_pendientes_correo_acceso( $red_id ) {
	$red_id = absint( $red_id );
	if ( ! $red_id ) {
		return array();
	}

	$users = get_users(
		array(
			'role'       => 'um_taller',
			'orderby'    => 'ID',
			'order'      => 'ASC',
			'number'     => -1,
			'meta_query' => array(
				array(
					'key'     => 'taller_id_padre',
					'value'   => array( (string) $red_id, (int) $red_id ),
					'compare' => 'IN',
				),
			),
		)
	);

	$pendientes = array();
	foreach ( $users as $user ) {
		if ( function_exists( 'assistec_estado_taller' ) && 'activa' !== assistec_estado_taller( $user->ID ) ) {
			continue;
		}
		if ( function_exists( 'assistec_correo_acceso_ya_enviado' ) && assistec_correo_acceso_ya_enviado( $user->ID ) ) {
			continue;
		}
		$pendientes[] = $user;
	}

	return $pendientes;
}

/**
 * Ruta del log acumulado del envío de una Red.
 *
 * @param int $red_id Usuario Red.
 * @return string
 */
function assistec_correo_acceso_cron_log_path( $red_id ) {
	if ( ! function_exists( 'assistec_import_talleres_asegurar_log_dir' ) ) {
		return '';
	}
	$dir = assistec_import_talleres_asegurar_log_dir();
	if ( '' === $dir ) {
		return '';
	}
	return trailingslashit( $dir ) . 'correo-acceso-red' . absint( $red_id ) . '.log';
}

/**
 * Añade una línea al log del cron de correo de acceso.
 *
 * @param int    $red_id Usuario Red.
 * @param string $mensaje Texto.
 * @return bool
 */
function assistec_correo_acceso_cron_log( $red_id, $mensaje ) {
	$path = assistec_correo_acceso_cron_log_path( $red_id );
	if ( '' === $path ) {
		return false;
	}
	$linea = '[' . gmdate( 'Y-m-d H:i:s' ) . ' UTC] ' . $mensaje . "\n";
	return false !== file_put_contents( $path, $linea, FILE_APPEND | LOCK_EX );
}

/**
 * Envía un lote de correos de acceso de una Red.
 *
 * @param int $red_id Usuario Red.
 * @param int $lote   Máximo de correos en esta pasada.
 * @return array{ok:int,error:int,pendientes:int,mensaje:string}
 */
function assistec_procesar_lote_correo_acceso( $red_id, $lote = ASSISTEC_CORREO_ACCESO_LOTE ) {
	$red_id = absint( $red_id );
	$lote   = max( 1, absint( $lote ) );
	$result = array(
		'ok'         => 0,
		'error'      => 0,
		'pendientes' => 0,
		'mensaje'    => '',
	);

	if ( ! $red_id || ! function_exists( 'assistec_usuario_tiene_rol' ) || ! assistec_usuario_tiene_rol( $red_id, 'um_red-de-talleres' ) ) {
		$result['mensaje'] = 'La Red indicada no es válida.';
		assistec_correo_acceso_cron_log( $red_id, 'ERROR: ' . $result['mensaje'] );
		return $result;
	}

	if ( function_exists( 'assistec_estado_red' ) && 'activa' !== assistec_estado_red( $red_id ) ) {
		$result['mensaje'] = 'La Red no está activa; no se envían correos.';
		assistec_correo_acceso_cron_log( $red_id, 'ERROR: ' . $result['mensaje'] );
		return $result;
	}

	$dir = function_exists( 'assistec_import_talleres_asegurar_log_dir' ) ? assistec_import_talleres_asegurar_log_dir() : '';
	if ( '' === $dir ) {
		$result['mensaje'] = 'No se pudo crear el directorio de logs.';
		return $result;
	}

	$lock_path = trailingslashit( $dir ) . 'correo-acceso-red' . $red_id . '.lock';
	$lock      = fopen( $lock_path, 'c' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	if ( ! $lock || ! flock( $lock, LOCK_EX | LOCK_NB ) ) {
		if ( $lock ) {
			fclose( $lock ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		$result['mensaje'] = 'Ya hay un lote en ejecución para esta Red.';
		assistec_correo_acceso_cron_log( $red_id, $result['mensaje'] );
		return $result;
	}

	$pendientes           = assistec_talleres_pendientes_correo_acceso( $red_id );
	$result['pendientes'] = count( $pendientes );
	$fin_option           = 'assistec_correo_acceso_cron_fin_' . $red_id;

	if ( ! $pendientes ) {
		$result['mensaje'] = 'Cola vacía. No hay talleres pendientes de correo de acceso.';
		if ( '1' !== (string) get_option( $fin_option, '0' ) ) {
			assistec_correo_acceso_cron_log( $red_id, $result['mensaje'] );
			update_option( $fin_option, '1', false );
		}
		flock( $lock, LOCK_UN );
		fclose( $lock ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return $result;
	}

	delete_option( $fin_option );

	$lote_users = array_slice( $pendientes, 0, $lote );
	assistec_correo_acceso_cron_log(
		$red_id,
		sprintf( 'Inicio lote. Pendientes=%d. En este lote=%d.', count( $pendientes ), count( $lote_users ) )
	);

	foreach ( $lote_users as $taller ) {
		$envio = assistec_enviar_correo_acceso_taller( (int) $taller->ID );
		if ( is_wp_error( $envio ) ) {
			$result['error']++;
			assistec_correo_acceso_cron_log(
				$red_id,
				sprintf( 'ERROR %s user_id=%d: %s', $taller->user_email, (int) $taller->ID, $envio->get_error_message() )
			);
			continue;
		}

		$result['ok']++;
		assistec_correo_acceso_cron_log(
			$red_id,
			sprintf( 'OK %s user_id=%d', $taller->user_email, (int) $taller->ID )
		);
	}

	$restantes            = assistec_talleres_pendientes_correo_acceso( $red_id );
	$result['pendientes'] = count( $restantes );
	$result['mensaje']    = sprintf(
		'Lote terminado. Enviados=%d. Errores=%d. Pendientes=%d.',
		$result['ok'],
		$result['error'],
		$result['pendientes']
	);
	assistec_correo_acceso_cron_log( $red_id, $result['mensaje'] );

	if ( 0 === $result['pendientes'] ) {
		assistec_correo_acceso_cron_log( $red_id, 'Cola vacía. Envío de esta Red terminado.' );
		update_option( $fin_option, '1', false );
	}

	flock( $lock, LOCK_UN );
	fclose( $lock ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

	return $result;
}
