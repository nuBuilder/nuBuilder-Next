/* global nuBs, nuConfirmAsk */
/* nuBuilder Next – AI assistant of the procedure editor (pages/nuprocedures.php, core/nuprocai.php, route ?p=procai):
 * a side pane with a conversation; works on the selected lines or the whole procedure, shows the proposal as a diff,
 * checks it on the server (PHP syntax, tables / columns) and puts it into the editor on "Apply" – nothing is saved here. */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var D = {};
	try { D = (JSON.parse($('#procData').textContent) || {}).procai || null; } catch (e) { D = null; }
	var btn = $('#procAiBtn'), eds = window.nuProcEditors || {}, cm = eds.sph_php;
	if (!D || !btn || !cm) return;
	var M = D.msg || {}, configs = D.configs || [];
	var el = function (t, a, k) { return NuUtil.el(t, a, k); };
	var esc = function (v) { return NuUtil.esc(v); };
	var hist = [], tables = [], tablesLoaded = false, ctl = null, pending = null;
	var ctx = {sel: true, ref: true, test: false, rows: false};
	var CFG_STORE = 'nunext-ai-config';

	function fmt(s) { var a = Array.prototype.slice.call(arguments, 1), i = 0; return String(s).replace(/%[sd]/g, function () { return a[i++]; }); }
	function post(url, data, signal) { return NuUtil.post(url, NuUtil.form(data), {csrf: D.csrf, signal: signal}); }
	function copy(text) {
		NuUtil.copy(text).then(function () { NuUtil.toast(M.pai_copied); }, function () { /* the user copies by hand */ });
	}

	// ------------------------------------------------------------------ the pane
	var pane = el('aside', {id: 'procAi', 'class': 'nuProcAi', 'aria-label': M.pai_title, hidden: true});
	var sel = el('select', {'class': 'form-select form-select-sm', id: 'procAiProvider', 'aria-label': M.pai_title});
	configs.forEach(function (c) { sel.appendChild(el('option', {value: c.id, text: c.name + (c.model ? ' · ' + c.model : '')})); });
	var saved = nuStore.get(CFG_STORE, '');
	if (saved && configs.some(function (c) { return c.id === saved; })) sel.value = saved;
	var head = el('div', {'class': 'nuPaiHead'}, [
		el('div', {'class': 'nuPaiTitle'}, [el('i', {'class': 'bi bi-stars me-1', 'aria-hidden': 'true'}), M.pai_title]),
		el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', id: 'procAiNew', title: M.pai_new_chat, 'aria-label': M.pai_new_chat},
			[el('i', {'class': 'bi bi-plus-lg'})]),
		el('button', {type: 'button', 'class': 'btn-close', id: 'procAiClose', 'aria-label': M.pai_close})
	]);
	pane.appendChild(head);
	var provRow = el('div', {'class': 'nuPaiProv'});
	if (configs.length) provRow.appendChild(sel);
	else {
		var none = el('div', {'class': 'small text-body-secondary', id: 'procAiNoProvider', text: M.pai_no_provider});
		if (D.setup) none.appendChild(el('a', {href: D.setup, 'class': 'ms-1', target: '_blank', text: M.pai_setup}));
		provRow.appendChild(none);
	}
	var lockBox = el('div', {'class': 'input-group input-group-sm nuPaiLock', id: 'procAiLock', hidden: true}, [
		el('input', {type: 'password', 'class': 'form-control', id: 'procAiPw', placeholder: M.pai_password, 'aria-label': M.pai_password, autocomplete: 'off'}),
		el('button', {type: 'button', 'class': 'btn btn-outline-secondary', id: 'procAiUnlock', text: M.pai_unlock})
	]);
	provRow.appendChild(lockBox);
	pane.appendChild(provRow);

	var chips = el('div', {'class': 'nuPaiChips', id: 'procAiChips'});
	pane.appendChild(el('div', {'class': 'nuPaiSent'}, [el('div', {'class': 'nuPaiLabel', text: M.pai_sent}), chips]));
	var log = el('div', {'class': 'nuPaiLog', id: 'procAiLog', 'aria-live': 'polite'});
	pane.appendChild(log);

	var quick = el('div', {'class': 'nuPaiQuick', id: 'procAiQuick'});
	[['explain', 'bi-question-circle', M.pai_q_explain], ['fix', 'bi-bug', M.pai_q_fix], ['comments', 'bi-chat-left-text', M.pai_q_comments],
		['quote', 'bi-quote', M.pai_q_quote]].forEach(function (q) {
		quick.appendChild(el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary nuPaiQ', 'data-q': q[0]},
			[el('i', {'class': 'bi ' + q[1] + ' me-1', 'aria-hidden': 'true'}), q[2]]));
	});
	var req = el('textarea', {'class': 'form-control', id: 'procAiReq', rows: 3, 'aria-label': M.pai_req_label});
	var askBtn = el('button', {type: 'button', 'class': 'btn btn-primary btn-sm', id: 'procAiAsk'}, [el('i', {'class': 'bi bi-send me-1'}), M.pai_ask]);
	var cancelBtn = el('button', {type: 'button', 'class': 'btn btn-outline-secondary btn-sm', id: 'procAiCancel', text: M.pai_cancel, hidden: true});
	var copyBtn = el('button', {type: 'button', 'class': 'btn btn-outline-secondary btn-sm', id: 'procAiCopy'}, [el('i', {'class': 'bi bi-clipboard me-1'}), M.pai_copy_prompt]);
	var pasteBtn = el('button', {type: 'button', 'class': 'btn btn-outline-secondary btn-sm', id: 'procAiPasteBtn', text: M.pai_paste});
	var pasteTa = el('textarea', {'class': 'form-control form-control-sm', id: 'procAiPaste', rows: 4, placeholder: M.pai_paste_ph, 'aria-label': M.pai_paste});
	var pasteBox = el('div', {'class': 'nuPaiPaste', id: 'procAiPasteBox', hidden: true}, [pasteTa,
		el('button', {type: 'button', 'class': 'btn btn-sm btn-primary mt-1', id: 'procAiUse', text: M.pai_paste_use})]);
	var status = el('div', {'class': 'nuPaiStatus small text-body-secondary', id: 'procAiStatus'});
	pane.appendChild(el('div', {'class': 'nuPaiFoot'}, [quick, req,
		el('div', {'class': 'nuPaiBtns'}, [askBtn, cancelBtn, copyBtn, pasteBtn, el('span', {'class': 'small text-body-secondary ms-auto nuPaiKeys', text: 'Ctrl+Enter'})]),
		pasteBox, status]));
	document.body.appendChild(pane);
	if (!configs.length) askBtn.disabled = true;

	// ------------------------------------------------------------------ open / close
	function open(on) {
		pane.hidden = !on;
		document.documentElement.classList.toggle('nuProcAiOpen', on);
		btn.setAttribute('aria-expanded', on ? 'true' : 'false');
		btn.classList.toggle('active', on);
		if (on) {
			if (!tablesLoaded) loadTables();
			syncLock(); drawChips(); if (!log.children.length) drawEmpty();
			if (window.nuHasKeyboard && window.nuHasKeyboard()) req.focus();
		}
		window.dispatchEvent(new Event('resize'));
		Object.keys(eds).forEach(function (k) { eds[k].refresh(); });
	}
	btn.addEventListener('click', function () { open(pane.hidden); });
	$('#procAiClose').addEventListener('click', function () { open(false); btn.focus(); });
	$('#procAiNew').addEventListener('click', function () {
		if (ctl) ctl.abort();
		hist = []; pending = null; log.innerHTML = ''; pasteBox.hidden = true; status.textContent = '';
		tablesLoaded = false; loadTables(); drawEmpty();
	});
	pane.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && !e.defaultPrevented && !document.querySelector('.modal.show')) { open(false); btn.focus(); }
	});
	req.addEventListener('keydown', function (e) { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); ask(); } });

	// ------------------------------------------------------------------ provider + password
	function cfg() { for (var i = 0; i < configs.length; i++) if (configs[i].id === sel.value) return configs[i]; return null; }
	function syncLock() { var c = cfg(); lockBox.hidden = !(c && c.locked); askBtn.disabled = !c || c.locked || !!ctl; }
	// another provider starts a new conversation: what was said before (code, tables, test results) is not sent to it
	sel.addEventListener('change', function () {
		nuStore.set(CFG_STORE, sel.value);
		if (ctl) ctl.abort();
		if (hist.length) {
			hist = []; pending = null; pasteBox.hidden = true;
			log.appendChild(el('div', {'class': 'nuPaiNewConv small text-body-secondary border-top pt-2 mt-2', text: fmt(M.pai_switched, sel.options[sel.selectedIndex].text)}));
			log.scrollTop = log.scrollHeight;
		}
		syncLock();
	});
	$('#procAiUnlock').addEventListener('click', function () {
		var pw = $('#procAiPw');
		post(D.ask, {action: 'unlock', feature: 'procedure', provider: sel.value, password: pw.value}).then(function (d) {
			if (d.ok) { var c = cfg(); if (c) c.locked = false; pw.value = ''; syncLock(); say(''); } else say(d.error || M.pai_failed, true);
		});
	});

	// ------------------------------------------------------------------ what is sent
	function selRange() {
		if (!cm.somethingSelected()) return null;
		var a = cm.getCursor('from'), b = cm.getCursor('to'), to = b.line;
		if (b.ch === 0 && to > a.line) to--;
		return {from: a.line, to: to};
	}
	function loadTables() {
		tablesLoaded = true;
		post(D.url, {action: 'tables', code: cm.getValue()}).then(function (d) {
			if (d.ok) { tables = (d.tables || []).map(function (t) { return {name: t, on: true}; }); drawChips(); }
		});
	}
	function chip(key, label, on, tip, fixed) {
		var b = el('button', {type: 'button', 'class': 'nuPaiChip' + (on ? ' nuPaiOn' : ''), 'data-chip': key, 'aria-pressed': on ? 'true' : 'false', title: tip || ''},
			[el('i', {'class': 'bi ' + (on ? 'bi-check-lg' : 'bi-plus-lg'), 'aria-hidden': 'true'}), label]);
		if (fixed) b.disabled = true;
		return b;
	}
	function drawChips() {
		chips.innerHTML = '';
		chips.appendChild(chip('code', M.pai_ctx_code, true, '', true));
		var r = selRange();
		if (r) chips.appendChild(chip('sel', fmt(M.pai_ctx_sel, (r.from + 1) + '–' + (r.to + 1)), ctx.sel));
		tables.forEach(function (t, i) { chips.appendChild(chip('t:' + i, t.name, t.on, M.pai_ctx_table_tip)); });
		chips.appendChild(chip('ref', M.pai_ctx_ref, ctx.ref));
		chips.appendChild(chip('test', M.pai_ctx_test, ctx.test));
		chips.appendChild(chip('rows', M.pai_ctx_rows, ctx.rows, M.pai_ctx_rows_tip));
		var dl = $('#procAiTableList');
		if (!dl) {
			dl = el('datalist', {id: 'procAiTableList'});
			(D.tables || []).slice(0, 3000).forEach(function (t) { dl.appendChild(el('option', {value: t})); });
			pane.appendChild(dl);
		}
		chips.appendChild(el('input', {type: 'text', 'class': 'form-control form-control-sm nuPaiAddTable', id: 'procAiAddTable', list: 'procAiTableList',
			placeholder: M.pai_ctx_add_table, 'aria-label': M.pai_ctx_add_table}));
	}
	chips.addEventListener('click', function (e) {
		var b = e.target.closest('.nuPaiChip');
		if (!b || b.disabled) return;
		var k = b.getAttribute('data-chip');
		if (k.indexOf('t:') === 0) { var t = tables[+k.slice(2)]; t.on = !t.on; } else ctx[k] = !ctx[k];
		drawChips();
		var nb = chips.querySelector('[data-chip="' + k + '"]'); if (nb) nb.focus();
	});
	chips.addEventListener('change', function (e) {
		if (e.target.id !== 'procAiAddTable') return;
		var v = e.target.value.trim(), all = D.tables || [], hit = null;
		for (var i = 0; i < all.length; i++) if (all[i].toLowerCase() === v.toLowerCase()) hit = all[i];
		if (!hit) return;
		if (!tables.some(function (t) { return t.name === hit; })) tables.push({name: hit, on: true});
		drawChips();
		var inp = $('#procAiAddTable'); if (inp) inp.focus();
	});
	cm.on('cursorActivity', function () { if (!pane.hidden) { clearTimeout(drawChips.t); drawChips.t = setTimeout(keepFocusDraw, 150); } });
	function keepFocusDraw() { var a = document.activeElement; if (a && chips.contains(a)) return; drawChips(); }   // not while a chip / the table field has the focus

	function testText() {
		var r = $('#procResult');
		return r && !r.hidden ? r.innerText.trim() : '';
	}
	function procLabel() {
		var c = $('#sph_code'), d = $('#sph_description');
		return [c ? c.value : '', d ? d.value : ''].filter(function (v) { return v; }).join(' – ');
	}

	// ------------------------------------------------------------------ one request
	function turn(request, mode) {
		var code = cm.getValue(), r = mode !== 'new' && ctx.sel ? selRange() : null;
		if (code.trim() === '') { mode = mode === 'explain' ? 'explain' : 'new'; r = null; }
		var lines = code.split('\n'), from = r ? r.from : 0, to = r ? r.to : lines.length - 1;
		return {request: request, mode: mode || 'change', code: code, sel: !!r, from: from, to: to,
			base: r ? lines.slice(from, to + 1).join('\n') : code};
	}
	function promptOf(t) {
		return post(D.url, {action: 'prompt', request: t.request, mode: t.mode, code: t.code, part: t.sel ? t.base : '', from: t.sel ? t.from + 1 : 0,
			to: t.sel ? t.to + 1 : 0, js: eds.sph_javascript ? eds.sph_javascript.getValue() : '', test: testText(), test_on: ctx.test ? '1' : '0',
			tables: JSON.stringify(tables.filter(function (x) { return x.on; }).map(function (x) { return x.name; })),
			ref: ctx.ref ? '1' : '0', rows: ctx.rows ? '1' : '0', first: hist.length ? '0' : '1', proc: procLabel()});
	}
	function busy(on) {
		askBtn.hidden = on; cancelBtn.hidden = !on;
		Array.prototype.forEach.call(quick.querySelectorAll('button'), function (b) { b.disabled = on; });
		if (!on) { ctl = null; syncLock(); }
	}
	function say(text, bad) { status.textContent = text || ''; status.classList.toggle('text-danger', !!bad); }

	function ask(request, mode) {
		request = (request || req.value).trim();
		if (!request || ctl) return;
		var c = cfg();
		if (!c || c.locked) return;
		var t = turn(request, mode);
		addUser(request, t);
		req.value = '';
		ctl = window.AbortController ? new AbortController() : {abort: function () {}, signal: undefined};
		busy(true); say(M.pai_waiting);
		var wait = addWait(), prov = sel.value, conv = hist, mine = ctl;   // the provider and conversation it was asked in
		promptOf(t).then(function (p) {
			if (!p.ok) throw new Error(p.error || M.pai_failed);
			if (conv !== hist || (mine.signal && mine.signal.aborted)) throw new DOMException('', 'AbortError');
			return post(D.ask, {action: 'ask', feature: 'procedure', provider: prov, prompt: p.prompt, history: JSON.stringify(conv)}, mine.signal)
				.then(function (d) {
					if (conv !== hist) throw new DOMException('', 'AbortError');
					if (!d.ok) throw new Error(d.error || M.pai_failed);
					hist.push(['user', p.prompt], ['assistant', d.text]);
					wait.remove(); say(d.note || ''); busy(false);
					answer(d.text, t);
				});
		}).catch(function (e) {
			wait.remove();
			if (ctl === mine) busy(false);
			say(e && e.name === 'AbortError' ? M.pai_cancel : (e && e.message) || M.pai_failed, !(e && e.name === 'AbortError'));
		});
	}
	askBtn.addEventListener('click', function () { ask(); });
	cancelBtn.addEventListener('click', function () { if (ctl) ctl.abort(); });

	copyBtn.addEventListener('click', function () {
		var request = req.value.trim();
		if (!request) { req.focus(); return; }
		var t = turn(request);
		promptOf(t).then(function (p) {
			if (!p.ok) { say(p.error || M.pai_failed, true); return; }
			copy(p.prompt);
			pending = {t: t, prompt: p.prompt, request: request};
			pasteBox.hidden = false; pasteTa.focus();
		});
	});
	pasteBtn.addEventListener('click', function () { pasteBox.hidden = !pasteBox.hidden; if (!pasteBox.hidden) pasteTa.focus(); });
	$('#procAiUse').addEventListener('click', function () {
		var text = pasteTa.value.trim();
		if (!text) return;
		var t = pending ? pending.t : turn(req.value.trim() || '…');
		if (pending) { addUser(pending.request, t); hist.push(['user', pending.prompt], ['assistant', text]); req.value = ''; }
		pending = null; pasteTa.value = ''; pasteBox.hidden = true;
		answer(text, t);
	});

	quick.addEventListener('click', function (e) {
		var b = e.target.closest('.nuPaiQ');
		if (!b) return;
		var q = b.getAttribute('data-q');
		if (q === 'explain') ask(M.pai_q_explain_req, 'explain');
		else if (q === 'comments') ask(M.pai_q_comments_req);
		else if (q === 'quote') ask(M.pai_q_quote_req);
		else if (q === 'fix') {
			post(D.url, {action: 'check', code: cm.getValue()}).then(function (d) {
				var list = (d.syntax || []).map(function (s) { return 'Line ' + s.line + ': ' + s.msg; }).concat(d.warnings || []), test = testText();
				if (test) ctx.test = true;
				if (!list.length && !test) { say(M.pai_q_fix_none); return; }
				ask(M.pai_q_fix_req + (list.length ? '\n- ' + list.join('\n- ') : ''));
			});
		}
	});

	// ------------------------------------------------------------------ the conversation
	function drawEmpty() {
		var newCode = cm.getValue().trim() === '';
		req.placeholder = newCode ? M.pai_req_ph_new : M.pai_req_ph;
		quick.hidden = newCode;
		if (log.children.length) return;
		log.appendChild(el('div', {'class': 'nuPaiEmpty small text-body-secondary', text: newCode ? M.pai_empty_new : M.pai_empty}));
	}
	function msg(who, cls) {
		var e = log.querySelector('.nuPaiEmpty'); if (e) e.remove();
		var m = el('div', {'class': 'nuPaiMsg ' + cls}, [el('div', {'class': 'nuPaiWho', text: who})]);
		log.appendChild(m);
		return m;
	}
	function addUser(text, t) {
		var m = msg(M.pai_you, 'nuPaiUser');
		m.appendChild(el('div', {'class': 'nuPaiText', text: text}));
		if (t.sel) m.appendChild(el('div', {'class': 'nuPaiMeta', text: fmt(M.pai_ctx_sel, (t.from + 1) + '–' + (t.to + 1))}));
		log.scrollTop = log.scrollHeight;
	}
	function addWait() {
		var m = msg(M.pai_ai, 'nuPaiAi nuPaiWait');
		m.appendChild(el('div', {'class': 'nuPaiText'}, [el('span', {'class': 'spinner-border spinner-border-sm me-2', 'aria-hidden': 'true'}), M.pai_waiting]));
		log.scrollTop = log.scrollHeight;
		return m;
	}
	function rich(text) {
		var h = esc(text.trim());
		h = h.replace(/`([^`\n]+)`/g, '<code>$1</code>').replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>');
		return el('div', {'class': 'nuPaiText', html: h});
	}
	/** The last fenced block of the answer: {code, text without it} – code null when there is none. */
	function split(text) {
		var re = /```[a-zA-Z0-9_-]*[ \t]*\r?\n([\s\S]*?)```/g, m, last = null;
		while ((m = re.exec(text))) last = m;
		if (!last) return {code: null, text: text};
		var code = last[1].replace(/\s+$/, '').replace(/^\s*<\?php[ \t]*\r?\n?/, '');
		return {code: code, text: (text.slice(0, last.index) + text.slice(last.index + last[0].length)).replace(/\n{3,}/g, '\n\n')};
	}
	function answer(text, t) {
		var m = msg(M.pai_ai, 'nuPaiAi'), p = split(text);
		if (p.text.trim()) m.appendChild(rich(p.text));
		if (t.mode !== 'explain' && p.code !== null) {
			if (p.code === t.base) m.appendChild(el('div', {'class': 'nuPaiMeta', text: M.pai_same}));
			else m.appendChild(card(p.code, t));
		} else if (t.mode !== 'explain' && p.code === null) m.appendChild(el('div', {'class': 'nuPaiMeta', text: M.pai_no_code}));
		log.scrollTop = log.scrollHeight;
	}

	// ------------------------------------------------------------------ proposal: diff, check, apply
	function diff(a, b) {
		var x = a === '' ? [] : a.split('\n'), y = b === '' ? [] : b.split('\n'), n = x.length, m = y.length, out = [];
		if (n * m > 4000000) {
			x.forEach(function (l) { out.push(['-', l]); }); y.forEach(function (l) { out.push(['+', l]); }); return out;
		}
		var L = [], i, j;
		for (i = 0; i <= n; i++) L.push(new Uint32Array(m + 1));
		for (i = n - 1; i >= 0; i--) for (j = m - 1; j >= 0; j--) L[i][j] = x[i] === y[j] ? L[i + 1][j + 1] + 1 : Math.max(L[i + 1][j], L[i][j + 1]);
		i = 0; j = 0;
		while (i < n && j < m) {
			if (x[i] === y[j]) { out.push([' ', x[i]]); i++; j++; } else if (L[i + 1][j] >= L[i][j + 1]) { out.push(['-', x[i]]); i++; } else { out.push(['+', y[j]]); j++; }
		}
		while (i < n) out.push(['-', x[i++]]);
		while (j < m) out.push(['+', y[j++]]);
		return out;
	}
	function merged(code, t) {
		if (!t.sel) return code;
		var lines = t.code.split('\n');
		return lines.slice(0, t.from).concat(code.split('\n'), lines.slice(t.to + 1)).join('\n');
	}
	function card(code, t) {
		var d = diff(t.base, code), add = 0, del = 0;
		d.forEach(function (r) { if (r[0] === '+') add++; else if (r[0] === '-') del++; });
		var badge = el('span', {'class': 'badge text-bg-secondary nuPaiSyntax', text: '…'});
		var warn = el('ul', {'class': 'nuPaiWarn', hidden: true});
		var box = el('div', {'class': 'nuPaiDiff'});
		var near = d.map(function () { return false; });
		d.forEach(function (r, i) { if (r[0] !== ' ') for (var k = Math.max(0, i - 2); k <= Math.min(d.length - 1, i + 2); k++) near[k] = true; });
		var gap = false;
		d.forEach(function (r, i) {
			if (!near[i]) { if (!gap) box.appendChild(el('div', {'class': 'nuPaiGap', text: '⋯'})); gap = true; return; }
			gap = false;
			box.appendChild(el('div', {'class': 'nuPaiLine ' + (r[0] === '+' ? 'nuPaiAdd' : r[0] === '-' ? 'nuPaiDel' : 'nuPaiCtx')},
				[el('span', {'class': 'nuPaiSign', text: r[0], 'aria-hidden': 'true'}), r[1] === '' ? ' ' : r[1]]));
		});
		var full = el('pre', {'class': 'nuPaiFull', text: code, hidden: true});
		var apply = el('button', {type: 'button', 'class': 'btn btn-sm btn-primary nuPaiApply'}, [el('i', {'class': 'bi bi-box-arrow-in-left me-1'}), M.pai_apply]);
		var show = el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary nuPaiShow', text: M.pai_show_all});
		var cp = el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary nuPaiCopy'}, [el('i', {'class': 'bi bi-clipboard me-1'}), M.pai_copy]);
		var c = el('div', {'class': 'nuPaiCard'}, [
			el('div', {'class': 'nuPaiCardHead'}, [el('span', {'class': 'fw-semibold', text: t.sel ? fmt(M.pai_change_sel, (t.from + 1) + '–' + (t.to + 1)) : M.pai_change_all}),
				el('span', {'class': 'nuPaiCount'}, [el('span', {'class': 'nuPaiPlus', text: '+' + add}), ' ', el('span', {'class': 'nuPaiMinus', text: '−' + del})]), badge]),
			warn, box, full,
			el('div', {'class': 'nuPaiActs'}, [apply, show, cp]),
			el('div', {'class': 'nuPaiNote', text: M.pai_apply_note})]);
		post(D.url, {action: 'check', code: merged(code, t)}).then(function (r) {
			var bad = (r.syntax || []).length;
			badge.textContent = bad ? M.pai_syntax_bad : M.pai_syntax_ok;
			badge.className = 'badge nuPaiSyntax ' + (bad ? 'text-bg-danger' : 'text-bg-success');
			var items = (r.syntax || []).map(function (s) { return fmt(M.pai_lines, s.line) + ': ' + s.msg; }).concat(r.warnings || []);
			items.forEach(function (w) { warn.appendChild(el('li', {text: w})); });
			warn.hidden = !items.length;
		});
		show.addEventListener('click', function () {
			full.hidden = !full.hidden; box.hidden = !full.hidden;
			show.textContent = full.hidden ? M.pai_show_all : M.pai_show_diff;
		});
		cp.addEventListener('click', function () { copy(code); });
		apply.addEventListener('click', function () { applyCode(code, t, apply); });
		return c;
	}
	function applyCode(code, t, b) {
		var now = cm.getValue(), lines = now.split('\n');
		var done = function () {
			b.disabled = true; b.textContent = M.pai_applied;
			cm.focus();
		};
		var at = function (a, z) {
			cm.replaceRange(code, {line: a, ch: 0}, {line: z, ch: (cm.getLine(z) || '').length});
			cm.setSelection({line: a, ch: 0}, {line: a + code.split('\n').length - 1, ch: 0});
			cm.scrollIntoView({line: a, ch: 0}, 80);
			done();
		};
		if (!t.sel) {
			if (now === t.code) { at(0, lines.length - 1); return; }
			nuConfirmAsk(M.pai_changed_ask, function () { at(0, cm.lineCount() - 1); }, M.pai_apply);
			return;
		}
		if (lines.slice(t.from, t.to + 1).join('\n') === t.base) { at(t.from, t.to); return; }
		var i = now.indexOf(t.base);
		if (t.base !== '' && i >= 0 && now.indexOf(t.base, i + 1) < 0) {
			var a = now.slice(0, i).split('\n').length - 1;
			at(a, a + t.base.split('\n').length - 1); return;
		}
		say(M.pai_changed_since, true);
	}
}());
