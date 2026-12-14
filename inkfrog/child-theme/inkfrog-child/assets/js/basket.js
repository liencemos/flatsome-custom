/* Inkfrog basket drawer (quantity stepper, quick add) and browser-stored wishlist. */
(function ($) {
	'use strict';

	var cfg = window.ifBasket || {};

	function applyFragments(data) {
		if (!data || !data.fragments) return;
		$.each(data.fragments, function (selector, html) {
			$(selector).replaceWith(html);
		});
		$(document.body).trigger('wc_fragments_refreshed');
		markWishlist();
	}

	function post(endpoint, payload, $busy) {
		if (!cfg.ajax) return;
		$busy.addClass('is-busy');
		return $.post(cfg.ajax.replace('%%endpoint%%', endpoint), payload)
			.done(applyFragments)
			.fail(function (xhr) {
				var data = xhr.responseJSON && xhr.responseJSON.data;
				$busy.find('.if-basket__error').remove();
				$('<p class="if-basket__error" role="alert"></p>')
					.text((data && data.message) || 'Something went wrong. Please try again.')
					.appendTo($busy);
			})
			.always(function () { $busy.removeClass('is-busy'); });
	}

	$(document).on('click', '.if-item [data-if-qty]', function () {
		var $item = $(this).closest('.if-item');
		post('if_cart_qty', { key: $item.data('key'), qty: $(this).data('if-qty') }, $item);
	});

	$(document).on('submit', '.if-quick', function (e) {
		e.preventDefault();
		var $form = $(this);
		post('if_quick_add', { product_id: $form.data('product'), size: $form.find('select').val() }, $form.closest('.if-also__item'));
	});

	$(document).on('submit', '.if-look__card', function (e) {
		e.preventDefault();
		var $form = $(this);
		var size = $form.find('input[name="size"]:checked').val();
		var req = size && post('if_quick_add', { product_id: $form.data('product'), size: size, color: $form.data('color') }, $form);
		if (!req) return;
		req.done(function (data) {
			if (!data || !data.fragments) return;
			$form.trigger('if:look-close');
			$('.header-cart-link').filter(':visible').first().trigger('click');
		});
	});

	$(function () {
		if ($('body').hasClass('if-open-basket')) {
			setTimeout(function () { $('.header-cart-link').filter(':visible').first().trigger('click'); }, 400);
		}
	});

	// Wishlist
	var KEY = 'inkfrogWishlist';

	function readList() {
		try { return JSON.parse(window.localStorage.getItem(KEY)) || []; } catch (err) { return []; }
	}

	function writeList(list) {
		try { window.localStorage.setItem(KEY, JSON.stringify(list)); } catch (err) { /* storage unavailable */ }
	}

	function markWishlist() {
		var list = readList();
		var $page = $('.if-wishlist');
		if ($page.length) {
			// Forget designs that no longer exist; hidden or sold-out ones stay saved.
			var known = String($page.data('known') || '').split(',').map(Number);
			var kept = list.filter(function (id) { return known.indexOf(id) !== -1; });
			if (kept.length !== list.length) writeList(list = kept);
		}
		$('[data-if-wish]').each(function () {
			var on = list.indexOf(Number($(this).data('if-wish'))) !== -1;
			$(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
		});
		$('.if-wish-count').text(list.length).prop('hidden', !list.length);
		if ($page.length) {
			$page.find('.product').each(function () {
				var match = /(?:^|\s)post-(\d+)(?:\s|$)/.exec(this.className);
				$(this).toggle(!!match && list.indexOf(Number(match[1])) !== -1);
			});
			$page.addClass('is-ready').toggleClass('is-empty', !$page.find('.product:visible').length);
		}
	}

	$(document).on('click', '[data-if-wish]', function (e) {
		e.preventDefault();
		e.stopPropagation();
		var id = Number($(this).data('if-wish'));
		var list = readList();
		var at = list.indexOf(id);
		if (at === -1) list.push(id); else list.splice(at, 1);
		writeList(list);
		markWishlist();
	});

	$(markWishlist);
})(jQuery);
