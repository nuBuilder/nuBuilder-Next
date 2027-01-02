<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Form cloner (globeadmin, Forms → Cloner) – nuBuilder's "cloner" procedure, adapted.
 * Copies a form with its tabs, browse columns, form PHP (BB/BE/BS/AS/BD/AD …), select SQL builder rows, objects, object events
 * and object PHP (e.g. lookup After Browse) – as a new form, or as new tabs into an existing form; optionally with its subforms
 * and iframe (run method i) forms, and the access level rights. Or, instead of cloning, the same as an SQL dump.
 *
 * Improvements over nuBuilder's cloner:
 *   - everything in one transaction: an error leaves the database as it was;
 *   - the new form's code and description can be chosen (default <code>_clone_<n>, the first free number); the code is checked;
 *   - tabs are chosen by id, not by their order number; objects of tabs that are not cloned are reported;
 *   - subform / iframe references are changed in the cloned objects only (nuBuilder changed every form that used the subform);
 *     a subform used twice is cloned once;
 *   - into an existing form: new tabs after its own, object ids that exist there get a suffix (_2, _3 …) – reported;
 *   - object PHP keeps its code (nuBuilder's cloner lost it), events / PHP / select rows follow the new object ids;
 *   - optional: copy the rights of the access levels for the cloned forms;
 *   - what the form uses can go along (core/nuclonerrefs.php): tables as SQL (structure or structure + data) or – in this database – a copy
 *     of the form's own table that the new form then uses; procedures, lookup forms, reports and e-mail templates;
 *   - the dump has a header, comments per table, NULL for empty columns, and runs on MySQL / MariaDB, MSSQL and SQLite
 *     (REPLACE INTO only for MySQL / SQLite); the result lists how many rows were copied per table.
 */
require_once NU_ROOT . '/core/form/nuhistory.php';

final class NuCloner
{
	/** Form PHP / object PHP: <form or object id>_<event> */
	private const HOOK_RE = '/^[A-Z]{2,3}$/';

	/** Events of form / object PHP and what the pages call them. */
	public const EVENTS = ['BB' => 'Before Browse', 'BE' => 'Before Edit', 'BS' => 'Before Save', 'AS' => 'After Save', 'BD' => 'Before Delete', 'AD' => 'After Delete', 'AB' => 'After Browse'];

	private const CODE_COLUMNS = [
		'zzzzsys_form' => ['sfo_javascript', 'sfo_browse_javascript', 'sfo_edit_javascript'], 'zzzzsys_event' => ['sev_javascript'],
		'zzzzsys_object' => ['sob_html_code', 'sob_html_javascript', 'sob_input_javascript', 'sob_lookup_javascript'], 'zzzzsys_php' => ['sph_php', 'sph_javascript'],
	];

	/** Columns that name a form, procedure or report: [table, column]. */
	private const POINTERS = [
		'form' => [['zzzzsys_object', 'sob_subform_zzzzsys_form_id'], ['zzzzsys_object', 'sob_lookup_zzzzsys_form_id'], ['zzzzsys_object', 'sob_run_zzzzsys_form_id'], ['zzzzsys_access', 'sal_zzzzsys_form_id'],
			['zzzzsys_php', 'sph_zzzzsys_form_id'], ['zzzzsys_report', 'sre_zzzzsys_form_id'], ['zzzzsys_access_form', 'slf_zzzzsys_form_id']],
		'procedure' => [['zzzzsys_object', 'sob_run_zzzzsys_form_id'], ['zzzzsys_object', 'sob_lookup_php'], ['zzzzsys_access_php', 'slp_zzzzsys_php_id']],
		'report' => [['zzzzsys_object', 'sob_run_zzzzsys_form_id'], ['zzzzsys_access_report', 'sre_zzzzsys_report_id']],
	];

	private NuDB $db;
	private array $o;
	private array $sql = [];
	private array $counts = [];
	private array $renamed = [];
	private array $warnings = [];
	private array $cloned = [];          // source form id => new form id (subforms used twice)
	private bool $hasSelect;
	private string $lastTable = '';
	private array $refs;                 // the choices for tables and items (NuClonerRefs::options)
	private array $made = [];            // tables this job really created: only these go again after an error
	private array $tableMap = [];        // this database: old table => its copy
	private array $itemIds = [];         // kind => source id => id of the copy
	private array $itemCodes = [];       // procedures and reports in code: old id / code => new code
	private bool $keep = false;          // writing something that keeps its ids and codes (dump: a procedure, lookup form …)
	private string $guard = '';          // … only where it is missing: the condition of its INSERTs
	private array $links = [];           // dump: objects pointing to such things [object id, column, kind, id]
	private array $place = ['', ''];     // form and object being copied (for the notes about table names in code)
	private array $mentions = [];
	private array $items = [];           // kind => ids ticked for this job
	private array $kept = [];            // dump: forms written with their own ids
	private array $last = [];            // dump: the row of a guarded form, written after its other rows
	private array $tableRows = [];       // table => records written or copied

	/**
	 * Options: source, dest ('' = new form), code, description, tabs (tab ids, [] = all), objects, subforms (bool), subform_ids
	 * (object ids, [] = all), iframes (bool), iframe_ids, access (copy rights), deep (sub-forms and iframe forms of the copied ones too), dump, new_pks, replace, notes.
	 */
	public function __construct(NuDB $db, array $options)
	{
		$this->db = $db;
		$this->o  = $options + ['dest' => '', 'code' => '', 'description' => '', 'tabs' => [], 'objects' => true, 'subforms' => false, 'subform_ids' => [],
			'iframes' => false, 'iframe_ids' => [], 'access' => false, 'deep' => false, 'dump' => false, 'new_pks' => true, 'replace' => false, 'notes' => '', 'target' => '', 'refs' => []];
		$this->refs = NuClonerRefs::options($this->o['refs']);
		if (!$this->o['dump']) { $this->o['new_pks'] = true; $this->o['replace'] = false; }   // keeping keys would collide with the source
		// SQL of the dump: for MySQL / MariaDB or for SQL Server – default the database this runs on
		$this->o['target'] = in_array($this->o['target'], ['mysql', 'sqlsrv'], true) ? $this->o['target'] : ($db->type === 'sqlsrv' ? 'sqlsrv' : 'mysql');
		if ($this->o['target'] === 'sqlsrv') $this->o['replace'] = false;
		$this->hasSelect = $db->tableExists('zzzzsys_select') && $db->tableExists('zzzzsys_select_clause');
	}

	// ================================================================== information for the page

	/**
	 * Can this form be copied? null = yes, else the reason: it must be a row of zzzzsys_form (nu_forms() also lists the rights of
	 * nuBuilder Next's own pages), and a built-in page form (File Manager, NuPage::BUILTIN) has its code inside nuBuilder Next – a copy
	 * would point to a folder that does not exist.
	 */
	public static function cloneable(NuDB $db, string $formId): ?string
	{
		if ($db === nu_db()) {                                       // the forms of this request (nu_forms(), NuMemo – code review R9)
			$f = nu_forms()[$formId] ?? null;
			$r = $f && $f['real'] ? ['sfo_code' => $f['code'], 'sfo_type' => $f['type']] : null;
		} else {
			$r = $db->one('SELECT sfo_code, sfo_type FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$formId]);
		}
		if (!$r) return t('cl_err_source');
		if ((string)$r['sfo_type'] === 'page' && in_array((string)$r['sfo_code'], NuPage::BUILTIN, true)) return t('cl_err_builtin');
		return null;
	}

	/** Tabs (with object count), subform and iframe objects of a form. */
	public static function info(NuDB $db, string $formId): ?array
	{
		$f = $db->one('SELECT zzzzsys_form_id, sfo_code, sfo_description, sfo_type, sfo_table FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$formId]);
		if (!$f) return null;
		$tabs = [];
		foreach ($db->all('SELECT zzzzsys_tab_id, syt_title, syt_order FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = ? ORDER BY syt_order', [$formId]) as $t) {
			$tabs[] = ['id' => (string)$t['zzzzsys_tab_id'], 'title' => (string)$t['syt_title'],
				'objects' => (int)$db->value('SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_zzzzsys_tab_id = ?', [$t['zzzzsys_tab_id']])];
		}
		$sub = $ifr = [];
		foreach ($db->all("SELECT zzzzsys_object_id, sob_all_id, sob_all_label, sob_all_type, sob_subform_zzzzsys_form_id, sob_run_zzzzsys_form_id, sob_run_method, sob_all_zzzzsys_tab_id
			FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ? AND sob_all_type IN ('subform', 'run') ORDER BY sob_all_order", [$formId]) as $o) {
			if ($o['sob_all_type'] === 'subform' && (string)$o['sob_subform_zzzzsys_form_id'] !== '') {
				$sub[] = ['id' => (string)$o['zzzzsys_object_id'], 'field' => (string)$o['sob_all_id'], 'tab' => (string)$o['sob_all_zzzzsys_tab_id'],
					'form' => (string)$o['sob_subform_zzzzsys_form_id'], 'label' => nu_form_label((string)$o['sob_subform_zzzzsys_form_id'])];
			} elseif ($o['sob_all_type'] === 'run' && $o['sob_run_method'] === 'i' && (string)$o['sob_run_zzzzsys_form_id'] !== ''
				&& $db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$o['sob_run_zzzzsys_form_id']])) {
				$ifr[] = ['id' => (string)$o['zzzzsys_object_id'], 'field' => (string)$o['sob_all_id'], 'tab' => (string)$o['sob_all_zzzzsys_tab_id'],
					'form' => (string)$o['sob_run_zzzzsys_form_id'], 'label' => nu_form_label((string)$o['sob_run_zzzzsys_form_id'])];
			}
		}
		return ['id' => (string)$f['zzzzsys_form_id'], 'code' => (string)$f['sfo_code'], 'description' => (string)$f['sfo_description'], 'type' => (string)$f['sfo_type'],
			'table' => (string)$f['sfo_table'], 'tabs' => $tabs, 'subforms' => $sub, 'iframes' => $ifr,
			'objects' => (int)$db->value('SELECT COUNT(*) FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ?', [$formId]),
			'suggest' => self::freeCode($db, (string)$f['sfo_code'])];
	}

	/** <code>_clone_<n> with the first n that is not used yet. */
	public static function freeCode(NuDB $db, string $code): string
	{
		$base = preg_replace('/_clone_\d+$/', '', $code) ?? $code;
		for ($n = 1; $n < 1000; $n++) {
			$c = $base . '_clone_' . $n;
			if (!(int)$db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code = ?', [$c])) return $c;
		}
		return $base . '_clone_' . substr(nu_id(), -6);
	}

	// ================================================================== run

	/** @return array{form_id: string, code: string, sql: ?string, counts: array, tables: array<string, int>, copies: array<string, string>, renamed: array, warnings: array} */
	public function run(): array
	{
		$src = (string)$this->o['source'];
		$f1  = $this->db->one('SELECT * FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$src]);
		if (!$f1) throw new RuntimeException(t('cl_err_source'));
		if (($why = self::cloneable($this->db, $src)) !== null) throw new RuntimeException($why);
		$dest = (string)$this->o['dest'];
		if ($dest !== '' && !$this->db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$dest])) throw new RuntimeException(t('cl_err_dest'));
		if ($dest === $src) throw new RuntimeException(t('cl_err_same'));
		if ($dest === '' && $this->o['new_pks']) {
			$code = trim((string)$this->o['code']) ?: self::freeCode($this->db, (string)$f1['sfo_code']);
			if ((int)$this->db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code = ?', [$code])) throw new RuntimeException(t('cl_err_code', $code));
			$this->o['code'] = $code;
		}

		$this->prepareItems();
		if (!$this->o['dump']) $this->copyTables($src, $dest);          // creating a table ends a transaction in MySQL: before it

		$work = function () use ($src, $dest): string {
			if ($this->o['dump']) { $this->header($src); $this->dumpTables(); }
			if ($dest === '') {
				$f2 = $this->cloneForm($src, $this->o['code'] !== '' ? (string)$this->o['code'] : null, trim((string)$this->o['description']) ?: null);
				$tabMap = $this->cloneTabs($src, $f2, $this->o['tabs'], '', 0);
			} else {
				$f2 = $dest;
				$after = (int)$this->db->value('SELECT COALESCE(MAX(syt_order), 0) FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = ?', [$dest]);
				$tabMap = $this->cloneTabs($src, $f2, $this->o['tabs'], ' (' . t('cl_copy') . ')', $after);
			}
			if ($this->o['objects']) {
				$objMap = $this->cloneObjects($src, $f2, $tabMap, $dest !== '');
				$this->followForms($objMap, 'subform', 'sob_subform_zzzzsys_form_id', (bool)$this->o['subforms'], (array)$this->o['subform_ids']);
				$this->followForms($objMap, 'run', 'sob_run_zzzzsys_form_id', (bool)$this->o['iframes'], (array)$this->o['iframe_ids']);
				if ($dest !== '') $this->renamedInCode($f2, array_map('strval', array_keys($objMap)));
			}
			$this->cloneItems();
			if ($this->o['access']) $this->cloneAccess();
			return $f2;
		};
		try {
			$f2 = $this->o['dump'] ? $work() : $this->db->transaction(static fn() => $work());
		} catch (Throwable $e) {
			$this->dropCopies();
			throw $e;
		}
		foreach ($this->mentions as $t => $where) $this->warnings[] = t('clr_warn_code', $t, implode(', ', array_slice(array_keys($where), 0, 12)) . (count($where) > 12 ? ' …' : ''));

		if (!$this->o['dump']) {                // after the commit: a problem here must not report the clone as failed
			try { NuFormHistory::snapshot($f2, 'cloned from ' . $f1['sfo_code']); } catch (Throwable $e) { error_log('nuBuilder Next cloner history: ' . $e->getMessage()); }
			NuLog::write('form_cloned', 'zzzzsys_form', $f2, ['from' => (string)$f1['sfo_code'], 'counts' => $this->counts] + ($this->tableMap ? ['tables' => $this->tableMap] : []));
		} else {
			NuLog::write('form_sql_created', 'zzzzsys_form', $src, ['form' => (string)$f1['sfo_code'], 'tables' => $this->tableRows]);
		}
		$code = (string)($this->db->value('SELECT sfo_code FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$f2]) ?? $this->o['code']);
		return ['form_id' => $f2, 'code' => $code !== '' ? $code : (string)$this->o['code'], 'sql' => $this->o['dump'] ? implode("\n", $this->sql) . "\n" : null,
			'counts' => $this->counts, 'tables' => $this->tableRows, 'copies' => $this->tableMap, 'renamed' => $this->renamed, 'warnings' => $this->warnings];
	}

	/** LIKE pattern "<id>_…" (use with ESCAPE '!'). */
	private static function prefix(string $id): string { return str_replace(['!', '%', '_', '['], ['!!', '!%', '!_', '!['], $id) . '!_%'; }

	private function pk(string $old): string { return $this->o['new_pks'] && !$this->keep ? nu_id() : $old; }

	/** Insert (or add to the dump). $label: comment above the first row of a table. */
	private function write(string $table, array $row, string $label = ''): void
	{
		$this->counts[$table] = ($this->counts[$table] ?? 0) + 1;
		$row = $this->point($table, $row);
		if (!$this->o['dump']) { $this->db->insert($table, $row); return; }
		if ($this->lastTable !== $table . $label) {
			$this->sql[] = "\n-- " . $table . ($label !== '' ? ': ' . $label : '');
			$this->lastTable = $table . $label;
		}
		$vals = array_map(fn($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string)$v : self::literal((string)$v, $this->o['target'])), array_values($row));
		if ($this->guard !== '') {                       // only where it is missing – INSERT … SELECT … WHERE NOT EXISTS
			$this->sql[] = 'INSERT INTO ' . $table . ' (' . implode(', ', array_keys($row)) . ') SELECT ' . implode(', ', $vals)
				. ($this->o['target'] === 'sqlsrv' ? '' : ' FROM DUAL') . ' WHERE ' . $this->guard . ';';
			return;
		}
		if ($this->keep) $this->sql[] = 'DELETE FROM ' . $table . ' WHERE ' . $table . '_id = ' . self::literal((string)$row[$table . '_id'], $this->o['target']) . ';';
		$this->sql[] = ($this->o['replace'] ? 'REPLACE INTO ' : 'INSERT INTO ') . $table . ' (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', $vals) . ');';
	}

	/**
	 * A string literal of the dump's database – not the connection's quote(), so a dump for the other kind is right too.
	 * MySQL: backslash and quote escaped (also with NO_BACKSLASH_ESCAPES off, the default); SQL Server: N'…' (Unicode), '' for a quote.
	 */
	public static function literal(string $v, string $target): string
	{
		if ($target === 'sqlsrv') return "N'" . str_replace("'", "''", $v) . "'";
		return "'" . str_replace(['\\', "\0", "'", "\x1a"], ['\\\\', '\\0', "''", '\\Z'], $v) . "'";
	}

	private function header(string $src): void
	{
		$f = $this->db->one('SELECT sfo_code, sfo_description, sfo_table, sfo_type FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$src]);
		$this->sql[] = '-- nuBuilder Next cloner – SQL dump';
		$tgt = $this->o['target'] === 'sqlsrv' ? 'Microsoft SQL Server (T-SQL)' : 'MySQL / MariaDB';
		$this->sql[] = '-- For: ' . $tgt . ' – run it on a database of this kind';
		$this->sql[] = '-- Created: ' . date('Y-m-d H:i:s') . ' · nuBuilder Next ' . NU_VERSION . ' · read from a ' . ($this->db->label()) . ' database';
		$this->sql[] = '-- Form: ' . $f['sfo_code'] . ' – ' . $f['sfo_description'] . ' · table ' . $f['sfo_table'] . ' · type ' . $f['sfo_type'];
		$this->sql[] = '-- New primary keys: ' . ($this->o['new_pks'] ? 'yes' : 'no (same ids as the source)');
		if (trim((string)$this->o['notes']) !== '') foreach (preg_split('/\R/', trim((string)$this->o['notes'])) as $l) $this->sql[] = '-- Notes: ' . $l;
		if ($this->o['target'] === 'mysql') $this->sql[] = "\nSET NAMES utf8mb4;";          // a client with another default would damage accents and dashes
	}

	// ------------------------------------------------------------------ form, tabs, browse, PHP, selects

	private function cloneForm(string $f1, ?string $code, ?string $description): string
	{
		if (isset($this->cloned[$f1])) return $this->cloned[$f1];
		$row = $this->db->one('SELECT * FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$f1]);
		$f2  = $this->itemIds['form'][$f1] ?? $this->pk($f1);
		$row['zzzzsys_form_id'] = $f2;
		$this->place = [(string)$row['sfo_code'], ''];
		if ($this->o['new_pks'] && !$this->keep) $row['sfo_code'] = $code ?? self::freeCode($this->db, (string)$row['sfo_code']);
		if ($description !== null) $row['sfo_description'] = $description;
		if ($this->guard === '') $this->write('zzzzsys_form', $row, (string)$row['sfo_code']); else $this->last = $row;   // its other rows first: they ask whether it exists
		$this->cloned[$f1] = $f2;
		// page form: its settings row goes along, the files do not
		if ((string)$row['sfo_type'] === 'page' && $this->db->tableExists(NuPage::TABLE)
			&& ($pg = $this->db->one('SELECT * FROM ' . NuPage::TABLE . ' WHERE zzzzsys_nunext_page_id = ?', [$f1]))) {
			$pg['zzzzsys_nunext_page_id'] = $f2;
			$this->write(NuPage::TABLE, $pg);
			$this->warnings[] = t('page_copy_files',
				NuPage::shownFolder((string)$this->db->value('SELECT sfo_code FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$f1])),
				NuPage::shownFolder((string)$row['sfo_code']));
		}

		foreach ($this->db->all('SELECT * FROM zzzzsys_browse WHERE sbr_zzzzsys_form_id = ? ORDER BY sbr_order', [$f1]) as $b) {
			$b['zzzzsys_browse_id'] = $this->pk((string)$b['zzzzsys_browse_id']);
			$b['sbr_zzzzsys_form_id'] = $f2;
			$this->write('zzzzsys_browse', $b);
		}
		$this->cloneHooks($f1, $f2);
		$this->cloneSelects($f1, $f2);
		return $f2;
	}

	/** @var array<string, array<string, true>> */
	private array $hookIds = [];

	/** Has a form / object rows <id>_<EV> in the table? All ids are read once: most objects have none, and a form may have hundreds of objects. */
	private function hasHooks(string $table, string $id): bool
	{
		if (!isset($this->hookIds[$table])) {
			$this->hookIds[$table] = [];
			foreach ($this->db->all("SELECT {$table}_id AS i FROM $table") as $r) if (preg_match('/^(.+)_[A-Z]{2,3}$/', (string)$r['i'], $m)) $this->hookIds[$table][strtolower($m[1])] = true;
		}
		return isset($this->hookIds[$table][strtolower($id)]);
	}

	/** zzzzsys_php rows <old>_<EV> → <new>_<EV> (form hooks, object PHP such as lookup After Browse). */
	private function cloneHooks(string $old, string $new): void
	{
		if (!$this->hasHooks('zzzzsys_php', $old)) return;
		foreach ($this->db->all('SELECT * FROM zzzzsys_php WHERE zzzzsys_php_id LIKE ? ESCAPE \'!\'', [self::prefix($old)]) as $p) {
			$ev = substr((string)$p['zzzzsys_php_id'], strlen($old) + 1);
			if (!preg_match(self::HOOK_RE, $ev)) continue;
			$p['zzzzsys_php_id'] = $new . '_' . $ev;
			if ((string)$p['sph_code'] === $old . '_' . $ev || ($this->o['new_pks'] && !$this->keep)) $p['sph_code'] = $new . '_' . $ev;
			$this->write('zzzzsys_php', $p);
		}
	}

	/** nuBuilder's SQL builder (zzzzsys_select / _clause) of a form or object: ids <old>_<EV>. Not in every nuBuilder version. */
	private function cloneSelects(string $old, string $new): void
	{
		if (!$this->hasSelect || !$this->hasHooks('zzzzsys_select', $old)) return;
		foreach ($this->db->all('SELECT * FROM zzzzsys_select WHERE zzzzsys_select_id LIKE ? ESCAPE \'!\'', [self::prefix($old)]) as $s) {
			$oldId = (string)$s['zzzzsys_select_id'];
			$ev = substr($oldId, strlen($old) + 1);
			if (!preg_match(self::HOOK_RE, $ev)) continue;
			$s['zzzzsys_select_id'] = $new . '_' . $ev;
			$this->write('zzzzsys_select', $s);
			foreach ($this->db->all('SELECT * FROM zzzzsys_select_clause WHERE ssc_zzzzsys_select_id = ?', [$oldId]) as $c) {
				$c['zzzzsys_select_clause_id'] = $this->pk((string)$c['zzzzsys_select_clause_id']);
				$c['ssc_zzzzsys_select_id'] = $new . '_' . $ev;
				$this->write('zzzzsys_select_clause', $c);
			}
		}
	}

	/** @return array<string, string> old tab id => new tab id */
	private function cloneTabs(string $f1, string $f2, array $only, string $suffix, int $after): array
	{
		$map = [];
		$n = 0;
		foreach ($this->db->all('SELECT * FROM zzzzsys_tab WHERE syt_zzzzsys_form_id = ? ORDER BY syt_order', [$f1]) as $t) {
			if ($only && !in_array((string)$t['zzzzsys_tab_id'], $only, true)) continue;
			$new = $this->pk((string)$t['zzzzsys_tab_id']);
			$map[(string)$t['zzzzsys_tab_id']] = $new;
			$t['zzzzsys_tab_id'] = $new;
			$t['syt_zzzzsys_form_id'] = $f2;
			$t['syt_title'] = $t['syt_title'] . $suffix;
			if ($after > 0) $t['syt_order'] = $after + 10 * (++$n);
			$this->write('zzzzsys_tab', $t);
		}
		return $map;
	}

	// ------------------------------------------------------------------ objects, events, object PHP

	/** @return array<string, array> new object id => source object row (for subforms / iframes) */
	private function cloneObjects(string $f1, string $f2, array $tabMap, bool $intoExisting): array
	{
		$taken = $intoExisting ? array_fill_keys(array_map('strtolower', array_column($this->db->all('SELECT sob_all_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ?', [$f2]), 'sob_all_id')), true) : [];
		$out = []; $events = [];
		$skipped = 0;
		foreach ($this->db->all('SELECT * FROM zzzzsys_event WHERE sev_zzzzsys_object_id IN (SELECT zzzzsys_object_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ?)', [$f1]) as $e) $events[(string)$e['sev_zzzzsys_object_id']][] = $e;
		foreach ($this->db->all('SELECT * FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ? ORDER BY sob_all_order', [$f1]) as $o) {
			$oldId = (string)$o['zzzzsys_object_id'];
			if (!isset($tabMap[(string)$o['sob_all_zzzzsys_tab_id']])) { $skipped++; continue; }
			$new = $this->pk($oldId);
			$src = $o;
			$o['zzzzsys_object_id'] = $new;
			$o['sob_all_zzzzsys_form_id'] = $f2;
			$o['sob_all_zzzzsys_tab_id'] = $tabMap[(string)$o['sob_all_zzzzsys_tab_id']];
			$field = (string)$o['sob_all_id'];
			if (isset($taken[strtolower($field)])) {
				for ($i = 2; isset($taken[strtolower($field . '_' . $i)]); $i++);
				$o['sob_all_id'] = $field . '_' . $i;
				$this->renamed[] = [$field, $o['sob_all_id']];
			}
			$taken[strtolower((string)$o['sob_all_id'])] = true;
			$this->place[1] = $field;
			$this->write('zzzzsys_object', $o);
			foreach ($events[$oldId] ?? [] as $e) {
				$e['zzzzsys_event_id'] = $this->pk((string)$e['zzzzsys_event_id']);
				$e['sev_zzzzsys_object_id'] = $new;
				$this->write('zzzzsys_event', $e);
			}
			$this->cloneHooks($oldId, $new);
			$this->cloneSelects($oldId, $new);
			$this->place[1] = '';
			$out[$new] = $src;
		}
		if ($skipped) $this->warnings[] = t('cl_warn_skipped', $skipped);
		return $out;
	}

	/**
	 * Subform / iframe objects of the cloned objects: clone their forms too (each once) and point the cloned objects – only those –
	 * to the copy.
	 */
	private function followForms(array $objMap, string $type, string $col, bool $on, array $onlyObjects): void
	{
		if (!$on) return;
		foreach ($objMap as $newObj => $src) {
			if ($src['sob_all_type'] !== $type || (string)$src[$col] === '') continue;
			if ($type === 'run' && $src['sob_run_method'] !== 'i') continue;
			if ($onlyObjects && !in_array((string)$src['zzzzsys_object_id'], $onlyObjects, true)) continue;
			$form = (string)$src[$col];
			if (!$this->db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$form])) continue;
			$isNew = !isset($this->cloned[$form]);
			// a link back to the source, copied into an existing form: that form is its copy
			if ($form === (string)$this->o['source'] && (string)$this->o['dest'] !== '') { $isNew = false; $copy = (string)$this->o['dest']; }
			else $copy = $this->cloneForm($form, null, null);
			if ($isNew) {
				$tabs = $this->cloneTabs($form, $copy, [], '', 0);
				$inner = $this->cloneObjects($form, $copy, $tabs, false);
				$this->deeper($form, $inner);
			}
			if (!$this->o['new_pks']) continue;                     // same ids: the reference stays right
			if ($this->o['dump']) {
				$this->sql[] = "\n-- zzzzsys_object: the cloned " . $type . ' object points to the copy of ' . $form;
				$this->sql[] = 'UPDATE zzzzsys_object SET ' . $col . ' = ' . $this->db->quote($copy) . ' WHERE zzzzsys_object_id = ' . $this->db->quote((string)$newObj) . ';';
			} else {
				$this->db->update('zzzzsys_object', [$col => $copy], 'zzzzsys_object_id', (string)$newObj);
			}
		}
	}

	/** Sub-forms and iframe forms inside a copied form: copied too ("deep", each form once – also when they lead back), else named as shared. */
	private function deeper(string $form, array $objMap): void
	{
		foreach ([['subforms', 'subform', 'sob_subform_zzzzsys_form_id'], ['iframes', 'run', 'sob_run_zzzzsys_form_id']] as [$on, $type, $col]) {
			if (!$this->o[$on]) continue;
			if ($this->o['deep']) { $this->followForms($objMap, $type, $col, true, []); continue; }
			foreach ($objMap as $src) {
				if ($src['sob_all_type'] !== $type || (string)$src[$col] === '' || ($type === 'run' && $src['sob_run_method'] !== 'i')) continue;
				$w = t('cl_warn_deep', nu_form_label($form) . ' · ' . $src['sob_all_id'], nu_form_label((string)$src[$col]));
				if (!in_array($w, $this->warnings, true)) $this->warnings[] = $w;
			}
		}
	}

	/** The forms a sub-form or iframe object of $forms shows, and theirs (each once, the given ones first). @param list<string> $forms @return list<string> */
	public static function descend(NuDB $db, array $forms, bool $sub, bool $ifr): array
	{
		$out = array_values(array_unique($forms));
		for ($i = 0; $i < count($out) && $i < 300; $i++) {
			foreach ($db->all("SELECT sob_all_type, sob_subform_zzzzsys_form_id AS s, sob_run_zzzzsys_form_id AS r FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ?
				AND (sob_all_type = 'subform' OR (sob_all_type = 'run' AND sob_run_method = 'i'))", [$out[$i]]) as $o) {
				$f = $o['sob_all_type'] === 'subform' ? ($sub ? (string)$o['s'] : '') : ($ifr ? (string)$o['r'] : '');
				if ($f !== '' && !in_array($f, $out, true) && $db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$f])) $out[] = $f;
			}
		}
		return $out;
	}

	/** Fields of $src that $dest has too: the names the copies get. @return list<array{field: string, new: string, tab: string}> */
	public static function clashes(NuDB $db, string $src, string $dest): array
	{
		$of = static fn(string $f): array => $db->all('SELECT sob_all_id AS n, sob_all_zzzzsys_tab_id AS t FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ? ORDER BY sob_all_order', [$f]);
		$taken = array_fill_keys(array_map('strtolower', array_column($of($dest), 'n')), true);
		$out = [];
		foreach ($of($src) as $o) {
			$n = (string)$o['n'];
			if (!isset($taken[strtolower($n)])) continue;
			for ($i = 2; isset($taken[strtolower($n . '_' . $i)]); $i++);
			$out[] = ['field' => $n, 'new' => $n . '_' . $i, 'tab' => (string)$o['t']];
		}
		return $out;
	}

	/**
	 * Copied into an existing form, some fields have a new name now: references to them inside the copied objects follow – calls such as
	 * nuGetValue('amount'), $('#amount') and the hash variable #amount#. Where the old name is still in the code, the place is named, and so
	 * are fields the destination's table has no column for.
	 */
	private function renamedInCode(string $form, array $objects): void
	{
		if ($this->o['dump'] || !$objects) return;
		$map = [];
		foreach ($this->renamed as [$a, $b]) $map[$a] = $b;
		$table = (string)$this->db->value('SELECT sfo_table FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$form]);
		$cols = $table !== '' ? array_change_key_case($this->db->columns($table), CASE_LOWER) : [];
		$left = $none = [];
		foreach (array_chunk($objects, 200) as $ids) {
			$in = implode(', ', array_fill(0, count($ids), '?'));
			$hooks = [];
			foreach ($ids as $id) foreach (array_keys(self::EVENTS) as $ev) $hooks[] = $id . '_' . $ev;
			$rows = [];
			foreach ($this->db->all("SELECT * FROM zzzzsys_object WHERE zzzzsys_object_id IN ($in)", $ids) as $o) {
				if ($cols && in_array((string)$o['sob_all_type'], ['input', 'textarea', 'select', 'lookup', 'editor'], true) && !isset($cols[strtolower((string)$o['sob_all_id'])])
					&& !in_array((string)($o['sob_input_type'] ?? ''), ['button', 'file'], true)) $none[] = (string)$o['sob_all_id'];
				$rows[] = ['zzzzsys_object', $o, (string)$o['sob_all_id']];
			}
			if (!$map) continue;
			foreach ($this->db->all("SELECT e.*, o.sob_all_id AS nu_field FROM zzzzsys_event e JOIN zzzzsys_object o ON o.zzzzsys_object_id = e.sev_zzzzsys_object_id WHERE e.sev_zzzzsys_object_id IN ($in)", $ids) as $e) {
				$rows[] = ['zzzzsys_event', $e, $e['nu_field'] . ' · ' . ($e['sev_event'] ?? '')];
			}
			foreach ($this->db->all('SELECT * FROM zzzzsys_php WHERE zzzzsys_php_id IN (' . implode(', ', array_fill(0, count($hooks), '?')) . ')', $hooks) as $p) $rows[] = ['zzzzsys_php', $p, (string)$p['sph_code']];
			foreach ($rows as [$tb, $r, $where]) {
				$set = [];
				foreach ($r as $c => $v) {
					if (!is_string($v) || $v === '' || str_ends_with((string)$c, '_id') || in_array($c, ['sob_all_id', 'sob_all_label', 'nu_field', 'sph_code'], true)) continue;
					$new = self::refield($v, $map);
					if ($new !== $v) $set[$c] = $new;
					foreach (array_keys($map) as $f) if (preg_match('/(?<![\w$])' . preg_quote((string)$f, '/') . '(?![\w$])/', $new)) $left[(string)$f][$where] = true;
				}
				if ($set) $this->db->update($tb, $set, $tb . '_id', (string)$r[$tb . '_id']);
			}
		}
		foreach ($left as $f => $w) $this->warnings[] = t('cl_warn_field', $f, $map[$f], implode(', ', array_slice(array_keys($w), 0, 12)) . (count($w) > 12 ? ' …' : ''));
		if ($none) $this->warnings[] = t('cl_warn_columns', $table, implode(', ', array_slice($none, 0, 20)) . (count($none) > 20 ? ' …' : ''));
	}

	/** Field names of $map in code and SQL, only where it is certain that a field is meant. Public for the tests. @param array<string, string> $map */
	public static function refield(string $code, array $map): string
	{
		if (!$map) return $code;
		$any = implode('|', array_map(static fn($f) => preg_quote((string)$f, '~'), array_keys($map)));
		$code = (string)preg_replace_callback('~#(' . $any . ')#~', static fn($m) => '#' . $map[$m[1]] . '#', $code);
		return (string)preg_replace_callback('~(\b(?:nu(?:Get|Set)\w*|nuHide|nuShow|nuEnable|nuDisable|nuReadonly|nuTotal|nuHasNoDefault)\s*\(\s*([\'"]))(' . $any . ')(?=\2)|(\$\(\s*([\'"])#)(' . $any . ')(?=\5)~',
			static fn($m) => ($m[3] ?? '') !== '' ? $m[1] . $map[$m[3]] : $m[4] . $map[$m[6]], $code);
	}

	/** Rights of the access levels: every level that may use a source form may use its copy (same buttons). */
	private function cloneAccess(): void
	{
		foreach ($this->cloned as $old => $new) {
			if (isset($this->kept[$old])) continue;                 // written with the form itself
			foreach ($this->db->all('SELECT * FROM zzzzsys_access_form WHERE slf_zzzzsys_form_id = ?', [$old]) as $r) {
				$r['zzzzsys_access_form_id'] = $this->pk((string)$r['zzzzsys_access_form_id']);
				$r['slf_zzzzsys_form_id'] = $new;
				$this->write('zzzzsys_access_form', $r);
			}
		}
	}

	// ------------------------------------------------------------------ what the form uses: tables, procedures, lookup forms …

	/** The ticked items of this job: kind => ids that exist. */
	private function picked(): array
	{
		$out = array_fill_keys(NuClonerRefs::KINDS, []);
		foreach ($this->refs['items'][$this->o['dump'] ? 'dump' : 'clone'] as $k => $on) {
			$p = $on ? NuClonerRefs::key((string)$k) : null;
			if (!$p) continue;
			[$tb, $pk] = NuClonerRefs::SOURCES[$p[0]];
			if (!$this->db->tableExists($tb) || !$this->db->value("SELECT COUNT(*) FROM $tb WHERE $pk = ?", [$p[1]])) continue;
			if ($p[0] === 'form' && ($p[1] === (string)$this->o['source'] || self::cloneable($this->db, $p[1]) !== null)) continue;
			$out[$p[0]][] = $p[1];
		}
		return $out;
	}

	/** In this database every copy gets a new id and code – known before the first row is written, so all rows point to the copies. */
	private function prepareItems(): void
	{
		$this->items = $this->picked();
		if ($this->o['dump']) return;
		foreach ($this->items as $kind => $ids) {
			[$tb, , $code] = NuClonerRefs::SOURCES[$kind];
			foreach ($ids as $id) {
				$this->itemIds[$kind][$id] = nu_id();
				if ($kind !== 'procedure' && $kind !== 'report') continue;
				$old = NuClonerRefs::codeOf($this->db, $kind, $id);
				$new = NuClonerRefs::freeCode($this->db, $tb, $code, $old);
				$this->itemCodes[$kind][$id] = $this->itemCodes[$kind][$old] = $new;
			}
		}
	}

	/** Copies of the form's own tables (and those of the sub-forms copied with it). */
	private function copyTables(string $src, string $dest): void
	{
		$own = [];
		foreach ($this->copiedForms($src, $dest) as $f) {
			$t = (string)$this->db->value('SELECT sfo_table FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$f]);
			if ($t !== '') $own[strtolower($t)] = true;
		}
		$plan = []; $names = [];
		foreach ($this->refs['copy'] as $old => $c) {
			if ($c['mode'] === 'keep' || !isset($own[strtolower((string)$old)]) || !NuClonerRefs::allowedTable((string)$old)) continue;
			$new = $c['name'] !== '' ? $c['name'] : NuClonerRefs::freeTable($this->db, (string)$old);
			$bad = isset($names[strtolower($new)]) ? t('clr_err_exists', $new) : NuClonerRefs::nameProblem($this->db, $new);
			if ($bad !== '') throw new RuntimeException($bad);
			$names[strtolower($new)] = true;
			$plan[(string)$old] = [$new, $c['mode'] === 'data'];
		}
		try {
			foreach ($plan as $old => [$new, $data]) {
				$this->tableMap[$old] = $new;
				$this->tableRows[$new] = NuClonerRefs::copyTable($this->db, (string)$old, $new, $data, function () use ($new): void { $this->made[] = $new; });
			}
		} catch (Throwable $e) {
			$this->dropCopies();
			throw $e;
		}
	}

	/** The source form and the sub-forms / iframe forms that are copied with it. @return list<string> */
	private function copiedForms(string $src, string $dest): array
	{
		$out = $dest === '' ? [$src] : [];
		$info = $this->o['objects'] ? self::info($this->db, $src) : null;
		foreach ([['subforms', 'subform_ids'], ['iframes', 'iframe_ids']] as [$key, $ids]) {
			if (!$info || !$this->o[$key]) continue;
			foreach ($info[$key] as $o) {
				if ($this->o['tabs'] && !in_array($o['tab'], $this->o['tabs'], true)) continue;
				if (!$this->o[$ids] || in_array($o['id'], $this->o[$ids], true)) $out[] = $o['form'];
			}
		}
		$out = array_values(array_unique($out));
		return $this->o['deep'] && $info ? array_values(array_diff(self::descend($this->db, $out, (bool)$this->o['subforms'], (bool)$this->o['iframes']), $dest !== '' ? [$src] : [])) : $out;
	}

	/** After an error: the tables made for this copy go again – never one that somebody else created under the same name meanwhile. */
	private function dropCopies(): void
	{
		foreach ($this->made as $new) {
			try { $this->db->exec($this->db->dropTableSql($new)); } catch (Throwable $e) { error_log('nuBuilder Next cloner: table ' . $new . ' of a failed copy is still there: ' . $e->getMessage()); }
		}
		$this->made = $this->tableMap = [];
	}

	private function dumpTables(): void
	{
		$tables = array_filter($this->refs['tables'], static fn($m) => $m !== 'none');
		if (!$tables) return;
		if (!NuClonerRefs::sameKind($this->db, $this->o['target'])) { $this->warnings[] = t('clr_other_kind'); return; }
		$d = NuClonerRefs::dump($this->db, $tables, $this->refs['overwrite']);
		array_push($this->sql, ...$d['sql']);
		array_push($this->warnings, ...$d['warnings']);
		$this->tableRows = $d['rows'];
	}

	/** Procedures, lookup forms, reports and e-mail templates: copies here, or SQL that adds them where they are missing. */
	private function cloneItems(): void
	{
		foreach ($this->items['form'] as $id) $this->item('form', $id, function () use ($id): void { $this->wholeForm($id); });
		foreach ($this->items['procedure'] as $id) {
			$this->item('procedure', $id, function () use ($id): void {
				$p = $this->db->one('SELECT * FROM zzzzsys_php WHERE zzzzsys_php_id = ?', [$id]);
				$p['sph_zzzzsys_form_id'] = $this->cloned[(string)$p['sph_zzzzsys_form_id']] ?? $p['sph_zzzzsys_form_id'];
				$this->itemRights('zzzzsys_access_php', 'slp_zzzzsys_php_id', $id, $this->itemIds['procedure'][$id] ?? $id);
				$this->itemRow('procedure', $id, $p);
			});
		}
		foreach ($this->items['report'] as $id) {
			$this->item('report', $id, function () use ($id): void {
				$r = $this->db->one('SELECT * FROM zzzzsys_report WHERE zzzzsys_report_id = ?', [$id]);
				$r['sre_zzzzsys_form_id'] = $this->cloned[(string)$r['sre_zzzzsys_form_id']] ?? $r['sre_zzzzsys_form_id'];
				$r['sre_zzzzsys_php_id'] = $this->reportSource((string)$r['sre_zzzzsys_php_id']);
				$this->itemRights('zzzzsys_access_report', 'sre_zzzzsys_report_id', $id, $this->itemIds['report'][$id] ?? $id);
				$this->itemRow('report', $id, $r);
			});
		}
		foreach ($this->items['emailtemplate'] as $id) {
			$this->item('emailtemplate', $id, function () use ($id): void {
				$e = $this->db->one('SELECT * FROM zzzzsys_email_template WHERE zzzzsys_email_template_id = ?', [$id]);
				$e['emt_form_id'] = $this->cloned[(string)$e['emt_form_id']] ?? $e['emt_form_id'];
				$this->itemRow('emailtemplate', $id, $e);
			});
		}
		$this->linkByCode();
	}

	/** One item: as it is in the dump (guarded, or replacing what exists there), as a copy in this database. */
	private function item(string $kind, string $id, callable $write): void
	{
		if (!$this->o['dump']) { $this->place = [NuClonerRefs::codeOf($this->db, $kind, $id), '']; $write(); return; }
		if ($kind === 'form' && isset($this->cloned[$id])) return;            // copied as a sub-form already
		[$tb, $pk, $code] = NuClonerRefs::SOURCES[$kind];
		$c = NuClonerRefs::codeOf($this->db, $kind, $id);
		$lit = fn(string $v): string => self::literal($v, $this->o['target']);
		$same = $pk . ' = ' . $lit($id) . ($kind === 'emailtemplate' ? '' : ' OR ' . $code . ' = ' . $lit($c));   // templates: one code per language
		$this->keep = true;
		$this->lastTable = '';
		$this->sql[] = "\n-- " . $kind . ' ' . $c . ' – ' . ($this->refs['overwrite'] ? 'REPLACES an existing one' : 'only where it is missing');
		if ($this->refs['overwrite']) {
			// one with this code under another id: everything that points to it points to the new one, and nothing of it is left behind
			$ids = "(SELECT $pk FROM $tb WHERE $same)";
			if ($kind === 'form') {
				$objs = "(SELECT zzzzsys_object_id FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id IN $ids)";
				foreach (array_keys(self::EVENTS) as $ev) {
					$this->sql[] = "DELETE FROM zzzzsys_php WHERE zzzzsys_php_id IN (SELECT x FROM (SELECT CONCAT(zzzzsys_object_id, '_$ev') AS x FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id IN $ids) t) OR zzzzsys_php_id IN (SELECT x FROM (SELECT CONCAT($pk, '_$ev') AS x FROM $tb WHERE $same) t);";
				}
				$this->sql[] = "DELETE FROM zzzzsys_event WHERE sev_zzzzsys_object_id IN $objs;";
				foreach (['zzzzsys_object' => 'sob_all_zzzzsys_form_id', 'zzzzsys_tab' => 'syt_zzzzsys_form_id', 'zzzzsys_browse' => 'sbr_zzzzsys_form_id'] as $t => $col) $this->sql[] = "DELETE FROM $t WHERE $col IN $ids;";
			}
			foreach (self::POINTERS[$kind] ?? [] as [$t, $col]) {
				if (!isset($this->db->columns($t)[$col])) continue;
				$rights = str_starts_with($t, 'zzzzsys_access_');
				$this->sql[] = $rights && $this->o['access'] ? "DELETE FROM $t WHERE $col IN $ids;" : "UPDATE $t SET $col = " . $lit($id) . " WHERE $col IN $ids;";
			}
			$this->sql[] = 'DELETE FROM ' . $tb . ' WHERE ' . $same . ';';
		} else {
			$this->guard = 'NOT EXISTS (SELECT 1 FROM ' . $tb . ' WHERE ' . $same . ')';
		}
		try { $write(); } finally { $this->keep = false; $this->guard = ''; }
	}

	/** A lookup (or other) form with everything that belongs to it. */
	private function wholeForm(string $id): void
	{
		if (isset($this->cloned[$id])) return;
		if ($this->keep) $this->kept[$id] = true;
		$copy = $this->cloneForm($id, null, null);
		$this->cloneObjects($id, $copy, $this->cloneTabs($id, $copy, [], '', 0), false);
		if ($this->keep) $this->itemRights('zzzzsys_access_form', 'slf_zzzzsys_form_id', $id, $copy);
		if ($this->last) { $row = $this->last; $this->last = []; $this->write('zzzzsys_form', $row, (string)$row['sfo_code']); }
	}

	private function itemRow(string $kind, string $id, array $row): void
	{
		[$tb, $pk, $code] = NuClonerRefs::SOURCES[$kind];
		if (!$this->o['dump']) {
			$row[$pk] = $this->itemIds[$kind][$id];
			$row[$code] = $this->itemCodes[$kind][$id] ?? NuClonerRefs::freeCode($this->db, $tb, $code, (string)$row[$code]);
		}
		$this->write($tb, $row, (string)$row[$code]);
	}

	/** Rights of the access levels on an item (option "Copy access level rights"). */
	private function itemRights(string $table, string $col, string $old, string $new): void
	{
		if (!$this->o['access']) return;
		foreach ($this->db->all("SELECT * FROM $table WHERE $col = ?", [$old]) as $r) {
			$r[$table . '_id'] = $this->pk((string)$r[$table . '_id']);
			$r[$col] = $new;
			$this->write($table, $r);
		}
	}

	/** Source of a report: a table, a procedure, or an SQL builder query, which goes along. */
	private function reportSource(string $src): string
	{
		if (!preg_match('/^(TABLE|SQL|PROCEDURE):(.+)$/', $src, $m)) $m = [$src, '', $src];
		$pre = $m[1] === '' ? '' : $m[1] . ':';
		if ($m[1] === 'TABLE') return $pre . ($this->tableMap[$m[2]] ?? $m[2]);
		if (isset($this->itemIds['procedure'][$m[2]])) return $pre . $this->itemIds['procedure'][$m[2]];
		if ($m[1] === 'PROCEDURE' || !$this->hasSelect || !($s = $this->db->one('SELECT * FROM zzzzsys_select WHERE zzzzsys_select_id = ?', [$m[2]]))) return $src;
		if ($this->o['dump']) {                     // its own guard: the query may exist where the report does not
			$guard = $this->guard;
			if ($guard !== '') $this->guard = 'NOT EXISTS (SELECT 1 FROM zzzzsys_select WHERE zzzzsys_select_id = ' . self::literal($m[2], $this->o['target']) . ')';
			else $this->sql[] = 'DELETE FROM zzzzsys_select_clause WHERE ssc_zzzzsys_select_id = ' . self::literal($m[2], $this->o['target']) . ';';
			$new = $m[2];
		} elseif (!$this->tableMap) {
			return $src;                             // the same query on the same tables: shared
		} else {
			$new = $s['zzzzsys_select_id'] = nu_id();
			if ((string)($s['sse_code'] ?? '') !== '') $s['sse_code'] = NuClonerRefs::freeCode($this->db, 'zzzzsys_select', 'sse_code', (string)$s['sse_code']);
		}
		foreach ($this->db->all('SELECT * FROM zzzzsys_select_clause WHERE ssc_zzzzsys_select_id = ?', [$m[2]]) as $c) {
			$c['zzzzsys_select_clause_id'] = $this->pk((string)$c['zzzzsys_select_clause_id']);
			$c['ssc_zzzzsys_select_id'] = $new;
			$this->write('zzzzsys_select_clause', $c);
		}
		$this->write('zzzzsys_select', $s);
		if (isset($guard)) $this->guard = $guard;
		return $pre . $new;
	}

	/** Dump: where the other database has a procedure, report or form of the same code under another id, the new objects use that one. */
	private function linkByCode(): void
	{
		if (!$this->links) return;
		$this->sql[] = "\n-- zzzzsys_object: things that exist there under another id";
		foreach ($this->links as [$obj, $col, $kind, $id]) {
			[$tb, $pk, $code] = NuClonerRefs::SOURCES[$kind];
			$lit = fn(string $v): string => self::literal($v, $this->o['target']);
			$by = "FROM $tb WHERE $code = " . $lit(NuClonerRefs::codeOf($this->db, $kind, $id));
			$this->sql[] = "UPDATE zzzzsys_object SET $col = (SELECT MIN($pk) $by) WHERE zzzzsys_object_id = " . $lit($obj)
				. " AND NOT EXISTS (SELECT 1 FROM $tb WHERE $pk = " . $lit($id) . ") AND EXISTS (SELECT 1 $by);";
		}
	}

	/** A row before it is written: references to copied items, calls in code, and the names of copied tables. */
	private function point(string $table, array $row): array
	{
		if ($table === 'zzzzsys_object') {
			$type = (string)$row['sob_all_type'];
			$run = ['P' => 'procedure', 'R' => 'report'][strtoupper(trim((string)($row['sob_run_type'] ?? '')))] ?? 'form';
			foreach (['sob_lookup_zzzzsys_form_id' => ['lookup', 'form'], 'sob_subform_zzzzsys_form_id' => ['subform', 'form'], 'sob_run_zzzzsys_form_id' => ['run', $run],
				'sob_select_procedure' => ['', 'procedure'], 'sob_display_procedure' => ['', 'procedure'], 'sob_lookup_php' => ['', 'procedure']] as $col => [$only, $kind]) {
				$v = (string)($row[$col] ?? '');
				if ($v === '' || ($only !== '' && $only !== $type)) continue;
				if (isset($this->itemIds[$kind][$v])) $row[$col] = $this->itemIds[$kind][$v];
				elseif ($kind === 'procedure' && isset($this->itemCodes[$kind][$v])) $row[$col] = $this->itemCodes[$kind][$v];
				elseif ($this->o['dump'] && !$this->keep && in_array($v, $this->items[$kind], true)) $this->links[] = [(string)$row['zzzzsys_object_id'], $col, $kind, $v];
			}
		}
		foreach (self::CODE_COLUMNS[$table] ?? [] as $col) {
			if ((string)($row[$col] ?? '') === '') continue;
			$row[$col] = self::recode((string)$row[$col], $this->itemCodes);
			foreach ($this->tableMap as $old => $new) {
				if (!preg_match('/(?<![\w$])' . preg_quote((string)$old, '/') . '(?![\w$])/i', (string)$row[$col])) continue;
				$ev = $table === 'zzzzsys_php' ? (self::EVENTS[substr((string)$row['zzzzsys_php_id'], -2)] ?? 'PHP') : 'JavaScript';
				$this->mentions[(string)$old][implode(' · ', array_filter([$this->place[0], $this->place[1], $ev]))] = true;
			}
		}
		if (!$this->tableMap) return $row;
		$is = array_change_key_case($this->tableMap, CASE_LOWER);
		foreach (['zzzzsys_form' => ['sfo_table'], 'zzzzsys_object' => ['sob_all_table', 'sob_subform_table', 'sob_lookup_table']][$table] ?? [] as $col) {
			$v = strtolower((string)($row[$col] ?? ''));
			if (isset($is[$v])) $row[$col] = $is[$v];
		}
		$sql = fn(string $v): string => NuClonerRefs::renameTables($v, $this->tableMap);
		foreach (['zzzzsys_form' => ['sfo_browse_sql'], 'zzzzsys_browse' => ['sbr_display'], 'zzzzsys_object' => ['sob_select_sql', 'sob_display_sql'], 'zzzzsys_select' => ['sse_sql'],
			'zzzzsys_select_clause' => ['ssc_field']][$table] ?? [] as $col) {
			if ((string)($row[$col] ?? '') !== '') $row[$col] = $sql((string)$row[$col]);
		}
		foreach (['zzzzsys_form' => 'sfo_json', 'zzzzsys_object' => 'sob_all_json', 'zzzzsys_select' => 'sse_json'] as $t => $col) {
			if ($t !== $table || (string)($row[$col] ?? '') === '') continue;
			$row[$col] = NuClonerRefs::mapJson((string)$row[$col], static fn(string $v): string => $table === 'zzzzsys_select' && isset($is[strtolower($v)]) ? $is[strtolower($v)]
				: (preg_match('/\bFROM\b/i', $v) ? $sql($v) : $v));
		}
		return $row;
	}

	/** Calls like nuRunPHPHidden('code') / nuRunReport('code') with the codes of the copies. Public for the tests. */
	public static function recode(string $code, array $codes): string
	{
		if (!$codes) return $code;
		return (string)preg_replace_callback('~\b(nuRunPHP\w*|nuRunProcedure|nuProcedure|nuEval|nuRunReport\w*)(\s*\(\s*)([\'"])([^\'"\r\n]{1,120})\3~', static function (array $m) use ($codes): string {
			$new = $codes[str_starts_with($m[1], 'nuRunReport') ? 'report' : 'procedure'][$m[4]] ?? null;
			return $new === null ? $m[0] : $m[1] . $m[2] . $m[3] . $new . $m[3];
		}, $code);
	}
}
