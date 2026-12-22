<?php
// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) exit;
// Sincronización corporativa Red/Taller (token/acceso Club) — antes del inyector wpsl
require_once get_stylesheet_directory() . '/integracion-red-corporativa.php';
// Incluir lógica de webhook de membresías + inyección de token al cuadro de mando
require_once get_stylesheet_directory() . '/integracion-cuadro-de-mando.php';
// Facturación WooCommerce de socios Club hacia la plataforma
require_once get_stylesheet_directory() . '/integracion-facturacion-club.php';
// Super-Admin plataforma: rol, menú y SSO /wpsl/
require_once get_stylesheet_directory() . '/integracion-admin-plataforma.php';
// Importación masiva de talleres CSV + correo de acceso Assistec (importación y alta manual)
require_once get_stylesheet_directory() . '/importacion-talleres-csv.php';
// Lote por URL de correo de acceso para una Red (tarea Plesk, sin WP-Cron)
require_once get_stylesheet_directory() . '/correo-acceso-cron.php';
// Landing comercial del Club Re-Evolution
require_once get_stylesheet_directory() . '/includes/club-re-evolution-landing.php';

// BEGIN ENQUEUE PARENT ACTION
// AUTO GENERATED - Do not modify or remove comment markers above or below:

if ( !function_exists( 'chld_thm_cfg_locale_css' ) ):
    function chld_thm_cfg_locale_css( $uri ){
        if ( empty( $uri ) && is_rtl() && file_exists( get_template_directory() . '/rtl.css' ) )
            $uri = get_template_directory_uri() . '/rtl.css';
        return $uri;
    }
endif;
add_filter( 'locale_stylesheet_uri', 'chld_thm_cfg_locale_css' );
         
if ( !function_exists( 'child_theme_configurator_css' ) ):
    function child_theme_configurator_css() {
        wp_enqueue_style( 'chld_thm_cfg_separate', trailingslashit( get_stylesheet_directory_uri() ) . 'ctc-style.css', array( 'magnific-popup' ) );
    }
endif;
add_action( 'wp_enqueue_scripts', 'child_theme_configurator_css', 99999998 );

// END ENQUEUE PARENT ACTION
// 
// // Control de visibilidad para elementos Divi según membresía
add_action( 'wp_head', 'ocultar_elementos_divi_sin_membresia' );

function ocultar_elementos_divi_sin_membresia() {
    // 1. Si estás usando el constructor visual de Divi, detenemos el código 
    // para que el botón no te desaparezca a ti mientras diseñas.
    if ( isset( $_GET['et_fb'] ) || is_admin() ) {
        return;
    }

    // 2. Membresía Club / Red-Taller corporativo / admin de plataforma
    $uid = get_current_user_id();
    $tiene_acceso = false;
    if ( is_user_logged_in() ) {
        if ( function_exists( 'assistec_usuario_es_admin_plataforma' ) && assistec_usuario_es_admin_plataforma( $uid ) ) {
            $tiene_acceso = true;
        } elseif ( function_exists( 'assistec_usuario_tiene_acceso_club' ) ) {
            $tiene_acceso = assistec_usuario_tiene_acceso_club( $uid );
        }
    }

    // 3. Si no tiene acceso, inyectamos un CSS que hace desaparecer el botón
    if ( ! $tiene_acceso ) {
        echo '<style>.solo-miembros-activos { display: none !important; }</style>';
    }
}

/**
 * Evita que se añada más de una suscripción al carrito o si ya tiene una activa
 */
add_filter( 'woocommerce_add_to_cart_validation', 'validar_suscripcion_unica', 10, 2 );

function validar_suscripcion_unica( $passed, $product_id ) {
    
    // --- NUEVA EXCEPCIÓN PARA RENOVACIONES Y PAGOS FALLIDOS ---
    // Si el usuario está en la página de pago de un pedido existente o renovando, le dejamos pasar directamente.
    if ( isset( $_GET['pay_for_order'] ) || ( function_exists('wcs_cart_contains_renewal') && wcs_cart_contains_renewal() ) ) {
        return $passed;
    }

    // 1. Verificar si el producto es una suscripción
    $product = wc_get_product( $product_id );
    if ( ! $product || ! $product->is_type( array( 'subscription', 'variable-subscription', 'subscription_variation' ) ) ) {
        return $passed;
    }

    // 2. Verificar si el usuario ya tiene una suscripción activa o en espera
    if ( is_user_logged_in() && function_exists( 'wcs_user_has_subscription' ) ) {
        if ( wcs_user_has_subscription( get_current_user_id(), '', array( 'active', 'on-hold' ) ) ) {
            wc_add_notice( 'Ya tienes una suscripción activa y no puedes adquirir otra.', 'error' );
            return false;
        }
    }

    // 3. Verificar si ya hay una suscripción en el carrito
    if ( ! WC()->cart->is_empty() ) {
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            $cart_product = $cart_item['data'];
            if ( $cart_product->is_type( array( 'subscription', 'variable-subscription', 'subscription_variation' ) ) ) {
                wc_add_notice( 'Solo puedes tener una suscripción en el carrito.', 'error' );
                return false;
            }
        }
    }

    return $passed;
}

add_filter( 'woocommerce_email_footer_text', 'agregar_variable_ano_correos_woo' );

function agregar_variable_ano_correos_woo( $texto_pie ) {
    // Reemplaza la etiqueta {year} por el año actual
    return str_replace( '{year}', date( 'Y' ), $texto_pie );
}

// Formulario de checkout, cambio de etiquetas y orden

add_filter( 'woocommerce_checkout_fields' , 'personalizar_campos_checkout_b2b' );

function personalizar_campos_checkout_b2b( $fields ) {
    
    // 1. "Nombre de la empresa" -> "Denominación social" y OBLIGATORIO
    $fields['billing']['billing_company']['label'] = 'Denominación social';
    $fields['billing']['billing_company']['required'] = true;
    
    // 2. "Dirección de la calle" -> "Domicilio social"
    $fields['billing']['billing_address_1']['label'] = 'Domicilio social';

    return $fields;
}
add_filter( 'woocommerce_default_address_fields' , 'personalizar_etiqueta_direccion_b2b' );

function personalizar_etiqueta_direccion_b2b( $address_fields ) {
    
    // 1. Cambiamos la etiqueta visible
    $address_fields['address_1']['label'] = 'Domicilio social';
    
    // 2. Opcional pero recomendado: Cambiamos también el texto gris de fondo (placeholder)
    // En tu HTML actual dice "Nombre de la calle y número de la casa", lo adaptamos:
    $address_fields['address_1']['placeholder'] = 'Ej: Polígono Industrial, Nave 4';
	$address_fields['address_2']['placeholder'] = 'Ej: Oficina 2, puerta B';
    
    return $address_fields;
}

// Añadir campo de NIF/CIF
add_filter( 'woocommerce_billing_fields', 'anadir_campo_nif_checkout' );

function anadir_campo_nif_checkout( $fields ) {
    $fields['billing_nif'] = array(
        'label'       => 'NIF / CIF / NIE',
        'placeholder' => 'Ej: 12345678Z',
        'required'    => true, // Lo ponemos obligatorio para que Holded no falle
        'class'       => array( 'form-row-wide' ),
        'clear'       => true,
        'priority'    => 35, // Esto lo coloca justo debajo del Nombre de la Empresa
    );
    return $fields;
}

// Para asegurarnos de que el NIF se guarda y se muestra en la página de pedido del panel de control
add_action( 'woocommerce_admin_order_data_after_billing_address', 'mostrar_nif_en_admin_pedido', 10, 1 );

function mostrar_nif_en_admin_pedido( $order ) {
    $nif = $order->get_meta( '_billing_nif' );
    if ( ! empty( $nif ) ) {
        echo '<p><strong>NIF/CIF/NIE:</strong> ' . esc_html( $nif ) . '</p>';
    }
}

// Vamos a hacer una pequeña validación y obligar a que el usuario introduzca al menos 9 caracteres en ese campo del NIF para evitar que pongan letras al azar y Holded rechace la factura
add_action( 'woocommerce_after_checkout_validation', 'validar_longitud_nif_checkout', 10, 2 );

function validar_longitud_nif_checkout( $data, $errors ) {
    // Comprobamos si el usuario ha enviado el campo del NIF
    if ( isset( $_POST['billing_nif'] ) && ! empty( $_POST['billing_nif'] ) ) {
        
        // 1. Limpiamos el texto introducido (quitamos espacios al principio, final y posibles guiones)
        $nif = sanitize_text_field( $_POST['billing_nif'] );
        $nif_limpio = str_replace( array( ' ', '-', '.' ), '', $nif );

        // 2. Comprobamos la longitud exacta/mínima (los NIF/CIF españoles tienen 9 caracteres)
        if ( strlen( $nif_limpio ) < 9 ) {
            // 3. Si tiene menos de 9, lanzamos un error nativo que bloqueará el pago y mostrará este mensaje en rojo
            $errors->add( 'nif_error', '<strong>Atención:</strong> El NIF / CIF / NIE introducido no parece válido. Debe contener al menos 9 caracteres.' );
        }
    }
}


// Cargar módulo de autochequeo de taller
require_once get_stylesheet_directory() . '/autochequeo.php';

require_once get_stylesheet_directory() . '/campos-red-talleres.php';

// Carga de Chatbot N8N - Jose 06/03/26
function cargar_assets_por_ip() {

    // No cargar en admin
    if (is_admin()) {
        return;
    }

    $ips_permitidas = array(
        '185.73.171.208',
		'89.131.66.1',// Jose
        '91.242.149.68',//Gerardo
        '91.243.132.83',// Sergi
        '185.73.171.0/24',//Sergi
        '185.73.168.53',//Sergi
		'162.120.188.217',
		'72.14.201.123',
		'79.116.233.179',
		'139.47.16.61'
    );

    $ip_usuario = $_SERVER['REMOTE_ADDR'];

    /*if (!in_array($ip_usuario, $ips_permitidas)) {
        return;
    }*/

    $css_file = get_stylesheet_directory() . '/css/chat.css';
    $js_file  = get_stylesheet_directory() . '/js/chat.js';

    $css_version = file_exists($css_file) ? filemtime($css_file) : '1.0';
    $js_version  = file_exists($js_file) ? filemtime($js_file) : '1.0';

    wp_enqueue_style(
        'mi-css-ip',
        get_stylesheet_directory_uri() . '/css/chat.css',
        array(),
        $css_version
    );

    wp_enqueue_script(
        'mi-js-ip',
        get_stylesheet_directory_uri() . '/js/chat.js',
        array('jquery'),
        $js_version,
        true
    );
}

add_action('wp_enqueue_scripts', 'cargar_assets_por_ip');


// Modificar los enlaces del blog Divi para el CPT "procesos_de_trabajo"
add_action( 'wp_footer', 'personalizar_enlaces_procesos_divi' );

function personalizar_enlaces_procesos_divi() {
    // Si estamos en el panel de admin o en el constructor de Divi, no ejecutamos esto
    if ( is_admin() || isset( $_GET['et_fb'] ) ) {
        return;
    }

    // 1. Buscamos todos los procesos de trabajo y sus enlaces
    $args = array(
        'post_type'      => 'procesos_de_trabajo',
        'posts_per_page' => -1,
        'fields'         => 'ids' // Solo pedimos los IDs para que la consulta vuele
    );
    $procesos = get_posts( $args );
    $diccionario_enlaces = array();

    // 2. Creamos un diccionario: array( 'post-82723' => 'https://destino.com', ... )
    foreach ( $procesos as $post_id ) {
        $url = get_post_meta( $post_id, 'procesos-enlace', true );
        $diccionario_enlaces['post-' . $post_id] = ! empty( $url ) ? esc_url( $url ) : '';
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Pasamos nuestro diccionario de PHP a Javascript
        var urlsProcesos = <?php echo json_encode( $diccionario_enlaces ); ?>;

        function actualizarEnlacesProcesos() {
            // Apuntamos exclusivamente a tu módulo (gracias a la clase que le pusiste)
            $('.blog-cuatro-columnas article.procesos_de_trabajo').each(function() {
                var article = $(this);
                
                // Si ya procesamos este artículo, lo saltamos
                if (article.hasClass('enlaces-listos')) return;
                
                var clases = article.attr('class').split(' ');
                var idClase = '';

                // Buscamos la clase que empieza por "post-"
                $.each(clases, function(index, clase) {
                    if (clase.indexOf('post-') === 0) {
                        idClase = clase;
                    }
                });

                if (idClase !== '' && urlsProcesos[idClase] !== undefined) {
                    var urlDestino = urlsProcesos[idClase];
                    var enlaces = article.find('a'); // Selecciona la foto y el título

                    if (urlDestino !== '') {
                        // SI HAY URL: Cambiamos el destino y forzamos apertura en pestaña nueva
                        enlaces.attr('href', urlDestino).attr('target', '_blank');
                    } else {
                        // SI ESTÁ VACÍO: Matamos el enlace. Le quitamos el cursor de la "manita" y lo hacemos inclicable.
                        enlaces.removeAttr('href').css({
                            'cursor': 'default',
                            'pointer-events': 'none',
                            'color': 'inherit'
                        });
                    }
                }
                // Marcamos como procesado
                article.addClass('enlaces-listos');
            });
        }

        // Ejecutamos nada más cargar la página
        actualizarEnlacesProcesos();

        // Si usas la paginación AJAX de Divi (botón de "Entradas antiguas"), 
        // este código detecta que cargan nuevos artículos y los procesa también.
        $(document).ajaxComplete(function() {
            setTimeout(actualizarEnlacesProcesos, 300); 
        });
    });
    </script>
    <?php
}

// Redirigir la ficha individual de Procesos de Trabajo a la lista principal
add_action( 'template_redirect', 'redireccionar_fichas_procesos_divi' );

function redireccionar_fichas_procesos_divi() {
    // Comprobamos si el visitante está intentando cargar la vista individual del CPT
    if ( is_singular( 'procesos_de_trabajo' ) ) {
        
        // AQUÍ PON LA URL REAL DE LA PÁGINA DONDE TIENES LA REJILLA DE DIVI
        $url_lista_procesos = home_url( '/club-re-evolution/procesos-de-trabajo/' ); 
        
        // Hacemos una redirección 301 (Permanente), que además es lo mejor para el SEO
        wp_safe_redirect( $url_lista_procesos, 301 );
        exit;
    }
}

// Redirigir contenido del Club Re-Evolution (Override a WC Memberships)
add_action( 'wp', 'redireccionar_club_sin_suscripcion', 1 );

function redireccionar_club_sin_suscripcion() {
    // 1. Limpiamos la URL para quedarnos solo con la ruta exacta
    $uri_actual = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
    
    // SEGURO ANTI-BUCLES: Si ya está en la página del producto, detenemos el código.
    if ( strpos( $uri_actual, '/producto/suscripcion-club-re-evolution' ) !== false ) {
        return;
    }
    
    // 2. Comprobamos si la ruta EMPIEZA por el directorio del club
    if ( strpos( $uri_actual, '/club-re-evolution/' ) === 0 ) {
        // 3. Membresía Club O Red/Taller bajo Red Activa (token corporativo vigente)
        $tiene_acceso = is_user_logged_in() && function_exists( 'assistec_usuario_tiene_acceso_club' )
            ? assistec_usuario_tiene_acceso_club( get_current_user_id() )
            : false;

        // 4. Si no tiene acceso, lo mandamos directo a comprar
        if ( ! $tiene_acceso ) {
            $url_producto = home_url( '/producto/suscripcion-club-re-evolution/' );
            
            // Usamos 302 (Temporal)
            wp_safe_redirect( $url_producto, 302 );
            exit;
        }
    }
}

// Interceptar y autocompletar pedidos virtuales/suscripciones
add_action( 'woocommerce_order_status_processing', 'assistec_forzar_completado_suscripciones', 99, 2 );

function assistec_forzar_completado_suscripciones( $order_id, $order ) {
    if ( ! $order_id ) return;

    $todas_virtuales = true;

    // Comprobamos si todos los productos del carrito son virtuales
    foreach ( $order->get_items() as $item ) {
        $product = $item->get_product();
        if ( $product && ! $product->is_virtual() ) {
            $todas_virtuales = false;
            break;
        }
    }

    // Si todo es virtual (como tu suscripción), forzamos el completado
    if ( $todas_virtuales ) {
        $order->update_status( 'completed', 'Autocompletado forzado por código para enviar a Holded.' );
    }
}

// 1. Mostrar la caja naranja si el producto específico está Agotado
add_action( 'woocommerce_single_product_summary', 'assistec_caja_proximamente_agotado', 31 );
function assistec_caja_proximamente_agotado() {
    global $product;
    
    // ID de la suscripción
    $productos_proximamente = array( 71378 ); 

    // Verificamos si es el producto correcto Y si NO tiene stock ("Agotado")
    if ( in_array( $product->get_id(), $productos_proximamente ) && ! $product->is_in_stock() ) {
        echo '<div style="background-color: #ef7e1a; color: #ffffff; padding: 12px 20px; text-align: center; font-size: 1.1em; font-weight: bold; border-radius: 5px; margin: 20px 0;">
                Disponible próximamente
              </div>';
    }
}

// 2. Ocultar el texto por defecto de "Agotado" para que no salgan los dos avisos
add_filter( 'woocommerce_get_availability', 'assistec_ocultar_texto_agotado', 10, 2 );
function assistec_ocultar_texto_agotado( $availability, $product ) {
    // ID de la suscripción
    $productos_proximamente = array( 71378 ); 

    if ( in_array( $product->get_id(), $productos_proximamente ) && ! $product->is_in_stock() ) {
        // Vaciamos el texto estándar de WooCommerce
        $availability['availability'] = ''; 
    }
    return $availability;
}

add_filter( 'woocommerce_account_menu_items', 'assistec_personalizar_menu_mi_cuenta', 9999 );

function assistec_personalizar_menu_mi_cuenta( $items ) {
    
    // Al ejecutarse con prioridad 9999, este array será el definitivo y anulará lo que hagan otros plugins.
    $menu_personalizado = array(
        'dashboard'       => 'Escritorio',
        'orders'          => 'Pedidos',
        'subscriptions'   => 'Suscripción',
        'edit-account'    => 'Datos de la cuenta',
        
        // Si QUERÍAS OCULTARLO, déjalo comentado así:
        // 'members-area'    => 'Mi Membresía', 
        
        // Si QUERÍAS MOSTRARLO EN ESPAÑOL, quítale las dos barras (//) del principio a la línea de arriba.
        
        'payment-methods' => 'Métodos de pago',
        'customer-logout' => 'Salir',
    );

    return $menu_personalizado;
}

// Inyectar botones de pago y acceso a cuenta en correos de renovación fallida
add_action( 'woocommerce_email_after_order_table', 'assistec_enlaces_correo_pago_fallido', 10, 4 );

function assistec_enlaces_correo_pago_fallido( $order, $sent_to_admin, $plain_text, $email ) {
    
    // 1. Filtro de seguridad: Solo correos para clientes y validando que exista el pedido
    if ( $sent_to_admin || ! is_a( $order, 'WC_Order' ) ) {
        return;
    }

    // 2. Definimos en qué correos exactos queremos que salga esta caja
    // 'customer_renewal_invoice' = Factura de renovación (manual o fallida automática)
    // 'customer_failed_order' = Pedido fallido estándar
    $correos_objetivo = array( 'customer_renewal_invoice', 'customer_failed_order' );

    // 3. Si el correo actual coincide con nuestros objetivos, pintamos la caja
    if ( in_array( $email->id, $correos_objetivo ) ) {
        
        // Obtenemos las URLs mágicas de WooCommerce
        $url_pago = $order->get_checkout_payment_url();
        $url_cuenta = wc_get_page_permalink( 'myaccount' );

        // Construimos el HTML inyectado (estilos en línea obligatorios para gestores de correo)
        echo '<div style="margin: 30px 0; padding: 20px; background-color: #f9f9f9; border-left: 4px solid #ef7e1a; border-radius: 3px;">';
            echo '<p style="margin: 0 0 10px 0; font-size: 16px;"><strong>¿Quieres poner al día tu suscripción?</strong></p>';
            echo '<p style="margin: 0 0 20px 0; font-size: 14px; color: #555;">Puedes reintentar el pago directamente de forma segura o acceder a tu área de cliente.</p>';
            
            // Botón principal de Pagar Ahora (Naranja)
            echo '<a href="' . esc_url( $url_pago ) . '" style="background-color: #ef7e1a; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; margin-right: 15px; margin-bottom: 10px;">Pagar ahora</a>';
            
            // Enlace secundario a Mi Cuenta
            echo '<a href="' . esc_url( $url_cuenta ) . '" style="color: #ef7e1a; text-decoration: underline; font-weight: bold; display: inline-block; font-size: 14px;">Ir a mi panel de control</a>';
        echo '</div>';
    }
}


// Cambiar enlaces del loop de GTI Academy para abrir videos en ventana nueva (Versión Divi Machine)
add_action( 'wp_footer', 'assistec_enlaces_gti_academy' );

function assistec_enlaces_gti_academy() {
    if ( is_admin() || isset( $_GET['et_fb'] ) ) {
        return;
    }

    $uri_actual = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
    if ( strpos( $uri_actual, '/club-re-evolution/gti-academy' ) === false ) {
        return;
    }

    $args = array(
        'post_type'      => 'gti_academy',
        'posts_per_page' => -1,
        'fields'         => 'ids'
    );
    $posts_gti = get_posts( $args );
    $diccionario_videos = array();

    foreach ( $posts_gti as $post_id ) {
        $url_video = get_post_meta( $post_id, 'video', true );
        $diccionario_videos['post-' . $post_id] = ! empty( $url_video ) ? esc_url( $url_video ) : '';
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        var urlsVideo = <?php echo json_encode( $diccionario_videos ); ?>;

        function actualizarEnlacesGTI() {
            // 1. Buscamos exactamente los items de la rejilla de gti_academy
            $('.dmach-grid-item[data-posttype="gti_academy"]').each(function() {
                var card = $(this);
                
                if (card.hasClass('enlaces-listos-gti')) return;
                
                // 2. Extraemos el ID directamente del atributo data-id (ej: 82989)
                var postId = card.attr('data-id');
                var urlDestino = urlsVideo['post-' + postId];
                
                // 3. Apuntamos al contenedor que hace el plugin clickable
                var linkWrapper = card.find('.bc-link-whole-grid-card');

                if (urlDestino && urlDestino !== '') {
                    // Le quitamos la clase al plugin para que no secuestre el clic
                    linkWrapper.removeClass('bc-link-whole-grid-card');
                    
                    // Le damos estilo de puntero para que parezca un enlace
                    linkWrapper.css('cursor', 'pointer');
                    
                    // Le inyectamos nuestro propio evento de clic forzando pestaña nueva
                    linkWrapper.on('click', function(e) {
                        e.preventDefault();
                        window.open(urlDestino, '_blank');
                    });
                } else {
                    // Si no hay vídeo, matamos el clic del todo
                    linkWrapper.removeClass('bc-link-whole-grid-card');
                    linkWrapper.css('cursor', 'default');
                }
                
                card.addClass('enlaces-listos-gti');
            });
        }

        actualizarEnlacesGTI();

        $(document).ajaxComplete(function() {
            setTimeout(actualizarEnlacesGTI, 300); 
        });
    });
    </script>
    <?php
}

// Redirigir la vista individual de GTI Academy al video externo
add_action( 'template_redirect', 'assistec_redireccion_singular_gti' );

function assistec_redireccion_singular_gti() {
    // Si intentan entrar a la ficha sola de un post de GTI Academy...
    if ( is_singular( 'gti_academy' ) ) {
        
        $url_video = get_post_meta( get_the_ID(), 'video', true );
        
        if ( ! empty( $url_video ) ) {
            // Redirigimos directamente al vídeo (301 Permanente)
            wp_safe_redirect( esc_url( $url_video ), 301 );
        } else {
            // Si por algún motivo ese post no tiene vídeo, lo devolvemos al listado principal
            wp_safe_redirect( home_url( '/club-re-evolution/gti-academy/' ), 301 );
        }
        exit;
    }
}

// Cambiar enlaces del loop de Procesos de Trabajo (Versión Divi Machine - HTML Estándar)
add_action( 'wp_footer', 'assistec_enlaces_procesos_divi_machine' );

function assistec_enlaces_procesos_divi_machine() {
    if ( is_admin() || isset( $_GET['et_fb'] ) ) {
        return;
    }

    $uri_actual = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
    if ( strpos( $uri_actual, '/club-re-evolution/procesos-de-trabajo' ) === false ) {
        return;
    }

    $args = array(
        'post_type'      => 'procesos_de_trabajo',
        'posts_per_page' => -1,
        'fields'         => 'ids'
    );
    $posts_procesos = get_posts( $args );
    $diccionario_enlaces = array();

    foreach ( $posts_procesos as $post_id ) {
        $url_enlace = get_post_meta( $post_id, 'procesos-enlace', true );
        $diccionario_enlaces['post-' . $post_id] = ! empty( $url_enlace ) ? esc_url( $url_enlace ) : '';
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        var urlsProcesos = <?php echo json_encode( $diccionario_enlaces ); ?>;

        function actualizarEnlacesProcesos() {
            $('.dmach-grid-item[data-posttype="procesos_de_trabajo"]').each(function() {
                var card = $(this);
                
                // He cambiado el nombre de la clase a v2 para que no haya conflictos de caché con tu prueba anterior
                if (card.hasClass('enlaces-listos-procesos-v2')) return;
                
                var postId = card.attr('data-id');
                var urlDestino = urlsProcesos['post-' + postId];
                
                if (urlDestino && urlDestino !== '') {
                    // 1. Modificamos los enlaces <a> que ya existan (como el de la imagen)
                    card.find('a').attr('href', urlDestino).attr('target', '_blank');
                    
                    // 2. Le quitamos la clase nativa a Divi para que no abra la url por defecto en la misma pestaña
                    card.find('.et_clickable').removeClass('et_clickable');
                    
                    // 3. Hacemos que TODA la tarjeta sea interactiva
                    card.css('cursor', 'pointer');
                    card.on('click', function(e) {
                        // Si el usuario pinchó exactamente encima de la imagen (el <a>), 
                        // no hacemos nada para que no se abran dos pestañas iguales.
                        if ($(e.target).closest('a').length === 0) {
                            window.open(urlDestino, '_blank');
                        }
                    });
                } else {
                    // Si el proceso no tiene enlace, bloqueamos cualquier interacción
                    card.find('a').removeAttr('href').attr('target', '_self');
                    card.find('.et_clickable').removeClass('et_clickable');
                    card.css('cursor', 'default');
                }
                
                card.addClass('enlaces-listos-procesos-v2');
            });
        }

        actualizarEnlacesProcesos();

        $(document).ajaxComplete(function() {
            setTimeout(actualizarEnlacesProcesos, 300); 
        });
    });
    </script>
    <?php
}

// Redirigir la vista individual de Procesos de Trabajo al enlace externo
add_action( 'template_redirect', 'assistec_redireccion_singular_procesos' );

function assistec_redireccion_singular_procesos() {
    // Si intentan entrar a la ficha sola de un post de procesos_de_trabajo...
    if ( is_singular( 'procesos_de_trabajo' ) ) {
        
        $url_enlace = get_post_meta( get_the_ID(), 'procesos-enlace', true );
        
        if ( ! empty( $url_enlace ) ) {
            // Redirigimos directamente al enlace (301 Permanente)
            wp_safe_redirect( esc_url( $url_enlace ), 301 );
        } else {
            // Si no tiene enlace, lo devolvemos al listado principal
            wp_safe_redirect( home_url( '/club-re-evolution/procesos-de-trabajo/' ), 301 );
        }
        exit;
    }
}



// Píldoras formativas: todas las publicadas, la más reciente primero.
// También al filtrar un curso: el módulo reutiliza estos argumentos en el AJAX.
add_filter( 'db_archive_module_args', 'assistec_pildoras_args_archivo', 99 );

function assistec_pildoras_es_listado( $post_type ) {
    if ( is_array( $post_type ) ) {
        return count( $post_type ) === 1 && reset( $post_type ) === 'pildoras_formativas';
    }
    return $post_type === 'pildoras_formativas';
}

function assistec_pildoras_args_archivo( $args ) {
    if ( ! is_array( $args ) || ! assistec_pildoras_es_listado( isset( $args['post_type'] ) ? $args['post_type'] : '' ) ) {
        return $args;
    }

    $args['post_status']         = 'publish';
    $args['orderby']             = 'date';
    $args['order']               = 'DESC';
    $args['posts_per_page']      = -1;
    $args['paged']               = 1;
    $args['offset']              = 0;
    $args['ignore_sticky_posts'] = true;
    unset( $args['meta_key'] );

    return $args;
}

add_action( 'pre_get_posts', 'assistec_pildoras_listado_completo', PHP_INT_MAX );

function assistec_pildoras_listado_completo( $query ) {
    if ( ! $query instanceof WP_Query || ! assistec_pildoras_es_listado( $query->get( 'post_type' ) ) ) {
        return;
    }

    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return;
    }

    if ( (int) $query->get( 'posts_per_page' ) === 1 && ( $query->get( 'p' ) || $query->get( 'name' ) || $query->get( 'page_id' ) ) ) {
        return;
    }

    if ( is_admin() && ! wp_doing_ajax() ) {
        return;
    }

    $query->set( 'post_status', 'publish' );
    $query->set( 'orderby', 'date' );
    $query->set( 'order', 'DESC' );
    $query->set( 'posts_per_page', -1 );
    $query->set( 'paged', 1 );
    $query->set( 'offset', 0 );
    $query->set( 'meta_key', '' );
    $query->set( 'ignore_sticky_posts', true );
}

add_filter( 'the_posts', 'assistec_pildoras_reordenar_resultados', PHP_INT_MAX, 2 );

function assistec_pildoras_reordenar_resultados( $posts, $query ) {
    if ( ! is_array( $posts ) || count( $posts ) < 2 ) {
        return $posts;
    }

    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return $posts;
    }

    if ( is_admin() && ! wp_doing_ajax() ) {
        return $posts;
    }

    foreach ( $posts as $post ) {
        if ( ! isset( $post->post_type ) || $post->post_type !== 'pildoras_formativas' ) {
            return $posts;
        }
    }

    usort(
        $posts,
        function ( $a, $b ) {
            $fecha_a = strtotime( $a->post_date );
            $fecha_b = strtotime( $b->post_date );

            if ( $fecha_a === $fecha_b ) {
                return (int) $b->ID - (int) $a->ID;
            }

            return ( $fecha_a > $fecha_b ) ? -1 : 1;
        }
    );

    return $posts;
}

add_filter( 'posts_clauses', 'assistec_pildoras_ordenar_por_fecha', PHP_INT_MAX, 2 );

function assistec_pildoras_ordenar_por_fecha( $clauses, $query ) {
    if ( ! $query instanceof WP_Query || ! assistec_pildoras_es_listado( $query->get( 'post_type' ) ) ) {
        return $clauses;
    }

    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return $clauses;
    }

    if ( (int) $query->get( 'posts_per_page' ) === 1 && ( $query->get( 'p' ) || $query->get( 'name' ) || $query->get( 'page_id' ) ) ) {
        return $clauses;
    }

    if ( is_admin() && ! wp_doing_ajax() ) {
        return $clauses;
    }

    global $wpdb;
    $clauses['orderby'] = "{$wpdb->posts}.post_date DESC";

    return $clauses;
}

// Fecha de publicación en cada ficha y altura uniforme del listado.
add_action( 'wp_footer', 'assistec_pildoras_fecha_y_altura' );

function assistec_pildoras_fecha_y_altura() {
    if ( is_admin() || isset( $_GET['et_fb'] ) ) {
        return;
    }

    $uri_actual = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
    if ( strpos( $uri_actual, '/club-re-evolution/pildoras-formativas' ) === false ) {
        return;
    }

    $posts_pildoras = get_posts( array(
        'post_type'      => 'pildoras_formativas',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ) );

    $fechas = array();
    foreach ( $posts_pildoras as $pildora ) {
        $fechas[ 'post-' . $pildora->ID ] = date_i18n( 'd/m/Y', strtotime( $pildora->post_date ) );
    }
    ?>
    <style>
        .dmach-grid-item[data-posttype="pildoras_formativas"] .et_pb_column {
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            height: auto;
        }
        .dmach-grid-item[data-posttype="pildoras_formativas"] .et_pb_column > .et_pb_image:first-child .et_pb_image_wrap {
            height: auto !important;
            padding-bottom: 0 !important;
            overflow: visible;
        }
        .dmach-grid-item[data-posttype="pildoras_formativas"] .et_pb_column > .et_pb_image:first-child img {
            position: static !important;
            width: 100% !important;
            height: auto !important;
            max-height: none !important;
            object-fit: contain !important;
            object-position: center top;
        }
        .dmach-grid-item[data-posttype="pildoras_formativas"] .dmach-post-title {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow: hidden;
            min-height: 2.4em;
            max-height: 2.4em;
            line-height: 1.2em;
        }
        .dmach-grid-item[data-posttype="pildoras_formativas"] .assistec-pildora-fecha {
            margin: 8px 0 0 0 !important;
        }
        .dmach-grid-item[data-posttype="pildoras_formativas"] .assistec-pildora-fecha .dmach-acf-label {
            font-weight: 600;
            color: #212121;
            margin-right: 6px;
        }
    </style>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        var fechasPildoras = <?php echo wp_json_encode( $fechas ); ?>;

        function marcaFecha(fecha) {
            var partes = (fecha || '').split('/');
            if (partes.length !== 3) {
                return 0;
            }
            return (parseInt(partes[2], 10) * 10000) + (parseInt(partes[1], 10) * 100) + parseInt(partes[0], 10);
        }

        function ordenarRecientesPrimero() {
            $('.divi-filter-archive-loop[data-posttype="pildoras_formativas"]')
                .attr('data-sortorder', 'date')
                .attr('data-sortasc', 'DESC');

            $('.grid-posts').each(function() {
                var grid = $(this);
                var cards = grid.children('.dmach-grid-item[data-posttype="pildoras_formativas"]');
                if (cards.length < 2) {
                    return;
                }

                cards.get().sort(function(a, b) {
                    var marcaA = marcaFecha(fechasPildoras['post-' + $(a).attr('data-id')]);
                    var marcaB = marcaFecha(fechasPildoras['post-' + $(b).attr('data-id')]);
                    return marcaB - marcaA;
                }).forEach(function(card) {
                    grid.append(card);
                });
            });
        }

        function pintarFechaPildoras() {
            $('.dmach-grid-item[data-posttype="pildoras_formativas"]').each(function() {
                var card = $(this);
                if (card.hasClass('assistec-fecha-lista')) {
                    return;
                }

                var fecha = fechasPildoras['post-' + card.attr('data-id')];
                var destino = card.find('.et_pb_de_mach_acf_item').last();
                if (fecha && destino.length) {
                    destino.append(
                        '<p class="dmach-acf-value assistec-pildora-fecha"><span class="dmach-acf-label">Fecha</span> ' + fecha + '</p>'
                    );
                }
                card.addClass('assistec-fecha-lista');
            });

            ordenarRecientesPrimero();
        }

        pintarFechaPildoras();
        $(document).ajaxComplete(function() {
            setTimeout(pintarFechaPildoras, 300);
        });
    });
    </script>
    <?php
}

// Bucle masivo para recuperar tokens perdidos del Cuadro de Mando
add_action( 'init', 'recuperar_tokens_b2b_masivamente' );

function recuperar_tokens_b2b_masivamente() {
    // Candado de seguridad: Solo se ejecuta si visitas la URL exacta
    if ( ! isset( $_GET['recuperar_tokens'] ) || $_GET['recuperar_tokens'] !== 'ejecutar' ) {
        return;
    }
    
    // Candado de permisos: Solo administradores
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'No tienes permisos para ejecutar esta acción.' );
    }

    // Buscar todas las membresías activas o en prueba
    $args = array(
        'post_type'      => 'wc_user_membership',
        'post_status'    => array( 'wcm-active', 'wcm-free_trial' ),
        'posts_per_page' => -1,
    );
    $membresias = get_posts( $args );
    $procesados = 0;

    foreach ( $membresias as $membresia ) {
        $user_id = get_post_meta( $membresia->ID, '_user_id', true );
        
        // Comprobar si a este usuario le falta el token
        $token = get_user_meta( $user_id, '_wc_memberships_profile_field_cuadro_de_mando_token', true );
        
        if ( empty( $token ) ) {
            // Encolar la petición al Cuadro de Mando usando tu sistema asíncrono
            if ( function_exists( 'as_schedule_single_action' ) ) {
                as_schedule_single_action( time(), 'ejecutar_webhook_membresia_async', array( 'membership_id' => $membresia->ID ) );
                $procesados++;
            }
        }
    }

    // Detener la carga de la web y mostrar el resultado
    wp_die( "<strong>Proceso terminado con éxito.</strong><br>Se han encolado {$procesados} usuarios afectados. El servidor los procesará en segundo plano en los próximos minutos." );
}