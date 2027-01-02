<?php
declare(strict_types=1);

/*
 * Administration and analytics in PHP against a test installation (the browser test admin_data_server runs it):
 *   php dev/tests/php/admindata.php <site folder>
 * Own data next to the sample data, self-test, audit trail, pivot, calendar, notifications, registration, IP access, libraries. It cleans up; prints "ok" or the failures.
 */
chdir((string)($argv[1] ?? '.'));
require getcwd() . '/core/nuapp.php';
$db = nu_db();
$bad = [];
$n = 0;
$is = static function (string $what, bool $ok, mixed $got = null) use (&$bad, &$n): void { $n++; if (!$ok) $bad[] = $what . ($got === null ? '' : ': ' . json_encode($got, JSON_UNESCAPED_UNICODE)); };
$fails = static function (callable $f): string { try { $f(); return ''; } catch (Throwable $e) { return $e->getMessage() ?: get_class($e); } };
foreach (['user' => ['id' => 'globeadmin', 'login' => 'globeadmin', 'name' => 'globeadmin', 'globeadmin' => true, 'access' => '', 'access_id' => '', 'email' => '', 'language' => '', 'team' => '', 'department' => '', 'position' => ''],
	'loaded' => true] as $k => $v) (new ReflectionProperty('NuAuth', $k))->setValue(null, $v);
NuSchema::ensure();
NuUserFields::ensureExt();

// ------------------------------------------------------------------ sample data: a table or field of the application is never touched
$ownBefore = nu_setting_has(NuSampleOwn::KEY) ? nu_setting_value(NuSampleOwn::KEY) : null;
if (!NuSampleSet::status('rental')['installed'] && !NuSampleSet::status('rental')['leftovers']) {
	$def = NuSampleSet::definition('rental');
	$tab = array_key_last($def['tables']);                            // the last one: the tables before it must not have been made
	NuDDL::createTable($tab, $tab . '_id', [['name' => 'own_text', 'type' => 'text']], false);
	$db->insert($tab, [$tab . '_id' => 'mine', 'own_text' => 'keep me']);
	$e = $fails(static fn() => NuSampleSet::install('rental'));
	$is('sample set: own table stops the installation', str_contains($e, $tab), $e);
	$is('sample set: own table as before', $db->value("SELECT own_text FROM $tab WHERE {$tab}_id = 'mine'") === 'keep me');
	$is('sample set: nothing was made', count(array_filter(array_keys($def['tables']), static fn($t) => $db->tableExists((string)$t))) === 1 && !NuSampleSet::status('rental')['installed']);
	NuSampleSet::remove('rental');                                     // "Remove" on the page: not the own table either
	$is('sample set: remove leaves the own table', $db->tableExists($tab));
	NuDDL::dropTable($tab);
	$code = (string)($def['user_fields'][0]['code'] ?? '');
	if ($code !== '') {
		$F = 'zzzzsys_nunext_user_field';
		$db->insert($F, [$F . '_id' => 'e2eown', 'code' => $code, 'type' => 'text', 'label' => 'Own', 'sort' => 1]);
		$e = $fails(static fn() => NuSampleSet::install('rental'));
		$is('sample set: own user field stops the installation', str_contains($e, $code), $e);
		$is('sample set: own user field as before', (int)$db->value("SELECT COUNT(*) FROM $F WHERE {$F}_id = 'e2eown'") === 1);
		$db->run("DELETE FROM $F WHERE {$F}_id = 'e2eown'");
	}
	// the normal way: install, refresh, remove – and an installation from before the list of own things existed
	$left = static fn(): array => array_values(array_filter(array_keys($def['tables']), static fn($t) => $db->tableExists((string)$t)));
	$is('sample set: installed', $fails(static fn() => NuSampleSet::install('rental')) === '' && NuSampleSet::status('rental')['installed'] && count($left()) === count($def['tables']));
	$is('sample set: refreshed', $fails(static fn() => NuSampleSet::install('rental')) === '' && count($left()) === count($def['tables']));
	NuSampleOwn::forget('rental');
	$is('sample set: older installation recognised', count(NuSampleSet::status('rental')['tables']) === count($def['tables']), NuSampleSet::status('rental')['tables']);
	$is('sample set: removed', $fails(static fn() => NuSampleSet::remove('rental')) === '' && $left() === [] && NuSampleOwn::of('rental') === null
		&& ($code === '' || !isset(NuUserFields::all()[$code])), $left());
}
if (NuSample::status()['installed']) {
	$all = nu_setting_json(NuSampleOwn::KEY);
	$all['sales'] = ['tables' => array_values(array_diff(NuSample::status()['tables'], ['sample_customer'])), 'fields' => []];     // sample_customer is somebody else's
	nu_setting_json_save(NuSampleOwn::KEY, $all);
	$rows = (int)$db->value('SELECT COUNT(*) FROM sample_customer');
	$e = $fails(static fn() => NuSample::install());
	$is('sample: refresh stops before anything is removed', str_contains($e, 'sample_customer') && NuSample::status()['installed'] && (int)$db->value('SELECT COUNT(*) FROM sample_customer') === $rows && $db->tableExists('sample_order'), $e);
	$is('sample: own table not in the list', !in_array('sample_customer', NuSample::status()['tables'], true));
}
if ($ownBefore === null) $db->run("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'sample_own'"); else nu_setting_save(NuSampleOwn::KEY, ['setting_value' => $ownBefore]);

// ------------------------------------------------------------------ self-test: removes what it made, by its id
if ($db->tableExists('sample_customer')) {
	$db->insert('sample_customer', ['sample_customer_id' => 'e2e_st_keep', 'cus_code' => 'ST-KEEP', 'cus_name' => 'Mine']);
	$db->insert('sample_customer', ['sample_customer_id' => 'e2e_st_old', 'cus_code' => 'ST-OLD', 'cus_name' => 'From an interrupted run']);
	nu_setting_json_save('selftest_made', ['e2eold' => ['at' => time() - 7200, 'customers' => ['e2e_st_old'], 'orders' => [], 'notifications' => []],
		'e2enow' => ['at' => time(), 'customers' => ['e2e_st_keep'], 'orders' => [], 'notifications' => []]]);
	$res = NuSelfTest::run(['system']);
	$has = static fn(string $id): bool => (int)$db->value('SELECT COUNT(*) FROM sample_customer WHERE sample_customer_id = ?', [$id]) === 1;
	$is('self-test: own customer with ST- stays', $has('e2e_st_keep'));
	$is('self-test: an interrupted run is cleaned up, one at work is not', !$has('e2e_st_old') && array_keys(nu_setting_json('selftest_made')) === ['e2enow'], nu_setting_json('selftest_made'));
	$is('self-test: clean-up reported', ($res[count($res) - 1]['status'] ?? '') === 'ok', $res[count($res) - 1] ?? null);
	$db->run("DELETE FROM sample_customer WHERE sample_customer_id IN ('e2e_st_keep', 'e2e_st_old')");
	$db->run("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'selftest_made'");
}

// ------------------------------------------------------------------ audit trail: text is compared exactly
$sAudit = nu_setting_has('audit') ? nu_setting_value('audit') : null;
nu_setting_json_save('audit', ['on' => true] + nu_setting_json('audit'));
$aud = static function (string $col, mixed $a, mixed $b) use ($db): int {
	return NuAudit::record('update', 'sample_customer', 'e2e_aud', [$col => $a], [$col => $b]);
};
$is('audit: 007 → 7 in a text column', $aud('cus_code', '007', '7') === 1);
$is('audit: long number in a text column', $aud('cus_phone', '12345678901234567890', '12345678901234567891') === 1);
$is('audit: 1e3 → 1000 in a text column', $aud('cus_phone', '1e3', '1000') === 1);
$is('audit: 5.00 → 5 in a number column is no change', $aud('cus_credit', '5.00', '5') === 0);
$is('audit: 5.00 → 5.01 in a number column', $aud('cus_credit', '5.00', '5.01') === 1);
$is('audit: a date with and without time is no change', $aud('cus_since', '2027-01-02', '2027-01-02 00:00:00') === 0);
$db->run("DELETE FROM zzzzsys_nunext_audit WHERE record_id = 'e2e_aud'");
if ($sAudit === null) $db->run("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = 'audit'"); else nu_setting_save('audit', ['setting_value' => $sAudit]);

// ------------------------------------------------------------------ pivot: NULL and '' are one group, also for averages
if ($meta = NuFormMeta::load('samplecustomer')) {
	foreach ([['e2e_pv1', null, 10], ['e2e_pv2', null, 20], ['e2e_pv3', '', 60]] as [$id, $c, $v]) $db->insert('sample_customer', ['sample_customer_id' => $id, 'cus_code' => $id, 'cus_name' => 'e2e pivot', 'cus_country' => $c, 'cus_credit' => $v]);
	$flds = NuPivot::run($meta, [], [], [])['fields'];
	$ix = static fn(string $name): int => (int)(array_column(array_filter($flds, static fn($f) => $f['title'] === $name), 'c')[0] ?? -1);
	$pv = NuPivot::run($meta, [], ['search' => '"e2e pivot"'], ['rows' => [['c' => $ix('Country'), 'g' => '']], 'vals' => [['c' => -1, 'fn' => 'count'], ['c' => $ix('Credit'), 'fn' => 'sum'], ['c' => $ix('Credit'), 'fn' => 'avg']]]);
	$is('pivot: empty and NULL together', $pv['rows'] === [['']] && array_map('floatval', $pv['cells']['[""]|[]'] ?? []) === [3.0, 90.0, 30.0] && array_map('floatval', $pv['grand']) === [3.0, 90.0, 30.0], [$pv['rows'], $pv['cells'], $pv['grand']]);
	$pv = NuPivot::run($meta, [], ['search' => '"e2e pivot"'], ['rows' => [['c' => $ix('Country'), 'g' => '']], 'cols' => [['c' => $ix('Name'), 'g' => '']], 'vals' => [['c' => $ix('Credit'), 'fn' => 'avg']]]);
	$is('pivot: totals of a cross table', array_map('floatval', $pv['rowTotals']['[""]'] ?? []) === [30.0] && array_map('floatval', $pv['colTotals']['["e2e pivot"]'] ?? []) === [30.0], [$pv['rowTotals'], $pv['colTotals']]);
	$db->run("DELETE FROM sample_customer WHERE sample_customer_id IN ('e2e_pv1', 'e2e_pv2', 'e2e_pv3')");
}

// ------------------------------------------------------------------ calendar with SQL: the days in view are read, not the first rows of the table
NuDDL::createTable('e2e_calrows', 'e2e_calrows_id', [['name' => 'cr_day', 'type' => 'date'], ['name' => 'cr_end', 'type' => 'date'], ['name' => 'cr_text', 'type' => 'text']], false);
$need = NuCalendar::MAX * 5 + 200;
for ($i = 0; $i < $need; $i += 500) {
	$vals = [];
	for ($j = $i; $j < min($need, $i + 500); $j++) $vals[] = "('r$j', '2020-01-01', NULL, 'old')";
	$db->run('INSERT INTO e2e_calrows (e2e_calrows_id, cr_day, cr_end, cr_text) VALUES ' . implode(', ', $vals));
}
$db->run("INSERT INTO e2e_calrows (e2e_calrows_id, cr_day, cr_end, cr_text) VALUES ('zz1', '2027-02-10', NULL, 'in view'), ('zz2', '2027-01-20', '2027-02-02', 'reaches into it'), ('zz3', '2027-03-20', NULL, 'later')");
$q = 'SELECT e2e_calrows_id AS id, cr_day AS ' . $db->quoteName('start') . ', cr_end AS ' . $db->quoteName('end') . ', cr_text AS title FROM e2e_calrows ORDER BY e2e_calrows_id';
$ev = NuCalendar::sqlEvents($q, [], '2027-02-01', '2027-03-01', false);
$got = array_column($ev['events'], 'title');
sort($got);
$is('calendar: the events in view are found behind many others', $got === ['in view', 'reaches into it'] && empty($ev['more']), [$got, $ev['more'] ?? null]);
$ev = NuCalendar::sqlEvents($q, [], '2020-01-01', '2020-02-01', false);
$is('calendar: says when events are missing', count($ev['events']) === NuCalendar::MAX && !empty($ev['more']));
$is('calendar: a source without a start column is an error', !empty(NuCalendar::sqlEvents('SELECT cr_text AS title FROM e2e_calrows', [], '2027-02-01', '2027-03-01', false)['error']));
NuDDL::dropTable('e2e_calrows');

// ------------------------------------------------------------------ notifications: mine first, then the limit
$N = NuNotify::T;
$now = time();
$ntf = static function (string $id, array $aud, int $ago) use ($db, $N, $now): void {
	$db->insert($N, [$N . '_id' => $id, 'title' => $id, 'body' => 'x', 'format' => 'text', 'level' => 'info', 'audience' => json_encode($aud), 'mode' => 'live', 'publish_at' => date('Y-m-d H:i:s', $now - $ago),
		'pinned' => '0', 'must_confirm' => '0', 'status' => 'published', 'created_at' => date('Y-m-d H:i:s', $now - $ago), 'created_by' => 'e2e']);
};
for ($i = 0; $i < 320; $i++) $ntf('e2entf' . $i, ['users' => ['e2e_somebody']], 60 + $i);
$ntf('e2entfmine', ['users' => ['globeadmin']], 3600);
$is('notifications: mine behind 320 of others', isset(NuNotify::mine()['e2entfmine']) && !isset(NuNotify::mine()['e2entf1']));
(new ReflectionProperty('NuNotify', 'mine'))->setValue(null, null);
$is('notifications: the bell counts it', in_array('e2entfmine', NuNotify::counts()['unread_ids'], true));
$db->run("DELETE FROM $N WHERE {$N}_id LIKE 'e2entf%'");

// ------------------------------------------------------------------ registration: account and request in one step, an interrupted one is put right
$S = 'zzzzsys_nunext_signup';
$lv = (string)$db->value("SELECT zzzzsys_access_id FROM zzzzsys_access WHERE zzzzsys_access_id LIKE 'sample%' ORDER BY zzzzsys_access_id");
if ($lv !== '' && NuSignup::ready() && $db->type !== 'sqlsrv') {
	$req = static function (string $id, string $status, array $more = []) use ($db, $S, $lv): array {
		$r = $more + [$S . '_id' => $id, 'email' => $id . '@example.com', 'name' => 'E2E', 'status' => $status, 'access_id' => $lv, 'lang' => 'en', 'data' => '{}', 'pw_hash' => NuAuth::hash('Test1234!x'), 'created_at' => date('Y-m-d H:i:s', time() - 7300)];
		$db->insert($S, $r);
		return $db->one("SELECT * FROM $S WHERE {$S}_id = ?", [$id]);
	};
	$users = static fn(string $m): int => (int)$db->value('SELECT COUNT(*) FROM zzzzsys_user WHERE sus_email = ?', [$m]);
	$create = new ReflectionMethod('NuSignup', 'create');
	$r = $req('e2esu1', 'busy');
	$db->pdo()->exec($db->type === 'sqlite'
		? "CREATE TRIGGER e2e_su_trg BEFORE UPDATE ON $S WHEN NEW.status = 'done' BEGIN SELECT RAISE(ABORT, 'e2e stop'); END"
		: "CREATE TRIGGER e2e_su_trg BEFORE UPDATE ON $S FOR EACH ROW IF NEW.status = 'done' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'e2e stop'; END IF");
	$e = $fails(static fn() => $create->invoke(null, $r));
	$db->pdo()->exec('DROP TRIGGER e2e_su_trg');
	$is('registration: fails as a whole', str_contains($e, 'e2e stop') && $users('e2esu1@example.com') === 0, [$e, $users('e2esu1@example.com')]);
	$is('registration: can be done again', $fails(static fn() => $create->invoke(null, $r)) === '' && $users('e2esu1@example.com') === 1 && $db->value("SELECT status FROM $S WHERE {$S}_id = 'e2esu1'") === 'done');
	$db->run("UPDATE $S SET status = 'busy', user_id = NULL WHERE {$S}_id = 'e2esu1'");       // the account is there, the last step was lost
	$old = date('Y-m-d H:i:s', time() - 7200);
	$db->run("UPDATE $S SET decided_at = ? WHERE {$S}_id = 'e2esu1'", [$old]);
	$req('e2esu2', 'busy', ['confirmed_at' => $old]);
	$req('e2esu3', 'busy', ['decided_at' => $old, 'decided_by' => 'globeadmin']);
	$req('e2esu4', 'busy', ['decided_at' => date('Y-m-d H:i:s')]);
	NuSignup::purge();
	$st = array_column($db->all("SELECT {$S}_id AS id, status FROM $S WHERE {$S}_id LIKE 'e2esu%' ORDER BY {$S}_id"), 'status', 'id');
	$is('registration: interrupted requests', $st === ['e2esu1' => 'done', 'e2esu2' => 'mail', 'e2esu3' => 'waiting', 'e2esu4' => 'busy'], $st);
	$uid = (string)$db->value("SELECT zzzzsys_user_id FROM zzzzsys_user WHERE sus_email = 'e2esu1@example.com'");
	$db->run('DELETE FROM ' . NuUserFields::EXT . ' WHERE zzzzsys_user_id = ?', [$uid]);
	$db->run('DELETE FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$uid]);
	$db->run("DELETE FROM $S WHERE {$S}_id LIKE 'e2esu%'");
}

// ------------------------------------------------------------------ IP access: the answer for one user
if ($u = $db->one("SELECT zzzzsys_user_id, sus_login_name, sus_zzzzsys_access_id FROM zzzzsys_user WHERE sus_login_name = 'sample_anna'")) {
	$lvl = (string)$u['sus_zzzzsys_access_id'];
	$ip = NuIpAccess::clean(['on' => true, 'default' => [], 'levels' => [$lvl => ['mode' => 'ranges', 'ranges' => ['10.0.0.0/8']]], 'ga' => ['mode' => 'any', 'ranges' => []]]);
	$no = NuIpAccess::testUser('sample_anna', '8.8.8.8', $ip);
	$is('IP access: user refused, with her level', $no !== null && !$no['allowed'] && count($no['levels']) === 1 && !$no['levels'][0]['ok'] && $no['levels'][0]['main'], $no);
	$is('IP access: user allowed', (NuIpAccess::testUser('sample_anna', '10.1.2.3', $ip)['allowed'] ?? false) === true);
	$is('IP access: no such user', NuIpAccess::testUser('e2e_nobody', '10.1.2.3', $ip) === null);
	$other = (string)$db->value("SELECT zzzzsys_access_id FROM zzzzsys_access WHERE zzzzsys_access_id LIKE 'sample%' AND zzzzsys_access_id <> ?", [$lvl]);
	$X = 'zzzzsys_nunext_user_access';
	foreach (['+1 day' => true, '-1 day' => false] as $when => $want) {
		$db->insert($X, [$X . '_id' => 'e2eipx', 'user_id' => $u['zzzzsys_user_id'], 'access_id' => $other, 'valid_until' => date('Y-m-d', strtotime($when))]);
		$is("IP access: additional level valid until $when", NuIpAccess::testUser('sample_anna', '8.8.8.8', $ip)['allowed'] === $want, NuIpAccess::testUser('sample_anna', '8.8.8.8', $ip));
		$db->run("DELETE FROM $X WHERE {$X}_id = 'e2eipx'");
	}
}

// ------------------------------------------------------------------ libraries: a version that cannot be read is not "OK"
$reg = NU_ROOT . '/' . NuLibraries::REGISTRY;
$was = (string)file_get_contents($reg);
$list = json_decode($was, true);
foreach ($list as &$l) if ($l['name'] === 'Bootstrap') $l['detect'] = 'No such text v([0-9.]+)';
unset($l);
if (@file_put_contents($reg, json_encode($list)) !== false) {
	$by = array_column(NuLibraries::all(), null, 'name');
	file_put_contents($reg, $was);
	$is('libraries: unread version is a warning', $by['Bootstrap']['status'] === 'warn' && $by['Bootstrap']['note'] === 'upd_libs_unread', $by['Bootstrap']);
	$is('libraries: version only listed is said', $by['js-beautify']['status'] === 'ok' && $by['js-beautify']['note'] === 'upd_libs_listed', $by['js-beautify']);
	$is('libraries: read version is OK', $by['jQuery']['status'] === 'ok' && $by['jQuery']['note'] === '', $by['jQuery']);
}

// ------------------------------------------------------------------ AI usage that cannot be read: the monthly limit stops the request
$P = 'zzzzsys_nunext_ai_provider'; $L = NuAiProvider::CALL;
$db->insert($P, array_intersect_key([$P . '_id' => 'e2eaip', 'name' => 'e2e', 'kind' => 'anthropic', 'access' => 'all', 'base_url' => 'https://192.0.2.1/x', 'api_key' => '', 'model' => 'x', 'active' => '1', 'month_limit' => 100,
	'features' => '["procedure","form","dialog"]'], $db->columns($P)));
$is('AI: usage readable', NuAiProvider::monthTokens('e2eaip') === 0);
$db->exec("ALTER TABLE $L RENAME TO e2e_ai_call_away");
$ans = NuAiProvider::ask('e2eaip', [['user', 'hello']], 'procedure');
$ok = NuAiProvider::monthTokens('e2eaip') === null;
$db->exec("ALTER TABLE e2e_ai_call_away RENAME TO $L");
$is('AI: unreadable usage is not zero', $ok);
$is('AI: nothing is sent while the limit cannot be checked', !$ans['ok'] && $ans['error'] === t('aip_err_usage'), $ans);
$db->run("DELETE FROM $P WHERE {$P}_id = 'e2eaip'");

echo $bad ? "FAIL\n" . implode("\n", $bad) . "\n" : "ok $n\n";
