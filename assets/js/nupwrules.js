/* nuBuilder Next – password policy checklist (NuPwPolicy::rulesHtml): ticks length and character classes while typing.
   Leaked passwords and the login / name rule are checked on saving. */
(function () {
	'use strict';
	function setup(box) {
		var field = document.getElementById(box.getAttribute('data-for'));
		if (!field || box.nuPwDone) return;
		box.nuPwDone = true;
		var min = +box.getAttribute('data-min') || 8;
		var tests = {
			len: function (v) { return Array.from(v).length >= min; },
			upper: function (v) { return /\p{Lu}/u.test(v); },
			lower: function (v) { return /\p{Ll}/u.test(v); },
			max: function (v) { return new TextEncoder().encode(v).length <= (+(box.querySelector('li[data-rule=max]') || box).getAttribute('data-max') || 72); },   // bytes: é counts as 2, ก as 3
			digit: function (v) { return /\d/.test(v); },
			symbol: function (v) { return /[^\p{L}\p{N}]/u.test(v); }
		};
		function run() {
			var v = field.value;
			box.classList.toggle('nuPwTyping', v !== '');
			if (box.hasAttribute('data-on-type')) box.hidden = v === '';     // user form: only once something is typed
			box.querySelectorAll('li[data-rule]').forEach(function (li) {
				var ok = v !== '' && tests[li.getAttribute('data-rule')](v);
				if (li.getAttribute('data-rule') === 'max') li.hidden = v === '' || ok;      // only when it is broken
				li.classList.toggle('nuPwOk', ok);
				li.classList.toggle('nuPwBad', v !== '' && !ok);
				li.querySelector('i').className = 'bi ' + (v === '' ? 'bi-dot' : (ok ? 'bi-check-circle-fill' : 'bi-x-circle')) ;
			});
		}
		field.addEventListener('input', run);
		run();
	}
	function all() { document.querySelectorAll('.nuPwRules[data-for]').forEach(setup); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', all); else all();
})();
