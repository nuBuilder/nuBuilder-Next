/* User help pages (core/nuuserhelp.php): the side panel of the form pages (? button #nuHelpButton, F1, the (?) marks of
   fields .nuUhTip) and the reader page (?p=userhelp: print). The panel loads ?p=userhelp&c=<code>&frag=1 – HTML cleaned on the server.
   window.nuUserHelpOpen(code) opens a page in the panel; window.nuUserHelpF1() is asked by nuapp.js's F1. */
(function () {
	'use strict';
	var print = document.getElementById('nuUhPrint');
	if (print) print.addEventListener('click', function () { window.print(); });
	var fold = document.querySelector('.nuUhNavFold');                 // phones: the contents folded, the page first
	if (fold && window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches && document.getElementById('nuUhArticle')) fold.open = false;

	var btn = document.getElementById('nuHelpButton');
	var T = {};
	var tEl = document.getElementById('nuUhPanelTexts');
	var base = (btn && btn.getAttribute('data-nu-uhelp-base')) || (tEl && tEl.getAttribute('data-uhelp-base')) || 'index.php?p=userhelp';
	if (tEl) ['close', 'back', 'newtab', 'loading', 'error', 'insection', 'edit', 'resize'].forEach(function (k) { T[k] = tEl.getAttribute('data-' + k) || k; });
	var panel = null, bodyEl, titleEl, newTab, backBtn, editLink, history = [], current = '', opener = null;

	var tabs = {};
	try { tabs = JSON.parse((btn && btn.getAttribute('data-nu-uhelp-tabs')) || '{}') || {}; } catch (e) { tabs = {}; }
	function currentCode() {
		if (!btn) return '';
		var act = document.querySelector('#nuTabHolder .nuTab.active[data-nu-tab-id], .nuTab.active[data-nu-tab-id]');
		var id = act ? act.getAttribute('data-nu-tab-id') : '';
		return (id && tabs[id]) || btn.getAttribute('data-nu-uhelp') || '';
	}
	function syncButton() { if (btn) btn.classList.toggle('d-none', !currentCode()); }

	function el(tag, attrs, kids) { return NuUtil.el(tag, attrs, kids); }
	function build() {
		if (panel) return;
		panel = el('aside', 'nuUhPanel');
		panel.id = 'nuUhPanel';
		panel.setAttribute('role', 'complementary');
		panel.setAttribute('aria-labelledby', 'nuUhPanelTitle');
		panel.hidden = true;
		var head = el('div', 'nuUhPanelHead');
		backBtn = el('button', 'btn btn-sm btn-outline-secondary');
		backBtn.type = 'button'; backBtn.id = 'nuUhPanelBack'; backBtn.title = T.back; backBtn.setAttribute('aria-label', T.back);
		backBtn.innerHTML = '<i class="bi bi-arrow-left" aria-hidden="true"></i>';
		titleEl = el('h2', 'h6 mb-0 nuUhPanelTitle'); titleEl.id = 'nuUhPanelTitle';
		editLink = el('a', 'btn btn-sm btn-outline-secondary d-none');
		editLink.id = 'nuUhPanelEdit'; editLink.target = '_blank'; editLink.rel = 'noopener'; editLink.title = T.edit; editLink.setAttribute('aria-label', T.edit);
		editLink.innerHTML = '<i class="bi bi-pencil" aria-hidden="true"></i>';
		newTab = el('a', 'btn btn-sm btn-outline-secondary');
		newTab.id = 'nuUhPanelTab'; newTab.target = '_blank'; newTab.rel = 'noopener'; newTab.title = T.newtab; newTab.setAttribute('aria-label', T.newtab);
		newTab.innerHTML = '<i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>';
		var close = el('button', 'btn-close');
		close.type = 'button'; close.id = 'nuUhPanelClose'; close.setAttribute('aria-label', T.close);
		head.append(backBtn, titleEl, editLink, newTab, close);
		bodyEl = el('div', 'nuUhPanelBody nuUhArticle');
		bodyEl.id = 'nuUhPanelBody';
		bodyEl.tabIndex = 0;
		panel.append(head, bodyEl);
		document.body.appendChild(panel);
		splitter();
		close.addEventListener('click', hide);
		backBtn.addEventListener('click', function () { if (history.length) load(history.pop(), false); });
		bodyEl.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('a[data-nu-uhelp]');
			if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
			e.preventDefault();
			load(a.getAttribute('data-nu-uhelp'), true);
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !panel.hidden && !document.querySelector('.modal.show')) { e.stopPropagation(); hide(); }
		});
	}
	// width by the splitter on the left edge: stored per browser, 300 px … 90 % of the window, double-click / Home = default;
	// phones (< 576 px) keep the full width
	var WKEY = 'nunext-uh-w', WDEF = 440, WMIN = 300;
	function clampW(w) { return Math.round(Math.max(WMIN, Math.min(w, Math.max(WMIN, window.innerWidth * 0.9)))); }
	function setW(w, save) {
		w = clampW(w);
		document.documentElement.style.setProperty('--nu-uh-w', w + 'px');
		var sp = panel && panel.querySelector('.nuUhSplit'); if (sp) sp.setAttribute('aria-valuenow', String(w));
		if (save) { try { if (w === WDEF) localStorage.removeItem(WKEY); else localStorage.setItem(WKEY, String(w)); } catch (e) { /* no storage */ } }
	}
	function splitter() {
		var saved = 0;
		try { saved = parseInt(localStorage.getItem(WKEY) || '0', 10) || 0; } catch (e) { /* no storage */ }
		var sp = el('div', 'nuUhSplit');
		sp.setAttribute('role', 'separator'); sp.setAttribute('aria-orientation', 'vertical'); sp.tabIndex = 0;
		sp.setAttribute('aria-valuemin', String(WMIN));
		if (T.resize) { sp.title = T.resize; sp.setAttribute('aria-label', T.resize); }
		panel.appendChild(sp);
		setW(saved || WDEF, false);
		var vw = function () { return document.documentElement.clientWidth; };
		sp.addEventListener('pointerdown', function (e) {
			if (e.button !== 0) return;
			e.preventDefault();
			try { sp.setPointerCapture(e.pointerId); } catch (x) { /* ignore */ }
			document.documentElement.classList.add('nuUhResizing');
			var off = vw() - e.clientX - panel.getBoundingClientRect().width;   // where on the splitter it was grabbed
			var move = function (ev) { setW(vw() - ev.clientX - off, false); };
			var up = function (ev) {
				sp.removeEventListener('pointermove', move); sp.removeEventListener('pointerup', up); sp.removeEventListener('pointercancel', up);
				document.documentElement.classList.remove('nuUhResizing');
				setW(vw() - ev.clientX - off, true);
			};
			sp.addEventListener('pointermove', move); sp.addEventListener('pointerup', up); sp.addEventListener('pointercancel', up);
		});
		sp.addEventListener('dblclick', function () { setW(WDEF, true); });
		sp.addEventListener('keydown', function (e) {
			var w = panel.getBoundingClientRect().width;
			if (e.key === 'ArrowLeft') { e.preventDefault(); setW(w + 20, true); }
			else if (e.key === 'ArrowRight') { e.preventDefault(); setW(w - 20, true); }
			else if (e.key === 'Home') { e.preventDefault(); setW(WDEF, true); }
		});
		window.addEventListener('resize', function () { var w = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--nu-uh-w'), 10); if (w) setW(w, false); });
	}
	function hide() {
		if (!panel || panel.hidden) return;
		panel.hidden = true;
		document.documentElement.classList.remove('nuUhPanelOpen');
		if (opener && opener.focus) opener.focus();
	}
	function load(code, push) {
		if (!code) return;
		build();
		if (push && current && current !== code) history.push(current);
		current = code;
		backBtn.classList.toggle('d-none', !history.length);
		bodyEl.textContent = T.loading;
		bodyEl.setAttribute('aria-busy', 'true');
		var sep = base.indexOf('?') >= 0 ? '&' : '?';
		NuUtil.get(base + sep + 'c=' + encodeURIComponent(code) + '&frag=1').then(function (j) {
				bodyEl.removeAttribute('aria-busy');
				if (!j || !j.ok) { titleEl.textContent = ''; bodyEl.textContent = (j && j.error) || T.error; return; }
				titleEl.textContent = j.title;
				newTab.href = j.url;
				editLink.classList.toggle('d-none', !j.edit);
				if (j.edit) editLink.href = j.edit;
				bodyEl.innerHTML = j.html;      // cleaned on the server (NuHtmlClean::doc)
				if (j.children && j.children.length) {
					var nav = el('nav', 'nuUhChildren mt-3'), h = el('h3', 'h6 text-uppercase text-body-secondary', T.insection), ul = el('ul');
					j.children.forEach(function (c) {
						var li = el('li'), a = el('a', '', c.title);
						a.href = 'index.php?p=userhelp&c=' + encodeURIComponent(c.code);
						a.setAttribute('data-nu-uhelp', c.code);
						li.appendChild(a); ul.appendChild(li);
					});
					nav.append(h, ul); bodyEl.appendChild(nav);
				}
				bodyEl.scrollTop = 0;
			}).catch(function () { bodyEl.removeAttribute('aria-busy'); bodyEl.textContent = T.error; });
	}
	function open(code) {
		if (!code) return;
		build();
		opener = document.activeElement;
		history = [];
		current = '';
		panel.hidden = false;
		document.documentElement.classList.add('nuUhPanelOpen');
		load(code, false);
		var c = document.getElementById('nuUhPanelClose');
		if (c) c.focus();
	}
	window.nuUserHelpOpen = open;
	window.nuUserHelpF1 = function () {
		// the help page of the field with the focus comes before the one of the tab / form; F1 again closes the panel
		var tip = window.nuTipOf && document.activeElement ? window.nuTipOf(document.activeElement, '.nuUhTip[data-nu-uhelp]')[0] : null;
		var own = tip ? tip.getAttribute('data-nu-uhelp') : '';
		if (panel && !panel.hidden && current && (!own || own === current)) { hide(); return true; }
		var c = own || currentCode();
		if (!c) return false;
		open(c);
		return true;
	};
	if (btn) {
		btn.addEventListener('click', function () { if (panel && !panel.hidden) hide(); else open(currentCode()); });
		document.addEventListener('shown.bs.tab', syncButton);
		syncButton();
	}
	document.addEventListener('click', function (e) {
		var tip = e.target.closest && e.target.closest('.nuUhTip[data-nu-uhelp]');
		if (!tip) return;
		e.preventDefault(); e.stopPropagation();
		open(tip.getAttribute('data-nu-uhelp'));
	}, true);
	document.addEventListener('keydown', function (e) {
		var tip = e.target.closest && e.target.closest('.nuUhTip[data-nu-uhelp]');
		if (!tip || (e.key !== 'Enter' && e.key !== ' ')) return;
		e.preventDefault(); e.stopPropagation();
		open(tip.getAttribute('data-nu-uhelp'));
	}, true);
})();
