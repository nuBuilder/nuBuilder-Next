<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Data export: saved exports of tables, views and queries to Excel (.xlsx) or CSV – Admin tools → Data export (?p=dataexport,
 * admin right dataexport) and the REST API (/v1/exports). An export (zzzzsys_nunext_export) has one or more DATASETS – each a sheet of
 * the workbook or a CSV file (several → ZIP):
 *   {name, source: table | sql | select, table, columns: [{col, head, fmt}], where: {m: all|any, c: [[col, op, value, value2], …]},
 *    sort: [[col, asc|desc], …], sql, select (zzzzsys_select id), reimport}
 * Columns: for a table the ticked ones in order (empty = all, secret-looking ones left out unless ticked); for a query the result
 * columns (an empty list = all of them; none = the user took every tick away: nothing to export). head = the heading (default: column name), fmt = Excel number format / CSV date format
 * ('' = by type). reimport: a file Data import reads back exactly – all columns of the primary key first, column names as headings, fixed
 * formats, an empty text kept apart from no value (exact()), and a last empty column NuImport::PROFILE that says so. A column, condition
 * or sort column that is no longer there stops the export: leaving it out would give another file than the one that was asked for.
 * Placeholders #name# in SQL become parameters asked before the run (system ones – USER_ID, TODAY … of NuHash::plain() – are filled).
 * Values are typed from the column (int / decimal / bool / date / datetime / text): numbers with more than 15 digits and text columns
 * stay text (leading zeros), dates before 1900 become ISO text. Everything is streamed row by row (NuXlsxStream / fputcsv); the query
 * runs in a read-only transaction. CSV: separator, line ends, BOM, header, NULL text, date format, decimal separator, formula protection.
 */
final class NuDataExport
{
	public const T = 'zzzzsys_nunext_export';
	public const FORMAT_VERSION = 'nunext-export-1';
	public const OPS = ['eq', 'neq', 'contains', 'ncontains', 'starts', 'ends', 'lt', 'le', 'gt', 'ge', 'between', 'in', 'empty', 'nempty', 'true', 'false'];
	public const OPS_BY_KIND = [
		'text' => ['contains', 'ncontains', 'eq', 'neq', 'starts', 'ends', 'in', 'empty', 'nempty'],
		'int' => ['eq', 'neq', 'lt', 'le', 'gt', 'ge', 'between', 'in', 'empty', 'nempty'],
		'decimal' => ['eq', 'neq', 'lt', 'le', 'gt', 'ge', 'between', 'empty', 'nempty'],
		'date' => ['eq', 'neq', 'lt', 'le', 'gt', 'ge', 'between', 'empty', 'nempty'],
		'datetime' => ['eq', 'neq', 'lt', 'le', 'gt', 'ge', 'between', 'empty', 'nempty'],
		'time' => ['eq', 'neq', 'lt', 'gt', 'between', 'empty', 'nempty'],
		'bool' => ['true', 'false', 'empty', 'nempty'],
	];
	/** Excel number formats offered per kind ('' = by type); the user may type any other. */
	public const FORMATS = [
		'int' => ['0', '#,##0', '@'], 'decimal' => ['0.00', '#,##0.00', '0', '#,##0', '0.000', '0%', '0.00%', '@'],
		'date' => ['yyyy-mm-dd', 'dd.mm.yyyy', 'dd/mm/yyyy', 'mm/dd/yyyy', 'd mmm yyyy', '@'],
		'datetime' => ['yyyy-mm-dd hh:mm', 'yyyy-mm-dd hh:mm:ss', 'dd.mm.yyyy hh:mm', 'dd/mm/yyyy hh:mm', 'mm/dd/yyyy hh:mm', 'yyyy-mm-dd', '@'],
		'time' => ['hh:mm', 'hh:mm:ss'], 'bool' => [], 'text' => ['@'],
	];
	public const CSV_SEPS = ['semicolon' => ';', 'comma' => ',', 'tab' => "\t", 'pipe' => '|'];
	public const CSV_DEFAULTS = ['sep' => 'semicolon', 'eol' => 'crlf', 'bom' => true, 'head' => true, 'null' => '', 'date' => 'Y-m-d', 'datetime' => 'Y-m-d H:i:s',
		'decimal' => '.', 'protect' => true, 'bool' => '1/0'];
	public const MAX_DATASETS = 20;
	public const MAX_CONDITIONS = 30;
	public const PREVIEW_ROWS = 20;
	public const QUERY_SECONDS = 1800;
	/** Placeholders the server fills (NuHash::plain()); every other #name# is a parameter of the export. */
	private const BUILTIN = ['USER_ID', 'LOGIN_NAME', 'USER_LOGIN', 'USER_NAME', 'USER_EMAIL', 'ACCESS_LEVEL_ID', 'ACCESS_LEVEL_CODE', 'USER_GROUP_ID', 'GLOBAL_ACCESS',
		'TODAY', 'NOW', 'YEAR', 'MONTH', 'DATE', 'TIME', 'DATETIME', 'TIMESTAMP'];

	// ================================================================= rights, tables, columns

	public static function can(string $level = 'view'): bool
	{
		return NuAdmin::can('dataexport', $level);
	}

	/**
	 * Tables and views of the database: [name => ['view' => bool, 'system' => bool]] – zzzzsys_ tables are offered but marked (5a).
	 * @return array<string, array{view: bool, system: bool}>
	 */
	public static function tables(): array
	{
		$db = nu_db();
		$rows = match ($db->type) {
			'mysql'  => $db->all("SELECT TABLE_NAME AS n, TABLE_TYPE AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME"),
			'sqlsrv' => $db->all("SELECT TABLE_NAME AS n, TABLE_TYPE AS t FROM INFORMATION_SCHEMA.TABLES ORDER BY TABLE_NAME"),
			default  => $db->all("SELECT name AS n, CASE WHEN type = 'view' THEN 'VIEW' ELSE 'BASE TABLE' END AS t FROM sqlite_master WHERE type IN ('table', 'view') ORDER BY name"),
		};
		$out = [];
		foreach ($rows as $r) {
			$n = (string)$r['n'];
			if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $n) || str_starts_with($n, 'sqlite_')) continue;
			$out[$n] = ['view' => strtoupper((string)$r['t']) === 'VIEW', 'system' => str_starts_with(strtolower($n), 'zzzzsys_')];
		}
		return $out;
	}

	/**
	 * Columns of a table with their export kind. @return array<string, array{kind: string, pk: bool, secret: bool, type: string, approx: bool, binary: bool, nullable: bool}>
	 */
	public static function columns(string $table): array
	{
		if (!isset(self::tables()[$table])) throw new RuntimeException(t('dxp_err_table'));
		if (NuDemo::active() && (in_array(strtolower($table), NuDemo::HIDDEN_TABLES, true) || str_starts_with(strtolower($table), 'zzzzsys_nunext_'))) throw new RuntimeException(t('demo_not_available'));
		$db = nu_db();
		$pks = self::primaryKeys($table);
		$out = [];
		foreach ($db->columns($table) as $name => $c) {
			if (!preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', (string)$name)) continue;
			$secret = NuSecurity::secretName((string)$name) || strtolower((string)$name) === 'sus_json';   // sus_json: login tokens, 2FA / OTP keys
			$type = strtolower((string)$c['type']);
			$rowversion = $db->type === 'sqlsrv' && $type === 'timestamp';
			$out[$name] = ['kind' => $rowversion ? 'text' : self::kindOfType($type, $c), 'pk' => in_array($name, $pks, true), 'secret' => $secret, 'type' => (string)$c['type'],
				'approx' => (bool)preg_match('/float|double|real/', $type), 'nullable' => (bool)($c['nullable'] ?? true),
				'binary' => $rowversion || (bool)preg_match('/blob|binary|bytea|^image$|rowversion|geometry|geography|point|polygon|linestring/', $type)];
		}
		return $out;
	}

	/** The columns of the primary key ([] = a view or a table without one). @return list<string> */
	public static function primaryKeys(string $table): array
	{
		$db = nu_db();
		try {
			$rows = match ($db->type) {
				'mysql'  => $db->all("SELECT COLUMN_NAME AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_KEY = 'PRI' ORDER BY ORDINAL_POSITION", [$table]),
				'sqlsrv' => $db->all("SELECT ku.COLUMN_NAME AS n FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS tc JOIN INFORMATION_SCHEMA.KEY_COLUMN_USAGE ku ON ku.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
					WHERE tc.CONSTRAINT_TYPE = 'PRIMARY KEY' AND tc.TABLE_NAME = ? ORDER BY ku.ORDINAL_POSITION", [$table]),
				default  => $db->all("SELECT name AS n FROM pragma_table_info(?) WHERE pk > 0 ORDER BY pk", [$table]),
			};
		} catch (Throwable) {
			$rows = [];
		}
		return array_map(static fn($r) => (string)$r['n'], $rows);
	}

	/** int / decimal / bool / date / datetime / time / text from a database type. */
	public static function kindOfType(string $t, array $c = []): string
	{
		$t = strtolower($t);
		return match (true) {
			in_array($t, ['bit', 'boolean', 'bool'], true) => 'bool',
			$t === 'tinyint' && (int)($c['length'] ?? 0) === 1 => 'bool',
			in_array($t, ['date'], true) => 'date',
			str_contains($t, 'date') || $t === 'timestamp' => 'datetime',
			str_contains($t, 'time') => 'time',
			$t === 'year' || str_contains($t, 'int') => 'int',
			(bool)preg_match('/dec|num|float|double|real|money/', $t) => 'decimal',
			default => 'text',
		};
	}

	/** Kind from PDO column meta (query sources). */
	private static function kindOfMeta(array $m): string
	{
		if (strtolower((string)($m['sqlsrv:decl_type'] ?? '')) === 'timestamp') return 'text';      // a row version, not a point in time
		if (!empty($m['sqlsrv:decl_type'])) return self::kindOfType((string)$m['sqlsrv:decl_type'], ['length' => (int)($m['len'] ?? 0)]);   // pdo_sqlsrv: native_type is always "string"
		$n = strtoupper((string)($m['native_type'] ?? ''));
		$len = (int)($m['len'] ?? 0);
		if ($n === '') return 'text';
		if (in_array($n, ['TINY'], true) && $len === 1) return 'bool';
		if ($n === 'BIT') return 'bool';
		if ($n === 'DATE') return 'date';
		if ($n === 'TIME') return 'time';
		if (in_array($n, ['DATETIME', 'TIMESTAMP', 'DATETIME2', 'SMALLDATETIME'], true)) return 'datetime';
		if (in_array($n, ['TINY', 'SHORT', 'LONG', 'LONGLONG', 'INT24', 'YEAR', 'INT', 'BIGINT', 'SMALLINT', 'TINYINT'], true)) return 'int';
		if (in_array($n, ['NEWDECIMAL', 'DECIMAL', 'FLOAT', 'DOUBLE', 'NUMERIC', 'MONEY', 'REAL'], true)) return 'decimal';
		return 'text';
	}

	// ================================================================= stored exports

	public static function ensure(): void { NuSchema::ensure(); }

	public static function all(): array
	{
		self::ensure();
		try {
			return array_map([self::class, 'row'], nu_db()->all('SELECT * FROM ' . self::T . ' ORDER BY name'));
		} catch (Throwable) {
			return [];
		}
	}

	/** By id or code. */
	public static function get(string $ref): ?array
	{
		if ($ref === '') return null;
		self::ensure();
		$r = nu_db()->one('SELECT * FROM ' . self::T . ' WHERE ' . self::T . '_id = ? OR code = ?', [$ref, $ref]);
		return $r ? self::row($r) : null;
	}

	private static function row(array $r): array
	{
		$opt = json_decode((string)$r['options'], true);
		$ds = json_decode((string)$r['datasets'], true);
		return ['id' => (string)$r[self::T . '_id'], 'code' => (string)$r['code'], 'name' => (string)$r['name'], 'description' => (string)$r['description'],
			'format' => (string)$r['format'] === 'csv' ? 'csv' : 'xlsx', 'filename' => (string)$r['filename'], 'options' => self::cleanOptions(is_array($opt) ? $opt : []),
			'datasets' => array_map([self::class, 'cleanDataset'], is_array($ds) && array_is_list($ds) ? $ds : []),
			'created_by' => (string)$r['created_by'], 'created_at' => (string)$r['created_at'], 'updated_by' => (string)$r['updated_by'], 'updated_at' => (string)$r['updated_at'],
			'last_run_at' => (string)$r['last_run_at'], 'runs' => (int)$r['runs']];
	}

	/** The shape of a stored / posted dataset (ids and SQL checked at run time). */
	public static function cleanDataset(mixed $d): array
	{
		$d = is_array($d) ? $d : [];
		$src = in_array($d['source'] ?? '', ['table', 'sql', 'select'], true) ? $d['source'] : 'table';
		$cols = [];
		foreach (is_array($d['columns'] ?? null) ? $d['columns'] : [] as $c) {
			if (is_string($c)) $c = ['col' => $c];
			if (!is_array($c) || !preg_match('/^[^\x00-\x1F`\[\]]{1,128}$/u', (string)($c['col'] ?? ''))) continue;      // only looked up among the real columns, never written into SQL
			$cols[] = ['col' => (string)$c['col'], 'head' => mb_substr(trim((string)($c['head'] ?? '')), 0, 100), 'fmt' => mb_substr(trim((string)($c['fmt'] ?? '')), 0, 60)];
		}
		$where = ['m' => ($d['where']['m'] ?? '') === 'any' ? 'any' : 'all', 'c' => []];
		foreach (is_array($d['where']['c'] ?? null) ? $d['where']['c'] : [] as $c) {
			if (!is_array($c) || count($where['c']) >= self::MAX_CONDITIONS) continue;
			$col = (string)($c[0] ?? ''); $op = (string)($c[1] ?? '');
			if (!preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', $col) || !in_array($op, self::OPS, true)) continue;
			$where['c'][] = [$col, $op, mb_substr((string)($c[2] ?? ''), 0, 1000), mb_substr((string)($c[3] ?? ''), 0, 1000)];
		}
		$sort = [];
		foreach (is_array($d['sort'] ?? null) ? $d['sort'] : [] as $s) {
			if (!is_array($s) || count($sort) >= 10 || !preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', (string)($s[0] ?? ''))) continue;
			$sort[] = [(string)$s[0], ($s[1] ?? '') === 'desc' ? 'desc' : 'asc'];
		}
		return ['name' => mb_substr(trim((string)($d['name'] ?? '')), 0, 31), 'source' => $src,
			'table' => preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string)($d['table'] ?? '')) ? (string)$d['table'] : '',
			'columns' => $cols, 'none' => !$cols && !empty($d['none']), 'where' => $where, 'sort' => $sort, 'sql' => mb_substr((string)($d['sql'] ?? ''), 0, 20000),
			'select' => mb_substr(trim((string)($d['select'] ?? '')), 0, 25), 'reimport' => !empty($d['reimport'])];
	}

	public static function cleanOptions(array $o): array
	{
		$csv = is_array($o['csv'] ?? null) ? $o['csv'] : [];
		$out = ['csv' => [
			'sep' => isset(self::CSV_SEPS[(string)($csv['sep'] ?? '')]) ? (string)$csv['sep'] : self::CSV_DEFAULTS['sep'],
			'eol' => ($csv['eol'] ?? '') === 'lf' ? 'lf' : 'crlf',
			'bom' => !isset($csv['bom']) || !empty($csv['bom']),
			'head' => !isset($csv['head']) || !empty($csv['head']),
			'null' => mb_substr((string)($csv['null'] ?? ''), 0, 20),
			'date' => mb_substr((string)($csv['date'] ?? self::CSV_DEFAULTS['date']), 0, 30) ?: self::CSV_DEFAULTS['date'],
			'datetime' => mb_substr((string)($csv['datetime'] ?? self::CSV_DEFAULTS['datetime']), 0, 30) ?: self::CSV_DEFAULTS['datetime'],
			'decimal' => ($csv['decimal'] ?? '.') === ',' ? ',' : '.',
			'protect' => !isset($csv['protect']) || !empty($csv['protect']),
			'bool' => in_array($csv['bool'] ?? '', ['1/0', 'true/false', 'yes/no'], true) ? (string)$csv['bool'] : '1/0',
		]];
		return $out;
	}

	/** Validates and stores. $strict false (a copy, an uploaded definition): columns that are not here are stored too – the editor marks them. @return array{0: string, 1: array} [id, errors] */
	public static function save(array $in, string $id = '', bool $strict = true): array
	{
		self::ensure();
		$db = nu_db();
		$errors = [];
		$name = trim((string)($in['name'] ?? ''));
		$code = strtolower(trim((string)($in['code'] ?? '')));
		if ($name === '') $errors['name'] = t('err_required');
		nu_maxlen($errors, 'name', $name, 100);
		if ($code === '') $code = self::codeFrom($name);
		if (!preg_match('/^[a-z0-9_]{1,50}$/', $code)) $errors['code'] = t('dxp_err_code');
		elseif ((int)$db->value('SELECT COUNT(*) FROM ' . self::T . ' WHERE code = ? AND ' . self::T . '_id <> ?', [$code, $id])) $errors['code'] = t('dxp_err_code_taken');
		$ds = $in['datasets'] ?? [];
		if (is_string($ds)) $ds = json_decode($ds, true);
		$ds = array_map([self::class, 'cleanDataset'], is_array($ds) && array_is_list($ds) ? array_slice($ds, 0, self::MAX_DATASETS) : []);
		if (!$ds) $errors['datasets'] = t('dxp_err_no_dataset');
		foreach ($ds as $i => $d) {
			$e = self::checkDataset($d, $strict);
			if ($e !== '') { $errors['datasets'] = t('dxp_err_dataset', $d['name'] !== '' ? $d['name'] : (string)($i + 1), $e); break; }
		}
		$row = ['code' => $code, 'name' => $name, 'description' => mb_substr(trim((string)($in['description'] ?? '')), 0, 1000),
			'format' => ($in['format'] ?? '') === 'csv' ? 'csv' : 'xlsx', 'filename' => mb_substr(trim((string)($in['filename'] ?? '')), 0, 100),
			'options' => json_encode(self::cleanOptions(is_array($in['options'] ?? null) ? $in['options'] : []), JSON_UNESCAPED_UNICODE),
			'datasets' => json_encode($ds, JSON_UNESCAPED_UNICODE), 'updated_by' => self::who(), 'updated_at' => date('Y-m-d H:i:s')];
		if ($errors) return [$id, $errors];
		if ($id === '') {
			$id = nu_id();
			$db->insert(self::T, [self::T . '_id' => $id, 'created_by' => self::who(), 'created_at' => $row['updated_at'], 'runs' => 0] + $row);
			NuLog::write('export_saved', self::T, $id, ['code' => $code, 'name' => $name, 'new' => true]);
		} else {
			$db->update(self::T, $row, self::T . '_id', $id);
			NuLog::write('export_saved', self::T, $id, ['code' => $code, 'name' => $name]);
		}
		return [$id, []];
	}

	public static function delete(string $id): void
	{
		$e = self::get($id);
		if (!$e) return;
		nu_db()->delete(self::T, self::T . '_id', $e['id']);
		NuLog::write('export_deleted', self::T, $e['id'], ['code' => $e['code'], 'name' => $e['name']]);
	}

	public static function duplicate(string $id): string
	{
		$e = self::get($id);
		if (!$e) return '';
		$code = $e['code'] . '_copy';
		$n = 2;
		while (self::get($code)) $code = $e['code'] . '_copy' . $n++;
		[$newId] = self::save(['name' => $e['name'] . ' (2)', 'code' => $code, 'description' => $e['description'], 'format' => $e['format'], 'filename' => $e['filename'],
			'options' => $e['options'], 'datasets' => $e['datasets']], '', false);
		return $newId;
	}

	private static function codeFrom(string $name): string
	{
		$c = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '_', (string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name)), '_'));
		return $c !== '' ? substr($c, 0, 50) : 'export_' . substr(nu_id(), 0, 6);
	}

	private static function who(): string
	{
		$u = NuAuth::user();
		return $u ? (string)($u['login'] ?? $u['id'] ?? '') : 'cli';
	}

	/** What is wrong with a dataset ('' = fine): source present, SQL reading only; $strict: its columns, conditions and sorting still there. */
	public static function checkDataset(array $d, bool $strict = true): string
	{
		if ($d['none'] ?? false) return t('dxp_err_no_columns');
		if ($d['source'] === 'table') {
			if ($d['table'] === '') return t('dxp_err_table');
			if ($strict) {
				try { self::query($d); } catch (PDOException $x) { throw $x; } catch (RuntimeException $x) { return $x->getMessage(); }
			}
			return '';
		}
		$sql = self::sqlOf($d);
		if (trim($sql) === '') return t('dxp_err_sql_empty');
		if (!NuDemo::readOnlySql(self::placeholdersToParams($sql)[0])) return t('sqb_err_select_only');
		return '';
	}

	/** The SQL of a query dataset (typed, or the SQL builder query's). */
	public static function sqlOf(array $d): string
	{
		if ($d['source'] === 'select') {
			$q = NuSqlSelect::available() ? NuSqlSelect::load($d['select']) : null;
			return $q ? (string)$q['sse_sql'] : '';
		}
		return (string)$d['sql'];
	}

	// ================================================================= JSON file (10a)

	public static function toJson(array $e): string
	{
		return (string)json_encode(['format' => self::FORMAT_VERSION, 'nunext' => NU_VERSION, 'export' => ['code' => $e['code'], 'name' => $e['name'], 'description' => $e['description'],
			'format' => $e['format'], 'filename' => $e['filename'], 'options' => $e['options'], 'datasets' => $e['datasets']]], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}

	/** Reads a JSON file into a save() input (code made unique). @return array{0: ?array, 1: string} [input, error] */
	public static function fromJson(string $json): array
	{
		$j = json_decode($json, true);
		if (!is_array($j) || ($j['format'] ?? '') !== self::FORMAT_VERSION || !is_array($j['export'] ?? null)) return [null, t('dxp_err_json')];
		$e = $j['export'];
		$code = strtolower((string)preg_replace('/[^a-z0-9_]+/i', '_', (string)($e['code'] ?? '')));
		if ($code !== '' && self::get($code)) { $n = 2; while (self::get($code . '_' . $n)) $n++; $code .= '_' . $n; }
		return [['name' => (string)($e['name'] ?? ''), 'code' => $code, 'description' => (string)($e['description'] ?? ''), 'format' => (string)($e['format'] ?? 'xlsx'),
			'filename' => (string)($e['filename'] ?? ''), 'options' => is_array($e['options'] ?? null) ? $e['options'] : [], 'datasets' => $e['datasets'] ?? []], ''];
	}

	// ================================================================= parameters (3a)

	/** Placeholder names a user must give for this export (every #name# of its SQL that the server does not fill). */
	public static function params(array $e): array
	{
		$out = [];
		foreach ($e['datasets'] as $d) {
			if ($d['source'] === 'table') continue;
			foreach (self::placeholders(self::sqlOf($d)) as $p) if (!in_array(strtoupper($p), self::BUILTIN, true) && !in_array($p, $out, true)) $out[] = $p;
		}
		return $out;
	}

	private static function placeholders(string $sql): array
	{
		return array_values(array_unique(self::placeholdersToParams($sql)[1]));
	}

	/** #name# (quoted or not) → ? with the names in order. @return array{0: string, 1: list<string>} */
	private static function placeholdersToParams(string $sql): array
	{
		$names = [];
		// string literals are walked separately: a literal that IS a placeholder ('#name#') becomes ?, a placeholder inside a longer literal
		// ('%#x#%') stays text; outside literals a bare #name# becomes ?
		$parts = preg_split("/('(?:[^']|'')*')/", $sql, -1, PREG_SPLIT_DELIM_CAPTURE);
		if ($parts === false) return [$sql, []];
		foreach ($parts as $k => $part) {
			if ($k % 2 === 1) {
				if (preg_match("/^'#([A-Za-z_][A-Za-z0-9_]*)#'$/", $part, $m)) { $names[] = $m[1]; $parts[$k] = '?'; }
				continue;
			}
			$parts[$k] = (string)preg_replace_callback('/#([A-Za-z_][A-Za-z0-9_]*)#/', static function ($m) use (&$names) { $names[] = $m[1]; return '?'; }, $part);
		}
		return [implode('', $parts), $names];
	}

	// ================================================================= the query of a dataset

	/**
	 * SQL + parameters of a dataset. @param array<string, string> $values the parameters given for the run.
	 * @return array{0: string, 1: list<mixed>, 2: list<array{col: string, head: string, fmt: string, kind: string, approx: bool, nullable: bool}>|null} [sql, params, columns (table source) or null]
	 */
	public static function query(array $d, array $values = []): array
	{
		$db = nu_db();
		if ($d['none'] ?? false) throw new RuntimeException(t('dxp_err_no_columns'));
		if ($d['source'] === 'table') {
			$all = self::columns($d['table']);
			$gone = array_diff([...array_column($d['columns'], 'col'), ...array_column($d['where']['c'], 0), ...array_column($d['sort'], 0)], array_keys($all));
			if ($gone) throw new RuntimeException(t('dxp_err_gone', implode(', ', array_unique($gone))));
			$picked = [];
			foreach ($d['columns'] as $c) if (isset($all[$c['col']])) $picked[$c['col']] = $c;
			if (!$picked) foreach ($all as $n => $c) if (!$c['secret']) $picked[$n] = ['col' => $n, 'head' => '', 'fmt' => ''];
			if ($d['reimport']) {                                         // the whole key first; what a text file cannot hold stays out
				$keys = array_flip(array_keys(array_filter($all, static fn($c) => $c['pk'])));
				if (!$keys || array_filter(array_intersect_key($all, $keys), static fn($c) => $c['binary'])) throw new RuntimeException(t('dxp_err_reimport_key', $d['table']));
				$picked = array_filter($keys + $picked, static fn($n) => !$all[$n]['binary'], ARRAY_FILTER_USE_KEY);
				foreach ($picked as $n => $c) $picked[$n] = ['col' => $n, 'head' => '', 'fmt' => ''];
			}
			$cols = [];
			$select = [];
			foreach ($picked as $n => $c) {
				$cols[] = ['col' => $n, 'head' => $d['reimport'] || $c['head'] === '' ? $n : $c['head'], 'fmt' => $c['fmt'], 'kind' => $all[$n]['kind'],
					'approx' => $all[$n]['approx'], 'nullable' => $all[$n]['nullable']];
				$select[] = $db->quoteName($n);
			}
			[$where, $params] = self::where($d['where'], $all);
			$order = [];
			foreach ($d['sort'] as [$col, $dir]) if (isset($all[$col])) $order[] = $db->quoteName($col) . ($dir === 'desc' ? ' DESC' : ' ASC');
			$sql = 'SELECT ' . implode(', ', $select) . ' FROM ' . $db->quoteName($d['table']) . ($where !== '' ? ' WHERE ' . $where : '') . ($order ? ' ORDER BY ' . NuDB::uniqueOrder(implode(', ', $order)) : '');
			return [$sql, $params, $cols];
		}
		$sql = rtrim(trim(self::sqlOf($d)), "; \n\r\t");
		[$sql, $names] = self::placeholdersToParams($sql);
		if (!NuDemo::readOnlySql($sql)) throw new RuntimeException(t('sqb_err_select_only'));
		if (NuDemo::active() && NuDemo::touchesHidden($sql)) throw new RuntimeException(t('demo_not_available'));
		$builtin = NuHash::plain();
		$params = [];
		foreach ($names as $n) {
			if (array_key_exists($n, $values)) $params[] = (string)$values[$n];
			elseif (in_array(strtoupper($n), self::BUILTIN, true)) $params[] = (string)($builtin[strtoupper($n)] ?? $builtin[$n] ?? '');
			else throw new RuntimeException(t('dxp_err_param', $n));
		}
		return [$sql, $params, null];
	}

	/** WHERE of a table dataset's conditions (values as parameters). @return array{0: string, 1: list<mixed>} */
	private static function where(array $w, array $cols): array
	{
		$db = nu_db();
		$parts = []; $params = [];
		foreach ($w['c'] as [$col, $op, $v, $v2]) {
			$kind = $cols[$col]['kind'];
			if (!in_array($op, self::OPS_BY_KIND[$kind] ?? self::OPS_BY_KIND['text'], true)) throw new RuntimeException(t('dxp_err_gone', $col . ' (' . t('op_' . $op) . ')'));      // the column is of another type now
			// a condition without its value is not applied (review D4: an empty row filtered out every row) – "is empty" is the operator for that
			if (!in_array($op, ['empty', 'nempty', 'true', 'false'], true) && trim($v) === '') continue;
			if ($op === 'between' && trim($v2) === '') $op = 'ge';
			$e = $db->quoteName($col);
			$num = in_array($kind, ['int', 'decimal'], true);
			$val = static function (string $x) use ($num, $col): mixed {
				if (!$num) return $x;
				$x = trim($x);
				if (!is_numeric($x)) throw new RuntimeException(t('dxp_err_number', $col, $x));
				return strlen((string)preg_replace('/\D/', '', $x)) > 15 ? $x : $x + 0;      // a long number as it was typed
			};
			switch ($op) {
				case 'eq': $parts[] = "$e = ?"; $params[] = $val($v); break;
				case 'neq': $parts[] = "($e <> ? OR $e IS NULL)"; $params[] = $val($v); break;
				case 'lt': $parts[] = "$e < ?"; $params[] = $val($v); break;
				case 'le': $parts[] = "$e <= ?"; $params[] = $val($v); break;
				case 'gt': $parts[] = "$e > ?"; $params[] = $val($v); break;
				case 'ge': $parts[] = "$e >= ?"; $params[] = $val($v); break;
				case 'between': $parts[] = "$e BETWEEN ? AND ?"; $params[] = $val($v); $params[] = $val($v2); break;
				case 'contains': $parts[] = "$e LIKE ?"; $params[] = '%' . $db->likeRaw($v) . '%'; break;
				case 'ncontains': $parts[] = "($e NOT LIKE ? OR $e IS NULL)"; $params[] = '%' . $db->likeRaw($v) . '%'; break;
				case 'starts': $parts[] = "$e LIKE ?"; $params[] = $db->likeRaw($v) . '%'; break;
				case 'ends': $parts[] = "$e LIKE ?"; $params[] = '%' . $db->likeRaw($v); break;
				case 'in':
					$list = array_values(array_filter(array_map('trim', explode(',', $v)), static fn($x) => $x !== ''));
					if (!$list) break;
					$parts[] = "$e IN (" . implode(', ', array_fill(0, count($list), '?')) . ')';
					foreach ($list as $x) $params[] = $val($x);
					break;
				case 'empty': $parts[] = $kind === 'text' ? "($e IS NULL OR $e = '')" : "$e IS NULL"; break;
				case 'nempty': $parts[] = $kind === 'text' ? "($e IS NOT NULL AND $e <> '')" : "$e IS NOT NULL"; break;
				case 'true': $parts[] = "$e = 1"; break;
				case 'false': $parts[] = "($e = 0 OR $e IS NULL)"; break;
			}
		}
		return [$parts ? '(' . implode($w['m'] === 'any' ? ' OR ' : ' AND ', $parts) . ')' : '', $params];
	}

	/**
	 * Runs a dataset's query and hands every row (typed values) to $row; returns the column list of the result.
	 * @param callable(array<int, mixed>, array): void|null $row  called with (values, columns); null = the first rows only (preview, $limit)
	 * $exact: 'csv' / 'xlsx' = the values of a file made for re-import (exact()).
	 * @return array{cols: list<array{col: string, head: string, fmt: string, kind: string}>, rows: int, sample: array}
	 */
	public static function fetch(array $d, array $values, ?callable $row, int $limit = 0, string $exact = ''): array
	{
		[$sql, $params, $tableCols] = self::query($d, $values);
		$db = nu_db();
		return $db->readOnly(static function (NuDB $db) use ($sql, $params, $tableCols, $d, $row, $limit, $exact): array {
			$pdo = $db->pdo();
			$buffered = null;
			if ($db->type === 'mysql') { try { $buffered = $pdo->getAttribute(nu_pdo_mysql_buffered()); $pdo->setAttribute(nu_pdo_mysql_buffered(), false); } catch (Throwable) { $buffered = null; } }
			$st = null;
			try {
				$st = $db->run($sql, $params);
				$cols = $tableCols;
				if ($cols === null) {                                   // query: columns from the result, picked / renamed by the dataset
					$meta = [];
					for ($i = 0; $i < $st->columnCount(); $i++) { $m = $st->getColumnMeta($i) ?: []; $meta[] = ['name' => (string)($m['name'] ?? ('c' . $i)), 'kind' => self::kindOfMeta($m),
						'approx' => (bool)preg_match('/float|double|real/i', implode(' ', array_filter(array_intersect_key($m, ['sqlsrv:decl_type' => 1, 'native_type' => 1]), 'is_string')))]; }
					$byName = [];
					foreach ($meta as $i => $m) $byName[$m['name']] = $i;
					$gone = array_diff(array_column($d['columns'], 'col'), array_map('strval', array_keys($byName)));
					if ($gone) throw new RuntimeException(t('dxp_err_gone', implode(', ', $gone)));
					$pick = [];
					foreach ($d['columns'] as $c) $pick[] = ['col' => $c['col'], 'head' => $c['head'] !== '' ? $c['head'] : $c['col'],
						'fmt' => $c['fmt'], 'kind' => $meta[$byName[$c['col']]]['kind'], 'approx' => $meta[$byName[$c['col']]]['approx'], 'i' => $byName[$c['col']]];
					if (!$pick) foreach ($meta as $i => $m) $pick[] = ['col' => $m['name'], 'head' => $m['name'], 'fmt' => '', 'kind' => $m['kind'], 'approx' => $m['approx'], 'i' => $i];
					$cols = $pick;
				} else {
					foreach ($cols as $i => &$c) $c['i'] = $i;
					unset($c);
				}
				$kinds = array_column($cols, 'kind');
				$idx = array_column($cols, 'i');
				$n = 0;
				$sample = [];
				while (($r = $st->fetch(PDO::FETCH_NUM)) !== false) {
					$n++;
					$vals = [];
					foreach ($idx as $k => $i) $vals[] = $exact !== '' ? self::exact($r[$i] ?? null, $cols[$k], $exact) : self::typed($r[$i] ?? null, $kinds[$k], !empty($cols[$k]['approx']));
					if ($row) $row($vals, $cols);
					if ($limit > 0) { $sample[] = $vals; if ($n >= $limit) break; }
				}
				$st->closeCursor();
				foreach ($cols as &$c) unset($c['i']);
				unset($c);
				return ['cols' => $cols, 'rows' => $n, 'sample' => $sample];
			} finally {
				if ($st) { try { $st->closeCursor(); } catch (Throwable $ig) { nu_ignored($ig); } }   // an open unbuffered cursor would block the ROLLBACK of readOnly()
				if ($buffered !== null) { try { $pdo->setAttribute(nu_pdo_mysql_buffered(), $buffered); } catch (Throwable $ig) { nu_ignored($ig); } }
			}
		}, self::QUERY_SECONDS);
	}

	/**
	 * A value for a file that is imported again (NuImport::convert with 'profile'): null = no value, \E = an empty text, a leading ' in front
	 * of what Excel would run or what begins with one itself, numbers and dates in full. Decimals / times beyond Excel's 15 digits are texts.
	 */
	private static function exact(mixed $v, array $c, string $format): mixed
	{
		if ($v === null) return null;
		if ($c['kind'] === 'text') {
			$s = (string)$v;
			if ($s === '') return $c['nullable'] ? '\E' : null;
			if (preg_match('/^\\\\+E$/', $s)) return '\\' . $s;
			if ($s[0] === "'" || ($format === 'csv' && strpbrk(ltrim($s, " \t\r\n\x0B\x00")[0] ?? '', '=+-@') !== false)) $s = "'" . $s;
			if ($format === 'xlsx' && strlen($s) > NuXlsx::MAX_TEXT && mb_strlen($s) > NuXlsx::MAX_TEXT) throw new RuntimeException(t('dxp_err_long', $c['col'], NuXlsx::MAX_TEXT));
			return $s;
		}
		if ($c['kind'] === 'decimal' && ($c['approx'] || is_float($v))) {
			$x = (float)$v;
			$s = (string)json_encode($x, JSON_PRESERVE_ZERO_FRACTION);                    // the shortest text that is this number again
			return (float)NuXlsx::plainNumber($x) === $x ? $x : $s;
		}
		$t = self::typed($v, $c['kind']);
		if ($t === null && (string)$v !== '') return (string)$v;                          // 0000-00-00: said at the import, not lost
		return $t instanceof DateTimeInterface && $t->format('u') !== '000000' ? $t->format('Y-m-d H:i:s.u') : $t;
	}

	/**
	 * A database value as a typed PHP value: int / float / bool / DateTimeImmutable / string / null. A number that would not be the same with the
	 * 15 digits of Excel stays a text; $approx: a column of floating numbers, rounded to them anyway.
	 */
	public static function typed(mixed $v, string $kind, bool $approx = false): mixed
	{
		if ($v === null) return null;
		if (is_bool($v)) return $v;
		$s = is_string($v) ? $v : (string)$v;
		switch ($kind) {
			case 'bool':
				if ($s === '' ) return null;
				return in_array(strtolower($s), ['1', 'true', 'yes', 'y', 't'], true) ? true : (in_array(strtolower($s), ['0', 'false', 'no', 'n', 'f'], true) ? false : $s);
			case 'int':
				if (preg_match('/^-?\d{1,15}$/', $s)) return (int)$s;
				return $s;                                         // longer: text (Excel's 15 digits)
			case 'decimal':
				if (is_int($v) || is_float($v)) return $v;
				if ($approx && is_numeric($s)) return (float)$s;
				if (preg_match('/^-?\d{1,15}$/', $s)) return (int)$s;
				if (preg_match('/^(-?)0*(\d*)\.(\d+)$/', $s, $m)) {
					$dec = rtrim($m[3], '0');
					$n = ($m[2] !== '' ? $m[2] : '0') . ($dec !== '' ? '.' . $dec : '');
					if ($n === '0') return 0;
					return NuXlsx::plainNumber((float)$n) === $n ? (float)($m[1] . $n) : $m[1] . $n;
				}
				return is_numeric($s) && stripos($s, 'e') !== false ? (float)$s : $s;
			case 'date':
			case 'datetime':
				if ($s === '' || str_starts_with($s, '0000-00-00')) return null;
				try {
					$d = new DateTimeImmutable($s);
					if ($kind === 'date') $d = $d->setTime(0, 0, 0);
					return $d;
				} catch (Throwable) {
					return $s;
				}
			case 'time':
				return $s;
			default:
				return $s;
		}
	}

	// ================================================================= running

	/** The file name of a run ('' → <code>_<date>.<ext>; placeholders {code} {name} {date} {time}). */
	public static function fileName(array $e, string $ext): string
	{
		$n = $e['filename'] !== '' ? $e['filename'] : '{code}_{date}';
		$n = strtr($n, ['{code}' => $e['code'], '{name}' => $e['name'], '{date}' => date('Y-m-d'), '{time}' => date('His'), '{datetime}' => date('Y-m-d_His')]);
		$n = trim((string)preg_replace('/[\x00-\x1F\x7F\\\\\/:*?"<>|]+/u', '_', mb_scrub($n, 'UTF-8')), ' ._');
		$n = (string)preg_replace('/\.(xlsx|csv|zip)$/i', '', $n);
		return mb_substr($n !== '' ? $n : 'export', 0, 120) . '.' . $ext;
	}

	/** Default number format of a kind for Excel ('' = General). */
	private static function xlsxFormat(array $c): string
	{
		if ($c['fmt'] !== '') return $c['fmt'] === 'text' ? '@' : $c['fmt'];
		return match ($c['kind']) { 'date' => 'yyyy-mm-dd', 'datetime' => 'yyyy-mm-dd hh:mm', 'text' => '@', default => '' };
	}

	/**
	 * Runs an export: builds the file in a temp folder and returns [path, download name, mime, stats]. The caller sends or stores it and
	 * unlinks it. Stats: datasets [{name, rows}], ms.
	 * @param array<string, string> $values parameters
	 * cut: texts longer than an Excel cell takes, shortened.
	 * @return array{path: string, cut: int, name: string, mime: string, datasets: list<array{name: string, rows: int}>, ms: int}
	 */
	public static function build(array $e, array $values = []): array
	{
		$t0 = microtime(true);
		nu_time_limit(0);
		$stats = [];
		$o = $e['options']['csv'];
		$tmp = tempnam(sys_get_temp_dir(), 'nudxp');
		$files = [];
		$cut = 0;
		if ($tmp === false) throw new RuntimeException('no temporary file');
		try {
			if ($e['format'] === 'xlsx') {
				$w = new NuXlsxStream($e['name']);
				foreach ($e['datasets'] as $i => $d) {
					$name = $d['name'] !== '' ? $d['name'] : ($d['source'] === 'table' ? $d['table'] : t('dxp_dataset') . ' ' . ($i + 1));
					$started = false;
					$again = self::again($d);
					$w->exact($again);
					$open = static fn(array $cols) => $w->sheet($name, [...array_column($cols, 'head'), ...($again ? [NuImport::PROFILE] : [])], array_map([self::class, 'xlsxFormat'], $cols));
					$res = self::fetch($d, $values, static function (array $vals, array $cols) use (&$started, $w, $open) {
						if (!$started) { $open($cols); $started = true; }
						$w->row($vals);
					}, 0, $again ? 'xlsx' : '');
					if (!$started) $open($res['cols']);
					$stats[] = ['name' => $name, 'rows' => $res['rows']];
				}
				$w->save($tmp);
				$cut = $w->cut;
				$mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
				$ext = 'xlsx';
			} elseif (count($e['datasets']) > 1) {                      // several CSV files → ZIP
				if (!class_exists('ZipArchive')) throw new RuntimeException('ZipArchive missing');
				$zip = new ZipArchive();
				if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('cannot create the zip');
				$used = [];
				foreach ($e['datasets'] as $i => $d) {
					$name = $d['name'] !== '' ? $d['name'] : ($d['source'] === 'table' ? $d['table'] : t('dxp_dataset') . ' ' . ($i + 1));
					$f = tempnam(sys_get_temp_dir(), 'nudxc');
					if ($f === false) throw new RuntimeException('no temporary file');
					$files[] = $f;
					$rows = self::writeCsv($d, $values, $o, $f);
					$entry = trim((string)preg_replace('/[\x00-\x1F\x7F\\\\\/:*?"<>|]+/u', '_', $name), ' ._') ?: ('dataset' . ($i + 1));
					$base = $entry;
					for ($n = 2; isset($used[mb_strtolower($entry)]); $n++) $entry = $base . ' (' . $n . ')';      // the second "orders" does not replace the first
					$used[mb_strtolower($entry)] = true;
					if (!$zip->addFile($f, $entry . '.csv')) throw new RuntimeException('cannot add a file to the zip');
					$stats[] = ['name' => $name, 'rows' => $rows];
				}
				if (!$zip->close()) throw new RuntimeException('cannot write the zip (disk full?)');
				$mime = 'application/zip';
				$ext = 'zip';
			} else {
				$d = $e['datasets'][0];
				$rows = self::writeCsv($d, $values, $o, $tmp);
				$stats[] = ['name' => $d['name'] !== '' ? $d['name'] : $d['table'], 'rows' => $rows];
				$mime = 'text/csv; charset=utf-8';
				$ext = 'csv';
			}
		} catch (Throwable $x) {
			@unlink($tmp);
			throw $x;
		} finally {
			foreach ($files as $f) @unlink($f);
		}
		return ['path' => $tmp, 'cut' => $cut, 'name' => self::fileName($e, $ext), 'mime' => $mime, 'datasets' => $stats, 'ms' => (int)round((microtime(true) - $t0) * 1000)];
	}

	/** Is the dataset made for re-import? Only a table can be: a query has no record to write back to. */
	private static function again(array $d): bool
	{
		return $d['reimport'] && $d['source'] === 'table';
	}

	/** Writes one dataset as CSV into $file; returns the row count. */
	private static function writeCsv(array $d, array $values, array $o, string $file): int
	{
		$fh = fopen($file, 'w');
		if ($fh === false) throw new RuntimeException('cannot write ' . $file);
		$again = self::again($d);
		if ($again) $o = ['head' => true, 'null' => '', 'date' => 'Y-m-d', 'datetime' => 'Y-m-d H:i:s', 'decimal' => '.', 'protect' => false, 'bool' => '1/0'] + $o;      // how Data import reads it
		$sep = self::CSV_SEPS[$o['sep']];
		$eol = $o['eol'] === 'lf' ? "\n" : "\r\n";
		if ($o['bom']) fwrite($fh, "\xEF\xBB\xBF");
		$started = false;
		$text = static function (mixed $v, array $c) use ($o): string {
			if ($v === null) return $o['null'];
			if (is_bool($v)) return match ($o['bool']) { 'true/false' => $v ? 'true' : 'false', 'yes/no' => $v ? 'yes' : 'no', default => $v ? '1' : '0' };
			if ($v instanceof DateTimeInterface) return $v->format($c['kind'] === 'date' ? $o['date'] : $o['datetime']);
			if (is_int($v)) return (string)$v;
			$s = is_float($v) ? NuXlsx::plainNumber($v) : (string)$v;
			if (is_float($v) || ($c['kind'] === 'decimal' && is_numeric($s))) return $o['decimal'] === ',' ? str_replace('.', ',', $s) : $s;
			if ($o['protect'] && $s !== '' && strpbrk(ltrim($s, " \t\r\n\x0B\x00")[0] ?? '', '=+-@') !== false && !is_numeric(trim($s))) $s = "'" . $s;   // no formulas in Excel
			return $s;
		};
		$put = static function (array $line) use ($fh, $sep, $eol): void {
			if (fputcsv($fh, $line, $sep, '"', '', $eol) === false) throw new RuntimeException('cannot write the file (disk full?)');
		};
		$head = static function (array $cols) use ($put, $o, $again): void { if ($o['head']) $put([...array_column($cols, 'head'), ...($again ? [NuImport::PROFILE] : [])]); };
		try {
			$res = self::fetch($d, $values, static function (array $vals, array $cols) use (&$started, $put, $head, $text, $again) {
				if (!$started) { $head($cols); $started = true; }
				$line = [];
				foreach ($vals as $k => $v) $line[] = $text($v, $cols[$k]);
				if ($again) $line[] = '';
				$put($line);
			}, 0, $again ? 'csv' : '');
			if (!$started) $head($res['cols']);
		} finally {
			$ok = fclose($fh);
		}
		if (!$ok) throw new RuntimeException('cannot write the file (disk full?)');
		return $res['rows'];
	}

	/** A preview of a dataset: columns + the first rows as display text. */
	public static function preview(array $d, array $values = [], int $limit = self::PREVIEW_ROWS): array
	{
		$res = self::fetch($d, $values, null, $limit, self::again($d) ? 'csv' : '');
		$rows = [];
		foreach ($res['sample'] as $r) {
			$line = [];
			foreach ($r as $k => $v) {
				$c = $res['cols'][$k];
				$line[] = $v === null ? null : ($v instanceof DateTimeInterface ? $v->format($c['kind'] === 'date' ? 'Y-m-d' : 'Y-m-d H:i:s') : (is_bool($v) ? ($v ? 'true' : 'false') : (is_float($v) ? NuXlsx::plainNumber($v) : mb_strimwidth((string)$v, 0, 200, '…'))));
			}
			$rows[] = $line;
		}
		return ['cols' => $res['cols'], 'rows' => $rows];
	}

	/** Row count of a dataset (COUNT(*) around the query). */
	public static function count(array $d, array $values = []): ?int
	{
		[$sql, $params] = self::query($d, $values);
		try {
			if ($d['source'] === 'table') $sql = (string)preg_replace('/\s+ORDER BY\s[^)]*$/i', '', $sql);   // SQL Server: no ORDER BY inside a derived table
			return (int)nu_db()->readOnly(static fn(NuDB $db) => $db->value('SELECT COUNT(*) FROM (' . $sql . ') nuX', $params), 60);
		} catch (Throwable) {
			return null;
		}
	}

	/** Runs, logs and counts; returns build()'s result. */
	public static function run(array $e, array $values = [], string $via = 'page'): array
	{
		$r = self::build($e, $values);
		try {
			nu_db()->run('UPDATE ' . self::T . ' SET runs = runs + 1, last_run_at = ? WHERE ' . self::T . '_id = ?', [date('Y-m-d H:i:s'), $e['id']]);
		} catch (Throwable) {
			// counting is not essential
		}
		NuLog::write('export_run', self::T, $e['id'], ['code' => $e['code'], 'format' => $e['format'], 'via' => $via, 'datasets' => $r['datasets'], 'ms' => $r['ms'], 'cut' => $r['cut'],
			'params' => array_keys($values)]);
		return $r;
	}

	/** Sends a built file as a download and ends the request. */
	public static function sendFile(string $path, string $name, string $mime): never
	{
		if (function_exists('session_write_close')) session_write_close();
		while (ob_get_level()) ob_end_clean();
		$ascii = (string)preg_replace('/[^A-Za-z0-9_. -]+/', '_', (string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name));
		header('Content-Type: ' . $mime);
		header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
		header('Content-Length: ' . filesize($path));
		header('Cache-Control: no-store');
		header('X-Content-Type-Options: nosniff');
		readfile($path);
		@unlink($path);                                             // exit skips finally blocks: the temp file goes here
		exit;
	}
}
