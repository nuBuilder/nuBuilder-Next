<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Record pages (user, access level, procedure, report …): nothing that somebody else saved is overwritten unseen. The page's form carries a
 * signature of what it showed (field()); Save compares it with what is stored now (error()). When it differs nothing is saved, the
 * entries stay on the page and the form gets the new signature – a second Save is then the user's decision. Forms of the application have
 * their own, finer check per field: NuConflict.
 */
final class NuRev
{
	/** kind => [table, columns that do not count (not shown on the page), [[other table, its column with the record's id], …]] */
	private const KINDS = [
		'user'         => ['zzzzsys_user', ['sus_json', 'sus_permission'], [['zzzzsys_user_permission', 'upe_zzzzsys_user_id'], ['zzzzsys_nunext_user_access', 'user_id'],
			['zzzzsys_nunext_admin_user', 'zzzzsys_nunext_admin_user_id'], ['zzzzsys_nunext_user_ext', 'zzzzsys_user_id']]],
		'access'       => ['zzzzsys_access', ['sal_json'], [['zzzzsys_access_form', 'slf_zzzzsys_access_id']]],
		'procedure'    => ['zzzzsys_php', [], [['zzzzsys_access_php', 'slp_zzzzsys_php_id']]],
		'report'       => ['zzzzsys_report', ['sre_layout'], [['zzzzsys_access_report', 'sre_zzzzsys_report_id']]],
		'query'        => ['zzzzsys_select', [], [['zzzzsys_select_clause', 'ssc_zzzzsys_select_id']]],
		'template'     => ['zzzzsys_email_template', [], []],
		'permission'   => ['zzzzsys_permission_item', [], [['zzzzsys_nunext_permission_type', 'zzzzsys_nunext_permission_type_id']]],
		'dashboard'    => ['zzzzsys_nunext_dashboard', [], []],
		'widget'       => ['zzzzsys_nunext_widget', ['sort_order'], []],
		'help'         => ['zzzzsys_nunext_help', [], []],
		'project'      => ['zzzzsys_nunext_project', [], []],
		'webhook'      => ['zzzzsys_nunext_webhook', ['secret'], []],
		'ai'           => ['zzzzsys_nunext_ai_provider', ['api_key', 'password', 'pw_salt'], []],
		'client'       => ['zzzzsys_nunext_api_client', ['secret_hash', 'secret_hash_old', 'secret_old_until', 'last_used_at', 'fails', 'locked_until'], []],
		'export'       => ['zzzzsys_nunext_export', ['last_run_at', 'runs'], []],
		'user_field'   => ['zzzzsys_nunext_user_field', ['sort'], []],
	];
	/** When and by whom: no difference of its own. */
	private const STAMPS = ['updated_at', 'updated_by', 'created_at', 'created_by'];

	private static bool $refused = false;

	/** The signature of one long value (the layout of a report). */
	public static function text(string $value): string { return substr(hash('sha256', $value), 0, 20); }

	/** The signature of a record as it is stored now; '' = it is not there. */
	public static function of(string $kind, string $id): string
	{
		[$table, $not, $more] = self::KINDS[$kind];
		$db = nu_db();
		$row = $id !== '' ? $db->one('SELECT * FROM ' . $table . ' WHERE ' . $table . '_id = ?', [$id]) : null;
		if ($row === null) return '';
		$sig = [array_map('strval', array_diff_key($row, array_flip($not), array_flip(self::STAMPS)))];
		foreach ($more as [$t, $column]) {
			if (!$db->tableExists($t)) continue;
			$rows = array_map(static fn(array $r): string => (string)json_encode(array_map('strval', array_diff_key($r, array_flip(self::STAMPS))), JSON_INVALID_UTF8_SUBSTITUTE),
				$db->all('SELECT * FROM ' . $t . ' WHERE ' . $column . ' = ?', [$id]));
			sort($rows);
			if ($rows) $sig[$t] = $rows;
		}
		return substr(hash('sha256', (string)json_encode($sig, JSON_INVALID_UTF8_SUBSTITUTE)), 0, 20);
	}

	/** The hidden field of the page's form ('' for a new record). A page that came back with other errors keeps what it was opened with. */
	public static function field(string $kind, string $id): string
	{
		if ($id === '' || $id === 'new') return '';
		$v = nu_is_post() && !self::$refused && nu_post('nu_rev') !== '' ? nu_post('nu_rev') : self::of($kind, $id);
		return $v === '' ? '' : '<input type="hidden" name="nu_rev" value="' . h($v) . '">';
	}

	/** Save: why it must not go on ('' = go on). Without the field (a script, an older page) nothing is checked. */
	public static function error(string $kind, string $id): string
	{
		$sent = nu_post('nu_rev');
		if ($sent === '' || $id === '') return '';
		$now = self::of($kind, $id);
		if ($now === $sent || $now === '') return '';                // '' = deleted meanwhile: the page says so itself
		self::$refused = true;
		return self::message($id);
	}

	/** "<who> saved this while the page was open …" – who: the last entry of the log about this record. */
	public static function message(string $id): string
	{
		$who = '';
		try {
			$who = (string)nu_db()->value('SELECT login FROM zzzzsys_nunext_log WHERE record_id = ? ORDER BY log_time DESC' . nu_db()->limitTail(1), [$id]);
		} catch (Throwable $ig) { nu_ignored($ig, 'who saved it'); }
		return t('err_changed_meanwhile', $who !== '' ? $who : '?');
	}
}
