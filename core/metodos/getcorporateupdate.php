<?php
/**
 * Sincronización corporativa Red → Taller (sin membresía Club).
 * Crea/reactiva el taller hijo colgado de la Red (ta_idparent) y emite wp_token.
 */
$clave_secreta = _SHARED_SECRET_;

$headers = null;
if (isset($_SERVER['Authorization'])) {
    $headers = trim($_SERVER['Authorization']);
} elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $headers = trim($_SERVER['HTTP_AUTHORIZATION']);
} elseif (function_exists('apache_request_headers')) {
    $requestHeaders = apache_request_headers();
    $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
    if (isset($requestHeaders['Authorization'])) {
        $headers = trim($requestHeaders['Authorization']);
    }
}

$token_recibido = '';
if (!empty($headers) && preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
    $token_recibido = $matches[1];
}

if (empty($token_recibido) || !verify_token($token_recibido, $clave_secreta)) {
    http_response_code(401);
    echo json_encode(array('error' => 'Acceso denegado. Token inválido o ausente.'));
    exit;
}

$json_data = file_get_contents('php://input');
$datos = json_decode($json_data, true);

if (empty($datos) || empty($datos['parent_email']) || empty($datos['status'])) {
    http_response_code(400);
    echo json_encode(array('error' => 'Datos inválidos: se requieren parent_email y status'));
    exit;
}

$email         = isset($datos['email']) ? filter_var(trim($datos['email']), FILTER_SANITIZE_EMAIL) : '';
$parent_email  = filter_var(trim($datos['parent_email']), FILTER_SANITIZE_EMAIL);
$nombre        = htmlspecialchars(strip_tags(trim(($datos['first_name'] ?? '') . ' ' . ($datos['last_name'] ?? ''))), ENT_QUOTES, 'UTF-8');
$estado        = strtolower(htmlspecialchars(strip_tags(trim($datos['status'])), ENT_QUOTES, 'UTF-8'));
$scope         = isset($datos['scope']) ? strtolower(htmlspecialchars(strip_tags(trim($datos['scope'])), ENT_QUOTES, 'UTF-8')) : 'single';

if ($nombre === '') {
    $nombre = $email !== '' ? $email : $parent_email;
}

$token_usuario = '';
$mensaje = '';

if (!function_exists('assistec_corporate_resolver_red')) {
    /**
     * Localiza el taller de la Red en plataforma por email del usuario o del taller.
     * Para rango 2, us_idtaller es el ta_idtaller de la Red.
     */
    function assistec_corporate_resolver_red($parent_email) {
        $parent_email = addslashes($parent_email);

        $q = "SELECT us_idtaller FROM usuarios WHERE (us_correo='$parent_email' OR us_nick='$parent_email') AND us_idtaller > 0 LIMIT 1";
        $id_taller = fetch_array($q, 'us_idtaller');
        if (!empty($id_taller)) {
            return (int) $id_taller;
        }

        $q = "SELECT ta_idtaller FROM talleres WHERE ta_email='$parent_email' AND ta_idtipo=2 LIMIT 1";
        $id_taller = fetch_array($q, 'ta_idtaller');
        if (!empty($id_taller)) {
            return (int) $id_taller;
        }

        $q = "SELECT ta_idtaller FROM talleres WHERE ta_email='$parent_email' LIMIT 1";
        $id_taller = fetch_array($q, 'ta_idtaller');
        return !empty($id_taller) ? (int) $id_taller : 0;
    }
}

if (!function_exists('assistec_corporate_mint_token')) {
    function assistec_corporate_mint_token() {
        $token_usuario = generate_token();
        $token_existe = num_rows("SELECT us_idusuario FROM usuarios WHERE wp_token='$token_usuario'");
        while ($token_existe > 0) {
            $token_usuario = generate_token();
            $token_existe = num_rows("SELECT us_idusuario FROM usuarios WHERE wp_token='$token_usuario'");
        }
        return $token_usuario;
    }
}

$id_red = assistec_corporate_resolver_red($parent_email);
if ($id_red <= 0) {
    http_response_code(400);
    echo json_encode(array(
        'error'   => 'Red padre no encontrada en la plataforma. Cree antes la red en el cuadro de mando.',
        'success' => false,
        'token'   => '',
    ));
    exit;
}

if ($estado === 'active') {
    if ($email === '') {
        http_response_code(400);
        echo json_encode(array('error' => 'Datos inválidos: email del taller hijo requerido para status active'));
        exit;
    }

    $email_sql = addslashes($email);
    $nombre_sql = addslashes($nombre);

    $q = "SELECT us_idusuario, us_estado, us_idtaller, wp_token FROM usuarios WHERE (us_correo='$email_sql' OR us_nick='$email_sql') LIMIT 1";
    $dcli = fetch_assoc($q);

    if ($dcli) {
        $id_usuario = (int) $dcli['us_idusuario'];
        $id_taller_hijo = (int) $dcli['us_idtaller'];

        if ($id_taller_hijo > 0) {
            query("UPDATE talleres SET ta_idparent='$id_red', ta_idtipo='1' WHERE ta_idtaller='$id_taller_hijo'");
        } else {
            query("INSERT INTO talleres (ta_idtipo, ta_iddirfac, ta_idparent, ta_nombre, ta_contacto, ta_telefono1, ta_email, ta_direccion, ta_cp, ta_localidad, ta_provincia, ta_contrato, ta_abono, ta_vencimiento, ta_testing) VALUES ('1', '0', '$id_red', '$nombre_sql', '$nombre_sql', '', '$email_sql', '', '', '', '', '0', '', '', 0)");
            $id_taller_hijo = insertado();
            query("UPDATE usuarios SET us_idtaller='$id_taller_hijo' WHERE us_idusuario='$id_usuario'");
        }

        // Si ya está activo y tiene token, lo reutilizamos (como el Club cuando no regenera).
        if ($dcli['us_estado'] == '1' && !empty($dcli['wp_token'])) {
            $token_usuario = $dcli['wp_token'];
            $mensaje = 'Usuario corporativo ya activo bajo la red ' . $id_red;
        } else {
            $token_usuario = assistec_corporate_mint_token();
            query("UPDATE usuarios SET us_estado='1', wp_token='$token_usuario' WHERE us_idusuario='$id_usuario'");
            $mensaje = 'Usuario corporativo reactivado bajo la red ' . $id_red;
        }
    } else {
        query("INSERT INTO usuarios (us_nick, us_correo, us_pass, us_fecha_alta, us_estado, us_rango, wp_token) VALUES ('$email_sql', '$email_sql', '', '" . date('Y-m-d H:i:s') . "', '0', '3', 0)");
        $id_usuario = insertado();

        $token_usuario = assistec_corporate_mint_token();
        query("UPDATE usuarios SET wp_token='$token_usuario', us_estado='1' WHERE us_idusuario='$id_usuario'");

        query("INSERT INTO talleres (ta_idtipo, ta_iddirfac, ta_idparent, ta_nombre, ta_contacto, ta_telefono1, ta_email, ta_direccion, ta_cp, ta_localidad, ta_provincia, ta_contrato, ta_abono, ta_vencimiento, ta_testing) VALUES ('1', '0', '$id_red', '$nombre_sql', '$nombre_sql', '', '$email_sql', '', '', '', '', '0', '', '', 0)");
        $id_taller = insertado();
        query("UPDATE usuarios SET us_idtaller='$id_taller' WHERE us_idusuario='$id_usuario'");

        $mensaje = 'Usuario corporativo creado bajo la red ' . $id_red;
    }

    __log_error($mensaje, 3, 'integracion-red-corporativa');

} elseif (in_array($estado, array('inactive', 'cancelled', 'expired', 'paused'), true)) {

    if ($scope === 'parent') {
        query("UPDATE usuarios u INNER JOIN talleres t ON u.us_idtaller = t.ta_idtaller SET u.us_estado='0' WHERE t.ta_idparent='$id_red'");
        $mensaje = 'Revocados todos los talleres hijos de la red ' . $id_red;
    } else {
        if ($email === '') {
            http_response_code(400);
            echo json_encode(array('error' => 'Datos inválidos: email del hijo requerido para inactive single'));
            exit;
        }
        $email_sql = addslashes($email);
        $q = "SELECT us_idusuario, us_estado FROM usuarios WHERE (us_correo='$email_sql' OR us_nick='$email_sql') LIMIT 1";
        $dcli = fetch_assoc($q);
        if ($dcli && $dcli['us_estado'] != '0') {
            query("UPDATE usuarios SET us_estado='0' WHERE us_idusuario='{$dcli['us_idusuario']}'");
        }
        $mensaje = 'Usuario corporativo inactivado: ' . $email;
    }

    $token_usuario = '';
    __log_error($mensaje, 3, 'integracion-red-corporativa');

} else {
    http_response_code(400);
    echo json_encode(array('error' => 'Status no reconocido: ' . $estado));
    exit;
}

http_response_code(200);
echo json_encode(array(
    'success' => true,
    'mensaje' => $mensaje,
    'token'   => $token_usuario,
    'id_red'  => $id_red,
));
exit;
