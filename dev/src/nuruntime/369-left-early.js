	// =================================================================== a form that leaves by itself right after opening
	// Code of a form can send the browser elsewhere while the page loads (nuGetBreadcrumb(0) = the start page, a history step back,
	// location.href = …) – the person sees the form flash and land somewhere else, and the console of the left page is gone.
	// For those who may design the form (client left_early): until the first key / click, and only during the first seconds, the
	// navigation functions and the browser's own navigations are watched; when the page goes away that way, the call, where it came
	// from and the script errors so far are kept in sessionStorage – the next page shows them (assets/js/nuapp.js, nunext-left-early)
	// with a link that opens the form without its code (design mode, safe mode).
	(function () {
		var LE = N.left_early;
		if (!LE || N.iframe || N.lookup) return;
		var LIMIT = 15000, KEY = 'nunext-left-early', t0 = Date.now(), acted = false, calls = [];
		var watching = function () { return !acted && Date.now() - t0 < LIMIT; };
		var trace = function () {
			var st = String((new Error()).stack || '').split('\n').slice(1).map(function (l) { return l.trim(); })
				.filter(function (l) { return l && !/369-left-early|leWrap|leTrace/.test(l) && l !== 'Error'; });
			return st.slice(0, 12).join('\n');
		};
		var short = function (a) {
			try { var s = JSON.stringify(a); return s && s.length > 300 ? s.slice(0, 300) + ' …' : s; } catch (x) { return String(a); }
		};
		var note = function (what, args, url) {
			if (!watching()) return;
			calls.push({what: what, args: args ? Array.prototype.map.call(args, short).join(', ') : '', url: url || '', stack: trace(), ms: Date.now() - t0});
			if (calls.length > 5) calls.shift();
		};
		var wrap = function (name) {
			var fn = window[name];
			if (typeof fn !== 'function' || fn._nuLe) return;
			var w = function () { note(name, arguments); return fn.apply(this, arguments); };
			w._nuLe = true;
			window[name] = w;
		};
		N.leInstall = function () {
			['nuForm', 'nuGetBreadcrumb', 'nuOpenPreviousBreadcrumb', 'nuSearchAction', 'nuBackAction', 'nuHomeAction'].forEach(wrap);
		};
		N.leInstall();
		try {
			['back', 'go'].forEach(function (k) {
				var h = history[k];
				history[k] = function () { note('history.' + k, arguments); return h.apply(history, arguments); };
			});
		} catch (x) { /* expected: a browser that does not allow it */ }
		// the browser's Navigation API (Chromium): a navigation started by a script, e.g. location.href = …, with its caller
		if (window.navigation && window.navigation.addEventListener) {
			window.navigation.addEventListener('navigate', function (e) {
				if (e.userInitiated || e.navigationType === 'traverse' && !calls.length) return;
				// history.pushState / replaceState and # links stay on the page – code that only rewrites the address is not leaving
				if (e.destination && e.destination.sameDocument || e.hashChange) return;
				if (calls.length && Date.now() - t0 - calls[calls.length - 1].ms < 50) return;   // the call noted just before
				note('navigate (' + e.navigationType + ')', null, e.destination && e.destination.url);
			});
		}
		var mark = function (e) { if (e.isTrusted) acted = true; };
		['pointerdown', 'keydown', 'touchstart', 'wheel'].forEach(function (k) { window.addEventListener(k, mark, {capture: true, passive: true}); });
		window.addEventListener('pagehide', function () {
			if (!calls.length || acted || Date.now() - t0 > LIMIT) return;
			try {
				sessionStorage.setItem(KEY, JSON.stringify({form: N.form.id, name: N.form.description || N.form.code || N.form.id, at: Date.now(),
					ms: Date.now() - t0, calls: calls, errors: (N.jsErrors || []).slice(-10), safe: LE.safe, m: LE.m}));
			} catch (x) { /* expected: no storage */ }
		});
	})();

