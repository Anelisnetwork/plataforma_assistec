<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$select2                             = $selectSettings['enableSelect2']['desktop']['value'] ?? 'off';
$acf_multi_use_select2_placeholder = isset( $acf_is_multiple_select ) && $acf_is_multiple_select;
$daf_placeholder_selected           = isset( $placeholder_value ) && preg_match( '/\bselected\b/i', (string) $placeholder_value );

// One canonical id for markup + JS (avoids # selector drift vs esc_html/esc_attr).
$daf_select_dom_id = isset( $select_id, $num ) ? ( (string) $select_id . '_' . (string) $num ) : '';

?>
<fieldset>
<legend class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ); ?>"><?php echo esc_html( $custom_label_final ); ?></legend>

<div class="et_pb_contact_field divi-filter-item" data-type="<?php echo esc_attr( $data_type ); ?>" data-filtertype="select" name="<?php echo esc_attr( $select_name ); ?>" data-field_type="select" data-filter-option="<?php echo esc_attr( $filter_option ); ?>" data-filter-count="<?php echo esc_attr( $radio_show_count ); ?>" data-show-empty="<?php echo esc_attr( $radio_show_empty ); ?>" data-filter-name="<?php echo esc_attr( $filter_name ); ?>">
		<label class="visually-hidden" for="<?php echo esc_attr( $daf_select_dom_id ); ?>"><?php echo esc_attr( $filter_option ); ?></label>
		<select id="<?php echo esc_attr( $daf_select_dom_id ); ?>" class="divi-acf et_pb_contact_select" data-filtertype="<?php echo esc_attr( $filtertype ); ?>" data-field_type="select" name="<?php echo esc_attr( $daf_select_dom_id ); ?>" data-name="<?php echo esc_attr( $filter_option ); ?>" <?php echo esc_attr( $select_multiple ); ?><?php if ( 'on' === $select2 && isset( $select_placeholder ) && '' !== trim( (string) $select_placeholder ) ) { ?> data-placeholder="<?php echo esc_attr( $select_placeholder ); ?>" data-placeholder-text="<?php echo esc_attr( $select_placeholder ); ?>"<?php } ?>>
		<?php if ( ! $acf_multi_use_select2_placeholder ) { ?>
		<option value="" <?php selected( $daf_placeholder_selected ); ?>><?php echo ( 'on' === $select2 ) ? '' : esc_html( $select_placeholder ); ?></option>
		<?php } ?>

		<?php
		if ( $select_options ) {
			foreach ( $select_options as $option ) {
				if ( isset( $option['type'] ) && 'optgroup_start' === $option['type'] ) {
					?>
					<optgroup label="<?php echo esc_attr( $option['label'] ); ?>">
					<?php
				} elseif ( isset( $option['type'] ) && 'optgroup_end' === $option['type'] ) {
					?>
					</optgroup>
					<?php
				} else {
					?>
					<option id="<?php echo esc_attr( $option['id'] ) . '_' . esc_attr( $num ); ?>" <?php echo wp_kses_post( $option['data_parent'] ); ?> value="<?php echo esc_attr( $option['value'] ); ?>" <?php echo esc_html( $option['selected'] ); ?>><?php echo esc_html( $option['prefix'] ) . esc_html( $option['name'] ); ?></option>
					<?php
				}
			}
		}
		?>
	</select>
</div>
</fieldset>
<?php

if ( 'on' === $select2 ) {
	ob_start();
	?>
	jQuery(document).ready(function ($) {
		var dafSelId = <?php echo wp_json_encode( $daf_select_dom_id ); ?>;
		var dafEl = dafSelId ? document.getElementById(dafSelId) : null;
		var $dafSel = dafEl ? $(dafEl) : $();
		if (!$dafSel.length) {
			return;
		}
		var $dafDropdownParent = $dafSel.closest('.search_filter_cont');
		if (!$dafDropdownParent.length) {
			$dafDropdownParent = $dafSel.parent();
		}
		var ph = ($dafSel.attr('data-placeholder-text') || '').trim();
		var dafIsMultiple = $dafSel.prop('multiple');
		var dafSyncMultiplePlaceholder = function () {
			if (!dafIsMultiple || !ph) {
				return;
			}
			var hasValue = ($dafSel.val() || []).length > 0;
			var $search = $dafSel.next('.select2-container').find('.select2-search__field');
			$search.attr('placeholder', hasValue ? '' : ph);
			$search.css('width', hasValue ? '' : '100%');
		};
		var dafSelOpts = {
			width: '100%',
			dropdownParent: $dafDropdownParent
		};
		if (ph) {
			dafSelOpts.placeholder = dafIsMultiple ? {
				id: '',
				text: ph
			} : ph;
		}
		if ($dafSel.hasClass('select2-hidden-accessible')) {
			try {
				$dafSel.select2('destroy');
			} catch (e) {}
		}
		$dafSel.select2(dafSelOpts).on('change select2:open select2:close', dafSyncMultiplePlaceholder);
		dafSyncMultiplePlaceholder();
	});
	<?php
	$daf_inline_js = trim( (string) ob_get_clean() );
	if ( '' !== $daf_inline_js ) {
		if ( ! wp_script_is( 'daf-template-inline-script', 'registered' ) ) {
			wp_register_script( 'daf-template-inline-script', false, array( 'jquery' ), null, true );
		}
		wp_enqueue_script( 'daf-template-inline-script' );
		wp_add_inline_script( 'daf-template-inline-script', $daf_inline_js, 'after' );
	}
}
