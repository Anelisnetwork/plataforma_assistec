<?php
/**
 * Campos de licencia de la red y vínculo del taller.
 * Los rellena un administrador en la ficha de usuario. No sustituyen la membresía Club Re-Evolution.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ASSISTEC_UM_PERFIL_RED = 71807;

add_action( 'acf/init', 'assistec_registrar_campos_red' );

function assistec_registrar_campos_red() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group( array(
		'key'                   => 'group_assistec_licencia_red',
		'title'                 => 'Assistec · Licencia de la red',
		'fields'                => array(
			array(
				'key'           => 'field_assistec_red_precio_unitario',
				'label'         => 'Precio unitario (€)',
				'name'          => 'red_precio_unitario',
				'type'          => 'number',
				'min'           => 0,
				'step'          => '0.01',
				'required'      => 1,
			),
			array(
				'key'            => 'field_assistec_red_fecha_compra',
				'label'          => 'Fecha de compra',
				'name'           => 'red_fecha_compra',
				'type'           => 'date_picker',
				'display_format' => 'd/m/Y',
				'return_format'  => 'Y-m-d',
				'first_day'      => 1,
				'required'       => 1,
			),
			array(
				'key'      => 'field_assistec_red_limite_licencias',
				'label'    => 'Límite de licencias',
				'name'     => 'red_limite_licencias',
				'type'     => 'number',
				'min'      => 0,
				'step'     => 1,
				'required' => 1,
			),
			array(
				'key'           => 'field_assistec_red_estado_suscripcion',
				'label'         => 'Estado de la suscripción',
				'name'          => 'red_estado_suscripcion',
				'type'          => 'select',
				'choices'       => array(
					'activa'   => 'Activa',
					'inactiva' => 'Inactiva',
				),
				'allow_null'    => 0,
				'required'      => 1,
				'return_format' => 'value',
				'ui'            => 0,
			),
		),
		'location' => array(
			array(
				array(
					'param'    => 'user_role',
					'operator' => '==',
					'value'    => 'um_red-de-talleres',
				),
			),
		),
		'menu_order'            => 0,
		'position'              => 'normal',
		'style'                 => 'default',
		'label_placement'       => 'left',
		'instruction_placement' => 'label',
		'active'                => true,
	) );

	acf_add_local_field_group( array(
		'key'                   => 'group_assistec_vinculo_taller',
		'title'                 => 'Assistec · Red del taller',
		'fields'                => array(
			array(
				'key'           => 'field_assistec_taller_id_padre',
				'label'         => 'ID Padre',
				'name'          => 'taller_id_padre',
				'type'          => 'user',
				'instructions'  => 'Usuario de la red a la que pertenece este taller.',
				'role'          => array( 'um_red-de-talleres' ),
				'return_format' => 'id',
				'multiple'      => 0,
				'allow_null'    => 1,
			),
			array(
				'key'           => 'field_assistec_taller_estado_suscripcion',
				'label'         => 'Estado del taller',
				'name'          => 'taller_estado_suscripcion',
				'type'          => 'select',
				'instructions'  => 'Inactiva corta el acceso Club y cuadro de mando de este taller sin afectar al resto de la red.',
				'choices'       => array(
					'activa'   => 'Activa',
					'inactiva' => 'Inactiva',
				),
				'default_value' => 'activa',
				'allow_null'    => 0,
				'required'      => 1,
				'return_format' => 'value',
				'ui'            => 1,
			),
		),
		'location' => array(
			array(
				array(
					'param'    => 'user_role',
					'operator' => '==',
					'value'    => 'um_taller',
				),
			),
		),
		'menu_order'            => 0,
		'position'              => 'normal',
		'style'                 => 'default',
		'label_placement'       => 'left',
		'instruction_placement' => 'label',
		'active'                => true,
	) );
}

add_filter( 'acf/load_field_group', 'assistec_forzar_estilo_grupo_usuario' );

function assistec_forzar_estilo_grupo_usuario( $group ) {
	if ( empty( $group['key'] ) ) {
		return $group;
	}
	if ( ! in_array( $group['key'], array( 'group_assistec_licencia_red', 'group_assistec_vinculo_taller' ), true ) ) {
		return $group;
	}
	$group['style'] = 'default';
	return $group;
}

add_filter( 'acf/load_field/key=field_assistec_taller_estado_suscripcion', 'assistec_forzar_ui_estado_taller' );

function assistec_forzar_ui_estado_taller( $field ) {
	$field['ui'] = 1;
	return $field;
}

/**
 * En ficha de usuario ACF no usa postbox: solo h2 + table.
 * Sustituimos su render para envolver nuestros grupos en un bloque visible.
 */
add_action( 'admin_init', 'assistec_reenganchar_render_acf_usuario' );

function assistec_reenganchar_render_acf_usuario() {
	if ( ! function_exists( 'acf_get_instance' ) ) {
		return;
	}
	$acf_user = acf_get_instance( 'ACF_Form_User' );
	if ( ! $acf_user ) {
		return;
	}

	remove_action( 'show_user_profile', array( $acf_user, 'render_edit' ) );
	remove_action( 'edit_user_profile', array( $acf_user, 'render_edit' ) );
	remove_action( 'user_new_form', array( $acf_user, 'render_new' ) );

	add_action( 'show_user_profile', 'assistec_render_acf_usuario_envuelto', 10 );
	add_action( 'edit_user_profile', 'assistec_render_acf_usuario_envuelto', 10 );
	add_action( 'user_new_form', 'assistec_render_acf_usuario_nuevo_envuelto', 10 );
}

function assistec_render_acf_usuario_envuelto( $user ) {
	$acf_user = acf_get_instance( 'ACF_Form_User' );
	if ( ! $acf_user ) {
		return;
	}
	ob_start();
	$acf_user->render_edit( $user );
	echo assistec_envolver_html_acf_usuario( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function assistec_render_acf_usuario_nuevo_envuelto() {
	$acf_user = acf_get_instance( 'ACF_Form_User' );
	if ( ! $acf_user ) {
		return;
	}
	ob_start();
	$acf_user->render_new();
	echo assistec_envolver_html_acf_usuario( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function assistec_envolver_html_acf_usuario( $html ) {
	if ( $html === '' || strpos( $html, 'field_assistec_' ) === false ) {
		return $html;
	}

	return preg_replace_callback(
		'/(?:<h2>.*?<\/h2>\s*)?<table class="form-table">.*?<\/table>/s',
		static function ( $match ) {
			if ( strpos( $match[0], 'field_assistec_' ) === false ) {
				return $match[0];
			}
			return '<div class="assistec-acf-user-block">' . $match[0] . '</div>';
		},
		$html
	);
}

add_action( 'admin_head', 'assistec_estilo_campos_licencia' );
add_action( 'admin_footer', 'assistec_script_igualar_selects_taller' );

function assistec_admin_es_ficha_usuario() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen ) {
		return false;
	}
	return in_array( $screen->id, array( 'user-edit', 'profile', 'user', 'user-edit-network', 'profile-network' ), true );
}

function assistec_estilo_campos_licencia() {
	if ( ! assistec_admin_es_ficha_usuario() ) {
		return;
	}
	echo '<style id="assistec-campos-red-admin">
		.assistec-acf-user-block {
			margin: 24px 0;
			max-width: 640px;
			border: 1px solid #c3c4c7;
			border-left: 4px solid #2271b1;
			border-radius: 4px;
			background: #fff;
			overflow: hidden;
			box-sizing: border-box;
		}
		.assistec-acf-user-block > h2 {
			margin: 0 !important;
			padding: 12px 20px 12px 24px !important;
			font-size: 14px !important;
			font-weight: 600 !important;
			line-height: 1.4 !important;
			background: #f0f6fc;
			border-bottom: 1px solid #c3c4c7;
			color: #1d2327;
		}
		.assistec-acf-user-block > table.form-table {
			margin: 0 !important;
			width: 100% !important;
			max-width: 100% !important;
			background: #fff;
			table-layout: fixed;
		}
		.assistec-acf-user-block > table.form-table > tbody > tr > th,
		.assistec-acf-user-block > table.form-table > tbody > tr > td,
		.assistec-acf-user-block .acf-field {
			padding-left: 24px !important;
			padding-right: 20px !important;
		}
		.acf-fields.-left > .acf-field-field_assistec_red_precio_unitario > .acf-input,
		.acf-fields.-left > .acf-field-field_assistec_red_fecha_compra > .acf-input,
		.acf-fields.-left > .acf-field-field_assistec_red_limite_licencias > .acf-input,
		.acf-fields.-left > .acf-field-field_assistec_red_estado_suscripcion > .acf-input {
			width: 260px !important;
			max-width: 260px !important;
		}
		/* Misma caja para ID Padre y Estado (ambos Select2) */
		.assistec-acf-user-block .acf-field[data-key="field_assistec_taller_id_padre"] .acf-input,
		.assistec-acf-user-block .acf-field[data-key="field_assistec_taller_estado_suscripcion"] .acf-input {
			width: 280px !important;
			max-width: 280px !important;
		}
		.assistec-acf-user-block .acf-field[data-key="field_assistec_taller_id_padre"] .select2-container,
		.assistec-acf-user-block .acf-field[data-key="field_assistec_taller_estado_suscripcion"] .select2-container {
			width: 280px !important;
			min-width: 280px !important;
			max-width: 280px !important;
		}
		.assistec-acf-user-block .acf-field[data-key="field_assistec_taller_id_padre"] .select2-selection,
		.assistec-acf-user-block .acf-field[data-key="field_assistec_taller_estado_suscripcion"] .select2-selection {
			width: 280px !important;
			box-sizing: border-box !important;
		}
		.acf-field-field_assistec_red_precio_unitario input,
		.acf-field-field_assistec_red_limite_licencias input,
		.acf-field-field_assistec_red_fecha_compra input,
		.acf-field-field_assistec_red_estado_suscripcion select {
			width: 100% !important;
			max-width: 100% !important;
			box-sizing: border-box;
		}
	</style>';
}

function assistec_script_igualar_selects_taller() {
	if ( ! assistec_admin_es_ficha_usuario() ) {
		return;
	}
	echo '<script id="assistec-igualar-selects-taller">
	(function () {
		var KEYS = [
			"field_assistec_taller_id_padre",
			"field_assistec_taller_estado_suscripcion"
		];
		var WIDTH = "280px";

		function forceWidth(node) {
			if (!node) return;
			node.style.setProperty("width", WIDTH, "important");
			node.style.setProperty("min-width", WIDTH, "important");
			node.style.setProperty("max-width", WIDTH, "important");
		}

		function sync() {
			KEYS.forEach(function (key) {
				var field = document.querySelector(\'.assistec-acf-user-block .acf-field[data-key="\' + key + \'"]\');
				if (!field) return;
				forceWidth(field.querySelector(".acf-input"));
				forceWidth(field.querySelector(".select2-container"));
				forceWidth(field.querySelector(".select2-selection"));
				var select = field.querySelector("select");
				if (select) forceWidth(select);
			});
		}

		function boot() {
			sync();
			setTimeout(sync, 50);
			setTimeout(sync, 250);
			setTimeout(sync, 800);
		}

		if (window.acf && typeof acf.addAction === "function") {
			acf.addAction("ready", boot);
			acf.addAction("select2_init", sync);
		}
		if (document.readyState === "loading") {
			document.addEventListener("DOMContentLoaded", boot);
		} else {
			boot();
		}
		window.addEventListener("load", boot);
	})();
	</script>';
}

add_filter( 'um_get_form_fields', 'assistec_campos_licencia_en_perfil_red', 100, 2 );

function assistec_campos_licencia_en_perfil_red( $fields, $form_id ) {
	if ( (int) $form_id !== ASSISTEC_UM_PERFIL_RED || ! is_array( $fields ) ) {
		return $fields;
	}

	$nuevos = array(
		'red_precio_unitario'     => assistec_um_campo_licencia( 'red_precio_unitario', 'Precio unitario', 6 ),
		'red_fecha_compra'        => assistec_um_campo_licencia( 'red_fecha_compra', 'Fecha de compra', 7 ),
		'red_limite_licencias'    => assistec_um_campo_licencia( 'red_limite_licencias', 'Límite de licencias', 8 ),
		'red_estado_suscripcion'  => assistec_um_campo_licencia( 'red_estado_suscripcion', 'Estado de la suscripción', 9 ),
	);

	foreach ( $nuevos as $clave => $campo ) {
		if ( ! isset( $fields[ $clave ] ) ) {
			$fields[ $clave ] = $campo;
		}
	}

	return $fields;
}

function assistec_um_campo_licencia( $metakey, $label, $position ) {
	return array(
		'title'       => $label,
		'metakey'     => $metakey,
		'type'        => 'text',
		'label'       => $label,
		'required'    => 0,
		'public'      => '1',
		'editable'    => 0,
		'visibility'  => 'all',
		'position'    => $position,
		'in_row'      => '_um_row_1',
		'in_sub_row'  => '0',
		'in_column'   => 1,
		'in_group'    => '',
	);
}

add_filter( 'um_user_pre_updating_profile_array', 'assistec_bloquear_edicion_licencia', 10, 3 );

function assistec_bloquear_edicion_licencia( $to_update, $user_id, $form_data ) {
	if ( ! is_array( $to_update ) ) {
		return $to_update;
	}

	$form_id = isset( $form_data['form_id'] ) ? (int) $form_data['form_id'] : 0;
	if ( $form_id !== ASSISTEC_UM_PERFIL_RED ) {
		return $to_update;
	}

	if ( function_exists( 'UM' ) && UM()->roles()->um_user_can( 'can_edit_everyone' ) ) {
		return $to_update;
	}

	foreach ( array( 'red_precio_unitario', 'red_fecha_compra', 'red_limite_licencias', 'red_estado_suscripcion' ) as $clave ) {
		unset( $to_update[ $clave ] );
	}

	return $to_update;
}

add_filter( 'um_profile_field_filter_hook__red_precio_unitario', 'assistec_formato_precio_unitario' );

function assistec_formato_precio_unitario( $value ) {
	if ( $value === '' || $value === null || ! is_numeric( $value ) ) {
		return $value;
	}
	return number_format( (float) $value, 2, ',', '.' ) . ' €';
}

add_filter( 'um_profile_field_filter_hook__red_fecha_compra', 'assistec_formato_fecha_compra' );

function assistec_formato_fecha_compra( $value ) {
	$fecha = DateTime::createFromFormat( 'Y-m-d', (string) $value );
	return $fecha ? $fecha->format( 'd/m/Y' ) : $value;
}

add_filter( 'um_profile_field_filter_hook__red_estado_suscripcion', 'assistec_etiqueta_estado_suscripcion' );

function assistec_etiqueta_estado_suscripcion( $value ) {
	$etiquetas = array(
		'activa'   => 'Activa',
		'inactiva' => 'Inactiva',
	);
	return isset( $etiquetas[ $value ] ) ? $etiquetas[ $value ] : $value;
}

/* -------------------------------------------------------------------------
 * Listado de usuarios: Red/matriz y estado
 * ---------------------------------------------------------------------- */

add_action( 'admin_head', 'assistec_estilo_columnas_usuarios_red' );

function assistec_estilo_columnas_usuarios_red() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'users' !== $screen->id ) {
		return;
	}
	echo '<style id="assistec-columnas-usuarios">
		.users-php table.wp-list-table .column-name { width: auto; }
		.column-assistec_red { width: 16%; }
		.column-assistec_estado { width: 12%; }
		.assistec-user-pill {
			display: inline-block;
			padding: 1px 8px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			line-height: 1.6;
			white-space: nowrap;
		}
		.assistec-user-pill--matriz { background: #f0f6fc; color: #135e96; }
		.assistec-user-pill--activa { background: #edfaef; color: #007017; }
		.assistec-user-pill--inactiva { background: #fcf0f1; color: #b32d2e; }
		.assistec-user-vacio { color: #a7aaad; }
	</style>';
}

add_filter( 'manage_users_columns', 'assistec_columnas_usuarios_red' );

function assistec_columnas_usuarios_red( $columns ) {
	$nuevas = array();
	foreach ( $columns as $clave => $etiqueta ) {
		$nuevas[ $clave ] = $etiqueta;
		if ( 'role' === $clave ) {
			$nuevas['assistec_red']    = 'Red de talleres';
			$nuevas['assistec_estado'] = 'Estado en la red';
		}
	}
	if ( ! isset( $nuevas['assistec_red'] ) ) {
		$nuevas['assistec_red']    = 'Red de talleres';
		$nuevas['assistec_estado'] = 'Estado en la red';
	}
	return $nuevas;
}

/**
 * Rol y estado de la fila, una sola vez por usuario en la petición.
 *
 * @return array{es_red:bool,es_taller:bool,estado:string}
 */
function assistec_contexto_columna_usuario( $user_id ) {
	static $cache = array();

	$user_id = absint( $user_id );
	if ( isset( $cache[ $user_id ] ) ) {
		return $cache[ $user_id ];
	}

	$es_red    = assistec_usuario_tiene_rol( $user_id, 'um_red-de-talleres' );
	$es_taller = assistec_usuario_tiene_rol( $user_id, 'um_taller' );
	$estado    = '';
	if ( $es_red ) {
		$estado = assistec_estado_red( $user_id );
	} elseif ( $es_taller ) {
		$estado = assistec_estado_taller( $user_id );
	}

	$cache[ $user_id ] = array(
		'es_red'    => $es_red,
		'es_taller' => $es_taller,
		'estado'    => $estado,
	);
	return $cache[ $user_id ];
}

function assistec_columna_usuario_vacia( $texto = '—' ) {
	return '<span class="assistec-user-vacio">' . esc_html( $texto ) . '</span>';
}

function assistec_pastilla_estado_usuario( $estado ) {
	if ( ! in_array( $estado, array( 'activa', 'inactiva' ), true ) ) {
		return assistec_columna_usuario_vacia();
	}
	return '<span class="assistec-user-pill assistec-user-pill--' . esc_attr( $estado ) . '">'
		. esc_html( assistec_etiqueta_estado_suscripcion( $estado ) )
		. '</span>';
}

add_filter( 'manage_users_custom_column', 'assistec_columna_usuarios_red', 10, 3 );

function assistec_columna_usuarios_red( $output, $column_name, $user_id ) {
	if ( ! in_array( $column_name, array( 'assistec_red', 'assistec_estado' ), true ) ) {
		return $output;
	}

	$ctx = assistec_contexto_columna_usuario( $user_id );

	if ( 'assistec_red' === $column_name ) {
		if ( $ctx['es_taller'] ) {
			$padre_id = assistec_id_padre_taller( $user_id );
			$padre    = $padre_id ? get_userdata( $padre_id ) : false;
			if ( ! $padre ) {
				return assistec_columna_usuario_vacia( 'Sin red' );
			}
			$enlace = get_edit_user_link( $padre_id );
			$nombre = esc_html( $padre->display_name );
			return $enlace ? '<a href="' . esc_url( $enlace ) . '">' . $nombre . '</a>' : $nombre;
		}
		if ( $ctx['es_red'] ) {
			return '<span class="assistec-user-pill assistec-user-pill--matriz">Matriz</span>';
		}
		return assistec_columna_usuario_vacia();
	}

	if ( ! $ctx['es_red'] && ! $ctx['es_taller'] ) {
		return assistec_columna_usuario_vacia();
	}

	return assistec_pastilla_estado_usuario( $ctx['estado'] );
}
