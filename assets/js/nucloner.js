/* Form cloner (pages/nucloner.php): tabs, subforms and iframe forms of the chosen form; options shown when they apply; SQL copy / download;
   confirmation before Delete (saved settings). */
(function () {
	'use strict';
	var form = document.getElementById('clForm');
	if (!form) return;
	var $ = function (s) { return document.querySelector(s); };
	var src = $('#clSource'), info = $('#clSourceInfo'), code = $('#clCode'), desc = $('#clDesc');
	var lastSuggest = '', lastDesc = '';
	var json = function (attr) { try { return JSON.parse(form.getAttribute(attr) || '[]'); } catch (e) { return []; } };
	var keep = {tabs: json('data-sel-tabs'), sub: json('data-sel-sub'), ifr: json('data-sel-ifr')};
	var posted = form.getAttribute('data-posted') === '1';

	function list(box, name, items, label, selected, allWhenEmpty) {
		box.textContent = '';
		if (!items.length) { var n = document.createElement('div'); n.className = 'text-body-secondary small fst-italic'; n.textContent = form.getAttribute('data-none'); box.appendChild(n); return; }
		items.forEach(function (it) {
			var l = document.createElement('label'); l.className = 'form-check small mb-1';
			var c = document.createElement('input'); c.type = 'checkbox'; c.className = 'form-check-input'; c.name = name + '[]'; c.value = it.id;
			c.checked = selected.length ? selected.indexOf(it.id) >= 0 : allWhenEmpty;
			if (it.form) c.dataset.form = it.form;
			var s = document.createElement('span'); s.className = 'form-check-label'; s.textContent = label(it);
			l.appendChild(c); l.appendChild(s); box.appendChild(l);
		});
	}

	function load(first) {
		var id = src.value;
		['#clTabs', '#clSub', '#clIfr'].forEach(function (s) { $(s).textContent = ''; });
		info.textContent = '';
		if (!id) { sync(); refsShow(null); return; }
		fetch(form.getAttribute('data-info-url').replace('__ID__', encodeURIComponent(id)), {credentials: 'same-origin'})
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (d.error) { info.textContent = d.error; return; }
				info.textContent = [d.code, d.table, d.type, (form.getAttribute('data-objects') || '%s objects').replace('%s', d.objects)].filter(Boolean).join(' · ');
				var use = first && posted;
				list($('#clTabs'), 'tabs', d.tabs, function (t) { return t.title + ' (' + t.objects + ')'; }, use ? keep.tabs : [], true);
				list($('#clSub'), 'subform_ids', d.subforms, function (s) { return s.field + ' → ' + s.label; }, use ? keep.sub : [], true);
				list($('#clIfr'), 'iframe_ids', d.iframes, function (s) { return s.field + ' → ' + s.label; }, use ? keep.ifr : [], true);
				// suggestions for the new form, unless the user typed something
				if (!code.value || code.value === lastSuggest) { code.value = d.suggest; lastSuggest = d.suggest; }
				var nd = d.description + ' (' + form.getAttribute('data-copy') + ')';
				if (!desc.value || desc.value === lastDesc) { desc.value = nd; lastDesc = nd; }
				// the destination cannot be the source
				Array.prototype.forEach.call($('#clDest').options, function (o) { o.disabled = o.value !== '' && o.value === id; });
				if ($('#clDest').tomselect) $('#clDest').tomselect.sync();   // searchable select: take over the disabled option
				sync();
				refsLoad(true);
			}, function () { info.textContent = '?'; });
	}

	function sync() {
		var existing = form.querySelector('input[name="dest_mode"]:checked').value === 'existing';
		$('#clDestNew').hidden = existing;
		$('#clDestExisting').hidden = !existing;
		var objects = $('#clObjects').checked;
		['#clSubOn', '#clIfrOn'].forEach(function (s) { $(s).disabled = !objects; });
		$('#clSub').classList.toggle('opacity-50', !objects || !$('#clSubOn').checked);
		$('#clIfr').classList.toggle('opacity-50', !objects || !$('#clIfrOn').checked);
		var dump = $('#clDump').checked;
		$('#clDumpOpts').hidden = !dump;
		var tgt = $('#clTarget'), rep = $('#clReplaceWrap');                // REPLACE INTO only in MySQL
		if (tgt && rep) { rep.hidden = tgt.value === 'sqlsrv'; if (rep.hidden) $('#clReplace').checked = false; }
		var run = $('#clRun');
		run.querySelector('span').textContent = run.getAttribute(dump ? 'data-label-dump' : 'data-label-clone');
		run.disabled = !src.value || (existing && !$('#clDest').value);
	}

	/* Tables, procedures … the form uses. The choices live in S and go to the server as JSON (NuClonerRefs::options): tables = SQL for
	   another database, copy = copies in this database, items = ticks per job, extra = added by hand. */
	var T = {}; try { T = JSON.parse(form.getAttribute('data-texts') || '{}'); } catch (e) { /* no texts */ }
	var saved = null; try { saved = JSON.parse(form.getAttribute('data-refs') || 'null'); } catch (e) { /* none */ }
	var S = {tables: {}, copy: {}, items: {dump: {}, clone: {}}, extra: [], overwrite: false};
	var fresh = !posted;                      // new settings: structure and procedures are preselected; saved ones without choices: nothing
	if (saved) {
		S.tables = saved.tables || {}; S.copy = saved.copy || {}; S.overwrite = !!saved.overwrite;
		S.items = {dump: (saved.items || {}).dump || {}, clone: (saved.items || {}).clone || {}};
		S.extra = Object.keys(saved.extra || {}).map(function (k) { return saved.extra[k]; });
		fresh = true;
	}
	var D = null, refsNo = 0, el = NuUtil.el;
	var isDump = function () { return $('#clDump').checked; };
	var sameKind = function () { return $('#clTarget').value === form.getAttribute('data-kind'); };
	var fmt = function (n) { return Number(n).toLocaleString(document.documentElement.lang || undefined); };

	function follow() {
		var out = [];
		if (!$('#clObjects').checked) return out;
		[['#clSubOn', '#clSub'], ['#clIfrOn', '#clIfr']].forEach(function (x) {
			if (!$(x[0]).checked) return;
			var all = Array.prototype.slice.call($(x[1]).querySelectorAll('input')), on = all.filter(function (c) { return c.checked; });
			(on.length ? on : all).forEach(function (c) { if (c.dataset.form) out.push(c.dataset.form); });
		});
		return out;
	}

	function refsLoad(first) {
		var no = ++refsNo;
		if (first && D) { S.tables = {}; S.copy = {}; S.items = {dump: {}, clone: {}}; S.extra = []; fresh = true; }   // another form
		var url = form.getAttribute('data-refs-url').replace('__ID__', encodeURIComponent(src.value));
		follow().forEach(function (f) { url += '&follow[]=' + encodeURIComponent(f); });
		S.extra.forEach(function (k) { url += '&extra[]=' + encodeURIComponent(k); });
		NuUtil.get(url).then(function (d) { if (no === refsNo) refsShow(d && !d.error ? d : null); }, function () { if (no === refsNo) refsShow(null); });
	}

	function refsShow(d) { D = d; $('#clRefs').hidden = !d; if (d) refsDraw(); else refsStore(); }

	function refsStore() { $('#clRefsValue').value = JSON.stringify(S); }

	function why(list) {
		return el('div', {class: 'small text-body-secondary text-break', title: list.length > 3 ? list.join('\n') : null}, list.slice(0, 3).join(', ') + (list.length > 3 ? ' +' + (list.length - 3) : ''));
	}

	function drop(key) {                       // added by hand: can be taken out again
		if (S.extra.indexOf(key) < 0) return null;
		return el('button', {type: 'button', class: 'btn btn-sm btn-link text-danger p-1', title: T.remove, 'aria-label': T.remove, onclick: function () {
			S.extra = S.extra.filter(function (k) { return k !== key; });
			refsLoad(false);
		}}, el('i', 'bi bi-x-lg'));
	}

	function select(opts, value, label, fn) {
		var s = el('select', {class: 'form-select form-select-sm', 'aria-label': label});
		opts.forEach(function (o) { var x = el('option', {value: o[0]}, o[1]); x.selected = o[0] === value; s.appendChild(x); });
		s.addEventListener('change', function () { fn(s.value); });
		return s;
	}

	function refsDraw() {
		if (!D) return;
		var dump = isDump(), box = $('#clrTableList'), all = $('#clrSetAll'), note = $('#clrTableNote');
		var other = dump && !sameKind(), existing = form.querySelector('input[name="dest_mode"]:checked').value === 'existing';
		var opts = dump ? [['none', T.none], ['structure', T.structure], ['data', T.data]] : [['keep', T.keep], ['empty', T.copy_empty], ['data', T.copy_data]];
		var list = D.tables.filter(function (t) {
			if (dump) return true;
			return t.own && !t.view && t.forms.some(function (f) { return f !== src.value || !existing; });     // into an existing form: that one has its table
		});
		box.textContent = '';
		list.forEach(function (t) {
			if (dump && !S.tables[t.name]) S.tables[t.name] = fresh ? 'structure' : 'none';
			if (!dump && !S.copy[t.name]) S.copy[t.name] = {mode: 'keep', name: ''};
			var c = S.copy[t.name], mode = dump ? (other ? 'none' : S.tables[t.name]) : c.mode;
			var sel = select(t.view ? opts.slice(0, 2) : opts, t.view && mode === 'data' ? 'structure' : mode, t.name, function (v) { if (dump) S.tables[t.name] = v; else c.mode = v; refsDraw(); });
			sel.disabled = other;
			var right = el('div', 'nuClrPick', [sel]);
			if (!dump && mode !== 'keep') {
				var inp = el('input', {class: 'form-control form-control-sm mt-1', 'aria-label': T.new_name + ' ' + t.name, title: T.new_name, maxlength: 64, autocomplete: 'off', spellcheck: 'false'});
				inp.value = c.name || t.copy; c.name = inp.value;
				inp.addEventListener('input', function () { c.name = inp.value.trim(); refsStore(); });
				right.appendChild(inp);
			}
			box.appendChild(el('div', {class: 'nuClrRow', 'data-table': t.name}, [el('div', 'nuClrName', [
				el('div', 'text-break', [el('i', 'bi ' + (t.view ? 'bi-eye' : 'bi-table') + ' me-2 text-body-secondary'), el('span', 'fw-semibold', t.name),
					el('span', 'small text-body-secondary ms-2', t.view ? T.view : T.records.replace('%s', fmt(t.rows))), drop('table|' + t.name)]), why(t.why)]), right]));
		});
		if (!list.length) box.appendChild(el('div', 'small text-body-secondary fst-italic', dump ? T.nothing : T.no_own));
		// one choice for all
		all.textContent = '';
		var modes = list.map(function (t) { return dump ? S.tables[t.name] : S.copy[t.name].mode; }), same = modes.every(function (m) { return m === modes[0]; });
		if (!same) all.appendChild(el('option', {value: ''}, '–'));
		opts.forEach(function (o) { var x = el('option', {value: o[0]}, o[1]); x.selected = same && o[0] === modes[0]; all.appendChild(x); });
		all.hidden = $('#clrSetAllL').hidden = other || list.length < 2;
		var withData = list.filter(function (t) { return !t.view && (dump ? S.tables[t.name] : '') === 'data'; });
		note.textContent = other ? form.getAttribute('data-other') : (withData.length ? T.data_note.replace('%s', withData.length).replace('%s', fmt(withData.reduce(function (a, t) { return a + t.rows; }, 0))) : '');

		var ticks = S.items[dump ? 'dump' : 'clone'];
		document.querySelectorAll('[data-clr-kind]').forEach(function (sec) {
			var kind = sec.getAttribute('data-clr-kind'), items = D.items[kind] || [], out = sec.querySelector('[data-clr-list]'), head = sec.querySelector('[data-clr-all]');
			sec.hidden = !items.length;
			out.textContent = '';
			items.forEach(function (it) {
				var key = kind + '|' + it.id;
				if (ticks[key] === undefined) ticks[key] = S.extra.indexOf(key) >= 0 || (fresh && dump && kind === 'procedure');
				var c = el('input', {type: 'checkbox', class: 'form-check-input', 'data-item': key});
				c.checked = ticks[key];
				c.addEventListener('change', function () { ticks[key] = c.checked; refsDraw(); });
				var text = it.label !== it.code ? it.label : '';
				out.appendChild(el('div', 'nuClrRow', [el('div', 'nuClrName', [el('label', 'form-check mb-0', [c, el('span', 'form-check-label text-break', [el('span', 'fw-semibold', it.code),
					text ? el('span', 'text-body-secondary ms-2', text) : null])]), el('div', 'ps-4', [why(it.why)])]), drop(key)]));
			});
			var on = items.filter(function (it) { return ticks[kind + '|' + it.id]; }).length;
			head.checked = items.length > 0 && on === items.length; head.indeterminate = on > 0 && on < items.length;
			head.closest('label').hidden = items.length < 2;
		});
		$('#clrCloneNote').hidden = dump || !Object.keys(D.items).some(function (k) { return D.items[k].length; });
		$('#clrOverwriteWrap').hidden = !dump;
		$('#clrOverwrite').checked = S.overwrite; $('#clrOverwriteWarn').hidden = !S.overwrite;
		refsStore();
	}

	$('#clrSetAll').addEventListener('change', function () {
		var v = this.value;
		if (!v || !D) return;
		document.querySelectorAll('#clrTableList [data-table]').forEach(function (r) {
			var t = r.getAttribute('data-table'), view = D.tables.some(function (x) { return x.name === t && x.view; });
			if (isDump()) S.tables[t] = view && v === 'data' ? 'structure' : v; else S.copy[t].mode = v;
		});
		refsDraw();
	});
	document.querySelectorAll('[data-clr-all]').forEach(function (h) {
		h.addEventListener('change', function () {
			var kind = h.closest('[data-clr-kind]').getAttribute('data-clr-kind'), ticks = S.items[isDump() ? 'dump' : 'clone'];
			(D.items[kind] || []).forEach(function (it) { ticks[kind + '|' + it.id] = h.checked; });
			refsDraw();
		});
	});
	$('#clrOverwrite').addEventListener('change', function () { S.overwrite = this.checked; refsDraw(); });
	$('#clrAdd').addEventListener('change', function () {
		var k = this.value;
		if (!k) return;
		if (S.extra.indexOf(k) < 0) S.extra.push(k);
		if (k.indexOf('table|') !== 0) S.items[isDump() ? 'dump' : 'clone'][k] = true;
		else if (!S.tables[k.slice(6)] || S.tables[k.slice(6)] === 'none') S.tables[k.slice(6)] = 'structure';
		if (this.tomselect) this.tomselect.clear(true); else this.value = '';
		refsLoad(false);
	});

	form.addEventListener('submit', function (e) {
		var b = e.submitter;
		if (b && b.hasAttribute('data-confirm-submit') && !window.confirm(b.getAttribute('data-confirm-submit'))) e.preventDefault();
	});
	src.addEventListener('change', function () { load(false); });
	form.addEventListener('change', function (e) {
		if (e.target === src || e.target.closest('#clRefs')) return;
		sync();
		if (/^(subforms|subform_ids\[\]|iframes|iframe_ids\[\]|tabs\[\]|objects)$/.test(e.target.name)) refsLoad(false);
		else if (/^(dump|target|dest_mode)$/.test(e.target.name)) refsDraw();
	});
	load(true);

	var sql = document.getElementById('clSql');
	if (sql) {
		$('#clCopySql').addEventListener('click', function () {
			var b = this, done = function () { b.innerHTML = '<i class="bi bi-check2 me-1"></i>' + b.getAttribute('data-copied'); };
			if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(sql.value).then(done);
			else { sql.select(); try { document.execCommand('copy'); done(); } catch (e) { /* ignore */ } }
		});
		$('#clDownloadSql').addEventListener('click', function () {
			NuUtil.save(sql.value, this.getAttribute('data-name') || 'clone.sql', 'application/sql');
		});
		document.getElementById('clDumpCard').scrollIntoView({block: 'start'});
	}
})();
