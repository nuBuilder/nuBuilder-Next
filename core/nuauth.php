<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Login against zzzzsys_user (sus_login_name / sus_login_password) and the globeadmin from nuconfig.php,
 * with optional second factor (NuTwoFA) and optional shared login with a nuBuilder session on the same domain.
 * Sessions are nuBuilder Next's own (cookie "nunext"); nuBuilder's zzzzsys_session is only read.
 */
final class NuAuth
{
	/** Setting row: the installation id (NuSecurity::installId) of before a move to another database – its sessions stay valid. */
	public const MOVED_FROM = 'moved_from';

	private const PENDING_TTL  = 900;      // seconds to finish the second factor

	private static ?array $user = null;
	private static bool $loaded = false;

	// ----------------------------------------------------------------- password hashing

	/** Returns [bool ok, bool legacy]. Accepts password_hash() hashes and legacy md5. */
	public static function verifyPassword(string $plain, string $stored): array
	{
		$stored = trim($stored);
		if ($stored === '') return [false, false];

		if (preg_match('/^\$(2[aby]|argon2i|argon2id)\$/', $stored)) {
			return [password_verify($plain, $stored), false];
		}
		if (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
			return [hash_equals(strtolower($stored), md5($plain)), true];
		}
		return [false, false];
	}

	/**
	 * nuBuilder's $nuUseMd5PasswordHash: true = passwords are stored as md5 and never converted – nuBuilder then accepts md5
	 * only, so a bcrypt hash written here would lock the user out of nuBuilder. Insecure: the Security check shows it in red.
	 */
	public static function md5Storage(): bool
	{
		$v = nu_cfg('nuUseMd5PasswordHash');
		return $v === true || in_array(strtolower(trim((string)$v)), ['1', 'true', 'yes', 'on'], true);
	}

	public static function hash(string $plain): string
	{
		if (self::md5Storage()) return md5($plain);
		return password_hash($plain, PASSWORD_DEFAULT);
	}

	/** Short fingerprint of the stored hash: a password change elsewhere ends our sessions. */
	public static function fingerprint(string $hash): string
	{
		return substr(hash('sha256', $hash), 0, 16);
	}

	// ----------------------------------------------------------------- login / logout

	/**
	 * @return string|null  null = logged in, '2fa' = second factor needed (see pending()), otherwise a translation key
	 */
	public static function login(string $login, string $password, bool $byHash = false): ?string
	{
		$login = trim($login);
		if ($login === '' || $password === '') return 'login_err_empty';

		// rate limit in the database (failed logins of the last 15 minutes per name, name + address and address – see NuSecurity),
		// so a client without cookies cannot reset it (not in the PHP session)
		if (NuSecurity::loginBlocked($login)) {
			password_hash($password, PASSWORD_DEFAULT);           // same time as a real check
			NuLog::write('login_locked', '', '', ['login' => $login] + ($byHash ? ['via' => 'url'] : []), ['id' => '', 'login' => $login]);
			return 'login_err_locked';
		}

		// database not set up yet (NuDbState): only the globeadmin of nuconfig.php can sign in – he is sent to the set-up
		if (!NuDbState::ready() && !hash_equals((string)nu_cfg('nuConfigDBGlobeadminUsername'), $login)) {
			password_hash($password, PASSWORD_DEFAULT);
			return 'login_not_ready';
		}
		$result = self::attempt($login, $password, $byHash);

		if ($result !== null && $result !== '2fa') {
			if ($result === 'login_err_invalid') usleep(random_int(250_000, 600_000));
			NuLog::write('login_failed', '', '', ['reason' => $result] + ($byHash ? ['via' => 'url'] : []), ['id' => '', 'login' => $login]);
			return self::invalidLoginHook($login) ?? $result;
		}
		return $result === null ? self::startupHook() : $result;
	}

	/**
	 * nuBuilder's global hooks of the login (gap analysis B5): nu_startup after every login (also by link, demo button,
	 * second factor) – a text in its $error ends the new session and is shown instead (nuBuilder: nuDie($error)); the shared login
	 * from nuBuilder does not run it again (nuBuilder did). @return string|null null = logged in, otherwise the message
	 */
	private static function startupHook(): ?string
	{
		if (empty($_SESSION[NuSess::AUTH]['globeadmin']) && !NuSchema::present()) {   // not set up yet: only the globeadmin (B2)
			unset($_SESSION[NuSess::AUTH]);
			self::$user = null;
			self::$loaded = false;
			return t('login_not_ready');
		}
		try {
			$hash = NuHash::base();
		} catch (Throwable) {
			$hash = [];
		}
		NuPhp::reset();
		if (NuProcedure::hook('nu_startup', $hash)) return null;
		$msg = NuPhp::$error !== '' ? NuPhp::$error : (string)(NuPhp::$errors[0]['message'] ?? t('login_err_invalid'));
		$u = self::user();
		NuLog::write('login_refused', '', '', ['hook' => 'nu_startup', 'message' => mb_substr($msg, 0, 300)], $u ? ['id' => (string)$u['id'], 'login' => (string)$u['login']] : null);
		unset($_SESSION[NuSess::AUTH]);
		self::$user = null;
		self::$loaded = false;
		return $msg;
	}

	/** nu_invalid_login after a failed login: #LOGIN_NAME# = the name typed; a text in $error is shown instead of the usual message. */
	private static function invalidLoginHook(string $login): ?string
	{
		NuPhp::reset();
		$ok = NuProcedure::hook('nu_invalid_login', ['LOGIN_NAME' => mb_substr($login, 0, 100), 'USER_ID' => '', 'RECORD_ID' => '', 'FORM_ID' => '']);
		return !$ok && NuPhp::$error !== '' ? NuPhp::$error : null;
	}

	/**
	 * nuBuilder's single-use login token (index.php?u=<login name or user id>&p=<token>, core/nulogintoken.php).
	 * Like nuBuilder no second factor; the token is replaced at once. @return string|null  null = logged in, otherwise a translation key
	 */
	public static function loginToken(string $user, string $token): ?string
	{
		$user = trim($user);
		if ($user === '' || $token === '') return 'login_err_empty';
		$fail = static function (string $reason) use ($user): string {
			if ($reason === 'login_err_invalid') usleep(random_int(250_000, 600_000));
			NuLog::write('login_failed', '', '', ['reason' => $reason, 'via' => 'token'], ['id' => '', 'login' => $user]);
			return self::invalidLoginHook($user) ?? $reason;
		};
		if (!NuLoginToken::enabled()) return $fail('login_err_invalid');
		if (NuSecurity::loginBlocked($user)) {
			NuLog::write('login_locked', '', '', ['login' => $user, 'via' => 'token'], ['id' => '', 'login' => $user]);
			return 'login_err_locked';
		}
		$adminName = (string)nu_cfg('nuConfigDBGlobeadminUsername');
		if ($adminName !== '' && hash_equals($adminName, $user)) return $fail('login_err_invalid');          // never the globeadmin
		$row = NuLoginToken::findUser($user);
		if (!$row || (class_exists('NuApiClient') && NuApiClient::isServiceUser((string)$row['zzzzsys_user_id']))) return $fail('login_err_invalid');
		$state = NuLoginToken::check($row, $token);
		if ($state === 'expired') { NuLoginToken::rotate($row); return $fail('login_err_token_expired'); }
		if ($state !== 'ok') return $fail('login_err_invalid');
		if (nu_is_expired($row['sus_expires_on'])) return $fail('login_err_expired');
		$accessId = (string)$row['sus_zzzzsys_access_id'];
		if ($accessId === '' || !NuAcl::levelExists($accessId)) return $fail('login_err_no_access');
		if (!NuIpAccess::allowsLogin(['id' => (string)$row['zzzzsys_user_id'], 'globeadmin' => false, 'login' => (string)$row['sus_login_name']],
			'token')) return $fail('login_err_ip');   // before the token is used up
		if (!NuLoginToken::rotate($row)) return $fail('login_err_invalid');                                 // used by a second click at the same moment
		self::applyLanguage((string)$row['sus_language'], (string)$row['zzzzsys_user_id'], true);
		$auth = ['id' => (string)$row['zzzzsys_user_id'], 'globeadmin' => false, 'fp' => self::fingerprint((string)$row['sus_login_password']), 'login' => (string)$row['sus_login_name']];
		self::start($auth + ['via' => 'token']);
		NuLog::write('login', '', '', ['via' => 'token'], $auth);
		return self::startupHook();
	}

	/**
	 * Password not accepted for this user: an access level in the SSO setting "SSO only", or nuBuilder Forte's
	 * $nuConfigLogonMode = 'sso' with the login name not in $nuConfigSsoOnlyExcept. Only while single sign-on is ready – a broken set-up
	 * never locks everyone out.
	 */
	public static function ssoOnly(string $userId, string $accessId, string $login): bool
	{
		if (!NuSso::ready()) return false;
		if (NuSso::requiredFor($userId, $accessId)) return true;
		if (strtolower((string)nu_cfg('nuConfigLogonMode')) !== 'sso') return false;
		$except = nu_cfg('nuConfigSsoOnlyExcept');
		$except = is_array($except) ? $except : preg_split('/\s*,\s*/', (string)$except);
		return !in_array(strtolower($login), array_map(static fn($x) => strtolower(trim((string)$x)), (array)$except), true);
	}

	/**
	 * Sign-in through single sign-on (core/nusso.php): the provider has checked the person – no own second factor and no password
	 * policy; expiry, access level and IP access as for every sign-in. Never the globeadmin. @return string|null null = signed in, else a text key
	 */
	public static function loginSso(array $row): ?string
	{
		$id = (string)$row['zzzzsys_user_id'];
		$login = (string)$row['sus_login_name'];
		$fail = static function (string $reason) use ($id, $login): string {
			NuLog::write('login_failed', '', '', ['reason' => $reason, 'via' => 'sso'], ['id' => $id, 'login' => $login]);
			return $reason;
		};
		if (NuSecurity::loginBlocked($login)) return 'login_err_locked';
		$adminName = (string)nu_cfg('nuConfigDBGlobeadminUsername');
		if ($adminName !== '' && hash_equals($adminName, $login)) return $fail('login_err_invalid');
		if (class_exists('NuApiClient') && NuApiClient::isServiceUser($id)) return $fail('login_err_invalid');
		if (nu_is_expired($row['sus_expires_on'])) return $fail('login_err_expired');
		$accessId = (string)$row['sus_zzzzsys_access_id'];
		if ($accessId === '' || !NuAcl::levelExists($accessId)) return $fail('login_err_no_access');
		$auth = ['id' => $id, 'globeadmin' => false, 'fp' => self::fingerprint((string)$row['sus_login_password']), 'login' => $login];
		if (!NuIpAccess::allowsLogin($auth, 'sso')) return $fail('login_err_ip');
		self::applyLanguage((string)$row['sus_language'], $id, true);
		self::start($auth + ['via' => 'sso']);
		NuLog::write('login', '', '', ['via' => 'sso'], $auth);
		return self::startupHook();
	}

	/**
	 * Sign-in with a passkey alone (Security setting passkey_login): NuPasskey::verify() checked the passkey with user
	 * verification (PIN, fingerprint …), so it counts as both factors – no second factor, no password policy, no forced password
	 * change; the same refusals as a password sign-in (locked, expired, API service user, no access level, SSO only, IP access).
	 * The session counts as confirmed (password confirmation for dangerous actions starts now). @return string|null null = signed in
	 */
	public static function loginPasskey(string $userId): ?string
	{
		$fail = static function (string $reason, string $id, string $login): string {
			NuLog::write('login_failed', '', '', ['reason' => $reason, 'via' => 'passkey'], ['id' => $id, 'login' => $login]);
			return $reason;
		};
		$adminName = (string)nu_cfg('nuConfigDBGlobeadminUsername');
		if ($userId === 'globeadmin') {
			if ($adminName === '') return $fail('login_err_invalid', 'globeadmin', '');
			if (NuSecurity::loginBlocked($adminName)) return 'login_err_locked';
			$auth = ['id' => 'globeadmin', 'globeadmin' => true, 'fp' => self::adminFingerprint(), 'login' => $adminName];
			if (!NuIpAccess::allowsLogin($auth, 'passkey')) return $fail('login_err_ip', 'globeadmin', $adminName);
			self::applyLanguage(null, '', true);
		} else {
			if (!NuDbState::ready()) return 'login_not_ready';
			$row = nu_db()->one('SELECT * FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$userId]);
			if (!$row) return $fail('login_err_invalid', $userId, '');
			$login = (string)$row['sus_login_name'];
			if (NuSecurity::loginBlocked($login)) return 'login_err_locked';
			if ($adminName !== '' && hash_equals($adminName, $login)) return $fail('login_err_invalid', $userId, $login);
			if (class_exists('NuApiClient') && NuApiClient::isServiceUser($userId)) return $fail('login_err_invalid', $userId, $login);
			if (nu_is_expired($row['sus_expires_on'])) return $fail('login_err_expired', $userId, $login);
			$accessId = (string)$row['sus_zzzzsys_access_id'];
			if ($accessId === '' || !NuAcl::levelExists($accessId)) return $fail('login_err_no_access', $userId, $login);
			if (!NuDemo::isDemoUser($userId) && self::ssoOnly($userId, $accessId, $login)) return $fail('login_err_sso_only', $userId, $login);
			$auth = ['id' => $userId, 'globeadmin' => false, 'fp' => self::fingerprint((string)$row['sus_login_password']), 'login' => $login];
			if (!NuIpAccess::allowsLogin($auth, 'passkey')) return $fail('login_err_ip', $userId, $login);
			self::applyLanguage((string)$row['sus_language'], $userId, true);
		}
		self::start($auth + ['via' => 'passkey', 'confirmed' => time()]);
		NuLog::write('login', '', '', ['via' => 'passkey'], $auth);
		return self::startupHook();
	}

	/**
	 * Password hash for nuBuilder's auto login (index.php?u=<login>&p=<hash>[&e=<expiry>]): HMAC-SHA256 of the stored password hash
	 * with $nuConfigSecretKey – the stored hash itself never leaves the server, and the link stops working when the password changes.
	 * Since a link can expire (e = Unix time, signed) and all links of a user can be revoked (epoch in sus_json
	 * NUNEXT_AUTOLOGIN_EPOCH, raised by "Revoke links"). Links without e and epoch 0 have the format of older versions.
	 */
	public static function urlHash(string $storedHash, int $expires = 0, int $epoch = 0): string
	{
		$msg = 'nunext-autologin|' . $storedHash . ($expires > 0 || $epoch > 0 ? '|' . $epoch . '|' . $expires : '');
		return hash_hmac('sha256', $msg, (string)nu_cfg('nuConfigSecretKey'));
	}

	/**
	 * Auto-login links work: $nuConfigAutoLogin on AND a secret key of at least 16 characters. Without the key the link's HMAC
	 * would be keyed with "" – anyone who has read the stored password hashes (a dump, an export) could make links.
	 */
	public static function autoLoginReady(): bool
	{
		return (bool)nu_cfg('nuConfigAutoLogin') && strlen(trim((string)nu_cfg('nuConfigSecretKey'))) >= 16;
	}

	/** Auto-login link of a user ($days 0 = no expiry; the epoch of NUNEXT_AUTOLOGIN_EPOCH is part of the hash). */
	public static function autoLoginLink(array $userRow, int $days): string
	{
		$epoch = (int)NuUserJson::get((string)$userRow['zzzzsys_user_id'], 'NUNEXT_AUTOLOGIN_EPOCH');
		$exp = $days > 0 ? time() + $days * 86400 : 0;
		$q = ['u' => (string)$userRow['sus_login_name'], 'p' => self::urlHash((string)$userRow['sus_login_password'], $exp, $epoch)];
		if ($exp > 0) $q['e'] = (string)$exp;
		return nu_base_url() . '/index.php?' . http_build_query($q);
	}

	/** Expiry of the auto-login request being checked (index.php?…&e=), set by pages/nuautologin.php. */
	public static int $urlExpires = 0;

	private const NO_NEXT = ['login', 'logout', 'lang', 'twofa', 'forgot', 'signup', 'reset', 'fa', 'install', 'reauth'];

	/** Relative URL to open after the next login (only index.php?p=… of this installation, not the login pages themselves). */
	public static function setNext(string $url): void
	{
		$url = self::validNext($url);
		if ($url !== null) $_SESSION[NuSess::LOGIN_NEXT] = $url;
	}

	/** index.php?p=<page>… of this installation, or null (no other host, no login / logout page, no auto-login link). */
	public static function validNext(string $url): ?string
	{
		if (NuExternalApps::covers($url) !== null) return $url;   // an external PHP program the globeadmin listed
		if (self::validAppNext($url)) return $url;            // a page of an own app that uses nuexternal.php
		if (strlen($url) > 2000 || !preg_match('~^index\.php\?[^\s\\\\]*$~', $url) || str_contains($url, '//')) return null;
		parse_str((string)substr($url, 10), $q);
		$p = $q['p'] ?? null;
		if (!is_string($p) || $p === '' || in_array($p, self::NO_NEXT, true) || isset($q['u'])) return null;
		return $url;
	}

	/** Folders of nuBuilder Next itself – never the page of an own app (nuexternal.php keeps the same list). */
	private const APP_NEXT_DENY = ['core', 'pages', 'lang', 'assets', 'vendor', 'install', 'docs', 'custom', 'dev', 'apps', 'temp', '_backup', '_update', '_install', '_libsrc'];

	/**
	 * A PHP file of an own app in a sub-folder of nuBuilder Next's folder (tools/x/app.php?…), relative, as nuexternal.php sends it:
	 * letters, digits, - _ . in each folder name, no "..", no "//", not one of nuBuilder Next's own folders.
	 */
	public static function validAppNext(string $url): bool
	{
		if (strlen($url) > 2000 || preg_match('/[\s\\\\]/', $url) || str_contains($url, '//') || str_contains($url, '..')) return false;
		$path = explode('?', $url, 2)[0];
		if (!preg_match('~^[A-Za-z0-9_-][A-Za-z0-9_.-]*(/[A-Za-z0-9_-][A-Za-z0-9_.-]*)+\.php$~', $path)) return false;
		return !in_array(explode('/', $path)[0], self::APP_NEXT_DENY, true);
	}

	/** The page a POST / background request came from (same host, index.php?…), to return there after the login. */
	public static function nextFromReferer(): ?string
	{
		$ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
		$u = $ref !== '' ? parse_url($ref) : false;
		if (!$u || strcasecmp((string)($u['host'] ?? ''), (string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''))) !== 0) return null;
		if (!str_ends_with((string)($u['path'] ?? ''), '/index.php') || ($u['query'] ?? '') === '') return null;
		return self::validNext('index.php?' . $u['query']);
	}

	/** Login page that returns to $next afterwards (the target is in the URL too, so it survives a lost session and works per tab). */
	public static function loginUrl(?string $next): string
	{
		$next = $next !== null ? self::validNext($next) : null;
		return nu_url('login', $next !== null ? ['next' => $next] : []);
	}

	public static function takeNext(): string
	{
		self::user();                                   // the sign-in of external PHP programs is there before the browser goes to one
		$n = (string)($_SESSION[NuSess::LOGIN_NEXT] ?? '');
		unset($_SESSION[NuSess::LOGIN_NEXT]);
		$back = self::takeReturn();
		if ($back !== null) return $back;               // opened from another website with ?redirect: back there
		if ($n !== '' && NuExternalApps::covers($n) !== null && !NuExternalApps::maySend($n)) return nu_url('home');
		return $n !== '' ? $n : nu_url('home');
	}

	/** How long a kept return address waits for the sign-in. */
	private const RETURN_SECONDS = 1800;

	/**
	 * A page opened with ?redirect while not signed in: keep the browser's Referer (the website the link was on) to go back
	 * there after the sign-in. Only a full http(s) address of another website – no user name / password part, no control
	 * characters, not a page of this installation. Browsers often send only the site's address without the page.
	 */
	public static function keepReturn(string $referer): void
	{
		$url = self::validReturn($referer);
		if ($url !== null) $_SESSION[NuSess::LOGIN_RETURN] = [$url, time()];
	}

	public static function validReturn(string $url): ?string
	{
		if ($url === '' || strlen($url) > 2000 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) return null;
		$u = parse_url($url);
		if (!is_array($u) || !in_array(strtolower((string)($u['scheme'] ?? '')), ['http', 'https'], true) || empty($u['host'])) return null;
		if (isset($u['user']) || isset($u['pass'])) return null;
		$own = parse_url(nu_base_url());
		if (is_array($own) && strcasecmp((string)($own['host'] ?? ''), (string)$u['host']) === 0
			&& (int)($own['port'] ?? 0) === (int)($u['port'] ?? 0)
			&& str_starts_with((string)($u['path'] ?? '/'), rtrim((string)($own['path'] ?? '/'), '/') . '/')
			&& (basename((string)($u['path'] ?? '/')) === 'index.php' && dirname((string)$u['path']) === (rtrim((string)($own['path'] ?? '/'), '/') ?: '/')
				|| NuExternalApps::covers((string)($u['path'] ?? '/')) === null)) return null;   // our own page (a listed external program is not)
		return $url;
	}

	private static function takeReturn(): ?string
	{
		$r = $_SESSION[NuSess::LOGIN_RETURN] ?? null;
		unset($_SESSION[NuSess::LOGIN_RETURN]);
		if (!is_array($r) || !is_string($r[0] ?? null) || time() - (int)($r[1] ?? 0) > self::RETURN_SECONDS) return null;
		$url = self::validReturn($r[0]);
		if ($url !== null) NuLog::write('login_return', '', '', ['to' => $url]);
		return $url;
	}

	private static bool $byUrl = false;
	private static bool $byLocal = false;

	/**
	 * Button on the sign-in page of a developer's own computer (NuLocalLogin): signs the globeadmin in without the password – IP access
	 * and the second factor as with it. @return string|null null = signed in, '2fa', else a text key
	 */
	public static function loginLocal(): ?string
	{
		$name = (string)nu_cfg('nuConfigDBGlobeadminUsername');
		if (!NuLocalLogin::ready()) {
			NuLog::write('login_failed', '', '', ['reason' => 'local_login_refused', 'via' => 'localhost'], ['id' => '', 'login' => $name]);
			return 'local_login_refused';
		}
		self::$byUrl = false;
		self::$byLocal = true;
		self::applyLanguage(null, '', true);
		$r = self::gaAfterPassword($name);
		return $r === null ? self::startupHook() : $r;
	}

	private static function gaAfterPassword(string $name): ?string
	{
		return self::afterPassword(['id' => 'globeadmin', 'globeadmin' => true, 'fp' => self::adminFingerprint(), 'login' => $name],
			(bool)nu_cfg('nuConfig2FAAdmin') && !self::safe2faIp('globeadmin'), (string)(nu_cfg('nuConfigGlobeadminEmail') ?: NuMail::settings()['from']));
	}

	private static function attempt(string $login, string $password, bool $byHash = false): ?string
	{
		self::$byUrl = $byHash;
		$adminName = (string)nu_cfg('nuConfigDBGlobeadminUsername');
		$adminPass = (string)nu_cfg('nuConfigDBGlobeadminPassword');

		// nuBuilder's demo globeadmin ($nuConfigIsDemo): read-only demo session as the globeadmin – the real globeadmin wins
		$ga = $byHash ? null : NuDemo::gaDemo();
		if ($ga && hash_equals($ga[0], $login) && hash_equals($ga[1], $password) && !($adminName !== '' && hash_equals($adminName, $login) && hash_equals($adminPass, $password))) {
			self::applyLanguage(null, '', true);
			self::start(['id' => 'globeadmin', 'globeadmin' => true, 'fp' => NuDemo::gaFingerprint(), 'login' => $ga[0], 'via' => 'demo_ga']);
			NuLog::write('login', '', '', ['via' => 'demo globeadmin'], ['id' => 'globeadmin', 'login' => $ga[0]]);
			return null;
		}

		// globeadmin first, exactly like nuBuilder
		if ($adminName !== '' && hash_equals($adminName, $login)) {
			if ($byHash || !hash_equals($adminPass, $password)) return 'login_err_invalid';   // no auto login for the globeadmin
			if (in_array($adminPass, ['nu', 'globeadmin', 'admin', 'password', '1234', '12345678'], true) || strlen($adminPass) < 8) $_SESSION[NuSess::WEAK_ADMIN] = 1;
			NuPwPolicy::onGaLogin($adminPass);                  // password policy: reminders only – the password lives in nuconfig.php
			// language: one picked on the sign-in page, else nuBuilder's default language (Setup → set_language, as nuBuilder does)
			self::applyLanguage(null, '', true);
			return self::gaAfterPassword($adminName);
		}

		$db  = nu_db();
		$row = $db->one('SELECT zzzzsys_user_id, sus_login_name, sus_login_password, sus_expires_on, sus_zzzzsys_access_id, sus_change_password, sus_language, sus_email
			FROM zzzzsys_user WHERE sus_login_name = ?', [$login]);

		if (!$row) {
			password_hash($password, PASSWORD_DEFAULT);   // spend the same time as a real check (no user enumeration)
			return 'login_err_invalid';
		}

		if (class_exists('NuApiClient') && NuApiClient::isServiceUser((string)$row['zzzzsys_user_id'])) {   // API service users never log in
			password_hash($password, PASSWORD_DEFAULT);
			return 'login_err_invalid';
		}
		if ($byHash) {
			$exp = self::$urlExpires;
			$epoch = (int)NuUserJson::get((string)$row['zzzzsys_user_id'], 'NUNEXT_AUTOLOGIN_EPOCH');
			$ok = self::autoLoginReady() && (string)$row['sus_login_password'] !== '' && ($exp === 0 || $exp >= time())
				&& hash_equals(self::urlHash((string)$row['sus_login_password'], $exp, $epoch), strtolower($password));
			$legacy = false;
		} else {
			[$ok, $legacy] = self::verifyPassword($password, (string)$row['sus_login_password']);
		}
		if (!$ok) return 'login_err_invalid';
		if ($legacy && !NuSecurity::get('md5_login') && !self::md5Storage()) return 'login_err_md5';   // md5 storage: md5 is the format     // Admin tools → Security check: md5 refused

		if (nu_is_expired($row['sus_expires_on'])) return 'login_err_expired';
		if (!$byHash && !NuDemo::isDemoUser((string)$row['zzzzsys_user_id'])) NuPwPolicy::onLogin((string)$row['zzzzsys_user_id'], $password,
			(string)$row['sus_login_password']);   // password policy: leaked / expired → forced change

		$accessId = (string)$row['sus_zzzzsys_access_id'];
		$access   = NuAcl::level($accessId);
		if (!$access) return 'login_err_no_access';
		if (!NuDemo::isDemoUser((string)$row['zzzzsys_user_id']) && self::ssoOnly((string)$row['zzzzsys_user_id'], $accessId, (string)$row['sus_login_name'])) {
			return 'login_err_sso_only';                    // single sign-on only: the password is refused, the globeadmin is never asked
		}

		$hash = (string)$row['sus_login_password'];
		if (!$byHash && !self::md5Storage() && nu_cfg('nuConfigPasswordUpgrade') && ($legacy || password_needs_rehash($hash, PASSWORD_DEFAULT))) {
			$hash = self::hash($password);
			$db->update('zzzzsys_user', ['sus_login_password' => $hash], 'zzzzsys_user_id', $row['zzzzsys_user_id']);
		}

		self::applyLanguage((string)$row['sus_language'], (string)$row['zzzzsys_user_id'], true);

		$need2fa = (bool)nu_cfg('nuConfig2FAUser') && self::levels2fa((string)$access['sal_use_2fa'] === '1', (string)$row['zzzzsys_user_id'])
			&& !NuDemo::isDemoUser((string)$row['zzzzsys_user_id'])     // demo users: no second factor
			&& !self::safe2faIp('user', (string)$row['sus_login_name']);  // $nuConfig2FASafeIPAddresses
		return self::afterPassword(['id' => (string)$row['zzzzsys_user_id'], 'globeadmin' => false, 'fp' => self::fingerprint($hash), 'login' => (string)$row['sus_login_name']],
			$need2fa, (string)$row['sus_email']);
	}

	/**
	 * nuBuilder Forte 4.9.1: $nuConfig2FASafeIPAddresses = ['globeadmin' => [addresses], 'user' => ['*' => [addresses], '<login>' => […]]] –
	 * from such an address the second factor is skipped. Entries: an address, a network with a prefix (10.0.0.0/8, 2001:db8::/32) or
	 * a pattern with * for whole parts (192.168.*.*). A list may also be one text separated by ";" (as Forte accepts).
	 */
	public static function safe2faIp(string $kind, string $login = '', ?string $ip = null): bool
	{
		$cfg = nu_cfg('nuConfig2FASafeIPAddresses');
		if (!is_array($cfg) || !isset($cfg[$kind])) return false;
		$lists = $kind === 'globeadmin' ? [$cfg[$kind]] : array_values(array_intersect_key((array)$cfg[$kind], array_flip(array_filter(['*', $login], static fn($x) => (string)$x !== ''))));
		$ip = NuIpAccess::ip($ip);
		if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;
		foreach ($lists as $list) {
			$items = is_array($list) ? $list : explode(';', (string)$list);
			foreach ($items as $pattern) if (self::ipPatternMatches(trim((string)$pattern), $ip)) return true;
		}
		return false;
	}

	public static function ipPatternMatches(string $pattern, string $ip): bool
	{
		if ($pattern === '') return false;
		if (str_contains($pattern, '/')) return NuIpAccess::validRule($pattern) && NuIpAccess::matches([$pattern], $ip);
		if (!str_contains($pattern, '*')) return @inet_pton($pattern) !== false && @inet_pton($pattern) === @inet_pton($ip);
		$v6 = str_contains($pattern, ':');
		if ($v6 !== str_contains($ip, ':')) return false;
		if (!$v6) {
			$p = explode('.', $pattern);
			$a = explode('.', $ip);
			if (count($p) !== 4) return false;
			foreach ($p as $i => $part) if ($part !== '*' && (string)(int)$part !== $a[$i]) return false;
			return true;
		}
		$full = static function (string $x): ?array {
			if (str_contains($x, '::')) {
				[$l, $r] = explode('::', $x, 2);
				$lp = $l === '' ? [] : explode(':', $l);
				$rp = $r === '' ? [] : explode(':', $r);
				$miss = 8 - count($lp) - count($rp);
				if ($miss < 0) return null;
				$g = array_merge($lp, array_fill(0, $miss, '0'), $rp);
			} else {
				$g = explode(':', $x);
			}
			return count($g) === 8 ? $g : null;
		};
		$pg = $full(strtolower($pattern));
		$bin = @inet_pton($ip);
		if ($pg === null || $bin === false) return false;
		$ig = array_map(static fn($h) => ltrim($h, '0') ?: '0', str_split(bin2hex($bin), 4));
		foreach ($pg as $i => $part) if ($part !== '*' && (ltrim($part, '0') ?: '0') !== $ig[$i]) return false;
		return true;
	}

	/** Two-factor login required: by the main access level or by any active additional level (NuUserAccess). */
	public static function levels2fa(bool $main, string $userId): bool
	{
		if ($main) return true;
		$extra = NuUserAccess::extraIds($userId);
		if (!$extra) return false;
		foreach ($extra as $lid) if ((string)(NuAcl::level((string)$lid)['sal_use_2fa'] ?? '') === '1') return true;
		return false;
	}

	/** Password was correct: log in now, or ask for the second factor. */
	private static function afterPassword(array $auth, bool $need2fa, string $email): ?string
	{
		if (!NuIpAccess::allowsLogin($auth, self::$byUrl ? 'url' : '')) return 'login_err_ip';   // IP access: before the second factor
		if ($need2fa && !NuTwoFA::trustedDevice($auth['id'])) {
			session_regenerate_id(true);
			unset($_SESSION[NuSess::AUTH]);
			$_SESSION[NuSess::TWOFA] = ['auth' => $auth, 'email' => $email, 'since' => time(), 'sent' => 0, 'fails' => 0];
			self::$loaded = false;
			return '2fa';
		}
		self::start($auth);
		if (!self::$byUrl && !self::$byLocal) $_SESSION[NuSess::PASSKEY_ASK] = true;
		NuLog::write('login', '', '', ($need2fa ? ['2fa' => 'trusted device'] : []) + (self::$byUrl ? ['via' => 'url'] : []) + (self::$byLocal ? ['via' => 'localhost'] : []), $auth);
		return null;
	}

	/** Pending second-factor login, or null (expired pendings are dropped). */
	public static function pending(): ?array
	{
		$p = $_SESSION[NuSess::TWOFA] ?? null;
		if (!$p) return null;
		if (time() - (int)$p['since'] > self::PENDING_TTL) {
			unset($_SESSION[NuSess::TWOFA]);
			return null;
		}
		return $p;
	}

	public static function updatePending(array $p): void
	{
		$_SESSION[NuSess::TWOFA] = $p;
	}

	/** Second factor confirmed: turn the pending login into a session. @return string|null message of nu_startup when it refused */
	public static function completePending(string $method, bool $trustDevice): ?string
	{
		$p = self::pending();
		if (!$p) return null;
		unset($_SESSION[NuSess::TWOFA]);
		if ($trustDevice) NuTwoFA::trustDevice($p['auth']['id']);
		self::start($p['auth']);
		if ($method !== 'passkey') $_SESSION[NuSess::PASSKEY_ASK] = true;
		NuLog::write('login', '', '', ['2fa' => $method], $p['auth']);
		return self::startupHook();
	}

	/** REST API request: acts as the client's service user for this request only (no session, rights of its access level). */
	public static function actAs(array $row): void
	{
		$full = trim(($row['sus_first_name'] ?? '') . ' ' . ($row['sus_last_name'] ?? ''));
		self::$user = [
			'id' => (string)$row['zzzzsys_user_id'], 'globeadmin' => false, 'login' => (string)$row['sus_login_name'],
			'display' => $full !== '' ? $full : ((string)($row['sus_name'] ?? '') ?: (string)$row['sus_login_name']),
			'access_id' => (string)$row['sus_zzzzsys_access_id'], 'email' => (string)($row['sus_email'] ?? ''), 'change_password' => false, 'via' => 'api',
		];
		self::$loaded = true;
	}

	/** "Try the demo" on the login page: logs in as a demo user without a password (core/nudemo.php). Error key or null. */
	public static function loginDemo(string $userId = ''): ?string
	{
		$ok = NuDemo::loginable();
		if (!$ok) return 'demo_unavailable';
		$u = $userId !== '' && isset($ok[$userId]) ? $ok[$userId] : reset($ok);
		if ($u['id'] === 'globeadmin') {                                     // nuBuilder's demo globeadmin ($nuConfigIsDemo)
			self::applyLanguage(null, '', true);
			self::start(['id' => 'globeadmin', 'globeadmin' => true, 'fp' => NuDemo::gaFingerprint(), 'login' => $u['login'], 'via' => 'demo_ga']);
			NuLog::write('login', '', '', ['via' => 'demo button'], ['id' => 'globeadmin', 'login' => $u['login']]);
			return self::startupHook();
		}
		self::start(['id' => $u['id'], 'globeadmin' => false, 'fp' => self::fingerprint($u['hash']), 'login' => $u['login'], 'via' => 'demo']);
		NuLog::write('login', '', '', ['via' => 'demo button'], ['id' => $u['id'], 'login' => $u['login']]);
		return self::startupHook();
	}

	/**
	 * Command line only (php nucron.php selftest): the run acts as the globeadmin of nuconfig.php – no PHP session, no cookie,
	 * nothing logged as a sign-in. Refused outside the CLI.
	 */
	public static function cliGlobeadmin(): void
	{
		if (PHP_SAPI !== 'cli') throw new LogicException('cliGlobeadmin is for the command line only');
		$_SESSION[NuSess::AUTH] = ['id' => 'globeadmin', 'globeadmin' => true, 'fp' => self::adminFingerprint(), 'login' => (string)nu_cfg('nuConfigDBGlobeadminUsername'),
			'via' => 'cli', 'since' => time(), 'last' => time(), 'inst' => NuSecurity::installId()];
		self::$loaded = false;
		self::$user = null;
	}

	/** Session of another login without password (globeadmin acting as a user, and back) – NuImpersonate only. */
	public static function startAs(array $data): void
	{
		unset($data['since'], $data['last']);
		self::start($data);
		self::$user = null;
	}

	private static function start(array $data): void
	{
		if (!empty($data['globeadmin']) && NuDbState::ready()) {   // the globeadmin's first sign-in sets up the own tables (B2) – not before the database is set up
			NuSchema::allow();
			NuSchema::ensure();
		}
		session_regenerate_id(true);
		$_SESSION[NuSess::AUTH] = $data + ['since' => time(), 'last' => time(), 'inst' => NuSecurity::installId()];
		self::$loaded = false;
	}

	/** Fingerprint of the globeadmin's name and password in nuconfig.php: changing them ends running globeadmin sessions. */
	public static function adminFingerprint(): string
	{
		return self::fingerprint('globeadmin|' . (string)nu_cfg('nuConfigDBGlobeadminUsername') . '|' . (string)nu_cfg('nuConfigDBGlobeadminPassword'));
	}

	/** Checks the current password (password confirmation for dangerous actions, pages/nureauth.php). */
	public static function checkOwnPassword(string $password): bool
	{
		$u = self::user();
		if (!$u || $password === '') return false;
		if ($u['globeadmin'] && empty($u['demo'])) return hash_equals((string)nu_cfg('nuConfigDBGlobeadminPassword'), $password);
		$hash = (string)nu_db()->value('SELECT sus_login_password FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$u['id']]);
		return self::verifyPassword($password, $hash)[0];
	}

	/**
	 * Language after the sign-in. Language: the user's (sus_language), else one picked on the sign-in page, else
	 * nuBuilder's default (Setup → Language). English variant: the user's (sus_json NUNEXT_LANG_VARIANT), else one picked on the
	 * sign-in page, else the installation's default variant, else the browser's (en-US / en-AU / en-GB …).
	 * $userWins = false (nuBuilder session adopted): a language already in the session stays.
	 */
	public static function applyLanguage(?string $susLanguage, string $userId, bool $userWins): void
	{
		$browser = nu_lang_browser();
		$browserVar = $browser !== null ? nu_lang_variant_of($browser[1]) : null;
		// a language left in the session by the user before (logout keeps it for the sign-in page) is not "picked"
		$picked = isset($_SESSION[NuSess::LANG]) && empty($_SESSION[NuSess::LANG_CARRIED]);
		unset($_SESSION[NuSess::LANG_CARRIED]);
		// the globeadmin (no user row): the language he chose last (setting lang_ga, written by ?p=lang)
		if ($susLanguage === null && $userId === '') {
			$ga = self::gaLanguage();
			if ($ga !== null && ($userWins || !$picked)) { nu_set_lang($ga); return; }
		}
		$own = nu_lang_from_db($susLanguage);
		if ($own !== null && ($userWins || !$picked)) nu_set_lang($own);
		elseif (!$picked && ($dl = NuSetupWizard::defaultLang())) nu_set_lang($dl);
		elseif (!$picked) nu_set_lang(nu_lang());                // the browser's language, now fixed in the session
		$lang = nu_lang();
		if (!isset(NU_LANG_VARIANT_DEFAULT[$lang])) return;
		$uv = $userId !== '' ? (string)NuUserJson::get($userId, 'NUNEXT_LANG_VARIANT') : '';
		if (isset(NU_LANG_VARIANTS[$uv]) && NU_LANG_VARIANTS[$uv][0] === $lang && ($userWins || !isset($_SESSION[NuSess::LANG_VARIANT]))) { nu_set_lang($uv); return; }
		if (isset($_SESSION[NuSess::LANG_VARIANT])) return;      // picked on the sign-in page
		$dv = NuSetupWizard::defaultVariant($lang);
		if ($dv !== null) { nu_set_lang($dv); return; }
		if ($browserVar !== null && NU_LANG_VARIANTS[$browserVar][0] === $lang) nu_set_lang($browserVar);
	}

	/** The globeadmin's language (choice code: de, en-GB …) from the setting lang_ga, null = none stored yet. */
	public const LANG_GA = 'lang_ga';

	public static function gaLanguage(): ?string
	{
		try { $v = trim((string)nu_setting_value(self::LANG_GA)); } catch (Throwable) { return null; }
		$base = NU_LANG_VARIANTS[$v][0] ?? $v;
		return $v !== '' && isset(NU_LANGS[$base]) && NuLanguages::has($base) ? $v : null;
	}

	/** $timeout: nuBuilder Next's session ran out by itself – external PHP programs may go on for their own time (NuExternalApps::carry). */
	public static function logout(bool $timeout = false): void
	{
		$external = $timeout ? NuExternalApps::carry() : null;
		if ($external === null) NuExternalApps::end();
		NuSessions::forget();
		$lang = $_SESSION[NuSess::LANG] ?? null;
		$var = $_SESSION[NuSess::LANG_VARIANT] ?? null;
		$_SESSION = [];
		session_regenerate_id(true);
		// the sign-in page stays in this language, but it does not count as picked for the next sign-in
		if ($external !== null) $_SESSION[NuSess::EXTERNAL] = $external;
		if ($lang) { $_SESSION[NuSess::LANG] = $lang; $_SESSION[NuSess::LANG_CARRIED] = 1; if ($var) $_SESSION[NuSess::LANG_VARIANT] = $var; }
		self::$user   = null;
		self::$loaded = true;
	}

	/** Who is acting (for the log), without database validation. */
	public static function currentRaw(): array
	{
		if (self::$user) return ['id' => self::$user['id'], 'login' => self::$user['login']];
		$a = $_SESSION[NuSess::AUTH] ?? ($_SESSION[NuSess::TWOFA]['auth'] ?? null);
		return $a ? ['id' => (string)$a['id'], 'login' => (string)($a['login'] ?? '')] : ['id' => '', 'login' => ''];
	}

	// ----------------------------------------------------------------- current user

	/** Whether the user code must be unique (setting user_code_unique, default on; switched in the rename dialog of the user form). */
	public static function codeUnique(): bool
	{
		return nu_setting_value('user_code_unique') !== '0';
	}

	public static function codeUniqueSave(bool $on): void
	{
		if ($on === self::codeUnique()) return;
		nu_setting_save('user_code_unique', ['setting_value' => $on ? '1' : '0']);
		NuLog::write('user_code_unique', 'zzzzsys_user', '', ['unique' => $on]);
	}

	/**
	 * Unique user code: the user (id, name) that already has $code – trimmed, case-insensitive, empty codes never clash –
	 * or null (also when codes need not be unique). nuBuilder Forte does not check it and the column has no unique index (existing
	 * duplicates stay until a user is saved).
	 * @return array{id: string, name: string}|null
	 */
	public static function userCodeOwner(string $code, string $exceptId = ''): ?array
	{
		$code = trim($code);
		if ($code === '' || !self::codeUnique()) return null;
		$r = nu_db()->one('SELECT zzzzsys_user_id AS id, sus_name AS name, sus_login_name AS login FROM zzzzsys_user WHERE LOWER(TRIM(sus_code)) = LOWER(?) AND zzzzsys_user_id <> ?', [$code, $exceptId]);
		return $r ? ['id' => (string)$r['id'], 'name' => trim((string)$r['name']) !== '' ? (string)$r['name'] : (string)$r['login']] : null;
	}

	/** Owner of personal rows (saved views, layouts …): 'globeadmin' or the user's id; '' signed out. */
	public static function ownerId(): string
	{
		$u = self::user();
		return !empty($u['globeadmin']) ? 'globeadmin' : (string)($u['id'] ?? '');
	}

	/** Who did something, for logs: 'globeadmin' or the login; $none when nobody is signed in (e.g. 'cron'). */
	public static function actor(string $none = ''): string
	{
		$u = self::user();
		return $u ? (!empty($u['globeadmin']) ? 'globeadmin' : (string)($u['login'] ?? '')) : $none;
	}

	/**
	 * The logged-in user, re-validated against the DB on every request, so a deleted, expired
	 * or re-passworded account (also when changed in nuBuilder) is logged out immediately.
	 */
	public static function user(): ?array
	{
		if (self::$loaded) return self::$user;
		self::$loaded = true;
		if (NuInstall::needed()) return self::$user = null;   // no nuconfig.php yet: the installer (its theme menu asked here and stopped the page)

		$s = $_SESSION[NuSess::AUTH] ?? null;
		if (!$s && nu_cfg('nuConfigSharedLogin') && !isset($_SESSION[NuSess::TWOFA])) {
			$s = NuSharedLogin::adopt();
			if ($s) {
				self::start($s);
				self::$loaded = true;
				$s = $_SESSION[NuSess::AUTH];
			}
		}
		if (!$s) return null;

		// a session of another copy of nuBuilder Next (other folder or database) is not a login here
		if (isset($s['inst']) && $s['inst'] !== NuSecurity::installId()) {
			// … unless this installation was moved to another database (App cloner → Move): sessions of before the move go on
			$moved = null;
			try { $moved = nu_setting_value(self::MOVED_FROM); } catch (Throwable $ig) { nu_ignored($ig, 'moved_from'); }
			if ($moved === null || !hash_equals($moved, (string)$s['inst'])) {
				self::logout();
				return null;
			}
			$_SESSION[NuSess::AUTH]['inst'] = $s['inst'] = NuSecurity::installId();
		}

		if (time() - (int)$s['last'] > nu_session_timeout(!empty($s['globeadmin']))) {
			if (NuImpersonate::active()) NuLog::write('impersonate_end', 'zzzzsys_user', (string)$s['id'], ['reason' => 'timeout']);
			self::logout(true);
			nu_flash('warning', t('login_session_timeout'));
			return null;
		}

		// logged in through nuBuilder: ends when the nuBuilder session ends
		if (($s['via'] ?? '') === 'nubuilder' && !NuSharedLogin::stillValid((string)$s['nb_session'])) {
			self::logout();
			nu_flash('warning', t('login_session_invalid'));
			return null;
		}

		if ($s['globeadmin'] && ($s['via'] ?? '') === 'demo_ga') {
			// nuBuilder's demo globeadmin: ends when $nuConfigIsDemo or its name / password change
			if (!hash_equals(NuDemo::gaFingerprint() ?: '-', (string)($s['fp'] ?? ''))) {
				self::logout();
				nu_flash('warning', t('login_session_invalid'));
				return null;
			}
			$user = ['id' => 'globeadmin', 'globeadmin' => true, 'demo' => true, 'login' => (string)$s['login'], 'display' => 'Globeadmin',
				'access_id' => '', 'email' => '', 'change_password' => false];
			NuDemo::activate();
		} elseif ($s['globeadmin']) {
			// name or password in nuconfig.php changed since the login (not for logins taken over from nuBuilder)
			if (($s['via'] ?? '') !== 'nubuilder' && !hash_equals(self::adminFingerprint(), (string)($s['fp'] ?? ''))) {
				self::logout();
				nu_flash('warning', t('login_session_invalid'));
				return null;
			}
			$user = [
				'id' => 'globeadmin', 'globeadmin' => true, 'login' => (string)nu_cfg('nuConfigDBGlobeadminUsername'),
				'display' => 'Globeadmin', 'access_id' => '', 'email' => (string)(nu_cfg('nuConfigGlobeadminEmail') ?? ''), 'change_password' => false,
			];
		} else {
			$row = self::userRow((string)$s['id']);
			$acting = ($s['via'] ?? '') === 'impersonated' && NuImpersonate::active();
			if ($acting && (!$row || !hash_equals((string)$s['fp'], self::fingerprint((string)$row['sus_login_password'])))) {
				// the user was deleted or got a new password meanwhile: back to the globeadmin instead of a logout
				NuImpersonate::stop('user changed');
				nu_flash('warning', t('imp_ended_changed'));
				self::$loaded = false;
				return self::user();
			}
			if (!$row
				|| (!$acting && nu_is_expired($row['sus_expires_on']))
				|| (($s['via'] ?? '') !== 'nubuilder' && !hash_equals((string)$s['fp'], self::fingerprint((string)$row['sus_login_password'])))) {
				self::logout();
				nu_flash('warning', t('login_session_invalid'));
				return null;
			}
			$full = trim($row['sus_first_name'] . ' ' . $row['sus_last_name']);
			$user = [
				'id'              => $row['zzzzsys_user_id'],
				'globeadmin'      => false,
				'login'           => (string)$row['sus_login_name'],
				'display'         => $full !== '' ? $full : ((string)$row['sus_name'] !== '' ? (string)$row['sus_name'] : (string)$row['sus_login_name']),
				'access_id'       => (string)$row['sus_zzzzsys_access_id'],
				'email'           => (string)$row['sus_email'],
				'change_password' => (string)$row['sus_change_password'] === '1' && !in_array($s['via'] ?? '', ['nubuilder', 'impersonated', 'sso', 'passkey'], true),
					// single sign-on: the provider owns the password; passkey: no password used
			];
			// demo mode (core/nudemo.php): a demo user sees everything the globeadmin sees – read only from here on
			if (NuDemo::isDemoUser((string)$row['zzzzsys_user_id'])) {
				$user['globeadmin'] = true;
				$user['demo'] = true;
				$user['change_password'] = false;
				NuDemo::activate();
			}
		}

		$user['via'] = (string)($s['via'] ?? '');
		if (!NuIpAccess::allowsRequest($user, $user['via'])) {   // IP access: a session from an address its levels do not allow ends
			if (NuImpersonate::active()) NuLog::write('impersonate_end', 'zzzzsys_user', (string)$s['id'], ['reason' => 'ip']);
			self::logout();
			nu_flash('warning', t('login_err_ip'));
			return null;
		}
		if (!NuSessions::touch($user)) {                 // ended by the globeadmin (Log → Sessions)
			NuLog::write('session_ended', '', '', [], ['id' => $user['id'], 'login' => $user['login']]);
			self::logout();
			nu_flash('warning', t('login_session_ended'));
			return null;
		}
		if (!defined('NU_PASSIVE')) $_SESSION[NuSess::AUTH]['last'] = time();   // the bell's check does not count as activity
		self::$user = $user;
		NuExternalApps::sync($user);
		return self::$user;
	}

	/**
	 * A user's whole row of zzzzsys_user (null when there is none), read once per request (performance review: one page read the
	 * signed-in user's row up to seven times – whole, and column by column: language, team, department, access level, sus_json).
	 * A write to the table through NuDB drops it (NuMemo).
	 */
	public static function userRow(string $userId): ?array
	{
		if ($userId === '') return null;
		return NuMemo::get('user:' . $userId, ['zzzzsys_user'], static fn(): ?array => nu_db()->one('SELECT * FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$userId]));
	}

	/** Is there a row of zzzzsys_user with this id? (NuMemo, code review R6) */
	public static function userExists(string $userId): bool
	{
		return self::userRow($userId) !== null;
	}

	/** The login name of a user ('' when there is no such row). */
	public static function userLogin(string $userId): string
	{
		return (string)(self::userRow($userId)['sus_login_name'] ?? '');
	}

	/** "Name (login)" – or the login alone when the name is empty; '' when there is no such row. */
	public static function userLabel(string $userId): string
	{
		$r = self::userRow($userId);
		if (!$r) return '';
		return trim((string)$r['sus_name']) !== '' ? $r['sus_name'] . ' (' . $r['sus_login_name'] . ')' : (string)$r['sus_login_name'];
	}

	/** Call after the current user's hash was changed elsewhere in this request (keeps the session valid). */
	public static function refreshFingerprint(string $newHash): void
	{
		if (isset($_SESSION[NuSess::AUTH])) $_SESSION[NuSess::AUTH]['fp'] = self::fingerprint($newHash);
		self::$loaded = false;
	}

	/**
	 * nuBuilder's hook nu_check_password_policy (gap analysis B5) for a new password: the procedure gets $newPassword,
	 * $newPasswordCheck, $will (all the new password), $userId and $check = true, as in nuBuilder's password procedures; it refuses
	 * with $check = false (its nuDisplayError text is shown) or an error. @return string|null null = accepted, otherwise the message
	 */
	public static function passwordPolicy(string $new, string $userId, array $ctx = []): ?string
	{
		// nuBuilder Next's password policy first (NuPwPolicy – Settings → Sign-in & security → Password policy), then nuBuilder Forte's hook
		if ($userId !== '' && !isset($ctx['login'])) {
			try { $r = self::userRow($userId); } catch (Throwable) { $r = null; }
			if ($r) $ctx += ['login' => (string)$r['sus_login_name'],
				'name' => trim((string)($r['sus_first_name'] ?? '') . ' ' . (string)($r['sus_last_name'] ?? '') . ' ' . (string)$r['sus_name']),
				'email' => (string)$r['sus_email']];
		}
		$v = NuPwPolicy::violations($new, $ctx);
		if ($v) return NuPwPolicy::message($v);
		NuPhp::reset();
		// the fields of nuBuilder Forte's change-password form: its template reads #new_password# / #old_password#
		$old  = (string)($ctx['old'] ?? '');
		$hash = ['USER_ID' => $userId, 'RECORD_ID' => $userId, 'FORM_ID' => 'nuuser',
			'new_password' => $new, 'confirm_password' => $new, 'old_password' => $old];
		$ok = NuProcedure::hook('nu_check_password_policy', $hash, ['newPassword' => $new, 'newPasswordCheck' => $new, 'will' => $new, 'userId' => $userId, 'check' => true]);
		if ($ok && (NuPhp::$vars['check'] ?? true) !== false) return null;
		return self::policyText((string)(NuPhp::$errors[0]['message'] ?? (NuPhp::$error !== '' ? NuPhp::$error : t('pw_err_policy'))));
	}

	/** The hook's message as plain text: nuBuilder Forte's procedures write HTML (<br>, icons) for nuDisplayError. */
	public static function policyText(string $msg): string
	{
		$msg = (string)preg_replace('~<br\s*/?>|</p>|</li>|</div>~i', "\n", $msg);
		$msg = html_entity_decode(strip_tags($msg), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$lines = array_values(array_filter(array_map('trim', explode("\n", $msg)), fn($l) => $l !== ''));
		return $lines ? implode(' ', $lines) : t('pw_err_policy');
	}

	/** Own password change (also clears sus_change_password). */
	public static function changeOwnPassword(string $current, string $new): ?string
	{
		$u = self::user();
		if (!$u || $u['globeadmin']) return 'pw_err_globeadmin';

		$db   = nu_db();
		$hash = (string)$db->value('SELECT sus_login_password FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$u['id']]);
		[$ok] = self::verifyPassword($current, $hash);
		if (!$ok) return 'pw_err_current';
		if (hash_equals($current, $new)) return 'pw_err_same';
		if (($policy = self::passwordPolicy($new, (string)$u['id'], ['old' => $current])) !== null) return $policy;   // nu_check_password_policy

		$newHash = self::hash($new);
		$db->update('zzzzsys_user', ['sus_login_password' => $newHash, 'sus_change_password' => '0'], 'zzzzsys_user_id', $u['id']);
		$_SESSION[NuSess::AUTH]['fp'] = self::fingerprint($newHash);
		session_regenerate_id(true);
		self::$loaded = false;
		NuLog::write('password_changed', 'zzzzsys_user', $u['id']);
		NuUserJson::passwordChanged((string)$u['id'], 'user');
		return null;
	}
}

/**
 * Shared login with nuBuilder on the same domain ($nuConfigSharedLogin = true):
 * when nobody is logged in to nuBuilder Next, the browser's nuBuilder session (cookie named after the database,
 * like nuBuilder's nuSetSafeSessionName) is read – read-only – and the user it belongs to is logged in.
 * Requires the same server/PHP session storage. Logging out of nuBuilder ends the nuBuilder Next session.
 */
final class NuSharedLogin
{
	public static function sessionName(): string
	{
		$cfg = nu_cfg('nuConfigNuBuilderSessionName');
		if (is_string($cfg) && $cfg !== '') return $cfg;
		$safe = preg_replace('/[^a-zA-Z0-9_]/', '_', (string)nu_cfg('nuConfigDBName'));
		if ($safe === '' || !preg_match('/^[a-zA-Z]/', $safe)) $safe = 'S_' . $safe;
		return substr($safe, 0, 128);
	}

	/** Reads nuBuilder's $_SESSION[NuSess::FORTE_DATA] without locking or changing it. */
	private static function readNuBuilderSession(): ?array
	{
		$name = self::sessionName();
		$id   = $_COOKIE[$name] ?? '';
		if (!is_string($id) || !preg_match('/^[A-Za-z0-9,-]{16,128}$/', $id) || $name === session_name()) return null;

		$ownName = session_name();
		$ownId   = session_id();
		$ownData = $_SESSION;
		session_write_close();

		$data = null;
		try {
			session_name($name);
			session_id($id);
			@session_start(['read_and_close' => true, 'use_cookies' => false]);   // the id set above wins; use_only_cookies is deprecated in PHP 8.4
			$data = $_SESSION[NuSess::FORTE_DATA] ?? null;
		} finally {
			$_SESSION = [];
			nu_ini_set('session.use_cookies', '1');            // session_start options persist as ini values
			session_name($ownName);
			session_id($ownId);
			@session_start();
			$_SESSION = $ownData + $_SESSION;
		}
		return is_array($data) ? $data : null;
	}

	/** Auth data for a valid nuBuilder login, or null. */
	public static function adopt(): ?array
	{
		$nb = self::readNuBuilderSession();
		if (!$nb) return null;
		$sid = (string)($nb['SESSION_ID'] ?? '');
		if ($sid === '' || $sid === 'tempanonreport') return null;
		if (!empty($nb['IS_DEMO'])) return null;          // nuBuilder's demo login is a globeadmin session – never taken over
		if (($nb['SESSION_2FA_STATUS'] ?? '') === 'PENDING' || ($nb['SESSION_CHANGE_PW_STATUS'] ?? '') === 'PENDING') return null;

		$row = nu_db()->one('SELECT sss_access FROM zzzzsys_session WHERE zzzzsys_session_id = ?', [$sid]);
		if (!$row) return null;
		$access = json_decode((string)$row['sss_access'], true);
		$sess   = $access['session'] ?? null;
		if (!is_array($sess) || NuExternalApps::isExternalRow((string)$row['sss_access'])) return null;   // our own session for external programs is no Forte sign-in

		if ((string)($sess['global_access'] ?? '') === '1') {
			NuAuth::applyLanguage(null, '', false);
			$auth = ['id' => 'globeadmin', 'globeadmin' => true, 'fp' => '', 'login' => (string)nu_cfg('nuConfigDBGlobeadminUsername')];
		} else {
			$uid = (string)($sess['zzzzsys_user_id'] ?? '');
			$u   = $uid !== '' ? nu_db()->one('SELECT zzzzsys_user_id, sus_login_name, sus_expires_on, sus_zzzzsys_access_id, sus_language FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$uid]) : null;
			if (!$u || nu_is_expired($u['sus_expires_on']) || (string)$u['sus_zzzzsys_access_id'] === '') return null;
			NuAuth::applyLanguage((string)$u['sus_language'], $uid, false);
			$auth = ['id' => $uid, 'globeadmin' => false, 'fp' => '', 'login' => (string)$u['sus_login_name']];
		}
		$auth += ['via' => 'nubuilder', 'nb_session' => $sid];
		NuLog::write('login', '', '', ['via' => 'nuBuilder Forte session'], $auth);
		return $auth;
	}

	public static function stillValid(string $nbSessionId): bool
	{
		static $ok = null;
		return $ok ??= $nbSessionId !== '' && (bool)nu_db()->value('SELECT COUNT(*) FROM zzzzsys_session WHERE zzzzsys_session_id = ?', [$nbSessionId]);
	}

	/** URL of nuBuilder (for the "back to nuBuilder" link), from $nuConfigNuBuilderURL. */
	public static function url(): string
	{
		return trim((string)nu_cfg('nuConfigNuBuilderURL'));
	}
}

/**
 * Per-user JSON data in zzzzsys_user.sus_json – nuBuilder's nuSetUserJSONData / nuGetUserJSONData (core/nucommon.php).
 * nuBuilder keeps LOGIN_TOKEN, 2FA_… and PASSWORD_CHANGED_TIME / PASSWORD_CHANGED_SOURCE there. Without the column
 * (nuBuilder adds it at login since 4.5) nothing is stored and get() returns ''.
 */
final class NuUserJson
{
	private static ?bool $has = null;

	public static function available(): bool
	{
		if (self::$has === null) {
			try { self::$has = isset(array_change_key_case(nu_db()->columns('zzzzsys_user'))['sus_json']); }
			catch (Throwable) { self::$has = false; }
		}
		return self::$has;
	}

	/** @return array<string, mixed> */
	public static function all(string $userId): array
	{
		if ($userId === '' || !self::available()) return [];
		$j = json_decode((string)(NuAuth::userRow($userId)['sus_json'] ?? ''), true);
		return is_array($j) ? $j : [];
	}

	public static function get(string $userId, string $key): mixed
	{
		return self::all($userId)[$key] ?? '';
	}

	public static function set(string $userId, string $key, mixed $value): bool
	{
		return self::setMany($userId, [$key => $value]);
	}

	/** Several keys in one read / write. */
	public static function setMany(string $userId, array $values): bool
	{
		if ($userId === '' || !self::available()) return false;
		$db = nu_db();
		// read-modify-write: the stored JSON as it is NOW (not the row kept for this request – another tab may have written a key meanwhile)
		$cur = $db->one('SELECT sus_json FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$userId]);
		if ($cur === null) return false;
		$j = json_decode((string)($cur['sus_json'] ?? ''), true);
		$j = is_array($j) ? $j : [];
		foreach ($values as $k => $v) $j[(string)$k] = $v;
		$db->update('zzzzsys_user', ['sus_json' => json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], 'zzzzsys_user_id', $userId);
		return true;
	}

	public const CREATED = 'NUNEXT_CREATED';
	public const CHANGED = 'NUNEXT_CHANGED';

	/**
	 * Created / last changed stamp: sus_json NUNEXT_CREATED / NUNEXT_CHANGED = {t: 'Y-m-d H:i:s', by: login, via}. Called by every
	 * write path of nuBuilder Next (user form, My account, import, REST API). A user from before (or made in nuBuilder Forte) gets the
	 * created stamp from the log's user_created row on the next change, when the log still has it.
	 */
	public static function stamp(string $userId, bool $created, string $via = ''): void
	{
		if ($userId === '' || !self::available()) return;
		try {
			$u = NuAuth::user();
			$by = class_exists('NuImpersonate', false) ? NuImpersonate::by() : '';   // the globeadmin acting as a user: the globeadmin
			$now = ['t' => date('Y-m-d H:i:s'), 'by' => $by !== '' ? $by : (string)($u['login'] ?? ($u['display'] ?? '')), 'via' => $via];
			if ($created) { self::setMany($userId, [self::CREATED => $now, self::CHANGED => $now]); return; }
			$set = [self::CHANGED => $now];
			if (!is_array(self::get($userId, self::CREATED))) {
				[$lc] = NuFormInfo::loggedRaw('zzzzsys_user', $userId);
				if ($lc) $set[self::CREATED] = ['t' => $lc['t'], 'by' => $lc['by'], 'via' => 'log'];
			}
			self::setMany($userId, $set);
		} catch (Throwable $e) {
			error_log('nuBuilder Next user stamp: ' . $e->getMessage());
		}
	}

	/**
	 * Users without a created stamp get it from the log's creation entry (user_created …), when the log still has it – so "Newest
	 * first" of the users list also places users made before the stamps existed. Users made in nuBuilder Forte (no log entry) keep
	 * none. Returns the number of users stamped. Database step 0046.
	 */
	public static function fillCreated(): int
	{
		if (!self::available() || !nu_db()->tableExists('zzzzsys_nunext_log')) return 0;
		$n = 0;
		foreach (nu_db()->all('SELECT zzzzsys_user_id, sus_json FROM zzzzsys_user') as $r) {
			$j = json_decode((string)($r['sus_json'] ?? ''), true);
			if (is_array($j) && is_array($j[self::CREATED] ?? null)) continue;
			[$lc] = NuFormInfo::loggedRaw('zzzzsys_user', (string)$r['zzzzsys_user_id']);
			if (!$lc) continue;
			if (self::setMany((string)$r['zzzzsys_user_id'], [self::CREATED => ['t' => $lc['t'], 'by' => $lc['by'], 'via' => 'log']])) $n++;
		}
		return $n;
	}

	/** The stamps as text for a panel: [created, changed] – '' when unknown. */
	public static function stamps(string $userId): array
	{
		$out = [];
		foreach ([self::CREATED, self::CHANGED] as $k) {
			$v = self::get($userId, $k);
			$out[] = is_array($v) && !empty($v['t']) ? date(nu_dfmt('d.m.Y H:i:s'), (int)strtotime((string)$v['t'])) . ((string)($v['by'] ?? '') !== '' ? ' · ' . $v['by'] : '') : '';
		}
		return $out;
	}

	/** sus_json for a cloned user: the source's data without what belongs to that person (login token, 2FA, password, OTP). */
	public static function forClone(?string $json): ?string
	{
		$j = json_decode((string)$json, true);
		if (!is_array($j)) return $json;
		$j = array_filter($j, static fn($k) => !preg_match('/^(LOGIN_TOKEN|2FA_|PASSWORD_|OTP_|NUNEXT_CREATED|NUNEXT_CHANGED)/', (string)$k), ARRAY_FILTER_USE_KEY);
		return $j ? json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
	}

	/**
	 * After a password change, like nuBuilder: PASSWORD_CHANGED_TIME = Unix time, PASSWORD_CHANGED_SOURCE =
	 * 'user' (own change, as nuBuilder), 'admin' (set in the user form), 'reset' (forgot-password / welcome link).
	 */
	public static function passwordChanged(string $userId, string $source): void
	{
		try { self::setMany($userId, ['PASSWORD_CHANGED_TIME' => time(), 'PASSWORD_CHANGED_SOURCE' => $source]); }
		catch (Throwable $ig) { nu_ignored($ig, 'best effort – the password itself is saved'); }
	}
}
