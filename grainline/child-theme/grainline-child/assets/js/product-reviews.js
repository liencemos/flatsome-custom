(() => {
	const panel = document.querySelector('.gl-product-reviews');
	if (!panel) return;
	const filterButtons = [...panel.querySelectorAll('[data-review-filter]')];
	const rows = [...panel.querySelectorAll('.commentlist > li')];
	const clear = panel.querySelector('[data-review-clear]');
	const status = panel.querySelector('[data-review-status]');
	let active = '';

	function filter(value, jump = false) {
		active = value === active ? '' : value;
		const ratings = active.split(',');
		const selected = filterButtons.find(button => button.dataset.reviewFilter === active);
		const label = selected?.firstElementChild?.textContent || selected?.textContent.trim();
		let matches = 0;
		for (const row of rows) {
			row.hidden = Boolean(active) && !ratings.includes(row.querySelector('[data-review-rating]')?.dataset.reviewRating);
			if (!row.hidden) matches++;
		}
		for (const button of filterButtons) {
			button.setAttribute('aria-pressed', String(button.dataset.reviewFilter === active));
		}
		if (!active && document.activeElement === clear) {
			filterButtons.find(button => button.dataset.reviewFilter === value && !button.disabled)?.focus();
		}
		clear.hidden = !active;
		status.textContent = !active ? '' : matches ? label : panel.dataset.reviewEmpty;
		if (jump && active) panel.querySelector('.gl-review-feedback').focus();
	}

	const storageKey = button => 'gl_review_vote_' + (panel.dataset.reviewVoter || 'guest') + '_' + button.dataset.reviewVote;
	for (const button of panel.querySelectorAll('[data-review-vote]')) {
		try {
			if (localStorage.getItem(storageKey(button))) button.setAttribute('aria-pressed', 'true');
		} catch {}
	}

	panel.addEventListener('click', async event => {
		const button = event.target.closest('button');
		if (!button || !panel.contains(button)) return;
		if (button.matches('[data-review-filter]')) {
			filter(button.dataset.reviewFilter, button.hasAttribute('data-review-jump'));
		} else if (button === clear) {
			filter(active);
		} else if (button.matches('[data-review-rate]')) {
			const rating = panel.querySelector('select[name="rating"]');
			if (!rating) return;
			const value = button.dataset.reviewRate;
			const nativeStar = panel.querySelector('.stars a.star-' + value);
			nativeStar?.click();
			rating.value = value;
			rating.dispatchEvent(new Event('change', { bubbles: true }));
			panel.querySelector('#comment')?.focus();
		} else if (button.matches('[data-review-vote]')) {
			const voteStatus = button.nextElementSibling;
			if (button.getAttribute('aria-pressed') === 'true') {
				voteStatus.textContent = panel.dataset.voteRepeat;
				return;
			}
			if (button.getAttribute('aria-busy') === 'true') return;
			button.setAttribute('aria-busy', 'true');
			voteStatus.textContent = '';
			try {
				const response = await fetch(panel.dataset.reviewUrl, {
					method: 'POST',
					body: new URLSearchParams({ action: 'gl_review_vote', review: button.dataset.reviewVote, _ajax_nonce: panel.dataset.reviewNonce })
				});
				const result = await response.json();
				if (!response.ok || !result.success) throw new Error();
				for (const count of panel.querySelectorAll('[data-helpful-count="' + button.dataset.reviewVote + '"]')) {
					count.textContent = result.data.count;
				}
				button.setAttribute('aria-pressed', 'true');
				try { localStorage.setItem(storageKey(button), '1'); } catch {}
				voteStatus.textContent = result.data.already ? panel.dataset.voteRepeat : panel.dataset.voteSaved;
			} catch {
				voteStatus.textContent = panel.dataset.voteError;
			} finally {
				button.removeAttribute('aria-busy');
			}
		}
	});
})();
