(function ($) {
	'use strict';

	$(document).on('found_variation reset_data', '.cf-threadless .variations_form', function (event, variation) {
		var deal = this.closest('.cf-threadless').querySelector('.cf-studio-deal');
		if (!deal) return;
		if (deal.dataset.original === undefined) deal.dataset.original = deal.innerHTML;
		deal.innerHTML = variation && variation.cf_studio_deal || deal.dataset.original;
	});

	$(function () {
		if (!document.body.classList.contains('cf-studio-catalog-demo')) return;
		var mobile = window.matchMedia('(max-width: 549px)');
		var sticky = document.querySelector('.sticky-add-to-cart-select-options-button');
		var form = document.querySelector('.cf-threadless .variations_form');
		var button = form && form.querySelector('.single_add_to_cart_button');
		var variation = form && form.querySelector('input.variation_id');
		if (!sticky || !button || !variation) return;
		var label = sticky.querySelector('span') || sticky;
		var chooseText = label.textContent;
		var price = sticky.parentElement.querySelector('.cf-price');
		var startingPrice = price && price.innerHTML;
		var selectedPrice = '';

		function canAdd() {
			return mobile.matches && Number(variation.value) > 0 && !button.disabled && !button.classList.contains('disabled');
		}

		function updateLabel() {
			label.textContent = canAdd() ? button.textContent.trim() : chooseText;
			if (price) price.innerHTML = canAdd() && selectedPrice || startingPrice;
		}

		$(document).on('show_variation hide_variation', '.cf-threadless .variations_form', function (event, selected) {
			if (this !== form) return;
			var display = $('<div>').html(selected && selected.cf_studio_deal || '').find('.cf-studio-deal__main');
			display.find('small:not(.woocommerce-price-suffix)').remove();
			selectedPrice = display.html();
			updateLabel();
		});
		mobile.addEventListener('change', updateLabel);
		sticky.addEventListener('click', function (event) {
			if (!canAdd()) return;
			event.preventDefault();
			event.stopImmediatePropagation();
			button.click();
		}, true);
		updateLabel();
	});
})(jQuery);
