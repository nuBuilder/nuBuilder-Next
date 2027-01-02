<?php
declare(strict_types=1);

/*
 * nuBuilder Next on the command line (the web server never runs this file: .htaccess, PHP_SAPI).
 *
 * Housekeeping, e.g. every 15 minutes:  *\/15 * * * *  php /var/www/html/nunext/nucron.php > /dev/null
 *     php nucron.php
 *   Removes expired tokens and sessions, old API counters, log rows beyond "Keep the log" (Admin tools → Security check) and temporary
 *   files; finishes an unattended update whose database steps are still pending. Without cron, page views do this now and then.
 *
 * Unattended update – run it as the web server's user (e.g. sudo -u www-data php nucron.php update …), so the new files
 * belong to it:
 *     php nucron.php update --url=https://example.com/nunext.zip [options]
 *     php nucron.php update --zip=/path/nunext.zip [options]
 *     php nucron.php update --github [options]   the newest release of the repository set on the update page (NuGitHub)
 *   options:  --dry-run                 check only (signature, requirements, files, database structure, sample data) – nothing changes
 *             --sha256=<hex>            expected checksum of the package
 *             --backup=auto|files|nubuilder|sql|sql_nologs   (auto = nubuilder: the zzzzsys_* tables without logs; sql = whole database)
 *             --schema=none|missing|safe|all       database columns to add / widen first (safe = as the update page preselects)
 *             --sample=auto|yes|no      refresh the sample data (auto: when the package brings a newer sample version)
 *             --reinstall               install even when the package is not newer
 *             --ignore-integrity        install although the integrity check of the database found problems
 *             --json                    output as JSON
 *             --quiet                   no output when everything is up to date (--github, --libs; an update, a dry run that finds a newer
 *                                       version and every error are printed) – for scheduled tasks
 *             --libs                    also update the library packs (TCPDF, PHPMailer, TinyMCE …) that are installed – after nuBuilder Next, from the
 *                                       GitHub release "libraries", with a self-test; a version you rolled back is not installed again
 *     php nucron.php update --libs [--dry-run] [--json] [--quiet]     only the library packs
 *     php nucron.php update --status [job]     the last jobs / one job
 *     php nucron.php update --finish=<job>     database steps of an installed job (started automatically in a new process)
 *   Exit code: 0 = done / checked / already up to date (--github), 1 = failed, 2 = wrong call (also an unknown or misspelled option: nothing runs).
 *
 * Run a procedure – the crontab decides when, e.g. every day at 6:00:  0 6 * * *  php /var/www/html/nunext/nucron.php run my_procedure
 *     php nucron.php run <procedure code> [--user=<login name>] [--mail=<address>] [--quiet] [--single] [name=value …]
 *   --user   the user it runs as (rights, #USER_ID#; default: the globeadmin)      name=value  hash variables of the run (#name#)
 *   --mail   where the e-mail goes when the run fails (default: the address of Settings → Data & logs; --mail= sends none)
 *   --single only one run of this procedure at a time on this server: while the one before still works, this one is left out (log entry)
 *   --quiet  no output unless it fails. One log entry per run. Exit code: 0 = done, 1 = failed, 2 = wrong call, 3 = left out (--single).
 *
 * Secrets at rest (NuSecret – SMTP copy, 2FA, OAuth mail, single sign-on, webhooks, AI providers; encrypted with $nuConfigSecretKey):
 *     php nucron.php secrets status [--json]       what is encrypted, stored as plain text or cannot be decrypted with the key
 *     php nucron.php secrets seal                  encrypt the secrets stored as plain text with the key of nuconfig.php
 *     php nucron.php secrets rekey --new=<key>|--new=generate [--dry-run] [--force] --yes
 *         decrypts every secret with the key of nuconfig.php, encrypts it with the new key and writes the new key into nuconfig.php –
 *         all or nothing (the database is put back when nuconfig.php cannot be written)
 *     php nucron.php secrets rekey --old=<key> [--dry-run] [--force] --yes
 *         the new key is already in nuconfig.php: decrypts with the old key given here
 *   --force  also when a value cannot be decrypted with the old key (that value is emptied – enter it again)
 *   After a new key: API client secrets and auto login links (HMACs with the key) stop working – give the clients new secrets.
 *   Exit code: 0 = done, 1 = failed / a value cannot be decrypted, 2 = wrong call.
 *
 * Health check – the same checks as index.php?p=health with the key (database, disk, last backup, last cron run):
 *     php nucron.php health [--json]      Exit code: 0 = ok, 1 = a warning, 2 = failed (the database does not answer)
 *
 * Plugins (Update → Plugins) – list them, switch one on / off; off without an id switches every plugin off (a plugin that breaks the pages):
 *     php nucron.php plugins list | on <id> | off [<id>]
 * A task of a plugin (NuPluginApi::task), e.g. from the server's cron – runs as the globeadmin:
 *     php nucron.php plugin <id> <task> [name=value …]      Exit code: 0 = done, 1 = failed, 2 = wrong call.
 *
 * The application as a folder for git (forms, procedures, reports, SQL queries, e-mail templates, snippets, permission items, formats,
 * files, data exports, webhooks, help pages, table structures, access rights by level code, translations – one folder per item, code in
 * files of its own; nuBuilder Forte's own rows are left out). The same database gives the same files, so git shows only real changes:
 *     php nucron.php app export --dir=<folder> [--project=<code>] [--data]   --project: only that project's items; --data: table rows too
 *     php nucron.php app import --dir=<folder> [--yes] [--delete] [--keep=<kind>|<code>,…] [--json]
 *   Without --yes the import only lists what it would do (add new parts, replace changed ones, add missing table columns – tables are
 *   never dropped or changed otherwise). Parts that exist here but not in the folder are listed as "delete?" and stay; --delete
 *   deletes them (not tables, not parts other kept parts still use); --keep protects single ones, e.g. --keep=form|my_form_id.
 *   Before replacing or deleting, the current versions are kept as a restore point in the backup folder.
 *   Exit code: 0 = done / listed, 1 = failed or an item failed, 2 = wrong call.
 *
 * IP access – switched off when the rules lock everybody out (they stay stored):
 *     php nucron.php iprules off
 *
 * Passkeys – removes every passkey of a user (lost device; the globeadmin: his login name or "globeadmin"):
 *     php nucron.php passkeys off <login name>
 *
 * Integrity check of the database – what would make an update fail or leave data broken:
 *     php nucron.php integrity [--json]      Exit code: 0 = no problems (warnings / notes allowed), 1 = problems found
 *
 * Self-test (only with $nuConfigDevMode = true – test installations; the form checks write into the sample application and clean up):
 *     php nucron.php selftest [--sample] [--groups=system,data,forms,rights,features] [--lang=en] [--json]
 *   --sample  install the sample application first when it is missing (the form / rights checks are skipped without it)
 *   --lang    language of the titles (an installed one; default: the installation's fallback)
 *   Exit code: 0 = no failed check (warnings / skipped allowed), 1 = a check failed, 2 = wrong call.
 *
 * Reset database (MySQL / MariaDB, SQL Server: --clean only): deletes ALL tables of the database, imports a nuBuilder
 * Forte (4.x) SQL file (nubuilder4.sql or a complete dump, .sql / .sql.gz / .zip) and creates nuBuilder Next's tables:
 *     php nucron.php reset --sql=<file>|--clean [--check] [--backup] [--sample] [--skip-views] [--accept-incomplete] --yes
 *   Exit code 3: done, but something was left out or changed by the server (listed).
 *   --check  read and check the file only, list the tables that would be deleted – nothing changes (no --yes needed)
 *   --backup a backup with the whole database first (Update → Backups)      --sample  install the sample application afterwards
 */
/*
 * Restore the database part of a backup (MySQL / MariaDB; Update → Backups, file name as listed there or in _backup/):
 *     php nucron.php restore <backup file name> [--check] [--no-backup] --yes
 *   --check      read and check the dump only – nothing changes (no --yes needed)
 *   --no-backup  no backup of the current database first (default: one with the same scope – put back by itself when the restore fails)
 *   Exit code 1 also when row counts differ from the backup afterwards, 3 when something was left out or changed by the server (listed).
 */
if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}
chdir(__DIR__);
require __DIR__ . '/core/nuapp.php';
nu_config();
nu_apply_timezone();
$_SESSION = [];

$args = array_slice($argv, 1);
if (($args[0] ?? '') === 'reset') {
	$ro = [];
	foreach (array_slice($args, 1) as $a) if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $ro[$m[1]] = $m[2] ?? true;
	$usage = "Usage: php nucron.php reset --sql=<file>|--clean [--check] [--backup] [--sample] [--skip-views] [--accept-incomplete] --yes\n";
	if (!NuDbReset::available()) { fwrite(STDERR, "Reset database needs a MySQL / MariaDB or SQL Server database.\n"); exit(2); }
	$file = !empty($ro['clean']) ? NuDbReset::CLEAN : (is_string($ro['sql'] ?? null) ? (string)$ro['sql'] : '');
	if ($file !== NuDbReset::CLEAN && !NuDbReset::filesAllowed()) { fwrite(STDERR, "SQL Server: only --clean (a clean installation from nuBuilder Next's install scripts).\n" . $usage); exit(2); }
	if ($file !== NuDbReset::CLEAN && ($file === '' || !is_file($file))) { fwrite(STDERR, ($file === '' ? 'No --sql=<file>.' : 'File not found: ' . $file) . "\n" . $usage); exit(2); }
	$chk = NuDbReset::check($file);
	echo str_pad('database', 14) . ($chk['database'] ?? '') . "\n" . str_pad('file', 14) . ($file === NuDbReset::CLEAN ? 'clean installation' : basename($file)) . "\n";
	if (!$chk['ok']) { fwrite(STDERR, 'The file cannot be imported: ' . $chk['error'] . "\n"); exit(1); }
	if ($file === NuDbReset::CLEAN) echo str_pad('creates', 14) . $chk['tables'] . " table(s) of nuBuilder Next's install scripts\n";
	else echo str_pad('creates', 14) . $chk['tables'] . ' table(s), ' . $chk['app'] . ' of the application, ' . $chk['forms'] . ' form(s), ' . $chk['users'] . " user(s)\n";
	[$nTab, $nCode] = NuDbReset::countKinds($chk['current']);
	echo str_pad('deletes', 14) . $nTab . ' table(s) / view(s)' . ($nCode ? ' and ' . $nCode . ' procedure(s), function(s), event(s)' : '') . ' now in the database' . "\n";
	if (!empty($chk['unfinished'])) echo str_pad('note', 14) . "the last line its export program writes is missing – the file may have been cut off; imported only with --accept-incomplete\n";
	if (!empty($chk['views_blocked'])) echo str_pad('views', 14) . count($chk['views']) . ' view(s) the database user may not create – left out with --skip-views: '
		. implode(', ', $chk['views']) . "\n";
	if (!empty($ro['check'])) exit(0);
	if (!empty($chk['views_blocked']) && empty($ro['skip-views'])) { fwrite(STDERR, "Nothing done: the database user may not create views – add --skip-views to import without them.\n" . $usage); exit(2); }
	if (!empty($chk['unfinished']) && empty($ro['accept-incomplete'])) { fwrite(STDERR, "Nothing done: the file may be incomplete – add --accept-incomplete to import it anyway.\n" . $usage); exit(2); }
	if (empty($ro['yes'])) { fwrite(STDERR, "Nothing done: add --yes to delete all tables and import the file.\n" . $usage); exit(2); }
	try {
		$r = NuDbReset::run($file, !empty($ro['backup']), !empty($ro['sample']), 'cli', static function (int $done, int $all) {
			fwrite(STDOUT, "\r" . str_pad('progress', 14) . ($all > 0 ? min(100, intdiv($done * 100, $all)) . ' %' : NuFile::size($done)) . '   ');
		});
		echo "\n";
	} catch (Throwable $e) {
		fwrite(STDERR, 'Failed: ' . $e->getMessage() . "\n");
		exit(1);
	}
	if ($r['backup'] !== '') echo str_pad('backup', 14) . $r['backup'] . "\n";
	echo str_pad('dropped', 14) . $r['dropped'] . "\n" . str_pad('statements', 14) . $r['statements'] . "\n" . str_pad('steps', 14) . count($r['steps']) . "\n";
	if (!empty($r['skipped'])) echo str_pad('left out', 14) . implode(', ', $r['skipped']) . "\n";
	if (!empty($r['skipped_sql'])) echo "-- CREATE VIEW statements of the views left out (run them with a user who may create views):\n" . implode(";\n", $r['skipped_sql']) . ";\n";
	if ($r['sample'] !== '') echo str_pad('sample', 14) . ($r['sample'] === 'ok' ? 'installed (Admin tools → Sample data → New passwords)' : 'failed: ' . $r['sample']) . "\n";
	if (!empty($r['changed'])) echo str_pad('changed', 14) . implode("\n" . str_repeat(' ', 14), $r['changed']) . "\n";
	if (!empty($r['not_saved'])) echo str_pad('not in backup', 14) . implode(', ', $r['not_saved']) . "\n";
	echo "Done. Open index.php?p=setupwizard to set up the installation.\n";
	exit(!empty($r['skipped']) || !empty($r['changed']) ? 3 : 0);
}
if (($args[0] ?? '') === 'restore') {
	$usage = "Usage: php nucron.php restore <backup file name> [--check] [--no-backup] --yes\n";
	$name = (string)($args[1] ?? '');
	$flags = array_slice($args, 2);
	if (!NuSqlDump::canRestore()) { fwrite(STDERR, "Restoring the database needs a MySQL / MariaDB database.\n"); exit(2); }
	$f = $name !== '' ? NuUpdate::backupPath(basename($name)) : null;
	if (!$f) { fwrite(STDERR, ($name === '' ? 'No backup named.' : 'Backup not found: ' . $name) . "\n" . $usage); exit(2); }
	$chk = NuSqlDump::restoreCheck($f);
	if (!$chk['ok']) { fwrite(STDERR, 'The backup cannot be restored: ' . $chk['error'] . "\n"); exit(1); }
	echo str_pad('backup', 14) . basename($f) . "\n" . str_pad('version', 14) . $chk['version'] . ' (' . $chk['created'] . ")\n" . str_pad('scope', 14) . $chk['scope']
		. "\n" . str_pad('creates', 14) . $chk['tables'] . ' table(s), ' . $chk['rows'] . " row(s)\n" . str_pad('drops', 14) . $chk['drops'] . " table(s) / object(s) first\n";
	if ($chk['missing']) echo str_pad('not in it', 14) . implode(', ', $chk['missing']) . "\n";
	if ($chk['old']) echo str_pad('note', 14) . "made before 0.8.1708 on MySQL 8: columns with DEFAULT CURRENT_TIMESTAMP (or another expression) are not in it and get the time of the restore\n";
	if (in_array('--check', $flags, true)) exit(0);
	if (!in_array('--yes', $flags, true)) { fwrite(STDERR, "Nothing done: add --yes to replace the database.\n" . $usage); exit(2); }
	NuAuth::cliGlobeadmin();
	try {
		$r = NuSqlDump::restore($f, !in_array('--no-backup', $flags, true), 'cli', static function (int $done, int $all) {
			fwrite(STDOUT, "\r" . str_pad('progress', 14) . ($all > 0 ? min(100, intdiv($done * 100, $all)) . ' %' : NuFile::size($done)) . '   ');
		});
	} catch (Throwable $e) {
		fwrite(STDERR, "\nFailed: " . $e->getMessage() . "\n");
		exit(1);
	}
	echo "\n";
	if ($r['safety'] !== '') echo str_pad('safety', 14) . $r['safety'] . "\n";
	echo str_pad('dropped', 14) . $r['dropped'] . "\n" . str_pad('statements', 14) . $r['statements'] . "\n" . str_pad('steps', 14) . count($r['steps']) . "\n";
	if ($r['from_file']) echo str_pad('from', 14) . "the database file of the backup (SQLite)\n";
	if ($r['checked']) echo str_pad('row counts', 14) . ($r['mismatch'] ? count($r['mismatch']) . ' of ' . $r['checked'] . ' table(s) differ (backup → now): '
		. NuSqlDump::diffText($r['mismatch']) : $r['checked'] . ' table(s) as in the backup') . "\n";
	if ($r['skipped']) echo str_pad('left out', 14) . implode(', ', $r['skipped']) . "\n-- their SQL:\n" . implode(";\n", $r['skipped_sql']) . ";\n";
	if ($r['changed']) echo str_pad('changed', 14) . implode("\n" . str_repeat(' ', 14), $r['changed']) . "\n";
	echo "Done.\n";
	exit($r['mismatch'] ? 1 : ($r['skipped'] || $r['changed'] ? 3 : 0));
}
if (($args[0] ?? '') === 'run') {
	$ro = NuCronRun::parse(array_slice($args, 1));
	if (is_string($ro)) { fwrite(STDERR, $ro . "\nUsage: php nucron.php run <procedure code> [--user=<login name>] [--mail=<address>] [--quiet] [--single] [name=value …]\n"); exit(2); }
	$rr = NuCronRun::run($ro);
	if ($rr['log_error'] !== '') fwrite(STDERR, 'The run is not in the log: ' . $rr['log_error'] . "\n");
	if ($rr['skipped']) {
		if (!$ro['quiet']) echo $ro['code'] . " is still running – left out this time\n";
		exit(3);
	}
	if ($rr['output'] !== '' && (!$ro['quiet'] || !$rr['ok'])) echo rtrim($rr['output'], "\n") . "\n";
	if (!$rr['ok']) {
		fwrite(STDERR, $ro['code'] . ' failed: ' . $rr['error'] . "\n");
		if ($rr['mailed']) fwrite(STDERR, 'E-mail sent to ' . implode(', ', $rr['mailed']) . "\n");
		if ($rr['mail_error'] !== '') fwrite(STDERR, 'E-mail not sent: ' . $rr['mail_error'] . "\n");
		exit(1);
	}
	if (!$ro['quiet']) echo $ro['code'] . ' done (' . $rr['ms'] . " ms)\n";
	exit(0);
}
if (($args[0] ?? '') === 'health') {
	$hr = NuHealth::report(true);
	if (in_array('--json', $args, true)) echo json_encode($hr, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
	else {
		echo 'status ' . $hr['status'] . "\n";
		foreach ($hr['checks'] ?? [] as $k => $c) echo str_pad($k, 12) . str_pad($c['status'], 8) . json_encode(array_diff_key($c, ['status' => 1]), JSON_UNESCAPED_SLASHES) . "\n";
	}
	exit($hr['status'] === 'ok' ? 0 : ($hr['status'] === 'warn' ? 1 : 2));
}
if (($args[0] ?? '') === 'secrets') {
	$sub = (string)($args[1] ?? '');
	$so = [];
	foreach (array_slice($args, 2) as $a) if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $so[$m[1]] = $m[2] ?? true; else { fwrite(STDERR, "Unknown argument: $a\n"); exit(2); }
	NuAuth::cliGlobeadmin();
	if ($sub === 'status') {
		$st = NuSecret::status();
		if (!empty($so['json'])) { echo json_encode($st, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"; exit(0); }
		echo 'key ' . ($st['key'] ? 'set' : 'MISSING') . ', libsodium ' . ($st['sodium'] ? 'yes' : 'NO') . "\n";
		foreach ($st['places'] as $pl => $c) echo str_pad($pl, 12) . 'encrypted ' . $c['sealed'] . ', plain ' . $c['plain'] . ', unreadable ' . $c['bad']
			. ($c['locked'] ? ', behind a password ' . $c['locked'] : '') . "\n";
		echo str_pad('smtp_shared', 12) . ($st['smtp_shared'] ? 'plain text in zzzzsys_setup (nuBuilder Forte reads it)' : 'empty') . ($st['smtp_only'] ? ' – kept only by nuBuilder Next' : '') . "\n";
		if ($st['api_clients']) echo str_pad('api_clients', 12) . $st['api_clients'] . " (HMAC with the key – a new key needs new client secrets)\n";
		exit($st['total']['bad'] ? 1 : 0);
	}
	if ($sub === 'seal') {
		if (!NuSecret::available()) { fwrite(STDERR, "No \$nuConfigSecretKey in nuconfig.php (or no libsodium).\n"); exit(1); }
		$n = NuSecret::sealPlain();
		NuLog::write('secrets_sealed', 'zzzzsys_nunext_setting', '', ['count' => $n, 'by' => 'cli'], ['id' => 'cli', 'login' => 'cli']);
		echo $n . " secret(s) encrypted.\n";
		exit(0);
	}
	if ($sub === 'rekey') {
		$dry = !empty($so['dry-run']);
		if (!$dry && empty($so['yes'])) { fwrite(STDERR, "Add --yes (or --dry-run to check only).\n"); exit(2); }
		$cur = NuSecret::key();
		if (isset($so['old'])) {
			$old = (string)$so['old'];
			$new = $cur;
			$write = false;
			if (isset($so['new'])) { fwrite(STDERR, "Use either --old (new key already in nuconfig.php) or --new.\n"); exit(2); }
		} else {
			$new = (string)($so['new'] ?? '');
			if ($new === 'generate') $new = bin2hex(random_bytes(32));
			$old = $cur;
			$write = true;
			if ($new === '') { fwrite(STDERR, "Usage: php nucron.php secrets rekey --new=<key>|--new=generate [--dry-run] --yes  or  --old=<key> --yes\n"); exit(2); }
		}
		if (strlen($new) < 32) { fwrite(STDERR, "The new key must have at least 32 characters.\n"); exit(2); }
		if ($old === $new) { fwrite(STDERR, "The old and the new key are the same.\n"); exit(2); }
		try {
			$r = NuSecret::rekey($old, $new, $dry, !empty($so['force']), $write ? static function () use ($new) {
				$err = NuConfigFile::setVariable('nuConfigSecretKey', var_export($new, true));
				if ($err !== '') throw new RuntimeException('nuconfig.php: ' . $err);
			} : null);
		} catch (Throwable $e) {
			fwrite(STDERR, 'Nothing changed: ' . $e->getMessage() . "\n");
			exit(1);
		}
		if ($r['bad']) fwrite(STDERR, count($r['bad']) . ' value(s) cannot be decrypted with the old key: ' . implode(', ', $r['bad']) . (!empty($so['force']) && !$dry ? ' – emptied' : '') . "\n");
		if ($r['locked']) fwrite(STDERR, $r['locked'] . " AI provider key(s) behind a password: enter the API key again after the change.\n");
		if ($dry) { echo $r['ok'] ? "Check passed – every secret can be decrypted with the old key.\n" : "Check failed.\n"; exit($r['ok'] ? 0 : 1); }
		if (!$r['ok'] || ($r['bad'] && empty($so['force']))) { fwrite(STDERR, "Nothing changed (use --force to continue anyway).\n"); exit(1); }
		NuLog::write('secrets_rekeyed', 'nuconfig.php', '', ['count' => $r['changed'], 'emptied' => count($r['bad']), 'by' => 'cli'], ['id' => 'cli', 'login' => 'cli']);   // never a key
		echo $r['changed'] . ' secret(s) re-encrypted' . ($write ? ', new key written to nuconfig.php' : '') . ".\n";
		$st = NuSecret::status($new);
		if ($st['api_clients']) echo 'Give the ' . $st['api_clients'] . " API client(s) new secrets (Settings → API clients); auto login links sent before no longer work.\n";
		exit(0);
	}
	fwrite(STDERR, "Usage: php nucron.php secrets status|seal|rekey …\n");
	exit(2);
}
if (($args[0] ?? '') === 'plugins') {
	$sub = (string)($args[1] ?? 'list');
	$pid = (string)($args[2] ?? '');
	if ($sub === 'list') {
		$st = NuPlugin::state();
		foreach (NuPlugin::installed() as $id => $p) {
			$m = $p['manifest'];
			echo str_pad($id, 22) . str_pad($m ? (string)$m['version'] : '?', 12) . (isset($st['on'][$id]) ? 'on' : (isset($st['failed'][$id]) ? 'off after an error: ' . $st['failed'][$id]['error'] : 'off'))
				. ($m ? '' : '  ' . $p['error']) . "\n";
		}
		exit(0);
	}
	if ($sub === 'off') {
		$ids = $pid !== '' ? [$pid] : array_keys((array)NuPlugin::state()['on']);
		foreach ($ids as $id) { NuPlugin::disable((string)$id); echo "Plugin $id switched off.\n"; }
		if (!$ids) echo "No plugin is switched on.\n";
		exit(0);
	}
	if ($sub === 'on' && $pid !== '') {
		$err = NuPlugin::enable($pid);
		if ($err !== null) { fwrite(STDERR, $err . "\n"); exit(1); }
		echo "Plugin $pid switched on.\n";
		exit(0);
	}
	fwrite(STDERR, "Usage: php nucron.php plugins list | on <id> | off [<id>]\n");
	exit(2);
}
if (($args[0] ?? '') === 'plugin') {
	$pid = (string)($args[1] ?? '');
	$task = (string)($args[2] ?? '');
	if ($pid === '' || $task === '') { fwrite(STDERR, "Usage: php nucron.php plugin <id> <task> [name=value …]\n"); exit(2); }
	$kv = [];
	foreach (array_slice($args, 3) as $a) if (preg_match('/^([A-Za-z_][\w]*)=(.*)$/s', $a, $m)) $kv[$m[1]] = $m[2];
	NuAuth::cliGlobeadmin();
	[$ok, $msg] = NuPlugin::runTask($pid, $task, $kv);
	if ($msg !== '') { if ($ok) echo $msg . "\n"; else fwrite(STDERR, $msg . "\n"); }
	exit($ok ? 0 : 1);
}
if (($args[0] ?? '') === 'iprules') {
	if (($args[1] ?? '') !== 'off') { fwrite(STDERR, "Usage: php nucron.php iprules off\n"); exit(2); }
	echo NuIpAccess::switchOff('cli') ? "IP access switched off (the rules are kept: Settings → Security → IP access).\n" : "IP access was already off.\n";
	exit(0);
}
if (($args[0] ?? '') === 'passkeys') {
	$who = (string)($args[2] ?? '');
	if (($args[1] ?? '') !== 'off' || $who === '') { fwrite(STDERR, "Usage: php nucron.php passkeys off <login name>\n"); exit(2); }
	$id = $who === 'globeadmin' || hash_equals((string)nu_cfg('nuConfigDBGlobeadminUsername'), $who) ? 'globeadmin'
		: (string)nu_db()->value('SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_login_name = ?', [$who]);
	if ($id === '') { fwrite(STDERR, "No user with the login name $who.\n"); exit(1); }
	$n = NuPasskey::removeAll($id);
	if ($n > 0) NuLog::write('passkeys_removed', NuPasskey::TABLE, '', ['user' => $who, 'count' => $n, 'by' => 'cli'], ['id' => 'cli', 'login' => 'cli']);
	echo $n . " passkey(s) of $who removed.\n";
	exit(0);
}
if (($args[0] ?? '') === 'selftest') {
	$so = [];
	foreach (array_slice($args, 1) as $a) if (preg_match('/^--([a-z]+)(?:=(.*))?$/s', $a, $m)) $so[$m[1]] = $m[2] ?? true; else { fwrite(STDERR, "Unknown argument: $a\n"); exit(2); }
	if (empty(nu_cfg('nuConfigDevMode'))) { fwrite(STDERR, "The self-test needs \$nuConfigDevMode = true in nuconfig.php (test installations only).\n"); exit(2); }
	$groups = is_string($so['groups'] ?? null) ? array_values(array_filter(explode(',', (string)$so['groups']))) : [];
	if ($bad = array_diff($groups, NuSelfTest::GROUPS)) { fwrite(STDERR, 'Unknown group(s): ' . implode(', ', $bad) . ' – ' . implode(', ', NuSelfTest::GROUPS) . "\n"); exit(2); }
	NuAuth::cliGlobeadmin();
	if (is_string($so['lang'] ?? null) && NuLanguages::has((string)$so['lang'])) $_SESSION[NuSess::LANG] = (string)$so['lang'];
	if (!empty($so['sample']) && !NuSample::status()['installed']) {
		try { NuSample::install(); echo str_pad('sample', 10) . "installed\n"; } catch (Throwable $e) { fwrite(STDERR, 'Sample application: ' . $e->getMessage() . "\n"); exit(1); }
	}
	$res = NuSelfTest::run($groups);
	$sum = array_count_values(array_column($res, 'status'));
	if (!empty($so['json'])) echo json_encode(['summary' => $sum, 'results' => $res], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
	else {
		foreach ($res as $r) echo str_pad($r['status'], 6) . str_pad($r['group'], 10) . str_pad($r['id'], 18) . str_pad($r['ms'] . ' ms', 9) . $r['title']
			. ($r['detail'] !== '' ? ' – ' . $r['detail'] : '') . "\n";
		echo 'ok ' . ($sum['ok'] ?? 0) . ', warn ' . ($sum['warn'] ?? 0) . ', fail ' . ($sum['fail'] ?? 0) . ', skip ' . ($sum['skip'] ?? 0) . "\n";
	}
	exit(!empty($sum['fail']) ? 1 : 0);
}
if (($args[0] ?? '') === 'app') {
	$ao = [];
	foreach (array_slice($args, 2) as $a) if (preg_match('/^--([a-z]+)(?:=(.*))?$/s', $a, $m)) $ao[$m[1]] = $m[2] ?? true; else { fwrite(STDERR, "Unknown argument: $a\n"); exit(2); }
	$sub = (string)($args[1] ?? '');
	$dir = is_string($ao['dir'] ?? null) ? (string)$ao['dir'] : '';
	if (!in_array($sub, ['export', 'import'], true) || $dir === '') { fwrite(STDERR, "Usage: php nucron.php app export|import --dir=<folder> …\n"); exit(2); }
	NuAuth::cliGlobeadmin();
	try {
		if ($sub === 'export') {
			$code = is_string($ao['project'] ?? null) ? (string)$ao['project'] : '';
			if ($code !== '') {
				$pid = (string)(nu_db()->value('SELECT zzzzsys_nunext_project_id FROM zzzzsys_nunext_project WHERE code = ?', [$code]) ?: '');
				if ($pid === '') { fwrite(STDERR, "No project with the code $code\n"); exit(2); }
				$pkg = NuProjectPackage::export($pid, !empty($ao['data']));
			} else {
				$pkg = NuProjectPackage::exportAll(!empty($ao['data']));
			}
			$w = NuAppFolder::write($dir, $pkg);
			echo 'written ' . $w['files'] . ' files to ' . $dir . "\n";
			exit(0);
		}
		$pkg = NuAppFolder::read($dir);
		$plan = NuProjectPackage::check($pkg);
		$keep = array_flip(array_filter(array_map('trim', explode(',', is_string($ao['keep'] ?? null) ? (string)$ao['keep'] : ''))));
		$acts = [];
		foreach ($plan as &$c) {                           // "only here": deleted only with --delete and not protected by --keep
			if (!in_array('delete', $c['actions'], true)) continue;
			$c['action'] = !empty($ao['delete']) && !isset($keep[$c['key']]) ? 'delete' : 'skip';
			$acts[$c['key']] = $c['action'];
		}
		unset($c);
		if (empty($ao['yes'])) {
			if (!empty($ao['json'])) { echo json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"; exit(0); }
			foreach ($plan as $c) {
				if (in_array($c['state'], ['same', 'exists'], true)) continue;
				$a = $c['state'] === 'only' && $c['action'] === 'skip' && in_array('delete', $c['actions'], true) ? 'delete?' : $c['action'];
				echo str_pad($a, 8) . str_pad($c['state'], 11) . str_pad($c['kind'], 14) . $c['key'] . ' ' . $c['label'] . ($c['note'] !== '' ? ' – ' . $c['note'] : '') . "\n";
			}
			$cnt = array_count_values(array_column($plan, 'action'));
			echo 'add ' . ($cnt['add'] ?? 0) . ', replace ' . ($cnt['replace'] ?? 0) . ', delete ' . ($cnt['delete'] ?? 0) . ', skip ' . ($cnt['skip'] ?? 0)
				. " – run again with --yes to import\n";
			exit(0);
		}
		$r = NuProjectPackage::import($pkg, $acts);
		if (!empty($ao['json'])) echo json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
		else {
			foreach ($r['done'] as $k => $n) echo str_pad((string)$n, 6) . $k . "\n";
			foreach ($r['deleted'] as $k => $n) echo str_pad((string)$n, 6) . $k . " deleted\n";
			foreach ($r['errors'] as $e) fwrite(STDERR, 'error: ' . $e . "\n");
			if ($r['restore'] !== '') echo 'restore point: ' . NuUpdate::backupDir() . '/' . $r['restore'] . "\n";
		}
		exit($r['errors'] ? 1 : 0);
	} catch (Throwable $e) {
		fwrite(STDERR, $e->getMessage() . "\n");
		exit(1);
	}
}
if (($args[0] ?? '') === 'integrity') {
	$ic = NuIntegrity::run();
	if (in_array('--json', $args, true)) echo json_encode(NuIntegrity::summary($ic), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
	else echo implode("\n", NuIntegrity::lines($ic)) . "\n";
	exit($ic['errors'] ? 1 : 0);
}
if (($args[0] ?? '') !== 'update') {
	$done = NuHousekeeping::run('cron');
	foreach ($done as $k => $n) echo str_pad($k, 14) . ($n < 0 ? 'error (see the PHP error log)' : $n) . "\n";
	foreach (NuAutoUpdate::finishPending() as $job) echo str_pad('update', 14) . 'finished job ' . $job . "\n";
	exit(0);
}

// ---------------------------------------------------------------------- update
[$opt, $flags, $wrong] = NuAutoUpdate::arguments(array_slice($args, 1));
$usage = "Usage: php nucron.php update --url=https://…/nunext.zip | --zip=/path/nunext.zip | --github [--dry-run] [--sha256=…] [--backup=…] [--schema=…]\n"
	. "           [--sample=…] [--reinstall] [--ignore-integrity] [--libs] [--json] [--quiet]\n"
	. "       php nucron.php update --libs [--dry-run] [--json] [--quiet]\n       php nucron.php update --status [job]\n";
if ($wrong) {                                      // never go on: a misspelled --dry-run would install
	fwrite(STDERR, implode("\n", $wrong) . "\n" . $usage);
	exit(2);
}
$json = !empty($flags['json']);
$out = static function (array $r) use ($json): void {
	if ($json) { echo json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"; return; }
	foreach ($r as $k => $v) {
		if ($v === null || $v === [] || $k === 'options') continue;
		if ($k === 'requirements' && is_array($v)) $v = array_map(static fn($q) => (!empty($q['ok']) ? 'ok   ' : 'FAIL ') . $q['check'] . ': ' . $q['detail'], $v);
		if ($k === 'database' && is_array($v)) {                         // database changes of the update, readable
			$lines = !empty($v['none']) ? ['no changes to the database'] : [];
			if (empty($v['described'])) $lines[] = '(the package does not describe its database steps – structure only)';
			foreach ((array)($v['steps'] ?? []) as $st) $lines[] = 'step ' . $st['id'] . ': ' . $st['description'];
			if (!empty($v['kept'])) $lines[] = count($v['kept']) . ' column(s) larger in the database than expected – left as they are (--schema=all would change them)';
			foreach ((array)($v['tables'] ?? []) as $t => $list) foreach ($list as $it) {
				$lines[] = $t . ': ' . $it['kind'] . ' – ' . $it['what'] . (isset($it['step']) ? ' (step ' . $it['step'] . ')' : '') . (!empty($it['risky']) ? ' (not safe)' : '');
				foreach ((array)($it['sql'] ?? []) as $q) $lines[] = '    ' . str_replace("\n", ' ', $q);
			}
			$v = $lines;
		}
		if (in_array($k, ['packs', 'packs_kept'], true) && is_array($v)) {
			$v = array_map(static fn($x) => $x['library'] . ' ' . $x['from'] . ($k === 'packs' ? ' → ' . $x['to'] : ' stays: ' . $x['to'] . ' was rolled back'), $v);
		}
		if (is_array($v)) $v = array_is_list($v) ? implode("\n" . str_repeat(' ', 16), array_map(static fn($x) => is_array($x) ? json_encode($x, JSON_UNESCAPED_UNICODE) : (string)$x, $v))
			: json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		elseif (is_bool($v)) $v = $v ? 'yes' : 'no';
		echo str_pad((string)$k, 18) . $v . "\n";
	}
};

if (!empty($flags['status'])) {
	$job = (string)($opt['_job'] ?? '');
	$r = $job !== '' ? (NuAutoUpdate::job($job) ?? ['errors' => ['Unknown job.']]) : ['installed' => NU_VERSION,
		'jobs' => array_map(static fn($j) => $j['job'] . '  ' . $j['status'] . '  ' . $j['from'] . ' → ' . $j['to'] . '  ' . $j['started'], NuAutoUpdate::jobs())];
	$out($r);
	exit(isset($r['errors']) ? 1 : 0);
}
if (isset($opt['finish'])) {
	$r = NuAutoUpdate::finish((string)$opt['finish']);
	$out($r);
	exit(!empty($r['ok']) ? 0 : 1);
}

// a step with the NEW code: a new PHP process (the classes of this one are the old ones); null = could not be started
$child = static function (string $args): ?array {
	if (!function_exists('proc_open')) return null;
	$p = proc_open(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' update ' . $args . ' --json', [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
	if (!is_resource($p)) return null;
	$res = json_decode((string)stream_get_contents($pipes[1]), true);
	fclose($pipes[1]); fclose($pipes[2]);
	proc_close($p);
	return is_array($res) ? $res : null;
};
// nothing to report with --quiet: everything is up to date
$quiet = static fn(array $r): bool => !empty($flags['quiet']) && !empty($r['ok']) && ($r['status'] ?? '') === 'up_to_date';
$libs = !empty($flags['libs']);
// database steps of an earlier run that could not start a second process (proc_open switched off): finished now, by the new code
$finished = [];
if (empty($flags['dry_run'])) foreach (NuAutoUpdate::finishPending() as $job) $finished[$job] = NuAutoUpdate::job($job) ?? [];
foreach ($finished as $job => $j) {
	if (!$json) echo str_pad('finished', 18) . 'job ' . $job . '  ' . ($j['from'] ?? '') . ' → ' . ($j['to'] ?? '') . '  ' . ($j['status'] ?? '') . "\n";
	if (($j['status'] ?? '') === 'failed') { fwrite(STDERR, implode("\n", (array)($j['errors'] ?? [])) . "\n"); exit(1); }
}
if ($libs && empty($flags['github']) && !array_intersect_key($opt, ['url' => 1, 'zip' => 1])) {      // only the library packs
	$r = NuAutoUpdate::packs(!empty($flags['dry_run']));
	if (!$quiet($r)) $out($r);
	exit($r['ok'] ? 0 : 1);
}

[$o, $errors] = NuAutoUpdate::options($opt + $flags, true);
if ($errors) {
	fwrite(STDERR, implode("\n", $errors) . "\n" . $usage);
	exit(2);
}
$r = NuAutoUpdate::run($o, 'cli');
if ($r['ok'] && ($r['status'] ?? '') === 'installed') {
	$res = $child('--finish=' . escapeshellarg((string)$r['job']));                  // the database steps
	if (is_array($res)) {
		$r['status'] = (string)($res['status'] ?? $r['status']);
		$r['ok'] = !empty($res['ok']);
		foreach (['steps', 'sample_error', 'errors', 'finished'] as $k) if (isset($res[$k])) $r[$k] = $res[$k];
		if (isset($res['sample'])) $r['sample_refreshed'] = $res['sample'];
	} else {
		$r['pending'] = 'Database steps not run yet: php nucron.php update --finish=' . $r['job'] . ' (or the next run of nucron.php, or the update page).'
			. (function_exists('proc_open') ? '' : ' PHP may not start a second process here: proc_open is in disable_functions (php.ini).');
	}
	if (!empty($r['sample_refreshed'])) $r['sample_passwords'] = 'The sample users have new passwords: Admin tools → Sample data → New passwords.';
}
if ($libs && $r['ok']) {
	$p = in_array($r['status'], ['up_to_date', 'checked'], true) ? NuAutoUpdate::packs($o['dry_run']) : (isset($r['pending']) ? null : $child('--libs'));
	$r = $p !== null ? NuAutoUpdate::withPacks($r, $p) : $r + ['packs_pending' => 'Library packs not updated yet: php nucron.php update --libs'];
}
if (!$quiet($r)) $out($r);
exit(!empty($r['ok']) ? 0 : 1);
