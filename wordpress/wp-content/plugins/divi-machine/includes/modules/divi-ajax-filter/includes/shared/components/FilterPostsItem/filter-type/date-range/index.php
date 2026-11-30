<?php 

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* DATE SETTINGS */
if(isset($module_attrs)){
  $daf_date_settings = $module_attrs["date"]["advanced"];
}
$daf_date_range_single = $daf_date_settings["single"]["desktop"]["value"] ?? 'on';
$daf_date_range_format = $daf_date_settings["format"]["desktop"]["value"] ?? 'MM/DD/YYYY';
$daf_php_format = convert_js_format_to_php($daf_date_range_format);
$daf_date_range_placeholder = $daf_date_settings["placeholder"]["desktop"]["value"] ?? 'Pick a date or date range';
$daf_date_disable_dates = $daf_date_settings["disable"]["desktop"]["value"] ?? 'none';
$daf_date_range_language = $daf_date_settings["locale"]["desktop"]["value"] ?? 'en-GB';


$daf_language_file_path = DE_DF_PATH . 'divi/divi-5/server/Modules/FilterPostsItem/languages.json'; 
$daf_language_data = file_get_contents($daf_language_file_path); 
$daf_translations = json_decode($daf_language_data, true);
$daf_apply_label = isset($daf_translations[$daf_date_range_language]['applyLabel']) ? $daf_translations[$daf_date_range_language]['applyLabel'] : 'Apply'; 
$daf_cancel_label = isset($daf_translations[$daf_date_range_language]['cancelLabel']) ? $daf_translations[$daf_date_range_language]['cancelLabel'] : 'Cancel'; 
$daf_days_of_week = isset($daf_translations[$daf_date_range_language]['days']) ? json_encode($daf_translations[$daf_date_range_language]['days']) : json_encode(["Su", "Mo", "Tu", "We", "Th", "Fr", "Sa"]); 
$daf_month_names = isset($daf_translations[$daf_date_range_language]['months']) ? json_encode($daf_translations[$daf_date_range_language]['months']) : json_encode(["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"]);
     


    // if acf_type is date_picker or date_time_picker, else echo error message 
    if ( $acf_type != 'date_picker' && $acf_type != 'date_time_picker' && $acf_type != 'date' ) { 
      printf( '<div style="color: white; background-color: #ff2727db; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 10px;">%s</div>', esc_html__( "Error: Filter type value is incompatible with the ACF field selected. Please make sure your ACF Field type is Date Picker or Date Time Picker.", 'divi-machine' ) ); 
    } else { 
      $daf_current_value = ''; 
      if ( isset( $queryvar ) && !empty( $queryvar )) {
        $daf_exploded_value = explode(';', $queryvar);
        if(is_array($daf_exploded_value) && count($daf_exploded_value) === 2){
          $daf_current_value = gmdate($daf_php_format, strtotime($daf_exploded_value[0])).' - '.gmdate($daf_php_format, strtotime($daf_exploded_value[1])); 
        }
        else{
          $daf_current_value = gmdate($daf_php_format, strtotime($queryvar)); 
        }
      }

      $daf_acf_name_id = $acf_get['name']; 
      // remove special characters from acf_name_id 
      $daf_acf_name_id = preg_replace('/[^A-Za-z0-9\-_]/', '', $daf_acf_name_id);
?> 
    <fieldset>
        <legend class="et_pb_contact_field_options_title <?php echo esc_attr( $label_css ) ?>">
            <?php echo esc_html( $custom_label_final ); ?>
        </legend>
    <div class="et_pb_contact_field divi-filter-item" data-type="<?php echo esc_attr( $acf_type );?>" data-filtertype="datepicker" style="display: flex;"> 
          <label class="datepicker-label" data-value="<?php echo esc_attr($daf_current_value);?>" title="<?php echo esc_attr( $daf_acf_name_id ); ?>" for="<?php echo esc_attr( $daf_acf_name_id ) . '_' . esc_attr( $num ); ?>">
          <span class="visually-hidden"><?php echo esc_attr($daf_date_range_placeholder);?></span>
        </label>
        <input
          id="<?php echo esc_attr( $daf_acf_name_id ) . '_' . esc_attr( $num ); ?>"
          type="text"
          class="divi-acf js-datepicker"
          placeholder="<?php echo esc_attr($daf_date_range_placeholder); ?>"
          data-filtertype="datepicker"
          data-filter-option="<?php echo esc_attr( $daf_acf_name_id ); ?>"
          data-date_format="<?php echo esc_attr($daf_date_range_format); ?>"
          data-field_type="<?php echo ($daf_date_range_single == 'on') ? 'single' : 'range'; ?>"
          name="<?php echo esc_attr( $daf_acf_name_id ) . '_' . esc_attr( $num ); ?>"
          data-name="<?php echo esc_attr( $daf_acf_name_id ); ?>"
          value="<?php echo esc_attr($daf_current_value); ?>"

          data-single="<?php echo ($daf_date_range_single == 'on') ? 'true' : 'false'; ?>"
          data-format="<?php echo esc_attr($daf_date_range_format); ?>"
          data-disable-dates="<?php echo esc_attr($daf_date_disable_dates); ?>"
          data-locale="<?php echo esc_attr($daf_date_range_language); ?>"
          data-apply-label="<?php echo esc_attr($daf_apply_label); ?>"
          data-cancel-label="<?php echo esc_attr($daf_cancel_label); ?>"
          data-days-of-week='<?php echo esc_attr($daf_days_of_week); ?>'
          data-month-names='<?php echo esc_attr($daf_month_names); ?>'
          style="width: 100%;"
        />
    </div> 
    </fieldset>

    <?php  
    
    ob_start();
    ?> 
    jQuery(document).ready(function($) { 
      initializeDateRangePicker(); 

      function initializeDateRangePicker() { 
        var $dateInput = $('#<?php echo esc_attr( $daf_acf_name_id ) . '_' . esc_attr( $num ); ?>');
        if (!$dateInput.length) {
          return;
        }
        var moveNamespace = '.dafDatePickerMove_<?php echo esc_attr( $num ); ?>';
        var bindMoveWhileOpen = function(pickerInstance) {
          if (!pickerInstance || pickerInstance.__dafMoveBound) {
            return;
          }

          var movePicker = function() {
            if (pickerInstance && typeof pickerInstance.move === 'function') {
              pickerInstance.move();
            }
          };

          var stopMove = function() {
            $(window).off('scroll' + moveNamespace + ' resize' + moveNamespace);
          };

          $dateInput
            .off('show.daterangepicker' + moveNamespace)
            .on('show.daterangepicker' + moveNamespace, function() {
              if (pickerInstance.container && typeof pickerInstance.container.css === 'function') {
                pickerInstance.container.css('z-index', 100000);
              }
              $(window)
                .off('scroll' + moveNamespace + ' resize' + moveNamespace)
                .on('scroll' + moveNamespace + ' resize' + moveNamespace, movePicker);
              setTimeout(movePicker, 0);
            });

          $dateInput
            .off('hide.daterangepicker' + moveNamespace + ' apply.daterangepicker' + moveNamespace + ' cancel.daterangepicker' + moveNamespace)
            .on('hide.daterangepicker' + moveNamespace + ' apply.daterangepicker' + moveNamespace + ' cancel.daterangepicker' + moveNamespace, stopMove);

          pickerInstance.__dafMoveBound = true;
        };

        $dateInput.daterangepicker({ 
          showDropdowns: true, 
          singleDatePicker: <?php echo ($daf_date_range_single == 'on') ? 'true' : 'false'; ?>, 
          autoUpdateInput: false, 
          autoApply: true, 
          locale: { 
            format: '<?php echo esc_attr($daf_date_range_format); ?>', 
            applyLabel: '<?php echo esc_attr($daf_apply_label); ?>', 
            cancelLabel: '<?php echo esc_attr($daf_cancel_label); ?>', 
            daysOfWeek: <?php echo wp_json_encode( $daf_days_of_week ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */ ?>, 
            monthNames: <?php echo wp_json_encode( $daf_month_names ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */ ?> 
          }, 
          <?php if ($daf_date_disable_dates == 'disable_past') { ?> 
            minDate: new Date('<?php echo esc_attr(gmdate('Y-m-d')); ?>'), 
          <?php } elseif ($daf_date_disable_dates == 'disable_future') { ?> 
            maxDate: new Date('<?php echo esc_attr(gmdate('Y-m-d')); ?>'), 
          <?php } ?> 
        }, function(start, end, label) { 
          var start_date = start.format('<?php echo esc_js($daf_date_range_format); ?>'); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
          var end_date = end.format('<?php echo esc_js($daf_date_range_format); ?>'); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
          $dateInput.attr('data-start_date', start_date); 
          $dateInput.attr('data-end_date', end_date);

          // Only trigger filter when module is "on change" (sync). For "on submit", filter runs on button click only.
          var isOnChange = typeof window.dafIsDateFilterOnChange === 'function' && window.dafIsDateFilterOnChange($dateInput);
          if (!isOnChange) { return; }

          // Trigger change explicitly when selection is complete.
          // This ensures "on change" update still works if third-party apply handlers throw errors.
          var fieldType = ($dateInput.attr('data-field_type') || '').toString();
          if (fieldType === 'range') {
            if (start_date !== end_date) {
              if (typeof window.dafForceFilterRun === 'function') {
                window.dafForceFilterRun('datepicker-callback-range-complete');
              } else {
                $dateInput.trigger('change');
              }
            }
          } else {
            if (typeof window.dafForceFilterRun === 'function') {
              window.dafForceFilterRun('datepicker-callback-single-complete');
            } else {
              $dateInput.trigger('change');
            }
          }
        }); 

        $('#<?php echo esc_attr( $daf_acf_name_id ) . '_' . esc_attr( $num ); ?>').on('apply.daterangepicker', function(ev, picker) { 
          <?php if ($daf_date_range_single == 'on') { ?> 
            $(this).val(picker.startDate.format('<?php echo esc_attr($daf_date_range_format); ?>')) 
          <?php } else { ?> 
            $(this).val(picker.startDate.format('<?php echo esc_attr($daf_date_range_format); ?>') + ' - ' + picker.endDate.format('<?php echo esc_attr($daf_date_range_format); ?>')); 
          <?php } ?>
        }); 

        bindMoveWhileOpen($dateInput.data('daterangepicker'));
      } 
    }); 
    <?php
    $daf_inline_js = trim( (string) ob_get_clean() );
    if ( $daf_inline_js !== '' ) {
        if ( ! wp_script_is( 'daf-template-inline-script', 'registered' ) ) {
            wp_register_script( 'daf-template-inline-script', false, array( 'jquery' ), null, true );
        }
        wp_enqueue_script( 'daf-template-inline-script' );
        wp_add_inline_script( 'daf-template-inline-script', $daf_inline_js, 'after' );
    }
    
    }
