/* global nuBs */
/* "Sound and phone": how this device tells about new notifications – loaded by nunotify.js when it is needed.
   Sound: kept in this browser (nunext.ntfSound). Messages while nuBuilder Next is closed: a subscription of the browser's push service,
   stored on the server for the signed-in user (core/nupush.php); nunext.push = {u: user, s: scope, at: last registered} in this browser. */
(function () {
	'use strict';
	var B = window.nuBell, el = NuUtil.el, D = null, T = {};
	var ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
	var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

	function send(body) {
		return NuUtil.post(B.url, body, {csrf: B.csrf, raw: true}).then(function (r) { return r.json(); }).then(function (d) {
			if (!d.ok) throw new Error(d.error || 'Error');
			if (d.texts) { D = d; T = d.texts; }
			return d;
		});
	}
	function load() { return NuUtil.get(B.url + (B.url.indexOf('?') < 0 ? '?' : '&') + 'a=device').then(function (d) { D = d; T = d.texts; return d; }); }
	function keyBytes(s) {
		var b = atob((s + '==='.slice((s.length + 3) % 4)).replace(/-/g, '+').replace(/_/g, '/')), a = new Uint8Array(b.length);
		for (var i = 0; i < b.length; i++) a[i] = b.charCodeAt(i);
		return a;
	}
	function sameKey(sub, key) {
		var k = sub.options && sub.options.applicationServerKey;
		if (!k) return true;
		k = new Uint8Array(k);
		return k.length === key.length && key.every(function (x, i) { return x === k[i]; });
	}
	function remember(scope) {
		if (scope) nuStore.set('nunext.push', JSON.stringify({u: B.user, s: scope, at: Date.now()})); else nuStore.remove('nunext.push');
	}
	function current() {
		return navigator.serviceWorker.getRegistration().then(function (r) { return r ? r.pushManager.getSubscription() : null; });
	}

	/* The browser's subscription (made when missing, or when the server has a new key), stored on the server. */
	function subscribe(scope) {
		var key = keyBytes(D.key);
		return navigator.serviceWorker.ready.then(function (reg) {
			return reg.pushManager.getSubscription().then(function (s) {
				if (s && !sameKey(s, key)) return s.unsubscribe().then(function () { return null; });
				return s;
			}).then(function (s) { return s || reg.pushManager.subscribe({userVisibleOnly: true, applicationServerKey: key}); });
		}).then(function (s) {
			var j = s.toJSON();
			return send({action: 'push_on', endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth, scope: scope});
		}).then(function (d) { remember(scope); return d; });
	}
	function unsubscribe() {
		return current().then(function (s) { return s ? s.unsubscribe() : null; }).catch(function () { /* the server forgets it anyway */ })
			.then(function () { remember(''); return send({action: 'push_off'}); });
	}

	/* From nunotify.js: registered again for the same user; somebody else signed in on this device: ended. */
	function renew(mine) {
		if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;
		if (mine.u !== B.user) { unsubscribe().catch(function () { /* next page */ }); return; }
		if (window.Notification && Notification.permission !== 'granted') { remember(''); return; }
		load().then(function (d) {
			if (!d.on || !d.may) { mine.at = Date.now(); nuStore.set('nunext.push', JSON.stringify(mine)); return null; }     // asked again tomorrow
			return subscribe(mine.s === 'all' ? 'all' : 'important');
		}).catch(function () { /* offline or refused: next time */ });
	}

	/* Why this device cannot get messages: '' or a text. */
	function obstacle() {
		if (!D.may) return T.not_now;
		if (D.why) return D.why;
		if (!D.on) return T.is_off;
		if (!window.isSecureContext) return T.no_https;
		if (ios && !standalone) return T.ios;
		if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.Notification) return T.unsupported;
		if (Notification.permission === 'denied') return T.denied;
		return '';
	}

	function seg(name, opts, value, label, fn) {
		var g = el('div', {class: 'btn-group', role: 'group', 'aria-label': label});
		opts.forEach(function (o) {
			var id = name + '_' + (o[0] || 'off'), i = el('input', {type: 'radio', class: 'btn-check', name: name, id: id, value: o[0], autocomplete: 'off'});
			i.checked = o[0] === value;
			i.addEventListener('change', function () { fn(o[0]); });
			g.appendChild(i);
			g.appendChild(el('label', {class: 'btn btn-outline-secondary', for: id}, o[1]));
		});
		return g;
	}

	function draw(body, state) {
		body.textContent = '';
		var note = el('div', {class: 'small mt-2', role: 'status', 'aria-live': 'polite', id: 'nuBellSetMsg'});
		function say(text, bad) { note.textContent = text || ''; note.className = 'small mt-2 ' + (bad ? 'text-danger' : 'text-success'); }
		function run(p, done) {
			body.querySelectorAll('input, button').forEach(function (x) { x.disabled = true; });
			p.then(function () { return refresh(body, done); }, function (e) {
				return refresh(body, [window.Notification && Notification.permission === 'denied' ? T.denied : T.failed.replace('%s', (e && e.message) || '?'), true]);
			});
		}
		body.appendChild(el('p', 'small text-body-secondary', T.hint));

		// sound
		body.appendChild(el('h3', 'h6 mb-1', T.sound));
		body.appendChild(el('div', 'small text-body-secondary mb-2', T.sound_tip));
		body.appendChild(el('div', 'd-flex flex-wrap align-items-center gap-2', [
			seg('nuBellSound', [['', T.off], ['important', T.important], ['all', T.all]], B.sound(), T.sound, function (v) {
				if (v) nuStore.set('nunext.ntfSound', v); else nuStore.remove('nunext.ntfSound');
				if (v) B.chime();
			}),
			el('button', {type: 'button', class: 'btn btn-outline-secondary', id: 'nuBellTry', onclick: function () { B.chime().then(function (ok) { say(ok ? '' : T.blocked, !ok); }); }},
				[el('i', 'bi bi-play-fill me-1'), T.try])]));

		// messages while closed
		var why = obstacle(), on = state.on && !why;
		body.appendChild(el('h3', 'h6 mb-1 mt-4', T.here));
		body.appendChild(el('div', 'small text-body-secondary mb-2', T.here_tip));
		if (why) {
			body.appendChild(el('div', {class: 'alert alert-info small py-2 mb-0', id: 'nuBellWhy'}, [why, !D.on && !D.why && D.settings ? el('div', 'mt-1', el('a', {href: D.settings}, T.to_settings)) : null]));
		} else {
			var pick = seg('nuBellPush', [['', T.off], ['important', T.important], ['all', T.all]], on ? state.scope : '', T.here, function (v) {
				if (!v) { run(unsubscribe()); return; }
				run((Notification.permission === 'granted' ? Promise.resolve('granted') : Notification.requestPermission()).then(function (p) {   // asked from the click: Safari wants that
					if (p !== 'granted') throw new Error(p);
					return subscribe(v);
				}));
			});
			body.appendChild(el('div', 'd-flex flex-wrap align-items-center gap-2', [pick,
				on ? el('button', {type: 'button', class: 'btn btn-outline-secondary', id: 'nuBellPushTest', onclick: function () { run(send({action: 'push_test'}), [T.test_sent, false]); }}, [el('i', 'bi bi-send me-1'), T.send_test]) : null]));
		}
		body.appendChild(el('div', 'small text-body-secondary mt-2', T.important_tip));
		body.appendChild(note);
		if (state.msg) say(state.msg[0], state.msg[1]);

		if (D.devices.length) {
			body.appendChild(el('h3', 'h6 mb-1 mt-4', T.devices));
			D.devices.forEach(function (x) {
				body.appendChild(el('div', {class: 'd-flex align-items-center gap-2 border-top py-1', 'data-device': x.id}, [el('div', 'flex-grow-1 min-w-0 text-truncate', [x.device || '?',
					el('span', 'small text-body-secondary ms-2', (x.here ? T.this + ' · ' : '') + (x.scope === 'all' ? T.all : T.important) + ' · ' + T.added.replace('%s', x.added))]),
				el('button', {type: 'button', class: 'btn btn-sm btn-link text-danger', title: T.remove, 'aria-label': T.remove + ': ' + x.device, onclick: function () {
					run(x.here ? unsubscribe() : send({action: 'push_off', id: x.id}));
				}}, el('i', 'bi bi-x-lg'))]));
			});
		}
	}

	function refresh(body, msg) {
		return load().then(function () {
			var here = D.devices.filter(function (x) { return x.here; })[0];
			draw(body, {on: !!here, scope: here ? here.scope : '', msg: msg});
		}, function () { body.textContent = 'Error'; });
	}

	function open() {
		load().then(function () {
			var m = el('div', {class: 'modal fade', id: 'nuBellSetDlg', tabindex: '-1', 'aria-labelledby': 'nuBellSetTitle', 'aria-hidden': 'true'});
			var body = el('div', 'modal-body');
			m.appendChild(el('div', 'modal-dialog modal-dialog-scrollable', el('div', 'modal-content', [
				el('div', 'modal-header', [el('h2', {class: 'modal-title h5', id: 'nuBellSetTitle'}, T.title), el('button', {type: 'button', class: 'btn-close', 'data-bs-dismiss': 'modal', 'aria-label': T.close})]),
				body, el('div', 'modal-footer justify-content-start', el('button', {type: 'button', class: 'btn btn-secondary', 'data-bs-dismiss': 'modal'}, T.close))])));
			document.body.appendChild(m);
			m.addEventListener('hidden.bs.modal', function () { m.remove(); });
			var here = D.devices.filter(function (x) { return x.here; })[0];
			draw(body, {on: !!here, scope: here ? here.scope : ''});
			nuBs.modal(m).show();
		}).catch(function () { NuUtil.toast('Error', false); });
	}

	window.nuNotifySet = {open: open, renew: renew};
})();
