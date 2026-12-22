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
$parent_nombre = isset($datos['parent_nombre']) ? htmlspecialchars(strip_tags(trim((string) $datos['parent_nombre'])), ENT_QUOTES, 'UTF-8') : '';
$nombre        = htmlspecialchars(strip_tags(trim(($datos['first_name'] ?? '') . ' ' . ($datos['last_name'] ?? ''))), ENT_QUOTES, 'UTF-8');
$display_name  = isset($datos['display_name']) ? htmlspecialchars(strip_tags(trim((string) $datos['display_name'])), ENT_QUOTES, 'UTF-8') : '';
if ($display_name === '' && isset($datos['nombre'])) {
    $display_name = htmlspecialchars(strip_tags(trim((string) $datos['nombre'])), ENT_QUOTES, 'UTF-8');
}
if ($display_name !== '') {
    $nombre = $display_name;
}
$contacto   = isset($datos['contacto']) ? htmlspecialchars(strip_tags(trim((string) $datos['contacto'])), ENT_QUOTES, 'UTF-8') : '';
$telefono   = isset($datos['telefono']) ? htmlspecialchars(strip_tags(trim((string) $datos['telefono'])), ENT_QUOTES, 'UTF-8') : '';
$telefono2  = isset($datos['telefono2']) ? htmlspecialchars(strip_tags(trim((string) $datos['telefono2'])), ENT_QUOTES, 'UTF-8') : '';
$direccion  = isset($datos['direccion']) ? htmlspecialchars(strip_tags(trim((string) $datos['direccion'])), ENT_QUOTES, 'UTF-8') : '';
$cp         = isset($datos['cp']) ? htmlspecialchars(strip_tags(trim((string) $datos['cp'])), ENT_QUOTES, 'UTF-8') : '';
$localidad  = isset($datos['localidad']) ? htmlspecialchars(strip_tags(trim((string) $datos['localidad'])), ENT_QUOTES, 'UTF-8') : '';
$provincia  = isset($datos['provincia']) ? htmlspecialchars(strip_tags(trim((string) $datos['provincia'])), ENT_QUOTES, 'UTF-8') : '';
$estado        = strtolower(htmlspecialchars(strip_tags(trim($datos['status'])), ENT_QUOTES, 'UTF-8'));
$scope         = isset($datos['scope']) ? strtolower(htmlspecialchars(strip_tags(trim($datos['scope'])), ENT_QUOTES, 'UTF-8')) : 'single';
$entity        = isset($datos['entity']) ? strtolower(htmlspecialchars(strip_tags(trim($datos['entity'])), ENT_QUOTES, 'UTF-8')) : '';

if ($nombre === '') {
    $nombre = $email !== '' ? $email : $parent_email;
}
// En INSERT, si no hay contacto se usa el nombre; en UPDATE vacío = no pisar.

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

if (!function_exists('assistec_corporate_find_usuario_por_email')) {
    /**
     * Busca usuario por us_correo exacto.
     * Las bajas usan correo "baja_{id}_…", no chocan con el email real.
     * No usa us_nick (evita pillar bajas a medias).
     */
    function assistec_corporate_find_usuario_por_email($email, $solo_activos = false) {
        $email_sql = addslashes($email);
        $filtro_estado = $solo_activos ? " AND us_estado='1'" : '';
        $q = "SELECT us_idusuario, us_estado, us_idtaller, us_rango, wp_token, us_correo, us_nick
              FROM usuarios
              WHERE us_correo='$email_sql'
              {$filtro_estado}
              ORDER BY us_estado DESC, us_idusuario DESC
              LIMIT 1";
        $dcli = fetch_assoc($q);
        return $dcli ? $dcli : null;
    }
}

if (!function_exists('assistec_corporate_usuario_existe')) {
    function assistec_corporate_usuario_existe($id_usuario, $email = '') {
        $id_usuario = (int) $id_usuario;
        if ($id_usuario <= 0) {
            return false;
        }
        $email_sql = addslashes($email);
        $extra = $email !== '' ? " AND us_correo='$email_sql'" : '';
        $found = fetch_array("SELECT us_idusuario FROM usuarios WHERE us_idusuario='$id_usuario'{$extra} LIMIT 1", 'us_idusuario');
        return !empty($found) && (int) $found === $id_usuario;
    }
}

if (!function_exists('assistec_corporate_archivar_taller')) {
    function assistec_corporate_archivar_taller($id_taller, $email_ref = '') {
        $id_taller = (int) $id_taller;
        if ($id_taller <= 0) {
            return;
        }
        $liberado = 'baja_' . $id_taller . '_' . ($email_ref !== '' ? $email_ref : 'orphan');
        if (strlen($liberado) > 190) {
            $liberado = 'baja_' . $id_taller . '_' . substr(md5($email_ref), 0, 16);
        }
        $liberado_sql = addslashes($liberado);
        query("UPDATE talleres SET ta_email='$liberado_sql' WHERE ta_idtaller='$id_taller'");
    }
}

if (!function_exists('assistec_corporate_resolver_red')) {
    /**
     * Localiza el taller de la Red en plataforma por email del usuario o del taller.
     */
    function assistec_corporate_resolver_red($parent_email) {
        $parent_email_sql = addslashes($parent_email);

        $dcli = assistec_corporate_find_usuario_por_email($parent_email, false);
        if ($dcli && (int) $dcli['us_idtaller'] > 0) {
            return (int) $dcli['us_idtaller'];
        }

        $q = "SELECT ta_idtaller FROM talleres WHERE ta_email='$parent_email_sql' AND ta_idtipo=2 LIMIT 1";
        $id_taller = fetch_array($q, 'ta_idtaller');
        if (!empty($id_taller)) {
            return (int) $id_taller;
        }

        $q = "SELECT ta_idtaller FROM talleres WHERE ta_email='$parent_email_sql' LIMIT 1";
        $id_taller = fetch_array($q, 'ta_idtaller');
        return !empty($id_taller) ? (int) $id_taller : 0;
    }
}

if (!function_exists('assistec_corporate_soft_delete_by_email')) {
    /**
     * Baja lógica: us_estado=0, limpia token y libera correo/nick.
     * Solo filas con us_correo exacto.
     */
    function assistec_corporate_soft_delete_by_email($email) {
        if ($email === '') {
            return array('error' => 'Email requerido para baja');
        }

        $email_sql = addslashes($email);

        query("UPDATE usuarios SET us_nick=us_correo WHERE us_nick='$email_sql' AND LEFT(us_correo, 5)='baja_'");

        $filas = list_object("SELECT us_idusuario, us_idtaller, us_correo FROM usuarios WHERE us_correo='$email_sql'");
        if (count($filas) === 0) {
            return array(
                'id_usuario' => 0,
                'id_taller'  => 0,
                'mensaje'    => 'Usuario no encontrado en plataforma (nada que dar de baja): ' . $email,
            );
        }

        $id_usuario_ref = 0;
        $id_taller_ref  = 0;
        $liberados      = array();

        foreach ($filas as $fila) {
            $id_usuario = (int) $fila->us_idusuario;
            $id_taller  = (int) $fila->us_idtaller;
            $liberado   = 'baja_' . $id_usuario . '_' . $email;
            if (strlen($liberado) > 190) {
                $liberado = 'baja_' . $id_usuario . '_' . substr(md5($email), 0, 16);
            }
            $liberado_sql = addslashes($liberado);

            query("UPDATE usuarios SET us_estado='0', wp_token=NULL, us_correo='$liberado_sql', us_nick='$liberado_sql' WHERE us_idusuario='$id_usuario'");

            if ($id_taller > 0) {
                query("UPDATE talleres SET ta_email='$liberado_sql' WHERE ta_idtaller='$id_taller' AND ta_email='$email_sql'");
            }

            $id_usuario_ref = $id_usuario;
            $id_taller_ref  = $id_taller > 0 ? $id_taller : $id_taller_ref;
            $liberados[]    = $liberado;
        }

        return array(
            'id_usuario' => $id_usuario_ref,
            'id_taller'  => $id_taller_ref,
            'mensaje'    => 'Baja lógica y email liberado: ' . $email . ' → ' . implode(', ', $liberados),
        );
    }
}

if (!function_exists('assistec_corporate_ensure_red')) {
    /**
     * Crea o reactiva la Red (taller tipo 2 + usuario rango 2).
     * Orden: usuario primero (como el Club), luego taller, luego enlace.
     * Si algo falla, no deja éxito falso ni taller huérfano con email real.
     */
    function assistec_corporate_ensure_red($email, $nombre, $activar) {
        if ($email === '') {
            return array('error' => 'Email de la Red requerido');
        }

        $email_sql  = addslashes($email);
        $nombre_sql = addslashes($nombre !== '' ? $nombre : $email);
        $fecha      = date('Y-m-d H:i:s');
        $id_red     = assistec_corporate_resolver_red($email);
        $dcli       = assistec_corporate_find_usuario_por_email($email, false);
        $taller_nuevo = false;
        $token_usuario = '';

        // --- Usuario existente: reactivar / desactivar ---
        if ($dcli) {
            $id_usuario = (int) $dcli['us_idusuario'];

            if ($id_red <= 0) {
                $ok_taller = query("INSERT INTO talleres (ta_idtipo, ta_iddirfac, ta_idparent, ta_nombre, ta_contacto, ta_telefono1, ta_email, ta_direccion, ta_cp, ta_localidad, ta_provincia, ta_contrato, ta_abono, ta_vencimiento, ta_testing) VALUES ('2', '0', '0', '$nombre_sql', '$nombre_sql', '', '$email_sql', '', '', '', '', '0', '', '', 0)");
                $id_red = (int) insertado();
                if (!$ok_taller || $id_red <= 0) {
                    return array('error' => 'No se pudo crear el taller Red en plataforma');
                }
                $taller_nuevo = true;
            } else {
                query("UPDATE talleres SET ta_idtipo='2', ta_idparent='0', ta_nombre='$nombre_sql', ta_email='$email_sql' WHERE ta_idtaller='$id_red'");
            }

            query("UPDATE usuarios SET us_idtaller='$id_red', us_rango='2', us_correo='$email_sql', us_nick='$email_sql' WHERE us_idusuario='$id_usuario'");

            if ($activar) {
                if ($dcli['us_estado'] == '1' && !empty($dcli['wp_token'])) {
                    $token_usuario = $dcli['wp_token'];
                    $mensaje = 'Red corporativa ya activa: ' . $id_red;
                } else {
                    $token_usuario = assistec_corporate_mint_token();
                    query("UPDATE usuarios SET us_estado='1', wp_token='$token_usuario' WHERE us_idusuario='$id_usuario'");
                    $mensaje = 'Red corporativa reactivada: ' . $id_red;
                }
            } else {
                query("UPDATE usuarios SET us_estado='0', wp_token=NULL WHERE us_idusuario='$id_usuario'");
                $mensaje = 'Red corporativa inactiva: ' . $id_red;
            }

            return array(
                'id_red'  => $id_red,
                'token'   => $token_usuario,
                'mensaje' => $mensaje,
            );
        }

        // --- Alta nueva: usuario primero (evita taller huérfano) ---
        // Misma base que getmembershipupdate + us_rango/us_testing como altas internas.
        // wp_token es UNIQUE: nunca insertar 0/'' (chocan). Activo → token único; inactivo → NULL.
        $token_insert = 'NULL';
        if ($activar) {
            $token_usuario = assistec_corporate_mint_token();
            $token_insert = "'" . addslashes($token_usuario) . "'";
        }

        $ok_user = query("INSERT INTO usuarios (us_nick, us_correo, us_pass, us_fecha_alta, us_estado, us_rango, us_idtaller, wp_token) VALUES ('$email_sql', '$email_sql', '', '$fecha', '" . ($activar ? '1' : '0') . "', '2', 0, $token_insert)");
        $id_usuario = (int) insertado();

        if (!$ok_user || $id_usuario <= 0 || !assistec_corporate_usuario_existe($id_usuario, $email)) {
            // Reintento: localizar por email por si hubo carrera/duplicado
            $dcli = assistec_corporate_find_usuario_por_email($email, false);
            if (!$dcli) {
                __log_error('Fallo INSERT usuario Red para ' . $email, 0, 'integracion-red-corporativa');
                return array('error' => 'No se pudo crear el usuario Red en plataforma (revisar constraints/duplicados de email o wp_token)');
            }

            $id_usuario = (int) $dcli['us_idusuario'];
            if ($id_red <= 0) {
                $id_red = (int) $dcli['us_idtaller'];
            }
            if ($id_red <= 0) {
                $ok_taller = query("INSERT INTO talleres (ta_idtipo, ta_iddirfac, ta_idparent, ta_nombre, ta_contacto, ta_telefono1, ta_email, ta_direccion, ta_cp, ta_localidad, ta_provincia, ta_contrato, ta_abono, ta_vencimiento, ta_testing) VALUES ('2', '0', '0', '$nombre_sql', '$nombre_sql', '', '$email_sql', '', '', '', '', '0', '', '', 0)");
                $id_red = (int) insertado();
                if (!$ok_taller || $id_red <= 0) {
                    return array('error' => 'Usuario Red localizado pero no se pudo crear el taller');
                }
            } else {
                query("UPDATE talleres SET ta_idtipo='2', ta_idparent='0', ta_nombre='$nombre_sql', ta_email='$email_sql' WHERE ta_idtaller='$id_red'");
            }

            query("UPDATE usuarios SET us_idtaller='$id_red', us_rango='2', us_correo='$email_sql', us_nick='$email_sql' WHERE us_idusuario='$id_usuario'");
            if ($activar) {
                $token_usuario = assistec_corporate_mint_token();
                query("UPDATE usuarios SET us_estado='1', wp_token='$token_usuario' WHERE us_idusuario='$id_usuario'");
                $mensaje = 'Red corporativa reactivada tras conflicto de alta: ' . $id_red;
            } else {
                query("UPDATE usuarios SET us_estado='0', wp_token=NULL WHERE us_idusuario='$id_usuario'");
                $mensaje = 'Red corporativa inactiva tras conflicto de alta: ' . $id_red;
            }

            return array(
                'id_red'  => $id_red,
                'token'   => $token_usuario,
                'mensaje' => $mensaje,
            );
        }

        if ($id_red <= 0) {
            $ok_taller = query("INSERT INTO talleres (ta_idtipo, ta_iddirfac, ta_idparent, ta_nombre, ta_contacto, ta_telefono1, ta_email, ta_direccion, ta_cp, ta_localidad, ta_provincia, ta_contrato, ta_abono, ta_vencimiento, ta_testing) VALUES ('2', '0', '0', '$nombre_sql', '$nombre_sql', '', '$email_sql', '', '', '', '', '0', '', '', 0)");
            $id_red = (int) insertado();
            if (!$ok_taller || $id_red <= 0) {
                // Usuario creado pero sin taller: archivar email del usuario para no bloquear reintentos
                $liberado = 'baja_' . $id_usuario . '_' . $email;
                $liberado_sql = addslashes($liberado);
                query("UPDATE usuarios SET us_estado='0', wp_token=NULL, us_correo='$liberado_sql', us_nick='$liberado_sql' WHERE us_idusuario='$id_usuario'");
                return array('error' => 'Usuario Red creado pero falló el taller; email liberado para reintento');
            }
            $taller_nuevo = true;
        } else {
            query("UPDATE talleres SET ta_idtipo='2', ta_idparent='0', ta_nombre='$nombre_sql', ta_email='$email_sql' WHERE ta_idtaller='$id_red'");
        }

        query("UPDATE usuarios SET us_idtaller='$id_red', us_rango='2' WHERE us_idusuario='$id_usuario'");

        if ($activar) {
            if ($token_usuario === '') {
                $token_usuario = assistec_corporate_mint_token();
                query("UPDATE usuarios SET wp_token='$token_usuario', us_estado='1' WHERE us_idusuario='$id_usuario'");
            }
            if (!assistec_corporate_usuario_existe($id_usuario, $email)) {
                if ($taller_nuevo) {
                    assistec_corporate_archivar_taller($id_red, $email);
                }
                return array('error' => 'Usuario Red no verificable tras activar');
            }
            $mensaje = 'Red corporativa creada: ' . $id_red;
        } else {
            $mensaje = 'Red corporativa creada inactiva: ' . $id_red;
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
    $nombre_red_alta = $parent_nombre !== '' ? $parent_nombre : $parent_email;
    $resultado_red = assistec_corporate_ensure_red($parent_email, $nombre_red_alta, true);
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
} elseif ($parent_nombre !== '') {
    $parent_nombre_sql = addslashes($parent_nombre);
    query("UPDATE talleres SET ta_nombre='$parent_nombre_sql' WHERE ta_idtaller='$id_red' AND ta_idtipo='2'");
}

if ($estado === 'active') {
    if ($email === '') {
        http_response_code(400);
        echo json_encode(array('error' => 'Datos inválidos: email del taller hijo requerido para status active'));
        exit;
    }

    $email_sql = addslashes($email);
    $nombre_sql = addslashes($nombre);
    $contacto_sql = addslashes($contacto);
    $contacto_insert_sql = addslashes($contacto !== '' ? $contacto : $nombre);
    $telefono_sql = addslashes($telefono);
    $telefono2_sql = addslashes($telefono2);
    $direccion_sql = addslashes($direccion);
    $cp_sql = addslashes($cp);
    $localidad_sql = addslashes($localidad);
    $provincia_sql = addslashes($provincia);

    $dcli = assistec_corporate_find_usuario_por_email($email, false);
    $fecha = date('Y-m-d H:i:s');

    if ($dcli) {
        $id_usuario = (int) $dcli['us_idusuario'];
        $id_taller_hijo = (int) $dcli['us_idtaller'];

        if ($id_taller_hijo > 0) {
            $set_extra = "ta_nombre='$nombre_sql'";
            if ($contacto !== '') {
                $set_extra .= ", ta_contacto='$contacto_sql'";
            }
            if ($telefono !== '') {
                $set_extra .= ", ta_telefono1='$telefono_sql'";
            }
            if ($telefono2 !== '') {
                $set_extra .= ", ta_telefono2='$telefono2_sql'";
            }
            if ($direccion !== '') {
                $set_extra .= ", ta_direccion='$direccion_sql'";
            }
            if ($cp !== '') {
                $set_extra .= ", ta_cp='$cp_sql'";
            }
            if ($localidad !== '') {
                $set_extra .= ", ta_localidad='$localidad_sql'";
            }
            if ($provincia !== '') {
                $set_extra .= ", ta_provincia='$provincia_sql'";
            }
            query("UPDATE talleres SET ta_idparent='$id_red', ta_idtipo='1', ta_email='$email_sql', $set_extra WHERE ta_idtaller='$id_taller_hijo'");
        } else {
            $ok_taller = query("INSERT INTO talleres (ta_idtipo, ta_iddirfac, ta_idparent, ta_nombre, ta_contacto, ta_telefono1, ta_telefono2, ta_email, ta_direccion, ta_cp, ta_localidad, ta_provincia, ta_contrato, ta_abono, ta_vencimiento, ta_testing) VALUES ('1', '0', '$id_red', '$nombre_sql', '$contacto_insert_sql', '$telefono_sql', '$telefono2_sql', '$email_sql', '$direccion_sql', '$cp_sql', '$localidad_sql', '$provincia_sql', '0', '', '', 0)");
            $id_taller_hijo = (int) insertado();
            if (!$ok_taller || $id_taller_hijo <= 0) {
                http_response_code(400);
                echo json_encode(array('error' => 'No se pudo crear el taller hijo', 'success' => false, 'token' => ''));
                exit;
            }
            query("UPDATE usuarios SET us_idtaller='$id_taller_hijo' WHERE us_idusuario='$id_usuario'");
        }

        query("UPDATE usuarios SET us_correo='$email_sql', us_nick='$email_sql', us_rango='3' WHERE us_idusuario='$id_usuario'");

        if ($dcli['us_estado'] == '1' && !empty($dcli['wp_token'])) {
            $token_usuario = $dcli['wp_token'];
            $mensaje = 'Usuario corporativo ya activo bajo la red ' . $id_red;
        } else {
            $token_usuario = assistec_corporate_mint_token();
            query("UPDATE usuarios SET us_estado='1', wp_token='$token_usuario' WHERE us_idusuario='$id_usuario'");
            $mensaje = 'Usuario corporativo reactivado bajo la red ' . $id_red;
        }
    } else {
        // Usuario primero, luego taller (como el Club)
        // wp_token UNIQUE: generar token antes del INSERT (nunca 0/'').
        $token_usuario = assistec_corporate_mint_token();
        $token_sql = addslashes($token_usuario);
        $ok_user = query("INSERT INTO usuarios (us_nick, us_correo, us_pass, us_fecha_alta, us_estado, us_rango, us_idtaller, wp_token) VALUES ('$email_sql', '$email_sql', '', '$fecha', '1', '3', 0, '$token_sql')");
        $id_usuario = (int) insertado();

        if (!$ok_user || $id_usuario <= 0 || !assistec_corporate_usuario_existe($id_usuario, $email)) {
            http_response_code(400);
            echo json_encode(array(
                'error'   => 'No se pudo crear el usuario taller en plataforma',
                'success' => false,
                'token'   => '',
            ));
            exit;
        }

        $ok_taller = query("INSERT INTO talleres (ta_idtipo, ta_iddirfac, ta_idparent, ta_nombre, ta_contacto, ta_telefono1, ta_telefono2, ta_email, ta_direccion, ta_cp, ta_localidad, ta_provincia, ta_contrato, ta_abono, ta_vencimiento, ta_testing) VALUES ('1', '0', '$id_red', '$nombre_sql', '$contacto_insert_sql', '$telefono_sql', '$telefono2_sql', '$email_sql', '$direccion_sql', '$cp_sql', '$localidad_sql', '$provincia_sql', '0', '', '', 0)");
        $id_taller = (int) insertado();
        if (!$ok_taller || $id_taller <= 0) {
            $liberado = addslashes('baja_' . $id_usuario . '_' . $email);
            query("UPDATE usuarios SET us_estado='0', wp_token=NULL, us_correo='$liberado', us_nick='$liberado' WHERE us_idusuario='$id_usuario'");
            http_response_code(400);
            echo json_encode(array(
                'error'   => 'Usuario taller creado pero falló el taller; email liberado para reintento',
                'success' => false,
                'token'   => '',
            ));
            exit;
        }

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
        $dcli = assistec_corporate_find_usuario_por_email($email, true);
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
