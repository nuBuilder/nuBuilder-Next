<?php
declare(strict_types=1);

/*
 * Work that is done by two at once or stops half way, tested in PHP against a test installation (the browser test half_done_server runs it):
 *   php dev/tests/php/halfdone.php <site folder>
 * It writes into the sample application and cleans up; prints "ok" or the failures.
 */
chdir((string)($argv[1] ?? '.'));
require getcwd() . '/core/nuapp.php';
$db = nu_db();
$bad = [];
$n = 0;
$is = static function (string $what, bool $ok, mixed $got = null) use (&$bad, &$n): void { $n++; if (!$ok) $bad[] = $what . ($got === null ? '' : ': ' . json_encode($got, JSON_UNESCAPED_UNICODE)); };
// signed in as the globeadmin
foreach (['user' => ['id' => 'globeadmin', 'login' => 'globeadmin', 'name' => 'globeadmin', 'globeadmin' => true, 'access' => '', 'access_id' => '', 'email' => '', 'language' => '', 'team' => '', 'department' => '', 'position' => ''],
	'loaded' => true] as $k => $v) (new ReflectionProperty('NuAuth', $k))->setValue(null, $v);
NuSchema::ensure();
$rm = static function (string $d) use (&$rm): void { foreach (is_dir($d) ? array_diff(scandir($d) ?: [], ['.', '..']) : [] as $f) is_dir("$d/$f") ? $rm("$d/$f") : unlink("$d/$f"); if (is_dir($d)) rmdir($d); };

// ------------------------------------------------------------------ webhooks: one call is sent by one run
$W = 'zzzzsys_nunext_webhook'; $C = 'zzzzsys_nunext_webhook_call';
$now = date('Y-m-d H:i:s');
$db->insert($W, [$W . '_id' => 'e2ewh', 'name' => 'e2e', 'active' => 1, 'forms' => '[]', 'events' => '["update"]', 'url' => 'https://1.1.1.1/x', 'secret' => 'plain:x', 'updated_at' => $now]);
$call = static function (string $id) use ($db, $C, $now): void {
	$db->insert($C, [$C . '_id' => $id, 'webhook_id' => 'e2ewh', 'event' => 'update', 'form_id' => 'f', 'record_id' => '1', 'body' => '{}', 'status' => 'pending', 'attempts' => 0,
		'next_at' => date('Y-m-d H:i:s', time() - 5), 'created_at' => $now, 'source' => 'e2e']);
};
$call('e2ewh1');
$sent = 0;
NuWebhook::$transport = static function () use (&$sent): array { if (++$sent === 1) NuWebhook::attempt('e2ewh1'); return [200, 'ok', '']; };   // the second run while the first sends
NuWebhook::attempt('e2ewh1');
$is('webhook sent once', $sent === 1, $sent);
$is('webhook sent', $db->value("SELECT status FROM $C WHERE {$C}_id = 'e2ewh1'") === 'sent');
$call('e2ewh2');
NuWebhook::$transport = static function () use ($db, $C): array {       // its claim ran out, another run delivered it: this failure does not count
	$db->run("UPDATE $C SET status = 'sent', attempts = 2 WHERE {$C}_id = 'e2ewh2'");
	return [500, '', ''];
};
NuWebhook::attempt('e2ewh2');
$is('late failure does not replace sent', $db->value("SELECT status FROM $C WHERE {$C}_id = 'e2ewh2'") === 'sent');
$call('e2ewh3');
NuWebhook::$transport = static fn(): array => [500, '', ''];
NuWebhook::attempt('e2ewh3');
$is('a failure waits', $db->one("SELECT status, attempts FROM $C WHERE {$C}_id = 'e2ewh3'") === ['status' => 'pending', 'attempts' => 1] || (int)$db->value("SELECT attempts FROM $C WHERE {$C}_id = 'e2ewh3'") === 1);
$is('not due: not sent', NuWebhook::attempt('e2ewh3') === null);
$r = NuWebhook::resend('e2ewh3');
$is('sent again by hand', $r !== null && $r['code'] === 500, $r);
$db->run("DELETE FROM zzzzsys_nunext_webhook_try WHERE call_id LIKE 'e2ewh%'");
$db->run("DELETE FROM $C WHERE {$C}_id LIKE 'e2ewh%'");
$db->run("DELETE FROM $W WHERE {$W}_id = 'e2ewh'");

// ------------------------------------------------------------------ recycle bin: what cannot be restored stays
$meta = NuFormMeta::load('sampleorder');
$oid = 'sample_ord_2';
$items = $db->all('SELECT * FROM sample_order_item WHERE ori_sample_order_id = ?', [$oid]);
if ($meta && $items) {
	$js = (string)$db->value("SELECT sfo_json FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'");
	$j = json_decode($js, true) ?: [];
	$j['nunext']['recycle'] = ['days' => 30];
	$db->update('zzzzsys_form', ['sfo_json' => json_encode($j)], 'zzzzsys_form_id', 'sampleorder');
	NuFormMeta::forget('sampleorder');
	$meta = NuFormMeta::load('sampleorder');
	$row = $db->one('SELECT * FROM sample_order WHERE sample_order_id = ?', [$oid]);
	$key = (string)$items[0]['sample_order_item_id'];
	$id = NuRecycle::keep($meta, $oid, $row + ['ord_gone' => 'old text'], [['sample_order_item', 'ori_sample_order_id', 'sample_order_item_id', $items]]);
	$db->run('DELETE FROM sample_order_item WHERE ori_sample_order_id = ?', [$oid]);
	$db->run('DELETE FROM sample_order WHERE sample_order_id = ?', [$oid]);
	$db->insert('sample_order_item', ['sample_order_item_id' => $key, 'ori_sample_order_id' => 'other', 'ori_qty' => 1]);     // the key was taken meanwhile
	$a = NuRecycle::restore((string)$id);
	$is('record restored', $a['ok'] && $db->value('SELECT COUNT(*) FROM sample_order WHERE sample_order_id = ?', [$oid]) == 1, $a);
	$e = NuRecycle::get((string)$id);
	$is('the rest stays in the bin', $e && count($e['parsed']['subs'][0]['rows'] ?? []) === 1 && ($e['parsed']['late'][0]['vals']['ord_gone'] ?? '') === 'old text' && (int)$e['sub_rows'] === 1, $e['parsed'] ?? null);
	$is('the other row is untouched', $db->value('SELECT ori_sample_order_id FROM sample_order_item WHERE sample_order_item_id = ?', [$key]) === 'other');
	$db->run("DELETE FROM sample_order_item WHERE sample_order_item_id = ? AND ori_sample_order_id = 'other'", [$key]);
	$db->exec('ALTER TABLE sample_order ADD COLUMN ord_gone varchar(50) NULL');
	NuDB::forgetColumns('');
	$b = NuRecycle::restore((string)$id);
	$is('second restore brings the rest', $b['ok'] && NuRecycle::get((string)$id) === null
		&& $db->value('SELECT ord_gone FROM sample_order WHERE sample_order_id = ?', [$oid]) === 'old text'
		&& (int)$db->value('SELECT COUNT(*) FROM sample_order_item WHERE ori_sample_order_id = ?', [$oid]) === count($items)
		&& (int)$db->value('SELECT COUNT(*) FROM sample_order WHERE sample_order_id = ?', [$oid]) === 1, $b);
	$db->exec('ALTER TABLE sample_order DROP COLUMN ord_gone');
	$db->update('zzzzsys_form', ['sfo_json' => $js], 'zzzzsys_form_id', 'sampleorder');
	NuDB::forgetColumns('');
	NuFormMeta::forget('sampleorder');
}

// ------------------------------------------------------------------ publishing a draft: the checked draft, or nothing
$fid = 'samplecustomer';
$d = NuFormDraft::openFor($fid) ?? NuFormDraft::start($fid, '');
$did = (string)$d['zzzzsys_nunext_form_draft_id'];
$snap = NuFormDraft::snapshotOf($d);
$desc = (string)$snap['form']['sfo_description'];
$snap['form']['sfo_description'] = $desc . ' e2e';
$rev = NuFormDraft::save($did, (int)$d['rev'], $snap, 'e2e');
$err = '';
try { NuFormDraft::publish($did, '', false, true, $rev - 1); } catch (NuDraftRevException) { $err = 'rev'; }
$is('an older draft is not published', $err === 'rev' && $db->value('SELECT sfo_description FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$fid]) === $desc, $err);
$hist = (int)$db->value('SELECT COUNT(*) FROM zzzzsys_nunext_form_history WHERE form_id = ?', [$fid]);
$p = NuFormDraft::publish($did, '', false, true, $rev);
$is('published', !empty($p['ok']) && $db->value('SELECT sfo_description FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$fid]) === $desc . ' e2e', $p);
$is('two history rows', (int)$db->value('SELECT COUNT(*) FROM zzzzsys_nunext_form_history WHERE form_id = ?', [$fid]) === $hist + 2);
$is('draft closed', NuFormDraft::get($did)['status'] === NuFormDraft::PUBLISHED);
$err = '';
try { NuFormDraft::publish($did, '', false, true); } catch (RuntimeException) { $err = 'closed'; }
$is('not published twice', $err === 'closed');
$db->update('zzzzsys_form', ['sfo_description' => $desc], 'zzzzsys_form_id', $fid);
$db->run('DELETE FROM zzzzsys_nunext_form_draft WHERE zzzzsys_nunext_form_draft_id = ?', [$did]);
NuFormMeta::forget($fid);

// ------------------------------------------------------------------ hooks that cannot be read stop a save
NuPhp::reset();
$is('no hook: goes on', NuProcedure::hook('nu_before_e2e_none', []));
if ($db->type === 'mysql') {
	$db->exec('CREATE TEMPORARY TABLE zzzzsys_php (x int)');           // hides the real table on this connection
	NuPhp::reset();
	$is('unreadable check stops', NuProcedure::hook('nu_before_save', []) === false && str_contains(NuPhp::$error, 'nu_before_save'), NuPhp::$error);
	$is('unreadable notice does not', NuProcedure::hook('nu_after_update', []));
	$db->exec('DROP TEMPORARY TABLE zzzzsys_php');
	NuPhp::reset();
}

// ------------------------------------------------------------------ project import: nothing deleted after an error
$priv = static fn(string $m, mixed ...$a): mixed => (new ReflectionMethod('NuProjectPackage', $m))->invoke(null, ...$a);
$db->insert('zzzzsys_php', ['zzzzsys_php_id' => 'e2ehalfphp', 'sph_code' => 'e2e_half', 'sph_description' => 'e2e', 'sph_php' => '', 'sph_system' => '0']);
[$pid] = NuProject::save('', ['code' => 'e2ehalf', 'name' => 'e2e half', 'description' => '']);
NuProject::addItems($pid, [['form', 'samplecustomer'], ['procedure', 'e2ehalfphp']]);
$pkg = $priv('build', [['form', 'samplecustomer']], false, ['code' => 'e2ehalf', 'name' => 'e2e half', 'description' => '']);
$pkg['tables'] = [['name' => 'e2e_half_t', 'type' => 'table', 'create' => 'CREATE TABLE `e2e_half_t` (`id`, , )', 'columns' => ['id'], 'rows' => []]];
$here = static fn(): int => (int)$db->value("SELECT COUNT(*) FROM zzzzsys_php WHERE zzzzsys_php_id = 'e2ehalfphp'");
if ($db->type === 'mysql') {                                          // packages bring tables only to MySQL / MariaDB
	$res = NuProjectPackage::import($pkg, ['procedure|e2ehalfphp' => 'delete']);
	$is('the broken table is an error', $res['errors'] !== [], $res['errors']);
	$is('nothing deleted after it', $here() === 1 && $res['deleted'] === [] && count($res['errors']) === 2, $res);
}
$pkg['tables'] = [];
$res = NuProjectPackage::import($pkg, ['procedure|e2ehalfphp' => 'delete']);
$is('deleted without errors', $here() === 0 && $res['errors'] === [] && $res['restore'] !== '' && !$res['restore_failed'], $res);
foreach (glob(NuUpdate::backupDir() . '/project-restore-e2ehalf-*') ?: [] as $f) unlink($f);
$db->run("DELETE FROM zzzzsys_nunext_project_item WHERE project_id = ?", [$pid]);
$db->run("DELETE FROM zzzzsys_nunext_project WHERE code = 'e2ehalf'");

// ------------------------------------------------------------------ pages: a draft stays until the page is live
$code = 'e2ehalfpage';
$dir = NuPage::dir() . '/' . $code;
$rm($dir);
mkdir($dir, 0755, true);
file_put_contents($dir . '/index.php', "<?php\necho 'live';\n");
file_put_contents($dir . '/a.txt', 'live a');
$is('draft made', NuPageVersion::createDraft($code)['ok']);
file_put_contents($dir . '/_draft/index.php', "<?php\necho 'draft';\n");
mkdir($dir . '/_draft/sub');
file_put_contents($dir . '/_draft/sub/b.txt', 'b');
$r = NuPageVersion::publish($code);
$is('page published', $r['ok'] && str_contains((string)file_get_contents($dir . '/index.php'), 'draft') && is_file($dir . '/sub/b.txt') && !is_dir($dir . '/_draft') && count(NuPageVersion::versions($code)) === 1, $r);
$is('no left-over folder', !glob($dir . '/.nupublish-*'));
// a folder in the way of the live file: the change stops, live files and draft are as before
NuPageVersion::createDraft($code);
file_put_contents($dir . '/_draft/index.php', "<?php\necho 'two';\n");
if (!function_exists('posix_geteuid') || posix_geteuid() !== 0) {
	chmod($dir . '/_draft/sub', 0);
	$r = NuPageVersion::publish($code);
	chmod($dir . '/_draft/sub', 0755);
	$is('failed publish keeps the draft', !$r['ok'] && NuPageVersion::hasDraft($code) && str_contains((string)file_get_contents($dir . '/index.php'), 'draft'), $r);
}
$rm($dir);

// ------------------------------------------------------------------ plugins: a package with a PHP error does not replace a working plugin
if (class_exists('ZipArchive')) {
	$zip = tempnam(sys_get_temp_dir(), 'plg');
	$mk = static function (string $php) use ($zip): void {
		@unlink($zip);
		$z = new ZipArchive();
		$z->open($zip, ZipArchive::CREATE);
		$z->addFromString('e2ehalf/plugin.json', (string)json_encode(['id' => 'e2ehalf', 'name' => 'E2E half', 'version' => '1.0.0', 'api' => NuPlugin::API_VERSION, 'requires' => ['nunext' => '0.8.1', 'php' => '8.3']]));
		$z->addFromString('e2ehalf/plugin.php', $php);
		$z->close();
	};
	$mk("<?php\ndeclare(strict_types=1);\n\$good = 1;\n");
	$e1 = NuPlugin::installZip($zip);
	$is('plugin installed', $e1 === null, $e1);
	$mk("<?php\n\$broken = ;\n");
	$e2 = NuPlugin::installZip($zip);
	$is('broken plugin refused', is_string($e2) && str_contains($e2, 'plugin.php') && str_contains((string)@file_get_contents(NU_ROOT . '/plugins/e2ehalf/plugin.php'), '$good'), $e2);
	$is('nothing left over', !array_filter(scandir(NU_ROOT . '/plugins') ?: [], static fn($x) => preg_match('/^\.(tmp|old|lock)-/', $x)));
	$rm(NU_ROOT . '/plugins/e2ehalf');
	@unlink($zip);
}

// ------------------------------------------------------------------ e-mail: no copy without the person it is for
$is('invalid recipient is an error', str_contains((string)NuMail::send('not an address', 'e2e', 'x', 'e2e', ['copy@example.com']), 'not an address'));

// ------------------------------------------------------------------ uploads: a name is taken by one upload only
$is('upload template reserves the name', str_contains(NuUpload::PROCEDURE, "fopen(\$targetFile, 'x')") && !in_array(NuUpload::codeHash(NuUpload::PROCEDURE), NuUpload::OLD_PROCEDURES, true));

echo $bad ? "FAIL\n" . implode("\n", $bad) . "\n" : "ok $n\n";
