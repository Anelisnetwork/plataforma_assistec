<?php
if(isset($_SESSION['datos_'._ID_PAG_]['emitir_factura']['hayerrores'])){
	$mensaje=$_SESSION['datos_'._ID_PAG_]['emitir_factura']['mensaje'];
	if($_SESSION['datos_'._ID_PAG_]['emitir_factura']['hayerrores']==1){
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

unset ($_SESSION['datos_'._ID_PAG_]['emitir_factura']);
?>
<div class="table-responsive w-100">
    <table class="table table-sm table-striped table-bordered align-middle">
        <thead>
            <tr>
                <th>Número</th>
                <th>Importe</th>
                <th>Cliente</th>
                <th>Emisión</th>
                <th>Vencimiento</th>
                <th class="text-center">Estado</th>
                <th class="text-center"></th>
                <th class="text-center"></th>
            </tr>
        </thead>
        <tbody>
        <?php
        if(count($facturas)>0){
            foreach($facturas as $factura){
                $estado=$factura->estado;
                $idfactura=$factura->idfactura;?>
                <tr>
                    <td><?=$factura->idfactura>11?'ACM-'.$factura->nfactura:$factura->nfactura?></td>
                    <td><?=moneda_puntocoma($factura->importe).' &euro;'?></td>
                    <td><?=$factura->cliente_nombre?></td>
                    <td><?=fecha($factura->fecha_emision)?></td>
                    <td><?=fecha($factura->fecha_vencimiento)?></td>
                    <td class="text-center" id="estado_fac_<?=$idfactura?>"><?php include 'includes/f_est_'.$estado.'.php';?></td>
                    <td class="text-center">
                        <a target="_blank" href="<?=_RAIZ_.'pdf/'.en__('pdf_factura%%guardar%%'.$idfactura.'%%'.$factura->idcli.'').'/'?>"><img src="<?=_RAIZ_?>imagenes/mail_send.png" title="Enviar factura" alt=""></a>
                    </td>
                    <td class="text-center">
                        <a href="<?=_RAIZ_.$m.'/editar_factura/'.$idfactura.'/'?>"><img src="<?=_RAIZ_?>imagenes/editar.png" title="Editar factura" alt=""></a>
                    </td>
                </tr>
            <?php }
        }
        else{?>
            <tr>
                <td colspan="8" class="text-center">NO HAY RESULTADOS</td>
            </tr>
        <?php }?>
        </tbody>
    </table>
</div>
<?php $total_items=$total_filtrado;
$npaginas>1?include('includes/paginador.php'):'';
