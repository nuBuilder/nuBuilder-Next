<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * What a form uses besides itself, for the Form cloner (core/nucloner.php): tables, procedures (also those they call), lookup and other
 * forms, reports and e-mail templates – found through the object settings, the list and select SQL and calls in code (a name put
 * together at run time is missed: the page lets the user add it by hand). Also the choices of the page and the two jobs with tables:
 * tables as SQL for another database, and copies of tables in this database with the new names in the copied SQL.
 */
final class NuClonerRefs
{
	/** Records of one table / size of all records the SQL may hold – more belongs into the App cloner. */
	public const MAX_ROWS  = 20000;
	public const MAX_BYTES = 8 * 1024 * 1024;
	public const KINDS = ['procedure', 'form', 'report', 'emailtemplate'];

	/** kind => [table, primary key, code column, label column] */
	public const SOURCES = [
		'procedure' => ['zzzzsys_php', 'zzzzsys_php_id', 'sph_code', 'sph_description'],
		'form' => ['zzzzsys_form', 'zzzzsys_form_id', 'sfo_code', 'sfo_description'],
		'report' => ['zzzzsys_report', 'zzzzsys_report_id', 'sre_code', 'sre_description'],
		'emailtemplate' => ['zzzzsys_email_template', 'zzzzsys_email_template_id', 'emt_code', 'emt_description'],
	];

	// ================================================================== the page's choices

	/**
	 * The page's hidden field: tables = SQL for another database (none | structure | data), copy = tables copied in this database
	 * (mode keep | empty | data + new name), items = "<kind>|<id>" ticked or not, for both jobs, extra = added by hand.
	 * @return array{tables: array<string, string>, copy: array<string, array{mode: string, name: string}>, items: array{dump: array<string, bool>, clone: array<string, bool>}, extra: list<string>, overwrite: bool}
	 */
	public static function options(mixed $v): array
	{
		$a = is_array($v) ? $v : json_decode((string)$v, true);
		if (!is_array($a)) $a = [];
		$out = ['tables' => [], 'copy' => [], 'items' => ['dump' => [], 'clone' => []], 'extra' => [], 'overwrite' => !empty($a['overwrite'])];
		foreach ((array)($a['tables'] ?? []) as $t => $m) if (in_array($m, ['none', 'structure', 'data'], true)) $out['tables'][(string)$t] = $m;
		foreach ((array)($a['copy'] ?? []) as $t => $c) {
			if (is_array($c) && in_array($c['mode'] ?? '', ['keep', 'empty', 'data'], true)) $out['copy'][(string)$t] = ['mode' => $c['mode'], 'name' => trim((string)($c['name'] ?? ''))];
		}
		foreach (['dump', 'clone'] as $job) {
			foreach ((array)($a['items'][$job] ?? []) as $k => $on) if (self::key((string)$k)) $out['items'][$job][(string)$k] = (bool)$on;
		}
		foreach ((array)($a['extra'] ?? []) as $k) if (is_string($k) && self::key($k, true)) $out['extra'][] = $k;
		$out['extra'] = array_values(array_unique($out['extra']));
		return $out;
	}

	/** "<kind>|<id>" → [kind, id] or null. @return array{0: string, 1: string}|null */
	public static function key(string $k, bool $table = false): ?array
	{
		$p = explode('|', $k, 2);
		if (count($p) !== 2 || $p[1] === '') return null;
		return in_array($p[0], self::KINDS, true) || ($table && $p[0] === 'table') ? [$p[0], $p[1]] : null;
	}

	/** May this table be offered? nuBuilder's own tables (users, settings, sessions …) never are. */
	public static function allowedTable(string $t): bool
	{
		return $t !== '' && !str_starts_with(strtolower($t), 'zzzzsys') && !str_starts_with($t, '___nu');
	}

	/** Can the tables be written as SQL for this kind of database? Column types are not converted between MySQL and SQL Server. */
	public static function sameKind(NuDB $db, string $target): bool
	{
		return ($db->type === 'sqlsrv') === ($target === 'sqlsrv');
	}

	// ================================================================== finding

	/**
	 * Everything the form and the forms copied with it use.
	 * @param list<string> $follow sub-forms / iframe forms that are copied too
	 * @param list<string> $extra  added by hand: table|<name>, procedure|<id> …
	 * @param list<string> $tabs   the chosen tabs of the form ([] = all): what only the others use is not listed
	 * @return array{tables: list<array<string, mixed>>, items: array<string, list<array<string, mixed>>>}
	 */
	public static function find(NuDB $db, string $form, array $follow = [], array $extra = [], array $tabs = []): array
	{
		$copied = array_values(array_unique(array_merge([$form], $follow)));
		$tables = []; $items = []; $queue = [];
		$table = static function (string $t, string $why) use (&$tables): void {
			if (self::allowedTable($t) && !in_array($why, $tables[$t] ?? [], true)) $tables[$t][] = $why;
		};
		$item = static function (string $kind, string $id, string $why) use (&$items, &$queue, $copied): void {
			if ($id === '' || ($kind === 'form' && (in_array($id, $copied, true) || str_starts_with($id, 'nu')))) return;
			if (!isset($items[$kind][$id])) $queue[] = [$kind, $id];
			if (!in_array($why, $items[$kind][$id] ?? [], true)) $items[$kind][$id][] = $why;
		};
		$own = [];
		foreach ($copied as $f) self::formUses($db, $f, true, $table, $item, $own, $f === $form ? $tabs : []);
		foreach ($extra as $k) {
			$p = self::key((string)$k, true);
			if ($p && $p[0] === 'table') $table($p[1], t('clr_why_hand')); elseif ($p) $item($p[0], $p[1], t('clr_why_hand'));
		}
		// what the found things use: procedures call procedures, reports have a source, forms a table – each once
		$noOwn = [];
		while ($queue) {
			[$kind, $id] = array_shift($queue);
			$d = NuProject::describe($kind, $id);
			if ($d === null) { unset($items[$kind][$id]); continue; }
			$name = self::codeOf($db, $kind, $id);
			if ($kind === 'form') {                       // its table and list only – not everything that hangs on it
				self::formUses($db, $id, false, $table, $item, $noOwn);
				continue;
			}
			$why = t('clr_why_' . $kind, $name);
			foreach (NuProject::related($kind, $id) as [$k, $r]) {
				if ($k === 'table') { $table($r, $why); continue; }
				if ($k === 'select') { foreach (NuProject::related('select', $r) as [$k2, $r2]) if ($k2 === 'table') $table($r2, $why); continue; }
				if (in_array($k, ['procedure', 'report'], true)) $item($k, $r, $why);
			}
		}
		foreach (array_keys($tables) as $t) self::viewTables($db, (string)$t, $table);

		$known = array_column(NuAppCloner::objects($db), null, 'name');
		$out = ['tables' => [], 'items' => array_fill_keys(self::KINDS, [])];
		foreach ($tables as $t => $why) {
			$o = $known[$t] ?? null;
			if (!$o || !in_array($o['type'], ['TABLE', 'VIEW'], true)) continue;
			$view = $o['type'] === 'VIEW';
			$out['tables'][] = ['name' => (string)$t, 'view' => $view, 'rows' => $view ? null : self::rowCount($db, (string)$t, (int)$o['rows']), 'own' => isset($own[$t]),
				'forms' => array_values($own[$t] ?? []), 'why' => $why, 'copy' => isset($own[$t]) && !$view ? self::freeTable($db, (string)$t) : ''];
		}
		usort($out['tables'], static fn($a, $b) => [!$a['own'], strtolower($a['name'])] <=> [!$b['own'], strtolower($b['name'])]);
		foreach ($items as $kind => $list) {
			foreach ($list as $id => $why) {
				$d = NuProject::describe($kind, (string)$id);
				$out['items'][$kind][] = ['id' => (string)$id, 'code' => self::codeOf($db, $kind, (string)$id), 'label' => (string)($d['label'] ?? ''), 'why' => $why];
			}
			usort($out['items'][$kind], static fn($a, $b) => strcasecmp($a['code'], $b['code']));
		}
		return $out;
	}

	/** Tables and things of one form. $all false (a lookup form): only its table and the tables of its list. */
	private static function formUses(NuDB $db, string $form, bool $all, callable $table, callable $item, array &$own, array $tabs = []): void
	{
		$f = $db->one('SELECT sfo_code, sfo_table, sfo_browse_sql, sfo_json FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$form]);
		if (!$f) return;
		$code = (string)$f['sfo_code'];
		$real = NuProject::tablesIn('FROM `' . str_replace('`', '', (string)$f['sfo_table']) . '`')[0] ?? '';
		if ($real !== '') { $own[$real][] = $form; $table($real, t('clr_why_table', $code)); }
		foreach (NuProject::tablesIn((string)$f['sfo_browse_sql']) as $t) if ($t !== $real) $table($t, t('clr_why_list', $code));
		if (!$all) return;

		$objs = $db->all('SELECT zzzzsys_object_id, sob_all_id, sob_all_type, sob_subform_zzzzsys_form_id, sob_lookup_zzzzsys_form_id, sob_run_zzzzsys_form_id, sob_run_type,
			sob_select_sql, sob_display_sql, sob_all_json, sob_all_zzzzsys_tab_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ? ORDER BY sob_all_order', [$form]);
		$total = count($objs);
		if ($tabs) $objs = array_values(array_filter($objs, static fn($o) => in_array((string)$o['sob_all_zzzzsys_tab_id'], $tabs, true)));
		$owner = [$form => ''];
		foreach ($objs as $o) {
			$why = t('clr_why_object', $code, (string)$o['sob_all_id']);
			$owner[(string)$o['zzzzsys_object_id']] = (string)$o['sob_all_id'];
			foreach (NuProject::tablesIn($o['sob_select_sql'] . "\n" . $o['sob_display_sql'] . "\n" . self::jsonSql((string)$o['sob_all_json'])) as $t) $table($t, $why);
			match ((string)$o['sob_all_type']) {
				'subform' => $item('form', (string)$o['sob_subform_zzzzsys_form_id'], $why),
				'lookup' => $item('form', (string)$o['sob_lookup_zzzzsys_form_id'], $why),
				'run' => in_array(strtoupper(trim((string)$o['sob_run_type'])), ['P', 'R'], true) ? null : $item('form', (string)$o['sob_run_zzzzsys_form_id'], $why),
				default => null,
			};
		}
		foreach (NuProject::tablesIn(self::jsonSql((string)$f['sfo_json'])) as $t) $table($t, t('clr_why_code', $code));
		// PHP of the form and of its objects (<form or object id>_BS …)
		foreach (self::hookRows($db, array_map('strval', array_keys($owner))) as [$id, , $php]) {
			foreach (NuProject::tablesIn($php) as $t) $table($t, $owner[$id] !== '' ? t('clr_why_object', $code, $owner[$id]) : t('clr_why_code', $code));
		}
		// a tab is left out: what the chosen ones hold decides whether a procedure or report belongs to the copy
		$named = null;
		if (count($objs) < $total) {
			$text = implode("\n", $db->one('SELECT * FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$form]) ?? []);
			foreach (array_chunk(array_map('strval', array_keys($owner)), 200) as $ids) {
				$in = implode(', ', array_fill(0, count($ids), '?'));
				foreach (["SELECT * FROM zzzzsys_object WHERE zzzzsys_object_id IN ($in)", "SELECT sev_javascript FROM zzzzsys_event WHERE sev_zzzzsys_object_id IN ($in)"] as $q) {
					foreach ($db->all($q, $ids) as $r) $text .= "\n" . implode("\n", $r);
				}
			}
			foreach (self::hookRows($db, array_map('strval', array_keys($owner))) as [, , $php]) $text .= "\n" . $php;
			$named = static function (string $kind, string $id) use ($db, $text, $form): bool {
				foreach ([$id, self::codeOf($db, $kind, $id)] as $x) if (preg_match('/(?<![\w$])' . preg_quote($x, '/') . '(?![\w$])/i', $text)) return true;
				[$tb, $pk] = self::SOURCES[$kind];
				$col = ['procedure' => 'sph_zzzzsys_form_id', 'report' => 'sre_zzzzsys_form_id', 'emailtemplate' => 'emt_form_id'][$kind] ?? '';      // belongs to the form itself
				return $col !== '' && (string)$db->value("SELECT $col FROM $tb WHERE $pk = ?", [$id]) === $form;
			};
		}
		foreach (NuProcUse::all() as $pid => $u) {
			if (!isset($u['forms'][$form]) || $u['hook'] === 'form' || ($named && !$named('procedure', (string)$pid))) continue;
			foreach ($u['places'] as $p) if ($p['form'] === $form) $item('procedure', (string)$pid, $code . ' · ' . $p['label']);
		}
		foreach (NuProject::related('form', $form) as [$k, $r]) {
			if ($named && isset(self::SOURCES[$k]) && !$named($k, $r)) continue;
			if ($k === 'report' || $k === 'emailtemplate') $item($k, $r, t('clr_why_code', $code));
			if ($k === 'procedure' && !isset(NuProcUse::all()[$r]['forms'][$form])) $item($k, $r, t('clr_why_code', $code));   // the form starts it
		}
	}

	/** PHP rows <id>_<EV> of forms / objects. @param list<string> $ids @return list<array{0: string, 1: string, 2: string}> [id, event, PHP] */
	public static function hookRows(NuDB $db, array $ids): array
	{
		$out = [];
		foreach (array_chunk($ids, 60) as $chunk) {
			$want = [];
			foreach ($chunk as $id) foreach (NuCloner::EVENTS as $ev => $name) $want[$id . '_' . $ev] = [$id, $ev];
			$keys = array_keys($want);
			foreach ($db->all('SELECT zzzzsys_php_id, sph_php FROM zzzzsys_php WHERE zzzzsys_php_id IN (' . implode(', ', array_fill(0, count($keys), '?')) . ')', $keys) as $p) {
				if (isset($want[(string)$p['zzzzsys_php_id']])) $out[] = [...$want[(string)$p['zzzzsys_php_id']], (string)$p['sph_php']];
			}
		}
		return $out;
	}

	/** The texts of a JSON setting that look like SQL (suggestions, calendars …). */
	private static function jsonSql(string $json): string
	{
		if (stripos($json, 'from') === false) return '';
		$sql = [];
		$a = json_decode($json, true);
		if (is_array($a)) array_walk_recursive($a, static function ($v) use (&$sql): void { if (is_string($v) && preg_match('/\bFROM\b/i', $v)) $sql[] = $v; });
		return implode("\n", $sql);
	}

	/** The tables a view reads (views of views too). */
	private static function viewTables(NuDB $db, string $name, callable $table, int $depth = 0): void
	{
		if ($depth > 5) return;
		$def = self::viewSql($db, $name);
		if ($def === '') return;
		foreach (NuProject::tablesIn(str_replace(['(', '[', ']'], [' ', '`', '`'], $def)) as $t) {
			if (strcasecmp($t, $name) === 0) continue;
			$table($t, t('clr_why_view', $name));
			self::viewTables($db, $t, $table, $depth + 1);
		}
	}

	/** Definition of a view, '' for a table. */
	private static function viewSql(NuDB $db, string $name): string
	{
		try {
			return (string)match ($db->type) {
				'mysql' => $db->value('SELECT VIEW_DEFINITION FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$name]) === null ? ''
					: preg_replace('/`' . preg_quote((string)$db->value('SELECT DATABASE()'), '/') . '`\./', '', NuProjectPackage::createSql($name)[1]),
				'sqlsrv' => $db->value('SELECT m.definition FROM sys.sql_modules m JOIN sys.views v ON v.object_id = m.object_id WHERE v.name = ?', [$name]),
				default => $db->value("SELECT sql FROM sqlite_master WHERE type = 'view' AND name = ?", [$name]),
			};
		} catch (Throwable $ig) { nu_ignored($ig, 'view definition'); return ''; }
	}

	/** Exact for ordinary tables, the server's estimate for very large ones (counting those would keep the page waiting). */
	private static function rowCount(NuDB $db, string $t, int $estimate): int
	{
		if ($estimate > 500000) return $estimate;
		try { return (int)$db->value('SELECT COUNT(*) FROM ' . self::q($db->type, $t)); } catch (Throwable $ig) { nu_ignored($ig, 'record count'); return $estimate; }
	}

	public static function codeOf(NuDB $db, string $kind, string $id): string
	{
		[$tb, $pk, $code] = self::SOURCES[$kind];
		return (string)$db->value("SELECT $code FROM $tb WHERE $pk = ?", [$id]) ?: $id;
	}

	/** Free name for a copy of a table: <table>_clone_<n>. */
	public static function freeTable(NuDB $db, string $table): string
	{
		$base = substr((string)preg_replace('/_clone_\d+$/', '', $table), 0, 50);
		$taken = array_flip(array_map('strtolower', $db->tableNames()));
		for ($n = 1; isset($taken[strtolower($base . '_clone_' . $n)]); $n++);
		return $base . '_clone_' . $n;
	}

	/** Free code for a copy in this database: <code>_clone_<n>. */
	public static function freeCode(NuDB $db, string $table, string $col, string $code): string
	{
		$base = (string)preg_replace('/_clone_\d+$/', '', $code);
		for ($n = 1; $n < 1000; $n++) if (!(int)$db->value("SELECT COUNT(*) FROM $table WHERE $col = ?", [$base . '_clone_' . $n])) return $base . '_clone_' . $n;
		return $base . '_clone_' . substr(nu_id(), -6);
	}

	private static function q(string $type, string $n): string
	{
		return $type === 'sqlsrv' ? '[' . str_replace(']', ']]', $n) . ']' : '`' . str_replace('`', '``', $n) . '`';
	}

	// ================================================================== table names in SQL

	/** Words that can follow a table name and are no alias. */
	private const NO_ALIAS = ['WHERE', 'ON', 'USING', 'JOIN', 'LEFT', 'RIGHT', 'INNER', 'OUTER', 'CROSS', 'NATURAL', 'FULL', 'GROUP', 'ORDER', 'HAVING', 'LIMIT', 'UNION', 'SET',
		'VALUES', 'SELECT', 'FORCE', 'USE', 'IGNORE', 'STRAIGHT_JOIN', 'FOR', 'WINDOW', 'EXCEPT', 'INTERSECT', 'WITH', 'OFFSET', 'FETCH', 'PARTITION', 'LOCK'];

	/**
	 * SQL (or a piece like "customer.name") with the tables of $map renamed: where a table stands (FROM, JOIN, INTO, UPDATE, comma
	 * lists) and as qualifier in front of a dot. Texts, comments and columns that happen to be called like the table stay.
	 * @param array<string, string> $map old name => new name
	 */
	public static function renameTables(string $sql, array $map): string
	{
		if ($sql === '' || !$map) return $sql;
		$low = array_change_key_case($map, CASE_LOWER);
		preg_match_all('/--[^\n]*|\/\*.*?\*\/|\'(?:[^\'\\\\]|\\\\.|\'\')*\'|"(?:[^"\\\\]|\\\\.)*"|`[^`]*`|\[[^\[\]\'"]*\]|#[A-Za-z0-9_]+#|[\p{L}_][\p{L}\p{N}_$]*|\s+|./su', $sql, $m);
		$tk = $m[0];
		if (implode('', $tk) !== $sql) return $sql;                 // not valid UTF-8 …: better unchanged than damaged
		$n = count($tk);
		$blank = static fn(string $x): bool => trim($x) === '' || str_starts_with($x, '--') || str_starts_with($x, '/*');
		$next = static function (int $i) use ($tk, $n, $blank): int { for ($i++; $i < $n && $blank($tk[$i]); $i++); return $i; };
		$name = static fn(string $x): string => strtolower(trim($x, '`[]'));
		$ident = static fn(string $x): bool => (bool)preg_match('/^(`|\[|[\p{L}_])/u', $x);
		$put = static fn(string $x, string $new): string => $x[0] === '`' ? "`$new`" : ($x[0] === '[' ? "[$new]" : $new);

		$expect = false; $depth = 0; $from = []; $sub = []; $aliases = []; $change = [];
		for ($i = $next(-1); $i < $n; $i = $next($i)) {
			$x = $tk[$i]; $u = strtoupper($x);
			if ($x === '(') { $depth++; $from[$depth] = $sub[$depth] = $expect; continue; }
			if ($x === ')') {
				$isSub = !empty($sub[$depth]);
				unset($from[$depth], $sub[$depth]);
				$depth--; $expect = false;
				if (!$isSub) continue;                               // … (SELECT …) name: an alias
				$a = $next($i);
				if (strtoupper($tk[$a] ?? '') === 'AS') $a = $next($a);
				if ($a < $n && $ident($tk[$a]) && !in_array(strtoupper($tk[$a]), self::NO_ALIAS, true)) { $aliases[$name($tk[$a])] = true; $i = $a; }
				continue;
			}
			if (in_array($u, ['FROM', 'JOIN', 'INTO', 'UPDATE', 'STRAIGHT_JOIN'], true)) { $expect = true; $from[$depth] = $u !== 'INTO'; continue; }
			if ($x === ',') { $expect = !empty($from[$depth]); continue; }
			if (in_array($u, ['SELECT', 'WHERE', 'SET', 'GROUP', 'ORDER', 'HAVING', 'LIMIT', 'UNION', 'ON'], true)) { $expect = false; $from[$depth] = $u === 'ON' ? ($from[$depth] ?? false) : false; continue; }
			if (!$expect || !$ident($x)) { if ($x !== '.') $expect = false; continue; }
			$j = $next($i);
			if (($tk[$j] ?? '') === '.') { $i = $j; continue; }      // database.table: the name after the dot
			$expect = false;
			if (isset($low[$name($x)])) $change[$i] = true;
			$a = $j;
			if (strtoupper($tk[$a] ?? '') === 'AS') $a = $next($a);
			if ($a < $n && $ident($tk[$a]) && !in_array(strtoupper($tk[$a]), self::NO_ALIAS, true)) { $aliases[$name($tk[$a])] = true; $i = $a; }
		}
		foreach ($tk as $i => $x) {
			if ($blank($x) || !$ident($x) || !isset($low[$name($x)])) continue;
			if (!isset($change[$i])) {
				if (isset($aliases[$name($x)]) || ($tk[$next($i)] ?? '') !== '.') continue;
				for ($p = $i - 1; $p >= 0 && $blank($tk[$p]); $p--);
				if ($p >= 0 && $tk[$p] === '.') continue;
			}
			$tk[$i] = $put($x, $low[$name($x)]);
		}
		return implode('', $tk);
	}

	/** Every text of a JSON setting changed by $fn – the rest (numbers, empty objects, order) stays as it is. */
	public static function mapJson(string $json, callable $fn): string
	{
		$a = json_decode($json);
		if (!is_object($a) && !is_array($a)) return $json;
		$walk = static function (mixed $v) use (&$walk, $fn): mixed {
			if (is_string($v)) return $fn($v);
			if (is_array($v)) return array_map($walk, $v);
			if (is_object($v)) { foreach (get_object_vars($v) as $k => $x) $v->$k = $walk($x); }
			return $v;
		};
		$new = json_encode($walk($a), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
		return $new === false || $new === json_encode(json_decode($json), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION) ? $json : $new;
	}

	// ================================================================== tables as SQL for another database

	/**
	 * SQL that creates the tables where they are missing, and their records.
	 * @param array<string, string> $tables name => structure | data
	 * @return array{sql: list<string>, rows: array<string, int>, warnings: list<string>}
	 */
	public static function dump(NuDB $db, array $tables, bool $overwrite): array
	{
		$known = array_column(NuAppCloner::objects($db), 'type', 'name');
		$sql = []; $rows = []; $warnings = []; $views = []; $left = self::MAX_BYTES;
		$ms = $db->type === 'sqlsrv';
		if (!$ms) $sql[] = "\nSET FOREIGN_KEY_CHECKS = 0;";
		foreach ($tables as $t => $mode) {
			$t = (string)$t;
			if ($mode === 'none' || !self::allowedTable($t) || !isset($known[$t])) continue;
			if ($known[$t] === 'VIEW') { $views[] = $t; continue; }
			if ($known[$t] !== 'TABLE') continue;
			$data = null;
			if ($mode === 'data') {
				$data = self::rowsSql($db, $t, $left);
				if (is_string($data)) { $warnings[] = $data; $data = null; } else $left -= strlen(implode('', $data['sql']));
			}
			$sql[] = "\n-- table " . $t . ': ' . ($data ? 'structure and ' . $data['n'] . ' record(s)' : 'structure only') . ' – an existing table '
				. ($overwrite && $data ? 'is REPLACED' : 'stays as it is' . ($data ? ', records with a new key are added' : ''));
			foreach (self::createSql($db, $t, $overwrite && $data) as $s) $sql[] = $s;
			if ($data) foreach ($data['sql'] as $s) $sql[] = $s;
			$rows[$t] = $data ? $data['n'] : 0;
		}
		if (!$ms) $sql[] = 'SET FOREIGN_KEY_CHECKS = 1;';
		foreach (self::viewOrder($db, $views) as $v) {
			$sql[] = "\n-- view " . $v . ' – an existing view stays as it is';
			$def = $ms ? self::viewSql($db, $v) : NuProjectPackage::createSql($v)[1];
			if ($ms) $sql[] = "IF OBJECT_ID(N'" . str_replace("'", "''", $v) . "') IS NULL EXEC(N'" . str_replace("'", "''", $def) . "');";
			else $sql[] = "SET @nu_sql = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . NuCloner::literal($v, 'mysql') . ') = 0, '
				. NuCloner::literal($def, 'mysql') . ", 'DO 0');\nPREPARE nu_stmt FROM @nu_sql;\nEXECUTE nu_stmt;\nDEALLOCATE PREPARE nu_stmt;";
			$rows[$v] = 0;
		}
		return ['sql' => $rows ? $sql : [], 'rows' => $rows, 'warnings' => $warnings];
	}

	/** Views that read other chosen views come after them. @param list<string> $views @return list<string> */
	private static function viewOrder(NuDB $db, array $views): array
	{
		$out = [];
		$visit = static function (string $v, array $path) use (&$visit, &$out, $views, $db): void {
			if (in_array($v, $out, true) || in_array($v, $path, true)) return;
			$def = self::viewSql($db, $v);
			foreach ($views as $w) if ($w !== $v && preg_match('/(?<![\w$])' . preg_quote($w, '/') . '(?![\w$])/i', $def)) $visit($w, [...$path, $v]);
			$out[] = $v;
		};
		foreach ($views as $v) $visit($v, []);
		return $out;
	}

	/** @return list<string> */
	private static function createSql(NuDB $db, string $t, bool $replace): array
	{
		if ($db->type === 'sqlsrv') {
			$q = self::q('sqlsrv', $t);
			$lit = "N'" . str_replace("'", "''", $q) . "', N'U'";
			$out = $replace ? ["IF OBJECT_ID($lit) IS NOT NULL DROP TABLE $q;\nGO"] : [];
			$def = NuAppCloner::msDefinition($db->pdo(), $t, (string)$db->value("SELECT CONVERT(nvarchar(128), DATABASEPROPERTYEX(DB_NAME(), 'Collation'))"));
			$out[] = "IF OBJECT_ID($lit) IS NULL\nBEGIN\n" . implode(";\n", $def) . ";\nEND;\nGO";
			return $out;
		}
		$c = (string)preg_replace(['/^CREATE TABLE(?! IF NOT EXISTS)/i', '/\sAUTO_INCREMENT=\d+/i'], ['CREATE TABLE IF NOT EXISTS', ''], NuProjectPackage::createSql($t)[1]);
		return [...($replace ? ['DROP TABLE IF EXISTS ' . self::q('mysql', $t) . ';'] : []), rtrim($c, "; \n") . ';'];
	}

	/** The records as INSERT statements, or a message why they are left out. @return array{n: int, sql: list<string>}|string */
	private static function rowsSql(NuDB $db, string $t, int $left): array|string
	{
		$ms = $db->type === 'sqlsrv';
		$q = self::q($db->type, $t);
		$total = (int)$db->value("SELECT COUNT(*) FROM $q");
		if ($total > self::MAX_ROWS) return t('clr_warn_rows', $t, number_format($total, 0, '.', ' '), number_format(self::MAX_ROWS, 0, '.', ' '));
		[$cols, $kind, $keys, $identity] = self::dataColumns($db, $t);
		if (!$cols) return ['n' => 0, 'sql' => []];
		$list = implode(', ', array_map(static fn($c) => self::q($db->type, $c), $cols));
		$out = []; $buf = []; $size = 0; $n = 0;
		$head = $ms ? "INSERT INTO $q ($list) VALUES " : "INSERT IGNORE INTO $q ($list) VALUES\n";
		if ($ms && $identity) $out[] = "SET IDENTITY_INSERT $q ON;";
		$inBuf = 0;
		// row by row: a few very large records must not be in memory before the limit is looked at
		$pdo = $db->pdo();
		$buffered = null;
		if ($db->type === 'mysql') { $buffered = $pdo->getAttribute(nu_pdo_mysql_buffered()); $pdo->setAttribute(nu_pdo_mysql_buffered(), false); }
		$rs = null;
		try {
			$rs = $pdo->query("SELECT $list FROM $q");
			while (($r = $rs->fetch(PDO::FETCH_NUM)) !== false) {
				$v = [];
				foreach ($r as $i => $x) $v[] = self::value($x, $kind[$i], $ms);
				$row = '(' . implode(', ', $v) . ')';
				$size += strlen($row) + ($ms ? strlen($head) : 2);
				if ($size > $left) return t('clr_warn_size', $t, (string)intdiv(self::MAX_BYTES, 1024 * 1024));
				$n++;
				if ($ms) {
					$w = [];
					foreach ($keys as $k) $w[] = self::q('sqlsrv', $k) . ' = ' . $v[(int)array_search($k, $cols, true)];
					$out[] = ($w ? "IF NOT EXISTS (SELECT 1 FROM $q WHERE " . implode(' AND ', $w) . ') ' : '') . $head . $row . ';';
					continue;
				}
				$buf[] = $row; $inBuf += strlen($row);
				if (count($buf) >= 200 || $inBuf > 400000) { $out[] = $head . implode(",\n", $buf) . ';'; $buf = []; $inBuf = 0; }      // below every usual max_allowed_packet
			}
		} finally {
			if ($rs) $rs->closeCursor();
			if ($buffered !== null) $pdo->setAttribute(nu_pdo_mysql_buffered(), $buffered);
		}
		if ($buf) $out[] = $head . implode(",\n", $buf) . ';';
		if ($ms && $identity) $out[] = "SET IDENTITY_INSERT $q OFF;";
		if ($ms) $out[] = 'GO';
		return ['n' => $n, 'sql' => $out];
	}

	/** Columns that can be written (no computed ones), 'bin' / 'bit' / '' per column, the primary key, has an identity column. */
	private static function dataColumns(NuDB $db, string $t): array
	{
		if ($db->type === 'sqlsrv') {
			$rows = $db->all('SELECT c.name AS n, TYPE_NAME(c.system_type_id) AS t, c.is_identity AS i, CASE WHEN k.column_id IS NULL THEN 0 ELSE 1 END AS k FROM sys.columns c
				LEFT JOIN (SELECT ic.object_id, ic.column_id FROM sys.index_columns ic JOIN sys.indexes x ON x.object_id = ic.object_id AND x.index_id = ic.index_id AND x.is_primary_key = 1) k
					ON k.object_id = c.object_id AND k.column_id = c.column_id
				WHERE c.object_id = OBJECT_ID(?) AND c.is_computed = 0 AND c.system_type_id <> 189 ORDER BY c.column_id', [self::q('sqlsrv', $t)]);
		} elseif ($db->type === 'sqlite') {
			$rows = $db->all('SELECT name AS n, type AS t, 0 AS i, pk AS k FROM pragma_table_xinfo(?) WHERE hidden = 0', [$t]);
		} else {
			$rows = $db->all("SELECT COLUMN_NAME AS n, DATA_TYPE AS t, 0 AS i, CASE WHEN COLUMN_KEY = 'PRI' THEN 1 ELSE 0 END AS k FROM information_schema.COLUMNS
				WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND " . NuDB::STORED_COLUMNS . ' ORDER BY ORDINAL_POSITION', [$t]);
		}
		$bin = ['varbinary', 'binary', 'image', 'blob', 'tinyblob', 'mediumblob', 'longblob', 'geometry', 'geography', 'hierarchyid'];
		$kind = array_map(static fn($r) => in_array(strtolower((string)$r['t']), $bin, true) ? 'bin' : (strtolower((string)$r['t']) === 'bit' ? 'bit' : ''), $rows);
		return [array_map(static fn($r) => (string)$r['n'], $rows), $kind,
			array_values(array_map(static fn($r) => (string)$r['n'], array_filter($rows, static fn($r) => (int)$r['k'] > 0))), (bool)array_filter($rows, static fn($r) => (int)$r['i'] === 1)];
	}

	private static function value(mixed $x, string $kind, bool $ms): string
	{
		if ($x === null) return 'NULL';
		if (is_resource($x)) $x = (string)stream_get_contents($x);
		if (is_bool($x)) $x = (int)$x;
		if (is_float($x)) return NuDB::floatText($x);
		if (is_int($x)) return (string)$x;
		$x = (string)$x;
		if ($kind === 'bit' && ctype_digit($x)) return $x;
		if ($kind === 'bin' || !mb_check_encoding($x, 'UTF-8')) return $x === '' ? ($ms ? '0x' : "''") : '0x' . bin2hex($x);
		return NuCloner::literal($x, $ms ? 'sqlsrv' : 'mysql');
	}

	// ================================================================== a copy of a table in this database

	/** What is wrong with the name of a new table: '' = nothing. */
	public static function nameProblem(NuDB $db, string $name): string
	{
		if (!NuDDL::validName($name) || strlen($name) > 64 || !self::allowedTable($name)) return t('clr_err_name', $name);
		foreach ($db->tableNames() as $n) if (strcasecmp($n, $name) === 0) return t('clr_err_exists', $name);
		return '';
	}

	/** $made runs as soon as the table exists and is ours. Creates $new like $old (keys and indexes too, foreign keys not), with the records or empty. @return int records copied */
	public static function copyTable(NuDB $db, string $old, string $new, bool $data, ?callable $made = null): int
	{
		$o = self::q($db->type, $old); $n = self::q($db->type, $new);
		if ($db->type === 'sqlsrv') {
			foreach (NuAppCloner::msDefinition($db->pdo(), $old, (string)$db->value("SELECT CONVERT(nvarchar(128), DATABASEPROPERTYEX(DB_NAME(), 'Collation'))"), $new) as $i => $s) { $db->exec($s); if ($i === 0 && $made) $made(); }      // the first statement creates the table
		} else {
			$db->exec("CREATE TABLE $n LIKE $o");
			if ($made) $made();
		}
		$count = 0;
		if ($data) {
			[$cols, , , $identity] = self::dataColumns($db, $old);
			$list = implode(', ', array_map(static fn($c) => self::q($db->type, $c), $cols));
			$ins = "INSERT INTO $n ($list) SELECT $list FROM $o";
			if ($identity) $db->pdo()->exec("SET IDENTITY_INSERT $n ON; $ins; SET IDENTITY_INSERT $n OFF"); else $db->exec($ins);
			$count = (int)$db->value("SELECT COUNT(*) FROM $n");
		}
		// the record log is found by its name: <table>_nulog
		foreach (array_column(self::columnRows($db, $new), 0) as $c) {
			if (strcasecmp($c, $old . '_nulog') !== 0) continue;
			if ($db->type === 'sqlsrv') $db->run('EXEC sp_rename ?, ?, ?', [$new . '.' . $c, $new . '_nulog', 'COLUMN']);
			elseif ($db->type === 'sqlite') $db->exec("ALTER TABLE $n RENAME COLUMN " . self::q('', $c) . ' TO ' . self::q('', $new . '_nulog'));
			else {
				$type = (string)$db->value('SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$new, $c]);
				$db->exec("ALTER TABLE $n CHANGE " . self::q('', $c) . ' ' . self::q('', $new . '_nulog') . ' ' . $type . ' NULL');
			}
		}
		return $count;
	}

	/** @return list<array{0: string}> */
	private static function columnRows(NuDB $db, string $t): array
	{
		return array_map(static fn($c) => [$c], self::dataColumns($db, $t)[0]);
	}
}
