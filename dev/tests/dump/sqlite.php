<?php
/*
 * Backup and restore of a SQLite database with every kind of object and value, through the copy of the database file or the SQL dump.
 * php dev/tests/dump/sqlite.php <file|dump> [all|nubuilder]. Exit code 1 when something differs.
 */
if (PHP_SAPI !== 'cli') exit;
$mode = $argv[1] ?? 'file'; $scope = $argv[2] ?? 'all';
$dir = sys_get_temp_dir() . '/nudumptest-' . getmypid(); mkdir($dir); $db = $dir . '/sq.db';
register_shutdown_function(static function () use ($dir) { foreach (glob($dir . '/*') as $x) @unlink($x); @rmdir($dir); });
file_put_contents($dir . '/cfg.php', "<?php \$nuConfigDBType = 'sqlite'; \$nuConfigDBName = '$db'; \$nuConfigSecretKey = 'x';"); putenv('NU_CONFIG=' . $dir . '/cfg.php');
$root = dirname(__DIR__, 3); chdir($root); require $root . '/core/nuapp.php'; ini_set('display_errors', '1');
$fts = in_array('ENABLE_FTS5', (new PDO('sqlite::memory:'))->query('PRAGMA compile_options')->fetchAll(PDO::FETCH_COLUMN));
$p = new PDO('sqlite:' . $db, null, null, [PDO::ATTR_ERRMODE => 2]);
$p->exec(<<<'S'
CREATE TABLE zzzzsys_form (zzzzsys_form_id VARCHAR(25) PRIMARY KEY, sfo_type VARCHAR(20) COLLATE NOCASE, n INT DEFAULT 5);
CREATE TABLE zzzzsys_user (zzzzsys_user_id TEXT PRIMARY KEY, x INT) WITHOUT ROWID;
INSERT INTO zzzzsys_form VALUES ('nuhome','launch',1),('f1','edit',NULL); INSERT INTO zzzzsys_user VALUES ('u1',1);
CREATE TRIGGER sys_trg AFTER INSERT ON zzzzsys_user BEGIN UPDATE zzzzsys_user SET x = 7 WHERE zzzzsys_user_id = NEW.zzzzsys_user_id; END;
CREATE VIEW zzzzsys_v AS SELECT * FROM zzzzsys_form;
CREATE TABLE par (id INTEGER PRIMARY KEY AUTOINCREMENT, a TEXT DEFAULT 'it''s \ "q"', CHECK (length(a) < 900));
INSERT INTO par (a) VALUES ('Zoë 😀 \n back\\ ''q'' "dq"'),(char(13,10,9,26) || 'x'),(NULL),(''); INSERT INTO par (id,a) VALUES (500,'z'); DELETE FROM par WHERE id = 500;
CREATE TABLE child (id INTEGER PRIMARY KEY, pid INT REFERENCES par (id) ON DELETE CASCADE, v ANY, b BLOB, r REAL, d DECIMAL(10,2), g INT GENERATED ALWAYS AS (id * 2) VIRTUAL, s INT AS (id * 3) STORED, "od`d ""n" INT, UNIQUE (pid, r DESC) ON CONFLICT IGNORE);
INSERT INTO child (id,pid,v,b,r,d,"od`d ""n") VALUES (1,1,0.1,x'00ff27','0.30000000000000004',9.95,1),(2,1,1.0,x'616263',1.7976931348623157e308,12345678901234567.0,2),(3,2,x'74657874','text in blob',1e-320,9e999,3),(4,NULL,'12',x'',-0.0,-9223372036854775808,4),(5,NULL,'a' || char(0) || 'b',NULL,NULL,NULL,5);
CREATE INDEX i_part ON child (r) WHERE r > 0; CREATE UNIQUE INDEX i_expr ON child (lower(v), id DESC); CREATE INDEX i_coll ON par (a COLLATE NOCASE DESC);
CREATE TABLE "Price list-Ü (2)" ("Price (EUR)" INT); INSERT INTO "Price list-Ü (2)" VALUES (1),(1);
CREATE TRIGGER t_two INSTEAD OF INSERT ON zzzzsys_v BEGIN INSERT INTO par (a) VALUES ('a;b\' || "x" -- keep
 ); END;
CREATE VIEW a_v AS SELECT * FROM z_v; CREATE VIEW z_v AS SELECT id, a FROM par WHERE a <> 'x\';
CREATE TABLE gone (id INT); CREATE VIEW v_broken AS SELECT * FROM gone; DROP TABLE gone;
PRAGMA user_version = 42;
S);
if ($fts = $fts && $mode === 'file') $p->exec("CREATE VIRTUAL TABLE ft USING fts5(body); INSERT INTO ft VALUES ('hello world'),('second row');");
function fp(PDO $p): array {
	$o = ['user_version' => $p->query('PRAGMA user_version')->fetchColumn()]; $q = fn($n) => '"' . str_replace('"', '""', $n) . '"';
	foreach ($p->query("SELECT type, name, sql FROM sqlite_master ORDER BY name")->fetchAll(PDO::FETCH_NUM) as [$t, $n, $s]) {
		$o[strtoupper($t) . ' ' . $n] = (string)$s; if ($t !== 'table' || str_starts_with($n, 'ft_')) continue;
		$cols = $p->query('SELECT name FROM pragma_table_xinfo(' . $p->quote($n) . ')')->fetchAll(PDO::FETCH_COLUMN); if ($n === 'ft') $cols = ['body'];
		foreach ($cols as $c) { $x = $q($c); $o["DATA $n.$c"] = implode(' | ', $p->query("SELECT typeof($x) || ':' || CASE typeof($x) WHEN 'real' THEN printf('%!.17g', $x) WHEN 'null' THEN '' ELSE hex($x) END FROM " . $q($n) . ' ORDER BY 1')->fetchAll(PDO::FETCH_COLUMN)); }
	}
	if (isset($o['TABLE ft'])) $o['FTS search'] = $p->query("SELECT COUNT(*) FROM ft WHERE ft MATCH 'hello'")->fetchColumn();
	return $o;
}
$a = fp($p); $p = null;
$f = $dir . '/d.sql.gz'; $r = NuSqlDump::write($f, $scope, false); echo 'write: ', json_encode(array_diff_key($r, ['counts' => 1]), JSON_UNESCAPED_UNICODE), "\n";
try {
	if ($mode === 'file') {
		$c = $dir . '/copy.sqlite'; @unlink($c);
		NuSqlDump::copyFile($c, $scope);
		$m = new ReflectionMethod('NuSqlDump', 'loadFile'); $m->setAccessible(true); echo 'load: ', json_encode($m->getNumberOfParameters() > 2 ? $m->invoke(null, nu_db(), $c, $scope) : $m->invoke(null, nu_db(), $c)), "\n";
	} else {
		$c = NuInstall::checkDump(NuSqlImport::statements($f), true, false, ...((new ReflectionMethod('NuInstall', 'checkDump'))->getNumberOfParameters() > 3 ? [true] : [])); echo 'check: ', $c['ok'] ? 'ok' : 'REFUSED ' . $c['error'], "\n";
		$m = new ReflectionMethod('NuSqlDump', 'load'); $m->setAccessible(true); echo 'load: ', json_encode($m->invoke(null, nu_db(), $f, $scope, null)), ' skipped ', json_encode(NuSqlImport::$skipped, JSON_UNESCAPED_UNICODE), "\n";
	}
} catch (Throwable $e) { echo 'LOAD FAILED: ', $e->getMessage(), "\n"; }
$p = new PDO('sqlite:' . $db, null, null, [PDO::ATTR_ERRMODE => 2]); $b = fp($p); $n = 0;
foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $k) if (($a[$k] ?? null) !== ($b[$k] ?? null)) { $n++; $s = fn($v) => $v === null ? '(missing)' : mb_substr(str_replace("\n", '⏎', (string)$v), 0, 330); echo "DIFF $k\n   before ", $s($a[$k] ?? null), "\n   after  ", $s($b[$k] ?? null), "\n"; }
echo $n, ' difference(s) in ', count($a), ' · integrity ', $p->query('PRAGMA integrity_check')->fetchColumn(), ' · fts5 ', $fts ? 'yes' : 'no', "\n";
$p = null;
exit($n ? 1 : 0);
