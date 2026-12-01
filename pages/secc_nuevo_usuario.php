<?php
if(isset($_SESSION['datos_'._ID_PAG_]['nuevo_usuario']['hayerrores'])){
	if($_SESSION['datos_'._ID_PAG_]['nuevo_usuario']['hayerrores']==1){
		$mensaje='No se ha podido guardar';
		if(isset($_SESSION['datos_'._ID_PAG_]['nuevo_usuario']['mensaje'])){
			$mensaje=$_SESSION['datos_'._ID_PAG_]['nuevo_usuario']['mensaje'];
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
?>
<div class="card shadow-custom rounded-custom w-100">
    <div class="card-body p-4">
    <form action="<?=_RAIZ_?>procesando.php" method="post" name="nuevo_usuario" id="nuevo_usuario" class="d-flex flex-column gap-2">
        <input type="hidden" id="idproceso" name="idproceso" value="nuevo_usuario" />
        <input type="hidden" id="url_dest" name="url_dest" value="<?=_RAIZ_?>usuarios/nuevo_usuario" />
        <input type="hidden" id="idusuario" name="idusuario" value="NEW" />
        <div class="row align-items-center g-2">
            <label for="rango_NEW" class="col-12 col-sm-4 mb-0">Tipo usuario:</label>
            <div class="col-12 col-sm-8">
                <div class="d-flex gap-2">
                <select id="rango_NEW" name="rango_NEW" class="form-select form-select-sm" style="min-width:0" onchange="cambiarango(this.value)" >
                <?php foreach($l_rangos as $rango){?>
                    <option value="<?=$rango->ru_idrango?>"<?=$rango->ru_idrango==1||$rango->ru_idrango==4?' disabled="disabled"':($rango->ru_idrango==3?' selected="selected"':'')?>><?=$rango->ru_nombre?></option>
                <?php }?>
                </select>
                <input type="submit" id="guardadatos_NEW" name="guardadatos_NEW" value="Guardar" class="btn btn-sm btn-secondary flex-shrink-0" />
                </div>
            </div>
        </div>
        <div id="parataller">
        <div class="row align-items-center g-2">
            <label for="taller_NEW" class="col-12 col-sm-4 mb-0">Para el taller:</label>
            <div class="col-12 col-sm-8">
            <select id="taller_NEW" name="taller_NEW" class="form-select form-select-sm">
                <option value="0" disabled="disabled" selected="selected">Seleccione:</option>
                <?php foreach($l_talleres as $taller){?>
                <option value="<?=$taller->ta_idtaller?>" title="<?=u8d_($taller->ta_nombre)?>"><?=u8d_($taller->uf_nomcom)?></option>
                <?php }?>
            </select>
            </div>
        </div>
        </div>
        <div id="parared" style="display:none">
        <div class="row align-items-center g-2">
            <label for="red_NEW" class="col-12 col-sm-4 mb-0">Para la red:</label>
            <div class="col-12 col-sm-8">
            <select id="red_NEW" name="red_NEW" class="form-select form-select-sm">
                <option value="0" disabled="disabled" selected="selected">Seleccione:</option>
                <?php foreach($l_redes as $red){?>
                <option value="<?=$red->ta_idtaller?>"><?=$red->ta_nombre?></option>
                <?php }?>
            </select>
            </div>
        </div>
        </div>
        <div class="row align-items-center g-2">
            <label for="estado_NEW" class="col-12 col-sm-4 mb-0">Estado:</label>
            <div class="col-12 col-sm-8">
            <select id="estado_NEW" name="estado_NEW" class="form-select form-select-sm">
                <?php foreach($l_estados as $estado){?>
                <option<?=$estado->eu_idestado==2?' disabled="disabled"':''?> value="<?=$estado->eu_idestado?>"><?=$estado->eu_nombre?></option>
                <?php }?>
            </select>
            </div>
        </div>
        <div class="row align-items-center g-2">
            <label for="nick_NEW" class="col-12 col-sm-4 mb-0">Nick / Alias:</label>
            <div class="col-12 col-sm-8">
            <div class="d-flex align-items-center gap-2">
                <input type="text" class="form-control form-control-sm" id="nick_NEW" name="nick_NEW" value="" style="min-width:0" onkeyup="comprueba_sino(this.value, 'nick')">
                <input type="hidden" id="nick_val" name="nick_val" value="1">
                <div id="nick_sino"></div>
            </div>
            </div>
        </div>
        <div class="row align-items-center g-2">
            <label for="correo_NEW" class="col-12 col-sm-4 mb-0">Correo acceso:</label>
            <div class="col-12 col-sm-8">
            <div class="d-flex align-items-center gap-2">
                <input type="text" class="form-control form-control-sm" id="correo_NEW" name="correo_NEW" value="" style="min-width:0" onkeyup="comprueba_sino(this.value, 'correo')" required="required">
                <input type="hidden" id="correo_val" name="correo_val" value="0">
                <div id="correo_sino"><img class="sino" title="No es válido" src="<?=_RAIZ_?>imagenes/no.png" alt="" /></div>
            </div>
            </div>
        </div>
        <div class="row align-items-center g-2">
            <label for="pass_NEW" class="col-12 col-sm-4 mb-0">Contrase&ntilde;a acceso:</label>
            <div class="col-12 col-sm-8">
            <div class="d-flex align-items-center gap-2">
                <input type="password" class="form-control form-control-sm" id="pass_NEW" name="pass_NEW" value="" style="min-width:0" placeholder="Si la deja en blanco se asignará una contraseña aleatoria" onkeyup="comprueba_sino(this.value, 'pass')">
                <input type="hidden" id="pass_val" name="pass_val" value="1">
                <div id="pass_sino"></div>
            </div>
            </div>
        </div>
    </form>
    </div>
</div>
<?php
unset($_SESSION['datos_'._ID_PAG_]['nuevo_usuario']);
?>
