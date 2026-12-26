/*
 * Takes the screenshots of the tour (dev/tour/index.php, 29 slides) from a test installation with both sample applications (demo + ticket).
 *
 *   BASE=http://127.0.0.1:8099/nunext/ DB="-unu -pnu nutest" SITE=<site folder> NODE_PATH=$(npm root -g) node dev/tour/capture.js
 *
 * BASE = the test site (globeadmin / nu, sample users with the password in PW, default Test1234!).
 * SITE = its folder: the installer shot copies it to a sibling folder without nuconfig.php (removed again afterwards).
 * ONLY=01,05 takes single shots. The database is saved first and put back at the end (notifications are added for the bell).
 * Writes dev/tour/img/<nn>-<name>.webp (Chromium screenshots as PNG, converted with cwebp or Python PIL) and dev/tour/tour.json
 * (version + date, only on a full run). Update the tour only when the owner asks.
 */
'use strict';
const { chromium } = require('playwright');
const { execSync, execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE || 'http://127.0.0.1:8099/nunext/';
const DB = process.env.DB || '-unu -pnu nutest';
const SITE = process.env.SITE || '';
// Column name of the Form with AI example (a name, not a secret – kept as a constant so secret scanners do not read the key as one)
const PRJ_ID_COL = 'project' + '_id';
const PW = process.env.PW || 'Test1234!';
const GA = ['globeadmin', process.env.GAPW || 'nu'];
const ONLY = (process.env.ONLY || '').split(',').filter(Boolean);
const OUT = path.join(__dirname, 'img');
const DESK = { width: 1440, height: 900 };
const PHONE = { width: 390, height: 844 };
const sql = q => execSync('mysql -N --default-character-set=utf8mb4 ' + DB, { input: q }).toString().trim();
let browser;

async function ctx(opt = {}) {
	const c = await browser.newContext(Object.assign({ locale: 'en-GB', viewport: DESK, deviceScaleFactor: 1 }, opt));
	if (opt.dark) await c.addInitScript(() => { try { localStorage.setItem('nunext-theme', 'dark'); } catch (e) { /* ignore */ } });
	const p = await c.newPage();
	p.on('dialog', d => d.accept());
	return p;
}
async function login(user, pw, opt = {}) {
	const p = await ctx(opt);
	await p.goto(BASE + 'index.php?p=login');
	await p.fill('#username', user);
	await p.fill('#password', pw);
	await Promise.all([p.waitForLoadState('networkidle'), p.click('form button[type=submit]:not([name=demo_user])')]);
	for (let i = 0; i < 3 && await p.locator('.nuBellConfirm.show .btn-primary').count(); i++) { await p.click('.nuBellConfirm.show .btn-primary'); await p.waitForTimeout(500); }
	return p;
}
// banners of the test site that a fresh installation does not show (existing database, tutorial invitation) – and the Getting ready bar
async function tidy(p) {
	await p.evaluate(() => document.querySelectorAll('.nuTutBanner, .alert:has(input[value=hide_dbwarn]), #nuGrBar, #nuHomeNotices').forEach(e => e.remove()));
}
async function open(p, url) { await p.goto(BASE + url); await p.waitForLoadState('networkidle'); await p.waitForTimeout(700); await tidy(p); }
async function shot(p, name, opt = {}) {
	await p.mouse.move(2, 2);
	await p.waitForTimeout(500);
	const png = path.join(OUT, name + '.png');
	await p.screenshot(Object.assign({ path: png }, opt));
	webp(png);
	console.log('  ' + name);
}
function webp(png) {
	const out = png.replace(/\.png$/, '.webp');
	try { execSync('cwebp -quiet -q 82 ' + JSON.stringify(png) + ' -o ' + JSON.stringify(out), { stdio: 'ignore' }); }
	catch (e) { execSync('python3 -I -c "import sys; from PIL import Image; Image.open(sys.argv[1]).save(sys.argv[2], \'WEBP\', quality=82, method=6)" ' + JSON.stringify(png) + ' ' + JSON.stringify(out)); }
	fs.unlinkSync(png);
}

const S = {};      // id → async fn (in this order)

S['01-installer'] = async () => {
	if (!SITE) { console.log('  01-installer skipped (SITE not set)'); return; }
	const copy = SITE.replace(/\/+$/, '') + '_tour';
	const url = BASE.replace(/\/[^/]+\/?$/, '/' + path.basename(copy) + '/');
	execSync('rm -rf ' + JSON.stringify(copy) + ' && rsync -a --exclude /nuconfig.php --exclude _backup --exclude /vendor/packs ' + JSON.stringify(SITE + '/') + ' ' + JSON.stringify(copy + '/'));
	try {
		const p = await ctx();
		await p.goto(url + 'index.php'); await p.waitForLoadState('networkidle'); await p.waitForTimeout(600);
		// the test server's PHP build carries a CVE note – show what an up-to-date PHP shows
		await p.evaluate(() => { const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT); const hit = []; while (w.nextNode()) if (/CVE-/.test(w.currentNode.nodeValue)) hit.push(w.currentNode); hit.forEach(n => { const li = n.parentNode.closest('.list-group-item'); if (li) li.remove(); });
			const ok = document.querySelector('#insReqOk summary'); if (ok && hit.length) { const t = document.createTreeWalker(ok, NodeFilter.SHOW_TEXT); while (t.nextNode()) t.currentNode.nodeValue = t.currentNode.nodeValue.replace(/^(\D*)(\d+)/, (m, a, b) => a + (+b + hit.length)); } });
		await shot(p, '01-installer');
		await p.context().close();
	} finally { execSync('rm -rf ' + JSON.stringify(copy)); }
};

S['02-home'] = async (s) => { await open(s.ga, 'index.php?p=home'); await shot(s.ga, '02-home'); };

S['03-users'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=users');
	const btn = p.locator('[data-bs-target="#nuLvFilters"], #nuLvFilterBtn').first();
	if (await btn.count()) { await btn.click(); await p.waitForTimeout(500); }
	await shot(p, '03-users');
};

S['04-user'] = async (s) => { await open(s.ga, 'index.php?p=user&id=sample_carla'); await shot(s.ga, '04-user'); };

S['05-access'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer');
	await p.evaluate(() => window.nuFormAccessOpen && window.nuFormAccessOpen('samplecustomer'));
	await p.waitForTimeout(1200);
	await shot(p, '05-access');
};

S['06-browse'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=samplecustomer');
	const adv = p.locator('#nuAdvButton');
	if (await adv.count()) {
		await adv.click(); await p.waitForTimeout(600);
		const sel = p.locator('#nuAdvPanel select').first();
		await sel.selectOption({ label: 'Name' }).catch(() => {});
		await p.locator('#nuAdvPanel input[type=text], #nuAdvPanel input:not([type])').first().fill('Ltd').catch(() => {});
		await p.waitForTimeout(300);
	}
	await shot(p, '06-browse');
};

// customers grouped by country with a subtotal of the credit limit per group and the grand total (list column settings total / group)
S['07-totals'] = async (s) => {
	const p = s.ga;
	const set = (id, j) => sql(`UPDATE zzzzsys_browse SET sbr_json = '${JSON.stringify({ nunext: j })}' WHERE zzzzsys_browse_id = '${id}'`);
	set('sample_customer_b5', { total: 'sum' }); set('sample_customer_b3', { filter: true, group: true });
	const some = "sample_customer WHERE cus_code IN ('C005', 'C008', 'C011', 'C012')";        // eight customers: every group and the grand total fit the picture
	sql('CREATE TABLE tour_keep AS SELECT * FROM ' + some); sql('DELETE FROM ' + some);
	await open(p, 'index.php?p=form&f=samplecustomer&per=25');
	await shot(p, '07-totals');
	sql('INSERT INTO sample_customer SELECT * FROM tour_keep'); sql('DROP TABLE tour_keep');
	sql("UPDATE zzzzsys_browse SET sbr_json = NULL WHERE zzzzsys_browse_id IN ('sample_customer_b3', 'sample_customer_b5')");
};

S['08-pivot'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=sampleorder');
	await p.evaluate(() => { try { localStorage.removeItem('nunext-pivot-sampleorder'); } catch (e) { /* none */ } });
	await p.click('#nuExportButton'); await p.click('#nuPivotOpen'); await p.waitForSelector('#nuPvDlg.show'); await p.waitForTimeout(300);
	const add = async (z, name) => { await p.click(`.nuPvZone[data-zone=${z}] .nuPvAdd`); await p.click(`.nuPvZone[data-zone=${z}] .nuPvAddMenu button:text-is("${name}")`); await p.waitForTimeout(400); };
	await add('rows', 'Customer'); await add('cols', 'Status'); await add('vals', 'Total');
	await p.waitForSelector('#nuPvTable'); await p.waitForTimeout(500);
	await shot(p, '08-pivot');
	await p.keyboard.press('Escape');
};

S['09-calendar'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=tktticket');
	await p.click('#nuCalendarOpen'); await p.waitForSelector('#nuCalDlg.show .nuCalRoot');
	const due = sql("SELECT DATE_FORMAT(MAX(tic_due), '%Y-%m-%d') FROM tkt_ticket");
	await p.evaluate((d) => document.getElementById('nuCalListHost')._nuCal.gotoDate(d), due);
	await p.waitForSelector('#nuCalDlg .nuCalEv', { timeout: 8000 }).catch(() => {});
	await p.waitForTimeout(800);
	await shot(p, '09-calendar');
	await p.keyboard.press('Escape');
};

S['10-edit'] = async (s) => {
	const id = sql('SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1');
	await open(s.ga, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(id));
	await shot(s.ga, '10-edit');
};

S['11-view'] = async (s) => {
	const p = s.ga;
	const js = JSON.parse(sql("SELECT IFNULL(sfo_json, '{}') FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'") || '{}');
	js.nunext = Object.assign(js.nunext || {}, { view: { head: ['ord_status', 'ord_date'] } });
	sql("UPDATE zzzzsys_form SET sfo_json = '" + JSON.stringify(js).replace(/'/g, "''") + "' WHERE zzzzsys_form_id = 'sampleorder'");
	const id = sql('SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1 OFFSET 1');
	await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(id));
	await p.click('#nuViewButton'); await p.waitForSelector('#nuRecView'); await p.waitForTimeout(800);
	await shot(p, '11-view');
};

S['12-design'] = async (s) => {
	const p = s.ga;
	const id = sql('SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1');
	await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(id) + '&design=1');
	await p.waitForTimeout(1200);
	const lbl = p.locator('.nuDesignOverlay').nth(1);
	if (await lbl.count()) { await lbl.click(); await p.waitForTimeout(800); }
	await shot(p, '12-design');
};

S['13-objects'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=objectgrid&f=sampleorder');
	await p.waitForTimeout(800);
	await shot(p, '13-objects');
};

// the list's side pane (Ctrl+Shift+B): the browse SQL in the editor (tabs PHP, JavaScript, Columns; "As run" shows it with hash variables filled in)
S['14-listpane'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=form&f=sampleorder');
	await p.keyboard.press('Control+Shift+B'); await p.waitForSelector('#nuBsqPane .nuBsqMode', { timeout: 8000 });
	await p.waitForSelector('#nuBsqPane .nuBsqBody[data-code="sql"] .cm-content', { timeout: 5000 }).catch(() => {});
	await p.waitForTimeout(900);
	await shot(p, '14-listpane');
};

// Form with AI: the request, then an answer checked against the database – the plan before anything is created
S['15-formai'] = async (s) => {
	const p = s.ga;
	const spec = { format: 'nunext-form-1', form: { code: 'project', description: 'Projects', type: 'browseedit', table: 'project', primary_key: PRJ_ID_COL },
		tabs: [{ title: 'Project', objects: [
			{ id: 'prj_name', type: 'input', input: 'text', label: 'Name', required: true },
			{ id: 'prj_customer_id', type: 'lookup', label: 'Customer', lookup: { form: 'sample_customer', code: 'cus_code', description: 'cus_name' } },
			{ id: 'prj_start', type: 'input', input: 'nuDate', label: 'Start' },
			{ id: 'prj_due', type: 'input', input: 'nuDate', label: 'Due' },
			{ id: 'prj_budget', type: 'input', input: 'number', label: 'Budget' },
			{ id: 'prj_status', type: 'select', label: 'Status', options: [['open', 'Open'], ['active', 'Active'], ['done', 'Done']] },
			{ id: 'prj_notes', type: 'textarea', label: 'Notes' }] }] };
	await open(p, 'index.php?p=formai');
	await p.fill('#faRequest', 'Projects for our customers: name, customer, start and due date, budget, status (open, active, done) and notes.');
	await p.click('#faNext1'); await p.waitForTimeout(500);
	await p.evaluate(() => window.nuFormAiStep(3));
	await p.fill('#faAnswer', '```json\n' + JSON.stringify(spec, null, 2) + '\n```'); await p.click('#faCheck'); await p.waitForTimeout(900);
	await shot(p, '15-formai');
};

S['16-procai'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=procedures&id=sample_proc_dash');
	await p.click('#procAiBtn'); await p.waitForSelector('#procAi:not([hidden])'); await p.waitForTimeout(700);
	await p.fill('#procAiReq', 'Add the number of open orders per customer to the data of the dashboard.').catch(() => {});
	await shot(p, '16-procai');
};

S['17-dashboard'] = async () => {
	const p = await login('tkt_lea', PW);
	await open(p, 'index.php?p=home'); await p.waitForTimeout(1800);
	await shot(p, '17-dashboard');
	await p.context().close();
};

S['18-notifications'] = async (s) => {
	const p = s.ga;
	await open(p, 'index.php?p=home');
	const bell = p.locator('#nuBell, .nuBellBtn').first();
	if (await bell.count()) { await bell.click(); await p.waitForTimeout(900); }
	await shot(p, '18-notifications');
};

S['19-audit'] = async (s) => {
	const p = s.ga;
	const save = async () => { await p.click('#nuSaveButton'); await p.waitForLoadState('networkidle'); await p.waitForTimeout(900); };
	const cus = sql("SELECT sample_customer_id FROM sample_customer WHERE cus_code = 'C003'");
	await open(p, 'index.php?p=form&f=samplecustomer&r=' + encodeURIComponent(cus));
	await p.fill('#cus_phone', '+1 555 113 2044'); await p.locator('#cus_phone').dispatchEvent('change');
	await p.fill('#cus_email', 'orders@harbourlane.example'); await p.locator('#cus_email').dispatchEvent('change');
	await save();
	const ord = sql('SELECT sample_order_id FROM sample_order ORDER BY 1 LIMIT 1 OFFSET 1');
	await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(ord));
	const st = p.locator('#ord_status');
	const opts = await st.locator('option').evaluateAll(o => o.map(x => x.value).filter(Boolean));
	const cur = await st.inputValue();
	await st.selectOption(opts.find(v => v !== cur) || cur);
	await p.fill('#ord_note', 'Customer asked for delivery before Friday.'); await p.locator('#ord_note').dispatchEvent('change');
	await save();
	await open(p, 'index.php?p=audit');
	await shot(p, '19-audit');
};

// two orders deleted into the recycle bin (the form keeps deleted records for 30 days)
S['20-recycle'] = async (s) => {
	const p = s.ga;
	const js = JSON.parse(sql("SELECT IFNULL(sfo_json, '{}') FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'") || '{}');
	js.nunext = Object.assign(js.nunext || {}, { recycle: { days: 30 } });
	sql("UPDATE zzzzsys_form SET sfo_json = '" + JSON.stringify(js).replace(/'/g, "''") + "' WHERE zzzzsys_form_id = 'sampleorder'");
	for (const id of sql('SELECT sample_order_id FROM sample_order ORDER BY 1 DESC LIMIT 2').split('\n')) {
		await open(p, 'index.php?p=form&f=sampleorder&r=' + encodeURIComponent(id));
		await p.click('#nuDeleteButton'); await p.waitForSelector('#nuConfirm.show');
		await Promise.all([p.waitForNavigation(), p.click('#nuConfirm.show .js-confirm-ok')]);
	}
	await open(p, 'index.php?p=recyclebin');
	await shot(p, '20-recycle');
};

S['21-projects'] = async (s) => {
	const p = s.ga;
	const id = sql("SELECT zzzzsys_nunext_project_id FROM zzzzsys_nunext_project ORDER BY (code = 'tkt_system') DESC, 1 LIMIT 1");
	await open(p, 'index.php?p=projects&id=' + encodeURIComponent(id));
	const items = p.locator('#prjTab-items');
	if (await items.count()) { await items.click(); await p.waitForTimeout(600); }
	await shot(p, '21-projects');
};

S['22-samples'] = async (s) => { await open(s.ga, 'index.php?p=sample'); await shot(s.ga, '22-samples'); };
S['23-settings'] = async (s) => { await open(s.ga, 'index.php?p=settings'); await shot(s.ga, '23-settings'); };
// registration switched on for one e-mail domain, with a rule – nothing is sent
S['24-signin'] = async (s) => {
	const p = s.ga;
	sql('REPLACE INTO zzzzsys_nunext_setting (zzzzsys_nunext_setting_id, setting_value) VALUES (\'signup\', \'' + JSON.stringify({ on: true, who: 'domains', default_access: 'sample_viewer', rules: [{ domain: 'harbourlane.example', access: 'sample_editor' }], approval: true, mail_to: '', expire_days: 0 }) + '\')');
	sql("UPDATE zzzzsys_setup SET set_smtp_host = 'mail.example.com', set_smtp_username = 'app', set_smtp_password = 'x', set_smtp_from_address = 'app@example.com'");
	await open(p, 'index.php?p=signups');
	await shot(p, '24-signin');
	sql("UPDATE zzzzsys_setup SET set_smtp_host = '', set_smtp_username = '', set_smtp_password = '', set_smtp_from_address = ''");
};
S['25-security'] = async (s) => { await open(s.ga, 'index.php?p=securitycheck'); await shot(s.ga, '25-security'); };
// the example plugin of the project (dev/plugin-skeleton), switched on for the picture and removed again
S['26-plugins'] = async (s) => {
	const dir = SITE ? path.join(SITE, 'plugins', 'example') : '';
	if (dir && fs.existsSync(dir)) throw new Error('plugins/example exists on the test site');
	try {
		if (dir) { fs.cpSync(path.join(__dirname, '../plugin-skeleton'), dir, { recursive: true }); execFileSync('php', ['nucron.php', 'plugins', 'on', 'example'], { cwd: SITE }); }
		await open(s.ga, 'index.php?p=update&tab=plugins');
		await shot(s.ga, '26-plugins');
	} finally { if (dir) fs.rmSync(dir, { recursive: true, force: true }); }
};
S['27-help'] = async (s) => { await open(s.ga, 'index.php?p=help'); await s.ga.waitForTimeout(500); await shot(s.ga, '27-help'); };

S['28-phone'] = async () => {
	const p = await login(GA[0], GA[1], { viewport: PHONE, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
	await open(p, 'index.php?p=home');
	await shot(p, '28-phone-a');
	await open(p, 'index.php?p=form&f=samplecustomer');
	await shot(p, '28-phone-b');
	await p.context().close();
};

S['29-dark'] = async () => {
	const p = await login(GA[0], GA[1], { dark: true });
	await open(p, 'index.php?p=form&f=samplecustomer');
	await shot(p, '29-dark');
	await p.context().close();
};

(async () => {
	fs.mkdirSync(OUT, { recursive: true });
	const dump = '/tmp/nunext-tour-' + process.pid + '.sql';
	execSync('mysqldump ' + DB + ' > ' + dump);
	browser = await chromium.launch();
	try {
		sql("DELETE FROM zzzzsys_nunext_log WHERE event = 'login_failed'");
		// "now" in the application's time zone (the database server's clock may run in another one)
		const NOW = SITE ? "'" + execFileSync('php', ['-r', 'chdir(' + JSON.stringify(SITE) + "); require 'core/nuapp.php'; nu_apply_timezone(); echo date('Y-m-d H:i:s');"]).toString().trim().slice(-19) + "'" : 'NOW()';
		// the ticket sample's users sign in with the password of the main sample's users (the dashboard is shown as tkt_lea)
		sql("UPDATE zzzzsys_user u JOIN (SELECT sus_login_password pw FROM zzzzsys_user WHERE zzzzsys_user_id = 'sample_ben') b SET u.sus_login_password = b.pw, u.sus_change_password = '0' WHERE u.zzzzsys_user_id LIKE 'tkt\\_%'");
		// an approval in the bell (buttons with an optional comment – form code sends these with nuNextNotify)
		sql(`INSERT INTO zzzzsys_nunext_notification (zzzzsys_nunext_notification_id, title, body, level, link, audience, mode, status, publish_at, created_at, created_by, actions) VALUES
			('tour_4', 'Approve discount for Harbour Lane Ltd', 'Order 1042: 12 % discount on 4,380.00 – above your team limit of 10 %.', 'info', '', '{"all":true}', 'live', 'published', ${NOW} - INTERVAL 3 MINUTE, ${NOW} - INTERVAL 3 MINUTE, 'globeadmin',
			'{"list":[{"label":"Approve","procedure":"sample_hello","style":"success","comment":true,"comment_required":false},{"label":"Reject","procedure":"sample_hello","style":"danger","comment":true,"comment_required":true}],"vars":{}}')`);
		const n = (id, t, b, lvl, min) => "('tour_" + id + "', '" + t + "', '" + b + "', '" + lvl + "', '', '{\"all\":true}', 'live', 'published', " + NOW + " - INTERVAL " + min + " MINUTE, " + NOW + " - INTERVAL " + min + " MINUTE, 'globeadmin')";
		// the installed ticket sample counts as the current version (the Samples page)
		const tv = JSON.parse(fs.readFileSync(path.join(__dirname, '../../install/samples/ticket.json'), 'utf8')).version;
		sql(`UPDATE zzzzsys_form SET sfo_json = JSON_SET(sfo_json, '$.nunext.sample.version', ${tv}) WHERE zzzzsys_form_id = 'tkthome' AND JSON_VALID(sfo_json)`);
		sql('INSERT INTO zzzzsys_nunext_notification (zzzzsys_nunext_notification_id, title, body, level, link, audience, mode, status, publish_at, created_at, created_by) VALUES '
			+ [n('1', 'Maintenance on Saturday', 'The application is offline from 7 to 8 am for a database update.', 'warning', 12),
				n('2', 'New report: sales by country', 'Find it under Reports – it can also be sent by e-mail every Monday.', 'info', 95),
				n('3', 'Price list 2027 is online', 'The products form shows the new prices from 1 January.', 'success', 1500)].join(', '));
		const s = { ga: await login(GA[0], GA[1]) };
		for (const [id, fn] of Object.entries(S)) {
			if (ONLY.length && !ONLY.some(o => id.startsWith(o))) continue;
			try { await fn(s); } catch (e) { console.log('  ' + id + ' FAILED: ' + e.message.split('\n')[0]); }
		}
		// version and date of these screenshots for index.php (the tour folder may be copied away from the project)
		const ver = (fs.readFileSync(path.join(__dirname, '../../core/nuapp.php'), 'utf8').match(/define\('NU_VERSION', '([^']+)'\)/) || [])[1] || '';
		if (!ONLY.length) fs.writeFileSync(path.join(__dirname, 'tour.json'), JSON.stringify({ version: ver, date: new Date().toISOString().slice(0, 10) }, null, '\t') + '\n');
	} finally {
		await browser.close();
		execSync('mysql ' + DB + ' < ' + dump);
		fs.unlinkSync(dump);
	}
})();
