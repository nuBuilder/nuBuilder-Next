/* Guided tours: nuNextTour(steps, options) on a form page, window.nuTourStart(steps, options) on any page. Loaded by nuapp.js when a tour starts or goes on.
 * A step: {page: 'p=form&f=orders', el: 'css selector' or a list of them, tab: 'name of a form tab', click: 'css selector', title, text}. The tour lives in this browser tab
 * (sessionStorage nunext-tour), so it goes on after the next page has loaded. Titles and texts are put into the page as text, never as HTML. */
/* global NuUtil, nuStore */
(function () {
	'use strict';
	if (window.NuTour) return;
	var KEY = 'nunext-tour', tag = document.querySelector('script[data-nu-tour]'), T = {}, card = null, ring = null, target = null, back = null, timer = 0;
	try { T = JSON.parse(tag.getAttribute('data-nu-tour-t')) || {}; } catch (e) { T = {}; }
	function t(k) { return T[k] || k; }
	function read() { try { var s = JSON.parse(nuStore.session.get(KEY) || 'null'); return s && Array.isArray(s.steps) && s.steps[s.i] ? s : null; } catch (e) { return null; } }
	function write(s) { nuStore.session.set(KEY, JSON.stringify(s)); }

	// only pages of this nuBuilder Next: the query of index.php, no other address
	function query(page) { return String(page || '').replace(/^[^?]*\?/, '').replace(/#.*$/, ''); }
	// the form and record this page shows, as the server wrote them – form code or the header may have rewritten the address (history.replaceState)
	function shown() {
		var d = document.body.dataset, N = window.nuNext || {}, f = N.form || {};
		if (!d.nuForm) return null;
		return { f: [d.nuForm, String(f.id || ''), String(f.code || '')], r: d.nuMode === 'browse' ? '' : String(N.record_id || '') };
	}
	function here(page) {
		if (!page) return true;
		var w = new URLSearchParams(query(page)), on = shown();
		if (w.get('p') === 'form' && on) return on.f.indexOf(w.get('f') || '') >= 0 && (w.get('r') ? w.get('r') === on.r : on.r === '' || on.r === '-1');
		return address(page);
	}
	function address(page) {
		var want = new URLSearchParams(query(page)), now = new URLSearchParams(location.search), same = true;
		if (!want.get('p')) want.set('p', 'home');
		if (!now.get('p')) now.set('p', 'home');
		want.forEach(function (v, k) { if (now.get(k) !== v) same = false; });
		return same;
	}
	function clear() {
		clearInterval(timer);
		if (card) card.remove();
		if (ring) ring.remove();
		card = ring = target = null;
	}
	function end() {
		clear();
		nuStore.session.remove(KEY);
		if (back && document.contains(back)) back.focus();
		back = null;
	}
	function go(i) {
		var s = read();
		if (!s) { end(); return; }
		if (i >= s.steps.length) { end(); return; }
		s.i = Math.max(0, i);
		var p = s.steps[s.i].page, on = here(p);
		s.went = !on;
		write(s);
		if (on) show();
		else location.href = 'index.php?' + query(p);
	}
	function visible(el) { var r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(el).visibility !== 'hidden'; }
	function find(sel) {
		if (Array.isArray(sel)) return sel.reduce(function (f, x) { return f || find(x); }, null);       // the first one that is there
		if (!sel) return null;
		try { return Array.prototype.find.call(document.querySelectorAll(sel), visible) || null; } catch (e) { return null; }
	}
	function button(text, cls, fn) { var b = NuUtil.el('button', { class: 'btn btn-sm ' + cls, type: 'button' }, text); b.addEventListener('click', fn); return b; }

	function build(s, paused) {
		var st = s.steps[s.i], n = s.steps.length;
		card = NuUtil.el('div', { class: 'nuTour', role: 'dialog', 'aria-labelledby': 'nuTourTitle', 'aria-describedby': 'nuTourText', tabindex: '-1' });
		var x = NuUtil.el('button', { class: 'btn-close', type: 'button', 'aria-label': t('end'), title: t('end') });
		x.addEventListener('click', end);
		card.appendChild(NuUtil.el('div', 'nuTourHead', [NuUtil.el('span', 'nuTourStep', t('step').replace('%1', s.i + 1).replace('%2', n)), x]));
		card.appendChild(NuUtil.el('h2', { class: 'nuTourTitle', id: 'nuTourTitle' }, paused ? t('paused') : String(st.title || '')));
		card.appendChild(NuUtil.el('p', { class: 'nuTourText', id: 'nuTourText' }, paused ? String(st.title || '') : String(st.text || '')));
		var row = NuUtil.el('div', 'nuTourBtns');
		if (paused) row.appendChild(button(t('continue'), 'btn-primary', function () { go(s.i); }));
		else {
			row.appendChild(button(s.i === n - 1 ? t('finish') : t('next'), 'btn-primary', function () { go(s.i + 1); }));
			if (s.i > 0) row.appendChild(button(t('back'), 'btn-outline-secondary', function () { go(s.i - 1); }));
		}
		if (paused || s.i < n - 1) row.appendChild(button(t('end'), 'btn-link', end));
		card.appendChild(row);
		card.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); end(); } });
		document.body.appendChild(card);
	}
	function place() {
		if (!card) return;
		var vw = document.documentElement.clientWidth, vh = window.innerHeight, c = card.getBoundingClientRect(), gap = 12;
		if (!target || !document.contains(target) || !visible(target)) { card.classList.add('nuTourFree'); card.style.left = card.style.top = ''; if (ring) ring.hidden = true; return; }
		var r = target.getBoundingClientRect(), left = Math.min(Math.max(8, r.left), Math.max(8, vw - c.width - 8)), top;
		if (r.bottom + gap + c.height <= vh) top = r.bottom + gap;
		else if (r.top - gap - c.height >= 0) top = r.top - gap - c.height;
		else top = Math.max(8, vh - c.height - 8);                         // a large target: the card lies on its lower part
		card.classList.remove('nuTourFree');
		card.style.left = left + 'px'; card.style.top = top + 'px';
		ring.hidden = false;
		ring.style.left = r.left - 4 + 'px'; ring.style.top = r.top - 4 + 'px'; ring.style.width = r.width + 8 + 'px'; ring.style.height = r.height + 8 + 'px';
	}
	/** What the step points at did not come: say so, with Try again – Next goes on without it, End tour ends. */
	function missing() {
		if (!card || card.querySelector('.nuTourMissing')) return;
		var row = card.querySelector('.nuTourBtns');
		card.insertBefore(NuUtil.el('p', { class: 'nuTourText nuTourMissing', role: 'status' }, t('missing')), row);
		row.insertBefore(button(t('retry'), 'btn-outline-secondary nuTourRetry', show), row.children[1] || null);
		place();
	}
	function openTab(name) {
		var tab = Array.prototype.find.call(document.querySelectorAll('.nuTab'), function (x) { return x.textContent.trim() === name; });
		if (tab) tab.click();
	}
	function show() {
		var s = read();
		clear();
		if (!s) return;
		var st = s.steps[s.i];
		var went = s.went;                                                 // the tour itself opened this page: the step is shown in any case
		if (went) { s.went = false; write(s); }
		if (!went && !here(st.page)) { build(s, true); card.classList.add('nuTourFree'); return; }        // the user went somewhere else
		if (st.tab) openTab(st.tab);
		if (st.click && !find(st.el)) { var c = find(st.click); if (c) c.click(); }
		build(s, false);
		ring = NuUtil.el('div', { class: 'nuTourRing', 'aria-hidden': 'true' });
		ring.hidden = true;
		document.body.appendChild(ring);
		// what the step points at may come later (calendar, dashboard, sub-form): look for it for a few seconds, then follow it
		var tries = 0, found = function () {
			var el = find(st.el);
			if (el && el !== target) {
				target = el;
				var r = el.getBoundingClientRect();
				if (r.top < 70 || r.bottom > window.innerHeight - 40) el.scrollIntoView({ block: r.height > window.innerHeight * .6 ? 'start' : 'center' });
			}
			place();
		};
		found();
		timer = setInterval(function () { if (!target && ++tries > 40) { clearInterval(timer); if (st.el) missing(); return; } found(); }, 250);
		card.focus({ preventScroll: true });
	}
	window.addEventListener('resize', place);
	window.addEventListener('scroll', place, true);

	window.NuTour = {
		start: function (steps, opt) {
			steps = (Array.isArray(steps) ? steps : []).filter(function (x) { return x && (x.title || x.text); });
			if (!steps.length) return false;
			var u = new URLSearchParams(location.search), on = shown(), page = on ? 'p=form&f=' + encodeURIComponent(on.f[0]) + (on.r ? '&r=' + encodeURIComponent(on.r) : '') : 'p=' + (u.get('p') || 'home') + ['f', 'r', 'id', 'tab'].map(function (k) { return u.get(k) ? '&' + k + '=' + encodeURIComponent(u.get(k)) : ''; }).join('');
			steps = steps.map(function (x) {                                  // a step without a page belongs to the page before – Back finds it again
				page = x.page ? query(x.page) : page;
				return { page: page, el: x.el || '', tab: x.tab || '', click: x.click || '', title: String(x.title || ''), text: String(x.text || '') };
			});
			back = document.activeElement;
			write({ steps: steps, i: 0, name: String(opt && opt.name || '') });
			go(Math.max(0, Math.min(steps.length - 1, +(opt && opt.step) || 0)));
			return true;
		},
		resume: show, end: end, active: function () { return !!read(); }
	};
})();
