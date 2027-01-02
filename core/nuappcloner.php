<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * App cloner (globeadmin, Admin tools → App cloner) – nuBuilder's "Application Cloner", adapted.
 * Copies the whole application: database (tables, views, data, functions, procedures, triggers, events) into another MySQL /
 * MariaDB database – or into an SQL file to download – and the nuBuilder folder (with nuBuilder Next) into another folder,
 * with the database settings changed in the copied nuconfig.php files. A dry run shows what would happen.
 *
 * Improvements over nuBuilder's cloner:
 *   - safety: never the source database itself, never a target folder inside the source folder (endless copy) or the source
 *     inside the target, a folder is only emptied when "empty it" is chosen, nothing outside the target is deleted;
 *   - DEFINER=… is removed from views, routines, triggers and events (the target user may differ – otherwise they fail);
 *   - views are created in dependency order (a view that uses another view comes after it);
 *   - data is read in pages and written in batches (no whole table in memory), binary data stays binary;
 *   - MySQL / MariaDB (ideas from mysqldump – no code taken over): all tables are read in one consistent snapshot
 *     (START TRANSACTION WITH CONSISTENT SNAPSHOT – a save during the clone cannot leave an order without its items), each table is
 *     streamed with one unbuffered SELECT (no LIMIT/OFFSET pages that get slower towards the end), INSERT batches are limited by
 *     size as well (about 1 MB, below max_allowed_packet – large BLOBs no longer break the clone or the import), TIMESTAMP values
 *     are read and written in UTC (time_zone '+00:00' – no shift between servers in different time zones), the rows of a table
 *     are written in one transaction, and the SQL file wraps each table in autocommit=0 … COMMIT and DISABLE / ENABLE KEYS;
 *   - "Add to an existing database" (CREATE … IF NOT EXISTS) besides "stop when it is not empty" and "empty it first";
 *   - the same login as this database can be used; the target password is never stored;
 *   - the SQL file is streamed (large databases), with DELIMITER blocks for routines, triggers and events;
 *   - record counts of source and target are compared at the end; nuBuilder Next's own nuconfig.php is changed too;
 *   - the log is shown while it runs;
 *   - SQL Server (sqlsrv) as well: the structure is read from the system catalog (sys.tables, sys.columns, sys.indexes, sys.sql_modules …)
 *     – columns with IDENTITY, defaults, computed columns, primary key, unique / check constraints, indexes; foreign keys are added after
 *     the data; views, functions, procedures and DML triggers from their definition; data in batches within SQL Server's limits (1000 rows,
 *     2100 parameters), IDENTITY_INSERT, binary as 0x…; the SQL file uses GO between batches. SQL Server has no events; INSERT only.
 */
final class NuAppCloner
{
	/** Parts: key => [label key, group] */
	public const PARTS = [
		'sys_struct' => 'ac_p_sys_struct', 'user_struct' => 'ac_p_user_struct',
		'sys_rows' => 'ac_p_sys_rows', 'app_rows' => 'ac_p_app_rows', 'user_rows' => 'ac_p_user_rows',
		'functions' => 'ac_p_functions', 'procedures' => 'ac_p_procedures', 'triggers' => 'ac_p_triggers', 'events' => 'ac_p_events',
	];
	public const DEFAULT_EXCLUDES = ['.git', '.svn', 'node_modules', '_backup', 'nunext/_backup', 'temp', 'tmp'];
	/** Rows that do not belong into a copy: logged-in sessions and one-time tokens (password reset links …) – the tables are created. */
	public const SESSION_TABLES = ['zzzzsys_session', 'zzzzsys_nunext_session', 'zzzzsys_nunext_token'];
	private const BATCH = 500;
	/** MySQL column types written as plain numbers in the SQL file, when the value looks like one (else quoted as before). */
	private const NUMERIC = ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint', 'decimal', 'numeric', 'float', 'double', 'real'];
	private const NUMBER = '/^-?\d+(\.\d+)?([eE][+-]?\d+)?$/';
	/** Rows per INSERT of the SQL file (the size limit below usually comes first). */
	private const BATCH_EXPORT = 10000;
	/** Size of one INSERT (bytes) – as mysqldump's net_buffer_length; in a direct copy at most half of the target's max_allowed_packet. */
	private const BATCH_BYTES = 1048576;
	/** SQL file: a COMMIT after about this many bytes of INSERTs within one table (as myloader's --max-transaction-size) – a large
	 *  table is no longer imported in one huge transaction. */
	private const COMMIT_BYTES = 10485760;

	private NuDB $src;
	private PDO $s;
	private ?PDO $t = null;
	private array $o;
	private $log;                 // callable(string $line, string $kind)
	private $out;                 // callable(string $sql) – SQL file
	private array $stats = ['tables' => 0, 'views' => 0, 'rows' => 0, 'functions' => 0, 'procedures' => 0, 'triggers' => 0, 'events' => 0, 'files' => 0, 'bytes' => 0];
	private array $warnings = [];
	/** Rows written per table: stored with a backup, compared after a restore. @var array<string, int> */
	private array $counts = [];
	private string $srcDb = '';
	/** SQL Server instead of MySQL / MariaDB (source and target are the same kind). */
	private bool $ms = false;
	/** SQLite source: the whole database goes into a MySQL / MariaDB database (as its dump) or another SQLite file (a copy). */
	private bool $sq = false;
	private static bool $brackets = false;
	private string $srcCollation = '';
	/** MariaDB sequences of the source (TABLE_TYPE SEQUENCE): created with CREATE SEQUENCE + SETVAL, no rows copied. */
	private array $sequences = [];
	/** Tables that could not be created in the target: their rows are left out. */
	private array $failed = [];
	/** MySQL: source read in a consistent snapshot / session time zone of the source connection before the run (restored at the end). */
	private bool $snapshot = false;
	private ?string $srcTz = null;
	/** MySQL: sql_mode, client / result character set and collation of the source connection before the run. @var array<int, string>|null */
	private ?array $srcSession = null;
	/** What could not be exported (no right to read it, a kind the export does not know): "TYPE name". @var list<string> */
	private array $missing = [];
	/** Longest statement written (bytes): the restore compares it with max_allowed_packet before it drops anything. */
	private int $maxStatement = 0;
	private int $maxBytes = self::BATCH_BYTES;
	/** compare() found tables whose row counts differ. */
	private bool $countMismatch = false;
	/** Tables whose history goes along (history()). @var array<string, true> */
	private array $versioned = [];

	public function __construct(NuDB $src, array $options)
	{
		$this->src = $src;
		$this->s   = $src->pdo();
		$this->o   = $options + ['target' => [], 'create_db' => true, 'db_mode' => 'fail', 'parts' => [], 'tables' => null, 'insert' => 'INSERT',
			'files' => false, 'source_path' => '', 'target_path' => '', 'file_mode' => 'fail', 'excludes' => self::DEFAULT_EXCLUDES, 'dry' => false, 'export' => false, 'skip_sessions' => true,
			'skip_rows' => [], 'title' => ''];   // skip_rows: tables created without their rows (backup "without logs"); title: first line of the SQL file
		$this->ms = $src->type === 'sqlsrv';
		$this->sq = $src->type === 'sqlite';
		self::$brackets = $this->ms;
		$this->srcDb = $this->sq ? basename((string)nu_cfg('nuConfigDBName'))
			: (string)$this->s->query($this->ms ? 'SELECT DB_NAME()' : 'SELECT DATABASE()')->fetchColumn();
		if ($this->ms) $this->srcCollation = (string)$this->s->query("SELECT CONVERT(nvarchar(128), DATABASEPROPERTYEX(DB_NAME(), 'Collation'))")->fetchColumn();
	}

	// ================================================================== information for the page

	/** Tables and views of this database: [name, type (TABLE|VIEW), rows (estimate), system]. */
	public static function objects(NuDB $db): array
	{
		$out = [];
		if ($db->type === 'sqlite') {
			foreach ($db->all("SELECT name AS n, type AS t FROM sqlite_master WHERE type IN ('table', 'view') AND name NOT LIKE 'sqlite!_%' ESCAPE '!' ORDER BY name") as $r) {
				$n = (string)$r['n'];
				$out[] = ['name' => $n, 'type' => strtoupper((string)$r['t']), 'rows' => 0, 'system' => str_starts_with($n, 'zzzzsys')];
			}
			return $out;
		}
		if ($db->type === 'sqlsrv') {                                         // own schema (usually dbo), no system objects
			foreach ($db->all("SELECT o.name n, CASE o.type WHEN 'V' THEN 'VIEW' ELSE 'TABLE' END t, (SELECT SUM(p.rows) FROM sys.partitions p WHERE p.object_id = o.object_id AND p.index_id IN (0, 1)) r
				FROM sys.objects o WHERE o.type IN ('U', 'V') AND o.schema_id = SCHEMA_ID() AND o.is_ms_shipped = 0 ORDER BY o.name") as $r) {
				$n = (string)$r['n'];
				if (str_starts_with($n, '___nu')) continue;
				$out[] = ['name' => $n, 'type' => $r['t'], 'rows' => (int)$r['r'], 'system' => str_starts_with($n, 'zzzzsys')];
			}
			return $out;
		}
		foreach ($db->all("SELECT TABLE_NAME n, TABLE_TYPE t, TABLE_ROWS r FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME") as $r) {
			$n = (string)$r['n'];
			if (str_starts_with($n, '___nu')) continue;                 // nuBuilder's temporary tables
			$out[] = ['name' => $n, 'type' => $r['t'] === 'VIEW' ? 'VIEW' : ($r['t'] === 'SEQUENCE' ? 'SEQUENCE' : 'TABLE'), 'rows' => (int)$r['r'], 'system' => str_starts_with($n, 'zzzzsys')];
		}
		return $out;
	}

	/** Character set and collation of this database. */
	public static function charset(NuDB $db): array
	{
		if ($db->type === 'sqlsrv') return ['', (string)$db->value("SELECT CONVERT(nvarchar(128), DATABASEPROPERTYEX(DB_NAME(), 'Collation'))")];
		if ($db->type === 'sqlite') return ['utf8mb4', 'utf8mb4_unicode_ci'];   // for a MySQL / MariaDB target
		$r = $db->one('SELECT DEFAULT_CHARACTER_SET_NAME c, DEFAULT_COLLATION_NAME l FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = DATABASE()');
		return [(string)($r['c'] ?? 'utf8mb4'), (string)($r['l'] ?? 'utf8mb4_unicode_ci')];
	}

	// ================================================================== run

	/** @param callable $log fn(string line, string kind: info|ok|warn|step) · $out fn(string sql) for the SQL file */
	public function run(callable $log, ?callable $out = null): array
	{
		$this->log = $log;
		$this->out = $out;
		$start = microtime(true);
		$this->validate();
		$this->checkFolder();                                        // before anything is written: a refused job leaves both targets as they are
		$parts = array_flip($this->o['parts']);
		$real = !$this->o['dry'] && !$this->o['export'];

		if (!$this->o['parts']) $this->say(t('ac_no_db'));           // files only: no database is opened for writing, emptied or changed
		elseif ($this->sq) $this->runSqlite();
		else {
			if (!$this->o['export']) $this->prepareTarget();
			else $this->emitHeader();
			$this->beginSource();
			try {
				$this->runParts($parts);
			} finally {
				$this->endSource();
			}
		}

		// a test copy reaches nobody: its e-mails go to the test address, no push messages, no webhooks – before the files make it usable, each
		// on its own, so that one that fails does not stop the others. Not when moving this installation to MySQL (the same installation)
		if ($real && $this->o['parts'] && empty($this->o['move'])) $this->protectCopy();
		if ($this->o['files'] && !$this->o['export']) $this->copyFiles();
		// page forms: their folders are files – without the file copy they must be copied by FTP (secrets.php never goes along)
		try {
			if ((!$this->o['files'] || $this->o['export']) && (int)nu_db()->value("SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_type = 'page'")) $this->warn(t('ac_page_folders', NuPage::shownFolder('')));
		} catch (Throwable $ig) { nu_ignored($ig); }

		if ($this->kept) $this->say(t('ac_kept', implode(', ', $this->kept)));
		$secs = round(microtime(true) - $start, 1);
		if ($this->unsafe) $this->say(t('ac_not_ready', implode(', ', $this->unsafe)), 'error');
		elseif ($this->warnings) $this->say(t('ac_done_warn', $secs, count($this->warnings)), 'warn');
		else $this->say(t('ac_done_in', $secs), 'ok');
		if ($real) NuLog::write('app_cloned', 'database', $this->o['parts'] ? (string)$this->o['target']['db'] : '',
			['stats' => $this->stats, 'files' => $this->o['files'] ? $this->o['target_path'] : '', 'warnings' => count($this->warnings)] + ($this->unsafe ? ['not_ready' => $this->unsafe] : []));
		return ['unsafe' => $this->unsafe, 'stats' => $this->stats, 'warnings' => $this->warnings, 'counts' => $this->counts, 'missing' => array_values(array_unique($this->missing)), 'max_statement' => $this->maxStatement,
			'loose' => $this->o['export'] && !$this->sq ? $this->loose() : []];
	}

	private bool $oneMoment = false;
	/** "Add to it": things of the target that stay as they are. @var list<string> */
	private array $kept = [];
	/** What makes the copy unfit to be opened (wrong database, e-mails to real people …). @var list<string> */
	private array $unsafe = [];
	/** Records of a table in the target before the copy ("Add to it"). @var array<string, int> */
	private array $before = [];
	/** The target held something before. */
	private bool $hadObjects = false;

	/** E-mails, push messages and webhooks of a test copy. */
	private function protectCopy(): void
	{
		try {
			$db = $this->targetDb();
			if (!array_filter($db->tableNames(), static fn($n) => str_starts_with(strtolower((string)$n), 'zzzzsys_'))) return;      // tables only: no application
		} catch (Throwable $e) {
			$this->warn(t('ac_mail_redirect_failed', $e->getMessage()));
			$this->unsafe[] = t('ac_u_mail');
			return;
		}
		foreach ([['ac_mail_redirect', 'ac_mail_redirect_failed', 'ac_u_mail', static fn() => NuMailRedirect::markCopy($db)], ['ac_push_off', 'ac_push_failed', 'ac_u_push', static fn() => NuPush::markCopy($db)],
			['ac_webhooks_off', 'ac_webhooks_failed', 'ac_u_webhooks', static fn() => NuWebhook::markCopy($db)]] as [$ok, $failed, $what, $do]) {
			try {
				if ($do() !== 0) $this->say(t($ok));
			} catch (Throwable $e) {
				$this->warn(t($failed, $e->getMessage()));
				$this->unsafe[] = t($what);
			}
		}
		if (in_array('events', $this->o['parts'], true) && $this->stats['events'] > 0) $this->say(t('ac_events_run', $this->stats['events']));
	}

	/** The target folder, looked at before the first step. */
	private function checkFolder(): void
	{
		if (!$this->o['files'] || $this->o['export']) return;
		$tp = self::normPath((string)$this->o['target_path']);
		if ($this->o['file_mode'] === 'fail' && is_dir($tp) && (new FilesystemIterator($tp))->valid()) throw new RuntimeException(t('ac_err_folder_not_empty', $tp));
		if (!$this->o['parts'] || !self::isFileTarget((string)($this->o['target']['db'] ?? ''))) return;
		$file = self::filePath((string)$this->o['target']['db']);
		if ($this->o['file_mode'] === 'clear' && str_starts_with($file, rtrim($tp, '/') . '/')) throw new RuntimeException(t('ac_err_sq_in_folder', $file));
	}

	/** Is the target this installation's own database, whatever its address is called? Asked from the servers themselves. */
	private function isSource(): bool
	{
		if (!$this->t || $this->sq) return false;
		if ($this->ms) {
			$id = 'SELECT CONVERT(varchar(200), @@SERVERNAME), DB_ID(), (SELECT CONVERT(varchar(50), service_broker_guid) FROM sys.databases WHERE database_id = DB_ID())';
			return $this->s->query($id)->fetch(PDO::FETCH_NUM) == $this->t->query($id)->fetch(PDO::FETCH_NUM);
		}
		if (strcasecmp((string)$this->t->query('SELECT DATABASE()')->fetchColumn(), $this->srcDb) !== 0) return false;
		$name = 'nunext-clone-' . bin2hex(random_bytes(8));                  // a named lock is seen by every connection of the same server, and by no other
		try {
			if ((string)$this->s->query("SELECT GET_LOCK('$name', 5)")->fetchColumn() === '1') {
				try { return $this->t->query("SELECT IS_USED_LOCK('$name')")->fetchColumn() !== null; } finally { $this->s->query("SELECT RELEASE_LOCK('$name')")->closeCursor(); }
			}
		} catch (PDOException $ig) { nu_ignored($ig, 'a proxy without named locks'); }
		$id = 'SELECT @@hostname, @@port, @@datadir';
		return $this->s->query($id)->fetch(PDO::FETCH_NUM) == $this->t->query($id)->fetch(PDO::FETCH_NUM);
	}

	/** After connecting to an existing target: never the source, and "Add to it" only where nothing can be replaced. @param int $n objects in it */
	private function guardTarget(int $n): void
	{
		if ($this->isSource()) throw new RuntimeException(t('ac_err_same_db'));
		$this->hadObjects = $n > 0;
		if ($n > 0 && $this->sq && $this->o['db_mode'] === 'add') throw new RuntimeException(t('ac_err_sq_add', (string)$this->o['target']['db']));
	}

	/** "Add to it": is the object there already? Then it stays, and is named at the end. */
	private function keeps(string $type, string $name): bool
	{
		if ($this->o['db_mode'] !== 'add' || $this->o['export'] || !$this->hadObjects || !$this->t) return false;
		if ($this->ms) $there = $this->t->query('SELECT OBJECT_ID(' . self::nq(self::b($name)) . ')')->fetchColumn() !== null;
		else {
			[$tb, $sc, $nm, $more] = match ($type) {
				'VIEW' => ['TABLES', 'TABLE_SCHEMA', 'TABLE_NAME', ''],
				'TRIGGER' => ['TRIGGERS', 'TRIGGER_SCHEMA', 'TRIGGER_NAME', ''],
				'EVENT' => ['EVENTS', 'EVENT_SCHEMA', 'EVENT_NAME', ''],
				default => ['ROUTINES', 'ROUTINE_SCHEMA', 'ROUTINE_NAME', ' AND ROUTINE_TYPE = ' . $this->t->quote($type)],
			};
			$there = (int)$this->t->query("SELECT COUNT(*) FROM information_schema.$tb WHERE $sc = DATABASE() AND $nm = " . $this->t->quote($name) . $more)->fetchColumn() > 0;
		}
		if ($there) $this->kept[] = $type . ' ' . $name;
		return $there;
	}

	/** Tables whose rows may change while they are read: not InnoDB, or all of them without a snapshot. @return list<string> */
	private function loose(): array
	{
		if ($this->ms) return [];
		try {
			$eng = $this->s->query('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_KEY_PAIR);
		} catch (PDOException) { return []; }
		return array_values(array_filter(array_map('strval', array_keys($this->counts)),
			fn($t) => !$this->oneMoment || !in_array(strtolower((string)($eng[$t] ?? 'innodb')), ['innodb', 'rocksdb', 'tokudb'], true)));
	}

	/**
	 * MySQL / MariaDB source: one consistent snapshot for all tables (InnoDB; as mysqldump --single-transaction) and
	 * time_zone '+00:00', so TIMESTAMP values are read in UTC. Not when the connection is already inside a transaction.
	 */
	private function beginSource(): void
	{
		if ($this->ms) return;
		try {
			$this->srcTz = (string)$this->s->query('SELECT @@SESSION.time_zone')->fetchColumn();
			$this->s->exec("SET SESSION time_zone = '+00:00'");
		} catch (PDOException $e) {
			if ($this->o['export']) throw $e;                              // the file says UTC: wrong times would not be noticed
			$this->srcTz = null;
		}
		// everything is read as utf8mb4, whatever character set the installation connects with (utf8: 😀 would come as "?"), and with an
		// empty sql_mode: ANSI_QUOTES, NO_BACKSLASH_ESCAPES or PAD_CHAR_TO_FULL_LENGTH would change what SHOW CREATE and the values look like
		try {
			$this->srcSession = array_map('strval', $this->s->query('SELECT @@SESSION.sql_mode, @@character_set_client, @@collation_connection, @@character_set_results')->fetch(PDO::FETCH_NUM));
			$this->s->exec("SET NAMES utf8mb4");
			$this->s->exec("SET SESSION sql_mode = ''");
		} catch (PDOException) { $this->srcSession = null; }
		if ($this->o['dry'] || $this->s->inTransaction()) return;
		try {
			$this->s->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
			$this->s->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
			$this->snapshot = $this->oneMoment = true;
		} catch (PDOException) { $this->snapshot = false; }
	}

	private function endSource(): void
	{
		if ($this->ms) return;
		if ($this->snapshot) { try { $this->s->exec('COMMIT'); } catch (PDOException $ig) { nu_ignored($ig); } $this->snapshot = false; }
		if ($this->srcTz !== null) { try { $this->s->exec('SET SESSION time_zone = ' . $this->s->quote($this->srcTz)); } catch (PDOException $ig) { nu_ignored($ig); } $this->srcTz = null; }
		if ($this->srcSession !== null) {
			[$mode, $client, $coll, $results] = $this->srcSession;
			$q = fn(string $x) => $this->s->quote($x);
			try { $this->s->exec('SET SESSION sql_mode = ' . $q($mode) . ', character_set_client = ' . $q($client) . ', collation_connection = ' . $q($coll)
				. ', character_set_results = ' . ($results === '' ? 'NULL' : $q($results))); } catch (PDOException $ig) { nu_ignored($ig); }
			$this->srcSession = null;
		}
	}

	private function runParts(array $parts): void
	{
		[$sysT, $userT, $sysV, $userV] = $this->selectedObjects();
		if ($this->ms && $this->o['export']) $this->dropForeignKeysMs(array_merge(isset($parts['sys_struct']) ? $sysT : [], isset($parts['user_struct']) ? $userT : []));
		// SQL Server: a view must find the functions it uses – views come after the functions (below)
		// MySQL / MariaDB: views come after the functions and procedures (a view may call a function)
		if ($this->ms && isset($parts['user_struct'])) $this->beforeTablesMs();                    // types and sequences: columns, defaults and routines use them
		if (isset($parts['sys_struct'])) { $this->step(t('ac_s_sys_struct')); $this->createTables($sysT); }
		if (isset($parts['user_struct'])) { $this->step(t('ac_s_user_struct')); $this->createTables($userT); }
		if (isset($parts['sys_rows']) || isset($parts['app_rows'])) {
			$this->step(t('ac_s_sys_rows'));
			foreach ($sysT as $tb) $this->copyRows($tb, isset($parts['sys_rows']), isset($parts['app_rows']));
		}
		if (isset($parts['user_rows'])) { $this->step(t('ac_s_user_rows')); foreach ($userT as $tb) $this->copyRows($tb, true, true); }
		$tables = array_merge($sysT, $userT);
		if ($this->ms) {
			if (isset($parts['functions'])) { $this->step(t('ac_s_functions')); $this->routinesMs('FUNCTION', 'functions'); }
			$views = array_merge(isset($parts['sys_struct']) ? $sysV : [], isset($parts['user_struct']) ? $userV : []);
			if ($views) { $this->step(t('ac_s_views')); $this->createViewsMs($views); }
			if (isset($parts['procedures'])) { $this->step(t('ac_s_procedures')); $this->routinesMs('PROCEDURE', 'procedures'); }
			if (isset($parts['triggers'])) { $this->step(t('ac_s_triggers')); $this->triggersMs(array_merge($tables, $views)); }
			if (isset($parts['events'])) { $this->step(t('ac_s_events')); $this->say(t('ac_events_mssql')); }
			$structTables = array_merge(isset($parts['sys_struct']) ? $sysT : [], isset($parts['user_struct']) ? $userT : []);
			if ($structTables) {
				$this->foreignKeysMs($structTables);
				$this->afterTablesMs($structTables, $views, isset($parts['user_struct']));
			}
		} else {
			foreach (['functions' => 'FUNCTION', 'procedures' => 'PROCEDURE'] as $k => $type) {
				if (!isset($parts[$k])) continue;
				$this->step(t('ac_s_' . $k));
				$this->routines($type, $k);
				if ($type === 'FUNCTION') foreach (['PACKAGE', 'PACKAGE BODY'] as $pk) $this->routines($pk, $k);      // MariaDB (sql_mode ORACLE)
			}
			$views = array_merge(isset($parts['sys_struct']) ? $sysV : [], isset($parts['user_struct']) ? $userV : []);
			if ($views) { $this->step(t('ac_s_views')); $this->createViews($views); }
			if (isset($parts['triggers'])) { $this->step(t('ac_s_triggers')); $this->triggers($tables); }
			if (isset($parts['events'])) { $this->step(t('ac_s_events')); $this->routines('EVENT', 'events'); }
		}

		if ($this->o['export']) $this->emit($this->ms ? "\n" : "\nSET FOREIGN_KEY_CHECKS = 1;\nSET UNIQUE_CHECKS = 1;\nSET TIME_ZONE = @nu_old_time_zone;\n");
		elseif (!$this->o['dry']) { if (!$this->ms) $this->t->exec('SET FOREIGN_KEY_CHECKS = 1'); $this->compare($tables); }
	}

	private function say(string $line, string $kind = 'info'): void { ($this->log)($line, $kind); }
	private function step(string $line): void { $this->say($line, 'step'); }
	private function warn(string $line): void { $this->warnings[] = $line; $this->say($line, 'warn'); }
	private function emit(string $sql): void
	{
		$this->maxStatement = max($this->maxStatement, strlen($sql));
		if ($this->out) ($this->out)($sql);
	}
	/** An object that is not in the copy / the backup: a warning, and listed by name. */
	private function miss(string $what, string $line): void { $this->missing[] = $what; $this->warn($line); }
	private static function q(string $ident): string
	{
		return self::$brackets ? '[' . str_replace(']', ']]', $ident) . ']' : '`' . str_replace('`', '``', $ident) . '`';
	}
	/** SQL Server: [identifier]. */
	private static function b(string $ident): string { return '[' . str_replace(']', ']]', $ident) . ']'; }
	/** SQL Server: Unicode string literal. */
	private static function nq(string $s): string { return "N'" . str_replace("'", "''", $s) . "'"; }

	/** The copy's database as NuDB: a SQLite file, SQL Server for a SQL Server source, else MySQL / MariaDB. */
	private function targetDb(): NuDB
	{
		$t = $this->o['target'];
		$name = (string)($t['db'] ?? '');
		if (self::isFileTarget($name)) return new NuDB(['type' => 'sqlite', 'name' => self::filePath($name)]);
		return new NuDB(['type' => $this->ms ? 'sqlsrv' : 'mysql', 'host' => (string)$t['host'], 'port' => (string)($t['port'] ?? ''), 'name' => $name,
			'user' => (string)$t['user'], 'password' => (string)$t['password'], 'charset' => (string)(($t['charset'] ?? '') ?: 'utf8mb4')]
			+ ($this->ms ? ['trust_cert' => !empty($t['trust_cert'])] : []));
	}

	/** The target "database" names a file (a path or a name ending .sqlite / .sqlite3 / .db): an SQLite copy. */
	public static function isFileTarget(string $db): bool
	{
		return str_contains($db, '/') || str_contains($db, '\\') || preg_match('/\.(sqlite3?|db)$/i', $db) === 1;
	}

	/** Full path of a file target: a bare file name goes next to this installation's SQLite file. */
	public static function filePath(string $db): string
	{
		$db = trim($db);
		if (!str_contains($db, '/') && !str_contains($db, '\\')) $db = dirname((string)nu_cfg('nuConfigDBName')) . '/' . $db;
		return self::normPath($db);
	}

	private function validate(): void
	{
		if (!in_array($this->src->type, ['mysql', 'sqlsrv', 'sqlite'], true)) throw new RuntimeException(t('ac_err_mysql'));
		if (!$this->o['parts'] && !$this->o['files']) throw new RuntimeException(t('ac_err_nothing'));
		if ($this->o['export']) return;
		$tableParts = ['sys_struct', 'user_struct', 'sys_rows', 'app_rows', 'user_rows'];
		if ($this->o['tables'] === [] && array_intersect($this->o['parts'], $tableParts)) throw new RuntimeException(t('ac_err_no_tables'));
		$t = $this->o['target'];
		if (!$this->o['parts']) {
			$this->validateFiles();
			return;
		}
		if ($this->sq && self::isFileTarget((string)($t['db'] ?? ''))) {
			$tp = self::filePath((string)$t['db']);
			$sp = self::normPath((string)nu_cfg('nuConfigDBName'));
			$a = @stat($tp); $b = @stat($sp);                     // also through a link to the same file
			if ($tp === $sp || ($a && $b && $a['ino'] !== 0 && [$a['dev'], $a['ino']] === [$b['dev'], $b['ino']])) throw new RuntimeException(t('ac_err_same_db'));
			if (!is_dir(dirname($tp))) throw new RuntimeException(t('ac_err_sq_folder', dirname($tp)));
		} elseif (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/', (string)($t['db'] ?? ''))) throw new RuntimeException(t('ac_err_dbname'));
		if ($this->sq) {
			if ($this->o['files']) $this->validateFiles();
			return;
		}
		$cfg = nu_config();
		$local = ['localhost', '127.0.0.1', '::1'];
		$h1 = strtolower((string)$cfg['nuConfigDBHost']); $h2 = strtolower((string)$t['host']);
		$sameHost = ($h1 === $h2 || (in_array($h1, $local, true) && in_array($h2, $local, true)))
			&& (int)($cfg['nuConfigDBPort'] ?: ($this->ms ? 1433 : 3306)) === (int)($t['port'] ?: ($this->ms ? 1433 : 3306));
		if ($sameHost && strcasecmp((string)$t['db'], $this->srcDb) === 0) throw new RuntimeException(t('ac_err_same_db'));
		if ($this->o['files']) $this->validateFiles();
	}

	private function validateFiles(): void
	{
		$sp = realpath((string)$this->o['source_path']);
		if ($sp === false || !is_dir($sp)) throw new RuntimeException(t('ac_err_source_path'));
		$tp = self::normPath((string)$this->o['target_path']);
		if ($tp === '' || $tp === $sp || str_starts_with($tp . '/', $sp . '/') || str_starts_with($sp . '/', $tp . '/')) throw new RuntimeException(t('ac_err_target_path'));
		if ($tp === '/' || preg_match('~^[A-Za-z]:/?$~', $tp)) throw new RuntimeException(t('ac_err_target_path'));
	}

	// ------------------------------------------------------------------ SQLite source

	/**
	 * SQLite: the whole database (the parts and the table choice are for MySQL / SQL Server sources) –
	 *   SQL file: the dump in MySQL's form (NuSqlDump with CREATE TABLE as MySQL writes it), for an import into MySQL / MariaDB;
	 *   an SQLite file: a copy made by VACUUM INTO (consistent while others work);
	 *   a MySQL / MariaDB database: the same dump imported there (NuSqlImport), then the row counts compared.
	 */
	private function runSqlite(): void
	{
		$this->say(t('ac_sq_whole'));
		$t = $this->o['target'];
		$skip = (bool)$this->o['skip_sessions'];
		if ($this->o['export']) {
			$tmp = $this->dumpSqlite($skip);
			try {
				$gz = gzopen($tmp, 'rb');
				while ($gz && !gzeof($gz)) $this->emit((string)gzread($gz, 1 << 20));
				if ($gz) gzclose($gz);
			} finally {
				@unlink($tmp);
			}
			return;
		}
		if (self::isFileTarget((string)$t['db'])) {
			$path = self::filePath((string)$t['db']);
			$this->step(t('ac_s_sq_file', $path));
			if (is_file($path)) {
				if ($this->o['db_mode'] !== 'clear') throw new RuntimeException(t('ac_err_sq_exists', $path));
				$this->say(t('ac_sq_replacing', $path), 'warn');
			}
			if ($this->o['dry']) { $this->say(t('ac_sq_would_copy', $path)); return; }
			// made and checked beside it first: the file that is there is replaced only by a whole one
			$new = $path . '.new-' . bin2hex(random_bytes(4));
			try {
			$this->s->exec('VACUUM INTO ' . $this->s->quote($new));
			@chmod($new, 0660);
			$copy = new PDO('sqlite:' . $new, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
			$tables = $copy->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite!_%' ESCAPE '!'")->fetchAll(PDO::FETCH_COLUMN);
			foreach ($tables as $tb) {
				if ($skip && in_array($tb, self::SESSION_TABLES, true)) { $copy->exec('DELETE FROM "' . str_replace('"', '""', $tb) . '"'); continue; }
				$n = (int)$copy->query('SELECT COUNT(*) FROM "' . str_replace('"', '""', $tb) . '"')->fetchColumn();
				$this->counts[$tb] = $n;
				$this->stats['rows'] += $n;
			}
			$ok = (string)$copy->query('PRAGMA quick_check(1)')->fetchColumn();
			$copy = null;
			if ($ok !== 'ok') throw new RuntimeException(t('ac_err_sq_dump', $ok));
			foreach (['-wal', '-shm'] as $x) if (is_file($path . $x)) @unlink($path . $x);
			if (!@rename($new, $path)) throw new RuntimeException(t('ac_err_sq_replace', $path));
			} finally {
				foreach (['', '-wal', '-shm', '-journal'] as $x) if (is_file($new . $x)) @unlink($new . $x);
			}
			$this->stats['tables'] = count($tables);
			$this->stats['views'] = (int)$this->s->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'view'")->fetchColumn();
			$this->say(t('ac_sq_copied', $path, round(filesize($path) / 1048576, 1)), 'ok');
			return;
		}
		// MySQL / MariaDB: create / check the target as for a MySQL source, then import the dump
		$this->prepareTarget();
		if ($this->o['dry']) { $this->say(t('ac_sq_would_import', (string)$t['db'])); return; }
		$tmp = $this->dumpSqlite($skip);
		try {
			$target = new NuDB(['type' => 'mysql', 'host' => (string)$t['host'], 'port' => (string)($t['port'] ?: 3306), 'name' => (string)$t['db'],
				'user' => (string)$t['user'], 'password' => (string)$t['password'], 'charset' => (string)($t['charset'] ?: 'utf8mb4')]);
			$this->step(t('ac_s_sq_import', (string)$t['db']));
			$n = NuSqlImport::run($target, $tmp, null, false, true);
			foreach (NuSqlImport::$changed as $w) $this->warn($w);
			foreach (NuSqlImport::$skipped as $w) $this->miss($w, t('ac_sq_not_mysql', $w));
			$this->say(t('ac_sq_statements', $n), 'ok');
		} finally {
			@unlink($tmp);
		}
		$this->t ??= $this->connect((string)$t['db']);
		$this->compare(array_keys($this->counts));
	}

	/** The SQLite database as a MySQL-ready dump in a temporary .sql.gz (the caller removes it); fills stats and counts. */
	private function dumpSqlite(bool $skipSessions): string
	{
		$tmp = sys_get_temp_dir() . '/nunext-sqclone-' . bin2hex(random_bytes(6)) . '.sql.gz';
		$r = NuSqlDump::write($tmp, 'all', false, ['mysql' => true, 'sessions' => !$skipSessions]);
		if (!$r['complete']) { @unlink($tmp); throw new RuntimeException(t('ac_err_sq_dump', (string)$r['error'])); }
		$this->stats['tables'] = (int)$r['tables'];
		$this->stats['views'] = (int)$r['views'];
		$this->stats['rows'] = (int)$r['rows'];
		$this->counts = (array)($r['counts'] ?? []);
		foreach ((array)($r['missing'] ?? []) as $m) $this->miss((string)$m, t('ac_sq_not_mysql', (string)$m));
		return $tmp;
	}

	/**
	 * Moves this SQLite installation to the MySQL / MariaDB database of the target: the database is cloned (with the sessions, so the
	 * signed-in users stay signed in), the row counts must agree, then nuconfig.php is changed to the target (the old file is kept as
	 * nuconfig.before-move-<date>.php). @return array{stats: array, warnings: list<string>, counts: array, moved: bool, kept: string}
	 */
	public function moveToMysql(callable $log): array
	{
		if (!$this->sq) throw new RuntimeException(t('ac_err_move_sqlite'));
		if (self::isFileTarget((string)($this->o['target']['db'] ?? ''))) throw new RuntimeException(t('ac_err_move_mysql'));
		$this->o['skip_sessions'] = false;
		$this->o['files'] = false;
		$this->o['export'] = false;
		$this->o['move'] = true;                                  // the same installation: its e-mail settings stay as they are
		$r = $this->run($log);
		$r['moved'] = false; $r['kept'] = '';
		if ($this->o['dry']) return $r;
		if ($this->countMismatch) throw new RuntimeException(t('ac_err_move_counts'));
		// the sessions carry the id of this installation (folder + database): the new database names it, so they stay valid there
		$t = $this->o['target'];
		$target = new NuDB(['type' => 'mysql', 'host' => (string)$t['host'], 'port' => (string)($t['port'] ?: 3306), 'name' => (string)$t['db'],
			'user' => (string)$t['user'], 'password' => (string)$t['password'], 'charset' => (string)($t['charset'] ?: 'utf8mb4')]);
		nu_setting_save(NuAuth::MOVED_FROM, ['setting_value' => NuSecurity::installId(), 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => 'move'], $target);
		$cfgFile = nu_config_path();
		$kept = dirname($cfgFile) . '/nuconfig.before-move-' . date('Ymd-His') . '.php';
		if (!@copy($cfgFile, $kept)) throw new RuntimeException(t('ac_err_move_keep', $kept));
		@chmod($kept, 0600);
		if (!self::updateConfig($cfgFile, $this->o['target'] + ['type' => 'mysql'])) {
			@copy($kept, $cfgFile);
			throw new RuntimeException(t('ac_err_move_config', basename($cfgFile)));
		}
		if (function_exists('opcache_invalidate')) @opcache_invalidate($cfgFile, true);
		$this->say(t('ac_moved', (string)$this->o['target']['db'], basename($kept)), 'ok');
		$before = NuDB::$override;
		NuDB::$override = $target;                      // the log goes on in the new database – this request still has the old one open
		try {
			NuLog::write('database_moved', 'database', (string)$this->o['target']['db'], ['from' => $this->srcDb, 'kept' => basename($kept), 'rows' => $this->stats['rows']]);
		} finally {
			NuDB::$override = $before;
		}
		$r['moved'] = true; $r['kept'] = $kept;
		return $r;
	}

	/** Absolute, normalised path (also for folders that do not exist yet). */
	public static function normPath(string $p): string
	{
		$p = str_replace('\\', '/', trim($p));
		if ($p === '') return '';
		if (!str_starts_with($p, '/') && !preg_match('~^[A-Za-z]:/~', $p)) $p = str_replace('\\', '/', getcwd()) . '/' . $p;
		$out = [];
		foreach (explode('/', $p) as $i => $seg) {
			if ($seg === '' && $i > 0) continue;
			if ($seg === '.') continue;
			if ($seg === '..') { if (count($out) > 1) array_pop($out); continue; }
			$out[] = $seg;
		}
		return implode('/', $out) ?: '/';
	}

	// ------------------------------------------------------------------ target database

	private function connect(?string $db): PDO
	{
		$t = $this->o['target'];
		if ($this->ms) {
			$dsn = 'sqlsrv:Server=' . $t['host'] . ((int)$t['port'] ? ',' . (int)$t['port'] : '') . ';Database=' . ($db ?? 'master') . ';LoginTimeout=10'
				. (!empty(nu_config()['nuConfigDBTrustServerCertificate']) ? ';TrustServerCertificate=1' : '');
			return new PDO($dsn, (string)$t['user'], (string)$t['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
		}
		$dsn = 'mysql:host=' . $t['host'] . ';port=' . (int)($t['port'] ?: 3306) . ($db !== null ? ';dbname=' . $db : '') . ';charset=' . ($t['charset'] ?: 'utf8mb4');
		// native prepares: binary values are sent as they are – emulated, they were escaped and could grow to twice their size
		return new PDO($dsn, (string)$t['user'], (string)$t['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10, PDO::ATTR_EMULATE_PREPARES => false]);
	}

	private function prepareTarget(): void
	{
		if ($this->ms) { $this->prepareTargetMs(); return; }
		$t = $this->o['target'];
		$this->step(t('ac_s_target', $t['db'], $t['host']));
		$server = $this->connect(null);
		$exists = (bool)$server->query('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ' . $server->quote((string)$t['db']))->fetchColumn();
		if (!$exists) {
			if (!$this->o['create_db']) throw new RuntimeException(t('ac_err_db_missing', $t['db']));
			if ($this->o['dry']) $this->say(t('ac_would_create_db', $t['db']));
			else {
				$coll = preg_replace('/\W/', '', (string)($t['collation'] ?? ''));
				$server->exec('CREATE DATABASE ' . self::q((string)$t['db']) . ' CHARACTER SET ' . preg_replace('/\W/', '', (string)($t['charset'] ?: 'utf8mb4'))
					. ($coll !== '' ? ' COLLATE ' . $coll : ''));
				$this->say(t('ac_db_created', $t['db']), 'ok');
			}
		}
		if ($exists) {
			$this->t = $this->connect((string)$t['db']);
			$n = (int)$this->t->query('SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()) + (SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE())
				+ (SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE())')->fetchColumn();
			$this->guardTarget($n);
			if ($n > 0) {
				if ($this->o['db_mode'] === 'fail') throw new RuntimeException(t('ac_err_db_not_empty', $t['db'], $n));
				if ($this->o['db_mode'] === 'clear') $this->clearTarget();
				else $this->say(t('ac_db_add', $t['db'], $n));
			}
		} elseif (!$this->o['dry']) {
			$this->t = $this->connect((string)$t['db']);
		}
		if ($this->t && !$this->o['dry']) $this->targetSession();
	}

	/** Session settings of the target connection (also after a reconnect). */
	private function targetSession(): void
	{
		$this->t->exec('SET NAMES utf8mb4');                        // the source is read as utf8mb4 (beginSource), whatever the new database's default is
		$this->t->exec("SET FOREIGN_KEY_CHECKS = 0");
		// as mysqldump: only NO_AUTO_VALUE_ON_ZERO – no strict mode, so whatever the source holds (zero dates, old ENUM definitions …)
		// is created and inserted unchanged (before, the server's strict sql_mode refused such tables / rows)
		$this->t->exec("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");
		// TIMESTAMP values are read in UTC and written in UTC – no shift when the servers run in different time zones
		$this->t->exec("SET SESSION time_zone = '+00:00'");
		$max = (int)$this->t->query('SELECT @@max_allowed_packet')->fetchColumn();
		if ($max > 0) $this->maxBytes = max(65536, min(self::BATCH_BYTES, intdiv($max, 2)));
	}

	private function clearTarget(): void
	{
		if ($this->ms) { $this->clearTargetMs(); return; }
		$t = $this->t;
		$db = $t->quote((string)$this->o['target']['db']);
		$drop = [];
		foreach ($t->query("SELECT EVENT_NAME FROM information_schema.EVENTS WHERE EVENT_SCHEMA = $db")->fetchAll(PDO::FETCH_COLUMN) as $n) $drop[] = ['EVENT', (string)$n];
		foreach ($t->query("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = $db")->fetchAll(PDO::FETCH_COLUMN) as $n) $drop[] = ['TRIGGER', (string)$n];
		foreach ($t->query("SELECT ROUTINE_TYPE, ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = $db")->fetchAll(PDO::FETCH_NUM) as [$ty, $n]) {
			if ($ty !== 'PACKAGE BODY') $drop[] = [(string)$ty, (string)$n];       // DROP PACKAGE takes its body along
		}
		foreach ($t->query("SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA = $db")->fetchAll(PDO::FETCH_COLUMN) as $n) $drop[] = ['VIEW', (string)$n];
		foreach ($t->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = $db AND TABLE_TYPE = 'SEQUENCE'")->fetchAll(PDO::FETCH_COLUMN) as $n) $drop[] = ['SEQUENCE', (string)$n];
		foreach ($t->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = $db AND TABLE_TYPE IN ('BASE TABLE', 'SYSTEM VERSIONED')")->fetchAll(PDO::FETCH_COLUMN) as $n) $drop[] = ['TABLE', (string)$n];
		$this->say(t('ac_clearing', count($drop)), 'warn');
		if ($this->o['dry']) return;
		$t->exec('SET FOREIGN_KEY_CHECKS = 0');
		foreach ($drop as [$type, $name]) self::dropObject($t, $type, $name);
	}

	/** Drops an object (TABLE, VIEW, FUNCTION, PACKAGE …). MariaDB before 11.4 knows packages only while the session's sql_mode is ORACLE. */
	public static function dropObject(PDO $p, string $type, string $name): void
	{
		$sql = 'DROP ' . $type . ' IF EXISTS `' . str_replace('`', '``', $name) . '`';
		if ($type !== 'PACKAGE') { $p->exec($sql); return; }
		$mode = (string)$p->query('SELECT @@SESSION.sql_mode')->fetchColumn();
		$p->exec("SET SESSION sql_mode = 'ORACLE'");
		try { $p->exec($sql); } finally { $p->exec('SET SESSION sql_mode = ' . $p->quote($mode)); }
	}

	private function emitHeader(): void
	{
		if ($this->ms) {
			// with a byte order mark: SQL Server's tools take a file without one for the Windows code page (ä, é, 漢 would break)
			$this->emit("\xEF\xBB\xBF" . '-- ' . ($this->o['title'] !== '' ? $this->o['title'] : 'nuBuilder Next app cloner') . ' – SQL export of database [' . $this->srcDb
				. "] (SQL Server)\n-- Created: " . date('Y-m-d H:i:s')
				. ' · nuBuilder Next ' . NU_VERSION . "\n-- Import into an empty database, e.g. with SQL Server Management Studio or: sqlcmd -S server -d newdb -i file.sql -f 65001 -x -I -b\n-- (-f 65001 = UTF-8, -x = \$(…) in texts is no variable, -I = quoted identifiers, -b = stop at an error)\n-- Batches are separated by GO.\n\n"
				. "SET NOCOUNT ON;\nSET DATEFORMAT ymd;\nSET QUOTED_IDENTIFIER ON;\nSET ANSI_NULLS ON;\nGO\n");
			return;
		}
		[$cs, $coll] = self::charset($this->src);
		$this->emit('-- ' . ($this->o['title'] !== '' ? $this->o['title'] : 'nuBuilder Next app cloner') . " – SQL export of database `{$this->srcDb}`\n-- Created: " . date('Y-m-d H:i:s') . ' · nuBuilder Next ' . NU_VERSION
			. "\n-- Import into an empty database (e.g. with phpMyAdmin or: mysql -u user -p newdb < file.sql)\n\n"
			. "-- Database default: CHARACTER SET $cs COLLATE $coll (an object without its own uses that of the database it is imported into)\n"
			. "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET UNIQUE_CHECKS = 0;\nSET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO';\nSET @nu_old_time_zone = @@TIME_ZONE;\nSET TIME_ZONE = '+00:00';\n");
	}

	/** Chosen tables / views, split into nuBuilder system (zzzzsys…) and own. */
	private function selectedObjects(): array
	{
		$only = $this->o['tables'] === null ? null : array_flip((array)$this->o['tables']);
		$sysT = $userT = $sysV = $userV = [];
		foreach (self::objects($this->src) as $ob) {
			if ($only !== null && !isset($only[$ob['name']])) continue;
			if ($ob['type'] === 'SEQUENCE') $this->sequences[$ob['name']] = true;
			if ($ob['type'] === 'VIEW') { if ($ob['system']) $sysV[] = $ob['name']; else $userV[] = $ob['name']; }
			elseif ($ob['system']) $sysT[] = $ob['name']; else $userT[] = $ob['name'];
		}
		return [$sysT, $userT, $sysV, $userV];
	}

	/** Run (or write / only log) one DDL statement. */
	private function ddl(string $sql, string $what): void
	{
		if ($this->o['export']) { $this->emit("\n" . rtrim($sql, ";\n ") . ($this->ms ? "\nGO\n" : ";\n")); return; }
		if ($this->o['dry']) return;
		$this->t->exec($sql);
	}

	private function createTables(array $tables): void
	{
		if ($this->ms) { $this->createTablesMs($tables); return; }
		$made = 0;
		foreach ($tables as $tb) {
			if (isset($this->sequences[$tb])) { $this->createSequence($tb); continue; }
			$create = (string)$this->s->query('SHOW CREATE TABLE ' . self::q($tb))->fetch(PDO::FETCH_NUM)[1];
			if ($this->o['db_mode'] === 'add' && !$this->o['export']) $create = preg_replace('/^CREATE TABLE/i', 'CREATE TABLE IF NOT EXISTS', $create, 1);
			elseif ($this->o['export']) $create = 'DROP TABLE IF EXISTS ' . self::q($tb) . ";\n" . $create;
			if (!$this->tryDdl($create, 'table', $tb)) { $this->failed[$tb] = true; continue; }
			$this->stats['tables']++; $made++;
		}
		if ($made) $this->say(t('ac_n_tables', $made), 'ok');
	}

	/** One DDL statement; an error is a warning (the object is named) and the clone goes on. */
	private function tryDdl(string $sql, string $kind, string $name): bool
	{
		try {
			$this->ddl($sql, $name);
			return true;
		} catch (PDOException $e) {
			$this->warn(t('ac_obj_failed', $kind, $name, $e->getMessage()));
			return false;
		}
	}

	/** MariaDB sequence: CREATE SEQUENCE as in the source, then its current value (as mysqldump does with SETVAL). */
	private function createSequence(string $sq): void
	{
		$create = (string)$this->s->query('SHOW CREATE SEQUENCE ' . self::q($sq))->fetch(PDO::FETCH_NUM)[1];
		$next = (string)$this->s->query('SELECT next_not_cached_value FROM ' . self::q($sq))->fetchColumn();
		if ($this->o['db_mode'] === 'add' && !$this->o['export']) $create = preg_replace('/^CREATE SEQUENCE/i', 'CREATE SEQUENCE IF NOT EXISTS', $create, 1);
		elseif ($this->o['export']) $create = 'DROP SEQUENCE IF EXISTS ' . self::q($sq) . ";\n" . $create;
		if (!$this->tryDdl($create, 'sequence', $sq)) { $this->failed[$sq] = true; return; }
		if (preg_match('/^-?\d+$/', $next)) {
			$setval = 'DO SETVAL(' . self::q($sq) . ', ' . $next . ', 0)';          // DO: no result set (also silent in an import)
			if ($this->o['export']) $this->emit($setval . ";\n");
			elseif (!$this->o['dry']) {
				try { $this->t->exec($setval); } catch (PDOException $e) { $this->warn(t('ac_obj_failed', 'sequence', $sq, $e->getMessage())); }
			}
		}
		$this->stats['tables']++;
	}

	private static function noDefiner(string $sql): string
	{
		return NuSqlImport::plainCreate($sql);   // only its own, not what the code says
	}

	/** Views in dependency order: a view that names another view of the list comes after it. */
	private function createViews(array $views): void
	{
		if (!$views) return;
		$def = [];
		$coll = [];
		foreach ($views as $v) {
			try { $row = $this->s->query('SHOW CREATE VIEW ' . self::q($v))->fetch(PDO::FETCH_NUM) ?: []; } catch (PDOException) { $row = []; }
			if (($row[1] ?? '') === '') { $this->miss('VIEW ' . $v, t('ac_no_rights', 'view', $v)); continue; }
			$def[$v] = self::noDefiner((string)$row[1]);
			$coll[$v] = (string)($row[3] ?? '');
		}
		$done = []; $order = [];
		$visit = function (string $v, array $path) use (&$visit, &$done, &$order, $def): void {
			if (isset($done[$v]) || isset($path[$v])) return;
			$path[$v] = true;
			foreach (array_keys($def) as $o) if ($o !== $v && preg_match('/`' . preg_quote($o, '/') . '`/', $def[$v])) $visit($o, $path);
			$done[$v] = true; $order[] = $v;
		};
		foreach (array_keys($def) as $v) $visit($v, []);
		$last = ''; $made = 0;
		foreach ($order as $v) {
			$sql = $def[$v];
			if ($this->keeps('VIEW', $v)) continue;
			if ($this->o['export']) $sql = preg_replace('/^CREATE\s+/i', 'CREATE OR REPLACE ', $sql, 1);
			if ($coll[$v] !== $last && preg_match('/^\w+$/', $coll[$v])) { $this->tryDdl("SET SESSION collation_connection = '" . $coll[$v] . "'", 'view', $v); $last = $coll[$v]; }
			if ($this->tryDdl($sql, 'view', $v)) { $this->stats['views']++; $made++; }
		}
		if ($last !== '') $this->tryDdl('SET NAMES utf8mb4', 'view', '');
		if ($made) $this->say(t('ac_n_views', $made), 'ok');
	}

	// ------------------------------------------------------------------ data

	/** Copy rows of a table; nuBuilder tables: system rows (id nu…) and / or application rows (other ids). */
	private function copyRows(string $tb, bool $sysRows, bool $appRows): void
	{
		if (!$sysRows && !$appRows) return;
		if (isset($this->sequences[$tb]) || isset($this->failed[$tb])) return;      // sequence: its value comes with CREATE / SETVAL
		if ($this->o['skip_sessions'] && in_array($tb, self::SESSION_TABLES, true)) { $this->say(t('ac_skip_sessions', $tb)); return; }
		if (in_array($tb, (array)$this->o['skip_rows'], true)) { if ($this->o['export']) $this->emit("\n-- " . $tb . ": rows left out\n"); return; }
		if (!$this->o['export'] && !$this->o['dry'] && $this->hadObjects && $this->o['db_mode'] === 'add') $this->before[$tb] = (int)$this->t->query('SELECT COUNT(*) FROM ' . self::q($tb))->fetchColumn();
		if ($this->ms) { $this->copyRowsMs($tb, $sysRows, $appRows); return; }
		$cols = $this->s->query('SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '
			. $this->s->quote($tb) . ' AND ' . NuDB::STORED_COLUMNS . ' ORDER BY ORDINAL_POSITION')->fetchAll(PDO::FETCH_NUM);
		if (!$cols) return;
		$names = array_column($cols, 0);
		$binary = array_flip(array_column(array_filter($cols, static fn($c) => preg_match('/blob|binary|geometry|point|linestring|polygon|geometrycollection|vector/i', $c[1])), 0));
		// BIT: read as a number and written as a number (PDO returns BIT as an integer; written as text "170" it became 0xFF)
		$bits = array_flip(array_column(array_filter($cols, static fn($c) => strtolower((string)$c[1]) === 'bit'), 0));
		// numbers without quotes in the SQL file (as mysqldump): smaller, and imported without a text → number conversion
		$nums = array_flip(array_column(array_filter($cols, static fn($c) => in_array(strtolower((string)$c[1]), self::NUMERIC, true)), 0));
		$floats = array_flip(array_column(array_filter($cols, static fn($c) => strtolower((string)$c[1]) === 'float'), 0));   // FLOAT alone is sent with 6 digits
		$selList = implode(', ', array_map(static fn($n) => isset($bits[$n]) ? 'CAST(' . self::q($n) . ' AS UNSIGNED) AS ' . self::q($n)
			: (isset($floats[$n]) ? self::q($n) . ' + 0e0 AS ' . self::q($n) : self::q($n)), $names));
		$from = self::q($tb) . $this->history($tb, $names, $selList);
		$where = '';
		$pk = $tb . '_id';
		if (str_starts_with($tb, 'zzzzsys') && in_array($pk, $names, true) && !($sysRows && $appRows)) {
			$where = ' WHERE ' . self::q($pk) . ($sysRows ? '' : ' NOT') . " LIKE 'nu%'";
		}
		// pages in a fixed order: by the primary key (any name, also composite), else nuBuilder's <table>_id
		$pkCols = $this->s->query("SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $this->s->quote($tb)
			. " AND CONSTRAINT_NAME = 'PRIMARY' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_COLUMN);
		if (!$pkCols && in_array($pk, $names, true)) $pkCols = [$pk];
		$order = $pkCols ? ' ORDER BY ' . implode(', ', array_map([self::class, 'q'], $pkCols)) : '';
		if ($this->o['dry']) {
			$total = (int)$this->s->query('SELECT COUNT(*) FROM ' . self::q($tb) . $where)->fetchColumn();
			if ($total > 0) { $this->stats['rows'] += $total; $this->say(t('ac_n_rows', $tb, $total)); }
			return;
		}

		$colList = '(' . implode(', ', array_map([self::class, 'q'], $names)) . ')';
		$verb = ['INSERT IGNORE' => 'INSERT IGNORE INTO ', 'REPLACE' => 'REPLACE INTO '][$this->o['insert']] ?? 'INSERT INTO ';
		$export = (bool)$this->o['export'];
		// rows per INSERT: in a direct copy at most 65535 placeholders; and never more than about 1 MB per statement
		$maxRows = $export ? self::BATCH_EXPORT : max(1, min(self::BATCH, intdiv(60000, max(1, count($names)))));
		$maxBytes = $export ? self::BATCH_BYTES : $this->maxBytes;
		$ph = '(' . implode(', ', array_map(static fn($n) => isset($bits[$n]) ? 'CAST(? AS UNSIGNED)' : '?', $names)) . ')';
		$total = 0;
		$buf = []; $bytes = 0; $uncommitted = 0;
		$flush = function () use (&$buf, &$bytes, &$total, &$uncommitted, $export, $verb, $tb, $colList, $ph, $names, $binary): void {
			if (!$buf) return;
			if ($export) {
				if ($total === 0) $this->emit("\n-- " . $tb . "\n/*!40000 ALTER TABLE " . self::q($tb) . " DISABLE KEYS */;\nSET autocommit = 0;\n");
				elseif ($uncommitted >= self::COMMIT_BYTES) { $this->emit("COMMIT;\n"); $uncommitted = 0; }
				$this->emit($verb . self::q($tb) . ' ' . $colList . " VALUES\n" . implode(",\n", $buf) . ";\n");
				$uncommitted += $bytes;
			} else {
				$st = $this->t->prepare($verb . self::q($tb) . ' ' . $colList . ' VALUES ' . implode(', ', array_fill(0, count($buf), $ph)));
				$k = 1;
				foreach ($buf as $r) foreach ($r as $i => $x) {
					$st->bindValue($k++, $x, $x === null ? PDO::PARAM_NULL : (isset($binary[$names[$i]]) ? PDO::PARAM_LOB : PDO::PARAM_STR));
				}
				$st->execute();
			}
			$total += count($buf);
			$this->stats['rows'] += count($buf);
			$buf = []; $bytes = 0;
		};

		// one unbuffered SELECT per table (as mysqldump): read once from start to end, constant memory – LIMIT/OFFSET pages
		// had to skip all earlier rows again and again. Nothing else may run on the source connection until the result is read.
		$buffered = $this->s->getAttribute(nu_pdo_mysql_buffered());
		$this->s->setAttribute(nu_pdo_mysql_buffered(), false);
		$rs = null;
		if (!$export) $this->t->beginTransaction();                    // the rows of one table in one transaction: much faster on InnoDB
		try {
			$rs = $this->s->query('SELECT ' . $selList . ' FROM ' . $from . $where . $order);
			while (($r = $rs->fetch(PDO::FETCH_NUM)) !== false) {
				foreach ($r as $i => $x) if (is_float($x)) $r[$i] = NuDB::floatText($x);
				if ($export) {
					$v = [];
					foreach ($r as $i => $x) $v[] = $x === null ? 'NULL' : (isset($bits[$names[$i]]) ? (string)$x : (isset($binary[$names[$i]]) ? $this->binaryLiteral((string)$x)
						: (isset($nums[$names[$i]]) && preg_match(self::NUMBER, (string)$x) ? (string)$x : $this->s->quote((string)$x))));
					$line = '(' . implode(', ', $v) . ')';
					$size = strlen($line) + 2;
					if ($buf && $bytes + $size > $maxBytes) $flush();
					$buf[] = $line;
				} else {
					$size = count($r) * 4;
					foreach ($r as $x) if ($x !== null) $size += strlen((string)$x);
					if ($buf && $bytes + $size > $maxBytes) $flush();
					$buf[] = $r;
				}
				$bytes += $size;
				if (count($buf) >= $maxRows) $flush();
			}
			$flush();
			if ($export && $total > 0) $this->emit("COMMIT;\nSET autocommit = 1;\n/*!40000 ALTER TABLE " . self::q($tb) . " ENABLE KEYS */;\n");
			if (!$export) $this->t->commit();
		} catch (PDOException $e) {
			// e.g. one row larger than max_allowed_packet: the table is named, the clone goes on (the counts at the end show the gap)
			if (!$export && $this->t->inTransaction()) {
				try { $this->t->rollBack(); }
				catch (PDOException) {                                      // the server closed the connection (packet too large): connect again
					try { $this->t = $this->connect((string)$this->o['target']['db']); $this->targetSession(); } catch (PDOException $ig) { nu_ignored($ig); }
				}
			}
			if ($rs) { try { $rs->closeCursor(); } catch (PDOException $ig) { nu_ignored($ig); } }
			$this->s->setAttribute(nu_pdo_mysql_buffered(), $buffered);
			if ($export) throw $e;
			$this->stats['rows'] -= $total;                                  // rolled back: they did not arrive
			$this->failed[$tb] = true;
			$this->warn(t('ac_obj_failed', 'rows', $tb, $e->getMessage()));
			return;
		}
		$rs->closeCursor();
		$this->s->setAttribute(nu_pdo_mysql_buffered(), $buffered);
		$this->counts[$tb] = isset($this->versioned[$tb]) ? (int)$this->s->query('SELECT COUNT(*) FROM ' . self::q($tb))->fetchColumn() : $total;
		if ($total > 0) $this->say(t('ac_n_rows', $tb, $total));
	}

	/**
	 * MariaDB, table WITH SYSTEM VERSIONING: its history too (FOR SYSTEM_TIME ALL with the two time columns; written back with
	 * system_versioning_insert_history, MariaDB 10.11+). Older servers cannot take it: only the current rows, and the table is named.
	 */
	private function history(string $tb, array &$names, string &$selList): string
	{
		if ((string)$this->s->query('SELECT TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . $this->s->quote($tb))->fetchColumn() !== 'SYSTEM VERSIONED') return '';
		$create = (string)$this->s->query('SHOW CREATE TABLE ' . self::q($tb))->fetch(PDO::FETCH_NUM)[1];
		$own = preg_match('/PERIOD FOR SYSTEM_TIME \((`(?:[^`]|``)+`), (`(?:[^`]|``)+`)\)/', $create, $m) === 1;
		[$from, $to] = $own ? [str_replace('``', '`', substr($m[1], 1, -1)), str_replace('``', '`', substr($m[2], 1, -1))] : ['row_start', 'row_end'];
		$can = false;
		try {
			if (!$this->o['export']) { if (!$this->o['dry']) $this->t->exec('SET @@SESSION.system_versioning_insert_history = 1'); }
			else {
				$this->s->query('SELECT @@SESSION.system_versioning_insert_history');
				$this->emit("\nSET @@SESSION.system_versioning_insert_history = 1;\n");
			}
			$can = !preg_match('/`(?:[^`]|``)+` bigint\(?\d*\)? unsigned GENERATED ALWAYS AS ROW START/i', $create);   // transaction ids mean nothing in another database
		} catch (PDOException $ig) { nu_ignored($ig, 'MariaDB before 10.11'); }
		if (!$can) { $this->miss('HISTORY ' . $tb, t('ac_no_history', $tb)); return ''; }
		foreach ([$from, $to] as $c) if (!in_array($c, $names, true)) { $names[] = $c; $selList .= ', ' . self::q($c); }
		$this->versioned[$tb] = true;
		return ' FOR SYSTEM_TIME ALL';
	}

	/** Binary data: 0x… – large values as _binary'…' (bytes as they are): hex would double them, beyond what one statement may hold. */
	private function binaryLiteral(string $x): string
	{
		if ($x === '') return "''";
		if (strlen($x) < 65536) return '0x' . bin2hex($x);
		return "_binary'" . strtr($x, ['\\' => '\\\\', "'" => "\\'", "\0" => '\\0', "\n" => '\\n', "\r" => '\\r', "\x1A" => '\\Z']) . "'";
	}

	/**
	 * After the copy: every table is there and holds the records that were written – the ones chosen, not all of the source (nuBuilder's rows
	 * alone, structure only, a source that goes on changing). Added to a filled table: what was there plus the new ones; with INSERT IGNORE /
	 * REPLACE at least the written ones. A table that cannot be counted is named, never passed over.
	 */
	private function compare(array $tables): void
	{
		$diff = $same = 0;
		$open = [];
		foreach ($tables as $tb) {
			if (isset($this->failed[$tb])) { $diff++; continue; }                      // said already
			if (isset($this->sequences[$tb])) continue;
			try {
				$b = (int)$this->t->query('SELECT COUNT(*) FROM ' . self::q($tb))->fetchColumn();
			} catch (Throwable) { $open[] = (string)$tb; continue; }
			if (!isset($this->counts[$tb])) continue;                                  // its rows were not asked for
			$a = $this->counts[$tb] + ($this->o['insert'] === 'INSERT' ? (int)($this->before[$tb] ?? 0) : 0);
			if ($a === $b || ($this->o['insert'] !== 'INSERT' && $b > $a)) $same++;
			else { $diff++; $this->warn(t('ac_count_diff', $tb, $a, $b)); }
		}
		if ($open) $this->warn(t('ac_count_open', count($open), implode(', ', array_slice($open, 0, 20)) . (count($open) > 20 ? ' …' : '')));
		$this->countMismatch = $diff > 0 || $open !== [];
		if (!$this->countMismatch && $same) $this->say(t('ac_counts_ok', $same), 'ok');
	}

	// ------------------------------------------------------------------ functions, procedures, events, triggers

	private function routines(string $type, string $stat): void
	{
		$list = $type === 'EVENT'
			? $this->s->query('SELECT EVENT_NAME FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE() ORDER BY EVENT_NAME')->fetchAll(PDO::FETCH_COLUMN)
			: $this->s->query('SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = '
				. $this->s->quote($type) . ' ORDER BY ROUTINE_NAME')->fetchAll(PDO::FETCH_COLUMN);
		$n = 0;
		$pk = str_starts_with($type, 'PACKAGE');
		if ($pk && !$list) return;
		if ($pk) $this->s->exec("SET SESSION sql_mode = 'ORACLE'");                 // MariaDB before 11.4 knows packages only there
		foreach ($list as $name) {
			try { $row = $this->s->query('SHOW CREATE ' . $type . ' ' . self::q($name))->fetch(PDO::FETCH_ASSOC) ?: []; } catch (PDOException) { $row = []; }
			$create = (string)($row['Create ' . ucwords(strtolower($type))] ?? '');
			if ($create === '') { $this->miss($type . ' ' . $name, t('ac_no_rights', strtolower($type), $name)); continue; }
			if ($this->keeps($type, (string)$name)) continue;
			if (!$this->routineSql($type, $name, self::noDefiner($create), (string)($row['sql_mode'] ?? ''), (string)($row['time_zone'] ?? ''), (string)($row['collation_connection'] ?? ''))) continue;
			$this->stats[$stat]++; $n++;
		}
		if ($pk) $this->s->exec("SET SESSION sql_mode = ''");
		if ($n) $this->say(t('ac_n_' . $stat, $n), 'ok');
		elseif (!$list) $this->say(t('ac_none_found'));
	}

	private function triggers(array $tables): void
	{
		$n = 0;
		$tset = array_flip($tables);
		// in the order they run (ACTION_ORDER): a trigger with FOLLOWS / PRECEDES needs the other one first
		foreach ($this->s->query('SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()
			ORDER BY EVENT_OBJECT_TABLE, ACTION_TIMING, EVENT_MANIPULATION, ACTION_ORDER, TRIGGER_NAME')->fetchAll(PDO::FETCH_NUM) as [$name, $tb]) {
			if ($this->o['tables'] !== null && !isset($tset[$tb])) continue;
			if (isset($this->failed[$tb])) continue;
			$row = $this->s->query('SHOW CREATE TRIGGER ' . self::q($name))->fetch(PDO::FETCH_ASSOC);
			$create = (string)($row['SQL Original Statement'] ?? '');
			if ($create === '') { $this->miss('TRIGGER ' . $name, t('ac_no_rights', 'trigger', $name)); continue; }
			if ($this->keeps('TRIGGER', (string)$name)) continue;
			if (!$this->routineSql('TRIGGER', $name, self::noDefiner($create), (string)($row['sql_mode'] ?? ''), '', (string)($row['collation_connection'] ?? ''))) continue;
			$n++;
		}
		$this->stats['triggers'] += $n;
		if ($n) $this->say(t('ac_n_triggers', $n), 'ok');
	}

	/**
	 * Function / procedure / trigger / event with the sql_mode it was created with (and an event's time zone) – as mysqldump does;
	 * otherwise e.g. a function written for PIPES_AS_CONCAT or ANSI_QUOTES behaves differently in the copy.
	 * An error is a warning; returns whether it was created.
	 */
	private function routineSql(string $type, string $name, string $create, string $sqlMode = '', string $tz = '', string $coll = ''): bool
	{
		$drop = 'DROP ' . $type . ' IF EXISTS ' . self::q($name);
		$set = ($sqlMode !== '' || $type !== 'EVENT' ? 'SET SESSION sql_mode = ' . $this->s->quote($sqlMode) . ";\n" : '')
			. ($tz !== '' ? 'SET SESSION time_zone = ' . $this->s->quote($tz) . ";\n" : '')
			. ($coll !== '' ? 'SET SESSION collation_connection = ' . $this->s->quote($coll) . ";\n" : '');   // the collation of the texts in its code
		if ($this->o['export']) {
			$d = '$$';                                              // a delimiter the code does not contain
			while (str_contains($create, $d)) $d .= '$';
			if (str_ends_with(rtrim($create, "; \n"), '$')) $d = '//nu//';
			$this->emit("\nSET @nu_saved_sql_mode = @@SESSION.sql_mode, @nu_saved_time_zone = @@SESSION.time_zone, @nu_saved_collation = @@SESSION.collation_connection;\n" . $set . $drop . ";\n"
				. "DELIMITER $d\n" . rtrim($create, "; \n") . "\n$d\nDELIMITER ;\n"
				. "SET SESSION sql_mode = @nu_saved_sql_mode, time_zone = @nu_saved_time_zone, collation_connection = @nu_saved_collation;\n");
			return true;
		}
		if ($this->o['dry']) return true;
		[$oldMode, $oldTz, $oldColl] = $this->t->query('SELECT @@SESSION.sql_mode, @@SESSION.time_zone, @@SESSION.collation_connection')->fetch(PDO::FETCH_NUM);
		try {
			foreach (array_filter(explode(";\n", $set)) as $st) $this->t->exec($st);
			$this->t->exec($drop);
			$this->t->exec($create);
			return true;
		} catch (PDOException $e) {
			$this->warn(t('ac_obj_failed', strtolower($type), $name, $e->getMessage()));
			return false;
		} finally {
			$this->t->exec('SET SESSION sql_mode = ' . $this->t->quote((string)$oldMode) . ', time_zone = ' . $this->t->quote((string)$oldTz)
				. ', collation_connection = ' . $this->t->quote((string)$oldColl));
		}
	}

	// ================================================================== SQL Server (sqlsrv)

	private function prepareTargetMs(): void
	{
		$t = $this->o['target'];
		$this->step(t('ac_s_target', $t['db'], $t['host']));
		$server = $this->connect(null);
		$exists = (bool)$server->query('SELECT COUNT(*) FROM sys.databases WHERE name = ' . self::nq((string)$t['db']))->fetchColumn();
		if (!$exists) {
			if (!$this->o['create_db']) throw new RuntimeException(t('ac_err_db_missing', $t['db']));
			if ($this->o['dry']) $this->say(t('ac_would_create_db', $t['db']));
			else {
				$coll = preg_replace('/\W/', '', (string)$t['collation']);
				$server->exec('CREATE DATABASE ' . self::b((string)$t['db']) . ($coll !== '' ? ' COLLATE ' . $coll : ''));
				$this->say(t('ac_db_created', $t['db']), 'ok');
			}
		}
		if ($exists || !$this->o['dry']) $this->t = $this->connect((string)$t['db']);
		if ($exists) {
			$n = (int)$this->t->query("SELECT COUNT(*) FROM sys.objects WHERE type IN ('U', 'V', 'P', 'FN', 'IF', 'TF') AND is_ms_shipped = 0")->fetchColumn();
			$this->guardTarget($n);
			if ($n > 0) {
				if ($this->o['db_mode'] === 'fail') throw new RuntimeException(t('ac_err_db_not_empty', $t['db'], $n));
				if ($this->o['db_mode'] === 'clear') $this->clearTargetMs();
				else $this->say(t('ac_db_add', $t['db'], $n));
			}
		}
		if ($this->t && !$this->o['dry']) $this->t->exec('SET DATEFORMAT ymd');   // dates as text 'Y-m-d H:i:s' are read the same everywhere
	}

	/** Empties the target: foreign keys, views, functions, procedures, tables (DML triggers go with their tables). */
	private function clearTargetMs(): void
	{
		$t = $this->t;
		$drop = [];
		foreach ($t->query('SELECT name, OBJECT_NAME(parent_object_id) FROM sys.foreign_keys')->fetchAll(PDO::FETCH_NUM) as [$n, $tb]) $drop[] = 'ALTER TABLE '
			. self::b((string)$tb) . ' DROP CONSTRAINT ' . self::b((string)$n);
		$kinds = ['V' => 'VIEW', 'P' => 'PROCEDURE', 'FN' => 'FUNCTION', 'IF' => 'FUNCTION', 'TF' => 'FUNCTION', 'U' => 'TABLE'];
		foreach (['V', 'P', 'FN', 'IF', 'TF', 'U'] as $ty) {
			foreach ($t->query("SELECT name FROM sys.objects WHERE type = '$ty' AND is_ms_shipped = 0")->fetchAll(PDO::FETCH_COLUMN) as $n) $drop[] = 'DROP ' . $kinds[$ty] . ' ' . self::b((string)$n);
		}
		$this->say(t('ac_clearing', count($drop)), 'warn');
		if ($this->o['dry']) return;
		foreach ($drop as $sql) $t->exec($sql);
	}

	/** SQL Server type of a column row (sys.columns + sys.types). */
	public static function msType(array $c): string
	{
		$t = strtolower((string)$c['type_name']);
		$len = (int)$c['max_length'];
		return match ($t) {
			'varchar', 'char', 'varbinary', 'binary' => $t . '(' . ($len === -1 ? 'max' : $len) . ')',
			'nvarchar', 'nchar' => $t . '(' . ($len === -1 ? 'max' : intdiv($len, 2)) . ')',
			'decimal', 'numeric' => $t . '(' . (int)$c['precision'] . ', ' . (int)$c['scale'] . ')',
			'datetime2', 'time', 'datetimeoffset' => $t . '(' . (int)$c['scale'] . ')',
			'float' => (int)$c['precision'] === 53 ? 'float' : 'float(' . (int)$c['precision'] . ')',
			default => $t,
		};
	}

	/**
	 * CREATE TABLE (+ CREATE INDEX …) statements of a table, from the catalog rows (public and pure for tests):
	 * $cols sys.columns rows, $idx sys.indexes rows with 'cols' / 'incl' (column lists: [name, desc]), $checks [name, definition].
	 */
	public static function msTableSql(string $tb, array $cols, array $idx, array $checks, string $dbCollation): array
	{
		$lines = [];
		foreach ($cols as $c) {
			if ($c['computed'] !== null && $c['computed'] !== '') {
				$lines[] = self::b((string)$c['name']) . ' AS ' . $c['computed'] . (!empty($c['is_persisted']) ? ' PERSISTED' : '');
				continue;
			}
			$l = self::b((string)$c['name']) . ' ' . self::msType($c);
			if (!empty($c['collation_name']) && strcasecmp((string)$c['collation_name'], $dbCollation) !== 0) $l .= ' COLLATE ' . $c['collation_name'];
			if (!empty($c['is_sparse'])) $l .= ' SPARSE';
			if (!empty($c['is_identity'])) $l .= ' IDENTITY(' . ($c['seed'] ?? 1) . ', ' . ($c['incr'] ?? 1) . ')';
			$l .= !empty($c['is_nullable']) ? ' NULL' : ' NOT NULL';
			if (!empty($c['is_rowguidcol'])) $l .= ' ROWGUIDCOL';
			if ($c['def_value'] !== null && $c['def_value'] !== '') $l .= ' CONSTRAINT ' . self::b((string)$c['def_name']) . ' DEFAULT ' . $c['def_value'];
			$lines[] = $l;
		}
		$keyList = static fn(array $k) => implode(', ', array_map(static fn($x) => self::b((string)$x[0]) . (!empty($x[1]) ? ' DESC' : ''), $k));
		$after = [];
		foreach ($idx as $i) {
			$kind = (string)$i['type_desc'] === 'CLUSTERED' ? 'CLUSTERED' : 'NONCLUSTERED';
			if (!empty($i['is_primary_key'])) { $lines[] = 'CONSTRAINT ' . self::b((string)$i['name']) . ' PRIMARY KEY ' . $kind . ' (' . $keyList($i['cols']) . ')'; continue; }
			if (!empty($i['is_unique_constraint'])) { $lines[] = 'CONSTRAINT ' . self::b((string)$i['name']) . ' UNIQUE ' . $kind . ' (' . $keyList($i['cols']) . ')'; continue; }
			$after[] = 'CREATE ' . (!empty($i['is_unique']) ? 'UNIQUE ' : '') . $kind . ' INDEX ' . self::b((string)$i['name']) . ' ON ' . self::b($tb) . ' (' . $keyList($i['cols']) . ')'
				. ($i['incl'] ? ' INCLUDE (' . implode(', ', array_map(static fn($x) => self::b((string)$x[0]), $i['incl'])) . ')' : '')
				. (!empty($i['filter_definition']) ? ' WHERE ' . $i['filter_definition'] : '');
		}
		foreach ($checks as [$name, $def]) $lines[] = 'CONSTRAINT ' . self::b((string)$name) . ' CHECK ' . $def;
		return array_merge(['CREATE TABLE ' . self::b($tb) . " (\n\t" . implode(",\n\t", $lines) . "\n)"], $after);
	}

	/**
	 * CREATE TABLE + CREATE INDEX statements of a table of a SQL Server database, read from its catalog. $new: the same table under
	 * another name – constraint names are unique per schema there, so they get new ones. $skipped(index, kind): not copied (columnstore …).
	 * $checked: only CHECK constraints every row was checked against – the others are added after the rows (looseChecksMs). $oid: a table type.
	 * @return list<string>
	 */
	public static function msDefinition(PDO $s, string $tb, string $collation, string $new = '', ?callable $skipped = null, bool $checked = false, int $oid = 0): array
	{
		$oid = $oid ?: $s->query('SELECT OBJECT_ID(' . self::nq(self::b($tb)) . ')')->fetchColumn();
		$cols = $s->query("SELECT c.name, CASE WHEN ty.is_user_defined = 0 THEN ty.name ELSE TYPE_NAME(ty.system_type_id) END AS type_name, c.max_length, c.precision, c.scale,
				c.is_nullable, c.is_identity, c.is_sparse, c.is_rowguidcol, c.collation_name, CAST(ic.seed_value AS nvarchar(40)) AS seed, CAST(ic.increment_value AS nvarchar(40)) AS incr,
				cc.definition AS computed, cc.is_persisted, dc.name AS def_name, dc.definition AS def_value
			FROM sys.columns c JOIN sys.types ty ON ty.user_type_id = c.user_type_id
			LEFT JOIN sys.identity_columns ic ON ic.object_id = c.object_id AND ic.column_id = c.column_id
			LEFT JOIN sys.computed_columns cc ON cc.object_id = c.object_id AND cc.column_id = c.column_id
			LEFT JOIN sys.default_constraints dc ON dc.object_id = c.default_object_id
			WHERE c.object_id = " . (int)$oid . ' ORDER BY c.column_id')->fetchAll(PDO::FETCH_ASSOC);
		$idx = [];
		foreach ($s->query('SELECT index_id, name, type_desc, is_primary_key, is_unique_constraint, is_unique, filter_definition FROM sys.indexes
			WHERE object_id = ' . (int)$oid . ' AND type > 0 AND is_hypothetical = 0 ORDER BY index_id')->fetchAll(PDO::FETCH_ASSOC) as $i) {
			if (!in_array($i['type_desc'], ['CLUSTERED', 'NONCLUSTERED'], true)) { if ($skipped) $skipped((string)$i['name'], (string)$i['type_desc']); continue; }
			$idx[(int)$i['index_id']] = $i + ['cols' => [], 'incl' => []];
		}
		foreach ($s->query('SELECT ic.index_id, c.name, ic.is_descending_key, ic.is_included_column FROM sys.index_columns ic
			JOIN sys.columns c ON c.object_id = ic.object_id AND c.column_id = ic.column_id
			WHERE ic.object_id = ' . (int)$oid . ' ORDER BY ic.index_id, ic.key_ordinal, ic.index_column_id')->fetchAll(PDO::FETCH_NUM) as [$iid, $cn, $desc, $incl]) {
			if (!isset($idx[(int)$iid])) continue;
			if ((int)$incl) $idx[(int)$iid]['incl'][] = [$cn, false]; else $idx[(int)$iid]['cols'][] = [$cn, (int)$desc === 1];
		}
		$checks = $s->query('SELECT name, definition FROM sys.check_constraints WHERE parent_object_id = ' . (int)$oid
			. ($checked ? ' AND is_disabled = 0 AND is_not_trusted = 0' : '') . ' ORDER BY name')->fetchAll(PDO::FETCH_NUM);
		if ($new !== '') {
			$x = '_' . substr(nu_id(), -6);
			foreach ($cols as &$c) if ((string)$c['def_name'] !== '') $c['def_name'] = substr((string)$c['def_name'], 0, 100) . $x;
			unset($c);
			foreach ($idx as &$i) $i['name'] = substr((string)$i['name'], 0, 100) . $x;
			unset($i);
			foreach ($checks as &$k) $k[0] = substr((string)$k[0], 0, 100) . $x;
			unset($k);
		}
		return self::msTableSql($new !== '' ? $new : $tb, $cols, array_values($idx), $checks, $collation);
	}

	private function createTablesMs(array $tables): void
	{
		$n = 0;
		foreach ($tables as $tb) {
			$stmts = self::msDefinition($this->s, $tb, $this->srcCollation, '', fn(string $ix, string $kind) => $this->miss('INDEX ' . $tb . '.' . $ix, t('ac_index_skipped', $ix, $tb, $kind)), true);
			if ($this->o['export']) {
				$this->emit("\nIF OBJECT_ID(" . self::nq(self::b($tb)) . ", N'U') IS NOT NULL DROP TABLE " . self::b($tb) . ";\nGO\n");
			} elseif (!$this->o['dry'] && $this->o['db_mode'] === 'add' && $this->t->query('SELECT OBJECT_ID(' . self::nq(self::b($tb)) . ", N'U')")->fetchColumn() !== null) {
				$this->say(t('ac_table_exists', $tb));
				continue;
			}
			foreach ($stmts as $sql) $this->ddl($sql, $tb);
			$this->stats['tables']++; $n++;
		}
		if ($n) $this->say(t('ac_n_tables', $n), 'ok');
	}

	/** Views (after the functions) in dependency order – their definition as written in SQL Server, replaced when they exist. */
	private function createViewsMs(array $views): void
	{
		$def = []; $sets = [];
		foreach ($views as $v) {
			$m = $this->s->query('SELECT definition, uses_ansi_nulls, uses_quoted_identifier FROM sys.sql_modules WHERE object_id = OBJECT_ID(' . self::nq(self::b($v)) . ')')->fetch(PDO::FETCH_NUM);
			if (!$m || (string)$m[0] === '') { $this->miss('VIEW ' . $v, t('ac_no_rights', 'view', $v)); continue; }
			$def[$v] = (string)$m[0];
			$sets[$v] = [(int)$m[1] === 1, (int)$m[2] === 1];
		}
		$done = []; $order = [];
		$visit = function (string $v, array $path) use (&$visit, &$done, &$order, $def): void {
			if (isset($done[$v]) || isset($path[$v])) return;
			$path[$v] = true;
			foreach (array_keys($def) as $o) if ($o !== $v && preg_match('/(?<![\w$#@])\[?' . preg_quote($o, '/') . '\]?(?![\w$#@])/i', $def[$v])) $visit($o, $path);
			$done[$v] = true; $order[] = $v;
		};
		foreach (array_keys($def) as $v) $visit($v, []);
		$made = 0;
		foreach ($order as $v) {
			if ($this->keeps('VIEW', $v)) continue;
			$this->msModule('VIEW', $v, $def[$v], ...$sets[$v]);
			$this->stats['views']++; $made++;
		}
		if ($made) $this->say(t('ac_n_views', $made), 'ok');
	}

	/** Drop (if it exists) and create a view / function / procedure / trigger from its definition, with the two settings SQL Server keeps for it. */
	private function msModule(string $kind, string $name, string $definition, bool $ansiNulls = true, bool $quotedIdentifier = true): void
	{
		$definition = self::msCurrentName($definition, $name);
		$drop = 'IF OBJECT_ID(' . self::nq(self::b($name)) . ') IS NOT NULL DROP ' . $kind . ' ' . self::b($name);
		$off = array_values(array_filter([$ansiNulls ? '' : 'ANSI_NULLS', $quotedIdentifier ? '' : 'QUOTED_IDENTIFIER']));
		if ($this->o['export']) {
			$this->emit("\n$drop;\nGO\n" . implode('', array_map(static fn($x) => "SET $x OFF;\nGO\n", $off)) . rtrim($definition) . "\nGO\n" . implode('', array_map(static fn($x) => "SET $x ON;\nGO\n", $off)));
			return;
		}
		if ($this->o['dry']) return;
		$this->t->exec($drop);
		foreach ($off as $x) $this->t->exec("SET $x OFF");
		try { $this->t->exec($definition); } finally { foreach ($off as $x) $this->t->exec("SET $x ON"); }
	}

	/** SQL Server keeps the text of a module as it was typed: after sp_rename it still creates the OLD name – the current one is put in. */
	public static function msCurrentName(string $definition, string $name): string
	{
		$part = '(?:\[(?:[^\]]|\]\])+\]|"(?:[^"]|"")+"|[\w$#@]+)';
		if (!preg_match('~^((?:\s+|--[^\n]*\n|/\*.*?\*/)*CREATE\s+(?:OR\s+ALTER\s+)?(?:VIEW|PROCEDURE|PROC|FUNCTION|TRIGGER)\s+(?:' . $part . '\s*\.\s*)*)(' . $part . ')~isu', $definition, $m)) return $definition;
		$old = $m[2][0] === '[' ? str_replace(']]', ']', substr($m[2], 1, -1)) : ($m[2][0] === '"' ? str_replace('""', '"', substr($m[2], 1, -1)) : $m[2]);
		return strcasecmp($old, $name) === 0 ? $definition : $m[1] . self::b($name) . substr($definition, strlen($m[0]));
	}

	/** Functions (scalar, inline and table-valued) or procedures, in the order they were created (a function may use an older one). */
	private function routinesMs(string $kind, string $stat): void
	{
		$types = $kind === 'FUNCTION' ? "'FN', 'IF', 'TF'" : "'P'";
		$n = 0;
		$list = $this->s->query("SELECT o.name, m.definition, m.uses_ansi_nulls, m.uses_quoted_identifier FROM sys.objects o LEFT JOIN sys.sql_modules m ON m.object_id = o.object_id
			WHERE o.type IN ($types) AND o.schema_id = SCHEMA_ID() AND o.is_ms_shipped = 0 ORDER BY o.create_date, o.name")->fetchAll(PDO::FETCH_NUM);
		foreach ($list as [$name, $def, $an, $qi]) {
			if ($def === null || $def === '') { $this->miss($kind . ' ' . $name, t('ac_no_rights', strtolower($kind), $name)); continue; }   // encrypted or no VIEW DEFINITION right
			if ($this->keeps($kind, (string)$name)) continue;
			$this->msModule($kind, (string)$name, (string)$def, (int)$an === 1, (int)$qi === 1);
			$this->stats[$stat]++; $n++;
		}
		if ($n) $this->say(t('ac_n_' . $stat, $n), 'ok');
		elseif (!$list) $this->say(t('ac_none_found'));
	}

	/** DML triggers of the chosen tables and views (INSTEAD OF); a disabled one is disabled in the copy too. */
	private function triggersMs(array $tables): void
	{
		$n = 0;
		$tset = array_flip($tables);
		foreach ($this->s->query('SELECT tr.name, OBJECT_NAME(tr.parent_id), m.definition, tr.is_disabled, m.uses_ansi_nulls, m.uses_quoted_identifier FROM sys.triggers tr LEFT JOIN sys.sql_modules m ON m.object_id = tr.object_id
			WHERE tr.parent_class = 1 AND tr.is_ms_shipped = 0 ORDER BY tr.name')->fetchAll(PDO::FETCH_NUM) as [$name, $tb, $def, $off, $an, $qi]) {
			if (!isset($tset[(string)$tb])) continue;
			if ($def === null || $def === '') { $this->miss('TRIGGER ' . $name, t('ac_no_rights', 'trigger', $name)); continue; }
			if ($this->keeps('TRIGGER', (string)$name)) continue;
			$this->msModule('TRIGGER', (string)$name, (string)$def, (int)$an === 1, (int)$qi === 1);
			if ((int)$off === 1) $this->ddl('DISABLE TRIGGER ' . self::b((string)$name) . ' ON ' . self::b((string)$tb), (string)$tb);
			$n++;
		}
		$this->stats['triggers'] += $n;
		if ($n) $this->say(t('ac_n_triggers', $n), 'ok');
	}

	/** Foreign keys between the copied tables – added after the data, so the order of the tables does not matter. */
	private function foreignKeysMs(array $tables): void
	{
		$fks = $this->fksMs($tables);
		if (!$fks) return;
		$this->step(t('ac_s_fks'));
		$n = 0;
		foreach ($fks as $f) {
			if (!$this->o['export'] && !$this->o['dry'] && $this->o['db_mode'] === 'add' && $this->t->query('SELECT OBJECT_ID(' . self::nq(self::b((string)$f['name'])) . ')')->fetchColumn() !== null) continue;
			$this->ddl(self::msForeignKeySql($f), (string)$f['tb']);
			if ($f['off']) $this->ddl('ALTER TABLE ' . self::b((string)$f['tb']) . ' NOCHECK CONSTRAINT ' . self::b((string)$f['name']), (string)$f['tb']);
			$n++;
		}
		if ($n) $this->say(t('ac_n_fks', $n), 'ok');
	}

	/** SQL file: drop the foreign keys of the copied tables first, so the file can run again on the same database (DROP TABLE would fail). */
	private function dropForeignKeysMs(array $tables): void
	{
		foreach ($this->fksMs($tables) as $f) {
			$this->emit("\nIF OBJECT_ID(" . self::nq(self::b((string)$f['name'])) . ", N'F') IS NOT NULL ALTER TABLE " . self::b((string)$f['tb'])
				. ' DROP CONSTRAINT ' . self::b((string)$f['name']) . ";\nGO\n");
		}
	}

	/** @return array<int, array{name: string, tb: string, rt: string, del: string, upd: string, off: bool, loose: bool, c: list<string>, r: list<string>}> foreign keys whose table and referenced table are both in $tables */
	private function fksMs(array $tables): array
	{
		$tset = array_flip($tables);
		$fks = [];
		foreach ($this->s->query('SELECT fk.object_id, fk.name, OBJECT_NAME(fk.parent_object_id), OBJECT_NAME(fk.referenced_object_id), fk.delete_referential_action_desc, fk.update_referential_action_desc, fk.is_disabled, fk.is_not_trusted
			FROM sys.foreign_keys fk WHERE fk.schema_id = SCHEMA_ID() ORDER BY fk.name')->fetchAll(PDO::FETCH_NUM) as [$id, $name, $tb, $rt, $del, $upd, $off, $loose]) {
			if (isset($tset[(string)$tb], $tset[(string)$rt])) $fks[(int)$id] = ['name' => $name, 'tb' => $tb, 'rt' => $rt, 'del' => $del, 'upd' => $upd, 'off' => (int)$off === 1, 'loose' => (int)$loose === 1, 'c' => [], 'r' => []];
		}
		if (!$fks) return [];
		foreach ($this->s->query('SELECT fkc.constraint_object_id, pc.name, rc.name FROM sys.foreign_key_columns fkc
			JOIN sys.columns pc ON pc.object_id = fkc.parent_object_id AND pc.column_id = fkc.parent_column_id
			JOIN sys.columns rc ON rc.object_id = fkc.referenced_object_id AND rc.column_id = fkc.referenced_column_id
			ORDER BY fkc.constraint_object_id, fkc.constraint_column_id')->fetchAll(PDO::FETCH_NUM) as [$id, $c, $r]) {
			if (isset($fks[(int)$id])) { $fks[(int)$id]['c'][] = $c; $fks[(int)$id]['r'][] = $r; }
		}
		return $fks;
	}

	public static function msForeignKeySql(array $f): string
	{
		$act = static fn(string $a) => str_replace('_', ' ', strtoupper($a));
		$cols = static fn(array $l) => implode(', ', array_map(static fn($x) => self::b((string)$x), $l));
		// a constraint whose rows were never checked (WITH NOCHECK): checking them now could fail
		return 'ALTER TABLE ' . self::b((string)$f['tb']) . (!empty($f['loose']) || !empty($f['off']) ? ' WITH NOCHECK' : '') . ' ADD CONSTRAINT ' . self::b((string)$f['name']) . ' FOREIGN KEY (' . $cols($f['c']) . ') REFERENCES '
			. self::b((string)$f['rt']) . ' (' . $cols($f['r']) . ') ON DELETE ' . $act((string)$f['del']) . ' ON UPDATE ' . $act((string)$f['upd']);
	}

	/** One value of a row as SQL Server literal (export, and binary values in direct inserts). */
	public static function msLiteral(mixed $x, bool $binary): string
	{
		if ($x === null) return 'NULL';
		if (is_resource($x)) $x = stream_get_contents($x);
		if ($binary) return $x === '' ? '0x' : '0x' . bin2hex((string)$x);
		$x = (string)$x;
		// a line of a text that says only GO ends the batch for sqlcmd and Management Studio, in the middle of the text: the literal is cut there
		$cut = preg_split('/(?<=\n)(?=[ \t]*GO[ \t]*\d*[ \t]*(?:\r?\n|$))/i', $x) ?: [$x];
		return count($cut) === 1 ? self::nq($x) : "(CAST(N'' AS nvarchar(max)) + " . implode(' + ', array_map([self::class, 'nq'], $cut)) . ')';
	}

	/**
	 * How a column is read so that nothing is rounded on the way, and what its literal looks like: [expression, kind]. kind: 'n' = number as it is,
	 * 'x' = 0x… as it is, 'u:<type>' = 0x… of a CLR type, 't' = text. The driver would round float (15 digits) and money (2).
	 */
	public static function msRead(string $col, string $type, int $version): array
	{
		$c = self::b($col);
		return match ($type) {
			'float', 'real' => ['CONVERT(varchar(60), ' . $c . ', ' . ($version >= 13 ? 3 : 2) . ')', 'n'],      // 3 = exact, from SQL Server 2016 on
			'money', 'smallmoney' => ['CONVERT(varchar(60), ' . $c . ', 2)', 'n'],
			'tinyint', 'smallint', 'int', 'bigint', 'decimal', 'numeric', 'bit' => [$c, 'n'],
			'datetime', 'smalldatetime', 'datetime2', 'datetimeoffset' => ['CONVERT(varchar(40), ' . $c . ', 126)', 't'],   // the same in every language
			'varbinary', 'binary', 'image' => ['CONVERT(varchar(max), CAST(' . $c . ' AS varbinary(max)), 1)', 'x'],
			'hierarchyid', 'geometry', 'geography' => ['CONVERT(varchar(max), CAST(' . $c . ' AS varbinary(max)), 1)', 'u:' . $type],
			'sql_variant' => ['CONVERT(nvarchar(4000), ' . $c . ')', 't'],
			default => [$c, 't'],
		};
	}

	private function copyRowsMs(string $tb, bool $sysRows, bool $appRows): void
	{
		$oid = (int)$this->s->query('SELECT OBJECT_ID(' . self::nq(self::b($tb)) . ')')->fetchColumn();
		// computed columns and rowversion are written by SQL Server itself
		$cols = $this->s->query('SELECT c.name, COALESCE(TYPE_NAME(c.system_type_id), TYPE_NAME(c.user_type_id)), c.is_identity, TYPE_NAME(c.user_type_id) FROM sys.columns c WHERE c.object_id = ' . $oid
			. ' AND c.is_computed = 0 AND c.system_type_id <> 189 ORDER BY c.column_id')->fetchAll(PDO::FETCH_NUM);
		if (!$cols) return;
		$names = array_column($cols, 0);
		$version = (int)$this->s->query("SELECT CONVERT(int, PARSENAME(CONVERT(varchar(40), SERVERPROPERTY('ProductVersion')), 4))")->fetchColumn();
		$read = []; $kind = [];
		foreach ($cols as $i => [$cn, $ty, , $uty]) {
			$ty = in_array(strtolower((string)$uty), ['hierarchyid', 'geometry', 'geography'], true) ? strtolower((string)$uty) : strtolower((string)$ty);
			[$read[$i], $kind[$i]] = self::msRead((string)$cn, $ty, $version);
			if ($ty === 'sql_variant') $this->miss('SQL_VARIANT ' . $tb . '.' . $cn, t('ac_ms_variant', $tb . '.' . $cn));
		}
		$identity = (bool)array_filter($cols, static fn($c) => (int)$c[2] === 1);
		$where = '';
		$pk = $tb . '_id';
		if (str_starts_with($tb, 'zzzzsys') && in_array($pk, $names, true) && !($sysRows && $appRows)) {
			$where = ' WHERE ' . self::b($pk) . ($sysRows ? '' : ' NOT') . " LIKE 'nu%'";
		}
		$total = (int)$this->s->query('SELECT COUNT(*) FROM ' . self::b($tb) . $where)->fetchColumn();
		if ($this->o['dry']) { if ($total) { $this->stats['rows'] += $total; $this->say(t('ac_n_rows', $tb, $total)); } return; }
		$this->counts[$tb] = $total;
		if ($total > 0) {
			$pkCols = $this->s->query('SELECT c.name FROM sys.indexes i JOIN sys.index_columns ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id
				JOIN sys.columns c ON c.object_id = ic.object_id AND c.column_id = ic.column_id WHERE i.is_primary_key = 1 AND i.object_id = ' . $oid . ' ORDER BY ic.key_ordinal')->fetchAll(PDO::FETCH_COLUMN);
			$order = $pkCols ? ' ORDER BY ' . implode(', ', array_map(static fn($c) => self::b((string)$c), $pkCols)) : '';
			$n = $this->writeRowsMs($tb, $names, $read, $kind, $where . $order, $identity);
			$this->counts[$tb] = $n;
			$this->stats['rows'] += $n;
			$this->say(t('ac_n_rows', $tb, $n));
		}
		// the next number of an IDENTITY column: deleted rows at the end must not give their numbers away again
		if ($identity) $this->optionalMs('IDENTITY ' . $tb, function () use ($tb, $oid, $total): void {
			[$last, $incr] = $this->s->query('SELECT CONVERT(varchar(50), last_value), CONVERT(varchar(50), increment_value) FROM sys.identity_columns WHERE object_id = ' . $oid)->fetch(PDO::FETCH_NUM) ?: [null, null];
			if ($last === null || !preg_match('/^-?\d{1,17}$/', (string)$last)) return;
			$next = $total > 0 ? (int)$last : (int)$last + (int)$incr;         // on a table never filled the number itself comes next
			$this->ddl('DBCC CHECKIDENT (' . self::nq(self::b($tb)) . ', RESEED, ' . $next . ') WITH NO_INFOMSGS', $tb);
		});
	}

	/** The rows of a table, read with ONE select from start to end (pages without a unique order could repeat or skip rows). @return int rows */
	private function writeRowsMs(string $tb, array $names, array $read, array $kind, string $tail, bool $identity): int
	{
		$colList = '(' . implode(', ', array_map([self::class, 'b'], $names)) . ')';
		$params = max(1, count(array_filter($kind, static fn($k) => $k === 'n' || $k === 't')));
		$batch = max(1, min(1000, intdiv(2000, $params)));                        // max. 1000 rows per INSERT, 2100 parameters
		$export = (bool)$this->o['export'];
		if ($export) $this->emit("\n-- " . $tb . "\n");
		$idOn = 'SET IDENTITY_INSERT ' . self::b($tb) . ' ON';
		$idOff = 'SET IDENTITY_INSERT ' . self::b($tb) . ' OFF';
		if ($identity) { if ($export) $this->emit($idOn . ";\n"); else $this->t->exec($idOn); }
		$n = 0; $tuples = []; $bind = []; $bytes = 0;
		$flush = function () use (&$tuples, &$bind, &$bytes, &$n, $export, $tb, $colList): void {
			if (!$tuples) return;
			$sql = 'INSERT INTO ' . self::b($tb) . ' ' . $colList . " VALUES\n" . implode(",\n", $tuples);
			if ($export) $this->emit($sql . ";\n");
			else {
				$st = $this->t->prepare($sql);
				foreach ($bind as $k => $x) $st->bindValue($k + 1, $x, $x === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
				$st->execute();
			}
			$n += count($tuples);
			$tuples = []; $bind = []; $bytes = 0;
		};
		try {
			$rs = $this->s->query('SELECT ' . implode(', ', array_map(static fn($e, $i) => $e . ' AS c' . $i, $read, array_keys($read))) . ' FROM ' . self::b($tb) . $tail);
			$rs->setFetchMode(PDO::FETCH_NUM);
			foreach ($rs as $r) {
				$v = [];
				foreach ($r as $i => $x) {
					$k = $kind[$i];
					if ($x !== null && !is_string($x) && !is_resource($x)) $x = is_float($x) ? NuDB::floatText($x) : (string)(int)$x;
					if ($k === 'n' && $x !== null) $x = (string)preg_replace('/^(-?)\./', '${1}0.', (string)$x);   // the driver writes .5: all rows of a column as numbers, never mixed with texts
					if ($x === null) $v[] = 'NULL';
					elseif ($k === 'x') $v[] = (string)$x;                             // already 0x…
					elseif ($k[0] === 'u') $v[] = 'CAST(' . $x . ' AS ' . substr($k, 2) . ')';
					elseif ($k === 'n' && preg_match(self::NUMBER, (string)$x)) $v[] = (string)$x;
					elseif ($export) $v[] = self::msLiteral($x, false);
					else { $v[] = '?'; $bind[] = is_resource($x) ? stream_get_contents($x) : $x; }
				}
				$line = '(' . implode(', ', $v) . ')';
				$tuples[] = $line; $bytes += strlen($line);
				if (count($tuples) >= $batch || $bytes >= self::BATCH_BYTES) $flush();
			}
			$flush();
		} finally {
			if ($identity) { if ($export) $this->emit($idOff . ";\n"); else $this->t->exec($idOff); }
		}
		if ($export) $this->emit("GO\n");
		return $n;
	}

	/** A part of the export that needs more of the catalog than every SQL Server version or login gives: an error names the part and the rest goes on. */
	private function optionalMs(string $what, callable $fn): void
	{
		try { $fn(); } catch (PDOException $e) { $this->miss($what, t('ac_obj_failed', $what, $this->srcDb, $e->getMessage())); }
	}

	/** User-defined types (also table types) and sequences: before the tables and routines that use them. */
	private function beforeTablesMs(): void
	{
		$this->optionalMs('TYPE', function (): void {
			foreach ($this->s->query('SELECT t.name, TYPE_NAME(t.system_type_id) AS type_name, t.max_length, t.precision, t.scale, t.is_nullable FROM sys.types t
				WHERE t.is_user_defined = 1 AND t.is_table_type = 0 AND t.is_assembly_type = 0 AND t.schema_id = SCHEMA_ID() ORDER BY t.name')->fetchAll(PDO::FETCH_ASSOC) as $t) {
				$this->ddl('IF TYPE_ID(' . self::nq(self::b((string)$t['name'])) . ') IS NULL CREATE TYPE ' . self::b((string)$t['name']) . ' FROM ' . self::msType($t) . ((int)$t['is_nullable'] ? ' NULL' : ' NOT NULL'), (string)$t['name']);
			}
			foreach ($this->s->query('SELECT name, type_table_object_id FROM sys.table_types WHERE is_user_defined = 1 AND schema_id = SCHEMA_ID() ORDER BY name')->fetchAll(PDO::FETCH_NUM) as [$name, $oid]) {
				$sql = self::msDefinition($this->s, (string)$name, $this->srcCollation, '', null, false, (int)$oid);
				foreach (array_slice($sql, 1) as $ignored) $this->miss('INDEX ' . $name, t('ac_index_skipped', '?', (string)$name, 'TYPE'));
				$this->ddl('IF TYPE_ID(' . self::nq(self::b((string)$name)) . ') IS NULL ' . self::msTableType((string)$name, $sql[0]), (string)$name);
			}
		});
		$this->optionalMs('SEQUENCE', function (): void {
			foreach ($this->s->query('SELECT name, TYPE_NAME(system_type_id) AS ty, precision, CONVERT(varchar(50), increment) AS inc, CONVERT(varchar(50), minimum_value) AS lo, CONVERT(varchar(50), maximum_value) AS hi,
				is_cycling, is_cached, cache_size, CONVERT(varchar(50), current_value) AS cur FROM sys.sequences WHERE schema_id = SCHEMA_ID() ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) as $q) {
				$n = self::b((string)$q['name']);
				$next = (string)$q['cur'];                                              // current_value was given out already (or is the start): go on after it
				if (preg_match('/^-?\d{1,17}$/', $next) && preg_match('/^-?\d{1,17}$/', (string)$q['inc'])) {
					$to = (int)$next + (int)$q['inc'];
					if ((float)$to <= (float)$q['hi'] && (float)$to >= (float)$q['lo']) $next = (string)$to;
				}
				$type = (string)$q['ty'] . (in_array($q['ty'], ['decimal', 'numeric'], true) ? '(' . (int)$q['precision'] . ', 0)' : '');
				$create = "CREATE SEQUENCE $n AS $type START WITH $next INCREMENT BY {$q['inc']} MINVALUE {$q['lo']} MAXVALUE {$q['hi']}" . ((int)$q['is_cycling'] ? ' CYCLE' : ' NO CYCLE')
					. ((int)$q['is_cached'] ? ' CACHE' . ((int)$q['cache_size'] ? ' ' . (int)$q['cache_size'] : '') : ' NO CACHE');
				$this->ddl('IF OBJECT_ID(' . self::nq($n) . ", N'SO') IS NULL EXEC(" . self::nq($create) . ') ELSE EXEC(' . self::nq("ALTER SEQUENCE $n RESTART WITH $next") . ')', (string)$q['name']);
			}
		});
	}

	/** CREATE TABLE of msTableSql() as CREATE TYPE … AS TABLE: its constraints have no names. */
	public static function msTableType(string $name, string $create): string
	{
		$b = self::b($name);
		return 'CREATE TYPE ' . $b . ' AS TABLE' . preg_replace('/\bCONSTRAINT \[(?:[^\]]|\]\])+\] (?=PRIMARY KEY|UNIQUE|CHECK|DEFAULT)/', '', substr($create, strlen('CREATE TABLE ' . $b)));
	}

	/** After the rows: loosely checked constraints, disabled indexes, indexes of views, synonyms, descriptions – and the names of what is not exported. */
	private function afterTablesMs(array $tables, array $views, bool $whole): void
	{
		$tset = array_flip($tables);
		$this->optionalMs('CHECK', function () use ($tset): void {
			foreach ($this->s->query('SELECT name, OBJECT_NAME(parent_object_id), definition, is_disabled FROM sys.check_constraints WHERE schema_id = SCHEMA_ID() AND (is_disabled = 1 OR is_not_trusted = 1) ORDER BY name')->fetchAll(PDO::FETCH_NUM) as [$n, $tb, $def, $off]) {
				if (!isset($tset[(string)$tb])) continue;
				$this->ddl('ALTER TABLE ' . self::b((string)$tb) . ' WITH NOCHECK ADD CONSTRAINT ' . self::b((string)$n) . ' CHECK ' . $def, (string)$tb);
				if ((int)$off === 1) $this->ddl('ALTER TABLE ' . self::b((string)$tb) . ' NOCHECK CONSTRAINT ' . self::b((string)$n), (string)$tb);
			}
		});
		$this->optionalMs('INDEX', function () use ($tset, $views): void {
			foreach ($views as $v) {                                                   // indexed views: only their indexes, the view exists already
				foreach (array_slice(self::msDefinition($this->s, (string)$v, $this->srcCollation), 1) as $sql) $this->ddl($sql, (string)$v);
			}
			foreach ($this->s->query("SELECT OBJECT_NAME(i.object_id), i.name FROM sys.indexes i JOIN sys.objects o ON o.object_id = i.object_id WHERE i.is_disabled = 1 AND i.type_desc = 'NONCLUSTERED' AND o.type = 'U'
				AND o.schema_id = SCHEMA_ID()")->fetchAll(PDO::FETCH_NUM) as [$tb, $n]) if (isset($tset[(string)$tb])) $this->ddl('ALTER INDEX ' . self::b((string)$n) . ' ON ' . self::b((string)$tb) . ' DISABLE', (string)$tb);
		});
		$this->optionalMs('DESCRIPTION', function () use ($tset, $views): void {
			$schema = (string)$this->s->query('SELECT SCHEMA_NAME()')->fetchColumn();
			$vset = array_flip($views);
			foreach ($this->s->query("SELECT ep.name, CONVERT(nvarchar(4000), ep.value), o.name, c.name FROM sys.extended_properties ep JOIN sys.objects o ON o.object_id = ep.major_id
				LEFT JOIN sys.columns c ON c.object_id = ep.major_id AND c.column_id = ep.minor_id WHERE ep.class = 1 AND o.type IN ('U', 'V') AND o.schema_id = SCHEMA_ID() AND ep.value IS NOT NULL
				ORDER BY o.name, ep.minor_id, ep.name")->fetchAll(PDO::FETCH_NUM) as [$n, $val, $obj, $col]) {
				if (!isset($tset[(string)$obj]) && !isset($vset[(string)$obj])) continue;
				$this->ddl('DECLARE @v nvarchar(4000) = ' . self::msLiteral((string)$val, false) . '; EXEC sys.sp_addextendedproperty @name = ' . self::nq((string)$n) . ", @value = @v, @level0type = N'SCHEMA', @level0name = " . self::nq($schema)
					. ', @level1type = ' . (isset($vset[(string)$obj]) ? "N'VIEW'" : "N'TABLE'") . ', @level1name = ' . self::nq((string)$obj)
					. ($col !== null ? ", @level2type = N'COLUMN', @level2name = " . self::nq((string)$col) : ''), (string)$obj);
			}
		});
		if (!$whole) return;
		$this->optionalMs('SYNONYM', function (): void {
			foreach ($this->s->query('SELECT name, base_object_name FROM sys.synonyms WHERE schema_id = SCHEMA_ID() ORDER BY name')->fetchAll(PDO::FETCH_NUM) as [$n, $base]) {
				$this->ddl('IF OBJECT_ID(' . self::nq(self::b((string)$n)) . ", N'SN') IS NULL CREATE SYNONYM " . self::b((string)$n) . ' FOR ' . $base, (string)$n);
			}
		});
		// what this export does not know: named, so the backup does not look more complete than it is
		foreach (["SELECT SCHEMA_NAME(schema_id) + '.' + name, type_desc FROM sys.objects WHERE schema_id <> SCHEMA_ID() AND is_ms_shipped = 0 AND type IN ('U', 'V', 'P', 'FN', 'IF', 'TF', 'SO', 'SN')",
			"SELECT name, type_desc FROM sys.objects WHERE schema_id = SCHEMA_ID() AND is_ms_shipped = 0 AND type IN ('PC', 'FS', 'FT', 'AF', 'TA')",
			"SELECT OBJECT_NAME(object_id), 'FULLTEXT INDEX' FROM sys.fulltext_indexes", "SELECT name, 'SYSTEM VERSIONING' FROM sys.tables WHERE temporal_type = 2",
			"SELECT name, 'DATABASE TRIGGER' FROM sys.triggers WHERE parent_class = 0 AND is_ms_shipped = 0"] as $sql) {
			try {
				foreach ($this->s->query($sql)->fetchAll(PDO::FETCH_NUM) as [$n, $k]) $this->miss($k . ' ' . $n, t('ac_ms_not_exported', $k . ' ' . $n));
			} catch (PDOException $ig) { nu_ignored($ig, 'not every version has these'); }
		}
	}

	// ------------------------------------------------------------------ files

	private function copyFiles(): void
	{
		$sp = (string)realpath((string)$this->o['source_path']);
		$tp = self::normPath((string)$this->o['target_path']);
		$this->step(t('ac_s_files', $sp, $tp));
		$ex = array_values(array_filter(array_map(static fn($e) => trim(str_replace('\\', '/', $e), '/ '), (array)$this->o['excludes'])));
		if (is_dir($tp) && (new FilesystemIterator($tp))->valid()) {
			if ($this->o['file_mode'] === 'clear') {
				$this->say(t('ac_folder_clearing', $tp), 'warn');
				if (!$this->o['dry']) self::clearDir($tp);
			}
		}
		if (!$this->o['dry'] && !is_dir($tp) && !@mkdir($tp, 0775, true)) throw new RuntimeException(t('ac_err_mkdir', $tp));
		$own = [];
		if ($this->sq && $this->o['parts'] && ($live = realpath((string)nu_cfg('nuConfigDBName'))) !== false) foreach (['', '-wal', '-shm', '-journal'] as $x) $own[str_replace('\\', '/', $live) . $x] = true;
		$it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
			new RecursiveDirectoryIterator($sp, FilesystemIterator::SKIP_DOTS),
			static function (SplFileInfo $f) use ($sp, $ex, $own): bool {
				$rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($sp))), '/');
				foreach ($ex as $e) if ($rel === $e || str_starts_with($rel, $e . '/') || $f->getFilename() === $e) return false;
				if (isset($own[str_replace('\\', '/', $f->getPathname())])) return false;      // the running database: copied as a database, not as a file in use
				if (preg_match('~(^|/)custom/pages/[^/]+/secrets\.php$~', $rel)) return false;    // secrets of page forms are never copied
				return !$f->isLink();
			}), RecursiveIteratorIterator::SELF_FIRST);
		foreach ($it as $f) {
			$rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($sp))), '/');
			$dst = $tp . '/' . $rel;
			if ($f->isDir()) { if (!$this->o['dry'] && !is_dir($dst)) @mkdir($dst, 0775, true); continue; }
			$size = (int)$f->getSize();
			if (!$this->o['dry'] && (!@copy($f->getPathname(), $dst) || (int)@filesize($dst) !== $size)) { $this->warn(t('ac_copy_failed', $rel)); clearstatcache(true, $dst); continue; }
			$this->stats['files']++;
			$this->stats['bytes'] += $size;
		}
		$this->say(t('ac_n_files', $this->stats['files'], round($this->stats['bytes'] / 1048576, 1)), 'ok');
		if (!$this->o['parts'] && !$this->o['target']['db']) return;
		$found = false;
		// database settings of the copy: nuBuilder's nuconfig.php and nuBuilder Next's own (in its folder inside nuBuilder)
		$rel = ltrim(str_replace('\\', '/', substr(str_replace('\\', '/', NU_ROOT), strlen(str_replace('\\', '/', $sp)))), '/');
		foreach (array_unique(['nuconfig.php', ($rel !== '' && !str_starts_with($rel, '..') ? $rel . '/nuconfig.php' : 'nuconfig.php')]) as $cfg) {
			$file = $tp . '/' . $cfg;
			if ($this->o['dry']) { if (is_file($sp . '/' . $cfg)) $this->say(t('ac_would_config', $cfg)); continue; }
			if (!is_file($file)) continue;
			$found = true;
			$tg = $this->o['target'] + ($this->sq && !self::isFileTarget((string)$this->o['target']['db']) ? ['type' => 'mysql'] : []);
			if (self::updateConfig($file, $tg)) $this->say(t('ac_config_done', $cfg), 'ok'); else { $this->warn(t('ac_config_failed', $cfg)); $this->unsafe[] = $cfg; }
		}
		if ($this->o['dry']) return;
		if (!$found) { $this->warn(t('ac_config_none')); $this->unsafe[] = 'nuconfig.php'; }
		if ($this->o['parts']) return;
		// files only: the copy uses the database named on the page – is it there, and is it not the one of this installation?
		try {
			$this->t = self::isFileTarget((string)$this->o['target']['db']) ? null : $this->connect((string)$this->o['target']['db']);
			$own = $this->t ? $this->isSource() : realpath(self::filePath((string)$this->o['target']['db'])) === realpath((string)nu_cfg('nuConfigDBName'));
			if ($own) { $this->warn(t('ac_files_own_db', (string)$this->o['target']['db'])); $this->unsafe[] = t('ac_u_db'); }
		} catch (Throwable $e) {
			$this->warn(t('ac_files_no_db', (string)$this->o['target']['db'], $e->getMessage()));
			$this->unsafe[] = t('ac_u_db');
		}
	}

	private static function clearDir(string $dir): void
	{
		$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
		foreach ($it as $f) { $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
	}

	/** Set $nuConfigDBHost / Name / Port / User / Password / CharacterSet / Collate in a copied nuconfig.php (first assignment). */
	public static function updateConfig(string $file, array $t): bool
	{
		$src = (string)@file_get_contents($file);
		if ($src === '') return false;
		// $t['type']: the database type of the copy when it differs from the source's (SQLite → MySQL); a file target: only the path
		if (self::isFileTarget((string)$t['db'])) $set = ['nuConfigDBType' => 'sqlite', 'nuConfigDBName' => self::filePath((string)$t['db'])];
		else $set = (isset($t['type']) ? ['nuConfigDBType' => (string)$t['type']] : []) + ['nuConfigDBHost' => (string)$t['host'], 'nuConfigDBName' => (string)$t['db'],
			'nuConfigDBUser' => (string)$t['user'], 'nuConfigDBPassword' => (string)$t['password'],
			'nuConfigDBPort' => (int)($t['port'] ?: 3306), 'nuConfigDBCharacterSet' => (string)($t['charset'] ?? ''), 'nuConfigDBCollate' => (string)($t['collation'] ?? '')];
		$changed = 0;
		$add = []; $last = [];
		// a setting at the start of a line or behind another one on the same line, not in a comment
		foreach ($set as $var => $val) {
			$lit = is_int($val) ? (string)$val : '"' . addcslashes($val, "\"\\\$") . '"';
			// worked out, or set more than once (a branch per server …): the value is written once more at the end of the file, where it counts
			if (preg_match_all('/^(?!\s*(?:\/\/|#|\*)).*?\$' . $var . '\s*=(?!=)\s*([^;\n]*)/m', $src, $all) && (count($all[1]) > 1 || !preg_match('/^("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|[0-9]+)\s*$/', $all[1][0]))) {
				$last[] = '$' . $var . ' = ' . $lit . ';';
				continue;
			}
			$n = 0;
			$src = preg_replace_callback('/^((?!\s*(?:\/\/|#|\*))(?:[^\n]*;)?\s*\$' . $var . '\s*=\s*)("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|[0-9]+)(\s*;)/m', static function ($m) use ($lit, &$changed, &$n) {
				$changed++; $n++; return $m[1] . $lit . $m[3]; }, $src, 1) ?? $src;
			// a variable the file does not set yet (an SQLite nuconfig.php has no host / user): added below the opening tag
			if ($n === 0 && (isset($t['type']) || $var === 'nuConfigDBType')) $add[] = '$' . $var . ' = ' . $lit . ';';
		}
		if ($add) {
			$src = (string)preg_replace('/^<\?php[^\n]*\n/', "\$0" . implode("\n", $add) . "\n", $src, 1, $c);
			if ($c) $changed += count($add);
		}
		if ($last) {
			$block = "\n// App cloner: the database of this copy – the settings above are worked out or set several times\n" . implode("\n", $last) . "\n";
			$tail = '';
			if (preg_match('/\?>\s*$/', $src, $m, PREG_OFFSET_CAPTURE)) { $tail = (string)$m[0][0]; $src = substr($src, 0, (int)$m[0][1]); }
			$src = rtrim($src) . "\n" . $block . $tail;
			$changed += count($last);
		}
		try { $parsed = token_get_all($src, TOKEN_PARSE); } catch (Throwable) { return false; }
		if (!$parsed) return false;
		return $changed > 0 && @file_put_contents($file, $src) === strlen($src);
	}
}
