<?php
$n_talleres = count(dame_talleres_tipo());
$n_redes = count(dame_talleres_tipo(2));
$n_activos = count(dame_usuarios_activos());
$n_inactivos = count(dame_usuarios_activos(3));
$n_pendientes = count(dame_usuarios_activos(2));
$tiene_facturacion = num_rows("SELECT mo_idmodulo FROM modulos WHERE mo_url='facturacion'") > 0;

$bloques = array(
    array('Talleres<br>registrados', $n_talleres, _RAIZ_.'talleres/', false),
    array('Red de<br>talleres', $n_redes, _RAIZ_.'talleres/tipo/red_de_talleres/', false),
    array('Usuarios<br>activos', $n_activos, _RAIZ_.'usuarios/estado/activos/', false),
    array('Usuarios<br>inactivos', $n_inactivos, _RAIZ_.'usuarios/estado/inactivos/', false),
    array('Usuarios<br>pte. datos', $n_pendientes, _RAIZ_.'usuarios/estado/pendientes_de_datos/', false),
);

if ( $tiene_facturacion ) {
	$n_vencidos = num_rows("select ta_idtaller from talleres where ta_idparent=0 and ta_vencimiento>'1970-01-01' and ta_vencimiento<'".date('Y-m-d H:i:s')."'");
	$n_cobro = num_rows('select idfactura from facturas where estado=0 or estado=2');
	$bloques[] = array('Pagos<br>vencidos', $n_vencidos, _RAIZ_.'facturacion/', true);
	$bloques[] = array('Pendiente<br>cobro', $n_cobro, _RAIZ_.'facturacion/facturas/', true);
}
?>
<div class="col col-12 d-flex flex-column align-items-start justify-content-between">
    <div class="col col-12 d-flex flex-row flex-wrap align-items-start justify-content-center">
        <?php foreach($bloques as $bloque){
            $fs = $bloque[1] < 10000 ? 50 : ($bloque[1] < 100000 ? 36 : ($bloque[1] < 1000000 ? 30 : 28));
        ?>
        <div class="col col-12 col-sm-6 col-lg-4 d-flex flex-column align-items-center justify-content-center my-4">
            <a href="<?=$bloque[2]?>" class="d-flex flex-column align-items-center justify-content-center p-3 rounded-3 <?=$bloque[3]?'bg-secondary':'bg-dark-subtle'?>"<?=$bloque[3]?' style="background-color:#EF7F1F"':''?>>
                <span class="fs_16 ubuntu d-flex flex-column align-items-center justify-content-center text-white text-center"><?=$bloque[0]?></span>
                <div class="bg-white rounded-3 p-2 mt-3 d-flex flex-column align-items-center justify-content-center" style="width: 150px">
                    <span class="timer texto_r" style="font-size:<?=$fs?>px" data-from="0" data-to="<?=$bloque[1]?>" data-speed="1000"></span>
                </div>
            </a>
        </div>
        <?php }?>
    </div>
</div>
<script src="<?=_RAIZ_?>js/jquery.countTo.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && jQuery.fn.countTo) {
        jQuery('.timer').countTo();
    }
});
</script>
