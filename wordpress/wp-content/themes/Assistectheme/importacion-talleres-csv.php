<?php
/**
 * Importación masiva de talleres (CSV) desde el admin de WordPress.
 * Silencia correos de alta/bienvenida; el usuario recupera la contraseña al acceder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ASSISTEC_META_TALLER_IMPORTADO = '_assistec_taller_importado';
/** Option WP: switch persistente de log en archivo (0/1). */
const ASSISTEC_OPTION_LOG_ARCHIVO    = 'assistec_import_talleres_log_archivo';
/** Cabecera CSV de estado (incluye leyenda 1/0). */
const ASSISTEC_CSV_TALLER_HEADER_ESTADO = 'estado (1=activa, 0=inactiva)';
/** Columnas permitidas del CSV en castellano (orden de plantilla). */
const ASSISTEC_CSV_TALLER_HEADERS       = array(
	'correo',
	'nombre',
	'apellidos',
	'nombre_taller',
	'contacto',
	'telefono',
	'telefono2',
	'direccion',
	'cp',
	'localidad',
	'provincia',
	ASSISTEC_CSV_TALLER_HEADER_ESTADO,
);
/** Cabeceras obligatorias: deben existir en el CSV con ese nombre exacto. */
const ASSISTEC_CSV_TALLER_REQUIRED      = array( 'correo', ASSISTEC_CSV_TALLER_HEADER_ESTADO );
/**
 * Mapa cabecera CSV (castellano) → clave interna de fila.
 *
 * @var array<string,string>
 */
const ASSISTEC_CSV_TALLER_HEADER_MAP    = array(
	'correo'                            => 'email',
	'nombre'                            => 'first_name',
	'apellidos'                         => 'last_name',
	'nombre_taller'                     => 'display_name',
	'contacto'                          => 'contacto',
	'telefono'                          => 'telefono',
	'telefono2'                         => 'telefono2',
	'direccion'                         => 'direccion',
	'cp'                                => 'cp',
	'localidad'                         => 'localidad',
	'provincia'                         => 'provincia',
	ASSISTEC_CSV_TALLER_HEADER_ESTADO   => 'estado',
);
/** Metas WP de contacto (clave interna → meta). */
const ASSISTEC_CSV_TALLER_CONTACT_METAS = array(
	'contacto'  => 'taller_contacto',
	'telefono'  => 'taller_telefono',
	'telefono2' => 'taller_telefono2',
	'direccion' => 'taller_direccion',
	'cp'        => 'taller_cp',
	'localidad' => 'taller_localidad',
	'provincia' => 'taller_provincia',
);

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
 * Log de archivo: switch persistente + rutas
 * ---------------------------------------------------------------------- */

function assistec_import_talleres_log_archivo_activo() {
	return (string) get_option( ASSISTEC_OPTION_LOG_ARCHIVO, '0' ) === '1';
}

function assistec_import_talleres_log_dir() {
	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		return '';
	}
	return trailingslashit( $upload['basedir'] ) . 'assistec-import-talleres';
}

function assistec_import_talleres_asegurar_log_dir() {
	$dir = assistec_import_talleres_log_dir();
	if ( '' === $dir ) {
		return '';
	}
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	$index = trailingslashit( $dir ) . 'index.php';
	if ( ! file_exists( $index ) ) {
		file_put_contents( $index, "<?php\n// Silence is golden.\n" );
	}
	$htaccess = trailingslashit( $dir ) . '.htaccess';
	if ( ! file_exists( $htaccess ) ) {
		file_put_contents( $htaccess, "Deny from all\n" );
	}
	return is_dir( $dir ) && is_writable( $dir ) ? $dir : '';
}

/**
 * Añade una línea al acumulador de log del resultado.
 *
 * @param array  $result Resultado por referencia.
 * @param string $mensaje Texto.
 */
function assistec_import_log_linea( array &$result, $mensaje ) {
	if ( ! isset( $result['log_lines'] ) || ! is_array( $result['log_lines'] ) ) {
		$result['log_lines'] = array();
	}
	$result['log_lines'][] = '[' . gmdate( 'Y-m-d H:i:s' ) . ' UTC] ' . $mensaje;
}

/**
 * Escribe el log detallado a fichero si el switch está activo.
 *
 * @param array $result Resultado (se añade log_file / log_file_basename).
 */
function assistec_import_talleres_escribir_log_archivo( array &$result, $red_id = 0 ) {
	if ( ! assistec_import_talleres_log_archivo_activo() ) {
		return;
	}
	$dir = assistec_import_talleres_asegurar_log_dir();
	if ( '' === $dir ) {
		assistec_import_log_linea( $result, 'ERROR: no se pudo crear el directorio de logs.' );
		return;
	}

	$basename = sprintf(
		'import-%s-red%d-u%d.log',
		gmdate( 'Ymd-His' ),
		absint( $red_id ),
		get_current_user_id()
	);
	$path = trailingslashit( $dir ) . $basename;
	$lines = isset( $result['log_lines'] ) && is_array( $result['log_lines'] ) ? $result['log_lines'] : array();
	$body  = implode( "\n", $lines ) . "\n";
	$ok    = ( false !== file_put_contents( $path, $body ) );
	if ( $ok ) {
		$result['log_file']          = $path;
		$result['log_file_basename'] = $basename;
		assistec_import_log_linea( $result, 'Log de archivo guardado: ' . $basename );
		// Reescribir con la línea final incluida.
		$lines = $result['log_lines'];
		file_put_contents( $path, implode( "\n", $lines ) . "\n" );
	} else {
		assistec_import_log_linea( $result, 'ERROR: no se pudo escribir el log de archivo.' );
	}
}

/* -------------------------------------------------------------------------
 * Admin: menú, plantilla CSV, importación, switch log, descarga log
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

	// Descarga de log de archivo.
	if ( ! empty( $_GET['assistec_csv_log'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'assistec_csv_log_download' );
		assistec_descargar_log_importacion_talleres( sanitize_file_name( wp_unslash( (string) $_GET['assistec_csv_log'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		exit;
	}

	// Switch persistente de log en archivo.
	if ( ! empty( $_POST['assistec_toggle_log_archivo'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		check_admin_referer( 'assistec_toggle_log_archivo' );
		$nuevo = ! empty( $_POST['assistec_log_archivo_on'] ) ? '1' : '0'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_option( ASSISTEC_OPTION_LOG_ARCHIVO, $nuevo, false );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                   => 'assistec-importar-talleres',
					'assistec_log_switched'  => 1,
				),
				admin_url( 'users.php' )
			)
		);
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
				'page'          => 'assistec-importar-talleres',
				'assistec_done' => 1,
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
	fclose( $out );
}

function assistec_descargar_log_importacion_talleres( $basename ) {
	$basename = sanitize_file_name( $basename );
	if ( '' === $basename || ! preg_match( '/^import-\d{8}-\d{6}-red\d+-u\d+\.log$/', $basename ) ) {
		wp_die( esc_html__( 'Archivo de log no válido.', 'assistec' ) );
	}
	$dir  = assistec_import_talleres_log_dir();
	$path = trailingslashit( $dir ) . $basename;
	$real_dir  = realpath( $dir );
	$real_path = realpath( $path );
	if ( ! $real_dir || ! $real_path || 0 !== strpos( $real_path, $real_dir ) || ! is_file( $real_path ) ) {
		wp_die( esc_html__( 'Log no encontrado.', 'assistec' ) );
	}
	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=' . $basename );
	header( 'Content-Length: ' . (string) filesize( $real_path ) );
	readfile( $real_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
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

	$log_activo = assistec_import_talleres_log_archivo_activo();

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
	$log_switched = ! empty( $_GET['assistec_log_switched'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<style>
		.assistec-import-wrap { max-width: 1100px; }
		.assistec-import-wrap .assistec-page-header {
			display: flex;
			align-items: flex-start;
			justify-content: space-between;
			gap: 16px;
			flex-wrap: wrap;
			margin: 8px 0 20px;
		}
		.assistec-import-wrap .assistec-page-header h1 {
			margin: 0;
			padding: 0;
			font-size: 23px;
			font-weight: 600;
			line-height: 1.3;
		}
		.assistec-import-wrap .assistec-page-header .assistec-subtitle {
			margin: 6px 0 0;
			color: #646970;
			max-width: 52rem;
		}
		.assistec-import-grid {
			display: grid;
			grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.9fr);
			gap: 16px;
			align-items: start;
			margin-bottom: 16px;
		}
		@media (max-width: 960px) {
			.assistec-import-grid { grid-template-columns: 1fr; }
		}
		.assistec-panel {
			background: #fff;
			border: 1px solid #c3c4c7;
			border-radius: 6px;
			box-shadow: 0 1px 1px rgba(0,0,0,.04);
		}
		.assistec-panel__head {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			padding: 12px 16px;
			border-bottom: 1px solid #dcdcde;
			background: #f6f7f7;
			border-radius: 6px 6px 0 0;
		}
		.assistec-panel__head h2 {
			margin: 0;
			padding: 0;
			font-size: 14px;
			font-weight: 600;
			line-height: 1.4;
		}
		.assistec-panel__body { padding: 16px; }
		.assistec-info {
			margin: 0 0 16px;
			padding: 12px 14px 12px 16px;
			background: #f0f6fc;
			border: 1px solid #c5d9ed;
			border-left: 4px solid #2271b1;
			border-radius: 4px;
			color: #1d2327;
			line-height: 1.55;
		}
		.assistec-info p { margin: 0 0 8px; }
		.assistec-info p:last-child { margin-bottom: 0; }
		.assistec-info strong { font-weight: 600; }
		.assistec-info code {
			font-size: 12px;
			background: #fff;
			border: 1px solid #c5d9ed;
			padding: 1px 5px;
			border-radius: 3px;
		}
		.assistec-cols-help {
			margin: 0;
			padding: 12px 14px;
			background: #f6f7f7;
			border: 1px solid #dcdcde;
			border-radius: 4px;
			line-height: 1.55;
			color: #50575e;
		}
		.assistec-cols-help code {
			font-size: 12px;
			background: #fff;
			border: 1px solid #dcdcde;
			padding: 1px 5px;
			border-radius: 3px;
			white-space: nowrap;
		}
		.assistec-form-table {
			width: 100%;
			border-collapse: collapse;
			margin: 0;
		}
		.assistec-form-table th {
			width: 160px;
			padding: 12px 12px 12px 0;
			vertical-align: top;
			text-align: left;
			font-weight: 600;
			color: #1d2327;
		}
		.assistec-form-table td {
			padding: 8px 0;
			vertical-align: middle;
		}
		.assistec-form-table select,
		.assistec-form-table input[type="file"] {
			max-width: 100%;
			width: 100%;
		}
		.assistec-form-actions {
			margin-top: 8px;
			padding-top: 12px;
			border-top: 1px solid #dcdcde;
			display: flex;
			align-items: center;
			gap: 12px;
			flex-wrap: wrap;
		}
		.assistec-form-actions .button-primary { margin: 0; }
		.assistec-setting-row {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			padding: 12px 0;
		}
		.assistec-setting-row + .assistec-setting-row {
			border-top: 1px solid #dcdcde;
		}
		.assistec-setting-row__text strong {
			display: block;
			margin-bottom: 2px;
			color: #1d2327;
		}
		.assistec-setting-row__text span {
			color: #646970;
			font-size: 12px;
			line-height: 1.4;
		}
		.assistec-switch-wrap {
			display: inline-flex;
			align-items: center;
			gap: 10px;
		}
		.assistec-switch {
			position: relative;
			display: inline-block;
			width: 48px;
			height: 26px;
			flex-shrink: 0;
		}
		.assistec-switch input {
			opacity: 0;
			width: 0;
			height: 0;
			position: absolute;
		}
		.assistec-switch-slider {
			position: absolute;
			cursor: pointer;
			inset: 0;
			background: #c3c4c7;
			border-radius: 26px;
			transition: background .2s ease;
		}
		.assistec-switch-slider::before {
			content: '';
			position: absolute;
			height: 20px;
			width: 20px;
			left: 3px;
			bottom: 3px;
			background: #fff;
			border-radius: 50%;
			transition: transform .2s ease;
			box-shadow: 0 1px 2px rgba(0,0,0,.25);
		}
		.assistec-switch input:checked + .assistec-switch-slider { background: #2271b1; }
		.assistec-switch input:focus-visible + .assistec-switch-slider {
			outline: 2px solid #2271b1;
			outline-offset: 2px;
		}
		.assistec-switch input:checked + .assistec-switch-slider::before { transform: translateX(22px); }
		.assistec-switch-state { font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
		.assistec-switch-state.is-on { color: #00a32a; }
		.assistec-switch-state.is-off { color: #646970; }
		.assistec-inline-notice {
			margin: 10px 0 0;
			padding: 8px 10px;
			border-left: 3px solid #2271b1;
			background: #f0f6fc;
			color: #1d2327;
		}
		.assistec-results { margin: 0 0 16px; }
		.assistec-results__summary {
			display: flex;
			flex-wrap: wrap;
			gap: 10px;
			margin: 0 0 12px;
		}
		.assistec-pill {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			padding: 6px 10px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			background: #f0f0f1;
			color: #1d2327;
		}
		.assistec-pill--ok { background: #edfaef; color: #007017; }
		.assistec-pill--err { background: #fcf0f1; color: #b32d2e; }
		.assistec-pill--dry { background: #f0f6fc; color: #135e96; }
		.assistec-status {
			display: inline-block;
			min-width: 2.5em;
			padding: 2px 8px;
			border-radius: 999px;
			font-size: 11px;
			font-weight: 700;
			text-transform: uppercase;
			text-align: center;
		}
		.assistec-status--ok { background: #edfaef; color: #007017; }
		.assistec-status--error { background: #fcf0f1; color: #b32d2e; }
		.assistec-results-table-wrap {
			overflow: auto;
			border: 1px solid #dcdcde;
			border-radius: 4px;
		}
		.assistec-results-table-wrap table { margin: 0; border: 0; }
		.assistec-log-pre {
			margin: 0;
			max-height: 320px;
			overflow: auto;
			background: #1d2327;
			color: #f0f0f1;
			padding: 14px 16px;
			border-radius: 4px;
			white-space: pre-wrap;
			font-size: 12px;
			line-height: 1.5;
		}
		.assistec-muted { color: #646970; }
	</style>

	<div class="wrap assistec-import-wrap">
		<div class="assistec-page-header">
			<div>
				<h1>Importar / gestionar talleres CSV</h1>
				<p class="assistec-subtitle">Alta, baja y actualización de talleres vinculados a una Red activa. Sin correo de bienvenida; el acceso se recupera con «Olvidé mi contraseña».</p>
			</div>
			<p style="margin:0;">
				<a class="button button-secondary" href="<?php echo esc_url( $tpl_url ); ?>">Descargar plantilla CSV</a>
			</p>
		</div>

		<?php if ( $log_switched ) : ?>
			<div class="notice notice-success is-dismissible"><p>Log de archivo <strong><?php echo $log_activo ? 'activado' : 'desactivado'; ?></strong>.</p></div>
		<?php endif; ?>

		<?php if ( is_array( $resultado ) ) : ?>
			<?php assistec_render_resultado_importacion_talleres( $resultado ); ?>
		<?php endif; ?>

		<div class="assistec-info" role="note">
			<p><strong>Alta:</strong> si el email es nuevo, se crea un usuario <code>um_taller</code> vinculado a la Red seleccionada (sin correo de bienvenida).</p>
			<p><strong>Baja:</strong> si el email ya existe en esa Red, <code>estado=0</code> corta el acceso; no se borra el usuario ni se libera la licencia.</p>
			<p><strong>Reactivar:</strong> con <code>estado=1</code> en un taller existente se restaura el acceso y se sincroniza con el cuadro de mando.</p>
		</div>

		<div class="assistec-import-grid">
			<div class="assistec-panel">
				<div class="assistec-panel__head">
					<h2>Importación</h2>
				</div>
				<div class="assistec-panel__body">
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'users.php?page=assistec-importar-talleres' ) ); ?>">
						<?php wp_nonce_field( 'assistec_importar_talleres' ); ?>
						<table class="assistec-form-table" role="presentation">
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
									<p class="description" style="margin:6px 0 0;">Solo se permite importar si la Red está <strong>activa</strong>.</p>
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
										Solo validar (no crear ni modificar usuarios)
									</label>
								</td>
							</tr>
						</table>
						<div class="assistec-form-actions">
							<?php submit_button( 'Importar CSV', 'primary', 'assistec_importar_talleres', false ); ?>
							<span class="description">Separador <code>;</code> · UTF-8</span>
						</div>
					</form>
				</div>
			</div>

			<div class="assistec-panel">
				<div class="assistec-panel__head">
					<h2>Opciones y formato</h2>
				</div>
				<div class="assistec-panel__body">
					<div class="assistec-setting-row">
						<div class="assistec-setting-row__text">
							<strong>Log de archivo</strong>
							<span>Guarda un .txt de cada importación en uploads.</span>
						</div>
						<form method="post" action="<?php echo esc_url( admin_url( 'users.php?page=assistec-importar-talleres' ) ); ?>" class="assistec-switch-wrap">
							<?php wp_nonce_field( 'assistec_toggle_log_archivo' ); ?>
							<input type="hidden" name="assistec_toggle_log_archivo" value="1" />
							<label class="assistec-switch" for="assistec_log_archivo_switch">
								<span class="screen-reader-text">Activar o desactivar log de archivo</span>
								<input
									type="checkbox"
									id="assistec_log_archivo_switch"
									name="assistec_log_archivo_on"
									value="1"
									<?php checked( $log_activo ); ?>
									onchange="this.form.submit();"
								/>
								<span class="assistec-switch-slider" aria-hidden="true"></span>
							</label>
							<span class="assistec-switch-state <?php echo $log_activo ? 'is-on' : 'is-off'; ?>">
								<?php echo $log_activo ? 'activado' : 'desactivado'; ?>
							</span>
						</form>
					</div>

					<div class="assistec-setting-row" style="display:block;">
						<div class="assistec-setting-row__text" style="margin-bottom:10px;">
							<strong>Columnas CSV</strong>
							<span>Vacío en updates = no tocar ese campo. Login WP automático en altas.</span>
						</div>
						<p class="assistec-cols-help">
							<strong>Obligatorias:</strong>
							<code>correo</code>
							<code><?php echo esc_html( ASSISTEC_CSV_TALLER_HEADER_ESTADO ); ?></code>
							<br />
							<strong>Opcionales:</strong>
							<code>nombre</code> <code>apellidos</code> <code>nombre_taller</code>
							<code>contacto</code> <code>telefono</code> <code>telefono2</code>
							<code>direccion</code> <code>cp</code> <code>localidad</code> <code>provincia</code>
						</p>
						<p style="margin:12px 0 0;">
							<a class="button" href="<?php echo esc_url( $tpl_url ); ?>">Descargar plantilla</a>
						</p>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
}

function assistec_render_resultado_importacion_talleres( array $resultado ) {
	$ok      = isset( $resultado['ok'] ) ? (int) $resultado['ok'] : 0;
	$errores = isset( $resultado['errores'] ) ? (int) $resultado['errores'] : 0;
	$dry     = ! empty( $resultado['dry_run'] );
	$class   = $errores && ! $ok ? 'notice-error' : ( $errores ? 'notice-warning' : 'notice-success' );
	?>
	<div class="assistec-results assistec-panel">
		<div class="assistec-panel__head">
			<h2>Resultado</h2>
			<div class="assistec-results__summary" style="margin:0;">
				<?php if ( $dry ) : ?>
					<span class="assistec-pill assistec-pill--dry">Simulación</span>
				<?php else : ?>
					<span class="assistec-pill">Importación</span>
				<?php endif; ?>
				<span class="assistec-pill assistec-pill--ok">OK: <?php echo (int) $ok; ?></span>
				<span class="assistec-pill assistec-pill--err">Errores: <?php echo (int) $errores; ?></span>
			</div>
		</div>
		<div class="assistec-panel__body">
			<div class="notice <?php echo esc_attr( $class ); ?>" style="margin:0 0 12px;">
				<?php if ( ! empty( $resultado['mensaje_global'] ) ) : ?>
					<p><strong><?php echo esc_html( $resultado['mensaje_global'] ); ?></strong></p>
				<?php else : ?>
					<p><?php echo esc_html( sprintf( 'Completados: %d. Con error: %d.', $ok, $errores ) ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $resultado['log_file_basename'] ) ) : ?>
					<?php
					$dl = wp_nonce_url(
						add_query_arg(
							array(
								'page'             => 'assistec-importar-talleres',
								'assistec_csv_log' => $resultado['log_file_basename'],
							),
							admin_url( 'users.php' )
						),
						'assistec_csv_log_download'
					);
					?>
					<p style="margin-bottom:0;">
						Log de archivo:
						<code><?php echo esc_html( (string) $resultado['log_file_basename'] ); ?></code>
						— <a class="button button-small" href="<?php echo esc_url( $dl ); ?>">Descargar</a>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $resultado['filas'] ) && is_array( $resultado['filas'] ) ) : ?>
				<div class="assistec-results-table-wrap">
					<table class="widefat striped">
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
								<?php
								$status = (string) ( $fila['status'] ?? '' );
								$status_class = ( 'ok' === $status ) ? 'assistec-status--ok' : 'assistec-status--error';
								?>
								<tr>
									<td><?php echo esc_html( (string) ( $fila['linea'] ?? '' ) ); ?></td>
									<td><?php echo esc_html( (string) ( $fila['email'] ?? '' ) ); ?></td>
									<td><?php echo esc_html( ! empty( $fila['user_id'] ) ? (string) $fila['user_id'] : '—' ); ?></td>
									<td><span class="assistec-status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status ); ?></span></td>
									<td><?php echo esc_html( (string) ( $fila['message'] ?? '' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $resultado['log_lines'] ) && is_array( $resultado['log_lines'] ) ) : ?>
				<h3 style="margin:16px 0 8px;font-size:13px;">Log detallado</h3>
				<pre class="assistec-log-pre"><?php echo esc_html( implode( "\n", $resultado['log_lines'] ) ); ?></pre>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

function assistec_procesar_importacion_talleres_post() {
	$red_id  = isset( $_POST['assistec_red_id'] ) ? absint( $_POST['assistec_red_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$dry_run = ! empty( $_POST['assistec_dry_run'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$csv_name = isset( $_FILES['assistec_csv']['name'] ) ? sanitize_file_name( wp_unslash( (string) $_FILES['assistec_csv']['name'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	$vacio = array(
		'ok'             => 0,
		'errores'        => 0,
		'dry_run'        => $dry_run,
		'mensaje_global' => '',
		'filas'          => array(),
		'log_lines'      => array(),
	);

	assistec_import_log_linea(
		$vacio,
		sprintf(
			'Inicio importación CSV talleres. Admin=%d Red=%d dry_run=%s archivo=%s log_archivo=%s',
			get_current_user_id(),
			$red_id,
			$dry_run ? 'sí' : 'no',
			$csv_name !== '' ? $csv_name : '(sin nombre)',
			assistec_import_talleres_log_archivo_activo() ? 'activado' : 'desactivado'
		)
	);

	if ( ! $red_id || ! function_exists( 'assistec_usuario_tiene_rol' ) || ! assistec_usuario_tiene_rol( $red_id, 'um_red-de-talleres' ) ) {
		$vacio['errores']        = 1;
		$vacio['mensaje_global'] = 'Selecciona una Red de talleres válida.';
		assistec_import_log_linea( $vacio, 'ERROR: ' . $vacio['mensaje_global'] );
		assistec_import_talleres_escribir_log_archivo( $vacio, $red_id );
		return $vacio;
	}

	if ( function_exists( 'assistec_estado_red' ) && 'activa' !== assistec_estado_red( $red_id ) ) {
		$vacio['errores']        = 1;
		$vacio['mensaje_global'] = 'La Red debe estar en estado Activa para importar talleres.';
		assistec_import_log_linea( $vacio, 'ERROR: ' . $vacio['mensaje_global'] );
		assistec_import_talleres_escribir_log_archivo( $vacio, $red_id );
		return $vacio;
	}

	if ( empty( $_FILES['assistec_csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['assistec_csv']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$vacio['errores']        = 1;
		$vacio['mensaje_global'] = 'Sube un archivo CSV.';
		assistec_import_log_linea( $vacio, 'ERROR: ' . $vacio['mensaje_global'] );
		assistec_import_talleres_escribir_log_archivo( $vacio, $red_id );
		return $vacio;
	}

	$parsed = assistec_parsear_csv_talleres( $_FILES['assistec_csv']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( is_wp_error( $parsed ) ) {
		$vacio['errores']        = 1;
		$vacio['mensaje_global'] = $parsed->get_error_message();
		assistec_import_log_linea( $vacio, 'ERROR parseo CSV: ' . $vacio['mensaje_global'] );
		assistec_import_talleres_escribir_log_archivo( $vacio, $red_id );
		return $vacio;
	}

	assistec_import_log_linea( $vacio, 'CSV parseado: ' . count( $parsed ) . ' filas de datos.' );

	return assistec_importar_talleres_desde_filas( $red_id, $parsed, $dry_run, $vacio['log_lines'] );
}

/**
 * Normaliza el valor CSV de estado: 1 → activa, 0 → inactiva.
 * Devuelve cadena vacía si no es válido.
 *
 * @param string $valor Valor crudo.
 * @return string activa|inactiva|''
 */
function assistec_csv_normalizar_estado_taller( $valor ) {
	$valor = trim( (string) $valor );
	if ( '1' === $valor ) {
		return 'activa';
	}
	if ( '0' === $valor ) {
		return 'inactiva';
	}
	return '';
}

/**
 * Fila CSV vacía tipada.
 *
 * @return array
 */
function assistec_csv_taller_fila_vacia() {
	$fila = array(
		'linea'        => 0,
		'email'        => '',
		'first_name'   => '',
		'last_name'    => '',
		'display_name' => '',
		'estado'       => '',
	);
	foreach ( array_keys( ASSISTEC_CSV_TALLER_CONTACT_METAS ) as $col ) {
		$fila[ $col ] = '';
	}
	return $fila;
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
	foreach ( ASSISTEC_CSV_TALLER_HEADERS as $col_csv ) {
		$idx = array_search( $col_csv, $header, true );
		if ( false !== $idx ) {
			$map[ $col_csv ] = (int) $idx;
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
		$fila = assistec_csv_taller_fila_vacia();
		$fila['linea'] = $linea;
		foreach ( ASSISTEC_CSV_TALLER_HEADER_MAP as $col_csv => $clave_interna ) {
			if ( ! isset( $map[ $col_csv ] ) ) {
				continue;
			}
			$valor = trim( (string) ( $cols[ $map[ $col_csv ] ] ?? '' ) );
			if ( 'estado' === $clave_interna ) {
				$valor = assistec_csv_normalizar_estado_taller( $valor );
			}
			$fila[ $clave_interna ] = $valor;
		}
		$filas[] = $fila;
	}

	return $filas;
}

/**
 * Sanitiza campos de contacto/identidad de una fila CSV.
 *
 * @param array $fila Fila.
 * @return array
 */
function assistec_sanitizar_campos_taller_csv( array $fila ) {
	$fila['first_name']   = sanitize_text_field( $fila['first_name'] ?? '' );
	$fila['last_name']    = sanitize_text_field( $fila['last_name'] ?? '' );
	$fila['display_name'] = sanitize_text_field( $fila['display_name'] ?? '' );
	foreach ( array_keys( ASSISTEC_CSV_TALLER_CONTACT_METAS ) as $col ) {
		$fila[ $col ] = sanitize_text_field( $fila[ $col ] ?? '' );
	}
	return $fila;
}

/**
 * Guarda identidad y contacto WP (solo campos no vacíos del CSV).
 *
 * @param int   $user_id User ID.
 * @param array $fila    Fila sanitizada.
 * @param bool  $es_alta Si true, también rellena display_name por defecto.
 */
function assistec_guardar_perfil_taller_desde_csv( $user_id, array $fila, $es_alta = false ) {
	$user_id = absint( $user_id );
	$update  = array( 'ID' => $user_id );

	if ( ( $fila['first_name'] ?? '' ) !== '' ) {
		$update['first_name'] = $fila['first_name'];
	}
	if ( ( $fila['last_name'] ?? '' ) !== '' ) {
		$update['last_name'] = $fila['last_name'];
	}
	if ( ( $fila['display_name'] ?? '' ) !== '' ) {
		$update['display_name'] = $fila['display_name'];
	} elseif ( $es_alta ) {
		$dn = trim( ( $fila['first_name'] ?? '' ) . ' ' . ( $fila['last_name'] ?? '' ) );
		if ( $dn !== '' ) {
			$update['display_name'] = $dn;
		}
	}

	if ( count( $update ) > 1 ) {
		wp_update_user( $update );
	}

	foreach ( ASSISTEC_CSV_TALLER_CONTACT_METAS as $col => $meta_key ) {
		if ( ( $fila[ $col ] ?? '' ) === '' ) {
			continue;
		}
		update_user_meta( $user_id, $meta_key, $fila[ $col ] );
	}
}

function assistec_importar_talleres_desde_filas( $red_id, array $filas, $dry_run, array $log_previo = array() ) {
	$red_id  = absint( $red_id );
	$result  = array(
		'ok'             => 0,
		'errores'        => 0,
		'dry_run'        => (bool) $dry_run,
		'mensaje_global' => '',
		'filas'          => array(),
		'log_lines'      => $log_previo,
	);

	$emails_lote = array();
	$logins_lote = array();
	$altas       = array();
	$cambios     = array();

	foreach ( $filas as $fila ) {
		$email = sanitize_email( $fila['email'] );
		if ( ! is_email( $email ) ) {
			$result['errores']++;
			$msg = 'Email no válido.';
			assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR: %s (%s)', $fila['linea'], $msg, $fila['email'] ) );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $fila['email'],
				'user_id' => 0,
				'status'  => 'error',
				'message' => $msg,
			);
			continue;
		}

		$key = strtolower( $email );
		if ( isset( $emails_lote[ $key ] ) ) {
			$result['errores']++;
			$msg = 'Email duplicado en el CSV.';
			assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR: %s (%s)', $fila['linea'], $msg, $email ) );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $email,
				'user_id' => 0,
				'status'  => 'error',
				'message' => $msg,
			);
			continue;
		}
		$emails_lote[ $key ] = true;

		$estado = $fila['estado'];
		if ( ! in_array( $estado, array( 'activa', 'inactiva' ), true ) ) {
			$result['errores']++;
			$msg = 'estado debe ser 1 (activa) o 0 (inactiva).';
			assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR: %s (%s)', $fila['linea'], $msg, $email ) );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $email,
				'user_id' => 0,
				'status'  => 'error',
				'message' => $msg,
			);
			continue;
		}

		$existing_id = email_exists( $email );
		$fila        = assistec_sanitizar_campos_taller_csv( $fila );
		$fila['email']  = $email;
		$fila['estado'] = $estado;

		if ( $existing_id ) {
			$check = assistec_validar_taller_existente_para_csv( $red_id, (int) $existing_id, $fila );
			if ( is_wp_error( $check ) ) {
				$result['errores']++;
				assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR: %s (%s)', $fila['linea'], $check->get_error_message(), $email ) );
				$result['filas'][] = array(
					'linea'   => $fila['linea'],
					'email'   => $email,
					'user_id' => (int) $existing_id,
					'status'  => 'error',
					'message' => $check->get_error_message(),
				);
				continue;
			}

			$fila['user_id'] = (int) $existing_id;
			$fila['accion']  = 'update';
			$cambios[]       = $fila;
			assistec_import_log_linea( $result, sprintf( 'Fila %d: pendiente update %s → %s (user_id %d)', $fila['linea'], $email, $estado, $existing_id ) );
			continue;
		}

		// Alta nueva: login siempre desde parte local del email.
		$login = sanitize_user( (string) strstr( $email, '@', true ), true );
		if ( $login === '' ) {
			$login = 'taller' . wp_generate_password( 6, false, false );
		}
		$login = assistec_login_unico_taller( $login, $logins_lote );
		if ( $login === '' || username_exists( $login ) || isset( $logins_lote[ strtolower( $login ) ] ) ) {
			$result['errores']++;
			$msg = 'No se pudo generar un user_login único.';
			assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR: %s (%s)', $fila['linea'], $msg, $email ) );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $email,
				'user_id' => 0,
				'status'  => 'error',
				'message' => $msg,
			);
			continue;
		}
		$logins_lote[ strtolower( $login ) ] = true;

		$fila['user_login'] = $login;
		$fila['accion']     = 'create';
		$altas[]            = $fila;
		assistec_import_log_linea( $result, sprintf( 'Fila %d: pendiente alta %s login=%s estado=%s', $fila['linea'], $email, $login, $estado ) );
	}

	$limite = function_exists( 'assistec_limite_licencias_red' ) ? assistec_limite_licencias_red( $red_id ) : null;
	$usados = function_exists( 'assistec_contar_talleres_de_red' ) ? assistec_contar_talleres_de_red( $red_id ) : 0;
	assistec_import_log_linea( $result, sprintf( 'Cupo Red %d: usados=%d limite=%s altas=%d updates=%d', $red_id, $usados, null === $limite ? 'null' : (string) $limite, count( $altas ), count( $cambios ) ) );

	if ( $altas ) {
		if ( null === $limite ) {
			$result['errores']++;
			$result['mensaje_global'] = 'La red no tiene un límite de licencias configurado; no se pueden crear altas.';
			assistec_import_log_linea( $result, 'ERROR: ' . $result['mensaje_global'] );
			assistec_import_talleres_escribir_log_archivo( $result, $red_id );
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
			assistec_import_log_linea( $result, 'ERROR: ' . $result['mensaje_global'] );
			foreach ( array_merge( $altas, $cambios ) as $fila ) {
				$result['filas'][] = array(
					'linea'   => $fila['linea'],
					'email'   => $fila['email'],
					'user_id' => isset( $fila['user_id'] ) ? (int) $fila['user_id'] : 0,
					'status'  => 'error',
					'message' => 'Abortado: el lote de altas supera el cupo de licencias.',
				);
			}
			assistec_import_talleres_escribir_log_archivo( $result, $red_id );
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
			assistec_import_log_linea( $result, sprintf( 'Fila %d: %s', $fila['linea'], $msg ) );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $fila['email'],
				'user_id' => isset( $fila['user_id'] ) ? (int) $fila['user_id'] : 0,
				'status'  => 'ok',
				'message' => $msg,
			);
		}
		$result['mensaje_global'] = 'Simulación correcta. Ningún cambio aplicado.';
		assistec_import_log_linea( $result, sprintf( 'Fin simulación. ok=%d errores=%d', $result['ok'], $result['errores'] ) );
		assistec_import_talleres_escribir_log_archivo( $result, $red_id );
		return $result;
	}

	assistec_importando_talleres( true );

	foreach ( $pendientes as $fila ) {
		if ( 'create' === $fila['accion'] ) {
			$creado = assistec_crear_taller_importado( $red_id, $fila );
			if ( is_wp_error( $creado ) ) {
				$result['errores']++;
				assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR alta %s: %s', $fila['linea'], $fila['email'], $creado->get_error_message() ) );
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
			$msg = sprintf( 'Creado con estado %s.', $fila['estado'] );
			assistec_import_log_linea( $result, sprintf( 'Fila %d OK alta %s user_id=%d: %s', $fila['linea'], $fila['email'], (int) $creado, $msg ) );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $fila['email'],
				'user_id' => (int) $creado,
				'status'  => 'ok',
				'message' => $msg,
			);
			continue;
		}

		$upd = assistec_actualizar_taller_desde_csv( $red_id, $fila );
		if ( is_wp_error( $upd ) ) {
			$result['errores']++;
			assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR update %s: %s', $fila['linea'], $fila['email'], $upd->get_error_message() ) );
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
		assistec_import_log_linea( $result, sprintf( 'Fila %d OK update %s user_id=%d: %s', $fila['linea'], $fila['email'], (int) $fila['user_id'], (string) $upd ) );
		$result['filas'][] = array(
			'linea'   => $fila['linea'],
			'email'   => $fila['email'],
			'user_id' => (int) $fila['user_id'],
			'status'  => 'ok',
			'message' => (string) $upd,
		);
	}

	assistec_importando_talleres( false );

	assistec_import_log_linea( $result, sprintf( 'Fin importación. ok=%d errores=%d', $result['ok'], $result['errores'] ) );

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

	assistec_import_talleres_escribir_log_archivo( $result, $red_id );

	return $result;
}

/**
 * Comprueba que el usuario WP pertenece a la Red y es taller.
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

	return true;
}

/**
 * @return string|WP_Error Mensaje de éxito.
 */
function assistec_actualizar_taller_desde_csv( $red_id, array $fila ) {
	$user_id = absint( $fila['user_id'] );
	$estado  = $fila['estado'];

	$cambios = array();

	assistec_guardar_perfil_taller_desde_csv( $user_id, $fila, false );
	foreach ( array( 'first_name', 'last_name', 'display_name' ) as $campo ) {
		if ( ( $fila[ $campo ] ?? '' ) !== '' ) {
			$cambios[] = $campo;
		}
	}
	foreach ( array_keys( ASSISTEC_CSV_TALLER_CONTACT_METAS ) as $col ) {
		if ( ( $fila[ $col ] ?? '' ) !== '' ) {
			$cambios[] = $col;
		}
	}

	$actual = function_exists( 'assistec_estado_taller' ) ? assistec_estado_taller( $user_id ) : '';
	$estado_cambio = ( $actual !== $estado );
	if ( $estado_cambio ) {
		update_user_meta( $user_id, 'taller_estado_suscripcion', $estado );
		if ( function_exists( 'update_field' ) ) {
			update_field( 'taller_estado_suscripcion', $estado, 'user_' . $user_id );
		}
		$cambios[] = 'estado';
	}

	// Mantener vínculo con la Red seleccionada.
	update_user_meta( $user_id, 'taller_id_padre', (string) absint( $red_id ) );
	if ( function_exists( 'update_field' ) ) {
		update_field( 'taller_id_padre', absint( $red_id ), 'user_' . $user_id );
	}

	if ( ! $cambios ) {
		return sprintf( 'Sin cambios de ficha/estado (ya %s).', $estado );
	}

	if ( function_exists( 'assistec_sincronizar_usuario_corporativo' ) ) {
		assistec_sincronizar_usuario_corporativo( $user_id );
	}

	if ( $estado_cambio && 'inactiva' === $estado ) {
		return 'Baja aplicada: acceso cortado (estado inactiva), ficha actualizada y sync corporativo.';
	}
	if ( $estado_cambio && 'activa' === $estado ) {
		return 'Reactivado / ficha actualizada: estado activa y sync corporativo.';
	}
	return 'Ficha actualizada (' . implode( ', ', $cambios ) . ') y sync corporativo.';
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

	$display = ( $fila['display_name'] ?? '' ) !== ''
		? $fila['display_name']
		: ( trim( ( $fila['first_name'] ?? '' ) . ' ' . ( $fila['last_name'] ?? '' ) ) ?: $fila['user_login'] );

	$user_id = wp_insert_user(
		array(
			'user_login'   => $fila['user_login'],
			'user_email'   => $fila['email'],
			'user_pass'    => $password,
			'first_name'   => $fila['first_name'] ?? '',
			'last_name'    => $fila['last_name'] ?? '',
			'display_name' => $display,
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

	assistec_guardar_perfil_taller_desde_csv( $user_id, $fila, true );

	if ( function_exists( 'update_field' ) ) {
		update_field( 'taller_id_padre', absint( $red_id ), 'user_' . $user_id );
		update_field( 'taller_estado_suscripcion', $estado, 'user_' . $user_id );
	}

	if ( function_exists( 'assistec_sincronizar_usuario_corporativo' ) ) {
		assistec_sincronizar_usuario_corporativo( $user_id );
	}

	return (int) $user_id;
}
