<?php
declare(strict_types=1);

/*
 * The database layer on a real SQL Server (the CI job "mssql" runs it):  php dev/tests/php/sqlserver.php <installation folder>
 * The same table name in two schemas, rows in blocks, the size of a column. Own tables, removed at the end.
 */
chdir((string)($argv[1] ?? '.'));
require getcwd() . '/core/nuapp.php';
$db = nu_db();
if ($db->type !== 'sqlsrv') { echo "skipped: not SQL Server\n"; exit; }
$bad = [];
$n = 0;
$is = static function (string $what, bool $ok, mixed $got = null) use (&$bad, &$n): void { $n++; if (!$ok) $bad[] = $what . ($got === null ? '' : ': ' . json_encode($got, JSON_UNESCAPED_UNICODE)); };
$clean = static function () use ($db): void {
	foreach (['e2eother.e2e_same', 'dbo.e2e_same', 'dbo.e2e_rows'] as $t) $db->exec("IF OBJECT_ID('$t') IS NOT NULL DROP TABLE $t");
	$db->exec("IF SCHEMA_ID('e2eother') IS NOT NULL DROP SCHEMA e2eother");
};
$clean();
try {
	$db->exec('CREATE SCHEMA e2eother');
	$db->exec('CREATE TABLE e2eother.e2e_same (id INT IDENTITY PRIMARY KEY, other NVARCHAR(50))');
	$db->exec('CREATE TABLE dbo.e2e_same (id VARCHAR(25) PRIMARY KEY, amount DECIMAL(10,2))');
	NuDB::forgetColumns('e2e_same');
	$c = $db->columns('e2e_same');
	$is('columns of the table a statement without schema means', array_keys($c) === ['id', 'amount'] && !$c['id']['auto'] && $c['id']['type'] === 'varchar', $c);

	$db->exec('CREATE TABLE dbo.e2e_rows (id VARCHAR(25) PRIMARY KEY, txt NVARCHAR(MAX), num INT)');
	$rows = [];
	for ($i = 0; $i < 1500; $i++) $rows[] = ['id' => 'r' . $i, 'txt' => 'Gr' . "\u{fc}\u{df}" . 'e', 'num' => $i];
	foreach (NuDB::blocks($rows) as $b) $db->insertMany('e2e_rows', $b);
	$is('1500 rows in blocks', (int)$db->value('SELECT COUNT(*) FROM e2e_rows') === 1500 && $db->value("SELECT txt FROM e2e_rows WHERE id = 'r1499'") === 'Gr' . "\u{fc}\u{df}" . 'e');
	$t = $db->columns('e2e_rows')['txt']['type'];
	$is('size of a column', (int)$db->value('SELECT SUM(' . $db->byteLength('txt', $t) . ') FROM e2e_rows') === 1500 * 5, $db->value('SELECT SUM(' . $db->byteLength('txt', $t) . ') FROM e2e_rows'));
	try {
		$db->transaction(static function (NuDB $x): void { $x->run('ALTER TABLE e2e_rows ADD gone INT'); $x->columns('e2e_rows'); throw new RuntimeException('back'); });
	} catch (RuntimeException) { /* expected */ }
	$is('columns after a roll back', !isset($db->columns('e2e_rows')['gone']), array_keys($db->columns('e2e_rows')));
} finally {
	$clean();
}
echo $bad ? "FAIL\n" . implode("\n", $bad) . "\n" : "ok $n\n";
exit($bad ? 1 : 0);
