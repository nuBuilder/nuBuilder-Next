<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * List views: switchable layouts of nuBuilder Next's own lists – columns and their order, width and alignment on desktop,
 * a card per row on phones (title, badge, up to 4 lines), sort, the filters offered with their default values, rows per page.
 *
 * - Catalogues (what a list can show / filter): core/nulistdefs.php. Pages: NuListView::page('users', [...]).
 * - Views: built-in (default = the list as before, compact, all – fixed), shared (for everyone or for chosen access levels; created
 *   by the globeadmin or an admin role with "List views") and personal (every user who may open the list).
 * - Default view of a list (for everyone: setting listview_defaults), own default (sus_json NUNEXT_LIST_VIEWS, globeadmin: setting
 *   listview_ga, demo users: the session). ?view=<id> chooses one; links keep it.
 * - Stored in zzzzsys_nunext_list_view (list_key, scope shared|user, owner, name, access_ids JSON, definition JSON). Keys of other
 *   lists later: 'form:<form id>' for form browse lists.
 * - Print / CSV follow the view's columns. Views can be exported / imported as JSON (shared views, access levels by code).
 */
final class NuListView
{
	public const TABLE = 'zzzzsys_nunext_list_view';
	public const BUILTIN = ['default', 'compact', 'all'];
	/** Keys of the columns the current view shows (set by prepare; a column may adapt to its neighbours, e.g. the users' name). */
	public static array $shown = [];
	public const PER = [10, 25, 48, 50, 100, 250, 500];
	public const WIDTHS = ['auto', 'narrow', 'wide'];
	public const ALIGNS = ['auto', 'start', 'center', 'end'];
	private const DEFAULTS = 'listview_defaults';
	private const GA_DEFAULTS = 'listview_ga';
	private const JSON_KEY = 'NUNEXT_LIST_VIEWS';

	// ------------------------------------------------------------------ rights

	/** Shared views, the default view of a list, export / import: the globeadmin or an admin role with "List views". */
	public static function canManage(): bool
	{
		$u = NuAuth::user();
		return !empty($u['globeadmin']) || NuAdmin::can('listviews', 'change');
	}

	/**
	 * Named entries of the signed-in user under a key (saved searches, pivots, code searches): id, name, definition – by name.
	 * @return list<array{id: string, name: string, definition: string}>
	 */
	public static function userNamed(string $key): array
	{
		$db = nu_db();
		if (!$db->tableExists(self::TABLE)) return [];
		$out = [];
		foreach ($db->all('SELECT zzzzsys_nunext_list_view_id AS id, name, definition FROM ' . self::TABLE . " WHERE list_key = ? AND scope = 'user' AND owner = ? ORDER BY name",
			[$key, NuAuth::ownerId()]) as $r) $out[] = ['id' => (string)$r['id'], 'name' => (string)$r['name'], 'definition' => (string)$r['definition']];
		return $out;
	}

	/** Saves a named entry of the signed-in user; an entry of the same name is replaced. */
	public static function userNamedSave(string $key, string $name, string $definition): void
	{
		NuSchema::ensure();
		$db = nu_db();
		$me = NuAuth::ownerId();
		$row = ['definition' => $definition, 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => $me];
		$find = static fn(): string => (string)$db->value('SELECT zzzzsys_nunext_list_view_id FROM ' . self::TABLE
			. " WHERE list_key = ? AND scope = 'user' AND owner = ? AND name = ?", [$key, $me, $name]);
		$id = $find();
		if ($id === '') {
			$new = ['list_key' => $key, 'scope' => 'user', 'owner' => $me, 'name' => $name, 'access_ids' => '[]', 'sort_order' => 0] + $row;
			// the key follows from list, owner and name: of two sessions saving the same new name at once, the second finds the first one's entry
			try {
				$db->insert(self::TABLE, ['zzzzsys_nunext_list_view_id' => 'n' . substr(hash('sha256', $key . "\0" . $me . "\0" . mb_strtolower($name)), 0, 24)] + $new);
				return;
			} catch (PDOException $e) {
				$id = $find();
				if ($id === '') {                                   // the key belongs to a name this database tells apart ("Open" / "open"), or a real error
					$db->insert(self::TABLE, ['zzzzsys_nunext_list_view_id' => nu_id()] + $new);
					return;
				}
			}
		}
		$db->update(self::TABLE, $row, 'zzzzsys_nunext_list_view_id', $id);
	}

	/** Deletes a named entry – only one of the signed-in user under this key. */
	public static function userNamedDelete(string $key, string $id): void
	{
		nu_db()->run('DELETE FROM ' . self::TABLE . " WHERE zzzzsys_nunext_list_view_id = ? AND list_key = ? AND scope = 'user' AND owner = ?", [$id, $key, NuAuth::ownerId()]);
	}

	public static function def(string $list): array
	{
		$L = NuListDefs::get($list);
		if (!$L) throw new RuntimeException(t('err_not_found'));
		foreach ($L['columns'] as $k => $c) if (isset($c['if']) && !($c['if'])()) unset($L['columns'][$k]);
		return $L;
	}

	/** May the user open the list at all (view right on its form)? */
	public static function mayOpen(array $L): bool
	{
		return NuAcl::can($L['form']);
	}

	// ------------------------------------------------------------------ definitions

	/** A view definition with only known keys and values (anything else is dropped). */
	public static function normalize(array $d, array $L): array
	{
		$cols = $L['columns'];
		$main = (string)(array_key_first(array_filter($cols, static fn($c) => !empty($c['main']))) ?? array_key_first($cols));
		$out = ['columns' => [], 'card' => ['title' => $main, 'badge' => '', 'lines' => []], 'sort' => [$main, 'asc'],
			'filters' => ['shown' => [], 'values' => []], 'per' => 25, 'open' => false];
		$seen = [];
		foreach ((array)($d['columns'] ?? []) as $c) {
			$c = is_array($c) ? $c : ['key' => (string)$c];
			$k = (string)($c['key'] ?? '');
			if (!isset($cols[$k]) || isset($seen[$k])) continue;
			$seen[$k] = true;
			$out['columns'][] = ['key' => $k, 'width' => in_array($c['width'] ?? '', self::WIDTHS, true) ? $c['width'] : 'auto',
				'align' => in_array($c['align'] ?? '', self::ALIGNS, true) ? $c['align'] : 'auto'];
		}
		foreach ($cols as $k => $c) if (!empty($c['locked']) && !isset($seen[$k])) array_unshift($out['columns'], ['key' => $k, 'width' => 'auto', 'align' => 'auto']);
		$card = (array)($d['card'] ?? []);
		if (isset($cols[$card['title'] ?? ''])) $out['card']['title'] = (string)$card['title'];
		if (isset($cols[$card['badge'] ?? ''])) $out['card']['badge'] = (string)$card['badge'];
		foreach ((array)($card['lines'] ?? []) as $k) {
			if (isset($cols[$k]) && !in_array($k, $out['card']['lines'], true) && count($out['card']['lines']) < 4) $out['card']['lines'][] = (string)$k;
		}
		$s = (array)($d['sort'] ?? []);
		if (isset($cols[$s[0] ?? '']) && !empty($cols[$s[0]]['sort'])) $out['sort'] = [(string)$s[0], ($s[1] ?? '') === 'desc' ? 'desc' : 'asc'];
		$f = (array)($d['filters'] ?? []);
		foreach ((array)($f['shown'] ?? []) as $k) if (isset($L['filters'][$k]) && !in_array($k, $out['filters']['shown'], true)) $out['filters']['shown'][] = (string)$k;
		foreach ((array)($f['values'] ?? []) as $k => $v) if (isset($L['filters'][$k]) && is_scalar($v) && (string)$v !== '') $out['filters']['values'][(string)$k] = mb_substr((string)$v, 0, 200);
		if (in_array((int)($d['per'] ?? 0), self::PER, true)) $out['per'] = (int)$d['per'];
		$out['open'] = !empty($d['open']);
		$out['display'] = isset($L['grid']) && ($d['display'] ?? '') === 'grid' ? 'grid' : 'table';
		$out['phone'] = ($d['phone'] ?? '') === 'table' ? 'table' : 'cards';   // layout below 768 px; the ▦ / ☰ button overrides it per device
		return $out;
	}

	// ------------------------------------------------------------------ storage

	/** @return array<string, array{id: string, name: string, scope: string, owner: string, levels: array, def: array, editable: bool, group: string}> */
	public static function views(array $L): array
	{
		$list = $L['key'];
		$names = ['default' => t('lv_builtin_default'), 'compact' => t('lv_builtin_compact'), 'all' => t('lv_builtin_all'), 'problems' => t('lv_builtin_problems'), 'recent' => t('lv_builtin_recent'), 'newest' => t('lv_builtin_newest')];
		$out = [];
		foreach ($L['builtin'] as $id => $d) $out[$id] = ['id' => $id, 'name' => $names[$id] ?? $id, 'scope' => 'builtin', 'owner' => '', 'levels' => [],
			'def' => self::normalize($d, $L), 'editable' => false, 'group' => 'builtin'];
		$db = nu_db();
		if (!$db->tableExists(self::TABLE)) return $out;
		$me = NuAuth::ownerId();
		$manage = self::canManage();
		$level = (string)(NuAuth::user()['access_id'] ?? '');
		$rows = $db->all('SELECT * FROM ' . self::TABLE . ' WHERE list_key = ? ORDER BY sort_order, name', [$list]);
		foreach ($rows as $r) {
			$levels = json_decode((string)$r['access_ids'], true);
			$levels = is_array($levels) ? array_values(array_filter($levels, 'is_string')) : [];
			$shared = $r['scope'] === 'shared';
			if ($shared) {
				if (!$manage && $levels && !in_array($level, $levels, true)) continue;
				$group = 'shared';
			} elseif ((string)$r['owner'] === $me) {
				$group = 'mine';
			} elseif ($manage) {
				$group = 'others';                              // personal views of other users: list-view admins may share a copy
			} else {
				continue;
			}
			$def = json_decode((string)$r['definition'], true);
			$out[(string)$r['zzzzsys_nunext_list_view_id']] = ['id' => (string)$r['zzzzsys_nunext_list_view_id'], 'name' => (string)$r['name'], 'scope' => (string)$r['scope'],
				'owner' => (string)$r['owner'], 'levels' => $levels, 'def' => self::normalize(is_array($def) ? $def : [], $L),
				'editable' => $shared ? $manage : $group === 'mine', 'group' => $group];
		}
		return $out;
	}

	private static function settingGet(string $id): array
	{
		try {
			$v = nu_setting_value($id);
			$j = is_string($v) ? json_decode($v, true) : null;
			return is_array($j) ? $j : [];
		} catch (Throwable) {
			return [];
		}
	}

	private static function settingSet(string $id, array $value): void
	{
		$db = nu_db();
		NuSchema::ensure();
		$row = ['setting_value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => mb_substr((string)(NuAuth::user()['login'] ?? ''), 0, 50)];
		nu_setting_save($id, $row, $db);
	}

	/** Default view of the list for everyone ('default' = the built-in layout). */
	public static function listDefault(string $list): string
	{
		return (string)(self::settingGet(self::DEFAULTS)[$list] ?? 'default');
	}

	/** The user's own default view of the list ('' = the list's default). */
	public static function myDefault(string $list): string
	{
		$u = NuAuth::user();
		if (!empty($u['demo'])) return (string)($_SESSION[NuSess::LIST_VIEWS][$list] ?? '');
		if (!empty($u['globeadmin'])) return (string)(self::settingGet(self::GA_DEFAULTS)[$list] ?? '');
		$j = NuUserJson::get((string)$u['id'], self::JSON_KEY);
		return is_array($j) ? (string)($j[$list] ?? '') : '';
	}

	private static function setMyDefault(string $list, string $id): void
	{
		$u = NuAuth::user();
		if (!empty($u['demo'])) { $_SESSION[NuSess::LIST_VIEWS][$list] = $id; return; }
		if (!empty($u['globeadmin'])) {
			$all = self::settingGet(self::GA_DEFAULTS);
			if ($id === '') unset($all[$list]); else $all[$list] = $id;
			self::settingSet(self::GA_DEFAULTS, $all);
			return;
		}
		$j = NuUserJson::get((string)$u['id'], self::JSON_KEY);
		$j = is_array($j) ? $j : [];
		if ($id === '') unset($j[$list]); else $j[$list] = $id;
		NuUserJson::set((string)$u['id'], self::JSON_KEY, $j);
	}

	/** The view to show: ?view=, else the own default, else the list's default, else the built-in default. */
	public static function current(array $L, array $views): array
	{
		foreach ([(string)($_GET[self::viewParam($L)] ?? ''), self::myDefault($L['key']), self::listDefault($L['key']), 'default'] as $id) {
			if ($id !== '' && isset($views[$id])) return $views[$id];
		}
		return reset($views);
	}

	/** Save a view (new: $id null). Shared views need canManage(). @return string id */
	public static function save(array $L, ?string $id, array $in): string
	{
		$db = nu_db();
		NuSchema::ensure();
		$name = trim(mb_substr((string)($in['name'] ?? ''), 0, 100));
		if ($name === '') throw new RuntimeException(t('lv_err_name'));
		$shared = ($in['scope'] ?? '') === 'shared';
		if ($shared && !self::canManage()) throw new RuntimeException(t('err_forbidden'));
		$levels = [];
		if ($shared) {
			$known = array_map('strval', array_keys(NuAcl::levels()));
			foreach ((array)($in['levels'] ?? []) as $l) if (in_array((string)$l, $known, true)) $levels[] = (string)$l;
		}
		$def = self::normalize((array)($in['def'] ?? []), $L);
		$row = ['list_key' => $L['key'], 'scope' => $shared ? 'shared' : 'user', 'owner' => $shared ? '' : NuAuth::ownerId(), 'name' => $name,
			'access_ids' => json_encode(array_values(array_unique($levels))), 'definition' => json_encode($def, JSON_UNESCAPED_UNICODE),
			'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => mb_substr((string)(NuAuth::user()['login'] ?? ''), 0, 50)];
		if ($id !== null && $id !== '') {
			$old = self::stored($L, $id);
			if (!$old) throw new RuntimeException(t('err_not_found'));
			if ($old['scope'] === 'shared' ? !self::canManage() : (string)$old['owner'] !== NuAuth::ownerId()) throw new RuntimeException(t('err_forbidden'));
			if ($old['scope'] !== 'shared' && $shared) $row['owner'] = '';
			$db->update(self::TABLE, $row, 'zzzzsys_nunext_list_view_id', $id);
		} else {
			$id = nu_id();
			$row['sort_order'] = (int)$db->value('SELECT COUNT(*) FROM ' . self::TABLE . ' WHERE list_key = ?', [$L['key']]) + 1;
			$db->insert(self::TABLE, ['zzzzsys_nunext_list_view_id' => $id] + $row);
		}
		if ($shared) NuLog::write('list_view_saved', self::TABLE, $id, ['list' => $L['key'], 'name' => $name, 'levels' => count($levels)]);
		return $id;
	}

	private static function stored(array $L, string $id): ?array
	{
		$r = nu_db()->one('SELECT * FROM ' . self::TABLE . ' WHERE zzzzsys_nunext_list_view_id = ? AND list_key = ?', [$id, $L['key']]);
		return $r ?: null;
	}

	public static function delete(array $L, string $id): void
	{
		$old = self::stored($L, $id);
		if (!$old) throw new RuntimeException(t('err_not_found'));
		if ($old['scope'] === 'shared' ? !self::canManage() : (string)$old['owner'] !== NuAuth::ownerId()) throw new RuntimeException(t('err_forbidden'));
		nu_db()->run('DELETE FROM ' . self::TABLE . ' WHERE zzzzsys_nunext_list_view_id = ?', [$id]);
		if (self::listDefault($L['key']) === $id) self::setListDefault($L, 'default');
		if ($old['scope'] === 'shared') NuLog::write('list_view_deleted', self::TABLE, $id, ['list' => $L['key'], 'name' => $old['name']]);
	}

	/** Default of a list for everyone, without a rights check (callers check: list views, start page layouts). */
	public static function storeListDefault(string $list, string $id): void
	{
		$all = self::settingGet(self::DEFAULTS);
		$all[$list] = $id;
		self::settingSet(self::DEFAULTS, $all);
	}

	public static function setListDefault(array $L, string $id): void
	{
		if (!self::canManage()) throw new RuntimeException(t('err_forbidden'));
		$all = self::settingGet(self::DEFAULTS);
		$all[$L['key']] = $id;
		self::settingSet(self::DEFAULTS, $all);
		NuLog::write('list_view_default', self::TABLE, $id, ['list' => $L['key']]);
	}

	public static function setOwnDefault(array $L, string $id): void
	{
		self::setMyDefault($L['key'], $id);
	}

	/** A shared copy of a personal view (list-view admins). */
	public static function share(array $L, string $id): string
	{
		if (!self::canManage()) throw new RuntimeException(t('err_forbidden'));
		$old = self::stored($L, $id);
		if (!$old) throw new RuntimeException(t('err_not_found'));
		return self::save($L, null, ['name' => $old['name'], 'scope' => 'shared', 'levels' => [], 'def' => json_decode((string)$old['definition'], true) ?: []]);
	}

	/** Shared views and the list default as JSON (access levels by code, so another installation can import them). */
	public static function export(array $L): array
	{
		if (!self::canManage()) throw new RuntimeException(t('err_forbidden'));
		$codes = NuAcl::levelCodes();
		$views = [];
		$default = self::listDefault($L['key']);
		$defName = in_array($default, self::BUILTIN, true) ? $default : '';
		foreach (self::views($L) as $v) {
			if ($v['scope'] !== 'shared') continue;
			if ($v['id'] === $default) $defName = 'shared:' . $v['name'];
			$views[] = ['name' => $v['name'], 'access_levels' => array_values(array_filter(array_map(static fn($l) => $codes[$l] ?? null, $v['levels']))), 'definition' => $v['def']];
		}
		return ['nunextListViews' => 1, 'list' => $L['key'], 'exported' => date('c'), 'version' => NU_VERSION, 'default' => $defName, 'views' => $views];
	}

	/** Import: views with the same name are replaced, others added. @return int number of views */
	public static function import(array $L, array $data): int
	{
		if (!self::canManage()) throw new RuntimeException(t('err_forbidden'));
		if ((int)($data['nunextListViews'] ?? 0) !== 1 || ($data['list'] ?? '') !== $L['key'] || !is_array($data['views'] ?? null)) throw new RuntimeException(t('lv_err_import'));
		$ids = array_map('strval', array_flip(NuAcl::levelCodes()));
		$existing = [];
		foreach (self::views($L) as $v) if ($v['scope'] === 'shared') $existing[mb_strtolower($v['name'])] = $v['id'];
		$n = 0;
		$byName = [];
		foreach ($data['views'] as $v) {
			if (!is_array($v) || trim((string)($v['name'] ?? '')) === '') continue;
			$levels = array_values(array_filter(array_map(static fn($c) => $ids[(string)$c] ?? null, (array)($v['access_levels'] ?? []))));
			$name = trim((string)$v['name']);
			$byName[$name] = self::save($L, $existing[mb_strtolower($name)] ?? null, ['name' => $name, 'scope' => 'shared', 'levels' => $levels, 'def' => (array)($v['definition'] ?? [])]);
			$n++;
		}
		$d = (string)($data['default'] ?? '');
		if (in_array($d, self::BUILTIN, true)) self::setListDefault($L, $d);
		elseif (str_starts_with($d, 'shared:') && isset($byName[substr($d, 7)])) self::setListDefault($L, $byName[substr($d, 7)]);
		NuLog::write('list_views_imported', self::TABLE, '', ['list' => $L['key'], 'views' => $n]);
		return $n;
	}

	// ------------------------------------------------------------------ query

	/** Value of a filter from the URL, else the view's default value. '' = no filter. */
	private static function filterValue(array $L, array $view, string $k): string
	{
		$f = $L['filters'][$k];
		$all = (string)($f['all'] ?? (in_array($f['type'], ['text', 'datefrom', 'dateto'], true) ? '' : '*'));
		$v = array_key_exists($k, $_GET) ? (string)$_GET[$k] : (string)($view['def']['filters']['values'][$k] ?? '');
		return $v === $all ? '' : $v;
	}

	/** [SQL, params] of one filter value, null = no condition. */
	private static function filterWhere(array $f, string $v): ?array
	{
		if ($v === '') return null;
		$db = nu_db();
		switch ($f['type']) {
			case 'select':
				$w = ($f['where'])($v);
				return $w ?: null;
			case 'distinct':
				return $v === '-' ? ['COALESCE(' . $f['expr'] . ", '') = ''", []] : [$f['expr'] . ' = ?', [$v]];
			case 'text':
				return [$f['expr'] . " LIKE ? ESCAPE '!'", [NuDB::like($v)]];
			case 'datefrom':
			case 'dateto':
				if (!nu_valid_date($v)) return null;
				$d = $f['type'] === 'datefrom' ? $v : date('Y-m-d', strtotime($v . ' +1 day'));
				$val = isset($f['conv']) ? ($f['conv'])($d) : $db->datetime($d);
				return [$f['expr'] . ($f['type'] === 'datefrom' ? ' >= ?' : ' < ?'), [$val]];
			case 'bool':
				$p = (array)($f['expr_params'] ?? []);
				return $v === 'yes' ? [$f['expr'], $p] : ($v === 'no' ? ['NOT (' . $f['expr'] . ')', $p] : null);
			case 'date':
				$e = $f['expr'];
				$day = static fn(int $d) => $db->datetime(date('Y-m-d', strtotime(($d >= 0 ? '+' : '') . $d . ' days')));
				$zero = $db->datetime('1900-01-02');
				return match ($v) {
					'd7' => ["$e >= ?", [$day(-7)]], 'd30' => ["$e >= ?", [$day(-30)]], 'd90' => ["$e >= ?", [$day(-90)]],
					'older90' => ["($e IS NULL OR $e < ?)", [$day(-90)]], 'never', 'empty' => ["($e IS NULL OR $e < ?)", [$zero]],
					'past' => ["$e < ? AND $e > ?", [$day(0), $zero]], 'future' => ["$e >= ?", [$day(0)]],
					'next30' => ["$e >= ? AND $e < ?", [$day(0), $day(31)]],
					default => null,
				};
		}
		return null;
	}

	/** Options of a filter for the select: [value => [label, sub]] (without "all"). */
	public static function filterOptions(array $L, string $k): array
	{
		// once per request: the filter bar, the chips, the view editor and the print text each asked – the users list ran its
		// DISTINCT statements and the access level list two to four times. Dropped by any write (NuMemo '*').
		$key = 'lvopt:' . hash('sha256', (string)json_encode([$L['from'] ?? '', $L['where'] ?? [], $L['params'] ?? [], $k, nu_lang_choice()], JSON_PARTIAL_OUTPUT_ON_ERROR));
		return NuMemo::get($key, ['*'], static fn(): array => self::filterOptionsNow($L, $k));
	}

	private static function filterOptionsNow(array $L, string $k): array
	{
		$f = $L['filters'][$k];
		$o = [];
		if (($f['none'] ?? null) !== null) $o['-'] = [(string)$f['none'], ''];
		switch ($f['type']) {
			case 'select':
				foreach (($f['options'])() as $v => $lab) $o[(string)$v] = is_array($lab) ? [(string)$lab[0], (string)($lab[1] ?? '')] : [(string)$lab, ''];
				break;
			case 'distinct':
				$w = array_merge($L['where'], ["COALESCE({$f['expr']}, '') <> ''"]);
				foreach (nu_db()->all('SELECT DISTINCT ' . $f['expr'] . ' AS v' . $L['from'] . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY v', $L['params']) as $r) $o[(string)$r['v']] = [(string)$r['v'], ''];
				break;
			case 'bool':
				$o += ['yes' => [t('yes'), ''], 'no' => [t('no'), '']];
				break;
			case 'date':
				foreach ((array)$f['presets'] as $p) $o[$p] = [t('lv_date_' . $p), ''];
				break;
		}
		return $o;
	}

	/**
	 * Optional extra search columns of a list: NuListDefs key search_extra = [param, cols, label, short, icon] – a box in the
	 * search field (param = '1') adds cols to the quick search (procedures: their PHP and JavaScript).
	 */
	private static function searchExtraOn(array $L): bool
	{
		return !empty($L['search_extra']['cols']) && (string)($_GET[$L['search_extra']['param']] ?? '') === '1';
	}

	/** Search, filters and sort of the request for this view: [from+where, params, order]. */
	private static function query(array $L, array $view, array $sortCol): array
	{
		$where = $L['where'];
		$params = $L['params'];
		$q = trim((string)($_GET['q'] ?? ''));
		$searchCols = $L['search'];
		if (self::searchExtraOn($L)) $searchCols = array_merge($searchCols, $L['search_extra']['cols']);   // e.g. procedures: the code too
		foreach (preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) as $term) {
			$where[] = '(' . implode(' OR ', array_map(static fn($c) => "$c LIKE ? ESCAPE '!'", $searchCols)) . ')';
			array_push($params, ...array_fill(0, count($searchCols), NuDB::like($term)));
		}
		foreach ($L['filters'] as $k => $f) {
			$w = self::filterWhere($f, self::filterValue($L, $view, $k));
			if ($w) { $where[] = $w[0]; array_push($params, ...$w[1]); }
		}
		// advanced search: ?adv= conditions on the list's columns, AND with the search and the filters
		[$aw, $ap] = NuAdvSearch::where(NuListDefs::advColumns($L), self::adv($L), static fn(array $c) => (string)$c['expr']);
		if ($aw !== '') { $where[] = $aw; array_push($params, ...$ap); }
		[$sk, $dir] = $sortCol;
		$sortBy = $L['columns'][$sk]['sort'];
		if ($sortBy instanceof Closure) $sortBy = $sortBy();   // a sort worked out only when it is used (e.g. procedures "Used in")
		$order = implode(', ', array_map(static fn($c) => trim($c) . ' ' . $dir, explode(', ', (string)$sortBy))) . ', ' . $L['id'];
		return [$L['from'] . ($where ? ' WHERE ' . implode(' AND ', $where) : ''), $params, $order];
	}

	/** The valid advanced search of the request: conditions always AND (no all / any switch on system lists). */
	public static function adv(array $L): array
	{
		$adv = NuAdvSearch::valid(NuListDefs::advColumns($L), NuAdvSearch::parse($_GET['adv'] ?? ''));
		return $adv ? ['m' => 'all', 'c' => $adv['c']] : [];
	}

	/**
	 * FROM … WHERE of a list as it is shown now (search, filters, the chosen view's filter values from $_GET) – or, $filters false,
	 * only the list's own conditions. For actions on "the rows of the current filter" (audit trail: delete).
	 * @return array{0: string, 1: array, 2: bool} [from + where, params, a search or filter is active]
	 */
	public static function scope(string $list, bool $filters = true): array
	{
		$L = self::def($list);
		$base = [$L['from'] . ($L['where'] ? ' WHERE ' . implode(' AND ', $L['where']) : ''), $L['params']];
		$view = self::current($L, self::views($L));
		$sk = (string)$view['def']['sort'][0];
		[$from, $params] = self::query($L, $view,
			[isset($L['columns'][$sk]['sort']) && $L['columns'][$sk]['sort'] ? $sk : array_key_first(array_filter($L['columns'], static fn($c) => !empty($c['sort']))), 'asc']);
		$active = $from !== $base[0] || $params !== $base[1];
		return $filters ? [$from, $params, $active] : [$base[0], $base[1], $active];
	}

	/** SELECT list for the needed columns: [sql, params]. */
	private static function select(array $L, array $keys): array
	{
		$sel = [$L['id'] . ' AS __id'];
		$params = [];
		$done = [];
		foreach ($keys as $k) {
			foreach ((array)($L['columns'][$k]['select'] ?? []) as $alias => $sql) {
				if (isset($done[$alias])) continue;
				$done[$alias] = true;
				if (is_array($sql)) { $sel[] = $sql[0] . ' AS ' . $alias; array_push($params, ...$sql[1]); }
				else $sel[] = $sql . ' AS ' . $alias;
			}
		}
		return ['SELECT ' . implode(', ', $sel), $params];
	}

	private static function cellHtml(array $c, array $r): string
	{
		return isset($c['html']) ? ($c['html'])($r) : h(($c['text'])($r));
	}

	// ------------------------------------------------------------------ page

	/** URL parameter of the view: 'view' (pages that use 'view' themselves set 'view_param', e.g. translations: 'lv'). */
	public static function viewParam(array $L): string
	{
		return (string)($L['view_param'] ?? 'view');
	}

	/** Link to the list (its route and fixed parameters, e.g. tab=log). */
	public static function url(array $L, array $params = []): string
	{
		return nu_url($L['route'], (array)($L['route_params'] ?? []) + $params);
	}

	/** Breadcrumb above a list: [[label, url], …, [label]] (the last one is the current page). */
	public static function crumbs(array $items): string
	{
		$out = '<nav aria-label="breadcrumb"><ol class="breadcrumb small mb-2">';
		foreach ($items as $i => $it) {
			$last = $i === count($items) - 1;
			$out .= $last ? '<li class="breadcrumb-item active" aria-current="page">' . h((string)$it[0]) . '</li>'
				: '<li class="breadcrumb-item"><a href="' . h((string)$it[1]) . '">' . h((string)$it[0]) . '</a></li>';
		}
		return $out . '</ol></nav>';
	}

	/** (i) button that opens a hint below the title (collapse with the id). */
	public static function infoToggle(string $id): string
	{
		return '<button type="button" class="btn btn-link btn-sm p-0 lh-1 text-body-secondary nuInfoBtn" data-bs-toggle="collapse" data-bs-target="#' . h($id) . '" aria-expanded="false" aria-controls="'
			. h($id) . '" title="' . h(t('info')) . '" aria-label="' . h(t('info')) . '"><i class="bi bi-info-circle"></i></button>';
	}

	/** (i) tooltip after the title. */
	public static function infoTip(string $text): string
	{
		return nu_info_tip($text, 'fs-6 fw-normal ms-1');
	}

	/** Head / foot HTML of a page with a list (Tom Select, the editor). */
	public static function head(): string
	{
		return '<link rel="stylesheet" href="' . nu_asset(NU_TOMSELECT . '/tom-select.bootstrap5.min.css') . '">';
	}

	public static function foot(): string
	{
		return '<script src="' . nu_asset(NU_TOMSELECT . '/tom-select.complete.min.js') . '"></script><script src="' . nu_asset('assets/js/nulistview.js') . '"></script>'
			. '<script src="' . nu_asset('assets/js/nulistselect.js') . '"></script><script src="' . nu_asset('assets/js/nu/nuadvsearch.js') . '"></script>'
			. '<script src="' . nu_asset('assets/js/nulistsmooth.js') . '"></script>';
	}

	/**
	 * The whole list page. $opt: 'buttons' => HTML before View / Print (Add, Import …), 'active' => menu entry, 'before' => HTML above the
	 * card (breadcrumb, tabs), 'title_extra' => HTML after the title, 'title' => '' hides the title.
	 */
	public static function page(string $list, array $opt = []): void
	{
		$st = self::prepare($list);
		nu_layout_start($st['L']['title'], $opt['active'] ?? $st['L']['route'], ['head' => self::head() . ($opt['head'] ?? '')]);
		echo $opt['before'] ?? '';
		// refresh in place (assets/js/nulistsmooth.js): filters, search, sort, pages and chips swap the card instead of reloading the
		// page – only for list pages without scripts of their own (a page's 'foot' script would not see the new card); 'smooth' => false turns it off
		echo self::card($st, $opt + ['smooth' => empty($opt['foot'])]);
		nu_layout_end(self::foot() . ($opt['foot'] ?? ''));
	}

	/** Rights, view, query, rows – and Print / CSV (ends the request). Call before nu_layout_start(). */
	public static function prepare(string $list): array
	{
		$L = self::def($list);
		if (empty($L['public'])) NuAcl::require($L['form']);   // the forms list: everybody (it shows what the user may open)
		$db = nu_db();
		$views = self::views($L);
		$view = self::current($L, $views);
		$def = $view['def'];
		$cols = $L['columns'];
		$vp = self::viewParam($L);

		$sort = isset($cols[$_GET['sort'] ?? '']) && !empty($cols[$_GET['sort']]['sort']) ? (string)$_GET['sort'] : $def['sort'][0];
		$dir = isset($_GET['dir']) ? (($_GET['dir'] === 'desc') ? 'desc' : 'asc') : ($sort === $def['sort'][0] ? $def['sort'][1] : 'asc');
		$per = nu_per_param() ?: $def['per'];   // the footer's page size menu
		$pg = max(1, (int)($_GET['pg'] ?? 1));
		[$from, $params, $order] = self::query($L, $view, [$sort, $dir]);

		$colKeys = array_column($def['columns'], 'key');
		self::$shown = $colKeys;
		$cardKeys = array_filter(array_merge([$def['card']['title'], $def['card']['badge']], $def['card']['lines']));
		$need = array_unique(array_merge($colKeys, $cardKeys, (array)($L['always'] ?? [])));
		[$selSql, $selParams] = self::select($L, $need);

		// keep: what links (sort, pages, print, view menu) carry over
		$keep = ['q' => trim((string)($_GET['q'] ?? '')), $vp => isset($_GET[$vp]) ? $view['id'] : null, 'per' => nu_per_param() ?: null,
			'adv' => NuAdvSearch::encode(self::adv($L)) ?: null];   // advanced search
		foreach (array_keys($L['filters']) as $k) if (array_key_exists($k, $_GET)) $keep[$k] = (string)$_GET[$k];
		if (self::searchExtraOn($L)) $keep[$L['search_extra']['param']] = '1';
		$keepSort = $keep + (isset($_GET['sort']) ? ['sort' => $sort, 'dir' => $dir] : []);

		// Print / CSV: the view's columns in its order
		$exportCols = [];
		foreach ($colKeys as $k) if (($cols[$k]['label'] ?? '') !== '' && empty($cols[$k]['noexport'])) $exportCols[$cols[$k]['label']] = $cols[$k]['text'];
		$filterText = [t('search') => $keep['q'], t('lv_view') => $view['name']];
		foreach ($L['filters'] as $k => $f) {
			$v = self::filterValue($L, $view, $k);
			if ($v !== '') $filterText[$f['label']] = self::filterOptions($L, $k)[$v][0] ?? $v;
		}
		$advChips = array_column(NuAdvSearch::chips(NuListDefs::advColumns($L), self::adv($L)), 0);
		if ($advChips) $filterText[t('as_title')] = implode(' · ', $advChips);
		$exportRoute = $_GET['p'] ?? $L['route'];
		NuListExport::handle($L['form'], $L['title'], $exportCols,
			static fn(int $limit) => $db->pageRows($selSql . $from, array_merge($selParams, $params), $order, $limit), NuListExport::filterText($filterText));

		$total = (int)$db->value('SELECT COUNT(*)' . $from, $params);
		$pages = (int)max(1, ceil($total / $per));
		$pg = min($pg, $pages);
		$rows = $db->page($selSql . $from, array_merge($selParams, $params), $order, $per, ($pg - 1) * $per);
		if (isset($L['rows'])) $rows = ($L['rows'])($rows);   // e.g. a breadcrumb trail for the row links
		unset($exportRoute);
		return compact('L', 'views', 'view', 'def', 'cols', 'sort', 'dir', 'per', 'pg', 'total', 'rows', 'keep', 'keepSort', 'vp');
	}

	/** Links of a cell as plain text (inside a card that is a link itself). */
	private static function unlink(string $html): string
	{
		if (stripos($html, '<a') === false) return $html;
		return (string)preg_replace(['~<a\b[^>]*>~i', '~</a\s*>~i'], ['<span>', '</span>'], $html);
	}

	/**
	 * Empty state of a list (review E3): with a search / filter set – "nothing matches" + Show all; without – the list's own
	 * explanation (text lv_empty_<list key>, when it exists) and its first action (opt empty_add = [url, label], else the add link of
	 * the list's new record when the form allows add), otherwise the plain "No records found."
	 */
	private static function emptyState(array $L, bool $hasQuery, array $resetParams, array $opt): string
	{
		if ($hasQuery) {
			return '<div class="text-center text-body-secondary py-5 nuLvEmpty nuLvEmptyFiltered"><i class="bi bi-search fs-3 d-block mb-2" aria-hidden="true"></i>'
				. '<p class="mb-3">' . h(t('lv_empty_filtered')) . '</p><a class="btn nuBtnAct" href="' . h(nu_url($L['route'], $resetParams))
					. '"><i class="bi bi-x-circle me-1" aria-hidden="true"></i>' . h(t('lv_empty_reset')) . '</a></div>';
		}
		$key = 'lv_empty_' . $L['key'];
		if (!nu_text_has($key)) return '<div class="text-center text-body-secondary py-5 nuLvEmpty"><i class="bi bi-inbox fs-3 d-block mb-2" aria-hidden="true"></i>' . h(t('no_records')) . '</div>';
		$add = $opt['empty_add'] ?? null;
		if ($add === null && !empty($L['new_url']) && NuAcl::can($L['form'], 'add')) $add = [(string)$L['new_url'], t('lv_empty_first')];
		return '<div class="text-center py-5 px-3 nuLvEmpty nuLvEmptyIntro"><i class="bi ' . h((string)($L['empty_icon'] ?? 'bi-stars')) . ' fs-2 d-block mb-2 text-body-secondary" aria-hidden="true"></i>'
			. '<p class="mb-3 mx-auto nuLvEmptyText">' . h(t($key)) . '</p>'
			. ($add ? '<a class="btn btn-primary" href="' . h((string)$add[0]) . '"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>' . h((string)$add[1]) . '</a>' : '') . '</div>';
	}

	/** The list card: title bar, filters, table (desktop), cards (phone) or grid, pager, editor data. */
	public static function card(array $st, array $opt = []): string
	{
		['L' => $L, 'views' => $views, 'view' => $view, 'def' => $def, 'cols' => $cols, 'sort' => $sort, 'dir' => $dir, 'per' => $per, 'pg' => $pg,
			'total' => $total, 'rows' => $rows, 'keep' => $keep, 'keepSort' => $keepSort, 'vp' => $vp] = $st;
		$route = $L['route'];
		$rp = (array)($L['route_params'] ?? []);
		$filtered = false;
		// a filter set in the address (a link from another page) is shown even when the view does not show it
		foreach (array_keys($L['filters']) as $k) if (array_key_exists($k, $_GET) && (string)$_GET[$k] !== '' && !in_array($k, $def['filters']['shown'], true)) $def['filters']['shown'][] = $k;
		foreach ($def['filters']['shown'] as $k) {
			$all = (string)($L['filters'][$k]['all'] ?? (in_array($L['filters'][$k]['type'], ['text', 'datefrom', 'dateto'], true) ? '' : '*'));
			if (array_key_exists($k, $_GET) && (string)$_GET[$k] !== (string)($def['filters']['values'][$k] ?? $all)) $filtered = true;
		}
		$advCols = NuListDefs::advColumns($L);
		$adv = self::adv($L);
		$hasQuery = $keep['q'] !== '' || $filtered || $adv !== [];
		$resetParams = $rp;
		foreach ($def['filters']['shown'] as $k) $resetParams[$k] = (string)($L['filters'][$k]['all'] ?? (in_array($L['filters'][$k]['type'], ['text', 'datefrom', 'dateto'], true) ? '' : '*'));
		$viewHides = false;                                       // the view's own filter values (Status: Active) hide rows – "nothing matches" too
		foreach ((array)($def['filters']['values'] ?? []) as $k => $v) if (isset($resetParams[$k]) && (string)$v !== $resetParams[$k]) $viewHides = true;
		$emptyHtml = $rows ? '' : self::emptyState($L, $hasQuery || $viewHides, $resetParams, $opt);
		$wCls = ['narrow' => ' nuLvNarrow', 'wide' => ' nuLvWide', 'auto' => ''];
		$aCls = static fn(string $a, array $c) => match ($a !== 'auto' ? $a : (string)($c['align'] ?? '')) { 'end' => ' text-end', 'center' => ' text-center', default => '' };
		$title = array_key_exists('title', $opt) ? (string)$opt['title'] : $L['title'];
		$grid = ($def['display'] ?? 'table') === 'grid' && isset($L['grid']);
		$more = !empty($opt['more']);                             // ⋮ menu on phones (more()): Print moves into it
		ob_start();
		?>
<div class="card shadow-sm nuListCard nuLv<?= ($def['phone'] ?? 'cards') === 'table' ? ' nuLvPhoneTable' : '' ?><?= count($cols) > 5 ? ' nuLvWide' : '' /* review M5: cards up to 992 px when the table has many columns */ ?>"
	data-lv-list="<?= h($L['key']) ?>"
	data-lv-phone="<?= h($def['phone'] ?? 'cards') ?>"<?= !empty($opt['smooth']) ? ' data-lv-smooth="' . h($vp) . '"' : '' ?>>
	<div class="card-header nuListHead nuTitleBar" data-nu-more-label="<?= h(t('more_actions')) ?>">
		<?php if ($title !== ''): ?><h1 class="h5 mb-0 fw-semibold d-inline-flex align-items-center gap-1"><?= h($title) ?><?= $opt['title_extra'] ?? '' ?></h1><?php endif; ?>
		<?= $opt['title_sub'] ?? '' ?>
		<div class="d-flex flex-wrap gap-2 align-items-center"><?= ($opt['back'] ?? true) ? nu_back_button() : '' ?>
			<?= $opt['buttons'] ?? '' ?>
			<?= self::more($opt['more'] ?? [], $more && $total > 0 ? NuListExport::printUrl($L['form'], $route, $rp + $keepSort) : '', $more && $total > 0 && NuListExport::allowed($L['form']) ? nu_url($route, array_filter($rp + $keepSort, static fn($v) => $v !== null && $v !== '') + ['export' => 'xlsx']) : '') ?>
			<?php if (!$grid && $total > 0): // phones: cards ⇄ table, remembered on the device (assets/js/nulistview.js); no records: nothing to switch ?>
			<button type="button" class="btn nuBtnAct nuToolBtn d-md-none nuLvPhoneBtn" data-lv-phone-toggle aria-pressed="false"
				title="<?= h(t('lv_phone_toggle')) ?>" aria-label="<?= h(t('lv_phone_toggle')) ?>"><i class="bi bi-table nuLvPhoneToTable"
				aria-hidden="true"></i><i class="bi bi-card-list nuLvPhoneToCards" aria-hidden="true"></i></button>
			<?php endif; ?>
			<?= $total > 1 && empty($opt['no_sort_menu']) ? self::sortMenu($L, $def, $sort, $dir, $keep) : '' /* every sortable field, also those the view does not show */ ?>
			<?= $total > 0 || !empty($view['def']['filters']['values']) ? self::menu($L, $views, $view, $keepSort) : '' /* no records: no view menu – unless the view's own filters hide them */ ?>
			<?= $total > 0 ? NuListExport::buttons($L['form'], $route, $rp + $keepSort, false, 'btn-outline-secondary nuToolBtn', $more ? 'd-none d-sm-inline-block' : '') : '' /* no records: nothing to export */ ?>
			<?= $opt['buttons_end'] ?? '' ?>
		</div>
	</div>
	<form class="nuListFilter" method="get" action="index.php"
		role="search"<?= !$rows && !$hasQuery && !$viewHides && str_contains($emptyHtml, 'nuLvEmptyIntro') ? ' hidden' : '' /* an empty list: nothing to search (review E3) */ ?>>
		<input type="hidden" name="p" value="<?= h($route) ?>">
		<?php foreach ($rp as $k => $v): ?><input type="hidden" name="<?= h((string)$k) ?>" value="<?= h((string)$v) ?>"><?php endforeach; ?>
		<?php if ($keep[$vp] !== null): ?><input type="hidden" name="<?= h($vp) ?>" value="<?= h($view['id']) ?>"><?php endif; ?>
		<?php if ($keep['per'] !== null): ?><input type="hidden" name="per" value="<?= (int)$keep['per'] ?>"><?php endif; ?>
		<?php if ($keep['adv'] !== null): ?><input type="hidden" name="adv" value="<?= h($keep['adv']) ?>"><?php endif; ?>
		<?php $nf = ($_GET['nf'] ?? '') === '1'; ?>
		<div class="row g-2 align-items-end">
			<?php // advanced search: ▾ in the search field opens the same panel as on form lists (assets/js/nu/nuadvsearch.js)
			$advBtn = $advCols ? '<button class="btn btn-outline-secondary nuSearchBtn nuAdvBtn' . ($adv ? ' active' : '')
				. '" id="nuAdvButton" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="'
				. h(t('as_title')) . '" aria-label="' . h(t('as_title')) . '"><i class="bi bi-chevron-down"></i></button><div class="dropdown-menu dropdown-menu-end p-3 nuAdvMenu" id="nuAdvPanel" aria-labelledby="nuAdvButton"></div>' : ''; ?>
			<?php // optional extra search columns: a box inside the search field, sent with the search (changing it searches again)
			$sx = $L['search_extra'] ?? null;
			$extraBox = $sx ? '<label class="input-group-text nuSearchExtra" title="' . h((string)$sx['label'])
				. '"><input class="form-check-input mt-0 js-autosubmit" type="checkbox" name="' . h((string)$sx['param']) . '" value="1"'
				. (self::searchExtraOn($L) ? ' checked' : '') . ' aria-label="' . h((string)$sx['label']) . '"><i class="bi ' . h((string)($sx['icon'] ?? 'bi-code-slash')) . ' ms-2" aria-hidden="true"></i><span class="d-none d-sm-inline ms-1">' . h((string)$sx['short']) . '</span></label>' : ''; ?>
			<div class="col-md-6"><?= nu_list_search($keep['q'], (string)($L['search_ph'] ?? ''), $def['filters']['shown'] ? 'nuLvFilters' : '', $filtered, $hasQuery ? nu_url($route, $rp + ($keep[$vp] !== null ? [$vp => $view['id']] : [])) : null, $extraBox . $advBtn) ?></div>
			<?php if ($def['filters']['shown']): $n = count($def['filters']['shown']); $colCls = $n === 1 ? 'col-12' : ($n === 2 ? 'col-sm-6' : 'col-sm-6 col-lg-4'); ?>
			<?php // a view with open filters shows them from 768 px on (phones: folded, the funnel opens them); a filter that is set keeps them open
			$openMin = $def['open'] ? max(768, (int)($L['open_min'] ?? 768)) : (int)($L['open_min'] ?? 0);
			if ($nf) $openMin = 0;   // ?nf=1: opened from another page with its filter set (record info links) – filters folded, the funnel opens them
			// a filter that is set keeps them open – on phones (< 768 px) they stay folded, the chips below show what is set (nuapp.js .nuLvPhFold) ?>
			<div class="<?= $n > 3 ? 'col-12' : 'col-md' ?> collapse nuLvFlt-<?= h((string)$L['key']) ?><?= $filtered && !$nf ? ' show nuLvPhFold' : '' ?>"
				id="nuLvFilters"<?= $openMin > 0 ? ' data-nu-open-min="' . $openMin . '"' : '' ?>><div class="row g-2">
				<?php foreach ($def['filters']['shown'] as $k): $f = $L['filters'][$k];
					$input = in_array($f['type'], ['text', 'datefrom', 'dateto'], true);
					$all = (string)($f['all'] ?? ($input ? '' : '*'));
					$cur = array_key_exists($k, $_GET) ? (string)$_GET[$k] : (string)($def['filters']['values'][$k] ?? $all); ?>
					<div class="<?= $n > 3 ? 'col-sm-6 col-lg-3' : $colCls ?>">
						<label class="form-label small mb-1" for="lvf_<?= h($k) ?>"><?= h($f['label']) ?></label>
						<?php if ($input): ?>
							<input class="form-control" type="<?= $f['type'] === 'text' ? 'text' : 'date' ?>" id="lvf_<?= h($k) ?>" name="<?= h($k) ?>" value="<?= h($cur) ?>">
						<?php else: ?>
						<select class="form-select js-autosubmit<?= !empty($f['tom']) ? ' nuListTomSelect' : '' ?>" id="lvf_<?= h($k) ?>" name="<?= h($k) ?>">
							<option value="<?= h($all) ?>"><?= h((string)($f['all_label'] ?? t('all'))) ?></option>
							<?php foreach (self::filterOptions($L, $k) as $v => [$lab, $sub]): ?>
								<option value="<?= h((string)$v) ?>"<?= $cur === (string)$v ? ' selected' : '' ?><?= $sub !== '' ? ' data-sub="' . h($sub) . '"' : '' ?>><?= h($lab) ?></option>
							<?php endforeach; ?>
						</select>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div></div>
			<?php endif; ?>
		</div>
		<?php // active filters as chips (review D7): also the view's own defaults ("Status: Active") – visible while the filter panel is folded
		$chips = self::chips($def, $L, $rp, $keepSort, $route, $advCols, $adv);
		if ($chips !== ''): ?><div class="d-flex flex-wrap gap-1 mt-2 nuLvChips" id="nuLvChips"><?= $chips ?></div><?php endif; ?>
	</form>
	<?php if ($advCols): ?><div id="nuAdvData" hidden
		data-adv="<?= h((string)json_encode(NuAdvSearch::clientFor('list:' . $L['key'], $advCols, $adv, ['noMatch' => true, 'search' => 'q', 'csrf' => nu_csrf_token()]), JSON_UNESCAPED_UNICODE)) ?>"></div><?php endif; ?>
	<?= $opt['above_rows'] ?? '' ?>
	<?php if ($grid): ?>
		<div class="p-3"><?php if (!$rows): ?><?= $emptyHtml ?><?php else: ?>
			<div class="row g-3 nuLvGrid"<?= $keep['q'] !== '' ? ' data-nu-highlight="' . h($keep['q']) . '"' : '' ?>><?php foreach ($rows as $r): ?><?= ($L['grid'])($r, ($L['link'])($r)) ?><?php endforeach; ?></div><?php endif; ?></div>
	<?php else: ?>
	<div class="table-responsive nuLvTableWrap">
		<?php // column widths by dragging a title (window.nuColResize in nuapp.js): kept for this browser tab per list and view ?>
		<table class="table table-hover align-middle mb-0 nu-table<?= !empty($L['table_class']) ? ' ' . h($L['table_class']) : '' ?>" data-nu-sticky-head
			data-nu-resize="<?= h($route . ':' . (string)$view['id']) ?>">
			<thead><tr>
				<?php foreach ($def['columns'] as $c): $cd = $cols[$c['key']]; $cls = trim($wCls[$c['width']] . $aCls($c['align'], $cd));
					$rz = $cd['label'] !== '' ? ' data-nu-col="' . h((string)$c['key']) . '"' : '';   // titleless columns (buttons) keep their width
					if (!empty($cd['sort'])): ?>
					<?= nu_sort_th($cd['label'], $c['key'], $sort, $dir, $route, $rp + $keep, $cls, $rz) ?>
				<?php else: ?>
					<th scope="col"<?= $cls !== '' ? ' class="' . h($cls) . '"' : '' ?><?= $rz ?>><?= $cd['label'] !== '' ? h($cd['label']) : '<span class="visually-hidden">' . h(t('actions')) . '</span>' ?></th>
				<?php endif; endforeach; ?>
			</tr></thead>
			<tbody<?= $keep['q'] !== '' ? ' data-nu-highlight="' . h($keep['q']) . '"' : '' ?>>
			<?php if (!$rows): ?>
				<tr class="nuLvEmptyRow"><td colspan="<?= count($def['columns']) ?>" class="p-0"><?= $emptyHtml ?></td></tr>
			<?php endif; ?>
			<?php foreach ($rows as $r): $href = ($L['link'])($r); ?>
				<tr<?= $href !== '' ? ' class="nu-row-link" data-href="' . h($href) . '"' : '' ?>>
					<?php foreach ($def['columns'] as $c): $cd = $cols[$c['key']]; $cls = trim(($cd['class'] ?? '') . $wCls[$c['width']] . $aCls($c['align'], $cd) . (!empty($cd['main']) ? ' nuMainCol' : '')); ?>
						<td<?= $cls !== '' ? ' class="' . h($cls) . '"' : '' ?>><?= !empty($cd['main']) && $href !== '' ? '<a class="fw-semibold text-decoration-none" href="' . h($href) . '">' . self::cellHtml($cd, $r) . '</a>' : self::cellHtml($cd, $r) ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<div class="nuLvCards"<?= $keep['q'] !== '' ? ' data-nu-highlight="' . h($keep['q']) . '"' : '' ?>>
		<?php if (!$rows): ?><?= $emptyHtml ?><?php endif; ?>
		<?php foreach ($rows as $r): $href = ($L['link'])($r); $card = $def['card']; $tag = $href !== '' ? 'a' : 'div';
			// a card that is a link must not hold links: a nested <a> ends the card early and its value lands below it
			$cell = static fn(string $k) => $href !== '' ? self::unlink(self::cellHtml($cols[$k], $r)) : self::cellHtml($cols[$k], $r); ?>
			<<?= $tag ?> class="nuLvCard"<?= $href !== '' ? ' href="' . h($href) . '"' : '' ?>>
				<?php // list keys card_count (a column shown as "(n)" after the title) and card_join (lines as one row, no labels)
					$cnt = (string)($L['card_count'] ?? ''); $cnt = isset($cols[$cnt]) ? $cnt : ''; $join = !empty($L['card_join']);
					$cntHtml = '';
					if ($cnt !== '') { $n = trim(strip_tags(self::cellHtml($cols[$cnt], $r))); $cntHtml = ' <span class="nuLvCardCount' . ($n === '0' ? ' nuLvCardCount0' : '') . '" title="' . h($cols[$cnt]['label']) . '">(' . h($n) . ')</span>'; } ?>
				<span class="nuLvCardHead"><span class="nuLvCardTitle"><?= $cell($card['title']) ?><?= $cntHtml ?></span>
					<?php if ($card['badge'] !== ''): ?><span class="nuLvCardBadge"><?= $cell($card['badge']) ?></span><?php endif; ?></span>
				<?php $parts = [];
				foreach ($card['lines'] as $k): if ($k === $cnt) continue; $html = $cell($k); if (trim(strip_tags($html)) === '' && !str_contains($html, '<i')) continue;
					if ($join) { $parts[] = '<span class="nuLvCardVal">' . $html . '</span>'; continue; } ?>
					<span class="nuLvCardLine"><?php if ($cols[$k]['label'] !== ''): ?><span class="nuLvCardLabel"><?= h($cols[$k]['label']) ?></span><?php endif; ?><span class="nuLvCardVal"><?= $html ?></span></span>
				<?php endforeach; ?>
				<?php if ($parts): ?><span class="nuLvCardLine nuLvCardJoin"><?= implode('<span class="nuLvCardDot" aria-hidden="true">·</span>', $parts) ?></span><?php endif; ?>
			</<?= $tag ?>>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<?php nu_list_footer($total, $pg, $per, $route, $rp + $keepSort, 'card-footer', 'pg', '', true); ?>
</div>
<?= self::editorData($L, $views, $view) ?>
		<?php
		return (string)ob_get_clean();
	}

	/** The chips of the filters that are set (also the view's own defaults) and of the advanced search conditions – each a link to the list without it. */
	private static function chips(array $def, array $L, array $rp, array $keepSort, string $route, array $advCols, array $adv): string
	{
		$chips = '';
		foreach ($def['filters']['shown'] as $k) {
			$f = $L['filters'][$k];
			$input = in_array($f['type'], ['text', 'datefrom', 'dateto'], true);
			$all = (string)($f['all'] ?? ($input ? '' : '*'));
			$cur = array_key_exists($k, $_GET) ? (string)$_GET[$k] : (string)($def['filters']['values'][$k] ?? $all);
			if ($cur === $all || $cur === '') continue;
			$lab = $cur;
			if (!$input) { $o = self::filterOptions($L, $k); $lab = isset($o[$cur]) ? (string)$o[$cur][0] : $cur; }
			$off = array_replace($rp + $keepSort, [$k => $all]);
			unset($off['pg']);
			$chips .= '<a class="badge rounded-pill text-bg-light border text-decoration-none fw-normal nuLvChip" data-flt="' . h($k) . '" href="'
				. h(nu_url($route, $off)) . '" title="' . h(t('lv_filter_remove')) . '">'
				. h((string)$f['label']) . ': <strong>' . h($lab) . '</strong> <i class="bi bi-x" aria-hidden="true"></i><span class="visually-hidden"> ' . h(t('lv_filter_remove')) . '</span></a>';
		}
		foreach (NuAdvSearch::chips($advCols, $adv) as [$chipText, $rest]) {   // advanced search conditions: ✕ removes one
			$off = array_replace($rp + $keepSort, ['adv' => $rest !== '' ? $rest : null]);
			unset($off['pg']);
			$chips .= '<a class="badge rounded-pill text-bg-light border text-decoration-none fw-normal nuLvChip nuAdvChip" href="' . h(nu_url($route, $off)) . '" title="' . h(t('as_remove')) . '">'
				. h($chipText) . ' <i class="bi bi-x" aria-hidden="true"></i><span class="visually-hidden"> ' . h(t('as_remove')) . '</span></a>';
		}
		if (($_GET['adv'] ?? '') !== '') $chips .= NuAdvSearch::droppedNote(NuListDefs::advColumns($L), NuAdvSearch::parse($_GET['adv']));
		return $chips;
	}

	/**
	 * $opt['more']: buttons that sit in the title bar from 576 px on and – with Print – in a ⋮ menu right of the Add button on
	 * phones. Each entry: ['icon' => 'bi-…', 'label' => …, 'href' => …, 'title' => …, 'blank' => bool, 'id' => …].
	 */
	private static function more(array $items, string $printUrl, string $xlsxUrl = ''): string
	{
		if (!$items) return '';
		$btns = $menu = '';
		foreach ($items as $i) {
			$blank = !empty($i['blank']) ? ' target="_blank" rel="noopener"' : '';
			$title = (string)($i['title'] ?? '') !== '' ? ' title="' . h((string)$i['title']) . '"' : '';
			$id = (string)($i['id'] ?? '') !== '' ? ' id="' . h((string)$i['id']) . '"' : '';
			if ((string)($i['modal'] ?? '') !== '') $blank = ' data-bs-toggle="modal" data-bs-target="#' . h((string)$i['modal']) . '"';   // opens a dialog of the page
			$btns .= '<a class="btn btn-outline-secondary d-none d-sm-inline-block"' . $id . ' href="' . h((string)$i['href']) . '"' . $blank . $title
				. '><i class="bi ' . h((string)$i['icon']) . ' me-1"></i>' . h((string)$i['label']) . '</a>';
			$menu .= '<li><a class="dropdown-item" href="' . h((string)$i['href']) . '"' . $blank . '><i class="bi ' . h((string)$i['icon']) . ' me-2"></i>' . h((string)$i['label']) . '</a></li>';
		}
		if ($printUrl !== '') $menu .= '<li><hr class="dropdown-divider"></li><li><h6 class="dropdown-header">' . h(t('exp_menu')) . '</h6></li>' . NuListExport::menuItems($printUrl, $xlsxUrl);
		return '<div class="dropdown d-sm-none nuMoreMenu"><button class="btn btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="nuMoreBtn"'
			. ' title="' . h(t('more_actions')) . '" aria-label="' . h(t('more_actions')) . '"><i class="bi bi-three-dots-vertical"></i></button>'
			. '<ul class="dropdown-menu dropdown-menu-end shadow-sm">' . $menu . '</ul></div>' . $btns;
	}

	/**
	 * Sort ▾ of the title bar: every column that can be sorted – the view's own columns first, then the ones it does not show
	 * (users: Created, Changed, Last sign-in) – and the direction. A date column starts with the newest; the phones' cards have
	 * no column titles to click, so this is their only way to sort.
	 */
	private static function sortMenu(array $L, array $def, string $sort, string $dir, array $keep): string
	{
		$cols = $L['columns'];
		$ok = static fn($k) => !empty($cols[$k]['sort']) && (string)($cols[$k]['label'] ?? '') !== '';
		$shown = array_values(array_filter(array_column($def['columns'], 'key'), $ok));
		$other = array_values(array_filter(array_keys($cols), static fn($k) => $ok($k) && !in_array($k, $shown, true)));
		if (count($shown) + count($other) < 2) return '';
		$types = array_column(NuListDefs::advColumns($L), 'type', 'index');
		$first = static fn($k) => ($types[$k] ?? '') === 'date' ? 'desc' : 'asc';
		$base = array_diff_key($keep, ['sort' => 1, 'dir' => 1]);
		$item = static function (string $k) use ($L, $cols, $sort, $dir, $first, $base): string {
			$on = $k === $sort;
			$d = $on ? $dir : $first($k);
			$icon = $on ? ($dir === 'desc' ? 'bi-sort-down' : 'bi-sort-up') : '';
			return '<li><a class="dropdown-item d-flex align-items-center nuLvSortItem' . ($on ? ' active' : '') . '" data-sort="' . h($k) . '"'
				. ($on ? ' aria-current="true"' : '') . ' href="' . h(self::url($L, ['sort' => $k, 'dir' => $d] + $base)) . '">'
				. '<span class="me-auto">' . h((string)$cols[$k]['label']) . '</span>'
				. ($icon !== '' ? '<i class="bi ' . $icon . ' ms-2" aria-hidden="true"></i>' : '') . '</a></li>';
		};
		$items = '';
		foreach (['asc' => ['bi-sort-up', 'lv_sort_asc'], 'desc' => ['bi-sort-down', 'lv_sort_desc']] as $d => [$ic, $tx]) {
			$items .= '<li><a class="dropdown-item nuLvSortDir' . ($d === $dir ? ' active' : '') . '" data-dir="' . $d . '" href="'
				. h(self::url($L, ['sort' => $sort, 'dir' => $d] + $base)) . '"><i class="bi ' . $ic . ' me-2" aria-hidden="true"></i>' . h(t($tx)) . '</a></li>';
		}
		$items .= '<li><hr class="dropdown-divider"></li>';
		foreach ($shown as $k) $items .= $item($k);
		if ($other) {
			$items .= '<li><hr class="dropdown-divider"></li><li><h6 class="dropdown-header">' . h(t('lv_sort_hidden')) . '</h6></li>';
			foreach ($other as $k) $items .= $item($k);
		}
		$cur = (string)($cols[$sort]['label'] ?? '');
		$tip = t('lv_sort') . ($cur !== '' ? ': ' . $cur . ' ' . ($dir === 'desc' ? '↓' : '↑') : '');
		return '<div class="dropdown nuPhKeep"><button class="btn btn-outline-secondary nuToolBtn dropdown-toggle nuLvSortBtn" type="button" data-bs-toggle="dropdown"'
			. ' aria-expanded="false" title="' . h($tip) . '" aria-label="' . h($tip) . '"><i class="bi ' . ($dir === 'desc' ? 'bi-sort-down' : 'bi-sort-up') . '"></i>'
			. '<span class="d-none d-lg-inline ms-1">' . h(t('lv_sort')) . '</span></button>'
			. '<ul class="dropdown-menu dropdown-menu-end shadow-sm nuLvSortMenu">' . $items . '</ul></div>';
	}

	/** The "View" menu in the title bar. */
	private static function menu(array $L, array $views, array $view, array $keep): string
	{
		$vp = self::viewParam($L);
		$myDef = self::myDefault($L['key']);
		$listDef = self::listDefault($L['key']);
		$manage = self::canManage();
		$groups = ['builtin' => t('lv_group_builtin'), 'shared' => t('lv_group_shared'), 'mine' => t('lv_group_mine'), 'others' => t('lv_group_others')];
		$keepNoView = array_diff_key($keep, [$vp => 1, 'sort' => 1, 'dir' => 1]);
		$items = '';
		foreach ($groups as $g => $title) {
			$in = array_filter($views, static fn($v) => $v['group'] === $g);
			if (!$in) continue;
			$items .= '<li><h6 class="dropdown-header">' . h($title) . '</h6></li>';
			foreach ($in as $v) {
				$icons = ($v['id'] === $myDef ? '<i class="bi bi-star-fill text-warning ms-2" title="' . h(t('lv_my_default')) . '"></i>' : '')
					. ($v['id'] === $listDef ? '<i class="bi bi-pin-angle-fill text-primary ms-2" title="' . h(t('lv_list_default')) . '"></i>' : '')
					. ($v['scope'] === 'shared' && $v['levels'] ? '<i class="bi bi-people ms-2 text-body-secondary" title="' . h(t('lv_limited')) . '"></i>' : '');
				$items .= '<li><a class="dropdown-item d-flex align-items-center' . ($v['id'] === $view['id'] ? ' active' : '') . '" href="' . h(self::url($L, [$vp => $v['id']] + $keepNoView)) . '">'
					. '<span class="me-auto">' . h($v['name']) . '</span>' . $icons . '</a></li>';
			}
		}
		$post = static function (string $action, string $label, string $icon, array $extra = []) use ($L, $view, $keep, $vp): string {
			$f = '<li><form method="post" action="' . h(nu_url('listview')) . '">' . nu_csrf_field()
				. '<input type="hidden" name="action" value="' . h($action) . '"><input type="hidden" name="list" value="' . h($L['key']) . '">'
				. '<input type="hidden" name="id" value="' . h($view['id']) . '"><input type="hidden" name="back" value="' . h(self::url($L, array_diff_key($keep, [$vp => 1]) + [$vp => $view['id']])) . '">';
			foreach ($extra as $k => $v) $f .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
			return $f . '<button class="dropdown-item" type="submit"><i class="bi ' . $icon . ' me-2"></i>' . h($label) . '</button></form></li>';
		};
		$items .= '<li><hr class="dropdown-divider"></li>';
		if ($view['editable']) $items .= '<li><button class="dropdown-item" type="button" data-lv-edit="edit"><i class="bi bi-pencil me-2"></i>' . h(t('lv_edit')) . '</button></li>';
		$items .= '<li><button class="dropdown-item" type="button" data-lv-edit="new"><i class="bi bi-plus-lg me-2"></i>' . h(t('lv_new')) . '</button></li>';
		if ($view['id'] !== $myDef) $items .= $post('my_default', t('lv_set_my_default'), 'bi-star');
		elseif ($myDef !== '') $items .= $post('my_default', t('lv_clear_my_default'), 'bi-star-half', ['clear' => '1']);
		if ($manage) {
			if ($view['id'] !== $listDef && $view['group'] !== 'mine' && $view['group'] !== 'others') $items .= $post('list_default', t('lv_set_list_default'), 'bi-pin-angle');
			if ($view['group'] === 'mine' || $view['group'] === 'others') $items .= $post('share', t('lv_share'), 'bi-share');
			$items .= '<li><hr class="dropdown-divider"></li>'
				. '<li><a class="dropdown-item" href="' . h(nu_url('listview', ['action' => 'export', 'list' => $L['key']])) . '"><i class="bi bi-download me-2"></i>' . h(t('lv_export')) . '</a></li>'
				. '<li><button class="dropdown-item" type="button" data-lv-import="1"><i class="bi bi-upload me-2"></i>' . h(t('lv_import')) . '</button></li>';
		}
		return '<div class="dropdown"><button class="btn btn-outline-secondary nuToolBtn dropdown-toggle nuLvMenuBtn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="'
			. h(t('lv_view')) . '">'
			. '<i class="bi bi-layout-three-columns me-1"></i><span class="nuLvMenuName">' . h($view['name']) . '</span></button>'
			. '<ul class="dropdown-menu dropdown-menu-end shadow-sm nuLvMenu">' . $items . '</ul></div>';
	}

	/** Catalogue, current view and texts for the editor (assets/js/nulistview.js). */
	private static function editorData(array $L, array $views, array $view): string
	{
		$cols = [];
		foreach ($L['columns'] as $k => $c) $cols[] = ['key' => $k, 'label' => $c['label'] !== '' ? $c['label'] : t('actions'), 'locked' => !empty($c['locked']), 'sort' => !empty($c['sort'])];
		$filters = [];
		foreach ($L['filters'] as $k => $f) {
			$input = in_array($f['type'], ['text', 'datefrom', 'dateto'], true);
			$o = $input ? [] : [['v' => (string)($f['all'] ?? '*'), 'l' => (string)($f['all_label'] ?? t('all'))]];
			if (!$input) foreach (array_slice(self::filterOptions($L, $k), 0, 200, true) as $v => [$lab]) $o[] = ['v' => (string)$v, 'l' => $lab];
			$filters[] = ['key' => $k, 'label' => $f['label'], 'options' => $o, 'input' => $input ? ($f['type'] === 'text' ? 'text' : 'date') : ''];
		}
		$levels = self::canManage() ? array_map(static fn($a) => ['id' => (string)$a['zzzzsys_access_id'], 'code' => (string)$a['sal_code']],
			array_values(NuAcl::levels())) : [];
		$texts = [];
		foreach (['lv_edit_title', 'lv_new_title', 'lv_tab_columns', 'lv_tab_phone', 'lv_tab_filters', 'lv_tab_general', 'lv_name', 'lv_visible', 'lv_width', 'lv_align',
			'lv_width_auto', 'lv_width_narrow', 'lv_width_wide', 'lv_align_auto', 'lv_align_start', 'lv_align_center', 'lv_align_end', 'lv_card_title', 'lv_card_badge',
			'lv_card_lines', 'lv_none', 'lv_filter_shown', 'lv_filter_default', 'lv_filters_open', 'lv_sort', 'lv_sort_asc', 'lv_sort_desc', 'lv_per', 'lv_scope',
			'lv_scope_user', 'lv_scope_shared', 'lv_levels', 'lv_levels_all', 'lv_save', 'lv_save_new', 'lv_delete', 'lv_delete_confirm', 'cancel', 'lv_up', 'lv_down', 'actions',
			'lv_import_title', 'lv_import_hint', 'lv_import_go', 'lv_card_preview', 'lv_locked', 'lv_copy_of', 'lv_err_name', 'lv_display', 'lv_display_table',
				'lv_display_grid', 'lv_phone_layout', 'lv_phone_cards', 'lv_phone_table'] as $k) $texts[$k] = t($k);
		$data = ['list' => $L['key'], 'route' => $L['route'], 'columns' => $cols, 'filters' => $filters, 'per' => self::PER, 'levels' => $levels, 'grid' => isset($L['grid']),
			'manage' => self::canManage(),
				'view' => ['id' => $view['id'], 'name' => $view['name'], 'scope' => $view['scope'], 'levels' => $view['levels'], 'editable' => $view['editable'], 'def' => $view['def']],
			'texts' => $texts, 'post' => nu_url('listview')];
		return '<div id="nuLvData" hidden data-lv="' . h(json_encode($data, JSON_UNESCAPED_UNICODE)) . '">' . nu_csrf_field() . '</div>';
	}
}
