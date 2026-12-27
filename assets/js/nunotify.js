/* global nuBs */
/* Notification centre – the bell in the top bar (core/nulayout.php nu_bell(), pages/nunotifyapi.php, core/nunotify.php).
   Checks every data-poll seconds (in the background only when a sound is wanted; at once when the tab comes back; right after the page load only
   when the server's count names something new – data-ids / data-confirm), red badge = unread,
   the panel lists the latest notifications (mark read / unread, hide, open the link), a toast for new ones, and a dialog for
   notifications that must be confirmed ("Got it"). */
(function () {
	'use strict';
	var box = document.getElementById('nuBell');
	if (!box) return;
	var T = {};
	try { T = JSON.parse(box.getAttribute('data-t') || '{}'); } catch (e) { T = {}; }
	function t(k) { return T[k] || k; }
	var url = box.getAttribute('data-url'), csrf = box.getAttribute('data-csrf'), poll = Math.max(20, parseInt(box.getAttribute('data-poll'), 10) || 60) * 1000;
	var btn = document.getElementById('nuBellBtn'), badge = box.querySelector('.nuBellBadge'), list = box.querySelector('.nuBellList'), allBtn = box.querySelector('.nuBellAll');
	var timer = 0, busy = false, confirmOpen = false, last = null;

	function el(tag, attrs, kids) { return NuUtil.el(tag, attrs, kids); }
	function icon(cls) { var i = el('i', 'bi ' + cls); i.setAttribute('aria-hidden', 'true'); return i; }
	function seen(ids) {                                  // ids already announced by a toast in this browser session
		try {
			if (ids === undefined) { var v = sessionStorage.getItem('nunext.ntfSeen'); return v === null ? null : JSON.parse(v); }
			sessionStorage.setItem('nunext.ntfSeen', JSON.stringify(ids.slice(-200)));
		} catch (e) { return null; }
		return null;
	}

	function request(body) {
		var p = body ? NuUtil.post(url, body, {csrf: csrf, raw: true}) : fetch(url, {credentials: 'same-origin', headers: {'Accept': 'application/json'}});
		return p.then(function (r) { if (r.status === 401) { stop(); throw new Error('login'); } return r.json(); });
	}

	function setBadge(n) {
		badge.hidden = !n;
		badge.textContent = n > 99 ? '99+' : String(n);
		btn.classList.toggle('nuBellHas', n > 0);
		btn.querySelector('i').className = 'bi ' + (n ? 'bi-bell-fill' : 'bi-bell');
		var label = n ? t('ntf_unread_n').replace('%d', n) : t('ntf_title');
		btn.setAttribute('aria-label', label); btn.title = label;
		allBtn.hidden = !n;
	}

	function action(a, id) {
		return request({action: a, id: id}).then(apply).catch(function () { /* next check */ });
	}

	function itemEl(it) {
		var li = el('div', 'nuBellItem nuBellLv-' + it.level + (it.read ? '' : ' nuBellUnread'));
		var head = el('div', 'd-flex align-items-start gap-2');
		head.appendChild(icon(it.icon + ' nuBellIcon'));
		var main = el('div', 'flex-grow-1 min-w-0');
		var title = el('div', 'nuBellTitle');
		if (it.pinned) { var pin = icon('bi-pin-angle-fill me-1 text-body-secondary'); pin.title = t('ntf_pinned'); title.appendChild(pin); }
		title.appendChild(document.createTextNode(it.title));
		main.appendChild(title);
		if (it.text) { var b = el('div', 'nuBellBody small'); b.innerHTML = it.body; main.appendChild(b); }   // escaped on the server (NuNotify::bodyHtml)
		var meta = el('div', 'small text-body-secondary d-flex flex-wrap gap-2 align-items-center mt-1');
		meta.appendChild(el('span', '', it.ago));
		if (it.link) {
			var a = el('a', 'text-decoration-none', t('ntf_open'));
			a.href = it.link;
			if (/^https?:/i.test(it.link)) { a.target = '_blank'; a.rel = 'noopener noreferrer'; }
			a.addEventListener('click', function () { if (!it.read) action('read', it.id); });
			meta.appendChild(a);
		}
		main.appendChild(meta);
		if (it.actions && it.actions.length) main.appendChild(actsEl(it));
		head.appendChild(main);
		var tools = el('div', 'nuBellTools d-flex flex-column gap-1');
		var rb = el('button', 'btn btn-sm nuBellTool');
		rb.type = 'button'; rb.title = it.read ? t('ntf_mark_unread') : t('ntf_mark_read'); rb.setAttribute('aria-label', rb.title);
		rb.appendChild(icon(it.read ? 'bi-envelope' : 'bi-envelope-open'));
		rb.addEventListener('click', function () { action(it.read ? 'unread' : 'read', it.id); });
		var hb = el('button', 'btn btn-sm nuBellTool');
		hb.type = 'button'; hb.title = t('ntf_hide'); hb.setAttribute('aria-label', t('ntf_hide'));
		hb.appendChild(icon('bi-x-lg'));
		hb.addEventListener('click', function () { action('hide', it.id); });
		tools.appendChild(rb); tools.appendChild(hb);
		head.appendChild(tools);
		li.appendChild(head);
		return li;
	}

	// buttons of a notification from form code (nuNextNotify 'actions'): one click answers it for everyone; a button that asks for
	// a comment opens a text box first
	function actsEl(it) {
		var wrap = el('div', 'nuBellActs mt-2'), row = el('div', 'd-flex flex-wrap gap-1'), msg = el('div', 'small text-danger mt-1');
		msg.hidden = true;
		var box = null, chosen = null;
		function send(b, btn) {
			var c = box ? box.querySelector('textarea').value.trim() : '';
			if (b.required && !c) { msg.textContent = t('ntf_comment_req'); msg.hidden = false; if (box) box.querySelector('textarea').focus(); return; }
			wrap.querySelectorAll('button').forEach(function (x) { x.disabled = true; });
			request({action: 'act', id: it.id, i: b.i, comment: c}).then(function (d) {
				if (d && d.ok) {
					var m = wrap.closest('.modal');                 // answered from the "must confirm" dialogue: close it
					if (m) { m.addEventListener('hidden.bs.modal', function () { m.remove(); confirmOpen = false; }, {once: true}); nuBs.modal(m).hide(); }
					apply(d); render(d);
					if (d.message && window.NuUtil && NuUtil.toast) NuUtil.toast(d.message, true);
				} else {
					msg.textContent = (d && d.error) || 'Error'; msg.hidden = false;
					wrap.querySelectorAll('button').forEach(function (x) { x.disabled = false; });
				}
			}).catch(function () { wrap.querySelectorAll('button').forEach(function (x) { x.disabled = false; }); });
			if (btn) btn.blur();
		}
		it.actions.forEach(function (b) {
			var btn = el('button', 'btn btn-sm btn-' + b.style + ' nuBellAct', b.label);
			btn.type = 'button';
			btn.setAttribute('data-i', String(b.i));
			btn.addEventListener('click', function (e) {
				e.stopPropagation();
				if (!b.comment) { send(b, btn); return; }
				chosen = b;
				if (!box) {
					box = el('div', 'nuBellComment mt-2');
					var ta = el('textarea', 'form-control form-control-sm');
					ta.rows = 2; ta.maxLength = 1000; ta.placeholder = t(b.required ? 'ntf_comment_req' : 'ntf_comment'); ta.setAttribute('aria-label', t('ntf_comment'));
					var bar = el('div', 'd-flex gap-1 mt-1');
					var ok = el('button', 'btn btn-sm btn-primary nuBellSend', t('ntf_send')); ok.type = 'button';
					var no = el('button', 'btn btn-sm btn-outline-secondary', t('cancel')); no.type = 'button';
					ok.addEventListener('click', function (ev) { ev.stopPropagation(); send(chosen, ok); });
					no.addEventListener('click', function (ev) { ev.stopPropagation(); box.remove(); box = null; msg.hidden = true; });
					bar.appendChild(ok); bar.appendChild(no);
					box.appendChild(ta); box.appendChild(bar);
					wrap.appendChild(box);
				}
				box.querySelector('textarea').placeholder = t(b.required ? 'ntf_comment_req' : 'ntf_comment');
				box.querySelector('.nuBellSend').textContent = b.label;
				box.querySelector('textarea').focus();
			});
			row.appendChild(btn);
		});
		wrap.appendChild(row); wrap.appendChild(msg);
		return wrap;
	}

	function render(d) {
		list.textContent = '';
		if (!d.items || !d.items.length) { list.appendChild(el('div', 'px-3 py-4 text-center small text-body-secondary', t('ntf_none'))); return; }
		d.items.forEach(function (it) { list.appendChild(itemEl(it)); });
	}

	function toast(it) {
		if (!window.nuBs || !nuBs.ready()) return;
		var holder = document.getElementById('nuBellToasts');
		if (!holder) { holder = el('div', 'toast-container position-fixed top-0 end-0 p-3 nuBellToasts'); holder.id = 'nuBellToasts'; document.body.appendChild(holder); }
		var tst = el('div', 'toast nuBellToast nuBellLv-' + it.level);
		tst.setAttribute('role', 'status'); tst.setAttribute('aria-live', 'polite');
		var h = el('div', 'toast-header gap-2');
		h.appendChild(icon(it.icon + ' nuBellIcon'));
		h.appendChild(el('strong', 'me-auto text-truncate', it.title));
		h.appendChild(el('small', 'text-body-secondary', t('ntf_new_toast')));
		var x = el('button', 'btn-close'); x.type = 'button'; x.setAttribute('data-bs-dismiss', 'toast'); x.setAttribute('aria-label', t('close'));
		h.appendChild(x);
		tst.appendChild(h);
		tst.addEventListener('click', function (e) { if (e.target !== x) { nuBs.dropdown(btn).show(); } });
		holder.appendChild(tst);
		tst.addEventListener('hidden.bs.toast', function () { tst.remove(); });
		nuBs.toast(tst, {delay: 8000}).show();
		btn.classList.remove('nuBellRing'); void btn.offsetWidth; btn.classList.add('nuBellRing');
	}

	function confirmDialog(it) {
		if (confirmOpen || !window.nuBs || !nuBs.ready()) return;
		confirmOpen = true;
		var m = el('div', 'modal fade nuBellConfirm');
		m.tabIndex = -1; m.setAttribute('aria-modal', 'true'); m.setAttribute('role', 'dialog'); m.setAttribute('data-bs-backdrop', 'static'); m.setAttribute('data-bs-keyboard', 'false');
		var dlg = el('div', 'modal-dialog modal-dialog-centered'), c = el('div', 'modal-content nuBellLv-' + it.level);
		var hd = el('div', 'modal-header'), ti = el('h2', 'modal-title fs-5 d-flex align-items-center gap-2');
		ti.appendChild(icon(it.icon + ' nuBellIcon')); ti.appendChild(document.createTextNode(it.title)); hd.appendChild(ti);
		var bd = el('div', 'modal-body');
		if (it.text) { var b = el('div'); b.innerHTML = it.body; bd.appendChild(b); }
		if (it.link) { var a = el('a', 'd-inline-block mt-2', t('ntf_open')); a.href = it.link; if (/^https?:/i.test(it.link)) { a.target = '_blank'; a.rel = 'noopener noreferrer'; } bd.appendChild(a); }
		if (it.actions && it.actions.length) bd.appendChild(actsEl(it));
		bd.appendChild(el('div', 'small text-body-secondary mt-3', t('ntf_must_confirm') + ' · ' + it.ago + (it.by ? ' · ' + it.by : '')));
		var ft = el('div', 'modal-footer'), ok = el('button', 'btn btn-primary', t('ntf_got_it'));
		ok.type = 'button';
		ok.addEventListener('click', function () {
			ok.disabled = true;
			request({action: 'confirm', id: it.id}).then(function (d) { nuBs.modal(m).hide(); m.addEventListener('hidden.bs.modal', function () { m.remove(); confirmOpen = false; apply(d); }, {once: true}); })
				.catch(function () { ok.disabled = false; });
		});
		ft.appendChild(ok);
		c.appendChild(hd); c.appendChild(bd); c.appendChild(ft); dlg.appendChild(c); m.appendChild(dlg);
		document.body.appendChild(m);
		nuBs.modal(m).show();
	}

	function apply(d) {
		if (!d || !d.ok) return;
		last = d;
		setBadge(d.unread || 0);
		ring(d);
		if (document.hidden) return;                      // the short message and the dialogue wait until somebody looks
		if (box.querySelector('.dropdown-menu.show')) render(d);
		var known = seen();
		var ids = d.unread_ids || [];
		if (known === null) seen(ids);                    // first check in this browser session: no toasts for what is already there
		else {
			var fresh = ids.filter(function (i) { return known.indexOf(i) < 0; });
			if (fresh.length) {
				(d.items || []).filter(function (it) { return fresh.indexOf(it.id) >= 0 && !it.confirm; }).slice(0, 3).forEach(toast);
				seen(known.concat(fresh));
			}
		}
		if (d.confirm && d.confirm.length) confirmDialog(d.confirm[0]);
	}

	// ---- sound (this browser: nunext.ntfSound = '' | important | all – assets/js/nunotifyset.js)
	var ctx = null;
	function audio() {
		var A = window.AudioContext || window.webkitAudioContext;
		if (!ctx && A) { try { ctx = new A(); } catch (e) { ctx = null; } }
		return ctx;
	}
	/* Two soft tones. Resolves true when it was heard: browsers keep a page silent until the user has clicked or typed something in it. */
	function chime() {
		var c = audio();
		if (!c) return Promise.resolve(false);
		var ready = c.state === 'suspended' ? Promise.race([c.resume().catch(function () { /* not allowed yet */ }), new Promise(function (r) { window.setTimeout(r, 400); })]) : Promise.resolve();
		return ready.then(function () {
			if (c.state !== 'running') return false;
			[[880, 0], [1174.7, 0.16]].forEach(function (n) {
				var o = c.createOscillator(), g = c.createGain(), at = c.currentTime + n[1];
				o.type = 'sine'; o.frequency.value = n[0];
				g.gain.setValueAtTime(0.0001, at); g.gain.exponentialRampToValueAtTime(0.25, at + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, at + 0.7);
				o.connect(g); g.connect(c.destination); o.start(at); o.stop(at + 0.75);
			});
			return true;
		});
	}
	function sound() { return nuStore.get('nunext.ntfSound', ''); }
	// Once per notification, however many tabs are open: the ids that rang are kept for the whole browser
	function ring(d) {
		var ids = d.unread_ids || [], rung = null;
		try { rung = JSON.parse(nuStore.get('nunext.ntfRung', 'null')); } catch (e) { rung = null; }
		var user = box.getAttribute('data-user'), known = rung && rung.u === user ? rung.i : null;
		var fresh = known ? ids.filter(function (i) { return known.indexOf(i) < 0; }) : [];
		if (known && !fresh.length) return;
		nuStore.set('nunext.ntfRung', JSON.stringify({u: user, i: (known || []).concat(known ? fresh : ids).slice(-200)}));
		var want = sound();
		if (!want || !fresh.length) return;
		if ((d.items || []).some(function (it) { return fresh.indexOf(it.id) >= 0 && (want === 'all' || it.important); })) chime();
	}
	function unlock() { if (sound()) { var c = audio(); if (c && c.state === 'suspended') c.resume().catch(function () { /* later */ }); } }
	document.addEventListener('pointerdown', unlock, {once: true, capture: true});
	document.addEventListener('keydown', unlock, {once: true, capture: true});

	// ---- "Sound and phone": the dialogue and everything about push is loaded when it is needed
	function withSet(fn) {
		if (window.nuNotifySet) { fn(window.nuNotifySet); return; }
		var s = document.createElement('script');
		s.src = box.getAttribute('data-set');
		s.onload = function () { if (window.nuNotifySet) fn(window.nuNotifySet); };
		document.head.appendChild(s);
	}
	window.nuBell = {url: url, csrf: csrf, user: box.getAttribute('data-user'), chime: chime, sound: sound};
	document.addEventListener('click', function (e) {
		if (!e.target.closest('#nuBellSet, [data-nu-bell-set]')) return;
		nuBs.dropdown(btn).hide();
		withSet(function (x) { x.open(); });
	});
	// This device gets messages for the user who switched them on: registered again after signing in and once a day (the browser may
	// have changed the address), and ended when somebody else signs in here.
	var mine = null;
	try { mine = JSON.parse(nuStore.get('nunext.push', 'null')); } catch (e) { mine = null; }
	if (mine && (mine.u !== box.getAttribute('data-user') || !box.hasAttribute('data-push') || Date.now() - (mine.at || 0) > 86400000)) withSet(function (x) { x.renew(mine); });

	function check() {
		if (busy || (document.hidden && !sound())) return;
		busy = true;
		request(null).then(apply).catch(function () { /* offline – next time */ }).then(function () { busy = false; });
	}
	function stop() { window.clearInterval(timer); timer = 0; }

	btn.addEventListener('show.bs.dropdown', function () {
		if (last) render(last);
		request(null).then(function (d) { apply(d); render(d); }).catch(function () { /* keep */ });
	});
	allBtn.addEventListener('click', function () { request({action: 'readall'}).then(function (d) { apply(d); render(d); }).catch(function () { /* next check */ }); });
	document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
	// The page was drawn with the count a moment ago (data-ids = the unread ones, data-confirm = one waits for "Got it"): ask at once
	// only when there is something to show now – a notification this browser tab has not announced yet, or one to confirm. Before
	// every page view was followed by a request of its own.
	var first = [];
	try { first = JSON.parse(box.getAttribute('data-ids') || '[]'); } catch (e) { first = []; }
	var known0 = seen();
	if (known0 === null) { seen(first); ring({unread_ids: first}); }                     // first page of this browser session: nothing to announce for what is already there
	if (box.hasAttribute('data-confirm') || !box.hasAttribute('data-ids') || (known0 !== null && first.some(function (i) { return known0.indexOf(i) < 0; }))) check();
	timer = window.setInterval(check, poll);
})();
