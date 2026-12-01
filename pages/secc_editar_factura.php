<?php if(isset($_SESSION['datos_'._ID_PAG_]['editar_factura']['hayerrores'])){
	$mensaje=$_SESSION['datos_'._ID_PAG_]['editar_factura']['mensaje'];
	if($_SESSION['datos_'._ID_PAG_]['editar_factura']['hayerrores']==1){
?>
    <script>
		alertify.error("<?=$mensaje?>");
	</script>
	<?php }
	else{?>
    <script>
		alertify.success("<?=$mensaje?>");
	</script>
	<?php }
}

unset ($_SESSION['datos_'._ID_PAG_]['editar_factura']);

if($idfactura==''){?>
<div class="w-100 text-center py-4"><span class="oswald texto_r fs_16">No ha indicado ninguna factura v&aacute;lida.</span></div>
<?php }
else{?>
<form action="<?=_RAIZ_?>procesando.php" method="post" name="editar_factura" id="editar_factura" class="w-100 d-flex flex-column gap-3">
    <div class="d-flex flex-column gap-1">
        <span class="fs_20"><?=u8d_($factura['cliente_nombre'])?></span>
        <span><?=$factura['cliente_cif']?></span>
        <?php if($factura['cliente_contacto']!=''){?>
        <span><?='A/A '.u8d_($factura['cliente_contacto'])?></span>
        <?php }?>
        <span><?=u8d_($factura['cliente_direccion'])?></span>
        <span><?=$factura['cliente_cp'].' - '.u8d_($factura['cliente_poblacion'])?></span>
        <span><?=u8d_($factura['cliente_provincia'])?></span>
        <span><?=$factura['cliente_correo']?></span>
        <span><?=$factura['cliente_telefono']?></span>
        <input type="hidden" id="idproceso" name="idproceso" value="editar_factura" />
        <input type="hidden" id="url_dest" name="url_dest" value="<?=_RAIZ_?>facturacion/editar_factura/<?=$idfactura?>" />
        <input type="hidden" id="idtaller" name="idfactura" value="<?=$idfactura?>" />
        <input type="hidden" id="tipoiva" name="tipoiva" value="<?=valor_iva($factura['tipo_iva'])?>" />
        <input type="hidden" id="retiene" name="retiene" value="<?=$factura['retiene']?>" />
    </div>

    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2">
            <strong>Factura n&ordm;:</strong>
            <span><?=$factura['idfactura']>11?'ACM-':''?></span>
            <input type="text" class="form-control form-control-sm" id="nfactura" name="nfactura" value="<?=$factura['nfactura']?>" style="width:120px" />
        </div>
        <div class="d-flex align-items-center gap-2">
            <strong>Servicio hasta:</strong>
            <input type="date" class="form-control form-control-sm" id="vencimiento" name="vencimiento" required="required" value="<?=quita_hora($factura['fecha_vencimiento'])?>" min="<?=date('Y-m-d')?>" />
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
		foreach($lineas as $key=>$producto){
			$linea=$key;
			$referencia=$producto->fl_referencia;
			$concepto=$producto->fl_concepto;
			$cantidad=$producto->fl_cantidad;
			$precio_u=$producto->fl_preciou;
			$dto=$producto->fl_dto;
			$importe=$producto->fl_importe;?>
                <tr>
                    <td><input type="text" class="form-control form-control-sm" id="ref<?=$key?>" name="ref[]" value="<?=$referencia?>" /></td>
                    <td><input type="text" class="form-control form-control-sm" id="conc<?=$key?>" name="conc[]" value="<?=$concepto?>" required="required" /></td>
                    <td><input type="number" class="form-control form-control-sm" id="cant<?=$key?>" name="cant[]" value="<?=$cantidad?>" step="0.01" min="-10000" max="10000" required="required" onchange="act_fac('<?=$key?>')" onblur="act_fac('<?=$key?>')"/></td>
                    <td><input type="number" class="form-control form-control-sm" id="preu<?=$key?>" name="preu[]" value="<?=$precio_u?>" step="0.01" min="0.00" max="10000.00" required="required" onchange="act_fac('<?=$key?>')" onblur="act_fac('<?=$key?>')"/></td>
                    <td><input type="number" class="form-control form-control-sm" id="dto<?=$key?>" name="dto[]" value="<?=$dto?>" min="0.00" step="0.01" max="100.00" onchange="act_fac('<?=$key?>')" onblur="act_fac('<?=$key?>')"/></td>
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
        	<textarea id="observaciones" name="observaciones" class="form-control" rows="6"><?=u8d_($factura['observaciones'])?></textarea>
        </div>
        <div class="col-12 col-md-6 d-flex flex-column gap-2">
        	<?php
			$base=$factura['base_imponible'];
			$iva=number_format($base*(valor_iva($factura['tipo_iva'])/100),2,'.','');
			$rec=$factura['retiene']==1?number_format($base*(5.2/100),2,'.',''):0.00;
			$total=number_format($base+$iva+$rec,2,'.','');?>
			<div class="d-flex align-items-center justify-content-between gap-2">
				<span>Base imponible:</span>
				<input type="number" class="form-control form-control-sm" id="base" name="base" value="<?=number_format($base,2,'.','')?>" readonly="readonly" style="max-width:160px" />
			</div>
			<div class="d-flex align-items-center justify-content-between gap-2">
				<span>IVA (21,00%):</span>
				<input type="number" class="form-control form-control-sm" id="iva" name="iva" value="<?=$iva?>" readonly="readonly" style="max-width:160px" />
			</div>
			<div class="d-flex align-items-center justify-content-between gap-2"<?=$factura['retiene']==0?' style="display:none"':''?>>
				<span>R.E. (5,20%):</span>
				<input type="number" class="form-control form-control-sm" id="recargo" name="recargo" value="<?=$rec?>" readonly="readonly" style="max-width:160px" />
			</div>
			<div class="d-flex align-items-center justify-content-between gap-2">
				<span class="fs_18 ubuntu_b">TOTAL:</span>
				<input type="number" class="form-control" id="total" name="total" value="<?=$total?>" readonly="readonly" style="max-width:160px; font-size:18px; font-weight:bold" />
			</div>
			<div class="d-flex justify-content-end mt-2">
				<input type="submit" id="guardadatos" name="guardadatos" value="Guardar" class="btn btn-secondary" />
			</div>
        </div>
    </div>
</form>
<?php }?>
