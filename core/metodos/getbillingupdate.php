<?php
/**
 * Recibe la facturación WooCommerce de un socio Club y la guarda en usuarios_facturacion.
 * También copia CP, provincia, localidad y dirección a talleres, para el filtro de Listados.
 * WordPress es la fuente de verdad. Redes y talleres corporativos no se actualizan.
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

if (empty($datos) || empty($datos['email'])) {
	http_response_code(400);
	echo json_encode(array('error' => 'Datos inválidos: se requiere email'));
	exit;
}

function assistec_billing_texto($valor) {
	return strip_tags(trim((string) $valor));
}

function assistec_billing_provincia_es($codigo) {
	$mapa = array(
		'C'  => 'A Coruña',
		'VI' => 'Álava',
		'AB' => 'Albacete',
		'A'  => 'Alicante',
		'AL' => 'Almería',
		'O'  => 'Asturias',
		'AV' => 'Ávila',
		'BA' => 'Badajoz',
		'PM' => 'Baleares',
		'B'  => 'Barcelona',
		'BU' => 'Burgos',
		'CC' => 'Cáceres',
		'CA' => 'Cádiz',
		'S'  => 'Cantabria',
		'CS' => 'Castellón',
		'CE' => 'Ceuta',
		'CR' => 'Ciudad Real',
		'CO' => 'Córdoba',
		'CU' => 'Cuenca',
		'GI' => 'Girona',
		'GR' => 'Granada',
		'GU' => 'Guadalajara',
		'SS' => 'Guipúzcoa',
		'H'  => 'Huelva',
		'HU' => 'Huesca',
		'J'  => 'Jaén',
		'LO' => 'La Rioja',
		'GC' => 'Las Palmas',
		'LE' => 'León',
		'L'  => 'Lleida',
		'LU' => 'Lugo',
		'M'  => 'Madrid',
		'MA' => 'Málaga',
		'ML' => 'Melilla',
		'MU' => 'Murcia',
		'NA' => 'Navarra',
		'OR' => 'Ourense',
		'P'  => 'Palencia',
		'PO' => 'Pontevedra',
		'SA' => 'Salamanca',
		'TF' => 'Santa Cruz de Tenerife',
		'SG' => 'Segovia',
		'SE' => 'Sevilla',
		'SO' => 'Soria',
		'T'  => 'Tarragona',
		'TE' => 'Teruel',
		'TO' => 'Toledo',
		'V'  => 'Valencia',
		'VA' => 'Valladolid',
		'BI' => 'Vizcaya',
		'ZA' => 'Zamora',
		'Z'  => 'Zaragoza',
	);
	$codigo = strtoupper(trim((string) $codigo));
	return isset($mapa[$codigo]) ? $mapa[$codigo] : $codigo;
}

$email = filter_var(trim($datos['email']), FILTER_SANITIZE_EMAIL);
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
	http_response_code(400);
	echo json_encode(array('error' => 'Email inválido'));
	exit;
}

$email_sql = addslashes($email);
$usuario = fetch_assoc("SELECT us_idusuario, us_idtaller FROM usuarios WHERE (us_correo='$email_sql' OR us_nick='$email_sql') LIMIT 1");
if (!$usuario) {
	http_response_code(404);
	echo json_encode(array('error' => 'No hay ficha Club en la plataforma para este email'));
	__log_error('Facturación Club: usuario no encontrado ' . $email, 0, 'integracion-facturacion-club');
	exit;
}

$id_taller = (int) $usuario['us_idtaller'];
$taller = fetch_assoc('SELECT ta_idtaller, ta_idtipo, ta_idparent, ta_iddirfac FROM talleres WHERE ta_idtaller=' . $id_taller . ' LIMIT 1');
if (!$taller || (int) $taller['ta_idtipo'] !== 1 || (int) $taller['ta_idparent'] !== 0) {
	http_response_code(409);
	echo json_encode(array('error' => 'La ficha no es de un socio Club; no se actualiza la facturación'));
	__log_error('Facturación Club: ficha no Club para ' . $email . ' taller ' . $id_taller, 0, 'integracion-facturacion-club');
	exit;
}

$empresa   = assistec_billing_texto(isset($datos['billing_company']) ? $datos['billing_company'] : '');
$nif       = assistec_billing_texto(isset($datos['billing_nif']) ? $datos['billing_nif'] : '');
$nombre    = assistec_billing_texto(isset($datos['billing_first_name']) ? $datos['billing_first_name'] : '');
$apellidos = assistec_billing_texto(isset($datos['billing_last_name']) ? $datos['billing_last_name'] : '');
$telefono  = assistec_billing_texto(isset($datos['billing_phone']) ? $datos['billing_phone'] : '');
$email_fac = filter_var(trim(isset($datos['billing_email']) ? $datos['billing_email'] : ''), FILTER_SANITIZE_EMAIL);
$dir1      = assistec_billing_texto(isset($datos['billing_address_1']) ? $datos['billing_address_1'] : '');
$dir2      = assistec_billing_texto(isset($datos['billing_address_2']) ? $datos['billing_address_2'] : '');
$cp        = assistec_billing_texto(isset($datos['billing_postcode']) ? $datos['billing_postcode'] : '');
$localidad = assistec_billing_texto(isset($datos['billing_city']) ? $datos['billing_city'] : '');
$provincia = assistec_billing_texto(isset($datos['billing_state']) ? $datos['billing_state'] : '');
$pais      = strtoupper(assistec_billing_texto(isset($datos['billing_country']) ? $datos['billing_country'] : 'ES'));

if ($email_fac === '' || !filter_var($email_fac, FILTER_VALIDATE_EMAIL)) {
	$email_fac = $email;
}

$contacto  = trim($nombre . ' ' . $apellidos);
$direccion = trim($dir1 . ($dir2 !== '' ? ' ' . $dir2 : ''));
$denomsoc  = $empresa !== '' ? $empresa : $contacto;
$nomcom    = $empresa !== '' ? $empresa : $contacto;

if ($pais === '' || $pais === 'ES') {
	$provincia = assistec_billing_provincia_es($provincia);
}

$denomsoc_sql  = addslashes($denomsoc);
$nif_sql       = addslashes($nif);
$nomcom_sql    = addslashes($nomcom);
$contacto_sql  = addslashes($contacto);
$telefono_sql  = addslashes($telefono);
$email_fac_sql = addslashes($email_fac);
$direccion_sql = addslashes($direccion);
$cp_sql        = addslashes($cp);
$localidad_sql = addslashes($localidad);
$provincia_sql = addslashes($provincia);

$id_dir = (int) $taller['ta_iddirfac'];
$fac = $id_dir > 0 ? fetch_assoc('SELECT uf_iddir FROM usuarios_facturacion WHERE uf_iddir=' . $id_dir . ' LIMIT 1') : null;

if (!$fac) {
	$ok = query("INSERT INTO usuarios_facturacion (uf_idtaller, uf_denomsoc, uf_cifnif, uf_nomcom, uf_contacto, uf_telefono1, uf_telefono2, uf_email, uf_direccion, uf_cp, uf_localidad, uf_provincia, uf_observaciones, uf_tipoiva, uf_retiene) VALUES ('$id_taller', '$denomsoc_sql', '$nif_sql', '$nomcom_sql', '$contacto_sql', '$telefono_sql', '', '$email_fac_sql', '$direccion_sql', '$cp_sql', '$localidad_sql', '$provincia_sql', '', '1', '0')");
	$id_dir = (int) insertado();
	if (!$ok || $id_dir <= 0) {
		http_response_code(500);
		echo json_encode(array('error' => 'No se pudo crear la facturación del socio Club'));
		__log_error('Facturación Club: fallo INSERT para ' . $email, 0, 'integracion-facturacion-club');
		exit;
	}
	query("UPDATE talleres SET ta_iddirfac='$id_dir' WHERE ta_idtaller='$id_taller'");
	$mensaje = 'Facturación Club creada';
} else {
	$ok = query("UPDATE usuarios_facturacion SET uf_denomsoc='$denomsoc_sql', uf_cifnif='$nif_sql', uf_nomcom='$nomcom_sql', uf_contacto='$contacto_sql', uf_telefono1='$telefono_sql', uf_email='$email_fac_sql', uf_direccion='$direccion_sql', uf_cp='$cp_sql', uf_localidad='$localidad_sql', uf_provincia='$provincia_sql' WHERE uf_iddir='$id_dir'");
	if (!$ok) {
		http_response_code(500);
		echo json_encode(array('error' => 'No se pudo actualizar la facturación del socio Club'));
		__log_error('Facturación Club: fallo UPDATE para ' . $email, 0, 'integracion-facturacion-club');
		exit;
	}
	$mensaje = 'Facturación Club actualizada';
}

$set_ubicacion = array();
if ($direccion !== '') {
	$set_ubicacion[] = "ta_direccion='$direccion_sql'";
}
if ($cp !== '') {
	$set_ubicacion[] = "ta_cp='$cp_sql'";
}
if ($localidad !== '') {
	$set_ubicacion[] = "ta_localidad='$localidad_sql'";
}
if ($provincia !== '') {
	$set_ubicacion[] = "ta_provincia='$provincia_sql'";
}
if (count($set_ubicacion) > 0) {
	$ok_taller = query("UPDATE talleres SET " . implode(', ', $set_ubicacion) . " WHERE ta_idtaller='$id_taller' AND ta_idtipo='1' AND ta_idparent='0'");
	if (!$ok_taller) {
		http_response_code(500);
		echo json_encode(array('error' => 'Facturación guardada, pero no se pudo actualizar la ubicación del taller Club'));
		__log_error('Facturación Club: fallo UPDATE talleres para ' . $email . ' taller ' . $id_taller, 0, 'integracion-facturacion-club');
		exit;
	}
}

__log_error($mensaje . ': ' . $email . ' taller ' . $id_taller . ' dir ' . $id_dir, 0, 'integracion-facturacion-club');

http_response_code(200);
echo json_encode(array(
	'success'   => true,
	'mensaje'   => $mensaje,
	'idtaller'  => $id_taller,
	'iddirfac'  => $id_dir,
));
exit;
