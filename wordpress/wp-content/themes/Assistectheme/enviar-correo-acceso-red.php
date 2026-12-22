<?php
/**
 * URL para Plesk: envía un lote de correos de acceso Assistec.
 *
 * Plesk → Obtener una URL, cada 5 minutos:
 * https://assistec.es/wp-content/themes/Assistectheme/enviar-correo-acceso-red.php?key=CLAVE
 *
 * Cambia ASSISTEC_CRON_CORREO_RED_ID por el ID de usuario WordPress de la Red.
 * La clave evita que cualquiera dispare el envío.
 */

/** ID de usuario WordPress de la Red de talleres. Confirmar en producción. */
const ASSISTEC_CRON_CORREO_RED_ID = 2032;

/** Clave de la URL de Plesk. No compartir. */
const ASSISTEC_CRON_CORREO_CLAVE = 'assistec-correo-acceso-7f3c9e2a1b84d6f0';

$clave = isset( $_GET['key'] ) ? (string) $_GET['key'] : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( '' === $clave || ! hash_equals( ASSISTEC_CRON_CORREO_CLAVE, $clave ) ) {
	http_response_code( 403 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	exit( 'Forbidden' );
}

$wp_load = dirname( __DIR__, 3 ) . '/wp-load.php';
if ( ! is_readable( $wp_load ) ) {
	http_response_code( 500 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	exit( 'No se encuentra wp-load.php' );
}

require_once $wp_load;

if ( ! function_exists( 'assistec_procesar_lote_correo_acceso' ) ) {
	http_response_code( 500 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	exit( 'No está cargada la función de lote de correo de acceso.' );
}

$result = assistec_procesar_lote_correo_acceso( ASSISTEC_CRON_CORREO_RED_ID );

header( 'Content-Type: text/plain; charset=utf-8' );
echo $result['mensaje'] . "\n";
