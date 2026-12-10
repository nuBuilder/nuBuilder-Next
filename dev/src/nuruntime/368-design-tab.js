	// =================================================================== design mode opens on the tab the form shows
	// A link into design mode of this form (Design button, its phone copy in ⋮, "Continue designing" of the draft bar …) gets
	// dstab=<id of the tab shown now> when it is followed – design mode then starts on that tab, also where the tab restore of
	// the page would not apply (launch forms without a record id, design mode opened from another page's link to this form)
	(function () {
		var dsTab = function (e) {
			var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
			if (!a || !N.form || !N.form.id) return;
			var u;
			try { u = new URL(a.getAttribute('href'), window.location.href); } catch (x) { return; }
			if (u.origin !== window.location.origin || u.searchParams.get('p') !== 'form' || u.searchParams.get('design') !== '1'
				|| u.searchParams.get('f') !== N.form.id) return;
			var tb = document.querySelector('#nuTabHolder .nuTab.active[data-nu-tab-id]');
			var id = tb ? tb.getAttribute('data-nu-tab-id') : '';
			if (!id || tb === document.querySelector('#nuTabHolder .nuTab[data-nu-tab-id]')) { u.searchParams.delete('dstab'); }   // the first tab: nothing to add
			else u.searchParams.set('dstab', id);
			a.setAttribute('href', u.pathname + u.search + u.hash);
		};
		document.addEventListener('click', dsTab, true);
		document.addEventListener('auxclick', dsTab, true);   // middle click = new tab
	})();

