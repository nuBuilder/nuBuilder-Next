/* App cloner (pages/nuappcloner.php): show / hide the parts that apply, table filter, confirmation before a real run and before Delete. */
(function () {
	'use strict';
	var form = document.getElementById('acForm');
	if (!form) return;
	var $ = function (s) { return document.querySelector(s); };
	function sync() {
		var same = $('#acSame'), all = $('#acAll'), files = $('#acFiles');   // SQLite source: no login switch / table choice
		if ($('#acLogin')) $('#acLogin').hidden = !!same && same.checked;
		if ($('#acTablesBox')) { $('#acTablesBox').hidden = !all || all.checked; count(); }
		if ($('#acFilesBox')) $('#acFilesBox').hidden = !files || !files.checked;
	}
	var rows = Array.prototype.slice.call(document.querySelectorAll('.nuAcTable')), json = $('#acTablesJson');
	// the chosen tables go as one field: a box each would be cut off by the server's limit for form fields (max_input_vars)
	rows.forEach(function (r) { r.querySelector('input').removeAttribute('name'); });
	function chosen() { return rows.map(function (r) { return r.querySelector('input'); }).filter(function (c) { return c.checked; }).map(function (c) { return c.value; }); }
	function count() {
		if (!json) return;
		var all = $('#acAll').checked, list = chosen();
		json.disabled = all;
		json.value = all ? '' : JSON.stringify(list);
		var box = $('#acTablesCount');
		box.textContent = box.getAttribute('data-text').replace('%s', list.length).replace('%s', rows.length);
	}
	form.addEventListener('change', sync);
	sync();

	if ($('#acTableFilter')) $('#acTableFilter').addEventListener('input', function () {
		var q = this.value.trim().toLowerCase();
		rows.forEach(function (r) { r.classList.toggle('d-none', q !== '' && r.getAttribute('data-name').indexOf(q) < 0); });
	});
	if ($('#acTableFilter')) $('#acTableFilter').addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
	var mark = function (on) { rows.forEach(function (r) { if (!r.classList.contains('d-none')) r.querySelector('input').checked = on; }); count(); };
	if ($('#acTablesOn')) $('#acTablesOn').addEventListener('click', function () { mark(true); });
	if ($('#acTablesOff')) $('#acTablesOff').addEventListener('click', function () { mark(false); });

	/** The browser only shows that a file arrived: ask whether it is whole, and say what is missing in it. */
	var watching = 0;
	function watchExport(b) {
		var field = $('#acExportId'), id = field.value, mine = ++watching;
		var url = b.getAttribute('data-url').replace(/&exported=.*$/, '') + '&exported=' + encodeURIComponent(id);
		// the next download gets a number of its own (after this form was sent)
		setTimeout(function () { field.value = Math.random().toString(16).slice(2) + Date.now().toString(16); }, 0);
		(function ask(wait) {
			setTimeout(function () {
				if (mine !== watching) return;
				NuUtil.get(url).then(function (r) {
					if (mine !== watching) return;
					if (!r || !r.done) { ask(Math.min(wait + 500, 5000)); return; }
					NuUtil.toast(r.text, r.ok, {ms: r.ok ? 8000 : 120000});
				}).catch(function () { ask(5000); });
			}, wait);
		}(1000));
	}

	// a real run changes another database / folder: ask once (with what will be emptied)
	form.addEventListener('submit', function (e) {
		var b = e.submitter;
		if (b && b.hasAttribute('data-confirm-submit')) {                 // Delete (saved configuration)
			if (!window.confirm(b.getAttribute('data-confirm-submit'))) e.preventDefault();
			return;
		}
		if (b && b.value === 'export') { watchExport(b); return; }
		if (!b || b.value !== 'run') return;
		var msg = form.getAttribute('data-confirm-run') || 'Run?';
		var extra = [];
		if ($('#acMode').value === 'clear' && $('#acForm [name="parts[]"]:checked, #acForm [name="parts[]"][type=hidden]')) extra.push('• ' + $('#acMode').selectedOptions[0].textContent + ': ' + $('#acDb').value);
		if ($('#acFiles') && $('#acFiles').checked && $('#acFMode').value === 'clear') extra.push('• ' + $('#acFMode').selectedOptions[0].textContent + ': ' + $('#acTgt').value);
		if (!window.confirm(msg + (extra.length ? '\n\n' + extra.join('\n') : ''))) e.preventDefault();
	});
})();
