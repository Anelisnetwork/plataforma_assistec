<?php include('includes/cod_usuarios.php')?>
<div class="d-flex flex-column align-items-center justify-content-start w-100 p-2 p-sm-5">
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-start w-100">
        <a href="<?=_RAIZ_.$m.'/listado_usuarios/'?>" title="Listado de usuarios" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$seccion=='listado_usuarios'?' active':''?>">Listado</a>
        <a href="<?=_RAIZ_.$m.'/nuevo_usuario/'?>" title="Nuevo usuario" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$seccion=='nuevo_usuario'?' active':''?>">Nuevo usuario</a>
        <span title="Editar usuario" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$seccion=='editar_usuario'?' active':''?>"<?=$seccion=='editar_usuario'?'':' style="display:none"'?>>Editar usuario</span>
    </div>
    <div class="col col-12 d-flex flex-column align-items-start mt-3">
        <?php include('pages/secc_'.$seccion.'.php')?>
    </div>
</div>
