<?php
/**
 * Importación masiva de talleres (CSV) desde el admin de WordPress.
 * Silencia correos de alta/bienvenida; el usuario recupera la contraseña al acceder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ASSISTEC_META_TALLER_IMPORTADO = '_assistec_taller_importado';
/** Columnas permitidas del CSV (orden de plantilla). */
const ASSISTEC_CSV_TALLER_HEADERS    = array( 'email', 'first_name', 'last_name', 'user_login', 'estado' );
/** Cabeceras obligatorias: deben existir en el CSV con ese nombre exacto. */
const ASSISTEC_CSV_TALLER_REQUIRED   = array( 'email', 'estado' );

/**
 * ¿Usuario creado por importación masiva?
 */
function assistec_usuario_es_taller_importado( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return false;
	}
	return (string) get_user_meta( $user_id, ASSISTEC_META_TALLER_IMPORTADO, true ) === '1';
}

/**
 * Flag de petición durante el lote de importación.
 */
function assistec_importando_talleres( $set = null ) {
	static $activo = false;
	if ( null !== $set ) {
		$activo = (bool) $set;
	}
	return $activo;
}

/**
 * ¿Hay que silenciar correos de alta/bienvenida para este destinatario?
 */
function assistec_debe_silenciar_alta_usuario( $user_id = 0 ) {
	if ( assistec_importando_talleres() ) {
		return true;
	}
	return assistec_usuario_es_taller_importado( $user_id );
}

/* -------------------------------------------------------------------------
 * Fase 4: silencio de alta / bienvenida (reset de contraseña permitido)
 * ---------------------------------------------------------------------- */

add_filter( 'wp_send_new_user_notification_to_user', 'assistec_silenciar_wp_new_user_to_user', 10, 2 );
add_filter( 'wp_send_new_user_notification_to_admin', 'assistec_silenciar_wp_new_user_to_admin', 10, 2 );

function assistec_silenciar_wp_new_user_to_user( $send, $user ) {
	$user_id = is_object( $user ) ? (int) $user->ID : absint( $user );
	return assistec_debe_silenciar_alta_usuario( $user_id ) ? false : $send;
}

function assistec_silenciar_wp_new_user_to_admin( $send, $user ) {
	$user_id = is_object( $user ) ? (int) $user->ID : absint( $user );
	return assistec_debe_silenciar_alta_usuario( $user_id ) ? false : $send;
}

add_filter( 'woocommerce_email_enabled_customer_new_account', 'assistec_silenciar_wc_new_account', 10, 2 );

function assistec_silenciar_wc_new_account( $enabled, $object ) {
	$user_id = 0;
	if ( is_object( $object ) && isset( $object->ID ) ) {
		$user_id = (int) $object->ID;
	} elseif ( is_numeric( $object ) ) {
		$user_id = (int) $object;
	}
	if ( ! $user_id && isset( $object->user_id ) ) {
		$user_id = (int) $object->user_id;
	}
	return assistec_debe_silenciar_alta_usuario( $user_id ) ? false : $enabled;
}

add_filter( 'um_disable_email_notification_sending', 'assistec_silenciar_um_alta', 10, 4 );

function assistec_silenciar_um_alta( $disabled, $email, $template, $args ) {
	if ( $disabled ) {
		return $disabled;
	}

	$permitidos = array(
		'resetpw_email',
		'changedpw_email',
		'password_changed',
		'reset_password',
	);
	if ( in_array( (string) $template, $permitidos, true ) ) {
		return false;
	}

	$user_id = 0;
	if ( is_array( $args ) && ! empty( $args['id'] ) ) {
		$user_id = absint( $args['id'] );
	} elseif ( is_email( $email ) ) {
		$user = get_user_by( 'email', $email );
		$user_id = $user ? (int) $user->ID : 0;
	}

	$plantillas_alta = array(
		'welcome_email',
		'checkmail_email',
		'approved_email',
		'rejection_email',
		'notification_new_user',
		'inactive_email',
	);

	if ( assistec_importando_talleres() ) {
		return true;
	}

	if ( $user_id && assistec_usuario_es_taller_importado( $user_id ) && in_array( (string) $template, $plantillas_alta, true ) ) {
		return true;
	}

	if ( $user_id && assistec_usuario_es_taller_importado( $user_id ) && '' === (string) $template ) {
		return true;
	}

	return $disabled;
}

/* -------------------------------------------------------------------------
 * Admin: menú, plantilla CSV, importación
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'assistec_menu_importacion_talleres' );

function assistec_menu_importacion_talleres() {
	add_users_page(
		'Importar talleres CSV',
		'Importar talleres CSV',
		'create_users',
		'assistec-importar-talleres',
		'assistec_render_pagina_importacion_talleres'
	);
}

add_action( 'admin_init', 'assistec_manejar_acciones_importacion_talleres' );

function assistec_manejar_acciones_importacion_talleres() {
	if ( empty( $_GET['page'] ) || 'assistec-importar-talleres' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( ! current_user_can( 'create_users' ) ) {
		return;
	}

	// Descarga de plantilla CSV.
	if ( ! empty( $_GET['assistec_csv_template'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'assistec_csv_template' );
		assistec_descargar_plantilla_csv_talleres();
		exit;
	}

	// Procesar importación.
	if ( empty( $_POST['assistec_importar_talleres'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	check_admin_referer( 'assistec_importar_talleres' );

	$resultado = assistec_procesar_importacion_talleres_post();
	set_transient( 'assistec_import_talleres_resultado_' . get_current_user_id(), $resultado, HOUR_IN_SECONDS );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'             => 'assistec-importar-talleres',
				'assistec_done'    => 1,
			),
			admin_url( 'users.php' )
		)
	);
	exit;
}

function assistec_descargar_plantilla_csv_talleres() {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=plantilla-talleres-assistec.csv' );

	$out = fopen( 'php://output', 'w' );
	// BOM UTF-8 para Excel.
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, ASSISTEC_CSV_TALLER_HEADERS, ';' );
	fputcsv( $out, array( 'nuevo@taller.com', 'Nombre', 'Apellidos', '', 'activa' ), ';' );
	fputcsv( $out, array( 'existente@taller.com', '', '', '', 'inactiva' ), ';' );
	fclose( $out );
}

function assistec_listado_redes_para_importacion() {
	$users = get_users(
		array(
			'role'    => 'um_red-de-talleres',
			'orderby' => 'display_name',
			'order'   => 'ASC',
			'number'  => -1,
		)
	);
	$lista = array();
	foreach ( $users as $u ) {
		$limite = function_exists( 'assistec_limite_licencias_red' ) ? assistec_limite_licencias_red( $u->ID ) : null;
		$usados = function_exists( 'assistec_contar_talleres_de_red' ) ? assistec_contar_talleres_de_red( $u->ID ) : 0;
		$estado = function_exists( 'assistec_estado_red' ) ? assistec_estado_red( $u->ID ) : '';
		$lista[] = array(
			'id'     => (int) $u->ID,
			'label'  => sprintf( '%s <%s>', $u->display_name, $u->user_email ),
			'limite' => $limite,
			'usados' => $usados,
			'estado' => $estado,
		);
	}
	return $lista;
}

function assistec_render_pagina_importacion_talleres() {
	if ( ! current_user_can( 'create_users' ) ) {
		wp_die( esc_html__( 'No tienes permisos.', 'assistec' ) );
	}

	$redes     = assistec_listado_redes_para_importacion();
	$resultado = null;
	if ( ! empty( $_GET['assistec_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$resultado = get_transient( 'assistec_import_talleres_resultado_' . get_current_user_id() );
		delete_transient( 'assistec_import_talleres_resultado_' . get_current_user_id() );
	}

	$tpl_url = wp_nonce_url(
		add_query_arg(
			array(
				'page'                  => 'assistec-importar-talleres',
				'assistec_csv_template' => 1,
			),
			admin_url( 'users.php' )
		),
		'assistec_csv_template'
	);
	?>
	<div class="wrap">
		<h1>Importar / gestionar talleres CSV</h1>
		<p>
			<strong>Alta:</strong> email nuevo → crea <code>um_taller</code> vinculado a la Red (sin correo de bienvenida; acceso vía «Olvidé mi contraseña»).
			<strong>Baja (cortar acceso):</strong> email ya existente de esa Red → pone <code>estado=inactiva</code> y sincroniza (no borra el usuario ni libera licencia).
			<strong>Reactivar:</strong> <code>estado=activa</code> en un taller existente de la Red.
		</p>
		<p>
			<a class="button" href="<?php echo esc_url( $tpl_url ); ?>">Descargar plantilla CSV</a>
			<span class="description">
				Cabeceras exactas: <code>email</code>; <code>first_name</code>; <code>last_name</code>; <code>user_login</code>; <code>estado</code>
				(<code>activa</code>|<code>inactiva</code>). Obligatorias: <code>email</code> y <code>estado</code>. Separador <code>;</code>.
				Si indicas <code>user_login</code> en una fila existente, debe coincidir con el de WordPress.
			</span>
		</p>

		<?php if ( is_array( $resultado ) ) : ?>
			<?php assistec_render_resultado_importacion_talleres( $resultado ); ?>
		<?php endif; ?>

		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'users.php?page=assistec-importar-talleres' ) ); ?>">
			<?php wp_nonce_field( 'assistec_importar_talleres' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="assistec_red_id">Red de talleres</label></th>
					<td>
						<select name="assistec_red_id" id="assistec_red_id" required>
							<option value="">— Selecciona —</option>
							<?php foreach ( $redes as $red ) : ?>
								<?php
								$cupo = null === $red['limite']
									? 'sin límite configurado'
									: sprintf( '%d/%d licencias', $red['usados'], $red['limite'] );
								$est = $red['estado'] ? ' · ' . $red['estado'] : '';
								?>
								<option value="<?php echo esc_attr( (string) $red['id'] ); ?>">
									<?php echo esc_html( $red['label'] . ' (' . $cupo . $est . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="assistec_csv">Archivo CSV</label></th>
					<td>
						<input type="file" name="assistec_csv" id="assistec_csv" accept=".csv,text/csv" required />
					</td>
				</tr>
				<tr>
					<th scope="row">Simulación</th>
					<td>
						<label>
							<input type="checkbox" name="assistec_dry_run" value="1" />
							Solo validar (no crear usuarios)
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Importar', 'primary', 'assistec_importar_talleres' ); ?>
		</form>
	</div>
	<?php
}

function assistec_render_resultado_importacion_talleres( array $resultado ) {
	$ok      = isset( $resultado['ok'] ) ? (int) $resultado['ok'] : 0;
	$errores = isset( $resultado['errores'] ) ? (int) $resultado['errores'] : 0;
	$dry     = ! empty( $resultado['dry_run'] );
	$class   = $errores && ! $ok ? 'notice-error' : ( $errores ? 'notice-warning' : 'notice-success' );
	?>
	<div class="notice <?php echo esc_attr( $class ); ?> is-dismissible">
		<p>
			<?php
			echo esc_html(
				sprintf(
					'%s Completados: %d. Con error: %d.',
					$dry ? '[Simulación]' : '[Importación]',
					$ok,
					$errores
				)
			);
			?>
		</p>
		<?php if ( ! empty( $resultado['mensaje_global'] ) ) : ?>
			<p><strong><?php echo esc_html( $resultado['mensaje_global'] ); ?></strong></p>
		<?php endif; ?>
	</div>
	<?php if ( ! empty( $resultado['filas'] ) && is_array( $resultado['filas'] ) ) : ?>
		<table class="widefat striped" style="max-width:960px;margin-top:12px;">
			<thead>
				<tr>
					<th>Fila</th>
					<th>Email</th>
					<th>User ID</th>
					<th>Estado</th>
					<th>Mensaje</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $resultado['filas'] as $fila ) : ?>
					<tr>
						<td><?php echo esc_html( (string) ( $fila['linea'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $fila['email'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( ! empty( $fila['user_id'] ) ? (string) $fila['user_id'] : '—' ); ?></td>
						<td><?php echo esc_html( (string) ( $fila['status'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $fila['message'] ?? '' ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif;
}

function assistec_procesar_importacion_talleres_post() {
	$red_id  = isset( $_POST['assistec_red_id'] ) ? absint( $_POST['assistec_red_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$dry_run = ! empty( $_POST['assistec_dry_run'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	$vacio = array(
		'ok'             => 0,
		'errores'        => 0,
		'dry_run'        => $dry_run,
		'mensaje_global' => '',
		'filas'          => array(),
	);

	if ( ! $red_id || ! function_exists( 'assistec_usuario_tiene_rol' ) || ! assistec_usuario_tiene_rol( $red_id, 'um_red-de-talleres' ) ) {
		$vacio['errores']        = 1;
		$vacio['mensaje_global'] = 'Selecciona una Red de talleres válida.';
		return $vacio;
	}

	if ( function_exists( 'assistec_estado_red' ) && 'activa' !== assistec_estado_red( $red_id ) ) {
		$vacio['errores']        = 1;
		$vacio['mensaje_global'] = 'La Red debe estar en estado Activa para importar talleres.';
		return $vacio;
	}

	if ( empty( $_FILES['assistec_csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['assistec_csv']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$vacio['errores']        = 1;
		$vacio['mensaje_global'] = 'Sube un archivo CSV.';
		return $vacio;
	}

	$parsed = assistec_parsear_csv_talleres( $_FILES['assistec_csv']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( is_wp_error( $parsed ) ) {
		$vacio['errores']        = 1;
		$vacio['mensaje_global'] = $parsed->get_error_message();
		return $vacio;
	}

	return assistec_importar_talleres_desde_filas( $red_id, $parsed, $dry_run );
}

/**
 * @return array|WP_Error Lista de filas normalizadas.
 */
function assistec_parsear_csv_talleres( $path ) {
	$raw = file_get_contents( $path );
	if ( false === $raw || '' === trim( $raw ) ) {
		return new WP_Error( 'assistec_csv_vacio', 'El CSV está vacío.' );
	}

	// Quitar BOM.
	if ( strncmp( $raw, "\xEF\xBB\xBF", 3 ) === 0 ) {
		$raw = substr( $raw, 3 );
	}

	$delimiter = ( substr_count( $raw, ';' ) >= substr_count( $raw, ',' ) ) ? ';' : ',';
	$lines     = preg_split( '/\r\n|\n|\r/', $raw );
	$lines     = array_values( array_filter( $lines, static function ( $l ) {
		return trim( $l ) !== '';
	} ) );

	if ( count( $lines ) < 2 ) {
		return new WP_Error( 'assistec_csv_cabecera', 'El CSV debe tener cabecera y al menos una fila de datos.' );
	}

	$header = str_getcsv( array_shift( $lines ), $delimiter );
	$header = array_map( static function ( $h ) {
		return strtolower( trim( (string) $h ) );
	}, $header );

	// Rechazar columnas desconocidas (evita CSV de otro proceso / tipografías).
	$permitidas = ASSISTEC_CSV_TALLER_HEADERS;
	$desconocidas = array();
	foreach ( $header as $h ) {
		if ( $h === '' ) {
			continue;
		}
		if ( ! in_array( $h, $permitidas, true ) ) {
			$desconocidas[] = $h;
		}
	}
	if ( $desconocidas ) {
		return new WP_Error(
			'assistec_csv_columnas',
			'Columnas no reconocidas en la cabecera: ' . implode( ', ', $desconocidas ) . '. Usa la plantilla (permitidas: ' . implode( ', ', $permitidas ) . ').'
		);
	}

	$map = array();
	foreach ( ASSISTEC_CSV_TALLER_HEADERS as $col ) {
		$idx = array_search( $col, $header, true );
		if ( false !== $idx ) {
			$map[ $col ] = (int) $idx;
		}
	}

	foreach ( ASSISTEC_CSV_TALLER_REQUIRED as $col ) {
		if ( ! isset( $map[ $col ] ) ) {
			return new WP_Error(
				'assistec_csv_obligatoria',
				sprintf( 'Falta la columna obligatoria «%s» en la cabecera (debe coincidir exactamente con la plantilla).', $col )
			);
		}
	}

	$filas = array();
	$linea = 1; // cabecera
	foreach ( $lines as $line ) {
		$linea++;
		$cols = str_getcsv( $line, $delimiter );
		$filas[] = array(
			'linea'      => $linea,
			'email'      => trim( (string) ( $cols[ $map['email'] ] ?? '' ) ),
			'first_name' => isset( $map['first_name'] ) ? trim( (string) ( $cols[ $map['first_name'] ] ?? '' ) ) : '',
			'last_name'  => isset( $map['last_name'] ) ? trim( (string) ( $cols[ $map['last_name'] ] ?? '' ) ) : '',
			'user_login' => isset( $map['user_login'] ) ? trim( (string) ( $cols[ $map['user_login'] ] ?? '' ) ) : '',
			'estado'     => strtolower( trim( (string) ( $cols[ $map['estado'] ] ?? '' ) ) ),
		);
	}

	return $filas;
}

function assistec_importar_talleres_desde_filas( $red_id, array $filas, $dry_run ) {
	$red_id  = absint( $red_id );
	$result  = array(
		'ok'             => 0,
		'errores'        => 0,
		'dry_run'        => (bool) $dry_run,
		'mensaje_global' => '',
		'filas'          => array(),
	);

	$emails_lote = array();
	$logins_lote = array();
	$altas       = array();
	$cambios     = array();

	foreach ( $filas as $fila ) {
		$email = sanitize_email( $fila['email'] );
		if ( ! is_email( $email ) ) {
			$result['errores']++;
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $fila['email'],
				'user_id' => 0,
				'status'  => 'error',
				'message' => 'Email no válido.',
			);
			continue;
		}

		$key = strtolower( $email );
		if ( isset( $emails_lote[ $key ] ) ) {
			$result['errores']++;
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $email,
				'user_id' => 0,
				'status'  => 'error',
				'message' => 'Email duplicado en el CSV.',
			);
			continue;
		}
		$emails_lote[ $key ] = true;

		$estado = $fila['estado'];
		if ( ! in_array( $estado, array( 'activa', 'inactiva' ), true ) ) {
			$result['errores']++;
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $email,
				'user_id' => 0,
				'status'  => 'error',
				'message' => 'estado debe ser «activa» o «inactiva».',
			);
			continue;
		}

		$existing_id = email_exists( $email );

		if ( $existing_id ) {
			$check = assistec_validar_taller_existente_para_csv( $red_id, (int) $existing_id, $fila );
			if ( is_wp_error( $check ) ) {
				$result['errores']++;
				$result['filas'][] = array(
					'linea'   => $fila['linea'],
					'email'   => $email,
					'user_id' => (int) $existing_id,
					'status'  => 'error',
					'message' => $check->get_error_message(),
				);
				continue;
			}

			$fila['email']      = $email;
			$fila['estado']     = $estado;
			$fila['user_id']    = (int) $existing_id;
			$fila['first_name'] = sanitize_text_field( $fila['first_name'] );
			$fila['last_name']  = sanitize_text_field( $fila['last_name'] );
			$fila['accion']     = 'update';
			$cambios[]          = $fila;
			continue;
		}

		// Alta nueva.
		$login = $fila['user_login'] !== '' ? sanitize_user( $fila['user_login'], true ) : sanitize_user( (string) strstr( $email, '@', true ), true );
		if ( $login === '' ) {
			$login = 'taller' . wp_generate_password( 6, false, false );
		}
		$login = assistec_login_unico_taller( $login, $logins_lote );
		if ( $login === '' || username_exists( $login ) || isset( $logins_lote[ strtolower( $login ) ] ) ) {
			$result['errores']++;
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $email,
				'user_id' => 0,
				'status'  => 'error',
				'message' => 'No se pudo generar un user_login único.',
			);
			continue;
		}
		$logins_lote[ strtolower( $login ) ] = true;

		$fila['email']      = $email;
		$fila['user_login'] = $login;
		$fila['first_name'] = sanitize_text_field( $fila['first_name'] );
		$fila['last_name']  = sanitize_text_field( $fila['last_name'] );
		$fila['estado']     = $estado;
		$fila['accion']     = 'create';
		$altas[]            = $fila;
	}

	$limite = function_exists( 'assistec_limite_licencias_red' ) ? assistec_limite_licencias_red( $red_id ) : null;
	$usados = function_exists( 'assistec_contar_talleres_de_red' ) ? assistec_contar_talleres_de_red( $red_id ) : 0;

	if ( $altas ) {
		if ( null === $limite ) {
			$result['errores']++;
			$result['mensaje_global'] = 'La red no tiene un límite de licencias configurado; no se pueden crear altas.';
			return $result;
		}
		if ( ( $usados + count( $altas ) ) > $limite ) {
			$result['errores']       += count( $altas ) + count( $cambios );
			$result['mensaje_global'] = sprintf(
				'Límite de licencias insuficiente para las altas: la Red tiene %d/%d y el CSV aporta %d altas nuevas. No se ha aplicado ningún cambio del lote.',
				$usados,
				$limite,
				count( $altas )
			);
			foreach ( array_merge( $altas, $cambios ) as $fila ) {
				$result['filas'][] = array(
					'linea'   => $fila['linea'],
					'email'   => $fila['email'],
					'user_id' => isset( $fila['user_id'] ) ? (int) $fila['user_id'] : 0,
					'status'  => 'error',
					'message' => 'Abortado: el lote de altas supera el cupo de licencias.',
				);
			}
			return $result;
		}
	}

	$pendientes = array_merge( $altas, $cambios );

	if ( $dry_run ) {
		foreach ( $pendientes as $fila ) {
			$result['ok']++;
			$msg = ( 'create' === $fila['accion'] )
				? sprintf( 'Simulación OK: se crearía con estado %s.', $fila['estado'] )
				: sprintf( 'Simulación OK: se actualizaría a estado %s (user_id %d).', $fila['estado'], $fila['user_id'] );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $fila['email'],
				'user_id' => isset( $fila['user_id'] ) ? (int) $fila['user_id'] : 0,
				'status'  => 'ok',
				'message' => $msg,
			);
		}
		$result['mensaje_global'] = 'Simulación correcta. Ningún cambio aplicado.';
		return $result;
	}

	assistec_importando_talleres( true );

	foreach ( $pendientes as $fila ) {
		if ( 'create' === $fila['accion'] ) {
			$creado = assistec_crear_taller_importado( $red_id, $fila );
			if ( is_wp_error( $creado ) ) {
				$result['errores']++;
				$result['filas'][] = array(
					'linea'   => $fila['linea'],
					'email'   => $fila['email'],
					'user_id' => 0,
					'status'  => 'error',
					'message' => $creado->get_error_message(),
				);
				continue;
			}
			$result['ok']++;
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $fila['email'],
				'user_id' => (int) $creado,
				'status'  => 'ok',
				'message' => sprintf( 'Creado con estado %s.', $fila['estado'] ),
			);
			continue;
		}

		$upd = assistec_actualizar_taller_desde_csv( $red_id, $fila );
		if ( is_wp_error( $upd ) ) {
			$result['errores']++;
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $fila['email'],
				'user_id' => (int) $fila['user_id'],
				'status'  => 'error',
				'message' => $upd->get_error_message(),
			);
			continue;
		}

		$result['ok']++;
		$result['filas'][] = array(
			'linea'   => $fila['linea'],
			'email'   => $fila['email'],
			'user_id' => (int) $fila['user_id'],
			'status'  => 'ok',
			'message' => (string) $upd,
		);
	}

	assistec_importando_talleres( false );

	if ( function_exists( 'assistec_log_corporativo' ) ) {
		assistec_log_corporativo(
			sprintf(
				'Importación/gestión CSV talleres Red %d: ok=%d errores=%d (admin %d)',
				$red_id,
				$result['ok'],
				$result['errores'],
				get_current_user_id()
			)
		);
	}

	return $result;
}

/**
 * Comprueba que el usuario WP coincide con la fila CSV y pertenece a la Red.
 *
 * @return true|WP_Error
 */
function assistec_validar_taller_existente_para_csv( $red_id, $user_id, array $fila ) {
	$red_id  = absint( $red_id );
	$user_id = absint( $user_id );
	$user    = get_userdata( $user_id );
	if ( ! $user ) {
		return new WP_Error( 'assistec_csv_user', 'Usuario no encontrado.' );
	}

	if ( ! function_exists( 'assistec_usuario_tiene_rol' ) || ! assistec_usuario_tiene_rol( $user_id, 'um_taller' ) ) {
		return new WP_Error( 'assistec_csv_rol', 'El email existe pero no tiene rol um_taller; no se modifica.' );
	}

	$padre = function_exists( 'assistec_id_padre_taller' ) ? assistec_id_padre_taller( $user_id ) : 0;
	if ( (int) $padre !== (int) $red_id ) {
		return new WP_Error(
			'assistec_csv_red',
			sprintf(
				'El taller no pertenece a la Red seleccionada (ID Padre en WP: %s).',
				$padre ? (string) $padre : 'vacío'
			)
		);
	}

	// Si el CSV trae user_login, debe coincidir exactamente con el de la BBDD.
	if ( $fila['user_login'] !== '' ) {
		$login_csv = sanitize_user( $fila['user_login'], true );
		if ( strtolower( $login_csv ) !== strtolower( $user->user_login ) ) {
			return new WP_Error(
				'assistec_csv_login',
				sprintf(
					'user_login del CSV (%s) no coincide con el de WordPress (%s).',
					$login_csv,
					$user->user_login
				)
			);
		}
	}

	// Si trae nombre/apellidos, deben coincidir con la BBDD (evita pisar otro registro por error).
	if ( $fila['first_name'] !== '' ) {
		$db_fn = (string) get_user_meta( $user_id, 'first_name', true );
		if ( strcasecmp( trim( $fila['first_name'] ), trim( $db_fn ) ) !== 0 ) {
			return new WP_Error(
				'assistec_csv_fn',
				sprintf( 'first_name del CSV (%s) no coincide con el de WordPress (%s). Déjalo vacío para no comprobarlo.', $fila['first_name'], $db_fn )
			);
		}
	}
	if ( $fila['last_name'] !== '' ) {
		$db_ln = (string) get_user_meta( $user_id, 'last_name', true );
		if ( strcasecmp( trim( $fila['last_name'] ), trim( $db_ln ) ) !== 0 ) {
			return new WP_Error(
				'assistec_csv_ln',
				sprintf( 'last_name del CSV (%s) no coincide con el de WordPress (%s). Déjalo vacío para no comprobarlo.', $fila['last_name'], $db_ln )
			);
		}
	}

	return true;
}

/**
 * @return string|WP_Error Mensaje de éxito.
 */
function assistec_actualizar_taller_desde_csv( $red_id, array $fila ) {
	$user_id = absint( $fila['user_id'] );
	$estado  = $fila['estado'];

	$actual = function_exists( 'assistec_estado_taller' ) ? assistec_estado_taller( $user_id ) : '';
	if ( $actual === $estado ) {
		return sprintf( 'Sin cambios: ya estaba %s.', $estado );
	}

	update_user_meta( $user_id, 'taller_estado_suscripcion', $estado );
	if ( function_exists( 'update_field' ) ) {
		update_field( 'taller_estado_suscripcion', $estado, 'user_' . $user_id );
	}

	// Mantener vínculo con la Red seleccionada.
	update_user_meta( $user_id, 'taller_id_padre', (string) absint( $red_id ) );
	if ( function_exists( 'update_field' ) ) {
		update_field( 'taller_id_padre', absint( $red_id ), 'user_' . $user_id );
	}

	if ( function_exists( 'assistec_sincronizar_usuario_corporativo' ) ) {
		assistec_sincronizar_usuario_corporativo( $user_id );
	}

	if ( 'inactiva' === $estado ) {
		return 'Baja aplicada: acceso cortado (estado inactiva) y sync corporativo.';
	}
	return 'Reactivado: estado activa y sync corporativo.';
}

function assistec_login_unico_taller( $base, array $reservados = array() ) {
	$base = sanitize_user( $base, true );
	if ( $base === '' ) {
		$base = 'taller';
	}
	$login = $base;
	$i     = 1;
	while ( ( username_exists( $login ) || isset( $reservados[ strtolower( $login ) ] ) ) && $i < 1000 ) {
		$login = $base . $i;
		$i++;
	}
	if ( username_exists( $login ) || isset( $reservados[ strtolower( $login ) ] ) ) {
		return '';
	}
	return $login;
}

/**
 * @return int|WP_Error User ID.
 */
function assistec_crear_taller_importado( $red_id, array $fila ) {
	$password = wp_generate_password( 20, true, true );

	$user_id = wp_insert_user(
		array(
			'user_login'   => $fila['user_login'],
			'user_email'   => $fila['email'],
			'user_pass'    => $password,
			'first_name'   => $fila['first_name'],
			'last_name'    => $fila['last_name'],
			'display_name' => trim( $fila['first_name'] . ' ' . $fila['last_name'] ) ?: $fila['user_login'],
			'role'         => 'um_taller',
		)
	);

	if ( is_wp_error( $user_id ) ) {
		return $user_id;
	}

	$user = new WP_User( $user_id );
	$user->set_role( 'um_taller' );

	$estado = ( ! empty( $fila['estado'] ) && in_array( $fila['estado'], array( 'activa', 'inactiva' ), true ) )
		? $fila['estado']
		: 'activa';

	update_user_meta( $user_id, 'taller_id_padre', (string) absint( $red_id ) );
	update_user_meta( $user_id, 'taller_estado_suscripcion', $estado );
	update_user_meta( $user_id, ASSISTEC_META_TALLER_IMPORTADO, '1' );
	update_user_meta( $user_id, ASSISTEC_META_TALLER_IMPORTADO . '_at', gmdate( 'Y-m-d H:i:s' ) );

	if ( function_exists( 'update_field' ) ) {
		update_field( 'taller_id_padre', absint( $red_id ), 'user_' . $user_id );
		update_field( 'taller_estado_suscripcion', $estado, 'user_' . $user_id );
	}

	if ( function_exists( 'assistec_sincronizar_usuario_corporativo' ) ) {
		assistec_sincronizar_usuario_corporativo( $user_id );
	}

	return (int) $user_id;
}
