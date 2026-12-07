(function ($) {
	'use strict';

	$(function () {
		var $el = $('#assistec_red_id');
		if (!$el.length) {
			return;
		}

		var opts = {
			width: '100%',
			placeholder: $el.find('option[value=""]').text() || '— Selecciona —',
			allowClear: false
		};

		if ($.fn.selectWoo) {
			$el.selectWoo(opts);
		} else if ($.fn.select2) {
			$el.select2(opts);
		}
	});
})(jQuery);
