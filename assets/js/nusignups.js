/* nuBuilder Next: Settings → Sign-in & security → Registration (pages/nusignups.php) – rows of the e-mail domains; choosing "Anyone"
 * proposes the approval (once, while the page is open). */
(function () {
	'use strict';
	var body = document.querySelector('#suRules tbody'), add = document.getElementById('suRuleAdd'), form = document.getElementById('suSet');
	function clear(tr) { tr.querySelectorAll('input').forEach(function (i) { i.value = ''; }); tr.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; }); }
	if (add && body) add.addEventListener('click', function () {
		var row = body.querySelector('tr.suRule:last-child').cloneNode(true);
		clear(row);
		body.appendChild(row);
		row.querySelector('input').focus();
	});
	if (body) body.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('.suRuleDel');
		if (!b) return;
		var tr = b.closest('tr');
		if (body.querySelectorAll('tr.suRule').length > 1) tr.remove(); else clear(tr);
		if (form) form.dispatchEvent(new Event('change', {bubbles: true}));
	});
	var any = document.getElementById('suWho_anyone'), appr = document.getElementById('suApproval'), proposed = any && any.checked;
	if (any && appr) any.addEventListener('change', function () { if (any.checked && !proposed) { proposed = true; appr.checked = true; } });
}());
