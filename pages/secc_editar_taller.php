<?php
if(isset($_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores'])){
    if($_SESSION['datos_'._ID_PAG_]['edita_taller']['hayerrores']==1){
        $mensaje='No se ha podido guardar';
        if(isset($_SESSION['datos_'._ID_PAG_]['edita_taller']['mensaje'])){
            $mensaje=$_SESSION['datos_'._ID_PAG_]['edita_taller']['mensaje'];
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

if($d_tall==''||$d_tall==NULL){?>
    <div class="w-100 text-center py-4"><span class="oswald fs_16 texto_r">NO HAY DATOS</span></div>
<?php }
else{
    $id=$d_tall[0]->ta_idtaller;
    $hay_fac=is_array($d_tall_fac)&&count($d_tall_fac)>0;
    $fac=$hay_fac?$d_tall_fac[0]:(object)array(
        'uf_tipoiva'=>1,
        'uf_retiene'=>0,
        'uf_denomsoc'=>'',
        'uf_cifnif'=>'',
        'uf_nomcom'=>'',
        'uf_contacto'=>'',
        'uf_telefono1'=>'',
        'uf_telefono2'=>'',
        'uf_email'=>'',
        'uf_direccion'=>'',
        'uf_cp'=>'',
        'uf_localidad'=>'',
        'uf_provincia'=>'',
        'uf_observaciones'=>''
    );
    $req=$hay_fac?' required="required"':'';
?>
    <form action="<?=_RAIZ_?>procesando.php" onsubmit="return valida_nuevotaller('<?=$id?>');" method="post" name="edita_taller" id="edita_taller" class="w-100 d-flex flex-column gap-3">
        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
            <span class="fs_12 ubuntu"><strong>ID:</strong> <?=en__id($id)?></span>
            <input type="submit" id="guardadatos_<?=$id?>" name="guardadatos_<?=$id?>" value="Guardar" class="btn btn-sm btn-secondary" style="display:none" />
        </div>

        <div class="card shadow-custom rounded-custom">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="fw-semibold">Datos de contrato</span>
                <button type="button" class="btn btn-sm btn-outline-secondary mostrarocultar" id="mostrarocultar_datoscontrato">Mostrar</button>
            </div>
            <div id="datoscontrato" class="div_mostrarocultar card-body d-flex flex-column gap-2">
                <input type="hidden" id="idproceso" name="idproceso" value="edita_taller" />
                <input type="hidden" id="url_dest" name="url_dest" value="<?=_RAIZ_?>talleres/editar_taller/<?=$id?>" />
                <input type="hidden" id="idtaller" name="idtaller" value="<?=$id?>" />
                <div class="row align-items-center g-2">
                    <label for="tipo_<?=$id?>" class="col-12 col-sm-4 mb-0">Tipo taller:</label>
                    <div class="col-12 col-sm-8">
                        <select id="tipo_<?=$id?>" name="tipo_<?=$id?>" onchange="cambiatipo(this.value); comprueba_cambios('edita_taller')" class="orig form-select form-select-sm">
                            <option value="1"<?=$d_tall[0]->ta_idtipo==1?' selected="selected"':''?>>Taller</option>
                            <option value="2"<?=$d_tall[0]->ta_idtipo==2?' selected="selected"':''?>>Red</option>
                        </select>
                        <input type="hidden" id="tipo_<?=$id?>_def" name="tipo_<?=$id?>_def" value="<?=$d_tall[0]->ta_idtipo?>" />
                    </div>
                </div>
                <div class="row align-items-center g-2">
                    <label class="col-12 col-sm-4 mb-0">Token acceso:</label>
                    <div class="col-12 col-sm-8"><?=$d_tall[0]->ta_log_token?></div>
                </div>
                <div id="parared"<?=$d_tall[0]->ta_idtipo==2?' style="display:none"':''?>>
                    <div class="row align-items-center g-2">
                        <label for="red_<?=$id?>" class="col-12 col-sm-4 mb-0">De la red:</label>
                        <div class="col-12 col-sm-8">
                            <select id="red_<?=$id?>" name="red_<?=$id?>" onchange="cambiared(this.value); comprueba_cambios('edita_taller')" class="orig form-select form-select-sm">
                                <option value="0"<?=$d_tall[0]->ta_idparent==0?' selected="selected"':''?>>Ninguna</option>
                                <?php foreach($l_redes as $red){?>
                                    <option value="<?=$red->ta_idtaller?>"<?=$d_tall[0]->ta_idparent==$red->ta_idtaller?' selected="selected"':''?>><?=$red->ta_nombre?></option>
                                <?php }?>
                            </select>
                            <input type="hidden" id="red_<?=$id?>_def" name="red_<?=$id?>_def" value="<?=$d_tall[0]->ta_idparent?>" />
                        </div>
                    </div>
                </div>
                <div id="esmodulo"<?=$d_tall[0]->ta_idparent!=0?' style="display:none"':''?>>
                    <div class="row align-items-center g-2">
                        <label for="contrato_<?=$id?>" class="col-12 col-sm-4 mb-0">M&oacute;dulo:</label>
                        <div class="col-12 col-sm-8">
                            <select id="contrato_<?=$id?>" name="contrato_<?=$id?>" class="orig form-select form-select-sm" onchange="comprueba_cambios('edita_taller')">
                                <?php foreach($l_contratos as $contrato){?>
                                    <option value="<?=$contrato->tc_idtipo?>"<?=$d_tall[0]->ta_contrato==$contrato->tc_idtipo?' selected="selected"':''?>><?=$contrato->tc_nombre?></option>
                                <?php }?>
                            </select>
                            <input type="hidden" id="contrato_<?=$id?>_def" name="contrato_<?=$id?>_def" value="<?=$d_tall[0]->ta_contrato?>" />
                        </div>
                    </div>
                </div>
                <div class="row align-items-center g-2">
                    <label for="pago_<?=$id?>" class="col-12 col-sm-4 mb-0">Pago:</label>
                    <div class="col-12 col-sm-8">
                        <select id="pago_<?=$id?>" name="pago_<?=$id?>" class="orig form-select form-select-sm" onchange="comprueba_cambios('edita_taller')">
                            <?php foreach($l_abonos as $abono){?>
                                <option value="<?=$abono->ta_idtipo?>"<?=$d_tall[0]->ta_abono==$abono->ta_idtipo?' selected="selected"':''?>><?=$abono->ta_nombre?></option>
                            <?php }?>
                        </select>
                        <input type="hidden" id="pago_<?=$id?>_def" name="pago_<?=$id?>_def" value="<?=$d_tall[0]->ta_abono?>" />
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-custom rounded-custom">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="fw-semibold">Objetivos</span>
                <button type="button" class="btn btn-sm btn-outline-secondary mostrarocultar" id="mostrarocultar_objetivos">Mostrar</button>
            </div>
            <div id="objetivos" class="div_mostrarocultar card-body d-flex flex-column gap-2" style="display:none">
                <?php
                $objetivos=array(
                    array('objventas','Ventas (&euro;)',$d_tall[0]->ta_objventas),
                    array('objmargenrec','Margen rec. (%)',$d_tall[0]->ta_objmargenrec),
                    array('objeficacia','Eficacia (%)',$d_tall[0]->ta_objeficacia),
                    array('objproductividad','Productividad (%)',$d_tall[0]->ta_objproductividad),
                    array('objrendimiento','Rendimiento (%)',$d_tall[0]->ta_objrendimiento),
                );
                foreach($objetivos as $obj){?>
                <div class="row align-items-center g-2">
                    <label for="<?=$obj[0]?>_<?=$id?>" class="col-12 col-sm-4 mb-0"><?=$obj[1]?>:</label>
                    <div class="col-12 col-sm-8">
                        <input type="number" id="<?=$obj[0]?>_<?=$id?>" name="<?=$obj[0]?>_<?=$id?>" value="<?=$obj[2]?>" class="orig form-control form-control-sm" onkeyup="comprueba_cambios('edita_taller')" onchange="comprueba_cambios('edita_taller')">
                        <input type="hidden" id="<?=$obj[0]?>_<?=$id?>_def" name="<?=$obj[0]?>_<?=$id?>_def" value="<?=$obj[2]?>" />
                    </div>
                </div>
                <?php }?>
            </div>
        </div>

        <div class="card shadow-custom rounded-custom">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="fw-semibold">Datos del taller</span>
                <button type="button" class="btn btn-sm btn-outline-secondary mostrarocultar" id="mostrarocultar_datostaller">Mostrar</button>
            </div>
            <div id="datostaller" class="div_mostrarocultar card-body d-flex flex-column gap-2" style="display:none">
                <?php
                $datos_taller_campos=array(
                    array('nomcom','Nombre del taller',u8d_($d_tall[0]->ta_nombre),true,''),
                    array('contacto','Contacto',u8d_($d_tall[0]->ta_contacto),false,''),
                    array('socio','Socio',u8d_($d_tall[0]->ta_socio),false,''),
                    array('telefono','Teléfono',$d_tall[0]->ta_telefono1,true,"limpiatlf(this.id); "),
                    array('telefono2','Móvil',$d_tall[0]->ta_telefono2,false,"limpiatlf(this.id); "),
                    array('correo','E-mail',$d_tall[0]->ta_email,true,''),
                    array('dirr','Dirección',u8d_($d_tall[0]->ta_direccion),true,''),
                    array('cp','Código postal',$d_tall[0]->ta_cp,true,''),
                    array('loc','Localidad',u8d_($d_tall[0]->ta_localidad),true,''),
                    array('prov','Provincia',u8d_($d_tall[0]->ta_provincia),true,''),
                );
                foreach($datos_taller_campos as $campo){?>
                <div class="row align-items-center g-2">
                    <label for="<?=$campo[0]?>_<?=$id?>" class="col-12 col-sm-4 mb-0"><?=$campo[1]?>:</label>
                    <div class="col-12 col-sm-8">
                        <input type="text" id="<?=$campo[0]?>_<?=$id?>" name="<?=$campo[0]?>_<?=$id?>" value="<?=$campo[2]?>" class="orig form-control form-control-sm"<?=$campo[3]?' required="required"':''?> onkeyup="<?=$campo[4]?>comprueba_cambios('edita_taller')">
                        <input type="hidden" id="<?=$campo[0]?>_<?=$id?>_def" name="<?=$campo[0]?>_<?=$id?>_def" value="<?=$campo[2]?>" />
                    </div>
                </div>
                <?php }?>
                <div class="row align-items-center g-2">
                    <label for="avisodatos_<?=$id?>" class="col-12 col-sm-4 mb-0">Recordatorios:</label>
                    <div class="col-12 col-sm-8">
                        <select id="avisodatos_<?=$id?>" name="avisodatos_<?=$id?>" class="orig form-select form-select-sm" onchange="comprueba_cambios('edita_taller')">
                            <option title="Enviar avisos" value="1"<?=$d_tall[0]->ta_avisodatos==1?' selected="selected"':''?>>Sí</option>
                            <option title="No enviar avisos" value="0"<?=$d_tall[0]->ta_avisodatos==0?' selected="selected"':''?>>No</option>
                        </select>
                        <input type="hidden" id="avisodatos_<?=$id?>_def" name="avisodatos_<?=$id?>_def" value="<?=$d_tall[0]->ta_avisodatos?>" />
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-custom rounded-custom">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="fw-semibold">Datos de facturación</span>
                <button type="button" class="btn btn-sm btn-outline-secondary mostrarocultar" id="mostrarocultar_datosfacturacion">Mostrar</button>
            </div>
            <div id="datosfacturacion" class="div_mostrarocultar card-body d-flex flex-column gap-2" style="display:none">
                <div class="row align-items-center g-2">
                    <label for="nofacturar_<?=$id?>" class="col-12 col-sm-4 mb-0">Emitir facturas:</label>
                    <div class="col-12 col-sm-8">
                        <select id="nofacturar_<?=$id?>" name="nofacturar_<?=$id?>" class="orig form-select form-select-sm" onchange="comprueba_cambios('edita_taller')">
                            <option title="Emitir facturas" value="0"<?=$d_tall[0]->ta_nofacturar==0?' selected="selected"':''?>>Sí</option>
                            <option title="No emitir facturas" value="1"<?=$d_tall[0]->ta_nofacturar==1?' selected="selected"':''?>>No</option>
                        </select>
                        <input type="hidden" id="nofacturar_<?=$id?>_def" name="nofacturar_<?=$id?>_def" value="<?=$d_tall[0]->ta_nofacturar?>" />
                    </div>
                </div>
                <div class="row align-items-center g-2">
                    <label for="tipoiva_<?=$id?>" class="col-12 col-sm-4 mb-0">Tipo IVA:</label>
                    <div class="col-12 col-sm-8">
                        <select id="tipoiva_<?=$id?>" name="tipoiva_<?=$id?>" class="orig form-select form-select-sm" onchange="comprueba_cambios('edita_taller')">
                            <?php foreach ($tipos_iva as $tipo_iva){?>
                                <option title="<?=$tipo_iva->ti_descripcion?>" value="<?=$tipo_iva->ti_idtipo?>"<?=$fac->uf_tipoiva==$tipo_iva->ti_idtipo?' selected="selected"':''?>><?=number_format($tipo_iva->ti_valor, 2)?> %</option>
                            <?php }?>
                        </select>
                        <input type="hidden" id="tipoiva_<?=$id?>_def" name="tipoiva_<?=$id?>_def" value="<?=$fac->uf_tipoiva?>" />
                    </div>
                </div>
                <div class="row align-items-center g-2">
                    <label class="faq col-12 col-sm-4 mb-0" title="Recargo de equivalencia (5,2%)" for="retiene_<?=$id?>">R.E.:</label>
                    <div class="col-12 col-sm-8 d-flex align-items-center gap-2">
                        <input type="checkbox" id="retiene_<?=$id?>" name="retiene_<?=$id?>" value="1"<?=$fac->uf_retiene==1?' checked="checked"':''?> class="orig" onclick="comprueba_cambios('edita_taller')">
                        <span class="fs_10">Indicar si el cliente tiene recargo de equivalencia.</span>
                        <input type="hidden" id="retiene_<?=$id?>_def" name="retiene_<?=$id?>_def" value="<?=$fac->uf_retiene?>" />
                    </div>
                </div>
                <?php
                $fac_campos=array(
                    array('razsoc','Razón social',u8d_($fac->uf_denomsoc),true,''),
                    array('cif','NIF / CIF',$fac->uf_cifnif,true,'cambianif(this.id); '),
                    array('nomcomf','Nombre comercial',u8d_($fac->uf_nomcom),true,''),
                    array('contactof','Contacto',u8d_($fac->uf_contacto),false,''),
                    array('telefonof','Teléfono',$fac->uf_telefono1,true,'limpiatlf(this.id); '),
                    array('telefono2f','Móvil',$fac->uf_telefono2,false,'limpiatlf(this.id); '),
                    array('correof','E-mail',$fac->uf_email,true,''),
                    array('dirrf','Dirección',u8d_($fac->uf_direccion),true,''),
                    array('cpf','Código postal',$fac->uf_cp,true,''),
                    array('locf','Localidad',u8d_($fac->uf_localidad),true,''),
                    array('provf','Provincia',u8d_($fac->uf_provincia),true,''),
                );
                foreach($fac_campos as $campo){?>
                <div class="row align-items-center g-2">
                    <label for="<?=$campo[0]?>_<?=$id?>" class="col-12 col-sm-4 mb-0"><?=$campo[1]?>:</label>
                    <div class="col-12 col-sm-8">
                        <input type="text" id="<?=$campo[0]?>_<?=$id?>" name="<?=$campo[0]?>_<?=$id?>" value="<?=$campo[2]?>" class="orig form-control form-control-sm"<?=$campo[3]?$req:''?> onkeyup="<?=$campo[4]?>comprueba_cambios('edita_taller')">
                        <input type="hidden" id="<?=$campo[0]?>_<?=$id?>_def" name="<?=$campo[0]?>_<?=$id?>_def" value="<?=$campo[2]?>" />
                    </div>
                </div>
                <?php }?>
                <div class="d-flex flex-column gap-2">
                    <label for="observ_<?=$id?>">Observaciones:</label>
                    <textarea id="observ_<?=$id?>" name="observ_<?=$id?>" class="orig form-control" onkeyup="comprueba_cambios('edita_taller')"><?=u8d_($fac->uf_observaciones)?></textarea>
                    <input type="hidden" id="observ_<?=$id?>_def" name="observ_<?=$id?>_def" value="<?=html_(u8d_($fac->uf_observaciones))?>" />
                </div>
            </div>
        </div>
    </form>
<?php }
unset($_SESSION['datos_'._ID_PAG_]['edita_taller']);
?>
