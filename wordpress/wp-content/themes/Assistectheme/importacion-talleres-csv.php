<?php
/**
 * Importación masiva de talleres (CSV) desde el admin de WordPress.
 * Silencia los correos estándar de alta; envía el correo de acceso Assistec
 * en altas importadas y, tras guardar, en altas manuales de talleres de red.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ASSISTEC_META_TALLER_IMPORTADO           = '_assistec_taller_importado';
const ASSISTEC_META_CORREO_ACCESO_PENDIENTE    = '_assistec_correo_acceso_pendiente';
const ASSISTEC_META_CORREO_ACCESO_ENVIADO      = '_assistec_correo_acceso_enviado';
/** Option WP: switch persistente de log en archivo (0/1). */
const ASSISTEC_OPTION_LOG_ARCHIVO    = 'assistec_import_talleres_log_archivo';
/** Cabecera CSV de estado (incluye leyenda 1/0). */
const ASSISTEC_CSV_TALLER_HEADER_ESTADO = 'estado (1=activa, 0=inactiva)';
/**
 * Mapa cabecera CSV (castellano) → clave interna de fila (fuente única de columnas).
 *
 * @var array<string,string>
 */
const ASSISTEC_CSV_TALLER_HEADER_MAP    = array(
	'correo'                          => 'email',
	'nombre'                          => 'first_name',
	'apellidos'                       => 'last_name',
	'nombre_taller'                   => 'display_name',
	'contacto'                        => 'contacto',
	'telefono'                        => 'telefono',
	'telefono2'                       => 'telefono2',
	'direccion'                       => 'direccion',
	'cp'                              => 'cp',
	'localidad'                       => 'localidad',
	'provincia'                       => 'provincia',
	ASSISTEC_CSV_TALLER_HEADER_ESTADO => 'estado',
);
/** Cabeceras obligatorias: deben existir en el CSV con ese nombre exacto. */
const ASSISTEC_CSV_TALLER_REQUIRED      = array( 'correo', 'nombre_taller', ASSISTEC_CSV_TALLER_HEADER_ESTADO );

/**
 * Cabeceras CSV permitidas (orden de plantilla).
 *
 * @return string[]
 */
function assistec_csv_taller_headers() {
	return array_keys( ASSISTEC_CSV_TALLER_HEADER_MAP );
}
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
	if ( assistec_usuario_es_taller_importado( $user_id ) ) {
		return true;
	}
	return $user_id && function_exists( 'assistec_usuario_tiene_rol' ) && assistec_usuario_tiene_rol( $user_id, 'um_taller' );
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

	$es_taller = $user_id && function_exists( 'assistec_usuario_tiene_rol' ) && assistec_usuario_tiene_rol( $user_id, 'um_taller' );
	if ( ( assistec_usuario_es_taller_importado( $user_id ) || $es_taller ) && in_array( (string) $template, $plantillas_alta, true ) ) {
		return true;
	}

	if ( ( assistec_usuario_es_taller_importado( $user_id ) || $es_taller ) && '' === (string) $template ) {
		return true;
	}

	return $disabled;
}

/* -------------------------------------------------------------------------
 * Correo de acceso Assistec (alta importada y alta manual)
 * ---------------------------------------------------------------------- */

/**
 * URL de inicio de sesión del sitio.
 *
 * @return string
 */
function assistec_url_login_plataforma() {
	if ( function_exists( 'um_get_core_page' ) ) {
		$url = um_get_core_page( 'login' );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}
	return home_url( '/login/' );
}

/**
 * Enlace para que el taller establezca su contraseña.
 *
 * @param int $user_id Usuario taller.
 * @return string
 */
function assistec_url_establecer_password_taller( $user_id ) {
	$user_id = absint( $user_id );
	$user    = get_userdata( $user_id );
	if ( ! $user ) {
		return '';
	}

	if ( function_exists( 'UM' ) ) {
		$um = UM();
		if ( is_object( $um ) && method_exists( $um, 'password' ) ) {
			$url = $um->password()->reset_url( $user_id );
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}
	}

	$key = get_password_reset_key( $user );
	if ( is_wp_error( $key ) ) {
		return '';
	}

	return network_site_url(
		'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ),
		'login'
	);
}

/**
 * Envía el correo de acceso Assistec a un taller.
 *
 * @param int $user_id Usuario taller.
 * @return true|WP_Error
 */
function assistec_enviar_correo_acceso_taller( $user_id ) {
	$user_id = absint( $user_id );
	$user    = get_userdata( $user_id );
	if ( ! $user || ! is_email( $user->user_email ) ) {
		return new WP_Error( 'assistec_mail_user', 'Usuario o correo no válido.' );
	}
	if ( ! function_exists( 'assistec_usuario_tiene_rol' ) || ! assistec_usuario_tiene_rol( $user_id, 'um_taller' ) ) {
		return new WP_Error( 'assistec_mail_rol', 'El usuario no tiene rol Taller.' );
	}

	$nombre_taller = (string) $user->display_name;
	if ( '' === $nombre_taller ) {
		$nombre_taller = (string) $user->user_login;
	}

	$padre_id   = function_exists( 'assistec_id_padre_taller' ) ? assistec_id_padre_taller( $user_id ) : 0;
	$red        = $padre_id ? get_userdata( $padre_id ) : false;
	$nombre_red = function_exists( 'assistec_nombre_red_plataforma' ) ? assistec_nombre_red_plataforma( $red ) : '';
	if ( '' === $nombre_red && $red ) {
		$nombre_red = (string) $red->user_login;
	}

	$reset_url = assistec_url_establecer_password_taller( $user_id );
	if ( '' === $reset_url ) {
		return new WP_Error( 'assistec_mail_reset', 'No se pudo generar el enlace para establecer la contraseña.' );
	}

	$login_url = assistec_url_login_plataforma();
	$asunto    = sprintf( 'Acceso a Assistec de %s', $nombre_taller );

	$cuerpo  = '<p>Hola,</p>';
	$cuerpo .= '<p>Tu taller <strong>' . esc_html( $nombre_taller ) . '</strong> ya está dado de alta en Assistec';
	if ( '' !== $nombre_red ) {
		$cuerpo .= ' como parte de la red <strong>' . esc_html( $nombre_red ) . '</strong>';
	}
	$cuerpo .= '.</p>';
	$cuerpo .= '<p>Para entrar, establece tu contraseña con este enlace:</p>';
	$cuerpo .= '<p><a href="' . esc_url( $reset_url ) . '">' . esc_html( $reset_url ) . '</a></p>';
	$cuerpo .= '<p>Tu usuario es: <strong>' . esc_html( $user->user_email ) . '</strong></p>';
	$cuerpo .= '<p>Después podrás iniciar sesión en:<br /><a href="' . esc_url( $login_url ) . '">' . esc_html( $login_url ) . '</a></p>';
	$cuerpo .= '<p>Si el enlace caduca, entra en la página de inicio de sesión y usa «Olvidé mi contraseña».</p>';
	$cuerpo .= '<p>Un saludo,<br />Assistec</p>';

	$enviado = wp_mail(
		$user->user_email,
		$asunto,
		$cuerpo,
		array( 'Content-Type: text/html; charset=UTF-8' )
	);

	if ( ! $enviado ) {
		return new WP_Error( 'assistec_mail_send', 'No se pudo enviar el correo de acceso.' );
	}

	assistec_marcar_correo_acceso_enviado( $user_id );

	return true;
}

/**
 * Marca el correo de acceso como enviado y quita el pendiente.
 *
 * @param int $user_id Usuario taller.
 */
function assistec_marcar_correo_acceso_enviado( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return;
	}
	update_user_meta( $user_id, ASSISTEC_META_CORREO_ACCESO_ENVIADO, '1' );
	delete_user_meta( $user_id, ASSISTEC_META_CORREO_ACCESO_PENDIENTE );
}

/**
 * ¿Este taller ya recibió el correo de acceso?
 *
 * @param int $user_id Usuario taller.
 * @return bool
 */
function assistec_correo_acceso_ya_enviado( $user_id ) {
	return (string) get_user_meta( absint( $user_id ), ASSISTEC_META_CORREO_ACCESO_ENVIADO, true ) === '1';
}

/**
 * Deja pendiente el correo de acceso de un taller creado a mano.
 *
 * @param int $user_id Usuario recién creado.
 */
function assistec_marcar_correo_acceso_pendiente_alta_manual( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id || assistec_importando_talleres() ) {
		return;
	}
	if ( assistec_usuario_es_taller_importado( $user_id ) || assistec_correo_acceso_ya_enviado( $user_id ) ) {
		return;
	}
	if ( ! function_exists( 'assistec_usuario_tiene_rol' ) || ! assistec_usuario_tiene_rol( $user_id, 'um_taller' ) ) {
		return;
	}
	update_user_meta( $user_id, ASSISTEC_META_CORREO_ACCESO_PENDIENTE, '1' );
}
add_action( 'user_register', 'assistec_marcar_correo_acceso_pendiente_alta_manual', 5 );

/**
 * Tras crear el usuario en el admin, el rol Taller ya está asignado.
 *
 * @param int $user_id Usuario creado.
 */
function assistec_alta_manual_taller_creado( $user_id ) {
	assistec_marcar_correo_acceso_pendiente_alta_manual( $user_id );
}
add_action( 'edit_user_created_user', 'assistec_alta_manual_taller_creado', 20 );

/**
 * Envía el correo de acceso cuando el alta manual ya tiene red y estado.
 *
 * @param int $user_id Usuario taller.
 */
function assistec_intentar_enviar_correo_acceso_alta_manual( $user_id ) {
	$user_id = absint( $user_id );
	if ( ! $user_id || assistec_importando_talleres() ) {
		return;
	}
	if ( (string) get_user_meta( $user_id, ASSISTEC_META_CORREO_ACCESO_PENDIENTE, true ) !== '1' ) {
		return;
	}
	if ( assistec_correo_acceso_ya_enviado( $user_id ) ) {
		delete_user_meta( $user_id, ASSISTEC_META_CORREO_ACCESO_PENDIENTE );
		return;
	}
	if ( ! function_exists( 'assistec_usuario_tiene_rol' ) || ! assistec_usuario_tiene_rol( $user_id, 'um_taller' ) ) {
		return;
	}

	$padre_id = function_exists( 'assistec_id_padre_taller' ) ? assistec_id_padre_taller( $user_id ) : 0;
	if ( ! $padre_id || ! assistec_usuario_tiene_rol( $padre_id, 'um_red-de-talleres' ) ) {
		return;
	}

	if ( function_exists( 'assistec_estado_taller' ) && 'activa' !== assistec_estado_taller( $user_id ) ) {
		delete_user_meta( $user_id, ASSISTEC_META_CORREO_ACCESO_PENDIENTE );
		return;
	}

	$envio = assistec_enviar_correo_acceso_taller( $user_id );
	if ( is_wp_error( $envio ) ) {
		if ( function_exists( 'assistec_log_corporativo' ) ) {
			assistec_log_corporativo(
				sprintf( 'Correo de acceso no enviado al taller manual %d: %s', $user_id, $envio->get_error_message() ),
				'error'
			);
		}
		return;
	}

	if ( function_exists( 'assistec_log_corporativo' ) ) {
		assistec_log_corporativo( sprintf( 'Correo de acceso enviado al taller manual %d.', $user_id ) );
	}
}

/**
 * Envía el correo pendiente después de redirigir el guardado.
 * Así user-edit.php no espera a wp_mail ni a Ultimate Member.
 */
function assistec_enviar_correo_acceso_pendiente_tras_guardar() {
	if ( ! is_admin() || ! current_user_can( 'edit_users' ) ) {
		return;
	}
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) ) {
		return;
	}

	global $pagenow;
	$user_id = 0;
	if ( 'user-edit.php' === $pagenow && ! empty( $_GET['user_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$user_id = absint( $_GET['user_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	} elseif ( 'users.php' === $pagenow && ! empty( $_GET['update'] ) && 'add' === $_GET['update'] && ! empty( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$user_id = absint( $_GET['id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	if ( ! $user_id ) {
		return;
	}

	assistec_intentar_enviar_correo_acceso_alta_manual( $user_id );
}
add_action( 'admin_init', 'assistec_enviar_correo_acceso_pendiente_tras_guardar', 20 );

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
 * @param array $result Resultado (se añade log_file_basename).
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
	assistec_import_log_linea( $result, 'Log de archivo: ' . $basename );
	$lines = isset( $result['log_lines'] ) && is_array( $result['log_lines'] ) ? $result['log_lines'] : array();
	if ( false === file_put_contents( $path, implode( "\n", $lines ) . "\n" ) ) {
		assistec_import_log_linea( $result, 'ERROR: no se pudo escribir el log de archivo.' );
		return;
	}
	$result['log_file_basename'] = $basename;
}

/* -------------------------------------------------------------------------
 * Admin: menú, plantilla CSV, importación, switch log, descarga log
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'assistec_menu_importacion_talleres' );
add_action( 'admin_enqueue_scripts', 'assistec_enqueue_importacion_talleres_assets' );

function assistec_menu_importacion_talleres() {
	add_users_page(
		'Importar talleres CSV',
		'Importar talleres CSV',
		'create_users',
		'assistec-importar-talleres',
		'assistec_render_pagina_importacion_talleres'
	);
}

function assistec_enqueue_importacion_talleres_assets( $hook ) {
	if ( 'users_page_assistec-importar-talleres' !== $hook ) {
		return;
	}
	$path = get_stylesheet_directory() . '/css/assistec-importacion-talleres.css';
	$uri  = get_stylesheet_directory_uri() . '/css/assistec-importacion-talleres.css';
	$ver  = file_exists( $path ) ? (string) filemtime( $path ) : '1';
	wp_enqueue_style( 'assistec-importacion-talleres', $uri, array(), $ver );

	$select_handle = assistec_importacion_talleres_enqueue_select2();
	if ( ! $select_handle ) {
		return;
	}

	$js_path = get_stylesheet_directory() . '/js/assistec-importacion-talleres.js';
	$js_uri  = get_stylesheet_directory_uri() . '/js/assistec-importacion-talleres.js';
	$js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1';
	wp_enqueue_script(
		'assistec-importacion-talleres',
		$js_uri,
		array( 'jquery', $select_handle ),
		$js_ver,
		true
	);
}

/**
 * Encola Select2/selectWoo (WooCommerce) para el selector de Red.
 *
 * @return string|false Handle JS encolado.
 */
function assistec_importacion_talleres_enqueue_select2() {
	if ( ! function_exists( 'WC' ) ) {
		return false;
	}

	$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
	$base   = WC()->plugin_url();

	if ( ! wp_style_is( 'select2', 'registered' ) && ! wp_style_is( 'select2', 'enqueued' ) ) {
		wp_register_style( 'select2', $base . '/assets/css/select2.css', array(), '4.0.3' );
	}
	wp_enqueue_style( 'select2' );

	if ( wp_script_is( 'selectWoo', 'registered' ) ) {
		wp_enqueue_script( 'selectWoo' );
		return 'selectWoo';
	}

	wp_register_script(
		'selectWoo',
		$base . '/assets/js/selectWoo/selectWoo.full' . $suffix . '.js',
		array( 'jquery' ),
		'1.0.6',
		true
	);
	wp_enqueue_script( 'selectWoo' );
	return 'selectWoo';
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
	fputcsv( $out, assistec_csv_taller_headers(), ';' );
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
	<div class="wrap assistec-import-wrap">
		<div class="assistec-page-header">
			<div>
				<h1>Importar / gestionar talleres CSV</h1>
				<p class="assistec-subtitle">Alta, baja y actualización de talleres vinculados a una Red activa. En cada alta activa se envía el correo de acceso Assistec.</p>
			</div>
		</div>

		<?php if ( $log_switched ) : ?>
			<div class="notice notice-success is-dismissible"><p>Log de archivo <strong><?php echo $log_activo ? 'activado' : 'desactivado'; ?></strong>.</p></div>
		<?php endif; ?>

		<?php if ( is_array( $resultado ) ) : ?>
			<?php assistec_render_resultado_importacion_talleres( $resultado ); ?>
		<?php endif; ?>

		<div class="assistec-info" role="note">
			<p><strong>Alta:</strong> si el email es nuevo, se crea un usuario <code>um_taller</code> vinculado a la Red seleccionada. Si queda activo, se envía el correo de acceso con el enlace para establecer la contraseña.</p>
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
									<select name="assistec_red_id" id="assistec_red_id" class="assistec-select2" data-placeholder="— Selecciona —" style="width:100%;">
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
							<span><code>correo</code>, <code>nombre_taller</code> y <code>estado</code> hay que rellenarlos en cada fila. En una actualización, el resto de columnas en blanco no se modifican. En Excel, formatea <code>telefono</code>, <code>telefono2</code> y <code>cp</code> como Texto antes de rellenar.</span>
						</div>
						<p class="assistec-cols-help">
							<strong>Obligatorias:</strong>
							<code>correo</code>
							<code>nombre_taller</code>
							<code><?php echo esc_html( ASSISTEC_CSV_TALLER_HEADER_ESTADO ); ?></code>
							<br />
							<strong>Opcionales:</strong>
							<code>nombre</code> <code>apellidos</code>
							<code>contacto</code> <code>telefono</code> <code>telefono2</code>
							<code>direccion</code> <code>cp</code> <code>localidad</code> <code>provincia</code>
							<br />
							<strong>Formatos:</strong> teléfono = 9 dígitos (ej. <code>600123456</code>); cp = 5 dígitos (ej. <code>08001</code>).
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
				<?php if ( isset( $resultado['correos_ok'] ) || isset( $resultado['correos_error'] ) ) : ?>
					<span class="assistec-pill assistec-pill--ok">Correos: <?php echo (int) ( $resultado['correos_ok'] ?? 0 ); ?></span>
					<?php if ( ! empty( $resultado['correos_error'] ) ) : ?>
						<span class="assistec-pill assistec-pill--err">Correos fallidos: <?php echo (int) $resultado['correos_error']; ?></span>
					<?php endif; ?>
				<?php endif; ?>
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

/**
 * Marca error global, registra en log y escribe archivo si procede.
 *
 * @param array  $result Resultado.
 * @param int    $red_id Red.
 * @param string $mensaje Mensaje.
 * @return array
 */
function assistec_import_resultado_error_global( array $result, $red_id, $mensaje ) {
	$result['errores']        = max( 1, (int) ( $result['errores'] ?? 0 ) );
	$result['mensaje_global'] = $mensaje;
	assistec_import_log_linea( $result, 'ERROR: ' . $mensaje );
	assistec_import_talleres_escribir_log_archivo( $result, $red_id );
	return $result;
}

function assistec_procesar_importacion_talleres_post() {
	$red_id  = isset( $_POST['assistec_red_id'] ) ? absint( $_POST['assistec_red_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$dry_run = ! empty( $_POST['assistec_dry_run'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$csv_name = isset( $_FILES['assistec_csv']['name'] ) ? sanitize_file_name( wp_unslash( (string) $_FILES['assistec_csv']['name'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	$vacio = array(
		'ok'             => 0,
		'errores'        => 0,
		'correos_ok'     => 0,
		'correos_error'  => 0,
		'dry_run'        => $dry_run,
		'tipo'           => 'importacion',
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
		return assistec_import_resultado_error_global( $vacio, $red_id, 'Selecciona una Red de talleres válida.' );
	}

	if ( function_exists( 'assistec_estado_red' ) && 'activa' !== assistec_estado_red( $red_id ) ) {
		return assistec_import_resultado_error_global( $vacio, $red_id, 'La Red debe estar en estado Activa para importar talleres.' );
	}

	if ( empty( $_FILES['assistec_csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['assistec_csv']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return assistec_import_resultado_error_global( $vacio, $red_id, 'Sube un archivo CSV.' );
	}

	$parsed = assistec_parsear_csv_talleres( $_FILES['assistec_csv']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( is_wp_error( $parsed ) ) {
		return assistec_import_resultado_error_global( $vacio, $red_id, $parsed->get_error_message() );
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
 * Etiqueta de estado para mensajes/UI (CSV 1/0 + leyenda).
 *
 * @param string $estado_interno activa|inactiva.
 * @return string
 */
function assistec_csv_estado_etiqueta( $estado_interno ) {
	if ( 'activa' === $estado_interno ) {
		return '1 (activa)';
	}
	if ( 'inactiva' === $estado_interno ) {
		return '0 (inactiva)';
	}
	return (string) $estado_interno;
}

/**
 * Quita envoltorio de fórmula Excel (="…") o apóstrofe inicial.
 *
 * @param string $valor Valor crudo del CSV.
 * @return string
 */
function assistec_csv_limpiar_texto_excel( $valor ) {
	$valor = trim( (string) $valor );
	if ( '' === $valor ) {
		return '';
	}
	if ( preg_match( '/^=\s*"([\s\S]*)"\s*$/', $valor, $m ) ) {
		return $m[1];
	}
	if ( preg_match( '/^=\s*(.*)$/', $valor, $m ) ) {
		return trim( $m[1], " \t\"'" );
	}
	if ( isset( $valor[0] ) && "'" === $valor[0] ) {
		return substr( $valor, 1 );
	}
	return $valor;
}

/**
 * Recupera texto numérico estropeado por Excel (científico / .0).
 *
 * @param string $valor Valor.
 * @return string
 */
function assistec_csv_recuperar_numero_excel( $valor ) {
	$valor = assistec_csv_limpiar_texto_excel( $valor );
	if ( '' === $valor ) {
		return '';
	}

	$compact = str_replace( ' ', '', $valor );
	if ( preg_match( '/^[+-]?\d+([.,]\d+)?[eE][+-]?\d+$/', $compact ) ) {
		$compact = str_replace( ',', '.', $compact );
		return sprintf( '%.0f', (float) $compact );
	}
	if ( preg_match( '/^\d+\.0+$/', $valor ) ) {
		return preg_replace( '/\.0+$/', '', $valor );
	}

	return $valor;
}

/**
 * Normaliza teléfono: quita separadores / +34 y deja solo dígitos.
 *
 * @param string $valor Valor crudo.
 * @return string
 */
function assistec_csv_normalizar_telefono( $valor ) {
	$valor = assistec_csv_recuperar_numero_excel( $valor );
	if ( '' === $valor ) {
		return '';
	}
	$valor = preg_replace( '/[\s.\-()\/]/', '', $valor );
	$valor = (string) $valor;
	if ( preg_match( '/^\+34/', $valor ) ) {
		$valor = substr( $valor, 3 );
	} elseif ( preg_match( '/^0034/', $valor ) ) {
		$valor = substr( $valor, 4 );
	}
	return $valor;
}

/**
 * Normaliza CP español a 5 dígitos cuando es posible.
 *
 * @param string $valor Valor crudo.
 * @return string
 */
function assistec_csv_normalizar_cp( $valor ) {
	$valor = assistec_csv_recuperar_numero_excel( $valor );
	if ( '' === $valor ) {
		return '';
	}
	$valor = preg_replace( '/\s+/', '', $valor );
	if ( preg_match( '/^\d{1,5}$/', $valor ) ) {
		return str_pad( $valor, 5, '0', STR_PAD_LEFT );
	}
	return $valor;
}

/**
 * Valida teléfono/CP tras normalizar. Vacío = OK (opcional).
 *
 * @param array $fila Fila sanitizada.
 * @return true|WP_Error
 */
function assistec_csv_validar_telefono_cp( array $fila ) {
	foreach ( array( 'telefono', 'telefono2' ) as $campo ) {
		$valor = (string) ( $fila[ $campo ] ?? '' );
		if ( '' === $valor ) {
			continue;
		}
		if ( ! preg_match( '/^\d{9}$/', $valor ) ) {
			return new WP_Error(
				'assistec_csv_' . $campo,
				sprintf(
					'%s no válido («%s»). Debe tener exactamente 9 dígitos (ej. 600123456). En Excel, formatea la columna como Texto antes de guardar el CSV.',
					$campo,
					$valor
				)
			);
		}
	}

	$cp = (string) ( $fila['cp'] ?? '' );
	if ( '' === $cp ) {
		return true;
	}
	if ( ! preg_match( '/^\d{5}$/', $cp ) ) {
		return new WP_Error(
			'assistec_csv_cp',
			sprintf(
				'cp no válido («%s»). Debe tener 5 dígitos, con cero inicial si aplica (ej. 08001). En Excel, formatea la columna como Texto antes de guardar el CSV.',
				$cp
			)
		);
	}
	$prov = (int) substr( $cp, 0, 2 );
	if ( $prov < 1 || $prov > 52 ) {
		return new WP_Error(
			'assistec_csv_cp_prov',
			sprintf( 'cp no válido («%s»): el prefijo de provincia debe estar entre 01 y 52.', $cp )
		);
	}

	return true;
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
	$handle    = fopen( 'php://temp', 'r+' );
	if ( false === $handle ) {
		return new WP_Error( 'assistec_csv_tmp', 'No se pudo leer el CSV.' );
	}
	fwrite( $handle, $raw );
	rewind( $handle );

	$header = fgetcsv( $handle, 0, $delimiter );
	if ( ! is_array( $header ) ) {
		fclose( $handle );
		return new WP_Error( 'assistec_csv_cabecera', 'El CSV debe tener cabecera y al menos una fila de datos.' );
	}
	$header = array_map( static function ( $h ) {
		return strtolower( trim( (string) $h ) );
	}, $header );

	// Rechazar columnas desconocidas (evita CSV de otro proceso / tipografías).
	$permitidas   = assistec_csv_taller_headers();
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
		fclose( $handle );
		return new WP_Error(
			'assistec_csv_columnas',
			'Columnas no reconocidas en la cabecera: ' . implode( ', ', $desconocidas ) . '. Usa la plantilla (permitidas: ' . implode( ', ', $permitidas ) . ').'
		);
	}

	$map = array();
	foreach ( $permitidas as $col_csv ) {
		$idx = array_search( $col_csv, $header, true );
		if ( false !== $idx ) {
			$map[ $col_csv ] = (int) $idx;
		}
	}

	foreach ( ASSISTEC_CSV_TALLER_REQUIRED as $col ) {
		if ( ! isset( $map[ $col ] ) ) {
			fclose( $handle );
			return new WP_Error(
				'assistec_csv_obligatoria',
				sprintf( 'Falta la columna obligatoria «%s» en la cabecera (debe coincidir exactamente con la plantilla).', $col )
			);
		}
	}

	$filas = array();
	$linea = 1; // cabecera
	while ( ( $cols = fgetcsv( $handle, 0, $delimiter ) ) !== false ) {
		$linea++;
		if ( ! is_array( $cols ) ) {
			continue;
		}
		$vacía = true;
		foreach ( $cols as $col ) {
			if ( '' !== trim( (string) $col ) ) {
				$vacía = false;
				break;
			}
		}
		if ( $vacía ) {
			continue;
		}

		$fila          = assistec_csv_taller_fila_vacia();
		$fila['linea'] = $linea;
		foreach ( ASSISTEC_CSV_TALLER_HEADER_MAP as $col_csv => $clave_interna ) {
			if ( ! isset( $map[ $col_csv ] ) ) {
				continue;
			}
			$valor = trim( (string) ( $cols[ $map[ $col_csv ] ] ?? '' ) );
			if ( 'email' === $clave_interna ) {
				$valor = assistec_csv_limpiar_email( $valor );
			}
			if ( 'estado' === $clave_interna ) {
				$valor = assistec_csv_normalizar_estado_taller( $valor );
			}
			$fila[ $clave_interna ] = $valor;
		}
		$filas[] = $fila;
	}
	fclose( $handle );

	if ( ! $filas ) {
		return new WP_Error( 'assistec_csv_cabecera', 'El CSV debe tener cabecera y al menos una fila de datos.' );
	}

	return $filas;
}

/**
 * Limpia el email de comillas, BOM y saltos de línea de Excel.
 *
 * @param string $valor Valor crudo.
 * @return string
 */
function assistec_csv_limpiar_email( $valor ) {
	$valor = trim( (string) $valor );
	$valor = trim( $valor, "\"'" );
	$valor = preg_replace( '/\s+/', '', $valor );
	return is_string( $valor ) ? $valor : '';
}

/**
 * Sanitiza campos de contacto/identidad de una fila CSV.
 *
 * @param array $fila Fila.
 * @return array
 */
function assistec_sanitizar_campos_taller_csv( array $fila ) {
	$fila['first_name']   = sanitize_text_field( assistec_csv_limpiar_texto_excel( $fila['first_name'] ?? '' ) );
	$fila['last_name']    = sanitize_text_field( assistec_csv_limpiar_texto_excel( $fila['last_name'] ?? '' ) );
	$fila['display_name'] = sanitize_text_field( assistec_csv_limpiar_texto_excel( $fila['display_name'] ?? '' ) );
	foreach ( array_keys( ASSISTEC_CSV_TALLER_CONTACT_METAS ) as $col ) {
		$crudo = $fila[ $col ] ?? '';
		if ( in_array( $col, array( 'telefono', 'telefono2' ), true ) ) {
			$fila[ $col ] = sanitize_text_field( assistec_csv_normalizar_telefono( $crudo ) );
		} elseif ( 'cp' === $col ) {
			$fila[ $col ] = sanitize_text_field( assistec_csv_normalizar_cp( $crudo ) );
		} else {
			$fila[ $col ] = sanitize_text_field( assistec_csv_limpiar_texto_excel( $crudo ) );
		}
	}
	return $fila;
}

/**
 * Guarda identidad y contacto WP (solo campos no vacíos del CSV).
 *
 * @param int   $user_id User ID.
 * @param array $fila    Fila sanitizada (celdas vacías = no tocar).
 */
function assistec_guardar_perfil_taller_desde_csv( $user_id, array $fila ) {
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

		if ( ( $fila['display_name'] ?? '' ) === '' ) {
			$result['errores']++;
			$msg = 'nombre_taller es obligatorio.';
			assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR: %s (%s)', $fila['linea'], $msg, $email ) );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $email,
				'user_id' => $existing_id ? (int) $existing_id : 0,
				'status'  => 'error',
				'message' => $msg,
			);
			continue;
		}

		$contacto_ok = assistec_csv_validar_telefono_cp( $fila );
		if ( is_wp_error( $contacto_ok ) ) {
			$result['errores']++;
			assistec_import_log_linea( $result, sprintf( 'Fila %d ERROR: %s (%s)', $fila['linea'], $contacto_ok->get_error_message(), $email ) );
			$result['filas'][] = array(
				'linea'   => $fila['linea'],
				'email'   => $email,
				'user_id' => $existing_id ? (int) $existing_id : 0,
				'status'  => 'error',
				'message' => $contacto_ok->get_error_message(),
			);
			continue;
		}

		if ( $existing_id ) {
			$check = assistec_validar_taller_existente_para_csv( $red_id, (int) $existing_id );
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
			assistec_import_log_linea( $result, sprintf( 'Fila %d: pendiente update %s → %s (user_id %d)', $fila['linea'], $email, assistec_csv_estado_etiqueta( $estado ), $existing_id ) );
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
		assistec_import_log_linea( $result, sprintf( 'Fila %d: pendiente alta %s login=%s estado=%s', $fila['linea'], $email, $login, assistec_csv_estado_etiqueta( $estado ) ) );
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
			if ( 'create' === $fila['accion'] ) {
				$msg = sprintf( 'Simulación OK: se crearía con estado %s.', assistec_csv_estado_etiqueta( $fila['estado'] ) );
				if ( 'activa' === $fila['estado'] ) {
					$msg .= ' Se enviaría el correo de acceso.';
				} else {
					$msg .= ' No se enviaría correo de acceso (taller inactivo).';
				}
			} else {
				$msg = sprintf( 'Simulación OK: se actualizaría a estado %s (user_id %d).', assistec_csv_estado_etiqueta( $fila['estado'] ), $fila['user_id'] );
			}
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

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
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
			$msg = sprintf( 'Creado con estado %s.', assistec_csv_estado_etiqueta( $fila['estado'] ) );
			if ( 'activa' === $fila['estado'] ) {
				$envio = assistec_enviar_correo_acceso_taller( (int) $creado );
				if ( is_wp_error( $envio ) ) {
					$result['correos_error']++;
					$msg .= ' Correo de acceso no enviado: ' . $envio->get_error_message();
				} else {
					$result['correos_ok']++;
					$msg .= ' Correo de acceso enviado.';
				}
			} else {
				delete_user_meta( (int) $creado, ASSISTEC_META_CORREO_ACCESO_PENDIENTE );
				$msg .= ' Sin correo de acceso (taller inactivo).';
			}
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

	assistec_import_log_linea(
		$result,
		sprintf(
			'Fin importación. ok=%d errores=%d correos_ok=%d correos_error=%d',
			$result['ok'],
			$result['errores'],
			(int) ( $result['correos_ok'] ?? 0 ),
			(int) ( $result['correos_error'] ?? 0 )
		)
	);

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
function assistec_validar_taller_existente_para_csv( $red_id, $user_id ) {
	$red_id  = absint( $red_id );
	$user_id = absint( $user_id );
	if ( ! get_userdata( $user_id ) ) {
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

	assistec_guardar_perfil_taller_desde_csv( $user_id, $fila );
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
		return sprintf( 'Sin cambios de ficha/estado (ya %s).', assistec_csv_estado_etiqueta( $estado ) );
	}

	if ( function_exists( 'assistec_sincronizar_usuario_corporativo' ) ) {
		assistec_sincronizar_usuario_corporativo( $user_id );
	}

	if ( $estado_cambio && 'inactiva' === $estado ) {
		return 'Baja aplicada: acceso cortado (estado=0), ficha actualizada y sync corporativo.';
	}
	if ( $estado_cambio && 'activa' === $estado ) {
		return 'Reactivado / ficha actualizada: estado=1 y sync corporativo.';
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
	$display  = ( $fila['display_name'] ?? '' ) !== ''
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

	$estado = ( ! empty( $fila['estado'] ) && in_array( $fila['estado'], array( 'activa', 'inactiva' ), true ) )
		? $fila['estado']
		: 'activa';

	update_user_meta( $user_id, 'taller_id_padre', (string) absint( $red_id ) );
	update_user_meta( $user_id, 'taller_estado_suscripcion', $estado );
	update_user_meta( $user_id, ASSISTEC_META_TALLER_IMPORTADO, '1' );

	// Solo metas de contacto (identidad ya va en wp_insert_user).
	foreach ( ASSISTEC_CSV_TALLER_CONTACT_METAS as $col => $meta_key ) {
		if ( ( $fila[ $col ] ?? '' ) === '' ) {
			continue;
		}
		update_user_meta( $user_id, $meta_key, $fila[ $col ] );
	}

	if ( function_exists( 'update_field' ) ) {
		update_field( 'taller_id_padre', absint( $red_id ), 'user_' . $user_id );
		update_field( 'taller_estado_suscripcion', $estado, 'user_' . $user_id );
	}

	if ( function_exists( 'assistec_sincronizar_usuario_corporativo' ) ) {
		assistec_sincronizar_usuario_corporativo( $user_id );
	}

	return (int) $user_id;
}
