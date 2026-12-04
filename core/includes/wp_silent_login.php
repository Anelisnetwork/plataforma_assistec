<?php
$hayErrores = true;
$url_dest='https://assistec.es/login/';

$token=clean_get('token');

if(!empty($token) && verify_token($token)){
    $token_sql=addslashes($token);
    $dato_cli=list_object("select us_idusuario, us_pass, us_estado, us_rango from usuarios where wp_token='$token_sql'");

    // Si solo hay un cliente y está activo, cargamos sus datos
    if(count($dato_cli) === 1 && $dato_cli[0]->us_estado === '1'){
        datos_usuario($dato_cli[0]->us_idusuario);
        $es_super_admin = ( (int) $dato_cli[0]->us_rango === 1 ) || ( (string) $dato_cli[0]->us_idusuario === '5' );
        $tiene_taller = isset($_SESSION['datos_'._ID_PAG_]['datos_user']['idtaller'])
            && $_SESSION['datos_'._ID_PAG_]['datos_user']['idtaller'] > 0
            && $_SESSION['datos_'._ID_PAG_]['datos_user']['idtaller'] !== '';
        // Super-Admin (rango 1) puede entrar sin taller; el resto necesita taller.
        if($es_super_admin || $tiene_taller){
            $_SESSION['datos_'._ID_PAG_]['idusuario'] = $dato_cli[0]->us_idusuario;
            $url_dest = _RAIZ_ . 'inicio/';
            $hayErrores = false;
        }
    }
}

fuera_de_aqui($url_dest);
