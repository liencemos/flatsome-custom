(function ($) {
	'use strict';

	if (!window.wp || !wp.customize) {
		return;
	}

	wp.customize('if_color_palette', function (value) {
		value.bind(function (to) {
			$('body')
				.removeClass('if-palette-stacked if-palette-agronomy if-palette-varsity')
				.addClass('if-palette-' + (['agronomy', 'varsity'].indexOf(to) > -1 ? to : 'stacked'));
		});
	});

	wp.customize('if_font_set', function (value) {
		value.bind(function (to) {
			$('body')
				.removeClass('if-fonts-etsy if-fonts-podezzy if-fonts-classic')
				.addClass('if-fonts-' + (['podezzy', 'classic'].indexOf(to) > -1 ? to : 'etsy'));
		});
	});

	wp.customize('if_label_font', function (value) {
		value.bind(function (to) {
			$('body')
				.removeClass('if-labels-set if-labels-saira if-labels-mono')
				.addClass('if-labels-' + (['saira', 'mono'].indexOf(to) > -1 ? to : 'set'));
		});
	});
})(jQuery);
