/*
 * Rights tables on phones (form rights of an access level, "Access levels of this form"): the wide table becomes a list of cards that
 * uses the SAME fields – nothing is copied, so saving, undo, filters and sorting work unchanged. Three views, remembered per browser:
 * form = one card per row with a summary of its rights, a tap opens it (big buttons, lists, remove); right = one right at a time as a
 * switch per row, with one for all rows shown; table = the table as on a computer. Styles: .nuRc… in nuapp.css, below 576 px only.
 *   var c = nuRightsCards(table, {cols: [{key, label, cell: fn(tr) → input, all: header checkbox}], rows: fn() → [tr], text: {…}, openCol});
 *   c.refresh() after fields were changed by script or rows were added. openCol: key of the column that grants access at all.
 */
(function () {
	'use strict';
	var STORE = 'nunext-rights-phone', phone = window.matchMedia('(max-width: 575.98px)');
	// not <button>: the read-only form switches its fieldset off, looking at the rights must still work
	function act(cls, text, fn) {
		var b = NuUtil.el('span', {'class': cls, role: 'button', tabindex: '0'}, text || '');
		b.addEventListener('click', fn);
		b.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fn(e); } });
		return b;
	}
	window.nuRightsCards = function (table, opt) {
		var T = opt.text, cols = opt.cols, wrap = table.parentNode, view = nuStore.get(STORE, 'form'), cur = 'save', ready = false;
		if (['form', 'right', 'table'].indexOf(view) < 0) view = 'form';
		var bar = NuUtil.el('div', 'nuRcBar'), seg = NuUtil.el('div', {'class': 'btn-group btn-group-sm nuSeg w-100', role: 'group'});
		var rights = NuUtil.el('div', 'nuRcRights'), pick = NuUtil.el('div', 'nuRcPick'), allRow = NuUtil.el('label', 'nuRcAll'), allBox = NuUtil.el('input', {type: 'checkbox', 'class': 'form-check-input nuRcSwitch', 'data-nu-noguard': '1'});
		var allTxt = NuUtil.el('span', ''), segs = {}, picks = {};
		[['form', T.by_row], ['right', T.by_right], ['table', T.table]].forEach(function (v) {
			segs[v[0]] = act('btn btn-outline-secondary', v[1], function () { view = v[0]; nuStore.set(STORE, view); show(); });
			seg.appendChild(segs[v[0]]);
		});
		cols.forEach(function (c) {
			picks[c.key] = act('nuRcPickBtn', '', function () { cur = c.key; show(); });
			pick.appendChild(picks[c.key]);
		});
		allRow.append(allTxt, allBox);
		bar.append(seg);
		rights.append(pick, allRow);
		wrap.parentNode.insertBefore(bar, wrap);
		wrap.parentNode.insertBefore(rights, wrap);
		allBox.addEventListener('change', function (e) {
			e.stopPropagation();
			var a = cols.filter(function (c) { return c.key === cur; })[0].all;
			a.checked = allBox.checked;
			a.dispatchEvent(new Event('change', {bubbles: true}));
			refresh();
		});

		function values(tr) {
			return cols.map(function (c) { return c.cell(tr).checked ? '1' : '0'; }).join('') + Array.prototype.map.call(tr.querySelectorAll('select'), function (s) { return '|' + s.value; }).join('');
		}
		function summary(tr) {
			var open = !opt.openCol, on = [];
			cols.forEach(function (c) {
				var yes = c.cell(tr).checked;
				if (c.key === opt.openCol) open = yes; else if (yes) on.push(c.label);
			});
			if (!open) return T.none;
			var n = cols.length - (opt.openCol ? 1 : 0), modes = Array.prototype.filter.call(tr.querySelectorAll('select'), function (s) { return s.value !== ''; })
				.map(function (s) { return s.options[s.selectedIndex].text; });
			return [on.length === n ? T.all : (on.length ? on.join(', ') : T.view)].concat(modes).join(' · ');
		}
		function toggle(tr, on) {
			on = tr.classList.toggle('nuRcOn', on);
			tr.nuRc.open.setAttribute('aria-expanded', on ? 'true' : 'false');
		}
		function prepare(tr) {
			var td = tr.children, name = td[0], first = !tr.nuRc;
			if (!first) return;
			tr.classList.add('nuRcRow');
			name.classList.add('nuRcName');
			var sum = NuUtil.el('span', 'nuRcSum'), chev = NuUtil.el('i', {'class': 'bi bi-chevron-down', 'aria-hidden': 'true'});
			var open = act('nuRcOpen', '', function () { toggle(tr); });
			open.append(sum, chev);
			name.appendChild(open);
			tr.nuRc = {open: open, sum: sum, was: ready ? null : values(tr)};
			cols.forEach(function (c) {
				var box = c.cell(tr), cell = box.closest('td');
				cell.classList.add('nuRcR');
				if (c.key === opt.openCol) cell.classList.add('nuRcGate');
				cell.setAttribute('data-rc', c.key);
				box.insertAdjacentElement('afterend', NuUtil.el('span', {'class': 'nuRcTile', 'aria-hidden': 'true'}, c.label));
			});
			tr.querySelectorAll('td > select').forEach(function (s) {
				var th = table.tHead.rows[0].cells[s.parentNode.cellIndex];
				s.parentNode.classList.add('nuRcSel');
				s.parentNode.setAttribute('data-rc-label', th ? th.textContent.trim() : '');
			});
			td[td.length - 1].classList.add('nuRcEnd');
			if (ready && !tr.matches('.nuRowRemoved')) toggle(tr, true);           // a row just added: open, its rights are to be set
		}
		function refresh() {
			var list = opt.rows(), was = ready;
			var fresh = list.filter(function (tr) { return !tr.nuRc; });
			if (was && fresh.length > 1) { ready = false; fresh.forEach(prepare); fresh.forEach(function (tr) { tr.nuRc.was = null; }); ready = true; }   // several at once stay closed
			else list.forEach(prepare);
			ready = true;
			list.forEach(function (tr) {
				tr.nuRc.sum.textContent = summary(tr);
				var chg = tr.nuRc.was !== null && tr.nuRc.was !== values(tr);
				tr.classList.toggle('nuRcChg', chg);
				if (chg) tr.nuRc.sum.appendChild(NuUtil.el('span', 'nuRcChgTxt', ' · ' + T.changed));
			});
			var shown = list.filter(function (tr) { return !tr.hidden && !tr.classList.contains('d-none') && !tr.classList.contains('nuRowRemoved'); });
			cols.forEach(function (c) {
				var n = shown.filter(function (tr) { return c.cell(tr).checked; }).length, on = c.key === cur;
				picks[c.key].textContent = c.label + ' ' + n + '/' + shown.length;
				picks[c.key].classList.toggle('active', on);
				picks[c.key].setAttribute('aria-pressed', on ? 'true' : 'false');
				if (!on) return;
				allTxt.textContent = T.for_all.replace('%s', c.label);
				allBox.checked = c.all.checked; allBox.indeterminate = c.all.indeterminate; allBox.disabled = c.all.disabled;
			});
			list.forEach(function (tr) { cols.forEach(function (c) { c.cell(tr).closest('td').classList.toggle('nuRcCur', c.key === cur); }); });
		}
		function show() {
			var cards = phone.matches && view !== 'table';
			table.classList.toggle('nuRc', cards);
			wrap.classList.toggle('nuRcWrap', cards);
			table.classList.toggle('nuRcBy', cards && view === 'right');
			rights.hidden = view !== 'right';
			var tbl = phone.matches && view === 'table';
			table.classList.toggle('nuRcTbl', tbl);
			wrap.classList.toggle('nuRcTblWrap', tbl);
			if (!table.closest('.modal')) {                                   // floating titles (nuapp.js), only here: a computer scrolls the box
				table.toggleAttribute('data-nu-sticky-head', tbl);
				if (!tbl) { table.classList.remove('nuHeadFloat'); Array.prototype.forEach.call(table.tHead.querySelectorAll('th'), function (c) { c.style.transform = ''; }); }
				if (window.nuStickyHeadCheck) window.nuStickyHeadCheck();
			}
			Object.keys(segs).forEach(function (k) { segs[k].classList.toggle('active', k === view); segs[k].setAttribute('aria-pressed', k === view ? 'true' : 'false'); });
			refresh();
		}
		table.addEventListener('change', refresh);
		if (phone.addEventListener) phone.addEventListener('change', show);
		show();
		return (table.nuRc = {refresh: refresh});
	};
})();
