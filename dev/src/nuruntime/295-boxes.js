	// =================================================================== content boxes as containers (absolute layout)
	// A content box marked as container (core/form/nucontainer.php: wrapper .nuBoxC[data-nu-box] with {fold, phone, fill}) holds the
	// objects marked data-nu-in-box="<box id>" (anchor data-nu-anchor = h + v: l / r / s / c and t / b / s). The objects stay flat on
	// the tab – form code keeps tab coordinates – and follow the box here:
	//   nuHide / nuShow of the box   its objects too (class nuBoxOff, 050-visibility-enabling.js)
	//   fold                         the title folds the box: objects hidden (nuBoxFolded), objects below move up; per user and form
	//   fill                         the box reaches the right edge of the tab; stretched objects grow, right / centre ones move
	//   phone                        phones: one card – the objects right after the box, framed with it
	// Not while designing: design mode shows the stored positions.
	var BOX_FOLD_STORE = 'nunext-box-fold:' + ((N.form && N.form.id) || '') + ':';
	function boxWraps() { return Array.prototype.slice.call(document.querySelectorAll('.nuAbsoluteCanvas > .nuBoxC[data-nu-box]')); }
	function boxCfg(w) { try { return JSON.parse(w.getAttribute('data-nu-box') || '{}') || {}; } catch (x) { return {}; } }
	function boxIdOf(w) { return w.id.slice(4); }
	function boxMembers(id) {
		return Array.prototype.slice.call(document.querySelectorAll('.nuAbsoluteCanvas > [data-nu-in-box]')).filter(function (m) { return m.getAttribute('data-nu-in-box') === id; });
	}
	function boxMark(id, cls, on) { boxMembers(id).forEach(function (m) { m.classList.toggle(cls, on); }); }
	function boxPx(v) { var n = parseFloat(v); return isNaN(n) ? 0 : n; }
	// stored geometry of a wrapper (and the widths of its controls) – read once, before anything moved
	function boxStored(w) {
		if (!w._nuBoxSt) {
			w._nuBoxSt = {t: boxPx(w.style.top), l: boxPx(w.style.left), w: boxPx(w.style.width), h: boxPx(w.style.height),
				kids: Array.prototype.filter.call(w.children, function (c) { return /px$/.test(c.style.width || '') && !/^label_/.test(c.id || ''); })
					.map(function (c) { return [c, boxPx(c.style.width)]; })};
		}
		return w._nuBoxSt;
	}
	function boxDesigning() { return document.documentElement.classList.contains('nuDesigning'); }
	// fill: the box as wide as the tab allows (16 px margin at the right); its objects follow by their anchor
	function boxFill() {
		var phone = document.documentElement.classList.contains('nuPhoneStack');
		boxWraps().forEach(function (w) {
			if (!boxCfg(w).fill) return;
			var st = boxStored(w), canvas = w.parentElement;
			var nw = phone || boxDesigning() || !canvas || !canvas.clientWidth ? st.w : Math.max(st.w, canvas.clientWidth - st.l - 16);
			var d = nw - st.w;
			w.style.width = nw + 'px';
			boxMembers(boxIdOf(w)).forEach(function (m) {
				var ms = boxStored(m), h = (m.getAttribute('data-nu-anchor') || 'lt').charAt(0);
				if (h === 's') {
					m.style.width = (ms.w + d) + 'px';
					ms.kids.forEach(function (k) { k[0].style.width = (k[1] + d) + 'px'; });
				} else if (h === 'r') m.style.left = (ms.l + d) + 'px';
				else if (h === 'c') m.style.left = (ms.l + Math.round(d / 2)) + 'px';
			});
		});
	}
	// fold / unfold: the box shrinks to its title, the objects below it on the tab move up by what the box gave up
	function boxFold(w, folded, keep) {
		if (!!w._nuBoxFolded === !!folded) return;
		var id = boxIdOf(w), st = boxStored(w), canvas = w.parentElement, top = boxPx(w.style.top);
		var d = Math.max(0, st.h - 12), bottom = top + st.h;
		w._nuBoxFolded = !!folded;
		boxMark(id, 'nuBoxFolded', !!folded);
		w.classList.toggle('nuBoxIsFolded', !!folded);
		if (canvas) Array.prototype.forEach.call(canvas.children, function (x) {
			if (x === w || !x.classList.contains('nuAbs') || x.getAttribute('data-nu-in-box') === id) return;
			var t = boxPx(x.style.top);
			if (t >= (folded ? bottom - 2 : top + 10)) x.style.top = (t + (folded ? -d : d)) + 'px';
		});
		w.style.height = (folded ? 12 : st.h) + 'px';
		if (canvas) {
			if (canvas.hasAttribute('data-nu-h')) canvas.setAttribute('data-nu-h', String(Math.max(40, +canvas.getAttribute('data-nu-h') + (folded ? -d : d))));
			canvas.style.height = Math.max(40, boxPx(canvas.style.height) + (folded ? -d : d)) + 'px';
		}
		var tl = document.getElementById('label_' + id);
		if (tl) tl.setAttribute('aria-expanded', folded ? 'false' : 'true');
		if (!keep) { try { if (folded) localStorage.setItem(BOX_FOLD_STORE + id, '1'); else localStorage.removeItem(BOX_FOLD_STORE + id); } catch (x) { /* storage blocked */ } }
	}
	// phones: the box and its objects as one card (objects right after the box, framed with it)
	function boxPhone(on) {
		boxWraps().forEach(function (w) {
			var card = on && !!boxCfg(w).phone, ms = boxMembers(boxIdOf(w));
			w.classList.toggle('nuBoxCardHead', card);
			ms.forEach(function (m, i) {
				m.classList.toggle('nuBoxCard', card);
				m.classList.toggle('nuBoxCardLast', card && i === ms.length - 1);
				if (card) m.style.order = w.style.order;
			});
		});
	}
	function boxInit() {
		if (boxDesigning()) return;
		boxWraps().forEach(function (w) {
			var id = boxIdOf(w), cfg = boxCfg(w);
			boxStored(w);
			boxMembers(id).forEach(boxStored);
			var tl = document.getElementById('label_' + id);
			if (cfg.fold && tl && !tl.classList.contains('nuBoxFoldTitle')) {
				tl.classList.add('nuBoxFoldTitle');
				tl.setAttribute('role', 'button');
				tl.setAttribute('tabindex', '0');
				tl.setAttribute('aria-expanded', 'true');
				tl.insertBefore(Object.assign(document.createElement('i'), {className: 'bi bi-chevron-down nuBoxChev', ariaHidden: 'true'}), tl.firstChild);
				var toggle = function (e) { e.preventDefault(); boxFold(w, !w._nuBoxFolded); };
				tl.addEventListener('click', toggle);
				tl.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') toggle(e); });
			}
			var keep = false;
			try { keep = cfg.fold && localStorage.getItem(BOX_FOLD_STORE + id) === '1'; } catch (x) { /* storage blocked */ }
			if (keep) boxFold(w, true, true);
		});
		boxFill();
	}
	api('nuNextBoxCollapse', function (id, fold) {
		var w = g('nuw_' + id);
		if (w && w.hasAttribute('data-nu-box') && !boxDesigning()) boxFold(w, fold !== false);
	});
	var boxTimer = 0;
	$(window).on('resize', function () { clearTimeout(boxTimer); boxTimer = setTimeout(boxFill, 120); });
	$(document).on('shown.bs.tab', '.nuTab', function () { setTimeout(boxFill, 30); });

