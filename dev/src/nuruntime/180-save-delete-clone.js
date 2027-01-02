	// =================================================================== save / delete / clone
	/** The value the server drew into a field ('' when it came empty) – the browser fills colour, range and selects by itself. */
	function startValue(el) {
		if (el.type === 'checkbox') return el.defaultChecked ? '1' : '';
		if (el.tagName === 'SELECT') { for (var i = 0; i < el.options.length; i++) if (el.options[i].defaultSelected) return el.options[i].value; return ''; }
		if (el.tagName === 'TEXTAREA') return el.defaultValue;
		return el.getAttribute('value') || '';
	}
	/** nuBuilder saves a field of a new record only when it was edited or came with a value (core/nuform.js marks those as edited):
	 *  an untouched empty field is not sent, so its column keeps the default / NULL. */
	function untouchedNew(el) { return !el.classList.contains('nuEdited') && startValue(el) === '' && !recalculated(el); }
	/** A calculation whose result is not the stored value: saved with the record, as nuBuilder Forte (it writes every calculation) – the
	 *  table then holds the total that the form shows. Not a reason to ask when leaving, and not in the blank row of a sub-form. */
	function recalculated(el) {
		return el.hasAttribute('data-nu-formula') && window.nuEnableCalculation !== false && el.value !== el.defaultValue && !el.closest('.nuNewRow')
			&& !el.classList.contains('nuCalcError');
	}

	function subformPayload() {
		var out = {};
		Object.keys(N.subforms || {}).forEach(function (sf) {
			var info = N.subforms[sf], rows = [];
			$('#' + sf + ' .nuSubformRow').each(function () {
				var p = this.getAttribute('data-nu-prefix'), values = {}, edited = [], newRow = !this.getAttribute('data-nu-primary-key');
				info.fields.forEach(function (f) {
					var el = g(p + f);
					if (!el) return;
					var noCalc = el.classList.contains('nuCalcError');                  // a calculation without a result: the stored value stays
					if (newRow && noCalc) return;
					if (newRow && untouchedNew(el)) return;                     // new row: as nuBuilder
					values[f] = rawValue(el);
					if (!noCalc && el.classList.contains('nuEdited') || (!newRow && recalculated(el))) edited.push(f);
				});
				var del = g(p + 'nuDelete');
				var pk = this.getAttribute('data-nu-primary-key') || '';
				if (pk === '' && !edited.length) return;                      // untouched blank row
				rows.push({pk: pk, values: values, edited: edited, deleted: del && del.checked ? 1 : 0});
			});
			out[sf] = {rows: rows};
		});
		return out;
	}

	// A save without an answer: the entries stay in the form and the person decides when to send them again. The server may have saved
	// before the connection broke – each save carries an id, the same content keeps it (NuSaveOnce answers with the first result), and
	// changed content names the ids that got no answer.
	var lostSaves = [];
	function saveTicket(payload) {
		delete payload.save_id; delete payload.save_prev;
		var sig = JSON.stringify(payload), same = lostSaves.filter(function (l) { return l.sig === sig; })[0];
		var id = same ? same.id : Date.now().toString(36) + Math.random().toString(36).slice(2, 12) + Math.random().toString(36).slice(2, 12);
		payload.save_id = id;
		payload.save_prev = lostSaves.filter(function (l) { return l.id !== id; }).map(function (l) { return l.id; });
		return {id: id, sig: sig};
	}
	function noConnection(again) {
		var title = M.net_title, text = M.net_kept;
		if (!$.confirm) { if (window.confirm(title + '\n\n' + text + '\n\n' + M.net_retry + '?')) again(); return; }
		var back = function () { $('#nuNoConnection .nuNetBack').prop('hidden', false); };
		$.confirm({
			title: esc(title), content: '<div id="nuNoConnection"><p>' + esc(text) + '</p><p class="nuNetBack fw-semibold mb-0" role="status" hidden>' + esc(M.net_back) + '</p></div>',
			useBootstrap: false, boxWidth: Math.min(480, window.innerWidth - 24) + 'px', type: 'orange', icon: 'bi bi-wifi-off',
			onOpenBefore: function () { window.addEventListener('online', back); },
			onDestroy: function () { window.removeEventListener('online', back); },
			buttons: {retry: {text: M.net_retry, btnClass: 'btn-orange', action: again}, stay: {text: M.net_stay}}
		});
	}
	/** An earlier save without an answer did arrive, and the form was changed since: saving again would write its new rows twice. */
	function savedBefore(id) {
		var open = function () {
			N.edited = false;
			$('#nuEditForm .nuEdited').removeClass('nuEdited');
			var u = new URL(window.location.href);
			u.searchParams.set('r', id);
			window.location.replace(u.toString());
		};
		if (!$.confirm) { if (window.confirm(M.net_arrived)) open(); return; }
		$.confirm({title: esc(M.net_arrived_title), content: '<div id="nuSavedBefore">' + esc(M.net_arrived) + '</div>', useBootstrap: false,
			boxWidth: Math.min(480, window.innerWidth - 24) + 'px', type: 'orange', buttons: {open: {text: M.net_open, btnClass: 'btn-orange', action: open}, cancel: {text: M.cancel}}});
	}

	// One save at a time: until the answer is there the form takes no input (inert) – what is typed then would be neither in this save nor
	// on the page that opens after it – and another Save is not sent: it would add a new record a second time. Save & Close and a page
	// to go to, asked for meanwhile, count for the running save.
	function lockForm(at) {
		var f = g('nuEditForm');
		N.saving = {close: false, then: null, at: at || null, timer: setTimeout(function () {
			if ($('#nuSavingNote').length) return;
			$('<div id="nuSavingNote" role="status"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span></div>').append($('<span>').text(M.saving)).appendTo('body');
		}, 400)};
		if (f) f.inert = true;
		$('#nuSaveButton').prop('disabled', true);
	}
	function unlockForm() {
		var s = N.saving, f = g('nuEditForm');
		if (!s) return;
		N.saving = null;
		clearTimeout(s.timer);
		$('#nuSavingNote').remove();
		if (f) f.inert = false;
		$('#nuSaveButton').prop('disabled', false);
		if (s.at && s.at.isConnected && (!document.activeElement || document.activeElement === document.body)) { try { s.at.focus({preventScroll: true}); } catch (x) { /* not focusable any more */ } }
	}
	window.addEventListener('pageshow', function (e) { if (e.persisted) unlockForm(); });      // back to this page from the browser's memory

	/** Messages of After Save / After Delete, shown by the next page (370-start.js). */
	function keepErrors(res) {
		if (!res.errors || !res.errors.length) return false;
		nuStore.session.set('nuNextErrors', JSON.stringify(res.errors));
		return true;
	}

	api('nuSaveAction', function (close) {      // nuBuilder: nuSaveAction(true) = Save & Close (back to the previous breadcrumb)
		var then = N.afterSave; N.afterSave = null;       // set by the leave dialog: where to go after a successful save
		if (N.saving) { if (close === true) N.saving.close = true; if (then) N.saving.then = then; return; }
		if (N.reading) { N.afterRead = function () { if (then) N.afterSave = then; nuSaveAction(close); }; return; }   // a chosen file is still being read
		syncEditors();
		var incomplete = $('#nuEditForm input[data-nu-format^="T|"]').filter(function () {
			if (this.closest('.nuSubformRow.nuRowDeleted')) return false;
			applyFormat(this, false);
			return !NuFormatLib.maskComplete(this.value, this.getAttribute('data-nu-format'));
		});
		// Ctrl+S inside a date field: a date that does not exist empties it now – not saved like that before the user has seen it
		var gone = $('#nuEditForm input[data-nu-format^="D|"].nuEdited, #nuEditForm input[data-nu-format^="D|"]:focus').filter(function () { return applyFormat(this, false) === true; });
		if (gone.length) { gone[0].focus(); return; }
		if (incomplete.length) {
			var el0 = incomplete[0], o = (N.objects || {})[el0.id] || {};
			nuMessage([esc(String(M.mask_incomplete || '').replace('%s', o.label || el0.getAttribute('data-nu-field') || el0.id))]);
			try { el0.focus(); } catch (x) { /* ignore */ }
			return;
		}
		// leave the field: its change is taken over before the values are read (the locked form would do it after that)
		var at = document.activeElement;
		if (at && at !== document.body && g('nuEditForm') && g('nuEditForm').contains(at)) at.blur(); else at = null;
		if (N.saving) return;                                               // code of the field saved by itself
		if (window.nuBeforeSaveGlobal) {                                    // nuBuilder: the global hook (Setup → header) first, false cancels
			var okG;
			try { okG = window.nuBeforeSaveGlobal(); } catch (x) { reportError(x.message, 'nuBeforeSaveGlobal'); return; }
			if (okG === false) return;
		}
		if (window.nuBeforeSave) {
			var ok;
			try { ok = window.nuBeforeSave(); } catch (x) { reportError(x.message, 'nuBeforeSave'); return; }
			if (ok === false) return;                                       // only false stops the save – a nuBeforeSave without return saves (Forte)
		}
		var btn = $('#nuSaveButton').prop('disabled', true);
		var edited = $('#nuEditForm .nuEdited').map(function () { return this.getAttribute('data-nu-prefix') ? null : this.getAttribute('data-nu-field'); }).get();
		$('#nuEditForm [data-nu-formula]').each(function () {
			var f = this.getAttribute('data-nu-field');
			if (!this.getAttribute('data-nu-prefix') && recalculated(this) && edited.indexOf(f) < 0) edited.push(f);
		});
		var values = mainValues(), untouched = [];
		$('#nuEditForm .nuCalcError').each(function () {                    // a calculation without a result: the stored value stays
			var f = this.getAttribute('data-nu-field');
			if (this.getAttribute('data-nu-prefix')) return;
			edited = edited.filter(function (x) { return x !== f; });
			if (N.record_id === '-1' && !N.cloning) { delete values[f]; untouched.push(f); }
		});
		if (N.record_id === '-1' && !N.cloning) {                          // new record: untouched empty fields are not sent (as nuBuilder)
			Object.keys(values).forEach(function (f) {
				var el = g(f), o = (N.objects || {})[f];
				if (o && o.type === 'editor') { if (edited.indexOf(f) < 0) edited.push(f); return; }   // nuBuilder's editor marks itself edited: saved as ''
				if (el && untouchedNew(el)) { delete values[f]; untouched.push(f); }
			});
		}
		var subs = subformPayload();
		// untouched: names only – still hash variables ('') of Before / After Save, as Forte's hash holds every field
		var payload = {values: values, edited: edited, untouched: untouched, subforms: subs, clone: !!N.cloning, clone_from: N.cloning ? (N.cloneFrom || '') : ''};
		if (N.stored && !N.cloning) payload.stored = 1;                     // deleted by somebody else since: the save is refused
		if (N.cc && !N.cloning && N.record_id !== '-1') payload.cc = ccPayload(edited, subs);        // concurrent edits
		if (window.nuNextRules) {                                           // validation rules: errors at once, the server checks again
			var pre = window.nuNextRules.check(values, subs);
			if (pre.errors.length) { btn.prop('disabled', false); nuDisplayError({errors: pre.errors}); return; }
		}
		var ticket = null;
		var send = function () { ticket = saveTicket(payload); lockForm(at); call('save', payload).then(function (res) {
			var s = N.saving || {};
			if (s.close) close = true;
			if (s.then) then = s.then;
			if (!res.ok) unlockForm();                                         // saved: locked until the next page is there
			if (!res.ok && res.saved_before) { savedBefore(res.saved_before); return; }
			if (!res.ok && res.conflict) { N.afterSave = then; showConflict(res.conflict, close); return; }
			if (!res.ok && res.rules_warn && res.rules_warn.length && !(res.errors || []).length && window.nuNextRules) {   // warnings: save anyway?
				window.nuNextRules.askWarnings(res.rules_warn, function () {
					payload.rules_ok = (payload.rules_ok || []).concat(res.rules_warn.map(function (w) { return w.id; }));
					send();
				});
				return;
			}
			if (!res.ok) { applyResult(res); return; }
			try { if (res.js && res.js.length) sessionStorage.setItem('nuNextPendingJs', JSON.stringify(res.js)); } catch (x) { /* ignore */ }
			if (res.warnings && res.warnings.length) nuStore.session.set('nuNextPhpWarn', JSON.stringify(res.warnings));   // shown after the reload
			N.edited = false;
			// nuDisplayError() in After Save: the record is saved, the message stays to be read – as in nuBuilder Forte the form stays open
			// (no leaving, no nuAfterSave); a new record is opened by its id, so that Save again does not add it twice
			if (keepErrors(res)) {
				var ue = new URL(window.location.href);
				ue.searchParams.set('r', res.open_id !== undefined && res.open_id !== null ? String(res.open_id) : res.record_id);
				ue.searchParams.delete('saved');
				window.location.replace(ue.toString());
				return;
			}
			var afterSaveNow = function () {
				callHook('nuAfterSaveGlobal');
				if (window.nuAfterSave) { try { window.nuAfterSave(); } catch (x) { reportError(x.message, 'nuAfterSave'); } }
			};
			if (N.lookup && N.is_new && window.parent !== window && window.parent.nuNextLookupChosen) {   // added from a lookup: choose it
				afterSaveNow();
				unlockForm();
				try { window.parent.nuNextLookupChosen(N.lookup, res.record_id); return; } catch (x) { reportError(x.message, 'lookup'); }
			}
			if (then) { afterSaveNow(); unlockForm(); if (typeof then === 'function') then(); else window.location.href = then; return; }
			if (close === true) {
				afterSaveNow();
				var stay = false;                                              // nuBuilder: nuCloseAfterSaveGlobal() returning false keeps the form open
				if (typeof window.nuCloseAfterSaveGlobal === 'function') { try { stay = window.nuCloseAfterSaveGlobal(true) === false; } catch (x) { reportError(x.message, 'nuCloseAfterSaveGlobal'); } }
				var bc = N.breadcrumbs || [];
				if (!stay) for (var bi = bc.length - 2; bi >= 0; bi--) if (bc[bi].url) { window.location.replace(bc[bi].url); return; }
				if (stay) { unlockForm(); return; }
			}
			// nuBuilder runs nuAfterSaveGlobal / nuAfterSave on the rebuilt form: the reloaded page calls them after nuOnLoad
			var openId = res.open_id !== undefined && res.open_id !== null ? String(res.open_id) : res.record_id;   // nuReturnNewRecord() in After Save
			nuStore.session.set('nuNextAfterSave', N.form.id + '|' + openId);
			winCarrySave(openId);
			var u = new URL(window.location.href);
			u.searchParams.set('r', openId);
			u.searchParams.set('saved', '1');
			window.location.replace(u.toString());
		}, function (err) {
			unlockForm();
			if (!err.nuNet) { nuMessage([esc(err.message)]); return; }
			if (!lostSaves.some(function (l) { return l.id === ticket.id; })) lostSaves.push(ticket);
			noConnection(send);
		}).catch(function (x) { unlockForm(); throw x; }); };
		send();
	});

	// nuBuilder Forte keeps the page after a save (one-page app): variables form code put on window while the user worked (window.x = …
	// in an event) are still there for nuAfterSave. Here the save reloads the page – such variables with plain values (text, number,
	// yes / no, small JSON) travel with it; what the page's own scripts define again is left alone.
	var winKeys0 = null;
	function winCarrySave(openId) {
		if (!winKeys0) return;
		var vars = {}, size = 0;
		Object.keys(window).forEach(function (k) {
			if (winKeys0[k] || /^(on|webkit|nuNext|Nu[A-Z]|CodeMirror|tinymce|tinyMCE|Uppy|ApexCharts|google)/.test(k)) return;   // libraries loaded later (NuCodeTools …) are no form variables
			var v; try { v = window[k]; } catch (x) { return; }
			var t = typeof v;
			if (t === 'function' || t === 'undefined' || t === 'symbol' || t === 'bigint') return;
			if (v !== null && t === 'object') { var proto = Object.getPrototypeOf(v); if (proto !== Object.prototype && proto !== Array.prototype) return; }
			if (v !== null && t === 'object' && hasFn(v, 0)) return;            // an object with functions would come back without them
			var j; try { j = JSON.stringify(v); } catch (x) { return; }
			if (j === undefined || (size += j.length) > 50000) return;
			vars[k] = v;
		});
		try { if (Object.keys(vars).length) sessionStorage.setItem('nuNextWinCarry', JSON.stringify({to: N.form.id + '|' + openId, vars: vars})); } catch (x) { /* storage full / blocked */ }
	}
	function hasFn(v, d) {
		if (d > 4) return false;
		for (var k in v) { if (!Object.prototype.hasOwnProperty.call(v, k)) continue; var x = v[k]; if (typeof x === 'function') return true; if (x
			&& typeof x === 'object' && hasFn(x, d + 1)) return true; }
		return false;
	}
	function winCarryRestore() {
		winKeys0 = {};
		Object.keys(window).forEach(function (k) { winKeys0[k] = 1; });
		var raw = null;
		try { raw = sessionStorage.getItem('nuNextWinCarry'); if (raw !== null) sessionStorage.removeItem('nuNextWinCarry'); } catch (x) { return; }
		if (!raw || N.mode !== 'edit') return;
		try {
			var c = JSON.parse(raw);
			if (!c || c.to !== N.form.id + '|' + N.record_id) return;
			Object.keys(c.vars || {}).forEach(function (k) { if (!(k in window)) window[k] = c.vars[k]; });
		} catch (x) { /* broken entry */ }
	}

	api('nuDeleteAction', function () {
		if (N.saving) return;
		$.confirm || typeof window.nuConfirmAsk === 'function' ? confirmDelete() : (window.confirm(M.delete_confirm) && doDelete());
	});
	function confirmDelete() {
		// our own dialog (review E4): names the record and the sub-form rows deleted with it, Cancel has the focus
		if (typeof window.nuConfirmAsk === 'function') {
			var bc = N.breadcrumbs || [], name = bc.length ? String(bc[bc.length - 1].title || '').trim() : '';
			var details = [];
			Object.keys(N.subforms || {}).forEach(function (sf) {
				var n = $('#' + sf + ' .nuSubformRow[data-nu-primary-key]').filter(function () { return this.getAttribute('data-nu-primary-key') !== ''; }).length;
				if (!n) return;
				var lbl = $('#label_' + sf).text().trim() || sf;
				details.push(ccFmt(M.delete_with, String(n), lbl));
			});
			window.nuConfirmAsk(name && name !== (N.form && N.form.description) ? ccFmt(M.delete_named, name) : M.delete_confirm, doDelete, M.delete, 'btn btn-danger',
				{title: M.delete_title, details: details, note: M.delete_undo, cancelFirst: true});
			return;
		}
		$.confirm({
			title: M.delete, content: M.delete_confirm, useBootstrap: false, boxWidth: '360px', type: 'red',
			buttons: {confirm: {text: M.delete, btnClass: 'btn-red', action: doDelete}, cancel: {text: M.cancel}}
		});
	}
	/** Too big for the recycle bin: nothing was deleted – for good only after this question (again = the same request with recycle_skip). */
	function askTooBig(big, again, cancelled) {
		var text = ccFmt(M.rb_too_big, big.size, big.max), rows = big.rows ? [String(M.rb_sub_rows || '').replace('%d', big.rows)] : [];
		if (typeof window.nuConfirmAsk === 'function') {
			window.nuConfirmAsk(text, again, M.rb_remove, 'btn btn-danger', {title: M.delete_title, details: rows, cancelFirst: true, onCancel: cancelled});
		} else if (window.confirm(text)) again();
		else if (cancelled) cancelled();
	}
	function doDelete(force, permanent) {
		if (force !== true && permanent !== true && window.nuBeforeDelete && window.nuBeforeDelete() === false) return;
		var send = N.cc ? (force === true ? {cc_force: 1} : {cc_h: N.cc.h}) : {};
		if (permanent === true) send.recycle_skip = 1;
		call('delete', send).then(function (res) {
			if (!res.ok && res.too_big) { askTooBig(res.too_big, function () { doDelete(force, true); }); return; }
			if (!res.ok && res.conflict && res.conflict.delete) {            // changed since it was opened
				var q = res.conflict.by ? ccFmt(M.cc_delete_by, res.conflict.by, res.conflict.at) : M.cc_delete_anon;
				if (window.confirm(q)) doDelete(true, permanent);
				return;
			}
			if (!res.ok) { applyResult(res); return; }
			N.edited = false;
			window.last_action = 'delete';                                    // nuBuilder sets it before its after-delete hooks
			callHook('nuAfterDeleteGlobal');
			callHook('nuAfterDelete');
			try { sessionStorage.setItem('nuNextToast', JSON.stringify([M.deleted || 'Record deleted.', 'success', res.recycle ? {undo: res.recycle, t: Date.now()} : null])); } catch (x) { /* ignore */ }
			var bc = N.breadcrumbs || [];
			var back = bc.length > 1 && bc[bc.length - 2].url ? bc[bc.length - 2].url : N.base + '?p=home';
			if (/[?&]p=form(&|$)/.test(back)) keepErrors(res);
			else if (res.errors && res.errors.length) window.alert(res.errors.map(function (e) { return e.message || e; }).join('\n'));   // not a form page: it shows no messages
			window.location.replace(back);
		}, function (err) { nuMessage([esc(err.message)]); });
	}

