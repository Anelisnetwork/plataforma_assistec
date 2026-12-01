<?php include('includes/cod_talleres.php')?>
<div class="d-flex flex-column align-items-center justify-content-start w-100 p-2 p-sm-5">
    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-start w-100">
        <a href="<?=_RAIZ_.$m.'/listado_talleres/'?>" title="Listado de talleres" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$seccion=='listado_talleres'?' active':''?>">Listado</a>
        <a href="<?=_RAIZ_.$m.'/nuevo_taller/'?>" title="Nuevo taller" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$seccion=='nuevo_taller'?' active':''?>">Nuevo taller</a>
        <span title="Editar taller" class="fs_16 px-3 py-1 m-1 col-12 col-sm-auto btn btn-outline-secondary<?=$seccion=='editar_taller'?' active':''?>"<?=$seccion=='editar_taller'?'':' style="display:none"'?>>Editar taller</span>
    </div>
    <div class="col col-12 d-flex flex-column align-items-start mt-3">
        <?php include('pages/secc_'.$seccion.'.php')?>
    </div>
</div>
