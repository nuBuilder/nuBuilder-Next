/* Installable app: registers the service worker (core/nupwa.php) and offers "Install app" in the user menu. */
(function () {
	'use strict';
	var meta = document.querySelector('meta[name="nu-pwa"]');
	if (!meta || !('serviceWorker' in navigator) || !window.isSecureContext) return;
	var on = meta.getAttribute('content') === 'on';
	var sw = meta.getAttribute('data-sw');
	if (on) {
		navigator.serviceWorker.register(sw).catch(function () { /* blocked by the browser: the app works without */ });
	} else {
		// switched off in Branding: only this installation's worker and cache go – the same address may serve other installations and programs
		// (caches of earlier versions are named without the folder: the worker sorts them out when it is switched on again)
		var scope = new URL('.', new URL(sw, document.baseURI)).href, own = 'nunext:' + new URL(scope).pathname + ':';
		var ignore = function () { /* storage blocked by the browser: nothing to remove */ };
		navigator.serviceWorker.getRegistrations().then(function (rs) { rs.forEach(function (r) { if (r.scope === scope) r.unregister(); }); }).catch(ignore);
		if (window.caches) caches.keys().then(function (ks) { ks.forEach(function (k) { if (k.indexOf(own) === 0) caches.delete(k); }); }).catch(ignore);
		return;
	}
	var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
	if (standalone) document.documentElement.classList.add('nuStandalone');
	var deferred = null;
	function item() { return document.getElementById('nuMenuInstall'); }
	function show(yes) { var li = document.getElementById('nuMenuInstallLi'); if (li) li.hidden = !yes; }
	// the event is kept for the menu entry; preventDefault() only on touch screens, where it stops Chrome's own mini bar –
	// on desktops there is no such bar, and the call only made Chrome log "Banner not shown: … preventDefault() called" on every page
	window.addEventListener('beforeinstallprompt', function (e) {
		if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) e.preventDefault();
		deferred = e; show(true);
	});
	window.addEventListener('appinstalled', function () { deferred = null; show(false); });
	var ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
	document.addEventListener('DOMContentLoaded', function () {
		var b = item();
		if (!b) return;
		if (ios && !standalone) show(true);              // Safari has no install prompt: the menu entry explains "Add to Home Screen"
		b.addEventListener('click', function () {
			if (deferred) {
				deferred.prompt();
				deferred.userChoice.finally(function () { deferred = null; show(false); });
			} else if (window.nuConfirmAsk) {
				window.nuConfirmAsk(b.getAttribute('data-ios'), function () {}, 'OK', 'btn btn-primary', { title: b.getAttribute('data-title') });
			}
		});
	});
	window.nuPwa = { canInstall: function () { return !!deferred; }, standalone: standalone };
})();
