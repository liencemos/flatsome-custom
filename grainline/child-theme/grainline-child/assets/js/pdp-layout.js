(function ($) {
	'use strict';
	const selector = '.gl-pdp-layout .gl-pdp-summary form.cart';
	const pricing = window.glPdpPricing;

	function update(form) {
		const button = form.querySelector('.single_add_to_cart_button');
		if (!pricing || !button || pricing.min === '') return;

		const variation = $(form).data('glPdpVariation');
		const quantity = Math.max(0, Number(form.querySelector('input.qty')?.value || 1));
		const price = variation ? variation.display_price : Number(pricing.min);
		const total = new Intl.NumberFormat(document.documentElement.lang || undefined, {
			style: 'currency',
			currency: pricing.currency,
			minimumFractionDigits: Number(pricing.decimals),
			maximumFractionDigits: Number(pricing.decimals)
		}).format(price * quantity);
		const from = !variation && form.classList.contains('variations_form') ? pricing.from + ' ' : '';
		button.textContent = pricing.add + ' • ' + from + total;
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
