/* All objects as a table (pages/nuobjectgrid.php): every object of one form in an editable table, saved through the design API
 * (objects.batch = one undo step) under the rules of form drafts – an open draft is changed, a published form gets a draft first. */
/* global NuUtil, nuStore */
(function () {
	'use strict';
	var app = document.getElementById('ogApp');
	if (!app) return;
	var D = JSON.parse(app.getAttribute('data-og') || '{}'), T = D.texts || {};
	var $ = function (id) { return document.getElementById(id); };
	var t = function (k) { var s = T[k] || k, a = [].slice.call(arguments, 1); return s.replace(/%[sd]/g, function () { return a.length ? String(a.shift()) : ''; }); };
	var el = NuUtil.el;
	var draft = D.draft || null, objects = [], tabs = [], orig = {}, cur = {}, sel = {}, sort = {k: '', dir: 1}, saving = false;
	var COLS = [
		{k: 'sob_all_zzzzsys_tab_id', l: 'builder_obj_tab', kind: 'tab'},
		{k: 'sob_all_id', l: 'builder_obj_id', kind: 'text'},
		{k: 'sob_all_type', l: 'builder_obj_type', kind: 'ro'},
		{k: 'sob_all_label', l: 'builder_obj_label', kind: 'text'},
		{k: 'sob_all_order', l: 'ds_order', kind: 'num'},
		{k: 'sob_all_top', l: 'builder_top', kind: 'num'},
		{k: 'sob_all_left', l: 'builder_left', kind: 'num'},
		{k: 'sob_all_width', l: 'builder_width', kind: 'num'},
		{k: 'sob_all_height', l: 'builder_height', kind: 'num'},
		{k: 'sob_all_align', l: 'builder_obj_align', kind: 'pick', opts: [['left', t('ds_align_left')], ['center', t('ds_align_center')], ['right', t('ds_align_right')]]},
		{k: 'sob_all_validate', l: 'builder_obj_validate', kind: 'pick', opts: [0, 1, 2, 3].map(function (i) { return [String(i), t('bf_validate_' + i)]; })},
		{k: 'sob_all_access', l: 'builder_obj_access', kind: 'pick', opts: [0, 1, 2, 3, 4, 9].map(function (i) { return [String(i), t('bf_access_' + i)]; })},
		{k: 'sob_all_cloneable', l: 'builder_obj_cloneable', kind: 'check'}
	];
	var BULK = COLS.filter(function (c) { return ['sob_all_id', 'sob_all_type', 'sob_all_label', 'sob_all_order'].indexOf(c.k) < 0; });

	function norm(c, v) {
		if (v === null || v === undefined) v = '';
		v = String(v);
		if (c.kind === 'num') return v === '' ? '0' : String(parseInt(v, 10) || 0);
		if (c.k === 'sob_all_align') return v || 'left';
		if (c.k === 'sob_all_validate' || c.k === 'sob_all_access') return v || '0';
		if (c.kind === 'check') return v === '0' ? '0' : '1';
		return v;
	}
	function api(action, data, noDraft) {
		var body = Object.assign({action: action, form_id: D.form_id}, draft && !noDraft ? {draft_id: draft.id, rev: draft.rev} : {}, data || {});
		return NuUtil.post('index.php?p=builderapi', body).then(function (j) {
			if (j && j.draft) draft = j.draft;
			return j || {ok: false};
		});
	}
	function msg(text, bad) {
		var m = $('ogMsg');
		m.textContent = text || '';
		m.classList.toggle('text-danger', !!bad);
		if (text && !bad) NuUtil.toast(text, true);
	}
	/** $sent: what the save held – a value typed since then is put back on top of the answer. */
	function load(j, sent) {
		var typed = sent ? cur : null;
		objects = (j.objects || []).slice();
		tabs = (j.tabs || []).slice();
		orig = {}; cur = {};
		objects.forEach(function (o) {
			var r = {};
			COLS.forEach(function (c) { r[c.k] = norm(c, o[c.k]); });
			orig[o.zzzzsys_object_id] = r;
			cur[o.zzzzsys_object_id] = Object.assign({}, r);
			var was = typed && typed[o.zzzzsys_object_id], had = sent && sent[o.zzzzsys_object_id];
			if (was && had) COLS.forEach(function (c) { if (c.kind !== 'ro' && was[c.k] !== had[c.k]) cur[o.zzzzsys_object_id][c.k] = was[c.k]; });
		});
		filters();
		render();
		bar();
	}
	function tabIndex(id) { for (var i = 0; i < tabs.length; i++) if (String(tabs[i].zzzzsys_tab_id) === String(id)) return i; return 999; }
	function tabTitle(id) {
		for (var i = 0; i < tabs.length; i++) if (String(tabs[i].zzzzsys_tab_id) === String(id)) return String(tabs[i].syt_title || '').replace(/<[^>]*>/g, '');
		return t('og_no_tab');
	}
	function changes() {
		var items = [];
		Object.keys(cur).forEach(function (id) {
			var f = {}, n = 0;
			COLS.forEach(function (c) { if (c.kind !== 'ro' && cur[id][c.k] !== orig[id][c.k]) { f[c.k] = cur[id][c.k]; n++; } });
			if (n) items.push({object_id: id, fields: f});
		});
		return items;
	}
	function filters() {
		var ts = $('ogTab'), ty = $('ogType'), kt = ts.value, kty = ty.value;
		ts.innerHTML = ''; ty.innerHTML = '';
		ts.appendChild(el('option', {value: ''}, t('og_all_tabs')));
		tabs.forEach(function (tb) { ts.appendChild(el('option', {value: String(tb.zzzzsys_tab_id)}, tabTitle(tb.zzzzsys_tab_id))); });
		ty.appendChild(el('option', {value: ''}, t('og_all_types')));
		var seen = {};
		objects.forEach(function (o) { seen[o.sob_all_type] = 1; });
		Object.keys(seen).sort().forEach(function (k) { ty.appendChild(el('option', {value: k}, T['bf_type_' + k] || k)); });
		ts.value = kt; ty.value = kty;
		var bf = $('ogBulkField');
		if (!bf.options.length) BULK.forEach(function (c) { bf.appendChild(el('option', {value: c.k}, t(c.l))); });
	}
	function control(c, id, value) {
		var v = value, ro = !D.edit;
		if (c.kind === 'ro') return el('span', 'ogType', T['bf_type_' + v] || v);
		var inp;
		if (c.kind === 'tab') {
			inp = el('select', 'form-select form-select-sm');
			tabs.forEach(function (tb) { inp.appendChild(el('option', {value: String(tb.zzzzsys_tab_id)}, tabTitle(tb.zzzzsys_tab_id))); });
			inp.value = v;
		} else if (c.kind === 'pick') {
			inp = el('select', 'form-select form-select-sm');
			c.opts.forEach(function (op) { inp.appendChild(el('option', {value: op[0]}, op[1])); });
			inp.value = v;
		} else if (c.kind === 'check') {
			inp = el('input', {type: 'checkbox', class: 'form-check-input'});
			inp.checked = v === '1';
		} else {
			inp = el('input', {type: c.kind === 'num' ? 'number' : 'text', class: 'form-control form-control-sm' + (c.kind === 'num' ? ' ogNum' : '')});
			inp.value = v;
		}
		inp.disabled = ro;
		inp.setAttribute('data-og-f', c.k);
		inp.setAttribute('aria-label', t(c.l));
		return inp;
	}
	function shown() {
		var q = NuUtil.fold($('ogSearch').value.trim()), ft = $('ogTab').value, fty = $('ogType').value, ch = $('ogChanged').checked;
		var list = objects.filter(function (o) {
			var id = o.zzzzsys_object_id, r = cur[id];
			if (ft && r.sob_all_zzzzsys_tab_id !== ft) return false;
			if (fty && o.sob_all_type !== fty) return false;
			if (ch && !COLS.some(function (c) { return r[c.k] !== orig[id][c.k]; })) return false;
			if (q && NuUtil.fold(r.sob_all_id + ' ' + String(r.sob_all_label).replace(/<[^>]*>/g, '') + ' ' + o.sob_all_type).indexOf(q) < 0) return false;
			return true;
		});
		var key = function (o) {
			var r = cur[o.zzzzsys_object_id];
			if (!sort.k) return [tabIndex(r.sob_all_zzzzsys_tab_id), +r.sob_all_order, +r.sob_all_top, +r.sob_all_left];
			var c = COLS.filter(function (x) { return x.k === sort.k; })[0];
			if (c.kind === 'num') return [+r[c.k]];
			if (c.kind === 'tab') return [tabIndex(r[c.k])];
			return [String(c.kind === 'ro' ? o[c.k] : r[c.k]).toLowerCase()];
		};
		list.sort(function (a, b) {
			var x = key(a), y = key(b);
			for (var i = 0; i < x.length; i++) { if (x[i] < y[i]) return -1 * (sort.k ? sort.dir : 1); if (x[i] > y[i]) return (sort.k ? sort.dir : 1); }
			return 0;
		});
		return list;
	}
	function render() {
		var th = $('ogTable').tHead, tb = $('ogTable').tBodies[0];
		th.innerHTML = '';
		var hr = el('tr');
		var all = el('input', {type: 'checkbox', class: 'form-check-input', id: 'ogSelAll', 'aria-label': t('og_select')});
		hr.appendChild(el('th', 'ogSelCol', D.edit ? all : el('span', 'visually-hidden', t('og_select'))));
		COLS.forEach(function (c) {
			var h = el('th', {class: 'ogSort', 'data-sort': c.k, tabindex: '0', 'aria-sort': sort.k === c.k ? (sort.dir > 0 ? 'ascending' : 'descending') : 'none'}, t(c.l));
			hr.appendChild(h);
		});
		hr.appendChild(el('th', null, el('span', 'visually-hidden', t('og_properties'))));
		th.appendChild(hr);
		tb.innerHTML = '';
		var list = shown();
		list.forEach(function (o) {
			var id = o.zzzzsys_object_id, tr = el('tr', {'data-id': id});
			var cb = el('input', {type: 'checkbox', class: 'form-check-input ogSel', 'aria-label': o.sob_all_id});
			cb.checked = !!sel[id];
			tr.appendChild(el('td', 'ogSelCol', D.edit ? cb : null));
			COLS.forEach(function (c) {
				var td = el('td', {'data-og-col': c.k}, control(c, id, c.kind === 'ro' ? o[c.k] : cur[id][c.k]));
				if (c.kind !== 'ro' && cur[id][c.k] !== orig[id][c.k]) td.classList.add('ogChanged');
				tr.appendChild(td);
			});
			var a = el('a', {class: 'btn btn-sm btn-outline-secondary ogProps', href: D.design + '&r=-1&dsobj=' + encodeURIComponent(id), target: '_blank', rel: 'noopener',
				title: t('og_properties'), 'aria-label': t('og_properties')}, el('i', 'bi bi-sliders'));
			tr.appendChild(el('td', null, a));
			tb.appendChild(tr);
		});
		if (!list.length) tb.appendChild(el('tr', null, el('td', {colspan: String(COLS.length + 2), class: 'text-body-secondary'}, t('og_none'))));
		$('ogShown').textContent = t('og_shown', list.length, objects.length);
		all.checked = list.length > 0 && list.every(function (o) { return sel[o.zzzzsys_object_id]; });
		bulkBar();
		counts();
	}
	function counts() {
		var n = changes().length;
		if ($('ogSave')) { $('ogSave').disabled = n === 0 || saving; $('ogCount').textContent = String(n); $('ogSave').classList.toggle('nuSaveEdited', n > 0); }
	}
	function bar() {
		var b = $('ogDraftBar'), txt = $('ogDraftText');
		if (!D.edit) { b.hidden = false; txt.textContent = t('og_readonly'); return; }
		b.hidden = false;
		if (draft) {
			txt.textContent = t('og_draft', draft.rev, draft.changes);
			$('ogPublish').hidden = !D.can_publish; $('ogPublish').textContent = t('og_publish');
			$('ogDiscard').hidden = false; $('ogDiscard').textContent = t('og_discard');
		} else {
			txt.textContent = D.unpublished ? t('og_live') : t('og_draft_new');
			$('ogPublish').hidden = true; $('ogDiscard').hidden = true;
		}
	}
	function bulkBar() {
		var ids = Object.keys(sel).filter(function (k) { return sel[k] && cur[k]; }), n = ids.length, seen = {};
		shown().forEach(function (o) { seen[o.zzzzsys_object_id] = 1; });
		var away = ids.filter(function (k) { return !seen[k]; }).length;      // selected, but not in the rows the filter shows
		$('ogBulk').hidden = n === 0 || !D.edit;
		$('ogSelN').textContent = t('og_sel_n', n) + (away ? ' ' + t('og_sel_hidden', away) : '');
		$('ogSelN').classList.toggle('text-warning-emphasis', away > 0);
	}
	function bulkValue() {
		var c = COLS.filter(function (x) { return x.k === $('ogBulkField').value; })[0], box = $('ogBulkValueBox');
		box.innerHTML = '';
		if (!c) return;
		var ctl = control(c, '', c.kind === 'num' ? '' : (c.kind === 'tab' ? String((tabs[0] || {}).zzzzsys_tab_id || '') : (c.opts ? c.opts[0][0] : '1')));
		ctl.id = 'ogBulkValue';
		ctl.removeAttribute('data-og-f');
		ctl.setAttribute('aria-label', t('og_bulk_value'));
		box.appendChild(ctl);
	}
	/** A number field holds a whole number? (4.9 became 4, 2e2 became 2) $empty: may it be left blank = 0 */
	function badNumber(c, inp, empty) {
		if (c.kind !== 'num') return false;
		var v = valueOf(inp).trim();
		if (v === '') return !empty || (inp.validity && inp.validity.badInput);
		return !/^-?\d{1,6}$/.test(v);
	}
	function valueOf(inp) { return inp.type === 'checkbox' ? (inp.checked ? '1' : '0') : String(inp.value); }

	// --------------------------------------------------------------- events
	$('ogTable').addEventListener('change', function (e) {
		var inp = e.target, tr = inp.closest('tr[data-id]');
		if (!tr) { if (inp.id === 'ogSelAll') { shown().forEach(function (o) { sel[o.zzzzsys_object_id] = inp.checked; }); render(); } return; }
		var id = tr.getAttribute('data-id');
		if (inp.classList.contains('ogSel')) { sel[id] = inp.checked; bulkBar(); return; }
		var f = inp.getAttribute('data-og-f');
		if (!f) return;
		var c = COLS.filter(function (x) { return x.k === f; })[0];
		if (badNumber(c, inp, true)) { msg(t('og_err_number', t(c.l)), true); inp.value = cur[id][f]; return; }
		cur[id][f] = norm(c, valueOf(inp));
		inp.closest('td').classList.toggle('ogChanged', cur[id][f] !== orig[id][f]);
		counts();
	});
	$('ogTable').addEventListener('click', function (e) {
		var h = e.target.closest('th.ogSort');
		if (!h) return;
		var k = h.getAttribute('data-sort');
		if (sort.k === k) { if (sort.dir > 0) sort.dir = -1; else sort.k = ''; } else { sort.k = k; sort.dir = 1; }
		render();
	});
	$('ogTable').addEventListener('keydown', function (e) {
		if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('th.ogSort')) { e.preventDefault(); e.target.click(); }
	});
	['ogSearch', 'ogTab', 'ogType', 'ogChanged'].forEach(function (id) { $(id).addEventListener(id === 'ogSearch' ? 'input' : 'change', render); });
	$('ogBulkField').addEventListener('change', bulkValue);
	$('ogBulkApply').addEventListener('click', function () {
		var f = $('ogBulkField').value, inp = $('ogBulkValue');
		if (!inp) return;
		var c = COLS.filter(function (x) { return x.k === f; })[0];
		if (badNumber(c, inp, false)) { msg(t('og_err_number', t(c.l)), true); inp.focus(); return; }
		var v = norm(c, valueOf(inp));
		Object.keys(sel).forEach(function (id) { if (sel[id] && cur[id]) cur[id][f] = v; });
		render();
	});
	$('ogBulkClear').addEventListener('click', function () { sel = {}; render(); });

	function ensureDraft() {
		if (draft || D.unpublished) return Promise.resolve();
		return api('draft.start', {}, true).then(function (j) { if (!j.ok) throw new Error(j.error || t('og_err_load')); draft = j.draft; });
	}
	function save() {
		var items = changes();
		if (!items.length || saving) return;
		if (items.length > D.max) { msg(t('og_err_many', items.length, D.max), true); return; }
		saving = true;
		var sent = JSON.parse(JSON.stringify(cur));
		$('ogSave').disabled = true;
		ensureDraft().then(function () { return api('objects.batch', {items: items}); }).then(function (j) {
			if (!j.ok) throw new Error(j.error || t('og_err_load'));
			saving = false;
			load(j, sent);
			msg(t('og_saved', items.length));
		}).catch(function (e) { saving = false; msg(e.message, true); counts(); });
	}
	if ($('ogSave')) $('ogSave').addEventListener('click', save);
	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && (e.key || '').toLowerCase() === 's' && D.edit) { e.preventDefault(); save(); }
	});
	$('ogPublish').addEventListener('click', function () {
		if (!draft) return;
		var go = function (ok) {
			api('draft.publish', {warnings_ok: !!ok}).then(function (j) {
				if (j.ok) { draft = null; msg(t('og_published')); return api('state', {}, true).then(load); }
				if (j.warnings && !ok && window.nuConfirmAsk) { window.nuConfirmAsk(j.warnings.join('\n'), function () { go(true); }, t('og_publish')); return; }
				msg((j.errors || []).join(' ') || j.error || (j.conflict ? t('og_err_load') : ''), true);
			});
		};
		if (changes().length && !window.confirm(t('og_leave'))) return;
		go(false);
	});
	$('ogDiscard').addEventListener('click', function () {
		if (!draft) return;
		var run = function () {
			api('draft.discard', {}).then(function (j) {
				if (!j.ok) { msg(j.error || '', true); return; }
				draft = null; msg(t('og_discarded'));
				api('state', {}, true).then(load);
			});
		};
		if (window.nuConfirmAsk) window.nuConfirmAsk(t('og_discard_ask'), run, t('og_discard'), 'btn btn-danger', {cancelFirst: true}); else run();
	});
	window.addEventListener('beforeunload', function (e) { if (changes().length) { e.preventDefault(); e.returnValue = ''; } });

	void nuStore;
	api('state', {}).then(function (j) { if (!j.ok) { msg(j.error || t('og_err_load'), true); return; } load(j); bulkValue(); })
		.catch(function () { msg(t('og_err_load'), true); });
})();
