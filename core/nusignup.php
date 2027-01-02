<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Registration: people create their own account from the sign-in page. Off by default.
 *
 *   ask        ?p=signup – name, e-mail and the chosen custom user fields → a request row and an e-mail with a link (24 hours).
 *              The page answers the same whether the address has an account or not.
 *   confirm    the link opens the page where the password is chosen. Only then the account is created: nobody can prepare an
 *              account with his own password for somebody else's address, and unconfirmed addresses never reach the users list.
 *   approve    optional: the confirmed request waits for a decision (notification with buttons, ?p=signups → Requests).
 *   level      comes from the settings (default level, one per e-mail domain) or the invitation – never from the browser. Access
 *              levels with administrator rights (NuSecurity::adminRightsOf) are refused when saving and again when creating.
 *
 *   settings   row 'signup', page ?p=signups (settings: the globeadmin; requests and invitations: admin right 'signup')
 *   tables     zzzzsys_nunext_signup (requests), zzzzsys_nunext_signup_invite (invitation links, only the hash of the token)
 */
final class NuSignup
{
	public const KEY = 'signup';
	public const T = 'zzzzsys_nunext_signup';
	public const I = 'zzzzsys_nunext_signup_invite';
	public const WHO = ['domains', 'anyone', 'invite'];
	public const HOURS = 24;                 // validity of the confirmation link
	public const PER_IP = 10;                // forms per address and hour
	public const PER_MAIL = 3;               // e-mails per e-mail address and hour
	public const PER_HOUR = 200;             // forms of all visitors per hour
	public const KEEP_DAYS = 90;             // decided requests
	private const TOKEN = 'signup';

	// ================================================================= settings

	/** @return array{on: bool, who: string, default_access: string, rules: list<array{domain: string, access: string}>, approval: bool, mail_to: string, expire_days: int, fields: list<string>} */
	public static function settings(): array
	{
		return NuMemo::get('set:signup', ['zzzzsys_nunext_setting'], static fn() => self::clean(nu_setting_json(self::KEY)));
	}

	public static function clean(array $s): array
	{
		$rules = [];
		foreach ((array)($s['rules'] ?? []) as $r) {
			$d = is_array($r) ? self::domain((string)($r['domain'] ?? '')) : '';
			if ($d !== '' && !isset($rules[$d])) $rules[$d] = ['domain' => $d, 'access' => (string)($r['access'] ?? '')];
		}
		$mails = array_filter(preg_split('/[\s,;]+/', (string)($s['mail_to'] ?? '')) ?: [], static fn($m) => $m !== '' && NuMailer::validAddress($m));
		return ['on' => !empty($s['on']), 'who' => in_array($s['who'] ?? '', self::WHO, true) ? (string)$s['who'] : 'domains',
			'default_access' => (string)($s['default_access'] ?? ''), 'rules' => array_slice(array_values($rules), 0, 200), 'approval' => !empty($s['approval']),
			'mail_to' => mb_substr(implode(', ', $mails), 0, 500), 'expire_days' => max(0, min(3650, (int)($s['expire_days'] ?? 0))),
			'fields' => array_values(array_unique(array_filter(array_map('strval', (array)($s['fields'] ?? [])))))];
	}

	/** "@Example.com" → "example.com"; '' = not a domain. */
	public static function domain(string $d): string
	{
		$d = strtolower(ltrim(trim($d), '@'));
		return preg_match('/^(?=.{4,200}$)[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*\.[a-z]{2,}$/', $d) ? $d : '';
	}

	/** Errors of cleaned settings (field => text). */
	public static function errors(array $s): array
	{
		$e = [];
		$bad = static fn(string $a): bool => $a !== '' && !self::levelOk($a);
		if ($bad($s['default_access'])) $e['default_access'] = t('su_err_level_admin');
		foreach ($s['rules'] as $r) if ($bad($r['access'])) $e['rules'] = t('su_err_level_admin');
		if (!$s['on'] || $s['who'] === 'invite') return $e;
		if ($s['who'] === 'domains' && !$s['rules']) $e['rules'] = t('su_err_rules');
		$need = $s['who'] === 'anyone' || array_filter($s['rules'], static fn($r) => $r['access'] === '');
		if ($need && $s['default_access'] === '') $e['default_access'] = t('err_required');
		return $e;
	}

	/** An access level a registration may give: it exists and has no administrator rights. */
	public static function levelOk(string $access): bool
	{
		return $access !== '' && NuAcl::levelExists($access) && !NuSecurity::adminRightsOf($access);
	}

	/** Access levels on offer (id, code, name). */
	public static function levels(): array
	{
		return array_values(array_filter(NuAcl::levelList(), static fn($l) => self::levelOk((string)$l['id'])));
	}

	/** Custom user fields the form can ask for (not those only the globeadmin edits): code => definition. */
	public static function fields(bool $chosen = true): array
	{
		$all = array_filter(NuUserFields::all(), static fn($f) => $f['edit_by'] !== 'globeadmin');
		return $chosen ? array_intersect_key($all, array_flip(self::settings()['fields'])) : $all;
	}

	/** Why the registration cannot work although it is switched on ('' = fine). */
	public static function problem(): string
	{
		if (!NuMail::configured()) return t('su_off_mail');
		return NuSecurity::mailBaseUrl() === '' ? t('su_off_base') : '';
	}

	public static function ready(): bool
	{
		try {
			return nu_setting_has(self::KEY) && self::settings()['on'] && nu_db()->tableExists(self::T) && self::problem() === '' && NuDbState::ready();
		} catch (Throwable $e) {
			nu_ignored($e, 'registration');
			return false;
		}
	}

	/** The link on the sign-in page ('' = off, or only with an invitation). */
	public static function loginLink(): string
	{
		if (!self::ready() || self::settings()['who'] === 'invite') return '';
		return '<div class="text-center mt-2"><a class="small text-decoration-none" id="nuLoginSignup" href="' . h(nu_url('signup')) . '">' . h(t('su_link')) . '</a></div>';
	}

	// ================================================================= asking

	/** The access level for an address: ['ok' => bool, 'access' => id]. */
	public static function accessFor(string $email, ?array $s = null): array
	{
		$s ??= self::settings();
		$dom = substr((string)strrchr($email, '@'), 1);
		foreach ($s['rules'] as $r) if ($r['domain'] === $dom) return ['ok' => true, 'access' => $r['access'] !== '' ? $r['access'] : $s['default_access']];
		return ['ok' => $s['who'] === 'anyone', 'access' => $s['default_access']];
	}

	/** Checks the posted form. @return array{0: array, 1: array<string, string>} [values, errors] */
	public static function check(array $in, ?array $invite): array
	{
		$v = ['name' => mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F<>]+/u', ' ', (string)($in['name'] ?? ''))), 0, 50), 'email' => mb_strtolower(trim((string)($in['email'] ?? ''))), 'uf' => []];
		$e = [];
		if ($v['name'] === '') $e['name'] = t('err_required');
		if ($v['email'] === '') $e['email'] = t('err_required');
		elseif (mb_strlen($v['email']) > 255 || !NuMailer::validAddress($v['email'])) $e['email'] = t('user_err_email');
		elseif (!$invite && !self::accessFor($v['email'])['ok']) $e['email'] = t('su_err_domain');
		$uf = is_array($in['uf'] ?? null) ? $in['uf'] : [];
		foreach (self::fields() as $code => $f) {
			$x = is_scalar($uf[$code] ?? '') ? mb_substr(trim((string)($uf[$code] ?? '')), 0, 4000) : '';
			$v['uf'][$code] = $x;
			// "already used" is told only after the address is confirmed – here it would answer questions about other users
			$err = NuUserFields::checkValue($f, $x, null);
			if ($err !== null) $e['uf_' . $code] = $err;
		}
		return [$v, $e];
	}

	/** Too many forms from this address / altogether in the last hour? */
	public static function limited(): bool
	{
		if (NuSecurity::recentEvents('signup_form', 3600) >= self::PER_IP) return true;
		return (int)nu_db()->value("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE log_time > ? AND event = 'signup_form'", [date('Y-m-d H:i:s', time() - 3600)]) >= self::PER_HOUR;
	}

	/** A checked form: stores the request and sends the link – or, for an address with an account, a note about it. Says nothing. */
	public static function request(array $v, ?array $invite): void
	{
		$db = nu_db();
		$sent = (int)$db->value('SELECT COUNT(*) FROM ' . self::T . ' WHERE email = ? AND created_at > ?', [$v['email'], date('Y-m-d H:i:s', time() - 3600)]);
		if ($sent >= self::PER_MAIL) return;
		$user = self::userOf($v['email']);
		$waiting = (int)$db->value('SELECT COUNT(*) FROM ' . self::T . " WHERE email = ? AND status = 'waiting'", [$v['email']]) > 0;
		$access = $invite ? (string)$invite['access_id'] : self::accessFor($v['email'])['access'];
		$id = nu_id();
		$db->insert(self::T, ['zzzzsys_nunext_signup_id' => $id, 'email' => $v['email'], 'name' => $v['name'], 'status' => $user || $waiting ? 'known' : 'mail',
			'access_id' => $access, 'invite_id' => $invite ? (string)$invite['zzzzsys_nunext_signup_invite_id'] : '', 'lang' => nu_lang(),
			'data' => json_encode(['uf' => $v['uf']], JSON_UNESCAPED_UNICODE), 'ip' => mb_substr(nu_client_ip(), 0, 45), 'created_at' => date('Y-m-d H:i:s')]);
		if ($waiting) return;
		$base = NuSecurity::mailBaseUrl();
		if ($user) {
			if (!nu_is_expired($user['sus_expires_on'])) self::mail($v['email'], $v['name'], 'su_have', [(string)$user['sus_login_name']], $base . '/index.php?p=login', t('login_submit'), t('su_have_hint'));
			return;
		}
		$token = NuToken::create(self::TOKEN, $id, self::HOURS * 3600);
		self::mail($v['email'], $v['name'], 'su_mail', [], $base . '/index.php?' . http_build_query(['p' => 'signup', 'r' => $id, 't' => $token]), t('su_mail_button'), t('su_mail_hint', self::HOURS));
		NuLog::write('signup_requested', self::T, $id, ['email' => $v['email']] + ($invite ? ['invitation' => (string)$invite['label']] : []), ['id' => '', 'login' => mb_substr($v['email'], 0, 50)]);
	}

	/** The user with this address or login name (null = free). */
	private static function userOf(string $email): ?array
	{
		$r = nu_db()->all('SELECT zzzzsys_user_id, sus_login_name, sus_expires_on FROM zzzzsys_user WHERE LOWER(sus_email) = ? OR LOWER(sus_login_name) = ?', [$email, $email]);
		return $r[0] ?? null;
	}

	private static function mail(string $to, string $name, string $key, array $args, string $url, string $button, string $hint): void
	{
		$btn = $url === '' ? '' : '<p style="margin:22px 0"><a href="' . h($url) . '" style="background:#2f6fd6;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;display:inline-block">' . h($button) . '</a></p>';
		$subject = t($key . '_subject', nu_app_title() !== '' ? nu_app_title() : 'nuBuilder Next');
		NuMail::send($to, $subject, NuMail::layout($subject, '<p>' . h(t('reset_mail_hello', $name)) . '</p><p>' . nl2br(h(t($key . '_text', ...$args))) . '</p>' . $btn
			. ($hint !== '' ? '<p style="color:#7a8394;font-size:13px">' . h($hint) . '</p>' : '')), 'nunext_signup');
	}

	// ================================================================= confirming

	/** The open request behind a link, or null. */
	public static function open(string $id, string $token): ?array
	{
		if (!preg_match('/^[\w.-]{1,25}$/', $id) || !preg_match('/^[a-f0-9]{64}$/', $token) || !NuToken::find(self::TOKEN, $id, $token)) return null;
		return nu_db()->one('SELECT * FROM ' . self::T . " WHERE zzzzsys_nunext_signup_id = ? AND status = 'mail'", [$id]);
	}

	/**
	 * The password was chosen: creates the account, or puts the request in the list of those waiting for approval.
	 * @return array{state: string, login: string} state done | waiting; an exception's message is shown to the visitor
	 */
	public static function confirm(array $r, string $password): array
	{
		$id = (string)$r['zzzzsys_nunext_signup_id'];
		$db = nu_db();
		$inv = (string)$r['invite_id'];
		$wait = $inv === '' && self::settings()['approval'];
		// one submit wins (double click, link opened twice)
		if ($db->run('UPDATE ' . self::T . " SET status = 'busy', confirmed_at = ? WHERE zzzzsys_nunext_signup_id = ? AND status = 'mail'", [date('Y-m-d H:i:s'), $id])->rowCount() !== 1) throw new RuntimeException(t('su_link_bad'));
		$counted = false;
		try {
			if (self::userOf((string)$r['email'])) throw new RuntimeException(t('su_link_bad'));
			if ($inv !== '') {
				$counted = $db->run('UPDATE ' . self::I . ' SET uses = uses + 1 WHERE zzzzsys_nunext_signup_invite_id = ? AND uses < max_uses AND expires_at > ?', [$inv, date('Y-m-d H:i:s')])->rowCount() === 1;
				if (!$counted) throw new RuntimeException(t('su_invite_bad'));
			}
			$r['pw_hash'] = NuAuth::hash($password);
			if ($wait) {
				$db->update(self::T, ['status' => 'waiting', 'pw_hash' => $r['pw_hash']], 'zzzzsys_nunext_signup_id', $id);
				$login = '';
			} else {
				$login = self::create($r);
			}
		} catch (Throwable $e) {
			if ($counted) $db->run('UPDATE ' . self::I . ' SET uses = uses - 1 WHERE zzzzsys_nunext_signup_invite_id = ?', [$inv]);
			$db->run('UPDATE ' . self::T . " SET status = 'mail' WHERE zzzzsys_nunext_signup_id = ? AND status = 'busy'", [$id]);
			throw $e;
		}
		NuToken::deleteFor(self::TOKEN, $id);
		if ($wait) {
			NuLog::write('signup_waiting', self::T, $id, ['email' => (string)$r['email']], ['id' => '', 'login' => mb_substr((string)$r['email'], 0, 50)]);
			self::askApprovers($r);
		}
		return ['state' => $wait ? 'waiting' : 'done', 'login' => $login];
	}

	/** Creates the user of a request (row with pw_hash). @return string the login name */
	private static function create(array $r): string
	{
		$db = nu_db();
		$access = (string)$r['access_id'];
		if (!self::levelOk($access)) throw new RuntimeException(t('su_err_level'));   // deleted, or given administrator rights since
		$email = (string)$r['email'];
		$login = $email;
		if (mb_strlen($login) > 50) $login = mb_substr(strstr($email, '@', true) ?: 'user', 0, 40) . '_' . bin2hex(random_bytes(4));
		$uf = (array)(json_decode((string)$r['data'], true)['uf'] ?? []);
		$vals = [];
		foreach (array_intersect_key($uf, NuUserFields::all()) as $code => $x) {
			$f = NuUserFields::all()[$code];
			if (($err = NuUserFields::checkValue($f, (string)$x, '')) !== null) throw new RuntimeException(NuUserFields::label($f) . ': ' . $err);
			$vals[$code] = (string)$x === '' ? '' : NuUserFields::normalise((string)$f['type'], (string)$x);
		}
		$id = nu_id();
		$days = self::settings()['expire_days'];
		NuSchema::ensure();
		// account, its data and the request in one step: a request that is still open has no account
		try {
			$db->transaction(static function (NuDB $db) use ($id, $days, $login, $email, $access, $vals, $r): void {
				$db->insert('zzzzsys_user', ['zzzzsys_user_id' => $id, 'sus_login_name' => $login, 'sus_email' => $email, 'sus_name' => (string)$r['name'], 'sus_zzzzsys_access_id' => $access,
					'sus_login_password' => (string)$r['pw_hash'], 'sus_change_password' => '0', 'sus_language' => (string)$r['lang'] !== '' ? (string)$r['lang'] : null]
					+ ($days > 0 ? ['sus_expires_on' => $db->datetime(date('Y-m-d', time() + $days * 86400))] : []));
				$def = array_filter(NuUserFields::defaults(['sus_login_name' => $login, 'sus_email' => $email, 'sus_name' => (string)$r['name']]), static fn($x) => (string)$x !== '');
				NuUserFields::save($id, array_filter($vals, static fn($x) => $x !== '') + $def);
				NuUserJson::stamp($id, true, 'signup');
				NuUserJson::passwordChanged($id, 'signup');
				$db->update(self::T, ['status' => 'done', 'user_id' => $id, 'pw_hash' => null, 'decided_at' => date('Y-m-d H:i:s')], 'zzzzsys_nunext_signup_id', (string)$r['zzzzsys_nunext_signup_id']);
			});
		} catch (Throwable $e) {
			// nuBuilder Forte's user table may be MyISAM, which is not rolled back
			try { $db->run('DELETE FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$id]); } catch (Throwable $ig) { nu_ignored($ig, 'registration, undo'); }
			throw $e;
		}
		NuLog::write('signup_created', 'zzzzsys_user', $id, ['login' => $login, 'access' => (string)(NuAcl::level($access)['sal_code'] ?? $access)]);
		return $login;
	}

	// ================================================================= approving

	/** May the signed-in user decide about requests and make invitations? */
	public static function canDecide(): bool
	{
		return NuAdmin::can('signup', 'change') && empty(NuAuth::user()['demo']);
	}

	/** Notification with Approve / Reject for the globeadmin and the users whose admin role has the right; e-mail to "mail_to". */
	private static function askApprovers(array $r): void
	{
		try {
			$id = (string)$r['zzzzsys_nunext_signup_id'];
			$who = $r['name'] . ' · ' . $r['email'];
			$users = ['globeadmin'];
			foreach (NuAdmin::ready() ? NuAdmin::roles() : [] as $role) {
				if (($role['rights']['signup'] ?? '') !== 'change') continue;
				foreach (NuAdmin::usersOf((string)$role['id']) as $u) $users[] = (string)(is_array($u) ? $u['id'] ?? $u['zzzzsys_user_id'] ?? '' : $u);
			}
			if (NuNotify::ready()) {
				[$nid, $err] = NuNotify::save('', ['title' => t('su_ntf_title'), 'body' => $who . "\n" . t('access_level') . ': ' . (NuAcl::level((string)$r['access_id'])['sal_code'] ?? ''),
					'level' => 'info', 'link' => 'index.php?p=signups&tab=requests', 'audience' => ['users' => array_values(array_filter($users))], 'mode' => 'live', 'email' => '1'],
					true, ['id' => '', 'login' => 'registration'], false);
				if (!$err) NuNotify::builtinActions($nid, 'signup:' . $id, 'signup', $id, [[t('su_approve'), 'success'], [t('su_reject'), 'danger', true]]);
			}
			$to = self::settings()['mail_to'];
			if ($to !== '') {
				$url = NuSecurity::mailBaseUrl() . '/index.php?p=signups&tab=requests';
				foreach (explode(', ', $to) as $a) NuMail::send($a, t('su_ntf_title'), NuMail::layout(t('su_ntf_title'), '<p>' . h($who) . '</p><p><a href="' . h($url) . '">' . h(t('su_ntf_open')) . '</a></p>'), 'nunext_signup');
			}
		} catch (Throwable $e) {
			error_log('nuBuilder Next registration, notification: ' . $e->getMessage());
		}
	}

	/** Approves or rejects a waiting request. @return string '' = done, else the reason */
	public static function decide(string $id, bool $approve, string $comment = '', bool $settle = true): string
	{
		if (!self::canDecide()) return t('err_forbidden');
		$db = nu_db();
		$by = mb_substr(NuAuth::actor(''), 0, 50);
		if ($db->run('UPDATE ' . self::T . " SET status = 'busy', decided_by = ?, decided_at = ? WHERE zzzzsys_nunext_signup_id = ? AND status = 'waiting'", [$by, date('Y-m-d H:i:s'), $id])->rowCount() !== 1) return t('su_err_decided');
		$r = (array)$db->one('SELECT * FROM ' . self::T . ' WHERE zzzzsys_nunext_signup_id = ?', [$id]);
		$login = '';
		if ($approve) {
			try {
				if (self::userOf((string)$r['email'])) throw new RuntimeException(t('su_err_exists'));
				$login = self::create($r);
			} catch (Throwable $e) {
				$db->run('UPDATE ' . self::T . " SET status = 'waiting', decided_by = NULL, decided_at = NULL WHERE zzzzsys_nunext_signup_id = ? AND status = 'busy'", [$id]);
				if (!$e instanceof RuntimeException) error_log('nuBuilder Next registration: ' . $e->getMessage());
				return $e instanceof RuntimeException ? $e->getMessage() : t('err_unexpected');
			}
		} else {
			$db->update(self::T, ['status' => 'rejected', 'pw_hash' => null, 'data' => null, 'decided_at' => date('Y-m-d H:i:s')], 'zzzzsys_nunext_signup_id', $id);
			NuLog::write('signup_rejected', self::T, $id, ['email' => (string)$r['email']] + ($comment !== '' ? ['comment' => $comment] : []));
		}
		if ($settle) NuNotify::done('signup:' . $id, t($approve ? 'su_approve' : 'su_reject'));
		$base = NuSecurity::mailBaseUrl();
		NuWelcome::inLang((string)$r['lang'] !== '' ? (string)$r['lang'] : nu_lang(), static function () use ($approve, $r, $login, $base, $comment): void {
			if ($approve) self::mail((string)$r['email'], (string)$r['name'], 'su_ok', [$login], $base !== '' ? $base . '/index.php?p=login' : '', t('login_submit'), '');
			else self::mail((string)$r['email'], (string)$r['name'], 'su_no', [], '', '', $comment);
		});
		return '';
	}

	/** Requests whose confirmation or approval was interrupted (an hour ago or more): done when the account is there, else open again. */
	public static function recover(): int
	{
		$db = nu_db();
		$n = 0;
		foreach ($db->all('SELECT * FROM ' . self::T . " WHERE status = 'busy' AND COALESCE(decided_at, confirmed_at, created_at) < ?", [date('Y-m-d H:i:s', time() - 3600)]) as $r) {
			$u = self::userOf((string)$r['email']);
			$byHand = (string)($r['decided_by'] ?? '') !== '';                  // an approval; else the visitor's own confirmation
			$set = $u ? ['status' => 'done', 'user_id' => (string)$u['zzzzsys_user_id'], 'pw_hash' => null] : ($byHand
				? ['status' => 'waiting', 'decided_by' => null, 'decided_at' => null] : ['status' => 'mail', 'created_at' => date('Y-m-d H:i:s')]);
			$db->update(self::T, $set, 'zzzzsys_nunext_signup_id', (string)$r['zzzzsys_nunext_signup_id']);
			NuLog::write('signup_recovered', self::T, (string)$r['zzzzsys_nunext_signup_id'], ['email' => (string)$r['email'], 'status' => $set['status']]);
			$n++;
		}
		return $n;
	}

	/** Requests of the page: waiting first, then the newest ("known" = an address that had an account: not shown). */
	public static function requests(): array
	{
		$rows = nu_db()->page('SELECT * FROM ' . self::T . " WHERE status IN ('mail', 'waiting', 'done', 'rejected', 'busy')", [], "CASE WHEN status = 'waiting' THEN 0 ELSE 1 END, created_at DESC", 200, 0);
		foreach ($rows as &$r) if ($r['status'] === 'mail' && strtotime((string)$r['created_at']) < time() - self::HOURS * 3600) $r['status'] = 'expired';
		return $rows;
	}

	public static function waiting(): int
	{
		return nu_db()->tableExists(self::T) ? (int)nu_db()->value('SELECT COUNT(*) FROM ' . self::T . " WHERE status = 'waiting'") : 0;
	}

	// ================================================================= invitations

	/** New invitation link. @return string the address – only now, the database keeps the hash */
	public static function invite(string $label, string $access, int $days, int $uses): string
	{
		if (!self::levelOk($access) || !NuSecurity::mayAssign($access)) throw new RuntimeException(t('su_err_level_admin'));
		$id = nu_id();
		$token = bin2hex(random_bytes(24));
		$days = max(1, min(365, $days));
		$uses = max(1, min(10000, $uses));
		nu_db()->insert(self::I, ['zzzzsys_nunext_signup_invite_id' => $id, 'label' => mb_substr(trim($label), 0, 100), 'token_hash' => hash('sha256', $token), 'access_id' => $access,
			'expires_at' => date('Y-m-d H:i:s', time() + $days * 86400), 'max_uses' => $uses, 'uses' => 0, 'created_at' => date('Y-m-d H:i:s'), 'created_by' => mb_substr(NuAuth::actor(''), 0, 50)]);
		NuLog::write('signup_invite', self::I, $id, ['label' => $label, 'access' => (string)(NuAcl::level($access)['sal_code'] ?? $access), 'days' => $days, 'uses' => $uses]);
		return (NuSecurity::mailBaseUrl() ?: rtrim(nu_base_url(), '/')) . '/index.php?' . http_build_query(['p' => 'signup', 'i' => $id . '.' . $token]);
	}

	/** The valid invitation of a link part "<id>.<token>", or null. */
	public static function invitation(string $code): ?array
	{
		if (!preg_match('/^([\w-]{1,25})\.([a-f0-9]{48})$/', $code, $m)) return null;
		$r = nu_db()->one('SELECT * FROM ' . self::I . ' WHERE zzzzsys_nunext_signup_invite_id = ?', [$m[1]]);
		if (!$r || !hash_equals((string)$r['token_hash'], hash('sha256', $m[2]))) return null;
		return strtotime((string)$r['expires_at']) > time() && (int)$r['uses'] < (int)$r['max_uses'] && self::levelOk((string)$r['access_id']) ? $r : null;
	}

	public static function invitations(): array
	{
		return nu_db()->page('SELECT * FROM ' . self::I, [], 'created_at DESC', 200, 0);
	}

	public static function deleteInvitation(string $id): void
	{
		if (nu_db()->delete(self::I, 'zzzzsys_nunext_signup_invite_id', $id)) NuLog::write('signup_invite_deleted', self::I, $id);
	}

	/** Housekeeping: unconfirmed requests after two days, decided ones after KEEP_DAYS, invitations KEEP_DAYS after their end. */
	public static function purge(): int
	{
		$db = nu_db();
		if (!$db->tableExists(self::T)) return 0;
		$old = date('Y-m-d H:i:s', time() - self::KEEP_DAYS * 86400);
		self::recover();
		return $db->run('DELETE FROM ' . self::T . " WHERE (status IN ('mail', 'known') AND created_at < ?) OR (status IN ('done', 'rejected') AND created_at < ?)",
			[date('Y-m-d H:i:s', time() - 172800), $old])->rowCount() + $db->run('DELETE FROM ' . self::I . ' WHERE expires_at < ?', [$old])->rowCount();
	}
}
