/*
 * nuBuilder Next – accessibility scan (0.8.368): axe-core (WCAG 2.2 A / AA; BEST=1 adds axe's best practices) over every page, in light and dark mode, on a tablet
 * (820 px) and a phone (390 px); also: no page wider than the screen, no script error, no error status. MODES=light,phone runs only these.
 *     NODE_PATH=$(npm root -g) BASE=http://127.0.0.1:8099/nunext/ node dev/tests/a11y.js
 * Env: AXE (path of axe.min.js, default ../node_modules/axe-core/axe.min.js – npm install --no-save --prefix .. axe-core@4.10.2),
 * ADMIN_USER / ADMIN_PW, ONLY (routes), LEVEL (impacts that fail: default "critical,serious"), SHOW=1 (print every node).
 * Exit code 1 when a failing impact is found.
 */
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');

const BASE = process.env.BASE || 'http://127.0.0.1:8099/nunext/';
const AXE = process.env.AXE || path.join(__dirname, '..', '..', '..', 'node_modules', 'axe-core', 'axe.min.js');
const GA = [process.env.ADMIN_USER || 'globeadmin', process.env.ADMIN_PW || 'nu'];
const FAIL = (process.env.LEVEL || 'critical,serious').split(',');
const ROUTES = ['login', 'home', 'home&for=*', 'account', 'security', 'password', 'help', 'help&tab=ref', 'tutorial', 'setupwizard', 'gettingready', 'userhelp',
	// users, rights
	'users', 'user&id=new', 'user&id=sample_ben', 'access', 'accesslevel', 'accesslevel&id=sample_editor', 'accesslevel&id=sample_editor&tab=rights', 'permissions', 'permissions&id=new',
	'adminroles', 'adminroles&id=new', 'userfields', 'userfields&id=new', 'sessions',
	// forms, code
	'forms', 'builder&new=1', 'builder&new=1&start=wizard', 'formai', 'dataaccess&f=samplecustomer', 'inspect', 'objectgrid&f=samplecustomer', 'items', 'files', 'formats', 'translations',
	'translations&view=missing', 'procedures', 'procedures&id=new', 'reports', 'reports&id=new', 'sqlbuilder', 'sqlbuilder&id=new', 'prompts', 'projects', 'projects&id=new', 'codesearch', 'codesearch&q=customer&go=1',
	// data
	'import', 'dataexport', 'dataexport&id=new', 'cloner', 'appcloner', 'sample', 'dbreset',
	// messages, integration
	'email', 'email&tab=test', 'email&tab=log', 'emailtemplates', 'notifications', 'notifications&tab=manage', 'notifications&id=new', 'helppages', 'helppages&id=new', 'dashboards', 'dashboards&id=new',
	'webhooks', 'webhooks&id=new', 'aiproviders', 'aiproviders&id=new', 'apiclients', 'apiclients&id=new', 'apiplayground',
	// logs, settings, system
	'log', 'audit', 'recyclebin', 'debug', 'selftest', 'settings', 'settings&s=general', 'settings&s=look', 'settings&s=users', 'settings&s=security', 'settings&s=mail', 'settings&s=data', 'settings&s=logs',
	'settings&s=code', 'settings&s=updates', 'settings&s=forte', 'branding', 'themes', 'securitycheck', 'securitycheck&tab=settings', 'ipaccess', 'externalapps', 'sso', 'signups', 'signups&tab=requests', 'signups&tab=invites',
	'pwpolicy', 'globalcode', 'jquery', 'configfile', 'update', 'update&tab=backups', 'update&tab=history', 'update&tab=libraries', 'update&tab=system', 'update&tab=plugins', 'compat', 'hashfix', 'vendor', 'filemanager',
	// forms at work
	'form&f=samplecustomer', 'form&f=samplecustomer&r=-1', 'form&f=samplecustomer&r=sample_cus_01', 'form&f=samplecustomer&r=sample_cus_01&view=1', 'form&f=sampleorder&r=-1', 'form&f=sampleorder&r=sample_ord_1',
	'form&f=sampleall&r=-1', 'form&f=samplecustomer&print=1', 'form&f=samplecustomer&r=-1&design=1', 'form&f=samplecustomer&design=1'];
const ONLY = (process.env.ONLY || '').split(',').filter(Boolean);
const src = fs.readFileSync(AXE, 'utf8');

async function scan(p) {
	await p.addScriptTag({ content: src });
	return p.evaluate(async (best) => {
		const r = await window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'].concat(best ? ['best-practice'] : []) }, resultTypes: ['violations'] });
		return r.violations.map(v => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.map(n => n.target.join(' ')).slice(0, 6), count: v.nodes.length }));
	}, !!process.env.BEST);
}

(async () => {
	const browser = await chromium.launch();
	const out = {};
	let fail = 0;
	for (const [mode, opt] of [['light', {}], ['dark', { colorScheme: 'dark' }], ['tablet', { viewport: { width: 820, height: 1180 }, isMobile: true, hasTouch: true }],
		['phone', { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true }]].filter(([m]) => !process.env.MODES || process.env.MODES.split(',').includes(m))) {
		const ctx = await browser.newContext(Object.assign({ locale: 'en-GB', viewport: { width: 1300, height: 900 }, bypassCSP: true }, opt));   // axe is injected as a script
		// the theme as a user chooses it (assets/js/nutheme.js reads it before the page is drawn – CodeMirror, charts … follow it)
		await ctx.addInitScript(m => { try { localStorage.setItem('nunext-theme', m === 'dark' ? 'dark' : 'light'); } catch (e) { /* */ } }, mode);
		const p = await ctx.newPage();
		const note = (id, help, page) => { const k = id + '|serious'; (out[k] ??= { v: { id, impact: 'serious', help, nodes: [] }, pages: new Set(), modes: new Set() }).pages.add(page); out[k].modes.add(mode); };
		let cur = 'login';
		p.on('pageerror', e => note('script-error', 'A script of the page fails', cur + ' (' + e.message.slice(0, 120) + ')'));
		p.on('dialog', d => d.accept());
		await p.goto(BASE + 'index.php?p=login');
		for (const v of await scan(p)) { const k = v.id + '|' + v.impact; out[k] ??= { v, pages: new Set(), modes: new Set() }; out[k].pages.add('login'); out[k].modes.add(mode); }
		await p.fill('#username', GA[0]); await p.fill('#password', GA[1]);
		await Promise.all([p.waitForLoadState('networkidle'), p.click('form button[type=submit]:not([name=demo_user])')]);
		for (const r of ROUTES.slice(1)) {
			if (ONLY.length && !ONLY.includes(r)) continue;
			cur = r;
			const res = await p.goto(BASE + 'index.php?p=' + r);
			if (res && res.status() >= 400) note('page-status', 'The page answers with an error', r + ' (' + res.status() + ')');
			await p.waitForLoadState('networkidle'); await p.waitForTimeout(300);
			const width = p.viewportSize().width;                      // nothing wider than the screen, on any device
			const w = await p.evaluate(() => document.documentElement.scrollWidth);
			if (w > width + 2) note('page-wider-than-screen', 'The page scrolls sideways', r + ' (' + w + ' px)');
			for (const v of await scan(p)) {
				const k = v.id + '|' + v.impact;
				out[k] ??= { v, pages: new Set(), modes: new Set() };
				out[k].pages.add(r); out[k].modes.add(mode);
				if (process.env.SHOW === '1') console.log(mode, r, v.id, v.nodes.join(' · '));
			}
		}
		await ctx.close();
	}
	await browser.close();
	const list = Object.values(out).sort((a, b) => ['critical', 'serious', 'moderate', 'minor'].indexOf(a.v.impact) - ['critical', 'serious', 'moderate', 'minor'].indexOf(b.v.impact));
	for (const { v, pages, modes } of list) {
		const bad = FAIL.includes(v.impact);
		if (bad) fail++;
		console.log((bad ? 'FAIL ' : 'note ') + (v.impact || '').padEnd(9) + v.id.padEnd(28) + [...modes].join('/').padEnd(17) + [...pages].slice(0, 8).join(', ') + (pages.size > 8 ? ' … (' + pages.size + ')' : '')
			+ '\n      ' + v.help + (v.nodes.length ? ' – e.g. ' + v.nodes.slice(0, 3).join(' | ') : ''));
	}
	console.log(fail ? fail + ' kind(s) of ' + FAIL.join('/') + ' findings' : 'no ' + FAIL.join('/') + ' findings');
	process.exit(fail ? 1 : 0);
})();
