	// =================================================================== the draft bar's Discard, right on the form page
	// The bar of an unpublished draft (pages/nuform.php #nuDraftOpenBar): Discard asks here and discards the draft through the design API
	// (draft.discard) – no detour through design mode. The page then reloads without the bar; an error is shown and the link's own way
	// (design mode with dsdiscard) stays as the fallback when the dialogue helper is missing.
	(function () {
		document.addEventListener('click', function (e) {
			var a = e.target && e.target.closest ? e.target.closest('#nuDraftOpenDiscard[data-draft]') : null;
			if (!a || typeof window.nuConfirmAsk !== 'function' || !window.NuUtil) return;
			e.preventDefault();
			window.nuConfirmAsk(a.getAttribute('data-ask'), function () {
				a.classList.add('disabled');
				NuUtil.post('index.php?p=builderapi', {action: 'draft.discard', form_id: a.getAttribute('data-form'), draft_id: a.getAttribute('data-draft')})
					.then(function (j) {
						if (!j || !j.ok) throw new Error((j && j.error) || 'Error');
						var bar = document.getElementById('nuDraftOpenBar');
						if (bar) bar.remove();
						NuUtil.toast(a.getAttribute('data-done'), true);
					})
					.catch(function (x) { a.classList.remove('disabled'); NuUtil.toast(x.message || 'Error', false); });
			}, a.getAttribute('data-ok'), 'btn btn-danger');
		});
	})();

