<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * External PHP programs (?p=externalapps, the globeadmin; off by default): programs written for nuBuilder Forte that read Forte's
 * sign-in – the session value nubuilder_session_data (NuSess::FORTE_DATA) and the row of zzzzsys_session it names – run unchanged for users signed in to
 * nuBuilder Next. For the listed folders / files nuBuilder Next keeps a PHP session of its own making in Forte's format:
 *   cookie    the program's session name (PHPSESSID), one per listed path – Forte and other folders never get it
 *   session   SESSION_ID, DB_NAME, USER_ID … – never a password
 *   row       zzzzsys_session.sss_access as Forte writes it (nuAllowedActivities()), marked with MARK / UID / GA in front
 * sync() runs with every signed-in request (NuAuth::user): it makes the session, renews it, follows Act as user and changed settings.
 * It ends with signing out, End session, or life() seconds after the last activity in nuBuilder Next.
 */
final class NuExternalApps
{
	public const KEY = 'external_apps';
	public const MARK = 'nunext_ext';      // sss_access.nunext_ext = key of the nuBuilder Next session (NuSessions::key)
	private const UID = 'nunext_ext_user';
	private const GA = 'nunext_ext_ga';
	public const MAX_PATHS = 20;
	public const MAX_HOURS = 24;
	private const ROUNDS = 3;              // sent to a program this often …
	private const ROUND_SECONDS = 10;      // … in so many seconds: it does not accept the sign-in
	private const RENEW = 300;             // seconds between two looks at the program's session

	// ---------------------------------------------------------------- settings

	/** @return array{on: bool, paths: list<string>, name: string, hours: int} */
	public static function settings(): array
	{
		return self::clean(nu_setting_json(self::KEY));
	}

	public static function clean(array $s): array
	{
		[$paths] = self::parse(implode("\n", array_filter((array)($s['paths'] ?? []), 'is_string')));
		$name = (string)($s['name'] ?? '');
		return ['on' => !empty($s['on']), 'paths' => $paths, 'name' => self::validName($name) ? $name : 'PHPSESSID',
			'hours' => max(0, min(self::MAX_HOURS, (int)($s['hours'] ?? 8)))];
	}

	public static function save(array $s, string $by): array
	{
		$s = self::clean($s);
		nu_setting_json_save(self::KEY, $s, $by);
		return $s;
	}

	/** A session name PHP accepts, and not nuBuilder Next's own. */
	public static function validName(string $n): bool
	{
		return preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $n) === 1 && strtolower($n) !== 'nunext' && $n !== 'nu_adminer';
	}

	/**
	 * One folder (/tools/shop/) or PHP file (/shop.php) per line, as in the browser's address; a pasted address loses its host.
	 * Refused: the whole website and every folder nuBuilder Next itself lies in – the cookie would reach nuBuilder Forte and everything else.
	 * @return array{0: list<string>, 1: array<string, string>} the paths, and the refused lines => error key
	 */
	public static function parse(string $text): array
	{
		$ok = $bad = [];
		foreach (preg_split('/\R/', $text) ?: [] as $line) {
			$line = trim($line);
			if ($line === '') continue;
			$p = preg_replace('~^https?://[^/]+~i', '', $line) ?? '';
			$p = '/' . ltrim((string)preg_replace('~[?#].*$~', '', $p), '/');
			if (!preg_match('~^(/[A-Za-z0-9_.%\~-]+)*/?$~', $p) || preg_match('~/\.{1,2}(/|$)~', $p)) { $bad[$line] = 'xapp_err_path'; continue; }
			if (!preg_match('~\.php$~i', $p)) $p = rtrim($p, '/') . '/';
			if ($p === '/' || str_starts_with(NuSecurity::cookiePath(), $p)) { $bad[$line] = 'xapp_err_wide'; continue; }
			if (!in_array($p, $ok, true)) $ok[] = $p;
		}
		foreach (array_slice($ok, self::MAX_PATHS) as $p) $bad[$p] = 'xapp_err_path';
		return [array_slice($ok, 0, self::MAX_PATHS), $bad];
	}

	/** The listed path an address of this website belongs to, or null (settings off, not listed). */
	public static function covers(string $url): ?string
	{
		if (!str_starts_with($url, '/') || str_starts_with($url, '//') || strlen($url) > 2000
			|| preg_match('/[\x00-\x20\x7f\\\\]/', $url) || NuInstall::needed()) return null;   // no database before the installation
		$s = self::settings();
		if (!$s['on']) return null;
		$path = (string)preg_replace('~[?#].*$~', '', $url);
		if (str_contains($path, '//') || preg_match('~(^|/)(\.|%2e){1,2}(/|$)~i', $path)) return null;
		foreach ($s['paths'] as $p) {
			if ($path === $p || str_starts_with($path, str_ends_with($p, '/') ? $p : $p . '/')) return $p;
		}
		return null;
	}

	/** Is the path there on this server? true / false, null = cannot tell (no document root). For the hint next to a typed path. */
	public static function found(string $path): ?bool
	{
		$root = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
		if ($root === '' || !@is_dir($root)) return null;
		return @file_exists($root . rawurldecode($path));
	}

	/** Seconds the programs stay signed in after the last activity in nuBuilder Next – never shorter than nuBuilder Next's own timeout. */
	public static function life(bool $globeadmin): int
	{
		return max(nu_session_timeout($globeadmin), self::settings()['hours'] * 3600);
	}

	// ---------------------------------------------------------------- the session of the signed-in user

	/** Called with every signed-in request (NuAuth::user): the programs' session exists and belongs to this user – or to nobody. */
	public static function sync(array $user): void
	{
		$have = $_SESSION[NuSess::EXTERNAL] ?? null;
		$s = self::settings();
		if (!is_array($have) && !$s['on']) return;
		if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_ACTIVE || headers_sent()) return;
		// view-only Act as user must stay view-only: a program could not know, so it gets no sign-in
		$want = $s['on'] && $s['paths'] && empty($user['demo']) && empty($user['change_password']) && !NuImpersonate::readOnly();
		try {
			if (!$want) {
				if (is_array($have)) self::end();
				return;
			}
			$sig = hash('sha256', json_encode([$s['paths'], $s['name']]));
			if (is_array($have) && ($have['uid'] !== (string)$user['id'] || $have['sig'] !== $sig)) {   // another user, changed settings
				self::end();
				$have = null;
			}
			// sent here by a program that found no sign-in, or about to go there: look at its session now
			$now = isset($_GET['redirect']) || ($_GET['p'] ?? '') === 'login';
			if (is_array($have) && $have['key'] === NuSessions::key() && !$now && time() - (int)$have['at'] < self::RENEW) return;
			self::renew($user, $s, $sig, is_array($have) ? $have : null, $now);
		} catch (Throwable $e) {
			error_log('nuBuilder Next external programs: ' . $e->getMessage());   // never in the way of nuBuilder Next itself
		}
	}

	private static function renew(array $user, array $s, string $sig, ?array $have, bool $cookie): void
	{
		NuVendor::ensureTable();
		$row = (string)($have['row'] ?? '');
		if ($row === '') $row = 'nx' . substr(bin2hex(random_bytes(12)), 0, 23);   // varchar(25)
		$data = self::sessionData($user, $row);
		$old = (string)($have['php'] ?? '');
		// in strict mode PHP gives a new id when the old session is gone (its clean-up): the cookie is sent again then
		$id = self::inSession($s['name'], $old, static function () use ($data): void {
			$_SESSION[NuSess::FORTE_DATA] = $data + (array)($_SESSION[NuSess::FORTE_DATA] ?? []);
		});
		$access = self::access($user);
		$db = nu_db();
		$set = ['sss_access' => $access, 'sss_time' => self::lastActivity()];
		if ($have === null || !$db->value('SELECT COUNT(*) FROM zzzzsys_session WHERE zzzzsys_session_id = ?', [$row])) {
			$db->insert('zzzzsys_session', ['zzzzsys_session_id' => $row] + $set);
		} else {
			$db->update('zzzzsys_session', $set, 'zzzzsys_session_id', $row);
		}
		if ($cookie || $id !== $old) self::cookies($s['name'], $s['paths'], $id);
		$_SESSION[NuSess::EXTERNAL] = ['row' => $row, 'php' => $id, 'key' => NuSessions::key(), 'uid' => (string)$user['id'], 'ga' => !empty($user['globeadmin']),
			'sig' => $sig, 'name' => $s['name'], 'paths' => $s['paths'], 'at' => time(), 'sent' => (array)($have['sent'] ?? [])];
		if (random_int(1, 10) === 1) self::purge();
	}

	/**
	 * Before the browser is sent to a program: false when this user gets no sign-in there (view-only Act as user, password change due), or
	 * when the program sent the browser straight back – it does not accept the sign-in, and the two would go on for ever.
	 */
	public static function maySend(string $url): bool
	{
		$e = $_SESSION[NuSess::EXTERNAL] ?? null;
		if (!is_array($e)) return false;
		$sent = array_filter((array)($e['sent'] ?? []), static fn($t) => time() - (int)$t < self::ROUND_SECONDS);
		if (count($sent) >= self::ROUNDS) {
			nu_flash('warning', t('xapp_refused', (string)self::covers($url)));
			$_SESSION[NuSess::EXTERNAL]['sent'] = [];
			return false;
		}
		$_SESSION[NuSess::EXTERNAL]['sent'] = [...array_values($sent), time()];
		return true;
	}

	private static function lastActivity(): int
	{
		return (int)($_SESSION[NuSess::AUTH]['last'] ?? time());
	}

	/** What Forte keeps in its session and programs read – no password, no database user, no DB_TYPE (Forte's own code adds what is missing). */
	private static function sessionData(array $user, string $row): array
	{
		$ga = !empty($user['globeadmin']);
		return ['SESSION_ID' => $row, 'SESSION_TIMESTAMP' => time(), 'DB_NAME' => (string)nu_cfg('nuConfigDBName'), 'USER_ID' => (string)$user['id'],
			'USER_LOGIN' => (string)$user['login'], 'USER_DISPLAY_NAME' => (string)$user['display'], 'USER_EMAIL' => (string)$user['email'],
			'isGlobeadmin' => $ga, 'IS_DEMO' => false, 'language' => nu_lang()];
	}

	/** sss_access: what nuBuilder Forte writes for the user, with nuBuilder Next's marks in front (purge() reads only the start). */
	private static function access(array $user): string
	{
		require_once NU_ROOT . '/core/form/nuphp_api.php';
		return (string)json_encode([self::MARK => NuSessions::key(), self::UID => (string)$user['id'], self::GA => empty($user['globeadmin']) ? '0' : '1']
			+ (array)nuAllowedActivities(), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
	}

	/** Sign-out, another user, switched off: row, PHP session and cookies go. */
	public static function end(): void
	{
		$e = $_SESSION[NuSess::EXTERNAL] ?? null;
		if (!is_array($e)) return;
		unset($_SESSION[NuSess::EXTERNAL]);
		try {
			if (nu_db()->tableExists('zzzzsys_session')) nu_db()->delete('zzzzsys_session', 'zzzzsys_session_id', (string)$e['row']);
			if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) return;
			self::inSession((string)$e['name'], (string)$e['php'], static function (): void { $_SESSION = []; session_destroy(); });
			self::cookies((string)$e['name'], (array)$e['paths'], '');
		} catch (Throwable $ig) { nu_ignored($ig, 'the row or its lifetime ends the sign-in of the programs'); }
	}

	/** nuBuilder Next's own session timed out: the programs go on until life() is over – what to carry into the empty session, or null. */
	public static function carry(): ?array
	{
		$e = $_SESSION[NuSess::EXTERNAL] ?? null;
		if (!is_array($e)) return null;
		if (time() - self::lastActivity() < self::life(!empty($e['ga']))) return $e;
		self::end();
		return null;
	}

	/** End session (Logged-in users) of the nuBuilder Next session $key. */
	public static function forget(string $key): void
	{
		if ($key === '') return;
		try {
			if (nu_db()->tableExists('zzzzsys_session')) nu_db()->run('DELETE FROM zzzzsys_session WHERE sss_access LIKE ?', ['{"' . self::MARK . '":"' . $key . '"%']);
		} catch (Throwable $ig) { nu_ignored($ig); }
	}

	public static function isExternalRow(string $access): bool
	{
		return str_starts_with($access, '{"' . self::MARK . '":');
	}

	/** Our rows: id, user, globeadmin?, last activity. */
	private static function rows(): array
	{
		if (!nu_db()->tableExists('zzzzsys_session')) return [];
		$out = [];
		foreach (nu_db()->all('SELECT zzzzsys_session_id AS id, sss_time AS t, SUBSTRING(sss_access, 1, 400) AS a FROM zzzzsys_session WHERE sss_access LIKE ?',
			['{"' . self::MARK . '":"%']) as $r) {
			$uid = preg_match('/"' . self::UID . '":"((?:[^"\\\\]|\\\\.)*)"/', (string)$r['a'], $m) ? (string)json_decode('"' . $m[1] . '"') : '';
			$out[] = ['id' => (string)$r['id'], 'uid' => $uid, 'ga' => str_contains((string)$r['a'], '"' . self::GA . '":"1"'), 'time' => (int)$r['t']];
		}
		return $out;
	}

	public static function count(): int
	{
		return count(self::rows());
	}

	/** Signs every user out of the programs (they are signed in again with their next page of nuBuilder Next while the setting is on). */
	public static function endAll(): int
	{
		$n = 0;
		foreach (self::rows() as $r) $n += nu_db()->delete('zzzzsys_session', 'zzzzsys_session_id', $r['id']);
		return $n;
	}

	/** Rows whose time is over, and those of users who were deleted or have expired. */
	public static function purge(): void
	{
		try {
			$on = self::settings()['on'];
			foreach (self::rows() as $r) {
				$gone = !$on || $r['time'] < time() - self::life($r['ga']);
				if (!$gone && !$r['ga']) {
					$u = NuAuth::userRow($r['uid']);
					$gone = !$u || nu_is_expired($u['sus_expires_on']);
				}
				if ($gone) nu_db()->delete('zzzzsys_session', 'zzzzsys_session_id', $r['id']);
			}
		} catch (Throwable $ig) { nu_ignored($ig); }
	}

	/** Keeps the row's last activity (NuSessions::touch). */
	public static function touch(): void
	{
		$e = $_SESSION[NuSess::EXTERNAL] ?? null;
		if (!is_array($e)) return;
		try {
			nu_db()->run('UPDATE zzzzsys_session SET sss_time = ? WHERE zzzzsys_session_id = ?', [defined('NU_PASSIVE') ? self::lastActivity() : time(), (string)$e['row']]);
		} catch (Throwable $ig) { nu_ignored($ig); }
	}

	// ---------------------------------------------------------------- PHP

	private static function cookies(string $name, array $paths, string $id): void
	{
		foreach ($paths as $p) {
			setcookie($name, $id, ['expires' => $id === '' ? 1 : 0, 'path' => (string)$p, 'secure' => nu_https(), 'httponly' => true, 'samesite' => 'Lax']);
		}
	}

	/** Runs $fn in the PHP session $name / $id ('' = a new one) and comes back to nuBuilder Next's own. Returns the id used. */
	private static function inSession(string $name, string $id, callable $fn): string
	{
		$ownName = session_name();
		$ownId = session_id();
		$ownData = $_SESSION;
		session_write_close();
		$used = '';
		try {
			session_name($name);
			session_id($id);
			$_SESSION = [];
			if (!@session_start(['use_cookies' => false])) throw new RuntimeException('the session of the external programs could not be opened');
			$used = (string)session_id();
			$fn();
			if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
		} finally {
			nu_ini_set('session.use_cookies', '1');            // session_start options persist as ini values
			session_name($ownName);
			session_id($ownId);
			@session_start();
			$_SESSION = $ownData;
		}
		return $used;
	}
}
