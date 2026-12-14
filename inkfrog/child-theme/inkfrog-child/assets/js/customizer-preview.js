(function ($) {
	'use strict';

	if (!window.wp || !wp.customize) {
		return;
	}

	wp.customize('if_color_palette', function (value) {
		value.bind(function (to) {
			$('body')
				.removeClass('if-palette-stacked if-palette-agronomy')
				.addClass('if-palette-' + (to === 'agronomy' ? 'agronomy' : 'stacked'));
		});
	});

	wp.customize('if_label_font', function (value) {
		value.bind(function (to) {
			$('body')
				.removeClass('if-labels-saira if-labels-mono')
				.addClass('if-labels-' + (to === 'mono' ? 'mono' : 'saira'));
		});
	});
})(jQuery);
