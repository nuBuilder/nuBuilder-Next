/* global nuBs */
/* Globeadmin start page (pages/nuhome.php, core/nuhome.php): the view (tile styles, descriptions, navigation – View panel),
   tile colours, procedure tiles, the nuHome API, search, edit mode (Customise). */
(function () {
	'use strict';
	var D;
	try { D = JSON.parse(document.getElementById('nuHomeData').textContent); } catch (e) { return; }
	var T = D.t || {};
	function t(k) { return T[k] || k; }
	/** t() with arguments: %s in order, or %1$s %2$s … (as PHP's vsprintf). */
	function tf(k) {
		var a = Array.prototype.slice.call(arguments, 1), i = 0;
		return t(k).replace(/%(?:(\d+)\$)?[sd]/g, function (m, n) { var v = n ? a[n - 1] : a[i++]; return v === undefined ? '' : String(v); });
	}
	function $(s, r) { return (r || document).querySelector(s); }
	function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
	function el(tag, attrs, kids) { return NuUtil.el(tag, attrs, kids); }
	function icon(cls) { return el('i', {'class': 'bi ' + cls, 'aria-hidden': 'true'}); }
	function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } return null; }
	function sstore(k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } return null; }
	function clone(o) { return JSON.parse(JSON.stringify(o)); }
	function typing() {
		var a = document.activeElement, tag = (a && a.tagName) || '';
		return /^(INPUT|TEXTAREA|SELECT)$/.test(tag) || (a && a.isContentEditable);
	}

	var viewEl = document.getElementById('nuHomeView'), wrapEl = document.getElementById('nuHomeWrap');

	// own colours (no inline style attributes – CSP): the variables are set through the DOM – tiles (--nu-c), groups (--nu-gc)
	function colours(root) {
		$$('[data-nu-color]', root).forEach(function (s) { s.style.setProperty('--nu-c', s.getAttribute('data-nu-color')); });
		$$('[data-nu-gcolor]', root).forEach(function (s) { s.style.setProperty('--nu-gc', s.getAttribute('data-nu-gcolor')); });
	}
	colours(document);
	$$('[data-nu-chip]').forEach(function (c) {                     // favourite chips: the colour of their group
		var g = viewEl && viewEl.querySelector('.nuHomeGroup[data-nu-group="' + c.getAttribute('data-nu-cgroup') + '"]');
		if (g) c.style.setProperty('--nu-gc', g.getAttribute('data-nu-gcolor'));
	});

	function toast(msg, ok, undo) { NuUtil.toast(msg, !!ok, {box: 'nuHomeToast', action: undo ? [t('home_pf_undo'), undo] : null}); }


	// procedure tiles: run like the procedure page (window = output in a new tab, hidden = message only)
	$$('.nuHomeProc').forEach(function (b) {
		b.addEventListener('click', function () {
			var mode = b.getAttribute('data-nu-run') === 'hidden' ? 'hidden' : 'window';
			var w = mode === 'window' ? window.open('', '_blank') : null;
			if (w) w.document.write('<p>' + t('home_running') + '</p>');
			var fd = new FormData();
			fd.append('action', 'run'); fd.append('props', '{}');
			b.disabled = true;
			NuUtil.post(D.procUrl.replace('__ID__', encodeURIComponent(b.getAttribute('data-nu-proc'))), fd, {csrf: D.csrf, raw: true})
				.then(function (r) {
					// a procedure that sends a file: save it, no window
					var name = r.ok ? NuUtil.fileName(r) : null;
					if (name) {
						return r.blob().then(function (bl) {
							if (w) w.close();
							NuUtil.save(bl, name);
							return {ok: true, file: true};
						});
					}
					return r.json();
				})
				.then(function (res) {
					if (res.file) return;
					var errs = (res.errors || []).map(function (e) { return e.message || String(e); });
					if (w) {
						w.document.open();
						w.document.write(res.output
							|| errs.map(function (m) { return '<p>' + String(m).replace(/[<&]/g, function (c) { return c === '<' ? '&lt;' : '&amp;'; }) + '</p>'; }).join('')
							|| '<p>' + t('home_proc_done') + '</p>');
						w.document.close();
					}
					if (!res.ok) toast(t('home_proc_failed') + (errs.length ? ' ' + errs.join(' ') : ''), false);
					else if (!w) toast(t('home_proc_done'), true);
				})
				.catch(function (e) { if (w) w.close(); toast(t('home_proc_failed') + ' ' + e.message, false); })
				.finally(function () { b.disabled = false; });
		});
	});

	// ================================================================ nuHome – JavaScript API of the start page
	// For the JavaScript of the procedure nu_home (served as ?p=homejs, loaded after this file): nuHome.on('tile' | 'ready' |
	// 'search' | 'tab' | 'customize' | 'view', fn), off, tiles(filter), tile(key), data (nuHomeSetData() of the PHP hook),
	// view (the view in effect, a copy). 'tile' and 'ready' are replayed for callbacks added later; every callback runs in
	// try/catch (console + toast for the globeadmin).
	var H = (function () {
		var handlers = {}, objs = [], byEl = (typeof WeakMap === 'function') ? new WeakMap() : null, isReady = false;
		var told = {};
		function report(ev, err) {
			var msg = 'nuHome ' + ev + ': ' + (err && err.message ? err.message : String(err));
			if (window.console) console.error(msg, err);   // eslint-disable-line no-console
			if (D.ga && !told[msg]) { told[msg] = true; toast(msg, false); }   // the same error once, not once per tile
		}
		function call(ev, fn, args) { try { return fn.apply(null, args); } catch (e) { report(ev, e); return undefined; } }
		function emit(ev, args) { (handlers[ev] || []).slice().forEach(function (fn) { call(ev, fn, args || []); }); }
		function wrap(a) {
			if (byEl && byEl.has(a)) return byEl.get(a);
			var key = a.getAttribute('data-nu-tile');
			var iconEl = a.querySelector('.nuHomeIcon i'), colEl = a.querySelector('[data-nu-color]');
			var tile = {
				key: key, el: a, source: a.getAttribute('data-nu-source') || 'builtin', kind: a.getAttribute('data-nu-kind') || 'page',
				label: a.getAttribute('data-nu-label') || '', hint: a.getAttribute('data-nu-desc') || '',
				icon: iconEl ? (iconEl.className.match(/\bbi-[a-z0-9-]+/) || [''])[0] : '', color: colEl ? colEl.getAttribute('data-nu-color') : '',
				group: a.getAttribute('data-nu-group') || '', tab: a.getAttribute('data-nu-tab') || '', size: (D.layout && D.layout.size) || 'large',
				fav: a.hasAttribute('data-nu-fav'), href: a.tagName === 'A' ? a.getAttribute('href') : null
			};
			var b = a.querySelector('.nuHomeBadge');
			tile.badge = b ? b.textContent : '';
			tile.setBadge = function (text, color) {
				var cur = a.querySelector('.nuHomeBadge');
				text = text === null || text === undefined ? '' : String(text);
				if (!text) { if (cur) cur.remove(); tile.badge = ''; return tile; }
				if (!cur) { cur = el('span', {'class': 'badge nuHomeBadge'}); (a.querySelector('.nuHomeLabelRow') || a).appendChild(cur); }
				cur.className = 'badge nuHomeBadge text-bg-' + (/^(primary|secondary|success|danger|warning|info|light|dark)$/.test(color || '') ? color : 'secondary');
				cur.textContent = text;
				cur.title = text;
				tile.badge = text;
				return tile;
			};
			tile.setHint = function (text) {
				text = text === null || text === undefined ? '' : String(text);
				var h = a.querySelector('.nuHomeHint');
				if (!h) { h = el('span', {'class': 'nuHomeHint'}); (a.querySelector('.nuHomeText') || a).appendChild(h); }
				h.textContent = text;
				a.setAttribute('data-nu-hint', tile.label + (text ? ' – ' + text : ''));
				a.setAttribute('data-nu-desc', text);
				tile.hint = text;
				return tile;
			};
			tile.hide = function () { a.setAttribute('data-nu-js-hidden', '1'); box(a).hidden = true; groups(); return tile; };
			tile.show = function () { a.removeAttribute('data-nu-js-hidden'); box(a).hidden = false; groups(); return tile; };
			tile.onClick = function (fn) {
				a.addEventListener('click', function (e) {
					if (call('click', fn, [e, tile]) === false) { e.preventDefault(); e.stopImmediatePropagation(); }
				}, true);
				return tile;
			};
			if (byEl) byEl.set(a, tile);
			objs.push(tile);
			return tile;
		}
		/** groups whose tiles are all hidden by code are hidden too */
		function groups() {
			if (!viewEl) return;
			$$('.nuHomeGroup', viewEl).forEach(function (g) {
				var all = $$('[data-nu-tile]', g);
				if (all.length && all.every(function (a) { return a.hasAttribute('data-nu-js-hidden'); })) g.hidden = true;
				else if (!viewEl.classList.contains('nuHomeSearching')) g.hidden = false;
			});
		}
		function scan(root) { return $$('[data-nu-tile]', root || viewEl || document).map(wrap); }
		var api = {
			data: D.hookData && typeof D.hookData === 'object' ? D.hookData : {},
			on: function (ev, fn) {
				if (typeof fn !== 'function') return api;
				(handlers[ev] = handlers[ev] || []).push(fn);
				if (ev === 'tile') scan().forEach(function (tl) { call('tile', fn, [tl]); });   // replay: tiles already drawn
				if (ev === 'ready' && isReady) call('ready', fn, []);
				return api;
			},
			off: function (ev, fn) { if (handlers[ev]) handlers[ev] = handlers[ev].filter(function (f) { return f !== fn; }); return api; },
			tiles: function (filter) {
				var list = scan();
				if (typeof filter === 'function') return list.filter(function (tl) { try { return filter(tl); } catch (e) { report('tiles', e); return false; } });
				if (filter && typeof filter === 'object') return list.filter(function (tl) { return Object.keys(filter).every(function (k) { return tl[k] === filter[k]; }); });
				return list;
			},
			tile: function (key) { var a = viewEl && viewEl.querySelector('[data-nu-tile="' + String(key).replace(/["\\]/g, '') + '"]'); return a ? wrap(a) : null; }
		};
		Object.defineProperty(api, 'view', {enumerable: true, get: function () { return clone(eff(size)); }});
		// tiles added later (e.g. by other code) get the 'tile' callbacks too
		if (viewEl && typeof MutationObserver === 'function') {
			new MutationObserver(function (muts) {
				muts.forEach(function (m) {
					Array.prototype.forEach.call(m.addedNodes, function (n) {
						if (n.nodeType !== 1) return;
						var found = (n.matches && n.matches('[data-nu-tile]') ? [n] : []).concat($$('[data-nu-tile]', n));
						found.forEach(function (a) { if (!(byEl && byEl.has(a))) emit('tile', [wrap(a)]); });
					});
				});
			}).observe(viewEl, {childList: true, subtree: true});
		}
		function ready() { if (isReady) return; isReady = true; emit('ready', []); }
		if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready); else setTimeout(ready, 0);
		window.nuHome = api;
		return {emit: function (ev) { emit(ev, Array.prototype.slice.call(arguments, 1)); }, wrap: wrap, groups: groups};
	})();
	/** The box of a tile that is hidden / shown (search, favourites, tile.hide()). */
	function box(a) { return a.closest('.nuHomeTileWrap') || a; }

	// ================================================================ view: style, descriptions, navigation, look
	// The layout's view (VD: main values, tabStyle, sizes.tablet / sizes.phone), the person's own changes over it (VO: view, sizes) and
	// built-in phone values when the layout has none. Precedence of a value: own (this size) > own (all sizes) > layout (this size) >
	// layout (all sizes) > defaults; the style of a tab sits between layout (this size) and layout (all sizes) – tabs / sidebar only.
	var VS = D.view || {};
	var DEF = VS.defaults || {};
	var SIZES = ['tablet', 'phone'];
	var ROOM = {large: true, cards: true, list: true, table: true};       // styles that show the description on the tile (Auto)
	function obj(x) { return x && typeof x === 'object' && !Array.isArray(x) ? Object.assign({}, x) : {}; }
	function normView(v) {
		v = obj(v);
		v.tabStyle = obj(v.tabStyle);
		var s = obj(v.sizes);
		v.sizes = {};
		SIZES.forEach(function (z) { if (Object.keys(obj(s[z])).length) v.sizes[z] = obj(s[z]); });
		return v;
	}
	function normOv(o) {
		if (!o || typeof o !== 'object') return null;
		var s = obj(o.sizes);
		return {view: obj(o.view), sizes: {tablet: obj(s.tablet), phone: obj(s.phone)}};
	}
	function pick(v) { var out = {}; Object.keys(DEF).forEach(function (k) { if (v && v[k] !== undefined) out[k] = v[k]; }); return out; }
	var VD = normView(VS.layout), VO = normOv(VS.overlay);
	var size = 'desktop';
	/** The layout's own values for a screen size; phones without any: list in one column, sidebar instead of tabs. */
	function layoutSize(z) {
		if (z === 'desktop') return {};
		var own = VD.sizes[z];
		if (own && Object.keys(own).length) return own;
		if (z !== 'phone') return {};
		var p = {style: 'list', listCols: '1'};
		if (VD.nav === 'tabs' || VD.nav === 'sidebar') p.nav = 'sidebar';
		return p;
	}
	function eff(z) {
		return Object.assign({}, DEF, pick(VD), layoutSize(z), VO ? VO.view : {}, VO && z !== 'desktop' ? VO.sizes[z] : {});
	}
	function styleFor(unit, z, v) {
		if (VO && z !== 'desktop' && VO.sizes[z].style) return VO.sizes[z].style;
		if (VO && VO.view.style) return VO.view.style;
		var ls = layoutSize(z);
		if (ls.style) return ls.style;
		if (unit && v && (v.nav === 'tabs' || v.nav === 'sidebar') && VD.tabStyle[unit]) return VD.tabStyle[unit];
		return VD.style || DEF.style;
	}

	// ---------------------------------------------------------------- tabs and sidebar
	var tabBtns = viewEl ? $$('[data-nu-tabbtn]', viewEl) : [], panes = viewEl ? $$('.nuHomePane', viewEl) : [];
	var sideItems = viewEl ? $$('[data-nu-side]', viewEl) : [], sideSel = viewEl ? $('.nuHomeSideSelect', viewEl) : null;
	var curUnit = (store('nunext.homeTab') || '').replace(/^nuHomeTab_/, ''), curGroup = sstore('nunext.homeSide') || '';
	function unitShown(p) { return !p.hidden; }
	function showUnit(id) {
		var p = panes.filter(function (x) { return x.getAttribute('data-nu-tab') === id && unitShown(x); })[0] || panes.filter(unitShown)[0] || panes[0];
		if (!p) return;
		curUnit = p.getAttribute('data-nu-tab');
		panes.forEach(function (x) { x.classList.toggle('nuHomeActive', x === p); });
		tabBtns.forEach(function (b) {
			var on = b.getAttribute('data-nu-tabbtn') === curUnit;
			b.classList.toggle('active', on);
			b.setAttribute('aria-selected', on ? 'true' : 'false');
			b.tabIndex = on ? 0 : -1;
		});
	}
	function groupShown(g) { return !g.hidden; }
	function showSide(id) {
		var all = $$('.nuHomeGroup', viewEl);
		var g = all.filter(function (x) { return x.getAttribute('data-nu-group') === id && groupShown(x); })[0] || all.filter(groupShown)[0] || all[0];
		if (!g) return;
		curGroup = g.getAttribute('data-nu-group');
		all.forEach(function (x) { x.classList.toggle('nuHomeSideOn', x === g); });
		sideItems.forEach(function (b) {
			var on = b.getAttribute('data-nu-side') === curGroup;
			b.classList.toggle('active', on);
			if (on) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current');
		});
		if (sideSel) sideSel.value = curGroup;
	}
	/** The tab of the panel's "Only …": the open tab, or the tab of the group open in the sidebar. */
	function panelUnit() {
		var v = eff(size);
		if (v.nav === 'sidebar') { var b = sideItems.filter(function (x) { return x.getAttribute('data-nu-side') === curGroup; })[0]; return b ? b.getAttribute('data-nu-unit') : curUnit; }
		return curUnit;
	}
	function unitTitle(id) { var u = (VS.units || []).filter(function (x) { return x.id === id; })[0]; return u ? u.title : ''; }
	/** Favourites only: tabs and sidebar entries without a favourite are hidden. */
	function favTabs() {
		if (!viewEl) return;
		tabBtns.forEach(function (b) {
			var p = panes.filter(function (x) { return x.getAttribute('data-nu-tab') === b.getAttribute('data-nu-tabbtn'); })[0];
			b.parentNode.hidden = !!p && !unitShown(p);
		});
		sideItems.forEach(function (b) {
			var g = viewEl.querySelector('.nuHomeGroup[data-nu-group="' + b.getAttribute('data-nu-side') + '"]');
			b.hidden = !!g && !groupShown(g);
		});
		if (sideSel) Array.prototype.forEach.call(sideSel.options, function (o) {
			var g = viewEl.querySelector('.nuHomeGroup[data-nu-group="' + o.value + '"]');
			o.hidden = !!g && !groupShown(g);
		});
		showUnit(curUnit);
		showSide(curGroup);
	}
	tabBtns.forEach(function (b, i) {
		b.addEventListener('click', function () {
			showUnit(b.getAttribute('data-nu-tabbtn'));
			store('nunext.homeTab', 'nuHomeTab_' + curUnit);
			hideTip(true);
			applyView();
			H.emit('tab', curUnit);
		});
		b.addEventListener('keydown', function (e) {                 // arrow keys move along the tabs (ARIA tabs pattern)
			var vis = tabBtns.filter(function (x) { return !x.parentNode.hidden; }), j = vis.indexOf(b);
			var to = e.key === 'ArrowRight' ? vis[(j + 1) % vis.length] : e.key === 'ArrowLeft' ? vis[(j - 1 + vis.length) % vis.length] : e.key === 'Home' ? vis[0] : e.key === 'End' ? vis[vis.length - 1] : null;
			if (document.documentElement.dir === 'rtl' && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) to = vis[(j + (e.key === 'ArrowLeft' ? 1 : -1) + vis.length) % vis.length];
			if (!to) return;
			e.preventDefault();
			to.focus();
			to.click();
		});
		return i;
	});
	function sideGo(id) {
		showSide(id);
		sstore('nunext.homeSide', curGroup);
		hideTip(true);
		applyView();
		H.emit('tab', panelUnit());
	}
	sideItems.forEach(function (b) { b.addEventListener('click', function () { sideGo(b.getAttribute('data-nu-side')); }); });
	if (sideSel) sideSel.addEventListener('change', function () { sideGo(sideSel.value); });

	// ---------------------------------------------------------------- table style: header row with sorting (not saved)
	var sortBy = {};                                          // container id → [column, direction]
	function sortKey(w, col) {
		var a = w.querySelector('[data-nu-tile]');
		if (!a) return '';
		if (col === 'label') return (a.getAttribute('data-nu-label') || '').toLowerCase();
		if (col === 'group') return (w.closest('.nuHomeGroup') || {}).getAttribute ? w.closest('.nuHomeGroup').getAttribute('aria-label').toLowerCase() : '';
		var b = a.querySelector('.nuHomeBadge');
		return b ? '0' + b.textContent.toLowerCase() : '1';
	}
	function tableHeads() {
		$$('.nuHomeMain, .nuHomePane', viewEl).forEach(function (c) {
			var on = /\bnuHomeStyle-table\b/.test(c.className), head = $(':scope > .nuHomeTHead', c), wraps = $$('.nuHomeTileWrap', c);
			if (!on) {
				if (head) head.remove();
				wraps.forEach(function (w) { if (!w.closest('.nuHomeStyle-table')) w.style.order = ''; });   // not the rows of a table around it
				return;
			}
			var id = c.id || 'main', s = sortBy[id] || ['', 1];
			if (!head) {
				var th = function (col, cls, label) {
					return el('button', {type: 'button', 'class': cls, 'data-nu-sort': col, title: label, onclick: function () {
						var cur = sortBy[id] || ['', 1];
						sortBy[id] = [col, cur[0] === col ? -cur[1] : 1];
						tableHeads();
					}}, [label]);
				};
				head = el('div', {'class': 'nuHomeTHead'}, [el('span', {'aria-hidden': 'true'}), th('label', 'nuHomeThName', t('home_v_sort_name')),
					el('span', {'class': 'nuHomeThHint', text: t('home_v_col_desc')}), th('group', 'nuHomeThGroup', t('home_v_sort_group')), th('status', 'nuHomeThStatus', t('home_v_sort_status'))]);
				c.insertBefore(head, c.firstChild);
			}
			$$('[data-nu-sort]', head).forEach(function (b) {
				var on2 = b.getAttribute('data-nu-sort') === s[0];
				b.setAttribute('aria-pressed', on2 ? 'true' : 'false');
				var ic = $('i', b);
				if (ic) ic.remove();
				if (on2) b.appendChild(icon('bi-arrow-' + (s[1] > 0 ? 'down' : 'up') + ' ms-1'));
			});
			if (!s[0]) { wraps.forEach(function (w) { w.style.order = ''; }); return; }
			wraps.map(function (w, i) { return [sortKey(w, s[0]), i, w]; })
				.sort(function (x, y) { return (x[0] < y[0] ? -1 : x[0] > y[0] ? 1 : x[1] - y[1]) * (x[0] === y[0] ? 1 : s[1]); })
				.forEach(function (r, i) { r[2].style.order = String(i + 1); });
		});
	}

	// ---------------------------------------------------------------- recently used: drawn by the server, the side bar's list
	// ------------------------------------------------------------------ fold the rows Favourites / Recently used
	// remembered per device (localStorage nunext-home-strip-<fav|recent> = 'open' | 'folded'); without a choice: open, on phones
	// (< 576 px) Recently used starts folded. A folded heading shows the number of entries.
	function stripKey(st) { return 'nunext-home-strip-' + st.getAttribute('data-nu-strip'); }
	function stripFold(st, toggle) {
		var btn = $('.nuHomeStripToggle', st);
		if (!btn) return;
		var saved = null;
		saved = nuStore.get(stripKey(st));
		var folded = saved ? saved === 'folded' : (st.getAttribute('data-nu-strip') === 'recent' && window.matchMedia && window.matchMedia('(max-width: 575.98px)').matches);
		if (!toggle && stripAuto(st)) folded = true;              // Auto collapse: folded whenever the page opens
		if (toggle) {
			folded = !st.classList.contains('nuHomeStripFolded');
			nuStore.set(stripKey(st), folded ? 'folded' : 'open');
		}
		st.classList.toggle('nuHomeStripFolded', folded);
		document.documentElement.classList.remove('nuHomeFold-' + st.getAttribute('data-nu-strip'));   // set in <head> by nutheme.js
		btn.setAttribute('aria-expanded', folded ? 'false' : 'true');
		var cnt = $('.nuHomeStripCount', st);
		if (cnt) cnt.textContent = String(st.querySelectorAll('.nuHomeChip:not([hidden])').length);
		if (!btn.nuFoldBound) {
			btn.nuFoldBound = true;
			btn.addEventListener('click', function () { stripFold(st, true); });
			// Auto collapse: picking an entry of the row folds it again (a click that opens a new tab leaves the page open)
			st.addEventListener('click', function (e) {
				if (!stripAuto(st) || !e.target.closest || !e.target.closest('.nuHomeChip') || st.classList.contains('nuHomeStripFolded')) return;
				setTimeout(function () { stripFold(st, true); }, 0);
			});
		}
	}
	// Auto collapse per row and device: localStorage nunext-home-strip-auto-<fav|recent> = '1'
	function stripAutoKey(st) { return 'nunext-home-strip-auto-' + st.getAttribute('data-nu-strip'); }
	function stripAuto(st, set) {
		try {
			if (set !== undefined) { if (set) localStorage.setItem(stripAutoKey(st), '1'); else localStorage.removeItem(stripAutoKey(st)); }
			return localStorage.getItem(stripAutoKey(st)) === '1';
		} catch (e) { return false; }
	}

	// opening a tile counts as "used" (the search box's list of last opened entries)
	if (viewEl) viewEl.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('[data-nu-tile], [data-nu-chip]');
		var k = a && (a.getAttribute('data-nu-tile') || a.getAttribute('data-nu-chip'));
		if (k && window.nuPalette && window.nuPalette.remember) window.nuPalette.remember('t:' + k);
		// …and goes into "Recently used" of the user (side bar + this row): tiles that open no recorded page – reports, links, tools –
		// count under their own key; forms and pages are recorded again when they open (NuSidebar::recordTile)
		if (k && D.usedUrl && navigator.sendBeacon) {
			var fd = new FormData();
			fd.append('_csrf', D.csrf); fd.append('action', 'used'); fd.append('key', k);
			try { navigator.sendBeacon(D.usedUrl, fd); } catch (x) { /* only a convenience */ }
		}
	}, true);

	// ---------------------------------------------------------------- apply the view (idempotent: load, resize, tab, every panel change)
	var lastView = '';
	function applyView() {
		if (!viewEl) return;
		var v = eff(size), searching = viewEl.classList.contains('nuHomeSearching');
		var nav = searching && v.nav !== 'none' ? 'groups' : v.nav;
		var keep = viewEl.className.split(/\s+/).filter(function (c) { return c && !/^nuHome(Nav|Desc|Dens|Icn|ListCols)-|^nuHome(Gcol|NoBadges|NoActions|ListFull)$/.test(c); });
		keep.push('nuHomeNav-' + nav, 'nuHomeDesc-' + v.desc, 'nuHomeDens-' + v.density, 'nuHomeIcn-' + v.icon, 'nuHomeListCols-' + v.listCols);
		if (v.listWidth === 'full') keep.push('nuHomeListFull');
		if (v.groupColors) keep.push('nuHomeGcol');
		if (!v.badges) keep.push('nuHomeNoBadges');
		if (!v.actions) keep.push('nuHomeNoActions');
		viewEl.className = keep.join(' ');
		viewEl.style.setProperty('--nu-lines', String(+v.lines === 0 ? 99 : +v.lines));
		viewEl.setAttribute('data-nu-size', size);
		var tabbed = nav === 'tabs' || nav === 'sidebar', main = $('.nuHomeMain', viewEl);
		var setSt = function (e, st) { if (e) e.className = e.className.replace(/\s*\bnuHomeStyle-\w+/g, '') + (st ? ' nuHomeStyle-' + st : ''); };
		setSt(main, tabbed ? null : styleFor('', size, {nav: 'groups'}));
		panes.forEach(function (p) { setSt(p, tabbed ? styleFor(p.getAttribute('data-nu-tab'), size, v) : null); });
		var fs = $('[data-nu-strip="fav"]', viewEl);
		if (fs) fs.hidden = !v.favRow || !$('.nuHomeChip', fs);
		var rs = $('[data-nu-strip="recent"]', viewEl);
		if (rs) {
			// the first 8 show; "Without favourites" leaves out what the Favourites row already holds (only while that row shows)
			var noFav = !!v.recentNoFav && !!fs && !fs.hidden, shown = 0;
			Array.prototype.forEach.call(rs.querySelectorAll('.nuHomeChip'), function (c) {
				var on = shown < 8 && !(noFav && c.getAttribute('data-nu-fav') === '1');
				if (on) shown++;
				c.hidden = !on;
			});
			rs.hidden = !v.recentStrip || !shown;
		}
		[fs, rs].forEach(function (st) { if (st) stripFold(st); });
		favTabs();
		tableHeads();
		var now = JSON.stringify(v);
		if (now !== lastView) { lastView = now; H.emit('view', clone(v)); }
	}
	// screen sizes by the width of the start page (not the device): phone < 576, tablet < 992, else desktop
	function measure() {
		if (!wrapEl) return;
		var w = wrapEl.clientWidth, z = w < 576 ? 'phone' : w < 992 ? 'tablet' : 'desktop';
		if (z === size) return;
		size = z;
		hideTip(true);
		applyView();
		if (VP.open) drawPanel();
	}

	// ---------------------------------------------------------------- descriptions on hover / focus / long press: tooltip, hover card, ⓘ
	var tip = el('div', {'class': 'nuHomeTip', id: 'nuHomeTip', role: 'tooltip', hidden: true});
	document.body.appendChild(tip);
	var tipFor = null, showT = 0, hideT = 0, pressT = 0, suppress = false;
	function styleOf(a) {
		var c = a.closest('.nuHomePane[class*="nuHomeStyle-"], .nuHomeMain[class*="nuHomeStyle-"]');
		var m = c && c.className.match(/\bnuHomeStyle-(\w+)/);
		return m ? m[1] : 'large';
	}
	function cut(e) { return !!e && e.offsetParent !== null && (e.scrollWidth > e.clientWidth + 1 || e.scrollHeight > e.clientHeight + 1); }
	function hoverKind(a) {
		if (!a || !a.hasAttribute('data-nu-tile')) return null;
		var d = eff(size).desc, lab = a.querySelector('.nuHomeLabel'), hint = a.getAttribute('data-nu-desc') || '';
		var trunc = cut(lab) || cut(a.querySelector('.nuHomeHint'));
		if (d === 'tooltip') return 'tip';
		if (d === 'hovercard') return 'card';
		if (d === 'auto') return (!ROOM[styleOf(a)] && (hint || cut(lab))) || trunc ? 'tip' : null;
		if (d === 'inline') return trunc ? 'tip' : null;
		if (d === 'off') return cut(lab) ? 'name' : null;
		return null;
	}
	function tipBody(a, kind) {
		var w = box(a), label = a.getAttribute('data-nu-label') || '', hint = a.getAttribute('data-nu-desc') || '', b = a.querySelector('.nuHomeBadge');
		var badge = b && eff(size).badges ? el('span', {'class': b.className.replace('nuHomeBadge', '')}, [b.textContent]) : null;
		if (kind !== 'card') {
			return [el('b', {text: label}), kind === 'name' || !hint ? null : el('span', {text: hint}), badge ? el('span', {'class': 'nuHomeTipBadge'}, [badge]) : null];
		}
		var g = a.closest('.nuHomeGroup'), ic = a.querySelector('.nuHomeIcon');
		var icc = ic ? ic.cloneNode(true) : null;
		if (icc && ic.getAttribute('data-nu-color')) icc.style.setProperty('--nu-c', ic.getAttribute('data-nu-color'));
		var links = [];
		$$('.dropdown-menu .dropdown-item', w).forEach(function (it) {
			var ii = it.querySelector('.bi'), txt = it.textContent.trim(), ic = ((ii && ii.className.match(/\bbi-[a-z0-9-]+/)) || ['bi-arrow-return-right'])[0];
			if (it.tagName === 'A') links.push(el('a', {'class': 'nuHomeHcLink', href: it.getAttribute('href')}, [icon(ic), txt]));
			else links.push(el('button', {type: 'button', 'class': 'nuHomeHcLink', onclick: function () { hideTip(true); it.click(); }}, [icon(ic), txt]));
		});
		var add = $(':scope > a.nuHomeAction', w);
		return [el('div', {'class': 'nuHomeHc'}, [
			el('div', {'class': 'nuHomeHcHead'}, [icc, el('div', {}, [el('b', {text: label}), g ? el('span', {'class': 'nuHomeHcGroup', text: g.getAttribute('aria-label')}) : null])]),
			hint ? el('p', {text: hint}) : null,
			badge ? el('div', {'class': 'nuHomeHcBadge'}, [badge]) : null,
			links.length ? el('div', {'class': 'nuHomeHcLinks'}, links) : null,
			el('div', {'class': 'nuHomeHcFoot'}, [el('span', {}, [el('kbd', {text: 'Enter'}), ' ' + t('home_v_hc_open')]),
				add ? el('a', {'class': 'nuHomeHcLink', href: add.getAttribute('href')}, [icon('bi-plus-lg'), add.getAttribute('title') || '']) : null])
		])];
	}
	function placeTip(anchor) {
		var r = anchor.getBoundingClientRect(), tw = tip.offsetWidth, th = tip.offsetHeight, m = 8;
		var left = Math.min(Math.max(m, r.left + (tip.classList.contains('nuHomeTipTip') ? (r.width - tw) / 2 : 0)), window.innerWidth - tw - m);
		var top = r.bottom + 8, above = false;
		if (top + th > window.innerHeight - m && r.top - th - 8 > m) { top = r.top - th - 8; above = true; }
		tip.style.left = left + 'px';
		tip.style.top = top + 'px';
		tip.classList.toggle('nuHomeTipAbove', above);
	}
	function showTip(a, kind, anchor) {
		clearTimeout(hideT);
		if (!a || !kind) return;
		if (tipFor && tipFor !== a) tipFor.removeAttribute('aria-describedby');
		tipFor = a;
		tip.className = 'nuHomeTip ' + (kind === 'card' ? 'nuHomeTipCard' : 'nuHomeTipTip');
		tip.textContent = '';
		tipBody(a, kind).forEach(function (c) { if (c) tip.appendChild(c); });
		tip.hidden = false;
		a.setAttribute('aria-describedby', 'nuHomeTip');
		placeTip(anchor || a);
		requestAnimationFrame(function () { tip.classList.add('nuHomeTipIn'); });
	}
	function hideTip(now) {
		clearTimeout(showT);
		var done = function () { tip.classList.remove('nuHomeTipIn'); tip.hidden = true; if (tipFor) tipFor.removeAttribute('aria-describedby'); tipFor = null; };
		if (now) { done(); return; }
		hideT = setTimeout(done, tip.classList.contains('nuHomeTipCard') ? 160 : 0);
	}
	function tileOf(e) { return e.closest ? e.closest('[data-nu-tile]') : null; }
	// touch screens: no tooltip from the mouse events a tap fakes or from the focus a tap (or Back) leaves on a tile – a long press
	// opens the tile menu with the full description; the tooltip stays for the ⓘ and for a long press where there is no menu
	var touchAt = 0;
	function touchy() { return Date.now() - touchAt < 1500 || (typeof window.nuHasKeyboard === 'function' && !window.nuHasKeyboard()); }
	if (viewEl) {
		viewEl.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') touchAt = Date.now(); }, true);
		viewEl.addEventListener('mouseover', function (e) {
			if (Date.now() - touchAt < 1500) return;
			var info = e.target.closest && e.target.closest('[data-nu-descinfo]');
			if (info) { clearTimeout(showT); showTip(box(info).querySelector('[data-nu-tile]'), 'tip', info); return; }
			if (e.target.closest && e.target.closest('.nuHomeAction')) return;
			var a = tileOf(e.target);
			if (!a || a === tipFor) { if (a) clearTimeout(hideT); return; }
			var kind = hoverKind(a);
			clearTimeout(showT);
			if (!kind) { if (tipFor) hideTip(); return; }
			showT = setTimeout(function () { showTip(a, kind); }, tipFor ? 0 : +eff(size).delay);
		});
		viewEl.addEventListener('mouseout', function (e) {
			var a = e.target.closest && e.target.closest('[data-nu-tile], [data-nu-descinfo]');
			if (!a) return;
			if (e.relatedTarget && (a.contains(e.relatedTarget) || tip.contains(e.relatedTarget))) return;
			hideTip();
		});
		viewEl.addEventListener('focusin', function (e) {
			var info = e.target.closest && e.target.closest('[data-nu-descinfo]');
			var a = info ? box(info).querySelector('[data-nu-tile]') : tileOf(e.target);
			if (!a) return;
			if (!info && touchy()) return;
			var kind = info ? 'tip' : (hoverKind(a) || (eff(size).desc === 'info' ? 'tip' : null));
			if (kind) showTip(a, kind, info || a);
		});
		viewEl.addEventListener('focusout', function (e) { if (!(e.relatedTarget && tip.contains(e.relatedTarget))) hideTip(true); });
		viewEl.addEventListener('click', function (e) {
			if (suppress) { suppress = false; e.preventDefault(); e.stopImmediatePropagation(); return; }
			var info = e.target.closest && e.target.closest('[data-nu-descinfo]');
			if (info) { e.preventDefault(); clearTimeout(showT); showTip(box(info).querySelector('[data-nu-tile]'), 'tip', info); }   // touch: tap ⓘ; Esc / tap elsewhere closes
		}, true);
		// touch: a long press shows the description (hover card in that mode) and does not open the tile or the browser's link menu
		viewEl.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'touch') return;
			var a = tileOf(e.target) || (e.target.closest && e.target.closest('[data-nu-recent], .nuHomeStrip'));
			if (a && a.classList.contains('nuHomeStrip') && !ctxOk(a)) return;
			if (!a || (e.target.closest && e.target.closest('.nuHomeAction, [data-nu-descinfo], .nuHomeStripClear')) || (eff(size).desc === 'off' && !ctxOk(a))) return;
			var px = e.clientX, py = e.clientY;
			pressT = setTimeout(function () {
				suppress = true;
				if (ctxOk(a)) openCtx(a, px, py); else if (a.hasAttribute('data-nu-tile')) showTip(a, eff(size).desc === 'hovercard' ? 'card' : 'tip');
				if (navigator.vibrate) navigator.vibrate(10);
			}, 500);
		});
		['pointerup', 'pointercancel'].forEach(function (ev) { viewEl.addEventListener(ev, function () { clearTimeout(pressT); }); });
		viewEl.addEventListener('pointermove', function (e) { if (e.pointerType === 'touch' && Math.abs(e.movementX) + Math.abs(e.movementY) > 4) clearTimeout(pressT); });
		viewEl.addEventListener('contextmenu', function (e) {
			if (ctxMenu) { e.preventDefault(); return; }                    // the long press opened it already
			var c = e.target.closest && (e.target.closest('[data-nu-tile], [data-nu-chip], [data-nu-recent]') || e.target.closest('.nuHomeStrip'));
			if (c && ctxOk(c)) { e.preventDefault(); hideTip(true); openCtx(c, e.clientX, e.clientY); return; }
			if (suppress || tipFor) e.preventDefault();
		});
	}

	// ---------------------------------------------------------------- right-click / long press on a tile: the tile's name and
	// description and "Add to favourites" / "Remove from favourites" – the same POST as the ☆ of the side bar (?p=sidebar action fav),
	// then the page reloads. Only where the reader may change the favourites (D.favUrl) and not while customising. On a chip of the row
	// "Recently used": Remove from recently used (action forget) and Clear recently used (action clear).
	var ctxMenu = null;
	function ctxKey(node) { return node.getAttribute('data-nu-tile') || node.getAttribute('data-nu-chip') || node.getAttribute('data-nu-recent') || ''; }
	function ctxOk(node) {
		if (node && node.classList && node.classList.contains('nuHomeStrip')) return !document.body.classList.contains('nuHomeEditing') && !document.body.classList.contains('nuHomeMineOn');
		return !!(node && ctxKey(node) && (node.hasAttribute('data-nu-recent') ? D.usedUrl : D.favUrl) && !document.body.classList.contains('nuHomeEditing')
			&& !document.body.classList.contains('nuHomeMineOn'));
	}
	function closeCtx() { if (ctxMenu) { ctxMenu.remove(); ctxMenu = null; } }
	function ctxPost(url, data) {
		var fd = new FormData();
		fd.append('_csrf', D.csrf); fd.append('back', location.pathname + location.search);
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		var sq = document.getElementById('nuHomeSearch');
		if (sq && sq.value.trim()) { nuStore.session.set('nunext-home-q', sq.value); }
		// redirect manual: following it would load the start page once in the background – and use up a one-time message (Undo of Hide)
		fetch(url, {method: 'POST', body: fd, credentials: 'same-origin', redirect: 'manual'}).then(function () { location.reload(); }, function () { location.reload(); });
	}
	function ctxItem(iconCls, text, run) {
		var b = el('button', {type: 'button', 'class': 'dropdown-item', role: 'menuitem'}, [el('i', {'class': 'bi ' + iconCls + ' me-2', 'aria-hidden': 'true'}), text]);
		b.addEventListener('click', function () { closeCtx(); run(); });
		return b;
	}
	function openCtx(src, x, y) {
		closeCtx();
		var key = ctxKey(src), items = [], label, desc = '';
		var row = src.closest ? src.closest('.nuHomeStrip') : null;
		if (src === row) {                                   // the row itself (heading, gaps between the chips)
			label = t(row.getAttribute('data-nu-strip') === 'fav' ? 'home_v_fav_row' : 'home_v_recent_row');
			items = rowItems(row, false);
		} else if (src.hasAttribute('data-nu-recent')) {           // a chip of the row "Recently used" (the side bar's list)
			label = (src.querySelector('.nuHomeChipLabel') || src).textContent;
			// a recently used tile that sits on the start page can be added to / removed from the favourites here too
			if (D.favUrl && src.getAttribute('data-nu-canfav') === '1') {
				var rf = src.getAttribute('data-nu-fav') === '1';
				items.push(ctxItem(rf ? 'bi-star' : 'bi-star-fill text-warning', t(rf ? 'home_unfav' : 'home_fav_add'), function () { ctxPost(D.favUrl, {action: 'fav', key: key}); }));
			}
			items.push(ctxItem('bi-dash-circle', t('sb_recent_remove'), function () { ctxPost(D.usedUrl, {action: 'forget', key: key}); }));
			items.push(ctxItem('bi-x-circle', t('sb_recent_clear_menu'), function () { ctxPost(D.usedUrl, {action: 'clear'}); }));
		} else {
			var tile = viewEl.querySelector('[data-nu-tile="' + key.replace(/["\\]/g, '') + '"]') || src;
			var fav = tile.getAttribute('data-nu-fav') === '1' || src.hasAttribute('data-nu-chip');
			label = tile.getAttribute('data-nu-label') || key; desc = tile.getAttribute('data-nu-desc') || '';
			items.push(ctxItem(fav ? 'bi-star' : 'bi-star-fill text-warning', t(fav ? 'home_unfav' : 'home_fav_add'), function () { ctxPost(D.favUrl, {action: 'fav', key: key}); }));
			// a chip of the row Favourites: move it one place left / right (touch screens and keyboard – the mouse drags)
			var fi = favItemOf(src);
			if (fi) {
				if (fi.previousElementSibling) items.push(ctxItem('bi-arrow-left', t('home_fav_move_left'), function () { favMove(fi, -1); }));
				if (fi.nextElementSibling) items.push(ctxItem('bi-arrow-right', t('home_fav_move_right'), function () { favMove(fi, 1); }));
			}
			// Hide: admin start pages – in the layout (as Edit tiles and groups), user start pages – for me (as Personalise);
			// after the reload a message with Undo (pages/nuhome.php, NuSidebar::hideTile)
			if (D.hideMode) items.push(ctxItem('bi-eye-slash', t(D.hideMode === 'me' ? 'home_u_mine_hide' : 'home_ctx_hide'), function () { ctxPost(D.favUrl, {action: 'hide', key: key, label: label}); }));
		}
		var rowExtra = row && src !== row ? rowItems(row, true) : [];   // a chip of a row: the row's entries too, below a divider
		ctxMenu = el('div', {'class': 'dropdown-menu show nuHomeCtx', role: 'menu', 'aria-label': label},
			[el('div', {'class': 'nuHomeCtxHead'}, [el('div', {'class': 'fw-semibold', text: label})].concat(desc ? [el('div', {'class': 'small text-body-secondary', text: desc})] : [])),
				el('div', {'class': 'dropdown-divider'})].concat(items, rowExtra.length ? [el('div', {'class': 'dropdown-divider'})] : [], rowExtra));
		document.body.appendChild(ctxMenu);
		if (!x && !y) { var r = src.getBoundingClientRect(); x = r.left + 12; y = r.bottom - 4; }   // context-menu key
		ctxMenu.style.left = Math.max(4, Math.min(x, window.innerWidth - ctxMenu.offsetWidth - 4)) + 'px';
		ctxMenu.style.top = Math.max(4, Math.min(y, window.innerHeight - ctxMenu.offsetHeight - 4)) + 'px';
		items[0].focus({preventScroll: true});
	}
	document.addEventListener('pointerdown', function (e) { if (ctxMenu && !ctxMenu.contains(e.target)) closeCtx(); }, true);
	document.addEventListener('keydown', function (e) { if (ctxMenu && e.key === 'Escape') { e.stopPropagation(); closeCtx(); } }, true);
	window.addEventListener('resize', closeCtx);
	window.addEventListener('blur', closeCtx);
	tip.addEventListener('mouseover', function () { clearTimeout(hideT); });
	tip.addEventListener('mouseout', function (e) { if (!tip.contains(e.relatedTarget)) hideTip(); });
	document.addEventListener('pointerdown',
		function (e) { if (tipFor && !tip.contains(e.target) && !(e.target.closest && e.target.closest('[data-nu-descinfo]')) && tileOf(e.target) !== tipFor) hideTip(true); });
	window.addEventListener('scroll', function (e) { if (tipFor && !(e.target && e.target.nodeType === 1 && tip.contains(e.target))) hideTip(true); }, true);
	window.addEventListener('resize', function () { if (tipFor) hideTip(true); });

	// ---------------------------------------------------------------- the row Favourites: its order. The mouse drags a chip to its
	// place (the others make room while dragging; the click that ends a drag does not open the chip), touch screens use Move left /
	// Move right of the chip's menu, the keyboard Alt+← / Alt+→ on a chip. Saved at once: POST ?p=sidebar action fav_order (the side bar
	// shows the same order). Only where the reader may change the favourites (D.favUrl) and not while customising.
	// the click that ends a drag does not open the tile – only that one: when no click follows (the pointer ended elsewhere) the next real click must work
	function swallowClick() {
		var stop = function (ev) { ev.preventDefault(); ev.stopPropagation(); };
		window.addEventListener('click', stop, {capture: true, once: true});
		setTimeout(function () { window.removeEventListener('click', stop, true); }, 0);
	}
	var favRow = document.getElementById('nuHomeStripFav');
	function favItemOf(node) {
		if (!favRow || !node || !favRow.contains(node)) return null;
		var n = node;
		while (n && n.parentNode !== favRow) n = n.parentNode;
		return n;
	}
	function favKeyOf(item) {
		var c = item.hasAttribute('data-nu-chip') ? item : item.querySelector('[data-nu-chip]');
		return c ? c.getAttribute('data-nu-chip') : '';
	}
	function favCanOrder() { return !!(favRow && D.favUrl) && !document.body.classList.contains('nuHomeEditing') && !document.body.classList.contains('nuHomeMineOn'); }
	function favSave() {
		var keys = Array.prototype.map.call(favRow.children, favKeyOf).filter(Boolean);
		var fd = new FormData();
		fd.append('_csrf', D.csrf); fd.append('action', 'fav_order'); fd.append('keys', JSON.stringify(keys));
		NuUtil.post(D.favUrl, fd, {strict: true}).then(function (j) {
			if (!j || !j.ok) { toast((j && j.error) || t('sb_fav_not_possible'), false); setTimeout(function () { location.reload(); }, 1500); }
		}, function () { location.reload(); });
	}
	function favMove(item, dir) {
		var to = dir < 0 ? item.previousElementSibling : item.nextElementSibling;
		if (!to) return;
		favRow.insertBefore(item, dir < 0 ? to : to.nextElementSibling);
		var f = item.matches('a, button') ? item : item.querySelector('a, button');
		if (f) f.focus({preventScroll: true});
		favSave();
	}
	if (favRow) {
		var FD = null;
		favRow.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'mouse' || e.button !== 0 || !favCanOrder()) return;
			var it = favItemOf(e.target);
			if (it) FD = {item: it, x: e.clientX, y: e.clientY, on: false, id: e.pointerId};
		});
		favRow.addEventListener('pointermove', function (e) {
			if (!FD || e.pointerId !== FD.id) return;
			if (!FD.on) {
				if (Math.abs(e.clientX - FD.x) + Math.abs(e.clientY - FD.y) < 6) return;
				FD.on = true;
				FD.item.classList.add('nuHomeChipDragging');
				favRow.classList.add('nuHomeChipsDragging');
				document.documentElement.classList.add('nuHomeGrabbing');
				try { favRow.setPointerCapture(e.pointerId); } catch (x) { /* expected when the pointer is gone */ }
				hideTip(true);
			}
			e.preventDefault();
			Array.prototype.some.call(favRow.children, function (o) {
				if (o === FD.item) return false;
				var r = o.getBoundingClientRect();
				if (e.clientY < r.top || e.clientY > r.bottom || e.clientX < r.left || e.clientX > r.right) return false;
				var before = e.clientX < r.left + r.width / 2;
				if (before && o.previousElementSibling !== FD.item) favRow.insertBefore(FD.item, o);
				else if (!before && o.nextElementSibling !== FD.item) favRow.insertBefore(FD.item, o.nextElementSibling);
				return true;
			});
		});
		var favEnd = function (e) {
			if (!FD || e.pointerId !== FD.id) return;
			var was = FD.on, it = FD.item;
			FD = null;
			if (!was) return;
			it.classList.remove('nuHomeChipDragging');
			favRow.classList.remove('nuHomeChipsDragging');
			document.documentElement.classList.remove('nuHomeGrabbing');
			// the click that ends a drag does not open the chip
			swallowClick();
			favSave();
		};
		favRow.addEventListener('pointerup', favEnd);
		favRow.addEventListener('pointercancel', favEnd);
		favRow.addEventListener('dragstart', function (e) { if (favCanOrder()) e.preventDefault(); });   // links: no native drag
		favRow.addEventListener('keydown', function (e) {
			if (!e.altKey || e.ctrlKey || e.metaKey || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') || !favCanOrder()) return;
			var it = favItemOf(e.target);
			if (!it) return;
			e.preventDefault();
			var rtl = document.documentElement.dir === 'rtl';
			favMove(it, (e.key === 'ArrowLeft') !== rtl ? -1 : 1);
		});
	}

	// ---------------------------------------------------------------- rows Favourites / Recently used: right-click / long press
	// on a row → Edit favourites (edit mode / Personalise with the editor's favourites filter on) or Clear, and Hide this row = the
	// view key favRow / recentStrip off (as the switches of Appearance → On top of the page); a message says how to show it again.
	var favEditTo = document.getElementById('nuHomeMine') || document.getElementById('nuHomeCustomize');
	function rowItems(st, dup) {
		var kind = st.getAttribute('data-nu-strip'), items = [];
		if (kind === 'fav' && favEditTo) items.push(ctxItem('bi-pencil', t('home_fav_edit'), function () { editFavNext = true; favEditTo.click(); }));
		if (kind === 'recent' && D.usedUrl && !dup) items.push(ctxItem('bi-x-circle', t('sb_recent_clear_menu'), function () { ctxPost(D.usedUrl, {action: 'clear'}); }));
		if (!dup) {
			var on = stripAuto(st);
			var ab = ctxItem(on ? 'bi-check-square' : 'bi-square', t('home_row_autofold'), function () {
				var now = stripAuto(st, !on);
				if (now && !st.classList.contains('nuHomeStripFolded')) stripFold(st, true);
			});
			ab.setAttribute('role', 'menuitemcheckbox');
			ab.setAttribute('aria-checked', on ? 'true' : 'false');
			ab.title = t('home_row_autofold_tip');
			ab.classList.add('nuHomeAutoFold');
			items.push(ab);
		}
		items.push(ctxItem('bi-eye-slash', t('home_row_hide'), function () { hideRow(kind); }));
		return items;
	}
	function hideRow(kind) {
		var k = kind === 'fav' ? 'favRow' : 'recentStrip', name = t(kind === 'fav' ? 'home_v_fav_row' : 'home_v_recent_row');
		var tg = target(), b = bag(null), had = Object.prototype.hasOwnProperty.call(b, k), old = b[k];
		b[k] = false;
		applyView(); if (VP.open) drawPanel();
		saveView(tg);
		toast(tf('home_row_hidden', name, [t('home_customize'), t('home_c_tab_appearance'), name].join(' → ')), true, function () {
			var bb = bag(null);
			if (had) bb[k] = old; else delete bb[k];
			applyView(); if (VP.open) drawPanel();
			saveView(tg);
		});
	}

	// ================================================================ the View panel
	// Where a change goes: a personal layout → the layout; a shared / the built-in layout → the person's own view (overlay), for
	// "Start page layout" admins also the layout itself ("Everyone" – chosen anew each time the panel opens).
	var vp = document.getElementById('nuHomeViewPanel'), viewBtn = document.getElementById('nuHomeViewBtn');
	var VP = {open: false, everyone: false, scopeDev: 'all', scopeTab: 'all', more: false, snap: null, undone: false, saveT: 0, pend: false, tab: store('nunext-home-cust-tab') || 'appearance'};
	if (VP.tab === 'content') VP.tab = 'appearance';            // the content tab edits the page: never opened by itself
	var STYLES = ['large', 'cards', 'compact', 'list', 'launcher', 'panels', 'table'];
	var DESCS = [['auto', 'bi-magic'], ['inline', 'bi-text-paragraph'], ['tooltip', 'bi-chat-square-text'], ['hovercard', 'bi-window'], ['info', 'bi-info-circle'], ['off', 'bi-eye-slash']];
	var NAVS = ['groups', 'tabs', 'sidebar', 'none'];
	var KEYNAME = {style: 'home_v_style', listCols: 'home_v_list_cols', listWidth: 'home_v_list_width', desc: 'home_v_desc', lines: 'home_v_lines', delay: 'home_v_delay',
		nav: 'home_v_nav', density: 'home_v_density', icon: 'home_v_icons', groupColors: 'home_v_group_colors', favRow: 'home_v_fav_row',
			recentStrip: 'home_v_recent_row', recentNoFav: 'home_v_recent_nofav',
		badges: 'home_v_badges', actions: 'home_v_actions'};
	function sizeName(z) { return t('home_v_size_' + z); }
	// user start pages: the editor of an access level's page (scope level) changes that page; users keep their own view
	function target() { return VS.scope === 'user' || VS.scope === 'level' ? 'layout' : (VS.editable && VP.everyone ? 'layout' : 'me'); }
	function bag(z) {
		if (target() === 'layout') {
			if (!z) return VD;
			if (!VD.sizes[z] || !Object.keys(VD.sizes[z]).length) VD.sizes[z] = Object.assign({}, layoutSize(z));   // phone: the built-in values become own ones
			return VD.sizes[z];
		}
		VO = VO || {view: {}, sizes: {tablet: {}, phone: {}}};
		return z ? VO.sizes[z] : VO.view;
	}
	function setOpt(k, val) {
		if (VP.scopeDev === 'this' && size !== 'desktop') { bag(size)[k] = val; viewChanged(); return; }
		var before = {};
		if (VP.scopeDev === 'this') SIZES.forEach(function (z) { before[z] = eff(z)[k]; });   // only the desktop: tablet and phone keep what they show
		bag(null)[k] = val;
		if (VP.scopeDev === 'this') SIZES.forEach(function (z) { if (eff(z)[k] !== before[z]) bag(z)[k] = before[z]; });
		else if (size !== 'desktop') delete bag(size)[k];                                    // all sizes: this size follows again
		viewChanged();
	}
	function setStyle(val) {
		var v = eff(size), tabbed = v.nav === 'tabs' || v.nav === 'sidebar';
		if (VP.scopeDev === 'this' && size !== 'desktop') { setOpt('style', val); return; }
		if (tabbed && target() === 'layout') {
			if (VP.scopeTab === 'this') { VD.tabStyle[panelUnit()] = val; viewChanged(); return; }
			VD.tabStyle = {};
		}
		setOpt('style', val);
	}
	function ownKeys(z) {
		if (z === 'desktop') return [];
		var k = Object.keys(target() === 'layout' ? (VD.sizes[z] || {}) : {}).concat(VO ? Object.keys(VO.sizes[z]) : []);
		return k.filter(function (x, i) { return k.indexOf(x) === i && KEYNAME[x]; });
	}
	function ovCount() { return VO ? Object.keys(VO.view).length + Object.keys(VO.sizes.tablet).length + Object.keys(VO.sizes.phone).length : 0; }
	function viewChanged() {
		applyView();
		drawPanel();
		clearTimeout(VP.saveT);
		var tg = target();
		VP.pend = true;
		VP.saveT = setTimeout(function () { VP.pend = false; saveView(tg); }, 400);
	}
	function saveView(tg) {
		var body = tg === 'layout' ? {action: 'view_layout', view: VD} : {action: 'view_me', view: VO ? VO.view : {}, sizes: VO ? VO.sizes : {}};
		return post(body).then(function (j) {
			if (!j.ok) { toast(j.message || t('home_saved_err'), false); return false; }
			if (tg === 'me') VO = normOv(j.overlay);
			else if (j.view) D.layout.view = j.view;
			var s = vp && $('.nuHomeVpSaved', vp);
			if (s) { s.classList.add('nuHomeVpShow'); setTimeout(function () { s.classList.remove('nuHomeVpShow'); }, 1600); }
			if (tg === 'layout' && VS.scope !== 'user' && VS.scope !== 'level' && !VP.undone) {       // "for everyone": once per opening, with Undo
				VP.undone = true;
				var snap = VP.snap;
				toast(t('home_v_saved_everyone'), true, function () { VD = normView(snap); applyView(); drawPanel(); saveView('layout'); });
			}
		}).catch(function (e) { toast(t('home_saved_err') + ' ' + e.message, false); return false; });
	}
	// the two links of "Only me": first a dialog that says what happens (the page's #nuConfirm of core/nulayout.php)
	function ask(title, text, okLabel, okClass, run) {
		var m = document.getElementById('nuConfirm');
		if (!m) { if (window.confirm(title + '\n\n' + text)) run(); return; }
		var ok = m.querySelector('.js-confirm-ok'), ttl = document.getElementById('nuConfirmTitle'), body = m.querySelector('.js-confirm-text');
		var oldTitle = ttl.textContent, oldOk = ok.textContent, oldCls = ok.className;
		ttl.textContent = title; body.textContent = text; ok.textContent = okLabel; ok.className = okClass + ' js-confirm-ok';
		var go = false, inst = nuBs.modal(m);
		var onOk = function () { go = true; inst.hide(); };
		ok.addEventListener('click', onOk);
		m.addEventListener('hidden.bs.modal', function done() {
			m.removeEventListener('hidden.bs.modal', done); ok.removeEventListener('click', onOk);
			ttl.textContent = oldTitle; ok.textContent = oldOk; ok.className = oldCls;
			if (go) run();
		});
		inst.show();
	}
	function askMakeLayout() { ask(t('home_v_make_layout_title'), tf('home_v_make_layout_text', VS.name), t('home_v_make_layout_ok'), 'btn btn-primary', makeLayoutView); }
	function askClearMine() { ask(t('home_v_undo_mine_title'), t('home_v_undo_mine_text'), t('home_v_undo_mine_ok'), 'btn btn-danger', clearMine); }
	function clearMine() {
		VO = null;
		applyView(); drawPanel();
		post({action: 'view_me_clear'}).then(function (j) { if (!j.ok) toast(j.message || t('home_saved_err'), false); });
	}
	function openPanel(tab) {
		if (!vp) return;
		if (tab) VP.tab = tab;                                      // V: Appearance
		VP.open = true; VP.everyone = false; VP.scopeDev = 'all'; VP.scopeTab = 'all'; VP.snap = clone(VD); VP.undone = false;
		vp.hidden = false;
		document.body.classList.add('nuHomeVpOpen');
		if (viewBtn) viewBtn.setAttribute('aria-expanded', 'true');
		drawPanel();
		var h = $('#nuHomeVpTitle', vp);
		if (h) h.focus();
		setTimeout(measure, 250);                                   // the page got narrower (drawer)
	}
	function closePanel(force) {
		if (!vp || !VP.open) return;
		var m = cmode();
		if (force !== true && m && m.active()) { leaveContent(m, function () { closePanel(true); }); return; }
		VP.open = false; VP.confirm = null;
		if (VP.tab === 'content') VP.tab = store('nunext-home-cust-tab') || 'appearance';   // Content again only when chosen
		vp.hidden = true;
		document.body.classList.remove('nuHomeVpOpen');
		if (viewBtn) { viewBtn.setAttribute('aria-expanded', 'false'); viewBtn.focus(); }
		setTimeout(measure, 250);
	}
	if (viewBtn) viewBtn.addEventListener('click', function () { if (VP.open) closePanel(); else openPanel(); });   // the last tab used
	document.addEventListener('keydown', function (e) {
		if (e.ctrlKey || e.metaKey || e.altKey || typing() || document.body.classList.contains('nuHomeEditing') || $('.modal.show')) return;
		if ((e.key === 'v' || e.key === 'V') && viewBtn) { e.preventDefault(); if (VP.open) closePanel(); else openPanel('appearance'); }
		else if (e.key === 'Escape') { if (tipFor) hideTip(true); else if (VP.open) closePanel(); }
	});
	if (vp) vp.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !typing()) { e.stopPropagation(); closePanel(); } });

	// ---------------------------------------------------------------- drawing the panel (again after every change; focus is kept)
	function R(x, y, w, h, rx, o) { return '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" rx="' + (rx || 1) + '" opacity="' + (o || 1) + '"/>'; }
	function card(x, y, w, h) { return '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" rx="2" class="nuHomeThCard"/>'; }
	var THUMB = {
		large: [4,
			32].map(function (x) { return [4,
				22].map(function (y) { return card(x, y, 24, 14) + R(x + 3, y + 4, 6, 6, 1.5, 0.55) + R(x + 11, y + 4.5, 10, 2) + R(x + 11, y + 8.5, 8, 1.5, 1, 0.4); }).join(''); }).join(''),
		cards: [4, 22.5,
			41].map(function (x) { return card(x, 5, 15, 30) + R(x + 2.5, 8, 6, 6, 1.5, 0.55) + R(x + 2.5, 18, 9, 2) + R(x + 2.5, 22, 10, 1.5, 1, 0.4) + R(x + 2.5, 25.5, 7, 1.5, 1, 0.4); }).join(''),
		compact: [5, 14, 23,
			32].map(function (y) { return [4, 23, 42].map(function (x) { return card(x, y, 15, 6.5) + R(x + 1.5, y + 1.5, 3.5, 3.5, 1, 0.55) + R(x + 6.5, y + 2.5, 6, 1.5); }).join(''); }).join(''),
		list: card(10, 4, 40, 32) + [7, 15, 23, 30].map(function (y) { return R(13, y, 4.5, 4.5, 1, 0.55) + R(20, y + 0.4, 14, 1.8) + R(20, y + 3.2, 20, 1.2, 1, 0.4); }).join(''),
		launcher: [6, 23].map(function (y) { return [6, 19, 32, 45].map(function (x) { return R(x, y, 9, 9, 2.5, 0.6) + R(x + 1, y + 11, 7, 1.5, 1, 0.45); }).join(''); }).join(''),
		panels: card(4, 4, 25, 32) + R(7, 7, 12, 2.2) + [13, 18, 23, 28].map(function (y) { return R(7, y, 3, 3, 0.8, 0.5) + R(12, y + 0.7, 12, 1.5, 1, 0.5); }).join('')
			+ card(31, 4, 25, 20) + R(34, 7, 10, 2.2) + [13, 18].map(function (y) { return R(34, y, 3, 3, 0.8, 0.5) + R(39, y + 0.7, 12, 1.5, 1, 0.5); }).join(''),
		table: card(4, 4, 52, 32) + R(7, 7, 46, 2, 0.5, 0.35) + [12, 17, 22, 27,
			32].map(function (y) { return R(7, y, 3, 3, 0.8, 0.55) + R(12, y + 0.7, 9, 1.5) + R(24, y + 0.7, 16, 1.5, 1, 0.4) + R(44, y + 0.5, 8, 2, 1, 0.3); }).join(''),
		groups: R(4, 4, 14, 1.8, 0.5, 0.5) + [4, 22, 40].map(function (x) { return card(x, 8, 16, 9); }).join('') + R(4, 22, 14, 1.8, 0.5, 0.5) + [4,
			22].map(function (x) { return card(x, 26, 16, 9); }).join(''),
		tabs: R(4, 4, 12, 3, 0.8) + R(18, 4, 12, 3, 0.8, 0.35) + R(4, 8.5, 52, 0.8, 0.3, 0.3) + [4, 22,
			40].map(function (x) { return card(x, 13, 16, 9); }).join('') + [4, 22].map(function (x) { return card(x, 25, 16, 9); }).join(''),
		sidebar: R(4, 5, 13, 3, 0.8, 0.55) + R(4, 11, 13, 2, 0.8, 0.3) + R(4, 16, 13, 2, 0.8, 0.3) + R(4, 21, 13, 2, 0.8, 0.3) + R(4, 26, 13, 2, 0.8,
			0.3) + [21, 39].map(function (x) { return card(x, 5, 16, 13); }).join('') + card(21, 21, 16, 13),
		none: [4, 22, 40].map(function (x) { return [5, 17, 29].map(function (y) { return card(x, y, 16, 8); }).join(''); }).join('')
	};
	function thumb(id) {
		var s = el('span', {'aria-hidden': 'true'});
		s.innerHTML = '<svg class="nuHomeTh" viewBox="0 0 60 40" focusable="false">' + THUMB[id] + '</svg>';   // our own fixed drawing, no data
		return s.firstChild;
	}
	/** Segmented buttons: items [value, label, icon]; fn(value). */
	function seg(id, items, cur, fn, cls) {
		return el('div', {'class': 'nuHomeSeg' + (cls ? ' ' + cls : ''), role: 'group'}, items.map(function (it) {
			var on = String(cur) === String(it[0]);
			return el('button', {type: 'button', 'data-f': id + ':' + it[0], 'aria-pressed': on ? 'true' : 'false', title: it[3] || null, onclick: function () { if (!on) fn(it[0]); }},
				[it[2] ? icon(it[2]) : null, it[1]]);
		}));
	}
	function sw(id, label, on, hint, fn) {
		var inp = el('input', {'class': 'form-check-input', type: 'checkbox', role: 'switch', id: 'nuHomeVp_' + id, 'data-f': 'sw:' + id, checked: on ? 'checked' : null});
		inp.addEventListener('change', function () { fn(inp.checked); });
		return el('label', {'class': 'nuHomeVpSw form-switch', 'for': 'nuHomeVp_' + id}, [el('span', {}, [el('b', {text: label}), hint ? el('small', {text: hint}) : null]), inp]);
	}
	function ownDot(k) { return ownKeys(size).indexOf(k) >= 0 ? el('span', {'class': 'nuHomeVpOwn', title: tf('home_v_own_one', sizeName(size))}, [sizeName(size)]) : null; }
	function lbl(key, k) { return el('div', {'class': 'nuHomeVpLbl'}, [t(key), k ? ownDot(k) : null]); }
	function note(kids, warn) { return el('p', {'class': 'nuHomeVpNote' + (warn ? ' nuHomeVpWarn' : '')}, kids); }
	function link(text, fn, f) { return el('button', {type: 'button', 'class': 'nuHomeVpLink', 'data-f': f || null, onclick: fn}, [text]); }

	// Customise panel: the sections drawPanel() puts together
	// layout: the saved layouts, Save as, ⋯ (name / visibility, delete, default for everyone); where changes go – into secs (Appearance) / lays
	function panelLayout(secs, lays) {
		var sel = el('select', {'class': 'form-select form-select-sm', id: 'nuHomeVpLayout', 'data-f': 'layout'});
		var groupsOf = {shared: el('optgroup', {label: t('home_layout_scope_shared')}), user: el('optgroup', {label: t('home_v_personal')})};
		(VS.layouts || []).forEach(function (l) {
			var o = el('option', {value: l.id, text: l.name + (l.isDefault ? ' (' + t('home_v_default') + ')' : '')});
			if (l.id === VS.id) o.selected = true;
			(l.scope === 'user' ? groupsOf.user : groupsOf.shared).appendChild(o);
		});
		[groupsOf.shared, groupsOf.user].forEach(function (g) { if (g.children.length) sel.appendChild(g); });
		sel.addEventListener('change', function () { layoutPost({action: 'layout_select', id: sel.value}); });
		var more = [];
		if (VS.canMeta) more.push(['meta', 'bi-pencil-square', t('home_layout_meta')]);
		if (VS.canDefault) more.push(['default', 'bi-pin-angle', t('home_layout_make_default')]);
		if (VS.canDelete) more.push(['delete', 'bi-trash', t('home_layout_delete')]);
		var moreBox = more.length ? el('div', {'class': 'dropdown'}, [
			el('button',
				{type: 'button', 'class': 'btn btn-sm btn-outline-secondary', 'data-bs-toggle': 'dropdown', 'aria-expanded': 'false', title: t('home_v_more'), 'aria-label': t('home_v_more'), 'data-f': 'more'},
				[icon('bi-three-dots')]),
			el('ul', {'class': 'dropdown-menu dropdown-menu-end shadow-sm'}, more.map(function (m) {
				return el('li', {}, [el('button', {type: 'button', 'class': 'dropdown-item' + (m[0] === 'delete' ? ' text-danger' : ''), onclick: function () {
					if (m[0] === 'meta') layoutDialog('meta');
					else if (m[0] === 'delete') { if (window.confirm(t('home_layout_delete_confirm'))) layoutPost({action: 'layout_delete'}); }
					else layoutPost({action: 'layout_default'});
				}}, [icon(m[1] + ' me-2'), m[2]])]);
			}))]) : null;
		var store2 = [], sc = VS.scope;
		if (D.mode && D.mode !== 'admin') {                         // user start pages: one layout – no choice, no Save as
			secs.push(el('section', {'class': 'nuHomeVpSec'}, [lbl('home_v_layout'), el('p', {'class': 'nuHomeVpStore'}, D.mode === 'level'
				? [icon('bi-people'), el('span', {text: tf('home_u_store_level', VS.name)})]
				: [icon('bi-person'), el('span', {text: t('home_u_store_user') + ' '})].concat(ovCount() ? [link(tf('home_v_undo_mine', ovCount()), askClearMine, 'undomine')] : []))]));
		} else {
			if (sc === 'user') store2.push(el('span', {text: t('home_v_store_personal')}));
			else if (!VS.editable) {
				store2.push(el('span', {text: t('home_v_store_shared_user') + ' '}));
				if (ovCount()) store2.push(link(tf('home_v_undo_mine', ovCount()), askClearMine, 'undomine'));
			} else store2.push(el('span', {text: tf('home_v_store_shared_admin', VS.name)}));
			var layoutSec = [lbl('home_v_layout'), el('div', {'class': 'nuHomeVpRow'}, [el('label', {'class': 'visually-hidden', 'for': 'nuHomeVpLayout', text: t('home_v_layout')}), sel,
				el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', title: t('home_layout_saveas'), 'aria-label': t('home_layout_saveas'), 'data-f': 'saveas', onclick: function () { layoutDialog('saveas'); }}, [icon('bi-plus-lg')]), moreBox]),
				el('p', {'class': 'nuHomeVpStore'}, [icon(sc === 'user' ? 'bi-person' : 'bi-people')].concat(store2))];
			lays.push(el('section', {'class': 'nuHomeVpSec'}, layoutSec));
			if (sc !== 'user' && VS.editable) {                         // admins of shared layouts: only me (default) or everyone using it – on Appearance
				var tgt = [el('div', {'class': 'nuHomeVpTarget'}, [el('span', {text: t('home_v_applies_to')}),
					seg('target', [['me', t('home_v_only_me')], ['all', tf('home_v_everyone', VS.name)]], VP.everyone ? 'all' : 'me', function (x) { VP.everyone = x === 'all'; drawPanel(); }, 'nuHomeSeg2')])];
				if (VP.everyone) tgt.push(note([icon('bi-exclamation-triangle'), tf('home_v_everyone_note', VS.name)], true));
				else if (ovCount()) tgt.push(note([(ovCount() === 1 ? t('home_v_mine_count_one') : tf('home_v_mine_count', ovCount())) + ' ',
					link(t('home_v_make_layout'), askMakeLayout, 'mklayout'), ' · ', link(tf('home_v_undo_mine', ovCount()), askClearMine, 'undomine')]));
				secs.push(el('section', {'class': 'nuHomeVpSec'}, tgt));
			} else if (sc !== 'user' && ovCount()) secs.push(el('section', {'class': 'nuHomeVpSec'}, [note([link(tf('home_v_undo_mine', ovCount()), askClearMine, 'undomine')])]));
		}
	}

	// settings for: all screen sizes / only this one
	function panelScope() {
		var own = ownKeys(size), dev = {desktop: 'bi-display', tablet: 'bi-tablet', phone: 'bi-phone'}[size];
		var scope = [lbl('home_v_settings_for'), seg('scopeDev', [['all', t('home_v_all_sizes'), 'bi-aspect-ratio'], ['this', tf('home_v_only_size', sizeName(size)), dev]], VP.scopeDev,
			function (x) { VP.scopeDev = x; drawPanel(); }, 'nuHomeSeg2')];
		if (own.length) scope.push(note([icon(dev), tf('home_v_own_settings', sizeName(size), own.map(function (k) { return t(KEYNAME[k]); }).join(', ')) + ' ',
			link(t('home_v_same_all_sizes'), function () {
				if (target() === 'layout') delete VD.sizes[size];
				if (VO) VO.sizes[size] = {};
				VP.scopeDev = 'all';
				viewChanged();
			}, 'sameall')]));
		else if (VP.scopeDev === 'this') scope.push(note([tf('home_v_only_size_note', sizeName(size))]));
		return el('section', {'class': 'nuHomeVpSec'}, scope);
	}

	// tile style (per tab when the layout is the target)
	function panelStyle(v, st, tabbed, unit, tg) {
		var stl = [lbl('home_v_style', 'style'), el('div', {'class': 'nuHomeVpPick', role: 'group', 'aria-label': t('home_v_style')}, STYLES.map(function (s) {
			return el('button', {type: 'button', 'data-f': 'style:' + s, 'aria-pressed': st === s ? 'true' : 'false', title: t('home_v_style_' + s + '_hint'), onclick: function () { setStyle(s); }},
				[thumb(s), el('span', {text: t('home_v_style_' + s)})]);
		})), el('p', {'class': 'nuHomeVpHelp', text: t('home_v_style_' + st + '_hint')})];
		if (st === 'list') {
			stl.push(el('div', {'class': 'nuHomeVpSub'},
				[el('span', {text: t('home_v_list_cols')}), seg('listCols', [['1', '1'], ['2', '2'], ['3', '3'], ['4', '4'], ['auto', t('home_v_auto')]], v.listCols, function (x) { setOpt('listCols', x); })]));
			if (v.listCols === '1') stl.push(el('div', {'class': 'nuHomeVpSub'},
				[el('span', {text: t('home_v_list_width')}), seg('listWidth', [['readable', t('home_v_readable')], ['full', t('home_v_full')]], v.listWidth, function (x) { setOpt('listWidth', x); })]));
		}
		if (tabbed && VP.scopeDev === 'all' && (VS.units || []).length > 1) {
			var tabOwn = (VS.units || []).filter(function (u) { return VD.tabStyle[u.id]; });
			if (tg === 'layout') {
				stl.push(el('div', {'class': 'nuHomeVpSub nuHomeVpTabScope'}, [el('span', {text: t('home_v_use_for')}),
					seg('scopeTab', [['all', t('home_v_all_tabs')], ['this', tf('home_v_only_tab', unitTitle(unit)), null, unitTitle(unit)]], VP.scopeTab, function (x) { VP.scopeTab = x; drawPanel(); })]));
				if (tabOwn.length) stl.push(note([icon('bi-layout-three-columns'), tabOwn.map(function (u) { return '“' + u.title + '”: ' + t('home_v_style_' + VD.tabStyle[u.id]); }).join(' · ') + ' ',
					link(t('home_v_same_all_tabs'), function () { VD.tabStyle = {}; VP.scopeTab = 'all'; viewChanged(); }, 'samealltabs')]));
			} else if (tabOwn.length) stl.push(note([t('home_v_tab_owner')]));
		}
		var sizeStyle = (VO && VO.sizes[size] && VO.sizes[size].style) || (size !== 'desktop' && layoutSize(size).style);
		if (sizeStyle && tabbed && size !== 'desktop') stl.push(note([icon('bi-exclamation-circle'), tf('home_v_size_beats_tab', sizeName(size), t('home_v_style_' + sizeStyle))], true));
		return el('section', {'class': 'nuHomeVpSec'}, stl);
	}

	// descriptions
	function panelDesc(v) {
		var ds = [lbl('home_v_desc', 'desc'),
			seg('desc', DESCS.map(function (d) { return [d[0], t('home_v_desc_' + d[0]), d[1], t('home_v_desc_' + d[0] + '_hint')]; }), v.desc, function (x) { setOpt('desc', x); }, 'nuHomeSeg3'),
			el('p', {'class': 'nuHomeVpHelp', text: t('home_v_desc_' + v.desc + '_hint')})];
		if (v.desc !== 'off'
			&& v.desc !== 'info') ds.push(el('div', {'class': 'nuHomeVpSub'},
				[el('span', {text: t('home_v_lines')}), seg('lines', [[1, '1'], [2, '2'], [3, '3'], [0, t('home_v_all')]], v.lines, function (x) { setOpt('lines', +x); })]));
		if (['auto', 'tooltip', 'hovercard'].indexOf(v.desc) >= 0) ds.push(el('div', {'class': 'nuHomeVpSub'}, [el('span', {text: t('home_v_delay')}),
			seg('delay', [[0, t('home_v_delay_none')], [300, t('home_v_delay_short')], [800, t('home_v_delay_long')]], v.delay, function (x) { setOpt('delay', +x); })]));
		return el('section', {'class': 'nuHomeVpSec'}, ds);
	}

	// navigation
	function panelNav(v) {
		return el('section', {'class': 'nuHomeVpSec'}, [lbl('home_v_nav', 'nav'), el('div', {'class': 'nuHomeVpPick', role: 'group', 'aria-label': t('home_v_nav')}, NAVS.map(function (n) {
			return el('button',
				{type: 'button', 'data-f': 'nav:' + n, 'aria-pressed': v.nav === n ? 'true' : 'false', title: t('home_v_nav_' + n + '_hint'), onclick: function () { if (v.nav !== n) setOpt('nav', n); }},
				[thumb(n), el('span', {text: t('home_v_nav_' + n)})]);
		})), el('p', {'class': 'nuHomeVpHelp', text: t('home_v_nav_' + v.nav + '_hint')})]);
	}

	// on top of the page
	function panelOnTop(v) {
		return el('section', {'class': 'nuHomeVpSec'}, [lbl('home_v_on_top'),
			sw('favRow', t('home_v_fav_row'), v.favRow, t('home_v_fav_row_hint'), function (x) { setOpt('favRow', x); }),
			sw('recentStrip', t('home_v_recent_row'), v.recentStrip, t('home_v_recent_row_hint'), function (x) { setOpt('recentStrip', x); }),
			(function () {                                             // (mockup A): belongs to Recently used, off while it cannot do anything
				var x = sw('recentNoFav', t('home_v_recent_nofav'), v.recentNoFav, '', function (on) { setOpt('recentNoFav', on); });
				x.classList.add('nuHomeVpSub');
				// the explanation behind an (i) – as a line it made the panel scroll sideways; a click on it does not flip the switch
				var tip = el('span', {'class': 'nuInfoTip ms-1', tabindex: '0', role: 'img', 'data-bs-toggle': 'tooltip', 'data-bs-custom-class': 'nuTipWide',
					'data-bs-trigger': 'hover focus click', title: t('home_v_recent_nofav_hint'), 'aria-label': t('home_v_recent_nofav_hint')}, [icon('bi-info-circle')]);
				tip.addEventListener('click', function (e) { e.preventDefault(); });
				x.querySelector('b').appendChild(tip);
				if (window.nuBs && nuBs.ready()) nuBs.tooltip(tip);
				if (!v.favRow || !v.recentStrip) { x.classList.add('nuHomeVpOff'); x.querySelector('input').disabled = true; }
				return x;
			})()]);
	}

		// this device (was in the user menu in): page width of this browser – localStorage nunext-page-width, applied at
		// once by nutheme.js's nuPageWidthApply(); "Default" = Settings → Look. Not on phones (the pages are narrower anyway)
	function panelPageWidth() {
			var PW = D.pageWidth, cur = '';
			try { cur = localStorage.getItem('nunext-page-width') || ''; } catch (e) { /* none */ }
			var custom = /^\d+$/.test(cur);
			var store = function (val) {
				try { if (val) localStorage.setItem('nunext-page-width', val); else localStorage.removeItem('nunext-page-width'); } catch (e) { /* storage blocked */ }
				window.nuPageWidthApply();
				window.dispatchEvent(new Event('resize'));
			};
			var px = el('input', {type: 'number', 'class': 'form-control form-control-sm nuHomeVpPx', id: 'nuHomeVpPwPx', min: String(PW.min), max: String(PW.max), step: '10',
				'aria-label': t('pgw_px_label'), placeholder: 'px', value: custom ? cur : null});
			px.hidden = !custom;
			var commit = function () {
				var n = Math.round(+px.value || 0);
				if (!n) return;
				n = Math.max(PW.min, Math.min(PW.max, n)); px.value = String(n);
				store(String(n));
			};
			px.addEventListener('change', commit);
			px.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); commit(); } });
			var opts = [['', t('pgw_default').replace('%s', PW.defLabel)], ['standard', t('pgw_standard')], ['wide', t('pgw_wide')], ['full', t('pgw_full')], ['custom', t('pgw_custom')]];
			var sel = el('select', {'class': 'form-select form-select-sm', id: 'nuHomeVpPw', 'aria-label': t('pgw_title')}, opts.map(function (o) {
				return el('option', {value: o[0], selected: (custom ? 'custom' : cur) === o[0] ? 'selected' : null, text: o[1]});
			}));
			sel.addEventListener('change', function () {
				if (sel.value === 'custom') {
					px.hidden = false;
					if (!px.value) px.value = String(Math.max(PW.min, Math.min(PW.max, Math.round(window.innerWidth / 10) * 10)));
					store(px.value); px.focus();
				} else { px.hidden = true; store(sel.value); }
			});
			return el('section', {'class': 'nuHomeVpSec', 'data-f': 'pagewidth'}, [lbl('pgw_device_sec'),
				el('div', {'class': 'nuHomeVpSub nuHomeVpPwRow'}, [el('span', {text: t('pgw_title')}), el('div', {'class': 'nuHomeVpPwCtl'}, [sel, px])]),
				el('p', {'class': 'nuHomeVpHelp', text: t('pgw_device_tip')})]);
	}

	// look (collapsed)
	function panelLook(v) {
		var look = [el('button', {type: 'button', 'class': 'nuHomeVpMore', 'data-f': 'look', 'aria-expanded': VP.more ? 'true' : 'false', onclick: function () { VP.more = !VP.more; drawPanel(); }},
			[el('span', {'class': 'nuHomeVpLbl', text: t('home_v_look')}), icon('bi-chevron-' + (VP.more ? 'up' : 'down'))])];
		if (VP.more) {
			look.push(el('div', {'class': 'nuHomeVpSub'}, [el('span', {text: t('home_v_density')}),
				seg('density', [['comfortable', t('home_v_roomy')], ['cozy', t('home_v_medium')], ['dense', t('home_v_dense')]], v.density, function (x) { setOpt('density', x); })]));
			look.push(el('div', {'class': 'nuHomeVpSub nuHomeVpCol'},
				[el('span', {text: t('home_v_icons')}), el('div', {'class': 'nuHomeVpPick nuHomeVpPickIcon', role: 'group', 'aria-label': t('home_v_icons')},
				['soft', 'solid', 'outline', 'mono', 'none'].map(function (i) {
					var sample = el('span', {'class': 'nu-tile-icon nuHomeIcon'}, [icon('bi-people')]);
					return el('button', {type: 'button', 'class': 'nuHomeIcn-' + i, 'data-f': 'icon:' + i, 'aria-pressed': v.icon === i ? 'true' : 'false', onclick: function () { setOpt('icon', i); }},
						[sample, el('span', {text: t('home_v_icon_' + i)})]);
				}))]));
			look.push(sw('groupColors', t('home_v_group_colors'), v.groupColors, '', function (x) { setOpt('groupColors', x); }));
			look.push(sw('badges', t('home_v_badges'), v.badges, t('home_v_badges_hint'), function (x) { setOpt('badges', x); }));
			look.push(sw('actions', t('home_v_actions'), v.actions, t('home_v_actions_hint'), function (x) { setOpt('actions', x); }));
		}
		return el('section', {'class': 'nuHomeVpSec'}, look);
	}

	// content: the tab IS the editor – choosing it makes the page editable (the layout's edit mode, or a user's Personalise); the panel
	// holds the tools and Save / Cancel. Each mode registers itself in CE: {active, start, stop, dirty, discard, save, panel, foot}
	var CE = {edit: null, mine: null};
	function cmode() { return CE.edit || CE.mine; }
	function panelContent() {
		var m = cmode();
		if (!m) return [];
		var cont = m.active() ? m.panel() : [el('p', {'class': 'nuHomeVpHelp py-3', text: t('home_c_starting')})];
		if (VP.confirm) cont.unshift(leaveBox(m));
		return cont;
	}
	/** Leaving the content tab (another tab, ×, Esc, Cancel): without changes at once, else a question inside the panel. */
	function leaveContent(m, then) {
		if (!m.dirty()) { m.stop(); then(); return; }
		VP.confirm = then;
		drawPanel();
		var k = $('#nuHomeLeaveKeep', vp);
		if (k) k.focus();
	}
	function leaveBox(m) {
		var then = VP.confirm;
		return el('div', {'class': 'nuHomeVpLeave', role: 'alertdialog', 'aria-labelledby': 'nuHomeLeaveTitle'}, [
			el('div', {'class': 'd-flex gap-2 align-items-start'}, [icon('bi-exclamation-triangle nuHomeVpLeaveIcon'),
				el('div', {}, [el('div', {'class': 'fw-semibold', id: 'nuHomeLeaveTitle', text: t('home_c_leave_title')}),
					el('div', {'class': 'nuHomeVpHelp mt-1', text: t('home_c_leave_text')})])]),
			el('div', {'class': 'd-flex gap-2 align-items-center mt-3'}, [
				el('button', {type: 'button', 'class': 'btn btn-sm btn-link text-danger px-0', id: 'nuHomeLeaveDiscard', 'data-f': 'leave:discard',
					onclick: function () { VP.confirm = null; m.discard(then); }}, [t('home_c_discard')]),
				el('span', {'class': 'flex-grow-1'}),
				el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', id: 'nuHomeLeaveKeep', 'data-f': 'leave:keep',
					onclick: function () { VP.confirm = null; drawPanel(); }}, [t('home_c_keep')]),
				el('button', {type: 'button', 'class': 'btn btn-sm btn-primary', id: 'nuHomeLeaveSave', 'data-f': 'leave:save',
					onclick: function () { VP.confirm = null; m.save(); }}, [icon('bi-check-lg me-1'), t('save')])])]);
	}

	function drawPanel() {
		if (!vp || !VP.open) return;
		var cm = cmode();
		if (VP.tab === 'content' && cm && !cm.active() && !VP.starting) { VP.starting = true; try { cm.start(); } finally { VP.starting = false; } }
		var focus = document.activeElement && vp.contains(document.activeElement) ? document.activeElement.getAttribute('data-f') : null;
		var old = $('.nuHomeVpBody', vp), top = old ? old.scrollTop : 0;
		var v = eff(size), tabbed = v.nav === 'tabs' || v.nav === 'sidebar', unit = panelUnit(), st = styleFor(unit, size, v), tg = target();
		var secs = [], lays = [];   // tabs Appearance · Layouts · Content
		panelLayout(secs, lays);
		secs.push(panelScope(), panelStyle(v, st, tabbed, unit, tg), panelDesc(v), panelNav(v), panelOnTop(v));
		// side bar (was in the user menu): only for me – POST ?p=sidebar action toggle, then the page again
		if (D.sidebar) secs.push(el('section', {'class': 'nuHomeVpSec'}, [lbl('home_v_sidebar_sec'),
			sw('sidebar', t('home_v_sidebar'), D.sidebar.on, t('home_v_sidebar_hint'), function () {
				var f = new FormData();
				f.append('_csrf', D.csrf); f.append('action', 'toggle'); f.append('back', D.sidebar.back);
				fetch(D.sidebar.url, {method: 'POST', body: f, credentials: 'same-origin', redirect: 'manual'}).then(function () { location.reload(); }, function () { location.reload(); });
			})]));
		if (D.pageWidth && window.nuPageWidthApply && size === 'desktop') secs.push(panelPageWidth());
		secs.push(panelLook(v));
		var cont = panelContent();
		var tabs = [['appearance', t('home_c_tab_appearance'), secs], ['content', t('home_c_tab_content'), cont],
			['layouts', t('home_layouts'), lays]].filter(function (x) { return x[2].length; });   // order: owner's choice
		if (!tabs.some(function (x) { return x[0] === VP.tab; })) VP.tab = tabs[0][0];
		var cur = tabs.filter(function (x) { return x[0] === VP.tab; })[0];

		vp.textContent = '';
		vp.appendChild(el('div', {'class': 'nuHomeVpHead'}, [el('h2', {id: 'nuHomeVpTitle', tabindex: '-1'}, [icon('bi-sliders2'), t('home_customize')]),
			el('button', {type: 'button', 'class': 'btn-close', 'aria-label': t('close'), title: t('close'), 'data-f': 'close', onclick: closePanel})]));
		if (tabs.length > 1) vp.appendChild(el('div', {'class': 'nav nav-tabs nuHomeVpTabs', role: 'tablist'}, tabs.map(function (x) {
			return el('button', {type: 'button', 'class': 'nav-link' + (x[0] === VP.tab ? ' active' : ''), role: 'tab', 'aria-selected': x[0] === VP.tab ? 'true' : 'false',
				'data-f': 'tab:' + x[0], id: 'nuHomeVpTab-' + x[0], onclick: function () {
					var go = function () { VP.tab = x[0]; if (x[0] !== 'content') store('nunext-home-cust-tab', x[0]); drawPanel(); };
					if (VP.tab === 'content' && x[0] !== 'content' && cm && cm.active()) leaveContent(cm, go); else go();
				}}, [x[1]]);
		})));
		var body = el('div', {'class': 'nuHomeVpBody', role: tabs.length > 1 ? 'tabpanel' : null, 'aria-labelledby': tabs.length > 1 ? 'nuHomeVpTab-' + VP.tab : null}, cur[2]);
		vp.appendChild(body);
		if (VP.tab === 'appearance') vp.appendChild(el('div', {'class': 'nuHomeVpFoot'}, [
			el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', 'data-f': 'reset', onclick: resetView}, [icon('bi-arrow-counterclockwise me-1'), t('home_v_reset')]),
			el('span', {'class': 'nuHomeVpSaved', role: 'status'}, [icon('bi-check2 me-1'), t('home_v_saved')])]));
		else if (VP.tab === 'content' && cm && cm.active()) vp.appendChild(el('div', {'class': 'nuHomeVpFoot'}, cm.foot()));
		if (old && old.getAttribute('aria-labelledby') !== body.getAttribute('aria-labelledby')) top = 0;   // another tab: from the top
		body.scrollTop = top;
		if (focus) { var f = vp.querySelector('[data-f="' + focus.replace(/["\\]/g, '') + '"]'); if (f) f.focus({preventScroll: true}); }
		// the icon samples: the group colour of the first group
		var g0 = viewEl && $('.nuHomeGroup', viewEl);
		$$('.nuHomeVpPickIcon .nuHomeIcon', vp).forEach(function (s) { s.style.setProperty('--nu-ic', g0 ? g0.getAttribute('data-nu-gcolor') : '#2f6fd6'); });
	}
	function makeLayoutView() {                                    // an admin's own view becomes the layout's view (for everyone)
		if (!VO) return;
		var own = clone(VO), was = clone(VD), next = clone(VD), waiting = VP.pend;
		Object.assign(next, own.view);
		SIZES.forEach(function (z) { if (Object.keys(own.sizes[z]).length) next.sizes[z] = Object.assign({}, layoutSize(z), own.sizes[z]); });
		clearTimeout(VP.saveT); VP.pend = false;
		// one step on the server: the layout saved and the own view cleared, or neither – the page follows its answer
		post({action: 'view_layout', view: next, clear_me: true}).then(function (j) {
			if (!j.ok) throw new Error(j.message || '');
			var more = JSON.stringify(VO) !== JSON.stringify(own);               // changed again meanwhile: that stays the own view
			VD = normView(j.view || next); D.layout.view = VD;
			if (more) saveView('me'); else VO = null;
			applyView(); drawPanel();
			VP.undone = true;
			toast(t('home_v_saved_everyone'), true, function () {
				VD = normView(was); VO = own; applyView(); drawPanel();
				saveView('layout').then(function (ok) { if (ok !== false) saveView('me'); });
			});
		}).catch(function (e) {
			toast(t('home_v_make_failed') + (e.message ? ' ' + e.message : ''), false);
			if (waiting) saveView('me');
		});
	}
	function resetView() {
		if (target() === 'me') { clearMine(); toast(t('home_v_reset_done'), true); return; }
		if (VS.scope !== 'user' && !window.confirm(tf('home_v_reset_everyone', VS.name))) return;
		VD = normView(Object.assign({}, DEF));
		VP.scopeDev = 'all'; VP.scopeTab = 'all';
		viewChanged();
		toast(t('home_v_reset_done'), true);
	}

	if (viewEl) {
		showUnit(curUnit);
		showSide(curGroup);
		applyView();
		if (typeof ResizeObserver === 'function' && wrapEl) new ResizeObserver(measure).observe(wrapEl); else window.addEventListener('resize', measure);
		measure();
	}

	// ================================================================ user start pages
	// The editor's "Start page for" choice; Personalise: a user stars and hides tiles of his start page (saved with Done)
	var forSel = document.getElementById('nuHomeFor');
	if (forSel) forSel.addEventListener('change', function () { var o = forSel.options[forSel.selectedIndex]; if (o && o.getAttribute('data-url')) window.location.href = o.getAttribute('data-url'); });
	var mineBtn = document.getElementById('nuHomeMine');
	if (mineBtn && D.mine && viewEl) (function () {
		var M = null, hiddenBox = document.getElementById('nuHomeMineHidden');
		function has(list, k) { return list.indexOf(k) >= 0; }
		function toggle(list, k) { var i = list.indexOf(k); if (i >= 0) list.splice(i, 1); else list.push(k); }
		function paint(w) {
			var k = w.getAttribute('data-nu-wrap'), fav = has(M.fav, k), gone = has(M.hide, k);
			w.classList.toggle('nuHomeMineGone', gone);
			var s = $('.nuHomeMineStar', w), h2 = $('.nuHomeMineEye', w);
			s.setAttribute('aria-pressed', fav ? 'true' : 'false');
			s.title = t(fav ? 'home_u_mine_unfav' : 'home_u_mine_fav'); s.setAttribute('aria-label', s.title);
			s.firstChild.className = 'bi ' + (fav ? 'bi-star-fill' : 'bi-star');
			h2.setAttribute('aria-pressed', gone ? 'true' : 'false');
			h2.title = t(gone ? 'home_show' : 'home_u_mine_hide'); h2.setAttribute('aria-label', h2.title);
			h2.firstChild.className = 'bi ' + (gone ? 'bi-eye' : 'bi-eye-slash');
		}
		function tools(w) {
			var k = w.getAttribute('data-nu-wrap');
			var star = el('button', {type: 'button', 'class': 'btn nuHomeMineStar'}, [icon('bi-star')]);
			var eye = el('button', {type: 'button', 'class': 'btn nuHomeMineEye'}, [icon('bi-eye-slash')]);
			star.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); toggle(M.fav, k); paint(w); sync(); });
			eye.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); toggle(M.hide, k); paint(w); sync(); });
			// own order within the group: drag the grip (mouse, pen, touch) or the tile itself with the mouse; ← / → on the grip
			var grip = el('button', {type: 'button', 'class': 'btn nuHomeMineGrip', title: t('home_u_mine_move'), 'aria-label': t('home_u_mine_move')}, [icon('bi-grip-vertical')]);
			grip.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); });
			grip.addEventListener('keydown', function (e) {
				var dir = e.key === 'ArrowLeft' || e.key === 'ArrowUp' ? -1 : (e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : 0);
				if (!dir || e.ctrlKey || e.metaKey) return;
				e.preventDefault(); e.stopPropagation();
				var to = dir < 0 ? w.previousElementSibling : w.nextElementSibling;
				while (to && !to.hasAttribute('data-nu-wrap')) to = dir < 0 ? to.previousElementSibling : to.nextElementSibling;
				if (!to) return;
				w.parentNode.insertBefore(w, dir < 0 ? to : to.nextElementSibling);
				moved(w); grip.focus({preventScroll: true});
			});
			w.appendChild(el('div', {'class': 'nuHomeMineTools'}, [grip, star, eye]));
			paint(w);
		}
		function groupOf(w) { var g = w.closest('[data-nu-group]'); return g ? g.getAttribute('data-nu-group') : ''; }
		function moved(w) {
			var g = groupOf(w), box = w.parentNode;
			if (!g || !box) return;
			M.order[g] = Array.prototype.map.call(box.querySelectorAll(':scope > [data-nu-wrap]'), function (x) { return x.getAttribute('data-nu-wrap'); });
			sync();
		}
		var base = '';
		function mineDirty() { return !!M && JSON.stringify(M) !== base; }
		function sync() {
			var st = document.getElementById('nuHomeMineState');
			if (st) { var d = mineDirty(); st.textContent = t(d ? 'home_c_unsaved' : 'home_c_nochange'); st.classList.toggle('nuHomeVpDirtyOn', d); }
		}
		// dragging a tile within its group (only while personalising)
		var DR = null;
		viewEl.addEventListener('pointerdown', function (e) {
			if (!document.body.classList.contains('nuHomeMineOn') || e.button !== 0) return;
			var onGrip = e.target.closest('.nuHomeMineGrip');
			if (!onGrip && (e.pointerType !== 'mouse' || e.target.closest('.nuHomeMineTools'))) return;
			var w = e.target.closest('[data-nu-wrap]');
			if (!w || !w.parentNode || !viewEl.contains(w)) return;
			DR = {w: w, box: w.parentNode, x: e.clientX, y: e.clientY, on: false, id: e.pointerId, grip: !!onGrip};
			if (onGrip) e.preventDefault();
		});
		viewEl.addEventListener('pointermove', function (e) {
			if (!DR || e.pointerId !== DR.id) return;
			if (!DR.on) {
				if (Math.abs(e.clientX - DR.x) + Math.abs(e.clientY - DR.y) < 6) return;
				DR.on = true;
				DR.w.classList.add('nuHomeMineDragging');
				DR.box.classList.add('nuHomeMineSorting');
				document.documentElement.classList.add('nuHomeGrabbing');
				try { viewEl.setPointerCapture(e.pointerId); } catch (x) { /* expected when the pointer is gone */ }
				hideTip(true);
			}
			e.preventDefault();
			Array.prototype.some.call(DR.box.children, function (o) {
				if (o === DR.w || !o.hasAttribute('data-nu-wrap')) return false;
				var r = o.getBoundingClientRect();
				if (e.clientY < r.top || e.clientY > r.bottom || e.clientX < r.left || e.clientX > r.right) return false;
				var wide = r.width > r.height * 2.5;                // list style: rows, compare up / down
				var before = wide ? e.clientY < r.top + r.height / 2 : e.clientX < r.left + r.width / 2;
				if (before && o.previousElementSibling !== DR.w) DR.box.insertBefore(DR.w, o);
				else if (!before && o.nextElementSibling !== DR.w) DR.box.insertBefore(DR.w, o.nextElementSibling);
				return true;
			});
		});
		function dragEnd(e) {
			if (!DR || e.pointerId !== DR.id) return;
			var d = DR; DR = null;
			if (!d.on) return;
			d.w.classList.remove('nuHomeMineDragging');
			d.box.classList.remove('nuHomeMineSorting');
			document.documentElement.classList.remove('nuHomeGrabbing');
			swallowClick();
			moved(d.w);
		}
		viewEl.addEventListener('pointerup', dragEnd);
		viewEl.addEventListener('pointercancel', dragEnd);
		viewEl.addEventListener('dragstart', function (e) { if (document.body.classList.contains('nuHomeMineOn')) e.preventDefault(); });
		function open() {
			M = {fav: D.mine.fav.slice(), hide: D.mine.hide.slice(), order: JSON.parse(JSON.stringify(D.mine.order || {}))};
			base = JSON.stringify(M);
			hideTip(true);
			document.body.classList.add('nuHomeMineOn');
			var row = $('.nuHomeSearchRow');
			if (row) row.hidden = true;
			if (hiddenBox) hiddenBox.hidden = false;
			$$('.nuHomeTileWrap', viewEl).forEach(tools);
			$$('[data-nu-unhide]', hiddenBox || document).forEach(function (c) {
				if (c.nuBound) return;
				c.nuBound = true;
				c.addEventListener('click', function () {
					if (!M) return;
					toggle(M.hide, c.getAttribute('data-nu-unhide')); c.classList.toggle('nuHomeMineBack', !has(M.hide, c.getAttribute('data-nu-unhide'))); sync();
				});
			});
		}
		function stop() {                                       // nothing changed: the page as it was
			M = null;
			document.body.classList.remove('nuHomeMineOn');
			$$('.nuHomeMineTools', viewEl).forEach(function (x) { x.remove(); });
			$$('.nuHomeMineGone', viewEl).forEach(function (x) { x.classList.remove('nuHomeMineGone'); });
			var row = $('.nuHomeSearchRow');
			if (row) row.hidden = false;
			if (hiddenBox) hiddenBox.hidden = true;
		}
		function panel() {
			return [el('section', {'class': 'nuHomeVpSec'}, [lbl('home_u_mine'), el('p', {'class': 'nuHomeVpHelp', text: t('home_c_mine_help')}),
				D.mine.own ? el('button', {type: 'button', 'class': 'btn btn-sm btn-link px-0 mt-2', id: 'nuHomeMineReset', 'data-f': 'minereset', onclick: reset},
					[icon('bi-arrow-counterclockwise me-1'), t('home_u_mine_reset')]) : null])];
		}
		function foot() {
			var d = mineDirty();
			return [el('span', {'class': 'nuHomeVpDirty' + (d ? ' nuHomeVpDirtyOn' : ''), id: 'nuHomeMineState', role: 'status', text: t(d ? 'home_c_unsaved' : 'home_c_nochange')}),
				el('span', {'class': 'd-inline-flex gap-2 ms-auto'}, [
					el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', id: 'nuHomeMineCancel', 'data-f': 'cancel', onclick: function () { closePanel(); }}, [t('cancel')]),
					el('button', {type: 'button', 'class': 'btn btn-sm btn-primary', id: 'nuHomeMineDone', 'data-f': 'save', onclick: save}, [icon('bi-check-lg me-1'), t('save')])])];
		}
		CE.mine = {active: function () { return !!M; }, start: open, stop: stop, dirty: mineDirty,
			discard: function () { M = null; window.location.reload(); }, save: save, panel: panel, foot: foot};
		function save() {
			$('#nuHomeMineDone').disabled = true;
			post({action: 'mine', fav: M.fav, hide: M.hide, order: M.order}).then(function (j) {
				if (j.ok) { window.location.reload(); return; }
				$('#nuHomeMineDone').disabled = false;
				toast(j.message || t('home_saved_err'), false);
			}).catch(function (e) { $('#nuHomeMineDone').disabled = false; toast(t('home_saved_err') + ' ' + e.message, false); });
		}
		function reset() {
			if (!window.confirm(t('home_u_mine_reset_confirm'))) return;
			post({action: 'mine_clear'}).then(function () { window.location.reload(); });
		}
		// while personalising a click on a tile does not open it
		viewEl.addEventListener('click', function (e) {
			if (!document.body.classList.contains('nuHomeMineOn') || e.target.closest('.nuHomeMineTools')) return;
			if (e.target.closest('.nuHomeTileWrap, .nuHomeChip')) { e.preventDefault(); e.stopPropagation(); }
		}, true);
		mineBtn.addEventListener('click', function () { if (vp) openPanel('content'); else open(); });
	})();

	// ================================================================ edit mode: the start page itself is edited
	// Customize turns the page into an editable copy of itself: tiles and groups are dragged (mouse; on touch screens hold
	// briefly, then drag), group and tab names are typed in place, Done saves the whole layout, Cancel throws it away.
	var btn = $('#nuHomeCustomize'), view = $('#nuHomeView'), edit = $('#nuHomeEdit');
	if (!edit) return;
	var btnBox = $('.nuHomeTools') || document.createElement('span');   // View and Customise (in the search row, hidden with it)
	var L = null;                        // layout being edited (copy)
	var dirty = false;
	var activeTab = '';                  // tab shown while editing (display tabs)
	var editFav = false;                 // Customise: show only the favourite tiles – a view filter, not saved
	var editFavNext = false;             // set by Edit of the row Favourites
	var baseL = null;                    // the saved layout when Customise opened (own tiles for "Start from")
	var prevEdit = null;                 // before the last profile was loaded: {L, dirty, activeTab} – Undo
	var pfNote = null;                   // strip under the bar after loading a profile: {icon, text}
	var keepOwn = true;                  // Start from: take own tiles along

	// a form tile without an icon / colour of its own shows the form's (design mode → form → Tile icon; NuHome::formTileLook)
	var FORM_DEFAULT_ICONS = ['', 'bi-table', 'bi-window'];
	function formIcon(fid, fallback) { var f = (D.formLook || {})[fid]; return f && f.icon ? f.icon : (fallback || 'bi-table'); }
	function tileLook(c) {
		var ic = c.icon || '', co = c.color || '';
		if (c.kind === 'form') {
			if (FORM_DEFAULT_ICONS.indexOf(ic) >= 0) ic = formIcon(c.target, ic || 'bi-table');
			if (!co) co = ((D.formLook || {})[c.target] || {}).color || '';
		}
		return {icon: ic || 'bi-star', color: co};
	}
	function info(key) {
		if (D.catalog[key]) return {icon: D.catalog[key].icon, label: D.catalog[key].label, hint: D.catalog[key].hint || '', own: false, color: ''};
		var c = L.custom[key];
		if (!c) return null;
		var lk = tileLook(c);
		return {icon: lk.icon, label: c.label, hint: c.hint || '', own: true, color: lk.color};
	}
	function newId(prefix) { return prefix + Math.random().toString(36).slice(2, 9); }
	function removeKey(key) {
		var drop = function (list) { var i; while ((i = list.indexOf(key)) >= 0) list.splice(i, 1); };
		L.groups.forEach(function (g) { drop(g.tiles); });
		drop(L.hidden);
	}
	function changed() {
		dirty = true;
		var s = document.getElementById('nuHomeEditState');
		if (s) { s.textContent = t('home_c_unsaved'); s.classList.add('nuHomeVpDirtyOn'); }
	}
	function tabsOn() { return L.display === 'tabs' && L.tabs.length > 0; }
	function groupsOfTab() { return tabsOn() ? L.groups.filter(function (g) { return g.tab === activeTab; }) : L.groups; }
	/** The group new or shown tiles go to: the last group of the open tab (created when there is none). */
	function targetGroup(first) {
		var list = groupsOfTab();
		if (!list.length) { var g = {id: newId('g_'), title: '', tab: tabsOn() ? activeTab : '', tiles: []}; L.groups.push(g); return g; }
		return first ? list[0] : list[list.length - 1];
	}

	function open() {
		L = clone(D.layout);
		if (Array.isArray(L.custom)) L.custom = {};
		L.fav = Array.isArray(L.fav) ? L.fav : [];
		L.tabs = L.tabs || [];
		dirty = false;
		baseL = clone(L); prevEdit = null; pfNote = null; keepOwn = true;
		var shown = $('.nuHomeTabs .nav-link.active');          // keep the tab that was open in the view
		var id = shown ? shown.id.replace('nuHomeTab_', '') : '';
		activeTab = L.tabs.some(function (tb) { return tb.id === id; }) ? id : (L.tabs[0] ? L.tabs[0].id : '');
		editFav = editFavNext && L.fav.length > 0;   // opened by Edit of the row Favourites
		editFavNext = false;
		VP.addQ = '';
		clearSearch();
		hideTip(true);
		view.hidden = true;
		btnBox.hidden = true;
		if (searchRow) searchRow.hidden = true;
		edit.hidden = false;
		document.body.classList.add('nuHomeEditing');
		render();
		H.emit('customize', true);
	}
	function close() {
		edit.hidden = true;
		edit.textContent = '';
		view.hidden = false;
		btnBox.hidden = false;
		if (searchRow) searchRow.hidden = false;
		document.body.classList.remove('nuHomeEditing');
		dirty = false;
		prevEdit = null; pfNote = null;
		H.emit('customize', false);
	}
	// the hidden page button (Edit of the row Favourites, the tile menu …) opens the panel on Content, which starts the edit mode
	if (btn) btn.addEventListener('click', function () { if (vp) openPanel('content'); else open(); });
	if (btn) CE.edit = {                                     // only where the layout may be changed (not on a user's own page)
		active: function () { return !edit.hidden; },
		start: open,
		stop: close,
		dirty: function () { return dirty; },
		discard: function (then) { close(); then(); },
		save: save,
		panel: editPanel,
		foot: editFoot
	};
	window.addEventListener('beforeunload', function (e) { if (dirty && !edit.hidden) { e.preventDefault(); e.returnValue = ''; } });


	// ---------------------------------------------------------------- pin in a tile's ▾ menu: that page as a tile of its own
	$$('[data-nu-pin]').forEach(function (b) {
		b.addEventListener('click', function (e) {
			e.preventDefault();
			e.stopPropagation();
			b.disabled = true;
			post({action: 'pin', key: b.getAttribute('data-nu-pin')}).then(function (j) {
				if (!j.ok) { b.disabled = false; window.alert(j.message || t('home_saved_err')); return; }
				toast(t(j.pinned ? 'home_pinned' : 'home_unpinned'), true);
				setTimeout(function () { window.location.href = D.url; }, 600);
			}).catch(function (e2) { b.disabled = false; window.alert(t('home_saved_err') + ' ' + e2.message); });
		});
	});

	// ---------------------------------------------------------------- search (one list): while typing the tile page
	// gives way to ONE result list – the matching tiles of the page first, then pages, forms, procedures, reports … that are no tile (same
	// list as Ctrl+K – assets/js/nupalette.js); the filter button lists the kinds to include (localStorage nunext-home-search-kinds, a
	// per-browser convenience). Enter opens the first result, / focuses the field
	var searchRow = $('.nuHomeSearchRow'), search = $('#nuHomeSearch');
	var moreBox = $('#nuHomeSearchMore'), moreList = $('.nuHomeSearchList'), noneBox = $('#nuHomeSearchNone');
	var palItems = null, firstRes = null, resSel = -1, resSeq = 0;
	var KINDS = ['tiles', 'pages', 'forms', 'procs', 'reports'], KIND_OF = {t: 'pages', f: 'forms', p: 'procs', r: 'reports'};
	var KEY_KINDS = 'nunext-home-search-kinds';
	var off = {};
	try { (JSON.parse(localStorage.getItem(KEY_KINDS) || '[]') || []).forEach(function (k) { if (KINDS.indexOf(k) >= 0) off[k] = true; }); } catch (e) { off = {}; }
	function kindOn(k) { return !off[k]; }
	function syncKindUi() {
		$$('.nuHomeSkind').forEach(function (c) { c.checked = kindOn(c.value); });
		var b = $('#nuHomeSearchKinds');
		if (b) { var n = Object.keys(off).length; b.classList.toggle('nuHomeSkOn', n > 0); b.setAttribute('data-off', String(n)); }
	}
	$$('.nuHomeSkind').forEach(function (c) {
		c.addEventListener('change', function () {
			if (c.checked) delete off[c.value]; else off[c.value] = true;
			nuStore.set(KEY_KINDS, JSON.stringify(Object.keys(off)));
			syncKindUi();
			if (search && search.value.trim()) filter();
		});
	});
	var skAll = $('#nuHomeSkAll');
	if (skAll) skAll.addEventListener('click', function () {
		off = {};
		nuStore.remove(KEY_KINDS);
		syncKindUi();
		if (search && search.value.trim()) filter();
	});
	syncKindUi();
	function clearSearch() { if (search && search.value) { search.value = ''; filter(); } }
	// ☆ at the right of a result that is a tile of the page (desktop: a mouse – CSS shows it on the row under the mouse, on the selected
	// row and always for favourites): a click adds / removes the favourite at once (?p=sidebar action fav json=1) with a message and
	// Undo; Ctrl+Shift+F does the same for the selected row. The page's tiles and the row Favourites follow after the search is cleared
	// (a reload – favDirty).
	var favDirty = false, favBusy = false;
	function tileOfRes(key) { return key.slice(0, 2) === 't:' && viewEl ? viewEl.querySelector('[data-nu-tile="' + key.slice(2).replace(/["\\]/g, '') + '"]') : null; }
	function starSync(btn, on) {
		btn.classList.toggle('on', on);
		btn.title = t(on ? 'home_unfav' : 'home_fav_add') + ' (' + t('home_fav_key') + ')';
		var i = btn.querySelector('.bi');
		if (i) i.className = 'bi ' + (on ? 'bi-star-fill' : 'bi-star');
	}
	function favToggleRes(key, label, btn, undo) {
		var tile = tileOfRes(key);
		if (!tile || favBusy || !D.favUrl) return;
		favBusy = true;
		NuUtil.post(D.favUrl, new URLSearchParams({action: 'fav', key: key.slice(2), json: '1', back: location.pathname + location.search}), {csrf: D.csrf}).then(function (r) {
			favBusy = false;
			if (!r || !r.ok) { NuUtil.toast((r && r.error) || t('sb_fav_not_possible'), false); return; }
			var on = !!r.fav;
			favDirty = true;
			if (on) tile.setAttribute('data-nu-fav', '1'); else tile.removeAttribute('data-nu-fav');
			$$('.nuHomeResStar[data-nu-star="' + key.replace(/["\\]/g, '') + '"]', moreList).forEach(function (b) { starSync(b, on); });
			if (!undo) NuUtil.toast(tf(on ? 'home_fav_added' : 'home_fav_removed', label), true,
				{box: 'nuHomeFavToast', ms: 5000, action: [t('home_ctx_undo'), function () { favToggleRes(key, label, btn, true); }]});
		}, function () { favBusy = false; NuUtil.toast(t('sb_fav_not_possible'), false); });
	}
	function resItem(key, iconEl, label, sub, href, open) {
		var a = el('a', {'class': 'list-group-item list-group-item-action d-flex align-items-center gap-3', href: href || '#', 'data-nu-res': key}, [
			iconEl,
			el('span', {'class': 'flex-grow-1 min-w-0'},
				[el('span', {'class': 'd-block text-body', text: label}), sub ? el('span', {'class': 'd-block small text-body-secondary text-truncate', text: sub}) : null].filter(Boolean))]);
		a.addEventListener('click', function (e) { e.preventDefault(); open(e); });
		a.nuOpen = open;
		a.id = 'nuHomeRes_' + (resSeq++);
		a.setAttribute('role', 'option');
		var row = el('div', {'class': 'nuHomeRes', role: 'presentation'}, [a]);
		var tile = D.favUrl ? tileOfRes(key) : null;
		if (tile) {
			// a mouse affordance: not in the tab order (Ctrl+Shift+F is the keyboard's way), hidden from screen readers
			var b = el('button', {type: 'button', 'class': 'nuHomeResStar', tabindex: '-1', 'aria-hidden': 'true', 'data-nu-star': key}, [el('i', {'class': 'bi bi-star'})]);
			starSync(b, tile.getAttribute('data-nu-fav') === '1');
			b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); favToggleRes(key, label, b); });
			a.classList.add('nuHomeResHasStar');
			row.appendChild(b);
		}
		return row;
	}
	// ↓ / ↑ in the search field move the selection through the results, Enter opens the selected one
	function resItems() { return $$('[data-nu-res]', moreList); }
	function selectRes(i) {
		var items = resItems();
		resSel = items.length ? Math.max(0, Math.min(i, items.length - 1)) : -1;
		items.forEach(function (a, k) { a.classList.toggle('active', k === resSel); a.setAttribute('aria-selected', k === resSel ? 'true' : 'false'); });
		if (resSel >= 0) {
			search.setAttribute('aria-activedescendant', items[resSel].id);
			if (items[resSel].scrollIntoView) items[resSel].scrollIntoView({block: 'nearest'});
		} else search.removeAttribute('aria-activedescendant');
	}
	function filter() {
		var q = search.value, P = window.nuPalette, words = NuUtil.fold(q).split(/\s+/).filter(Boolean);
		var byId = {};
		(palItems || []).forEach(function (it) { byId[it.id] = it; });
		var first = null, onPage = {}, shownEls = [];
		var was = view.classList.contains('nuHomeSearching');
		view.classList.toggle('nuHomeSearching', words.length > 0);
		if (was !== words.length > 0) { hideTip(true); applyView(); }
		$$('[data-nu-tile]', view).forEach(function (a) {
			var key = a.getAttribute('data-nu-tile'), it = byId['t:' + key];
			onPage['t:' + key] = true;
			var hay = it ? it.hay : NuUtil.fold(a.textContent);
			var ok = words.every(function (w) { return hay.indexOf(w) >= 0; });
			ok = ok && !a.hasAttribute('data-nu-js-hidden');                  // hidden by nuHome tile.hide()
			box(a).hidden = !ok;
			if (ok) shownEls.push(a);
		});
		$$('.nuHomeGroup', view).forEach(function (g) { g.hidden = words.length > 0 && !$$('[data-nu-tile]', g).some(function (a) { return !box(a).hidden; }); });
		// one result list: the tiles of the page first (in the page's order, each tile once), then what is no tile here
		moreList.textContent = '';
		firstRes = null;
		var n = 0, seen = {};
		if (words.length && kindOn('tiles')) shownEls.forEach(function (a) {
			var key = a.getAttribute('data-nu-tile');
			if (seen[key]) return;
			seen[key] = true;
			var ic = a.querySelector('.nuHomeIcon');
			ic = ic ? ic.cloneNode(true) : el('span', {'class': 'nu-tile-icon'}, [icon('bi-app')]);
			ic.classList.add('nu-tile-icon');
			var sub = a.getAttribute('data-nu-desc') || '', grp = a.querySelector('.nuHomeGroupName');
			if (!sub && grp) sub = grp.textContent;
			var go = function () { a.click(); };
			moreList.appendChild(resItem('t:' + key, ic, a.getAttribute('data-nu-label') || a.textContent.trim(), sub, a.tagName === 'A' ? a.getAttribute('href') : '#', go));
			if (!first) first = go;
			n++;
		});
		// a page that a shown tile already opens is listed once (the tile), e.g. Configuration file as tile and as settings page
		var tileUrls = {};
		var absUrl = function (u) { try { var x = new URL(u, location.href); x.hash = ''; return x.href; } catch (e) { return ''; } };
		if (words.length && kindOn('tiles')) shownEls.forEach(function (a) { if (a.tagName === 'A' && a.getAttribute('href')) tileUrls[absUrl(a.getAttribute('href'))] = true; });
		var more = words.length && P && palItems ? P.match(palItems, q).filter(function (it) {
			if (onPage[it.id] || !kindOn(KIND_OF[it.id.charAt(0)] || 'pages')) return false;
			var u = it.url ? absUrl(it.url) : '';
			if (u && tileUrls[u]) return false;               // also two entries of the palette that open the same page
			if (u) tileUrls[u] = true;
			return true;
		}).slice(0, 12) : [];
		more.forEach(function (it) {
			var code = it.id.charAt(0) !== 't' ? (it.kw || '').split(' ')[0] : '';
			var sub = it.group + (code && code !== it.label ? ' · ' + code : '');
			var go = function (e) { P.go(it, e && (e.ctrlKey || e.metaKey)); };
			moreList.appendChild(resItem(it.id, el('span', {'class': 'nu-tile-icon'}, [icon(it.icon)]), it.label, sub, it.url || '#', go));
			if (!first) first = go;
			n++;
		});
		firstRes = first;
		selectRes(n ? 0 : -1);
		moreBox.hidden = !words.length || !n;
		noneBox.hidden = !words.length || n > 0;
		if (!words.length) H.groups();
		if (!words.length && favDirty) { favDirty = false; location.reload(); return; }   // tiles and the row Favourites as stored now
		H.emit('search', q, shownEls.map(H.wrap));
	}
	// right-click / long press on a result that is a tile of the page (t:<tile>): the tile's menu – favourites, Hide;
	// pages, forms … that are no tile here keep the browser's menu (open in a new tab)
	function resTile(node) {
		var a = node && node.closest ? node.closest('[data-nu-res^="t:"]') : null;
		if (!a || !viewEl) return null;
		var key = a.getAttribute('data-nu-res').slice(2).replace(/["\\]/g, '');
		var tile = viewEl.querySelector('[data-nu-tile="' + key + '"]');
		return tile && ctxOk(tile) ? {res: a, tile: tile} : null;
	}
	if (moreList) {
		var resPressT = 0, resSuppress = false;
		moreList.addEventListener('contextmenu', function (e) {
			if (ctxMenu) { e.preventDefault(); return; }
			var r = resTile(e.target);
			if (!r) return;
			e.preventDefault(); hideTip(true);
			openCtx(r.tile, e.clientX, e.clientY);
		});
		moreList.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'touch') return;
			var r = resTile(e.target);
			if (!r) return;
			var px = e.clientX, py = e.clientY;
			resPressT = setTimeout(function () {
				resSuppress = true;
				openCtx(r.tile, px, py);
				if (navigator.vibrate) navigator.vibrate(10);
			}, 500);
		});
		['pointerup', 'pointercancel'].forEach(function (ev) { moreList.addEventListener(ev, function () { clearTimeout(resPressT); }); });
		moreList.addEventListener('pointermove', function (e) { if (e.pointerType === 'touch' && Math.abs(e.movementX) + Math.abs(e.movementY) > 4) clearTimeout(resPressT); });
		moreList.addEventListener('click', function (e) {
			if (resSuppress) { resSuppress = false; e.preventDefault(); e.stopImmediatePropagation(); }
		}, true);
	}
	if (search) {
		// the menu's actions reload the page (ctxPost): the search typed before comes back (sessionStorage nunext-home-q)
		var keptQ = null;
		try { keptQ = sessionStorage.getItem('nunext-home-q'); sessionStorage.removeItem('nunext-home-q'); } catch (x) { /* no storage */ }
		if (keptQ) setTimeout(function () {
			search.value = keptQ;
			search.dispatchEvent(new Event('input'));
		}, 0);
		search.addEventListener('input', function () {
			filter();
			if (!palItems && window.nuPalette && search.value.trim()) window.nuPalette.load().then(function (list) { palItems = list; filter(); }).catch(function () { /* tiles only */ });
		});
		search.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { search.value = ''; filter(); return; }
			if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !moreBox.hidden) {
				e.preventDefault();
				selectRes(resSel + (e.key === 'ArrowDown' ? 1 : -1));
				return;
			}
			if ((e.ctrlKey || e.metaKey) && e.shiftKey && !e.altKey && (e.key || '').toLowerCase() === 'f' && !moreBox.hidden) {
				var sel = resItems()[resSel], st = sel && sel.parentNode ? sel.parentNode.querySelector('.nuHomeResStar') : null;
				if (st) { e.preventDefault(); st.click(); }
				return;
			}
			if (e.key !== 'Enter') return;
			e.preventDefault();
			if (window.nuPageNoGo && window.nuPageNoGo(search.value)) return;     // P100 … – page numbers
			var cur = resItems()[resSel];
			if (cur && cur.nuOpen) cur.nuOpen(e);
			else if (firstRes) firstRes(e);
		});
		document.addEventListener('keydown', function (e) {
			if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey || !edit.hidden) return;
			var tag = (document.activeElement && document.activeElement.tagName) || '';
			if (/^(INPUT|TEXTAREA|SELECT)$/.test(tag) || (document.activeElement && document.activeElement.isContentEditable)) return;
			e.preventDefault();
			search.focus();
		});
		// the Home button of the top bar (nuapp.js sets the flag): the cursor goes into the search field
		var fromHome = false;
		try { fromHome = sessionStorage.getItem('nunext-home-focus') === '1'; sessionStorage.removeItem('nunext-home-focus'); } catch (x) { /* no storage */ }
		// touch screens: no focus – it would pop up the on-screen keyboard (window.nuHasKeyboard, nuapp.js)
		var kb = function () { return !window.nuHasKeyboard || window.nuHasKeyboard(); };
		if (fromHome && edit.hidden && search.offsetParent !== null && kb()) search.focus({preventScroll: true});
		// already on this start page: Home / the title of the top bar does not load the page again (no flicker) – the page goes
		// back to its first view: search emptied, top of the page, cursor in the search field (assets/js/nuapp.js asks window.nuHomeReset)
		window.nuHomeReset = function (href) {
			try {
				var to = new URL(href, window.location.href), here = new URL(window.location.href);
				if (to.origin !== here.origin || to.pathname !== here.pathname) return false;
				var a = to.searchParams, b = here.searchParams;
				if ((a.get('p') || 'home') !== 'home' || (b.get('p') || 'home') !== 'home') return false;
				a.delete('p'); b.delete('p'); a.sort(); b.sort();                // index.php = index.php?p=home
				if (a.toString() !== b.toString()) return false;
			} catch (x) { return false; }
			if (edit && !edit.hidden) return false;                    // customising: the normal way (leave guard, …)
			if (search.value !== '') { search.value = ''; search.dispatchEvent(new Event('input', {bubbles: true})); }
			window.scrollTo({top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'});
			if (search.offsetParent !== null && kb()) search.focus({preventScroll: true});
			else if (document.activeElement === search) search.blur();
			return true;
		};
	}

	// saved layouts (in the View panel): switch at once; Save as / name and visibility in a small dialog
	var SV = D.saved || {};
	function layoutPost(body) {
		post(body).then(function (j) {
			if (j.ok) { window.location.href = D.url; return; }
			window.alert(j.message || t('home_saved_err'));
		}).catch(function (e) { window.alert(t('home_saved_err') + ' ' + e.message); });
	}
	function layoutDialog(mode) {
		var cur = SV.current || {}, isNew = mode === 'saveas';
		var scope = isNew ? 'user' : cur.scope, roles = isNew ? [] : (cur.roles || []);
		var wrap = document.createElement('div');
		wrap.className = 'modal fade';
		wrap.tabIndex = -1;
		var rolesHtml = (SV.roles || []).map(function (r) {
			return '<div class="form-check form-check-inline"><input class="form-check-input nuHlRole" type="checkbox" id="nuHlR' + r.id + '" value="' + r.id + '"' + (roles.indexOf(r.id) !== -1 ? ' checked' : '') + '>'
				+ '<label class="form-check-label" for="nuHlR' + r.id + '"></label></div>';
		}).join('');
		// Save as → Based on: the current layout (as before) or a profile, own tiles optionally along
		var P = D.presets || {}, own = isNew ? ownNames(D.layout) : '';
		var baseHtml = isNew ? '<div class="mb-3 nuHlBaseBox"><label class="form-label" for="nuHlBase"></label><select class="form-select" id="nuHlBase"></select>'
			+ '<div class="small mt-2 nuHlBaseInfo"></div>'
			+ (own ? '<div class="form-check form-switch mt-2 nuHlKeepRow"><input class="form-check-input" type="checkbox" role="switch" id="nuHlKeep" checked><label class="form-check-label" for="nuHlKeep"></label></div>' : '')
			+ '</div>' : '';
		wrap.innerHTML = '<div class="modal-dialog' + (isNew ? ' modal-lg' : '') + '"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5"></h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>'
			+ '<div class="modal-body">' + baseHtml + '<label class="form-label" for="nuHlName"></label><input type="text" class="form-control" id="nuHlName" maxlength="100">'
			+ (SV.manage ? '<div class="mt-3"><div class="form-label nuHlScopeLbl"></div><div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="nuHlScope" id="nuHlSu" value="user"><label class="form-check-label" for="nuHlSu"></label></div>'
				+ '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="nuHlScope" id="nuHlSs" value="shared"><label class="form-check-label" for="nuHlSs"></label></div></div>'
				+ '<div class="mt-3 nuHlRoles"><div class="form-label nuHlRolesLbl mb-0"></div><div class="small text-body-secondary mb-1 nuHlRolesAll"></div>' + rolesHtml + '</div>' : '')
			+ '<div class="alert alert-danger d-none mt-3 mb-0 nuHlErr"></div></div>'
			+ '<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"></button><button type="button" class="btn btn-primary nuHlSave"></button></div></div></div>';
		var q = function (s2) { return wrap.querySelector(s2); };
		q('.modal-title').textContent = isNew ? t('home_layout_saveas') : t('home_layout_meta');
		q('label[for="nuHlName"]').textContent = t('home_layout_name');
		q('#nuHlName').value = isNew ? t('home_layout_copy').replace('%s', cur.name || '') : (cur.name || '');
		q('.modal-footer .btn-outline-secondary').textContent = t('cancel');
		q('.nuHlSave').textContent = t('save');
		if (isNew) {
			var base = q('#nuHlBase'), baseInfo = q('.nuHlBaseInfo'), keepRow = q('.nuHlKeepRow'), nameEl = q('#nuHlName'), touched = false;
			q('label[for="nuHlBase"]').textContent = t('home_layout_based_on');
			base.appendChild(el('option', {value: '', text: tf('home_layout_based_current', cur.name || '')}));
			var og = el('optgroup', {label: t('home_layout_based_profiles')});
			Object.keys(P).forEach(function (id) { og.appendChild(el('option', {value: id, text: P[id].label})); });
			base.appendChild(og);
			if (keepRow) q('label[for="nuHlKeep"]').textContent = tf('home_layout_keep_own', own);
			nameEl.addEventListener('input', function () { touched = true; });
			var syncBase = function () {
				var p = P[base.value];
				baseInfo.textContent = '';
				baseInfo.appendChild(p
					? el('div', {'class': 'd-flex gap-2 align-items-start'}, [icon(p.icon + ' text-primary mt-1'), el('div', {}, [
						el('div', {'class': 'fw-semibold', text: p.label}), el('div', {'class': 'text-body-secondary', text: p.hint}),
						el('div', {'class': 'text-body-secondary', text: countsText(p.counts)})])])
					: el('span', {'class': 'text-body-secondary', text: t('home_layout_based_copy')}));
				if (keepRow) keepRow.hidden = !p;
				if (!touched) nameEl.value = p ? p.label : t('home_layout_copy').replace('%s', cur.name || '');
			};
			base.addEventListener('change', syncBase);
			syncBase();
		}
		if (SV.manage) {
			q('.nuHlScopeLbl').textContent = t('home_layout_scope');
			q('label[for="nuHlSu"]').textContent = t('home_layout_scope_user');
			q('label[for="nuHlSs"]').textContent = t('home_layout_scope_shared');
			q('.nuHlRolesLbl').textContent = t('home_layout_roles');
			q('.nuHlRolesAll').textContent = t('home_layout_roles_all');
			(SV.roles || []).forEach(function (r) { q('label[for="nuHlR' + r.id + '"]').textContent = r.name; });
			q(scope === 'shared' ? '#nuHlSs' : '#nuHlSu').checked = true;
			var sync = function () { q('.nuHlRoles').classList.toggle('d-none', !q('#nuHlSs').checked); };
			wrap.addEventListener('change', sync);
			sync();
		}
		document.body.appendChild(wrap);
		wrap.addEventListener('hidden.bs.modal', function () { wrap.remove(); });
		var m = nuBs.modal(wrap);
		m.show();
		wrap.addEventListener('shown.bs.modal', function () { q(isNew ? '#nuHlBase' : '#nuHlName').focus(); });
		q('.nuHlSave').addEventListener('click', function () {
			var sc = wrap.querySelector('input[name="nuHlScope"]:checked');
			var body = {action: isNew ? 'layout_saveas' : 'layout_meta', name: q('#nuHlName').value, scope: sc ? sc.value : (isNew ? 'user' : cur.scope),
				roles: $$('.nuHlRole', wrap).filter(function (c) { return c.checked; }).map(function (c) { return c.value; }),
				preset: isNew ? q('#nuHlBase').value : '', keep_own: isNew && q('#nuHlKeep') ? q('#nuHlKeep').checked : false};
			post(body).then(function (j) {
				if (j.ok) { window.location.href = D.url; return; }
				var a = q('.nuHlErr'); a.textContent = j.message || t('home_saved_err'); a.classList.remove('d-none');
			});
		});
	}
	function post(body) {
		return NuUtil.post(D.url, body, {csrf: D.csrf, strict: true});
	}

	// ---------------------------------------------------------------- drawing (the same markup as the page, plus tools)
	function toolBtn(ic, label, fn, cls) {
		return el('button', {type: 'button', 'class': 'btn nuHeToolBtn' + (cls ? ' ' + cls : ''), title: label, 'aria-label': label, onclick: function (e) { e.stopPropagation(); fn(); }}, [icon(ic)]);
	}
	function tileTools(key, i, hidden) {
		return el('div', {'class': 'nuHeTools'}, [
			hidden ? null : toolBtn('bi-chevron-left', t('home_move_left'), function () { move(key, -1); }),
			hidden ? null : toolBtn('bi-chevron-right', t('home_move_right'), function () { move(key, 1); }),
			i.own ? toolBtn('bi-pencil', t('home_edit_tile'), function () { tileDialog(key); }) : null,
			hidden ? null : (L.fav.indexOf(key) >= 0
				? toolBtn('bi-star-fill', t('home_unfav'), function () { L.fav.splice(L.fav.indexOf(key), 1); changed(); render(); }, 'nuHeToolFav')
				: toolBtn('bi-star', t('home_fav_add'), function () { L.fav.push(key); changed(); render(); })),
			hidden ? toolBtn('bi-eye', t('home_show'), function () { show(key); })
				: toolBtn('bi-eye-slash', t('home_hide'), function () { removeKey(key); L.hidden.push(key); changed(); render(); }),
			i.own ? toolBtn('bi-trash', t('home_delete_tile'), function () {
				if (!window.confirm(t('home_delete_tile_confirm').replace('%s', i.label))) return;
				removeKey(key); delete L.custom[key]; changed(); render();
			}, 'nuHeToolDel') : null
		]);
	}
	function tileIcon(i, small) {
		var s = el('span', {'class': 'nu-tile-icon nuHomeIcon' + (small ? ' nuHomeIconSm' : '')}, [icon(i.icon)]);
		if (i.color) { s.style.color = i.color; s.style.backgroundColor = i.color + '1f'; }
		return s;
	}
	/** One tile as the page shows it in the chosen size; the dragged element is the column (grid) or the row (list). */
	function tileEl(key, hidden) {
		var i = info(key);
		if (!i) return null;
		var size = L.size, tools = tileTools(key, i, hidden);
		var fav = L.fav.indexOf(key) >= 0;
		var attrs = {'data-key': key, 'data-drag': 'tile', 'aria-label': i.label + (fav ? ' ★' : '') + ' – ' + t('home_drag'), tabindex: '0'};
		if (fav) attrs['data-fav'] = '1';
		// favourite: a star in the corner that stays visible (the tools with ★ show on hover)
		var mark = fav && !hidden ? el('span', {'class': 'nuHeFavMark', title: t('home_fav'), 'aria-hidden': 'true'}, [icon('bi-star-fill')]) : null;
		var cnd = L.custom[key] && L.custom[key].cond
			&& Object.keys(L.custom[key].cond).length ? el('span',
				{'class': 'nuHeCondMark', title: condText(L.custom[key].cond), 'aria-label': condText(L.custom[key].cond), role: 'img'},
				[icon('bi-funnel-fill')]) : null;
		if (isList(size)) {
			return el('div', Object.assign({'class': 'list-group-item d-flex align-items-center gap-3 nuHeItem'}, attrs), [tileIcon(i, false),
				el('span', {'class': 'flex-grow-1 min-w-0'}, [el('span', {'class': 'd-block text-body'}, [i.label, fav ? el('i', {'class': 'bi bi-star-fill ms-2 nuHeFavInline', 'aria-hidden': 'true'}) : null, cnd]), i.hint ? el('span', {'class': 'd-block small text-body-secondary', text: i.hint}) : null]), tools]);
		}
		var body = size === 'compact'
			? el('div', {'class': 'card-body d-flex align-items-center gap-2 py-2'}, [tileIcon(i, true), el('span', {'class': 'flex-grow-1 text-body text-truncate', text: i.label})])
			: el('div', {'class': 'card-body d-flex align-items-center gap-3'}, [tileIcon(i, false), el('div', {'class': 'flex-grow-1'}, [
				el('div', {'class': 'fs-5 fw-normal lh-sm text-body', text: i.label}), i.hint ? el('div', {'class': 'small text-body-secondary mt-1', text: i.hint}) : null])]);
		return el('div', Object.assign({'class': (size === 'compact' ? 'col-6 col-md-4 col-xl-3' : 'col-sm-6 col-lg-4') + ' nuHeItem'}, attrs), [
			el('div', {'class': 'card nu-tile h-100 shadow-sm' + (i.own ? ' nuHeOwn' : '')}, [body, mark, cnd, tools])]);
	}
	/** Tiles shown as list rows: List, Wide list, List in 2 columns. */
	function isList(size) { return size === 'list' || size === 'listwide' || size === 'list2'; }
	/** Container of tiles (group or hidden); data-list = group id or "__hidden". */
	function tileList(listId, keys, hidden) {
		var list = isList(L.size);
		var box = el('div',
			{'class': (list ? 'list-group shadow-sm nuHomeList' + (L.size === 'listwide' ? ' nuHomeListWide' : L.size === 'list2' ? ' nuHomeListWide nuHomeList2' : '') : 'row g-3') + ' nuHeDrop',
				'data-list': listId});
		keys.forEach(function (k) { var c = tileEl(k, hidden); if (c) box.appendChild(c); });
		box.appendChild(el('div', {'class': (list ? 'list-group-item ' : 'col-12 ') + 'nuHeEmpty small text-body-secondary', text: hidden ? t('home_hidden_hint') : t('home_drop_here')}));
		return box;
	}
	function groupEl(g) {
		var title = el('input', {'class': 'form-control nuHeGroupTitle', value: g.title, maxlength: '60', placeholder: t('home_group_untitled'), 'aria-label': t('home_group_title')});
		title.addEventListener('input', function () { g.title = title.value; changed(); });
		var tabSel = null;
		if (tabsOn()) {
			tabSel = el('select', {'class': 'form-select form-select-sm w-auto nuHeGroupTab', 'aria-label': t('home_group_tab'), title: t('home_group_tab')},
				L.tabs.map(function (tb) { return el('option', {value: tb.id, text: tb.title || t('home_group_untitled')}); }));
			tabSel.value = g.tab;
			tabSel.addEventListener('change', function () { g.tab = tabSel.value; changed(); render(); });
		}
		var mine = groupsOfTab(), gi = mine.indexOf(g);
		return el('section', {'class': 'nuHomeGroup nuHeGroup mb-4', 'data-id': g.id, 'data-drag': 'group'}, [
			el('div', {'class': 'nuHeGroupHead'}, [
				el('button', {type: 'button', 'class': 'btn nuHeGrip', title: t('home_drag'), 'aria-label': t('home_drag')}, [icon('bi-grip-vertical')]),
			title, tabSel,
			D.mode === 'level' ? toolBtn(g.cond && Object.keys(g.cond).length ? 'bi-funnel-fill' : 'bi-funnel', g.cond
				&& Object.keys(g.cond).length ? condText(g.cond) : t('home_u_cond_group'), function () { condDialog(g); }, g.cond
				&& Object.keys(g.cond).length ? 'nuHeCondOn' : '') : null,
			toolBtn('bi-arrow-up', t('home_move_up'), function () { swapGroup(g, -1); }, gi <= 0 ? 'disabled' : ''),
				toolBtn('bi-arrow-down', t('home_move_down'), function () { swapGroup(g, 1); }, gi < 0 || gi >= mine.length - 1 ? 'disabled' : ''),
				toolBtn('bi-trash', t('home_group_delete'), function () {
					if (g.tiles.length && !window.confirm(t('home_group_delete_confirm'))) return;
					L.hidden = L.hidden.concat(g.tiles); L.groups.splice(L.groups.indexOf(g), 1); changed(); render();
				}, 'nuHeToolDel')
			]),
			tileList(g.id, g.tiles, false)
		]);
	}
	function swapGroup(g, dir) {
		var mine = groupsOfTab(), i = mine.indexOf(g), other = mine[i + dir];
		if (!other) return;
		var a = L.groups.indexOf(g), b = L.groups.indexOf(other);
		L.groups[a] = other; L.groups[b] = g;
		changed(); render();
	}
	function groupsBox(tab) {
		var box = el('div', {'class': 'nuHeGroups', 'data-tab': tab});
		(tabsOn() ? L.groups.filter(function (g) { return g.tab === tab; }) : L.groups).forEach(function (g) { box.appendChild(groupEl(g)); });
		return box;
	}
	function addGroup() {
		var g = {id: newId('g_'), title: t('home_group_new'), tab: tabsOn() ? activeTab : '', tiles: []};
		L.groups.push(g);
		changed(); render();
		var inp = $('.nuHeGroup[data-id="' + g.id + '"] .nuHeGroupTitle', edit);
		if (inp) { inp.focus(); inp.select(); inp.scrollIntoView({block: 'center'}); }
	}
	function addTab() {
		var id = newId('t_');
		if (!L.tabs.length) L.groups.forEach(function (g) { g.tab = id; });   // the first tab takes all groups
		L.tabs.push({id: id, title: t('home_tab_new')});
		activeTab = id;
		changed(); render();
		var inp = $('.nuHeTab.active .nuHeTabInput', edit);
		if (inp) { inp.focus(); inp.select(); }
	}
	function tabBar() {
		var ul = el('ul', {'class': 'nav nav-tabs nuHomeTabs nuHeTabs', role: 'tablist', 'data-list': '__tabs'});
		L.tabs.forEach(function (tb, ti) {
			var on = tb.id === activeTab;
			var inner;
			if (on) {
				var inp = el('input',
					{'class': 'nuHeTabInput', value: tb.title, maxlength: '40', placeholder: t('home_group_untitled'), 'aria-label': t('home_tab_title'), size: String(Math.max(4, (tb.title || '').length + 1))});
				inp.addEventListener('input', function () { tb.title = inp.value; inp.size = Math.max(4, inp.value.length + 1); changed(); });
				inp.addEventListener('change', function () { $$('.nuHeGroupTab option[value="' + tb.id + '"]', edit).forEach(function (o) { o.textContent = tb.title || t('home_group_untitled'); }); });
				inner = [el('span', {'class': 'nuHeGrip nuHeTabGrip', title: t('home_drag')}, [icon('bi-grip-vertical')]), inp,
					toolBtn('bi-chevron-left', t('home_move_left'), function () { if (ti > 0) { L.tabs.splice(ti - 1, 0, L.tabs.splice(ti, 1)[0]); changed(); render(); } }, ti === 0 ? 'disabled' : ''),
					toolBtn('bi-chevron-right', t('home_move_right'),
						function () { if (ti < L.tabs.length - 1) { L.tabs.splice(ti + 1, 0, L.tabs.splice(ti, 1)[0]); changed(); render(); } },
						ti === L.tabs.length - 1 ? 'disabled' : ''),
					toolBtn('bi-x-lg', t('home_tab_delete'), function () {
						var mine = L.groups.filter(function (g) { return g.tab === tb.id; });
						if (mine.length && L.tabs.length > 1 && !window.confirm(t('home_tab_delete_confirm'))) return;
						L.tabs.splice(ti, 1);
						mine.forEach(function (g) { g.tab = L.tabs.length ? L.tabs[0].id : ''; });
						activeTab = L.tabs.length ? L.tabs[Math.max(0, ti - 1)].id : '';
						changed(); render();
					}, 'nuHeToolDel')];
			} else {
				inner = [el('span', {'class': 'nuHeGrip nuHeTabGrip', 'aria-hidden': 'true'}, [icon('bi-grip-vertical')]), el('span', {text: tb.title || t('home_group_untitled')})];
			}
			var link = el('div', {'class': 'nav-link d-flex align-items-center gap-1' + (on ? ' active' : ''), role: 'tab', tabindex: on ? '-1' : '0', 'aria-selected': on ? 'true' : 'false'}, inner);
			var li = el('li', {'class': 'nav-item nuHeTab' + (on ? ' active' : ''), 'data-id': tb.id, 'data-drag': 'tab'}, [link]);
			if (!on) {
				var go = function () { activeTab = tb.id; render(); };
				link.addEventListener('click', go);
				link.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
			}
			ul.appendChild(li);
		});
		ul.appendChild(el('li', {'class': 'nav-item nuHeTabAdd'},
			[el('button', {type: 'button', 'class': 'nav-link', id: 'nuHomeAddTab', title: t('home_add_tab'), 'aria-label': t('home_add_tab'), onclick: addTab}, [icon('bi-plus-lg')])]));
		return ul;
	}

	function render() {
		var y = window.scrollY;
		edit.textContent = '';
		var displaySel = el('select', {'class': 'form-select form-select-sm w-auto', id: 'nuHomeDisplay', 'aria-label': t('home_display')}, [
			el('option', {value: 'groups', text: t('home_display_groups')}), el('option', {value: 'tabs', text: t('home_display_tabs')})]);
		displaySel.value = L.display;
		displaySel.addEventListener('change', function () { L.display = displaySel.value; if (!activeTab && L.tabs[0]) activeTab = L.tabs[0].id; changed(); render(); });
		if (editFav && !L.fav.length) editFav = false;
		edit.classList.toggle('nuHeFavOnly', editFav);
		if (L.display === 'tabs') {
			edit.appendChild(tabBar());
			if (!L.tabs.length) edit.appendChild(el('div', {'class': 'small text-body-secondary pt-2', text: t('home_tabs_hint')}));
			var panes = el('div', {'class': 'pt-3'});
			if (tabsOn()) L.tabs.forEach(function (tb) { var p = groupsBox(tb.id); p.hidden = tb.id !== activeTab; panes.appendChild(p); });
			else panes.appendChild(groupsBox(''));
			edit.appendChild(panes);
		} else {
			edit.appendChild(groupsBox(''));
		}

		$$('[data-bs-toggle="tooltip"]', edit).forEach(function (e) { nuBs.tooltip(e); });
		window.scrollTo(0, y);
		drawPanel();                                             // the panel's list of tiles to add, the state
	}

	// ---------------------------------------------------------------- the panel while editing: tiles to add, structure, Start from, Save
	function editPanel() {
		var secs = [el('p', {'class': 'nuHomeVpHelp pt-3 mb-0', text: t('home_c_edit_help')})];
		// tiles that are not on the page (hidden ones): search, + puts it into the first group of the open tab
		var list = el('div', {'class': 'list-group nuHomeAddList', id: 'nuHomeAddList'});
		L.hidden.forEach(function (k) {
			var i = info(k);
			if (!i) return;
			list.appendChild(el('div', {'class': 'list-group-item d-flex align-items-center gap-2 nuHomeAddItem', 'data-key': k,
				'data-q': NuUtil.fold(i.label + ' ' + i.hint)}, [tileIcon(i, true),
				el('span', {'class': 'flex-grow-1 min-w-0'}, [el('span', {'class': 'd-block text-truncate', text: i.label}),
					el('span', {'class': 'd-block small text-body-secondary text-truncate', text: i.own ? t('home_c_own') : i.hint})]),
				i.own ? el('button', {type: 'button', 'class': 'btn btn-sm nuHeToolBtn', 'data-f': 'edt:' + k, title: t('home_edit_tile'), 'aria-label': t('home_edit_tile'),
					onclick: function () { tileDialog(k); }}, [icon('bi-pencil')]) : null,
				el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-primary nuHomeAddBtn', 'data-f': 'add:' + k, title: tf('home_c_add_x', i.label),
					'aria-label': tf('home_c_add_x', i.label), onclick: function () { show(k); var q = $('#nuHomeAddSearch', vp); if (q) q.focus(); }}, [icon('bi-plus-lg')])]));
		});
		var none = el('p', {'class': 'nuHomeVpHelp', id: 'nuHomeAddNone', text: t(list.children.length ? 'home_c_add_nomatch' : 'home_c_all_shown')});
		var q = el('input', {type: 'search', 'class': 'form-control form-control-sm', id: 'nuHomeAddSearch', 'data-f': 'addq', placeholder: t('home_c_add_search'),
			'aria-label': t('home_c_add_search'), value: VP.addQ || ''});
		var filterAdd = function () {
			var w = NuUtil.fold(VP.addQ).split(/\s+/).filter(Boolean), n = 0;
			Array.prototype.forEach.call(list.children, function (r) {
				var on = w.every(function (x) { return r.getAttribute('data-q').indexOf(x) >= 0; });
				r.hidden = !on;
				if (on) n++;
			});
			list.hidden = !n; none.hidden = n > 0;
		};
		q.addEventListener('input', function () { VP.addQ = q.value; filterAdd(); });
		filterAdd();
		secs.push(el('section', {'class': 'nuHomeVpSec'}, [lbl('home_c_add_tiles'), q, el('div', {'class': 'mt-2'}, [list, none]),
			el('p', {'class': 'nuHomeVpHelp', text: t('home_c_add_hint')}),
			el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary mt-2', id: 'nuHomeAddTile', 'data-f': 'owntile', onclick: function () { tileDialog(null); }},
				[icon('bi-plus-square me-1'), t('home_add_tile')])]));
		// structure: groups or tabs, + group, + tab, the favourites filter
		var displaySel = el('select', {'class': 'form-select form-select-sm', id: 'nuHomeDisplay', 'data-f': 'display'}, [
			el('option', {value: 'groups', text: t('home_display_groups')}), el('option', {value: 'tabs', text: t('home_display_tabs')})]);
		displaySel.value = L.display;
		displaySel.addEventListener('change', function () { L.display = displaySel.value; if (!activeTab && L.tabs[0]) activeTab = L.tabs[0].id; changed(); render(); });
		secs.push(el('section', {'class': 'nuHomeVpSec'}, [lbl('home_c_structure'),
			el('label', {'class': 'form-label small mb-1', 'for': 'nuHomeDisplay', text: t('home_display')}), displaySel,
			el('div', {'class': 'd-flex flex-wrap gap-2 mt-2'}, [
				el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', id: 'nuHomeAddGroup', 'data-f': 'addgroup', onclick: addGroup},
					[icon('bi-collection me-1'), t('home_add_group')]),
				L.display === 'tabs' ? el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', id: 'nuHomeAddTabP', 'data-f': 'addtab', onclick: addTab},
					[icon('bi-plus-lg me-1'), t('home_add_tab')]) : null,
				el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary nuHomeFavBtn' + (editFav ? ' active' : ''), id: 'nuHomeEditFav', 'data-f': 'favonly',
					'aria-pressed': editFav ? 'true' : 'false', disabled: L.fav.length ? null : 'disabled', title: L.fav.length ? t('home_fav_only') : t('home_fav_none_edit'),
					onclick: function () { editFav = !editFav; render(); }}, [icon(editFav ? 'bi-star-fill me-1' : 'bi-star me-1'), t('home_fav')])])]));
		if (Object.keys(D.presets || {}).length || pfNote) secs.push(el('section', {'class': 'nuHomeVpSec'}, [lbl('home_start_from'),
			Object.keys(D.presets || {}).length ? startFromMenu() : null, pfNote ? pfNoteEl() : null]));
		return secs;
	}
	function editFoot() {
		return [el('span', {'class': 'nuHomeVpDirty' + (dirty ? ' nuHomeVpDirtyOn' : ''), id: 'nuHomeEditState', role: 'status', text: t(dirty ? 'home_c_unsaved' : 'home_c_nochange')}),
			el('span', {'class': 'd-inline-flex gap-2 ms-auto'}, [
				el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', id: 'nuHomeCancel', 'data-f': 'cancel', onclick: function () { closePanel(); }}, [t('cancel')]),
				el('button', {type: 'button', 'class': 'btn btn-sm btn-primary', id: 'nuHomeSave', 'data-f': 'save', 'data-nu-save': true, onclick: save}, [icon('bi-check-lg me-1'), t('save')])])];
	}

	// ---------------------------------------------------------------- moving with buttons
	function show(key) {
		removeKey(key);
		targetGroup(true).tiles.push(key);
		changed(); render();
	}
	function move(key, dir) {
		L.groups.forEach(function (g) {
			var i = g.tiles.indexOf(key), j = i + dir;
			if (i < 0 || j < 0 || j >= g.tiles.length) return;
			g.tiles.splice(i, 1); g.tiles.splice(j, 0, key);
		});
		changed(); render();
		var t2 = $('.nuHeItem[data-key="' + key + '"]', edit);
		if (t2) t2.focus();
	}

	// ---------------------------------------------------------------- drag and drop (mouse, pen and touch – pointer events)
	// Tiles move between groups and Hidden, groups within / between tabs (drop on a tab title), tabs along the tab bar.
	// Touch: hold for a moment, then drag (a quick swipe still scrolls). The element itself moves through the page while
	// dragging (a copy follows the pointer), the layout is read back from the page when it is dropped.
	var P = null;                        // pending press: {x, y, item, type, id, timer, touch}
	var G = null;                        // active drag: {item, type, ghost, dx, dy, tabTimer, overTab, lastX, lastY, scroll}
	var HOLD = 280, SLOP_TOUCH = 8, SLOP_MOUSE = 5;

	function dragItem(target) {
		if (!target.closest) return null;
		var tab = target.closest('.nuHeTab[data-drag]');
		if (tab) return target.closest('input') && !target.closest('.nuHeGrip') ? null : tab;
		var grip = target.closest('.nuHeGrip');
		if (grip) return grip.closest('[data-drag="group"]');
		if (target.closest('button, input, select, a, .dropdown-menu')) return null;
		return target.closest('[data-drag="tile"]');
	}
	edit.addEventListener('pointerdown', function (e) {
		if (e.button !== 0 || G) return;
		var item = dragItem(e.target);
		if (!item) return;
		var touch = e.pointerType === 'touch';
		P = {x: e.clientX, y: e.clientY, item: item, type: item.getAttribute('data-drag'), id: e.pointerId, touch: touch, timer: null};
		if (touch) P.timer = setTimeout(function () { if (P) { begin(P.x, P.y); if (navigator.vibrate) navigator.vibrate(15); } }, HOLD);
		else if (P.type !== 'tab') e.preventDefault();          // no text selection while dragging with the mouse
	});
	document.addEventListener('pointermove', function (e) {
		if (P && e.pointerId === P.id && !G) {
			var d = Math.abs(e.clientX - P.x) + Math.abs(e.clientY - P.y);
			if (P.touch) { if (d > SLOP_TOUCH) cancelPress(); return; }   // moved before the hold: the page scrolls
			if (d > SLOP_MOUSE) begin(e.clientX, e.clientY);
			else return;
		}
		if (G && e.pointerId === G.id) { e.preventDefault(); moveTo(e.clientX, e.clientY); }
	}, {passive: false});
	document.addEventListener('touchmove', function (e) { if (G) e.preventDefault(); }, {passive: false});   // no scrolling while a tile is held
	document.addEventListener('pointerup', function (e) { if (G && e.pointerId === G.id) finish(true); else cancelPress(); });
	document.addEventListener('pointercancel', function () { if (G) finish(true); else cancelPress(); });
	document.addEventListener('keydown', function (e) { if (G && e.key === 'Escape') { e.preventDefault(); finish(false); } });
	edit.addEventListener('contextmenu', function (e) { if (G || (P && P.touch)) e.preventDefault(); });   // long press on touch screens
	function cancelPress() { if (P && P.timer) clearTimeout(P.timer); P = null; }

	function begin(x, y) {
		var item = P.item, type = P.type, id = P.id;
		if (P.timer) clearTimeout(P.timer);
		P = null;
		var r = item.getBoundingClientRect(), ghost;
		if (type === 'group') {                                   // a small label instead of the whole group
			var gt = $('.nuHeGroupTitle', item);
			ghost = el('div', {'class': 'nuHeGhost nuHeGhostLabel'}, [icon('bi-collection me-2'), (gt && gt.value) || t('home_group_untitled')]);
			r = {left: x - 20, top: y - 18, width: 0, height: 0};
		} else {
			ghost = item.cloneNode(true);
			ghost.classList.add('nuHeGhost');
			ghost.removeAttribute('data-drag');
			ghost.style.width = r.width + 'px';
			ghost.style.height = r.height + 'px';
		}
		document.body.appendChild(ghost);
		G = {item: item, type: type, id: id, ghost: ghost, dx: x - r.left, dy: y - r.top, tabTimer: null, overTab: null, lastX: x, lastY: y, scroll: 0};
		item.classList.add('nuHePlaceholder');
		document.body.classList.add('nuHeDragging', 'nuHeDrag-' + type);
		moveTo(x, y);
		autoScroll();
	}
	function autoScroll() {
		if (!G) return;
		var edge = 70, v = 0;
		if (G.lastY < edge) v = -Math.ceil((edge - G.lastY) / 5);
		else if (G.lastY > window.innerHeight - edge) v = Math.ceil((G.lastY - (window.innerHeight - edge)) / 5);
		if (v) { window.scrollBy(0, v); moveTo(G.lastX, G.lastY); }
		G.scroll = requestAnimationFrame(autoScroll);
	}
	/** Where the dragged element goes: before the first sibling that lies after the pointer (reading order), else at the end. */
	function insertIn(box, items, x, y, axis) {
		var before = null;
		for (var i = 0; i < items.length; i++) {
			var it = items[i];
			if (it === G.item) continue;
			var r = it.getBoundingClientRect();
			var after = axis === 'x' ? x < r.left + r.width / 2
				: axis === 'y' ? y < r.top + r.height / 2
				: (y < r.top || (y <= r.bottom && x < r.left + r.width / 2));
			if (after) { before = it; break; }
		}
		if (before) { if (G.item.nextElementSibling !== before) box.insertBefore(G.item, before); }
		else {
			var tail = $(':scope > .nuHeEmpty', box);              // the hint stays last
			if (tail) { if (G.item.nextElementSibling !== tail) box.insertBefore(G.item, tail); }
			else if (box.lastElementChild !== G.item) box.appendChild(G.item);
		}
	}
	function moveTo(x, y) {
		G.lastX = x; G.lastY = y;
		G.ghost.style.left = (x - G.dx) + 'px';
		G.ghost.style.top = (y - G.dy) + 'px';
		var under = document.elementFromPoint(x, y);
		if (!under) return;
		$$('.nuHeOver', edit).forEach(function (b) { b.classList.remove('nuHeOver'); });
		// over a tab title: tiles and groups open that tab after a moment (a group dropped there moves to it)
		var tabLi = G.type !== 'tab' && under.closest ? under.closest('.nuHeTab:not(.active)') : null;
		if (tabLi !== G.overTab) {
			clearTimeout(G.tabTimer);
			G.overTab = tabLi;
			if (tabLi) G.tabTimer = setTimeout(function () { if (G && G.overTab === tabLi) openTabWhileDragging(tabLi.getAttribute('data-id')); }, 450);
		}
		if (tabLi) { tabLi.classList.add('nuHeOver'); return; }
		var box;
		if (G.type === 'tile') {
			box = under.closest ? under.closest('.nuHeDrop') : null;
			if (!box) return;
			box.classList.add('nuHeOver');
			insertIn(box, $$('.nuHeItem', box), x, y, L.size === 'list' || L.size === 'listwide' ? 'y' : 'grid');   // list2: row by row like the grid
		} else if (G.type === 'group') {
			box = under.closest ? under.closest('.nuHeGroups') : null;
			if (!box || box.hidden) return;
			insertIn(box, $$(':scope > .nuHeGroup', box), x, y, 'y');
		} else {
			box = under.closest ? under.closest('.nuHeTabs') : null;
			if (!box) return;
			insertIn(box, $$(':scope > .nuHeTab', box), x, y, 'x');
			var add = $('.nuHeTabAdd', box);
			if (add && box.lastElementChild !== add) box.appendChild(add);
		}
	}
	function openTabWhileDragging(id) {
		$$('.nuHeTab', edit).forEach(function (li) {
			var on = li.getAttribute('data-id') === id;
			li.classList.toggle('active', on);
			var a = $('.nav-link', li); if (a) a.classList.toggle('active', on);
		});
		$$('.nuHeGroups[data-tab]', edit).forEach(function (p) { if (p.getAttribute('data-tab') !== '') p.hidden = p.getAttribute('data-tab') !== id; });
		activeTab = id;
		if (G && G.type === 'group') {                            // the group goes to the end of the opened tab
			var pane = $('.nuHeGroups[data-tab="' + id + '"]', edit);
			if (pane) pane.appendChild(G.item);
		}
	}
	function finish(keep) {
		var g = G;
		G = null;
		cancelAnimationFrame(g.scroll);
		clearTimeout(g.tabTimer);
		g.ghost.remove();
		g.item.classList.remove('nuHePlaceholder');
		document.body.classList.remove('nuHeDragging', 'nuHeDrag-tile', 'nuHeDrag-group', 'nuHeDrag-tab');
		if (keep) readBack(g);
		render();
		var focus = g.type === 'tile' ? $('.nuHeItem[data-key="' + g.item.getAttribute('data-key') + '"]', edit) : null;
		if (focus) focus.focus({preventScroll: true});
	}
	/** The page after a drop → the layout (tiles per group and hidden, group order and tab, tab order). */
	function readBack(g) {
		if (g.type === 'tile') {
			var key = g.item.getAttribute('data-key'), box = g.item.parentNode;
			if (!box || !box.getAttribute) return;
			var keys = $$('.nuHeItem', box).map(function (i) { return i.getAttribute('data-key'); });
			removeKey(key);
			var listId = box.getAttribute('data-list');
			var target = listId === '__hidden' ? L.hidden : (L.groups.filter(function (x) { return x.id === listId; })[0] || {}).tiles;
			if (!target) return;
			target.length = 0;
			keys.forEach(function (k) { target.push(k); });
		} else if (g.type === 'group') {
			var order = [];
			$$('.nuHeGroups', edit).forEach(function (p) {
				var tab = p.getAttribute('data-tab');
				$$(':scope > .nuHeGroup', p).forEach(function (s) {
					var grp = L.groups.filter(function (x) { return x.id === s.getAttribute('data-id'); })[0];
					if (!grp) return;
					if (tabsOn()) grp.tab = tab;
					order.push(grp);
				});
			});
			L.groups.forEach(function (x) { if (order.indexOf(x) < 0) order.push(x); });
			L.groups = order;
		} else {
			var ids = $$('.nuHeTab', edit).map(function (li) { return li.getAttribute('data-id'); });
			L.tabs.sort(function (a, b) { return ids.indexOf(a.id) - ids.indexOf(b.id); });
		}
		changed();
	}

	// ---------------------------------------------------------------- Done / Cancel / Reset
	/** Tile size / display chosen in Customise → the view (size and display are derived from it on the server). */
	var LEGACY = {large: {style: 'large'}, compact: {style: 'compact'}, list: {style: 'list', listCols: '1', listWidth: 'readable'},
		listwide: {style: 'list', listCols: '1', listWidth: 'full'}, list2: {style: 'list', listCols: '2'}};
	function save() {
		var b = $('#nuHomeSave');
		b.disabled = true;
		L.view = Object.assign({}, D.layout.view || {}, L.view || {});
		if (L.size !== D.layout.size && LEGACY[L.size]) Object.assign(L.view, LEGACY[L.size]);
		if (L.display !== D.layout.display) L.view.nav = L.display === 'tabs' ? 'tabs' : 'groups';
		post({action: 'layout', layout: L}).then(function (j) {
			if (j.ok) { dirty = false; window.location.href = D.url; return; }
			b.disabled = false;
			if (j.demo) { window.alert(j.message); return; }              // demo mode: "Not available in the demo."
			var msgs = Array.isArray(j.errors) ? j.errors : Object.keys(j.errors || {}).map(function (k) { return ((L.custom[k] || {}).label || k) + ': ' + j.errors[k]; });
			window.alert(t('home_saved_err') + '\n' + msgs.join('\n'));
		}).catch(function (e) { b.disabled = false; window.alert(t('home_saved_err') + ' ' + e.message); });
	}
	// ---------------------------------------------------------------- profiles: Start from (in place of Reset)
	/** A profile of D.presets as an edit copy – own tiles of "from" along with keep (same rules as NuHome::presetLayout()). */
	function presetLayout(id, from, keep) {
		var l = clone(D.presets[id].layout);
		if (Array.isArray(l.custom)) l.custom = {};
		l.fav = Array.isArray(l.fav) ? l.fav : [];
		l.tabs = l.tabs || [];
		var custom = keep && from && from.custom && !Array.isArray(from.custom) ? from.custom : {};
		var own = Object.keys(custom);
		if (own.length) {
			l.custom = clone(custom);
			var box = l.groups.filter(function (g) { return g.id === 'g_own'; })[0];
			if (!box) { box = {id: 'g_own', title: t('home_pf_g_own'), tab: l.tabs[0] ? l.tabs[0].id : '', tiles: []}; l.groups.unshift(box); }
			own.forEach(function (k) { if ((from.hidden || []).indexOf(k) >= 0) l.hidden.push(k); else box.tiles.push(k); });
			(from.fav || []).forEach(function (k) { if (own.indexOf(k) >= 0 && l.fav.indexOf(k) < 0) l.fav.push(k); });
		}
		return l;
	}
	/** Own tiles to take along: those of the edit copy, else those of the saved layout (a profile without them was loaded before). */
	function ownSource() { return Object.keys(L.custom || {}).length ? L : baseL; }
	function ownNames(l) {
		var c = l && l.custom && !Array.isArray(l.custom) ? l.custom : {}, n = Object.keys(c).map(function (k) { return c[k].label; });
		return n.length > 3 ? n.slice(0, 3).join(', ') + ', …' : n.join(', ');
	}
	/** Numbers of the edit copy for the strip (tiles that can be drawn). */
	function layoutCounts(l) {
		var groups = l.groups.filter(function (g) { return g.tiles.some(function (k) { return !!info(k); }); });
		var tiles = 0;
		groups.forEach(function (g) { g.tiles.forEach(function (k) { if (info(k)) tiles++; }); });
		var tabs = l.display !== 'tabs' ? 0 : (l.tabs.length ? l.tabs.filter(function (tb) { return groups.some(function (g) { return g.tab === tb.id; }); }).length : groups.length);
		return {tabs: tabs, groups: groups.length, tiles: tiles, hidden: l.hidden.length};
	}
	function countsText(c) { return c.tabs > 1 ? tf('home_pf_counts_tabs', c.tabs, c.groups, c.tiles, c.hidden) : tf('home_pf_counts', c.groups, c.tiles, c.hidden); }
	/** Customise → Start from ▾: the profiles; a click replaces the edit copy – Undo in the strip, Done saves. */
	function startFromMenu() {
		var names = ownNames(ownSource());
		var toggle = el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary dropdown-toggle', id: 'nuHomeStartFrom', 'data-bs-toggle': 'dropdown',
			'data-bs-auto-close': 'outside', 'aria-expanded': 'false', title: t('home_start_from_tip'), 'data-bs-popper-config': '{"strategy":"fixed"}', 'data-f': 'startfrom'},
			[icon('bi-layers me-1'), t('home_start_from_pick')]);
		var items = [el('li', {}, [el('h6', {'class': 'dropdown-header', text: t('home_pf_menu_head')})])];
		Object.keys(D.presets || {}).forEach(function (id) {
			var p = D.presets[id];
			items.push(el('li', {}, [el('button', {type: 'button', 'class': 'dropdown-item nuHeStartItem', 'data-preset': id, onclick: function () {
				var dd = nuBs.dropdown(toggle);
				if (dd) dd.hide();
				applyPreset(id);
			}}, [
				el('span', {'class': 'nuHeStartIcon'}, [icon(p.icon)]),
				el('span', {'class': 'min-w-0 flex-grow-1'}, [el('span', {'class': 'd-block', text: p.label}), el('span', {'class': 'd-block small text-body-secondary', text: p.hint})]),
				el('span', {'class': 'small text-body-secondary text-nowrap ms-2', text: tf('home_pf_n_tiles', p.counts.tiles)})])]));
		});
		if (names) {
			var cb = el('input', {'class': 'form-check-input', type: 'checkbox', role: 'switch', id: 'nuHomeKeepOwn', checked: keepOwn ? 'checked' : null});
			cb.addEventListener('change', function () { keepOwn = cb.checked; });
			items.push(el('li', {}, [el('hr', {'class': 'dropdown-divider'})]));
			items.push(el('li', {'class': 'px-3 py-1'}, [el('div', {'class': 'form-check form-switch mb-0'}, [cb,
				el('label', {'class': 'form-check-label small', 'for': 'nuHomeKeepOwn', text: tf('home_pf_keep_own', names)})])]));
		}
		return el('div', {'class': 'dropdown'}, [toggle, el('ul', {'class': 'dropdown-menu shadow nuHeStartMenu'}, items)]);
	}
	function applyPreset(id) {
		var p = D.presets[id];
		if (!p) return;
		prevEdit = {L: clone(L), dirty: dirty, activeTab: activeTab};
		L = presetLayout(id, ownSource(), keepOwn);
		activeTab = L.tabs[0] ? L.tabs[0].id : '';
		editFav = false;                                         // the favourites filter could hide everything
		changed();
		pfNote = {icon: p.icon, text: tf('home_pf_loaded', p.label, countsText(layoutCounts(L)))
			+ (Object.keys(L.custom).length ? ' ' + t('home_pf_loaded_own') : '') + ' ' + t('home_pf_not_saved')};
		render();
		window.scrollTo(0, 0);
	}
	function undoPreset() {
		if (!prevEdit) return;
		L = prevEdit.L; dirty = prevEdit.dirty; activeTab = prevEdit.activeTab;
		prevEdit = null; pfNote = null;
		render();
	}
	function pfNoteEl() {
		return el('div', {'class': 'alert alert-info d-flex align-items-start gap-2 py-2 px-3 small mt-2 mb-0 nuHeNote', role: 'status'}, [
			icon(pfNote.icon + ' mt-1'), el('div', {'class': 'flex-grow-1', text: pfNote.text}),
			prevEdit ? el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-primary py-0 text-nowrap', id: 'nuHomeUndo', onclick: undoPreset},
				[icon('bi-arrow-90deg-left me-1'), t('home_pf_undo')]) : null,
			el('button', {type: 'button', 'class': 'btn-close btn-sm ms-1', 'aria-label': t('close'), onclick: function () { pfNote = null; render(); }})]);
	}

	// ---------------------------------------------------------------- conditions of tiles and groups (user start pages)
	var COND = ['permission', 'team', 'department', 'position'];
	/** Who sees a tile / group: one field per kind (values separated by commas, suggestions from D.cond); value() → {kind: [values]}. */
	function condFields(cond) {
		var inputs = {};
		var rows = COND.map(function (k) {
			var id = 'htCond_' + k, list = 'htCondList_' + k;
			inputs[k] = el('input',
				{'class': 'form-control form-control-sm', id: id, value: (cond[k] || []).join(', '), list: list, autocomplete: 'off', spellcheck: 'false', placeholder: t('home_u_cond_values')});
			return el('div', {'class': 'col-sm-6'}, [el('label', {'class': 'form-label small mb-1', 'for': id, text: t('home_u_cond_' + k)}), inputs[k],
				el('datalist', {id: list}, ((D.cond || {})[k] || []).map(function (v) { return el('option', {value: v}); }))]);
		});
		// custom user fields: one row per field, stored as cond.fields = {code: [values]}
		var fin = {};
		((D.cond || {}).fields || []).forEach(function (fd) {
			var id = 'htCondF_' + fd.code, list = 'htCondFList_' + fd.code;
			fin[fd.code] = el('input',
				{'class': 'form-control form-control-sm', id: id, value: ((cond.fields || {})[fd.code] || []).join(', '), list: list, autocomplete: 'off',
					spellcheck: 'false', placeholder: t('home_u_cond_values')});
			rows.push(el('div', {'class': 'col-sm-6'}, [el('label', {'class': 'form-label small mb-1', 'for': id, text: fd.label}), fin[fd.code],
				el('datalist', {id: list}, (fd.values || []).map(function (v) { return el('option', {value: v}); }))]));
		});
		var box = el('fieldset', {'class': 'border rounded p-2 mb-2 nuHeCond'}, [el('legend', {'class': 'float-none w-auto px-1 mb-0 small fw-semibold'}, [icon('bi-funnel me-1'), t('home_u_cond')]),
			el('div', {'class': 'form-text mt-0 mb-2', text: t('home_u_cond_hint')}), el('div', {'class': 'row g-2'}, rows)]);
		var split = function (s) { return s.split(',').map(function (x) { return x.trim(); }).filter(function (x, i, a) { return x && a.indexOf(x) === i; }).slice(0, 20); };
		return {el: box, value: function () {
			var out = {};
			COND.forEach(function (k) {
				var v = split(inputs[k].value);
				if (v.length) out[k] = v;
			});
			var fv = {};
			Object.keys(fin).forEach(function (c) { var v = split(fin[c].value); if (v.length) fv[c] = v; });
			if (Object.keys(fv).length) out.fields = fv;
			return out;
		}};
	}
	function condText(cond) {
		var labels = {};
		((D.cond || {}).fields || []).forEach(function (fd) { labels[fd.code] = fd.label; });
		return COND.filter(function (k) { return cond[k] && cond[k].length; }).map(function (k) { return t('home_u_cond_' + k) + ': ' + cond[k].join(', '); })
			.concat(Object.keys(cond.fields || {}).map(function (c) { return (labels[c] || c) + ': ' + cond.fields[c].join(', '); })).join(' · ');
	}
	/** The conditions of a group (a small dialog). */
	function condDialog(g) {
		var f = condFields(g.cond || {});
		var ok = el('button', {type: 'button', 'class': 'btn btn-primary btn-sm'}, [t('ok')]);
		var m = el('div', {'class': 'modal fade', tabindex: '-1', 'aria-labelledby': 'nuHomeCondTitle', 'aria-hidden': 'true'}, [
			el('div', {'class': 'modal-dialog'}, [el('div', {'class': 'modal-content'}, [
				el('div', {'class': 'modal-header py-2'}, [el('h2', {'class': 'modal-title h6', id: 'nuHomeCondTitle', text: t('home_u_cond_group') + (g.title ? ': ' + g.title : '')}),
					el('button', {type: 'button', 'class': 'btn-close', 'data-bs-dismiss': 'modal', 'aria-label': t('close')})]),
				el('div', {'class': 'modal-body'}, [f.el]),
				el('div', {'class': 'modal-footer py-2'}, [el('button', {type: 'button', 'class': 'btn btn-outline-secondary btn-sm', 'data-bs-dismiss': 'modal', text: t('cancel')}), ok])])])]);
		document.body.appendChild(m);
		var md = nuBs.modal(m);
		m.addEventListener('hidden.bs.modal', function () { md.dispose(); m.remove(); });
		ok.addEventListener('click', function () {
			var v = f.value();
			if (Object.keys(v).length) g.cond = v; else delete g.cond;
			changed(); md.hide(); render();
		});
		md.show();
	}

	// ---------------------------------------------------------------- own tile dialog
	var modal = null;
	function tileDialog(key) {
		var c = key ? clone(L.custom[key]) : {label: '', hint: '', icon: 'bi-star', color: '', kind: 'builtin', target: '', record: '', run: 'window', newtab: false};
		if (modal) { modal.dispose(); $('#nuHomeTileModal').remove(); }
		var field = function (id, label, control, hint) {
			return el('div', {'class': 'mb-2 nuHomeField', 'data-for': id}, [el('label', {'class': 'form-label small mb-1', 'for': id, text: label}), control,
				hint ? el('div', {'class': 'form-text', text: hint}) : null]);
		};
		var inp = function (id, v, attrs) { return el('input', Object.assign({'class': 'form-control form-control-sm', id: id, value: v || ''}, attrs || {})); };
		var sel = function (id, opts, v) {
			var s = el('select', {'class': 'form-select form-select-sm', id: id}, opts.map(function (o) { return el('option', {value: o[0], text: o[1]}); }));
			s.value = v || (opts[0] ? opts[0][0] : ''); return s;
		};
		var label = inp('htLabel', c.label, {maxlength: '60', required: true});
		var hint = inp('htHint', c.hint, {maxlength: '120'});
		var dl = el('datalist', {id: 'htIcons'}, D.icons.map(function (i) { return el('option', {value: i}); }));
		// a form tile: an empty icon = the form's icon (shown as placeholder) – also for the plain table / window icon of older pages
		var follows = c.kind === 'form' && FORM_DEFAULT_ICONS.indexOf(c.icon || '') >= 0;
		var ic = inp('htIcon', follows || !key ? '' : c.icon, {list: 'htIcons', spellcheck: 'false', autocomplete: 'off'});
		var preview = el('span', {'class': 'input-group-text'}, [icon(c.icon)]);
		var icHint = el('div', {'class': 'form-text', id: 'htIconHint', text: t('home_tile_icon_form')});
		var syncIcon = function () {
			var isForm = kind ? kind.value === 'form' : c.kind === 'form';
			var fid = form ? form.value : c.target;
			ic.placeholder = isForm ? formIcon(fid) : 'bi-star';
			icHint.hidden = !isForm;
			preview.firstChild.className = 'bi ' + (ic.value.trim() || (isForm ? formIcon(fid) : 'bi-star'));
		};
		ic.addEventListener('input', syncIcon);
		var color = inp('htColor', c.color || '#2563eb', {type: 'color'});
		color.className = 'form-control form-control-color form-control-sm';
		var noColor = el('input', {'class': 'form-check-input', type: 'checkbox', id: 'htNoColor'});
		noColor.checked = !c.color;
		var kinds = [['form', t('home_kind_form')], ['report', t('home_kind_report')], ['page', t('home_kind_page')], ['procedure', t('home_kind_procedure')], ['url', t('home_kind_url')]];
		if (!(D.reports || []).length && c.kind !== 'report') kinds.splice(1, 1);
		if (!key && Object.keys(D.catalog || {}).length) kinds.unshift(['builtin', t('home_kind_builtin')]);   // a page / action of nuBuilder Next that is not on the page yet
		if (!key && c.kind === 'builtin' && kinds[0][0] !== 'builtin') c.kind = 'form';
		var kind = sel('htKind', kinds, c.kind);
		var placed = {};
		L.groups.forEach(function (g) { g.tiles.forEach(function (k) { placed[k] = true; }); });
		var builtin = el('select', {'class': 'form-select form-select-sm', id: 'htBuiltin'});
		var byGroup = {};
		Object.keys(D.catalog).forEach(function (k) {
			if (placed[k]) return;
			var e = D.catalog[k], g = e.sub ? e.hint : t('home_builtin_tiles');
			(byGroup[g] = byGroup[g] || []).push(el('option', {value: k, text: e.label}));
		});
		Object.keys(byGroup).forEach(function (g) { builtin.appendChild(el('optgroup', {label: g}, byGroup[g])); });
		var form = sel('htForm', D.forms.map(function (f) { return [f.id, f.label]; }), c.kind === 'form' ? c.target : '');
		var record = inp('htRecord', c.record, {maxlength: '25', placeholder: '-1'});
		var page = sel('htPage', D.pages.map(function (p) { return [p, p]; }), c.kind === 'page' ? c.target : '');
		var report = sel('htReport', (D.reports || []).map(function (p) { return [p.id, p.label]; }), c.kind === 'report' ? c.target : '');
		var condBox = D.mode === 'level' ? condFields(c.cond || {}) : null;   // user start pages: who sees the tile
		var proc = sel('htProc', D.procedures.map(function (p) { return [p.id, p.label]; }), c.kind === 'procedure' ? c.target : '');
		var run = sel('htRun', [['window', t('home_run_window')], ['hidden', t('home_run_hidden')]], c.run);
		var url = inp('htUrl', c.kind === 'url' ? c.target : '', {maxlength: '500', placeholder: 'https://…'});
		var newtab = el('input', {'class': 'form-check-input', type: 'checkbox', id: 'htNewtab'});
		newtab.checked = !!c.newtab;
		var err = el('div', {'class': 'alert alert-danger small py-2 mb-0', hidden: true});

		var own = el('div', {}, [
			field('htLabel', t('home_tile_label') + ' *', label), field('htHint', t('home_tile_hint'), hint),
			el('div', {'class': 'row g-2'}, [
				el('div', {'class': 'col-8'}, [field('htIcon', t('home_tile_icon'), el('div', {'class': 'input-group input-group-sm'}, [preview, ic, dl])), icHint]),
				el('div', {'class': 'col-4'}, [field('htColor', t('home_tile_color'), el('div', {'class': 'd-flex gap-2 align-items-center'}, [color,
					el('div', {'class': 'form-check mb-0'}, [noColor, el('label', {'class': 'form-check-label small', 'for': 'htNoColor', text: t('home_tile_no_color')})])]))])
			])]);
		var body = el('div', {'class': 'modal-body'}, [
			field('htKind', t('home_tile_kind'), kind),
			field('htBuiltin', t('home_tile_builtin'), builtin.options.length ? builtin : el('div', {'class': 'small text-body-secondary', text: t('home_builtin_none')})),
			own,
			field('htForm', t('home_tile_form'), form), field('htRecord', t('home_tile_record'), record, t('home_tile_record_hint')),
			field('htPage', t('home_tile_page'), page),
			field('htReport', t('home_tile_report'), report),
			field('htProc', t('home_tile_procedure'), proc), field('htRun', t('home_tile_run'), run),
			field('htUrl', t('home_tile_url'), url, t('home_tile_url_hint')),
			el('div', {'class': 'form-check mb-2 nuHomeField', 'data-for': 'htNewtab'}, [newtab, el('label', {'class': 'form-check-label small', 'for': 'htNewtab', text: t('home_tile_newtab')})]),
			condBox ? condBox.el : null,
			err
		]);
		function sync() {
			var k = kind.value,
				showFor = {builtin: ['htBuiltin'], form: ['htForm', 'htRecord', 'htNewtab'], report: ['htReport', 'htNewtab'], page: ['htPage', 'htNewtab'],
					procedure: ['htProc', 'htRun'], url: ['htUrl', 'htNewtab']}[k];
			$$('.nuHomeField', body).forEach(function (f) {
				var id = f.getAttribute('data-for');
				if (['htBuiltin', 'htForm', 'htRecord', 'htPage', 'htReport', 'htProc', 'htRun', 'htUrl', 'htNewtab'].indexOf(id) >= 0) f.hidden = showFor.indexOf(id) < 0;
			});
			own.hidden = k === 'builtin';
			if (condBox) condBox.el.hidden = k === 'builtin';
			color.disabled = noColor.checked;
		}
		kind.addEventListener('change', sync);
		noColor.addEventListener('change', sync);

		var ok = el('button', {type: 'button', 'class': 'btn btn-primary btn-sm'}, [t('ok')]);
		var m = el('div', {'class': 'modal fade', id: 'nuHomeTileModal', tabindex: '-1', 'aria-labelledby': 'nuHomeTileTitle', 'aria-hidden': 'true'}, [
			el('div', {'class': 'modal-dialog modal-dialog-scrollable'}, [el('div', {'class': 'modal-content'}, [
				el('div', {'class': 'modal-header py-2'}, [el('h2', {'class': 'modal-title h6', id: 'nuHomeTileTitle', text: key ? t('home_edit_tile') : t('home_tile_new')}),
					el('button', {type: 'button', 'class': 'btn-close', 'data-bs-dismiss': 'modal', 'aria-label': t('close')})]),
				body,
				el('div', {'class': 'modal-footer py-2'}, [el('button', {type: 'button', 'class': 'btn btn-outline-secondary btn-sm', 'data-bs-dismiss': 'modal', text: t('cancel')}), ok])
			])])
		]);
		document.body.appendChild(m);
		sync();
		modal = nuBs.modal(m);
		[form, report, proc].forEach(function (x) { x.classList.add('nuListTomSelect'); });   // lists of forms / reports / procedures are searchable
		if (window.nuListSelects) window.nuListSelects(m);
		kind.addEventListener('change', syncIcon); form.addEventListener('change', syncIcon); syncIcon();
		m.addEventListener('shown.bs.modal', function () { (kind.value === 'builtin' ? builtin : label).focus(); });
		ok.addEventListener('click', function () {
			var k = kind.value;
			if (k === 'builtin') {                                  // built-in page: just place its key (last group of the open tab)
				if (!builtin.value) return;
				removeKey(builtin.value);
				targetGroup(false).tiles.push(builtin.value);
				changed(); modal.hide(); render();
				return;
			}
			var tile = {label: label.value.trim(), hint: hint.value.trim(), icon: ic.value.trim() || (kind.value === 'form' ? '' : 'bi-star'), color: noColor.checked ? '' : color.value,
				kind: k, target: {form: form.value, report: report.value, page: page.value, procedure: proc.value, url: url.value.trim()}[k], record: k === 'form' ? record.value.trim() : '',
				run: run.value, newtab: k !== 'procedure' && newtab.checked};
			if (condBox) { var cv = condBox.value(); if (Object.keys(cv).length) tile.cond = cv; }
			var problem = !tile.label ? t('home_tile_label') : (!tile.target ? ({form: t('home_tile_form'), report: t('home_tile_report'),
				page: t('home_tile_page'), procedure: t('home_tile_procedure'), url: t('home_tile_url')}[k]) : '');
			if (!problem && k === 'url' && !/^(https?:\/\/\S+|index\.php\?\S*)$/i.test(tile.target)) problem = t('home_tile_url_hint');
			if (!(tile.icon === '' && k === 'form') && !/^bi-[a-z0-9-]{1,40}$/.test(tile.icon)) problem = t('home_tile_icon');
			if (problem) { err.hidden = false; err.textContent = problem; return; }
			var id = key || newId('c_');
			L.custom[id] = tile;
			if (!key) targetGroup(false).tiles.push(id);           // a new tile: last group of the open tab
			changed();
			modal.hide();
			render();
		});
		modal.show();
	}
})();

// start page notices (usability review G12): one strip for two or more notices – open / folded, remembered per browser (nutheme.js
// sets html.nuNoticesShut before the first paint)
(function () {
	'use strict';
	var b = document.getElementById('nuHomeNoticesToggle');
	if (!b) return;
	var root = document.documentElement;
	var sync = function () { b.setAttribute('aria-expanded', root.classList.contains('nuNoticesShut') ? 'false' : 'true'); };
	b.addEventListener('click', function () {
		var shut = !root.classList.contains('nuNoticesShut');
		root.classList.toggle('nuNoticesShut', shut);
		nuStore.set('nunext-home-notices', shut ? 'shut' : 'open');
		sync();
	});
	sync();
})();
