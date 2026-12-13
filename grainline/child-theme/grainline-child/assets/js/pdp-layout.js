(function ($) {
	'use strict';
	const selector = '.gl-pdp-layout .gl-pdp-summary form.cart';
	const pricing = window.glPdpPricing;

	function marketSwatches(form) {
		const rows = $(form).data('product_variations');
		if (!Array.isArray(rows)) return;

		const images = new Map(rows.map(row => [row.variation_id, row.image]));
		const byColor = new Map();
		for (const row of rows) {
			const color = row.attributes.attribute_pa_color;
			const image = typeof row.image === 'number' ? images.get(row.image) : row.image;
			if (color && image?.gallery_thumbnail_src && !byColor.has(color)) {
				byColor.set(color, image.gallery_thumbnail_src);
			}
		}
		form.querySelectorAll('[data-attribute_name="attribute_pa_color"] [data-value]').forEach(swatch => {
			const src = byColor.get(swatch.dataset.value);
			const name = swatch.dataset.name;
			if (!src || !name) return;
			const image = document.createElement('img');
			image.alt = '';
			image.loading = 'lazy';
			image.src = src;
			const label = document.createElement('span');
			label.textContent = name;
			swatch.classList.add('gl-market-swatch');
			swatch.replaceChildren(image, label);
		});
	}

	function marketWishlist(button) {
		const key = 'gl-saved-' + button.dataset.product;
		try {
			let saved = localStorage.getItem(key) === '1';
			const show = () => button.setAttribute('aria-pressed', String(saved));
			show();
			button.hidden = false;
			button.addEventListener('click', function () {
				try {
					if (saved) localStorage.removeItem(key);
					else localStorage.setItem(key, '1');
					saved = !saved;
					show();
				} catch {}
			});
		} catch {}
	}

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
		const stock = this.closest('.gl-market-buy')?.querySelector('.gl-market-stock');
		if (stock) stock.hidden = event.type === 'found_variation' && Boolean(variation?.availability_html);
		update(this);
	}).on('change input', selector + ' input.qty', function () {
		update(this.form);
	});

	$(function () {
		document.querySelectorAll('.gl-market-save').forEach(marketWishlist);
		document.querySelectorAll(selector).forEach(function (form) {
			if (form.closest('.gl-market-buy')) marketSwatches(form);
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
