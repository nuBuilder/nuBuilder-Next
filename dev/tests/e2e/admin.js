// e2e tests: File Manager, projects, self-test, compatibility check, audit – read by dev/tests/e2e.js into its scope (helpers: login, open, sql, expect, BASE, SITE …)
/* eslint-disable no-undef */

T.audit_history = async (s) => {
	const p = s.ga;
	if (sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'zzzzsys_nunext_audit'") === '0') throw new Error('audit table missing');
	const n = sql("SELECT COUNT(*) FROM zzzzsys_nunext_audit WHERE record_id = '" + s.cust + "'");
	if (n === '0') { s.skip = 'audit trail off'; return; }
	await open(p, 'index.php?p=audithistory&f=samplecustomer&r=' + s.cust);
	expect(await p.locator('.nuAudChange').count() >= 2, 'history incomplete');
	await p.locator('.nuAudTable tr', { hasText: 'cus_name' }).first().locator('.nuAudRestore').click();
	await p.waitForSelector('.js-confirm-ok', { state: 'visible' }); await p.click('.js-confirm-ok'); await p.waitForLoadState('networkidle');
	expect(sql("SELECT cus_name FROM sample_customer WHERE sample_customer_id = '" + s.cust + "'") === 'E2E Customer', 'restore did not put the old value back');
	await open(p, 'index.php?p=audit&table=sample_customer');
	expect(await p.locator('table.nu-table tbody tr').count() > 0, 'audit list empty');
};

// 0.8.536: searchable selects (Tom Select) for long lists – builder objects (lookup / sub-form / run form / report / display procedure)
// and own pages (start form, launch form, e-mail template form, cloner, dashboard widget, time zone); object ID: trimmed, checked while typing
T.searchable_selects = async (s) => {
	const p = s.ga;
	const ts = async (path, ids) => {
		await open(p, path);
		if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, path); }
		for (const id of ids) expect(await p.locator(id + '.tomselected').count() === 1, path + ': ' + id + ' not searchable');
	};
	await ts('index.php?p=accesslevel&id=sample_editor', ['#sal_zzzzsys_form_id']);
	await ts('index.php?p=procedures&id=new', ['#sph_zzzzsys_form_id']);
	await ts('index.php?p=emailtemplates&id=new', ['#emt_form_id']);
	await ts('index.php?p=cloner&id=new', ['#clSource', '#clDest']);
	await ts('index.php?p=dashboards&id=sample_dash_country&w=new', ['#dSelect', '#dPhp']);
	await ts('index.php?p=setupwizard', ['#timezone']);
	// design mode (0.8.670, before: the builder): lookup / sub-form objects of "Sample: all objects", the object ID check
	sql("DELETE FROM zzzzsys_nunext_form_draft WHERE form_id = 'sampleall'");
	await open(p, 'index.php?p=form&f=sampleall&r=-1&design=1'); await p.waitForSelector('#nuDsRail'); await p.waitForTimeout(600);
	for (const [type, key] of [['lookup', 'sob_lookup_zzzzsys_form_id'], ['subform', 'sob_subform_zzzzsys_form_id']]) {
		const id = sql("SELECT sob_all_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'sampleall' AND sob_all_type = '" + type + "' LIMIT 1");
		if (!id) continue;
		await p.click('#nuDsRailStructure'); await p.waitForTimeout(300);
		await p.click('#nuDsTree .nuDsTreeRow[data-id="' + id + '"]'); await p.waitForTimeout(600); await p.click("#nuDsFly .btn-close");
		expect(await p.locator('#nuDsPanel select[data-key=' + key + '].tomselected').count() === 1, type + ': form select not searchable');
	}
	const idf = p.locator('#nuDsPanel input[data-key=sob_all_id]');
	await idf.fill('bad id-1'); await idf.dispatchEvent('change'); await p.waitForTimeout(200);
	expect(await idf.evaluate(e => e.classList.contains('is-invalid')), 'invalid ID marked');
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	await p.evaluate(() => { if (window.nuLeaveGuard) window.nuLeaveGuard.isDirty = () => false; });
};

T.audit_hidden_field = async (s) => {                    // 0.8.367: the history shows only fields the user sees; no restore of others
	const p = s.ga, id = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	if (sql("SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'samplecustomer' AND sob_all_id = 'cus_credit'") !== '1') { s.skip = 'no field cus_credit'; return; }
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + id);
	await p.evaluate(() => { const e = document.getElementById('cus_credit'); e.value = '4321'; e.dispatchEvent(new Event('change', { bubbles: true })); });   // on tab 2
	await setField(p, '#cus_phone', '+1 555 000 0001');
	await save(p);
	const aid = sql("SELECT zzzzsys_nunext_audit_id FROM zzzzsys_nunext_audit WHERE record_id = '" + id + "' AND column_name = 'cus_credit' ORDER BY changed_at DESC LIMIT 1");
	if (!aid) { s.skip = 'audit trail off'; return; }
	sql("UPDATE zzzzsys_object SET sob_all_access = '3' WHERE sob_all_zzzzsys_form_id = 'samplecustomer' AND sob_all_id = 'cus_credit'");   // now admin only
	const u = await login('sample_ben', UPW);
	await open(u, 'index.php?p=audithistory&f=samplecustomer&r=' + id);
	const body = await u.textContent('body');
	expect(/cus_phone/.test(body), 'the visible field is missing in the history');
	expect(!/cus_credit|4321/.test(body), 'the admin-only field shows in the history');
	await csrfPost(u, 'index.php?p=audithistory&f=samplecustomer&r=' + id, { action: 'restore', id: aid });
	expect(Number(sql("SELECT cus_credit FROM sample_customer WHERE sample_customer_id = '" + id + "'")) === 4321, 'a user restored a field he does not see');
	await u.context().close();
};

// File Manager = the page nuFiles (0.8.479, handover nuFiles C1–C5 / C9): Tiny File Manager removed by step 0023, ?p=filemanager sets up the
// page form for the globeadmin, entries in the start page / ⋮ menu, page API vendor / recentAuth / reauthUrl / dataDir / dangerousName
// 0.8.771: File Manager – a right-click on a file or folder opens its ⋮ menu at the pointer (desktop); the ⋮ button still works afterwards
T.file_manager_ctx = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false, dir = '', created = [];
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		dir = set.shares.find(x => x.id === 'uploads').path;
		const f = path.join(dir, 'e2e_ctx.txt'), d = path.join(dir, 'e2e_ctx_dir');
		if (!fs.existsSync(f)) { fs.writeFileSync(f, 'hello'); created.push(f); }
		if (!fs.existsSync(d)) { fs.mkdirSync(d); created.push(d); }
		await open(ga, 'index.php?p=filemanager');
		await ga.evaluate(() => { location.hash = '#/uploads/'; });   // the globeadmin starts in the web root (0.8.1315)
		await ga.waitForSelector('#nufRows tr[data-key="e2e_ctx.txt"]');
		const row = ga.locator('#nufRows tr[data-key="e2e_ctx.txt"]');
		const box = await row.locator('.nuf-c-name').boundingBox();
		const x = box.x + 40, y = box.y + box.height / 2;
		await ga.mouse.click(x, y, { button: 'right' });
		const menu = row.locator('.dropdown-menu');
		await menu.waitFor({ state: 'visible' });
		const mb = await menu.boundingBox();
		expect(Math.abs(mb.x - x) < 30 && mb.y >= y - 5 && mb.y < y + 40, 'menu at the pointer: ' + JSON.stringify(mb) + ' / ' + x + ',' + y);
		expect(await row.evaluate(r => r.classList.contains('table-active')), 'the row is selected');
		expect(await menu.locator('.dropdown-item').count() >= 3, 'menu entries');
		await ga.keyboard.press('Escape');
		await menu.waitFor({ state: 'hidden' });
		// a folder too; then the ⋮ button opens the menu next to itself again
		const drow = ga.locator('#nufRows tr[data-key="e2e_ctx_dir"]');
		await drow.locator('.nuf-c-size').click({ button: 'right' });
		await drow.locator('.dropdown-menu').waitFor({ state: 'visible' });
		expect(await ga.locator('#nufRows tr.table-active').count() === 1, 'only the right-clicked row selected');
		await ga.keyboard.press('Escape');
		await row.locator('.nuf-more').click();
		await menu.waitFor({ state: 'visible' });
		const bb = await row.locator('.nuf-more').boundingBox(), mb2 = await menu.boundingBox();
		expect(Math.abs((mb2.x + mb2.width) - (bb.x + bb.width)) < 30, 'the ⋮ menu sits at its button again: ' + JSON.stringify(mb2));
	} finally {
		created.reverse().forEach(x => fs.rmSync(x, { recursive: true, force: true }));
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

// 0.8.1056: File Manager on phones – the shares side bar closes without choosing anything: tap outside (backdrop), Esc, swipe left
T.file_manager_side_close = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false;
	const vp = ga.viewportSize();
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		await ga.setViewportSize({ width: 390, height: 800 });
		await open(ga, 'index.php?p=filemanager');
		await ga.waitForSelector('#nufSideToggle', { state: 'visible' });
		const isOpen = () => ga.evaluate(() => document.getElementById('nufApp').classList.contains('nuf-side-open'));
		const shown = () => ga.evaluate(() => document.getElementById('nufSide').getBoundingClientRect().right > 10);
		const openSide = async () => {
			await ga.click('#nufSideToggle');
			await ga.waitForTimeout(350);
			expect(await isOpen() && await shown(), 'side bar open');
			expect(await ga.getAttribute('#nufSideToggle', 'aria-expanded') === 'true', 'aria-expanded true');
		};
		// tap outside the side bar
		await openSide();
		await ga.mouse.click(370, 400);
		await ga.waitForTimeout(350);
		expect(!(await isOpen()) && !(await shown()), 'closed by a tap outside');
		expect(await ga.getAttribute('#nufSideToggle', 'aria-expanded') === 'false', 'aria-expanded false');
		// Esc
		await openSide();
		await ga.keyboard.press('Escape');
		await ga.waitForTimeout(350);
		expect(!(await isOpen()), 'closed by Esc');
		// swipe to the left inside the side bar
		await openSide();
		await ga.evaluate(() => {
			const el = document.getElementById('nufSide');
			const tp = (x) => new Touch({ identifier: 1, target: el, clientX: x, clientY: 300 });
			el.dispatchEvent(new TouchEvent('touchstart', { touches: [tp(200)], changedTouches: [tp(200)], bubbles: true }));
			el.dispatchEvent(new TouchEvent('touchend', { touches: [], changedTouches: [tp(80)], bubbles: true }));
		});
		await ga.waitForTimeout(350);
		expect(!(await isOpen()), 'closed by a swipe to the left');
		// the toggle still closes it, and wide screens show no backdrop
		await openSide();
		await ga.click('#nufSideToggle', { force: true }).catch(() => {});
		await ga.setViewportSize(vp);
		expect(await ga.evaluate(() => getComputedStyle(document.getElementById('nufSideBackdrop')).display) === 'none', 'no backdrop on wide screens');
	} finally {
		await ga.setViewportSize(vp);
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

// 0.8.1057: File Manager path – phones: ‹ parent + folder name ▾ (the whole path as a list); wider: folders in between fold into "…"
T.file_manager_path = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false, base = '';
	const vp = ga.viewportSize();
	const deep = ['e2e_path', 'projects', '2026', 'customer-letters', 'scans-before-migration', 'originals-second-round'];
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		base = path.join(set.shares.find(x => x.id === 'uploads').path, 'e2e_path');
		fs.mkdirSync(path.join(base, ...deep.slice(1)), { recursive: true });
		await ga.setViewportSize({ width: 390, height: 800 });
		await open(ga, 'index.php?p=filemanager');
		await ga.waitForSelector('#nufCrumbs', { state: 'attached' });
		const url = ga.url().split('#')[0];
		await ga.goto(url + '#/uploads/' + deep.join('/'));
		await ga.waitForFunction(() => (document.querySelector('#nufPhPath .nuf-ph-title span') || {}).textContent === 'originals-second-round');
		expect(await ga.isHidden('#nufCrumbs'), 'phone: no breadcrumb');
		await ga.waitForTimeout(300);
		const t = await ga.locator('#nufPhPath .nuf-ph-title').boundingBox(), sp = await ga.locator('#nufPhPath .nuf-ph-title span');
		expect(await sp.evaluate(e => e.scrollWidth <= e.clientWidth + 1), 'phone: the folder name is not cut');
		const tg = await ga.locator('#nufSideToggle').boundingBox();
		expect(t && tg, 'phone: title / ☰ shown: ' + JSON.stringify([t, tg]));
		expect(Math.abs((t.y + t.height / 2) - (tg.y + tg.height / 2)) < 8, 'phone: path in the row of ☰');
		expect((await ga.getAttribute('#nufPhPath .nuf-ph-up', 'href')).endsWith('/scans-before-migration'), 'phone: ‹ goes to the parent');
		await ga.click('#nufPhPath .nuf-ph-title');
		await ga.waitForSelector('#nufPhPath .nuf-ph-menu.show');
		const n = await ga.locator('#nufPhPath .nuf-ph-menu .dropdown-item').count();
		expect(n === deep.length + 1, 'phone: every level in the list: ' + n);
		const mb = await ga.locator('#nufPhPath .nuf-ph-menu').boundingBox();
		expect(mb.x >= 0 && mb.x + mb.width <= 391, 'phone: the list fits the screen: ' + JSON.stringify(mb));
		await ga.locator('#nufPhPath .nuf-ph-menu a.dropdown-item', { hasText: '2026' }).click();
		await ga.waitForFunction(() => (document.querySelector('#nufPhPath .nuf-ph-title span') || {}).textContent === '2026');
		await ga.click('#nufPhPath .nuf-ph-up', { timeout: 6000 });
		await ga.waitForFunction(() => (document.querySelector('#nufPhPath .nuf-ph-title span') || {}).textContent === 'projects');
		// wider: the breadcrumb folds the middle into "…"
		await ga.setViewportSize({ width: 700, height: 800 });
		await ga.goto(url + '#/uploads/' + deep.join('/'));
		await ga.waitForFunction(() => document.querySelector('#nufCrumbs .nuf-crumb-more'));
		await ga.waitForTimeout(300);                          // the resize of setViewportSize fits the breadcrumb 120 ms later
		const last = ga.locator('#nufCrumbs li[data-i]:last-child');
		expect(await last.evaluate(e => e.scrollWidth <= e.clientWidth + 1 && e.textContent === 'originals-second-round'), 'wide: the current folder is not cut');
		expect(await ga.locator('#nufCrumbs li[data-i="0"]').isVisible(), 'wide: the share stays');
		await ga.click('#nufCrumbs .nuf-crumb-more-btn', { timeout: 7000 });
		const hid = await ga.locator('#nufCrumbs .nuf-crumb-more .dropdown-item').allTextContents();
		expect(hid.length >= 1 && hid[0].trim() === 'e2e_path', 'wide: hidden folders in the … menu: ' + JSON.stringify(hid));
		await ga.evaluate(() => window.dispatchEvent(new Event('resize')));
		await ga.waitForTimeout(300);
		expect(await ga.locator('#nufCrumbs .nuf-crumb-more .dropdown-menu.show').count() === 1, 'wide: a resize keeps the open … menu');
		const mm = await ga.locator('#nufCrumbs .nuf-crumb-more .dropdown-menu').boundingBox();
		expect(mm && mm.height > 20, 'wide: the … menu is not clipped: ' + JSON.stringify(mm));
		await ga.locator('#nufCrumbs .nuf-crumb-more .dropdown-item').first().click({ timeout: 7000 });
		await ga.waitForFunction(() => (document.querySelector('#nufCrumbs li[data-i]:last-child') || {}).textContent === 'e2e_path');
		expect(await ga.locator('#nufCrumbs .nuf-crumb-more').count() === 0, 'wide: no … for a short path');
	} finally {
		await ga.setViewportSize(vp);
		if (base) fs.rmSync(base, { recursive: true, force: true });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

T.file_manager_phone_col = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga, vp = ga.viewportSize();
	let made = false, file = '';
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		const dir = set.shares.find(x => x.id === 'uploads').path;
		fs.mkdirSync(dir, { recursive: true });
		file = path.join(dir, 'e2e_phone_col.txt');
		fs.writeFileSync(file, 'x'.repeat(2048));
		await ga.setViewportSize({ width: 390, height: 800 });
		await open(ga, 'index.php?p=filemanager');
		await ga.waitForSelector('#nufCrumbs', { state: 'attached' });
		await ga.evaluate(() => { try { localStorage.removeItem('nufPhoneCol'); } catch (e) { /* */ } });
		await ga.goto(ga.url().split('#')[0] + '#/uploads/');
		await ga.reload(); await ga.waitForLoadState('networkidle');
		await ga.waitForFunction(() => [...document.querySelectorAll('tbody tr')].some(x => /e2e_phone_col/.test(x.textContent)));
		const vis = () => ga.evaluate(() => { const r = [...document.querySelectorAll('#nufBody tr, tbody tr')].find(x => /e2e_phone_col/.test(x.textContent));
			return { size: r.querySelector('.nuf-c-size').offsetParent !== null, time: r.querySelector('.nuf-c-time').offsetParent !== null }; });
		let v = await vis();
		expect(v.size && !v.time, 'phone: size first: ' + JSON.stringify(v));
		const b = await ga.locator('#nufColToggle').boundingBox(), rb = await ga.locator('#nufRefreshBtn').boundingBox();
		expect(b && rb && b.x < rb.x && Math.abs(b.y - rb.y) < 4, 'toggle left of Refresh: ' + JSON.stringify([b, rb]));
		await ga.click('#nufColToggle');
		v = await vis();
		expect(!v.size && v.time && await ga.getAttribute('#nufColToggle', 'aria-pressed') === 'true', 'phone: date after the toggle: ' + JSON.stringify(v));
		await ga.reload(); await ga.waitForFunction(() => [...document.querySelectorAll('tbody tr')].some(x => /e2e_phone_col/.test(x.textContent)));
		v = await vis();
		expect(v.time && !v.size, 'remembered after a reload: ' + JSON.stringify(v));
		await ga.setViewportSize({ width: 1280, height: 800 });
		await ga.waitForTimeout(200);
		v = await vis();
		expect(v.time && v.size && !(await ga.isVisible('#nufColToggle')), 'wide: both columns, no toggle: ' + JSON.stringify(v));
		await ga.evaluate(() => { try { localStorage.removeItem('nufPhoneCol'); } catch (e) { /* */ } });
	} finally {
		await ga.setViewportSize(vp);
		if (file) fs.rmSync(file, { force: true });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

T.file_manager_grid = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga, vp = ga.viewportSize();
	let made = false; const files = [];
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		const dir = set.shares.find(x => x.id === 'uploads').path;
		fs.mkdirSync(dir, { recursive: true });
		const put = (n, data) => { const f = path.join(dir, n); fs.writeFileSync(f, data); files.push(f); };
		// a 600 x 300 PNG made by PHP's GD (the test needs GD like the feature)
		const png = path.join(dir, 'e2e_grid_pic.png'); files.push(png);
		execSync(`php -r '$i = imagecreatetruecolor(600, 300); imagefill($i, 0, 0, imagecolorallocate($i, 200, 60, 60)); imagepng($i, $argv[1]);' ${JSON.stringify(png)}`);
		put('e2e_grid_note.txt', 'hello');
		put('e2e_grid_vec.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="20"><rect width="40" height="20" fill="green"/></svg>');
		put('e2e_grid_fake.jpg', 'this is not a picture');
		await open(ga, 'index.php?p=filemanager');
		await ga.waitForSelector('#nufCrumbs', { state: 'attached' });
		await ga.evaluate(() => { try { localStorage.removeItem('nufLayout'); } catch (e) { /* */ } });
		await ga.goto(ga.url().split('#')[0] + '#/uploads/');
		await ga.reload(); await ga.waitForLoadState('networkidle');
		await ga.waitForFunction(() => [...document.querySelectorAll('#nufRows tr')].some(x => /e2e_grid_pic/.test(x.textContent)));
		expect(await ga.isVisible('#nufTable') && !(await ga.isVisible('#nufGrid')), 'the list is the default');
		await ga.click('#nufLayoutBtn');
		await ga.waitForSelector('#nufGrid .nuf-tile[data-key="e2e_grid_pic.png"]');
		expect(!(await ga.isVisible('#nufTable')) && await ga.getAttribute('#nufLayoutBtn', 'aria-pressed') === 'true', 'tiles instead of the table');
		await ga.locator('.nuf-tile[data-key="e2e_grid_pic.png"]').scrollIntoViewIfNeeded();
		await ga.waitForFunction(() => { const i = document.querySelector('.nuf-tile[data-key="e2e_grid_pic.png"] img'); return i && i.complete && i.naturalWidth > 0; });
		const pic = await ga.evaluate(() => { const i = document.querySelector('.nuf-tile[data-key="e2e_grid_pic.png"] img'); return { w: i.naturalWidth, h: i.naturalHeight, shown: i.offsetParent !== null, src: i.getAttribute('src') }; });
		expect(pic.w === 256 && pic.h === 128 && pic.shown && /action=thumb/.test(pic.src), 'thumbnail 256 x 128 from the server: ' + JSON.stringify(pic));
		// pictures load lazily: bring the tiles into view
		await ga.locator('.nuf-tile[data-key="e2e_grid_vec.svg"]').scrollIntoViewIfNeeded();
		await ga.locator('.nuf-tile[data-key="e2e_grid_fake.jpg"]').scrollIntoViewIfNeeded();
		await ga.waitForFunction(() => { const i = document.querySelector('.nuf-tile[data-key="e2e_grid_vec.svg"] img'); return i && i.complete && i.naturalWidth > 0; });
		await ga.waitForFunction(() => !document.querySelector('.nuf-tile[data-key="e2e_grid_fake.jpg"] img'));
		const ico = await ga.evaluate(() => ['e2e_grid_fake.jpg', 'e2e_grid_note.txt'].map(k => { const t = document.querySelector('.nuf-tile[data-key="' + k + '"]'); return !t.querySelector('img') && t.querySelector('.nuf-thumb .bi').offsetParent !== null; }));
		expect(ico[0] && ico[1], 'a broken picture and a text file show the type icon: ' + JSON.stringify(ico));
		expect(fs.existsSync(path.join(SITE, 'custom/pages/nufiles/_data/thumbs/uploads')) && fs.readdirSync(path.join(SITE, 'custom/pages/nufiles/_data/thumbs/uploads')).length >= 1, 'the thumbnail is kept in the data folder');
		// the answer of the server: picture type, cached privately; no thumbnail = an empty answer
		const r = await ga.evaluate(async (src) => { const a = await fetch(src); const b = await fetch(src.replace('e2e_grid_pic.png', 'e2e_grid_fake.jpg')); return [a.status, a.headers.get('content-type'), a.headers.get('cache-control'), b.status]; }, pic.src);
		expect(r[0] === 200 && r[1] === 'image/png' && /private/.test(r[2]) && r[3] === 204, 'thumb answers: ' + JSON.stringify(r));
		// selection, right-click menu, sort
		await ga.click('.nuf-tile[data-key="e2e_grid_note.txt"] .nuf-thumb');
		await ga.click('.nuf-tile[data-key="e2e_grid_pic.png"] .nuf-thumb', { modifiers: ['Control'] });
		expect(await ga.locator('#nufGrid .nuf-tile.nuf-sel').count() === 2 && !(await ga.isDisabled('#nufDownloadBtn')), 'click + Ctrl+click select two tiles');
		await ga.click('.nuf-tile[data-key="e2e_grid_vec.svg"] .nuf-thumb', { button: 'right' });
		await ga.waitForSelector('.nuf-tile[data-key="e2e_grid_vec.svg"] .dropdown-menu.show');
		expect(await ga.locator('#nufGrid .nuf-tile.nuf-sel').count() === 1, 'right-click selects the tile');
		await ga.keyboard.press('Escape');
		await ga.click('#nufGridBar .nuf-sort[data-sort=size]');
		const order = await ga.evaluate(() => [...document.querySelectorAll('#nufGrid .nuf-tile[data-key^=e2e_grid]')].map(x => x.getAttribute('data-key')));
		expect(order[0] === 'e2e_grid_pic.png' || order[order.length - 1] === 'e2e_grid_pic.png', 'sorted by size from the bar: ' + order.join(','));
		await ga.click('#nufGridBar .nuf-sort[data-sort=name]');
		await ga.reload(); await ga.waitForSelector('#nufGrid .nuf-tile[data-key="e2e_grid_pic.png"]');
		expect(!(await ga.isVisible('#nufTable')), 'remembered after a reload');
		await ga.setViewportSize({ width: 390, height: 800 });
		await ga.waitForTimeout(200);
		const ph = await ga.evaluate(() => { const t = [...document.querySelectorAll('#nufGrid .nuf-tile')].slice(0, 3).map(x => x.getBoundingClientRect()); return { same: Math.abs(t[0].top - t[1].top) < 2, next: t[2].top > t[0].top + 10, over: document.documentElement.scrollWidth > window.innerWidth + 1 }; });
		expect(ph.same && ph.next && !ph.over, 'phones: two tiles per row: ' + JSON.stringify(ph));
		await ga.setViewportSize(vp);
		await ga.click('#nufLayoutBtn');
		await ga.waitForFunction(() => [...document.querySelectorAll('#nufRows tr')].some(x => /e2e_grid_pic/.test(x.textContent)));
		expect(await ga.isVisible('#nufTable') && !(await ga.isVisible('#nufGrid')), 'back to the list');
	} finally {
		await ga.setViewportSize(vp);
		await ga.evaluate(() => { try { localStorage.removeItem('nufLayout'); localStorage.removeItem('nufSort'); } catch (e) { /* */ } }).catch(() => {});
		files.forEach(f => fs.rmSync(f, { force: true }));
		if (SITE) fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data/thumbs'), { recursive: true, force: true });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

T.file_manager_toolbar_row = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false, selFile = '';
	const vp = ga.viewportSize();
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		await open(ga, 'index.php?p=filemanager');
		await ga.waitForSelector('#nufUploadBtn', { state: 'visible' });
		for (const w of [320, 360, 390]) {
			await ga.setViewportSize({ width: w, height: 700 });
			await ga.waitForTimeout(250);
			const r = await ga.evaluate(() => {
				const items = [...document.querySelectorAll('#nufTools > .btn, #nufTools > .btn-group')].filter(e => e.offsetParent);
				const tops = [...new Set(items.map(e => Math.round(e.getBoundingClientRect().top)))];
				const sep = [...document.querySelectorAll('#nufTools .nuf-sep')].some(e => e.offsetParent);
				const right = Math.max(...items.map(e => e.getBoundingClientRect().right));
				return { n: items.length, tops, sep, right, h: Math.min(...items.map(e => e.getBoundingClientRect().height)) };
			});
			expect(r.n >= 5 && r.tops.length === 1, w + ' px: one row: ' + JSON.stringify(r));
			expect(!r.sep && r.right <= w, w + ' px: no separator, inside the screen: ' + JSON.stringify(r));
			expect(r.h >= 28, w + ' px: buttons still easy to tap: ' + r.h);
		}
		await ga.setViewportSize({ width: 390, height: 700 });
		await ga.waitForTimeout(200);
		const wNone = await ga.evaluate(() => ['nufUploadBtn', 'nufMkdirBtn', 'nufNewFileBtn', 'nufLayoutBtn', 'nufRefreshBtn']
			.map(id => document.getElementById(id)).filter(e => e && e.offsetParent).map(e => Math.round(e.getBoundingClientRect().width)));
		// 0.8.1309: the phone toolbar follows the selection – none: Upload / New …, no Download … Delete; some: × n + Download … Delete only
		const vis = () => ga.evaluate(() => [...document.querySelectorAll('#nufTools > .btn, #nufTools > .btn-group')].filter(e => e.offsetParent)
			.map(e => e.id || (e.querySelector('[id]') || {}).id || '?'));
		let ids = await vis();
		expect(!ids.includes('nufDeleteBtn') && !ids.includes('nufDownloadBtn') && ids.includes('nufMkdirBtn') && !ids.includes('nufSelClear'), 'no selection: ' + ids);
		if (!(await ga.locator('#nufRows .nuf-c-check input').count())) {
			const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
			const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
			selFile = path.join(set.shares.find(x => x.id === 'uploads').path, 'e2e_phone_sel.txt');
			fs.writeFileSync(selFile, 'x');
			await ga.click('#nufRefreshBtn');
			await ga.waitForSelector('#nufRows .nuf-c-check input');
		}
		await ga.locator('#nufRows .nuf-c-check input').first().check();
		await ga.waitForTimeout(150);
		ids = await vis();
		expect(ids.includes('nufDeleteBtn') && ids.includes('nufSelClear') && !ids.includes('nufMkdirBtn') && !ids.includes('nufUploadBtn')
			&& !ids.includes('nufRefreshBtn'), 'selection: ' + ids);
		const one = await ga.evaluate(() => {
			const it = [...document.querySelectorAll('#nufTools > .btn, #nufTools > .btn-group')].filter(e => e.offsetParent);
			return { tops: [...new Set(it.map(e => Math.round(e.getBoundingClientRect().top)))].length, right: Math.max(...it.map(e => e.getBoundingClientRect().right)),
				count: document.getElementById('nufSelCount').textContent };
		});
		expect(one.tops === 1 && one.right <= 390 && one.count === '1', 'selection bar in one row with the count: ' + JSON.stringify(one));
		// the buttons without a selection are as wide as those with one (when there is room)
		const wSel = await ga.evaluate(() => Math.round(document.getElementById('nufCopyBtn').getBoundingClientRect().width));
		expect(wNone.length >= 4 && wNone.every(x => Math.abs(x - wSel) <= 2), 'same button width with and without a selection: ' + wNone + ' / ' + wSel);
		await ga.click('#nufSelClear');
		await ga.waitForTimeout(150);
		ids = await vis();
		expect(!ids.includes('nufDeleteBtn') && ids.includes('nufMkdirBtn'), 'cleared: ' + ids);
		await ga.setViewportSize({ width: 1200, height: 800 });
		await ga.waitForTimeout(200);
		ids = await vis();
		expect(ids.includes('nufDeleteBtn') && ids.includes('nufMkdirBtn') && !ids.includes('nufSelClear'), 'wide screen unchanged: ' + ids);
	} finally {
		await ga.setViewportSize(vp);
		if (selFile) fs.rmSync(selFile, { force: true });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

// 0.8.772: File Manager – the globeadmin sets Unix permissions of a file / folder (grid ⇄ number, recursive: files without execute,
// links refused, setuid / owner without read refused)
T.file_manager_chmod = async (s) => {
	if (!SITE || process.platform === 'win32') return 'skip';
	const ga = s.ga;
	let made = false, created = [];
	const mode = f => (fs.statSync(f).mode & 0o777).toString(8);
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		const dir = set.shares.find(x => x.id === 'uploads').path;
		const f = path.join(dir, 'e2e_chmod.txt'), d = path.join(dir, 'e2e_chmod_dir'), inner = path.join(d, 'inner.txt'), lnk = path.join(dir, 'e2e_chmod_link');
		fs.writeFileSync(f, 'x'); fs.chmodSync(f, 0o644); created.push(f);
		fs.mkdirSync(d, { recursive: true }); fs.writeFileSync(inner, 'y'); fs.chmodSync(inner, 0o664); created.push(d);
		try { fs.symlinkSync(f, lnk); created.push(lnk); } catch (e) { /* no symlinks here */ }
		// a fresh password confirmation (the action always asks for it)
		await open(ga, 'index.php?p=configfile');
		if (/p=reauth/.test(ga.url())) { await ga.fill('#reauthPassword', GA[1]); await Promise.all([ga.waitForLoadState('networkidle'), ga.click('button[type=submit]')]); }
		await open(ga, 'index.php?p=filemanager');
		await ga.evaluate(() => { location.hash = '#/uploads/'; });   // the globeadmin starts in the web root (0.8.1315)
		const row = ga.locator('#nufRows tr[data-key="e2e_chmod.txt"]');
		await row.waitFor();
		await row.locator('.nuf-more').click();
		await row.locator('.dropdown-menu .dropdown-item', { hasText: /Permissions|Rechte/ }).click();
		await ga.waitForSelector('#nufDlg .nuf-chmod-grid');
		const checked = await ga.$$eval('#nufDlg .nuf-chmod-grid input[data-bit]', b => b.filter(x => x.checked).map(x => +x.dataset.bit).reduce((a, x) => a | x, 0));
		expect(checked === 0o644 && await ga.inputValue('#nufDlg .nuf-chmod-num') === '644', 'grid shows 644: ' + checked.toString(8));
		await ga.fill('#nufDlg .nuf-chmod-num', '600');
		expect(!(await ga.locator(`#nufDlg input[data-bit="${0o004}"]`).isChecked()), 'number → grid');
		await ga.locator(`#nufDlg input[data-bit="${0o002}"]`).check();
		expect(await ga.inputValue('#nufDlg .nuf-chmod-num') === '602' && /Others|Andere/.test(await ga.textContent('#nufDlg .nuf-chmod-warn')), 'grid → number + warning for others write');
		await ga.fill('#nufDlg .nuf-chmod-num', '640');
		await ga.click('#nufDlgFoot .btn-primary');
		await ga.waitForTimeout(800);
		expect(mode(f) === '640', 'file mode after the dialog: ' + mode(f));
		// API: recursive on a folder, refusals
		const call = (params) => ga.evaluate(async (params) => {
			const fd = new FormData(); Object.keys(params).forEach(k => fd.append(k, params[k]));
			const r = await NuPage.fetch(location.href.replace(/#.*/, '') + '&action=chmod', { method: 'POST', body: fd }); return [r.status, await r.json()];
		}, Object.assign({ share: 'uploads' }, params));
		let [st, j] = await call({ path: 'e2e_chmod_dir', mode: '750', recursive: '1' });
		expect(st === 200 && j.ok && mode(d) === '750' && mode(inner) === '640', 'recursive: ' + JSON.stringify(j) + ' ' + mode(d) + '/' + mode(inner));
		[st, j] = await call({ path: 'e2e_chmod.txt', mode: '4755' });
		expect(!j.ok && j.error === 'err_chmod_mode', 'setuid refused: ' + JSON.stringify(j));
		[st, j] = await call({ path: 'e2e_chmod.txt', mode: '044' });
		expect(!j.ok && j.error === 'err_chmod_mode', 'owner without read refused');
		[st, j] = await call({ path: 'e2e_chmod_dir', mode: '644' });
		expect(!j.ok && j.error === 'err_chmod_mode', 'folder without open refused');
		if (created.includes(lnk)) { [st, j] = await call({ path: 'e2e_chmod_link', mode: '600' }); expect(!j.ok && j.error === 'err_chmod_link' && mode(f) === '640', 'link refused: ' + JSON.stringify(j)); }
		const log = sql("SELECT COUNT(*) FROM nufiles_log WHERE action = 'chmod' AND path LIKE 'e2e_chmod%'");
		expect(+log >= 2, 'logged: ' + log);
	} finally {
		created.reverse().forEach(x => { try { fs.rmSync(x, { recursive: true, force: true }); } catch (e) { /* gone */ } });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

T.file_manager = async (s) => {
	if (!SITE) return 'skip';
	const old = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
	if (old) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${old}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${old}'`);
	// leftovers of Tiny File Manager: a hand copy and a library pack – step 0023 deletes them on the next sign-in
	const hand = path.join(SITE, 'third_party/tinyfilemanager'), pack = path.join(SITE, 'vendor/packs/tinyfilemanager-2.6');
	fs.mkdirSync(hand, { recursive: true }); fs.writeFileSync(path.join(hand, 'tinyfilemanager.php'), '<?php // e2e');
	fs.mkdirSync(pack, { recursive: true }); fs.writeFileSync(path.join(pack, 'tinyfilemanager.php'), '<?php // e2e');
	sql("DELETE FROM zzzzsys_nunext_migration WHERE zzzzsys_nunext_migration_id = '0023-retire-tfm'");
	const ga = await login('globeadmin', 'nu');
	let anna;
	try {
		expect(!fs.existsSync(hand) && !fs.existsSync(pack), 'step 0023 left Tiny File Manager');
		expect(+sql("SELECT COUNT(*) FROM zzzzsys_nunext_migration WHERE zzzzsys_nunext_migration_id = '0023-retire-tfm'") === 1, 'step 0023 not recorded');
		// entries: start page tile and admin menu point to ?p=filemanager
		await open(ga, 'index.php?p=home');
		expect(await ga.locator('a[href*="p=filemanager"]').count() >= 1, 'no File Manager entry on the start page / menu');
		// 0.8.516: the start page tile opens it in a new tab
		const tfmTile = ga.locator('[data-nu-tile="tfm"] a[href*="p=filemanager"], a[data-nu-tile="tfm"][href*="p=filemanager"]');
		if (await tfmTile.count()) expect(await tfmTile.first().getAttribute('target') === '_blank', 'File Manager tile does not open a new tab');
		// not set up: the globeadmin creates it
		await open(ga, 'index.php?p=filemanager');
		expect(await ga.locator('#fmSetup').count() === 1, 'setup button missing');
		await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
		await ga.waitForLoadState('networkidle');
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		expect(fid !== '', 'page form not created');
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		expect(set.reauth === 'code' && set.shares && set.shares.map(x => x.id).join() === 'uploads,webroot', 'default settings: ' + JSON.stringify(set).slice(0, 200));
		await open(ga, 'index.php?p=filemanager');
		expect(/p=page/.test(ga.url()) && await ga.locator('#nufApp').count() === 1, 'File Manager page not opened: ' + ga.url());
		const html = await ga.content();
		expect(/assets\/js\/nu\/nucodetools(\.min)?\.js/.test(html) && html.includes('id="nufCodeTools"'), 'editor without the code tool buttons (0.8.482)');
		expect(/codemirror-6\.[0-9.]+\/codemirror-bundle\.js\?v=/.test(html) && !/\?v=0\.8\./.test(html.match(/codemirror-bundle\.js\?v=[^"]*/)[0]), 'vendor() not used for the libraries');
		const r = await ga.evaluate(async () => { const x = await fetch(location.href.replace(/#.*/, '') + '&action=list&share=uploads&path=', { headers: { Accept: 'application/json' } }); return x.status + ' ' + (await x.text()).slice(0, 120); });
		expect(/^200 \{"ok":true/.test(r), 'list of the uploads share: ' + r);
		expect(!(await ga.locator('.nuf-problems, .alert-warning').filter({ hasText: 'data folder' }).count()), 'data folder problem');
		expect(fs.existsSync(path.join(SITE, 'custom/pages/nufiles/_data/.htaccess')) && !fs.existsSync(path.join(SITE, 'custom/pages/nufiles/index.php')), 'data folder without .htaccess / page not the built-in one');
		// a user without the admin right "filemanager": refused
		anna = await login('sample_anna', UPW);
		const st = (await anna.request.get(BASE + 'index.php?p=filemanager', { maxRedirects: 0 })).status();
		expect(st === 403, 'user without the right: ' + st);
	} finally {
		await ga.context().close();
		if (anna) await anna.context().close();
		const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
		if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
		fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		fs.rmSync(hand, { recursive: true, force: true }); fs.rmSync(pack, { recursive: true, force: true });
	}
};

T.selftest = async (s) => {
	const p = s.ga;
	const r = await open(p, 'index.php?p=selftest');
	if (r.status() === 404) { s.skip = 'developer mode off'; return; }
	const res = await p.evaluate(async () => {
		const fd = new FormData(); fd.append('_csrf', document.querySelector('input[name=_csrf]').value); fd.append('action', 'run'); fd.append('format', 'json');
		return (await fetch('index.php?p=selftest', { method: 'POST', body: fd })).json();
	});
	const failed = res.results.filter(x => x.status === 'fail').map(x => x.id + ': ' + x.detail);
	expect(res.ok, 'self-test: ' + failed.join(' | '));
};

// 0.8.704: self-test page – Dev badge in the title next to (i), sortable result table, e-mail not set up = skipped (no warning)
T.selftest_page = async (s) => {                       // 0.8.760: the results as a system list (temp table) – sort, filters, search, phone cards
	const p = s.ga;
	const r = await open(p, 'index.php?p=selftest');
	if (r.status() === 404) { s.skip = 'developer mode off'; return; }
	// 0.8.766: no temporary table any more (a derived table of the session's results) – every view opens, also before a run
	const ctx2 = await browser.newContext({ storageState: await p.context().storageState() }), q = await ctx2.newPage();
	try {
		await q.goto(BASE + 'index.php?p=selftest'); await q.evaluate(() => fetch('index.php?p=selftest', { method: 'HEAD' }));
		for (const v of ['default', 'problems', 'all']) { const x = await q.goto(BASE + 'index.php?p=selftest&view=' + v + '&q=x&status=fail'); expect(x.status() === 200, 'view ' + v + ': ' + x.status()); }
	} finally { await ctx2.close(); }
	expect(!/run\("CREATE TEMPORARY TABLE/.test(fs.readFileSync(path.join(__dirname, '..', '..', 'core', 'nuselftest.php'), 'utf8')), 'temporary table still used');
	expect(await p.locator('h1 #stDevBadge').count() === 1 && await p.locator('.nuLv[data-lv-list="selftest"]').count() === 1, 'Dev badge in the title, list view');
	for (const g of ['data', 'forms', 'rights', 'features']) if (await p.locator('#st_g_' + g).count()) await p.uncheck('#st_g_' + g);
	await p.check('#st_g_system');
	await Promise.all([p.waitForNavigation(), p.click('#stRun')]);
	expect(await p.locator('#stSummary .nuStBadge').count() >= 1, 'summary with counts');
	const mailRow = p.locator('table.nu-table tbody tr:has([data-st="mail"])');
	const mail = await mailRow.locator('.nuStBadge').textContent();
	expect(/OK|skipped|übersprungen/i.test(mail), 'e-mail check: ' + mail);
	const total = () => p.$$eval('table.nu-table tbody tr', rs => rs.length);
	const n = await total();
	// sort by ms (header link), both directions
	await open(p, 'index.php?p=selftest&sort=ms&dir=asc');
	const col = () => p.$$eval('table.nu-table tbody tr', rs => rs.map(r => Number(r.cells[r.cells.length - 1].textContent.trim())));
	const ms = await col();
	expect(ms.length === n && ms.join() === [...ms].sort((a, b) => a - b).join(), 'sorted by ms: ' + ms.join(','));
	await open(p, 'index.php?p=selftest&sort=ms&dir=desc');
	const msd = await col();
	expect(msd.join() === [...msd].sort((a, b) => b - a).join(), 'reversed: ' + msd.join(','));
	// status filter, search, the built-in view "problems"
	await open(p, 'index.php?p=selftest&status=ok');
	const okRows = await total();
	expect(okRows > 0 && okRows <= n && (await p.$$eval('table.nu-table tbody .nuStBadge', b => b.every(x => /OK/i.test(x.textContent)))), 'status filter: ' + okRows);
	await open(p, 'index.php?p=selftest&q=mail');
	expect(await p.locator('table.nu-table tbody tr:has([data-st="mail"])').count() === 1 && await total() < n, 'search');
	await open(p, 'index.php?p=selftest&view=problems');
	expect(await p.locator('#lvf_status').inputValue() === 'fail', 'view problems filters failed');
	// phone: cards
	await p.setViewportSize({ width: 390, height: 800 });
	await open(p, 'index.php?p=selftest');
	expect(await p.locator('.nuLvCards .nuLvCard').count() === n && await p.evaluate(() => document.documentElement.scrollWidth <= 390), 'phone cards');
	await p.setViewportSize({ width: 1280, height: 900 });
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// Compatibility check (0.8.791): SQL that SQL Server does not understand – only on SQL Server (developer mode: ?mssql=1 on MySQL)
T.compat_phone_counts = async (s) => {               // 0.8.1086: compatibility check cards on phones – counts on their own row, no badges
	const p = s.ga;
	const ctx = await p.context().browser().newContext({ viewport: { width: 390, height: 800 }, storageState: await p.context().storageState() });
	const ph = await ctx.newPage();
	try {
		await ph.goto(BASE + 'index.php?p=compat');
		const m = await ph.evaluate(() => {
			const h = document.querySelector('#compat_js .card-header'), d = h.querySelector('.compatDots'), t = h.querySelector('.fw-semibold');
			return { badges: [...h.querySelectorAll('.compatBdg')].filter((b) => getComputedStyle(b).display !== 'none').length, dots: d ? d.querySelectorAll('.compatDot').length : 0,
				below: d ? d.getBoundingClientRect().top > t.getBoundingClientRect().bottom - 2 : false, wide: document.documentElement.scrollWidth <= window.innerWidth + 1 };
		});
		expect(m.badges === 0 && m.dots === 4 && m.below && m.wide, 'phone: ' + JSON.stringify(m));
	} finally { await ctx.close(); }
	await open(p, 'index.php?p=compat');
	expect(await p.evaluate(() => getComputedStyle(document.querySelector('#compat_js .compatDots')).display === 'none' && document.querySelectorAll('#compat_js .compatBdg').length === 4), 'desktop keeps the badges');
};

T.compat_mssql = async (s) => {
	const p = s.ga;
	const F = 'e2e_mssql_form';
	sql("INSERT INTO zzzzsys_form (zzzzsys_form_id, sfo_code, sfo_description, sfo_table, sfo_primary_key, sfo_type, sfo_browse_sql) VALUES ('" + F + "', 'e2e_mssql', 'E2E MSSQL', 'sample_customer', 'sample_customer_id', 'browse', 'SELECT * FROM sample_customer WHERE IFNULL(cus_name, '''') <> '''' LIMIT 50')");
	try {
		await open(p, 'index.php?p=compat');
		expect(await p.locator('#compat_mssql').count() === 0, 'MySQL: no SQL Server section');
		await open(p, 'index.php?p=compat&mssql=1');
		expect(await p.locator('#compat_mssql').count() === 1, 'section with ?mssql=1 (developer mode)');
		expect(await p.locator('#compat_mssql tr[data-ms-rule="limit"]', { hasText: 'e2e_mssql' }).count() === 1
			&& await p.locator('#compat_mssql tr[data-ms-rule="ifnull"]', { hasText: 'e2e_mssql' }).count() === 1, 'LIMIT and IFNULL of the browse SQL listed with the form');
	} finally { sql("DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '" + F + "'"); }
};

T.projects = async (s) => {
	// 0.8.1035: projects – create, add parts, Suggest related, Markdown note, to-do with a notification, done, working on → list filter
	const p = s.ga;
	if (!sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'").startsWith('1')) { s.skip = 'no sample data'; return; }
	await open(p, 'index.php?p=projects');
	expect(await p.locator('.nuListCard').count() === 1, 'list of projects');
	prjClean();
	const user = sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'");
	try {
		await open(p, 'index.php?p=projects&id=new');
		await p.fill('#prjName', 'E2E Shop');
		await Promise.all([p.waitForNavigation(), p.click('#prjSave')]);
		const pid = sql("SELECT zzzzsys_nunext_project_id FROM zzzzsys_nunext_project WHERE code = 'e2e_shop'");
		expect(pid !== '', 'project saved with the code made from the name');
		// add a form
		await p.click('#prjTab-items'); await p.click('#prjAddBtn');
		await p.waitForSelector('#prjAddList input[value="form|sampleorder"]');
		await p.fill('#prjAddQ', 'sample_order');
		await p.waitForFunction(() => document.querySelectorAll('#prjAddList input').length > 0 && !document.querySelector('#prjAddList input[value="form|sampleproduct"]'));
		await p.check('#prjAddList input[value="form|sampleorder"]');
		expect((await p.textContent('#prjAddCount')).includes('1'), 'count of picks');
		await Promise.all([p.waitForNavigation(), p.click('#prjAddGo')]);
		expect(sql(`SELECT COUNT(*) FROM zzzzsys_nunext_project_item WHERE project_id = '${pid}'`) === '1', 'one part');
		// suggest related
		await p.click('#prjSuggestBtn');
		await p.waitForSelector('#prjSuggestList input[value="form|samplecustomer"]');
		for (const v of ['form|sampleorderitem', 'table|sample_order']) expect(await p.locator(`#prjSuggestList input[value="${v}"]`).count() === 1, 'suggested ' + v);
		expect(await p.locator('#prjSuggestList input[value="form|sampleorder"]').count() === 0, 'members are not suggested');
		await Promise.all([p.waitForNavigation(), p.click('#prjSuggestGo')]);
		const n = +sql(`SELECT COUNT(*) FROM zzzzsys_nunext_project_item WHERE project_id = '${pid}'`);
		expect(n >= 4, 'suggested parts added: ' + n);
		expect(await p.locator('#prjKind-form tr[data-ref="samplecustomer"] a.prjItemLink').count() === 1, 'link to the form');
		// note
		await open(p, 'index.php?p=projects&id=' + pid + '&tab=notes');
		await p.fill('#prjNoteNew input[name=title]', 'Plan');
		await p.fill('#prjNoteNew textarea[name=body]', 'Check **totals** <script>x</script>');
		await p.check('#prjNoteNew input[name=pinned]');
		await Promise.all([p.waitForNavigation(), p.click('#prjNoteNew button[type=submit]')]);
		expect(await p.locator('.prjNoteView b').first().textContent() === 'totals', 'Markdown shown');
		expect(await p.locator('.prjNoteView script').count() === 0, 'HTML escaped');
		// to-do for a user, due today → notification
		await open(p, 'index.php?p=projects&id=' + pid + '&tab=tasks');
		await p.fill('#prjTaskTitle', 'Check the totals');
		await p.evaluate((u) => { const s = document.getElementById('prjTaskAssignee'); s.value = u; if (s.tomselect) s.tomselect.setValue(u, true); }, user);
		await p.fill('#prjTaskDue', new Date().toISOString().slice(0, 10));
		await Promise.all([p.waitForNavigation(), p.click('#prjTaskSave')]);
		const kid = sql(`SELECT zzzzsys_nunext_project_task_id FROM zzzzsys_nunext_project_task WHERE project_id = '${pid}'`);
		expect(kid !== '', 'to-do saved');
		const ntf = sql(`SELECT COUNT(*) FROM zzzzsys_nunext_notification n JOIN zzzzsys_nunext_notification_user u ON u.notification_id = n.zzzzsys_nunext_notification_id WHERE n.title LIKE '%Check the totals%' AND u.user_id = '${user}'`);
		expect(+ntf >= 1, 'assignee notified: ' + ntf);
		await open(p, 'index.php?p=projects&id=' + pid);
		expect((await p.textContent('#prjOverviewTasks')).includes('Check the totals'), 'open to-do on the overview');
		expect((await p.textContent('#prjPinned')).includes('totals'), 'pinned note on the overview');
		await Promise.all([p.waitForNavigation(), p.check('#prjOverviewTasks input[name=done]')]);
		expect(sql(`SELECT status FROM zzzzsys_nunext_project_task WHERE zzzzsys_nunext_project_task_id = '${kid}'`) === 'done', 'to-do done');
		// working on → the forms list shows only the project's forms
		await Promise.all([p.waitForNavigation(), p.click('#prjWork')]);
		await open(p, 'index.php?p=forms');
		const forms = await p.$$eval('.nuListCard tbody tr[data-href]', (rs) => rs.map((r) => r.getAttribute('data-href')));
		expect(forms.some((h) => h.includes('sampleorder')) && !forms.some((h) => h.includes('sampleproduct')), 'forms filtered by the project: ' + forms.length);
		await open(p, 'index.php?p=forms&project=');
		const all = await p.$$eval('.nuListCard tbody tr[data-href]', (rs) => rs.length);
		expect(all > forms.length, 'filter cleared shows more: ' + all);
		await open(p, 'index.php?p=projects&id=' + pid);
		await Promise.all([p.waitForNavigation(), p.click('#prjWork')]);
		await open(p, 'index.php?p=forms');
		expect(await p.$$eval('.nuListCard tbody tr[data-href]', (rs) => rs.length) === all, 'working off');
		// remove a part
		await open(p, 'index.php?p=projects&id=' + pid + '&tab=items');
		await Promise.all([p.waitForNavigation(), p.locator('#prjKind-form tr[data-ref="samplecustomer"] .prjRemove').click()]);
		expect(+sql(`SELECT COUNT(*) FROM zzzzsys_nunext_project_item WHERE project_id = '${pid}'`) === n - 1, 'part removed');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		prjClean();
		sql("DELETE u FROM zzzzsys_nunext_notification_user u JOIN zzzzsys_nunext_notification n ON n.zzzzsys_nunext_notification_id = u.notification_id WHERE n.title LIKE '%Check the totals%'; DELETE FROM zzzzsys_nunext_notification WHERE title LIKE '%Check the totals%'");
	}
};

T.project_package = async (s) => {
	// 0.8.1035: export a project as a package, delete form + table + project, import it again (check table, choices)
	const p = s.ga;
	if (!sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleproduct'").startsWith('1')) { s.skip = 'no sample data'; return; }
	await open(p, 'index.php?p=projects');
	prjClean();
	const keep = path.join(os.tmpdir(), 'nunext-e2e-prjpkg.sql');
	execSync('mysqldump ' + DB + ' zzzzsys_form zzzzsys_tab zzzzsys_object zzzzsys_browse zzzzsys_event zzzzsys_php sample_product zzzzsys_nunext_form_history > ' + keep);
	const pid = 'e2eprjpkg';
	sql(`INSERT INTO zzzzsys_nunext_project (zzzzsys_nunext_project_id, code, name, description, status) VALUES ('${pid}', 'e2e_pkg', 'E2E package', 'For the test', 'active');
INSERT INTO zzzzsys_nunext_project_item (zzzzsys_nunext_project_item_id, project_id, kind, ref) VALUES ('e2eprjpi1', '${pid}', 'form', 'sampleproduct'), ('e2eprjpi2', '${pid}', 'table', 'sample_product');
INSERT INTO zzzzsys_nunext_project_note (zzzzsys_nunext_project_note_id, project_id, title, body, pinned) VALUES ('e2eprjpn1', '${pid}', 'Read me', 'Hello', '0')`);
	try {
		await open(p, 'index.php?p=projects&id=' + pid);
		await p.click('#prjExportBtn');
		const [dl] = await Promise.all([p.waitForEvent('download'), p.click('#prjExportData')]);
		const file = await dl.path();
		const pkg = JSON.parse(fs.readFileSync(file, 'utf8'));
		expect(pkg.format === 'nunext-project-1' && pkg.forms && pkg.tables, 'package format: ' + Object.keys(pkg).join(','));
		const rows = +sql('SELECT COUNT(*) FROM sample_product');
		// remove what the package holds
		sql("DELETE FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = 'sampleproduct'; DELETE FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = 'sampleproduct'; DELETE FROM zzzzsys_browse WHERE sbr_zzzzsys_form_id = 'sampleproduct';"
			+ " DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleproduct'; RENAME TABLE sample_product TO e2e_sample_product_keep");
		prjClean();
		// import
		await open(p, 'index.php?p=projects');
		await p.click('#prjImportBtn'); await p.waitForSelector('#prjImportFile', {state: 'visible'});
		await p.setInputFiles('#prjImportFile', file);
		await Promise.all([p.waitForNavigation(), p.click('#prjImportCheck')]);
		await p.waitForSelector('#prjImportTable');
		const states = await p.$$eval('#prjImportTable tr[data-key]', (rs) => rs.map((r) => r.getAttribute('data-key') + '=' + r.getAttribute('data-state')));
		for (const k of ['form|sampleproduct=new', 'table|sample_product=new', 'project|e2e_pkg=new']) expect(states.includes(k), k + ' in ' + states.join(' '));
		p.removeAllListeners('dialog'); p.on('dialog', (d) => d.accept());
		await p.click('#prjImportRun');
		const ok = p.locator('.modal.show .modal-footer .btn-primary');
		await ok.first().waitFor({timeout: 5000});
		await Promise.all([p.waitForNavigation(), ok.first().click()]);
		await p.waitForLoadState('networkidle');
		if ((await p.url()).includes('p=reauth')) { await p.fill('input[type=password]', 'nu'); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle'); }
		expect(sql("SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleproduct'") === '1', 'form imported');
		expect(+sql('SELECT COUNT(*) FROM sample_product') === rows, 'table with its rows imported');
		const np = sql("SELECT zzzzsys_nunext_project_id FROM zzzzsys_nunext_project WHERE code = 'e2e_pkg'");
		expect(np !== '' && sql(`SELECT COUNT(*) FROM zzzzsys_nunext_project_item WHERE project_id = '${np}'`) === '2' && sql(`SELECT COUNT(*) FROM zzzzsys_nunext_project_note WHERE project_id = '${np}'`) === '1', 'project with parts and note');
		await open(p, 'index.php?p=form&f=sampleproduct');
		expect(await p.locator('#nuBrowseTable tbody tr').count() > 0, 'imported form opens');
		// a second check of the same package: everything the same / exists
		await open(p, 'index.php?p=projects');
		await p.click('#prjImportBtn'); await p.waitForSelector('#prjImportFile', {state: 'visible'});
		await p.setInputFiles('#prjImportFile', file);
		await Promise.all([p.waitForNavigation(), p.click('#prjImportCheck')]);
		const again = await p.$$eval('#prjImportTable tr[data-key]', (rs) => rs.map((r) => r.getAttribute('data-key') + '=' + r.getAttribute('data-state')));
		expect(again.includes('form|sampleproduct=same') && again.includes('table|sample_product=exists'), 'second check: ' + again.join(' '));
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		prjClean();
		sql('DROP TABLE IF EXISTS sample_product');
		execSync('mysql ' + DB + ' < ' + keep, {shell: '/bin/bash'});
		sql('DROP TABLE IF EXISTS e2e_sample_product_keep');
	}
};

// keep this test LAST (also after tests defined below the runner): it signs the shared globeadmin page out (tests added after it failed at the gate 0.8.1216)
T.file_manager_edit_nokbd = async (s) => {
	// 0.8.1253: opening a file in the editor focuses it only with a real keyboard – on a phone no on-screen keyboard pops up
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false, file = '', ctx = null;
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		const dir = set.shares.find(x => x.id === 'uploads').path;
		fs.mkdirSync(dir, { recursive: true });
		file = path.join(dir, 'e2e_edit_nokbd.txt');
		fs.writeFileSync(file, 'hello\n');
		const edit = async (pg, tap) => {
			await open(pg, 'index.php?p=filemanager');
			await pg.waitForSelector('#nufCrumbs', { state: 'attached' });
			await pg.goto(pg.url().split('#')[0] + '#/uploads/');
			await pg.reload(); await pg.waitForLoadState('networkidle');
			const row = pg.locator('tbody tr', { hasText: 'e2e_edit_nokbd' }).first();
			await row.waitFor();
			await row.locator('.nuf-c-size').dblclick();
			await pg.waitForSelector('#nufEditor.show');
			await pg.waitForTimeout(700);
			const r = await pg.evaluate(() => ({ inEditor: !!document.activeElement && !!document.activeElement.closest('#nufEditor .CodeMirror'), tag: document.activeElement && document.activeElement.className }));
			await pg.keyboard.press('Escape').catch(() => {});
			return r;
		};
		ctx = await ga.context().browser().newContext({ viewport: { width: 390, height: 800 }, hasTouch: true, isMobile: true, storageState: await ga.context().storageState() });
		const ph = await ctx.newPage();
		const phone = await edit(ph);
		expect(!phone.inEditor, 'phone: the editor took the focus (on-screen keyboard): ' + JSON.stringify(phone));
		const desk = await edit(ga);
		expect(desk.inEditor, 'desktop: the editor did not take the focus: ' + JSON.stringify(desk));
		s.result = { phone, desk };
	} finally {
		if (ctx) await ctx.close();
		if (file) fs.rmSync(file, { force: true });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

// 0.8.1314: File Manager – ticking several files: a click next to a checkbox (its cell) adds the row instead of replacing the selection;
// on a touch screen a tap on a row adds / removes while files are ticked; a plain click on a row with the mouse still selects only it
T.file_manager_multi_select = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false, files = [];
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		const dir = set.shares.find(x => x.id === 'uploads').path;
		files = [1, 2, 3, 4, 5].map((i) => path.join(dir, `e2e_multi_${i}.txt`));
		files.forEach((f) => fs.writeFileSync(f, 'x'));
		const run = async (p) => {
			await open(p, 'index.php?p=filemanager');
			await p.evaluate(() => { location.hash = '#/uploads/'; });   // the globeadmin starts in the web root (0.8.1315)
			await p.waitForSelector('#nufRows tr[data-key*="e2e_multi_5"]');
			const row = (i) => p.locator(`#nufRows tr[data-key*="e2e_multi_${i}"]`);
			const n = () => p.locator('#nufRows tr.table-active').count();
			return { row, n };
		};
		// mouse: three checkboxes, then a click in the 4th row's checkbox cell beside the box
		let { row, n } = await run(ga);
		for (const i of [1, 2, 3]) await row(i).locator('input[type=checkbox]').check();
		const cell = await row(4).locator('td.nuf-c-check').boundingBox();
		await ga.mouse.click(cell.x + 3, cell.y + cell.height - 3);
		expect(await n() === 4, 'a click beside the 4th checkbox replaced the selection: ' + await n());
		await row(5).locator('td.nuf-c-size').click();
		expect(await n() === 1, 'a plain click on a row selects only that row: ' + await n());
		// touch screen: taps on rows add while files are ticked
		const ctx = await ga.context().browser().newContext({ viewport: { width: 390, height: 800 }, hasTouch: true, isMobile: true, storageState: await ga.context().storageState() });
		const ph = await ctx.newPage();
		try {
			({ row, n } = await run(ph));
			await row(1).locator('input[type=checkbox]').tap();
			await row(2).locator('td.nuf-c-size').tap();
			await row(3).locator('td.nuf-c-size').tap();
			expect(await n() === 3, 'phone: taps did not add to the selection: ' + await n());
			await row(2).locator('td.nuf-c-size').tap();
			expect(await n() === 2, 'phone: a second tap did not untick: ' + await n());
		} finally { await ctx.close(); }
	} finally {
		files.forEach((f) => fs.rmSync(f, { force: true }));
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

// 0.8.1315: File Manager – the globeadmin starts in the web root (not in the share used last)
T.file_manager_ga_webroot = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false;
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		await open(ga, 'index.php?p=filemanager');
		await ga.waitForSelector('#nufUploadBtn', { state: 'attached' });
		await ga.evaluate(() => { try { localStorage.setItem('nufLast', 'uploads'); } catch (e) { /* none */ } });
		await open(ga, 'index.php?p=filemanager');
		await ga.waitForFunction(() => /#\/webroot\//.test(location.hash) || /#\/[a-z]+\//.test(location.hash));
		expect(/#\/webroot\//.test(await ga.evaluate(() => location.hash)), 'globeadmin did not start in the web root: ' + await ga.evaluate(() => location.hash));
	} finally {
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

// Compatibility check (0.8.1330): nuBuilder Forte 4.9 features – only the ones not supported yet are shown, the supported ones fold
// away in #compatFSupported (open with Show all)
T.compat_supported_fold = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=compat');
	const r = await p.evaluate(() => ({
		openOk: document.querySelectorAll('#compatFOpen tr.compat-ok').length,
		openOther: document.querySelectorAll('#compatFOpen tr[data-finding]').length,
		allOk: !!document.getElementById('compatFAllOk'),
		det: !!document.getElementById('compatFSupported'),
		detOpen: !!(document.getElementById('compatFSupported') || {}).open,
		done: document.querySelectorAll('#compatFSupported tr.compat-ok').length,
		doneOther: document.querySelectorAll('#compatFSupported tr[data-finding]:not(.compat-ok)').length,
		visibleDone: [...document.querySelectorAll('#compatFSupported tr.compat-ok')].some(tr => tr.checkVisibility()) }));
	expect(r.openOk === 0, 'no supported feature in the main table: ' + JSON.stringify(r));
	expect(r.openOther > 0 || r.allOk, 'open features or the all-supported message: ' + JSON.stringify(r));
	expect(r.det && !r.detOpen && r.done > 0 && r.doneOther === 0 && !r.visibleDone, 'supported features folded away: ' + JSON.stringify(r));
	await p.click('#compatFSupported > summary'); await p.waitForTimeout(150);
	expect(await p.evaluate(() => [...document.querySelectorAll('#compatFSupported tr.compat-ok')].some(tr => tr.checkVisibility())), 'summary opens the supported features');
	await open(p, 'index.php?p=compat&all=1');
	expect(await p.evaluate(() => !!document.getElementById('compatFSupported').open), 'Show all opens them');
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// Compatibility check (0.8.1331): every place of a function opens its code – an object event = design mode with the object selected
// and its events dialog open; events of an object that no longer exists are left out (they never run)
T.compat_place_links = async (s) => {
	const p = s.ga;
	execSync('mysql ' + DB, { input: "DELETE FROM zzzzsys_event WHERE zzzzsys_event_id IN ('e2e_cpl1', 'e2e_cpl2');"
		+ "INSERT INTO zzzzsys_event (zzzzsys_event_id, sev_zzzzsys_object_id, sev_event, sev_javascript) VALUES ('e2e_cpl1', 'sample_order_o5', 'clickdelete', 'nuE2eCompatLinkFn(1);'),"
		+ "('e2e_cpl2', 'e2e_no_such_object', 'clickdelete', 'nuE2eCompatOrphanFn(1);');" });
	try {
		await open(p, 'index.php?p=compat');
		const r = await p.evaluate(() => {
			const row = [...document.querySelectorAll('#compat_js tr')].find(tr => /nuE2eCompatLinkFn/.test(tr.textContent));
			const a = row ? row.querySelector('a.nuCompatPlace') : null;
			return { row: !!row, href: a ? a.getAttribute('href') : '', text: a ? a.textContent : '', orphan: /nuE2eCompatOrphanFn/.test(document.body.textContent) };
		});
		expect(r.row && /p=builder/.test(r.href) && /f=sampleorder/.test(r.href) && /obj=sample_order_o5/.test(r.href) && /ev=1/.test(r.href), 'place is a link to the event: ' + JSON.stringify(r));
		expect(/sample_items · clickdelete/.test(r.text), 'link text names the object and event: ' + r.text);
		expect(!r.orphan, 'event of a deleted object left out');
		await open(p, r.href);
		await p.waitForSelector('#nuDsEventsDlg.show', { timeout: 15000 });
		expect(/sample_items/.test(await p.locator('#nuDsEventsDlg .modal-title').textContent()), 'events dialog of the object opened');
	} finally {
		execSync('mysql ' + DB, { input: "DELETE FROM zzzzsys_event WHERE zzzzsys_event_id IN ('e2e_cpl1', 'e2e_cpl2');" });
		await p.evaluate(() => { if (window.nuLeaveGuard) window.nuLeaveGuard.isDirty = () => false; }).catch(() => {});
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.logout = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=home&tiles=1');
	await Promise.all([p.waitForURL(/p=login/), p.evaluate(() => { const f = document.createElement('form'); f.method = 'post'; f.action = 'index.php?p=logout';
		const i = document.createElement('input'); i.name = '_csrf'; i.value = document.querySelector('input[name=_csrf]').value; f.appendChild(i); document.body.appendChild(f); f.submit(); })]);
	await open(p, 'index.php?p=home');
	expect(/p=login/.test(p.url()), 'still signed in after logout');
};

T.app_folder = async (s) => {
	// 0.8.1378: whole application as a package (Projects → Export application) and as a git folder (nucron.php app export / import)
	const p = s.ga;
	if (!SITE) { s.skip = 'needs SITE'; return; }
	if (!sql("SELECT COUNT(*) FROM zzzzsys_php WHERE sph_code = 'sample_hello'").startsWith('1')) { s.skip = 'no sample data'; return; }
	await open(p, 'index.php?p=projects');
	const [dl] = await Promise.all([p.waitForEvent('download'), p.click('#prjExportApp')]);
	const pkg = JSON.parse(fs.readFileSync(await dl.path(), 'utf8'));
	expect(pkg.format === 'nunext-project-1' && pkg.project.code === '_application' && Array.isArray(pkg.formats), 'application package: ' + pkg.format + ' ' + Object.keys(pkg).join(','));
	expect(pkg.procedure.some((r) => r.sph_code === 'sample_hello') && !pkg.procedure.some((r) => /^nu/.test(r.zzzzsys_php_id)), 'own procedures only');
	const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'nunext-e2e-app-'));
	const keep = path.join(os.tmpdir(), 'nunext-e2e-appfolder.sql');
	execSync('mysqldump ' + DB + ' zzzzsys_php zzzzsys_access_php > ' + keep, {shell: '/bin/bash'});
	const cron = (a) => execSync('php nucron.php ' + a, {cwd: SITE, encoding: 'utf8'});
	const digest = () => execSync('find . -type f -print0 | sort -z | xargs -0 sha1sum | sha1sum', {cwd: dir, encoding: 'utf8', shell: '/bin/bash'});
	let restore = '';
	try {
		cron('app export --dir=' + dir);
		const d1 = digest();
		cron('app export --dir=' + dir);
		expect(d1 === digest(), 'the same database writes the same files');
		const f = path.join(dir, 'procedures', 'sample_hello', 'sph_php.php');
		expect(fs.existsSync(f), 'code in a file of its own: ' + f);
		expect(/no changes|replace 0/.test(cron('app import --dir=' + dir)), 'unchanged folder: nothing to do');
		fs.appendFileSync(f, '\n// e2e app folder\n');
		const plan = cron('app import --dir=' + dir);
		expect(/replace\s+different\s+procedure/.test(plan) && /replace 1/.test(plan), 'dry run lists the change: ' + plan.slice(-200));
		expect(!sql("SELECT sph_php FROM zzzzsys_php WHERE sph_code = 'sample_hello'").includes('e2e app folder'), 'dry run changes nothing');
		const out = cron('app import --dir=' + dir + ' --yes');
		expect(sql("SELECT sph_php FROM zzzzsys_php WHERE sph_code = 'sample_hello'").includes('e2e app folder'), 'import changed the procedure');
		restore = (out.match(/project-restore-[A-Za-z0-9_.-]+\.json/) || [''])[0];
		expect(restore !== '', 'restore point: ' + out);
		const rp = await p.evaluate(async (u) => { const r = await fetch(u); return r.ok ? r.json() : null; }, 'index.php?p=projects&restorefile=' + restore);
		expect(rp && rp.procedure && rp.procedure.some((r) => r.sph_code === 'sample_hello' && !r.sph_php.includes('e2e app folder')), 'restore point holds the version before');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		execSync('mysql ' + DB + ' < ' + keep, {shell: '/bin/bash'});
		fs.rmSync(dir, {recursive: true, force: true});
		for (const b of fs.readdirSync(path.join(SITE, '_backup')).filter((n) => n.startsWith('project-restore-'))) fs.rmSync(path.join(SITE, '_backup', b));
	}
};

T.app_folder_delete = async (s) => {
	// 0.8.1379: parts that exist only here – listed, kept by default, deleted on request (web import and nucron.php app import --delete)
	const p = s.ga;
	if (!SITE) { s.skip = 'needs SITE'; return; }
	if (!sql("SELECT COUNT(*) FROM zzzzsys_php WHERE sph_code = 'sample_hello'").startsWith('1')) { s.skip = 'no sample data'; return; }
	const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'nunext-e2e-appdel-'));
	const keep = path.join(os.tmpdir(), 'nunext-e2e-appdel.sql');
	execSync('mysqldump ' + DB + ' zzzzsys_php zzzzsys_access_php > ' + keep, {shell: '/bin/bash'});
	const cron = (a) => execSync('php nucron.php ' + a, {cwd: SITE, encoding: 'utf8'});
	const add = (id) => sql(`INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_php, sph_system) VALUES ('${id}', '${id}', 'E2E only here', 'echo 1;', '0')`);
	const has = (id) => sql(`SELECT COUNT(*) FROM zzzzsys_php WHERE zzzzsys_php_id = '${id}'`) === '1';
	try {
		cron('app export --dir=' + dir);
		add('e2e_onlyhere1');
		let plan = cron('app import --dir=' + dir);
		expect(/delete\?\s+only\s+procedure\s+procedure\|e2e_onlyhere1/.test(plan), 'dry run lists the part as delete?: ' + plan.slice(-300));
		cron('app import --dir=' + dir + ' --yes');
		expect(has('e2e_onlyhere1'), 'without --delete the part stays');
		cron('app import --dir=' + dir + ' --yes --delete "--keep=procedure|e2e_onlyhere1"');
		expect(has('e2e_onlyhere1'), '--keep protects it');
		const out = cron('app import --dir=' + dir + ' --yes --delete');
		expect(!has('e2e_onlyhere1') && /deleted/.test(out), 'deleted with --delete: ' + out);
		const rp = (out.match(/project-restore-[A-Za-z0-9_.-]+\.json/) || [''])[0];
		const back = rp ? JSON.parse(fs.readFileSync(path.join(SITE, '_backup', rp), 'utf8')) : {};
		expect((back.procedure || []).some((r) => r.zzzzsys_php_id === 'e2e_onlyhere1') && back.restore_point === true, 'restore point holds the deleted part');
		// web: application package, a part added afterwards, Delete all listed
		await open(p, 'index.php?p=projects');
		const [dl] = await Promise.all([p.waitForEvent('download'), p.click('#prjExportApp')]);
		const file = await dl.path();
		add('e2e_onlyhere2');
		await p.click('#prjImportBtn'); await p.waitForSelector('#prjImportFile', {state: 'visible'});
		await p.setInputFiles('#prjImportFile', file);
		await Promise.all([p.waitForNavigation(), p.click('#prjImportCheck')]);
		const row = p.locator('#prjImportTable tr[data-key="procedure|e2e_onlyhere2"]');
		expect(await row.getAttribute('data-state') === 'only', 'web check: only here');
		expect(await row.locator('select').inputValue() === 'skip', 'kept by default');
		await p.check('#prjImpDelAll');
		expect(await row.locator('select').inputValue() === 'delete', 'Delete all listed sets Delete');
		p.removeAllListeners('dialog'); p.on('dialog', (d) => d.accept());
		await p.click('#prjImportRun');
		const ok = p.locator('.modal.show .modal-footer .btn-primary');
		await ok.first().waitFor({timeout: 5000});
		await Promise.all([p.waitForNavigation(), ok.first().click()]);
		await p.waitForLoadState('networkidle');
		if ((await p.url()).includes('p=reauth')) { await p.fill('input[type=password]', 'nu'); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.waitForLoadState('networkidle'); }
		expect(!has('e2e_onlyhere2'), 'web import deleted the part');
		expect(has('sample_proc_hello'), 'parts still used stay');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		execSync('mysql ' + DB + ' < ' + keep, {shell: '/bin/bash'});
		fs.rmSync(dir, {recursive: true, force: true});
		for (const b of fs.readdirSync(path.join(SITE, '_backup')).filter((n) => n.startsWith('project-restore-'))) fs.rmSync(path.join(SITE, '_backup', b));
	}
};

T.app_levels_settings = async (s) => {
	// access levels (by code) and settings travel in the application package; secrets and settings of one installation stay
	if (!SITE) { s.skip = 'needs SITE'; return; }
	if (!sql("SELECT COUNT(*) FROM zzzzsys_access WHERE sal_code = 'sample_viewer'").startsWith('1')) { s.skip = 'no sample data'; return; }
	const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'nunext-e2e-applv-'));
	const keep = path.join(os.tmpdir(), 'nunext-e2e-applv.sql');
	execSync('mysqldump ' + DB + ' zzzzsys_access zzzzsys_access_form zzzzsys_access_php zzzzsys_access_report zzzzsys_config zzzzsys_nunext_setting > ' + keep, {shell: '/bin/bash'});
	const cron = (a) => execSync('php nucron.php ' + a, {cwd: SITE, encoding: 'utf8', env: Object.assign({}, process.env, {LANG: 'C'})});
	const cfg = (k) => sql(`SELECT cfg_value FROM zzzzsys_config WHERE cfg_setting = '${k}'`);
	try {
		cron('app export --dir=' + dir);
		expect(fs.existsSync(path.join(dir, 'accesslevels', 'sample_viewer', 'item.json')), 'levels in the folder');
		expect(fs.existsSync(path.join(dir, 'settings', 'shared', 'item.json')), 'settings in the folder');
		const shared = fs.readFileSync(path.join(dir, 'settings', 'shared', 'item.json'), 'utf8');
		expect(!/DemoDBGlobeadminPassword|nuDebugMode|\$nuConfigIsDemo/.test(shared), 'secrets and settings of one installation left out');
		const before = cfg('nuPHPIcon');
		sql("UPDATE zzzzsys_access SET sal_description = 'e2e changed' WHERE sal_code = 'sample_viewer'");
		sql("DELETE FROM zzzzsys_access WHERE sal_code = 'sample_secure'");
		sql("INSERT INTO zzzzsys_access (zzzzsys_access_id, sal_code, sal_description) VALUES ('e2e_lvonly', 'e2e_lvonly', 'E2E only here')");
		sql(`UPDATE zzzzsys_config SET cfg_value = '${before === 'true' ? 'false' : 'true'}' WHERE cfg_setting = 'nuPHPIcon'`);
		const dbg = cfg('nuDebugMode');
		sql(`UPDATE zzzzsys_config SET cfg_value = '${dbg === 'true' ? 'false' : 'true'}' WHERE cfg_setting = 'nuDebugMode'`);
		const plan = cron('app import --dir=' + dir + ' --json');
		const rows = JSON.parse(plan);
		const st = (k) => (rows.find((r) => r.key === k) || {}).state;
		expect(st('accesslevel|sample_viewer') === 'different', 'changed level: ' + st('accesslevel|sample_viewer'));
		expect(st('accesslevel|sample_secure') === 'new', 'removed level comes back as new');
		expect(st('setting|shared') === 'different' && st('setting|audit') === 'same', 'settings compared per part');
		const only = rows.find((r) => r.key === 'accesslevel|e2e_lvonly') || {};
		expect(only.state === 'only' && only.actions.join() === 'skip', 'a level only here is never deleted');
		const out = cron('app import --dir=' + dir + ' --yes --delete');
		expect(sql("SELECT sal_description FROM zzzzsys_access WHERE sal_code = 'sample_viewer'") !== 'e2e changed', 'level updated');
		expect(sql("SELECT zzzzsys_access_id FROM zzzzsys_access WHERE sal_code = 'sample_secure'") === 'sample_secure', 'level added with its id');
		expect(sql("SELECT COUNT(*) FROM zzzzsys_access_form a JOIN zzzzsys_access l ON l.zzzzsys_access_id = a.slf_zzzzsys_access_id WHERE l.sal_code = 'sample_secure'") !== '0', 'rights of the added level written');
		expect(sql("SELECT COUNT(*) FROM zzzzsys_access WHERE sal_code = 'e2e_lvonly'") === '1', 'level only here kept with --delete');
		expect(cfg('nuPHPIcon') === before, 'shared setting taken over');
		expect(cfg('nuDebugMode') !== dbg, 'setting of this installation kept');
		const rp = (out.match(/project-restore-[A-Za-z0-9_.-]+\.json/) || [''])[0];
		const back = rp ? JSON.parse(fs.readFileSync(path.join(SITE, '_backup', rp), 'utf8')) : {};
		expect((back.levels || []).some((l) => l.code === 'sample_viewer') && (back.settings || []).some((x) => x.part === 'shared'), 'restore point holds level and setting');
	} finally {
		execSync('mysql ' + DB + ' < ' + keep, {shell: '/bin/bash'});
		sql("DELETE FROM zzzzsys_access WHERE sal_code = 'e2e_lvonly'");
		fs.rmSync(dir, {recursive: true, force: true});
		for (const b of fs.readdirSync(path.join(SITE, '_backup')).filter((n) => n.startsWith('project-restore-'))) fs.rmSync(path.join(SITE, '_backup', b));
	}
};

T.debug_bell = async (s) => {                         // 0.8.1409: red bug in the top bar while there are new Debug results
	const p = s.ga;
	const row = (id) => sql("INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('" + id + "', "
		+ "'2026-01-01 10:00:00 - Before Save of e2e_dbg line 3\\n\\n<br>\\n\\n[0] : E2E boom " + id + "', UNIX_TIMESTAMP())");
	const gone = () => sql("DELETE FROM zzzzsys_debug WHERE zzzzsys_debug_id LIKE 'e2e_dbg%'");
	try {
		gone();
		await open(p, 'index.php?p=home');
		await p.evaluate((u) => NuUtil.post(u, {action: 'read'}), await p.getAttribute('#nuDbg', 'data-url'));
		await open(p, 'index.php?p=home');
		expect(await p.locator('#nuDbg').isHidden(), 'icon shown without new results');
		await p.waitForTimeout(1100);                     // "new" = written after the second of the last mark
		row('e2e_dbg1');
		await open(p, 'index.php?p=home');
		expect(await p.locator('#nuDbgBtn').isVisible(), 'icon not shown after a new result');
		expect((await p.textContent('#nuDbg .nuDbgBadge')).trim() === '1', 'count is not 1');
		await p.click('#nuDbgBtn');
		await p.waitForSelector('#nuDbg .nuDbgItem');
		const first = await p.$eval('#nuDbg .nuDbgItem', (a) => ({t: a.querySelector('.nuDbgTitle').textContent, x: (a.querySelector('.nuDbgText') || {}).textContent, n: a.classList.contains('nuDbgNew')}));
		expect(first.t === 'Before Save of e2e_dbg' && /^E2E boom e2e_dbg1/.test(first.x || '') && first.n, 'list entry: ' + JSON.stringify(first));
		await p.click('#nuDbg .nuDbgRead'); await p.waitForTimeout(500);
		expect(await p.locator('#nuDbg').isHidden(), 'Mark as read did not hide it');
		await open(p, 'index.php?p=home');
		expect(await p.locator('#nuDbg').isHidden(), 'shown again after Mark as read');
		// without a reload: a server call of a form makes it look again
		await p.waitForTimeout(1100);
		row('e2e_dbg2');
		await p.evaluate(() => document.dispatchEvent(new CustomEvent('nu:formapi')));
		await p.waitForSelector('#nuDbg:not([hidden])', {timeout: 5000});
		// opening Debug results counts as read
		await open(p, 'index.php?p=debug');
		await open(p, 'index.php?p=home');
		expect(await p.locator('#nuDbg').isHidden(), 'still shown after opening Debug results');
		// users without the Debug results right never get it
		await p.waitForTimeout(1100);
		row('e2e_dbg3');
		const u = await login('sample_anna', UPW);
		await open(u, 'index.php?p=home');
		expect(await u.locator('#nuDbg').count() === 0, 'drawn for a user without the right');
		expect((await u.evaluate(() => fetch('index.php?p=debugbell').then((r) => r.status))) === 403, 'route open to a user without the right');
		await u.close();
	} finally {
		gone();
	}
};

// debug icon: "Delete all" in the panel (with the delete right) asks, then empties the Debug results
T.debug_bell_delete_all = async (s) => {
	const p = s.ga;
	const dump = path.join(os.tmpdir(), 'nunext-e2e-dbgdel.sql');
	execSync(`mysqldump ${DB} zzzzsys_debug > ${dump}`);
	try {
		await open(p, 'index.php?p=home');
		await p.evaluate((u) => NuUtil.post(u, {action: 'read'}), await p.getAttribute('#nuDbg', 'data-url'));
		await p.waitForTimeout(1100);
		for (const id of ['e2e_dbd1', 'e2e_dbd2']) sql("INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('" + id + "', 'e2e delete all', UNIX_TIMESTAMP())");
		await open(p, 'index.php?p=home');
		await p.click('#nuDbgBtn');
		await p.waitForSelector('#nuDbg .nuDbgItem');
		await p.click('#nuDbgDelAll');
		await p.waitForSelector('.modal.show .btn-danger');
		await p.click('.modal.show .btn-danger');
		await p.waitForFunction(() => document.getElementById('nuDbg').hidden, null, {timeout: 5000});
		expect(sql('SELECT COUNT(*) FROM zzzzsys_debug').trim() === '0', 'Debug results not emptied');
		const u = await login('sample_anna', UPW);
		const st = await u.evaluate(() => fetch('index.php?p=debugbell', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: '{"action":"delete_all"}'}).then((r) => r.status));
		expect(st === 403 || st === 400, 'a user without the right could call it: ' + st);
		await u.close();
	} finally {
		execSync(`mysql ${DB}`, {input: fs.readFileSync(dump)});
	}
};

T.debug_delete_undo = async (s) => {
	// Debug results: × of a message, Delete selected (next to Delete all) and Delete all delete at once without a question; Undo writes them back
	const p = s.ga;
	const dump = path.join(os.tmpdir(), 'nunext-e2e-dbgundo.sql');
	execSync(`mysqldump ${DB} zzzzsys_debug > ${dump}`);
	let dialogs = 0;
	const onDlg = () => { dialogs++; };
	p.on('dialog', onDlg);
	const count = () => +sql('SELECT COUNT(*) FROM zzzzsys_debug').trim();
	const undoToast = async () => { await p.waitForSelector('#nuToastStack .alert button', {timeout: 5000}); await Promise.all([p.waitForNavigation(), p.click('#nuToastStack .alert button')]); };
	try {
		sql('DELETE FROM zzzzsys_debug');
		for (const id of ['e2e_du1', 'e2e_du2', 'e2e_du3']) sql("INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('" + id + "', 'e2e undo " + id + "', UNIX_TIMESTAMP())");
		await open(p, 'index.php?p=debug');
		// Delete selected sits in the title bar next to Delete all
		const sameBar = await p.evaluate(() => { const a = document.getElementById('debugDeleteAll'), b = document.getElementById('debugDeleteSel'); return !!(a && b) && a.closest('.nuTitleBar') === b.closest('.nuTitleBar') && Math.abs(a.getBoundingClientRect().top - b.getBoundingClientRect().top) < 4; });
		expect(sameBar, 'Delete selected not next to Delete all');
		// copy and × right after the checkbox (desktop)
		const nextTo = await p.evaluate(() => { const r = document.querySelector('.debugRow'), c = r.querySelector('.debugSel'), a = r.querySelector('.debugActs'); return !!(c && a) && c.nextElementSibling === a && a.getBoundingClientRect().left - c.getBoundingClientRect().right < 16 && Math.abs(a.getBoundingClientRect().top - c.getBoundingClientRect().top) < 8; });
		expect(nextTo, 'copy / × not next to the checkbox');
		// × of one message
		await p.click('.debugDel[data-id="e2e_du2"]');
		await p.waitForFunction(() => !document.querySelector('.debugDel[data-id="e2e_du2"]'));
		expect(count() === 2 && await p.locator('.modal.show').count() === 0, 'one message: ' + count());
		await undoToast();
		expect(count() === 3 && await p.locator('.debugDel[data-id="e2e_du2"]').count() === 1, 'undo of one: ' + count());
		// Delete selected
		await p.check('.debugSel[value="e2e_du1"]'); await p.check('.debugSel[value="e2e_du3"]');
		await p.click('#debugDeleteSel');
		await p.waitForFunction(() => document.querySelectorAll('.debugRow').length === 1);
		expect(count() === 1, 'selected: ' + count());
		await undoToast();
		expect(count() === 3, 'undo of selected: ' + count());
		// Delete all
		await p.click('#debugDeleteAll');
		await p.waitForFunction(() => !document.querySelector('.debugRow'));
		expect(count() === 0 && await p.locator('.modal.show').count() === 0, 'all: ' + count());
		await undoToast();
		expect(count() === 3 && dialogs === 0, 'undo of all: ' + count() + ' / dialogs ' + dialogs);
	} finally {
		p.off('dialog', onDlg);
		execSync(`mysql ${DB}`, {input: fs.readFileSync(dump)});
	}
};

T.file_manager_edit_scroll_top = async (s) => {
	// File Manager editor: a file opened after another one that was scrolled down starts at its first line (scroll top 0)
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false;
	const files = [];
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		const dir = set.shares.find(x => x.id === 'uploads').path;
		fs.mkdirSync(dir, { recursive: true });
		for (const n of ['e2e_scroll_a.txt', 'e2e_scroll_b.txt']) {
			const f = path.join(dir, n); files.push(f);
			fs.writeFileSync(f, Array.from({ length: 400 }, (_, i) => n + ' line ' + (i + 1)).join('\n') + '\n');
		}
		await open(ga, 'index.php?p=filemanager');
		await ga.waitForSelector('#nufCrumbs', { state: 'attached' });
		await ga.goto(ga.url().split('#')[0] + '#/uploads/');
		await ga.reload(); await ga.waitForLoadState('networkidle');
		const top = () => ga.evaluate(() => { const sc = document.querySelector('#nufEditor .CodeMirror-scroll, #nufEditor .cm-scroller'); return sc ? sc.scrollTop : -1; });
		const openFile = async (name) => {
			const row = ga.locator('tbody tr', { hasText: name }).first();
			await row.waitFor();
			await row.locator('.nuf-c-size').dblclick();
			await ga.waitForSelector('#nufEditor.show');
			await ga.waitForTimeout(600);
		};
		await openFile('e2e_scroll_a');
		await ga.evaluate(() => { const sc = document.querySelector('#nufEditor .CodeMirror-scroll, #nufEditor .cm-scroller'); sc.scrollTop = 3000; });
		await ga.waitForTimeout(300);
		const scrolled = await top();
		expect(scrolled > 1000, 'could not scroll the first file: ' + scrolled);
		await ga.keyboard.press('Escape');
		await ga.waitForSelector('#nufEditor.show', { state: 'detached' }).catch(() => {});
		await ga.waitForFunction(() => !document.querySelector('#nufEditor.show'));
		await openFile('e2e_scroll_b');
		const after = await top();
		expect(after === 0, 'second file did not start at the top: ' + after);
		const first = await ga.evaluate(() => (document.querySelector('#nufEditor .CodeMirror') || {}).CodeMirror.getCursor());
		expect(first.line === 0, 'cursor not on the first line: ' + JSON.stringify(first));
		await ga.keyboard.press('Escape');
		s.result = { scrolled, after };
	} finally {
		for (const f of files) fs.rmSync(f, { force: true });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

T.file_manager_edit_back = async (s) => {
	// File Manager on a phone: Back closes the editor (and the preview) and stays in the File Manager; closing with ✕ leaves no extra
	// history entry behind
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false, file = '', ctx = null;
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		const dir = set.shares.find(x => x.id === 'uploads').path;
		fs.mkdirSync(dir, { recursive: true });
		file = path.join(dir, 'e2e_edit_back.txt');
		fs.writeFileSync(file, 'hello\n');
		ctx = await ga.context().browser().newContext({ viewport: { width: 390, height: 800 }, hasTouch: true, isMobile: true, storageState: await ga.context().storageState() });
		const ph = await ctx.newPage();
		await open(ph, 'index.php?p=home');
		await open(ph, 'index.php?p=filemanager');
		await ph.waitForSelector('#nufCrumbs', { state: 'attached' });
		await ph.evaluate(() => { location.hash = '#/uploads/'; });
		const row = ph.locator('tbody tr', { hasText: 'e2e_edit_back' }).first();
		await row.waitFor();
		const fmUrl = ph.url();
		const openIt = async () => { await row.locator('.nuf-c-size').dblclick(); await ph.waitForSelector('#nufEditor.show'); await ph.waitForTimeout(400); };
		// Back closes the editor, the page stays
		await openIt();
		await ph.goBack();
		await ph.waitForFunction(() => !document.querySelector('#nufEditor.show'));
		await ph.waitForTimeout(400);
		expect(ph.url() === fmUrl && await ph.locator('#nufCrumbs').count() === 1, 'Back left the File Manager: ' + ph.url());
		// ✕ closes it and takes its history entry with it: Back afterwards leaves the File Manager as before
		await openIt();
		await ph.click('#nufEditorClose');
		await ph.waitForFunction(() => !document.querySelector('#nufEditor.show'));
		await ph.waitForTimeout(400);
		expect(ph.url() === fmUrl, 'closing changed the address: ' + ph.url());
		const st = await ph.evaluate(() => history.state);
		expect(!(st && st.nufModal), 'history entry of the editor left behind: ' + JSON.stringify(st));
		// unsaved changes: Back asks, Cancel keeps the editor open (and Back still works afterwards)
		await openIt();
		await ph.evaluate(() => { const cm = document.querySelector('#nufEditor .CodeMirror').CodeMirror; cm.replaceRange('x', {line: 0, ch: 0}); });
		await ph.goBack();
		await ph.waitForSelector('#nufDlg.show');
		await ph.locator('#nufDlg.show .btn').filter({ hasNotText: /close|schliessen|schließen/i }).first().click();
		await ph.waitForTimeout(500);
		expect(await ph.locator('#nufEditor.show').count() === 1, 'editor closed although Cancel was chosen');
		await ph.goBack();
		await ph.waitForSelector('#nufDlg.show');
		await ph.locator('#nufDlg.show .btn-danger, #nufDlg.show .btn-primary').last().click();
		await ph.waitForFunction(() => !document.querySelector('#nufEditor.show'));
		expect(ph.url() === fmUrl, 'second Back left the File Manager: ' + ph.url());
	} finally {
		if (ctx) await ctx.close();
		if (file) fs.rmSync(file, { force: true });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

T.compat_hash_fix = async (s) => {
	// Compatibility check → Hash variables outside quotes → Fix…: safe spots put in quotes, LIMIT stays for a person, the run can be undone
	const p = s.ga;
	const code = '$id = #RECORD_ID#;\n$r = nuRunQuery("SELECT * FROM zzzzsys_user WHERE zzzzsys_user_id = #RECORD_ID# LIMIT #e2e_n#");\n$y = nuRunQuery("SELECT 1 FROM zzzzsys_user WHERE 1 = #e2e_y# - 1");';
	const esc = v => v.replace(/\\/g, '\\\\').replace(/'/g, "\\'");
	execSync('mysql ' + DB, {input: "DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_hf_proc'; INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_description, sph_php, sph_system) "
		+ "VALUES ('e2e_hf_proc', 'e2e_hf_proc', 'e2e', '" + esc(code) + "', '0')"});
	const cur = () => execSync('mysql -N --raw ' + DB, {input: "SELECT sph_php FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_hf_proc'"}).toString().replace(/\n$/, '');
	try {
		await open(p, 'index.php?p=compat');
		expect(await p.locator('#compatHashFix').count() === 1, 'Fix… button missing');
		await open(p, 'index.php?p=hashfix');
		const part = p.locator('.hfPart', { hasText: 'e2e_hf_proc' });
		const r = await part.evaluate(el => ({ ticks: el.querySelectorAll('.hfTick').length, manual: [...el.querySelectorAll('.hfManual')].map(m => m.dataset.var + ':' + m.dataset.why),
			after: [...el.querySelectorAll('.hfAfter')].map(a => a.textContent.trim()) }));
		expect(r.ticks === 3 && r.manual.join() === 'e2e_n:number', 'spots: ' + JSON.stringify(r));
		expect(r.after.some(a => a.includes("'#RECORD_ID#'")), 'preview: ' + JSON.stringify(r.after));
		// only this part: untick the others
		await p.evaluate(() => document.querySelectorAll('.hfPart').forEach(el => { if (!/e2e_hf_proc/.test(el.textContent)) el.querySelectorAll('.hfTick').forEach(t => { t.checked = false; }); }));
		await p.click('#hfGo'); await confirmDelete(p);
		if (/p=reauth/.test(p.url())) { await p.fill('input[type=password]', 'nu'); await Promise.all([p.waitForNavigation(), p.press('input[type=password]', 'Enter')]); await p.click('#hfGo'); await confirmDelete(p); }
		const after = cur();
		expect(after.includes("$id = '#RECORD_ID#';") && after.includes("zzzzsys_user_id = '#RECORD_ID#' LIMIT #e2e_n#") && after.includes("1 = '#e2e_y#' - 1"), 'fixed code: ' + after);
		await p.locator('#hfBatches .hfUndo').first().click(); await p.waitForLoadState('networkidle');
		expect(cur() === code, 'undo: ' + cur());
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2e_hf_proc'");
	}
};

// debug icon: "Open Debug results" and the entries of the panel open the list in a new tab – the page stays
T.debug_bell_new_tab = async (s) => {
	const p = s.ga;
	const gone = () => sql("DELETE FROM zzzzsys_debug WHERE zzzzsys_debug_id LIKE 'e2e_dbgt%'");
	try {
		gone();
		await open(p, 'index.php?p=home');
		await p.evaluate((u) => NuUtil.post(u, {action: 'read'}), await p.getAttribute('#nuDbg', 'data-url'));
		await p.waitForTimeout(1100);
		sql("INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('e2e_dbgt1', "
			+ "'2026-01-01 10:00:00 - Browse SQL of e2e_dbgt\\n\\n<br>\\n\\n[0] : E2E tab', UNIX_TIMESTAMP())");
		await open(p, 'index.php?p=users');
		await p.click('#nuDbgBtn');
		await p.waitForSelector('#nuDbg .nuDbgItem');
		const t = await p.evaluate(() => ({o: document.getElementById('nuDbgOpen').target, i: document.querySelector('#nuDbg .nuDbgItem').target}));
		expect(t.o === '_blank' && t.i === '_blank', 'targets: ' + JSON.stringify(t));
		const [tab] = await Promise.all([p.context().waitForEvent('page'), p.click('#nuDbgOpen')]);
		await tab.waitForLoadState('domcontentloaded');
		expect(/[?&]p=debug\b/.test(tab.url()), 'new tab opened ' + tab.url());
		expect(/[?&]p=users\b/.test(p.url()), 'the page itself left: ' + p.url());
		await tab.close();
	} finally {
		gone();
	}
};

// own sign-in page ($nuWelcomeBodyInnerHTML): a further button with onclick="MyFunction()" calls that function (Global code with
// "Sign-in pages" on) instead of signing in; the sign-in button still signs in
T.login_custom_onclick = async (s) => {
	if (!SITE) { s.skip = 'SITE needed (nuconfig.php is changed for the test)'; return; }
	const cfg = path.join(SITE, 'nuconfig.php'), orig = fs.readFileSync(cfg, 'utf8');
	const html = "<form id='nuLoginForm' action='#' method='post' onsubmit='return false'>"
		+ "<input id='nuusername' type='text'><input id='nupassword' type='password'>"
		+ "<input id='submit' type='button' class='nuButton' onclick='nuLoginRequest()' value='Log in'>"
		+ "<input id='submit1' style='width:180px' type='submit' class='nuButton' onClick='AddUserFunction()' value='RegAbit'/></form>";
	const keep = sql("SELECT IFNULL(GROUP_CONCAT(CONCAT(zzzzsys_nunext_setting_id, '=', setting_value) SEPARATOR '\\n'), '') FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id IN ('custom_js', 'custom_scope')");
	const setJs = (js, scope) => {
		sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id IN ('custom_js', 'custom_scope')");
		sql("INSERT INTO zzzzsys_nunext_setting (zzzzsys_nunext_setting_id, setting_value) VALUES ('custom_js', '" + js.replace(/'/g, "''") + "'), ('custom_scope', '" + scope + "')");
	};
	const ctx = await s.ga.context().browser().newContext(), q = await ctx.newPage();
	try {
		fs.writeFileSync(cfg, orig.replace(/\?>\s*$/, '') + '\n$nuWelcomeBodyInnerHTML = "' + html.replace(/"/g, '\\"') + '";\n');
		setJs("function AddUserFunction() { window.e2eAddUser = (window.e2eAddUser || 0) + 1; }", '{"forms":true,"app":true,"login":true}');
		await new Promise(r => setTimeout(r, 3500));                // OPcache checks the file every 2 s
		await q.goto(BASE + 'index.php?p=login');
		await q.click('#submit1');
		await q.waitForTimeout(600);
		expect(/p=login/.test(q.url()), 'stays on the sign-in page: ' + q.url());
		expect(await q.evaluate(() => window.e2eAddUser) === 1, 'AddUserFunction() ran once');
		await q.fill('#nuusername', GA[0]); await q.fill('#nupassword', GA[1]);
		await Promise.all([q.waitForNavigation(), q.click('#submit')]);
		expect(!/p=login/.test(q.url()), 'the sign-in button still signs in: ' + q.url());
	} finally {
		await ctx.close();
		fs.writeFileSync(cfg, orig);
		await new Promise(r => setTimeout(r, 3500));
		sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id IN ('custom_js', 'custom_scope')");
		keep.split('\n').filter(Boolean).forEach((l) => { const i = l.indexOf('='); sql("INSERT INTO zzzzsys_nunext_setting (zzzzsys_nunext_setting_id, setting_value) VALUES ('" + l.slice(0, i) + "', '" + l.slice(i + 1).replace(/'/g, "''") + "')"); });
	}
};

// debug icon: wide panel on desktop, the whole message as tooltip of an entry
T.debug_bell_full = async (s) => {
	const p = s.ga;
	const long = 'E2E ' + 'column not found '.repeat(20) + 'THE-END';
	try {
		sql("INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('e2e_dbgf', '2026-01-01 10:00:00 - Browse SQL of e2e_full\\n\\n[0] : " + long + "\\n\\n[1] : SELECT second_line', UNIX_TIMESTAMP() + 5)");
		await open(p, 'index.php?p=home');
		await p.click('#nuDbgBtn');
		const row = p.locator('#nuDbg .nuDbgItem', {hasText: 'e2e_full'}).first();
		await row.waitFor();
		const title = await row.getAttribute('title') || '';
		expect(title.includes('THE-END') && title.includes('SELECT second_line'), 'tooltip is not the whole message: ' + title.slice(0, 200));
		const w = (await p.locator('#nuDbg .nuDbgPanel').boundingBox()).width;
		expect(w > 700, 'panel only ' + w + ' px wide on desktop');
		await p.setViewportSize({width: 390, height: 800}); await p.waitForTimeout(300);
		const fits = await p.evaluate(() => { const b = document.querySelector('#nuDbg .nuDbgPanel').getBoundingClientRect(); return b.width === 0 || (b.left >= 0 && b.right <= innerWidth); });
		expect(fits, 'panel wider than a phone');
	} finally {
		await p.setViewportSize({width: 1280, height: 900});
		sql("DELETE FROM zzzzsys_debug WHERE zzzzsys_debug_id = 'e2e_dbgf'");
	}
};

// debug icon: × of an entry deletes it at once, the panel stays open and offers Undo
T.debug_bell_delete_one = async (s) => {
	const p = s.ga;
	const n = () => +sql("SELECT COUNT(*) FROM zzzzsys_debug WHERE zzzzsys_debug_id LIKE 'e2e_dbo%'").trim();
	const row = (t) => p.locator('#nuDbg .nuDbgRow', {hasText: t});
	try {
		for (const i of [1, 2]) sql("INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('e2e_dbo" + i + "', '2026-01-01 10:00:00 - e2e one " + i + "\\n\\n[0] : text " + i + "', UNIX_TIMESTAMP() + 5)");
		await open(p, 'index.php?p=home');
		const before = +(await p.textContent('#nuDbg .nuDbgBadge'));
		await p.click('#nuDbgBtn');
		await row('e2e one 1').waitFor();
		await p.mouse.move(5, 700);
		await p.evaluate(() => document.activeElement && document.activeElement.blur());
		const op = () => row('e2e one 1').locator('.nuDbgX').evaluate((x) => getComputedStyle(x).opacity);
		expect(await op() === '0', '× shown without hover');
		await row('e2e one 1').hover();
		expect(await op() === '1', '× not shown on hover');
		await row('e2e one 1').locator('.nuDbgX').click();
		await row('e2e one 1').waitFor({state: 'detached'});
		expect(n() === 1 && await row('e2e one 2').count() === 1, 'wrong rows deleted: ' + n());
		expect(await p.locator('#nuDbg .nuDbgPanel.show').count() === 1, 'panel closed');
		expect(+(await p.textContent('#nuDbg .nuDbgBadge')) === before - 1, 'number not lowered');
		await p.mouse.move(5, 700);
		expect(await p.$$eval('#nuDbg .nuDbgX', (l) => l.every((x) => getComputedStyle(x).opacity === '0')), 'a × stays visible after a mouse click');
		await p.click('#nuDbgUndo');
		await row('e2e one 1').waitFor();
		expect(n() === 2 && await p.locator('#nuDbgUndo').isHidden(), 'Undo: ' + n());
	} finally {
		sql("DELETE FROM zzzzsys_debug WHERE zzzzsys_debug_id LIKE 'e2e_dbo%'");
	}
};

// the box "JS errors" of a form page closes when Debug results (or another menu) opens – and the other way round
T.js_errors_closes = async (s) => {
	const p = s.ga;
	const errs = s.ga.errors ? s.ga.errors.length : 0;
	try {
		sql("INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('e2e_jse', 'e2e js errors', UNIX_TIMESTAMP() + 5)");
		await open(p, 'index.php?p=form&f=samplecustomer');
		await p.evaluate(() => window.dispatchEvent(new ErrorEvent('error', {message: 'e2e test error', lineno: 7})));
		await p.click('#nuJsErrors');
		expect(/e2e test error/.test(await p.textContent('#nuMessageDiv')), 'JS errors not shown');
		await p.click('#nuDbgBtn');
		await p.waitForSelector('#nuDbg .nuDbgPanel.show');
		expect(await p.locator('#nuMessageDiv').count() === 0, 'JS errors stays above Debug results');
		await p.evaluate(() => document.getElementById('nuJsErrors').click());
		await p.waitForSelector('#nuMessageDiv');
		expect(await p.locator('#nuDbg .nuDbgPanel.show').count() === 0, 'Debug results stays open behind JS errors');
		// a message of form code is not touched by a menu
		await p.evaluate(() => { nuMessage('Title', ['e2e keep']); });
		await p.click('#nuDbgBtn');
		await p.waitForSelector('#nuDbg .nuDbgPanel.show');
		expect(await p.locator('#nuMessageDiv').count() === 1, 'message of form code closed');
	} finally {
		if (s.ga.errors) s.ga.errors.length = errs;
		sql("DELETE FROM zzzzsys_debug WHERE zzzzsys_debug_id = 'e2e_jse'");
	}
};

// Projects: the description takes the window's free height, at most 15 rows, at least its own three
T.project_desc_fill = async (s) => {
	const p = s.ga;
	const m = () => p.evaluate(() => { const t = document.getElementById('prjDesc'), c = getComputedStyle(t);
		return {rows: (t.clientHeight - parseFloat(c.paddingTop) - parseFloat(c.paddingBottom)) / parseFloat(c.lineHeight), over: document.documentElement.scrollHeight - innerHeight}; });
	try {
		await p.setViewportSize({width: 1280, height: 1100});
		await open(p, 'index.php?p=projects&id=new');
		const tall = await m();
		expect(tall.rows > 14.8 && tall.rows < 15.2 && tall.over <= 0, 'tall window: ' + JSON.stringify(tall));
		await p.setViewportSize({width: 1280, height: 620}); await p.waitForTimeout(200);
		const mid = await m();
		expect(mid.rows > 3.5 && mid.rows < 14 && mid.over <= 0, 'smaller window: ' + JSON.stringify(mid));
		await p.setViewportSize({width: 1280, height: 330}); await p.waitForTimeout(200);
		const low = await m();
		expect(low.rows > 2.8 && low.rows < 3.3, 'low window keeps three rows: ' + JSON.stringify(low));
	} finally { await p.setViewportSize({width: 1280, height: 900}); }
};

// File Manager: an answer that comes late belongs to its own file, not to the one that is open by then; saves go one after the other
T.file_manager_late_answer = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false, file = ''; const files = [];
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		const dir = set.shares.find(x => x.id === 'uploads').path;
		fs.mkdirSync(dir, { recursive: true });
		const other = path.join(dir, 'e2e_late_b.txt'); file = path.join(dir, 'e2e_late_a.txt');
		fs.writeFileSync(file, 'text a\n'); fs.writeFileSync(other, 'text b\n'); files.push(other);
		await open(ga, 'index.php?p=filemanager'); await ga.waitForSelector('#nufCrumbs', { state: 'attached' });
		await ga.goto(ga.url().split('#')[0] + '#/uploads/'); await ga.reload(); await ga.waitForLoadState('networkidle');
		const edit = async (name) => { const row = ga.locator('tbody tr', { hasText: name }).first(); await row.waitFor(); await row.locator('.nuf-c-size').dblclick(); await ga.waitForSelector('#nufEditor.show'); await ga.waitForFunction((n) => document.getElementById('nufEditorTitle').textContent.includes(n), name); await ga.waitForTimeout(500); };
		const set1 = (v) => ga.evaluate((v) => document.querySelector('#nufEditor .CodeMirror').CodeMirror.setValue(v), v);
		let hold = null, sends = 0;
		await ga.route(/action=save/, async (r) => { sends++; const a = await r.fetch(); if (hold) await hold; await r.fulfill({ response: a }); });
		// file a is saved, its answer comes when file b is open
		let go; hold = new Promise((x) => { go = x; });
		await edit('e2e_late_a'); await set1('changed a\n'); await ga.click('#nufSaveBtn'); await ga.waitForTimeout(300);
		await ga.click('#nufEditorClose'); await ga.waitForSelector('.modal.show .btn-danger'); await ga.click('.modal.show .btn-danger'); await ga.waitForSelector('#nufEditor.show', { state: 'hidden' });
		await ga.waitForTimeout(500); await edit('e2e_late_b'); await set1('changed b\n'); go(); hold = null; await ga.waitForTimeout(900);
		expect(fs.readFileSync(file, 'utf8') === 'changed a\n' && await ga.isEnabled('#nufSaveBtn'), 'b counts as saved after the answer for a');
		expect((await ga.evaluate(() => document.body.textContent)).includes('e2e_late_a.txt'), 'the message names another file');
		// and b can be saved: its own checksum, no conflict; two saves one after the other
		hold = new Promise((x) => setTimeout(x, 700)); sends = 0;
		await ga.click('#nufSaveBtn'); await ga.waitForTimeout(100); await set1('changed b twice\n'); await ga.click('#nufSaveBtn'); await ga.waitForTimeout(2600);
		expect(fs.readFileSync(other, 'utf8') === 'changed b twice\n' && sends === 2 && await ga.isDisabled('#nufSaveBtn'), 'two saves: ' + sends + ' ' + fs.readFileSync(other, 'utf8'));
	} finally {
		await ga.unroute(/action=save/).catch(() => {});
		for (const x of files) fs.rmSync(x, { force: true });
		if (file) fs.rmSync(file, { force: true });
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

// File Manager: late, lost and partial answers – always the folder on the screen, nothing lost, and the user is told
T.file_manager_slow_net = async (s) => {
	if (!SITE) return 'skip';
	const ga = s.ga;
	let made = false, R = '', ph = null;
	try {
		if (!sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'")) {
			await open(ga, 'index.php?p=filemanager');
			await Promise.all([ga.waitForNavigation(), ga.click('#fmSetup')]);
			made = true;
		}
		const fid = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles' AND sfo_type = 'page'");
		const set = JSON.parse(sql(`SELECT REPLACE(REPLACE(settings, CHAR(10), ' '), CHAR(9), ' ') FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${fid}'`) || '{}');
		R = path.join(set.shares.find(x => x.id === 'uploads').path, 'e2e_slow');
		fs.rmSync(R, { recursive: true, force: true });
		for (const d of ['old', 'new']) fs.mkdirSync(path.join(R, d), { recursive: true });
		const w = (f, v) => fs.writeFileSync(path.join(R, f), v), ex = (f) => fs.existsSync(path.join(R, f));
		await open(ga, 'index.php?p=filemanager'); await ga.waitForSelector('#nufCrumbs', { state: 'attached' });
		const at = async (d) => { await ga.goto(ga.url().split('#')[0] + '#/uploads/e2e_slow/' + d); await ga.reload(); await ga.waitForLoadState('networkidle'); await ga.waitForTimeout(300); };
		const hash = (d) => ga.evaluate((d) => { location.hash = '#/uploads/e2e_slow/' + d; }, d);
		const row = (n) => ga.locator('#nufRows tr', { hasText: n });
		// the next folder loads slowly: nothing of the last one can be deleted
		for (const d of ['old', 'new']) w(d + '/report.txt', d);
		await at('old'); await row('report.txt').locator('input[type=checkbox]').check();
		let hold = true;
		await ga.route(/action=list/, async (r) => { if (hold) await new Promise((x) => setTimeout(x, 1500)); await r.continue(); });
		await hash('new'); await ga.waitForTimeout(300);
		expect(await row('report.txt').count() === 0 && !(await ga.isVisible('#nufDeleteBtn') && await ga.isEnabled('#nufDeleteBtn')), 'the old selection can be used while the new folder loads');
		await row('report.txt').waitFor();
		// a dialogue that stays open while the folder changes: the folder it names counts
		hold = false; await row('report.txt').locator('input[type=checkbox]').check(); await ga.click('#nufDeleteBtn'); await ga.waitForSelector('.modal.show .nuf-dellist');
		expect(/e2e_slow\/new/.test(await ga.textContent('.modal.show .modal-body')), 'the delete question does not name the folder');
		await hash('old'); await ga.waitForTimeout(500); await ga.click('.modal.show .btn-danger'); await ga.waitForTimeout(900);
		expect(ex('old/report.txt') && !ex('new/report.txt'), 'deleted in the other folder');
		await ga.unroute(/action=list/);
		// the answer of an old search comes after the one of a new search
		w('old/find_me_old.txt', '1'); w('new/find_me_new.txt', '1'); await at('old'); let first = true;
		await ga.route(/action=search/, async (r) => { const f = first; first = false; const a = await r.fetch(); if (f) await new Promise((x) => setTimeout(x, 1500)); await r.fulfill({ response: a }); });
		const find = async () => { await ga.fill('#nufSearch', 'find_me'); await ga.press('#nufSearch', 'Enter'); };
		await find(); await ga.waitForTimeout(200); await hash('new'); await ga.waitForTimeout(600); await find(); await ga.waitForTimeout(2000);
		expect(/find_me_new/.test(await ga.textContent('#nufRows')) && !/find_me_old/.test(await ga.textContent('#nufRows')), 'results of the old search');
		await ga.unroute(/action=search/);
		// the last answer of an upload is lost: the file is there once and shown as done
		await at('new'); let k = 0;
		await ga.route(/action=upload_chunk/, async (r) => { if (++k === 1) { await r.fetch(); return r.abort('connectionreset'); } return r.continue(); });
		await ga.setInputFiles('#nufFileInput', { name: 'lost.txt', mimeType: 'text/plain', buffer: Buffer.from('hello') });
		await ga.waitForSelector('#nufUploadList .bg-success');
		expect(k === 2 && ex('new/lost.txt') && !ex('new/lost (2).txt') && await ga.locator('#nufUploadList .bg-danger').count() === 0, 'lost answer: ' + k);
		expect(/e2e_slow\/new/.test(await ga.textContent('#nufUploadList .nuf-up-place')), 'the uploads do not name their folder');
		await ga.unroute(/action=upload_chunk/);
		// one of two files is gone by the time of the move: the other one is moved and logged, the user is told
		for (const f of ['m1.txt', 'm2.txt']) w('new/' + f, f);
		await at('new'); for (const f of ['m1.txt', 'm2.txt']) await row(f).locator('input[type=checkbox]').check();
		await ga.click('#nufDeleteBtn'); await ga.waitForSelector('.modal.show .nuf-dellist'); fs.rmSync(path.join(R, 'new/m1.txt')); await ga.click('.modal.show .btn-danger');
		await ga.waitForSelector('.modal.show .nuf-skipped'); expect(/m1\.txt/.test(await ga.textContent('.modal.show .nuf-skipped')) && !ex('new/m2.txt'), 'partly done');
		expect(sql("SELECT COUNT(*) FROM nufiles_log WHERE path LIKE '%e2e_slow/new/m2.txt'") === '1', 'not logged');
		await ga.keyboard.press('Escape'); await ga.waitForSelector('.modal.show', { state: 'hidden' });
		// phone: every button has a name, the closed side bar takes no focus
		ph = await ga.context().browser().newContext({ viewport: { width: 390, height: 800 }, isMobile: true, hasTouch: true, storageState: await ga.context().storageState() });
		const q = await ph.newPage(); await q.goto(ga.url()); await q.waitForLoadState('networkidle'); await q.waitForTimeout(500);
		const bad = await q.evaluate(() => [...document.querySelectorAll('.nuf-app button')].filter(b => getComputedStyle(b).visibility === 'visible' && b.offsetWidth && !(b.getAttribute('aria-label') || b.title || b.innerText.trim())).map(b => b.id || b.className));
		expect(!bad.length, 'no name: ' + bad.join(', '));
		expect(await q.evaluate(() => getComputedStyle(document.getElementById('nufSide')).visibility) === 'hidden', 'the closed side bar can be reached');
	} finally {
		if (ph) await ph.close().catch(() => {});
		for (const r of [/action=list/, /action=search/, /action=upload_chunk/]) await ga.unroute(r).catch(() => {});
		if (R) fs.rmSync(R, { recursive: true, force: true });
		if (!made && SITE) sql("DELETE FROM nufiles_log WHERE path LIKE '%e2e_slow%'");
		if (made) {
			const id = sql("SELECT zzzzsys_form_id FROM zzzzsys_form WHERE sfo_code = 'nufiles'");
			if (id) sql(`DELETE FROM zzzzsys_nunext_page WHERE zzzzsys_nunext_page_id = '${id}'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id = '${id}'; DROP TABLE IF EXISTS nufiles_log`);
			fs.rmSync(path.join(SITE, 'custom/pages/nufiles/_data'), { recursive: true, force: true });
		}
	}
};

T.admin_data_server = async (s) => {
	// own data next to the sample data, self-test, audit trail, pivot, calendar, notifications, registration, IP access, libraries, AI limit – in PHP
	if (!SITE) { s.skip = 'needs SITE'; return; }
	const r = require('child_process').spawnSync('php', [path.join(__dirname, 'php', 'admindata.php'), SITE]);
	expect(/^ok \d+/m.test(r.stdout.toString()), r.stdout.toString().slice(-1500) + r.stderr.toString().slice(-800));
	s.result = r.stdout.toString().trim();
};

T.selftest_no_group = async (s) => {
	// no group ticked is not "all groups"
	const p = s.ga;
	const r = await open(p, 'index.php?p=selftest');
	if (r.status() === 404) { s.skip = 'developer mode off'; return; }
	const runs = () => +sql("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE event = 'selftest_run'");
	const before = runs();
	for (const c of await p.locator('input[name="groups[]"]').all()) await c.uncheck();
	await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('input[name="groups[]"]').form.requestSubmit())]);
	expect(runs() === before, 'the self-test ran');
	expect(/at least one group/.test(await p.textContent('body')), 'message');
};

T.security_probe_unclear = async (s) => {
	// files of the package: green only when every address gave a clear answer
	const p = s.ga;
	const go = async () => {
		await open(p, 'index.php?p=securitycheck');
		if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, 'index.php?p=securitycheck'); }
		await p.waitForFunction(() => { const c = document.getElementById('secProbe'); return c.querySelectorAll('.js-probe-list li').length === JSON.parse(c.getAttribute('data-urls')).length; }, null, {timeout: 20000});
		await p.waitForTimeout(150);
		return p.evaluate(() => { const b = document.querySelector('#secProbe .js-probe-summary'); return {cls: b.className, text: b.textContent, open: document.querySelectorAll('#secProbe li.sec-open').length}; });
	};
	const answer = (fn) => p.route(/[?&]probe=\d+/, fn);
	try {
		await answer((r) => r.fulfill({status: 403, body: 'no'}));
		let b = await go();
		expect(/text-bg-success/.test(b.cls) && b.text === '✓', 'all refused = green: ' + JSON.stringify(b));
		await p.unroute(/[?&]probe=\d+/);
		let n = 0;
		await answer((r) => r.fulfill(n++ === 0 ? {status: 503, body: 'busy'} : {status: 403, body: 'no'}));
		b = await go();
		expect(/text-bg-warning/.test(b.cls) && /^1 not checked/.test(b.text) && b.open === 0, 'one 503: ' + JSON.stringify(b));
		await p.unroute(/[?&]probe=\d+/);
		n = 0;
		await answer((r) => n++ === 0 ? r.abort() : r.fulfill({status: 403, body: 'no'}));
		b = await go();
		expect(/text-bg-warning/.test(b.cls) && /^1 not checked/.test(b.text), 'one without an answer: ' + JSON.stringify(b));
	} finally { await p.unroute(/[?&]probe=\d+/); p.errors.length = 0; }
};

T.debug_delete_large = async (s) => {
	// selected messages that are too large for Undo: asked before they are deleted
	const p = s.ga, dump = path.join(os.tmpdir(), 'nunext-e2e-dbglarge.sql');
	execSync(`mysqldump ${DB} zzzzsys_debug > ${dump}`);
	const count = () => +sql('SELECT COUNT(*) FROM zzzzsys_debug').trim();
	try {
		sql('DELETE FROM zzzzsys_debug');
		sql("INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('e2e_dl1', REPEAT('x', 6000000), UNIX_TIMESTAMP()), ('e2e_dl2', 'small', UNIX_TIMESTAMP())");
		await open(p, 'index.php?p=debug');
		await p.check('.debugSel[value="e2e_dl1"]');
		await p.click('#debugDeleteSel');
		await p.waitForSelector('#nuConfirm.show', {timeout: 5000});
		expect(/too large to keep for Undo/.test(await p.textContent('#nuConfirm')) && count() === 2, 'asked first: ' + count());
		await p.click('#nuConfirm .js-confirm-ok');
		await p.waitForFunction(() => document.querySelectorAll('.debugRow').length === 1);
		expect(count() === 1, 'deleted after the question: ' + count());
		await p.check('.debugSel[value="e2e_dl2"]');
		await p.click('#debugDeleteSel');
		await p.waitForFunction(() => document.querySelectorAll('.debugRow').length === 0);
		expect(count() === 0 && await p.locator('#nuConfirm.show').count() === 0, 'a small one without a question');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally { execSync(`mysql ${DB} < ${dump}`); }
};

// Column information per connection, audit rows in blocks, the same name saved twice at once, records too big for the recycle bin (dev/tests/php/coredata.php)
T.core_data_server = async (s) => {
	if (!SITE) { s.skip = 'needs SITE'; return; }
	const r = require('child_process').spawnSync('php', [path.join(__dirname, 'php', 'coredata.php'), SITE]);
	expect(/^ok \d+/m.test(r.stdout.toString()), r.stdout.toString().slice(-1500) + r.stderr.toString().slice(-800));
	s.result = r.stdout.toString().trim();
};
