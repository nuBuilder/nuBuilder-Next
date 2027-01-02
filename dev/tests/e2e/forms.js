// e2e tests: forms at run time: records, sub-forms, hooks, lookups, run buttons – read by dev/tests/e2e.js into its scope (helpers: login, open, sql, expect, BASE, SITE …)
/* eslint-disable no-undef */

T.form_insert = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
	await setField(p, '#cus_code', 'E2E1'); await setField(p, '#cus_name', 'E2E Customer');
	expect(await p.locator('#nuSaveButton.nuSaveEdited').count() === 1, 'Save button not red after a change');
	await save(p);
	s.cust = sql("SELECT sample_customer_id FROM sample_customer WHERE cus_code = 'E2E1'");
	expect(s.cust, 'record not saved');
};

T.form_required = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
	await setField(p, '#cus_code', 'E2E2'); await setField(p, '#cus_name', '');
	await p.click('#nuSaveButton'); await p.waitForTimeout(1200);
	expect(sql("SELECT COUNT(*) FROM sample_customer WHERE cus_code = 'E2E2'") === '0', 'saved without the required name');
	expect(await p.locator('.is-invalid, .nuValidationError, .jconfirm, .nuMessage, .alert-danger').count() > 0, 'no error shown');
};

T.form_unique = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
	await setField(p, '#cus_code', 'E2E1'); await setField(p, '#cus_name', 'Duplicate');
	await p.click('#nuSaveButton'); await p.waitForTimeout(1200);
	expect(sql("SELECT COUNT(*) FROM sample_customer WHERE cus_code = 'E2E1'") === '1', 'duplicate code saved');
};

T.form_update = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + s.cust);
	await setField(p, '#cus_name', 'E2E Customer changed');
	await save(p);
	expect(sql("SELECT cus_name FROM sample_customer WHERE sample_customer_id = '" + s.cust + "'") === 'E2E Customer changed', 'change not saved');
};

T.form_clone = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + s.cust);
	await p.evaluate(() => window.nuCloneAction()); await p.waitForLoadState('networkidle'); await p.waitForTimeout(600);
	await setField(p, '#cus_code', 'E2E3');
	await save(p);
	expect(sql("SELECT cus_name FROM sample_customer WHERE cus_code = 'E2E3'") === 'E2E Customer changed', 'clone not saved with the copied values');
};

// 0.8.680: Clone on nuBuilder Next's own record pages works as in nuBuilder Forte – the copy opens unsaved (badge, red Save), only Save writes it
T.record_clone = async (s) => {
	const p = s.ga;
	const tabs = ['zzzzsys_php', 'zzzzsys_access_php', 'zzzzsys_report', 'zzzzsys_access_report', 'zzzzsys_select', 'zzzzsys_select_clause', 'zzzzsys_permission_item',
		'zzzzsys_email_template', 'zzzzsys_file', 'zzzzsys_item', 'zzzzsys_prompt_generator', 'zzzzsys_cloner', 'zzzzsys_app_cloner'].filter(t => sql(`SHOW TABLES LIKE '${t}'`));
	const keep = path.join(os.tmpdir(), 'nunext-e2e-clone.sql');
	execSync('mysqldump ' + DB + ' ' + tabs.join(' ') + ' > ' + keep);
	try {
		if (tabs.includes('zzzzsys_prompt_generator')) sql("INSERT INTO zzzzsys_prompt_generator (zzzzsys_prompt_generator_id, pge_code, pge_description, pge_prompt, pge_template) VALUES ('e2e_pg', 'e2e_prompt', 'E2E prompt', 'Write a test', '0')");
		sql("INSERT INTO zzzzsys_cloner (zzzzsys_cloner_id, clo_form_source) VALUES ('e2e_cl', 'samplecustomer')");
		sql("INSERT INTO zzzzsys_app_cloner (zzzzsys_app_cloner_id, cla_code, cla_description, cla_target_db, cla_target_password) VALUES ('e2e_ac', 'e2e_app', 'E2E', 'nutest_cl', 'secret')");
		const cases = [
			['procedures', 'zzzzsys_php', 'zzzzsys_php_id', "zzzzsys_php_id NOT LIKE 'nu%' AND COALESCE(sph_system, '') <> '1'", 'sph_code'],
			['reports', 'zzzzsys_report', 'zzzzsys_report_id', '1 = 1', 'sre_layout'],
			['sqlbuilder', 'zzzzsys_select', 'zzzzsys_select_id', '1 = 1', 'sse_sql'],
			['permissions', 'zzzzsys_permission_item', 'zzzzsys_permission_item_id', '1 = 1', 'pme_description'],
			['emailtemplates', 'zzzzsys_email_template', 'zzzzsys_email_template_id', "COALESCE(emt_template, '0') <> '1'", 'emt_body'],
			['files', 'zzzzsys_file', 'zzzzsys_file_id', "zzzzsys_file_id NOT LIKE 'nu%'", 'sfi_json'],
			['items', 'zzzzsys_item', 'zzzzsys_item_id', '1 = 1', 'itm_value'],
			['prompts', 'zzzzsys_prompt_generator', 'zzzzsys_prompt_generator_id', '1 = 1', 'pge_prompt'],
			['cloner', 'zzzzsys_cloner', 'zzzzsys_cloner_id', '1 = 1', 'clo_form_source'],
			['appcloner', 'zzzzsys_app_cloner', 'zzzzsys_app_cloner_id', '1 = 1', 'cla_target_password'],
		];
		const done = [];
		for (const [route, t, pk, where, col] of cases) {
			if (!tabs.includes(t)) continue;
			const src = sql(`SELECT ${pk} FROM ${t} WHERE ${where} ORDER BY ${pk} LIMIT 1`);
			if (!src) continue;
			const n0 = +sql(`SELECT COUNT(*) FROM ${t}`);
			await open(p, `index.php?p=${route}&id=${src}`);
			const btn = p.locator('a.btn:has(.bi-copy)').first();
			expect(await btn.count() === 1, route + ': no Clone link');
			await Promise.all([p.waitForNavigation(), btn.click()]);
			await p.waitForLoadState('networkidle');
			expect(/clone=/.test(p.url()), route + ': Clone opened ' + p.url());
			expect(+sql(`SELECT COUNT(*) FROM ${t}`) === n0, route + ': Clone already saved a row');
			expect(await p.isVisible('.nuCloneBadge'), route + ': no badge');
			expect(await p.locator('.nuBtnSave.nuSaveEdited').count() > 0, route + ': Save not red');
			await Promise.all([p.waitForNavigation(), p.locator('[data-nu-save]').first().click()]);
			await p.waitForLoadState('networkidle');
			expect(+sql(`SELECT COUNT(*) FROM ${t}`) === n0 + 1, route + ': Save did not create the copy (' + p.url() + ')');
			const nid = new URL(p.url()).searchParams.get('id') || '';
			expect(nid !== '' && nid !== src && nid !== 'new', route + ': after Save ' + p.url());
			const same = sql(`SELECT COUNT(*) FROM ${t} a JOIN ${t} b ON b.${pk} = '${src}' WHERE a.${pk} = '${nid}' AND a.${col} <=> b.${col}`);
			if (route !== 'procedures') expect(same === '1', route + ': ' + col + ' not copied');
			expect(!(await p.isVisible('.nuCloneBadge')), route + ': badge after Save');
			done.push(route);
		}
		expect(done.length >= 8, 'cases run: ' + done.join(', '));
		// the user and access level pages opened copies unsaved before – now with the same badge and red Save
		const acc = sql("SELECT zzzzsys_access_id FROM zzzzsys_access ORDER BY zzzzsys_access_id LIMIT 1"), usr = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name LIKE 'sample_%' LIMIT 1");
		for (const u of [usr ? 'user&clone=' + usr : '', acc ? 'accesslevel&clone=' + acc : ''].filter(Boolean)) {
			await open(p, 'index.php?p=' + u);
			expect(await p.isVisible('.nuCloneBadge') && await p.locator('.nuBtnSave.nuSaveEdited').count() > 0, u + ': no badge / red Save');
		}
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		execSync('mysql ' + DB, { input: fs.readFileSync(keep) });
		fs.unlinkSync(keep);
	}
};

// 0.8.683: access levels of a form from the form's ⋮ menu and from design mode (pages/nuformaccess.php, assets/js/nu/nuformaccess.js)
T.form_access_dialog = async (s) => {
	const p = s.ga, keep = path.join(os.tmpdir(), 'nunext-e2e-fac.sql');
	const has = () => sql("SELECT CONCAT(slf_print_button, slf_save_button) FROM zzzzsys_access_form WHERE slf_zzzzsys_form_id = 'samplecustomer' AND slf_zzzzsys_access_id = 'sample_viewer'");
	if (!sql("SELECT COUNT(*) FROM zzzzsys_access WHERE zzzzsys_access_id = 'sample_viewer'")) { s.skip = 'no sample levels'; return; }
	execSync('mysqldump ' + DB + ' zzzzsys_access_form > ' + keep);
	try {
		const dlg = async () => { await p.waitForSelector('#nuFormAccessDlg.show'); await p.waitForTimeout(300); return p.locator('#nuFacTable tbody tr[data-level="sample_viewer"]'); };
		await open(p, 'index.php?p=form&f=samplecustomer');
		await p.click('#nuOptions'); await p.click('.nuOptionsList .dropdown-item:has(.bi-people)');
		let row = await dlg();
		expect(await p.locator('#nuFacTable tbody tr').count() >= 5 && await p.isDisabled('#nuFacSave'), 'dialog / Save before a change');
		// 0.8.696: sortable columns – level code ascending / descending, Open = ticked first
		// the list sorts by the level's code (an id can differ from it, e.g. a test application's level)
		const codeOf = Object.fromEntries(sql('SELECT zzzzsys_access_id, sal_code FROM zzzzsys_access').split('\n').filter(Boolean).map(l => l.split('\t')));
		const codes = async () => (await p.$$eval('#nuFacTable tbody tr', trs => trs.map(t => t.getAttribute('data-level')))).map(id => codeOf[id] ?? id);
		await p.click('#nuFacTable th[data-sort=level] button'); const asc = await codes();
		await p.click('#nuFacTable th[data-sort=level] button'); const desc = await codes();
		expect(asc.join() === [...asc].sort((x, y) => x.localeCompare(y, undefined, { sensitivity: 'base', numeric: true })).join() && desc.join() === [...asc].reverse().join()
			&& await p.getAttribute('#nuFacTable th[data-sort=level]', 'aria-sort') === 'descending', 'sort by level: ' + asc.join(','));
		await p.click('#nuFacTable th[data-sort=open] button');
		const ons = await p.$$eval('#nuFacTable tbody tr .nuFacOpen', c => c.map(x => x.checked ? 1 : 0));
		expect(ons.join() === [...ons].sort((x, y) => y - x).join() && await p.isDisabled('#nuFacSave'), 'sort by Open: ' + ons.join(''));
		await row.locator('.nuFacOpen').uncheck();
		expect(await row.locator('.nuFacRight').first().isDisabled(), 'buttons of a level without the form');
		await p.click('#nuFacSave'); await p.waitForSelector('#nuFormAccessDlg', { state: 'detached' });
		expect(has() === '', 'level kept the form');
		// design mode: Tools → Access levels, the level gets the form back with Print only
		await open(p, 'index.php?p=form&f=samplecustomer&r=-1&design=1');
		await p.click('#nuDsFormAccess');
		row = await dlg();
		await row.locator('.nuFacOpen').check();
		expect(!(await row.locator('.nuFacRight[data-right=save]').isChecked()), 'buttons ticked by themselves');
		await row.locator('.nuFacRight[data-right=print]').check();
		await p.fill('#nuFacSearch', 'zzz-none'); expect(await row.isHidden(), 'search');
		await p.fill('#nuFacSearch', '');
		await p.click('#nuFacSave'); await p.waitForSelector('#nuFormAccessDlg', { state: 'detached' });
		expect(has() === '10', 'level rights after design mode: ' + has());
		expect(/sample_viewer/.test(sql("SELECT details FROM zzzzsys_nunext_log WHERE event = 'access_form_rights' ORDER BY log_time DESC LIMIT 1")), 'log');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
		// a user without the access level form: no menu entry, the route refuses
		const u = await login('sample_ben', UPW);
		await open(u, 'index.php?p=form&f=samplecustomer');
		const st = await u.evaluate(async () => (await fetch('index.php?p=formaccess&f=samplecustomer')).status);
		expect(st === 403 && await u.locator('.nuOptionsList .dropdown-item:has(.bi-people)').count() === 0, 'user without the right: ' + st);
		await u.context().close();
	} finally {
		execSync('mysql ' + DB, { input: fs.readFileSync(keep) }); fs.unlinkSync(keep);
	}
};

// 0.8.688: forms / code lists – access count → dialog, procedures Run filter, reports source filters + links, SQL builder and
// e-mail templates as system lists, files type filter, items form link, formats "used" menu
// 0.8.899: code snippets – Source code as inline code editor (toolbar, language switch, saved), read-only "Updated on" not cut, first field focused
T.code_snippet_inline = async (s) => {
	const p = s.ga, id = 'e2e_cs_inline';
	sql(`DELETE FROM zzzzsys_code_snippet WHERE zzzzsys_code_snippet_id = '${id}'`);
	sql(`INSERT INTO zzzzsys_code_snippet (zzzzsys_code_snippet_id, cot_code, cot_description, cot_group, cot_source_code, cot_language, cot_updated_on) VALUES ('${id}', 'e2e_cs_inline', 'e2e', 'e2e', 'SELECT 1', 'SQL', '2026-11-02 18:11:05')`);
	try {
		await open(p, 'index.php?p=form&f=nucodesnippet&r=' + id);
		await p.waitForSelector('.CodeMirror.nuInlineCode', { timeout: 10000 });
		expect(await p.locator('.nuInlineCodeBar .nuCodeTools button').count() > 3, 'toolbar of the inline editor');
		expect(await p.evaluate(() => JSON.stringify(document.getElementById('cot_source_code').nuInlineCM.getOption('mode'))) === '"text/x-sql"', 'SQL highlighting from the language field');
		const cut = await p.$eval('#cot_updated_on', e => e.scrollWidth - e.clientWidth);
		expect(cut <= 0, 'Updated on not cut: ' + cut);
		expect(await p.evaluate(() => document.activeElement && document.activeElement.id) === 'cot_code' && !(await p.locator('.ts-dropdown:visible').count()), 'first field focused, no list opened');
		await p.click('.CodeMirror.nuInlineCode .cm-content'); await p.keyboard.press('Control+End'); await p.keyboard.type(' -- inline');
		expect(await p.locator('#nuSaveButton.nuSaveEdited').count() === 1, 'Save red after typing');
		await p.selectOption('#cot_language', 'PHP'); await p.waitForTimeout(300);
		expect(await p.evaluate(() => document.getElementById('cot_source_code').nuInlineCM.getOption('mode').name) === 'php', 'language switch → PHP');
		await p.click('#nuSaveButton'); await p.waitForTimeout(2000);
		expect(sql(`SELECT cot_source_code FROM zzzzsys_code_snippet WHERE zzzzsys_code_snippet_id = '${id}'`) === 'SELECT 1 -- inline', 'saved');
	} finally { sql(`DELETE FROM zzzzsys_code_snippet WHERE zzzzsys_code_snippet_id = '${id}'`); }
};

// bound hash variables (0.8.873, nuBuilder Forte's $nuDevSelectQueryRunParameterised): an UNQUOTED #PARENT_ID# in a browse SQL, a select
// object's SQL and an access condition only works when the value is a bound parameter (as text it would be a bare word); a value with a
// quote cannot break out; without the switch the same SQL fails – the list shows its error
T.hash_bound = async (s) => {
	if (!SITE || !fs.existsSync(path.join(SITE, 'nuconfig.php'))) { s.skip = 'SITE not set'; return; }
	if (!sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id IN ('samplecustomer', 'sampleorder', 'sampleall')").startsWith('3')) { s.skip = 'no sample application'; return; }
	const p = s.ga, cfg = path.join(SITE, 'nuconfig.php'), orig = fs.readFileSync(cfg, 'utf8'), keep = path.join(os.tmpdir(), 'nunext-e2e-hashbound.sql');
	execSync('mysqldump ' + DB + ' zzzzsys_form zzzzsys_object zzzzsys_nunext_form_draft > ' + keep);
	const cust = sql("SELECT ord_sample_customer_id FROM sample_order GROUP BY ord_sample_customer_id ORDER BY COUNT(*) DESC LIMIT 1");
	const want = +sql(`SELECT COUNT(*) FROM sample_order WHERE ord_sample_customer_id = '${cust}'`);
	const listWith = async (v) => {
		await open(p, 'index.php?p=form&f=sampleorder');
		// a new page loads – wait for it by its marker, not for network quiet (the service worker / bell can keep the network busy, 0.8.1138)
		await p.evaluate((v) => { window.e2eOld = 1; nuSetProperty('PARENT_ID', v); nuForm('sampleorder', '', '', '', '0'); }, v);
		await p.waitForFunction(() => !window.e2eOld && document.readyState === 'complete' && window.nuNext && nuNext.browse, null, { timeout: 30000 }); await p.waitForTimeout(300);
		return p.evaluate(() => ({ total: (window.nuNext && nuNext.browse) ? nuNext.browse.total : -1, err: !!document.querySelector('.alert-danger, #nuErrors .alert') }));
	};
	try {
		sql("UPDATE zzzzsys_form SET sfo_browse_sql = CONCAT(sfo_browse_sql, ' WHERE ord_sample_customer_id = #PARENT_ID#') WHERE zzzzsys_form_id = 'sampleorder'");
		sql("UPDATE zzzzsys_object SET sob_select_sql = 'SELECT sample_customer_id, cus_name FROM sample_customer WHERE sample_customer_id <> #USER_ID# ORDER BY cus_name' WHERE zzzzsys_object_id = 'sample_all_o31'");
		// without the switch: text – the bare word is an error
		let r = await listWith(cust);
		expect(r.total <= 0 && r.err, 'without the switch the unquoted hash should fail: ' + JSON.stringify(r));
		fs.writeFileSync(cfg, orig.replace(/\?>\s*$/, '') + '\n$nuDevSelectQueryRunParameterised = true;\n');
		await new Promise(r => setTimeout(r, 3500));                // OPcache checks the file every 2 s
		r = await listWith(cust);
		expect(r.total === want && !r.err, 'bound: orders of the customer ' + JSON.stringify(r) + ' want ' + want);
		r = await listWith("x' OR '1'='1");
		expect(r.total === 0 && !r.err, 'bound: a quote stays in the value ' + JSON.stringify(r));
		// select object: options with the bound #USER_ID#
		await open(p, 'index.php?p=form&f=sampleall&r=-1');
		const n = await p.evaluate(() => { const sel = document.querySelector('[data-nu-field="all_select_sql"], #all_select_sql'); return sel ? sel.querySelectorAll('option').length : -1; });
		expect(n >= +sql('SELECT COUNT(*) FROM sample_customer'), 'select options with a bound hash: ' + n);
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		fs.writeFileSync(cfg, orig);
		execSync('mysql ' + DB, { input: fs.readFileSync(keep) }); fs.unlinkSync(keep);
		await new Promise(r => setTimeout(r, 2500));
	}
};

T.subform_change = async (s) => {
	const p = s.ga;
	const item = sql("SELECT sample_order_item_id, ori_sample_order_id, ori_qty FROM sample_order_item ORDER BY sample_order_item_id LIMIT 1").split('\t');
	s.item = item;
	await open(p, 'index.php?p=form&f=sampleorder&r=' + item[1]);
	const q = p.locator('input[data-nu-field="ori_qty"]').first();
	await q.fill('9'); await q.dispatchEvent('change');
	await save(p);
	expect(Number(sql("SELECT ori_qty FROM sample_order_item WHERE sample_order_item_id = '" + item[0] + "'")) === 9, 'sub-form row not changed');
};

T.form_delete = async (s) => {
	const p = s.ga;
	const id = sql("SELECT sample_customer_id FROM sample_customer WHERE cus_code = 'E2E3'");
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + id);
	await p.click('#nuDeleteButton'); await confirmDelete(p);
	expect(sql("SELECT COUNT(*) FROM sample_customer WHERE cus_code = 'E2E3'") === '0', 'record not deleted');
};

// OAuth 2 for the SMTP login (0.8.445): "Other provider" against a local fake provider (dev/tests/fakeoauth.py) and fake SMTP server with
// XOAUTH2 – Save and connect → consent → oauth.php → connected mailbox, Check connection and a test mail log in with the access token,
// the token is refreshed when it ran out, a foreign state is refused, Disconnect
// E-mail settings (0.8.629): Export / import menu – copy, paste (dialog without clipboard access), download as JSON without the password
// nuBuilder Forte's class nuActionButton (0.8.631): a button made by form code gets Forte's size and a visible look; Setup → Style wins
T.action_button_class = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
	const r = await p.evaluate(() => {
		const b = document.createElement('button'); b.type = 'button'; b.className = 'nuActionButton'; b.textContent = 'Legacy'; b.style.transition = 'none';
		document.body.appendChild(b);
		const cs = getComputedStyle(b), own = getComputedStyle(document.querySelector('#nuAddButton, #nuBackButton, .nuBtnAct') || b);
		const out = { h: cs.height, bg: cs.backgroundColor, border: cs.borderTopStyle, ml: cs.marginLeft, ownH: own.height };
		const sheets = [...document.styleSheets].filter(x => { try { return x.href && x.cssRules && true; } catch (e) { return false; } });   // CSSOM: allowed by the CSP
		const last = sheets[sheets.length - 1], i = last.insertRule('.nuActionButton { background-color: rgb(87, 156, 183); }', last.cssRules.length);
		out.over = getComputedStyle(b).backgroundColor;
		last.deleteRule(i); b.remove();
		return out;
	});
	expect(r.h === '31px' && r.ml === '8px' && r.border === 'solid', 'nuActionButton look: ' + JSON.stringify(r));
	expect(!/rgba\(0, 0, 0, 0\)|transparent/.test(r.bg), 'no background: ' + r.bg);
	expect(r.over === 'rgb(87, 156, 183)', 'a .nuActionButton rule of the form does not win: ' + r.over);
};

T.hook_before_save = async (s) => {                       // sampleall_BS: nuDisplayError stops the save
	const p = s.ga, id = sql('SELECT sample_all_id FROM sample_all ORDER BY 1 LIMIT 1'), before = sql("SELECT all_text FROM sample_all WHERE sample_all_id = '" + id + "'");
	await open(p, 'index.php?p=form&f=sampleall&r=' + id);
	await setField(p, '#all_text', 'x'.repeat(101));
	await p.click('#nuSaveButton'); await p.waitForTimeout(1500);
	expect(sql("SELECT all_text FROM sample_all WHERE sample_all_id = '" + id + "'") === before, 'saved although Before Save refused');
	expect(/at most 100/.test(await msgText(p) + await p.textContent('body')), 'the Before Save message is not shown');
};

T.hook_before_delete = async (s) => {                     // samplecustomer_BD: a customer with orders is not deleted
	const p = s.ga, id = sql('SELECT ord_sample_customer_id FROM sample_order GROUP BY ord_sample_customer_id ORDER BY 1 LIMIT 1');
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + id);
	await p.click('#nuDeleteButton'); await confirmDelete(p);
	expect(sql("SELECT COUNT(*) FROM sample_customer WHERE sample_customer_id = '" + id + "'") === '1', 'deleted although Before Delete refused');
	expect(/cannot be deleted/.test(await msgText(p) + await p.textContent('body')), 'the Before Delete message is not shown');
};

T.lookup_after_save = async (s) => {                     // lookup by code + sampleorilookup_AB (#ROW#) + sampleorder_AS (order total)
	const p = s.ga, order = sql('SELECT ori_sample_order_id FROM sample_order_item GROUP BY ori_sample_order_id ORDER BY 1 LIMIT 1');
	const prod = sql("SELECT sample_product_id, pro_code, pro_price FROM sample_product ORDER BY pro_code DESC LIMIT 1").split('\t');
	await open(p, 'index.php?p=form&f=sampleorder&r=' + order);
	const code = p.locator('#sample_items000ori_sample_product_idcode');
	await code.fill(prod[1]); await code.dispatchEvent('change'); await p.waitForLoadState('networkidle'); await p.waitForTimeout(800);
	expect(await p.inputValue('#sample_items000ori_sample_product_id') === prod[0], 'the lookup did not find code ' + prod[1]);
	expect(Number(await p.inputValue('#sample_items000ori_price').then(v => v.replace(/[^\d.-]/g, ''))) === Number(prod[2]), 'After Browse did not set the price (#ROW#)');
	await save(p);
	const want = sql("SELECT ROUND(SUM(ori_qty * ori_price), 2) FROM sample_order_item WHERE ori_sample_order_id = '" + order + "'");
	expect(Number(sql("SELECT ord_total FROM sample_order WHERE sample_order_id = '" + order + "'")) === Number(want), 'After Save did not update the total');
};

T.hook_before_edit = async (s) => {                      // sampleorder_BE: nuAddJavascript on a new record
	const p = s.ga;
	await open(p, 'index.php?p=form&f=sampleorder&r=-1'); await p.waitForTimeout(600);
	expect(/New order/.test(await msgText(p)), 'Before Edit JavaScript not run');
};

T.js_event = async (s) => {                              // an object's onchange event (nuToast + nuGetText)
	const p = s.ga, id = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + id);
	await p.evaluate(() => { const e = document.getElementById('cus_country'); e.value = e.options[e.options.length - 1].value; e.dispatchEvent(new Event('change', { bubbles: true })); });
	await p.waitForTimeout(500);
	expect(/Country:/.test(await p.evaluate(() => (document.getElementById('nuToasts') || {}).textContent || '')), 'onchange event not run');
};

T.hidden_procedure = async (s) => {                      // nuRunPHPHidden → nuAddJavascript back in the form
	const p = s.ga, id = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + id);
	await p.evaluate(() => nuRunPHPHidden('sample_hidden')); await p.waitForLoadState('networkidle'); await p.waitForTimeout(800);
	expect(/Hidden procedure finished/.test(await msgText(p)), 'hidden procedure: no message');
};

T.hidden_callback_last = async (s) => {                 // nuJavaScriptCallback as nuBuilder Forte: only the last call runs; ResizeObserver notes are no errors
	const p = s.ga, id = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	if (!id) { s.skip = 'no sample data'; return; }
	sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id IN ('e2e_cb_inner', 'e2e_cb_outer')");
	sql(`INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_run, sph_global, sph_system, sph_php) VALUES
		('e2e_cb_inner', 'e2e_cb_inner', 'e2e', 'hide', '1', '0', 'nuJavaScriptCallback("window.e2eCb.push(''inner'');");'),
		('e2e_cb_outer', 'e2e_cb_outer', 'e2e', 'hide', '1', '0', 'eval(nuProcedure("e2e_cb_inner")); nuAddJavascript("window.e2eCb.push(''add'');"); nuJavaScriptCallback("window.e2eCb.push(''outer''); window.e2eCbDone = 1;");')`);
	try {
		await open(p, 'index.php?p=form&f=samplecustomer&r=' + id);
		await p.evaluate(() => { window.e2eCb = []; window.e2eCbDone = 0; nuRunPHPHidden('e2e_cb_outer'); });
		await p.waitForFunction(() => window.e2eCbDone === 1, null, { timeout: 8000 });
		const got = await p.evaluate(() => window.e2eCb.join(','));
		expect(got === 'add,outer', 'only the last callback should run (and after nuAddJavascript): ' + got);
		const errs = await p.evaluate(() => {
			const n = nuNext.jsErrors.length;
			window.dispatchEvent(new ErrorEvent('error', { message: 'ResizeObserver loop completed with undelivered notifications.' }));
			return nuNext.jsErrors.length - n;
		});
		expect(errs === 0, 'a ResizeObserver loop note counted as a script error');
	} finally {
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id IN ('e2e_cb_inner', 'e2e_cb_outer')");
	}
};

T.hidden_lower_hash = async (s) => {                     // #record_id# / #form_id# / #hash_record_id# as in nuBuilder (0.8.576)
	const p = s.ga, id = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	if (!id) { s.skip = 'no sample data'; return; }
	sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_lower_hash'");
	sql(`INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_run, sph_global, sph_system, sph_php) VALUES ('e2e_lower_hash', 'e2e_lower_hash', 'e2e', 'hide', '1', '0',
		'nuAddJavascript("window.e2eLower = ''#record_id#|#form_id#|#hash_record_id#|#RECORD_ID#|#FORM_ID#'';");')`);
	try {
		const run = async () => { await p.evaluate(() => { window.e2eLower = null; nuRunPHPHidden('e2e_lower_hash'); }); await p.waitForFunction(() => window.e2eLower !== null, null, { timeout: 8000 }); return p.evaluate(() => window.e2eLower); };
		await open(p, 'index.php?p=form&f=samplecustomer&r=' + id);
		let v = await run();
		expect(v === `${id}|samplecustomer|${id}|${id}|samplecustomer`, 'lower-case names = open record / form: ' + v);
		await p.evaluate(() => nuSetProperty('record_id', 'PROP1'));      // a property of that name comes first, as in nuBuilder
		v = await run();
		expect(v.split('|')[0] === 'PROP1' && v.split('|')[3] === id, 'property record_id wins over the alias: ' + v);
		// #USER_GROUP_ID# (0.8.581) = the access level id, as in nuBuilder – checked for a user with an access level
		const ben = sql("SELECT sus_zzzzsys_access_id FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'");
		if (ben) {
			sql("UPDATE zzzzsys_php SET sph_php = 'nuAddJavascript(\"window.e2eLower = ''#USER_GROUP_ID#|#ACCESS_LEVEL_ID#'';\");' WHERE zzzzsys_php_id = 'e2e_lower_hash'");
			const u = await login('sample_ben', 'Test1234!');
			await open(u, 'index.php?p=form&f=samplecustomer&r=' + id);
			await u.evaluate(() => { window.e2eLower = null; nuRunPHPHidden('e2e_lower_hash'); });
			await u.waitForFunction(() => window.e2eLower !== null, null, { timeout: 8000 });
			const g = await u.evaluate(() => window.e2eLower);
			expect(g === ben + '|' + ben, '#USER_GROUP_ID# = access level id: ' + g + ' (want ' + ben + ')');
			await u.context().close();
		}
	} finally {
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_lower_hash'");
	}
};

// form info (0.8.435): the globeadmin's (i) next to Delete – form data in browse, plus record ID and created / changed in edit; copy buttons
T.readonly_quiet = async (s) => {
	// 0.8.1181: read-only / disabled controls = soft fill, no border, full-contrast text, lock icon ("=" for calc); not on words / HTML / images
	const p = s.ga;
	const id = sql('SELECT sample_all_id FROM sample_all ORDER BY 1 LIMIT 1');
	await open(p, 'index.php?p=form&f=sampleall&layout=absolute&r=' + encodeURIComponent(id));
	await p.evaluate(() => {
		[...document.querySelectorAll('#nuEditForm [data-nu-field]')].filter(e => !e.closest('table')).forEach(e => { try { nuDisable(e.id); } catch (x) { /* ignore */ } });
		if (document.activeElement) document.activeElement.blur();
	});
	await p.waitForTimeout(300);   // Bootstrap's border transition
	const r = await p.evaluate(() => {
		const cs = (el) => el ? getComputedStyle(el) : null;
		const one = (sel) => { const e = document.querySelector(sel), c = cs(e); return c ? {bg: c.backgroundColor, img: c.backgroundImage.slice(0, 40), bc: c.borderTopColor, col: c.color, op: c.opacity} : null; };
		const body = getComputedStyle(document.body).color;
		const word = [...document.querySelectorAll('#nuEditForm .nuWord.nuReadonly, #nuEditForm .nuHtml.nuReadonly')].map(e => getComputedStyle(e).backgroundImage);
		return {text: one('#all_text'), calc: one('#nuEditForm input.nuCalculator'), desc: one('#nuEditForm input.nuLookupDescription'), sel: one('#nuEditForm select.form-select:disabled:not([multiple])'), body, word};
	});
	expect(r.text && r.text.bg === 'rgb(241, 243, 246)' && /svg/.test(r.text.img) && r.text.bc === 'rgba(0, 0, 0, 0)' && r.text.col === r.body, 'text field: ' + JSON.stringify(r));
	expect(r.calc && /svg/.test(r.calc.img), 'calc field icon: ' + JSON.stringify(r.calc));
	expect(r.desc && r.desc.img === 'none', 'lookup description without icon: ' + JSON.stringify(r.desc));
	expect(r.sel && /svg/.test(r.sel.img) && r.sel.bg === 'rgb(241, 243, 246)', 'disabled select: lock instead of the arrow: ' + JSON.stringify(r.sel));
	expect(r.word.every(x => x === 'none'), 'no lock on words / HTML: ' + JSON.stringify(r.word));
};

T.form_info_size = async (s) => {
	// 0.8.1638 (layout "clean sheet, context first"): one width (32rem) – no stored browse SQL any more, on no page; the panel fits the window
	const p = s.ga, fid = 'samplecustomer';
	const measure = async (w, url) => {
		await p.setViewportSize({width: w, height: 900});
		await open(p, url);
		await fiOpen(p); await p.waitForTimeout(250);
		return p.evaluate(() => {
			const m = document.getElementById('nuFormInfo'), r = m.getBoundingClientRect();
			return {w: Math.round(r.width), right: Math.round(r.right), bottom: Math.round(r.bottom), vw: document.documentElement.clientWidth, vh: innerHeight,
				sql: m.querySelectorAll('[data-key^="browse_"], .nuFormInfoSql').length, mh: m.style.maxHeight};
		});
	};
	try {
		const wide = await measure(1400, 'index.php?p=form&f=' + fid + '&r=-1');
		expect(wide.w >= 480 && wide.w <= 540 && wide.sql === 0, 'record page: 32rem, no browse SQL: ' + JSON.stringify(wide));
		expect(wide.bottom <= wide.vh && wide.mh !== '', 'panel inside the window: ' + JSON.stringify(wide));
		const list = await measure(1400, 'index.php?p=form&f=' + fid);
		expect(list.sql === 0, 'list: no browse SQL: ' + JSON.stringify(list));
		const narrow = await measure(620, 'index.php?p=form&f=' + fid + '&r=-1');
		expect(narrow.w <= 620 - 16 && narrow.bottom <= narrow.vh, 'narrow window: ' + JSON.stringify(narrow));
	} finally {
		await p.setViewportSize({width: 1300, height: 900});
	}
};

T.esc_closes_panels = async (s) => {
	// 0.8.1186: Esc closes the side pane also from inside its code editor (Ctrl+Shift+B puts the focus there), but first the editor's
	// own search panel; Esc closes the Form info panel wherever the focus is – one layer per Esc (Form info above the pane first)
	const p = s.ga, pane = () => p.locator('#nuBsqPane').count();
	await open(p, 'index.php?p=form&f=samplecustomer');
	await p.keyboard.press('Control+Shift+B'); await p.waitForSelector('#nuBsqPane .cm-content', { timeout: 8000 }); await p.waitForTimeout(300);
	await p.click('#nuBsqPane .cm-content');
	await p.keyboard.press('Control+f'); await p.waitForTimeout(300);
	const search = await p.locator('#nuBsqPane .cm-search').count();
	if (search) { await p.keyboard.press('Escape'); await p.waitForTimeout(300); expect(await pane() === 1 && await p.locator('#nuBsqPane .cm-search').count() === 0, 'Esc in the search panel closes only the search'); }
	await p.click('#nuBsqPane .cm-content'); await p.keyboard.press('Escape'); await p.waitForTimeout(300);
	expect(await pane() === 0, 'Esc in the editor does not close the pane');
	// Form info: focus on the page, Esc closes it; with the pane open the first Esc closes Form info, the second the pane
	await p.keyboard.press('Control+Shift+B'); await p.waitForSelector('#nuBsqPane'); await p.waitForTimeout(300);
	await fiOpen(p); await p.click('#nuFormInfo .nuFiSecHead');
	await p.keyboard.press('Escape'); await p.waitForTimeout(300);
	expect(!(await p.isVisible('#nuFormInfo')) && await pane() === 1, 'first Esc: Form info closed, pane open');
	await p.mouse.click(200, 450); await p.keyboard.press('Escape'); await p.waitForTimeout(300);
	expect(await pane() === 0, 'second Esc (focus on the page) closes the pane');
};

T.form_info_edit = async (s) => {
	// 0.8.1185: description and code changed in the panel (builder API, live form)
	const p = s.ga, fid = 'samplecustomer', q = (v) => v.replace(/\\/g, '\\\\').replace(/'/g, "''");
	const old = sql("SELECT CONCAT(sfo_description, '|', sfo_code) FROM zzzzsys_form WHERE zzzzsys_form_id = '" + fid + "'").split('|');
	try {
		await open(p, 'index.php?p=form&f=' + fid);
		await fiOpen(p);
		await p.click('#nuFormInfo [data-key="description"] .nuFiChange');
		await p.fill('#nuFormInfo [data-key="description"] .nuFiInput', 'E2E described');
		await p.press('#nuFormInfo [data-key="description"] .nuFiInput', 'Enter');
		await p.waitForSelector('#nuFormInfo [data-key="description"] .nuFiInput', { state: 'detached' });
		expect((await p.textContent('#nuFormInfo [data-key="description"] .nuFiVal')).trim() === 'E2E described', 'shown value');
		expect(sql("SELECT sfo_description FROM zzzzsys_form WHERE zzzzsys_form_id = '" + fid + "'") === 'E2E described', 'description not saved');
		expect((await p.getAttribute('#nuFormInfoCopyAll', 'data-nu-copy-text')).includes(': E2E described'), 'copy all not updated');
		// a code another form has: the API's error, the field stays open; Esc gives up
		const other = sql("SELECT sfo_code FROM zzzzsys_form WHERE zzzzsys_form_id <> '" + fid + "' AND sfo_code <> '' LIMIT 1");
		await p.click('#nuFormInfo [data-key="code"] .nuFiChange');
		await p.fill('#nuFormInfo [data-key="code"] .nuFiInput', other);
		await p.click('#nuFormInfo [data-key="code"] .nuFiSave');
		await p.waitForSelector('#nuFormInfo [data-key="code"] .nuFiErr:not([hidden])', { timeout: 5000 });
		await p.press('#nuFormInfo [data-key="code"] .nuFiInput', 'Escape');
		expect(await p.locator('#nuFormInfo [data-key="code"] .nuFiInput').count() === 0 && await p.isVisible('#nuFormInfo'), 'Esc: field closed, panel open');
		expect(sql("SELECT sfo_code FROM zzzzsys_form WHERE zzzzsys_form_id = '" + fid + "'") === old[1], 'code changed');
	} finally {
		sql("UPDATE zzzzsys_form SET sfo_description = '" + q(old[0]) + "', sfo_code = '" + q(old[1]) + "' WHERE zzzzsys_form_id = '" + fid + "'");
	}
};

T.form_info = async (s) => {
	// 0.8.1638 (the owner picked Option A "clean sheet, context first"): head = description · code · type, a context line for the page,
	// only what helps on that page – the list: Data · Form, rows / search / sort; a record: Record first; no stored browse SQL anywhere
	const p = s.ga, id = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	const keys = () => p.$$eval('#nuFormInfo .nuFormInfoRow', rs => rs.map(r => r.dataset.key));
	const val = k => p.textContent('#nuFormInfo .nuFormInfoRow[data-key="' + k + '"] dd').then(t => t.trim());
	const secs = () => p.$$eval('#nuFormInfo .nuFiSec', ss => ss.map(x => x.dataset.group + ':' + [...x.querySelectorAll('.nuFormInfoRow')].map(r => r.dataset.key).join(',')));
	const head = () => p.$$eval('#nuFormInfo .nuFiHead .nuFormInfoRow', rs => rs.map(r => r.dataset.key).join(','));
	await open(p, 'index.php?p=form&f=samplecustomer&q=a&sort=1&dir=desc');
	await fiOpen(p);
	let k = await keys();
	expect(['code', 'description', 'type', 'form_id', 'table', 'pk'].every(x => k.includes(x)) && !k.some(x => /^browse_/.test(x)) && !k.includes('record_id'), 'list: ' + k);
	expect(await val('table') === 'sample_customer' && await val('form_id') === 'samplecustomer', 'list values');
	expect(await head() === 'description,code,type', 'head: ' + await head());
	let sc = await secs();
	expect(sc.length === 2 && /^data:table,pk$/.test(sc[0]) && /^form:form_id/.test(sc[1]), 'list sections: ' + sc);
	const ctx = (await p.textContent('#nuFormInfo .nuFiCtx[data-ctx="list"]')).replace(/\s+/g, ' ');
	expect(/\d+ records/.test(ctx) && /search “a”/.test(ctx) && /sorted by .+ ↓/.test(ctx), 'list context: ' + ctx);
	expect((await p.getAttribute('#nuFormInfoCopyAll', 'data-nu-copy-text')).includes('\nList: '), 'Copy all with the list line');
	expect(await p.isVisible('#nuFormInfo .nuFiFoot [data-nu-fi-click="nuBrowseSqlEdit"]') && /design=1/.test(await p.getAttribute('#nuFormInfo .nuFiFoot a.nuFiLink', 'href')), 'list footer');
	await p.click('#nuFormInfo .nuFiFoot [data-nu-fi-click="nuBrowseSqlEdit"]');
	await p.waitForSelector('#nuBsqPane', { timeout: 8000 });
	expect(!(await p.isVisible('#nuFormInfo')), 'footer Browse SQL: panel closed, side pane open');
	// a new record: context "New record", no record section, no created / changed, no stored browse SQL; footer Code opens the code pane
	await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
	await fiOpen(p);
	k = await keys();
	expect(!k.includes('record_id') && !k.includes('created') && !k.some(x => /^browse_/.test(x)) && await p.locator('#nuFormInfo .nuFiCtx[data-ctx="new"]').count() === 1, 'new record: ' + k);
	expect(await p.locator('#nuFormInfo .nuFiDirty').isHidden(), 'not edited: no Unsaved changes');
	if (await p.isVisible('#nuFormInfo .nuFiFoot [data-nu-fi-click="nuEditCodeEdit"]')) {
		await p.click('#nuFormInfo .nuFiFoot [data-nu-fi-click="nuEditCodeEdit"]');
		await p.waitForSelector('.nuEcpPane', { timeout: 8000 });
	}
	// created / changed from the audit trail (rows written here and removed again)
	const aid = 'e2efi' + Date.now().toString(36);
	const ins = (n, at, act, login) => sql("INSERT INTO zzzzsys_nunext_audit (zzzzsys_nunext_audit_id, change_id, changed_at, login, action, table_name, record_id, column_name) VALUES ('" + aid + n + "', '" + aid + n + "', '" + at + "', '" + login + "', '" + act + "', 'sample_customer', '" + id + "', '')");
	try {
		ins('a', '2026-01-02 03:04:05', 'insert', 'e2e_maker'); ins('b', '2099-02-03 04:05:06', 'update', 'e2e_changer');   // later than any change of earlier tests
		await open(p, 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(id));
		await fiOpen(p);
		expect(await val('record_id') === id, 'record id: ' + await val('record_id'));
		sc = await secs();
		expect(/^record:record_id,created,changed$/.test(sc[0]) && /^data:/.test(sc[1]) && /^form:/.test(sc[2]), 'record first: ' + sc);
		expect(/02[./]01[./]2026 03:04:05 · e2e_maker/.test(await val('created')) && /03[./]02[./]2099 04:05:06 · e2e_changer/.test(await val('changed')), 'created / changed: ' + await val('created') + ' | ' + await val('changed'));
		const rc = (await p.textContent('#nuFormInfo .nuFiCtx[data-ctx="record"]')).replace(/\s+/g, ' ');
		expect(rc.includes(id) && /e2e_changer/.test(rc), 'record context: ' + rc);
		const copied = await p.evaluate(() => { const b = document.querySelector('#nuFormInfo [data-key="record_id"] [data-nu-copy-text]'); return b && b.getAttribute('data-nu-copy-text'); });
		const all = await p.getAttribute('#nuFormInfoCopyAll', 'data-nu-copy-text');
		expect(copied === id && all.includes('Table: sample_customer') && all.includes(id) && all.includes('Type: '), 'copy texts: ' + all);
		const hist = p.locator('#nuFormInfo .nuFiFoot a[href*="audithistory"]');
		if (await hist.count()) expect(/r=/.test(await hist.getAttribute('href')), 'history link');
		// edited: "Unsaved changes" in the context line
		await p.keyboard.press('Escape');
		await p.evaluate(() => { const f = document.querySelector('#nuEditForm input[data-nu-field]:not([type=hidden]):not([readonly])'); $(f).val($(f).val() + ' ').change(); });
		await fiOpen(p);
		expect(await p.isVisible('#nuFormInfo .nuFiDirty'), 'edited: Unsaved changes shown');
		await p.evaluate(() => nuHasNotBeenEdited());
	} finally { sql("DELETE FROM zzzzsys_nunext_audit WHERE zzzzsys_nunext_audit_id LIKE '" + aid + "%'"); }
	// not for other users
	sql("DELETE FROM zzzzsys_nunext_admin_user WHERE zzzzsys_nunext_admin_user_id = 'sample_ben'");
	const u = await login('sample_ben', UPW);
	await open(u, 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(id));
	expect(await u.locator('#nuFormInfoBtn').count() === 0, 'a normal user sees the form info');
	await u.context().close();
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// 0.8.627: a key after the label of unique fields (after the red * when also required) with its own tooltip; no legend below the form;
// the key also on nuBuilder Next's own pages (user form: login name, code)
T.unique_key_mark = async (s) => {
	const p = s.ga;
	const cust = sql('SELECT MIN(sample_customer_id) FROM sample_customer');
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + cust);
	const m = id => p.evaluate(i => { const l = document.getElementById('label_' + i); if (!l) return null; const marks = l.querySelector('.nuMarks');
		const k = l.querySelector('.nuMarkUnique');
		return { order: marks ? Array.from(marks.querySelectorAll('.nuMarkRequired, .nuMarkUnique')).map(e => e.classList.contains('nuMarkUnique') ? 'key' : '*').join(' ') : '',
			icon: k ? !!k.querySelector('i.bi-key') : false, tip: k ? (k.getAttribute('data-bs-original-title') || k.getAttribute('title') || '') : '', aria: k ? k.getAttribute('aria-label') : '',
			focus: k ? k.tabIndex : -1, reqTitle: (l.querySelector('.nuMarkRequired') || {}).title || '' }; }, id);
	const code = await m('cus_code'), name = await m('cus_name');
	expect(code && code.order === '* key' && code.icon && /^Required, and must be unique/.test(code.aria) && code.focus === -1, 'required + unique: ' + JSON.stringify(code));
	expect(name && name.order === '*' && name.reqTitle === 'Required field', 'required only: ' + JSON.stringify(name));
	expect(await p.locator('#nuMarksLegend').count() === 0 && await p.locator('.bi-diamond-fill').count() === 0, 'legend / diamond still there');
	await p.hover('#label_cus_code .nuMarkUnique'); await p.waitForTimeout(400);
	expect(/must be unique/.test(await p.locator('.tooltip').first().textContent().catch(() => '')), 'no tooltip on the key');
	const ord = sql('SELECT MIN(sample_order_id) FROM sample_order');
	await open(p, 'index.php?p=form&f=sampleorder&r=' + ord);
	const num = await m('ord_number');
	expect(num && num.order === 'key' && /^Must be unique/.test(num.aria), 'unique only: ' + JSON.stringify(num));
	const uid = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'");
	await open(p, 'index.php?p=user&id=' + uid);
	expect(await p.locator('label[for=sus_login_name] .nuMarkUnique i.bi-key').count() === 1 && await p.locator('label[for=sus_code] .nuMarkUnique').count() === 1, 'user form: no key');
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// run buttons (0.8.558): the label is HTML as in nuBuilder – an icon-only label shows the icon (not the target form's id) and gets a name;
// a text label stays text; an empty label is an empty button named after the target form (0.8.559)
T.run_button_label = async (s) => {
	const p = s.ga;
	const tab = sql("SELECT zzzzsys_tab_id FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = 'samplecustomer' ORDER BY syt_order LIMIT 1");
	if (!tab) { s.skip = 'no sample data'; return; }
	const desc = sql("SELECT sfo_description FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleproduct'");
	sql(`INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_zzzzsys_tab_id, sob_all_type, sob_all_id, sob_all_label, sob_all_order, sob_all_top, sob_all_left, sob_all_width, sob_all_height, sob_all_access, sob_run_zzzzsys_form_id, sob_run_method, sob_run_type, sob_run_target, sob_run_id)
		VALUES ('e2erunicon', 'samplecustomer', '${tab}', 'run', 'e2e_runicon', '<i class="fa fa-table" aria-hidden="true"></i>', 997, 900, 20, 30, 25, '0', 'sampleproduct', 'b', 'F', '0', ''),
		('e2eruntext', 'samplecustomer', '${tab}', 'run', 'e2e_runtext', 'Products <b>now</b>', 996, 900, 80, 140, 25, '0', 'sampleproduct', 'b', 'F', '0', ''),
		('e2erunnone', 'samplecustomer', '${tab}', 'run', 'e2e_runnone', '', 995, 900, 240, 140, 25, '0', 'sampleproduct', 'b', 'F', '0', '')`);
	try {
		await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
		const b = (id) => p.evaluate((id) => { const e = document.getElementById(id); return e && { text: e.textContent.trim(), icon: !!e.querySelector('i.fa-table'), bold: !!e.querySelector('b'), aria: e.getAttribute('aria-label') || '' }; }, id);
		const icon = await b('e2e_runicon'), text = await b('e2e_runtext'), none = await b('e2e_runnone');
		expect(icon && icon.icon && icon.text === '' && icon.aria === desc, 'icon-only label: ' + JSON.stringify(icon));
		expect(text && text.bold && text.text === 'Products now' && text.aria === '', 'text label: ' + JSON.stringify(text));
		expect(none && none.text === '' && none.aria === desc, 'empty label (0.8.559: empty as nuBuilder, named after the target): ' + JSON.stringify(none));
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		sql("DELETE FROM zzzzsys_object WHERE zzzzsys_object_id IN ('e2erunicon', 'e2eruntext', 'e2erunnone')");
	}
};

// 0.8.829: run buttons to a form / procedure the user may not open are not shown (an empty hidden placeholder keeps the id)
T.run_button_rights = async (s) => {
	const tab = sql("SELECT zzzzsys_tab_id FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = 'samplecustomer' ORDER BY syt_order LIMIT 1");
	if (!tab) { s.skip = 'no sample data'; return; }
	sql("INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_php, sph_global) VALUES ('e2e_rr_proc', 'e2e_rr_proc', 'e2e', '', '0')");
	sql(`INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_zzzzsys_tab_id, sob_all_type, sob_all_id, sob_all_label, sob_all_order, sob_all_top, sob_all_left, sob_all_width, sob_all_height, sob_all_access, sob_run_zzzzsys_form_id, sob_run_method, sob_run_type, sob_run_target, sob_run_id)
		VALUES ('e2err_ok', 'samplecustomer', '${tab}', 'run', 'e2e_rr_ok', 'Products', 997, 900, 20, 120, 25, '0', 'sampleproduct', 'b', 'F', '0', ''),
		('e2err_no', 'samplecustomer', '${tab}', 'run', 'e2e_rr_no', 'All', 996, 900, 160, 120, 25, '0', 'sampleall', 'b', 'F', '0', ''),
		('e2err_pr', 'samplecustomer', '${tab}', 'run', 'e2e_rr_pr', 'Proc', 995, 900, 300, 120, 25, '0', 'e2e_rr_proc', 'b', 'P', '0', '')`);
	let u = null;
	try {
		u = await login('sample_dario', UPW);                       // no add right on customers: an existing record
		await open(u, 'index.php?p=form&f=samplecustomer&r=' + sql('SELECT MIN(sample_customer_id) FROM sample_customer'));
		const st = (id) => u.evaluate((id) => { const e = document.getElementById(id); return !e ? 'none' : (e.getAttribute('data-nu-run-denied') ? 'denied' : (e.offsetParent ? 'shown' : 'hidden')); }, id);
		expect(await st('e2e_rr_ok') === 'shown', 'allowed form button: ' + await st('e2e_rr_ok'));
		expect(await st('e2e_rr_no') === 'denied', 'form without the view right: ' + await st('e2e_rr_no'));
		expect(await st('e2e_rr_pr') === 'denied', 'procedure without access: ' + await st('e2e_rr_pr'));
		expect(u.errors.length === 0, u.errors.slice(0, 2).join(' | '));
		// the globeadmin sees all three
		await open(s.ga, 'index.php?p=form&f=samplecustomer&r=-1');
		expect(await s.ga.locator('#e2e_rr_no.nuRunButton').count() === 1 && await s.ga.locator('#e2e_rr_pr.nuRunButton').count() === 1, 'globeadmin misses buttons');
	} finally {
		if (u) await u.context().close();
		sql("DELETE FROM zzzzsys_object WHERE zzzzsys_object_id IN ('e2err_ok', 'e2err_no', 'e2err_pr')");
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_rr_proc'");
	}
};

// 0.8.830: run objects of type URL – stored in sob_all_json nunext.url (set through the design API), hash variables URL-encoded,
// javascript: refused, new tab by default, iframe with the host in the page's frame-src
T.run_button_url = async (s) => {
	const p = s.ga;
	const tab = sql("SELECT zzzzsys_tab_id FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = 'samplecustomer' ORDER BY syt_order LIMIT 1");
	if (!tab) { s.skip = 'no sample data'; return; }
	const rec = sql('SELECT MIN(sample_customer_id) FROM sample_customer');
	sql(`INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_zzzzsys_tab_id, sob_all_type, sob_all_id, sob_all_label, sob_all_order, sob_all_top, sob_all_left, sob_all_width, sob_all_height, sob_all_access, sob_run_zzzzsys_form_id, sob_run_method, sob_run_type, sob_run_target, sob_run_id)
		VALUES ('e2eru_btn', 'samplecustomer', '${tab}', 'run', 'e2e_ru_btn', 'Web', 997, 900, 20, 120, 25, '0', 'sampleproduct', 'b', 'F', '0', ''),
		('e2eru_ifr', 'samplecustomer', '${tab}', 'run', 'e2e_ru_ifr', '', 996, 940, 20, 300, 80, '0', '', 'i', '', '0', '')`);
	try {
		await open(p, 'index.php?p=form&f=samplecustomer&r=' + rec);
		const api = (body) => p.evaluate(async (bd) => {
			const csrf = (window.nuNext && window.nuNext.csrf) || document.querySelector('input[name=_csrf]').value;
			const r = await fetch('index.php?p=builderapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify(bd) });
			return Object.assign({ status: r.status }, await r.json());
		}, Object.assign({ form_id: 'samplecustomer' }, body));
		let r = await api({ action: 'object.save', object_id: 'e2eru_btn', fields: { nunext_run_url: 'javascript:alert(1)' } });
		expect(!r.ok, 'javascript: URL accepted');
		r = await api({ action: 'object.save', object_id: 'e2eru_btn', fields: { nunext_run_url: 'https://example.com/c?id=#RECORD_ID#&n=#cus_name#', sob_run_target: '2' } });
		expect(r.ok, 'save URL: ' + (r.error || ''));
		const js = JSON.parse(sql("SELECT sob_all_json FROM zzzzsys_object WHERE zzzzsys_object_id = 'e2eru_btn'") || '{}');
		expect(js.nunext && js.nunext.url && sql("SELECT IFNULL(sob_run_zzzzsys_form_id, '') FROM zzzzsys_object WHERE zzzzsys_object_id = 'e2eru_btn'") === '', 'stored: ' + JSON.stringify(js));
		sql(`UPDATE zzzzsys_object SET sob_all_json = '{"nunext":{"url":"https://example.org/frame"}}' WHERE zzzzsys_object_id = 'e2eru_ifr'`);
		const resp = await p.goto(BASE + 'index.php?p=form&f=samplecustomer&r=' + rec); await p.waitForLoadState('domcontentloaded');
		const csp = (await resp.headerValue('content-security-policy')) || '';
		expect(/frame-src 'self' https: https:\/\/example\.org/.test(csp), 'frame-src: ' + csp.slice(0, 300));
		const name = sql("SELECT cus_name FROM sample_customer WHERE sample_customer_id = '" + rec + "'");
		const u = await p.getAttribute('#e2e_ru_btn', 'data-nu-run-url');
		expect(u === 'https://example.com/c?id=' + rec + '&n=' + encodeURIComponent(name).replace(/[!'()*]/g, c => '%' + c.charCodeAt(0).toString(16).toUpperCase()), 'url: ' + u);
		expect(await p.getAttribute('#e2e_ru_ifr', 'src') === 'https://example.org/frame', 'iframe src');
		await p.context().route('https://example.com/**', route => route.fulfill({ status: 200, body: 'ok' }));
		const [tab2] = await Promise.all([p.context().waitForEvent('page'), p.click('#e2e_ru_btn')]);
		await tab2.waitForLoadState().catch(() => {});
		expect(/^https:\/\/example\.com\/c\?id=/.test(tab2.url()), 'new tab: ' + tab2.url());
		await tab2.close();
	} finally {
		sql("DELETE FROM zzzzsys_object WHERE zzzzsys_object_id IN ('e2eru_btn', 'e2eru_ifr')");
	}
};

// nuBuilder permalinks (0.8.568): index.php?f=…&r=…&h=… opens that form and record (before: the start page, also on F5); "undefined" is
// ignored; F5 on the form stays on the form; nuSetURLPermaLink() writes nuBuilder Next's own address
T.permalink = async (s) => {
	const p = s.ga;
	const rec = sql('SELECT MIN(sample_customer_id) FROM sample_customer');
	if (!rec) { s.skip = 'no sample data'; return; }
	const at = () => { const u = new URL(p.url()); return [u.searchParams.get('p'), u.searchParams.get('f'), u.searchParams.get('r')].join('|'); };
	await p.goto(BASE + 'index.php?f=samplecustomer&r=' + rec + '&h=undefined'); await p.waitForLoadState('networkidle');
	expect(at() === 'form|samplecustomer|' + rec && await p.locator('#cus_name').count() === 1, 'permalink: ' + p.url());
	await p.reload(); await p.waitForLoadState('networkidle');
	expect(at() === 'form|samplecustomer|' + rec, 'F5: ' + p.url());
	await p.goto(BASE + 'index.php?f=samplecustomer&r=undefined'); await p.waitForLoadState('networkidle');
	expect(at() === 'form|samplecustomer|', 'r=undefined: the list – ' + p.url());
	await p.goto(BASE + 'index.php?f=samplecustomer&r=' + rec); await p.waitForLoadState('networkidle');
	await p.evaluate(() => { history.replaceState(null, '', location.pathname + '?p=form&f=samplecustomer'); nuSetURLPermaLink(); });
	expect(at() === 'form|samplecustomer|' + rec, 'nuSetURLPermaLink: ' + p.url());
	// signed out: the sign-in comes first, then the form
	const ctx = await browser.newContext({ locale: 'en-GB' }), q = await ctx.newPage();
	await q.goto(BASE + 'index.php?f=samplecustomer&r=' + rec + '&h=x'); await q.waitForLoadState('networkidle');
	expect(/p=login/.test(q.url()), 'signed out: ' + q.url());
	await ctx.close();
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// 0.8.699: TinyMCE editors of forms start with link_default_target '_blank' (new links open in a new tab); 0.8.700: full screen on top
T.tinymce_link_target = async (s) => {
	const p = s.ga;
	const tab = sql("SELECT zzzzsys_tab_id FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = 'samplecustomer' ORDER BY syt_order LIMIT 1");
	if (!tab) { s.skip = 'no sample data'; return; }
	sql(`INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_zzzzsys_tab_id, sob_all_type, sob_all_id, sob_all_label, sob_all_order, sob_all_top, sob_all_left, sob_all_width, sob_all_height, sob_all_access)
		VALUES ('e2etinyed', 'samplecustomer', '${tab}', 'editor', 'e2e_tinyed', 'E2E editor', 997, 400, 20, 500, 250, '0')`);
	try {
		await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
		try { await p.waitForSelector('.tox-tinymce', { timeout: 10000 }); } catch (e) { s.skip = 'TinyMCE not installed'; return; }
		const t = await p.evaluate(() => { const ed = window.tinymce.get('e2e_tinyed') || window.tinymce.activeEditor; return ed ? ed.options.get('link_default_target') : null; });
		expect(t === '_blank', 'link_default_target: ' + t);
		// 0.8.700: full screen lies over the top bar and the sticky record bar (the canvas's own stacking layer is lifted meanwhile)
		await p.evaluate(() => (window.tinymce.get('e2e_tinyed') || window.tinymce.activeEditor).execCommand('mceFullScreen'));
		await p.waitForTimeout(400);
		const top = await p.evaluate(() => [20, 120, 300].every(y => { const e = document.elementFromPoint(300, y); return !!(e && e.closest('.tox-tinymce')); }));
		await p.evaluate(() => (window.tinymce.get('e2e_tinyed') || window.tinymce.activeEditor).execCommand('mceFullScreen'));
		expect(top, 'full screen editor covered by the page');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		sql("DELETE FROM zzzzsys_object WHERE zzzzsys_object_id = 'e2etinyed'");
	}
};

T.record_compact = async (s) => {                     // 0.8.835: record pages compact (card padding, labels, fields); 16 px fields on phones
	const id = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name LIKE 'sample_%' LIMIT 1").trim();
	await open(s.ga, 'index.php?p=user&id=' + encodeURIComponent(id));
	const m = await s.ga.evaluate(() => { const b = document.querySelector('main .card > .card-body'), i = document.getElementById('sus_name'), l = document.querySelector('main .form-label');
		return { pad: parseFloat(getComputedStyle(b).paddingTop), fs: parseFloat(getComputedStyle(i).fontSize), h: i.getBoundingClientRect().height, lab: parseFloat(getComputedStyle(l).fontSize) }; });
	expect(m.pad <= 12.5 && m.fs < 15 && m.h <= 33 && m.lab <= 14.5, 'record page not compact: ' + JSON.stringify(m));
	const ctx = await browser.newContext({ locale: 'en-GB', viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, storageState: await s.ga.context().storageState() });
	const p = await ctx.newPage();
	try {
		await p.goto(BASE + 'index.php?p=user&id=' + encodeURIComponent(id));
		const fs = await p.evaluate(() => parseFloat(getComputedStyle(document.getElementById('sus_name')).fontSize));
		expect(fs >= 16, 'phone: field text below 16 px (iOS zooms): ' + fs);
	} finally { await ctx.close(); }
	// a list page is not touched by it
	await open(s.ga, 'index.php?p=users');
	expect(!(await s.ga.evaluate(() => document.body.matches(':has(.nuRecHead)'))), 'users list counted as a record page');
};

// 0.8.511: access level – the note on $nuConfig2FAUser (and its switch-on button) only while "Use two-factor authentication" is on
T.access_2fa_note = async (s) => {
	const p = s.ga;
	const id = sql("SELECT zzzzsys_access_id FROM zzzzsys_access WHERE COALESCE(sal_use_2fa, '0') <> '1' ORDER BY sal_code LIMIT 1");
	if (!id) { s.skip = 'no access level without 2FA'; return; }
	await open(p, 'index.php?p=accesslevel&id=' + encodeURIComponent(id));
	expect(await p.locator('#nu2faCfgNote').count() === 1 && !(await p.locator('#nu2faCfgNote').isVisible()), 'note shown while the switch is off');
	await p.locator('label[for=sal_use_2fa]').click(); await p.waitForTimeout(200);
	expect(await p.locator('#nu2faCfgNote').isVisible(), 'note not shown after switching on');
	await p.locator('label[for=sal_use_2fa]').click(); await p.waitForTimeout(200);
	expect(!(await p.locator('#nu2faCfgNote').isVisible()), 'note still shown after switching off');
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.edit_conflict = async (s) => {                        // 0.8.401: concurrent edits – field check, dialog, sub-form rows, delete, "also open", off in Before Edit
	const A = s.ga, B = await login('sample_carla', UPW);
	const cus = 'index.php?p=form&f=samplecustomer&r=sample_cus_01';
	const val = (c) => sql("SELECT " + c + " FROM sample_customer WHERE sample_customer_id = 'sample_cus_01'");
	const save = async (p) => { await p.click('#nuSaveButton'); await p.waitForTimeout(1200); };
	try {
		await open(A, cus); await open(B, cus); await A.waitForTimeout(800);
		await open(A, cus); await A.waitForTimeout(800);                              // A sees B (the first ping of B is done)
		expect(/sample_carla/.test(await A.locator('#nuPresence').textContent().catch(() => '')), 'A does not see that B has the record open');
		// 1. both change the name, B also the e-mail, A the phone: dialog for the name only; "Mine" → B's name, A's phone, B's e-mail
		await A.fill('#cus_name', 'CC name A'); await A.fill('#cus_phone', '+1 555 110 2001'); await save(A);
		await B.fill('#cus_name', 'CC name B'); await B.fill('#cus_email', 'b@example.com'); await save(B);
		expect(await B.locator('#nuConflict').count() === 1, 'no conflict dialog');
		const rows = await B.locator('#nuConflict tbody tr').allTextContents();
		expect(rows.length === 1 && /CC name A/.test(rows[0]) && /CC name B/.test(rows[0]), 'dialog rows: ' + JSON.stringify(rows));
		await B.click('.jconfirm-buttons button:first-child'); await B.waitForLoadState('networkidle'); await B.waitForTimeout(800);
		expect(val('cus_name') === 'CC name B' && val('cus_phone') === '+1 555 110 2001' && val('cus_email') === 'b@example.com', 'after "Mine": ' + [val('cus_name'), val('cus_phone'), val('cus_email')]);
		// 2. "Theirs": the other value stays, B's other field is saved; the same value on both sides is no conflict
		await open(A, cus); await open(B, cus);
		await A.fill('#cus_name', 'CC name A2'); await A.fill('#cus_code', 'C001X'); await save(A);
		await B.fill('#cus_name', 'CC name B2'); await B.fill('#cus_code', 'C001X'); await B.fill('#cus_phone', '+1 555 110 2002'); await save(B);
		expect(await B.locator('#nuConflict tbody tr').count() === 1, 'same value counted as conflict');
		await B.click('#nuConflict input[value="theirs"]');
		await B.click('.jconfirm-buttons button:first-child'); await B.waitForLoadState('networkidle'); await B.waitForTimeout(800);
		expect(val('cus_name') === 'CC name A2' && val('cus_phone') === '+1 555 110 2002', 'after "Theirs": ' + [val('cus_name'), val('cus_phone')]);
		// 3. no change by others → saves at once
		await open(B, cus); await B.fill('#cus_phone', '+1 555 110 2003'); await save(B);
		expect(await B.locator('#nuConflict').count() === 0 && val('cus_phone') === '+1 555 110 2003', 'plain save blocked');
		// 4. sub-form rows: same field of a row; a row deleted by someone else
		const ord = 'index.php?p=form&f=sampleorder&r=sample_ord_1';
		const q1 = sql("SELECT ori_qty FROM sample_order_item WHERE sample_order_item_id = 'sample_ori_1'");
		await open(A, ord); await open(B, ord);
		const rowOf = (p, pk) => p.evaluate((k) => document.querySelector('#sample_items .nuSubformRow[data-nu-primary-key="' + k + '"]').getAttribute('data-nu-prefix'), pk);
		const pa = await rowOf(A, 'sample_ori_1'), pb = await rowOf(B, 'sample_ori_1'), pb2 = await rowOf(B, 'sample_ori_2');
		await A.fill('#' + pa + 'ori_qty', '7'); await save(A);
		sql("DELETE FROM sample_order_item WHERE sample_order_item_id = 'sample_ori_2'");
		await B.fill('#' + pb + 'ori_qty', '9'); await B.fill('#' + pb2 + 'ori_qty', '5'); await save(B);
		const txt = await B.locator('#nuConflict').textContent().catch(() => '');
		expect(/row 1/i.test(txt) && /deleted by someone else/.test(txt), 'sub-form conflict: ' + txt.slice(0, 300));
		await B.click('.jconfirm-buttons button:first-child'); await B.waitForLoadState('networkidle'); await B.waitForTimeout(800);
		expect(Number(sql("SELECT ori_qty FROM sample_order_item WHERE sample_order_item_id = 'sample_ori_1'")) === 9 && q1 !== '', 'sub-form row after "Mine"');
		// 5. delete after someone else changed the record: asked (the test accepts) – then deleted
		const cus7 = 'index.php?p=form&f=samplecustomer&r=sample_cus_07';
		await open(A, cus7); await open(B, cus7);
		await A.fill('#cus_phone', '+1 555 110 2099'); await save(A);
		const asked = [];
		B.removeAllListeners('dialog'); B.on('dialog', d => { asked.push(d.message()); d.accept(); });
		await B.evaluate(() => { window.jQuery.confirm = null; });                   // the plain browser question for "Delete?"
		await B.evaluate(() => nuDeleteAction()); await B.waitForTimeout(600);
		if (await B.locator('#nuConfirm.show .js-confirm-ok').count()) await B.click('#nuConfirm.show .js-confirm-ok');   // own delete dialogue (0.8.763)
		await B.waitForTimeout(1500);
		expect(asked.some(m => /Delete it anyway/.test(m)), 'no question before deleting a changed record: ' + JSON.stringify(asked));
		expect(sql("SELECT COUNT(*) FROM sample_customer WHERE sample_customer_id = 'sample_cus_07'") === '0', 'not deleted after "yes"');
		// 6. switched off in Before Edit: no signatures, no hint
		sql("INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_php) VALUES ('samplecustomer_BE', 'samplecustomer_BE', 'e2e', 'nuNextConflictCheck(false); nuNextPresence(false);')");
		await open(B, 'index.php?p=form&f=samplecustomer&r=sample_cus_02');
		expect(await B.evaluate(() => window.nuNext.cc === null && window.nuNext.presence === false), 'conflict check / hint still on after nuNextConflictCheck(false) / nuNextPresence(false)');
		await open(B, 'index.php?p=form&f=samplecustomer&r=sample_cus_03');
		expect(await B.locator('#nuPresence').count() === 0, 'hint although switched off');
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'samplecustomer_BE'");
		await open(B, 'index.php?p=form&f=samplecustomer&r=sample_cus_03');
		expect(await B.evaluate(() => !!(window.nuNext.cc && window.nuNext.cc.h) && window.nuNext.presence === true), 'conflict check not on by default');
	} finally {
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'samplecustomer_BE'");
		await B.context().close();
	}
};

T.run_button_pivot = async (s) => {
	// run button that shows a saved pivot (0.8.1156): new tab = the pivot alone (list hidden, no close); iframe the same inside the form
	const p = s.ga;
	if (!SITE) { s.skip = 'SITE not set'; return; }
	if (sql("SELECT COUNT(*) FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_all_o45'") !== '1') { s.skip = 'no sample data'; return; }
	const php = (code) => require('child_process').execFileSync('php', ['-r', 'chdir(' + JSON.stringify(SITE) + "); require 'core/nuapp.php'; " + code]).toString();
	const was = sql("SELECT CONCAT_WS('|', sob_run_method, sob_run_target, IFNULL(sob_all_json, '~')) FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_all_o45'").split('|');
	execSync('mysql ' + DB, {input: "DELETE FROM zzzzsys_nunext_list_view WHERE zzzzsys_nunext_list_view_id LIKE 'sample_pv_%'"});
	php("foreach ((new ReflectionMethod('NuSample', 'pivots'))->invoke(null) as [$t, $r]) nu_db()->insert($t, $r);");
	const setRun = (m, tg) => execSync('mysql ' + DB, {input: `UPDATE zzzzsys_object SET sob_run_method = '${m}', sob_run_target = '${tg}', sob_all_json = '{"nunext":{"pivot":{"f":"sampleorder","id":"sample_pv_p2"}}}' WHERE zzzzsys_object_id = 'sample_all_o45'`});
	const rec = sql('SELECT sample_all_id FROM sample_all LIMIT 1');
	try {
		setRun('b', '2');
		await open(p, 'index.php?p=form&f=sampleall&r=' + encodeURIComponent(rec));
		const btn = p.locator('#all_run_form');
		expect(await btn.getAttribute('data-nu-run-url').then((u) => /p=form&f=sampleorder&pivot=sample_pv_p2&pvonly=1/.test(u || '')), 'button url');
		const [tab] = await Promise.all([p.context().waitForEvent('page'), p.evaluate(() => document.querySelector('#all_run_form').click())]);
		await tab.waitForSelector('#nuPvTable', {timeout: 15000}); await tab.waitForTimeout(500);
		const st = await tab.evaluate(() => ({only: document.documentElement.classList.contains('nuPvOnly'), close: !!document.querySelector('#nuPvDlg .btn-close'),
			rows: document.querySelectorAll('#nuPvTable tbody tr').length, main: getComputedStyle(document.querySelector('main') || document.body).visibility}));
		expect(st.only && !st.close && st.rows > 0 && st.rows <= 5 && st.main === 'hidden', 'pivot only: ' + JSON.stringify(st));
		await tab.close();
		setRun('i', '0');
		await open(p, 'index.php?p=form&f=sampleall&r=' + encodeURIComponent(rec));
		const fr = p.locator('iframe#all_run_form');
		expect(await fr.count() === 1, 'iframe rendered');
		await p.evaluate(() => { const f = document.querySelector('iframe#all_run_form'); const tab = f && f.closest('.tab-pane'); if (tab && tab.id) { const l = document.querySelector('[data-bs-target="#' + tab.id + '"], [href="#' + tab.id + '"]'); if (l) l.click(); } });
		const fh = await fr.elementHandle(); const fc = await fh.contentFrame();
		await fc.waitForSelector('#nuPvTable', {timeout: 15000});
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		execSync('mysql ' + DB, {input: `UPDATE zzzzsys_object SET sob_run_method = '${was[0]}', sob_run_target = '${was[1]}', sob_all_json = ${was[2] === '~' ? 'NULL' : "'" + was[2].replace(/'/g, "''") + "'"} WHERE zzzzsys_object_id = 'sample_all_o45';
			DELETE FROM zzzzsys_nunext_list_view WHERE zzzzsys_nunext_list_view_id LIKE 'sample_pv_%'`});
	}
};

// 0.8.1165: calendar objects (an HTML object with nunext.calendar: a list's calendar with a filter of the record, or SQL) and the dashboard widget
T.calendar_object = async (s) => {
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'") !== '1') { s.skip = 'no sample data'; return; }
	const oldJson = sql("SELECT IFNULL(sfo_json, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'");
	const tab = sql("SELECT zzzzsys_tab_id FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = 'samplecustomer' ORDER BY syt_order LIMIT 1");
	const cus = sql("SELECT ord_sample_customer_id FROM sample_order GROUP BY 1 ORDER BY COUNT(*) DESC, 1 LIMIT 1");
	const first = sql(`SELECT CONCAT(MIN(ord_date), '|', COUNT(*)) FROM sample_order WHERE ord_sample_customer_id = '${cus}'`).split('|');
	const lc = JSON.stringify({nunext: {calendar: {start: 'sample_order_b2', title: 'sample_order_b1', drag: false}}});
	const obj = (id, top, c) => `INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_zzzzsys_tab_id, sob_all_type, sob_all_id, sob_all_label, sob_all_top, sob_all_left, sob_all_width, sob_all_height, sob_all_order, sob_html_code, sob_all_json)
		VALUES ('${id}', 'samplecustomer', '${tab}', 'html', '${id}', 'Calendar', ${top}, 20, 700, 460, 990, '', '${JSON.stringify({nunext: {calendar: c}}).replace(/'/g, "''")}');`;
	execSync('mysql ' + DB, {input: `UPDATE zzzzsys_form SET sfo_json = '${lc}' WHERE zzzzsys_form_id = 'sampleorder';`
		+ obj('e2e_cal_f', 2000, {src: 'form', form: 'sampleorder', filter: '#RECORD_ID#'})
		+ obj('e2e_cal_s', 2500, {src: 'sql', sql: "SELECT sample_order_id AS id, ord_date AS start, ord_number AS title, ord_status AS `group` FROM sample_order WHERE ord_sample_customer_id = '#RECORD_ID#'", edit_form: 'sampleorder', start_field: 'ord_date'})
		+ "INSERT INTO zzzzsys_nunext_widget (zzzzsys_nunext_widget_id, dashboard_id, sort_order, type, title, source, query, options) VALUES ('e2e_cal_w', 'sample_dash_country', 999, 'calendar', 'Orders', 'sql', 'SELECT sample_order_id AS nu_record_id, ord_date AS start, ord_number AS title, ord_status AS `group` FROM sample_order', '{\"width\":12,\"height\":420,\"link_type\":\"form\",\"link\":\"sampleorder\",\"cache\":0}')"});
	try {
		await open(p, 'index.php?p=form&f=samplecustomer&r=' + cus);
		for (const id of ['e2e_cal_f', 'e2e_cal_s']) {
			await p.waitForSelector(`#${id} .nuCalRoot`, {timeout: 8000});
			await p.evaluate(([id, d]) => document.querySelector(`#${id} .nuCalHost`)._nuCal.gotoDate(d), [id, first[0]]);
			await p.waitForTimeout(800);
			const n = await p.evaluate((id) => { const h = document.querySelector(`#${id} .nuCalHost`); return h._nuCal.getEvents().length; }, id);
			expect(n >= 1 && n <= Number(first[1]), id + ': events of this customer only: ' + n + ' / ' + first[1]);
			// one calendar per box (the script came twice when the form also had a dashboard: two calendars, one drawn, the other moved)
			expect(await p.locator(`#${id} .nuCalRoot`).count() === 1, id + ': calendars in the box: ' + await p.locator(`#${id} .nuCalRoot`).count());
		}
		expect(await p.locator('script[src*="nucalendar"]').count() <= 1, 'calendar script loaded twice');
		// SQL source: the group filter chips and a click opening the record of the edit form
		// a visible event: a day with many orders (added by earlier tests) folds the rest behind "+ more"
		await p.locator('#e2e_cal_s .nuCalEv:visible').first().waitFor({ timeout: 8000 }).catch(() => {});
		const ev = p.locator('#e2e_cal_s .nuCalEv:visible').first();
		if (!await ev.count()) throw new Error('no visible event: ' + JSON.stringify(await p.evaluate(() => { const h = document.querySelector('#e2e_cal_s .nuCalHost'), c = h._nuCal;
			return {n: c.getEvents().length, view: c.view.title, shown: (h.querySelector('.nuCalTitle') || {}).textContent, calendars: h.querySelectorAll('.nuCalRoot').length}; })));
		await ev.scrollIntoViewIfNeeded();
		await ev.click({ timeout: 10000 });
		await p.waitForSelector('.nuCalRecDlg.show iframe');
		await p.frameLocator('.nuCalRecDlg.show iframe').locator('#ord_number').waitFor();
		await p.click('.nuCalRecDlg .btn-close');
		// dashboard widget on the sample start page
		await open(p, 'index.php?p=form&f=samplehome&r=-1');
		await p.waitForSelector('[data-nu-dashboard] .nuDashCal .nuCalRoot', {timeout: 10000});
		await p.evaluate((d) => document.querySelector('.nuDashCal')._nuCal.gotoDate(d), first[0]);
		await p.waitForSelector('.nuDashCal .nuCalEv', {timeout: 5000});
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		execSync('mysql ' + DB, {input: `DELETE FROM zzzzsys_object WHERE zzzzsys_object_id IN ('e2e_cal_f', 'e2e_cal_s'); DELETE FROM zzzzsys_nunext_widget WHERE zzzzsys_nunext_widget_id = 'e2e_cal_w';
			UPDATE zzzzsys_form SET sfo_json = ${oldJson === '' ? 'NULL' : `'${oldJson.replace(/'/g, "''")}'`} WHERE zzzzsys_form_id = 'sampleorder'`});
	}
};

T.subform_index = async () => {                         // 0.8.366: link columns of sub-forms have an index (sample application)
	const n = sql("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'sample_order_item' AND column_name = 'ori_sample_order_id' AND seq_in_index = 1");
	expect(Number(n) > 0, 'sample_order_item.ori_sample_order_id has no index (Sample data → Refresh adds it)');
};

T.notification_link = async () => {                      // 0.8.367: a javascript: link written past the form never reaches the bell
	sql("INSERT INTO zzzzsys_nunext_notification (zzzzsys_nunext_notification_id, title, body, level, link, audience, mode, status, created_at, created_by) VALUES "
		+ "('e2e_ntf_js', 'E2E link', 'x', 'info', 'javascript:alert(1)', '{\"all\":true}', 'live', 'published', NOW(), 'globeadmin')");
	const u = await login('sample_anna', UPW);
	const j = await u.evaluate(() => fetch('index.php?p=notifyapi').then(r => r.json()));
	const it = (j.items || []).find(x => x.id === 'e2e_ntf_js');
	await u.context().close();
	sql("DELETE FROM zzzzsys_nunext_notification WHERE zzzzsys_nunext_notification_id = 'e2e_ntf_js'");
	expect(it, 'the notification is not in the bell');
	expect(it.link === '', 'the bell sends the javascript: link: ' + it.link);
};

// 0.8.622: UUID keys – a new table with key type UUID (VARCHAR(36)); a record saved in its form gets a UUID v7, a 25-character key still nu_id
T.uuid_keys = async (s) => {
	const p = s.ga;
	const meta = ['zzzzsys_form', 'zzzzsys_object', 'zzzzsys_tab', 'zzzzsys_event', 'zzzzsys_browse', 'zzzzsys_php', 'zzzzsys_access_form'];
	const keep = path.join(require('os').tmpdir(), 'nunext-e2e-uuid.sql');
	execSync('mysqldump ' + DB + ' ' + meta.join(' ') + ' > ' + keep);
	try {
		await open(p, 'index.php?p=builder&f=samplecustomer');
		const api = (body) => p.evaluate(async (bd) => {
			const csrf = (window.nuNext && window.nuNext.csrf) || document.querySelector('input[name=_csrf]').value;
			const r = await fetch('index.php?p=builderapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify(bd) });
			return Object.assign({ status: r.status }, await r.json());
		}, body);
		const mk = async (code, pkType) => {
			const r = await api({ action: 'form.create', description: 'E2E ' + code, code, type: 'browseedit', layout: 'absolute', table_mode: 'new', table: code, primary_key: '', pk_type: pkType,
				audit: false, nulog: false, columns: [{ name: code + '_name', type: 'text', length: '50', required: false, label: 'Name' }, { name: code + '_ref', type: 'uuid', length: '', required: false, label: 'Ref' }], levels: [] });
			expect(r.ok && r.form_id, 'form.create ' + code + ': ' + (r.error || JSON.stringify(r).slice(0, 200)));
			return r.form_id;
		};
		const fu = await mk('e2e_uuid', 'uuid'), fi = await mk('e2e_nuid', 'id');
		const colType = (t, c) => sql("SELECT CONCAT(DATA_TYPE, '(', CHARACTER_MAXIMUM_LENGTH, ')') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" + t + "' AND COLUMN_NAME = '" + c + "'");
		expect(colType('e2e_uuid', 'e2e_uuid_id') === 'varchar(36)' && colType('e2e_nuid', 'e2e_nuid_id') === 'varchar(25)' && colType('e2e_uuid', 'e2e_uuid_ref') === 'varchar(36)', 'column types');
		const save = async (f, field) => {
			await open(p, 'index.php?p=form&f=' + f + '&r=-1');
			return p.evaluate(async ([fld]) => { const r = await fetch('index.php?p=formapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': nuNext.csrf },
				body: JSON.stringify({ action: 'save', form_id: nuNext.form.id, record_id: '-1', values: { [fld]: 'E2E' }, edited: [fld] }) }); return r.json(); }, [field]);
		};
		const a = await save(fu, 'e2e_uuid_name'), b = await save(fi, 'e2e_nuid_name');
		expect(/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/.test(String(a.record_id)), 'UUID key: ' + JSON.stringify(a));
		expect(b.record_id && String(b.record_id).length < 36 && !/-/.test(String(b.record_id)), 'nuBuilder key: ' + JSON.stringify(b));
		expect(sql("SELECT e2e_uuid_name FROM e2e_uuid WHERE e2e_uuid_id = '" + a.record_id + "'") === 'E2E', 'UUID record not stored');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		execSync('mysql ' + DB + ' < ' + keep);
		sql('DROP TABLE IF EXISTS e2e_uuid, e2e_nuid');
	}
};

// 0.8.500: user and procedure pages – (i) shows the record ID (with copy buttons) instead of "ID …" in the title bar
T.record_info = async (s) => {
	const p = s.ga;
	const uid = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'");
	const pid = sql("SELECT zzzzsys_php_id FROM zzzzsys_php WHERE zzzzsys_php_id = 'sample_proc_hello'");
	if (!uid || !pid) { s.skip = 'no sample data'; return; }
	for (const [url, id] of [['index.php?p=user&id=' + uid, uid], ['index.php?p=procedures&id=' + pid, pid]]) {
		await open(p, url);
		await p.click('#nuRecInfoBtn'); await p.waitForTimeout(200);
		expect(await p.locator('#nuRecInfo [data-key="record_id"] code').textContent() === id, 'record ID not shown on ' + url);
		expect((await p.getAttribute('#nuRecInfoCopyAll', 'data-nu-copy-text')).includes(id), 'Copy all without the ID on ' + url);
	}
	await open(p, 'index.php?p=user&id=new');
	expect(await p.locator('#nuRecInfoBtn').count() === 0, 'new user has a record info');
	// 0.8.553: own pages are not audited – Created / Changed come from the log (first …_created, last …_updated; a login link is no creation)
	const logRow = (lid, t, login, ev) => "('" + lid + "', '" + t + "', '', '" + login + "', '127.0.0.1', '" + ev + "', 'zzzzsys_user', '" + uid + "', '{}')";
	// stamps of earlier saves (0.8.759) win over the log: take them away for this check
	const sjOld = sql("SELECT IFNULL(sus_json, '') FROM zzzzsys_user WHERE zzzzsys_user_id = '" + uid + "'");
	if (/NUNEXT_(CREATED|CHANGED)/.test(sjOld)) sql("UPDATE zzzzsys_user SET sus_json = JSON_REMOVE(sus_json, '$.NUNEXT_CREATED', '$.NUNEXT_CHANGED') WHERE zzzzsys_user_id = '" + uid + "' AND JSON_VALID(sus_json)");
	sql('INSERT INTO zzzzsys_nunext_log (zzzzsys_nunext_log_id, log_time, user_id, login, ip, event, object, record_id, details) VALUES ' +
		[logRow('e2elog1', '2000-01-02 03:04:05', 'e2e_maker', 'user_created'), logRow('e2elog2', '2099-02-03 04:05:06', 'e2e_editor', 'user_updated'),
			logRow('e2elog3', '2099-03-04 05:06:07', 'e2e_other', 'login_token_created')].join(', '));
	try {
		await open(p, 'index.php?p=user&id=' + uid);
		await p.click('#nuRecInfoBtn'); await p.waitForTimeout(200);
		const cell = async (k) => (await p.locator('#nuRecInfo [data-key="' + k + '"] dd').textContent().catch(() => '')).trim();
		expect(/^02[./]01[./]2000 03:04:05 · e2e_maker$/.test(await cell('created')), 'Created from the log: ' + await cell('created'));
		expect(/^03[./]02[./]2099 04:05:06 · e2e_editor$/.test(await cell('changed')), 'Changed from the log: ' + await cell('changed'));
	} finally {
		sql("DELETE FROM zzzzsys_nunext_log WHERE zzzzsys_nunext_log_id IN ('e2elog1', 'e2elog2', 'e2elog3')");
	}
	await open(p, 'index.php?p=user&id=' + uid);
	await p.click('#nuRecInfoBtn'); await p.waitForTimeout(200);
	expect(await p.locator('#nuRecInfo [data-key="created"]').count() === 0 || sql("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE record_id = '" + uid + "' AND event = 'user_created'") !== '0',
		'no Created row without a log entry');
	// 0.8.501: access levels, permission items, admin roles, reports, dashboards, translations, items, user fields, files
	sql("INSERT INTO zzzzsys_translate (zzzzsys_translate_id, trl_language, trl_english, trl_translation) VALUES ('e2erectrl', 'German', 'E2E info', 'E2E Info')");
	sql("INSERT INTO zzzzsys_item (zzzzsys_item_id, itm_value, itm_group, itm_sort_order) VALUES ('e2erecitm', 'E2E info', 'e2e', 0)");
	try {
		const pages = [['accesslevel', "SELECT zzzzsys_access_id FROM zzzzsys_access ORDER BY sal_code LIMIT 1"],
			['permissions', 'SELECT zzzzsys_permission_item_id FROM zzzzsys_permission_item LIMIT 1'],
			['adminroles', 'SELECT zzzzsys_nunext_admin_role_id FROM zzzzsys_nunext_admin_role LIMIT 1'],
			['reports', 'SELECT zzzzsys_report_id FROM zzzzsys_report LIMIT 1'],
			['dashboards', 'SELECT zzzzsys_nunext_dashboard_id FROM zzzzsys_nunext_dashboard LIMIT 1'],
			['translations', "SELECT 'e2erectrl'"], ['items', "SELECT 'e2erecitm'"],
			['userfields', 'SELECT zzzzsys_nunext_user_field_id FROM zzzzsys_nunext_user_field LIMIT 1'],
			['files', "SELECT zzzzsys_file_id FROM zzzzsys_file WHERE zzzzsys_file_id NOT LIKE 'nu%' LIMIT 1"]];
		for (const [route, q] of pages) {
			const id = sql(q);
			if (!id) continue;                                       // no record of that kind in this database
			await open(p, 'index.php?p=' + route + '&id=' + encodeURIComponent(id));
			await p.click('#nuRecInfoBtn'); await p.waitForTimeout(150);
			expect(await p.locator('#nuRecInfo [data-key="record_id"] code').textContent() === id, 'record ID not shown on ' + route);
		}
	} finally {
		sql("DELETE FROM zzzzsys_translate WHERE zzzzsys_translate_id = 'e2erectrl'");
		sql("DELETE FROM zzzzsys_item WHERE zzzzsys_item_id = 'e2erecitm'");
	}
};

/** nuSubformAddFilter on a lookup column: options and matching use the lookup's code, as nuBuilder Forte does (0.8.878). */
T.subform_filter_lookup = async (s) => {
	const p = s.ga;
	const errs = []; const onErr = (e) => errs.push(e.message); p.on('pageerror', onErr);
	await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1'); await p.waitForTimeout(300);
	const want = sql("SELECT GROUP_CONCAT(DISTINCT p.pro_code ORDER BY p.pro_code) FROM sample_order_item i JOIN sample_product p ON p.sample_product_id = i.ori_sample_product_id WHERE i.ori_sample_order_id = 'sample_ord_1'");
	const r = await p.evaluate(() => {
		nuSubformAddFilter({ sample_items: ['ori_sample_product_id'] });
		const sel = document.getElementById('sample_itemsori_sample_product_id_filter');
		sel.dispatchEvent(new Event('focus'));
		const opts = Array.from(sel.options).filter(o => !o.hasAttribute('data-nu-persistent')).map(o => o.text);
		const rows = Array.from(document.querySelectorAll('#sample_items .nuSubformRow:not(.nuNewRow)')).filter(x => !x.closest('template'));
		const code = document.getElementById(rows[0].id + 'ori_sample_product_idcode').value;
		sel.value = code; sel.dispatchEvent(new Event('change'));
		const shown = rows.filter(x => !x.classList.contains('nuFilteredOut')).map(x => document.getElementById(x.id + 'ori_sample_product_idcode').value);
		return { opts: opts.join(), code, shown: shown.join(), n: rows.length };
	});
	p.off('pageerror', onErr);
	expect(r.opts === want, 'options must be the lookup codes: ' + JSON.stringify(r) + ' want ' + want);
	expect(r.n > 1 && r.shown.split(',').every(c => c === r.code) && r.shown !== '', 'rows filtered by the code: ' + JSON.stringify(r));
	expect(errs.length === 0, 'JavaScript errors: ' + errs.join(' · '));
};

/** Select options in nuBuilder Forte's formats (NuSelectSource, 0.8.879): SQL after a comment line, JSON list, hash variables in a list,
 *  SHOW TABLES, %LANGUAGES% (nuBuilder Forte's language files – the test site sits inside nuBuilder Forte), a list starting with WITH. */
T.select_sources = async (s) => {
	const p = s.ga;
	const orig = sql("SELECT sob_select_sql FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_all_o30'");
	const set = (v) => execSync(`mysql ${DB}`, { input: "UPDATE zzzzsys_object SET sob_select_sql = '" + v.replace(/\\/g, '\\\\').replace(/'/g, "''") + "' WHERE zzzzsys_object_id = 'sample_all_o30'" });
	const opts = async (src) => {
		set(src);
		await open(p, 'index.php?p=form&f=sampleall&r=-1');
		return p.evaluate(() => Array.from(document.querySelectorAll('#all_select option')).filter(o => o.value !== '' || o.text !== '').map(o => [o.value, o.text]));
	};
	try {
		const a = await opts("-- the laptop only\nSELECT pro_code, pro_name FROM sample_product WHERE pro_code = 'P100'");
		expect(a.length === 1 && a[0][0] === 'P100', 'SQL after a comment line: ' + JSON.stringify(a));
		const b = await opts('["first", "second"]');
		expect(JSON.stringify(b) === '[["first","first"],["second","second"]]', 'JSON list: ' + JSON.stringify(b));
		const c = await opts('#USER_ID#|Me|0|Everyone');
		expect(c.length === 2 && c[0][0] !== '' && c[0][0] !== '#USER_ID#' && c[0][1] === 'Me', 'hash variable in a list: ' + JSON.stringify(c));
		const d = await opts('SHOW TABLES');
		expect(d.some(x => x[0] === 'sample_product') && !d.some(x => x[0].startsWith('__')), 'SHOW TABLES: ' + d.length);
		const e = await opts('%LANGUAGES%');
		expect(e.some(x => x[0] === 'Afrikaans') && e.some(x => x[0] === 'German'), '%LANGUAGES%: ' + JSON.stringify(e).slice(0, 200));
		const f = await opts('WITH|With|WITHOUT|Without');
		expect(JSON.stringify(f) === '[["WITH","With"],["WITHOUT","Without"]]', 'list starting with WITH: ' + JSON.stringify(f));
	} finally {
		set(orig);
	}
};

// 0.8.924: nuNextSaveValue / nuNextSetSaveValue in Before Save – no $nudata, no form id; edit form and a sub-form row
T.save_value_api = async (s) => {
	ttInstall();
	let p;
	try {
		sql("UPDATE zzzzsys_php SET sph_php = CONCAT(sph_php, '\nnuNextSetSaveValue(''cus_name'', nuNextSaveValue(''cus_name'') . '' #'');\nnuNextSetSaveValue(''ord_item'', ''row one'', ''tt_sf'', 0);\nif (nuNextSetSaveValue(''no_such_field'', 1) || nuNextSaveValue(''ord_item'', ''tt_sf'', 99) !== null) nuDisplayError(''E2EAPIERR'');') WHERE zzzzsys_php_id = 'ttcus_BS'");
		p = await login('ttfull', TT_PW);
		await open(p, 'index.php?p=form&f=ttcus&r=cus_1');
		await setField(p, '[data-nu-field="cus_name"]', 'Plain'); await save(p);
		expect(sql("SELECT cus_name FROM tt_customer WHERE tt_customer_id = 'cus_1'") === 'Plain #', 'edit form: ' + sql("SELECT cus_name FROM tt_customer WHERE tt_customer_id = 'cus_1'"));
		expect(sql("SELECT ord_item FROM tt_order WHERE tt_order_id = 'ord_1'") === 'row one', 'sub-form row: ' + sql("SELECT ord_item FROM tt_order WHERE tt_order_id = 'ord_1'"));
		expect(!/E2EAPIERR/.test(await p.content()), 'missing field / row reported as found');
	} finally {
		if (p) await p.context().close();
		ttRemove();
	}
};

// Notes (0.8.469): delete button at the very left of each row – asks, deletes, the list stays; no button without the delete right
T.notes_row_delete = async (s) => {
	const p = s.ga;
	if (!sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'nunotes'") || !+sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'zzzzsys_note'")) { s.skip = 'no notes form'; return; }
	sql("INSERT INTO zzzzsys_note (zzzzsys_note_id, not_title, not_content) VALUES ('nxdel1', 'E2E delete me', 'x'), ('nxdel2', 'E2E keep me', 'y')");
	try {
		await open(p, 'index.php?p=form&f=nunotes');
		const cells = await p.$$eval('#nuBrowseTable tbody tr.nuBrowseRow', trs => trs.map(t => t.firstElementChild.querySelector('.nuRowDel') ? 1 : 0));
		expect(cells.length > 1 && cells.every(Boolean), 'delete button is not the first cell of every row: ' + JSON.stringify(cells));
		const btn = '#nuBrowseTable .nuRowDel[data-nu-pk="nxdel1"]';
		expect(await p.locator(btn).count() === 1, 'no button for the test note (search?)');
		await p.click(btn); await p.waitForTimeout(400);
		await p.waitForFunction(() => document.activeElement && document.activeElement.matches('#nuConfirm [data-bs-dismiss="modal"]'), null, { timeout: 3000 }).catch(() => {});
		expect(await p.evaluate(() => document.activeElement && document.activeElement.matches('#nuConfirm [data-bs-dismiss="modal"]')), 'Cancel is not the default button');
		await p.click('#nuConfirm.show .js-confirm-ok'); await p.waitForLoadState('load'); await p.waitForTimeout(800);
		expect(/f=nunotes/.test(p.url()) && !/r=/.test(p.url()), 'did not stay on the list: ' + p.url());
		expect(sql("SELECT COUNT(*) FROM zzzzsys_note WHERE zzzzsys_note_id IN ('nxdel1', 'nxdel2')") === '1' && sql("SELECT zzzzsys_note_id FROM zzzzsys_note WHERE zzzzsys_note_id LIKE 'nxdel%'") === 'nxdel2', 'wrong note deleted');
		expect(await p.locator('#nuBrowseTable .nuRowDel[data-nu-pk="nxdel1"]').count() === 0, 'deleted note still listed');
		// a cancelled question deletes nothing, a click on the row still opens the note
		await p.click('#nuBrowseTable .nuRowDel[data-nu-pk="nxdel2"]'); await p.waitForTimeout(400);
		await p.click('#nuConfirm.show .modal-footer [data-bs-dismiss="modal"]'); await p.waitForTimeout(400);
		expect(sql("SELECT COUNT(*) FROM zzzzsys_note WHERE zzzzsys_note_id = 'nxdel2'") === '1', 'cancel deleted the note');
		// user without the delete right (sample application, if it has a notes right): no buttons
		const anna = await login('sample_anna', UPW);
		const r = await open(anna, 'index.php?p=form&f=nunotes');
		if (r.status() === 200 && !(await anna.evaluate(() => !!(window.nuNext && window.nuNext.rights && window.nuNext.rights.delete)))) expect(await anna.locator('.nuRowDel').count() === 0, 'button without the delete right');
		await anna.context().close();
	} finally {
		sql("DELETE FROM zzzzsys_note WHERE zzzzsys_note_id LIKE 'nxdel%'");
	}
};

// Notes (0.8.508): a note with an empty editor but text on the tab Additional opens on that tab; a note with content on the first
T.notes_open_tab = async (s) => {
	const p = s.ga;
	if (!sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'nunotes'") || !+sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'zzzzsys_note'")) { s.skip = 'no notes form'; return; }
	sql("INSERT INTO zzzzsys_note (zzzzsys_note_id, not_title, not_content, not_text) VALUES ('nxtab1', 'E2E only additional', '<p>&nbsp;</p>', 'some text'), ('nxtab2', 'E2E both', '<p>Hi</p>', 'more')");
	try {
		const activeTab = async (r) => { await open(p, 'index.php?p=form&f=nunotes&r=' + r); await p.waitForTimeout(500);
			return p.evaluate(() => { const a = document.querySelector('.nuTab.active'); return a ? a.getAttribute('data-nu-tab') : null; }); };
		expect(await activeTab('nxtab1') === '1', 'note with only additional text: not on the tab Additional');
		expect(await activeTab('nxtab2') === '0', 'note with content: not on the first tab');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally { sql("DELETE FROM zzzzsys_note WHERE zzzzsys_note_id LIKE 'nxtab%'"); }
};

// "Please check the highlighted fields" (0.8.718): a click lists the fields with their messages, a click on one puts the cursor there
T.check_fields_list = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=webhooks&id=new');
	await Promise.all([p.waitForNavigation(), p.click('button[data-nu-save]')]);
	const al = p.locator('.alert.nuCheckForm');
	expect(await al.count() === 1 && await al.locator('.nuCheckList').isHidden(), 'message not folded');
	await al.locator('.nuCheckToggle').click();
	const items = await al.locator('.nuCheckItem').allTextContents();
	expect(items.length >= 3 && items.some(t => /Name/.test(t)) && items.some(t => /URL/.test(t) && /https/.test(t)), 'list: ' + JSON.stringify(items));
	await al.locator('.nuCheckItem', { hasText: 'URL' }).click(); await p.waitForTimeout(600);
	expect(await p.evaluate(() => document.activeElement && document.activeElement.id) === 'whUrl', 'cursor not in the field');
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// field data access + list column visibility (0.8.480, handover specs 04 / 07): modes enforced on render, save, list, export; rules by
// access level, team, user; the Data access page (rules, preview)
T.field_access = async (s) => {
	const F = 'samplecustomer', T_ = 'sample_customer', id = 'e2efa_rec1';
	const ins = (o, type, subj, mode, mask) => sql(`INSERT INTO zzzzsys_nunext_object_access (zzzzsys_nunext_object_access_id, noa_object_id, noa_form_id, noa_subject_type, noa_subject, noa_mode, noa_mask)
		VALUES ('e2efa_${o}_${type}', 'sample_customer_${o}', '${F}', '${type}', '${subj}', '${mode}', ${mask ? `'${mask}'` : 'NULL'})`);
	const oldJson = sql("SELECT COALESCE(sbr_json, '') FROM zzzzsys_browse WHERE zzzzsys_browse_id = 'sample_customer_b3'");
	// the page's Save sets sob_all_access of fields with a default rule (o1, o3 …): the form's objects are put back afterwards
	const keepObj = path.join(os.tmpdir(), 'nunext-e2e-fa-obj.sql');
	execSync('mysqldump ' + DB + " --no-create-info --replace zzzzsys_object --where=\"sob_all_zzzzsys_form_id='" + F + "'\" > " + keepObj);
	sql(`DELETE FROM ${T_} WHERE sample_customer_id LIKE 'e2efa%' OR cus_code IN ('E2EFA', 'NEWX'); INSERT INTO ${T_} (sample_customer_id, cus_code, cus_name, cus_email, cus_phone, cus_country, cus_credit, cus_notes)
		VALUES ('${id}', 'E2EFA', 'Field Access', 'fa@example.com', '0791234567', 'CH', 98765.43, 'WH-MARK-7731')`);
	ins('o9', 'default', '', 'wh'); ins('o9', 'team', 'Lead', 'edit');          // notes: withheld, team Lead edits
	ins('o4', 'default', '', 'mask', 'last:4');                                  // phone: masked
	ins('o3', 'access', 'sample_editor', 'prot');                                // e-mail: protected for editors
	ins('o1', 'default', '', 'ins');                                             // code: insert only
	ins('o8', 'access', 'sample_editor', 'wh');                                  // credit: withheld for editors (list column too)
	sql(`UPDATE zzzzsys_browse SET sbr_json = '{"nunext":{"access":{"default":"hide","rules":[{"type":"team","subject":"Lead","mode":"show"}]}}}' WHERE zzzzsys_browse_id = 'sample_customer_b3'`);
	let ben, carla;
	try {
		ben = await login('sample_ben', UPW);
		await open(ben, `index.php?p=form&f=${F}&r=${id}`);
		let html = await ben.content();
		expect(!html.includes('WH-MARK-7731') && !html.includes('98765') && await ben.locator('#cus_notes, #cus_credit').count() === 0, 'withheld value / control in the form');
		expect(!html.includes('0791234567') && await ben.inputValue('#cus_phone') === '•••• 4567', 'phone not masked: ' + await ben.inputValue('#cus_phone'));
		expect(await ben.locator('#cus_email[readonly]').count() === 1 && await ben.locator('#cus_code[readonly]').count() === 1, 'protected / insert only not locked');
		// forged save: only the editable field changes
		const save = (rid, values) => ben.evaluate(async ([rid, values, F]) => { const r = await fetch('index.php?p=formapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': nuNext.csrf },
			body: JSON.stringify({ action: 'save', form_id: F, record_id: rid, values, edited: Object.keys(values) }) }); return r.json(); }, [rid, values, F]);
		let r = await save(id, { cus_name: 'Changed', cus_email: 'hack@x.ch', cus_notes: 'hack', cus_phone: 'hack', cus_code: 'HACK', cus_credit: '1' });
		const row = () => sql(`SELECT CONCAT_WS('|', cus_name, cus_email, cus_notes, cus_phone, cus_code, cus_credit) FROM ${T_} WHERE sample_customer_id = '${id}'`);
		expect(r.ok && row() === 'Changed|fa@example.com|WH-MARK-7731|0791234567|E2EFA|98765.43', 'forged save: ' + JSON.stringify(r) + ' ' + row());
		r = await save('-1', { cus_code: 'NEWX', cus_name: 'New', cus_email: 'new@x.ch' });
		expect(r.ok && sql(`SELECT CONCAT_WS('|', cus_code, COALESCE(cus_email, '-')) FROM ${T_} WHERE sample_customer_id = '${r.record_id}'`) === 'NEWX|-', 'insert only / protected on insert');
		// list: no credit / country column, no values, sort on a hidden column ignored
		await open(ben, `index.php?p=form&f=${F}&q=Changed&sort=4&dir=desc`);
		html = await ben.content();
		const heads = await ben.$$eval('#nuBrowseTable thead th, .nuBrowseTable thead th', ths => ths.map(t => t.textContent.trim()).join('|'));
		expect(!/Credit|Country/.test(heads) && !html.includes('98765') && html.includes('Changed'), 'list columns: ' + heads);
		const csv = await ben.evaluate(async F => (await fetch('index.php?p=formexport&f=' + F)).text(), F);
		expect(!/Credit|98765|Country/.test(csv), 'export: ' + csv.slice(0, 200));
		// team Lead: notes editable and country column visible
		carla = await login('sample_carla', UPW);
		await open(carla, `index.php?p=form&f=${F}&r=${id}`);
		expect(await carla.inputValue('#cus_notes') === 'WH-MARK-7731', 'team rule did not open the notes');
		await open(carla, `index.php?p=form&f=${F}&q=Changed`);
		expect(/Country/.test(await carla.$$eval('thead th', ths => ths.map(t => t.textContent).join('|'))), 'country column hidden for team Lead');
		// the globeadmin: everything, and the Data access page
		const ga = s.ga;
		await open(ga, `index.php?p=form&f=${F}&r=${id}`);
		expect(await ga.inputValue('#cus_notes') === 'WH-MARK-7731' && await ga.inputValue('#cus_phone') === '0791234567', 'globeadmin restricted');
		const ben_id = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'");
		await open(ga, `index.php?p=dataaccess&f=${F}&tab=preview&as=${ben_id}`);
		const modes = await ga.$$eval('#daPreviewTable tr[data-field]', trs => Object.fromEntries(trs.map(t => [t.dataset.field, t.dataset.mode])));
		expect(modes.cus_notes === 'wh' && modes.cus_phone === 'mask' && modes.cus_email === 'prot' && modes.cus_name === 'edit', 'preview: ' + JSON.stringify(modes));
		await open(ga, `index.php?p=dataaccess&f=${F}`);
		await ga.click('#da_o_sample_customer_o6 summary');
		await ga.click('#da_o_sample_customer_o6 .daAdd');
		await ga.selectOption('#da_o_sample_customer_o6 tr.daRule:last-child select.daMode', 'prot');
		await Promise.all([ga.waitForNavigation(), ga.click('#daSaveFields')]);
		expect(sql("SELECT CONCAT(noa_subject_type, ':', noa_mode) FROM zzzzsys_nunext_object_access WHERE noa_object_id = 'sample_customer_o6'") === 'default:prot'
			&& sql("SELECT sob_all_access FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_customer_o6'") === '1', 'rule saved through the page');
	} finally {
		if (ben) await ben.context().close();
		if (carla) await carla.context().close();
		sql(`DELETE FROM zzzzsys_nunext_object_access WHERE noa_form_id = '${F}'; UPDATE zzzzsys_object SET sob_all_access = '0' WHERE zzzzsys_object_id = 'sample_customer_o6';
			DELETE FROM ${T_} WHERE sample_customer_id = '${id}' OR cus_code IN ('E2EFA', 'NEWX');
			UPDATE zzzzsys_browse SET sbr_json = ${oldJson === '' ? 'NULL' : `'${oldJson}'`} WHERE zzzzsys_browse_id = 'sample_customer_b3'`);
		execSync('mysql ' + DB + ' < ' + keepObj); fs.unlinkSync(keepObj);
	}
};

T.field_access_code_set = async (s) => {
	// values Before Save sets on the server (nuSetNuDataValue) are saved although the user may not write the field from the browser (read only +
	// Security "Protect fields" – the Ticket sample's requester); protected fields stay closed; a forged browser value is still dropped
	const F = 'samplecustomer', T_ = 'sample_customer', id = 'e2ecs_rec1';
	const oldSec = sql("SELECT COALESCE(MAX(setting_value), '') FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'");
	const code = "$nudata = nuHash()['nuFORMdata']; if (nuGetNuDataValue($nudata, '', 'cus_name') === 'SetByCode') { nuSetNuDataValue($nudata, '', 'cus_email', 'code@example.com'); nuSetNuDataValue($nudata, '', 'cus_notes', 'code-note'); }";
	sql(`DELETE FROM ${T_} WHERE sample_customer_id LIKE 'e2ecs%' OR cus_code LIKE 'E2ECS%'; INSERT INTO ${T_} (sample_customer_id, cus_code, cus_name, cus_email, cus_notes)
		VALUES ('${id}', 'E2ECS', 'Code Set', 'old@example.com', 'old-note')`);
	sql(`DELETE FROM zzzzsys_nunext_object_access WHERE noa_form_id = '${F}'; INSERT INTO zzzzsys_nunext_object_access (zzzzsys_nunext_object_access_id, noa_object_id, noa_form_id, noa_subject_type, noa_subject, noa_mode)
		VALUES ('e2ecs_o3', 'sample_customer_o3', '${F}', 'access', 'sample_editor', 'ro'), ('e2ecs_o9', 'sample_customer_o9', '${F}', 'access', 'sample_editor', 'prot')`);
	sql(`DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = '${F}_BS'; INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_run, sph_global, sph_system, sph_php)
		VALUES ('${F}_BS', '${F}_BS', 'e2e', '', '0', '1', '${code.replace(/'/g, "''")}')`);
	sql(`DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'; INSERT INTO zzzzsys_nunext_setting (zzzzsys_nunext_setting_id, setting_value) VALUES ('security', '{"protect_fields":true}')`);
	let ben;
	try {
		ben = await login('sample_ben', UPW);
		await open(ben, `index.php?p=form&f=${F}&r=${id}`);
		const save = (rid, values) => ben.evaluate(async ([rid, values, F]) => { const r = await fetch('index.php?p=formapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': nuNext.csrf },
			body: JSON.stringify({ action: 'save', form_id: F, record_id: rid, values, edited: Object.keys(values) }) }); return r.json(); }, [rid, values, F]);
		const row = (rid) => sql(`SELECT CONCAT_WS('|', cus_name, COALESCE(cus_email, '-'), COALESCE(cus_notes, '-')) FROM ${T_} WHERE sample_customer_id = '${rid}'`);
		let r = await save(id, { cus_code: 'E2ECS', cus_name: 'Plain', cus_email: 'hack@x.ch' });
		expect(r.ok && row(id) === 'Plain|old@example.com|old-note', 'browser value of a read-only field saved: ' + JSON.stringify(r) + ' ' + row(id));
		r = await save(id, { cus_code: 'E2ECS', cus_name: 'SetByCode' });
		expect(r.ok && row(id) === 'SetByCode|code@example.com|old-note', 'Before Save value of a read-only field not saved (or a protected one saved): ' + row(id));
		r = await save('-1', { cus_code: 'E2ECS2', cus_name: 'SetByCode', cus_email: 'hack@x.ch' });
		expect(r.ok && row(r.record_id) === 'SetByCode|code@example.com|-', 'new record: ' + JSON.stringify(r) + ' ' + row(r.record_id));
	} finally {
		if (ben) await ben.context().close();
		sql(`DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = '${F}_BS'; DELETE FROM zzzzsys_nunext_object_access WHERE noa_form_id = '${F}';
			DELETE FROM ${T_} WHERE sample_customer_id LIKE 'e2ecs%' OR cus_code LIKE 'E2ECS%'; DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'`);
		if (oldSec !== '') sql(`INSERT INTO zzzzsys_nunext_setting (zzzzsys_nunext_setting_id, setting_value) VALUES ('security', '${oldSec.replace(/'/g, "''")}')`);
	}
};

// record pages (0.8.778 / 0.8.779): the breadcrumb names the record – no visible heading (kept for screen readers), the buttons left;
// a heading with a badge / control stays visible
T.record_head = async (s) => {
	const p = s.ga;
	const role = sql("SELECT zzzzsys_nunext_admin_role_id FROM zzzzsys_nunext_admin_role LIMIT 1");
	const acc = sql("SELECT zzzzsys_access_id FROM zzzzsys_access ORDER BY sal_code LIMIT 1");
	const look = () => p.evaluate(() => {
		const tb = document.querySelector('.nuTitleBar.nuRecHead'), h = tb && tb.querySelector(':scope > h1'), b = tb && tb.querySelector(':scope > div:last-child');
		if (!tb || !h || !b) return null;
		const crumb = document.querySelector('.breadcrumb-item.active');
		const cr = crumb ? crumb.getBoundingClientRect() : null;
		return { hidden: h.getBoundingClientRect().width <= 1, name: h.textContent.trim().length > 0, left: b.getBoundingClientRect().left - tb.getBoundingClientRect().left, crumb: cr && cr.width > 0 ? crumb.textContent.trim() : '' };
	});
	for (const u of ['index.php?p=adminroles&id=' + role, 'index.php?p=procedures&id=new', 'index.php?p=accesslevel&id=' + acc]) {
		await open(p, u);
		const r = await look();
		expect(r && r.hidden && r.name && r.left < 5 && r.crumb !== '', u + ': ' + JSON.stringify(r));
	}
	await open(p, 'index.php?p=user&id=sample_anna');               // "Act as user" icon in the heading: shown
	const u = await look();
	expect(u && !u.hidden && u.left < 5, 'user: heading with its control stays: ' + JSON.stringify(u));
	await p.setViewportSize({ width: 390, height: 800 });
	try {
		await open(p, 'index.php?p=adminroles&id=' + role);
		const r = await look();
		// 0.8.1066 (review M1): on phones "‹ parent" replaces breadcrumb + Back – the heading names the record again
		const ph = await p.evaluate(() => { const h = document.querySelector('.nuRecHead > h1'), b = document.querySelector('a.nuPhBackOwn'); return {h: h ? h.offsetWidth > 5 && h.textContent.trim() !== '' : false, back: !!(b && b.offsetWidth)}; });
		expect(ph.h && ph.back, 'phone: back link + the heading names the record: ' + JSON.stringify(ph));
	} finally { await p.setViewportSize({ width: 1300, height: 900 }); }
	await open(p, 'index.php?p=users');
	expect(await p.locator('.nuRecHead').count() === 0, 'lists keep their own title');
};

T.form_maintenance = async (s) => {            // 0.8.808: status 2 = Maintenance (core/nuformstatus.php), Archived closed for users too
	const p = s.ga, F = 'samplecustomer';
	const st = () => sql("SELECT COALESCE(sfo_status, '') FROM zzzzsys_form WHERE zzzzsys_form_id = '" + F + "'");
	const before = st();
	const keepSet = sql("SELECT COUNT(*) FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'form_maintenance'");
	let u = null;
	try {
		// forms list: "Maintenance…" with several forms, message and until
		await open(p, 'index.php?p=forms');
		expect(await p.locator('.nuToolBtn.dropdown-toggle + .dropdown-menu #nuFmsListBtn').count() === 1 && !(await p.isVisible('#nuFmsListBtn')), 'Maintenance is an entry of Tools (0.8.1113)');
		await p.click('.dropdown:has(#nuFmsListBtn) > .nuToolBtn'); await p.click('#nuFmsListBtn'); await p.waitForSelector('#nuFmsList .nuFmsRow');
		const code = sql("SELECT sfo_code FROM zzzzsys_form WHERE zzzzsys_form_id = '" + F + "'");
		await p.fill('#nuFmsFilter', code);
		expect(await p.locator('#nuFmsList .nuFmsRow:visible').count() >= 1, 'filter');
		await p.locator('#nuFmsList input[value="' + F + '"]').check();
		await p.fill('#nuFmsText', 'Back after the import');
		await p.fill('#nuFmsUntil', '2099-01-01T14:00');
		await p.click('#nuFmsOn'); await p.waitForSelector('#nuFmsDlg', { state: 'detached' });
		expect(st() === '2', 'status after Start: ' + st());
		expect(/import/.test(sql("SELECT setting_value FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'form_maintenance'")), 'message not stored');
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE event = 'form_maintenance_on' AND record_id = '" + F + "'") !== '0', 'log');
		// a user: message page (503) with the text and the time; saving a record that was open before is refused
		u = await login('sample_ben', UPW);
		const r = await u.goto(BASE + 'index.php?p=form&f=' + F);
		expect(r.status() === 503, 'user status ' + r.status());
		const body = await u.locator('body').textContent();
		expect(/Back after the import/.test(body) && /14:00/.test(body), 'message page: ' + body.slice(0, 200));
		await open(u, 'index.php?p=home');
		const api = await u.evaluate(async (f) => {
			const tok = (document.querySelector('input[name=_csrf]') || {}).value || '';
			const x = await fetch('index.php?p=formapi', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': tok}, body: JSON.stringify({form_id: f, action: 'save', record_id: '-1', data: {}})});
			return [x.status, await x.text()];
		}, F);
		expect(api[0] === 503 && /form_maintenance/.test(api[1]), 'form API for the user: ' + api[0] + ' ' + api[1].slice(0, 120));
		// the globeadmin: the form opens with the notice; End maintenance
		await open(p, 'index.php?p=form&f=' + F);
		expect(await p.locator('#nuFormMaint').isVisible(), 'notice missing for the globeadmin');
		await Promise.all([p.waitForNavigation(), p.click('#nuFormMaint .nuFormMaintEnd')]);
		expect(st() === '1' && await p.locator('#nuFormMaint').count() === 0, 'End maintenance: ' + st());
		const r2 = await u.goto(BASE + 'index.php?p=form&f=' + F);
		expect(r2.status() === 200, 'user after the end: ' + r2.status());
		// status menu of the list offers Maintenance
		await open(p, 'index.php?p=forms&status=all&q=' + encodeURIComponent(code));
		const cell = p.locator('.nuFormStatus[data-nu-form="' + F + '"]').first();
		await cell.click({button: 'right'}); await p.waitForTimeout(300);
		expect(await p.locator('.nuSbMenu .dropdown-item:has(.bi-cone-striped)').count() === 1, 'menu without Maintenance');
		await p.keyboard.press('Escape');
		// Archived: closed for users as in nuBuilder Forte
		sql("UPDATE zzzzsys_form SET sfo_status = '3' WHERE zzzzsys_form_id = '" + F + "'");
		const r3 = await u.goto(BASE + 'index.php?p=form&f=' + F);
		expect(r3.status() === 403, 'archived for the user: ' + r3.status());
		// a draft started before maintenance and published during it keeps the maintenance (and is no conflict)
		sql("UPDATE zzzzsys_form SET sfo_status = '1' WHERE zzzzsys_form_id = '" + F + "'");
		const meta = ['zzzzsys_form', 'zzzzsys_object', 'zzzzsys_tab', 'zzzzsys_event', 'zzzzsys_browse', 'zzzzsys_php', 'zzzzsys_nunext_form_history', 'zzzzsys_nunext_form_draft'];
		const keep = path.join(require('os').tmpdir(), 'nunext-e2e-maint.sql');
		execSync('mysqldump ' + DB + ' ' + meta.join(' ') + ' > ' + keep);
		try {
			await open(p, 'index.php?p=form&f=' + F + '&r=-1');
			const api = (url, body) => p.evaluate(async ([u2, bd]) => {
				const csrf = (window.nuNext && window.nuNext.csrf) || document.querySelector('input[name=_csrf]').value;
				const r = await fetch(u2, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify(bd) });
				return Object.assign({ status: r.status }, await r.json());
			}, [url, body]);
			let r = await api('index.php?p=builderapi', { form_id: F, action: 'draft.start', note: 'e2e' });
			const obj = r.objects.find(o => o.sob_all_id === 'cus_name');
			r = await api('index.php?p=builderapi', { form_id: F, action: 'object.save', draft_id: r.draft.id, rev: 0, object_id: obj.zzzzsys_object_id, fields: { sob_all_label: 'E2E maint label' } });
			const did = r.draft.id;
			r = await api('index.php?p=formstatus', { forms: [F], on: true, text: 'x' });
			expect(r.ok && st() === '2', 'maintenance with an open draft: ' + JSON.stringify(r));
			r = await api('index.php?p=builderapi', { form_id: F, action: 'draft.publish', draft_id: did, warnings_ok: true });
			expect(r.ok && !r.conflict, 'publish during maintenance: ' + JSON.stringify(r).slice(0, 200));
			expect(st() === '2', 'publish ended the maintenance: ' + st());
		} finally {
			execSync('mysql ' + DB, { input: fs.readFileSync(keep) }); fs.unlinkSync(keep);
		}
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		if (u) await u.context().close();
		sql("UPDATE zzzzsys_form SET sfo_status = " + (before === '' ? 'NULL' : "'" + before + "'") + " WHERE zzzzsys_form_id = '" + F + "'");
		if (keepSet === '0') sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'form_maintenance'");
	}
};

T.form_everyone = async (s) => {
	const p = s.ga;
	const dump = path.join(os.tmpdir(), 'nunext-e2e-everyone.sql');
	execSync('mysqldump ' + DB + ' zzzzsys_access zzzzsys_access_form > ' + dump);
	const levels = () => +sql('SELECT COUNT(*) FROM zzzzsys_access');
	const rows = (f, extra) => +sql("SELECT COUNT(DISTINCT slf_zzzzsys_access_id) FROM zzzzsys_access_form WHERE slf_zzzzsys_form_id = '" + f + "'" + (extra || ''));
	const dlg = async f => { await p.evaluate(f => window.nuFormAccessOpen(f), f); await p.waitForSelector('#nuFormAccessDlg.show'); await p.waitForTimeout(300); };
	const saveDlg = async () => { await p.click('#nuFacSave'); await p.waitForFunction(() => !document.getElementById('nuFormAccessDlg')); await p.waitForTimeout(600); };
	try {
		await open(p, 'index.php?p=forms');
		await dlg('sampleproduct');
		expect(!(await p.isChecked('#nuFacEv')) && await p.locator('#nuFacEvOpts').isHidden(), 'off at first');
		expect(await p.locator('th[data-sort="open"] #nuFacAll').count() === 1 && await p.locator('.nuFacBar #nuFacAll').count() === 0, 'select all of Open in its column title (0.8.785)');
		expect(await p.locator('#nuFacEvBox.nuFacEvOn').count() === 0, 'off: the box is not blue');
		await p.click('#nuFacAll');
		expect(await p.locator('.nuFacOpen:not(:checked)').count() === 0, 'Open ticked for all levels shown');
		await p.click('#nuFacAll');
		expect(await p.locator('.nuFacOpen:checked:not(:disabled)').count() === 0, 'and unticked again');
		await p.click('label[for="nuFacEv"]');
		expect(await p.locator('#nuFacEvOpts').isVisible() && await p.locator('.nuFacOpen:not(:disabled)').count() === 0 && await p.locator('#nuFacEvBox.nuFacEvOn').count() === 1, 'on: options shown, table follows, box blue');
		if (!(await p.isChecked('#nuFacEvR_save'))) await p.click('label[for="nuFacEvR_save"]');
		expect(await p.isChecked('#nuFacEvNew'), 'new levels ticked by default');
		await Promise.all([p.waitForNavigation(), saveDlg()]).catch(async () => { await p.waitForTimeout(800); });
		expect(rows('sampleproduct') === levels() && rows('sampleproduct', " AND slf_save_button = '1'") === levels(), 'a row per level with Save: ' + rows('sampleproduct') + '/' + levels());
		const cfg = JSON.parse(sql("SELECT setting_value FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'form_everyone'"));
		expect(cfg.sampleproduct && cfg.sampleproduct.rights.save === true && cfg.sampleproduct.new === true, 'switch stored: ' + JSON.stringify(cfg));
		await open(p, 'index.php?p=forms&facc=ev&status=all');
		expect(await p.locator('.nuFacEvBadge').count() >= 1 && await p.locator('table.nu-table tbody tr').count() === await p.locator('.nuFacEvBadge').count(), 'filter "For everyone" + badge');
		// a new access level gets the form
		await open(p, 'index.php?p=accesslevel');
		await p.fill('#sal_code', 'e2e_everyone'); await p.fill('#sal_description', 'E2E everyone').catch(() => {});
		await Promise.all([p.waitForNavigation(), p.click('[data-nu-save]')]);
		const nid = sql("SELECT zzzzsys_access_id FROM zzzzsys_access WHERE sal_code = 'e2e_everyone'");
		expect(nid !== '' && +sql("SELECT COUNT(*) FROM zzzzsys_access_form WHERE slf_zzzzsys_access_id = '" + nid + "' AND slf_zzzzsys_form_id = 'sampleproduct' AND slf_save_button = '1'") === 1, 'new level got the form');
		expect(await p.locator('.alert-info', { hasText: /sample|Product|Produkt/i }).count() >= 1, 'message names the added form');
		// a level that misses it (as one created in nuBuilder Forte): Compatibility check FE
		sql("DELETE FROM zzzzsys_access_form WHERE slf_zzzzsys_access_id = '" + nid + "' AND slf_zzzzsys_form_id = 'sampleproduct'");
		await open(p, 'index.php?p=compat');
		expect(await p.locator('[data-finding="FE"]').count() === 1, 'compat FE lists the gap');
		// admin-equivalent form: no "Everyone"
		await open(p, 'index.php?p=forms');
		await dlg('nuuser');
		expect(await p.isDisabled('#nuFacEv'), 'nuuser: switch disabled');
		await p.keyboard.press('Escape'); await p.waitForTimeout(400);
		// the dialog fills the gap on Save; switching off keeps the rows
		await dlg('sampleproduct');
		expect(await p.isChecked('#nuFacEv') && !(await p.isDisabled('#nuFacSave')), 'on, Save offered for the missing level');
		await saveDlg();
		expect(rows('sampleproduct') === levels(), 'gap filled');
		await open(p, 'index.php?p=forms');
		await dlg('sampleproduct');
		await p.click('label[for="nuFacEv"]');
		await saveDlg();
		expect(sql("SELECT setting_value FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'form_everyone'").indexOf('sampleproduct') < 0 && rows('sampleproduct') === levels(), 'off: switch gone, rows kept');
	} finally {
		execSync('mysql ' + DB + ' < ' + dump);
		sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'form_everyone'");
	}
};

// 0.8.1141: grid sub-form "Fit columns to the width" (sob_all_json nunext.fit, set through the design API) – percentages, table as wide
// as its box, minimum width keeps scrolling on narrow screens; off = pixel widths as before
T.subform_fit = async (s) => {
	const p = s.ga;
	if (!sql("SELECT 1 FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_order_o5'")) { s.skip = 'no sample data'; return; }
	const before = sql("SELECT IFNULL(sob_all_json, '') FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_order_o5'");
	const rec = sql('SELECT MIN(sample_order_id) FROM sample_order');
	const wq = "FROM zzzzsys_object WHERE sob_all_id = 'ori_qty' AND sob_all_zzzzsys_form_id = (SELECT sob_subform_zzzzsys_form_id FROM (SELECT * FROM zzzzsys_object) x WHERE x.zzzzsys_object_id = 'sample_order_o5')";
	const w0 = sql('SELECT sob_all_width ' + wq);
	sql('UPDATE zzzzsys_object SET sob_all_width = 1500 WHERE zzzzsys_object_id IN (SELECT zzzzsys_object_id ' + wq.replace('FROM zzzzsys_object', 'FROM (SELECT * FROM zzzzsys_object) y') + ')');
	try {
		await open(p, 'index.php?p=form&f=sampleorder&r=' + rec);
		const api = (body) => p.evaluate(async (bd) => {
			const r = await fetch('index.php?p=builderapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.nuNext.csrf }, body: JSON.stringify(bd) });
			return r.json();
		}, Object.assign({ form_id: 'sampleorder' }, body));
		const look = () => p.evaluate(() => { const t = document.querySelector('#sample_items table.nuSubformTable'), b = document.getElementById('sample_itemsscrollDiv');
			return { fit: t.classList.contains('nuSubformFit'), pct: [...t.querySelectorAll('th.nuSubformTitle')].every((h) => /%/.test(h.style.width)), over: t.offsetWidth > b.clientWidth + 1 }; });
		let m = await look();
		expect(!m.fit && m.over, 'off: pixel widths overflow ' + JSON.stringify(m));
		const r = await api({ action: 'object.save', object_id: 'sample_order_o5', fields: { nunext_fit: '1' } });
		expect(r.ok !== false, 'save: ' + JSON.stringify(r));
		expect(sql("SELECT JSON_EXTRACT(sob_all_json, '$.nunext.fit') FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_order_o5'") === 'true', 'nunext.fit stored');
		await p.setViewportSize({ width: 1280, height: 900 });
		await open(p, 'index.php?p=form&f=sampleorder&r=' + rec);
		m = await look();
		expect(m.fit && m.pct, 'on: ' + JSON.stringify(m));
		await api({ action: 'object.save', object_id: 'sample_order_o5', fields: { nunext_fit: '0' } });
		expect(sql("SELECT IFNULL(JSON_EXTRACT(sob_all_json, '$.nunext.fit'), 'none') FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_order_o5'") === 'none', 'switched off');
	} finally {
		sql('UPDATE zzzzsys_object SET sob_all_width = ' + Number(w0) + ' WHERE zzzzsys_object_id IN (SELECT zzzzsys_object_id ' + wq.replace('FROM zzzzsys_object', 'FROM (SELECT * FROM zzzzsys_object) y') + ')');
		sql("UPDATE zzzzsys_object SET sob_all_json = " + (before === '' ? 'NULL' : "'" + before.replace(/'/g, "''") + "'") + " WHERE zzzzsys_object_id = 'sample_order_o5'");
	}
};

T.leave_dialog_order = async () => {
	// Save · Keep editing on the left, Discard changes = a red text link apart on the right, on phones in a row above
	for (const w of [1300, 390]) {
		const p = await login(GA[0], GA[1], { viewport: { width: w, height: 800 } });
		try {
			await open(p, 'index.php?p=user');
			await p.fill('#nuRecordForm input[name=sus_name]', 'e2e leave');
			await p.locator(w < 576 ? 'a.nuPhBack' : 'a.nuBtnAct:has(.bi-arrow-left)').first().click({ noWaitAfter: true });   // 0.8.1066: phones show the ‹ link
			await p.waitForSelector('#nuLeave.show'); await p.waitForTimeout(400);
			const r = await p.evaluate(() => Object.fromEntries(['discard', 'stay', 'save'].map(k => [k, document.querySelector('#nuLeave [data-nu-leave="' + k + '"]').getBoundingClientRect()])));
			const cls = await p.evaluate(() => document.querySelector('#nuLeave [data-nu-leave="discard"]').className);
			expect(r.save.left < r.stay.left && Math.abs(r.stay.top - r.save.top) < 2, w + ' px: Save, then Keep editing');
			expect(w < 576 ? r.discard.bottom <= r.save.top : (r.discard.left > r.stay.right + 20 && Math.abs(r.discard.top - r.save.top) < 4), w + ' px: Discard apart: ' + JSON.stringify(r));
			expect(/btn-link/.test(cls), 'Discard is a text link: ' + cls);
			await p.locator('#nuLeave [data-nu-leave="discard"]').click();
			await p.waitForLoadState('domcontentloaded'); await p.waitForTimeout(300);
			expect(!/[?&]p=user(&|$)/.test(p.url()) || !(await p.locator('#nuLeave.show').count()), 'Discard leaves the page: ' + p.url());
		} finally { await p.evaluate(() => { if (window.nuLeaveGuard) window.nuLeaveGuard.isDirty = () => false; }).catch(() => {}); await p.context().close(); }
	}
};

T.tinymce_no_source_flash = async (s) => {
	// 0.8.1040: help pages / notifications – the HTML source is not shown while TinyMCE loads (textarea.nuTmceWait, removed on init)
	const p = s.ga;
	await p.route(/tinymce\.min\.js/, async (r) => { await new Promise((x) => setTimeout(x, 1200)); r.continue().catch(() => {}); });
	try {
		await p.goto(BASE + 'index.php?p=helppages&id=new', { waitUntil: 'domcontentloaded' });
		if (!(await p.getAttribute('#uhForm', 'data-tiny'))) { s.skip = 'no TinyMCE pack'; return; }
		const early = await p.$eval('#uhBody', (x) => [x.classList.contains('nuTmceWait'), getComputedStyle(x).color, x.offsetHeight]);
		expect(early[0] && early[1] === 'rgba(0, 0, 0, 0)' && early[2] >= 500, 'source hidden while loading: ' + JSON.stringify(early));
		await p.waitForFunction(() => !document.getElementById('uhBody').classList.contains('nuTmceWait'), null, { timeout: 8000 });
		expect(await p.locator('.tox-tinymce').count() === 1, 'editor shown');
		// Markdown page: no waiting at all
		await p.click('label[for=uhFmtMd]');
		expect(!(await p.$eval('#uhBody', (x) => x.classList.contains('nuTmceWait'))), 'Markdown shows the text');
		await p.goto(BASE + 'index.php?p=notifications&id=new', { waitUntil: 'networkidle' });
		if (await p.locator('#ntf_format').count()) {
			if (!(await p.isChecked('#ntf_format'))) await p.check('#ntf_format');
			await p.waitForFunction(() => !document.getElementById('ntf_body').classList.contains('nuTmceWait'), null, { timeout: 8000 });
		}
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		await p.unroute(/tinymce\.min\.js/);
	}
};

T.tinymce_theme_switch = async (s) => {
	// 0.8.1041: light ⇄ dark switches the skin of TinyMCE at once (help pages, form editor objects) – text kept, nothing marked as changed
	const p = s.ga;
	await open(p, 'index.php?p=helppages&id=new');
	if (!(await p.getAttribute('#uhForm', 'data-tiny'))) { s.skip = 'no TinyMCE pack'; return; }
	const skin = (id) => p.evaluate((i) => { const e = i ? window.tinymce.get(i) : window.tinymce.activeEditor; return e && e.initialized ? e.options.get('skin') : null; }, id);
	await p.waitForFunction(() => window.tinymce && window.tinymce.activeEditor && window.tinymce.activeEditor.initialized);
	const was = await p.evaluate(() => document.documentElement.getAttribute('data-bs-theme'));
	const to = was === 'dark' ? 'light' : 'dark';
	await p.evaluate(() => { window.tinymce.activeEditor.setContent('<p>Keep me</p>'); window.tinymce.activeEditor.save(); });
	await p.evaluate(() => document.querySelectorAll('.nuSaveEdited').forEach((b) => b.classList.remove('nuSaveEdited')));
	await p.evaluate((t) => document.documentElement.setAttribute('data-bs-theme', t), to);
	await p.waitForFunction((k) => { const e = window.tinymce.activeEditor; return e && e.initialized && e.options.get('skin') === k; }, to === 'dark' ? 'oxide-dark' : 'oxide', { timeout: 8000 });
	expect((await p.evaluate(() => window.tinymce.activeEditor.getContent())).includes('Keep me'), 'text kept');
	expect(await p.locator('.nuSaveEdited').count() === 0, 'theme switch marked the page as changed');
	expect(await p.locator('.tox-tinymce').count() === 1, 'one editor');
	// 0.8.1042: opened in dark mode, the editor is never white while it loads
	await p.evaluate(() => { try { localStorage.setItem('nunext-theme', 'dark'); } catch (e) { /* */ } });
	await p.goto(BASE + 'index.php?p=helppages&id=new', { waitUntil: 'commit' });
	const first = await p.waitForFunction(() => { const f = document.querySelector('.tox-tinymce .tox-edit-area__iframe'); return f ? getComputedStyle(f).backgroundColor : null; }, null, { polling: 5, timeout: 8000 });
	expect(await first.jsonValue() !== 'rgb(255, 255, 255)', 'white editor frame in dark mode: ' + await first.jsonValue());
	await p.waitForLoadState('networkidle');
	await p.evaluate((t) => { try { localStorage.setItem('nunext-theme', t); } catch (e) { /* */ } }, was || 'light');
	// a form with an editor object
	const id = sql('SELECT sample_all_id FROM sample_all ORDER BY 1 LIMIT 1');
	if (id) {
		await open(p, 'index.php?p=form&f=sampleall&r=' + id);
		const box = 'all_editor_container';
		await p.waitForFunction((b) => window.tinymce && window.tinymce.get(b) && window.tinymce.get(b).initialized, box, { timeout: 8000 }).catch(() => {});
		const before = await skin(box);
		if (before) {
			await p.evaluate((t) => document.documentElement.setAttribute('data-bs-theme', t), before === 'oxide' ? 'dark' : 'light');
			await p.waitForFunction((a) => { const e = window.tinymce.get(a[0]); return e && e.initialized && e.options.get('skin') !== a[1]; }, [box, before], { timeout: 8000 });
			expect(await p.evaluate(() => !window.nuIsSaved || window.nuIsSaved()), 'form marked as edited by the theme switch');
		}
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.notes_title_standard = async (s) => {
	// 0.8.1043: Notes – the title field looks like every other field (Forte's inline style maroon / bold / 15px overridden, its row unchanged)
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'nunotes'") !== '1') { s.skip = 'no Notes form'; return; }
	await open(p, 'index.php?p=form&f=nunotes&r=-1');
	const r = await p.evaluate(() => {
		const t = getComputedStyle(document.getElementById('not_title')), o = getComputedStyle(document.getElementById('not_zzzzsys_note_category_idcode') || document.getElementById('not_updated_on'));
		return [t.color === o.color, t.fontWeight === o.fontWeight, t.fontSize === o.fontSize, t.paddingLeft === o.paddingLeft, t.color, o.color, t.fontSize, o.fontSize];
	});
	expect(r.slice(0, 4).every(Boolean), 'title field: ' + JSON.stringify(r));
	expect(/maroon/.test(sql("SELECT sob_all_style FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'nunotes' AND sob_all_id = 'not_title'")), "Forte's row changed");
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// 0.8.1234: "Records only through the form's list" per form – design mode setting (sfo_json nunext.record_check = false) and
// nuNextRecordCheck(false) in Before Edit
T.record_check_form = async (s) => {
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'") !== '1') { s.skip = 'no sample data'; return; }
	// a customer of the sample itself (earlier tests of a full run add rows of their own)
	const id = sql("SELECT sample_customer_id FROM sample_customer ORDER BY sample_customer_id LIKE 'sample_cus_%' DESC, sample_customer_id LIMIT 1");
	const phone0 = sql("SELECT COALESCE(cus_phone, '') FROM sample_customer WHERE sample_customer_id = '" + id + "'");
	const sec0 = sql("SELECT COUNT(*) FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'");
	const secV = sec0 === '1' ? sql("SELECT setting_value FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'") : '';
	const bsql = sql("SELECT sfo_browse_sql FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'");
	const json0 = sql("SELECT COALESCE(sfo_json, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'");
	const q = (v) => "'" + String(v).replace(/\\/g, '\\\\').replace(/'/g, "''") + "'";
	const j = sec0 === '1' ? JSON.parse(secV || '{}') : {};
	j.record_check = true;
	if (sec0 === '1') sql('UPDATE zzzzsys_nunext_setting SET setting_value = ' + q(JSON.stringify(j)) + " WHERE zzzzsys_nunext_setting_id = 'security'");
	else sql("INSERT INTO zzzzsys_nunext_setting (zzzzsys_nunext_setting_id, setting_value) VALUES ('security', " + q(JSON.stringify(j)) + ')');
	sql('UPDATE zzzzsys_form SET sfo_browse_sql = ' + q("SELECT * FROM sample_customer WHERE sample_customer_id <> '" + id + "'") + " WHERE zzzzsys_form_id = 'samplecustomer'");
	const u = await login('sample_carla', UPW);
	const opens = async () => { await u.goto(BASE + 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(id)); await u.waitForLoadState('load'); return await u.locator('#nuEditForm').count() > 0; };
	try {
		expect(!(await opens()), 'record outside the list opened while the check is on');
		// the list's query fails: the record opens (as before) – or stays closed, whatever it is; logged once per form and request
		const strict = (on) => { const x = Object.assign({}, j, { record_check_strict: on }); sql('UPDATE zzzzsys_nunext_setting SET setting_value = ' + q(JSON.stringify(x)) + " WHERE zzzzsys_nunext_setting_id = 'security'"); };
		const closed = sql("SELECT sfo_browse_sql FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'");
		sql("DELETE FROM zzzzsys_nunext_log WHERE event = 'record_check_failed'");
		sql("UPDATE zzzzsys_form SET sfo_browse_sql = 'SELECT * FROM e2e_no_such_table' WHERE zzzzsys_form_id = 'samplecustomer'");
		strict(false); expect(await opens(), 'setting off: opens although the query fails');
		strict(true); expect(!(await opens()), 'setting on: stays closed when the query fails');
		const lg = sql("SELECT details FROM zzzzsys_nunext_log WHERE event = 'record_check_failed'"); expect(/"opened":true/.test(lg) && /"opened":false/.test(lg), 'both logged: ' + lg);
		strict(false); sql('UPDATE zzzzsys_form SET sfo_browse_sql = ' + q(closed) + " WHERE zzzzsys_form_id = 'samplecustomer'");
		// A: the form's setting
		sql('UPDATE zzzzsys_form SET sfo_json = ' + q('{"nunext":{"record_check":false}}') + " WHERE zzzzsys_form_id = 'samplecustomer'");
		expect(await opens(), 'form setting "any record" not honoured');
		sql('UPDATE zzzzsys_form SET sfo_json = ' + (json0 === '' ? 'NULL' : q(json0)) + " WHERE zzzzsys_form_id = 'samplecustomer'");
		expect(!(await opens()), 'refused again without the setting');
		// B: Before Edit
		sql("INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_php, sph_zzzzsys_form_id) VALUES ('samplecustomer_BE', 'samplecustomer_BE', 'nuNextRecordCheck(true);', 'samplecustomer')");
		expect(!(await opens()), 'nuNextRecordCheck(true) let the record open');
		sql('UPDATE zzzzsys_php SET sph_php = ' + q('if ("#RECORD_ID#" !== "") nuNextRecordCheck(false);') + " WHERE zzzzsys_php_id = 'samplecustomer_BE'");
		expect(await opens(), 'nuNextRecordCheck(false) in Before Edit not honoured');
		// … and the record may be saved now (the session remembers it)
		// the value is set through the form's API (nuSetValue = edited, as typing): in a full run the field was once on the page but
		// hidden (cause not found – an earlier test's state); what this part checks is that the save of the allowed record goes through
		await u.waitForFunction(() => typeof window.nuSetValue === 'function' && !!document.getElementById('cus_phone'), null, { timeout: 15000 });
		s.result = await u.evaluate(() => {
			const e = document.getElementById('cus_phone'); let h = null;
			for (let n = e; n && n !== document.body; n = n.parentElement) if (getComputedStyle(n).display === 'none') { h = (n.id || '') + '.' + n.className; break; }
			window.nuSetValue('cus_phone', '+1 555 000 1234');
			return { shown: !!e.offsetParent, hiddenBy: h, html: document.documentElement.className };
		});
		await save(u);
		expect(sql("SELECT cus_phone FROM sample_customer WHERE sample_customer_id = '" + id + "'") === '+1 555 000 1234', 'save of the allowed record refused');
	} finally {
		await u.context().close();
		sql('UPDATE sample_customer SET cus_phone = ' + (phone0 === '' ? 'NULL' : q(phone0)) + " WHERE sample_customer_id = '" + id + "'");
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'samplecustomer_BE'");
		sql('UPDATE zzzzsys_form SET sfo_browse_sql = ' + q(bsql) + ', sfo_json = ' + (json0 === '' ? 'NULL' : q(json0)) + " WHERE zzzzsys_form_id = 'samplecustomer'");
		if (sec0 === '1') sql('UPDATE zzzzsys_nunext_setting SET setting_value = ' + q(secV) + " WHERE zzzzsys_nunext_setting_id = 'security'");
		else sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'");
	}
};

T.input_suggest = async (s) => {
	// suggestions while typing (NuSuggest): a query on the object (never sent to the page), #term# as a value, fill of another field,
	// a fixed list with "only values of the list", nuNextAutocomplete() and the stand-in for jQuery UI's autocomplete
	const p = s.ga, F = 'samplecustomer';
	const keep = sql("SELECT IFNULL(sob_all_json, '') FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = '" + F + "' AND sob_all_id = 'cus_name'");
	const keep2 = sql("SELECT IFNULL(sob_all_json, '') FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = '" + F + "' AND sob_all_id = 'cus_phone'");
	const setJson = (id, cfg) => sql("UPDATE zzzzsys_object SET sob_all_json = " + (cfg === null ? 'NULL' : "'" + JSON.stringify({ nunext: { suggest: cfg } }).replace(/\\/g, '\\\\').replace(/'/g, "''") + "'") + " WHERE sob_all_zzzzsys_form_id = '" + F + "' AND sob_all_id = '" + id + "'");
	const first = sql("SELECT CONCAT(cus_name, '|', IFNULL(cus_email, '')) FROM sample_customer WHERE cus_email <> '' ORDER BY cus_name LIMIT 1").split('|');
	const pre = first[0].slice(0, 3);
	const want = sql("SELECT CONCAT(cus_name, '|', IFNULL(cus_email, '')) FROM sample_customer WHERE cus_name LIKE '" + pre.replace(/'/g, "''") + "%' ORDER BY cus_name LIMIT 1").split('|');
	try {
		setJson('cus_name', { src: 'sql', sql: "SELECT cus_name, cus_email FROM sample_customer WHERE cus_name LIKE CONCAT(#term#, '%') ORDER BY cus_name", min: 2, max: 5, fill: { cus_email: 'cus_email' } });
		setJson('cus_phone', { src: 'list', list: ['Alpha', 'Beta', 'Gamma'], min: 1, max: 15, strict: true });
		const res = await p.goto(BASE + 'index.php?p=form&f=' + F + '&r=-1'); await p.waitForSelector('#nuSaveButton');
		const html = await res.text();
		expect(html.includes('data-nu-suggest=') && !html.includes('CONCAT(#term#') && !html.includes('FROM sample_customer WHERE cus_name LIKE'), 'the query is not part of the page');
		// the query: typed text → rows, ↓ Enter takes the first, the other field is filled
		await p.click('#cus_name'); await p.keyboard.type(pre.slice(0, 1), { delay: 30 }); await p.waitForTimeout(500);
		expect(await p.locator('.nuSuggestList:not([hidden])').count() === 0, 'list below the minimum of characters');
		await p.keyboard.type(pre.slice(1), { delay: 30 }); await p.waitForSelector('.nuSuggestList:not([hidden]) .nuSuggestItem');
		const n = await p.locator('.nuSuggestList:not([hidden]) .nuSuggestItem').count();
		expect(n >= 1 && n <= 5 && await p.getAttribute('#cus_name', 'aria-expanded') === 'true', 'rows shown: ' + n);
		expect(await p.locator('.nuSuggestList:not([hidden]) .nuSuggestItem mark').first().innerText() === pre, 'typed part marked');
		await p.keyboard.press('ArrowDown'); await p.keyboard.press('Enter'); await p.waitForTimeout(300);
		const v = await p.evaluate(() => [document.getElementById('cus_name').value, document.getElementById('cus_email').value, !nuIsSaved(), document.querySelectorAll('.nuSuggestList:not([hidden])').length]);
		expect(v[0] === want[0] && v[1] === want[1] && v[2] && v[3] === 0, 'chosen row fills both fields: ' + JSON.stringify(v) + ' / ' + JSON.stringify(want));
		// the typed text is a value: quotes cannot widen the query, % is a wildcard
		const oid = await p.getAttribute('#cus_name', 'data-nu-object-id');
		const api = (term) => p.evaluate(([o, t]) => window.nuNext.call('suggest', { object_id: o, term: t }).then((r) => [r.ok, (r.rows || []).length, r.error || false]), [oid, term]);
		expect(JSON.stringify(await api("zz' OR '1'='1")) === '[true,0,false]', 'quote in the text: ' + JSON.stringify(await api("zz' OR '1'='1")));
		expect((await api('zz%\' UNION SELECT sus_login_name, sus_login_password FROM zzzzsys_user -- '))[1] === 0, 'UNION in the text');
		expect((await api('%%'))[1] === 5, 'wildcard gives rows, at most max');
		expect((await api('x'))[1] === 0, 'below the minimum: no rows');
		// #term# inside '…' works the same
		setJson('cus_name', { src: 'sql', sql: "SELECT cus_name FROM sample_customer WHERE cus_name LIKE '#term#%' ORDER BY cus_name", min: 1, max: 5 });
		expect((await api(pre))[1] >= 1 && (await api("q' OR 'a'='a"))[1] === 0, 'term inside a quoted text');
		// not a SELECT: no rows
		setJson('cus_name', { src: 'sql', sql: "DELETE FROM sample_customer WHERE cus_name = #term#", min: 1, max: 5 });
		expect((await api(pre))[1] === 0 && sql('SELECT COUNT(*) FROM sample_customer') !== '0', 'only SELECT runs');
		// fixed list, only values of the list
		await p.click('#cus_phone'); await p.keyboard.type('al', { delay: 30 }); await p.waitForSelector('.nuSuggestList:not([hidden]) .nuSuggestItem');
		await p.keyboard.press('ArrowDown'); await p.keyboard.press('Enter'); await p.waitForTimeout(200);
		expect(await p.inputValue('#cus_phone') === 'Alpha', 'list value: ' + await p.inputValue('#cus_phone'));
		await p.fill('#cus_phone', 'nothing of the list'); await p.press('#cus_phone', 'Tab'); await p.waitForTimeout(600);
		expect(await p.inputValue('#cus_phone') === '', 'a text outside the list is taken out: ' + await p.inputValue('#cus_phone'));
		await p.fill('#cus_phone', 'beta'); await p.press('#cus_phone', 'Tab'); await p.waitForTimeout(600);
		expect(await p.inputValue('#cus_phone') === 'Beta', 'letter case corrected: ' + await p.inputValue('#cus_phone'));
		// JavaScript: own function as source, select callback; Esc closes
		const js = await p.evaluate(async () => {
			const got = [];
			// an input of its own: a field of the sample form may be read only after earlier tests (gate 0.8.1216: cus_code did not open in the full run)
			const own = document.createElement('input'); own.id = 'e2eAcField'; own.type = 'text'; document.getElementById('nuEditForm').appendChild(own);
			const diag = (() => { const c = document.getElementById('cus_code'); return c ? { ro: c.readOnly, dis: c.disabled, vis: !!c.offsetParent } : null; })();
			nuNextAutocomplete('e2eAcField', { source: (term, done) => done([{ label: term + ' – one', value: 'ONE', extra: 1 }, { label: term + ' – two', value: 'TWO' }]), min: 1, delay: 0, select: (item) => { got.push(item.value + '/' + item.extra); } });
			const el = own; el.focus(); el.value = 'k'; el.dispatchEvent(new Event('input', { bubbles: true }));
			await new Promise((r) => setTimeout(r, 150));
			const open1 = document.querySelectorAll('.nuSuggestList:not([hidden]) .nuSuggestItem').length;
			el.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			const open2 = document.querySelectorAll('.nuSuggestList:not([hidden])').length;
			el.value = 'kk'; el.dispatchEvent(new Event('input', { bubbles: true })); await new Promise((r) => setTimeout(r, 150));
			el.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true })); el.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
			await new Promise((r) => setTimeout(r, 100));
			// jQuery UI's call, answered by the same list (jQuery UI is not loaded on this page)
			const ui = [];
			$('#cus_email').autocomplete({ source: (request, response) => response(['Red ' + request.term, 'Green']), minLength: 1, delay: 0, autoFocus: true, select: (event, u) => { ui.push(u.item.value); }, create() { $(this).data('ui-autocomplete')._resizeMenu = () => {}; } });
			const ta = document.getElementById('cus_email'); ta.focus(); ta.value = 'x'; ta.dispatchEvent(new Event('input', { bubbles: true })); await new Promise((r) => setTimeout(r, 150));
			ta.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true })); await new Promise((r) => setTimeout(r, 100));
			own.remove();
			return { open1, open2, got, code: el.value, ui, notes: ta.value, inst: typeof $('#cus_email').autocomplete('instance'), diag };
		});
		expect(js.open1 === 2 && js.open2 === 0 && js.got.join() === 'ONE/1' && js.code === 'ONE', 'nuNextAutocomplete: ' + JSON.stringify(js));
		expect(js.ui.join() === 'Red x' && js.notes === 'Red x' && js.inst === 'object', 'jQuery UI stand-in: ' + JSON.stringify(js));
		// design API: the settings are cleaned, a query that is not a SELECT is refused, null removes them; design mode offers the fields
		await p.evaluate(() => nuHasNotBeenEdited());
		const pid = sql("SELECT zzzzsys_object_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = '" + F + "' AND sob_all_id = 'cus_phone'");
		const bapi = (fields) => p.evaluate(async ([f, o, fl]) => (await fetch('index.php?p=builderapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.nuNext.csrf }, body: JSON.stringify({ form_id: f, action: 'object.save', object_id: o, fields: fl }) })).json(), [F, pid, fields]);
		const stored = () => sql("SELECT IFNULL(JSON_EXTRACT(sob_all_json, '$.nunext.suggest'), 'none') FROM zzzzsys_object WHERE zzzzsys_object_id = '" + pid + "'");
		sql("DELETE FROM zzzzsys_nunext_form_draft WHERE form_id = '" + F + "'");
		let r = await bapi({ nunext_suggest: JSON.stringify({ src: 'sql', sql: " SELECT 1 AS a ", min: 99, max: 9999, fill: 'a = cus_phone, bad col! = x', strict: '1', junk: 1 }) });
		const st = JSON.parse(stored());
		expect(r.ok !== false && st.sql === 'SELECT 1 AS a' && st.min === 10 && st.max === 50 && st.strict === true && JSON.stringify(st.fill) === '{"a":"cus_phone"}' && st.junk === undefined, 'cleaned settings: ' + JSON.stringify(st) + ' ' + JSON.stringify(r));
		r = await bapi({ nunext_suggest: JSON.stringify({ src: 'sql', sql: 'UPDATE sample_customer SET cus_name = #term#' }) });
		expect(r.ok === false && JSON.parse(stored()).sql === 'SELECT 1 AS a', 'not a SELECT refused: ' + JSON.stringify(r));
		await open(p, 'index.php?p=form&f=' + F + '&r=-1&design=1&dsobj=' + pid); await p.waitForSelector('#nuDsPanel [data-key="nunext_suggest_src"]');
		expect(await p.inputValue('#nuDsPanel [data-key="nunext_suggest_src"]') === 'sql' && await p.locator('#nuDsPanel [data-key="nunext_suggest_sql"]').count() === 1 && await p.locator('#nuDsPanel [data-key="nunext_suggest_fill"]').inputValue() === 'a = cus_phone', 'design mode shows the settings');
		await p.goto(BASE + 'index.php?p=form&f=' + F + '&r=-1'); await p.waitForSelector('#nuSaveButton');
		r = await bapi({ nunext_suggest: null });
		expect(stored() === 'none', 'removed: ' + stored());
	} finally {
		const back = (id, v) => sql("UPDATE zzzzsys_object SET sob_all_json = " + (v === '' ? 'NULL' : "'" + v.replace(/\\/g, '\\\\').replace(/'/g, "''") + "'") + " WHERE sob_all_zzzzsys_form_id = '" + F + "' AND sob_all_id = '" + id + "'");
		back('cus_name', keep); back('cus_phone', keep2);
		await p.evaluate(() => { try { nuHasNotBeenEdited(); } catch (e) { /* page gone */ } }).catch(() => {});
	}
};

// 0.8.1259: a record page keeps its panes hidden until nuNextStart ran the form's code and the phone layout – objects the code hides
// (and the desktop positions of a phone's stacked layout) do not flash up for a moment
T.edit_js_wait = async (s) => {
	const p = s.ga, F = 'samplecustomer';
	const id = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	if (!id) { s.skip = 'no sample data'; return; }
	const url = BASE + 'index.php?p=form&f=' + F + '&r=' + id;
	await open(p, 'index.php?p=form&f=' + F + '&r=' + id);
	const st = await p.evaluate(() => { const t = document.querySelector('#nuEditForm .tab-content'); return { wait: t.classList.contains('nuEditJsWait'), vis: getComputedStyle(t).visibility }; });
	expect(!st.wait && st.vis === 'visible', 'shown after the form code: ' + JSON.stringify(st));
	// phone: the first frame the page shows already has the stacked layout – the panes are hidden while the desktop positions apply
	const ctx = await p.context().browser().newContext({ storageState: await p.context().storageState(), viewport: { width: 390, height: 800 }, isMobile: true, hasTouch: true });
	const q = await ctx.newPage();
	await q.addInitScript(() => {
		window.__seen = [];
		const look = () => {
			const t = document.querySelector('#nuEditForm .tab-content');
			if (t && getComputedStyle(t).visibility === 'visible') window.__seen.push(document.documentElement.classList.contains('nuPhoneStack') ? 'stack' : 'desktop');
			if (!window.__done) requestAnimationFrame(look);
		};
		requestAnimationFrame(look);
	});
	await q.goto(url); await q.waitForTimeout(1200);
	const seen = await q.evaluate(() => { window.__done = true; return window.__seen; });
	expect(seen.length > 0 && !seen.includes('desktop'), 'phone frames: ' + [...new Set(seen)].join(','));
	await ctx.close();
	// without the runtime the panes are hidden at first, shown after 3 s by the CSS fallback (own context: no cached nuruntime.js)
	const ctx2 = await p.context().browser().newContext({ storageState: await p.context().storageState() });
	const r = await ctx2.newPage();
	await r.route(/nuruntime(\.min)?\.js/, (x) => x.abort());
	await r.goto(url);
	const v0 = await r.evaluate(() => getComputedStyle(document.querySelector('#nuEditForm .tab-content')).visibility);
	await r.waitForTimeout(3500);
	const v1 = await r.evaluate(() => getComputedStyle(document.querySelector('#nuEditForm .tab-content')).visibility);
	await ctx2.close();
	expect(v0 === 'hidden' && v1 === 'visible', 'fallback: ' + v0 + ' → ' + v1);
};

T.lookup_dialog_fit = async (s) => {
	// 0.8.1293: the lookup dialog is titled with the list's name, fits the list, marks the chosen record, has Clear, and works by keyboard
	const p = s.ga, fr = () => p.frames().find((x) => /[?&]lookup=/.test(x.url()));
	await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
	const code0 = await p.inputValue('#ord_sample_customer_idcode');
	await p.click('.nuLookupButton[data-nu-target="ord_sample_customer_id"]');
	await p.waitForSelector('#nuLookupModal.show'); await p.waitForTimeout(1500);
	const desc = sql("SELECT sfo_description FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'");
	expect((await p.textContent('#nuLookupTitle')).trim() === desc, 'title: ' + await p.textContent('#nuLookupTitle'));
	const f = fr();
	expect(f && await f.locator('.nuFormHeader').isHidden(), 'second title row still shown');
	expect(await f.locator('.nuListSearch #nuOptions').count() === 1, '⋮ not in the search row');
	// 0.8.1294: a narrow lookup window of a wide screen shows the table, not the phone cards
	expect(!(await f.evaluate(() => document.documentElement.classList.contains('nuPhoneCards'))) && await f.locator('#nuBrowseTable thead').isVisible(), 'lookup list shown as cards on a wide screen');
	expect(await f.locator('tr.nuLookupCur .nuLookupCurMark').count() === 1, 'chosen record not marked');
	expect(await f.locator('#nuLookupClear').count() === 1 && (await f.textContent('.nuLookupKeys')).length > 5, 'foot missing');
	await p.waitForFunction(() => { const fe = document.querySelector('#nuLookupModal iframe'), m = fe && fe.contentDocument && fe.contentDocument.getElementById('main'); return m && Math.abs(fe.getBoundingClientRect().height - m.scrollHeight) < 40; }, null, { timeout: 8000 }).catch(() => {});   // the fit follows the frame's load – slower in a full run
	const m = await p.evaluate(() => { const fe = document.querySelector('#nuLookupModal iframe'), d = fe.contentDocument; return { h: fe.getBoundingClientRect().height, doc: d.getElementById('main').scrollHeight, w: document.querySelector('#nuLookupModal .modal-dialog').getBoundingClientRect().width }; });
	if (!(Math.abs(m.h - m.doc) < 40)) m.diag = await p.evaluate(() => { let e = ''; try { window.nuNextLookupFit(); } catch (x) { e = String(x); } const fe = document.querySelector('#nuLookupModal iframe'); return { err: e, after: fe.getBoundingClientRect().height, style: fe.getAttribute('style'), html: document.documentElement.className, fhtml: fe.contentDocument.documentElement.className }; });
	expect(Math.abs(m.h - m.doc) < 40 && m.w >= 560, 'not fitted: ' + JSON.stringify(m));
	// keyboard: ↓ from the search to the first row, ↓ to the second, Enter chooses it
	await f.locator('#nuSearchField').focus();
	await p.keyboard.press('ArrowDown'); await p.keyboard.press('ArrowDown'); await p.keyboard.press('Enter');
	await p.waitForTimeout(1500);
	expect(await p.locator('#nuLookupModal.show').count() === 0, 'Enter did not choose');
	const code1 = await p.inputValue('#ord_sample_customer_idcode');
	expect(code1 !== '' && code1 !== code0, 'code not changed: ' + code1);
	// Esc: first the search, then the dialog
	await p.click('.nuLookupButton[data-nu-target="ord_sample_customer_id"]'); await p.waitForSelector('#nuLookupModal.show'); await p.waitForTimeout(1200);
	await fr().locator('#nuSearchField').fill('zz'); await fr().locator('#nuSearchField').press('Enter'); await p.waitForTimeout(1200);
	await fr().locator('#nuSearchField').press('Escape'); await p.waitForTimeout(1200);
	expect(await p.locator('#nuLookupModal.show').count() === 1 && await fr().locator('#nuSearchField').inputValue() === '', 'first Esc did not clear the search');
	await fr().locator('#nuSearchField').press('Escape'); await p.waitForTimeout(600);
	expect(await p.locator('#nuLookupModal.show').count() === 0, 'second Esc did not close');
	// Clear empties the field
	await p.click('.nuLookupButton[data-nu-target="ord_sample_customer_id"]'); await p.waitForSelector('#nuLookupModal.show'); await p.waitForTimeout(1200);
	await fr().locator('#nuLookupClear').click(); await p.waitForTimeout(800);
	expect(await p.inputValue('#ord_sample_customer_idcode') === '' && await p.inputValue('#ord_sample_customer_id') === '', 'Clear did not empty the lookup');
	p.errors.length = 0;   // the record is left unsaved: the next test opens a page anew
};

T.notes_text_fill = async (s) => {
	// 0.8.1295: the Notes form's text on the tab Text (stored: Additional) fills the window's free height, no page scrolling
	const p = s.ga;
	await open(p, 'index.php?p=form&f=nunotes&r=-1');
	await p.click('.nuTab:has-text("Text")'); await p.waitForTimeout(600);
	const m = await p.evaluate(() => { const t = document.getElementById('not_text').getBoundingClientRect(); return { b: t.bottom, h: t.height, wh: innerHeight, sh: document.documentElement.scrollHeight }; });
	expect(m.h > 500 && m.wh - m.b < 90 && m.sh <= m.wh + 2, 'text area does not fill the height: ' + JSON.stringify(m));
	// the tab is shown as "Text" and the field has no label of its own; room below the text area
	const t = await p.evaluate(() => ({ lbl: !!document.getElementById('label_not_text'), tabs: [...document.querySelectorAll('.nuTab')].map(x => x.textContent.trim()) }));
	expect(!t.lbl && t.tabs.includes('Text') && !t.tabs.includes('Additional'), 'tab title / label: ' + JSON.stringify(t));
	expect(m.wh - m.b >= 20, 'no room below the text area: ' + JSON.stringify(m));
	// 0.8.1296: as wide as the editor on the tab Notes (same right edge)
	const r = await p.evaluate(() => { const e = document.getElementById('nuw_not_content'), t = document.getElementById('nuw_not_text'); return [parseFloat(e.style.left) + parseFloat(e.style.width), parseFloat(t.style.left) + document.getElementById('not_text').offsetWidth]; });
	expect(Math.abs(r[0] - r[1]) < 4, 'text area not as wide as the editor: ' + JSON.stringify(r));
	s.result = m;
};

T.recycle_bin = async (s) => {
	// 0.8.1325: recycle bin – a form keeps deleted records (sfo_json nunext.recycle), Undo in the toast, the page ?p=recyclebin (open, restore, delete for good)
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM sample_order WHERE sample_order_id = 'sample_ord_1'") !== '1') { s.skip = 'sample order missing'; return; }
	const keep = path.join(os.tmpdir(), 'nunext-e2e-rb-' + process.pid + '.sql');
	execSync('mysqldump ' + DB + ' sample_order sample_order_item zzzzsys_form > ' + keep);
	const items = () => sql("SELECT COUNT(*) FROM sample_order_item WHERE ori_sample_order_id = 'sample_ord_1'");
	const n0 = items();
	const del = async () => {
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
		await p.click('#nuDeleteButton');
		await p.waitForSelector('#nuConfirm.show');
		const note = await p.textContent('#nuConfirm.show');
		await Promise.all([p.waitForNavigation(), p.click('#nuConfirm.show .js-confirm-ok')]);
		return note;
	};
	try {
		const js = JSON.parse(sql("SELECT sfo_json FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'") || '{}');
		js.nunext = Object.assign(js.nunext || {}, { recycle: { days: 30 } });
		sql("UPDATE zzzzsys_form SET sfo_json = '" + JSON.stringify(js).replace(/'/g, "''") + "' WHERE zzzzsys_form_id = 'sampleorder'");
		// 1. delete → Undo
		const note = await del();
		expect(/30/.test(note), 'delete dialog names the days: ' + note.slice(0, 200));
		expect(sql("SELECT COUNT(*) FROM sample_order WHERE sample_order_id = 'sample_ord_1'") === '0' && items() === '0', 'record + items deleted');
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_recycle WHERE record_id = 'sample_ord_1'") === '1', 'kept in the recycle bin');
		await p.waitForSelector('#nuToasts .nuToastAct', { timeout: 8000 });
		await Promise.all([p.waitForNavigation(), p.click('#nuToasts .nuToastAct')]);
		expect(/r=sample_ord_1/.test(p.url()), 'Undo opens the record: ' + p.url());
		expect(sql("SELECT COUNT(*) FROM sample_order WHERE sample_order_id = 'sample_ord_1'") === '1' && items() === n0, 'restored with ' + n0 + ' items: ' + items());
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_recycle WHERE record_id = 'sample_ord_1'") === '0', 'entry gone after restore');
		// 2. delete → recycle bin page → entry → Restore
		await del();
		await open(p, 'index.php?p=form&f=sampleorder');
		await p.evaluate(() => document.querySelector('#nuOptionsButton, .nuOptionsBtn') && true);
		await open(p, 'index.php?p=recyclebin');
		const rid = sql("SELECT zzzzsys_nunext_recycle_id FROM zzzzsys_nunext_recycle WHERE record_id = 'sample_ord_1'");
		expect(await p.locator('.rbRestore[data-id="' + rid + '"]').count() === 1, 'row with Restore in the list');
		await open(p, 'index.php?p=recyclebin&id=' + rid);
		expect(await p.locator('#rbFields tr').count() > 3 && await p.locator('.rbSub').count() === 1, 'entry page: fields and sub-form rows');
		await Promise.all([p.waitForNavigation(), p.click('#rbRestore')]);
		expect(sql("SELECT COUNT(*) FROM sample_order WHERE sample_order_id = 'sample_ord_1'") === '1' && items() === n0, 'restored from the page');
		// 3. delete → list row Restore button, then delete again → delete for good
		await del();
		await open(p, 'index.php?p=recyclebin');
		const rid2 = sql("SELECT zzzzsys_nunext_recycle_id FROM zzzzsys_nunext_recycle WHERE record_id = 'sample_ord_1'");
		await Promise.all([p.waitForNavigation(), p.click('.rbRestore[data-id="' + rid2 + '"]')]);
		expect(sql("SELECT COUNT(*) FROM sample_order WHERE sample_order_id = 'sample_ord_1'") === '1', 'restored from the list row');
		await del();
		const rid3 = sql("SELECT zzzzsys_nunext_recycle_id FROM zzzzsys_nunext_recycle WHERE record_id = 'sample_ord_1'");
		await open(p, 'index.php?p=recyclebin&id=' + rid3);
		await p.click('#rbRemove');
		await p.waitForSelector('#nuConfirm.show');
		await Promise.all([p.waitForNavigation(), p.click('#nuConfirm.show .js-confirm-ok')]);
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_recycle WHERE record_id = 'sample_ord_1'") === '0', 'deleted for good');
		// 4. ⋮ entry on the list
		await open(p, 'index.php?p=form&f=sampleorder');
		expect(await p.evaluate(() => !!(window.nuNext && nuNext.tools && /recyclebin/.test(nuNext.tools.recycle || ''))), '⋮ → Recycle bin offered');
	} finally {
		execSync('mysql ' + DB, { input: fs.readFileSync(keep) }); fs.unlinkSync(keep);
		sql('DELETE FROM zzzzsys_nunext_recycle');
	}
};

// sub-form event beforeinsertrow (0.8.1329, as nuBuilder Forte's nuAddSubformRow): runs on a change in a sub-form row; nuCancel = true
// stops the new blank row; without it the next blank row follows as before
T.subform_before_insert = async (s) => {
	const p = s.ga;
	const put = (js) => execSync('mysql ' + DB, { input: "DELETE FROM zzzzsys_event WHERE zzzzsys_event_id = 'e2e_bir';" + (js === null ? '' : "INSERT INTO zzzzsys_event (zzzzsys_event_id, sev_zzzzsys_object_id, sev_event, sev_javascript) VALUES ('e2e_bir', 'sample_order_o5', 'beforeinsertrow', '" + js.replace(/'/g, "''") + "');") });
	const rows = () => p.evaluate(() => document.querySelectorAll('#sample_items .nuSubformRow').length);
	const typeBlank = async () => {
		const qty = await p.locator('#sample_items .nuSubformRow.nuNewRow [data-nu-field="ori_qty"]').last().elementHandle();
		await qty.fill('3'); await qty.dispatchEvent('change'); await p.waitForTimeout(250);
	};
	try {
		put('window.e2eBir = (window.e2eBir || 0) + 1; window.e2eBirT = t && t.id; nuCancel = true;');
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
		const n0 = await rows();
		await typeBlank();
		const r = await p.evaluate(() => ({ n: window.e2eBir, t: window.e2eBirT }));
		expect(r.n >= 1 && /ori_qty$/.test(r.t || ''), 'beforeinsertrow ran with t = the field: ' + JSON.stringify(r));
		expect(await rows() === n0, 'nuCancel = true: no new blank row (' + n0 + ' → ' + (await rows()) + ')');
		put('window.e2eBir2 = 1;');
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
		const n1 = await rows();
		await typeBlank();
		expect(await p.evaluate(() => window.e2eBir2) === 1 && await rows() === n1 + 1, 'without nuCancel the next blank row follows');
	} finally {
		put(null);
		await p.evaluate(() => { if (window.nuLeaveGuard) window.nuLeaveGuard.isDirty = () => false; }).catch(() => {});
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// date fields of nuBuilder Next's own pages in the format of the language (0.8.1332): German → TT.MM.JJJJ, the server still gets ISO;
// an impossible date is marked; extra access levels added from the template get the same field; English (en-GB) → DD/MM/YYYY
T.date_fields_localized = async (s) => {
	const p = s.ga;
	const id = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'");
	const keep = sql("SELECT IFNULL(sus_expires_on, '-') FROM zzzzsys_user WHERE zzzzsys_user_id = '" + id + "'");
	try {
		await open(p, 'index.php?p=lang&l=de');
		await open(p, 'index.php?p=user&id=' + id);
		const t = p.locator('#sus_expires_on_nuText');
		expect(await t.getAttribute('placeholder') === 'TT.MM.JJJJ', 'German placeholder: ' + await t.getAttribute('placeholder'));
		expect(await p.locator('label[for="sus_expires_on_nuText"]').count() === 1, 'label points to the text field');
		await t.fill('31.02.2030'); await t.blur();
		expect(/is-invalid/.test(await t.getAttribute('class')), 'impossible date marked');
		await t.fill('24.12.2030'); await t.blur();
		expect(await p.evaluate(() => document.getElementById('sus_expires_on').value) === '2030-12-24', 'ISO value for the server');
		await p.click('#xaAdd');
		expect(await p.locator('#xaRows .xaRow .nuDateWrap .nuDateText').count() > 0, 'extra access level row gets the field too');
		await p.evaluate(() => { const r = [...document.querySelectorAll('#xaRows .xaRow')].pop(); r.remove(); });
		await Promise.all([p.waitForNavigation(), p.click('.nuBtnSave')]);
		expect(sql("SELECT LEFT(sus_expires_on, 10) FROM zzzzsys_user WHERE zzzzsys_user_id = '" + id + "'") === '2030-12-24', 'saved');
		expect(await p.locator('#sus_expires_on_nuText').inputValue() === '24.12.2030', 'shown again as 24.12.2030');
		await open(p, 'index.php?p=lang&l=en-GB');
		await open(p, 'index.php?p=user&id=' + id);
		expect(await p.locator('#sus_expires_on_nuText').inputValue() === '24/12/2030', 'English: 24/12/2030');
	} finally {
		sql("UPDATE zzzzsys_user SET sus_expires_on = " + (keep === '-' ? 'NULL' : "'" + keep + "'") + " WHERE zzzzsys_user_id = '" + id + "'");
		await open(p, 'index.php?p=lang&l=en-GB').catch(() => {});
		sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'lang_ga'");
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// a record added from a lookup's list (+) shows Save (phone and wide screen); after saving, the dialogue closes with the new record chosen
T.lookup_add_record = async (s) => {
	const p = s.ga;
	const vp = p.viewportSize();
	try {
		for (const w of [390, 1280]) {
			await p.setViewportSize({ width: w, height: 800 });
			await open(p, 'index.php?p=form&f=nunotes&r=-1');
			await p.click('#not_zzzzsys_note_category_idbutton');
			await p.waitForSelector('#nuLookupModal.show iframe');
			const fr = await (await p.$('#nuLookupModal iframe')).contentFrame();
			await fr.waitForSelector('#nuAddButton');
			await Promise.all([fr.waitForNavigation(), fr.click('#nuAddButton')]);
			const st = await fr.evaluate(() => ({ lookup: document.body.classList.contains('nuLookupPage'), save: !!(document.getElementById('nuSaveButton') || {}).offsetParent }));
			expect(!st.lookup && st.save, w + ' px: the new record shows Save: ' + JSON.stringify(st));
			// the form's runtime must be running before Save (it sends the record and closes the dialogue) – a quick click went nowhere
			await fr.waitForSelector('#nuRECORD:not(.nuEditJsWait)', { timeout: 10000 }).catch(() => null);
			await fr.fill('#noc_name', 'E2E lookup cat ' + w);
			await fr.click('#nuSaveButton');
			await p.waitForFunction(() => !document.querySelector('#nuLookupModal.show'), null, { timeout: 10000 }).catch(async (e) => {
				const d = await fr.evaluate(() => location.search + ' | ' + document.body.className + ' | ' + (document.querySelector('.alert, .nuMessage, .toast') || {}).textContent).catch((x) => 'frame: ' + x.message);
				await p.screenshot({ path: require('os').tmpdir() + '/lk_stuck.png' });
				throw new Error(w + ' px, dialogue still open: ' + d);
			});
			// the code is filled in by the lookup's answer, which may arrive just after the dialogue closed
			await p.waitForFunction((v) => document.getElementById('not_zzzzsys_note_category_idcode').value === v, 'E2E lookup cat ' + w, { timeout: 5000 }).catch(() => null);
			const got = await p.inputValue('#not_zzzzsys_note_category_idcode');
			expect(got === 'E2E lookup cat ' + w, w + ' px: the new category is chosen (' + got + ')');
		}
	} finally {
		sql("DELETE FROM zzzzsys_note_category WHERE noc_name LIKE 'E2E lookup cat%'");
		await p.setViewportSize(vp);
	}
};

// view mode of a record (assets/js/nuview.js): read-only sheet of every tab, sub-form as a table, key facts, ← / → of the list, Esc
T.record_view_mode = async (s) => {
	const p = s.ga;
	const before = sql("SELECT sfo_json FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'").trim();
	try {
		sql(`UPDATE zzzzsys_form SET sfo_json = '{"nunext":{"view":{"head":["ord_status","ord_date"]}}}' WHERE zzzzsys_form_id = 'sampleorder'`);
		await open(p, 'index.php?p=form&f=sampleorder');
		const ids = await p.$$eval('#nuBrowseTable tr.nuBrowseRow', (rs) => rs.map((r) => r.dataset.nuPrimaryKey));
		expect(ids.length >= 3, 'sample orders listed');
		await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(ids[1]));
		expect(!!(await p.$('#nuViewButton')), 'View button on the record');
		await p.click('#nuViewButton');
		await p.waitForSelector('#nuRecView');
		const v = await p.evaluate(() => {
			const L = document.getElementById('nuRecView');
			return {inputs: L.querySelectorAll('.nuRvSheet input, .nuRvSheet select, .nuRvSheet textarea, .nuRvSheet a').length, items: L.querySelectorAll('.nuRvItem').length,
				facts: [...L.querySelectorAll('.nuRvFactL')].map((x) => x.textContent), sub: L.querySelectorAll('.nuRvTable tbody tr').length,
				pos: (L.querySelector('.nuRvPos') || {}).textContent || '', cust: /\(C\d+\)/.test(L.textContent)};
		});
		expect(v.inputs === 0 && v.items >= 3 && v.facts.length === 2 && v.sub >= 1 && v.cust, 'sheet: no controls, fields, facts, items table, lookup text ' + JSON.stringify(v));
		expect(/2\D+\d/.test(v.pos), 'position in the list: ' + v.pos);
		await Promise.all([p.waitForNavigation(), p.keyboard.press('ArrowRight')]);
		await p.waitForSelector('#nuRecView', {timeout: 8000});
		expect(p.url().includes(encodeURIComponent(ids[2])) && p.url().includes('view=1'), '→ opens the next record in view mode: ' + p.url());
		await p.keyboard.press('Escape');
		await p.waitForFunction(() => !document.getElementById('nuRecView'));
		expect(!p.url().includes('view=1'), 'Esc back to editing, view=1 gone');
		// user form: own record page
		await open(p, 'index.php?p=user&id=sample_anna&view=1');
		await p.waitForSelector('#nuRecView');
		const u = await p.evaluate(() => ({t: document.getElementById('nuRvTitle').textContent, txt: document.getElementById('nuRecView').textContent,
			inputs: document.querySelectorAll('.nuRvSheet input, .nuRvSheet select').length}));
		expect(u.inputs === 0 && u.txt.includes('sample_anna') && u.txt.includes('sample_viewer'), 'user sheet with login and access level: ' + u.t);
		await p.keyboard.press('Control+Shift+V');
		await p.waitForFunction(() => !document.getElementById('nuRecView'));
	} finally {
		sql("UPDATE zzzzsys_form SET sfo_json = " + (before === 'NULL' ? 'NULL' : "'" + before.replace(/\\/g, '\\\\').replace(/'/g, "''") + "'") + " WHERE zzzzsys_form_id = 'sampleorder'");
	}
};

// view mode: "Always open in view mode" of a form (switch in the view bar, stored per user – the globeadmin's in setting view_first_ga)
T.record_view_first = async (s) => {
	const p = s.ga;
	try {
		sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'view_first_ga'");
		await open(p, 'index.php?p=form&f=sampleorder');
		const ids = await p.$$eval('#nuBrowseTable tr.nuBrowseRow', (rs) => rs.map((r) => r.dataset.nuPrimaryKey));
		const rec = (i) => 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(ids[i]);
		await open(p, rec(0));
		await p.waitForTimeout(800);
		expect(!(await p.$('#nuRecView')), 'opens for editing while the switch is off');
		await p.click('#nuViewButton');
		await p.waitForSelector('#nuRvFirst');
		expect(!(await p.isChecked('#nuRvFirst')), 'switch off at first');
		await p.click('label.nuRvFirst');
		await p.waitForFunction(() => document.querySelector('.nuToastStack, .toast') !== null, null, {timeout: 5000}).catch(() => null);
		await p.waitForTimeout(500);
		expect(/sampleorder/.test(sql("SELECT setting_value FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'view_first_ga'")), 'choice stored');
		await open(p, rec(1));
		await p.waitForSelector('#nuRecView', {timeout: 8000});
		expect(await p.isChecked('#nuRvFirst'), 'another record opens in view mode, switch on');
		await p.click('.nuRvEdit');
		await p.waitForFunction(() => !document.getElementById('nuRecView'));
		await open(p, rec(1));
		await p.waitForTimeout(1500);
		expect(!(await p.$('#nuRecView')), 'after Edit the same record stays for editing on reload');
		await open(p, rec(1) + '&view=0');
		await p.waitForTimeout(800);
		expect(!(await p.$('#nuRecView')), 'view=0 opens for editing');
		await open(p, rec(2));
		await p.waitForSelector('#nuRecView', {timeout: 8000});
		await p.click('label.nuRvFirst');
		await p.waitForTimeout(600);
		await open(p, rec(0));
		await p.waitForTimeout(1200);
		expect(!(await p.$('#nuRecView')), 'switched off: records open for editing again');
	} finally {
		sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'view_first_ga'");
	}
};

// view mode: the bar's row is as wide as the sheet – ‹ n of m › and Edit stay at the sheet's right edge on a wide window
T.record_view_bar_aligned = async (s) => {
	const p = s.ga;
	await p.setViewportSize({width: 1900, height: 900});
	try {
		await open(p, 'index.php?p=form&f=sampleorder');
		const id = await p.$eval('#nuBrowseTable tr.nuBrowseRow', (r) => r.dataset.nuPrimaryKey);
		await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(id) + '&view=1');
		await p.waitForSelector('#nuRecView .nuRvEdit', {timeout: 8000});
		const g = await p.evaluate(() => {
			const r = (sel) => document.querySelector(sel).getBoundingClientRect();
			const sh = r('.nuRvSheet'), ed = r('.nuRvEdit'), bd = r('.nuRvBadge'), nav = document.querySelector('.nuRvNav');
			return {shL: sh.left, shR: sh.right, edR: ed.right, bdL: bd.left, primary: document.querySelector('.nuRvEdit').classList.contains('btn-primary'),
				navGap: nav ? Math.round(r('.nuRvEdit').left - nav.getBoundingClientRect().right) : null};
		});
		expect(Math.abs(g.edR - g.shR) <= 2 && Math.abs(g.bdL - g.shL) <= 2, 'bar row lines up with the sheet: ' + JSON.stringify(g));
		expect(g.primary, 'Edit is the main button');
		expect(g.navGap === null || g.navGap <= 12, 'arrows next to Edit: ' + g.navGap);
	} finally {
		await p.setViewportSize({width: 1280, height: 900});
	}
};

// view mode: the next record (→) never shows its edit form for a moment before the sheet covers it (body.nuRvPending)
T.record_view_no_flicker = async (s) => {
	const ctx = await browser.newContext({viewport: {width: 1300, height: 900}, storageState: await s.ga.context().storageState()});
	const p = await ctx.newPage();
	try {
		await p.addInitScript(() => {
			window.__flash = 0;
			(function tick() {
				const f = document.getElementById('nuEditForm');
				if (f && !document.getElementById('nuRecView') && getComputedStyle(f).visibility === 'visible' && f.getBoundingClientRect().height > 0) window.__flash++;
				if (document.readyState !== 'complete' || !document.getElementById('nuRecView')) requestAnimationFrame(tick);
			})();
		});
		await p.goto(BASE + 'index.php?p=form&f=sampleorder');
		const ids = await p.$$eval('#nuBrowseTable tr.nuBrowseRow', (rs) => rs.map((r) => r.dataset.nuPrimaryKey));
		await p.goto(BASE + 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(ids[0]) + '&view=1');
		await p.waitForSelector('#nuRecView', {timeout: 8000});
		expect(await p.evaluate(() => window.__flash) === 0, 'first record: no frame with the edit form');
		await Promise.all([p.waitForNavigation(), p.keyboard.press('ArrowRight')]);
		await p.waitForSelector('#nuRecView', {timeout: 8000});
		const n = await p.evaluate(() => [window.__flash, document.body.classList.contains('nuRvPending')]);
		expect(n[0] === 0 && !n[1], 'next record: no frame with the edit form, class removed: ' + n);
	} finally {
		await ctx.close();
	}
};

T.lookup_no_flash = async (s) => {                    // 0.8.1411: the lookup dialog shows its list only once it is fitted – no first look at another size
	const p = s.ga;
	await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
	const watch = () => p.evaluate(() => new Promise((done) => {
		const out = [], t0 = performance.now(), dlg = document.querySelector('#nuLookupModal .modal-dialog');
		(function tick() {
			const c = dlg.querySelector('.modal-content'), m = document.getElementById('nuLookupModal');
			if (m.classList.contains('show')) out.push({w: Math.round(dlg.getBoundingClientRect().width), op: +getComputedStyle(c).opacity,
				fr: (() => { try { const d = dlg.querySelector('iframe').contentDocument; return d && d.documentElement.classList.contains('nuLookupReady'); } catch (x) { return false; } })()});
			if (performance.now() - t0 < 2500) requestAnimationFrame(tick); else done(out);
		})();
	}));
	const slow = async (r) => { await new Promise((ok) => setTimeout(ok, 700)); await r.continue().catch(() => {}); };
	await p.route(/[?&]lookup=/, slow);                 // a slow list (live server): the dialog is open well before the frame is ready
	try {
	for (let round = 0; round < 2; round++) {           // the second time with the last list still in the frame
		const w = watch();
		await p.click('.nuLookupButton[data-nu-target="ord_sample_customer_id"]');
		const out = await w;
		const last = out[out.length - 1];
		expect(last && last.op === 1 && last.fr, 'dialog not shown in the end: ' + JSON.stringify(last));
		const early = out.filter((x) => x.op > 0.05 && (!x.fr || Math.abs(x.w - last.w) > 2));
		expect(!early.length, 'seen before it was ready / fitted (round ' + round + '): ' + JSON.stringify(early.slice(0, 3)) + ' final ' + last.w);
		await p.keyboard.press('Escape'); await p.waitForTimeout(700);
	}
	} finally { await p.unroute(/[?&]lookup=/, slow); }
};

// labels of a record form cannot be selected (nuBuilder Forte) – the globeadmin and users who may design the form still can
T.labels_no_select = async (s) => {
	const sel = (p) => p.evaluate(() => { const l = document.querySelector('#nuEditForm label[id^="label_"]'); return l ? getComputedStyle(l).userSelect : 'none-found'; });
	await open(s.ga, 'index.php?p=form&f=samplecustomer&r=-1');
	expect(await sel(s.ga) !== 'none', 'globeadmin can select a label: ' + await sel(s.ga));
	const u = await login('sample_ben', UPW);
	try {
		await open(u, 'index.php?p=form&f=samplecustomer&r=-1');
		expect(await sel(u) === 'none', 'user without design right: label not selectable: ' + await sel(u));
	} finally {
		await u.context().close();
	}
};

// lookups as one control: code, search button and description with the same border and height as the other fields
T.lookup_one_control = async (s) => {
	const p = s.ga;
	for (const u of ['index.php?p=form&f=sampleorder&r=sample_ord_1', 'index.php?p=form&f=sampleorder&r=sample_ord_1&layout=absolute']) {
		await open(p, u);
		const g = await p.evaluate(() => {
			const grp = document.querySelector('#nuEditForm .nuLookupGroup');
			const kids = [...grp.children].filter((c) => c.offsetParent);
			const other = [...document.querySelectorAll('#nuEditForm input.form-control, #nuEditForm select')].find((x) => x.offsetParent && !x.closest('.nuLookupGroup') && !x.closest('table'));
			return {h: kids.map((c) => Math.round(c.getBoundingClientRect().height)), other: other ? Math.round(other.getBoundingClientRect().height) : 0,
				borders: [...new Set(kids.map((c) => getComputedStyle(c).borderTopColor))].length, descBg: getComputedStyle(grp.querySelector('.nuLookupDescription')).backgroundColor};
		});
		expect(g.h.length === 3 && g.h.every((x) => x === g.h[0]) && Math.abs(g.h[0] - g.other) <= 1 && g.borders === 1 && g.descBg !== 'rgba(0, 0, 0, 0)',
			u + ': ' + JSON.stringify(g));
	}
};

// record pages of prompts, files, items and translations: labels on top (as every other page); prompt Code + Description side by side
T.labels_on_top = async (s) => {
	const p = s.ga;
	for (const r of ['prompts', 'files', 'items', 'translations']) {
		await open(p, 'index.php?p=' + r + '&id=new');
		const n = await p.evaluate(() => document.querySelectorAll('main label.col-form-label').length);
		expect(n === 0, r + ': ' + n + ' side labels');
	}
	await open(p, 'index.php?p=prompts&id=new');
	const g = await p.evaluate(() => ['pge_code', 'pge_description', 'pge_prompt'].map((id) => {
		const i = document.getElementById(id).getBoundingClientRect(), l = document.querySelector('label[for="' + id + '"]').getBoundingClientRect();
		return {top: Math.round(i.top), labelAbove: l.bottom <= i.top + 1, left: Math.round(i.left), right: Math.round(i.right)};
	}));
	expect(g.every((x) => x.labelAbove) && g[0].top === g[1].top && g[1].left > g[0].right, JSON.stringify(g));
};

T.toolbar_same_look = async (s) => {
	// every button of a record / list toolbar has the background of Save / Clone / Delete (View, Design, (i), ⋮, Export, Add …),
	// and the phone's "‹ parent" link of the next page names the user, not the texts of the "Act as user" menu in the heading
	const p = s.ga;
	const bgs = async (sel) => p.$$eval(sel, (bs) => [...new Set(bs.filter((b) => b.offsetParent && !b.closest('.dropdown-menu'))
		.map((b) => b.id + '=' + getComputedStyle(b).backgroundColor))]);
	for (const [u, sel] of [['index.php?p=form&f=samplecustomer&r=sample_cus_01', '#nuActionHolder .btn'], ['index.php?p=form&f=samplecustomer', '#nuActionHolder .btn'],
		['index.php?p=accesslevel&id=sample_editor', '.nuTitleBar .btn'], ['index.php?p=users', '.nuListHead .btn']]) {
		await open(p, u); await p.waitForTimeout(400);
		const list = await bgs(sel);
		const colours = [...new Set(list.map((x) => x.split('=')[1]))];
		expect(list.length > 1 && colours.length === 1, 'toolbar buttons differ on ' + u + ': ' + list.join(', '));
	}
	const uid = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'");
	if (uid) {
		await open(p, 'index.php?p=user&id=' + uid);
		const t = await p.evaluate(() => { try { const a = JSON.parse(sessionStorage.getItem('nunext-trail') || '[]'); return a.length ? a[a.length - 1].t : ''; } catch (e) { return ''; } });
		expect(t === 'sample_ben', 'trail title of the user page: ' + t);
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// tooltip icons (nu-tooltip-icon): on a phone the field fills the width – the icon sits after the label, inside the screen;
// on a wide screen it stays right of the field
T.tooltip_icon_phone = async (s) => {
	if (!sql("SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_id = 'all_tip_theme'").startsWith('1')) { s.skip = 'no sample application'; return; }
	const showTab = (pg) => pg.evaluate(() => { const pane = document.getElementById('all_tip_theme').closest('.tab-pane'); const n = pane && pane.getAttribute('data-nu-pane-tab');
		const t = [...document.querySelectorAll('.nuTab')].find(x => x.getAttribute('data-nu-tab-id') === n); if (t) t.click(); });
	const rects = (pg) => pg.evaluate(() => { const i = document.getElementById('all_tip_theme_helpicon'), f = document.getElementById('all_tip_theme'), l = document.getElementById('label_all_tip_theme');
		const r = (e) => e.getBoundingClientRect(); return { i: r(i), f: r(f), l: r(l), vw: document.documentElement.clientWidth, onLabel: i.classList.contains('nuToolTipIcon--label') }; });
	const ctx = await browser.newContext({ storageState: await s.ga.context().storageState(), locale: 'en-GB', viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
	const ph = await ctx.newPage();
	try {
		const rid = sql("SELECT sample_all_id FROM sample_all LIMIT 1").trim();
		await open(ph, 'index.php?p=form&f=sampleall&r=' + encodeURIComponent(rid || '-1'));
		await showTab(ph); await ph.waitForTimeout(500);
		const a = await rects(ph);
		expect(a.onLabel && a.i.right <= a.vw - 4 && a.i.left > a.l.left && Math.abs((a.i.top + a.i.height / 2) - (a.l.top + a.l.height / 2)) < 8, 'phone: ' + JSON.stringify(a));
	} finally { await ctx.close(); }
	const p = s.ga;
	await open(p, 'index.php?p=form&f=sampleall&r=-1');
	await showTab(p); await p.waitForTimeout(500);
	const b = await rects(p);
	expect(!b.onLabel && b.i.left >= b.f.right, 'wide screen: icon right of the field ' + JSON.stringify(b));
};

// HTML objects of a fixed layout on a phone grow to their wrapped text (the next object no longer covers it); wide screen: unchanged
T.html_object_grow_phone = async (s) => {
	if (!sql("SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_id = 'all_upload_intro'").startsWith('1')) { s.skip = 'no sample application'; return; }
	const showTab = (pg) => pg.evaluate(() => { const pane = document.getElementById('nuw_all_upload_intro').closest('.tab-pane'); const n = pane.getAttribute('data-nu-pane-tab');
		const t = [...document.querySelectorAll('.nuTab')].find(x => x.getAttribute('data-nu-tab-id') === n); if (t) t.click(); });
	const box = (pg) => pg.evaluate(() => { const w = document.getElementById('nuw_all_upload_intro'), n = w.nextElementSibling && w.parentElement.querySelector('.nuWrap_html ~ *');
		const r = w.getBoundingClientRect(); return { h: w.clientHeight, sh: w.scrollHeight, style: w.style.height, bottom: r.bottom }; });
	const rid = sql("SELECT sample_all_id FROM sample_all LIMIT 1").trim();
	const ctx = await browser.newContext({ storageState: await s.ga.context().storageState(), locale: 'en-GB', viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
	const ph = await ctx.newPage();
	try {
		await open(ph, 'index.php?p=form&f=sampleall&r=' + encodeURIComponent(rid || '-1'));
		await showTab(ph); await ph.waitForTimeout(500);
		const a = await box(ph);
		expect(a.sh <= a.h + 1 && parseInt(a.style, 10) > 150, 'phone: box fits its text ' + JSON.stringify(a));
	} finally { await ctx.close(); }
	const p = s.ga;
	await open(p, 'index.php?p=form&f=sampleall&r=' + encodeURIComponent(rid || '-1'));
	await showTab(p); await p.waitForTimeout(400);
	const b = await box(p);
	expect(b.style === '150px', 'wide screen: height of the form ' + JSON.stringify(b));
};

// Notes, text on tab Additional: on a phone inside the screen; the full-screen button fills the window (no on-screen keyboard
// on phones), Esc ends it; with a keyboard the field gets the focus
T.notes_text_phone_full = async (s) => {
	const go = async (pg) => {
		await open(pg, 'index.php?p=form&f=nunotes&r=-1');
		await pg.evaluate(() => { const pane = document.getElementById('not_text').closest('.tab-pane'); const n = pane.getAttribute('data-nu-pane-tab');
			const t = [...document.querySelectorAll('.nuTab')].find(x => x.getAttribute('data-nu-tab-id') === n); if (t) t.click(); });
		await pg.waitForTimeout(400);
	};
	const st = (pg) => pg.evaluate(() => { const t = document.getElementById('not_text'), r = t.getBoundingClientRect();
		return { right: r.right, w: r.width, h: r.height, vw: document.documentElement.clientWidth, vh: innerHeight, full: document.documentElement.classList.contains('nuTextFull'), focus: document.activeElement === t }; });
	const ctx = await browser.newContext({ storageState: await s.ga.context().storageState(), locale: 'en-GB', viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
	const ph = await ctx.newPage();
	try {
		await go(ph);
		const a = await st(ph);
		expect(a.right <= a.vw, 'phone: field inside the screen ' + JSON.stringify(a));
		await ph.tap('#nuTextFull'); await ph.waitForTimeout(300);
		const b = await st(ph);
		expect(b.full && b.h > b.vh * 0.8 && !b.focus, 'phone, full screen: ' + JSON.stringify(b));
		// the tabs stay: the editor of the other tab fills the window too
		await ph.locator('.nuTab').first().tap(); await ph.waitForTimeout(400);
		const ed = await ph.evaluate(() => { const r = document.getElementById('nuw_not_content').getBoundingClientRect(); return [r.width, r.height, innerWidth, innerHeight]; });
		expect(ed[0] >= ed[2] - 1 && ed[1] > ed[3] * .8, 'phone, full screen of the editor: ' + ed);
		await ph.tap('#nuTextFull'); await ph.waitForTimeout(200);
		expect(!(await st(ph)).full, 'phone: back to normal size');
		// copy: the text of the open tab
		await ph.evaluate(() => { window.copied = []; NuUtil.copy = (t) => { window.copied.push(t); return Promise.resolve(); }; document.getElementById('not_text').value = 'plain text'; });
		await ph.locator('.nuTab').nth(1).tap(); await ph.waitForTimeout(300); await ph.tap('#nuTextCopy');
		expect(await ph.evaluate(() => window.copied.join('|')) === 'plain text', 'phone: copy');
		if (await ph.evaluate(() => !!(window.tinymce && tinymce.activeEditor))) {                // the editor: its text without HTML
			await ph.evaluate(() => tinymce.activeEditor.setContent('<p>A <b>bold</b> word</p>')); await ph.locator('.nuTab').first().tap(); await ph.waitForTimeout(300); await ph.tap('#nuTextCopy');
			expect(await ph.evaluate(() => window.copied[1]) === 'A bold word', 'phone: copy from the editor: ' + await ph.evaluate(() => window.copied[1]));
		}
	} finally { await ctx.close(); }
	const p = s.ga;
	await go(p);
	await p.click('#nuTextFull'); await p.waitForTimeout(300);
	const c = await st(p);
	await p.keyboard.press('Escape'); await p.waitForTimeout(200);
	const d = await st(p);
	expect(c.full && c.focus && c.w > 1000 && !d.full, 'wide screen: full screen with focus, Esc ends it ' + JSON.stringify([c, d]));
};

// phones, fixed positions: buttons keep their own size, those of one row share a line; fields take the full width
T.phone_buttons_size = async (s) => {
	const ctx = await browser.newContext({ storageState: await s.ga.context().storageState(), locale: 'en-GB', viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
	const ph = await ctx.newPage();
	const keep = ['sob_all_type', 'sob_input_type', 'sob_all_label', 'sob_all_top', 'sob_all_left', 'sob_all_width'];
	const old = sql("SELECT zzzzsys_object_id, " + keep.join(', ') + " FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'nunotes' AND sob_all_id IN ('not_title', 'not_updated_on')").split('\n').map(r => r.split('\t'));
	try {
		sql("UPDATE zzzzsys_object SET sob_all_type = 'input', sob_input_type = 'button', sob_all_label = 'Copy', sob_all_width = 70, sob_all_top = 2, sob_all_left = 20 WHERE sob_all_zzzzsys_form_id = 'nunotes' AND sob_all_id = 'not_title';"
			+ "UPDATE zzzzsys_object SET sob_all_type = 'input', sob_input_type = 'button', sob_all_label = 'Another button', sob_all_width = 40, sob_all_top = 2, sob_all_left = 120 WHERE sob_all_zzzzsys_form_id = 'nunotes' AND sob_all_id = 'not_updated_on'");
		await open(ph, 'index.php?p=form&f=nunotes&r=-1'); await ph.waitForTimeout(800);
		const r = await ph.evaluate(() => { const b = (id) => { const x = document.getElementById(id), q = x.getBoundingClientRect(); return [q.left, q.top, q.width, x.scrollWidth - x.clientWidth].map(Math.round); };
			return { a: b('not_title'), b: b('not_updated_on'), ed: Math.round(document.getElementById('nuw_not_content').getBoundingClientRect().width), vw: innerWidth, sw: document.documentElement.scrollWidth }; });
		expect(r.a[2] < 130 && r.b[2] < 200 && r.a[1] === r.b[1] && r.b[0] > r.a[0] + r.a[2] && r.b[3] <= 0 && r.ed > r.vw * .8 && r.sw <= r.vw, 'buttons on a phone: ' + JSON.stringify(r));
		expect(await ph.locator('.tox-tbtn[data-mce-name=fullscreen]').count() === 0, 'second full-screen button in the editor of the Notes form');
		expect(await ph.isVisible('#nuCloneButton') === false && await ph.isVisible('#nuSaveButton'), 'new note: Save, no Clone');
	} finally {
		old.forEach(r => sql('UPDATE zzzzsys_object SET ' + keep.map((k, i) => k + " = '" + r[i + 1].replace(/'/g, "''") + "'").join(', ') + " WHERE zzzzsys_object_id = '" + r[0] + "'"));
		await ctx.close();
	}
	await open(s.ga, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
	expect(await s.ga.isVisible('#nuCloneButton'), 'Clone in the button row');
};

T.notes_phone_fold = async (s) => {
	// phones: title, category and "Updated on" of a saved note fold into one summary row (nunext.phone_fold; Notes by default),
	// a tap opens them, remembered per form; new records show the fields; desktop unchanged
	sql("INSERT INTO zzzzsys_note_category (zzzzsys_note_category_id, noc_name) VALUES ('e2e_ncat', 'E2E category');"
		+ "INSERT INTO zzzzsys_note (zzzzsys_note_id, not_title, not_content, not_zzzzsys_note_category_id, not_updated_on) VALUES ('e2e_note', 'E2E fold note', '<p>Hello</p>', 'e2e_ncat', NOW())");
	const ctx = await browser.newContext({ storageState: await s.ga.context().storageState(), locale: 'en-GB', viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
	const ph = await ctx.newPage();
	const st = (pg) => pg.evaluate(() => { const r = document.querySelector('.nuPhFold'), vis = (id) => { const e = document.getElementById(id); return !!e && !!e.offsetParent; };
		return { row: !!r && !!r.offsetParent, exp: r && r.getAttribute('aria-expanded'), title: r && r.querySelector('.nuPhFoldTitle').textContent, meta: r && r.querySelector('.nuPhFoldMeta').textContent,
			t: vis('not_title'), u: vis('not_updated_on'), store: localStorage.getItem('nunext-phfold:nunotes') }; });
	try {
		await open(ph, 'index.php?p=form&f=nunotes&r=e2e_note');
		await ph.evaluate(() => localStorage.removeItem('nunext-phfold:nunotes')); await ph.reload(); await ph.waitForTimeout(500);
		const a = await st(ph);
		expect(a.row && a.exp === 'false' && !a.t && !a.u && a.title === 'E2E fold note' && a.meta.includes('E2E category'), 'folded on phones: ' + JSON.stringify(a));
		if (process.env.SHOT) await ph.screenshot({ path: process.env.SHOT });
		await ph.tap('.nuPhFold'); await ph.waitForTimeout(200);
		const b = await st(ph);
		expect(b.exp === 'true' && b.t && b.u && b.store === '1', 'opened: ' + JSON.stringify(b));
		await ph.reload(); await ph.waitForTimeout(500);
		expect((await st(ph)).exp === 'true', 'stays open after a reload');
		await ph.tap('.nuPhFold'); await ph.waitForTimeout(200);
		await open(ph, 'index.php?p=form&f=nunotes&r=-1');
		const c = await st(ph);
		expect(!c.row && c.t, 'new record: fields shown ' + JSON.stringify(c));
	} finally { await ctx.close(); sql("DELETE FROM zzzzsys_note WHERE zzzzsys_note_id = 'e2e_note'; DELETE FROM zzzzsys_note_category WHERE zzzzsys_note_category_id = 'e2e_ncat'"); }
	await open(s.ga, 'index.php?p=form&f=nunotes&r=-1');
	expect(!(await s.ga.evaluate(() => !!document.querySelector('.nuPhFold'))), 'desktop: no summary row');
};

T.tinymce_phone_toolbar = async (s) => {
	// phones (TinyMCE's own phone detection): no menu bar, the short toolbar with the rest behind ⋯; desktop keeps the menu bar
	const ctx = await browser.newContext({ ...devices['iPhone 13'], storageState: await s.ga.context().storageState(), locale: 'en-GB' });
	const ph = await ctx.newPage();
	try {
		await open(ph, 'index.php?p=form&f=nunotes&r=-1');
		if (!(await ph.evaluate(() => !!window.tinymce))) { s.skip = 'no TinyMCE pack'; return; }
		await ph.waitForSelector('.tox-tinymce'); await ph.waitForTimeout(800);
		const m = await ph.evaluate(() => { const tb = document.querySelector('.tox-toolbar'), ed = document.querySelector('.tox-edit-area');
			return { menubar: !!document.querySelector('.tox-menubar'), bold: !!document.querySelector('.tox-toolbar [aria-label^="Bold"]'),
				more: !!document.querySelector('[aria-label="Reveal or hide additional toolbar items"]'), font: !!document.querySelector('.tox-toolbar [aria-label^="Font"]'),
				rows: document.querySelectorAll('.tox-toolbar').length, scroll: tb && tb.scrollWidth > tb.clientWidth, tbH: tb && tb.offsetHeight, edH: ed && ed.offsetHeight }; });
		expect(!m.menubar && m.bold && !m.more && !m.font && m.rows === 1 && m.tbH < 60, 'phone toolbar: one row ' + JSON.stringify(m));
		const first = await ph.evaluate(() => { const b = document.querySelector('.tox-toolbar .tox-tbtn'); return b && b.getAttribute('aria-label'); });
		expect(first && !/full ?screen/i.test(first) && await ph.isVisible('#nuTextFull'), 'Notes: full screen only in the tab row, toolbar starts with ' + first);
		// full screen on and off: the text gets no focus on a touch screen (no on-screen keyboard)
		const focused = () => ph.evaluate(() => { const ed = window.tinymce.activeEditor; return { has: ed.hasFocus(), act: document.activeElement && document.activeElement.tagName, full: document.documentElement.classList.contains('nuTextFull') }; });
		await ph.tap('#nuTextFull'); await ph.waitForTimeout(400);
		const f1 = await focused();
		expect(f1.full && !f1.has && f1.act !== 'IFRAME', 'full screen on: no focus ' + JSON.stringify(f1));
		await ph.tap('#nuTextFull'); await ph.waitForTimeout(400);
		const f2 = await focused();
		expect(!f2.full && !f2.has && f2.act !== 'IFRAME', 'full screen off: no focus ' + JSON.stringify(f2));
	} finally { await ctx.close(); }
	await open(s.ga, 'index.php?p=form&f=nunotes&r=-1');
	await s.ga.waitForSelector('.tox-tinymce');
	expect(await s.ga.evaluate(() => !!document.querySelector('.tox-menubar')), 'desktop: menu bar');
};

// ⋮ of form pages: not shown when it would only repeat the user menu (Documentation, Change password)
T.options_menu_no_dups = async (s) => {
	const pw = execSync(`php -r 'echo password_hash("Test1234!", PASSWORD_BCRYPT);'`).toString();
	const old = sql("SELECT sus_login_password FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'");
	sql(`UPDATE zzzzsys_user SET sus_login_password = '${pw}' WHERE sus_login_name = 'sample_anna'`);
	let q;
	try {
		q = await login('sample_anna', 'Test1234!');
		const info = [];
		for (const url of ['index.php?p=form&f=samplecustomer', 'index.php?p=form&f=samplecustomer&r=sample_cus_01']) {
			await open(q, url);
			const r = await q.evaluate(() => ({ opt: !!document.getElementById('nuOptions'), docs: !!document.getElementById('nuMenuDocs'),
				acts: (window.nuNext.shortcutActions ? window.nuNext.shortcutActions() : []).filter((a) => a[3] > 0).map((a) => a[1]), audit: !!window.nuNext.audit }));
			info.push(r);
			if (r.acts.every((a) => a === 'help' || a === 'password') && !r.audit) expect(!r.opt && r.docs, 'only duplicates, ⋮ still shown: ' + JSON.stringify(r));
		}
		await open(s.ga, 'index.php?p=form&f=samplecustomer');
		expect(await s.ga.locator('#nuOptions').count() === 1, 'globeadmin lost the ⋮ menu');
		expect(info.some((r) => !r.opt), 'the test user saw the ⋮ menu everywhere: ' + JSON.stringify(info));
	} finally {
		if (q) await q.context().close();
		sql(`UPDATE zzzzsys_user SET sus_login_password = '${old}' WHERE sus_login_name = 'sample_anna'`);
	}
};

T.launch_no_title = async (s) => {
	// as nuBuilder Forte: a launch form shows no title / breadcrumb; the header row goes when no button is left in it
	await open(s.ga, 'index.php?p=form&f=samplehome&r=-1');
	const ga = await s.ga.evaluate(() => {
		const h = document.querySelector('.nuFormHeader');
		const nav = h.querySelector('nav[aria-label="breadcrumb"]');
		return { launch: h.classList.contains('nuLaunchHead'), shown: h.offsetHeight > 0, navW: nav ? nav.getBoundingClientRect().width : -1, design: !!document.getElementById('nuDesignButton') };
	});
	expect(ga.launch && ga.navW <= 1 && (!ga.design || ga.shown), 'globeadmin: ' + JSON.stringify(ga));
	const old = sql("SELECT sus_login_password FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'");
	sql(`UPDATE zzzzsys_user SET sus_login_password = '${execSync(`php -r 'echo password_hash("Test1234!", PASSWORD_BCRYPT);'`).toString()}' WHERE sus_login_name = 'sample_anna'`);
	let q;
	try {
		q = await login('sample_anna', 'Test1234!');
		await open(q, 'index.php?p=form&f=samplehome&r=-1');
		await q.waitForFunction(() => !document.querySelector('#nuRECORD.nuEditJsWait'));
		const u = await q.evaluate(() => { const h = document.querySelector('.nuFormHeader'); return { empty: h.classList.contains('nuLaunchEmpty'), h: h.offsetHeight, kids: [...h.querySelectorAll('#nuActionHolder > *')].filter((e) => e.offsetWidth).map((e) => e.id) }; });
		expect(u.h === 0 || u.kids.length > 0, 'user: header with only a title still shown ' + JSON.stringify(u));
	} finally {
		if (q) await q.context().close();
		sql(`UPDATE zzzzsys_user SET sus_login_password = '${old}' WHERE sus_login_name = 'sample_anna'`);
	}
};

// grid / auto layout: a lookup's code and description share the cell's width in the proportion of their stored widths (a report: the
// code field stayed at its pixel width and only the description grew with col-md-N); the fixed layout keeps the pixel widths
T.lookup_grid_share = async (s) => {
	const p = s.ga;
	const was = sql("SELECT IFNULL(sob_all_json, '') FROM zzzzsys_object WHERE sob_all_id = 'ord_sample_customer_id'");
	const m = () => p.evaluate(() => {
		const g = document.querySelector('#ord_sample_customer_idcode').closest('.nuLookupGroup');
		const w = (c) => g.querySelector(c).getBoundingClientRect().width;
		return {code: w('.nuLookupCode'), desc: w('.nuLookupDescription')};
	});
	try {
		const ratio = (x) => x.code / (x.code + x.desc);
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1&layout=grid');
		const a = await m();
		sql("UPDATE zzzzsys_object SET sob_all_json = '{\"nunext\":{\"span\":8}}' WHERE sob_all_id = 'ord_sample_customer_id'");
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1&layout=grid');
		const b = await m();
		// stored 100 : 150 → 40 % each time; the wider cell widens the code field too
		expect(Math.abs(ratio(a) - 0.4) < 0.03 && Math.abs(ratio(b) - 0.4) < 0.03 && b.code > a.code * 1.5, 'grid: ' + JSON.stringify([a, b]));
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1&layout=absolute');
		const c = await m();
		expect(Math.round(c.code) === 100 && Math.round(c.desc) === 150, 'absolute: ' + JSON.stringify(c));
	} finally {
		sql("UPDATE zzzzsys_object SET sob_all_json = " + (was === '' ? 'NULL' : "'" + was.replace(/'/g, "''") + "'") + " WHERE sob_all_id = 'ord_sample_customer_id'");
	}
};

// view mode on phones: the rows of a sub-form are cards ("column: value" lines, no table head, no sideways scrolling); on wide screens
// the table stays and short values are not broken inside a word
T.record_view_sub_cards = async (s) => {
	const p = s.ga;
	const vp = p.viewportSize();
	const m = () => p.evaluate(() => {
		const t = document.querySelector('#nuRecView .nuRvTable'), td = t.querySelector('tbody td'), tr = t.querySelector('tbody tr');
		return {head: getComputedStyle(t.querySelector('thead')).display, tr: getComputedStyle(tr).display, radius: getComputedStyle(tr).borderTopLeftRadius,
			label: getComputedStyle(td, '::before').content, wrap: getComputedStyle(td).overflowWrap,
			wide: document.querySelector('#nuRecView .nuRvTableWrap').scrollWidth > document.querySelector('#nuRecView .nuRvTableWrap').clientWidth + 1};
	});
	try {
		await p.setViewportSize({ width: 390, height: 800 });
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1&view=1');
		await p.waitForSelector('#nuRecView .nuRvTable');
		const a = await m();
		expect(a.head === 'none' && a.tr === 'block' && a.radius !== '0px' && /Product/.test(a.label) && !a.wide, 'phone: ' + JSON.stringify(a));
		// the switch above the sub-form: Table brings the table back, remembered after a reload
		const seg = '#nuRecView .nuRvSubSeg';
		expect(await p.isVisible(seg), 'switch shown on phones');
		await p.click(seg + ' > .btn:nth-child(2)');
		const c = await m();
		expect(c.head === 'table-header-group' && c.tr === 'table-row', 'table on phone: ' + JSON.stringify(c));
		const sw = await p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1);
		expect(sw, 'page itself does not scroll sideways');
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1&view=1');
		await p.waitForSelector('#nuRecView .nuRvTable');
		expect((await m()).tr === 'table-row', 'table kept after reload');
		await p.click(seg + ' > .btn:nth-child(1)');
		expect((await m()).tr === 'block', 'cards again');
		expect(await p.evaluate(() => Object.keys(localStorage).filter((k) => k.indexOf('nunext-rv-sub:') === 0).length === 0), 'cards = nothing stored');
		await p.setViewportSize({ width: 1300, height: 900 });
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1&view=1');
		await p.waitForSelector('#nuRecView .nuRvTable');
		const b = await m();
		expect(b.head === 'table-header-group' && b.tr === 'table-row' && b.wrap === 'break-word', 'wide: ' + JSON.stringify(b));
		expect(!(await p.isVisible('#nuRecView .nuRvSubSeg')), 'no switch on wide screens');
	} finally {
		await p.setViewportSize(vp);
	}
};

T.record_view_back = async (s) => {
	const p = s.ga;
	const isOpen = () => p.evaluate(() => !!document.getElementById('nuRecView'));
	// list → record → View: Back closes the sheet and stays on the record
	await open(p, 'index.php?p=form&f=sampleorder');
	await p.waitForSelector('#nuBrowseTable tr.nuBrowseRow');
	await Promise.all([p.waitForNavigation(), p.click('#nuBrowseTable tr.nuBrowseRow')]);
	await p.waitForSelector('#nuViewButton');
	await p.waitForFunction(() => !document.querySelector('#nuRECORD.nuEditJsWait'));
	const rec = p.url();
	await p.click('#nuViewButton');
	await p.waitForSelector('#nuRecView');
	await p.goBack();
	await p.waitForTimeout(300);
	expect(!(await isOpen()) && p.url() === rec, 'Back closed the sheet: ' + p.url());
	// View → Edit: no history step left – Back now goes to the list
	await p.click('#nuViewButton');
	await p.waitForSelector('#nuRecView');
	await p.click('#nuRecView .nuRvEdit');
	await p.waitForTimeout(300);
	expect(!(await isOpen()), 'Edit closed the sheet');
	await Promise.all([p.waitForNavigation(), p.goBack()]);
	expect(/[?&]f=sampleorder/.test(p.url()) && !/[?&]r=/.test(p.url()), 'Back after Edit = list: ' + p.url());
	// opened by itself (?view=1) and flipped with →: the flip replaces the step, Back goes to the page before the sheet
	await p.waitForSelector('#nuBrowseTable tr.nuBrowseRow');
	await Promise.all([p.waitForNavigation(), p.click('#nuBrowseTable tr.nuBrowseRow')]);
	await p.waitForSelector('#nuViewButton');
	const first = p.url();
	await p.goto(first + '&view=1');
	await p.waitForSelector('#nuRecView .nuRvNext');
	expect(await p.isEnabled('#nuRecView .nuRvNext'), 'list has a next record');
	await Promise.all([p.waitForNavigation(), p.click('#nuRecView .nuRvNext')]);
	await p.waitForSelector('#nuRecView');
	const second = p.url();
	expect(second !== first + '&view=1', 'moved to the next record');
	await Promise.all([p.waitForNavigation(), p.goBack()]);
	expect(p.url() === first, 'Back after flipping = the record before the sheet, not the flipped ones: ' + p.url());
};

T.form_left_early = async (s) => {
	// a form whose code leaves right after opening: the next page names the function and where it came from, links to the form
	// without its code; "Not for this form" keeps it quiet
	const p = s.ga;
	const old = sql("SELECT COALESCE(sfo_javascript, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'");
	const setJs = (js) => execSync('mysql ' + DB, { input: "UPDATE zzzzsys_form SET sfo_javascript = " + (js === null ? 'NULL' : "'" + js.replace(/\\/g, '\\\\').replace(/'/g, "''") + "'") + " WHERE zzzzsys_form_id = 'samplecustomer'" });
	const rid = sql('SELECT sample_customer_id FROM sample_customer LIMIT 1');
	try {
		await p.evaluate(() => { try { localStorage.removeItem('nunext-left-early-off'); } catch (e) { /* none */ } });
		setJs("function e2eLeave() { nuGetBreadcrumb(0); }\nfunction nuOnLoad() { if (nuFormType() === 'edit') e2eLeave(); }");
		await p.goto(BASE + 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(rid));
		await p.waitForSelector('#nuLeftEarly', { timeout: 15000 });
		const t = await p.$eval('#nuLeftEarly', e => e.textContent);
		expect(t.includes('nuGetBreadcrumb') && t.includes('e2eLeave'), 'names the call and its caller: ' + t.slice(0, 400));
		const safe = await p.$eval('#nuLeftEarlySafe', a => a.getAttribute('href'));
		expect(/safe=1/.test(safe) && /design=1/.test(safe), 'safe link: ' + safe);
		// a script setting location.href (Navigation API)
		setJs("function nuOnLoad() { if (nuFormType() === 'edit') window.location.href = 'index.php?p=home'; }");
		await p.goto(BASE + 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(rid));
		await p.waitForSelector('#nuLeftEarly', { timeout: 15000 });
		const t2 = await p.$eval('#nuLeftEarly', e => e.textContent);
		expect(/navigate/.test(t2) && t2.includes('nuOnLoad'), 'location.href noted: ' + t2.slice(0, 400));
		await p.click('#nuLeftEarlyOff');
		await p.goto(BASE + 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(rid));
		await p.waitForURL(/p=home/, { timeout: 15000 });
		await p.waitForTimeout(600);
		expect(!(await p.$('#nuLeftEarly')), 'quiet for this form');
		// the form opened without its code stays
		setJs("function nuOnLoad() { nuGetBreadcrumb(0); }");
		await open(p, safe);
		expect(/p=form/.test(p.url()) && !(await p.$('#nuLeftEarly')), 'safe mode stays on the form: ' + p.url());
	} finally {
		setJs(old === '' || old === 'NULL' ? null : old);
		await p.evaluate(() => { try { localStorage.removeItem('nunext-left-early-off'); } catch (e) { /* none */ } });
	}
};

T.form_info_copy_left = async (s) => {
	// 0.8.1638 (Option A): copy at the end of each row, shown on hover / focus only; pencil right after the value in the head; Copy all at the head's end
	const p = s.ga, id = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	if (!id) { s.skip = 'no sample data'; return; }
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + id);
	await fiOpen(p); await p.mouse.move(5, 890); await p.waitForTimeout(300);
	const g = await p.evaluate(() => {
		const rows = [...document.querySelectorAll('#nuFormInfo .nuFormInfoList .nuFormInfoRow:not(.nuFiLong)')];
		const last = rows.every((r) => r.lastElementChild && r.lastElementChild.classList.contains('nuFiActs'));
		const tbl = rows.find((r) => r.dataset.key === 'table');
		const cp = tbl.querySelector('.nuFormInfoCopy').getBoundingClientRect(), dd = tbl.querySelector('dd').getBoundingClientRect();
		const code = document.querySelector('#nuFormInfo .nuFiHead [data-key="code"]'), pen = code.querySelector('.nuFiChange');
		const head = document.querySelector('#nuFormInfo .nuFiHead');
		return {last, afterValue: cp.left >= dd.right - 1, hidden: getComputedStyle(tbl.querySelector('.nuFormInfoCopy')).opacity === '0',
			penFirst: !!pen && !!(pen.compareDocumentPosition(code.querySelector('.nuFormInfoCopy')) & Node.DOCUMENT_POSITION_FOLLOWING),
			headIcon: head.firstElementChild.classList.contains('nuFiHeadIcon'), headLast: head.lastElementChild.id === 'nuFormInfoCopyAll'};
	});
	expect(g.last && g.afterValue && g.hidden && g.penFirst && g.headIcon && g.headLast, 'copy at the row end: ' + JSON.stringify(g));
	await p.hover('#nuFormInfo .nuFormInfoRow[data-key="table"]'); await p.waitForTimeout(150);
	expect(await p.evaluate(() => getComputedStyle(document.querySelector('#nuFormInfo [data-key="table"] .nuFormInfoCopy')).opacity) === '1', 'copy shown on hover');
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.form_left_early_pushstate = async (s) => {
	// form code that only rewrites the address (history.pushState of a Forte permalink) is not leaving the form; a reload by the
	// person is not either – no "left by itself" notice on the next page
	const p = s.ga;
	const old = sql("SELECT COALESCE(sfo_browse_javascript, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'");
	const setJs = (js) => execSync('mysql ' + DB, { input: "UPDATE zzzzsys_form SET sfo_browse_javascript = " + (js === null ? 'NULL' : "'" + js.replace(/'/g, "''") + "'") + " WHERE zzzzsys_form_id = 'samplecustomer'" });
	try {
		await p.evaluate(() => { try { localStorage.removeItem('nunext-left-early-off'); sessionStorage.removeItem('nunext-left-early'); } catch (e) { /* none */ } });
		setJs("history.pushState({}, '', 'index.php?f=samplecustomer&r=&h=nuhome');");
		await p.goto(BASE + 'index.php?p=form&f=samplecustomer');
		await p.waitForTimeout(800);
		await p.goto(BASE + 'index.php?p=home');
		await p.waitForTimeout(600);
		expect(!(await p.$('#nuLeftEarly')), 'pushState is not leaving');
		// a stored note from a page that the person reloaded: not shown
		await p.goto(BASE + 'index.php?p=home');
		await p.evaluate(() => sessionStorage.setItem('nunext-left-early', JSON.stringify({form: 'x_e2e', name: 'X', at: Date.now(), ms: 100,
			calls: [{what: 'nuForm', args: '', url: '', stack: '', ms: 100}], errors: [], safe: '', m: {title: 't', text: '%s %d', call: 'c', stack: 's'}})));
		await p.reload();
		await p.waitForTimeout(600);
		expect(!(await p.$('#nuLeftEarly')), 'not after a reload');
	} finally {
		setJs(old === '' || old === 'NULL' ? null : old);
	}
};

T.browse_fit_no_overflow = async (s) => {
	// fitted columns whose stored widths add up to more than the list is wide: shares of the width, no sideways scrolling
	const p = s.ga;
	const old = sql("SELECT GROUP_CONCAT(CONCAT(zzzzsys_browse_id, ':', sbr_width)) FROM zzzzsys_browse WHERE sbr_zzzzsys_form_id = 'samplecustomer'");
	try {
		execSync('mysql ' + DB, { input: "UPDATE zzzzsys_browse SET sbr_width = 400 WHERE sbr_zzzzsys_form_id = 'samplecustomer' AND sbr_width > 0" });
		await p.setViewportSize({ width: 1100, height: 800 });
		await open(p, 'index.php?p=form&f=samplecustomer');
		const g = await p.evaluate(() => { const w = document.querySelector('#nuBrowseTable').closest('.table-responsive'); return {sw: w.scrollWidth, cw: w.clientWidth}; });
		expect(g.sw <= g.cw + 1, 'no sideways overflow: ' + JSON.stringify(g));
	} finally {
		await p.setViewportSize({ width: 1300, height: 900 });
		const parts = (old || '').split(',').filter(Boolean).map((x) => x.split(':'));
		if (parts.length) execSync('mysql ' + DB, { input: parts.map(([id, w]) => "UPDATE zzzzsys_browse SET sbr_width = " + parseInt(w, 10) + " WHERE zzzzsys_browse_id = '" + id + "';").join('\n') });
	}
};

T.list_redirect_form = async (s) => {
	// the list's "Redirect to form" (nuBuilder Forte's redirect_form_id) on a form with its own record view: a row and Add open that form –
	// also in a list shown in a frame of a record; a failing scope request still opens the form
	const p = s.ga;
	const old = sql("SELECT COALESCE(sfo_browse_redirect_form_id, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleproduct'");
	const setR = (v) => execSync('mysql ' + DB, { input: "UPDATE zzzzsys_form SET sfo_browse_redirect_form_id = " + (v === '' ? "''" : "'" + v + "'") + " WHERE zzzzsys_form_id = 'sampleproduct'" });
	try {
		setR('samplecustomer');
		await open(p, 'index.php?p=form&f=sampleproduct');
		const pk = await p.getAttribute('#nuRECORD tr.nuBrowseRow', 'data-nu-primary-key');
		await Promise.all([p.waitForNavigation(), p.click('#nuRECORD tr.nuBrowseRow .nuCell >> nth=0')]);
		expect(/[?&]f=samplecustomer(&|$)/.test(p.url()) && p.url().includes('r=' + encodeURIComponent(pk)), 'row opens the redirect form: ' + p.url());
		await open(p, 'index.php?p=form&f=sampleproduct');
		await Promise.all([p.waitForNavigation(), p.click('#nuAddButton')]);
		expect(/[?&]f=samplecustomer&r=-1/.test(p.url()), 'Add opens the redirect form: ' + p.url());
		// in a frame of a record (sample "all" form, its list of products)
		const all = sql('SELECT sample_all_id FROM sample_all ORDER BY 1 LIMIT 1');
		if (all) {
			await open(p, 'index.php?p=form&f=sampleall&r=' + encodeURIComponent(all));
			await p.waitForTimeout(1200);
			const fr = p.frames().find((f) => /f=sampleproduct/.test(f.url()));
			expect(!!fr, 'product list frame');
			await fr.evaluate(() => document.querySelector('#nuRECORD tr.nuBrowseRow .nuCell').click());
			await p.waitForTimeout(2000);
			expect(p.frames().some((f) => /f=samplecustomer.*iframe=1/.test(f.url())), 'frame opens the redirect form: ' + p.frames().map((f) => f.url()).join(' | '));
		}
		// the scope request fails: the form opens anyway
		setR(old);
		await open(p, 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1')));
		await p.evaluate(() => { const f = window.fetch; window.fetch = (u, o) => /formapi/.test(String(u)) ? Promise.reject(new TypeError('NetworkError')) : f(u, o); });
		await Promise.all([p.waitForNavigation({ timeout: 8000 }), p.evaluate(() => nuForm('sampleproduct', ''))]);
		expect(/f=sampleproduct/.test(p.url()), 'nuForm opens after a failed request: ' + p.url());
	} finally {
		setR(old);
	}
};

T.iframe_record_back = async (s) => {
	// a record opened from a list inside a frame gets Back (and a breadcrumb) to that list – also with "Redirect to form"; Add too
	const p = s.ga;
	const all = sql('SELECT sample_all_id FROM sample_all ORDER BY 1 LIMIT 1');
	if (!all) { s.skip = 'no sample data'; return; }
	const old = sql("SELECT COALESCE(sfo_browse_redirect_form_id, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleproduct'");
	const setR = (v) => execSync('mysql ' + DB, {input: "UPDATE zzzzsys_form SET sfo_browse_redirect_form_id = '" + v + "' WHERE zzzzsys_form_id = 'sampleproduct'"});
	const frame = (re) => p.frames().find((f) => re.test(f.url()));
	try {
		for (const redirect of ['', 'samplecustomer']) {
			setR(redirect);
			await open(p, 'index.php?p=form&f=sampleall&r=' + encodeURIComponent(all)); await p.waitForTimeout(1200);
			await p.evaluate(() => { const f = [...document.querySelectorAll('iframe')].find((x) => /f=sampleproduct/.test(x.src));
				const pane = f && f.closest('.tab-pane'); const t = pane && document.querySelector('.nuTab[data-nu-tab="' + pane.getAttribute('data-nu-tab') + '"]');
				if (t) t.click(); else if (pane && window.nuSelectTab) window.nuSelectTab(+(pane.id.replace(/\D/g, '') || 0)); });
			await p.waitForTimeout(500);
			let fr = frame(/f=sampleproduct/);
			expect(!!fr, 'product list frame');
			const listUrl = fr.url();
			await fr.evaluate(() => document.querySelector('#nuRECORD tr.nuBrowseRow .nuCell').click());
			await p.waitForTimeout(2000);
			const target = redirect ? /f=samplecustomer.*iframe=1/ : /f=sampleproduct.*r=(?!-1)/;
			fr = frame(target);
			expect(!!fr, 'record in the frame (' + (redirect || 'own') + '): ' + p.frames().map((f) => f.url()).join(' | '));
			const a = await fr.evaluate(() => ({back: (document.getElementById('nuBackButton') || {}).href || '', crumbs: document.querySelectorAll('#nuBreadcrumbHolder .breadcrumb-item').length}));
			expect(/f=sampleproduct/.test(a.back) && /iframe=1/.test(a.back) && a.crumbs === 2, 'Back to the frame list: ' + JSON.stringify(a));
			await fr.evaluate(() => document.getElementById('nuBackButton').click()); await p.waitForTimeout(1800);
			expect(!!frame(/f=sampleproduct(?!.*r=)/), 'Back returns to the list in the frame: ' + p.frames().map((f) => f.url()).join(' | ') + ' was ' + listUrl);
		}
		// Add in the frame list: the new record has Back too
		let fr = frame(/f=sampleproduct/);
		await fr.evaluate(() => document.getElementById('nuAddButton').click()); await p.waitForTimeout(1800);
		fr = frame(/r=-1/);
		expect(!!fr && await fr.locator('#nuBackButton').count() === 1, 'new record in the frame: Back');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		setR(old);
	}
};

// a frame form code adds with an address relative to nuBuilder Forte's folder (innerHTML = "<iframe src='file.php'>") – not found in
// nuBuilder Next's folder: pointed to Forte's folder, as images are
T.forte_frame_relative = async (s) => {
	if (!SITE || !fs.existsSync(path.join(SITE, '..', 'index.php'))) { s.skip = 'SITE inside a nuBuilder Forte folder needed'; return; }
	const p = s.ga, name = 'e2e_frame_' + Date.now() + '.html', file = path.join(SITE, '..', name);
	fs.writeFileSync(file, '<!doctype html><title>x</title><body>forte frame ok</body>');
	try {
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
		await p.evaluate((n) => { const d = document.createElement('div'); d.id = 'e2eFrameBox'; d.innerHTML = "<iframe src='" + n + "' width='300' height='80'></iframe>"; document.getElementById('nuEditForm').appendChild(d); }, name);
		await p.waitForFunction((n) => { const f = document.querySelector('#e2eFrameBox iframe'); return f && f.getAttribute('src') !== n; }, name, {timeout: 8000}).catch(() => null);
		const src = await p.$eval('#e2eFrameBox iframe', (f) => f.getAttribute('src'));
		expect(src === '../' + name, 'frame pointed to Forte\'s folder: ' + src);
		await p.waitForTimeout(600);
		const txt = await p.$eval('#e2eFrameBox iframe', (f) => { try { return f.contentDocument.body.textContent; } catch (e) { return 'err ' + e.message; } });
		expect(txt === 'forte frame ok', 'frame shows the file: ' + txt);
		// an address nuBuilder Next has stays as it is
		await p.evaluate(() => { document.getElementById('e2eFrameBox').innerHTML = "<iframe src='index.php?p=home'></iframe>"; });
		await p.waitForTimeout(800);
		expect(await p.$eval('#e2eFrameBox iframe', (f) => f.getAttribute('src')) === 'index.php?p=home', 'own address kept');
		await p.evaluate(() => { document.getElementById('e2eFrameBox').innerHTML = "<iframe src='core/nuselect.php'></iframe>"; });
		await p.waitForTimeout(800);
		expect(await p.$eval('#e2eFrameBox iframe', (f) => f.getAttribute('src')) === 'core/nuselect.php', 'Forte core page not redirected');
	} finally {
		try { fs.unlinkSync(file); } catch (e) { /* none */ }
	}
};

// Back / a breadcrumb to a form opens it on the tab it was left on (as nuBuilder Forte keeps the tab in the breadcrumb):
// a form opened from tab 3 of another form, then Back → tab 3 again
T.back_keeps_tab = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer&r=sample_cus_01');
	await p.click('.nuTab[data-nu-tab="2"]');
	await p.waitForTimeout(300);
	await Promise.all([p.waitForNavigation(), p.evaluate(() => nuForm('sampleorder', 'sample_ord_1'))]);
	await p.waitForSelector('#nuBackButton');
	await Promise.all([p.waitForNavigation(), p.click('#nuBackButton')]);
	await p.waitForFunction(() => !document.documentElement.classList.contains('nuFormTabPending'), null, {timeout: 5000}).catch(() => null);
	const act = await p.$eval('.nuTab.active', (t) => t.getAttribute('data-nu-tab'));
	expect(act === '2', 'Back opens the tab the form was left on: ' + act);
	// the breadcrumb link too
	await Promise.all([p.waitForNavigation(), p.evaluate(() => nuForm('sampleorder', 'sample_ord_1'))]);
	await Promise.all([p.waitForNavigation(), p.evaluate(() => nuOpenPreviousBreadcrumb())]);
	await p.waitForTimeout(500);
	expect(await p.$eval('.nuTab.active', (t) => t.getAttribute('data-nu-tab')) === '2', 'nuOpenPreviousBreadcrumb keeps the tab');
	// opened anew (not going back): first tab
	await open(p, 'index.php?p=home');
	await open(p, 'index.php?p=form&f=samplecustomer&r=sample_cus_01');
	expect(await p.$eval('.nuTab.active', (t) => t.getAttribute('data-nu-tab')) === '0', 'opened anew starts on the first tab');
};

T.subform_display_row_hash = async (s) => {           // Display objects of sub-form rows: #RECORD_ID# = the row's key, the row's columns too (Forte: per row)
	const p = s.ga;
	const ord = sql("SELECT ori_sample_order_id FROM sample_order_item GROUP BY ori_sample_order_id HAVING COUNT(*) > 1 LIMIT 1");
	expect(ord !== '', 'an order with two lines');
	try {
		execSync('mysql ' + DB, {input: "CREATE TEMPORARY TABLE e2e_rd AS SELECT * FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_order_item_o2';"
			+ " UPDATE e2e_rd SET zzzzsys_object_id = 'e2e_rd', sob_all_id = 'e2e_rd', sob_all_type = 'display', sob_all_order = 99, sob_all_label = 'Row',"
			+ " sob_display_sql = 'SELECT CONCAT(''#RECORD_ID#'', ''|'', ''#ori_qty#'')', sob_display_procedure = NULL; INSERT INTO zzzzsys_object SELECT * FROM e2e_rd; DROP TEMPORARY TABLE e2e_rd;"});
		await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(ord));
		const got = await p.$$eval('[id^="sample_items"][id$="e2e_rd"]', (a) => a.map((x) => [x.closest('[data-nu-primary-key]').getAttribute('data-nu-primary-key'), x.value]));
		const rows = got.filter((g) => g[0] !== '');
		expect(rows.length > 1, 'display in every row: ' + JSON.stringify(got));
		for (const [pk, v] of rows) {
			const qty = sql(`SELECT CONCAT(ori_qty) FROM sample_order_item WHERE sample_order_item_id = '${pk}'`);
			expect(v === pk + '|' + qty, 'row ' + pk + ': ' + v + ' (qty ' + qty + ')');
		}
		const blank = got.find((g) => g[0] === '');
		expect(!blank || blank[1].startsWith('-1|'), 'blank row: RECORD_ID -1: ' + JSON.stringify(blank));
		// nuSubformRefreshDisplayObject: the same row hash
		const id0 = await p.evaluate(() => document.querySelector('[id^="sample_items"][id$="e2e_rd"]').id);
		const prefix = id0.slice(0, -'e2e_rd'.length);
		await p.evaluate((pf) => { document.getElementById(pf + 'e2e_rd').value = ''; return nuSubformRefreshDisplayObject(pf, 'e2e_rd', 'sampleorderitem'); }, prefix);
		await p.waitForTimeout(600);
		const again = await p.evaluate((pf) => [document.getElementById(pf).getAttribute('data-nu-primary-key'), document.getElementById(pf + 'e2e_rd').value], prefix);
		expect(again[1].startsWith(again[0] + '|'), 'refreshed: ' + JSON.stringify(again));
	} finally {
		sql("DELETE FROM zzzzsys_object WHERE zzzzsys_object_id = 'e2e_rd'");
	}
};

T.subform_width_css = async (s) => {
	// sub-forms keep the object's width although a style of the application sets display / width on .nuSubform (Forte sets them inline);
	// ⋮ → All objects as a table = Forte's Form Objects grid (Ctrl+Shift+G)
	const p = s.ga;
	const ord = sql('SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1');
	const want = +sql("SELECT sob_all_width FROM zzzzsys_object WHERE sob_all_id = 'sample_items'");
	await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(ord) + '&layout=absolute');
	await p.addStyleTag({content: '.nuSubform { display: inline-block; width: auto; }'});
	await p.waitForTimeout(200);
	const w = await p.evaluate(() => Math.round(document.getElementById('sample_items').getBoundingClientRect().width));
	expect(w === want, 'sub-form box ' + w + ' px instead of ' + want);
	await p.click('#nuOptions'); await p.waitForTimeout(200);
	const k = await p.$$eval('.nuOptionsList [data-nu-shortcut]', (b) => b.map((x) => x.getAttribute('data-nu-shortcut')));
	expect(k.includes('g'), 'no "All objects as a table" entry: ' + k);
	await p.keyboard.press('Escape');
	const [tab] = await Promise.all([p.context().waitForEvent('page'), p.keyboard.press('Control+Shift+G')]);
	await tab.waitForLoadState();
	expect(/p=objectgrid/.test(tab.url()) && /f=sampleorder(&|$)/.test(tab.url()), 'object grid not opened: ' + tab.url());
	await tab.waitForSelector('#ogTable tbody tr[data-id]');
	expect(await tab.$$eval('#ogTable [data-og-f=sob_all_id]', (e) => e.some((x) => x.value === 'sample_items')), 'the grid lists the form\'s objects');
	await tab.close();
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.breadcrumb_reload_tab = async (s) => {
	// nuGetBreadcrumb() without a breadcrumb opens the current form again on the tab it shows – also when form code rewrote the address
	const p = s.ga;
	const id = sql('SELECT sample_all_id FROM sample_all ORDER BY 1 LIMIT 1');
	for (const rewrite of [false, true]) {
		await open(p, 'index.php?p=form&f=sampleall&r=' + encodeURIComponent(id));
		await p.locator('.nuTab').nth(2).click(); await p.waitForTimeout(300);
		const tab = await p.evaluate(() => document.querySelector('.nuTab.nuTabSelected').textContent);
		if (rewrite) await p.evaluate(() => history.replaceState(null, '', '?f=sampleall&h=abc'));
		await Promise.all([p.waitForNavigation(), p.evaluate(() => nuGetBreadcrumb())]);
		await p.waitForSelector('.nuTab.nuTabSelected');
		const now = await p.evaluate(() => document.querySelector('.nuTab.nuTabSelected').textContent);
		expect(/p=form/.test(p.url()) && /f=sampleall/.test(p.url()) && /[?&]r=/.test(p.url()) && now === tab,
			'reload' + (rewrite ? ' after a rewritten address' : '') + ': ' + p.url() + ' tab ' + now + ' instead of ' + tab);
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.subform_columns_fixed = async (s) => {
	// grid sub-form columns keep the object widths as in nuBuilder Forte: a long title is cut (full text as tooltip) instead of widening
	// its column, and the table is not stretched to the box; the ⋮ menu offers the object table of each sub-form's form
	const p = s.ga;
	const ord = sql('SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1');
	const was = sql("SELECT sob_all_label FROM zzzzsys_object WHERE sob_all_id = 'ori_qty' AND sob_all_zzzzsys_form_id = 'sampleorderitem'");
	sql("UPDATE zzzzsys_object SET sob_all_label = 'Quantity ordered by the customer' WHERE sob_all_id = 'ori_qty' AND sob_all_zzzzsys_form_id = 'sampleorderitem'");
	try {
		await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(ord) + '&layout=absolute');
		const m = await p.evaluate(() => {
			const box = document.getElementById('sample_items'), tbl = box.querySelector('table.nuSubformTable');
			const th = [...tbl.querySelectorAll('thead th.nuSubformTitle')].map((t) => [Math.round(t.getBoundingClientRect().width), parseInt(t.style.width, 10), t.title]);
			return {box: Math.round(box.getBoundingClientRect().width), table: Math.round(tbl.getBoundingClientRect().width), th};
		});
		for (const [w, want, title] of m.th) expect(Math.abs(w - want) <= 1, 'column ' + title + ' is ' + w + ' px instead of ' + want);
		expect(m.th.some((t) => t[2] === 'Quantity ordered by the customer'), 'full title as tooltip: ' + JSON.stringify(m.th));
		expect(m.table < m.box, 'table stretched to the box: ' + m.table + ' / ' + m.box);
		await p.click('#nuOptions'); await p.waitForTimeout(200);
		const sf = await p.$$eval('.nuOptionsList [data-nu-act="object_grid_sf"]', (b) => b.map((x) => x.textContent));
		expect(sf.length === 1, 'no sub-form object table entry: ' + sf);
		const [tab] = await Promise.all([p.context().waitForEvent('page'), p.click('.nuOptionsList [data-nu-act="object_grid_sf"]')]);
		await tab.waitForLoadState();
		expect(/p=objectgrid/.test(tab.url()) && /f=sampleorderitem/.test(tab.url()), 'object grid of the sub-form not opened: ' + tab.url());
		await tab.close();
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		sql("UPDATE zzzzsys_object SET sob_all_label = '" + was.replace(/'/g, "''") + "' WHERE sob_all_id = 'ori_qty' AND sob_all_zzzzsys_form_id = 'sampleorderitem'");
	}
};

T.object_grid_page = async (s) => {
	// All objects as a table = an own page: edit cells, set a value for several rows, save into a draft (one undo step), publish
	const p = s.ga;
	const was = sql("SELECT CONCAT(sob_all_width, '|', sob_all_label) FROM zzzzsys_object WHERE sob_all_id = 'ord_note' AND sob_all_zzzzsys_form_id = 'sampleorder'");
	const wasAlign = sql("SELECT GROUP_CONCAT(CONCAT(sob_all_id, '=', sob_all_align) ORDER BY sob_all_id) FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'sampleorder'");
	sql("DELETE FROM zzzzsys_nunext_form_draft WHERE form_id = 'sampleorder'");
	try {
		await open(p, 'index.php?p=objectgrid&f=sampleorder');
		await p.waitForSelector('#ogTable tbody tr[data-id]');
		const nid = await p.$$eval('#ogTable [data-og-f=sob_all_id]', (e) => e.find((x) => x.value === 'ord_note').closest('tr').getAttribute('data-id'));
		const row = p.locator('#ogTable tbody tr[data-id="' + nid + '"]');
		await row.locator('[data-og-f=sob_all_width]').fill('333');
		await row.locator('[data-og-f=sob_all_label]').fill('Note e2e');
		await row.locator('[data-og-f=sob_all_label]').press('Tab');
		expect(await p.$eval('#ogCount', (e) => e.textContent) === '1', 'one changed object');
		// bulk: align right for two rows
		await p.locator('#ogTable tbody tr .ogSel').nth(0).check();
		await p.locator('#ogTable tbody tr .ogSel').nth(1).check();
		expect(await p.isVisible('#ogBulk'), 'bulk bar shown');
		await p.selectOption('#ogBulkField', 'sob_all_align');
		await p.selectOption('#ogBulkValue', 'center');
		await p.click('#ogBulkApply');
		expect(await p.$eval('#ogCount', (e) => e.textContent) === '3', 'three changed objects: ' + await p.$eval('#ogCount', (e) => e.textContent));
		await p.click('#ogSave');
		await p.waitForFunction(() => document.getElementById('ogCount').textContent === '0');
		// saved into a draft, the live form unchanged
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_form_draft WHERE form_id = 'sampleorder' AND status = 'open'") === '1', 'a draft was started');
		expect(sql("SELECT sob_all_width FROM zzzzsys_object WHERE sob_all_id = 'ord_note' AND sob_all_zzzzsys_form_id = 'sampleorder'") === was.split('|')[0], 'live form changed before publishing');
		expect(/333/.test(sql("SELECT snapshot FROM zzzzsys_nunext_form_draft WHERE form_id = 'sampleorder' AND status = 'open'")), 'draft holds the new width');
		expect(await p.isVisible('#ogPublish'), 'Publish shown');
		await p.click('#ogPublish');
		// the sample form has an object without a column: publishing asks once (warnings)
		await p.waitForSelector('.modal.show');
		await p.locator('.modal.show .modal-footer button').last().click();
		await p.waitForFunction(() => document.getElementById('ogPublish').hidden);
		await p.waitForTimeout(500);
		expect(sql("SELECT CONCAT(sob_all_width, '|', sob_all_label) FROM zzzzsys_object WHERE sob_all_id = 'ord_note' AND sob_all_zzzzsys_form_id = 'sampleorder'") === '333|Note e2e', 'published values');
		expect(Number(sql("SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'sampleorder' AND sob_all_align = 'center'")) === 2, 'bulk value published');
		// filters and sort
		await p.selectOption('#ogType', 'lookup');
		expect(await p.$$eval('#ogTable tbody tr[data-id]', (r) => r.length) === 1, 'type filter');
		await p.selectOption('#ogType', '');
		await p.click('#ogTable th[data-sort=sob_all_width]');
		const ws = await p.$$eval('#ogTable [data-og-f=sob_all_width]', (e) => e.map((x) => +x.value));
		expect(ws.every((w, i) => i === 0 || ws[i - 1] <= w), 'sorted by width: ' + ws);
		// a bad id is refused
		const r0 = p.locator('#ogTable tbody tr').first();
		await r0.locator('[data-og-f=sob_all_id]').fill('bad id');
		await r0.locator('[data-og-f=sob_all_id]').press('Tab');
		await p.click('#ogSave');
		await p.waitForFunction(() => document.getElementById('ogMsg').classList.contains('text-danger'));
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		const [w, l] = was.split('|');
		sql("UPDATE zzzzsys_object SET sob_all_width = " + Number(w) + ", sob_all_label = '" + l.replace(/'/g, "''") + "' WHERE sob_all_id = 'ord_note' AND sob_all_zzzzsys_form_id = 'sampleorder'");
		for (const kv of wasAlign.split(',')) { const [id, a] = kv.split('='); sql("UPDATE zzzzsys_object SET sob_all_align = '" + a + "' WHERE sob_all_id = '" + id + "' AND sob_all_zzzzsys_form_id = 'sampleorder'"); }
		sql("DELETE FROM zzzzsys_nunext_form_draft WHERE form_id = 'sampleorder'");
	}
};

T.subform_width_data = async (s) => {
	// a grid sub-form is as wide as its columns whatever the rows hold: a long value in a cell does not widen the table
	// (with width max-content it did – the box looked different from record to record), a hidden column gives its room back
	const p = s.ga;
	const ord = sql('SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1');
	const widths = [];
	for (const r of [ord, '-1']) {
		await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(r) + '&layout=absolute');
		widths.push(await p.evaluate(() => Math.round(document.querySelector('#sample_items table.nuSubformTable').getBoundingClientRect().width)));
	}
	expect(widths[0] === widths[1], 'width differs with the rows: ' + widths);
	const m = await p.evaluate(() => {
		const t = document.querySelector('#sample_items table.nuSubformTable'), td = t.querySelector('tbody td');
		const sp = document.createElement('span'); sp.style.whiteSpace = 'nowrap'; sp.textContent = 'x'.repeat(200); td.appendChild(sp);
		const long = Math.round(t.getBoundingClientRect().width); sp.remove();
		const th = t.querySelector('thead th.nuSubformTitle:not([style*="display:none"]):not([style*="display: none"])');
		const before = Math.round(t.getBoundingClientRect().width); th.style.display = 'none';
		const hid = Math.round(t.getBoundingClientRect().width); th.style.display = '';
		return {long, before, hid};
	});
	expect(m.long === widths[0], 'a long value widened the table: ' + JSON.stringify(m) + ' / ' + widths[0]);
	expect(m.hid < m.before, 'a hidden column kept its room: ' + JSON.stringify(m));
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.subform_readonly_cells = async (s) => {
	// read-only cells of a sub-form with cut values do not widen the sub-form box (fitReadonly grew the wrapper – only records
	// with such rows got a wider box), and calculated cells show no "=" over their digits
	const p = s.ga;
	const ord = sql('SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1');
	await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(ord) + '&layout=absolute');
	const m = await p.evaluate(() => {
		const sf = document.querySelector('#sample_items'), wrap = sf.closest('.nuAbs');
		const inp = sf.querySelector('tbody tr.nuSubformRow input.form-control:not([type=hidden])');
		const before = Math.round(wrap.getBoundingClientRect().width);
		inp.readOnly = true; inp.value = 'x'.repeat(120);
		window.nuNext.fitReadonly();
		const after = Math.round(wrap.getBoundingClientRect().width);
		inp.classList.add('nuReadonly', 'nuCalculator');
		const cs = getComputedStyle(inp);
		return {before, after, img: cs.backgroundImage, pad: cs.paddingRight};
	});
	expect(m.before === m.after, 'the sub-form box grew: ' + JSON.stringify(m));
	expect(m.img === 'none', 'icon in a sub-form cell: ' + m.img);
	expect(m.pad === '3px', 'padding of a read-only cell: ' + m.pad);
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.form_iframe_runtime = async (s) => {
	// an <iframe> of another https site that form code adds while the form is open (innerHTML from a procedure's
	// nuJavascriptCallback …) is not blocked by the page's Content Security Policy – nuBuilder Forte sends none
	const p = s.ga;
	const rec = sql('SELECT MIN(sample_customer_id) FROM sample_customer');
	await p.context().route('https://example.net/**', (r) => r.fulfill({status: 200, contentType: 'text/html', body: '<p id="ok">ok</p>'}));
	try {
		await open(p, 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(rec));
		const m = await p.evaluate(() => new Promise((res) => {
			const bad = []; document.addEventListener('securitypolicyviolation', (e) => bad.push(e.violatedDirective + ' ' + e.blockedURI));
			const d = document.createElement('div'); document.querySelector('#nuEditForm').appendChild(d);
			d.innerHTML = "<iframe src='https://example.net/screen.php' width='100%' height='100'></iframe>";
			d.firstChild.addEventListener('load', () => setTimeout(() => res({bad, loaded: true}), 300));
			setTimeout(() => res({bad, loaded: false}), 4000);
		}));
		expect(m.bad.length === 0, 'blocked: ' + m.bad.join(' | '));
		const fr = p.frames().find((f) => /example\.net/.test(f.url()));
		expect(fr && await fr.$('#ok'), 'frame content not shown: ' + JSON.stringify(m));
	} finally {
		await p.context().unroute('https://example.net/**');
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// a stored value whose option was removed from the drop-down later: a greyed, disabled entry "<value> (no longer in the list)" – the
// value stays in the database when the record is saved without changing the field, cannot be picked again once another option is
// chosen; form setting select_stale = 'empty': nothing chosen, as nuBuilder Forte (nuGetValue() '')
T.select_stale = async (s) => {
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleall'") !== '1') { s.skip = 'sample application missing'; return; }
	const r = sql('SELECT sample_all_id FROM sample_all ORDER BY sample_all_id LIMIT 1');
	const old = sql(`SELECT CONCAT(IFNULL(all_select, ''), CHAR(1), IFNULL(all_select2, ''), CHAR(1), IFNULL(all_select_multi, '')) FROM sample_all WHERE sample_all_id = '${r}'`).split('\x01');
	const json0 = sql("SELECT IFNULL(sfo_json, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleall'");
	const state = (id) => p.evaluate(i => { const el = document.getElementById(i); const o = el.options[el.selectedIndex];
		return {val: nuGetValue(i), text: o ? o.text : '', dis: !!o && o.disabled, stale: el.classList.contains('nuSelHasStale'), n: el.querySelectorAll('option.nuSelStale').length}; }, id);
	try {
		sql(`UPDATE sample_all SET all_select = 'z', all_select2 = 'NOPE', all_select_multi = 'red,purple' WHERE sample_all_id = '${r}'`);
		await open(p, 'index.php?p=form&f=sampleall&r=' + r); await p.waitForTimeout(800);
		let a = await state('all_select');
		expect(a.val === 'z' && a.dis && a.stale && /^z \(/.test(a.text), 'single select: ' + JSON.stringify(a));
		const b = await state('all_select2');
		expect(b.val === 'NOPE' && b.dis && await p.locator('.ts-wrapper.nuSelHasStale').count() >= 1, 'searchable select: ' + JSON.stringify(b));
		const m = await p.evaluate(() => [...document.getElementById('all_select_multi').options].filter(o => o.selected).map(o => o.value + (o.disabled ? '!' : '')).join(','));
		expect(m === 'purple!,red', 'multiple select: ' + m);
		// saved without touching the fields: the values stay
		await p.fill('#all_text', 'Stale test ' + Date.now());
		await Promise.all([p.waitForLoadState('networkidle'), p.click('#nuSaveButton')]); await p.waitForTimeout(800);
		expect(sql(`SELECT CONCAT(all_select, '|', all_select2, '|', all_select_multi) FROM sample_all WHERE sample_all_id = '${r}'`) === 'z|NOPE|red,purple', 'values kept on save');
		// another option chosen: not greyed any more, the old entry cannot be picked, the new value is saved
		await p.click('.nuTab:has-text("Choices")'); await p.waitForTimeout(400);
		await p.selectOption('#all_select', 'a');
		a = await state('all_select');
		expect(a.val === 'a' && !a.stale && await p.evaluate(() => document.querySelector('#all_select option.nuSelStale').disabled), 'changed: ' + JSON.stringify(a));
		await Promise.all([p.waitForLoadState('networkidle'), p.click('#nuSaveButton')]); await p.waitForTimeout(800);
		expect(sql(`SELECT all_select FROM sample_all WHERE sample_all_id = '${r}'`) === 'a', 'new value saved');
		// the form setting "empty, as nuBuilder Forte"
		sql(`UPDATE sample_all SET all_select = 'z' WHERE sample_all_id = '${r}'`);
		sql(`UPDATE zzzzsys_form SET sfo_json = JSON_MERGE_PATCH(IF(JSON_VALID(sfo_json), sfo_json, '{}'), '{"nunext":{"select_stale":"empty"}}') WHERE zzzzsys_form_id = 'sampleall'`);
		await open(p, 'index.php?p=form&f=sampleall&r=' + r); await p.waitForTimeout(800);
		a = await state('all_select');
		expect(a.val === '' && a.n === 0 && !a.stale, 'setting empty: ' + JSON.stringify(a));
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		sql(`UPDATE sample_all SET all_select = '${old[0]}', all_select2 = '${old[1]}', all_select_multi = '${old[2]}' WHERE sample_all_id = '${r}'`);
		sql(`UPDATE zzzzsys_form SET sfo_json = ${json0 === '' ? 'NULL' : "'" + json0.replace(/\\/g, '\\\\').replace(/'/g, "''") + "'"} WHERE zzzzsys_form_id = 'sampleall'`);
	}
};

// 0.8.1652: record_check side channels and the Before-Browse temp-table fail-open. With "Records only through the form's list" on, the
// details / refresh form-API actions must not return a hidden record's sub-form rows or display values, and a list whose browse SQL
// needs a Before Browse temp table (#TABLE_ID#) must still hide a record the list does not show (the check used to pass unchecked).
T.record_check_sidechannels = async (s) => {
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'") !== '1') { s.skip = 'no sample data'; return; }
	const q = (v) => "'" + String(v).replace(/\\/g, '\\\\').replace(/'/g, "''") + "'";
	// a status that leaves at least one hidden order with sub-form rows and a visible one
	const keep = sql("SELECT ord_status FROM sample_order GROUP BY ord_status ORDER BY COUNT(*) DESC LIMIT 1");
	const hidden = sql("SELECT sample_order_id FROM sample_order WHERE ord_status <> '" + keep.replace(/'/g, "''") + "' AND sample_order_id IN (SELECT ori_sample_order_id FROM sample_order_item) ORDER BY sample_order_id LIMIT 1");
	if (hidden === '') { s.skip = 'no suitable order'; return; }
	const base = "SELECT sample_order.*, sample_customer.cus_name FROM sample_order LEFT JOIN sample_customer ON sample_customer_id = ord_sample_customer_id";
	const sec0 = sql("SELECT COUNT(*) FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'");
	const secV = sec0 === '1' ? sql("SELECT setting_value FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'") : '';
	const bsql0 = sql("SELECT sfo_browse_sql FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'");
	const json0 = sql("SELECT COALESCE(sfo_json, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'");
	const j = sec0 === '1' ? JSON.parse(secV || '{}') : {}; j.record_check = true;
	if (sec0 === '1') sql('UPDATE zzzzsys_nunext_setting SET setting_value = ' + q(JSON.stringify(j)) + " WHERE zzzzsys_nunext_setting_id = 'security'");
	else sql("INSERT INTO zzzzsys_nunext_setting (zzzzsys_nunext_setting_id, setting_value) VALUES ('security', " + q(JSON.stringify(j)) + ')');
	sql("UPDATE zzzzsys_form SET sfo_browse_sql = " + q(base + " WHERE ord_status = '" + keep + "'") + ", sfo_json = " + q('{"nunext":{"layout":"auto","details":{"subs":["sample_items"]}}}') + " WHERE zzzzsys_form_id = 'sampleorder'");
	const u = await login('sample_ben', UPW);
	const api = (body) => u.evaluate(async (b) => {
		const r = await fetch('index.php?p=formapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.nuNext.csrf }, body: JSON.stringify(b) });
		return r.json();
	}, body);
	try {
		await u.goto(BASE + 'index.php?p=form&f=sampleorder'); await u.waitForLoadState('load');
		const d = await api({ action: 'details', form_id: 'sampleorder', record_id: hidden, list: 'sample_items' });
		expect(d.ok && (d.rows || []).length === 0 && d.total === 0, 'details leaked a hidden record: ' + JSON.stringify(d).slice(0, 160));
		const rf = await api({ action: 'refresh', form_id: 'sampleorder', record_id: hidden, object: 'ord_total_display', values: {} });
		expect(rf.ok && rf.found === false, 'refresh leaked a hidden record: ' + JSON.stringify(rf).slice(0, 160));
		// a visible record still works through both
		const vis = sql("SELECT sample_order_id FROM sample_order WHERE ord_status = '" + keep.replace(/'/g, "''") + "' AND sample_order_id IN (SELECT ori_sample_order_id FROM sample_order_item) ORDER BY sample_order_id LIMIT 1");
		if (vis !== '') {
			const dv = await api({ action: 'details', form_id: 'sampleorder', record_id: vis, list: 'sample_items' });
			expect(dv.ok && (dv.rows || []).length > 0, 'details of a visible record returned nothing');
		}
		// temp-table list: Before Browse builds #TABLE_ID# with the same filter – the hidden record must stay hidden (was fail-open)
		sql("UPDATE zzzzsys_form SET sfo_browse_sql = " + q('SELECT * FROM #TABLE_ID#') + " WHERE zzzzsys_form_id = 'sampleorder'");
		sql("INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_php, sph_zzzzsys_form_id) VALUES ('sampleorder_BB', 'sampleorder_BB', " + q("nuRunQuery(\"CREATE TABLE #TABLE_ID# AS " + base + " WHERE ord_status='" + keep + "'\");") + ", 'sampleorder')");
		const opens = async (r) => { await u.goto(BASE + 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(r)); await u.waitForLoadState('load'); return await u.locator('#nuEditForm').count() > 0; };
		expect(!(await opens(hidden)), 'temp-table list: hidden record opened (fail-open)');
		if (vis !== '') expect(await opens(vis), 'temp-table list: visible record refused');
	} finally {
		await u.context().close();
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'sampleorder_BB'");
		sql('UPDATE zzzzsys_form SET sfo_browse_sql = ' + q(bsql0) + ', sfo_json = ' + (json0 === '' ? 'NULL' : q(json0)) + " WHERE zzzzsys_form_id = 'sampleorder'");
		if (sec0 === '1') sql('UPDATE zzzzsys_nunext_setting SET setting_value = ' + q(secV) + " WHERE zzzzsys_nunext_setting_id = 'security'");
		else sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'");
	}
};

// Access levels of one form: Undo / Redo before Save – one step per action (a whole column, Everyone), data mode alone enables Save
T.form_access_undo = async (s) => {
	const p = s.ga;
	if (!sql("SELECT COUNT(*) FROM zzzzsys_access WHERE zzzzsys_access_id = 'sample_viewer'").trim().match(/1/)) { s.skip = 'no sample levels'; return; }
	const rowsOf = () => sql("SELECT COUNT(*), COALESCE(SUM(CRC32(CONCAT_WS('|', slf_zzzzsys_access_id, slf_save_button, slf_print_button))), 0) FROM zzzzsys_access_form WHERE slf_zzzzsys_form_id = 'samplecustomer'");
	const before = rowsOf();
	await open(p, 'index.php?p=form&f=samplecustomer');
	await p.evaluate(() => nuFormAccessOpen());
	await p.waitForSelector('#nuFormAccessDlg.show'); await p.waitForTimeout(400);
	const state = () => p.$$eval('#nuFacTable tbody :is(input, select)', (l) => l.map((x) => (x.type === 'checkbox' ? +x.checked : x.value) + (x.disabled ? 'd' : '')).join());
	const dis = (id) => p.isDisabled(id);
	const s0 = await state();
	expect(await dis('#nuFacUndo') && await dis('#nuFacRedo') && await dis('#nuFacSave'), 'buttons before a change');
	// one tick, then a whole column = two steps
	const open1 = p.locator('#nuFacTable tbody tr[data-level="sample_viewer"] .nuFacOpen');
	await open1.click(); const s1 = await state();
	await p.click('#nuFacTable .nuFacCol[data-col=save]'); const s2 = await state();
	expect(s1 !== s0 && s2 !== s1 && !(await dis('#nuFacSave')), 'changes not made');
	await p.click('#nuFacUndo'); expect(await state() === s1, 'undo of a column is not one step');
	await p.click('#nuFacUndo'); expect(await state() === s0 && await dis('#nuFacUndo') && await dis('#nuFacSave'), 'undo to the start');
	await p.click('#nuFacRedo'); await p.keyboard.press('Control+y');
	expect(await state() === s2 && await dis('#nuFacRedo'), 'redo');
	await p.keyboard.press('Control+z'); expect(await state() === s1, 'Ctrl+Z');
	// a new change ends the redo list
	await open1.click(); expect(await dis('#nuFacRedo'), 'redo after a new change');
	await p.click('#nuFacUndo'); await p.click('#nuFacUndo'); expect(await state() === s0, 'back at the start');
	// Everyone is one step and gives every level its own rights back
	if (!(await dis('#nuFacEv'))) {
		await p.click('#nuFacEv'); expect(await state() !== s0, 'Everyone');
		await p.click('#nuFacUndo'); expect(await state() === s0 && !(await p.isChecked('#nuFacEv')) && await dis('#nuFacSave'), 'undo of Everyone');
	}
	// the data mode of a level alone is a change too; a filter that hides the level is cleared by Undo
	const dm = p.locator('#nuFacTable tbody tr:has(.nuFacOpen:checked) select').first();
	if (await dm.count()) {
		await dm.selectOption({index: 1}); expect(!(await dis('#nuFacSave')), 'Save stays off after a data mode');
		await p.fill('#nuFacSearch', 'zzz-none'); await p.click('#nuFacUndo');
		expect(await state() === s0 && await p.inputValue('#nuFacSearch') === '', 'undo behind a filter');
	}
	await p.click('#nuFormAccessDlg .btn-close'); await p.waitForSelector('#nuFormAccessDlg', {state: 'detached'});
	expect(rowsOf() === before, 'rights written without Save');
};

// Questions by keyboard: leave dialogue and confirm dialogue – Tab / arrows go round the buttons without the ×, a letter only selects,
// Enter presses; the ring shows from the start; Cancel is the default of a dangerous question
T.dialog_keys = async (s) => {
	const p = s.ga;
	const at = () => p.evaluate(() => (document.activeElement.textContent || '').trim());
	const key = async (k) => { await p.keyboard.press(k); return at(); };
	await open(p, 'index.php?p=user');
	await p.fill('#sus_name', 'e2e keys');
	const ask = async () => { await p.evaluate(() => nuLeaveGuard.ask('index.php?p=users')); await p.waitForSelector('#nuLeave.show'); await p.waitForTimeout(450); };
	await ask();
	expect(await at() === 'Save', 'start: ' + await at());
	expect(await p.evaluate(() => getComputedStyle(document.activeElement).outlineStyle) === 'solid', 'no ring at the start');
	const seq = []; for (const k of ['Tab', 'Tab', 'Tab', 'Shift+Tab', 'ArrowLeft', 'ArrowRight', 's', 'k', 'd']) seq.push(await key(k));
	expect(seq.join('|') === 'Keep editing|Discard changes and leave|Save|Discard changes and leave|Keep editing|Discard changes and leave|Save|Keep editing|Discard changes and leave', seq.join('|'));
	expect(await p.locator('#nuLeave.show').count() === 1, 'a letter alone decided');
	await key('Escape'); await p.waitForSelector('#nuLeave', {state: 'hidden'});
	expect(await p.inputValue('#sus_name') === 'e2e keys', 'Esc keeps the page');
	// without Save the default is Keep editing
	await p.evaluate(() => nuLeaveGuard.ask('index.php?p=users', {nosave: true})); await p.waitForSelector('#nuLeave.show'); await p.waitForTimeout(450);
	expect(await at() === 'Keep editing', 'default without Save: ' + await at());
	await key('Enter'); await p.waitForSelector('#nuLeave', {state: 'hidden'}); await p.waitForTimeout(200);
	// confirm dialogue
	const conf = async (cls) => { await p.evaluate((c) => { window.e2eOk = 0; nuConfirmAsk('Sure?', () => { window.e2eOk = 1; }, 'Delete', c); }, cls); await p.waitForSelector('#nuConfirm.show'); await p.waitForTimeout(450); };
	await conf('btn btn-danger');
	expect(await at() === 'Cancel', 'dangerous question: ' + await at());
	expect(await key('Tab') === 'Delete' && await key('Tab') === 'Cancel' && await key('d') === 'Delete', 'keys of the confirm dialogue');
	expect(await p.evaluate(() => window.e2eOk) === 0, 'letter confirmed');
	await key('Enter'); await p.waitForFunction(() => window.e2eOk === 1); await p.waitForSelector('#nuConfirm', {state: 'hidden'}); await p.waitForTimeout(200);
	await conf('btn btn-primary');
	expect(await at() === 'Delete', 'harmless question: OK is the default: ' + await at());
	await key('Escape'); await p.waitForSelector('#nuConfirm', {state: 'hidden'});
	await ask(); await key('d'); await Promise.all([p.waitForNavigation(), p.keyboard.press('Enter')]);
	expect(/p=users/.test(p.url()), 'Discard leaves: ' + p.url());
};

// Form rights on phones: cards with the table's own fields (By form / By right / Table) on the access level and in the form access dialogue
T.rights_cards_phone = async (s) => {
	if (!sql("SELECT COUNT(*) FROM zzzzsys_access WHERE zzzzsys_access_id = 'sample_editor'").startsWith('1')) { s.skip = 'no sample levels'; return; }
	const rowsOf = () => sql("SELECT GROUP_CONCAT(CONCAT_WS('|', slf_zzzzsys_form_id, slf_zzzzsys_access_id, slf_add_button, slf_save_button, slf_delete_button) ORDER BY zzzzsys_access_form_id) FROM zzzzsys_access_form WHERE slf_zzzzsys_access_id = 'sample_editor' OR slf_zzzzsys_form_id = 'samplecustomer'");
	const keep = path.join(os.tmpdir(), 'nunext-e2e-rc.sql');
	execSync('mysqldump ' + DB + ' zzzzsys_access_form > ' + keep);
	const p = await login(GA[0], GA[1], {viewport: {width: 360, height: 760}, hasTouch: true, isMobile: true});
	try {
		await open(p, 'index.php?p=accesslevel&id=sample_editor&tab=rights');
		const row = p.locator('.nu-rights tr[data-form="samplecustomer"]');
		expect(await p.evaluate(() => document.documentElement.scrollWidth) <= 360 && await p.locator('.nu-rights.nuRc').count() === 1, 'cards, nothing wider than the phone');
		expect(await row.locator('.nuRcR').first().isHidden() && /Save/.test(await row.locator('.nuRcSum').textContent()), 'closed card with a summary: ' + await row.locator('.nuRcSum').textContent());
		await row.locator('.nuRcOpen').click();
		const del = row.locator('input[data-col=delete]');
		expect(!(await del.isChecked()), 'sample_editor may not delete');
		// a finger anywhere on the tile counts: middle and lower right corner (touch screens give checkboxes a fixed small size)
		const tile = row.locator('td[data-rc=delete]'); await tile.scrollIntoViewIfNeeded();
		const bx = await tile.boundingBox(), tap = (x, y) => p.touchscreen.tap(bx.x + bx.width * x, bx.y + bx.height * y);
		await tap(.9, .85); expect(await del.isChecked(), 'tap in the corner of the tile');
		await tap(.5, .5); expect(!(await del.isChecked()), 'tap in the middle of the tile');
		await tap(.5, .5);
		expect(await del.isChecked() && /Delete.*changed/.test(await row.locator('.nuRcSum').textContent()), 'tile sets the right: ' + await row.locator('.nuRcSum').textContent());
		expect(await row.locator('select').first().isVisible() && await row.locator('.js-remove-row').isVisible(), 'lists and Remove in the open card');
		// remove and undo
		await row.locator('.js-remove-row').click(); expect(await row.evaluate((t) => t.classList.contains('nuRowRemoved')) && await row.locator('.js-remove-row').isVisible(), 'removed, undo reachable');
		await row.locator('.js-remove-row').click();
		// by right: all shown rows with one switch, filter respected
		await p.locator('.nuRcBar .nuSeg .btn').nth(1).click();
		await p.locator('.nuRcPickBtn').nth(2).click();   // Delete
		expect(await row.locator('.nuRcCur input').getAttribute('data-col') === 'delete' && (await row.locator('.nuRcCur input').boundingBox()).width > 40, 'switch of the chosen right');
		const n = await p.locator('.nu-rights tr[data-form]').count();
		expect(/1\/\d+/.test(await p.locator('.nuRcPickBtn.active').textContent()), 'count: ' + await p.locator('.nuRcPickBtn.active').textContent());
		await p.locator('.nuRcAll input').click();
		expect(await p.locator('.js-rights-body input[data-col=delete]:checked').count() === n, 'all shown');
		await p.locator('.nuRcAll input').click();
		await row.locator('.nuRcCur input').click();
		expect(await p.locator('.js-rights-body input[data-col=delete]:checked').count() === 1, 'only one again');
		await Promise.all([p.waitForNavigation(), p.click('.nuBtnSave')]);
		expect(sql("SELECT slf_delete_button FROM zzzzsys_access_form WHERE slf_zzzzsys_form_id = 'samplecustomer' AND slf_zzzzsys_access_id = 'sample_editor'") === '1', 'saved');
		expect(await p.locator('.nu-rights.nuRcBy').count() === 1, 'view remembered');
		// lists of the filter behind a button
		expect(await p.isHidden('.accFltSel[data-flt=dm]') && await p.isHidden('.accFltChip'), 'filters folded'); await p.click('.accPhBtn[data-acc-open="#accRightsFlt"]');
		expect(await p.isVisible('.accFltSel[data-flt=dm]') && await p.isVisible('.accFltChip'), 'the funnel opens the filters'); await p.click('.accPhBtn[data-acc-open="#accRightsFlt"]');
		// one row at the top: name, ⋮, Save; Clone / Delete / info in ⋮
		const hd = await p.evaluate(() => { const r = (q) => document.querySelector('.nuRecHead ' + q).getBoundingClientRect(); return [r('h1'), r('.nuPhMore'), r('.nuBtnSave')].map((x) => [Math.round(x.left), Math.round(x.top + x.height / 2)]); });
		expect(hd[0][0] < hd[1][0] && hd[1][0] < hd[2][0] && Math.max(...hd.map((x) => x[1])) - Math.min(...hd.map((x) => x[1])) < 5, 'head in one row: ' + JSON.stringify(hd));
		await p.click('.nuPhMore > button'); expect(await p.locator('.nuPhMore .dropdown-item:visible').count() === 3, 'entries of ⋮');
		await p.locator('.nuPhMore .dropdown-item').last().click(); await p.waitForSelector('.dropdown-menu.nuFormInfo.show');
		const ib = await p.locator('.dropdown-menu.nuFormInfo').boundingBox(); expect(ib.x >= 0 && ib.x + ib.width <= 360, 'info panel on the screen: ' + JSON.stringify(ib)); await p.keyboard.press('Escape');
		// a form just added opens its card
		await p.locator('.nuRcBar .nuSeg .btn').nth(0).click();
		const add = await p.evaluate(() => { const o = [...document.getElementById('addForm').options].find((x) => x.value && !x.disabled); const s2 = document.getElementById('addForm'); if (s2.tomselect) s2.tomselect.setValue(o.value); else { s2.value = o.value; s2.dispatchEvent(new Event('change')); } return o.value; });
		await p.waitForSelector('.nu-rights tr[data-form="' + add + '"].nuRcOn');
		await p.locator('.nuRcBar .nuSeg .btn').nth(2).click();
		expect(await p.isVisible('.nu-rights thead') && await p.locator('.nu-rights.nuRc').count() === 0 && await p.locator('.nuRcTile:visible').count() === 0, 'Table without the card buttons');
		// names stay at the left while the rights scroll, titles and the switch stay below the head while the page scrolls
		await p.setViewportSize({width: 360, height: 340});
		await p.evaluate(() => { document.querySelector('.nu-rights-wrap').scrollLeft = 200; window.scrollTo({top: 400, behavior: 'instant'}); }); await p.waitForTimeout(400);
		const tb = await p.evaluate(() => { const w = document.querySelector('.nu-rights-wrap').getBoundingClientRect(), td = document.querySelector('.js-rights-body tr[data-form] td').getBoundingClientRect(), b = document.querySelector('.nuRcBar').getBoundingClientRect(), th = document.querySelector('.nu-rights thead th').getBoundingClientRect(); return {name: td.left - w.left, bar: b.top, th: th.top - b.bottom, wt: w.top, y: scrollY, max: document.documentElement.scrollHeight - innerHeight, rows: document.querySelectorAll('.js-rights-body tr[data-form]:not([hidden])').length}; });
		expect(Math.abs(tb.name) < 2 && tb.wt < tb.bar && tb.bar > 50 && Math.abs(tb.th) < 3, 'sticky name / switch / titles: ' + JSON.stringify(tb)); await p.evaluate(() => window.scrollTo(0, 0)); await p.setViewportSize({width: 360, height: 760}); await p.locator('.nuRcBar .nuSeg .btn').nth(0).click();
		await p.evaluate(() => { nuLeaveGuard.leave(); });
		// the dialogue of a form: same cards, Open first, undo keeps them in step
		await open(p, 'index.php?p=form&f=samplecustomer');
		await p.evaluate(() => nuFormAccessOpen()); await p.waitForSelector('#nuFormAccessDlg.show'); await p.waitForTimeout(400);
		const lv = p.locator('#nuFacTable tr[data-level="sample_viewer"]'), sum = () => lv.locator('.nuRcSum').textContent();
		const s0 = await sum();
		await lv.locator('.nuRcOpen').click(); await lv.locator('.nuFacOpen').click();
		expect(/^No access/.test(await sum()), 'without Open: ' + await sum());
		await p.click('#nuFacUndo'); expect(await sum() === s0, 'undo: ' + await sum());
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
		// a computer keeps the table
		await open(s.ga, 'index.php?p=accesslevel&id=sample_editor&tab=rights');
		expect(await s.ga.isVisible('.nu-rights thead') && await s.ga.isHidden('.nuRcBar') && await s.ga.locator('.nuRcTile').first().isHidden(), 'desktop unchanged');
	} finally {
		await p.context().close();
		execSync('mysql ' + DB, {input: fs.readFileSync(keep)}); fs.unlinkSync(keep);
	}
	expect(rowsOf() !== '', 'restored');
};

T.subform_free_height = async (s) => {
	// auto / grid layouts: a sub-form at the end of its tab reaches down to the end of the window; phones show all rows, only the page scrolls
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'tktticket'") !== '1') { s.skip = 'ticket sample not installed'; return; }
	const id = sql('SELECT com_tkt_ticket_id FROM tkt_comment GROUP BY com_tkt_ticket_id ORDER BY COUNT(*) DESC, com_tkt_ticket_id LIMIT 1');
	const look = async (w, h) => {
		await p.setViewportSize({width: w, height: h});
		await open(p, 'index.php?p=form&f=tktticket&r=' + id);
		await p.click('.nuTab[data-nu-tab-id="tkt_tab_008"]');
		await p.waitForTimeout(500);
		return p.evaluate(() => { const b = document.getElementById('tic_conversationscrollDiv'), t = b.closest('.nuTabPane'); return {
			h: b.clientHeight, full: b.scrollHeight, bottom: Math.round(b.getBoundingClientRect().bottom), win: innerHeight,
			pane: t.scrollHeight - t.clientHeight, doc: document.documentElement.scrollHeight,
			end: Math.round(document.querySelector('main').getBoundingClientRect().bottom + scrollY)}; });
	};
	try {
		const d = await look(1280, 900);
		expect(d.full > d.h && d.h > 300 && d.bottom > d.win - 90 && d.bottom <= d.win, 'wide: down to the end of the window ' + JSON.stringify(d));
		expect(d.pane <= 0 && d.doc <= d.win + 1, 'wide: no second scroll bar ' + JSON.stringify(d));
		const own = await p.evaluate(async () => { nuSubformSetHeight('tic_conversation', 250); window.dispatchEvent(new Event('resize')); await new Promise((r) => setTimeout(r, 300));
			return document.getElementById('tic_conversationscrollDiv').clientHeight; });
		expect(own === 250, 'a height set by code stays: ' + own);
		const m = await look(390, 800);
		expect(m.full <= m.h + 1 && m.pane <= 0, 'phone: all rows, no inner scroll bar ' + JSON.stringify(m));
		s.result = JSON.stringify([d, m]);
	} finally { await p.setViewportSize({width: 1280, height: 900}); }
};

// Save without a connection: the entries stay, Try again saves; an answer lost on the way never makes a second record or row
T.save_offline = async (s) => {
	const p = s.ga; const errs0 = p.errors.length; const ctx = p.context();
	const n = (c) => +sql(`SELECT COUNT(*) FROM sample_customer WHERE cus_name = '${c}'`);
	const lose = async (times) => { let k = 0; await p.route(/p=formapi/, async (r) => {      // the server saves, its answer never arrives
		if (r.request().postDataJSON().action !== 'save' || k++ >= times) return r.continue();
		await r.fetch(); return r.abort('connectionreset'); }); };
	const fresh = async (name) => { await open(p, 'index.php?p=form&f=samplecustomer&r=-1'); await p.waitForTimeout(500); await p.fill('#cus_code', name.slice(-6)); await p.fill('#cus_name', name); };
	const box = '#nuNoConnection'; const btn = (i) => `.jconfirm-buttons button:nth-child(${i})`;
	const reloaded = () => p.waitForURL(/saved=1/, { timeout: 15000 });
	try {
		// offline: dialog, nothing saved, entries kept; still offline → again; back online → saved once
		await fresh('E2E NET A'); await ctx.setOffline(true);
		await p.click('#nuSaveButton'); await p.waitForSelector(box);
		expect(/not saved yet/.test(await p.textContent('.jconfirm')) && n('E2E NET A') === 0, 'dialog text');
		await p.click(btn(1)); await p.waitForTimeout(900); expect(await p.locator(box).count() === 1, 'no second dialog while still offline');
		await p.click(btn(2)); await p.waitForTimeout(500);
		expect(await p.inputValue('#cus_name') === 'E2E NET A' && await p.isEnabled('#nuSaveButton'), 'entries lost / Save disabled');
		await p.click('#nuSaveButton'); await p.waitForSelector(box);
		await ctx.setOffline(false); await p.waitForTimeout(300);
		expect(await p.locator(box + ' .nuNetBack').isVisible(), 'no hint that the connection is back');
		await Promise.all([reloaded(), p.click(btn(1))]); expect(n('E2E NET A') === 1, 'not saved after Try again: ' + n('E2E NET A'));
		// the server saved, the answer was lost: Try again opens that record, no second one
		await fresh('E2E NET B'); await lose(1);
		await p.click('#nuSaveButton'); await p.waitForSelector(box); expect(n('E2E NET B') === 1, 'the test did not save first');
		await Promise.all([reloaded(), p.click(btn(1))]); await p.unroute(/p=formapi/);
		expect(n('E2E NET B') === 1 && await p.inputValue('#cus_name') === 'E2E NET B', 'saved twice: ' + n('E2E NET B'));
		// the same, but changed before saving again: told, not saved twice; the button opens the saved record
		await fresh('E2E NET C'); await lose(1);
		await p.click('#nuSaveButton'); await p.waitForSelector(box); await p.click(btn(2)); await p.waitForTimeout(500);
		await p.fill('#cus_name', 'E2E NET C2'); await p.click('#nuSaveButton'); await p.waitForSelector('#nuSavedBefore');
		expect(n('E2E NET C') === 1 && n('E2E NET C2') === 0, 'changed content saved as a second record');
		await Promise.all([p.waitForNavigation(), p.click(btn(1))]); await p.unroute(/p=formapi/);
		expect(await p.inputValue('#cus_name') === 'E2E NET C', 'not at the saved record');
		// an existing record: lost answer, then again
		await p.waitForTimeout(500); await p.fill('#cus_name', 'E2E NET D'); await lose(1);
		await p.click('#nuSaveButton'); await p.waitForSelector(box);
		await Promise.all([reloaded(), p.click(btn(1))]); await p.unroute(/p=formapi/); expect(n('E2E NET D') === 1, 'existing record');
		// a gateway error counts as no connection; a real refusal still shows its own message
		await p.waitForTimeout(500); await p.fill('#cus_name', 'E2E NET E'); await p.route(/p=formapi/, r => r.fulfill({ status: 502, contentType: 'text/html', body: '<h1>Bad gateway</h1>' }));
		await p.click('#nuSaveButton'); await p.waitForSelector(box); await p.unroute(/p=formapi/); await p.click(btn(2)); await p.waitForTimeout(500);
		await p.fill('#cus_name', ''); await p.click('#nuSaveButton'); await p.waitForSelector('#nuMessageDiv'); expect(await p.locator(box).count() === 0, 'refusal shown as no connection');
		// delete without a connection says so
		await p.evaluate(() => nuMessageRemove()); await ctx.setOffline(true);
		await p.evaluate(() => nuDeleteAction()); await p.waitForTimeout(400);
		await p.locator('.modal.show .btn-danger, .jconfirm .btn-red').first().click(); await p.waitForSelector('#nuMessageDiv');
		expect(/No connection/.test(await p.textContent('#nuMessageDiv')) && n('E2E NET D') === 1, 'delete without a connection');
	} finally {
		await ctx.setOffline(false); await p.unroute(/p=formapi/).catch(() => {});
		await p.evaluate(() => { nuNext.edited = false; }).catch(() => {});
		sql("DELETE FROM sample_customer WHERE cus_name LIKE 'E2E NET%'");
		p.errors.splice(errs0, p.errors.length, ...p.errors.slice(errs0).filter(e => !/Failed to load|ERR_INTERNET|ERR_CONNECTION|502|fetch/i.test(e)));
	}
	expect(p.errors.length === errs0, p.errors.slice(errs0, errs0 + 2).join(' | '));
};

T.breadcrumb_index_as_forte = async (s) => {
	// nuGetBreadcrumb(n) counts as nuBuilder Forte: a record that was not opened from its list has no breadcrumb for that list, so (0) in a
	// popup and (1) on a page open the record again; opened from the list the same number leads to the list; a form opened by its code keeps
	// its trail; nuOnBeforeGetBreadcrumb returning false stops the call
	const p = s.ga;
	const id = sql('SELECT sample_product_id FROM sample_product ORDER BY 1 LIMIT 1');
	const code = sql("SELECT sfo_code FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleproduct'");
	const rec = (u) => new URL(u, 'http://x/').searchParams.get('r') === id;
	const call = async (f, n) => { await Promise.all([f.waitForNavigation(), f.evaluate((n) => { if (n === null) nuGetBreadcrumb(); else nuGetBreadcrumb(n); }, n)]); await p.waitForTimeout(700); };
	for (const by of ['sampleproduct', code]) {
		await open(p, 'index.php?p=form&f=sampleorder');
		await p.evaluate(([f, r]) => nuPopup(f, r, ''), [by, id]);
		let fr = null;
		for (let i = 0; i < 40 && !(fr = p.frames().find((x) => /iframe=1/.test(x.url()) && rec(x.url()))); i++) await p.waitForTimeout(150);
		expect(!!fr, 'popup of ' + by);
		await fr.waitForFunction(() => window.nuNext && typeof nuGetBreadcrumb === 'function');
		expect(await fr.evaluate(() => nuFORM.breadcrumbs.length) === 1, 'popup (' + by + '): one breadcrumb, the record');
		for (const n of [0, null]) { await call(fr, n); expect(rec(fr.url()), 'popup (' + by + '), breadcrumb ' + n + ' left the record: ' + fr.url()); }
	}
	await open(p, 'index.php?p=form&f=sampleproduct&r=' + encodeURIComponent(id));
	// the numbers fit together: nuFORM.breadcrumbs, nuGetBreadcrumb(n) and the n of the hook on a click (the list is shown, not counted)
	const num = () => p.evaluate(() => { const at = (el) => { let got; window.nuOnBeforeGetBreadcrumb = (n) => { got = n; return false; }; el.click(); window.nuOnBeforeGetBreadcrumb = null; return got; };
		const a = [...document.querySelectorAll('a.nuBreadcrumb')]; return { shown: nuNext.breadcrumbs.length, code: nuFORM.breadcrumbs.length, last: nuFORM.breadcrumbs.slice(-1)[0].record_id, clicks: a.map(at) }; });
	const direct = await num();
	expect(direct.shown === direct.code + 1 && String(direct.last) === id && direct.clicks[0] === 0, 'opened directly: ' + JSON.stringify(direct));
	await call(p, 1);
	expect(rec(p.url()), 'opened directly, breadcrumb 1 left the record: ' + p.url());
	await open(p, 'index.php?p=form&f=sampleproduct');
	await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#nuRECORD tr.nuBrowseRow .nuCell').click())]);
	await p.waitForTimeout(500);
	const listed = await num();
	expect(listed.shown === listed.code && listed.clicks[1] === 1, 'opened from the list: ' + JSON.stringify(listed));
	await call(p, listed.code - 2);
	expect(!/[?&]r=/.test(p.url()) && /f=sampleproduct/.test(p.url()), 'opened from the list, breadcrumb 1 is the list: ' + p.url());
	await open(p, 'index.php?p=form&f=sampleorder');
	await Promise.all([p.waitForNavigation(), p.evaluate(([f, r]) => nuForm(f, r, '', '', ''), [code, id])]);
	const crumbs = () => p.evaluate(() => nuNext.breadcrumbs.map((b) => b.url).join('|'));
	await p.waitForTimeout(500);
	const was = await crumbs();
	await call(p, null);
	expect(/sampleorder/.test(was) && await crumbs() === was, 'opened by code: the trail is lost: ' + was + ' → ' + await crumbs());
	const at = p.url();
	await p.evaluate(() => { window.nuOnBeforeGetBreadcrumb = (n) => { window.e2eBc = n; return false; }; nuGetBreadcrumb(0); });
	await p.waitForTimeout(700);
	expect(p.url() === at && await p.evaluate(() => window.e2eBc) === 0, 'nuOnBeforeGetBreadcrumb returning false did not stop it');
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// somebody deletes the record while it is open: the save is refused (nothing could be written), Clone keeps the entries as a new record;
// an address with an ID that does not exist says so – not on a form with sub-forms, which is opened that way on purpose
T.save_deleted_record = async (s) => {
	const p = s.ga, one = (q) => sql(q);
	sql("INSERT INTO sample_product (sample_product_id, pro_code, pro_name) VALUES ('e2e_gone', 'E2EGONE', 'to be deleted')");
	try {
		await open(p, 'index.php?p=form&f=sampleproduct&r=e2e_gone');
		expect(await p.locator('#nuNoSuchRecord').count() === 0, 'notice on an existing record');
		await p.fill('#pro_name', 'typed meanwhile');
		sql("DELETE FROM sample_product WHERE sample_product_id = 'e2e_gone'");
		await p.click('#nuSaveButton'); await p.waitForTimeout(1200);
		const txt = await p.evaluate(() => document.body.innerText);
		expect(/deleted in the meantime/.test(txt) && await p.inputValue('#pro_name') === 'typed meanwhile', 'the save looked successful');
		await p.evaluate(() => document.querySelectorAll('.jconfirm-buttons button').forEach(b => b.click())); await p.waitForTimeout(500);
		await p.evaluate(() => nuCloneAction()); await p.waitForTimeout(700);
		await p.fill('#pro_code', 'E2ECLONE'); await p.click('#nuSaveButton'); await p.waitForLoadState('networkidle'); await p.waitForTimeout(900);
		expect(one("SELECT pro_name FROM sample_product WHERE pro_code = 'E2ECLONE'") === 'typed meanwhile', 'Clone did not keep the entries');
		await open(p, 'index.php?p=form&f=sampleproduct&r=e2e_gone');
		expect(await p.locator('#nuNoSuchRecord').isVisible(), 'no notice for an ID without a record');
		await open(p, 'index.php?p=form&f=sampleorder&r=e2e_none');
		expect(await p.locator('#nuNoSuchRecord').count() === 0, 'notice on a form with sub-forms');
	} finally {
		sql("DELETE FROM sample_product WHERE sample_product_id = 'e2e_gone' OR pro_code LIKE 'E2E%'");
	}
};

// One save at a time: a second Save while the first is under way adds no second record; the form takes no input meanwhile, so nothing
// typed then gets lost; after a refusal or a lost connection it can be edited again, and Save & Close asked for meanwhile still counts
T.save_one_at_a_time = async (s) => {
	const p = s.ga; const errs0 = p.errors.length; const ctx = p.context();
	const n = (c) => +sql(`SELECT COUNT(*) FROM sample_customer WHERE cus_name LIKE '${c}%'`);
	const was = sql("SELECT sob_all_validate FROM zzzzsys_object WHERE sob_all_id = 'cus_code' AND sob_all_zzzzsys_form_id = 'samplecustomer'");
	let sent = 0;
	const fresh = async (name) => { await open(p, 'index.php?p=form&f=samplecustomer&r=-1'); await p.waitForTimeout(500); sent = 0; await p.fill('#cus_code', 'E2E1'); await p.fill('#cus_name', name); };
	try {
		sql("UPDATE zzzzsys_object SET sob_all_validate = '1' WHERE sob_all_id = 'cus_code' AND sob_all_zzzzsys_form_id = 'samplecustomer'");     // not unique: a second save would add a record
		await p.route(/p=formapi/, async (r) => {
			if (r.request().postDataJSON().action !== 'save') return r.continue();
			sent++; const a = await r.fetch(); await new Promise((x) => setTimeout(x, 1500)); return r.fulfill({ response: a });
		});
		await fresh('E2E ONE A'); await p.focus('#cus_name');
		await p.keyboard.press('Control+Shift+S'); await p.waitForTimeout(150); await p.keyboard.press('Control+Shift+S'); await p.evaluate(() => nuSaveAction());
		await p.keyboard.type('LOST'); await p.waitForTimeout(500);
		expect(await p.isVisible('#nuSavingNote') && await p.evaluate(() => document.getElementById('nuEditForm').inert) && await p.isDisabled('#nuSaveButton'), 'the form takes input while it saves');
		expect(await p.inputValue('#cus_name') === 'E2E ONE A', 'typed into a form that saves: ' + await p.inputValue('#cus_name'));
		await p.waitForURL(/saved=1/); await p.waitForTimeout(600);
		expect(sent === 1 && n('E2E ONE A') === 1, 'requests ' + sent + ', records ' + n('E2E ONE A'));
		expect(!await p.evaluate(() => document.getElementById('nuEditForm').inert), 'locked after the save');
		// the field's own change counts for the save that leaves it (the value is taken over when the field loses the focus)
		await p.evaluate(() => { document.getElementById('cus_name').addEventListener('change', () => { nuSetValue('cus_notes', 'set by change'); }); });
		await p.fill('#cus_name', ''); await p.type('#cus_name', 'E2E ONE B'); await Promise.all([p.waitForNavigation(), p.evaluate(() => nuSaveAction())]); await p.waitForTimeout(600);
		expect(sql("SELECT cus_notes FROM sample_customer WHERE cus_name = 'E2E ONE B'") === 'set by change', 'change of the focused field came after the save');
		// refused: editable again, the focus is back
		await p.fill('#cus_name', ''); await p.evaluate(() => nuSaveAction()); await p.waitForSelector('#nuMessageDiv');
		expect(await p.evaluate(() => !document.getElementById('nuEditForm').inert && !nuNext.saving) && await p.isEnabled('#nuSaveButton') && await p.locator('#nuSavingNote').count() === 0, 'locked after a refusal');
		await p.evaluate(() => { nuMessageRemove(); nuNext.edited = false; });
		// Save, then Save & Close while it runs: saved once, then closed
		await open(p, 'index.php?p=form&f=samplecustomer'); await fresh('E2E ONE C');
		await p.evaluate(() => { nuSaveAction(); nuSaveAction(true); }); await p.waitForURL((u) => !/[?&]r=/.test(u.search), { timeout: 15000 });
		expect(sent === 1 && n('E2E ONE C') === 1, 'Save & Close while saving: ' + sent + ' / ' + n('E2E ONE C'));
	} finally {
		await p.unroute(/p=formapi/).catch(() => {});
		await p.evaluate(() => { nuNext.edited = false; }).catch(() => {});
		sql("DELETE FROM sample_customer WHERE cus_name LIKE 'E2E ONE%'");
		sql(`UPDATE zzzzsys_object SET sob_all_validate = '${was}' WHERE sob_all_id = 'cus_code' AND sob_all_zzzzsys_form_id = 'samplecustomer'`);
	}
	expect(p.errors.length === errs0, p.errors.slice(errs0, errs0 + 2).join(' | '));
};

// Simultaneous work: the access level page changes only the mode, two administrators on the same rules / role, a record changed while Before Delete or Before Save runs
T.meanwhile_rights = async (s) => {
	const p = s.ga, F = 'samplecustomer', ob = "noa_object_id = 'sample_customer_o4'", post = (u, o) => p.evaluate(async ([u, o]) => {
		const fd = new FormData(); fd.append('_csrf', document.querySelector('input[name=_csrf]').value); for (const k in o) fd.append(k, o[k]);
		const r = await fetch(u, {method: 'POST', body: fd}); return r.text();
	}, [u, o]);
	const acc = sql(`SELECT sob_all_access FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_customer_o4'`);
	const bj = sql("SELECT COALESCE(sbr_json, '') FROM zzzzsys_browse WHERE zzzzsys_browse_id = 'sample_customer_b3'");
	const clean = () => sql(`DELETE FROM zzzzsys_nunext_object_access WHERE noa_form_id = '${F}'; DELETE FROM zzzzsys_nunext_admin_role WHERE code LIKE 'e2e_mw%'`);
	clean();
	try {
		sql(`INSERT INTO zzzzsys_nunext_object_access (zzzzsys_nunext_object_access_id, noa_object_id, noa_form_id, noa_subject_type, noa_subject, noa_mode, noa_mask, noa_condition, noa_note)
			VALUES ('e2emw1', 'sample_customer_o4', '${F}', 'access', 'sample_editor', 'mask', 'first:3', 'SELECT 1', 'why')`);
		const rule = () => sql(`SELECT CONCAT_WS('|', noa_mode, noa_mask, noa_condition, noa_note) FROM zzzzsys_nunext_object_access WHERE ${ob} AND noa_subject_type = 'access'`).trim();
		const level = 'index.php?p=dataaccess&f=' + F + '&tab=level&lvl=sample_editor';
		await open(p, level);
		await p.selectOption('#daLevelForm select[name="lf[sample_customer_o3]"]', 'ro');
		await Promise.all([p.waitForNavigation(), p.click('#daSaveLevel')]);
		expect(rule() === 'mask|first:3|SELECT 1|why', 'untouched rule keeps everything: ' + rule());
		await p.selectOption('#daLevelForm select[name="lf[sample_customer_o4]"]', 'prot');
		await Promise.all([p.waitForNavigation(), p.click('#daSaveLevel')]);
		expect(rule() === 'prot|first:3|SELECT 1|why', 'changed mode keeps mask, condition and note: ' + rule());
		// somebody else changes the rule while the page is open: one not touched here stays, one touched here is named
		sql(`UPDATE zzzzsys_nunext_object_access SET noa_mode = 'wh' WHERE ${ob}`);
		await p.selectOption('#daLevelForm select[name="lf[sample_customer_o3]"]', 'hide');
		await Promise.all([p.waitForNavigation(), p.click('#daSaveLevel')]);
		expect(/^wh/.test(rule()) && await p.locator('.alert-warning').count() === 0, 'not overwritten: ' + rule());
		sql(`UPDATE zzzzsys_nunext_object_access SET noa_mode = 'ro' WHERE ${ob}`);
		await p.selectOption('#daLevelForm select[name="lf[sample_customer_o4]"]', 'edit');
		await Promise.all([p.waitForNavigation(), p.click('#daSaveLevel')]);
		expect(/^ro/.test(rule()) && /cus_phone/.test(await p.textContent('.alert-warning')), 'conflict named');
		// Fields tab: the same, and "Everyone" by mistake does not lose the subject
		await open(p, 'index.php?p=dataaccess&f=' + F);
		const row = '#da_o_sample_customer_o4 tr.daRule ';
		await p.selectOption(row + 'select.daType', 'default'); await p.selectOption(row + 'select.daType', 'access');
		expect(await p.inputValue(row + '.daSubject') === 'sample_editor', 'subject is back');
		await p.selectOption(row + 'select.daMode', 'prot');
		sql(`UPDATE zzzzsys_nunext_object_access SET noa_mode = 'wh' WHERE ${ob}`);
		await Promise.all([p.waitForNavigation(), p.click('#daSaveFields')]);
		expect(/^wh/.test(rule()) && /cus_phone/.test(await p.textContent('.alert-warning')), 'fields: conflict named');
		await Promise.all([p.waitForNavigation(), p.click('#daSaveFields')]);
		expect(rule() === 'wh|first:3|SELECT 1|why', 'saved unchanged: ' + rule());

		// a role two administrators have open
		sql("INSERT INTO zzzzsys_nunext_admin_role (zzzzsys_nunext_admin_role_id, code, name, description, rights, sort_order, updated_at, updated_by) VALUES ('e2emwr', 'e2e_mw', 'Mw', '', '{}', 900, '2026-01-01 00:00:00', 'x')");
		await open(p, 'index.php?p=adminroles&id=e2emwr');
		sql("UPDATE zzzzsys_nunext_admin_role SET description = 'theirs', updated_by = 'other_admin' WHERE zzzzsys_nunext_admin_role_id = 'e2emwr'");
		await p.fill('#name', 'Mine');
		const save = () => Promise.all([p.waitForNavigation(), p.click('#admForm [data-nu-save], .nuBtnSave[form="admForm"]')]);
		await save();
		const desc = () => sql("SELECT CONCAT(name, '|', description) FROM zzzzsys_nunext_admin_role WHERE zzzzsys_nunext_admin_role_id = 'e2emwr'").trim();
		expect(desc() === 'Mw|theirs' && /other_admin/.test(await p.textContent('.alert-danger')) && await p.inputValue('#name') === 'Mine', 'role not overwritten, entries kept: ' + desc());
		await save();
		expect(desc() === 'Mine|', 'second save on purpose: ' + desc());

		// a user who may not get the role: nothing of the page is saved
		const ben = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'").trim(), pos = () => sql(`SELECT COALESCE(sus_position, '') FROM zzzzsys_user WHERE zzzzsys_user_id = '${ben}'`).trim(), was = pos();
		await open(p, 'index.php?p=user&id=' + ben);
		await p.evaluate(() => { const r = document.getElementById('admin_role'), o = new Option('gone', 'gone_role'); r.add(o); r.value = 'gone_role'; if (r.tomselect) { r.tomselect.sync(); r.tomselect.setValue('gone_role'); } const x = document.getElementById('sus_position'); if (x) x.value = 'E2E changed'; });
		await Promise.all([p.waitForNavigation(), p.evaluate(() => document.getElementById('admin_role').form.requestSubmit())]);
		expect(pos() === was && await p.locator('#admin_role.is-invalid').count() === 1, 'role refused before anything is saved: ' + pos());

		// deleting: somebody saves the record while Before Delete runs
		sql("DELETE FROM sample_customer WHERE sample_customer_id LIKE 'e2emw%'; INSERT INTO sample_customer (sample_customer_id, cus_code, cus_name) VALUES ('e2emw1', 'E2EMW1', 'one'), ('e2emw2', 'E2EMW2', 'two')");
		const hook = (ev, code) => sql(`DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = '${F}_${ev}'; INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_php) VALUES ('${F}_${ev}', '${F}_${ev}', 'e2e', "${code}")`);
		const del = () => p.evaluate(async (F) => (await fetch('index.php?p=formapi', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': nuNext.csrf},
			body: JSON.stringify({action: 'delete', form_id: F, record_id: nuNext.recordId || nuNext.record_id || new URL(location.href).searchParams.get('r'), cc_h: nuNext.cc.h})})).json(), F);
		hook('BD', 'sleep(2);');
		await open(p, `index.php?p=form&f=${F}&r=e2emw1`);
		const running = del(); await p.waitForTimeout(900);
		sql("UPDATE sample_customer SET cus_notes = 'new work' WHERE sample_customer_id = 'e2emw1'");
		const r1 = await running;
		expect(r1.ok === false && r1.conflict && r1.conflict.delete && sql("SELECT COUNT(*) FROM sample_customer WHERE sample_customer_id = 'e2emw1'").trim() === '1', 'changed while Before Delete ran: ' + JSON.stringify(r1).slice(0, 300));
		hook('BD', "nuRunQuery(\\\"UPDATE sample_customer SET cus_notes = 'by the code' WHERE sample_customer_id = '#RECORD_ID#'\\\");");
		await open(p, `index.php?p=form&f=${F}&r=e2emw2`);
		const r2 = await del();
		expect(r2.ok === true && sql("SELECT COUNT(*) FROM sample_customer WHERE sample_customer_id = 'e2emw2'").trim() === '0', 'the form\'s own change is no conflict: ' + JSON.stringify(r2).slice(0, 300));
	} finally {
		clean();
		sql(`DELETE FROM sample_customer WHERE sample_customer_id LIKE 'e2emw%'; DELETE FROM zzzzsys_php WHERE zzzzsys_php_id IN ('${F}_BD', '${F}_BS'); UPDATE zzzzsys_object SET sob_all_access = '${acc}' WHERE zzzzsys_object_id = 'sample_customer_o4'`);
		sql(`UPDATE zzzzsys_browse SET sbr_json = ${bj === '' ? 'NULL' : `'${bj}'`} WHERE zzzzsys_browse_id = 'sample_customer_b3'`);
	}
};

// A value is never replaced without a word: a calculation that fails keeps the stored one, a late answer does not touch a later choice, a rich
// text in a sub-form row is saved, rows that could not be read are not an empty list, a save waits for the file that is still being read
T.values_kept = async (s) => {
	const p = s.ga, O = 'sample_ord_1', url = 'index.php?p=form&f=sampleorder&r=' + O;
	const one = (q) => sql(q).trim();
	if (one(`SELECT COUNT(*) FROM sample_order WHERE sample_order_id = '${O}'`) !== '1') { s.skip = 'sample order missing'; return; }
	const keep = path.join(os.tmpdir(), 'nunext-e2e-vk-' + process.pid + '.sql');
	execSync('mysqldump ' + DB + ' sample_order sample_order_item zzzzsys_form zzzzsys_object > ' + keep);
	try {
		// 1. a calculation that fails: stored value, error at the field, nothing saved for it; it works again when the formula does
		sql('ALTER TABLE sample_order ADD COLUMN ord_qty_total decimal(15,2)');
		sql(`UPDATE sample_order SET ord_qty_total = 42 WHERE sample_order_id = '${O}'`);
		sql("UPDATE zzzzsys_object SET sob_calc_formula = 'e2eMissingFn(1)' WHERE zzzzsys_object_id = 'sample_order_o6'");
		await open(p, url);
		const c = await p.evaluate(() => { const e = document.getElementById('ord_qty_total'); return [parseFloat(e.value), e.classList.contains('nuCalcError'), e.getAttribute('aria-invalid'), /e2eMissingFn/.test(e.title)]; });
		expect(JSON.stringify(c) === '[42,true,"true",true]', 'failed calculation: ' + JSON.stringify(c));
		await setField(p, '#ord_note', 'e2e calc'); await save(p);
		expect(parseFloat(one(`SELECT ord_qty_total FROM sample_order WHERE sample_order_id = '${O}'`)) === 42, 'a failed calculation was saved');
		expect(one(`SELECT ord_note FROM sample_order WHERE sample_order_id = '${O}'`) === 'e2e calc', 'the other field was not saved');
		sql("UPDATE zzzzsys_object SET sob_calc_formula = 'nuTotal(''sample_items.ori_qty'')' WHERE zzzzsys_object_id = 'sample_order_o6'");
		// 2. the rows cannot be read: message, no total, the stored total stays
		const sfSql = sql("SELECT COALESCE(sfo_browse_sql, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorderitem'");
		sql("UPDATE zzzzsys_form SET sfo_browse_sql = 'SELECT * FROM e2e_no_table' WHERE zzzzsys_form_id = 'sampleorderitem'");
		await open(p, url);
		expect(await p.locator('#sample_items .nuSfFailed .nuSfRetry').isVisible(), 'no message about the unread rows');
		expect(await p.evaluate(() => parseFloat(document.getElementById('ord_qty_total').value)) === 42, 'a total of rows that were not read');
		sql("UPDATE zzzzsys_form SET sfo_browse_sql = '" + sfSql.trim().replace(/'/g, "''") + "' WHERE zzzzsys_form_id = 'sampleorderitem'");
		await Promise.all([p.waitForNavigation(), p.click('.nuSfRetry')]);
		expect(await p.locator('.nuSfFailed').count() === 0 && await p.evaluate(() => !document.getElementById('ord_qty_total').classList.contains('nuCalcError')), 'after Try again');
		// 3. row numbers from 1000 on
		const nr = await p.evaluate(() => {
			const row = document.createElement('div'); row.id = 'sample_items1000'; row.setAttribute('data-nu-row', '1000'); row.setAttribute('data-nu-subform', 'sample_items');
			const inp = document.createElement('input'); inp.id = 'sample_items1000x'; inp.setAttribute('data-nu-prefix', 'sample_items1000'); row.appendChild(inp); document.body.appendChild(row);
			const r = window.nuSubformRowNumber('sample_items1000x'); inp.focus(); const cur = window.nuCurrentRow(); row.remove(); return [r, cur];
		});
		expect(nr.join() === '1000,1000', 'row 1000: ' + nr);
		// 4. lookup: the later choice stays when the earlier answer arrives last; a cleared one stays empty
		const codes = one("SELECT cus_code FROM sample_customer WHERE cus_code <> '' ORDER BY cus_code LIMIT 2").split(/\s+/);
		await p.route(/p=formapi/, async (r) => { const d = r.request().postData() || ''; if (d.includes(codes[0]) && /lookup/i.test(d)) await new Promise(x => setTimeout(x, 900)); await r.continue(); });
		const type = (a, b) => p.evaluate(([x, y]) => { const e = document.getElementById('ord_sample_customer_idcode'); e.value = x; $(e).trigger('change'); setTimeout(() => { e.value = y; $(e).trigger('change'); }, 80); }, [a, b]);
		await type(codes[0], codes[1]); await p.waitForTimeout(1700);
		expect(await p.inputValue('#ord_sample_customer_idcode') === codes[1], 'the late answer replaced the later choice');
		expect(await p.inputValue('#ord_sample_customer_id') === one(`SELECT sample_customer_id FROM sample_customer WHERE cus_code = '${codes[1]}'`), 'key of the later choice');
		await type(codes[0], ''); await p.waitForTimeout(1700);
		expect(await p.inputValue('#ord_sample_customer_idcode') === '' && await p.inputValue('#ord_sample_customer_id') === '', 'the late answer filled a cleared lookup');
		await p.unroute(/p=formapi/);
		await type('', codes[0]); await p.waitForTimeout(900);
		expect(await p.inputValue('#ord_sample_customer_id') !== '', 'a lookup still works');
		// 5. rich text in a sub-form: an existing and a new row
		sql('ALTER TABLE sample_order_item ADD COLUMN ori_e2e longtext');
		const tab = one("SELECT sob_all_zzzzsys_tab_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'sampleorderitem' LIMIT 1");
		sql(`INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_zzzzsys_tab_id, sob_all_table, sob_all_type, sob_all_id, sob_all_label, sob_all_order, sob_all_width, sob_all_height, sob_all_access)
			VALUES ('e2e_sfed', 'sampleorderitem', '${tab}', 'sample_order_item', 'editor', 'ori_e2e', 'Ed', 90, 300, 80, '0')`);
		const n0 = +one(`SELECT COUNT(*) FROM sample_order_item WHERE ori_sample_order_id = '${O}'`);
		await open(p, url);
		const pad = (n) => String(n).padStart(3, '0');
		const write = (id, html) => p.evaluate(async ([i, h]) => {
			for (let k = 0; k < 60 && window.tinymce && !(tinymce.get(i + '_container') && tinymce.get(i + '_container').initialized); k++) await new Promise(r => setTimeout(r, 100));
			const ed = window.tinymce && tinymce.get(i + '_container'), ta = document.getElementById(i);
			if (ed) { ed.setContent(h); ed.fire('change'); } else { ta.value = h; $(ta).trigger('input').trigger('change'); }
		}, [id, html]);
		await write('sample_items000ori_e2e', '<p>e2e old row</p>');
		await write('sample_items' + pad(n0) + 'ori_e2e', '<p>e2e new row</p>');
		await p.evaluate((n) => { const e = document.getElementById('sample_items' + n + 'ori_qty'); e.value = '2'; $(e).trigger('change'); }, pad(n0));
		expect(await p.locator('#sample_items' + pad(n0 + 1)).count() === 1, 'no next blank row after the rich text');
		await save(p);
		expect(one("SELECT COUNT(*) FROM sample_order_item WHERE ori_e2e LIKE '%e2e old row%'") === '1' && one("SELECT COUNT(*) FROM sample_order_item WHERE ori_e2e LIKE '%e2e new row%'") === '1', 'rich text of the sub-form rows not saved');
		// 6. files in a field: the last one chosen counts, too large is said before reading, a save waits
		const all = one('SELECT sample_all_id FROM sample_all ORDER BY sample_all_id LIMIT 1');
		await open(p, 'index.php?p=form&f=sampleall&r=' + all);
		const f = await p.evaluate(async () => {
			const Real = window.FileReader, q = {}; let reads = 0;
			window.FileReader = function () { const r = new Real(), me = { readAsDataURL(x) { reads++; r.onload = () => { me.result = r.result; q[x.name] = () => me.onload(); }; r.readAsDataURL(x); } }; return me; };
			const i = document.querySelector('.nuFileInput'), data = document.getElementById(i.id.replace(/_file$/, ''));
			const pick = (n, size) => { const d = new DataTransfer(); d.items.add(new File([new Uint8Array(size || 3)], n, { type: 'text/plain' })); i.files = d.files; window.nuChangeFile({ target: i }); };
			const name = () => { try { return JSON.parse(data.value).name; } catch (e) { return ''; } };
			pick('first.txt'); pick('second.txt'); await new Promise(r => setTimeout(r, 200));
			q['second.txt'](); q['first.txt'](); const a = name();
			const before = reads; pick('big.bin', 400 * 1024); const b = [reads - before, name()]; $('#nuMessageDiv').remove();
			pick('third.txt'); await new Promise(r => setTimeout(r, 200)); document.querySelector('.nuFileRemove').click(); q['third.txt'](); const c2 = name();
			window.FileReader = Real; return [a, ...b, c2];
		});
		expect(JSON.stringify(f) === '["second.txt",0,"second.txt",""]', 'files in a field: ' + JSON.stringify(f));
		await p.evaluate(() => { const i = document.querySelector('.nuFileInput'), d = new DataTransfer(); d.items.add(new File(['e2e waits'], 'waits.txt', { type: 'text/plain' })); i.files = d.files; window.nuChangeFile({ target: i }); });
		await save(p);
		const fld = await p.evaluate(() => document.querySelector('.nuFileInput').id.replace(/_file$/, ''));
		expect(/waits\.txt/.test(one(`SELECT ${fld} FROM sample_all WHERE sample_all_id = '${all}'`)), 'the save did not wait for the file');
	} finally {
		sql("DELETE FROM zzzzsys_object WHERE zzzzsys_object_id = 'e2e_sfed'");
		execSync('mysql ' + DB + ' < ' + keep);
		fs.unlinkSync(keep);
	}
};

// Two at once and half-done work on the server: webhooks, recycle bin, draft publishing, hooks, project import, pages, plugins (dev/tests/php/halfdone.php)
T.half_done_server = async (s) => {
	if (!SITE) { s.skip = 'needs SITE'; return; }
	const r = require('child_process').spawnSync('php', [path.join(__dirname, 'php', 'halfdone.php'), SITE]);
	expect(/^ok \d+/m.test(r.stdout.toString()), r.stdout.toString().slice(-1500) + r.stderr.toString().slice(-800));
	s.result = r.stdout.toString().trim();
};

T.object_grid_late_save = async (s) => {
	// typed while the save is running: stays and counts as changed; hidden selected rows are named; no half numbers; too many changes are refused as a whole
	const p = s.ga, re = /[?&]p=builderapi/;
	sql("DELETE FROM zzzzsys_nunext_form_draft WHERE form_id = 'sampleorder'");
	try {
		await open(p, 'index.php?p=objectgrid&f=sampleorder');
		await p.waitForSelector('#ogTable tbody tr[data-id]');
		const nid = await p.$$eval('#ogTable [data-og-f=sob_all_id]', (e) => e.find((x) => x.value === 'ord_note').closest('tr').getAttribute('data-id'));
		const cell = (f) => p.locator('#ogTable tbody tr[data-id="' + nid + '"] [data-og-f=' + f + ']');
		const count = () => p.$eval('#ogCount', (e) => e.textContent);
		const was = await cell('sob_all_width').inputValue();
		// numbers
		for (const v of ['4.9', '2e2', '12345678']) {
			await cell('sob_all_width').fill(v); await cell('sob_all_width').press('Tab');
			expect(await cell('sob_all_width').inputValue() === was && await count() === '0' && await p.locator('#ogMsg.text-danger').count() === 1, v + ' taken: ' + await cell('sob_all_width').inputValue());
		}
		// selected rows outside the filter
		await p.locator('#ogTable tbody tr .ogSel').nth(0).check(); await p.locator('#ogTable tbody tr .ogSel').nth(1).check();
		await p.fill('#ogSearch', 'ord_note'); await p.waitForTimeout(200);
		const txt = await p.textContent('#ogSelN');
		expect(/\(\d+ hidden by the filter\)/.test(txt), 'hidden rows named: ' + txt);
		await p.click('#ogBulkClear'); await p.fill('#ogSearch', ''); await p.waitForTimeout(200);
		// a late answer
		let sent = 0;
		await p.route(re, async (r) => { const a = await r.fetch(); if (/objects\.batch/.test(r.request().postData() || '')) { sent++; await new Promise((ok) => setTimeout(ok, 1200)); } await r.fulfill({response: a}); });
		await cell('sob_all_width').fill('120'); await cell('sob_all_width').press('Tab');
		await p.click('#ogSave');
		for (let i = 0; i < 60 && !sent; i++) await p.waitForTimeout(50);
		await cell('sob_all_width').fill('150'); await cell('sob_all_width').press('Tab');
		await cell('sob_all_label').fill('Typed meanwhile'); await cell('sob_all_label').press('Tab');
		await p.keyboard.press('Control+s');                     // a second save while the first runs: nothing is sent
		await p.waitForTimeout(1900);
		expect(sent === 1, 'saved twice: ' + sent);
		expect(await cell('sob_all_width').inputValue() === '150' && await cell('sob_all_label').inputValue() === 'Typed meanwhile', 'typed values lost: ' + await cell('sob_all_width').inputValue());
		expect(await count() === '1' && await p.isEnabled('#ogSave'), 'still counts as changed: ' + await count());
		await p.unroute(re);
		await p.click('#ogSave');
		await p.waitForFunction(() => document.getElementById('ogCount').textContent === '0');
		expect(/"sob_all_width":"?150/.test(sql("SELECT snapshot FROM zzzzsys_nunext_form_draft WHERE form_id = 'sampleorder' AND status = 'open'")), 'second save stored');
		// the server: more than 2000 changes at once = none of them
		const big = await p.evaluate(async (nid) => {
			const items = Array.from({length: 2001}, () => ({id: nid, fields: {sob_all_width: 77}}));
			const r = await fetch('index.php?p=builderapi', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': NuUtil.csrf()}, body: JSON.stringify({action: 'objects.batch', form_id: 'sampleorder', force_live: 1, live_ok: 1, items})});
			return {st: r.status, j: await r.json().catch(() => ({}))};
		}, nid);
		expect(!big.j.ok && /2001/.test(big.j.error || ''), 'too many changes: ' + JSON.stringify(big).slice(0, 200));
	} finally {
		await p.unroute(re).catch(() => {});
		sql("DELETE FROM zzzzsys_nunext_form_draft WHERE form_id = 'sampleorder'");
	}
};

T.recycle_too_big = async (s) => {
	// a record too big for the recycle bin: nothing is deleted before the user said "for good"; Cancel leaves it, also from the list's row button
	const p = s.ga, keep = path.join(os.tmpdir(), 'nunext-e2e-rbig-' + process.pid + '.sql');
	execSync('mysqldump ' + DB + ' sample_order sample_order_item zzzzsys_form > ' + keep);
	const left = () => sql("SELECT COUNT(*) FROM sample_order WHERE sample_order_id = 'sample_ord_1'") + '/' + sql("SELECT COUNT(*) FROM sample_order_item WHERE ori_sample_order_id = 'sample_ord_1'");
	const bin = () => sql("SELECT COUNT(*) FROM zzzzsys_nunext_recycle WHERE record_id = 'sample_ord_1'");
	const n0 = left();
	try {
		const js = JSON.parse(sql("SELECT sfo_json FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'") || '{}');
		js.nunext = Object.assign(js.nunext || {}, { recycle: { days: 30 } });
		sql("UPDATE zzzzsys_form SET sfo_json = '" + JSON.stringify(js).replace(/'/g, "''") + "' WHERE zzzzsys_form_id = 'sampleorder'");
		sql('ALTER TABLE sample_order_item ADD COLUMN e2e_big LONGTEXT');
		await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
		sql("UPDATE sample_order_item SET e2e_big = REPEAT('x', 9000000) WHERE sample_order_item_id = (SELECT i FROM (SELECT MIN(sample_order_item_id) AS i FROM sample_order_item WHERE ori_sample_order_id = 'sample_ord_1') z)");
		const ask = async () => {
			await p.click('#nuDeleteButton');
			await p.waitForSelector('#nuConfirm.show');
			await p.click('#nuConfirm.show .js-confirm-ok');
			await p.waitForFunction(() => /9 MB/.test((document.querySelector('#nuConfirm.show') || {}).textContent || ''), null, { timeout: 10000 });
			await p.waitForTimeout(400);
			return (await p.textContent('#nuConfirm.show')).replace(/\s+/g, ' ');
		};
		const text = await ask();
		expect(/recycle bin/.test(text) && /8 MB/.test(text) && /Sub-form rows \(\d+\)/.test(text) && /Delete for good/.test(text), 'the question: ' + text.slice(0, 300));
		expect(left() === n0, 'nothing deleted before the answer: ' + left());
		await p.click('#nuConfirm.show [data-bs-dismiss="modal"]:not(.btn-close)');
		await p.waitForTimeout(600);
		expect(left() === n0 && /r=sample_ord_1/.test(p.url()), 'Cancel leaves the record: ' + left());
		await ask();
		await Promise.all([p.waitForNavigation(), p.click('#nuConfirm.show .js-confirm-ok')]);
		expect(left() === '0/0' && bin() === '0', 'deleted for good: ' + left() + ', in the bin: ' + bin());
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE event = 'recycle_too_big' AND record_id = 'sample_ord_1'") === '1', 'said in the log');
		expect(await p.locator('#nuToasts .nuToastAct').count() === 0, 'no Undo for it');
	} finally {
		sql("DELETE FROM zzzzsys_nunext_log WHERE event = 'recycle_too_big'");
		execSync('mysql ' + DB + ' < ' + keep);
		fs.unlinkSync(keep);
	}
};

T.values_as_typed = async (s) => {
	// what is typed is what is stored: accents and tone marks in text masks, commercial rounding as in the list, no seconds above 59
	const p = s.ga, keep = path.join(os.tmpdir(), 'nunext-e2e-vals-' + process.pid + '.sql');
	execSync('mysqldump ' + DB + ' sample_customer sample_product zzzzsys_object > ' + keep);
	const hex = (c) => sql("SELECT HEX(" + c + ") FROM sample_customer WHERE sample_customer_id = 'e2e_vals'").toUpperCase();
	const save = async () => { await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('#nuSaveButton')]); await p.waitForTimeout(300); };
	try {
		sql("INSERT INTO sample_customer (sample_customer_id, cus_code, cus_name) VALUES ('e2e_vals', 'VALS', 'x')");
		sql("UPDATE zzzzsys_object SET sob_input_format = 'T|aaaaaa' WHERE sob_all_zzzzsys_form_id = 'samplecustomer' AND sob_all_id = 'cus_name'");
		sql("UPDATE zzzzsys_object SET sob_input_format = 'T|AA' WHERE sob_all_zzzzsys_form_id = 'samplecustomer' AND sob_all_id = 'cus_code'");
		await open(p, 'index.php?p=form&f=samplecustomer&r=e2e_vals');
		await p.fill('#cus_name', 'Ame\u0301lie'); await p.press('#cus_name', 'Tab');
		await p.fill('#cus_code', '\u0e01\u0e49\u00df'); await p.press('#cus_code', 'Tab');
		await save();
		expect(hex('cus_name') === '416D65CC816C6965', 'the accent stored on its own is kept: ' + hex('cus_name'));
		expect(hex('cus_code') === 'E0B881E0B989C39F', 'tone mark and ß are kept: ' + hex('cus_code'));
		await open(p, 'index.php?p=form&f=samplecustomer&r=e2e_vals');
		expect(await p.inputValue('#cus_name') === 'Ame\u0301lie' && await p.inputValue('#cus_code') === '\u0e01\u0e49\u00df', 'shown again as typed');
		// a code with fewer letters than places stays incomplete
		expect(await p.evaluate(() => !NuFormatLib.maskComplete('\u0e01\u0e49', 'T|AA') && NuFormatLib.maskComplete('\u0e01\u0e49', 'T|A')), 'a letter with its mark is one place');

		// numbers: form, list and database agree
		sql("INSERT INTO sample_product (sample_product_id, pro_code, pro_name, pro_price) VALUES ('e2e_vals', 'VALS', 'Rounding', 1)");
		await open(p, 'index.php?p=form&f=sampleproduct&r=e2e_vals');
		for (const [typed, shown] of [['1.005', 'USD 1.01'], ['2.675', 'USD 2.68'], ['-1.255', '(USD 1.26)'], ['999999.995', 'USD 1,000,000.00'], ['1.0049', 'USD 1.00']]) {
			await p.fill('#pro_price', typed); await p.press('#pro_price', 'Tab');
			expect(await p.inputValue('#pro_price') === shown, typed + ' is shown as ' + await p.inputValue('#pro_price'));
		}
		await p.fill('#pro_price', '2.675'); await p.press('#pro_price', 'Tab');
		await save();
		expect(sql("SELECT pro_price FROM sample_product WHERE sample_product_id = 'e2e_vals'") === '2.68', 'stored: ' + sql("SELECT pro_price FROM sample_product WHERE sample_product_id = 'e2e_vals'"));
		const lib = await p.evaluate(() => [NuFormatLib.add('9007199254740993', 'N|1,000'), NuFormatLib.add(1.15 * 3, 'N|1000.0'), NuFormatLib.add('1e-7', 'N|1000.00'), NuFormatLib.add('abc', 'N|1000.00')]);
		expect(JSON.stringify(lib) === JSON.stringify(['9,007,199,254,740,993', '3.5', '0.00', 'abc']), 'long numbers and results of calculations: ' + JSON.stringify(lib));

		// times and dates with a time
		// (the field is on the second tab: its value is set, the change event as after typing)
		for (const [fmt, good, bad, word] of [['hh:nn:ss', '23:59:58', '23:59:99', 'time'], ['dd.mm.yyyy hh:nn:ss', '29.02.2024 10:20:59', '29.02.2024 10:20:60', 'date']]) {
			sql("UPDATE zzzzsys_object SET sob_input_format = 'D|" + fmt + "' WHERE sob_all_zzzzsys_form_id = 'samplecustomer' AND sob_all_id = 'cus_since'");
			await open(p, 'index.php?p=form&f=samplecustomer&r=e2e_vals');
			const type = async (v) => { await p.evaluate((x) => { document.getElementById('cus_since').value = x; }, v); await p.evaluate(() => { const f = document.getElementById('cus_since'); f.dispatchEvent(new Event('change', { bubbles: true })); }); return p.inputValue('#cus_since'); };
			expect(await type(good) === good, good + ' stays: ' + await p.inputValue('#cus_since'));
			expect(await type(bad) === '', bad + ' is refused: ' + await p.inputValue('#cus_since'));
			await p.waitForSelector('#nuToasts .nuDateCleared');
			expect(new RegExp('not a valid ' + word).test(await p.textContent('#nuToasts')), 'said: ' + (await p.textContent('#nuToasts')).trim());
			await p.evaluate(() => { window.nuNext.edited = false; });
		}
	} finally {
		execSync('mysql ' + DB + ' < ' + keep);
		fs.unlinkSync(keep);
	}
};

T.chart_late_redraw = async (s) => {
	// a chart that was resized and then replaced is not drawn again over the new one; "no data" does not stand under the old chart
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
	const r = await p.evaluate(async () => {
		const draws = [], wait = (ms) => new Promise(ok => setTimeout(ok, ms)), data = [['a', 'b'], ['x', 1]];
		let ready = null;
		window.google = { charts: { load() {}, setOnLoadCallback(f) { ready = f; } }, visualization: { arrayToDataTable: d => d, events: { addListener() {} },
			ChartWrapper: function (o) { this.draw = () => { draws.push(o.options.title); const i = document.createElement('i'); i.textContent = o.options.title; document.getElementById(o.containerId).replaceChildren(i); }; this.setOptions = () => {}; } } };
		const el = document.createElement('div');
		el.id = 'e2eChart'; el.style.width = '300px'; el.style.height = '200px';
		document.querySelector('#nuEditForm').appendChild(el);
		const out = {};
		const first = nuChart('e2eChart', 'ColumnChart', data, 'early');           // waits for the library …
		await nuChart('e2eChart', 'ColumnChart', [], 'none');                      // … meanwhile there is nothing to show
		ready(); await first; await wait(50);
		out.early = el.textContent.indexOf('early') < 0 && draws.length === 0;
		await nuChart('e2eChart', 'ColumnChart', data, 'first'); await wait(300);
		draws.length = 0;
		el.style.width = '400px'; await wait(50);                                  // the redraw of the first one is waiting
		await nuChart('e2eChart', 'ColumnChart', data, 'second'); await wait(400);
		out.order = draws.join();
		out.shown = el.textContent;
		draws.length = 0;
		el.style.width = '350px'; await wait(300);
		out.resized = draws.join();
		el.style.width = '300px'; await wait(50);
		await nuChart('e2eChart', 'ColumnChart', [], 'none'); await wait(300);
		out.none = el.textContent.indexOf('second') < 0 && !!el.querySelector('.nuChartMsg');
		window.nuNext.edited = false;
		return out;
	});
	expect(r.order === 'second' && r.shown === 'second', 'the old chart is not drawn over the new one: ' + JSON.stringify(r));
	expect(r.resized === 'second', 'a resize still redraws: ' + JSON.stringify(r));
	expect(r.early && r.none, 'no data: the old chart is gone: ' + JSON.stringify(r));
};
