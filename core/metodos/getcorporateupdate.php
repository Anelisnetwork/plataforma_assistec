<?php
/**
 * Sincronización corporativa Red / Taller (sin membresía Club).
 * - scope=red: crea/reactiva la propia Red (ta_idtipo=2, us_rango=2)
 * - scope=single: crea/reactiva taller hijo colgado de la Red
 * - scope=parent + inactive: revoca todos los hijos de la Red
 * - scope=delete: baja lógica (us_estado=0) y libera el email para reutilizarlo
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

if (empty($datos) || empty($datos['status'])) {
    http_response_code(400);
    echo json_encode(array('error' => 'Datos inválidos: se requiere status'));
    exit;
}

$email         = isset($datos['email']) ? filter_var(trim($datos['email']), FILTER_SANITIZE_EMAIL) : '';
$parent_email  = isset($datos['parent_email']) ? filter_var(trim($datos['parent_email']), FILTER_SANITIZE_EMAIL) : '';
$nombre        = htmlspecialchars(strip_tags(trim(($datos['first_name'] ?? '') . ' ' . ($datos['last_name'] ?? ''))), ENT_QUOTES, 'UTF-8');
$estado        = strtolower(htmlspecialchars(strip_tags(trim($datos['status'])), ENT_QUOTES, 'UTF-8'));
$scope         = isset($datos['scope']) ? strtolower(htmlspecialchars(strip_tags(trim($datos['scope'])), ENT_QUOTES, 'UTF-8')) : 'single';
$entity        = isset($datos['entity']) ? strtolower(htmlspecialchars(strip_tags(trim($datos['entity'])), ENT_QUOTES, 'UTF-8')) : '';

if ($nombre === '') {
    $nombre = $email !== '' ? $email : $parent_email;
}

$token_usuario = '';
$mensaje = '';
$id_red = 0;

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

if (!function_exists('assistec_corporate_resolver_red')) {
    /**
     * Localiza el taller de la Red en plataforma por email del usuario o del taller.
     * Para rango 2, us_idtaller es el ta_idtaller de la Red.
     */
    function assistec_corporate_resolver_red($parent_email) {
        $parent_email = addslashes($parent_email);

        // Solo usuarios activos: los dados de baja ya no ocupan el email.
        $q = "SELECT us_idtaller FROM usuarios WHERE (us_correo='$parent_email' OR us_nick='$parent_email') AND us_idtaller > 0 AND us_estado='1' LIMIT 1";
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

if (!function_exists('assistec_corporate_soft_delete_by_email')) {
    /**
     * Baja lógica: us_estado=0, limpia token y libera correo/nick para poder reutilizarlos.
     */
    function assistec_corporate_soft_delete_by_email($email) {
        if ($email === '') {
            return array('error' => 'Email requerido para baja');
        }

        $email_sql = addslashes($email);
        $q = "SELECT us_idusuario, us_idtaller, us_correo FROM usuarios WHERE (us_correo='$email_sql' OR us_nick='$email_sql') LIMIT 1";
        $dcli = fetch_assoc($q);
        if (!$dcli) {
            return array(
                'id_usuario' => 0,
                'mensaje'    => 'Usuario no encontrado en plataforma (nada que dar de baja): ' . $email,
            );
        }

        $id_usuario = (int) $dcli['us_idusuario'];
        $id_taller  = (int) $dcli['us_idtaller'];
        $liberado   = 'baja_' . $id_usuario . '_' . $email;
        if (strlen($liberado) > 190) {
            $liberado = 'baja_' . $id_usuario . '_' . substr(md5($email), 0, 16);
        }
        $liberado_sql = addslashes($liberado);

        query("UPDATE usuarios SET us_estado='0', wp_token='', us_correo='$liberado_sql', us_nick='$liberado_sql' WHERE us_idusuario='$id_usuario'");

        if ($id_taller > 0) {
            query("UPDATE talleres SET ta_email='$liberado_sql' WHERE ta_idtaller='$id_taller'");
        }

        return array(
            'id_usuario' => $id_usuario,
            'id_taller'  => $id_taller,
            'mensaje'    => 'Baja lógica y email liberado: ' . $email . ' → ' . $liberado,
        );
    }
}

if (!function_exists('assistec_corporate_ensure_red')) {
    /**
     * Crea o reactiva la Red (taller tipo 2 + usuario rango 2).
     * Devuelve array(id_red, token, mensaje) o array con error.
     */
    function assistec_corporate_ensure_red($email, $nombre, $activar) {
        if ($email === '') {
            return array('error' => 'Email de la Red requerido');
        }

        $email_sql  = addslashes($email);
        $nombre_sql = addslashes($nombre !== '' ? $nombre : $email);
        $id_red     = assistec_corporate_resolver_red($email);

        $q = "SELECT us_idusuario, us_estado, us_idtaller, us_rango, wp_token FROM usuarios WHERE (us_correo='$email_sql' OR us_nick='$email_sql') AND us_estado='1' LIMIT 1";
        $dcli = fetch_assoc($q);

        if ($id_red <= 0) {
            // Crear taller tipo Red
            query("INSERT INTO talleres (ta_idtipo, ta_iddirfac, ta_idparent, ta_nombre, ta_contacto, ta_telefono1, ta_email, ta_direccion, ta_cp, ta_localidad, ta_provincia, ta_contrato, ta_abono, ta_vencimiento, ta_testing) VALUES ('2', '0', '0', '$nombre_sql', '$nombre_sql', '', '$email_sql', '', '', '', '', '0', '', '', 0)");
            $id_red = (int) insertado();
        } else {
            query("UPDATE talleres SET ta_idtipo='2', ta_idparent='0', ta_nombre='$nombre_sql', ta_email='$email_sql' WHERE ta_idtaller='$id_red'");
        }

        $token_usuario = '';

        if ($dcli) {
            $id_usuario = (int) $dcli['us_idusuario'];
            query("UPDATE usuarios SET us_idtaller='$id_red', us_rango='2' WHERE us_idusuario='$id_usuario'");

            if ($activar) {
                if ($dcli['us_estado'] == '1' && !empty($dcli['wp_token'])) {
                    $token_usuario = $dcli['wp_token'];
                } else {
                    $token_usuario = assistec_corporate_mint_token();
                    query("UPDATE usuarios SET us_estado='1', wp_token='$token_usuario' WHERE us_idusuario='$id_usuario'");
                }
                $mensaje = 'Red corporativa activa: ' . $id_red;
            } else {
                query("UPDATE usuarios SET us_estado='0' WHERE us_idusuario='$id_usuario'");
                $mensaje = 'Red corporativa inactiva: ' . $id_red;
            }
        } else {
            query("INSERT INTO usuarios (us_nick, us_correo, us_pass, us_fecha_alta, us_estado, us_rango, us_idtaller, wp_token) VALUES ('$email_sql', '$email_sql', '', '" . date('Y-m-d H:i:s') . "', '0', '2', '$id_red', 0)");
            $id_usuario = insertado();

            if ($activar) {
                $token_usuario = assistec_corporate_mint_token();
                query("UPDATE usuarios SET wp_token='$token_usuario', us_estado='1' WHERE us_idusuario='$id_usuario'");
                $mensaje = 'Red corporativa creada: ' . $id_red;
            } else {
                $mensaje = 'Red corporativa creada inactiva: ' . $id_red;
            }
        }

        return array(
            'id_red'  => $id_red,
            'token'   => $token_usuario,
            'mensaje' => $mensaje,
        );
    }
}

// ------------------------------------------------------------------
// scope=delete: baja lógica + liberar email (solo corporativo WP)
// ------------------------------------------------------------------
if ($scope === 'delete') {
    if ($email === '') {
        http_response_code(400);
        echo json_encode(array('error' => 'Datos inválidos: email requerido para delete'));
        exit;
    }

    $resultado = assistec_corporate_soft_delete_by_email($email);
    if (!empty($resultado['error'])) {
        http_response_code(400);
        echo json_encode(array('error' => $resultado['error'], 'success' => false, 'token' => ''));
        exit;
    }

    // Si era una Red, desactivar hijos (sin liberar sus emails: pueden seguir en WP).
    if ($entity === 'red' && !empty($resultado['id_taller'])) {
        $id_red = (int) $resultado['id_taller'];
        query("UPDATE usuarios u INNER JOIN talleres t ON u.us_idtaller = t.ta_idtaller SET u.us_estado='0' WHERE t.ta_idparent='$id_red'");
        $resultado['mensaje'] .= '; hijos desactivados';
    }

    __log_error($resultado['mensaje'], 3, 'integracion-red-corporativa');

    http_response_code(200);
    echo json_encode(array(
        'success' => true,
        'mensaje' => $resultado['mensaje'],
        'token'   => '',
        'id_red'  => $resultado['id_taller'] ?? 0,
    ));
    exit;
}

// ------------------------------------------------------------------
// scope=red: alta / activación / desactivación de la propia Red
// ------------------------------------------------------------------
if ($scope === 'red') {
    if ($email === '') {
        http_response_code(400);
        echo json_encode(array('error' => 'Datos inválidos: email de la Red requerido'));
        exit;
    }

    $activar = ($estado === 'active');
    if (!$activar && !in_array($estado, array('inactive', 'cancelled', 'expired', 'paused'), true)) {
        http_response_code(400);
        echo json_encode(array('error' => 'Status no reconocido: ' . $estado));
        exit;
    }

    $resultado = assistec_corporate_ensure_red($email, $nombre, $activar);
    if (!empty($resultado['error'])) {
        http_response_code(400);
        echo json_encode(array('error' => $resultado['error'], 'success' => false, 'token' => ''));
        exit;
    }

    // Si se inactiva la Red, revocar también sus talleres hijos
    if (!$activar && !empty($resultado['id_red'])) {
        $id_red = (int) $resultado['id_red'];
        query("UPDATE usuarios u INNER JOIN talleres t ON u.us_idtaller = t.ta_idtaller SET u.us_estado='0' WHERE t.ta_idparent='$id_red'");
        $resultado['mensaje'] .= '; hijos revocados';
    }

    __log_error($resultado['mensaje'], 3, 'integracion-red-corporativa');

    http_response_code(200);
    echo json_encode(array(
        'success' => true,
        'mensaje' => $resultado['mensaje'],
        'token'   => $resultado['token'],
        'id_red'  => $resultado['id_red'],
    ));
    exit;
}

// ------------------------------------------------------------------
// Talleres hijos: hace falta la Red padre (se crea si no existe)
// ------------------------------------------------------------------
if ($parent_email === '') {
    http_response_code(400);
    echo json_encode(array('error' => 'Datos inválidos: se requiere parent_email'));
    exit;
}

$id_red = assistec_corporate_resolver_red($parent_email);
if ($id_red <= 0) {
    // Crear la Red automáticamente a partir del email padre
    $resultado_red = assistec_corporate_ensure_red($parent_email, $parent_email, true);
    if (!empty($resultado_red['error']) || empty($resultado_red['id_red'])) {
        http_response_code(400);
        echo json_encode(array(
            'error'   => $resultado_red['error'] ?? 'No se pudo crear la Red padre en la plataforma',
            'success' => false,
            'token'   => '',
        ));
        exit;
    }
    $id_red = (int) $resultado_red['id_red'];
}

if ($estado === 'active') {
    if ($email === '') {
        http_response_code(400);
        echo json_encode(array('error' => 'Datos inválidos: email del taller hijo requerido para status active'));
        exit;
    }

    $email_sql = addslashes($email);
    $nombre_sql = addslashes($nombre);

    $q = "SELECT us_idusuario, us_estado, us_idtaller, wp_token FROM usuarios WHERE (us_correo='$email_sql' OR us_nick='$email_sql') AND us_estado='1' LIMIT 1";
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

        if (!empty($dcli['wp_token'])) {
            $token_usuario = $dcli['wp_token'];
            $mensaje = 'Usuario corporativo ya activo bajo la red ' . $id_red;
        } else {
            $token_usuario = assistec_corporate_mint_token();
            query("UPDATE usuarios SET us_estado='1', wp_token='$token_usuario', us_rango='3' WHERE us_idusuario='$id_usuario'");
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
        $q = "SELECT us_idusuario, us_estado FROM usuarios WHERE (us_correo='$email_sql' OR us_nick='$email_sql') AND us_estado='1' LIMIT 1";
        $dcli = fetch_assoc($q);
        if ($dcli) {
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
