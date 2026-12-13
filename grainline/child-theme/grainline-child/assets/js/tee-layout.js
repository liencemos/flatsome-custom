(() => {
	const regions = document.querySelectorAll('.gl-tee-ship-region[data-region-url]');
	if (regions.length) {
		fetch(regions[0].dataset.regionUrl, { method: 'POST' })
			.then(response => response.ok ? response.json() : null)
			.then(result => {
				if (result?.success && typeof result.data === 'string' && result.data) {
					regions.forEach(region => { region.querySelector('span').textContent = result.data; });
				}
			})
			.catch(() => {});
	}

	document.addEventListener('click', async event => {
		const button = event.target.closest('.gl-tee-share button[data-copy-link]');
		if (!button) return;
		const group = button.closest('.gl-tee-share');
		const status = group.querySelector('[role="status"]');
		const field = group.querySelector('input');
		status.textContent = '';
		try {
			await navigator.clipboard.writeText(button.dataset.copyLink);
			field.hidden = true;
			status.textContent = button.dataset.copyDone;
		} catch {
			status.textContent = button.dataset.copyError;
			field.hidden = false;
			field.focus();
			field.select();
		}
	});

	document.addEventListener('keydown', event => {
		const details = event.target.closest('.gl-tee-customs[open]');
		if (event.key === 'Escape' && details) {
			event.preventDefault();
			details.open = false;
			details.querySelector('summary').focus();
		}
	});
})();
