/* global nuBs */
/*
 * Access levels of one form: window.nuFormAccessOpen([formId]) – a dialog listing every access level with Open (the level may use
 * the form) and its buttons (Add, Save, Delete, Clone, New, Print), data mode and form type. Opened from the form's ⋮ menu
 * (nuruntime.js shortcutActions, tools.formaccess) and from design mode (Form panel → Tools). Reads / writes through the JSON route
 * ?p=formaccess (pages/nuformaccess.php) – only the levels that were changed are sent. No inline styles or scripts (CSP).
 */
(function () {
	'use strict';
	var N = window.nuNext || {};
	function el(tag, attrs, kids) { return NuUtil.el(tag, attrs, kids); }
	function url(q) { return (N.base || 'index.php') + '?p=formaccess' + (q || ''); }
	// own pages without window.nuNext (the forms list): the token from #nuFacData
	function csrf() { var d = document.getElementById('nuFacData'); return N.csrf || (d ? d.getAttribute('data-csrf') : '') || ''; }
	function toast(msg, type) { if (window.nuToast) window.nuToast(msg, type); else if (type === 'danger') window.alert(msg); }

	function open(formId) {
		formId = formId || (N.form && N.form.id) || '';
		if (!formId || !(window.nuBs && window.nuBs.ready())) return;
		NuUtil.get(url('&f=' + encodeURIComponent(formId)))
			.then(function (d) { if (!d || !d.ok) { toast((d && d.message) || 'Error', 'danger'); return; } show(d); })
			.catch(function () { toast('Error', 'danger'); });
	}

	// Everyone: every level gets the form with the buttons below; "Also for new access levels" = levels created later too
	function buildEveryone(d, T, EV) {
		var evBox = el('div', 'nuFacEv mb-3' + (d.everyone_ok ? '' : ' nuFacEvOff')); evBox.id = 'nuFacEvBox';
		var evTop = el('div', 'd-flex flex-wrap align-items-center gap-2');
		var evSw = el('div', 'form-check form-switch mb-0 flex-grow-1'), ev = el('input', 'form-check-input'); ev.type = 'checkbox'; ev.id = 'nuFacEv'; ev.setAttribute('role', 'switch');
		ev.checked = !!EV; ev.disabled = !d.can_save || !d.everyone_ok;
		var evL = el('label', 'form-check-label'); evL.htmlFor = 'nuFacEv';
		evL.appendChild(el('span', 'fw-semibold', T.fac_ev)); evL.appendChild(el('span', 'text-body-secondary ms-2 small', T.fac_ev_hint));
		evSw.appendChild(ev); evSw.appendChild(evL); evTop.appendChild(evSw);
		var evCount = el('span', 'badge rounded-pill nuFacEvCount'); evCount.id = 'nuFacEvCount'; evTop.appendChild(evCount);
		evBox.appendChild(evTop);
		var evOpts = el('div', 'nuFacEvOpts'); evOpts.id = 'nuFacEvOpts';
		var evRights = el('div', 'd-flex flex-wrap align-items-center gap-2 column-gap-3 small');
		evRights.appendChild(el('span', 'fw-semibold text-body-secondary', T.fac_ev_buttons));
		var evCb = {};
		var evCheck = function (id, label, checked, disabled) {
			var w = el('div', 'form-check form-check-inline mb-0 me-0'), c = el('input', 'form-check-input'); c.type = 'checkbox'; c.id = id; c.checked = checked; c.disabled = disabled;
			var l = el('label', 'form-check-label', label); l.htmlFor = id; w.appendChild(c); w.appendChild(l); evRights.appendChild(w); return c;
		};
		evCheck('nuFacEvOpen', T.fac_open, true, true);
		d.rights.forEach(function (r) { evCb[r] = evCheck('nuFacEvR_' + r, T['right_' + r], !!(EV && EV.rights[r]), !d.can_save); evCb[r].setAttribute('data-ev-right', r); });
		evOpts.appendChild(evRights);
		var evNewW = el('div', 'form-check mt-2 mb-0 small'),
			evNew = el('input', 'form-check-input'); evNew.type = 'checkbox'; evNew.id = 'nuFacEvNew'; evNew.checked = !EV
			|| EV['new'] !== false; evNew.disabled = !d.can_save;
		var evNewL = el('label', 'form-check-label'); evNewL.htmlFor = 'nuFacEvNew';
		evNewL.appendChild(el('span', 'fw-semibold', T.fac_ev_new)); evNewL.appendChild(el('span', 'd-block text-body-secondary', T.fac_ev_new_hint));
		evNewW.appendChild(evNew); evNewW.appendChild(evNewL); evOpts.appendChild(evNewW);
		evBox.appendChild(evOpts);
		if (!d.everyone_ok) evBox.appendChild(el('div', 'alert alert-warning small py-2 mb-0 mt-2', T.fac_ev_admin));
		return {box: evBox, ev: ev, evNew: evNew, evCb: evCb, evOpts: evOpts, evCount: evCount};
	}

	// toolbar: search, group filter, count
	function buildBar(d, T) {
		var bar = el('div', 'd-flex flex-wrap align-items-center gap-2 mb-2 nuFacBar');
		var q = el('input', 'form-control form-control-sm nuFacSearch'); q.type = 'search'; q.id = 'nuFacSearch'; q.placeholder = T.fac_search; q.setAttribute('aria-label', T.fac_search);
		bar.appendChild(q);
		var groups = [];
		d.levels.forEach(function (l) { if (groups.indexOf(l.group) < 0) groups.push(l.group); });
		var gsel = null;
		if (groups.length > 1) {
			gsel = el('select', 'form-select form-select-sm w-auto'); gsel.id = 'nuFacGroup'; gsel.setAttribute('aria-label', T.fac_group);
			gsel.appendChild(new Option(T.fac_groups, '*'));
			groups.sort().forEach(function (g) { gsel.appendChild(new Option(g === '' ? T.fac_nogroup : g, g)); });
			bar.appendChild(gsel);
		}
		var count = el('span', 'small text-body-secondary ms-auto'); count.id = 'nuFacCount'; bar.appendChild(count);
		return {bar: bar, q: q, gsel: gsel, count: count};
	}

	// the table: one row per level – Open, the buttons, data mode, form type, a link to the level; rows / start collect each row's
	// controls and its state when opened, onChange runs on every change of a row (code review L4)
	function buildTable(d, T, rows, start, onChange) {
		var wrap = el('div', 'table-responsive'), t = el('table', 'table table-sm align-middle mb-0 nu-table nuFacTable'); t.id = 'nuFacTable';
		var thead = el('thead'), htr = el('tr');
		// sortable titles: a button per column – level code, Open / each right (ticked first), data mode, form type
		var sortTh = function (cls, key, text) {
			var th = el('th', (cls ? cls + ' ' : '') + 'nuFacSort'); th.setAttribute('data-sort', key);
			var b = el('button', 'btn btn-link p-0 userPermSortBtn' + (key.indexOf('r:') === 0 ? ' small' : ''), text); b.type = 'button';
			th.appendChild(b); return th;
		};
		htr.appendChild(sortTh('', 'level', T.fac_level));
		// Open: its "select all" sits in the title like the buttons' – for the levels the search / group filter show
		var thOpen = sortTh('text-center', 'open', T.fac_open);
		var all = el('input', 'form-check-input nuFacColOpen d-block mx-auto mt-1'); all.type = 'checkbox'; all.id = 'nuFacAll'; all.setAttribute('aria-label', T.fac_all + ': ' + T.fac_open);
		thOpen.appendChild(all); htr.appendChild(thOpen);
		d.rights.forEach(function (r) {
			var th = sortTh('text-center', 'r:' + r, T['right_' + r]);
			var cb = el('input', 'form-check-input nuFacCol d-block mx-auto mt-1'); cb.type = 'checkbox'; cb.setAttribute('data-col', r); cb.setAttribute('aria-label', T.toggle_all + ': ' + T['right_' + r]);
			th.appendChild(cb); htr.appendChild(th);
		});
		if (d.dm) htr.appendChild(sortTh('', 'dm', T.access_col_dm));
		if (d.ft) htr.appendChild(sortTh('', 'ft', T.access_col_ft));
		htr.appendChild(el('th', ''));
		thead.appendChild(htr); t.appendChild(thead);
		var tb = el('tbody');
		if (!d.levels.length) { var tr0 = el('tr'), td0 = el('td', 'text-center text-body-secondary py-4', T.fac_none); td0.colSpan = 3 + d.rights.length; tr0.appendChild(td0); tb.appendChild(tr0); }
		var selOf = function (opts, cur, aria) {
			var s = el('select', 'form-select form-select-sm'); s.setAttribute('aria-label', aria);
			opts.forEach(function (o) { var op = new Option(o[1], o[0]); if (o[0] === cur) op.selected = true; s.appendChild(op); });
			return s;
		};
		d.levels.forEach(function (l) {
			var tr = el('tr'), lock = !d.can_save || l.own;
			tr.setAttribute('data-level', l.id); tr.setAttribute('data-group', l.group);
			tr.setAttribute('data-search', (l.code + ' ' + l.description + ' ' + l.group).toLowerCase());
			var td = el('td'); td.appendChild(el('div', 'fw-semibold', l.code));
			if (l.description) td.appendChild(el('div', 'small text-body-secondary', l.description));
			if (l.own) { var ow = el('div', 'small text-warning-emphasis', T.fac_own); td.appendChild(ow); }
			tr.appendChild(td);
			var cell = function (cb, cls) { var c = el('td', 'text-center ' + (cls || '')); c.appendChild(cb); tr.appendChild(c); return cb; };
			var on = el('input', 'form-check-input nuFacOpen'); on.type = 'checkbox'; on.checked = !!l.row; on.disabled = lock; on.setAttribute('aria-label', T.fac_open + ': ' + l.code);
			cell(on);
			var boxes = {};
			d.rights.forEach(function (r) {
				var cb = el('input', 'form-check-input nuFacRight'); cb.type = 'checkbox'; cb.setAttribute('data-right', r);
				cb.checked = !!(l.row && l.row.rights[r]); cb.disabled = lock || !l.row; cb.setAttribute('aria-label', T['right_' + r] + ': ' + l.code);
				boxes[r] = cell(cb);
			});
			var dm = null, ft = null;
			if (d.dm) { dm = selOf([['', T.access_dm_normal], ['0', T.access_dm_noedit]], l.row ? l.row.dm : '', T.access_col_dm + ': ' + l.code); dm.disabled = lock
				|| !l.row; var c1 = el('td'); c1.appendChild(dm); tr.appendChild(c1); }
			if (d.ft) { ft = selOf([['', T.access_ft_both], ['0', T.access_ft_browse], ['1', T.access_ft_edit]], l.row ? l.row.ft : '', T.access_col_ft + ': ' + l.code); ft.disabled = lock
				|| !l.row; var c2 = el('td'); c2.appendChild(ft); tr.appendChild(c2); }
			var lk = el('td', 'text-end'), a = el('a', 'btn btn-sm btn-link p-0');
			a.href = d.page.replace('__ID__', encodeURIComponent(l.id)); a.target = '_blank'; a.rel = 'noopener'; a.title = T.fac_page; a.setAttribute('aria-label', T.fac_page + ': ' + l.code);
			var ic = el('i', 'bi bi-box-arrow-up-right'); ic.setAttribute('aria-hidden', 'true'); a.appendChild(ic); lk.appendChild(a); tr.appendChild(lk);
			var row = {l: l, tr: tr, on: on, boxes: boxes, dm: dm, ft: ft, lock: lock};
			row.state = function () {
				if (!on.checked) return null;
				var s = {rights: {}, dm: dm ? dm.value : '', ft: ft ? ft.value : ''};
				d.rights.forEach(function (r) { s.rights[r] = boxes[r].checked; });
				return s;
			};
			on.addEventListener('change', function () {
				var en = on.checked && !lock;
				d.rights.forEach(function (r) { boxes[r].disabled = !en; });   // a level that gets the form: open only, the buttons are ticked one by one
				if (dm) dm.disabled = !en; if (ft) ft.disabled = !en;
				row.touched = true; onChange();
			});
			Object.keys(boxes).forEach(function (r) { boxes[r].addEventListener('change', function () { row.touched = true; onChange(); }); });
			rows.push(row); start[l.id] = JSON.stringify(row.state());
			tb.appendChild(tr);
		});
		t.appendChild(tb); wrap.appendChild(t);
		return {wrap: wrap, t: t, tb: tb, all: all};
	}

	// sort: by the clicked column, then by level code; a second click reverses
	function sortable(t, tb, rows) {
		var cmp = function (a, b) { return a.localeCompare(b, undefined, {sensitivity: 'base', numeric: true}); };
		var keyOf = function (r, k) {
			if (k === 'level') return r.l.code;
			if (k === 'open') return r.on.checked ? '0' : '1';
			if (k.indexOf('r:') === 0) return r.on.checked && r.boxes[k.slice(2)].checked ? '0' : '1';
			var s = r[k]; return s && r.on.checked ? s.options[s.selectedIndex].text : '\uffff';
		};
		t.querySelectorAll('th.nuFacSort').forEach(function (th) {
			th.querySelector('button').addEventListener('click', function () {
				var k = th.getAttribute('data-sort'), dir = th.getAttribute('aria-sort') === 'ascending' ? -1 : 1;
				rows.slice().sort(function (a, b) { return cmp(keyOf(a, k), keyOf(b, k)) * dir || cmp(a.l.code, b.l.code); }).forEach(function (r) { tb.appendChild(r.tr); });
				t.querySelectorAll('th.nuFacSort').forEach(function (o) { o.removeAttribute('aria-sort'); });
				th.setAttribute('aria-sort', dir === 1 ? 'ascending' : 'descending');
			});
		});
	}

	function show(d) {
		var T = d.texts, start = {}, rows = [];
		var old = document.getElementById('nuFormAccessDlg');
		if (old) old.remove();
		var dlg = el('div', 'modal fade'); dlg.id = 'nuFormAccessDlg'; dlg.tabIndex = -1; dlg.setAttribute('aria-labelledby', 'nuFacTitle');
		var md = el('div', 'modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down'), mc = el('div', 'modal-content');
		var head = el('div', 'modal-header'), h = el('h2', 'modal-title fs-5', T.fac_title); h.id = 'nuFacTitle';
		h.appendChild(el('span', 'text-body-secondary fw-normal ms-2', d.form.label));
		var x = el('button', 'btn-close'); x.type = 'button'; x.setAttribute('data-bs-dismiss', 'modal'); x.setAttribute('aria-label', T.cancel);
		head.appendChild(h); head.appendChild(x);
		var body = el('div', 'modal-body');
		body.appendChild(el('p', 'small text-body-secondary mb-2', T.fac_intro));
		if (d.admin_form) body.appendChild(el('div', 'alert alert-warning small py-2', T.fac_admin));
		var EV = d.everyone ? JSON.parse(JSON.stringify(d.everyone)) : null, evStart = JSON.stringify(EV);
		var E = buildEveryone(d, T, EV), evBox = E.box, ev = E.ev, evNew = E.evNew, evCb = E.evCb, evOpts = E.evOpts, evCount = E.evCount;
		body.appendChild(evBox);
		var evFollow = el('p', 'small text-body-secondary mb-2', T.fac_ev_follow); evFollow.id = 'nuFacEvFollow'; body.appendChild(evFollow);
		var B = buildBar(d, T), bar = B.bar, q = B.q, gsel = B.gsel, count = B.count;
		body.appendChild(bar);
		var TB = buildTable(d, T, rows, start, function () { sync(); }), t = TB.t, tb = TB.tb, all = TB.all;
		body.appendChild(TB.wrap);
		var foot = el('div', 'modal-footer');
		var cancel = el('button', 'btn btn-outline-secondary', T.cancel); cancel.type = 'button'; cancel.setAttribute('data-bs-dismiss', 'modal');
		var save = el('button', 'btn btn-primary', T.save); save.type = 'button'; save.id = 'nuFacSave';
		var tool = function (id, icon, text, key) {
			var b = el('button', {type: 'button', 'class': 'btn btn-outline-secondary', id: id, title: text + ' (' + key + ')', 'aria-label': text});
			b.appendChild(el('i', {'class': 'bi ' + icon, 'aria-hidden': 'true'})); b.appendChild(el('span', 'd-none d-sm-inline ms-1', text)); b.disabled = true; return b;
		};
		var undoB = tool('nuFacUndo', 'bi-arrow-counterclockwise', T.rd_undo, 'Ctrl+Z'), redoB = tool('nuFacRedo', 'bi-arrow-clockwise', T.rd_redo, 'Ctrl+Y');
		if (d.can_save) { var steps = el('div', 'd-flex gap-2 me-auto'); steps.appendChild(undoB); steps.appendChild(redoB); foot.appendChild(steps); }
		foot.appendChild(cancel); if (d.can_save) foot.appendChild(save);
		mc.appendChild(head); mc.appendChild(body); mc.appendChild(foot); md.appendChild(mc); dlg.appendChild(md);
		document.body.appendChild(dlg);
		// phones: the table as cards (nurightscards.js)
		var cards = null, byTr = new Map(rows.map(function (r) { return [r.tr, r]; }));
		if (window.nuRightsCards && rows.length) cards = window.nuRightsCards(t, {openCol: 'open',
			text: {by_row: T.rc_by_level, by_right: T.rc_by_right, table: T.lv_phone_table, all: T.rc_all, view: T.rc_view, none: T.rc_none, changed: T.rc_changed, for_all: T.rc_for_all},
			rows: function () { return rows.map(function (r) { return r.tr; }); },
			cols: [{key: 'open', label: T.fac_open, all: all, cell: function (tr) { return byTr.get(tr).on; }}].concat(d.rights.map(function (k) {
				return {key: k, label: T['right_' + k], all: t.querySelector('.nuFacCol[data-col="' + k + '"]'), cell: function (tr) { return byTr.get(tr).boxes[k]; }};
			}))});

		var evState = function () {
			if (!ev.checked) return null;
			var c = {rights: {}, dm: '', ft: '', 'new': evNew.checked};
			d.rights.forEach(function (r) { c.rights[r] = evCb[r].checked; });
			return c;
		};
		// while Everyone is on the table follows it (read-only); switched off, the rows keep what they show and can be changed one by one
		function applyEv() {
			var c = evState();
			evOpts.hidden = !c; evFollow.hidden = !c; bar.classList.toggle('nuFacFollow', !!c);
			evBox.classList.toggle('nuFacEvOn', !!c);                       // blue only while on
			rows.forEach(function (r) {
				if (c) {
					r.on.checked = true;
					d.rights.forEach(function (k) { r.boxes[k].checked = !!c.rights[k]; r.boxes[k].disabled = true; });
					if (r.dm) { r.dm.value = ''; r.dm.disabled = true; } if (r.ft) { r.ft.value = ''; r.ft.disabled = true; }
					r.on.disabled = true;
				} else {
					r.on.disabled = r.lock;
					d.rights.forEach(function (k) { r.boxes[k].disabled = r.lock || !r.on.checked; });
					if (r.dm) r.dm.disabled = r.lock || !r.on.checked; if (r.ft) r.ft.disabled = r.lock || !r.on.checked;
				}
			});
			all.disabled = !!c; t.querySelectorAll('.nuFacCol').forEach(function (x) { x.disabled = !!c || x.disabled; });
			sync();
		}
		var visible = function () { return rows.filter(function (r) { return !r.tr.hidden; }); };
		function sync() {
			var n = rows.filter(function (r) { return r.on.checked; }).length;
			count.textContent = T.fac_count.replace('%d', n).replace('%d', d.levels.length);
			var had = rows.filter(function (r) { return !!r.l.row; }).length;          // levels that really have the form now (before Save)
			evCount.textContent = T.fac_ev_count.replace('%d', ev.checked ? had : n).replace('%d', d.levels.length);
			evCount.className = 'badge rounded-pill nuFacEvCount' + (ev.checked && had < d.levels.length ? ' nuFacEvGap' : '');
			evCount.hidden = !ev.checked && !EV;
			var vis = visible().filter(function (r) { return !r.lock; }), onN = vis.filter(function (r) { return r.on.checked; }).length;
			all.checked = vis.length > 0 && onN === vis.length; all.indeterminate = onN > 0 && onN < vis.length; all.disabled = !vis.length;
			d.rights.forEach(function (r) {
				var col = t.querySelector('.nuFacCol[data-col="' + r + '"]'), act = vis.filter(function (x) { return x.on.checked; });
				var c = act.filter(function (x) { return x.boxes[r].checked; }).length;
				col.checked = act.length > 0 && c === act.length; col.indeterminate = c > 0 && c < act.length; col.disabled = !act.length;
			});
			save.disabled = !changes().length && !evDirty() && !(ev.checked && had < d.levels.length);
			if (ev.checked) { all.disabled = true; t.querySelectorAll('.nuFacCol').forEach(function (x) { x.disabled = true; }); }
			if (cards) cards.refresh();
		}
		function evDirty() { return JSON.stringify(evState()) !== evStart; }
		function changes() { return ev.checked ? [] : rows.filter(function (r) { return JSON.stringify(r.state()) !== start[r.l.id]; }); }
		function filter() {
			var s = NuUtil.fold(q.value.trim()), g = gsel ? gsel.value : '*';
			rows.forEach(function (r) { r.tr.hidden = (s !== '' && NuUtil.fold(r.tr.getAttribute('data-search')).indexOf(s) < 0) || (g !== '*' && r.l.group !== g); });
			sync();
		}
		sortable(t, tb, rows);
		q.addEventListener('input', filter);
		if (gsel) gsel.addEventListener('change', filter);
		all.addEventListener('change', function () {
			var want = all.checked;                                         // each row's change runs sync(), which resets the box – keep the wish
			visible().forEach(function (r) { if (!r.lock && r.on.checked !== want) { r.on.checked = want; r.on.dispatchEvent(new Event('change')); } });
			sync();
		});
		t.querySelectorAll('.nuFacCol').forEach(function (col) {
			col.addEventListener('change', function () {
				var r = col.getAttribute('data-col');
				visible().forEach(function (x) { if (!x.lock && x.on.checked) x.boxes[r].checked = col.checked; });
				sync();
			});
		});
		ev.addEventListener('change', applyEv);
		evNew.addEventListener('change', sync);
		Object.keys(evCb).forEach(function (r) { evCb[r].addEventListener('change', applyEv); });
		// Undo / Redo before Save: what every control shows after each action of the user – "select all" and Everyone are one step
		var hist = [], pos = 0;
		function snap() {
			var evr = {}; Object.keys(evCb).forEach(function (k) { evr[k] = evCb[k].checked; });
			return {ev: ev.checked, evNew: evNew.checked, evr: evr, rows: rows.map(function (r) {
				var b = {}; d.rights.forEach(function (k) { b[k] = r.boxes[k].checked; });
				return {on: r.on.checked, b: b, dm: r.dm ? r.dm.value : '', ft: r.ft ? r.ft.value : ''};
			})};
		}
		function buttons() { undoB.disabled = pos < 1; redoB.disabled = pos >= hist.length - 1; }
		function record() {
			var s = snap();
			if (JSON.stringify(s) === JSON.stringify(hist[pos])) return;
			hist = hist.slice(0, pos + 1); hist.push(s); pos++;
			buttons();
		}
		function step(dir) {
			if (!hist[pos + dir]) return;
			var from = hist[pos], s = hist[pos += dir];
			ev.checked = s.ev; evNew.checked = s.evNew;
			Object.keys(evCb).forEach(function (k) { evCb[k].checked = s.evr[k]; });
			var changed = rows.filter(function (r, i) {
				var o = s.rows[i];
				r.on.checked = o.on; d.rights.forEach(function (k) { r.boxes[k].checked = o.b[k]; });
				if (r.dm) r.dm.value = o.dm; if (r.ft) r.ft.value = o.ft;
				return JSON.stringify(o) !== JSON.stringify(from.rows[i]);
			});
			applyEv();
			// show what came back: a filter that hides every changed level is cleared, the first changed one scrolls into view
			if (changed.length && !changed.some(function (r) { return !r.tr.hidden; })) { q.value = ''; if (gsel) gsel.value = '*'; filter(); }
			var first = visible().filter(function (r) { return changed.indexOf(r) >= 0; })[0];
			if (from.ev !== s.ev) evBox.scrollIntoView({block: 'nearest'}); else if (first) first.tr.scrollIntoView({block: 'nearest'});
			var focus = document.activeElement;
			buttons();
			if (focus === undoB && undoB.disabled) redoB.focus(); else if (focus === redoB && redoB.disabled) undoB.focus();
		}
		// bubbling changes = the user's own (the ones "select all" sends to the rows do not bubble)
		body.addEventListener('change', function (e) { if (e.target === q || e.target === gsel) return; sync(); record(); });
		undoB.addEventListener('click', function () { step(-1); });
		redoB.addEventListener('click', function () { step(1); });
		dlg.addEventListener('keydown', function (e) {
			if (!(e.ctrlKey || e.metaKey) || e.altKey || e.target === q) return;       // the search field keeps its own undo
			var k = e.key.toLowerCase(), dir = k === 'z' ? (e.shiftKey ? 1 : -1) : (k === 'y' ? 1 : 0);
			if (!dir) return;
			e.preventDefault(); e.stopPropagation();
			if (d.can_save) step(dir);
		});
		save.addEventListener('click', function () {
			var ch = changes(), levels = {}, payload = {f: d.form.id};
			ch.forEach(function (r) { levels[r.l.id] = r.state(); });
			payload.levels = levels;
			if (ev.checked || evDirty()) payload.everyone = evState();        // on: every level (also ones still missing it); off: the switch only
			if (!ch.length && !('everyone' in payload)) return;
			save.disabled = true;
			NuUtil.post(url(), payload, {csrf: csrf(), strict: true})
				.then(function (res) {
					if (!res || !res.ok) { toast((res && res.message) || 'Error', 'danger'); save.disabled = false; return; }
					toast(res.message, 'success');
					window.nuBs.modal(dlg).hide();
					if (!(N.form && N.form.id) && res.changed) window.location.reload();   // a list (forms list): new counts
				})
				.catch(function () { toast('Error', 'danger'); save.disabled = false; });
		});
		dlg.addEventListener('hidden.bs.modal', function () { dlg.remove(); });
		filter();
		applyEv();
		hist = [snap()];
		window.nuBs.modal(dlg).show();
		dlg.addEventListener('shown.bs.modal', function () { q.focus(); }, {once: true});
	}
	window.nuFormAccessOpen = open;
	// [data-nu-fac="<form id>"] opens the dialog (the forms list's column Access levels)
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-nu-fac]');
		if (!b) return;
		e.preventDefault();
		open(b.getAttribute('data-nu-fac'));
	});
})();
