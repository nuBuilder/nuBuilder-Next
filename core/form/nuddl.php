<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Portable table changes for the form builder: CREATE TABLE for new forms and ADD COLUMN for new objects.
 * Column types are abstract and mapped per driver:
 *   text (length, default 255) · longtext · int · bigint · decimal (length "15,2") · date · datetime · time · bool · id (varchar 25)
 */
final class NuDDL
{
	public const TYPES = ['text', 'longtext', 'int', 'bigint', 'decimal', 'date', 'datetime', 'time', 'bool', 'id', 'uuid'];

	/** Standard audit columns, filled by NuRecord::save when the form has {"nunext":{"audit":true}}. */
	public const AUDIT = [
		'created_at' => 'datetime', 'created_by' => ['text', '50'],
		'updated_at' => 'datetime', 'updated_by' => ['text', '50'],
	];

	public static function validName(string $name): bool
	{
		return (bool)preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $name);
	}

	/**
	 * MySQL table options for new tables that are joined with nuBuilder's tables: same character set and collation
	 * as zzzzsys_object (joins between different collations fail with "Illegal mix of collations").
	 */
	public static function mysqlTableOptions(string $like = 'zzzzsys_object', ?NuDB $db = null): string
	{
		static $cache = [];
		if (isset($cache[$like])) return $cache[$like];
		$coll = '';
		try {
			// $db: the installer's connection – nu_db() needs nuconfig.php, which the installer writes only afterwards
			$coll = (string)($db ?? nu_db())->value('SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$like]);
		} catch (Throwable $ig) { nu_ignored($ig); }
		if (!preg_match('/^(utf8mb4|utf8mb3|utf8)_\w+$/', $coll, $m)) return $cache[$like] = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
		return $cache[$like] = ' ENGINE=InnoDB DEFAULT CHARSET=' . $m[1] . ' COLLATE=' . $coll;
	}

	/**
	 * Creates a system table that may be missing (a database without nuBuilder Forte, or an older one); nothing when it exists.
	 * true = created. Columns as for createSql.
	 * @param array<string, string> $cols
	 */
	public static function ensureTable(string $table, array $cols): bool
	{
		$db = nu_db();
		if ($db->tableExists($table)) return false;
		$db->run(self::createSql($table, $cols) . $db->tableOptions());
		NuDB::forgetColumns($table);
		return true;
	}

	/**
	 * CREATE TABLE (without table options) from name => spec; the first column is the primary key (NOT NULL PRIMARY KEY).
	 * spec: "type" or "type:length" (sqlType) or "=SQL TYPE" written out; text after the first space replaces " NULL"
	 * (e.g. "int NOT NULL DEFAULT 0").
	 * @param array<string, string> $cols
	 */
	public static function createSql(string $table, array $cols): string
	{
		$out = [];
		foreach ($cols as $name => $spec) {
			[$type, $rest] = array_pad(explode(' ', $spec, 2), 2, '');
			[$t, $len] = array_pad(explode(':', $type, 2), 2, '');
			$sql = str_starts_with($t, '=') ? substr($t, 1) : self::sqlType($t, $len);
			$out[] = $name . ' ' . $sql . ($out === [] ? ' NOT NULL PRIMARY KEY' : ' ' . ($rest !== '' ? $rest : 'NULL'));
		}
		return 'CREATE TABLE ' . $table . ' (' . implode(', ', $out) . ')';
	}

	/**
	 * Column proposal for an object that stores a value but has no column in $table (design mode, live form and draft):
	 * ['name' => …, 'type' => …, 'length' => …, 'table' => …] or null (no object, no stored value, the column exists, no table).
	 */
	public static function columnProposal(string $table, ?array $object): ?array
	{
		if (!$object) return null;
		$proposal = self::typeForObject($object);
		if ($proposal === null) return null;
		$cols = nu_db()->columns($table);
		if (!$cols || NuRecord::column($cols, (string)$object['sob_all_id']) !== null) return null;
		return ['name' => (string)$object['sob_all_id'], 'type' => $proposal[0], 'length' => $proposal[1], 'table' => $table];
	}

	/** SQL type for an abstract type on the current driver. */
	public static function sqlType(string $type, string $length = ''): string
	{
		$driver = nu_db()->type;
		$length = trim($length);
		switch ($type) {
			case 'text':
				$n = max(1, min($driver === 'sqlsrv' ? 4000 : 16000, (int)($length !== '' ? $length : 255)));
				return $driver === 'sqlsrv' ? "NVARCHAR($n)" : "VARCHAR($n)";      // SQLite: text affinity, the length is kept for the designer
			case 'id':
				return $driver === 'sqlsrv' ? 'NVARCHAR(25)' : 'VARCHAR(25)';
			case 'uuid':                                   // 36 characters: new keys are UUIDs (nu_new_key)
				return $driver === 'sqlsrv' ? 'NVARCHAR(36)' : 'VARCHAR(36)';
			case 'longtext':
				return $driver === 'sqlsrv' ? 'NVARCHAR(MAX)' : ($driver === 'mysql' ? 'LONGTEXT' : 'TEXT');
			case 'int':
				return $driver === 'sqlite' ? 'INTEGER' : 'INT';
			case 'bigint':
				return $driver === 'sqlite' ? 'INTEGER' : 'BIGINT';
			case 'decimal':
				[$p, $s] = array_pad(array_map('intval', preg_split('/[,.]/', $length !== '' ? $length : '15,2')), 2, 2);
				$p = max(1, min(38, $p ?: 15));
				$s = max(0, min($p, $s));
				return "DECIMAL($p,$s)";                                       // SQLite: numeric affinity
			case 'date':
				return 'DATE';
			case 'datetime':
				return $driver === 'sqlsrv' ? 'DATETIME2(0)' : 'DATETIME';
			case 'time':
				return $driver === 'sqlsrv' ? 'TIME(0)' : 'TIME';
			case 'bool':
				return $driver === 'sqlsrv' ? 'BIT' : 'TINYINT(1)';                      // SQLite: integer affinity, the type kept for the designer
		}
		throw new InvalidArgumentException("Unknown column type '$type'");
	}

	/**
	 * $pkType 'id' (nuBuilder's id, VARCHAR(25)) or 'uuid' (VARCHAR(36): new records get a UUID).
	 * @param array $columns [['name' => …, 'type' => …, 'length' => …], …]  (primary key excluded)
	 */
	public static function createTable(string $table, string $pk, array $columns, bool $audit, bool $nulog = false, string $pkType = 'id'): void
	{
		$db = nu_db();
		$lines = [NuDB::ident($pk) . ' ' . self::sqlType($pkType === 'uuid' ? 'uuid' : 'id') . ' NOT NULL PRIMARY KEY'];
		foreach ($columns as $c) $lines[] = NuDB::ident($c['name']) . ' ' . self::sqlType($c['type'], (string)($c['length'] ?? '')) . ' NULL';
		if ($audit) {
			foreach (self::AUDIT as $name => $t) {
				[$type, $len] = is_array($t) ? $t : [$t, ''];
				$lines[] = $name . ' ' . self::sqlType($type, $len) . ' NULL';
			}
		}
		if ($nulog) $lines[] = NuDB::ident($table . '_nulog') . ' ' . self::sqlType('text', '1000') . ' NULL';   // nuBuilder: VARCHAR(1000), JSON added / edited
		$sql = 'CREATE TABLE ' . NuDB::ident($table) . " (\n  " . implode(",\n  ", $lines) . "\n)";
		if ($db->type === 'mysql') {
			$engine  = 'InnoDB';   // always (transactions, row locks); $nuConfigDBEngine is ignored
			$charset = preg_replace('/\W/', '', (string)(nu_cfg('nuConfigDBCharacterSet') ?: 'utf8mb4'));
			$collate = preg_replace('/\W/', '', (string)nu_cfg('nuConfigDBCollate'));
			// no collation set: that of nuBuilder's tables (joins with zzzzsys_user), when they have the same character set
			if ($collate === '' && preg_match('/ DEFAULT CHARSET=' . $charset . ' COLLATE=(\w+)$/', self::mysqlTableOptions(), $m)) $collate = $m[1];
			$sql .= " ENGINE=$engine DEFAULT CHARSET=$charset" . ($collate !== '' ? " COLLATE=$collate" : '');
		}
		$db->run($sql);
	}

	/**
	 * An index on a column unless one starts with it already: sub-form foreign keys – without it every form with a sub-form
	 * reads the whole child table (300,000 order items: seconds per record). MySQL / MariaDB and SQL Server. @return bool created
	 */
	public static function ensureIndex(string $table, string $column): bool
	{
		$db = nu_db();
		if (!self::validName($table) || !self::validName($column) || !$db->tableExists($table)) return false;
		if (!isset(array_change_key_case((array)$db->columns($table), CASE_LOWER)[strtolower($column)])) return false;
		if ($db->type === 'sqlsrv') {
			$has = (int)$db->value('SELECT COUNT(*) FROM sys.index_columns ic JOIN sys.columns c ON c.object_id = ic.object_id AND c.column_id = ic.column_id'
				. ' WHERE ic.object_id = OBJECT_ID(?) AND ic.key_ordinal = 1 AND c.name = ?', [$table, $column]);
		} else {
			$has = (int)$db->value('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? AND seq_in_index = 1', [$table, $column]);
		}
		if ($has) return false;
		$name = substr('ix_' . $table . '_' . $column, 0, 60);
		$db->run('CREATE INDEX ' . NuDB::ident($name) . ' ON ' . NuDB::ident($table) . ' (' . NuDB::ident($column) . ')');
		return true;
	}

	public static function dropTable(string $table): void
	{
		$db = nu_db();
		$t  = NuDB::ident($table);
		$db->run($db->dropTableSql($t));
	}

	public static function addColumn(string $table, string $name, string $type, string $length = ''): void
	{
		$db  = nu_db();
		$db->run($db->addColumnSql(NuDB::ident($table), NuDB::ident($name), self::sqlType($type, $length) . ' NULL'));
		NuDB::forgetColumns($table);
	}

	/** Abstract column type that fits a builder object: [type, length] or null when the object stores nothing. */
	public static function typeForObject(array $o): ?array
	{
		$type = (string)($o['sob_all_type'] ?? '');
		$it   = (string)($o['sob_input_type'] ?? '');
		if (NuRender::isUppy($o)) return null;                // file target "File System": nothing is stored in the record
		switch ($type) {
			case 'textarea':
			case 'editor':
				return ['longtext', ''];
			case 'lookup':
				return ['id', ''];
			case 'calc':
				return ['decimal', '15,2'];
			case 'select':
				return (string)($o['sob_select_multiple'] ?? '') === '1' ? ['longtext', ''] : ['text', '255'];
			case 'input':
				if ($it === 'button') return null;
				if ($it === 'file') return ['longtext', ''];
				$fmt = (string)($o['sob_input_format'] ?? '');
				return match ($it) {
					'checkbox'       => ['bool', ''],
					'nuDate'         => [preg_match('/hh|nn/', $fmt) ? 'datetime' : 'date', ''],
					'date'           => ['date', ''],
					'datetime-local' => ['datetime', ''],
					'time'           => ['time', ''],
					'number', 'range', 'nuNumber' => ['decimal', '15,2'],
					'nuAutoNumber'   => ['int', ''],
					default          => ['text', '255'],
				};
		}
		return null;
	}
}
