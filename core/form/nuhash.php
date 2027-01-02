<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * nuBuilder "hash cookies": #RECORD_ID#, #USER_ID#, #field_id#, #property# … replaced in SQL, PHP and HTML.
 * Unknown hashes stay untouched (nuBuilder behaviour; browse SQL often tests LOCATE('#', '#x#')).
 *
 * Unlike nuBuilder, values are escaped for the context they are inserted into, so a field value
 * cannot break out of a quoted SQL or PHP string.
 */
final class NuHash
{
	/** Fields of the edit form this page was opened from (NuProps::caller) – the lowest source of a form's hash, as nuBuilder Forte. */
	public static array $caller = [];

	/**
	 * nuBuilder Forte's request state in nuHash(): its browser sends the breadcrumb (nuFORM.getCurrent()) with every request and
	 * nuHash() holds its keys as text (arrays as ''); a page hook gets a new breadcrumb's defaults, a procedure the open page's. Below the
	 * fields and properties, above hash cookies. Set by pages/nuform.php (list state) and pages/nuformapi.php (the browser's crumb).
	 */
	public static array $state = [];
	public const STATE_DEFAULTS = ['title' => '', 'call_type' => '', 'column_widths' => '0', 'forms' => '', 'iframe' => '0', 'lookup_id' => '',
		'object_id' => '1', 'page_number' => '0', 'password' => '', 'rows' => '-1', 'row_height' => '25', 'search' => '', 'nosearch_columns' => '',
		'sort' => '-1', 'sort_direction' => 'desc', 'subforms' => '0', 'tab_start' => '', 'username' => '', 'refreshed' => '-1', 'hash' => '',
		'ID' => '', 'SUBFORM_ID' => '1', 'CODE' => '', 'nuDelete' => '0', 'nuFORMdata' => null];

	/** A breadcrumb from the browser as nuBuilder Forte puts it into the hash: text and numbers as text, anything else ''. */
	public static function cleanState(mixed $in): array
	{
		$out = [];
		if (!is_array($in)) return $out;
		foreach ($in as $k => $v) {
			if (!is_string($k) || $k === '' || strlen($k) > 64 || !preg_match('/^[A-Za-z_][\w]*$/', $k)) continue;
			$out[$k] = is_string($v) || is_int($v) || is_float($v) ? (string)$v : '';
			if (count($out) >= 200) break;
		}
		return $out;
	}

	public const SQL  = 'sql';
	public const PHP  = 'php';
	public const HTML = 'html';
	public const RAW  = 'raw';

	/** User / session part of the hash. */
	public static function base(): array
	{
		static $base = null;
		return $base ??= self::baseOf(NuAuth::user(), NuUserFields::mine());
	}

	/** The hash without a form as another user would have it (preview of the data access). */
	public static function plainFor(string $userId): array
	{
		static $keep = [];
		if (isset($keep[$userId])) return $keep[$userId];
		$r = NuAuth::userRow($userId) ?? [];
		$name = trim(trim((string)($r['sus_first_name'] ?? '')) . ' ' . trim((string)($r['sus_last_name'] ?? '')));
		$u = ['id' => $userId, 'globeadmin' => false, 'login' => (string)($r['sus_login_name'] ?? ''), 'display' => $name !== '' ? $name : (string)($r['sus_name'] ?? ''),
			'email' => (string)($r['sus_email'] ?? ''), 'access_id' => (string)($r['sus_zzzzsys_access_id'] ?? '')];
		$h = ['SESSION_ID' => '', 'DEV_MODE' => '0'] + self::baseOf($u, NuUserFields::values($userId)) + self::now()
			+ ['FORM_ID' => '', 'FORM_CODE' => '', 'RECORD_ID' => '', 'NEW_RECORD' => '0', 'TABLE_ID' => self::tableId()];
		return $keep[$userId] = $h + self::lowerAliases('', '', $h);
	}

	/** User part for a user. @param array<string, mixed> $u as NuAuth::user() @param array<string, string> $own custom user fields */
	private static function baseOf(array $u, array $own): array
	{
		$h = [
			'USER_ID' => $u['id'], 'LOGIN_NAME' => $u['login'], 'USER_LOGIN' => $u['login'], 'USER_NAME' => $u['display'], 'USER_EMAIL' => $u['email'],
			'SESSION_ID' => self::sessionId(),
			'GLOBAL_ACCESS' => $u['globeadmin'] ? '1' : '0', 'ACCESS_LEVEL_ID' => $u['access_id'],
			'USER_GROUP_ID' => $u['access_id'],   // nuBuilder's name of the access level id (nuGetUserAccess)
			'ACCESS_LEVEL_CODE' => '', 'ACCESS_LEVEL_GROUP' => '', 'USER_LANGUAGE' => nu_lang_to_db(nu_lang()),
			'USER_CODE' => '', 'USER_DEPARTMENT' => '', 'USER_TEAM' => '', 'USER_POSITION' => '',
			'USER_ADDITIONAL1' => '', 'USER_ADDITIONAL2' => '', 'USER_FIRST_NAME' => '', 'USER_LAST_NAME' => '',
			// nuBuilder: home form, language as stored (German, English …), developer mode (globeadmin + $nuConfigDevMode), permission items
			'HOME_ID' => $u['globeadmin'] ? 'nuhome' : '', 'LANGUAGE' => nu_lang_to_db(nu_lang()),
			'DEV_MODE' => self::devMode() ? '1' : '0', 'USER_PERMISSIONS' => '',
			// main + active additional access levels, quoted for IN (…); '' (matches nothing) for the globeadmin
			'ACCESS_LEVEL_IDS' => self::idList($u['globeadmin'] ? [] : NuUserAccess::levels($u)),
			'USER_A11Y' => false,                 // nuBuilder Forte: the user's accessibility features switch
		];
		$db = nu_db();
		if (!$u['globeadmin']) {
			$row = NuAuth::userRow((string)$u['id']) ?? [];
			foreach (['CODE' => 'sus_code', 'DEPARTMENT' => 'sus_department', 'TEAM' => 'sus_team', 'POSITION' => 'sus_position',
					  'ADDITIONAL1' => 'sus_additional1', 'ADDITIONAL2' => 'sus_additional2', 'FIRST_NAME' => 'sus_first_name', 'LAST_NAME' => 'sus_last_name'] as $k => $col) {
				$h['USER_' . $k] = (string)($row[$col] ?? '');
			}
			$h['USER_A11Y'] = (string)($row['sus_accessibility_features'] ?? '') === '1';
			$acc = NuAcl::level((string)$u['access_id']);
			$h['ACCESS_LEVEL_CODE']  = (string)($acc['sal_code'] ?? '');
			$h['ACCESS_LEVEL_GROUP'] = (string)($acc['sal_group'] ?? '');
			$h['HOME_ID']            = (string)($acc['sal_zzzzsys_form_id'] ?? '');
			if (trim((string)($row['sus_language'] ?? '')) !== '') $h['LANGUAGE'] = (string)$row['sus_language'];
			$h['USER_PERMISSIONS']   = implode(', ', self::permissions((string)$u['id']));
			if (array_key_exists('sus_name', $row)) $h['USER_NAME'] = (string)$row['sus_name'];   // nuBuilder: sus_name, not first + last name
		}
		// custom user fields: #USER_<CODE># – empty for the globeadmin (no user record)
		foreach ($own + array_map(static fn() => '', NuUserFields::all()) as $code => $val) {
			$k = 'USER_' . strtoupper((string)$code);
			if (!isset($h[$k])) $h[$k] = (string)$val;
		}
		return $h;
	}

	/** Variables offered by the code editor's "#" menu, grouped and described in the reader's language. */
	public const CATALOG = [
		'user'    => ['USER_ID', 'LOGIN_NAME', 'USER_NAME', 'USER_EMAIL', 'USER_CODE', 'USER_FIRST_NAME', 'USER_LAST_NAME', 'USER_POSITION', 'USER_DEPARTMENT',
			'USER_TEAM', 'USER_ADDITIONAL1', 'USER_ADDITIONAL2', 'USER_LANGUAGE', 'LANGUAGE', 'USER_PERMISSIONS', 'ACCESS_LEVEL_ID', 'ACCESS_LEVEL_IDS', 'USER_GROUP_ID', 'ACCESS_LEVEL_CODE',
			'ACCESS_LEVEL_GROUP', 'GLOBAL_ACCESS', 'HOME_ID', 'DEV_MODE', 'SESSION_ID'],
		'form'    => ['FORM_ID', 'FORM_CODE', 'FORM_GROUP', 'RECORD_ID', 'NEW_RECORD', 'PREVIOUS_RECORD_ID', 'TABLE_ID', 'ADV_SEARCH'],
		'context' => ['ID', 'CODE', 'SUBFORM_ID', 'OBJECT_ID', 'ROW', 'PROCEDURE_CODE'],
		'date'    => ['nu_date', 'nu_date_time', 'nu_time', 'nu_year', 'nu_month', 'nu_day', 'nu_hour', 'nu_minute'],
	];

	public static function catalog(): array
	{
		$groups = [];
		foreach (self::CATALOG as $g => $names) {
			$items = [];
			foreach ($names as $n) $items[] = [$n, t('hv_' . strtolower($n))];
			if ($g === 'user') foreach (NuUserFields::all() as $code => $f) $items[] = ['USER_' . strtoupper((string)$code), t('hv_user_field', NuUserFields::label($f))];
			$groups[] = ['title' => t('hv_group_' . $g), 'items' => $items];
		}
		return ['title' => t('hv_title'), 'search' => t('hv_search'), 'empty' => t('hv_empty'), 'fields' => t('hv_group_fields'),
			'globals' => t('hv_group_globals'), 'hint' => t('hv_hint'), 'groups' => $groups];
	}

	/** nuBuilder's developer mode: globeadmin and $nuConfigDevMode = true. */
	public static function devMode(): bool
	{
		$u = NuAuth::user();
		return $u && $u['globeadmin'] && empty($u['demo']) && !empty(nu_cfg('nuConfigDevMode'));
	}

	/** Active permission items of a user (nuBuilder: zzzzsys_user_permission → zzzzsys_permission_item.pme_ident). */
	public static function permissions(string $userId): array
	{
		$db = nu_db();
		if (!$db->tableExists('zzzzsys_user_permission') || !$db->tableExists('zzzzsys_permission_item')) return [];
		try {
			// once per request (the hash, the start page conditions, field access and the notification senders each asked)
			return NuMemo::get('perm:' . $userId, ['zzzzsys_user_permission', 'zzzzsys_permission_item'], static fn(): array =>
				array_map('strval', array_column($db->all("SELECT pme_ident FROM zzzzsys_user_permission
				LEFT JOIN zzzzsys_permission_item ON zzzzsys_permission_item_id = upe_ident
				WHERE upe_zzzzsys_user_id = ? AND COALESCE(upe_active, '0') = '1' AND pme_ident IS NOT NULL ORDER BY pme_ident", [$userId]), 'pme_ident')));
		} catch (Throwable) {
			return [];
		}
	}

	/** nuBuilder's date / time variables (#nu_date# …), server time zone, taken fresh for every hash. */
	public static function now(): array
	{
		$d = new DateTimeImmutable();
		return ['nu_date_time' => $d->format('Y-m-d H:i:s'), 'nu_date' => $d->format('Y-m-d'), 'nu_time' => $d->format('H:i:s'),
			'nu_year' => $d->format('Y'), 'nu_month' => $d->format('m'), 'nu_day' => $d->format('d'), 'nu_hour' => $d->format('H'), 'nu_minute' => $d->format('i')];
	}

	/** Hash variables that hold a ready list of quoted ids for SQL "IN (…)" – inserted as they are into SQL while they have that form. */
	public const SQL_LISTS = ['ACCESS_LEVEL_IDS'];
	private const ID_LIST = "/^'[A-Za-z0-9_.-]*'(,'[A-Za-z0-9_.-]+')*$/";

	/** 'id1','id2' – ids with other characters are left out; no id = '' (IN ('') matches nothing). */
	public static function idList(array $ids): string
	{
		$ids = array_values(array_filter(array_map('strval', $ids), static fn($x) => $x !== '' && preg_match('/^[A-Za-z0-9_.-]+$/', $x)));
		return $ids ? "'" . implode("','", $ids) . "'" : "''";
	}

	// ----------------------------------------------------------------- bound hash variables
	/**
	 * nuBuilder Forte's $nuDevSelectQueryRunParameterised (core/nudatabase.php nuRunQueryString): hash variables become bound parameters
	 * instead of text. Forte does it for the SQL of select objects and access conditions; nuBuilder Next also for the browse SQL and its
	 * columns. Stricter than Forte: only names of the hash (#NAME# of \w characters), only outside string literals (inside one – '%#X#%' –
	 * the value is put in as text, escaped), a literal that is exactly '#NAME#' becomes the parameter itself, and a name that stands
	 * where SQL needs a table (after FROM / JOIN / INTO / UPDATE / TABLE, before or after a ".", #TABLE_ID#) or a list (SQL_LISTS) is
	 * put in as text. Unknown names stay as they are.
	 */
	public static ?bool $bindTest = null;                   // dev/tests/run.php
	public static function bindOn(): bool
	{
		return self::$bindTest ?? !empty(nu_cfg('nuDevSelectQueryRunParameterised'));
	}

	/** @var list<string> values of the markers __nuhp_<n>__ of this request (NuDB::run binds them) */
	public static array $bound = [];
	public const MARK = '__nuhp_';

	/** SQL with the hash variables: bound parameters (markers) while bindOn(), else text as replace(…, SQL). */
	public static function sql(?string $s, array $hash): string
	{
		$s = (string)$s;
		if (!self::bindOn() || !str_contains($s, '#')) return self::replace($s, $hash, self::SQL);
		$val = static function (string $k) use ($hash): ?string {
			if (!array_key_exists($k, $hash) || !is_string($k)) return null;
			$v = $hash[$k];
			return is_array($v) || is_object($v) ? (string)json_encode($v, JSON_UNESCAPED_UNICODE) : (string)$v;
		};
		$mark = static function (string $v): string { self::$bound[] = $v; return self::MARK . (count(self::$bound) - 1) . '__'; };
		$out = '';
		$n = strlen($s);
		for ($i = 0; $i < $n; ) {
			$c = $s[$i];
			if ($c === "'" || $c === '"') {                     // a string literal
				$j = $i + 1;
				while ($j < $n) { if ($s[$j] === '\\') { $j += 2; continue; } if ($s[$j] === $c) { if ($j + 1 < $n && $s[$j + 1] === $c) { $j += 2; continue; } break; } $j++; }
				$lit = substr($s, $i, $j - $i + 1);
				if (preg_match('/^' . preg_quote($c, '/') . '#(\w+)#' . preg_quote($c, '/') . '$/', $lit, $m) && ($v = $val($m[1])) !== null && !in_array($m[1], self::SQL_LISTS, true)) $out .= $mark($v);
				else $out .= self::replace($lit, $hash, self::SQL);
				$i = $j + 1;
				continue;
			}
			if ($c === '`' || $c === '[') {                     // an identifier: as text
				$end = $c === '`' ? '`' : ']';
				$j = strpos($s, $end, $i + 1);
				$j = $j === false ? $n - 1 : $j;
				$out .= self::replace(substr($s, $i, $j - $i + 1), $hash, self::SQL);
				$i = $j + 1;
				continue;
			}
			if ($c === '-' && ($s[$i + 1] ?? '') === '-') { $j = strpos($s, "\n", $i); $j = $j === false ? $n : $j; $out .= substr($s, $i, $j - $i); $i = $j; continue; }
			if ($c === '/' && ($s[$i + 1] ?? '') === '*') { $j = strpos($s, '*/', $i + 2); $j = $j === false ? $n : $j + 2; $out .= substr($s, $i, $j - $i); $i = $j; continue; }
			if ($c === '#' && preg_match('/\G#(\w+)#/', $s, $m, 0, $i) && ($v = $val($m[1])) !== null) {
				$len = strlen($m[0]);
				$before = rtrim(substr($out, -40));
				$after = $s[$i + $len] ?? '';
				$asText = $m[1] === 'TABLE_ID' || in_array($m[1], self::SQL_LISTS, true) || $after === '.' || str_ends_with($before, '.')
					|| preg_match('/\b(FROM|JOIN|INTO|UPDATE|TABLE)$/i', $before);
				$out .= $asText ? self::replace($m[0], $hash, self::SQL) : $mark($v);
				$i += $len;
				continue;
			}
			$out .= $c;
			$i++;
		}
		return $out;
	}

	/** Values of the markers in $sql, for cache keys (the same SQL with other bound values is another query). */
	public static function boundKey(string $sql): string
	{
		if (!str_contains($sql, self::MARK)) return '';
		preg_match_all('/' . self::MARK . '(\d+)__/', $sql, $m);
		return md5(json_encode(array_map(static fn($k) => self::$bound[(int)$k] ?? null, $m[1])));
	}

	/**
	 * The markers of $sql as parameters (NuDB::run): positional – each "?" outside literals and comments takes the next of $params, each
	 * marker its value; named ($params with keys) – markers become :nuhp<n>. @return array{0: string, 1: array}
	 */
	public static function resolveMarks(string $sql, array $params): array
	{
		if (!str_contains($sql, self::MARK)) return [$sql, $params];
		if ($params && !array_is_list($params)) {
			$sql = (string)preg_replace_callback('/' . self::MARK . '(\d+)__/', static function ($m) use (&$params) { $params['nuhp' . $m[1]] = self::$bound[(int)$m[1]] ?? ''; return ':nuhp' . $m[1]; }, $sql);
			return [$sql, $params];
		}
		$out = '';
		$new = [];
		$k = 0;
		$n = strlen($sql);
		$ml = strlen(self::MARK);
		for ($i = 0; $i < $n; ) {
			$c = $sql[$i];
			if ($c === "'" || $c === '"' || $c === '`') {
				$j = $i + 1;
				while ($j < $n) { if ($sql[$j] === '\\' && $c !== '`') { $j += 2; continue; } if ($sql[$j] === $c) { if ($j + 1 < $n && $sql[$j + 1] === $c) { $j += 2; continue; } break; } $j++; }
				$out .= substr($sql, $i, $j - $i + 1);
				$i = $j + 1;
				continue;
			}
			if ($c === '-' && ($sql[$i + 1] ?? '') === '-') { $j = strpos($sql, "\n", $i); $j = $j === false ? $n : $j; $out .= substr($sql, $i, $j - $i); $i = $j; continue; }
			if ($c === '/' && ($sql[$i + 1] ?? '') === '*') { $j = strpos($sql, '*/', $i + 2); $j = $j === false ? $n : $j + 2; $out .= substr($sql, $i, $j - $i); $i = $j; continue; }
			if ($c === '?') { $new[] = $params[$k++] ?? null; $out .= '?'; $i++; continue; }
			if ($c === '_' && substr($sql, $i, $ml) === self::MARK && preg_match('/\G' . self::MARK . '(\d+)__/', $sql, $m, 0, $i)) {
				$new[] = self::$bound[(int)$m[1]] ?? '';
				$out .= '?';
				$i += strlen($m[0]);
				continue;
			}
			$out .= $c;
			$i++;
		}
		return [$out, $new];
	}

	/** Replaces #key# for every key in $hash. */
	public static function replace(?string $s, array $hash, string $context = self::RAW): string
	{
		$s = (string)$s;
		if ($s === '' || !str_contains($s, '#')) return $s;

		$map = [];
		foreach ($hash as $k => $v) {
			if (!is_string($k) || $k === '') continue;
			if (is_array($v) || is_object($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
			$v = (string)$v;
			$map['#' . $k . '#'] = $context === self::SQL && in_array($k, self::SQL_LISTS, true) && preg_match(self::ID_LIST, $v) ? $v : self::escape($v, $context);
		}
		return strtr($s, $map);
	}

	/**
	 * Hash variables in PHP code (procedures, form events, nuProcedure()): each value is put in by where it stands, so a value
	 * can never become code. Inside '…' / "…" strings as before (escaped); heredocs also get their line ends escaped, nowdocs
	 * lose them (a line end could end the nowdoc); inside `…` shell arguments are quoted; comments get no line ends and no "?>"
	 * / "*\/"; in plain code a whole number stays a number, anything else becomes a quoted string; next to a name or $variable
	 * only letters, digits and _ are kept.
	 */
	public static function php(?string $code, array $hash): string
	{
		$code = (string)$code;
		if ($code === '' || !str_contains($code, '#')) return $code;
		$map = [];
		$vals = [];
		foreach ($hash as $k => $v) {
			if (!is_string($k) || $k === '' || !str_contains($code, '#' . $k . '#')) continue;
			if (is_array($v) || is_object($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
			$mark = '__nuHV' . count($vals) . 'x' . bin2hex(random_bytes(4)) . '__';
			$map['#' . $k . '#'] = $mark;
			$vals[$mark] = (string)$v;
		}
		if (!$vals) return $code;
		$code = strtr($code, $map);
		$open = !preg_match('/^\s*<\?php/', $code);           // a leading <?php is part of the code
		$tokens = token_get_all(($open ? '<?php ' : '') . $code);
		if ($open) array_shift($tokens);
		$re = '/__nuHV\d+x[0-9a-f]{8}__/';
		$out = '';
		$in = '';                                             // '"' string, '`' shell, 'h' heredoc, 'n' nowdoc
		foreach ($tokens as $t) {
			$id = is_array($t) ? $t[0] : null;
			$txt = is_array($t) ? $t[1] : $t;
			if ($id === T_START_HEREDOC) $in = str_contains($txt, "'") ? 'n' : 'h';
			elseif ($id === T_END_HEREDOC) $in = '';
			elseif ($txt === '"' || $txt === '`') $in = $in === $txt ? '' : ($in === '' ? $txt : $in);
			if (!str_contains($txt, '__nuHV')) { $out .= $txt; continue; }
			$out .= preg_replace_callback($re, static function (array $m) use ($vals, $id, $txt, $in): string {
				$v = $vals[$m[0]] ?? '';
				if ($id === T_COMMENT || $id === T_DOC_COMMENT) return str_replace(["\r", "\n", '?>', '*/'], [' ', ' ', '? >', '* /'], $v);
				if ($id === T_INLINE_HTML) return str_replace('<?', '< ?', $v);
				if ($id === T_CONSTANT_ENCAPSED_STRING) return self::escape($v, self::PHP);
				if ($id === T_ENCAPSED_AND_WHITESPACE || $in !== '' && $id !== T_VARIABLE && $id !== T_STRING_VARNAME) {
					return match ($in) {
						'`'     => escapeshellarg($v),
						'h'     => str_replace(["\n", "\r"], ['\n', '\r'], self::escape($v, self::PHP)),
						'n'     => str_replace(["\r", "\n"], ' ', self::escape($v, self::PHP)),
						default => self::escape($v, self::PHP),
					};
				}
				if ($txt === $m[0]) {                             // the whole token: a value in plain code
					if (preg_match('/^-?\d{1,18}(\.\d{1,18})?$/', $v)) return $v[0] === '-' ? '(' . $v . ')' : $v;
					return var_export($v, true);
				}
				return preg_match('/^\w*$/', $v) ? $v : '';       // part of a name / $variable
			}, $txt);
		}
		return $out;
	}

	public static function escape(string $v, string $context): string
	{
		return match ($context) {
			self::SQL  => nu_db()->escapeString($v),           // also with MySQL's NO_BACKSLASH_ESCAPES
			self::PHP  => str_replace(['\\', "'", '"', '$'], ['\\\\', "\\'", '\\"', '\\$'], $v),
			self::HTML => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
			default    => $v,
		};
	}

	/**
	 * Hash of a form. Order (first wins): system variables → field values of the record → form properties (nuSetProperty)
	 * → global hash cookies (nuSetProperty(…, true)). A field or property can never replace #USER_ID#, #RECORD_ID# …
	 * $extra: context variables of the request (#ID#, #CODE# in lookups, #SUBFORM_ID#), treated as system variables.
	 */
	public static function forForm(NuFormMeta $meta, string $recordId, array $values = [], array $props = [], array $extra = []): array
	{
		return self::build($meta, $recordId, $values, $props, $extra)[0];
	}

	/** Hash without a form (procedure test run): user, session, date variables, $extra system variables, then $props. */
	public static function plain(array $props = [], array $extra = []): array
	{
		$h = self::base() + self::now() + $extra + ['FORM_ID' => '', 'FORM_CODE' => '', 'RECORD_ID' => '', 'NEW_RECORD' => '0', 'TABLE_ID' => self::tableId()];
		foreach ($props + NuHashCookies::all() as $k => $v) if (is_string($k) && $k !== '' && !array_key_exists($k, $h)) $h[$k] = $v;
		return $h + self::lowerAliases($h['FORM_ID'], $h['RECORD_ID'], $h);
	}

	/** Every hash variable with its source (system, user, record, property, global) – for the hash viewer. */
	public static function explain(NuFormMeta $meta, string $recordId, array $values = [], array $props = []): array
	{
		[$h, $src] = self::build($meta, $recordId, $values, $props, []);
		$out = [];
		foreach ($h as $k => $v) $out[] = ['name' => (string)$k, 'value' => is_scalar($v) || $v === null ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE), 'source' => $src[$k]];
		return $out;
	}

	private static function build(NuFormMeta $meta, string $recordId, array $values, array $props, array $extra): array
	{
		$src = [];
		$h = [];
		foreach (self::base() as $k => $v) { $h[$k] = $v; $src[$k] = str_starts_with($k, 'USER_')
			|| in_array($k, ['LOGIN_NAME', 'ACCESS_LEVEL_ID', 'ACCESS_LEVEL_IDS', 'ACCESS_LEVEL_CODE', 'ACCESS_LEVEL_GROUP', 'GLOBAL_ACCESS', 'HOME_ID', 'LANGUAGE'], true) ? 'user' : 'system'; }
		$sys = [
			'FORM_ID' => $meta->id, 'FORM_CODE' => (string)$meta->form['sfo_code'], 'FORM_GROUP' => (string)($meta->form['sfo_group'] ?? ''),
			'RECORD_ID' => $recordId, 'NEW_RECORD' => $recordId === '-1' ? '1' : '0',
			'TABLE_ID' => self::tableId(), 'PREVIOUS_RECORD_ID' => $recordId,
		] + self::now() + $extra;
		foreach ($sys as $k => $v) { $h[$k] = $v; $src[$k] = 'system'; }
		// fields of the record as nuBuilder Forte puts them into nuHash(): text, NULL as ''
		$values = array_map(static fn($v) => $v === null ? '' : (is_bool($v) ? ($v ? '1' : '') : (is_scalar($v) ? (string)$v : $v)), $values);
		foreach (['record' => $values, 'property' => $props, 'state' => self::$state + self::STATE_DEFAULTS, 'global' => NuHashCookies::all(), 'caller' => self::$caller] as $from => $list) {
			foreach ($list as $k => $v) {
				if (!is_string($k) || $k === '' || array_key_exists($k, $h)) continue;
				$h[$k] = $v;
				$src[$k] = $from;
			}
		}
		// nuBuilder's lower-case names: nuBuilder copies the request fields form_id / record_id (and, in hidden procedures,
		// hash_record_id) into the hash – here the same values as #FORM_ID# / #RECORD_ID#. A field, property or hash cookie of that
		// name comes first, as in nuBuilder (the edit form's values overwrite them there).
		foreach (self::lowerAliases($h['FORM_ID'], $h['RECORD_ID'], $h) as $k => $v) if (!array_key_exists($k, $h)) { $h[$k] = $v; $src[$k] = 'system'; }
		return [$h, $src];
	}

	/**
	 * @param array<string, mixed> $h
	 * @return array<string, string> #form_id#, #record_id#, #hash_record_id# and – as the form properties nuBuilder Forte's browser sends
	 *   with every request – #user_id#, #session_id#, #redirect_form_id#
	 */
	private static function lowerAliases(mixed $formId, mixed $recordId, array $h = []): array
	{
		return ['form_id' => (string)$formId, 'record_id' => (string)$recordId, 'hash_record_id' => (string)$recordId,
			'user_id' => (string)($h['USER_ID'] ?? ''), 'session_id' => (string)($h['SESSION_ID'] ?? ''), 'redirect_form_id' => (string)$formId,
			'form_code' => (string)($h['FORM_CODE'] ?? '')];
	}

	/** Names a property may not take (system and user variables). */
	public static function isSystem(string $name): bool
	{
		return array_key_exists($name, self::base()) || array_key_exists($name, self::now())
			|| in_array($name, ['FORM_ID', 'FORM_CODE', 'FORM_GROUP', 'RECORD_ID', 'NEW_RECORD', 'TABLE_ID', 'PREVIOUS_RECORD_ID', 'ID', 'CODE', 'SUBFORM_ID', 'PROCEDURE_CODE', 'OBJECT_ID'], true);
	}

	/**
	 * #SESSION_ID#: nuBuilder's session id when logged in through nuBuilder, otherwise a random id of this nuBuilder Next session
	 * (never the PHP session id – hash values end up in SQL and HTML).
	 */
	public static function sessionId(): string
	{
		return NuHashCookies::nuBuilderSession() ?? ($_SESSION[NuSess::HASH_SESSION] ??= 'nx' . bin2hex(random_bytes(10)));
	}

	/** Unique temp table name for #TABLE_ID# within this request. */
	public static function tableId(): string
	{
		static $id = null;
		return $id ??= '___nu1' . substr(md5(session_id() . uniqid('', true)), 0, 15);
	}
}
