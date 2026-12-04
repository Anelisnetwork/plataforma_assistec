<div id="conttalleres" class="w-100">
    <form action="<?=_RAIZ_?>descarga_excel/" method="post" name="excel_taller" id="excel_taller"></form>
    <form method="post" name="busq_taller" id="busq_taller" class="d-flex flex-column gap-2 mb-3">
        <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2">
            <input type="text" class="form-control form-control-sm" name="tall_busq" id="tall_busq" value="<?=isset($_SESSION['tall_busq'])?u8d_($_SESSION['tall_busq']):''?>" placeholder="Indique el dato a buscar (Nombre, CIF, provincia...)" />
            <select name="tall_tipo" id="tall_tipo" class="form-select form-select-sm" style="max-width:220px">
                <option value="99"<?=!isset($_SESSION['tall_tipo'])||$_SESSION['tall_tipo']=='99'?' selected="selected"':''?>>Todos</option>
                <option value="1"<?=isset($_SESSION['tall_tipo'])&&$_SESSION['tall_tipo']=='1'?' selected="selected"':''?>>Taller independiente</option>
                <option value="2"<?=isset($_SESSION['tall_tipo'])&&$_SESSION['tall_tipo']=='2'?' selected="selected"':''?>>Red de talleres</option>
            </select>
            <input type="submit" class="btn btn-sm btn-secondary" value="Buscar" />
        </div>
        <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2">
            <select name="tall_nodatos" id="tall_nodatos" class="form-select form-select-sm" style="max-width:240px" onchange="carga_datos(this.value)">
                <option value="99"<?=!isset($_SESSION['tall_bsqdat'])||$_SESSION['tall_bsqdat']=='99'?' selected="selected"':''?>>Todos</option>
                <option value="0"<?=isset($_SESSION['tall_bsqdat'])&&$_SESSION['tall_bsqdat']=='0'?' selected="selected"':''?>>No han cargado datos en</option>
                <option value="1"<?=isset($_SESSION['tall_bsqdat'])&&$_SESSION['tall_bsqdat']=='1'?' selected="selected"':''?>>S&iacute; han cargado datos en</option>
            </select>
            <select name="tall_mes" id="tall_mes" class="form-select form-select-sm" style="max-width:160px; display:<?=!isset($_SESSION['tall_bsqdat'])||$_SESSION['tall_bsqdat']=='99'?'none':'block'?>">
                <?php foreach($l_meses as $mes){?>
                    <option value="<?=conceros($mes->m_idmes,2)?>"<?=isset($_SESSION['tall_mes'])&&$_SESSION['tall_mes']==conceros($mes->m_idmes,2)?' selected="selected"':''?>><?=$mes->m_nombre?></option>
                <?php }?>
            </select>
            <select name="tall_anho" id="tall_anho" class="form-select form-select-sm" style="max-width:120px; display:<?=!isset($_SESSION['tall_bsqdat'])||$_SESSION['tall_bsqdat']=='99'?'none':'block'?>">
                <?php for($an='2018';$an<=date('Y');$an++){?>
                    <option value="<?=$an?>"<?=isset($_SESSION['tall_anho'])&&$_SESSION['tall_anho']==$an?' selected="selected"':''?>><?=$an?></option>
                <?php }?>
            </select>
            <input type="submit" class="btn btn-sm btn-outline-secondary" value="Descargar" form="excel_taller" />
            <input type="hidden" form="excel_taller" name="tipo_archivo" id="tipo_archivo" value="listado_excel_talleres" />
        </div>
    </form>

    <div class="table-responsive w-100">
        <table class="table table-sm table-striped table-bordered align-middle">
            <thead>
                <tr>
                    <th></th>
                    <th>Nombre</th>
                    <th>Contacto</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Matriz</th>
                    <th></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if(count($talleres)>0){
                foreach($talleres as $taller){
                    $nombre=u8d_($taller->ta_nombre);
                    $contacto=u8d_($taller->ta_contacto);
                    $correo=$taller->ta_email;
                    $ultacceso=$taller->ta_ultacceso;
                    $matriz=$taller->ta_idtipo==2?'---':u8d_(dato_taller('ta_nombre', $taller->ta_idparent));
                    $red=$taller->ta_idtipo==2?1:0;
            ?>
                <tr>
                    <td class="text-center"><?php if($red==1){?><img src="<?=_RAIZ_?>imagenes/red.png" title="Red de talleres / distribución" alt=""><?php }?></td>
                    <td title="<?=$nombre?>"><?=$nombre?></td>
                    <td title="<?=$contacto?>"><?=$contacto?></td>
                    <td><?=$taller->ta_telefono1?></td>
                    <td title="<?=$correo?>"><?=$correo?></td>
                    <td title="<?=$matriz?>"><?=$matriz?></td>
                    <td class="text-center"><img class="icon-theme-adaptive" src="<?=_RAIZ_?>imagenes/clock_<?=$ultacceso==''?'no':'si'?>.png" title="<?=$ultacceso==''?'No hay registro de acceso':'Último acceso: '.fechahora_esp($ultacceso)?>" alt=""></td>
                    <td class="text-center"><a href="<?=_RAIZ_.$m.'/editar_taller/'.$taller->ta_idtaller.'/'?>"><img class="icon-theme-adaptive" src="<?=_RAIZ_?>imagenes/editar.png" title="Editar taller" alt=""></a></td>
                </tr>
            <?php }
            } else {?>
                <tr><td colspan="8" class="text-center fw-bold" style="color:#C30">NO HAY RESULTADOS</td></tr>
            <?php }?>
            </tbody>
        </table>
    </div>
<?php
$total_items=$total_filtrado;
$npaginas>1?include('includes/paginador.php'):'';
?>
</div>
