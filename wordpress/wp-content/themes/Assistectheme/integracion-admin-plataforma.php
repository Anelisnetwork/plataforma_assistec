<?php
/**
 * Acceso Super-Admin del cuadro de mando desde WordPress.
 * - Rol WP: assistec_plataforma_admin (= mismas caps que administrator + SSO cuadro de mando)
 * - También rol administrator clásico para cuentas staff existentes
 * - Menú + admin bar → /wpsl/
 * - Token vía API getadminupdate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ASSISTEC_ROLE_PLATAFORMA_ADMIN = 'assistec_plataforma_admin';
const ASSISTEC_META_TOKEN_ADMIN      = '_assistec_cuadro_de_mando_token_admin';
const ASSISTEC_API_ADMIN_UPDATE     = 'https://cuadrodemando.assistec.es/api/getadminupdate/';
const ASSISTEC_WPSL_URL              = 'https://cuadrodemando.assistec.es/wpsl/';

/**
 * Caps del rol administrator de WordPress (fallback mínimo si aún no existe).
 *
 * @return array<string,bool>
 */
function assistec_caps_administrador_wp() {
	$admin = get_role( 'administrator' );
	if ( $admin && ! empty( $admin->capabilities ) && is_array( $admin->capabilities ) ) {
		return $admin->capabilities;
	}
	return array(
		'read'           => true,
		'manage_options' => true,
		'edit_users'     => true,
		'list_users'     => true,
		'promote_users'  => true,
		'create_users'   => true,
		'delete_users'   => true,
		'edit_posts'     => true,
		'edit_pages'     => true,
		'upload_files'   => true,
	);
}

/**
 * Registra / sincroniza el rol "Administrador plataforma" con caps de administrator.
 */
function assistec_registrar_rol_admin_plataforma() {
	$caps = assistec_caps_administrador_wp();
	$role = get_role( ASSISTEC_ROLE_PLATAFORMA_ADMIN );

	if ( ! $role ) {
		add_role( ASSISTEC_ROLE_PLATAFORMA_ADMIN, 'Administrador plataforma', $caps );
	} else {
		// Si el rol ya existía solo con "read", alinear caps con administrator.
		foreach ( $caps as $cap => $grant ) {
			if ( $grant ) {
				$role->add_cap( $cap );
			}
		}
	}

	assistec_um_permitir_portada_admin_plataforma();
}
add_action( 'init', 'assistec_registrar_rol_admin_plataforma', 5 );

/**
 * Ultimate Member redirige la portada si el rol no tiene «Can view default homepage?».
 * Sin esa meta, Divi abre la portada y acaba en el área de cuenta.
 */
function assistec_um_permitir_portada_admin_plataforma() {
	$option = 'um_role_' . ASSISTEC_ROLE_PLATAFORMA_ADMIN . '_meta';
	$meta   = get_option( $option, array() );
	if ( ! is_array( $meta ) ) {
		$meta = array();
	}
	if ( ! empty( $meta['_um_default_homepage'] ) ) {
		return;
	}
	$meta['_um_default_homepage'] = 1;
	$meta['_um_redirect_homepage'] = '';
	update_option( $option, $meta, false );
}

/**
 * La caché de perfil de UM puede seguir sin el permiso hasta el próximo recálculo.
 *
 * @param array $data    Perfil o meta del rol.
 * @param int   $user_id Usuario.
 * @return array
 */
function assistec_um_admin_plataforma_puede_ver_portada( $data, $user_id ) {
	if ( ! is_array( $data ) ) {
		$data = array();
	}
	$user = get_userdata( absint( $user_id ) );
	if ( ! $user || ! in_array( ASSISTEC_ROLE_PLATAFORMA_ADMIN, (array) $user->roles, true ) ) {
		return $data;
	}
	$data['default_homepage'] = 1;
	return $data;
}
add_filter( 'um_user_permissions_filter', 'assistec_um_admin_plataforma_puede_ver_portada', 20, 2 );

/**
 * ¿Puede usar el SSO Super-Admin del cuadro de mando?
 *
 * @param int $user_id User ID.
 * @return bool
 */
function assistec_usuario_es_admin_plataforma( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return false;
	}
	$roles = (array) $user->roles;
	if ( in_array( ASSISTEC_ROLE_PLATAFORMA_ADMIN, $roles, true ) ) {
		return true;
	}
	// Staff WP clásico (p. ej. web@assistec.es como administrator).
	return in_array( 'administrator', $roles, true );
}

/**
 * POST autenticado a getadminupdate.
 *
 * @param array $body_data Payload.
 * @return array|WP_Error
 */
function assistec_llamar_api_admin_plataforma( array $body_data ) {
	if ( ! defined( '_SHARED_SECRET_' ) || ! function_exists( 'generate_token' ) ) {
		return new WP_Error( 'assistec_secret', 'Falta secreto o generate_token de la integración Club.' );
	}

	$token_seguridad = generate_token( 32, _SHARED_SECRET_ );
	$args            = array(
		'body'        => wp_json_encode( $body_data ),
		'headers'     => array(
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $token_seguridad,
		),
		'timeout'     => 15,
		'blocking'    => true,
		'data_format' => 'body',
	);

	$response = wp_remote_post( ASSISTEC_API_ADMIN_UPDATE, $args );
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$body = wp_remote_retrieve_body( $response );
	$data = json_decode( $body, true );

	if ( $code < 200 || $code >= 300 ) {
		$msg = is_array( $data ) && ! empty( $data['error'] ) ? $data['error'] : $body;
		return new WP_Error( 'assistec_api_admin_http', $msg, array( 'status' => $code ) );
	}

	return is_array( $data ) ? $data : array();
}

/**
 * Obtiene (y cachea) el wp_token de Super-Admin para silent login.
 *
 * @param int $user_id User ID.
 * @return string
 */
function assistec_token_admin_plataforma( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $user_id || ! assistec_usuario_es_admin_plataforma( $user_id ) ) {
		return '';
	}

	$cached = get_user_meta( $user_id, ASSISTEC_META_TOKEN_ADMIN, true );
	if ( is_string( $cached ) && $cached !== '' ) {
		return $cached;
	}

	$user = get_userdata( $user_id );
	if ( ! $user || empty( $user->user_email ) ) {
		return '';
	}

	$respuesta = assistec_llamar_api_admin_plataforma(
		array(
			'email'      => $user->user_email,
			'first_name' => $user->first_name,
			'last_name'  => $user->last_name,
			'status'     => 'active',
		)
	);

	if ( is_wp_error( $respuesta ) || empty( $respuesta['token'] ) ) {
		return '';
	}

	$token = sanitize_text_field( $respuesta['token'] );
	update_user_meta( $user_id, ASSISTEC_META_TOKEN_ADMIN, $token );
	return $token;
}

/**
 * Añade "Cuadro de mando" al menú principal si es admin de plataforma.
 *
 * @param string $items Menu HTML.
 * @param object $args  Menu args.
 * @return string
 */
function assistec_menu_item_admin_plataforma( $items, $args ) {
	if ( ! is_user_logged_in() || ! assistec_usuario_es_admin_plataforma() ) {
		return $items;
	}

	// Evitar duplicar si el menú ya tiene un enlace wpsl.
	if ( false !== strpos( $items, 'cuadrodemando.assistec.es/wpsl' ) ) {
		return $items;
	}

	$theme_locations = array( 'primary', 'primary-menu', 'main-menu', 'header', 'menu-1' );
	$location        = isset( $args->theme_location ) ? $args->theme_location : '';
	// Si el tema no declara location, igual inyectamos en el primer menú del header.
	if ( $location !== '' && ! in_array( $location, $theme_locations, true ) ) {
		return $items;
	}

	$token = assistec_token_admin_plataforma();
	$href  = ASSISTEC_WPSL_URL;
	if ( $token !== '' ) {
		$href = trailingslashit( ASSISTEC_WPSL_URL ) . rawurlencode( $token ) . '/';
	}
	$url   = esc_url( $href );
	$items .= '<li class="menu-item menu-item-assistec-plataforma-admin">'
		. '<a class="solo-miembros-activos" href="' . $url . '">Cuadro de mando</a>'
		. '</li>';

	return $items;
}
add_filter( 'wp_nav_menu_items', 'assistec_menu_item_admin_plataforma', 20, 2 );

/**
 * Admin bar: acceso rápido al cuadro de mando (URL ya con token; útil también en /wp-admin/).
 */
function assistec_admin_bar_cuadro_de_mando( $wp_admin_bar ) {
	if ( ! is_user_logged_in() || ! assistec_usuario_es_admin_plataforma() ) {
		return;
	}
	$token = assistec_token_admin_plataforma();
	$href  = ASSISTEC_WPSL_URL;
	if ( $token !== '' ) {
		$href = trailingslashit( ASSISTEC_WPSL_URL ) . rawurlencode( $token ) . '/';
	}
	$wp_admin_bar->add_node(
		array(
			'id'    => 'assistec-cuadro-de-mando',
			'title' => 'Cuadro de mando',
			'href'  => $href,
			'meta'  => array(
				'class' => 'assistec-admin-bar-cdm',
			),
		)
	);
}
add_action( 'admin_bar_menu', 'assistec_admin_bar_cuadro_de_mando', 80 );
