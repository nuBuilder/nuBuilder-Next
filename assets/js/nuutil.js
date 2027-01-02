/*
 * Shared helpers of nuBuilder Next's page scripts (code review R1 / R2 / Q4) – loaded on every page right after nubs.js,
 * before nuapp.js and the page's own script. One place to review instead of a copy in every file:
 *   NuUtil.el(tag, classOrAttrs, textOrChildren)  an element: 'cls' or {class, text, html, onclick …, other attributes}; a text, a node or a list
 *   NuUtil.esc(value)                             HTML-escaped text (& < > " ')
 *   NuUtil.text(html)                             the plain text of HTML, nothing in it runs
 *   NuUtil.fold(text)                             for comparing what a person typed: lower case, no accents, ß = ss, ł = l, æ = ae … – both sides
 *   NuUtil.csrf()                                 the form token of the page
 *   NuUtil.post(url, body, opt)                   fetch POST with the token: an object goes as JSON; answers the parsed JSON
 *   NuUtil.toast(text, ok, opt)                   a short message bottom right (ok false = error); opt {box: id, action: [label, fn], ms}
 *   NuUtil.splitter(host, opt)                    drag handle for the width of a docked panel (mouse, touch, keyboard, stored per browser)
 *   nuStore.get / set / remove(key)               localStorage that never throws (private windows, blocked storage); nuStore.session.* = sessionStorage
 */
(function () {
	'use strict';
	if (window.NuUtil) return;

	var ESC = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'};
	/** Plain text of HTML. In a document of its own: scripts and event attributes of the text never run (they do in $('<div>').html(…)). */
	function text(html) { return new DOMParser().parseFromString(String(html === null || html === undefined ? '' : html), 'text/html').body.textContent; }

	/** Text as a search compares it: "Straße" = "strasse", "Łódź" = "lodz", "Zürich" = "zurich"; other scripts stay. Fold both the words and the text. */
	var FOLD = {'ß': 'ss', 'æ': 'ae', 'œ': 'oe', 'ø': 'o', 'đ': 'd', 'ð': 'd', 'ł': 'l', 'þ': 'th', 'ı': 'i'};
	function fold(s) {
		s = String(s === null || s === undefined ? '' : s).toLowerCase();
		if (!/[^\x00-\x7f]/.test(s)) return s;
		return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[ßæœøđðłþı]/g, function (c) { return FOLD[c]; });
	}

	function esc(s) { return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) { return ESC[c]; }); }

	function add(e, c) {
		if (c === null || c === undefined || c === false) return;
		if (Array.isArray(c)) { c.forEach(function (x) { add(e, x); }); return; }
		e.appendChild(typeof c === 'object' && c.nodeType ? c : document.createTextNode(String(c)));
	}
	function el(tag, attrs, kids) {
		var e = document.createElement(tag);
		if (typeof attrs === 'string') { if (attrs) e.className = attrs; }
		else if (attrs) Object.keys(attrs).forEach(function (k) {
			var v = attrs[k];
			if (v === null || v === undefined) return;
			// false leaves the attribute out (disabled: false) – except aria-* / data-*, where "false" is a value
			if (v === false && !/^(aria|data)-/.test(k)) return;
			if (k === 'text') e.textContent = v;
			else if (k === 'html') e.innerHTML = v;
			else if (k === 'class' || k === 'className') e.className = v;
			else if (k.slice(0, 2) === 'on' && typeof v === 'function') e.addEventListener(k.slice(2), v);
			else e.setAttribute(k, v === true ? '' : v);
		});
		if (Array.isArray(kids) || (kids && typeof kids === 'object' && kids.nodeType)) add(e, kids);
		else if (kids !== null && kids !== undefined) e.textContent = String(kids);
		return e;
	}

	function csrf() {
		var n = window.nuNext;
		if (n && n.csrf) return n.csrf;
		var m = document.querySelector('meta[name="nu-csrf"]');
		if (m) return m.getAttribute('content') || '';
		var d = document.querySelector('[data-csrf]');
		if (d) return d.getAttribute('data-csrf') || '';
		var i = document.querySelector('input[name="_csrf"]');
		return i ? i.value : '';
	}

	/**
	 * POST with the form token. body: a plain object (sent as JSON), FormData, URLSearchParams or a string. Answers the parsed JSON;
	 * an answer that is not JSON gives {ok: false, error: 'HTTP <status>'} – opt.strict rejects instead, opt.raw answers the Response.
	 * opt: {csrf, headers, method, keepalive, signal, raw, strict}
	 */
	function post(url, body, opt) {
		opt = opt || {};
		var h = {'X-CSRF-Token': opt.csrf || csrf(), 'Accept': 'application/json'};
		var json = body !== undefined && body !== null && typeof body === 'object' && !(body instanceof FormData) && !(body instanceof URLSearchParams) && !(body instanceof Blob);
		if (json) h['Content-Type'] = 'application/json';
		Object.keys(opt.headers || {}).forEach(function (k) { h[k] = opt.headers[k]; });
		if (body instanceof FormData || body instanceof URLSearchParams) pack(body);
		var o = {method: opt.method || 'POST', credentials: 'same-origin', headers: h, body: json ? JSON.stringify(body) : body};
		if (opt.keepalive) o.keepalive = true;
		if (opt.signal) o.signal = opt.signal;
		var p = fetch(url, o);
		if (opt.raw) return p;
		return p.then(function (r) {
			return r.json().catch(function (e) {
				if (opt.strict) throw e;
				return {ok: false, error: 'HTTP ' + r.status};
			}).then(function (d) {
				// signed in again meanwhile (another tab): the same user's request goes once more with the new form token
				if (r.status !== 400 || !d || !d.csrf || opt.again || !sameUser(d.user)) return refusal(r, d);
				takeToken(d.csrf);
				if (body && typeof body.has === 'function' && body.has('_csrf')) body.set('_csrf', d.csrf);
				return post(url, body, Object.assign({}, opt, {csrf: d.csrf, again: true}));
			});
		});
	}

	/**
	 * PHP reads a limited number of fields (max_input_vars, 1000 by default) and drops the others without a word: many fields go as one,
	 * core/nupostdata.php reads them as if they had come one by one. Files stay as they are. d: FormData or URLSearchParams, changed in place.
	 */
	var PACK_FROM = 400;
	function pack(d) {
		var list = [], names = {}, files = [];
		d.forEach(function (v, k) { if (typeof v === 'string') { list.push([k, v]); names[k] = 1; } });
		if (list.length < PACK_FROM) return;
		d.forEach(function (v, k) { if (typeof v !== 'string' && names[k]) files.push([k, v]); });
		Object.keys(names).forEach(function (k) { d.delete(k); });
		files.forEach(function (x) { d.append(x[0], x[1]); });
		d.append('nu_packed', JSON.stringify(list));
	}

	/** Refused before the page's own code ran (no session, old token): its errors are {message, field} for the form runtime – plain texts here. */
	function refusal(r, d) {
		if ((r.status === 401 || r.status === 400) && d && Array.isArray(d.errors)) {
			d.errors = d.errors.map(function (e) { return e && typeof e === 'object' && e.message ? String(e.message) : e; });
		}
		return d;
	}

	/** The user this page was made for ('' = not known: a page without it). */
	function pageUser() {
		var m = document.querySelector('meta[name="nu-csrf"]');
		return (m && m.getAttribute('data-user')) || '';
	}
	function sameUser(id) { var u = pageUser(); return u === '' || u === String(id); }
	/** A new form token, everywhere the page keeps the old one. */
	function takeToken(t) {
		var m = document.querySelector('meta[name="nu-csrf"]');
		if (m) m.setAttribute('content', t);
		if (window.nuNext && window.nuNext.csrf) window.nuNext.csrf = t;
		document.querySelectorAll('[data-csrf]').forEach(function (e) { e.setAttribute('data-csrf', t); });
		document.querySelectorAll('input[name="_csrf"]').forEach(function (e) { e.value = t; });
	}
	/**
	 * Can a form of this page be sent now? Promise of {state}: 'ok' (the form token is fresh now; {reauth}: the password has to be
	 * confirmed again where a page asks for it; {max}: bytes a form may have, {big}: the message about a larger one), 'ended' (the session; {login: address}), 'other'
	 * ({name}: somebody else signed in), 'busy' ({text}: the server does not answer as usual, e.g. an update in progress), 'offline' (no
	 * connection), 'unknown' (an answer that says nothing).
	 */
	function alive() {
		return fetch('index.php?p=alive', {credentials: 'same-origin', cache: 'no-store', headers: {'Accept': 'application/json'}}).then(function (r) {
			return r.json().then(function (d) {
				if (r.status === 401) return {state: 'ended', login: d.login || 'index.php?p=login'};
				if (r.status >= 500) return {state: 'busy', text: (d.errors && d.errors[0] && d.errors[0].message) || 'HTTP ' + r.status};
				if (!d.ok || !d.csrf) return {state: 'unknown'};
				if (!sameUser(d.user)) return {state: 'other', name: d.name || ''};
				takeToken(d.csrf);
				return {state: 'ok', reauth: !!d.reauth, max: +d.max || 0, big: d.big || ''};
			}, function () { return r.status >= 500 ? {state: 'busy', text: 'HTTP ' + r.status} : {state: 'unknown'}; });
		}, function () { return {state: 'offline'}; });
	}

	/** GET with the session cookie, answer read as JSON (a page that is not JSON throws, like r.json()). */
	function get(url, opt) {
		opt = opt || {};
		return fetch(url, {credentials: 'same-origin', headers: {'Accept': 'application/json'}, signal: opt.signal}).then(function (r) { return r.json(); });
	}

	/** The body of a request from an object: arrays as name[] (PHP reads them as lists), other values as text. multipart true = FormData
	 *  (for files: a Blob / File value is appended as it is), else URLSearchParams. */
	function form(data, multipart) {
		var b = multipart ? new FormData() : new URLSearchParams();
		Object.keys(data || {}).forEach(function (k) {
			var v = data[k];
			if (Array.isArray(v)) v.forEach(function (x) { b.append(k + '[]', x); });
			else if (v !== undefined) b.append(k, v === null ? '' : v);
		});
		return b;
	}

	/**
	 * Puts a text on the clipboard. Promise: resolved when copied, rejected (Error 'copy') when the browser refused. Without
	 * a secure context (http) a hidden text area and execCommand; $host: where it goes (inside an open dialogue: the dialogue,
	 * whose focus trap would keep the selection out otherwise).
	 */
	function copy(text, host) {
		if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(String(text));
		return new Promise(function (ok, fail) {
			var ta = el('textarea', {readonly: '', 'class': 'nuCopyBuffer'});
			ta.value = String(text);
			(host || document.body).appendChild(ta); ta.select();
			var done = false;
			try { done = document.execCommand('copy'); } catch (e) { done = false; }
			ta.remove();
			if (done) ok(); else fail(new Error('copy'));
		});
	}

	/** Saves a Blob (or a text with its MIME type) as a file in the browser's downloads. */
	function save(data, name, type) {
		var blob = data instanceof Blob ? data : new Blob([String(data)], {type: type || 'text/plain'});
		var url = URL.createObjectURL(blob), a = el('a', {href: url, download: name || 'download', 'class': 'd-none'});
		document.body.appendChild(a); a.click(); a.remove();
		setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
	}

	/** The file name of a download response: X-Nu-File-Name, else Content-Disposition (filename* first); null = not a download. */
	function fileName(r, fallback) {
		var x = r.headers.get('X-Nu-File-Name');
		if (x) return x;
		var cd = r.headers.get('Content-Disposition') || '';
		if (!/attachment/i.test(cd)) return fallback || null;
		var m = /filename\*=UTF-8''([^;]+)/i.exec(cd), m2 = /filename="?([^";]+)"?/i.exec(cd);
		return m ? decodeURIComponent(m[1]) : (m2 ? m2[1] : (fallback || 'download'));
	}

	/** A message bottom right; ok false = error (stays longer, role alert). opt: {box: id of the stack, action: [label, fn], ms}. */
	function toast(msg, ok, opt) {
		opt = opt || {};
		ok = ok !== false;
		var id = opt.box || 'nuToastStack', box = document.getElementById(id);
		if (!box) {
			box = el('div', {id: id, 'class': 'position-fixed bottom-0 end-0 p-3 nuToastStack'});
			document.body.appendChild(box);
		}
		var a = el('div', {'class': 'alert d-flex align-items-center gap-3 py-2 px-3 small shadow-sm mb-2 ' + (ok ? 'alert-success' : 'alert-danger'), role: ok ? 'status' : 'alert'},
			[el('span', null, msg)]);
		if (opt.action) a.appendChild(el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-success py-0 ms-auto', text: opt.action[0],
			onclick: function () { a.remove(); opt.action[1](); }}));
		box.appendChild(a);
		setTimeout(function () { a.remove(); }, opt.ms || (opt.action ? 8000 : (ok ? 2500 : 7000)));
		return a;
	}

	window.NuUtil = {fold: fold, el: el, esc: esc, text: text, csrf: csrf, alive: alive, get: get, post: post, pack: pack, form: form, copy: copy, save: save, fileName: fileName, toast: toast, splitter: splitter};

	function store(kind) {
		var s = function () { try { return window[kind]; } catch (e) { return null; } };
		return {
			get: function (k, def) { try { var v = s().getItem(k); return v === null && def !== undefined ? def : v; } catch (e) { return def === undefined ? null : def; } },
			set: function (k, v) { try { s().setItem(k, String(v)); return true; } catch (e) { return false; } },
			remove: function (k) { try { s().removeItem(k); return true; } catch (e) { return false; } }
		};
	}

	/**
	 * Drag handle on the edge of a panel docked at the left or right side of the window: drag it, ← / → (20 px, towards the page = wider),
	 * Home or a double-click = standard width. The width is kept per browser under opt.store.
	 *   opt  cls / id     class and id of the handle          label    tooltip and accessible name
	 *        min, max     smallest width, largest share of the window (0.9 = 90 %)      def   standard width
	 *        store        localStorage key                    busy     class of <html> while dragging
	 *        apply(w)     sets the width                       left()   true while the panel is docked at the left side (default: right)
	 *        parent       where the handle goes (default: the panel)                    wait()  true = do not set a width now (phones)
	 * Returns {el, set(w, save)}.
	 */
	function splitter(host, opt) {
		var root = document.documentElement;
		var left = function () { return !!(opt.left && opt.left()); };
		var sp = el('div', {'class': opt.cls, id: opt.id, role: 'separator', 'aria-orientation': 'vertical', tabindex: '0', 'aria-valuemin': String(opt.min),
			'aria-label': opt.label || null, title: opt.label || null});
		(opt.parent || host).appendChild(sp);
		var limit = function () { return Math.max(opt.min, window.innerWidth * opt.max); };
		function show(w) { sp.setAttribute('aria-valuenow', String(w)); sp.setAttribute('aria-valuemax', String(Math.round(limit()))); }
		function set(w, save) {
			w = Math.round(Math.max(opt.min, Math.min(w, limit())));
			show(w);
			if (save) { if (w === opt.def) window.nuStore.remove(opt.store); else window.nuStore.set(opt.store, w); }
			opt.apply(w);
			return w;
		}
		var saved = parseInt(window.nuStore.get(opt.store, '0'), 10) || 0;
		if (opt.wait && opt.wait()) show(opt.def); else set(saved || opt.def, false);
		sp.addEventListener('pointerdown', function (e) {
			if (e.button !== 0) return;
			e.preventDefault();
			try { sp.setPointerCapture(e.pointerId); } catch (x) { /* the pointer is gone already */ }
			root.classList.add(opt.busy);
			var r = host.getBoundingClientRect(), l = left(), raf = 0, last = 0;
			var off = l ? e.clientX - r.right : root.clientWidth - e.clientX - r.width;            // where on the edge it was grabbed
			var widthAt = function (x) { return l ? x - off - r.left : root.clientWidth - x - off; };   // clientWidth: without the scroll bar
			var move = function (ev) { last = widthAt(ev.clientX); if (!raf) raf = requestAnimationFrame(function () { raf = 0; set(last, false); }); };
			var up = function (ev) {
				['pointermove', 'pointerup', 'pointercancel'].forEach(function (n) { sp.removeEventListener(n, n === 'pointermove' ? move : up); });
				if (raf) { cancelAnimationFrame(raf); raf = 0; }
				root.classList.remove(opt.busy);
				set(widthAt(ev.clientX), true);
			};
			sp.addEventListener('pointermove', move); sp.addEventListener('pointerup', up); sp.addEventListener('pointercancel', up);
		});
		sp.addEventListener('dblclick', function () { set(opt.def, true); });
		sp.addEventListener('keydown', function (e) {
			var w = host.getBoundingClientRect().width, grow = left() ? 'ArrowRight' : 'ArrowLeft';
			if (e.key === 'Home') w = opt.def; else if (e.key === grow) w += 20; else if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') w -= 20; else return;
			e.preventDefault();
			set(w, true);
		});
		return {el: sp, set: set};
	}
	window.nuStore = store('localStorage');
	window.nuStore.session = store('sessionStorage');
})();
