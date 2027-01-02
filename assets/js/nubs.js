/* nuBuilder Next – the only place that talks to Bootstrap's JavaScript. Every page script uses nuBs.* instead of
 * bootstrap.Modal / Tooltip / … directly, so a later Bootstrap version (6: ES modules only, no window.bootstrap) changes this file only.
 * Loaded right after bootstrap.bundle.min.js (core/nulayout.php, login, installer, print list).
 *
 *   nuBs.ready()               Bootstrap's JavaScript is there
 *   nuBs.modal(el, opts)       Modal instance (show / hide …), null without Bootstrap or element
 *   nuBs.tooltip(el, opts)     Tooltip instance (created if needed) · nuBs.tooltipOf(el): existing instance or null
 *   nuBs.dropdown(el, opts) · nuBs.tab(el) · nuBs.toast(el, opts) · nuBs.collapse(el, opts)
 *   nuBs.sweep()               lets go of the tooltips, menus, messages and dialogues of elements that left the page (runs by itself)
 *   nuBs.drop(el)              an element that was replaced for good: what belongs to it is let go at once, its searchable selects too
 *
 * window.bootstrap stays available for nuBuilder form code that uses it directly (with Bootstrap 6 this file would set it).
 */
(function () {
	'use strict';
	var lib = function () { return window.bootstrap || null; };
	var instance = function (name) {
		return function (el, opts) {
			var b = lib();
			if (!b || !b[name] || !el) return null;
			if (KEPT.indexOf(name) >= 0) keep(name, el);
			return b[name].getOrCreateInstance(el, opts);
		};
	};
	// Bootstrap keeps every instance, and with it its element, until dispose(): a list drawn again in place, a closed side pane and a faded message
	// would stay in memory for as long as the page is open. The elements are noted here; one that is out of the page on two looks (code may
	// move an element, which takes it out for a moment) is let go. Put back later, a tooltip is the browser's own (title), a menu opens as before
	var KEPT = ['Tooltip', 'Dropdown', 'Toast', 'Modal'], LOOK_MS = 5000;
	var held = {Tooltip: new Map(), Dropdown: new Map(), Toast: new Map(), Modal: new Map()}, timer = 0;
	function keep(name, el) {
		if (!held[name].has(el)) held[name].set(el, false);
		if (!timer) timer = setTimeout(sweep, LOOK_MS);
	}
	/** One look; answers how many were let go. Goes on by itself while elements wait for their second look. */
	function sweep() {
		var gone = 0, waiting = false;
		clearTimeout(timer);
		timer = 0;
		KEPT.forEach(function (name) {
			held[name].forEach(function (out, el) {
				if (el.isConnected) { if (out) held[name].set(el, false); return; }
				if (!out) { held[name].set(el, true); waiting = true; return; }
				gone += letGo(name, el);
			});
		});
		if (waiting) timer = setTimeout(sweep, LOOK_MS);
		return gone;
	}
	function letGo(name, el) {
		var b = lib(), i = b && b[name] ? b[name].getInstance(el) : null;
		held[name].delete(el);
		if (!i) return 0;
		i.dispose();
		return 1;
	}
	function drop(root) {
		if (!root || root.isConnected) return;
		KEPT.forEach(function (name) { held[name].forEach(function (out, el) { if (root.contains(el)) letGo(name, el); }); });
		root.querySelectorAll('select, input').forEach(function (s) { if (s.tomselect) s.tomselect.destroy(); });      // Tom Select listens on the page
	}
	document.addEventListener('show.bs.dropdown', function (e) { if (e.target && e.target.nodeType === 1) keep('Dropdown', e.target); });   // opened by data-bs-toggle
	window.nuBs = {
		ready: function () { return !!lib(); },
		modal: instance('Modal'),
		tooltip: instance('Tooltip'),
		dropdown: instance('Dropdown'),
		tab: instance('Tab'),
		toast: instance('Toast'),
		collapse: instance('Collapse'),
		sweep: sweep,
		drop: drop,
		tooltipOf: function (el) { var b = lib(); return b && b.Tooltip && el ? b.Tooltip.getInstance(el) : null; }
	};
	// keyboard and screen reader (WCAG 2.4.3): a closed dialogue gives the focus back to what opened it – Bootstrap does that only for
	// data-bs-toggle buttons. An entry of a closed menu = the menu's button. Nothing happens when code has put the focus somewhere itself;
	// a text field gets it back only with a real keyboard (no on-screen keyboard popping up)
	document.addEventListener('show.bs.modal', function (e) {
		var a = document.activeElement;
		if (!a || a === document.body || e.target.contains(a)) return;
		var menu = a.closest('.dropdown-menu'), box = menu && menu.parentElement;
		e.target.nuOpener = (box && box.querySelector('[data-bs-toggle="dropdown"]')) || a;
	});
	document.addEventListener('hidden.bs.modal', function (e) {
		var o = e.target.nuOpener;
		e.target.nuOpener = null;
		if (!o) return;
		setTimeout(function () {
			var a = document.activeElement;
			if ((a && a !== document.body && a !== document.documentElement && !e.target.contains(a)) || !o.isConnected || o.disabled || !o.offsetParent) return;
			if (o.matches('input, select, textarea') && window.nuHasKeyboard && !window.nuHasKeyboard()) return;
			o.focus({preventScroll: true});
		}, 0);
	});
})();
