<?php
if(isset($_SESSION['datos_'._ID_PAG_]['nuevo_taller']['hayerrores'])){
	if($_SESSION['datos_'._ID_PAG_]['nuevo_taller']['hayerrores']==1){
		$mensaje='No se ha podido guardar';
		if(isset($_SESSION['datos_'._ID_PAG_]['nuevo_taller']['mensaje'])){
			$mensaje=$_SESSION['datos_'._ID_PAG_]['nuevo_taller']['mensaje'];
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
    <form action="<?=_RAIZ_?>procesando.php" onsubmit="return valida_nuevotaller('NEW');" method="post" name="nuevo_taller" id="nuevo_taller" class="d-flex flex-column gap-2">
        <input type="hidden" id="idproceso" name="idproceso" value="nuevo_taller" />
        <input type="hidden" id="url_dest" name="url_dest" value="<?=_RAIZ_?>talleres/nuevo_taller" />
        <input type="hidden" id="idtaller" name="idtaller" value="NEW" />
        <div class="row align-items-center g-2">
            <label for="tipo_NEW" class="col-12 col-sm-4 mb-0">Tipo taller:</label>
            <div class="col-12 col-sm-8">
                <div class="d-flex gap-2">
                    <select id="tipo_NEW" name="tipo_NEW" class="form-select form-select-sm" style="min-width:0" onchange="cambiatipo(this.value)">
                        <option value="1">Taller</option>
                        <option value="2">Red</option>
                    </select>
                    <input type="submit" id="guardadatos_NEW" name="guardadatos_NEW" value="Guardar" class="btn btn-sm btn-secondary flex-shrink-0" />
                </div>
            </div>
        </div>
        <div id="parared">
        <div class="row align-items-center g-2">
            <label for="red_NEW" class="col-12 col-sm-4 mb-0">De la red:</label>
            <div class="col-12 col-sm-8">
                <select id="red_NEW" name="red_NEW" class="form-select form-select-sm" onchange="cambiared(this.value)">
                    <option value="0">Ninguna</option>
                    <?php foreach($l_redes as $red){?>
                    <option value="<?=$red->ta_idtaller?>"><?=$red->ta_nombre?></option>
                    <?php }?>
                </select>
            </div>
        </div>
        </div>
        <div id="esmodulo">
        <div class="row align-items-center g-2">
            <label for="contrato_NEW" class="col-12 col-sm-4 mb-0">M&oacute;dulo:</label>
            <div class="col-12 col-sm-8">
                <select id="contrato_NEW" name="contrato_NEW" class="form-select form-select-sm">
                    <?php foreach($l_contratos as $contrato){?>
                    <option value="<?=$contrato->tc_idtipo?>"><?=$contrato->tc_nombre?></option>
                    <?php }?>
                </select>
            </div>
        </div>
        </div>
        <div class="row align-items-center g-2">
            <label for="pago_NEW" class="col-12 col-sm-4 mb-0">Pago:</label>
            <div class="col-12 col-sm-8">
                <select id="pago_NEW" name="pago_NEW" class="form-select form-select-sm">
                    <?php foreach($l_abonos as $abono){?>
                    <option value="<?=$abono->ta_idtipo?>"><?=$abono->ta_nombre?></option>
                    <?php }?>
                </select>
            </div>
        </div>
        <?php
        $campos_nuevo = array(
            array('razsoc_NEW', 'Razón social', true, ''),
            array('cif_NEW', 'NIF / CIF', true, ' onkeyup="cambianif(this.id)"'),
            array('nomcom_NEW', 'Nombre comercial', false, ''),
            array('contacto_NEW', 'Contacto', false, ''),
            array('socio_NEW', 'Socio', false, ''),
            array('telefono_NEW', 'Teléfono', true, ' onkeyup="limpiatlf(this.id)"'),
            array('correo_NEW', 'E-mail', true, ''),
            array('dirr_NEW', 'Dirección', true, ''),
            array('cp_NEW', 'Código postal', true, ''),
            array('loc_NEW', 'Localidad', true, ''),
            array('prov_NEW', 'Provincia', true, ''),
        );
        foreach($campos_nuevo as $campo){?>
        <div class="row align-items-center g-2">
            <label for="<?=$campo[0]?>" class="col-12 col-sm-4 mb-0"><?=$campo[1]?>:</label>
            <div class="col-12 col-sm-8">
                <input type="text" class="form-control form-control-sm" id="<?=$campo[0]?>" name="<?=$campo[0]?>" value=""<?=$campo[2]?' required="required"':''?><?=$campo[3]?>>
            </div>
        </div>
        <?php }?>
    </form>
    </div>
</div>
<?php
unset($_SESSION['datos_'._ID_PAG_]['nuevo_taller']);
?>
