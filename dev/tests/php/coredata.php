<?php
declare(strict_types=1);

/*
 * Foundations in PHP against a test installation (the browser test core_data_server runs it):
 *   php dev/tests/php/coredata.php <site folder>
 * Column information per connection, audit rows in blocks, named entries saved twice at once, records too big for the recycle bin.
 * It cleans up; prints "ok" or the failures.
 */
if (($argv[2] ?? '') === 'migrate') {                               // a process that has not asked for the own tables yet, one step to do
	chdir((string)$argv[1]);
	require getcwd() . '/core/nuapp.php';
	$t = microtime(true);
	$r = NuMigrate::run();
	echo json_encode([$r, round(microtime(true) - $t, 1)]);
	exit;
}
if (($argv[2] ?? '') === 'named') {                                 // the second and third process of "two at once"
	chdir((string)$argv[1]);
	require getcwd() . '/core/nuapp.php';
	foreach (['user' => ['id' => 'e2ecore', 'login' => 'e2ecore', 'name' => 'e2ecore', 'globeadmin' => false, 'access' => '', 'access_id' => ''], 'loaded' => true] as $k => $v)
		(new ReflectionProperty('NuAuth', $k))->setValue(null, $v);
	NuSchema::ensure();
	nu_db()->tableExists('zzzzsys_nunext_list_view');
	for ($r = 0; $r < 25; $r++) {
		$at = (float)$argv[3] + $r * 0.04;
		while (microtime(true) < $at) usleep(40);
		NuListView::userNamedSave('e2ecore:x', "Name $r", '{"by":"' . $argv[4] . '"}');
	}
	exit;
}
chdir((string)($argv[1] ?? '.'));
require getcwd() . '/core/nuapp.php';
$db = nu_db();
$bad = [];
$n = 0;
$is = static function (string $what, bool $ok, mixed $got = null) use (&$bad, &$n): void { $n++; if (!$ok) $bad[] = $what . ($got === null ? '' : ': ' . json_encode($got, JSON_UNESCAPED_UNICODE)); };
foreach (['user' => ['id' => 'globeadmin', 'login' => 'globeadmin', 'name' => 'globeadmin', 'globeadmin' => true, 'access' => '', 'access_id' => '', 'email' => '', 'language' => '', 'team' => '',
	'department' => '', 'position' => '', 'display' => 'globeadmin'], 'loaded' => true] as $k => $v) (new ReflectionProperty('NuAuth', $k))->setValue(null, $v);
NuSchema::ensure();
$types = static fn(NuDB $c, string $t): array => array_map(static fn(array $x): string => $x['type'], $c->columns($t));

// ------------------------------------------------------------------ columns: two connections with a table of the same name, both directions
$fa = tempnam(sys_get_temp_dir(), 'nuca');
$fb = tempnam(sys_get_temp_dir(), 'nucb');
$a = new NuDB(['type' => 'sqlite', 'name' => $fa]);
$b = new NuDB(['type' => 'sqlite', 'name' => $fb]);
$a->exec('CREATE TABLE same_name (id INTEGER PRIMARY KEY, x TEXT)');
$b->exec('CREATE TABLE same_name (id VARCHAR(25) PRIMARY KEY, other INTEGER)');
$is('columns: first connection', $types($a, 'same_name') === ['id' => 'integer', 'x' => 'text'], $types($a, 'same_name'));
$is('columns: second connection has its own', array_keys($types($b, 'same_name')) === ['id', 'other'] && !$b->columns('same_name')['id']['auto'], $types($b, 'same_name'));
$b->run('ALTER TABLE same_name ADD COLUMN later TEXT');
$is('columns: changed on one side', isset($b->columns('same_name')['later']) && !isset($a->columns('same_name')['later']), $types($b, 'same_name'));
NuDB::forgetColumns('same_name');
$is('columns: first connection afterwards', $types($a, 'same_name') === ['id' => 'integer', 'x' => 'text']);
// SQLite: only a single INTEGER key numbers itself
$raw = new PDO('sqlite:' . $fa);                                     // as another program made them
$raw->exec('CREATE TABLE k_two (a INTEGER, b INTEGER, PRIMARY KEY (a, b))');
$raw->exec('CREATE TABLE k_rowid (a INTEGER PRIMARY KEY, b TEXT) WITHOUT ROWID');
unset($raw);
$auto = static fn(string $t): array => array_map(static fn(array $x): bool => $x['auto'], $a->columns($t));
$is('columns: auto', $auto('same_name') === ['id' => true, 'x' => false] && $auto('k_two') === ['a' => false, 'b' => false] && $auto('k_rowid') === ['a' => false, 'b' => false],
	[$auto('same_name'), $auto('k_two'), $auto('k_rowid')]);
// a change of the table that is rolled back
try {
	$a->transaction(static function (NuDB $c): void { $c->run('ALTER TABLE same_name ADD COLUMN gone INT'); $c->columns('same_name'); $c->run('CREATE TABLE gone_too (id INT)'); $c->tableExists('gone_too'); throw new RuntimeException('back'); });
} catch (RuntimeException) { /* expected */ }
$is('columns: as before after a roll back', !isset($a->columns('same_name')['gone']) && !$a->tableExists('gone_too'), array_keys($a->columns('same_name')));
unset($a, $b);
foreach ([$fa, $fb] as $f) foreach (['', '-wal', '-shm'] as $x) @unlink($f . $x);

// ------------------------------------------------------------------ one INSERT with several rows
$blocks = NuDB::blocks(array_fill(0, 500, ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5, 'f' => 6, 'g' => 7]));
$is('blocks: at most 2000 values', max(array_map('count', $blocks)) * 7 <= 2000 && array_sum(array_map('count', $blocks)) === 500);
$is('blocks: at most about 1 MB', count(NuDB::blocks(array_fill(0, 10, ['a' => str_repeat('x', 400000)]))) === 5);
$is('blocks: none for nothing', NuDB::blocks([]) === []);

// ------------------------------------------------------------------ the same new name saved by two sessions at once
$V = 'zzzzsys_nunext_list_view';
$at = (string)(microtime(true) + 1.2);
$ps = [];
foreach (['one', 'two'] as $who) $ps[] = proc_open([PHP_BINARY, __FILE__, getcwd(), 'named', $at, $who], [1 => ['file', '/dev/null', 'w'], 2 => ['pipe', 'w']], $pp[$who]);
$err = '';
foreach ($pp as $x) $err .= stream_get_contents($x[2]);
foreach ($ps as $x) proc_close($x);
$r = $db->one("SELECT COUNT(*) AS n, COUNT(DISTINCT name) AS d FROM $V WHERE list_key = 'e2ecore:x'");
$is('named entries: one per name', (int)$r['n'] === 25 && (int)$r['d'] === 25, $r);
$is('named entries: no error', trim($err) === '', substr($err, 0, 400));
NuListView::userNamedSave('e2ecore:y', 'Mine', '{"v":1}');
NuListView::userNamedSave('e2ecore:y', 'Mine', '{"v":2}');
NuListView::userNamedSave('e2ecore:y', 'Other', '{"v":3}');
$is('named entries: same name replaced', array_column(NuListView::userNamed('e2ecore:y'), 'definition', 'name') === ['Mine' => '{"v":2}', 'Other' => '{"v":3}'], NuListView::userNamed('e2ecore:y'));
$db->run("DELETE FROM $V WHERE list_key IN ('e2ecore:x', 'e2ecore:y')");

// ------------------------------------------------------------------ database steps: the log entry about them does not wait for the lock of the same request
$M = 'zzzzsys_nunext_migration';
$last = $db->one("SELECT * FROM $M WHERE {$M}_id = '0048-push'");
if ($last) {
	$db->run("DELETE FROM $M WHERE {$M}_id = '0048-push'");
	$out = json_decode((string)shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg(getcwd()) . ' migrate'), true);
	$is('database steps: applied at once', ($out[0] ?? null) === ['0048-push'] && ($out[1] ?? 99) < 20, $out);
	$db->update($M, ['applied_at' => $last['applied_at'], 'version' => $last['version']], $M . '_id', '0048-push');
}

// ------------------------------------------------------------------ recycle bin: too big = asked first; audit rows of many sub-form rows
if ($db->tableExists('sample_order')) {
	$had = (string)$db->value("SELECT sfo_json FROM zzzzsys_form WHERE zzzzsys_form_id = 'sampleorder'");
	$j = json_decode($had, true) ?: [];
	$j['nunext']['recycle'] = ['days' => 30];
	$php = $db->all("SELECT * FROM zzzzsys_php WHERE zzzzsys_php_id = 'sampleorder_BD'");
	$db->run("DELETE FROM zzzzsys_php WHERE zzzzsys_php_id = 'sampleorder_BD'");
	$db->update('zzzzsys_form', ['sfo_json' => json_encode($j)], 'zzzzsys_form_id', 'sampleorder');
	$aud = nu_setting_has('audit') ? nu_setting_value('audit') : null;
	nu_setting_save('audit', ['setting_value' => '{"on":true,"keep_days":0,"exclude":""}']);
	$make = static function (string $note, int $rows) use ($db): void {
		$db->insert('sample_order', ['sample_order_id' => 'e2ecore1', 'ord_number' => 'E2E-CORE', 'ord_status' => 'open', 'ord_note' => $note]);
		$all = [];
		for ($i = 0; $i < $rows; $i++) $all[] = ['sample_order_item_id' => 'e2ecore' . $i, 'ori_sample_order_id' => 'e2ecore1', 'ori_qty' => 1, 'ori_price' => 2.5];
		foreach (NuDB::blocks($all) as $x) $db->insertMany('sample_order_item', $x);
	};
	$left = static fn(): array => [(int)$db->value("SELECT COUNT(*) FROM sample_order WHERE sample_order_id = 'e2ecore1'"), (int)$db->value("SELECT COUNT(*) FROM sample_order_item WHERE ori_sample_order_id = 'e2ecore1'"),
		(int)$db->value("SELECT COUNT(*) FROM zzzzsys_nunext_recycle WHERE record_id = 'e2ecore1'")];
	try {
		$meta = NuFormMeta::load('sampleorder');
		$make('', 700);
		$st = NuDB::$statements;
		$r = NuRecord::delete($meta, 'e2ecore1');
		$is('delete: 700 sub-form rows, in the recycle bin', $r['ok'] && !empty($r['recycle']) && $left() === [0, 0, 1], [$r, $left()]);
		$is('delete: audit rows written in blocks', NuDB::$statements - $st < 120, NuDB::$statements - $st);
		$q = "FROM zzzzsys_nunext_audit WHERE parent_id = 'e2ecore1' AND action = 'delete' AND column_name = 'ori_price'";
		$is('delete: every value in the audit trail', (int)$db->value("SELECT COUNT(*) $q") === 700 && (string)$db->value("SELECT MIN(source) $q") === 'subform'
			&& (int)$db->value("SELECT COUNT(DISTINCT record_id) $q") === 700 && (int)$db->value("SELECT COUNT(DISTINCT change_id) $q") === 1, $db->one("SELECT COUNT(*) AS n, MIN(source) AS s $q"));
		$db->run("DELETE FROM zzzzsys_nunext_recycle WHERE record_id = 'e2ecore1'");
		$make(str_repeat("large \u{e9}\n", 1100000), 3);
		$r = NuRecord::delete($meta, 'e2ecore1');
		$is('too big: nothing deleted, asked', !$r['ok'] && ($r['too_big']['rows'] ?? 0) === 3 && $left() === [1, 3, 0], [$r, $left()]);
		$r = NuRecord::delete($meta, 'e2ecore1', [], ['recycle_skip' => 1]);
		$is('too big: for good after the question', $r['ok'] && empty($r['recycle']) && $left() === [0, 0, 0], [$r, $left()]);
		$is('too big: in the log', (int)$db->value("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE event = 'recycle_too_big' AND record_id = 'e2ecore1'") === 1);
		// the size the database reports comes close to the real copy
		$make(str_repeat('a', 5000), 200);
		$ch = (new ReflectionMethod('NuRecord', 'childTables'))->invoke(null, $meta);
		$is('child tables', $ch === [['sample_order_item', 'ori_sample_order_id', 'sample_order_item_id']], $ch);
		$sum = 0;
		foreach ($db->all("SELECT * FROM sample_order_item WHERE ori_sample_order_id = 'e2ecore1'") as $x) $sum += strlen((string)json_encode($x));
		$cols = $db->columns('sample_order_item');
		$q = implode(' + ', array_map(static fn($c): string => 'COALESCE(' . $db->byteLength($db->quoteName((string)$c), $cols[$c]['type']) . ', 0)', array_keys($cols)));
		$bytes = (int)$db->value("SELECT SUM($q) FROM sample_order_item WHERE ori_sample_order_id = 'e2ecore1'");
		$is('size measured by the database', $bytes > $sum * 0.1 && $bytes < $sum, [$bytes, $sum]);
	} finally {
		$db->run("DELETE FROM sample_order WHERE sample_order_id = 'e2ecore1'");
		$db->run("DELETE FROM sample_order_item WHERE ori_sample_order_id = 'e2ecore1'");
		$db->run("DELETE FROM zzzzsys_nunext_recycle WHERE record_id = 'e2ecore1'");
		$db->run("DELETE FROM zzzzsys_nunext_audit WHERE record_id = 'e2ecore1' OR parent_id = 'e2ecore1'");
		$db->run("DELETE FROM zzzzsys_nunext_log WHERE record_id = 'e2ecore1'");
		$db->run('UPDATE zzzzsys_form SET sfo_json = ? WHERE zzzzsys_form_id = ?', [$had === '' ? null : $had, 'sampleorder']);
		foreach ($php as $x) $db->insert('zzzzsys_php', $x);
		if ($aud === null) $db->run("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'audit'"); else nu_setting_save('audit', ['setting_value' => $aud]);
	}
}

// input of the REST API that is a list where one value belongs: no title "Array", no warning
[, $ntE] = NuNotify::validate(['title' => ['a'], 'link' => ['b'], 'audience' => ['all' => true, 'users' => [['x']]]], false);
$is('notification: a list is no title', isset($ntE['title']) && !isset($ntE['link']), $ntE);

echo $bad ? "FAIL\n" . implode("\n", $bad) . "\n" : "ok $n\n";
