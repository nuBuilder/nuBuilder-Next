<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Reading SQL files statement by statement – one splitter for everything nuBuilder Next imports:
 *  - split(): SQL text → statements (NuInstall::splitSql uses it);
 *  - statements(): a .sql / .sql.gz / .zip file read line by line, so its size does not matter (the memory holds one statement);
 *  - run(): every statement of a file executed, with a progress callback.
 * Understands what dumps contain: strings ('…', "…", with \ escapes on MySQL and doubled quotes), quoted names (`…`, SQL Server […]),
 * comments (--, # on MySQL, /* … *\/ – MySQL's /*! … *\/ stays code; inside DELIMITER blocks they belong to the routine and stay), DELIMITER lines of the mysql client (routines, triggers and events
 * of a dump are written between "DELIMITER $$" … "$$") and, for SQL Server, GO lines between batches.
 */
final class NuSqlImport
{
	private string $dialect;
	private string $delim = ';';
	private string $buf = '';
	private string $q = '';          // closing character of the open string / quoted name, '' outside
	private bool $block = false;     // inside /* … */
	private bool $first = true;      // first line: a byte order mark is skipped
	/** @var list<string> */
	private array $out = [];

	private function __construct(string $dialect)
	{
		$this->dialect = $dialect === 'sqlsrv' ? 'sqlsrv' : 'mysql';
	}

	/** SQL text → statements (trimmed, without the delimiter; comments removed, /*! … *\/ kept). @return list<string> */
	public static function split(string $sql, string $dialect = 'mysql'): array
	{
		$s = new self($dialect);
		$len = strlen($sql);
		$pos = 0;
		while ($pos < $len) {
			$e = strpos($sql, "\n", $pos);
			$line = $e === false ? substr($sql, $pos) : substr($sql, $pos, $e - $pos + 1);
			$pos = $e === false ? $len : $e + 1;
			$s->feed($line);
		}
		$s->finish();
		return $s->out;
	}

	/**
	 * The statements of a file, read line by line: .sql, .sql.gz, or a .zip with nubuilder4.sql / its only .sql file.
	 * $progress(int done, int total) is called about every MB (bytes of the SQL text; total 0 = unknown).
	 * @return Generator<int, string>
	 */
	public static function statements(string $path, string $dialect = 'mysql', ?callable $progress = null): Generator
	{
		[$h, $kind, $total, $zip] = self::open($path);
		$s = new self($dialect);
		$done = 0; $next = 1 << 20;
		self::$unfinished = false;
		$head = $tail = '';
		try {
			while (true) {
				$line = $kind === 'gz' ? gzgets($h) : fgets($h);
				if ($line === false) break;
				$done += strlen($line);
				if (strlen($head) < 4096) $head .= substr($line, 0, 4096);
				$tail = substr($tail . substr($line, -2048), -2048);
				$s->feed($line);
				if ($s->out) { foreach ($s->out as $st) yield $st; $s->out = []; }
				if ($progress && $done >= $next) { $progress($done, $total); $next = $done + (1 << 20); }
			}
			self::assertWhole($path, $kind, $total, $done, $zip !== null);
			self::ending($head, $tail);
			$s->finish(true);
			foreach ($s->out as $st) yield $st;
			if ($progress) $progress($done, max($total, $done));
		} finally {
			if ($kind === 'gz') gzclose($h); else fclose($h);
			if ($zip) $zip->close();
		}
	}

	/** The last file read has no end line although the program that made it writes one: it may have been cut off. */
	public static bool $unfinished = false;

	/**
	 * Was everything read that is in the file? A damaged .gz or .zip simply stops – PHP reports that like the normal end. .zip: the size
	 * noted in the archive; .gz: the size at its end, and when that differs (several parts in one file) the whole file is unpacked and checked.
	 */
	private static function assertWhole(string $path, string $kind, int $total, int $done, bool $zip): void
	{
		if ($zip || $kind === 'stream') $ok = $done === $total;
		else $ok = !str_ends_with(strtolower($path), '.gz') || $done % 4294967296 === $total || self::gzWhole($path);
		if (!$ok) throw new RuntimeException(t('ins_dump_err_cut'));
	}

	/** Every part of a .gz file is complete and its checksum right (a file that is not packed at all: true). */
	private static function gzWhole(string $path): bool
	{
		$h = @fopen($path, 'rb');
		if (!$h) return false;
		$in = (string)fread($h, 1 << 20);
		if (!str_starts_with($in, "\x1f\x8b")) { fclose($h); return true; }
		$ctx = inflate_init(ZLIB_ENCODING_GZIP);
		$parts = 0;
		$ok = $ctx !== false;
		while ($ok && $in !== '') {
			$before = (int)inflate_get_read_len($ctx);
			if (@inflate_add($ctx, $in) === false) { $ok = false; break; }
			if (inflate_get_status($ctx) === ZLIB_STREAM_END) {
				$parts++;
				$rest = substr($in, (int)inflate_get_read_len($ctx) - $before);
				if (strlen($rest) < 2) $rest .= (string)fread($h, 1 << 20);
				if (!str_starts_with($rest, "\x1f\x8b")) { fclose($h); return true; }              // padding behind the last part
				$ctx = inflate_init(ZLIB_ENCODING_GZIP);
				$ok = $ctx !== false;
				$in = $rest;
				continue;
			}
			$in = (string)fread($h, 1 << 20);
		}
		fclose($h);
		return false;                                                                       // ended inside a part, or damaged
	}

	/**
	 * What the first and the last lines say: an export of nuBuilder Next that was stopped by an error is refused; mysqldump, mariadb-dump
	 * and nuBuilder Next write a last line – without it the file may have been cut off ($unfinished). Other programs write none.
	 */
	private static function ending(string $head, string $tail): void
	{
		$own = (bool)preg_match('/^(?:\xEF\xBB\xBF)?-- (nuBuilder Next backup|.* – SQL export of database )/m', $head);
		if ($own && preg_match('/^-- ERROR: (.*)$/m', $tail, $m)) throw new RuntimeException(t('ins_dump_err_export', trim($m[1])));
		if ($own) self::$unfinished = !str_contains($tail, NuSqlDump::MARKER);
		elseif (preg_match('/^-- (MySQL|MariaDB) dump /m', $head)) self::$unfinished = !preg_match('/^-- Dump completed/m', $tail);
	}

	/** Views / routines / triggers / events left out by the last run(): the database user may not create them. @var list<string> */
	public static array $skipped = [];

	/** The CREATE VIEW statements of the views left out by the last run(): view name => SQL (to create them later with more rights). @var array<string, string> */
	public static array $skippedSql = [];

	/** Values the MySQL server changed while it wrote them (cut off, out of range …) in the last run(): its messages, the first 20. @var list<string> */
	public static array $changed = [];

	/** What could not be created the first time, once everything else is there: a view may use another one that came later. */
	private static function retry(NuDB $db): void
	{
		do {
			$progress = false;
			foreach (self::$skippedSql as $name => $sql) {
				try { $db->exec($sql); } catch (PDOException $ig) { nu_ignored($ig, 'stays in the list'); continue; }
				unset(self::$skippedSql[$name]);
				self::$skipped = array_values(array_diff(self::$skipped, [$name, 'VIEW ' . $name]));
				$progress = true;
			}
		} while ($progress && self::$skippedSql);
	}

	/** Out of range, truncated, wrong date / character / number, too long, NULL in a NOT NULL column, a duplicate left out (INSERT IGNORE) – not deprecation notes and the like. */
	private const DATA_WARNINGS = [1048, 1062, 1264, 1265, 1292, 1364, 1366, 1406, 1411];

	/** After an INSERT on MySQL: without strict mode the server shortens or clips a value and only warns – nobody would know. */
	private static function noteWarnings(NuDB $db, string $stmt): void
	{
		if ($db->type !== 'mysql' || count(self::$changed) >= 20 || !preg_match('/^(INSERT(?:\s+IGNORE)?|REPLACE)\s+INTO\s+(`(?:[^`]|``)+`|\w+)/i', $stmt, $m)) return;
		try {
			$p = $db->pdo();
			$emulate = $p->getAttribute(PDO::ATTR_EMULATE_PREPARES);
			$p->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);                   // sent as they are: a prepare would replace the list with its own
			try { $list = $p->query('SHOW WARNINGS LIMIT 3')->fetchAll(PDO::FETCH_NUM); } finally { $p->setAttribute(PDO::ATTR_EMULATE_PREPARES, $emulate); }
			foreach ($list as $w) if (in_array((int)$w[1], self::DATA_WARNINGS, true)) self::$changed[] = trim($m[2], '`') . ': ' . $w[2];
		} catch (PDOException $ig) { nu_ignored($ig); }
	}

	/**
	 * A view, stored procedure, function, trigger or event the database user may not create (shared hosts give no CREATE VIEW /
	 * ROUTINE / TRIGGER / SUPER, also no DROP of them): the name to report, else null – then the error stops the import. $any (restore of
	 * a backup): whatever the error – a view on a table that no longer exists was already broken and must not cost the whole database.
	 */
	public static function skippable(PDOException $e, string $stmt, bool $any = false): ?string
	{
		$code = (int)($e->errorInfo[1] ?? 0);
		if ($any ? in_array($code, [1205, 1213, 2006, 2013], true) : !in_array($code, [1044, 1142, 1227, 1370, 1419, 1449], true)) return null;
		$t = (string)preg_replace('#^(/\*(!\d+\s*|nunext-sqlite\*/\s*))+#', '', ltrim($stmt));
		if (!preg_match('/^(CREATE|DROP)\s+(?:OR\s+REPLACE\s+)?(?:ALGORITHM\s*=\s*\w+\s+)?(?:DEFINER\s*=\s*\S+\s+)?(?:SQL\s+SECURITY\s+\w+\s+)?(?:AGGREGATE\s+)?'
			. '(?:IF\s+(?:NOT\s+)?EXISTS\s+)?(PROCEDURE|FUNCTION|TRIGGER|EVENT|VIEW|PACKAGE\s+BODY|PACKAGE)\s+(?:IF\s+(?:NOT\s+)?EXISTS\s+)?(`(?:[^`]|``)+`|["\w.$]+)/iu', $t, $m)) return null;
		return strtoupper((string)preg_replace('/\s+/', ' ', $m[2])) . ' ' . str_replace('``', '`', trim($m[3], '`"'));
	}

	/**
	 * A CREATE VIEW (as split() gives it: plain, without DEFINER – plainCreate): its name and body, else null. stub: mysqldump's
	 * stand-in "AS SELECT 1 AS `a`, …", created first and replaced by the real view at the end of the dump.
	 * @return array{name: string, body: string, stub: bool}|null
	 */
	public static function viewStmt(string $stmt): ?array
	{
		$t = trim($stmt);
		if (!preg_match('/^CREATE\s+(?:OR\s+REPLACE\s+)?(?:ALGORITHM\s*=\s*\w+\s+)?(?:SQL\s+SECURITY\s+(?:DEFINER|INVOKER)\s+)?VIEW\s+(`(?:[^`]|``)+`|\w+)\s+(?:\((?:`(?:[^`]|``)*`|[^)`])*\)\s*)?AS\s+/is', $t, $v)) return null;
		$body = substr($t, strlen($v[0]));
		return ['name' => $v[1][0] === '`' ? str_replace('``', '`', substr($v[1], 1, -1)) : $v[1], 'body' => $body, 'stub' => (bool)preg_match('/^SELECT\s+1\s+AS\s+[`\w]+(\s*,\s*1\s+AS\s+[`\w]+)*\s*$/is', trim($body))];
	}

	/** Whether the database user may create views here (a test view made and dropped again). */
	public static function canCreateView(NuDB $db): bool
	{
		if ($db->type !== 'mysql') return true;
		$n = 'nunext_viewcheck_' . bin2hex(random_bytes(4));
		try { $db->exec('CREATE VIEW `' . $n . '` AS SELECT 1 AS `a`'); } catch (PDOException $e) { return false; }
		try { $db->exec('DROP VIEW `' . $n . '`'); } catch (PDOException $ig) { nu_ignored($ig, 'test view'); }
		return true;
	}

	/** A statement before it runs: MyISAM → InnoDB when asked; SQLite: a statement of a MySQL dump in its form ('' = left out). */
	private static function prepare(NuDB $db, string $stmt, bool $engines): string
	{
		if ($db->type === 'sqlite') return NuSqlite::fromDump($stmt);
		return $engines && $db->type === 'mysql' ? self::innoDb($stmt) : $stmt;
	}

	/** A table definition with MyISAM becomes InnoDB: only the option itself – never a text, a name or a comment that mentions it. */
	public static function innoDb(string $stmt): string
	{
		if (!preg_match('#^\s*(/\*!\d+\s*)?(CREATE|ALTER)\s+(TEMPORARY\s+)?TABLE\b#i', $stmt)) return $stmt;
		return preg_replace('#(?:\'(?:[^\'\\\\]++|\\\\.|\'\')*+\'|"(?:[^"\\\\]++|\\\\.|"")*+"|`(?:[^`]++|``)*+`|/\*(?!!).*?\*/)(*SKIP)(*F)|\bENGINE\s*=\s*MyISAM\b#is', 'ENGINE=InnoDB', $stmt) ?? $stmt;
	}

	/** The dialect a dump of this database is written in: SQLite reads MySQL dumps. */
	private static function dialectOf(NuDB $db): string
	{
		return $db->type === 'sqlsrv' ? 'sqlsrv' : 'mysql';
	}

	/** SQLite: statements in transactions of 2000 (one write to the file each instead of one per statement). */
	private static function batch(NuDB $db, int $n, bool $end = false): void
	{
		if ($db->type !== 'sqlite') return;
		$p = $db->pdo();
		if ($end) { if ($p->inTransaction()) $p->commit(); return; }
		if ($n % 2000 === 0) { if ($p->inTransaction()) $p->commit(); $p->beginTransaction(); }
	}

	/**
	 * Runs every statement of a file on $db. $engines: MyISAM tables become InnoDB (imports of nuBuilder Forte dumps – NuInstall::importSql).
	 * $goOn (restore): a view, routine, trigger or event that cannot be created is left out and named ($skipped, its SQL in $skippedSql).
	 * An error names the file and the statement. @return int statements run
	 */
	public static function run(NuDB $db, string $path, ?callable $progress = null, bool $engines = false, bool $goOn = false): int
	{
		$n = 0;
		self::$skipped = [];
		self::$skippedSql = [];
		self::$changed = [];
		nu_time_limit(0);
		// a dump changes the session (sql_mode, time zone, autocommit): put back afterwards – the request goes on with this connection
		$saved = $db->type === 'mysql' ? $db->pdo()->query('SELECT @@SESSION.sql_mode, @@SESSION.time_zone, @@SESSION.autocommit,
			@@character_set_client, @@collation_connection, @@character_set_results')->fetch(PDO::FETCH_NUM) : null;
		try {
			foreach (self::statements($path, self::dialectOf($db), $progress) as $stmt) {
				$stmt = self::prepare($db, $stmt, $engines);
				if ($stmt === '') continue;
				self::batch($db, $n);
				try {
					$db->exec($stmt);
					self::noteWarnings($db, $stmt);
				} catch (PDOException $e) {
					$skip = self::skippable($e, $stmt, $goOn);
					if ($skip === null) throw new RuntimeException(basename($path) . ', ' . t('ins_err_statement', $n + 1) . ': ' . $e->getMessage() . ' — ' . mb_substr(trim($stmt), 0, 160), 0, $e);
					if (!in_array($skip, self::$skipped, true)) self::$skipped[] = $skip;
					if (($v = self::viewStmt($stmt)) && !$v['stub']) self::$skippedSql[$v['name']] = $stmt;
					elseif ($goOn && preg_match('~^(/\*nunext-sqlite\*/)?CREATE\b~i', $stmt)) self::$skippedSql[$skip] = $stmt;
				}
				$n++;
			}
			self::batch($db, $n, true);
			if ($goOn) self::retry($db);
		} finally {
			if ($db->type === 'sqlite' && $db->pdo()->inTransaction()) { try { $db->pdo()->rollBack(); } catch (Throwable $ig) { nu_ignored($ig); } }
			if ($saved) {
				$p = $db->pdo();
				try { $p->exec('SET SESSION sql_mode = ' . $p->quote((string)$saved[0]) . ', time_zone = ' . $p->quote((string)$saved[1]) . ', autocommit = '
					. ((int)$saved[2] ? 1 : 0) . ', character_set_client = ' . $p->quote((string)$saved[3]) . ', collation_connection = ' . $p->quote((string)$saved[4])
					. ', character_set_results = ' . ($saved[5] === null ? 'NULL' : $p->quote((string)$saved[5]))); } catch (PDOException $ig) { nu_ignored($ig); }
			}
		}
		return $n;
	}

	/**
	 * Resumable import (Reset database in steps): runs the statements of a PLAIN .sql file from byte $st['off'] on until the
	 * clock passes $until, then stops at the end of a line where no statement is open. $st (kept by the caller between requests):
	 * off = bytes done, n = statements run, delim = the DELIMITER in force, sets = the SET statements of the dump so far – they are
	 * session settings (time zone, sql_mode NO_AUTO_VALUE_ON_ZERO, character set …) and are run again at the start of the next slice,
	 * which has a new connection. Each slice ends with COMMIT (dumps may switch autocommit off) and UNLOCK TABLES.
	 * @param array<string, mixed> $st
	 * @return bool true = the file is done
	 */
	public static function slice(NuDB $db, string $file, array &$st, float $until, bool $engines = false): bool
	{
		$h = @fopen($file, 'rb');
		if (!$h) throw new RuntimeException(t('ins_dump_err_read'));
		$off = (int)($st['off'] ?? 0);
		$st['n'] = (int)($st['n'] ?? 0);
		$sets = array_values(array_filter((array)($st['sets'] ?? []), 'is_string'));
		$s = new self(self::dialectOf($db));
		$s->delim = (string)($st['delim'] ?? ';') ?: ';';
		self::$changed = array_values(array_filter((array)($st['changed'] ?? []), 'is_string'));       // values the server changed, collected over all slices
		$run = function (string $stmt) use ($db, $file, &$st, &$sets, $engines): void {
			$stmt = self::prepare($db, $stmt, $engines);
			if ($stmt === '') return;
			self::batch($db, (int)$st['n']);
			try {
				$db->exec($stmt);
				self::noteWarnings($db, $stmt);
			} catch (PDOException $e) {
				$skip = self::skippable($e, $stmt);
				if ($skip === null) throw new RuntimeException(basename($file) . ', ' . t('ins_err_statement', $st['n'] + 1) . ': ' . $e->getMessage() . ' — ' . mb_substr(trim($stmt), 0, 160), 0, $e);
				$st['skipped'] = array_values(array_unique(array_merge((array)($st['skipped'] ?? []), [$skip])));
				if (($v = self::viewStmt($stmt)) && !$v['stub']) $st['skipped_sql'][$v['name']] = $stmt;
			}
			$st['n']++;
			if (preg_match('#^(/\*!\d+\s*)?SET\s#i', $stmt)) {
				$k = array_search($stmt, $sets, true);
				if ($k !== false) array_splice($sets, (int)$k, 1);
				$sets[] = $stmt;
				if (count($sets) > 200) array_shift($sets);
			}
		};
		try {
			if ($off > 0 && fseek($h, $off) !== 0) throw new RuntimeException(t('ins_dump_err_read'));
			foreach ($sets as $q) {
				try { $db->exec($q); } catch (PDOException $e) {                    // ran before, fails now: the rows that follow may be read differently – said in the result
					$note = mb_substr($q, 0, 80) . ': ' . $e->getMessage();
					if (count(self::$changed) < 20 && !in_array($note, self::$changed, true)) self::$changed[] = $note;
				}
			}
			$done = true;
			while (($line = fgets($h)) !== false) {
				$off += strlen($line);
				$s->feed($line);
				foreach ($s->out as $stmt) $run($stmt);
				$s->out = [];
				if ($s->q === '' && !$s->block && trim($s->buf) === '' && microtime(true) >= $until) { $done = false; break; }
			}
			if ($done) {
				$s->finish(true);
				foreach ($s->out as $stmt) $run($stmt);
				$s->out = [];
			}
			// written for good before the place is noted: a failure here stops the import instead of leaving out rows
			if ($db->type === 'sqlite') self::batch($db, 0, true);
			if ($db->type === 'mysql') $db->exec('COMMIT');
			$st['off'] = $off;
			$st['changed'] = self::$changed;
			$st['delim'] = $s->delim;
			$st['sets'] = $sets;
			return $done;
		} finally {
			fclose($h);
			if ($db->type === 'sqlite') { try { self::batch($db, 0, true); } catch (Throwable $ig) { nu_ignored($ig); } }
			if ($db->type === 'mysql') {
				try { $db->exec('COMMIT'); } catch (PDOException $ig) { nu_ignored($ig); }
				try { $db->exec('UNLOCK TABLES'); } catch (PDOException $ig) { nu_ignored($ig); }
			}
		}
	}

	/**
	 * A .sql.gz or .zip as a plain .sql file $dest (for slice(), which needs to seek); a plain .sql stays where it is.
	 * @return string the plain file
	 */
	public static function plainCopy(string $path, string $dest): string
	{
		$name = strtolower($path);
		if (!str_ends_with($name, '.zip') && !str_ends_with($name, '.gz')) return $path;
		[$h, $kind, $total, $zip] = self::open($path);
		$out = @fopen($dest . '.part', 'wb');
		$done = 0;
		try {
			if (!$out) throw new RuntimeException(t('ins_dump_err_read'));
			while (true) {
				$buf = $kind === 'gz' ? gzread($h, 1 << 20) : fread($h, 1 << 20);
				if ($buf === false || $buf === '') break;
				if (fwrite($out, $buf) !== strlen($buf)) throw new RuntimeException(t('dbr_err_unpack'));
				$done += strlen($buf);
			}
			self::assertWhole($path, $kind, $total, $done, $zip !== null);
		} finally {
			if ($out) fclose($out);
			if ($kind === 'gz') gzclose($h); else fclose($h);
			if ($zip) $zip->close();
		}
		if (!@rename($dest . '.part', $dest)) { @unlink($dest . '.part'); throw new RuntimeException(t('ins_dump_err_read')); }
		return $dest;
	}

	/** Size of the SQL text of a file (bytes; .sql.gz: the size gzip noted, modulo 4 GB) – for messages and progress. */
	public static function size(string $path): int
	{
		try { [$h, $kind, $total, $zip] = self::open($path); } catch (Throwable) { return 0; }
		if ($kind === 'gz') gzclose($h); else fclose($h);
		if ($zip) $zip->close();
		return $total;
	}

	/** @return array{0: resource, 1: string, 2: int, 3: ?ZipArchive} handle, 'gz' | 'stream', size of the SQL text (0 = unknown), the open archive */
	private static function open(string $path)
	{
		$name = strtolower($path);
		if (str_ends_with($name, '.zip')) {
			if (!class_exists('ZipArchive')) throw new RuntimeException(t('ins_dump_err_read'));
			$z = new ZipArchive();
			if ($z->open($path) !== true) throw new RuntimeException(t('ins_dump_err_read'));
			$pick = self::zipPick($z);
			$st = $pick !== null ? $z->statIndex($pick) : false;
			$h = $st ? $z->getStream((string)$st['name']) : false;
			if (!$h) { $z->close(); throw new RuntimeException(t('ins_dump_err_read')); }
			return [$h, 'stream', (int)$st['size'], $z];
		}
		if (!function_exists('gzopen')) {
			$h = @fopen($path, 'rb');
			if (!$h) throw new RuntimeException(t('ins_dump_err_read'));
			return [$h, 'stream', (int)@filesize($path), null];
		}
		$h = @gzopen($path, 'rb');                            // reads plain files too
		if (!$h) throw new RuntimeException(t('ins_dump_err_read'));
		$total = (int)@filesize($path);
		if (str_ends_with($name, '.gz') && $total >= 18 && ($f = @fopen($path, 'rb'))) {
			fseek($f, -4, SEEK_END);
			$isize = unpack('V', (string)fread($f, 4));
			fclose($f);
			$total = (int)($isize[1] ?? 0);
		}
		return [$h, 'gz', $total, null];
	}

	/** The .sql files of a zip (not the ones a Mac adds). @return array<int, string> index => name */
	public static function zipSql(ZipArchive $z): array
	{
		$out = [];
		for ($i = 0; $i < $z->numFiles; $i++) {
			$n = (string)$z->getNameIndex($i);
			if (preg_match('/\.sql$/i', $n) && !str_starts_with(basename($n), '._') && !str_starts_with($n, '__MACOSX/')) $out[$i] = $n;
		}
		return $out;
	}

	/** Entry of a zip with the SQL: nubuilder4.sql (of several the one nearest to the top), otherwise the only .sql file; null = none, or not clear which. */
	public static function zipPick(ZipArchive $z): ?int
	{
		$sqls = self::zipSql($z);
		$named = array_filter($sqls, static fn($n) => strtolower(basename($n)) === 'nubuilder4.sql');
		if (!$named) return count($sqls) === 1 ? array_key_first($sqls) : null;
		$depth = array_map(static fn($n) => substr_count(trim($n, '/'), '/'), $named);
		$top = array_keys($depth, min($depth), true);
		return count($top) === 1 ? $top[0] : null;
	}

	// ------------------------------------------------------------------ the scanner

	private function emit(): void
	{
		$s = self::plainCreate(trim($this->buf));
		if ($s !== '') $this->out[] = $s;
		$this->buf = '';
	}

	/**
	 * views, triggers and routines as mysqldump writes them – "/*!50001 CREATE ALGORITHM=… *\/ /*!50013 DEFINER=`u`@`h` SQL SECURITY
	 * DEFINER *\/ /*!50001 VIEW … *\/" – become one plain CREATE without the DEFINER clause: the object then belongs to the user who imports it
	 * (a definer that does not exist on this server, or needs SUPER, would stop the import) and the dump check accepts it.
	 */
	public static function plainCreate(string $s): string
	{
		if (!preg_match('#^(/\*!\d+\s*)?CREATE\b#i', $s)) return $s;
		// word by word through the head, up to the kind of the object: what follows (defaults, texts, code) stays as it is
		$head = ''; $pos = 0; $open = false;
		while (preg_match('#\G(?:(/\*!\d+\s?)|(\s?\*/)|(DEFINER\s*=\s*(?:CURRENT_USER(?:\(\))?|(?:`[^`]*`|\'[^\']*\'|[\w.%-]+)(?:@(?:`[^`]*`|\'[^\']*\'|[\w.%-]+))?)\s*)'
			. '|((?:CREATE|OR|REPLACE|ALGORITHM\s*=\s*\w+|SQL|SECURITY|DEFINER|INVOKER|AGGREGATE)\b|\s+))#i', $s, $m, 0, $pos)) {
			$pos += strlen($m[0]);
			if ($m[1] !== '') $open = true;
			elseif ($m[2] !== '') $open = false;
			elseif ($m[3] === '') $head .= $m[4];
		}
		$rest = substr($s, $pos);
		return trim($head . ($open ? (string)preg_replace('#\s?\*/\s*$#', '', $rest) : $rest));
	}

	/** The end of the text. $file: a file that ends inside a string, a name or a comment was cut off. */
	private function finish(bool $file = false): void
	{
		if ($file && ($this->q !== '' || $this->block || ($this->delim === self::RAW_DELIMITER && trim($this->buf) !== ''))) throw new RuntimeException(t('ins_dump_err_cut'));
		$this->emit();
	}

	/** DELIMITER of a block taken as it is, up to a line with only this delimiter: SQLite's own SQL knows no backslash escapes, and MySQL's
	 *  rules would find the end of a string in the wrong place. */
	public const RAW_DELIMITER = '$nunext_sqlite$';

	/** One line (with its "\n"). Strings and block comments may span lines; the delimiter and comments are found outside them. */
	private function feed(string $line): void
	{
		$my = $this->dialect === 'mysql';
		if ($my && $this->delim === self::RAW_DELIMITER) {
			if (rtrim($line) === self::RAW_DELIMITER) {
				if (trim($this->buf) !== '') $this->out[] = NuSqlite::RAW . trim($this->buf);
				$this->buf = '';
				return;
			}
			if (trim($this->buf) !== '' || !preg_match('/^\s*DELIMITER\s/i', $line)) { $this->buf .= $line; return; }
		}
		if ($this->q === '' && !$this->block && trim($this->buf) === '') {
			if ($my && preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) { $this->delim = $m[1]; $this->buf = ''; return; }
			if ($this->first) { $this->first = false; if (str_starts_with($line, "\xEF\xBB\xBF")) $line = substr($line, 3); }
		}
		$keep = ($my && $this->delim !== ';') || (!$my && trim($this->buf) !== '');   // the code of a routine: its comments are part of it
		if (!$my && $this->q === '' && !$this->block && preg_match('/^\s*GO\s*$/i', $line)) { $this->emit(); return; }
		$len = strlen($line);
		$d = $this->delim;
		$dl = strlen($d);
		// characters that may start something: quotes, comments, the delimiter
		$stops = "'\"-/" . ($my ? '`#' : '[') . $d[0];
		$i = 0;
		while ($i < $len) {
			if ($this->block) {
				$e = strpos($line, '*/', $i);
				if ($e === false) { if ($keep) $this->buf .= substr($line, $i); return; }
				$this->block = false;
				$this->buf .= $keep ? substr($line, $i, $e + 2 - $i) : ' ';
				$i = $e + 2;
				continue;
			}
			if ($this->q !== '') {
				$q = $this->q;
				$esc = $my && $q !== '`';
				$k = $i + strcspn($line, $esc ? $q . '\\' : $q, $i);
				$this->buf .= substr($line, $i, $k - $i);
				if ($k >= $len) return;
				$c = $line[$k];
				if ($c === '\\') { $this->buf .= substr($line, $k, 2); $i = $k + 2; continue; }
				if ($k + 1 < $len && $line[$k + 1] === $q) { $this->buf .= $q . $q; $i = $k + 2; continue; }   // doubled quote
				$this->buf .= $c;
				$this->q = '';
				$i = $k + 1;
				continue;
			}
			$k = $i + strcspn($line, $stops, $i);
			$this->buf .= substr($line, $i, $k - $i);
			if ($k >= $len) return;
			$i = $k;
			$c = $line[$i];
			if (substr_compare($line, $d, $i, $dl) === 0) { $this->emit(); $i += $dl; continue; }
			if ($c === "'" || $c === '"' || ($my && $c === '`')) { $this->q = $c; $this->buf .= $c; $i++; continue; }
			if (!$my && $c === '[') { $this->q = ']'; $this->buf .= $c; $i++; continue; }
			if ($c === '-' && ($line[$i + 1] ?? '') === '-' && ($i + 2 >= $len || ctype_space($line[$i + 2]))) { $this->buf .= $keep ? substr($line, $i) : "\n"; return; }
			if ($my && $c === '#') { $this->buf .= $keep ? substr($line, $i) : "\n"; return; }
			if ($c === '/' && ($line[$i + 1] ?? '') === '*' && ($line[$i + 2] ?? '') !== '!') { $this->block = true; if ($keep) $this->buf .= '/*'; $i += 2; continue; }
			$this->buf .= $c;
			$i++;
		}
	}
}
