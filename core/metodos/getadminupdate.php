<?php
/**
 * SSO Super-Admin plataforma desde WordPress.
 * Asegura un usuario us_rango=1 activo con wp_token (sin taller).
 * No convierte cuentas Club/Red/Taller (rango 2/3) en Super-Admin.
 */
$clave_secreta = _SHARED_SECRET_;

$headers = null;
if ( isset( $_SERVER['Authorization'] ) ) {
	$headers = trim( $_SERVER['Authorization'] );
} elseif ( isset( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
	$headers = trim( $_SERVER['HTTP_AUTHORIZATION'] );
} elseif ( function_exists( 'apache_request_headers' ) ) {
	$requestHeaders = apache_request_headers();
	$requestHeaders = array_combine( array_map( 'ucwords', array_keys( $requestHeaders ) ), array_values( $requestHeaders ) );
	if ( isset( $requestHeaders['Authorization'] ) ) {
		$headers = trim( $requestHeaders['Authorization'] );
	}
}

$token_recibido = '';
if ( ! empty( $headers ) && preg_match( '/Bearer\s(\S+)/', $headers, $matches ) ) {
	$token_recibido = $matches[1];
}

if ( empty( $token_recibido ) || ! verify_token( $token_recibido, $clave_secreta ) ) {
	http_response_code( 401 );
	echo json_encode( array( 'error' => 'Acceso denegado. Token inválido o ausente.' ) );
	exit;
}

$json_data = file_get_contents( 'php://input' );
$datos     = json_decode( $json_data, true );

if ( empty( $datos ) || empty( $datos['email'] ) ) {
	http_response_code( 400 );
	echo json_encode( array( 'error' => 'Datos inválidos: se requiere email' ) );
	exit;
}

$email  = filter_var( trim( $datos['email'] ), FILTER_SANITIZE_EMAIL );
$nombre = isset( $datos['first_name'] ) || isset( $datos['last_name'] )
	? htmlspecialchars( strip_tags( trim( ( $datos['first_name'] ?? '' ) . ' ' . ( $datos['last_name'] ?? '' ) ) ), ENT_QUOTES, 'UTF-8' )
	: '';

if ( $email === '' || ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
	http_response_code( 400 );
	echo json_encode( array( 'error' => 'Email no válido' ) );
	exit;
}

if ( $nombre === '' ) {
	$nombre = $email;
}

$email_sql = addslashes( $email );

if ( ! function_exists( 'assistec_admin_mint_token' ) ) {
	function assistec_admin_mint_token() {
		$token_usuario = generate_token();
		$token_existe  = num_rows( "SELECT us_idusuario FROM usuarios WHERE wp_token='$token_usuario'" );
		while ( $token_existe > 0 ) {
			$token_usuario = generate_token();
			$token_existe  = num_rows( "SELECT us_idusuario FROM usuarios WHERE wp_token='$token_usuario'" );
		}
		return $token_usuario;
	}
}

$dcli = fetch_assoc(
	"SELECT us_idusuario, us_estado, us_idtaller, us_rango, wp_token, us_correo
	 FROM usuarios
	 WHERE us_correo='$email_sql'
	 ORDER BY us_estado DESC, us_idusuario DESC
	 LIMIT 1"
);

$token_usuario = '';
$id_usuario    = 0;

if ( is_array( $dcli ) && ! empty( $dcli['us_idusuario'] ) ) {
	$id_usuario = (int) $dcli['us_idusuario'];
	$rango      = (int) $dcli['us_rango'];
	$es_super   = ( $rango === 1 ) || ( $id_usuario === 5 );

	// No elevar Club (3) ni Red (2) a Super-Admin por este canal.
	if ( ! $es_super && in_array( $rango, array( 2, 3 ), true ) ) {
		http_response_code( 409 );
		echo json_encode(
			array(
				'error' => 'Este email ya es usuario Club/Red/Taller en plataforma. Usa otra cuenta staff para Super-Admin.',
			)
		);
		exit;
	}

	$token_usuario = ! empty( $dcli['wp_token'] ) ? $dcli['wp_token'] : assistec_admin_mint_token();
	query(
		"UPDATE usuarios SET us_estado='1', us_rango='1', us_idtaller=0, wp_token='" . addslashes( $token_usuario ) . "'
		 WHERE us_idusuario='$id_usuario'"
	);
} else {
	$token_usuario = assistec_admin_mint_token();
	$token_sql     = addslashes( $token_usuario );
	$fecha         = date( 'Y-m-d H:i:s' );
	$ok_user       = query(
		"INSERT INTO usuarios (us_nick, us_correo, us_pass, us_fecha_alta, us_estado, us_rango, us_idtaller, wp_token)
		 VALUES ('$email_sql', '$email_sql', '', '$fecha', '1', '1', 0, '$token_sql')"
	);
	if ( ! $ok_user ) {
		http_response_code( 500 );
		echo json_encode( array( 'error' => 'No se pudo crear el usuario Super-Admin en plataforma' ) );
		exit;
	}
	$id_usuario = (int) insertado();
}

http_response_code( 200 );
echo json_encode(
	array(
		'ok'      => true,
		'id'      => $id_usuario,
		'token'   => $token_usuario,
		'message' => 'Super-Admin listo para silent login',
	)
);
