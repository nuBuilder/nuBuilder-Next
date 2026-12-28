<?php
/*
 * The SQL Server export on a simulated catalog (no server needed): php dev/tests/dump/mssql.php [file] writes the SQL. It must contain what is listed at
 * the end. A T-SQL parser can read the file, e.g. sqlglot.
 */
if (PHP_SAPI !== 'cli') exit;
$dir = sys_get_temp_dir() . '/nudumpms-' . getmypid(); mkdir($dir); register_shutdown_function(static function () use ($dir) { foreach (glob($dir . '/*') as $x) @unlink($x); @rmdir($dir); });
file_put_contents($dir . '/cfg.php', "<?php \$nuConfigDBType = 'sqlite'; \$nuConfigDBName = '$dir/x.db'; \$nuConfigSecretKey = 'x';"); putenv('NU_CONFIG=' . $dir . '/cfg.php');
chdir(dirname(__DIR__, 3)); require 'core/nuapp.php';
class Fake extends PDO {   // canned catalog rows, chosen by a piece of the query
	public array $seen = [];
	function __construct() { parent::__construct('sqlite::memory:'); $this->setAttribute(PDO::ATTR_ERRMODE, 2); }
	function rows(string $s): array {
		$col = fn($n, $t, $x = []) => array_replace(['name' => $n, 'type_name' => $t, 'max_length' => 100, 'precision' => 18, 'scale' => 4, 'is_nullable' => 1, 'is_identity' => 0, 'is_sparse' => 0, 'is_rowguidcol' => 0, 'collation_name' => null, 'seed' => null, 'incr' => null, 'computed' => null, 'is_persisted' => null, 'def_name' => null, 'def_value' => null], $x);
		if (str_contains($s, 'FROM sys.fulltext')) throw new PDOException('no such view');
		foreach ([
			'SELECT DB_NAME()' => [['mydb']], "'Collation'" => [['Latin1_General_CI_AS']], 'ProductVersion' => [[15]], 'SELECT SCHEMA_NAME()' => [['dbo']],
			"o.type IN ('U', 'V') AND o.schema_id = SCHEMA_ID() AND o.is_ms_shipped" => [['n' => 'a tbl', 't' => 'TABLE', 'r' => 2], ['n' => 'zzzzsys_form', 't' => 'TABLE', 'r' => 0], ['n' => 'v1', 't' => 'VIEW', 'r' => 0]],
			'FROM sys.extended_properties' => [['MS_Description', "it's ä", 'a tbl', null], ['MS_Description', "x\nGO\ny", 'a tbl', 'f'], ['MS_Description', 'view', 'v1', null]],
			'FROM sys.columns c JOIN sys.types' => str_contains($s, 'c.object_id = 77') ? [$col('x', 'int', ['is_nullable' => 0, 'def_name' => 'DF_1', 'def_value' => '((1))']), $col('y', 'nvarchar')] : [$col('id', 'bigint', ['is_identity' => 1, 'seed' => '1', 'incr' => '1', 'is_nullable' => 0]), $col('f', 'float', ['precision' => 53]), $col('m', 'money'), $col('b', 'varbinary', ['max_length' => -1]), $col('g', 'geography'), $col('t', 'nvarchar', ['max_length' => -1]), $col('d', 'datetime2', ['scale' => 7]), $col('u', 'uniqueidentifier', ['is_rowguidcol' => 1, 'def_name' => 'DF_u', 'def_value' => '(newid())']), $col('s', 'int', ['is_sparse' => 1]), $col('c', 'int', ['computed' => '([id]*(2))', 'is_persisted' => 1])],
			'SELECT index_id, name, type_desc' => str_contains($s, 'object_id = 77') ? [['index_id' => 1, 'name' => 'PK_t', 'type_desc' => 'CLUSTERED', 'is_primary_key' => 1, 'is_unique_constraint' => 0, 'is_unique' => 1, 'filter_definition' => null]] : (str_contains($s, 'object_id = 9 ') ? [['index_id' => 1, 'name' => 'IXV', 'type_desc' => 'CLUSTERED', 'is_primary_key' => 0, 'is_unique_constraint' => 0, 'is_unique' => 1, 'filter_definition' => null]] : [['index_id' => 1, 'name' => 'PK_a', 'type_desc' => 'CLUSTERED', 'is_primary_key' => 1, 'is_unique_constraint' => 0, 'is_unique' => 1, 'filter_definition' => null], ['index_id' => 2, 'name' => 'IX_f', 'type_desc' => 'NONCLUSTERED', 'is_primary_key' => 0, 'is_unique_constraint' => 0, 'is_unique' => 0, 'filter_definition' => '([f]>(0))'], ['index_id' => 3, 'name' => 'CS', 'type_desc' => 'NONCLUSTERED COLUMNSTORE', 'is_primary_key' => 0, 'is_unique_constraint' => 0, 'is_unique' => 0, 'filter_definition' => null]]),
			'ic.is_descending_key' => str_contains($s, 'object_id = 77') ? [[1, 'x', 0, 0]] : [[1, 'id', 0, 0], [2, 'f', 1, 0], [2, 'm', 0, 1]],
			'SELECT name, definition FROM sys.check' => [['CK_ok', '([id]>(0))']],
			'SELECT name, OBJECT_NAME(parent_object_id), definition' => [['CK_loose', 'a tbl', '([s]<(5))', 1]],
			'COALESCE(TYPE_NAME(c.system_type_id)' => str_contains($s, 'object_id = 5 ') ? [] : [['id', 'bigint', 1, 'bigint'], ['f', 'float', 0, 'float'], ['m', 'money', 0, 'money'], ['b', 'varbinary', 0, 'varbinary'], ['g', 'geography', 0, 'geography'], ['t', 'nvarchar', 0, 'nvarchar'], ['d', 'datetime2', 0, 'datetime2'], ['u', 'uniqueidentifier', 0, 'uniqueidentifier'], ['s', 'int', 0, 'int']],
			'SELECT COUNT(*) FROM [' => [[2]], 'i.is_primary_key = 1' => [['id']],
			'CONVERT(varchar(60)' => [['1', '3.0000000000000004e-001', '-.9500', '0x00FF', '0xE6100000010C', "a\nGO\nb 'q' \$(x) ä", '2024-01-01T10:00:00.1234567', '6F9619FF-8B86-D011-B42D-00C04FC964FF', '5'], ['2', '-1.7976931348623157e+308', null, '0x', null, "GO", null, null, null]],
			'FROM sys.identity_columns WHERE' => [['7', '1']],
			"IN ('FN', 'IF', 'TF')" => [['fnew', "-- c\nCREATE FUNCTION dbo.fold (@a int) RETURNS int AS BEGIN RETURN @a END", 0, 0]], "IN ('P')" => [['p1', 'CREATE PROC [dbo].[p1] AS SELECT 1', 1, 1], ['penc', null, 1, 1]],
			'uses_quoted_identifier FROM sys.sql_modules WHERE' => [['CREATE VIEW dbo.v1 WITH SCHEMABINDING AS SELECT id FROM dbo.[a tbl]', 1, 1]],
			'FROM sys.triggers tr' => [['tv', 'v1', 'CREATE TRIGGER tv ON v1 INSTEAD OF INSERT AS SELECT 1', 1, 1, 1]],
			'FROM sys.foreign_keys fk ' => [[3, 'FK1', 'a tbl', 'zzzzsys_form', 'CASCADE', 'NO_ACTION', 1, 1]], 'FROM sys.foreign_key_columns' => [[3, 's', 'id']],
			'FROM sys.types t' => [['name' => 'Phone', 'type_name' => 'nvarchar', 'max_length' => 40, 'precision' => 0, 'scale' => 0, 'is_nullable' => 0]], 'FROM sys.table_types' => [['IdList', 77]],
			'FROM sys.sequences' => [['name' => 'sq', 'ty' => 'bigint', 'precision' => 19, 'inc' => '5', 'lo' => '1', 'hi' => '9223372036854775807', 'is_cycling' => 0, 'is_cached' => 1, 'cache_size' => null, 'cur' => '100']],
			'i.is_disabled = 1' => [['a tbl', 'IX_f']], 'FROM sys.synonyms' => [['syn', '[other].[dbo].[t]']], 'schema_id <> SCHEMA_ID()' => [['sales.orders', 'USER_TABLE']], 'temporal_type = 2' => [['hist']+[1 => 'SYSTEM VERSIONING']],
		] as $k => $r) if (str_contains($s, $k)) return $r;
		if (preg_match('/SELECT OBJECT_ID\((.*)\)/', $s, $m)) return [[str_contains($m[1], 'v1') ? 9 : (str_contains($m[1], 'zzzzsys') ? 5 : 3)]];
		$this->seen[] = preg_replace('/\s+/', ' ', $s); return [];
	}
	function mk(string $s): string { $r = $this->rows($s); if (!$r) return 'SELECT 1 WHERE 0'; $o = []; foreach ($r as $x) { $c = []; foreach ($x as $k => $v) $c[] = ($v === null ? 'NULL' : (is_int($v) ? $v : parent::quote((string)$v))) . ' AS "' . (is_int($k) ? "c$k" : $k) . '"'; $o[] = 'SELECT ' . implode(',', $c); } return implode(' UNION ALL ', $o); }
	#[ReturnTypeWillChange] function query($s, $m = null, ...$a) { return parent::query($this->mk($s)); }
	#[ReturnTypeWillChange] function prepare($s, $o = []) { return parent::prepare($this->mk($s)); }
}
$f = new Fake(); nu_db(); $r = new ReflectionClass('NuDB'); $db = $r->newInstanceWithoutConstructor(); foreach (['type' => 'sqlsrv', 'pdo' => $f] as $k => $v) { $p = $r->getProperty($k); $p->setAccessible(true); $p->setValue($db, $v); }
$out = ''; $c = new NuAppCloner($db, ['export' => true, 'parts' => array_keys(NuAppCloner::PARTS)]);
$x = $c->run(function () {}, function ($s) use (&$out) { $out .= $s; });
if (isset($argv[1])) file_put_contents($argv[1], $out);
$bad = [];
foreach (['3.0000000000000004e-001', ', -0.9500,', '0x00FF', 'CAST(0xE6100000010C AS geography)', "' + N'GO", '10:00:00.1234567', "DBCC CHECKIDENT (N'[a tbl]', RESEED, 7)", 'CREATE FUNCTION dbo.[fnew]', 'SET QUOTED_IDENTIFIER OFF',
	'INSTEAD OF INSERT', 'DISABLE TRIGGER [tv] ON [v1]', 'WITH NOCHECK ADD CONSTRAINT [FK1]', 'NOCHECK CONSTRAINT [CK_loose]', 'CREATE UNIQUE CLUSTERED INDEX [IXV] ON [v1]', 'CREATE TYPE [Phone] FROM nvarchar(20)', 'CREATE TYPE [IdList] AS TABLE',
	'START WITH 105', 'CREATE SYNONYM [syn]', 'sp_addextendedproperty', 'ROWGUIDCOL', 'SPARSE', "\xEF\xBB\xBF--"] as $w) if (!str_contains($out, $w)) $bad[] = $w;
foreach (['INDEX a tbl.CS', 'PROCEDURE penc', 'USER_TABLE sales.orders', 'SYSTEM VERSIONING hist'] as $w) if (!in_array($w, $x['missing'], true)) $bad[] = 'missing: ' . $w;
if (($x['counts']['a tbl'] ?? 0) !== 2) $bad[] = 'counts';
if (preg_match("/'x\nGO\r?\n/", $out)) $bad[] = 'GO inside a text';
echo $bad ? 'NOT IN THE EXPORT: ' . implode(' · ', $bad) . "\n" : "all parts in the export\n";
exit($bad ? 1 : 0);
