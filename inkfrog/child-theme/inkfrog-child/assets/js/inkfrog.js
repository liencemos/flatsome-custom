/* Inkfrog product page: fit/default pricing, color mockup swap, live ATC total, Design Group color persistence (direct links), compact Merchzine reviews. */
(function ($) {
	'use strict';

	var dataEl = document.getElementById('if-product-data');
	var data = dataEl ? JSON.parse(dataEl.textContent) : { fits: {}, colors: {}, basePrice: 0, currency: '$' };
	var $form = $('form.variations_form');

	function setAttr($el, name, value) {
		if (!$el.length || value === undefined) return;
		$el.attr(name, value);
		if ($el.attr('data-o_' + name) !== undefined) $el.attr('data-o_' + name, value);
	}

	function getColorSelect() {
		var $sel = $form.find('select[name="attribute_pa_color"]');
		if (!$sel.length) $sel = $form.find('select[name="attribute_color"]');
		return $sel;
	}

	function applyColor(slug) {
		var img = slug && data.colors ? data.colors[slug] : null;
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
		var fit = slug && data.fits ? data.fits[slug] : null;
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

	function formatMoney(amount) {
		if (typeof window.ifMoney === 'function') return window.ifMoney(amount);
		var cur = data.currency || '$';
		return cur + (parseFloat(amount) || 0).toFixed(2);
	}

	if ($form.length) {
		var sync = function () {
			setTimeout(function () {
				applyColor(getColorSelect().val());
				applyFit($form.find('select[name="attribute_pa_fit"]').val());
				labelSelection();
			}, 0);
		};

		$form.on('found_variation', function (e, variation) {
			if (variation && typeof variation.display_price === 'number') {
				var $box = $('[data-if-price]');
				$box.find('.if-price__now').text(formatMoney(variation.display_price));
				if (variation.display_regular_price > variation.display_price) {
					var off = Math.round(((variation.display_regular_price - variation.display_price) / variation.display_regular_price) * 100);
					$box.find('[data-if-off]').text(off);
					$box.find('.if-badge').prop('hidden', false);
					$('.if-was').prop('hidden', false).find('del').text(formatMoney(variation.display_regular_price));
					$('[data-if-save]').text(formatMoney(variation.display_regular_price - variation.display_price));
				} else {
					$box.find('.if-badge').prop('hidden', true);
					$('.if-was').prop('hidden', true);
				}
			}
			sync();
		});

		$form.on('reset_data', sync);
		$form.on('woocommerce_variation_has_changed change', 'select', sync);
		sync();
	}

	/* Keep selected color (?color=...) when navigating Gender/Fit Design Group links (direct navigation, no AJAX). */
	$(document).on('click', '.if-dg [data-if-dg-link]', function () {
		var colorVal = getColorSelect().val();
		if (!colorVal || !this.href) return;
		try {
			var u = new URL(this.href, window.location.origin);
			u.searchParams.set('color', colorVal);
			this.href = u.toString();
		} catch (err) { /* ignore invalid URL */ }
	});

	/* Compact Merchzine-style PDP Reviews interactivity. */
	var $rv = $('[data-if-reviews]');
	if ($rv.length) {
		var $starBtns = $rv.find('.if-rv__star-btn');
		var $formWrap = $rv.find('[data-if-rv-form]');
		var $filterBar = $rv.find('[data-if-rv-filterbar]');
		var $filterLabel = $rv.find('[data-if-rv-filterlabel]');
		var $items = $rv.find('.if-rv__item');
		var $emptyMsg = $rv.find('[data-if-rv-empty]');
		var activeFilter = 'all';

		function lightStars(n) {
			$starBtns.each(function () {
				$(this).toggleClass('is-lit', parseInt($(this).data('if-rate'), 10) <= n);
			});
		}

		$starBtns.on('mouseenter focus', function () {
			lightStars(parseInt($(this).data('if-rate'), 10));
		});
		$rv.find('.if-rv__star-boxes').on('mouseleave', function () {
			var chosen = parseInt($formWrap.find('select#rating').val(), 10) || 0;
			lightStars(chosen);
		});
		$starBtns.on('click', function () {
			var r = parseInt($(this).data('if-rate'), 10);
			lightStars(r);
			$formWrap.prop('hidden', false);
			var $wcStar = $formWrap.find('.stars a.star-' + r);
			if ($wcStar.length) {
				$wcStar.trigger('click');
			} else {
				$formWrap.find('select#rating').val(String(r)).trigger('change');
			}
			var $ta = $formWrap.find('textarea#comment');
			if ($ta.length) {
				$('html, body').animate({ scrollTop: $formWrap.offset().top - 100 }, 260);
				$ta.trigger('focus');
			}
		});

		function applyFilter(key) {
			activeFilter = (activeFilter === String(key) && key !== 'all') ? 'all' : String(key);
			$rv.find('[data-if-rv-filter]').each(function () {
				var k = String($(this).data('if-rv-filter'));
				var on = k === activeFilter && activeFilter !== 'all';
				$(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
			});

			var shown = 0;
			$items.each(function () {
				var rating = parseInt($(this).data('rating'), 10);
				var match = true;
				if (activeFilter === 'favorable') match = rating >= 4;
				else if (activeFilter === 'critical') match = rating <= 3;
				else if (activeFilter !== 'all') match = rating === parseInt(activeFilter, 10);
				$(this).prop('hidden', !match);
				if (match) shown++;
			});

			if (activeFilter === 'all') {
				$filterBar.prop('hidden', true);
			} else {
				var label = activeFilter === 'favorable'
					? 'Showing 5★ and 4★ reviews (' + shown + ')'
					: activeFilter === 'critical'
						? 'Showing 3★, 2★ and 1★ reviews (' + shown + ')'
						: 'Showing ' + activeFilter + '★ reviews (' + shown + ')';
				$filterLabel.text(label);
				$filterBar.prop('hidden', false);
			}
			$emptyMsg.prop('hidden', shown > 0);
		}

		$rv.on('click', '[data-if-rv-filter]', function () {
			applyFilter($(this).data('if-rv-filter'));
		});

		$rv.on('click', '.if-rv__toggle-full', function () {
			var $btn = $(this);
			var $body = $btn.siblings('.if-rv__feat-body');
			var expanded = $btn.data('expanded') === true;
			$body.text(expanded ? $body.data('short') : $body.data('full'));
			$btn.text(expanded ? 'Show Full Review' : 'Show Less').data('expanded', !expanded);
		});

		$rv.find('[data-if-helpful]').each(function () {
			var $btn = $(this);
			var id = $btn.data('if-helpful');
			var storeKey = 'if_rv_help_' + id;
			try {
				if (window.localStorage && localStorage.getItem(storeKey)) {
					$btn.addClass('is-voted').find('[data-count]').text('1');
				}
			} catch (err) { /* ignore storage errors */ }
			$btn.on('click', function () {
				if ($btn.hasClass('is-voted')) return;
				var c = parseInt($btn.find('[data-count]').text(), 10) || 0;
				$btn.addClass('is-voted').find('[data-count]').text(String(c + 1));
				try {
					if (window.localStorage) localStorage.setItem(storeKey, '1');
				} catch (err) { /* ignore storage errors */ }
			});
		});
	}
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

/* Shared money formatter for the visitor's display currency (see inc/currency.php). */
window.ifMoney = function (amount) {
	var c = (window.ifShop && window.ifShop.money) || { rate: 1, decimals: 2, format: '%1$s%2$s', thousand: ',', decimal: '.', symbol: '$' };
	var parts = (amount * c.rate).toFixed(c.decimals).split('.');
	parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, c.thousand);
	return c.format.replace('%1$s', c.symbol).replace('%2$s', parts.join(c.decimal));
};

/* PDP: live total on "Add to basket — $13.00" (fit, size and quantity). */
(function ($) {
	'use strict';

	var $form = $('form.cart').first();
	var $button = $form.find('.single_add_to_cart_button');
	if (!$button.length) return;
	var dataEl = document.getElementById('if-product-data');
	var data = dataEl ? JSON.parse(dataEl.textContent) : { fits: {} };
	var variation = null;
	var $price = $('<span class="if-atc__price"></span>');
	$button.wrapInner('<span class="if-atc__label"></span>').append($price);
	$form.find('.ux-quantity__button--minus').val('\u2212');

	function unitPrice() {
		if (variation && variation.display_price !== undefined) return variation.display_price;
		var fit = data.fits[$form.find('select[name="attribute_pa_fit"]').val()];
		if (fit) return fit.amount;
		var simple = parseFloat($form.data('if-price'));
		if (!isNaN(simple)) return simple;
		var base = parseFloat(data.basePrice);
		return !isNaN(base) && base > 0 ? base : null;
	}

	function update() {
		var unit = unitPrice();
		var qty = Math.max(1, parseInt($form.find('input.qty').val(), 10) || 1);
		$price.text(unit === null ? '' : '\u00a0\u2014 ' + window.ifMoney(unit * qty));
	}

	$form.on('found_variation', function (e, v) { variation = v; update(); });
	$form.on('reset_data hide_variation', function () { variation = null; setTimeout(update, 0); });
	$form.on('change input', 'input.qty, select', function () { setTimeout(update, 0); });
	$form.on('click', '.ux-quantity__button', function () { setTimeout(update, 0); });
	update();
})(jQuery);

/* Shop the look: pins open a product card next to the dot (bottom sheet on mobile). */
(function ($) {
	'use strict';

	function closeAll($scope) {
		$scope.find('.if-look__pin').attr('aria-expanded', 'false').removeClass('is-active');
		$scope.find('.if-look__card').prop('hidden', true);
		$scope.find('.if-look').addBack('.if-look').closest('.section').removeClass('if-look-open');
	}

	$(document).on('click', '.if-look__pin', function (e) {
		e.stopPropagation();
		var $pin = $(this);
		var $look = $pin.closest('.if-look');
		var wasOpen = $pin.attr('aria-expanded') === 'true';
		closeAll($look);
		if (wasOpen) return;
		var x = parseFloat(this.style.left);
		var y = parseFloat(this.style.top);
		$pin.attr('aria-expanded', 'true').addClass('is-active');
		$look.closest('.section').addClass('if-look-open');
		$('#' + $pin.attr('aria-controls'))
			.css({ left: x + '%', top: y + '%' })
			.toggleClass('is-flip', x > 55)
			.toggleClass('is-up', y > 55)
			.prop('hidden', false)
			.find('input, button').first().trigger('focus');
	});

	$(document).on('click', '.if-look__close', function () {
		$(this).closest('.if-look__card').trigger('if:look-close');
	});
	$(document).on('if:look-close', '.if-look__card', function () {
		closeAll($(this).closest('.if-look'));
	});
	$(document).on('change', '.if-look__size input', function () {
		$(this).closest('.if-look__card').find('.if-basket__error').remove();
	});
	$(document).on('submit', '.if-look__card', function () {
		var $form = $(this);
		$form.find('.if-basket__error').remove();
		if (!$form.find('input[name="size"]:checked').length) {
			$('<p class="if-basket__error" role="alert"></p>').text('Please choose a size.').appendTo($form);
		}
	});
	$(document).on('click', function (e) {
		if (!$(e.target).closest('.if-look__card, .if-look__pin').length) closeAll($(document));
	});
	$(document).on('keydown', function (e) {
		if (e.key === 'Escape') closeAll($(document));
	});
})(jQuery);

/* Header search: typing placeholder + popular search chips before the first keystroke. */
(function ($) {
	'use strict';

	var cfg = window.ifShop || {};
	var hints = cfg.searchHint || [];
	var $fields = $('.header-wrapper .search-field, #search-lightbox .search-field');
	if (!$fields.length) return;

	$fields.each(function () {
		var $field = $(this);
		var $form = $field.closest('form');
		if (cfg.popular && cfg.popular.length) {
			var $pop = $('<div class="if-search-pop" hidden><p class="if-search-pop__title"></p><div class="if-search-pop__chips"></div></div>');
			$pop.find('.if-search-pop__title').text(cfg.popularTitle || 'Popular searches');
			$.each(cfg.popular, function (i, term) {
				$('<button type="button" class="if-chip"></button>').text(term).appendTo($pop.find('.if-search-pop__chips'));
			});
			$form.parent().addClass('if-search-wrap').append($pop);
			var toggle = function () { $pop.prop('hidden', !$field.is(':focus') || !!$field.val()); };
			$field.on('focus input', toggle).on('blur', function () { setTimeout(toggle, 150); });
			$pop.on('mousedown', function (e) { e.preventDefault(); });
			$pop.on('click', '.if-chip', function () {
				$field.val($(this).text()).trigger('input');
				$form.trigger('submit');
			});
		}
	});

	if (!hints.length) return;
	var base = 'Search ';
	var fallback = base + hints.slice(0, 3).join(', ') + '\u2026';
	if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		$fields.attr('placeholder', fallback);
		return;
	}
	var word = 0;
	var chars = 0;
	var deleting = false;
	function tick() {
		var text = hints[word];
		chars += deleting ? -1 : 1;
		$fields.filter(function () { return !$(this).is(':focus'); }).attr('placeholder', base + text.slice(0, chars) + (deleting || chars < text.length ? '' : '\u2026'));
		var delay = deleting ? 45 : 95;
		if (!deleting && chars >= text.length) { deleting = true; delay = 1600; }
		else if (deleting && chars <= 0) { deleting = false; word = (word + 1) % hints.length; delay = 300; }
		setTimeout(tick, delay);
	}
	$fields.on('focus', function () { $(this).attr('placeholder', fallback); });
	tick();
})(jQuery);

/* Announcement bar close (remembered for the browser session). */
(function ($) {
	'use strict';

	$(document).on('click', '.if-promo__close', function () {
		try { window.sessionStorage.setItem('ifPromoClosed', '1'); } catch (err) { /* storage unavailable */ }
		document.documentElement.classList.add('if-promo-closed');
		$(window).trigger('resize');
	});
})(jQuery);

/* Footer newsletter: submit without leaving the page (falls back to a normal POST). */
(function ($) {
	'use strict';

	$(document).on('submit', '.if-newsletter', function (e) {
		if (!window.fetch || !window.FormData) return;
		e.preventDefault();
		var form = this;
		var body = new FormData(form);
		body.append('ajax', '1');
		form.classList.add('is-busy');
		fetch(form.action, { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				$(form).find('.if-newsletter__done').text(res.message);
				form.classList.toggle('is-done', true);
				form.classList.toggle('is-error', !res.success);
				if (res.success) form.reset();
			})
			.catch(function () { form.submit(); })
			.then(function () { form.classList.remove('is-busy'); });
	});
})(jQuery);
