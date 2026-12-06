(() => {
	'use strict';

	function disclosure(section, render) {
		const button = section.querySelector('.gl-market-toggle');
		const label = button.querySelector('.gl-market-toggle-label');
		const more = label.textContent;
		let expanded = false;
		function refresh() {
			button.hidden = !render(expanded);
			button.setAttribute('aria-expanded', String(expanded));
			label.textContent = expanded ? button.dataset.less : more;
		}
		function setExpanded(value) {
			expanded = value;
			refresh();
		}
		button.addEventListener('click', () => setExpanded(!expanded));
		refresh();
		return { refresh, setExpanded };
	}

	document.querySelectorAll('.gl-market-description').forEach(section => {
		const copy = section.querySelector('.gl-market-copy');
		const content = copy.firstElementChild;
		const toggle = disclosure(section, expanded => {
			const overflows = content.getBoundingClientRect().height > parseFloat(getComputedStyle(copy).lineHeight) * 8 + 1;
			copy.classList.toggle('gl-market-copy--collapsed', overflows && !expanded);
			return overflows;
		});
		if ('ResizeObserver' in window) {
			new ResizeObserver(toggle.refresh).observe(content);
		} else {
			window.addEventListener('resize', toggle.refresh);
		}
		copy.addEventListener('focusin', () => {
			if (copy.classList.contains('gl-market-copy--collapsed')) toggle.setExpanded(true);
		});
	});

	document.querySelectorAll('.gl-market-specs').forEach(section => {
		const search = section.querySelector('.gl-market-spec-search');
		const empty = section.querySelector('.gl-market-spec-empty');
		const groups = [...section.querySelectorAll('.gl-market-spec-group')].map(group => ({
			group,
			rows: [...group.querySelectorAll('tr')].map(row => ({
				row,
				text: row.textContent.toLocaleLowerCase()
			}))
		}));
		const hasMore = groups.length > 1 || groups[0].rows.length > 4;
		const toggle = disclosure(section, expanded => {
			const terms = search.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
			let shown = 0;
			groups.forEach(({ group, rows }, groupIndex) => {
				let hasMatch = false;
				rows.forEach(({ row, text }, rowIndex) => {
					row.hidden = terms.length
						? !terms.every(term => text.includes(term))
						: !expanded && (groupIndex > 0 || rowIndex >= 4);
					if (!row.hidden) {
						hasMatch = true;
						shown++;
					}
				});
				group.hidden = !hasMatch;
			});
			empty.hidden = shown > 0;
			return hasMore && terms.length === 0;
		});
		search.hidden = false;
		search.addEventListener('input', toggle.refresh);
	});
})();
