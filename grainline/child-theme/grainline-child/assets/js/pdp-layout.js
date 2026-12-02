(function ($) {
	'use strict';
	const selector = '.gl-pdp-layout .gl-pdp-summary form.cart';

	function update(form) {
		const anchor = form.closest('.gl-pdp-summary').querySelector('.gl-pdp-buy-anchor');
		const button = form.querySelector('.single_add_to_cart_button');
		if (!anchor || !button || anchor.dataset.min === '') return;

		const variation = $(form).data('glPdpVariation');
		const quantity = Math.max(0, Number(form.querySelector('input.qty')?.value || 1));
		const price = variation ? variation.display_price : Number(anchor.dataset.min);
		const total = new Intl.NumberFormat(document.documentElement.lang || undefined, {
			style: 'currency',
			currency: anchor.dataset.currency,
			minimumFractionDigits: Number(anchor.dataset.decimals),
			maximumFractionDigits: Number(anchor.dataset.decimals)
		}).format(price * quantity);
		const from = !variation && form.classList.contains('variations_form') ? anchor.dataset.from + ' ' : '';
		button.textContent = anchor.dataset.add + ' • ' + from + total;
	}

	$(document).on('found_variation reset_data', selector, function (event, variation) {
		$(this).data('glPdpVariation', event.type === 'found_variation' ? variation : null);
		update(this);
	}).on('change input', selector + ' input.qty', function () {
		update(this.form);
	});

	$(function () {
		document.querySelectorAll(selector).forEach(function (form) {
			update(form);
			const jump = form.closest('.gl-pdp-summary').querySelector('.gl-pdp-jump');
			if (jump && 'IntersectionObserver' in window) {
				new IntersectionObserver(function (entries) {
					jump.classList.toggle('gl-pdp-jump--near-form', entries[0].isIntersecting);
				}).observe(form.querySelector('.single_add_to_cart_button') || form);
			}
		});
	});
})(jQuery);
