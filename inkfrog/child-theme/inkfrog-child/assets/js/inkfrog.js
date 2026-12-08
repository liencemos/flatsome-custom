/* Inkfrog product page: fit pricing, color mockup swap, selected-option labels. */
(function ($) {
	'use strict';

	var dataEl = document.getElementById('if-product-data');
	if (!dataEl) return;
	var data = JSON.parse(dataEl.textContent);
	var $form = $('form.variations_form');
	if (!$form.length) return;

	function setAttr($el, name, value) {
		if (!$el.length || value === undefined) return;
		$el.attr(name, value);
		if ($el.attr('data-o_' + name) !== undefined) $el.attr('data-o_' + name, value);
	}

	function applyColor(slug) {
		var img = data.colors[slug];
		if (!img) return;
		var $gallery = $('.product-gallery, .woocommerce-product-gallery').first();
		var $main = $gallery.find('.woocommerce-product-gallery__image').first();
		var $img = $main.find('img').first();
		setAttr($img, 'src', img.src);
		setAttr($img, 'srcset', img.srcset);
		setAttr($img, 'data-src', img.full);
		setAttr($img, 'data-large_image', img.full);
		setAttr($main, 'data-thumb', img.thumb);
		setAttr($main.find('a').first(), 'href', img.full);
		setAttr($('.product-thumbnails img').first(), 'src', img.thumb);
		setAttr($('.product-thumbnails img').first(), 'srcset', '');
	}

	function applyFit(slug) {
		var fit = data.fits[slug];
		if (!fit) return;
		var $box = $('[data-if-price]');
		$box.find('.if-price__now').text(fit.price);
		$box.find('[data-if-off]').text(fit.off);
		$box.find('.if-badge').prop('hidden', !fit.off);
		$('.if-was').prop('hidden', !fit.off).find('del').text(fit.regular);
		$('[data-if-save]').text(fit.save);
		var $bubble = $('.product-gallery .badge-container, .product-images .badge-container').first();
		$bubble.find('.onsale').text(fit.off + '% OFF');
		$bubble.prop('hidden', !fit.off);
	}

	function labelSelection() {
		$form.find('.variations select').each(function () {
			var $select = $(this);
			var $label = $form.find('label[for="' + this.id + '"]');
			var text = $select.val() ? $select.find('option:selected').text() : '';
			var $value = $label.find('.if-selected');
			if (!$value.length) $value = $('<span class="if-selected"></span>').appendTo($label);
			$value.text(text ? ': ' + text : '');
		});
	}

	function sync() {
		// Run after WooCommerce resets/updates the gallery for the current selection.
		setTimeout(function () {
			applyColor($form.find('select[name="attribute_pa_color"]').val());
			applyFit($form.find('select[name="attribute_pa_fit"]').val());
			labelSelection();
		}, 0);
	}

	// Open the Reviews accordion item for rating clicks and review/comment hashes.
	function openReviews(hash) {
		var $title = $('#accordion-reviews-label');
		if (!$title.length) return false;
		if (!$title.hasClass('active')) $title.trigger('click');
		setTimeout(function () {
			var $target = typeof hash === 'string' ? $(hash).filter(':visible').first() : $();
			$('html, body').animate({ scrollTop: ($target.length ? $target : $title).offset().top - 120 }, 300);
		}, 350);
		return true;
	}
	$(document).on('click', '.if-byline__rating', function (e) {
		if (openReviews()) e.preventDefault();
	});
	if (/^#(reviews|respond|comment-\d+|tab-reviews)$/.test(window.location.hash)) {
		$(window).on('load', function () { openReviews(window.location.hash); });
	}

	$form.on('woocommerce_variation_has_changed found_variation reset_data change', 'select', sync);
	$form.on('woocommerce_variation_has_changed found_variation reset_data', sync);
	sync();
})(jQuery);

/* Native sticky header: give Flatsome scrolls, anchors and WooCommerce notices the pinned header's height. */
(function ($) {
	'use strict';

	var header = document.getElementById('header');
	if (!header) {
		return;
	}

	function headerOffset() {
		return header.offsetHeight + (parseFloat(getComputedStyle(header).top) || 0);
	}

	function syncOffset() {
		// Flatsome reads stickyHeaderHeight when it configures its scroll offsets on the first interaction.
		window.flatsomeVars = window.flatsomeVars || {};
		window.flatsomeVars.stickyHeaderHeight = header.offsetHeight;
		document.documentElement.style.setProperty('--flatsome--header--sticky-height', header.offsetHeight + 'px');
		if ($.scrollTo && $.scrollTo.defaults) {
			$.scrollTo.defaults.offset = -headerOffset();
		}
	}

	if ($.scroll_to_notices) {
		$.scroll_to_notices = function ($el) {
			if ($el.length) {
				$('html, body').animate({ scrollTop: $el.offset().top - headerOffset() - 16 }, 1000);
			}
		};
	}

	$(syncOffset);
	$(window).on('load resize orientationchange', syncOffset);
})(jQuery);
