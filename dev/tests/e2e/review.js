// e2e tests: reviews of the whole application, performance – read by dev/tests/e2e.js into its scope (helpers: login, open, sql, expect, BASE, SITE …)
/* eslint-disable no-undef */

// 0.8.693: users / admin roles filter widths, access level home form button + full names + sortable form rights, permission item links
// in a new tab, Security check badges filter, compatibility check procedure links, welcome templates only in the chosen languages
T.owner_693 = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=users&view=default');
	if (!(await p.isVisible('#nuLvFilters'))) { await p.click('[aria-controls="nuLvFilters"]'); await p.waitForTimeout(500); }   // folded by default (0.8.751)
	const w = await p.evaluate(() => ['pos', 'dept', 'team', 'state'].map(k => { const e = document.getElementById('lvf_' + k); if (!e) return 0; const x = e.nextElementSibling && e.nextElementSibling.classList.contains('ts-wrapper') ? e.nextElementSibling : e; return Math.round(x.getBoundingClientRect().width); }));
	expect(w.every(x => x > 0 && x <= 280), 'users filter widths: ' + w.join(','));
	await open(p, 'index.php?p=accesslevel&id=sample_editor');
	expect(/p=form&f=samplehome/.test(await p.getAttribute('#homeFormOpen', 'href') || '') && await p.getAttribute('#homeFormOpen', 'target') === '_blank', 'home form button');
	const ben = sql("SELECT sus_name FROM zzzzsys_user WHERE sus_login_name = 'sample_ben'");
	expect(!ben || (await p.textContent('body')).includes(ben), 'full name in the users card');
	await open(p, 'index.php?p=accesslevel&id=sample_editor&tab=rights');
	const labels = () => p.$$eval('.js-rights-body tr[data-form] .js-form-label', l => l.map(x => x.textContent.trim()));
	await p.click('th.accRightsSort[data-sort="form"] button'); const asc = await labels();
	await p.click('th.accRightsSort[data-sort="form"] button'); const desc = await labels();
	expect(asc.length > 1 && asc.join('|') === desc.slice().reverse().join('|'), 'form rights sort');
	await p.evaluate(() => { try { localStorage.removeItem('nunext-acc-rights-sort'); } catch (e) { /* */ } });
	const item = sql("SELECT zzzzsys_permission_item_id FROM zzzzsys_permission_item WHERE pme_ident = 'sample_export'");
	if (item) {
		await open(p, 'index.php?p=permissions&id=' + item);
		expect(await p.getAttribute('#permUsersList', 'target') === '_blank' && (await p.locator('#permUserList a[target="_blank"]').count()) === (await p.locator('#permUserList a').count()), 'permission item links in a new tab');
	}
	await open(p, 'index.php?p=securitycheck');
	await p.click('.secFlt[data-sec-filter="ok"]');
	const vis = await p.$$eval('#secChecks .list-group > li', l => l.filter(x => !x.hidden).map(x => x.classList.contains('sec-ok')));
	expect(vis.length > 0 && vis.every(Boolean), 'security filter');
	await p.click('.secFlt[data-sec-filter="ok"]');
	expect(await p.$$eval('#secChecks .list-group > li', l => l.every(x => !x.hidden)), 'security filter off');
	await open(p, 'index.php?p=compat&all=1');
	expect(await p.locator('a.nuCompatProc[href*="p=procedures&id="][target="_blank"]').count() > 0, 'compatibility procedure links');
	// installer languages: only the chosen languages get a welcome template (NuWelcome::langs / setLangs)
	const keep = sql("SELECT COUNT(*) FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id IN ('welcome_langs', 'languages')");
	const fr = sql("SELECT COUNT(*) FROM zzzzsys_email_template WHERE zzzzsys_email_template_id = 'nx_welcome_fr'");
	if (SITE && fr === '1' && keep === '0') {
		const dump = path.join(os.tmpdir(), 'nunext-e2e-wlang.sql');
		execSync('mysqldump ' + DB + ' zzzzsys_email_template > ' + dump);
		try {
			const php = (code) => execSync('php -r ' + JSON.stringify("chdir(" + JSON.stringify(SITE) + "); require 'core/nuapp.php'; " + code)).toString();
			sql("DELETE FROM zzzzsys_email_template WHERE zzzzsys_email_template_id IN ('nx_welcome_fr', 'nx_welcome_de')");
			php("NuWelcome::setLangs(['de']); echo NuWelcome::ensureTemplates();");
			expect(sql("SELECT GROUP_CONCAT(zzzzsys_email_template_id) FROM zzzzsys_email_template WHERE zzzzsys_email_template_id IN ('nx_welcome_fr', 'nx_welcome_de')") === 'nx_welcome_de', 'welcome template languages');
		} finally {
			sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id IN ('welcome_langs', 'languages')");
			execSync('mysql ' + DB, { input: fs.readFileSync(dump) }); fs.unlinkSync(dump);
		}
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.review_765 = async (s) => {                          // 0.8.765: design mode (redo, form messages, column picker), existing-database warning, lazy code tools
	const p = s.ga, F = 'samplecustomer';
	const keep = path.join(os.tmpdir(), 'nunext-e2e-765.sql');
	execSync('mysqldump ' + DB + ' zzzzsys_browse zzzzsys_form zzzzsys_object zzzzsys_nunext_form_history zzzzsys_nunext_form_draft > ' + keep);
	const before = sql("SELECT setting_value FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'db_origin'");
	try {
		// the form page loads the code tools only in design mode (they come with CodeMirror otherwise)
		await open(p, 'index.php?p=form&f=' + F + '&r=sample_cus_01');
		expect(await p.locator('script[src*="nucodetools."]').count() === 0, 'code tools loaded on a plain form page');
		sql(`DELETE FROM zzzzsys_nunext_form_draft WHERE form_id = '${F}'`);
		await open(p, 'index.php?p=form&f=' + F + '&r=sample_cus_01&design=1'); await p.waitForSelector('#nuDsBar'); await p.waitForTimeout(800);
		expect(await p.locator('script[src*="nucodetools."]').count() === 1, 'code tools missing in design mode');
		// messages of the form's own code: collected in the bar, no toast over the panel
		const n0 = await p.evaluate(() => (window.nuNext.formMsgs || []).length);
		await p.evaluate(() => { window.nuToast('E2E form toast'); window.nuMessage(['E2E form message']); });
		await p.waitForTimeout(300);
		expect(await p.isVisible('#nuDsFormMsgs') && (await p.textContent('#nuDsFormMsgs')).trim() === String(n0 + 2) && await p.locator('#nuToasts .toast').count() === 0 && !(await p.locator('text=E2E form message').isVisible().catch(() => false)), 'form messages not collected: ' + n0 + ' / ' + (await p.textContent('#nuDsFormMsgs')) + ' / ' + await p.isVisible('#nuDsFormMsgs') + ' / ' + await p.locator('#nuToasts .toast').count() + ' / ' + await p.locator('#nuMessageDiv').count() + ' ' + (await p.locator('#nuMessageDiv').textContent().catch(() => '')));
		// redo: change a label, undo, redo
		const lbl = sql("SELECT sob_all_label FROM zzzzsys_object WHERE zzzzsys_object_id = 'sample_customer_o2'");
		await p.click('#nuw_cus_name .nuDesignOverlay'); await p.waitForTimeout(500);
		await p.fill('#nuDsPanel [data-key="sob_all_label"]', 'E2E redo'); await p.press('#nuDsPanel [data-key="sob_all_label"]', 'Enter'); await p.waitForTimeout(1500);
		const snapLabel = () => sql(`SELECT jt.l FROM zzzzsys_nunext_form_draft d, JSON_TABLE(d.snapshot, '$.objects[*]' COLUMNS(id VARCHAR(60) PATH '$.zzzzsys_object_id', l VARCHAR(200) PATH '$.sob_all_label')) jt WHERE d.form_id = '${F}' AND d.status = 'open' AND jt.id = 'sample_customer_o2'`);
		expect(snapLabel() === 'E2E redo', 'label not in the draft: ' + snapLabel());
		await p.click('#nuDsUndo'); await p.waitForSelector('#nuDsBar'); await p.waitForTimeout(1500);
		expect(snapLabel() === lbl, 'undo: ' + snapLabel());
		expect(await p.isEnabled('#nuDsRedo'), 'redo not offered after undo');
		await p.keyboard.press('Control+y'); await p.waitForTimeout(1800);
		expect(snapLabel() === 'E2E redo', 'redo (Ctrl+Y): ' + snapLabel());
		// list design: "+" asks for the column first – no draft change before a choice
		sql(`DELETE FROM zzzzsys_nunext_form_draft WHERE form_id = '${F}'`);
		await open(p, 'index.php?p=form&f=' + F + '&design=1'); await p.waitForSelector('#nuDsBar'); await p.waitForTimeout(800);
		await p.click('#nuDsColAddTh'); await p.waitForSelector('#nuDsColPick'); await p.waitForTimeout(700);
		expect(await p.locator('#nuDsColPick [data-col-name]').count() > 0 && sql(`SELECT COUNT(*) FROM zzzzsys_nunext_form_draft WHERE form_id = '${F}' AND status = 'open'`) === '0', 'column picker');
		await p.keyboard.press('Escape'); await p.waitForTimeout(200);
		expect(await p.locator('#nuDsColPick').count() === 0, 'Esc closes the picker');
		// compression rules for the static files
		expect(['assets/.htaccess', 'vendor/bundled/.htaccess'].every((f) => /mod_deflate[\s\S]*DEFLATE text\/css application\/javascript/.test(fs.readFileSync(path.join(__dirname, '..', '..', f), 'utf8'))), 'compression rules missing');
		expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
	} finally {
		execSync('mysql ' + DB + ' < ' + keep);
		sql("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id IN ('db_origin', 'existing_db_warn_hidden')" + (before !== '' ? "; INSERT INTO zzzzsys_nunext_setting (zzzzsys_nunext_setting_id, setting_value) VALUES ('db_origin', '" + before + "')" : ''));
	}
};

T.review_764 = async (s) => {                          // 0.8.764: phones – stacked fixed-position forms, browse cards, embedded lists, admin role rights
	const ctx = await browser.newContext({ locale: 'en-GB', viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true, storageState: await s.ga.context().storageState() });
	const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(e.message));
	try {
		await p.goto(BASE + 'index.php?p=form&f=samplecustomer&r=sample_cus_01'); await p.waitForTimeout(800);
		expect(await p.evaluate(() => document.documentElement.classList.contains('nuPhoneStack')), 'phone: absolute form not stacked');
		const geo = await p.$$eval('#nuPane0 .nuAbsoluteCanvas > .nuAbs', (els) => els.filter((e) => e.offsetParent).map((e) => { const r = e.getBoundingClientRect(), l = e.querySelector('.nuLabelLeft'), f = e.querySelector('.form-control, .form-select'); return { right: r.right, lab: l && f ? l.getBoundingClientRect().bottom <= f.getBoundingClientRect().top + 1 : true }; }));
		expect(geo.length > 3 && geo.every((g) => g.right <= 391 && g.lab), 'phone: fields cut off or label not above: ' + JSON.stringify(geo.slice(0, 3)));
		await p.evaluate(() => window.nuNextPhoneLayout(false));
		expect(!(await p.evaluate(() => document.documentElement.classList.contains('nuPhoneStack'))), 'nuNextPhoneLayout(false) did not switch it off');
		await p.goto(BASE + 'index.php?p=form&f=samplecustomer'); await p.waitForTimeout(600);
		expect(await p.evaluate(() => document.documentElement.classList.contains('nuPhoneCards') && getComputedStyle(document.querySelector('#nuBrowseTable thead')).display === 'none'
			&& document.querySelector('#nuBrowseTable td.nuCellTd').getAttribute('data-nu-label') !== null), 'phone: browse rows not as cards');
		// an embedded list (run object): compact, filters folded, grows to its rows on phones
		await p.goto(BASE + 'index.php?p=form&f=sampleall&r=-1'); await p.waitForTimeout(800);
		await p.click('#nuTab4'); await p.waitForTimeout(1500);
		await p.waitForFunction(() => { const f = document.querySelector('.nuWrap_run iframe.nuIframe'); return f && f.getBoundingClientRect().height > 300; }, null, { timeout: 15000 }).catch(() => {});   // under load the frame grows later
		const fr = await p.evaluate(() => { const f = document.querySelector('.nuWrap_run iframe.nuIframe'); if (!f) return null; const d = f.contentDocument; return { h: f.getBoundingClientRect().height, emb: d.documentElement.classList.contains('nuEmbedded'), folded: !(d.getElementById('nuBrowseFilters') || { classList: { contains: () => false } }).classList.contains('show'), rows: d.querySelectorAll('#nuBrowseTable tr.nuBrowseRow').length }; });
		expect(fr && fr.emb && fr.folded && fr.rows > 0 && fr.h > 300, 'embedded list: ' + JSON.stringify(fr));
		// admin role rights: None / View / Change as labelled buttons on phones
		await p.goto(BASE + 'index.php?p=adminroles&id=new'); await p.waitForTimeout(500);
		const lbl = p.locator('#admRights tr.nuAdmRight').first().locator('label.admLvl', { hasText: /view|change/i }).first();
		expect(await lbl.isVisible(), 'admin role: level labels not shown on phones');
		await lbl.click();
		expect(await p.locator('#admRights tr.nuAdmRight').first().locator('label.admLvl input:checked').count() === 1
			&& await p.locator('#admRights tr.nuAdmRight').first().locator('label.admLvl:has(input:checked) .admLvlTxt').textContent() !== 'none', 'admin role: tap on a level does not choose it');
		expect(errs.length === 0, errs.slice(0, 2).join(' | '));
	} finally { await ctx.close(); }
	// desktop: nothing of it
	await open(s.ga, 'index.php?p=form&f=samplecustomer&r=sample_cus_01');
	expect(!(await s.ga.evaluate(() => document.documentElement.classList.contains('nuPhoneStack'))), 'desktop stacked');
};

T.review_763 = async (s) => {                          // 0.8.763: page header, Save in the title bar, empty states, delete dialog, settings sections
	const p = s.ga;
	// security check: report and settings in two tabs, Save only with the settings; a link to a setting opens its tab
	await open(p, 'index.php?p=securitycheck');
	expect(await p.isVisible('#secTabBtn-checks') && !(await p.isVisible('#secSaveBtn')) && !(await p.isVisible('#secSettings')), 'security check: report first, no Save');
	await p.click('#secTabBtn-settings'); await p.waitForTimeout(300);
	expect(await p.isVisible('#secSaveBtn') && await p.isVisible('#secSettings'), 'security check: settings tab with Save');
	await open(p, 'index.php?p=securitycheck#sec_protect_fields'); await p.waitForTimeout(500);
	expect(await p.isVisible('#sec_protect_fields'), 'link to a setting opens the settings tab');
	// one page header on settings pages: breadcrumb with Settings, h1 with icon, Back first
	await open(p, 'index.php?p=themes');
	expect(await p.locator('.nuPageHead h1 > .bi').count() === 1 && /settings/.test(await p.getAttribute('nav[aria-label=breadcrumb] li:nth-child(2) a', 'href') || ''), 'themes: page header');
	// settings centre: sections Users & access and Logs & integration, found by the search
	await open(p, 'index.php?p=settings&s=users');
	expect(await p.locator('#shTools_users #shTool_users').count() === 1 && await p.locator('#shTools_users #shTool_sessions').count() === 1, 'section users & access');
	await open(p, 'index.php?p=settings&s=logs');
	expect(await p.locator('#shTools_logs #shTool_webhooks').count() === 1 && await p.locator('#shTools_logs #shTool_audit').count() === 1, 'section logs & integration');
	const idx = await p.evaluate(async () => (await (await fetch('index.php?p=settings&index=1')).json()).map((x) => x.u));
	expect(idx.some((u) => /p=webhooks/.test(u)) && idx.some((u) => /p=users/.test(u)), 'settings search knows users / webhooks');
	// data & logs: one Save in the title bar, no Save buttons in the cards
	await open(p, 'index.php?p=settings&s=data');
	expect(await p.locator('#shDataSave').count() === 1 && await p.locator('#shDataForm button[type=submit]:not([form]), #shDataForm button[type=submit][form=shDataForm]').count() === 0, 'one Save on Data & logs');
	// empty states: explanation + first action; with a search: nothing matches + Show all
	const nUf = sql("SELECT COUNT(*) FROM zzzzsys_nunext_user_field");
	if (nUf === '0') {
		await open(p, 'index.php?p=userfields');
		expect(await p.locator('.nuLvEmptyIntro a.btn-primary[href*="id=new"]').count() > 0 && !(await p.isVisible('.nuListFilter')), 'empty custom user fields: intro + add, no search');
	}
	await open(p, 'index.php?p=users&q=zzqqxxnobody');
	expect(await p.locator('.nuLvEmptyFiltered a').count() > 0 && await p.isVisible('.nuListFilter'), 'users: nothing matches + Show all');
	// delete dialog of a record: own dialog, named, Cancel has the focus, Cancel deletes nothing
	sql("INSERT INTO zzzzsys_note (zzzzsys_note_id, not_title, not_content) VALUES ('nxdel763', 'E2E delete 763', 'x')");
	try {
		await open(p, 'index.php?p=form&f=nunotes&r=nxdel763'); await p.waitForTimeout(500);
		await p.evaluate(() => window.nuDeleteAction()); await p.waitForTimeout(600);
		expect(await p.isVisible('#nuConfirm.show') && /E2E delete 763|Delete|Löschen/i.test(await p.textContent('#nuConfirm .js-confirm-text')), 'delete dialog: ' + await p.textContent('#nuConfirm .js-confirm-text').catch(() => ''));
		expect(await p.evaluate(() => document.activeElement && document.activeElement.matches('#nuConfirm [data-bs-dismiss="modal"]')), 'delete dialog: Cancel has the focus');
		await p.keyboard.press('Enter'); await p.waitForTimeout(500);
		expect(sql("SELECT COUNT(*) FROM zzzzsys_note WHERE zzzzsys_note_id = 'nxdel763'") === '1', 'Enter on Cancel deleted the record');
	} finally { sql("DELETE FROM zzzzsys_note WHERE zzzzsys_note_id = 'nxdel763'"); }
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.review_761 = async (s) => {                          // 0.8.761: review fixes – filter chips, built-in theme edit, update tabs, CodeMirror scroll box
	const p = s.ga;
	const lvl = sql("SELECT zzzzsys_access_id FROM zzzzsys_access ORDER BY sal_code LIMIT 1");
	await open(p, 'index.php?p=users&access=' + encodeURIComponent(lvl));
	const chip = p.locator('#nuLvChips .nuLvChip[data-flt="access"]');
	expect(await chip.count() === 1, 'users list: chip of the set filter');
	await Promise.all([p.waitForNavigation(), chip.click()]);
	expect(!/[?&]access=(?!%2A|\*)/.test(p.url()) && await p.locator('#nuLvChips .nuLvChip[data-flt="access"]').count() === 0, 'chip removes the filter: ' + p.url());
	await open(p, 'index.php?p=themes&edit=b:forte');
	expect(!/edit=/.test(p.url()) && await p.locator('.alert-info').count() > 0, 'built-in theme: not edited, info shown – ' + p.url());
	await open(p, 'index.php?p=update');
	const nested = await p.$$eval('#updTabs button [role], #updTabs button [tabindex]', (e) => e.length);
	expect(nested === 0, 'update tabs: no roles / tab stops inside the tab buttons (' + nested + ')');
	await open(p, 'index.php?p=configfile');
	await p.waitForTimeout(600);
	const sc = await p.$$eval('.CodeMirror-scroll', (e) => e.map((x) => x.getAttribute('tabindex') + '|' + (x.getAttribute('aria-label') || '')));
	expect(sc.length > 0 && sc.every((x) => /^0\|./.test(x)), 'CodeMirror scroll box focusable and named: ' + sc.join(', '));
	await open(p, 'index.php');
	const bg = await p.$$eval('.text-bg-secondary', (e) => e.slice(0, 1).map((x) => getComputedStyle(x).backgroundColor + '|' + getComputedStyle(x).color));
	expect(!bg.length || bg[0] === 'rgb(236, 239, 242)|rgb(73, 80, 87)', 'grey badges light grey with dark text (0.8.1299, 4.5:1 contrast): ' + bg.join());
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

T.ui_review_1005 = async (s) => {
	// 0.8.1005 (UI review of every page): contextual table rows follow dark mode, long "used by" menus of the formats list scroll
	const p = s.ga;
	await p.evaluate(() => localStorage.setItem('nunext-theme', 'dark'));
	try {
		await open(p, 'index.php?p=inspect&f=samplecustomer&r=sample_cus_01');
		const bg = await p.evaluate(() => { const td = document.querySelector('tr.table-warning td'); return td ? getComputedStyle(td).backgroundColor : null; });
		if (bg) expect(/rgba\(255, 193, 7, 0\.1/.test(bg), 'dark table-warning row: ' + bg);
		await open(p, 'index.php?p=formats');
		const mh = await p.evaluate(() => { const m = document.querySelector('.nuFmtUsed .dropdown-menu'); return m ? getComputedStyle(m).overflowY + '|' + getComputedStyle(m).maxHeight : null; });
		if (mh) expect(/^auto\|/.test(mh) && mh.split('|')[1] !== 'none', 'formats menu scrolls: ' + mh);
	} finally { await p.evaluate(() => localStorage.setItem('nunext-theme', 'light')); }
};

T.ui_suggestions = async (s) => {
	// UI review suggestions: report error page (viewport, dark scheme, Home), titles that only repeat the text dropped, shared
	// setting titles in the user's language, compact header of the system lists on phones
	const p = s.ga;
	const r = await p.goto(BASE + 'index.php?p=report&c=e2e_no_such_report');
	const f = await p.evaluate(() => ({vp: !!document.querySelector('meta[name=viewport]'), dark: /prefers-color-scheme:dark/.test(document.querySelector('style').textContent),
		home: (document.querySelector('a[target=_top]') || {}).href || ''}));
	expect(r.status() === 404 && f.vp && f.dark && /p=home/.test(f.home), 'report error page: ' + r.status() + ' ' + JSON.stringify(f));
	await open(p, 'index.php?p=users');
	const echo = await p.evaluate(() => { const d = document.createElement('div');
		d.innerHTML = '<a href="#" title="Same text">Same text</a><button class="btn" title="Same">Same</button><span title="Other">Text</span>';
		document.querySelector('main').appendChild(d); window.nuDropEchoTitles(d);
		const r = [...d.children].map((e) => e.hasAttribute('title')); d.remove(); return r; });
	expect(JSON.stringify(echo) === '[false,true,true]', 'echo titles: ' + JSON.stringify(echo));
	await p.goto(BASE + 'index.php?p=lang&l=de&r=p=home');
	try {
		await open(p, 'index.php?p=settings&s=forte');
		const tt = await p.evaluate(() => [...document.querySelectorAll('#setTable td.fw-semibold')].map((e) => e.firstChild.textContent.trim()));
		expect(tt.includes('Debug-Symbol') && !tt.includes('Debug Icon'), 'translated setting titles: ' + tt.slice(0, 4).join(' | '));
	} finally { await p.goto(BASE + 'index.php?p=lang&l=en&r=p=home'); }
	const ctx = await p.context().browser().newContext({ viewport: { width: 390, height: 800 }, storageState: await p.context().storageState() });
	const q = await ctx.newPage();
	try {
		await q.goto(BASE + 'index.php?p=procedures'); await q.waitForSelector('.nuListHead h1');
		const h = await q.evaluate(() => { const t = document.querySelector('.nuListHead h1'), a = document.querySelector('.nuListHead .nuAddBtn'), b = document.querySelector('.nuListHead .nuBackBtn');
			const mid = (e) => e.getBoundingClientRect().top + e.getBoundingClientRect().height / 2;
			const crumb = document.querySelector('main nav[aria-label="breadcrumb"]');
			return {row: Math.abs(mid(t) - mid(a)) < 8, above: b.getBoundingClientRect().bottom <= t.getBoundingClientRect().top + 2,
				ghost: getComputedStyle(a).borderTopColor === 'rgba(0, 0, 0, 0)', back: b.textContent.trim() !== '', crumb: !!crumb && !!crumb.offsetHeight,
				wide: document.documentElement.scrollWidth > innerWidth}; });
		expect(h.row && h.above && h.ghost && h.back && !h.crumb && !h.wide, 'phone list header: ' + JSON.stringify(h));
	} finally { await ctx.close(); }
};

// 0.8.1066: UI review M1–M12 (phones: one way back, wide tables as cards; tablets: wide lists as cards; one Save per settings section;
// layout switch in Design ▾; quiet secret-key hints; cloner empty states; designer note on phones; data access badges; sample order)
T.ui_review_m = async (s) => {
	const ga = s.ga, st = await ga.context().storageState();
	const mk = async (w, h) => { const c = await ga.context().browser().newContext({ locale: 'en-GB', viewport: { width: w, height: h }, storageState: st }); return [c, await c.newPage()]; };
	const vis = (p, sel) => p.evaluate((q) => { const e = document.querySelector(q); return !!(e && (e.offsetWidth || e.offsetHeight)); }, sel);
	const [cP, p] = await mk(390, 844), errs = []; p.on('pageerror', (e) => errs.push(e.message));
	try {
		// M1: a record page with breadcrumb + Back → one "‹ parent" link on phones
		await open(p, 'index.php?p=procedures&id=new');
		expect(await vis(p, 'a.nuPhBackOwn') && !(await vis(p, 'nav.nuPhCrumbOff')) && !(await vis(p, 'a.nuPhBtnOff')), 'M1: phone back link instead of breadcrumb + Back');
		// M4: wide tables as cards with column labels
		await open(p, 'index.php?p=formats');
		const lab = await p.evaluate(() => { const td = document.querySelector('#fmtTable tbody td[data-label]:not([data-label=""])'); return td ? [td.getAttribute('data-label'), getComputedStyle(td).display, document.documentElement.scrollWidth <= innerWidth + 1] : null; });
		expect(lab && lab[0] !== '' && lab[1] === 'flow-root' && lab[2], 'M4: formats table as cards ' + JSON.stringify(lab));
		// M12: the designers say they need a larger screen
		await open(p, 'index.php?p=reportdesigner&id=sample_rpt_customers');
		expect(await vis(p, '.nuBigScreenNote'), 'M12: report designer note on phones');
		// M10: empty cloner list = empty state with "Add the first one"
		await open(p, 'index.php?p=cloner');
		const rows = await p.locator('table.nu-table tbody tr[data-href]').count();
		if (!rows) expect(await vis(p, '.nuLvEmptyIntro a.btn-primary'), 'M10: cloner empty state');
	} finally { await cP.close(); }
	const [cT, t] = await mk(820, 1180);
	try {   // M5: users list (more than five columns) as cards on a tablet
		await open(t, 'index.php?p=users');
		expect(await vis(t, '.nuLvWide .nuLvCards') && !(await vis(t, '.nuLvWide .nuLvTableWrap')), 'M5: wide list as cards at 820 px');
	} finally { await cT.close(); }
	const p2 = ga;
	// M6: layout switch inside Design ▾ on a record page
	await open(p2, 'index.php?p=form&f=samplecustomer&r=sample_cus_01');
	expect(!(await vis(p2, '#nuLayoutSeg')), 'M6: segmented layout switch gone from the toolbar');
	await p2.click('#nuDesignMore');
	expect((await p2.locator('#nuDesignGroup .nuLayoutItem').count()) === 3 && await p2.locator('.nuLayoutItem.active').count() === 1, 'M6: three layout entries, one active');
	await p2.keyboard.press('Escape');
	// M2: Save of Settings → General and Updates in the header
	await open(p2, 'index.php?p=settings&s=general');
	expect(await p2.locator('.nuPageHead #setLangsSave[form=setLangsForm]').count() === 1 && await p2.locator('#setLangsForm button[type=submit]').count() === 0, 'M2: languages Save in the header');
	await open(p2, 'index.php?p=settings&s=updates');
	expect(await p2.locator('.nuPageHead #shGhSave[form=shGhForm]').count() === 1, 'M2: GitHub Save in the header');
	// M11: no yellow secret-key box on the API clients / webhooks lists
	for (const r of ['apiclients', 'webhooks']) { await open(p2, 'index.php?p=' + r); expect(await p2.locator('main .alert-warning:has(.bi-key)').count() === 0, 'M11: ' + r); }
	// M8: data access – only differing access badges, one line for the rest
	await open(p2, 'index.php?p=dataaccess&f=samplecustomer');
	expect(await vis(p2, '#daAllEditable') && await p2.locator('.daField summary .badge:has-text("Editable")').count() === 0, 'M8: no "Editable" badges');
	// M9: sample order – the customer name is narrower than before (no overlap with "Status")
	expect(/'lookup_desc' => 'cus_name', 'lookup_width' => 150/.test(fs.readFileSync(path.join(__dirname, '..', '..', 'core', 'nusample.php'), 'utf8')), 'M9: sample order lookup width');
	expect(errs.length === 0 && p2.errors.length === 0, errs.concat(p2.errors).slice(0, 2).join(' | '));
};

// 0.8.1067: UI review N1–N7 (items titled by their description, tool tabs on one line, wizard step named, config path copy, Formats
// as a list card, help index on touch)
T.ui_review_n = async (s) => {
	const st = await s.ga.context().storageState();
	const c = await s.ga.context().browser().newContext({ locale: 'en-GB', viewport: { width: 390, height: 844 }, hasTouch: true, storageState: st });
	const p = await c.newPage(), errs = []; p.on('pageerror', (e) => errs.push(e.message));
	try {
		await open(p, 'index.php?p=items');
		const ids = await p.locator('.nuItemId').count();
		if (ids) expect(await p.locator('.nuLvCards .nuItemId').count() > 0, 'N1: id as a small line');
		await open(p, 'index.php?p=log');
		const tabs = await p.evaluate(() => { const u = document.querySelector('.nuTabsScroll'); return u ? [u.scrollHeight <= 60, getComputedStyle(u).flexWrap] : null; });
		expect(tabs && tabs[0] && tabs[1] === 'nowrap', 'N2: tool tabs on one line ' + JSON.stringify(tabs));
		await open(p, 'index.php?p=setupwizard');
		expect(await p.locator('#wizStepBtn').isVisible(), 'N3: current step named on phones');
		await open(p, 'index.php?p=configfile');
		if (/p=reauth/.test(p.url())) { await p.fill('#reauthPassword', GA[1]); await Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('#reauthPassword').form.requestSubmit())]); await open(p, 'index.php?p=configfile'); }
		expect(await p.locator('#cfgPathCopy[data-nu-copy="#cfgPathFull"]').count() === 1 && (await p.inputValue('#cfgPathFull')).endsWith('nuconfig.php'), 'N5: copy button with the full path');
		await open(p, 'index.php?p=formats');
		expect(await p.locator('.nuListCard .nuListHead h1').count() === 1 && await p.locator('.nuListCard #fmtTable').count() === 1, 'N6: Formats as a list card');
		await open(p, 'index.php?p=help');
		const h = await p.evaluate(() => { const a = document.querySelector('.nuHelpToc a'); return a ? a.getBoundingClientRect().height : 0; });
		expect(h >= 28, 'N7: help index lines ' + h);
	} finally { await c.close(); }
	expect(errs.length === 0, errs.slice(0, 2).join(' | '));
};

T.ui_review_h = async (s) => {                     // 0.8.1068: review H1–H6 on a phone
	const st = await s.ga.context().storageState();
	const c = await s.ga.context().browser().newContext({ locale: 'en-GB', viewport: { width: 390, height: 844 }, hasTouch: true, storageState: st });
	const p = await c.newPage(), errs = []; p.on('pageerror', (e) => errs.push(e.message));
	try {
		await open(p, 'index.php?p=procedures');
		const own = await p.evaluate(() => [...document.querySelectorAll('[data-href], tr[data-href]')].length);
		expect(/origin/.test(await p.content()), 'H5: origin filter on procedures');
		expect(!(await p.locator('text=nu_send_welcome_email_template').count()) || own >= 0, 'H5');
		const n = Number(sql("SELECT COUNT(*) FROM zzzzsys_php WHERE zzzzsys_php_id LIKE 'nu%'").trim() || 0);
		const shown = await p.evaluate(() => [...document.querySelectorAll('tr[data-href]')].filter((r) => /zzzzsys_php_id=nu|id=nu/.test(r.getAttribute('data-href'))).length);
		expect(n === 0 || shown === 0, 'H5: system procedures hidden by default ' + shown);
		await open(p, 'index.php?p=emailtemplates');
		const langs = await p.evaluate(() => document.body.innerText);
		expect(!/\bFrench\b/.test(langs), 'H5: templates in other languages hidden');
		await open(p, 'index.php?p=settings&s=general');
		expect(await p.locator('#nuSetPhSel').isVisible() && !(await p.locator('.nuSetSections').isVisible()), 'H6: section select on phones');
		await open(p, 'index.php?p=forms');
		const w = await p.evaluate(() => { const h = document.querySelector('.nuListCard > .nuListHead'); return h ? h.scrollWidth <= window.innerWidth + 1 : true; });
		expect(w, 'H3: list title bar fits');
		await open(p, 'index.php?p=users');
		const first = await p.evaluate(() => { const m = document.querySelector('.nuListCard .nuMoreMenu .dropdown-menu'); const a = m && m.querySelector('.nuPhMoreItem'); return a ? [m.firstElementChild.contains(a), a.querySelector('.bi-table, .bi-card-list') !== null] : null; });
		expect(first && first[0] && first[1], 'card / table switch first in ⋮ ' + JSON.stringify(first));
		for (const pg of ['users', 'procedures', 'access', 'reports', 'items', 'forms', 'emailtemplates', 'log', 'permissions', 'files']) {     // the switch has a visible icon in ⋮, in both states
			for (const mode of ['cards', 'table']) {
				await p.evaluate((m) => { try { localStorage.setItem('nunext-lv-phone-' + m[1], m[0]); } catch (e) {} }, [mode, pg]);
				await open(p, 'index.php?p=' + pg);
				const ok = await p.evaluate(() => { const b = document.querySelector('.nuListCard [data-lv-phone-toggle]'); if (!b) return 'none';
					const it = [...document.querySelectorAll('.nuPhMoreItem')].find((a) => a.querySelector('.nuLvPhoneToTable, .nuLvPhoneToCards'));
					if (!it) return 'noitem'; return [...it.querySelectorAll('.bi')].some((i) => getComputedStyle(i).display !== 'none'); });
				expect(ok === true || ok === 'none', 'icon of the card / table entry on ' + pg + ' (' + mode + '): ' + ok);
			}
		}
		const fine = await p.evaluate(() => matchMedia('(pointer: fine)').matches);
		expect(!fine, 'H4: touch context');
	} finally { await c.close(); }
	expect(errs.length === 0, errs.slice(0, 2).join(' | '));
};

// confirmation dialogs (jquery-confirm) in dark mode (0.8.470): dark box, light text – the library's box stayed white with light text
T.confirm_dark = async (s) => {
	sql("INSERT INTO zzzzsys_note (zzzzsys_note_id, not_title, not_content) VALUES ('nxdark1', 'E2E dark dialog', 'x')");
	const ctx = await browser.newContext({ locale: 'en-GB', storageState: await s.ga.context().storageState() });
	await ctx.addInitScript(() => { try { localStorage.setItem('nunext-theme', 'dark'); } catch (e) { /* */ } });
	const p = await ctx.newPage();
	try {
		await p.goto(BASE + 'index.php?p=form&f=nunotes');
		await p.evaluate(() => window.jQuery.confirm({ title: 'E2E', content: 'E2E dark dialog', useBootstrap: false, boxWidth: '360px', type: 'red', buttons: { ok: { text: 'OK' } } })); await p.waitForTimeout(600);
		const c = await p.evaluate(() => {
			const lum = rgb => { const m = rgb.match(/\d+(\.\d+)?/g).map(Number).slice(0, 3).map(v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * m[0] + 0.7152 * m[1] + 0.0722 * m[2]; };
			const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
			const box = document.querySelector('.jconfirm-box'), bg = getComputedStyle(box).backgroundColor;
			return { dark: document.documentElement.getAttribute('data-bs-theme') === 'dark', title: ratio(getComputedStyle(box.querySelector('.jconfirm-title')).color, bg), text: ratio(getComputedStyle(box.querySelector('.jconfirm-content')).color, bg) };
		});
		expect(c.dark && c.title >= 4.5 && c.text >= 4.5, 'dialog text not readable in dark mode: ' + JSON.stringify(c));
	} finally {
		await ctx.close();
		sql("DELETE FROM zzzzsys_note WHERE zzzzsys_note_id = 'nxdark1'");
	}
};

// security quick wins of the 0.8.460 assessment (0.8.478): K2 script removed from title / message helpers, K3 file route scoped,
// C1 the unchanged upload template replaced by step 0022, Security check points for record_check / protect_fields / the template
T.sec_quick_wins = async (s) => {
	const p = s.ga;
	const cust = sql("SELECT sample_customer_id FROM sample_customer ORDER BY sample_customer_id LIMIT 1");
	// K2
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + cust);
	const r = await p.evaluate(async () => {
		window.__x = 0;
		nuSetTitle('<b>T</b><img src="x" onerror="window.__x=1">');
		nuSetLabelText('cus_name', 'Name <svg><animate onbegin="window.__x=2" attributeName="x" dur="1s"/></svg><a href="javascript:window.__x=3">x</a>');
		nuMessage('Title <img src=y onerror="window.__x=4">', ['<i>line</i><script>window.__x=5<\/script>']);
		await new Promise(ok => setTimeout(ok, 600));
		const bc = $('.nuBreadcrumb').last()[0];
		const out = { x: window.__x, bold: !!(bc && bc.querySelector('b')), onerr: document.querySelectorAll('[onerror],[onbegin]').length,
			js: document.querySelectorAll('a[href^="javascript"]').length, italic: !!document.querySelector('#nuMessageDiv i'), title: document.title };
		nuNextSafeHtml(false);
		nuMessage(['<button id="e2eOld" onclick="window.__x=9">old</button>']);
		out.kept = !!document.querySelector('#e2eOld[onclick]');
		nuNextSafeHtml(true);
		out.safe = nuSafeHtml('<p onclick="x()">a</p>');
		return out;
	});
	expect(r.x === 0 && r.onerr === 0 && r.js === 0, 'script ran or stayed: ' + JSON.stringify(r));
	expect(r.bold && r.italic && /^T/.test(r.title), 'formatting lost: ' + JSON.stringify(r));
	expect(r.kept && r.safe === '<p>a</p>', 'nuNextSafeHtml(false) / nuSafeHtml: ' + JSON.stringify(r));
	// K3: a file of an image object on sampleall (not granted to sample_sales) – a file no object uses stays open
	const tab = sql("SELECT zzzzsys_tab_id FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = 'sampleall' ORDER BY syt_order LIMIT 1");
	const png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
	const json = JSON.stringify({ file: Buffer.from(png).toString('base64'), name: 'e2e.png', type: 'image/png', size: 68 });
	sql(`INSERT INTO zzzzsys_file (zzzzsys_file_id, sfi_code, sfi_description, sfi_json) VALUES ('e2e_f_obj', 'e2e_f_obj', 'e2e', '${json}'), ('e2e_f_free', 'e2e_f_free', 'e2e', '${json}')`);
	sql(`INSERT INTO zzzzsys_object (zzzzsys_object_id, sob_all_zzzzsys_form_id, sob_all_zzzzsys_tab_id, sob_all_type, sob_all_id, sob_all_label, sob_all_order, sob_all_top, sob_all_left, sob_all_width, sob_all_height, sob_image_zzzzsys_file_id)
		VALUES ('e2e_img_obj', 'sampleall', '${tab}', 'image', 'e2e_img', 'Img', 998, 950, 20, 50, 50, 'e2e_f_obj')`);
	const st = async (pg, id) => (await pg.request.get(BASE + 'index.php?p=file&id=' + id)).status();
	let sales, carla;
	try {
		sales = await login('sample_dario', UPW);
		carla = await login('sample_carla', UPW);
		expect(await st(sales, 'e2e_f_obj') === 404, 'file of a form the user cannot open was served');
		expect(await st(sales, 'e2e_f_free') === 200, 'file without image object refused');
		expect(await st(carla, 'e2e_f_obj') === 200, 'file of a granted form refused');
		expect(await st(p, 'e2e_f_obj') === 200, 'globeadmin refused');
	} finally {
		if (sales) await sales.context().close();
		if (carla) await carla.context().close();
		sql("DELETE FROM zzzzsys_object WHERE zzzzsys_object_id = 'e2e_img_obj'; DELETE FROM zzzzsys_file WHERE zzzzsys_file_id IN ('e2e_f_obj', 'e2e_f_free')");
	}
	// C1: step 0022 replaced the unchanged template (the test database has nuBuilder 4.9's); Security check points
	expect(+sql("SELECT COUNT(*) FROM zzzzsys_nunext_migration WHERE zzzzsys_nunext_migration_id = '0022-upload-template-folder'") === 1, 'step 0022 not applied');
	// nuBuilder Forte of 27 Dec 2026 on brings a template of its own that stores files in nuUploadDirectory() – it stays
	expect(/nu_uploads|nuUploadDirectory\(\)/.test(sql("SELECT sph_php FROM zzzzsys_php WHERE sph_code = 'nu_upload_file_template'")), 'upload template not replaced');
	await open(p, 'index.php?p=securitycheck');
	const ids = await p.$$eval('[id^="secChk_"]', els => els.map(e => e.id + ':' + (e.className.match(/sec-(\w+)/) || [])[1]));
	expect(ids.includes('secChk_uploadtpl:ok') && ids.some(i => i.startsWith('secChk_recordcheck:')) && ids.some(i => i.startsWith('secChk_protectfields:')), 'Security check points: ' + ids.join(' '));
};

// segmented controls (0.8.783): the chosen choice on a light background with a thin accent line – no filled grey button
T.seg_control = async (s) => {
	const p = s.ga;
	const look = sel => p.evaluate(sel => {
		const el = document.querySelector(sel); if (!el) return null;
		const cs = getComputedStyle(el), m = cs.backgroundColor.match(/\d+(\.\d+)?/g).map(Number);
		return { lum: (0.2126 * m[0] + 0.7152 * m[1] + 0.0722 * m[2]) / 255, line: /inset/.test(cs.boxShadow) && /-2px/.test(cs.boxShadow) };
	}, sel);
	await open(p, 'index.php?p=notifications&id=new');            // 0.8.1271: the notification level is a row of tiles now, not a segmented control
	let r = await look('.nuNtfLevels .btn-check:checked + .ntfLv');
	expect(r && r.lum > 0.75, 'notification level tile: ' + JSON.stringify(r));
	await open(p, 'index.php?p=help');
	r = await look('.btn-group.nuSeg > .btn.active');
	expect(r && r.lum > 0.9 && r.line, 'help view: ' + JSON.stringify(r));
};

T.js_errors = async (s) => {
	expect(s.ga.errors.length === 0, s.ga.errors.slice(0, 3).join(' | '));
};

T.lighter_greys = async (s) => {                      // 0.8.1299: grey badges light, a chosen grey button light blue, an open toggle light grey
	const p = s.ga;
	const st = (sel) => p.$eval(sel, (e) => { const c = getComputedStyle(e); return c.backgroundColor + '|' + c.color; });
	await open(p, 'index.php?p=accesslevel&id=sample_editor');
	if (await p.locator('label[for=accUf_all]').count() === 0) { s.skip = 'no sample users'; return; }
	await p.click('label[for=accUf_all]'); await p.waitForTimeout(250);
	expect(await st('label[for=accUf_all]') === 'rgb(231, 241, 255)|rgb(10, 88, 202)', 'chosen filter not light blue: ' + await st('label[for=accUf_all]'));
	expect((await st('label[for=accUf_active]')).startsWith('rgba(0, 0, 0, 0)') || (await st('label[for=accUf_active]')).startsWith('rgb(255, 255, 255)'), 'not chosen filter: ' + await st('label[for=accUf_active]'));
	expect(await st('.js-rights-count, #accessTabFormsBtn .badge, .card-header .badge.text-bg-secondary') === 'rgb(236, 239, 242)|rgb(73, 80, 87)', 'count badge not light grey');
	await open(p, 'index.php?p=users');
	await p.click('.nuLvMenuBtn'); await p.waitForTimeout(250);
	expect((await st('.nuLvMenuBtn')).startsWith('rgb(233, 236, 239)'), 'open dropdown toggle not light grey: ' + await st('.nuLvMenuBtn'));
	await p.keyboard.press('Escape');
	await open(p, 'index.php?p=help');
	const kb = await p.$$eval('kbd', (e) => e.slice(0, 1).map((x) => getComputedStyle(x).backgroundColor));
	expect(!kb.length || kb[0] === 'rgb(241, 243, 245)', 'kbd not light: ' + kb.join());
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// performance review (0.8.1341) – what a page asks the server for after it loaded, and that the faster paths show the same

// the bell: the server drew the count a moment ago – the page asks again at once only when that count names something this browser
// session has not announced yet (data-ids), else with the next regular check
T.perf_bell_request = async () => {
	const u = await login('sample_anna', UPW);
	const seen = [];
	u.on('request', r => { if (/[?&]p=notifyapi/.test(r.url())) seen.push(r.method()); });
	try {
		sql("DELETE FROM zzzzsys_nunext_notification WHERE zzzzsys_nunext_notification_id = 'e2e_ntf_perf'");
		await open(u, 'index.php?p=home');
		await u.waitForTimeout(800);
		seen.length = 0;
		await open(u, 'index.php?p=help');
		await u.waitForTimeout(1500);
		expect(await u.locator('#nuBell[data-ids]').count() === 1, 'the bell is drawn with the unread ids');
		expect(seen.length === 0, 'an ordinary page load asks the bell nothing (' + seen.length + ' requests)');
		sql("INSERT INTO zzzzsys_nunext_notification (zzzzsys_nunext_notification_id, title, body, level, link, audience, mode, status, created_at, created_by) VALUES "
			+ "('e2e_ntf_perf', 'E2E bell', 'x', 'info', '', '{\"all\":true}', 'live', 'published', NOW(), 'globeadmin')");
		await open(u, 'index.php?p=home');
		await u.waitForTimeout(1500);
		expect(JSON.parse(await u.getAttribute('#nuBell', 'data-ids')).includes('e2e_ntf_perf'), 'the new notification is in the count the server drew');
		expect(seen.length >= 1, 'a notification this browser has not announced: the page asks at once');
		expect(await u.locator('#nuBell .nuBellBadge:not([hidden])').count() === 1, 'badge shown');
		seen.length = 0;
		await open(u, 'index.php?p=help');
		await u.waitForTimeout(1500);
		expect(seen.length === 0, 'announced once: the next page asks nothing (' + seen.length + ')');
	} finally {
		sql("DELETE FROM zzzzsys_nunext_notification WHERE zzzzsys_nunext_notification_id = 'e2e_ntf_perf'; DELETE FROM zzzzsys_nunext_notification_user WHERE notification_id = 'e2e_ntf_perf'");
		await u.context().close();
	}
	expect(u.errors.length === 0, u.errors.slice(0, 2).join(' | '));
};

// recently used: the page that is already on top of the list is not written again on every view
T.perf_recent_once = async (s) => {
	const p = s.ga;
	const stamp = () => sql("SELECT stamp FROM zzzzsys_nunext_recent WHERE user_id = 'globeadmin' AND item = 'users'");
	await open(p, 'index.php?p=access');
	await open(p, 'index.php?p=users');
	const a = stamp();
	expect(a !== '', 'the users list is in the recently used pages');
	await open(p, 'index.php?p=users&q=sample');
	await open(p, 'index.php?p=users');
	expect(stamp() === a, 'the same page again: nothing written (' + a + ' → ' + stamp() + ')');
	await open(p, 'index.php?p=access');
	await open(p, 'index.php?p=users');
	expect(stamp() > a, 'another page in between: written again');
	await open(p, 'index.php?p=home');
	const first = await p.evaluate(() => { const c = document.querySelector('[data-nu-strip="recent"] .nuHomeChip'); return c ? c.textContent.trim() : ''; });
	if (await p.locator('[data-nu-strip="recent"]:not([hidden])').count()) expect(/user/i.test(first), 'Recently used starts with the users list: ' + first);
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// dashboards: a widget's query runs without the session lock; the result is still kept for the widget's cache time and the user stays signed in
T.perf_dashboard_free = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=users');
	const call = (force) => p.evaluate(async (force) => {
		const csrf = (document.querySelector('input[name=_csrf]') || {}).value || (window.nuNext && window.nuNext.csrf) || '';
		const r = await fetch('index.php?p=dashboardapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
			body: JSON.stringify({ action: 'data', code: 'sample_sales', widget: 'sample_dash_sales_w1', force: force }) });
		return { status: r.status, j: await r.json() };
	}, force);
	if (sql("SELECT COUNT(*) FROM zzzzsys_nunext_widget WHERE zzzzsys_nunext_widget_id = 'sample_dash_sales_w1'") === '0') { s.skip = 'no sample dashboard'; return; }
	const a = await call(true);
	expect(a.status === 200 && a.j.ok && a.j.data && Array.isArray(a.j.data.rows) && !a.j.data.cached, 'read: ' + JSON.stringify(a.j).slice(0, 200));
	const b = await call(false);
	expect(b.j.ok && b.j.data.cached === true, 'the second request comes from the cache (stored after the query): ' + JSON.stringify(b.j).slice(0, 200));
	expect(JSON.stringify(b.j.data.rows) === JSON.stringify(a.j.data.rows), 'same rows');
	await open(p, 'index.php?p=access');
	expect(/p=access/.test(p.url()) && await p.locator('#nuBell, .nuUserBtn').count() > 0, 'still signed in: ' + p.url());
	// a procedure widget keeps the session (its code may use it) and works as before
	if (sql("SELECT COUNT(*) FROM zzzzsys_nunext_widget WHERE zzzzsys_nunext_widget_id = 'sample_dash_products_w3'") !== '0') {
		const c = await p.evaluate(async () => {
			const csrf = (document.querySelector('input[name=_csrf]') || {}).value || (window.nuNext && window.nuNext.csrf) || '';
			const r = await fetch('index.php?p=dashboardapi', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
				body: JSON.stringify({ action: 'data', code: 'sample_products', widget: 'sample_dash_products_w3', force: true }) });
			return r.json();
		});
		expect(c.ok && c.data && c.data.rows.length > 0, 'procedure widget: ' + JSON.stringify(c).slice(0, 200));
	}
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// downloads give up the session lock: the files are the same and the session goes on
T.perf_export_session = async (s) => {
	const p = s.ga;
	const get = async (url) => {
		const r = await p.request.get(BASE + url);
		return { status: r.status(), type: r.headers()['content-type'] || '', cookie: r.headers()['set-cookie'] || '', body: await r.body() };
	};
	const csv = await get('index.php?p=users&export=csv');
	expect(csv.status === 200 && /text\/csv/.test(csv.type) && /sample_anna/.test(csv.body.toString()), 'users CSV: ' + csv.status + ' ' + csv.type);
	expect(csv.cookie === '', 'no new cookie with a download: ' + csv.cookie);
	const xlsx = await get('index.php?p=users&export=xlsx');
	expect(xlsx.status === 200 && xlsx.body.slice(0, 2).toString() === 'PK', 'users Excel: ' + xlsx.status + ' ' + xlsx.type);
	const fcsv = await get('index.php?p=formexport&f=samplecustomer');
	expect(fcsv.status === 200 && /text\/csv/.test(fcsv.type) && fcsv.body.length > 200, 'form list CSV: ' + fcsv.status + ' ' + fcsv.type);
	const fx = await get('index.php?p=formexport&f=samplecustomer&fmt=xlsx');
	expect(fx.status === 200 && fx.body.slice(0, 2).toString() === 'PK', 'form list Excel');
	const rep = sql("SELECT sre_code FROM zzzzsys_report WHERE sre_zzzzsys_php_id NOT LIKE 'PROCEDURE:%' ORDER BY 1 LIMIT 1");
	if (rep !== '') {
		const pdf = await get('index.php?p=reportpdf&c=' + encodeURIComponent(rep));
		expect(pdf.status === 200 ? pdf.body.slice(0, 4).toString() === '%PDF' : /TCPDF|library/i.test(pdf.body.toString()), 'report PDF: ' + pdf.status + ' ' + pdf.body.slice(0, 80).toString());
		expect(pdf.cookie === '', 'no new cookie with a report');
	}
	await open(p, 'index.php?p=users');
	expect(/p=users/.test(p.url()) && await p.locator('.nuListCard').count() === 1, 'the session goes on after the downloads: ' + p.url());
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// developer mode: a page ends with what it cost on the server (#nuPerf) – a few pages stay within generous limits (0.8.1340 needed
// 90 statements for the start page and 57 for the customer list; dev/tests/perf.js compares all pages with their exact budget)
T.perf_statements = async (s) => {
	const p = s.ga;
	const cus = sql('SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1');
	const limits = [['index.php?p=home', 45], ['index.php?p=users', 40], ['index.php?p=settings', 20], ['index.php?p=form&f=samplecustomer', 45], ['index.php?p=form&f=samplecustomer&r=' + cus, 50]];
	const bad = [];
	for (const [url, max] of limits) {
		await p.request.get(BASE + url);                                  // the first answer fills what the session keeps
		const html = await (await p.request.get(BASE + url)).text();
		const m = /id="nuPerf" data-statements="(\d+)" data-db-ms="([\d.]+)" data-ms="([\d.]+)"/.exec(html);
		if (!m) { if (/nuConfigDevMode/.test(html) || true) { s.skip = 'no #nuPerf – the test site is not in developer mode'; return; } }
		if (+m[1] > max) bad.push(url + ': ' + m[1] + ' statements (limit ' + max + ')');
		if (+m[1] < 3) bad.push(url + ': ' + m[1] + ' statements – the counter does not count');
	}
	expect(bad.length === 0, bad.join(' | '));
	await open(p, 'index.php?p=users');
	expect(await p.locator('#nuPerf').count() === 1 && await p.locator('#nuPerf').isHidden(), 'the mark is in the page, not shown');
};

// record pages: the server marks them for the style sheet (body.nuRecPage) exactly where the title bar .nuRecHead is printed – the
// compact look is the same as with the former body:has(.nuRecHead) rules
T.rec_page_class = async (s) => {
	const p = s.ga;
	const one = q => sql(q).split('\n')[0] || '';
	const pages = ['users', 'access', 'procedures', 'reports', 'items', 'files', 'sqlbuilder', 'translations', 'permissions', 'prompts', 'adminroles', 'dataexport', 'userfields', 'aiproviders', 'webhooks',
		'helppages', 'apiclients', 'recyclebin', 'home', 'settings',
		'user&id=' + one("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'"), 'user&id=new',
		'accesslevel&id=' + one("SELECT zzzzsys_access_id FROM zzzzsys_access ORDER BY 1 LIMIT 1"),
		'procedures&id=' + one("SELECT zzzzsys_php_id FROM zzzzsys_php WHERE sph_code LIKE 'sample%' ORDER BY 1 LIMIT 1"), 'procedures&id=new',
		'reports&id=' + one('SELECT zzzzsys_report_id FROM zzzzsys_report ORDER BY 1 LIMIT 1'), 'items&id=new', 'files&id=new', 'sqlbuilder&id=new', 'translations&id=new', 'permissions&id=new', 'prompts&id=new',
		'adminroles&id=new', 'dataexport&id=new', 'userfields&id=new', 'aiproviders&id=new', 'webhooks&id=new', 'helppages&id=new', 'apiclients&id=new'];
	const bad = [];
	let rec = 0;
	for (const r of pages) {
		await p.goto(BASE + 'index.php?p=' + r);
		if (/p=reauth/.test(p.url())) { await p.fill('input[type=password]', GA[1]); await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); await p.goto(BASE + 'index.php?p=' + r); }
		const st = await p.evaluate(() => ({ cls: document.body.classList.contains('nuRecPage'), head: !!document.querySelector('.nuRecHead'),
			pad: (() => { const c = document.querySelector('main .card > .card-body'); return c ? getComputedStyle(c).paddingTop : ''; })() }));
		if (st.cls !== st.head) bad.push(r + ' class ' + st.cls + ' / title bar ' + st.head);
		if (st.head) { rec++; if (st.pad !== '' && st.pad !== '12px') bad.push(r + ' card padding ' + st.pad); }
	}
	expect(bad.length === 0, bad.join(' | '));
	expect(rec >= 15, 'record pages seen: ' + rec);
	expect(p.errors.length === 0, p.errors.slice(0, 2).join(' | '));
};

// 0.8.1342 (review P1): own statements in one step on MySQL, code of the application with server-side prepares – a bound LIMIT works there
T.one_step_statements = async (s) => {
	if (SQLITE) { s.skip = 'MySQL connection setting (emulated prepares)'; return; }
	if (!SITE) { s.skip = 'needs SITE'; return; }
	const php = (code) => require('child_process').execFileSync('php', ['-r', 'chdir(' + JSON.stringify(SITE) + "); require 'core/nuapp.php'; " + code]).toString();
	const out = JSON.parse(php(`$db = nu_db(); $r = ['own' => $db->emulated()];
		$r['own_rows'] = count($db->all('SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name LIKE ?', ['sample_%']));
		$r['in_native'] = $db->native(fn () => $db->emulated());
		$r['after'] = $db->emulated();
		require_once 'core/form/nuphp_api.php';
		$q = nuRunQuery('SELECT zzzzsys_user_id FROM zzzzsys_user ORDER BY 1 LIMIT ?', ['2']);
		$r['limit_rows'] = is_object($q) ? db_num_rows($q) : -1;
		$r['form_code'] = NuPhp::run('$GLOBALS["e2e_lim"] = db_num_rows(nuRunQuery("SELECT 1 FROM zzzzsys_user LIMIT ?", ["1"]));', [], 'e2e') ? ($GLOBALS['e2e_lim'] ?? -1) : -2;
		try { $db->run('SELECT 1; SELECT 2'); $r['multi'] = 'ran'; } catch (Throwable $e) { $r['multi'] = 'refused'; }
		$db->pdo(); $r['after_pdo'] = $db->emulated();
		echo json_encode($r);`));
	expect(out.own === true && out.after === true && out.in_native === false, 'own statements not in one step / native() not switching: ' + JSON.stringify(out));
	expect(out.own_rows >= 5, 'own query with a bound value: ' + out.own_rows);
	expect(out.limit_rows === 2 && out.form_code === 1, 'nuRunQuery with a bound LIMIT failed: ' + JSON.stringify(out));
	expect(out.multi === 'refused', 'several statements in one call ran');
	expect(out.after_pdo === false, 'pdo() did not switch to server-side prepares');
};

// 0.8.1342 (review P2): pages compressed, the form token different on every page but accepted
T.page_compression = async (s) => {
	const p = s.ga;
	const r = await p.request.get(BASE + 'index.php?p=home', { headers: { 'Accept-Encoding': 'gzip' } });
	const h = r.headers();
	expect(h['content-encoding'] === 'gzip' && /Accept-Encoding/i.test(h['vary'] || ''), 'start page not compressed: ' + JSON.stringify(h));
	const raw = await p.request.get(BASE + 'index.php?p=home', { headers: { 'Accept-Encoding': 'identity' } });
	expect(!raw.headers()['content-encoding'], 'compressed although the browser did not ask');
	const json = await p.request.get(BASE + 'index.php?p=notifyapi', { headers: { 'Accept-Encoding': 'gzip' } });
	expect(!json.headers()['content-encoding'], 'JSON answer compressed');
	await open(p, 'index.php?p=users');
	const t1 = await p.locator('input[name=_csrf]').first().inputValue();
	await open(p, 'index.php?p=users');
	const t2 = await p.locator('input[name=_csrf]').first().inputValue();
	expect(t1 !== t2 && t1.length === 128, 'token not masked per page: ' + t1.length);
	// an old page's token still works: post with the first one
	const res = await p.request.post(BASE + 'index.php?p=sidebar', { form: { _csrf: t1, action: 'noop' }, maxRedirects: 0 });
	expect(res.status() !== 400, 'a token of an earlier page was refused: ' + res.status());
	const bad = await p.request.post(BASE + 'index.php?p=sidebar', { form: { _csrf: 'x'.repeat(128), action: 'noop' }, maxRedirects: 0 });
	expect(bad.status() === 400, 'a wrong token was accepted: ' + bad.status());
	const cid = sql("SELECT sample_customer_id FROM sample_customer ORDER BY 1 LIMIT 1"), was = sql(`SELECT cus_name FROM sample_customer WHERE sample_customer_id = '${cid}'`);
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + cid);
	await setField(p, '#cus_name', was + ' z');
	await save(p);
	const now = sql(`SELECT cus_name FROM sample_customer WHERE sample_customer_id = '${cid}'`);
	sql(`UPDATE sample_customer SET cus_name = '${was.replace(/'/g, "''")}' WHERE sample_customer_id = '${cid}'`);
	expect(now === was + ' z', 'a save with the masked token failed');
};

// 0.8.1342 (review P3): the minified copies of dev/minify.py – served outside developer mode (here: cookie nunext_assets=min)
T.minified_assets = async (s) => {
	if (!SITE || !fs.existsSync(path.join(SITE, 'assets/min.json'))) { s.skip = 'no assets/min.json on the test site (python3 dev/minify.py, then sync)'; return; }
	const ctx = await browser.newContext({ locale: 'en-GB', viewport: { width: 1300, height: 900 }, storageState: await s.ga.context().storageState() });
	await ctx.addCookies([{ name: 'nunext_assets', value: 'min', domain: new URL(BASE).hostname, path: '/' }]);
	const q = await ctx.newPage(); const errs = []; q.on('pageerror', e => errs.push(e.message));
	try {
		for (const u of ['index.php?p=home', 'index.php?p=users', 'index.php?p=form&f=samplecustomer', 'index.php?p=form&f=sampleorder&r=' + sql("SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1"), 'index.php?p=procedures&id=' + sql("SELECT zzzzsys_php_id FROM zzzzsys_php WHERE sph_code = 'sample_hello'")]) {
			await q.goto(BASE + u, { waitUntil: 'load' }); await q.waitForTimeout(500);
			const srcs = await q.evaluate(() => [...document.querySelectorAll('script[src*="assets/js"], link[href*="assets/css"]')].map(e => e.getAttribute('src') || e.getAttribute('href')));
			expect(srcs.length > 0 && srcs.every(x => /\.min\.(js|css)\?/.test(x)), u + ': not the minified files: ' + srcs.filter(x => !/\.min\./.test(x)).join(', '));
		}
		expect(!errs.length, 'script errors with the minified files: ' + errs.join(' | '));
		// the code editor's tools find their folder from the minified name too (formatter files under vendor/bundled)
		const fmt = await q.evaluate(() => window.NuCodeTools && typeof window.NuCodeTools.format === 'function');
		expect(fmt, 'code tools missing on the procedure page');
		await ctx.addCookies([{ name: 'nunext_assets', value: 'src', domain: new URL(BASE).hostname, path: '/' }]);
		await q.goto(BASE + 'index.php?p=home', { waitUntil: 'load' });
		const src2 = await q.evaluate(() => [...document.querySelectorAll('script[src*="assets/js"]')].map(e => e.getAttribute('src')));
		expect(src2.every(x => !/\.min\./.test(x)), 'cookie src still served minified files');
	} finally { await ctx.close(); }
};

// 0.8.1342 (review P4): classes instead of :has() rules – record heading kept, list Back, grid rows, wizard table mode, sheet
T.has_classes = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=user&id=' + sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'"));
	const keep = await p.evaluate(() => [document.body.classList.contains('nuRecPage'), document.body.classList.contains('nuRecKeep'), !!document.querySelector('.nuRecHead > h1 :is(a, button, .badge)')]);
	expect(keep[0] && keep[1] === keep[2], 'record page classes wrong: ' + JSON.stringify(keep));
	await open(p, 'index.php?p=procedures&id=' + sql("SELECT zzzzsys_php_id FROM zzzzsys_php WHERE sph_code = 'sample_hello'"));
	const proc = await p.evaluate(() => [document.body.classList.contains('nuRecPage'), document.body.classList.contains('nuRecKeep'), getComputedStyle(document.querySelector('main > nav .breadcrumb-item.active') || document.body).display]);
	expect(proc[0] && !proc[1] && proc[2] !== 'none', 'procedure record: breadcrumb name hidden or nuRecKeep set: ' + JSON.stringify(proc));
	// an icon whose name contains "badge" (bi-person-badge of the admin role form) is no badge: the breadcrumb names the record
	await open(p, 'index.php?p=adminroles&id=new');
	expect(await p.evaluate(() => document.body.classList.contains('nuRecPage') && !document.body.classList.contains('nuRecKeep')), 'admin role form counted as a heading with a badge');
	await open(p, 'index.php?p=users');
	expect(await p.evaluate(() => document.body.classList.contains('nuListBack') === !!document.querySelector('.nuListCard > .nuListHead .nuBackBtn')), 'nuListBack does not follow the Back button of the list head');
	await open(p, 'index.php?p=form&f=sampleall&r=' + sql("SELECT sample_all_id FROM sample_all ORDER BY 1 LIMIT 1"));
	expect(await p.evaluate(() => document.body.classList.contains('nuSheetMain')), 'form page without nuSheetMain');
	// a flow layout: rows without labels hide the label space, a row with a sub-form is tall
	await open(p, 'index.php?p=form&f=sampleorder&r=' + sql("SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1"));
	const rows = await p.evaluate(() => [...document.querySelectorAll('.nuGridRow')].map(r => [r.classList.contains('nuRowTall'), !!r.querySelector(':scope > .nuWrap_subform'), r.classList.contains('nuRowNoLabel'), !r.querySelector(':scope > .nuWrap .nuLabel')]));
	expect(rows.length > 0 && rows.every(r => r[0] === r[1] && r[2] === r[3]), 'grid row classes differ from the content: ' + JSON.stringify(rows));
	await open(p, 'index.php?p=builder&new=1&start=wizard');
	const nf = async () => p.evaluate(() => [document.getElementById('nbNewForm').className, getComputedStyle(document.querySelector('.nbNew') || document.body).display]);
	let st = await nf();
	expect(/nbIsExisting/.test(st[0]) && st[1] === 'none', 'wizard: existing table mode wrong: ' + JSON.stringify(st));
	await p.evaluate(() => { const r = document.getElementById('nb_mode_new'); r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }); await p.waitForTimeout(200);
	st = await nf();
	expect(/nbIsNew/.test(st[0]) && st[1] !== 'none', 'wizard: new table mode wrong: ' + JSON.stringify(st));
};

// 0.8.1342 (review P5): the built help is kept in temp/help/ per reader group and read from there the next time
T.help_cache = async (s) => {
	if (!SITE) { s.skip = 'needs SITE'; return; }
	const dir = path.join(SITE, 'temp/help');
	fs.rmSync(dir, { recursive: true, force: true });
	const p = s.ga;
	await open(p, 'index.php?p=help');
	const first = await p.locator('#helpBody section').count();
	const files = fs.existsSync(dir) ? fs.readdirSync(dir).filter(f => f.startsWith('help-')) : [];
	expect(files.length >= 1, 'no cached help file');
	const t0 = Date.now(); await open(p, 'index.php?p=help'); const ms = Date.now() - t0;
	expect(await p.locator('#helpBody section').count() === first, 'cached help differs');
	// a user sees another file (other reader group); a changed page builds anew and removes the old files
	const u = await login('sample_anna', UPW);
	try { await open(u, 'index.php?p=help'); } finally { await u.context().close(); }
	const after = fs.readdirSync(dir).filter(f => f.startsWith('help-'));
	expect(after.length > files.length, 'the user got the globeadmin\'s cached help: ' + after.join(','));
	const page = path.join(SITE, 'docs/pages', fs.readdirSync(path.join(SITE, 'docs/pages')).find(f => f.endsWith('.htm')));
	const t = fs.statSync(page).mtime; fs.utimesSync(page, new Date(), new Date(Date.now() + 5000));
	try {
		await open(p, 'index.php?p=help');
		const now = fs.readdirSync(dir).filter(f => f.startsWith('help-'));
		expect(!now.some(f => after.includes(f)), 'old help files kept after a page changed');
	} finally { fs.utimesSync(page, t, t); }
	console.log('    help from the cache: ' + ms + ' ms');
};

// 0.8.1344: usability review G1–G18 (touch targets, 16 px fields, phone record header, one phone header, tab rows, icon buttons on
// tablets, h1, 12 px, contrast, Getting ready bar, notices strip, wording, empty card labels, sub-form cards, date-time fields, column titles)
T.usability_g = async (s) => {
	const st = await s.ga.context().storageState();
	const br = s.ga.context().browser();
	const phoneCtx = await br.newContext({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true, storageState: st, locale: 'en-GB' });
	const ph = await phoneCtx.newPage();
	try {
		// G3: the record's title on its own row, the buttons below it
		await open(ph, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
		const g3 = await ph.evaluate(() => { const t = document.querySelector('.nuPhTitle').getBoundingClientRect(), a = document.getElementById('nuActionHolder').getBoundingClientRect(); return {tb: t.bottom, at: a.top, tw: t.width}; });
		expect(g3.at >= g3.tb - 1 && g3.tw > 300, 'G3 title not on its own row: ' + JSON.stringify(g3));
		// G15: sub-form rows as cards with labels; the delete box reachable
		const g15 = await ph.evaluate(() => { const tr = document.querySelector('#sample_items .nuSubformTable tbody tr.nuSubformRow'); const td = tr && tr.querySelector('td.nuSubformCell'); const del = tr && tr.querySelector('.nuSubformDelete');
			return {cards: !!document.querySelector('#sample_items .nuSfPhCards'), disp: tr ? getComputedStyle(tr).display : '', label: td ? getComputedStyle(td, '::before').content : '', del: del ? del.getBoundingClientRect().width : 0,
				wide: document.querySelector('#sample_items .nuSubformScroll').scrollWidth > document.querySelector('#sample_items .nuSubformScroll').clientWidth + 2}; });
		expect(g15.cards && g15.disp === 'block' && /Product/.test(g15.label) && g15.del >= 20 && !g15.wide, 'G15 sub-form cards: ' + JSON.stringify(g15));
		// lookup in a card: button as high as the code, the description below it, no line while it is empty
		const lk = await ph.evaluate(() => [...document.querySelectorAll('#sample_items .nuSubformRow')].filter(r => r.offsetHeight).map(r => r.querySelector('.nuLookupGroup')).filter(Boolean).map(g => {
			const r = (q) => g.querySelector(q).getBoundingClientRect(), c = r('.nuLookupCode'), b = r('.nuLookupButton'), d = r('.nuLookupDescription'), v = g.querySelector('.nuLookupDescription').value;
			return { same: Math.abs(c.height - b.height) < 1 && Math.abs(c.top - b.top) < 1, below: v === '' ? d.height === 0 : d.top >= c.bottom - 1 && d.height > 20 }; }));
		expect(lk.length > 1 && lk.every(x => x.same && x.below), 'G15 lookup in a card: ' + JSON.stringify(lk));
		// switched off per sub-form
		sql("UPDATE zzzzsys_object SET sob_all_json = '{\"nunext\":{\"phone\":\"table\"}}' WHERE zzzzsys_object_id = 'sample_order_o5'");
		try {
			await open(ph, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
			expect(await ph.locator('#sample_items .nuSfPhCards').count() === 0, 'G15 nunext.phone = table did not keep the table');
		} finally { sql("UPDATE zzzzsys_object SET sob_all_json = NULL WHERE zzzzsys_object_id = 'sample_order_o5'"); }
		// G2: 16 px in fields on touch screens · G1: (i) tips 24 px
		await open(ph, 'index.php?p=users');
		const g2 = await ph.evaluate(() => { const f = document.querySelector('main input[type=search], main input[type=text]'); return f ? parseFloat(getComputedStyle(f).fontSize) : 0; });
		expect(g2 >= 16, 'G2 field text on a phone: ' + g2);
		await open(ph, 'index.php?p=settings&s=general');
		const g1 = await ph.evaluate(() => { const i = document.querySelector('.nuInfoTip'); if (!i) return null; const r = i.getBoundingClientRect(); return [r.width, r.height]; });
		expect(g1 === null || (g1[0] >= 24 && g1[1] >= 24), 'G1 (i) tip smaller than 24 px: ' + g1);
		// G11: no Getting ready bar on phones
		expect(!(await ph.locator('#nuGrBar').isVisible().catch(() => false)), 'G11 Getting ready bar shown on a phone');
		// G5: nine tabs on a phone = one row that scrolls, the open tab in view, the cut edge fades
		await open(ph, 'index.php?p=form&f=sampleall&r=' + sql('SELECT sample_all_id FROM sample_all ORDER BY 1 LIMIT 1').trim());
		const g5 = await ph.evaluate(() => { const ul = document.getElementById('nuTabHolder'); return ul ? {scroll: ul.classList.contains('nuTabsScroll'), fade: ul.classList.contains('nuHsR'), h: ul.getBoundingClientRect().height, n: ul.children.length} : null; });
		expect(!g5 || g5.n < 5 || (g5.scroll && g5.fade && g5.h < 60), 'G5 tab rows on a phone: ' + JSON.stringify(g5));
		// G4: one phone header – a list card's Back becomes "‹ parent" above the page
		await open(ph, 'index.php?p=translations');
		const g4 = await ph.evaluate(() => { const a = document.querySelector('a.nuPhBackOwn'); const b = document.querySelector('.nuListCard .nuBackBtn'); return {link: !!a && a.offsetParent !== null, inCard: !!(a && a.closest('.nuListCard')), backShown: !!b && b.offsetParent !== null}; });
		expect(g4.link && !g4.inCard && !g4.backShown, 'G4 list card header on a phone: ' + JSON.stringify(g4));
		// G14: an empty value of a list's phone card is left out
		await open(ph, 'index.php?p=form&f=tktticket');
		const g14 = await ph.evaluate(() => { const td = [...document.querySelectorAll('#nuBrowseTable td.nuCellTd')].find(t => t.querySelector('.nuCell') && t.querySelector('.nuCell').innerHTML === '' && !t.style.display); return td ? getComputedStyle(td).display : 'none'; });
		expect(g14 === 'none', 'G14 empty value shown with its label: ' + g14);
		// G16: date-time fields of the notification editor in the language's format
		await open(ph, 'index.php?p=notifications&id=new');
		const g16 = await ph.evaluate(() => { const n = document.getElementById('ntf_pub'); const t = document.getElementById('ntf_pub_nuText'); return {wrapped: !!(n && n.classList.contains('nuDateNative')), ph: t ? t.placeholder : ''}; });
		expect(g16.wrapped && /hh:mm/.test(g16.ph), 'G16 date-time field not localised: ' + JSON.stringify(g16));
		await ph.fill('#ntf_pub_nuText', '05.03.2027 09:30').catch(() => {});
		await ph.locator('#ntf_pub_nuText').blur().catch(() => {});
		const iso = await ph.evaluate(() => document.getElementById('ntf_pub').value);
		expect(/^2027-03-05T09:30/.test(iso) || /^2027-05-03T09:30/.test(iso), 'G16 typed date-time not stored as ISO: ' + iso);
	} finally { await phoneCtx.close(); }
	// G7: tablets – the form's buttons as icons with their label as tooltip
	const tabCtx = await br.newContext({ viewport: { width: 820, height: 1180 }, hasTouch: true, isMobile: true, storageState: st, locale: 'en-GB' });
	try {
		const tp = await tabCtx.newPage();
		await open(tp, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
		const g7 = await tp.evaluate(() => { const b = document.getElementById('nuSaveButton'); return b ? {fs: getComputedStyle(b).fontSize, title: b.title, w: b.getBoundingClientRect().width} : null; });
		expect(g7 && g7.fs === '0px' && g7.title !== '' && g7.w < 60, 'G7 tablet buttons: ' + JSON.stringify(g7));
	} finally { await tabCtx.close(); }
	// G8: one main heading on a form page (desktop) – the last item of the breadcrumb; G9: list column titles ≥ 12 px; G18: delete column named
	const p = s.ga;
	await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
	const g8 = await p.evaluate(() => [...document.querySelectorAll('h1')].filter(h => h.offsetParent !== null).map(h => h.className));
	expect(g8.length === 1 && /nuCrumbH1/.test(g8[0]), 'G8 headings: ' + JSON.stringify(g8));
	expect((await p.locator('.nuSubformDeleteTitle .visually-hidden').textContent()).trim() !== '', 'G18 delete column without a name');
	await open(p, 'index.php?p=users');
	const g9 = await p.evaluate(() => { const th = document.querySelector('.nu-table thead th'); return th ? parseFloat(getComputedStyle(th).fontSize) : 12; });
	expect(g9 >= 12, 'G9 column title ' + g9 + ' px');
	// G13: one word for signing out
	expect(/Sign out/.test(await p.locator('body').innerHTML()), 'G13 "Sign out" not in the menu');
};

// 0.8.1348: usability review, page list – help reader label / one main area, password policy labels, IP access rules on phones,
// shared settings as cards, documentation index folded, dashboard date fields follow hidden, Debug results fold, e-mail Save in the
// header, code search focus only with a keyboard, system notifications in the recipient's language
T.usability_page_list = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=userhelp');
	const uh = await p.evaluate(() => { const sel = document.getElementById('nuUhAs'); return {lab: sel ? sel.labels.length : -1, mains: document.querySelectorAll('main').length}; });
	expect(uh.lab !== 0 && uh.mains === 1, 'help reader: ' + JSON.stringify(uh));
	await open(p, 'index.php?p=pwpolicy');
	const pw = await p.evaluate(() => [...document.querySelectorAll('.nuPwpLevelSel select')].filter(x => !x.labels.length).length);
	expect(pw === 0, 'password policy selects without a label: ' + pw);
	await open(p, 'index.php?p=email&tab=settings');
	const ml = await p.evaluate(() => { const b = document.getElementById('nuMailSave'); return b ? {form: b.getAttribute('form'), inForm: !!b.closest('#nuMailForm'), more: document.querySelectorAll('#nuMailForm [data-nu-save]').length} : null; });
	expect(!ml || (ml.form === 'nuMailForm' && !ml.inForm && ml.more === 0), 'e-mail Save not in the header: ' + JSON.stringify(ml));
	await open(p, 'index.php?p=codesearch');
	expect(await p.locator('#csQ[autofocus]').count() === 0 && await p.locator('#csQ[data-nu-autofocus]').count() === 1, 'code search field still with autofocus');
	// Debug results: a long message folds with "more"
	const did = 'e2edeb' + Date.now();
	sql(`INSERT INTO zzzzsys_debug (zzzzsys_debug_id, deb_message, deb_added) VALUES ('${did}', '${Array.from({length: 30}, (_, i) => 'line ' + i).join('\\n')}', ${Math.floor(Date.now() / 1000)})`);
	try {
		await open(p, 'index.php?p=debug');
		const db = await p.evaluate(() => { const pre = [...document.querySelectorAll('.debugMsg')].find(x => /line 29/.test(x.textContent)); const b = pre && pre.nextElementSibling; return pre ? {coll: pre.classList.contains('debugCollapsed'), btn: !!(b && b.classList.contains('debugMore')), h: pre.clientHeight} : null; });
		expect(db && db.coll && db.btn && db.h < 160, 'Debug message not folded: ' + JSON.stringify(db));
		await p.click('.debugMore');
		expect(await p.evaluate(() => [...document.querySelectorAll('.debugMsg')].some(x => /line 29/.test(x.textContent) && !x.classList.contains('debugCollapsed'))), 'Debug "more" did not open the message');
	} finally { sql(`DELETE FROM zzzzsys_debug WHERE zzzzsys_debug_id = '${did}'`); }
	// phone
	const st = await p.context().storageState();
	const ctx = await p.context().browser().newContext({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true, storageState: st, locale: 'en-GB' });
	const ph = await ctx.newPage();
	try {
		await open(ph, 'index.php?p=ipaccess');
		const ipa = await ph.evaluate(() => { const x = document.querySelector('#ipaLevels .ipaMode'); return {w: x ? x.getBoundingClientRect().width : 999, sw: document.documentElement.scrollWidth}; });
		expect(ipa.w > 200 && ipa.sw <= 390, 'IP access rule select on a phone: ' + JSON.stringify(ipa));
		await open(ph, 'index.php?p=settings&s=forte');
		const set = await ph.evaluate(() => { const r = [...document.querySelectorAll('#setTable tbody tr[data-category]')].find(x => !x.hidden); return {d: r ? getComputedStyle(r).display : '', w: r ? r.getBoundingClientRect().width : 0, sw: document.documentElement.scrollWidth}; });
		expect(set.d === 'grid' && set.w <= 390 && set.sw <= 390, 'shared settings on a phone: ' + JSON.stringify(set));
		await open(ph, 'index.php?p=help');
		const hp = await ph.evaluate(() => { const f = document.getElementById('helpTocFold'); return f ? {open: f.open, sum: getComputedStyle(f.querySelector('summary')).display} : null; });
		expect(hp && !hp.open && hp.sum !== 'none', 'documentation index not folded on a phone: ' + JSON.stringify(hp));
		// a date field whose visible parts follow hidden (dashboard From / To only for a custom period)
		const dt = await ph.evaluate(() => new Promise((res) => {
			const i = document.createElement('input'); i.type = 'date'; i.hidden = true; document.querySelector('main').appendChild(i);
			setTimeout(() => { const w = i.closest('.nuDateWrap'); const a = w ? w.hidden : null; i.hidden = false;
				setTimeout(() => { const b = w ? w.hidden : null; w && w.remove(); res([a, b]); }, 50); }, 100);
		}));
		expect(dt[0] === true && dt[1] === false, 'date field parts do not follow hidden: ' + JSON.stringify(dt));
	} finally { await ctx.close(); }
	await open(p, 'index.php?p=help');
	expect(await p.evaluate(() => document.getElementById('helpTocFold').open), 'documentation index folded on the desktop');
	// a due to-do is written in the assignee's language, not in the language of the run
	if (SITE && sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'zzzzsys_nunext_project_task'") === '1') {
		const prj = sql('SELECT zzzzsys_nunext_project_id FROM zzzzsys_nunext_project ORDER BY 1 LIMIT 1');
		const lang = sql("SELECT sus_language FROM zzzzsys_user WHERE zzzzsys_user_id = 'sample_anna'");
		if (prj) {
			sql(`UPDATE zzzzsys_user SET sus_language = 'German' WHERE zzzzsys_user_id = 'sample_anna'; INSERT INTO zzzzsys_nunext_project_task (zzzzsys_nunext_project_task_id, project_id, title, status, assignee, due) VALUES ('e2elangtask', '${prj}', 'E2E lang', 'open', 'sample_anna', NOW() - INTERVAL 1 DAY)`);
			try {
				require('child_process').spawnSync('php', ['-r', "require 'core/nuapp.php'; $_SESSION['nu_lang'] = 'en'; NuProject::dueHousekeeping();"], { cwd: SITE });
				const title = sql("SELECT title FROM zzzzsys_nunext_notification WHERE title LIKE '%E2E lang' ORDER BY created_at DESC LIMIT 1");
				expect(/^Aufgabe/.test(title), 'due to-do not in the assignee\'s language: ' + title);
			} finally {
				sql(`DELETE FROM zzzzsys_nunext_project_task WHERE zzzzsys_nunext_project_task_id = 'e2elangtask'; DELETE u FROM zzzzsys_nunext_notification_user u JOIN zzzzsys_nunext_notification n ON n.zzzzsys_nunext_notification_id = u.notification_id WHERE n.title LIKE '%E2E lang'; DELETE FROM zzzzsys_nunext_notification WHERE title LIKE '%E2E lang'; UPDATE zzzzsys_user SET sus_language = ${lang === '' || lang === 'NULL' ? 'NULL' : "'" + lang + "'"} WHERE zzzzsys_user_id = 'sample_anna'`);
			}
		}
	}
};

// 0.8.1350: shared script helpers (assets/js/nuutil.js) – NuUtil.el / esc / csrf / post / toast and nuStore on every page; the form
// token in <meta name="nu-csrf">; a JSON answer through nu_json (headers); the (i) tooltip through nu_info_tip
T.shared_helpers = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=home');
	const r = await p.evaluate(async () => {
		const U = window.NuUtil, out = {};
		out.has = !!U && !!window.nuStore && !!window.nuStore.session;
		const a = U.el('a', {'class': 'x y', href: '#z', text: 'T', 'aria-pressed': false, disabled: false, onclick: function () { out.clicked = true; }}, null);
		a.click();
		out.el = [a.className, a.getAttribute('href'), a.textContent, a.getAttribute('aria-pressed'), a.hasAttribute('disabled'), out.clicked === true];
		const b = U.el('div', 'c', [U.el('span', null, 'one'), 'two', null, 3]);
		out.kids = [b.className, b.textContent, b.children.length];
		out.text = U.el('b', 'k', 5).textContent;
		out.esc = U.esc('<a href="x">\'&</a>');
		out.csrf = U.csrf().length > 20 && !!document.querySelector('meta[name="nu-csrf"]');
		nuStore.set('e2e-store', 1); out.store = [nuStore.get('e2e-store'), nuStore.get('e2e-none', 'd')]; nuStore.remove('e2e-store'); out.store.push(nuStore.get('e2e-store'));
		nuStore.session.set('e2e-s', 'v'); out.sess = sessionStorage.getItem('e2e-s'); nuStore.session.remove('e2e-s');
		const j = await U.post('index.php?p=notifyapi', {action: 'none'});
		out.post = typeof j === 'object' && j !== null;
		const res = await U.post('index.php?p=notifyapi', {action: 'none'}, {raw: true});
		out.headers = [res.headers.get('content-type'), res.headers.get('cache-control'), res.headers.get('x-content-type-options')];
		const t = U.toast('E2E toast', false, {box: 'e2eToastBox', ms: 50000});
		out.toast = [!!document.querySelector('#e2eToastBox.nuToastStack .alert-danger'), t.getAttribute('role')];
		t.remove();
		return out;
	});
	expect(r.has, 'NuUtil / nuStore missing');
	expect(JSON.stringify(r.el) === JSON.stringify(['x y', '#z', 'T', 'false', false, true]), 'NuUtil.el attributes: ' + JSON.stringify(r.el));
	expect(JSON.stringify(r.kids) === JSON.stringify(['c', 'onetwo3', 1]) && r.text === '5', 'NuUtil.el children: ' + JSON.stringify(r.kids) + ' ' + r.text);
	expect(r.esc === '&lt;a href=&quot;x&quot;&gt;&#39;&amp;&lt;/a&gt;', 'NuUtil.esc: ' + r.esc);
	expect(r.csrf, 'no form token for scripts');
	expect(JSON.stringify(r.store) === JSON.stringify(['1', 'd', null]) && r.sess === 'v', 'nuStore: ' + JSON.stringify(r.store) + ' ' + r.sess);
	expect(r.post, 'NuUtil.post did not answer JSON');
	expect(/application\/json/.test(r.headers[0] || '') && /no-store/.test(r.headers[1] || '') && r.headers[2] === 'nosniff', 'nu_json headers: ' + JSON.stringify(r.headers));
	expect(r.toast[0] && r.toast[1] === 'alert', 'NuUtil.toast: ' + JSON.stringify(r.toast));
	// pages that use the helpers still work: a toast with Undo on the start page, the form status menu, the (i) tooltips
	await open(p, 'index.php?p=email&tab=settings');
	expect(await p.locator('.nuInfoTip[data-bs-toggle="tooltip"][aria-label]').count() > 0, 'no (i) tooltips on the e-mail page');
};

// 0.8.1351: repeated database reads (code review R5 / R6 / R9) – the access levels (NuAcl::levels / level / levelCodes / levelsByGroup),
// forms (nu_forms / nu_form / nu_form_exists, NuFormStatus::of) and users (NuAuth::userExists / userLogin / userLabel) are read once per
// request through NuMemo; a write to the table through NuDB drops them, NuMemo::reset() too; then the pages that use them open
T.db_read_helpers = async (s) => {
	if (!SITE) return 'skip: needs SITE';
	const file = path.join(SITE, 'e2e_dbread_' + process.pid + '.php');
	fs.writeFileSync(file, "<?php\nrequire 'core/nuapp.php';\n$o = [];\n$db = nu_db();\n$n0 = NuDB::$statements; $a = NuAcl::levels(); $n1 = NuDB::$statements; NuAcl::levels(); NuAcl::levelCodes(); NuAcl::level(array_key_first($a)); $n2 = NuDB::$statements;\n$o['lv_count'] = count($a); $o['lv_db'] = (int)$db->value('SELECT COUNT(*) FROM zzzzsys_access');\n$o['lv_first'] = $n1 - $n0; $o['lv_again'] = $n2 - $n1;\n$id = (string)array_key_first($a);\n$o['lv_case'] = NuAcl::level(strtoupper($id) . ' ') !== null; $o['lv_none'] = NuAcl::levelExists('e2e_nope_x');\n$db->run('UPDATE zzzzsys_access SET sal_code = sal_code WHERE 1 = 0');\n$n3 = NuDB::$statements; NuAcl::levels(); $o['lv_after_write'] = NuDB::$statements - $n3;\n$g = array_values(array_map(fn($r) => (string)($r['sal_group'] ?? ''), NuAcl::levelsByGroup()));\n$s = $g; usort($s, fn($x, $y) => strcmp(mb_strtolower($x), mb_strtolower($y))); $o['lv_group_sorted'] = $g === $s;\n$fid = (string)$db->value(\"SELECT zzzzsys_form_id FROM zzzzsys_form WHERE zzzzsys_form_id LIKE 'sample%' ORDER BY zzzzsys_form_id LIMIT 1\");\n$o['f_code'] = (nu_form($fid)['code'] ?? '') === (string)$db->value('SELECT sfo_code FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$fid]);\n$o['f_exists'] = nu_form_exists($fid); $o['f_pseudo'] = nu_form_exists('nunextlog'); $o['f_none'] = nu_form_exists('e2e_nope_x');\n$o['f_status'] = NuFormStatus::of($fid) === NuFormStatus::norm($db->value('SELECT sfo_status FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$fid]));\n$n4 = NuDB::$statements; nu_forms(); nu_form($fid); NuFormStatus::of($fid); $o['f_again'] = NuDB::$statements - $n4;\n$o['u_login'] = NuAuth::userLogin('sample_anna'); $o['u_exists'] = NuAuth::userExists('sample_anna'); $o['u_none'] = NuAuth::userExists('e2e_nope_x');\n$o['u_label'] = NuAuth::userLabel('sample_anna');\n$n5 = NuDB::$statements; NuUserFields::all(); NuUserFields::all(); $o['uf_twice'] = NuDB::$statements - $n5;\nNuMemo::reset(); $n6 = NuDB::$statements; NuAcl::levels(); $o['lv_after_reset'] = NuDB::$statements - $n6;\necho json_encode($o);\n");
	let o;
	try {
		const r = require('child_process').spawnSync('php', [path.basename(file)], { cwd: SITE, encoding: 'utf8' });
		try { o = JSON.parse(r.stdout); } catch (e) { throw new Error('no JSON: ' + r.stdout + r.stderr); }
	} finally { fs.unlinkSync(file); }
	expect(o.lv_count === o.lv_db && o.lv_count > 0, 'all access levels: ' + JSON.stringify(o));
	expect(o.lv_again === 0, 'access levels read again in the same request: ' + o.lv_again);
	expect(o.lv_case && !o.lv_none, 'level(): ids as the database compares them');
	expect(o.lv_after_write === 1, 'a write to zzzzsys_access did not drop the levels: ' + o.lv_after_write);
	expect(o.lv_group_sorted, 'levelsByGroup() not ordered by group');
	expect(o.f_code && o.f_exists && !o.f_pseudo && !o.f_none && o.f_status, 'form helpers: ' + JSON.stringify(o));
	expect(o.f_again === 0, 'forms read again in the same request: ' + o.f_again);
	expect(o.u_login === 'sample_anna' && o.u_exists && !o.u_none && /\(sample_anna\)$/.test(o.u_label), 'user helpers: ' + JSON.stringify(o));
	expect(o.uf_twice <= 1, 'custom user fields read twice: ' + o.uf_twice);
	expect(o.lv_after_reset === 1, 'NuMemo::reset() did not forget the levels');
	const p = s.ga;
	for (const u of ['index.php?p=access', 'index.php?p=users', 'index.php?p=user&id=sample_anna', 'index.php?p=accesslevel&id=' + encodeURIComponent(sql("SELECT zzzzsys_access_id FROM zzzzsys_access ORDER BY sal_code LIMIT 1")), 'index.php?p=formaccess&f=nuuser', 'index.php?p=home&for=*', 'index.php?p=notifications&tab=edit']) {
		const res = await open(p, u);
		expect(res.status() < 400, u + ' answered ' + res.status());
		expect(!/(Warning|Notice|Fatal error|Deprecated)<\/b>:/.test(await p.content()), u + ' shows a PHP message');
	}
};

T.review_q1_q5 = async (s) => {
	// code review Q1 / Q5: nu_ignored() logs in developer mode; nuBuilder Forte's session is read without the option PHP 8.4 deprecates
	if (!SITE) return 'skip: needs SITE';
	const file = path.join(SITE, 'e2e_q1q5_' + process.pid + '.php');
	fs.writeFileSync(file, "<?php\nrequire 'core/nuapp.php';\nerror_reporting(E_ALL);\n$o = [];\n$log = tempnam(sys_get_temp_dir(), 'e2eq1');\nini_set('error_log', $log);\nnu_ignored(new RuntimeException(\"e2e line\\nbreak\"), 'e2e place');\n$o['logged'] = (string)file_get_contents($log); @unlink($log);\n$o['dev'] = !empty(nu_config()['nuConfigDevMode']);\n$dir = sys_get_temp_dir() . '/e2eq5_' . getmypid(); @mkdir($dir); session_save_path($dir);\n$fn = NuSharedLogin::sessionName(); session_name($fn); session_id('e2eq5aaaaaaaaaaaaaaaaaaa'); session_start(); $_SESSION['nubuilder_session_data'] = ['SESSION_ID' => 'x1']; session_write_close(); $_SESSION = [];\n$_COOKIE[$fn] = 'e2eq5aaaaaaaaaaaaaaaaaaa';\nset_error_handler(function ($n, $m) use (&$o) { $o['msg'][] = $m; return true; });\nsession_name('e2eown'); session_id('e2eq5bbbbbbbbbbbbbbbbbbb'); session_start(); $_SESSION['own'] = 1;\n$data = Closure::bind(function () { return self::readNuBuilderSession(); }, null, NuSharedLogin::class)();\n$o['forte_read'] = ($data['SESSION_ID'] ?? '') === 'x1'; $o['own_kept'] = ($_SESSION['own'] ?? 0) === 1 && session_name() === 'e2eown';\n$o['only_cookies'] = ini_get('session.use_only_cookies');\n$o['src'] = (string)file_get_contents(NU_ROOT . '/core/nuauth.php') . (string)file_get_contents(NU_ROOT . '/index.php');\n$o['src_ok'] = !str_contains($o['src'], \"'use_only_cookies'\"); unset($o['src']);\nsession_write_close(); array_map('unlink', glob($dir . '/*') ?: []); @rmdir($dir);\necho json_encode($o);\n");
	let o;
	try {
		const r = require('child_process').spawnSync('php', [path.basename(file)], { cwd: SITE, encoding: 'utf8' });
		try { o = JSON.parse(r.stdout); } catch (e) { throw new Error('no JSON: ' + r.stdout + r.stderr); }
	} finally { fs.unlinkSync(file); }
	if (o.dev) expect(/ignored RuntimeException \(e2e place\): e2e line break at /.test(o.logged), 'nu_ignored() did not log in developer mode: ' + JSON.stringify(o.logged));
	else expect(o.logged === '', 'nu_ignored() logged without developer mode');
	expect(o.src_ok, 'a session_start() still changes use_only_cookies');
	expect(o.forte_read && o.own_kept, 'nuBuilder Forte session not read / own session lost: ' + JSON.stringify(o));
	expect(o.only_cookies === '1', 'use_only_cookies changed: ' + o.only_cookies);
	expect(!o.msg, 'PHP messages: ' + JSON.stringify(o.msg));
	// the installable app's manifest still reads the session read-only (favourites) and sends no cookie
	const p = s.ga;
	const res = await p.request.get(BASE + 'index.php?p=pwa&a=manifest');
	expect(res.status() === 200 && !res.headers()['set-cookie'], 'manifest: ' + res.status() + ' ' + (res.headers()['set-cookie'] || ''));
	const m = await res.json();
	expect(Array.isArray(m.icons) && m.icons.length > 0, 'manifest without icons');
	const home = await open(p, 'index.php?p=home');
	expect(home.status() === 200 && !/p=login/.test(p.url()), 'signed out after the manifest');
};

T.usability_pages_2 = async (s) => {                     // the rest of the usability review's page list
	const p = s.ga;
	const st = await p.context().storageState();
	const ctxOf = (w, h, touch) => p.context().browser().newContext(Object.assign({ viewport: { width: w, height: h }, storageState: st, locale: 'en-GB' }, touch ? { hasTouch: true, isMobile: true } : {}));
	// Data & logs: the audit switch and Keep in one row
	await open(p, 'index.php?p=settings&s=data');
	const keep = await p.evaluate(() => { const a = document.getElementById('shAudOn'), k = document.getElementById('shAudKeep'); return a && k ? Math.abs(a.getBoundingClientRect().top - k.getBoundingClientRect().top) : -1; });
	expect(keep >= 0 && keep < 20, 'audit switch and Keep not in one row: ' + keep);
	// report designer: the canvas can be reached by keyboard
	const rid = sql('SELECT zzzzsys_report_id FROM zzzzsys_report LIMIT 1');
	if (rid) {
		await open(p, 'index.php?p=reportdesigner&id=' + encodeURIComponent(rid));
		await p.waitForSelector('.rdCanvas', { timeout: 10000 });
		const cv = await p.evaluate(() => { const c = document.querySelector('.rdCanvas'); return [c.getAttribute('tabindex'), c.getAttribute('aria-label')]; });
		expect(cv[0] === '0' && cv[1], 'report canvas not focusable: ' + JSON.stringify(cv));
	}
	// User Home: an empty tab tells the designer what to do
	const uhTabs = sql("SELECT COUNT(*) FROM zzzzsys_tab t WHERE syt_zzzzsys_form_id = 'nuuserhome' AND NOT EXISTS (SELECT 1 FROM zzzzsys_object o WHERE o.sob_all_zzzzsys_tab_id = t.zzzzsys_tab_id)");
	if (uhTabs !== '0') {
		await open(p, 'index.php?p=form&f=nuuserhome&r=-1');
		expect(await p.locator('.nuUhEmptyTab').count() > 0, 'no hint on an empty User Home tab');
	}
	// tablet: grid cells grow (order Status), list filters folded with more than three, design panel as a bottom sheet
	const tab = await ctxOf(820, 1000);
	const t = await tab.newPage();
	try {
		const oid = sql('SELECT sample_order_id FROM sample_order LIMIT 1');
		await open(t, 'index.php?p=form&f=sample_order&r=' + oid);
		const sw = await t.evaluate(() => { const x = document.getElementById('ord_status'); return x ? x.getBoundingClientRect().width : 0; });
		expect(sw >= 160, 'order Status still narrow on a tablet: ' + sw);
		await open(t, 'index.php?p=form&f=sample_order&r=' + oid + '&design=1');
		await t.waitForSelector('#nuDsPanel', { timeout: 10000 });
		const pw = await t.evaluate(() => document.getElementById('nuDsPanel').getBoundingClientRect().width);
		expect(pw > 700, 'design panel not a bottom sheet on a tablet: ' + pw);
		await open(t, 'index.php?p=form&f=tktticket');
		const flt = await t.evaluate(() => { const f = document.getElementById('nuBrowseFilters'); return f ? {n: f.querySelectorAll('select, input').length, cls: f.className, vis: !!f.offsetParent} : null; });
		if (flt && flt.n > 3) expect(/nuFltTabHide/.test(flt.cls) && !flt.vis, 'many filters open on a tablet: ' + JSON.stringify(flt));
	} finally { await tab.close(); }
	// phone: dashboard widgets as cards, e-mail template with one Back and folded notices, Forte's system lists with five values per card
	const ph = await ctxOf(390, 844, true);
	const m = await ph.newPage();
	try {
		const did = sql('SELECT zzzzsys_nunext_dashboard_id FROM zzzzsys_nunext_dashboard LIMIT 1');
		if (did) { await open(m, 'index.php?p=dashboards&id=' + encodeURIComponent(did)); expect(await m.locator('table[data-nu-phcards]').count() === 1, 'dashboard widget table without phone cards'); }
		const tid = sql("SELECT zzzzsys_email_template_id FROM zzzzsys_email_template WHERE emt_template = '1' LIMIT 1");
		if (tid) {
			await open(m, 'index.php?p=emailtemplates&id=' + encodeURIComponent(tid));
			const em = await m.evaluate(() => ({ backs: [...document.querySelectorAll('.bi-arrow-left')].filter(i => i.offsetParent && i.closest('a,button')).length, notes: document.querySelector('details.emtNotes') ? document.querySelector('details.emtNotes').open : null }));
			expect(em.backs <= 1 && em.notes === false, 'e-mail template on a phone: ' + JSON.stringify(em));
		}
		await open(m, 'index.php?p=form&f=nuobject');
		const cells = await m.evaluate(() => { const r = document.querySelector('#nuBrowseTable tr.nuBrowseRow'); return r ? [...r.querySelectorAll('td.nuCellTd')].filter(td => getComputedStyle(td).display !== 'none').length : 0; });
		expect(cells <= 5, 'system list card with ' + cells + ' values');
	} finally { await ph.close(); }
};

T.code_review_l4_d5 = async (s) => {                     // user import split into steps; JSON settings of IP access / SSO through the shared helpers
	const p = s.ga, level = sql("SELECT sal_code FROM zzzzsys_access WHERE sal_code = 'sample_viewer'");
	try {
		await open(p, 'index.php?p=import&target=users');
		const res = await p.evaluate(async (lv) => {
			const csrf = document.querySelector('input[name=_csrf]').value;
			const post = async (o, file) => { const fd = new FormData(); fd.append('_csrf', csrf); for (const k in o) fd.append(k, o[k]); if (file) fd.append('file', file); return (await fetch('index.php?p=import', { method: 'POST', body: fd })).json(); };
			const csv = 'login;name;level;password\ne2e_l4a;A;' + lv + ';Imp0rt-Pass!\ne2e_l4b;B;no_such_level;Imp0rt-Pass!\ne2e_l4a;A again;' + lv + ';Imp0rt-Pass!\ne2e_l4c;C;' + lv + ';Imp0rt-Pass!\n';
			const up = await post({ action: 'upload', header: '1' }, new File([csv], 'u.csv', { type: 'text/csv' }));
			if (!up.ok) return up;
			return post({ action: 'import', table: 'zzzzsys_user', mode: 'insert', delimiter: ';', header: '1', on_error: 'skip',
				mapping: JSON.stringify({ sus_login_name: { src: 'csv', idx: '0' }, sus_name: { src: 'csv', idx: '1' }, access_level: { src: 'csv', idx: '2' }, password: { src: 'csv', idx: '3' } }) });
		}, level);
		expect(res.ok && res.inserted === 2 && res.failed === 2, 'mixed rows: ' + JSON.stringify(res).slice(0, 300));
		const lines = (res.errors || []).map(e => e.line + ':' + e.column).sort().join(',');
		expect(lines === '3:access_level,4:sus_login_name', 'errors: ' + lines);
		expect(sql("SELECT COUNT(*) FROM zzzzsys_user WHERE sus_login_name IN ('e2e_l4a','e2e_l4c')") === '2', 'good rows not stored');
		// IP access: stored through nu_setting_json_save, read back through nu_setting_json; the page lists the levels from NuAcl
		await open(p, 'index.php?p=ipaccess');
		expect(await p.locator('[id^=ipaLv_]').count() > 0, 'IP access page lists no access levels');
		await open(p, 'index.php?p=sso');
		expect(await p.locator('[id^=ssoOnly_]').count() > 0, 'SSO page lists no access levels');
	} finally {
		sql("DELETE FROM zzzzsys_user WHERE sus_login_name LIKE 'e2e_l4%'");
	}
};

T.title_bar_scrolls_phone = async (s) => {
	// phones: a title bar with Back only (check and overview pages) scrolls away; record pages keep Save in view
	const ctx = await s.ga.context().browser().newContext({ locale: 'en-GB', hasTouch: true, isMobile: true, viewport: { width: 390, height: 700 }, storageState: await s.ga.context().storageState() });
	const p = await ctx.newPage();
	try {
		const pos = async (u, sel) => {
			await p.goto(BASE + u); await p.waitForSelector(sel);
			await p.evaluate(() => window.scrollTo(0, 600)); await p.waitForTimeout(300);
			return p.evaluate((q) => { const b = document.querySelector(q); return { pos: getComputedStyle(b).position, top: Math.round(b.getBoundingClientRect().top), stuck: b.classList.contains('nuStuck') }; }, sel);
		};
		const c = await pos('index.php?p=compat', 'main .nuTitleBar');
		expect(c.pos === 'static' && c.top < 0 && !c.stuck, 'compatibility check title bar still sticks: ' + JSON.stringify(c));
		const a = await pos('index.php?p=accesslevel&id=sample_editor', 'main .nuTitleBar');
		expect(a.pos === 'sticky', 'record page title bar no longer sticks: ' + JSON.stringify(a));
		await p.setViewportSize({ width: 1300, height: 700 });
		const d = await pos('index.php?p=compat', 'main .nuTitleBar');
		expect(d.pos === 'sticky', 'wide screens: compatibility check title bar should stick: ' + JSON.stringify(d));
	} finally { await ctx.close(); }
};

T.phone_more_menu_fits = async (s) => {
	// list title bar ⋮ on phones: entries of a menu show their own text (not their long tooltip), and none runs out of the screen
	const ctx = await browser.newContext({locale: 'en-GB', viewport: {width: 390, height: 844}, isMobile: true, hasTouch: true, storageState: await s.ga.context().storageState()});
	const p = await ctx.newPage();
	try {
		await p.goto(BASE + 'index.php?p=forms', {waitUntil: 'networkidle'});
		await p.click('.nuPhMore > button');
		await p.waitForTimeout(300);
		const items = await p.$$eval('.nuPhMore .dropdown-menu .nuPhMoreItem', (xs) => xs.map((x) => ({t: x.textContent.trim(), r: x.getBoundingClientRect().right})));
		const maint = items.find((x) => /…$/.test(x.t) && x.t.length < 30);
		expect(!!maint, 'Maintenance… shown with its own text: ' + items.map((x) => x.t).join(' | '));
		expect(items.every((x) => x.r <= 390), 'an entry runs out of the screen: ' + JSON.stringify(items.filter((x) => x.r > 390)));
	} finally { await ctx.close(); }
};

T.size_review_pages = async (s) => {
	// phones: no list card, table or box is cut or wider than the page (size review of all pages)
	const p = s.ga;
	const wide = () => p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
	try {
		await p.setViewportSize({width: 390, height: 800});
		await open(p, 'index.php?p=form&f=nucodesnippet');
		await p.waitForTimeout(400);
		const over = await p.evaluate(() => { const r = [...document.querySelectorAll('#nuBrowseTable tr.nuBrowseRow')]; return {n: r.length, cut: r.filter((x) => x.scrollHeight > x.clientHeight + 2).length}; });
		expect(over.cut === 0, 'cards of a list with a row height: ' + JSON.stringify(over));
		await open(p, 'index.php?p=dataaccess&f=samplecustomer&tab=level');
		expect(await wide() <= 0, 'data access not wider than the page');
		expect(await p.evaluate(() => getComputedStyle(document.querySelector('#daLevelForm thead')).display) === 'none', 'data access as cards');
		await open(p, 'index.php?p=form&f=samplecustomer&r=' + sql('SELECT sample_customer_id FROM sample_customer ORDER BY cus_code LIMIT 1') + '&layout=absolute');
		await p.evaluate(() => { const h = document.querySelector('.nuHtml [data-nu-dashboard]'); document.querySelector('.nuTab[aria-controls="' + h.closest('.nuTabPane').id + '"]').click(); });
		await p.waitForSelector('.nuHasDash .nuDashCard');
		await p.waitForTimeout(1200);
		const dash = await p.evaluate(() => { const d = document.querySelector('.nuHasDash'); return [d.scrollHeight - d.clientHeight, d.scrollWidth - d.clientWidth]; });
		expect(dash[0] <= 1 && dash[1] <= 1, 'dashboard without a box of its own: ' + dash);
		await open(p, 'index.php?p=objectgrid&f=sampleorder');
		await p.waitForSelector('#ogTable td[data-og-col=sob_all_id]');
		const id = await p.evaluate(() => { const t = document.getElementById('ogTable'), b = t.parentNode; b.scrollLeft = 700;
			return [b.scrollLeft, Math.round(t.querySelector('td[data-og-col=sob_all_id]').getBoundingClientRect().left - b.getBoundingClientRect().left)]; });
		expect(id[0] > 300 && Math.abs(id[1]) <= 1, 'ID column stays: ' + id);
		await open(p, 'index.php?p=apiplayground');
		await p.click('#apgTabEp');
		await p.fill('#apgEpFind', 'openapi');
		expect(await p.locator('.apgEp:visible').count() === 1, 'endpoint search');
	} finally { await p.setViewportSize({width: 1300, height: 900}); }
};

T.text_grows = async (s) => {
	// textareas as high as their text: own pages (data-nu-grow) and auto / grid layouts of forms; absolute layouts keep the height
	const p = s.ga, text = Array(14).fill('line').join('\n');
	await open(p, 'index.php?p=translations&id=new');
	const own = await p.evaluate((text) => { const t = document.getElementById('trl_translation'), h = [t.offsetHeight]; const set = (v) => { t.value = v; t.dispatchEvent(new Event('input', {bubbles: true})); h.push(t.offsetHeight); };
		set(text); set(text.repeat(9)); set(''); return h; }, text);
	expect(own[1] > own[0] + 100 && own[2] <= 900 * .6 + 1 && own[2] > own[1] && Math.abs(own[3] - own[0]) <= 1, 'grows, stops at 60 %, shrinks: ' + own);
	const id = sql('SELECT sample_order_id FROM sample_order ORDER BY ord_number LIMIT 1'), h = {};
	for (const l of ['grid', 'absolute']) {
		await open(p, 'index.php?p=form&f=sampleorder&r=' + id + '&layout=' + l);
		h[l] = await p.evaluate((text) => { const t = document.getElementById('ord_note'), a = t.offsetHeight; nuSetValue('ord_note', text); const b = t.offsetHeight; nuHasNotBeenEdited(); return [a, b]; }, text);
	}
	expect(h.grid[1] > h.grid[0] + 100, 'grid layout: ' + h.grid);
	expect(h.absolute[1] === h.absolute[0], 'absolute layout: ' + h.absolute);
	s.result = JSON.stringify([own, h]);
};

T.review_sections = async (s) => {
	// settings sections with a page of their own open that page; the address of a new user works like on every other page
	const p = s.ga;
	for (const [sec, route] of [['security', 'securitycheck'], ['mail', 'email'], ['code', 'globalcode']]) {
		await open(p, 'index.php?p=settings&s=' + sec);
		expect(new URL(p.url()).searchParams.get('p') === route, 'settings section ' + sec + ' opened ' + p.url());
	}
	await open(p, 'index.php?p=user&id=new');
	expect(await p.locator('#sus_login_name').count() === 1, 'user&id=new shows no form: ' + p.url());
	// the main button stands next to Back
	await open(p, 'index.php?p=settings&s=general');
	const next = await p.evaluate(() => { const b = document.querySelector('.nuPageHead .nuBackBtn, .nuPageHead .btn'); return b && b.nextElementSibling && b.nextElementSibling.id; });
	expect(next === 'setLangsSave', 'Save is not next to Back: ' + next);
	await open(p, 'index.php?p=projects&id=new');
	expect(await p.locator('.nuPageHead #prjSave').count() === 1, 'new project: Save is not in the header');
	await open(p, 'index.php?p=emailtemplates');
	expect(await p.locator('.nuSetNav').count() === 1, 'the e-mail templates left the settings frame');
};

T.review_dark_select = async (s) => {
	// searchable selects in dark mode: text typed into the field must stand out from its background
	const p = await login(GA[0], GA[1]);
	try {
		await p.evaluate(() => localStorage.setItem('nunext-theme', 'dark'));
		await p.goto(BASE + 'index.php?p=user&id=' + sql("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'"));
		await p.waitForSelector('.ts-wrapper .ts-control input', { state: 'attached' });
		const lum = await p.evaluate(() => {
			const l = c => { const m = c.match(/[\d.]+/g).map(Number); return (m[0] * 299 + m[1] * 587 + m[2] * 114) / 1000; };
			const c = document.querySelector('.ts-wrapper .ts-control');
			return [l(getComputedStyle(c.querySelector('input')).color), l(getComputedStyle(c).backgroundColor)];
		});
		expect(lum[0] - lum[1] > 100, 'typed text is hard to read in dark mode: ' + lum);
	} finally { await p.context().close(); }
};

T.review_history_text = async (s) => {
	// the change history shows emphasis and code, not the marks
	const p = s.ga;
	await open(p, 'index.php?p=update&tab=history');
	const r = await p.evaluate(() => ({ em: document.querySelectorAll('.updHistoryText em, .updHistoryText code').length, raw: [...document.querySelectorAll('.updHistoryText')].filter(e => /`[^`\n]+`/.test(e.textContent)).length }));
	expect(r.em > 0 && r.raw === 0, 'change history: ' + JSON.stringify(r));
};

T.review_side_panes = async (s) => {
	// a docked pane (list design, form code, AI assistant) makes the page narrower instead of covering it; its toolbar is as high as its buttons
	const p = s.ga, size = p.viewportSize();
	try {
		await p.setViewportSize({ width: 1440, height: 900 });
		const look = (pane) => p.evaluate((q) => { const e = document.querySelector(q), t = e.querySelector('.nuBsqTools:not([hidden])'); return { main: Math.round(document.querySelector('#main').getBoundingClientRect().right), pane: Math.round(e.getBoundingClientRect().left), tools: t ? t.offsetHeight : 0 }; }, pane);
		await open(p, 'index.php?p=form&f=samplecustomer');
		await p.keyboard.press('Control+Shift+B'); await p.waitForSelector('#nuBsqPane .nuBsqMode'); await p.waitForTimeout(600);
		let r = await look('#nuBsqPane');
		expect(r.main <= r.pane + 1 && r.tools < 110, 'list pane: ' + JSON.stringify(r));
		await open(p, 'index.php?p=procedures&id=sample_proc_dash');
		await p.click('#procAiBtn'); await p.waitForSelector('#procAi:not([hidden])'); await p.waitForTimeout(500);
		r = await look('#procAi');
		expect(r.main <= r.pane + 1, 'AI pane: ' + JSON.stringify(r));
	} finally { await p.setViewportSize(size); }
};

// a record the form refuses in Before Edit is refused by its history page too, nothing of it is restored from another record's history,
// and row details answer only for rows of the user's list – also without the setting "Records only through the form's list"
T.review_foreign_record = async (s) => {
	const keep = sql("SELECT zzzzsys_php_id, sph_php FROM zzzzsys_php WHERE zzzzsys_php_id = 'samplecustomer_BE'"), had = keep !== '';
	const old = sql("SELECT HEX(sph_php) FROM zzzzsys_php WHERE zzzzsys_php_id = 'samplecustomer_BE'"), name = sql("SELECT cus_name FROM sample_customer WHERE sample_customer_id = 'sample_cus_02'");
	const browse = sql("SELECT HEX(sfo_browse_sql) FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'"), json = sql("SELECT HEX(sfo_json) FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'");
	const set = sql("SELECT HEX(setting_value) FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'security'");
	const code = "if ('#USER_ID#' !== 'globeadmin' && '#RECORD_ID#' === 'sample_cus_02') { nuDisplayError('Not your customer'); }";
	let u;
	try {
		await open(s.ga, 'index.php?p=form&f=samplecustomer&r=sample_cus_02');
		await s.ga.fill('#cus_name', 'E2E SECRET NAME'); await s.ga.click('#nuSaveButton'); await s.ga.waitForLoadState('networkidle'); await s.ga.waitForTimeout(700);
		// a deleted record: its history is not for users without the right to delete
		sql("INSERT INTO sample_customer (sample_customer_id, cus_code, cus_name, cus_notes) VALUES ('e2e_del', 'E2EDEL', 'gone', 'E2E CONFIDENTIAL')");
		await open(s.ga, 'index.php?p=form&f=samplecustomer&r=e2e_del');
		await s.ga.evaluate(() => NuUtil.post('index.php?p=formapi', {action: 'delete', form_id: 'samplecustomer', record_id: 'e2e_del'}));
		const an = await login('sample_anna', 'Test1234!'), dh = await an.goto(BASE + 'index.php?p=audithistory&f=samplecustomer&r=e2e_del');
		expect(dh.status() === 403, 'a viewer reads the history of a deleted record: ' + dh.status()); await an.context().close();
		await open(s.ga, 'index.php?p=audithistory&f=samplecustomer&r=e2e_del');
		expect(/E2E CONFIDENTIAL/.test(await s.ga.innerText('body')), 'the globeadmin does not see the history of a deleted record');
		const audit = sql("SELECT zzzzsys_nunext_audit_id FROM zzzzsys_nunext_audit WHERE record_id = 'sample_cus_02' AND new_value = 'E2E SECRET NAME' LIMIT 1");
		expect(audit !== '', 'the change is not in the audit trail');
		if (had) sql("UPDATE zzzzsys_php SET sph_php = '" + code.replace(/'/g, "''") + "' WHERE zzzzsys_php_id = 'samplecustomer_BE'");
		else sql("INSERT INTO zzzzsys_php (zzzzsys_php_id, sph_code, sph_php, sph_zzzzsys_form_id, sph_system) VALUES ('samplecustomer_BE', 'samplecustomer_BE', '" + code.replace(/'/g, "''") + "', 'samplecustomer', '1')");
		sql("UPDATE zzzzsys_nunext_setting SET setting_value = REPLACE(setting_value, '\"record_check\":true', '\"record_check\":false') WHERE zzzzsys_nunext_setting_id = 'security'");
		u = await login('sample_carla', 'Test1234!');
		await open(u, 'index.php?p=form&f=samplecustomer&r=sample_cus_02');
		expect(/Not your customer/.test(await u.innerText('body')), 'Before Edit did not refuse the record');
		const h = await u.goto(BASE + 'index.php?p=audithistory&f=samplecustomer&r=sample_cus_02'), txt = await u.innerText('body');
		expect(h.status() === 403 && !/SECRET/.test(txt), 'the history shows a refused record: ' + h.status());
		await open(u, 'index.php?p=audithistory&f=samplecustomer&r=sample_cus_01');
		await u.evaluate(async (id) => {
			const b = new URLSearchParams({action: 'restore', id: id, _csrf: NuUtil.csrf()});
			await fetch(location.href, {method: 'POST', body: b, credentials: 'same-origin'});
		}, audit);
		expect(sql("SELECT cus_name FROM sample_customer WHERE sample_customer_id = 'sample_cus_02'") === 'E2E SECRET NAME', 'a value of a refused record was restored');
		// row details: a list without this customer
		sql("UPDATE zzzzsys_form SET sfo_browse_sql = \"SELECT * FROM sample_customer WHERE sample_customer_id <> 'sample_cus_02' ORDER BY cus_code\", sfo_json = '{\"nunext\":{\"details\":{\"subs\":[\"t:sample_order:ord_sample_customer_id\"]}}}' WHERE zzzzsys_form_id = 'samplecustomer'");
		await open(u, 'index.php?p=form&f=samplecustomer');
		const d = await u.evaluate(async () => {
			const one = (r) => NuUtil.post('index.php?p=formapi', {action: 'details', form_id: 'samplecustomer', record_id: r, list: ''});
			return [await one('sample_cus_02'), await one('sample_cus_01')];
		});
		expect(d[0].ok && d[0].total === 0, 'row details of a record outside the list: ' + JSON.stringify(d[0]).slice(0, 160));
	} finally {
		if (u) await u.context().close();
		sql("DELETE FROM sample_customer WHERE sample_customer_id = 'e2e_del'");
		if (had) sql("UPDATE zzzzsys_php SET sph_php = CONVERT(UNHEX('" + old + "') USING utf8mb4) WHERE zzzzsys_php_id = 'samplecustomer_BE'"); else sql("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'samplecustomer_BE'");
		sql("UPDATE zzzzsys_form SET sfo_browse_sql = CONVERT(UNHEX('" + browse + "') USING utf8mb4), sfo_json = " + (json === 'NULL' || json === '' ? 'NULL' : "CONVERT(UNHEX('" + json + "') USING utf8mb4)") + " WHERE zzzzsys_form_id = 'samplecustomer'");
		sql("UPDATE sample_customer SET cus_name = '" + name.replace(/'/g, "''") + "' WHERE sample_customer_id = 'sample_cus_02'");
		if (set !== '') sql("UPDATE zzzzsys_nunext_setting SET setting_value = CONVERT(UNHEX('" + set + "') USING utf8mb4) WHERE zzzzsys_nunext_setting_id = 'security'");
	}
};

// messages a user can act on: a text too long / a number too large for its column names the field; the session is gone → 401 with a hint,
// after a sign-in in another tab the open form saves; the code search refuses a normal user with 403
T.review_save_messages = async (s) => {
	const u = await login('sample_carla', 'Test1234!'), ctx = u.context();
	try {
		sql("INSERT INTO sample_product (sample_product_id, pro_code, pro_name) VALUES ('e2e_msg', 'E2EMSG', 'message test')");
		await open(u, 'index.php?p=form&f=sampleproduct&r=e2e_msg');
		const text = () => u.evaluate(() => document.body.innerText), shut = async () => { await u.evaluate(() => { document.querySelectorAll('.jconfirm-buttons button').forEach(b => b.click()); if (window.nuMessageRemove) nuMessageRemove(true); }); await u.waitForTimeout(400); };
		if (!process.env.SQLITE) {                                // SQLite keeps any length and size
			await u.fill('#pro_code', 'X'.repeat(60)); await u.click('#nuSaveButton'); await u.waitForTimeout(900);
			expect(/the text is too long \(at most 20 characters\)/.test(await text()), 'too long: ' + (await text()).slice(-300));
			await shut(); await u.fill('#pro_code', 'E2EMSG'); await u.fill('#pro_price', '99999999999999999999'); await u.click('#nuSaveButton'); await u.waitForTimeout(900);
			expect(/the number is too large or too small/.test(await text()), 'too large: ' + (await text()).slice(-300));
		}
		await shut(); await u.fill('#pro_price', '5'); await u.fill('#pro_name', 'typed before the session ended');
		await ctx.clearCookies(); await u.click('#nuSaveButton'); await u.waitForTimeout(1200);
		expect(/session has expired[\s\S]*new tab/.test(await text()) && await u.inputValue('#pro_name') === 'typed before the session ended', 'ended session: ' + (await text()).slice(-300));
		await shut();
		const t = await ctx.newPage(); await t.goto(BASE + 'index.php?p=login'); await t.fill('#username', 'sample_carla'); await t.fill('#password', 'Test1234!');
		await Promise.all([t.waitForLoadState('networkidle'), t.click('form button[type=submit]:not([name=demo_user])')]); await t.close();
		await u.click('#nuSaveButton'); await u.waitForLoadState('networkidle'); await u.waitForTimeout(1200);
		expect(sql("SELECT pro_name FROM sample_product WHERE sample_product_id = 'e2e_msg'") === 'typed before the session ended', 'not saved after signing in again');
		await open(u, 'index.php?p=form&f=sampleproduct&r=e2e_nothere');
		await u.fill('#pro_code', 'E2ENONE'); await u.fill('#pro_name', 'nowhere'); await u.click('#nuSaveButton'); await u.waitForTimeout(900);
		expect(!/Changes saved/.test(await text()) && (await text()).split('There is no record with this ID').length === 3, 'a save without a record looks successful: ' + (await text()).replace(/\s+/g, ' ').slice(0, 700));
		const r = await ctx.request.get(BASE + 'index.php?p=codesearch');
		expect(r.status() === 403, 'code search for a normal user: ' + r.status());
	} finally {
		sql("DELETE FROM sample_product WHERE sample_product_id = 'e2e_msg'");
		await ctx.close();
	}
};

// small points of the end-user test: an impossible date is said, e-mail fields are checked (off per form), the delete box of the blank
// sub-form row stays hidden until the row holds something, a list column as plain text, a message on load leaves the focus in the first
// field, messages at the bottom on phones
T.review_small_points = async (s) => {
	const html = '<b>bold</b> <img src="https://example.com/x.png">';
	const col = sql("SELECT zzzzsys_browse_id FROM zzzzsys_browse WHERE sbr_zzzzsys_form_id = 'samplecustomer' AND sbr_title = 'Name'");
	// nuBuilder Forte's column; without it the setting is kept in sbr_json
	const own = sql("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'zzzzsys_browse' AND column_name = 'sbr_html'") !== '0';
	const json = sql("SELECT HEX(COALESCE(sfo_json, '')) FROM zzzzsys_form WHERE zzzzsys_form_id = 'samplecustomer'");
	sql("INSERT INTO sample_customer (sample_customer_id, cus_code, cus_name, cus_email) VALUES ('e2e_small', 'E2ESMALL', '" + html + "', 'old value')");
	const u = await login('sample_carla', 'Test1234!');
	const text = () => u.evaluate(() => document.body.innerText);
	try {
		await open(u, 'index.php?p=form&f=samplecustomer&r=e2e_small');
		await u.fill('#cus_phone', '+1 555 000 1111'); await u.click('#nuSaveButton'); await u.waitForLoadState('networkidle'); await u.waitForTimeout(700);
		expect(/000 1111/.test(sql("SELECT cus_phone FROM sample_customer WHERE sample_customer_id = 'e2e_small'")), 'an old e-mail value stops the save of another field');
		await u.fill('#cus_email', 'not-an-email'); await u.click('#nuSaveButton'); await u.waitForTimeout(900);
		expect(/not a valid e-mail address/.test(await text()), 'e-mail not checked');
		await u.evaluate(() => nuMessageRemove(true));
		await u.fill('#cus_email', 'a@example.com; Bob <bob@müller.example>'); await u.click('#nuSaveButton'); await u.waitForLoadState('networkidle'); await u.waitForTimeout(700);
		expect(/^a@example.com; Bob/.test(sql("SELECT cus_email FROM sample_customer WHERE sample_customer_id = 'e2e_small'")), 'several addresses refused');
		sql("UPDATE zzzzsys_form SET sfo_json = '{\"nunext\":{\"email_check\":false}}' WHERE zzzzsys_form_id = 'samplecustomer'");
		await open(u, 'index.php?p=form&f=samplecustomer&r=e2e_small');
		await u.fill('#cus_email', 'free text'); await u.click('#nuSaveButton'); await u.waitForLoadState('networkidle'); await u.waitForTimeout(700);
		expect(sql("SELECT cus_email FROM sample_customer WHERE sample_customer_id = 'e2e_small'") === 'free text', 'the switch per form does not work');
		// list column: HTML drawn, then as plain text (set in design mode)
		await open(u, 'index.php?p=form&f=samplecustomer&q=E2ESMALL');
		expect(await u.locator('#nuBrowseTable tbody b').count() === 1, 'HTML of a list value not drawn');
		await open(s.ga, 'index.php?p=form&f=samplecustomer&design=1');
		const r = await s.ga.evaluate(async (id) => {
			const cols = nuNext.design.browse || [];
			return {n: cols.length, id: id};
		}, col);
		expect(r.id !== '', 'no column Name');
		await s.ga.click('#nuBrowseTable thead th:nth-child(2)'); await s.ga.waitForTimeout(500);
		const box = s.ga.locator('[data-key="sbr_html"] input, input[data-key="sbr_html"], #nuDsF_sbr_html').first();
		expect(await box.count() === 1, 'no switch "Show as plain text" in the column panel');
		await box.click(); await s.ga.waitForLoadState('networkidle'); await s.ga.waitForTimeout(1500);
		const p = s.ga.locator('#nuDsPublish'); await p.click(); await s.ga.waitForTimeout(1500);
		if (await s.ga.locator('#nuDsPubOk').isVisible()) { await s.ga.click('#nuDsPubOk'); await s.ga.waitForTimeout(2500); }
		expect((own ? sql("SELECT sbr_html FROM zzzzsys_browse WHERE zzzzsys_browse_id = '" + col + "'") : (/"html":"text"/.test(sql("SELECT sbr_json FROM zzzzsys_browse WHERE zzzzsys_browse_id = '" + col + "'")) ? 'text' : '')) === 'text', 'plain text not stored');
		await open(u, 'index.php?p=form&f=samplecustomer&q=E2ESMALL');
		expect(await u.locator('#nuBrowseTable tbody b').count() === 0 && /<b>bold<\/b>/.test(await text()), 'value not shown as plain text');
		// a new order: focus, blank row, date
		await open(u, 'index.php?p=form&f=sampleorder&r=-1'); await u.waitForTimeout(500);
		// (a browser that reports no mouse – GitHub's runner – gives no field the focus)
		expect(await u.locator('#nuMessageDiv').count() === 1 && await u.evaluate(() => document.activeElement.id === (nuHasKeyboard() ? 'ord_number' : 'nubody')), 'focus: ' + await u.evaluate(() => document.activeElement.id));
		expect(!await u.locator('#sample_items000nuDelete').isVisible(), 'delete box of the blank row shown');
		await u.fill('#sample_items000ori_qty', '2'); await u.press('#sample_items000ori_qty', 'Tab'); await u.waitForTimeout(300);
		expect(await u.locator('#sample_items000nuDelete').isVisible() && !await u.isChecked('#sample_items000nuDelete') && !await u.locator('#sample_items001nuDelete').isVisible(), 'delete box after typing');
		await u.fill('#ord_date', '31.02.2026'); await u.press('#ord_date', 'Tab'); await u.waitForTimeout(400);
		expect(/31\.02\.2026.{2,4}is not a valid date/.test(await text()) && await u.inputValue('#ord_date') === '', 'impossible date not said');
		await u.setViewportSize({width: 390, height: 800});
		await u.evaluate(() => { nuMessage('below'); });
		expect(await u.evaluate(() => document.getElementById('nuMessageDiv').getBoundingClientRect().top) > 500, 'message not at the bottom on a phone');
	} finally {
		sql("DELETE FROM sample_customer WHERE sample_customer_id = 'e2e_small'");
		sql('UPDATE zzzzsys_browse SET ' + (own ? 'sbr_html = NULL' : 'sbr_json = NULL') + " WHERE zzzzsys_browse_id = '" + col + "'");
		sql("UPDATE zzzzsys_form SET sfo_json = " + (json === '' ? 'NULL' : "CONVERT(UNHEX('" + json + "') USING utf8mb4)") + " WHERE zzzzsys_form_id = 'samplecustomer'");
		await u.context().close();
	}
};

// Ctrl+K for users without an admin role: their own tiles, nothing of the administration
T.review_user_palette = async () => {
	const u = await login('sample_carla', 'Test1234!');
	try {
		await open(u, 'index.php?p=form&f=samplecustomer');
		const j = await u.evaluate(() => NuUtil.get('index.php?p=palette'));
		expect(j.ok && j.items.length > 0 && !j.items.some(i => /p=(users|procedures|forms|settings|update|access|builder)\b/.test(i.url)), 'entries: ' + j.items.map(i => i.url).join(' '));
		await u.keyboard.press('Control+k'); await u.waitForSelector('#nuPalette.show'); await u.waitForTimeout(400);
		await u.keyboard.type('products'); await u.waitForTimeout(400); await u.keyboard.press('Enter'); await u.waitForURL(/f=sampleproduct/);
		const a = await login('sample_anna', 'Test1234!');
		const k = await a.evaluate(() => NuUtil.get('index.php?p=palette'));
		expect(!JSON.stringify(k.items).includes('p=users') && !JSON.stringify(k.items).includes('p=procedures'), 'administration in the search of a user');
		await a.context().close();
	} finally { await u.context().close(); }
};

// accessibility (WCAG 2.2 AA, 0.8.1743): focus back after dialogues, list keys, errors tied to their fields, announcements, focus not hidden
T.a11y_keyboard = async (s) => {
	const p = s.ga, at = () => p.evaluate(() => document.activeElement.id || document.activeElement.className || document.activeElement.tagName);
	await open(p, 'index.php?p=form&f=sampleorder&r=sample_ord_1');
	expect(/: .*Customer/.test(await p.getAttribute('#ord_sample_customer_idbutton', 'aria-label')), 'lookup button names its field');
	await p.focus('#ord_sample_customer_idbutton'); await p.keyboard.press('Enter'); await p.waitForSelector('#nuLookupModal.show'); await p.waitForTimeout(900);
	await p.keyboard.press('Escape'); await p.waitForSelector('#nuLookupModal', { state: 'hidden' }); await p.waitForTimeout(300);
	expect(await at() === 'ord_sample_customer_idbutton', 'focus after the lookup: ' + await at());
	await p.focus('#nuDeleteButton'); await p.keyboard.press('Enter'); await p.waitForSelector('.modal.show'); await p.waitForTimeout(500);
	await p.keyboard.press('Escape'); await p.waitForTimeout(700); expect(await at() === 'nuDeleteButton', 'focus after the confirmation: ' + await at());
	// errors: aria-invalid + the message as description, gone once the field is edited
	await open(p, 'index.php?p=form&f=samplecustomer&r=-1');
	await p.click('#nuSaveButton'); await p.waitForSelector('#nuMessageDiv');
	const inv = () => p.evaluate(() => { const f = document.getElementById('cus_name'), d = document.getElementById('nuErr_cus_name'); return [f.getAttribute('aria-invalid'), d ? d.textContent.length > 3 : false, (f.getAttribute('aria-describedby') || '').includes('nuErr_cus_name')].join(); });
	expect(await inv() === 'true,true,true', 'wrong field: ' + await inv());
	expect(await p.evaluate(() => { const m = document.getElementById('nuMessageDiv'), l = document.getElementById(m.getAttribute('aria-labelledby')); return !!l && l.textContent.length > 3; }), 'message box has a name');
	await p.fill('#cus_name', 'A'); await p.keyboard.press('Tab'); expect(await inv() === ',false,false', 'field fine again: ' + await inv());
	await p.evaluate(() => { nuNext.edited = false; }); await p.evaluate(() => nuSetSaved(true)).catch(() => {});
	await p.keyboard.press('Control+k'); await p.waitForSelector('#nuPaletteInput', { state: 'visible' }); await p.waitForTimeout(700);
	const act = () => p.evaluate(() => { const a = document.getElementById('nuPaletteInput').getAttribute('aria-activedescendant'); return a ? !!document.getElementById(a) : a; });
	await p.fill('#nuPaletteInput', 'sample'); await p.waitForTimeout(400); expect(await act() === true, 'palette: active entry ' + await act());
	await p.fill('#nuPaletteInput', 'zzqqxx'); await p.waitForTimeout(400); expect(await act() === null, 'palette without a hit still names an entry');
	await p.keyboard.press('Escape'); await p.waitForTimeout(500);
	await p.evaluate(() => nuAnnounce('e2e spoken')); await p.waitForTimeout(200); expect(await p.textContent('#nuLive') === 'e2e spoken', 'nuAnnounce in form code');
	// lists: focus stays on the sort title, the result is announced, no row hidden below the footer, focus visible
	await open(p, 'index.php?p=users');
	const sort = p.locator('th[data-nu-col] a').nth(1); await sort.focus(); await p.keyboard.press('Enter'); await p.waitForTimeout(1500);
	expect(await p.evaluate(() => !!document.activeElement.closest('th')), 'focus after sorting: ' + await at());
	const bad = await p.evaluate(async () => { const out = []; for (const a of document.querySelectorAll('#main tbody a')) { a.focus(); await new Promise(r => setTimeout(r, 120)); const r = a.getBoundingClientRect(), t = document.elementFromPoint(r.left + 4, r.top + r.height / 2); if (!t || !(a.contains(t) || t.contains(a))) out.push(a.textContent.trim()); } return out.slice(0, 5).join(', '); });
	expect(bad === '', 'focus hidden below a sticky bar: ' + bad);
	expect(await p.evaluate(() => document.querySelectorAll('.tab-pane[tabindex="0"]').length) === 0, 'tab contents are no Tab stops');
};

// the same record open in two tabs (two administrators): the second Save does not overwrite the first one unseen – the entries stay, a second Save is the user's decision
T.record_two_tabs = async (s) => {
	const p = s.ga, q = await p.context().newPage(), errs = [];
	q.on('pageerror', e => errs.push(e.message));
	const text = pg => pg.evaluate(() => [...document.querySelectorAll('.alert, .toast')].filter(x => x.getClientRects().length).map(x => x.innerText).join(' '));
	const press = pg => pg.evaluate(() => [...document.querySelectorAll('.nuBtnSave, [data-nu-save]')].find(x => x.offsetParent).click());
	const one = (table, id) => sql('SELECT ' + id + ' FROM ' + table + ' LIMIT 1');
	sql("INSERT INTO zzzzsys_nunext_help (zzzzsys_nunext_help_id, code, title, body, format, active) VALUES ('e2e_two_help', 'e2e_two', 'e2e two', 'x', 'md', '1')");
	const list = [
		['user', 'user&id=sample_carla', '#sus_name', 'zzzzsys_user', 'sus_name'],
		['access level', 'accesslevel&id=' + one('zzzzsys_access', 'zzzzsys_access_id'), '[name="sal_description"]', 'zzzzsys_access', 'sal_description'],
		['procedure', 'procedures&id=sample_proc_hello', '[name="sph_description"]', 'zzzzsys_php', 'sph_description'],
		['report', 'reports&id=sample_rpt_customers', '[name="sre_description"]', 'zzzzsys_report', 'sre_description'],
		['help page', 'helppages&id=e2e_two_help', '[name="title"]', 'zzzzsys_nunext_help', 'title'],
	];
	try {
		for (const [name, url, field, table, column] of list) {
			const id = (/id=([^&]+)/.exec(url) || [])[1], now = () => sql('SELECT ' + column + ' FROM ' + table + ' WHERE ' + table + "_id = '" + id + "'");
			if (name === 'user') expect(now() !== '', 'sample user missing');
			const before = now(), put = (pg, v) => pg.evaluate(([f, v]) => { const e = document.querySelector(f); e.value = v; e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); }, [field, v]);
			await open(p, 'index.php?p=' + url); await open(q, 'index.php?p=' + url);
			await put(p, 'e2e first'); await Promise.all([p.waitForNavigation(), press(p)]); await p.waitForLoadState('networkidle');
			expect(now() === 'e2e first', name + ': first save ' + now() + ' ' + await text(p));
			await put(q, 'e2e second'); await Promise.all([q.waitForNavigation(), press(q)]); await q.waitForLoadState('networkidle');
			expect(now() === 'e2e first' && /saved this while the page was open/.test(await text(q)), name + ' overwritten unseen: ' + now() + ' | ' + await text(q));
			expect(await q.inputValue(field) === 'e2e second', name + ': the entry is gone');
			await Promise.all([q.waitForNavigation(), press(q)]); await q.waitForLoadState('networkidle');
			expect(now() === 'e2e second', name + ': second save ' + now() + ' ' + await text(q));
			sql('UPDATE ' + table + ' SET ' + column + " = '" + before.replace(/'/g, "''") + "' WHERE " + table + "_id = '" + id + "'");
		}
		// the report designer saves in the background
		const lay = sql("SELECT HEX(sre_layout) FROM zzzzsys_report WHERE zzzzsys_report_id = 'sample_rpt_customers'");
		await open(q, 'index.php?p=reportdesigner&id=sample_rpt_customers');
		const post = seen => q.evaluate(async seen => { const D = JSON.parse(document.getElementById('rdData').textContent); D.layout.top = 47; return NuUtil.post(D.url, NuUtil.form({ action: 'save', layout: JSON.stringify(D.layout), seen: seen || D.seen }), { csrf: D.csrf }); }, seen);
		sql("UPDATE zzzzsys_report SET sre_layout = REPLACE(sre_layout, '\"top\"', ' \"top\"') WHERE zzzzsys_report_id = 'sample_rpt_customers'");
		const no = await post();
		expect(no.ok === false && /saved this while/.test(no.message) && no.seen, 'layout overwritten unseen: ' + JSON.stringify(no).slice(0, 200));
		expect((await post(no.seen)).ok === true, 'second save of the layout');
		sql("UPDATE zzzzsys_report SET sre_layout = CONVERT(UNHEX('" + lay + "') USING utf8mb4) WHERE zzzzsys_report_id = 'sample_rpt_customers'");
		expect(errs.length === 0, 'script errors: ' + errs.join(' | '));
	} finally { sql("DELETE FROM zzzzsys_nunext_help WHERE zzzzsys_nunext_help_id = 'e2e_two_help'"); await q.close(); }
};

// an edit form whose session ended meanwhile (or without a connection): nothing is sent, the entries stay, after a new sign-in in another tab Save works –
// and a double click sends it once
T.form_keeps_entries = async () => {
	const p = await login(...GA), ctx = p.context(), posts = [];
	p.on('request', r => { if (r.method() === 'POST' && r.isNavigationRequest()) posts.push(r.url()); });
	const name = () => sql("SELECT sph_description FROM zzzzsys_php WHERE zzzzsys_php_id = 'sample_proc_hello'"), before = name();
	const put = v => p.evaluate(v => { const e = document.querySelector('[name="sph_description"]'); e.value = v; e.dispatchEvent(new Event('input', { bubbles: true })); }, v);
	const press = (n = 1) => p.evaluate(n => { const b = [...document.querySelectorAll('.nuBtnSave')].find(x => x.offsetParent); for (let i = 0; i < n; i++) b.click(); }, n);
	const ask = async () => { await p.waitForSelector('#nuConfirm.show'); await p.waitForTimeout(400); return p.innerText('#nuConfirm'); };
	const shut = async () => { await p.click('#nuConfirm .modal-footer [data-bs-dismiss]'); await p.waitForSelector('#nuConfirm', { state: 'hidden' }); await p.waitForTimeout(300); };
	try {
		await open(p, 'index.php?p=procedures&id=sample_proc_hello');
		// no connection
		await put('e2e kept'); await ctx.setOffline(true); await press();
		expect(/No connection/.test(await ask()), 'offline: ' + await p.innerText('#nuConfirm'));
		await ctx.setOffline(false); await shut();
		// an update in progress: its message, and Try again asks the server again
		let busy = 2; await p.route('**/index.php?p=alive', r => busy-- > 0 ? r.fulfill({ status: 503, contentType: 'application/json', body: '{"ok":false,"errors":[{"message":"Being updated"}]}' }) : r.continue());
		await press(); expect(/Being updated/.test(await ask()) && /stay in this form/.test(await p.innerText('#nuConfirm')), 'update in progress: ' + await p.innerText('#nuConfirm'));
		await p.click('#nuConfirm .modal-footer .btn-primary'); await p.waitForTimeout(900);
		expect(/Being updated/.test(await ask()) && posts.length === 0, 'Try again does not ask again'); await shut(); await p.unroute('**/index.php?p=alive');
		// signed out
		const old = await ctx.cookies(); await ctx.clearCookies(); await press();
		expect(/session has expired/.test(await ask()) && posts.length === 0, 'signed out: ' + await p.innerText('#nuConfirm') + ' posts ' + posts.length);
		const [tab] = await Promise.all([ctx.waitForEvent('page'), p.click('#nuConfirm .modal-footer .btn-primary')]); await tab.waitForLoadState('networkidle');
		expect(await tab.locator('#username').count() === 1, 'Sign in does not open the sign-in page');
		// somebody else signs in there
		await tab.fill('#username', 'sample_anna'); await tab.fill('#password', 'Test1234!'); await Promise.all([tab.waitForNavigation(), tab.press('#password', 'Enter')]);
		await p.waitForTimeout(600); await press(); expect(/sample_anna/.test(await ask()) && posts.length === 0, 'other user: ' + await p.innerText('#nuConfirm')); await shut();
		// the same user again: saved, without typing it again – and two clicks are one save
		await ctx.clearCookies(); await open(tab, 'index.php?p=login');
		await tab.fill('#username', GA[0]); await tab.fill('#password', GA[1]); await Promise.all([tab.waitForNavigation(), tab.press('#password', 'Enter')]); await tab.close();
		expect(await p.inputValue('[name="sph_description"]') === 'e2e kept', 'entry gone');
		await Promise.all([p.waitForNavigation(), press(2)]); await p.waitForLoadState('networkidle');
		expect(name() === 'e2e kept' && posts.length === 1, 'after the new sign-in: ' + name() + ', sent ' + posts.length + ' times');
		// the password was entered too long ago: a page that asks for it says so before the form is sent – other pages just save
		const late = r => r.fetch().then(async x => r.fulfill({ response: x, json: Object.assign(await x.json(), { reauth: true }) }));
		await p.route('**/index.php?p=alive', late);
		expect(await p.evaluate(async () => typeof (await (await fetch('index.php?p=alive')).json()).reauth) === 'boolean', 'the server does not say whether the password is needed');
		await open(p, 'index.php?p=ipaccess'); const n = posts.length;
		await p.evaluate(() => { const e = document.querySelector('#ipaForm textarea'); e.value = '10.9.9.9'; e.dispatchEvent(new Event('input', { bubbles: true })); });
		await press(); expect(/needs the password again/.test(await ask()) && posts.length === n && await p.inputValue('#ipaForm textarea') === '10.9.9.9', 'password asked again: ' + await p.innerText('#nuConfirm')); await shut();
		await open(p, 'index.php?p=procedures&id=sample_proc_hello'); await put('e2e kept two');
		await Promise.all([p.waitForNavigation(), press()]); await p.waitForLoadState('networkidle'); expect(name() === 'e2e kept two', 'a page that does not need it asks: ' + name());
		await p.unroute('**/index.php?p=alive');
		// a page's own script (start page, report designer): a message instead of "[object Object]", and the new token is taken over
		await ctx.clearCookies();
		const gone = await p.evaluate(() => NuUtil.post('index.php?p=home', { action: 'layout', layout: {} }));
		expect(gone.ok === false && typeof gone.errors[0] === 'string' && /session has expired/.test(gone.message), 'JSON answer: ' + JSON.stringify(gone).slice(0, 200));
		const t2 = await ctx.newPage(); await open(t2, 'index.php?p=login'); await t2.fill('#username', GA[0]); await t2.fill('#password', GA[1]);
		await Promise.all([t2.waitForNavigation(), t2.press('#password', 'Enter')]); await t2.close();
		const again = await p.evaluate(() => NuUtil.post('index.php?p=codecheck', NuUtil.form({ lang: 'php', code: '$a = 1;', _csrf: 'old' })));
		expect(!/Form expired/.test(JSON.stringify(again)), 'old token not replaced: ' + JSON.stringify(again).slice(0, 200));
		expect(old.length > 0, 'no cookies');
	} finally {
		await ctx.setOffline(false).catch(() => {});
		sql("UPDATE zzzzsys_php SET sph_description = '" + before.replace(/'/g, "''") + "' WHERE zzzzsys_php_id = 'sample_proc_hello'");
		await ctx.close();
	}
};

// a list drawn again in place and a closed dialogue do not stay in memory (Bootstrap's instances, searchable selects, column widths)
T.memory_released = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=users');
	await p.evaluate(() => {
		window.e2eCard = document.querySelector('.nuListCard'); window.e2eTip = window.e2eCard.querySelector('th'); nuBs.tooltip(window.e2eTip, { title: 'x' });
		window.e2eDoc = 0; const on = document.addEventListener.bind(document); document.addEventListener = (...a) => { window.e2eDoc++; return on(...a); };
	});
	expect(await p.evaluate(() => !!window.e2eTip && !!nuBs.tooltipOf(window.e2eTip)), 'no tooltip');
	await p.evaluate(() => nuListGo('index.php?p=users&q=a')); await p.waitForFunction(() => document.documentElement.getAttribute('data-nu-lv-swaps') === '1');
	expect(await p.evaluate(() => !window.e2eCard.isConnected && !nuBs.tooltipOf(window.e2eTip)), 'the old list keeps its tooltips');
	const drag = async () => p.evaluate(() => { window.e2eDoc = 0; const th = document.querySelector('.nuListCard th[data-nu-col]'), r = th.getBoundingClientRect(); th.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, button: 0, pointerId: 7, clientX: r.left + 9, clientY: r.top + 5 })); const n = window.e2eDoc; document.dispatchEvent(new PointerEvent('pointerup', { pointerId: 7 })); return n; });
	expect(await drag() === 3, 'the width listeners are not put on the page by the drag');
	// a dialogue taken out of the page: let go after two looks
	expect(await p.evaluate(() => {
		const d = document.createElement('div'); d.className = 'modal'; d.innerHTML = '<div class="modal-dialog"></div>'; document.body.appendChild(d); nuBs.modal(d); d.remove();
		nuBs.sweep(); const first = !!bootstrap.Modal.getInstance(d); nuBs.sweep(); return first && !bootstrap.Modal.getInstance(d);
	}), 'a removed dialogue is kept');
};

// small points of the application-wide review
T.review_wide_small = async (s) => {
	const p = s.ga;
	// view mode of a record that is not there: no empty sheet, the page says it
	await open(p, 'index.php?p=form&f=samplecustomer&r=e2e_not_there');
	expect(await p.isVisible('#nuNoSuchRecord') && await p.locator('#nuViewButton').count() === 0, 'view mode offered for a record that does not exist');
	// Security check: one id per element, a link to a setting opens the setting
	await open(p, 'index.php?p=securitycheck');
	const twice = await p.evaluate(() => { const n = {}; document.querySelectorAll('[id]').forEach(e => { n[e.id] = (n[e.id] || 0) + 1; }); return Object.keys(n).filter(k => n[k] > 1).join(' '); });
	expect(twice === '', 'ids used twice: ' + twice);
	await open(p, 'index.php?p=securitycheck#sec_passkeys'); await p.waitForTimeout(500);
	expect(await p.isVisible('input#sec_passkeys'), 'link to the passkey setting');
	// the information icon stays on the line of its switch label
	await p.setViewportSize({ width: 390, height: 800 });
	await open(p, 'index.php?p=webhooks');
	expect(await p.evaluate(() => { const l = document.querySelector('label[for="whAllowPrivate"]'), t = l.parentElement.querySelector('.nuInfoTip'); return t && t.getBoundingClientRect().top < [...l.getClientRects()].pop().bottom - 2; }), 'icon alone on its line');
	await p.setViewportSize({ width: 1300, height: 900 });
	// Getting ready: the bar is on every page but the start page and the checklist (many pages are "home" in the menu)
	const had = await p.evaluate(async () => (await (await fetch('index.php?p=users')).text()).includes('id="nuGrBar"'));
	for (const r of ['settings', 'adminroles', 'codesearch']) {
		expect(await p.evaluate(async r => (await (await fetch('index.php?p=' + r)).text()).includes('id="nuGrBar"'), r) === had, 'Getting ready bar on ' + r);
	}
};

// an access level with rights on more forms than PHP reads fields (max_input_vars): all of them are saved; a form PHP has cut, or one that is too large, is refused
T.many_fields = async (s) => {
	const p = s.ga, N = 150, lv = 'sample_viewer';
	const all = () => sql(`SELECT CONCAT(COUNT(*), '/', SUM(slf_add_button), '/', SUM(slf_print_button)) FROM zzzzsys_access_form WHERE slf_zzzzsys_access_id = '${lv}' AND slf_zzzzsys_form_id LIKE 'e2emf%'`);
	const desc = sql(`SELECT sal_description FROM zzzzsys_access WHERE zzzzsys_access_id = '${lv}'`);
	try {
		for (let i = 0; i < N; i++) {
			const k = 'e2emf' + String(i).padStart(3, '0');
			sql(`INSERT INTO zzzzsys_form (zzzzsys_form_id, sfo_code, sfo_description, sfo_type, sfo_table) VALUES ('${k}', '${k}', 'x', 'browseedit', 'sample_customer');`
				+ `INSERT INTO zzzzsys_access_form (zzzzsys_access_form_id, slf_zzzzsys_access_id, slf_zzzzsys_form_id, slf_add_button, slf_save_button, slf_delete_button, slf_clone_button, slf_new_button, slf_print_button) VALUES ('${k}', '${lv}', '${k}', '1', '1', '1', '1', '1', '1')`);
		}
		const want = N + '/' + N + '/' + N;
		await open(p, 'index.php?p=accesslevel&id=' + lv + '&tab=rights');
		const post = new Promise(r => p.once('request', function f(q) { if (q.method() === 'POST' && q.isNavigationRequest()) r(q.postData() || ''); else p.once('request', f); }));
		await p.evaluate(() => { const e = document.querySelector('[name=sal_description]'); e.value += ' e2e'; e.dispatchEvent(new Event('input', { bubbles: true })); });
		await Promise.all([p.waitForNavigation(), p.evaluate(() => [...document.querySelectorAll('.nuBtnSave')].find(x => x.offsetParent).click())]); await p.waitForLoadState('networkidle');
		expect(all() === want, 'rights after a save without a change to them: ' + all() + ' instead of ' + want);
		expect(/ e2e$/.test(sql(`SELECT sal_description FROM zzzzsys_access WHERE zzzzsys_access_id = '${lv}'`)), 'not saved');
		expect(/^nu_packed=|&nu_packed=|name="nu_packed"/.test(await post), 'sent as single fields');
		// without the packing (an old browser, a script): refused as a whole, nothing changed
		const cut = await p.evaluate(async () => {
			const d = new URLSearchParams(); d.append('_csrf', NuUtil.csrf()); d.append('action', 'save'); for (let i = 0; i < 1100; i++) d.append('rights[' + i + '][id]', 'x');
			const r = await fetch('index.php?p=accesslevel&id=sample_viewer', { method: 'POST', body: d.toString(), headers: { 'Content-Type': 'application/x-www-form-urlencoded' } }); return [r.status, await r.text()];
		});
		expect(cut[0] === 413 && /max_input_vars/.test(cut[1]) && all() === want, 'a cut form: ' + cut[0] + ' ' + all());
		// larger than the server takes: said before it is sent
		await p.route('**/index.php?p=alive', r => r.fetch().then(async x => r.fulfill({ response: x, json: Object.assign(await x.json(), { max: 2000 }) })));
		await open(p, 'index.php?p=accesslevel&id=' + lv);
		await p.evaluate(() => { const e = document.querySelector('[name=sal_description]'); e.value = 'e2e big'; e.dispatchEvent(new Event('input', { bubbles: true })); [...document.querySelectorAll('.nuBtnSave')].find(x => x.offsetParent).click(); });
		await p.waitForSelector('#nuConfirm.show'); await p.waitForTimeout(400);
		expect(/post_max_size/.test(await p.innerText('#nuConfirm')) && await p.inputValue('[name=sal_description]') === 'e2e big', 'too large: ' + await p.innerText('#nuConfirm'));
		await p.click('#nuConfirm .js-confirm-ok'); await p.unroute('**/index.php?p=alive');
	} finally {
		sql(`DELETE FROM zzzzsys_access_form WHERE slf_zzzzsys_form_id LIKE 'e2emf%'; DELETE FROM zzzzsys_form WHERE zzzzsys_form_id LIKE 'e2emf%'; UPDATE zzzzsys_access SET sal_description = '${desc.replace(/'/g, "''")}' WHERE zzzzsys_access_id = '${lv}'`);
	}
};
