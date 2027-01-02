/* global nuBs */
/*
 * More nuBuilder 4.9 JavaScript functions (nucommon.js, nuform.js, nuajax.js) for existing form code.
 * Loaded after nuruntime.js; works on nuBuilder Next's markup (subform rows .nuSubformRow with data-nu-prefix,
 * tabs .nuTab[data-nu-tab][data-nu-tab-id], browse cells div.nuCell[data-nu-column] inside the table cells).
 * Differences and functions that are not ported: help, Code reference → Differences and functions not ported (docs/pages/12-02-porting.htm).
 */
(function () {
	'use strict';

	var N = window.nuNext || {};
	var $ = window.jQuery;
	var M = N.messages || {};
	function g(id) { return id ? document.getElementById(id) : null; }
	function api(name, fn) { window[name] = fn; }
	function esc(s) { return NuUtil.esc(s); }
	function post(url, data) {                       // a real form POST (logout etc.) with the CSRF token
		var f = document.createElement('form');
		f.method = 'post'; f.action = url;
		Object.keys(data).forEach(function (k) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = data[k]; f.appendChild(i); });
		document.body.appendChild(f); f.submit();
	}

	// =================================================================== strings, arrays, small helpers
	api('nuEscapeHTML', function (string, extra) {
		if (typeof string !== 'string') return '';
		var r = $.extend({'<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;', "'": '&#039;', '`': '&#x60;', '\\': '&#92;'}, extra || {});
		var re = new RegExp('[' + Object.keys(r).map(function (c) { return '\\' + c; }).join('') + ']', 'g');
		return string.replace(re, function (c) { return r[c]; });
	});
	// small layout helpers of nuBuilder Forte's nuform.js that form code calls: text width, element with id, absolute bounds
	api('nuGetWordWidth', function (text, refElem) {
		var $t = $('<div>', {text: text, css: {position: 'absolute', visibility: 'hidden', whiteSpace: 'nowrap', width: 'auto'}}).appendTo('body');
		// no reference: the font of the form's labels – Forte measures in its body font, which is the labels' font there (Next's body is larger)
		var ref = refElem && refElem.length && refElem[0] instanceof Element ? refElem[0] : document.querySelector('label.nuLabel');
		if (ref) {
			var c = window.getComputedStyle(ref);
			$t.css({fontSize: c.fontSize, fontFamily: c.fontFamily, fontWeight: c.fontWeight, fontStyle: c.fontStyle, letterSpacing: c.letterSpacing, textTransform: c.textTransform});
		}
		var w = $t.outerWidth();
		$t.remove();
		return w + 5;
	});
	api('nuCreateElementWithId', function (tagName, id, parentElement) {
		var e = document.createElement(tagName);
		e.setAttribute('id', id);
		if (parentElement !== undefined && document.getElementById(parentElement)) document.getElementById(parentElement).appendChild(e);
		return e;
	});
	api('nuSetObjectBounds', function (obj, top, left, width, height, absolute) {
		obj = obj && obj.jquery ? obj[0] : obj;
		if (!obj) return $();
		if (top !== null && top !== undefined) obj.style.top = top + 'px';
		if (left !== null && left !== undefined) obj.style.left = left + 'px';
		if (height !== null && height !== undefined) obj.style.height = height + 'px';
		if (width !== null && width !== undefined) obj.style.width = width + 'px';
		if (absolute || absolute === null || absolute === undefined) obj.style.position = 'absolute';
		return $(obj);
	});
	api('nuTotalWidth', function (id) {
		var e = document.getElementById(id); if (!e) return 0;
		var s = getComputedStyle(e); return e.getBoundingClientRect().width + parseFloat(s.marginLeft) + parseFloat(s.marginRight);
	});
	api('nuTotalHeight', function (id) {
		var e = document.getElementById(id); if (!e) return 0;
		var s = getComputedStyle(e); return e.getBoundingClientRect().height + parseFloat(s.marginTop) + parseFloat(s.marginBottom);
	});
	api('nuRoundNearest', function (n, v) { return Math.round(n / v) * v; });
	// $(…).clone() of a field of the fixed layout: in Forte a field carries its own size; here its wrapper does (the field is
	// width: 100 %). A clone placed elsewhere by form code (template fields cloned next to #nuRECORD) keeps the size it had – px – and
	// the look of the fixed layout (class nuAbsClone, nuform.css)
	if ($.fn.clone && !$.fn.clone.nuNext) {
		var origClone = $.fn.clone;
		$.fn.clone = function () {
			var src = this, out = origClone.apply(this, arguments);
			out.each(function (i) {
				var o = src[i];
				var wrap = o && o.nodeType === 1 && o.closest ? o.closest('.nuAbs') : null;
				if (!wrap) return;
				// the size it shows, or – on a hidden tab – its wrapper's
				if (/%$/.test(o.style.width)) { var w = o.offsetWidth || parseFloat(wrap.style.width); if (w) this.style.width = w + 'px'; }
				if (/%$/.test(o.style.height)) { var h = o.offsetHeight || parseFloat(wrap.style.height); if (h) this.style.height = h + 'px'; }
				this.classList.add('nuAbsClone');
			});
			return out;
		};
		$.fn.clone.nuNext = true;
	}
	// $(tab).next() / .prev() of a tab: in Forte the tabs are siblings ($('.nuTabSelected').next()[0] = the next tab); here each tab sits in
	// its own <li> of the Bootstrap tab bar, so the plain sibling would be nothing – answer the tab of the next / previous <li> instead
	['next', 'prev'].forEach(function (fn) {
		if (!$.fn[fn] || $.fn[fn].nuNext) return;
		var orig = $.fn[fn], side = fn === 'next' ? 'nextElementSibling' : 'previousElementSibling';
		$.fn[fn] = function (sel) {
			var els = this.get();
			var tabs = els.length && els.every(function (e) { return e && e.classList && e.classList.contains('nuTab') && e.parentNode && e.parentNode.tagName === 'LI'; });
			if (!tabs) return orig.apply(this, arguments);
			var out = [];
			els.forEach(function (e) {
				var li = e.parentNode[side], t = li && li.querySelector('.nuTab');
				if (t && out.indexOf(t) < 0) out.push(t);
			});
			return this.pushStack(sel ? $(out).filter(sel).get() : out);
		};
		$.fn[fn].nuNext = true;
	});
	api('nuAddSlashes', function (s) { return String(s).replace(/[\\"']/g, '\\$&').replace(/\u0000/g, '\\0'); });
	api('nuAddThousandSpaces', function (s, d) { return String(s).replace(/\B(?=(\d{3})+(?!\d))/g, d); });
	api('nuPad', function (id, length, pad) { return String(id).padStart(length, pad === undefined || pad === null ? '0' : String(pad)); });
	api('nuSpaces', function (n) { return '&nbsp;'.repeat(n); });
	api('nuRemovePX', function (s) { return Number(String(s).split('px')[0]); });
	api('nuArrayColumn', function (a, n) { return a.map(function (x) { return x[n]; }); });
	api('nuArrayIsUnique', function (a) { return a.length === new Set(a).size; });
	api('nuShuffleArray', function (a) {
		for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), t = a[i]; a[i] = a[j]; a[j] = t; }
	});
	api('nuCharacterArray', function (symbols, numbers, lower, upper) {
		var s = [];
		if (symbols !== false) s.push.apply(s, '!@#%&*()-_+={}[]|:;<>.?'.split(''));
		if (numbers !== false) s.push.apply(s, '0123456789'.split(''));
		if (lower !== false) s.push.apply(s, 'abcdefghijklmnopqrstuvwxyz'.split(''));
		if (upper !== false) s.push.apply(s, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split(''));
		return s;
	});
	// nuBuilder shuffles the characters and takes the first ones (no repeats); here: secure random, repeats allowed when longer than the set
	api('nuRandomPassword', function (chars, size) {
		chars = chars && chars.length ? chars : nuCharacterArray();
		var out = '', buf = new Uint32Array(size || 0);
		(window.crypto || window.msCrypto).getRandomValues(buf);
		for (var i = 0; i < buf.length; i++) out += chars[buf[i] % chars.length];
		return out;
	});
	api('nuMonthArray', function (options, locale) {
		var a = [];
		for (var i = 0; i < 12; i++) a.push(new Date(Date.UTC(2000, i, 1)).toLocaleString(locale || 'en-US', options || {month: 'long'}));
		return a;
	});
	api('nuDateIsValid', function (d) { return Object.prototype.toString.call(d) === '[object Date]' && !isNaN(d); });
	api('nuObjectIdIsValid', function (id) { return typeof id === 'string' && /^[^\d\s][^\s]*$/u.test(id); });
	api('nuDefine', function (v, d) { return v === undefined ? (d === undefined ? '' : d) : v; });
	api('nuDelay', function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); });
	api('nuWhen', function (ts) { if (!ts) return; var s = Math.ceil(Date.now() / 1000 - ts); return s + ' ' + (s === 1 ? 'second' : 'seconds') + ' ago'; });
	api('nuCountDefinedArguments', function () { return Array.prototype.filter.call(arguments, function (a) { return a !== undefined; }).length; });
	api('nuEncode', function (s) { return window.btoa(unescape(encodeURIComponent(s))); });
	api('nuDecode', function (s) { return decodeURIComponent(escape(window.atob(s))); });
	api('nuComposeURL', function (url, text, target, protocol, title) {
		if (!url || typeof url !== 'string' || url.trim() === '') return text;
		url = url.trim(); protocol = (protocol || '').trim(); title = (title || '').trim();
		if (protocol === 'mailto:' || protocol === 'tel:') return '<a href="' + esc(protocol + url) + '" title="' + esc(title) + '">' + text + '</a>';
		return '<a href="' + esc(protocol + url) + '" target="' + esc(target || '_blank') + '" rel="noopener" title="' + esc(title) + '">' + text + '</a>';
	});
	api('nuGetURLParameterValue', function (name) { return new URLSearchParams(window.location.search).get(name); });
	// nuBuilder's permalink in the address bar: here nuBuilder Next's own form address ?p=form&f=…&r=… (F5 opens the same record;
	// index.php also accepts nuBuilder's ?f=…&r=…&h=…)
	api('nuSetURLPermaLink', function () {
		if (window.top !== window.self) return;
		var c = nuCurrentProperties(), u = new URL(window.location.href);
		u.search = ''; u.searchParams.set('p', 'form'); u.searchParams.set('f', c.form_id);
		if (c.record_id !== undefined && c.record_id !== null && c.record_id !== '') u.searchParams.set('r', c.record_id);
		window.history.replaceState(window.history.state, '', u.toString());
	});
	api('nuIsMacintosh', function () {
		if (navigator.userAgentData && navigator.userAgentData.platform) return /mac/i.test(navigator.userAgentData.platform);
		return /macintosh|mac os x/i.test(navigator.userAgent);
	});
	api('nuIsCtrlOrCmdPressed', function (e) { return e ? (nuIsMacintosh() ? e.metaKey : e.ctrlKey) : false; });
	// code buttons of nuBuilder Forte's Objects / Forms forms (e.g. After Browse of a lookup = nuPopPHP(event, 'AB')): the event's PHP
	// (zzzzsys_php <record id>_<event>) or SQL (zzzzsys_select) in a popup, Ctrl / Cmd + click in this window – as Forte's nuPopEvent
	api('nuPopEvent', function (e, formId, nuEvent) {
		var filter = formId === 'nuphp' ? 'justphp' : formId === 'nuselect' ? 'justsql' : '';
		if (!filter) { console.warn('nuPopEvent: unknown formId "' + formId + '"'); return; }
		var id = nuRecordId() + '_' + nuEvent;
		if (!nuIsCtrlOrCmdPressed(e)) nuPopup(formId, id, filter); else nuForm(formId, id, filter, '', '');
	});
	api('nuPopPHP', function (e, nuEvent) { nuPopEvent(e, 'nuphp', nuEvent); });
	api('nuPopSQL', function (e, nuEvent) { nuPopEvent(e, 'nuselect', nuEvent); });
	api('nuCtrlCmdShiftName', function (k) { return k === '' ? '' : (nuIsMacintosh() ? 'Cmd' : 'Ctrl') + '+Shift+' + k; });
	if (!String.prototype.nuHasHTMLTag) {
		String.prototype.nuHasHTMLTag = function (tag) {
			var e = function (n) { return n.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); };
			var m = this.match(new RegExp('(' + (Array.isArray(tag) ? tag.map(e).join('|') : e(tag)) + ')\\b[^>]*>', 'i'));
			return m ? m[1] : false;
		};
	}

	// =================================================================== storage and window properties
	api('nuGetStorageItem', function (key, type) {
		try {
			var st = type === 'local' ? window.localStorage : window.sessionStorage;
			var s = st.getItem(key);
			if (!s) return null;
			var item = JSON.parse(s);
			if (item.expiry !== null && item.expiry !== undefined && Date.now() > item.expiry) { st.removeItem(key); return null; }
			return item.value;
		} catch (e) { return null; }
	});
	api('nuSetStorageItem', function (key, value, type, ttl) {
		try {
			(type === 'local' ? window.localStorage : window.sessionStorage).setItem(key, JSON.stringify({value: value, expiry: ttl === undefined ? null : Date.now() + ttl * 1000}));
		} catch (e) { /* storage blocked */ }
	});
	api('nuGetWindowProperty', function (key, prop) {
		if (!window[key]) return undefined;
		return prop === undefined ? window[key] : window[key][prop];
	});
	api('nuSetWindowProperty', function (key, prop, value) {
		if (!window[key]) window[key] = {};
		if (value !== undefined) window[key][prop] = value;
	});
	api('nuDestroyWindowProperty', function (key, prop) {
		var o = window[key];
		if (!o) return;
		var kill = function (p) { if (o[p] && typeof o[p].destroy === 'function') o[p].destroy(); delete o[p]; };
		if (prop !== undefined) { if (Object.prototype.hasOwnProperty.call(o, prop)) kill(prop); }
		else Object.keys(o).forEach(kill);
	});
	api('nuCallWindowFunction', function (fnName) {
		var args = Array.prototype.slice.call(arguments, 1);
		var obj = args.length && typeof args[0] === 'object' && args[0] !== null && !(args[0] instanceof Element) ? args.shift() : window;
		var fn = obj && obj[fnName];
		return typeof fn === 'function' ? fn.apply(obj, args) : undefined;
	});

	// =================================================================== DOM and objects
	api('nujQueryObj', function (id) {
		if (typeof id === 'string') return $('#' + id);
		if (id instanceof HTMLElement) return $(id);
		if (id instanceof $) return id;
		return $([]);
	});
	api('nuElement', function (id) {
		if (typeof id === 'string') return /^[#.[]/.test(id) ? Array.from(document.querySelectorAll(id)) : (g(id) ? [g(id)] : []);
		if (id instanceof HTMLElement) return [id];
		if (id instanceof NodeList || Array.isArray(id)) return Array.from(id);
		return [];
	});
	api('nuSetAttributes', function (el, attrs) { Object.keys(attrs || {}).forEach(function (k) { el.setAttribute(k, attrs[k]); }); });
	api('nuAddRemoveClasses', function ($id, style) {
		$id = $id instanceof $ ? $id : $('#' + $id);
		String(style || '').split(/\s+/).filter(Boolean).forEach(function (c) { if (c.charAt(0) === '-') $id.removeClass(c.substring(1)); else $id.addClass(c); });
	});
	api('nuObjectClassList', function (id) { var c = $('#' + id).attr('class'); return c ? c.trim().split(/\s+/).join(' ') : ''; });
	api('nuAddCSSStyle', function (css, id) {
		id = id || 'nucssstyle';
		$('#' + id).remove();
		css = String(css || '').replace(/<([^>]+)>/ig, '').trim();
		if (css === '') return;
		var s = document.createElement('style');
		s.id = id; s.appendChild(document.createTextNode(css));
		document.head.appendChild(s);
	});
	api('nuCreateAppendHTML', function (html) {
		var df = document.createDocumentFragment(), t = document.createElement('div');
		t.innerHTML = html;
		while (t.firstChild) df.appendChild(t.firstChild);
		return df;
	});
	api('nuAttachHTML', function (id, html, appendToEnd) {
		var t = id instanceof $ ? id : $('#' + id);
		if (!t.length) { console.warn('Target element not found.'); return; }
		if (appendToEnd) t.append('&nbsp;' + html); else t.prepend(html + '&nbsp;');
	});
	api('nuButtonIcon',
		function (id) { $(typeof id === 'string'
			&& id.charAt(0) !== '#' ? '#' + id : id).css({'text-align': 'left', 'padding-left': '35px', 'background-size': '30px', 'background-repeat': 'no-repeat'}); });
	// as nuBuilder: the icon goes INSIDE the button / word, before (or with "a|b" also after) the label – (before: next to it);
	// the same markup the server draws for sob_input_icon (NuRender::withIcon)
	api('nuAddInputIcon', function (id, icon) {
		if (!icon || nuUserA11Y()) return;
		var t = $('#' + id);
		if (!t.length) return;
		var hasText = t.text().trim() !== '';
		var add = function (s, after) {
			s = s.trim();
			if (s === '') return;
			var el = /^(fa|bi)[\w\s-]*$/.test(s) ? $('<i aria-hidden="true">').addClass('nuObjIcon fa-width-auto ' + (/^bi-/.test(s) ? 'bi ' + s : s)) : $('<span class="nuObjIcon">').html(s);
			if (after) t.append(hasText ? '&nbsp;' : '', el); else t.prepend(el, hasText ? '&nbsp;' : '');
			t[0].setAttribute('nu-data-icon', s);
		};
		var p = String(icon).split('|');
		add(p[0], false);
		if (p.length > 1) add(p[1], true);
	});
	api('nuCursor', function (c) {
		document.documentElement.style.cursor = c;
		try { if (window.parent !== window) window.parent.document.documentElement.style.cursor = c; } catch (e) { /* cross-origin */ }
	});
	api('nuToggleStyleAttribute', function (id, attrs) {
		var el = g(id);
		if (!el) { console.error('Element with id "' + id + '" not found.'); return; }
		var modified = attrs.some(function (a) { return el.hasAttribute(a.dataAttr); });
		attrs.forEach(function (a) {
			if (modified) {
				var v = el.getAttribute(a.dataAttr);
				if (v !== null) { el.style[a.styleProp] = v; el.removeAttribute(a.dataAttr); }
			} else {
				el.setAttribute(a.dataAttr, el.style[a.styleProp] || '');
				if (a.value !== null && a.value !== undefined) el.style[a.styleProp] = typeof a.value === 'number' ? a.value + 'px' : a.value;
			}
		});
	});
	api('nuToggleSize', function (id, h, w) {
		nuToggleStyleAttribute(id,
			[{styleProp: 'height', dataAttr: 'data-nu-org-height', value: h === undefined ? null : h}, {styleProp: 'width', dataAttr: 'data-nu-org-width', value: w === undefined ? null : w}]);
	});
	api('nuTogglePosition', function (id, top, left) {
		nuToggleStyleAttribute(id,
			[{styleProp: 'top', dataAttr: 'data-nu-org-top', value: top === undefined ? null : top}, {styleProp: 'left', dataAttr: 'data-nu-org-left', value: left === undefined ? null : left}]);
	});
	api('nuGetSelectedText', function (input) {
		var el = typeof input === 'string' ? g(input) : input;
		return el && typeof el.selectionStart === 'number' ? el.value.substring(el.selectionStart, el.selectionEnd) : '';
	});
	api('nuInsertAtCaret', function (id, s) {
		if (window.nuInsertTextAtCaret) return nuInsertTextAtCaret(id, s);
		var el = g(id); if (!el) return;
		var p = el.selectionStart || 0;
		el.value = el.value.substring(0, p) + s + el.value.substring(p);
		el.focus(); el.selectionStart = el.selectionEnd = p + s.length;
	});
	api('nuTriggerEvent', function (el, ev) {
		ev = ev || 'change';
		if (el instanceof $) el.trigger(ev); else if (typeof el === 'string') $('#' + el).trigger(ev); else el.dispatchEvent(new Event(ev, {bubbles: true}));
	});
	api('nuAddEventListenerOnce', function (target, type, fn, options, cls) {
		if (!target.classList.contains(cls)) { target.addEventListener(type, fn, options); target.classList.add(cls); }
	});
	// nuBuilder Forte: a column's align code (l / r / c) as CSS text-align
	api('nuAlign', function (a) { return ({l: 'left', r: 'right', c: 'center'})[a] || ''; });
	api('nuAlignmentStyle', function (a) { return ({l: 'left', c: 'center', r: 'right'})[a]; });
	api('nuCopyToClipboard', function (s) {
		// as nuBuilder Forte: a field (jQuery object or element) gives its value; a string is the text itself
		if (s && typeof s === 'object') s = s.jquery ? s.val() : ('value' in s ? s.value : s.textContent);
		if (s === undefined || s === null) s = '';
		if (navigator.clipboard && navigator.clipboard.writeText) return navigator.clipboard.writeText(String(s)).then(function () { return true; }, function () { return false; });
		var t = document.createElement('textarea'); t.value = String(s); document.body.appendChild(t); t.select();
		var ok = false; try { ok = document.execCommand('copy'); } catch (e) { /* ignore */ }
		t.remove();
		return Promise.resolve(ok);
	});
	api('nuInputMaxLength', function (id, max, labelId) {
		var $i = $('#' + id);
		if (max === undefined) return parseInt($i.attr('maxlength'), 10) || null;
		$i.attr('maxlength', max);
		if (labelId) {
			var upd = function () { $('#' + labelId).text((max - ($i.val() || '').length) + '/' + max); };
			upd();
			$i.off('input.nuMaxLen').on('input.nuMaxLen', upd);
		}
	});
	api('nuGetObjectId', function (id) {           // object id (zzzzsys_object_id) ↔ field id
		var objs = N.objects || {};
		for (var k in objs) if (Object.prototype.hasOwnProperty.call(objs, k) && objs[k].object_id === id) return k;
		return objs[id] ? objs[id].object_id : null;
	});
	api('nuEnableDisableAllObjects', function (enable, excludeTypes, excludeIds) {
		excludeTypes = excludeTypes || []; excludeIds = excludeIds || [];
		Object.keys(N.objects || {}).forEach(function (id) {
			var t = N.objects[id].type;
			if (excludeTypes.indexOf(t) < 0 && excludeIds.indexOf(id) < 0 && t !== 'contentbox' && t !== 'html') nuEnable(id, enable);
		});
	});
	// nuBuilder access 0–4: 1 readonly, 2 hidden, 3 hidden for users (globeadmin sees it), 4 hidden for users + readonly
	api('nuSetAccess', function (id, r) {
		r = Number(r);
		if (r === 2 || ((r === 3 || r === 4) && !nuGlobalAccess())) nuHide(id);
		if (r === 1 || r === 4) nuDisable(id);
		$('#' + id).attr('data-nu-access', r);
	});
	api('nuPreventButtonDblClick', function () {
		$('.nuActionButton, .nuButton, .nuRunButton').not('.nuAllowDblClick').off('click.nuDbl').on('click.nuDbl', function () {
			var b = $(this);
			if (b.hasClass('nuReadonly')) return;
			b.addClass('nuPreventDblClick').prop('disabled', true);
			setTimeout(function () { b.prop('disabled', false).removeClass('nuPreventDblClick'); }, 1300);
		});
	});
	api('nuIsDoubleClick', function (event, el) {
		var now = event.timeStamp, last = parseInt(el.getAttribute('nu-last-clicked-time'), 10) || 0;
		if (last && now - last < 1000) return true;
		el.setAttribute('nu-last-clicked-time', String(now));
		return false;
	});
	api('nuSetAdvancedToolTip', function (selector, a2, a3) {
		var o = typeof a2 === 'string' ? $.extend({}, a3 || {}, {content: a2}) : (a2 || {});
		var els = nuElement(selector);
		if (!els.length && typeof selector === 'string') els = Array.from(document.querySelectorAll('#' + selector));
		var css = typeof selector === 'string' && !/^[#.[]/.test(selector) ? '#' + selector : selector;
		if (o.content) els.forEach(function (el) { el.setAttribute('nu-tooltip-icon', o.content); });
		if (window.nuAttachToolTip) nuAttachToolTip($.extend({createIcon: false}, o, {selector: css}));
	});

	// =================================================================== environment
	api('nuDatabaseType', function () { return N.db_type; });
	api('nuMSSQL', function () { return N.db_type === 'sqlsrv'; });
	api('nuDatabaseName', function () { return N.db_name || ''; });          // globeadmin only
	api('nuDebugMode', function () { return !!(window.nuUXOptions || {}).nuDebugMode; });
	api('nuDebugOut', function (obj, i) { if (nuDebugMode() && obj.length === 0) { console.warn(nuTranslate('Object does not exist:'), i); return true; } return false; });
	api('nuUserA11Y', function () { return String((N.user || {}).accessibility || '') === '1'; });
	api('nuIsPopup', function () { try { return !!(window.frameElement && window.frameElement.closest('#nuPopupModal')); } catch (e) { return false; } });
	api('nuSetBrowserTabTitle', function (prefix) {
		var t = N.title || N.form.description || '';
		document.title = (prefix ? prefix + ' - ' : '') + NuUtil.text(t);
	});
	api('nuConsoleErrorsToMessage', function (cancel) {
		if (cancel) { window.onerror = function () { return true; }; return; }
		if (window.onerror) return;
		window.onerror = function (msg) {
			if (msg === 'ResizeObserver loop limit exceeded') return;
			var dev = nuTranslate('Please check the browser developer console for details.');
			nuMessage(nuTranslate('JavaScript Error'), String(msg).toLowerCase().indexOf('script error') > -1 ? dev : [msg, '', dev]);
			return false;
		};
	});
	api('nuEnableBrowserBackButton', function () {
		if (window.history.length > 1) window.history.pushState({page: 1}, '', ''); else window.history.replaceState({page: 1}, '', '');
		window.onpopstate = function (e) { if (e) nuOpenPreviousBreadcrumb(); };
	});
	api('nuFormsUnsaved', function () {
		var c = 0;
		$('iframe').each(function () { try { if (nuCallWindowFunction('nuIsSaved', this.contentWindow) === false) c++; } catch (e) { /* cross-origin */ } });
		if (!nuIsSaved()) c++;
		return c;
	});
	api('nuLogout', function () { nuStore.session.remove('nukeepalive'); post(N.base + '?p=logout', {_csrf: N.csrf}); });
	api('nuAskLogout', function () {
		if (nuFormsUnsaved() > 0 && !window.confirm(nuTranslate('There are unsaved changes. Do you really want to leave the page?'))) return;
		nuLogout();
	});
	api('nuRefreshIframe', function (frameId) {
		var f = g(frameId);
		if (!f || !f.contentWindow) return false;
		try { f.contentWindow.location.reload(); return true; } catch (e) { return false; }
	});

	// =================================================================== procedures
	// nuBuilder: the value is passed JSON + base64 encoded as a form property; PHP reads it with nuDecode('#name#')
	api('nuRunPHPWithParams', function (code, paramName, paramValue, iFrame, runBeforeSave) {
		nuSetProperty(paramName, nuEncode(JSON.stringify(paramValue)));
		nuRunPHP(code, iFrame, runBeforeSave);
	});
	// nuBuilder: opens a procedure in its editor (zzzzsys_php id)
	api('nuGetPHP', function (formId, recordId) {
		window.open(N.base + '?p=procedures&id=' + encodeURIComponent(recordId === undefined ? formId : recordId), '_blank', 'noopener');
	});

	// =================================================================== prompt (nuPrompt → nuOnPromptClose(value, ok))
	api('nuOnPromptClose', window.nuOnPromptClose || function () {});
	api('nuPrompt', function (text, caption, defaultValue, format, fctn) {
		var cb = typeof fctn === 'function' ? fctn : (typeof fctn === 'string' && typeof window[fctn] === 'function' ? window[fctn] : function (v, ok) { window.nuOnPromptClose(v, ok); });
		var m = g('nuPromptModal');
		if (!m) {
			m = document.createElement('div');
			m.id = 'nuPromptModal'; m.className = 'modal fade'; m.tabIndex = -1;
			m.innerHTML = '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">'
				+ '<div class="modal-header py-2"><h2 class="modal-title fs-6" id="nuPromptTitle"></h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>'
				+ '<div class="modal-body"><div id="nuPromptText" class="mb-2"></div><input class="form-control" id="prompt_value1" autocomplete="off"></div>'
				+ '<div class="modal-footer py-2"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="nuPromptCancel"></button><button type="button" class="btn btn-primary" id="nuPromptOk"></button></div>'
				+ '</div></div>';
			document.body.appendChild(m);
		}
		if (m.classList.contains('nuPromptHiding')) { // the last prompt is still closing – open this one once it is gone
			var args = arguments; $(m).one('hidden.bs.modal', function () { window.nuPrompt.apply(window, args); }); return;
		}
		$('#nuPromptTitle').html(caption || '');
		$('#nuPromptText').html(text || '');
		$('#nuPromptOk').text(M.ok || 'OK');
		$('#nuPromptCancel').text(M.cancel || 'Cancel');
		var input = g('prompt_value1');
		input.value = defaultValue === undefined || defaultValue === null ? '' : defaultValue;
		var done = false, modal = nuBs.modal(m);
		var finish = function (ok) { if (done) return; done = true; if (m.classList.contains('show')) { m.classList.add('nuPromptHiding'); $(m).one('hidden.bs.modal',
			function () { m.classList.remove('nuPromptHiding'); }); } modal.hide(); try { cb(ok ? input.value : null, ok); } catch (e) { console.error(e); } };
		$('#nuPromptOk').off('click').on('click', function () { finish(true); });
		$(input).off('keydown.nuPrompt').on('keydown.nuPrompt', function (e) { if (e.key === 'Enter') { e.preventDefault(); finish(true); } });
		$(m).off('hidden.bs.modal.nuPrompt').on('hidden.bs.modal.nuPrompt', function () { finish(false); });
		// focus the input when shown; when other code takes the focus away while the dialogue is open (the click that opened
		// it, the page's first-field focus after load), Bootstrap's focus trap hands it to the dialogue's first control –
		// pass it on to the input until the user clicks or presses a key in the dialogue
		var touched = false;
		var grab = function () { if (!done && document.activeElement !== input) { input.focus(); input.select(); } };
		$(m).off('shown.bs.modal.nuPrompt').on('shown.bs.modal.nuPrompt', grab);
		$(m).off('pointerdown.nuPrompt keydown.nuPrompt').on('pointerdown.nuPrompt keydown.nuPrompt', function () { touched = true; });
		$(m).off('focusin.nuPrompt').on('focusin.nuPrompt', function (e) { if (!touched && e.target !== input && m.classList.contains('show')) grab(); });
		if (m.classList.contains('show')) { modal.show(); grab(); return; }
		modal.show();
	});

	// =================================================================== selects
	function sel(id) { return typeof id === 'object' ? $(id) : $('#' + id); }
	function selChanged($s) { $s.trigger('change'); var el = $s[0]; if (el && el.tomselect) el.tomselect.sync(); }
	api('nuSelectRemoveOption', function (id, value, byText) {
		var $s = sel(id);
		$s.find('option').filter(function () { return byText ? $(this).text().indexOf(String(value)) >= 0 : this.value === String(value); }).remove();
		if ($s[0] && $s[0].tomselect) $s[0].tomselect.sync();
		return $s;
	});
	api('nuSelectSelectAll', function (id, value) {
		var $s = sel(id);
		$s.find('option').filter(function () { return this.value !== '' || $(this).text().trim() !== ''; }).prop('selected', value !== false);
		selChanged($s);
	});
	api('nuSelectSelectedInfo', function (id) {
		var o = {values: [], texts: []};
		sel(id).find('option:selected').each(function () { if (this.value !== '') { o.values.push(this.value); o.texts.push($(this).text()); } });
		return o;
	});
	api('nuSelectSelectedValueArray', function (id) { return nuSelectSelectedInfo(id).values; });
	api('nuSelectSelectedTextArray', function (id) { return nuSelectSelectedInfo(id).texts; });
	api('nuSelectSetIndex', function (id, i) { var $s = sel(id); $s.prop('selectedIndex', i); selChanged($s); });
	api('nuSelectToArray', function (id, type, selectedOnly) {
		type = type || 'value';
		var out = [];
		sel(id).find(selectedOnly === false ? 'option' : 'option:selected').each(function () {
			var t = $(this).text();
			if (t.trim() === '') return;
			if (type === 'text') out.push(t); else if (type === 'value') out.push(this.value); else if (type === 'index') out.push($(this).index() + 1);
			else throw new Error('nuSelectToArray: unknown type "' + type + '"');
		});
		return out;
	});
	api('nuSelectRemoveMultiple', function (id) { $(id ? '#' + id : 'select').filter('[multiple]').prop('multiple', false).attr('size', '5'); });
	api('nuSelectMultiWithoutCtrl', function (id, active) {
		var opts = $((id ? '#' + id : 'select') + '[multiple] option');
		opts.off('mousedown.nuNoCtrl');
		if (active === false) return;
		opts.on('mousedown.nuNoCtrl', function (e) {
			if (e.shiftKey) return;
			e.preventDefault();
			var s = this.parentElement, top = s.scrollTop;
			this.selected = !this.selected;
			s.scrollTop = top;
			$(s).trigger('change');
		});
	});
	api('nuSelectAddEnglishOption', function (id) {
		var $s = $('#' + id);
		if ($s.val() === '') $s.append($('<option>', {value: 1, text: nuTranslate('English'), disabled: true, selected: true, hidden: true}));
	});

	// =================================================================== tabs
	function tabIndexByTitle(title) {
		var t = String(title).replace(/\|/g, '').trim().toLowerCase(), found = -1;
		$('.nuTab').each(function () {
			var x = $(this).text().trim().toLowerCase();
			if (found < 0 && (x === t || x === String(nuTranslate(title)).trim().toLowerCase())) found = +this.getAttribute('data-nu-tab');
		});
		return found;
	}
	function hideTabsIfOne() { if ($('.nuTab:visible').length <= 1) $('.nuTab').closest('.nav, .nuTabHolder').toggleClass('d-none', $('.nuTab').length <= 1); }
	api('nuGetTabIndexByTitle', tabIndexByTitle);
	api('nuSelectTabById', function (id) { var t = $('.nuTab[data-nu-tab-id="' + id + '"]')[0]; if (t) nuSelectTab(t); });
	api('nuSelectTabByTitle', function (title) { var i = tabIndexByTitle(title); if (i > -1) nuSelectTab(i); });
	api('nuGetSelectedTabId', function () { return nuSelectedTabId(); });
	api('nuSelectedTab', function () { var n = nuSelectedTabNumber(); return n === null ? null : $('#nuTab' + n); });
	api('nuSelectNextTab', function (step, includeInvisible) {
		var cur = nuSelectedTabNumber();
		if (cur === null) return;
		cur = Number(cur); step = Number(step) || 1;
		for (var n = cur + step, t; (t = g('nuTab' + n)); n += step) {
			if (includeInvisible || $(t).closest('li').is(':visible')) { nuSelectTab(n); return; }
		}
	});
	api('nuRemoveTabById', function (id) { var t = $('.nuTab[data-nu-tab-id="' + id + '"]'); if (t.length) nuRemoveTabs(+t.attr('data-nu-tab')); hideTabsIfOne(); });
	api('nuRemoveTabByTitle', function (title) { var i = tabIndexByTitle(title); if (i > -1) nuRemoveTabs(i); hideTabsIfOne(); });
	// nuBuilder: hides the tab bar when only one tab is visible (setting nuHideTabTitleIfOnlyOne: everyone | user | globeadmin)
	api('nuSetHideTabIfOnlyOne', function (who) {
		who = String(who || (window.nuUXOptions || {}).nuHideTabTitleIfOnlyOne || 'everyone').toLowerCase();
		var hide = who === 'everyone' || (who === 'user' && !nuGlobalAccess()) || (who === 'globeadmin' && nuGlobalAccess());
		if (hide && $('.nuTab').filter(function () { return $(this).closest('li').is(':visible'); }).length === 1) $('.nuTab').closest('ul').addClass('d-none');
	});

	// =================================================================== subforms
	function sfRows(sf) { return $('#' + sf + ' .nuSubformBody > .nuSubformRow'); }
	function rowIndexOf(sf, rowIndex) {
		var n = sfRows(sf).length;
		if (!n) return null;
		if (rowIndex === undefined) rowIndex = nuCurrentRow();
		return rowIndex === -1 ? n - 1 : rowIndex;
	}
	api('nuSubformGetObjectId', function (sf, field, rowIndex) {
		var r = rowIndexOf(sf, rowIndex);
		return r === null ? null : sf + nuPad3(r) + field;
	});
	api('nuSubformGetValue', function (sf, field, options) {
		options = options || {};
		var id = nuSubformGetObjectId(sf, field, options.rowIndex);
		return id ? nuGetValue(id, options.method || 'value') : null;
	});
	api('nuSubformSetValue', function (sf, field, value, options) {
		options = options || {};
		var id = nuSubformGetObjectId(sf, field, options.rowIndex);
		if (!id) return;
		if (options.onlyIfBlank && nuGetValue(id, options.method || 'value') !== '') return;
		nuSetValue(id, value, options.method || 'value', options.change !== false);
	});
	api('nuSubformFocusLastRow', function (sf, field) {
		var o = nuSubformObject(sf), f = field === undefined ? o.fields[1] : field;
		var el = g(sf + nuPad3(o.rows.length - 1) + f);
		if (el) el.focus();
	});
	api('nuAddSubformRow', function (t) {                 // t: an element of the subform (nuBuilder: its last row)
		var sf = $(t).closest('[data-nu-subform]').attr('data-nu-subform') || (typeof t === 'string' ? t : '');
		return sf ? nuAddRow(sf) : null;
	});
	api('nuSubformHide', function (sf, field) {
		if (!field) { nuHide(sf); return; }
		sfRows(sf).each(function () { nuHide(this.getAttribute('data-nu-prefix') + field); });
	});
	api('nuSubformShow', function (sf, field, show) {
		if (!field) { nuShow(sf, true, false); return; }
		sfRows(sf).each(function () { nuShow(this.getAttribute('data-nu-prefix') + field, show, false); });
	});
	function isGrid(sf) { return $('#' + sf + ' .nuSubformTable').length > 0; }        // grid (table) or form layout (one card per row)
	// maintainWidth (nuBuilder Forte): the sub-form keeps its width – the hidden columns' room is not given back
	api('nuSubformHideColumns', function (sf, columns, maintainWidth) {
		var box = g(sf), w = box ? box.style.width : '';
		(columns || []).forEach(function (c) { if (isGrid(sf)) nuSubformHideColumn(sf, c); else nuSubformHide(sf, c); });
		if (box && maintainWidth) box.style.width = w || (box.offsetWidth + 'px');
	});
	api('nuSubformShowColumn', function (sf, field) {
		if (!isGrid(sf)) { nuSubformShow(sf, field); return; }
		var i = $('#title_' + sf + field).index();
		if (i >= 0) $('#' + sf + ' tr').each(function () { $(this).children().eq(i).show(); });
	});
	api('nuSubformHideHeader', function (sf) { $('#' + sf + ' thead').hide(); });
	api('nuSubformSetHeight', function (sf, height, minHeight, maxHeight) {
		var div = $('#' + sf + 'scrollDiv');
		if (div.data('nu-org-height') !== undefined && div.data('nu-org-height') !== null) {     // second call: back to the original height
			div.css('max-height', div.data('nu-org-height')).data('nu-org-height', null);
			return;
		}
		div.data('nu-org-height', div.css('max-height'));
		var h = height === undefined || height === null ? window.innerHeight - div[0].getBoundingClientRect().top - 50 : height;
		if (maxHeight !== undefined && h > maxHeight) h = maxHeight;
		if (minHeight !== undefined && h < minHeight) h = minHeight;
		div.css('max-height', h + 'px');
	});
	api('nuSubformTitleArray', function (sf) {
		var t = $('#' + sf + ' .nuSubformTitle').map(function () { return this.getAttribute('data-nu-field'); }).get();
		return t.length ? t : (((N.subforms || {})[sf] || {}).fields || []).slice();
	});
	function csvCell(v) {
		var s = v === null || v === undefined ? '' : (v instanceof Date ? v.toLocaleString() : String(v));
		s = s.replace(/"/g, '""');
		return /("|,|\n)/.test(s) ? '"' + s + '"' : s;
	}
	api('nuSubformRowToSeparatedString', function (rows, d, includeId) {
		return rows.map(function (r) { return r.slice(includeId ? 0 : 1).map(csvCell).join(d); }).join('\n') + (rows.length ? '\n' : '');
	});
	api('nuSubformHeaderToSeparatedString', function (fields, d, includeId) { return fields.slice(includeId ? 0 : 1).join(d) + '\n'; });
	api('nuSubformToClipboard', function (sf, delimiter, includeHeader, includeId) {
		var o = nuSubformObject(sf), d = delimiter || '\t';
		// with the nuDelete column (title and 0 / 1), as nuBuilder Forte
		return nuCopyToClipboard((includeHeader ? nuSubformHeaderToSeparatedString(o.fields, d, !!includeId) : '') + nuSubformRowToSeparatedString(o.rows, d, !!includeId));
	});
	api('nuSubformMoveFocus', function (active, d) {
		var $a = $(active), p = $a.attr('data-nu-prefix');
		if (!p) return false;
		var at = N.rowAt(p), f = $a.attr('data-nu-field');
		var next = $('#' + at.sf + nuPad3(at.n + d) + f);
		if (next.length === 1 && !next.prop('disabled')) next.trigger('focus');
		return true;
	});
	// sorts the rows by a column (index in nuSubformObject().fields); the blank new row stays last; a second call reverses
	api('nuSortSubform', function (sf, c, e) {
		if (e && e.target && !$(e.target).closest('.nuSubformTitle').length) return;
		var o = nuSubformObject(sf), f = typeof c === 'number' ? o.fields[c] : c;
		var body = $('#' + sf + ' .nuSubformBody'), rows = body.children('.nuSubformRow').not('.nuNewRow').get();
		var dir = body.data('nu-sort') === f + 'asc' ? -1 : 1;
		var val = function (r) {
			var el = g(r.getAttribute('data-nu-prefix') + f);
			if (!el) return '';
			var code = g(el.id + 'code'), v = code ? code.value : N.rawValue(el);
			return v === '' || isNaN(v) ? String(v).toLowerCase() : Number(v);
		};
		rows.sort(function (a, b) { var x = val(a), y = val(b); return (x > y ? 1 : x < y ? -1 : 0) * dir; });
		var last = body.children('.nuNewRow'), eds = window.tinymce ? body.find('textarea.nuEditor').get() : [];
		if (eds.length) nuSaveEditor();
		rows.forEach(function (r) { body.append(r); });
		body.append(last);
		eds.forEach(function (t) { nuInitTinyMCE(t.id); });              // a moved editor frame is empty: start it again
		body.data('nu-sort', f + (dir === 1 ? 'asc' : 'desc'));
	});
	// paste tab separated cells (e.g. from Excel) into the subform, starting at the focused cell
	api('nuGetClipboardText', function (e) {
		var cb = e.clipboardData || (e.originalEvent && e.originalEvent.clipboardData) || window.clipboardData;
		return cb && cb.getData ? cb.getData(window.clipboardData ? 'Text' : 'text/plain') : '';
	});
	api('nuGetClipboardRows', function (t) { return String(t).split('\n').map(function (r) { return r.split('\t'); }); });
	api('nuGetClipboardJson', function (rows) {
		var out = [];
		for (var i = 0; i < rows.length - 1 || (i === 0 && rows.length === 1); i++) {
			var item = {};
			rows[i].forEach(function (v, j) { if (v !== '\r') item[j] = v.replace(/\r$/, ''); });
			out.push(item);
		}
		return out;
	});
	api('nuSubformPaste', function (e, json) {
		var $t = $(e.target), p = $t.attr('data-nu-prefix');
		if (!p || !json.length) return [];
		var at = N.rowAt(p), sf = at.sf, r0 = at.n, o = nuSubformObject(sf), c0 = o.fields.indexOf($t.attr('data-nu-field'));
		var cols = Object.keys(json[0]).length, changed = [];
		for (var r = 0; r < json.length; r++) {
			while (!g(sf + nuPad3(r0 + r) + o.fields[c0]) && nuAddRow(sf, false)) { /* add rows as needed */ }
			for (var c = 0; c < cols; c++) {
				var dest = $('#' + sf + nuPad3(r0 + r) + o.fields[c0 + c]);
				if (!dest.length || dest.prop('readonly') || dest.prop('disabled')) continue;
				dest.attr('data-prevalue', dest.val()).val(json[r][c]).trigger('change');
				changed.push(dest);
			}
		}
		return changed;
	});
	api('nuSubformUndoPaste', function (t) {
		if (!window.confirm(nuTranslate('Undo the last paste? (The values before the insertion will be restored)?'))) return;
		$('[data-prevalue]').each(function () { $(this).val($(this).attr('data-prevalue')).removeAttr('data-prevalue').trigger('change'); });
		if (t && t.id) nuHide(t.id);
	});
	api('nuSubformEnableMultiPaste', function (sf, selector, undoButton, callback) {
		$(selector || '#' + sf + ' [data-nu-field]').not('.nuReadonly').on('paste', function (e) {
			var text = nuGetClipboardText(e);
			if (text.indexOf('\t') < 0 && text.indexOf('\n') < 0) return;
			e.stopPropagation(); e.preventDefault();
			if (!window.confirm(nuTranslate('Paste Data? Existing data might get overwritten'))) return;
			$('#' + sf + ' [data-prevalue]').removeAttr('data-prevalue');
			var mod = nuSubformPaste(e, nuGetClipboardJson(nuGetClipboardRows(text)));
			if (undoButton) nuShow(undoButton);
			if (callback) callback(mod);
		});
	});

	// =================================================================== browse
	function browseUrl(params) {
		var u = new URL(window.location.href);
		Object.keys(params).forEach(function (k) { if (params[k] === null) u.searchParams.delete(k); else u.searchParams.set(k, params[k]); });
		return u.toString();
	}
	api('nuSetBrowseTitle', function (t) { nuSetTitle(t); });
	api('nuSetBrowseNoDataMessage', function (s) { $('.nuBrowseNoData').html(nuTranslate(s)); });
	api('nuSetBrowseNoSearchResultsMessage', function (s) { $('.nuBrowseNoResults').html(nuTranslate(s)); });
	api('nuSetBrowseColumns', function (widths) { (widths || []).forEach(function (w, i) { nuSetBrowseColumnSize(i, w); }); });
	api('nuHideSearchField', function () { $('.nuBrowseSearch').hide(); });
	api('nuDisableSearchField', function () { $('#nuSearchField').prop('disabled', true); $('.nuBrowseSearch button[type=submit]').prop('disabled', true); });
	api('nuSortBrowse', function (column) {
		var b = N.browse || {}, dir = String(b.sort) === String(column) && b.dir === 'asc' ? 'desc' : 'asc';
		window.location.href = browseUrl({sort: column, dir: dir, pg: null});
	});
	api('nuGetPage', function (n) {
		var b = N.browse || {};
		n = parseInt(n === undefined ? 1 : n, 10) || 1;
		if (n < 1 || (b.pages && n > b.pages)) return;
		window.location.href = browseUrl({pg: n});
	});
	api('nuPrintAction', function () { var p = g('nuPrintButton'); if (p) window.open(p.getAttribute('data-print-url') || p.href, '_blank'); });
	api('nuAddAction', function () {
		if (nuFormType() !== 'browse') return;
		if (window.nuOnAddAction && window.nuOnAddAction(N.browse) === false) return;
		nuForm(N.form.redirect || N.form.id, '-1');
	});
	// nuBuilder's $.fn.nuHighlight(pattern, accentInsensitive = true): marks pattern (a string or a list) in the elements – every occurrence,
	// <mark class="nuHighlight"> (nuBuilder: <span class="nuBrowseSearch">, the class of the search form here). nuHighlightText in nuapp.js.
	$.fn.nuHighlight = function (pattern, accentInsensitive) {
		if (!window.nuHighlightText || pattern === undefined || pattern === null || pattern === '') return this;
		var o = {accents: accentInsensitive === false ? false : undefined};
		return this.each(function () { window.nuHighlightText(this, pattern, o); });
	};
	$.fn.nuUnhighlight = function () { return this.each(function () { if (window.nuHighlightClear) window.nuHighlightClear(this); }); };
	// the search words / "phrases" of the browse list (NuBrowse::terms – -exclusions are not marked) in the searched columns; runs after
	// loading as in nuBuilder – again from form code it does nothing new (existing marks are skipped)
	api('nuHighlightSearch', function () {
		var b = N.browse || {}, terms = b.hl || [], no = (b.nsc || []).map(Number), only = (b.sc || []).map(Number);
		if (!terms.length || !window.nuHighlightText) return;
		$('#nuBrowseTable div.nuCell').each(function () {
			var c = +this.getAttribute('data-nu-column');
			if (no.indexOf(c) >= 0 || (only.length && only.indexOf(c) < 0)) return;
			window.nuHighlightText(this, terms);
		});
	});

	// =================================================================== action buttons
	api('nuAddBackButton', function () {
		if ((N.breadcrumbs || []).length > 1) nuAddActionButton('Back', nuTranslate('Back'), function () { nuOpenPreviousBreadcrumb(); });
	});
	api('nuAddActionButtonSaveClose', function (caption) {
		var b = nuAddActionButton('SaveClose', nuTranslate(caption || 'Save & Close'), function () { nuSaveAction(true); });
		b.addClass('nuSaveButton');
		return b;
	});

	// =================================================================== jQuery helpers
	if (!$.fn.nuOnEnterKey) {
		$.fn.nuOnEnterKey = function (fn, preventDefault) {
			return this.each(function () { $(this).on('keydown', function (e) { if (e.key === 'Enter') { if (preventDefault) e.preventDefault(); fn.call(this, e); } }); });
		};
	}
	// =================================================================== more nuBuilder 4.9 functions (compatibility report N3)
	// nuActionCheckbox: a check box in the action bar; its state is kept in the property "<id>_filter" (or session / local storage)
	if (!$.fn.nuActionCheckbox) {
		$.fn.nuActionCheckbox = function (options) {
			var o = $.extend({id: window.nuID ? nuID() : 'nucb' + Date.now(), text: 'Checkbox', checked: false, storage: 'property', onChecked: function () {}}, options);
			var get = function (k) { return o.storage === 'session' || o.storage === 'local' ? nuGetStorageItem(k, o.storage) : nuGetProperty(k); };
			var set = function (k, v) { if (o.storage === 'session' || o.storage === 'local') nuSetStorageItem(k, v, o.storage); else nuSetProperty(k, v); };
			return this.each(function () {
				var key = o.id + '_filter';
				var box = $('<input type="checkbox" class="form-check-input">').attr('id', o.id).prop('checked', get(key) === '1' || o.checked === true);
				var label = $('<label class="form-check-label"></label>').attr('for', o.id).text(nuTranslate(o.text));
				$(this).empty().addClass('form-check nuActionCheckbox align-self-center mb-0').append(box, label);
				box.on('change', function () { set(key, this.checked ? '1' : '0'); try { o.onChecked(this.checked); } catch (x) { console.error(x); } });
			});
		};
	}
	api('nuAddActionCheckbox', function (settings) {
		settings = settings || {};
		var after = settings.insertAfterElement, opts = $.extend({}, settings);
		delete opts.insertAfterElement;
		var span = $('<span></span>');
		if (after) span.insertAfter('#' + after); else span.appendTo('#nuActionHolder');
		return span.nuActionCheckbox(opts);
	});
	// the tabs kept in the property tab_start ([{prefix, tabNumber}]) – nuBuilder Next remembers the open tab itself
	api('nuGetStartingTab', function () {
		var t = nuGetProperty('tab_start');
		if (!Array.isArray(t)) return;
		t.forEach(function (x) { if (x && !x.prefix && window.nuSelectTab) nuSelectTab(Number(x.tabNumber) || 0); });
	});
	// a click on the arrow of a field with a datalist shows the whole list (the value moves to the placeholder until the mouse leaves)
	api('nuDatalistValueRestoreValue', function (id) {
		var t = $('#' + id);
		if (t.val() === '' && t.attr('placeholder') !== t.attr('org-placeholder')) { t.val(t.attr('placeholder')); t.attr('placeholder', t.attr('org-placeholder') || ''); }
	});
	api('nuDatalistShowAllOnArrowClick', function (id) {
		$('#' + id)
			.on('mouseenter', function () { if (!this.hasAttribute('org-placeholder')) $(this).attr('org-placeholder', $(this).attr('placeholder') || ''); })
			.on('click', function (e) {
				var t = $(this), rtl = getComputedStyle(this).direction === 'rtl';
				var fromEdge = rtl ? e.clientX - this.getBoundingClientRect().left : this.getBoundingClientRect().right - e.clientX;
				if (fromEdge < 24) { if (t.val() !== '') { t.attr('placeholder', t.val()); t.val(''); } }
				else nuDatalistValueRestoreValue(id);
			})
			.on('mouseleave', function () { nuDatalistValueRestoreValue(id); });
	});
	// nuSearchablePopupUtils: the helpers form code uses (filter property, item lists)
	window.nuSearchablePopupUtils = window.nuSearchablePopupUtils || {
		PropertyManager: {
			getFilterKey: function (column, columnId) { return (columnId || column) + '_filter'; },
			getFilterValue: function (column, columnId) { return nuGetProperty(this.getFilterKey(column, columnId)); },
			setFilterValue: function (column, columnId, value) { nuSetProperty(this.getFilterKey(column, columnId), value); },
			clearFilterValue: function (column, columnId) { this.setFilterValue(column, columnId, ''); }
		},
		ArrayNormalizer: {
			to2DArray: function (a) { return Array.isArray(a) && a.every(function (x) { return !Array.isArray(x); }) ? a.map(function (x) { return [x, x]; }) : a; },
			flattenSingles: function (a) { return Array.isArray(a) && a.length && a.every(function (x) { return Array.isArray(x) && x.length === 1; }) ? a.map(function (x) { return x[0]; }) : a; },
			normalize: function (items) { return this.to2DArray(this.flattenSingles(items)); }
		}
	};

	if (!$.fn.nuFocusWithoutScrolling) {
		$.fn.nuFocusWithoutScrolling = function () { var el = this[0]; if (el) el.focus({preventScroll: true}); return this; };
	}
})();

/* Absolute layout: nuBuilder positions every field and every label on its own; nuBuilder Next puts label + field into one
 * positioned wrapper #nuw_<id>. Form code that reads or sets top / left with jQuery on a field works on the wrapper, so label and field
 * move together as in nuBuilder ($('#x').css('top', …), .css({top: …}), $('#x').nuCSSNumber('top')). A label's top / left are
 * form coordinates as in nuBuilder Forte: the label is placed there inside its wrapper (e.g. above the field) and stays there when the
 * field moves later; reading them gives the label's form position. */
(function () {
	'use strict';
	var jq = window.jQuery;
	if (!jq || !jq.cssHooks) return;
	function wrapOf(el) {
		if (!el || el.nodeType !== 1 || !el.id) return null;
		var w = el.parentElement;
		if (!w || !w.id || w.id.indexOf('nuw_') !== 0 || !w.classList.contains('nuAbs')) return null;
		var id = w.id.slice(4);
		if (el.id === id) return {w: w, label: false};
		if (el.id === 'label_' + id) return {w: w, label: true};
		return null;
	}
	// a lookup's code / button / description: nuBuilder Forte places each one on its own – reading gives its form position,
	// setting moves just that part (out of the input group) to the form position given
	function partOf(el) {
		if (!el || el.nodeType !== 1 || !el.id) return null;
		var m = /^(.+?)(code|button|description)$/.exec(el.id);
		if (!m) return null;
		var w = document.getElementById('nuw_' + m[1]);
		if (!w || !w.classList.contains('nuAbs') || !w.classList.contains('nuWrap_lookup') || !w.contains(el)) return null;
		return w;
	}
	function formPos(w, node, prop) {   // form coordinate of a node inside the wrapper
		var a = node.getBoundingClientRect(), b = w.getBoundingClientRect();
		return wpos(w, prop) + (prop === 'top' ? a.top - b.top : a.left - b.left);
	}
	function placePart(el, w, prop, v) {
		if (!el.hasAttribute('data-nu-part-free')) {
			var t = formPos(w, el, 'top'), l = formPos(w, el, 'left'), wd = el.offsetWidth;
			el.setAttribute('data-nu-part-free', '1');
			el.setAttribute('data-nu-abs-top', String(t)); el.setAttribute('data-nu-abs-left', String(l));
			if (!el.style.width && wd) el.style.width = wd + 'px';
			el.style.position = 'absolute'; el.style.zIndex = '1';
		}
		el.setAttribute('data-nu-abs-' + prop, String(v));
		placeParts(w);
	}
	function placeParts(w) {
		w.querySelectorAll('[data-nu-part-free]').forEach(function (el) {
			var op = el.offsetParent || w;
			['top', 'left'].forEach(function (p) {
				var off = op === w ? 0 : formPos(w, op, p) - wpos(w, p);
				el.style[p] = (+el.getAttribute('data-nu-abs-' + p) - wpos(w, p) - off) + 'px';
			});
		});
	}
	function px(v) { var n = parseFloat(v); return isNaN(n) ? null : n; }
	function wpos(w, prop) { var n = px(w.style[prop] || window.getComputedStyle(w)[prop]); return n === null ? 0 : n; }
	// a label with a form position of its own: its offset inside the wrapper follows the wrapper
	function placeLabel(w) {
		var l = document.getElementById('label_' + w.id.slice(4));
		if (!l || !l.hasAttribute('data-nu-abs-top') && !l.hasAttribute('data-nu-abs-left')) return;
		if (l.hasAttribute('data-nu-abs-top')) l.style.top = (+l.getAttribute('data-nu-abs-top') - wpos(w, 'top')) + 'px';
		if (l.hasAttribute('data-nu-abs-left')) { l.style.left = (+l.getAttribute('data-nu-abs-left') - wpos(w, 'left')) + 'px'; l.style.right = 'auto'; }
	}
	['top', 'left'].forEach(function (prop) {
		var prev = jq.cssHooks[prop] || {};
		jq.cssHooks[prop] = {
			get: function (el, computed, extra) {
				var x = wrapOf(el), pw = x ? null : partOf(el);
				if (pw) return (el.hasAttribute('data-nu-abs-' + prop) ? +el.getAttribute('data-nu-abs-' + prop) : formPos(pw, el, prop)) + 'px';
				if (x && !x.label) return x.w.style[prop] || window.getComputedStyle(x.w)[prop];
				if (x) return (wpos(x.w, prop) + (prop === 'top' ? el.offsetTop : el.offsetLeft)) + 'px';
				return prev.get ? prev.get(el, computed, extra) : undefined;
			},
			set: function (el, value, extra) {
				var x = wrapOf(el), pw = x ? null : partOf(el);
				if (pw && px(value) !== null) { placePart(el, pw, prop, px(value)); return undefined; }
				if (x && !x.label) { x.w.style[prop] = value; placeLabel(x.w); placeParts(x.w); return undefined; }   // undefined: jQuery does not set the element itself
				if (x && px(value) !== null) { el.setAttribute('data-nu-abs-' + prop, String(px(value))); placeLabel(x.w); return undefined; }
				return prev.set ? prev.set(el, value, extra) : value;
			}
		};
	});
})();

/*
 * Uppy: nuBuilder's nuUppyCreate / nuUppySetLanguage / nuUppyGetLanguageCodeAndLocale for file objects with target
 * "File System" (template: code snippet nu_upload_file_uppy_code_template). Uppy itself is a library pack (vendor/packs/uppy-<version>/),
 * loaded by pages/nuform.php where a form uses it. nuUppyCreate() keeps the template unchanged: an XHRUpload endpoint
 * 'core/nuapi.php' (nuBuilder's upload) goes to index.php?p=upload with the CSRF header, and the form id is added to the meta data.
 */
(function () {
	'use strict';

	var N = window.nuNext || {};
	function api(name, fn) { window[name] = fn; }

	// nuBuilder's language names → Uppy's locale files (locales/<code>.min.js of the pack)
	var LANGS = [['Vietnamese', 'vi_VN'], ['Turkish', 'tr_TR'], ['Spanish', 'es_ES'], ['Slovak', 'sk_SK'], ['Russian', 'ru_RU'], ['Romanian', 'ro_RO'],
		['Portuguese', 'pt_PT'], ['Polish', 'pl_PL'], ['Japanese', 'ja_JP'], ['Italian', 'it_IT'], ['Hindi', 'hi_IN'], ['Greek', 'el_GR'], ['German', 'de_DE'],
		['French', 'fr_FR'], ['Hungarian', 'hu_HU'], ['Dutch', 'nl_NL'], ['Danish', 'da_DK'], ['Czech', 'cs_CZ'], ['Chinese', 'zh_CN'], ['Catalan', 'ca_ES'],
		['Armenian', 'hy_AM'], ['Arabic', 'ar_SA'], ['Afrikaans', 'af_ZA']];
	// nuBuilder Next's own interface languages (users without a nuBuilder language): <html lang> → nuBuilder's name
	var UI = {de: 'German', fr: 'French', it: 'Italian', es: 'Spanish', pt: 'Portuguese', nl: 'Dutch', pl: 'Polish', ru: 'Russian', zh: 'Chinese', ar: 'Arabic'};
	var ENDPOINT = /(^|\/)core\/nuapi\.php(\?.*)?$/;

	function locales() { return (window.Uppy && window.Uppy.locales) || {}; }

	api('nuUppyGetLanguageCodeAndLocale', function (language) {
		var l = LANGS.filter(function (x) { return x[0] === language; })[0];
		return l ? {code: l[1], locale: locales()[l[1]]} : null;
	});

	api('nuUppySetLanguage', function (uppy, language, languageFallback) {
		var userLanguage = language || (typeof window.nuUserLanguage === 'function' ? window.nuUserLanguage() : '') || languageFallback
			|| UI[String(document.documentElement.lang || '').slice(0, 2).toLowerCase()] || '';
		if (!userLanguage || !uppy) return undefined;
		var res = window.nuUppyGetLanguageCodeAndLocale(userLanguage);
		if (!res) return undefined;
		if (res.locale) { uppy.setOptions({locale: res.locale}); return res; }
		if (!N.uppyBase) return res;
		// a <script> element instead of nuBuilder's $.getScript (strict Content-Security-Policy: no eval of fetched code)
		var s = document.createElement('script');
		s.src = N.uppyBase + '/locales/' + res.code + '.min.js';
		s.onload = function () { var l = locales()[res.code]; if (l) uppy.setOptions({locale: l}); };
		document.head.appendChild(s);
		return res;
	});

	// Uppy built by the form's own code (new Uppy.Core() / new Uppy.Uppy() with XHRUpload to 'core/nuapi.php', as older nuBuilder Forte
	// templates did) goes the same way as nuUppyCreate(): Uppy's use() is wrapped once on the class
	function fixOpts(plugin, opts, inst) {
		var U = window.Uppy;
		if (plugin === U.XHRUpload && opts && typeof opts.endpoint === 'string' && ENDPOINT.test(opts.endpoint)) {
			var headers = Object.assign({}, typeof opts.headers === 'object' && opts.headers ? opts.headers : {}, {'X-CSRF-Token': N.csrf || NuUtil.csrf()});
			opts = Object.assign({}, opts, {endpoint: 'index.php?p=upload', headers: headers});
			if (inst && typeof inst.setMeta === 'function') inst.setMeta({form_id: N.form ? N.form.id : ''});
		}
		// the Dashboard in nuBuilder Next's colour mode when the code sets no theme (nuBuilder: always light)
		if (plugin === U.Dashboard && opts && opts.theme === undefined) {
			opts = Object.assign({}, opts, {theme: document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light'});
		}
		return opts;
	}
	function patchUppy() {
		var U = window.Uppy;
		[U && U.Uppy, U && U.Core].forEach(function (C) {
			if (typeof C !== 'function' || !C.prototype || typeof C.prototype.use !== 'function' || C.prototype.use.nuNext) return;
			var use = C.prototype.use;
			C.prototype.use = function (plugin, opts) { return use.call(this, plugin, fixOpts(plugin, opts, this)); };
			C.prototype.use.nuNext = true;
		});
	}
	patchUppy();
	document.addEventListener('DOMContentLoaded', patchUppy);
	window.nuNextPatchUppy = patchUppy;

	api('nuUppyCreate', function (language, languageFallback) {
		if (!window.Uppy || typeof window.Uppy.Uppy !== 'function' || window.Uppy.nuStub) {
			// without the pack: a stand-in whose methods do nothing (and chain), so the rest of the form's code still runs; the
			// globeadmin sees the notice of the form page (form_uppy_missing)
			console.warn('Uppy is not installed – library pack "Uppy": Update → tab Libraries');
			var stub = new Proxy(function () {}, {
				get: function (t, k) {
					if (k === 'upload') return function () { return Promise.resolve({successful: [], failed: []}); };
					if (k === 'getFiles') return function () { return []; };
					if (k === 'getPlugin' || k === 'getFile') return function () { return null; };
					if (k === 'nuStub') return true;
					if (k === 'then' || k === 'prototype' || typeof k === 'symbol') return undefined;
					return function () { return stub; };
				}
			});
			if (!window.Uppy) window.Uppy = stub;      // the template goes on with Uppy.Dashboard / Uppy.XHRUpload
			return stub;
		}
		patchUppy();
		var uppy = new window.Uppy.Uppy();
		uppy.setMeta({form_id: N.form ? N.form.id : ''});      // the template adds procedure, session_id and record_id on 'upload'
		window.nuUppySetLanguage(uppy, language, languageFallback);
		// some files went through, others did not: the template tells its caller only the first success
		uppy.on('complete', function (r) {
			var ok = (r && r.successful) || [], bad = (r && r.failed) || [];
			if (!ok.length || !bad.length || !window.nuMessage) return;
			var esc = NuUtil.esc, why = function (f) { return (f.response && f.response.body && f.response.body.message) || (f.error && f.error.message) || f.error || ''; };
			nuMessage(esc(String((N.messages || {}).upload_mixed || '%1 / %2').replace('%1', ok.length).replace('%2', bad.length)),
				bad.map(function (f) { return esc(f.name) + (why(f) ? ' – ' + esc(String(why(f))) : ''); }));
		});
		return uppy;
	});
})();

/*
 * Context menus of form code (nuBuilder Forte: nuOpenContextMenu / nuContextMenuItemText / nuContextMenuClose with the ctxmenu library).
 * Forte form code such as   onclick: menuClick(this, event, 'Reports')   with
 *   nuOpenContextMenu(event, [{text: 'Title'}, {text: nuContextMenuItemText('Open', 'fa fa-table'), action: function () { … }}], this)
 * keeps working: window.ctxmenu (show / hide / attach / update / delete) is drawn as nuBuilder Next's own menu (.nuObjMenu look, dark mode).
 * Menu items as in ctxmenu: {text} = heading · {text, action} · {text, href, target, download} · {text, subMenu: [...]} · {isDivider: true} ·
 * {html} / {element}; optional disabled, tooltip, icon (picture url), style, attributes, events. text / disabled / subMenu may be functions.
 * A real ctxmenu library loaded by the application (Setup → Include) takes precedence.
 */
(function () {
	'use strict';

	var $ = window.jQuery;
	function api(name, fn) { window[name] = fn; }
	function val(x) { return typeof x === 'function' ? x() : x; }
	function has(o, k) { return !!o && Object.prototype.hasOwnProperty.call(o, k); }
	function isSub(it) { return has(it, 'subMenu'); }
	function isAct(it) { return has(it, 'action') || has(it, 'href') || isSub(it); }
	function isOff(it) { return (isAct(it) && !!val(it.disabled)) || (isSub(it) && !(val(it.subMenu) || []).length); }

	var root = null, hooks = {};

	function item(it) {
		var li = document.createElement('li');
		if (has(it, 'isDivider')) { li.innerHTML = '<hr class="dropdown-divider">'; return li; }
		if (has(it, 'element') || has(it, 'html')) {
			li.className = 'nuCtxHtml px-2';
			var el = val(it.element);
			if (el) li.append(el); else li.innerHTML = val(it.html) || '';
			return li;
		}
		if (!isAct(it)) {                                    // a heading
			var h = document.createElement('h6');
			h.className = 'dropdown-header nuCtxHead';
			h.innerHTML = val(it.text) || '';
			li.appendChild(h);
			return li;
		}
		var off = isOff(it), href = has(it, 'href') && !off;
		var b = document.createElement(href ? 'a' : 'button');
		b.className = 'dropdown-item d-flex align-items-center' + (off ? ' disabled' : '');
		if (href) {
			b.href = val(it.href);
			if (it.target) b.target = val(it.target);
			if (it.download !== undefined) b.download = val(it.download);
		} else b.type = 'button';
		if (off) b.setAttribute('aria-disabled', 'true');
		b.innerHTML = '<span class="nuCtxText">' + (val(it.text) || '') + '</span>';
		if (it.icon) { var img = document.createElement('img'); img.className = 'nuCtxIcon'; img.alt = ''; img.src = val(it.icon); b.prepend(img); }
		if (it.tooltip) b.title = val(it.tooltip);
		if (it.style) b.style.cssText += ';' + val(it.style);
		Object.entries(val(it.attributes) || {}).forEach(function (a) { b.setAttribute(a[0], a[1]); });
		Object.entries(val(it.events) || {}).forEach(function (e) {
			if (typeof e[1] === 'function') b.addEventListener(e[0], e[1]);
			else if (e[1] && typeof e[1].listener === 'function') b.addEventListener(e[0], e[1].listener, e[1].options);
		});
		li.appendChild(b);
		if (isSub(it) && !off) {
			li.className = 'nuOmSubWrap';
			b.classList.add('nuOmHasSub');
			b.setAttribute('aria-haspopup', 'true');
			b.setAttribute('aria-expanded', 'false');
			b.insertAdjacentHTML('beforeend', '<i class="bi bi-chevron-right ms-auto ps-3" aria-hidden="true"></i>');
			var made = false;
			var make = function () {
				if (made) return;
				made = true;
				var sub = list(val(it.subMenu), val(it.subMenuAttributes));
				sub.classList.add('nuOmSub');
				li.appendChild(sub);
			};
			li.addEventListener('mouseenter', make);
			li.addEventListener('focusin', make);
			b.addEventListener('click', function (ev) {
				ev.stopPropagation();
				make();
				var open = !li.classList.contains('nuOmOpen');
				Array.prototype.forEach.call(li.parentNode.children, function (s) { if (s !== li) s.classList.remove('nuOmOpen'); });
				li.classList.toggle('nuOmOpen', open);
				b.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
			return li;
		}
		if (!off) {
			if (has(it, 'action') && typeof it.action === 'function') b.addEventListener('click', function (ev) { hide(); it.action(ev); });
			else b.addEventListener('click', function () { hide(); });
		}
		return li;
	}

	function list(items, attrs) {
		var ul = document.createElement('ul');
		ul.className = 'dropdown-menu show ctxmenu';
		ul.setAttribute('role', 'menu');
		(items || []).forEach(function (it) { if (it) ul.appendChild(item(it)); });
		Object.entries(attrs || {}).forEach(function (a) { ul.setAttribute(a[0], a[1]); });
		return ul;
	}

	function place(ul, at) {
		var VV = window.visualViewport, top0 = VV ? VV.offsetTop : 0;
		var vw = document.documentElement.clientWidth, vh = VV ? Math.min(document.documentElement.clientHeight, VV.height + top0) : document.documentElement.clientHeight;
		var w = ul.offsetWidth, h = ul.offsetHeight, x, y;
		if (at instanceof Element) {                         // as ctxmenu: beside the element (right, else left), top aligned
			var r = at.getBoundingClientRect();
			x = r.right + w <= vw - 4 ? r.right : r.left - w;
			y = r.top;
		} else if (at && typeof at.clientX === 'number') { x = at.clientX; y = at.clientY; }
		else { x = vw / 2 - w / 2; y = vh / 3; }
		var left = Math.max(4, Math.min(x, vw - w - 4)), SUBW = 220;
		var inline = left + w + SUBW > vw && left - SUBW < 0;
		ul.classList.toggle('nuOmInline', inline);
		ul.classList.toggle('nuOmFlip', !inline && left + w + SUBW > vw);
		ul.style.left = left + 'px';
		ul.style.top = Math.max(4 + top0, Math.min(y, vh - h - 4)) + 'px';
		ul.style.maxHeight = (vh - 8 - top0) + 'px';
		if (inline) ul.style.overflowY = 'auto';
	}

	function hide() {
		if (!root) return;
		var r = root, o = hooks;
		if (typeof o.onBeforeHide === 'function') o.onBeforeHide(r);
		root = null; hooks = {};
		r.remove();
		document.removeEventListener('mousedown', outside, true);
		document.removeEventListener('keydown', keys, true);
		window.removeEventListener('resize', hide);
		if (typeof o.onHide === 'function') o.onHide(r);
	}
	function outside(e) { if (root && !root.contains(e.target)) hide(); }
	function keys(e) {
		if (!root) return;
		if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); hide(); return; }
		if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
		var all = Array.prototype.filter.call(root.querySelectorAll('.dropdown-item:not(.disabled)'), function (b) { return b.offsetParent !== null; });
		if (!all.length) return;
		e.preventDefault();
		var i = all.indexOf(document.activeElement);
		i = e.key === 'ArrowDown' ? (i + 1) % all.length : (i <= 0 ? all.length - 1 : i - 1);
		all[i].focus();
	}

	function show(menu, at, options) {
		var o = options || {};
		if (at && typeof at.preventDefault === 'function' && !(at instanceof Element)) { at.preventDefault(); at.stopPropagation(); }
		hide();
		var items = typeof o.onBeforeShow === 'function' ? (o.onBeforeShow((menu || []).slice(), at instanceof Element ? undefined : at) || menu) : menu;
		var ul = list(items, o.attributes);
		ul.classList.add('nuObjMenu', 'nuCtxMenu', 'shadow');
		ul.style.position = 'fixed';
		ul.style.zIndex = '1070';
		ul.addEventListener('contextmenu', function (e) { e.preventDefault(); e.stopPropagation(); });
		ul.addEventListener('click', function (e) { e.stopPropagation(); });
		document.body.appendChild(ul);
		place(ul, at);
		root = ul; hooks = o;
		// listeners after this event: the click that opened the menu must not close it again
		setTimeout(function () {
			if (root !== ul) return;
			document.addEventListener('mousedown', outside, true);
			document.addEventListener('keydown', keys, true);
			window.addEventListener('resize', hide);
		}, 0);
		if (typeof o.onShow === 'function') o.onShow(ul);
		return ul;
	}

	var attached = {};
	function target(sel) { return typeof sel === 'string' ? document.querySelector(sel) : sel; }
	if (!window.ctxmenu) {
		window.ctxmenu = {
			show: show,
			hide: hide,
			attach: function (sel, menu, options) {
				var el = target(sel);
				if (!el) { console.error('target element ' + sel + ' not found'); return; }
				if (attached[sel]) { console.error('target element ' + sel + ' already has a context menu assigned. Use ContextMenu.update() instead.'); return; }
				var rec = {menu: menu, options: options || {}};
				rec.fn = function (e) { show(rec.menu, e, rec.options); };
				rec.el = el;
				attached[sel] = rec;
				el.addEventListener('contextmenu', rec.fn);
			},
			update: function (sel, menu, options) {
				var rec = attached[sel];
				if (!rec) { this.attach(sel, menu, options); return; }
				if (menu) rec.menu = menu;
				if (options) rec.options = Object.assign({}, rec.options, options);
			},
			delete: function (sel) {
				var rec = attached[sel];
				if (!rec) { console.error('no context menu for target element ' + sel + ' found'); return; }
				rec.el.removeEventListener('contextmenu', rec.fn);
				delete attached[sel];
			}
		};
	}

	api('nuOpenContextMenu', function (event, menu, element) {
		if (event && typeof event.stopPropagation === 'function') event.stopPropagation();
		window.ctxmenu.show(menu, element || event);
	});
	api('nuContextMenuItemText', function (label, iconClass) {
		var t = typeof window.nuTranslate === 'function' ? window.nuTranslate(label) : label;
		return '<i class="' + String(iconClass || '').replace(/"/g, '&quot;') + '" aria-hidden="true"></i> <span class="nuCtxLabel">' + t + '</span>';
	});
	api('nuContextMenuClose', function () { if (window.ctxmenu) window.ctxmenu.hide(); });
	if ($) $(window).on('beforeunload', hide);
})();

/*
 * Textareas of the fixed (absolute) layout above the other objects while in use (the owner): a textarea the user clicks into
 * or resizes (Chrome / Edge: the corner handle) lies over the fields below it instead of under them – until the user clicks elsewhere.
 * Its new size stays. Grid / auto layouts need nothing: the objects below move down there.
 */
(function () {
	'use strict';
	var raised = null;
	function holder(ta) {
		var w = ta.closest('.nuAbs');
		if (w && w.closest('.nuAbsoluteCanvas')) return w;
		return ta.closest('.nuAbsoluteCanvas') && getComputedStyle(ta).position === 'absolute' ? ta : null;
	}
	function lower() { if (raised) { raised.classList.remove('nuAbsRaised'); raised = null; } }
	function raise(ta) {
		var h = holder(ta);
		if (!h || h === raised) return;
		lower();
		raised = h;
		h.classList.add('nuAbsRaised');
	}
	document.addEventListener('pointerdown', function (e) {
		var ta = e.target && e.target.closest ? e.target.closest('textarea') : null;
		if (ta) { raise(ta); return; }
		if (raised && !raised.contains(e.target)) lower();
	}, true);
	document.addEventListener('focusin', function (e) {
		if (e.target && e.target.tagName === 'TEXTAREA') raise(e.target);
		else if (raised && !raised.contains(e.target)) lower();
	});
})();
