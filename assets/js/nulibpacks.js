/* Library packs (update page tab Libraries): the tick in the header (first the libraries with an update, then all, then none) and
   the buttons for the ticked libraries. */
(function () {
	'use strict';
	var all = document.getElementById('lpAll');
	if (!all) return;
	var boxes = Array.prototype.slice.call(document.querySelectorAll('#lpTable input[name="slots[]"]'));
	var bulk = Array.prototype.slice.call(document.querySelectorAll('[data-lp-bulk]'));
	function sync() {
		var n = boxes.filter(function (b) { return b.checked; }).length;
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
	boxes.forEach(function (b) { b.addEventListener('change', sync); });
	sync();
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
