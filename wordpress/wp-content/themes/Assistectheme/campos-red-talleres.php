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
		'key'      => 'group_assistec_licencia_red',
		'title'    => 'Licencia de la red',
		'fields'   => array(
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
		'position' => 'normal',
		'active'   => true,
	) );

	acf_add_local_field_group( array(
		'key'      => 'group_assistec_vinculo_taller',
		'title'    => 'Red del taller',
		'fields'   => array(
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
				'ui'            => 0,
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
		'position' => 'normal',
		'active'   => true,
	) );
}

add_action( 'acf/input/admin_head', 'assistec_estilo_campos_licencia' );

function assistec_estilo_campos_licencia() {
	echo '<style>
		.acf-fields.-left > .acf-field-field_assistec_red_precio_unitario > .acf-input,
		.acf-fields.-left > .acf-field-field_assistec_red_fecha_compra > .acf-input,
		.acf-fields.-left > .acf-field-field_assistec_red_limite_licencias > .acf-input,
		.acf-fields.-left > .acf-field-field_assistec_red_estado_suscripcion > .acf-input {
			width: 260px !important;
			max-width: 260px !important;
		}
		[data-key="field_assistec_taller_id_padre"] .select2-container,
		[data-key="field_assistec_taller_id_padre"] select,
		.acf-fields.-left > .acf-field-field_assistec_taller_estado_suscripcion > .acf-input {
			width: 260px !important;
			max-width: 260px !important;
		}
		.acf-field-field_assistec_red_precio_unitario input,
		.acf-field-field_assistec_red_limite_licencias input,
		.acf-field-field_assistec_red_fecha_compra input,
		.acf-field-field_assistec_red_estado_suscripcion select,
		.acf-field-field_assistec_taller_estado_suscripcion select {
			width: 100% !important;
			max-width: 100% !important;
			box-sizing: border-box;
		}
	</style>';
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
