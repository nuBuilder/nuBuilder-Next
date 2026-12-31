	// =================================================================== server calls
	/** No answer from the server (offline, connection cut, gateway without a server behind it): err.nuNet tells it from other errors. */
	function netError() { var e = new Error(M.net_error); e.nuNet = true; return e; }
	function call(action, data) {
		data = $.extend({action: action, form_id: N.form.id, record_id: N.record_id, props: N.props, ps: N.ps || ''}, data || {});
		return NuUtil.post(N.base + '?p=formapi', data, {raw: true}).then(null, function () { throw netError(); }).then(function (r) {
			// a procedure that sends a file (header('Content-Disposition: attachment …'), NuXlsx::download, PhpSpreadsheet …):
			// nuBuilder Forte runs it in its own window, here the answer is the file itself, saved by nuRunPHP / nuRunPHPHidden
			var cd = r.headers.get('Content-Disposition') || '';
			if (r.ok && /attachment/i.test(cd)) {
				var m = /filename\*=UTF-8''([^;]+)/i.exec(cd), m2 = /filename="?([^";]+)"?/i.exec(cd);
				var name = m ? decodeURIComponent(m[1]) : (m2 ? m2[1] : 'download');
				return r.blob().then(function (b) { return {ok: true, file: {blob: b, name: name}}; });
			}
			return r.json().catch(function (e) {
				// the connection broke in the middle of the answer, or a gateway answered instead of the server
				if (e.name !== 'SyntaxError' || r.status === 502 || r.status === 503 || r.status === 504) throw netError();
				return {ok: false, errors: [{message: 'HTTP ' + r.status}]};
			});
		})
			.then(function (res) {
				// signed in again meanwhile (another tab): the form token is a new one – the same user's request is sent once more with it
				if (res && res.csrf && !data.csrf_again && String(res.user) === String(N.user.id)) {
					N.csrf = res.csrf;
					return call(action, $.extend({}, data, {csrf_again: true}));
				}
				// draft preview: Save / Delete write live data – asked once per session, then sent again
				if (res && res.code === 'preview_confirm' && !data.preview_confirm) {
					if (!window.confirm((res.errors && res.errors[0] && res.errors[0].message) || '')) return {ok: false, errors: []};
					return call(action, $.extend({}, data, {preview_confirm: true}));
				}
				// the debug icon of the top bar looks for new Debug results after a call (assets/js/nudebugbell.js)
				try { document.dispatchEvent(new CustomEvent('nu:formapi', {detail: {action: action}})); } catch (x) { /* old browser */ }
				return res;
			});
	}
	N.call = call;

	/** Applies props, form values (in a subform row context when prefix is given) and JS returned by the server. */
	function applyResult(res, prefix) {
		if (!res) return;
		if (res.props) Object.keys(res.props).forEach(function (k) { N.props[k] = res.props[k]; if (N.locked.indexOf(k) < 0) N.locked.push(k); });
		if (res.globals) Object.keys(res.globals).forEach(function (k) { N.globals[k] = res.globals[k]; });
		(res.deleted || []).forEach(function (k) { delete N.props[k]; delete N.globals[k]; });
		if (res.values) Object.keys(res.values).forEach(function (k) {
			var name = String(k).replace(/#ROW#/g, prefix || '');          // nuBuilder: nuSetFormValue('#ROW#field', …) in a subform row
			var id = name !== k ? name : (prefix && g(prefix + k) ? prefix + k : k);
			if (g(id)) nuSetValue(id, res.values[k]);
		});
		(res.js || []).forEach(function (js) { try { globalEval(js); } catch (e) { reportError(e.message, 'PHP nuAddJavascript'); console.error(e); } });
		nuDisplayError(res);
		phpWarnings(res.warnings);
	}
	N.applyResult = applyResult;
	// PHP warnings of the request (the server sends them only to the globeadmin): a notice instead of nuBuilder Forte's error message
	function phpWarnings(w) {
		if (!w || !w.length) return;
		var shown = w.slice(0, 3).join('\n'), more = w.length - 3;
		var text = (M.php_warn || 'PHP warnings') + ':\n' + shown + (more > 0 ? '\n' + String(M.php_warn_more || '+%d').replace('%d', more) : '');
		nuToast(text, 'warning', 12000, {cls: 'nuPhpWarn'});
	}
	N.phpWarnings = phpWarnings;

	function saveFile(f) {
		var url = URL.createObjectURL(f.blob), a = document.createElement('a');
		a.href = url; a.download = f.name; a.className = 'd-none';
		document.body.appendChild(a); a.click(); a.remove();
		setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
	}
	// options === true: nuBeforeSave first, false stops it (nuBuilder Forte 4.9)
	function beforeSaveOk(run) {
		if (run !== true || typeof window.nuBeforeSave !== 'function') return true;
		try { return window.nuBeforeSave() !== false; } catch (x) { reportError(x.message, 'nuBeforeSave'); return false; }
	}
	/** What nuBuilder Forte posts with a procedure: the breadcrumb's plain values (nuHash()['title'], ['rows'] …) and, from an
	 *  edit form, nuFORM.data() (nuHash()['nuFORMdata']). */
	function procData(code) {
		var b = crumbBase(), crumb = {};
		Object.keys(b).forEach(function (k) { var v = b[k]; crumb[k] = (typeof v === 'string' || typeof v === 'number') ? v : ''; });
		crumb.params = '';
		var d = {code: code, values: N.mode === 'edit' ? mainValues() : {}, crumb: crumb};
		if (N.mode === 'edit') { try { d.formdata = nuFORM.data(); } catch (x) { /* a sub-form without data */ } }
		return d;
	}
	api('nuRunPHPHidden', function (code, options) {
		if (!beforeSaveOk(options)) return Promise.resolve(null);
		return call('php', procData(code)).then(function (res) {
			if (res && res.file) { saveFile(res.file); return res; }
			applyResult(res); return res;
		});
	});
	api('nuRunPHPHiddenWithParams', function (code, paramName, params, runBeforeSave) {
		if (!beforeSaveOk(runBeforeSave)) return Promise.resolve(null);
		nuSetProperty(paramName, btoa(unescape(encodeURIComponent(JSON.stringify(params)))));
		return nuRunPHPHidden(code);
	});
	// nuBuilder Forte: iFrame = id of an iframe that shows the output instead of a new window; runBeforeSave = nuBeforeSave() first
	api('nuRunPHP', function (code, iFrame, runBeforeSave) {
		if (!beforeSaveOk(runBeforeSave)) return Promise.resolve(null);
		var fr = iFrame ? (parent.document.getElementById(iFrame) || g(iFrame)) : null;
		var w = fr ? null : window.open('', '_blank');          // opened at once: a window opened after the answer is a blocked pop-up
		// the output gets a page of its own (?p=runphp&i=<token>, as nuBuilder Forte's nurunphp.php?i=): a procedure can link to
		// itself with more parameters ($_SERVER['REQUEST_URI'] . '&x=1') and a reload runs it again
		return call('php', $.extend(procData(code), {window: 1})).then(function (res) {
			if (res && res.file) { if (w) w.close(); saveFile(res.file); return; }       // a download: no window needed
			applyResult(res);
			if (res && res.url) {
				var url = new URL(res.url, location.href).href;
				if (fr) fr.src = url; else if (w) w.location.href = url;
				return;
			}
			if (fr) fr.srcdoc = (res && res.output) || '';
			else if (w) { w.document.open(); w.document.write((res && res.output) || ''); w.document.close(); }
		});
	});

	// a sign-in ticket for a script outside nuBuilder Next's folder (it does not get the sign-in cookie): resolves to the ticket,
	// '' when there is none (no $nuConfigSecretKey – the message shows); the script checks it with NuNextUser::fromTicket(scope)
	api('nuNextTicket', function (scope, seconds) {
		return call('ticket', {scope: String(scope || ''), seconds: parseInt(seconds, 10) || 300}).then(function (res) {
			if (res && res.ok && res.ticket) return res.ticket;
			applyResult(res);
			return '';
		});
	});

	// opens url with a ticket added (nuticket=…): the window opens at once (a window opened after the answer is a blocked pop-up),
	// a relative address is taken from nuBuilder Forte's folder (where such scripts are); target '_self' = this page
	api('nuNextTicketOpen', function (url, scope, target) {
		var self = target === '_self';
		var w = self ? null : window.open('', target || '_blank');
		var rel = !/^([a-z][a-z0-9+.-]*:|\/)/i.test(String(url || ''));
		var abs = new URL((rel && N.forte_base ? N.forte_base : '') + String(url || ''), location.href);
		return nuNextTicket(scope).then(function (t) {
			if (!t) { if (w) w.close(); return null; }
			abs.searchParams.set('nuticket', t);
			if (self) location.href = abs.href; else if (w) w.location.href = abs.href;
			return w;
		});
	});

	api('nuAjax', function (obj, success) {
		var map = {getlookupcode: 'lookupcode', getlookupid: 'lookupid', runhiddenphp: 'php'};
		var action = map[obj.call_type] || obj.call_type;
		var values = {};
		arr(obj.hash).forEach(function (p) { if (Array.isArray(p)) values[p[0]] = p[1]; });
		return call(action, {object_id: obj.object_id, code: obj.code, pk: obj.primary_key || obj.pk, values: values}).then(function (data) {
			data.target = obj.target;
			if (success) success(data);
		});
	});

