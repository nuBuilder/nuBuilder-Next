<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * SQL dump of this database into a gzip file – used by the backups of the update page (core/nuupdate.php).
 * The SQL is written by the app cloner's export (core/nuappcloner.php: tables, views in dependency order, data in batches, binary
 * data as hex, functions / procedures / triggers / events without DEFINER, no sessions and one-time tokens), so both stay the same.
 * MySQL / MariaDB and SQL Server (the SQL file then uses GO between batches). The file ends with a marker line; complete() checks it, so a dump that was cut off is never taken for a
 * full one.
 * Restore (MySQL / MariaDB): restoreCheck() / restore() put the database part of a backup back – the file is read line by line
 * (NuSqlImport), the tables of the dump's scope are dropped first, nuBuilder Next's database steps run afterwards.
 */
final class NuSqlDump
{
	public const MARKER = '-- nuBuilder Next SQL dump completed';
	/** Rows left out with "without logs" (the tables are created, empty). */
	public const LOG_TABLES = ['zzzzsys_debug', 'zzzzsys_email_log', 'zzzzsys_nunext_log', 'zzzzsys_nunext_form_history'];
	// 'nubuilder': every zzzzsys_* table – nuBuilder Forte's and nuBuilder Next's, all an update can change; 'nunext' only
	// nuBuilder Next's own tables (no longer offered, older backups have it)
	public const SCOPES = ['none', 'nubuilder', 'nunext', 'all'];

	public static function available(): bool
	{
		try { return in_array(nu_db()->type, ['mysql', 'sqlsrv', 'sqlite'], true); } catch (Throwable) { return false; }
	}

	/** Tables (MySQL / SQL Server: also views and sequences – the restore drops them with the tables) of a scope ('nubuilder': all zzzzsys_* tables; 'nunext': nuBuilder Next's own zzzzsys_nunext_* tables; 'all': null = everything). */
	public static function tables(string $scope): ?array
	{
		if ($scope === 'all') return null;
		$prefix = $scope === 'nubuilder' ? 'zzzzsys_' : 'zzzzsys_nunext_';
		$out = [];
		if (nu_db()->type === 'sqlite') {
			foreach (NuSqlite::tables(nu_db()) as $t) if (str_starts_with(strtolower($t), $prefix)) $out[] = $t;
			return $out;
		}
		foreach (NuAppCloner::objects(nu_db()) as $o) if (str_starts_with(strtolower($o['name']), $prefix)) $out[] = $o['name'];
		return $out;
	}

	/** Size of the data (bytes, from information_schema – an estimate; the SQL text is usually larger, gzip much smaller). */
	public static function estimate(string $scope, bool $withoutLogs): int
	{
		if (!self::available() || $scope === 'none') return 0;
		if (nu_db()->type === 'sqlite') return (int)@filesize((string)nu_cfg('nuConfigDBName'));    // the whole file: an upper bound
		$sum = 0;
		$only = self::tables($scope);
		$only = $only === null ? null : array_flip($only);
		$skip = $withoutLogs ? array_flip(array_merge(self::LOG_TABLES, NuAppCloner::SESSION_TABLES)) : array_flip(NuAppCloner::SESSION_TABLES);
		$sql = nu_db()->type === 'sqlsrv'
			? "SELECT o.name n, SUM(a.total_pages) * 8192 b FROM sys.objects o JOIN sys.partitions p ON p.object_id = o.object_id
				JOIN sys.allocation_units a ON a.container_id = p.partition_id WHERE o.type = 'U' AND o.schema_id = SCHEMA_ID() GROUP BY o.name"
			: "SELECT TABLE_NAME n, COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0) b FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'";
		foreach (nu_db()->all($sql) as $r) {
			$n = (string)$r['n'];
			if (str_starts_with($n, '___nu') || ($only !== null && !isset($only[$n])) || isset($skip[$n])) continue;
			$sum += (int)$r['b'];
		}
		return $sum;
	}

	/**
	 * Writes the dump to $file (gzip). @return array{complete: bool, bytes: int, tables: int, views: int, rows: int, routines: int, error: string}
	 * An error does not throw: the result says incomplete, with the message.
	 */
	public static function write(string $file, string $scope, bool $withoutLogs, array $opt = []): array
	{
		$res = ['scope' => $scope, 'without_logs' => $withoutLogs, 'complete' => false, 'bytes' => 0, 'tables' => 0, 'views' => 0, 'rows' => 0, 'routines' => 0, 'error' => ''];
		$gz = gzopen($file, 'wb6');
		if ($gz === false) { $res['error'] = 'gzopen'; return $res; }
		$all = $scope === 'all';
		$parts = $all ? array_keys(NuAppCloner::PARTS) : ['sys_struct', 'sys_rows', 'app_rows', 'triggers'];   // triggers of these tables go with DROP TABLE
		if (nu_db()->type === 'sqlite') return self::writeSqlite($gz, $file, $scope, $withoutLogs, $res + ['opt' => $opt]);
		try {
			$c = new NuAppCloner(nu_db(), ['export' => true, 'parts' => $parts, 'tables' => self::tables($scope), 'insert' => 'INSERT',
				'skip_rows' => $withoutLogs ? self::LOG_TABLES : [], 'title' => 'nuBuilder Next backup' . ($all ? '' : ($scope === 'nubuilder' ? ' (nuBuilder tables zzzzsys_*)' : ' (nuBuilder Next tables)'))]);
			$r = $c->run(static function () {}, static function (string $sql) use ($gz) { gzwrite($gz, $sql); });
			$st = $r['stats'];
			$res = ['tables' => (int)$st['tables'], 'views' => (int)$st['views'], 'rows' => (int)$st['rows'],
				'routines' => (int)$st['functions'] + (int)$st['procedures'] + (int)$st['triggers'] + (int)$st['events'],
				'missing' => (array)($r['missing'] ?? []), 'loose' => (array)($r['loose'] ?? []), 'max_statement' => (int)($r['max_statement'] ?? 0),   // not in the dump; compared with max_allowed_packet
				'counts' => (array)($r['counts'] ?? [])] + $res;   // rows per table: compared after a restore
			gzwrite($gz, "\n" . self::MARKER . ' ' . date('Y-m-d H:i:s') . "\n");
		} catch (Throwable $e) {
			$res['error'] = $e->getMessage();
			gzwrite($gz, "\n-- ERROR: " . str_replace("\n", ' ', $e->getMessage()) . "\n");
		} finally {
			gzclose($gz);
		}
		return self::finished($file, $res);
	}

	/** The result of a written dump: its size and whether it is complete (no error and the end marker there). */
	private static function finished(string $file, array $res): array
	{
		$res['bytes'] = (int)@filesize($file);
		$res['complete'] = $res['error'] === '' && self::complete($file);
		return $res;
	}

	/** True when the gzip file (path or stream) ends with the marker line – the dump ran to its end. */
	public static function complete(string $file): bool
	{
		$gz = @gzopen($file, 'rb');
		if ($gz === false) return false;
		$tail = '';
		while (!gzeof($gz)) {
			$chunk = gzread($gz, 1 << 20);
			if ($chunk === false) { gzclose($gz); return false; }
			$tail = substr($tail . $chunk, -256);
		}
		gzclose($gz);
		return str_contains($tail, self::MARKER);
	}

	// ------------------------------------------------------------------ restore

	/** The database part can be restored here: MySQL / MariaDB (SQL Server: TODO.md – its dump uses GO batches, not tried on a server). */
	public static function canRestore(): bool
	{
		try { return in_array(nu_db()->type, ['mysql', 'sqlite'], true); } catch (Throwable) { return false; }
	}

	/** Is a table / view part of a scope? */
	private static function inScope(string $name, string $scope): bool
	{
		return $scope === 'all' || str_starts_with(strtolower($name), $scope === 'nubuilder' ? 'zzzzsys_' : 'zzzzsys_nunext_');
	}

	/**
	 * Objects of a SQLite file: [type, name, table, sql, kind] – kind '' = ordinary, 'virtual' (FTS, R-Tree …), 'shadow' (the tables such a
	 * module keeps itself: they come and go with it). Tables first, then virtual ones, their shadows, indexes, views, triggers.
	 * @return list<array{type: string, name: string, tbl: string, sql: string, kind: string}>
	 */
	private static function sqliteObjects(PDO $pdo, string $schema, string $scope): array
	{
		$rows = $pdo->query("SELECT type, name, tbl_name AS tbl, sql FROM $schema.sqlite_master WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite!_%' ESCAPE '!'")->fetchAll(PDO::FETCH_ASSOC);
		$virtual = [];
		foreach ($rows as $r) if ($r['type'] === 'table' && preg_match('/^\s*CREATE\s+VIRTUAL\s/i', (string)$r['sql'])) $virtual[(string)$r['name']] = preg_match('/\bUSING\s+(\w+)/i', (string)$r['sql'], $m) ? strtolower($m[1]) : '';
		$suffixes = ['fts5' => 'data|idx|content|docsize|config', 'fts4' => 'content|segments|segdir|docsize|stat', 'fts3' => 'content|segments|segdir', 'rtree' => 'node|rowid|parent', 'geopoly' => 'node|rowid|parent'];
		$out = [];
		foreach ($rows as $r) {
			if (!self::inScope((string)$r['tbl'], $scope)) continue;
			$kind = isset($virtual[$r['name']]) && $r['type'] === 'table' ? 'virtual' : '';
			foreach ($kind === '' ? $virtual : [] as $v => $module) {
				if (isset($suffixes[$module]) && preg_match('/^' . preg_quote($v, '/') . '_(' . $suffixes[$module] . ')$/i', (string)$r['tbl'])) $kind = 'shadow';
			}
			$out[] = ['type' => (string)$r['type'], 'name' => (string)$r['name'], 'tbl' => (string)$r['tbl'], 'sql' => (string)$r['sql'], 'kind' => $kind];
		}
		$rank = static fn(array $o): int => $o['type'] === 'table' ? ['' => 0, 'virtual' => 1, 'shadow' => 2][$o['kind']] : ['index' => 3, 'view' => 4, 'trigger' => 5][$o['type']];
		usort($out, static fn($a, $b) => [$rank($a), $a['name']] <=> [$rank($b), $b['name']]);
		return $out;
	}

	/** Columns a row is written with: not the generated ones. @return list<string> */
	private static function sqliteColumns(PDO $pdo, string $schema, string $table): array
	{
		$all = $pdo->query("PRAGMA $schema.table_xinfo(\"" . str_replace('"', '""', $table) . '")')->fetchAll(PDO::FETCH_ASSOC);
		return array_map('strval', array_column(array_filter($all, static fn($c) => (int)$c['hidden'] === 0), 'name'));
	}

	/**
	 * SQLite: tables, indexes, views and triggers in SQLite's own words (blocks DELIMITER $nunext_sqlite$, NuSqlite::RAW), the rows as INSERT
	 * with MySQL's literals; read back by NuInstall::checkDump and NuSqlImport. $opt mysql: a dump for a MySQL / MariaDB target – CREATE
	 * TABLE as MySQL writes it (NuSqlite::mysqlCreate); what MySQL cannot take over is named in 'missing'. $opt sessions: with the session rows.
	 */
	private static function writeSqlite($gz, string $file, string $scope, bool $withoutLogs, array $res): array
	{
		$db = nu_db();
		$pdo = $db->pdo();
		$opt = (array)($res['opt'] ?? []);
		unset($res['opt']);
		$forMysql = !empty($opt['mysql']);
		$skipRows = array_flip(array_map('strtolower', array_merge(empty($opt['sessions']) ? NuAppCloner::SESSION_TABLES : [], $withoutLogs ? self::LOG_TABLES : [])));
		$q = static fn(string $n) => '`' . str_replace('`', '``', $n) . '`';
		$dq = static fn(string $n) => '"' . str_replace('"', '""', $n) . '"';
		$lit = static function ($v, bool $blob) use ($forMysql): string {
			if ($v === null) return 'NULL';
			if (is_int($v)) return (string)$v;
			if (is_float($v)) return is_infinite($v) ? ($forMysql ? 'NULL' : ($v > 0 ? '9e999' : '-9e999')) : (preg_match('/[.E]/', $s = NuDB::floatText($v)) ? $s : $s . '.0');   // 1.0 stays a REAL
			$v = (string)$v;
			if ($blob || !mb_check_encoding($v, 'UTF-8')) return $v === '' ? "_binary''" : '0x' . bin2hex($v);
			if (str_contains($v, "\0")) return 'CAST(0x' . bin2hex($v) . ' AS CHAR)';
			return "'" . strtr($v, ['\\' => '\\\\', "'" => "\\'", "\n" => '\\n', "\r" => '\\r', "\x1A" => '\\Z']) . "'";
		};
		$raw = static function (string $sql) use ($gz): void {
			gzwrite($gz, "\nDELIMITER " . NuSqlImport::RAW_DELIMITER . "\n" . $sql . "\n" . NuSqlImport::RAW_DELIMITER . "\nDELIMITER ;\n");
		};
		$counts = []; $missing = [];
		try {
			gzwrite($gz, '-- nuBuilder Next backup – SQLite ' . (string)$db->value('SELECT sqlite_version()') . ' · ' . date('Y-m-d H:i:s') . "\n");
			if ($forMysql) gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
			$pdo->exec('BEGIN');                                     // one snapshot of the whole file (WAL: writers go on)
			try {
				$objects = self::sqliteObjects($pdo, 'main', $scope);
				foreach ($objects as $o) {
					if ($o['type'] !== 'table' || $o['kind'] === 'shadow') continue;
					$n = $o['name'];
					if ($o['kind'] === 'virtual') { $missing[] = 'VIRTUAL TABLE ' . $n; continue; }       // in the copy of the database file
					gzwrite($gz, "\nDROP TABLE IF EXISTS " . $q($n) . ";\n");
					if ($forMysql) gzwrite($gz, NuSqlite::mysqlCreate($db, $n) . " DEFAULT CHARSET=utf8mb4;\n"); else $raw($o['sql']);
					$res['tables']++;
					$cols = self::sqliteColumns($pdo, 'main', $n);
					if ($forMysql) self::lostInMysql($pdo, $o, $missing);
					if (isset($skipRows[strtolower($n)])) continue;
					// which values are BLOBs is not visible in PHP: asked for the columns that have any
					$has = $pdo->query('SELECT ' . implode(', ', array_map(static fn($c) => 'MAX(typeof(' . $dq($c) . ") = 'blob')", $cols)) . ' FROM ' . $dq($n))->fetch(PDO::FETCH_NUM);
					$blobs = array_keys(array_filter($has ?: []));
					$st = $pdo->query('SELECT ' . implode(', ', array_map($dq, $cols)) . implode('', array_map(static fn($i) => ', typeof(' . $dq($cols[$i]) . ')', $blobs)) . ' FROM ' . $dq($n));
					$rows = 0; $batch = []; $bytes = 0; $w = count($cols);
					$head = 'INSERT INTO ' . $q($n) . ' (' . implode(', ', array_map($q, $cols)) . ") VALUES\n";
					while (($row = $st->fetch(PDO::FETCH_NUM)) !== false) {
						$isBlob = [];
						foreach ($blobs as $k => $i) if ($row[$w + $k] === 'blob') $isBlob[$i] = true;
						$v = [];
						for ($i = 0; $i < $w; $i++) {
							if ($forMysql && is_float($row[$i]) && is_infinite($row[$i])) $missing['INF ' . $n . $cols[$i]] = 'INFINITY ' . $n . '.' . $cols[$i];   // MySQL has no such number
							$v[] = $lit($row[$i], isset($isBlob[$i]));
						}
						$line = '(' . implode(', ', $v) . ')';
						$batch[] = $line; $bytes += strlen($line);
						$rows++;
						if (count($batch) >= 200 || $bytes > 1048576) { gzwrite($gz, $head . implode(",\n", $batch) . ";\n"); $batch = []; $bytes = 0; }
					}
					if ($batch) gzwrite($gz, $head . implode(",\n", $batch) . ";\n");
					$counts[$n] = $rows;
					$res['rows'] += $rows;
				}
				if (!$forMysql && $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'sqlite_sequence'")->fetchColumn()) {   // the last AUTOINCREMENT numbers
					foreach ($pdo->query('SELECT name, seq FROM sqlite_sequence')->fetchAll(PDO::FETCH_NUM) as [$n, $seq]) {
						if (!self::inScope((string)$n, $scope)) continue;
						$raw('DELETE FROM sqlite_sequence WHERE name = ' . $pdo->quote((string)$n));
						$raw('INSERT INTO sqlite_sequence (name, seq) VALUES (' . $pdo->quote((string)$n) . ', ' . (int)$seq . ')');
					}
				}
				foreach ($objects as $o) {
					if ($o['type'] === 'table' || $o['kind'] === 'shadow') continue;
					if ($o['type'] === 'trigger') $res['routines']++;
					if ($o['type'] === 'view') $res['views']++;
					if (!$forMysql) {
						if ($o['type'] === 'view') gzwrite($gz, "\nDROP VIEW IF EXISTS " . $q($o['name']) . ";\n");
						$raw($o['sql']);
					} elseif ($o['type'] === 'view') {
						$body = NuSqlite::backticks((string)preg_replace('/^CREATE\s+VIEW\s+("(?:[^"]|"")*"|`[^`]*`|\S+)\s*/i', '', $o['sql']));
						gzwrite($gz, "\nDROP VIEW IF EXISTS " . $q($o['name']) . ";\nCREATE VIEW " . $q($o['name']) . ' ' . $body . ";\n");
					} elseif ($o['type'] === 'trigger') { $missing[] = 'TRIGGER ' . $o['name']; $res['routines']--; }
				}
			} finally {
				$pdo->exec('COMMIT');
			}
			$res['counts'] = $counts;
			$res['missing'] = array_values($missing);
			gzwrite($gz, "\n" . self::MARKER . ' ' . date('Y-m-d H:i:s') . "\n");
		} catch (Throwable $e) {
			$res['error'] = $e->getMessage();
			gzwrite($gz, "\n-- ERROR: " . str_replace("\n", ' ', $e->getMessage()) . "\n");
		} finally {
			gzclose($gz);
		}
		return self::finished($file, $res);
	}

	/** What MySQL's CREATE TABLE of a SQLite table does not take over: named, so nobody finds out later. */
	private static function lostInMysql(PDO $pdo, array $o, array &$missing): void
	{
		$t = '"' . str_replace('"', '""', $o['name']) . '"';
		foreach ($pdo->query("PRAGMA table_xinfo($t)")->fetchAll(PDO::FETCH_ASSOC) as $c) if ((int)$c['hidden'] > 1) $missing[] = 'GENERATED COLUMN ' . $o['name'] . '.' . $c['name'];
		foreach (array_unique(array_column($pdo->query("PRAGMA foreign_key_list($t)")->fetchAll(PDO::FETCH_ASSOC), 'table')) as $r) $missing[] = 'FOREIGN KEY ' . $o['name'] . ' → ' . $r;
		if (preg_match('/\bCHECK\s*\(/i', (string)preg_replace("/'(?:[^']|'')*'/", "''", $o['sql']))) $missing[] = 'CHECK ' . $o['name'];
		foreach ($pdo->query("PRAGMA index_list($t)")->fetchAll(PDO::FETCH_ASSOC) as $ix) {
			if ($ix['origin'] !== 'c') continue;
			$cols = array_column($pdo->query('PRAGMA index_info("' . str_replace('"', '""', (string)$ix['name']) . '")')->fetchAll(PDO::FETCH_ASSOC), 'name');
			if ((int)$ix['partial'] || in_array(null, $cols, true)) $missing[] = 'INDEX ' . $ix['name'];
		}
	}

	/**
	 * SQLite: a copy of the database file for a backup (VACUUM INTO: consistent while others work, everything exactly as it is). A smaller scope: the other
	 * tables are taken out of the copy. Rows a dump leaves out too (sessions, one-time tokens, with $withoutLogs the logs) are not in it either.
	 */
	public static function copyFile(string $path, string $scope, bool $withoutLogs = false): void
	{
		$db = nu_db();
		$db->exec('VACUUM INTO ' . $db->quote($path));
		// a plain connection, without our functions and collations: only whole tables are dropped or emptied, no index is compared
		$p = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
		$q = static fn(string $n) => '"' . str_replace('"', '""', $n) . '"';
		$p->exec('PRAGMA foreign_keys = OFF');
		$p->exec('PRAGMA secure_delete = ON');                       // emptied pages become zeros: they take no room in the zip
		$p->beginTransaction();
		$empty = array_flip(array_map('strtolower', array_merge(NuAppCloner::SESSION_TABLES, $withoutLogs ? self::LOG_TABLES : [])));
		foreach (array_reverse(self::sqliteObjects($p, 'main', 'all')) as $o) {
			if ($o['kind'] === 'shadow') continue;
			if (!self::inScope($o['tbl'], $scope)) {
				if ($o['type'] !== 'index') $p->exec('DROP ' . strtoupper($o['type']) . ' IF EXISTS ' . $q($o['name']));
			} elseif ($o['type'] === 'table' && isset($empty[strtolower($o['name'])])) {
				$trg = $p->query("SELECT name, sql FROM sqlite_master WHERE type = 'trigger' AND tbl_name = " . $p->quote($o['name']))->fetchAll(PDO::FETCH_NUM);
				foreach ($trg as [$tn]) $p->exec('DROP TRIGGER ' . $q((string)$tn));
				$p->exec('DELETE FROM ' . $q($o['name']));
				foreach ($trg as [, $ts]) $p->exec((string)$ts);
			}
		}
		$p->commit();
	}

	/** backup.json of a backup zip + whether it holds a complete dump. @return array{meta: array, sql: ?array} */
	private static function backupMeta(string $zip): array
	{
		$z = new ZipArchive();
		if ($z->open($zip) !== true) throw new RuntimeException(t('upd_err_backup_invalid'));
		$meta = json_decode((string)$z->getFromName('backup.json'), true) ?: [];
		$has = $z->locateName(NuUpdate::SQL_ENTRY) !== false;
		$z->close();
		$sql = is_array($meta['sql'] ?? null) ? $meta['sql'] : null;
		if (($meta['product'] ?? '') !== 'nuNext' || !$has || !$sql || !empty($sql['removed'])) throw new RuntimeException(t('rst_err_no_sql'));
		if (empty($sql['complete'])) throw new RuntimeException(t('rst_err_incomplete'));
		return ['meta' => $meta, 'sql' => $sql];
	}

	/** Copies the dump of a backup into a temporary .sql.gz next to the backups (the caller removes it). */
	public static function extract(string $zip): string
	{
		$z = new ZipArchive();
		if ($z->open($zip) !== true) throw new RuntimeException(t('upd_err_backup_invalid'));
		$in = $z->getStream(NuUpdate::SQL_ENTRY);
		if (!$in) { $z->close(); throw new RuntimeException(t('rst_err_no_sql')); }
		$tmp = NuUpdate::backupDir() . '/.restore-' . bin2hex(random_bytes(8)) . '.sql.gz';
		$out = @fopen($tmp, 'wb');
		if (!$out) { fclose($in); $z->close(); throw new RuntimeException(t('rst_err_temp')); }
		stream_copy_to_stream($in, $out);
		fclose($in); fclose($out);
		$z->close();
		@chmod($tmp, 0600);
		return $tmp;
	}

	/**
	 * SQLite: the database file of a backup (whole database) into a temporary file, checked with PRAGMA integrity_check; '' when the backup
	 * has none, the database is not SQLite or the copy is not sound (then the dump is used).
	 */
	public static function extractFile(string $zip, string $scope): string
	{
		if (nu_db()->type !== 'sqlite') return '';
		$z = new ZipArchive();
		if ($z->open($zip) !== true) return '';
		$in = $z->locateName(NuUpdate::DB_FILE_ENTRY) !== false ? $z->getStream(NuUpdate::DB_FILE_ENTRY) : false;
		if (!$in) { $z->close(); return ''; }
		$tmp = NuUpdate::backupDir() . '/.restore-' . bin2hex(random_bytes(8)) . '.sqlite';
		$out = @fopen($tmp, 'wb');
		if (!$out) { fclose($in); $z->close(); return ''; }
		stream_copy_to_stream($in, $out);
		fclose($in); fclose($out);
		$z->close();
		@chmod($tmp, 0600);
		try {
			$p = new PDO('sqlite:' . $tmp, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
			$ok = (string)$p->query('PRAGMA integrity_check')->fetchColumn() === 'ok';
			$p = null;
		} catch (Throwable) {
			$ok = false;
		}
		if (!$ok) { @unlink($tmp); return ''; }
		return $tmp;
	}

	/**
	 * SQLite: the database put back from a database file – at once or not at all, a failure leaves the database as it was. The whole
	 * database page by page (SQLite's backup), so everything is exactly as it was; without PHP's sqlite3 extension, or for a smaller scope, object by
	 * object in one transaction. @return array{0: int, 1: int} dropped, statements
	 */
	private static function loadFile(NuDB $db, string $file, string $scope): array
	{
		$pdo = $db->pdo();
		$q = static fn(string $n) => '"' . str_replace('"', '""', $n) . '"';
		if ($scope === 'all' && class_exists('SQLite3')) {
			$old = count(self::sqliteObjects($pdo, 'main', 'all'));
			$from = new SQLite3($file, SQLITE3_OPEN_READONLY);
			$to = new SQLite3((string)nu_cfg('nuConfigDBName'), SQLITE3_OPEN_READWRITE);
			$to->enableExceptions(true);
			$from->enableExceptions(true);
			$to->busyTimeout(15000);
			$done = false;
			try { $done = $from->backup($to); } catch (Throwable $ig) { nu_ignored($ig, 'other page size: object by object below'); } finally { $from->close(); $to->close(); }
			if ($done) {
				NuDB::forgetColumns('');
				return [$old, count(self::sqliteObjects($pdo, 'main', 'all'))];
			}
		}
		$pdo->exec('ATTACH DATABASE ' . $pdo->quote($file) . ' AS nu_bak');
		$dropped = 0; $n = 0;
		try {
			$pdo->exec('PRAGMA foreign_keys = OFF');
			$pdo->beginTransaction();
			try {
				foreach (array_reverse(self::sqliteObjects($pdo, 'main', $scope)) as $o) {
					if (!in_array($o['type'], ['view', 'table'], true) || $o['kind'] === 'shadow') continue;   // indexes and triggers go with their table
					$pdo->exec('DROP ' . strtoupper($o['type']) . ' IF EXISTS main.' . $q($o['name']));
					$dropped++;
				}
				foreach (self::sqliteObjects($pdo, 'nu_bak', $scope) as $o) {
					if ($o['kind'] !== 'shadow') { $pdo->exec($o['sql']); $n++; }
					if ($o['type'] !== 'table' || $o['kind'] === 'virtual') continue;
					if ($o['kind'] === 'shadow') $pdo->exec('DELETE FROM main.' . $q($o['name']));      // made by its virtual table, filled with the copy's rows
					$cols = implode(', ', array_map($q, self::sqliteColumns($pdo, 'nu_bak', $o['name'])));
					$pdo->exec('INSERT INTO main.' . $q($o['name']) . ' (' . $cols . ') SELECT ' . $cols . ' FROM nu_bak.' . $q($o['name']));
					$n++;
				}
				if ((int)$pdo->query("SELECT COUNT(*) FROM nu_bak.sqlite_master WHERE name = 'sqlite_sequence'")->fetchColumn()) {
					foreach ($pdo->query('SELECT name, seq FROM nu_bak.sqlite_sequence')->fetchAll(PDO::FETCH_NUM) as [$name, $seq]) {
						if (!self::inScope((string)$name, $scope)) continue;
						$pdo->exec('DELETE FROM main.sqlite_sequence WHERE name = ' . $pdo->quote((string)$name));
						$pdo->exec('INSERT INTO main.sqlite_sequence (name, seq) VALUES (' . $pdo->quote((string)$name) . ', ' . (int)$seq . ')');
					}
				}
				if ($scope === 'all') foreach (['user_version', 'application_id'] as $k) $pdo->exec("PRAGMA main.$k = " . (int)$pdo->query("PRAGMA nu_bak.$k")->fetchColumn());
				$pdo->commit();
			} catch (Throwable $e) {
				$pdo->rollBack();
				throw $e;
			}
		} finally {
			$pdo->exec('DETACH DATABASE nu_bak');
		}
		NuDB::forgetColumns('');
		return [$dropped, $n];
	}

	/**
	 * Backups made before 0.8.1708 on MySQL 8 (not MariaDB) lack the columns whose default is an expression, such as created_at … DEFAULT
	 * CURRENT_TIMESTAMP: a restore fills them with the time of the restore. Said before it happens.
	 */
	private static function lacksDates(string $version): bool
	{
		if (nu_db()->type !== 'mysql' || $version === '' || version_compare($version, '0.8.1708', '>=')) return false;
		$v = (string)nu_db()->value('SELECT VERSION()');
		return !str_contains($v, 'MariaDB') && version_compare($v, '8.0.13', '>=')
			&& (int)nu_db()->value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND EXTRA LIKE '%DEFAULT!_GENERATED%' ESCAPE '!'") > 0;
	}

	/** The statements of a dump, noting the length of the longest one. @return Generator<int, string> */
	public static function measured(string $file, int &$longest): Generator
	{
		foreach (NuSqlImport::statements($file) as $st) {
			$longest = max($longest, strlen($st));
			yield $st;
		}
	}

	/**
	 * MySQL refuses a statement longer than max_allowed_packet and closes the connection: found out here, not after the tables are gone.
	 * Null when everything fits.
	 */
	public static function packetProblem(int $longest, string $text = 'rst_err_packet'): ?string
	{
		if (nu_db()->type !== 'mysql') return null;
		$max = (int)nu_db()->value('SELECT @@max_allowed_packet');
		return $max > 0 && $longest + 64 >= $max ? t($text, NuFile::size($longest), NuFile::size($max)) : null;
	}

	/** Tables / views the restore drops first: the dump's scope ('all': everything, also routines and events). @return list<array{0: string, 1: string}> [name, TABLE|VIEW|PROCEDURE|FUNCTION|EVENT] */
	public static function dropList(string $scope): array
	{
		$db = nu_db();
		$out = [];
		$known = array_flip(['PROCEDURE', 'FUNCTION', 'PACKAGE']);
		foreach ($db->all('SELECT TABLE_NAME AS t, TABLE_TYPE AS k FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME') as $r) {
			$n = (string)$r['t'];
			$l = strtolower($n);
			if ($scope === 'nubuilder' && !str_starts_with($l, 'zzzzsys_')) continue;
			if ($scope === 'nunext' && !str_starts_with($l, 'zzzzsys_nunext_')) continue;
			$out[] = [$n, $r['k'] === 'VIEW' ? 'VIEW' : ($r['k'] === 'SEQUENCE' ? 'SEQUENCE' : 'TABLE')];
		}
		if ($scope === 'all') {
			foreach ($db->all('SELECT ROUTINE_NAME AS n, ROUTINE_TYPE AS k FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()') as $r) {
				if (isset($known[(string)$r['k']])) $out[] = [(string)$r['n'], (string)$r['k']];     // PACKAGE BODY goes with its package
			}
			foreach ($db->all('SELECT EVENT_NAME AS n FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE()') as $r) $out[] = [(string)$r['n'], 'EVENT'];
		}
		return $out;
	}

	/**
	 * Dry run: the dump read to its end and checked (the statements a complete dump may hold – NuInstall::checkDump), what it creates and
	 * what would be dropped. Nothing changes. @return array{ok: bool, error: string, scope?: string, version?: string, created?: string, tables?: int, rows?: int, bytes?: int, drops?: int}
	 */
	public static function restoreCheck(string $zip): array
	{
		nu_time_limit(0);   // reading a large dump through
		if (!self::canRestore()) return ['ok' => false, 'error' => t('rst_err_mysql')];
		$tmp = '';
		try {
			['meta' => $meta, 'sql' => $sql] = self::backupMeta($zip);
			$tmp = self::extract($zip);
			if (!self::complete($tmp)) return ['ok' => false, 'error' => t('rst_err_incomplete')];
			$scope = (string)($sql['scope'] ?? 'all');
			$longest = 0;
			$chk = NuInstall::checkDump(self::measured($tmp, $longest), true, $scope !== 'nunext', true);
			if ($chk['ok'] && ($p = self::packetProblem($longest))) return ['ok' => false, 'error' => $p];
			return $chk + ['scope' => $scope, 'missing' => (array)($sql['missing'] ?? []), 'old' => self::lacksDates((string)($meta['version'] ?? '')), 'version' => (string)($meta['version'] ?? '?'), 'created' => (string)($meta['created'] ?? ''), 'rows' => (int)($sql['rows'] ?? 0),
				'bytes' => NuSqlImport::size($tmp), 'drops' => count(self::dropList($scope)), 'without_logs' => !empty($sql['without_logs']), 'counts' => count((array)($sql['counts'] ?? [])),
				'file' => nu_db()->type === 'sqlite' && !empty($sql['file'])];
		} catch (Throwable $e) {
			return ['ok' => false, 'error' => $e->getMessage()];
		} finally {
			if ($tmp !== '') @unlink($tmp);
		}
	}

	/**
	 * Puts the database part of a backup back: checks it again, makes a backup of the database now (same scope), maintenance mode on,
	 * drops the tables of the scope, runs the dump, compares the row count of every table with the backup, then nuBuilder Next's tables
	 * and database steps of THIS version. If the restore fails after the drop, the backup made first is put back by itself.
	 * $backupFirst false only from the command line (--no-backup): then there is no way back.
	 * @return array{safety: string, dropped: int, statements: int, from_file: bool, steps: array, scope: string, version: string, checked: int, mismatch: array<string, array{0: int, 1: int}>,
	 *   skipped: list<string>, skipped_sql: array<string, string>, changed: list<string>}
	 */
	public static function restore(string $zip, bool $backupFirst, string $via = 'page', ?callable $progress = null): array
	{
		if (!self::canRestore()) throw new RuntimeException(t('rst_err_mysql'));
		nu_time_limit(0);
		nu_ignore_abort();
		['meta' => $meta, 'sql' => $sql] = self::backupMeta($zip);
		$scope = in_array($sql['scope'] ?? '', ['nubuilder', 'nunext', 'all'], true) ? (string)$sql['scope'] : 'all';
		if ($p = self::spaceProblem(NuUpdate::backupDir(), self::entrySize($zip) * 2 + ($backupFirst ? self::backupNeed($scope, false) : 0))) throw new RuntimeException($p);
		$tmp = self::extract($zip);                        // before the safety backup: the keep rule may take the SQL out of older backups
		$fileTmp = self::extractFile($zip, $scope);        // SQLite: the database file of the backup, when it has one
		$out = ['safety' => '', 'dropped' => 0, 'statements' => 0, 'from_file' => false, 'steps' => [], 'scope' => $scope, 'version' => (string)($meta['version'] ?? '?'), 'checked' => 0, 'mismatch' => [], 'skipped' => [], 'skipped_sql' => [], 'changed' => []];
		$db = nu_db();
		$dbName = $db->type === 'sqlite' ? basename((string)nu_cfg('nuConfigDBName')) : (string)$db->value('SELECT DATABASE()');
		try {
			if (!self::complete($tmp)) throw new RuntimeException(t('rst_err_incomplete'));
			$longest = 0;
			$chk = NuInstall::checkDump(self::measured($tmp, $longest), true, $scope !== 'nunext', true);
			if (!$chk['ok']) throw new RuntimeException($chk['error']);
			if ($p = self::packetProblem($longest)) throw new RuntimeException($p);      // before anything is dropped
			if ($backupFirst) {
				$out['safety'] = NuUpdate::safetyBackup('before restore', $scope, 'rst_err_safety');
			}
			error_log('nuBuilder Next: restore database ' . $dbName . ' from backup ' . basename($zip) . ' (' . $via . ')');
			NuUpdate::maintenanceOn('restore');
			try {
				try {
					$out['from_file'] = $fileTmp !== '';
					[$out['dropped'], $out['statements']] = $fileTmp !== '' ? self::loadFile($db, $fileTmp, $scope) : self::load($db, $tmp, $scope, $progress);
					$out['skipped'] = NuSqlImport::$skipped;              // views / routines the database user may not create here
					$out['skipped_sql'] = NuSqlImport::$skippedSql;
					$out['changed'] = $fileTmp !== '' ? [] : NuSqlImport::$changed;
				} catch (Throwable $e) {
					// the tables are gone: put the backup made first back, then report both
					$back = '';
					if ($fileTmp !== '') throw $e;                       // from the database file: nothing was changed (one transaction)
					if ($out['safety'] !== '' && ($sf = NuUpdate::backupPath($out['safety']))) {
						$st = $note = '';
						try {
							$st = self::extract($sf);
							self::load($db, $st, $scope, null);
							$left = self::differs($db, (array)(NuUpdate::$lastSql['counts'] ?? []));             // said, not assumed: is everything back?
							if ($left) $note = ' ' . t('rst_verify_diff', count($left), self::diffText($left));
							if (NuSqlImport::$skipped) $note .= ' ' . t('rst_skipped', count(NuSqlImport::$skipped), implode(', ', NuSqlImport::$skipped));
						} catch (Throwable $e2) {
							$back = $e2->getMessage();
						} finally {
							if ($st !== '') @unlink($st);
						}
						NuDB::forgetColumns('');
						self::stayIn();
						NuLog::write('database_restore_failed', $dbName, '', ['backup' => basename($zip), 'error' => $e->getMessage(), 'safety' => $out['safety'],
							'put_back' => $back === '' ? 'ok' . $note : $back, 'via' => $via]);
						throw new RuntimeException($back === '' ? t('rst_err_rolled_back', $out['safety'], $e->getMessage()) . $note : t('rst_err_rollback_failed', $e->getMessage(), $out['safety'], $back), 0, $e);
					}
					throw $e;
				}
				// row counts as in the backup? (before nuBuilder Next's steps, which may add rows)
				$counts = (array)(($out['from_file'] ? $sql['file_counts'] ?? null : null) ?? $sql['counts'] ?? []);   // those of the copy that was restored
				$out['checked'] = count($counts);
				$out['mismatch'] = self::differs($db, $counts);
				NuDB::forgetColumns('');
				NuSchema::allow();
				NuSchema::create();
				$out['steps'] = NuMigrate::run();
			} finally {
				NuUpdate::maintenanceOff();
			}
		} finally {
			@unlink($tmp);
			if ($fileTmp !== '') @unlink($fileTmp);
		}
		self::stayIn();
		NuLog::write('database_restore', $dbName, '', ['backup' => basename($zip), 'version' => $out['version'], 'scope' => $scope, 'dropped' => $out['dropped'],
			'statements' => $out['statements'], 'safety' => $out['safety'], 'checked' => $out['checked'], 'mismatch' => $out['mismatch'], 'via' => $via]
			+ ($out['skipped'] ? ['skipped' => $out['skipped'], 'skipped_sql' => $out['skipped_sql']] : []) + ($out['changed'] ? ['changed' => $out['changed']] : []));
		return $out;
	}

	/** Tables whose number of rows is not the one expected. @param array<string, int> $counts @return array<string, array{0: int, 1: int}> table => [expected, now (-1: no such table)] */
	private static function differs(NuDB $db, array $counts): array
	{
		$out = [];
		foreach ($counts as $t => $n) {
			try { $now = (int)$db->value('SELECT COUNT(*) FROM `' . str_replace('`', '``', (string)$t) . '`'); } catch (Throwable) { $now = -1; }
			if ($now !== (int)$n) $out[(string)$t] = [(int)$n, $now];
		}
		return $out;
	}

	/** @param array<string, array{0: int, 1: int}> $diff */
	public static function diffText(array $diff): string
	{
		return implode(', ', array_map(static fn($t, $c) => $t . ' ' . $c[0] . ' → ' . $c[1], array_keys($diff), $diff));
	}

	/** SQLite: rows per table in a copy of the database file. @return array<string, int> */
	public static function fileCounts(string $path): array
	{
		$p = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
		$out = [];
		foreach (self::sqliteObjects($p, 'main', 'all') as $o) {
			if ($o['type'] === 'table' && $o['kind'] === '') $out[$o['name']] = (int)$p->query('SELECT COUNT(*) FROM "' . str_replace('"', '""', $o['name']) . '"')->fetchColumn();
		}
		return array_diff_key($out, array_flip(array_merge(NuAppCloner::SESSION_TABLES, ['sqlite_sequence'])));
	}

	/** The signed-in user stays signed in: the sessions table comes back empty from a dump. */
	private static function stayIn(): void
	{
		if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_ACTIVE) return;
		$u = NuAuth::user();
		if (!$u) return;
		unset($_SESSION[NuSess::SESS], $_SESSION[NuSess::SCHEMA], $_SESSION[NuSess::DB_READY]);
		try { NuSessions::touch($u); } catch (Throwable $ig) { nu_ignored($ig); }
	}

	/** Drops the tables of the scope and runs a dump (.sql.gz). @return array{0: int, 1: int} dropped, statements */
	private static function load(NuDB $db, string $file, string $scope, ?callable $progress): array
	{
		$dropped = 0;
		$db->exec('SET FOREIGN_KEY_CHECKS = 0');
		try {
			foreach (self::dropList($scope) as [$n, $k]) {
				try {
					NuAppCloner::dropObject($db->pdo(), $k, $n);
				} catch (PDOException $e) {
					if (NuSqlImport::skippable($e, 'DROP ' . $k . ' `' . $n . '`') === null) throw $e;     // no right to drop a routine: it stays
					continue;
				}
				$dropped++;
			}
			return [$dropped, NuSqlImport::run($db, $file, $progress, false, true)];
		} finally {
			$db->exec('SET FOREIGN_KEY_CHECKS = 1');
		}
	}

	// ------------------------------------------------------------------ free disk space (as mydumper's --disk-limits)

	/** Bytes of the SQL dump inside a backup zip (gzip), 0 when missing. */
	private static function entrySize(string $zip): int
	{
		$z = new ZipArchive();
		if ($z->open($zip) !== true) return 0;
		$n = (int)($z->statName(NuUpdate::SQL_ENTRY)['size'] ?? 0);
		$z->close();
		return $n;
	}

	/** About the space a backup takes: the program files, and a gzip dump of about a third of the data (with a margin). */
	public static function backupNeed(string $scope, bool $withoutLogs): int
	{
		$files = 0;
		foreach (NuUpdate::programFiles() as $rel) $files += (int)@filesize(NU_ROOT . '/' . $rel);
		return $files + ($scope === 'none' ? 0 : intdiv(self::estimate($scope, $withoutLogs), 3));
	}

	/**
	 * Message when $dir has less than $need bytes (+ 20 MB) free; null when enough – or when the host does not tell (disk_free_space
	 * disabled or failing: nothing is refused then). $free: for tests.
	 */
	public static function spaceProblem(string $dir, int $need, ?float $free = null): ?string
	{
		if ($free === null) {
			if (!function_exists('disk_free_space')) return null;
			$f = @disk_free_space($dir);
			if ($f === false) return null;
			$free = (float)$f;
		}
		$need += 20 * 1048576;
		return $free < $need ? t('bk_err_space', NuFile::size($need), NuFile::size((int)$free)) : null;
	}
}
