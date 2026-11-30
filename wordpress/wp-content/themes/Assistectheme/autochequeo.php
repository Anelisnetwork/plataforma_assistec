<?php
// Evitar el acceso directo al archivo por seguridad
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Asegurar el inicio de sesión
add_action('init', function() {
    if (!session_id()) {
        session_start();
    }
}, 1);

// 2. Evitar SPAM (Mismo ID)
add_filter( 'wpcf7_spam', function( $spam, $submission ) {
    $contact_form = $submission->get_contact_form();
    if ( $contact_form->id() == '82544' ) return false;
    return $spam;
}, 10, 2 );

// 3. Procesamiento y Cálculos
add_action( 'wpcf7_mail_sent', 'procesar_calculos_autochequeo' );

function procesar_calculos_autochequeo( $contact_form ) {
    if ( $contact_form->id() != '82544' ) return;

    $submission = WPCF7_Submission::get_instance();
    if ( $submission ) {
        $data = $submission->get_posted_data();
        $limpiar = function($val) { return (float) str_replace(',', '.', $val ?? 0); };

        // Variables Originales
        $pvp_mo          = $limpiar($data['tarifa-mano-obra']);
        $h_convenio      = 1770;
        $h_jornada       = $limpiar($data['horas-jornada'] ?? 0);
        $h_absentismo    = $limpiar($data['horas-absentismo'] ?? 0);
        $h_formacion     = $limpiar($data['horas-formacion'] ?? 0);
        $h_facturadas    = $limpiar($data['horas-facturadas']);
        $h_fichadas      = $limpiar($data['horas-fichadas-or'] ?? 0);
        $mo_facturada    = $limpiar($data['mo-facturada']);
        $piezas_fact     = $limpiar($data['piezas-facturadas']);
        $entradas        = $limpiar($data['entradas-taller']);
        $compras_rec     = $limpiar($data['compra-recambios']);
        $compras_cons    = $limpiar($data['compra-consumibles'] ?? 0);
        $compras_pint    = $limpiar($data['compra-pintura'] ?? 0);
        $costes_fijos    = $limpiar($data['costes-fijos']);
        $num_tecnicos    = $limpiar($data['num-tecnicos']);
        $num_no_tecnicos = $limpiar($data['num-no-tecnicos']);

        // Cálculos clave
        $total_personal = $num_tecnicos + $num_no_tecnicos;

        $eficacia       = ($num_tecnicos * $h_convenio > 0) ? ($h_facturadas / ($num_tecnicos * $h_convenio)) * 100 : 0;
        $relacion_prod  = ($total_personal > 0) ? ($num_tecnicos / $total_personal) * 100 : 0;
        $peso_mo        = ($mo_facturada + $piezas_fact > 0) ? ($mo_facturada / ($mo_facturada + $piezas_fact)) * 100 : 0;
        $margen_rep     = ($piezas_fact > 0) ? (($piezas_fact - $compras_rec) / $piezas_fact) * 100 : 0;

        $coste_mo_teorico = ($num_tecnicos * $h_convenio > 0) ? ($costes_fijos / ($num_tecnicos * $h_convenio)) : 0;
        $coste_mo_real    = ($h_facturadas > 0) ? ($costes_fijos / $h_facturadas) : 0;
        $rentabilidad_h   = $pvp_mo - $coste_mo_real;
        $ticket_medio     = ($entradas > 0) ? ($piezas_fact + $mo_facturada) / $entradas : 0;

        unset($_SESSION['informe_taller_v2']);

        // Guardamos todo de forma estructurada para el nuevo diseño
        $_SESSION['informe_taller_v2'] = [
            'indicadores' => [
                ['label' => 'Eficacia de taller', 'res' => $eficacia, 'opt' => 80],
                ['label' => 'Relación personal productivo taller', 'res' => $relacion_prod, 'opt' => 60],
                ['label' => 'Peso de la mano de obra sobre total facturado', 'res' => $peso_mo, 'opt' => 30],
                ['label' => 'Margen de la venta de repuestos', 'res' => $margen_rep, 'opt' => 30],
            ],
            'costes' => [
                ['label' => 'Coste mano de obra empresa teórico', 'val' => $coste_mo_teorico],
                ['label' => 'Coste mano de obra empresa Real', 'val' => $coste_mo_real],
                ['label' => 'Rentabilidad de la hora facturada', 'val' => $rentabilidad_h],
            ],
            'ticket' => $ticket_medio,
            'pvp_mo' => $pvp_mo,
            'datos_base' => [
                'Tarifa de Mano de Obra' => number_format($pvp_mo, 2, ',', '.') . ' €',
                'Horas convenio' => number_format($h_convenio, 0, ',', '.'),
                'Horas de la jornada' => number_format($h_jornada, 0, ',', '.'),
                'Horas de ausencia por absentismo' => number_format($h_absentismo, 0, ',', '.'),
                'Horas de formación personal productivo' => number_format($h_formacion, 0, ',', '.'),
                'Horas facturadas a clientes' => number_format($h_facturadas, 0, ',', '.'),
                'Horas fichadas en OR de clientes' => number_format($h_fichadas, 0, ',', '.'),
                '€ de mano de obra facturados a clientes' => number_format($mo_facturada, 2, ',', '.') . ' €',
                '€ de piezas facturados a clientes' => number_format($piezas_fact, 2, ',', '.') . ' €',
                'Nº de entradas a taller año' => number_format($entradas, 0, ',', '.'),
                '€ compra proveedores recambios' => number_format($compras_rec, 2, ',', '.') . ' €',
                '€ compra a proveedores consumibles' => number_format($compras_cons, 2, ',', '.') . ' €',
                '€ compra material pintura' => number_format($compras_pint, 2, ',', '.') . ' €',
                'Costes fijos empresa' => number_format($costes_fijos, 2, ',', '.') . ' €',
                'N.º de técnicos' => number_format($num_tecnicos, 0, ',', '.'),
                'N.º de personal no técnico' => number_format($num_no_tecnicos, 0, ',', '.'),
            ]
        ];
    }
}

// 4. Shortcode para pintar el informe corporativo
add_shortcode('ver_informe_taller', 'mostrar_tabla_resultados_corporativa');

function mostrar_tabla_resultados_corporativa() {
    if(!session_id()) session_start();
    $data = $_SESSION['informe_taller_v2'] ?? null;

    if (!$data) return "<p style='text-align:center; padding: 50px;'>No hay datos para mostrar. Rellena el formulario primero.</p>";

    // --- CONFIGURACIÓN DEL LOGOTIPO ---
    $url_logo = 'https://assistec.es/wp-content/uploads/2023/06/assistec_logo1.png';

    $current_user = wp_get_current_user();
    $taller_nombre = $current_user->exists() ? strtoupper($current_user->display_name) : 'INVITADO';
    $ano_actual = date('Y');

    $html = '<style id="estilos-informe-taller">
        .inf-container { width: 100%; max-width: 1200px; margin: 0 auto; color: #333; background: #fff; }
        .inf-top-wrapper { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid #ef7e1a; }
        .inf-logo img { max-height: 70px; width: auto; object-fit: contain; }
        .inf-header-info { text-align: right; }
        .inf-header-info div { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-bottom: 5px; font-weight: bold; font-size: 1.1em; }
        .inf-line { border-bottom: 2px solid #ccc; width: 220px; padding: 4px 10px; color: #000; background: #f9f9f9; text-align: left; }
        
        .inf-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .inf-table th, .inf-table td { border: 1px solid #ccc; padding: 10px 15px; text-align: left; }
        .inf-table th { background-color: #f4f4f4; font-weight: bold; }
        .inf-table th.center, .inf-table td.center { text-align: center; }
        
        .text-green { color: #198754; font-weight: bold; }
        .text-red { color: #dc3545; font-weight: bold; }
        
        .inf-flex-row { display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 20px; align-items: flex-start; }
        .inf-col-main { flex: 1; min-width: 300px; }
        
        .inf-pvp-box { border: 2px solid #333; min-width: 160px; text-align: center; background: #fff; }
        .inf-pvp-title { background: #f4f4f4; border-bottom: 1px solid #333; padding: 8px; font-weight: bold; }
        .inf-pvp-val { padding: 12px; font-size: 1.4em; font-weight: bold; color: #ef7e1a; }
        
        .inf-section-title { font-size: 1.3em; border-bottom: 3px solid #ef7e1a; padding-bottom: 6px; margin: 25px 0 15px 0; font-weight: bold; text-transform: uppercase;}
        
        .inf-advice-wrapper { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; border-radius: 8px; }
        .inf-advice-item { padding: 8px 12px; margin-bottom: 5px; border-radius: 4px; font-size: 0.95em; }
        .inf-advice-item.active { background-color: #fff; border-left: 5px solid #ef7e1a; box-shadow: 0 2px 4px rgba(0,0,0,0.05); color: #000; }
        .inf-advice-item.dimmed { opacity: 0.4; border-left: 5px solid transparent; }
        
        .inf-btn-print { background: #ef7e1a; color: #fff; border: none; padding: 12px 30px; font-size: 1.1em; border-radius: 5px; cursor: pointer; display: block; margin: 40px auto; text-transform: uppercase; font-weight: bold; }

        /* --- AJUSTES ESPECÍFICOS PARA IMPRESIÓN --- */
        @media print {
            body { font-size: 10pt !important; }
            .inf-container { max-width: 100% !important; }
            .inf-table th, .inf-table td { padding: 6px 10px !important; }
            .inf-top-wrapper { margin-bottom: 15px !important; padding-bottom: 10px !important; }
            .inf-advice-wrapper { padding: 10px !important; margin-bottom: 15px !important; }
            .inf-section-title.page-break { page-break-before: always !important; padding-top: 20px !important; }
            
            /* Forzar una sola columna para los datos facilitados al imprimir */
            .inf-datos-base-wrapper { display: block !important; }
            .inf-datos-base-wrapper .inf-table { width: 100% !important; margin-bottom: 0 !important; }
            .inf-datos-base-wrapper .inf-table:first-child { border-bottom: none !important; }
            
            .inf-btn-print { display: none !important; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>';

    $html .= '<div class="inf-container" id="area-impresion-taller">';

    // CABECERA
    $html .= '<div class="inf-top-wrapper">
                <div class="inf-logo"><img src="' . $url_logo . '" /></div>
                <div class="inf-header-info">
                    <div>TALLER: <div class="inf-line">'.$taller_nombre.'</div></div>
                    <div>Año: <div class="inf-line" style="width: 100px; text-align: center;">'.$ano_actual.'</div></div>
                </div>
              </div>';

    // TABLA 1: INDICADORES
    $html .= '<table class="inf-table">
                <thead>
                    <tr><th>Indicador</th><th class="center">Resultado</th><th class="center">Óptimo</th><th class="center">Desviación</th></tr>
                </thead>
                <tbody>';
    foreach ($data['indicadores'] as $ind) {
        $desv_val = $ind['res'] - $ind['opt'];
        $desv_str = ($desv_val > 0 ? '+' : '') . number_format($desv_val, 2, ',', '.') . '%';
        $desv_class = ($desv_val >= 0) ? 'text-green' : 'text-red';
        $html .= "<tr><td><strong>{$ind['label']}</strong></td><td class='center'>".number_format($ind['res'], 2, ',', '.')."%</td><td class='center'>".number_format($ind['opt'], 2, ',', '.')."%</td><td class='center {$desv_class}'>{$desv_str}</td></tr>";
    }
    $html .= '</tbody></table>';

    // BLOQUE FLEX: COSTES Y CAJA PVP
    $html .= '<div class="inf-flex-row"><div class="inf-col-main"><table class="inf-table" style="margin-bottom:0;"><tbody>';
    $coste_mo_real_num = 0;
    foreach ($data['costes'] as $coste) {
        if (strpos($coste['label'], 'Real') !== false) { $coste_mo_real_num = (float)$coste['val']; }
        $html .= "<tr><td><strong>{$coste['label']}</strong></td><td class='center' style='width: 140px;'>".number_format($coste['val'], 2, ',', '.')." €</td></tr>";
    }
    $html .= '</tbody></table></div>';
    $html .= '<div class="inf-pvp-box"><div class="inf-pvp-title">PVP MO</div><div class="inf-pvp-val">'.number_format($data['pvp_mo'], 2, ',', '.').' €</div></div></div>';

    // DIAGNÓSTICO
    // 1. Extraemos la Rentabilidad real y el PVP
    $rentabilidad_h_num = 0;
    foreach ($data['costes'] as $coste) {
        if (strpos($coste['label'], 'Rentabilidad') !== false) { 
            $rentabilidad_h_num = (float)$coste['val']; 
        }
    }
    $pvp_mo_num = (float)$data['pvp_mo'];

    $html .= '<div class="inf-advice-wrapper">
                <div class="inf-advice-title" style="font-size:1em; margin-bottom:8px;">Diagnóstico de tu Coste Hora</div>';

    if ($rentabilidad_h_num < 0) {
        // ESCENARIO NEGATIVO (Pérdidas en Rentabilidad)
        // Matemáticamente, si pierdes 5€ (-5), es > -10. Si pierdes 20€ (-20), es < -18.
        $clase_1 = ($rentabilidad_h_num > -10) ? 'active' : 'dimmed';
        $clase_2 = ($rentabilidad_h_num <= -10 && $rentabilidad_h_num >= -18) ? 'active' : 'dimmed';
        $clase_3 = ($rentabilidad_h_num < -18) ? 'active' : 'dimmed';

        $html .= '
            <div class="inf-advice-item '.$clase_1.'"><strong>&gt; -10€:</strong> Mano de obra deficitaria pero se puede compensar con margen de recambio. Revisa tu productividad.</div>
            <div class="inf-advice-item '.$clase_2.'"><strong>De -10€ a -18€:</strong> Necesario crecer en productividad, riesgo de pérdida de margen del recambio, revisar tarifas y procesos.</div>
            <div class="inf-advice-item '.$clase_3.'"><strong>&lt; -18€:</strong> Problema severo de rentabilidad, revisar con urgencia productividad, tarifas y procesos operativos.</div>
        ';
    } else {
        // ESCENARIO POSITIVO (Beneficio en Rentabilidad)
        $margen_beneficio = ($pvp_mo_num > 0) ? ($rentabilidad_h_num / $pvp_mo_num) * 100 : 0;
        
        // Estilos dinámicos: Verde si es óptimo (>=25%), naranja si es mejorable
        $color_margen = ($margen_beneficio >= 25) ? '#198754' : '#ef7e1a';
        $texto_optimo = ($margen_beneficio >= 25) ? '¡Excelente! Superas el margen óptimo recomendado del 25%.' : 'El margen óptimo recomendado es del 25%.';

        $html .= '
            <div class="inf-advice-item active" style="border-left-color: '.$color_margen.';">
                <span style="font-size: 1.05em; font-weight: bold;">¡Resultado positivo en Mano de Obra!</span><br>
                Obtienes una rentabilidad de <strong>' . number_format($rentabilidad_h_num, 2, ',', '.') . ' €</strong>.<br>
                Esto supone un margen de beneficio del <strong style="color: '.$color_margen.';">' . number_format($margen_beneficio, 2, ',', '.') . '%</strong> <em>(' . number_format($rentabilidad_h_num, 2, ',', '.') . '€ / ' . number_format($pvp_mo_num, 2, ',', '.') . '€ PVP MO)</em>.<br>
                <div style="margin-top: 5px; font-size: 0.9em; color: #555;"> Comparativa: ' . $texto_optimo . '</div>
            </div>
        ';
    }

    $html .= '</div>';

    // TICKET MEDIO
    $html .= '<table class="inf-table" style="max-width: 450px;"><tbody><tr><td><strong>Ticket medio taller</strong></td><td class="center" style="width: 140px;">'.number_format($data['ticket'], 2, ',', '.').' €</td></tr></tbody></table>';

    // TABLA 2: DATOS FACILITADOS (CON SALTO DE PÁGINA)
    $html .= '<div class="inf-section-title page-break">Datos Facilitados (Base de cálculo)</div>';
    $html .= '<div class="inf-flex-row inf-datos-base-wrapper" style="margin:0; gap:0;">';

    $mitad = ceil(count($data['datos_base']) / 2);
    $contador = 0;

    // NÓTESE: Añadido 'table-layout: fixed;' para forzar el ancho
    $html .= '<table class="inf-table" style="flex:1; margin:0; border-right:none; table-layout: fixed;"><tbody>';
    foreach ($data['datos_base'] as $label => $val) {
        if ($contador == $mitad) {
            // NÓTESE: También añadido aquí en la segunda mitad de la tabla
            $html .= '</tbody></table><table class="inf-table" style="flex:1; margin:0; border-left:none; table-layout: fixed;"><tbody>';
        }

        // NÓTESE: Forzamos el ancho a 75% para la etiqueta y 25% para el valor
        $html .= "<tr>
                    <td style='background:#fdfdfd; font-size:0.9em; width: 75%;'>{$label}</td>
                    <td class='center' style='font-size:0.9em; width: 25%; word-wrap: break-word;'><strong>{$val}</strong></td>
                  </tr>";
        $contador++;
    }
    $html .= '</tbody></table></div>';

    $html .= '<button class="inf-btn-print" onclick="imprimirInformeLimpio()">Imprimir / Guardar en PDF</button></div>';

    // SCRIPT IMPRESIÓN CON INYECCIÓN DE FUENTES WEB
    $html .= '<script>
    function imprimirInformeLimpio() {
        var contenedor = document.getElementById("area-impresion-taller");
        var contenido = contenedor.innerHTML;
        var estilos = document.getElementById("estilos-informe-taller").innerHTML;
        
        var fuenteWeb = window.getComputedStyle(contenedor).fontFamily;
        var fuentesExtrayendo = "";
        var links = document.querySelectorAll("link[rel=\'stylesheet\']");
        for (var i = 0; i < links.length; i++) {
            if (links[i].href.indexOf("fonts") > -1 || links[i].href.indexOf("et-builder") > -1) {
                fuentesExtrayendo += links[i].outerHTML;
            }
        }
        var styles = document.querySelectorAll("style");
        for (var j = 0; j < styles.length; j++) {
            if (styles[j].id.indexOf("fonts") > -1 || styles[j].innerHTML.indexOf("@font-face") > -1) {
                fuentesExtrayendo += styles[j].outerHTML;
            }
        }
        
        var ventanaImpresion = window.open("", "_blank", "width=1000,height=900");
        ventanaImpresion.document.write("<html><head><title>Informe Técnico</title>");
        ventanaImpresion.document.write(fuentesExtrayendo);
        ventanaImpresion.document.write("<style>" + estilos + "</style>");
        ventanaImpresion.document.write("<style>body { padding:30px; font-family: " + fuenteWeb + " !important; }</style>");
        ventanaImpresion.document.write("</head><body>");
        ventanaImpresion.document.write(contenido);
        ventanaImpresion.document.write("</body></html>");
        ventanaImpresion.document.close();
        
        setTimeout(function() {
            ventanaImpresion.focus();
            ventanaImpresion.print();
            ventanaImpresion.close(); 
        }, 1000);
    }
    </script>';

    return $html;
}