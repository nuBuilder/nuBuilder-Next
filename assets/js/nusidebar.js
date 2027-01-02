/*
 * Side bar (core/nusidebar.php / nu_sidebar() in core/nulayout.php): favourites and recently used on the left.
 * A drawer on every screen width (before: a column with an icon rail from 992 px), opened by the button left of the logo
 * (Esc / backdrop / × close).
 * Icon colours come as data-nu-color (strict CSP: no style attributes in the markup).
 */
(function () {
	'use strict';
	var sb = document.getElementById('nuSidebar');
	if (!sb) return;
	var root = document.documentElement;

	sb.querySelectorAll('[data-nu-color]').forEach(function (el) { el.style.setProperty('--nu-sb-c', el.getAttribute('data-nu-color')); });

	// the top bar's height: the side bar sticks below it
	var bar = document.querySelector('.nu-navbar');
	// nuapp.js keeps --nu-nav-h (and follows the bar's size) – here only where it is not loaded; never the same value again (a custom
	// property on <html> restyles the whole page)
	function barHeight() {
		if (!bar) return;
		var h = bar.offsetHeight + 'px', inline = root.style.getPropertyValue('--nu-nav-h').trim();
		if (inline ? inline === h : getComputedStyle(root).getPropertyValue('--nu-nav-h').trim() === h) return;
		root.style.setProperty('--nu-nav-h', h);
	}
	barHeight();
	window.addEventListener('resize', barHeight);

	// ---------------------------------------------------------------- drawer
	var openBtn = document.getElementById('nuSbOpen'), closeBtn = document.getElementById('nuSbClose'), backdrop = null, before = null;
	function close() {
		if (!document.body.classList.contains('nuSbOpen')) return;
		document.body.classList.remove('nuSbOpen');
		if (backdrop) { backdrop.remove(); backdrop = null; }
		state();
		if (before && before.focus && document.contains(before)) before.focus();
		else if (openBtn) openBtn.focus();
	}
	function open() {
		before = document.activeElement;
		document.body.classList.add('nuSbOpen');
		backdrop = document.createElement('div');
		backdrop.className = 'nuSbBackdrop';
		backdrop.addEventListener('click', close);
		document.body.appendChild(backdrop);
		state();
		var first = sb.querySelector('.nuSbLink[aria-current]') || sb.querySelector('.nuSbLink') || closeBtn;      // the page shown now, else the first entry
		if (first) first.focus();
	}
	/** What the button left of the logo tells: the side bar is shown – as a drawer or as the pinned column. */
	function state() {
		if (openBtn) openBtn.setAttribute('aria-expanded', document.body.classList.contains('nuSbOpen') || isPinned() ? 'true' : 'false');
	}
	// while the drawer is open, Tab stays in it – the page lies behind the backdrop
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Tab' || e.defaultPrevented || !document.body.classList.contains('nuSbOpen')) return;
		var l = Array.prototype.filter.call(sb.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]), [tabindex="0"]'), function (x) { return x.offsetWidth > 0; });
		if (!l.length) return;
		var i = l.indexOf(document.activeElement);
		if (i < 0 || (e.shiftKey ? i === 0 : i === l.length - 1)) { e.preventDefault(); l[e.shiftKey ? l.length - 1 : 0].focus(); }
	});
	// ---------------------------------------------------------------- pinned: a column next to the page from 992 px
	var shell = sb.closest('.nuShell'), pinBtn = document.getElementById('nuSbPin'), wide = window.matchMedia('(min-width: 992px)');
	function isPinned() { return !!shell && shell.classList.contains('nuSbPinned') && wide.matches; }
	function showPin(on) {
		if (!pinBtn) return;
		var label = pinBtn.getAttribute(on ? 'data-t-unpin' : 'data-t-pin') || '';
		pinBtn.title = label; pinBtn.setAttribute('aria-label', label);
		pinBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
		pinBtn.querySelector('i').className = 'bi ' + (on ? 'bi-pin-angle-fill' : 'bi-pin-angle');
		state();
	}
	function setPin(on) {
		if (!shell) return;
		if (on) close();                                     // the drawer becomes the column: no backdrop, page scrolls again
		shell.classList.toggle('nuSbPinned', on);
		showPin(on);
		var fd = new FormData();
		fd.append('_csrf', pinBtn.getAttribute('data-csrf') || ''); fd.append('action', 'pin'); fd.append('on', on ? '1' : '0');
		fetch(pinBtn.getAttribute('data-url'), {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); })
			.catch(function () { if (window.NuUtil) NuUtil.toast(pinBtn.getAttribute('data-t-failed') || '', false); });      // holds for this page only
		window.dispatchEvent(new Event('resize'));           // editors, charts and tables next to it take the new width
	}
	if (pinBtn) pinBtn.addEventListener('click', function () { setPin(!(shell && shell.classList.contains('nuSbPinned'))); });
	state();

	// the button left of the logo: drawer open / close – while pinned it unpins (the column goes away)
	if (openBtn) openBtn.addEventListener('click', function () {
		if (isPinned()) { setPin(false); return; }
		if (document.body.classList.contains('nuSbOpen')) close(); else open();
	});
	if (closeBtn) closeBtn.addEventListener('click', close);
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
	wide.addEventListener('change', function () { if (wide.matches && shell && shell.classList.contains('nuSbPinned')) close(); state(); });   // drawer → column, column → nothing

	// ---------------------------------------------------------------- right-click / long press menu of "Recently used"
	// On an entry: Remove from recently used (POST ?p=sidebar action forget, then reload); everywhere in the list: Clear recently used
	// (the section's own clear form). Only while the list has entries.
	var recent = sb.querySelector('.nuSbSec-recent'), menu = null, at = 0, pressT = null, pressed = false;
	function closeMenu() { if (menu) { menu.remove(); menu = null; } }
	function onScroll() { if (menu && Math.abs(recent.getBoundingClientRect().top - at) > 2) closeMenu(); }   // only when the list really moved
	function entry(icon, label, run) {
		var li = document.createElement('li'), btn = document.createElement('button'), ic = document.createElement('i');
		btn.type = 'button';
		btn.className = 'dropdown-item';
		btn.setAttribute('role', 'menuitem');
		ic.className = 'bi ' + icon + ' me-2';
		ic.setAttribute('aria-hidden', 'true');
		btn.appendChild(ic);
		btn.appendChild(document.createTextNode(label));
		btn.addEventListener('click', function () { closeMenu(); run(); });
		li.appendChild(btn);
		return li;
	}
	function openMenu(target, x, y) {
		var form = recent.querySelector('.nuSbClearForm');
		if (!form) return false;                             // nothing to clear: the browser's own menu
		closeMenu();
		menu = document.createElement('ul');
		menu.className = 'dropdown-menu show nuSbMenu';
		menu.setAttribute('role', 'menu');
		var item = target.closest && target.closest('.nuSbItem[data-nu-sb]');
		if (item) {
			var key = item.getAttribute('data-nu-sb');
			menu.appendChild(entry('bi-dash-circle', recent.getAttribute('data-t-remove') || '', function () {
				var fd = new FormData();
				fd.append('_csrf', recent.getAttribute('data-csrf') || ''); fd.append('action', 'forget'); fd.append('key', key);
				fetch(recent.getAttribute('data-url'), {method: 'POST', body: fd, credentials: 'same-origin'}).then(function () { location.reload(); }, function () { location.reload(); });
			}));
		}
		menu.appendChild(entry('bi-x-circle', recent.getAttribute('data-t-clear') || (form.querySelector('button') || {}).title || '', function () {
			if (form.requestSubmit) form.requestSubmit(); else form.submit();
		}));
		document.body.appendChild(menu);
		if (!x && !y) {                                      // context-menu key / Shift+F10: below the focused element
			var r = (document.activeElement && recent.contains(document.activeElement) ? document.activeElement : recent).getBoundingClientRect();
			x = r.left + 8; y = r.top + Math.min(r.height, 32);
		}
		menu.style.left = Math.max(4, Math.min(x, window.innerWidth - menu.offsetWidth - 4)) + 'px';
		menu.style.top = Math.max(4, Math.min(y, window.innerHeight - menu.offsetHeight - 4)) + 'px';
		at = recent.getBoundingClientRect().top;
		menu.querySelector('button').focus({preventScroll: true});
		return true;
	}
	if (recent) {
		recent.addEventListener('contextmenu', function (e) {
			if (menu || pressed) { e.preventDefault(); return; }
			if (openMenu(e.target, e.clientX, e.clientY)) e.preventDefault();
		});
		// touch: a long press opens the same menu and does not follow the link
		recent.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'touch') return;
			var target = e.target, x = e.clientX, y = e.clientY;
			pressed = false;
			pressT = setTimeout(function () { if (openMenu(target, x, y)) { pressed = true; if (navigator.vibrate) navigator.vibrate(10); } }, 500);
		});
		['pointerup', 'pointercancel'].forEach(function (ev) { recent.addEventListener(ev, function () { clearTimeout(pressT); }); });
		recent.addEventListener('pointermove', function (e) { if (e.pointerType === 'touch' && Math.abs(e.movementX) + Math.abs(e.movementY) > 4) clearTimeout(pressT); });
		recent.addEventListener('click', function (e) { if (pressed) { pressed = false; e.preventDefault(); e.stopPropagation(); } }, true);
		document.addEventListener('pointerdown', function (e) { if (menu && !menu.contains(e.target)) closeMenu(); }, true);
		document.addEventListener('keydown', function (e) { if (menu && e.key === 'Escape') { e.stopPropagation(); closeMenu(); } }, true);
		window.addEventListener('scroll', onScroll, true);
		window.addEventListener('resize', closeMenu);
		window.addEventListener('blur', closeMenu);
	}
})();
