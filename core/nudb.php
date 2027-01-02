<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Thin PDO wrapper that hides the MySQL / MSSQL differences.
 * Only plain, unquoted nuBuilder identifiers are used, so no identifier quoting is needed.
 */
final class NuDB
{
	public readonly string $type;
	private PDO $pdo;

	public function __construct(array $c)
	{
		$this->no   = ++self::$connections;
		$this->type = strtolower((string)($c['type'] ?: 'mysql'));
		$port       = trim((string)($c['port'] ?? ''));

		switch ($this->type) {
			case 'mysql':
				$dsn = "mysql:host={$c['host']};dbname={$c['name']}";
				if ($port !== '') $dsn .= ';port=' . (int)$port;
				if (!empty($c['charset'])) $dsn .= ';charset=' . self::word($c['charset']);
				break;

			case 'sqlsrv':
				$server = $c['host'] . ($port !== '' ? ',' . (int)$port : '');
				$dsn    = "sqlsrv:Server={$server};Database={$c['name']}";
				if (!empty($c['trust_cert'])) $dsn .= ';TrustServerCertificate=1';
				break;

			case 'sqlite':                       // a database file (core/nusqlite.php); ':memory:' in the unit tests
				$dsn = 'sqlite:' . $c['name'];
				break;

			default:
				throw new RuntimeException("Unsupported \$nuConfigDBType '{$this->type}' (use mysql, sqlsrv or sqlite).");
		}

		$own = (array)($c['options'] ?? []);
		$options = $own + [
			PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		];
		// MySQL (review P1): nuBuilder Next's own statements are sent in ONE step (emulated prepare – the values are quoted by
		// PDO and the statement goes to the server once; 40 % less time per statement than prepare + execute). Code of the application
		// (procedures, form events, nuRunQuery, SQL typed by users, custom pages through pdo()) keeps the server-side prepare it always
		// had – native() switches it on for those parts. Several statements in one call are refused on this connection, as a server-side
		// prepare always did, so a mistake in building SQL text can never run a second statement. $nuConfigDBOptions may set either.
		if ($this->type === 'mysql') {
			$this->emulate = !array_key_exists(PDO::ATTR_EMULATE_PREPARES, $own);
			$options += [PDO::ATTR_EMULATE_PREPARES => $this->emulate, nu_pdo_mysql_attr('MULTI_STATEMENTS') => false];
		}

		if ($this->type === 'sqlite') {
			// PHP 8.4+: the driver's own class (its createFunction replaces PDO::sqliteCreateFunction, deprecated in 8.5)
			$cls = class_exists('Pdo\\Sqlite') ? 'Pdo\\Sqlite' : 'PDO';
			/** @var PDO $sqPdo */
			$sqPdo = new $cls($dsn, null, null, $options);   // @phpstan-ignore class.notFound (Pdo\Sqlite exists from PHP 8.4)
			$this->pdo = $sqPdo;
			NuSqlite::setup($this->pdo);
		} else {
			$this->pdo = new PDO($dsn, $c['user'] ?? null, $c['password'] ?? null, $options);
		}
		self::$connected = true;                               // a connection exists (NuLanguages reads its setting only then)

		if ($this->type === 'mysql' && !empty($c['charset'])) {
			$set = 'SET NAMES ' . self::word($c['charset']);
			if (!empty($c['collate'])) $set .= ' COLLATE ' . self::word($c['collate']);
			$this->pdo->exec($set);
		}
	}

	/**
	 * MySQL / MariaDB, information_schema.COLUMNS: the columns that hold data – not those the server computes. MySQL 8 writes
	 * DEFAULT_GENERATED into EXTRA for every default that is an expression (DEFAULT CURRENT_TIMESTAMP too): those ARE data.
	 */
	public const STORED_COLUMNS = "(EXTRA NOT LIKE '%GENERATED%' OR EXTRA LIKE '%DEFAULT!_GENERATED%' ESCAPE '!')";

	/** A number as text that reads back as exactly the same number ((string) cuts after 14 digits, php.ini precision). */
	public static function floatText(float $x): string
	{
		if (is_nan($x)) return '0';
		foreach ([15, 16, 17] as $p) {
			$s = str_replace(',', '.', sprintf('%.' . $p . 'G', $x));
			if ((float)$s === $x) break;
		}
		return $s;
	}

	private static function word(string $s): string
	{
		if (!preg_match('/^[A-Za-z0-9_]+$/', $s)) throw new RuntimeException("Invalid identifier '$s'");
		return $s;
	}

	// ----------------------------------------------------------------- queries

	public function run(string $sql, array $params = []): PDOStatement
	{
		NuDemo::check($sql);                                    // demo mode: read only (core/nudemo.php)
		$marks = NuHash::$bound && str_contains($sql, NuHash::MARK);
		if ($marks) [$sql, $params] = NuHash::resolveMarks($sql, $params);   // bound hash variables
		$this->noteWrite($sql);
		if ($this->type === 'sqlite') $sql = NuSqlite::prepare($this, $sql, fn(string $q) => $this->pdo->exec($q));
		$t = hrtime(true);
		if ($marks && $this->emulated()) {
			// values of hash variables bound into the SQL of the application: a server-side prepare, as before (a value may stand where
			// MySQL wants a number, e.g. LIMIT – a quoted value would not do there)
			$st = $this->native(function () use ($sql, $params): PDOStatement {
				$st = $this->pdo->prepare($sql);
				$st->execute(self::bind($sql, $params));
				return $st;
			});
		} else {
			$st = $this->pdo->prepare($sql);
			$st->execute(self::bind($sql, $params));
		}
		self::$statements++;
		self::$nanos += hrtime(true) - $t;
		return $st;
	}

	/** MySQL: own statements in one step (see the constructor); false for SQL Server, SQLite, a connection handed out by pdo(). */
	private bool $emulate = false;
	private int $nativeDepth = 0;

	/** Are statements sent in one step right now? */
	public function emulated(): bool
	{
		return $this->emulate && $this->nativeDepth === 0;
	}

	/**
	 * Runs $fn with server-side prepared statements (prepare + execute) – for code and SQL of the
	 * application: procedures and form events (NuPhp::run), nuRunQuery, SQL typed by users (readOnly). A bound value then stays a value
	 * of its own type, so "LIMIT ?" with a number in a string keeps working there. Nested calls are fine.
	 */
	public function native(callable $fn): mixed
	{
		if (!$this->emulate) return $fn();
		if ($this->nativeDepth++ === 0) $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
		try {
			return $fn();
		} finally {
			if (--$this->nativeDepth === 0 && $this->emulate) $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
		}
	}

	/**
	 * What this request asked the database so far: the number of statements through run() / exec() and the time they took
	 * (without reading the rows). Shown in developer mode at the end of a page (#nuPerf, core/nulayout.php) – dev/tests/perf.js
	 * compares it with the budget of each page, so a page that starts to ask more is noticed.
	 */
	public static int $statements = 0;
	public static int $nanos = 0;

	/**
	 * Per-request caches that a statement may invalidate: DDL → the table-exists cache of this connection, a write to
	 * zzzzsys_nunext_setting → nu_setting_value()'s cache. Looks only at the first word, so a SELECT costs one preg_match.
	 */
	private function noteWrite(string $sql): void
	{
		if (preg_match('/^\s*(?:\/\*.*?\*\/\s*)?([A-Za-z]+)/s', $sql, $m) === 1) $verb = strtoupper($m[1]);
		elseif (str_starts_with(ltrim($sql), '(')) return;      // (SELECT …) UNION (SELECT …)
		else $verb = '';                                        // starts with a "-- comment" line or the like: could be anything
		if ($verb === 'SELECT' || $verb === 'SHOW' || $verb === 'SET' || $verb === 'EXPLAIN') return;
		// SQL Server wraps DDL in a batch ("IF OBJECT_ID('t') IS NOT NULL DROP TABLE t", EXEC sp_rename …): such a statement may change tables too
		if (in_array($verb, ['IF', 'EXEC', 'EXECUTE', 'BEGIN', 'DECLARE'], true)) $verb = '';
		if ($verb === '' || $verb === 'CREATE' || $verb === 'DROP' || $verb === 'RENAME' || $verb === 'ALTER') {
			$this->tableCache = [];
			$this->forgetChanged($sql);
			if (isset($_SESSION[NuSess::ROW_DETAILS_FOUND])) unset($_SESSION[NuSess::ROW_DETAILS_FOUND]);   // NuRowDetails::candidates: tables changed
		}
		if (($verb === '' || stripos($sql, 'zzzzsys_nunext_setting') !== false) && function_exists('nu_setting_forget')) nu_setting_forget();
		// per-request values (NuMemo): a statement that names its tables drops what was read from them; one that does not (CALL, EXEC … – a
		// stored procedure may change anything) drops everything
		NuMemo::$writes++;
		if (in_array($verb, ['INSERT', 'UPDATE', 'DELETE', 'REPLACE', 'TRUNCATE', 'MERGE', 'CREATE', 'DROP', 'RENAME', 'ALTER', 'WITH'], true)) NuMemo::written($sql);
		else NuMemo::forget();
	}

	/**
	 * Named parameters (nuBuilder style: "… VALUES(:id, :name)" with ['id' => …, 'name' => …]) are passed by name,
	 * everything else positionally.
	 */
	private static function bind(string $sql, array $params): array
	{
		if (!$params || array_is_list($params) || str_contains($sql, '?') || !preg_match('/(?<![:\w]):[A-Za-z_]\w*/', $sql)) {
			return array_values($params);
		}
		$out = [];
		foreach ($params as $k => $v) {
			if (is_bool($v)) $v = $v ? 1 : 0;
			$out[(is_string($k) && str_starts_with($k, ':')) ? $k : ':' . $k] = $v;
		}
		return $out;
	}

	public function all(string $sql, array $params = []): array
	{
		return $this->run($sql, $params)->fetchAll();
	}

	public function one(string $sql, array $params = []): ?array
	{
		$row = $this->run($sql, $params)->fetch();
		return $row === false ? null : $row;
	}

	public function value(string $sql, array $params = []): mixed
	{
		$v = $this->run($sql, $params)->fetchColumn();
		return $v === false ? null : $v;
	}

	/** Appends ORDER BY + paging in the dialect of the current driver. */
	public function page(string $sql, array $params, string $orderBy, int $limit, int $offset): array
	{
		return $this->all($this->pageSql($sql, $orderBy, $limit, $offset), $params);
	}

	/**
	 * The same rows one after the other – for exports: PHP holds one row at a time, not an array of all. The query has run when this
	 * returns. SQL Server allows no other query on the connection meanwhile: there the rows are read at once.
	 * @return iterable<array<string, mixed>>
	 */
	public function pageRows(string $sql, array $params, string $orderBy, int $limit): iterable
	{
		$sql = $this->pageSql($sql, $orderBy, $limit, 0);
		return $this->type === 'sqlsrv' ? $this->all($sql, $params) : $this->run($sql, $params);
	}

	private function pageSql(string $sql, string $orderBy, int $limit, int $offset): string
	{
		$limit  = max(1, $limit);
		$offset = max(0, $offset);
		if (trim($orderBy) !== '') $sql .= ' ORDER BY ' . self::uniqueOrder($orderBy);   // '' = no order (MySQL only – NuBrowse)
		$sql   .= $this->type === 'sqlsrv'
			? " OFFSET $offset ROWS FETCH NEXT $limit ROWS ONLY"
			: " LIMIT $limit OFFSET $offset";
		return $sql;
	}

	/**
	 * An ORDER BY list without repeated items: SQL Server refuses "ORDER BY nu_pk, nu_pk" ("A column has been specified more
	 * than once in the order by list"), MySQL ignores it. The first one of an expression counts (ASC / DESC do not make it another).
	 */
	public static function uniqueOrder(string $orderBy): string
	{
		$items = [];
		$depth = 0; $buf = ''; $q = '';
		for ($i = 0, $n = strlen($orderBy); $i < $n; $i++) {
			$c = $orderBy[$i];
			if ($q !== '') { $buf .= $c; if ($c === $q) $q = ''; continue; }
			if ($c === "'" || $c === '"' || $c === '`' || $c === '[') { $q = $c === '[' ? ']' : $c; $buf .= $c; continue; }
			if ($c === '(') $depth++; elseif ($c === ')') $depth--;
			if ($c === ',' && $depth === 0) { $items[] = $buf; $buf = ''; continue; }
			$buf .= $c;
		}
		$items[] = $buf;
		$out = $seen = [];
		foreach ($items as $it) {
			$it = trim($it);
			if ($it === '') continue;
			$key = strtolower((string)preg_replace('/\s+(ASC|DESC)$/i', '', $it));
			$key = (string)preg_replace('/\s+/', ' ', $key);
			if (isset($seen[$key])) continue;
			$seen[$key] = true;
			$out[] = $it;
		}
		return implode(', ', $out);
	}

	public function insert(string $table, array $row): void
	{
		$cols = array_map([self::class, 'word'], array_keys($row));
		$sql  = 'INSERT INTO ' . self::word($table) . ' (' . implode(', ', $cols) . ') VALUES ('
			. implode(', ', array_fill(0, count($cols), '?')) . ')';
		$this->run($sql, $row);
	}

	/**
	 * Rows (all with the same columns) cut into blocks for insertMany(): at most 2000 values and about 1 MB each – SQL Server takes 2100
	 * parameters, MySQL a statement of max_allowed_packet.
	 * @param list<array<string, mixed>> $rows @return list<list<array<string, mixed>>>
	 */
	public static function blocks(array $rows): array
	{
		if (!$rows) return [];
		$max = max(1, intdiv(2000, count(reset($rows))));
		$out = [];
		$cur = [];
		$bytes = 0;
		foreach ($rows as $r) {
			$len = 0;
			foreach ($r as $v) $len += is_string($v) ? strlen($v) : 8;
			if ($cur && (count($cur) >= $max || $bytes + $len > 1048576)) { $out[] = $cur; $cur = []; $bytes = 0; }
			$cur[] = $r;
			$bytes += $len;
		}
		$out[] = $cur;
		return $out;
	}

	/** One INSERT with several rows, all with the columns of the first one (see blocks()). */
	public function insertMany(string $table, array $rows): void
	{
		if (!$rows) return;
		$keys = array_keys(reset($rows));
		$one = '(' . implode(', ', array_fill(0, count($keys), '?')) . ')';
		$params = [];
		foreach ($rows as $r) foreach ($keys as $k) $params[] = $r[$k] ?? null;
		$this->run('INSERT INTO ' . self::word($table) . ' (' . implode(', ', array_map([self::class, 'word'], array_map('strval', $keys))) . ') VALUES '
			. implode(', ', array_fill(0, count($rows), $one)), $params);
	}

	public function update(string $table, array $row, string $pk, string $id): int
	{
		if (!$row) return 0;
		// nuBuilder's own tables: write only what really changed (NULL and '' count as the same) – nuBuilder writes only edited
		// fields, so a save without a change must leave its rows exactly as they were (dev/tests/compat.js meta:*)
		if (self::nuBuilderTable($table) && ($old = $this->one('SELECT * FROM ' . self::word($table) . ' WHERE ' . self::word($pk) . ' = ?', [$id]))) {
			$oldCi = array_change_key_case($old, CASE_LOWER);
			foreach ($row as $col => $v) {
				$k = strtolower((string)$col);
				if (!array_key_exists($k, $oldCi)) continue;
				$o = $oldCi[$k];
				if (!is_scalar($v) && $v !== null) continue;
				if ((string)($o ?? '') === (string)($v ?? '')) unset($row[$col]);
				// a value stored with spaces around it comes back trimmed from the form (nu_post trims) – not a change
				elseif (is_string($o) && is_string($v) && $v !== '' && trim($o) === $v) unset($row[$col]);
				// an untouched multiple select posts '[]' where nuBuilder Forte left the column empty – not a change either
				elseif ($v === '[]' && ($o === null || $o === '')) unset($row[$col]);
			}
			if (!$row) return 0;
		}
		$set = [];
		foreach (array_keys($row) as $col) $set[] = self::word($col) . ' = ?';
		$sql = 'UPDATE ' . self::word($table) . ' SET ' . implode(', ', $set) . ' WHERE ' . self::word($pk) . ' = ?';
		return $this->run($sql, [...array_values($row), $id])->rowCount();
	}

	/**
	 * Columns an editor fills with its own default where nuBuilder Forte left NULL (a switch shown off → '0', a status shown as
	 * Active → '1', an empty graphic → its JSON): while the stored value is NULL and the posted one is that default, the column is
	 * left out, so a save without a change keeps nuBuilder Forte's row as it was (dev/tests/compat.js meta:*).
	 * @param array<string, string> $defaults column => the value the editor shows for NULL
	 */
	public static function keepNull(?array $old, array $row, array $defaults): array
	{
		if (!$old) return $row;
		foreach ($defaults as $col => $def) {
			if (array_key_exists($col, $row) && array_key_exists($col, $old) && $old[$col] === null && (string)($row[$col] ?? '') === (string)$def) unset($row[$col]);
		}
		return $row;
	}

	/** True once a database connection was made in this request (no connection attempt). */
	public static bool $connected = false;
	/** The connection nu_db returns instead of the configured one – the installer's, before nuconfig.php exists (integrity check). */
	public static ?NuDB $override = null;

	/** One of nuBuilder's tables (zzzzsys_…), not nuBuilder Next's own (zzzzsys_nunext_…). */
	public static function nuBuilderTable(string $table): bool
	{
		$t = strtolower(trim($table, '`[]"'));
		return str_starts_with($t, 'zzzzsys_') && !str_starts_with($t, 'zzzzsys_nunext_');
	}

	public function delete(string $table, string $col, string $value): int
	{
		return $this->run('DELETE FROM ' . self::word($table) . ' WHERE ' . self::word($col) . ' = ?', [$value])->rowCount();
	}

	/** SQLite: a transaction of transaction() is BEGIN IMMEDIATE (the write lock at once – a deferred one that reads first and then
	 * writes fails at once with "database is locked" when another request wrote in between; this one waits for the busy timeout). */
	private bool $sqTx = false;

	/** All or nothing: in a transaction – or part of the one that is open already. */
	public function atomic(callable $fn): mixed
	{
		return $this->inTx() ? $fn($this) : $this->transaction($fn);
	}

	/** One row by its key, locked until the transaction ends (SQLite: the transaction holds the whole database anyway). */
	public function lockRow(string $table, string $keyCol, string $key): ?array
	{
		$t = self::ident($table); $k = self::ident($keyCol);
		if ($this->type === 'sqlsrv') return $this->one("SELECT * FROM $t WITH (UPDLOCK, ROWLOCK) WHERE $k = ?", [$key]);
		return $this->one("SELECT * FROM $t WHERE $k = ?" . ($this->type === 'mysql' && $this->inTx() ? ' FOR UPDATE' : ''), [$key]);
	}

	/** Is a transaction open on this connection? */
	public function inTx(): bool
	{
		return $this->sqTx || $this->pdo->inTransaction();
	}

	public function transaction(callable $fn): mixed
	{
		$mark = NuMemo::$writes;
		if ($this->type === 'sqlite') { $this->pdo->exec('BEGIN IMMEDIATE'); $this->sqTx = true; }
		else $this->pdo->beginTransaction();
		try {
			$result = $fn($this);
			if ($this->sqTx) { $this->pdo->exec('COMMIT'); $this->sqTx = false; }
			else $this->pdo->commit();
			return $result;
		} catch (Throwable $e) {
			if ($this->sqTx) { $this->sqTx = false; try { $this->pdo->exec('ROLLBACK'); } catch (Throwable $ig) { nu_ignored($ig, 'sqlite rollback'); } }
			elseif ($this->pdo->inTransaction()) $this->pdo->rollBack();
			if (NuMemo::$writes !== $mark) {                    // something was written and is gone again: so may be what was read after it –
				NuMemo::forget();                               // tables and columns too (SQLite and SQL Server take DDL back)
				$this->tableCache = [];
				unset(self::$columnCache[$this->no]);
			}
			throw $e;
		}
	}

	/**
	 * MySQL / MariaDB with sql_mode NO_BACKSLASH_ESCAPES: a backslash is an ordinary character in strings, so quotes must be
	 * doubled ('') instead of escaped (\'). Read once per connection.
	 */
	public function noBackslashEscapes(): bool
	{
		static $cache = [];
		$k = spl_object_id($this);
		if (!isset($cache[$k])) {
			$cache[$k] = false;
			if ($this->type === 'mysql') {
				try { $cache[$k] = str_contains(strtoupper((string)$this->pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn()), 'NO_BACKSLASH_ESCAPES'); }
				catch (Throwable $ig) { nu_ignored($ig); }
			}
		}
		return $cache[$k];
	}

	/** Text for a quoted SQL string literal ('…') of this database – for code that cannot use parameters (hash variables). */
	public function escapeString(string $v): string
	{
		if ($this->type !== 'mysql' || $this->noBackslashEscapes()) return str_replace("'", "''", $v);
		return addslashes($v);                               // \ ' " NUL – also safe inside "…" strings
	}

	/**
	 * The PDO connection (savepoints and manual transactions, e.g. NuImport; custom pages). Statements sent through it are not seen
	 * by noteWrite(), so from here on nothing is kept in NuMemo for the rest of the request.
	 */
	public function pdo(): PDO
	{
		NuMemo::off();
		// the raw connection goes to code that may expect server-side prepares (custom pages: $nu->db(), "LIMIT ?" with a bound value):
		// from here on this request uses them for everything
		if ($this->emulate) {
			$this->emulate = false;
			$this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
		}
		return $this->pdo;
	}

	/** A quoted string literal of this connection (PDO::quote) – for the few places that build SQL text. */
	public function quote(string $v): string
	{
		// SQLite: written as MySQL writes it – the statement is read by MySQL's string rules on the way (NuSqlite::prepare)
		if ($this->type === 'sqlite') return "'" . str_replace(['\\', "'"], ['\\\\', "''"], $v) . "'";
		return (string)$this->pdo->quote($v);
	}

	/** A statement that only changes the connection itself (SET time_zone …) – no data: not a write, no demo check. */
	public function session(string $sql): void
	{
		$this->pdo->exec($sql);
	}

	/** Runs SQL without parameters (DDL, install scripts). */
	public function exec(string $sql): int
	{
		NuDemo::check($sql);
		$this->noteWrite($sql);
		if ($this->type === 'sqlite') $sql = NuSqlite::prepare($this, $sql, fn(string $q) => $this->pdo->exec($q));
		$t = hrtime(true);
		$n = (int)$this->pdo->exec($sql);
		self::$statements++;
		self::$nanos += hrtime(true) - $t;
		return $n;
	}

	/**
	 * Runs $fn inside a transaction that is always rolled back, with a time limit per statement – for queries typed by a user
	 * (SQL builder preview). MySQL / MariaDB: START TRANSACTION READ ONLY (writes fail), max_execution_time (MySQL, SELECT) or
	 * max_statement_time (MariaDB); SQL Server: BEGIN TRAN … ROLLBACK and the query timeout of the driver.
	 * Inside a running transaction (e.g. an access condition checked during a save): a SAVEPOINT that is rolled back – a new
	 * START TRANSACTION would commit the running one in MySQL (the save wrote half, its ROLLBACK then hit nothing).
	 */
	public function readOnly(callable $fn, int $seconds = 15): mixed
	{
		// SQL typed by users: server-side prepares as before
		if ($this->emulated()) return $this->native(fn () => $this->readOnly($fn, $seconds));
		static $depth = 0;
		$mark = NuMemo::$writes;                                // a write that gets rolled back here: what was read after it is forgotten
		if ($this->inTx()) {
			$sp = 'nu_ro_' . (++$depth);
			$this->pdo->exec($this->savepointSql($sp));
			try {
				return $fn($this);
			} finally {
				$depth--;
				try {
					if ($this->type === 'sqlsrv') $this->pdo->exec("ROLLBACK TRANSACTION $sp");
					else { $this->pdo->exec("ROLLBACK TO SAVEPOINT $sp"); $this->pdo->exec("RELEASE SAVEPOINT $sp"); }
				} catch (Throwable $e) {
					error_log('nuBuilder Next readOnly savepoint: ' . $e->getMessage());
				}
				if (NuMemo::$writes !== $mark) NuMemo::forget();
			}
		}
		$restore = [];
		try {
			if ($this->type === 'mysql') {
				foreach (['max_execution_time' => $seconds * 1000, 'max_statement_time' => $seconds] as $var => $val) {
					try {
						$old = $this->pdo->query("SELECT @@SESSION.$var")->fetchColumn();
						$this->pdo->exec("SET SESSION $var = $val");
						$restore[$var] = $old;
					} catch (Throwable) {
						// the other server has the other variable
					}
				}
				$this->pdo->exec('START TRANSACTION READ ONLY');
			} elseif ($this->type === 'sqlsrv') {
				if (defined('PDO::SQLSRV_ATTR_QUERY_TIMEOUT')) {
					$restore['timeout'] = $this->pdo->getAttribute(PDO::SQLSRV_ATTR_QUERY_TIMEOUT);
					$this->pdo->setAttribute(PDO::SQLSRV_ATTR_QUERY_TIMEOUT, $seconds);
				}
				$this->pdo->beginTransaction();
			} else {
				$this->pdo->beginTransaction();
				$this->pdo->exec('PRAGMA query_only = ON');            // SQLite: writes refused, as READ ONLY on MySQL
				$restore['query_only'] = 'OFF';
			}
			return $fn($this);
		} finally {
			try { if ($this->type === 'mysql') $this->pdo->exec('ROLLBACK'); elseif ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (Throwable $ig) { nu_ignored($ig); }
			if (NuMemo::$writes !== $mark) NuMemo::forget();
			foreach ($restore as $var => $old) {
				try {
					if ($var === 'timeout') $this->pdo->setAttribute(PDO::SQLSRV_ATTR_QUERY_TIMEOUT, (int)$old);
					elseif ($var === 'query_only') $this->pdo->exec('PRAGMA query_only = OFF');
					elseif (is_numeric($old)) $this->pdo->exec("SET SESSION $var = " . (0 + $old));
				} catch (Throwable $ig) { nu_ignored($ig); }
			}
		}
	}

	/** @var array<string, bool> table-exists answers of this connection (a page asked the catalogue 12–30 times) */
	private array $tableCache = [];

	public function tableExists(string $table): bool
	{
		$key = strtolower($table);
		if ($this->tableCache === []) {                          // the first question loads the whole list – one query instead of ~20
			$this->tableCache = ['' => true];
			try {
				foreach ($this->tableNames() as $t) $this->tableCache[strtolower($t)] = true;
			} catch (Throwable) {
				return $this->tableCache[$key] = $this->tableExistsNow($table);
			}
		}
		return $this->tableCache[$key] ??= $this->tableExistsNow($table);
	}

	/** @return list<string> every table (and view) of the connected database */
	public function tableNames(): array
	{
		$rows = match ($this->type) {
			'mysql'  => $this->all('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE()'),
			'sqlsrv' => $this->all('SELECT TABLE_NAME AS t FROM INFORMATION_SCHEMA.TABLES'),
			default  => $this->all("SELECT name AS t FROM sqlite_master WHERE type IN ('table', 'view')"),
		};
		return array_map(static fn($r) => (string)($r['t'] ?? $r['T'] ?? reset($r)), $rows);
	}

	private function tableExistsNow(string $table): bool
	{
		return (bool)match ($this->type) {
			'mysql'  => $this->value('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$table]),
			'sqlsrv' => $this->value('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = ?', [$table]),
			default  => $this->value("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]),
		};
	}

	public function lastInsertId(): string
	{
		if ($this->type === 'sqlsrv') {
			$id = $this->value('SELECT CAST(@@IDENTITY AS VARCHAR(40))');      // session scope: survives separate prepared statements
			if ($id !== null) return (string)$id;
		}
		return (string)$this->pdo->lastInsertId();
	}

	/**
	 * Columns of a table: name => ['type' => data type, 'auto' => identity/auto_increment, 'numeric' => bool, 'temporal' => bool].
	 * Names are returned as stored; lookups should use the lower-case key map from columnMap().
	 */
	private static array $columnCache = [];

	/** Number of this connection: the same table name on two connections (copying an application) is two tables. */
	private int $no = 0;
	private static int $connections = 0;

	/** The columns of a table were changed another way than by a CREATE / ALTER / DROP / RENAME through run() – on every connection. */
	public static function forgetColumns(string $table): void
	{
		if ($table === '') { self::$columnCache = []; return; }     // '' = all tables (Reset database)
		foreach (array_keys(self::$columnCache) as $no) unset(self::$columnCache[$no][strtolower($table)]);
	}

	/** A statement of this connection changed tables: what was read about the one it names, or about all when that is not clear. */
	private function forgetChanged(string $sql): void
	{
		if (preg_match('/^\s*(?:CREATE|ALTER|DROP)\s+(?:OR\s+REPLACE\s+)?(?:DEFINER\s*=\s*\S+\s+)?(?:UNIQUE\s+|FULLTEXT\s+)?(?:INDEX|TRIGGER|PROCEDURE|FUNCTION|EVENT|USER)\b/i', $sql) === 1) return;
		if (preg_match('/^\s*(?:CREATE|ALTER|DROP)\s+(?:OR\s+REPLACE\s+)?(?:TEMPORARY\s+)?(?:TABLE|VIEW)\s+(?:IF\s+(?:NOT\s+)?EXISTS\s+)?[`"\[]?(\w+)[`"\]]?\s*(?![.,\w])/i', $sql, $m)
			&& preg_match('/\bRENAME\s+(?!COLUMN\b)/i', $sql) !== 1) unset(self::$columnCache[$this->no][strtolower($m[1])]);
		else unset(self::$columnCache[$this->no]);
	}

	public function columns(string $table): array
	{
		$key = strtolower($table);
		if (isset(self::$columnCache[$this->no][$key])) return self::$columnCache[$this->no][$key];

		$rows = match ($this->type) {
			'mysql'  => $this->all("SELECT COLUMN_NAME AS n, DATA_TYPE AS t, EXTRA AS x, CHARACTER_MAXIMUM_LENGTH AS l, IS_NULLABLE AS u FROM information_schema.COLUMNS
				WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION", [$table]),
			'sqlsrv' => $this->sqlsrvColumns($table),
			default  => array_map(static fn($r) => ['n' => $r['name'], 't' => strtolower((string)preg_replace('/\s*\(.*$/', '', (string)$r['type'])),
				'x' => $r['auto'] ? 'auto_increment' : '', 'l' => preg_match('/\((\d+)\)/', (string)$r['type'], $m) ? (int)$m[1] : null, 'u' => $r['notnull'] ? 'NO' : 'YES'],
				$this->sqliteColumns($table)),
		};

		$cols = [];
		foreach ($rows as $r) $cols[(string)$r['n']] = self::columnInfo($r);
		return self::$columnCache[$this->no][$key] = $cols;
	}

	/**
	 * SQL Server: a table of the same name may exist in several schemas – the one a statement without schema means (OBJECT_ID resolves it
	 * the same way); all of them only when the server does not say.
	 */
	private function sqlsrvColumns(string $table): array
	{
		$sql = "SELECT c.COLUMN_NAME AS n, c.DATA_TYPE AS t,
			CASE WHEN COLUMNPROPERTY(OBJECT_ID(QUOTENAME(c.TABLE_SCHEMA) + '.' + QUOTENAME(c.TABLE_NAME)), c.COLUMN_NAME, 'IsIdentity') = 1 THEN 'auto_increment' ELSE '' END AS x,
			c.CHARACTER_MAXIMUM_LENGTH AS l, c.IS_NULLABLE AS u
			FROM INFORMATION_SCHEMA.COLUMNS c WHERE c.TABLE_NAME = ?";
		return $this->all($sql . " AND OBJECT_ID(QUOTENAME(c.TABLE_SCHEMA) + '.' + QUOTENAME(c.TABLE_NAME)) = OBJECT_ID(QUOTENAME(?)) ORDER BY c.ORDINAL_POSITION", [$table, $table])
			?: $this->all($sql . ' ORDER BY c.ORDINAL_POSITION', [$table]);
	}

	/** SQLite: table_info + auto – only a single INTEGER key numbers itself, not part of a key of several columns nor a table WITHOUT ROWID. */
	private function sqliteColumns(string $table): array
	{
		$rows = $this->all('PRAGMA table_info(' . self::word($table) . ')');
		$keys = array_filter($rows, static fn(array $r): bool => (int)$r['pk'] > 0);
		$one = count($keys) === 1 && strtolower(trim((string)reset($keys)['type'])) === 'integer'
			&& preg_match('/\bWITHOUT\s+ROWID\b[^)]*$/i', (string)$this->value("SELECT sql FROM sqlite_master WHERE type = 'table' AND LOWER(name) = LOWER(?)", [$table])) !== 1;
		foreach ($rows as $i => $r) $rows[$i]['auto'] = $one && (int)$r['pk'] > 0;
		return $rows;
	}

	/** One entry of columns(): row with n (name), t (type), x (auto_increment), l (length). */
	private static function columnInfo(array $r): array
	{
		$t = strtolower((string)$r['t']);
		return [
			'type'     => $t,
			'auto'     => str_contains(strtolower((string)$r['x']), 'auto_increment'),
			'numeric'  => (bool)preg_match('/int|dec|num|float|double|real|money|bit/', $t),
			'temporal' => (bool)preg_match('/date|time|year/', $t),
			'length'   => isset($r['l']) && (int)$r['l'] > 0 ? (int)$r['l'] : null,   // characters of text columns
			'nullable' => strtoupper((string)($r['u'] ?? 'YES')) !== 'NO',
		];
	}

	/** Before a loop over many tables: reads the columns of all of them with one statement per 500 (MySQL / MariaDB; elsewhere columns() asks per table). */
	public function primeColumns(array $tables): void
	{
		if ($this->type !== 'mysql') return;
		$want = [];
		foreach ($tables as $t) if (!isset(self::$columnCache[$this->no][strtolower((string)$t)])) $want[strtolower((string)$t)] = (string)$t;
		if (count($want) < 3) return;
		foreach (array_chunk($want, 500, true) as $chunk) {
			$found = [];
			foreach ($this->all('SELECT TABLE_NAME AS tb, COLUMN_NAME AS n, DATA_TYPE AS t, EXTRA AS x, CHARACTER_MAXIMUM_LENGTH AS l, IS_NULLABLE AS u FROM information_schema.COLUMNS
				WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (' . implode(', ', array_fill(0, count($chunk), '?')) . ') ORDER BY TABLE_NAME, ORDINAL_POSITION', array_values($chunk)) as $r) {
				// two tables may differ only in upper / lower case (Linux): the first one asked for counts, as in columns()
				if (($chunk[strtolower((string)$r['tb'])] ?? '') !== '') $found[(string)$r['tb']][(string)$r['n']] = self::columnInfo($r);
			}
			foreach ($chunk as $key => $t) {
				$hit = $found[$t] ?? null;
				if ($hit === null) foreach ($found as $name => $c) if (strtolower((string)$name) === $key) { $hit = $c; break; }
				if ($hit !== null) self::$columnCache[$this->no][$key] = $hit;
			}
		}
	}

	public static function ident(string $s): string
	{
		if (!preg_match('/^[A-Za-z_][A-Za-z0-9_$]*(\.[A-Za-z_][A-Za-z0-9_$]*)?$/', $s)) throw new RuntimeException("Invalid identifier '$s'");
		return $s;
	}

	// ----------------------------------------------------------------- value helpers

	/** 'Y-m-d' → datetime literal the driver parses unambiguously (MSSQL DATEFORMAT safe). */
	public function datetime(string $ymd): string
	{
		return $this->type === 'sqlsrv' ? $ymd . 'T00:00:00' : $ymd . ' 00:00:00';
	}

	// ----------------------------------------------------------------- SQL that differs between MySQL and SQL Server (code review R8)
	// The recurring branches on $this->type in one place. SQLite (unit tests only) follows MySQL where it understands the same.

	/** Date and time as a parameter value the driver parses unambiguously ('Y-m-d H:i:s', SQL Server 'Y-m-d\TH:i:s'); default now. */
	public function stamp(?int $ts = null): string
	{
		return date($this->type === 'sqlsrv' ? 'Y-m-d\TH:i:s' : 'Y-m-d H:i:s', $ts ?? time());
	}

	/** Options after CREATE TABLE … ( … ): MySQL's engine / character set, nothing elsewhere. */
	public function tableOptions(): string
	{
		return $this->type === 'mysql' ? NuDDL::mysqlTableOptions() : '';
	}

	/** An expression as text (search, filters, comparisons of mixed types). */
	public function castText(string $expr): string
	{
		return $this->type === 'sqlsrv' ? "CAST(($expr) AS NVARCHAR(4000))" : "CAST(($expr) AS CHAR)";
	}

	/** One value of a JSON column as text – NULL when the column holds no valid JSON. $path without '$.', e.g. 'nunext.team'. */
	public function jsonText(string $column, string $path): string
	{
		$p = "'$." . str_replace("'", "''", $path) . "'";
		return match ($this->type) {
			'sqlsrv' => "CASE WHEN ISJSON($column) = 1 THEN JSON_VALUE($column,$p) END",
			default  => "CASE WHEN $column IS NOT NULL AND $column <> '' AND JSON_VALID($column) THEN JSON_UNQUOTE(JSON_EXTRACT($column,$p)) END",
		};
	}

	/** The first $n rows of a SELECT (wrapped as a derived table – the SELECT itself may not end in ORDER BY on SQL Server). */
	public function firstRows(string $select, int $n): string
	{
		$n = max(0, $n);
		return $this->type === 'sqlsrv' ? "SELECT TOP $n * FROM ($select) nuFirst" : "SELECT * FROM ($select) nuFirst LIMIT $n";
	}

	/** What goes after the ORDER BY of a SELECT to keep its first $n rows (SQL Server needs that ORDER BY). */
	public function limitTail(int $n): string
	{
		$n = max(0, $n);
		return $this->type === 'sqlsrv' ? " OFFSET 0 ROWS FETCH NEXT $n ROWS ONLY" : " LIMIT $n";
	}

	/** ALTER TABLE … ADD [COLUMN] – SQL Server has no word COLUMN there. $table / $column as they go into the SQL. */
	public function addColumnSql(string $table, string $column, string $type): string
	{
		return "ALTER TABLE $table ADD " . ($this->type === 'sqlsrv' ? '' : 'COLUMN ') . "$column $type";
	}

	/** DROP TABLE IF EXISTS – on SQL Server with OBJECT_ID, which every version knows. */
	public function dropTableSql(string $table): string
	{
		return $this->type === 'sqlsrv' ? "IF OBJECT_ID('$table') IS NOT NULL DROP TABLE $table" : "DROP TABLE IF EXISTS $table";
	}

	/** A name quoted for this database ([x], `x`, "x") after the check of ident(). */
	public function quoteName(string $name): string
	{
		$n = self::ident($name);
		return $this->type === 'sqlsrv' ? "[$n]" : "`$n`";
	}

	/** Bytes of a column's value as text (for SUM: a large integer). $type: data type from columns(). */
	public function byteLength(string $column, string $type = ''): string
	{
		return match ($this->type) {
			'sqlsrv' => "CAST(DATALENGTH($column) AS BIGINT)" . (in_array(strtolower($type), ['nchar', 'nvarchar', 'ntext'], true) ? ' / 2' : ''),
			'sqlite' => "LENGTH(CAST($column AS BLOB))",
			default  => "OCTET_LENGTH($column)",
		};
	}

	/** Savepoints: one statement each. */
	public function savepointSql(string $name): string { return $this->type === 'sqlsrv' ? "SAVE TRANSACTION $name" : "SAVEPOINT $name"; }
	public function rollbackToSql(string $name): string { return $this->type === 'sqlsrv' ? "ROLLBACK TRANSACTION $name" : "ROLLBACK TO SAVEPOINT $name"; }

	/** Name of the database product for texts (AI prompts, dump headers). */
	public function label(): string
	{
		return match ($this->type) { 'sqlsrv' => 'SQL Server', 'sqlite' => 'SQLite', default => 'MySQL / MariaDB' };
	}

	/**
	 * Equal text of two columns from tables that may have different collations (e.g. nuBuilder's zzzzsys_user in utf8mb4_general_ci,
	 * nuBuilder Next's own tables in utf8mb4_unicode_ci): MySQL compares the bytes, SQL Server the database's collation.
	 */
	public function sameText(string $a, string $b): string
	{
		return match ($this->type) {
			'mysql'  => "CAST($a AS BINARY) = CAST($b AS BINARY)",
			'sqlsrv' => "$a COLLATE DATABASE_DEFAULT = $b COLLATE DATABASE_DEFAULT",
			default  => "$a = $b",
		};
	}

	/** @var array<string, array{0: string, 1: string}|null> "table.column" => [character set, collation] (null = not found) */
	private static array $collCache = [];

	/**
	 * Like sameText(), but an index on $a (a column of nuBuilder Next's own table $table) stays usable (review B1): only the other
	 * side is converted to $a's character set and collation. sameText() casts both sides to BINARY, which no index can use – the users
	 * list sorted by "Last login" took 39 s with 500 users and 200,000 log rows, 0.03 s this way. Unknown column: sameText().
	 */
	public function sameTextOn(string $a, string $b, string $table, string $column): string
	{
		$k = strtolower($table . '.' . $column);
		if (!array_key_exists($k, self::$collCache)) {
			self::$collCache[$k] = null;
			try {
				if ($this->type === 'mysql') {
					$r = $this->one('SELECT CHARACTER_SET_NAME AS cs, COLLATION_NAME AS co FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $column]);
					if ($r && preg_match('/^\w+$/', (string)$r['cs']) && preg_match('/^\w+$/', (string)$r['co'])) self::$collCache[$k] = [(string)$r['cs'], (string)$r['co']];
				} elseif ($this->type === 'sqlsrv') {
					$co = (string)$this->value('SELECT collation_name FROM sys.columns WHERE object_id = OBJECT_ID(?) AND name = ?', [$table, $column]);
					if (preg_match('/^\w+$/', $co)) self::$collCache[$k] = ['', $co];
				}
			} catch (Throwable) {
				self::$collCache[$k] = null;
			}
		}
		$c = self::$collCache[$k];
		if ($c === null) return $this->sameText($a, $b);
		return match ($this->type) {
			'mysql'  => "$a = CONVERT($b USING {$c[0]}) COLLATE {$c[1]}",
			'sqlsrv' => "$a = $b COLLATE {$c[1]}",
			default  => "$a = $b",
		};
	}

	/** LIKE pattern for "contains", to be used with  LIKE ? ESCAPE '!'  (works on all drivers). */
	public static function like(string $s): string
	{
		return '%' . self::likeRaw($s) . '%';
	}

	/** The text with LIKE's wildcards escaped (ESCAPE '!'), without the % around it (starts with / ends with). */
	public static function likeRaw(string $s): string
	{
		return str_replace(['!', '%', '_', '['], ['!!', '!%', '!_', '!['], $s);
	}
}

/**
 * Values that several parts of one page ask the database for (performance review): the signed-in user's row, the rights
 * rows of an access level, a user's permission items, the code of a form event … – read once per request and connection.
 * Every entry names the tables it comes from. A statement that changes data and goes through NuDB (run / exec – also nuRunQuery of
 * form code) drops the entries of every table it names; a rollback drops all of them; once the raw PDO connection was handed out
 * (NuDB::pdo – custom pages, imports) nothing is kept any more. Other requests are not seen, as with any value read earlier in a page.
 */
final class NuMemo
{
	/** @var array<string, array{0: list<string>, 1: mixed}> key => [tables, value] */
	private static array $data = [];
	/** @var array<string, true> lower-case table names the entries depend on */
	private static array $tables = [];
	private static bool $off = false;
	/** Statements that were not plain reads so far (NuDB::noteWrite) – a rollback forgets everything only when it took some back. */
	public static int $writes = 0;

	/**
	 * @template T
	 * @param list<string> $tables lower-case table names the value is read from
	 * @param callable(): T $load
	 * @return T
	 */
	public static function get(string $key, array $tables, callable $load): mixed
	{
		if (self::$off) return $load();
		$k = spl_object_id(nu_db()) . '|' . $key;
		if (array_key_exists($k, self::$data)) return self::$data[$k][1];
		$v = $load();
		if (self::$off) return $v;                              // the loader itself took the raw connection
		self::$data[$k] = [$tables, $v];
		foreach ($tables as $t) self::$tables[$t] = true;
		return $v;
	}

	/** Keeps a value that was read another way (several rows in one statement – NuLookup::prime). */
	public static function put(string $key, array $tables, mixed $value): void
	{
		if (self::$off) return;
		self::$data[spl_object_id(nu_db()) . '|' . $key] = [$tables, $value];
		foreach ($tables as $t) self::$tables[$t] = true;
	}

	/** A value kept under this key into $value: true when there is one (for code that builds the value in several steps – see keep()). */
	public static function find(string $key, mixed &$value): bool
	{
		$k = spl_object_id(nu_db()) . '|' . $key;
		if (self::$off || !array_key_exists($k, self::$data)) return false;
		$value = self::$data[$k][1];
		return true;
	}

	/** Keeps a value and gives it back: `return NuMemo::keep('x', ['table'], $value);` */
	public static function keep(string $key, array $tables, mixed $value): mixed
	{
		self::put($key, $tables, $value);
		return $value;
	}

	/** Is a value kept under this key? (null is a value too) */
	public static function has(string $key): bool
	{
		return !self::$off && array_key_exists(spl_object_id(nu_db()) . '|' . $key, self::$data);
	}

	/**
	 * A statement that is not a plain read went through NuDB: forget what was read from the tables it names. The table name '*' stands
	 * for "any table" (values of queries the application wrote – a lookup's list): dropped by every such statement.
	 */
	public static function written(string $sql): void
	{
		if (!self::$data) return;
		$low = strtolower($sql);
		$hit = [];
		foreach (self::$tables as $t => $_) if ($t === '*' || str_contains($low, $t)) $hit[$t] = true;
		if (!$hit) return;
		foreach (self::$data as $k => [$tables]) {
			foreach ($tables as $t) if (isset($hit[$t])) { unset(self::$data[$k]); break; }
		}
	}

	public static function forget(): void
	{
		self::$data = [];
	}

	/** Forgets one value (a change made another way than through NuDB, e.g. a cache file or another connection). */
	public static function drop(string $key): void
	{
		if (self::$data) unset(self::$data[spl_object_id(nu_db()) . '|' . $key]);
	}

	/** Nothing is kept from now on (the raw connection is in other hands). */
	public static function off(): void
	{
		self::$off = true;
		self::$data = [];
	}

	/** Starts over (tests; a command line job that begins a new piece of work). */
	public static function reset(): void
	{
		self::$off = false;
		self::$data = [];
		self::$tables = [];
	}
}
