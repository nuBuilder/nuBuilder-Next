	// =================================================================== calculations
	var calculating = false;
	/** A calculation reads the rows of a sub-form that could not be read from the database: no result instead of a total of nothing. */
	function needRows(sf) {
		if (calculating && ((N.subforms || {})[sf] || {}).failed) throw new Error(M.sf_failed);
	}
	/** A calculation without a result keeps the value the field has, says so at the field and is not saved (nuBuilder Forte stops there too). */
	function calcState(el, error) {
		var was = el.classList.contains('nuCalcError');
		if (!error && !was) return;
		if (error && !was) { reportError(error, 'calc ' + el.id); el.nuTitle = el.getAttribute('title'); }
		el.classList.toggle('nuCalcError', !!error);
		if (error) { el.setAttribute('title', String(M.calc_error).replace('%s', error)); el.setAttribute('aria-invalid', 'true'); return; }
		el.removeAttribute('aria-invalid');
		if (el.nuTitle) el.setAttribute('title', el.nuTitle); else el.removeAttribute('title');
	}
	api('nuTotal', function (path) {
		path = String(path);
		var dot = path.indexOf('.');
		var toNum = function (el) {
			if (!el) return 0;
			var f = el.getAttribute('data-nu-format');
			var v = f ? removeFormatting(el.value, f) : el.value;
			var n = parseFloat(String(v).replace(',', '.'));
			return isNaN(n) ? 0 : n;
		};
		if (dot < 0) return toNum(g(path));
		var sf = path.substring(0, dot), field = path.substring(dot + 1), sum = 0;
		needRows(sf);
		$('#' + sf + ' .nuSubformRow').each(function () {
			var p = this.getAttribute('data-nu-prefix');
			var del = g(p + 'nuDelete');
			if (del && del.checked) return;
			sum += toNum(g(p + field));
		});
		return Math.round(sum * 1e6) / 1e6;
	});

	api('nuCalculateForm', function (setAsEdited) {
		if (window.nuEnableCalculation === false) return;
		var f = $('[data-nu-formula]').toArray().sort(function (a, b) {
			var A = a.closest('.nuSubform') ? 0 : 1000, B = b.closest('.nuSubform') ? 0 : 1000;
			return (parseInt(a.getAttribute('data-nu-calc-order'), 10) + A) - (parseInt(b.getAttribute('data-nu-calc-order'), 10) + B);
		});
		f.forEach(function (el) {
			var formula = el.getAttribute('data-nu-formula');
			if (!formula) return;
			var v = 0;
			calculating = true;
			try { v = new Function('return (' + formula + ');')(); }   // eslint-disable-line no-new-func
			catch (x) { calcState(el, x.message); return; }
			finally { calculating = false; }
			calcState(el, '');
			var fixed = addFormatting(v, el.getAttribute('data-nu-format'));
			// the blank new row of a sub-form stays blank: its calc value does not make it an edited row (nuBuilder 4.9)
			var blankRow = el.closest('.nuNewRow');
			if (el.value !== fixed) { el.value = fixed; if (setAsEdited !== false && !blankRow) markEdited(el); }
			el.classList.toggle('nuNegative', NuFormatLib.cssClass(v, el.getAttribute('data-nu-format')) !== '');
			if (window.nuCalculated) { try { window.nuCalculated(el, v, fixed); } catch (x) { reportError(x.message, 'nuCalculated'); } }
		});
	});

