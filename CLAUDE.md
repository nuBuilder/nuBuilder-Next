# nuBuilder Next – notes for development (also for a new Claude session)

nuBuilder Next ("nuNext") is a modern PHP front end for **nuBuilder 4**. It runs on nuBuilder's own `zzzzsys_*` tables, side by side
with a live nuBuilder on the same database, and adds only its own tables (`zzzzsys_nunext_*`). One owner/developer (not named here – see the rule below).
Short user-facing description and install: `README.md` (0.8.1012, ~500 words: alpha warning, links, what it is, 8 highlights, requirements, install, updating, compatibility, licence – the GitHub front page, keep it short; no table names, variables or internals); the full feature list: `FEATURES.md` (repository only, DEV_ONLY in release.py – one line per feature, grouped by reader);
the full **changelog**: `CHANGELOG.md` (0.8.373; newest first, "Earlier versions (0.2–0.7)" at the end). User documentation (shown in the app, `?p=help`):
one file per page in `docs/pages/`, listed in reading order in `docs/toc.json` (0.8.493; tabs Guide / Code reference). Open points to verify: `TODO.md`. Differences to nuBuilder / not ported: `docs/pages/12-02-porting.htm`.

## Start here (a new session)
1. The owner sends `nunext-dev.zip` (this project, folder `nunext/`) and `nunext-signing.key`: unpack the zip into a work folder, put the key next to
   `nunext/` (never inside, never into a zip). No key → ask for it; without it a release is unsigned.
2. `bash nunext/dev/env/setup.sh` – builds the whole test environment in seconds (MariaDB, nuBuilder Forte, nuBuilder Next on MariaDB and SQLite,
   sample applications, packs, PHPStan, ESLint); `ZAP=1` in front also fetches OWASP ZAP, which a gate needs. See "Test environment".
3. For pushing: a clone of `https://github.com/nuBuilder/nuBuilder-Next.git` next to it as `nubuilder-next/` (the git mirror).
4. Read "Where things stand" at the end of this file, `TODO.md` → "Decisions for the owner", and the newest sections of `CHANGELOG.md`.

**The everyday loop:** change → `bash dev/env/e2e.sh <tests of the area>` (syncs the code by itself) → a look in the browser → docs, TODO.md, a line
under "Where things stand" → `python3 dev/release.py <version> "<title>" ../notes.txt` → `php dev/inspect.php ../testenv/nub/nunext ../nunext.zip`
→ send `nunext.zip` and `nunext-dev.zip`. **Gate:** docs and translations first, the CI's SQLite list (`SQLITE=1 bash dev/env/e2e.sh $(grep -v '^#' dev/tests/e2e/sqlite.txt | paste -sd,)` – the gate itself runs on MariaDB only), "Since the gate" list moved to dev/HISTORY.md, then
`bash dev/env/gate.sh start <version> ../gate.txt`, `… gate.sh wait` until ENDED, inspect, push, wait for GitHub's run (`gh run view`), zips. A test that fails is looked into, not just
run again; the runner itself repeats a test once, and says so, when only the browser lost a navigation.

## How work is delivered
- Every request ends as a **new version**: bump, changelog, manifest, zips sent to the owner, who installs `nunext.zip` with Admin
  tools → *Update*. Version scheme 0.8.x, one step per delivery (0.8.201 → 0.8.202).
- Use **`python3 dev/release.py <version> "<title>" <changes.txt>`** – checks (php -l of all files, check_lang, `dev/tests/run.php`,
  PHPStan (level 5 + baseline) if `../phpstan.phar` exists, ESLint if `../node_modules/eslint` exists (unused variables = warnings, 0.8.1349) – see "Test environment"), README title, CHANGELOG.md
  section, `NU_VERSION`, the manifest (hashes of every **deployed** file + the `changes` entry), the Ed25519 signature and
  two zips: **`../nunext.zip`** (install package: without CLAUDE.md, TODO.md, .gitignore, .deepsource.toml, dev/, .github/ – these are readable on a web
  server) and **`../nunext-dev.zip`** (everything). Send both; the owner sends `nunext-dev.zip` to the next session.
- **Signing key**: `../nunext-signing.key` (outside the project, never in a zip; also `$NUNEXT_SIGNING_KEY` or `~/.nunext-signing.key`).
  The owner keeps it and uploads it with the dev zip – put it next to the project folder. Without it the release is unsigned (the
  update page warns). Public key: `NuUpdate::SIGN_PUBLIC`. Several requests in one turn can share one version.
- **Library packs in nunext.zip** (`_install/`, built from `dev/libsrc/<slot>/` – today PHPMailer): release.py warns when a version differs
  from the GitHub release `libraries` (0.8.625) – then build the pack + a new signed index with `php dev/libpack.php <out>
  ../nunext-signing.key <slot>=dev/libsrc/<slot> --keep=<libraries.json from GitHub>` and give both to the owner to upload.
- Before releasing also: a test in the browser (see "Test environment"), and after it **`php dev/inspect.php <test installation>
  ../nunext.zip`** (= `NuUpdate::inspect`): `ok=true`, the new version, `signature=valid`, `errors=[]`.
- **Fast releases, gate on request (0.8.389, the owner's rule):** a normal request ends with a FAST release – `dev/release.py` WITHOUT
  `--gate` (php -l, check_lang, unit tests, PHPStan, ESLint; browser suites skipped; manifest `"gated": false` → the update page shows
  "Not fully tested") plus the e2e tests of the changed areas (`ONLY=…`) and a browser look; both zips are sent. **Push only on "push" or with a gate (the owner, 0.8.1372;
  0.8.1369–0.8.1371 pushed every release):** a fast release is NOT pushed. When the owner says **"push"**: after `dev/inspect.php` sync to
  the git mirror (`rsync -a --delete --exclude .git --filter=':- .gitignore' nunext/ nubuilder-next/`), commit "<version>: <title>" (author
  below + attribution lines; FIRST run `git -C nubuilder-next remote set-url origin https://github.com/nuBuilder/nuBuilder-Next.git` every time – the session's clone comes with the old lower-case address; set it silently, never report the "repository moved" message to the owner) and
  `git push origin main`; `main` = what was pushed last (update page *Get branch main*), so it stays on gated or explicitly pushed versions.
  **Before every gate also bring the translations of the documentation up to date** (the owner, 0.8.1685: `php dev/doclang.php prune`, then `export` / translate / `import` for every language whose `status` is not complete for the pages already translated). **Before every gate (the owner's rule, 0.8.549): bring the documentation up to date first** – the help pages of everything changed
  since the last gate (`docs/pages/`), FEATURES.md (new features as one line each), README.md (only when a highlight, requirement or install step changes), this file ("Where things stand", architecture,
  conventions), TODO.md (remove what is done) and the tutorial where it is affected – then run the gate, so the push carries current docs.
  Only when the owner says **"gate"**: a new version with `python3 dev/release.py <version> "<title>" <file> --gate` (full gate: smoke,
  all e2e, compat, ZAP when ../zap exists; manifest `"gated": true`, `last_gate`), then sync to the git mirror, commit and `git push origin main` (everything since
  the last gate). **Commit author** (the owner, 0.8.1346): `nuBuilder Next <noreply@nubuilder.com>` –
  `git -c user.name="nuBuilder Next" -c user.email="noreply@nubuilder.com" commit …`, plus the attribution lines. **Account without a GitHub connection (since 0.8.451, the owner's rule):** a gate runs the full test
  suite locally and releases with `--gate`, but nothing is synced, committed or pushed; do **not** remind the owner about gates
  (release.py only prints the count).
- **GitHub release** (the owner creates it by hand after a gate): when asked for the tag / release notes, follow
  **`dev/release-notes.md`** – release settings (tag `v<version>`, title, only `nunext.zip`, pre-release), the structure of the notes
  (link to CHANGELOG.md, alpha note, Highlights, Security, After updating) and an example; it records the last published release –
  update that line once the owner has published.

### Checklist for every request (the usual flow)
1. Starting a session: "Start here" above.
2. Short request → build it; "suggest …" → numbered options with a recommendation and wait; "do recommendations" / "ok all" → build.
3. New texts: write a JSON file and run `python3 dev/lang_add.py texts.json` (all eleven languages in one go, after an anchor key),
   then `php dev/lang_variants.php` and `php dev/check_lang.php`. Never edit `lang/en-US.php` / `lang/de-CH.php`.
4. Sync to the test site, test in the browser (Playwright), look at screenshots; run `dev/tests/smoke.js` and the end-to-end suite
   `BASE=http://127.0.0.1:8099/nunext/ DB="-unu -pnu nutest" PKG=../nunext.zip NODE_PATH=$(npm root -g) node dev/tests/e2e.js`
   (113 tests in 0.8.484: forms, sub-forms, nuBuilder hooks, lookups, permission items, rights, admin roles, demo mode (needs SITE=<site folder>),
   login links, user import, audit, notifications, list views, favourites, branding, dashboards, login limit, CSV import, update check, self-test, CSRF …;
   it saves the whole database first and puts it back – `ONLY=name1,name2` runs single tests). Add a test for every new feature (in `dev/tests/e2e/<area>.js`, see Conventions).
   The test site runs with `$nuConfigDevMode = true`, so the in-app self-test (`?p=selftest`, core/nuselftest.php) runs too.
   **Cross-tests against nuBuilder itself** (0.8.364): `NUB=http://127.0.0.1:8099/ BASE=…/nunext/ DB=… node dev/tests/compat.js` – real
   nuBuilder 4.9 and nuBuilder Next on the same database: browse / edit / save-without-change for EVERY application form (so it also
   runs against a copy of a real nuBuilder database), typed input → same row, sub-form rows across both, reports, and the metadata
   editors (user, access level, procedure, SQL builder, report designer, permission item, e-mail template, form builder): a save
   without a change must leave nuBuilder's rows as they were. Accepted differences: `dev/tests/compat-known.json` (each with a reason).
   **Release gate** (`--gate`, only when the owner says "gate"): with `NUNEXT_TEST_SITE=<site folder> NUNEXT_TEST_BASE=<url> NUNEXT_TEST_NUB=<nuBuilder url>`
   set, `dev/release.py --gate` syncs the code and runs smoke, e2e, compat and the installer wizard (dev/tests/install.js, 0.8.1397 – NUB_DIR = the
   site's parent folder, DUMP = its nubuilder4.sql; NUNEXT_TEST_INSTALL=0 skips it) – a failing test stops the release. Set them in every session.
   **Large data** (0.8.366): `SITE=<site> node dev/tests/load.js` fills 500 users, 100,000 customers / orders (300,000 items), 100,000 audit
   rows, 1,000 notifications, 200,000 log rows, times ~25 pages + the bell (budgets 1500 ms / 150 ms) and prints MariaDB's slow / no-index
   queries; puts the database back. ~3 minutes – start it in the background (`setsid nohup … > log &`; the shell call stops after 10
   minutes and a stopped run leaves the data: restore the dump it names, kill a still running query first). In release.py: NUNEXT_TEST_LOAD=1.
   Result 0.8.366 (MariaDB 10.11, PHP built-in server): every page ≤ 330 ms, bell 8 ms. Sub-form link columns need an index
   (`NuDDL::ensureIndex`, set by the form builder and the sample application).
   **Accessibility** (0.8.368): `node dev/tests/a11y.js` – axe-core (WCAG 2.1 A/AA) on 122 pages in light, dark, tablet and phone (MODES / ONLY limit it; theme set like a user:
   localStorage nunext-theme before the page) and phone width (390 px: nothing wider than the screen); critical / serious fail.
   axe-core: `npm install --no-save --prefix .. axe-core@4.10.2`. In release.py: NUNEXT_TEST_A11Y=1. Rules that keep it green:
   colours in the "accessibility" blocks at the end of nuapp.css (4.5:1), assets/js/nuapp.js names unnamed fields (label, sub-form
   column title, lookup) and makes scrolling boxes focusable – new pages need nothing extra; icons with aria-label need role="img".
   **PHPStan level 5** (0.8.1719; level 4 since 0.8.1353) with `dev/phpstan-baseline.neon` = the findings of the older code
   (all false alarms of the kind described in dev/phpstan.neon) – new code must be clean at level 5; renew the baseline only after
   checking each new entry (command in dev/phpstan.neon).
   **Database statements per page** (0.8.1341): `BASE=… DB=… node dev/tests/perf.js` – needs developer mode (`#nuPerf`), the sample application
   and the user sample_anna; fails when a page asks more than its budget × 1.15 + 2 (`dev/tests/perf-budget.json`, `--write` to renew).
5. Put the test database back as it was: what a test by hand changed (`mysqldump` of the tables before, restored after).
6. Docs (the matching page in `docs/pages/`, see `docs/toc.json`), tutorial, `TODO.md`, this file when the architecture changes.
7. Changelog text in a scratch file ("- " bullets, continuation lines indented by two spaces) → `python3 dev/release.py 0.8.x "Title" file`.
8. `php dev/inspect.php <site> ../nunext.zip`, then send **both** `../nunext.zip` and `../nunext-dev.zip`; answer with a short
   summary of what changed (no step-by-step recap).

### Reviewing code and testing (the owner, 1 Jan 2027)
Green tests only show that things work when everything goes well, one step after the other. A review ("thorough review", before a gate of a new area) and
the tests of every feature that saves, deletes, moves or loads data also go through this list – in the running program, not only in the code:
1. **Late answer**: hold a request back (`page.route` + a pause) and go on working: other record, folder, search, file. The old answer must not touch the new place.
2. **Changed place**: a dialogue stays open while the page below changes – the action must hit what the dialogue named.
3. **Lost answer**: the server did the work, the browser never heard of it (`r.fetch()` then `r.abort()`) – the repeat must not do it twice nor report a failure.
4. **Two at once**: double click, two tabs, two users at the same moment (two processes with a common start time).
5. **Half done**: entry 2 of 3 fails; the disk is full; a folder is missing or read only – what is left, what is logged, what is the user told? Never delete for good
   because the safe way is not available.
6. **Same names and large numbers**: duplicates from different folders, upper / lower case, one more than the limit.
Every finding gets a test of its own that fails on the old code. Examples: e2e save_one_at_a_time, file_manager_late_answer, file_manager_slow_net; "File Manager" in dev/tests/run.php.

### A new feature usually touches
own tables → `NuSchema::TABLES` in core/nuinfra.php (bump `NuSchema::VERSION`; missing columns are added automatically) · a database
step → `NuMigrate::steps()` + `NuMigrate::CHANGES` in core/nuupdate.php · a class-only file → `NU_AUTOLOAD` in core/nuapp.php · a page →
`$routes` in index.php + pages/nu<route>.php (JSON routes `['json' => true]`) · read-only POST actions for demo visitors →
`NuDemo::READ_POSTS` · an admin right → `NuAdmin::RIGHTS` · a start page tile → `NuHome::catalog()`, `TILE_RIGHTS`, `PAGES`, `PAGE_TILE`
(and `subTiles()` / `actions()` for ▾ menus) · a system list → `NuListDefs` (+ `LISTS`) · a pseudo form for access levels → `NuAcl::FORM_*`
· clean-up → a step in `NuHousekeeping::run()` · PHP API for form code → core/form/nuphp_api.php · REST → `NuApi` routes +
`NuApiClient::SCOPES` · log events → `ev_*` texts · JS in `assets/js/<page>.js` (strict CSP) · a PHP function for form code (core/form/nuphp_*.php) or a JS `api('…')` →
an entry in `docs/nunext-functions.json` (Help → function references, core/nufnref.php; dev/tests/run.php fails otherwise) · a library
pack → `NuLibs::SLOTS` (with `url` = its repository) + `BY_NAME` + `detectVersion()` + `selfTest()`, `LIB_SLOTS` in dev/release.py, a row in `NuSecurity::libraries()`, the
use map in `NuLibraries::all()`, text `upd_libuse_*`, the slot list in dev/libpack.php and the table in the help (#copy-files). Each entry needs
an example `e`, parameter descriptions `p` {name: text} and – when it returns a value – a sample result `x` (0.8.456: PHP / JavaScript tabs,
wiki-style cards with signature, parameters, returns, example, result / console.log(), "Also see"; NuFnRef::tabs() / entry(), nuhelp.js fnTab / reveal).

## The owner's standing rules
- **No names from the owner's own applications** (customers, projects, clients, table names, object ids, labels, custom CSS class names of forms the owner sends for debugging, the content of screenshots) in any file – changelog, tests, fixtures, comments, docs; describe changes in general terms ("object type content box", "custom classes of the form") and use neutral names (0.8.918 / 0.8.920).
- **No personal details of the developer** (name, e-mail, etc.) in any file of the project – code, docs, README, CLAUDE.md,
  changelog, manifest, comments. Refer to "the owner" / "the developer".
- **Files the owner attaches are confidential** (SQL dumps, forms, private apps, screenshots, letters of testers): nothing of them goes into the project –
  not in the changelog, README, docs, tests, comments or commit messages; also no names of testers or users who reported something. Write only what was
  fixed (behaviour, missing function), and call a comparison "another Forte database". Imported databases must never send e-mails.
- **How the owner works:** often on the phone, short messages. "Suggest …" / "Suggestions?" = numbered options with a recommendation, then wait;
  "do recommendations" / "build" = build them; "I'll decide later" = one point in TODO.md → "Decisions for the owner". A mockup first when asked for one.
  Unclear or risky requests: ask before building, name risks and the better alternative. Answers and forum texts for users are written to be pasted as they are.
- **Model:** the owner picks the model of the session and wants to be told when it changes. Helper agents only for translations (Sonnet is agreed).
- **Always update the changelog** (CHANGELOG.md section `## 0.8.x – title` + manifest `changes`, both via `dev/release.py`) and **bump the
  version**, unless the owner says otherwise.
- **All texts in all eleven languages** (`lang/en, de, fr, it, es, pt, nl, pl, ru, zh, ar.php`; Arabic is right to left). No hard-coded
  UI text. New keys go next to related keys in every file; `dev/check_lang.php` must report "all languages complete".
  **English is British** (`lang/en.php` = en-GB: colour, customise, cancelled); `lang/en-US.php` is GENERATED from it by
  `dev/lang_variants.php` (word list, run by release.py – never edit it), `lang/en-AU.php` is a hand-kept overlay (usually empty).
  Variants: `NU_LANG_VARIANTS`, `nu_lang()` stays 'en' / 'de', `nu_lang_variant()` / `nu_lang_choice()` = en-GB / en-AU / en-US,
  de-DE / de-CH (0.8.314 / 0.8.315).
- **Product names:** nuBuilder 4.x is "nuBuilder Forte" in all texts (docs: "nuBuilder Forte (4.x)" at the first mention of a page, "nuBuilder Forte 4.9" for a version); plain "nuBuilder" only where both products are meant. Code identifiers, paths and field names stay unchanged. Settings, tables and code areas both products use are nuBuilder Next's too: call them "setting $nuConfig…", "Shared settings" (the section of zzzzsys_config, route ?s=forte), "the table zzzzsys_… (shared with nuBuilder Forte)", "header, style and include of the form pages" – not "nuBuilder Forte's setting / Setup" (0.8.801); name Forte only for compatibility, migration or what really differs.
- **Update the docs** (write English only – translations in docs/lang/ follow before a gate, dev/doclang.php; the matching page in `docs/pages/` – a new page = a new file + an entry in `docs/toc.json`; mark advanced topics
  with `data-level="advanced"` and passages that only add a column name, an internal, an exception or a difference to Forte with `data-level="detail"` (0.8.884); **no version numbers in the text** – history is CHANGELOG.md; page template and rules in the comment of toc.json), the **tutorial** (`docs/nunext-tutorial.htm`, 0.8.328 – lessons for the
  globeadmin, structure in its header comment; lesson ids are progress keys, never rename them) and **`TODO.md`** when relevant; remove TODO points that are done or
  outdated. **TODO.md is grouped by topic** (0.8.909, the owner: never by release): `## <topic>` (Decisions, SQL Server, Live server, Sign-in and security, Forms and design mode, Lists …) and
  one point per item `- [ ] **Short title** (0.8.x) – details`; a new "please verify" goes into its topic, not into a new section. The README stays short (what it is, requirements, install, updating, compatibility,
  licence) – new features are described in the CHANGELOG.md section of their version, in the docs and as one line in FEATURES.md (0.8.1012, the owner).
- **Upgrade baseline 0.8.321** (not released yet; both servers were on 0.8.321): no upgrade paths from earlier nuBuilder Next versions
  (old table names, old stored formats, old cookies, obsolete-file list – removed in 0.8.322). New migration steps and conversions are
  written for versions from the baseline on; the owner says when to move the baseline and drop the paths below it. nuBuilder
  compatibility (old nuBuilder databases, md5 passwords, missing nuBuilder tables) is NOT upgrade code and stays.
- **Do not add new variables to `nuconfig-sample.php`** unless asked.
- **Existing nuBuilder Forte databases are allowed** (0.8.1008, the owner; blocked 0.8.380–0.8.1007): the installer accepts a database with
  Forte's tables after the tick `backup_ack` (#insBackup: back up database + files, e.g. phpMyAdmin / Adminer / mysqldump) plus the
  integrity check; a hand-written nuconfig.php on a Forte database not set up yet shows #nuLoginBackup on the sign-in page
  (`NuInstall::backupNeeded()`) until the globeadmin's first sign-in adds the own tables. `db_origin` ('nunext' / 'legacy' / 'nubuilder')
  is still recorded; `$nuConfigAllowExistingNuDB` and the marker `_install/allow-existing-db` are no longer read. e2e `existing_db`,
  `gap_schema`, dev/tests/install.js (second part).
- **nuBuilder compatibility first**: same tables, same JSON formats (reports, SQL builder, form layouts), same PHP/JS function names
  and results as nuBuilder 4.9 – a form or report must keep working in nuBuilder. `dev/tests/compat.js` checks it against nuBuilder
  itself (0.8.364). Rules found that way: nuBuilder writes only EDITED fields (a new record's untouched empty field stays NULL –
  nuruntime.js `untouchedNew`; NuDB::update skips unchanged columns of nuBuilder's zzzzsys_ tables, NULL = ''); posted line ends are
  LF (index.php); child rows keep their ids (SQL builder clauses); JSON keeps the stored value types (report layout: `NuReport::keepTypes`,
  borderWidth / fontSize as text); negative numbers `€ -99,95` (minus after the prefix).
- **Main buttons on the left** (the owner, 0.8.1493): the mouse is usually on the left – put Next / Save / the main action of a bar at the
  left, next to Back, not pushed to the right edge (the setup wizard's bar: Back · Next · steps).
- Explanatory texts under fields are usually not wanted any more: show them as **tooltip of an (i) icon** next to the label
  (pattern below). The owner asks for this field by field.
- Requests are short; ask only when a wrong guess is expensive. When the plan has several parts the answer is often "ok all".
- **No effort or time estimates** in suggestions or answers (no "one to two weeks", "S / M / L", "a day of work") – the work is done by AI
  and goes much faster; describe scope and steps instead.
- On "suggest how …": give concrete proposals with numbered options (A/B/C … with 1/2/3) and a recommendation; implement the one picked
  ("do recommendations" = the recommended ones). Answers to the owner are short: what changed, where, what to verify.
- Every delivery: both zips are sent with the file tool, also when only docs changed.
- **German** (0.8.315): `lang/de.php` is German German (de-DE: ß – außerhalb, Größe – and „quotes“); `lang/de-CH.php` (Swiss: ss, «»)
  is GENERATED from it by `dev/lang_variants.php` – never edit it. Neutral wording, no "Sie".

## Architecture
```
index.php            router: ?p=<route> → pages/nu<route>.php ($routes list with json/public flags), CSRF check on every POST,
                     login guard, maintenance mode, demo-mode guard. nuBuilder auto login ?u=… → pages/nuautologin.php
api.php              REST API entry (api.php/v1/…) → core/nuapi.php
core/nuapp.php       NU_VERSION, NU_AUTOLOAD (feature classes loaded on first use – add new class-only files there), requires the
                     rest, config (nu_config / nu_cfg), security headers + CSP, strict sessions (cookie path = folder), helpers
core/nudb.php        NuDB: PDO wrapper for mysql, sqlsrv and sqlite (0.8.1521): run/all/one/value/insert/update/delete/page,
                     tableExists, ident(), quote(), session(); every query passes NuDemo::check(); NuDB::$statements / $nanos count what a
                     request asked (shown in developer mode, see "Performance"). NuMemo (same file, 0.8.1341): values of ONE request –
                     NuMemo::get(key, [tables], loader) / put / has; a write through NuDB that names one of the tables drops them ('*' = any
                     write), a rollback after a write forgets all, NuDB::pdo() switches it off (the raw connection is out of sight)
core/nusqlite.php    NuSqlite (0.8.1521): SQLite as a third database – setup() (WAL, busy timeout, PHP functions for MySQL's, NOCASE = case +
                     accent insensitive, LIKE with backslash escape), prepare() in NuDB::run / exec: MySQL's SQL translated at run time
                     (strings by MySQL's rules – "…" = string, backslash escapes; INSERT IGNORE, ON DUPLICATE KEY, INTERVAL, GROUP_CONCAT,
                     information_schema as sub-queries, SHOW / DESCRIBE, CREATE / ALTER TABLE incl. table rebuilds, DROP of views), fromDump()
                     for imports (NuSqlImport); own SQLite-only SQL quotes names with backticks (NuDB::quoteName) and escapes LIKE with '!',
                     never "name" or '\' (both would be read as MySQL strings); UPDATE / DELETE … JOIN (one target table → rowid sub-query) and
                     user variables (@x → nu_var_get / nu_var_set, NuSqlite::$vars per request) translated. Not on SQLite: phpMyAdmin,
                     InnoDB conversion, routines. Backups of the whole database also hold db/database.sqlite (NuUpdate::DB_FILE_ENTRY,
                     VACUUM INTO), restore prefers it (NuSqlDump::extractFile / loadFile); NuSqlite::mysqlCreate + NuSqlDump option mysql =
                     a dump MySQL imports (App cloner from SQLite, Move to MySQL / MariaDB = NuAppCloner::moveToMysql)
core/nuauth.php      login, sessions (cookie nunext), password hashing (bcrypt, md5 upgrade; md5 storage while $nuUseMd5PasswordHash is on,
                     NuAuth::md5Storage), NuAuth::user(), loginToken() (one-time login links), demo globeadmin sessions (via 'demo_ga')
core/nuacl.php       rights from zzzzsys_access_form; constants FORM_* = nuBuilder's system form ids (nuuser, nuaccess, nuform …)
core/nuinfra.php     own tables (NuSchema::ensure/create; 0.8.462 gap analysis B2: ensure() changes the database only when mayChange() –
                     CLI, NuSchema::allow() (installer, the globeadmin's sign-in in NuAuth::start), or present() + a signed-in session and
                     not NuInstall::existingBlocked() (also true before the set-up on a database with nuBuilder's tables); NuAuth::startupHook
                     refuses other users with login_not_ready while !present(); e2e gap_schema), NuLog::write(event, object, recordId, details), tokens, sessions,
                     nu_client_ip() (last X-Forwarded-For entry), nu_https() (also behind a TLS proxy), nu_base_url()
core/nusecurity.php  NuSecurity (0.8.207): security settings (JSON row 'security'), login rate limit (counted in the log),
                     admin-equivalent rights (ADMIN_FORMS / restricted()), password confirmation (requireRecentAuth), protectDir,
                     secret masking (secretName, demoMask – also sus_json secrets), library versions, checks() for ?p=securitycheck,
                     mailBaseUrl(), reauthMinutes() (longer in developer mode: setting reauth_minutes_dev), setting login_token
core/nuhousekeeping.php  purges (tokens, sessions, API rows, log retention, temp files, API report PDFs) and the demo data reset –
                     nucron.php (CLI) or now and then a page view
core/nudemo.php      demo mode: users ($nuConfigDemoUser) and nuBuilder's demo globeadmin ($nuConfigIsDemo, gaDemo()), request / JSON / database
                     guards, HIDDEN_TABLES + touchesHidden() for typed SQL, save limit (SAVES_PER_HOUR 10 per IP, 100 overall)
core/nudemodata.php  demo data snapshot (backup folder, demo-snapshot.json) and reset of the allowed forms' tables (setting 'demo_reset')
core/nuaudit.php     audit trail (zzzzsys_nunext_audit, one row per changed column, change_id per save): begin()/record()/end() around
                     NuRecord::save/delete (sub-form rows too, form_id = the form the change was made in) and NuImport::run; settings row
                     'audit' {on, keep_days, exclude} (on defaults to $nuConfigLogRecordChanges, replaces the log's record_* events);
                     history(), restore() (value only while unchanged since, deleted row only while the key is free), purge() (housekeeping);
                     pages ?p=audit (NuListDefs 'audit', pseudo form nunextaudit, admin right 'audit') and ?p=audithistory&f=&r=
core/nunotify.php    notification centre (0.8.357): zzzzsys_nunext_notification (+ _user: recipient / read / hidden / confirmed per user), audience JSON
                     {all, users, departments, teams, positions, access}, mode live (matched when read) / fixed (stored at publishing, always for
                     must_confirm); senders: globeadmin, admin right 'notifications' = change, permission items NUNEXT_NOTIFY / NUNEXT_NOTIFY_OWN (own
                     department / team); the bell = nu_bell() in core/nulayout.php + assets/js/nunotify.js (polls ?p=notifyapi every 60 s; GET does not
                     refresh the idle time – NU_PASSIVE), pages/nunotifications.php (mine / manage / edit / receipts), nuNextNotify(), API /v1/notifications
core/nuselftest.php  self-test (?p=selftest, developer mode only): integration checks in groups system / data / forms / rights / features;
                     form checks write into the sample application and clean up (also audit rows); new checks = entries in checks()
core/nudbreset.php   Reset database (0.8.628, ?p=dbreset + `php nucron.php reset --sql=<file> [--check] [--backup] [--sample] --yes`, globeadmin
                     + MySQL / SQL Server; no developer mode needed since 0.8.1488): drops ALL tables / views, imports a nuBuilder Forte SQL file (NuInstall::checkDump($sql, true) = any table,
                     importSql), upgradeTo49, then as nu_install_finish (NuSchema, origin 'nunext', security defaults, NuMigrate); session re-touched
core/nudbstate.php   NuDbState (0.8.645): is the database ready? check() → ok / empty (no zzzzsys_form/_user/_access/_setup) / partial (a table of
                     the install scripts missing) / old (MySQL: a column of install/nubuilder49_tables.sql missing = Forte < 4.9); ready() cached in
                     the session (nu_db_ready = version|host|db). index.php: globeadmin → ?p=dbsetup (pages/nudbsetup.php, public route: globeadmin
                     or setup token / install.allow; empty → install scripts or Forte dump + upgradeTo49, partial → scripts again (IF NOT EXISTS /
                     INSERT IGNORE), old → explained only; setUp() then NuSettings / NuSchema / origin nunext / NuMigrate), others 503; NuAuth::login
                     refuses non-globeadmins (login_not_ready), NuAuth::start creates own tables only when ready; login hint #nuLoginDbSetup; e2e db_setup
core/nutheme.php     Themes (0.8.632, ?p=themes, admin right branding): KEYS (colours light + dark, selects, ranges), 5 BUILTIN ('b:<id>'), own in
                     zzzzsys_nunext_theme (vals {v, d}, step 0027 – Branding's accent → "My theme"); setting 'theme' {default, levels, user_choice,
                     allowed}, own pick sus_json NUNEXT_THEME / theme_ga / session; css() = variables (--nu-btn-*, --nu-input-*, --nu-fbtn-*,
                     --nu-nav-*, Bootstrap vars) + rules, served ?p=brand&a=theme&t=<id>&v= (nu_head after branding, before Global CSS);
                     light block :root:not([data-bs-theme=dark]) – never bare :root (would beat the dark values); editor preview iframe
                     ?p=themes&preview=1 (frame-ancestors 'self') with t=draft from the session (POST JSON action=draft); e2e themes
core/nulogintoken.php nuBuilder's single-use LOGIN_TOKEN in sus_json (+ LOGIN_TOKEN_EXPIRES): create, link, rotate (compare and swap), clear
core/nulistview.php  list views of the system lists (NuListView: prepare/card/page, views, editor, defaults); core/nulistdefs.php the lists
                     (columns, filters, card layout, SQL) – a new system list is a NuListDefs entry, not hand-written HTML
core/nuhome.php      start page: tiles, Ctrl+K search, saved layouts (list_key 'home' in zzzzsys_nunext_list_view); view (0.8.420, View panel):
                     layout key view {style, desc, nav, density, icon, … tabStyle, sizes.tablet / sizes.phone} – cleanView / legacyView (layouts
                     without view: size + display) / compat (size + display derived on every save); personal views per layout (overlays /
                     setOverlay: sus_json NUNEXT_HOME_VIEW, setting home_view_ga, session for demo) – POST view_me / view_me_clear (everyone),
                     view_layout (editable layout only); one tile markup for all styles (pages/nuhome.php), classes + container queries in
                     assets/css/nuhome.css, precedence / panel / tooltips in assets/js/nuhome.js; e2e home_view
                     user start pages (0.8.425): users without an admin role get the tile page too – NuHome::forLevel(access, preview)
                     switches the class: list key home_user (access_ids [access id] or ["*"] = default; userLayouts(): own > default >
                     autoLayout() = forms + reports of the level), own tiles only (userOnly(); kinds form, report, procedure, url, page in
                     USER_PAGES), cond {permission, team, department, position} on tiles and groups (cleanCond / condOk – not applied in the
                     editor preview), user overlay fav / hide (setMine, POST mine / mine_clear, Personalise in nuhome.js); editor
                     ?p=home&for=<id|*> with the right homelayout (link on the access level form, sub tile s_user_home), resetLevel();
                     procedure tiles run through ?p=home&run=<id> (NuPhp rights); hook nu_home_user (NuHomeHook::useUserPage,
                     #HOME_PAGE# / #HOME_ACCESS#); "My forms and rights" only while acting as the user; e2e home_user
core/nuhomehook.php  start page hooks (0.8.378): procedure nu_home runs while the tile page is built (pages/nuhome.php: NuHomeHook::run +
                     apply); PHP functions nuHomeSetBadge / SetHint / HideTile / AddGroup / AddTile (x_ keys, NuHome::cleanTile) / Banner /
                     SetData / Cache in core/form/nuphp_api.php; errors → page without changes + alert for the globeadmin + Debug results;
                     off: $nuConfigHomeHooks = false (settings row, step 0013), ?safe=1 (globeadmin); JavaScript (0.8.379): the procedure's sph_javascript served by
                     ?p=homejs&v=<hash> (pages/nuhomejs.php, NuHomeHook::serveJs) after nuhome.js, which exposes window.nuHome (on / off / tiles /
                     tile / data; tile objects from the data-nu-* attributes of the tile markup)
core/nuincludes.php  NuIncludes (0.8.443/0.8.444): $nuConfigIncludeJS / CSS / PHP (nuBuilder Next's folder, then nuBuilder's), Setup → Include
                     elements (setupElements), CSP sources for form pages, missing() for the Security check; page ?p=globalcode
                     (pages/nuglobalcode.php, admin right globalcode) edits set_header / set_style / set_include. Tabs that a script opens
                     after loading: data-nu-tab-restore (hidden by nutheme.js until DOMContentLoaded, 0.8.444)
core/numailoauth.php NuMailOAuth (0.8.445): SMTP login with OAuth 2 (auth type XOAUTH2) – Google / Microsoft 365 / other; settings row mail_oauth
                     (secrets sealed with $nuConfigSecretKey, else "plain:"), consent via pages/numailoauth.php (?p=mailoauth&go=1 → meta refresh,
                     because form-action 'self' blocks a POST redirect to another site; back at oauth.php = p=mailoauth), token refresh in
                     accessToken(), PHPMailer token provider core/numailoauthtoken.php; NuMailer::send / check use it; e2e mail_oauth with
                     dev/tests/fakeoauth.py + fakesmtp.py (XOAUTH2)
core/nuuserfields.php NuUserFields (0.8.454): custom user fields – definitions zzzzsys_nunext_user_field (step 0019), values
                     zzzzsys_nunext_user_ext (one row per user, one REAL column per field, made with NuDDL in the collation of zzzzsys_user –
                     joinable USING (zzzzsys_user_id)); page ?p=userfields (admin right userfields, CSV of a field before deleting), user form
                     card Additional fields below Person on General (0.8.591, was a tab; type in brackets), ?p=account (My account: edit_by 'user'), users list columns / filters (NuListDefs, in_list), CSV import,
                     #USER_<CODE># (NuHash), nuNextUserField / nuNextSetUserField (PHP), nuNextUserField (JS, N.user.fields), REST "fields",
                     start page cond.fields; e2e user_fields
core/nuuseraccess.php NuUserAccess (0.8.585): additional access levels per user – zzzzsys_nunext_user_access (user_id, access_id, valid_until,
                     step 0025); levels() = main + active extras; NuAcl::rightsOf combines them (any level grants; no_edits only when all
                     say so); inSql() for zzzzsys_access_php / _report / _form queries (procedures, reports, forms list, auto start page,
                     dashboards), NuAuth::levels2fa (2FA when any level asks); main level only: start page layout, list views, field
                     access by level, #ACCESS_LEVEL_ID#; user form rows xa_acc[] / xa_until[], access level Users card badge, delete
                     blocked while in use, compat G10; e2e user_extra_access. New code that checks rights by access level uses levels()
core/nuuserhome.php  NuUserHome (0.8.602): nuBuilder Forte's User Home (launch form nuuserhome) – New form wizard "After creating"
                     (NuBuilderGen::create: user_home → addButton() = Forte's nuFFInsertRunButton rows on tab nufastforms; levels →
                     grantLevels() all rights + NuHome::addFormTile on saved user layouts), start page tile 'userhome', NuAcl: view when
                     a level has it as home form (isHomeOf), NuHome::autoLayout shows it; e2e user_home
                     ensure() (0.8.618): creates the form + tabs Main / Fast Forms from install/nuuserhome.json (Forte 4.9's rows) when
                     missing – step 0026 and every NuMigrate::run (installation, each update); e2e user_home_ensure
                     builder (0.8.605): NuFormMeta::isUserHome() – tabs, objects, events, Before Edit editable (also drafts), form
                     settings / other code / browse / delete refused in pages/nubuilderapi.php, the client entry userhome in design mode (nudesign.js; was D.partial of the builder); e2e userhome_builder
core/nuupload.php    NuUpload (0.8.459): uploads of nuBuilder's file objects with target "File System" (sob_input_file_target 1) with Uppy –
                     NuRender::isUppy / uppyField (div + the object's HTML with nuBuilder's replacements #uppy_div# …, no data-nu-field: never
                     saved / validated / column proposal), Uppy = library pack slot 'uppy' (NuLibs::uppy(), uppyVersion() = core version;
                     pages/nuform.php loads it where a form uses it, notice form_uppy_missing), nucompat.js nuUppyCreate (endpoint
                     core/nuapi.php → index.php?p=upload + X-CSRF-Token, meta form_id, Dashboard theme = dark mode) / nuUppySetLanguage
                     (<script> for locales/<code>.min.js), route pages/nuupload.php (json; CSRF error as {error, message}; NuSecurity::
                     dangerousUploadName refuses .php … before the procedure; NuPhp::procedure with the form's hash; answer = NuPhp::$result
                     – the procedure's $result, as nuEvalSafe – and its HTTP status; log file_upload / file_upload_refused); templates HTML
                     (nuBuilder's snippet, unchanged) and PROCEDURE (hardened nu_upload_file_template) with nuBuilder's row ids, step
                     0020-upload-template (ensureTemplates, when missing); builder: File target select + HTML, htmlTemplate() on switch; e2e uppy_upload
core/nusidebar.php   NuSidebar (0.8.460): optional left side bar – favourites (= the start page's ☆ tiles, NuHome; favToggle) and recently used
                     (zzzzsys_nunext_recent, step 0021, KEEP 10, 8 shown; pages of PAGE_KEYS + form:<id>, recorded by nu_layout_start also while the side bar is off,
                     start page tiles through POST action used = sendBeacon → recordTile, 0.8.492; a drawer on every width since 0.8.513, no icon rail; the start page's row Recently used = the same list, drawn by
                     pages/nuhome.php); on / off per
                     user (sus_json NUNEXT_SIDEBAR, globeadmin: setting sidebar_ga, demo: session), default sidebar_default (globeadmin, user menu);
                     drawn by nu_sidebar() in core/nulayout.php (.nuShell wrapper), POST route ?p=sidebar (toggle / default / clear / fav, demo READ_POSTS),
                     assets/js/nusidebar.js (drawer, button #nuSbOpen left of the logo); e2e sidebar
core/nucustomcode.php NuCustomCode (0.8.523): Admin tools → Global code (pages/nuglobalcode.php, route globalcode, right globalcode) – Form pages =
                     nuBuilder's Setup Header / Style / Include (form-only, unchanged), All pages = Global JS & CSS in settings rows custom_js /
                     custom_css / custom_scope {forms, app, login}; served as files ?p=globalcodefile&t=js|css&v=<hash> (public route; without a session
                     only while scope login is on); CSS in nu_head before the page's styles, JS after nuapp.js (form pages: in pages/nuform.php
                     before Setup → Include / Header, so a form's nuOnLoad wins); never on globalcode / update, ?safe=1 (globeadmin / right
                     globalcode); $context app / login (nu_center_start, login page) / none (error pages). Page hook: <body data-nu-page
                     data-nu-mode data-nu-form data-nu-admin> (bodyAttrs) + nuOnPageLoad(page, info) / event nu:pageload (assets/js/nuapp.js;
                     form pages: nuruntime.js after nuOnLoad); hookClashes() → editor warning + compatibility check G9; e2e custom_code
core/nufilemanager.php NuFileManager (0.8.479, handover nuFiles): File Manager = the page form nufiles (built-in page apps/nufiles/,
                     NuPage::BUILTIN – never ship files under custom/ except the shippedCustom list: older versions refuse the package, 0.8.481;
                     data in custom/pages/nufiles/_data via \$nu->dataDir()), route ?p=filemanager (pages/nufilemanager.php: redirect to the page, or setup()
                     for the globeadmin – page form + default settings: shares uploads (= upload template folder) + webroot (code), reauth
                     code); list or tiles with cached GD thumbnails (0.8.1121, action thumb); entries: tile 'tfm', user menu, form ⋮, nuVendorLogin('TFM'); admin right filemanager; Tiny File Manager removed
                     (step 0023-retire-tfm: NuLibs::retire + third_party/tinyfilemanager of nuBuilder Next). Page API added: $nu->vendor /
                     recentAuth / reauthUrl / dataDir / dangerousName. e2e file_manager
core/nufieldaccess.php NuFieldAccess (0.8.480, handover spec 04): field data access – modes edit / ro / hide / prot / ins / upd / mask / wh per
                     object, default + rules per subject in zzzzsys_nunext_object_access (step 0024); NuSubject (core/nusubject.php) = who a
                     rule applies to (user > perm > team/dept > access > default; best()); resolve() / mode() / readonly() / writable() /
                     shown() / scrubHash(); used by NuRecord::hiddenFor + save (writable, clone_from takes locked values from the DB),
                     NuRender (withheld = nothing, masked = locked text, pageHash for HTML objects), formapi lookup / refresh, breadcrumb,
                     NuAudit history / restore, NuConflict signatures; globeadmin bypass unless Security setting field_access_ga.
                     NuBrowseAccess (core/nubrowseaccess.php, spec 07): column state show / hide / mask:<pattern> from sbr_json
                     nunext.access {default, rules} + the field's mode; NuBrowse::query keeps $cols keyed by browse index, hidden columns never
                     selected / searched / filtered / sorted, masked not searched / filtered / sorted. Page ?p=dataaccess&f= (pages/nudataaccess.php
                     + assets/js/nudataaccess.js: Fields, List columns, By access level, Preview as user; button in the builder);
                     PHP nuFieldAccessMode / nuFieldAccessAllowed; e2e field_access
core/nuprocedure.php NuProcedure::hook(code, hash, vars) (0.8.462, gap analysis B5): nuBuilder's global hook procedures by sph_code –
                     nu_before_save (pages/nuform.php before BB, NuRecord::save before BS, formexport), nu_before_edit, nu_before_delete,
                     nu_startup / nu_invalid_login (NuAuth), nu_check_password_policy (NuAuth::passwordPolicy: user form, own password, reset,
                     REST), nu_after_update (NuUpdate::afterUpdateHook), nu_debug_result_added (NuDebugLog); variables through NuPhp::run
                     $vars (extract) and NuPhp::$vars / $error / $result after the run. Other gap fixes: NuAcl data mode / form type (B3,
                     0.8.461), NuDB::readOnly savepoints (B4), sub-form calc prefix (NuRender calc: "al('" + row prefix) and no edit mark
                     of the blank row (nuCalculateForm, B6), onnuload / onenter (nuruntime.js, B7), nuFORMdata + nuGet/SetNuDataValue
                     (NuRecord::nuFormData / applyFormData), #USER_NAME# = sus_name, nuLookupRecord()->ID, blank SUM of an empty (NULL)
                     report group (NuReportEngine::fieldValue), Compatibility check G1–G8 (NuCompat). Test application of the analysis:
                     dev/tests/gapkit/ (testapp.sql, t08_fixture.sql; e2e ttInstall / ttRemove, tests gap_*; compat.js loads it, GAPKIT=0 not)
core/nucodetemplates.php NuCodeTemplates (0.8.524): built-in templates of the Global code page – all() = tab → [id, cat, code], CATS
                     (look / page / form / fn), texts ctpl_<id> + ctpl_<id>_d; ▾ Templates per tab + preview dialogue #scodeTplDlg (nuglobalcode.js);
                     a new template = an entry + its two texts (run.php checks); e2e custom_code_templates
assets/js/nu/nucodetools.js toolbar of every code editor (attach(cm, host, opt)); Insert menu + suggestions while typing (0.8.593): functions
                     of docs/nunext-functions.json via the JSON route ?p=fnlist&lang=php|js (pages/nufnlist.php), tab Snippets = opt.snippets + the
                     scope's snippets (opt.scope, ?p=snippetlist, NuSnippets, 0.8.714), opt.noInsert (nuconfig.php editor); suggestions = show-hint of the CodeMirror 6 adapter (dev/cm6/adapter.js,
                     0.8.898); e2e code_insert
core/nututorial.php  tutorial (0.8.328); two tracks (0.8.622): data-level="advanced" on a lesson / chapter = advanced only, part "advanced"
                     (In depth) + "end" (Next steps, no heading); progress {done, hidden, track}; track '' = choice screen (pages/nututorial.php,
                     POST action track, lesson link keeps l); order()/chapters()/counts() take a track; e2e tutorial_tracks
nu_new_key() / nu_uuid() (core/nuapp.php, 0.8.622): new primary keys of application tables – UUID v7 for a 36-character text key
                     (NuDB::columns() 'length', uniqueidentifier), else nu_id(); NuRecord save / sub-form rows, CSV import 'nuid'; builder new
                     table key type id | uuid, column type uuid (NuDDL); PHP nuNextUUID(); e2e uuid_keys
core/form/nucolumnchange.php NuColumnChange (0.8.623): builder "Change column…" – info() / plan() (ALTER + data checks) / checkFreeSql() /
                     run(); API column.info / column.check / column.change in pages/nubuilderapi.php nb_column() (before the draft dispatch,
                     recent password, accept_loss, NuFormDraft::addDdl with change); dialog openColumnChange() in assets/js/nu/nudesign.js (was nubuilder.js); e2e column_change
core/form/nudesign.php NuDesign (0.8.662 / 0.8.663; replaces the form builder since 0.8.670 – fromBuilder() maps old builder links): design mode on the form page (edit + list) – allowed() (save right on nuform, own forms + User Home, not page
                     forms / demo), safe(), previewOpenDraft() (an open draft is shown while designing), client() = nuNext.design {draft, unpublished, can_publish,
                     builder, self, exit, forms, procedures, reports, formats, texts}; pages/nuform.php loads nudesigner.js (runs on the page itself,
                     window.parent = window; message nuBuilderSelectNone) + assets/js/nu/nudesign.js (bar, icon bar + Structure / Add flyout, tabs,
                     panel) + nudesign.css; builderapi draft.start {preview}; new texts ds_* (JS texts only through client()['texts']);
                     panel docking (0.8.1637): html.nuDsDockLeft (≥992px) puts the panel between rail and form – dock()/dockCtl()/dockDrag(),
                     nuStore 'nunext-ds-dock' ('left' or absent), Ctrl/Cmd+Alt+←/→; splitter widthAt() works from either side; e2e design_panel_dock
core/nuwebhook.php   NuWebhook (0.8.715): webhooks – definitions zzzzsys_nunext_webhook (forms / events JSON, url, secret sealed with
                     $nuConfigSecretKey, fields, template), outbox zzzzsys_nunext_webhook_call (queue() inside the save transaction of NuRecord::save /
                     delete and NuImport::run – webhooks of the forms on the imported table, source import), attempts zzzzsys_nunext_webhook_try;
                     sent at shutdown after fastcgi_finish_request (attempt(): claim by conditional UPDATE), retries by NuHousekeeping step webhooks
                     (BACKOFF 1 min … 12 h, MAX_TRIES 6, 4xx except 408 / 429 final), KEEP_DAYS 30; checkUrl(): https + public addresses only unless
                     setting 'webhook' {allow_private}, resolved IP pinned (CURLOPT_RESOLVE), no redirects, 5 s; signature X-NuNext-Signature =
                     sha256=HMAC(secret, "<ts>.<body>"); body() = standard JSON or template (#col#, VARS, #PAYLOAD#, JSON-escaped); $transport test hook;
                     page ?p=webhooks (pages/nuwebhooks.php: lists NuListDefs webhooks / webhookcalls via NuAcl::FORM_WEBHOOK, edit, Send test, call
                     page with Send again, settings card), admin right webhooks, tile + s_wh_new / s_wh_calls, step 0029; e2e webhooks (dev/tests/fakehook.py)
core/nuaiprovider.php NuAiProvider (0.8.1099): AI providers – configurations of AI services, "Ask AI" of the AI dialogues (route ?p=aiask, assets/js/nuaiask.js), usage rows; see "Where things stand" 0.8.1099
core/nuready.php     NuReady (0.8.1310): Getting ready checklist after the installation – bar, start page card, ?p=gettingready; see "Where things stand" 0.8.1310
core/nucronrun.php   NuCronRun (0.8.1135): php nucron.php run <code> – a procedure from the server's cron, log entry, e-mail on failure (setting cron_run); see "Where things stand" 0.8.1135
core/nupwa.php       NuPwa (0.8.1136): installable app – manifest, icons, service worker (answers only while offline), offline page, route ?p=pwa; see "Where things stand" 0.8.1136
core/form/nucalendar.php NuCalendar (0.8.1165): calendars with FullCalendar 7, classic theme (vendor/bundled/fullcalendar-*, NU_FULLCALENDAR, built by dev/fullcalendar_build.py – style sheets joined, palette mapped to Bootstrap in nuapp.css, stable class hooks nuCalRoot / nuCalToolbar / nuCalTitle / nuCalBtn / nuCalView / nuCalDay / nuCalOther / nuCalEv set by nucalendar.js – FullCalendar 7 hashes its own class names) – list view (sfo_json nunext.calendar {start, end, title, color, group = browse ids, view, allday, edit, drag, min, max}; ofForm() maps ids → list positions; button #nuCalendarOpen in pages/nuform.php), calendar objects (HTML object with sob_all_json nunext.calendar {src form|sql, form, filter, sql, edit_form, start_field, end_field, view, height, edit, drag}; NuRender html case → host()), dashboard widget type calendar (NuDashboard::run adds events via fromRows); JSON route ?p=calendar (pages/nucalendar.php: events / move – move = NuRecord::save with the stored record + sub-form rows, only start / end edited), ?p=form&r=-1&nv={field: value} prefills a new record (newValues); assets/js/nu/nucalendar.js (NuCalendar.mount, record dialogue .nuCalRecDlg, group chips); design mode Browse list → Calendar view, Add → Calendar (#nuDsAddCalendar) + panel section calendar; e2e list_calendar / calendar_object / design_calendar
core/nucodesearch.php NuCodeSearch (0.8.1172–0.8.1176): code search + replace over every code place (?p=codesearch, admin right codesearch, replace globeadmin only, batches in zzzzsys_nunext_code_replace with undo); see "Where things stand" 0.8.1172 / 0.8.1174
docker/              Docker image + compose (0.8.1137, not in nunext.zip): Dockerfile, entrypoint.sh, setup.php, compose.yml / compose.sample.yml; see "Where things stand" 0.8.1137
core/nuplugin.php    NuPlugin + core/nupluginapi.php NuPluginApi (0.8.1364): plugins in plugins/<id>/ (plugin.json + plugin.php with $plugin) – setting 'plugins' {upload, keys, on, failed}, lazy boot(), events emit() / filter(), tiles / menu / rights / scopes / assets, ?p=plugin / pluginasset / plugins, REST /v1/plugins/<id>/…, nucron plugins / plugin; Update → Plugins = core/nupluginspage.php; see "Where things stand" 0.8.1364
core/nuhealth.php    NuHealth (0.8.1335): ?p=health for monitoring tools, key + limits in Settings → Data & logs, nucron.php health; see "Where things stand" 0.8.1335
core/nusecret.php    NuSecret (0.8.1326): encryption of stored secrets with $nuConfigSecretKey, SMTP password copy, status / seal / rekey (nucron.php secrets); see "Where things stand" 0.8.1326
core/nusso.php       NuSso (0.8.863): single sign-on with OpenID Connect – setting sso, page ?p=sso (pages/nusso.php), return via oauth.php (state sso.*), NuAuth::loginSso / ssoOnly; see "Where things stand" 0.8.863
core/form/nuaicontext.php NuAiContext (0.8.961): the AI context file of Form with AI / Ask AI (format, tables, forms, examples, hash variables, guide, function reference) – see "Where things stand" 0.8.961
core/form/nuselectsource.php NuSelectSource (0.8.879): the options of a select (sob_select_sql) as nuBuilder Forte reads them – the one parser for NuRender::options, nuSelectOptions(), NuTranslate::optionTexts, NuFormSpec; see "Where things stand" 0.8.879
core/nupasskey.php   NuPasskey + NuCbor (0.8.877): passkeys (WebAuthn) – own checker, table zzzzsys_nunext_passkey, JSON route ?p=passkey, assets/js/nupasskey.js; see "Where things stand" 0.8.877
core/nuexternalapps.php NuExternalApps (0.8.1706): Forte's sign-in for programs in other folders – see "Where things stand" 0.8.1706
core/nuipaccess.php  NuIpAccess (0.8.722): IP access – setting ip_access {on, default, levels, ga}; sign-in (NuAuth::afterPassword / loginToken) and
                     every request (NuAuth::user) checked, any access level allows; page ?p=ipaccess (globeadmin), nucron.php iprules off
core/nupwpolicy.php  NuPwPolicy (0.8.745): password policy – rules, leak check (HIBP k-anonymity / offline list), regular change, globeadmin reminder; page ?p=pwpolicy
core/nujquery.php    NuJquery (0.8.741): jQuery of the form pages (3.8.0 / 4.1.0 / custom/jquery/), jQuery Migrate modes, collected warnings, J4 scan
core/nubs6.php       NuBs6 (0.8.740): what Bootstrap 6 changes – own files (dev/bs6_scan.php) and application code (Compatibility check BS6, developer mode)
core/nusettingshub.php NuSettingsHub (0.8.702): the settings centre – sections, side bar + search frame around settings pages (nu_layout_start option 'settings'), search index; see "Where things stand"
core/form/nusuggest.php NuSuggest (0.8.1212): suggestions while typing on text inputs (fixed list or query with #term#), formapi action suggest, assets/js/nu/nusuggest.js, nuNextAutocomplete(); see "Where things stand" 0.8.1212
core/form/nualltabs.php NuAllTabs (0.8.1729): objects shown on all tabs (above the tabs / on top of each tab), see "Where things stand"
core/form/nurules.php NuFormRules (0.8.812): validation rules of a form (sfo_json nunext.rules) – parse / text / holds / clean / run (NuRecord::save,
                     before Before Save) / test / client (nuNext.rules → assets/js/nu/nurules.js); hash variables both sides; see "Where things stand"
core/nuformstatus.php NuFormStatus (0.8.808): form status Draft / Active / Maintenance / Archived, maintenance message + until; see "Where things stand"
core/nuhelplink.php  NuHelpLink (0.8.528): F1 help – MAP route → section id of docs/pages (home: admins home-page, else navigation-p);
                     <body data-nu-help> (NuCustomCode::bodyAttrs, app pages only), assets/js/nuapp.js opens it in a new tab; a new page = an
                     entry here (run.php checks route + id); e2e help_f1
core/nuadmin.php     admin roles (NuAdmin::RIGHTS, can/require) · core/numail.php mailer (NuMailer: settings, send, authType(), test probe)
core/nureportapi.php reports through the REST API: list, run (params → hash), PDF files + public token links (?p=reportfile), e-mail, jobs
core/nuupdate.php    update page logic: inspect/install/backup/rollback/maintenance, migrations (steps(): '0001-own-tables',
                     '0002-report-tables', '0003-translate-table', '0004-cloner-tables', '0005-setting-primary-db', '0007-drop-vendor-layout',
                     '0008-admin-roles', '0009-list-views', '0010-home-layouts', '0011-audit', '0012-notifications', '0013-setting-home-hooks', '0014-database-origin', '0015-form-drafts', '0016-pages', '0017-presence', '0018-home-hook-codes' (0.8.438: procedures nunext_home → nu_home), '0019-user-fields' (0.8.454), '0020-upload-template' (0.8.459), '0021-recent' (0.8.460), '0022-upload-template-folder' (0.8.478), '0023-retire-tfm' (0.8.479), '0024-object-access' (0.8.480), '0025-user-access' (0.8.585), '0026-user-home' (0.8.618; NuUserHome::ensure() also after the steps of every run), '0027-themes', '0028-welcome-templates', '0029-webhooks', '0030-data-export' (0.8.758) … '0040-report-versions' (0.8.1097), '0041-ai-providers' (0.8.1099) – add new steps at the end; 0006 was removed with the baseline;
                     every step needs an entry in NuMigrate::CHANGES – tables + kind + what, release.py stops otherwise), change history,
                     SQL dumps in backups · core/nugithub.php NuGitHub (0.8.374): newest release of a GitHub repository
                     (setting 'github_update', automatic look never / daily / weekly / monthly: cron or start / update page of users with the update right, Update tile badge), download into _update/ (only signed kept),
                     nucron.php update --github / API {"github": true} · core/nudbchanges.php preview of an update's database changes (install/db_changes.json,
                     written by dev/db_changes.php from NuMigrate::CHANGES + NuSchema::definitions, compared on "Check package" / dry run)
core/form/*.php      form runtime (meta, render, record, browse, hash variables, PHP API = nuBuilder's PHP functions)
                     browse lists (0.8.382): NuBrowse::build() keeps the form's browse SQL as nuBuilder does – columns become
                     nu_c<i>, the primary key nu_pk, ORDER BY items nu_o<k> of an outer SELECT (splitSelect / splitList; UNION … WITH
                     → wrapped as nuX); nu_filter_match via expandFilterMatch(). Access 9: NuRecord::accessOf() runs sob_all_access_condition
                     (read only, hash of the record, cached; error = 2) on render and save · core/nucompat.php NuCompat::findings() + SINCE
                     = the compatibility report's findings (C/M/N ids) with the version that supports them – update SINCE when one is fixed;
                     test application of the report: dev/tests/nub49/ (build_app*.php, e2e nub49_app, nub49_js)
                     list totals, groups, selected rows (0.8.1127 / 0.8.1128): sbr_json nunext.total / .group, NuBrowse::query opt totals →
                     totals / group / groups, tfoot#nuBrowseTotals, tr.nuGroupRow / .nuGroupTotalRow, .nuSelCol – see "Where things stand"
                     form drafts (0.8.386): core/form/nusnapshot.php NuFormSnapshot (capture / apply / diff / hash of a whole form, also
                     used by NuFormHistory), core/form/nuformdraft.php NuFormDraft (zzzzsys_nunext_form_draft, step 0015: start / save with rev
                     check / undo / validate / publish / discard, preview session → NuFormMeta::load() returns the draft; admin right formpublish,
                     security settings form_drafts_required / form_preview_saves), core/form/nuformstore.php NuDraftStore = the builder's write
                     actions on a draft (pages/nubuilderapi.php nb_draft; live actions unchanged, e2e form_drafts_parity compares both)
                     page forms (0.8.387): sfo_type 'page' = PHP app in custom/pages/<sfo_code>/index.php (NuPage::dir(), $nuConfigCustomPagesDir);
                     core/nupage.php NuPage (settings row zzzzsys_nunext_page, pk = form id, step 0016; wrapper / run / asset, headers, errors) +
                     NuPageContext ($nu, API_VERSION 1 – the stable contract, listed in custom/PAGE_GUIDE.md); routes page / pageasset (JSON
                     401 / 400 / 403 / 404 / 500 for fetch requests), assets/js/nupage.js (NuPage.*, in the page) + nupagehost.js (parent side,
                     postMessage checks); builder pages/nubuilder_page.php + assets/js/nubuilderpage.js; updates never touch custom/ except
                     custom/.htaccess, PAGE_GUIDE.md, pages/_template/ (NuUpdate::shippedCustom); e2e page_forms. API versions (0.8.388):
                     NuPage::API_SUPPORTED / API_DEPRECATED / JS_API / JS_DEPRECATED, $nu->api(n) in the page (none = 1), adapters
                     NuPageContextV<n> for older supported versions (contextClass), apiInfo() → manifest page_api (release.py), scan() /
                     check() / report() → update page "Pages" card, builder, forms list badge. Never remove or change a $nu method within a
                     version: add, deprecate, or raise NuPageContext::API_VERSION with an adapter
                     builder preview (0.8.606): assets/js/nu/nudesigner.js – several objects (absolute layout: Ctrl+click, box, Ctrl+A,
                     arrows / Shift+arrows; keydown in capture, window.focus() on pointerdown), Arrange panel .nuArrange (labels data-labels,
                     texts dsg_*) → postMessage nuDesignerBatch (api objects.geometry, live + draft) / nuDesignerOrder (object.order); e2e builder_arrange
                     (0.8.607–0.8.609: panel dragged by its head, place in localStorage; builder answers nuBuilderOrder after object.order →
                     reorder() of the preview DOM; setSize() changes px width / height of the wrapper's direct children, not labels)
                     page drafts (0.8.599): core/nupageversion.php NuPageVersion – <folder>/_draft/ (copy of the code entries; never _data,
                     _draft, _versions, secrets.php, dot names), viewing() = designer + ?nudraft=1|0 in the session (NuPage::run / asset use
                     file($code, true) / the draft folder; bar #nuPageDraftBar before </body>), publish / restore move the replaced files to
                     _versions/<Ymd-His>/ (.version.json, KEEP 10); builder card #pgDraft; e2e page_draft
                     concurrent edits (0.8.401): core/form/nuconflict.php NuConflict – signatures of the record + sub-form rows as opened
                     (nuNext.cc, forRecord()), save payload cc = signatures of the EDITED fields, check() before Before Save and again with a
                     row lock in the save transaction (NuConflictFound rolls back) → {conflict: {fields, by, at}} → dialog in nuruntime.js
                     (showConflict: Mine = take over the new signature, Theirs = field no longer edited); delete: cc_h; presence table
                     zzzzsys_nunext_presence (step 0017, formapi action presence, passive ping every 30 s); off: $nuConfigEditConflictCheck /
                     $nuConfigEditPresence, nuNextConflictCheck(false) / nuNextPresence(false) in Before Edit; e2e edit_conflict
                     forms with AI (0.8.403): core/form/nuformspec.php NuFormSpec – JSON format "nunext-form-1" (fromForm / fromSnapshot,
                     prompt(), parse(), check() → errors / warnings / plan, toSnapshot() on top of the live snapshot: rows keep ids, events, code;
                     "keep": true for types the spec does not describe), create() → new form with sfo_status 0 or NuFormDraft start + save;
                     missing table / columns via NuDDL after a tick; page pages/nuformai.php + assets/js/nuformai.js (copy / paste, no API key);
                     e2e form_ai
                     form JS (0.8.383): HTML-object scripts → type text/nu-deferred (NuRender::deferScripts), run by nuNextRunDeferred();
                     nuAfterSave after the reload (sessionStorage nuNextAfterSave); edited flag reset after nuOnLoad (field nuEdited marks stay)
core/nureportspec.php NuReportSpec (0.8.1097): reports with AI – short format nunext-report-1 ⇄ Forte's layout, check / plan, optional query, layout versions; see "Where things stand" 0.8.1097
core/nureport.php    reports: NuReport (data, rights, designer data) · core/nureportengine.php NuReportEngine (nurunpdf.php port, TCPDF) · core/nureportxlsx.php NuReportXlsx (the same run as .xlsx, 0.8.1324)
core/nuapi.php       REST API router (routes with scopes in NuApi::routes(); records of forms + OpenAPI = core/nuapirecords.php NuApiRecords, 0.8.1337; a route may return a string = file, self::$after = work after the answer)
                     · core/nuapiclient.php clients, SCOPES, tokens, rate limit · core/nuapiplayground.php
core/nusqlselect.php nuBuilder's SQL builder (zzzzsys_select) · core/nuappcloner.php App cloner (MySQL + SQL Server)
core/nulibraries.php library overview of the update page (registry + NuSecurity::libraries(), NUNEXT-VERSION.txt of copied tools)
core/nulibs.php      library packs (0.8.405): TCPDF, PHPMailer, TinyMCE, phpMyAdmin (dir nudb), Adminer, Tiny File Manager as signed zips
                     nunext-lib-<slot>-<version>.zip (nunext-lib.json + lib/, Ed25519 with the nunext.zip key over payload()), installed to
                     vendor/packs/<dir>-<version>/ (0.8.409; temp folder + rename, sha256 per file; vendor/packs/ deny-all, written by ensureBase();
                     deny-all .htaccess for server-only packs, NuLibs::ALLOW for browser packs), active version in vendor/packs/nunext-libs.php
                     ("<?php exit; ?>" + JSON), KEEP older ones for roll back; packs of 0.8.405–0.8.408 in third_party/ are read as an old place
                     (legacy(), only for a slot without a vendor/packs entry; isLegacy()); phpMyAdmin / TFM configs reach nuconfig.php through the
                     shim vendor/nuconfig.php ("../../nuconfig.php" from vendor/packs/<x>/); sources: _update/ (+ _install/ in the
                     installer), upload, GitHub release tag "libraries" (signed libraries.json, setting github_libs, NuGitHub::get, daily with
                     NuGitHub::autoCheck). Lookups use the active pack first: NuReport::tcpdfDir, NuMailer::phpMailerCandidates, NuLibs::tinymce(),
                     NuVendor::dir, nudbadmin.php nu_adm_dir() – the old places only while no pack is installed. Update page tab Libraries
                     (actions lp_*, assets/js/nulibpacks.js), installer step libs (nu_install_libs), dev page ?p=libpack (pages/nulibpack.php:
                     key uploaded per request, never stored) and php dev/libpack.php. Tests: run.php (own key), e2e libpacks (needs SITE + the
                     owner's key), dev/tests/install.js LIBPACKS=<folder>. Versions a release needs (0.8.406): install/libraries-required.json
                     {slot: {min, needed}} → manifest requires_libs (release.py) → NuLibs::required() / unmet() → Check package box #updLibReq
                     ("Install the packs first", back to the check), tab status, unattended update "libraries"; e2e libreq. Raise a minimum only
                     after its pack is in the GitHub release "libraries".
core/nuspreadsheet.php NuSpreadsheet (0.8.755): reading .xlsx / .xls / .ods with the PhpSpreadsheet library pack (see "Where things stand")
core/nudataexport.php NuDataExport (0.8.758): saved data exports (tables / views / queries → xlsx or CSV, parameters, REST) – page ?p=dataexport, see "Where things stand"
core/nuxlsxstream.php NuXlsxStream (0.8.758): streaming .xlsx writer for tables (rows into a temp file, flat memory; NuXlsx stays for procedures)
core/nuxlsx.php      NuXlsx / NuXlsxSheet / NuXlsxCell (0.8.398): own .xlsx writer (ZipArchive only) – typed cells (strings never formulas),
                     styles, freeze / autofilter / merge / widths; list exports (NuListExport::writeXlsx, ?export=xlsx, ?cols= = visible
                     columns of the print view), form browse lists (formexport&fmt=xlsx), $nu->excel(), procedures (new NuXlsx). Export menu
                     of lists and form browse lists: NuListExport::buttons() / menu() (HTML page, CSV …, Excel; #nuPrintButton = the group)
core/nusqldump.php   SQL dump for backups (uses the cloner's export; scopes none / nubuilder = all zzzzsys_* tables, the default before an
                     update / nunext (older backups only) / all, 0.8.615) · core/nusample.php sample application (VERSION constant)
pages/nu*.php        one file per route; POST → action → nu_flash + nu_redirect (post/redirect/get); render with
                     nu_layout_start(title, active) … nu_layout_end('<script src="' . nu_asset('assets/js/x.js') . '"></script>')
assets/js/nuapp.js   global behaviour: leave guard (form[data-nu-guard]), confirm dialogs (form[data-confirm]), tooltips, pager
                     jump, data-nu-once, red Save, change history, … · assets/js/nu/*.js form runtime (nuruntime.js, nucompat.js)
assets/css/nuapp.css global styles (tokens, dark mode, tabs, buttons) · nuform.css form pages
lang/*.php           return [key => text]; t('key', ...$args) uses sprintf (%s, %d)
docs/toc.json        help (0.8.493, DeepWiki-like): chapters → pages, one file per page in docs/pages/NN-MM-name.htm (one <section id>, one h2,
                     sub-sections div.doc-sub > h3; p.doc-lead / doc-for / doc-see, details.doc-src); tab guide / ref per chapter; pages/nuhelp.php
                     joins and filters them per reader (data-doc="admin" / "dev", data-acl="<form ids>", also on any element) and numbers them;
                     assets/js/nuhelp.js: index chapter → page → h3, search, reading level Essentials / Standard / Everything (0.8.884, radios helpLevel,
                     localStorage nunext-help-level; data-level="detail" on p / li hidden at Essentials with a … button, data-level="advanced" only at
                     Everything; a link / search hit into hidden content shows it; candidates: python3 -I dev/doc_details.py --list), Code reference loaded on demand (?p=help&part=ref, ?tab=ref);
                     ids unique over all files and every #link checked by run.php (also: every page in toc.json, no 0.8.x in the text, chapter not
                     more restrictive than its pages); e2e help_tabs / help_pages / help_dev. #devflow (chapter 13, data-doc="dev") = "Development
                     with Claude": keep it in step with this file. Diagrams: inline SVG with classes (strict CSP) – convert a drawn SVG with
                     python3 -I dev/doc_svg.py <file.svg> <id prefix> and paste it as <figure class="doc-figure">; colours .doc-flow in nuapp.css
                     (n neutral/browser, p server, g database/result, a your code/exits; dg-lbl labels). Our own diagrams are drawn in
                     dev/doc_diagrams.py (10, 0.8.496) – change them there and run python3 -I dev/doc_diagrams.py (replaces <figure id="dg-<name>">)
install/             schema_mysql*.sql, schema_mssql.sql, schema_expected.json (structure check of updates), settings defaults
                     nubuilder49_tables.sql (nuBuilder 4.9's tables without data, written by dev/nub49_tables.php from nubuilder4.sql): the
                     installer's upgrade of an uploaded nubuilder4.sql of any 4.x (NuInstall::checkDump / upgradeTo49 / ALTER_49, 0.8.384;
                     dev/tests/nub49/upgrade_check.php for the 4.5–4.9 dumps, dev/tests/install.js runs the wizard)
dev/                 release.py, sign.php, check_lang.php, tests/run.php (unit tests, no DB), tests/smoke.js (browser), tour/ (screenshot tour, 0.8.795),
                     phpstan.neon, eslint.config.mjs – not part of the install package
nuexternal.php         NuNextUser: nuBuilder Next's signed-in user for plain PHP apps in a sub-folder (0.8.1273, include only, self-contained – never loads core/)
core/numailredirect.php NuMailRedirect: test e-mails (0.8.1636) – settings mail_redirect_mode ('' | admins | all) / mail_redirect_to / mail_redirect_users {user id: address};
                       actor() = the real user (NuImpersonate orig); eligible = globeadmin or admin right mailtest; target() → null | address | '' (held back);
                       apply() in NuMailer::send (To = test address, no Cc/Bcc, [Test] prefix, box), logRow() in NuMailer::log (state redirected, eml_json.redirect);
                       EXEMPT tags nunext_2fa / nunext_reset / nunext_login_token (NuMail::send sets $tag); per form sfo_json nunext.mail_redirect always | never
                       (design panel → Data, NuFormMeta::mailRedirectIn); session switch NuSess::MAIL_REDIRECT (pages/numailtest.php, user menu, badge);
                       NuAppCloner::run → markCopy(targetDb()) unless dry / export / move; PHP nuMailRedirect()
                       – fromTicket() / currentOrTicket() (0.8.1634, VERSION 2): tickets of core/nuticket.php NuTicket (nuNextTicket) for scripts in other folders
nucron.php             housekeeping for cron (CLI only) · .github/workflows/ci.yml · .gitignore
```
Own tables: `zzzzsys_nunext_recent` (side bar, 0.8.460), `zzzzsys_nunext_log`, `_form_history`, `_user_2fa`, `_token` (kinds: pw_reset, report_file …), `_session`, `_setting` (key/value:
`security`, `backup_keep_sql`, `demo_reset`, `mail_auth_type`, `listview_defaults`, `audit`, `notify`, `home_fav_only_ga` …), `_api_*`, `_dashboard`,
`_widget`, `_admin_role`, `_admin_user`, `_list_view` (list views and saved start page layouts – with `fav` favourites), `_audit` (audit trail),
`_notification` + `_notification_user` (notification centre), `_form_draft` (form drafts), `_page` (page forms), `_migration`. Settings pattern (0.8.827 / 0.8.1341): `nu_setting_value($id)`, `nu_setting_has($id)`, `nu_setting_values([ids])` – ALL rows come with ONE
read per request (values over 8 KB – Global JS / CSS, the home hook cache – only when asked for; dropped by every write to the table through NuDB – `NuDB::noteWrite` – and after 2 s in long jobs)
and `nu_setting_save($id, $row[, $db])` (update or insert; a JSON setting: `nu_setting_json($id)` / `nu_setting_json_save($id, $data[, $by])` – $by '' = `NuAuth::actor()`, 0.8.1357; a plain value with the change stamp: `nu_setting_put($id, $value)`, 0.8.1646) in core/nuapp.php, after `NuSchema::ensure()` where the table may be missing; never
write the SELECT / COUNT + update / insert by hand again. `NuDB::tableExists()` is cached per connection from ONE listing of all tables (`tableNames()`), refreshed by DDL through NuDB.

## Conventions
- **Entry files in the root** (0.8.825 / 0.8.826): `index.php`, `api.php`, `oauth.php` (addresses other systems call – REST clients, OAuth redirect URIs registered at Google / Azure: never renamed) plus `nucron.php`, `nudbadmin.php` – thin wrappers that load core/; new ones get the nu prefix.
- **Every PHP file of core/, core/form/, pages/, lang/ starts with** `<?php` / `declare(strict_types=1);` / `defined('NU_ROOT') || exit;`
  (direct web calls end at once; `dev/tests/run.php` checks it). New folders get the deny-all `.htaccess` (`NuSecurity::DENY`).
- **Dangerous globeadmin pages / actions** call `NuSecurity::requireRecentAuth(nu_url('<route>'))` (password again after 15 min).
- **Rights on nuform / nuprocedure / nuselect / nusetup / nuuser / nuaccess are admin-equivalent** – new code that grants rights or
  assigns access levels must respect `NuSecurity::restricted()` (see pages/nuaccesslevel.php, nuuser.php, core/nuapi.php).
- Ad-hoc SQL typed by users: `NuDemo::readOnlySql()` + `nu_db()->readOnly(fn)`; never show SQL error details to non-globeadmins.
- New log events with possibly secret values: `NuLog::diff()` masks names matching `NuSecurity::secretName()`.
- **Strict CSP** (`script-src 'self'; style-src 'self'`): no inline `<script>`, no `onclick=`, no `style=` attributes and no
  `<style>` injected by JS. Setting `element.style.x` from a JS file is fine. Page behaviour goes into `assets/js/<page>.js`; pass
  data via `data-*` attributes. Form pages relax the CSP for nuBuilder form code.
- Escape output with `h()`. Links with `nu_url('route', [params])` (null/'' params are dropped). Assets with `nu_asset()` (version
  stamp). POST forms need `nu_csrf_field()`. Read input with `nu_post()`, checkboxes with `nu_check()` ('1'/'0').
- **Both databases**: write SQL that works on MySQL and SQL Server, or branch on `nu_db()->type` ('mysql' / 'sqlsrv' / 'sqlite'; SQLite reads MySQL's
  SQL through NuSqlite – a branch is only needed for what NuSqlite cannot translate: routines, MySQL triggers, an `UPDATE … JOIN` with several target tables).
  **Joins / comparisons between nuBuilder Next's own tables and nuBuilder's tables** (e.g. `zzzzsys_nunext_log.user_id` = `zzzzsys_user.zzzzsys_user_id`)
  go through `nu_db()->sameText('a.col', 'b.col')` – live databases mix collations (utf8mb4_general_ci / utf8mb4_unicode_ci → MySQL error 1267, 0.8.331).
  Paging with `NuDB::page()`. New ids with `nu_id()` (nuBuilder style).
- Rights: `NuAcl::can(NuAcl::FORM_X, 'save'|'delete'|'clone'|'add')`, `NuAcl::require(...)`. Admin pages (formerly globeadmin only) use
  **`NuAdmin::require('<right>')`** (core/nuadmin.php, 0.8.323: view on GET, change on POST; `NuAdmin::can($right, 'view'|'change')`) – a new
  admin tool gets an entry in `NuAdmin::RIGHTS` (+ `NuHome::TILE_RIGHTS`). `['globeadmin']` checks are left for things only the real globeadmin does.
- **Request values** (0.8.1719): `nu_clean_query()` (index.php) drops arrays from `$_GET` unless the page reads lists itself (its `$lists`: cloner, codesearch – a new page with name="x[]" in a GET form goes there); values of a JSON body
  or of `$_POST` that are read directly go through `nu_scalar($v)` (text, '' for an array) – never `(string)$in['x']` on JSON. Reading the columns of
  many tables: `nu_db()->primeColumns([tables])` first. Plain text of HTML in scripts: `NuUtil.text(html)`, never `$('<div>').html(…).text()`.
- Log every change: `NuLog::write('event_name', table, id, details)`; the log shows `t('ev_event_name')` – add that key.
- **Edit forms of own pages** (0.8.1757): `data-nu-guard` on the form (asks before it is sent, sent once), `NuRev::field('<kind>', $id)` after `nu_csrf_field()` and `NuRev::error()` before the save –
  a page that asks for the password only when saving: `NuSecurity::reauthForms(true)` before nu_layout_start();
  a new kind = an entry in NuRev::KINDS (table, columns that are not on the page, tables with the record's rows). A button that opens a new tab: `formtarget="_blank"`.
- **Secrets in the database**: a new table with secrets is either `zzzzsys_nunext_*` or goes into `NuDemo::HIDDEN_TABLES`; secret keys in
  `sus_json` are masked by `NuSecurity::demoMask` (LOGIN_TOKEN, 2FA_, OTP_, PASSWORD_, NUNEXT_AUTOLOGIN) – extend the pattern for new ones.
- **Public links with a token** (one-time login, report PDF): random token, only its hash stored (`NuToken` or HMAC), limited time / use,
  used up in ONE conditional UPDATE (compare and swap), logged; the page is a `'public' => true` route.
- **Settings of nuBuilder Next itself** (not nuconfig variables): a row in `zzzzsys_nunext_setting` or a key of the Security settings
  (`NuSecurity::DEFAULTS` + the form in pages/nusecuritycheck.php); nuBuilder's tables get no new columns.
- Demo mode (`core/nudemo.php`): POSTs are refused except `READ_POSTS` (actions that only read) – add new read-only POST actions there.
- **Performance** (0.8.1341, the review of November 2026 – measured, keep it so): (1) what several places of one request read goes through
  `NuMemo::get()` – the user's row `NuAuth::userRow($id)`, the rights of a level `NuAcl::levelRows($access)`, hook code `NuFormMeta::phpById`,
  the setup row `NuMailer::setupRow()`; never a single-row SELECT of the same thing in a loop (lookups of sub-form rows: `NuLookup::prime`).
  Shared read helpers (0.8.1351, code review R5 / R6 / R9): access levels `NuAcl::levels()` (id => row, by code) / `level($id)` /
  `levelExists($id)` / `levelCodes()` / `levelsByGroup()`; forms `nu_forms()` (+ status, table, real) / `nu_form($id)` / `nu_form_exists($id)`;
  users `NuAuth::userRow($id)` / `userExists` / `userLogin` / `userLabel` – never write `SELECT … FROM zzzzsys_access` / a plain form or user
  read by hand again (record pages that edit a row keep their own fresh read). A cache of a database read is a NuMemo entry, not a
  `static $x` or a static property (`NuMemo::find($key, $v)` + `NuMemo::keep($key, $tables, $value)` for values built in steps,
  `NuMemo::drop($key)` after a change made another way); static caches stay only for files, config and per-request constants.
  (2) Settings only through `nu_setting_*` (one read). (3) A page view writes nothing it does not have to (recently used: not the page that
  is already on top; no DROP TABLE of the list's temp table when no code ran). (4) Work that needs no session gives up the session lock:
  `nu_session_release()` – never before code of the application runs (procedures, form code) – and `nu_session_write(fn)` to store
  something afterwards (dashboard widgets, report view, list / form exports). (5) CSS: **`:has()` only on the element a rule styles**
  (`.a:has(.b) { }`), never in front of it (`.a:has(.b) .c { }`, `body:has(…) …`, `tr:has(+ tr:hover) > *`): with such a rule Chromium works out
  the styles of every element the rule could reach again on EVERY change of the page (2–30 ms each; the help page 24 ms). Ask from the
  element itself (`.c:is(.b ~ *, :has(~ .b))`), or set a class on the server (`nu_body_class()`, `nuHasDash`, NuRender grid rows
  `nuRowTall` / `nuRowNoLabel`, body `nuSheetMain`) or from what the page printed (`nu_layout_buffer()`: `nuRecKeep`, `nuListBack`) –
  since 0.8.1342 there is NONE left, and run.php fails on any new one in assets/css or apps/*/assets. (6) JS: no custom property on `<html>` with the value it already has (each write restyles the whole page –
  nuapp.js `--nu-nav-h` / `--nu-sticky-*`), no `getComputedStyle` in a loop that also changes the page (nuruntime.js `cssRgb` keeps what it
  read). (7) `dev/tests/perf.js` compares the database statements of ~20 pages with `dev/tests/perf-budget.json` (developer mode: `#nuPerf`
  at the end of every page); e2e `perf_statements` has generous limits. A change that is meant to add statements: `perf.js --write`.
  (8) MySQL (0.8.1342): nuBuilder Next's own statements are sent in ONE step (PDO emulated prepares on the connection, −40 % per
  statement); code of the application runs with server-side prepares – `nu_db()->native(fn)` around NuPhp::run (procedures, form events),
  nuRunQuery, readOnly() (SQL typed by users) and statements with bound hash variables; `NuDB::pdo()` switches the rest of the request
  to server-side prepares (custom pages). Multi statements are off on the connection. Own SQL must not bind a value where MySQL wants
  a number (`LIMIT ?`) – write the number into the SQL (NuDB::page does). (9) HTML pages are gzip-compressed by `nu_compress_start()`
  (index.php; only a page written in one go, not JSON / downloads / flushed output); the form token is MASKED per call
  (`nu_csrf_token()` = random bytes + token XOR them, `nu_csrf_valid()` accepts masked and plain) – never compare a token by hand.
  (10) `dev/minify.py` (run by release.py) writes `.min.js` / `.min.css` next to every file of assets/ + `assets/min.json`;
  `nu_asset()` serves the copy outside developer mode (cookie `nunext_assets=src|min` overrides; e2e `ASSETS=min`). JS that finds its
  own address must accept the `.min` name (nucodetools.js). (11) The help is cached per reader group in temp/help/ (pages/nuhelp.php). (12) Form definitions (0.8.1343, P6 A): NuFormMeta keeps the forms
  a loaded form names as sub-form / lookup ($wanted) and loads them together on the first miss (prime(): one statement per table), the
  hooks BB … AD of every loaded live form in one statement (primePhp → NuMemo 'php:<id>'); drafts in a preview never go through prime();
  NuFormMeta::reset() for tests, liveStatus() reads sfo_status from the loaded row. Field access rules: one read of the whole table.
- **A failure the code goes on without** (0.8.1353, code review Q1): `catch (Throwable $ig) { nu_ignored($ig, 'why'); }` – one line in the
  server's error log while `$nuConfigDevMode` is set in nuconfig.php, nothing otherwise (reads only the config file). Only a failure that
  is EXPECTED in normal use may keep an empty block, with a comment containing "expected"; run.php fails on any other empty catch.
- **Sessions** (0.8.1353, Q5): read another session with `session_id($id)` + `session_start(['read_and_close' => true, 'use_cookies' => false])`
  – never change `use_only_cookies`, `use_trans_sid`, `sid_length`, `sid_bits_per_character`, `trans_sid_*`, `referer_check` (deprecated in
  PHP 8.4; run.php checks).
- **Session keys** (0.8.1354, code review R10): `$_SESSION[NuSess::X]` – every key is a constant of core/nusess.php with one line saying what
  it holds; a new key = a new constant there. run.php fails on a key written as text (core / pages / root; nudbadmin.php = Adminer's own).
- **SQL that differs per database** (0.8.1354, R8): NuDB `stamp(?ts)` (datetime parameter), `tableOptions()`, `castText()`, `jsonText(col, path)`,
  `firstRows(select, n)`, `limitTail(n)`, `addColumnSql()`, `dropTableSql()`, `quoteName()`, `savepointSql()` / `rollbackToSql()`, `label()` –
  use them instead of a new `$db->type === 'sqlsrv' ? … : …`; one-off catalogue queries keep their own branch.
- **System lists** (0.8.1354, L3): one file per list, `core/lists/nulist_<key>.php` = a trait with the list's method (it runs in NuListDefs'
  scope: `self::col()` …), used by NuListDefs and listed in NU_AUTOLOAD; core/nulistdefs.php keeps get(), the shared helpers and ADV.
- **Comments say why, not when** (0.8.1355 / 0.8.1358, Q6): no version numbers in comments – the history is CHANGELOG.md; only data or links
  of older versions keep theirs ("stored before 0.8.x", "until 0.8.x"; run.php checks PHP). Lines stay below 200 characters (L5): code
  is wrapped; templates break between the attributes of a tag; long strings and text may stay.
- **Pages do not do the work** (0.8.1354 / 0.8.1355, R7): a page's POST actions are `Nu<Route>Page::post(array $nuIn): array` in
  core/nu<route>page.php (the page's variables in, what the page shows afterwards out), the update page `NuUpdatePage`, the user form
  `NuUserPage` (core/nuuserpage.php; Save takes and returns the form state as arrays), the list / record preparation and the helpers of the
  form page `NuFormPage` (core/form/nuformpage.php). New actions go into these classes; a page never defines a global function.
- **The form runtime is joined** (0.8.1354, L1): edit `dev/src/nuruntime/<NNN-topic>.js` (pieces of ONE function – they share its variables),
  never assets/js/nu/nuruntime.js: `python3 -I dev/nuruntime_join.py` writes it (release.py runs it first; run.php fails when it differs).
  Sync the joined file to the test site after a join.
- **Style sheets** (0.8.1354 / 0.8.1355, L2): `python3 -I dev/css_group.py <file.css> [--write]` moves a section (a comment at the line start
  and its rules) to the last earlier section of the same component (COMPONENTS in the script) when nothing in between competes;
  `python3 -I dev/css_fold.py <file.css> [--write]` folds a later rule of the same selector and context into
  the first one when nothing in between sets a property of the same family (cascade unchanged); check pages with the computed-style
  comparison afterwards. A NEW correction goes into the rule it corrects, not into a block at the end of the file.
- **e2e tests** (0.8.1354, L6): dev/tests/e2e.js = helpers + runner; the tests are in `dev/tests/e2e/<area>.js` (read into e2e.js's scope –
  they use login, open, sql, expect … directly); the run order is `dev/tests/e2e/order.txt`, unlisted tests run after it, logout last.
  A new test goes at the end of the file of its area.
- Long tasks / downloads: `session_write_close()` first (or `nu_session_release()` when something is stored in the session later); `nu_time_limit(0)` where needed. Functions hosts may disable
  (disable_functions) are never called directly – `@` does not stop "Call to undefined function": use `nu_time_limit()`,
  `nu_ignore_abort()`, `nu_ini_get()`, `nu_ini_set()` or a `function_exists()` check (disk_*_space, posix_*, opcache_*) (0.8.273).
- **Third-party code** (0.8.409, `vendor/`): `vendor/bundled/` = libraries of the package (an update replaces them, never deletes –
  `NuUpdate::isLibrary`), paths ONLY through the constants of core/nuapp.php (`NU_VENDOR`, `NU_BS`, `NU_BI`, `NU_TOMSELECT`, `NU_CODEMIRROR`,
  `NU_QRCODE`, `NU_JQUERY`, `NU_JQUERY4`, `NU_JQMIGRATE3`, `NU_JQMIGRATE4`, `NU_JQCONFIRM`, `NU_FORMATTER`, `NU_APEXCHARTS`, `NU_FONTAWESOME`; JS files: the literal `vendor/bundled/…`);
  `vendor/packs/` = library packs (NuLibs, `NU_PACKS`, `NuUpdate::isProtected`); `dev/libsrc/<slot>/` = sources of the packs release.py
  builds into `_install/` of nunext.zip (PHPMailer). Old places (read until the upgrade baseline moves): `assets/vendor/`, `third_party/`,
  `lib/PHPMailer`. Sync to a test site with `rsync -a --exclude /nuconfig.php --exclude /vendor/packs --exclude /_libsrc --exclude _backup` (`vendor/nuconfig.php`
  must come along). Pack sources for *Build library packs*: `../libsrc/<slot>/` next to the project, or `_libsrc/<slot>/` inside it
  (0.8.412, hosts with open_basedir; deny-all, protected, never packaged) – NuLibs::libsrcBases().
- **Libraries**: every library in `vendor/bundled/` has an entry in `vendor/bundled/libraries.json` (name, version, dir, file, detect
  regex, licence, use key `upd_libuse_*`, url = the project on GitHub, 0.8.891). Changing a library = change files + registry; `dev/release.py` checks that the file shows the
  registered version and copies the list into the manifest (update page: card Libraries, "Libraries that change").
- **NuListDefs columns**: override a key of `self::col()` / `badgeCol()` with `array_replace(self::col(…), [...])` – `col() + [...]`
  keeps col()'s own `select` / `sort` / `text` and silently drops yours (0.8.553); `+` only for keys col() does not set (`html`, `main` …).
- Lists: `nu_list_footer($total, $page, $per, 'route', $params[, class, param, anchor])` = the pager used everywhere.
- **Selects of forms, tables, procedures, reports are ALWAYS Tom Selects** (the owner, 0.8.1079). **Long selects** (15+ options: forms, procedures, users, time zones …) are searchable (0.8.536): `<select class="nuListTomSelect">` +
  `nu_ts_head()` in the head and `nu_ts_foot()` before the page's own script (options may carry `data-sub` = second line); in the form
  builder `search: true` in the field spec. JS that changes options later calls `sel.tomselect.sync()`.

### UI patterns (keep them consistent)
- **(i) tooltip** next to a label (outside the `<label>`, so a click does not toggle a switch): **`nu_info_tip($text[, $class = 'ms-1', $wide = true, $trigger = '', $doc = ''])`** – `$doc` = id of the documentation section a long tap on touch screens opens (0.8.1374; give it whenever a matching section exists, else the page's F1 chapter is used)
  (core/nulayout.php, 0.8.1350) – never write the span by hand again (it is
  `<span class="nuInfoTip ms-1" tabindex="0" role="img" data-bs-toggle="tooltip" data-bs-custom-class="nuTipWide" aria-label="…" title="…"><i class="bi bi-info-circle"></i></span>`).
  Tooltips are initialised globally in `nuapp.js`.
- **Icons next to a label are no tab stops** (the owner, 0.8.1661): put them after the `<label for>` (same parent) or inside it – nuapp.js links them to the field by itself; an action button there gets `data-nu-field-key="F2"` and names the key in its title.
- **Shared script helpers** (0.8.1350, assets/js/nuutil.js – loaded on every page after nubs.js, before nuapp.js and the page's script; NOT in
  `<head>` – nutheme.js cannot use it): `NuUtil.el(tag, 'class' | {class, text, html, on<event>: fn, attributes …}, text | node | [children])`,
  `NuUtil.esc(v)`, `NuUtil.csrf()` (nuNext.csrf, else `<meta name="nu-csrf">` of nu_head, data-csrf, _csrf input), `NuUtil.post(url, body, {csrf,
  strict, raw, keepalive, signal, headers})` (an object goes as JSON; answers the parsed JSON, {ok: false, error: 'HTTP n'} when not JSON unless
  strict), `NuUtil.fold(text)` (what a person types is compared with it on BOTH sides – never `.toLowerCase().indexOf()` for labels), `NuUtil.toast(text, ok, {box, action: [label, fn], ms})`, `nuStore.get(k[, default]) / set / remove` (+ `nuStore.session.*`) instead
  of try { localStorage… } catch. Since 0.8.1646 (code audit) also `NuUtil.get(url, {signal})` (GET, JSON answer), `NuUtil.form(data[, multipart])`
  (request body from an object, arrays as name[]), `NuUtil.copy(text[, host])` (clipboard, Promise rejected when refused; host = an open dialogue),
  `NuUtil.save(blob | text, name[, type])` (download), `NuUtil.fileName(response[, fallback])` (X-Nu-File-Name / Content-Disposition; null = not a
  download); copy buttons are `data-nu-copy="#field"` (nuapp.js). New page scripts use them instead of a local el / esc / fetch with the token,
  clipboard or download code.
- **Shared PHP helpers of the code audit (0.8.1646)**: `NuDDL::ensureTable($table, ['col' => 'id' | 'text:300' | 'longtext' | 'int NOT NULL
  DEFAULT 0' | '=SMALLINT', …])` for nuBuilder Forte's tables that may be missing (first column = primary key; `NuDDL::createSql` without
  running it) – never hand-build CREATE TABLE with a `$T` closure again; `NuDDL::columnProposal($table, $object)` (missing column of design
  mode, live and draft); `NuAcl::grants($table, $accessCol, $itemCol, $id)` / `setGrants(…, $accessIds)` (access levels of a link table:
  procedures, reports); `NuListView::userNamed($key)` / `userNamedSave($key, $name, $definition)` / `userNamedDelete($key, $id)` (named
  personal entries: saved searches, pivots, code searches); `NuAuth::ownerId()` ('globeadmin' or the user id – owner of personal rows) and
  `NuAuth::actor($none)` ('globeadmin' or the login, for logs) instead of private me() / who(). A unit test refuses a docblock directly above
  another one (a function put between a docblock and its function – 67 were found and moved to their functions). PHP: **`nu_json($data[, $status])`**
  (core/nuapp.php) for every JSON answer (status, JSON in UTF-8, nosniff, no-store, exit).
- **Buttons of forms** (input button + run objects, `.btn.nuFormBtn`, 0.8.621 – nuBuilder Forte's solid look): accent colour
  (`--nu-accent`, text `--nu-on-accent` from NuBranding), hover / pressed through `filter` (works on backgrounds of the form's CSS),
  one line with … ; nuruntime.js `fitButtons()` (after nuOnLoad, new sub-form rows, theme switch; `nuNext.fitButtons`) sets
  `nuBtnInkLight` / `nuBtnInkDark` on backgrounds the form's CSS sets and the full label as tooltip when cut. Run buttons get no
  icon of their own (new tab / popup = `data-nu-run-hint` + title). HTML objects: Forte's typography (nuform.css: 13 px in `.nuAbs`,
  headings / p with the browser's margins, specificity of a plain tag). The former light look = Global code template `s_btn_light`.
- **Record buttons** (0.8.199, nuBuilder style): `btn nuBtnAct nuBtnSave` + `bi-floppy`, `btn nuBtnAct` + `bi-copy` (Clone),
  `btn nuBtnAct nuBtnDel` + `bi-trash`. Save turns red via class `nuSaveEdited` – set automatically for `.nuBtnSave` when its form
  changes (nuapp.js); on phones the three show only their icon. Save buttons carry `data-nu-save` (Ctrl+S).
  The Back button next to them: `btn nuBtnAct` + `bi-arrow-left` (0.8.211). Toolbar buttons have the normal Bootstrap size (no
  `btn-sm`) everywhere – lists, own pages and the form runtime (0.8.252); list search fields are 350 px wide.
- **Page header** (0.8.763, review E1): own pages that are not a NuListView list start with `<?= nu_page_header($title, ['icon' => 'bi-…',
  'sub' => …, 'tip' => …, 'buttons' => '<button … data-nu-save>…', 'back' => url|false, 'crumbs' => [[label, url], …]]) ?>` (core/nulayout.php) –
  breadcrumb (inside the settings centre: Home / Settings / section, Back → section), h1, subtitle, buttons row. Save of a settings page goes
  into `buttons` (form="<id>"), never below the content; one Save per page.
- **Record pages** (0.8.778 / 0.8.779): the title bar of one record gets class `nuRecHead` – the heading is hidden (the breadcrumb names the record), only the buttons show; a heading with a badge or a control stays visible, compact. The page calls **`nu_body_class('nuRecPage')` before `nu_layout_start()`** (0.8.1341) – the compact look of record pages hangs on `body.nuRecPage` (run.php: every page that prints `.nuRecHead` has the call).
- **Empty lists** (0.8.763, E3): a text `lv_empty_<list key>` + NuListDefs keys `new_url` / `empty_icon` give a list its empty state
  (NuListView::emptyState); search / filters that hide every row show "Show all".
- **Dangerous confirmations** (0.8.763, E4): `nuConfirmAsk(text, onOk, okLabel, 'btn btn-danger', {title, details, note, cancelFirst: true})`;
  form[data-confirm] with a btn-danger OK focuses Cancel by itself. The form runtime's record delete uses it (names the record + sub-form rows).
- **Back** on every own page (0.8.256): `<?= nu_back_button() ?>` (core/nulayout.php) – first button of the buttons row. Since 0.8.1017 nuapp.js points it to the page before (trail in sessionStorage); the server's target is only the fallback – `data-nu-back-fixed` keeps it. Title bars
  (0.8.268) always as on the user form: `<div class="nuTitleBar">` h1 · optional `.nuTitleSub` · LAST a `<div class="d-flex flex-wrap gap-2">`
  with Back and the other buttons (`btn nuBtnAct`, normal size) – never buttons as direct children next to the h1. Target: the breadcrumb parent from its `$parent` map, otherwise Home; record pages link to
  their list. New pages: add the button (and a map entry if they sit below another page).
- **Lists**: `table nu-table` – header with the card's background (no grey band), light uppercase labels, a line below (0.8.208).
  Secondary title bar buttons on phones (0.8.371): `NuListView::page(…, ['more' => [['icon', 'label', 'href', 'title', 'blank', 'id'], …]])`
  – buttons from 576 px on, below that a ⋮ menu right of Add with these entries and Print (users list: Import).
- **Phones, tablets, touch** (0.8.1344, usability review G1–G18): no text below 12 px (.75rem) in our CSS; fields 16 px on touch screens
  (pointer: coarse) – a new field needs nothing; tap targets ≥ 24 px on touch screens (generic rules – new small controls: check with
  the target-size rule of axe); a new page gets the phone header "‹ parent" by itself when it has a breadcrumb or a Back button (nuapp.js
  M1 block); a <th> without text gets a span.visually-hidden name; a row that scrolls sideways needs overflow-x auto only (nuapp.js fades
  and reveals); grid sub-forms are cards on phones (nunext.phone = 'table' opts out).
- **Grey badges / chosen buttons** (0.8.1299): grey count / state badges = `badge text-bg-secondary` (light grey by nuapp.css), a chosen `btn-outline-secondary` is light blue by itself – never set dark grey fills (#6c757d) again.
- **Segmented controls** (0.8.783): a choice of one = `.btn-group` with `.btn-check` radios + `btn-outline-secondary` labels (styled automatically), or links / buttons with `.active` in a `.btn-group.nuSeg`.
- **Tabs**: plain Bootstrap `.nav-tabs`; the underline look (0.8.312: no boxes, grey text, selected = blue text + 2 px blue line below; before: nuBuilder boxes 0.8.266) comes from `nuapp.css` (`--nu-tab-*` variables, `--nu-tab-surface` = background the tabs sit on; dark mode included).
- Confirmations: `<form data-confirm="text" data-confirm-ok="Delete" data-confirm-class="btn btn-danger">`. Combined with `data-nu-once`
  the OK of the dialog uses `requestSubmit()`, so the button still gets its spinner (update page → Install).
- Unsaved-changes guard: `<form data-nu-guard>`. Another form of the page (also after its data-confirm question) asks before it drops what was typed; the form that deletes the record itself or resets everything gets `data-nu-drops-edits`. Send-once forms: `<form data-nu-once>` + `data-nu-busy="…"` on the button
  (and check on the server, e.g. one-time token – see "Back up now" in `pages/nuupdate.php`).
- **Bootstrap JavaScript only through `nuBs`** (`assets/js/nubs.js`, 0.8.244): `nuBs.modal(el[, opts])`, `.tooltip`, `.tooltipOf`,
  `.dropdown`, `.tab`, `.toast`, `.collapse`, `.ready()` – never `bootstrap.X…` in our JS (ESLint global `nuBs`; a new JS file that uses it starts with `/* global nuBs */`, for DeepSource, 0.8.939). Pages that load
  `bootstrap.bundle.min.js` load `nubs.js` right after it. `window.bootstrap` stays for nuBuilder form code.
- Dark mode: `data-bs-theme` on `<html>`; use Bootstrap variables (`var(--bs-…)`) or own tokens with a `[data-bs-theme="dark"]` variant.
- Icons: Bootstrap Icons only (nuBuilder forms may still use Font Awesome).

## Test environment
**`bash dev/env/setup.sh`** builds it from nothing (Linux container, PHP 8.3, Playwright + Chromium are there; do not run `playwright install`), into
`../testenv/` next to the project. It stops when the folder or the database exists already.

| Script | What it does |
|---|---|
| `dev/env/setup.sh` | everything below; `ZAP=1` also OWASP ZAP into `../zap/` (~240 MB, for the gate) |
| `dev/env/servers.sh` | starts MariaDB and the web servers again – **they stop between two turns of a session** (the next two scripts do it by themselves) |
| `dev/env/e2e.sh a,b` | syncs the code and runs single browser tests; without names all; `SQLITE=1` on the SQLite site |
| `dev/env/gate.sh start <version> <changes.txt>` · `wait` | the release gate in the background, ~90 minutes |

- **Test site** `../testenv/nub/nunext` = http://127.0.0.1:8099/nunext/ on the MariaDB database `nutest` (user / password `nu`), globeadmin `globeadmin` / `nu`,
  sample users sample_anna … / `Test1234!`. It lies inside a clone of nuBuilder Forte, so Forte's libraries (TCPDF, PHPMailer, Font Awesome) are found
  and the address is like on a live server (cookie path). PHP messages are shown (`display_errors`): smoke / e2e fail on them. Log: `../testenv/srv.log`.
- **SQLite site** `../testenv/nub/nunextsq` = …:8099/nunextsq/, database `../testenv/sqdb/nunext.db`; the tests' mysql / mysqldump calls go to
  `php dev/tests/sqlq.php <site> query|dump|restore`; the CI job `sqlite` runs `dev/tests/e2e/sqlite.txt`.
- **nuBuilder Forte** for `compat.js` = http://127.0.0.1:8096/ on the same database, PHP messages NOT shown (it prints its own notices into its JSON
  and would time out). Its JS error `nuToast is not defined` (4.9.2) is only noted. `../testenv/f45/nubuilder4.sql` = Forte 4.5 for the installer test.
- **Put back a damaged database:** `mysql nutest < ../testenv/good.sql` after `DROP DATABASE` / `CREATE DATABASE`; SQLite: `sqlq.php <site> restore <file>` with a copy of `../testenv/sqdb/good.db`
  e2e saves the whole database first and restores it; a killed run does not – so never kill one.
- By hand: `rsync -a --exclude /nuconfig.php --exclude /vendor/packs --exclude /_libsrc --exclude _backup ./ <site>/` (the shim `vendor/nuconfig.php` must
  come along), then ~4 s for OPcache. After too many failed sign-ins delete the `login_failed` rows of `zzzzsys_nunext_log` (15 minutes).
- **Static analysis:** PHPStan **2.1.17** (`../phpstan.phar`, the version ci.yml pins – newer ones report false alarms) and ESLint + terser + lightningcss in
  `../node_modules` (ONE npm command – npm removes packages it is not given; terser + lightningcss make the minified copies).
- **OWASP ZAP** alone: `BASE=… DB=… ZAP_MINS=15 node dev/tests/zap.js` (~12 min; public pages, then the globeadmin's). Known alerts with reasons:
  `dev/tests/zap-known.json`; unknown Medium / High fail. Routes left out: `EXCLUDE` in zap.js (they change files, run code by design or end the session).
  Reports in `<tmp>/nunext-zap/`. `NUNEXT_TEST_ZAP=0` skips it in release.py.
- **Library packs:** sources in `../libsrc/<slot>/` – TCPDF `python3 -I dev/tcpdf_assemble.py`, PhpSpreadsheet `dev/pss_assemble.py`; Uppy = npm `uppy` dist/uppy.min.js
  + .css and the 20 locales of `@uppy/locales` dist/, sourceMappingURL lines removed, files VERSION + readme.nubuilder.txt; Adminer = adminer-<v>.php of its GitHub
  release as adminer.php + the adminer.css of the pack before; TinyMCE = npm tinymce, the file list of the pack before. Then `php dev/libpack.php <out>
  ../nunext-signing.key <slot>=<folder> --keep=<libraries.json from GitHub>` (download it fresh), test with the packs installed, give the zips +
  libraries.json to the owner (upload the index last; old zips stay) and check the published files afterwards.
- **Translations of the help** (before a gate): `php dev/doclang.php prune`, `export <lang> <folder>`; `php dev/doclang_tools.php terms <lang> <file>` = the
  translator's instructions (rules, terms, decisions of dev/doclang-notes/); translate (two Sonnet helpers of type general-purpose, five languages each;
  the read-only type cannot write files), `check`, `import`, `doclang_tools.php links <lang> fix`, `status` = 100 %.
  `doclang_tools.php labels <lang>` lists labels left in English (names inside the samples and Forte's own labels stay English on purpose).

Gotchas seen while testing:
- One browser run at a time on a test database: each run ends with a sign-out and puts the database back – a second run (or a sync of other code) beside it fails for no reason of its own.
- The server runs on UTC, the shell perhaps not: a test that needs "today" asks the database (`SELECT CURDATE()`).
- A `node -r <file>` / NODE_OPTIONS preload must not start `npm` or `node` itself (it loads itself again without end).
- Playwright `click()` waits for the navigation it started – use `{noWaitAfter: true}` to look at a page before it leaves.
- In a form with `<input name="action">`, `form.action` is that input – use `form.getAttribute('action')`.
- Screenshots right after a theme switch or typing can catch CSS transitions (colours half way) – wait ~400 ms.
- The App cloner's Run asks with `window.confirm` (accept the dialog in tests).
- SQL Server could not be tested here (image registries blocked, no pdo_sqlsrv): MSSQL code was checked with simulated catalog data
  and the T-SQL parser `sqlglot` – see the short list in `TODO.md` (older details: `dev/TODO-archive.md`).
- Never `pkill -f <name>`: it also matches the shell running the command and ends it – kill by PID (`pgrep -f …`, then `kill`).
- The test database mixes collations on purpose (zzzzsys_user utf8mb4_general_ci, own tables unicode_ci) and zzzzsys_user is MyISAM
  (no transactions – a "dry run" must check first and write afterwards).
- Mail without a real server: a small Python SMTP server on 127.0.0.1:2525 (scratch script) – switch *Use SSL* off for it; or
  `$nuConfigMailLog` (mails written to a file instead, NuMailer::mailLogFile()).
- REST API tests: get a token through the API playground's JSON action `token` (client_ref = the internal client id), then call
  api.php with `Authorization: Bearer …`; give the client's service user the needed rights / scopes for the test and take them back.
- Never use `pkill -f` / `pgrep -f` with a pattern that the shell command itself contains; find the server with
  `ps -eo pid,args | grep "[p]hp .*8099"`.
- Shell JSON / SQL with quotes: pass SQL to `mysql` through stdin (`execSync('mysql …', {input: sql})` in Node), not inside "…".
- Tom Select fields: type into `.ts-control input` of the wrapper and press Enter; options are `.ts-dropdown .option`.
- Long tap on phones: dispatch synthetic `TouchEvent`s (`touchstart`, wait, `touchend`) in `page.evaluate` (context with `hasTouch`).
- Hover delays: move the mouse in small steps (`page.mouse.move`) and wait – tile tooltips need 800 ms of rest.
- The bell polls `?p=notifyapi` every 60 s; a GET there does not refresh the idle time (`NU_PASSIVE`, index.php / NuAuth::user).
- `dev/release.py` refuses a version that is not higher than NU_VERSION: if a release must be rebuilt before it was delivered, set
  NU_VERSION back and remove its CHANGELOG.md section and manifest `changes` entry first (then run with `--no-checks`, the manifest
  signature test fails until the release re-signs it).

## Where things stand (January 2027, 0.8.1758)
**History of all versions with their technical notes: `dev/HISTORY.md`** (newest first; ~500 KB – never read it whole, `grep -n "0.8.1234\|keyword" dev/HISTORY.md`). "see 'Where things stand' 0.8.x" in this file means the entry there. Only the last gate and the versions since it stay here: after a gate move its list to the top of dev/HISTORY.md (the owner, 26 Dec 2026: this file is loaded by every session and helper agent – keep it short).

Last gate 0.8.1758 (smoke, e2e, compat, installer wizard, ZAP; pushed). Published: v0.8.1752 (tag, zip and signature checked 2 Jan 2027).

**Open with the owner** (27 Dec 2026):
- nuBuilder Forte of 27 Dec 2026 (security update): supported since 0.8.1703; its Forms form could not be saved (sbr_html without blanks) – fixed in Forte on 28 Dec 2026 (commit 6d4c98b), databases on ea80518 need Forte's update again.
- Notifications on real phones (0.8.1697) are untested; a user was asked to try Android and iPhone – see TODO.md → "Sound and phone notifications".
- Decisions that wait: TODO.md → "Decisions for the owner".

Since the gate 0.8.1758: nothing yet.
