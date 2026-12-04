<?php

$_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores']=0;

$url_dest=clean_post('url_dest');
$idtaller=absint(clean_post('idtaller'));

if ( $idtaller <= 0 ) {
	$_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores']=1;
	$_SESSION['datos_'._ID_PAG_]['edita_taller']['mensaje']='Taller no válido';
	fuera_de_aqui( _RAIZ_ . 'talleres/listado_talleres/' );
}

$taller=list_object('select * from talleres where ta_idtaller='.$idtaller);
if ( count($taller) === 0 ) {
	$_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores']=1;
	$_SESSION['datos_'._ID_PAG_]['edita_taller']['mensaje']='Taller no encontrado';
	fuera_de_aqui( _RAIZ_ . 'talleres/listado_talleres/' );
}

// Solo campos exclusivos de plataforma (no identidad WP).
$objventas=$_SESSION['datos_'._ID_PAG_]['edita_taller']['objventas_'.$idtaller]=clean_post('objventas_'.$idtaller);
$objmargenrec=$_SESSION['datos_'._ID_PAG_]['edita_taller']['objmargenrec_'.$idtaller]=clean_post('objmargenrec_'.$idtaller);
$objeficacia=$_SESSION['datos_'._ID_PAG_]['edita_taller']['objeficacia_'.$idtaller]=clean_post('objeficacia_'.$idtaller);
$objproductividad=$_SESSION['datos_'._ID_PAG_]['edita_taller']['objproductividad_'.$idtaller]=clean_post('objproductividad_'.$idtaller);
$objrendimiento=$_SESSION['datos_'._ID_PAG_]['edita_taller']['objrendimiento_'.$idtaller]=clean_post('objrendimiento_'.$idtaller);
$avisodatos=$_SESSION['datos_'._ID_PAG_]['edita_taller']['avisodatos_'.$idtaller]=clean_post('avisodatos_'.$idtaller);
$nofacturar=$_SESSION['datos_'._ID_PAG_]['edita_taller']['nofacturar_'.$idtaller]=clean_post('nofacturar_'.$idtaller);

$objventas=$objventas===''?0:(float)$objventas;
$objmargenrec=$objmargenrec===''?0:(float)$objmargenrec;
$objeficacia=$objeficacia===''?0:(float)$objeficacia;
$objproductividad=$objproductividad===''?0:(float)$objproductividad;
$objrendimiento=$objrendimiento===''?0:(float)$objrendimiento;
$avisodatos=(int)$avisodatos===1?1:0;
$nofacturar=(int)$nofacturar===1?1:0;

$dirfac=(int)$taller[0]->ta_iddirfac;
$hay_fac=$dirfac>0 && num_rows('select uf_iddir from usuarios_facturacion where uf_iddir='.$dirfac)>0;

if ( $hay_fac ) {
	$tipoiva=$_SESSION['datos_'._ID_PAG_]['edita_taller']['tipoiva_'.$idtaller]=clean_post('tipoiva_'.$idtaller);
	$retiene=$_SESSION['datos_'._ID_PAG_]['edita_taller']['retiene_'.$idtaller]=isset($_POST['retiene_'.$idtaller])?clean_post('retiene_'.$idtaller):0;
	$razsoc=$_SESSION['datos_'._ID_PAG_]['edita_taller']['razsoc_'.$idtaller]=clean_post('razsoc_'.$idtaller);
	$cif=$_SESSION['datos_'._ID_PAG_]['edita_taller']['cif_'.$idtaller]=clean_post('cif_'.$idtaller);
	$nomcomf=$_SESSION['datos_'._ID_PAG_]['edita_taller']['nomcomf_'.$idtaller]=clean_post('nomcomf_'.$idtaller);
	$contactof=$_SESSION['datos_'._ID_PAG_]['edita_taller']['contactof_'.$idtaller]=clean_post('contactof_'.$idtaller);
	$telefonof=$_SESSION['datos_'._ID_PAG_]['edita_taller']['telefonof_'.$idtaller]=clean_post('telefonof_'.$idtaller);
	$movilf=$_SESSION['datos_'._ID_PAG_]['edita_taller']['telefono2f_'.$idtaller]=clean_post('telefono2f_'.$idtaller);
	$correof=$_SESSION['datos_'._ID_PAG_]['edita_taller']['correof_'.$idtaller]=clean_post('correof_'.$idtaller);
	$dirrf=$_SESSION['datos_'._ID_PAG_]['edita_taller']['dirrf_'.$idtaller]=clean_post('dirrf_'.$idtaller);
	$cpf=$_SESSION['datos_'._ID_PAG_]['edita_taller']['cpf_'.$idtaller]=clean_post('cpf_'.$idtaller);
	$locf=$_SESSION['datos_'._ID_PAG_]['edita_taller']['locf_'.$idtaller]=clean_post('locf_'.$idtaller);
	$provf=$_SESSION['datos_'._ID_PAG_]['edita_taller']['provf_'.$idtaller]=clean_post('provf_'.$idtaller);
	$observ=$_SESSION['datos_'._ID_PAG_]['edita_taller']['observ_'.$idtaller]=clean_post('observ_'.$idtaller);

	if($razsoc==''||$cif==''||$telefonof==''||$correof==''||!VerificarDireccionCorreo($correof)||$dirrf==''||$cpf==''||$locf==''||$provf==''){
		$_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores']=1;
		$_SESSION['datos_'._ID_PAG_]['edita_taller']['mensaje']='Faltan datos de facturación imprescindibles';
	}
}

if($_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores']==0){
	if(!query('update talleres set ta_objventas='.$objventas.', ta_objmargenrec='.$objmargenrec.', ta_objeficacia='.$objeficacia.', ta_objproductividad='.$objproductividad.', ta_objrendimiento='.$objrendimiento.', ta_nofacturar='.$nofacturar.', ta_avisodatos='.$avisodatos.' where ta_idtaller='.$idtaller.'')){
		$_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores']=1;
	}
	elseif ( $hay_fac ) {
		if(!query('update usuarios_facturacion set uf_denomsoc="'.u8_($razsoc).'", uf_cifnif="'.$cif.'", uf_nomcom="'.u8_($nomcomf).'", uf_contacto="'.u8_($contactof).'", uf_telefono1="'.$telefonof.'", uf_telefono2="'.$movilf.'", uf_email="'.$correof.'", uf_direccion="'.u8_($dirrf).'", uf_cp="'.$cpf.'", uf_localidad="'.u8_($locf).'", uf_provincia="'.u8_($provf).'", uf_observaciones="'.u8_($observ).'", uf_tipoiva="'.$tipoiva.'", uf_retiene="'.$retiene.'" where uf_iddir='.$dirfac.'')){
			$_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores']=1;
		}
	}
}

fuera_de_aqui($url_dest);

?>
