/* nuFiles – file manager page for nuBuilder Next. Vanilla JavaScript + Bootstrap 5 + CodeMirror 5 (all shipped with nuBuilder Next).
 * Every name from the server is put into the page with textContent / attributes – never as HTML. */
(function () {
	'use strict';

	var boot = JSON.parse(document.getElementById('nufBoot').textContent || '{}');
	var S = boot.strings || {};
	var $ = function (id) { return document.getElementById(id); };
	var TEXT_EXT = ['txt', 'md', 'csv', 'tsv', 'log', 'json', 'xml', 'html', 'htm', 'css', 'scss', 'less', 'js', 'mjs', 'ts', 'php', 'phtml', 'inc', 'sql', 'ini',
		'conf', 'cfg', 'yml', 'yaml', 'env', 'htaccess', 'sh', 'py', 'rb', 'pl', 'java', 'c', 'h', 'cpp', 'cs', 'go', 'vue', 'svg', 'tpl', 'twig', 'bat', 'ps1',
		'properties', 'gitignore', 'lock', 'dist', 'example', 'sample', 'editorconfig', 'map'];
	var IMG_EXT = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp', 'avif', 'ico'];
	var VIDEO_EXT = ['mp4', 'webm', 'ogv', 'mov', 'm4v'];
	var AUDIO_EXT = ['mp3', 'ogg', 'oga', 'wav', 'm4a', 'flac', 'aac', 'opus'];

	var state = {
		view: 'files',          // files | search | trash | log
		share: null,            // share object of boot.shares
		path: '',
		items: [],
		sel: new Set(),
		sort: {key: 'name', dir: 1},
		query: '',
		listing: null,
		seq: 0,                 // number of the last listing / search asked for: only its answer counts
		shown: null             // place the items belong to ('' while another one is loading)
	};

	// ================================================================== small helpers

	function t(key) {
		var s = Object.prototype.hasOwnProperty.call(S, key) ? S[key] : key;
		for (var i = 1; i < arguments.length; i++) s = s.split('%' + i).join(String(arguments[i]));
		return s;
	}

	function el(tag, attrs, children) {
		var e = document.createElement(tag);
		if (attrs) Object.keys(attrs).forEach(function (k) {
			var v = attrs[k];
			if (v === null || v === undefined || v === false) return;
			if (k === 'text') e.textContent = v;
			else if (k === 'class') e.className = v;
			else if (k.slice(0, 2) === 'on') e.addEventListener(k.slice(2), v);
			else e.setAttribute(k, v === true ? '' : v);
		});
		(children || []).forEach(function (c) { if (c !== null && c !== undefined) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
		return e;
	}

	function icon(name) { return el('i', {'class': 'bi bi-' + name, 'aria-hidden': 'true'}); }

	function size(n) {
		if (n === null || n === undefined) return '';
		if (n < 1024) return n + ' B';
		var u = ['KB', 'MB', 'GB', 'TB'], i = -1;
		do { n /= 1024; i++; } while (n >= 1024 && i < u.length - 1);
		return n.toFixed(n < 10 ? 1 : 0) + ' ' + u[i];
	}

	var dateFmt = (function () {
		try { return new Intl.DateTimeFormat(boot.lang || undefined, {dateStyle: 'medium', timeStyle: 'short'}); } catch (e) { return null; }
	}());
	function when(ts) {
		if (!ts) return '';
		var d = new Date(ts * 1000);
		return dateFmt ? dateFmt.format(d) : d.toLocaleString();
	}

	function ext(name) {
		var i = name.lastIndexOf('.');
		return i > 0 ? name.slice(i + 1).toLowerCase() : (name.charAt(0) === '.' ? name.slice(1).toLowerCase() : '');
	}

	function join(a, b) { return a ? (b ? a + '/' + b : a) : b; }
	function parent(p) { var i = p.lastIndexOf('/'); return i < 0 ? '' : p.slice(0, i); }
	function base(p) { var i = p.lastIndexOf('/'); return i < 0 ? p : p.slice(i + 1); }

	function can(right, share) {
		share = share || state.share;
		return !!share && share.rights.indexOf(right) >= 0 && !boot.readonly;
	}

	function fileIcon(it) {
		if (it.type === 'dir') return it.link ? 'folder-symlink-fill' : 'folder-fill';
		if (it.outside) return 'link-45deg';
		var e = it.ext || ext(it.name);
		if (IMG_EXT.indexOf(e) >= 0 || e === 'svg') return 'file-earmark-image';
		if (e === 'pdf') return 'file-earmark-pdf';
		if (['zip', 'gz', 'tgz', 'tar', '7z', 'rar', 'bz2', 'xz'].indexOf(e) >= 0) return 'file-earmark-zip';
		if (VIDEO_EXT.indexOf(e) >= 0) return 'file-earmark-play';
		if (AUDIO_EXT.indexOf(e) >= 0) return 'file-earmark-music';
		if (['xls', 'xlsx', 'ods', 'csv', 'tsv'].indexOf(e) >= 0) return 'file-earmark-spreadsheet';
		if (['doc', 'docx', 'odt', 'rtf'].indexOf(e) >= 0) return 'file-earmark-word';
		if (['ppt', 'pptx', 'odp'].indexOf(e) >= 0) return 'file-earmark-slides';
		if (['php', 'js', 'mjs', 'ts', 'css', 'scss', 'less', 'html', 'htm', 'json', 'xml', 'sql', 'sh', 'py', 'vue', 'twig', 'tpl', 'phtml', 'inc'].indexOf(e) >= 0) return 'file-earmark-code';
		if (TEXT_EXT.indexOf(e) >= 0) return 'file-earmark-text';
		return 'file-earmark';
	}

	function kind(name) {
		var e = ext(name);
		if (IMG_EXT.indexOf(e) >= 0) return 'image';
		if (e === 'pdf') return 'pdf';
		if (VIDEO_EXT.indexOf(e) >= 0) return 'video';
		if (AUDIO_EXT.indexOf(e) >= 0) return 'audio';
		if (e === 'zip') return 'zip';
		if (TEXT_EXT.indexOf(e) >= 0 || e === '') return 'text';
		return 'other';
	}

	// ================================================================== toasts and dialogs

	function toast(text, level) {
		var cls = {success: 'text-bg-success', danger: 'text-bg-danger', warning: 'text-bg-warning', info: 'text-bg-secondary'}[level || 'info'] || 'text-bg-secondary';
		var box = el('div', {'class': 'toast align-items-center border-0 ' + cls, role: level === 'danger' ? 'alert' : 'status'}, [
			el('div', {'class': 'd-flex'}, [el('div', {'class': 'toast-body', text: text}),
				el('button', {type: 'button', 'class': 'btn-close me-2 m-auto' + (level === 'warning' ? '' : ' btn-close-white'), 'data-bs-dismiss': 'toast', 'aria-label': t('close')})])
		]);
		$('nufToasts').appendChild(box);
		var tt = new bootstrap.Toast(box, {delay: level === 'danger' ? 8000 : 3500});
		box.addEventListener('hidden.bs.toast', function () { box.remove(); });
		tt.show();
	}

	/** Bootstrap ignores hide() while a modal is still fading in (a quick Enter): hide as soon as it is shown. */
	function hideModal(m, elId) {
		var node = $(elId);
		if (node.classList.contains('show') && !node.hasAttribute('data-nuf-showing')) { m.hide(); return; }
		node.addEventListener('shown.bs.modal', function f() { node.removeEventListener('shown.bs.modal', f); m.hide(); });
	}
	['nufDlg', 'nufPick', 'nufPreview', 'nufEditor'].forEach(function (id) {
		var node = $(id);
		node.addEventListener('show.bs.modal', function () { node.setAttribute('data-nuf-showing', '1'); });
		node.addEventListener('shown.bs.modal', function () { node.removeAttribute('data-nuf-showing'); });
	});

	// Back of the browser / phone closes the editor or the preview instead of leaving the File Manager: opening one adds a history
	// entry (same address), Back takes it away again; closing the dialogue with its own buttons removes that entry
	var back = {open: null, skip: false};
	function backPush(id) {
		back.open = id;
		try { history.pushState({nufModal: id}, '', window.location.href); } catch (e) { /* none */ }
	}
	['nufPreview', 'nufEditor'].forEach(function (id) {
		var node = $(id);
		node.addEventListener('shown.bs.modal', function () { if (!back.open) backPush(id); });
		node.addEventListener('hidden.bs.modal', function () {
			if (back.open !== id) return;
			back.open = null;
			if (history.state && history.state.nufModal === id) { back.skip = true; history.back(); }
		});
	});
	window.addEventListener('popstate', function () {
		if (back.skip) { back.skip = false; return; }
		var id = back.open;
		if (!id) return;
		back.open = null;                                   // its history entry is gone already
		if (id === 'nufEditor') closeEditor(function () { backPush(id); });   // kept open (unsaved changes): the entry again
		else if (previewModal) hideModal(previewModal, 'nufPreview');
	});

	var dlg = {modal: null, resolve: null, value: null};
	function dialog(opt) {
		// opt: {title, text, input (default value), buttons: [{label, value, cls}], validate(value) → error text|''}
		return new Promise(function (resolve) {
			if (!dlg.modal) dlg.modal = new bootstrap.Modal($('nufDlg'));
			dlg.resolve = resolve;
			dlg.value = null;
			dlg.validate = opt.validate || null;
			$('nufDlgTitle').textContent = opt.title || '';
			var txt = $('nufDlgText');
			txt.textContent = '';
			if (opt.node) txt.appendChild(opt.node); else txt.textContent = opt.text || '';
			var inp = $('nufDlgInput');
			inp.classList.toggle('d-none', opt.input === undefined);
			inp.classList.remove('is-invalid');
			inp.value = opt.input === undefined ? '' : opt.input;
			var foot = $('nufDlgFoot');
			foot.textContent = '';
			(opt.buttons || [{label: t('ok'), value: true, cls: 'btn-primary'}]).forEach(function (b, i, all) {
				var isSubmit = i === all.length - 1;
				foot.appendChild(el('button', {type: isSubmit ? 'submit' : 'button', 'class': 'btn ' + (b.cls || 'btn-secondary'), text: b.label,
					onclick: isSubmit ? null : function () { dlg.value = b.value; hideModal(dlg.modal, 'nufDlg'); }}));
				if (isSubmit) dlg.submitValue = b.value;
			});
			dlg.modal.show();
			if (opt.input !== undefined) {
				$('nufDlg').addEventListener('shown.bs.modal', function f() {
					$('nufDlg').removeEventListener('shown.bs.modal', f);
					inp.focus();
					var dot = inp.value.lastIndexOf('.');
					if (opt.selectStem && dot > 0) inp.setSelectionRange(0, dot); else inp.select();
				});
			}
		});
	}
	$('nufDlgForm').addEventListener('submit', function (e) {
		e.preventDefault();
		var inp = $('nufDlgInput');
		if (!inp.classList.contains('d-none')) {
			var err = dlg.validate ? dlg.validate(inp.value) : '';
			if (err) { $('nufDlgErr').textContent = err; inp.classList.add('is-invalid'); return; }
			dlg.value = dlg.submitValue === true ? inp.value : dlg.submitValue;
		} else {
			dlg.value = dlg.submitValue;
		}
		hideModal(dlg.modal, 'nufDlg');
	});
	$('nufDlg').addEventListener('hidden.bs.modal', function () {
		var r = dlg.resolve;
		dlg.resolve = null;
		if (r) r(dlg.value);
	});

	function prompt(title, value, selectStem) {
		return dialog({title: title, input: value || '', selectStem: selectStem, validate: function (v) { return v.trim() === '' ? t('err_name_empty') : ''; },
			buttons: [{label: t('cancel'), value: null}, {label: t('ok'), value: true, cls: 'btn-primary'}]}).then(function (v) { return v === null || v === undefined ? null : v.trim(); });
	}

	function confirmBox(title, text, okLabel, danger) {
		return dialog({title: title, text: text, buttons: [{label: t('cancel'), value: false}, {label: okLabel || t('ok'), value: true, cls: danger ? 'btn-danger' : 'btn-primary'}]})
			.then(function (v) { return v === true; });
	}

	// ================================================================== server calls

	function url(action, params) {
		var u = boot.base + (boot.base.indexOf('?') >= 0 ? '&' : '?') + 'action=' + encodeURIComponent(action);
		Object.keys(params || {}).forEach(function (k) {
			if (params[k] !== undefined && params[k] !== null) u += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
		});
		return u;
	}

	function ApiError(status, data) {
		this.status = status;
		this.data = data || {};
		this.key = this.data.error || 'err_server';
		this.message = this.data.message || t('unknown_error');
	}

	function call(action, params, post, extra) {
		var opts = {method: post ? 'POST' : 'GET'};
		var u;
		if (post) {
			var fd = new FormData();
			Object.keys(params || {}).forEach(function (k) {
				var v = params[k];
				if (v === undefined || v === null) return;
				if (v instanceof Blob) fd.append(k, v, k + '.bin'); else fd.append(k, typeof v === 'object' ? JSON.stringify(v) : String(v));
			});
			opts.body = fd;
			u = url(action);
		} else {
			u = url(action, params);
		}
		if (extra && extra.signal) opts.signal = extra.signal;
		return NuPage.fetch(u, opts).then(function (r) {
			return r.text().then(function (txt) {
				var d = null;
				try { d = JSON.parse(txt); } catch (e) { d = {error: 'err_server', message: t('unknown_error') + ' (HTTP ' + r.status + ')'}; }
				if (r.ok && d && d.ok) return d;
				if (d && d.error === 'csrf') d.message = d.message || t('unknown_error');
				throw new ApiError(r.status, d);
			});
		});
	}

	/** call() that handles the password confirmation (code shares) and asks to retry. */
	function api(action, params, post, extra) {
		return call(action, params, post, extra).catch(function (e) {
			if (e instanceof ApiError && e.key === 'err_reauth' && e.data.reauth) {
				return reauth(e.data.reauth).then(function (ok) {
					if (!ok) throw e;
					return api(action, params, post, extra);
				});
			}
			throw e;
		});
	}

	function fail(e) {
		if (e && e.name === 'AbortError') return;
		var msg = e instanceof ApiError ? e.message : (e && e.message) || t('unknown_error');
		toast(msg, 'danger');
		if (window.console && !(e instanceof ApiError)) window.console.error(e);
	}

	// password confirmation in a small window (core page ?p=reauth); the window tells us when it is done (assets/reauth.js)
	var reauthWait = null;
	function reauth(href) {
		if (reauthWait) return reauthWait;
		reauthWait = new Promise(function (resolve) {
			var done = false;
			function finish(ok) {
				if (done) return;
				done = true;
				window.removeEventListener('message', onMsg);
				resolve(ok);
				reauthWait = null;
			}
			function onMsg(ev) {
				if (ev.origin === window.location.origin && ev.data && ev.data.nufReauth) { finish(true); if (dlg.modal) hideModal(dlg.modal, 'nufDlg'); }
			}
			window.addEventListener('message', onMsg);
			var btn = el('button', {type: 'button', 'class': 'btn btn-primary mt-2', onclick: function () {
				var w = window.open(href, 'nufReauth', 'width=560,height=640');
				if (!w) window.location.href = href;
			}}, [icon('shield-lock'), ' ' + t('reauth_open')]);
			dialog({title: t('reauth_title'), node: el('div', {}, [el('p', {text: t('reauth_text')}), btn]),
				buttons: [{label: t('cancel'), value: false}, {label: t('retry'), value: true, cls: 'btn-outline-primary'}]})
				.then(function (v) { finish(v === true); });
		});
		return reauthWait;
	}

	// ================================================================== shares, navigation

	function shareById(id) { return (boot.shares || []).filter(function (s) { return s.id === id; })[0] || null; }

	function renderShares() {
		var nav = $('nufShares');
		nav.textContent = '';
		(boot.shares || []).forEach(function (s) {
			var a = el('a', {href: '#/' + encodeURIComponent(s.id) + '/', 'class': 'nav-link nuf-share' + (state.view === 'files' && state.share && state.share.id === s.id ? ' active' : ''),
				'data-share': s.id, title: s.root || s.label}, [
				icon(s.type === 'code' ? 'code-square' : 'folder2'), el('span', {'class': 'nuf-share-label', text: s.label}),
				s.type === 'code' ? el('span', {'class': 'badge bg-danger-subtle text-danger-emphasis ms-1', text: t('code_badge')}) : null,
				s.readonly || boot.readonly || s.rights.length === 1 ? el('i', {'class': 'bi bi-lock ms-1 small', title: t('readonly_badge')}) : null,
				!s.ok ? el('i', {'class': 'bi bi-exclamation-triangle text-warning ms-1', title: t('err_share_broken')}) : null
			]);
			nav.appendChild(a);
		});
		if (!(boot.shares || []).length) nav.appendChild(el('div', {'class': 'px-3 py-2 small text-body-secondary', text: t('no_shares')}));
		$('nufTrashBtn').classList.toggle('active', state.view === 'trash');
		$('nufLogBtn').classList.toggle('active', state.view === 'log');
	}

	function hashFor(share, path) {
		return '#/' + encodeURIComponent(share) + '/' + path.split('/').filter(Boolean).map(encodeURIComponent).join('/');
	}

	function readHash() {
		var h = window.location.hash.replace(/^#\/?/, '');
		if (h === 'trash') return {view: 'trash'};
		if (h === 'log') return {view: 'log'};
		var parts = h.split('/');
		var id = '';
		try { id = decodeURIComponent(parts.shift() || ''); } catch (e) { id = ''; }
		var path = parts.filter(Boolean).map(function (p) { try { return decodeURIComponent(p); } catch (e) { return p; } }).join('/');
		return {view: 'files', share: id, path: path};
	}

	function go(share, path) {
		var h = hashFor(share, path || '');
		if (window.location.hash === h) route(); else window.location.hash = h;
	}

	function route() {
		var r = readHash();
		if (r.view === 'trash') return showTrash();
		if (r.view === 'log') return boot.features.log ? showLog() : go((boot.shares[0] || {}).id || '', '');
		var s = shareById(r.share) || (boot.shares || [])[0] || null;
		if (!s) { state.share = null; renderShares(); message(t('no_shares')); toolbar(); return; }
		if (s.id !== r.share) { go(s.id, ''); return; }
		state.view = 'files';
		state.share = s;
		state.path = r.path;
		state.query = '';
		$('nufSearch').value = '';
		load();
	}
	window.addEventListener('hashchange', route);
	// a link to the place already in the address (share in the side bar, breadcrumb during a search): no hashchange – load again
	document.addEventListener('click', function (e) {
		var a = e.target.closest('a[href^="#/"]');
		if (a && a.getAttribute('href') === window.location.hash && !e.ctrlKey && !e.metaKey) { e.preventDefault(); route(); }
	});

	function message(text) {
		var m = $('nufMsg');
		m.textContent = text || '';
		m.classList.toggle('d-none', !text);
	}

	// the path: a breadcrumb from 576 px (folders in between fold into "…" when it does not fit), on phones ‹ parent + the folder's
	// name, which opens the whole path as a list
	function crumbs() {
		var ol = $('nufCrumbs'), ph = $('nufPhPath');
		ol.textContent = '';
		ph.textContent = '';
		var items = [];   // {label, href|null, icon}
		if (state.view === 'trash' || state.view === 'log') {
			items.push({label: t(state.view === 'trash' ? 'trash' : 'log'), href: null, icon: state.view === 'trash' ? 'trash3' : 'journal-text'});
			NuPage.setTitle(t('title') + ' – ' + items[0].label);
		} else if (state.share) {
			var parts = state.path ? state.path.split('/') : [], search = state.view === 'search';
			items.push({label: state.share.label, href: parts.length || search ? hashFor(state.share.id, '') : null, icon: state.share.type === 'code' ? 'code-square' : 'folder2'});
			parts.forEach(function (p, i) {
				var last = i === parts.length - 1 && !search;
				items.push({label: p, href: last ? null : hashFor(state.share.id, parts.slice(0, i + 1).join('/'))});
			});
			if (search) items.push({label: t('search_results', state.query), href: null, icon: 'search'});
			NuPage.setTitle(t('title') + ' – ' + state.share.label + (state.path ? '/' + state.path : ''));
		}
		if (!items.length) return;
		items.forEach(function (it, i) {
			var last = i === items.length - 1;
			var li = el('li', {'class': 'breadcrumb-item' + (last ? ' active' : ''), 'aria-current': last ? 'page' : null, 'data-i': String(i)});
			var kids = it.icon ? [icon(it.icon), ' ', it.label] : [it.label];
			li.appendChild(it.href ? el('a', {href: it.href, title: it.label}, kids) : el('span', {title: it.label}, kids));
			ol.appendChild(li);
		});
		ol._items = items;
		fitCrumbs();
		// phones
		var cur = items[items.length - 1], up = null;
		for (var j = items.length - 2; j >= 0; j--) if (items[j].href) { up = items[j]; break; }
		if (up) ph.appendChild(el('a', {'class': 'nuf-ph-up', href: up.href, title: t('up') + ': ' + up.label, 'aria-label': t('up') + ': ' + up.label},
			[icon('chevron-left'), el('span', {text: up.label})]));
		var dd = el('div', {'class': 'dropdown nuf-ph-cur'});
		var btn = el('button', {type: 'button', 'class': 'nuf-ph-title', 'data-bs-toggle': items.length > 1 ? 'dropdown' : null, 'aria-expanded': 'false',
			'aria-label': t('path') + ': ' + items.map(function (x) { return x.label; }).join(' / ')}, [
			cur.icon ? icon(cur.icon) : null, el('span', {text: cur.label}), items.length > 1 ? icon('chevron-down') : null]);
		if (items.length < 2) btn.disabled = true;
		dd.appendChild(btn);
		if (items.length > 1) {
			var ul = el('ul', {'class': 'dropdown-menu nuf-ph-menu'});
			items.forEach(function (it, i) {
				var kids = [el('span', {'class': 'nuf-ph-ind', 'aria-hidden': 'true'}, [icon(it.icon || (i === items.length - 1 ? 'folder2-open' : 'folder2'))]),
					el('span', {'class': 'nuf-ph-nm', text: it.label})];
				var a = it.href ? el('a', {'class': 'dropdown-item', href: it.href}, kids) : el('span', {'class': 'dropdown-item active', 'aria-current': 'page'}, kids);
				a.style.paddingLeft = (0.75 + Math.min(i, 8) * 0.7) + 'rem';
				ul.appendChild(el('li', {}, [a]));
			});
			dd.appendChild(ul);
		}
		ph.appendChild(dd);
	}

	// breadcrumb wider than the bar: hide folders after the first one and show "…" with them as a menu (the last two stay)
	function fitCrumbs() {
		var ol = $('nufCrumbs'), items = ol._items;
		if (!items) return;
		var old = ol.querySelector('.nuf-crumb-more');
		if (old && old.querySelector('.dropdown-menu.show')) return;   // a resize while the "…" menu is open keeps it
		if (old) old.remove();
		Array.prototype.forEach.call(ol.children, function (li) { li.hidden = false; });
		var lastLi = ol.lastElementChild;
		function tooWide() { return ol.scrollWidth > ol.clientWidth + 1 || lastLi.scrollWidth > lastLi.clientWidth + 1; }
		if (!ol.offsetParent || items.length < 4 || !tooWide()) return;
		var more = el('li', {'class': 'breadcrumb-item nuf-crumb-more dropdown'});
		var ul = el('ul', {'class': 'dropdown-menu'});
		more.appendChild(el('button',
			{type: 'button', 'class': 'btn btn-link btn-sm p-0 nuf-crumb-more-btn', 'data-bs-toggle': 'dropdown',
				'data-bs-popper-config': '{"strategy":"fixed"}', 'aria-expanded': 'false', 'aria-label': t('more_levels'), title: t('more_levels')},
			[icon('three-dots')]));
		more.appendChild(ul);
		ol.insertBefore(more, ol.children[1]);
		var lis = ol.querySelectorAll('li[data-i]');
		for (var i = 1; i < lis.length - 2; i++) {
			lis[i].hidden = true;
			var it = items[i];
			ul.appendChild(el('li', {}, [el('a', {'class': 'dropdown-item', href: it.href}, [icon('folder2'), ' ', it.label])]));
			if (!tooWide()) break;
		}
	}
	var fitTimer = null;
	window.addEventListener('resize', function () { clearTimeout(fitTimer); fitTimer = setTimeout(fitCrumbs, 120); });

	function toolbar() {
		var files = state.view === 'files' || state.view === 'search';
		$('nufTools').classList.toggle('d-none', !files || !state.share);
		$('nufSearchForm').classList.toggle('d-none', !files || !state.share);
		var grid = files && state.layout === 'grid';
		$('nufTable').classList.toggle('d-none', !files || grid);
		$('nufGrid').classList.toggle('d-none', !grid);
		$('nufGridBar').classList.toggle('d-none', !grid || !state.share);
		$('nufLayoutBtn').classList.toggle('d-none', !files);
		$('nufColToggle').classList.toggle('nuf-off', grid);
		$('nufTable2').classList.toggle('d-none', files);
		$('nufRoBadge').classList.toggle('d-none', !(boot.readonly || (state.share && state.share.rights.length === 1)));
		// phones: a selection swaps the toolbar – the buttons for the selection plus "× n" to clear it; without one only Upload / New … (CSS)
		$('nufApp').classList.toggle('nuf-has-sel', state.sel.size > 0);
		$('nufSelCount').textContent = String(state.sel.size);
		if (!state.share) return;
		var nsel = state.sel.size;
		document.querySelectorAll('#nufTools [data-need]').forEach(function (b) {
			var need = b.getAttribute('data-need').split('|');
			var ok = need.some(function (r) { return r === 'view' ? !!state.share : can(r); });
			if (b.id === 'nufCopyBtn') ok = (boot.shares || []).some(function (s) { return can(s.id === state.share.id ? 'copy' : 'upload', s); });
			b.classList.toggle('d-none', !ok);
		});
		document.querySelectorAll('#nufTools [data-sel]').forEach(function (b) { b.disabled = nsel === 0; });
		$('nufMkdirBtn').disabled = state.view === 'search';
		$('nufNewFileBtn').disabled = state.view === 'search';
		$('nufUploadBtn').disabled = state.view === 'search';
	}

	// ================================================================== the list

	/** Nothing of the last place is left while the next one loads: no row, no tile, no selection a button could still use. */
	function clearList() {
		state.sel.clear();
		state.items = [];
		state.listing = null;
		state.shown = null;
		$('nufRows').textContent = '';
		$('nufGrid').textContent = '';
	}

	function load(keepSel) {
		if (!state.share) return Promise.resolve();
		var share = state.share, path = state.path, seq = ++state.seq, place = share.id + ':' + path;
		if (!keepSel || state.view !== 'files' || state.shown !== place) clearList();
		state.view = 'files';
		renderShares();
		crumbs();
		toolbar();
		status();
		message(t('loading'));
		$('nufRows').textContent = '';
		return api('list', {share: share.id, path: path}).then(function (d) {
			if (seq !== state.seq) return;
			state.path = d.path;
			state.items = d.items;
			state.listing = d;
			state.shown = share.id + ':' + d.path;
			var names = new Set(d.items.map(function (i) { return i.name; }));
			state.sel.forEach(function (n) { if (!names.has(n)) state.sel.delete(n); });
			render();
		}).catch(function (e) {
			if (seq !== state.seq) return;
			clearList();
			message(e.message || t('unknown_error'));
			if (e instanceof ApiError && (e.key === 'err_not_found' || e.key === 'err_not_folder') && path !== '') { toast(e.message, 'warning'); go(share.id, parent(path)); return; }
			if (!(e instanceof ApiError)) fail(e);
			toolbar();
		});
	}

	function sorted(items) {
		var k = state.sort.key, dir = state.sort.dir;
		var coll = typeof Intl !== 'undefined' ? new Intl.Collator(boot.lang || undefined, {numeric: true, sensitivity: 'base'}) : null;
		return items.slice().sort(function (a, b) {
			if (a.type !== b.type && state.view === 'files') return a.type === 'dir' ? -1 : 1;
			var r = 0;
			if (k === 'size') r = (a.size || 0) - (b.size || 0);
			else if (k === 'mtime') r = (a.mtime || 0) - (b.mtime || 0);
			if (r === 0) r = coll ? coll.compare(a.name, b.name) : (a.name < b.name ? -1 : a.name > b.name ? 1 : 0);
			return r * dir;
		});
	}

	function keyOf(it) { return state.view === 'search' ? join(it.dir, it.name) : it.name; }
	function pathOf(it) { return state.view === 'search' ? join(it.dir, it.name) : join(state.path, it.name); }

	function render() {
		toolbar();
		crumbs();
		var tb = $('nufRows'), gridOn = state.layout === 'grid';
		tb.textContent = '';
		$('nufGrid').textContent = '';
		var items = sorted(state.items);
		message(items.length ? '' : (state.view === 'search' ? t('no_results') : t('empty_folder')));
		if (gridOn) {
			var gf = document.createDocumentFragment();
			if (state.view === 'files' && state.path !== '') {
				gf.appendChild(el('a', {'class': 'nuf-tile nuf-tile-up', href: hashFor(state.share.id, parent(state.path)), title: t('up')}, [
					el('div', {'class': 'nuf-thumb'}, [icon('arrow-90deg-up')]), el('div', {'class': 'nuf-tname', text: '..'})]));
			}
			items.forEach(function (it) { gf.appendChild(tile(it)); });
			$('nufGrid').appendChild(gf);
		} else if (state.view === 'files' && state.path !== '') {
			tb.appendChild(el('tr', {'class': 'nuf-up', ondblclick: function () { go(state.share.id, parent(state.path)); }}, [
				el('td'), el('td', {colspan: '4'}, [el('a', {href: hashFor(state.share.id, parent(state.path)), 'class': 'nuf-name'}, [icon('arrow-90deg-up'), ' ..'])])
			]));
		}
		if (!gridOn) {
			var frag = document.createDocumentFragment();
			items.forEach(function (it) { frag.appendChild(row(it)); });
			tb.appendChild(frag);
		}
		document.querySelectorAll('.nuf-sort').forEach(function (b) {
			b.classList.toggle('nuf-sorted', b.getAttribute('data-sort') === state.sort.key);
			b.setAttribute('data-dir', state.sort.dir > 0 ? 'asc' : 'desc');
		});
		status();
	}

	function row(it) {
		var key = keyOf(it);
		var p = pathOf(it);
		var chk = el('input', {type: 'checkbox', 'class': 'form-check-input', 'aria-label': it.name, checked: state.sel.has(key) ? true : null});
		chk.addEventListener('change', function () { if (chk.checked) state.sel.add(key); else state.sel.delete(key); tr.classList.toggle('table-active', chk.checked); status(); toolbar(); });
		var nameLink = el('a', {href: it.type === 'dir' ? hashFor(state.share.id, p) : '#', 'class': 'nuf-name', title: it.outside ? t('link_outside') : it.name}, [
			el('i', {'class': 'bi bi-' + fileIcon(it) + (it.type === 'dir' ? ' nuf-ico-dir' : ''), 'aria-hidden': 'true'}), el('span', {text: it.name})]);
		if (it.type !== 'dir') nameLink.addEventListener('click', function (e) { e.preventDefault(); open(it, p); });
		var nameCell = el('td', {'class': 'nuf-c-name'}, [nameLink]);
		if (it.link) nameCell.appendChild(el('i', {'class': 'bi bi-link-45deg ms-1 text-body-secondary', title: it.outside ? t('link_outside') : 'symlink'}));
		if (state.view === 'search') nameCell.appendChild(el('div', {'class': 'small text-body-secondary text-truncate', text: '/' + it.dir}));
		var tr = el('tr', {'class': state.sel.has(key) ? 'table-active' : null, 'data-key': key}, [
			el('td', {'class': 'nuf-c-check'}, [chk]),
			nameCell,
			el('td', {'class': 'nuf-c-size text-end text-nowrap', text: it.type === 'dir' ? '' : size(it.size)}),
			el('td', {'class': 'nuf-c-time text-nowrap', text: when(it.mtime)}),
			el('td', {'class': 'nuf-c-act text-end'}, [menu(it, p)])
		]);
		tr.addEventListener('dblclick', function (e) {
			if (e.target.closest('input, button, a, .dropdown-menu')) return;
			if (it.type === 'dir') go(state.share.id, p); else open(it, p);
		});
		// right-click (mouse / desktop): the row's ⋮ menu opens at the pointer; the row becomes the selection unless it is part of it
		tr.addEventListener('contextmenu', function (e) {
			if (e.target.closest('.dropdown-menu, input[type=text]') || !window.matchMedia('(any-pointer: fine)').matches) return;
			e.preventDefault();
			if (!state.sel.has(key)) {
				state.sel.clear();
				document.querySelectorAll('#nufRows tr.table-active').forEach(function (r) { r.classList.remove('table-active'); var c = r.querySelector('input'); if (c) c.checked = false; });
				chk.checked = true; state.sel.add(key); tr.classList.add('table-active');
				status(); toolbar();
			}
			openMenuAt(tr.querySelector('.nuf-more'), e.clientX, e.clientY);
		});
		tr.addEventListener('click', function (e) {
			if (e.target.closest('input, button, a, .dropdown-menu')) return;
			// a click next to the checkbox (its cell), or a tap while files are ticked on a touch screen, ticks / unticks this row only –
			// it used to replace the selection, so a near miss of the 4th checkbox unticked the other three
			if (e.ctrlKey || e.metaKey || e.target.closest('.nuf-c-check') || addTap()) {
				chk.checked = !chk.checked;
			} else {
				state.sel.clear();
				document.querySelectorAll('#nufRows tr.table-active').forEach(function (r) { r.classList.remove('table-active'); var c = r.querySelector('input'); if (c) c.checked = false; });
				chk.checked = true;
			}
			if (chk.checked) state.sel.add(key); else state.sel.delete(key);
			tr.classList.toggle('table-active', chk.checked);
			status(); toolbar();
		});
		return tr;
	}

	/** Touch screen (no mouse) with files ticked: a tap adds to / takes from the selection, as in a phone's own file app. */
	function addTap() { return state.sel.size > 0 && !window.matchMedia('(any-pointer: fine)').matches; }

	/** Pictures the grid view shows: a server thumbnail (GD) or, for SVG, the file itself. */
	function thumbable(it) {
		if (it.type === 'dir' || it.outside || !boot.features) return false;
		var e = it.ext || ext(it.name);
		if (e === 'svg') return (it.size || 0) <= 1048576;
		return !!boot.features.thumbs && ['png', 'jpg', 'jpeg', 'gif', 'webp'].indexOf(e) >= 0 && (it.size || 0) > 0;
	}

	/** One tile of the grid view – same selection, double click, right-click and ⋮ menu as a row of the list. */
	function tile(it) {
		var key = keyOf(it), p = pathOf(it);
		var chk = el('input', {type: 'checkbox', 'class': 'form-check-input nuf-tcheck', 'aria-label': it.name, checked: state.sel.has(key) ? true : null});
		var ico = icon(fileIcon(it));
		if (it.type === 'dir') ico.classList.add('nuf-ico-dir');
		var box = el('div', {'class': 'nuf-thumb'}, [ico]);
		if (thumbable(it)) {
			var img = el('img', {alt: '', loading: 'lazy', decoding: 'async', draggable: 'false', src: url('thumb', {share: state.share.id, path: p, v: (it.mtime || 0) + '-' + (it.size || 0)})});
			img.addEventListener('load', function () { box.classList.add('nuf-thumb-img'); });
			img.addEventListener('error', function () { img.remove(); });
			box.appendChild(img);
		}
		var name = el('a', {href: it.type === 'dir' ? hashFor(state.share.id, p) : '#', 'class': 'nuf-tname', title: it.outside ? t('link_outside') : it.name, text: it.name});
		if (it.type !== 'dir') name.addEventListener('click', function (e) { e.preventDefault(); if (!e.ctrlKey && !e.metaKey) open(it, p); });
		var sub = state.view === 'search' ? '/' + it.dir : (it.type === 'dir' ? when(it.mtime) : size(it.size));
		var div = el('div', {'class': 'nuf-tile' + (state.sel.has(key) ? ' nuf-sel' : ''), 'data-key': key}, [
			chk, el('div', {'class': 'nuf-tmenu'}, [menu(it, p)]), box, name, el('div', {'class': 'nuf-tsub', text: sub, title: when(it.mtime)})
		]);
		function clearOthers() {
			state.sel.clear();
			document.querySelectorAll('#nufGrid .nuf-tile.nuf-sel').forEach(function (x) { x.classList.remove('nuf-sel'); var c = x.querySelector('.nuf-tcheck'); if (c) c.checked = false; });
		}
		function apply() {
			if (chk.checked) state.sel.add(key); else state.sel.delete(key);
			div.classList.toggle('nuf-sel', chk.checked);
			status(); toolbar();
		}
		chk.addEventListener('change', apply);
		div.addEventListener('dblclick', function (e) {
			if (e.target.closest('input, button, a, .dropdown-menu')) return;
			if (it.type === 'dir') go(state.share.id, p); else open(it, p);
		});
		div.addEventListener('contextmenu', function (e) {
			if (e.target.closest('.dropdown-menu') || !window.matchMedia('(any-pointer: fine)').matches) return;
			e.preventDefault();
			if (!state.sel.has(key)) { clearOthers(); chk.checked = true; apply(); }
			openMenuAt(div.querySelector('.nuf-more'), e.clientX, e.clientY);
		});
		div.addEventListener('click', function (e) {
			if (e.target.closest('input, button, a, .dropdown-menu')) return;
			if (e.ctrlKey || e.metaKey || addTap()) chk.checked = !chk.checked;
			else { clearOthers(); chk.checked = true; }
			apply();
		});
		return div;
	}

	/** Opens the ⋮ dropdown of a row at the mouse (a Bootstrap dropdown with a virtual reference); afterwards the ⋮ button works as before. */
	function openMenuAt(btn, x, y) {
		if (!btn) return;
		document.querySelectorAll('#nufView .dropdown-menu.show').forEach(function (m) { var b = m.parentNode.querySelector('.nuf-more'); var d = b && bootstrap.Dropdown.getInstance(b); if (d) d.hide(); });
		var old = bootstrap.Dropdown.getInstance(btn);
		if (old) old.dispose();
		var dd = new bootstrap.Dropdown(btn, {
			reference: {getBoundingClientRect: function () { return new DOMRect(x, y, 0, 0); }},
			popperConfig: function (cfg) { return Object.assign({}, cfg, {strategy: 'fixed', placement: 'bottom-start'}); }
		});
		btn.addEventListener('hidden.bs.dropdown', function done() { btn.removeEventListener('hidden.bs.dropdown', done); dd.dispose(); }, {once: true});
		dd.show();
		var first = btn.parentNode.querySelector('.dropdown-menu .dropdown-item');
		if (first) first.focus();
	}

	function menu(it, p) {
		var items = [];
		function add(label, ico, fn, cls) {
			items.push(el('li', {}, [el('button', {type: 'button', 'class': 'dropdown-item' + (cls ? ' ' + cls : ''), onclick: fn}, [icon(ico), ' ' + label])]));
		}
		var k = kind(it.name);
		if (it.type === 'dir') add(t('open'), 'folder2-open', function () { go(state.share.id, p); });
		else if (k === 'text') add(can('edit') ? t('edit') : t('open'), can('edit') ? 'pencil-square' : 'eye', function () { open(it, p); });
		else if (['image', 'pdf', 'video', 'audio'].indexOf(k) >= 0) add(t('preview'), 'eye', function () { preview(p); });
		if (it.type === 'dir') add(t('download_zip'), 'file-earmark-zip', function () { download([p]); });
		else add(t('download'), 'download', function () { download([p]); });
		if (it.type !== 'dir' && k === 'zip' && can('zip') && boot.features.zip) add(t('unzip'), 'box-arrow-up', function () { unzip(p); });
		if (can('rename')) add(t('rename'), 'input-cursor-text', function () { rename(it, p); });
		items.push(el('li', {}, [el('hr', {'class': 'dropdown-divider'})]));
		add(t('copy'), 'copy', function () { transfer([p], true); });
		if (can('rename') || can('delete')) add(t('move'), 'arrow-right-square', function () { transfer([p], false); });
		add(t('info'), 'info-circle', function () { info(p); });
		if (boot.features.chmod && !boot.readonly && !state.share.readonly) add(t('chmod'), 'shield-lock', function () { chmodDlg(it, p); });   // globeadmin
		if (can('delete')) { items.push(el('li', {}, [el('hr', {'class': 'dropdown-divider'})])); add(t('delete'), 'trash3', function () { remove([p]); }, 'text-danger'); }
		return el('div', {'class': 'dropdown'}, [
			el('button',
				{type: 'button', 'class': 'btn btn-sm btn-link text-body nuf-more', 'data-bs-toggle': 'dropdown', 'aria-expanded': 'false',
					'aria-label': t('actions'), 'data-bs-popper-config': '{"strategy":"fixed"}'},
				[icon('three-dots-vertical')]),
			el('ul', {'class': 'dropdown-menu dropdown-menu-end'}, items)
		]);
	}

	function status() {
		var l = $('nufStatusLeft'), r = $('nufStatusRight');
		if (state.view === 'trash' || state.view === 'log') { l.textContent = ''; r.textContent = ''; return; }
		var dirs = 0, files = 0, bytes = 0;
		state.items.forEach(function (i) { if (i.type === 'dir') dirs++; else { files++; bytes += i.size || 0; } });
		var txt = t('count_line', dirs, files, size(bytes));
		if (state.sel.size) txt += ' · ' + t('selected_n', state.sel.size);
		if (state.listing && state.listing.truncated) txt += ' · ' + t('entries_truncated', state.items.length);
		if (state.view === 'search' && state.listing && state.listing.partial) txt += ' · ' + t('partial_results');
		l.textContent = txt;
		r.textContent = state.view === 'files' && state.listing && state.listing.free ? t('free_space', size(state.listing.free)) : '';
		var all = $('nufAll');
		all.checked = state.items.length > 0 && state.sel.size === state.items.length;
		all.indeterminate = state.sel.size > 0 && state.sel.size < state.items.length;
		$('nufAllG').checked = all.checked; $('nufAllG').indeterminate = all.indeterminate;
	}

	function selectedPaths() {
		return state.items.filter(function (i) { return state.sel.has(keyOf(i)); }).map(pathOf);
	}

	$('nufAll').addEventListener('change', function () {
		var on = this.checked;
		state.sel.clear();
		if (on) state.items.forEach(function (i) { state.sel.add(keyOf(i)); });
		render();
	});

	$('nufSelClear').addEventListener('click', function () { state.sel.clear(); render(); });

	$('nufAllG').addEventListener('change', function () { $('nufAll').checked = this.checked; $('nufAll').dispatchEvent(new Event('change')); });

	// list or tiles – the button left of Refresh switches, remembered in this browser
	(function () {
		var b = $('nufLayoutBtn');
		function set(grid) {
			state.layout = grid ? 'grid' : 'list';
			$('nufApp').classList.toggle('nuf-layout-grid', grid);
			b.setAttribute('aria-pressed', grid ? 'true' : 'false');
			var lbl = t(grid ? 'view_list' : 'view_grid');
			b.title = lbl; b.setAttribute('aria-label', lbl);
		}
		try { set(localStorage.getItem('nufLayout') === 'grid'); } catch (e) { set(false); }
		b.addEventListener('click', function () {
			set(state.layout !== 'grid');
			try { localStorage.setItem('nufLayout', state.layout); } catch (e) { /* private mode */ }
			if (state.view === 'files' || state.view === 'search') render(); else toolbar();
		});
	})();

	document.querySelectorAll('.nuf-sort').forEach(function (b) {
		b.addEventListener('click', function () {
			var k = b.getAttribute('data-sort');
			if (state.sort.key === k) state.sort.dir = -state.sort.dir; else { state.sort.key = k; state.sort.dir = k === 'name' ? 1 : -1; }
			try { localStorage.setItem('nufSort', JSON.stringify(state.sort)); } catch (e) { /* private mode */ }
			if (state.view === 'files' || state.view === 'search') render();
		});
	});
	try { var savedSort = JSON.parse(localStorage.getItem('nufSort') || 'null'); if (savedSort && savedSort.key) state.sort = savedSort; } catch (e) { /* none */ }

	// ================================================================== search

	$('nufSearchForm').addEventListener('submit', function (e) {
		e.preventDefault();
		var q = $('nufSearch').value.trim();
		if (!q) { go(state.share.id, state.path); return; }
		var share = state.share, path = state.path, seq = ++state.seq;
		state.view = 'search';
		state.query = q;
		clearList();
		crumbs();
		toolbar();
		status();
		message(t('loading'));
		api('search', {share: share.id, path: path, q: q}).then(function (d) {
			if (seq !== state.seq) return;
			state.items = d.items;
			state.listing = d;
			render();
		}).catch(function (e) { if (seq !== state.seq) return; message(''); fail(e); });
	});
	$('nufSearch').addEventListener('search', function () { if (this.value === '' && state.view === 'search') go(state.share.id, state.path); });

	// ================================================================== actions

	/** More entries than one action takes: said before anything is asked. */
	function tooMany(paths) {
		var max = (boot.limits && boot.limits.paths) || 5000;
		if (paths.length <= max) return false;
		toast(t('err_too_many_sel', max), 'warning');
		return true;
	}

	/** Some entries went through, others did not: which ones, and why. */
	function partly(d) {
		if (!d.failed || !d.failed.length) return;
		var ul = el('ul', {'class': 'small mb-0 nuf-skipped'});
		d.failed.slice(0, 200).forEach(function (f) { ul.appendChild(el('li', {}, [el('code', {text: f.path}), ' – ' + f.message])); });
		if (d.failed.length > 200) ul.appendChild(el('li', {text: t('and_more', d.failed.length - 200)}));
		dialog({title: t('partly_failed', d.failed.length), node: ul});
	}

	function after(promise, okText) {
		// the selection is cleared afterwards: a later Delete must not hit what was just copied or moved
		return promise.then(function (d) { if (okText && d.done !== 0) toast(typeof okText === 'function' ? okText(d) : okText, 'success'); partly(d); return load().then(function () { return d; }); })
			.catch(function (e) { fail(e); load(true); });
	}

	// every action keeps the share and folder it was started in – the page may show another place when the answer to a question comes
	function mkdir() {
		var share = state.share, path = state.path;
		prompt(t('prompt_folder'), '').then(function (name) {
			if (!name) return;
			after(api('mkdir', {share: share.id, path: path, name: name}, true));
		});
	}

	function newFile() {
		var share = state.share, path = state.path;
		prompt(t('prompt_file'), '.txt', true).then(function (name) {
			if (!name) return;
			api('newfile', {share: share.id, path: path, name: name}, true).then(function (d) {
				return load(true).then(function () { editor(share, d.path); });
			}).catch(fail);
		});
	}

	function rename(it, p) {
		var share = state.share;
		prompt(t('prompt_rename'), it.name, it.type !== 'dir').then(function (name) {
			if (!name || name === it.name) return;
			after(api('rename', {share: share.id, path: p, name: name}, true));
		});
	}

	function remove(paths) {
		if (!paths.length) { toast(t('nothing_selected'), 'warning'); return; }
		if (tooMany(paths)) return;
		var share = state.share, trash = share.trash && boot.features.trash;
		// where the entries are, and every one of them: the folder in front of a name when they come from several (search results)
		var dir = parent(paths[0]);
		if (paths.some(function (p) { return parent(p) !== dir; })) dir = null;
		var list = el('ul', {'class': 'nuf-dellist', tabindex: paths.length > 6 ? '0' : null});
		paths.slice(0, 500).forEach(function (p) { list.appendChild(el('li', {text: dir === null ? p : base(p)})); });
		if (paths.length > 500) list.appendChild(el('li', {text: t('and_more', paths.length - 500)}));
		var node = el('div', {}, [
			el('p', {'class': 'mb-1'}, [t('in_place') + ' ', el('strong', {'class': 'text-break', text: share.label + ' / ' + (dir || '')})]),
			list, el('p', {'class': 'mb-0' + (trash ? '' : ' text-danger-emphasis fw-semibold'), text: t(trash ? 'confirm_delete_trash' : 'confirm_delete_final')})]);
		dialog({title: t('confirm_delete_n', paths.length), node: node, buttons: [{label: t('cancel'), value: false}, {label: t('delete'), value: true, cls: 'btn-danger'}]}).then(function (ok) {
			if (ok !== true) return;
			after(api('delete', {share: share.id, paths: paths, final: trash ? null : '1'}, true), function (d) { return t('deleted_n', d.done); });
		});
	}

	function transfer(paths, copy) {
		if (!paths.length) { toast(t('nothing_selected'), 'warning'); return; }
		if (tooMany(paths)) return;
		var from = state.share;
		pickFolder(copy ? t('copy') : t('move'), function (s) {
			if (s.id === from.id) return can(copy ? 'copy' : 'rename', s);
			return can('upload', s) && (copy || can('delete', from));
		}).then(function (target) {
			if (!target) return;
			after(api(copy ? 'copy' : 'move', {share: from.id, paths: paths, to_share: target.share.id, to_path: target.path}, true),
				function (d) { return t(copy ? 'copied_n' : 'moved_n', d.done); });
		});
	}

	function zip(paths) {
		if (!paths.length) { toast(t('nothing_selected'), 'warning'); return; }
		if (tooMany(paths)) return;
		var share = state.share, path = state.view === 'search' ? '' : state.path;
		var def = paths.length === 1 ? base(paths[0]).replace(/\.[^.]*$/, '') + '.zip' : (state.path ? base(state.path) : state.share.id) + '.zip';
		prompt(t('prompt_zip'), def, true).then(function (name) {
			if (!name) return;
			after(api('zip', {share: share.id, path: path, paths: paths, name: name}, true), function (d) { return t('zip_done', d.name); });
		});
	}

	function unzip(p, share) {
		api('unzip', {share: (share || state.share).id, path: p}, true).then(function (d) {
			toast(t('unzip_done', d.files, d.folder), 'success');
			if (d.skipped && d.skipped.length) {
				var ul = el('ul', {'class': 'small mb-0 nuf-skipped'});
				d.skipped.slice(0, 200).forEach(function (s) { ul.appendChild(el('li', {}, [el('code', {text: s.name}), ' – ' + t(s.reason)])); });
				dialog({title: t('files_skipped', d.skipped.length), node: ul});
			}
			return load(true);
		}).catch(function (e) { fail(e); load(true); });
	}

	function download(paths) {
		if (!paths.length) { toast(t('nothing_selected'), 'warning'); return; }
		if (tooMany(paths)) return;
		var share = state.share;
		var single = paths.length === 1 && state.items.some(function (i) { return pathOf(i) === paths[0] && i.type !== 'dir'; });
		// first a cheap call: it asks for the password confirmation if the share needs one (a plain link could not)
		api('info', {share: share.id, path: paths[0]}).then(function () {
			if (single) { window.location.href = url('download', {share: share.id, path: paths[0]}); return; }
			// several entries: a POST form (the list may be long for a URL)
			var f = el('form', {method: 'post', action: url('download'), 'class': 'd-none'}, [
				el('input', {type: 'hidden', name: '_csrf', value: NuPage.csrf}),
				el('input', {type: 'hidden', name: 'share', value: share.id}),
				el('input', {type: 'hidden', name: 'paths', value: JSON.stringify(paths)})
			]);
			document.body.appendChild(f);
			f.submit();
			setTimeout(function () { f.remove(); }, 1000);
		}).catch(fail);
	}

	function info(p) {
		api('info', {share: state.share.id, path: p}).then(function (d) {
			var i = d.info;
			var rows = [[t('name'), i.name], [t('type'), i.type === 'dir' ? t('folder') : (i.mime || t('file'))], [t('log_path'), '/' + i.path]];
			if (i.absolute) rows.push([t('absolute_path'), i.absolute]);
			rows.push([t('size'), i.type === 'dir' ? size(i.bytes) + ' · ' + t('n_files', i.files) : size(i.size)]);
			rows.push([t('modified'), when(i.mtime)], [t('permissions'), i.perms + (i.writable ? '' : ' · ' + t('readonly_badge'))]);
			if (i.link) rows.push(['symlink', i.outside ? t('link_outside') : '✓']);
			var tbl = el('table', {'class': 'table table-sm mb-0'}, [el('tbody', {}, rows.map(function (r) {
				return el('tr', {}, [el('th', {'class': 'text-nowrap', text: r[0]}), el('td', {'class': 'text-break', text: r[1]})]);
			}))]);
			var copyBtn = el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary mt-2', onclick: function () {
				var txt = i.absolute || ('/' + i.path);
				if (navigator.clipboard) navigator.clipboard.writeText(txt).then(function () { toast(t('path_copied'), 'success'); }).catch(function () {});
			}}, [icon('clipboard'), ' ' + t('copy_path')]);
			dialog({title: t('info'), node: el('div', {}, [tbl, copyBtn])});
		}).catch(fail);
	}

	/** Unix permissions (globeadmin): owner / group / others × read / write / execute, the number, "also inside" for folders. */
	function chmodDlg(it, p) {
		var share = state.share;
		api('info', {share: share.id, path: p}).then(function (d) {
			var i = d.info, dir = i.type === 'dir';
			var mode = String(i.mode || (i.perms || '').slice(-3) || (dir ? '755' : '644'));
			var who = [['owner', 6], ['group', 3], ['others', 0]], bits = [['read', 4], ['write', 2], ['exec', 1]];
			var boxes = [];
			var num = el('input', {type: 'text', 'class': 'form-control form-control-sm nuf-chmod-num', value: mode, maxlength: '3', inputmode: 'numeric', 'aria-label': t('chmod_octal'), pattern: '[0-7]{3}'});
			var warn = el('div', {'class': 'small text-warning-emphasis mt-2 nuf-chmod-warn'});
			var rec = dir ? el('input', {type: 'checkbox', 'class': 'form-check-input', id: 'nufChmodRec'}) : null;
			function val() { return /^[0-7]{3}$/.test(num.value) ? parseInt(num.value, 8) : null; }
			function fromBoxes() { var v = 0; boxes.forEach(function (b) { if (b.box.checked) v |= b.bit; }); num.value = ('00' + v.toString(8)).slice(-3); check(); }
			function toBoxes() { var v = val(); if (v === null) { check(); return; } boxes.forEach(function (b) { b.box.checked = (v & b.bit) !== 0; }); check(); }
			function check() {
				var v = val(), w = [];
				num.classList.toggle('is-invalid', v === null || (v & 256) === 0 || (dir && (v & 64) === 0));
				if (v !== null && (v & 2)) w.push(t('chmod_warn_world'));
				if (v !== null && !dir && (v & 73)) w.push(t('chmod_warn_exec'));
				warn.textContent = w.join(' ');
			}
			var head = el('tr', {},
				[el('th')].concat(bits.map(function (b) { return el('th', {'class': 'text-center fw-normal small', text: t(b[0] === 'exec' && dir ? 'chmod_exec_dir' : 'chmod_' + b[0])}); })));
			var body = who.map(function (w) {
				return el('tr', {}, [el('th', {'class': 'fw-normal small', text: t('chmod_' + w[0])})].concat(bits.map(function (b) {
					var bit = b[1] << w[1];
					var box = el('input',
						{type: 'checkbox', 'class': 'form-check-input', 'aria-label': t('chmod_' + w[0]) + ' – ' + t(b[0] === 'exec' && dir ? 'chmod_exec_dir' : 'chmod_' + b[0]), 'data-bit': String(bit)});
					box.addEventListener('change', fromBoxes);
					boxes.push({box: box, bit: bit});
					return el('td', {'class': 'text-center'}, [box]);
				})));
			});
			num.addEventListener('input', toBoxes);
			var node = el('div', {'class': 'nuf-chmod'}, [
				i.owner ? el('div', {'class': 'small text-body-secondary mb-2', text: i.server_user ? t('chmod_owned', i.owner, i.group, i.server_user) : t('chmod_owned_short', i.owner, i.group)}) : el('span'),
				el('table', {'class': 'table table-sm align-middle mb-2 nuf-chmod-grid'}, [el('thead', {}, [head]), el('tbody', {}, body)]),
				el('div', {'class': 'd-flex align-items-center gap-2'}, [el('label', {'class': 'small', text: t('chmod_octal')}), num]),
				rec ? el('div', {'class': 'form-check mt-2'}, [rec, el('label', {'class': 'form-check-label small', 'for': 'nufChmodRec', text: t('chmod_recursive')})]) : el('span'),
				warn
			]);
			toBoxes();
			dialog({title: t('chmod_title', it.name), node: node, buttons: [{label: t('cancel'), value: false}, {label: t('chmod_apply'), value: true, cls: 'btn-primary'}]}).then(function (ok) {
				if (ok !== true) return;
				var v = val();
				if (v === null || (v & 256) === 0 || (dir && (v & 64) === 0)) { toast(t('err_chmod_mode'), 'danger'); return; }
				after(api('chmod', {share: share.id, path: p, mode: num.value, recursive: rec && rec.checked ? '1' : '0'}, true), function (r) {
					return (r.failed ? t('chmod_partly', r.done, r.failed) : t('chmod_done', num.value)) + (r.links ? ' ' + t('chmod_links', r.links) : '');
				});
			});
		}).catch(fail);
	}

	// phones: one of size / modified date is shown – the button left of Refresh switches, remembered in this browser
	(function () {
		var b = $('nufColToggle'), app = $('nufApp');
		if (!b || !app) return;
		function set(time) {
			app.classList.toggle('nuf-show-time', time);
			b.setAttribute('aria-pressed', time ? 'true' : 'false');
			var lbl = t(time ? 'show_size' : 'show_modified');
			b.title = lbl; b.setAttribute('aria-label', lbl);
		}
		try { set(localStorage.getItem('nufPhoneCol') === 'time'); } catch (e) { set(false); }
		b.addEventListener('click', function () {
			var time = !app.classList.contains('nuf-show-time');
			set(time);
			try { localStorage.setItem('nufPhoneCol', time ? 'time' : 'size'); } catch (e) { /* private mode */ }
		});
	})();
	$('nufMkdirBtn').addEventListener('click', mkdir);
	$('nufNewFileBtn').addEventListener('click', newFile);
	$('nufRefreshBtn').addEventListener('click', function () {
		if (state.view === 'trash') showTrash(); else if (state.view === 'log') showLog(); else if (state.view === 'search') $('nufSearchForm').requestSubmit(); else load(true);
	});
	$('nufDownloadBtn').addEventListener('click', function () { download(selectedPaths()); });
	$('nufCopyBtn').addEventListener('click', function () { transfer(selectedPaths(), true); });
	$('nufMoveBtn').addEventListener('click', function () { transfer(selectedPaths(), false); });
	$('nufZipBtn').addEventListener('click', function () { zip(selectedPaths()); });
	$('nufDeleteBtn').addEventListener('click', function () { remove(selectedPaths()); });

	// keyboard in the list
	document.addEventListener('keydown', function (e) {
		if (state.view !== 'files' && state.view !== 'search') return;
		if (document.querySelector('.modal.show') || e.target.closest('input, textarea, select, .CodeMirror')) return;
		var paths = selectedPaths();
		if (e.key === 'Delete' && can('delete') && paths.length) { e.preventDefault(); remove(paths); }
		else if (e.key === 'F2' && can('rename') && paths.length === 1) {
			e.preventDefault();
			var it = state.items.filter(function (i) { return pathOf(i) === paths[0]; })[0];
			if (it) rename(it, paths[0]);
		} else if (e.key === 'Backspace' && state.view === 'files' && state.path) { e.preventDefault(); go(state.share.id, parent(state.path)); }
		else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'a') { e.preventDefault(); $('nufAll').checked = true; $('nufAll').dispatchEvent(new Event('change')); }
	});

	// ================================================================== folder picker (copy / move)

	var pick = {modal: null, share: null, path: '', resolve: null, result: null};
	function pickFolder(title, allowed) {
		return new Promise(function (resolve) {
			if (!pick.modal) pick.modal = new bootstrap.Modal($('nufPick'));
			var shares = (boot.shares || []).filter(function (s) { return s.ok && allowed(s); });
			if (!shares.length) { toast(t('err_right', ''), 'warning'); resolve(null); return; }
			pick.resolve = resolve;
			pick.result = null;
			$('nufPickTitle').textContent = title + ' – ' + t('choose_folder');
			var sel = $('nufPickShare');
			sel.textContent = '';
			shares.forEach(function (s) { sel.appendChild(el('option', {value: s.id, text: s.label})); });
			var start = shares.some(function (s) { return s.id === state.share.id; }) ? state.share.id : shares[0].id;
			sel.value = start;
			pickLoad(shareById(start), shares.some(function (s) { return s.id === state.share.id; }) ? state.path : '');
			pick.modal.show();
		});
	}
	function pickLoad(share, path) {
		pick.share = share;
		pick.path = path;
		var pathBox = $('nufPickPath');
		pathBox.textContent = '';
		pathBox.appendChild(el('span', {'class': 'fw-semibold', text: share.label}));
		pathBox.appendChild(document.createTextNode(' /' + path));
		var list = $('nufPickList');
		list.textContent = '';
		list.appendChild(el('div', {'class': 'text-body-secondary small p-2', text: t('loading')}));
		api('list', {share: share.id, path: path}).then(function (d) {
			if (pick.share !== share || pick.path !== path) return;
			list.textContent = '';
			if (path) list.appendChild(el('button',
				{type: 'button', 'class': 'list-group-item list-group-item-action', onclick: function () { pickLoad(share, parent(path)); }},
				[icon('arrow-90deg-up'), ' ..']));
			d.items.filter(function (i) { return i.type === 'dir' && !i.outside; }).forEach(function (i) {
				list.appendChild(el('button', {type: 'button', 'class': 'list-group-item list-group-item-action', onclick: function () { pickLoad(share, join(path, i.name)); }},
					[el('i', {'class': 'bi bi-folder-fill nuf-ico-dir', 'aria-hidden': 'true'}), ' ', i.name]));
			});
		}).catch(function (e) { list.textContent = ''; list.appendChild(el('div', {'class': 'text-danger small p-2', text: e.message || t('unknown_error')})); });
	}
	$('nufPickShare').addEventListener('change', function () { pickLoad(shareById(this.value), ''); });
	$('nufPickOk').addEventListener('click', function () { pick.result = {share: pick.share, path: pick.path}; hideModal(pick.modal, 'nufPick'); });
	$('nufPick').addEventListener('hidden.bs.modal', function () { var r = pick.resolve; pick.resolve = null; if (r) r(pick.result); });

	// ================================================================== open, preview

	function open(it, p) {
		var k = kind(it.name);
		if (k === 'text') editor(state.share, p);
		else if (['image', 'pdf', 'video', 'audio'].indexOf(k) >= 0) preview(p);
		else if (k === 'zip' && can('zip')) {
			var share = state.share;
			confirmBox(t('unzip'), it.name, t('unzip')).then(function (ok) { if (ok) unzip(p, share); });
		} else download([p]);
	}

	var previewModal = null;
	function preview(p) {
		var share = state.share;
		api('info', {share: share.id, path: p}).then(function () {          // password confirmation first, if needed
			if (!previewModal) {
				previewModal = new bootstrap.Modal($('nufPreview'));
				$('nufPreview').addEventListener('hidden.bs.modal', function () { $('nufPreviewBody').textContent = ''; });
			}
			var src = url('raw', {share: share.id, path: p});
			var body = $('nufPreviewBody');
			body.textContent = '';
			$('nufPreviewTitle').textContent = base(p);
			$('nufPreviewDl').setAttribute('href', url('download', {share: share.id, path: p}));
			var k = kind(p);
			if (k === 'image') body.appendChild(el('img', {src: src, alt: base(p), 'class': 'nuf-preview-img'}));
			else if (k === 'pdf') body.appendChild(el('iframe', {src: src, title: base(p), 'class': 'nuf-preview-frame'}));
			else if (k === 'video') body.appendChild(el('video', {src: src, controls: true, 'class': 'nuf-preview-media'}));
			else if (k === 'audio') body.appendChild(el('audio', {src: src, controls: true, 'class': 'w-100'}));
			else body.appendChild(el('p', {text: t('preview_unavailable')}));
			previewModal.show();
		}).catch(fail);
	}

	// ================================================================== editor

	var ed = {modal: null, cm: null, share: null, path: '', sha: '', clean: 0, readOnly: false,
		asked: 0, doc: 0, saving: false, again: null};   // asked: the last file asked for, doc: the text in the editor – an answer for another one does not touch it

	function cmMode(name) {
		var e = ext(name);
		if (['php', 'phtml', 'inc'].indexOf(e) >= 0) return 'application/x-httpd-php';
		if (['js', 'mjs'].indexOf(e) >= 0) return 'text/javascript';
		if (e === 'ts') return 'text/typescript';
		if (e === 'json' || e === 'map') return 'application/json';
		if (e === 'css') return 'text/css';
		if (e === 'scss') return 'text/x-scss';
		if (e === 'less') return 'text/x-less';
		if (['html', 'htm', 'vue', 'tpl', 'twig'].indexOf(e) >= 0) return 'text/html';
		if (['xml', 'svg', 'xsl', 'xslt'].indexOf(e) >= 0) return 'application/xml';
		if (e === 'sql') return 'text/x-mysql';
		return 'text/plain';
	}

	// a real keyboard (mouse / trackpad, not a phone or small tablet): only then the editor takes the focus by itself – on a touch
	// screen the focus would open the on-screen keyboard over the file (same test as nuBuilder Next's nuHasKeyboard)
	function hasKeyboard() {
		if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return false;
		var touch = (navigator.maxTouchPoints || 0) > 0 || matchMedia('(any-pointer: coarse)').matches;
		return !(touch && Math.min(screen.width || 9999, screen.height || 9999) < 820);
	}

	function editor(share, p) {
		var ask = ++ed.asked;
		api('read', {share: share.id, path: p}).then(function (d) {
			if (ask !== ed.asked) return;                               // another file was opened meanwhile
			if (!d.text) {
				var why = {too_big: 'text_too_big', binary: 'binary_file', encoding: 'encoding_file'}[d.reason] || 'err_not_text';
				dialog({title: base(p), text: t(why), buttons: [{label: t('close'), value: false}, {label: t('download'), value: true, cls: 'btn-primary'}]})
					.then(function (v) { if (v === true) window.location.href = url('download', {share: share.id, path: p}); });
				return;
			}
			if (!ed.modal) {
				ed.modal = new bootstrap.Modal($('nufEditor'));
				ed.cm = CodeMirror.fromTextArea($('nufCode'), {
					lineNumbers: true, indentUnit: 4, tabSize: 4, indentWithTabs: true, matchBrackets: true, styleActiveLine: true,
					extraKeys: {
						'Ctrl-S': function () { save(false, false); }, 'Cmd-S': function () { save(false, false); },
						'Ctrl-/': 'toggleComment', 'Cmd-/': 'toggleComment', 'Alt-G': 'jumpToLine',
						'Esc': function () { closeEditor(); }
					}
				});
				ed.cm.on('changes', editorState);
				ed.cm.on('cursorActivity', function () { var c = ed.cm.getCursor(); $('nufEditorPos').textContent = (c.line + 1) + ':' + (c.ch + 1); });
				$('nufEditor').addEventListener('shown.bs.modal', function () { ed.cm.refresh(); if (ed.top) { ed.top = false; startPos(); } if (hasKeyboard()) ed.cm.focus(); });
				try { $('nufWrap').checked = localStorage.getItem('nufWrap') === '1'; } catch (e) { /* none */ }
				ed.cm.setOption('lineWrapping', $('nufWrap').checked);
			}
			ed.doc++;
			ed.again = null;
			ed.share = share;
			ed.path = p;
			ed.sha = d.sha;
			ed.readOnly = !d.editable;
			// CodeMirror joins lines with \n: keep the file's own line ends (Windows files stay CRLF)
			var crlf = (d.content.match(/\r\n/g) || []).length;
			var lf = (d.content.match(/\n/g) || []).length;
			ed.cm.setOption('lineSeparator', crlf > 0 && crlf * 2 >= lf ? '\r\n' : null);
			ed.cm.setOption('mode', cmMode(p));
			ed.cm.setOption('readOnly', ed.readOnly);
			ed.cm.setValue(d.content);
			ed.cm.clearHistory();
			toTop();   // a new file starts at its first line, not where the last one was scrolled to
			ed.clean = ed.cm.changeGeneration();
			$('nufEditorTitle').textContent = share.label + ' / ' + p;
			$('nufEditorTitle').title = share.label + ' / ' + p;
			// nuBuilder Next's tool buttons for this file's language (undo / redo, search, replace, comment, format, copy / paste)
			if (window.NuCodeTools) {
				if (ed.tools && ed.tools.nuDetach) ed.tools.nuDetach();
				var ext = (p.split('.').pop() || '').toLowerCase();
				var lang = {php: 'PHP', phtml: 'PHP', inc: 'PHP', js: 'JS', mjs: 'JS', json: 'JS', sql: 'SQL', html: 'HTML', htm: 'HTML', css: 'CSS'}[ext] || '';
				ed.tools = window.NuCodeTools.attach(ed.cm, $('nufCodeTools'), {lang: lang, readOnly: ed.readOnly, noFull: true, compact: true});
			}
			$('nufEditorRo').classList.toggle('d-none', !ed.readOnly);
			$('nufSaveBtn').classList.toggle('d-none', ed.readOnly);
			$('nufVersionsBtn').parentNode.classList.toggle('d-none', ed.readOnly);
			editorState();
			ed.modal.show();
		}).catch(fail);
	}

	// cursor and scroll position to the start (again once the dialogue is shown: a hidden scroll box keeps its old position)
	function toTop() { ed.top = true; startPos(); }
	function startPos() {
		ed.cm.setCursor({line: 0, ch: 0});
		ed.cm.scrollTo(0, 0);
		requestAnimationFrame(function () { ed.cm.scrollTo(0, 0); });   // after the editor's own scroll into view of the cursor
	}

	function dirty() { return ed.cm && !ed.cm.isClean(ed.clean); }

	function editorState() {
		$('nufSaveBtn').disabled = !dirty();
		$('nufEditorTitle').classList.toggle('nuf-dirty', dirty());
	}

	function save(force, forceLint) {
		if (ed.readOnly || !ed.cm) return;
		if (ed.saving) { ed.again = [force, forceLint]; return; }      // one after the other: the next one needs the checksum of this one
		ed.saving = true;
		var text = ed.cm.getValue();
		var gen = ed.cm.changeGeneration();
		var doc = ed.doc, name = base(ed.path);
		var done = function () {
			ed.saving = false;
			var next = ed.again; ed.again = null;
			return next;
		};
		$('nufSaveBtn').disabled = true;
		// the text goes as a file: nuBuilder Next rewrites CRLF in posted fields, files arrive byte for byte
		api('save', {share: ed.share.id, path: ed.path, sha: ed.sha, force: force ? '1' : null, force_lint: forceLint ? '1' : null,
			content: new Blob([text], {type: 'text/plain'})}, true).then(function (d) {
			var next = done();
			if (doc === ed.doc) { ed.sha = d.sha; ed.clean = gen; }        // else another file is open by now
			editorState();
			if (d.version_kept === false) toast(t('saved_no_version') + ' – ' + name, 'warning'); else toast(t('saved') + ' – ' + name, 'success');
			if (state.view === 'files') load(true);
			if (next && dirty()) save(next[0], next[1]);
		}).catch(function (e) {
			var next = done();
			editorState();
			if (doc !== ed.doc) {                                         // not saved, and its editor is closed: say which file
				toast(name + ': ' + ((e && e.message) || t('unknown_error')), 'danger');
				if (next && dirty()) save(next[0], next[1]);
				return;
			}
			if (e instanceof ApiError && e.key === 'err_conflict') {
				dialog({title: t('conflict_title'), text: t('conflict_text'), buttons: [{label: t('cancel'), value: null}, {label: t('reload'), value: 'reload', cls: 'btn-outline-secondary'},
					{label: t('overwrite'), value: 'overwrite', cls: 'btn-danger'}]}).then(function (v) {
					if (v === 'overwrite') save(true, forceLint);
					else if (v === 'reload') { ed.cm.markClean(); editor(ed.share, ed.path); }
				});
			} else if (e instanceof ApiError && e.key === 'err_lint') {
				var line = e.data.lint && e.data.lint.line ? e.data.lint.line : 0;
				if (line > 0) { ed.cm.setCursor({line: line - 1, ch: 0}); ed.cm.scrollIntoView(null, 120); }
				dialog({title: t('lint_title'), text: e.message, buttons: [{label: t('cancel'), value: false}, {label: t('save_anyway'), value: true, cls: 'btn-warning'}]})
					.then(function (v) { if (v === true) save(force, true); else if (hasKeyboard()) ed.cm.focus(); });
			} else fail(e);
		});
	}

	function closeEditor(onStay) {
		if (!dirty()) { hideModal(ed.modal, 'nufEditor'); return; }
		confirmBox(t('close'), t('unsaved'), t('close'), true).then(function (ok) {
			if (ok) { ed.cm.markClean(); ed.clean = ed.cm.changeGeneration(); hideModal(ed.modal, 'nufEditor'); }
			else if (typeof onStay === 'function') onStay();
		});
	}

	$('nufSaveBtn').addEventListener('click', function () { save(false, false); });
	$('nufEditorClose').addEventListener('click', closeEditor);
	$('nufWrap').addEventListener('change', function () {
		if (ed.cm) ed.cm.setOption('lineWrapping', this.checked);
		try { localStorage.setItem('nufWrap', this.checked ? '1' : '0'); } catch (e) { /* none */ }
	});
	$('nufVersionsBtn').addEventListener('show.bs.dropdown', function () {
		var ul = $('nufVersions'), doc = ed.doc;
		ul.textContent = '';
		ul.appendChild(el('li', {}, [el('span', {'class': 'dropdown-item-text small text-body-secondary', text: t('loading')})]));
		api('versions', {share: ed.share.id, path: ed.path}).then(function (d) {
			if (doc !== ed.doc) return;
			ul.textContent = '';
			if (!d.versions.length) { ul.appendChild(el('li', {}, [el('span', {'class': 'dropdown-item-text small text-body-secondary', text: t('no_versions')})])); return; }
			d.versions.forEach(function (v) {
				ul.appendChild(el('li', {}, [el('button', {type: 'button', 'class': 'dropdown-item small', title: t('restore_version'), onclick: function () {
					api('version', {share: ed.share.id, path: ed.path, id: v.id}).then(function (r) {
						if (doc !== ed.doc) return;
						ed.cm.setValue(r.content);   // an unsaved change – Save writes it back (the current text becomes a version itself)
						toast(t('version_loaded'), 'info');
					}).catch(fail);
				}}, [when(v.mtime) + ' · ' + size(v.size)])]));
			});
		}).catch(function (e) { ul.textContent = ''; ul.appendChild(el('li', {}, [el('span', {'class': 'dropdown-item-text small text-danger', text: e.message})])); });
	});
	window.addEventListener('beforeunload', function (e) { if (ed.modal && $('nufEditor').classList.contains('show') && dirty()) { e.preventDefault(); e.returnValue = ''; } });

	// ================================================================== uploads (in chunks, resumable after a hiccup)

	var up = {queue: [], running: 0, max: 2, total: 0, done: 0, failed: 0, dirs: {}};

	function chooseFiles() { $('nufFileInput').click(); }
	$('nufUploadBtn').addEventListener('click', chooseFiles);
	$('nufFileInput').addEventListener('change', function () {
		var files = Array.prototype.slice.call(this.files || []);
		this.value = '';
		enqueue(files.map(function (f) { return {file: f, dir: ''}; }));
	});

	/** Share, folder and "replace" of this moment – reading a dropped folder takes a while, and the page may show another place by then. */
	function destination() {
		return {share: state.share, path: state.view === 'files' ? state.path : '', overwrite: $('nufOverwrite').checked && can('delete')};
	}

	function enqueue(list, to) {
		to = to || destination();
		if (!list.length || !to.share) return;
		if (!can('upload', to.share)) { toast(t('err_right', t('upload')), 'warning'); return; }
		var share = to.share, path = to.path, overwrite = to.overwrite;
		var head = t('in_place') + ' ' + share.label + ' / ' + path;
		if (up.head !== head) { up.head = head; $('nufUploadList').appendChild(el('li', {'class': 'list-group-item small text-body-secondary py-1 text-break nuf-up-place', text: head})); }
		$('nufUploads').classList.remove('d-none');
		list.forEach(function (x) {
			var li = el('li', {'class': 'list-group-item small'}, [
				el('div', {'class': 'd-flex gap-2'}, [el('span', {'class': 'text-truncate me-auto', text: join(x.dir, x.file.name)}), el('span', {'class': 'text-nowrap nuf-up-state', text: size(x.file.size)})]),
				el('div', {'class': 'progress mt-1', role: 'progressbar', 'aria-label': x.file.name, 'aria-valuemin': '0', 'aria-valuemax': '100', 'aria-valuenow': '0'}, [el('div', {'class': 'progress-bar', style: 'width:0%'})])
			]);
			$('nufUploadList').appendChild(li);
			up.queue.push({file: x.file, share: share, dir: join(path, x.dir), sub: x.dir, overwrite: overwrite, li: li});
			up.total++;
		});
		uploadTitle();
		pump();
	}

	function uploadTitle() {
		$('nufUploadsTitle').textContent = up.running || up.queue.length ? t('uploading') + ' ' + up.done + ' / ' + up.total : t('upload_done') + ' ' + up.done + ' / ' + up.total;
	}

	function pump() {
		while (up.running < up.max && up.queue.length) {
			var job = up.queue.shift();
			up.running++;
			uploadOne(job).then(function () { up.done++; }, function (e) { up.failed++; return e; }).then(function () {
				up.running--;
				uploadTitle();
				if (!up.running && !up.queue.length) {
					up.dirs = {};                                        // the next upload looks again: a folder may be gone by then
					if (state.view === 'files') load(true);
					if (!up.failed) setTimeout(function () { if (!up.running && !up.queue.length) { $('nufUploads').classList.add('d-none'); $('nufUploadList').textContent = ''; up.total = 0; up.done = 0; up.head = ''; } }, 4000);
				}
				pump();
			});
		}
	}

	function ensureDir(share, dir) {
		// folders of a dropped folder: created one level at a time (an existing one is fine)
		if (!dir) return Promise.resolve();
		var key = share.id + ':' + dir;
		if (up.dirs[key]) return up.dirs[key];
		up.dirs[key] = ensureDir(share, parent(dir)).then(function () {
			return api('mkdir', {share: share.id, path: parent(dir), name: base(dir)}, true).catch(function (e) { if (!(e instanceof ApiError && e.key === 'err_exists')) throw e; });
		});
		up.dirs[key].catch(function () { delete up.dirs[key]; });           // not remembered: the next try asks the server again
		return up.dirs[key];
	}

	function uploadOne(job) {
		var bar = job.li.querySelector('.progress-bar'), st = job.li.querySelector('.nuf-up-state');
		var chunk = Math.max(65536, boot.limits.chunk || 2097152);
		function setP(n) { var pc = job.file.size ? Math.round(n * 100 / job.file.size) : 100; bar.style.width = pc + '%'; bar.parentNode.setAttribute('aria-valuenow', String(pc)); }
		function failed(e) {
			bar.classList.add('bg-danger');
			bar.style.width = '100%';
			st.textContent = t('upload_failed');
			job.li.appendChild(el('div', {'class': 'text-danger', text: e.message || t('unknown_error')}));
			throw e;
		}
		var base0 = job.sub ? job.dir : null;
		return (base0 ? ensureDir(job.share, job.dir) : Promise.resolve()).then(function () {
			return api('upload_init', {share: job.share.id, path: job.dir, name: job.file.name, size: job.file.size, overwrite: job.overwrite ? '1' : null}, true);
		}).then(function (d) {
			if (d.done) return d;
			var offset = 0, retries = 0;
			function next() {
				var part = job.file.slice(offset, Math.min(offset + chunk, job.file.size));
				return call('upload_chunk', {token: d.token, offset: offset, chunk: part}, true).then(function (r) {
					retries = 0;
					offset = r.received;
					setP(offset);
					return r.done ? r : next();
				}, function (e) {
					if (e instanceof ApiError && e.key === 'err_upload_offset' && e.data.args && retries < 5) { retries++; offset = Number(e.data.args[0]) || 0; return next(); }
					if ((!(e instanceof ApiError) || e.status >= 500 || e.status === 0) && retries < 4) {
						retries++;
						st.textContent = t('chunk_retry');
						return new Promise(function (res) { setTimeout(res, 800 * retries * retries); }).then(next);
					}
					throw e;
				});
			}
			return next();
		}).then(function (r) {
			setP(job.file.size);
			bar.style.width = '100%';
			bar.classList.add('bg-success');
			st.textContent = r.replaced ? t('replaced') : (r.name && r.name !== job.file.name ? '→ ' + r.name : '✓');
			return r;
		}).catch(failed);
	}

	$('nufUploadsClose').addEventListener('click', function () {
		if (up.running || up.queue.length) return;
		$('nufUploads').classList.add('d-none');
		$('nufUploadList').textContent = '';
		up.total = 0; up.done = 0; up.failed = 0; up.dirs = {}; up.head = '';
	});

	// drag and drop – files and whole folders (webkitGetAsEntry)
	var dragDepth = 0;
	var view = $('nufView');
	function dropOk(e) {
		return state.view === 'files' && can('upload') && e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') >= 0;
	}
	view.addEventListener('dragenter', function (e) { if (!dropOk(e)) return; e.preventDefault(); dragDepth++; view.classList.add('nuf-dragging'); });
	view.addEventListener('dragover', function (e) { if (!dropOk(e)) return; e.preventDefault(); e.dataTransfer.dropEffect = 'copy'; });
	view.addEventListener('dragleave', function () { if (--dragDepth <= 0) { dragDepth = 0; view.classList.remove('nuf-dragging'); } });
	view.addEventListener('drop', function (e) {
		if (!dropOk(e)) return;
		e.preventDefault();
		dragDepth = 0;
		view.classList.remove('nuf-dragging');
		var to = destination();
		var items = Array.prototype.slice.call(e.dataTransfer.items || []);
		var entries = items.map(function (i) { return i.webkitGetAsEntry ? i.webkitGetAsEntry() : null; }).filter(Boolean);
		if (!entries.length || !can('mkdir')) { enqueue(Array.prototype.slice.call(e.dataTransfer.files || []).map(function (f) { return {file: f, dir: ''}; }), to); return; }
		var out = [], empty = [], lost = 0;
		function walk(entry, dir) {
			if (entry.isFile) return new Promise(function (res) { entry.file(function (f) { out.push({file: f, dir: dir}); res(); }, function () { lost++; res(); }); });
			if (!entry.isDirectory) return Promise.resolve();
			var reader = entry.createReader(), all = [];
			return new Promise(function (res) {
				(function readMore() {
					reader.readEntries(function (batch) {
						if (!batch.length && !all.length) empty.push(join(dir, entry.name));
						if (!batch.length) { Promise.all(all.map(function (c) { return walk(c, join(dir, entry.name)); })).then(res); return; }
						all = all.concat(Array.prototype.slice.call(batch));
						readMore();
					}, function () { lost++; res(); });
				}());
			});
		}
		Promise.all(entries.map(function (en) { return walk(en, ''); })).then(function () {
			if (lost) toast(t('drop_skipped', lost), 'warning');
			enqueue(out, to);
			// empty folders have no file that would bring them along
			if (empty.length) Promise.all(empty.map(function (d) { return ensureDir(to.share, join(to.path, d)); })).catch(fail).then(function () {
				if (!out.length) { up.dirs = {}; if (state.view === 'files') load(true); }
			});
		});
	});
	// a file dropped outside the list must not open in the browser
	window.addEventListener('dragover', function (e) { e.preventDefault(); });
	window.addEventListener('drop', function (e) { if (!e.target.closest('#nufView')) e.preventDefault(); });

	// ================================================================== recycle bin

	function showTrash() {
		state.seq++;
		state.view = 'trash';
		clearList();
		renderShares();
		crumbs();
		toolbar();
		var tb = $('nufRows2');
		tb.textContent = '';
		$('nufHead2').textContent = '';
		message(t('loading'));
		api('trash', {}).then(function (d) {
			if (state.view !== 'trash') return;
			setHead([t('name'), t('original_path'), t('deleted_at'), t('size'), '']);
			tb.textContent = '';
			message(d.items.length ? '' : t('empty_trash'));
			var bar = $('nufStatusLeft');
			bar.textContent = d.days > 0 ? t('trash_days', d.days) : '';
			$('nufStatusRight').textContent = '';
			if (d.can_purge && d.items.length) {
				$('nufStatusRight').appendChild(el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-danger py-0', onclick: function () {
					confirmBox(t('purge_all'), t('confirm_delete_final'), t('purge_all'), true).then(function (ok) {
						if (ok) api('purge', {all: '1'}, true).then(function () { toast(t('purged'), 'success'); showTrash(); }).catch(fail);
					});
				}}, [icon('trash3'), ' ' + t('purge_all')]));
			}
			d.items.forEach(function (m) {
				var acts = [];
				var sh = shareById(m.share);
				if (sh && can('delete', sh)) acts.push(el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-primary py-0', onclick: function () {
					api('restore', {id: m.id}, true).then(function (r) { toast(t('restored', r.path), 'success'); showTrash(); }).catch(fail);
				}}, [icon('arrow-counterclockwise'), ' ' + t('restore')]));
				if (d.can_purge) acts.push(el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-danger py-0 ms-1', onclick: function () {
					confirmBox(t('purge'), m.name + '\n\n' + t('confirm_delete_final'), t('purge'), true).then(function (ok) {
						if (ok) api('purge', {id: m.id}, true).then(function () { toast(t('purged'), 'success'); showTrash(); }).catch(fail);
					});
				}}, [icon('x-octagon'), ' ' + t('purge')]));
				tb.appendChild(el('tr', {}, [
					el('td', {}, [el('i', {'class': 'bi bi-' + (m.type === 'dir' ? 'folder-fill nuf-ico-dir' : fileIcon({name: m.name, type: 'file'})), 'aria-hidden': 'true'}), ' ', el('span', {text: m.name})]),
					el('td', {'class': 'small text-break', text: (m.share_label || m.share) + ' / ' + m.path}),
					el('td', {'class': 'small text-nowrap', text: when(m.deleted_at) + ' · ' + (m.user || '')}),
					el('td', {'class': 'text-end text-nowrap small', text: size(m.bytes) + (m.type === 'dir' ? ' · ' + t('n_files', m.files) : '')}),
					el('td', {'class': 'text-end text-nowrap'}, acts)
				]));
			});
		}).catch(function (e) { message(e.message); });
	}

	/** Head of the second table (recycle bin, log). */
	function setHead(labels) {
		var tr = $('nufHead2');
		tr.textContent = '';
		labels.forEach(function (l, i) { tr.appendChild(el('th', {'class': i === labels.length - 1 && l === '' ? 'text-end' : null, text: l})); });
	}

	$('nufTrashBtn').addEventListener('click', function () { window.location.hash = '#/trash'; });

	// ================================================================== log (globeadmin)

	function showLog() {
		state.seq++;
		state.view = 'log';
		clearList();
		renderShares();
		crumbs();
		toolbar();
		var tb = $('nufRows2');
		tb.textContent = '';
		$('nufHead2').textContent = '';
		message(t('loading'));
		var q = (showLog.q || '');
		api('logview', {limit: 500, q: q}).then(function (d) {
			if (state.view !== 'log') return;
			setHead([t('log_when'), t('log_user'), t('log_action'), t('log_path'), t('log_target')]);
			tb.textContent = '';
			message(d.items.length ? '' : t('no_results'));
			var filter = el('input', {type: 'search', 'class': 'form-control form-control-sm d-inline-block w-auto', placeholder: t('filter'), value: q});
			filter.addEventListener('change', function () { showLog.q = filter.value.trim(); showLog(); });
			$('nufStatusLeft').textContent = '';
			$('nufStatusLeft').appendChild(filter);
			$('nufStatusRight').textContent = t('n_entries', d.items.length);
			d.items.forEach(function (r) {
				tb.appendChild(el('tr', {'class': String(r.ok) === '0' ? 'table-danger' : null}, [
					el('td', {'class': 'small text-nowrap', text: r.log_at}),
					el('td', {'class': 'small', text: (r.login || r.user_id || '') + (r.real_login ? ' (' + r.real_login + ')' : '')}),
					el('td', {'class': 'small', text: r.action}),
					el('td', {'class': 'small text-break', text: (r.share_id || '') + ' / ' + (r.path || '')}),
					el('td', {'class': 'small text-break', text: [r.target, r.detail, r.bytes !== null && r.bytes !== undefined && r.bytes !== '' ? size(Number(r.bytes)) : ''].filter(Boolean).join(' · ')})
				]));
			});
		}).catch(function (e) { message(e.message); });
	}
	$('nufLogBtn').addEventListener('click', function () { window.location.hash = '#/log'; });

	// ================================================================== side bar (small screens), theme, start

	// closed by: the button again, a tap outside (backdrop), Esc, a swipe to the left, choosing a share / Trash / Log
	function sideOpen(on) {
		$('nufApp').classList.toggle('nuf-side-open', on);
		$('nufSideToggle').setAttribute('aria-expanded', on ? 'true' : 'false');
		if (!on && $('nufSide').contains(document.activeElement)) $('nufSideToggle').focus();
	}
	function sideIsOpen() { return $('nufApp').classList.contains('nuf-side-open'); }
	$('nufSideToggle').addEventListener('click', function () { sideOpen(!sideIsOpen()); });
	$('nufSideBackdrop').addEventListener('click', function () { sideOpen(false); });
	$('nufShares').addEventListener('click', function (e) { if (e.target.closest('a')) sideOpen(false); });
	['nufTrashBtn', 'nufLogBtn'].forEach(function (id) { $(id).addEventListener('click', function () { sideOpen(false); }); });
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && sideIsOpen() && !document.querySelector('.modal.show')) { e.preventDefault(); sideOpen(false); }
	});
	(function swipe() {
		var x0 = null, y0 = 0;
		$('nufSide').addEventListener('touchstart', function (e) { if (e.touches.length === 1) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; } }, {passive: true});
		$('nufSide').addEventListener('touchend', function (e) {
			if (x0 === null) return;
			var t = e.changedTouches[0], dx = t.clientX - x0, dy = t.clientY - y0;
			x0 = null;
			if (dx < -60 && Math.abs(dx) > Math.abs(dy) * 1.5) sideOpen(false);
		}, {passive: true});
	})();

	// theme: nuBuilder Next's choice (localStorage "nunext-theme", the server got it as cookie); follows a change in another tab
	(function theme() {
		var root = document.documentElement;
		var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
		function pref() {
			var p = null;
			try { p = localStorage.getItem('nunext-theme'); } catch (e) { p = null; }
			return p || root.getAttribute('data-nuf-theme') || 'light';
		}
		function set() { var p = pref(); root.setAttribute('data-bs-theme', p === 'dark' || (p === 'auto' && mq && mq.matches) ? 'dark' : 'light'); }
		set();
		if (mq && mq.addEventListener) mq.addEventListener('change', set);
		window.addEventListener('storage', function (e) { if (e.key === 'nunext-theme') set(); });
	}());

	if (boot.problems && boot.problems.length) {
		var pb = $('nufProblems');
		pb.appendChild(el('strong', {text: t('problems')}));
		pb.appendChild(el('ul', {'class': 'mb-0 small'}, boot.problems.map(function (p) { return el('li', {text: p}); })));
		pb.classList.remove('d-none');
	}
	if (boot.readonly) $('nufRoBadge').classList.remove('d-none');
	$('nufLogBtn').classList.toggle('d-none', !boot.features.log);
	$('nufTrashBtn').classList.toggle('d-none', !boot.features.trash || !(boot.shares || []).some(function (s) { return s.trash && s.rights.indexOf('delete') >= 0; }));
	if (!window.location.hash && boot.shares && boot.shares.length) {
		var last = null;
		try { last = localStorage.getItem('nufLast'); } catch (e) { last = null; }
		// the globeadmin starts in the web root (share "webroot" of the default settings); others in the share used last
		var start = boot.user && boot.user.globeadmin && shareById('webroot') ? 'webroot' : (shareById(last) ? last : boot.shares[0].id);
		history.replaceState(null, '', '#/' + encodeURIComponent(start) + '/');
	}
	window.addEventListener('hashchange', function () { if (state.share) try { localStorage.setItem('nufLast', state.share.id); } catch (e) { /* none */ } });
	route();
}());
