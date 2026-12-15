/* global nuBs */
/* nuBuilder Next – procedure editor (pages/nuprocedures.php): code editors, snippets, test run with nuOnProcedureRun(), tabs */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var D = {};
	try { D = JSON.parse($('#procData').textContent); } catch (e) { /* ignore */ }
	var M = D.msg || {};
	var form = $('#nuRecordForm');
	if (!form) return;
	var ro = !!form.querySelector('fieldset[disabled]');
	var editors = {};
	window.nuProcEditors = editors;   // the AI assistant (nuprocai.js) works on them

	function el(tag, attrs, kids) { return NuUtil.el(tag, attrs, kids); }

	// ------------------------------------------------------------------ code editors (CodeMirror 5)
	$$('textarea.procCode').forEach(function (ta) {
		if (!window.CodeMirror) return;
		var mode = ta.getAttribute('data-mode') === 'php' ? {name: 'php', startOpen: true} : 'javascript';
		var cm = CodeMirror.fromTextArea(ta, {mode: mode, lineNumbers: true, lineWrapping: true, matchBrackets: true, autoCloseBrackets: true,
			indentUnit: 4, tabSize: 4, indentWithTabs: true, readOnly: ro ? 'nocursor' : false});
		cm.getWrapperElement().classList.add('procCM');
		if (ta.classList.contains('is-invalid')) cm.getWrapperElement().classList.add('is-invalid');
		cm.on('change', function () { cm.save(); ta.dispatchEvent(new Event('input', {bubbles: true})); });   // marks the form as changed (red Save)
		editors[ta.id] = cm;
		var tools = $('.procCodeTools[data-for="' + ta.id + '"]');
		// code snippets (zzzzsys_code_snippet) = second tab of the toolbar's Insert menu; by scope: PHP → 3, JavaScript → 0
		if (tools && window.NuCodeTools) NuCodeTools.attach(cm, tools, {lang: ta.getAttribute('data-mode') === 'php' ? 'PHP' : 'JS', db: D.db, readOnly: ro});
		if (tools && !ro && ta.id === 'sph_php' && window.NuHashVars && D.catalog) NuHashVars.attach(cm, tools, {catalog: D.catalog});
	});
	// a dot on the JS tab while it holds code (was a badge "1" set by the server only)
	var jsTab = $('#procTabJsBtn');
	function jsMark() {
		if (!jsTab) return;
		var has = (editors.sph_javascript ? editors.sph_javascript.getValue() : ($('#sph_javascript') || {}).value || '').trim() !== '';
		jsTab.classList.toggle('nuHasCode', has);
		if (has) { jsTab.title = jsTab.getAttribute('data-has'); jsTab.setAttribute('aria-label', 'JS, ' + jsTab.title); } else { jsTab.removeAttribute('title'); jsTab.removeAttribute('aria-label'); }
	}
	if (editors.sph_javascript) editors.sph_javascript.on('change', jsMark);
	jsMark();
	if (window.NuCodeTools && NuCodeTools.guardForm) NuCodeTools.guardForm(document.getElementById('nuRecordForm'));   // syntax errors: ask before saving
	// editors in hidden tabs need a refresh when shown
	$$('#procTabs [data-bs-toggle="tab"]').forEach(function (b) {
		b.addEventListener('shown.bs.tab', function () { Object.keys(editors).forEach(function (k) { editors[k].refresh(); }); fitEditors(); });
	});
	// the editor of the shown tab fills the window down to its bottom edge (as the nuconfig.php editor): the page's content below
	// it (a test result …) stays reachable by scrolling; at least 22rem / 16rem (JS); not while the code tools' full screen sizes it
	function fitEditors() {
		Object.keys(editors).forEach(function (k) {
			var cm = editors[k], w = cm.getWrapperElement();
			if (!w.offsetParent || w.closest('.nuCodeFull')) return;
			w.classList.add('procCMFit');
			cm.setSize(null, 'auto');
			var r = w.getBoundingClientRect(), main = document.getElementById('main'), end = 0;
			// the end of the page's content (not the window: a short page is stretched to the window's height)
			[main].concat(main ? [].slice.call(main.parentElement.children).filter(function (x) { return x !== main && x.offsetParent
				&& getComputedStyle(x).position !== 'fixed'; }) : []).forEach(function (x) {
				if (x) end = Math.max(end, x.getBoundingClientRect().bottom + (parseFloat(getComputedStyle(x).marginBottom) || 0));
			});
			var after = end - r.bottom;
			var min = k === 'sph_javascript' ? 256 : 352;
			cm.setSize(null, Math.max(min, Math.floor(window.innerHeight - (r.top + window.scrollY) - Math.max(0, after) - 1)));
		});
	}
	var fitTm = null, fitLater = function () { clearTimeout(fitTm); fitTm = setTimeout(fitEditors, 80); };
	window.addEventListener('resize', fitLater);
	document.addEventListener('shown.bs.collapse', fitLater);   // Details opened / closed
	document.addEventListener('hidden.bs.collapse', fitLater);
	var pf = document.getElementById('procFields');
	if (pf) pf.addEventListener('toggle', fitLater);
	fitEditors();
	setTimeout(fitEditors, 300);                               // after fonts and the remembered tab

	// ------------------------------------------------------------------ JS tab: example
	var ex = $('#procJsExample');
	if (ex) ex.addEventListener('click', function () {
		var cm = editors.sph_javascript;
		var code = "function nuOnProcedureRun() {\n\t// runs before the procedure when it is started from here\n\t// nuSetProperty('myproperty', 'myvalue');   // → #myproperty# in the PHP code\n\t// return false;                             // cancels the run\n}\n";
		if (cm) { if (cm.getValue().trim() === '' || window.confirm(ex.textContent.trim() + '?')) cm.setValue(code); cm.focus(); }
	});

	// ------------------------------------------------------------------ access levels: count, filter, all / none
	var countBadge = $('#procAccessCount'), everyone = $('#sph_global');
	function updateCount() {
		if (!countBadge) return;
		countBadge.textContent = everyone && everyone.checked ? countBadge.getAttribute('data-everyone') : String($$('#procAccessList input[type=checkbox]:checked').length);
	}
	$$('#procAccessList input, #sph_global').forEach(function (i) { i.addEventListener('change', updateCount); });
	var accSearch = $('#procAccessSearch');
	if (accSearch) accSearch.addEventListener('input', function () {
		var q = accSearch.value.trim().toLowerCase();
		$$('#procAccessList [data-text]').forEach(function (l) { l.classList.toggle('d-none', q !== '' && l.getAttribute('data-text').indexOf(q) < 0); });
	});
	$$('[data-access-all]').forEach(function (b) {
		b.addEventListener('click', function () {
			var on = b.getAttribute('data-access-all') === '1';
			$$('#procAccessList [data-text]:not(.d-none) input').forEach(function (i) { i.checked = on; });
			updateCount();
			form.dispatchEvent(new Event('change'));
		});
	});

	// ------------------------------------------------------------------ remember the tab
	// as on form pages: the last tab comes back only when the same procedure is shown again (after Save, reload, Back / Forward);
	// a procedure opened anew starts on its first tab. Kept per procedure for this browser tab only
	var procId = new URLSearchParams(location.search).get('id') || '';
	var TAB_STORE = 'nunext-proc-tab:' + procId;
	var sameProc = function () {
		var nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
		if (nav && (nav.type === 'reload' || nav.type === 'back_forward')) return true;
		try {
			var ref = new URL(document.referrer), here = new URL(location.href);
			return ref.origin === here.origin && ref.pathname === here.pathname && ref.searchParams.get('p') === here.searchParams.get('p')
				&& (ref.searchParams.get('id') || '') === procId;
		} catch (x) { return false; }
	};
	try {
		var last = /^#(php|js|access|usage|history)$/.test(location.hash) ? location.hash.slice(1)   // #access: link of the procedures list
			: (procId && sameProc() ? nuStore.session.get(TAB_STORE) : null);
		if (/[?&]cl=\d/.test(location.search)) last = null;   // a line link of the code search shows the editor's own tab
		var tb = last && $('#procTabs [data-tab="' + last + '"]');
		if (tb && nuBs.ready() && !form.querySelector('.is-invalid')) nuBs.tab(tb).show();
	} catch (e) { /* ignore */ }
	$$('#procTabs [data-tab]').forEach(function (b) { b.addEventListener('shown.bs.tab', function () { if (procId) nuStore.session.set(TAB_STORE, b.getAttribute('data-tab')); }); });

	// ------------------------------------------------------------------ test run (saved version), with nuOnProcedureRun() first
	var dirty = false;
	form.addEventListener('input', function () { dirty = true; });
	form.addEventListener('change', function () { dirty = true; });
	var result = $('#procResult');

	function showResult(res, mode) {
		result.hidden = false;
		result.innerHTML = '';
		res = res || {};   // a response without a JSON object
		var ok = !!res.ok;
		var box = el('div', {'class': 'alert py-2 mb-0 small ' + (ok ? 'alert-success' : 'alert-danger')});
		box.appendChild(el('div', {'class': 'fw-semibold', text: ok ? M.done : M.failed}));
		(res.errors || []).forEach(function (e) { box.appendChild(el('div', {text: e.message || String(e)})); });
		if (res.output && mode !== 'window') { box.appendChild(el('div', {'class': 'mt-1 fw-semibold', text: M.output})); box.appendChild(el('pre', {'class': 'procResultPre', text: res.output})); }
		if (res.js && res.js.length) { box.appendChild(el('div', {'class': 'mt-1 fw-semibold', text: M.js})); box.appendChild(el('pre', {'class': 'procResultPre', text: res.js.join('\n')})); }
		if (res.debug && res.debug.length) { box.appendChild(el('div', {'class': 'mt-1 fw-semibold', text: M.debug})); box.appendChild(el('pre', {'class': 'procResultPre', text: res.debug.join('\n')})); }
		result.appendChild(box);
	}

	function doRun(mode, props) {
		var w = mode === 'window' ? window.open('', '_blank') : null;
		result.hidden = false;
		result.innerHTML = '';
		result.appendChild(el('div', {'class': 'small text-body-secondary', text: M.running}));
		var fd = new FormData();
		fd.append('_csrf', form.querySelector('input[name=_csrf]').value);
		fd.append('action', 'run');
		fd.append('props', JSON.stringify(props || {}));
		return fetch(D.url, {method: 'POST', body: fd, credentials: 'same-origin', headers: {'Accept': 'application/json'}})
			.then(function (r) {
				// a procedure that sends a file: saved, its name shown as the result
				var cd = r.headers.get('Content-Disposition') || '';
				if (r.ok && /attachment/i.test(cd)) {
					var m = /filename\*=UTF-8''([^;]+)/i.exec(cd), m2 = /filename="?([^";]+)"?/i.exec(cd);
					var name = m ? decodeURIComponent(m[1]) : (m2 ? m2[1] : 'download');
					return r.blob().then(function (bl) {
						var url = URL.createObjectURL(bl), a = document.createElement('a');
						a.href = url; a.download = name; a.className = 'd-none';
						document.body.appendChild(a); a.click(); a.remove();
						setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
						return {ok: true, file: name};
					});
				}
				return r.json();
			})
			.then(function (res) {
				if (res.file) { if (w) w.close(); result.innerHTML = ''; result.appendChild(el('div', {'class': 'alert alert-success py-2 small mb-0', id: 'procResultFile', text: '⬇ ' + res.file})); return; }
				showResult(res, mode);
				if (w) { w.document.open(); w.document.write(res.output
					|| (res.errors || []).map(function (e) { return '<p>' + String(e.message).replace(/[<&]/g, function (c) { return c === '<' ? '&lt;' : '&amp;'; }) + '</p>'; }).join('')); w.document.close(); }
			})
			.catch(function (e) { showResult({ok: false, errors: [{message: e.message}]}, mode); if (w) w.close(); });
	}

	function run(mode) {
		if (dirty && M.unsaved && !window.confirm(M.unsaved)) return;
		var props = {};
		var active = $('#sph_javascript_active'), js = editors.sph_javascript ? editors.sph_javascript.getValue() : ($('#sph_javascript') || {}).value || '';
		if (active && active.checked && js.trim() !== '') {
			// nuBuilder: the JS tab's nuOnProcedureRun() runs first; nuSetProperty passes values (#name#), return false cancels,
			// nuRunThisProcedure() runs it later (asynchronous code)
			var saved = {nuSetProperty: window.nuSetProperty, nuGetProperty: window.nuGetProperty, nuRunThisProcedure: window.nuRunThisProcedure};
			window.nuSetProperty = function (k, v) { props[String(k)] = v; };
			window.nuGetProperty = function (k) { return props[String(k)]; };
			window.nuRunThisProcedure = function () { doRun(mode, props); };
			var r;
			try {
				r = (new Function(js + '\n;return typeof nuOnProcedureRun === "function" ? nuOnProcedureRun() : undefined;'))();   // eslint-disable-line no-new-func
			} catch (e) {
				showResult({ok: false, errors: [{message: 'nuOnProcedureRun: ' + e.message}]}, mode);
				return;
			} finally {
				setTimeout(function () { Object.keys(saved).forEach(function (k) { if (saved[k] === undefined) { try { delete window[k]; } catch (x) { window[k] = undefined; } } else window[k] = saved[k]; }); }, 30000);
			}
			if (r === false) { result.hidden = false; result.innerHTML = ''; result.appendChild(el('div', {'class': 'small text-body-secondary', text: M.cancelled})); return; }
		}
		doRun(mode, props);
	}
	$$('[data-run]').forEach(function (b) { b.addEventListener('click', function () { run(b.getAttribute('data-run')); }); });
})();
