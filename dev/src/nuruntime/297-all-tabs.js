	// =================================================================== objects shown on all tabs (core/form/nualltabs.php)
	// .nuAllTabs = an area above the tabs or on top of each tab. Phones: folded to one row with the values of its fields; open when a required
	// field in it is empty or wrong, on a new record, or when the user opened it (remembered per form on this device). Sticky (form setting):
	// only while the areas together take at most 40 % of the window's height.
	var ALLTABS_KEY = 'nunext-alltabs:' + ((N.form && N.form.id) || '');
	function allTabsWraps(area) {
		return Array.prototype.filter.call(area.querySelectorAll('.nuAllTabsBody .nuWrap'), function (w) { return !w.parentElement.closest('.nuSubform'); });
	}
	function allTabsNeeds(area) {
		if (area.querySelector('.is-invalid')) return true;
		return Array.prototype.some.call(area.querySelectorAll('[aria-required="true"]'), function (el) {
			return !el.disabled && !el.closest('[style*="display:none"], [style*="display: none"], .nuHidden') && String(el.value || '').trim() === '';
		});
	}
	function allTabsFold(area, folded) {
		var bar = area.querySelector(':scope > .nuAllTabsBar');
		if (!bar) return;
		area.classList.toggle('nuAllTabsFolded', folded);
		bar.setAttribute('aria-expanded', folded ? 'false' : 'true');
		bar.querySelector('.nuAllTabsAct').textContent = folded ? (M.ph_fold_edit || 'Edit') : (M.ph_fold_hide || 'Hide');
	}
	function allTabsFill(area) {
		var bar = area.querySelector(':scope > .nuAllTabsBar');
		if (!bar) return false;
		var vals = allTabsWraps(area).filter(function (w) { return !w.classList.contains('nuHidden') && !w.querySelector('.nuWrap'); }).map(foldText).filter(function (v) { return v !== ''; });
		bar.querySelector('.nuAllTabsTitle').textContent = vals[0] || '';
		bar.querySelector('.nuAllTabsMeta').textContent = vals.slice(1).join(' · ');
		return vals.length > 0;
	}
	function allTabsPhone(phone) {
		document.querySelectorAll('.nuAllTabs').forEach(function (area) {
			var bar = area.querySelector(':scope > .nuAllTabsBar');
			if (!phone) {
				if (bar) bar.remove();
				area.classList.remove('nuAllTabsFolded');
				return;
			}
			if (!bar) {
				bar = document.createElement('button');
				bar.type = 'button';
				bar.className = 'nuAllTabsBar';
				bar.innerHTML = '<span class="nuAllTabsTxt"><span class="nuAllTabsTitle"></span><span class="nuAllTabsMeta"></span></span>'
					+ '<span class="nuAllTabsAct"></span><i class="bi bi-chevron-down" aria-hidden="true"></i>';
				area.insertBefore(bar, area.firstChild);
				bar.addEventListener('click', function () {
					var open = area.classList.contains('nuAllTabsFolded');
					if (open) nuStore.set(ALLTABS_KEY, '1'); else nuStore.remove(ALLTABS_KEY);
					allTabsFill(area);
					allTabsFold(area, !open);
				});
				area.addEventListener('change', function () { allTabsFill(area); });
				area.addEventListener('input', function () { allTabsFill(area); });
				// only buttons, HTML or empty fields in it: nothing to show in one row, so it is not folded
				if (!allTabsFill(area)) { bar.remove(); return; }
				allTabsFold(area, !(N.is_new || nuStore.get(ALLTABS_KEY) === '1' || allTabsNeeds(area)));
			}
		});
		allTabsStick();
	}
	/** Opens the folded area that holds an element – or every area with a field marked as wrong. */
	function allTabsReveal(el) {
		document.querySelectorAll('.nuAllTabsFolded').forEach(function (area) {
			if (el ? area.contains(el) : area.querySelector('.is-invalid')) allTabsFold(area, false);
		});
	}
	function allTabsStick() {
		var list = Array.prototype.slice.call(document.querySelectorAll('.nuAllTabsSticky')), sum = 0;
		list.forEach(function (area) { sum += area.offsetHeight; });
		var loose = document.documentElement.classList.contains('nuDesigning') || sum > window.innerHeight * 0.4, above = 0;
		list.forEach(function (area) {
			var v = above + 'px';                              // the area on top of the tabs sticks below the one above them
			if (area.style.getPropertyValue('--nu-alltabs-off') !== v) area.style.setProperty('--nu-alltabs-off', v);
			area.classList.toggle('nuAllTabsLoose', loose);
			above += area.offsetHeight;
		});
	}
	function allTabsWide() {
		document.querySelectorAll('.nuAllTabsBody').forEach(function (b) {
			b.classList.remove('nuAllTabsWide');
			b.classList.toggle('nuAllTabsWide', b.scrollWidth > b.clientWidth + 1);   // a canvas wider than the window scrolls in its area
		});
	}
	if (document.querySelector('.nuAllTabs')) {
		$(window).on('resize', function () { allTabsWide(); allTabsStick(); });
		$(function () { setTimeout(function () { allTabsWide(); allTabsStick(); }, 0); });
		if (typeof window.ResizeObserver === 'function') {
			var allTabsRO = new window.ResizeObserver(allTabsStick);
			document.querySelectorAll('.nuAllTabsSticky').forEach(function (a) { allTabsRO.observe(a); });
		}
	}

