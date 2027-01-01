/* nuBuilder Next – the only place that talks to Bootstrap's JavaScript. Every page script uses nuBs.* instead of
 * bootstrap.Modal / Tooltip / … directly, so a later Bootstrap version (6: ES modules only, no window.bootstrap) changes this file only.
 * Loaded right after bootstrap.bundle.min.js (core/nulayout.php, login, installer, print list).
 *
 *   nuBs.ready()               Bootstrap's JavaScript is there
 *   nuBs.modal(el, opts)       Modal instance (show / hide …), null without Bootstrap or element
 *   nuBs.tooltip(el, opts)     Tooltip instance (created if needed) · nuBs.tooltipOf(el): existing instance or null
 *   nuBs.dropdown(el, opts) · nuBs.tab(el) · nuBs.toast(el, opts) · nuBs.collapse(el, opts)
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
			return b[name].getOrCreateInstance(el, opts);
		};
	};
	window.nuBs = {
		ready: function () { return !!lib(); },
		modal: instance('Modal'),
		tooltip: instance('Tooltip'),
		dropdown: instance('Dropdown'),
		tab: instance('Tab'),
		toast: instance('Toast'),
		collapse: instance('Collapse'),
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
