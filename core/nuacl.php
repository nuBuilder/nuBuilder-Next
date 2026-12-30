<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Access control on top of zzzzsys_access_form, the same table nuBuilder uses.
 * A user may open a form when its access level has a row for that form; the slf_*_button
 * flags ('1') grant the individual actions. The globeadmin may do everything.
 *
 * nuBuilder Next's own screens are mapped to nuBuilder's system form IDs, so rights granted in
 * nuBuilder for "nuuser" / "nuaccess" apply here too.
 */
final class NuAcl
{
	public const FORM_USER   = 'nuuser';
	public const FORM_ACCESS = 'nuaccess';
	public const FORM_FORM   = 'nuform';      // form builder
	public const FORM_LOG    = 'nunextlog';   // login & change log (nuBuilder Next only)
	public const FORM_AUDIT  = 'nunextaudit'; // audit trail (nuBuilder Next only)
	public const FORM_ADMINROLE = 'nunextadminrole'; // admin roles list (nuBuilder Next only) – right through the admin right adminroles
	public const FORM_APICLIENT = 'nunextapiclient'; // API clients list (nuBuilder Next only) – right through the admin right apiclients
	public const FORM_EXPORT = 'nunextexport';       // data exports list (nuBuilder Next only) – right through the admin right dataexport
	public const FORM_USERHELP = 'nunextuserhelp';   // user help pages list (nuBuilder Next only) – right through the admin right userhelp
	public const FORM_AIPROVIDER = 'nunextaiprovider'; // AI providers list (nuBuilder Next only) – right through the admin right aiproviders
	public const FORM_WEBHOOK = 'nunextwebhook';     // webhooks + their calls (nuBuilder Next only) – right through the admin right webhooks
	public const FORM_DASHBOARD = 'nunextdashboard'; // dashboards list (nuBuilder Next only) – right through the admin right dashboards
	public const FORM_PROJECT = 'nunextproject';     // projects list (nuBuilder Next only) – admin right projects, or the save right on the Forms form
	public const FORM_RECYCLE = 'nunextrecycle';     // recycle bin list – the admin right recyclebin, or the delete right of a form that keeps deleted records
	public const FORM_NOTIFY = 'nunextnotify';       // notifications → Manage list – view / print for everybody NuNotify::canManage() lets in
	public const FORM_USERFIELD = 'nunextuserfield'; // custom user fields list (nuBuilder Next only) – right through the admin right userfields
	public const FORM_SETUP  = 'nusetup';     // nuBuilder setup form (e-mail settings, test mail)
	public const FORM_EMAILLOG = 'nuemaillog'; // nuBuilder e-mail log
	public const FORM_FORMAT = 'nuformat';
	public const FORM_EMAILTEMPLATE = 'nuemailtemplate'; // nuBuilder e-mail templates
	public const FORM_ITEM   = 'nuitem';      // nuBuilder items
	public const FORM_FILE   = 'nufile';      // nuBuilder files (zzzzsys_file)
	public const FORM_TRANSLATE = 'nutranslate';   // nuBuilder translations (zzzzsys_translate)
	public const FORM_PROCEDURE = 'nuprocedure';   // nuBuilder procedures (zzzzsys_php)
	public const FORM_REPORT = 'nubuildreport';    // nuBuilder reports (zzzzsys_report) and the report designer
	public const FORM_SELECT = 'nuselect';         // nuBuilder SQL builder (zzzzsys_select)
	public const FORM_PERMISSION = 'nupermissionitem';   // nuBuilder permission items (zzzzsys_permission_item)
	public const FORM_PROMPT = 'nupromptgenerator';   // nuBuilder prompt generator (zzzzsys_prompt_generator)
	public const FORM_DEBUG  = 'nudebug';     // nuBuilder debug results (zzzzsys_debug)    // nuBuilder formats (zzzzsys_format)

	/** right => zzzzsys_access_form column */
	public const RIGHTS = [
		'add'    => 'slf_add_button',
		'save'   => 'slf_save_button',
		'delete' => 'slf_delete_button',
		'clone'  => 'slf_clone_button',
		'new'    => 'slf_new_button',
		'print'  => 'slf_print_button',
	];

	private static array $cache = [];

	/**
	 * Besides the buttons (RIGHTS), nuBuilder's access level gives per form (as 4.9's nuform.php / nudata.php):
	 *   slf_form_type 0 = browse only (no edit screen, not even a new record), 1 = edit only (no browse list) → 'browse' / 'edit' false;
	 *   slf_data_mode 0 = no changes to existing records → 'no_edits' true and 'save' false (new records, Clone and Delete stay).
	 * The globeadmin and admin roles with "change" on the form are not limited (nuBuilder: global access).
	 */
	private const FREE = ['browse' => true, 'edit' => true, 'no_edits' => false];

	/** @return array{view: bool, add: bool, save: bool, delete: bool, clone: bool, new: bool, print: bool, create: bool, browse: bool, edit: bool, no_edits: bool} */
	public static function rights(string $formId): array
	{
		$u = NuAuth::user();
		if (!$u) return self::none();
		if ($u['globeadmin']) return array_fill_keys(['view', 'create', ...array_keys(self::RIGHTS)], true) + self::FREE;

		$key = (string)($u['id'] ?? '') . '|' . $u['access_id'] . '|' . $formId;
		if (isset(self::$cache[$key])) return self::$cache[$key];
		if (NuImpersonate::readOnly()) {                        // globeadmin acting as a user, view only
			$r = self::rightsOf($u, $formId);
			foreach (['create', ...array_keys(self::RIGHTS)] as $k) if ($k !== 'print') $r[$k] = false;
			return self::$cache[$key] = $r;
		}
		$r = self::rightsOf($u, $formId);
		// nuBuilder Forte's User Home: open for a user whose access level has it as home form – a launch form without data
		if (!$r['view'] && $formId === NuUserHome::FORM && NuUserHome::isHomeOf($u)) $r = ['view' => true, 'print' => true] + self::none() + self::FREE;
		// the Home form of the user's access level opens without a row in zzzzsys_access_form, as in nuBuilder Forte (its nuFormAccessList
		// adds HOME_ID; not for admin-equivalent system forms) – without Add / Save / Delete / Clone / Print
		elseif (!$r['view'] && !in_array($formId, NuSecurity::ADMIN_FORMS, true) && NuUserHome::isHomeOf($u, $formId)) $r = ['view' => true] + self::FREE + self::none();
		// notification centre → Manage: senders and viewers (admin right, permission items) see the list – the rows are filtered by NuNotify
		if (!$r['view'] && $formId === self::FORM_NOTIFY && NuNotify::canManage()) $r = ['view' => true, 'print' => true] + self::none() + self::FREE;
		if (!$r['view'] && $formId === self::FORM_RECYCLE && NuRecycle::canSeeAny()) $r = ['view' => true, 'print' => true] + self::none() + self::FREE;   // recycle bin
		if (!$r['view'] && $formId === self::FORM_PROJECT && NuProject::canView()) $r = ['view' => true, 'print' => true] + self::none() + self::FREE;   // projects: form designers too
		// admin role: rights on nuBuilder's system forms on top of the access level (core/nuadmin.php)
		$lvl = class_exists('NuAdmin') ? NuAdmin::formLevel($formId) : '';
		if ($lvl === 'change') $r = array_fill_keys(['view', 'create', ...array_keys(self::RIGHTS)], true) + self::FREE;
		elseif ($lvl === 'view') { $r['view'] = true; $r['print'] = true; $r['browse'] = $r['edit'] = true; }
		return self::$cache[$key] = $r;
	}

	/**
	 * A new record of a form the user may save but not add to: allowed when the application offers it – a run button with the record -1, or
	 * nuForm() / nuPopup() with -1 in the code of a form the user can open (nuBuilder Forte only asks for the right to save; its Add right
	 * just hides the Add button of the list). An address typed by hand stays refused.
	 */
	public static function newOffered(string $formId): bool
	{
		static $known = [];
		if (isset($known[$formId])) return $known[$formId];
		$r = self::rights($formId);
		// data mode "no changes to existing records" switches Save off, a new record may still be saved: the button itself counts
		$save = $r['save'];
		if (!$save && $r['no_edits'] && ($u = NuAuth::user())) {
			foreach (NuUserAccess::levels($u) as $lv) if ((string)(self::levelRows($lv)[self::formKey($formId)]['slf_save_button'] ?? '') === '1') $save = true;
		}
		if (!$r['view'] || !$save || str_starts_with($formId, 'nu') || !preg_match('/^\w+$/', $formId) || NuImpersonate::readOnly()) return $known[$formId] = false;
		$db = nu_db();
		$from = $db->all("SELECT sob_all_zzzzsys_form_id AS f FROM zzzzsys_object WHERE sob_run_zzzzsys_form_id = ? AND sob_run_id = '-1'", [$formId]);
		foreach ($from as $o) if ((string)$o['f'] !== $formId && self::can((string)$o['f'])) return $known[$formId] = true;
		// the same in code: buttons with an onclick event, HTML objects, the form's JavaScript
		$like = '%' . $formId . '%';
		$code = [];
		foreach ([
			'SELECT sob_all_zzzzsys_form_id AS f, sob_html_code AS c FROM zzzzsys_object WHERE sob_html_code LIKE ?' => [$like],
			'SELECT sob_all_zzzzsys_form_id AS f, sev_javascript AS c FROM zzzzsys_event JOIN zzzzsys_object ON zzzzsys_object_id = sev_zzzzsys_object_id WHERE sev_javascript LIKE ?' => [$like],
			'SELECT zzzzsys_form_id AS f, sfo_javascript AS c FROM zzzzsys_form WHERE sfo_javascript LIKE ?' => [$like],
			'SELECT zzzzsys_form_id AS f, sfo_edit_javascript AS c FROM zzzzsys_form WHERE sfo_edit_javascript LIKE ?' => [$like],
			'SELECT zzzzsys_form_id AS f, sfo_browse_javascript AS c FROM zzzzsys_form WHERE sfo_browse_javascript LIKE ?' => [$like],
		] as $sql => $params) {
			try { array_push($code, ...$db->all($sql, $params)); } catch (Throwable $ig) { nu_ignored($ig, 'older database without this column'); }
		}
		$call = '/\bnu(?:Form|Popup)\s*\(\s*[\'"]' . preg_quote($formId, '/') . '[\'"]\s*,\s*[\'"]?-1\b/';
		foreach ($code as $c) if (preg_match($call, (string)$c['c']) && self::can((string)$c['f'])) return $known[$formId] = true;
		return $known[$formId] = false;
	}

	/** Rights an access level gives on a form (zzzzsys_access_form only – no admin role, no globeadmin); for the self-test. */
	public static function levelRights(string $accessId, string $formId): array
	{
		return self::rightsOf(['access_id' => $accessId], $formId);
	}

	/**
	 * Rights of the user's levels combined: the main level plus active additional levels (NuUserAccess) – a right any level
	 * grants counts; browse / edit when any level allows it; "no changes to existing records" only when every level with the form says so.
	 */
	private static function rightsOf(array $u, string $formId): array
	{
		$levels = isset($u['id']) ? NuUserAccess::levels($u) : [(string)($u['access_id'] ?? '')];
		if (count($levels) <= 1) return self::levelRow((string)($levels[0] ?? ($u['access_id'] ?? '')), $formId);
		$out = null;
		foreach ($levels as $lv) {
			$r = self::levelRow($lv, $formId);
			if (!$r['view']) continue;
			if ($out === null) { $out = $r; continue; }
			foreach ($r as $k => $v) $out[$k] = $k === 'no_edits' ? ($out[$k] && $v) : ($out[$k] || $v);
		}
		return $out ?? self::none();
	}

	/**
	 * Every row an access level has in zzzzsys_access_form: lower-case form id => row. Read once per request (performance review,
	 * a form page of a normal user asked for one form at a time – 10 to 20 statements, two per form with the 4.9 columns);
	 * a write to the table through NuDB drops it (NuMemo). The first row of a form counts, as the single-row read before.
	 * @return array<string, array<string, mixed>>
	 */
	private static function levelRows(string $accessId): array
	{
		if ($accessId === '') return [];
		return NuMemo::get('acl:' . $accessId, ['zzzzsys_access_form'], static function () use ($accessId): array {
			$out = [];
			foreach (nu_db()->all('SELECT * FROM zzzzsys_access_form WHERE slf_zzzzsys_access_id = ?', [$accessId]) as $row) {
				$out[self::formKey((string)($row['slf_zzzzsys_form_id'] ?? ''))] ??= $row;
			}
			return $out;
		});
	}

	/**
	 * Every access level (zzzzsys_access): id => row (all columns as text, ordered by code) – read once per request (code review R5,
	 * about thirty places read the list by hand); a write to the table through NuDB drops it (NuMemo). [] without the table.
	 * @return array<string, array<string, mixed>>
	 */
	public static function levels(): array
	{
		return NuMemo::get('acl:levels', ['zzzzsys_access'], static function (): array {
			$out = [];
			try {
				$db = nu_db();
				if (!$db->tableExists('zzzzsys_access')) return [];
				foreach ($db->all('SELECT * FROM zzzzsys_access ORDER BY sal_code') as $r) {
					foreach ($r as $k => $v) if (is_string($k) && $v !== null && !is_string($v)) $r[$k] = (string)$v;
					$out[(string)$r['zzzzsys_access_id']] = $r;
				}
			} catch (Throwable $ig) { nu_ignored($ig, 'no table / no connection'); }
			return $out;
		});
	}

	/** One access level's row, or null (ids compared as the database does: case and trailing spaces do not count). */
	public static function level(string $id): ?array
	{
		if ($id === '') return null;
		$all = self::levels();
		if (isset($all[$id])) return $all[$id];
		$k = self::formKey($id);
		foreach ($all as $lid => $r) if (self::formKey((string)$lid) === $k) return $r;
		return null;
	}

	public static function levelExists(string $id): bool
	{
		return self::level($id) !== null;
	}

	/**
	 * Every access level (group order) with 'granted' for one item of a link table – procedures (zzzzsys_access_php),
	 * reports (zzzzsys_access_report). $table, $accessCol, $itemCol are fixed names from the code, never input.
	 * @return list<array{zzzzsys_access_id: string, sal_code: mixed, sal_description: mixed, sal_group: mixed, granted: bool}>
	 */
	public static function grants(string $table, string $accessCol, string $itemCol, string $id): array
	{
		$db = nu_db();
		$granted = $id !== '' && $db->tableExists($table)
			? array_flip(array_column($db->all("SELECT $accessCol FROM $table WHERE $itemCol = ?", [$id]), $accessCol)) : [];
		$out = [];
		foreach (self::levelsByGroup() as $a) {
			$a = ['zzzzsys_access_id' => (string)$a['zzzzsys_access_id'], 'sal_code' => $a['sal_code'], 'sal_description' => $a['sal_description'], 'sal_group' => $a['sal_group'] ?? null];
			$out[] = $a + ['granted' => isset($granted[$a['zzzzsys_access_id']])];
		}
		return $out;
	}

	/**
	 * Sets the access levels of one item of a link table (see grants); unknown level ids are ignored.
	 * @return array{added: string[], removed: string[]} access level codes
	 */
	public static function setGrants(string $table, string $accessCol, string $itemCol, string $id, array $accessIds): array
	{
		$db = nu_db();
		$codes = self::levelCodes();
		$want = array_values(array_intersect(array_map('strval', $accessIds), array_keys($codes)));
		$have = array_column($db->all("SELECT $accessCol FROM $table WHERE $itemCol = ?", [$id]), $accessCol);
		$add = array_diff($want, $have);
		$del = array_diff($have, $want);
		foreach ($add as $a) $db->insert($table, [$table . '_id' => nu_id(), $accessCol => $a, $itemCol => $id]);
		foreach ($del as $a) $db->run("DELETE FROM $table WHERE $itemCol = ? AND $accessCol = ?", [$id, $a]);
		$code = static fn($a) => (string)($codes[$a] ?? $a);
		return ['added' => array_map($code, array_values($add)), 'removed' => array_map($code, array_values($del))];
	}

	/** id => code of every access level, ordered by code. @return array<string, string> */
	public static function levelCodes(): array
	{
		return array_map(static fn($r) => (string)($r['sal_code'] ?? ''), self::levels());
	}

	/** The access levels as plain rows for settings pages (IP access, single sign-on); none while the table cannot be read.
	 * @return list<array{id: string, code: string, name: string, group: string}> */
	public static function levelList(): array
	{
		try {
			return array_map(static fn($r) => ['id' => (string)$r['zzzzsys_access_id'], 'code' => (string)$r['sal_code'],
				'name' => (string)$r['sal_description'], 'group' => (string)($r['sal_group'] ?? '')], array_values(self::levels()));
		} catch (Throwable $ig) {
			nu_ignored($ig, 'no access level table');
			return [];
		}
	}

	/** The access levels ordered by group, then code (select lists with groups). @return array<string, array<string, mixed>> */
	public static function levelsByGroup(): array
	{
		$all = self::levels();
		$pos = array_flip(array_keys($all));
		uksort($all, static function ($a, $b) use ($all, $pos): int {
			$c = strcmp(mb_strtolower((string)($all[$a]['sal_group'] ?? '')), mb_strtolower((string)($all[$b]['sal_group'] ?? '')));
			return $c !== 0 ? $c : $pos[$a] <=> $pos[$b];
		});
		return $all;
	}

	/** Form ids are compared as the database does with its usual collations: case and trailing spaces do not count. */
	private static function formKey(string $formId): string
	{
		return mb_strtolower(rtrim($formId, ' '));
	}

	/** Rights one access level gives on a form (zzzzsys_access_form). */
	private static function levelRow(string $accessId, string $formId): array
	{
		$row = self::levelRows($accessId)[self::formKey($formId)] ?? null;

		if (!$row) return self::none();

		$r = ['view' => true];
		foreach (self::RIGHTS as $right => $col) $r[$right] = (string)($row[$col] ?? '') === '1';
		$r['create'] = $r['add'] || $r['new'];     // "Add" on the list, "New" on the edit screen: either one allows creating
		// form type / data mode – columns of nuBuilder 4.9 (older databases lack them: no limit)
		$r += self::FREE;
		$ft = trim((string)($row['slf_form_type'] ?? ''));
		if ($ft === '0') $r['edit'] = false;              // browse only
		if ($ft === '1') $r['browse'] = false;            // edit only
		if (trim((string)($row['slf_data_mode'] ?? '')) === '0') { $r['no_edits'] = true; $r['save'] = false; }
		return $r;
	}

	public static function can(string $formId, string $right = 'view'): bool
	{
		return self::rights($formId)[$right] ?? false;
	}

	/** Stops with 403 unless the right is granted. */
	public static function require(string $formId, string $right = 'view'): void
	{
		if (self::can($formId, $right)) return;
		http_response_code(403);
		nu_fatal(t('err_forbidden'), t('err_forbidden_hint'), true);
	}

	private static function none(): array
	{
		return array_fill_keys(['view', 'create', ...array_keys(self::RIGHTS)], false) + ['browse' => false, 'edit' => false, 'no_edits' => false];
	}
}
