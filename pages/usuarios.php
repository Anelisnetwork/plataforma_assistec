<?php include('includes/cod_usuarios.php')?>
<?php
$filtro_activo = isset($_SESSION['usu_est']) ? (string) $_SESSION['usu_est'] : '99';
if ( $filtro_activo === '' ) {
	$filtro_activo = '99';
}
?>
<div class="d-flex flex-column align-items-center justify-content-start w-100 p-2 p-sm-5">
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-start w-100 flex-wrap">
        <a href="<?=_RAIZ_.$m.'/listado_usuarios/?usu_est=99'?>" title="Todos los usuarios" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$seccion=='listado_usuarios'&&$filtro_activo==='99'?' active':''?>">Todos</a>
        <a href="<?=_RAIZ_.$m.'/estado/activos/'?>" title="Usuarios activos" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$filtro_activo==='1'?' active':''?>">Activos</a>
        <a href="<?=_RAIZ_.$m.'/estado/inactivos/'?>" title="Usuarios inactivos" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$filtro_activo==='3'?' active':''?>">Inactivos</a>
        <a href="<?=_RAIZ_.$m.'/estado/pendientes_de_datos/'?>" title="Usuarios pendientes de datos" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$filtro_activo==='2'?' active':''?>">Pte. datos</a>
    </div>
    <div class="col col-12 d-flex flex-column align-items-start mt-3">
        <?php include('pages/secc_'.$seccion.'.php')?>
    </div>
</div>
