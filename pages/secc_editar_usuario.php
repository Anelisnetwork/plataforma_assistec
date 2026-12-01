<?php
if(isset($_SESSION['datos_'._ID_PAG_]['edita_usuario']['hayerrores'])){
	if($_SESSION['datos_'._ID_PAG_]['edita_usuario']['hayerrores']==1){
		$mensaje='No se ha podido guardar';
		if(isset($_SESSION['datos_'._ID_PAG_]['edita_usuario']['mensaje'])){
			$mensaje=$_SESSION['datos_'._ID_PAG_]['edita_usuario']['mensaje'];
		}?>
    <script>
	alertify.error("<?=$mensaje?>");
	</script>
	<?php }
	else{
		$mensaje='Guardado correctamente';?>
    <script>
	alertify.success("<?=$mensaje?>");
	</script>
	<?php }
}

if($d_user==''||$d_user==NULL||$d_user['us_rango']==1){?>
<div class="w-100 text-center py-4"><span class="oswald fs_16 texto_r">NO HAY DATOS</span></div>
<?php }
else{?>
<div class="card shadow-custom rounded-custom w-100">
    <div class="card-body p-4">
    <form action="<?=_RAIZ_?>procesando.php" method="post" name="edita_usuario" id="edita_usuario" class="d-flex flex-column gap-2">
        <input type="hidden" id="idproceso" name="idproceso" value="edita_usuario" />
        <input type="hidden" id="url_dest" name="url_dest" value="<?=_RAIZ_?>usuarios/editar_usuario/<?=$d_user['us_idusuario']?>" />
        <input type="hidden" id="idusuario" name="idusuario" value="<?=$d_user['us_idusuario']?>" />
        <div class="row align-items-center g-2">
            <label for="nick_<?=$d_user['us_idusuario']?>" class="col-12 col-sm-4 mb-0">Nick / Alias:</label>
            <div class="col-12 col-sm-8 d-flex justify-content-end">
                <input type="text" class="form-control form-control-sm" id="nick_<?=$d_user['us_idusuario']?>" name="nick_<?=$d_user['us_idusuario']?>" value="<?=$d_user['us_nick']?>" disabled="disabled" style="min-width:0">
                <input type="submit" id="guardadatos_<?=$d_user['us_idusuario']?>" name="guardadatos_<?=$d_user['us_idusuario']?>" value="Guardar" class="btn btn-sm btn-secondary ms-2 flex-shrink-0" style="display:none" />
            </div>
        </div>
        <div class="row align-items-center g-2">
            <label for="correo_<?=$d_user['us_idusuario']?>" class="col-12 col-sm-4 mb-0">Correo acceso:</label>
            <div class="col-12 col-sm-8">
                <input type="text" class="form-control form-control-sm" id="correo_<?=$d_user['us_idusuario']?>" name="correo_<?=$d_user['us_idusuario']?>" value="<?=$d_user['us_correo']?>" disabled="disabled">
            </div>
        </div>
        <div class="row align-items-center g-2">
            <label for="alta_<?=$d_user['us_idusuario']?>" class="col-12 col-sm-4 mb-0">Fecha alta:</label>
            <div class="col-12 col-sm-8">
                <input type="text" class="form-control form-control-sm" id="alta_<?=$d_user['us_idusuario']?>" name="alta_<?=$d_user['us_idusuario']?>" value="<?=fecha_esp($d_user['us_fecha_alta'])?>" disabled="disabled">
            </div>
        </div>
        <div class="row align-items-center g-2">
            <label for="estado_<?=$d_user['us_idusuario']?>" class="col-12 col-sm-4 mb-0">Estado:</label>
            <div class="col-12 col-sm-8 d-flex align-items-center gap-2">
                <select id="estado_<?=$d_user['us_idusuario']?>" name="estado_<?=$d_user['us_idusuario']?>" class="orig form-select form-select-sm" style="min-width:0" onchange="comprueba_cambios('edita_usuario')">
                    <?php foreach($l_estados as $estado){?>
                    <option value="<?=$estado->eu_idestado?>"<?=$estado->eu_idestado==$d_user['us_estado']?' selected="selected"':''?>><?=$estado->eu_nombre?></option>
                    <?php }?>
                </select>
                <?php if($d_user['us_estado']==3 && $d_user['us_fecha_baja']!='0000-00-00 00:00:00'){?>
                <span>Fecha de baja: <?=fecha_esp($d_user['us_fecha_baja'])?></span>
                <?php }?>
                <input type="hidden" id="estado_<?=$d_user['us_idusuario']?>_def" name="estado_<?=$d_user['us_idusuario']?>_def" value="<?=$d_user['us_estado']?>">
            </div>
        </div>
    </form>
    </div>
</div>
<?php }
unset($_SESSION['datos_'._ID_PAG_]['edita_usuario']);
?>
