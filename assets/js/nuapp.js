/* nuBuilder Next UI behaviour – no inline scripts (CSP: script-src 'self') */
/* global nuBs */
(function () {
	'use strict';

	var $ = function (sel, root) { return (root || document).querySelector(sel); };
	var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

	// ---------------------------------------------------------------- rows marked for removal
	// Instead of removing a row at once, the remove button crosses it out (class nuRowRemoved, nuapp.css) and turns into
	// "Undo removal"; the page leaves crossed-out rows out when it saves. Used by the access level's form rights, the form
	// builder lists and the attribute editor. labels: {remove, undo, pending}; on: true / false, or omitted to toggle.
	// The button's <i> switches between bi-x-circle / bi-trash and bi-arrow-counterclockwise. Returns the new state.
	window.nuToggleRemoved = function (row, btn, labels, on) {
		labels = labels || {};
		on = on === undefined ? !row.classList.contains('nuRowRemoved') : !!on;
		row.classList.toggle('nuRowRemoved', on);
		if (on) row.title = labels.pending || ''; else row.removeAttribute('title');
		$$('input, select, textarea, button, a[href]', row).forEach(function (c) {      // crossed-out fields leave the tab order
			if (btn && (c === btn || btn.contains(c))) return;
			if (on) { if (!c.hasAttribute('data-nu-taborder')) c.setAttribute('data-nu-taborder', c.getAttribute('tabindex') || ''); c.setAttribute('tabindex', '-1'); }
			else if (c.hasAttribute('data-nu-taborder')) { var t = c.getAttribute('data-nu-taborder'); if (t === '') c.removeAttribute('tabindex'); else c.setAttribute('tabindex', t); c.removeAttribute('data-nu-taborder'); }
		});
		if (btn) {
			var icon = btn.querySelector('i');
			if (icon) {
				if (!btn.hasAttribute('data-nu-icon')) btn.setAttribute('data-nu-icon', icon.className);
				icon.className = on ? 'bi bi-arrow-counterclockwise' : btn.getAttribute('data-nu-icon');
			}
			if (!btn.hasAttribute('data-nu-danger')) btn.setAttribute('data-nu-danger', btn.className);
			btn.className = on ? btn.getAttribute('data-nu-danger').replace(/\bbtn-outline-danger\b/, 'btn-outline-primary').replace(/\btext-danger\b/, 'text-primary') : btn.getAttribute('data-nu-danger');
			var label = on ? (labels.undo || 'Undo') : (labels.remove || 'Remove');
			btn.title = label;
			btn.setAttribute('aria-label', label);
			btn.setAttribute('aria-pressed', on ? 'true' : 'false');
		}
		return on;
	};

	// ---------------------------------------------------------------- guided tours (assets/js/nutour.js, loaded when one starts or goes on)
	(function () {
		var tag = $('script[data-nu-tour]');
		var load = function (fn) {
			if (window.NuTour) { fn(); return; }
			var x = document.createElement('script');
			x.src = tag.getAttribute('data-nu-tour');
			x.onload = fn;
			document.head.appendChild(x);
		};
		window.nuTourStart = function (steps, opt) { if (tag) load(function () { window.NuTour.start(steps, opt); }); return !!tag; };
		if (!tag) { if (window === window.top) nuStore.session.remove('nunext-tour'); return; }      // sign-in page: a tour ends with the session
		if (window === window.top && nuStore.session.get('nunext-tour')) window.addEventListener('load', function () { load(function () { window.NuTour.resume(); }); });
	})();

	// ---------------------------------------------------------------- list search: focus on desktop (not on phones/tablets – no keyboard pops up)
	(function () {
		var q = $('[data-nu-autofocus]');
		if (!q || !matchMedia('(min-width: 992px) and (hover: hover) and (pointer: fine)').matches) return;
		var a = document.activeElement;
		if (a && a !== document.body && a !== document.documentElement) return;   // something else already has the focus
		q.focus({ preventScroll: true });
		try { q.setSelectionRange(q.value.length, q.value.length); } catch (e) { /* type=search may not support it */ }
	})();

	// ---------------------------------------------------------------- screen readers
	// short messages for screen readers (WCAG 4.1.3) – a status region nobody sees; nuAnnounce('18 records')
	var liveBox = null;
	window.nuAnnounce = function (text) {
		if (!liveBox) { liveBox = document.createElement('div'); liveBox.id = 'nuLive'; liveBox.className = 'visually-hidden'; liveBox.setAttribute('role', 'status'); document.body.appendChild(liveBox); }
		liveBox.textContent = '';
		setTimeout(function () { liveBox.textContent = String(text || ''); }, 60);
	};
	document.addEventListener('nu:listrefresh', function (e) {
		var n = e.detail && e.detail.card && e.detail.card.querySelector('.nuLfTotal');
		if (n) window.nuAnnounce(n.textContent.replace(/\s+/g, ' ').trim());
	});
	(function () {                                                 // the breadcrumb's name in the user's language (the attribute itself is a hook of scripts and styles)
		var nav = document.querySelector('[data-nu-crumb-name]');
		if (!nav) return;
		var s = document.createElement('span');
		s.id = 'nuCrumbName'; s.hidden = true; s.textContent = nav.getAttribute('data-nu-crumb-name');
		nav.appendChild(s);
		document.querySelectorAll('nav[aria-label="breadcrumb"]').forEach(function (n) { n.setAttribute('aria-labelledby', 'nuCrumbName'); });
	})();
	// fields the server marked as wrong: told to screen readers, with their message (WCAG 3.3.1 / 1.3.1)
	document.querySelectorAll('.is-invalid').forEach(function (f, i) {
		if (!f.matches('input, select, textarea')) return;
		f.setAttribute('aria-invalid', 'true');
		var m = f.parentElement && f.parentElement.querySelector('.invalid-feedback');
		if (m && !f.hasAttribute('aria-describedby')) { m.id = m.id || 'nuInv' + i; f.setAttribute('aria-describedby', m.id); }
	});
	// where the focus was in a list that is drawn again: a function that puts it back into the new list (null = nothing to remember)
	window.nuListFocus = function (el) {
		if (!el || !el.closest || el === document.body) return null;
		var th = el.closest('th[data-nu-col]'), pg = el.closest('.nuPager'), sel = el.id ? '#' + CSS.escape(el.id)
			: th ? 'th[data-nu-col="' + CSS.escape(th.getAttribute('data-nu-col')) + '"] a' : pg ? '.nuPager .' + (String(el.className).match(/nuPager(?:First|Prev|Next|Last|Jump)/) || ['nuPagerJump'])[0] : '';
		return sel === '' ? null : {sel: sel, alt: pg ? '.nuPagerJump' : ''};
	};
	window.nuListFocusBack = function (k) {
		if (!k) return false;
		var f = document.querySelector(k.sel) || (k.alt ? document.querySelector(k.alt) : null);
		if (!f || f.disabled || f.getAttribute('aria-disabled') === 'true') f = k.alt ? document.querySelector(k.alt) : null;
		if (!f) return false;
		f.focus({preventScroll: true});
		return true;
	};
	// ---------------------------------------------------------------- edit forms: focus the first field
	// Only with mouse / trackpad: on touch screens a focused field would pop up the on-screen keyboard, so there nothing gets the
	// focus automatically (also autofocus attributes are dropped). nuFocusFirst(root) is used by the form runtime after nuOnLoad.
	// a real keyboard is likely: mouse-like pointer, and not a touch device with a phone-sized screen (some phones report
	// hover / fine pointer, so the search field got the focus and the on-screen keyboard popped up)
	window.nuHasKeyboard = function () {
		if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return false;
		var touch = (navigator.maxTouchPoints || 0) > 0 || matchMedia('(any-pointer: coarse)').matches;
		return !(touch && Math.min(screen.width || 9999, screen.height || 9999) < 820);
	};
	var focusSkip = /^(hidden|button|submit|reset|image|file|range|color)$/;
	window.nuFocusFirst = function (root) {
		if (!window.nuHasKeyboard()) return false;
		var a = document.activeElement;
		if (a && a !== document.body && a !== document.documentElement) return false;   // already focused (autofocus, nuSetFocus, …)
		root = root || document;
		var auto = $('[autofocus]', root), list = auto ? [auto] : $$('input, select, textarea', root);
		for (var i = 0; i < list.length; i++) {
			var el = list[i], ts = el.tomselect, box = ts ? ts.wrapper : el;
			if (focusSkip.test(el.type) || el.disabled || el.readOnly || el.classList.contains('nuReadonly')) continue;
			if (!ts && el.tabIndex < 0) continue;
			if (root.tagName === 'FORM' && el.form && el.form !== root) continue;                               // a field of another form shown inside this one
			// the first fields are folded away or the record is read only: no focus at all (not somewhere further down the page)
			if (el.closest('details:not([open])') || el.matches(':disabled')) return false;
			// sub-form rows carry a prefix; fields of the form itself have data-nu-prefix="" (a selector on data-nu-prefix alone would skip them all,
			// so the search box of the first Tom Select got the focus – and opened its list)
			// controls of form code inside an HTML object are not fields of the form (nuBuilder Forte focuses only its own objects)
			if (el.closest('.CodeMirror, .nuHtml, .nuSubform, .nuSubformTable, .nuRowRemoved, .modal, .dropdown-menu, [data-nu-prefix]:not([data-nu-prefix=""]), .ts-wrapper')) continue;
			if (!(box.offsetWidth || box.offsetHeight || box.getClientRects().length)) continue;               // hidden (other tab, d-none, …)
			if (ts) {                                   // searchable select: focus without opening its list
				var open = ts.settings.openOnFocus;
				ts.settings.openOnFocus = false;
				ts.focus();
				setTimeout(function () { ts.settings.openOnFocus = open; }, 50);
			} else el.focus({ preventScroll: true });
			return true;
		}
		return false;
	};
	(function () {
		if (!window.nuHasKeyboard()) {
			$$('[autofocus]').forEach(function (el) { el.removeAttribute('autofocus'); });
			var a = document.activeElement;
			if (a && a.matches && a.matches('input, select, textarea')) a.blur();
			return;
		}
		var f = $('form[data-nu-focus-first]');
		if (!f) return;
		// once the page's own scripts have run and the remembered tab is shown – before, a field in it still counts as hidden
		var go = function () { setTimeout(function () { window.nuFocusFirst(f); }, 0); };
		if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();
	})();

	// ---------------------------------------------------------------- unsaved changes: ask before leaving
	// Sources register with nuLeaveGuard.add({dirty(), save(then) | null, discard()}). A click on a link (Back, breadcrumbs, menu, …)
	// while a source is dirty opens the dialog #nuLeave (core/nulayout.php): Save (then go on), Discard changes, Keep editing.
	// Browser back / reload / closing the tab can only show the browser's own question (beforeunload).
	// form[data-nu-guard] registers itself: dirty after the user changed a field (also fields outside with form="id");
	// form.nuGuardDirty = function () {…} replaces that test. Save submits the form (through its Save button) with _nu_then = the link,
	// and the server goes there instead of back to the record when the save succeeded (nu_redirect, core/nuapp.php).
	var guards = [], leaving = false, userActed = false;
	['pointerdown', 'keydown'].forEach(function (ev) { document.addEventListener(ev, function () { userActed = true; }, true); });
	function runGo(go) { leaving = true; if (typeof go === 'function') go(); else window.location.href = go; setTimeout(function () { leaving = false; }, 1500); }
	window.nuLeaveGuard = {
		add: function (g) { guards.push(g); return g; },
		isDirty: function () { return !leaving && guards.some(function (g) { return g.dirty(); }); },
		leave: function () { leaving = true; setTimeout(function () { leaving = false; }, 1500); },   // next navigation without asking
		/** go: URL or function. opt.nosave: no Save button; opt.action: another form of the page is sent (own text, no Save). */
		ask: function (go, opt) {
			opt = opt || {};
			var d = leaving ? [] : guards.filter(function (g) { return g.dirty(); });
			if (!d.length) { runGo(go); return; }
			var m = $('#nuLeave'), canSave = !opt.nosave && !opt.action && d.length === 1 && typeof d[0].save === 'function';
			var discard = function () { d.forEach(function (g) { if (g.discard) g.discard(); }); runGo(go); };
			var text = canSave ? 'data-text' : opt.action ? 'data-text-action' : 'data-text-nosave';
			if (!m || !nuBs.ready()) { if (window.confirm(m ? m.getAttribute(opt.action ? text : 'data-text-nosave') : 'Leave without saving?')) discard(); return; }
			$('.js-leave-text', m).textContent = m.getAttribute(text);
			var sb = $('[data-nu-leave="save"]', m), db = $('[data-nu-leave="discard"]', m);
			sb.hidden = !canSave;
			while (db.lastChild && db.lastChild !== $('i.bi', db)) db.lastChild.remove();                    // the icon stays; its text as a plain text node (key letters below)
			db.appendChild(document.createTextNode(m.getAttribute(opt.action ? 'data-go-action' : 'data-go')));
			var modal = nuBs.modal(m);
			sb.onclick = function () { modal.hide(); d[0].save(go); };
			db.onclick = function () { modal.hide(); discard(); };
			m.addEventListener('shown.bs.modal', function () { (canSave ? sb : $('[data-nu-leave="stay"]', m)).focus(); }, { once: true });   // never Discard: Enter would lose the changes
			modal.show();
		}
	};
	// links of the page (not new tabs, downloads, anchors, Ctrl/Shift-click)
	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
		var a = e.target.closest && e.target.closest('a[href]');
		if (!a || a.hasAttribute('download') || a.hasAttribute('data-nu-noguard') || (a.target && a.target !== '_self')) return;
		var href = a.getAttribute('href');
		if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href) || a.hasAttribute('data-bs-toggle')) return;
		var url = new URL(a.href, window.location.href);
		if (url.origin !== window.location.origin) return;
		if (!window.nuLeaveGuard.isDirty()) return;
		e.preventDefault();
		window.nuLeaveGuard.ask(url.href);
	});
	window.addEventListener('beforeunload', function (e) {
		if (window.nuLeaveGuard.isDirty()) { e.preventDefault(); e.returnValue = ''; }
	});
	// sending a form leaves the page on purpose (also form.submit() from scripts, which fires no submit event)
	var nativeSubmit = HTMLFormElement.prototype.submit;
	HTMLFormElement.prototype.submit = function () { if ((this.getAttribute('target') || '_self') === '_self') window.nuLeaveGuard.leave(); return nativeSubmit.call(this); };
	/** Would sending this form lose what was typed in another one? data-nu-drops-edits: it is meant to (Delete of the record itself, Reset). */
	function losesEdits(f) {
		return (f.getAttribute('target') || '_self') === '_self' && !f.hasAttribute('data-nu-guard') && !f.hasAttribute('data-nu-drops-edits') && window.nuLeaveGuard.isDirty();
	}
	/** Sends a confirmed form through the button that was pressed (its name and value count); the confirmation is good for this one time. */
	function sendConfirmed(f, sub) {
		if (!f.requestSubmit) {
			if (sub && sub.name) f.appendChild(Object.assign(document.createElement('input'), { type: 'hidden', name: sub.name, value: sub.value }));
			f.submit();
			return;
		}
		if (!sub || !sub.isConnected || sub.form !== f) sub = f.querySelector('[type="submit"][data-nu-busy]');
		f.nuConfirmed = true;
		try { f.requestSubmit(sub || undefined); } finally { f.nuConfirmed = false; }
	}
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (e.defaultPrevented || (f.getAttribute('target') || '_self') !== '_self' || (f.method || '').toLowerCase() === 'dialog') return;
		if (losesEdits(f)) {                                            // e.g. Clone while the record has unsaved changes
			e.preventDefault();
			var sub = e.submitter;
			window.nuLeaveGuard.ask(function () {
				if (f.nuConfirmBound) { sendConfirmed(f, sub); return; }
				if (sub && sub.name) { var i = document.createElement('input'); i.type = 'hidden'; i.name = sub.name; i.value = sub.value; f.appendChild(i); }
				nativeSubmit.call(f);
			}, { action: true });
			return;
		}
		window.nuLeaveGuard.leave();
	});
	$$('form[data-nu-guard]').forEach(function (f) {
		var changed = f.hasAttribute('data-nu-clone');                  // a clone that is not saved yet counts as changed
		var mark = function (e) {
			var el = e.target;
			if (!el || !(f.contains(el) || el.form === f) || (el.closest && el.closest('[data-nu-noguard]'))) return;
			if (e.isTrusted || userActed) changed = true;
		};
		document.addEventListener('input', mark, true);
		document.addEventListener('change', mark, true);
		f.addEventListener('click', function (e) { if (e.target.closest('.js-remove-row, .js-add-form, .js-add-row')) changed = true; });
		window.nuLeaveGuard.add({
			dirty: function () { return typeof f.nuGuardDirty === 'function' ? !!f.nuGuardDirty() : changed; },
			discard: function () { changed = false; f.nuGuardDirty = null; },
			save: f.hasAttribute('data-nu-guard-nosave') ? null : function (then) {
				var t = f.querySelector('input[name="_nu_then"]') || f.appendChild(Object.assign(document.createElement('input'), { type: 'hidden', name: '_nu_then' }));
				t.value = typeof then === 'string' ? then.replace(/^https?:\/\/[^/]+/i, '') : '';
				var btn = $('[data-nu-save][form="' + f.id + '"]') || $('[data-nu-save]', f) || $('button[type="submit"][form="' + f.id + '"]') || $('button[type="submit"]', f);
				if (f.requestSubmit) f.requestSubmit(btn && btn.form === f ? btn : undefined); else f.submit();
			}
		});
	});

	// ---------------------------------------------------------------- an edit form is sent once, and only while the session is there
	// form[data-nu-guard]: before it leaves the page the server is asked whether the user is still signed in (NuUtil.alive). Sent without a session it
	// would end on an error page and what was typed – code, a long text – would be gone. Signed in again in another tab: the form gets the new token.
	// A second click on the same button while the first one is on its way does nothing. A button that opens another tab goes straight on.
	var SENT_MS = 5000;
	function editForm(f, sub) {
		if (!f.requestSubmit || (sub && sub.formTarget && sub.formTarget !== '_self')) return false;      // an older browser sends it as it is
		return f.hasAttribute && f.hasAttribute('data-nu-guard') && (f.getAttribute('method') || '').toLowerCase() === 'post' && (f.getAttribute('target') || '_self') === '_self';
	}
	window.addEventListener('submit', function (e) {
		var f = e.target;
		if (!editForm(f, e.submitter) || f.nuSend === 'go') return;
		e.preventDefault();
		e.stopImmediatePropagation();
		if (f.nuSend === 'ask' || (f.nuSend === 'sent' && f.nuSentBy === e.submitter)) return;
		var sub = e.submitter, confirmed = f.nuConfirmed;
		f.nuSend = 'ask';
		NuUtil.alive().then(function (r) {
			f.nuSend = '';
			if (r.state === 'ok' && r.reauth && $('#nuLeave[data-reauth]')) r = { state: 'reauth', login: 'index.php?p=reauth' };      // the page asks for the password
			if (r.state === 'ok' && r.max && formBytes(f) > r.max) r = { state: 'big', text: r.big };
			if (r.state !== 'ok' && r.state !== 'unknown') {
				tellGone(r, function () {                                      // "Try again" asks the server again
					f.nuConfirmed = confirmed;
					try { f.requestSubmit(sub || undefined); } finally { f.nuConfirmed = false; }
				});
				return;
			}
			send(f, sub, confirmed);
		});
	}, true);
	function send(f, sub, confirmed) {
		if (sub && (!sub.isConnected || sub.form !== f)) sub = null;
		f.nuSend = 'go';
		f.nuConfirmed = confirmed;
		try { f.requestSubmit(sub || undefined); } finally { f.nuConfirmed = false; if (f.nuSend === 'go') f.nuSend = ''; }
	}
	/** About the bytes the form will have; exact enough to compare with the server's limit. */
	function formBytes(f) {
		var n = 0, multi = (f.enctype || '').indexOf('multipart') >= 0, text = [];
		new FormData(f).forEach(function (v, k) {
			if (typeof v !== 'string') n += multi ? v.size + 250 : 0;
			else if (multi) { n += k.length + 100; text.push(v); }
			else text.push(encodeURIComponent(k) + '=' + encodeURIComponent(v) + '&');
		});
		return n + new Blob(text).size;
	}
	// very many fields go as one (NuUtil.pack); only when the form leaves the page – a script that reads it gets the fields
	window.addEventListener('formdata', function (e) {
		if (!e.target.nuPack) return;
		e.target.nuPack = false;
		NuUtil.pack(e.formData);
	});
	// the last listener: nobody (the browser's checks, the page's own script, a question) held it back
	window.addEventListener('submit', function (e) {
		var f = e.target;
		if (!e.defaultPrevented && (f.getAttribute('method') || '').toLowerCase() === 'post') f.nuPack = true;
		if (!editForm(f, e.submitter) || e.defaultPrevented) return;
		f.nuSend = 'sent';
		f.nuSentBy = e.submitter;
		setTimeout(function () { f.nuSend = ''; }, SENT_MS);          // a download, or the user stopped the page
	});
	window.addEventListener('pageshow', function (e) { if (e.persisted) $$('form[data-nu-guard]').forEach(function (f) { f.nuSend = ''; }); });
	/** The session is gone, somebody else signed in, the password is asked again, no connection, an update runs: nothing was sent, the entries stay. */
	function tellGone(r, again) {
		var d = $('#nuLeave'), at = function (k) { return d ? d.getAttribute('data-' + k) || '' : ''; }, wait = r.state === 'offline' || r.state === 'busy';
		if (r.state === 'big') { window.nuConfirmAsk ? window.nuConfirmAsk(r.text + ' ' + at('kept-big'), function () { /* only told */ }, 'OK', 'btn btn-primary', { title: at('ended-title') }) : window.alert(r.text); return; }
		var text = r.state === 'offline' ? at('net') : r.state === 'busy' ? at('kept') : r.state === 'reauth' ? at('reauth') : r.state === 'other' ? at('other').replace('%s', function () { return r.name; }) : at('ended');
		var go = wait ? again : function () { window.nuOpenTabFront(r.login || 'index.php?p=login'); };
		if (!window.nuConfirmAsk) { window.alert(text); return; }
		window.nuConfirmAsk(text, go, at(wait ? 'net-retry' : r.state === 'reauth' ? 'confirm' : 'signin'), 'btn btn-primary',
			{ title: r.state === 'busy' ? r.text : at(r.state === 'offline' ? 'net-title' : 'ended-title') });
	}

	// ---------------------------------------------------------------- datalist inputs: the arrow (right padding area) opens the FULL list
	// Browsers only list the options that match the current value, so with a value the list looked empty. As nuBuilder's
	// nuDatalistShowAllOnArrowClick: the value is moved into the placeholder, the field emptied and the list opened. Picking or
	// typing keeps the new value; otherwise (click into the text, Escape, leaving the field, submitting) the old value comes back.
	function dlOnArrow(el, x) {
		var r = el.getBoundingClientRect();
		return x >= r.right - parseFloat(getComputedStyle(el).paddingRight || '0');
	}
	function dlUsable(el) {
		return el instanceof HTMLInputElement && el.list && !el.disabled && !el.readOnly;
	}
	function dlRestore(el) {
		var st = el._nuDl;
		if (!st) return;
		el._nuDl = null;
		if (el.value === '') el.value = st.value;   // set directly: no input / change event, the form does not become "changed"
		if (st.placeholder === null) el.removeAttribute('placeholder'); else el.setAttribute('placeholder', st.placeholder);
	}
	document.addEventListener('click', function (e) {
		var el = e.target;
		if (!dlUsable(el)) return;
		if (!dlOnArrow(el, e.clientX)) { dlRestore(el); return; }   // click into the text: back to the value
		if (el._nuDl) { dlRestore(el); return; }                     // second click on the arrow closes it again
		if (el.value !== '') {
			el._nuDl = { value: el.value, placeholder: el.getAttribute('placeholder') };
			el.setAttribute('placeholder', el.value);
			el.value = '';
		}
		if (typeof el.showPicker === 'function') { try { el.showPicker(); } catch (err) { /* not supported for datalists */ } }
	});
	document.addEventListener('input', function (e) {                // option picked or typed: keep it
		var el = e.target;
		if (el instanceof HTMLInputElement && el._nuDl) {
			var ph = el._nuDl.placeholder;
			el._nuDl = null;
			if (ph === null) el.removeAttribute('placeholder'); else el.setAttribute('placeholder', ph);
		}
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && e.target instanceof HTMLInputElement && e.target._nuDl) dlRestore(e.target);
	});
	document.addEventListener('focusout', function (e) { if (e.target instanceof HTMLInputElement) dlRestore(e.target); });
	document.addEventListener('submit', function (e) {               // Enter while the list is open
		$$('input[list]', e.target).forEach(dlRestore);
	}, true);
	document.addEventListener('mousemove', function (e) {            // pointer over the arrow
		var el = e.target;
		if (el instanceof HTMLInputElement && el.list) el.style.cursor = dlUsable(el) && dlOnArrow(el, e.clientX) ? 'pointer' : '';
	});

	// ---------------------------------------------------------------- F1 = the documentation page of this page (core/nuhelplink.php)
	// <body data-nu-help="index.php?p=help#…">, opened in a new tab; pages without it leave F1 to the browser
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'F1' || e.ctrlKey || e.metaKey || e.altKey || e.shiftKey) return;
		// a user help page of this form / tab (assets/js/nuuserhelp.js) comes first
		if (typeof window.nuUserHelpF1 === 'function' && window.nuUserHelpF1()) { e.preventDefault(); return; }
		var url = document.body && document.body.getAttribute('data-nu-help');
		if (!url) return;
		e.preventDefault();
		window.open(url, '_blank', 'noopener');
	}, true);

	// ---------------------------------------------------------------- long tap on an (i) on a touch screen = its documentation
	// (the tip's data-nu-doc, else the page's own <body data-nu-help>). Opened on touchend – a page may only open a tab from a user
	// action, and a timer is not one; from HOLD ms the icon shows it is ready (.nuTipHeld), lifting the finger opens the page.
	(function () {
		var HOLD = 550, t0 = 0, x0 = 0, y0 = 0, tip = null, timer = 0, opened = 0;
		var urlOf = function (el) { return el.getAttribute('data-nu-doc') || (document.body && document.body.getAttribute('data-nu-help')) || ''; };
		var reset = function () { clearTimeout(timer); if (tip) tip.classList.remove('nuTipHeld'); tip = null; };
		document.addEventListener('touchstart', function (e) {
			var el = e.target.closest ? e.target.closest('.nuInfoTip, [data-nu-doc]') : null;
			reset();
			if (!el || e.touches.length !== 1 || !urlOf(el)) return;
			tip = el; t0 = Date.now(); x0 = e.touches[0].clientX; y0 = e.touches[0].clientY;
			timer = setTimeout(function () { if (tip) tip.classList.add('nuTipHeld'); }, HOLD);
		}, {passive: true});
		document.addEventListener('touchmove', function (e) {
			if (tip && Math.hypot(e.touches[0].clientX - x0, e.touches[0].clientY - y0) > 10) reset();
		}, {passive: true});
		document.addEventListener('touchcancel', reset, {passive: true});
		document.addEventListener('touchend', function (e) {
			if (!tip) return;
			var el = tip, held = Date.now() - t0 >= HOLD;
			reset();
			if (!held) return;
			e.preventDefault();                                           // no click / tooltip toggle after the long tap
			opened = Date.now();
			var tt = window.nuBs && nuBs.tooltipOf ? nuBs.tooltipOf(el) : null;
			if (tt && tt.hide) tt.hide();
			window.open(urlOf(el), '_blank', 'noopener');
		}, {passive: false});
		document.addEventListener('contextmenu', function (e) {      // the browser's own long-press menu
			if (e.target.closest && e.target.closest('.nuInfoTip, [data-nu-doc]') && urlOf(e.target.closest('.nuInfoTip, [data-nu-doc]'))) e.preventDefault();
		});
		document.addEventListener('click', function (e) {
			if (opened && Date.now() - opened < 700 && e.target.closest && e.target.closest('.nuInfoTip, [data-nu-doc]')) { e.preventDefault(); e.stopPropagation(); }
		}, true);
	})();

	// ---------------------------------------------------------------- Ctrl+Shift+S (Mac: ⌃⇧S / ⌘⇧S) = Save on nuBuilder Next's own edit pages
	// (the button marked data-nu-save; nuBuilder form pages have their own shortcuts in nuruntime.js). Same key as in nuBuilder.
	(function () {
		var mac = /Mac|iPhone|iPad/i.test(navigator.platform || navigator.userAgent || '');
		var usable = function (b) { return b && !b.disabled && b.offsetParent !== null && !b.closest('fieldset[disabled]'); };
		$$('[data-nu-save]').forEach(function (b) {
			var label = (b.getAttribute('title') || b.textContent.trim()) + ' (' + (mac ? '⌃⇧S' : 'Ctrl+Shift+S') + ')';
			b.setAttribute('title', label);
		});
		document.addEventListener('keydown', function (e) {
			if (!(e.ctrlKey || e.metaKey) || !e.shiftKey || e.altKey || (e.key || '').toLowerCase() !== 's') return;
			var modal = $('.modal.show');
			var btn = modal ? $('[data-nu-save]', modal) : $$('[data-nu-save]').filter(function (b) { return !b.closest('.modal'); }).filter(usable)[0];
			if (!usable(btn)) return;
			e.preventDefault();
			if (document.activeElement && document.activeElement.blur) document.activeElement.blur();   // commit the field being edited
			btn.click();                                                                                 // same as a click: validation, confirm, busy state
		}, true);
	})();

	// ---------------------------------------------------------------- theme
	var THEME_ICONS = { light: 'bi-sun', dark: 'bi-moon-stars', auto: 'bi-circle-half' };

	function applyTheme(mode) {
		if (!THEME_ICONS[mode]) mode = 'light';                                            // a stored value this version does not know
		var dark = mode === 'dark' || (mode === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
		document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
		document.documentElement.setAttribute('data-nu-theme', mode);
		$$('.js-theme-icon').forEach(function (i) { i.className = 'bi ' + THEME_ICONS[mode] + ' js-theme-icon'; });
		$$('[data-theme-set]').forEach(function (b) {
			var on = b.getAttribute('data-theme-set') === mode;
			b.classList.toggle('active', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');                     // Automatic is told apart from a chosen Dark that looks the same
		});
	}

	$$('[data-theme-set]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var mode = btn.getAttribute('data-theme-set');
			nuStore.set('nunext-theme', mode);
			applyTheme(mode);
		});
	});
	applyTheme(document.documentElement.getAttribute('data-nu-theme') || 'light');
	// theme buttons at the top of the user menu (phones): a click there keeps the menu open (Bootstrap closes it on clicks inside)
	var menuPrefs = document.getElementById('nuMenuPrefs');
	if (menuPrefs) menuPrefs.addEventListener('click', function (e) { e.stopPropagation(); });
	if (window.matchMedia) {
		matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
			if (document.documentElement.getAttribute('data-nu-theme') === 'auto') applyTheme('auto');
		});
	}

	// ---------------------------------------------------------------- menus whose content grows after they open (lists filled by script, UI review):
	// place them again, so Popper turns one that no longer fits below the button upwards instead of running below the screen
	document.addEventListener('shown.bs.dropdown', function (e) {
		var t = e.target;
		setTimeout(function () { try { if (t.classList.contains('show') || t.getAttribute('aria-expanded') === 'true') nuBs.dropdown(t).update(); } catch (x) { /* static menu */ } }, 80);
	});

	// ---------------------------------------------------------------- tooltips that only repeat the visible text (UI review): a screen reader
	// reads the name twice and the tooltip adds nothing – the title goes. Kept: buttons (phones show some only as an icon), cut text (… shows
	// the whole), elements with their own tooltip set-up, and anything marked data-nu-keep-title.
	function nuDropEchoTitles(root) {
		var norm = function (x) { return String(x || '').replace(/\s+/g, ' ').trim().toLowerCase(); };
		$$('[title]', root || document).forEach(function (el) {
			if (el.closest('.btn, button, [data-bs-toggle], [data-nu-keep-title], .nuInfoTip, svg, input, select, textarea, .CodeMirror, .tox, #nuEditForm')) return;
			var t = norm(el.getAttribute('title'));
			if (!t || t !== norm(el.innerText)) return;                                         // the text the reader sees (hidden parts left out)
			if (!(el.offsetWidth || el.offsetHeight) || parseFloat(getComputedStyle(el).fontSize) < 1) return;
			if (el.scrollWidth > el.clientWidth + 1 || el.scrollHeight > el.clientHeight + 1) return;      // cut with … – the title shows the rest
			var cut = false;
			el.querySelectorAll('*').forEach(function (c) { if (c.scrollWidth > c.clientWidth + 1 && getComputedStyle(c).textOverflow === 'ellipsis') cut = true; });
			if (!cut) el.removeAttribute('title');
		});
	}
	window.nuDropEchoTitles = nuDropEchoTitles;
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { nuDropEchoTitles(); }); else nuDropEchoTitles();
	document.addEventListener('nu:listrefresh', function () { nuDropEchoTitles(); });

	// ---------------------------------------------------------------- "+ Add" buttons: the text as name / tooltip (phones show only the icon)
	function nuAddBtnNames() {
		var sel = '.nuAddBtn, .nuIconPhone, .nuBackBtn, #nuBackButton';
		try { document.querySelector('.btn.nuBtnAct:has(> .bi-arrow-left)'); sel += ', .btn.nuBtnAct:has(> .bi-arrow-left)'; } catch (x) { /* no :has */ }
		$$(sel).forEach(function (b) {
			var txt = (b.textContent || '').replace(/\s+/g, ' ').trim();
			if (!txt) return;
			if (!b.getAttribute('aria-label')) b.setAttribute('aria-label', txt);
			if (!b.getAttribute('title')) b.setAttribute('title', txt);
		});
	}
	nuAddBtnNames();
	document.addEventListener('nu:listrefresh', nuAddBtnNames);

	// ---------------------------------------------------------------- show / hide password
	$$('[data-pw-toggle]').forEach(function (btn) {
		var own = $(btn.getAttribute('data-pw-toggle'));
		if (own) own.classList.add('nuOwnPwToggle');                         // no second eye of Edge next to ours (nuapp.css ::-ms-reveal)
		btn.addEventListener('click', function () {
			var input = $(btn.getAttribute('data-pw-toggle'));
			if (!input) return;
			var show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			var icon = $('i', btn);
			if (icon) icon.className = 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye');
		});
	});

	// ---------------------------------------------------------------- clickable list rows (tr[data-href])
	document.addEventListener('click', function (e) {
		var tr = e.target.closest('tr[data-href]');
		if (!tr || e.target.closest('a, button, input, select, label, form')) return;   // own controls keep their action
		if (window.getSelection && String(window.getSelection()).length) return;          // user is selecting text
		if (e.ctrlKey || e.metaKey) window.nuOpenTabFront(tr.dataset.href);       // Ctrl+click: new tab in front (middle click: auxclick below, background)
		else window.location.href = tr.dataset.href;
	});
	document.addEventListener('auxclick', function (e) {
		var tr = e.target.closest('tr[data-href]');
		if (tr && e.button === 1 && !e.target.closest('a, button, form')) window.open(tr.dataset.href, '_blank');
	});

	// ---------------------------------------------------------------- filters submit on change
	// delegated (lists refreshed in place get new selects); requestSubmit fires "submit", so the list refresh can take it over
	document.addEventListener('change', function (e) {
		var sel = e.target;
		if (!sel || !sel.classList || !sel.classList.contains('js-autosubmit') || !sel.form) return;
		if (sel.form.requestSubmit) sel.form.requestSubmit(); else sel.form.submit();
	});

	// ---------------------------------------------------------------- buttons shown only once a file is chosen (Update page: Check package)
	$$('[data-nu-needs-file]').forEach(function (b) {
		var input = $(b.getAttribute('data-nu-needs-file'));
		if (!input) { b.classList.remove('d-none'); return; }
		var sync = function () { b.classList.toggle('d-none', !(input.files && input.files.length)); };
		input.addEventListener('change', sync);
		sync();   // also after the browser restores a chosen file (back button)
	});

	// ---------------------------------------------------------------- buttons disabled while a text field is empty (Forgot password: Send link)
	$$('[data-nu-needs-text]').forEach(function (b) {
		var input = $(b.getAttribute('data-nu-needs-text'));
		if (!input) return;
		var sync = function () { b.disabled = !input.value.trim(); };
		['input', 'change'].forEach(function (ev) { input.addEventListener(ev, sync); });
		window.addEventListener('pageshow', sync);   // the browser fills fields again after the back button
		sync();
	});

	// ---------------------------------------------------------------- textarea[data-nu-fill-rows="15"]: takes the window's free height, at most
	// that many rows and never less than its own rows; a height the user dragged stays
	$$('textarea[data-nu-fill-rows]').forEach(function (ta) {
		var main = $('main'), max = parseInt(ta.getAttribute('data-nu-fill-rows'), 10) || 15, own = null;
		if (!main) return;
		var fit = function () {
			if (!ta.offsetParent) return;                                      // in a hidden tab
			if (own !== null && Math.abs(ta.offsetHeight - own) > 2) return;   // dragged by the user
			ta.style.height = '';
			var cs = getComputedStyle(ta), line = parseFloat(cs.lineHeight) || 24;
			var frame = ta.offsetHeight - ta.clientHeight + parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom);
			var last = Array.prototype.reduce.call(main.children, function (y, c) { return Math.max(y, c.getBoundingClientRect().bottom); }, 0);
			var free = window.innerHeight - (last + window.scrollY + parseFloat(getComputedStyle(main).paddingBottom));
			var min = ta.offsetHeight, h = Math.min(Math.max(min + free, ta.scrollHeight + ta.offsetHeight - ta.clientHeight), max * line + frame);   // no room: as high as its text
			if (h > min) ta.style.height = Math.floor(h) + 'px';
			own = ta.offsetHeight;
		};
		fit();
		window.addEventListener('load', fit);
		window.addEventListener('resize', fit);
		document.addEventListener('shown.bs.tab', fit);
	});

	// ---------------------------------------------------------------- textarea[data-nu-grow]: as high as its text – never less than its own
	// height, at most 60 % of the window (then it scrolls); a height the user dragged stays. Texts set by a script: window.nuGrowText(el)
	(function () {
		var SEL = 'textarea[data-nu-grow]';
		function grow(ta) {
			if (!ta.offsetParent || document.documentElement.classList.contains('nuDesigning')) return;   // in a hidden tab: when it is shown
			if (ta._nuGrow === undefined) ta._nuGrow = {min: ta.offsetHeight, own: ta.offsetHeight};
			var g = ta._nuGrow, y = window.scrollY;
			if (Math.abs(ta.offsetHeight - g.own) > 2) return;                 // dragged by the user
			if (g.own > g.min) ta.style.height = g.min + 'px';                 // measured at its own height, so it can shrink again
			var h = Math.max(g.min, Math.min(ta.scrollHeight + ta.offsetHeight - ta.clientHeight, Math.floor(window.innerHeight * .6)));
			if (h > ta.offsetHeight) ta.style.height = h + 'px';
			g.own = ta.offsetHeight;
			if (window.scrollY !== y) window.scrollTo({top: y, behavior: 'instant'});
		}
		function scan(root) {
			root = root || document;
			if (root.matches && root.matches(SEL)) grow(root);
			root.querySelectorAll(SEL).forEach(grow);
		}
		window.nuGrowText = scan;
		scan();
		window.addEventListener('load', function () { scan(); });
		['input', 'change'].forEach(function (ev) { document.addEventListener(ev, function (e) { if (e.target.matches && e.target.matches(SEL)) grow(e.target); }); });
		['shown.bs.tab', 'shown.bs.collapse'].forEach(function (ev) { document.addEventListener(ev, function () { scan(); }); });
		document.addEventListener('toggle', function (e) { if (e.target.open) scan(e.target); }, true);       // <details>
		var tm; window.addEventListener('resize', function () { clearTimeout(tm); tm = setTimeout(function () { scan(); }, 120); });
	})();

	// ---------------------------------------------------------------- height of the sticky top bar as --nu-nav-h: sticky
	// bars below it (start page edit bar) stop under it instead of sliding behind it
	(function () {
		var nav = $('.nu-navbar');
		if (!nav) return;
		// Written only when it differs: a custom property set on <html> makes the browser work out the style of every element
		// again – the style sheet's own value (57px) and a height that did not change need no write.
		var root = document.documentElement;
		var set = function () {
			var h = nav.offsetHeight + 'px', inline = root.style.getPropertyValue('--nu-nav-h').trim();
			if (inline ? inline === h : getComputedStyle(root).getPropertyValue('--nu-nav-h').trim() === h) return;
			root.style.setProperty('--nu-nav-h', h);
		};
		set();
		if (window.ResizeObserver) new ResizeObserver(set).observe(nav); else window.addEventListener('resize', set);
	})();

	// ---------------------------------------------------------------- menus of the collapsed top bar (phones): Bootstrap places them
	// without Popper (data-bs-popper="static") at the button's left edge, so the user menu ran off the right side – shift it into the screen
	document.addEventListener('shown.bs.dropdown', function (e) {
		var menu = e.target && e.target.parentNode ? e.target.parentNode.querySelector('.dropdown-menu.show') : null;
		if (!menu || menu.getAttribute('data-bs-popper') !== 'static') return;
		menu.style.left = '';
		menu.style.right = '';
		var vw = document.documentElement.clientWidth, gap = 8, r = menu.getBoundingClientRect();
		var shift = r.right > vw - gap ? r.right - (vw - gap) : (r.left < gap ? r.left - gap : 0);
		if (!shift) return;
		var left = parseFloat(window.getComputedStyle(menu).left) || 0;
		menu.style.right = 'auto';
		menu.style.left = (left - shift) + 'px';
		menu.style.maxWidth = (vw - 2 * gap) + 'px';
	});

	// ---------------------------------------------------------------- view only (admin role with "view"): the buttons of forms that
	// send something are switched off and a note says why – the server refuses the change anyway (NuAdmin::require)
	if (document.body.classList.contains('nuViewOnly')) {
		var voMain = $('main');
		if (voMain) {
			$$('form[method="post" i] [type="submit"], form[method="post" i] button:not([type]), [data-nu-save]', voMain).forEach(function (b) {
				b.disabled = true;
				b.title = document.body.getAttribute('data-nu-view-only') || '';
			});
			var voNote = document.createElement('div');
			voNote.className = 'alert alert-secondary small py-2 nuViewOnlyNote';
			voNote.innerHTML = '<i class="bi bi-eye me-1"></i>';
			voNote.appendChild(document.createTextNode(document.body.getAttribute('data-nu-view-only') || ''));
			voMain.insertBefore(voNote, voMain.firstChild);
		}
	}

	// ---------------------------------------------------------------- copy button: data-nu-copy="#field" puts the field's value on the clipboard
	$$('[data-nu-copy]').forEach(function (b) {
		var field = $(b.getAttribute('data-nu-copy'));
		if (field && field.readOnly) field.addEventListener('focus', function () { field.select(); });   // a read-only link: one click selects it
		b.addEventListener('click', function () {
			var f = $(b.getAttribute('data-nu-copy'));
			if (!f) return;
			var icon = b.querySelector('.bi');
			var ok = function () { if (icon) { icon.className = 'bi bi-clipboard-check'; setTimeout(function () { icon.className = 'bi bi-clipboard'; }, 1500); } };
			NuUtil.copy(f.value).then(ok, function () { f.select(); });   // refused: the text selected – Ctrl+C
		});
	});

	// ---------------------------------------------------------------- dialogues opened from inside a toolbar / dropdown (form info):
	// a sticky toolbar is its own stacking context, so the dialogue moves to <body> first (else it sits below its backdrop), and the
	// dropdown it was opened from closes
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-bs-toggle="modal"][data-bs-target]');
		if (!b) return;
		var m = document.querySelector(b.getAttribute('data-bs-target'));
		if (m && m.parentNode !== document.body) document.body.appendChild(m);
		var menu = b.closest('.dropdown-menu'), tg = menu && menu.parentNode ? menu.parentNode.querySelector('[data-bs-toggle="dropdown"]') : null;
		if (tg && window.nuBs) try { nuBs.dropdown(tg).hide(); } catch (x) { /* not a dropdown */ }
	}, true);

	// ---------------------------------------------------------------- copy a text: data-nu-copy-text="…" (form info)
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-nu-copy-text]');
		if (!b) return;
		e.preventDefault();
		NuUtil.copy(b.getAttribute('data-nu-copy-text') || '').then(function () { return true; }, function () { return false; }).then(function (ok) {
			var icon = b.querySelector('.bi');
			if (!icon) return;
			var was = icon.className.replace(/\bbi-clipboard(-check|-x)?\b/, '').trim();
			icon.className = was + ' ' + (ok ? 'bi-clipboard-check text-success' : 'bi-clipboard-x text-danger');
			b.classList.add('nuCopied');
			setTimeout(function () { icon.className = was + ' bi-clipboard'; b.classList.remove('nuCopied'); }, 1500);
		});
	});

	// ---------------------------------------------------------------- print view: Copy puts the table on the clipboard
	// as HTML (pastes as a table into Excel, Word, e-mail) and as tab-separated text; only visible columns, no filter row
	$$('[data-nu-copy-table]').forEach(function (b) {
		b.addEventListener('click', function () {
			var table = $(b.getAttribute('data-nu-copy-table'));
			if (!table) return;
			var esc = NuUtil.esc;
			var rows = [];
			table.querySelectorAll('tr').forEach(function (tr) {
				if (tr.classList.contains('nuFilterRow') || tr.offsetParent === null) return;
				var cells = [];
				tr.querySelectorAll('th, td').forEach(function (c) {
					if (c.offsetParent !== null) cells.push({ th: c.tagName === 'TH', text: c.innerText.replace(/\s+/g, ' ').trim() });
				});
				if (cells.length) rows.push(cells);
			});
			var text = rows.map(function (r) { return r.map(function (c) { return c.text; }).join('\t'); }).join('\r\n');
			var html = '<table border="1" cellspacing="0" cellpadding="3">' + rows.map(function (r) {
				return '<tr>' + r.map(function (c) { var t = c.th ? 'th' : 'td'; return '<' + t + '>' + esc(c.text) + '</' + t + '>'; }).join('') + '</tr>';
			}).join('') + '</table>';
			var label = b.querySelector('span'), orig = label.textContent;
			var done = function (ok) {
				label.textContent = b.getAttribute(ok ? 'data-nu-copied' : 'data-nu-copy-failed') || orig;
				b.classList.toggle('btn-success', ok); b.classList.toggle('btn-primary', !ok);
				setTimeout(function () { label.textContent = orig; b.classList.remove('btn-success'); b.classList.add('btn-primary'); }, 1800);
			};
			var fallback = function () {   // http without TLS or older browsers: copy the rendered table through a selection
				var box = document.createElement('div');
				box.style.cssText = 'position:fixed;left:-10000px;top:0';
				box.innerHTML = html;
				document.body.appendChild(box);
				var range = document.createRange(), sel = window.getSelection();
				range.selectNodeContents(box); sel.removeAllRanges(); sel.addRange(range);
				var ok = false;
				try { ok = document.execCommand('copy'); } catch (x) { ok = false; }
				sel.removeAllRanges(); box.remove();
				done(ok);
			};
			if (navigator.clipboard && window.ClipboardItem && window.isSecureContext) {
				navigator.clipboard.write([new ClipboardItem({
					'text/html': new Blob([html], { type: 'text/html' }), 'text/plain': new Blob([text], { type: 'text/plain' })
				})]).then(function () { done(true); }, fallback);
			} else fallback();
		});
	});

	// ---------------------------------------------------------------- CSV dialog of the print view: remember the options per browser, close after starting the download
	$$('form.js-csv-form').forEach(function (f) {
		var key = 'nunext.csv', saved = null;
		try { saved = JSON.parse(localStorage.getItem(key) || 'null'); } catch (x) { saved = null; }
		if (saved) {
			if (saved.sep && f.elements.sep.querySelector('option[value="' + saved.sep + '"]')) f.elements.sep.value = saved.sep;
			if (typeof saved.head === 'boolean') $('#nuCsvHead').checked = saved.head;
			if (typeof saved.bom === 'boolean') $('#nuCsvBom').checked = saved.bom;
		}
		f.addEventListener('submit', function () {
			try { localStorage.setItem(key, JSON.stringify({ sep: f.elements.sep.value, head: $('#nuCsvHead').checked, bom: $('#nuCsvBom').checked })); } catch (x) {}
			var m = f.closest('.modal');
			if (m && nuBs.ready()) setTimeout(function () { nuBs.modal(m).hide(); }, 150);
		});
	});

	// ---------------------------------------------------------------- record pages (user, access level): Save turns red on changes
	var recForm = $('#nuRecordForm');
	if (recForm) {
		var markDirty = function (e) {
			if (e && e.target && e.target.closest && e.target.closest('[data-nu-noguard]')) return;   // view switches, not data
			$$('button[form="nuRecordForm"]').forEach(function (b) { b.classList.add('nuSaveEdited'); });
		};
		recForm.addEventListener('input', markDirty);
		recForm.addEventListener('change', markDirty);
		recForm.addEventListener('click', function (e) { if (e.target.closest('.js-remove-row, .js-add-form')) markDirty(); });
	}

	// ---------------------------------------------------------------- fields remembered in this browser (localStorage)
	// <input data-nu-remember="key">: filled with the last value when the page opens (not after a post: data-nu-remember-keep),
	// stored when it changes and when its form is sent. E.g. the recipient of the test e-mail.
	$$('[data-nu-remember]').forEach(function (f) {
		var key = f.getAttribute('data-nu-remember');
		var store = function () { try { if (f.value.trim() !== '') localStorage.setItem(key, f.value.trim()); } catch (e) { /* storage blocked */ } };
		if (!f.hasAttribute('data-nu-remember-keep')) {
			try { var v = localStorage.getItem(key); if (v) f.value = v; } catch (e) { /* storage blocked */ }
		}
		f.addEventListener('change', store);
		if (f.form) f.form.addEventListener('submit', store);
	});

	// ---------------------------------------------------------------- flash messages shown as toasts (nu_flash(type, msg, true))
	if (nuBs.ready()) $$('.nuFlashToast').forEach(function (t) { nuBs.toast(t).show(); });

	// ---------------------------------------------------------------- messages at the top of the page that close by themselves:
	// the server says after how long (data-nu-autoclose, nu_flash_autoclose() in core/nulayout.php – "done" messages and short notes; warnings,
	// errors and messages with a link stay). Signed-in pages only; the time stands still while the pointer or the focus is on the message
	// and while the tab is in the background, so nothing disappears unread.
	if (document.body.classList.contains('nu-app')) $$('.alert[data-nu-autoclose]').forEach(function (al) {
		var left = parseInt(al.getAttribute('data-nu-autoclose'), 10) || 0, timer = null, since = 0, held = 0;
		if (left < 1000) return;
		function close() {
			if (!al.isConnected) return;
			var x = al.querySelector('.btn-close');
			if (x) x.click(); else al.remove();
		}
		function run() { if (timer || held > 0 || document.hidden) return; since = Date.now(); timer = setTimeout(close, left); }
		function stop() { if (!timer) return; clearTimeout(timer); timer = null; left = Math.max(1500, left - (Date.now() - since)); }
		al.addEventListener('mouseenter', function () { held++; stop(); });
		al.addEventListener('mouseleave', function () { held = Math.max(0, held - 1); run(); });
		al.addEventListener('focusin', function () { held++; stop(); });
		al.addEventListener('focusout', function () { held = Math.max(0, held - 1); run(); });
		document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else run(); });
		run();
	});

	// ---------------------------------------------------------------- tabs restored by a script: shown once every script of the
	// page has run (the hash tabs below, a remembered tab in nuprocedures.js …) – nutheme.js hid [data-nu-tab-restore] in the meantime
	(function () {
		var done = function () { document.documentElement.classList.remove('nuTabsPending'); };
		if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', done); else done();
	})();

	// ---------------------------------------------------------------- tabs kept in the address (update page: ul[data-nu-hash-tabs])
	// #<tab> opens that tab, #<element id> the tab that holds the element (old anchors such as #updHistory); a tab shown by a click
	// writes its name into the address (the first tab: none), so reloads, links and redirects after a form post come back to it
	$$('[data-nu-hash-tabs]').forEach(function (nav) {
		if (!nuBs.ready()) return;
		var first = nav.querySelector('[data-nu-tab]');
		function show(hash) {
			var name = (hash || '').replace(/^#/, '');
			if (!name) return;
			var btn = null, target = null;
			try { btn = nav.querySelector('[data-nu-tab="' + CSS.escape(name) + '"]'); } catch (e) { return; }
			if (!btn) {
				target = document.getElementById(name);
				var pane = target && target.closest('.tab-pane');
				if (pane) btn = nav.querySelector('[data-bs-target="#' + pane.id + '"]');
			}
			if (!btn) return;
			nuBs.tab(btn).show();
			if (target) setTimeout(function () { target.scrollIntoView({block: 'start'}); }, 60);
		}
		nav.addEventListener('shown.bs.tab', function (e) {
			var n = e.target.getAttribute('data-nu-tab');
			if (!n || ('#' + n) === location.hash) return;
			var target = location.hash && document.getElementById(location.hash.slice(1));
			if (target && e.target.getAttribute('data-bs-target') === '#' + (target.closest('.tab-pane') || {}).id) return;   // #updHistory inside it: keep
			// ?tab= of the server follows the tab clicked, so a reload opens the same tab without hiding the page
			var u = new URL(location.href);
			if (u.searchParams.has('tab')) { if (e.target === first) u.searchParams.delete('tab'); else u.searchParams.set('tab', n); }
			u.hash = e.target === first ? '' : n;
			history.replaceState(null, '', u.pathname + u.search + u.hash);
		});
		show(location.hash);
		window.addEventListener('hashchange', function () { show(location.hash); });
	});

	// ---------------------------------------------------------------- collapse whose open / closed state is remembered in this browser
	// <div class="collapse" id="x" data-nu-remember-open="key">: opened at once when it was open last time (localStorage key = '1');
	// data-nu-force-open: the server opened it (e.g. a package waits in _update/) – the stored state does not close it.
	$$('.collapse[data-nu-remember-open]').forEach(function (el) {
		var key = el.getAttribute('data-nu-remember-open');
		var toggles = el.id ? $$('[data-bs-target="#' + el.id + '"]') : [];
		var saved = null;
		saved = nuStore.get(key);
		if (saved === '1' && !el.classList.contains('show')) {
			el.classList.add('show');
			toggles.forEach(function (b) { b.classList.remove('collapsed'); b.setAttribute('aria-expanded', 'true'); });
		}
		// open by default (update page → GitHub): folded last time → folded again, unless the server forces it open
		if (saved === '0' && el.classList.contains('show') && !el.hasAttribute('data-nu-force-open')) {
			el.classList.remove('show');
			toggles.forEach(function (b) { b.classList.add('collapsed'); b.setAttribute('aria-expanded', 'false'); });
		}
		var store = function (v) { return function (e) { if (e.target !== el) return; nuStore.set(key, v); }; };
		el.addEventListener('shown.bs.collapse', store('1'));
		el.addEventListener('hidden.bs.collapse', store('0'));
	});

	// a button inside a folded area's header that opens something inside it: data-nu-open-first="#area" unfolds the area first
	$$('[data-nu-open-first]').forEach(function (b) {
		b.addEventListener('click', function () {
			var area = $(b.getAttribute('data-nu-open-first'));
			if (area && !area.classList.contains('show') && nuBs.ready()) nuBs.collapse(area, {toggle: false}).show();
		});
	});

	// ---------------------------------------------------------------- list footer: click on "Page x / y" → enter a page, Enter jumps there
	window.nuBindPagerJump = function (root) { $$('.nuPagerJump', root).forEach(bindJump); };   // also for lists refreshed in place
	window.nuBindPagerJump(document);
	function bindJump(btn) {
		if (btn.nuJump) return;
		btn.nuJump = true;
		btn.addEventListener('click', function () {
			var pages = parseInt(btn.getAttribute('data-nu-pages'), 10) || 1, cur = parseInt(btn.getAttribute('data-nu-page'), 10) || 1;
			var box = document.createElement('span'), inp = document.createElement('input'), of = document.createElement('span');
			box.className = 'nuPagerJumpBox';
			inp.type = 'number'; inp.min = '1'; inp.max = String(pages); inp.step = '1'; inp.value = String(cur);
			inp.className = 'form-control form-control-sm'; inp.inputMode = 'numeric';
			inp.setAttribute('aria-label', btn.getAttribute('data-nu-label') || 'Page');
			of.textContent = '/ ' + pages;
			box.appendChild(inp); box.appendChild(of);
			btn.hidden = true;
			btn.parentNode.insertBefore(box, btn.nextSibling);
			inp.focus(); inp.select();
			var done = false;
			var close = function () { if (done) return; done = true; box.remove(); btn.hidden = false; };
			var go = function () {
				var n = parseInt(inp.value, 10);
				if (isNaN(n)) { close(); btn.focus(); return; }
				n = Math.max(1, Math.min(pages, n));
				if (n === cur) { close(); btn.focus(); return; }
				done = true;
				inp.disabled = true;
				var to = btn.getAttribute('data-nu-url').replace('__PG__', String(n));
				if (window.nuListGo && window.nuListGo(to)) return;   // list refreshed in place (assets/js/nulistsmooth.js)
				window.location.href = to;
			};
			inp.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') { e.preventDefault(); go(); }
				else if (e.key === 'Escape') { e.preventDefault(); close(); btn.focus(); }
			});
			inp.addEventListener('blur', close);
		});
	}

	// ---------------------------------------------------------------- list filters shown at once on wide screens
	// <div class="collapse" data-nu-open-min="800">: open when the window is at least that wide (the filter button still hides them)
	window.nuOpenMin = function (root) {
		// list filters opened because one is set stay folded on phones – the chips show what is set
		$$('.collapse.nuLvPhFold', root).forEach(function (c) {
			if (window.innerWidth < 768) {
				c.classList.remove('show');
				$$('[data-bs-target="#' + c.id + '"]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); b.classList.add('collapsed'); });
			}
			c.classList.remove('nuLvPhFold');
		});
		// notices folded on phones: <details open data-nu-phone-fold> closes below 576 px (the page starts open – no shift on wider screens)
		$$('details[data-nu-phone-fold][open]', root).forEach(function (d) { if (window.innerWidth < 576) d.open = false; });
		$$('.collapse[data-nu-open-min]', root).forEach(function (c) {
			var min = parseInt(c.getAttribute('data-nu-open-min'), 10) || 0;
			if (window.innerWidth < min || c.classList.contains('show')) return;
			c.classList.add('show');
			$$('[data-bs-target="#' + c.id + '"]').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); b.classList.remove('collapsed'); });
		});
	};
	window.nuOpenMin(document);
	// form lists (review H2): the column filters start folded on phones (CSS .nuFltPhoneHide) – the funnel opens them the first time
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('.nuFilterToggle[data-bs-target="#nuBrowseFilters"]');
		var c = b && document.getElementById('nuBrowseFilters');
		if (!c || !c.classList.contains('nuFltPhoneHide') || window.innerWidth >= (c.classList.contains('nuFltTabHide') ? 992 : 576)) return;
		e.preventDefault(); e.stopImmediatePropagation();
		c.classList.remove('nuFltPhoneHide', 'nuFltTabHide'); c.classList.add('show'); b.setAttribute('aria-expanded', 'true');
	}, true);

	// ---------------------------------------------------------------- "Please check the highlighted fields"
	// The message becomes a button: it lists the fields marked .is-invalid (label + message); a click on one shows its tab / folded
	// section, scrolls to it and puts the cursor there.
	$$('.alert.nuCheckForm').forEach(function (al) {
		var seen = [], items = [];
		$$('.is-invalid').forEach(function (f) {
			if (seen.indexOf(f) >= 0 || f.closest('.nuCheckForm') || (f.type === 'hidden')) return;
			seen.push(f);
			var id = f.id, lbl = id ? document.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(id) : id) + '"]') : null;
			var col = f.closest('.col, [class*="col-"], .mb-3, .form-group') || f.parentElement;
			if (!lbl && col) lbl = col.querySelector('.form-label, label');
			var name = (lbl ? lbl.textContent : '') || f.getAttribute('aria-label') || f.getAttribute('placeholder') || f.name || id || '';
			var fb = col ? col.querySelector('.invalid-feedback') : null;
			items.push({el: f, name: name.replace(/\*/g, '').replace(/\s+/g, ' ').trim(), msg: fb ? fb.textContent.replace(/\s+/g, ' ').trim() : ''});
		});
		if (!items.length) return;
		var msg = al.querySelector('div:not(.nuCheckList)') || al;
		var btn = document.createElement('button');
		btn.type = 'button'; btn.className = 'btn btn-link p-0 text-reset text-start text-decoration-none nuCheckToggle';
		btn.setAttribute('aria-expanded', 'false'); if (al.getAttribute('data-tip')) btn.title = al.getAttribute('data-tip');
		var chev = document.createElement('i'); chev.className = 'bi bi-chevron-right me-1 nuCheckChev'; chev.setAttribute('aria-hidden', 'true');
		btn.appendChild(chev); btn.appendChild(document.createTextNode(msg.textContent.trim() + ' (' + items.length + ')'));
		var list = document.createElement('ul'); list.className = 'nuCheckList mb-0 mt-1 ps-3'; list.hidden = true;
		items.forEach(function (it) {
			var li = document.createElement('li'), a = document.createElement('a');
			a.href = '#'; a.className = 'link-danger nuCheckItem';
			var b = document.createElement('strong'); b.textContent = it.name || '?'; a.appendChild(b);
			if (it.msg) a.appendChild(document.createTextNode(' – ' + it.msg));
			a.addEventListener('click', function (e) { e.preventDefault(); reveal(it.el); });
			li.appendChild(a); list.appendChild(li);
		});
		msg.textContent = ''; msg.appendChild(btn); msg.appendChild(list);
		btn.addEventListener('click', function () {
			list.hidden = !list.hidden;
			btn.setAttribute('aria-expanded', list.hidden ? 'false' : 'true');
			chev.className = 'bi bi-chevron-' + (list.hidden ? 'right' : 'down') + ' me-1 nuCheckChev';
		});
	});
	/** Shows a field wherever it is (tab pane, folded section, Tom Select) and puts the cursor there. */
	function reveal(f) {
		var pane = f.closest('.tab-pane');
		if (pane && !pane.classList.contains('active') && pane.id) {
			var t = document.querySelector('[data-bs-target="#' + pane.id + '"], [href="#' + pane.id + '"]');
			if (t) { if (window.nuBs && nuBs.ready()) nuBs.tab(t).show(); else t.click(); }
		}
		var c = f.closest('.collapse:not(.show)');
		if (c && window.nuBs && nuBs.ready()) nuBs.collapse(c, {toggle: false}).show();
		var d = f.closest('details:not([open])'); if (d) d.open = true;
		setTimeout(function () {
			var target = f.tomselect ? f.tomselect.wrapper : (f.offsetParent === null && f.nextElementSibling ? f.nextElementSibling : f);
			(target || f).scrollIntoView({block: 'center', behavior: 'smooth'});
			if (f.tomselect) f.tomselect.focus(); else if (f.offsetParent !== null) f.focus({preventScroll: true});
		}, 250);
	}

	// ---------------------------------------------------------------- confirm dialogs (form[data-confirm])
	var modalEl = $('#nuConfirm');
	var pending = null, pendingSub = null, askCancel = null;
	if (modalEl && nuBs.ready()) {
		var modal = nuBs.modal(modalEl);
		var okBtn = $('.js-confirm-ok', modalEl), okText = okBtn.textContent, okClass = okBtn.className;
		$('.js-confirm-ok', modalEl).addEventListener('click', function () {
			var f = pending, sub = pendingSub; pending = pendingSub = null;
			// the question about unsaved changes comes next: it opens when this dialogue has closed
			if (f && typeof f !== 'function' && losesEdits(f)) modalEl.addEventListener('hidden.bs.modal', function () { sendConfirmed(f, sub); }, { once: true });
			modal.hide();
			if (!f) return;
			if (typeof f === 'function') { f(); return; }   // nuConfirmAsk() below
			// the submit event comes again: the button's name and value are sent, a send-once form shows its spinner (form[data-nu-once] below)
			if (!losesEdits(f)) sendConfirmed(f, sub);
		});
		window.nuBindConfirm = function (root) { $$('form[data-confirm]', root).forEach(bindConfirm); };   // lists refreshed in place
		window.nuBindConfirm(document);
		function bindConfirm(f) {
			if (f.nuConfirmBound) return;
			f.nuConfirmBound = true;
			f.addEventListener('submit', function (e) {
				if (f.nuConfirmed) return;
				if (e.submitter && e.submitter.hasAttribute('data-no-confirm')) return;   // e.g. "Save rule" next to "Delete now"
				e.preventDefault();
				pending = f;
				pendingSub = e.submitter;
				askCancel = null;
				$('.js-confirm-text', modalEl).textContent = f.getAttribute('data-confirm');
				// optional own button text / style: data-confirm-ok="Refresh" data-confirm-class="btn btn-primary"
				okBtn.textContent = f.getAttribute('data-confirm-ok') || okText;
				okBtn.className = (f.getAttribute('data-confirm-class') || okClass.replace(/\bjs-confirm-ok\b/, '').trim()) + ' js-confirm-ok';
				if (/\bbtn-danger\b/.test(okBtn.className)) modalEl.addEventListener('shown.bs.modal', function g() {   // dangerous: Cancel is the default (review E4)
					modalEl.removeEventListener('shown.bs.modal', g);
					var c = modalEl.querySelector('.modal-footer [data-bs-dismiss="modal"]'); if (c) c.focus();
				});
				modal.show();
			});
		}
		/** The same dialog for a script: nuConfirmAsk(text, onOk[, okLabel, okClass]) – onOk runs after OK, nothing on Cancel. */
		// extra (review E4): {title, details: [lines shown as a list below the text], note, cancelFirst: true = Cancel gets the focus}
		var titleEl = $('#nuConfirmTitle', modalEl), titleText = titleEl ? titleEl.textContent : '';
		var closing = false;
		modalEl.addEventListener('hide.bs.modal', function () { closing = true; });
		modalEl.addEventListener('hidden.bs.modal', function () { closing = false; });
		window.nuConfirmAsk = function (text, onOk, okLabel, cls, extra) {
			if (closing) {                                       // the question before is fading out: Bootstrap would not show this one
				modalEl.addEventListener('hidden.bs.modal', function () { window.nuConfirmAsk(text, onOk, okLabel, cls, extra); }, { once: true });
				return;
			}
			extra = extra || {};
			pending = onOk;
			askCancel = typeof extra.onCancel === 'function' ? extra.onCancel : null;   // extra.onCancel: after Cancel / Esc / ×
			var box = $('.js-confirm-text', modalEl);
			box.textContent = text;
			if (extra.details && extra.details.length) {
				var ul = document.createElement('ul'); ul.className = 'mb-0 mt-2 small nuConfirmDetails';
				extra.details.forEach(function (d) { var li = document.createElement('li'); li.textContent = d; ul.appendChild(li); });
				box.appendChild(ul);
			}
			if (extra.note) { var p = document.createElement('p'); p.className = 'mb-0 mt-2 small text-body-secondary'; p.textContent = extra.note; box.appendChild(p); }
			if (titleEl) titleEl.textContent = extra.title || titleText;
			okBtn.textContent = okLabel || okText;
			okBtn.className = (cls || okClass.replace(/\bjs-confirm-ok\b/, '').trim()) + ' js-confirm-ok';
			if (extra.cancelFirst) modalEl.addEventListener('shown.bs.modal', function f() {
				modalEl.removeEventListener('shown.bs.modal', f);
				var c = modalEl.querySelector('.modal-footer [data-bs-dismiss="modal"]'); if (c) c.focus();
			});
			modal.show();
		};
		modalEl.addEventListener('hidden.bs.modal', function () {
			if (titleEl) titleEl.textContent = titleText;
			var c = askCancel; askCancel = null;
			if (c && pending) { pending = null; c(); }                    // closed without OK (OK clears pending first)
		});
	}

	/** Opens url in a new tab that comes to the front, also from a Ctrl+click (see below why setTimeout). */
	window.nuOpenTabFront = function (url) {
		setTimeout(function () {
			var w = window.open(url, '_blank');
			if (w) { try { w.opener = null; w.focus(); } catch (x) { /* ignore */ } }
			else window.location.href = url;              // blocked as pop-up: open it here instead
		}, 0);
	};

	// ---------------------------------------------------------------- start page: Ctrl / Cmd + click on a tile opens it in a new tab that gets the focus
	// The browser's own Ctrl+click opens a background tab – and Chrome / Firefox 130+ apply the same to window.open() called while the
	// Ctrl+click event is running (they read the modifier keys of the current event). Opened a moment later (setTimeout) there is no
	// current event any more, but still the user's "transient activation" (pop-ups allowed for a few seconds), so the tab opens in front.
	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || !(e.ctrlKey || e.metaKey) || e.shiftKey || e.altKey) return;
		var a = e.target.closest && e.target.closest('a.nu-tile[href], a.nuHomeTile[href], .nuHomeAction a[href]');
		if (!a) return;
		var href = a.getAttribute('href');
		if (!href || href.charAt(0) === '#') return;
		e.preventDefault();
		window.nuOpenTabFront(a.href);
	});

	// ---------------------------------------------------------------- buttons that cannot act: [data-nu-info] shows why (in the confirm dialog, OK hidden)
	// e.g. Delete of an access level that users still have – a disabled button would just do nothing.
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-nu-info]');
		if (!b) return;
		e.preventDefault();
		var m = $('#nuConfirm'), msg = b.getAttribute('data-nu-info');
		if (!m || !nuBs.ready()) { window.alert(msg); return; }
		var ok = $('.js-confirm-ok', m);
		$('.js-confirm-text', m).textContent = msg;
		if (ok) ok.hidden = true;
		m.addEventListener('hidden.bs.modal', function () { if (ok) ok.hidden = false; }, { once: true });
		nuBs.modal(m).show();
	});

	// ---------------------------------------------------------------- row choice dialog (users list: Delete / Archive)
	// the row button carries data-choice-action (form URL), data-choice-name and data-choice-archived
	$$('.nuRowChoice').forEach(function (m) {
		m.addEventListener('show.bs.modal', function (e) {
			var b = e.relatedTarget;
			if (!b) return;
			$('form', m).setAttribute('action', b.getAttribute('data-choice-action'));
			$$('.js-choice-name', m).forEach(function (n) { n.textContent = b.getAttribute('data-choice-name') || ''; });
			var archived = b.getAttribute('data-choice-archived') === '1';
			var arch = $('.js-choice-archive', m), note = $('.js-choice-archived-note', m);
			if (arch) arch.disabled = archived;
			if (note) note.hidden = !archived;
		});
	});

	// ---------------------------------------------------------------- tabs that remember the open tab (access level form)
	// <ul class="nav-tabs" data-nu-tabfield="<hidden input id>">: the open tab's data-nu-tab goes into that input (sent with Save, so the
	// page after saving shows the same tab) and into the address (?tab=…, kept on reload); a field the browser finds invalid opens its tab.
	$$('ul[data-nu-tabfield]').forEach(function (tabs) {
		var field = document.getElementById(tabs.getAttribute('data-nu-tabfield'));
		if (!field) return;
		tabs.addEventListener('shown.bs.tab', function (e) {
			var v = e.target.getAttribute('data-nu-tab') || '';
			field.value = v;
			try {
				var u = new URL(window.location.href);
				if (v) u.searchParams.set('tab', v); else u.searchParams.delete('tab');
				window.history.replaceState(window.history.state, '', u.toString());
			} catch (x) { /* old browser: the address stays */ }
		});
		if (field.form) field.form.addEventListener('invalid', function (e) {
			var pane = e.target.closest && e.target.closest('.tab-pane');
			if (!pane || pane.classList.contains('active')) return;
			var btn = tabs.querySelector('[data-bs-target="#' + pane.id + '"]');
			if (btn) nuBs.tab(btn).show();
		}, true);
	});

	// ---------------------------------------------------------------- access level: form rights grid
	var body = $('.js-rights-body');
	if (body) {
		var tpl = $('#rightRowTpl');
		var addSel = $('.js-add-form');
		var counter = 0;

		var rows = function () { return $$('tr[data-form]', body).filter(function (r) { return r.getAttribute('data-form') !== ''; }); };
		var removed = function (el) { return !!el.closest('tr.nuRowRemoved'); };
		var labels = {remove: body.getAttribute('data-label-remove'), undo: body.getAttribute('data-label-undo'), pending: body.getAttribute('data-label-pending')};

		var refresh = function () {
			var all = rows(), n = all.filter(function (r) { return !r.classList.contains('nuRowRemoved'); }).length;
			$$('.js-rights-count').forEach(function (b) { b.textContent = n; });                       // rows that stay after saving
			var empty = $('.js-rights-empty', body);
			if (empty) empty.classList.toggle('d-none', all.length > 0);
			syncColumnToggles();
		};

		var syncColumnToggles = function () {
			$$('.js-col-toggle').forEach(function (t) {
				var col = t.getAttribute('data-col');
				var boxes = $$('input[type=checkbox][data-col="' + col + '"]', body).filter(function (b) { return !removed(b) && !b.closest('tr').classList.contains('d-none'); });   // the rows shown
				var on = boxes.filter(function (b) { return b.checked; }).length;
				t.checked = boxes.length > 0 && on === boxes.length;
				t.indeterminate = on > 0 && on < boxes.length;
			});
			var grid = body.closest('table');
			if (grid.nuRc) grid.nuRc.refresh();                              // the cards of phones (nurightscards.js)
		};

		var setOptionUsed = function (formId, used) {
			if (!addSel) return;
			$$('option', addSel).forEach(function (o) { if (o.value === formId) o.disabled = used; });
		};

		var addRow = function (formId, label) {
			if (!formId || body.querySelector('tr[data-form="' + CSS.escape(formId) + '"]')) return;
			var key = 'n' + Date.now().toString(36) + (counter++);
			var frag = tpl.content.cloneNode(true);
			var tr = $('tr', frag);
			tr.setAttribute('data-form', formId);
			$$('input', tr).forEach(function (i) { i.name = i.name.replace('__KEY__', key); });
			$('input[name$="[form]"]', tr).value = formId;
			$('.js-form-label', tr).textContent = label;
			var adm = $('.js-admin-right', tr);                 // admin-equivalent form (NuSecurity::ADMIN_FORMS): warning icon
			if (adm && (' ' + (body.getAttribute('data-admin-forms') || '') + ' ').indexOf(' ' + formId + ' ') >= 0) adm.hidden = false;
			body.insertBefore(frag, $('.js-rights-empty', body));
			setOptionUsed(formId, true);
		};

		var labelOf = function (formId) {
			var o = addSel && $$('option', addSel).filter(function (x) { return x.value === formId; })[0];
			return o ? o.textContent.trim() : formId;
		};

		if (addSel) {
			$('.js-add-form-btn').addEventListener('click', function () {
				addRow(addSel.value, labelOf(addSel.value));
				addSel.value = '';
				refresh();
			});
			addSel.addEventListener('change', function () {
				if (addSel.value) { addRow(addSel.value, labelOf(addSel.value)); addSel.value = ''; refresh(); }
			});
			// "Several…": dialog to add many forms at once – filter by search (code, description, table, id), group, type, own / system
			var am = $('#addFormsModal'), amData = [];
			try { amData = JSON.parse(($('#addFormsData') || {}).textContent || '[]'); } catch (x) { amData = []; }
			if (am && amData.length) {
				var amList = $('#amList'), amSel = {};
				var inList = function (id) { return !!body.querySelector('tr[data-form="' + CSS.escape(id) + '"]'); };
				var amMatches = function (all) {
					var q = NuUtil.fold($('#amSearch').value.trim()), gr = $('#amGroup').value, ty = $('#amType').value, kind = $('#amKind').value, hide = !all && $('#amHideUsed').checked;
					return amData.filter(function (f) {
						if (gr !== '*' && f.group !== gr) return false;
						if (ty !== '*' && f.type !== ty) return false;
						if (kind !== '*' && f.system !== (kind === 'system')) return false;
						if (hide && inList(f.id)) return false;
						return q === '' || NuUtil.fold(f.code + ' ' + f.desc + ' ' + f.table + ' ' + f.id + ' ' + f.group).indexOf(q) >= 0;
					});
				};
				var amRender = function () {
					var list = amMatches(), sel = Object.keys(amSel).length, open = 0;
					amList.textContent = '';
					list.forEach(function (f) {
						var used = inList(f.id); if (!used) open++;
						var lab = document.createElement('label');
						lab.className = 'list-group-item list-group-item-action d-flex align-items-center gap-2 py-1 small' + (used ? ' text-body-secondary' : '');
						var cb = document.createElement('input');
						cb.type = 'checkbox'; cb.className = 'form-check-input flex-none m-0'; cb.value = f.id;
						cb.checked = used || !!amSel[f.id]; cb.disabled = used;
						var txt = document.createElement('span'); txt.className = 'flex-grow-1 text-truncate'; txt.textContent = f.label;
						lab.appendChild(cb); lab.appendChild(txt);
						if (f.group) { var g = document.createElement('span'); g.className = 'badge bg-secondary-subtle text-secondary-emphasis border fw-normal'; g.textContent = f.group; lab.appendChild(g); }
						if (f.table) { var tb = document.createElement('code'); tb.className = 'small text-body-secondary d-none d-md-inline'; tb.textContent = f.table; lab.appendChild(tb); }
						if (used) { var u = document.createElement('span'); u.className = 'small fst-italic'; u.textContent = am.getAttribute('data-in-list'); lab.appendChild(u); }
						amList.appendChild(lab);
					});
					var em = $('#amEmpty');
					em.classList.toggle('d-none', list.length > 0);
					em.textContent = am.getAttribute(list.length === 0 && amMatches(true).length > 0 ? 'data-all-used' : 'data-none');
					amList.classList.toggle('d-none', list.length === 0);
					$('#amCount').textContent = (am.getAttribute('data-found') || '%s · %s').replace('%s', list.length).replace('%s', sel);
					var add = $('#amAdd'); add.disabled = sel === 0;
					$('span', add).textContent = (am.getAttribute('data-add') || 'Add %s').replace('%s', sel);
					$('#amAll').disabled = open === 0;
				};
				amList.addEventListener('change', function (e) {
					if (e.target.type !== 'checkbox') return;
					if (e.target.checked) amSel[e.target.value] = true; else delete amSel[e.target.value];
					amRender();
				});
				['amSearch', 'amGroup', 'amType', 'amKind', 'amHideUsed'].forEach(function (id) { $('#' + id).addEventListener(id === 'amSearch' ? 'input' : 'change', amRender); });
				$('#amAll').addEventListener('click', function () { amMatches().forEach(function (f) { if (!inList(f.id)) amSel[f.id] = true; }); amRender(); });
				$('#amNone').addEventListener('click', function () { amSel = {}; amRender(); });
				$('#amSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
				am.addEventListener('show.bs.modal', function () { amSel = {}; amRender(); });
				am.addEventListener('shown.bs.modal', function () { $('#amSearch').focus(); });
				$('#amAdd').addEventListener('click', function () {
					var rights = {};
					$$('.js-am-right', am).forEach(function (r) { rights[r.getAttribute('data-col')] = r.checked; });
					var added = 0;
					amData.forEach(function (f) {                  // in the order of the list (by code)
						if (!amSel[f.id] || inList(f.id)) return;
						addRow(f.id, f.label);
						var tr = body.querySelector('tr[data-form="' + CSS.escape(f.id) + '"]');
						if (tr) $$('input[type=checkbox][data-col]', tr).forEach(function (c) { c.checked = rights[c.getAttribute('data-col')] !== false; });
						added++;
					});
					refresh();
					if (added) body.dispatchEvent(new Event('change', {bubbles: true}));   // Save turns red
					nuBs.modal(am).hide();
				});
			}
		}

		// remove: the row is crossed out and deleted when the access level is saved; the same button undoes it.
		// The form stays taken in "Add form" meanwhile – undo brings the row back instead of adding it twice.
		var markRemoved = function (tr, on) {
			var flag = $('.js-remove-flag', tr);
			on = window.nuToggleRemoved(tr, $('.js-remove-row', tr), labels, on);
			if (flag) flag.value = on ? '1' : '';
		};
		rows().forEach(function (tr) { var f = $('.js-remove-flag', tr); if (f && f.value === '1') markRemoved(tr, true); });   // after a failed save
		refresh();
		body.addEventListener('click', function (e) {
			var btn = e.target.closest('.js-remove-row');
			if (!btn) return;
			markRemoved(btn.closest('tr'));
			refresh();
		});

		body.addEventListener('change', function (e) {
			if (e.target.matches('input[type=checkbox][data-col]')) syncColumnToggles();
		});

		$$('.js-col-toggle').forEach(function (t) {
			t.addEventListener('change', function () {
				var col = t.getAttribute('data-col');
				$$('input[type=checkbox][data-col="' + col + '"]', body).forEach(function (b) {
					if (!b.closest('tr').classList.contains('d-none') && !removed(b)) b.checked = t.checked;   // only visible (filtered) rows, not crossed out
				});
				syncColumnToggles();
			});
		});

		// filter: the text field + chips (rights as ticked when chosen) + group / data mode / form type
		var filter = $('.js-rights-filter'), flt = $('#accRightsFlt'), chip = '';
		var ticked = function (r, c) { var b = $('input[type=checkbox][data-col="' + c + '"]', r); return !!(b && b.checked); };
		var CHIPS = {
			add: function (r) { return ticked(r, 'add'); },
			save: function (r) { return ticked(r, 'save'); },
			delete: function (r) { return ticked(r, 'delete'); },
			print: function (r) { return ticked(r, 'print') && !ticked(r, 'add') && !ticked(r, 'save') && !ticked(r, 'delete'); },
			none: function (r) { return !$$('input[type=checkbox][data-col]', r).some(function (b) { return b.checked; }); }
		};
		var applyFilter = function () {
			var q = filter ? NuUtil.fold(filter.value.trim()) : '', sel = {}, active = q !== '' || chip !== '';
			if (flt) $$('.accFltSel', flt).forEach(function (s) { sel[s.getAttribute('data-flt')] = s.value; });
			if ((sel.group || '') !== '' || (sel.dm || '*') !== '*' || (sel.ft || '*') !== '*') active = true;
			var all = rows(), shown = 0;
			all.forEach(function (r) {
				var text = NuUtil.fold($('.js-form-label', r).textContent + ' ' + r.getAttribute('data-form'));
				var ok = q === '' || text.indexOf(q) !== -1;
				if (ok && chip !== '' && CHIPS[chip]) ok = CHIPS[chip](r);
				if (ok && sel.group) ok = sel.group === '-' ? (r.getAttribute('data-group') || '') === '' : r.getAttribute('data-group') === sel.group;
				['dm', 'ft'].forEach(function (k) {
					if (!ok || sel[k] === undefined || sel[k] === '*') return;
					var m = $('select.nuAccMode-' + k, r);
					ok = !!m && m.value === sel[k];
				});
				r.classList.toggle('d-none', !ok);
				if (ok) shown++;
			});
			var cnt = $('.js-rights-shown');
			if (cnt) {
				cnt.hidden = !active;
				cnt.textContent = (cnt.getAttribute('data-fmt') || '%1$d / %2$d').replace('%1$d', shown).replace('%2$d', all.length);
			}
			var rs = flt && $('.accFltReset', flt);
			var mb = $('.accPhBtn[data-acc-open="#accRightsFlt"]'), set = (chip !== '' ? 1 : 0) + ((sel.group || '') !== '' ? 1 : 0) + ((sel.dm || '*') !== '*' ? 1 : 0) + ((sel.ft || '*') !== '*' ? 1 : 0);
			if (mb) { $('.accFltMoreN', mb).textContent = set ? ' ' + set : ''; mb.classList.toggle('active', set > 0); }
			if (rs) rs.hidden = !active || (chip === '' && (sel.group || '') === '' && (sel.dm || '*') === '*' && (sel.ft || '*') === '*');
			syncColumnToggles();
		};
		if (filter) filter.addEventListener('input', applyFilter);
		$$('.accPhBtn').forEach(function (b) {                                      // phones: filters / Add form fold
			b.addEventListener('click', function () { b.setAttribute('aria-expanded', $(b.getAttribute('data-acc-open')).classList.toggle('accOpen') ? 'true' : 'false'); });
		});
		if (flt) {
			flt.addEventListener('click', function (e) {
				var c = e.target.closest('.accFltChip'), rs = e.target.closest('.accFltReset');
				if (rs) {
					chip = '';
					$$('.accFltSel', flt).forEach(function (s) { s.selectedIndex = 0; });
				} else if (c) {
					chip = c.getAttribute('data-chip') || '';
				} else return;
				$$('.accFltChip', flt).forEach(function (b) {
					var on = (b.getAttribute('data-chip') || '') === chip;
					b.classList.toggle('active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				applyFilter();
			});
			flt.addEventListener('change', function (e) { if (e.target.closest('.accFltSel')) applyFilter(); });
		}

		refresh();
	}
})();

// phones show Save / Clone / Delete as icons only (nuapp.css): their text becomes the tooltip
(function () {
	'use strict';
	document.querySelectorAll('.nuTitleBar .btn, #nuSaveButton, #nuCloneButton, #nuDeleteButton').forEach(function (b) {
		if (b.title || !b.querySelector(':scope > .bi')) return;
		if (!(b.hasAttribute('data-nu-save') || /^nu(Save|Clone|Delete)Button$/.test(b.id) || b.querySelector(':scope > .bi-copy, :scope > .bi-trash'))) return;
		var txt = b.textContent.trim();
		if (txt) b.title = txt;
	});
})();

// info icons (i) with a hover / focus tooltip: <span data-bs-toggle="tooltip" title="…">
(function () {
	'use strict';
	if (!nuBs.ready()) return;
	document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { nuBs.tooltip(el); });
	// only one tooltip at a time: showing one hides the others; a tap / click elsewhere closes them (touch screens keep
	// click-triggered tooltips open otherwise)
	var hideOthers = function (keep) {
		document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
			if (el === keep) return;
			var t = nuBs.tooltipOf(el);
			if (t && el.getAttribute('aria-describedby')) t.hide();
		});
	};
	document.addEventListener('show.bs.tooltip', function (e) {
		// none from the page behind an open dialogue
		if (document.querySelector('.modal.show') && !(e.target.closest && e.target.closest('.modal'))) { e.preventDefault(); return; }
		hideOthers(e.target);
	});
	// a dialogue or a send closes every tooltip: a tap on a button with a tooltip (Check & install) showed it on top
	// of the progress dialogue that the same tap opened – touch screens show tooltips on tap and keep them
	document.addEventListener('show.bs.modal', function () { hideOthers(null); });
	document.addEventListener('submit', function () { hideOthers(null); }, true);
	document.addEventListener('click', function (e) {
		var on = e.target.closest && e.target.closest('[data-bs-toggle="tooltip"]');
		if (!on) hideOthers(null);
	}, true);
	// touch screens: a second tap on an (i) closes its tip. The tap shows it through focus / mouseenter and the element keeps the
	// focus, so Bootstrap leaves it open; whether it was open is read at pointerdown – the first tap opens it before the click
	var openAtTap = null;
	document.addEventListener('pointerdown', function (e) {
		openAtTap = null;
		if (e.pointerType === 'mouse') return;
		var on = e.target.closest && e.target.closest('[data-bs-toggle="tooltip"]');
		if (on && on.getAttribute('aria-describedby') && !/click/.test(on.getAttribute('data-bs-trigger') || '')) openAtTap = on;
	}, true);
	document.addEventListener('click', function (e) {
		var on = e.target.closest && e.target.closest('[data-bs-toggle="tooltip"]');
		if (!on || on !== openAtTap) return;
		openAtTap = null;
		var t = nuBs.tooltipOf(on);
		if (t) t.hide();
		if (document.activeElement === on) on.blur();
	}, true);
})();

// Dialogues with a question (#nuLeave, #nuConfirm – class nuKeyDlg): Tab, Shift+Tab and the arrow keys go round their buttons (not the ×,
// Esc does the same), the underlined letter of a button selects it and Enter presses it – a letter alone never decides. Letters only
// where a keyboard is likely and the label has Latin, Greek or Cyrillic letters.
(function () {
	'use strict';
	var LETTER = /[a-z\u03b1-\u03c9\u0430-\u044f]/i;
	function seen(b) { return !b.disabled && !b.hidden && b.offsetParent !== null; }
	function footer(m) { return Array.prototype.filter.call(m.querySelectorAll('.modal-footer .btn'), seen); }
	function stops(m) {
		return Array.prototype.filter.call(m.querySelectorAll('.modal-body :is(a[href], button, input, select, textarea, summary, [tabindex="0"])'), seen).concat(footer(m));
	}
	function letters(m) {
		var taken = {};
		footer(m).forEach(function (b) {
			b.querySelectorAll('u.nuKeyLetter').forEach(function (u) { u.replaceWith(document.createTextNode(u.textContent)); });
			b.normalize();
			b.removeAttribute('data-key');
			b.removeAttribute('aria-keyshortcuts');
			if (window.nuHasKeyboard && !window.nuHasKeyboard()) return;
			var node = Array.prototype.filter.call(b.childNodes, function (x) { return x.nodeType === 3 && x.data.trim() !== ''; })[0];
			if (!node) return;
			var t = node.data, at = -1;
			// first letters of the words before the others
			for (var pass = 0; pass < 2 && at < 0; pass++) for (var i = 0; i < t.length && at < 0; i++) {
				if (LETTER.test(t[i]) && !taken[t[i].toLowerCase()] && (pass || i === 0 || /\s/.test(t[i - 1]))) at = i;
			}
			if (at < 0) return;
			var u = document.createElement('u'), rest = node.splitText(at);
			rest.splitText(1);
			u.className = 'nuKeyLetter'; u.textContent = rest.data;
			rest.replaceWith(u);
			taken[t[at].toLowerCase()] = true;
			b.setAttribute('data-key', t[at].toLowerCase());
			b.setAttribute('aria-keyshortcuts', t[at].toUpperCase());
		});
	}
	document.querySelectorAll('.nuKeyDlg').forEach(function (m) {
		m.addEventListener('shown.bs.modal', function () {
			letters(m);
			// a question without a chosen default: OK, for something dangerous Cancel
			setTimeout(function () {
				if (!m.classList.contains('show') || m.querySelector('.modal-footer .btn:focus, .modal-body :focus')) return;
				var f = footer(m), risky = f.some(function (b) { return /\bbtn-(outline-)?danger\b/.test(b.className); });
				var b = risky ? f.filter(function (x) { return x.getAttribute('data-bs-dismiss') === 'modal'; })[0] : f[f.length - 1];
				if (b) b.focus();
			}, 0);
		});
		m.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && e.repeat) { e.preventDefault(); return; }      // still held down from what opened the dialogue
			if (e.ctrlKey || e.metaKey || e.altKey) return;
			var typing = /^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName), dir = 0;
			if (e.key === 'Tab') dir = e.shiftKey ? -1 : 1;
			else if (!typing && /^Arrow(Right|Down)$/.test(e.key)) dir = 1;
			else if (!typing && /^Arrow(Left|Up)$/.test(e.key)) dir = -1;
			if (dir && /^Arrow(Left|Right)$/.test(e.key) && document.documentElement.dir === 'rtl') dir = -dir;
			if (dir) {
				var l = e.key === 'Tab' ? stops(m) : footer(m), i = l.indexOf(document.activeElement);
				if (!l.length) return;
				e.preventDefault(); e.stopPropagation();
				l[i < 0 ? (dir > 0 ? 0 : l.length - 1) : (i + dir + l.length) % l.length].focus();
				return;
			}
			if (typing || e.key.length !== 1) return;
			var b = footer(m).filter(function (x) { return x.getAttribute('data-key') === e.key.toLowerCase(); })[0];
			if (b) { e.preventDefault(); b.focus(); }
		});
	});
})();

// Icons next to a field's label – (i), the key of unique fields, buttons with data-nu-field-key – are no tab stops: Tab goes from field to
// field. The (?) of a field's own help page likewise: F1 in the field opens it. The field carries their text for screen readers (aria-describedby); Alt+F1 in the field shows them one after the other (Esc
// closes), the key of a button (F2) clicks it. Icons without a field of their own (headings, table titles) or whose field is switched
// off stay tab stops. New content (dialogues, panels) is taken through a MutationObserver; window.nuTipLink() after a change by script.
(function () {
	'use strict';
	var SEL = '.nuInfoTip, .nuMarkUnique, .nuUhTip, [data-nu-field-key]', n = 0;
	function fieldOf(icon) {
		var lab = icon.closest('label');
		for (var x = icon.previousElementSibling; !lab && x; x = x.previousElementSibling) {
			if (x.tagName === 'LABEL') lab = x;
			else if (/^(INPUT|SELECT|TEXTAREA|H[1-6]|LEGEND)$/.test(x.tagName)) return null;
		}
		var c = lab && lab.control;
		return c && !c.disabled ? c : null;
	}
	function link() {
		document.querySelectorAll(SEL).forEach(function (icon) {
			var f = fieldOf(icon), want = f ? -1 : 0;
			if (icon.tabIndex !== want) icon.setAttribute('tabindex', String(want));
			if (!f) return;
			var key = icon.getAttribute('data-nu-field-key');
			if (key) { f.setAttribute('aria-keyshortcuts', key); return; }
			if (icon.classList.contains('nuUhTip')) f.setAttribute('aria-keyshortcuts', 'F1');   // the field's help page (nuuserhelp.js)
			if (!icon.id) icon.id = 'nuTip' + (++n);
			var had = (f.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
			var ids = had.filter(function (id) { return id !== icon.id; });
			if (!icon.hidden) ids.push(icon.id);
			if (ids.join(' ') === had.join(' ')) return;
			if (ids.length) f.setAttribute('aria-describedby', ids.join(' ')); else f.removeAttribute('aria-describedby');
		});
	}
	window.nuTipLink = link;
	function of(field, sel) { return Array.prototype.filter.call(document.querySelectorAll(sel), function (i) { return !i.hidden && fieldOf(i) === field; }); }

	window.nuTipOf = of;

	var open = null;                                            // {field, icon} shown with Alt+F1
	function close() {
		if (!open) return;
		var t = nuBs.tooltipOf(open.icon);
		open = null;
		if (t) t.hide();
	}
	window.addEventListener('keydown', function (e) {
		var f = e.target;
		if (e.key === 'Escape' && open) { e.preventDefault(); e.stopImmediatePropagation(); close(); return; }   // the tip only, not the dialogue
		if (!f || !/^(INPUT|SELECT|TEXTAREA)$/.test(f.tagName)) return;
		if (e.key === 'F1' && e.altKey && !e.ctrlKey && !e.metaKey && !e.shiftKey && nuBs.ready()) {
			// the explanation first, then the key; after the last one it closes
			var tips = of(f, '.nuInfoTip').concat(of(f, '.nuMarkUnique'));
			if (!tips.length) return;
			e.preventDefault();
			var next = tips[open && open.field === f ? tips.indexOf(open.icon) + 1 : 0];
			close();
			if (next) { nuBs.tooltip(next).show(); open = {field: f, icon: next}; }
		} else if (/^F\d+$/.test(e.key) && !e.altKey && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
			var b = of(f, '[data-nu-field-key="' + CSS.escape(e.key) + '"]')[0];
			if (b) { e.preventDefault(); close(); b.click(); }
		}
	}, true);
	document.addEventListener('focusout', close);
	document.addEventListener('input', close);

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', link); else link();
	window.addEventListener('load', link);                       // searchable selects have moved their label to the new field by now
	var later = 0;
	new MutationObserver(function (ms) {
		if (later || !ms.some(function (m) { return Array.prototype.some.call(m.addedNodes, function (x) { return x.nodeType === 1 && (x.matches(SEL) || x.querySelector(SEL)); }); })) return;
		later = setTimeout(function () { later = 0; link(); }, 30);
	}).observe(document.body, {childList: true, subtree: true});
})();

// Update page: change history – open / close all on this page; clearing the search (×) shows everything again
(function () {
	'use strict';
	var list = document.getElementById('updHistoryList');
	if (!list) return;
	var items = Array.prototype.slice.call(list.querySelectorAll('.updHistoryItem'));
	var search = document.getElementById('updHistorySearch');
	var all = document.getElementById('updHistoryAll');
	if (search) search.addEventListener('search', function () { if (search.value === '' && search.defaultValue !== '') search.form.submit(); });
	if (all) all.addEventListener('click', function () {
		var open = items.some(function (d) { return !d.open; });
		items.forEach(function (d) { d.open = open; });
		all.textContent = all.getAttribute(open ? 'data-close' : 'data-open');
	});
})();

// form[data-nu-once]: sent only once – a double click or a second Enter does nothing; the button shows data-nu-busy with a spinner.
// (The server must still check – e.g. a one-time token, see pages/nuupdate.php "Back up now".) Back / forward cache: reset.
(function () {
	'use strict';
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (!f.hasAttribute || !f.hasAttribute('data-nu-once')) return;
		if (f.dataset.nuSent === '1') { e.preventDefault(); return; }
		if (e.defaultPrevented) return;                                         // e.g. a confirm dialog still open
		f.dataset.nuSent = '1';
		var b = e.submitter || f.querySelector('[type="submit"]');
		setTimeout(function () {                                                  // after the browser took the form (a disabled submitter is not sent)
			if (!b) return;
			b.dataset.nuLabel = b.innerHTML;
			b.disabled = true;
			// data-nu-lock="<selector>": more buttons that must not be used while the form is sent (update page: Cancel during Install)
			var lock = f.getAttribute('data-nu-lock');
			if (lock) document.querySelectorAll(lock).forEach(function (x) { x.disabled = true; x.setAttribute('aria-busy', 'true'); });
			b.setAttribute('aria-busy', 'true');
			var busy = b.getAttribute('data-nu-busy');
			if (busy) {
				b.textContent = '';
				var sp = document.createElement('span');
				sp.className = 'spinner-border spinner-border-sm me-1';
				sp.setAttribute('aria-hidden', 'true');
				b.appendChild(sp);
				b.appendChild(document.createTextNode(busy));
			}
			// data-nu-progress="#modal": a modal that cannot be closed while the request runs – e.g. Install on the update page
			// the pressed button's own data-nu-progress wins (update page: only "Check & install" of the upload form shows one)
			var pm = b.getAttribute('data-nu-progress') || f.getAttribute('data-nu-progress');
			var pel = pm ? document.querySelector(pm) : null;
			if (pel && window.nuBs && nuBs.ready()) nuBs.modal(pel, {backdrop: 'static', keyboard: false}).show();
		}, 0);
	});
	window.addEventListener('pageshow', function (e) {
		if (!e.persisted) return;
		document.querySelectorAll('form[data-nu-once]').forEach(function (f) {
			f.dataset.nuSent = '';
			f.querySelectorAll('[aria-busy="true"]').forEach(function (b) { b.disabled = false; b.removeAttribute('aria-busy'); if (b.dataset.nuLabel) b.innerHTML = b.dataset.nuLabel; });
			var lock = f.getAttribute('data-nu-lock');
			if (lock) document.querySelectorAll(lock).forEach(function (x) { x.disabled = false; x.removeAttribute('aria-busy'); });
			var pms = [f.getAttribute('data-nu-progress')];
			f.querySelectorAll('[type="submit"][data-nu-progress]').forEach(function (x) { pms.push(x.getAttribute('data-nu-progress')); });
			pms.forEach(function (pm) {
				var pel = pm ? document.querySelector(pm) : null;
				if (pel && window.nuBs && nuBs.ready()) nuBs.modal(pel).hide();
			});
		});
	});
})();

// Save buttons (.nuBtnSave): red while their form has unsaved changes – for every page; record pages, forms and the editors also
// set .nuSaveEdited themselves. Changes made by scripts while the page loads do not count (only after the user did something).
(function () {
	'use strict';
	var acted = false;
	['pointerdown', 'keydown'].forEach(function (ev) { document.addEventListener(ev, function () { acted = true; }, true); });
	function mark(e) {
		var el = e.target;
		if (!el || !(e.isTrusted || acted) || (el.closest && el.closest('[data-nu-noguard]'))) return;
		var f = el.form || (el.closest && el.closest('form'));
		if (!f) return;
		document.querySelectorAll('.nuBtnSave').forEach(function (b) {
			if (b.form === f || (f.id && b.getAttribute('form') === f.id)) b.classList.add('nuSaveEdited');
		});
	}
	document.addEventListener('input', mark, true);
	document.addEventListener('change', mark, true);
	// own record pages opened as a clone (as nuBuilder Forte): the copy is not saved yet – red Save, a badge next to the title
	document.querySelectorAll('form[data-nu-clone]').forEach(function (f) {
		document.querySelectorAll('.nuBtnSave').forEach(function (b) {
			if (b.form === f || (f.id && b.getAttribute('form') === f.id)) b.classList.add('nuSaveEdited');
		});
		var h = document.querySelector('.nuTitleBar h1, .nuTitleBar h2');
		if (h && !h.querySelector('.nuCloneBadge')) {
			var bd = document.createElement('span');
			bd.className = 'badge text-bg-warning ms-2 align-middle fs-6 nuCloneBadge';
			bd.innerHTML = '<i class="bi bi-copy me-1" aria-hidden="true"></i>';
			bd.appendChild(document.createTextNode(f.getAttribute('data-nu-clone') || 'Clone'));
			h.appendChild(bd);
		}
	});
})();

// accessibility (dev/tests/a11y.js): fields without a name get one from their label, the sub-form column title or the
// lookup's label; selects behind Tom Select and CodeMirror's hidden input keep a name; tables that scroll sideways can be focused.
(function () {
	function text(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
	function labelFor(id) { return id ? text(document.querySelector('label[for="' + CSS.escape(id) + '"]')) : ''; }
	function named(el) {
		return el.getAttribute('aria-label') || el.getAttribute('aria-labelledby') || el.getAttribute('title')
			|| (el.id && document.querySelector('label[for="' + CSS.escape(el.id) + '"]')) || el.closest('label');
	}
	function name(el) {
		var field = el.getAttribute('data-nu-field') || '', prefix = el.getAttribute('data-nu-prefix') || '';
		var base = field.replace(/(code|description)$/, ''), part = field !== base ? field.slice(base.length) : '';
		var n = '';
		if (prefix) n = text(document.getElementById('title_' + prefix.slice(0, -3) + base));        // sub-form cell: its column title
		var idBase = el.id.replace(/(code|description)$/, '');
		if (!n) n = labelFor(base !== field ? base : '') || labelFor(idBase) || labelFor(idBase + 'code') || labelFor(el.id + '-ts-control');
		if (!n && el.classList.contains('tomselected')) n = el.getAttribute('placeholder') || '';
		if (!n && el.closest('.CodeMirror')) { var w = el.closest('.CodeMirror'), ta = w.previousElementSibling; n = (ta && (labelFor(ta.id) || ta.getAttribute('aria-label'))) || 'Code'; }
		if (n && part) n += ' (' + part + ')';
		return n;
	}
	function run() {
		document.querySelectorAll('input:not([type=hidden]):not([type=button]):not([type=submit]), select, textarea').forEach(function (el) {
			if (named(el)) return;
			var n = name(el);
			if (n) el.setAttribute('aria-label', n);
		});
		// everything that scrolls (tables, code blocks, lists with a fixed height) can be reached with the keyboard
		document.querySelectorAll('div, pre, ul, ol, section, article, details, td, code, figure, table').forEach(function (t) {
			if (t.hasAttribute('tabindex') || t.closest('.CodeMirror') || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)) return;
			var cs = getComputedStyle(t), x = /(auto|scroll)/.test(cs.overflowX) && t.scrollWidth > t.clientWidth + 1, y = /(auto|scroll)/.test(cs.overflowY) && t.scrollHeight > t.clientHeight + 1;
			if (x || y) t.setAttribute('tabindex', '0');
		});
		// CodeMirror's scroll box (axe scrollable-region-focusable): reachable with the keyboard; coming from outside the editor
		// the focus goes on to the editor itself, from inside (Tab after the editor) it stays so the arrows scroll the code
		document.querySelectorAll('.CodeMirror-scroll:not([data-nu-a11y])').forEach(function (t) {
			var w = t.closest('.CodeMirror');
			t.setAttribute('data-nu-a11y', '1'); t.setAttribute('tabindex', '0');
			var ta = w && w.previousElementSibling;
			t.setAttribute('aria-label', (ta && (labelFor(ta.id) || ta.getAttribute('aria-label'))) || 'Code');
			t.addEventListener('focus', function (e) {
				if (w && w.CodeMirror && !(e.relatedTarget && w.contains(e.relatedTarget))) w.CodeMirror.focus();
			});
		});
	}
	window.nuA11yScan = run;
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { setTimeout(run, 0); }); else setTimeout(run, 0);
	window.addEventListener('load', function () { setTimeout(run, 300); });
	['shown.bs.tab', 'shown.bs.collapse', 'shown.bs.modal'].forEach(function (e) { document.addEventListener(e, function () { setTimeout(run, 50); }); });
	var rt = null;
	window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(run, 200); });
	window.nuA11y = run;                                           // pages that draw later (sub-form rows, dialogs) may call it again
})();

/*
 * Search highlighting: marks the words of a search in text – form browse lists (nuHighlightSearch() / $.fn.nuHighlight in
 * assets/js/nu/nucompat.js, run after loading as in nuBuilder) and the system lists (data-nu-highlight on their rows). Better than
 * nuBuilder's nuHighlight: every occurrence (not only the first of a text node), all terms in one pass (longest first, no marks inside
 * marks), case- and accent-insensitive like the database's collation (é = e, ß = ss) with exact positions in the original text, and
 * the marked part only (nuBuilder's accent mode marked the rest of the text too). Skips script / style / form fields / buttons, existing
 * marks and anything inside .nuNoHighlight. API: nuHighlightText(root, terms, {className, accents}) → number of marks;
 * nuHighlightClear(root, className).
 */
(function () {
	'use strict';
	var SKIP = /^(SCRIPT|STYLE|TEXTAREA|INPUT|SELECT|OPTION|BUTTON|SVG|MARK)$/;
	var MAX_NODES = 20000;                                        // a print view with thousands of rows stays fast
	function fold(s, accents) {
		if (accents === false) return s.toLowerCase();
		return NuUtil.fold(s);
	}
	/** The folded text and, for every folded character, the index of its original character (+ the end as the last entry). */
	function folded(text, accents) {
		var f = '', map = [], i = 0;
		Array.from(text).forEach(function (ch) {
			var x = fold(ch, accents);
			for (var k = 0; k < x.length; k++) map.push(i);
			f += x;
			i += ch.length;
		});
		map.push(i);
		return {f: f, map: map, len: i};
	}
	function ranges(F, keys) {
		var out = [], pos = 0;
		while (pos < F.f.length) {
			var best = -1, blen = 0;
			for (var k = 0; k < keys.length; k++) {               // keys: longest first – the first found at the smallest index wins
				var at = F.f.indexOf(keys[k], pos);
				if (at >= 0 && (best < 0 || at < best)) { best = at; blen = keys[k].length; }
			}
			if (best < 0) break;
			var s = F.map[best], last = F.map[best + blen - 1], e = F.len;
			for (var j = best + blen; j < F.map.length; j++) if (F.map[j] > last) { e = F.map[j]; break; }
			if (!out.length || s >= out[out.length - 1][1]) out.push([s, e]);
			pos = best + blen;
		}
		return out;
	}
	function highlight(root, terms, opt) {
		opt = opt || {};
		var cls = opt.className || 'nuHighlight', accents = opt.accents;
		if (!root || !terms) return 0;
		var keys = (Array.isArray(terms) ? terms : [terms]).map(function (t) { return fold(String(t == null ? '' : t).trim(), accents); })
			.filter(function (t, i, a) { return t !== '' && a.indexOf(t) === i; }).sort(function (a, b) { return b.length - a.length; });
		if (!keys.length) return 0;
		var nodes = [], walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {acceptNode: function (n) {
			if (!n.data || !n.data.trim()) return NodeFilter.FILTER_REJECT;
			for (var p = n.parentNode; p && p !== root.parentNode; p = p.parentNode) {
				if (p.nodeType !== 1) continue;
				if (SKIP.test(p.tagName.toUpperCase()) || (p.classList && (p.classList.contains('nuNoHighlight') || p.classList.contains(cls)))) return NodeFilter.FILTER_REJECT;
			}
			return NodeFilter.FILTER_ACCEPT;
		}});
		while (nodes.length < (opt.max || MAX_NODES) && walker.nextNode()) nodes.push(walker.currentNode);
		var count = 0;
		nodes.forEach(function (n) {
			var text = n.data, whole = fold(text, accents);
			if (!keys.some(function (k) { return whole.indexOf(k) >= 0; })) return;      // most texts: no need to look at every letter
			var rs = ranges(folded(text, accents), keys);
			if (!rs.length) return;
			var frag = document.createDocumentFragment(), at = 0;
			rs.forEach(function (r) {
				if (r[0] > at) frag.appendChild(document.createTextNode(text.slice(at, r[0])));
				var m = document.createElement('mark');
				m.className = cls;
				m.textContent = text.slice(r[0], r[1]);
				frag.appendChild(m);
				at = r[1];
				count++;
			});
			if (at < text.length) frag.appendChild(document.createTextNode(text.slice(at)));
			n.parentNode.replaceChild(frag, n);
		});
		return count;
	}
	function clear(root, cls) {
		if (!root) return;
		Array.prototype.slice.call(root.querySelectorAll('mark.' + (cls || 'nuHighlight'))).forEach(function (m) {
			var p = m.parentNode;
			p.replaceChild(document.createTextNode(m.textContent), m);
			p.normalize();
		});
	}
	window.nuHighlightText = highlight;
	window.nuHighlightClear = clear;
	// system lists: rows / cards carrying data-nu-highlight="<the search>" (words separated by spaces, as the lists search)
	function lists(root) {
		(root && root.querySelectorAll ? root : document).querySelectorAll('[data-nu-highlight]').forEach(function (box) {
			var q = box.getAttribute('data-nu-highlight') || '';
			box.removeAttribute('data-nu-highlight');
			highlight(box, q.split(/\s+/));
		});
	}
	window.nuHighlightLists = lists;                        // lists refreshed in place
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { lists(); }); else lists();
})();

/*
 * Search fields of lists (form browse lists and nuBuilder Next's own lists): the browser's × in the field and Esc empty the field
 * and show the list without the search words at once (before, the × only emptied the box). Esc in an empty field does nothing here, so
 * a lookup window can still be closed with it.
 */
(function () {
	'use strict';
	function reload(f, input) {
		if (input.defaultValue === '') return;                    // nothing was searched: emptying the box is enough
		if (typeof f.requestSubmit === 'function') f.requestSubmit(); else f.submit();
	}
	document.addEventListener('search', function (e) {        // the × of type="search" (Chrome, Edge, Safari); Enter submits anyway
		var input = e.target, f = input && input.form;
		if (!f || input.type !== 'search' || !f.classList.contains('nuListFilter') || input.value !== '') return;
		reload(f, input);
	}, true);
	document.addEventListener('keydown', function (e) {
		var input = e.target, f = input && input.form;
		if (e.key !== 'Escape' || !f || input.type !== 'search' || !f.classList.contains('nuListFilter') || input.value === '') return;
		e.preventDefault();
		e.stopPropagation();
		input.value = '';
		reload(f, input);
	}, true);
})();

/*
 * Page hook (Admin tools → Custom code → Global JS): every page names itself on <body> (data-nu-page = the ?p= route,
 * data-nu-mode / data-nu-form on form pages, data-nu-admin="1" for admins). Once the page is ready nuOnPageLoad(page, info) is called
 * when defined, then the event nu:pageload ({detail: {page, mode, form, admin}}) lets several snippets react. Form pages: the runtime
 * calls it after nuOnLoad (nuruntime.js); everywhere else: here, when the DOM is ready. Errors are logged, the page keeps working.
 */
(function () {
	'use strict';
	var done = false;
	function run() {
		if (done || !document.body) return;
		done = true;
		var d = document.body.dataset, page = d.nuPage || '';
		var info = {page: page, mode: d.nuMode || null, form: d.nuForm || null, admin: d.nuAdmin === '1'};
		if (typeof window.nuOnPageLoad === 'function') {
			try { window.nuOnPageLoad(page, info); } catch (e) { if (window.console) console.error('nuOnPageLoad:', e); }
		}
		try { document.dispatchEvent(new CustomEvent('nu:pageload', {detail: info})); } catch (e) { if (window.console) console.error('nu:pageload:', e); }
	}
	window.nuNextPageHook = run;
	if (document.body && document.body.dataset.nuPage === 'form') return;   // the form runtime calls it after nuOnLoad
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else setTimeout(run, 0);
})();

// Pin of the ☰ menu (phones / tablets): pinned = the collapsed top bar menu stays open on every page (localStorage nunext-nav-pin)
(function () {
	'use strict';
	var pin = document.getElementById('nuNavPin'), nav = document.getElementById('nuNav');
	if (!pin || !nav) return;
	var KEY = 'nunext-nav-pin', toggler = document.querySelector('.navbar-toggler[data-bs-target="#nuNav"]');
	var get = function () { try { return localStorage.getItem(KEY) === '1'; } catch (e) { return false; } };
	function show(on) {
		pin.setAttribute('aria-pressed', on ? 'true' : 'false');
		pin.classList.toggle('active', on);
		pin.querySelector('.bi').className = 'bi ' + (on ? 'bi-pin-angle-fill' : 'bi-pin-angle');
		var label = pin.getAttribute(on ? 'data-on' : 'data-off');
		pin.title = label; pin.setAttribute('aria-label', label);
	}
	var on = get();
	show(on);
	if (on && !nav.classList.contains('show')) {                 // open without the slide, as if it had never closed
		nav.classList.add('show');
		if (toggler) { toggler.classList.remove('collapsed'); toggler.setAttribute('aria-expanded', 'true'); }
	}
	pin.addEventListener('click', function () {
		on = !on;
		try { if (on) localStorage.setItem(KEY, '1'); else localStorage.removeItem(KEY); } catch (e) { /* ignore */ }
		show(on);
	});
})();

// Sections of a tab: a long tap on a tab (or right-click) lists the cards of its page – Login credentials, Access & roles …;
// a tap on one opens the tab and scrolls to that card. Only for tabs whose page has at least two cards with a header.
(function () {
	'use strict';
	var open = null;
	function close() { if (open) { open.remove(); open = null; } }
	function sections(tab) {
		var sel = tab.getAttribute('data-bs-target') || tab.getAttribute('href') || '';
		var pane = sel.charAt(0) === '#' ? document.querySelector(sel) : null;
		if (!pane) return [];
		// a card's header, or the title of a section card (user form: <section class="card"><div class="card-body"><h2 class="userSecTitle">)
		return Array.prototype.filter.call(pane.querySelectorAll('.card > .card-header, .card > .card-body > .userSecTitle:first-child'), function (h) {
			return !h.closest('.modal') && !h.closest('.card.d-none') && h.closest('.tab-pane') === pane && (h.textContent || '').trim() !== '';
		});
	}
	function title(h) {
		var main = h.querySelector('.fw-semibold') || h;
		return (main.textContent || '').replace(/\s+/g, ' ').trim();
	}
	function show(tab) {
		var list = sections(tab);
		if (list.length < 2) return false;
		close();
		var ul = document.createElement('ul');
		ul.className = 'dropdown-menu show shadow nuTabSections';
		ul.setAttribute('role', 'menu');
		list.forEach(function (h) {
			var li = document.createElement('li'), b = document.createElement('button');
			b.type = 'button'; b.className = 'dropdown-item'; b.setAttribute('role', 'menuitem');
			var ic = h.querySelector('.bi');
			if (ic) { var i = document.createElement('i'); i.className = ic.className.replace(/\bme-\d\b/g, '') + ' me-2'; b.appendChild(i); }
			b.appendChild(document.createTextNode(title(h)));
			b.addEventListener('click', function () {
				close();
				if (!tab.classList.contains('active') && window.nuBs) nuBs.tab(tab).show();
				setTimeout(function () {
					var card = h.closest('.card'), nav = document.querySelector('.nu-navbar.sticky-top'), bar = document.querySelector('.nuStickyBar');
					var y = card.getBoundingClientRect().top + window.scrollY - (nav ? nav.offsetHeight : 0) - (bar ? bar.offsetHeight + 16 : 0) - 8;   // below the sticky button row
					window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
					var f = card.querySelector('input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled])');
					card.classList.add('nuSectionFlash'); setTimeout(function () { card.classList.remove('nuSectionFlash'); }, 1200);
					if (f && !('ontouchstart' in window)) f.focus({ preventScroll: true });
				}, 60);
			});
			li.appendChild(b); ul.appendChild(li);
		});
		document.body.appendChild(ul);
		var r = tab.getBoundingClientRect(), w = ul.offsetWidth;
		ul.style.position = 'absolute';
		ul.style.top = (r.bottom + window.scrollY + 4) + 'px';
		ul.style.left = Math.max(8, Math.min(r.left + window.scrollX, window.scrollX + document.documentElement.clientWidth - w - 8)) + 'px';
		ul.style.zIndex = 1080;
		open = ul;
		var first = ul.querySelector('.dropdown-item');
		if (first) first.focus({ preventScroll: true });
		return true;
	}
	var timer = null, startX = 0, startY = 0, fired = false;
	document.addEventListener('touchstart', function (e) {
		var tab = e.target.closest && e.target.closest('.nav-tabs [data-bs-toggle="tab"]');
		if (!tab || e.touches.length !== 1) return;
		fired = false; startX = e.touches[0].clientX; startY = e.touches[0].clientY;
		clearTimeout(timer);
		timer = setTimeout(function () { fired = show(tab); if (fired && navigator.vibrate) { try { navigator.vibrate(15); } catch (x) { /* ignore */ } } }, 550);
	}, { passive: true });
	document.addEventListener('touchmove', function (e) {
		if (timer && (Math.abs(e.touches[0].clientX - startX) > 10 || Math.abs(e.touches[0].clientY - startY) > 10)) { clearTimeout(timer); timer = null; }
	}, { passive: true });
	document.addEventListener('touchend', function (e) {
		clearTimeout(timer); timer = null;
		if (fired) { e.preventDefault(); fired = false; }            // the long tap does not switch the tab as well
	});
	document.addEventListener('contextmenu', function (e) {
		var tab = e.target.closest && e.target.closest('.nav-tabs [data-bs-toggle="tab"]');
		if (tab && (open || show(tab))) e.preventDefault();
	});
	// a small ▾ in the tab shows that there is a menu – a tap on it opens the list at once
	var label = (document.body && document.body.getAttribute('data-nu-tab-sections')) || '';
	function arrows() {
		document.querySelectorAll('.nav-tabs [data-bs-toggle="tab"]').forEach(function (tab) {
			if (tab.querySelector('.nuTabSecArrow') || sections(tab).length < 2) return;
			var a = document.createElement('span');
			// no role / tab stop inside the tab button (axe nested-interactive): the tab says it has a menu, Shift+F10 opens it
			a.className = 'nuTabSecArrow'; a.setAttribute('aria-hidden', 'true');
			if (label) { a.title = label; tab.setAttribute('aria-haspopup', 'menu'); tab.setAttribute('aria-description', label); }
			a.innerHTML = '<i class="bi bi-chevron-down" aria-hidden="true"></i>';
			a.addEventListener('click', function (e) {
				e.preventDefault(); e.stopPropagation();
				if (!tab.classList.contains('active') && window.nuBs) nuBs.tab(tab).show();
				if (open) close(); else show(tab);
			});
			tab.appendChild(a);
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', arrows); else arrows();
	document.addEventListener('click', function (e) { if (open && !open.contains(e.target) && !(e.target.closest && e.target.closest('.nuTabSecArrow'))) close(); }, true);
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
	window.addEventListener('resize', close);
})();

// ---------------------------------------------------------------- sticky button row: the header row of form pages and of record pages
// (breadcrumb / title · Back · Save · …) stays under the top bar while the page scrolls; .nuStuck adds the background edge once it sticks
(function () {
	'use strict';
	var KEY = '[data-nu-save], .nuBtnSave, #nuBackButton, .nuBackBtn, a.btn > .bi-arrow-left, button.btn > .bi-arrow-left';
	var bars = [];
	function find() {
		document.querySelectorAll('.nuFormHeader, main .nuTitleBar').forEach(function (b) {
			if (b.classList.contains('nuStickyBar') || b.closest('.card, .modal, .dropdown-menu, .offcanvas')) return;
			if (!b.classList.contains('nuFormHeader') && !b.querySelector(KEY)) return;
			if (b.parentElement && b.parentElement.closest('.nuStickyBar')) return;
			b.classList.add('nuStickyBar');
			// a title bar without Save (Back only: check and overview pages) scrolls away on phones (nuapp.css) – there it is mostly a big title
			if (!b.classList.contains('nuFormHeader') && !b.querySelector('[data-nu-save], .nuBtnSave')) b.classList.add('nuStickyBackOnly');
			bars.push(b);
			if (window.ResizeObserver) new ResizeObserver(measure).observe(b);
		});
		var banner = document.querySelector('body:not(.nu-bare) > .nuDraftBanner');
		if (banner && window.ResizeObserver && !banner.nuObs) { banner.nuObs = true; new ResizeObserver(measure).observe(banner); }
		measure();
	}
	// --nu-sticky-top: where the row sticks (below the top bar and a form-draft banner); --nu-sticky-h: the room it takes, so
	// sticky side panels (help, preview, field lists) stop below it
	// Both are written only when they differ from what applies (the style sheet's own values: below the top bar, no room
	// taken) – a custom property set on <html> makes the browser work out the style of every element again, and this runs several
	// times while a page loads (ready, load, every size observer).
	var stickTop = 0;
	function measure() {
		var root = document.documentElement, banner = document.querySelector('body:not(.nu-bare) > .nuDraftBanner');
		var cs = getComputedStyle(root);
		var nav = parseFloat(cs.getPropertyValue('--nu-nav-h')) || 0;
		var put = function (name, px) {
			var inline = root.style.getPropertyValue(name).trim();
			if (inline ? parseFloat(inline) === px : parseFloat(cs.getPropertyValue(name)) === px) return;
			root.style.setProperty(name, px + 'px');
		};
		bars.forEach(function (b) { b.nuSticks = getComputedStyle(b).position === 'sticky'; });
		stickTop = nav + (banner ? banner.offsetHeight : 0);
		var room = bars.length && sticks(bars[0]) ? bars[0].offsetHeight + 8 : 0;
		put('--nu-sticky-top', stickTop);
		put('--nu-sticky-h', room);
		check();
	}
	// read in measure() (load, resize) and kept – not on every scroll frame
	function sticks(b) { return b.nuSticks; }
	var queued = false;
	function check() {
		queued = false;
		var top = stickTop + 8;
		if (document.body.classList.contains('nu-bare')) top = 8;
		bars.forEach(function (b) {
			var y = b.getBoundingClientRect().top, stuck = sticks(b) && window.scrollY > 0 && y <= top + 1 && y >= top - 1;
			b.classList.toggle('nuStuck', stuck);
		});
	}
	window.addEventListener('scroll', function () { if (!queued && bars.length) { queued = true; requestAnimationFrame(check); } }, {passive: true});
	window.addEventListener('resize', measure);
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', find); else find();
	window.addEventListener('load', find);   // form pages: buttons added by nuOnLoad
})();

// ---------------------------------------------------------------- column widths by dragging a title (browse lists, system lists)
// nuColResize(table, opt) – as nuBuilder Forte: drag anywhere on a title to the left / right (mouse, pen, touch), at least opt.min (40) px; a click
// without moving still sorts, the drag does not. Kept for this browser tab only (sessionStorage opt.key – paging, sort and search reload the page),
// never stored anywhere else. The first drag fixes the widths as shown (table-layout: fixed + opt.fixedClass), so a column can get narrower
// than its content. opt: key, titles (selector of the resizable titles), id(th) → column id, cells(id) → elements to size (default: the title),
// fixedClass, min. Returns {restore(), off(), fit(), set(id, w), fixed()}; window.nuColResize.css (nuapp.css "column widths")
window.nuColResize = function (table, opt) {
	'use strict';
	if (!table) return null;
	opt = opt || {};
	var MIN = opt.min || 40, off = false, fixed = false, drag = null, swallow = false;
	var titles = function () { return Array.prototype.slice.call(table.querySelectorAll(opt.titles || 'thead th')); };
	var idOf = opt.id || function (th) { return String(th.cellIndex); };
	var shown = function (el) { return !!el && window.getComputedStyle(el).display !== 'none'; };
	var titleOf = function (id) { return titles().filter(function (th) { return idOf(th) === id; })[0] || null; };
	function set(id, w) {
		var els = opt.cells ? Array.prototype.slice.call(opt.cells(id)) : [titleOf(id)];
		els.forEach(function (el) { if (el) { el.style.width = w + 'px'; el.style.minWidth = w + 'px'; el.style.maxWidth = w + 'px'; } });
	}
	function fit() {   // fixed layout: the table is as wide as the widths set (not as shown – a fixed table spreads its width over the columns)
		if (!fixed) return;
		var sum = 0;
		table.querySelectorAll('thead > tr > th').forEach(function (th) { if (shown(th)) sum += parseFloat(th.style.width) || th.getBoundingClientRect().width; });
		table.style.width = Math.ceil(sum) + 'px';
	}
	function freeze() {
		if (fixed) return;
		var ws = Array.prototype.map.call(table.querySelectorAll('thead > tr > th'), function (th) { return [th, th.getBoundingClientRect().width]; });
		ws.forEach(function (x) {
			var th = x[0];
			if (!(x[1] > 0)) return;
			if (titles().indexOf(th) >= 0) set(idOf(th), Math.round(x[1])); else th.style.width = Math.ceil(x[1]) + 'px';   // other titles keep their width
		});
		table.classList.add('nuColFixed');
		if (opt.fixedClass) table.classList.add(opt.fixedClass);
		fixed = true;
		fit();
	}
	function save() {
		if (!opt.key) return;
		var o = {};
		titles().forEach(function (th) { if (shown(th)) o[idOf(th)] = Math.round(th.getBoundingClientRect().width); });
		nuStore.session.set(opt.key, JSON.stringify(o));
		if (opt.saved) opt.saved(o);                                       // e.g. a cookie, so the server draws the widths
	}
	function restore() {
		var o = null;
		if (off || !opt.key) return;
		try { o = JSON.parse(sessionStorage.getItem(opt.key) || 'null'); } catch (x) { o = null; }
		if (!o || typeof o !== 'object') return;
		freeze();
		Object.keys(o).forEach(function (id) { var th = titleOf(id); if (shown(th) && isFinite(o[id])) set(id, Math.max(MIN, Math.round(+o[id]))); });
		fit();
	}
	table.addEventListener('pointerdown', function (e) {
		var th = e.target.closest && e.target.closest('th');
		if (off || e.button !== 0 || !th || titles().indexOf(th) < 0 || e.target.closest('select, input, button')) return;
		drag = {th: th, id: idOf(th), x: e.clientX, w: 0, on: false, pid: e.pointerId};
		listen(true);
	});
	table.addEventListener('dragstart', function (e) { if (!off && e.target.closest && e.target.closest('thead')) e.preventDefault(); });   // the sort link would be dragged
	function move(e) {
		var d = drag;
		if (!d || e.pointerId !== d.pid) return;
		if (!d.on) {
			if (Math.abs(e.clientX - d.x) < 4) return;                      // below 4 px it is a click (sorts)
			d.on = true;
			freeze();
			d.w = parseFloat(d.th.style.width) || d.th.getBoundingClientRect().width;   // from the pointer-down point: the width follows the pointer
			d.th.classList.add('nuColResizing');
			document.body.classList.add('nuColResizingBody');
			try { d.th.setPointerCapture(e.pointerId); } catch (x) { /* older browsers */ }
		}
		var rtl = document.documentElement.dir === 'rtl';
		set(d.id, Math.max(MIN, Math.round(d.w + (e.clientX - d.x) * (rtl ? -1 : 1))));
		fit();
	}
	function end(e) {
		var d = drag;
		if (!d || (e && e.pointerId !== d.pid)) return;
		drag = null;
		listen(false);
		d.th.classList.remove('nuColResizing');
		document.body.classList.remove('nuColResizingBody');
		if (!d.on) return;
		swallow = true;                                                      // the click that ends a drag does not sort
		setTimeout(function () { swallow = false; }, 0);
		save();
	}
	// on the page only while a title is held: a list drawn again in place would leave its listeners, and with them the old table, behind
	function listen(on) {
		var f = on ? 'addEventListener' : 'removeEventListener';
		document[f]('pointermove', move);
		document[f]('pointerup', end);
		document[f]('pointercancel', end);
	}
	table.addEventListener('click', function (e) {
		if (swallow && e.target.closest && e.target.closest('thead')) { e.preventDefault(); e.stopPropagation(); swallow = false; }
	}, true);
	table.classList.add('nuColResize');
	return {
		restore: restore, fit: fit, fixed: function () { return fixed; },
		set: function (id, w) { if (fixed) set(id, Math.max(1, Math.round(+w))); },
		off: function () { off = true; drag = null; listen(false); table.classList.remove('nuColResize'); table.classList.add('nuNoResize'); }
	};
};

// system lists (NuListView): <table data-nu-resize="<route>:<view>">, titles th[data-nu-col]
(function () {
	'use strict';
	function init() {
		document.querySelectorAll('table[data-nu-resize]').forEach(function (t) {
			if (t.nuColResize || !window.nuColResize) return;
			t.nuColResize = window.nuColResize(t, {key: 'nunext-list-w:' + t.getAttribute('data-nu-resize'), titles: 'thead th[data-nu-col]',
				id: function (th) { return th.getAttribute('data-nu-col'); }});
			if (t.nuColResize) t.nuColResize.restore();
		});
	}
	window.nuInitResize = init;                             // lists refreshed in place
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();

	// no logo in the top bar: on desktop the page's breadcrumb sits next to the Home button; on phones it stays in the page.
	// The <ol> itself is moved (its id and links keep working – the form page's back button counts its items); the first item, when it
	// is the start page, is hidden there (the Home button is that step)
	function navCrumbs() {
		var slot = document.getElementById('nuNavCrumbs');
		if (!slot) return;
		var src = document.querySelector('#main nav[aria-label="breadcrumb"]'), ol = src ? src.querySelector('ol.breadcrumb') : null;
		if (!ol) return;
		var home = document.getElementById('nuHomeBtn'), hh = home ? home.getAttribute('href') : '';
		Array.prototype.forEach.call(ol.querySelectorAll('.breadcrumb-item'), function (li) {
			var a = li.querySelector('a');
			if (a && hh && a.getAttribute('href') === hh) li.classList.add('nuCrumbHome');
		});
		var mq = window.matchMedia('(min-width: 768px)');
		function place() {
			var up = mq.matches;
			if (up && ol.parentNode !== slot) slot.appendChild(ol);
			if (!up && ol.parentNode !== src) src.appendChild(ol);
			slot.hidden = !up;
			src.hidden = up;
			document.body.classList.toggle('nuCrumbsInNav', up);
		}
		if (mq.addEventListener) mq.addEventListener('change', place); else if (mq.addListener) mq.addListener(place);
		place();
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', navCrumbs); else navCrumbs();

	// right-click on the logo in the top bar (the globeadmin): asks, then hides it there (Branding → Show logo: only sign-in pages)
	document.addEventListener('contextmenu', function (e) {
		var a = e.target.closest ? e.target.closest('[data-nu-logo-hide]') : null;
		if (!a) return;
		var f = document.getElementById(a.getAttribute('data-nu-logo-hide'));
		if (!f) return;
		e.preventDefault();
		if (f.requestSubmit) f.requestSubmit(); else f.submit();
	});
})();

/* Home button / logo of the top bar: the start page puts the cursor into its search field (assets/js/nuhome.js reads the flag). */
(function () {
	'use strict';
	// the Home button of the compact bar and the logo (both open the start page)
	// a link to the page that is open already: the active tab / menu entry (class active or aria-current) of the same page – no
	// reload, nothing would change (the e-mail page's tabs, the settings centre's side bar, view switches …). A link with parameters the
	// address does not have counts as the same page when it is marked active (index.php?p=email = its tab Settings).
	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
		var a = e.target.closest && e.target.closest('a[href]');
		if (!a || a.target || a.hasAttribute('download') || !(a.classList.contains('active') || a.getAttribute('aria-current') === 'page')) return;
		if (a.closest('#nuHomeBtn, .navbar-brand, .dropdown-menu .dropdown-item[href*="per="]')) return;   // Home has its own reset (nuhome.js)
		try {
			var to = new URL(a.href, window.location.href), here = new URL(window.location.href);
			if (to.origin !== here.origin || to.pathname !== here.pathname || (to.searchParams.get('p') || '') !== (here.searchParams.get('p') || '')) return;
			var same = true;
			here.searchParams.forEach(function (v, k) { if (to.searchParams.get(k) !== v) same = false; });
			if (!same || (to.hash && to.hash !== here.hash)) return;
		} catch (x) { return; }
		e.preventDefault();
	});
	document.querySelectorAll('#nuHomeBtn, .nu-navbar .navbar-brand').forEach(function (b) {
		b.addEventListener('click', function (e) {
			if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;   // a new tab / window: no flag
			// on the start page already: no reload – nuhome.js resets it in place
			if (typeof window.nuHomeReset === 'function' && b.href && window.nuHomeReset(b.href)) { e.preventDefault(); return; }
			nuStore.session.set('nunext-home-focus', '1');
		});
	});
})();

// Page numbers (core/nupageno.php): "P100" (also "p 100", "P100.2" = a tab) typed into a search field + Enter → ?p=pageno, which
// opens the page – or comes back here with a message when there is no such number. Used by the start page search and the Ctrl+K search.
window.nuPageNoGo = function (value) {
	if (!/^\s*p\s*\d{1,3}(\.\d)?\s*$/i.test(String(value || ''))) return false;
	var here = 'index.php' + window.location.search;
	window.location.href = 'index.php?p=pageno&n=' + encodeURIComponent(String(value).replace(/\s+/g, '')) + '&back=' + encodeURIComponent(here);
	return true;
};


// database tools (phpMyAdmin / Adminer) open in a new window by a one-time GET link – a POST with target=_blank loses its
// body in the window of an installed app (Chrome "Install" / home screen) and showed System status. The window opens at once
// (popup blockers), then gets the link; without fetch the form posts as before.
(function () {
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (!(f instanceof HTMLFormElement) || f.getAttribute('target') !== '_blank' || !/[?&]p=vendor(&|$)/.test(f.getAttribute('action') || '')) return;
		var app = f.querySelector('input[name=app]');
		// opened on a form page with a table (user menu, side bar) → the tool opens that table
		var nx = window.nuNext, tbl = nx && nx.form && typeof nx.form.table === 'string' ? nx.form.table : '';
		if (app && /^(PMA|ADM|DB)$/i.test(app.value) && tbl && !f.querySelector('input[name=table]')) {
			var ti = document.createElement('input'); ti.type = 'hidden'; ti.name = 'table'; ti.value = tbl; ti.setAttribute('data-nu-auto', '1');
			f.appendChild(ti);
			setTimeout(function () { ti.remove(); }, 0);                   // the next use on another page decides again
		}
		if (!app || !/^(PMA|ADM|DB)$/i.test(app.value) || !window.fetch) return;
		e.preventDefault();
		var w = window.open('', '_blank');
		var fd = new FormData(f);
		fd.set('open', 'link');
		NuUtil.post(f.getAttribute('action'), fd, {strict: true})
			.then(function (j) {
				if (!j || !j.url) throw new Error('no url');
				if (w && !w.closed) w.location.href = j.url; else window.location.href = j.url;
			})
			.catch(function () { if (w && !w.closed) w.close(); f.removeAttribute('target'); HTMLFormElement.prototype.submit.call(f); });
	}, true);
})();

// ---------------------------------------------------------------- sticky list titles: the title row of long lists (form browse lists,
// system lists) stays below the top bar / the sticky button row while the page scrolls. The tables sit in .table-responsive (horizontal
// scrolling), which stops position: sticky – so the cells of the <thead> are moved down with a transform instead: they keep their width,
// scroll sideways with the table, sorting / column resizing keep working. Tables swapped by a list refresh are found again on every check.
(function () {
	'use strict';
	var queued = false;
	function line() {                                  // the lowest edge of what is stuck at the top of the window
		var root = getComputedStyle(document.documentElement);
		var top = (parseFloat(root.getPropertyValue('--nu-sticky-top')) || parseFloat(root.getPropertyValue('--nu-nav-h')) || 0);
		document.querySelectorAll('.nuStickyBar, #main .nuRcBar').forEach(function (b) {
			var r = b.getBoundingClientRect();
			if (r.height && r.top <= top + 12 && r.bottom > top) top = r.bottom;
		});
		return top;
	}
	window.nuStickyLine = line;
	function check() {
		queued = false;
		var tables = document.querySelectorAll('table[data-nu-sticky-head]');
		if (!tables.length) return;
		var cards = document.documentElement.classList.contains('nuPhoneCards'), top = null;
		tables.forEach(function (t) {
			var head = t.tHead, cells = head ? head.querySelectorAll('th, td') : [];
			if (!head || !cells.length) return;
			var shift = 0;
			if (!cards && head.offsetParent !== null && t.tBodies.length && t.tBodies[0].rows.length > 3) {
				if (top === null) top = line();
				var r = t.getBoundingClientRect(), hh = head.getBoundingClientRect().height;
				shift = Math.max(0, Math.min(top - r.top, r.height - hh * 2));
			}
			var on = shift > 0.5;
			t.classList.toggle('nuHeadFloat', on);
			cells.forEach(function (c) { c.style.transform = on ? 'translateY(' + Math.round(shift) + 'px)' : ''; });
			// a row of totals (tfoot) stays in view at the bottom of the window while the list's end is below it
			var foot = t.tFoot, fcells = foot ? foot.querySelectorAll('td, th') : [];
			if (fcells.length) {
				var up = 0;
				if (!cards && foot.offsetParent !== null && t.tBodies.length && t.tBodies[0].rows.length > 3) {
					var tr2 = t.getBoundingClientRect(), fh = foot.getBoundingClientRect().height, hh2 = head.getBoundingClientRect().height;
					// the list's own footer (pager) may stick to the bottom of the window: the totals sit right above it
					var line2 = window.innerHeight, card = t.closest('.card'), cf = card ? card.querySelector(':scope > .card-footer') : null;
					if (cf && cf.offsetParent !== null && getComputedStyle(cf).position === 'sticky') line2 = Math.min(line2, cf.getBoundingClientRect().top);
					up = Math.max(0, Math.min(tr2.bottom - line2, tr2.height - hh2 - fh * 2));
				}
				var fon = up > 0.5;
				t.classList.toggle('nuFootFloat', fon);
				fcells.forEach(function (c) { c.style.transform = fon ? 'translateY(' + (-Math.round(up)) + 'px)' : ''; });
			}
		});
	}
	function queue() { if (!queued) { queued = true; requestAnimationFrame(check); } }
	window.addEventListener('scroll', queue, {passive: true});
	window.addEventListener('resize', queue);
	document.addEventListener('nu:listrefresh', queue);
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', queue); else queue();
	window.nuStickyHeadCheck = queue;
})();

// ---------------------------------------------------------------- phones: one way back (review M1)
// Own pages with a breadcrumb AND a Back button showed both below 576 px. A link "‹ <parent>" (a.nuPhBack, like the form pages)
// takes their place; the breadcrumb and the Back button are hidden by CSS on phones only. Runs before the trail below, which then
// points the link to the page before. Not with the shared setting nuPhoneBackButton = hidden (html.nuBack-hidden).
(function () {
	'use strict';
	// one header on phones (usability review G4): also pages with only a breadcrumb (New form wizard), only a Back button (Documentation)
	// or a Back button inside a list card (Translations, Notifications, Prompt generator) get the same "‹ parent" link at the top
	function run() {
		var main = document.getElementById('main');
		if (!main || document.documentElement.classList.contains('nuBack-hidden') || main.querySelector('.nuFormHeader, a.nuPhBackOwn')) return;
		var nav = main.querySelector('nav[aria-label=breadcrumb]');
		if (nav && nav.closest('.nuListCard, .modal')) nav = null;
		var bar = null, btn = null;
		var isBack = function (a) { if (a.classList.contains('nuBackBtn')) return true; var f = a.firstElementChild; return a.classList.contains('nuBtnAct') && f && f.classList.contains('bi-arrow-left'); };
		main.querySelectorAll('.nuTitleBar').forEach(function (b) {
			if (btn || b.closest('.nuListCard, .card-header, .modal')) return;
			var c = [].filter.call(b.querySelectorAll('a.btn'), isBack)[0];
			if (c) { bar = b; btn = c; }
		});
		var card = null;
		if (!btn) {
			var h = main.querySelector('.nuListCard .nuListHead');
			var c2 = h && !h.closest('.modal') ? [].filter.call(h.querySelectorAll('a.btn'), isBack)[0] : null;
			if (c2) { btn = c2; card = h.closest('.nuListCard'); }
		}
		var crumbs = nav ? nav.querySelectorAll('.breadcrumb-item a') : [];
		var last = crumbs.length ? crumbs[crumbs.length - 1] : null;
		if (!btn && !last) return;
		var a = document.createElement('a');
		a.className = 'nuPhBack nuPhBackOwn';
		a.href = (btn && btn.getAttribute('href')) || (last ? last.getAttribute('href') : '') || 'index.php';
		var i = document.createElement('i'); i.className = 'bi bi-chevron-left'; i.setAttribute('aria-hidden', 'true');
		var sp = document.createElement('span'); sp.textContent = (last ? last.textContent : (btn && btn.textContent) || '').trim();
		a.appendChild(i); a.appendChild(sp);
		if (nav) nav.parentNode.insertBefore(a, nav);
		else if (bar) bar.parentNode.insertBefore(a, bar);
		else main.insertBefore(a, main.firstElementChild);
		if (nav) { nav.classList.add('nuPhCrumbOff'); document.body.classList.add('nuPhCrumbsOff'); }   // the record's heading shows again (nuapp.css)
		if (btn) btn.classList.add('nuPhBtnOff');
		if (card) a.classList.add('nuPhBackCard');
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();

// ---------------------------------------------------------------- phones: at most three actions in a list's title bar (review H3)
// Below 576 px the header of a list card keeps Back, Add, the view menu and ⋮; every other button / menu of the bar is offered in ⋮
// (items that click the original, so their own handlers run) and hidden in the bar (.nuPhOverflow). The users list's own ⋮
// (.nuMoreMenu) is reused.
(function () {
	'use strict';
	function keep(el) {
		if (el.matches('.nuBackBtn, .nuAddBtn, .nuMoreMenu, .nuPhMore, .nuPhKeep')) return true;   // .nuPhKeep: the page's main action
		if (el.querySelector('.nuLvMenuBtn')) return true;                                   // the view menu
		return /(?:New|Add)$/.test(el.id || '');
	}
	// textFirst: entries of a menu show their own text (their title is a longer tooltip); bar buttons may be icons, so their title wins
	function label(el, textFirst) {
		var c = el.cloneNode(true); c.querySelectorAll('.visually-hidden, .badge').forEach(function (x) { x.remove(); });
		var txt = (c.textContent || '').replace(/\s+/g, ' ').trim();
		var t = textFirst && txt ? txt : (el.getAttribute('title') || el.getAttribute('aria-label') || txt);
		return (t || '').replace(/\s+/g, ' ').trim();
	}
	function item(src, text) {
		var a = document.createElement(src.tagName === 'A' && src.getAttribute('href') ? 'a' : 'button');
		a.className = 'dropdown-item d-flex align-items-center gap-2 nuPhMoreItem';
		if (a.tagName === 'A') { a.href = src.getAttribute('href'); if (src.target) a.target = src.target; } else a.type = 'button';
		// every icon of the button (the card / table switch has two, one shown by the CSS of the current state)
		var ics = src.querySelectorAll(':scope > .bi'); if (!ics.length) ics = [].slice.call(src.querySelectorAll('.bi'), 0, 1);
		[].forEach.call(ics, function (ic) { var i = document.createElement('i'); i.className = ic.className; i.classList.remove('me-1', 'me-2'); i.setAttribute('aria-hidden', 'true'); a.appendChild(i); });
		var sp = document.createElement('span'); sp.textContent = text; a.appendChild(sp);
		var tip = src.getAttribute('title'); if (tip && tip !== text) a.title = tip;
		if (a.tagName !== 'A') a.addEventListener('click', function () { src.click(); });
		var li = document.createElement('li'); li.appendChild(a); return li;
	}
	function run(root) {
		(root || document).querySelectorAll('.nuListCard > .nuListHead').forEach(function (head) {
			if (head.hasAttribute('data-nu-ph-done')) return;
			head.setAttribute('data-nu-ph-done', '1');
			var bar = head.querySelector(':scope > .d-flex'); if (!bar) return;
			var extra = [].filter.call(bar.children, function (el) { return !keep(el) && !el.matches('.d-none, [hidden]') && (el.matches('a.btn, button.btn, .dropdown, .btn-group')); });
			if (!extra.length) return;
			var menu = bar.querySelector('.nuMoreMenu .dropdown-menu');
			// a single button stays in the bar – a ⋮ with one entry only costs a tap (Debug results: Refresh)
			if (!menu && extra.length === 1 && !extra[0].matches('.dropdown, .btn-group')) return;
			if (!menu) {
				var dd = document.createElement('div'); dd.className = 'dropdown d-sm-none nuMoreMenu nuPhMore';
				var lb = head.getAttribute('data-nu-more-label') || '⋮';
				var b = document.createElement('button'); b.type = 'button'; b.className = 'btn nuBtnAct'; b.setAttribute('data-bs-toggle',
					'dropdown'); b.setAttribute('aria-expanded', 'false'); b.title = lb; b.setAttribute('aria-label', lb);
				var bi = document.createElement('i'); bi.className = 'bi bi-three-dots-vertical'; b.appendChild(bi);
				menu = document.createElement('ul'); menu.className = 'dropdown-menu dropdown-menu-end shadow-sm';
				dd.appendChild(b); dd.appendChild(menu); bar.appendChild(dd);
			} else if (menu.children.length) { var hr = document.createElement('li'); hr.innerHTML = '<hr class="dropdown-divider">'; menu.appendChild(hr); }
			extra.forEach(function (el) {
				el.classList.add('nuPhOverflow');
				var sub = el.matches('.dropdown, .btn-group') ? el.querySelectorAll('.dropdown-menu .dropdown-item') : [];
				if (sub.length) {
					var h = document.createElement('li'); var h6 = document.createElement('h6'); h6.className = 'dropdown-header'; h6.textContent = label(el.querySelector('[data-bs-toggle="dropdown"]')
						|| el); h.appendChild(h6); menu.appendChild(h);
					[].forEach.call(sub, function (x) { menu.appendChild(item(x, label(x, true))); });
				} else {
					var btn = el.matches('a, button') ? el : el.querySelector('a.btn, button.btn');
					if (btn && btn.hasAttribute('data-lv-phone-toggle')) {                  // card / table switch first in ⋮
						var li = item(btn, label(btn)), sep = document.createElement('li'); sep.innerHTML = '<hr class="dropdown-divider">';
						if (menu.firstChild) menu.insertBefore(sep, menu.firstChild);
						menu.insertBefore(li, menu.firstChild);
					} else if (btn) menu.appendChild(item(btn, label(btn)));
				}
			});
		});
	}
	// title bar of a record in ONE row on phones (.nuTitleBar[data-nu-ph-head="<name of ⋮>"]): name · ⋮ · Save; the other buttons are entries of ⋮
	function head() {
		document.querySelectorAll('.nuTitleBar[data-nu-ph-head]').forEach(function (h) {
			var bar = h.querySelector(':scope > div.d-flex'), lb = h.getAttribute('data-nu-ph-head') || '⋮';
			if (!bar || bar.querySelector('.nuPhMore')) return;
			var b = NuUtil.el('button', {type: 'button', 'class': 'btn nuBtnAct', 'data-bs-toggle': 'dropdown', 'aria-expanded': 'false', title: lb, 'aria-label': lb}, NuUtil.el('i', 'bi bi-three-dots-vertical'));
			var menu = NuUtil.el('ul', 'dropdown-menu dropdown-menu-end shadow-sm');
			[].slice.call(bar.children).forEach(function (el) {
				if (el.matches('.nuBtnSave, .nuBackBtn, .nuPhBtnOff, .d-none, [hidden]') || el.querySelector(':scope > .bi-arrow-left')) return;
				var src = el.matches('a, button') ? el : el.querySelector('a.btn, button.btn');
				if (!src) return;
				var info = !!el.querySelector('.nuFormInfo'), li;
				if (info) {                                                       // its panel opens below the row, once ⋮ has closed
					li = item({tagName: 'BUTTON', getAttribute: function () { return null; }, querySelectorAll: function (q) { return src.querySelectorAll(q); }, click: function () { setTimeout(function () { src.click(); }, 0); }}, label(src));
				} else li = item(src, label(src, true));
				if (src.matches('.nuBtnDel')) li.firstChild.classList.add('text-danger');
				el.classList.add(info ? 'nuPhInfoOver' : 'nuPhOver');
				menu.appendChild(li);
			});
			if (!menu.children.length) return;
			var dd = NuUtil.el('div', 'dropdown d-sm-none nuPhMore'); dd.append(b, menu); bar.appendChild(dd);
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', head); else head();
	window.nuPhoneMoreMenu = run;
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { run(); }); else run();
	document.addEventListener('nu:listrefresh', function () { run(); });
})();

// ---------------------------------------------------------------- phones: wide tables as cards (review M4)
// table[data-nu-phcards]: below 576 px every row is a card, each cell carries the title of its column (data-label, from <thead>).
(function () {
	'use strict';
	function label(root) {
		(root || document).querySelectorAll('table[data-nu-phcards]').forEach(function (t) {
			var heads = t.tHead && t.tHead.rows.length ? [].map.call(t.tHead.rows[t.tHead.rows.length - 1].cells, function (c) { return (c.textContent || '').replace(/\s+/g, ' ').trim(); }) : [];
			[].forEach.call(t.tBodies, function (tb) {
				[].forEach.call(tb.rows, function (r) {
					var col = 0;
					[].forEach.call(r.cells, function (c) {
						if (!c.hasAttribute('data-label')) c.setAttribute('data-label', r.cells.length === 1 ? '' : (heads[col] || ''));
						col += c.colSpan || 1;
					});
				});
			});
		});
	}
	window.nuPhoneCardsLabel = label;
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { label(); }); else label();
	document.addEventListener('nu:listrefresh', function () { label(); });
})();

// ---------------------------------------------------------------- Back = the page you came from
// Every app page is noted in sessionStorage (this browser tab only). Back buttons (nu_back_button, the form runtime's
// #nuBackButton, the phone header's ‹) then lead to the page before instead of the fixed parent – the server's link stays the
// fallback (a new tab, a page opened from a bookmark). Going back (Back, breadcrumb, the browser's Back) cuts the trail at that
// page, any other link adds a step, and "the same page" (same route + form, list or record) replaces the last entry: paging, searching, a
// save that turns ?r=-1 into the new id, ?id=new into the saved record. Pop-ups and frames (iframes, bare pages) do not count.
(function () {
	'use strict';
	var KEY = 'nunext-trail', MAX = 40, SKIP = {login: 1, logout: 1, reauth: 1, vendor: 1, lang: 1, twofa: 1, reset: 1};
	var b = document.body;
	if (window.top !== window || !b || !b.classList.contains('nu-app') || b.classList.contains('nu-bare') || !b.hasAttribute('data-nu-tab-sections')) return;
	function load() {
		try { var a = JSON.parse(sessionStorage.getItem(KEY) || '[]'); return Array.isArray(a) ? a.filter(function (e) { return e && typeof e.u === 'string'; }) : []; }
		catch (x) { return []; }
	}
	function save(a) { nuStore.session.set(KEY, JSON.stringify(a.slice(-MAX))); }
	function url(u) { try { return new URL(u, window.location.href); } catch (x) { return null; } }
	function rel(u) { var x = url(u); return x ? x.pathname + x.search : ''; }
	function ident(u) {
		var x = url(u); if (!x) return '';
		var q = x.searchParams, rec = (q.get('r') || '') !== '' || (q.get('id') || '') !== '';
		return x.pathname + '|' + (q.get('p') || 'home') + '|' + (q.get('f') || '') + '|' + (rec ? 'r' : 'l');
	}
	function title() {
		var h = document.querySelector('.nuPhTitle, main h1, h1');
		// only the heading's own words – not a button, menu or badge inside it (the user form's "Act as user" menu)
		if (h) { h = h.cloneNode(true); h.querySelectorAll('.dropdown, .dropdown-menu, .btn, .badge, button, [aria-hidden="true"]').forEach(function (x) { x.remove(); }); }
		var t = h ? (h.textContent || '').replace(/\s+/g, ' ').trim() : '';
		return (t || document.title || '').slice(0, 80);
	}
	var here = window.location.href, me = ident(here), page = (url(here).searchParams.get('p') || 'home');
	if (SKIP[page]) return;
	// going back (our Back / breadcrumb links, the browser's Back): cut the trail at that page; any other link adds a step
	var GO = 'nunext-trail-go', go = null, nav = null;
	try { go = sessionStorage.getItem(GO); sessionStorage.removeItem(GO); } catch (x) { /* no storage */ }
	try { nav = (performance.getEntriesByType('navigation')[0] || {}).type || null; } catch (x) { /* old browser */ }
	var a = load(), at = -1, backNav = (go !== null && ident(go) === me) || nav === 'back_forward';
	if (backNav) for (var i = a.length - 1; i >= 0; i--) if (ident(a[i].u) === me) { at = i; break; }
	if (at >= 0) a = a.slice(0, at);
	else if (a.length && ident(a[a.length - 1].u) === me) a.pop();          // the same page again (search, paging, save, reload)
	a.push({u: rel(here), t: title()});
	save(a);
	document.addEventListener('click', function (e) {
		var l = e.target && e.target.closest ? e.target.closest('a[href]') : null;
		if (!l || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || (l.target && l.target !== '_self')) return;
		if (!(l.hasAttribute('data-nu-back-default') || l.hasAttribute('data-nu-back') || l.matches('.nuBackBtn, #nuBackButton, .nuPhBack, .breadcrumb a, a.nuBreadcrumb'))) return;
		nuStore.session.set(GO, rel(l.getAttribute('href') || ''));
		nuStore.session.set('nunext-tab-back', l.href);   // a form reached by going back opens on the tab it was left on (nuruntime.js)
	}, true);
	// the list swapped in place (pushState of nulistsmooth.js / the form runtime) – keep the entry's address current
	function keepCurrent() {
		var t = load();
		if (t.length && ident(t[t.length - 1].u) === ident(window.location.href)) { t[t.length - 1].u = rel(window.location.href); save(t); }
	}
	window.addEventListener('pagehide', keepCurrent);
	document.addEventListener('nu:listrefresh', keepCurrent);
	var prev = a.length > 1 ? a[a.length - 2] : null;
	window.nuTrailBack = function () { return prev ? prev.u : null; };
	function apply() {
		var links = [].slice.call(document.querySelectorAll('a.nuBackBtn:not(.dropdown-item), a#nuBackButton, a.nuPhBack'));
		document.querySelectorAll('a.btn.nuBtnAct').forEach(function (l) {      // hand-written Back buttons of record pages (arrow first)
			var c = l.firstElementChild;
			if (c && c.classList.contains('bi-arrow-left') && links.indexOf(l) < 0) links.push(l);
		});
		// every Back button counts as going back – also one whose link already is the page before (a hand-written Back of a
		// record page was taken for a step forward: Back on the list then led to the record again instead of the start page)
		links.forEach(function (l) { l.setAttribute('data-nu-back', ''); });
		if (!prev) return;
		var crumbs = !!url(window.location.href).searchParams.get('bt');         // a form opened from another form: its breadcrumb trail IS the way back
		links.forEach(function (l) {
			if (l.hasAttribute('data-nu-back-fixed')) return;                      // a page that wants its own Back target
			if (crumbs && (l.id === 'nuBackButton' || l.classList.contains('nuPhBack'))) return;
			if (rel(l.getAttribute('href') || '') === prev.u) return;
			l.setAttribute('data-nu-back-default', l.getAttribute('href') || '');
			l.setAttribute('href', prev.u);
			if (l.classList.contains('nuPhBack') && prev.t) { var s = l.querySelector('span'); if (s) s.textContent = prev.t; }
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', apply); else apply();
})();

// ---------------------------------------------------------------- keyboard navigation in lists
// Rows that open something – tr[data-href] of the system lists and own pages, tr.nuBrowseRow of form lists and lookups – are one tab
// stop (roving tabindex). On a row: ↑ / ↓ next row, Home / End first / last, PageDown / PageUp next / previous page (the pager's
// link; the new page starts on its first / last row), Enter opens (Ctrl+Enter: new tab; form rows: nuruntime.js openRow), Esc back to
// the search field. In the search field ↓ goes to the first row. A row opened with the keyboard has the focus again when its list is
// shown again (Back). Not in design mode's list (.nuDsBrowse).
(function () {
	'use strict';
	var ROW = 'tr[data-href], tr.nuBrowseRow', SEARCH = '#nuSearchField, .nuListSearch input[type=search], #q';
	var KB = 'nunext-list-kb', BACK = 'nunext-list-kbrow';
	function store(k, v) { try { if (v === null) sessionStorage.removeItem(k); else sessionStorage.setItem(k, v); } catch (x) { /* no storage */ } }
	function read(k) { return nuStore.session.get(k); }
	function here() { return window.location.pathname + window.location.search; }
	function ok(r) { return r && r.matches && r.matches(ROW) && !r.closest('.nuDsBrowse, template') && r.getClientRects().length > 0; }
	function rowsOf(r) { var tb = r.parentNode; return tb ? [].filter.call(tb.children, ok) : []; }
	function keyOf(r) { return r.getAttribute('data-href') || r.getAttribute('data-nu-primary-key') || ''; }
	function bodies() {
		var out = [];
		document.querySelectorAll('tbody').forEach(function (tb) { if ([].some.call(tb.children, ok)) out.push(tb); });
		return out;
	}
	function rove(r) {
		rowsOf(r).forEach(function (x) { x.tabIndex = x === r ? 0 : -1; });
	}
	function focusRow(r) {
		if (!r) return;
		rove(r);
		r.setAttribute('data-nu-kb', '');                         // shown as the focused row also after a script focus (CSS)
		r.focus({preventScroll: true});
		reveal(r);
	}
	// keep the focused row in view: scroll boxes the row sits in first, then the window so that the row is not under
	// what sticks at the top (top bar, sticky title bar, the list's floating column titles) or at the bottom (sticky pager /
	// list footer, floating totals row); twice, because scrolling can make a title bar or the column titles stick
	function reveal(r) {
		r.scrollIntoView({block: 'nearest', behavior: 'instant'});           // instant: Bootstrap sets scroll-behavior: smooth on :root
		for (var pass = 0; pass < 2; pass++) {
			var box = r.getBoundingClientRect(), t = r.closest('table'), M = 6;
			var top = window.nuStickyLine ? window.nuStickyLine() : 0;
			var head = t && t.tHead, tr = t ? t.getBoundingClientRect() : null;
			if (head && t.hasAttribute('data-nu-sticky-head') && tr && tr.top < top + 1) top += head.getBoundingClientRect().height;
			var bottom = window.innerHeight;
			document.querySelectorAll('.nuListFooter, .card-footer').forEach(function (f) {
				if (f.offsetParent !== null && getComputedStyle(f).position === 'sticky') {
					var fr = f.getBoundingClientRect();
					if (fr.height && fr.top < bottom && fr.top > 0) bottom = fr.top;
				}
			});
			if (t && t.tFoot && t.tFoot.offsetParent !== null && tr && tr.bottom > bottom) bottom -= t.tFoot.getBoundingClientRect().height;
			var dy = 0;
			if (box.bottom > bottom - M) dy = box.bottom - bottom + M;
			if (box.top - dy < top + M) dy = box.top - top - M;
			if (Math.abs(dy) < 1) break;
			window.scrollBy({top: dy, behavior: 'instant'});
		}
	}
	function pagerLink(r, cls) {
		for (var el = r.closest('table'); el && el !== document.body; el = el.parentElement) {
			var a = el.querySelector('a.nuPager' + cls);
			if (a) return a;
		}
		return null;
	}
	function searchOf(r) {
		for (var el = r.closest('table'); el && el !== document.body; el = el.parentElement) {
			var s = el.querySelector(SEARCH);
			if (s) return s;
		}
		return document.querySelector(SEARCH);
	}
	function setup() {
		var want = read(KB), back = null;
		try { back = JSON.parse(read(BACK) || 'null'); } catch (x) { back = null; }
		bodies().forEach(function (tb, i) {
			var rows = [].filter.call(tb.children, ok);
			if (!rows.length) return;
			var pick = rows[0];
			if (back && back.p === here()) rows.forEach(function (x) { if (keyOf(x) === back.k) pick = x; });
			rove(pick);
			tb.closest('table').setAttribute('data-nu-kbnav', '');
			if (i > 0) return;
			if (want) focusRow(want === 'last' ? rows[rows.length - 1] : rows[0]);
			else if (back && back.p === here() && keyOf(pick) === back.k) focusRow(pick);
		});
		store(KB, null);
		if (back && back.p === here()) store(BACK, null);
	}
	// search, sort or page with the keyboard on a list that loads the whole page again: the focus stays where it was
	var KF = 'nunext-list-focus';
	function listOf() { var q = new URLSearchParams(window.location.search); return [q.get('p'), q.get('f'), q.get('tab')].join('|'); }
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Enter' || e.ctrlKey || e.metaKey || !e.target.closest || !e.target.closest('.nuBrowseCard, .nuListCard') || !e.target.matches(SEARCH + ', th a, .nuPager a')) return;
		var k = window.nuListFocus(e.target);
		store(KF, k ? JSON.stringify({l: listOf(), t: Date.now(), k: k}) : null);
	}, true);
	window.addEventListener('load', function () {
		var x = null, a = document.activeElement;
		try { x = JSON.parse(read(KF) || 'null'); } catch (i) { x = null; }
		store(KF, null);
		if (x && x.l === listOf() && Date.now() - x.t < 20000 && window.nuHasKeyboard() && (!a || a === document.body)) window.nuListFocusBack(x.k);
	});
	document.addEventListener('keydown', function (e) {
		var t = e.target;
		if (!t || !t.matches) return;
		if (t.matches(SEARCH)) {                                    // search field: ↓ = first row
			if (e.key !== 'ArrowDown' || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
			var tb = bodies()[0];
			var first = tb && [].filter.call(tb.children, ok)[0];
			if (!first || document.querySelector('.ts-dropdown.ts-active, .dropdown-menu.show')) return;
			e.preventDefault();
			focusRow(first);
			return;
		}
		if (!ok(t) || e.altKey) return;
		var rows = rowsOf(t), i = rows.indexOf(t), go = null;
		switch (e.key) {
			case 'ArrowDown': go = rows[i + 1]; break;
			case 'ArrowUp': go = rows[i - 1]; break;
			case 'Home': go = rows[0]; break;
			case 'End': go = rows[rows.length - 1]; break;
			case 'PageDown':
			case 'PageUp': {
				var down = e.key === 'PageDown', a = pagerLink(t, down ? 'Next' : 'Prev');
				e.preventDefault();
				if (a) { store(KB, down ? 'first' : 'last'); a.click(); } else focusRow(down ? rows[rows.length - 1] : rows[0]);
				return;
			}
			case ' ': {                                                // checkbox of the row (totals of selected rows): Shift+Space, or Space without details
				var tick = t.querySelector('.nuRowSel');
				if (tick && (e.shiftKey || !t.querySelector('.nuDetBtn'))) { e.preventDefault(); tick.click(); return; }
			}
			// falls through
			case 'ArrowRight':
			case 'ArrowLeft': {                                        // row details: Space toggles, → opens, ← closes
				var rd = window.nuNext && window.nuNext.rowDetails;
				if (!rd || !t.querySelector('.nuDetBtn')) return;
				e.preventDefault();
				rd(t, e.key === ' ' ? undefined : e.key === 'ArrowRight');
				return;
			}
			case 'Escape': {
				var s = searchOf(t);
				if (s && !document.querySelector('.modal.show')) { e.preventDefault(); s.focus(); if (s.select) s.select(); }
				return;
			}
			case 'Enter':
				store(BACK, JSON.stringify({p: here(), k: keyOf(t)}));
				if (t.matches('tr[data-href]')) {                       // form rows: nuruntime.js opens them
					e.preventDefault();
					if (e.ctrlKey || e.metaKey) window.nuOpenTabFront(t.getAttribute('data-href'));
					else window.location.href = t.getAttribute('data-href');
				}
				return;
			default: return;
		}
		e.preventDefault();
		if (go) focusRow(go);
	});
	// Ctrl+Shift+← / → / Home / End = previous / next / first / last page of the system lists and own pages, as in nuBuilder Forte's
	// browse lists (form lists: nuruntime.js shortcutActions, which handles the keys first in the capture phase)
	var PAGE_KEYS = {ArrowLeft: 'Prev', ArrowRight: 'Next', Home: 'First', End: 'Last'};
	// ← / → on a page with tabs (user form, access level, …) = previous / next tab as on form pages; within a list they page
	function nextTab(step) {
		var lists = Array.prototype.filter.call(document.querySelectorAll('#main .nav-tabs:not(.nuWizSteps)'), function (u) { return u.offsetParent !== null; });
		if (!lists.length) return false;
		var tabs = Array.prototype.filter.call(lists[0].querySelectorAll('.nav-link'), function (b) { return b.offsetParent !== null && !b.disabled && !b.classList.contains('disabled'); });
		var at = tabs.findIndex(function (b) { return b.classList.contains('active'); });
		if (tabs.length < 2 || at < 0) return false;
		var b = tabs[(at + step + tabs.length) % tabs.length];
		b.click();
		b.focus({preventScroll: true});
		return true;
	}
	document.addEventListener('keydown', function (e) {
		var cls = PAGE_KEYS[e.key];
		if (!cls || e.defaultPrevented || !(e.ctrlKey || e.metaKey) || !e.shiftKey || e.altKey) return;
		var t = e.target;
		if (t && t.closest && t.closest('textarea, [contenteditable], .cm-editor, .modal.show, .dropdown-menu.show')) return;
		if (document.querySelector('.modal.show')) return;
		var a = t && t.closest && t.closest('table') ? pagerLink(t, cls) : null;
		if (!a && /^Arrow/.test(e.key) && !(t && t.closest && t.closest('.nuListSearch')) && nextTab(e.key === 'ArrowRight' ? 1 : -1)) { e.preventDefault(); return; }
		if (!a) a = document.querySelector('a.nuPager' + cls);
		if (!a && !document.querySelector('.nuPager' + cls)) return;   // no pager on this page: leave the key to the browser
		e.preventDefault();
		if (a) a.click();
	});
	document.addEventListener('focusin', function (e) { if (ok(e.target)) rove(e.target); });
	document.addEventListener('focusout', function (e) { if (e.target && e.target.removeAttribute && e.target.hasAttribute('data-nu-kb')) e.target.removeAttribute('data-nu-kb'); });
	document.addEventListener('pointerdown',
		function (e) { var r = e.target.closest && e.target.closest('tr[data-nu-kb]'); if (r) r.removeAttribute('data-nu-kb'); });   // a click / Tab makes it the list's stop
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup); else setup();
	document.addEventListener('nu:listrefresh', setup);
	window.nuListKeyNav = setup;
})();

// Form info (i) panel: as tall as the window allows below its button, so the panel and its SQL boxes need no scroll bar
// of their own while they fit; only when the window is too short the panel itself scrolls.
(function () {
	'use strict';
	function fit(menu) {
		if (!menu || !menu.classList.contains('nuFormInfo')) return;
		menu.style.maxHeight = '';
		var top = menu.getBoundingClientRect().top, room = Math.max(160, window.innerHeight - Math.max(top, 0) - 12);
		menu.style.maxHeight = room + 'px';
		menu.querySelectorAll('.nuFormInfoSql').forEach(function (b) { b.classList.toggle('nuFiCut', b.scrollHeight > b.clientHeight + 2); });   // fade only what is cut
	}
	// before it shows: footer buttons only where the page has the button they click; "Unsaved changes" while the record is edited
	function prep(menu) {
		if (!menu) return;
		menu.querySelectorAll('[data-nu-fi-click]').forEach(function (b) { b.hidden = !document.getElementById(b.getAttribute('data-nu-fi-click')); });
		var d = menu.querySelector('.nuFiDirty');
		if (d) d.hidden = typeof window.nuIsSaved !== 'function' || window.nuIsSaved();
	}
	window.nuFormInfoPrep = prep;   // the phone version (a message) copies the panel after this
	document.addEventListener('show.bs.dropdown', function (e) {
		var wrap = e.target && e.target.closest ? e.target.closest('.dropdown') : null;
		prep(wrap ? wrap.querySelector(':scope > .dropdown-menu.nuFormInfo') : null);
	});
	// a footer button: closes the panel (or the phone's message) and clicks the page's button (Design ▾ → Browse SQL / Code)
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-nu-fi-click]');
		if (!b) return;
		var to = document.getElementById(b.getAttribute('data-nu-fi-click'));
		var m = b.closest('.dropdown-menu.nuFormInfo'), t = m && m.parentNode.querySelector('[data-bs-toggle="dropdown"]');
		if (t && window.nuBs) nuBs.dropdown(t).hide();
		if (b.closest('#nuMessageDiv') && typeof window.nuMessageRemove === 'function') window.nuMessageRemove();
		if (to) to.click();
	});
	document.addEventListener('shown.bs.dropdown', function (e) {
		var btn = e.target, wrap = btn && btn.closest ? btn.closest('.dropdown') : null;
		var menu = wrap ? wrap.querySelector(':scope > .dropdown-menu.nuFormInfo') : null;
		if (menu) setTimeout(function () { fit(menu); }, 0);
		if (menu) document.documentElement.classList.add('nuFiOpen');   // its bar above the list's side pane while open
	});
	document.addEventListener('hidden.bs.dropdown', function () {
		if (!document.querySelector('.dropdown-menu.nuFormInfo.show')) document.documentElement.classList.remove('nuFiOpen');
	});
	// Esc closes the panel wherever the focus is – Bootstrap only does so with the focus in the panel or on its button;
	// not while one of its dialogues is open or a value is being changed (that Esc cancels the field)
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape' || document.querySelector('.modal.show')) return;
		var m = document.querySelector('.dropdown-menu.nuFormInfo.show');
		if (!m || (e.target.classList && e.target.classList.contains('nuFiInput'))) return;
		var b = m.parentNode.querySelector('[data-bs-toggle="dropdown"]');
		if (!b || !window.nuBs) return;
		e.preventDefault(); e.stopImmediatePropagation();
		nuBs.dropdown(b).hide();
		b.focus();
	}, true);
	window.addEventListener('resize', function () { document.querySelectorAll('.dropdown-menu.nuFormInfo.show').forEach(fit); });
})();

// Date fields of nuBuilder Next's own pages in the format of the language: a browser's <input type="date"> shows the
// device's format, whatever the page's language. Each one gets a text field in the format of <html data-nu-dfmt> (nu_dfmt: d.m.Y,
// d/m/Y, m/d/Y, d-m-Y, Y-m-d) and a calendar button that opens the browser's picker; the date input itself stays (hidden) and keeps
// name, id and the ISO value the server reads – code that reads it is unchanged. Not on form pages (the form runtime has its own date
// fields), not for [data-nu-native-date]; new fields (templates, dialogues) are taken via a MutationObserver. window.nuDateLocal(root)
(function () {
	var html = document.documentElement, fmt = html.getAttribute('data-nu-dfmt') || '';
	if (!/^[dmY][.\/-][dmY][.\/-][dmY]$/.test(fmt) || (document.body && document.body.getAttribute('data-nu-page') === 'form')) return;
	var T = {}; try { T = JSON.parse(html.getAttribute('data-nu-date-texts') || '{}'); } catch (e) { T = {}; }
	var sep = fmt.charAt(1), order = fmt.split(sep), tok = (T.ph || 'DD|MM|YYYY').split('|');
	var ph = order.map(function (k) { return k === 'd' ? tok[0] : (k === 'm' ? tok[1] : tok[2]); }).join(sep);
	var pad = function (n) { return (n < 10 ? '0' : '') + n; };
	// date-time fields (usability review G16): the date as above, then hh:mm; the input keeps YYYY-MM-DDTHH:MM
	var show = function (iso, dt) {
		var m = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?/.exec(iso || '');
		if (!m) return '';
		var v = {Y: m[1], m: m[2], d: m[3]};
		return order.map(function (k) { return v[k]; }).join(sep) + (dt && m[4] ? ' ' + m[4] + ':' + m[5] : '');
	};
	var parse = function (txt, dt) {                         // '' = empty, null = not a date, else ISO
		txt = String(txt || '').trim();
		if (txt === '') return '';
		if (dt) {
			var tm = /^(.*?)[ T]+(\d{1,2}):(\d{2})$/.exec(txt);
			if (!tm || +tm[2] > 23 || +tm[3] > 59) return null;
			var dp = parse(tm[1], false);
			return dp ? dp + 'T' + pad(+tm[2]) + ':' + tm[3] : null;
		}
		var iso = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec(txt), p, v = {};
		if (iso) { v.Y = +iso[1]; v.m = +iso[2]; v.d = +iso[3]; } else {
			p = txt.split(/[.\/\- ]+/);
			if (p.length !== 3 || p.some(function (x) { return !/^\d{1,4}$/.test(x); })) return null;
			order.forEach(function (k, i) { v[k] = +p[i]; });
			if (v.Y < 100) v.Y += 2000;
		}
		var day = new Date(v.Y, v.m - 1, v.d);
		if (v.Y < 1000 || day.getFullYear() !== v.Y || day.getMonth() !== v.m - 1 || day.getDate() !== v.d) return null;
		return v.Y + '-' + pad(v.m) + '-' + pad(v.d);
	};
	function enhance(inp) {
		if (inp.nuDateLocal || (inp.type !== 'date' && inp.type !== 'datetime-local') || inp.hasAttribute('data-nu-native-date') || inp.closest('template, .nuAbs, #nuEditForm')) return;
		inp.nuDateLocal = true;
		var dt = inp.type === 'datetime-local', php = dt ? ph + ' hh:mm' : ph;
		var wrap = document.createElement('span'), txt = document.createElement('input'), btn = document.createElement('button');
		wrap.className = 'nuDateWrap';
		txt.type = 'text'; txt.inputMode = 'numeric'; txt.autocomplete = 'off'; txt.placeholder = php; txt.title = php; if (dt) txt.classList.add('nuDateTimeText');
		txt.className = (inp.className.match(/\b(form-control(?:-sm|-lg)?|is-invalid)\b/g) || ['form-control']).join(' ') + ' nuDateText';
		if (inp.id) { txt.id = inp.id + '_nuText'; document.querySelectorAll('label[for="' + inp.id + '"]').forEach(function (l) { l.htmlFor = txt.id; }); }
		var al = inp.getAttribute('aria-label'); if (al) txt.setAttribute('aria-label', al);
		if (inp.required) { txt.required = true; inp.required = false; }
		txt.disabled = inp.disabled; txt.readOnly = inp.readOnly;
		btn.type = 'button'; btn.className = 'btn nuDateBtn'; btn.tabIndex = -1; btn.title = T.pick || ''; btn.setAttribute('aria-label', T.pick || '');
		btn.innerHTML = '<i class="bi bi-calendar3" aria-hidden="true"></i>'; btn.disabled = inp.disabled || inp.readOnly;
		inp.parentNode.insertBefore(wrap, inp);
		wrap.appendChild(txt); wrap.appendChild(btn); wrap.appendChild(inp);
		inp.classList.add('nuDateNative'); inp.tabIndex = -1; inp.setAttribute('aria-hidden', 'true');
		txt.value = show(inp.value, dt);
		// hidden / disabled set on the field by code (e.g. the dashboard's From / To only for a custom period) apply to the visible parts
		var mirror = function () { wrap.hidden = inp.hidden; txt.disabled = inp.disabled; btn.disabled = inp.disabled || inp.readOnly; };
		mirror();
		new MutationObserver(mirror).observe(inp, {attributes: true, attributeFilter: ['hidden', 'disabled', 'readonly']});
		inp.addEventListener('focus', function () { txt.focus(); });   // code that focuses the field by its id
		var fire = function (type) { inp.dispatchEvent(new Event(type, {bubbles: true})); };
		var commit = function (final) {
			var v = parse(txt.value, dt);
			if (v === null) { txt.setCustomValidity(final ? (T.bad || '%s').replace('%s', php) : ''); txt.classList.toggle('is-invalid', final); return; }
			txt.setCustomValidity(''); txt.classList.remove('is-invalid');
			if (v !== '' && ((inp.min && v < inp.min) || (inp.max && v > inp.max))) { txt.setCustomValidity((T.bad || '%s').replace('%s', php)); if (final) txt.classList.add('is-invalid'); }
			if (inp.value !== v) { inp.value = v; fire('input'); fire('change'); }
			if (final && v !== '') txt.value = show(v, dt);
		};
		txt.addEventListener('input', function () { commit(false); });
		txt.addEventListener('change', function () { commit(true); });
		txt.addEventListener('blur', function () { commit(true); });
		inp.addEventListener('change',
			function () { var s = show(inp.value, dt); if (txt.value !== s && parse(txt.value, dt) !== inp.value) txt.value = s; txt.setCustomValidity(''); txt.classList.remove('is-invalid'); });
		btn.addEventListener('click', function () {
			try { if (typeof inp.showPicker === 'function') { inp.showPicker(); return; } } catch (e) { /* not allowed – fall back */ }
			txt.focus();
		});
		// the value set by code later (dialogues filling the field): keep the text in step
		var desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
		Object.defineProperty(inp, 'value', {configurable: true, get: function () { return desc.get.call(this); },
			set: function (v) { desc.set.call(this, v); if (document.activeElement !== txt) txt.value = show(desc.get.call(this), dt); }});
	}
	window.nuDateLocal = function (root) { (root || document).querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(enhance); };
	var start = function () {
		window.nuDateLocal(document);
		new MutationObserver(function (ms) {
			ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType !== 1) return; if (n.matches
				&& n.matches('input[type="date"], input[type="datetime-local"]')) enhance(n); else if (n.querySelectorAll) window.nuDateLocal(n); }); });
		}).observe(document.body, {childList: true, subtree: true});
	};
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

// ---------------------------------------------------------------- usability review G5 / G6 / G7
// G5 phones: the tabs of a form that take three rows or more become one row that scrolls sideways (fewer stay as they are).
// G6 every row that scrolls sideways (tabs, sections – overflow-x auto): the open entry is scrolled into view and the cut edges fade
// (classes nuHsL / nuHsR, nuapp.css). G7 below 992 px the buttons of a form show only their icons: the label becomes their tooltip.
(function () {
	'use strict';
	var phone = window.matchMedia ? window.matchMedia('(max-width: 575.98px)') : null;
	var narrow = window.matchMedia ? window.matchMedia('(max-width: 991.98px)') : null;
	function rows(ul) {
		var tops = {};
		ul.querySelectorAll(':scope > .nav-item').forEach(function (li) { if (li.offsetParent !== null) tops[Math.round(li.offsetTop)] = true; });
		return Object.keys(tops).length;
	}
	function formTabs() {
		var ul = document.getElementById('nuTabHolder');
		if (!ul || ul.classList.contains('d-none')) return;
		if (phone && phone.matches) {
			if (!ul.classList.contains('nuTabsScroll') && rows(ul) >= 3) { ul.classList.add('nuTabsScroll', 'nuTabsScrollG5'); }
		} else if (ul.classList.contains('nuTabsScrollG5')) ul.classList.remove('nuTabsScroll', 'nuTabsScrollG5', 'nuHsL', 'nuHsR');
	}
	function edges(el) {
		var max = el.scrollWidth - el.clientWidth, x = Math.abs(el.scrollLeft);
		el.classList.toggle('nuHsL', max > 2 && x > 2);
		el.classList.toggle('nuHsR', max > 2 && x < max - 2);
	}
	function reveal(el) {
		var act = el.querySelector('.active, [aria-selected="true"], [aria-current="page"]');
		if (!act || el.scrollWidth <= el.clientWidth) return;
		var r = act.getBoundingClientRect(), c = el.getBoundingClientRect();
		if (r.left < c.left || r.right > c.right) el.scrollLeft += (r.left + r.width / 2) - (c.left + c.width / 2);
	}
	function scan() {
		formTabs();
		document.querySelectorAll('.nav, .nuTabsScroll').forEach(function (el) {
			var ox = getComputedStyle(el).overflowX;
			if (ox !== 'auto' && ox !== 'scroll') { if (el.nuHs) el.classList.remove('nuHsL', 'nuHsR'); return; }
			if (!el.nuHs) { el.nuHs = true; el.addEventListener('scroll', function () { edges(el); }, {passive: true}); reveal(el); }
			edges(el);
		});
	}
	function titles() {
		if (!narrow || !narrow.matches) return;
		document.querySelectorAll('#nuActionHolder .btn:not(.dropdown-item)').forEach(function (b) {
			if (b.title || b.getAttribute('aria-label') || !b.querySelector(':scope > .bi')) return;
			var txt = (b.textContent || '').replace(/\s+/g, ' ').trim();
			if (txt) b.title = txt;
		});
	}
	var tm = 0;
	function later() { clearTimeout(tm); tm = setTimeout(scan, 150); }
	function start() {
		scan(); titles();
		window.addEventListener('resize', later);
		document.addEventListener('shown.bs.tab', function (e) { var n = e.target && e.target.closest('.nav'); if (n && n.nuHs) { reveal(n); edges(n); } });
		window.addEventListener('load', scan);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
	window.nuHScrollScan = scan;
})();

/* lists keep their sideways position: a table that scrolls sideways (system lists, form lists on narrow screens) gets back its scroll
   position after sorting, paging, filtering or a reload (per list and view, this tab only); after a sort the sorted column is brought
   into view when it is not on screen (next to a fixed first column) */
(function () {
	'use strict';
	var bound = null, frame = 0;
	function table() { return document.querySelector('.nuLvTableWrap > table.nu-table, table#nuBrowseTable'); }
	function scroller(t) {
		for (var el = t && t.parentElement; el && el !== document.body; el = el.parentElement) {
			var o = getComputedStyle(el).overflowX;
			if (o === 'auto' || o === 'scroll') return el;
		}
		return null;
	}
	function key() {
		var q = new URLSearchParams(location.search);
		return 'nunext-hx:' + location.pathname + '|' + (q.get('p') || '') + '|' + (q.get('f') || '') + '|' + (q.get('view') || '');
	}
	var frozen = false;   // after a sort click: the place before it stays, whatever the browser scrolls while the page goes
	function save(w) { if (!frozen) nuStore.session.set(key(), String(Math.round(w.scrollLeft))); }
	function restore() {
		var t = table(), w = scroller(t);
		if (!w) return;
		if (bound !== w) {
			bound = w;
			w.addEventListener('scroll', function () {
				if (frame) return;
				frame = requestAnimationFrame(function () { frame = 0; save(w); });
			}, {passive: true});
		}
		if (w.scrollWidth <= w.clientWidth + 1) return;
		var x = parseInt(nuStore.session.get(key(), '0'), 10) || 0;
		if (x > 0) w.scrollLeft = x;
		var th = t.querySelector('thead th[aria-sort]'), sorted = nuStore.session.get('nunext-hx-sort', '') === key();
		nuStore.session.remove('nunext-hx-sort');
		if (sorted && th && th.cellIndex > 0) {
			var first = t.querySelector('thead th'), wr = w.getBoundingClientRect(), r = th.getBoundingClientRect();
			var fixed = first && getComputedStyle(first).position === 'sticky' ? first.getBoundingClientRect().width : 0;
			var left = r.left - wr.left + w.scrollLeft, right = left + r.width;
			// only a column that is wholly out of sight: a title the person just clicked is mostly in view – moving the list then
			// shifted the first column away on every sort
			if (right <= w.scrollLeft + fixed) w.scrollLeft = Math.max(0, left - fixed);
			else if (left >= w.scrollLeft + w.clientWidth) w.scrollLeft = right - w.clientWidth;
		}
		save(w);
	}
	// a click on a column title = a sort: only then the sorted column is brought into view
	// the browser scrolls a title link that is partly hidden into view when it gets the focus on mousedown – the place before that
	// is the one to keep, else every sort moved the list a little further
	var before = null;
	document.addEventListener('pointerdown', function (e) {
		var t = table(), w = t && scroller(t);
		before = w && t.tHead && t.tHead.contains(e.target) ? w.scrollLeft : null;
	}, true);
	document.addEventListener('click', function (e) {
		var t = table();
		if (!t || !t.tHead || !t.tHead.contains(e.target)) return;
		nuStore.session.set('nunext-hx-sort', key());
		var w = scroller(t);
		if (w && before !== null) { nuStore.session.set(key(), String(Math.round(before))); frozen = true; }
		before = null;
	}, true);
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', restore); else restore();
	window.addEventListener('load', restore);   // widths may change when fonts / scripts finish – the saved place again
	document.addEventListener('nu:listrefresh', function () { bound = null; frozen = false; restore(); });
	window.nuListHScrollRestore = restore;
})();

/* View mode of records (assets/js/nuview.js): the records of the list shown last, in its order, so ← / → in the view step through
 * them. Form lists: rows tr.nuBrowseRow[data-nu-primary-key]; system lists: rows tr[data-href]. Kept per browser tab. */
(function () {
	'use strict';
	function keyOf(u) {
		var q = u.searchParams, p = q.get('p') || '';
		return p === 'form' ? 'form|' + (q.get('f') || '') + '|' + (q.get('r') || '') : p + '|' + (q.get('id') || q.get('r') || '');
	}
	function remember() {
		var items = [], b = document.body, N = window.nuNext || {};
		var form = b && b.dataset.nuPage === 'form' && b.dataset.nuMode === 'browse' && N.form ? String(N.form.id || '') : '';
		if (/[?&](iframe|lookup|print)=/.test(location.search)) return;
		if (form) {
			document.querySelectorAll('#nuBrowseTable tr.nuBrowseRow[data-nu-primary-key]').forEach(function (tr) {
				var u = new URL(location.href);
				u.search = '';
				u.searchParams.set('p', 'form'); u.searchParams.set('f', form); u.searchParams.set('r', tr.getAttribute('data-nu-primary-key'));
				items.push({k: keyOf(u), u: u.toString()});
			});
		} else {
			document.querySelectorAll('.nuLv table.nu-table tbody tr[data-href]').forEach(function (tr) {
				try { var u = new URL(tr.getAttribute('data-href'), location.href); items.push({k: keyOf(u), u: u.toString()}); } catch (e) { /* not a link */ }
			});
		}
		if (items.length < 2) return;
		try { sessionStorage.setItem('nunext-rv-list', JSON.stringify({items: items.slice(0, 500)})); } catch (e) { /* no storage: no stepping */ }
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', remember); else remember();
	document.addEventListener('nu:listrefresh', remember);
})();

/* A form that left by itself right after opening (dev/src/nuruntime/369-left-early.js wrote nunext-left-early in this tab): shown on
 * the next page to those who may design that form – which function sent the browser on, from where, the script errors so far, and a
 * link that opens the form without its code. Not on the same form again; "Not for this form" keeps it quiet (localStorage). */
(function () {
	'use strict';
	var KEY = 'nunext-left-early', OFF = 'nunext-left-early-off', d;
	try { d = JSON.parse(sessionStorage.getItem(KEY) || 'null'); sessionStorage.removeItem(KEY); } catch (e) { return; }
	if (!d || !d.form || !d.m || Date.now() - (d.at || 0) > 60000) return;
	// the person reloaded the page or went back / forward: the browser left the form, not its code
	try {
		var nav = performance.getEntriesByType('navigation')[0];
		if (nav && (nav.type === 'reload' || nav.type === 'back_forward')) return;
	} catch (e) { /* expected: an old browser without navigation timing */ }
	var off = nuStore.get(OFF, '').split(',');
	if (off.indexOf(d.form) >= 0) return;
	var show = function () {
		var here = document.body.getAttribute('data-nu-form') || '';
		if (here === d.form) return;
		var el = NuUtil.el, m = d.m;
		var last = d.calls[d.calls.length - 1] || {};
		var box = el('div', {class: 'alert alert-warning alert-dismissible nuLeftEarly', role: 'alert', id: 'nuLeftEarly'}, [
			el('div', 'fw-semibold', m.title),
			el('div', 'small mb-1', m.text.replace('%s', d.name).replace('%d', String(d.ms))),
			el('details', 'small', [
				el('summary', '', m.call + ' ' + last.what + (last.args ? '(' + last.args + ')' : '') + (last.url ? ' → ' + last.url : '')),
				el('div', 'mt-1 fw-semibold', m.stack),
				el('pre', 'nuLeftEarlyPre', d.calls.map(function (c) {
					return c.what + (c.args ? '(' + c.args + ')' : '') + (c.url ? ' → ' + c.url : '') + '  [' + c.ms + ' ms]\n' + (c.stack || '');
				}).join('\n\n')),
				el('div', 'mt-1 fw-semibold', m.errors),
				el('pre', 'nuLeftEarlyPre', d.errors.length ? d.errors.join('\n') : m.none)
			]),
			el('div', 'd-flex flex-wrap gap-2 mt-2', [
				el('a', {class: 'btn btn-sm btn-warning', href: d.safe, id: 'nuLeftEarlySafe'}, [el('i', 'bi bi-shield-check me-1'), m.safe]),
				el('button', {type: 'button', class: 'btn btn-sm btn-outline-secondary', id: 'nuLeftEarlyOff', onclick: function () {
					off.push(d.form); nuStore.set(OFF, off.filter(Boolean).slice(-50).join(',')); box.remove();
				}}, m.off)
			]),
			el('button', {type: 'button', class: 'btn-close', 'aria-label': m.close, onclick: function () { box.remove(); }})
		]);
		var main = document.getElementById('main') || document.body;
		main.insertBefore(box, main.firstChild);
	};
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', show); else show();
})();

// Searchable lists drawn in <body> (Tom Select, dropdownParent 'body'): without room below the field they open above it – near the lower
// edge of the window, e.g. in the design panel, the list was cut off. Anchored with a transform, so it stays put while typing shortens it.
(function () {
	'use strict';
	function patch() {
		var TS = window.TomSelect;
		if (!TS || !TS.prototype || TS.prototype.nuPlaced) return;
		var orig = TS.prototype.positionDropdown;
		TS.prototype.nuPlaced = true;
		TS.prototype.positionDropdown = function () {
			var d = this.dropdown, r;
			orig.apply(this, arguments);
			if (this.settings.dropdownParent !== 'body') return;
			d.style.transform = '';
			r = this.control.getBoundingClientRect();
			var h = d.offsetHeight, below = window.innerHeight - r.bottom;
			if (h && h + 4 > below && r.top > below) {
				d.style.top = (r.top + window.scrollY - 4) + 'px';
				d.style.transform = 'translateY(-100%)';
			}
		};
	}
	patch();
	document.addEventListener('DOMContentLoaded', patch);
	window.addEventListener('load', patch);
})();
