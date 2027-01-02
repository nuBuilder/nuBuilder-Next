/*
 * CSV import wizard (pages/nuimport.php): 1 file + reading options + preview, 2 table + column mapping + options,
 * 3 check (complete trial run, rolled back) + import. Configurations can be saved / loaded as JSON.
 * All server calls: POST with the CSRF token, JSON answers {ok, …} or {ok: false, error}.
 */
(function () {
	'use strict';
	var app = document.getElementById('impApp');
	if (!app) return;
	var T = JSON.parse(app.getAttribute('data-texts') || '{}');
	var FORMATS = JSON.parse(app.getAttribute('data-formats') || '{}');
	var TABLES = JSON.parse(app.getAttribute('data-tables') || '[]');
	var MODES = JSON.parse(app.getAttribute('data-modes') || '{}');   // permission items: table → allowed modes; empty = all
	function limitModes(table) {
		var allowed = MODES[table], sel = $('#impMode');
		Array.prototype.forEach.call(sel.options, function (o) { o.hidden = o.disabled = !!(allowed && allowed.indexOf(o.value) < 0); });
		if (allowed && allowed.indexOf(sel.value) < 0) sel.value = allowed[0];
		$('#impKeyGroup').classList.toggle('d-none', sel.value === 'insert' || isUsers());
	}
	var USERS = 'zzzzsys_user', TARGET = app.getAttribute('data-target') || '';   // users: a target of its own, checked like the user form
	if (app.getAttribute('data-users') === '1') TABLES.unshift(USERS);
	var isUsers = function () { return S.table === USERS; };
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var csrf = $('input[name="_csrf"]', app).value;
	var tx = function (k) { var a = Array.prototype.slice.call(arguments, 1), s = T[k] || k, i = 0; return s.replace(/%[sd]/g, function () { return a[i++]; }); };
	var esc = NuUtil.esc;

	var S = {headers: [], rows: [], count: 0, dates: [], columns: [], mapping: {}, table: '', config: null, lastResult: null, step: 1, sheet: null, file: null, name: '', enc: '', profile: false};
	var PROFILE = 'nunext-reimport-1';                // heading of the last column of a file made by Data export for re-import

	// ------------------------------------------------------------------ helpers
	function msg(text, type) {
		var box = $('#impMsg');
		box.innerHTML = text ? '<div class="alert alert-' + (type || 'info') + ' alert-dismissible fade show py-2" role="alert">' + esc(text)
			+ '<button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button></div>' : '';
	}
	function busy(on) {
		app.classList.toggle('impBusy', !!on);
		$$('button',
			app).forEach(function (b) { if (on) { b.dataset.wasDisabled = b.disabled ? '1' : ''; b.disabled = true; } else if (b.dataset.wasDisabled !== undefined) { b.disabled = b.dataset.wasDisabled === '1'; delete b.dataset.wasDisabled; } });
	}
	// ------------------------------------------------------------------ headings that occur more than once: known by name and place
	function places(h) { var a = []; S.headers.forEach(function (x, i) { if (x === h) a.push(i); }); return a; }
	function headLabel(i) { var p = places(S.headers[i]); return S.headers[i] + (p.length > 1 ? ' (' + (p.indexOf(i) + 1) + ')' : ''); }
	/** Column of a stored mapping in this file: -1 = not there, or the heading occurs another number of times (then the user decides). */
	function findHeader(m, oldHeaders) {
		var now = places(m.header), of = m.of || 1, nth = m.nth || 1;
		if (!m.of && oldHeaders && oldHeaders.length) { var was = []; oldHeaders.forEach(function (x, i) { if (x === m.header) was.push(i); }); of = was.length || 1; nth = Math.max(0, was.indexOf(m.idx)) + 1; }
		else if (!m.of && now.length > 1) return now.indexOf(m.idx) >= 0 ? m.idx : -1;
		return now.length === of ? now[nth - 1] : -1;
	}
	// the columns that find an existing record, together
	var keySel = null;
	function keys() { return Array.prototype.filter.call($('#impKey').options, function (o) { return o.selected; }).map(function (o) { return o.value; }); }
	function setKeys(list) {
		if (keySel) { keySel.destroy(); keySel = null; }
		$('#impKey').innerHTML = S.columns.map(function (c) { return '<option value="' + esc(c.name) + '"' + (list.indexOf(c.name) >= 0 ? ' selected' : '') + '>' + esc(c.name) + '</option>'; }).join('');
		if (window.TomSelect) keySel = new TomSelect('#impKey', {plugins: ['remove_button'], maxOptions: 1000, create: false, hideSelected: true});
	}
	function profileOn() { return S.profile && $('#impProfile').checked && !isUsers(); }
	function read() {
		var d = $('#impDelimiter').value;
		return {delimiter: d === 'custom' ? $('#impDelimiterCustom').value : d, quote: $('#impQuote').value, header: $('#impHeader').checked ? '1' : '0'};
	}
	function options() {
		return {mode: $('#impMode').value, key: keys().join(','), profile: profileOn() ? '1' : '0', nulltext: $('#impNulltext').value, decimal: $('#impDecimal').value, empty: $('#impEmpty').value,
			on_error: $('#impOnError').value, trim: $('#impTrim').checked ? '1' : '0', audit: $('#impAudit').checked ? '1' : '0', welcome: $('#impWelcome').checked ? '1' : '0'};
	}
	function call(action, data, file) {
		var fd = new FormData();
		fd.append('action', action);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, typeof data[k] === 'object' ? JSON.stringify(data[k]) : data[k]); });
		if (file) { fd.append('file', file); if (S.file) fd.append('replaces', S.file.id); }
		else if (S.file && action !== 'columns') { fd.append('file_id', S.file.id); fd.append('file_rev', S.file.rev); }   // this tab's file, as it is shown here
		return NuUtil.post('index.php?p=import', fd, {csrf: csrf, strict: true})
			.catch(function () { throw new Error(tx('imp_err_network')); })
			.then(function (j) { if (!j.ok) throw new Error(j.error || tx('imp_err_network')); if (j.file_id) S.file = {id: j.file_id, rev: j.file_rev}; return j; });
	}
	function step(n) {
		S.step = n;
		$$('.impStep', app).forEach(function (s) { s.classList.toggle('d-none', +s.dataset.step !== n); });
		$$('.impSteps li', app).forEach(function (li) { li.classList.toggle('active', +li.dataset.step === n); li.classList.toggle('done', +li.dataset.step < n); });
		window.scrollTo({top: 0, behavior: 'smooth'});
	}
	function fmtBytes(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }

	// ------------------------------------------------------------------ step 1: file
	function showPreview(j) {
		S.headers = j.headers; S.rows = j.rows; S.count = j.count; S.dates = j.dates; S.profile = !!j.profile;
		$('#impProfileWrap').classList.toggle('d-none', !S.profile || isUsers());
		$('#impProfile').checked = S.profile;
		applyProfile();
		var notes = $('#impNotes');
		notes.innerHTML = (j.notes || []).map(function (n) { return '<div><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>' + esc(n) + '</div>'; }).join('');
		notes.classList.toggle('d-none', !(j.notes || []).length);
		if (j.decimal && !(S.config && S.config.options && S.config.options.decimal)) $('#impDecimal').value = j.decimal;   // from the numbers of the file
		var t = $('#impPreview');
		var head = '<thead><tr><th class="text-body-secondary">#</th>' + S.headers.map(function (h, i) { return '<th>' + esc(headLabel(i)) + '</th>'; }).join('') + '</tr></thead>';
		var body = '<tbody>' + S.rows.map(function (r, i) {
			return '<tr><td class="text-body-secondary">' + (i + 1) + '</td>' + S.headers.map(function (_, c) { return '<td>' + esc(r[c] !== undefined ? r[c] : '') + '</td>'; }).join('') + '</tr>';
		}).join('') + '</tbody>';
		t.innerHTML = head + body;
		$('#impRowCount').textContent = tx('imp_rows_found', S.count.toLocaleString(), S.headers.length);
	}
	function upload(file) {
		if (!file) return;
		msg('');
		busy(true);
		previewSeq++;
		call('upload', {header: $('#impHeader').checked ? '1' : '0', quote: $('#impQuote').value}, file).then(function (j) {
			$('#impDelimiter').value = j.delimiter;
			$('#impDelimiterCustom').classList.add('d-none');
			showSheets(j);
			S.name = j.file.name; S.enc = j.enc || ''; $('#impEncoding').value = S.enc;
			$('#impFileInfo').innerHTML = '<i class="bi bi-file-earmark-text me-1"></i>' + esc(j.file.name) + ' <span class="small text-body-secondary fw-normal">· ' + fmtBytes(j.file.size) + ' · <span id="impEncInfo">' + esc(j.file.encoding) + '</span></span>';
			showPreview(j);
			$('#impFileCard').classList.remove('d-none');
			if (S.config) applyReadConfig();
		}).catch(function (e) { msg(e.message, 'danger'); }).finally(function () { busy(false); $('#impFile').value = ''; });
	}
	// spreadsheets: the sheet select takes the place of separator and quote; another sheet is written as CSV on the server
	function showSheets(j) {
		var sheets = j.sheets || [], sel = $('#impSheet');
		S.sheet = sheets.length ? j.sheet || 0 : null;
		$('#impSheetWrap').classList.toggle('d-none', !sheets.length);
		$$('.impCsvOnly', app).forEach(function (el) { el.classList.toggle('d-none', !!sheets.length); });
		sel.innerHTML = sheets.map(function (n, i) { return '<option value="' + i + '"' + (i === S.sheet ? ' selected' : '') + '>' + esc(n) + '</option>'; }).join('');
		sel.disabled = sheets.length < 2;
	}
	$('#impSheet').addEventListener('change', function () {
		var sel = this;
		busy(true); msg('');
		previewSeq++;
		call('sheet', {sheet: sel.value, header: $('#impHeader').checked ? '1' : '0'}).then(function (j) { showSheets(j); showPreview(j); })
			.catch(function (e) { sel.value = S.sheet; msg(e.message, 'danger'); })       // the sheet shown before is still the one that is imported
			.finally(function () { busy(false); });
	});
	function changeEncoding(enc) {
		busy(true); msg('');
		previewSeq++;
		call('encoding', Object.assign(read(), {enc: enc})).then(function (j) { S.enc = j.enc; $('#impEncoding').value = S.enc; $('#impEncInfo').textContent = j.encoding; showPreview(j); })
			.catch(function (e) { $('#impEncoding').value = S.enc; msg(e.message, 'danger'); }).finally(function () { busy(false); });
	}
	$('#impEncoding').addEventListener('change', function () { changeEncoding(this.value); });
	var previewTimer = null, previewSeq = 0;
	function reloadPreview() {
		var my = ++previewSeq;
		clearTimeout(previewTimer);
		previewTimer = setTimeout(function () {
			var r = read();
			if (r.delimiter === '' || my !== previewSeq) return;
			call('preview', r).then(function (j) { if (my === previewSeq) { msg(''); showPreview(j); } }).catch(function (e) { msg(e.message, 'danger'); });
		}, 150);
	}
	$('#impFile').addEventListener('change', function () { upload(this.files[0]); });
	var drop = $('#impDrop');
	['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('dragover'); }); });
	['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('dragover'); }); });
	drop.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) upload(e.dataTransfer.files[0]); });
	$('#impDelimiter').addEventListener('change', function () {
		var custom = this.value === 'custom';
		$('#impDelimiterCustom').classList.toggle('d-none', !custom);
		if (custom) $('#impDelimiterCustom').focus(); else reloadPreview();
	});
	$('#impDelimiterCustom').addEventListener('input', function () { if (this.value.length === 1) reloadPreview(); });
	$('#impQuote').addEventListener('change', reloadPreview);
	$('#impHeader').addEventListener('change', reloadPreview);

	// ------------------------------------------------------------------ step 2: table and mapping
	var tableSel = window.TomSelect ? new TomSelect('#impTable',
		{options: TABLES.map(function (t) { return {value: t, text: t === USERS ? tx('imp_u_target') : t}; }), maxOptions: 1000, create: false, allowEmptyOption: true}) : null;
	if (!tableSel) TABLES.forEach(function (t) { $('#impTable').insertAdjacentHTML('beforeend', '<option value="' + esc(t) + '">' + esc(t === USERS ? tx('imp_u_target') : t) + '</option>'); });
	function setTable(t) { if (tableSel) tableSel.setValue(t, true); else $('#impTable').value = t; }

	var colSeq = 0;
	function loadColumns(table, then) {
		if (!table) return;
		var my = ++colSeq;
		busy(true);
		call('columns', {table: table}).then(function (j) {
			if (my !== colSeq) return;                       // another table was chosen meanwhile
			S.table = table; S.columns = j.columns; S.mapping = {};
			$$('.impTableOnly', app).forEach(function (el) { el.classList.toggle('d-none', isUsers()); });
			$$('.impUsersOnly', app).forEach(function (el) { el.classList.toggle('d-none', !isUsers()); });
			if (isUsers()) { $('#impMode').value = 'insert'; $('#impKeyGroup').classList.add('d-none'); }   // users: new logins only
			else limitModes(table);
			buildMapping();
			$('#impMapCard').classList.remove('d-none'); $('#impOptCard').classList.remove('d-none');
			if (then) then(); else if (S.config && S.config.table === table) applyMapConfig(); else autoMap(true);
		}).catch(function (e) { msg(e.message, 'danger'); }).finally(function () { busy(false); });
	}
	if (tableSel) tableSel.on('change', function (v) { loadColumns(v); }); else $('#impTable').addEventListener('change', function () { loadColumns(this.value); });

	function sourceOptions(c) {
		var o = '<option value="">' + esc(tx('imp_none')) + '</option>';
		S.headers.forEach(function (h, i) { if (h !== PROFILE) o += '<option value="csv:' + i + '">' + esc(headLabel(i)) + '</option>'; });
		o += '<option value="const">' + esc(tx('imp_const')) + '</option>';
		if (c.nuid) o += '<option value="nuid">' + esc(tx('imp_nuid')) + '</option>';
		return o;
	}
	function formatOptions() {
		var o = '<option value="">' + esc(tx('imp_fmt_auto')) + '</option>';
		Object.keys(FORMATS).forEach(function (f) {
			var label = f === 'timestamp' ? tx('imp_fmt_timestamp') : f === 'excel' ? tx('imp_fmt_excel') : f.replace('\\T', 'T');
			o += '<option value="' + esc(f) + '">' + esc(label) + ' – ' + esc(FORMATS[f]) + '</option>';
		});
		return o;
	}
	function buildMapping() {
		S.builtFor = JSON.stringify(S.headers);            // mapping rows belong to these CSV columns
		var body = $('#impMapBody'), fopts = formatOptions();
		var nopts = '<option value="">' + esc(tx('imp_same_as')) + '</option><option value=".">1,234.50</option><option value=",">1.234,50</option>';
		body.innerHTML = S.columns.map(function (c) {
			var badges = (c.pk ? '<span class="badge nuFormType nuFormType-launch me-1">' + esc(tx('imp_pk')) + '</span>' : '')
				+ (c.auto ? '<span class="badge nuFormType nuFormType-browse me-1">' + esc(tx('imp_auto')) + '</span>' : '')
				+ (c.required ? '<span class="badge bg-danger-subtle text-danger-emphasis me-1">' + esc(tx('imp_required')) + '</span>' : '');
			var num = c.kind === 'int' || c.kind === 'decimal';
			var date = c.kind === 'date' || c.kind === 'datetime' || c.kind === 'time';
			return '<tr data-col="' + esc(c.name) + '">'
				+ '<td><div class="fw-semibold">' + esc(c.name) + '</div><div class="small text-body-secondary">' + esc(c.type) + '</div>' + badges + '</td>'
				+ '<td class="impSrcCell"><select class="form-select form-select-sm impSrc" aria-label="' + esc(c.name) + '">' + sourceOptions(c) + '</select>'
				+ (c.choices ? '<select class="form-select form-select-sm mt-1 impConst d-none" aria-label="' + esc(tx('imp_const')) + '"><option value="">' + esc(tx('imp_u_choose_level')) + '</option>'
					+ c.choices.map(function (o) { return '<option value="' + esc(o) + '">' + esc(o) + '</option>'; }).join('') + '</select>'
					: '<input type="text" class="form-control form-control-sm mt-1 impConst d-none" aria-label="' + esc(tx('imp_const')) + '">') + '</td>'
				+ '<td>' + (num ? '<select class="form-select form-select-sm impFmt impNumFmt" aria-label="' + esc(c.name) + '">' + nopts + '</select>'
					: date ? '<select class="form-select form-select-sm impFmt" aria-label="' + esc(c.name) + '">' + fopts + '</select><div class="small text-success impFmtInfo"></div>' : '<span class="text-body-secondary small">–</span>') + '</td>'
				+ '<td class="impPrev small"></td></tr>';
		}).join('');
		setKeys(S.columns.filter(function (c) { return c.pk; }).map(function (c) { return c.name; }));
	}
	function rowOf(col) { return $('#impMapBody tr[data-col="' + CSS.escape(col) + '"]'); }
	function setSource(col, src, value, fmt, auto) {
		var tr = rowOf(col);
		if (!tr) return;
		var sel = $('.impSrc', tr), cst = $('.impConst', tr), f = $('.impFmt', tr);
		sel.value = src || '';
		cst.classList.toggle('d-none', sel.value !== 'const');
		if (value !== undefined) cst.value = value;
		sel.classList.toggle('impAutoMapped', !!auto && !!src);
		if (f) {
			if (fmt !== undefined) f.value = fmt;
			if (f.classList.contains('impNumFmt')) { collect(); return; }
			var m = /^csv:(\d+)$/.exec(sel.value), det = m ? S.dates[+m[1]] : '';
			if (m && fmt === undefined && det && !f.value) f.value = det;
			$('.impFmtInfo', tr).textContent = m && det && f.value === det ? tx('imp_detected') : '';
		}
		collect();
	}
	function collect() {
		S.mapping = {};
		$$('#impMapBody tr').forEach(function (tr) {
			var v = $('.impSrc', tr).value, f = $('.impFmt', tr), m = /^csv:(\d+)$/.exec(v);
			if (m) {
				var p = places(S.headers[+m[1]]);
				S.mapping[tr.dataset.col] = {src: 'csv', idx: +m[1], header: S.headers[+m[1]], nth: p.indexOf(+m[1]) + 1, of: p.length, fmt: f ? f.value : ''};
			}
			else if (v === 'const') S.mapping[tr.dataset.col] = {src: 'const', value: $('.impConst', tr).value, fmt: f ? f.value : ''};
			else if (v === 'nuid') S.mapping[tr.dataset.col] = {src: 'nuid'};
			if (S.mapping[tr.dataset.col] && $('.impSrc', tr).classList.contains('impAutoMapped')) S.mapping[tr.dataset.col].auto = 1;
		});
		refreshSample();
	}
	$('#impMapBody').addEventListener('change', function (e) {
		var tr = e.target.closest('tr');
		if (e.target.classList.contains('impSrc')) setSource(tr.dataset.col, e.target.value, undefined, undefined, false);
		else collect();
	});
	$('#impMapBody').addEventListener('input', function (e) { if (e.target.classList.contains('impConst')) collect(); });
	['#impDecimal', '#impEmpty', '#impTrim', '#impNulltext'].forEach(function (s) { $(s).addEventListener('change', refreshSample); });
	$('#impMode').addEventListener('change', function () { $('#impKeyGroup').classList.toggle('d-none', this.value === 'insert'); mapCounters(); });
	$('#impProfile').addEventListener('change', function () { applyProfile(); refreshSample(); });
	/** A file made for re-import is read by fixed rules: the settings they replace are switched off, existing records are updated by their key. */
	function applyProfile() {
		var on = profileOn();
		['#impDecimal', '#impEmpty', '#impTrim', '#impNulltext'].forEach(function (s) { $(s).disabled = on; });
		$$('#impMapBody .impFmt').forEach(function (f) { f.disabled = on; });
		if (on && S.table && $('#impMode').value === 'insert' && (!MODES[S.table] || MODES[S.table].indexOf('update') >= 0)) {
			$('#impMode').value = 'update';
			$('#impKeyGroup').classList.remove('d-none');
			mapCounters();
		}
	}
	/** A column the database counts itself: mapped to the heading of the same name while existing records are updated, never when adding. */
	function mapCounters() {
		var insert = $('#impMode').value === 'insert';
		S.columns.forEach(function (c) {
			if (!c.auto) return;
			var i = S.headers.indexOf(c.name), m = S.mapping[c.name];
			if (insert && m && m.auto) setSource(c.name, '', undefined, undefined, false);
			else if (!insert && !m && i >= 0) { setSource(c.name, 'csv:' + i, undefined, undefined, true); }
		});
	}

	var sampleTimer = null, sampleSeq = 0;
	function refreshSample() {
		clearTimeout(sampleTimer);
		sampleTimer = setTimeout(function () {
			var my = ++sampleSeq;
			$$('#impMapBody .impPrev').forEach(function (td) { if (!S.mapping[td.parentNode.dataset.col]) td.innerHTML = ''; });
			if (!S.table || !Object.keys(S.mapping).length) return;
			call('sample', Object.assign({table: S.table, mapping: S.mapping}, read(), options())).then(function (j) {
				if (my !== sampleSeq) return;
				Object.keys(j.sample).forEach(function (col) {
					var tr = rowOf(col);
					if (!tr) return;
					$('.impPrev', tr).innerHTML = j.sample[col].map(function (p) {
						return p[1] ? '<div class="text-danger" title="' + esc(p[1]) + '"><i class="bi bi-x-circle me-1"></i>' + esc(p[1]) + '</div>' : '<div class="text-truncate impPrevVal">' + esc(p[0]) + '</div>';
					}).join('');
				});
			}).catch(function () {});
		}, 250);
	}

	// ------------------------------------------------------------------ auto-mapping (column names, common prefix, synonyms, similarity)
	var SYN = {
		firstname: ['fname', 'first', 'givenname', 'vorname', 'prenom'], lastname: ['lname', 'last', 'surname', 'familyname', 'nachname', 'familienname', 'nom'],
		name: ['fullname', 'displayname', 'bezeichnung', 'name1'], email: ['emailaddress', 'mail', 'email', 'emailadresse', 'courriel'],
		phone: ['phonenumber', 'tel', 'telephone', 'mobile', 'telefon', 'natel', 'handy'], fax: ['faxnumber', 'telefax'],
		address: ['addr', 'street', 'strasse', 'adresse', 'address1'], city: ['town', 'ort', 'stadt', 'ville'], zip: ['zipcode', 'postalcode', 'postcode', 'plz', 'npa'],
		state: ['province', 'region', 'kanton', 'bundesland'], country: ['nation', 'land', 'pays', 'countrycode'],
		birthdate: ['dob', 'dateofbirth', 'birthday', 'geburtsdatum'], company: ['organization', 'organisation', 'org', 'firma', 'unternehmen'],
		department: ['dept', 'division', 'abteilung'], position: ['jobtitle', 'title', 'funktion', 'role'],
			description: ['desc', 'beschreibung', 'notes', 'notizen', 'remarks', 'bemerkung', 'comment', 'kommentar'],
		status: ['state', 'zustand'], active: ['enabled', 'aktiv', 'isactive'], type: ['category', 'kind', 'kategorie', 'typ', 'art'],
		amount: ['total', 'sum', 'betrag', 'summe', 'value', 'wert'], price: ['preis', 'cost', 'kosten', 'unitprice'], quantity: ['qty', 'count', 'menge', 'anzahl'],
		code: ['number', 'nr', 'no', 'nummer', 'key', 'ref', 'reference', 'kundennummer', 'kundennr', 'customerno', 'customernumber', 'artikelnummer', 'artikelnr', 'itemno'],
			date: ['datum'], created: ['createdat', 'createdon', 'erstellt', 'datecreated'],
		updated: ['updatedat', 'modified', 'modifiedat', 'geaendert', 'lastmodified'], website: ['url', 'web', 'homepage', 'www', 'site'], language: ['lang', 'sprache'],
		loginname: ['login', 'username', 'user', 'userid', 'benutzer', 'benutzername', 'anmeldename', 'identifiant'], password: ['passwort', 'pw', 'pwd', 'pass', 'kennwort', 'motdepasse'],
		accesslevel: ['access', 'level', 'accesscode', 'zugriff', 'zugriffsebene', 'zugriffsstufe', 'niveau'],
			expireson: ['expires', 'expiry', 'gultigbis', 'expiration', 'validuntil', 'gueltigbis', 'ablauf', 'ablaufdatum', 'enddate'],
		credit: ['creditlimit', 'kredit', 'kreditlimite', 'kreditlimit', 'limit'], since: ['customersince', 'kundeseit', 'seit', 'startdate'], note: ['notes', 'notiz', 'bemerkung']
	};
	function norm(s) {
		return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/ß/g, 'ss').replace(/[^a-z0-9]+/g, '');
	}
	function prefix(cols) {                 // nuBuilder habit: all columns start with "cus_", "ord_" …
		var parts = cols.map(function (c) { var m = /^([a-z0-9]{2,5})_/i.exec(c.name); return m ? m[1].toLowerCase() + '_' : ''; }).filter(Boolean);
		if (parts.length < Math.max(2, cols.length / 2)) return '';
		var freq = {}; parts.forEach(function (p) { freq[p] = (freq[p] || 0) + 1; });
		var best = Object.keys(freq).sort(function (a, b) { return freq[b] - freq[a]; })[0];
		return freq[best] >= parts.length / 2 ? best : '';
	}
	function lev(a, b) {
		var m = [], i, j;
		for (i = 0; i <= b.length; i++) m[i] = [i];
		for (j = 0; j <= a.length; j++) m[0][j] = j;
		for (i = 1; i <= b.length; i++) for (j = 1; j <= a.length; j++) m[i][j] = b[i - 1] === a[j - 1] ? m[i - 1][j - 1] : Math.min(m[i - 1][j - 1], m[i][j - 1], m[i - 1][j]) + 1;
		return m[b.length][a.length];
	}
	function group(n) { var g = n; Object.keys(SYN).forEach(function (k) { if (k === n || SYN[k].indexOf(n) !== -1) g = k; }); return g; }
	/** A synonym of the column inside a compound header: "Kreditlimite" ⊃ "kredit", "Kunde seit" ⊃ "seit". */
	function synInside(d, c) {
		var g = group(d), words = [g].concat(SYN[g] || []);
		return words.some(function (w) { return w.length >= 4 && c.indexOf(w) !== -1; });
	}
	function score(dbName, pre, csvName, label) {
		if (label && norm(label) && norm(label) === norm(csvName)) return 1;   // column title of the user import template
		var raw = norm(dbName), d = norm(pre && dbName.toLowerCase().indexOf(pre) === 0 ? dbName.slice(pre.length) : dbName), c = norm(csvName);
		if (!c) return 0;
		if (c === raw) return 1;
		if (c === d) return 0.97;
		var ds = d.replace(/(id|code|nr|no)$/, ''), cs = c.replace(/(id|code|nr|no)$/, '');
		if (ds && ds === cs) return 0.9;
		if (group(d) === group(c)) return 0.88;
		if (synInside(d, c)) return 0.78;
		if (d.length > 2 && c.length > 2 && (c.indexOf(d) !== -1 || d.indexOf(c) !== -1)) return 0.75 * Math.min(d.length, c.length) / Math.max(d.length, c.length) + 0.1;
		var sim = 1 - lev(d, c) / Math.max(d.length, c.length);
		return sim >= 0.75 ? sim * 0.8 : 0;
	}
	function autoMap(quiet) {
		if (!S.columns.length) return;
		var pre = prefix(S.columns), used = {}, pairs = [];
		S.columns.forEach(function (c) { if (!c.auto) S.headers.forEach(function (h,
			i) { if (h === PROFILE) return; var s = S.profile ? (h === c.name ? 1 : 0) : Math.max(score(c.name, pre, h, c.label), c.alias ? score(c.name, pre, h, c.alias) : 0); if (s >= 0.6) pairs.push([s, c, i]); }); });
		pairs.sort(function (a, b) { return b[0] - a[0]; });                       // best pairs first, each CSV column once
		var done = {}, n = 0;
		pairs.forEach(function (p) {
			if (done[p[1].name] || used[p[2]]) return;
			done[p[1].name] = used[p[2]] = true; n++;
			setSource(p[1].name, 'csv:' + p[2], undefined, undefined, true);
		});
		S.columns.forEach(function (c) { if (!done[c.name] && c.nuid && c.pk) { setSource(c.name, 'nuid', undefined, undefined, true); n++; } });   // nuBuilder ids
		collect();
		applyProfile();
		mapCounters();
		if (!quiet || n) msg(S.profile && !isUsers() ? tx('imp_profile_hint', Object.keys(S.mapping).length) :n ? tx('imp_auto_mapped', n) : tx('imp_nothing_mapped'), n ? 'success' : 'warning');
	}

	// ------------------------------------------------------------------ configuration (JSON)
	function configObject() {
		return {nunextImport: 2, created: new Date().toISOString(), table: S.table, read: Object.assign(read(), {enc: S.enc}), options: options(), mapping: S.mapping, headers: S.headers};
	}
	function applyReadConfig() {
		var r = S.config.read || {};
		if (r.delimiter && S.sheet === null) {               // a spreadsheet is always read as the CSV written on the server
			var known = $('#impDelimiter option[value="' + CSS.escape(r.delimiter) + '"]');
			$('#impDelimiter').value = known ? r.delimiter : 'custom';
			$('#impDelimiterCustom').classList.toggle('d-none', !!known);
			if (!known) $('#impDelimiterCustom').value = r.delimiter;
		}
		if (r.quote && S.sheet === null) $('#impQuote').value = r.quote;
		if (r.header !== undefined) $('#impHeader').checked = r.header !== '0';
		if (r.enc && S.sheet === null && r.enc !== S.enc) changeEncoding(r.enc); else reloadPreview();
	}
	function applyMapConfig() {
		var c = S.config, o = c.options || {}, n = 0, ask = [];
		Object.keys(c.mapping || {}).forEach(function (col) {
			var m = c.mapping[col];
			if (!rowOf(col)) return;
			if (m.src === 'csv') {
				var idx = m.header !== undefined ? findHeader(m, c.headers) : -1;      // by header name and its place, else by position
				if (idx < 0 && places(m.header).length) ask.push(m.header);
				if (idx < 0 && m.idx < S.headers.length && !(c.headers && c.headers.length)) idx = m.idx;
				if (idx >= 0) { setSource(col, 'csv:' + idx, undefined, m.fmt || '', false); n++; }
			} else if (m.src === 'const') { setSource(col, 'const', m.value || '', m.fmt || '', false); n++; }
			else if (m.src === 'nuid') { setSource(col, 'nuid', undefined, undefined, false); n++; }
		});
		if (o.key) setKeys(String(o.key).split(','));
		['mode', 'decimal', 'nulltext',
			'empty'].forEach(function (k) { if (o[k] !== undefined && $('#imp' + k.charAt(0).toUpperCase() + k.slice(1))) $('#imp' + k.charAt(0).toUpperCase() + k.slice(1)).value = o[k]; });
		if (o.on_error) $('#impOnError').value = o.on_error;
		if (o.trim !== undefined) $('#impTrim').checked = o.trim !== '0';
		if (o.audit !== undefined) $('#impAudit').checked = o.audit !== '0';
		if (isUsers()) $('#impMode').value = 'insert'; else limitModes(S.table);   // a loaded configuration cannot pick a mode the items forbid
		$('#impKeyGroup').classList.toggle('d-none', $('#impMode').value === 'insert');
		collect();
		applyProfile();
		msg(tx('imp_config_applied', n) + (ask.length ? ' ' + tx('imp_dup_ask', ask.join(', ')) : ''), ask.length ? 'warning' : 'success');
	}
	$('#impConfigFile').addEventListener('change', function () {
		var f = this.files[0], input = this;
		if (!f) return;
		f.text().then(function (txt) {
			var c = JSON.parse(txt);
			if (!c || typeof c !== 'object' || !c.mapping) throw new Error('format');
			S.config = c;
			$('#impConfigInfo').textContent = tx('imp_config_loaded', f.name + (c.table ? ' → ' + c.table : ''));
			if (S.headers.length) applyReadConfig();
		}).catch(function () { msg(tx('imp_config_bad'), 'danger'); }).finally(function () { input.value = ''; });
	});
	function download(name, text, type) { NuUtil.save(text, name, type); }

	// ------------------------------------------------------------------ step 3: check and import
	function card(label, value, cls) {
		return '<div class="col-6 col-lg-3"><div class="card shadow-sm h-100"><div class="card-body py-3"><div class="small text-body-secondary">' + esc(label)
			+ '</div><div class="fs-3 fw-semibold ' + cls + '">' + Number(value).toLocaleString() + '</div></div></div></div>';
	}
	function showResult(j, imported) {
		S.lastResult = j;
		var users = isUsers();
		$('#impSummary').innerHTML = users
			? card(tx('imp_sum_insert'), j.inserted, 'text-success') + card(tx('imp_sum_skipped'), j.skipped, j.skipped ? 'text-info' : 'text-body-secondary')
				+ card(tx('imp_u_welcome_n'), j.welcome, j.welcome ? 'text-primary' : 'text-body-secondary') + card(tx('imp_sum_failed'), j.failed, j.failed ? 'text-danger' : 'text-body-secondary')
			: card(tx('imp_sum_insert'), j.inserted, 'text-success') + card(tx('imp_sum_update'), j.updated, 'text-primary')
				+ card(tx('imp_sum_unchanged'), j.unchanged, 'text-body-secondary') + card(tx('imp_sum_failed'), j.failed, j.failed ? 'text-danger' : 'text-body-secondary');
		var sk = $('#impSkipped');
		sk.classList.toggle('d-none', !(users && (j.skipped || j.random)));
		sk.innerHTML = users ? (j.skipped ? '<div><i class="bi bi-person-dash me-1"></i>' + esc(tx('imp_u_skipped', j.skipped)) + '</div><div class="small mt-1 text-break">'
			+ (j.skipped_logins || []).map(function (s) { return esc(s.login) + ' <span class="text-body-secondary">(' + s.line + ')</span>'; }).join(', ') + '</div>' : '')
			+ (j.random ? '<div class="small' + (j.skipped ? ' mt-2' : '') + '"><i class="bi bi-key me-1"></i>' + esc(tx('imp_u_random_n', j.random)) + '</div>' : '') : '';
		var res = $('#impResult'), stop = $('#impOnError').value === 'stop';
		res.className = 'alert';
		if (imported) {
			res.classList.add(j.rolled_back ? 'alert-danger' : 'alert-success');
			res.textContent = j.rolled_back ? tx('imp_rolled_back') : users ? tx('imp_u_done', j.inserted.toLocaleString()) : tx('imp_done', (j.inserted + j.updated).toLocaleString(), S.table);
		} else {
			res.classList.add(j.failed ? (stop ? 'alert-danger' : 'alert-warning') : 'alert-success');
			res.textContent = j.failed ? tx('imp_check_errors', j.failed.toLocaleString()) : tx('imp_check_ok', j.rows.toLocaleString());
		}
		var eb = $('#impErrBody');
		eb.innerHTML = j.errors.map(function (e) {
			return '<tr><td>' + e.line + '</td><td>' + esc(e.column) + '</td><td class="text-break">' + esc(e.value) + '</td><td class="text-danger">' + esc(e.message) + '</td></tr>';
		}).join('') + (j.failed > j.errors.length ? '<tr><td colspan="4" class="text-body-secondary">' + esc(tx('imp_more_errors', j.errors.length)) + '</td></tr>' : '');
		$('#impErrCard').classList.toggle('d-none', !j.errors.length);
		var done = imported && !j.rolled_back;
		$('#impGo').classList.toggle('d-none', done);
		$('#impGo').disabled = !imported && j.failed > 0 && stop || (j.inserted + j.updated === 0);
		$('#impNew').classList.toggle('d-none', !done);
		$('#impSaveAfter').classList.toggle('d-none', !done);
		$$('[data-imp="to2"]', $('.impStep[data-step="3"]')).forEach(function (b) { b.classList.toggle('d-none', done); });
	}
	function runImport(action) {
		if (!S.table) { msg(tx('imp_choose_table'), 'warning'); return; }
		if (!Object.keys(S.mapping).length) { msg(tx('imp_nothing_mapped'), 'warning'); return; }
		if ($('#impMode').value !== 'insert' && !isUsers() && (!keys().length || keys().some(function (k) { return !S.mapping[k]; }))) { msg(tx('imp_key_needed'), 'warning'); return; }
		msg(tx('imp_working'), 'info');
		busy(true);
		call(action, Object.assign({table: S.table, mapping: S.mapping}, read(), options())).then(function (j) {
			busy(false);                                      // first: the result decides which buttons stay disabled
			msg('');
			step(3);
			showResult(j, action === 'import');
		}).catch(function (e) { busy(false); msg(e.message, 'danger'); });
	}

	// ------------------------------------------------------------------ buttons
	app.addEventListener('click', function (e) {
		var b = e.target.closest('[data-imp]');
		if (!b || b.disabled) return;
		var a = b.getAttribute('data-imp');
		if (a === 'to1') step(1);
		else if (a === 'to2') {
			if (!S.headers.length) return;
			step(2);
			if (!S.table && S.config && S.config.table && TABLES.indexOf(S.config.table) !== -1) { setTable(S.config.table); loadColumns(S.config.table); }
			else if (!S.table && TARGET && TABLES.indexOf(TARGET) !== -1) { setTable(TARGET); loadColumns(TARGET); }   // users list → Import…
			else if (S.table && S.builtFor !== JSON.stringify(S.headers)) {   // other columns (separator, header row): rebuild, keep what still fits
				var keep = S.mapping, key = keys(), ask = [];
				buildMapping();
				Object.keys(keep).forEach(function (c) { var m = keep[c],
					i = m.src === 'csv' ? findHeader(m) : -1; if (m.src === 'csv' && i < 0 && places(m.header).length) ask.push(m.header); setSource(c, m.src === 'csv' ? (i >= 0 ? 'csv:' + i : '') : m.src, m.value, m.fmt, false); });
				if (key.length) setKeys(key);
				applyProfile();
				if (ask.length) msg(tx('imp_dup_ask', ask.join(', ')), 'warning');
			}
		}
		else if (a === 'automap') autoMap(false);
		else if (a === 'clear') { $$('#impMapBody tr').forEach(function (tr) { setSource(tr.dataset.col, '', '', '', false); }); msg(tx('imp_cleared'), 'info'); }
		else if (a === 'check') runImport('check');
		else if (a === 'import') { if (window.confirm(tx('imp_confirm', S.name, isUsers() ? tx('imp_u_target') : S.table))) runImport('import'); }
		else if (a === 'saveconfig') download('csv-import-' + (S.table || 'config') + '.json', JSON.stringify(configObject(), null, 2), 'application/json');
		else if (a === 'errcsv' && S.lastResult) {
			var q = function (v) { v = String(v); if (/^\s*[=+\-@]/.test(v) && !/^\s*[+-]?[\d.,]+\s*$/.test(v)) v = "'" + v;      // never run as a formula
				 return /[";\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
			var lines = [[tx('imp_line'), tx('imp_column'), tx('imp_value'), tx('imp_message')].map(q).join(';')]
				.concat(S.lastResult.errors.map(function (er) { return [er.line, er.column, er.value, er.message].map(q).join(';'); }));
			download('csv-import-errors.csv', '﻿' + lines.join('\r\n'), 'text/csv');
		}
		else if (a === 'restart') {
			if (S.file) call('discard', {}).catch(function () {});
			S.file = null; previewSeq++; S.profile = false; S.headers = []; S.rows = []; S.table = ''; S.mapping = {}; S.columns = [];
			setTable(''); $('#impMapBody').innerHTML = '';
			['#impFileCard', '#impMapCard', '#impOptCard'].forEach(function (s) { $(s).classList.add('d-none'); });
			msg(''); step(1);
		}
	});
})();
