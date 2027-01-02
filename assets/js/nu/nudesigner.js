/*
 * Form designer inside the builder preview (index.php?p=form&builder=1).
 *   absolute layout: drag objects to move them, drag the corner handle to resize (5 px grid, Alt = 1 px)
 *     several objects (as nuBuilder Forte's arrange mode): Ctrl / ⌘ + click adds or removes an object, dragging on an empty
 *     place selects the objects in the box (Ctrl / ⌘ keeps the earlier ones), Ctrl / ⌘ + A selects all objects of the tab, Esc none;
 *     the selection moves together; arrow keys move it, Shift + arrow keys change width / height; the Arrange panel aligns
 *     (top, bottom, left, right), spaces evenly (vertical, horizontal), makes them the same size (shortest, tallest, thinnest,
 *     widest) and moves them up / down in the object order
 *   auto / grid layout: drag an object onto another to place it before/after it or into a new row below,
 *                       drag the right handle to change its width (1–12 columns)
 * Changes are sent to the builder window with postMessage; the builder saves them (several objects in one step: nuDesignerBatch; the Delete key:
 * nuDesignerDelete with the selected ids – the builder asks first).
 */
(function () {
	'use strict';
	var N = window.nuNext;
	if (!N || !N.builder || N.mode !== 'edit') return;

	var me = document.currentScript;
	var L = {};
	try { L = JSON.parse((me && me.getAttribute('data-labels')) || '{}'); } catch (e) { L = {}; }
	function lbl(k, d) { return L[k] || d; }

	var origin = window.location.origin;
	var absolute = N.form.layout === 'absolute';
	var GRID = 5;
	var selected = null;          // the main (last clicked) object
	var sel = [];                 // all selected objects (absolute layout)

	function send(msg) { window.parent.postMessage(msg, origin); }
	function idOf(w) { return w.id.replace(/^nuw_/, ''); }
	function snap(v, e) { return e && e.altKey ? Math.round(v) : Math.round(v / GRID) * GRID; }
	function mod(e) { return e.ctrlKey || e.metaKey; }

	document.documentElement.classList.add('nuDesigning');

	// every object gets an overlay that catches the mouse (inputs stay inert while designing); a content box only on its frame and
	// title, so the objects inside it stay selectable
	var wraps = [];
	function scan() {
		wraps = [];
		document.querySelectorAll('#nuEditForm .nuWrap').forEach(function (w) {
			if (w.closest('.nuSubformCard')) return;
			wraps.push(w);
			if (w.querySelector(':scope > .nuDesignOverlay')) return;
			var ov = document.createElement('div');
			ov.className = 'nuDesignOverlay';
			ov.title = idOf(w);
			if (w.classList.contains('nuWrap_contentbox')) {
				ov.classList.add('nuDesignOverlayBox');
				['T', 'R', 'B', 'L'].forEach(function (k) { var e = document.createElement('i'); e.className = 'nuDesignEdge nuDesignEdge' + k; ov.appendChild(e); });
			}
			w.appendChild(ov);
			var handle = document.createElement('div');
			handle.className = 'nuDesignHandle ' + (absolute ? 'nuDesignHandleCorner' : 'nuDesignHandleRight');
			w.appendChild(handle);
			ov.addEventListener('pointerdown', function (e) { startMove(e, w); });
			handle.addEventListener('pointerdown', function (e) { startResize(e, w); });
		});
	}
	scan();
	// design mode: the form's body was drawn again without a reload – new overlays, the selection by object ids
	window.nuDesignerRescan = function (ids) {
		scan();
		sel = (ids || []).map(function (id) { return document.getElementById('nuw_' + id); }).filter(function (w) { return w && wraps.indexOf(w) >= 0; });
		selected = sel[sel.length - 1] || null;
		paint();
		if (document.documentElement.classList.contains('nuShowTabOrder')) showTabOrder(true);
	};

	// the objects of a content box (absolute layout): those of the same canvas whose centre lies inside the box – they move with
	// it and are tinted while it is selected
	function isBox(w) { return w.classList.contains('nuWrap_contentbox'); }
	function contentsOf(box) {
		if (!absolute || !isBox(box)) return [];
		if (box.hasAttribute('data-nu-box')) {                // a container (core/form/nucontainer.php): its own objects, wherever they lie
			var bid = box.id.slice(4);
			return wraps.filter(function (w) { return w !== box && w.getAttribute('data-nu-in-box') === bid; });
		}
		var bt = box.offsetTop, bl = box.offsetLeft, bb = bt + box.offsetHeight + 22, br = bl + box.offsetWidth;   // the frame reaches 22 px below (Forte's title bar)
		return wraps.filter(function (w) {
			if (w === box || w.parentElement !== box.parentElement) return false;
			var cx = w.offsetLeft + w.offsetWidth / 2, cy = w.offsetTop + w.offsetHeight / 2;
			return cx > bl && cx < br && cy > bt && cy < bb;
		});
	}
	function withContents(list) {
		var out = list.slice();
		list.forEach(function (w) { contentsOf(w).forEach(function (k) { if (out.indexOf(k) < 0) out.push(k); }); });
		return out;
	}
	function paint() {
		var inBox = [];
		sel.forEach(function (w) { if (isBox(w)) inBox = inBox.concat(contentsOf(w)); });
		wraps.forEach(function (w) {
			w.classList.toggle('nuBuilderSelected', w === selected);
			w.classList.toggle('nuDesignSelected', sel.indexOf(w) >= 0 && w !== selected);
			w.classList.toggle('nuDesignInBox', inBox.indexOf(w) >= 0 && sel.indexOf(w) < 0);
		});
		panelState();
		send({nuDesignerSel: sel.map(idOf)});   // the builder page's Delete key deletes the whole selection
	}
	function select(w, notify) {
		selected = w;
		sel = w ? [w] : [];
		paint();
		if (w && notify) send({nuBuilderPick: idOf(w)});
	}
	function toggle(w) {
		var i = sel.indexOf(w);
		if (i >= 0) { sel.splice(i, 1); if (selected === w) selected = sel[sel.length - 1] || null; }
		else { sel.push(w); selected = w; }
		paint();
		if (selected) send({nuBuilderPick: idOf(selected)});
	}
	function visible(w) { return !!(w.offsetParent || w.getClientRects().length); }
	function activePane() { return document.querySelector('#nuEditForm .tab-pane.active') || document.getElementById('nuEditForm'); }

	// tab order (button in the builder's preview bar): a red number on every object the Tab key stops at, in that order –
	// over all tabs, like nuBuilder's arrange mode; a sub-form counts once
	var FOCUSABLE = 'input:not([type=hidden]):not([tabindex="-1"]):not([disabled]), select:not([disabled]), textarea:not([tabindex="-1"]):not([disabled]), button:not([disabled]):not([tabindex="-1"]), a[href]:not([tabindex="-1"]), [contenteditable="true"]';
	function showTabOrder(on) {
		document.querySelectorAll('.nuDesignOrder').forEach(function (b) { b.remove(); });
		document.documentElement.classList.toggle('nuShowTabOrder', !!on);
		if (!on) return;
		var n = 0;
		document.querySelectorAll('#nuEditForm .nuWrap').forEach(function (w) {
			if (w.parentElement && w.parentElement.closest('.nuWrap')) return;             // objects inside a sub-form: counted with it
			if (/\bnuWrap_(html|word|image|contentbox|chart)\b/.test(w.className)) return;  // display objects: links inside them are not form fields
			var stops = Array.prototype.filter.call(w.querySelectorAll(FOCUSABLE), function (el) { return !el.closest('.nuDesignOverlay, .nuDesignHandle, label'); });
			if (!stops.length) return;
			var b = document.createElement('span');
			b.className = 'nuDesignOrder';
			b.textContent = String(++n);
			if (w.getBoundingClientRect().width < 48) b.classList.add('nuDesignOrderOut');   // e.g. a checkbox: the number next to it
			w.appendChild(b);
		});
	}

	// new object order from the builder (Arrange panel Up / Down): the objects change places in the page, each parent keeps
	// its slots – absolute objects do not move on screen, but Tab and the tab order numbers follow the new order
	function reorder(ids) {
		var rank = {};
		ids.forEach(function (id, i) { rank[id] = i; });
		var parents = [];
		wraps.forEach(function (w) { if (w.parentElement && parents.indexOf(w.parentElement) < 0) parents.push(w.parentElement); });
		parents.forEach(function (p) {
			var kids = Array.prototype.filter.call(p.children, function (c) { return wraps.indexOf(c) >= 0 && idOf(c) in rank; });
			if (kids.length < 2) return;
			var sorted = kids.slice().sort(function (a, b) { return rank[idOf(a)] - rank[idOf(b)]; });
			if (sorted.every(function (w, i) { return w === kids[i]; })) return;
			var marks = kids.map(function (w) { var m = document.createComment(''); p.insertBefore(m, w); return m; });
			marks.forEach(function (m, i) { p.replaceChild(sorted[i], m); });
		});
		if (document.documentElement.classList.contains('nuShowTabOrder')) showTabOrder(true);
	}

	// the builder selects objects from its list
	window.addEventListener('message', function (e) {
		if (!e.data || typeof e.data !== 'object') return;   // text messages of browser extensions
		if (e.origin === origin && 'nuBuilderTabOrder' in e.data) { showTabOrder(e.data.nuBuilderTabOrder); return; }
		if (e.origin === origin && e.data && Array.isArray(e.data.nuBuilderOrder)) { reorder(e.data.nuBuilderOrder); return; }
		if (e.origin === origin && e.data && e.data.nuBuilderSelectNone) { select(null, false); return; }   // design mode: Form settings
		// design mode: spacing with a fixed gap from the properties panel; the size typed in the panel, shown at once
		if (e.origin === origin && e.data && e.data.nuBuilderArrange) { arrange(String(e.data.nuBuilderArrange.what || ''), e.data.nuBuilderArrange.gap); return; }
		if (e.origin === origin && e.data && e.data.nuBuilderSize) {
			var ws = document.getElementById('nuw_' + e.data.nuBuilderSize.id), sz = e.data.nuBuilderSize;
			if (ws) setSize(ws, sz.width === undefined ? null : Math.max(10, +sz.width || 10), sz.height === undefined || !ws.style.height ? null : Math.max(10, +sz.height || 10));
			return;
		}
		if (e.origin !== origin || !e.data || !e.data.nuBuilderSelect) return;
		var w = document.getElementById('nuw_' + e.data.nuBuilderSelect);
		if (!w) return;
		var pane = w.closest('.tab-pane');
		if (pane && !pane.classList.contains('active') && window.nuSelectTab) window.nuSelectTab(+pane.id.replace('nuPane', ''));
		if (sel.indexOf(w) < 0 || sel.length < 2) select(w, false);
		w.scrollIntoView({block: 'nearest'});
	});

	// ----------------------------------------------------------------- geometry of several objects (absolute layout)
	function geo(w) {
		return {id: idOf(w), top: parseInt(w.style.top, 10) || 0, left: parseInt(w.style.left, 10) || 0, width: parseInt(w.style.width, 10) || w.offsetWidth,
			height: w.style.height ? parseInt(w.style.height, 10) || w.offsetHeight : null};
	}
	function sendBatch(list) {
		fitCanvas();
		var items = list.map(function (w) {
			var g = geo(w), it = {id: g.id, top: g.top, left: g.left, width: g.width};
			if (g.height !== null) it.height = g.height;
			return it;
		});
		if (items.length) send({nuDesignerBatch: items});
	}
	var batchT = null;
	var laterList = [];
	function sendLater(list0) {
		clearTimeout(batchT);
		(list0 || sel).forEach(function (w) { if (laterList.indexOf(w) < 0) laterList.push(w); });
		var list = laterList;
		batchT = setTimeout(function () { laterList = []; sendBatch(list); }, 400);
	}

	// the canvas as tall as its objects (nuruntime.js fitCanvases): objects moved or sized below its end stay inside, without a scroll bar
	function fitCanvas() {
		var N = window.nuNext;
		if (N && typeof N.fitCanvases === 'function') { try { N.fitCanvases(); } catch (e) { /* ignore */ } }
	}

	// ----------------------------------------------------------------- move
	function startMove(e, w) {
		if (e.button !== 0) return;
		e.preventDefault();
		window.focus();                                               // preventDefault keeps the focus outside: arrow keys need it here
		// a field of the form that has the focus (the form focuses its first field on load) would swallow the arrow keys
		var ae = document.activeElement;
		if (ae && ae !== document.body && ae.closest && ae.closest('#nuEditForm') && ae.blur) ae.blur();
		if (mod(e)) { toggle(w); return; }                            // Ctrl / ⌘ + click: add / remove (auto / grid layouts too)
		if (!absolute || sel.indexOf(w) < 0) select(w, true);
		else { selected = w; paint(); send({nuBuilderPick: idOf(w)}); }
		var sx = e.clientX, sy = e.clientY, moved = false;
		if (absolute) {
			var group = withContents(sel), start = group.map(function (x) { return [x.offsetTop, x.offsetLeft]; });   // a box takes its objects along
			var edges = guideEdges(group), tabTo = null;
			var minT = Math.min.apply(null, start.map(function (p) { return p[0]; })), minL = Math.min.apply(null, start.map(function (p) { return p[1]; }));
			drag(function (ev) {
				var dx = ev.clientX - sx, dy = ev.clientY - sy;
				if (!moved && Math.abs(dx) + Math.abs(dy) < 3) return;
				moved = true;
				// snap the movement, not the position: existing pixel alignment of migrated forms is kept
				var mx = snap(dx, ev), my = snap(dy, ev);
				// alignment with the other objects: an edge or the middle within a few pixels lines up and shows a guide (Alt: free)
				var g = ev.altKey ? null : alignTo(group, start, mx, my, edges);
				if (g) { mx += g.dx; my += g.dy; }
				// the group stops as a whole at the canvas's top / left edge – clamping each object would pile them on each other
				mx = Math.max(mx, -minL); my = Math.max(my, -minT);
				group.forEach(function (x, i) {
					x.style.left = (start[i][1] + mx) + 'px';
					x.style.top = (start[i][0] + my) + 'px';
				});
				showGuides(g);
				fitCanvas();                                              // the canvas grows with objects dragged below its end
				tabTo = tabUnder(ev, w);
			}, function (ev, cancelled) {
				showGuides(null); markTab(null);
				if (!moved) return;
				if (cancelled || tabTo) group.forEach(function (x, i) { x.style.top = start[i][0] + 'px'; x.style.left = start[i][1] + 'px'; });
				if (cancelled) { fitCanvas(); return; }
				if (tabTo) {                                              // dropped on another tab's title: moved there
					send({nuDesignerTab: {ids: group.map(idOf), tab: tabTo}});
					return;
				}
				if (group.length === 1) send({nuDesigner: {id: idOf(w), top: parseInt(w.style.top, 10), left: parseInt(w.style.left, 10)}});
				else sendBatch(group);
			});
			return;
		}
		// flow layouts: find a drop target under the pointer
		var ghost = null, target = null, side = null, overTab = null;
		drag(function (ev) {
			if (!moved && Math.abs(ev.clientX - sx) + Math.abs(ev.clientY - sy) < 6) return;
			if (!moved) {
				moved = true;
				w.classList.add('nuDesignDragging');
				ghost = document.createElement('div');
				ghost.className = 'nuDesignGhost';
				ghost.textContent = idOf(w);
				document.body.appendChild(ghost);
			}
			ghost.style.left = (ev.clientX + 12) + 'px';
			ghost.style.top = (ev.clientY + 12) + 'px';
			clearMarks();
			overTab = tabUnder(ev, w);
			var el = document.elementFromPoint(ev.clientX, ev.clientY);
			var t = el && el.closest ? el.closest('#nuEditForm .nuWrap') : null;
			if (t && (t === w || w.contains(t) || t.closest('.nuSubformCard'))) t = null;
			target = t;
			if (t) {
				var r = t.getBoundingClientRect();
				var isBox = t.classList.contains('nuWrap_contentbox');
				side = isBox && ev.clientY > r.top + 30 ? 'into' : (ev.clientY > r.bottom - r.height * 0.25 ? 'below' : (ev.clientX < r.left + r.width / 2 ? 'before' : 'after'));
				t.classList.add('nuDrop-' + side);
			}
		}, function (ev, cancelled) {
			clearMarks(); markTab(null);
			w.classList.remove('nuDesignDragging');
			if (ghost) ghost.remove();
			if (cancelled) return;
			if (moved && overTab) send({nuDesignerTab: {ids: [idOf(w)], tab: overTab}});
			else if (moved && target) send({nuDesignerMove: {id: idOf(w), target: idOf(target), side: side}});
		});
	}

	// ----------------------------------------------------------------- dropping onto another tab's title moves the objects there
	function tabUnder(ev, w) {
		// the moved object follows the pointer (absolute layout): look under it
		var tb = null;
		(document.elementsFromPoint ? document.elementsFromPoint(ev.clientX, ev.clientY) : []).some(function (x) {
			tb = x.closest ? x.closest('#nuTabHolder .nuTab[data-nu-tab-id]') : null;
			return !!tb;
		});
		if (w.closest('.nuAllTabs')) { markTab(null); return null; }        // shown on all tabs: no tab to move it to
		var pane = w.closest('.tab-pane');
		var cur = pane ? pane.getAttribute('data-nu-pane-tab') : '';
		var id = tb ? tb.getAttribute('data-nu-tab-id') : '';
		if (!id || id === cur) { markTab(null); return null; }
		markTab(tb);
		return id;
	}
	function markTab(tb) {
		document.querySelectorAll('#nuTabHolder .nuDesignTabDrop').forEach(function (x) { if (x !== tb) x.classList.remove('nuDesignTabDrop'); });
		if (tb) tb.classList.add('nuDesignTabDrop');
	}

	// ----------------------------------------------------------------- alignment guides (absolute layout)
	// the edges and middles of the other visible objects of the open tab, in the coordinates of the canvas (offsetLeft / offsetTop)
	var NEAR = 5;
	function guideEdges(group) {
		var pane = activePane(), xs = [], ys = [];
		wraps.forEach(function (o) {
			if (group.indexOf(o) >= 0 || !visible(o) || !pane.contains(o) || o.offsetParent !== group[0].offsetParent) return;
			xs.push(o.offsetLeft, o.offsetLeft + o.offsetWidth, o.offsetLeft + o.offsetWidth / 2);
			ys.push(o.offsetTop, o.offsetTop + o.offsetHeight, o.offsetTop + o.offsetHeight / 2);
		});
		return {xs: xs, ys: ys};
	}
	function alignTo(group, start, mx, my, edges) {
		var w = group[0], l = start[0][1] + mx, t = start[0][0] + my, W = w.offsetWidth, H = w.offsetHeight;
		var best = function (mine, list) {
			var hit = null;
			mine.forEach(function (m) { list.forEach(function (v) { var d = v - m; if (Math.abs(d) <= NEAR && (!hit || Math.abs(d) < Math.abs(hit.d))) hit = {d: d, at: v}; }); });
			return hit;
		};
		var hx = best([l, l + W, l + W / 2], edges.xs), hy = best([t, t + H, t + H / 2], edges.ys);
		if (!hx && !hy) return null;
		return {dx: hx ? hx.d : 0, dy: hy ? hy.d : 0, x: hx ? hx.at : null, y: hy ? hy.at : null, parent: w.offsetParent};
	}
	var guideX = null, guideY = null;
	function showGuides(g) {
		var mk = function (cls) { var d = document.createElement('div'); d.className = 'nuDesignGuide ' + cls; d.setAttribute('aria-hidden', 'true'); return d; };
		if (!guideX) { guideX = mk('nuDesignGuideV'); guideY = mk('nuDesignGuideH'); }
		[guideX, guideY].forEach(function (x) { if (x.parentNode) x.parentNode.removeChild(x); });
		if (!g || !g.parent) return;
		if (g.x !== null) { guideX.style.left = g.x + 'px'; g.parent.appendChild(guideX); }
		if (g.y !== null) { guideY.style.top = g.y + 'px'; g.parent.appendChild(guideY); }
	}

	function clearMarks() {
		document.querySelectorAll('.nuDrop-before, .nuDrop-after, .nuDrop-below, .nuDrop-into').forEach(function (x) {
			x.classList.remove('nuDrop-before', 'nuDrop-after', 'nuDrop-below', 'nuDrop-into');
		});
	}

	// ----------------------------------------------------------------- box selection on an empty place (absolute layout)
	if (absolute) {
		document.addEventListener('pointerdown', function (e) {
			if (e.button !== 0 || e.target.closest('.nuDesignOverlay, .nuDesignHandle, .nuArrange, .nav, a, button, input, select, textarea')) return;
			var pane = activePane();
			if (!pane || !pane.contains(e.target)) return;
			e.preventDefault();
			window.focus();
			var keep = mod(e) ? sel.slice() : [];
			var sx = e.clientX, sy = e.clientY, box = null;
			drag(function (ev) {
				if (!box) {
					if (Math.abs(ev.clientX - sx) + Math.abs(ev.clientY - sy) < 4) return;
					box = document.createElement('div');
					box.className = 'nuDesignBox';
					document.body.appendChild(box);
				}
				var l = Math.min(sx, ev.clientX), t = Math.min(sy, ev.clientY);
				box.style.left = l + 'px'; box.style.top = t + 'px';
				box.style.width = Math.abs(ev.clientX - sx) + 'px'; box.style.height = Math.abs(ev.clientY - sy) + 'px';
			}, function (ev, cancelled) {
				if (cancelled) { if (box) box.remove(); return; }
				if (!box) { if (!keep.length) select(null, false); return; }
				var r = {l: Math.min(sx, ev.clientX), t: Math.min(sy, ev.clientY), r: Math.max(sx, ev.clientX), b: Math.max(sy, ev.clientY)};
				box.remove();
				var hit = wraps.filter(function (w) {
					if (!visible(w) || !pane.contains(w)) return false;
					var q = w.getBoundingClientRect();
					return q.left < r.r && q.right > r.l && q.top < r.b && q.bottom > r.t;
				});
				sel = keep.concat(hit.filter(function (w) { return keep.indexOf(w) < 0; }));
				selected = sel[sel.length - 1] || null;
				paint();
				if (selected) send({nuBuilderPick: idOf(selected)});
			});
		});
	}

	// ----------------------------------------------------------------- resize
	function startResize(e, w) {
		if (e.button !== 0) return;
		e.preventDefault();
		e.stopPropagation();
		select(w, true);
		var sx = e.clientX, sy = e.clientY, w0 = w.offsetWidth, h0 = w.offsetHeight;
		if (absolute) {
			var hasHeight = !!w.style.height;
			drag(function (ev) {
				setSize(w, Math.max(10, w0 + snap(ev.clientX - sx, ev)), hasHeight ? Math.max(10, h0 + snap(ev.clientY - sy, ev)) : null);
				fitCanvas();
			}, function (ev, cancelled) {
				if (cancelled) { setSize(w, w0, hasHeight ? h0 : null); fitCanvas(); return; }
				var msg = {id: idOf(w), width: parseInt(w.style.width, 10)};
				if (hasHeight) msg.height = parseInt(w.style.height, 10);
				send({nuDesigner: msg});
			});
			return;
		}
		var row = w.parentElement, colW = row.getBoundingClientRect().width / 12;
		var m = /\bcol-md-(\d+)\b/.exec(w.className);
		var span0 = m ? +m[1] : Math.max(1, Math.min(12, Math.round(w0 / colW))), span = span0;
		drag(function (ev) {
			span = Math.max(1, Math.min(12, span0 + Math.round((ev.clientX - sx) / colW)));
			w.className = w.className.replace(/\bcol-md-\d+\b/, 'col-md-' + span);
			w.setAttribute('data-span', span);
		}, function (ev, cancelled) {
			if (cancelled) { w.className = w.className.replace(/\bcol-md-\d+\b/, 'col-md-' + span0); w.setAttribute('data-span', span0); return; }
			if (span !== span0) send({nuDesignerSpan: {id: idOf(w), span: span}});
		});
	}

	// new size of an object (absolute layout): the wrapper and the control inside it change together, so the preview shows the new size at
	// once – controls with a fixed height / width in px (run buttons, text areas, editors, HTML, charts, lookups) take the same difference
	function setSize(w, width, height) {
		var dw = width === null ? 0 : width - w.offsetWidth, dh = height === null ? 0 : height - w.offsetHeight;
		if (width !== null) w.style.width = width + 'px';
		if (height !== null) w.style.height = height + 'px';
		Array.prototype.forEach.call(w.children, function (c) {
			if (/\bnuDesign(Overlay|Handle|Order)\b|\bnuLabel\b|\bnuWrap\b/.test(c.className) || c.tagName === 'LABEL') return;   // the label keeps its size
			if (dw && /px$/.test(c.style.width)) c.style.width = Math.max(10, parseFloat(c.style.width) + dw) + 'px';
			if (dh && /px$/.test(c.style.height)) c.style.height = Math.max(10, parseFloat(c.style.height) + dh) + 'px';
		});
	}

	/** One gesture: only the finger / mouse that began it counts. A gesture the browser takes away (scrolling, a call, a second finger)
	 *  ends with onEnd(event, true): back to where it began, nothing is saved. */
	var downId = null;
	document.addEventListener('pointerdown', function (e) { if (!dragging) downId = e.pointerId; }, true);
	var dragging = false;
	function drag(onMove, onEnd) {
		var id = downId;
		function mv(ev) { if (ev.pointerId === id) onMove(ev); }
		function end(ev) {
			if (ev.pointerId !== id) return;
			dragging = false;
			document.removeEventListener('pointermove', mv);
			document.removeEventListener('pointerup', end);
			document.removeEventListener('pointercancel', end);
			onEnd(ev, ev.type === 'pointercancel');
		}
		dragging = true;
		document.addEventListener('pointermove', mv);
		document.addEventListener('pointerup', end);
		document.addEventListener('pointercancel', end);
	}

	// ----------------------------------------------------------------- keyboard (absolute layout)
	function onKey(e) {
		var tag = e.target && e.target.tagName;
		if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (e.target && e.target.isContentEditable)) return;
		// Delete (Backspace on a Mac) with objects selected (every layout): the builder asks first and deletes them (nuDesignerDelete)
		if ((e.key === 'Delete' || e.key === 'Backspace') && !mod(e) && sel.length) {
			e.preventDefault();
			send({nuDesignerDelete: sel.map(idOf)});
			return;
		}
		if (!absolute) return;
		if (mod(e) && (e.key === 'a' || e.key === 'A')) {               // all objects of the tab
			e.preventDefault();
			var pane = activePane();
			sel = wraps.filter(function (w) { return visible(w) && pane.contains(w); });
			selected = sel[sel.length - 1] || null;
			paint();
			return;
		}
		if (e.key === 'Escape' && sel.length) { select(null, false); return; }
		if (!sel.length || ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].indexOf(e.key) < 0) return;
		// a sub-form designed as its table (nudesign.js sfKey): the arrows go from title to title, the objects behind it do not move
		if (document.querySelector('#nuEditForm.nuDsSfCanvasOff') || (e.target && e.target.closest && e.target.closest('#nuDsSfGrid'))) return;
		e.preventDefault();
		if (mod(e) && e.shiftKey && !e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {   // one place up / down in the tab order
			send({nuDesignerOrder: {ids: sel.map(idOf), dir: e.key === 'ArrowUp' ? -1 : 1, key: true}});
			return;
		}
		var step = e.altKey ? 1 : (mod(e) ? 4 * GRID : GRID);       // Ctrl / ⌘: 20 px, Alt: 1 px
		var dx = e.key === 'ArrowRight' ? step : e.key === 'ArrowLeft' ? -step : 0;
		var dy = e.key === 'ArrowDown' ? step : e.key === 'ArrowUp' ? -step : 0;
		var moving = e.shiftKey ? sel : withContents(sel);             // arrows move a content box with its objects
		if (!e.shiftKey) {                                            // the selection stops as a whole at the top / left edge
			dx = Math.max(dx, -Math.min.apply(null, moving.map(function (w) { return w.offsetLeft; })));
			dy = Math.max(dy, -Math.min.apply(null, moving.map(function (w) { return w.offsetTop; })));
		}
		moving.forEach(function (w) {
			if (e.shiftKey) {                                             // Shift: size, as nuBuilder Forte
				setSize(w, dx ? Math.max(10, w.offsetWidth + dx) : null, dy && w.style.height ? Math.max(10, w.offsetHeight + dy) : null);
			} else {
				w.style.top = (w.offsetTop + dy) + 'px';
				w.style.left = (w.offsetLeft + dx) + 'px';
			}
		});
		fitCanvas();
		sendLater(moving);
	}
	document.addEventListener('keydown', onKey, true);   // capture: before the form runtime's own keys (Esc …)

	// ----------------------------------------------------------------- Arrange panel (absolute layout)
	var panel = null, btns = {};
	var ACTIONS = [
		['up', 'bi-arrow-up', 1], ['top', 'bi-align-top', 2],
		['down', 'bi-arrow-down', 1], ['bottom', 'bi-align-bottom', 2],
		['vertical', 'bi-distribute-vertical', 3], ['left', 'bi-align-start', 2],
		['horizontal', 'bi-distribute-horizontal', 3], ['right', 'bi-align-end', 2],
		['shortest', 'bi-arrows-collapse', 2], ['thinnest', 'bi-arrows-collapse-vertical', 2],
		['tallest', 'bi-arrows-expand', 2], ['widest', 'bi-arrows-expand-vertical', 2]
	];
	function buildPanel() {
		panel = document.createElement('div');
		panel.className = 'nuArrange';
		panel.setAttribute('role', 'toolbar');
		panel.setAttribute('aria-label', lbl('title', 'Arrange'));
		var head = document.createElement('div');
		head.className = 'nuArrangeHead';
		head.title = lbl('drag', '');
		var grip = document.createElement('i');
		grip.className = 'bi bi-grip-vertical nuArrangeGrip';
		grip.setAttribute('aria-hidden', 'true');
		head.appendChild(grip);
		var ttl = document.createElement('span');
		ttl.className = 'nuArrangeTitle';
		head.appendChild(ttl);
		var tip = document.createElement('i');
		tip.className = 'bi bi-info-circle nuArrangeTip';
		tip.title = lbl('hint', '');
		tip.setAttribute('aria-label', lbl('hint', ''));
		tip.setAttribute('role', 'img');
		head.appendChild(tip);
		panel.appendChild(head);
		movable(head);
		var grid = document.createElement('div');
		grid.className = 'nuArrangeGrid';
		ACTIONS.forEach(function (a) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'btn btn-sm btn-outline-secondary nuArrangeBtn';
			b.setAttribute('data-arrange', a[0]);
			var i = document.createElement('i');
			i.className = 'bi ' + a[1] + ' me-1';
			i.setAttribute('aria-hidden', 'true');
			b.appendChild(i);
			b.appendChild(document.createTextNode(lbl(a[0], a[0])));
			b.addEventListener('click', function () { arrange(a[0]); });
			btns[a[0]] = [b, a[2]];
			grid.appendChild(b);
		});
		panel.appendChild(grid);
		// fixed gap: the first object stays, each next one follows the previous one at exactly this distance
		var gaps = savedGaps();
		var gapRows = document.createElement('div');
		gapRows.className = 'nuArrangeGaps';
		[['hgap', 'bi-distribute-horizontal', 'h'], ['vgap', 'bi-distribute-vertical', 'v']].forEach(function (a) {
			var row = document.createElement('div');
			row.className = 'input-group input-group-sm nuArrangeGapRow';
			var ic = document.createElement('span');
			ic.className = 'input-group-text';
			ic.title = lbl(a[0], a[0]);
			var ii = document.createElement('i');
			ii.className = 'bi ' + a[1];
			ii.setAttribute('aria-hidden', 'true');
			ic.appendChild(ii);
			var inp = document.createElement('input');
			inp.type = 'number';
			inp.min = '0';
			inp.max = '500';
			inp.className = 'form-control nuArrangeGapInput';
			inp.setAttribute('data-gap', a[2]);
			inp.setAttribute('aria-label', lbl(a[0], a[0]) + ' (px)');
			inp.value = String(gaps[a[2]]);
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'btn btn-outline-secondary nuArrangeBtn';
			b.setAttribute('data-arrange', a[0]);
			b.title = lbl('gap_tip', '');
			b.textContent = lbl('apply', 'Apply');
			b.addEventListener('click', function () { arrange(a[0], inp.value); });
			btns[a[0]] = [b, 2];
			row.appendChild(ic);
			row.appendChild(inp);
			row.appendChild(b);
			gapRows.appendChild(row);
		});
		panel.appendChild(gapRows);
		document.body.appendChild(panel);
	}
	var GAP_STORE = 'nunext-arrange-gap';
	function savedGaps() {
		try { var v = JSON.parse(window.localStorage.getItem(GAP_STORE) || 'null'); if (v && isFinite(v.h) && isFinite(v.v)) return {h: +v.h, v: +v.v}; } catch (e) { /* no storage */ }
		return {h: 10, v: 10};
	}
	function saveGap(k, val) {
		var g = savedGaps();
		g[k] = val;
		nuStore.set(GAP_STORE, JSON.stringify(g));
		document.querySelectorAll('.nuArrangeGapInput[data-gap="' + k + '"]').forEach(function (x) { x.value = String(val); });
	}
	// what sits in front of an object outside its box: a label on the left (horizontal) or above (sub-forms, vertical)
	function lead(w, horizontal) {
		var l = w.querySelector(':scope > .nuLabelLeft, :scope > .nuLabelTop');
		if (!l || !visible(l)) return 0;
		var a = w.getBoundingClientRect(), b = l.getBoundingClientRect();
		return Math.max(0, Math.round(horizontal ? a.left - b.left : a.top - b.top));
	}
	// the panel can be dragged by its title row; the place is kept per browser, double-click = back to the corner
	var POS_STORE = 'nunext-arrange-pos';
	function placePanel(pos) {
		if (!pos) { panel.style.left = ''; panel.style.top = ''; panel.style.right = ''; return; }
		var w = panel.offsetWidth || 250, h = panel.offsetHeight || 40;
		var l = Math.max(0, Math.min(pos.l, window.innerWidth - w)), t = Math.max(0, Math.min(pos.t, window.innerHeight - Math.min(h, 40)));
		panel.style.left = l + 'px'; panel.style.top = t + 'px'; panel.style.right = 'auto';
	}
	function savedPos() {
		try { var v = JSON.parse(window.localStorage.getItem(POS_STORE) || 'null'); return v && isFinite(v.l) && isFinite(v.t) ? v : null; } catch (e) { return null; }
	}
	function savePos(v) {
		try { if (v) window.localStorage.setItem(POS_STORE, JSON.stringify(v)); else window.localStorage.removeItem(POS_STORE); } catch (e) { /* no storage */ }
	}
	function movable(head) {
		head.addEventListener('pointerdown', function (e) {
			if (e.button !== 0 || e.target.closest('.nuArrangeTip')) return;
			e.preventDefault();
			e.stopPropagation();
			var r = panel.getBoundingClientRect(), dx = e.clientX - r.left, dy = e.clientY - r.top;
			panel.classList.add('nuArrangeMoving');
			drag(function (ev) { placePanel({l: ev.clientX - dx, t: ev.clientY - dy}); }, function () {
				panel.classList.remove('nuArrangeMoving');
				savePos({l: parseInt(panel.style.left, 10) || 0, t: parseInt(panel.style.top, 10) || 0});
			});
		});
		head.addEventListener('dblclick', function () { savePos(null); placePanel(null); });
		window.addEventListener('resize', function () { var v = savedPos(); if (v) placePanel(v); });
	}

	function panelState() {
		if (!absolute) return;
		if (!panel) buildPanel();
		var was = panel.classList.contains('nuArrangeOn');
		panel.classList.toggle('nuArrangeOn', sel.length > 0);
		if (!was && sel.length) placePanel(savedPos());
		panel.querySelector('.nuArrangeTitle').textContent = lbl('title', 'Arrange') + ' · ' + sel.length;
		Object.keys(btns).forEach(function (k) { btns[k][0].disabled = sel.length < btns[k][1]; });
	}

	function arrange(what, gap) {
		if (!sel.length) return;
		if ((what === 'hgap' || what === 'vgap') && sel.length < 2) return;
		if (what === 'up' || what === 'down') { send({nuDesignerOrder: {ids: sel.map(idOf), dir: what === 'up' ? -1 : 1}}); return; }
		var g = sel.map(function (w) { return {w: w, t: w.offsetTop, l: w.offsetLeft, wd: w.offsetWidth, ht: w.offsetHeight, hh: !!w.style.height}; });
		var min = function (f) { return Math.min.apply(null, g.map(f)); }, max = function (f) { return Math.max.apply(null, g.map(f)); };
		if (what === 'top') { var t0 = min(function (x) { return x.t; }); g.forEach(function (x) { x.w.style.top = t0 + 'px'; }); }
		if (what === 'bottom') { var b0 = max(function (x) { return x.t + x.ht; }); g.forEach(function (x) { x.w.style.top = (b0 - x.ht) + 'px'; }); }
		if (what === 'left') { var l0 = min(function (x) { return x.l; }); g.forEach(function (x) { x.w.style.left = l0 + 'px'; }); }
		if (what === 'right') { var r0 = max(function (x) { return x.l + x.wd; }); g.forEach(function (x) { x.w.style.left = (r0 - x.wd) + 'px'; }); }
		if (what === 'thinnest' || what === 'widest') {
			var wd = what === 'thinnest' ? min(function (x) { return x.wd; }) : max(function (x) { return x.wd; });
			g.forEach(function (x) { setSize(x.w, wd, null); });
		}
		if (what === 'shortest' || what === 'tallest') {         // objects with their own height (textareas, HTML, images …)
			var hs = g.filter(function (x) { return x.hh; });
			if (hs.length) {
				var ht = what === 'shortest' ? Math.min.apply(null, hs.map(function (x) { return x.ht; })) : Math.max.apply(null, hs.map(function (x) { return x.ht; }));
				hs.forEach(function (x) { setSize(x.w, null, ht); });
			}
		}
		if (what === 'hgap' || what === 'vgap') {                // fixed gap: from the previous object's edge to the next one's label
			var hz = what === 'hgap', gp = Math.max(0, Math.min(500, Math.round(+gap || 0)));
			saveGap(hz ? 'h' : 'v', gp);
			g.sort(function (a, b) { return hz ? a.l - b.l || a.t - b.t : a.t - b.t || a.l - b.l; });
			for (var k = 1; k < g.length; k++) {
				var pv = g[k - 1], at2 = hz ? pv.l + pv.wd + gp + lead(g[k].w, true) : pv.t + pv.ht + gp + lead(g[k].w, false);
				g[k].w.style[hz ? 'left' : 'top'] = at2 + 'px';
				if (hz) g[k].l = at2; else g[k].t = at2;
			}
		}
		if (what === 'vertical' || what === 'horizontal') {
			// as nuBuilder Forte: the first and the last stay, the gaps between the objects become equal (overlapping: equal steps)
			var v = what === 'vertical', pos = v ? 't' : 'l', size = v ? 'ht' : 'wd', prop = v ? 'top' : 'left';
			g.sort(function (a, b) { return a[pos] - b[pos]; });
			var gaps = 0, steps = 0;
			for (var i = 1; i < g.length; i++) { gaps += g[i][pos] - (g[i - 1][pos] + g[i - 1][size]); steps += g[i][pos] - g[i - 1][pos]; }
			var even = Math.round(gaps / (g.length - 1)), step = Math.round(steps / (g.length - 1)), at = g[0][pos];
			for (var j = 1; j < g.length; j++) {
				at = even < 0 ? at + step : at + g[j - 1][size] + even;
				g[j].w.style[prop] = at + 'px';
			}
		}
		sendBatch(sel);
	}
	panelState();
})();
