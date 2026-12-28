<?php
/*
 * Backup and restore of a MySQL / MariaDB database with every kind of object and value (common.sql + maria.sql | my8.sql): definitions and data must
 * be the same afterwards. php dev/tests/dump/mysql.php <restore|clone|cli> [all|nubuilder] – env T_HOST, T_PORT, T_USER, T_PASS; the database nudumptest
 * (and nudumptestc) is made and dropped. Exit code 1 when something differs.
 */
declare(strict_types=0);
if (PHP_SAPI !== 'cli') exit;
$h = getenv('T_HOST') ?: '127.0.0.1'; $port = (int)(getenv('T_PORT') ?: 3306); $usr = getenv('T_USER') ?: 'nu'; $pw = getenv('T_PASS') ?: 'nu'; $dbn = 'nudumptest';
$mode = $argv[1] ?? 'restore'; $scope = $argv[2] ?? 'all';
$cfg = tempnam(sys_get_temp_dir(), 'nudump');
file_put_contents($cfg, '<?php $nuConfigDBHost = ' . var_export($h, true) . "; \$nuConfigDBPort = $port; \$nuConfigDBName = '$dbn'; \$nuConfigDBUser = " . var_export($usr, true) . '; $nuConfigDBPassword = ' . var_export($pw, true) . "; \$nuConfigSecretKey = 'x';");
putenv('NU_CONFIG=' . $cfg); register_shutdown_function(static fn() => @unlink($cfg));
$cli = 'mysql --comments --binary-mode --default-character-set=utf8mb4 -h' . escapeshellarg($h) . ' -P' . $port . ' -u' . escapeshellarg($usr) . ' -p' . escapeshellarg($pw);
$root = dirname(__DIR__, 3); chdir($root); require $root . '/core/nuapp.php'; ini_set('display_errors', '1');
$pdo = new PDO("mysql:host=$h;port=$port;charset=utf8mb4", $usr, $pw, [PDO::ATTR_ERRMODE => 2]);
$pdo->exec("DROP DATABASE IF EXISTS $dbn"); $pdo->exec("CREATE DATABASE $dbn CHARACTER SET latin1");
$v = (string)$pdo->query('SELECT VERSION()')->fetchColumn(); $maria = str_contains($v, 'MariaDB');
foreach (['common', $maria ? 'maria' : 'my8'] as $x) { exec("$cli $dbn < " . escapeshellarg(__DIR__ . "/$x.sql") . ' 2>&1', $o, $rc); if ($rc) { echo "$x.sql: ", implode("
", $o), "
"; exit(2); } }
$raw = new PDO("mysql:host=$h;port=$port;dbname=$dbn;charset=utf8mb4", $usr, $pw, [PDO::ATTR_ERRMODE => 2, PDO::ATTR_STRINGIFY_FETCHES => true]);
$raw->exec("SET time_zone='+00:00', sql_mode=''");
function fp(PDO $p): array {
	$o = []; $q = fn($n) => '`' . str_replace('`', '``', $n) . '`';
	foreach ($p->query("SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()")->fetchAll(PDO::FETCH_NUM) as [$t, $k]) {
		$kind = $k === 'VIEW' ? 'VIEW' : ($k === 'SEQUENCE' ? 'SEQUENCE' : 'TABLE');
		try { $o["$kind $t"] = preg_replace('/DEFINER=\S+ /', '', $p->query("SHOW CREATE $kind " . $q($t))->fetch(PDO::FETCH_NUM)[1]); } catch (Throwable $e) { $o["$kind $t"] = 'ERR ' . $e->getMessage(); }
		if ($kind === 'SEQUENCE') { $o["$kind $t value"] = $p->query('SELECT next_not_cached_value FROM ' . $q($t))->fetchColumn(); continue; }
		if ($kind === 'VIEW') continue;
		$cols = $p->query("SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . $p->quote($t) . ' ORDER BY ORDINAL_POSITION')->fetchAll(PDO::FETCH_NUM);
		$sel = array_map(fn($c) => in_array($c[1], ['float', 'double']) ? 'CONCAT(' . $q($c[0]) . '+0e0)' : ($c[1] === 'json' ? 'CAST(' . $q($c[0]) . ' AS CHAR)' : 'HEX(' . $q($c[0]) . ')'), $cols);
		if ($k === 'SYSTEM VERSIONED') $sel[] = 'CONCAT(row_start, row_end)';
		$rows = $p->query('SELECT ' . implode(',', $sel) . ' FROM ' . $q($t) . ($k === 'SYSTEM VERSIONED' ? ' FOR SYSTEM_TIME ALL' : ''))->fetchAll(PDO::FETCH_NUM);
		$o["ROWS $t"] = count($rows); if ($k === 'SYSTEM VERSIONED') $cols[] = ['(period)', ''];
		foreach ($cols as $i => $c) { $v = array_map(fn($r) => $r[$i] ?? 'NULL', $rows); sort($v); $o["DATA $t.$c[0]"] = mb_substr(implode(' | ', $v), 0, 6000); }
	}
	foreach ($p->query("SELECT ROUTINE_TYPE, ROUTINE_NAME, COLLATION_CONNECTION, SQL_MODE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE()")->fetchAll(PDO::FETCH_NUM) as [$k, $n, $cc, $m]) { $o["$k $n"] = preg_replace('/DEFINER=\S+ /', '', (string)$p->query("SHOW CREATE $k " . $q($n))->fetch(PDO::FETCH_NUM)[2]) . "\n[$cc][$m]"; }
	foreach ($p->query("SELECT TRIGGER_NAME, ACTION_ORDER, COLLATION_CONNECTION, SQL_MODE, ACTION_STATEMENT, EVENT_OBJECT_TABLE FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()")->fetchAll(PDO::FETCH_NUM) as $r) $o["TRIGGER $r[0]"] = implode(' ¦ ', array_slice($r, 1));
	foreach ($p->query("SELECT EVENT_NAME FROM information_schema.EVENTS WHERE EVENT_SCHEMA=DATABASE()")->fetchAll(PDO::FETCH_COLUMN) as $n) { $r = $p->query('SHOW CREATE EVENT ' . $q($n))->fetch(PDO::FETCH_ASSOC); $o["EVENT $n"] = $r['time_zone'] . preg_replace('/DEFINER=\S+ /', '', $r['Create Event']) . $r['collation_connection']; }
	return $o;
}
$a = fp($raw); $f = tempnam(sys_get_temp_dir(), 'nudump') . '.sql.gz';
$sess = fn() => implode('|', nu_db()->pdo()->query('SELECT @@sql_mode, @@time_zone, @@character_set_client, @@collation_connection, @@character_set_results, @@autocommit')->fetch(PDO::FETCH_NUM)); $s0 = $sess();
if ($mode === 'clone') {
	$c = new NuAppCloner(nu_db(), ['parts' => array_keys(NuAppCloner::PARTS), 'db_mode' => 'clear', 'target' => ['host' => $h, 'port' => $port, 'db' => $dbn . 'c', 'user' => $usr, 'password' => $pw, 'charset' => 'utf8mb4', 'collation' => '']]);
	$m = new ReflectionMethod($c, 'prepareTarget'); foreach (['log' => function () {}, 'out' => null] as $k => $v) { $p = new ReflectionProperty($c, $k); $p->setAccessible(true); $p->setValue($c, $v); }
	foreach (['prepareTarget' => [], 'beginSource' => [], 'runParts' => [array_flip(array_keys(NuAppCloner::PARTS))], 'endSource' => []] as $fn => $args) { $m = new ReflectionMethod($c, $fn); $m->setAccessible(true); $m->invoke($c, ...$args); }
	$w = new ReflectionProperty($c, 'warnings'); $w->setAccessible(true); echo 'warnings: ', json_encode($w->getValue($c), JSON_UNESCAPED_UNICODE), "\n";
	$raw = new PDO("mysql:host=$h;port=$port;dbname={$dbn}c;charset=utf8mb4", $usr, $pw, [PDO::ATTR_ERRMODE => 2, PDO::ATTR_STRINGIFY_FETCHES => true]);
} else {
	$r = NuSqlDump::write($f, $scope, false);
	echo 'write: ', json_encode(array_diff_key($r, ['counts' => 1]), JSON_UNESCAPED_UNICODE), "\n";
	if ($mode === 'cli') {
		$raw->exec('DROP DATABASE IF EXISTS ' . $dbn . 'c'); $raw->exec('CREATE DATABASE ' . $dbn . 'c CHARACTER SET utf8mb4');
		passthru('gzip -dc ' . escapeshellarg($f) . " | $cli {$dbn}c 2>&1");
		$raw->exec('USE ' . $dbn . 'c');
	} else {
		$c = NuInstall::checkDump(NuSqlImport::statements($f), true, false, true); echo 'check: ', $c['ok'] ? 'ok' : 'REFUSED ' . $c['error'], "\n";
		$m = new ReflectionMethod('NuSqlDump', 'load'); $m->setAccessible(true);
		try { $x = $m->invoke(null, nu_db(), $f, $scope, null); echo 'load: ', json_encode($x), ' skipped ', json_encode(NuSqlImport::$skipped, JSON_UNESCAPED_UNICODE), "\n"; } catch (Throwable $e) { echo 'LOAD FAILED: ', $e->getMessage(), "\n"; }
	}
}
if ($sess() !== $s0) echo "SESSION CHANGED\n  $s0\n  ", $sess(), "\n";
$raw->exec("SET time_zone='+00:00', sql_mode=''");
$b = fp($raw); $n = 0;
foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $k) if (($a[$k] ?? null) !== ($b[$k] ?? null)) { $n++; $s = fn($v) => $v === null ? '(missing)' : mb_substr(str_replace("\n", '⏎', (string)$v), 0, (int)(getenv('T_LEN') ?: 210)); echo "DIFF $k\n   before ", $s($a[$k] ?? null), "\n   after  ", $s($b[$k] ?? null), "\n"; }
echo $n, " difference(s) in ", count($a), " objects / columns\n";
@unlink($f); @unlink(substr($f, 0, -7));
foreach (['', 'c'] as $x) $pdo->exec("DROP DATABASE IF EXISTS $dbn$x");
exit($n ? 1 : 0);
