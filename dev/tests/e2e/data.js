// e2e tests: data import / export, samples, translations, REST API – read by dev/tests/e2e.js into its scope (helpers: login, open, sql, expect, BASE, SITE …)
/* eslint-disable no-undef */

// 0.8.691: the samples as a showcase – badges and filters in the sales lists, a customer link in the orders list, "What to look at"
T.sample_showcase = async (s) => {
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'") !== '1') { s.skip = 'no sample data'; return; }
	await open(p, 'index.php?p=form&f=sampleorder');
	expect(await p.locator('#nuBrowseFilters select').count() === 2, 'orders filters');
	const st = await p.locator('div.nuCell[data-nu-column="3"] .badge').first().textContent();
	expect(['New', 'Confirmed', 'Shipped', 'Paid'].includes(st.trim()), 'status badge: ' + st);
	await Promise.all([p.waitForURL(/f=samplecustomer&r=sample_cus_/), p.click('.sampleCustomerLink >> nth=0')]);
	await open(p, 'index.php?p=form&f=sampleproduct');
	expect(await p.locator('div.nuCell[data-nu-column="4"] .badge', { hasText: 'Active' }).count() > 0 && await p.locator('#nuBrowseFilters select').count() === 1, 'products');
	await open(p, 'index.php?p=form&f=samplecustomer');
	const red = await p.evaluate(() => [...document.querySelectorAll('div.nuCell[data-nu-column="4"] .badge')].map(b => b.style.backgroundColor));
	expect(red.length >= 2 && red.every(c => c), 'customer credit badges: ' + red.join(','));
	await open(p, 'index.php?p=form&f=sampleall');
	expect(await p.locator('div.nuCell[data-nu-column="3"] .badge', { hasText: /Option [ABC]/ }).count() > 0, 'all objects select badge');
	await open(p, 'index.php?p=form&f=samplehome&r=-1');
	expect(await p.locator('#home_look a').count() >= 4, 'What to look at');
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'tktticket'") === '1') {
		await open(p, 'index.php?p=form&f=tktticket');
		expect(await p.locator('#nuBrowseFilters select').count() === 5, 'ticket filters');
		await open(p, 'index.php?p=form&f=tktkb');
		expect(await p.locator('div.nuCell .badge', { hasText: /Public|Internal/ }).count() > 0, 'kb badges');
		await open(p, 'index.php?p=form&f=tkthome&r=-1');
		expect(await p.locator('#home_look a').count() === 3, 'ticket What to look at');
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// 0.8.527 / 0.8.530: API client → service user: New service user (its fields) or Existing user (Tom Select: login name, full name ·
// access level as second line, the chosen user's access level below); Existing without a user is refused, with one it is saved
T.api_client_user_select = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=apiclients&id=new');
	expect(await p.locator('#suModeNew:checked').count() === 1 && await p.locator('.nuApiNewUser:not([hidden])').count() === 1
		&& await p.locator('.nuApiExistUser[hidden]').count() === 1, 'New service user at first, its fields shown');
	await p.click('label[for=suModeExisting]');
	expect(await p.locator('.nuApiNewUser[hidden]').count() === 1 && await p.locator('.nuApiExistUser:not([hidden])').count() === 1, 'Existing user: list shown');
	expect(await p.locator('#user_id.tomselected').count() === 1, 'service user is a Tom Select');
	await p.fill('#name', 'E2E client');
	await Promise.all([p.waitForNavigation(), p.click('button.nuBtnSave')]);
	expect(await p.locator('#user_id.is-invalid, .nuApiExistUser .invalid-feedback').count() > 0 && await p.locator('#suModeExisting:checked').count() === 1, 'existing without a user: refused, choice kept');
	await p.locator('#user_id + .ts-wrapper .ts-control').click();
	await p.keyboard.type('sample_anna');
	const opt = p.locator('.ts-dropdown .option', { hasText: 'sample_anna' }).first();
	await opt.waitFor();
	expect((await opt.locator('.small').count()) === 1, 'second line with name / access level');
	await opt.click(); await p.waitForTimeout(200);
	expect(/sample_viewer/.test(await p.textContent('#apiUserAccess')), 'access level of the chosen user: ' + await p.textContent('#apiUserAccess'));
	await Promise.all([p.waitForNavigation(), p.click('button.nuBtnSave')]);
	const anna = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'");
	expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_api_client WHERE name = 'E2E client' AND user_id = '" + anna + "'") === '1', 'saved with the existing user');
	sql("DELETE FROM zzzzsys_nunext_api_client WHERE name = 'E2E client'");
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// 0.8.546: custom user fields as a system list – view menu, export, filters, (i) with the SQL / hash variable hint, move buttons
T.userfields_list = async (s) => {
	const p = s.ga;
	const T = 'zzzzsys_nunext_user_field';
	sql("INSERT INTO " + T + " (zzzzsys_nunext_user_field_id, code, label, type, edit_by, required, is_unique, in_list, sort) VALUES ('e2euf1','e2e_a','E2E Alpha','text','admin','1','0','0',10),('e2euf2','e2e_b','E2E Beta','date','user','0','0','0',20)");
	try {
		await open(p, 'index.php?p=userfields');
		expect(await p.locator('.nuLv[data-lv-list="userfields"]').count() === 1, 'list view');
		expect(await p.locator('.nuListHead .dropdown-toggle').count() >= 2, 'view menu and export');
		expect(/LEFT JOIN zzzzsys_nunext_user_ext/.test(await p.locator('.nuListHead h1 .nuInfoTip').getAttribute('aria-label')), '(i) next to the title');
		expect(await p.locator('#lvf_type').count() === 1 && await p.locator('#lvf_edit_by').count() === 1, 'filters type / edit by');
		const rows = await p.locator('table.nu-table tbody tr').allTextContents();
		expect(rows.findIndex(r => /E2E Alpha/.test(r)) < rows.findIndex(r => /E2E Beta/.test(r)), 'in their order');
		await Promise.all([p.waitForNavigation(), p.locator('tr:has-text("E2E Beta") button[title]').first().click()]);   // move up
		expect(sql("SELECT sort FROM " + T + " WHERE zzzzsys_nunext_user_field_id = 'e2euf2'") < sql("SELECT sort FROM " + T + " WHERE zzzzsys_nunext_user_field_id = 'e2euf1'"), 'moved up');
		await open(p, 'index.php?p=userfields&type=date');
		const t2 = await p.textContent('table.nu-table tbody');
		expect(/E2E Beta/.test(t2) && !/E2E Alpha/.test(t2), 'filter by type');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		sql("DELETE FROM " + T + " WHERE zzzzsys_nunext_user_field_id IN ('e2euf1','e2euf2')");
	}
};

// data export (0.8.758): editor (table dataset with conditions / sort, SQL dataset with a #parameter#), preview + count, save, run → .xlsx
// (two sheets, typed cells), CSV → ZIP with two files, re-import option, JSON download / upload, REST API, delete
T.data_export = async (s) => {
	const p = s.ga;
	const X = 'zzzzsys_nunext_export';
	const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'nudxp-'));
	const go = async (q) => {
		await open(p, 'index.php?p=dataexport' + (q || ''));
		if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, 'index.php?p=dataexport' + (q || '')); }
	};
	const download = async (click) => { const [d] = await Promise.all([p.waitForEvent('download', { timeout: 20000 }), click()]); const f = path.join(tmp, d.suggestedFilename()); await d.saveAs(f); return f; };
	const py = (code) => execSync('python3 -I -', { input: code }).toString().trim();
	sql("DELETE FROM " + X + " WHERE code LIKE 'e2e_dxp%'");
	try {
		await go('&id=new');
		await p.waitForSelector('#dxpTable option[value=sample_order]', { state: 'attached' });
		await p.fill('#dxpName', 'E2E dxp');
		await p.fill('#dxpCode', 'e2e_dxp');
		await p.fill('#dxpDsName', 'Orders');
		await p.evaluate(() => { const t = document.querySelector('#dxpTable'); t.tomselect.setValue('sample_order'); });
		await p.waitForSelector('.dxpCols tbody tr');
		const nCols = await p.locator('.dxpCols tbody tr').count();
		await p.locator('.dxpCols tbody tr[data-col=ord_note] .dxpColOn').uncheck();
		await p.fill('.dxpCols tbody tr[data-col=ord_total] .dxpColHead', 'Total');
		await p.selectOption('.dxpCols tbody tr[data-col=ord_total] .dxpColFmt', '#,##0.00');
		await p.click('.dxpCols tbody tr[data-col=ord_number] .dxpColUp');      // ord_number before sample_order_id
		await p.click('#dxpCondAdd'); await p.selectOption('.dxpCondCol', 'ord_total'); await p.selectOption('.dxpCondOp', 'gt'); await p.fill('.dxpCondV1', '100');
		await p.click('#dxpSortAdd'); await p.selectOption('.dxpSortCol', 'ord_total'); await p.selectOption('.dxpSortDir', 'desc');
		await p.click('#dxpCountBtn'); await p.waitForFunction(() => /\d/.test(document.querySelector('#dxpMsg').textContent));
		const count = parseInt(await p.textContent('#dxpMsg'), 10);
		const expected = parseInt(sql("SELECT COUNT(*) FROM sample_order WHERE ord_total > 100"), 10);
		expect(count === expected && count > 0, 'count ' + count + ' <> ' + expected);
		await p.click('#dxpPreviewBtn'); await p.waitForSelector('#dxpPreviewDlg.show'); await p.waitForTimeout(600);   // Bootstrap ignores Close while the dialogue slides in
		const heads = await p.$$eval('.dxpPreview thead th', th => th.map(x => x.textContent));
		expect(heads[0] === 'ord_number' && heads.indexOf('Total') > 0 && heads.indexOf('ord_note') < 0 && await p.locator('.dxpPreview tbody tr').count() === Math.min(20, count), 'preview columns / rows: ' + heads.join());
		await p.click('#dxpPreviewDlg .btn-close'); await p.waitForSelector('#dxpPreviewDlg', { state: 'hidden' }); await p.waitForTimeout(300);
		// second dataset: typed SQL with a parameter
		await p.click('#dxpDsAdd'); await p.selectOption('#dxpDsSource', 'sql'); await p.waitForSelector('.dxpCM');
		await p.evaluate(() => { document.querySelector('.dxpCM').CodeMirror.setValue("SELECT cus_name, cus_country, cus_credit, cus_since FROM sample_customer WHERE cus_country = '#country#' ORDER BY cus_name"); });
		await p.fill('#dxpDsName', 'Customers');
		await p.click('#dxpCheck'); await p.waitForFunction(() => /#country#/.test(document.querySelector('#dxpCheckMsg').textContent));
		expect(await p.locator('#dxpDsTabs .nav-link').count() === 2, 'two dataset tabs');
		await Promise.all([p.waitForNavigation(), p.click('#dxpSave')]);
		const id = sql("SELECT " + X + "_id FROM " + X + " WHERE code = 'e2e_dxp'");
		expect(id !== '' && p.url().includes('id=' + id) && await p.locator('#dxpParamsNote').count() === 1, 'saved, parameter note');
		const stored = JSON.parse(sql("SELECT datasets FROM " + X + " WHERE code = 'e2e_dxp'"));
		expect(stored.length === 2 && stored[0].columns.length === nCols - 1 && stored[0].columns[0].col === 'ord_number' && stored[0].where.c[0][1] === 'gt' && stored[0].sort[0][1] === 'desc' && stored[1].source === 'sql', 'stored model: ' + JSON.stringify(stored).slice(0, 200));
		// run: asks for #country#, then the xlsx
		await go('&run=' + id);
		await p.fill('#prm_country', sql("SELECT cus_country FROM sample_customer ORDER BY cus_country LIMIT 1"));
		let f = await download(() => p.click('#dxpRunGo'));
		let x = JSON.parse(py("import openpyxl, json\nwb = openpyxl.load_workbook(" + JSON.stringify(f) + ")\nws = wb.worksheets[0]\nr2 = [c for c in ws[2]]\n"
			+ "print(json.dumps({'sheets': wb.sheetnames, 'rows': [w.max_row for w in wb.worksheets], 'h': [c.value for c in ws[1]], 'freeze': str(ws.freeze_panes), 'filter': ws.auto_filter.ref,"
			+ " 'date': type(ws['D2'].value).__name__ if ws['D2'].value is not None else '', 'types': [type(c.value).__name__ for c in r2], 'fmt': [c.number_format for c in r2]}))"));
		expect(/\.xlsx$/.test(f) && JSON.stringify(x.sheets) === '["Orders","Customers"]' && x.rows[0] === count + 1 && x.h[0] === 'ord_number' && x.h.indexOf('Total') > 0 && x.freeze === 'A2' && x.filter.startsWith('A1:'), 'xlsx: ' + JSON.stringify(x));
		const iTotal = x.h.indexOf('Total'), iDate = x.h.indexOf('ord_date');
		expect(['int', 'float'].includes(x.types[iTotal]) && x.fmt[iTotal] === '#,##0.00' && x.types[iDate] === 'datetime' && x.fmt[iDate] === 'yyyy-mm-dd', 'typed cells: ' + JSON.stringify([x.types, x.fmt]));
		// CSV → ZIP with two files; re-import option: key column first, names as headings
		sql("UPDATE " + X + " SET format = 'csv', datasets = JSON_SET(datasets, '$[0].reimport', true) WHERE code = 'e2e_dxp'");
		await go('&run=' + id);
		await p.fill('#prm_country', 'XX');
		f = await download(() => p.click('#dxpRunGo'));
		const z = JSON.parse(py("import zipfile, json\nz = zipfile.ZipFile(" + JSON.stringify(f) + ")\nn = z.namelist()\nprint(json.dumps({'names': n, 'first': z.read('Orders.csv').decode('utf-8-sig').split('\\r\\n')[:2], 'cust': z.read('Customers.csv').decode('utf-8-sig').split('\\r\\n')[:2]}))"));
		expect(/\.zip$/.test(f) && z.names.length === 2 && z.first[0].startsWith('sample_order_id;ord_number;') && !/Total/.test(z.first[0]) && z.cust[0] === 'cus_name;cus_country;cus_credit;cus_since' && z.cust[1] === '', 'zip: ' + JSON.stringify(z));
		sql("UPDATE " + X + " SET format = 'xlsx' WHERE code = 'e2e_dxp'");
		// JSON download + upload = a copy with a new code
		await go('&id=' + id);
		await p.click('#dxpMore');
		f = await download(() => p.click('#dxpJson'));
		const j = JSON.parse(fs.readFileSync(f, 'utf8'));
		expect(j.format === 'nunext-export-1' && j.export.code === 'e2e_dxp' && j.export.datasets.length === 2, 'json file');
		await go('');
		expect(await p.locator('.nuLv[data-lv-list="exports"]').count() === 1 && await p.locator('tr:has-text("E2E dxp") .dxRun').count() === 1, 'list with Run');
		await Promise.all([p.waitForNavigation({ url: /p=dataexport&id=/ }), p.setInputFiles('#dxpImportFile', f)]);
		await p.waitForLoadState('networkidle');
		const copy = sql("SELECT code FROM " + X + " WHERE code = 'e2e_dxp_2'");
		expect(copy === 'e2e_dxp_2' && p.url().includes('p=dataexport&id='), 'uploaded as e2e_dxp_2: ' + p.url());
		// REST API: list + run (service user with the admin right through a role)
		const anna = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'");
		sql("DELETE FROM zzzzsys_nunext_admin_user WHERE zzzzsys_nunext_admin_user_id = '" + anna + "'");
		sql("INSERT INTO zzzzsys_nunext_admin_role (zzzzsys_nunext_admin_role_id, code, name, rights, sort_order) VALUES ('e2e_dxprole', 'e2edxp', 'E2E export role', '{\"dataexport\":\"view\"}', 99)");
		sql("INSERT INTO zzzzsys_nunext_admin_user (zzzzsys_nunext_admin_user_id, role_id) VALUES ('" + anna + "', 'e2e_dxprole')");
		sql("INSERT INTO zzzzsys_nunext_api_client (zzzzsys_nunext_api_client_id, name, client_id, scopes, user_id, active, rate_limit, created_at) VALUES ('e2edxpapi','E2E dxp','nk_e2edxp','[\"exports:run\"]','" + anna + "','1',120,NOW())");
		await go('');
		const tok = await p.evaluate(async (url) => {
			const csrf = document.querySelector('[data-csrf]').getAttribute('data-csrf');
			const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify({ action: 'token', client_ref: 'e2edxpapi', scope: 'exports:run' }) });
			const j = await r.json();
			return j.token || { access_token: '' };
		}, BASE + 'index.php?p=apiplayground');
		const api = BASE.replace(/index\.php$/, '') + 'api.php/v1/exports';
		const list = await (await fetch(api, { headers: { Authorization: 'Bearer ' + tok.access_token } })).json();
		if (list.status === 404 && /switched off/.test(list.title || '')) { console.log('      (REST part skipped: $nuConfigApi is off on the test site)'); } else {
		const mine = (list.data || []).find(e => e.code === 'e2e_dxp');
		expect(mine && JSON.stringify(mine.params) === '["country"]' && mine.datasets.length === 2, 'API list: ' + JSON.stringify(list).slice(0, 200));
		const run = await fetch(api + '/e2e_dxp/run', { method: 'POST', headers: { Authorization: 'Bearer ' + tok.access_token, 'Content-Type': 'application/json' }, body: JSON.stringify({ params: { country: 'XX' } }) });
		const buf = Buffer.from(await run.arrayBuffer());
		expect(run.status === 200 && /spreadsheetml/.test(run.headers.get('content-type')) && /e2e_dxp_.*\.xlsx/.test(run.headers.get('content-disposition')) && parseInt(run.headers.get('x-export-rows'), 10) === count && buf.length > 1000 && buf.slice(0, 2).toString() === 'PK', 'API run: ' + run.status + ' ' + run.headers.get('content-disposition'));
		const miss = await fetch(api + '/e2e_dxp/run', { method: 'POST', headers: { Authorization: 'Bearer ' + tok.access_token, 'Content-Type': 'application/json' }, body: '{}' });
		expect(miss.status === 422, 'missing parameter → 422, got ' + miss.status);
		expect(parseInt(sql("SELECT runs FROM " + X + " WHERE code = 'e2e_dxp'"), 10) === 3 && parseInt(sql("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE event = 'export_run' AND record_id = '" + id + "'"), 10) === 3, 'runs counted and logged');
		}
		// delete
		await go('&id=' + id);
		await p.click('#dxpMore'); await p.click('#dxpDel');
		await p.waitForSelector('.modal.show .btn-danger'); await Promise.all([p.waitForNavigation(), p.click('.modal.show .btn-danger')]);
		expect(sql("SELECT COUNT(*) FROM " + X + " WHERE code = 'e2e_dxp'") === '0', 'deleted');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		sql("DELETE FROM " + X + " WHERE code LIKE 'e2e_dxp%'");
		sql("DELETE FROM zzzzsys_nunext_api_client WHERE zzzzsys_nunext_api_client_id = 'e2edxpapi'");
		sql("DELETE FROM zzzzsys_nunext_admin_user WHERE role_id = 'e2e_dxprole'");
		sql("DELETE FROM zzzzsys_nunext_admin_role WHERE zzzzsys_nunext_admin_role_id = 'e2e_dxprole'");
		fs.rmSync(tmp, { recursive: true, force: true });
	}
};

// 0.8.547: API clients as a system list – scopes behind a small button (menu with the list), filters status / scope, playground in ⋮ on phones
T.apiclients_list = async (s) => {
	const p = s.ga;
	const C = 'zzzzsys_nunext_api_client';
	sql(`INSERT INTO ${C} (zzzzsys_nunext_api_client_id, name, client_id, scopes, user_id, active, rate_limit, created_at) SELECT 'e2eapi1','E2E Client','nk_e2e1','["users:read","reports:run"]', zzzzsys_user_id, '1', 120, NOW() FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'`);
	sql(`INSERT INTO ${C} (zzzzsys_nunext_api_client_id, name, client_id, scopes, user_id, active, created_at) VALUES ('e2eapi2','E2E Off','nk_e2e2','["access:read"]','', '0', NOW())`);
	const go = async (q) => {
		await open(p, 'index.php?p=apiclients' + (q || ''));
		if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, 'index.php?p=apiclients' + (q || '')); }
	};
	try {
		await go('');
		expect(await p.locator('.nuLv[data-lv-list="apiclients"]').count() === 1 && await p.locator('#apiPlayground').count() === 1, 'list view with playground button');
		const row = p.locator('tr:has-text("E2E Client")');
		await row.locator('.nuApiScopes button').click(); await p.waitForTimeout(300);
		const items = await row.locator('.nuApiScopes .dropdown-menu.show li').allTextContents();
		expect(items.length === 2 && /users:read/.test(items.join()), 'scopes in the menu: ' + items.join(' | '));
		await go('&scope=access:read');
		const t1 = await p.textContent('table.nu-table tbody');
		expect(/E2E Off/.test(t1) && !/E2E Client/.test(t1), 'filter by scope');
		await go('&status=on');
		const t2 = await p.textContent('table.nu-table tbody');
		expect(/E2E Client/.test(t2) && !/E2E Off/.test(t2), 'filter by status');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		sql("DELETE FROM " + C + " WHERE zzzzsys_nunext_api_client_id IN ('e2eapi1','e2eapi2')");
	}
};

T.sample_pivots = async (s) => {
	// shared pivots of the sales sample (0.8.1155): listed in My pivots for everyone, without delete, load a layout
	const p = s.ga;
	if (!SITE) { s.skip = 'SITE not set'; return; }
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'") !== '1') { s.skip = 'no sample data'; return; }
	const php = (code) => require('child_process').execFileSync('php', ['-r', 'chdir(' + JSON.stringify(SITE) + "); require 'core/nuapp.php'; " + code]).toString();
	execSync('mysql ' + DB, {input: "DELETE FROM zzzzsys_nunext_list_view WHERE zzzzsys_nunext_list_view_id LIKE 'sample_pv_%'"});
	php("foreach ((new ReflectionMethod('NuSample', 'pivots'))->invoke(null) as [$t, $r]) nu_db()->insert($t, $r);");
	try {
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_list_view WHERE list_key = 'pivot:sampleorder' AND scope = 'shared'") === '3', 'three shared pivots');
		await open(p, 'index.php?p=form&f=sampleorder');
		await p.click('#nuExportButton'); await p.click('#nuPivotOpen'); await p.waitForSelector('#nuPvDlg.show');
		await p.click('#nuPvSavedBtn'); await p.waitForSelector('.nuPvLoad');
		const rows = await p.evaluate(() => [...document.querySelectorAll('#nuPvSavedMenu .nuPvLoad')].map((b) => [b.textContent, !!b.parentElement.querySelector('.bi-trash'), !!b.parentElement.querySelector('.bi-people')]));
		const top = rows.find((r) => r[0] === 'Top 5 customers by revenue');
		expect(top && !top[1] && top[2], 'shared entry without delete: ' + JSON.stringify(rows));
		await p.click('#nuPvSavedMenu .nuPvLoad:text-is("Top 5 customers by revenue")'); await p.waitForSelector('#nuPvTable'); await p.waitForTimeout(500);
		expect(await p.locator('#nuPvTable tbody tr').count() <= 5, 'top 5 rows');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		execSync('mysql ' + DB, {input: "DELETE FROM zzzzsys_nunext_list_view WHERE zzzzsys_nunext_list_view_id LIKE 'sample_pv_%'"});
	}
};

// 0.8.1166: the ticket sample brings calendars – the tickets list (Due), the category form (calendar object) and the support dashboard
T.sample_ticket_calendar = async (s) => {
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'tktticket'") !== '1') { s.skip = 'no ticket sample'; return; }
	await open(p, 'index.php?p=form&f=tktticket');
	await p.click('#nuCalendarOpen'); await p.waitForSelector('#nuCalDlg.show .nuCalRoot');
	const due = sql("SELECT DATE_FORMAT(MAX(tic_due), '%Y-%m-%d') FROM tkt_ticket");
	await p.evaluate((d) => document.getElementById('nuCalListHost')._nuCal.gotoDate(d), due);
	await p.waitForSelector('#nuCalDlg .nuCalEv', {timeout: 8000});
	// the month of today may show a few tickets of one status already: wait for the month asked for
	await p.waitForFunction(() => document.querySelectorAll('#nuCalDlg .nuCalChip').length > 2, null, {timeout: 8000}).catch(() => { throw new Error('status chips'); });
	const cat = sql('SELECT tic_tkt_category_id FROM tkt_ticket GROUP BY 1 ORDER BY COUNT(*) DESC LIMIT 1');
	await open(p, 'index.php?p=form&f=tktcategory&r=' + cat);
	await p.waitForSelector('.nuCalObj .nuCalRoot', {timeout: 8000});
	const n = await p.evaluate((d) => new Promise((ok) => { const c = document.querySelector('.nuCalObj .nuCalHost')._nuCal; c.gotoDate(d); setTimeout(() => ok(c.getEvents().length), 1200); }), due);
	expect(n >= 0, 'calendar object');
	await open(p, 'index.php?p=form&f=tkthome&r=-1');
	await p.waitForSelector('.nuDashCal .nuCalRoot', {timeout: 10000});
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.translations_form = async (s) => {                     // 0.8.754: missing translations of one form in every language, AI round trip, design mode, select options
	const p = s.ga;
	const clean = () => sql("DELETE FROM zzzzsys_translate WHERE trl_translation LIKE 'E2E %'; DELETE FROM zzzzsys_nunext_log WHERE event = 'translations_ai'");
	clean();
	try {
		const U = 'index.php?p=translations&view=missing&f=samplecustomer';
		await open(p, U);
		const rows = await p.$$eval('#trlMatrix tbody tr', (r) => r.map((x) => [x.getAttribute('data-text'), x.innerText]));
		const au = rows.find((r) => r[0] === 'Australia');
		expect(au && await p.locator('#trlMatrix th[data-lang="German"]').count() === 1, 'matrix without the select option text / German: ' + JSON.stringify(rows.slice(0, 3)));
		// the prompt (JSON route, nothing stored)
		const pr = await p.evaluate(async () => {
			const f = document.getElementById('trlAiPromptForm');
			const fd = new FormData(f);
			fd.delete('ai_lang[]'); fd.append('ai_lang[]', 'German');
			return (await fetch(f.getAttribute('data-url'), {method: 'POST', body: fd, credentials: 'same-origin'})).json();
		});
		expect(pr.ok && /nunext-translate-1/.test(pr.prompt) && /"en": "Australia"/.test(pr.prompt) && /into German\./.test(pr.prompt), 'prompt: ' + JSON.stringify(pr).slice(0, 300));
		// paste an answer: two good rows, one unknown text, one unknown language
		const ans = 'Sure:\n```json\n' + JSON.stringify({format: 'nunext-translate-1', translations: {German: {Australia: 'E2E Australien', Customer: 'E2E Kunde', Nonsense: 'E2E x'}, Klingon: {Customer: 'E2E Q'}}}) + '\n```';
		await p.fill('#trlAiAnswer', ans);
		await Promise.all([p.waitForNavigation(), p.click('#trlAiCheck')]);
		const st = await p.$$eval('#trlAiPreview tbody tr', (r) => r.map((x) => x.getAttribute('data-status')).join(','));
		expect(st === 'new,new,skip,skip', 'preview statuses: ' + st);
		expect(await p.locator('.trlAiLang:checked').count() > 0, 'languages not ticked after the check');
		await Promise.all([p.waitForNavigation(), p.click('#trlAiSave')]);
		expect(+sql("SELECT COUNT(*) FROM zzzzsys_translate WHERE trl_language = 'German' AND trl_translation IN ('E2E Australien', 'E2E Kunde')") === 2, 'translations not saved');
		expect(+sql("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE event = 'translations_ai'") === 1, 'not logged');
		const cell = await p.locator('#trlMatrix tr[data-text="Australia"] td[data-lang="German"]').innerText();
		expect(/E2E Australien/.test(cell), 'matrix cell after saving: ' + cell);
		// a translation in the matrix is a link to its record: change it there, Save returns to the matrix
		const link = p.locator('#trlMatrix tr[data-text="Australia"] td[data-lang="German"] a.trlCellEdit');
		expect(await link.count() === 1, 'translation cell is no edit link');
		await Promise.all([p.waitForNavigation(), link.click()]);
		expect(/id=/.test(p.url()), 'edit page: ' + p.url());
		await p.fill('[name=trl_translation]', 'E2E Australien neu');
		await Promise.all([p.waitForNavigation(), p.click('[data-nu-save]')]);
		expect(/view=missing/.test(p.url()) && /f=samplecustomer/.test(p.url()), 'back to the matrix after saving: ' + p.url());
		expect(/E2E Australien neu/.test(await p.locator('#trlMatrix tr[data-text="Australia"] td[data-lang="German"]').innerText()), 'changed translation shown');
		sql("UPDATE zzzzsys_translate SET trl_translation = 'E2E Australien' WHERE trl_translation = 'E2E Australien neu'");
		// a broken answer
		await p.fill('#trlAiAnswer', 'no json here');
		await Promise.all([p.waitForNavigation(), p.click('#trlAiCheck')]);
		expect(await p.locator('#trlAiError').count() === 1, 'no error for an answer without JSON');
		// design mode: Tools → Translations with the missing count
		await open(p, 'index.php?p=form&f=samplecustomer&r=-1&design=1');
		const dt = await p.evaluate(() => window.nuNext && window.nuNext.design && window.nuNext.design.translations);
		expect(dt && /f=samplecustomer/.test(dt.url) && dt.missing && dt.missing.German > 0, 'design client translations: ' + JSON.stringify(dt));
		// the reader's language: a fixed select option is translated, the value stays
		const u = await login('sample_ben', UPW);
		await open(u, 'index.php?p=form&f=samplecustomer&r=-1');
		const opt = await u.evaluate(() => { const o = [...document.querySelectorAll('#cus_country option')].find((x) => /Austral/.test(x.textContent)); return o ? [o.value, o.textContent] : null; });
		expect(opt && opt[1] === 'E2E Australien' && opt[0] !== 'E2E Australien', 'select option not translated: ' + JSON.stringify(opt));
		await u.context().close();
	} finally { clean(); }
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// sample data 16 (0.8.506): tab Upload of sample_all = Uppy object (file system), full width also when opened on a hidden tab
T.sample_upload = async (s) => {
	// the test database may hold an older sample version: build the forms of this version (the database is put back after the run)
	if (sql("SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_id = 'all_upload' AND sob_all_zzzzsys_form_id = 'sampleall'") === '0') {
		if (!SITE) { s.skip = 'sample data older than 16 (SITE needed to refresh it)'; return; }
		execSync(`php -r 'chdir(${JSON.stringify(SITE)}); require "core/nuapp.php"; NuSample::install();'`, { stdio: 'pipe' });
		const hash = execSync('php -r ' + JSON.stringify('echo password_hash(' + JSON.stringify(UPW) + ', PASSWORD_BCRYPT);')).toString().trim();
		sql("UPDATE zzzzsys_user SET sus_login_password = '" + hash + "', sus_change_password = '0' WHERE sus_login_name LIKE 'sample\\_%'");
		// the globeadmin's own language (0.8.1205, setting lang_ga): the tests expect the browser's English
		sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'lang_ga'");
	}
	expect(sql("SELECT sob_input_file_target FROM zzzzsys_object WHERE sob_all_id = 'all_upload' AND sob_all_zzzzsys_form_id = 'sampleall'") === '1', 'sample Uppy object missing');
	expect(+sql("SELECT COUNT(*) FROM zzzzsys_php WHERE sph_code = 'nu_upload_file_template'") === 1, 'upload procedure missing');
	expect(+sql("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sample_all' AND COLUMN_NAME = 'all_upload'") === 0, 'column for the Uppy object');
	if (!SITE || !fs.existsSync(path.join(SITE, 'vendor/packs')) || !fs.readdirSync(path.join(SITE, 'vendor/packs')).some(d => /^uppy-/.test(d))) { s.skip = 'Uppy library pack not installed on the test site'; return; }
	const p = s.ga;
	await open(p, 'index.php?p=form&f=sampleall&r=sample_all_1');
	await p.locator('.nav-tabs .nav-link', { hasText: 'Upload' }).first().click();
	await p.waitForSelector('#all_upload_uppy_div .uppy-Dashboard', { timeout: 10000 });
	const w = await p.evaluate(() => document.querySelector('#all_upload_uppy_div .uppy-Dashboard-inner').getBoundingClientRect().width);
	expect(w > 600, 'Uppy dashboard width ' + w);
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.csv_import = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=import');
	const res = await p.evaluate(async () => {
		const csrf = document.querySelector('input[name=_csrf]').value;
		const post = async (o, file) => { const fd = new FormData(); fd.append('_csrf', csrf); for (const k in o) fd.append(k, o[k]); if (file) fd.append('file', file); return (await fetch('index.php?p=import', { method: 'POST', body: fd })).json(); };
		const up = await post({ action: 'upload', header: '1' }, new File(['code;name\nE2E7;Imported one\nE2E8;Imported two\n'], 'e2e.csv', { type: 'text/csv' }));
		if (!up.ok) return up;
		return post({ action: 'import', table: 'sample_customer', mode: 'insert', delimiter: ';', header: '1',
			mapping: JSON.stringify({ sample_customer_id: { src: 'nuid' }, cus_code: { src: 'csv', idx: '0' }, cus_name: { src: 'csv', idx: '1' } }) });
	});
	expect(res.ok && res.inserted === 2, 'import: ' + JSON.stringify(res).slice(0, 200));
	expect(sql("SELECT COUNT(*) FROM sample_customer WHERE cus_code IN ('E2E7','E2E8')") === '2', 'imported rows missing');
};

// PhpSpreadsheet pack for a test (0.8.756): built from ../libsrc/phpspreadsheet with the owner's key and uploaded on the update page;
// returns a function that removes it again (packs of the slot that were there before come back). null = cannot be built here.
// 0.8.1094: spreadsheets are checked against PHP's memory_limit before they are loaded (no fixed 10 MB any more) – a second PHP server
// with memory_limit 96M gets a small .xlsx whose sheet unpacks to ~8 MB: refused with the CSV hint instead of a fatal memory error
T.spreadsheet_memory = async (s) => {
	if (!SITE || !fs.existsSync(path.resolve(__dirname, '../../../libsrc/phpspreadsheet/autoload.php'))) return 'skip';
	const undo = await pssPack(s.ga);
	if (!undo) return 'skip';
	const port = 8093, docroot = path.resolve(SITE, '..'), sub = path.basename(SITE);
	const srv = require('child_process').spawn('php', ['-d', 'memory_limit=96M', '-S', '127.0.0.1:' + port, '-t', docroot], { stdio: 'ignore' });
	const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'nupssm-'));
	let ctx;
	try {
		const big = path.join(tmp, 'big.xlsx');
		execSync('php', { input: `<?php $z = new ZipArchive(); $z->open(${JSON.stringify(big)}, ZipArchive::CREATE);
$z->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
$z->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
$z->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets></workbook>');
$z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
$rows = ''; for ($r = 1; $r <= 60000; $r++) $rows .= '<row r="' . $r . '"><c r="A' . $r . '"><v>' . $r . '</v></c><c r="B' . $r . '"><v>' . ($r * 2) . '</v></c><c r="C' . $r . '"><v>3</v></c></row>';
$z->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $rows . '</sheetData></worksheet>');
$z->close();` });
		expect(fs.statSync(big).size < 2 * 1048576, 'the test file is small: ' + fs.statSync(big).size);
		const base = 'http://127.0.0.1:' + port + '/' + sub + '/';
		for (let i = 0; i < 30; i++) { try { execSync('curl -s -o /dev/null ' + base); break; } catch (e) { await new Promise((r) => setTimeout(r, 200)); } }
		ctx = await browser.newContext({ locale: 'en-GB', viewport: { width: 1300, height: 900 } });
		const p = await ctx.newPage();
		await p.goto(base + 'index.php?p=login');
		await p.fill('#username', GA[0]); await p.fill('#password', GA[1]);
		await Promise.all([p.waitForLoadState('networkidle'), p.click('form button[type=submit]:not([name=demo_user])')]);
		await p.goto(base + 'index.php?p=import');
		expect(/memory/.test(await p.locator('#impFile').evaluate((e) => e.closest('label, .card, form').textContent)), 'drop hint mentions the memory');
		await p.setInputFiles('#impFile', big);
		await p.waitForFunction(() => /memory_limit/.test(document.body.textContent), null, { timeout: 15000 });
		const txt = await p.evaluate(() => document.body.textContent);
		expect(/96 MB \(memory_limit\)/.test(txt) && /CSV/.test(txt), 'refused with the memory and the CSV hint');
	} finally {
		if (ctx) await ctx.close();
		srv.kill();
		undo();
		fs.rmSync(tmp, { recursive: true, force: true });
	}
};

// sample application (0.8.756): Excel export – the built-in writer and PhpSpreadsheet (formulas, conditional format, chart), started from
// the start form's tiles (nuRunPHP: the answer is the file → saved, no window) and from the procedure page's test run
T.sample_excel = async (s) => {
	const p = s.ga;
	if (!sql("SELECT zzzzsys_php_id FROM zzzzsys_php WHERE zzzzsys_php_id = 'sample_proc_xlsx'")) { s.skip = 'sample data without the Excel procedures'; return; }
	const home = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'sample_home'");
	const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'nuxl-'));
	const look = (f) => JSON.parse(execSync('python3 -I -', { input: "import openpyxl, json, zipfile\nwb = openpyxl.load_workbook(" + JSON.stringify(f) + ")\nz = zipfile.ZipFile(" + JSON.stringify(f) + ")\n"
		+ "print(json.dumps({'sheets': wb.sheetnames, 'a1': [c.value for c in wb.worksheets[0][1]], 'last': [str(c.value) for c in wb.worksheets[0][wb.worksheets[0].max_row]],"
		+ " 'b2': str(wb.worksheets[1]['B2'].value) if len(wb.worksheets) > 1 else '', 'charts': len([n for n in z.namelist() if n.startswith('xl/charts/chart')])}))" }).toString());
	const getFile = async (click) => {
		const [d] = await Promise.all([p.waitForEvent('download', { timeout: 20000 }), click()]);
		const f = path.join(tmp, d.suggestedFilename());
		await d.saveAs(f);
		return f;
	};
	let undo = null;
	try {
		await open(p, 'index.php?p=form&f=' + home + '&r=-1');
		let f = await getFile(() => p.click('#home_xlsx'));
		let x = look(f);
		expect(/^sample-orders-\d{4}-\d\d-\d\d\.xlsx$/.test(path.basename(f)) && JSON.stringify(x.sheets) === '["Orders"]' && x.a1[0] === 'Number' && /^=SUM\(F2:F\d+\)$/.test(x.last[5]), 'built-in export: ' + JSON.stringify(x));
		// PhpSpreadsheet missing: the procedure says so in its window
		const [pop] = await Promise.all([p.waitForEvent('popup'), p.click('#home_xlsx_pss')]);
		await pop.waitForFunction(() => /PhpSpreadsheet is not installed/.test(document.body ? document.body.innerText : ''), null, { timeout: 15000 });
		await pop.close();
		undo = await pssPack(p);
		if (!undo) { s.skip = 'PhpSpreadsheet pack cannot be built here (key or ../libsrc/phpspreadsheet missing) – built-in export checked'; return; }
		await open(p, 'index.php?p=form&f=' + home + '&r=-1');
		const pages = p.context().pages().length;
		f = await getFile(() => p.click('#home_xlsx_pss'));
		x = look(f);
		expect(JSON.stringify(x.sheets) === '["Orders","By country"]' && /^=SUM\(F2:F\d+\)$/.test(x.last[5]) && /^=COUNTIF\(/.test(x.b2) && x.charts === 1, 'PhpSpreadsheet export: ' + JSON.stringify(x));
		await p.waitForTimeout(500);
		expect(p.context().pages().length === pages, 'a window stayed open after the download');
		// the procedure page's test run saves the file too
		await open(p, 'index.php?p=procedures&id=sample_proc_xlsx');
		f = await getFile(() => p.click('#procRunWindow'));
		expect(fs.statSync(f).size > 1000 && await p.locator('#procResultFile').count() === 1, 'procedure page: no file / result line');
	} finally {
		if (undo) undo();
		fs.rmSync(tmp, { recursive: true, force: true });
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// PhpSpreadsheet pack (0.8.755): without it the import says how to get it; built from ../libsrc/phpspreadsheet (dev/pss_assemble.py), uploaded,
// self-tested; an .xlsx with two sheets (a date, a formula) is read by the CSV import – the sheet select switches the sheet. Needs SITE, the key, the source.
T.spreadsheet_import = async (s) => {
	const key = process.env.NUNEXT_SIGNING_KEY && fs.existsSync(process.env.NUNEXT_SIGNING_KEY) ? process.env.NUNEXT_SIGNING_KEY : path.resolve(__dirname, '../../../nunext-signing.key');
	const src = path.resolve(__dirname, '../../../libsrc/phpspreadsheet');
	if (!SITE || !fs.existsSync(key) || !fs.existsSync(path.join(src, 'autoload.php'))) { s.skip = 'SITE, signing key or ../libsrc/phpspreadsheet missing'; return; }
	const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'nupss-'));
	const tp = path.join(SITE, 'vendor/packs');
	const stateFile = path.join(tp, 'nunext-libs.php');
	const stateBefore = fs.existsSync(stateFile) ? fs.readFileSync(stateFile) : null;
	const had = fs.existsSync(tp) ? fs.readdirSync(tp).filter((d) => /^phpspreadsheet-/.test(d)) : [];
	const keep = path.join(tmp, 'keep');
	fs.mkdirSync(keep);
	for (const d of had) fs.renameSync(path.join(tp, d), path.join(keep, d));
	if (stateBefore) fs.writeFileSync(stateFile, stateBefore.toString().replace(/"phpspreadsheet"\s*:\s*\{[^}]*\},?/, '').replace(/,(\s*})\s*$/, '$1'));
	const p = s.ga;
	try {
		await open(p, 'index.php?p=import');
		expect(await p.locator('#impXlsxHint').count() === 1 && !/\.xlsx/.test(await p.getAttribute('#impFile', 'accept')), 'no hint without the pack');
		execSync(`php dev/libpack.php ${JSON.stringify(tmp)} ${JSON.stringify(key)} phpspreadsheet=${JSON.stringify(src)}`, { cwd: path.resolve(__dirname, '../..') });
		const pack = fs.readdirSync(tmp).find((f) => /^nunext-lib-phpspreadsheet-.*\.zip$/.test(f));
		await open(p, 'index.php?p=update&lp=' + Date.now() + '#libraries');
		if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, 'index.php?p=update&lp=' + Date.now() + '#libraries'); }
		await p.setInputFiles('#lpUpload', path.join(tmp, pack));
		await Promise.all([p.waitForNavigation(), p.click('#lpUploadBtn')]);
		expect(/5\.\d+\.\d+/.test(await p.locator('tr[data-slot=phpspreadsheet] .nuLpInUse').innerText()), 'pack not in use: ' + await p.locator('tr[data-slot=phpspreadsheet]').innerText());
		expect(fs.existsSync(path.join(tp, fs.readdirSync(tp).find((d) => /^phpspreadsheet-/.test(d)) || 'x', '.htaccess')), 'server-only pack without deny-all');
		await p.click('tr[data-slot=phpspreadsheet] [data-bs-toggle=dropdown]');
		await Promise.all([p.waitForNavigation(), p.click('tr[data-slot=phpspreadsheet] button[form="lpF-lp_test-phpspreadsheet"]')]);
		expect(await p.locator('tr[data-slot=phpspreadsheet] .nuLpTest-ok').count() === 1, 'self-test: ' + await p.locator('tr[data-slot=phpspreadsheet]').innerText());
		// an .xlsx with two sheets, written with the pack's own classes
		const x = path.join(tmp, 'e2e.xlsx');
		execSync('php', { input: `<?php require ${JSON.stringify(src + '/autoload.php')};
$s = new \\PhpOffice\\PhpSpreadsheet\\Spreadsheet(); $w = $s->getActiveSheet(); $w->setTitle('Customers');
$w->fromArray([['Name', 'Since', 'Credit', 'Double'], ['Anna', null, 1200.5, '=C2*2'], ['Ben', null, 3, '=C3*2']]);
$w->setCellValue('B2', \\PhpOffice\\PhpSpreadsheet\\Shared\\Date::PHPToExcel(new DateTime('2024-03-05'))); $w->getStyle('B2')->getNumberFormat()->setFormatCode('dd.mm.yyyy');
$s->createSheet()->setTitle('Other')->fromArray([['Code'], ['X1'], ['X2'], ['X3']]);
(new \\PhpOffice\\PhpSpreadsheet\\Writer\\Xlsx($s))->save(${JSON.stringify(x)});` });
		await open(p, 'index.php?p=import');
		expect(await p.locator('#impXlsxHint').count() === 0 && /\.xlsx/.test(await p.getAttribute('#impFile', 'accept')), 'Excel not offered with the pack');
		await p.setInputFiles('#impFile', x);
		await p.waitForSelector('#impFileCard:not(.d-none)', { timeout: 15000 });
		const prev = async () => p.$$eval('#impPreview tr', (r) => r.map((x) => [...x.children].map((c) => c.textContent.trim()).slice(1)));
		let t = await prev();
		expect(JSON.stringify(t[0]) === '["Name","Since","Credit","Double"]' && JSON.stringify(t[1]) === '["Anna","2024-03-05","1200.5","2401"]', 'preview of sheet 1: ' + JSON.stringify(t.slice(0, 3)));
		expect(await p.locator('#impSheet option').count() === 2 && await p.locator('#impSheetWrap:not(.d-none)').count() === 1 && await p.locator('.impCsvOnly.d-none').count() === 3, 'sheet select / CSV options');
		await p.selectOption('#impSheet', '1');
		await p.waitForFunction(() => /Code/.test(document.querySelector('#impPreview thead') ? document.querySelector('#impPreview thead').textContent : ''), null, { timeout: 10000 });
		t = await prev();
		expect(t.length === 4 && t[1][0] === 'X1', 'preview of sheet 2: ' + JSON.stringify(t));
		expect(/3/.test(await p.locator('#impRowCount').innerText()), 'row count of sheet 2: ' + await p.locator('#impRowCount').innerText());
		// the first sheet is empty: the next one with data is read; a formula nobody has calculated is said, not imported as empty; 00012 stays
		const y = path.join(tmp, 'sheets.xlsx');
		execSync('python3 -I -', { input: `import openpyxl
wb = openpyxl.Workbook(); wb.active.title = 'Empty'
w = wb.create_sheet('Data'); w.append(['Code', 'Sum']); w.append([12, '=1+1']); w['A2'].number_format = '00000'
wb.create_sheet('Nothing'); wb.save(${JSON.stringify(y)})` });
		await p.setInputFiles('#impFile', y);
		await p.waitForFunction(() => /sheets\.xlsx/.test(document.querySelector('#impFileInfo').textContent));
		t = await prev();
		expect(JSON.stringify(t) === '[["Code","Sum"],["00012","= ?"]]' && await p.$eval('#impSheet', (e) => e.value) === '1' && /1 formulas.*B2/.test(await p.textContent('#impNotes')), 'first sheet with data: ' + JSON.stringify(t) + await p.textContent('#impNotes'));
		await p.selectOption('#impSheet', '2');
		await p.waitForSelector('#impMsg .alert-danger');
		expect(await p.$eval('#impSheet', (e) => e.value) === '1' && JSON.stringify(await prev()) === JSON.stringify(t), 'an empty sheet: the one before stays chosen');
		await p.click('#impMsg .btn-close');
		// a file that is not what its name says
		fs.writeFileSync(path.join(tmp, 'fake.xlsx'), 'not a spreadsheet');
		await p.click('[data-imp="restart"]').catch(() => {});
		await open(p, 'index.php?p=import');
		await p.setInputFiles('#impFile', path.join(tmp, 'fake.xlsx'));
		await p.waitForSelector('#impMsg .alert-danger', { timeout: 10000 });
	} finally {
		for (const d of fs.existsSync(tp) ? fs.readdirSync(tp) : []) if (/^phpspreadsheet-/.test(d)) fs.rmSync(path.join(tp, d), { recursive: true, force: true });
		for (const d of fs.readdirSync(keep)) fs.renameSync(path.join(keep, d), path.join(tp, d));
		if (stateBefore) fs.writeFileSync(stateFile, stateBefore); else if (fs.existsSync(stateFile)) fs.unlinkSync(stateFile);
		fs.rmSync(tmp, { recursive: true, force: true });
		sql("DELETE FROM zzzzsys_nunext_log WHERE event IN ('nunext_lib_install', 'nunext_lib_test') AND record_id = 'phpspreadsheet'");
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// 0.8.679: the ticket system sample (install/samples/ticket.json, core/nusampleset.php) – install on the Sample data page, roles,
// row-level security, internal notes, dashboard, remove again; leaves the database as it was
T.sample_ticket = async (s) => {
	if (!fs.existsSync(path.join(__dirname, '../../install/samples/ticket.json'))) { s.skip = 'no ticket.json'; return; }
	const p = s.ga;
	const php = (code) => execSync('php -r ' + JSON.stringify("chdir(" + JSON.stringify(SITE || '.') + "); require 'core/nuapp.php'; " + code)).toString();
	if (!SITE) { s.skip = 'needs SITE'; return; }
	const was = sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'tkthome'") === '1';
	try {
		if (was) php("NuSampleSet::remove('ticket');");
		await open(p, 'index.php?p=sample');
		// 0.8.742: list of samples left, one pane right – a click selects without a reload (?s= in the address)
		expect(await p.locator('#smpList [data-smp]').count() >= 2 && await p.locator('#smpSet_ticket').isHidden(), 'sample list / panes');
		await p.click('#smpList [data-smp="ticket"]');
		expect(await p.locator('#smpSet_ticket').isVisible() && await p.locator('#smpSet_sales').isHidden() && /[?&]s=ticket/.test(p.url()), 'list click selects the ticket pane: ' + p.url());
		expect(await p.locator('#smpSet_ticket .smpSetInstall').count() === 1, 'ticket sample card without Install');
		await Promise.all([p.waitForNavigation(), p.click('#smpSet_ticket .smpSetInstall')]); await p.waitForLoadState('networkidle');
		expect(await p.locator('#smpSet_ticket .smpSetInstalled').count() === 1, 'not installed');
		// passwords: tab Logins open, masked until "Show passwords"
		expect(await p.locator('#smp_ticket_logins').isVisible() && await p.locator('#smpSet_ticket .smpPwVal').first().isHidden(), 'passwords masked on the Logins tab');
		await p.click('#smpSet_ticket .smpPwToggle');
		expect(await p.locator('#smpSet_ticket .smpPwVal').first().isVisible(), 'Show passwords');
		const pw = {};
		for (const c of await p.locator('#smpSet_ticket [data-sample-pw]').all()) pw[await c.getAttribute('data-sample-pw')] = (await c.textContent()).trim();
		expect(Object.keys(pw).length >= 5 && pw.tkt_clara, 'passwords: ' + Object.keys(pw).join(','));
		expect(+sql('SELECT COUNT(*) FROM tkt_ticket') >= 50 && +sql('SELECT COUNT(*) FROM tkt_comment') > 100, 'sample data missing');
		// dates moved to today: the newest ticket is at most two days old
		expect(+sql('SELECT DATEDIFF(CURRENT_DATE, MAX(created_at)) FROM tkt_ticket') <= 2, 'dates not moved');
		// 0.8.1036: the sample's project – parts, notes, to-dos with moved due dates, link on the sample page
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_project_item WHERE project_id = 'tkt_prj_001'") === '22' && sql("SELECT COUNT(*) FROM zzzzsys_nunext_project_note WHERE project_id = 'tkt_prj_001'") === '2', 'sample project parts / notes');
		// 0.8.1039: help pages of the sample – linked from the forms / the Handling tab / the Due field, parts per role, a German translation
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_help WHERE code LIKE 'tkt_help%'") === '6', 'sample help pages');
		{
			const cu = await login('tkt_clara', pw.tkt_clara);
			const fr = await cu.evaluate(async () => (await fetch('index.php?p=userhelp&c=tkt_help_ticket&frag=1')).json());
			expect(fr.title === 'Tickets' && /Rate the solution/.test(fr.html) && !/Internal note/.test(fr.html) && !/Handling a ticket/.test(fr.html), 'customer view of the ticket help: ' + (fr.html || '').slice(0, 200));
			const no = await cu.evaluate(async () => (await fetch('index.php?p=userhelp&c=tkt_help_categories&frag=1')).status);
			expect(no === 404, 'categories page only for the team lead: ' + no);
			await open(cu, 'index.php?p=form&f=tktticket&r=-1');
			expect(await cu.locator('#nuHelpButton').count() === 1, 'help button on the ticket form');
			await cu.context().close();
			const ag = await login('tkt_alex', pw.tkt_alex);
			const fa = await ag.evaluate(async () => (await fetch('index.php?p=userhelp&c=tkt_help_ticket&frag=1')).json());
			expect(/Internal note/.test(fa.html) && /Handling a ticket/.test(fa.html) && !/Rate the solution/.test(fa.html), 'agent view of the ticket help');
			await ag.context().close();
		}
		expect(+sql("SELECT DATEDIFF(MIN(due), CURRENT_DATE) FROM zzzzsys_nunext_project_task WHERE project_id = 'tkt_prj_001' AND status = 'open'") >= 3, 'to-do due dates moved');
		await p.click('#smp_ticket_contents_tab');
		await Promise.all([p.waitForNavigation(), p.click('#smpSet_ticket .smpProjectLink')]); await p.waitForLoadState('networkidle');
		expect(await p.locator('#prjKind-form tr[data-ref]').count() === 6 && (await p.textContent('#prjPinned')).includes('Tickets'), 'sample project page');
		await p.click('#prjTab-items'); await p.click('#prjSuggestBtn');
		await p.waitForSelector('#prjSuggestList .list-group-item');
		expect(await p.locator('#prjSuggestList input[value^="form|"]').count() === 0, 'every form of the sample is in its project');
		await p.keyboard.press('Escape');
		await open(p, 'index.php?p=sample&s=ticket');
		// customer: only own tickets, no internal notes, another customer's ticket refused
		const own = sql("SELECT COUNT(*) FROM tkt_ticket WHERE tic_requester_id = 'tkt_clara'");
		const c = await login('tkt_clara', pw.tkt_clara);
		await open(c, 'index.php?p=form&f=tktticket');
		const total = ((await c.textContent('body')).match(/Total:\s*(\d+)/) || [])[1];
		expect(total === own, 'customer list: ' + total + ' / own ' + own);
		const mine = sql("SELECT tkt_ticket_id FROM tkt_ticket WHERE tic_requester_id = 'tkt_clara' AND tic_status <> 'new' ORDER BY 1 LIMIT 1");
		await open(c, 'index.php?p=form&f=tktticket&r=' + mine);
		const internal = sql(`SELECT com_body FROM tkt_comment WHERE com_tkt_ticket_id = '${mine}' AND com_internal = 1 LIMIT 1`);
		expect(internal && !(await c.content()).includes(internal.slice(0, 30)), 'customer sees an internal note');
		expect(await c.locator('#nuTabHolder .nuTab:visible').filter({ hasText: 'Handling' }).count() === 0, 'customer sees the Handling tab');
		const other = sql("SELECT tkt_ticket_id FROM tkt_ticket WHERE tic_requester_id = 'tkt_oscar' ORDER BY 1 LIMIT 1");
		await open(c, 'index.php?p=form&f=tktticket&r=' + other);
		expect(/another customer|no longer exists/.test(await c.content()),     // refused by Before Edit, or before it by the record check (setting of new installations)
			 'customer opened another customer\'s ticket');
		await c.context().close();
		// agent: dashboard on the start page
		const a = await login('tkt_alex', pw.tkt_alex);
		await open(a, 'index.php?p=home');
		expect(/Open tickets/.test(await a.content()), 'agent start page without the support dashboard');
		// 0.8.682: "Due next" rows open their ticket in a new tab (column nu_record_id, option new_tab)
		await a.waitForSelector('.nuDashRowLink', { timeout: 8000 });
		const [tab] = await Promise.all([a.context().waitForEvent('page'), a.locator('.nuDashRowLink').first().click()]);
		await tab.waitForLoadState();
		expect(/p=form&f=tktticket&r=\w+/.test(tab.url()) && !/nu_record_id/i.test(await a.locator('.nuDashTable thead').first().textContent()), 'Due next row: ' + tab.url());
		await tab.close();
		// ticket list: filters for category / priority / status, badges for priority and status
		await open(a, 'index.php?p=form&f=tktticket');
		expect(await a.locator('#nuFlt3, #nuFlt4, #nuFlt5').count() === 3, 'filters missing');
		expect(await a.locator('div.nuCell[data-nu-column="4"] .badge').count() > 0 && await a.locator('div.nuCell[data-nu-column="5"] .badge').count() > 0
			&& await a.locator('div.nuCell[data-nu-column="3"] .badge').count() === 0, 'badges');
		await Promise.all([a.waitForURL(/Urgent/), a.selectOption('#nuFlt4', 'Urgent')]); await a.waitForLoadState('networkidle');
		const urg = sql("SELECT COUNT(*) FROM tkt_ticket WHERE tic_priority = 'urgent' AND (tic_level = 1 OR tic_agent_id = 'tkt_alex')");
		const tot = ((await a.textContent('body')).match(/Total:\s*(\d+)/) || [])[1];
		expect(tot === urg, 'priority filter: ' + tot + ' / ' + urg);
		// a new ticket: the attachments sub-form is on the Attachments tab
		await open(a, 'index.php?p=form&f=tktticket&r=-1');
		expect(await a.evaluate(() => { const sf = document.getElementById('tic_attachments'), pane = sf && sf.closest('[data-nu-tab], .nuTabPage, .tab-pane');
			return !!sf && !!sf.querySelector('input[type=file]') && (!pane || /Attachments/.test(document.querySelector('[data-bs-target="#' + pane.id + '"], [href="#' + pane.id + '"]')?.textContent || 'Attachments')); }), 'attachments sub-form');
		expect(a.errors.length === 0, 'agent: ' + a.errors.slice(0, 2).join(' | '));
		await a.context().close();
		// remove on the page
		await open(p, 'index.php?p=sample&s=ticket');
		expect(await p.isVisible('#smpSet_ticket .smpSetRemove'), 'Remove not in the title row (0.8.858)');
		await p.click('#smpSet_ticket .smpSetRemove'); await p.waitForTimeout(400);
		await Promise.all([p.waitForLoadState('networkidle'), p.click('#nuConfirm.show .js-confirm-ok')]);
		expect(sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'tkthome'") === '0' && sql("SHOW TABLES LIKE 'tkt_ticket'") === '', 'not removed');
		expect(sql("SELECT COUNT(*) FROM zzzzsys_user WHERE SUBSTRING(zzzzsys_user_id, 1, 4) = 'tkt_'") === '0' && sql("SELECT COUNT(*) FROM zzzzsys_object WHERE SUBSTRING(zzzzsys_object_id, 1, 4) = 'tkto'") === '0', 'rows left');
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_project WHERE zzzzsys_nunext_project_id = 'tkt_prj_001'") === '0' && sql("SELECT COUNT(*) FROM zzzzsys_nunext_project_item WHERE project_id = 'tkt_prj_001'") === '0', 'sample project left');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'tkthome'") === '1') php("NuSampleSet::remove('ticket');");
		if (was) php("NuSampleSet::install('ticket');");
	}
};

// the rental sample (install/samples/rental.json, written by dev/samples/rental.py): one contract through the whole company – discount and approval in the bell,
// double booking, handover and return with a damage on the phone, work order, invoice as PDF, the customer's view, the nightly job – and Remove leaves nothing
T.sample_rental = async (s) => {
	if (!SITE) { s.skip = 'needs SITE'; return; }
	const php = (code) => require('child_process').execFileSync('php', ['-r', 'chdir(' + JSON.stringify(SITE) + "); require 'core/nuapp.php'; " + code]).toString();
	const was = sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'rnthome'") === '1';
	const day = (n) => { const d = new Date(sql('SELECT CURRENT_DATE') + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10).split('-').reverse().join('.'); };
	const saved = async (p) => { await p.click('#nuSaveButton'); await p.waitForTimeout(600); await p.waitForLoadState('networkidle'); await p.waitForTimeout(500); };
	const ready = (p) => p.waitForFunction(() => window.nuGetValue && document.readyState === 'complete');
	const look = async (p, id, field) => { await p.evaluate(([i, f]) => nuGetLookupId(i, f), [id, field]); await p.waitForFunction(([i, f]) => document.getElementById(f).value === i, [id, field]); await p.waitForTimeout(400); };
	const errs = [];
	const as = async (u, opt) => { const p = await login(u, pw[u], opt); return p; };
	const done = async (p, who) => { if (p.errors.length) errs.push(who + ': ' + p.errors.slice(0, 2).join(' | ')); await p.context().close(); };
	let pw = {};
	try {
		if (was) php("NuSampleSet::remove('rental');");
		pw = JSON.parse(php("echo json_encode(NuSampleSet::install('rental'));"));
		expect(Object.keys(pw).length === 6, 'logins');
		expect(sql("SELECT COUNT(*) FROM rnt_contract WHERE con_status = 'approval'") === '2', 'contracts waiting for approval');
		// ---- counter: a contract with 15 % discount; the price follows while typing, the manager has to approve it
		const free = sql("SELECT rnt_equipment_id FROM rnt_equipment WHERE eqp_status = 'available' AND eqp_branch = 'North' ORDER BY 1 LIMIT 1").trim();
		const rate = +sql(`SELECT eqp_day_rate FROM rnt_equipment WHERE rnt_equipment_id = '${free}'`);
		const contract = async (p, from, to, disc) => {
			await open(p, 'index.php?p=form&f=rntcontract&r=-1'); await ready(p);
			await look(p, 'rnt_cus_01', 'con_rnt_customer_id');
			await p.fill('#con_start', from); await p.press('#con_start', 'Tab'); await p.fill('#con_end', to); await p.press('#con_end', 'Tab');
			await look(p, free, 'con_items000cit_rnt_equipment_id');
			if (disc !== null) { await p.fill('#con_discount', String(disc)); await p.press('#con_discount', 'Tab'); }
			await p.waitForTimeout(200);
		};
		const c = await as('rnt_carl');
		await contract(c, day(60), day(62), null);
		expect(+(await c.inputValue('#con_discount')) === 5, 'standing discount of the customer: ' + await c.inputValue('#con_discount'));
		await c.fill('#con_discount', '15'); await c.press('#con_discount', 'Tab'); await c.waitForTimeout(200);
		const shown = parseFloat((await c.inputValue('#con_total')).replace(/,/g, ''));
		expect(Math.abs(shown - rate * 3 * 0.85) < 0.01, 'price while typing: ' + shown + ' / ' + rate * 3 * 0.85);
		await saved(c);
		const row = sql("SELECT CONCAT(rnt_contract_id, '|', con_status, '|', con_days, '|', con_total, '|', con_branch) FROM rnt_contract ORDER BY created_at DESC LIMIT 1").split('|');
		const id = row[0];
		expect(row[1] === 'approval' && row[2] === '3' && Math.abs(+row[3] - rate * 2.55) < 0.01 && row[4] === 'North', 'saved contract: ' + row.join('|'));
		// ---- a lower day rate instead of a discount needs the manager too; the status cannot be written from the browser
		await open(c, 'index.php?p=form&f=rntcontract&r=' + id); await ready(c);
		await c.fill('#con_discount', '0'); await c.press('#con_discount', 'Tab');
		await c.fill('#con_items000cit_rate', String(rate / 2)); await c.press('#con_items000cit_rate', 'Tab');
		await c.evaluate(() => { nuEnable('con_status'); nuSetValue('con_status', 'returned'); });
		await saved(c);
		expect(sql(`SELECT CONCAT(con_status, '|', CAST(con_discount AS SIGNED)) FROM rnt_contract WHERE rnt_contract_id = '${id}'`) === 'approval|0', 'half the day rate: ' + sql(`SELECT CONCAT(con_status, '|', CAST(con_discount AS SIGNED)) FROM rnt_contract WHERE rnt_contract_id = '${id}'`));
		await open(c, 'index.php?p=form&f=rntcontract&r=' + id); await ready(c);
		await c.fill('#con_items000cit_rate', String(rate)); await c.press('#con_items000cit_rate', 'Tab'); await c.fill('#con_discount', '15'); await c.press('#con_discount', 'Tab'); await saved(c);
		// ---- double booking: the same machine on an overlapping day
		await contract(c, day(62), day(64), 0);
		await saved(c);
		expect(/already booked/.test(await c.textContent('body')), 'double booking not refused');
		expect(sql('SELECT COUNT(*) FROM rnt_contract') === '101', 'double booking saved');
		await c.evaluate(() => { window.nuNextEdited && nuNextEdited(false); });
		// ---- calendar: a reservation moves with its price; locked fields of the record are not reported in the Debug results
		const res = sql("SELECT CONCAT(rnt_contract_id, '|', con_total) FROM rnt_contract WHERE con_status = 'reserved' ORDER BY con_start DESC LIMIT 1").split('|');
		const iso = (n) => day(n).split('.').reverse().join('-');
		const dbg = () => sql("SELECT COUNT(*) FROM zzzzsys_debug WHERE deb_flag = 'fieldaccess'"), dbg0 = dbg();
		const len = +sql(`SELECT con_days FROM rnt_contract WHERE rnt_contract_id = '${res[0]}'`);
		await open(c, 'index.php?p=form&f=rntcontract');
		const mv = await c.evaluate(async (x) => NuUtil.post('index.php?p=calendar', NuUtil.form(x)), { action: 'move', f: 'rntcontract', id: res[0], start: iso(90), end: iso(90 + len), allday: '1' });
		expect(mv.ok && sql(`SELECT CONCAT(con_start, '|', con_days, '|', con_total) FROM rnt_contract WHERE rnt_contract_id = '${res[0]}'`) === iso(90) + '|' + len + '|' + res[1], 'calendar move: ' + JSON.stringify(mv));
		expect(dbg() === dbg0, 'locked fields reported after a calendar move');
		// ---- manager: Approve in the bell
		const m = await as('rnt_mona');
		const ntf = sql(`SELECT zzzzsys_nunext_notification_id FROM zzzzsys_nunext_notification WHERE ref = 'rnt_contract:${id}' AND status = 'published'`);
		expect(ntf !== '', 'no notification for the manager');
		const act = await m.evaluate(async (n) => (await NuUtil.post('index.php?p=notifyapi', { action: 'act', id: n, i: 0, comment: 'fine' })), ntf);
		expect(act.ok, 'approve: ' + JSON.stringify(act));
		expect(sql(`SELECT CONCAT(con_status, '|', con_approved_by, '|', con_approval_note) FROM rnt_contract WHERE rnt_contract_id = '${id}'`) === 'reserved|rnt_mona|fine', 'not approved');
		// refuse the sample's own waiting contract on the form
		const wait = sql("SELECT rnt_contract_id FROM rnt_contract WHERE con_status = 'approval' ORDER BY con_number LIMIT 1");
		await open(m, 'index.php?p=form&f=rntcontract&r=' + wait); await ready(m);
		await m.click('.nuTab:has-text("Details")'); await m.click('#con_refuse'); await m.waitForTimeout(1500);
		expect(sql(`SELECT CONCAT(con_status, '|', CAST(con_discount AS SIGNED)) FROM rnt_contract WHERE rnt_contract_id = '${wait}'`) === 'reserved|10', 'refuse: ' + sql(`SELECT CONCAT(con_status, '|', CAST(con_discount AS SIGNED)) FROM rnt_contract WHERE rnt_contract_id = '${wait}'`));
		expect(sql(`SELECT status FROM zzzzsys_nunext_notification WHERE ref = 'rnt_contract:${wait}'`) === 'done', 'notification still open');
		// ---- warehouse, on the phone: hand over from the contract, take back with a damage
		const w = await as('rnt_wanda', { viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
		const hand = async (btn) => {
			await open(w, 'index.php?p=form&f=rntcontract&r=' + id); await ready(w);
			await w.click('.nuTab:has-text("Handovers")');
			await Promise.all([w.waitForURL(/f=rnthandover/), w.click('#' + btn)]); await w.waitForLoadState('networkidle'); await ready(w);
			await w.waitForFunction((i) => nuGetValue('han_rnt_contract_id') === i, id);
			await w.waitForTimeout(600);
		};
		await hand('con_out');
		expect(await w.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'handover wider than the phone');
		expect(await w.evaluate(() => nuGetValue('han_type')) === 'out' && await w.evaluate(() => document.getElementById('han_photo1_file').accept) === 'image/*', 'handover form');
		await w.check('#han_clean'); await saved(w);
		expect(sql(`SELECT con_status FROM rnt_contract WHERE rnt_contract_id = '${id}'`) === 'out' && sql(`SELECT eqp_status FROM rnt_equipment WHERE rnt_equipment_id = '${free}'`) === 'rented', 'not handed over: ' + (await w.textContent('body')).slice(0, 300));
		await hand('con_in');
		await w.selectOption('#han_condition', 'damaged'); await w.waitForTimeout(300);
		await saved(w);
		expect(sql(`SELECT con_status FROM rnt_contract WHERE rnt_contract_id = '${id}'`) === 'out' && /describe the damage/.test(await w.textContent('body')), 'damage without a description');
		await w.evaluate((e) => nuSetValue('han_rnt_equipment_id', e), free); await w.fill('#han_damage', 'Cracked <b>cover</b>');
		await w.evaluate(() => { document.querySelectorAll('.modal.show .btn-close, .nuMessage .btn-close').forEach((b) => b.click()); }); await w.waitForTimeout(400);
		await saved(w);
		const warn = w.locator('.modal.show .js-confirm-ok, .modal.show .btn-primary'); if (await warn.count()) { await warn.first().click(); await w.waitForLoadState('networkidle'); await w.waitForTimeout(700); }
		expect(sql(`SELECT CONCAT(con_status, '|', eqp_status) FROM rnt_contract, rnt_equipment WHERE rnt_contract_id = '${id}' AND rnt_equipment_id = '${free}'`) === 'returned|service', 'not taken back: '
			+ sql(`SELECT CONCAT(con_status, '|', eqp_status) FROM rnt_contract, rnt_equipment WHERE rnt_contract_id = '${id}' AND rnt_equipment_id = '${free}'`));
		const wo = sql(`SELECT rnt_workorder_id FROM rnt_workorder WHERE wor_rnt_equipment_id = '${free}' AND wor_status = 'open' AND wor_type = 'repair'`);
		expect(wo !== '', 'no work order');
		await done(w, 'warehouse');
		// ---- workshop: take it, finish it – the machine is available again
		const t = await as('rnt_theo');
		await open(t, 'index.php?p=form&f=rntworkorder&r=' + wo); await ready(t);
		await t.click('#wor_start'); await t.waitForTimeout(1500); await t.waitForLoadState('networkidle'); await ready(t);
		expect(sql(`SELECT CONCAT(wor_status, '|', wor_technician_id) FROM rnt_workorder WHERE rnt_workorder_id = '${wo}'`) === 'progress|rnt_theo', 'I take it');
		await t.selectOption('#wor_status', 'done'); await t.fill('#wor_result', 'New cover'); await saved(t);
		expect(sql(`SELECT eqp_status FROM rnt_equipment WHERE rnt_equipment_id = '${free}'`) === 'available' && sql(`SELECT COUNT(*) FROM rnt_workorder WHERE rnt_workorder_id = '${wo}' AND wor_done_at IS NOT NULL`) === '1', 'not finished');
		expect(await (await t.request.get(BASE + 'index.php?p=form&f=rntinvoice')).status() === 403, 'workshop sees invoices');
		await done(t, 'workshop');
		// ---- counter: invoice and its PDF; the purchase price is not in the page
		await open(c, 'index.php?p=form&f=rntcontract&r=' + id); await ready(c);
		await c.click('.nuTab:has-text("Invoices")');
		await Promise.all([c.waitForURL(/f=rntinvoice/), c.click('#con_invoice')]); await c.waitForLoadState('networkidle');
		const inv = sql(`SELECT CONCAT(rnt_invoice_id, '|', inv_net, '|', inv_total) FROM rnt_invoice WHERE inv_rnt_contract_id = '${id}'`).split('|');
		expect(Math.abs(+inv[1] - rate * 2.55) < 0.01 && Math.abs(+inv[2] - rate * 2.55 * 1.1) < 0.011 && sql(`SELECT COUNT(*) FROM rnt_invoice_item WHERE iit_rnt_invoice_id = '${inv[0]}'`) === '2', 'invoice: ' + inv.join('|'));
		await open(c, 'index.php?p=form&f=rntequipment&r=' + free);
		await c.waitForSelector('#rntQrBox img', { timeout: 8000 });
		expect(await c.locator('input#eqp_price').count() === 0, 'purchase price is in the page');
		await done(c, 'counter');
		// ---- customer: own contracts only, no internal notes, no foreign record, the invoice as PDF
		const b = await as('rnt_bella');
		await open(b, 'index.php?p=form&f=rntcontract');
		const own = sql("SELECT COUNT(*) FROM rnt_contract WHERE con_rnt_customer_id = 'rnt_cus_01'");
		expect(((await b.textContent('body')).match(/Total:\s*(\d+)/) || [])[1] === own, 'customer list');
		await open(b, 'index.php?p=form&f=rntcontract&r=' + id);
		expect(await b.locator('#con_internal').count() === 0 && await b.locator('#nuSaveButton').count() === 0, 'customer: internal notes / Save');
		await open(b, 'index.php?p=form&f=rntcontract&r=' + sql("SELECT rnt_contract_id FROM rnt_contract WHERE con_rnt_customer_id = 'rnt_cus_02' LIMIT 1"));
		expect(/another customer|no longer exists/.test(await b.content()), 'customer opened a foreign contract');
		await done(b, 'customer');
		// ---- nightly job: work orders for the services that are due, once
		await open(m, 'index.php?p=home');
		const n0 = +sql("SELECT COUNT(*) FROM rnt_workorder WHERE wor_type = 'service' AND wor_status = 'open'");
		const night = () => require('child_process').execFileSync('php', ['nucron.php', 'run', 'rnt_nightly', '--user=rnt_mona'], { cwd: SITE }).toString();
		night(); const n1 = +sql("SELECT COUNT(*) FROM rnt_workorder WHERE wor_type = 'service' AND wor_status = 'open'"); night();
		expect(n0 === 0 && n1 >= 3 && +sql("SELECT COUNT(*) FROM rnt_workorder WHERE wor_type = 'service' AND wor_status = 'open'") === n1, 'nightly job: ' + n0 + ' → ' + n1);
		await done(m, 'manager');
		expect(!errs.length, errs.join(' · '));
		// ---- remove: nothing stays
		php("NuSampleSet::remove('rental');");
		const left = [['zzzzsys_form', 'sfo_code'], ['zzzzsys_object', 'zzzzsys_object_id'], ['zzzzsys_php', 'zzzzsys_php_id'], ['zzzzsys_browse', 'zzzzsys_browse_id'], ['zzzzsys_user', 'zzzzsys_user_id'], ['zzzzsys_access_form', 'slf_zzzzsys_form_id'],
			['zzzzsys_nunext_project_item', 'ref'], ['zzzzsys_nunext_export', 'code'], ['zzzzsys_nunext_user_field', 'code'], ['zzzzsys_nunext_notification', 'ref'], ['zzzzsys_nunext_notification_user', 'user_id'], ['zzzzsys_nunext_notification', 'created_by_id']]
			.filter(([tb, col]) => sql(`SELECT COUNT(*) FROM ${tb} WHERE SUBSTRING(${col}, 1, 3) = 'rnt'`) !== '0').map((x) => x.join('.'));
		expect(!left.length, 'left after Remove: ' + left.join(', '));
	} finally {
		if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'rnthome'") === '1') php("NuSampleSet::remove('rental');");
		if (was) php("NuSampleSet::install('rental');");
	}
};

// the rental sample, second version: availability board (custom page), guided tour, webhook and REST API client – both switched off when it is installed
T.sample_rental_board = async (s) => {
	if (!SITE) { s.skip = 'needs SITE'; return; }
	const php = (code) => require('child_process').execFileSync('php', ['-r', 'chdir(' + JSON.stringify(SITE) + "); require 'core/nuapp.php'; " + code]).toString();
	const was = sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'rnthome'") === '1';
	const ready = (p) => p.waitForFunction(() => window.nuGetValue && document.readyState === 'complete');
	const day = (n) => { const d = new Date(sql('SELECT CURRENT_DATE') + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
	const crypto = require('crypto'), port = 8767, log = path.join(os.tmpdir(), 'e2e-rnt-' + Date.now() + '.log');
	let srv = null;
	try {
		if (was) php("NuSampleSet::remove('rental');");
		const pw = JSON.parse(php("echo json_encode(NuSampleSet::install('rental'));"));
		expect(!('rnt_shop' in pw), 'the service user is listed with a password');
		// ---- board: rights on the server
		const data = (p, q) => p.request.get(BASE + 'index.php?p=page&f=rntboard&action=data&' + q, { headers: { Accept: 'application/json' } });
		const w = await login('rnt_wanda', pw.rnt_wanda), t = await login('rnt_theo', pw.rnt_theo), b = await login('rnt_bella', pw.rnt_bella);
		const r = await data(w, 'from=' + day(0) + '&days=28');
		const j = await r.json();
		expect(r.status() === 200 && j.machines.length > 10 && j.machines.every((m) => m.branch === 'North') && j.bars.every((x) => j.machines.some((m) => m.id === x.machine)), 'warehouse: own branch only');
		expect((await data(t, 'from=' + day(0))).status() === 403 && (await data(b, 'from=' + day(0))).status() === 403, 'board for workshop / customer');
		expect((await data(w, "from=2027-01-01'--")).status() === 400, 'bad date not refused');
		await t.context().close(); await w.context().close();
		// ---- counter: who is free → Reserve → the new contract has days and machine
		const c = await login('rnt_carl', pw.rnt_carl);
		await open(c, 'index.php?p=form&f=rntboard');
		const f = c.frameLocator('#nuPageFrame');
		await f.locator('tr[data-id]').first().waitFor();
		expect(await f.locator('tr[data-id]').count() === 35 && await f.locator('a.item').count() > 10, 'rows / bars');
		await f.locator('#freeFrom').fill(day(70)); await f.locator('#freeTo').fill(day(72)); await f.locator('#freeForm button[type=submit]').click();
		await f.locator('a:text-is("Reserve")').first().waitFor();
		expect(/35 machines are free/.test(await f.locator('#count').textContent()), 'free machines: ' + await f.locator('#count').textContent());
		// another week on the board: still the answer for the days asked for
		for (const i of [1, 2]) { await f.locator('#next').click(); await c.waitForTimeout(600); expect(/35 machines are free/.test(await f.locator('#count').textContent()), i + ' week(s) on: ' + await f.locator('#count').textContent()); }
		// more than 8 weeks: said, not cut
		await f.locator('#freeTo').fill(day(70 + 56)); await f.locator('#freeForm button[type=submit]').click();
		expect(/At most 56 days/.test(await f.locator('#freeTo').evaluate((e) => e.validationMessage)) && await f.locator('#freeTo').inputValue() === day(126), 'long period: ' + await f.locator('#freeTo').inputValue());
		await f.locator('#freeTo').fill(day(70 + 55)); await f.locator('#freeForm button[type=submit]').click(); await c.waitForTimeout(700);
		expect((await f.locator('#count').textContent()).includes(day(125).split('-').reverse().join('.')), '8 weeks: ' + await f.locator('#count').textContent());
		await f.locator('#freeTo').fill(day(72)); await f.locator('#freeForm button[type=submit]').click(); await c.waitForTimeout(700);
		await Promise.all([c.waitForURL(/rnt_machine=/), f.locator('tr[data-id=rnt_eqp_01] a:text-is("Reserve")').click()]); await ready(c);
		await c.waitForFunction(() => nuGetValue('con_items000cit_rnt_equipment_id') === 'rnt_eqp_01' && nuGetValue('con_total') !== '');
		expect(await c.inputValue('#con_start') === day(70).split('-').reverse().join('.') && await c.inputValue('#con_total') === '435.00', 'prefilled contract: ' + await c.inputValue('#con_start') + ' ' + await c.inputValue('#con_total'));
		await c.evaluate(() => { window.onbeforeunload = null; });
		await c.context().close();
		// ---- tour of the customer: every step frames something, it goes on over pages, Back and End work
		// code of the application shortens the address after loading: the tour still knows its pages
		const cl = await b.context().newPage();
		await cl.addInitScript(() => addEventListener('DOMContentLoaded', () => history.replaceState(null, '', location.pathname)));
		await open(cl, 'index.php?p=form&f=rnthome&tour=1');
		for (let i = 1; i < 4; i++) {
			await cl.waitForSelector('.nuTour .btn-primary'); await cl.waitForTimeout(700);
			const c = await cl.evaluate(() => [location.search, document.querySelector('.nuTourStep').textContent, document.querySelectorAll('.nuTour .btn-primary').length, document.querySelector('.nuTourRing') !== null].join('|'));
			expect(new RegExp('^\\|Step ' + i + ' .*\\|1\\|true$').test(c), 'tour with a shortened address, step ' + i + ': ' + c);
			await cl.click('.nuTour .btn-primary');
		}
		await cl.close();
		await open(b, 'index.php?p=form&f=rnthome&tour=1');
		let titles = [];
		for (let i = 0; i < 12; i++) {
			await b.waitForSelector('.nuTour'); await b.waitForFunction(() => { const x = document.querySelector('.nuTourRing'); return x && !x.hidden; }, null, { timeout: 9000 });
			titles.push(await b.textContent('.nuTourTitle'));
			if (i === 1) { await b.click('.nuTour button:text-is("Back")'); await b.waitForFunction((x) => (document.querySelector('.nuTourTitle') || {}).textContent === x, titles[0]); await b.click('.nuTour .btn-primary'); await b.waitForFunction((x) => (document.querySelector('.nuTourTitle') || {}).textContent === x, titles[1]); await ready(b); }
			const last = await b.locator('.nuTour button:text-is("Finish")').count() === 1;
			await b.click('.nuTour .btn-primary');
			if (last) break;
			await b.waitForFunction((x) => { const e = document.querySelector('.nuTourTitle'); return e && e.textContent !== x; }, titles[titles.length - 1]);
		}
		expect(titles.length === 5 && await b.locator('.nuTour').count() === 0, 'tour: ' + titles.join(', '));
		await open(b, 'index.php?p=form&f=rntinvoice');
		expect(await b.locator('.nuTour').count() === 0, 'tour still there after Finish');
		// titles and texts are text, other addresses are never opened
		await b.evaluate(() => nuTourStart([{ title: '<img src=x onerror=window.bad=1>', text: '<b>x</b>' }]));
		await b.waitForSelector('.nuTour');
		expect(await b.locator('.nuTour img, .nuTour b').count() === 0 && !(await b.evaluate(() => window.bad)), 'HTML in a tour');
		await b.keyboard.press('Escape');
		expect(await b.locator('.nuTour').count() === 0, 'Esc ends the tour');
		await b.evaluate(() => nuTourStart([{ page: 'https://example.com/?p=form&f=rntcontract', title: 'x' }]));
		await b.waitForURL(/f=rntcontract/);
		expect(b.url().startsWith(BASE), 'tour left nuBuilder Next: ' + b.url());
		await b.context().close();
		// ---- REST API: switched off at first; then the web shop reads machines and reserves one – no discount, no double booking, no notes
		const api = async (m, p, body, tok) => { const x = await s.ga.request.fetch(BASE + 'api.php/v1/' + p, { method: m, headers: tok ? { Authorization: 'Bearer ' + tok } : {}, data: body }); let d = null; try { d = await x.json(); } catch (e) { /* 204 */ } return { s: x.status(), d }; };
		const apiOn = (await api('POST', 'token', {})).s !== 404;                // $nuConfigApi is off on the SQLite site
		if (apiOn) {
		const client = () => JSON.parse(php("$c = nu_db()->one(\"SELECT * FROM zzzzsys_nunext_api_client WHERE user_id = 'rnt_shop'\"); echo json_encode(['active' => $c['active'], 'id' => $c['client_id'], 'secret' => NuApiClient::rotate($c['zzzzsys_nunext_api_client_id'], 0)]);"));
		const k = client();
		const token = () => api('POST', 'token', { grant_type: 'client_credentials', client_id: k.id, client_secret: k.secret });
		expect(k.active === '0' && (await token()).s === 401, 'API client works before it is switched on');
		sql("UPDATE zzzzsys_nunext_api_client SET active = '1' WHERE user_id = 'rnt_shop'");
		const tk = (await token()).d.access_token;
		expect(!!tk, 'no token');
		const eq = await api('GET', 'forms/rnt_equipment/records?limit=3', null, tk);
		expect(eq.s === 200 && eq.d.data.length === 3 && !JSON.stringify(eq.d).includes('eqp_price'), 'machines / purchase price: ' + JSON.stringify(eq).slice(0, 300));
		const order = (x) => api('POST', 'forms/rnt_contract/records', { con_rnt_customer_id: 'rnt_cus_10', con_start: day(75), con_end: day(77), con_branch: 'North', con_delivery: 'pickup', con_items: [{ cit_rnt_equipment_id: 'rnt_eqp_02' }], ...x }, tk);
		expect((await order({ con_discount: '50' })).s === 422 && (await order({ con_items: [{ cit_rnt_equipment_id: 'rnt_eqp_02', cit_rate: '1' }] })).s === 422, 'the web shop sets a price');
		const made = await order({});
		expect(made.s === 201, 'contract: ' + JSON.stringify(made).slice(0, 400));
		const row = sql("SELECT CONCAT(con_status, '|', con_days, '|', CAST(con_total AS SIGNED)) FROM rnt_contract WHERE con_rnt_customer_id = 'rnt_cus_10' ORDER BY created_at DESC LIMIT 1");
		expect(row === 'reserved|3|435', 'contract of the web shop: ' + row);
		expect(made.d.data ? !('con_internal' in made.d.data) : !JSON.stringify(made.d).includes('con_internal'), 'internal notes in the answer');
		const twice = await order({ con_start: day(77), con_end: day(78) });
		expect(twice.s === 422 && /already booked/.test(JSON.stringify(twice.d)), 'double booking: ' + JSON.stringify(twice).slice(0, 300));
		expect((await api('GET', 'forms/rnt_invoice/records', null, tk)).s === 403, 'the web shop reads invoices');
		}
		// ---- webhook: switched off at first; then a handover is reported, signed, without the customer's name
		srv = require('child_process').spawn('python3', ['-I', path.join(__dirname, 'fakehook.py'), String(port), log], { stdio: 'ignore' });
		const lines = () => fs.existsSync(log) ? fs.readFileSync(log, 'utf8').trim().split('\n').filter(Boolean).map((l) => JSON.parse(l)) : [];
		expect(sql("SELECT active FROM zzzzsys_nunext_webhook WHERE name = 'Rental: handovers'") === '0', 'webhook is switched on');
		const secret = php(`NuWebhook::setSettings(true); foreach (NuWebhook::all() as $w) if ($w['name'] === 'Rental: handovers') { [, $e, $sec] = NuWebhook::save(['active' => true, 'new_secret' => true, 'url' => 'http://127.0.0.1:${port}/ok'] + $w, $w['id']); echo $sec; }`).trim();
		expect(secret.length === 48, 'webhook: ' + secret);
		const con = sql("SELECT rnt_contract_id FROM rnt_contract WHERE con_status = 'reserved' ORDER BY con_start LIMIT 1");
		await open(s.ga, 'index.php?p=form&f=rnthandover&r=-1'); await ready(s.ga);
		await s.ga.evaluate((i) => nuGetLookupId(i, 'han_rnt_contract_id'), con); await s.ga.waitForFunction((i) => nuGetValue('han_rnt_contract_id') === i, con); await s.ga.waitForTimeout(500);
		await save(s.ga);
		for (let i = 0; i < 40 && !lines().length; i++) await s.ga.waitForTimeout(150);
		const l = lines()[0], p0 = l ? JSON.parse(l.body) : {};
		expect(l && l.headers['x-nunext-signature'] === 'sha256=' + crypto.createHmac('sha256', secret).update(l.headers['x-nunext-timestamp'] + '.' + l.body).digest('hex'), 'webhook not sent / signature');
		expect(p0.event === 'record.inserted' && p0.data.han_type === 'out' && p0.data.han_rnt_contract_id === con && !('han_person' in p0.data), 'payload: ' + JSON.stringify(p0));
		// ---- refresh leaves one of each (switched off again), remove leaves none
		php("NuSampleSet::install('rental');");
		expect(sql("SELECT CONCAT(COUNT(*), MAX(active)) FROM zzzzsys_nunext_webhook WHERE name = 'Rental: handovers'") === '10' && sql("SELECT CONCAT(COUNT(*), MAX(active)) FROM zzzzsys_nunext_api_client WHERE user_id = 'rnt_shop'") === '10', 'after Refresh');
		php("NuSampleSet::remove('rental');");
		expect(sql("SELECT COUNT(*) FROM zzzzsys_nunext_webhook WHERE name = 'Rental: handovers'") === '0' && sql("SELECT COUNT(*) FROM zzzzsys_nunext_webhook_call WHERE form_id = 'rnthandover'") === '0'
			&& sql("SELECT COUNT(*) FROM zzzzsys_nunext_api_client WHERE user_id = 'rnt_shop'") === '0' && sql("SELECT COUNT(*) FROM zzzzsys_user WHERE zzzzsys_user_id = 'rnt_shop'") === '0'
			&& sql("SELECT COUNT(*) FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = 'rntboard'") === '0', 'left after Remove');
	} finally {
		if (srv) srv.kill();
		php("NuWebhook::setSettings(false); if (nu_db()->value(\"SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'rnthome'\")) NuSampleSet::remove('rental');" + (was ? " NuSampleSet::install('rental');" : ''));
		if (fs.existsSync(log)) fs.unlinkSync(log);
	}
};

T.sample_ticket_suggest = async (s) => {
	// the ticket sample shows suggestions while typing: the subject of a ticket offers the subjects of earlier tickets
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM zzzzsys_object WHERE zzzzsys_object_id = 'tkto034'") !== '1') { s.skip = 'ticket sample not installed'; return; }
	const def = JSON.parse(fs.readFileSync(path.join(__dirname, '..', '..', 'install', 'samples', 'ticket.json'), 'utf8'));
	const row = def.rows.find((r) => r[0] === 'zzzzsys_object' && r[1].zzzzsys_object_id === 'tkto034')[1];
	const cfg = JSON.parse(row.sob_all_json).nunext.suggest;
	expect(def.version >= 10 && cfg && cfg.src === 'sql' && /#term#/.test(cfg.sql), 'sample file has the suggestion: ' + JSON.stringify(cfg));
	const keep = sql("SELECT IFNULL(sob_all_json, '') FROM zzzzsys_object WHERE zzzzsys_object_id = 'tkto034'");
	const put = (v) => sql("UPDATE zzzzsys_object SET sob_all_json = " + (v === '' ? 'NULL' : "'" + v.replace(/\\/g, '\\\\').replace(/'/g, "''") + "'") + " WHERE zzzzsys_object_id = 'tkto034'");
	const subj = sql("SELECT tic_subject FROM tkt_ticket WHERE CHAR_LENGTH(tic_subject) > 8 ORDER BY tic_subject LIMIT 1");
	const word = subj.slice(2, 6);
	const n = Number(sql("SELECT COUNT(DISTINCT tic_subject) FROM tkt_ticket WHERE tic_subject LIKE '%" + word.replace(/'/g, "''") + "%'"));
	try {
		put(row.sob_all_json);
		await open(p, 'index.php?p=form&f=tktticket&r=-1'); await p.waitForSelector('#nuSaveButton');
		await p.click('#tic_subject'); await p.keyboard.type(word, { delay: 40 }); await p.waitForSelector('.nuSuggestList:not([hidden]) .nuSuggestItem');
		const shown = await p.locator('.nuSuggestList:not([hidden]) .nuSuggestItem').count();
		expect(shown === Math.min(n, cfg.max) && shown >= 1, 'subjects offered: ' + shown + ' of ' + n);
		await p.keyboard.press('ArrowDown'); await p.keyboard.press('Enter'); await p.waitForTimeout(200);
		expect((await p.inputValue('#tic_subject')).includes(word), 'subject taken: ' + await p.inputValue('#tic_subject'));
		await p.evaluate(() => nuHasNotBeenEdited());
	} finally { put(keep); }
};

T.sample_ticket_details = async (s) => {
	// ticket sample version 11: the tickets list has row details – ▸ opens the hidden columns Description, Channel, Created
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'tktticket'") !== '1') { s.skip = 'ticket sample not installed'; return; }
	const def = JSON.parse(fs.readFileSync(path.join(__dirname, '..', '..', 'install', 'samples', 'ticket.json'), 'utf8'));
	const form = def.rows.find((r) => r[0] === 'zzzzsys_form' && r[1].zzzzsys_form_id === 'tktticket')[1];
	const cols = def.rows.filter((r) => r[0] === 'zzzzsys_browse' && ['tkt_br_017', 'tkt_br_018', 'tkt_br_019'].includes(r[1].zzzzsys_browse_id)).map((r) => r[1]);
	expect(def.version >= 11 && JSON.parse(form.sfo_json).nunext.details.cols === true && cols.length === 3 && cols.every((c) => c.sbr_width === 0), 'sample file has the row details');
	const q = (v) => v === null ? 'NULL' : typeof v === 'number' ? String(v) : "'" + String(v).replace(/\\/g, '\\\\').replace(/'/g, "''") + "'";
	const keep = sql("SELECT IFNULL(sfo_json, '') FROM zzzzsys_form WHERE zzzzsys_form_id = 'tktticket'");
	const had = sql("SELECT COUNT(*) FROM zzzzsys_browse WHERE zzzzsys_browse_id IN ('tkt_br_017', 'tkt_br_018', 'tkt_br_019')");
	try {
		sql('UPDATE zzzzsys_form SET sfo_json = ' + q(form.sfo_json) + " WHERE zzzzsys_form_id = 'tktticket'");
		if (had === '0') cols.forEach((c) => sql('INSERT INTO zzzzsys_browse (' + Object.keys(c).join(', ') + ') VALUES (' + Object.values(c).map(q).join(', ') + ')'));
		await open(p, 'index.php?p=form&f=tktticket');
		await p.locator("#nuBrowseTable tbody tr.nuBrowseRow .nuDetBtn").first().click();
		await p.waitForSelector('tr.nuDetRow .nuDetCols');
		const txt = await p.textContent('tr.nuDetRow .nuDetCols');
		expect(/Description/.test(txt) && /Channel/.test(txt) && /Created/.test(txt), 'details: ' + txt.slice(0, 300));
		s.result = txt.slice(0, 200);
	} finally {
		sql('UPDATE zzzzsys_form SET sfo_json = ' + (keep === '' ? 'NULL' : q(keep)) + " WHERE zzzzsys_form_id = 'tktticket'");
		if (had === '0') sql("DELETE FROM zzzzsys_browse WHERE zzzzsys_browse_id IN ('tkt_br_017', 'tkt_br_018', 'tkt_br_019')");
	}
};

T.sample_changes = async (s) => {
	// 0.8.1256: Sample data shows the change history of each sample (tab Changes) and, when outdated, what Refresh brings
	const p = s.ga;
	const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplehome'");
	if (!fid) { s.skip = 'no sales sample'; return; }
	const json0 = sql("SELECT sfo_json FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplehome'");
	const q = (v) => "'" + String(v).replace(/\\/g, '\\\\').replace(/'/g, "''") + "'";
	const j = JSON.parse(json0); const cur = j.nunext.sample.version;
	j.nunext.sample.version = cur - 3;
	sql('UPDATE zzzzsys_form SET sfo_json = ' + q(JSON.stringify(j)) + " WHERE zzzzsys_form_id = 'samplehome'");
	try {
		await open(p, 'index.php?p=sample&s=sales');
		const r = await p.evaluate(() => ({
			whats: [...document.querySelectorAll('#smpSet_sales .smpWhatsNew .smpChg')].map(li => +li.dataset.v),
			all: document.querySelectorAll('#smp_sales_changes .smpChg').length,
			newBadges: document.querySelectorAll('#smp_sales_changes .smpChgNew').length,
			tab: !!document.getElementById('smp_sales_changes_tab'),
			ticketTab: document.querySelectorAll('#smp_ticket_changes .smpChg').length,
		}));
		expect(r.tab, 'no Changes tab');
		expect(JSON.stringify(r.whats) === JSON.stringify([cur, cur - 1, cur - 2]), 'what Refresh brings: ' + JSON.stringify(r.whats));
		expect(r.all >= 20 && r.newBadges === 3, 'history: ' + JSON.stringify(r));
		expect(r.ticketTab >= 10, 'ticket sample history missing: ' + r.ticketTab);
		s.result = r;
	} finally {
		sql('UPDATE zzzzsys_form SET sfo_json = ' + q(json0) + " WHERE zzzzsys_form_id = 'samplehome'");
	}
};

// records over the REST API (0.8.1337): /v1/forms, /v1/forms/{form}/records[/{id}] through the form's own path (rights, validation,
// Before / After Save, sub-form rows, ETag), filters / sort / include / expand, and /v1/openapi.json for the client's scopes
T.api_records = async (s) => {
	const p = s.ga;
	const carla = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_carla'");
	const ben = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'");
	const api = BASE.replace(/index\.php$/, '') + 'api.php/v1';
	const token = async (ref, scope) => {
		await open(p, 'index.php?p=apiplayground');
		return p.evaluate(async ([url, ref, scope]) => {
			const csrf = document.querySelector('[data-csrf]').getAttribute('data-csrf');
			const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify({ action: 'token', client_ref: ref, scope }) });
			return ((await r.json()).token || {}).access_token || '';
		}, [BASE + 'index.php?p=apiplayground', ref, scope]);
	};
	const call = async (tok, method, path, body, headers) => {
		const r = await fetch(api + path, { method, headers: Object.assign({ Authorization: 'Bearer ' + tok }, body !== undefined ? { 'Content-Type': 'application/json' } : {}, headers || {}), body: body !== undefined ? JSON.stringify(body) : undefined });
		const txt = await r.text();
		let j = null; try { j = JSON.parse(txt); } catch (e) { j = txt; }
		return { s: r.status, j, h: r.headers };
	};
	try {
		sql("INSERT INTO zzzzsys_nunext_api_client (zzzzsys_nunext_api_client_id, name, client_id, scopes, user_id, active, rate_limit, created_at) VALUES ('e2erecapi','E2E records','nk_e2erec','[\"records:read\",\"records:write\"]','" + carla + "','1',1000,NOW())");
		sql("INSERT INTO zzzzsys_nunext_api_client (zzzzsys_nunext_api_client_id, name, client_id, scopes, user_id, active, rate_limit, created_at) VALUES ('e2erecapi2','E2E records read','nk_e2erec2','[\"records:read\"]','" + ben + "','1',1000,NOW())");
		const tok = await token('e2erecapi', 'records:read records:write');
		expect(tok !== '', 'token');
		let r = await call(tok, 'GET', '/forms');
		expect(r.s === 200 && r.j.data.some(f => f.code === 'sample_order' && f.rights.delete) && !r.j.data.some(f => /^nu/.test(f.id)), 'forms: ' + JSON.stringify(r.j).slice(0, 300));
		r = await call(tok, 'GET', '/forms/nuuser/records');
		expect(r.s === 404, 'Forte system forms are not served: ' + r.s);
		r = await call(tok, 'GET', '/forms/sample_order');
		expect(r.s === 200 && r.j.fields.some(f => f.name === 'ord_number') && r.j.subforms.some(x => x.name === 'sample_items' && x.fields.length > 0), 'form fields + sub-forms');
		// list: filters, sort, fields, expand
		const cust = sql("SELECT ord_sample_customer_id FROM sample_order WHERE ord_sample_customer_id IS NOT NULL GROUP BY ord_sample_customer_id ORDER BY COUNT(*) DESC LIMIT 1");
		const n = parseInt(sql("SELECT COUNT(*) FROM sample_order WHERE ord_sample_customer_id = '" + cust + "'"), 10);
		r = await call(tok, 'GET', '/forms/sample_order/records?ord_sample_customer_id=' + cust + '&sort=-ord_number&limit=2&fields=ord_number,ord_sample_customer_id&expand=ord_sample_customer_id,ord_sample_customer_id');     // named twice = once
		expect(r.s === 200 && r.j.meta.total === n && r.j.data.length === Math.min(2, n), 'filtered list: ' + JSON.stringify(r.j).slice(0, 300));
		expect(r.j.data[0].ord_sample_customer_id && r.j.data[0].ord_sample_customer_id.id === cust && r.j.data[0].ord_sample_customer_id.description !== undefined && r.j.data[0].ord_date === undefined, 'fields + expanded lookup');
		if (r.j.data.length === 2) expect(String(r.j.data[0].ord_number) >= String(r.j.data[1].ord_number), 'sorted descending');
		r = await call(tok, 'GET', '/forms/sample_order/records?nope=1');
		expect(r.s === 422, 'unknown filter → 422');
		r = await call(tok, 'GET', '/forms/sample_order/records?ord_number[like]=zzzzz_none');
		expect(r.s === 200 && r.j.meta.total === 0, 'like filter');
		// create with sub-form rows
		const prod = sql("SELECT sample_product_id FROM sample_product LIMIT 1");
		const itemFields = (await call(tok, 'GET', '/forms/sample_order')).j.subforms.find(x => x.name === 'sample_items').fields.map(f => f.name);
		const row = {}; row.ori_sample_product_id = prod; row.ori_qty = '2'; expect(itemFields.includes('ori_qty'), 'item fields: ' + itemFields);
		r = await call(tok, 'POST', '/forms/sample_order/records', { ord_number: 'E2E-API-1', ord_sample_customer_id: cust, ord_date: '2026-11-19', sample_items: [row] });
		expect(r.s === 201 && r.j.id && r.j.ord_number === 'E2E-API-1' && /\/records\//.test(r.h.get('location') || '') && r.h.get('etag'), 'created: ' + r.s + ' ' + JSON.stringify(r.j).slice(0, 400));
		const id = String(r.j.id);
		expect(Array.isArray(r.j.sample_items) && r.j.sample_items.length === 1, 'sub-form row saved');
		const itemId = r.j.sample_items[0].id;
		// unknown / read-only fields
		r = await call(tok, 'POST', '/forms/sample_order/records', { ord_number: 'X', nope: 1, ord_qty_total: 3 });
		expect(r.s === 422 && r.j.errors.some(e => e.field === 'nope') && r.j.errors.some(e => e.field === 'ord_qty_total'), 'unknown + read only → 422');
		// PATCH needs If-Match; changes only the fields sent; sub-form row changed / added / deleted
		r = await call(tok, 'PATCH', '/forms/sample_order/records/' + id, { ord_note: 'via API' });
		expect(r.s === 428, 'If-Match required');
		const g = await call(tok, 'GET', '/forms/sample_order/records/' + id);
		expect(g.s === 200 && g.j.sample_items.length === 1, 'read one with sub-form rows');
		r = await call(tok, 'PATCH', '/forms/sample_order/records/' + id, { sample_items: [{ id: itemId, _delete: true }] }, { 'If-Match': g.h.get('etag') });
		expect(r.s === 422 && r.j.errors.some(e => /item/i.test(e.message)), 'Before Save of the form refuses (no item left): ' + r.s + ' ' + JSON.stringify(r.j).slice(0, 200));
		r = await call(tok, 'PATCH', '/forms/sample_order/records/' + id, { ord_note: 'via API', sample_items: [{ id: itemId, _delete: true }, { ori_sample_product_id: prod, ori_qty: '3' }] }, { 'If-Match': g.h.get('etag') });
		expect(r.s === 200 && r.j.ord_note === 'via API' && r.j.ord_number === 'E2E-API-1' && r.j.sample_items.length === 1 && parseFloat(r.j.sample_items[0].ori_qty) === 3 && r.j.sample_items[0].id !== itemId, 'patched: ' + r.s + ' ' + JSON.stringify(r.j).slice(0, 300));
		r = await call(tok, 'PATCH', '/forms/sample_order/records/' + id, { ord_note: 'old etag' }, { 'If-Match': g.h.get('etag') });
		expect(r.s === 412, 'stale ETag → 412');
		r = await call(tok, 'PATCH', '/forms/sample_order/records/' + id, ['ord_note'], { 'If-Match': '*' });
		expect(r.s === 400 && /object/.test(r.j.title), 'a list as body → 400: ' + r.s + ' ' + JSON.stringify(r.j));
		// somebody else changes the record while Before Delete runs: not deleted
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'sample_order'").trim(), bd0 = sql(`SELECT COUNT(*) FROM zzzzsys_php WHERE zzzzsys_php_id = '${fid}_BD'`).trim();
		if (bd0 === '0') {
			sql(`INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_php) VALUES ('${fid}_BD', '${fid}_BD', 'sleep(2);')`);
			const tag = (await call(tok, 'GET', '/forms/sample_order/records/' + id)).h.get('etag');
			const running = call(tok, 'DELETE', '/forms/sample_order/records/' + id, undefined, { 'If-Match': tag });
			await p.waitForTimeout(900);
			sql(`UPDATE sample_order SET ord_note = 'meanwhile' WHERE sample_order_id = '${id}'`);
			r = await running;
			sql(`DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = '${fid}_BD'`);
			expect(r.s === 412 && sql(`SELECT COUNT(*) FROM sample_order WHERE sample_order_id = '${id}'`).trim() === '1', 'changed while it ran → 412: ' + r.s);
		}
		// a read-only client: no writes; another service user without the delete right
		const tok2 = await token('e2erecapi2', 'records:read');
		r = await call(tok2, 'DELETE', '/forms/sample_order/records/' + id, undefined, { 'If-Match': '*' });
		expect(r.s === 403 && /records:write/.test(r.j.title), 'scope records:write needed: ' + r.s);
		// OpenAPI
		r = await call(tok, 'GET', '/openapi.json');
		expect(r.s === 200 && r.j.openapi === '3.1.0' && r.j.paths['/v1/forms/sample_order/records'] && r.j.paths['/v1/forms/sample_order/records/{id}'].patch && r.j.components.schemas.sample_order && !r.j.paths['/v1/users'], 'openapi: ' + Object.keys(r.j.paths || {}).slice(0, 6));
		r = await call(tok2, 'GET', '/openapi.json');
		expect(r.s === 200 && r.j.paths['/v1/forms/sample_order/records'].get && !r.j.paths['/v1/forms/sample_order/records'].post, 'openapi of a read-only client has no POST');
		// delete
		const cur = await call(tok, 'GET', '/forms/sample_order/records/' + id);
		r = await call(tok, 'DELETE', '/forms/sample_order/records/' + id, undefined, { 'If-Match': cur.h.get('etag') });
		expect(r.s === 204 && sql("SELECT COUNT(*) FROM sample_order WHERE sample_order_id = '" + id + "'") === '0', 'deleted: ' + r.s);
		r = await call(tok, 'GET', '/forms/sample_order/records/' + id);
		expect(r.s === 404, 'gone');
	} finally {
		sql("DELETE FROM sample_order_item WHERE ori_sample_order_id IN (SELECT sample_order_id FROM sample_order WHERE ord_number LIKE 'E2E-API%')");
		sql("DELETE FROM sample_order WHERE ord_number LIKE 'E2E-API%'");
		sql("DELETE FROM zzzzsys_nunext_api_token WHERE client_ref IN ('e2erecapi', 'e2erecapi2')");
		sql("DELETE FROM zzzzsys_nunext_api_client WHERE zzzzsys_nunext_api_client_id IN ('e2erecapi', 'e2erecapi2')");
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.sample_tile_icons = async (s) => {                   // 0.8.1416: every tile of the sample start page has an icon (Excel tiles too)
	const p = s.ga;
	const home = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'sample_home'");
	if (!home) { s.skip = 'no sample data'; return; }
	if (!sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = '" + home + "' AND sfo_style LIKE '%home_xlsx_pss::before%'") * 1) { s.skip = 'sample data older than version 26'; return; }
	await open(p, 'index.php?p=form&f=' + home + '&r=-1');
	const no = await p.evaluate(() => [...document.querySelectorAll('.btn.nuRunButton.sampleTile')]
		.filter((b) => !b.querySelector('i') && !/["'].+["']/.test(getComputedStyle(b, '::before').content)).map((b) => b.id));
	expect(no.length === 0, 'tiles without an icon: ' + no.join(', '));
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// App cloner: the run log is shown while it runs (it was cut off once pages were compressed); SQLite source: a copy into another
// SQLite file, into a MySQL / MariaDB database (needs CL_DB, a database the MySQL user nu may create / fill) and the SQL file
T.app_cloner_run = async (s) => {
	const p = s.ga;
	const form = async () => {
		await open(p, 'index.php?p=appcloner&id=new');
		if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, 'index.php?p=appcloner&id=new'); }
	};
	const run = async (db, action, mode, login) => {
		await form();
		await p.fill('#acDb', db);
		if (login) for (const [k, v] of Object.entries(login)) await p.fill('#acForm [name="' + k + '"]', v);
		if (mode) await p.selectOption('#acMode', mode);
		await Promise.all([p.waitForNavigation({ timeout: 120000 }), p.click('button[name=action][value=' + action + ']')]);
		return { log: (await p.$$eval('#acLog li', l => l.map(x => x.innerText))).join(' / '), foot: await p.$$eval('.card-footer', l => l.map(x => x.innerText).join(' / ')) };
	};
	const r = await run(SQLITE ? 'e2e_copy.sqlite' : 'e2e_clone_none', 'dry');
	expect(/Done in/.test(r.log), 'the whole log arrives: ' + r.log.slice(0, 300));
	expect(await p.locator('#acForm').count() === 1, 'the form below the log');
	if (!SQLITE) return;
	expect(await p.locator('#acSqWhole').count() === 1 && await p.locator('#acMoveCard').count() === 1, 'SQLite: whole database note and Move card');
	const file = path.join(path.dirname(execSync(`php -r 'chdir($argv[1]); require "core/nuapp.php"; echo nu_cfg("nuConfigDBName");' ${JSON.stringify(SITE)}`).toString()), 'e2e_copy.sqlite');
	try {
		const c = await run('e2e_copy.sqlite', 'run', 'clear');
		expect(/Copied into/.test(c.log) && fs.existsSync(file), 'copied into the file: ' + c.log.slice(0, 300));
		const n = execSync(`php -r '$d = new PDO("sqlite:" . $argv[1]); echo $d->query("SELECT COUNT(*) FROM zzzzsys_user")->fetchColumn();' ${JSON.stringify(file)}`).toString();
		expect(n === sql('SELECT COUNT(*) FROM zzzzsys_user'), 'the copy has the users: ' + n);
		const again = await run('e2e_copy.sqlite', 'run', 'fail');
		expect(/exists/.test(again.log), 'an existing file is not replaced unless asked: ' + again.log.slice(0, 200));
		// the SQL file (MySQL's form)
		await form();
		const dump = await p.evaluate(async () => {
			const f = document.getElementById('acForm'), d = new FormData(f);
			d.set('action', 'export');
			return (await fetch(f.getAttribute('action'), { method: 'POST', body: d })).text();
		});
		expect(/CREATE TABLE `zzzzsys_user`/.test(dump) && /ENGINE|DEFAULT CHARSET=utf8mb4/.test(dump) && !/NOCASE/.test(dump), 'dump in MySQL form: ' + dump.slice(0, 200));
		if (process.env.CL_DB) {
			const m = await run(process.env.CL_DB, 'run', 'clear', { host: '127.0.0.1', user: 'nu', password: 'nu' });
			expect(/Record counts of \d+ tables agree/.test(m.log), 'imported into MySQL / MariaDB: ' + m.log.slice(-300));
		}
	} finally {
		for (const f of [file, file + '-wal', file + '-shm']) fs.rmSync(f, { force: true });
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// App cloner: copying only files never touches a database, this installation's own database is recognised under another address, "Add to it"
// replaces nothing, and a refused folder stops the job before the database is written
T.app_cloner_safe = async (s) => {
	if (SQLITE) { s.skip = 'MySQL / MariaDB'; return; }
	const p = s.ga, db = 'e2e_clone_safe', own = sql('SELECT DATABASE()').trim();
	const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'nuacs-'));
	const q = (x) => sql(x).trim();
	try { sql(`DROP DATABASE IF EXISTS ${db}`); sql(`CREATE DATABASE ${db}`); } catch (e) { s.skip = 'no right to create a database'; return; }
	const run = async (o) => {
		await open(p, 'index.php?p=appcloner&id=new');
		if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, 'index.php?p=appcloner&id=new'); }
		await p.fill('#acDb', o.db || db);
		await p.selectOption('#acMode', o.mode);
		if (o.host) { await p.uncheck('#acSame'); await p.fill('#acHost', o.host); await p.fill('#acPw', 'nu'); }
		if (o.parts) await p.$$eval('#acForm [name="parts[]"]', (e, parts) => e.forEach((x) => { x.checked = parts.includes(x.value); }), o.parts);
		if (o.tables) { await p.uncheck('#acAll'); await p.click('#acTablesOff'); for (const t of o.tables) await p.check(`.nuAcTable input[value="${t}"]`); }
		if (o.to) { await p.check('#acFiles'); await p.fill('#acSrc', path.join(tmp, 'src')); await p.fill('#acTgt', o.to); await p.selectOption('#acFMode', o.fmode || 'fail'); }
		await Promise.all([p.waitForNavigation({ timeout: 120000 }), p.click('button[name=action][value=run]')]);
		return (await p.$$eval('#acLog li, #acResult', (l) => l.map((x) => x.innerText))).join(' / ');
	};
	try {
		fs.mkdirSync(path.join(tmp, 'src/sub'), { recursive: true });
		fs.writeFileSync(path.join(tmp, 'src/sub/a.txt'), 'x');
		fs.writeFileSync(path.join(tmp, 'src/nuconfig.php'), "<?php\n$nuConfigDBHost = '127.0.0.1';\n$nuConfigDBName = getenv('NO_SUCH') ?: 'live';\n$nuConfigDBUser = 'x';\n$nuConfigDBPassword = 'x';\n");
		sql(`CREATE TABLE ${db}.keep_me (a INT); INSERT INTO ${db}.keep_me VALUES (1)`);
		// files only, "Empty it first": nothing in the database changes – neither in the target nor in this installation's own
		const users = q('SELECT COUNT(*) FROM zzzzsys_user'), set = () => q("SELECT COUNT(*) FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id LIKE 'mail_redirect%'"), before = set();
		let log = await run({ mode: 'clear', parts: [], to: path.join(tmp, 'f1') });
		expect(/Files only/.test(log) && q(`SELECT COUNT(*) FROM ${db}.keep_me`) === '1' && fs.existsSync(path.join(tmp, 'f1/sub/a.txt')), 'files only: ' + log);
		const cfg = fs.readFileSync(path.join(tmp, 'f1/nuconfig.php'), 'utf8');
		expect(execSync('php', { input: cfg + '\necho $nuConfigDBName;' }).toString().endsWith(db), 'the copied settings name the target: ' + cfg);
		log = await run({ db: own, mode: 'clear', parts: [], to: path.join(tmp, 'f2') });
		expect(/database of this installation/.test(log) && /Do not open the copy/.test(log) && q('SELECT COUNT(*) FROM zzzzsys_user') === users && set() === before, 'files only with the own database: ' + log);
		// the own database under another name of the server
		log = await run({ db: own, mode: 'clear', host: '127.1' });
		expect(q('SELECT COUNT(*) FROM zzzzsys_user') === users && !/Done in/.test(log), 'own database under another address: ' + log);
		// add: a view and a procedure of the target stay, and are named; the rows of the chosen table arrive
		sql(`CREATE OR REPLACE VIEW e2e_acs_view AS SELECT 1 AS a`);
		sql('DROP PROCEDURE IF EXISTS e2e_acs_proc'); sql('CREATE PROCEDURE e2e_acs_proc() SELECT 1');
		sql(`CREATE VIEW ${db}.e2e_acs_view AS SELECT 42 AS a`); sql(`CREATE PROCEDURE ${db}.e2e_acs_proc() SELECT 42`);
		log = await run({ mode: 'add', tables: ['sample_product', 'e2e_acs_view'] });
		expect(/left as they are: .*e2e_acs_proc/.test(log) && /VIEW e2e_acs_view/.test(log) && q(`SELECT a FROM ${db}.e2e_acs_view`) === '42', 'view of the target stays: ' + log);
		expect(/42/.test(q(`SELECT ROUTINE_DEFINITION FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = '${db}' AND ROUTINE_NAME = 'e2e_acs_proc'`)), 'procedure of the target stays');
		expect(q(`SELECT COUNT(*) FROM ${db}.sample_product`) === q('SELECT COUNT(*) FROM sample_product') && q(`SELECT COUNT(*) FROM ${db}.keep_me`) === '1', 'rows copied, others stay');
		// a folder that is not empty stops the job before the database is touched
		sql(`DROP DATABASE ${db}`);
		log = await run({ mode: 'fail', to: path.join(tmp, 'f1') });
		expect(/not empty/.test(log) && q(`SHOW DATABASES LIKE '${db}'`) === '', 'folder checked first: ' + log);
		// whole copy: test address, no push messages, no webhooks; the page names how many tables are chosen
		log = await run({ mode: 'fail', to: path.join(tmp, 'f3') });
		expect(/Record counts of \d+ tables agree/.test(log) && q(`SELECT setting_value FROM ${db}.zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'mail_redirect_mode'`) === 'all'
			&& q(`SELECT COUNT(*) FROM ${db}.zzzzsys_nunext_webhook WHERE active = '1'`) === '0', 'whole copy: ' + log.slice(-600));
		await open(p, 'index.php?p=appcloner&id=new');
		await p.uncheck('#acAll'); await p.click('#acTablesOff'); await p.check('.nuAcTable input[value="sample_product"]');
		expect(/^1 /.test(await p.textContent('#acTablesCount')) && await p.inputValue('#acTablesJson') === '["sample_product"]', 'chosen tables in one field');
		// none chosen, saved and opened again: still none
		await p.click('#acTablesOff'); await p.fill('#acCode', 'e2e_acs');
		await Promise.all([p.waitForNavigation(), p.click('[data-nu-save]')]);
		expect(!(await p.isChecked('#acAll')) && /^0 /.test(await p.textContent('#acTablesCount')), 'no table chosen stays so');
	} finally {
		sql(`DROP DATABASE IF EXISTS ${db}`);
		sql('DROP VIEW IF EXISTS e2e_acs_view'); sql('DROP PROCEDURE IF EXISTS e2e_acs_proc');
		sql("DELETE FROM zzzzsys_app_cloner WHERE cla_code = 'e2e_acs'");
		fs.rmSync(tmp, { recursive: true, force: true });
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// SQLite → Move to MySQL / MariaDB on a copy of the test site (own folder, own database file – the test site itself is never switched):
// nuconfig.php points to MySQL afterwards, the old file is kept, the globeadmin and another signed-in user stay signed in. Needs CL_DB.
T.app_cloner_move = async (s) => {
	if (!SQLITE || !SITE) { s.skip = 'SQLite test site (SQLITE=1, SITE)'; return; }
	if (!process.env.CL_DB) { s.skip = 'CL_DB not set (a MySQL database the user nu may fill)'; return; }
	const name = 'e2emove' + Date.now() % 100000, copy = path.join(path.dirname(SITE), name), base = BASE.replace(/[^/]+\/$/, name + '/');
	const cfg = fs.readFileSync(path.join(SITE, 'nuconfig.php'), 'utf8');
	const dbFile = (cfg.match(/\$nuConfigDBName\s*=\s*"([^"]+)"/) || [])[1];
	const dbCopy = path.join(path.dirname(dbFile), name + '.db');
	const my = (q) => realExec('mysql -unu -pnu -N ' + process.env.CL_DB, { input: q }).toString().trim();
	const browser = s.ga.context().browser();
	const ctxs = [];
	try {
		execSync(`php -r '$d = new PDO("sqlite:" . $argv[1]); $d->exec("VACUUM INTO " . $d->quote($argv[2]));' ${JSON.stringify(dbFile)} ${JSON.stringify(dbCopy)}`);
		execSync(`cp -a ${JSON.stringify(SITE)} ${JSON.stringify(copy)}`);
		fs.writeFileSync(path.join(copy, 'nuconfig.php'), cfg.replace(dbFile, dbCopy));
		my('DROP TABLE IF EXISTS e2e_none');           // the database exists and is reachable
		const sign = async (u, pw) => {
			const c = await browser.newContext(); ctxs.push(c); const p = await c.newPage(); p.on('dialog', d => d.accept());
			await p.goto(base + 'index.php?p=login'); await p.fill('input[name=username]', u); await p.fill('input[name=password]', pw);
			await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); return p;
		};
		const user = await sign('sample_anna', UPW);
		const ga = await sign(GA[0], GA[1]);
		await ga.goto(base + 'index.php?p=appcloner&id=new');
		if (/p=reauth/.test(ga.url())) { await ga.fill('#reauthPassword', GA[1]); await Promise.all([ga.waitForNavigation(), ga.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await ga.goto(base + 'index.php?p=appcloner&id=new'); }
		await ga.fill('#acDb', process.env.CL_DB);
		for (const [k, v] of [['host', '127.0.0.1'], ['user', 'nu'], ['password', 'nu']]) await ga.fill('#acForm [name="' + k + '"]', v);
		await ga.selectOption('#acMode', 'clear');
		await Promise.all([ga.waitForNavigation({ timeout: 120000 }), ga.click('button[name=action][value=move]')]);
		const log = (await ga.$$eval('#acLog li', l => l.map(x => x.innerText))).join(' / ');
		expect(await ga.locator('#acMoved').count() === 1, 'moved: ' + log.slice(-300));
		const now = fs.readFileSync(path.join(copy, 'nuconfig.php'), 'utf8');
		expect(/\$nuConfigDBType = "mysql"/.test(now) && now.includes('"' + process.env.CL_DB + '"'), 'nuconfig.php points to MySQL');
		expect(fs.readdirSync(copy).some(n => /^nuconfig\.before-move-.*\.php$/.test(n)), 'old nuconfig.php kept');
		await Promise.all([ga.waitForNavigation(), ga.click('#acMoved a.btn')]);
		expect(!/p=login/.test(ga.url()), 'globeadmin still signed in: ' + ga.url());
		await user.goto(base + 'index.php?p=home');
		expect(!/p=login/.test(user.url()), 'another user still signed in: ' + user.url());
		expect(my("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE event = 'database_moved'") === '1', 'move logged in the new database');
	} finally {
		for (const c of ctxs) await c.close().catch(() => {});
		fs.rmSync(copy, { recursive: true, force: true });
		for (const f of [dbCopy, dbCopy + '-wal', dbCopy + '-shm']) fs.rmSync(f, { force: true });
	}
};

// Form cloner: tables, procedures and other things the form uses – as SQL (run in a second database) and as copies in this database
T.cloner_refs = async (s) => {
	const p = s.ga, second = 'nutest_cl';
	const run = async () => { await Promise.all([p.waitForNavigation({waitUntil: 'load'}), p.click('#clRun')]); await p.waitForSelector('#clrTableList [data-table="sample_order"]'); };
	const pick = (t, v) => p.selectOption(`#clrTableList [data-table="${t}"] select`, v);
	const drop = () => sql("DROP TABLE IF EXISTS sample_order_e2e, sample_order_item_e2e, e2e_clr_view");
	const src = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'sample_order'").trim();
	drop();
	sql("INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_php, sph_zzzzsys_form_id) VALUES ('e2e_clr_a', 'e2e_clr_a', 'E2E a', \"nuRunPHPHidden('e2e_clr_b');\", ''), ('e2e_clr_b', 'e2e_clr_b', 'E2E b', \"$s = nuRunQuery('SELECT * FROM e2e_clr_view');\", '')");
	sql("DROP VIEW IF EXISTS e2e_clr_view");
	sql("CREATE VIEW e2e_clr_view AS SELECT cus_name FROM sample_customer");
	const js = sql(`SELECT COALESCE(sfo_edit_javascript, '') FROM zzzzsys_form WHERE zzzzsys_form_id = '${src}'`);
	sql(`UPDATE zzzzsys_form SET sfo_edit_javascript = CONCAT(COALESCE(sfo_edit_javascript, ''), "\\n// nuRunPHPHidden('e2e_clr_a'); sample_order") WHERE zzzzsys_form_id = '${src}'`);
	try {
		await open(p, 'index.php?p=cloner&f=' + src);
		await p.waitForSelector('#clrTableList [data-table="sample_order"]');
		// new settings: every table with its structure, procedures ticked (also the one the first procedure calls), the rest not
		expect(await p.$eval('#clrTableList [data-table="sample_order"] select', (e) => e.value) === 'structure', 'structure is the default');
		expect(await p.isChecked('[data-item="procedure|e2e_clr_a"]') && await p.isChecked('[data-item="procedure|e2e_clr_b"]'), 'called procedures listed and ticked');
		expect(await p.locator('#clrTableList [data-table="e2e_clr_view"] option').count() === 2, 'a view has no data');
		expect(!(await p.isChecked('[data-item="form|samplecustomer"]')), 'lookup forms not ticked');
		expect(await p.locator('#clrTableList [data-table="sample_order_item"]').count() === 1, 'table named in code');
		await p.check('#clSubOn');
		await p.waitForSelector('#clrTableList [data-table="sample_product"]');
		await p.selectOption('#clrSetAll', 'data');
		expect(/\d/.test(await p.textContent('#clrTableNote')), 'note about the data');
		await p.check('[data-item="form|samplecustomer"]');
		await p.check('[data-item="form|sampleproduct"]');
		// the other kind of database: no tables
		await p.selectOption('#clTarget', 'sqlsrv');
		expect(await p.isDisabled('#clrTableList [data-table="sample_order"] select'), 'no tables for SQL Server');
		await p.selectOption('#clTarget', 'mysql');
		await run();
		const out = await p.inputValue('#clSql');
		expect(/CREATE TABLE IF NOT EXISTS `sample_order`/.test(out) && /INSERT IGNORE INTO `sample_order_item`/.test(out) && /CREATE [^;]*VIEW `e2e_clr_view`/.test(out), 'tables, records and view in the SQL');
		expect(!/DROP TABLE/.test(out) && /NOT EXISTS \(SELECT 1 FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_clr_b'/.test(out), 'existing things stay');
		expect(await p.locator('#clDataNote').count() === 1, 'data note at the SQL');
		expect(await p.$eval('#clrTableList [data-table="sample_order"] select', (e) => e.value) === 'data', 'choices kept after the run');
		if (!SQLITE) {                                // … and it runs in a second database, twice, and replacing
			let other = ''; try { sql('CREATE DATABASE IF NOT EXISTS ' + second); other = second; } catch (e) { /* no right to create one: this part is left out */ }
			if (other) {
				const names = ['zzzzsys_form', 'zzzzsys_tab', 'zzzzsys_browse', 'zzzzsys_object', 'zzzzsys_event', 'zzzzsys_php', 'zzzzsys_select', 'zzzzsys_select_clause', 'zzzzsys_access_form', 'zzzzsys_access_php', 'zzzzsys_access', 'zzzzsys_report', 'zzzzsys_access_report'];
				const clean = () => sql(`SET FOREIGN_KEY_CHECKS = 0; DROP VIEW IF EXISTS ${second}.e2e_clr_view; DROP TABLE IF EXISTS ${names.concat(['sample_order', 'sample_order_item', 'sample_customer', 'sample_product']).map((n) => second + '.' + n).join(', ')}`);
				clean();
				names.forEach((n) => sql(`CREATE TABLE ${second}.${n} LIKE ${n}`));
				const there = (q) => sql(`USE ${second}; ${q}`).trim();
				there(out);
				await run();                          // the form again (new ids), everything else is there already
				there(await p.inputValue('#clSql'));
				expect(there('SELECT COUNT(*) FROM sample_order_item') === sql('SELECT COUNT(*) FROM sample_order_item').trim(), 'records arrived once');
				expect(there("SELECT COUNT(*) FROM zzzzsys_php WHERE sph_code LIKE 'e2e_clr%'") === '2', 'procedures once');
				expect(there("SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code = 'sample_customer'") === '1', 'lookup form once');
				expect(+there("SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'samplecustomer'") > 3, 'with its objects');
				await p.check('#clrOverwrite');
				expect(await p.isVisible('#clrOverwriteWarn'), 'warning before replacing');
				await run();
				there("UPDATE zzzzsys_php SET sph_description = 'old' WHERE sph_code = 'e2e_clr_a'; DELETE FROM sample_order_item");
				// the lookup form is there under another id: replaced with everything that belongs to it, and what points to it follows
				there("UPDATE zzzzsys_form SET zzzzsys_form_id = 'e2e_old' WHERE sfo_code = 'sample_customer'; UPDATE zzzzsys_object SET sob_all_zzzzsys_form_id = 'e2e_old' WHERE sob_all_zzzzsys_form_id = 'samplecustomer'; UPDATE zzzzsys_tab SET syt_zzzzsys_form_id = 'e2e_old' WHERE syt_zzzzsys_form_id = 'samplecustomer'");
				there("INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_id, sob_lookup_zzzzsys_form_id) VALUES ('e2e_ptr', 'x', 'x', 'e2e_old'); INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code) VALUES ('e2e_old_BS', 'e2e_old_BS'), ('e2e_oldish_BS', 'e2e_oldish_BS')");
				there(await p.inputValue('#clSql'));
				expect(there("SELECT sph_description FROM zzzzsys_php WHERE sph_code = 'e2e_clr_a'") === 'E2E a', 'procedure replaced');
				expect(+there('SELECT COUNT(*) FROM sample_order_item') > 0, 'table replaced');
				expect(there("SELECT GROUP_CONCAT(zzzzsys_form_id) FROM zzzzsys_form WHERE sfo_code = 'sample_customer'") === 'samplecustomer' && there("SELECT (SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'e2e_old') + (SELECT COUNT(*) FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = 'e2e_old') + (SELECT COUNT(*) FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_old_BS')") === '0', 'nothing left of the old one');
				expect(there("SELECT sob_lookup_zzzzsys_form_id FROM zzzzsys_object WHERE zzzzsys_object_id = 'e2e_ptr'") === 'samplecustomer' && there("SELECT COUNT(*) FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_oldish_BS'") === '1', 'pointers follow, others stay');
				clean();
			}
		}

		// in this database: own tables for the copy, a procedure of its own
		await open(p, 'index.php?p=cloner&f=' + src);
		await p.waitForSelector('#clrTableList [data-table="sample_order"]');
		await p.uncheck('#clDump');
		expect(await p.locator('#clrTableList [data-table]').count() === 1, 'only the form\'s own table');
		expect(!(await p.isChecked('[data-item="procedure|e2e_clr_a"]')), 'procedures are shared by default');
		await p.check('#clSubOn');
		await p.waitForSelector('#clrTableList [data-table="sample_order_item"]');
		await pick('sample_order', 'data');
		await pick('sample_order_item', 'empty');
		await p.fill('#clrTableList [data-table="sample_order"] input', 'sample_customer');
		await p.fill('#clrTableList [data-table="sample_order_item"] input', 'sample_order_item_e2e');
		await p.check('[data-item="procedure|e2e_clr_a"]');
		await p.fill('#clCode', 'e2e_clr_form');
		await run();
		expect(/sample_customer/.test(await p.textContent('.alert-danger')), 'name of an existing table refused');
		expect(sql("SHOW TABLES LIKE 'sample_order_item_e2e'").trim() === '', 'nothing left behind');
		await p.waitForSelector('#clrTableList [data-table="sample_order"] input');
		await p.fill('#clrTableList [data-table="sample_order"] input', 'sample_order_e2e');
		await run();
		expect(await p.locator('.alert-success').count() === 1, 'cloned: ' + (await p.locator('.alert-danger').allTextContents()).join());
		expect(/sample_order\b/.test(await p.textContent('.alert-success .text-warning-emphasis')), 'code that names the table is reported');
		const f = sql("SELECT zzzzsys_form_id, sfo_table, sfo_browse_sql, sfo_edit_javascript FROM zzzzsys_form WHERE sfo_code = 'e2e_clr_form'");
		expect(/\tsample_order_e2e\tSELECT sample_order_e2e\.\*, sample_customer\.cus_name FROM sample_order_e2e LEFT JOIN sample_customer/.test(f), 'form uses the copy: ' + f.slice(0, 200));
		expect(/nuRunPHPHidden\('e2e_clr_a_clone_1'\)/.test(f), 'calls the copied procedure');
		expect(sql('SELECT COUNT(*) FROM sample_order_e2e') === sql('SELECT COUNT(*) FROM sample_order') && sql('SELECT COUNT(*) FROM sample_order_item_e2e').trim() === '0', 'data / empty');
		await open(p, 'index.php?p=form&f=' + f.split('\t')[0].trim());
		expect(await p.locator('table tbody tr').count() > 1, 'the copied form opens with its list');

		// saved settings keep the choices; settings without them add nothing
		await open(p, 'index.php?p=cloner&f=' + src);
		await p.waitForSelector('#clrTableList [data-table="sample_order"]');
		await pick('sample_order', 'data');
		await Promise.all([p.waitForNavigation({waitUntil: 'load'}), p.click('button[value="save"]')]);
		await p.waitForSelector('#clrTableList [data-table="sample_order"]');
		expect(await p.$eval('#clrTableList [data-table="sample_order"] select', (e) => e.value) === 'data', 'saved choice');
		const id = new URL(p.url()).searchParams.get('id');
		sql(`UPDATE zzzzsys_cloner SET clo_json = '' WHERE zzzzsys_cloner_id = '${id}'`);
		await open(p, 'index.php?p=cloner&id=' + id);
		await p.waitForSelector('#clrTableList [data-table="sample_order"]');
		expect(await p.$eval('#clrTableList [data-table="sample_order"] select', (e) => e.value) === 'none', 'older settings: nothing added');
		sql(`DELETE FROM zzzzsys_cloner WHERE zzzzsys_cloner_id = '${id}'`);
		// by hand
		await p.evaluate(() => { const x = document.getElementById('clrAdd'); x.tomselect.setValue('table|sample_all'); });
		await p.waitForSelector('#clrTableList [data-table="sample_all"]');
		await p.click('#clrTableList [data-table="sample_all"] button');
		await p.waitForSelector('#clrTableList [data-table="sample_all"]', {state: 'detached'});
	} finally {
		const forms = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'e2e_clr_form' OR sfo_table IN ('sample_order_e2e', 'sample_order_item_e2e')").trim().split('\n').filter(Boolean);
		forms.forEach((x) => { x = x.trim();
			sql(`DELETE FROM zzzzsys_php WHERE zzzzsys_php_id LIKE '${x}%' OR SUBSTRING(zzzzsys_php_id, 1, LENGTH(zzzzsys_php_id) - 3) IN (SELECT zzzzsys_object_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = '${x}')`);
			['zzzzsys_object:sob_all', 'zzzzsys_tab:syt', 'zzzzsys_browse:sbr', 'zzzzsys_access_form:slf'].forEach((t) => { const [a, b] = t.split(':'); sql(`DELETE FROM ${a} WHERE ${b}_zzzzsys_form_id = '${x}'`); });
			sql(`DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${x}'`);
		});
		sql("DROP VIEW IF EXISTS e2e_clr_view");
		sql("DELETE FROM zzzzsys_php WHERE sph_code LIKE 'e2e_clr%'");
		sql(`UPDATE zzzzsys_form SET sfo_edit_javascript = REPLACE(sfo_edit_javascript, "\\n// nuRunPHPHidden('e2e_clr_a'); sample_order", '') WHERE zzzzsys_form_id = '${src}'`);
		drop();
	}
};

T.cloner_exact = async (s) => {               // what is ticked is copied – no more, no less; into an existing form; late answers
	const p = s.ga, url = 'index.php?p=cloner&f=e2eclsrc';
	const clean = () => {
		const f = "('e2eclsrc','e2ecldst','e2eclsub','e2ecldeep','e2eclother')", ids = `(SELECT zzzzsys_form_id FROM zzzzsys_form WHERE zzzzsys_form_id IN ${f} OR sfo_code LIKE 'e2ecl%')`;
		sql(`DELETE FROM zzzzsys_event WHERE sev_zzzzsys_object_id IN (SELECT zzzzsys_object_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id IN ${ids})`);
		sql(`DELETE FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id IN ${ids}`);
		sql(`DELETE FROM zzzzsys_tab WHERE syt_zzzzsys_form_id IN ${ids}`);
		sql("DELETE FROM zzzzsys_form WHERE sfo_code LIKE 'e2ecl%'");
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id LIKE 'e2ecl%'");
		sql("DELETE FROM zzzzsys_cloner WHERE clo_form_source = 'e2eclsrc'");
	};
	const form = (c) => sql(`INSERT INTO zzzzsys_form (zzzzsys_form_id, sfo_type, sfo_code, sfo_description, sfo_table, sfo_primary_key, sfo_browse_sql) VALUES ('${c}', 'browseedit', '${c}', '${c}', 'sample_customer', 'sample_customer_id', 'SELECT * FROM sample_customer')`);
	const tab = (id, f, o) => sql(`INSERT INTO zzzzsys_tab (zzzzsys_tab_id, syt_zzzzsys_form_id, syt_title, syt_order) VALUES ('${id}', '${f}', '${id}', ${o})`);
	const obj = (id, f, t, type, name, more) => sql(`INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_zzzzsys_tab_id, sob_all_type, sob_all_id, sob_all_label, sob_all_order${more ? ', ' + Object.keys(more).join(', ') : ''}) VALUES ('${id}', '${f}', '${t}', '${type}', '${name}', '${name}', 10${more ? ", '" + Object.values(more).join("', '") + "'" : ''})`);
	const ready = () => p.waitForFunction(() => { const r = document.getElementById('clRun'), t = document.querySelector('#clTabs input'); return t && !r.disabled; });
	const run = async () => { await Promise.all([p.waitForNavigation({waitUntil: 'load'}), p.click('#clRun')]); };
	const n = (q) => +sql(q).trim();
	clean();
	try {
		['e2eclsrc', 'e2ecldst', 'e2eclsub', 'e2ecldeep', 'e2eclother'].forEach(form);
		tab('e2eclt1', 'e2eclsrc', 10); tab('e2eclt2', 'e2eclsrc', 20); tab('e2eclt3', 'e2ecldst', 10); tab('e2eclt4', 'e2eclsub', 10); tab('e2eclt5', 'e2ecldeep', 10); tab('e2eclt6', 'e2eclother', 10);
		obj('e2eclo1', 'e2eclsrc', 'e2eclt1', 'input', 'cus_name');
		obj('e2eclo2', 'e2eclsrc', 'e2eclt1', 'subform', 'e2e_sub', {sob_subform_zzzzsys_form_id: 'e2eclsub'});
		obj('e2eclo3', 'e2eclsrc', 'e2eclt2', 'input', 'e2e_nocol');
		obj('e2eclo4', 'e2ecldst', 'e2eclt3', 'input', 'cus_name');
		obj('e2eclo5', 'e2eclsub', 'e2eclt4', 'subform', 'e2e_deep', {sob_subform_zzzzsys_form_id: 'e2ecldeep'});
		obj('e2eclo6', 'e2ecldeep', 'e2eclt5', 'subform', 'e2e_back', {sob_subform_zzzzsys_form_id: 'e2eclsub'});       // leads back
		sql("INSERT INTO zzzzsys_event (zzzzsys_event_id, sev_zzzzsys_object_id, sev_event, sev_javascript) VALUES ('e2ecle1', 'e2eclo1', 'onchange', \"nuSetValue('cus_name', 1); var o = {cus_name: 2};\")");
		sql("INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_php) VALUES ('e2eclp2', 'e2eclp2', 'x', '$x = 1;')");
		sql("INSERT INTO zzzzsys_event (zzzzsys_event_id, sev_zzzzsys_object_id, sev_event, sev_javascript) VALUES ('e2ecle2', 'e2eclo3', 'onchange', \"nuRunPHPHidden('e2eclp2');\")");

		// a tab that is not copied: what only it uses is not offered; no tab at all: nothing runs
		await open(p, url); await ready();
		expect(await p.locator('[data-item="procedure|e2eclp2"]').count() === 1, 'procedure of tab 2 listed');
		await p.uncheck('#clTabs input[value="e2eclt2"]');
		await p.waitForSelector('[data-item="procedure|e2eclp2"]', {state: 'detached'});
		await p.uncheck('#clTabs input[value="e2eclt1"]');
		expect(await p.isDisabled('#clRun') && await p.isVisible('#clPicked.text-danger'), 'no tab: cannot run');
		await p.check('#clTabs input[value="e2eclt1"]'); await ready();

		// sub-forms on, none ticked: none is copied
		await p.uncheck('#clDump');
		await p.check('#clSubOn'); await ready();
		await p.uncheck('#clSub input'); await ready();
		await p.fill('#clCode', 'e2ecl_a');
		await run();
		expect(n("SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code = 'e2ecl_a'") === 1 && n("SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code LIKE 'e2eclsub%'") === 1, 'nothing ticked = no sub-form copied');

		// the sub-form inside the sub-form is named, or copied on request (each once, also when it leads back)
		await open(p, url); await ready();
		await p.uncheck('#clDump'); await p.check('#clSubOn'); await ready();
		await p.fill('#clCode', 'e2ecl_b');
		await run();
		expect(/e2ecldeep/.test(await p.textContent('.alert-success')), 'deeper sub-form named');
		expect(n("SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code LIKE 'e2eclsub%'") === 2 && n("SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code LIKE 'e2ecldeep%'") === 1, 'only the first level');
		await open(p, url); await ready();
		await p.uncheck('#clDump'); await p.check('#clSubOn'); await ready(); await p.check('#clDeep'); await ready();
		await p.fill('#clCode', 'e2ecl_c');
		await run();
		expect(n("SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code LIKE 'e2eclsub%'") === 3 && n("SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code LIKE 'e2ecldeep%'") === 2, 'both levels, once');
		const back = sql("SELECT f.sfo_code FROM zzzzsys_object o JOIN zzzzsys_form d ON d.zzzzsys_form_id = o.sob_all_zzzzsys_form_id JOIN zzzzsys_form f ON f.zzzzsys_form_id = o.sob_subform_zzzzsys_form_id WHERE d.sfo_code LIKE 'e2ecldeep_clone%'").trim();
		expect(/^e2eclsub_clone/.test(back), 'the way back leads to the copy: ' + back);

		// into an existing form: new names shown before, code follows or is named, missing columns are named
		await open(p, url); await ready();
		await p.uncheck('#clDump');
		await p.evaluate(() => { const r = document.querySelector('input[name="dest_mode"][value="existing"]'); r.checked = true; r.dispatchEvent(new Event('change', {bubbles: true})); const d = document.getElementById('clDest'); if (d.tomselect) d.tomselect.setValue('e2ecldst'); else { d.value = 'e2ecldst'; d.dispatchEvent(new Event('change', {bubbles: true})); } });
		await p.waitForSelector('#clClash:not([hidden])');
		expect(/cus_name → cus_name_2/.test(await p.textContent('#clClash')), 'new name shown before');
		await ready(); await run();
		const js = sql("SELECT e.sev_javascript FROM zzzzsys_event e JOIN zzzzsys_object o ON o.zzzzsys_object_id = e.sev_zzzzsys_object_id WHERE o.sob_all_zzzzsys_form_id = 'e2ecldst' AND o.sob_all_id = 'cus_name_2'");
		expect(/nuSetValue\('cus_name_2', 1\); var o = \{cus_name: 2\}/.test(js), 'call follows the new name: ' + js);
		const res = await p.textContent('.alert-success');
		expect(/cus_name_2[^]*onchange/.test(res) && /e2e_nocol/.test(res), 'old name and missing column named: ' + res.replace(/\s+/g, ' ').slice(0, 400));

		// a late answer of the form chosen before
		await open(p, url); await ready();
		let hold, held = new Promise((r) => { hold = r; });
		await p.route(/info=e2eclsub/, async (r) => { await held; await r.continue(); });
		const choose = (v) => p.evaluate((x) => { const d = document.getElementById('clSource') || document.querySelector('[name="source"]'); if (d.tomselect) d.tomselect.setValue(x); else { d.value = x; d.dispatchEvent(new Event('change', {bubbles: true})); } }, v);
		await choose('e2eclsub');
		expect(await p.isDisabled('#clRun') && await p.locator('#clTabs input').count() === 0, 'nothing of the old form while loading');
		await choose('e2eclother');
		await p.waitForSelector('#clTabs input[value="e2eclt6"]');
		const late = p.waitForResponse(/info=e2eclsub/).catch(() => null);
		hold(); await late; await p.waitForTimeout(200);
		expect(await p.locator('#clTabs input').count() === 1 && await p.locator('#clTabs input[value="e2eclt6"]').count() === 1, 'late answer ignored');
		await p.unroute(/info=e2eclsub/);
		// a failed answer: message and a second try
		await p.route(/info=e2eclsub/, (r) => r.abort());
		await choose('e2eclsub');
		await p.waitForSelector('#clLoadErr:not([hidden])');
		expect(await p.isDisabled('#clRun'), 'cannot run');
		await p.unroute(/info=e2eclsub/);
		await p.click('#clRetry');
		await p.waitForSelector('#clTabs input[value="e2eclt4"]'); await ready();

		// taken out by hand: also its choice
		await open(p, url); await ready();
		await p.evaluate(() => document.getElementById('clrAdd').tomselect.setValue('table|sample_all'));
		await p.waitForSelector('#clrTableList [data-table="sample_all"]');
		await p.selectOption('#clrTableList [data-table="sample_all"] select', 'data');
		await p.click('#clrTableList [data-table="sample_all"] button');
		await p.waitForSelector('#clrTableList [data-table="sample_all"]', {state: 'detached'});
		expect(!/sample_all/.test(await p.inputValue('#clRefsValue')), 'choice is gone');
		await ready(); await run();
		expect(!/sample_all/.test(await p.inputValue('#clSql')), 'not in the SQL');

		// saved: exactly the ticked object, also when two show the same form
		obj('e2eclo7', 'e2eclsrc', 'e2eclt1', 'subform', 'e2e_sub2', {sob_subform_zzzzsys_form_id: 'e2eclsub'});
		await open(p, url); await ready(); await p.check('#clSubOn'); await ready();
		await p.uncheck('#clSub input[value="e2eclo2"]'); await ready();
		await Promise.all([p.waitForNavigation({waitUntil: 'load'}), p.click('button[value="save"]')]); await ready();
		const on = () => p.$$eval('#clSub input', (a) => a.filter((x) => x.checked).map((x) => x.value).join());
		expect(await on() === 'e2eclo7', 'saved choice: ' + await on());
		sql("UPDATE zzzzsys_cloner SET clo_json = '' WHERE clo_form_source = 'e2eclsrc'");                            // settings of nuBuilder Forte know the form only
		await p.reload({waitUntil: 'load'}); await ready();
		expect(/e2eclo2/.test(await on()) && /e2eclo7/.test(await on()), 'by form: both');
	} finally {
		await p.unroute(/info=e2eclsub/).catch(() => null);
		clean();
	}
};

// Data import: only the one record a row means – several matches, keys of several columns, rows that end early, equal headings, two tabs
T.import_right_record = async (s) => {
	const p = s.ga;
	const drop = () => sql('DROP TABLE IF EXISTS e2e_imp');
	const post = (o, file) => p.evaluate(async ([o, file]) => {
		const fd = new FormData();
		fd.append('_csrf', document.querySelector('input[name=_csrf]').value);
		for (const k in o) fd.append(k, typeof o[k] === 'object' ? JSON.stringify(o[k]) : o[k]);
		if (file) fd.append('file', new File([file[1]], file[0], { type: 'text/csv' }));
		return (await fetch('index.php?p=import', { method: 'POST', body: fd })).json();
	}, [o, file || null]);
	const c = (i, fmt) => ({ src: 'csv', idx: String(i), fmt: fmt || '' });
	const imp = async (text, mapping, opt, action) => {
		const up = await post({ action: 'upload', header: '1' }, ['e2e.csv', text]);
		if (!up.ok) return up;
		return post(Object.assign({ action: action || 'import', table: 'e2e_imp', file_id: up.file_id, file_rev: up.file_rev, delimiter: up.delimiter, header: '1', mapping, mode: 'update' }, opt || {}));
	};
	const rows = () => sql('SELECT ord, pos, qty, phone, big FROM e2e_imp ORDER BY ord, pos').trim();
	const reset = () => {
		sql('DELETE FROM e2e_imp');
		sql("INSERT INTO e2e_imp (ord, pos, qty, phone, big) VALUES ('A1', 1, 10, '111', 1), ('A1', 2, 20, '222', 2), ('B1', 1, 30, '333', 3)");
	};
	drop();
	try {
		sql('CREATE TABLE e2e_imp (ord VARCHAR(20) NOT NULL, pos INT NOT NULL, qty INT NULL, phone VARCHAR(30) NULL, big BIGINT UNSIGNED NULL, PRIMARY KEY (ord, pos))');
		reset();
		await open(p, 'index.php?p=import');
		const was = rows();
		let r = await imp('ord;qty\nA1;99\n', { ord: c(0), qty: c(1) }, { key: 'ord' });
		expect(r.ok && r.failed === 1 && r.updated === 0 && r.rolled_back && rows() === was, 'a row that matches two records must change neither: ' + JSON.stringify(r) + rows());
		r = await imp('ord;pos;qty\nA1;2;99\n', { ord: c(0), pos: c(1), qty: c(2) }, { key: 'ord,pos' });
		expect(r.ok && r.updated === 1 && /A1\t1\t10/.test(rows()) && /A1\t2\t99/.test(rows()), 'key of two columns: ' + JSON.stringify(r) + rows());
		r = await imp('ord;pos;qty\nA1;2;98\nA1;2;97\n', { ord: c(0), pos: c(1), qty: c(2) }, { key: 'ord,pos', on_error: 'skip' });
		expect(r.ok && r.updated === 1 && r.failed === 1 && /A1\t2\t98/.test(rows()), 'the same key twice in the file: ' + JSON.stringify(r));
		// a row that ends early keeps the value, an empty field clears it, "leave" keeps both
		r = await imp('ord;pos;qty;phone\nA1;1;11\nB1;1;31;\n', { ord: c(0), pos: c(1), qty: c(2), phone: c(3) }, { key: 'ord,pos' });
		expect(r.ok && r.updated === 2 && /A1\t1\t11\t111/.test(rows()) && /B1\t1\t31\tNULL/.test(rows()), 'missing / empty field: ' + JSON.stringify(r) + rows());
		r = await imp('ord;pos;qty;phone\nA1;1;12;\n', { ord: c(0), pos: c(1), qty: c(2), phone: c(3) }, { key: 'ord,pos', empty: 'leave' });
		expect(r.ok && /A1\t1\t12\t111/.test(rows()), 'leave existing values: ' + rows());
		// numbers: exact, in the column's range, one column with another decimal sign
		r = await imp('ord;pos;big\nA1;1;18446744073709551615\n', { ord: c(0), pos: c(1), big: c(2) }, { key: 'ord,pos' });
		expect(r.ok && (SQLITE ? r.failed === 1 && /A1\t1\t12\t111\t1$/m.test(rows()) : r.updated === 1 && /18446744073709551615/.test(rows())), 'largest whole number: ' + JSON.stringify(r) + rows());
		r = await imp('ord;pos;qty\nA1;1;3000000000\n', { ord: c(0), pos: c(1), qty: c(2) }, { key: 'ord,pos' });
		expect(r.ok && (SQLITE ? r.updated === 1 : r.failed === 1), 'a number the column cannot take: ' + JSON.stringify(r));
		r = await imp('ord;pos;qty\nA1;1;1.234\n', { ord: c(0), pos: c(1), qty: c(2, ',') }, { key: 'ord,pos', decimal: '.' });
		expect(r.ok && /A1\t1\t1234/.test(rows()), 'number format of one column: ' + JSON.stringify(r) + rows());
		// two tabs: each imports its own file; a file whose encoding changed since the check is refused
		const a = await post({ action: 'upload', header: '1' }, ['a.csv', 'ord;pos;qty\nA1;1;51\n']);
		const b = await post({ action: 'upload', header: '1' }, ['b.csv', 'ord;pos;qty\nB1;1;52\n']);
		const go = (f, x) => post(Object.assign({ action: 'import', table: 'e2e_imp', file_id: f.file_id, file_rev: f.file_rev, delimiter: ';', header: '1', mode: 'update', key: 'ord,pos', mapping: { ord: c(0), pos: c(1), qty: c(2) } }, x || {}));
		await go(a);
		expect(/A1\t1\t51/.test(rows()) && /B1\t1\t31/.test(rows()), 'tab A imports file A: ' + rows());
		const b2 = await post({ action: 'encoding', file_id: b.file_id, file_rev: b.file_rev, enc: 'windows-1252', delimiter: ';', header: '1' });
		r = await go(b);
		expect(b2.ok && !r.ok && /changed/.test(r.error) && /B1\t1\t31/.test(rows()), 'changed after the check: ' + JSON.stringify(r));
		r = await go(b2);
		expect(r.ok && /B1\t1\t52/.test(rows()), 'checked again: ' + JSON.stringify(r));
		r = await go(b2);
		expect(!r.ok, 'an imported file is gone: ' + JSON.stringify(r));
		if (!SQLITE) {                                                          // ABC and abc are the same key for the database
			sql("INSERT INTO e2e_imp (ord, pos, qty) VALUES ('ABC', 1, 1)");
			r = await imp('ord;pos;qty\nABC;1;2\nabc;1;3\n', { ord: c(0), pos: c(1), qty: c(2) }, { key: 'ord,pos', on_error: 'skip' });
			expect(r.ok && r.updated === 1 && r.failed === 1 && /ABC\t1\t2/.test(rows()), 'ABC / abc: ' + JSON.stringify(r) + rows());
		}
		// on the page: equal headings named with their place, kept by the saved mapping; both key columns chosen; the question names file and table
		reset();
		await open(p, 'index.php?p=import');
		const up = async (name, text) => { await p.setInputFiles('#impFile', { name, mimeType: 'text/csv', buffer: Buffer.from(text) }); await p.waitForFunction((n) => document.querySelector('#impFileInfo').textContent.includes(n) && !document.querySelector('.impBusy'), name); };
		await up('two.csv', 'ord;pos;Phone;Phone\nA1;1;private;office\n');
		const heads = await p.$$eval('#impPreview thead th', (e) => e.map((x) => x.textContent));
		expect(heads[3] === 'Phone (1)' && heads[4] === 'Phone (2)', 'equal headings: ' + heads.join());
		await p.click('.impStep[data-step="1"] [data-imp=to2]');
		await p.evaluate(() => document.querySelector('#impTable').tomselect.setValue('e2e_imp'));
		await p.waitForSelector('#impMapBody tr[data-col=phone]');
		await p.waitForFunction(() => !document.querySelector('.impBusy'));
		await p.selectOption('#impMapBody tr[data-col=phone] .impSrc', 'csv:3');
		await p.selectOption('#impMode', 'update');
		expect((await p.$$eval('#impKey option', (e) => e.filter((x) => x.selected).map((x) => x.value))).join() === 'ord,pos', 'both key columns are chosen');
		const [dl] = await Promise.all([p.waitForEvent('download'), p.click('.impStep[data-step="2"] [data-imp=saveconfig]')]);
		const conf = JSON.parse(fs.readFileSync(await dl.path(), 'utf8'));
		expect(conf.mapping.phone.nth === 2 && conf.mapping.phone.of === 2 && conf.options.key === 'ord,pos', 'saved: ' + JSON.stringify(conf.mapping.phone));
		await p.click('.impStep[data-step="2"] [data-imp=check]');
		await p.waitForSelector('#impResult.alert-success');
		let asked = '';
		p.once('dialog', (d) => { asked = d.message(); });     // accepted by the runner
		await p.click('#impGo');
		await p.waitForSelector('#impNew:not(.d-none)');
		expect(/two\.csv/.test(asked) && /e2e_imp/.test(asked) && /A1\t1\t10\toffice/.test(rows()), 'imported from the page: ' + asked + ' ' + rows());
		// the saved mapping: same file = the second Phone again; only one Phone left = not guessed
		await open(p, 'index.php?p=import');
		const load = async () => { await p.setInputFiles('#impConfigFile', { name: 'c.json', mimeType: 'application/json', buffer: Buffer.from(JSON.stringify(conf)) }); await p.waitForFunction(() => /c\.json/.test(document.querySelector('#impConfigInfo').textContent)); };
		await load();
		await up('three.csv', 'ord;pos;Phone;x;Phone\nA1;1;p;x;o\n');
		await p.waitForTimeout(600);
		await p.click('.impStep[data-step="1"] [data-imp=to2]');
		await p.waitForFunction(() => { const e = document.querySelector('#impMapBody tr[data-col=phone] .impSrc'); return e && e.value !== ''; });
		expect(await p.$eval('#impMapBody tr[data-col=phone] .impSrc', (e) => e.value) === 'csv:4', 'second Phone found again');
		await open(p, 'index.php?p=import');
		await load();
		await up('one.csv', 'ord;pos;Phone\nA1;1;p\n');
		await p.waitForTimeout(600);
		await p.click('.impStep[data-step="1"] [data-imp=to2]');
		await p.waitForSelector('#impMsg .alert-warning');
		expect(await p.$eval('#impMapBody tr[data-col=phone] .impSrc', (e) => e.value) === '' && /Phone/.test(await p.textContent('#impMsg')), 'another number of Phone columns: asked, not guessed');
	} finally {
		drop();
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// Data import: text files read right – separator from whole records, encoding chosen by hand, notes on what is not clear
T.import_reading = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=import');
	const up = async (name, buffer) => { await p.setInputFiles('#impFile', { name, mimeType: 'text/csv', buffer }); await p.waitForFunction((n) => document.querySelector('#impFileInfo').textContent.includes(n) && !document.querySelector('.impBusy'), name); };
	const cells = () => p.$$eval('#impPreview tbody tr', (r) => r.map((x) => [...x.children].slice(1).map((c) => c.textContent)));
	await up('lines.csv', Buffer.from('id;text\n1;"a, b, c\nd, e, f\ng, h, i"\n2;"j, k, l\nm, n, o"\n'));
	expect(await p.$eval('#impDelimiter', (e) => e.value) === ';' && (await cells()).length === 2, 'separator with texts over several lines: ' + JSON.stringify(await cells()));
	await up('east.csv', Buffer.concat([Buffer.from('id;name\n1;'), Buffer.from([0xa3, 0xf3, 0x64, 0x9f]), Buffer.from('\n')]));
	expect((await cells())[0][1] !== 'Łódź', 'not recognised by itself');
	await p.selectOption('#impEncoding', 'windows-1250');
	await p.waitForFunction(() => /Łódź/.test(document.querySelector('#impPreview').textContent), null, { timeout: 5000 });
	expect(/1250/.test(await p.textContent('#impEncInfo')), 'the encoding is shown');
	await up('notes.csv', Buffer.from('id;n;d;x\n1;1,234;03/04/2026;a\n2;5,678;05/06/2026\n'));
	const notes = await p.textContent('#impNotes');
	expect(/"n": 1,234/.test(notes) && /"d": 03\/04\/2026/.test(notes) && /1 rows have fewer/.test(notes), 'notes: ' + notes);
	await up('plain.csv', Buffer.from('id;n\n1;1.50\n'));
	expect(await p.locator('#impNotes.d-none').count() === 1, 'no notes on a plain file');
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// Data export: what was chosen and nothing else – and a file for re-import that comes back exactly
T.export_exact = async (s) => {
	const p = s.ga, X = 'zzzzsys_nunext_export';
	const drop = () => { sql('DROP TABLE IF EXISTS e2e_dx'); sql(`DELETE FROM ${X} WHERE code LIKE 'e2e_dx%'`); };
	const auth = async (url) => { await open(p, url); if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, url); } };
	const store = (id, datasets, format, options) => {
		sql(`DELETE FROM ${X} WHERE ${X}_id = '${id}'`);
		const q = (o) => JSON.stringify(o).replace(/\\/g, '\\\\').replace(/'/g, "''");
		sql(`INSERT INTO ${X} (${X}_id, code, name, description, format, filename, options, datasets, created_by, created_at, updated_by, updated_at, runs) VALUES ('${id}', '${id}', '${id}', '', '${format || 'csv'}', '', '${q(options || { csv: { bom: false } })}', '${q(datasets)}', '', NOW(), '', NOW(), 0)`);
	};
	// the answer of a run: {name, text} of the file or {url, message} of the page it goes to
	const run = (id) => p.evaluate(async (id) => {
		const r = await fetch('index.php?p=dataexport&run=' + id);
		const d = r.headers.get('content-disposition');
		if (d) { const b = new Uint8Array(await r.arrayBuffer()); let t = ''; for (const x of b) t += String.fromCharCode(x); return { name: d, text: new TextDecoder().decode(b), bin: btoa(t) }; }
		const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
		return { message: [...doc.querySelectorAll('.alert, .toast')].map((e) => e.textContent).join(' ') };
	}, id);
	const ds = (o) => Object.assign({ name: '', source: 'table', table: 'e2e_dx', columns: [], where: { m: 'all', c: [] }, sort: [], sql: '', select: '', reimport: false }, o);
	drop();
	try {
		sql('CREATE TABLE e2e_dx (a INT NOT NULL, b VARCHAR(10) NOT NULL, amount DECIMAL(20,2) NULL, rate DOUBLE NULL, at TIMESTAMP NULL, note TEXT NULL, PRIMARY KEY (a, b))');
		sql("INSERT INTO e2e_dx (a, b, amount, rate, at, note) VALUES (1, 'x', 1234.50, 0.0000000000004, '2026-03-04 05:06:07', ''), (1, 'y', -5, 2, NULL, NULL), (2, '007', 0, 0, NULL, '=1+1'), (3, 'z', 1, 1, NULL, '''quoted')");
		if (!SQLITE) sql("UPDATE e2e_dx SET amount = 123456789012345.67 WHERE b = 'y'");
		await auth('index.php?p=dataexport');
		store('e2e_dx1', [ds({})]);
		let r = await run('e2e_dx1');
		expect(/1;x;1234\.5;0\.0000000000004;/.test(r.text) && /2026-03-04 05:06:07/.test(r.text) && (SQLITE || /1;y;123456789012345\.67;2;/.test(r.text)), 'values: ' + JSON.stringify(r));
		if (!SQLITE) {
			store('e2e_dx1', [ds({})], 'csv', { csv: { bom: false, decimal: ',' } });
			expect(/;123456789012345,67;/.test((await run('e2e_dx1')).text), 'decimal comma for a long number');
		}
		// a column, condition or sort column that is gone; none ticked; a condition that is no number
		for (const [what, d, re] of [['column', { columns: [{ col: 'a' }, { col: 'gone1' }] }, /gone1/], ['condition', { where: { m: 'all', c: [['gone2', 'eq', '1', '']] } }, /gone2/],
			['sort', { sort: [['gone3', 'asc']] }, /gone3/], ['none', { none: true }, /No column/], ['number', { where: { m: 'all', c: [['a', 'eq', 'abc', '']] } }, /abc/],
			['query column', { source: 'sql', sql: 'SELECT a FROM e2e_dx', columns: [{ col: 'a' }, { col: 'gone4' }] }, /gone4/]]) {
			store('e2e_dx1', [ds(d)]);
			r = await run('e2e_dx1');
			expect(!r.text && re.test(r.message), what + ' must stop the export: ' + JSON.stringify(r));
		}
		// … and the editor shows it, so that it can be taken out
		store('e2e_dx1', [ds({ columns: [{ col: 'a' }, { col: 'gone1' }], where: { m: 'all', c: [['gone2', 'eq', '1', '']] } })]);
		await auth('index.php?p=dataexport&id=e2e_dx1');
		await p.waitForSelector('.dxpCols tr[data-col=gone1].table-warning .dxpGone');
		expect(await p.$eval('.dxpCondCol', (e) => e.value) === 'gone2', 'condition shown as stored');
		await p.click('.dxpCols tr[data-col=gone1] .dxpColOn');
		await p.click('.dxpCondRemove');
		await Promise.all([p.waitForNavigation(), p.click('#dxpSave')]);
		r = await run('e2e_dx1');
		expect(r.text && r.text.startsWith('a\r\n1\r\n'), 'repaired: ' + JSON.stringify(r));
		await auth('index.php?p=dataexport&id=e2e_dx1');
		await p.waitForSelector('#dxpColsNone');
		await p.click('#dxpColsNone');
		await Promise.all([p.waitForNavigation(), p.click('#dxpSave')]);
		expect(/No column/.test(await p.textContent('body')) && JSON.parse(sql(`SELECT datasets FROM ${X} WHERE ${X}_id = 'e2e_dx1'`))[0].columns.length === 1, 'none ticked is not stored');
		// two datasets of the same name: two files
		store('e2e_dx1', [ds({ name: 'Same', columns: [{ col: 'a' }] }), ds({ name: 'same', columns: [{ col: 'b' }] }), ds({ name: 'Same', columns: [{ col: 'note' }] })]);
		r = await run('e2e_dx1');
		const names = execSync('python3 -I -c "import sys, base64, io, zipfile; print(\'|\'.join(zipfile.ZipFile(io.BytesIO(base64.b64decode(sys.stdin.read()))).namelist()))"', { input: r.bin }).toString().trim();
		expect(names === 'Same.csv|same (2).csv|Same (3).csv', 'files in the zip: ' + names);
		// for re-import: fixed format whatever the options say; on the page the file is recognised and nothing counts as changed
		store('e2e_dx1', [ds({ reimport: true })], 'csv', { csv: { bom: true, head: false, decimal: ',', null: 'NULL', sep: 'comma' } });
		r = await run('e2e_dx1');
		expect(/a,b,amount,rate,at,note,nunext-reimport-1/.test(r.text) && /\r\n1,x,1234\.5,[^\r]*,\\E,\r\n/.test(r.text) && /,'=1\+1,/.test(r.text), 're-import file: ' + r.text);
		const was = sql('SELECT * FROM e2e_dx ORDER BY a, b');
		await open(p, 'index.php?p=import');
		await p.setInputFiles('#impFile', { name: 'back.csv', mimeType: 'text/csv', buffer: Buffer.from(r.text.replace('1234.5', '1235.5')) });
		await p.waitForFunction(() => /back\.csv/.test(document.querySelector('#impFileInfo').textContent));
		await p.click('.impStep[data-step="1"] [data-imp=to2]');
		await p.evaluate(() => document.querySelector('#impTable').tomselect.setValue('e2e_dx'));
		await p.waitForSelector('#impProfileWrap:not(.d-none)');
		await p.waitForFunction(() => document.querySelector('#impMode').value === 'update' && !document.querySelector('.impBusy'));
		expect(await p.isChecked('#impProfile') && await p.isDisabled('#impDecimal') && await p.$$eval('#impMapBody .impSrc', (e) => e.every((x) => x.value !== '')), 'recognised, all columns mapped');
		await p.click('.impStep[data-step="2"] [data-imp=check]');
		await p.waitForSelector('#impResult:not(.d-none)');
		const sums = await p.$$eval('#impSummary .fs-3', (e) => e.map((x) => x.textContent).join());
		expect(sums === '0,1,3,0', 'one changed amount, the rest as it was: ' + sums + ' ' + await p.textContent('#impErrBody'));
		await p.click('#impGo');
		await p.waitForSelector('#impNew:not(.d-none)');
		expect(sql('SELECT * FROM e2e_dx ORDER BY a, b').replace('1235.5', '1234.5') === was, 'only the amount changed:\n' + sql('SELECT * FROM e2e_dx ORDER BY a, b') + '\n' + was);
		// a view has no key to write back to
		store('e2e_dx1', [ds({ source: 'sql', sql: 'SELECT 1 AS n', reimport: true })]);
		expect(/^\uFEFF?n\r\n1/.test((await run('e2e_dx1')).text), 'a query ignores the option');
	} finally {
		drop();
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.api_playground_exact = async (s) => {
	// the answer as it came (large numbers), and variables without a value are named before anything is sent
	const p = s.ga, re = /api\.php\/v1\//;
	let sent = 0;
	const raw = '{"id":9007199254740993,"price":1.10,"list":[],"o":{},"t":"a \\"q\\" {x}: [1,2]","n":[1,-2.50e3,null,true]}';
	sql("INSERT INTO zzzzsys_nunext_api_client (zzzzsys_nunext_api_client_id, name, client_id, scopes, user_id, active, rate_limit, created_at) VALUES ('e2epgx','E2E exact','nk_e2epgx','[\"records:read\"]','"
		+ sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_carla'") + "',1,100,NOW())");
	try {
		await p.route(re, (r) => { if (r.request().method() === 'OPTIONS') return r.continue(); sent++; return r.fulfill({status: 200, contentType: 'application/json', body: raw}); });
		await open(p, 'index.php?p=apiplayground');
		await p.selectOption('#apgClient', 'e2epgx');
		await p.fill('#apgPath', '/v1/me');
		await p.click('#apgSend');
		await p.waitForFunction(() => /9007/.test(document.getElementById('apgResBody').textContent));
		const txt = await p.textContent('#apgResBody');
		expect(txt.includes('9007199254740993') && txt.includes('1.10') && txt.includes('-2.50e3') && txt.replace(/\s*\n\s*/g, '').replace(/": /g, '":').replace(/a \\"q\\" \{x\}: /, 'a \\"q\\" {x}: ') === raw, 'answer changed: ' + txt);
		expect(/\n {2}"price"/.test(txt) && /"list": \[\]/.test(txt), 'indented: ' + txt);
		await p.fill('#apgPath', '/v1/users/{{last_id}}'); await p.click('#apgSend');
		for (let i = 0; i < 40 && sent < 2; i++) await p.waitForTimeout(50);
		// missing variables: in the address, in the body, in a header
		const before = sent, err = () => p.textContent('[data-for="path"]');
		await p.fill('#apgPath', '/v1/users/{{ nobody_id }}'); await p.click('#apgSend'); await p.waitForTimeout(200);
		expect(/\{\{nobody_id\}\}/.test(await err()), 'missing in the address: ' + await err());
		await p.selectOption('#apgMethod', 'POST'); await p.fill('#apgPath', '/v1/users'); await p.click('#apgBodyTab'); await p.fill('#apgBody', '{"a": "{{one}}", "b": "{{two}}"}');
		await p.click('#apgSend'); await p.waitForTimeout(200);
		expect(/\{\{one\}\}, \{\{two\}\}/.test(await err()) && sent === before, 'missing in the body: ' + await err() + ' sent ' + (sent - before));
		// Format keeps the numbers too
		await p.fill('#apgBody', '{"id":9007199254740993}'); await p.click('#apgFormat');
		expect(await p.inputValue('#apgBody') === '{\n  "id": 9007199254740993\n}', 'format: ' + await p.inputValue('#apgBody'));
	} finally { await p.unroute(re); sql("DELETE FROM zzzzsys_nunext_api_client WHERE zzzzsys_nunext_api_client_id = 'e2epgx'"); p.errors.length = 0; }
};
