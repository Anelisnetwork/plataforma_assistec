<?php
/**
 * Archivo: integracion-cuadro-de-mando.php
 * Descripción: Maneja el envío asíncrono de datos de membresía a una API externa.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Seguridad: evitar acceso directo
}

const _SHARED_SECRET_ = '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08';


// Genera un token seguro y firmado (payload.signature)
function generate_token(int $bytes = 32, ?string $secret = null): string {
    if ($secret === null && defined('_SHARED_SECRET_')) {
        $secret = _SHARED_SECRET_;
    }

    $random = random_bytes($bytes);
    $payload = rtrim(strtr(base64_encode($random), '+/', '-_'), '=');

    $sig = hash_hmac('sha256', $payload, $secret ?? '', true);
    $sig_b64 = rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');

    return $payload . '.' . $sig_b64;
}

// Verifica el token generado por generate_token
function verify_token(string $token, ?string $secret = null): bool {
    if ($secret === null && defined('_SHARED_SECRET_')) {
        $secret = _SHARED_SECRET_;
    }

    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return false;
    }

    [$payload, $sig] = $parts;

    $expected_sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $payload, $secret ?? '', true)), '+/', '-_'), '=');

    return hash_equals($expected_sig, $sig);
}

// =========================================================================
// FUNCIÓN AUXILIAR PARA LOGS
// Nos ahorra repetir código y agrupa todo bajo el mismo archivo de log
// =========================================================================
function log_integracion_membresia( $mensaje, $tipo = 'info' ) {
    if ( function_exists( 'wc_get_logger' ) ) {
        $logger = wc_get_logger();
        $contexto = array( 'source' => 'debug-cuadro-mando' ); // Nombre del archivo de log

        if ( $tipo === 'error' ) {
            $logger->error( $mensaje, $contexto );
        } elseif ( $tipo === 'warning' ) {
            $logger->warning( $mensaje, $contexto );
        } else {
            $logger->info( $mensaje, $contexto );
        }
    }
}


// ---------------------------------------------------
// 1. EL DETONADOR (Trigger) - MULTI-ESTADO
// ---------------------------------------------------

add_action( 'wc_memberships_user_membership_saved', 'rastreador_absoluto_membresia', 10, 2 );

function rastreador_absoluto_membresia( $plan, $args ) {

    if ( isset( $args['user_membership_id'] ) ) {
        $membership_id = $args['user_membership_id'];
        $user_membership = wc_memberships_get_user_membership( $membership_id );

        if ( $user_membership ) {
            $estado_actual = $user_membership->get_status();

            // Solo ignoramos los borradores técnicos de WP y la papelera
            $estados_ignorados = array( 'auto-draft', 'trash' );

            if ( ! in_array( $estado_actual, $estados_ignorados ) ) {

                // Comprobamos si ya hay una tarea en cola para no duplicar envíos
                if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( 'ejecutar_webhook_membresia_async', array( 'membership_id' => $membership_id ) ) ) {

                    as_schedule_single_action( time(), 'ejecutar_webhook_membresia_async', array( 'membership_id' => $membership_id ) );

                    log_integracion_membresia( "--- CAMBIO DETECTADO ---" );
                    log_integracion_membresia( "-> Sincronización programada. ID: {$membership_id} | Nuevo estado a enviar: {$estado_actual}" );
                }

            } else {
                // Silenciamos el log para los auto-drafts para no ensuciar el archivo
            }
        }
    }
}

// ---------------------------------------------------
// 2. EL TRABAJADOR (Worker)
// ---------------------------------------------------

add_action( 'ejecutar_webhook_membresia_async', 'procesar_envio_datos_externos' );

function procesar_envio_datos_externos( $membership_id ) {

    log_integracion_membresia( "Paso 3: El Worker ha despertado. Procesando membresía ID: {$membership_id}" );

    $user_membership = wc_memberships_get_user_membership( $membership_id );

    if ( ! $user_membership ) {
        log_integracion_membresia( "ERROR: El objeto de membresía {$membership_id} ya no existe o es inválido.", 'error' );
        return;
    }

    $user_id = $user_membership->get_user_id();
    $user    = get_userdata( $user_id );

    if ( ! $user ) {
        log_integracion_membresia( "ERROR: No se encontró el usuario {$user_id} asociado a la membresía.", 'error' );
        return;
    }

    $plan_id = $user_membership->get_plan_id();
    $plan    = wc_memberships_get_membership_plan( $plan_id );
    $plan_name = $plan ? $plan->get_name() : 'Plan Desconocido';

    // Preparar el Payload
    $body_data = array(
            'user_id'       => $user_id,
            'email'         => $user->user_email,
            'first_name'    => $user->first_name,
            'last_name'     => $user->last_name,
            'membership_id' => $membership_id,
            'plan_id'       => $plan_id,
            'plan_name'     => $plan_name,
            'start_date'    => $user_membership->get_start_date( 'Y-m-d H:i:s' ),
            'status'        => $user_membership->get_status(),
            'source'        => 'background_process_woocommerce'
    );

    log_integracion_membresia( "Paso 4: Payload construido correctamente: " . wp_json_encode( $body_data ) );

    $clave_secreta = _SHARED_SECRET_;
    $token_seguridad = generate_token( 32, $clave_secreta );

    // Configurar la petición
    /* PRODUCCIÓN */
    //$url_externa = 'https://cuadrodemando.assistec.es/api/getmembershipupdate/'; // <--- RECUERDA CAMBIAR ESTO
    /* PRUEBAS */
    $url_externa = 'https://cuadrodemando.assistec.es/api/getmembershipupdate/'; // <--- RECUERDA CAMBIAR ESTO

    $args = array(
            'body'        => wp_json_encode( $body_data ),
            'headers'     => array(
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $token_seguridad // Aquí va el pase VIP
            ),
            'timeout'     => 10,
            'blocking'    => true,
            'data_format' => 'body',
    );

    log_integracion_membresia( "Paso 5: Enviando peticion POST a {$url_externa}" );

    // Enviar
    $response = wp_remote_post( $url_externa, $args );

    // Log y procesamiento de la respuesta de la plataforma
    if ( is_wp_error( $response ) ) {
        log_integracion_membresia( "ERROR FATAL WEBHOOK: " . $response->get_error_message(), 'error' );
    } else {
        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );

        if ( $code === 200 || $code === 201 ) {
            // Decodificamos la respuesta que nos manda tu plataforma
            $respuesta_datos = json_decode( $body, true );
            log_integracion_membresia( "Respuesta recibida de la plataforma: " . wp_json_encode( $respuesta_datos ) );

            // Si la plataforma nos ha devuelto un token, lo guardamos en la membresía
            if ( isset( $respuesta_datos['token'] ) && !empty( $respuesta_datos['token'] ) ) {
                $token_recibido = sanitize_text_field( $respuesta_datos['token'] );

                // Guardamos el token en el campo personalizado de la membresía
                update_user_meta( $user_id, '_wc_memberships_profile_field_cuadro_de_mando_token', $token_recibido );

                log_integracion_membresia( "Paso 6: ÉXITO. Token guardado correctamente en la membresía {$membership_id}." );
            } else {
                // Obtenemos el estado de la membresía para decidir qué hacer
                $estado_enviado = $user_membership->get_status();
                $estados_inactivos = array( 'wcm-cancelled', 'cancelled', 'wcm-expired', 'expired', 'wcm-paused', 'paused' );
                
                if ( in_array( $estado_enviado, $estados_inactivos ) ) {
                    // Solo borramos el token si la membresía ha pasado a un estado inactivo
                    delete_user_meta( $user_id, '_wc_memberships_profile_field_cuadro_de_mando_token' );
                    log_integracion_membresia( "Paso 6: ÉXITO. Membresía inactiva ({$estado_enviado}). Token eliminado de WP por seguridad." );
                } else {
                    // Si sigue activa pero la API no devolvió token, conservamos el que ya teníamos
                    log_integracion_membresia( "Paso 6: ÉXITO. Webhook procesado. No se recibió token nuevo, pero se conserva el actual porque la membresía está en estado: {$estado_enviado}." );
                }
            }

        } else {
            log_integracion_membresia( "ADVERTENCIA: Webhook respondió HTTP {$code}. Respuesta: {$body}", 'warning' );
        }
    }
}

// ---------------------------------------------------
// 3. INTERCEPTOR DE ENLACES (Frontend)
// ---------------------------------------------------

add_action( 'wp_footer', 'inyectar_token_membresia_js', 20 );

/**
 * Token usable para silent login al cuadro de mando.
 * Prioridad: admin plataforma → corporativo (Red/Taller) → Club.
 */
function assistec_resolver_token_cuadro_de_mando( $user_id = 0 ) {
    $user_id = $user_id ? absint( $user_id ) : get_current_user_id();
    if ( ! $user_id ) {
        return array( 'token' => '', 'fuente' => 'none' );
    }

    // 0. Super-Admin de plataforma (rol WP / administrator)
    if ( function_exists( 'assistec_token_admin_plataforma' ) ) {
        $token_admin = assistec_token_admin_plataforma( $user_id );
        if ( is_string( $token_admin ) && $token_admin !== '' ) {
            return array( 'token' => $token_admin, 'fuente' => 'admin' );
        }
    }

    // 1. Corporativo (Red / Taller bajo Red Activa)
    if ( function_exists( 'assistec_token_corporativo_vigente' ) ) {
        $token_corporativo = assistec_token_corporativo_vigente( $user_id );
        if ( is_string( $token_corporativo ) && $token_corporativo !== '' ) {
            return array( 'token' => $token_corporativo, 'fuente' => 'corporativo' );
        }
    }

    // 2. Token Club solo si hay membresía activa
    $token_guardado = get_user_meta( $user_id, '_wc_memberships_profile_field_cuadro_de_mando_token', true );
    $args           = array( 'status' => array( 'wcm-active', 'active', 'wcm-free_trial', 'free_trial', 'wcm-pending-cancel', 'pending-cancel' ) );
    $membresias     = function_exists( 'wc_memberships_get_user_memberships' )
        ? wc_memberships_get_user_memberships( $user_id, $args )
        : array();

    if ( ! empty( $membresias ) && is_string( $token_guardado ) && $token_guardado !== '' ) {
        return array( 'token' => $token_guardado, 'fuente' => 'club' );
    }

    return array( 'token' => '', 'fuente' => 'none' );
}

function inyectar_token_membresia_js() {
    if ( ! is_user_logged_in() ) {
        return;
    }

    $dominio_destino = 'https://cuadrodemando.assistec.es/wpsl/';
    $resuelto        = assistec_resolver_token_cuadro_de_mando( get_current_user_id() );
    $token           = $resuelto['token'];
    $fuente          = $resuelto['fuente'];
    ?>
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function() {
            const token = <?php echo wp_json_encode( $token ); ?>;
            const tokenFuente = <?php echo wp_json_encode( $fuente ); ?>;
            const targetDomain = <?php echo wp_json_encode( $dominio_destino ); ?>;
            const errorMsg = "Falta integración con cuadro de mando";

            console.log("[Depuración Membresía] Token encontrado en PHP:", token ? token : "Ninguno", "| fuente:", tokenFuente);

            const links = document.querySelectorAll('a');

            links.forEach(function(link) {
                if (link.href && link.href.includes(targetDomain)) {
                    console.log("[Depuración Membresía] Enlace interceptado:", link.href);

                    link.addEventListener('click', function(e) {
                        try {
                            let urlObj = new URL(this.href);
                            let path = urlObj.pathname;

                            if (!path.endsWith('/')) {
                                path += '/';
                            }

                            // Si ya hay token tras /wpsl/ (menú/admin bar), no volver a añadirlo.
                            const yaTieneToken = /\/wpsl\/.+\//.test(path);
                            if (yaTieneToken) {
                                console.log("[Depuración Membresía] URL ya con token, sin modificar:", urlObj.toString());
                                return;
                            }

                            if (!token || token === "") {
                                e.preventDefault();
                                console.warn("[Depuración Membresía] Clic bloqueado: Usuario sin token.");
                                alert(errorMsg);
                                return;
                            }

                            path += token + '/';
                            urlObj.pathname = path;

                            console.log("[Depuración Membresía] Redirigiendo a:", urlObj.toString());
                            this.href = urlObj.toString();

                        } catch (err) {
                            console.error('[Depuración Membresía] Error construyendo URL:', err);
                        }
                    });
                }
            });
        });
    </script>
    <?php
}