/* Library packs (update page tab Libraries): the tick in the header (first the libraries with an update, then all, then none) and
   the buttons for the ticked libraries. Phones: one line per library, the updates are ticked from the start. */
(function () {
	'use strict';
	var all = document.getElementById('lpAll');
	if (!all) return;
	var boxes = Array.prototype.slice.call(document.querySelectorAll('#lpTable input[name="slots[]"]'));
	var bulk = Array.prototype.slice.call(document.querySelectorAll('[data-lp-bulk]'));
	var phone = window.matchMedia('(max-width: 575.98px)').matches;
	var go = document.getElementById('lpInstallSel');
	if (phone && go) { go.classList.remove('btn-outline-secondary'); go.classList.add('btn-primary'); }      // the main button there
	function sync() {
		var on = boxes.filter(function (b) { return b.checked; }), n = on.length;
		if (go) {                                          // phones: "Update selected (2)", with a library that is not installed "Install / update …"
			var upd = phone && on.every(function (b) { return b.hasAttribute('data-lp-here'); });
			go.querySelector('.nuLpSelAny').classList.toggle('d-none', upd);
			go.querySelector('.nuLpSelUpd').classList.toggle('d-none', !upd);
			go.querySelector('.nuLpSelN').textContent = n ? ' (' + n + ')' : '';
		}
		bulk.forEach(function (b) { b.disabled = n === 0; });
		all.checked = n > 0 && n === boxes.length;
		all.indeterminate = n > 0 && n < boxes.length;
	}
	all.addEventListener('change', function () {
		var n = boxes.filter(function (b) { return b.checked; }).length;
		var upd = n === 0 && boxes.some(function (b) { return b.hasAttribute('data-lp-update'); });
		boxes.forEach(function (b) { b.checked = upd ? b.hasAttribute('data-lp-update') : n < boxes.length; });
		sync();
	});
	boxes.forEach(function (b) { b.addEventListener('change', sync); if (phone && b.hasAttribute('data-lp-update')) b.checked = true; });
	sync();
	// exactly the libraries of "Update all" are ticked (phones have no such button): the same question, old → new version
	var every = document.getElementById('lpAllForm');
	if (phone && go && every) go.addEventListener('click', function (e) {
		if (!boxes.every(function (b) { return b.checked === b.hasAttribute('data-lp-update'); })) return;
		e.preventDefault();
		every.requestSubmit(document.getElementById('lpUpdateAll'));
	});
	var up = document.getElementById('lpUploadOpen');      // phones: the upload is closed until the menu opens it
	if (up) up.addEventListener('click', function () {
		document.querySelector('.nuLpUpload').classList.add('nuOpen');
		var f = document.getElementById('lpUpload');
		f.scrollIntoView({ block: 'center' });
		f.focus({ preventScroll: true });
	});
})();

/* Update all: asks first, with old → new version of every library. */
(function () {
	'use strict';
	var f = document.getElementById('lpAllForm');
	if (!f) return;
	f.addEventListener('submit', function (e) {
		if (f.dataset.confirmed === '1' || !window.nuConfirmAsk) return;
		e.preventDefault();
		window.nuConfirmAsk(f.dataset.ask, function () {
			f.dataset.confirmed = '1';
			f.requestSubmit(document.getElementById('lpUpdateAll'));
		}, f.dataset.ok, 'btn btn-primary', { title: f.dataset.title, details: JSON.parse(f.dataset.lines), note: f.dataset.note });
	});
})();

/* Remove older versions: the button works only while a version is ticked. */
(function () {
	'use strict';
	Array.prototype.forEach.call(document.querySelectorAll('.nuLpOldDlg'), function (dlg) {
		var go = dlg.querySelector('.nuLpOldGo');
		var boxes = Array.prototype.slice.call(dlg.querySelectorAll('.nuLpOldChk'));
		function sync() { go.disabled = !boxes.some(function (b) { return b.checked; }); }
		boxes.forEach(function (b) { b.addEventListener('change', sync); });
		sync();
	});
})();
