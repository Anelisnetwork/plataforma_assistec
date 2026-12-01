<?php if($idtaller==''){?>
<div class="w-100 text-center py-4"><span class="oswald texto_r fs_16">No ha indicado ning&uacute;n taller v&aacute;lido.</span></div>
<?php }
else{?>
<form action="<?=_RAIZ_?>procesando.php" method="post" name="emitir_factura" id="emitir_factura" class="w-100 d-flex flex-column gap-3">
    <div class="row g-3">
        <div class="col-12 col-md-6 d-flex flex-column gap-1">
            <span class="fs_20"><?=u8d_($datos_fac['uf_denomsoc'])?></span>
            <span><?=$datos_fac['uf_cifnif']?></span>
            <?php if($datos_fac['uf_contacto']!=''){?>
            <span><?='A/A '.u8d_($datos_fac['uf_contacto'])?></span>
            <?php }?>
            <span><?=u8d_($datos_fac['uf_direccion'])?></span>
            <span><?=$datos_fac['uf_cp'].' - '.u8d_($datos_fac['uf_localidad'])?></span>
            <span><?=u8d_($datos_fac['uf_provincia'])?></span>
            <span><?=$datos_fac['uf_email']?></span>
            <span><?=$datos_fac['uf_telefono1'].($datos_fac['uf_telefono2']!=''?' - '.$datos_fac['uf_telefono2']:'')?></span>
        </div>
        <div class="col-12 col-md-6 d-flex flex-column gap-1">
            <span><strong>Tipo:</strong> <?=$datos_taller['ta_idtipo']==1?'Taller independiente':($datos_taller['ta_idtipo']==2?'Red de talleres':'---')?></span>
            <?php $productos=array();
			if($datos_taller['ta_idtipo']==1){
				$productos[]=array($datos_taller['ta_contrato'], 1);?>
            <span><strong>Contrato:</strong> <?=dame_nombre_contrato($datos_taller['ta_contrato'])?></span>
            <?php }
            else{?>
            <span><strong>Contratos:</strong></span>
            <?php foreach ($l_contratos as $contrato){
				$cuantos=count(dame_abonados($idtaller, 'activo', $contrato->tc_idtipo));
				$cuantos==0?'':$productos[]=array($contrato->tc_idtipo, $cuantos);?>
            <span><?=u8d_($contrato->tc_nombre)?> ---> <?=$cuantos?> talleres</span>
            <?php }
            }?>
        </div>
        <input type="hidden" id="idproceso" name="idproceso" value="emitir_factura" />
        <input type="hidden" id="url_dest" name="url_dest" value="<?=_RAIZ_?>facturacion/facturas" />
        <input type="hidden" id="idtaller" name="idtaller" value="<?=$idtaller?>" />
        <input type="hidden" id="tipoiva" name="tipoiva" value="<?=valor_iva($datos_fac['uf_tipoiva'])?>" />
        <input type="hidden" id="retiene" name="retiene" value="<?=$datos_fac['uf_retiene']?>" />
    </div>

    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2">
            <strong>Factura n&ordm;:</strong>
            <span>ACM-</span>
            <input type="text" class="form-control form-control-sm" id="nfactura" name="nfactura" value="<?='ACM-'.$nfactura?>" style="width:120px" />
        </div>
        <div class="d-flex align-items-center gap-2">
            <strong>Servicio hasta:</strong>
            <input type="date" class="form-control form-control-sm" id="vencimiento" name="vencimiento" required="required" value="<?=quita_hora(fin_mes_siguiente($datos_taller['ta_vencimiento']))?>" min="<?=date('Y-m-d')?>" />
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle">
            <thead>
                <tr>
                    <th>Referencia</th>
                    <th>Concepto</th>
                    <th>Cant.</th>
                    <th>Precio/ud.</th>
                    <th>Dto.</th>
                    <th>Importe</th>
                </tr>
            </thead>
            <tbody>
        <?php $base=0;
        $linea=0;
		foreach($productos as $key=>$producto){
			$linea=$key;
			$referencia=dame_ref_contrato($producto[0]).($sigla_ta=='m'?'':$sigla_ta);
			$concepto='SUSCRIPCION MODULO '.strtoupper(dame_nombre_contrato($producto[0])).' ASSISTEC';
			$cantidad=$producto[1];
			$precio_u=fetch_array('select tc_'.$tipo_tarifa.' from tipos_contrato where tc_idtipo='.$producto[0].'','tc_'.$tipo_tarifa);
			$importe=number_format($cantidad*$precio_u,2,'.','');
			$base+=$importe;?>
                <tr>
                    <td><input type="text" class="form-control form-control-sm" id="ref<?=$key?>" name="ref[]" value="<?=$referencia?>" /></td>
                    <td><input type="text" class="form-control form-control-sm" id="conc<?=$key?>" name="conc[]" value="<?=$concepto?>" required="required" /></td>
                    <td><input type="number" class="form-control form-control-sm" id="cant<?=$key?>" name="cant[]" value="<?=$cantidad?>" step="0.01" min="-10000" max="10000" required="required" onchange="act_fac('<?=$key?>')" onblur="act_fac('<?=$key?>')"/></td>
                    <td><input type="number" class="form-control form-control-sm" id="preu<?=$key?>" name="preu[]" value="<?=$precio_u?>" step="0.01" min="0.00" max="10000.00" required="required" onchange="act_fac('<?=$key?>')" onblur="act_fac('<?=$key?>')"/></td>
                    <td><input type="number" class="form-control form-control-sm" id="dto<?=$key?>" name="dto[]" value="0.00" min="0.00" step="0.01" max="100.00" onchange="act_fac('<?=$key?>')" onblur="act_fac('<?=$key?>')"/></td>
                    <td><input type="number" class="form-control form-control-sm" id="imp<?=$key?>" name="imp[]" value="<?=$importe?>" readonly="readonly"/></td>
                </tr>
        <?php $linea++;}?>
                <tr>
                    <td><input type="text" class="form-control form-control-sm" id="ref<?=$linea?>" name="ref[]" value="" /></td>
                    <td><input type="text" class="form-control form-control-sm" id="conc<?=$linea?>" name="conc[]" value="" /></td>
                    <td><input type="number" class="form-control form-control-sm" id="cant<?=$linea?>" name="cant[]" value="0" min="-10000" max="10000" onchange="act_fac('<?=$linea?>')" onblur="act_fac('<?=$linea?>')"/></td>
                    <td><input type="number" class="form-control form-control-sm" id="preu<?=$linea?>" name="preu[]" value="0.00" min="0.00" max="10000.00" onchange="act_fac('<?=$linea?>')" onblur="act_fac('<?=$linea?>')"/></td>
                    <td><input type="number" class="form-control form-control-sm" id="dto<?=$linea?>" name="dto[]" value="0.00" min="0.00" max="100.00" onchange="act_fac('<?=$linea?>')" onblur="act_fac('<?=$linea?>')"/></td>
                    <td><input type="number" class="form-control form-control-sm" id="imp<?=$linea?>" name="imp[]" value="0.00" readonly="readonly"/></td>
                </tr>
            </tbody>
        </table>
    </div>
    <input type="hidden" id="nlineas" name="nlineas" value="<?=$linea?>" />
    <div class="row g-3">
    	<div class="col-12 col-md-6">
        	<textarea id="observaciones" name="observaciones" class="form-control" rows="6"></textarea>
        </div>
        <div class="col-12 col-md-6 d-flex flex-column gap-2">
        	<?php $iva=number_format($base*(valor_iva($datos_fac['uf_tipoiva'])/100),2,'.','');
			$rec=$datos_fac['uf_retiene']==1?number_format($base*(5.2/100),2,'.',''):0.00;
			$total=number_format($base+$iva+$rec,2,'.','');?>
			<div class="d-flex align-items-center justify-content-between gap-2">
				<span>Base imponible:</span>
				<input type="number" class="form-control form-control-sm" id="base" name="base" value="<?=number_format($base,2,'.','')?>" readonly="readonly" style="max-width:160px" />
			</div>
			<div class="d-flex align-items-center justify-content-between gap-2">
				<span>IVA (21,00%):</span>
				<input type="number" class="form-control form-control-sm" id="iva" name="iva" value="<?=$iva?>" readonly="readonly" style="max-width:160px" />
			</div>
			<div class="d-flex align-items-center justify-content-between gap-2"<?=$datos_fac['uf_retiene']==0?' style="display:none"':''?>>
				<span>R.E. (5,20%):</span>
				<input type="number" class="form-control form-control-sm" id="recargo" name="recargo" value="<?=$rec?>" readonly="readonly" style="max-width:160px" />
			</div>
			<div class="d-flex align-items-center justify-content-between gap-2">
				<span class="fs_18 ubuntu_b">TOTAL:</span>
				<input type="number" class="form-control" id="total" name="total" value="<?=$total?>" readonly="readonly" style="max-width:160px; font-size:18px; font-weight:bold" />
			</div>
			<div class="d-flex align-items-center justify-content-between gap-2 mt-2">
				<label class="d-flex align-items-center gap-2 mb-0" for="pormail_<?=$idtaller?>">
					<input type="checkbox" id="pormail_<?=$idtaller?>" name="pormail_<?=$didtaller?>" value="1" class="faq" title="Marque la casilla si quiere que la factura se env&iacute;e a su cliente una vez generada." />
					<span class="fs_14">Enviar por e-mail</span>
				</label>
				<input type="submit" id="guardadatos" name="guardadatos" value="Emitir" class="btn btn-secondary" />
			</div>
        </div>
    </div>
</form>
<?php }?>
