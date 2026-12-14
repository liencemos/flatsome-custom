/* Inkfrog Modern Multi-Step Checkout Controller */
(function ($) {
	'use strict';

	var cfg = window.ifCheckout || {};
	var $wrap = $('.if-co-wrap');
	if (!$wrap.length) {
		return;
	}

	var $form = $('form.checkout');
	var $notices = $('.if-co-notices');
	var $summaryCard = $('#if-co-summary-card');
	var validating = false;

	function currentStep() {
		return $wrap.attr('data-current-step') || 'information';
	}

	function updateSummaryCard() {
		var email = ($('#billing_email').val() || '').trim();
		$('.if-co-summary-email').text(email || '—');

		// Build fallback address string immediately before WC fragment returns.
		var useShip = $('#ship-to-different-address-checkbox').is(':checked');
		var p = useShip ? 'shipping_' : 'billing_';
		var parts = [
			$('#' + p + 'address_1').val(),
			$('#' + p + 'city').val(),
			$('#' + p + 'postcode').val(),
			$('#' + p + 'country option:selected').text()
		].filter(Boolean);
		if (parts.length && !$('.if-co-summary-addr').text().trim()) {
			$('.if-co-summary-addr').text(parts.join(', '));
		}

		// Selected shipping method label.
		var $checked = $('.if-co-shipping-wrap input.shipping_method:checked');
		var methodText = '';
		if ($checked.length) {
			methodText = $checked.closest('li').find('label').text().replace(/\s+/g, ' ').trim();
		} else {
			methodText = $('.if-co-shipping-wrap li label').first().text().replace(/\s+/g, ' ').trim();
		}
		if (methodText) {
			$('.if-co-summary-method').text(methodText);
		}
	}

	function showStep(step) {
		updateSummaryCard();
		$wrap.attr('data-current-step', step);

		$wrap.find('[data-step-pane]').each(function () {
			var $pane = $(this);
			var match = $pane.attr('data-step-pane') === step;
			$pane.prop('hidden', !match).toggleClass('is-active', match);
		});

		$wrap.find('.if-co-steps__item[data-goto-step]').each(function () {
			$(this).toggleClass('is-active', $(this).attr('data-goto-step') === step);
		});

		var showSummary = step === 'shipping' || step === 'payment';
		$summaryCard.prop('hidden', !showSummary);
		$('.if-co-summary-row--method').prop('hidden', step !== 'payment');

		if (step === 'shipping' || step === 'payment') {
			$(document.body).trigger('update_checkout');
		}

		$('html, body').animate({ scrollTop: 0 }, 180);
	}

	function validateAndAdvance(targetStep, $btn) {
		if (validating) {
			return;
		}
		validating = true;
		$notices.empty();

		var origText = $btn ? $btn.text() : '';
		if ($btn) {
			$btn.prop('disabled', true).text((cfg.i18n && cfg.i18n.validating) || 'Validating…');
		}

		var data = $form.serialize() + '&action=if_checkout_validate_step&if_nonce=' + encodeURIComponent(cfg.nonce || '');

		$.post(cfg.ajaxUrl, data)
			.done(function (res) {
				if (res && res.result === 'success') {
					showStep(targetStep);
				} else {
					var html = (res && res.messages) ? res.messages : '<ul class="woocommerce-error"><li>Please complete all required fields.</li></ul>';
					$notices.html(html);
					$('html, body').animate({ scrollTop: 0 }, 180);
				}
			})
			.fail(function () {
				showStep(targetStep);
			})
			.always(function () {
				validating = false;
				if ($btn) {
					$btn.prop('disabled', false).text(origText);
				}
			});
	}

	// Next step buttons
	$wrap.on('click', '[data-next-step]', function () {
		var $btn = $(this);
		var next = $btn.attr('data-next-step');
		if (currentStep() === 'information') {
			validateAndAdvance(next, $btn);
		} else {
			showStep(next);
		}
	});

	// Breadcrumb / Back / Change links
	$wrap.on('click', '[data-goto-step]', function () {
		var target = $(this).attr('data-goto-step');
		var cur = currentStep();
		if (target === cur) {
			return;
		}
		if (cur === 'information' && (target === 'shipping' || target === 'payment')) {
			validateAndAdvance(target, null);
		} else {
			showStep(target);
		}
	});

	// Sync shipping method changes inside Step 2
	$(document.body).on('change', '.if-co-shipping-wrap input.shipping_method', function () {
		updateSummaryCard();
		$(document.body).trigger('update_checkout');
	});

	$(document.body).on('updated_checkout', function () {
		updateSummaryCard();
	});

	$form.on('checkout_place_order', function () {
		if (currentStep() !== 'payment') {
			$wrap.find('[data-step-pane="' + currentStep() + '"] .if-co-next-btn').first().trigger('click');
			return false;
		}
	});

	$form.on('keydown', 'input:not([type="submit"])', function (e) {
		var composing = e.isComposing || (e.originalEvent && e.originalEvent.isComposing) || e.keyCode === 229;
		if (e.key === 'Enter' && !composing && currentStep() !== 'payment') {
			e.preventDefault();
			$wrap.find('[data-step-pane="' + currentStep() + '"] .if-co-next-btn').first().trigger('click');
		}
	});

	// Inline Coupon Toggle & Apply
	$(document.body).on('click', '.if-co-coupon-toggle', function () {
		var $box = $('.if-co-coupon-box');
		var open = !$box.prop('hidden');
		$box.prop('hidden', open);
		$('.if-co-coupon-toggle').attr('aria-expanded', String(!open));
		$('.if-co-coupon-toggle--action').text(open ? ((cfg.i18n && cfg.i18n.addCoupon) || 'Add') : ((cfg.i18n && cfg.i18n.closeCoupon) || 'Close'));
		if (!open) {
			$box.find('.if-co-coupon-input').trigger('focus');
		}
	});

	$(document.body).on('click', '.if-co-coupon-apply', function () {
		var code = ($('.if-co-coupon-input').val() || '').trim();
		if (!code || !window.wc_checkout_params) {
			return;
		}
		var $btn = $(this).prop('disabled', true);
		$.ajax({
			type: 'POST',
			url: window.wc_checkout_params.wc_ajax_url.toString().replace('%%endpoint%%', 'apply_coupon'),
			data: {
				security: window.wc_checkout_params.apply_coupon_nonce,
				coupon_code: code,
				billing_email: $form.find('input[name="billing_email"]').val()
			}
		}).done(function (res) {
			$notices.html(res);
			$(document.body).trigger('update_checkout', { update_shipping_method: false });
		}).always(function () {
			$btn.prop('disabled', false);
		});
	});

	// Mobile Order Summary Toggle
	$wrap.on('click', '.if-co-mobile-toggle', function () {
		var $btn = $(this);
		var $right = $('#if-co-right');
		var isOpen = $right.toggleClass('is-open').hasClass('is-open');
		$btn.attr('aria-expanded', String(isOpen)).toggleClass('is-open', isOpen);
		$btn.find('.if-co-mobile-toggle__label').text(
			isOpen ? ((cfg.i18n && cfg.i18n.hideSummary) || 'Hide order summary') : ((cfg.i18n && cfg.i18n.showSummary) || 'Show order summary')
		);
	});
})(jQuery);
