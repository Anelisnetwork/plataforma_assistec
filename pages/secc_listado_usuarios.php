<div id="contusuarios" class="w-100">
    <form action="<?=_RAIZ_?>descarga_excel/" method="post" name="excel_usuarios" id="excel_usuarios"></form>
    <form method="post" name="busq_usuario" id="busq_usuario" class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 mb-3">
        <input type="text" class="form-control form-control-sm" name="usu_busq" id="usu_busq" value="<?=isset($_SESSION['usu_busq'])?u8d_($_SESSION['usu_busq']):''?>" placeholder="Indique el dato a buscar (nick, correo, taller...)" />
        <select name="usu_est" id="usu_est" class="form-select form-select-sm" style="max-width:180px">
            <option value="99"<?=!isset($_SESSION['usu_est'])||$_SESSION['usu_est']=='99'?' selected="selected"':''?>>Todos</option>
            <option value="1"<?=isset($_SESSION['usu_est'])&&$_SESSION['usu_est']=='1'?' selected="selected"':''?>>Activo</option>
            <option value="3"<?=isset($_SESSION['usu_est'])&&$_SESSION['usu_est']=='3'?' selected="selected"':''?>>Inactivo</option>
            <option value="2"<?=isset($_SESSION['usu_est'])&&$_SESSION['usu_est']=='2'?' selected="selected"':''?>>Pte. datos</option>
        </select>
        <input type="submit" class="btn btn-sm btn-secondary" value="Buscar" />
        <input type="submit" class="btn btn-sm btn-outline-secondary" value="Descargar" form="excel_usuarios" />
        <input type="hidden" form="excel_usuarios" name="tipo_archivo" id="tipo_archivo" value="listado_excel_usuarios" />
    </form>

    <div class="table-responsive w-100">
        <table class="table table-sm table-striped table-bordered align-middle">
            <thead>
                <tr>
                    <th>Correo de acceso</th>
                    <th>Alta</th>
                    <th>Baja</th>
                    <th>Rango</th>
                    <th class="text-center">Estado</th>
                    <th>Taller</th>
                </tr>
            </thead>
            <tbody>
            <?php if(count($usuarios)>0){
                foreach($usuarios as $usuario){
					$estado_img = (int) $usuario->us_estado === 0 ? 3 : (int) $usuario->us_estado;
					$estado_txt = (int) $usuario->us_estado === 0
						? 'Inactivo'
						: dato_estado( $usuario->us_estado, 'eu_nombre' );
				?>
                <tr>
                    <td><?=$usuario->us_correo?></td>
                    <td><?=fecha($usuario->us_fecha_alta)?></td>
                    <td><?=($usuario->us_estado==3||$usuario->us_estado==0) && $usuario->us_fecha_baja!='0000-00-00 00:00:00'?fecha($usuario->us_fecha_baja):'---'?></td>
                    <td><?=dato_rango($usuario->us_rango, 'ru_nombre')?></td>
                    <td class="text-center"><img src="<?=_RAIZ_?>imagenes/<?=$estado_img?>.png" title="<?=$estado_txt?>" alt=""></td>
                    <td><?=u8d_(dato_taller('ta_nombre', $usuario->us_idtaller))?></td>
                </tr>
            <?php }
            } else {?>
                <tr><td colspan="6" class="text-center">NO HAY RESULTADOS</td></tr>
            <?php }?>
            </tbody>
        </table>
    </div>
<?php
$total_items=$total_filtrado;
$npaginas>1?include('includes/paginador.php'):'';
?>
</div>
